<?php
@ini_set('mysqlnd.net_read_timeout', '20');
@ini_set('mysqlnd.net_write_timeout', '20');
// includes/remote_retry.php
// Cola ligera de reintentos LOCAL -> REMOTO para escrituras que fallaron por
// corte de luz, falta de internet o límite de conexiones del hosting.
// El registro queda guardado en modules/remote_retry_queue.json y se reintenta
// desde los headers o desde sincronizar_tablas_remotas.php.

function rr_queue_file() {
    return dirname(__DIR__) . '/modules/remote_retry_queue.json';
}

function rr_leer_cola() {
    $archivo = rr_queue_file();
    if (!is_file($archivo)) return array();
    $raw = @file_get_contents($archivo);
    $datos = json_decode((string)$raw, true);
    return is_array($datos) ? $datos : array();
}

function rr_guardar_cola($items) {
    $archivo = rr_queue_file();
    $tmp = $archivo . '.tmp';
    @file_put_contents($tmp, json_encode(array_values($items), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
    @rename($tmp, $archivo);
}

function rr_config_remota() {
    $archivo = dirname(__DIR__) . '/coneccion/conexion2.php';
    $txt = (string)@file_get_contents($archivo);
    $user = array();
    $pass = array();
    $host = array();
    $db   = array();
    preg_match("/usuario_db\\s*=\\s*'([^']+)'/", $txt, $user);
    preg_match("/contrasena_db\\s*=\\s*'([^']+)'/", $txt, $pass);
    preg_match('/host=([^;]+)/', $txt, $host);
    preg_match("/dbname=([^']+)/", $txt, $db);
    if (empty($user[1]) || empty($pass[1]) || empty($host[1]) || empty($db[1])) {
        throw new Exception('No se pudo leer la conexión remota desde conexion2.php');
    }
    return array(
        // Las tablas espejo usan utf8mb3/latin1: utf8mb4 daría error 1366.
        'dsn'  => 'mysql:host=' . $host[1] . ';dbname=' . $db[1] . ';charset=utf8',
        'user' => $user[1],
        'pass' => $pass[1],
    );
}

function rr_remoto() {
    static $db = null;
    if ($db instanceof PDO) return $db;
    $cfg = rr_config_remota();
    $db = new PDO($cfg['dsn'], $cfg['user'], $cfg['pass']);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    return $db;
}

function rr_encolar($sql, $params, $descripcion) {
    $items = rr_leer_cola();
    // Conservar las claves de los parámetros con nombre (:producto, ...).
    $params = is_array($params) ? $params : array();
    $clave = md5($descripcion . '|' . $sql . '|' . json_encode($params));
    foreach ($items as $item) {
        if (isset($item['clave']) && $item['clave'] === $clave) return false;
    }
    $items[] = array(
        'clave'       => $clave,
        'sql'         => (string)$sql,
        'params'      => $params,
        'descripcion' => (string)$descripcion,
        'fecha'       => date('Y-m-d H:i:s'),
        'intentos'    => 0,
        'visible_en'  => time() + 5,
    );
    rr_guardar_cola($items);
    return true;
}

function rr_ejecutar_remoto($sql, $params, $descripcion) {
    try {
        $st = rr_remoto()->prepare($sql);
        // No usar array_values(): rompe los marcadores con nombre.
        $st->execute(is_array($params) ? $params : array());
        return true;
    } catch (Exception $e) {
        rr_encolar($sql, $params, $descripcion);
        error_log('REMOTO PENDIENTE [' . $descripcion . ']: ' . $e->getMessage());
        return false;
    }
}

function rr_procesar_cola($max = 10) {
    $items = rr_leer_cola();
    if (!$items) return array('procesados' => 0, 'pendientes' => 0);

    $ahora     = time();
    $pendientes = array();
    $procesados = 0;
    $intentados = 0;

    foreach ($items as $item) {
        if ($intentados >= (int)$max) {
            $pendientes[] = $item;
            continue;
        }
        if (!empty($item['visible_en']) && (int)$item['visible_en'] > $ahora) {
            $pendientes[] = $item;
            continue;
        }
        $intentados++;
        try {
            $st = rr_remoto()->prepare($item['sql']);
            $st->execute(isset($item['params']) ? (array)$item['params'] : array());
            $procesados++;
        } catch (Exception $e) {
            $item['intentos'] = (int)($item['intentos'] ?? 0) + 1;
            $item['error'] = substr($e->getMessage(), 0, 300);
            if ($item['intentos'] >= 8) {
                $item['estado'] = 'error';
                $item['visible_en'] = $ahora + 3600;
            } else {
                $espera = min(300, pow(2, (int)$item['intentos']) * 5);
                $item['visible_en'] = $ahora + $espera;
            }
            $pendientes[] = $item;
        }
    }

    rr_guardar_cola($pendientes);
    return array('procesados' => $procesados, 'pendientes' => count($pendientes));
}

function rr_procesar_si_hay_pendientes() {
    if (!is_file(rr_queue_file())) return null;
    $items = rr_leer_cola();
    if (!$items) return null;
    return rr_procesar_cola(5);
}
