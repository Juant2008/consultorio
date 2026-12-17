<?php
// modules/tablas_diff_estado.php
// Compara las 5 tablas locales contra las remotas y devuelve JSON.
// Se llama desde los headers en paralelo a las APIs del dólar. El resultado
// se guarda 5 minutos en archivo para no repetir la comparación en cada carga.

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/auto_reparacion_kick.php';

$td_cache = __DIR__ . '/cache_tablas_diff.json';
$td_ttl   = 300; // 5 minutos

function td_respuesta($estado, $texto, $tit, $tablas, $total, $error) {
    return array(
        'estado'   => $estado,
        'texto'    => $texto,
        'tit'      => $tit,
        'tablas'   => $tablas,
        'total'    => (int)$total,
        'error'    => (string)$error,
        'generado' => date('Y-m-d H:i:s'),
    );
}

// Copia a local los datos de clientes que manda la web. La web edita los
// clientes (teléfono, dirección, descuento, activo, etc.), así que sus valores
// son los que deben quedar en local para no alertar en cada cambio.
function td_pull_clientes(PDO $local, PDO $remoto) {
    $colsRemoto = array();
    foreach ($remoto->query("SHOW COLUMNS FROM tab_clientes") as $c) $colsRemoto[] = $c['Field'];
    $colsLocal = array();
    foreach ($local->query("SHOW COLUMNS FROM tab_clientes") as $c) $colsLocal[] = $c['Field'];
    $cols = array_values(array_intersect($colsRemoto, $colsLocal));
    $pk = 'id_cliente';
    $colsSinPk = array_values(array_diff($cols, array($pk)));
    if (!$colsSinPk) return 0;

    $rem = array();
    foreach ($remoto->query("SELECT * FROM tab_clientes") as $r) $rem[(string)$r[$pk]] = $r;
    $loc = array();
    foreach ($local->query("SELECT * FROM tab_clientes") as $r) $loc[(string)$r[$pk]] = $r;

    $n = 0;
    // Clientes nuevos creados en la web -> insertarlos en local.
    foreach ($rem as $id => $rr) {
        if (isset($loc[$id])) continue;
        $campos = array(); $marks = array(); $vals = array();
        foreach ($cols as $c) { $campos[] = "`$c`"; $marks[] = '?'; $vals[] = $rr[$c]; }
        $st = $local->prepare("INSERT INTO tab_clientes (" . implode(',', $campos) . ") VALUES (" . implode(',', $marks) . ")");
        $st->execute($vals);
        $n++;
    }
    // Clientes existentes: copiar solo las columnas distintas.
    foreach ($rem as $id => $rr) {
        if (!isset($loc[$id])) continue;
        $sets = array(); $vals = array();
        foreach ($colsSinPk as $c) {
            if ((string)$loc[$id][$c] !== (string)$rr[$c]) { $sets[] = "`$c` = ?"; $vals[] = $rr[$c]; }
        }
        if (!$sets) continue;
        $vals[] = $id;
        $st = $local->prepare("UPDATE tab_clientes SET " . implode(', ', $sets) . " WHERE `$pk` = ?");
        $st->execute($vals);
        $n++;
    }
    return $n;
}

// WhatsApp: si cualquier lado dice SI, se pone SI en ambos. Nunca se baja.
function td_pull_whatsapp(PDO $local, PDO $remoto) {
    $n = 0;
    foreach (array('whatsapp_notificado', 'whatsapp_mora') as $col) {
        // remoto SI -> local SI
        $ids = array();
        foreach ($remoto->query("SELECT id_factura FROM tab_facturas WHERE UPPER(TRIM(`$col`)) = 'SI'") as $r) {
            $ids[] = (int)$r['id_factura'];
        }
        foreach (array_chunk($ids, 500) as $chunk) {
            $marks = implode(',', array_fill(0, count($chunk), '?'));
            $st = $local->prepare("UPDATE tab_facturas SET `$col` = 'SI' WHERE UPPER(TRIM(`$col`)) <> 'SI' AND id_factura IN ($marks)");
            $st->execute($chunk);
            $n += $st->rowCount();
        }
        // local SI -> remoto SI
        $ids = array();
        foreach ($local->query("SELECT id_factura FROM tab_facturas WHERE UPPER(TRIM(`$col`)) = 'SI'") as $r) {
            $ids[] = (int)$r['id_factura'];
        }
        foreach (array_chunk($ids, 500) as $chunk) {
            $marks = implode(',', array_fill(0, count($chunk), '?'));
            $st = $remoto->prepare("UPDATE tab_facturas SET `$col` = 'SI' WHERE UPPER(TRIM(`$col`)) <> 'SI' AND id_factura IN ($marks)");
            $st->execute($chunk);
            $n += $st->rowCount();
        }

        // Valores inválidos (ER, etc.): si ningún lado tiene SI, se normaliza a NO.
        $locInv = array();
        foreach ($local->query("SELECT id_factura FROM tab_facturas WHERE UPPER(TRIM(COALESCE(`$col`,''))) NOT IN ('SI','NO','')") as $r) {
            $locInv[(int)$r['id_factura']] = true;
        }
        $remInv = array();
        foreach ($remoto->query("SELECT id_factura FROM tab_facturas WHERE UPPER(TRIM(COALESCE(`$col`,''))) NOT IN ('SI','NO','')") as $r) {
            $remInv[(int)$r['id_factura']] = true;
        }
        $idsInv = array_unique(array_merge(array_keys($locInv), array_keys($remInv)));
        foreach ($idsInv as $id) {
            $stL = $local->query("SELECT `$col` AS v FROM tab_facturas WHERE id_factura = " . (int)$id);
            $lv = $stL ? strtoupper(trim((string)$stL->fetchColumn())) : '';
            $stR = $remoto->query("SELECT `$col` AS v FROM tab_facturas WHERE id_factura = " . (int)$id);
            $rv = $stR ? strtoupper(trim((string)$stR->fetchColumn())) : '';
            if ($lv === 'SI' || $rv === 'SI') continue;
            $updL = $local->prepare("UPDATE tab_facturas SET `$col` = 'NO' WHERE id_factura = ? AND UPPER(TRIM(COALESCE(`$col`,''))) NOT IN ('SI','NO','')");
            $updL->execute(array($id));
            $n += $updL->rowCount();
            $updR = $remoto->prepare("UPDATE tab_facturas SET `$col` = 'NO' WHERE id_factura = ? AND UPPER(TRIM(COALESCE(`$col`,''))) NOT IN ('SI','NO','')");
            $updR->execute(array($id));
            $n += $updR->rowCount();
        }
    }
    return $n;
}

// De "programa.php (razón)" a array de programas para la alerta del header.
function td_programa_nombre($texto) {
    $texto = preg_replace('/\s*\(.*$/', '', (string)$texto);
    $partes = preg_split('/\s*\+\s*|\s+\/\s+/', $texto);
    $nombres = array();
    foreach ($partes as $p) {
        $p = trim($p);
        if ($p !== '') $nombres[$p] = 1;
    }
    return array_keys($nombres);
}

// --- Caché compartida (evita escanear 40.000 filas en cada request) ---
if (is_file($td_cache) && (time() - (int)filemtime($td_cache) < $td_ttl)) {
    $td_raw = @file_get_contents($td_cache);
    $td_dato = json_decode((string)$td_raw, true);
    if (is_array($td_dato) && isset($td_dato['estado'])) {
        if (isset($td_dato['total']) && (int)$td_dato['total'] > 0) {
            @auto_reparacion_kick(dirname(__DIR__));
        }
        echo json_encode($td_dato);
        exit;
    }
}

$td_tablas = array(
    'tab_clientes'      => array('pk' => 'id_cliente',   'label' => 'clientes'),
    'tab_productos'     => array('pk' => 'id_producto',  'label' => 'productos'),
    'tab_correlativos'  => array('pk' => 'id_correlativo', 'label' => 'correlativos'),
    'tab_facturas'      => array('pk' => 'id_factura',   'label' => 'facturas'),
    'tab_facturas_reng' => array('pk' => 'id_fact_reng', 'label' => 'renglones'),
);

// Programa probable según la columna que quedó distinta (para indicar qué reparar).
$td_reglas = array(
    'tab_clientes' => array(
        'activo'       => 'actualizar_estado_cliente.php (botón ACTIVO en buscar_clientes*.php)',
        'especialidad' => 'clientes_crear_validar.php (alta de cliente / texto con emoji)',
        'hora_reg'     => 'clientes_crear_validar.php (alta de cliente)',
        'descuento'    => 'edición del cliente en la web (remoto manda en descuento; se baja solo al local)',
    ),
    'tab_facturas' => array(
        'whatsapp_notificado' => 'notificador-facturas/notificador_local.js + notificador del hosting (SI gana sobre NO)',
        'comision_2'          => 'pedido_factura_rapido_guardar.php + crear_factura_nuevo_validar.php + pagar_comision_2_validar.php (ya alinean; sincronizar filas previas)',
        'comision_8'          => 'pedido_factura_rapido_guardar.php + crear_factura_nuevo_validar.php + pagar_comision_8_validar.php (ya alinean; sincronizar filas previas)',
        'comision_cliente_nuevo' => 'reportes de comisiones (ya replican al remoto; sincronizar filas previas)',
        'comision_por_despacho' => 'comisiones_por_despacho.php + reportes de visitas (ya replican al remoto)',
        'comision_transporte_pagada' => 'pagar_comisiones_transporte_validar.php + pagar_comisiones_transporte_masivo.php (ahora replican al remoto)',
        'direcciongoogle'     => 'pedido_factura_rapido_guardar.php + buscar_proveedores.php + reportes (ya alinean; sincronizar filas previas)',
        'hora_reg'            => 'pedido_factura_rapido_guardar.php + notificador del hosting (ya se alinea al crear la factura)',
    ),
    'tab_facturas_reng' => array(
        'volumen'       => 'pedido_factura_rapido_guardar.php + crear_factura_nuevo_validar.php (ya alinean)',
        'volumen_total' => 'pedido_factura_rapido_guardar.php + factura_full_reporte.php + reportes (ya replican; sincronizar filas previas)',
        'peso'          => 'pedido_factura_rapido_guardar.php + crear_factura_nuevo_validar.php (ya alinean)',
        'peso_total'    => 'pedido_factura_rapido_guardar.php + factura_full_reporte.php + reportes (ya replican; sincronizar filas previas)',
    ),
);
$causas = array();

try {
    // Los archivos de conexión imprimen espacios/saltos: se descarta ese output.
    ob_start();
    require_once(__DIR__ . '/../coneccion/conexion.php');
    $td_local = $pdo_conn;
    unset($pdo_conn);
    require_once(__DIR__ . '/../coneccion/conexion2.php');
    $td_remoto = $pdo_conn;
    unset($pdo_conn);
    ob_end_clean();

    foreach (array($td_local, $td_remoto) as $db) {
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->exec("SET NAMES utf8");
        $db->exec("SET SESSION group_concat_max_len = 16777216");
    }

    // La web manda en clientes y notificaciones. Se alinean antes de comparar
    // para que el header no quede mostrando diferencias que ya se corrigieron.
    try {
        td_pull_clientes($td_local, $td_remoto);
        td_pull_whatsapp($td_local, $td_remoto);
    } catch (Throwable $td_e) {
        // No bloquear la comparación si el remoto no responde.
    }

    $detalle = array();
    $partes  = array();
    $total   = 0;

    foreach ($td_tablas as $tabla => $cfg) {
        $cols = array();
        foreach ($td_local->query("SHOW COLUMNS FROM `$tabla`") as $c) {
            $cols[] = $c['Field'];
        }
        $lista = '`' . implode('`,`', $cols) . '`';
        $pk    = $cfg['pk'];

        // Huella agregada: una sola fila por tabla, comparable entre servidores.
        $sql = "SELECT COUNT(*) n, MD5(GROUP_CONCAT(fp ORDER BY `$pk` SEPARATOR '')) fp
                FROM (SELECT `$pk`, MD5(CONCAT_WS('|', $lista)) fp FROM `$tabla`) x";
        $lf = $td_local->query($sql)->fetch(PDO::FETCH_ASSOC);
        $rf = $td_remoto->query($sql)->fetch(PDO::FETCH_ASSOC);

        $n_local  = (int)$lf['n'];
        $n_remoto = (int)$rf['n'];
        $igual    = ($n_local === $n_remoto && (string)$lf['fp'] === (string)$rf['fp']);

        $info = array(
            'label'      => $cfg['label'],
            'local'      => $n_local,
            'remoto'     => $n_remoto,
            'diff'       => $igual ? 0 : 1,
            'insertar'   => 0,
            'actualizar' => 0,
            'borrar'     => 0,
            'filas'      => 0,
        );

        if (!$igual) {
            // Solo en tablas con diferencias se baja el detalle por fila.
            $sel = "SELECT `$pk` id, MD5(CONCAT_WS('|', $lista)) fp FROM `$tabla`";
            $lm = array();
            foreach ($td_local->query($sel) as $x) $lm[(string)$x['id']] = $x['fp'];
            $rm = array();
            foreach ($td_remoto->query($sel) as $x) $rm[(string)$x['id']] = $x['fp'];

            $ins = 0;
            $upd = 0;
            $del = 0;
            $ids_diff = array();
            foreach ($lm as $k => $v) {
                if (!isset($rm[$k])) { $ins++; $ids_diff[] = $k; }
                elseif ($v !== $rm[$k]) { $upd++; $ids_diff[] = $k; }
            }
            foreach ($rm as $k => $v) {
                if (!isset($lm[$k])) { $del++; $ids_diff[] = $k; }
            }

            // Columnas exactas que cambiaron (solo en esas filas) para saber qué programa las escribió.
            $columnas = array();
            $ids_diff = array_slice($ids_diff, 0, 200);
            if ($ids_diff) {
                $marks = implode(',', array_fill(0, count($ids_diff), '?'));
                $ql = $td_local->prepare("SELECT * FROM `$tabla` WHERE `$pk` IN ($marks)");
                $ql->execute($ids_diff);
                $filas_l = array();
                foreach ($ql->fetchAll(PDO::FETCH_ASSOC) as $x) $filas_l[(string)$x[$pk]] = $x;
                $qr = $td_remoto->prepare("SELECT * FROM `$tabla` WHERE `$pk` IN ($marks)");
                $qr->execute($ids_diff);
                $filas_r = array();
                foreach ($qr->fetchAll(PDO::FETCH_ASSOC) as $x) $filas_r[(string)$x[$pk]] = $x;

                foreach ($filas_l as $id => $row) {
                    $otra = isset($filas_r[$id]) ? $filas_r[$id] : array();
                    foreach ($row as $col => $valor) {
                        if (!array_key_exists($col, $otra) || (string)$valor !== (string)$otra[$col]) {
                            $columnas[$col] = 1;
                        }
                    }
                }
                foreach ($filas_r as $id => $row) {
                    if (!isset($filas_l[$id])) {
                        foreach ($row as $col => $valor) $columnas[$col] = 1;
                    }
                }
            }
            $info['columnas'] = array_keys($columnas);
            if (isset($td_reglas[$tabla])) {
                foreach ($td_reglas[$tabla] as $col => $programa) {
                    if (isset($columnas[$col])) $causas[$programa] = 1;
                }
            }

            $info['insertar']   = $ins;
            $info['actualizar'] = $upd;
            $info['borrar']     = $del;
            $info['filas']      = $ins + $upd + $del;
            $total             += $info['filas'];
            $partes[]           = $cfg['label'] . ' ' . $info['filas'];
        }

        $detalle[$tabla] = $info;
    }

    if ($total > 0) {
        $resp = td_respuesta(
            'diff',
            'TABLAS DESINCRONIZADAS',
            'Diferencias en ' . implode(', ', $partes) . '. Correr sincronizar_tablas_remotas.php',
            $detalle,
            $total,
            ''
        );
    } else {
        $resp = td_respuesta(
            'ok',
            'TABLAS OK',
            'Las 5 tablas locales y remotas coinciden',
            $detalle,
            0,
            ''
        );
    }
    $causas_detalle = array_keys($causas);
    $causas_corto = array();
    foreach ($causas_detalle as $texto) {
        foreach (td_programa_nombre($texto) as $nombre) {
            if ($nombre !== '') $causas_corto[$nombre] = 1;
        }
    }
    $resp['causas']         = array_keys($causas_corto);
    $resp['causas_detalle'] = $causas_detalle;
} catch (Exception $e) {
    $resp = td_respuesta(
        'error',
        'TABLAS: SIN VERIFICAR',
        'No se pudo comparar local vs remoto: ' . $e->getMessage(),
        array(),
        0,
        $e->getMessage()
    );
}

@file_put_contents($td_cache, json_encode($resp), LOCK_EX);
if (isset($resp['total']) && (int)$resp['total'] > 0) {
    @auto_reparacion_kick(dirname(__DIR__));
}
echo json_encode($resp);
