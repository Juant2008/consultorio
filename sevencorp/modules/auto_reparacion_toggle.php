<?php
/**
 * modules/auto_reparacion_toggle.php
 *
 * Activa/desactiva el auto-reparador de tablas desde el header.
 * - Crea/elimina modules/auto_reparacion.disabled (control principal).
 * - Además intenta habilitar/deshabilitar la tarea programada de Windows.
 */
session_start();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$logeado = isset($_SESSION['usuario']) || isset($_SESSION['id_usuario']) || isset($_SESSION['nombre']);
if (!$logeado) {
    http_response_code(403);
    echo 'No autorizado';
    exit;
}

$flag = __DIR__ . '/auto_reparacion.disabled';
$accion = isset($_GET['accion']) ? strtolower(trim((string)$_GET['accion'])) : 'toggle';

if ($accion === 'on' || $accion === 'activar') {
    $activar = true;
} elseif ($accion === 'off' || $accion === 'desactivar') {
    $activar = false;
} else {
    // toggle: si está desactivado, lo activa; si está activo, lo desactiva.
    $activar = is_file($flag);
}

if ($activar) {
    @unlink($flag);
    $estado = 'ON';
} else {
    @file_put_contents($flag, date('Y-m-d H:i:s'));
    $estado = 'OFF';
}

header('Location: /sevencorp/panel.php?reparador=' . strtolower($estado));
exit;
