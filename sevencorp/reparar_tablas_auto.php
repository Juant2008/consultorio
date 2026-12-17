<?php
/**
 * reparar_tablas_auto.php
 *
 * Auto-reparador de las 5 tablas espejo (local <-> remoto).
 *
 * Políticas:
 *  - tab_clientes: manda la web (remoto). Se copia a local; los clientes que
 *    existan solo en un lado se insertan en el otro (nunca se borra).
 *  - tab_productos / tab_correlativos / tab_facturas / tab_facturas_reng:
 *    manda local. Las filas que existan solo en un lado se insertan en el otro
 *    (nunca se borra).
 *  - tab_facturas_reng: volumen_total y peso_total se recalculan con
 *    v.volumen*c.cantidad y v.peso*c.cantidad antes de comparar.
 *  - whatsapp_notificado / whatsapp_mora: si cualquier lado dice SI, se pone
 *    SI en ambos. Nunca se baja un SI.
 *
 * Uso:
 *   C:\xampp\php\php.exe C:\xampp\htdocs\sevencorp\reparar_tablas_auto.php
 *
 * Log: modules/auto_reparacion.log
 */

set_time_limit(240);
ini_set('memory_limit', '512M');
@ini_set('mysqlnd.net_read_timeout', '20');
@ini_set('mysqlnd.net_write_timeout', '20');
date_default_timezone_set('America/Caracas');

$root = __DIR__;
$logFile  = $root . '/modules/auto_reparacion.log';
$lockFile = $root . '/modules/auto_reparacion.lock';
$pidFile  = $root . '/modules/auto_reparacion.pid';

// Watchdog: si un proceso anterior quedó colgado más de 90 segundos, se mata
// y se libera el lock para que la siguiente pasada pueda trabajar.
if (is_file($pidFile) && (time() - (int)@filemtime($pidFile) > 90)) {
    $oldPid = (int)trim((string)@file_get_contents($pidFile));
    if ($oldPid > 0) @exec('taskkill /F /PID ' . $oldPid . ' 2>&1');
    @unlink($lockFile);
    @unlink($pidFile);
    @file_put_contents($logFile, date('Y-m-d H:i:s') . " Watchdog: proceso $oldPid colgado; detenido.\n", FILE_APPEND);
}

// El botón del header desactiva las pasadas automáticas. El .bat manual
// pasa --force y siempre repara.
$force = in_array('--force', $argv ?? array(), true);
if (!$force && is_file($root . '/modules/auto_reparacion.disabled')) {
    echo "Auto-reparación desactivada. Use --force para ejecutar igual.\n";
    exit(0);
}

$lock = @fopen($lockFile, 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    echo "Ya hay una reparación automática en curso.\n";
    exit(0);
}
@file_put_contents($pidFile, (string)getmypid());
register_shutdown_function(function () use ($pidFile) {
    @unlink($pidFile);
});

function auto_log($msg) {
    global $logFile;
    if (is_file($logFile) && filesize($logFile) > 2 * 1024 * 1024) {
        @rename($logFile, $logFile . '.1');
    }
    $line = date('Y-m-d H:i:s') . ' ' . $msg . PHP_EOL;
    @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
    echo $line;
}

// Si el header ya comparó y no hay diferencias, no hace falta escanear las
// 40.000 filas otra vez. Si hay diferencias, se procesan solo las tablas
// afectadas. Si la caché está vieja (más de 5 min), se revisan todas.
$cacheFile = $root . '/modules/cache_tablas_diff.json';
$tablasProcesar = array('tab_clientes', 'tab_productos', 'tab_correlativos', 'tab_facturas', 'tab_facturas_reng');
if (is_file($cacheFile) && (time() - (int)filemtime($cacheFile) < 300)) {
    $cache = json_decode((string)@file_get_contents($cacheFile), true);
    if (is_array($cache) && isset($cache['total']) && (int)$cache['total'] === 0) {
        auto_log('Sin diferencias según el header; no hace falta escanear.');
        flock($lock, LOCK_UN);
        fclose($lock);
        exit(0);
    }
    if (is_array($cache) && !empty($cache['tablas'])) {
        $solo = array();
        foreach ($cache['tablas'] as $t => $info) {
            if (!empty($info['diff'])) $solo[] = $t;
        }
        if ($solo) $tablasProcesar = $solo;
    }
}

function auto_pk($tabla) {
    $map = array(
        'tab_clientes'      => 'id_cliente',
        'tab_productos'     => 'id_producto',
        'tab_correlativos'  => 'id_correlativo',
        'tab_facturas'      => 'id_factura',
        'tab_facturas_reng' => 'id_fact_reng',
    );
    return isset($map[$tabla]) ? $map[$tabla] : null;
}

function auto_cols(PDO $db, $tabla) {
    $cols = array();
    foreach ($db->query("SHOW COLUMNS FROM `$tabla`") as $c) {
        $cols[] = $c['Field'];
    }
    return $cols;
}

function auto_hashes(PDO $db, $tabla, $pk, array $cols) {
    $lista = '`' . implode('`,`', $cols) . '`';
    $out = array();
    foreach ($db->query("SELECT `$pk`, MD5(CONCAT_WS('|', $lista)) AS fp FROM `$tabla`") as $r) {
        $out[(string)$r[$pk]] = (string)$r['fp'];
    }
    return $out;
}

function auto_fetch_ids(PDO $db, $tabla, $pk, array $cols, array $ids) {
    if (!$ids) return array();
    $lista = '`' . implode('`,`', $cols) . '`';
    $out = array();
    foreach (array_chunk($ids, 500) as $chunk) {
        $marks = implode(',', array_fill(0, count($chunk), '?'));
        $st = $db->prepare("SELECT $lista FROM `$tabla` WHERE `$pk` IN ($marks)");
        $st->execute($chunk);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[(string)$r[$pk]] = $r;
        }
    }
    return $out;
}

/**
 * Inserta/actualiza filas en bloques con INSERT ... ON DUPLICATE KEY UPDATE.
 * $excludeUpdate: columnas que NO se deben pisar en filas existentes.
 */
function auto_batch(PDO $db, $tabla, $pk, array $cols, array $rows, array $excludeUpdate = array()) {
    if (!$rows) return 0;

    $lista = '`' . implode('`,`', $cols) . '`';
    $upd = array();
    foreach ($cols as $c) {
        if ($c === $pk || in_array($c, $excludeUpdate, true)) continue;
        $upd[] = "`$c`=VALUES(`$c`)";
    }
    $updSql = $upd ? ' ON DUPLICATE KEY UPDATE ' . implode(',', $upd) : '';

    $hechos = 0;
    foreach (array_chunk($rows, 50) as $chunk) {
        $values = array();
        foreach ($chunk as $row) {
            $vals = array();
            foreach ($cols as $c) {
                $v = array_key_exists($c, $row) ? $row[$c] : null;
                $vals[] = ($v === null) ? 'NULL' : $db->quote((string)$v);
            }
            $values[] = '(' . implode(',', $vals) . ')';
        }
        $sql = "INSERT INTO `$tabla` ($lista) VALUES " . implode(',', $values) . $updSql;
        $db->exec($sql);
        $hechos += count($chunk);
    }
    return $hechos;
}

function auto_update_si(PDO $db, $tabla, $pk, $col, array $ids) {
    $n = 0;
    foreach (array_chunk($ids, 500) as $chunk) {
        $marks = implode(',', array_fill(0, count($chunk), '?'));
        $st = $db->prepare("UPDATE `$tabla` SET `$col` = 'SI' WHERE UPPER(TRIM(`$col`)) <> 'SI' AND `$pk` IN ($marks)");
        $st->execute($chunk);
        $n += $st->rowCount();
    }
    return $n;
}

// ---------------------------------------------------------------- conexiones
$t = (string)@file_get_contents($root . '/coneccion/conexion2.php');
preg_match("/usuario_db\s*=\s*'([^']+)'/", $t, $u);
preg_match("/contrasena_db\s*=\s*'([^']+)'/", $t, $p);
preg_match('/host=([^;]+)/', $t, $h);
preg_match("/dbname=([^']+)/", $t, $d);
if (empty($u[1]) || empty($p[1]) || empty($h[1]) || empty($d[1])) {
    auto_log('ERROR: no se pudo leer la conexión remota desde conexion2.php');
    exit(1);
}

$local  = new PDO('mysql:host=localhost;dbname=venezon;charset=utf8', 'root', '');
try {
    $remoto = new PDO("mysql:host={$h[1]};dbname={$d[1]};charset=utf8", $u[1], $p[1]);
} catch (Throwable $e) {
    auto_log('Remoto no disponible: ' . $e->getMessage());
    flock($lock, LOCK_UN);
    fclose($lock);
    exit(1);
}
foreach (array($local, $remoto) as $db) {
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
}
$remoto->exec('SET NAMES utf8');
$remoto->setAttribute(PDO::ATTR_TIMEOUT, 20);
try { $remoto->exec('SET SESSION max_execution_time=30000'); } catch (Throwable $e) {}
try { $local->exec('SET SESSION max_execution_time=60000'); } catch (Throwable $e) {}

auto_log('=== INICIO auto-reparación ===');

// Primero vaciar la cola de reintentos pendientes.
try {
    require_once $root . '/includes/remote_retry.php';
    $rr = rr_procesar_cola(50);
    if (!empty($rr['procesados']) || !empty($rr['pendientes'])) {
        auto_log("Cola de reintentos: {$rr['procesados']} aplicado(s), {$rr['pendientes']} pendiente(s).");
    }
} catch (Throwable $e) {
    auto_log('Aviso cola de reintentos: ' . $e->getMessage());
}

$resumen = array();
$totalCambios = 0;

try {
    foreach ($tablasProcesar as $tabla) {
        $pk = auto_pk($tabla);
        $cols = array_values(array_intersect(auto_cols($local, $tabla), auto_cols($remoto, $tabla)));
        if (!$pk || !$cols) {
            auto_log("$tabla: sin columnas comunes; se omite.");
            continue;
        }
        auto_log("$tabla: comparando...");

        // Comparar primero solo hashes (32 caracteres por fila) para no
        // traer por internet las descripciones completas de 6.500 productos.
        $HL = auto_hashes($local, $tabla, $pk, $cols);
        $HR = auto_hashes($remoto, $tabla, $pk, $cols);
        $soloLocalIds  = array_keys(array_diff_key($HL, $HR));
        $soloRemotoIds = array_keys(array_diff_key($HR, $HL));
        $difIds = array();
        foreach ($HL as $id => $fp) {
            if (isset($HR[$id]) && $HR[$id] !== $fp) $difIds[] = (string)$id;
        }
        $L = auto_fetch_ids($local, $tabla, $pk, $cols, array_merge($soloLocalIds, $difIds));
        $R = auto_fetch_ids($remoto, $tabla, $pk, $cols, array_merge($soloRemotoIds, $difIds));

        // Renglones: corregir totales con el volumen/peso real del producto.
        $fixLocal = array();
        if ($tabla === 'tab_facturas_reng') {
            $productos = array();
            foreach ($local->query('SELECT id_producto, volumen, peso FROM tab_productos') as $prod) {
                $productos[(string)$prod['id_producto']] = $prod;
            }
            foreach ($L as $id => $fila) {
                $pid = (string)$fila['id_producto'];
                if (!isset($productos[$pid])) continue;
                $cant = (float)$fila['cantidad'];
                $vol  = round((float)$productos[$pid]['volumen'] * $cant, 6);
                $pes  = round((float)$productos[$pid]['peso'] * $cant, 4);
                $dv = abs((float)$fila['volumen_total'] - $vol);
                $dp = abs((float)$fila['peso_total'] - $pes);
                if ($dv > 0.0000005 || $dp > 0.00005) {
                    $L[$id]['volumen_total'] = $vol;
                    $L[$id]['peso_total']   = $pes;
                    $fixLocal[$id] = $L[$id];
                }
            }
            if ($fixLocal) {
                $n = auto_batch($local, $tabla, $pk, $cols, $fixLocal);
                $resumen[] = "$tabla: $n totales corregidos en local";
                $totalCambios += $n;
            }
        }

        // Facturas: comision_por_despacho se calcula con total_desc*0.02 en
        // LA GUAIRA/HIGUEROTE. Se fija en ambos lados para que ningún reporte
        // con otra fórmula vuelva a crear la diferencia.
        if ($tabla === 'tab_facturas') {
            $fixL = array();
            $fixR = array();
            foreach ($L as $id => $fila) {
                $zona = strtoupper(trim((string)$fila['zona']));
                if ($zona !== 'LA GUAIRA' && $zona !== 'HIGUEROTE') continue;
                $esperado = round((float)$fila['total_desc'] * 0.02, 2);
                if (abs((float)$fila['comision_por_despacho'] - $esperado) > 0.000001) {
                    $fixL[$id] = $esperado;
                    $L[$id]['comision_por_despacho'] = $esperado;
                }
                if (isset($R[$id]) && abs((float)$R[$id]['comision_por_despacho'] - $esperado) > 0.000001) {
                    $fixR[$id] = $esperado;
                    $R[$id]['comision_por_despacho'] = $esperado;
                }
            }
            if ($fixL) {
                $st = $local->prepare('UPDATE tab_facturas SET comision_por_despacho=? WHERE id_factura=?');
                foreach ($fixL as $id => $val) $st->execute(array($val, $id));
                $resumen[] = 'tab_facturas: ' . count($fixL) . ' comisiones por despacho corregidas en local';
                $totalCambios += count($fixL);
                auto_log('tab_facturas: ' . count($fixL) . ' comisiones por despacho corregidas en local.');
            }
            if ($fixR) {
                $st = $remoto->prepare('UPDATE tab_facturas SET comision_por_despacho=? WHERE id_factura=?');
                foreach ($fixR as $id => $val) $st->execute(array($val, $id));
                $resumen[] = 'tab_facturas: ' . count($fixR) . ' comisiones por despacho corregidas en remoto';
                $totalCambios += count($fixR);
                auto_log('tab_facturas: ' . count($fixR) . ' comisiones por despacho corregidas en remoto.');
            }

            // WhatsApp: si algún lado dice SI, se pone SI en ambos; si no,
            // cualquier valor inválido (ER, etc.) se normaliza a NO.
            $waL = array();
            $waR = array();
            foreach ($L as $id => $fila) {
                if (!isset($R[$id])) continue;
                $rr = $R[$id];
                $cambiaL = false;
                $cambiaR = false;
                foreach (array('whatsapp_notificado', 'whatsapp_mora') as $col) {
                    if (!array_key_exists($col, $fila) || !array_key_exists($col, $rr)) continue;
                    $lv = strtoupper(trim((string)$fila[$col]));
                    $rv = strtoupper(trim((string)$rr[$col]));
                    $target = ($lv === 'SI' || $rv === 'SI') ? 'SI' : 'NO';
                    if ($lv !== $target) {
                        $fila[$col] = $target;
                        $cambiaL = true;
                    }
                    if ($rv !== $target) {
                        $R[$id][$col] = $target;
                        $cambiaR = true;
                    }
                }
                if ($cambiaL) {
                    $L[$id] = $fila;
                    $waL[$id] = $fila;
                }
                if ($cambiaR) {
                    $waR[$id] = $R[$id];
                }
            }
            if ($waL) {
                $st = $local->prepare('UPDATE tab_facturas SET whatsapp_notificado=?, whatsapp_mora=? WHERE id_factura=?');
                foreach ($waL as $id => $fila) {
                    $st->execute(array($fila['whatsapp_notificado'], $fila['whatsapp_mora'], $id));
                }
                $resumen[] = 'tab_facturas: ' . count($waL) . ' estados WhatsApp normalizados en local';
                $totalCambios += count($waL);
                auto_log('tab_facturas: ' . count($waL) . ' estados WhatsApp normalizados en local.');
            }
            if ($waR) {
                $st = $remoto->prepare('UPDATE tab_facturas SET whatsapp_notificado=?, whatsapp_mora=? WHERE id_factura=?');
                foreach ($waR as $id => $fila) {
                    $st->execute(array($fila['whatsapp_notificado'], $fila['whatsapp_mora'], $id));
                }
                $resumen[] = 'tab_facturas: ' . count($waR) . ' estados WhatsApp normalizados en remoto';
                $totalCambios += count($waR);
                auto_log('tab_facturas: ' . count($waR) . ' estados WhatsApp normalizados en remoto.');
            }
        }

        $soloLocal = array();
        $soloRemoto = array();
        $difLocal = array();
        $difRemoto = array();

        foreach ($L as $id => $lr) {
            if (!isset($R[$id])) { $soloLocal[$id] = $lr; continue; }
            $rr = $R[$id];
            foreach ($cols as $c) {
                if ($c === $pk) continue;
                if ((string)$lr[$c] !== (string)$rr[$c]) {
                    $difLocal[$id]  = $lr;
                    $difRemoto[$id] = $rr;
                    break;
                }
            }
        }
        foreach ($R as $id => $rr) {
            if (!isset($L[$id])) $soloRemoto[$id] = $rr;
        }

        $n = 0;

        if ($tabla === 'tab_clientes') {
            // La web manda: filas existentes -> local con valores del remoto.
            if ($difRemoto) $n += auto_batch($local, $tabla, $pk, $cols, $difRemoto);
            // Clientes nuevos en un lado -> insertarlos en el otro.
            if ($soloRemoto) $n += auto_batch($local, $tabla, $pk, $cols, $soloRemoto);
            if ($soloLocal)  $n += auto_batch($remoto, $tabla, $pk, $cols, $soloLocal);
        } else {
            // Local manda: filas existentes -> remoto con valores locales.
            $exclude = ($tabla === 'tab_facturas')
                ? array('whatsapp_notificado', 'whatsapp_mora')
                : array();
            if ($difLocal)   $n += auto_batch($remoto, $tabla, $pk, $cols, $difLocal, $exclude);
            // Filas que existen solo en un lado -> insertarlas en el otro.
            if ($soloLocal)  $n += auto_batch($remoto, $tabla, $pk, $cols, $soloLocal);
            if ($soloRemoto) $n += auto_batch($local, $tabla, $pk, $cols, $soloRemoto);
        }

        if ($n > 0) {
            $resumen[] = "$tabla: $n fila(s) reparadas";
            $totalCambios += $n;
            auto_log("$tabla: $n fila(s) reparadas.");
        } else {
            auto_log("$tabla: sin diferencias.");
        }
    }

    // WhatsApp: SI gana en ambos sentidos.
    $si = 0;
    foreach (array('whatsapp_notificado', 'whatsapp_mora') as $col) {
        $idsRemoto = array();
        foreach ($remoto->query("SELECT id_factura FROM tab_facturas WHERE UPPER(TRIM(`$col`)) = 'SI'") as $r) {
            $idsRemoto[] = (int)$r['id_factura'];
        }
        if ($idsRemoto) $si += auto_update_si($local, 'tab_facturas', 'id_factura', $col, $idsRemoto);

        $idsLocal = array();
        foreach ($local->query("SELECT id_factura FROM tab_facturas WHERE UPPER(TRIM(`$col`)) = 'SI'") as $r) {
            $idsLocal[] = (int)$r['id_factura'];
        }
        if ($idsLocal) $si += auto_update_si($remoto, 'tab_facturas', 'id_factura', $col, $idsLocal);
    }
    if ($si > 0) {
        $resumen[] = "tab_facturas: $si estado(s) WhatsApp alineados (SI gana)";
        $totalCambios += $si;
    }

    // Invalidar la caché del header.
    @unlink($root . '/modules/cache_tablas_diff.json');

    if ($totalCambios === 0) {
        auto_log('Resultado: sin diferencias.');
    } else {
        auto_log('Resultado: ' . $totalCambios . ' cambio(s). ' . implode(' | ', $resumen));
    }
} catch (Throwable $e) {
    auto_log('ERROR: ' . $e->getMessage());
}

auto_log('=== FIN auto-reparación ===');
flock($lock, LOCK_UN);
fclose($lock);
