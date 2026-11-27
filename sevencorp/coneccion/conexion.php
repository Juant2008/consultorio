<?php
$usuario_db = 'root';
$contrasena_db = '';
$nombre_db = 'venezon';

require_once __DIR__ . '/../includes/comisiones_sync.php';

try {
    $pdo_conn = new ComisionesSyncPDO('mysql:host=localhost;dbname=' . $nombre_db . ';charset=utf8mb4', $usuario_db, $contrasena_db);
    $pdo_conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Error de conexión a la base de datos: " . $e->getMessage());
}
?>
