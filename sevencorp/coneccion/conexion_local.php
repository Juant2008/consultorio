<?php
// coneccion/connection.php

$server_local = "localhost";
$user_local = "root";
$pass_local = "";
$db_local = "venezon";

require_once __DIR__ . '/../includes/comisiones_sync.php';

// Conexión local
$mysqli_local = new ComisionesSyncMySQLi($server_local, $user_local, $pass_local, $db_local);

// Comprobar la conexión
if ($mysqli_local->connect_errno) {
    error_log("Falló la conexión a la base de datos LOCAL: " . $mysqli_local->connect_error);
    printf("Falló la conexión a la base de datos LOCAL: %s\n", $mysqli_local->connect_error);
    exit();
}

$mysqli_local->set_charset("utf8");

?>