<?php
require_once __DIR__ . '/includes/comisiones_sync.php';
cs_silenciar_replicacion();
session_start();

// ----------------------------------------------------------------------------
// 1. VALIDACIÓN DE SESIÓN, PARÁMETROS Y TOKEN
// ----------------------------------------------------------------------------
if (!isset($_SESSION['usuario'])) {
    http_response_code(401);
    die("Sesion no valida.");
}

$nro_factura  = isset($_POST['nro_factura_proveedor']) ? trim($_POST['nro_factura_proveedor']) : '';
$id_proveedor = isset($_POST['id_proveedor']) ? (int)$_POST['id_proveedor'] : 0;
$token        = isset($_POST['token']) ? $_POST['token'] : '';

function volver_con_error($texto)
{
    $_SESSION['llegada_msg'] = array('tipo' => 'danger', 'texto' => $texto);
    $id_proveedor = isset($_POST['id_proveedor']) ? (int)$_POST['id_proveedor'] : 0;
    $nro = isset($_POST['nro_factura_proveedor']) ? trim($_POST['nro_factura_proveedor']) : '';
    header("Location: productos_llegaron.php?id_proveedor={$id_proveedor}&nro_factura_proveedor=" . urlencode($nro));
    exit();
}

if ($nro_factura === '' || $id_proveedor <= 0) {
    volver_con_error("Faltan datos de la factura (id_proveedor / nro_factura_proveedor).");
}

if (!isset($_SESSION['token_llegada']) || !hash_equals($_SESSION['token_llegada'], $token)
    || (isset($_SESSION['token_llegada_nro']) && $_SESSION['token_llegada_nro'] !== $nro_factura)
    || (isset($_SESSION['token_llegada_prov']) && (int)$_SESSION['token_llegada_prov'] !== $id_proveedor)) {
    volver_con_error("Token de confirmación inválido o ya utilizado. Recargue la pantalla e intente de nuevo.");
}

// El token es de un solo uso: se consume antes de procesar
unset($_SESSION['token_llegada'], $_SESSION['token_llegada_nro'], $_SESSION['token_llegada_prov']);

// ----------------------------------------------------------------------------
// 2. CONEXIONES: local (venezon) + remota (one4cars)
// ----------------------------------------------------------------------------
// Sin esto, en PHP 8.1+ mysqli lanza excepción si la conexión remota falla
mysqli_report(MYSQLI_REPORT_OFF);

require("coneccion/connection.php");   // define $mysqli (local) - sale si falla
$mysqli_local = $mysqli;

require("coneccion/connection2.php");  // sobrescribe $mysqli (remota)
$mysqli_remote = (!$mysqli->connect_errno) ? $mysqli : null;

require_once(__DIR__ . '/includes/oc_estado.php');

// ----------------------------------------------------------------------------
// 3. PROCESAMIENTO DE LA LLEGADA EN UNA BASE DE DATOS (transaccional)
// ----------------------------------------------------------------------------
// Tabla-log de recepción en almacén (packing list). Se crea ANTES de la
// transacción porque el DDL provoca commit implícito en MySQL.
function asegurar_tabla_llegada($db)
{
    $res = $db->query(
        "CREATE TABLE IF NOT EXISTS tab_llegada_almacen (
            id_llegada INT(11) NOT NULL AUTO_INCREMENT,
            fecha DATETIME NOT NULL,
            nro_factura_proveedor VARCHAR(50) NOT NULL DEFAULT '',
            id_proveedor INT(11) NOT NULL DEFAULT 0,
            id_fact_reng INT(11) NOT NULL DEFAULT 0,
            id_producto INT(11) NOT NULL DEFAULT 0,
            producto VARCHAR(150) NOT NULL DEFAULT '',
            descripcion VARCHAR(150) NOT NULL DEFAULT '',
            cantidad INT(11) NOT NULL DEFAULT 0,
            tipo_bulto VARCHAR(20) NOT NULL DEFAULT '',
            uds_bulto INT(11) NOT NULL DEFAULT 0,
            id_usuario INT(11) NOT NULL DEFAULT 0,
            PRIMARY KEY (id_llegada),
            KEY idx_fecha (fecha),
            KEY idx_factura (nro_factura_proveedor),
            KEY idx_producto (id_producto)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8"
    );
    return $res ? true : false;
}

function procesar_llegada(mysqli $db, $nro_factura, $id_proveedor, $tipo_bulto_renglones = array(), $id_usuario = 0)
{
    $resultado = array(
        'ok'        => false,
        'renglones' => 0,
        'unidades'  => 0,
        'mensaje'   => ''
    );

    // --- DDL fuera de la transacción (el DDL hace commit implícito) ---
    // Asegurar columnas de existencia por tipo de bulto en tab_productos
    foreach (array(1, 2, 3) as $n) {
        $col = $db->query("SHOW COLUMNS FROM tab_productos LIKE 'existencia_almacen_tipo_$n'");
        if (!$col || $col->num_rows == 0) {
            $db->query("ALTER TABLE tab_productos ADD COLUMN existencia_almacen_tipo_$n INT(11) NOT NULL DEFAULT 0");
        }
    }
    // Tabla-log de recepción (si falla, se registra la llegada sin log y se avisa)
    $log_ok = asegurar_tabla_llegada($db);

    $db->begin_transaction();

    try {
        // 3.0 Si la factura ya está marcada como RECIBIDA, no se registra la llegada
        $stmt = $db->prepare(
            "SELECT recibida FROM tab_proveedores_facturas
             WHERE nro_factura_proveedor = ? AND id_proveedor = ?"
        );
        if ($stmt) {
            $stmt->bind_param('si', $nro_factura, $id_proveedor);
            $stmt->execute();
            $cabecera = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($cabecera && strtoupper($cabecera['recibida']) === 'SI') {
                $db->rollback();
                $resultado['ok'] = false;
                $resultado['mensaje'] = "La factura ya está marcada como RECIBIDA; no se registró la llegada.";
                return $resultado;
            }
        }

        // 3.1 Renglones pendientes de esta factura
        $stmt = $db->prepare(
            "SELECT id_fact_reng, id_producto, cantidad, producto, descripcion
             FROM tab_proveedores_facturas_reng
             WHERE id_factura_proveedor = ? AND UPPER(llego) <> 'SI'
             ORDER BY nro_renglon"
        );
        if (!$stmt) {
            throw new Exception("No se pudo preparar la consulta de renglones: " . $db->error);
        }
        $stmt->bind_param('s', $nro_factura);
        $stmt->execute();
        $pendientes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        if (count($pendientes) == 0) {
            $db->rollback();
            $resultado['ok'] = true;
            $resultado['mensaje'] = 'Sin renglones pendientes en esta base de datos.';
            return $resultado;
        }

        // 3.1.b Validación previa: todos los productos de los renglones existen
        // (se valida ANTES de escribir, porque tab_productos es MyISAM y no se
        // puede deshacer una vez escrita)
        $ids_producto = array();
        foreach ($pendientes as $r) {
            $ids_producto[] = (int)$r['id_producto'];
        }
        // Sólo enteros (ya casteados), por lo que es seguro usarlos en el IN
        $lista_ids = implode(',', $ids_producto);
        $stmt = $db->query(
            "SELECT id_producto, cantidad_bulto, unidades_bulto,
                    cantidad_bulto_tipo_1, unidades_bulto_tipo_1,
                    cantidad_bulto_tipo_2, unidades_bulto_tipo_2
             FROM tab_productos WHERE id_producto IN ($lista_ids)"
        );
        if (!$stmt) {
            throw new Exception("No se pudo validar los productos: " . $db->error);
        }
        $existentes = array();
        $tamanos_bulto = array();
        while ($fila = $stmt->fetch_assoc()) {
            $pid = (int)$fila['id_producto'];
            $existentes[$pid] = true;
            $tamanos_bulto[$pid] = array(
                1 => ((int)$fila['cantidad_bulto'] > 0 ? (int)$fila['cantidad_bulto'] : (int)$fila['unidades_bulto']),
                2 => ((int)$fila['cantidad_bulto_tipo_1'] > 0 ? (int)$fila['cantidad_bulto_tipo_1'] : (int)$fila['unidades_bulto_tipo_1']),
                3 => ((int)$fila['cantidad_bulto_tipo_2'] > 0 ? (int)$fila['cantidad_bulto_tipo_2'] : (int)$fila['unidades_bulto_tipo_2']),
            );
        }
        $stmt->free();

        foreach ($ids_producto as $idp) {
            if (!isset($existentes[$idp])) {
                throw new Exception("El producto #" . $idp . " no existe en tab_productos. No se realizó ningún cambio.");
            }
        }

        // 3.2 Marcar renglón como llegado (condicional: evita el doble procesamiento)
        $stmt_marcar = $db->prepare(
            "UPDATE tab_proveedores_facturas_reng
             SET llego = 'SI'
             WHERE id_fact_reng = ? AND UPPER(llego) <> 'SI'"
        );
        if (!$stmt_marcar) {
            throw new Exception("No se pudo preparar la marca del renglón: " . $db->error);
        }

        // 3.3 Actualizar inventario del producto (total + desglose por tipo de bulto)
        $stmt_producto = $db->prepare(
            "UPDATE tab_productos
             SET cantidad_existencia_almacen = cantidad_existencia_almacen + ?,
                 cantidad_producto            = cantidad_producto + ?,
                 cantidad_fabricando          = GREATEST(0, cantidad_fabricando - ?),
                 cantidad_transito            = GREATEST(0, cantidad_transito - ?),
                 existencia_almacen_tipo_1    = existencia_almacen_tipo_1 + IF(? = 1, ?, 0),
                 existencia_almacen_tipo_2    = existencia_almacen_tipo_2 + IF(? = 2, ?, 0),
                 existencia_almacen_tipo_3    = existencia_almacen_tipo_3 + IF(? = 3, ?, 0),
                 activo                       = 'SI'
             WHERE id_producto = ?"
        );
        if (!$stmt_producto) {
            throw new Exception("No se pudo preparar la actualización de inventario: " . $db->error);
        }

        // Log de recepción en almacén (packing list): un registro por renglón
        $stmt_llegada = null;
        if ($log_ok) {
            $stmt_llegada = $db->prepare(
                "INSERT INTO tab_llegada_almacen
                    (fecha, nro_factura_proveedor, id_proveedor, id_fact_reng, id_producto,
                     producto, descripcion, cantidad, tipo_bulto, uds_bulto, id_usuario)
                 VALUES (NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            if (!$stmt_llegada) {
                throw new Exception("No se pudo preparar el registro de recepción: " . $db->error);
            }
        }

        foreach ($pendientes as $r) {
            $id_renglon  = (int)$r['id_fact_reng'];
            $id_producto = (int)$r['id_producto'];
            $cantidad    = (int)$r['cantidad'];

            // Tipo de bulto elegido para este renglón (default 1)
            $tipo_bulto_reng = isset($tipo_bulto_renglones[$id_renglon]) ? (int)$tipo_bulto_renglones[$id_renglon] : 1;
            if ($tipo_bulto_reng < 1 || $tipo_bulto_reng > 3) $tipo_bulto_reng = 1;

            // Tamaño de bulto configurado para ese tipo (para el packing list)
            $uds_bulto_reng = isset($tamanos_bulto[$id_producto][$tipo_bulto_reng])
                            ? (int)$tamanos_bulto[$id_producto][$tipo_bulto_reng] : 0;

            $stmt_marcar->bind_param('i', $id_renglon);
            if (!$stmt_marcar->execute()) {
                throw new Exception("Error al marcar el renglón #" . $id_renglon . ": " . $stmt_marcar->error);
            }
            if ($stmt_marcar->affected_rows != 1) {
                throw new Exception("El renglón #" . $id_renglon . " ya fue procesado por otro usuario.");
            }

            $stmt_producto->bind_param(
                'iiiiiiiiiii',
                $cantidad, $cantidad, $cantidad, $cantidad,
                $tipo_bulto_reng, $cantidad,
                $tipo_bulto_reng, $cantidad,
                $tipo_bulto_reng, $cantidad,
                $id_producto
            );
            if (!$stmt_producto->execute()) {
                throw new Exception("Error al actualizar el producto #" . $id_producto . ": " . $stmt_producto->error);
            }

            // Registro en el log de recepción (packing list)
            if ($stmt_llegada) {
                $producto_txt  = (string)$r['producto'];
                $descripcion_txt = (string)$r['descripcion'];
                $tipo_txt = 'Tipo ' . $tipo_bulto_reng;
                $stmt_llegada->bind_param(
                    'siiissisii',
                    $nro_factura, $id_proveedor, $id_renglon, $id_producto,
                    $producto_txt, $descripcion_txt, $cantidad,
                    $tipo_txt, $uds_bulto_reng, $id_usuario
                );
                if (!$stmt_llegada->execute()) {
                    throw new Exception("Error al registrar la recepción del renglón #" . $id_renglon . ": " . $stmt_llegada->error);
                }
            }

            $resultado['renglones']++;
            $resultado['unidades'] += $cantidad;
        }

        $stmt_marcar->close();
        $stmt_producto->close();
        if ($stmt_llegada) $stmt_llegada->close();

        // 3.4 Si ya no quedan pendientes, marcar la factura como llegada
        $stmt = $db->prepare(
            "SELECT COUNT(*) AS pendientes
             FROM tab_proveedores_facturas_reng
             WHERE id_factura_proveedor = ? AND UPPER(llego) <> 'SI'"
        );
        $stmt->bind_param('s', $nro_factura);
        $stmt->execute();
        $restantes = (int)$stmt->get_result()->fetch_assoc()['pendientes'];
        $stmt->close();

        if ($restantes == 0) {
            $stmt = $db->prepare(
                "UPDATE tab_proveedores_facturas
                 SET llego = 'SI'
                 WHERE nro_factura_proveedor = ? AND id_proveedor = ?"
            );
            if ($stmt) {
                $stmt->bind_param('si', $nro_factura, $id_proveedor);
                $stmt->execute();
                $stmt->close();
            }

            // Recalcular el estado de las OC incluidas en esta proforma
            $id_factura_numerico = oc_buscar_factura_por_nro($db, (string)$nro_factura, (int)$id_proveedor);
            if ($id_factura_numerico) {
                oc_recalcular_por_factura($db, $id_factura_numerico);
            }
        }

        $db->commit();

        $resultado['ok'] = true;
        $resultado['mensaje'] = $resultado['renglones'] . " renglón(es) / " .
                                $resultado['unidades'] . " unidad(es) ingresadas al inventario.";
        return $resultado;

    } catch (Exception $e) {
        $db->rollback();
        $resultado['ok'] = false;
        $resultado['mensaje'] = $e->getMessage();
        return $resultado;
    }
}

// ----------------------------------------------------------------------------
// 4. EJECUCIÓN EN AMBAS BASES DE DATOS
// ----------------------------------------------------------------------------
// Tipo de bulto elegido por renglón en el formulario (clave: id_fact_reng)
$tipo_bulto_renglones = array();
if (isset($_POST['tipo_bulto']) && is_array($_POST['tipo_bulto'])) {
    foreach ($_POST['tipo_bulto'] as $id_reng => $tipo_sel) {
        $tipo_bulto_renglones[(int)$id_reng] = (int)$tipo_sel;
    }
}

$id_usuario_log = isset($_SESSION['id_usuario']) ? (int)$_SESSION['id_usuario'] : 0;

$local  = procesar_llegada($mysqli_local, $nro_factura, $id_proveedor, $tipo_bulto_renglones, $id_usuario_log);
$remoto = null;
if ($mysqli_remote) {
    $remoto = procesar_llegada($mysqli_remote, $nro_factura, $id_proveedor, $tipo_bulto_renglones, $id_usuario_log);
}

// ----------------------------------------------------------------------------
// 5. MENSAJE FINAL
// ----------------------------------------------------------------------------
$texto = '';
$tipo  = 'success';

if ($remoto === null) {
    $tipo  = ($local['ok']) ? 'warning' : 'danger';
    $texto = (($local['ok']) ? 'Llegada registrada en la <b>base local</b>: ' . $local['mensaje'] : '<b>Fallo en la base local:</b> ' . $local['mensaje']);
    $texto .= ' <b>No se pudo conectar a la base de datos remota (one4cars)</b>, por lo que las dos bases quedaron desincronizadas. Reintente cuando haya conexión.';
} else if ($local['ok'] && $remoto['ok']) {
    if ($local['renglones'] == 0 && $remoto['renglones'] == 0) {
        $tipo  = 'info';
        $texto = 'La factura no tenía renglones pendientes por procesar.';
    } else {
        $tipo  = 'success';
        $texto = '<b>Base local:</b> ' . $local['mensaje'] . ' <b>Base remota:</b> ' . $remoto['mensaje'];
    }
} else if (!$local['ok'] && !$remoto['ok']) {
    $tipo  = 'danger';
    $texto = '<b>No se realizó ningún cambio.</b> Local: ' . $local['mensaje'] . ' Remota: ' . $remoto['mensaje'];
} else if ($local['ok'] && !$remoto['ok']) {
    $tipo  = 'warning';
    $texto = '<b>Éxito parcial:</b> la base local registró la llegada (' . $local['mensaje'] .
             ') pero la base remota falló: ' . $remoto['mensaje'] . '. Las bases quedaron desincronizadas.';
} else {
    $tipo  = 'warning';
    $texto = '<b>Éxito parcial:</b> la base remota registró la llegada (' . $remoto['mensaje'] .
             ') pero la base local falló: ' . $local['mensaje'] . '. Las bases quedaron desincronizadas.';
}

$_SESSION['llegada_msg'] = array('tipo' => $tipo, 'texto' => $texto);

header("Location: productos_llegaron.php?id_proveedor={$id_proveedor}&nro_factura_proveedor=" . urlencode($nro_factura));
exit();
?>
