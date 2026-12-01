<?php
/**
 * Sincroniza tablas de la BD LOCAL (venezon) hacia la BD REMOTA (one4cars).
 *
 * Modos:
 *   ?accion=verificar                -> solo compara, NO modifica nada
 *   ?accion=notificaciones           -> trae SOLO whatsapp_notificado remoto -> local
 *   ?accion=marcar_notificadas       -> marca en REMOTO las pagadas no anuladas
 *                                       que quedaron sin SI (pérdida por backup)
 *   POST accion=sincronizar + confirmar=SI (+ backup=SI opcional)
 *
 * ANTES de sincronizar local -> remota se baja UNICAMENTE whatsapp_notificado
 * desde el remoto (es el campo que actualiza el sitio en internet). Regla:
 * si el remoto dice SI, se pone SI en local; nunca se baja un SI del remoto
 * a NO. Así una factura ya notificada en internet no vuelve a quedar como NO.
 * whatsapp_mora y notificado NO se bajan (notificado ni existe en las BDs).
 * El sentido normal local -> remota sigue copiando todas las columnas.
 *
 * CLI:
 *   php sincronizar_tablas_remotas.php verificar
 *   php sincronizar_tablas_remotas.php notificaciones
 *   php sincronizar_tablas_remotas.php marcar_notificadas --dry-run
 *   php sincronizar_tablas_remotas.php marcar_notificadas   (marca y baja el SI a la local)
 *   php sincronizar_tablas_remotas.php sincronizar [--backup] [--no-backup]
 */

set_time_limit(0);
ini_set('memory_limit', '512M');

$esCli = (PHP_SAPI === 'cli');

// ---------- Conexiones ----------
require_once(__DIR__ . '/coneccion/conexion.php');   // $pdo_conn LOCAL
$local = $pdo_conn;
unset($pdo_conn);

require_once(__DIR__ . '/coneccion/conexion2.php');  // $pdo_conn REMOTO
$remote = $pdo_conn;
unset($pdo_conn);

foreach (array($local, $remote) as $db) {
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
}
$remote->exec("SET NAMES utf8");

// ---------- Configuración ----------
// Orden: padres primero para insertar/actualizar; al borrar se respeta el mismo orden
// pero con FOREIGN_KEY_CHECKS=0 no hay problema.
$tablas = array(
    'tab_clientes'      => 'id_cliente',
    'tab_productos'     => 'id_producto',
    'tab_correlativos'  => 'id_correlativo',
    'tab_facturas'      => 'id_factura',
    'tab_facturas_reng' => 'id_fact_reng',
);

// ÚNICO campo que el sitio en INTERNET actualiza y que por eso debe bajarse
// remoto -> local. Los demás campos NO se bajan.
// Regla: si remoto dice SI, local pasa a SI; nunca se baja un SI a NO.
$columnasRemotoALocal = array('whatsapp_notificado');

function salida($texto, $esCli) {
    if ($esCli) {
        echo $texto . "\n";
    } else {
        echo htmlspecialchars($texto, ENT_QUOTES, 'UTF-8') . "\n";
    }
    if ($esCli && function_exists('flush')) @flush();
}

function columnas(PDO $db, $tabla) {
    $cols = array();
    foreach ($db->query("SHOW COLUMNS FROM `$tabla`") as $c) {
        $cols[] = $c['Field'];
    }
    return $cols;
}

/**
 * Devuelve los campos configurados para bajar remoto -> local que existen
 * tanto en LOCAL como en REMOTO.
 */
function columnasRemotoALocal(PDO $local, PDO $remote, $tabla, array $candidatas) {
    $a = columnas($local, $tabla);
    $b = columnas($remote, $tabla);
    $comunes = array();
    foreach ($candidatas as $c) {
        if (in_array($c, $a, true) && in_array($c, $b, true)) {
            $comunes[] = $c;
        }
    }
    return $comunes;
}

/** Solo lectura: resume las diferencias de notificación. */
function resumenNotificaciones(PDO $local, PDO $remote, $tabla, $pk, array $columnas) {
    if (!$columnas) return array();
    $sel = '`' . implode('`,`', $columnas) . '`';

    $mapa = array();
    foreach ($remote->query("SELECT `$pk`, $sel FROM `$tabla`") as $f) {
        $mapa[(string)$f[$pk]] = $f;
    }

    $res = array();
    foreach ($columnas as $c) {
        $res[$c] = array('remoto_si_local_no' => 0, 'local_si_remoto_no' => 0, 'otras' => 0);
    }

    foreach ($local->query("SELECT `$pk`, $sel FROM `$tabla`") as $f) {
        $id = (string)$f[$pk];
        if (!isset($mapa[$id])) continue;
        foreach ($columnas as $c) {
            $lv = strtoupper(trim((string)$f[$c]));
            $rv = strtoupper(trim((string)$mapa[$id][$c]));
            if ($lv === $rv) continue;
            if ($rv === 'SI' && $lv !== 'SI') {
                $res[$c]['remoto_si_local_no']++;
            } elseif ($lv === 'SI' && $rv !== 'SI') {
                $res[$c]['local_si_remoto_no']++;
            } else {
                $res[$c]['otras']++;
            }
        }
    }
    return $res;
}

/**
 * BAJA remoto -> local SOLO los campos indicados (configurados arriba).
 * No escribe en el remoto: eso lo hace después la sincronización normal.
 * Regla: únicamente se baja un SI del remoto; nunca se baja un NO.
 */
/**
 * Baja una columna completa remoto -> local, sin reglas de SI/NO.
 * Se usa para descuento: la web es la que manda en ese campo y puede tanto
 * activarlo como quitarlo.
 */
function traerCampoRemotoALocal(PDO $local, PDO $remote, $tabla, $pk, $columna, $esCli) {
    $mapa = array();
    foreach ($remote->query("SELECT `$pk`, `$columna` FROM `$tabla`") as $f) {
        $mapa[(string)$f[$pk]] = $f[$columna];
    }
    $st = $local->prepare("UPDATE `$tabla` SET `$columna` = ? WHERE `$pk` = ?");
    $n = 0;
    $local->beginTransaction();
    try {
        foreach ($local->query("SELECT `$pk`, `$columna` FROM `$tabla`") as $f) {
            $id = (string)$f[$pk];
            if (!array_key_exists($id, $mapa)) continue;
            if ((string)$f[$columna] === (string)$mapa[$id]) continue;
            $st->execute(array($mapa[$id], $id));
            $n++;
        }
        $local->commit();
    } catch (Exception $e) {
        if ($local->inTransaction()) $local->rollBack();
        throw $e;
    }
    salida("Remoto -> local: $n valores de $columna actualizados.", $esCli);
    return $n;
}

function traerNotificacionesRemotoALocal(PDO $local, PDO $remote, $tabla, $pk, array $columnas, $esCli) {
    if (!$columnas) {
        salida('No hay columnas configuradas para bajar: nada que hacer.', $esCli);
        return;
    }
    $sel = '`' . implode('`,`', $columnas) . '`';

    // Valores del remoto
    $mapaRemoto = array();
    foreach ($remote->query("SELECT `$pk`, $sel FROM `$tabla`") as $f) {
        $mapaRemoto[(string)$f[$pk]] = $f;
    }

    $stmt = array();
    foreach ($columnas as $c) {
        $stmt[$c] = $local->prepare("UPDATE `$tabla` SET `$c` = ? WHERE `$pk` = ?");
    }

    $actualizados = 0;
    $local->beginTransaction();
    try {
        foreach ($local->query("SELECT `$pk`, $sel FROM `$tabla`") as $lf) {
            $id = (string)$lf[$pk];
            if (!isset($mapaRemoto[$id])) continue;
            $rf = $mapaRemoto[$id];
            foreach ($columnas as $c) {
                $lv = strtoupper(trim((string)$lf[$c]));
                $rv = strtoupper(trim((string)$rf[$c]));
                // Solo si el remoto marcó SI y la local todavía no
                if ($rv !== 'SI' || $lv === 'SI') continue;
                $stmt[$c]->execute(array($rf[$c], $id));
                $actualizados++;
            }
        }
        $local->commit();
    } catch (Exception $e) {
        if ($local->inTransaction()) $local->rollBack();
        throw $e;
    }

    salida("Remoto -> local: $actualizados campos actualizados (" . implode(', ', $columnas) . ').', $esCli);
}

/**
 * Marca como NOTIFICADAS en el REMOTO solo las facturas que ya están pagadas
 * Y notificadas en la LOCAL (whatsapp_notificado='SI'), para no inventar avisos.
 * Opcionalmente incluye las anuladas (por defecto NO).
 * Después baja el SI a la local para que un sync local->remoto no lo revierta.
 */
function marcarNotificadasRemoto(PDO $local, PDO $remote, $esCli, $dryRun, $incluirAnuladas) {
    $col = 'whatsapp_notificado';
    $existe = $remote->query("SHOW COLUMNS FROM tab_facturas LIKE '$col'")->fetchColumn();
    if (!$existe) {
        salida("La columna $col no existe en el remoto; nada que marcar.", $esCli);
        return 0;
    }

    $where = "($col IS NULL OR $col = '' OR UPPER(TRIM($col)) <> 'SI')
              AND UPPER(TRIM(pagada)) = 'SI'";
    if (!$incluirAnuladas) {
        $where .= " AND (anulado IS NULL OR TRIM(anulado) = '' OR LOWER(TRIM(anulado)) = 'no')";
    }

    // Only mark when the LOCAL copy also says the invoice was paid and actually notified.
    // This prevents inventing a WhatsApp notification that never happened.
    $idsLocal = array();
    $sqlLocal = "SELECT id_factura FROM tab_facturas
                 WHERE UPPER(TRIM(pagada)) = 'SI'
                   AND UPPER(TRIM(whatsapp_notificado)) = 'SI'";
    foreach ($local->query($sqlLocal) as $f) {
        $idsLocal[(int)$f['id_factura']] = 1;
    }

    $ids = array();
    foreach ($remote->query("SELECT id_factura, nro_factura, fecha_reg FROM tab_facturas WHERE $where ORDER BY id_factura") as $f) {
        $id = (int)$f['id_factura'];
        if (isset($idsLocal[$id])) $ids[] = $id;
    }

    $excluidas = 0;
    if (!$incluirAnuladas) {
        $excluidas = (int)$remote->query("SELECT COUNT(*) FROM tab_facturas
            WHERE ($col IS NULL OR $col = '' OR UPPER(TRIM($col)) <> 'SI')
              AND UPPER(TRIM(pagada)) = 'SI'
              AND LOWER(TRIM(anulado)) = 'si'")->fetchColumn();
    }

    salida("Candidatas a marcar en REMOTO: " . count($ids) .
           ($excluidas ? " (se excluyen $excluidas anuladas)" : ''), $esCli);

    if (!$ids) {
        salida('No hay facturas que marcar.', $esCli);
        return 0;
    }
    if ($dryRun) {
        salida('DRY RUN: NO se modificó ninguna fila. Ejemplo: ' . implode(', ', array_slice($ids, 0, 30)) .
               (count($ids) > 30 ? ' ...' : ''), $esCli);
        return 0;
    }

    $marcadas = 0;
    $remote->beginTransaction();
    try {
        foreach (array_chunk($ids, 200) as $chunk) {
            $marks = implode(',', array_fill(0, count($chunk), '?'));
            $st = $remote->prepare("UPDATE tab_facturas SET `$col` = 'SI' WHERE id_factura IN ($marks)");
            $st->execute($chunk);
            $marcadas += $st->rowCount();
        }
        $remote->commit();
    } catch (Exception $e) {
        if ($remote->inTransaction()) $remote->rollBack();
        throw $e;
    }
    salida("REMOTO: $marcadas facturas marcadas como whatsapp_notificado = SI.", $esCli);
    return $marcadas;
}

function autoIncrement(PDO $db, $tabla) {
    $st = $db->query("SHOW TABLE STATUS LIKE " . $db->quote($tabla))->fetch(PDO::FETCH_ASSOC);
    return ($st && $st['Auto_increment'] !== null) ? (int)$st['Auto_increment'] : null;
}

function hashFila(array $fila, array $cols) {
    $partes = array();
    foreach ($cols as $c) {
        $v = $fila[$c];
        $partes[] = ($v === null) ? "\x02NULL" : ("\x01" . (string)$v);
    }
    return md5(implode("\x1F", $partes));
}

/**
 * Compara una tabla completa y devuelve qué hay que insertar/actualizar/borrar en remoto.
 */
function analizarTabla(PDO $local, PDO $remote, $tabla, $pk) {
    $colsLocal  = columnas($local, $tabla);
    $colsRemote = columnas($remote, $tabla);

    $faltanEnRemoto = array_diff($colsLocal, $colsRemote);
    if ($faltanEnRemoto) {
        throw new Exception("El remoto no tiene las columnas: " . implode(', ', $faltanEnRemoto));
    }
    $extraEnRemoto = array_diff($colsRemote, $colsLocal);

    $listaCols = '`' . implode('`,`', $colsLocal) . '`';

    // Mapa remoto: PK => hash de la fila (no guardamos la fila completa para ahorrar memoria)
    $mapaRemoto = array();
    $q = $remote->query("SELECT $listaCols FROM `$tabla`");
    while ($fila = $q->fetch(PDO::FETCH_ASSOC)) {
        $clave = (string)$fila[$pk];
        $mapaRemoto[$clave] = hashFila($fila, $colsLocal);
    }

    $insertar = array();
    $actualizar = array();
    $vistasLocal = array();

    $q = $local->query("SELECT $listaCols FROM `$tabla`");
    while ($fila = $q->fetch(PDO::FETCH_ASSOC)) {
        $clave = (string)$fila[$pk];
        $vistasLocal[$clave] = true;
        $hash = hashFila($fila, $colsLocal);
        if (!isset($mapaRemoto[$clave])) {
            $insertar[] = $fila;
        } elseif ($mapaRemoto[$clave] !== $hash) {
            $actualizar[] = $fila;
        }
    }

    // Claves que existen en remoto pero no en local -> se borran
    $borrar = array_diff_key($mapaRemoto, $vistasLocal);

    return array(
        'cols'           => $colsLocal,
        'insertar'       => $insertar,
        'actualizar'     => $actualizar,
        'borrar'         => $borrar,
        'totalLocal'     => count($vistasLocal),
        'totalRemoto'    => count($mapaRemoto),
        'extraEnRemoto'  => $extraEnRemoto,
    );
}

function hacerBackup(PDO $remote, $tabla, $sufijo) {
    $nombre = 'backup_' . $sufijo . '_' . $tabla;
    $remote->exec("CREATE TABLE `$nombre` LIKE `$tabla`");
    $remote->exec("INSERT INTO `$nombre` SELECT * FROM `$tabla`");
    return $nombre;
}

function aplicarTabla(PDO $remote, $tabla, $pk, array $cols, array $altas, array $bajas) {
    $filasAfectadas = 0;

    if ($bajas) {
        foreach (array_chunk(array_keys($bajas), 200) as $chunk) {
            $vals = array();
            foreach ($chunk as $k) {
                $vals[] = $remote->quote($k);
            }
            $filasAfectadas += $remote->exec(
                "DELETE FROM `$tabla` WHERE `$pk` IN (" . implode(',', $vals) . ")"
            );
        }
    }

    if ($altas) {
        $colList = '`' . implode('`,`', $cols) . '`';
        $placeholders = '(' . implode(',', array_fill(0, count($cols), '?')) . ')';
        $upd = array();
        foreach ($cols as $c) {
            if ($c === $pk) continue;
            // GUARD: un SI de WhatsApp nunca debe ser bajado a NO por una sync local->remota.
            if ($tabla === 'tab_facturas' && $c === 'whatsapp_notificado') continue;
            $upd[] = "`$c`=VALUES(`$c`)";
        }
        $sql = "INSERT INTO `$tabla` ($colList) VALUES $placeholders ON DUPLICATE KEY UPDATE " . implode(',', $upd);
        $stmt = $remote->prepare($sql);
        foreach ($altas as $fila) {
            $stmt->execute(array_values($fila));
            $filasAfectadas += $stmt->rowCount();
        }
    }

    return $filasAfectadas;
}

// ---------- Parámetros ----------
$accion = 'verificar';
$hacerBackup = true;
$hacerPullNotif = true;
$dryRun = false;
$incluirAnuladas = false;
$pullTrasMarcar = true;

if ($esCli) {
    $argv = $_SERVER['argv'];
    if (isset($argv[1]) && in_array($argv[1], array('verificar', 'notificaciones', 'marcar_notificadas', 'sincronizar'), true)) {
        $accion = $argv[1];
    }
    if (in_array('--no-backup', $argv, true)) $hacerBackup = false;
    if (in_array('--no-pull-notif', $argv, true)) {
        salida('AVISO: --no-pull-notif se ignora para proteger un SI de WhatsApp en el remoto.', $esCli);
        $hacerPullNotif = true;
    }
    if (in_array('--dry-run', $argv, true)) $dryRun = true;
    if (in_array('--incluir-anuladas', $argv, true)) $incluirAnuladas = true;
    if (in_array('--no-pull', $argv, true)) $pullTrasMarcar = false;
} else {
    $accion = (isset($_POST['accion'])) ? $_POST['accion'] : ((isset($_GET['accion'])) ? $_GET['accion'] : 'verificar');
    if (in_array($accion, array('sincronizar', 'notificaciones', 'marcar_notificadas'), true)) {
        if (($_POST['confirmar'] ?? '') !== 'SI') {
            $accion = 'verificar';
            salida('Debe marcar la confirmación en el formulario.', $esCli);
        }
    }
    if ($accion === 'sincronizar') {
        $hacerBackup = (($_POST['backup'] ?? '') === 'SI');
        $hacerPullNotif = true; // siempre: nunca revertir un SI remoto de WhatsApp
        if (($_POST['pull_notif'] ?? 'SI') !== 'SI') {
            salida('AVISO: el pull de whatsapp_notificado es obligatorio para no bajar un SI a NO.', $esCli);
        }
    }
    if ($accion === 'marcar_notificadas') {
        $dryRun = (($_POST['dry_run'] ?? '') === 'SI');
        $incluirAnuladas = (($_POST['incluir_anuladas'] ?? '') === 'SI');
        $pullTrasMarcar = (($_POST['pull_tras_marcar'] ?? 'SI') === 'SI');
    }
}

// Reintentos pendientes de escrituras que fallaron en el hosting.
// "verificar" sigue siendo solo lectura: los reintentos también los hace el header.
require_once(__DIR__ . '/includes/remote_retry.php');
if (!$dryRun && in_array($accion, array('sincronizar', 'notificaciones', 'marcar_notificadas'), true)) {
    $rr = rr_procesar_cola(20);
    salida(sprintf(
        'Cola de reintentos remotos: %d aplicado(s), %d pendiente(s).',
        $rr['procesados'],
        $rr['pendientes']
    ), $esCli);
}

if (!$esCli && in_array($accion, array('sincronizar', 'notificaciones', 'marcar_notificadas'), true)) {
    echo "<!DOCTYPE html><html lang='es'><head><meta charset='utf-8'><title>Sincronización remota</title>";
    echo "<style>body{font-family:Segoe UI,Arial,sans-serif;margin:24px;background:#f7f7f7}pre{background:#fff;padding:16px;border:1px solid #ddd;white-space:pre-wrap}a{color:#0066cc}</style></head><body>";
    $titulos = array(
        'notificaciones'     => 'Estados de notificación: remoto → local',
        'marcar_notificadas' => 'Marcar como notificadas en el REMOTO',
        'sincronizar'        => 'Sincronización local → remota',
    );
    echo "<h2>{$titulos[$accion]}</h2><pre>";
}

$errores = array();
$resultados = array();
$sufijo = date('Ymd_His');
$columnasRemoto = columnasRemotoALocal($local, $remote, 'tab_facturas', $columnasRemotoALocal);
// descuento del cliente lo edita la web (remoto). Se baja siempre a local
// antes de sincronizar, para no revertir un cambio hecho en internet.

if ($accion === 'marcar_notificadas') {
    salida('=== MARCAR NOTIFICADAS EN REMOTO (pagadas, no anuladas) ===', $esCli);
    try {
        $marcadas = marcarNotificadasRemoto($local, $remote, $esCli, $dryRun, $incluirAnuladas);
        if ($marcadas > 0 && $pullTrasMarcar && !$dryRun) {
            salida('', $esCli);
            salida('=== BAJANDO EL SI A LA LOCAL (evita reenvío y reversión) ===', $esCli);
            traerNotificacionesRemotoALocal($local, $remote, 'tab_facturas', 'id_factura', $columnasRemoto, $esCli);
        }
    } catch (Exception $e) {
        $errores[] = 'Error al marcar notificadas: ' . $e->getMessage();
    }
} elseif ($accion === 'verificar') {
    salida('=== ESTADOS DE NOTIFICACIÓN (solo lectura) ===', $esCli);
    $resumen = resumenNotificaciones($local, $remote, 'tab_facturas', 'id_factura', $columnasRemoto);
    if (!$resumen) {
        salida('No hay columnas configuradas presentes en ambas bases.', $esCli);
    }
    foreach ($resumen as $col => $n) {
        salida(sprintf(
            '  %-20s remoto SI / local NO: %-5d | local SI / remoto NO: %-5d | otros: %d',
            $col, $n['remoto_si_local_no'], $n['local_si_remoto_no'], $n['otras']
        ), $esCli);
    }
    salida('', $esCli);
} elseif ($accion === 'notificaciones') {
    salida('=== BAJANDO whatsapp_notificado (remoto -> local, SOLO SI) ===', $esCli);
    try {
        traerNotificacionesRemotoALocal($local, $remote, 'tab_facturas', 'id_factura', $columnasRemoto, $esCli);
    } catch (Exception $e) {
        $errores[] = 'Error al bajar notificaciones: ' . $e->getMessage();
    }
} elseif ($accion === 'sincronizar' && $hacerPullNotif) {
    salida('=== BAJANDO whatsapp_notificado ANTES DE SINCRONIZAR (SOLO SI) ===', $esCli);
    try {
        traerNotificacionesRemotoALocal($local, $remote, 'tab_facturas', 'id_factura', $columnasRemoto, $esCli);
    } catch (Exception $e) {
        $errores[] = 'Error al bajar notificaciones: ' . $e->getMessage();
    }
    salida('=== BAJANDO descuento de clientes (remoto -> local) ===', $esCli);
    try {
        traerCampoRemotoALocal($local, $remote, 'tab_clientes', 'id_cliente', 'descuento', $esCli);
    } catch (Exception $e) {
        $errores[] = 'Error al bajar descuentos de clientes: ' . $e->getMessage();
    }
} elseif ($accion === 'sincronizar') {
    salida('AVISO: NO se bajó whatsapp_notificado desde el remoto (--no-pull-notif).', $esCli);
}

if (!in_array($accion, array('notificaciones', 'marcar_notificadas'), true)) {
    try {
        foreach ($tablas as $tabla => $pk) {
            $info = analizarTabla($local, $remote, $tabla, $pk);
            $resultados[$tabla] = $info;

            salida(sprintf(
                "%-20s local=%-6d remoto=%-6d | insertar=%-5d actualizar=%-5d borrar=%-5d",
                $tabla,
                $info['totalLocal'],
                $info['totalRemoto'],
                count($info['insertar']),
                count($info['actualizar']),
                count($info['borrar'])
            ), $esCli);

            if ($info['extraEnRemoto']) {
                salida("  Columnas que existen solo en remoto (se conservan): " . implode(', ', $info['extraEnRemoto']), $esCli);
            }
            if ($info['borrar']) {
                $claves = array_slice(array_keys($info['borrar']), 0, 20);
                salida("  Claves a borrar en remoto: " . implode(', ', $claves) . (count($info['borrar']) > 20 ? ' ...' : ''), $esCli);
            }
        }
    } catch (Exception $e) {
        $errores[] = 'Error al comparar: ' . $e->getMessage();
    }
}

if ($accion === 'sincronizar' && !$errores) {
    salida('', $esCli);
    salida('=== SINCRONIZANDO ===', $esCli);

    try {
        // Backup de las tablas que van a cambiar
        if ($hacerBackup) {
            foreach ($resultados as $tabla => $info) {
                if ($info['insertar'] || $info['actualizar'] || $info['borrar']) {
                    $nombreBackup = hacerBackup($remote, $tabla, $sufijo);
                    salida("Backup creado en remoto: $nombreBackup", $esCli);
                }
            }
        } else {
            salida('AVISO: no se creó copia de seguridad.', $esCli);
        }

        $remote->beginTransaction();
        $remote->exec("SET FOREIGN_KEY_CHECKS=0");
        $remote->exec("SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO'");

        foreach ($resultados as $tabla => $info) {
            if (!$info['insertar'] && !$info['actualizar'] && !$info['borrar']) {
                salida("$tabla: sin cambios", $esCli);
                continue;
            }
            $altas = array_merge($info['insertar'], $info['actualizar']);
            $n = aplicarTabla($remote, $tabla, $tablas[$tabla], $info['cols'], $altas, $info['borrar']);
            salida("$tabla: $n filas afectadas", $esCli);
        }

        $remote->exec("SET FOREIGN_KEY_CHECKS=1");
        $remote->exec("SET SQL_MODE=''");
        $remote->commit();

        // AUTO_INCREMENT (DDL: va después del commit)
        foreach ($tablas as $tabla => $pk) {
            $autoLocal  = autoIncrement($local, $tabla);
            $autoRemote = autoIncrement($remote, $tabla);
            if ($autoLocal && $autoRemote !== $autoLocal) {
                $remote->exec("ALTER TABLE `$tabla` AUTO_INCREMENT = $autoLocal");
                salida("$tabla: AUTO_INCREMENT ajustado a $autoLocal", $esCli);
            }
        }

        salida('', $esCli);
        salida('=== VERIFICACIÓN FINAL ===', $esCli);
        $pendiente = 0;
        foreach ($tablas as $tabla => $pk) {
            $check = analizarTabla($local, $remote, $tabla, $pk);
            $dif = count($check['insertar']) + count($check['actualizar']) + count($check['borrar']);
            $pendiente += $dif;
            salida(sprintf("%-20s %s", $tabla, $dif === 0 ? 'IDÉNTICA ✓' : "DIFERENCIAS: $dif"), $esCli);
        }
        salida($pendiente === 0 ? 'RESULTADO: remoto idéntico a local.' : "RESULTADO: quedan $pendiente diferencias.", $esCli);
        // Invalida la caché de la alerta del header para que refleje el estado nuevo.
        @unlink(__DIR__ . '/modules/cache_tablas_diff.json');
        $chkNotif = resumenNotificaciones($local, $remote, 'tab_facturas', 'id_factura', $columnasRemoto);
        $difNotif = 0;
        foreach ($chkNotif as $n) {
            $difNotif += $n['remoto_si_local_no'] + $n['local_si_remoto_no'] + $n['otras'];
        }
        salida($difNotif === 0 ? 'whatsapp_notificado: IDÉNTICO ✓' : "whatsapp_notificado: $difNotif diferencias", $esCli);

    } catch (Exception $e) {
        if ($remote->inTransaction()) {
            try {
                $remote->exec("SET FOREIGN_KEY_CHECKS=1");
                $remote->exec("SET SQL_MODE=''");
            } catch (Exception $ignore) {}
            $remote->rollBack();
        }
        $errores[] = 'Error al sincronizar: ' . $e->getMessage();
    }
} elseif ($accion === 'marcar_notificadas') {
    salida('', $esCli);
    salida($dryRun
        ? 'DRY RUN: el remoto NO fue modificado.'
        : 'Modo marcar: el REMOTO quedó marcado y el SI se bajó a la local.', $esCli);
} elseif ($accion === 'notificaciones') {
    salida('', $esCli);
    salida('Modo notificaciones: SOLO se bajó whatsapp_notificado del remoto. El resto de tablas NO se tocó.', $esCli);
} elseif ($accion === 'verificar') {
    salida('', $esCli);
    salida('Modo verificación: NO se modificó ninguna tabla.', $esCli);
}

if ($errores) {
    foreach ($errores as $e) salida('ERROR: ' . $e, $esCli);
}

if (!$esCli) {
    echo '</pre>';

    if ($accion !== 'marcar_notificadas') {
        echo '<form method="post" style="margin-bottom:18px">';
        echo '<input type="hidden" name="accion" value="marcar_notificadas">';
        echo '<label><input type="checkbox" name="dry_run" value="SI" checked> Solo previsualizar (NO modificar)</label><br>';
        echo '<label><input type="checkbox" name="incluir_anuladas" value="SI"> Incluir también facturas anuladas</label><br>';
        echo '<label><input type="checkbox" name="pull_tras_marcar" value="SI" checked> Bajar el SI a la local después de marcar</label><br><br>';
        echo '<label><input type="checkbox" name="confirmar" value="SI" required> Confirmo marcar como notificadas las facturas pagadas no anuladas</label><br><br>';
        echo '<button type="submit">Marcar notificadas en remoto</button>';
        echo '</form>';
    }

    if ($accion !== 'notificaciones') {
        echo '<form method="post" style="margin-bottom:18px">';
        echo '<input type="hidden" name="accion" value="notificaciones">';
        echo '<label><input type="checkbox" name="confirmar" value="SI" required> Confirmo actualizar los estados de notificación desde el remoto</label><br><br>';
        echo '<button type="submit">Traer notificaciones del remoto a la local</button>';
        echo '</form>';
    }

    if ($accion !== 'sincronizar') {
        echo '<form method="post">';
        echo '<input type="hidden" name="accion" value="sincronizar">';
        echo '<label><input type="checkbox" name="pull_notif" value="SI" checked> Bajar SOLO whatsapp_notificado del remoto (cuando dice SI) ANTES de sincronizar</label><br><br>';
        echo '<label><input type="checkbox" name="backup" value="SI" checked> Crear copia de seguridad en remoto antes de sincronizar</label><br><br>';
        echo '<label><input type="checkbox" name="confirmar" value="SI" required> Confirmo que la BD local es la fuente correcta y que se hizo backup</label><br><br>';
        echo '<button type="submit">Sincronizar remoto con local</button>';
        echo '</form>';
    }
    echo '<p><a href="?accion=verificar">Volver a verificar</a></p>';
    echo '</body></html>';
}
