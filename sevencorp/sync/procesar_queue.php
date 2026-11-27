<?php
// sync/procesar_queue.php - Procesa la cola de sincronización LOCAL → REMOTO
// Se llama desde: AJAX (sync_check.php), funciones_logica.php, alertas_sync.php

if (!defined('MAX_ITEMS_POR_EJECUCION')) {
    define('MAX_ITEMS_POR_EJECUCION', 20);
}

function procesar_cola_sync($items_max = MAX_ITEMS_POR_EJECUCION) {
    global $mysqli_local, $mysqli_remoto, $hay_remoto;

    if (!$hay_remoto || !$mysqli_local || !$mysqli_remoto) {
        return ['procesados' => 0, 'errores' => 0, 'msg' => 'Sin conexión remota'];
    }

    // Tomar items pendientes (los más antiguos primero)
    $items = $mysqli_local->query(
        "SELECT id, tabla, accion, id_registro FROM sync_queue 
         WHERE estado = 'pendiente' 
         ORDER BY id ASC 
         LIMIT " . (int)$items_max
    );

    if (!$items || $items->num_rows == 0) {
        return ['procesados' => 0, 'errores' => 0, 'msg' => 'Sin pendientes'];
    }

    $procesados = 0;
    $errores = 0;

    while ($item = $items->fetch_assoc()) {
        $id_cola = (int)$item['id'];
        $tabla = $item['tabla'];
        $accion = $item['accion'];
        $id_registro = (int)$item['id_registro'];

        // Marcar como procesando
        $mysqli_local->query("UPDATE sync_queue SET estado = 'procesando', intentos = intentos + 1 WHERE id = $id_cola");

        try {
            $resultado = aplicar_cambio_remoto($mysqli_local, $mysqli_remoto, $tabla, $accion, $id_registro);

            if ($resultado === true) {
                $mysqli_local->query("UPDATE sync_queue SET estado = 'completado', procesado_en = NOW() WHERE id = $id_cola");
                $procesados++;
            } else {
                $error_msg = $mysqli_remoto->real_escape_string($mysqli_remoto->error);
                $mysqli_local->query("UPDATE sync_queue SET estado = 'error', error_msg = '$error_msg' WHERE id = $id_cola");
                $errores++;
            }
        } catch (Exception $e) {
            $err = $mysqli_remoto->real_escape_string($e->getMessage());
            $mysqli_local->query("UPDATE sync_queue SET estado = 'error', error_msg = '$err' WHERE id = $id_cola");
            $errores++;
        }
    }

    return ['procesados' => $procesados, 'errores' => $errores, 'msg' => "OK: $procesados procesados, $errores errores"];
}

function aplicar_cambio_remoto($local, $remoto, $tabla, $accion, $id_registro) {
    $pk = obtener_pk($local, $tabla);
    if (!$pk) return false;

    // Escape del nombre de tabla
    $tabla_esc = $remoto->real_escape_string($tabla);

    if ($accion === 'DELETE') {
        $id = (int)$id_registro;
        $sql = "DELETE FROM `$tabla_esc` WHERE `$pk` = $id";
        return $remoto->query($sql);
    }

    // Para INSERT y UPDATE: obtener datos completos del registro LOCAL
    $stmt = $local->prepare("SELECT * FROM `$tabla` WHERE `$pk` = ?");
    if (!$stmt) return false;
    $stmt->bind_param("i", $id_registro);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();

    if (!$row) return false;

    // GUARD: nunca bajar un SI de WhatsApp que ya esté en el remoto.
    if ($tabla === 'tab_facturas' && array_key_exists('whatsapp_notificado', $row)
        && strtoupper(trim((string)$row['whatsapp_notificado'])) !== 'SI') {
        $st = $remoto->query("SELECT whatsapp_notificado FROM tab_facturas WHERE id_factura = " . (int)$id_registro);
        if ($st && ($rv = $st->fetch_assoc())
            && strtoupper(trim((string)$rv['whatsapp_notificado'])) === 'SI') {
            $row['whatsapp_notificado'] = 'SI';
        }
    }

    // Construir INSERT ... ON DUPLICATE KEY UPDATE
    $columnas = array_keys($row);
    $valores = [];
    $updates = [];

    foreach ($columnas as $col) {
        $val = $row[$col];
        $col_esc = $remoto->real_escape_string($col);
        if ($val === null) {
            $valores[] = "NULL";
            $updates[] = "`$col_esc` = NULL";
        } else {
            $val_str = $remoto->real_escape_string($val);
            $valores[] = "'" . $val_str . "'";
            $updates[] = "`$col_esc` = '" . $val_str . "'";
        }
    }

    $cols = "`" . implode("`, `", array_map(function($c) use ($remoto) { return $remoto->real_escape_string($c); }, $columnas)) . "`";
    $vals = implode(", ", $valores);
    $ups = implode(", ", $updates);

    $sql = "INSERT INTO `$tabla_esc` ($cols) VALUES ($vals) ON DUPLICATE KEY UPDATE $ups";

    return $remoto->query($sql);
}

function obtener_pk($local, $tabla) {
    $res = $local->query("SHOW KEYS FROM `$tabla` WHERE Key_name = 'PRIMARY'");
    if ($res && $res->num_rows > 0) {
        $row = $res->fetch_assoc();
        return $row['Column_name'];
    }
    return null;
}
