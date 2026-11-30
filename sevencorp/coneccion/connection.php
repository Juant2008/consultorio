<?php
// coneccion/connection.php

$server_local = "localhost";
$user_local = "root";
$pass_local = "";
$db_local = "venezon";

require_once __DIR__ . '/../includes/comisiones_sync.php';

// Use a unique variable name for the local database connection
$mysqli = new ComisionesSyncMySQLi($server_local, $user_local, $pass_local, $db_local);

/* comprobar la conexión */
if ($mysqli->connect_errno) {
    // Log the error and exit for critical main DB connection failure
    error_log("Falló la conexión a la base de datos LOCAL: " . $mysqli->connect_error);
    printf("Falló la conexión a la base de datos LOCAL: %s\n", $mysqli->connect_error);
    exit();
}

$mysqli->set_charset("utf8");

?>