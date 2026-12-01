<?php
// C:\xampp\htdocs\sevencorp\coneccion\connection.php

$server_local = "localhost";
$user_local = "root";
$pass_local = "";
$db_local = "venezon"; // Main database

require_once __DIR__ . '/../includes/comisiones_sync.php';

// *** IMPORTANT: Using $mysqli_main for the primary connection ***
$mysqli_main = new ComisionesSyncMySQLi($server_local, $user_local, $pass_local, $db_local);

/* Comprobar la conexión */
if ($mysqli_main->connect_errno) {
    error_log("Falló la conexión a la base de datos PRINCIPAL (venezon): " . $mysqli_main->connect_error);
    die("Error crítico: No se pudo conectar a la base de datos principal. Contacte a soporte.");
}

$mysqli_main->set_charset("utf8");

?>