<?php
if (session_status() === PHP_SESSION_NONE) session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['usuario'])) {
    echo json_encode(['success' => false, 'message' => 'Sesion no valida']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Metodo no permitido']);
    exit;
}

require_once(__DIR__ . '/../coneccion/conexion.php');
require_once(__DIR__ . '/../includes/remote_retry.php');

// Credenciales remotas: se leen de conexion2.php (nunca en el código).
$cfg_remoto = rr_config_remota();
preg_match('/host=([^;]+)/', $cfg_remoto['dsn'], $mH);
preg_match('/dbname=([^;]+)/', $cfg_remoto['dsn'], $mD);
$remote_host = $mH[1];
$remote_db   = $mD[1];
$remote_user = $cfg_remoto['user'];
$remote_pass = $cfg_remoto['pass'];

try {
    $pdo_remote = new PDO("mysql:host={$remote_host};dbname={$remote_db};charset=utf8mb4", $remote_user, $remote_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 15
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'No se pudo conectar a la base remota: ' . $e->getMessage()]);
    exit;
}

$exclude_tables = ['pma__bookmark','pma__column_info','pma__designer_settings','pma__export_templates','pma__favorite','pma__history','pma__pdf_pages','pma__recent','pma__relation','pma__savedsearches','pma__central_columns','pma__table_info','pma__table_coords','pma__table_uiprefs','pma__tracking','pma__userconfig','pma__usergroups','pma__users'];

function getTables($pdo) {
    return $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
}

function getColumns($pdo, $table) {
    $stmt = $pdo->query("SHOW COLUMNS FROM `{$table}`");
    $cols = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $cols[$row['Field']] = $row;
    }
    return $cols;
}

function getCreateTable($pdo, $table) {
    $row = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_ASSOC);
    return $row['Create Table'] ?? '';
}

function getRowCount($pdo, $table) {
    try {
        return (int)$pdo->query("SELECT COUNT(*) as cnt FROM `{$table}`")->fetch(PDO::FETCH_ASSOC)['cnt'];
    } catch (Exception $e) {
        return -1;
    }
}

function getPrimaryKey($pdo, $table) {
    try {
        $row = $pdo->query("SHOW KEYS FROM `{$table}` WHERE Key_name = 'PRIMARY'")->fetch(PDO::FETCH_ASSOC);
        return $row ? $row['Column_name'] : null;
    } catch (Exception $e) {
        return null;
    }
}

function copiarDatos($pdo_origen, $pdo_destino, $table, $batch_size = 500) {
    $cols = getColumns($pdo_origen, $table);
    $fields = array_keys($cols);
    if (empty($fields)) return 0;

    $field_names = implode(',', array_map(function($f) { return "`{$f}`"; }, $fields));
    $placeholders = implode(',', array_fill(0, count($fields), '?'));
    // GUARD: nunca bajar un SI de WhatsApp desde la copia local.
    $update_cols = array_values(array_filter($fields, function($f) use ($table) {
        return !($table === 'tab_facturas' && $f === 'whatsapp_notificado');
    }));
    $update_set  = implode(',', array_map(function($f) { return "`{$f}` = VALUES(`{$f}`)"; }, $update_cols));

    $pk = getPrimaryKey($pdo_destino, $table);
    $has_pk = !empty($pk);

    $stmt = $pdo_origen->query("SELECT * FROM `{$table}`");
    $batch = [];
    $total = 0;

    while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
        $batch[] = $row;
        if (count($batch) >= $batch_size) {
            doInsertBatch($pdo_destino, $table, $field_names, $placeholders, $update_set, $batch, $has_pk);
            $total += count($batch);
            $batch = [];
        }
    }
    if (!empty($batch)) {
        doInsertBatch($pdo_destino, $table, $field_names, $placeholders, $update_set, $batch, $has_pk);
        $total += count($batch);
    }
    return $total;
}

function doInsertBatch($pdo, $table, $field_names, $placeholders, $update_set, $batch, $has_pk) {
    if ($has_pk) {
        $sql = "INSERT INTO `{$table}` ({$field_names}) VALUES ({$placeholders}) ON DUPLICATE KEY UPDATE {$update_set}";
    } else {
        $sql = "INSERT IGNORE INTO `{$table}` ({$field_names}) VALUES ({$placeholders})";
    }
    $stmt = $pdo->prepare($sql);
    foreach ($batch as $r) {
        $stmt->execute($r);
    }
}

function normalizarTipo($tipo) {
    $tipo = strtolower(trim($tipo));
    $tipo = preg_replace('/\s+/', ' ', $tipo);
    $tipo = str_replace('current_timestamp()', 'current_timestamp', $tipo);
    $tipo = str_replace('on update current_timestamp()', '', $tipo);
    $tipo = str_replace('on update current_timestamp', '', $tipo);
    return trim($tipo);
}

function agregarCampo($pdo, $table, $col) {
    $col_sql = "`{$col['Field']}` {$col['Type']}";
    if ($col['Null'] === 'NO') $col_sql .= ' NOT NULL';
    if ($col['Default'] !== null) {
        $def = strtolower($col['Default']);
        if ($def === 'current_timestamp') {
            $col_sql .= " DEFAULT CURRENT_TIMESTAMP";
        } else {
            $def_val = $pdo->quote($col['Default']);
            $col_sql .= " DEFAULT {$def_val}";
        }
    }
    if (!empty($col['Extra'])) $col_sql .= " {$col['Extra']}";
    $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN {$col_sql}");
}

function modificarCampo($pdo, $table, $field, $col) {
    $type = $col['Type'];
    $null_c = ($col['Null'] === 'NO') ? 'NOT NULL' : 'NULL';
    $extra_c = !empty($col['Extra']) ? " {$col['Extra']}" : '';
    $def_c = '';
    if ($col['Default'] !== null) {
        $def = strtolower($col['Default']);
        if ($def === 'current_timestamp') {
            $def_c = " DEFAULT CURRENT_TIMESTAMP";
        } else {
            $def_c = " DEFAULT " . $pdo->quote($col['Default']);
        }
    }
    $pdo->exec("ALTER TABLE `{$table}` MODIFY COLUMN `{$field}` {$type} {$null_c}{$def_c}{$extra_c}");
}

$steps = [];
$fixed = 0;
$skipped = 0;

$local_tables  = getTables($pdo_conn);
$remote_tables = getTables($pdo_remote);
$all_tables    = array_unique(array_merge($local_tables, $remote_tables));
sort($all_tables);

foreach ($all_tables as $table) {
    if (in_array($table, $exclude_tables)) { $skipped++; continue; }

    $in_local  = in_array($table, $local_tables);
    $in_remote = in_array($table, $remote_tables);

    // Solo se sincronizan tablas presentes en ambos lados que tengan filas diferentes
    if (!$in_local || !$in_remote) { $skipped++; continue; }

    $rows_l = getRowCount($pdo_conn, $table);
    $rows_r = getRowCount($pdo_remote, $table);

    if ($rows_l === $rows_r) {
        $steps[] = ['table' => $table, 'status' => 'SKIP', 'message' => "OK ({$rows_l} filas)"];
        $skipped++;
        continue;
    }

    // Unificar registros (merge en ambas direcciones) para que ambas BD queden iguales.
    // Prioridad LOCAL en las demas tablas; prioridad REMOTA en 'orden' y 'orden_articulos'.
    $sync_msgs = [];
    if ($table === 'orden' || $table === 'orden_articulos') {
        if ($rows_r > 0) {
            $t = copiarDatos($pdo_remote, $pdo_conn, $table);
            if ($t > 0) $sync_msgs[] = "REM->LOC:{$t}";
        }
        if ($rows_l > 0) {
            $t = copiarDatos($pdo_conn, $pdo_remote, $table);
            if ($t > 0) $sync_msgs[] = "LOC->REM:{$t}";
        }
    } else {
        if ($rows_l > 0) {
            $t = copiarDatos($pdo_conn, $pdo_remote, $table);
            if ($t > 0) $sync_msgs[] = "LOC->REM:{$t}";
        }
        // tab_facturas se mantiene con prioridad local: un SI remoto de WhatsApp
        // no debe sobreescribir nunca la copia local.
        if ($rows_r > 0 && $table !== 'tab_facturas') {
            $t = copiarDatos($pdo_remote, $pdo_conn, $table);
            if ($t > 0) $sync_msgs[] = "REM->LOC:{$t}";
        }
    }

    $new_l = getRowCount($pdo_conn, $table);
    $new_r = getRowCount($pdo_remote, $table);

    $msg = implode(' ', $sync_msgs);
    if (!empty($msg)) $msg .= ' | ';
    $msg .= "LOC={$new_l} REM={$new_r}";

    $steps[] = ['table' => $table, 'status' => 'OK', 'message' => $msg];
    $fixed++;
}

$cache_file = __DIR__ . '/../cache/db_sync_status.json';
file_put_contents($cache_file, json_encode([
    'success'       => true,
    'status'        => ($fixed === 0) ? 'SYNC_OK' : 'ADVERTENCIA',
    'last_check'    => time(),
    'tables_local'  => count($local_tables),
    'tables_remote' => count($remote_tables),
    'matched'       => $skipped,
    'total_issues'  => $fixed,
    'differences'   => []
], JSON_PRETTY_PRINT));

echo json_encode([
    'success' => true,
    'fixed'   => $fixed,
    'skipped' => $skipped,
    'steps'   => $steps
]);
