<?php

$usuario_db = 'root';
$contrasena_db = '';
require_once __DIR__ . '/../includes/comisiones_sync.php';
$pdo_conn = new ComisionesSyncPDO( 'mysql:host=localhost;dbname=venezon', $usuario_db, $contrasena_db );

?>