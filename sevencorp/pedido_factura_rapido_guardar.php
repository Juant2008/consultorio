<?php
/**
 * pedido_factura_rapido_guardar.php
 *
 * Recibe la tabla revisada y ejecuta, en este orden:
 *   1) transferencia automatica ALMACEN -> OFICINA en bultos completos
 *      (tab_productos.cantidad_existencia_almacen  ->  .cantidad_existencia)
 *   2) descuento de la existencia de oficina
 *   3) INSERT en tab_facturas + tab_facturas_reng + tab_facturas_monedas
 *   4) avance de tab_correlativos
 *   5) (opcional) replica en la base remota si hay conexion
 *   6) redirige a la impresion de la factura (o al listado de backorders si son multiples sucursales)
 *
 * Todo ocurre dentro de una transaccion: si algo falla no se guarda nada.
 */

require_once('coneccion/connection.php');
require_once(__DIR__ . '/logica/pedido_rapido_lib.php');
require_once(__DIR__ . '/includes/comisiones_sync.php');
// Este flujo replica el remoto explícitamente (pr_guardar_factura con
// $es_local=false). Si el hook también replicara, el stock se descontaría
// dos veces en el remoto.
cs_silenciar_replicacion();
pr_sesion_ok();

/* ------------------------------------------------------------------ */
/* 1. Datos enviados por la pantalla de revision                       */
/* ------------------------------------------------------------------ */
$ids_clientes = array();
if (isset($_POST['ids_sucursales']) && is_array($_POST['ids_sucursales'])) {
    foreach ($_POST['ids_sucursales'] as $id_s) {
        if ((int)$id_s > 0) {
            $ids_clientes[] = (int)$id_s;
        }
    }
}
$id_cliente_unico = (int)($_POST['id_cliente'] ?? 0);
if ($id_cliente_unico > 0 && empty($ids_clientes)) {
    $ids_clientes[] = $id_cliente_unico;
}
$ids_clientes = array_values(array_unique($ids_clientes));
$es_masivo_sucursales = (count($ids_clientes) > 1);

$tipo_precio = (string)($_POST['tipo_precio'] ?? '');
$descuento   = (float)($_POST['descuento'] ?? 0);
if ($descuento < 0 || $descuento > 100) {
    $descuento = 0;
}

/* se esta EDITANDO un back order (llega de backorder_pendiente.php -> Editar):
   al terminar se reemplaza ESE back order en vez de crear otro */
$editar_bo = (int)($_POST['backorder_editar'] ?? 0);
if ($editar_bo <= 0) {
    $editar_bo = (int)($_SESSION['pedido_rapido_backorder'] ?? 0);
}
if ($es_masivo_sucursales) {
    $editar_bo = 0; // En modo masivo de sucursales siempre se crean registros nuevos
}

/* pedido vino de la tienda (`?pedido_web=NNN`): al terminar se marca como
   facturado en `orden` para que deje de aparecer en el panel */
$pedido_web = (int)($_POST['pedido_web'] ?? 0);
$pweb_ok    = false;
$pweb_err   = '';

/* "Todo a back order": el usuario mando a esperar TODO. Aunque un producto
   tenga existencia, NO se factura ni se rebaja stock. */
$todo_bo = (($_POST['todo_backorder'] ?? '') === '1');
if ($es_masivo_sucursales) {
    // Por seguridad en envios masivos a multiples sucursales se fuerza Back Order
    // para evitar desbordar stock o aprobaciones de bultos en una sola pasada
    $todo_bo = true;
}

$incluir    = $_POST['incluir']    ?? array();
$id_prod    = $_POST['id_producto'] ?? array();
$codigos    = $_POST['codigo']     ?? array();
$total_cant = $_POST['linea_cant'] ?? array();   // cantidad PEDIDA (total)
$precios    = $_POST['precio']     ?? array();
$ahoras     = $_POST['ahora']      ?? array();   // cuanto se factura HOY

/* lo que no tiene mercancia ni transito (solo estadistica de venta perdida) */
$ss_id   = $_POST['sin_stock_id']   ?? array();
$ss_cod  = $_POST['sin_stock_cod']  ?? array();
$ss_desc = $_POST['sin_stock_desc'] ?? array();
$ss_cant = $_POST['sin_stock_cant'] ?? array();
$ss_disp = $_POST['sin_stock_disp'] ?? array();
$ss_tr   = $_POST['sin_stock_tr']   ?? array();

$renglones_base      = array();   // se factura AHORA
$renglones_back_base = array();   // queda como BACK ORDER (en transito)
$n = count($id_prod);
for ($i = 0; $i < $n; $i++) {
    /* en "todo a back order" se toman TODOS los renglones, aunque en la
       revision hayan quedado desmarcados o deshabilitados */
    if (!$todo_bo && !isset($incluir[$i])) {
        continue; // renglon desmarcado en la revision
    }
    $idp  = (int)($id_prod[$i] ?? 0);
    $cod  = (string)($codigos[$i] ?? '');
    $pre  = (float)($precios[$i] ?? 0);
    $ped  = (int)($total_cant[$i] ?? 0);
    $p_empaque   = pr_buscar_producto($mysqli, $cod);
    $ctx_empaque = !empty($p_empaque) ? $p_empaque : $cod;
    /* regla de empaque: la cantidad pedida va en cajas completas / multiplos */
    $regla = pr_regla_empaque($ctx_empaque, $mysqli);
    if ($regla) {
        $ped = pr_cantidad_empaque($ctx_empaque, $ped, $mysqli);
    }
    $ah   = ($ahoras[$i] ?? null) !== null && $ahoras[$i] !== ''
              ? (int)$ahoras[$i] : $ped;
    if ($ah < 0)      { $ah = 0; }
    if ($regla && pr_es_tipo_bujia($p_empaque['tipo'] ?? '')) {
        $ah = pr_ahora_empaque($ctx_empaque, $ah, $mysqli);
        if ($ah > $ped) {
            $ped = $ah;
        }
    } else {
        if ($ah > $ped)   { $ah = $ped; }
        if ($regla)       { $ah = pr_ahora_empaque($ctx_empaque, $ah, $mysqli); }   // no romper cajas
    }
    if ($todo_bo)     { $ah = 0; }   // no se factura nada hoy
    $back = $ped - $ah;

    if ($ah > 0) {
        $renglones_base[] = array(
            'id_producto'   => $idp,
            'codigo'        => $cod,
            'cantidad'      => $ah,          // lo que entra en la factura
            'cantidad_total'=> $ped,
            'precio'        => $pre,
            'incluir'       => 1,
        );
    }
    if ($back > 0) {
        $renglones_back_base[] = array(
            'id_producto' => $idp,
            'codigo'      => $cod,
            'cantidad'    => $back,
            'precio'      => $pre,
        );
    }
}

/* productos que quedaron fuera por falta de mercancia (estadistica) */
$sin_stock = array();
foreach ($ss_id as $i => $idp) {
    $cant = (int)($ss_cant[$i] ?? 0);
    if ($cant <= 0) {
        continue;
    }
    $sin_stock[] = array(
        'id_producto'  => (int)$idp,
        'codigo'       => (string)($ss_cod[$i] ?? ''),
        'descripcion'  => (string)($ss_desc[$i] ?? ''),
        'cantidad'     => $cant,
        'disponible'   => (int)($ss_disp[$i] ?? 0),
        'transito'     => (int)($ss_tr[$i]   ?? 0),
    );
}

if (empty($ids_clientes)) {
    pr_volver_con_error("Falta el cliente\nNo se recibió ningún cliente o sucursal válida de tab_clientes.");
}
if (count($renglones_base) === 0 && count($renglones_back_base) === 0 && count($sin_stock) === 0) {
    pr_volver_con_error("Pedido vacío\nNo hay renglones marcados para facturar.");
}
foreach ($renglones_base as $k => $r) {
    if ($r['id_producto'] <= 0 || $r['cantidad'] <= 0 || $r['precio'] < 0) {
        pr_volver_con_error('Renglón inválido: el renglón ' . ($k + 1)
            . ' tiene código o cantidad inválidos.');
    }
}

/* ------------------------------------------------------------------ */
/* 3. Porcentaje vigente                                               */
/* ------------------------------------------------------------------ */
$porcentaje = 0.0;
if ($res = $mysqli->query('SELECT porcentaje FROM tab_porcentaje LIMIT 1')) {
    if ($f = $res->fetch_assoc()) {
        $porcentaje = (float)$f['porcentaje'];
    }
}
$_SESSION['porcentaje'] = $porcentaje;

/* ================================================================== */
/* BUCLE POR CADA CLIENTE / SUCURSAL SELECCIONADA                     */
/* ================================================================== */
$sucursales_procesadas = 0;
$ultimo_bo_id          = 0;
$cliente_final_redireccion = array();
$nro_factura_final         = 0;
$local_final               = array();
$remoto_ok_final           = false;
$remoto_err_final          = '';

foreach ($ids_clientes as $id_cliente) {

    /* ------------------------------------------------------------------ */
    /* 2. Cliente                                                          */
    /* ------------------------------------------------------------------ */
    $cliente = array();
    if ($id_cliente > 0 && ($stmt = $mysqli->prepare(
        'SELECT id_cliente, nombres, apellidos, cedula, direccion, telefono, celular,
                zona, tipo, vendedor, id_vendedor
           FROM tab_clientes WHERE id_cliente = ?'
    ))) {
        pr_ejecutar($stmt, 'i', array($id_cliente));
        $cliente = $stmt->get_result()->fetch_assoc() ?? array();
        $stmt->close();
    }

    if (!$cliente) {
        if (!$es_masivo_sucursales) {
            pr_volver_con_error("Falta el cliente\nNo se recibió un cliente válido de tab_clientes.");
        }
        continue;
    }
    $cliente_final_redireccion = $cliente;

    /* Determinar tipo de precio de esta sucursal si es masivo */
    $tipo_precio_cli = $tipo_precio;
    if ($es_masivo_sucursales || $tipo_precio_cli === '') {
        $opciones_cli = pr_opciones_precio($cliente['tipo'], $cliente['vendedor']);
        if (!isset($opciones_cli[$tipo_precio_cli])) {
            $tipo_precio_cli = array_key_first($opciones_cli);
        }
    }

    /* Clonar y recalcular precios específicos de cada sucursal si es modo masivo */
    $renglones      = $renglones_base;
    $renglones_back = $renglones_back_base;

    if ($es_masivo_sucursales) {
        foreach ($renglones as $idx_r => $rb) {
            $p_info = pr_buscar_producto($mysqli, $rb['codigo']);
            if ($p_info) {
                $renglones[$idx_r]['precio'] = (float)pr_precio($tipo_precio_cli, $p_info);
            }
        }
        foreach ($renglones_back as $idx_b => $rbb) {
            $p_info = pr_buscar_producto($mysqli, $rbb['codigo']);
            if ($p_info) {
                $renglones_back[$idx_b]['precio'] = (float)pr_precio($tipo_precio_cli, $p_info);
            }
        }
    }

    /* ------------------------------------------------------------------ */
    /* 2b. BACK ORDER: lo pedido que viene en transito                     */
    /* ------------------------------------------------------------------ */
    $bo = null;
    if (count($renglones_back) > 0) {
        $obs_bo = $es_masivo_sucursales
            ? 'Back order generado por Plantilla Sucursales (' . trim($cliente['nombres']) . ')'
            : 'Back order generado en Facturacion Rapida';

        $bo = array(
            'fecha'        => date('Y-m-d'),
            'hora'         => date('H:i:s'),
            'tipo_precio'  => $tipo_precio_cli,
            'descuento'    => $descuento,
            'porcentaje'   => $porcentaje ?? 0.0,
            'dolaroficial' => (float)($_SESSION['dolar_oficial'] ?? 0),
            'id_user'      => (int)($_SESSION['id_usuario'] ?? 0),
            'observacion'  => $obs_bo,
            'total'        => 0.0,
            'total_desc'   => 0.0,
            'renglones'    => array(),
        );
        foreach ($renglones_back as $r) {
            $descripcion = '';
            $fabricando  = 0;
            if ($stmt = $mysqli->prepare(
                'SELECT descripcion, cantidad_fabricando FROM tab_productos WHERE id_producto = ?'
            )) {
                pr_ejecutar($stmt, 'i', array($r['id_producto']));
                $f = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                if ($f) {
                    $descripcion = (string)$f['descripcion'];
                    $fabricando  = (int)$f['cantidad_fabricando'];
                }
            }
            $bo['renglones'][] = array(
                'id_producto'        => $r['id_producto'],
                'codigo'             => $r['codigo'],
                'descripcion'        => $descripcion,
                'cantidad'           => $r['cantidad'],
                'precio'             => $r['precio'],
                'fabricando'         => $fabricando,
                'cantidad_fabricando'=> $fabricando,
            );
            $bo['total'] += $r['cantidad'] * $r['precio'];
        }
        $bo['total_desc'] = $bo['total'] - $bo['total'] * $descuento / 100;
    }

    /* ------------------------------------------------------------------ */
    /* 2c. HOY no se factura nada: se guarda solo el back order            */
    /*     y/o la estadistica de lo que falto                              */
    /* ------------------------------------------------------------------ */
    if (count($renglones) === 0) {
        if (count($renglones_back) > 0) {
            // En modo masivo de sucursales solo registramos sin_stock en la primera iteracion para no duplicar estadistica
            $ss_iter = ($es_masivo_sucursales && $sucursales_procesadas > 0) ? array() : $sin_stock;
            $solo = pr_guardar_backorder_solo($mysqli, $cliente, $bo, $ss_iter, $editar_bo);
            if (!$solo['ok']) {
                if (!$es_masivo_sucursales) {
                    pr_volver_con_error("No se guardó el back order\n\n" . $solo['error']);
                }
                continue;
            }

            $ultimo_bo_id = (int)$solo['id_backorder'];
            $sucursales_procesadas++;

            if ($pedido_web > 0 && !$es_masivo_sucursales) {
                $mk      = pr_marcar_orden_facturada($mysqli, $pedido_web);
                $pweb_ok = $mk['ok'];
                $pweb_err = (string)$mk['error'];
            }

            /* Réplica remota del back order (best effort, no bloquea) */
            $remoto_ok  = false;
            $remoto_err = '';
            if (pr_hay_internet()) {
                require_once('coneccion/conexion_sevencorp.php');
                if (isset($mysqli_web) && $mysqli_web) {
                    $rep_remoto = ($editar_bo > 0) ? pr_bo_remoto_id($mysqli_web, (int)$editar_bo) : 0;
                    $srem = pr_guardar_backorder_solo($mysqli_web, $cliente, $bo, array(), $rep_remoto);
                    if ($srem['ok']) {
                        $remoto_ok = true;
                        if (!empty($srem['id_backorder'])) {
                            pr_fijar_id_backorder_ref($mysqli_web, (int)$srem['id_backorder'],
                                (int)$solo['id_backorder']);
                        }
                    } else {
                        $remoto_err = $srem['error'];
                    }
                } else {
                    $remoto_err = $GLOBALS['error_conexion_web'] ?? 'sin conexión a la base remota';
                }
            }

            if (!$es_masivo_sucursales) {
                unset($_SESSION['pedido_rapido_backorder']);
                $_SESSION['pedido_rapido_aviso'] = array(
                    'tipo'       => 'backorder',
                    'backorder'  => $solo['id_backorder'],
                    'sin_stock'  => count($sin_stock),
                    'renglones'  => count($renglones_back),
                    'editado'    => $editar_bo > 0 ? 1 : 0,
                    'pedido_web' => $pedido_web,
                    'pedido_web_ok' => $pweb_ok,
                    'remoto_ok'  => $remoto_ok,
                    'remoto_err' => $remoto_err,
                );
                header('Location: backorder_pendiente.php?estado=TODOS&detalle=' . (int)$solo['id_backorder']);
                exit;
            }
            continue;
        }

        // Solo estadistica (sin stock ni transito)
        if (!$es_masivo_sucursales || $sucursales_procesadas === 0) {
            try {
                pr_crear_tabla_estadistica($mysqli);
                $mysqli->begin_transaction();
                $registrados = pr_registrar_sin_stock($mysqli, $sin_stock, $cliente, 'FACTURACION_RAPIDA');
                $mysqli->commit();
            } catch (Exception $e) {
                $mysqli->rollback();
                if (!$es_masivo_sucursales) {
                    pr_volver_con_error("No se guardó la estadística\n\n" . $e->getMessage());
                }
            }
        }
        $sucursales_procesadas++;

        if (!$es_masivo_sucursales) {
            unset($_SESSION['pedido_rapido_backorder']);
            if ($pedido_web > 0) {
                $mk      = pr_marcar_orden_facturada($mysqli, $pedido_web);
                $pweb_ok = $mk['ok'];
                $pweb_err = (string)$mk['error'];
            }

            $_SESSION['pedido_rapido_aviso'] = array(
                'tipo'      => 'solo_estadistica',
                'sin_stock' => $registrados ?? 0,
                'backorder' => 0,
                'pedido_web'    => $pedido_web,
                'pedido_web_ok' => $pweb_ok,
            );
            header('Location: pedido_factura_rapido.php');
            exit;
        }
        continue;
    }

    /* ------------------------------------------------------------------ */
    /* 3b. APROBACION de la transferencia almacen -> oficina               */
    /* ------------------------------------------------------------------ */
    $aprobado = (($_POST['aprob_transfer'] ?? '') === 'SI');
    $pendientes = pr_transferencias_pendientes($mysqli, $renglones);

    if (count($pendientes) > 0 && !$aprobado) {
        pr_volver_con_error(
            "Transferencia pendiente de aprobación\n\n"
            . "Antes de facturar hay que transferir del ALMACÉN a la OFICINA los siguientes productos:\n\n"
            . pr_texto_transferencias($pendientes)
            . "\n\nMarque la casilla de aprobación en la revisión para habilitar el guardado."
        );
    }
    if (count($pendientes) > 0) {
        $_SESSION['pedido_rapido_aprob_hash'] = pr_hash_aprobacion($pendientes);
    }

    $datos = array(
        'cliente'    => $cliente,
        'renglones'  => $renglones,
        'descuento'  => $descuento,
        'porcentaje' => $porcentaje,
        'tipo_precio'=> $tipo_precio_cli,
        'transferencia_aprobada' => $aprobado,
        'backorder'  => $bo,            // pendiente que queda por llegar
        'sin_stock'  => $sin_stock,     // estadistica de venta perdida
        'backorder_reemplazar' => ($editar_bo > 0 && $bo !== null) ? $editar_bo : 0,
        'backorder_convertir'  => ($editar_bo > 0 && $bo === null) ? $editar_bo : 0,
        'pedido_web'     => $pedido_web,
        'pedido_web_ok'  => $pweb_ok,
        'pedido_web_err' => $pweb_err,
    );

    /* ------------------------------------------------------------------ */
    /* 4. Guarda LOCALEMENTE (siempre)                                     */
    /* ------------------------------------------------------------------ */
    // Congelamos fecha/hora AQUI: la misma cadena se usa para la INSERT local
    // y para la remota, así hora_reg no puede quedar distinto entre BDs.
    $datos['fecha_reg'] = date('Y-m-d');
    $datos['hora_reg']  = date('H:i:s');
    $local = pr_guardar_factura($mysqli, $datos, true);

    if (!$local['ok']) {
        pr_volver_con_error("No se pudo guardar la factura\n\n" . $local['error']);
    }

    $nro_factura = $local['nro'];
    $id_factura  = $local['id'];
    $nro_factura_final = $nro_factura;
    $local_final = $local;
    $sucursales_procesadas++;

    if ($pedido_web > 0) {
        $mk      = pr_marcar_orden_facturada($mysqli, $pedido_web);
        $pweb_ok = $mk['ok'];
        $pweb_err = (string)$mk['error'];
    }

    if ($editar_bo > 0) {
        unset($_SESSION['pedido_rapido_backorder']);
    }

    /* ------------------------------------------------------------------ */
    /* 5. Replica en la BASE REMOTA (best effort, no bloquea)              */
    /* ------------------------------------------------------------------ */
    $remoto_ok   = false;
    $remoto_err  = '';
    if (pr_hay_internet()) {
        require_once('coneccion/conexion_sevencorp.php');
        if (isset($mysqli_web) && $mysqli_web) {
            $datos_remoto = $datos;
            $datos_remoto['forzar_nro'] = (int)$local['nro'];
            $datos_remoto['forzar_id']  = (int)$local['id'];
            if (!empty($datos['backorder_reemplazar'])) {
                $datos_remoto['backorder_reemplazar'] =
                    pr_bo_remoto_id($mysqli_web, (int)$datos['backorder_reemplazar']);
            }
            if (!empty($datos['backorder_convertir'])) {
                $datos_remoto['backorder_convertir'] =
                    pr_bo_remoto_id($mysqli_web, (int)$datos['backorder_convertir']);
            }
            $remoto = pr_guardar_factura($mysqli_web, $datos_remoto, false);
            if ($remoto['ok']) {
                $remoto_ok = true;
                if (!empty($remoto['id_backorder']) && !empty($local['id_backorder'])) {
                    pr_fijar_id_backorder_ref($mysqli_web, (int)$remoto['id_backorder'],
                        (int)$local['id_backorder']);
                }
            } else {
                $remoto_err = $remoto['error'];
            }
        } else {
            $remoto_err = $GLOBALS['error_conexion_web'] ?? 'sin conexión';
        }
    }

    /* Alineación final: lo que haya quedado distinto entre LOCAL y REMOTO se
       corrige aquí (cabecera + renglones). WhatsApp: SI gana sobre NO, nunca
       se baja un SI. Si el remoto está caído, la factura ya quedó en local y
       la cola de reintentos se encarga de insertarla después. */
    require_once(__DIR__ . '/includes/comisiones_sync.php');
    cs_alinear_factura_remoto((int)$local['nro'], $mysqli);

    $remoto_ok_final  = $remoto_ok;
    $remoto_err_final = $remoto_err;
}

/* ------------------------------------------------------------------ */
/* 6. Redirección tras finalizar                                       */
/* ------------------------------------------------------------------ */
if ($es_masivo_sucursales) {
    unset($_SESSION['pedido_rapido_backorder']);
    $_SESSION['pedido_rapido_aviso'] = array(
        'tipo'      => 'bo_aviso',
        'msg'       => '¡Proceso masivo completado! Se generaron ' . $sucursales_procesadas . ' back orders individuales para las sucursales seleccionadas.',
    );
    header('Location: backorder_pendiente.php?estado=PENDIENTE');
    exit();
}

$_SESSION['factura_rapido_msg'] = array(
    'nro'        => $nro_factura_final,
    'transferir' => $local_final['transferencias'] ?? array(),
    'remoto_ok'  => $remoto_ok_final,
    'remoto_err' => $remoto_err_final,
);

header('Location: ' . pr_url_buscar_facturas($cliente_final_redireccion));
exit();