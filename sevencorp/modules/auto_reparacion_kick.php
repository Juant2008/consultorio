<?php
// Lanza el auto-reparador en segundo plano cuando el header detecta diferencias.
// Respeta el botón ON/OFF (modules/auto_reparacion.disabled) y tiene un
// enfriamiento de 25 segundos para no lanzar procesos en cada carga.
function auto_reparacion_kick($root = null) {
    if ($root === null) $root = dirname(__DIR__);
    if (is_file($root . '/modules/auto_reparacion.disabled')) return false;

    $stamp = $root . '/modules/auto_reparacion.kick';
    if (is_file($stamp) && (time() - (int)@filemtime($stamp) < 25)) return false;
    @file_put_contents($stamp, (string)time());

    $php = 'C:\\xampp\\php\\php.exe';
    if (!is_file($php)) $php = defined('PHP_BINARY') ? PHP_BINARY : 'php';
    $script = $root . '/reparar_tablas_auto.php';
    if (!is_file($script)) return false;

    if (stripos(PHP_OS, 'WIN') === 0) {
        $cmd = 'start "" /B "' . $php . '" "' . $script . '" >NUL 2>&1';
        $h = @popen($cmd, 'r');
        if ($h) { @pclose($h); return true; }
        return false;
    }
    @exec('nohup ' . escapeshellarg($php) . ' ' . escapeshellarg($script) . ' > /dev/null 2>&1 &');
    return true;
}
