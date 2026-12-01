<?php

$server="localhost"; 
$user="root";
$pass="";
$db="venezon";

//$mydb = new wpdb($database_user, $database_pass, $database_name, $database_server);

require_once __DIR__ . '/../includes/comisiones_sync.php';

$mysqli = new ComisionesSyncMySQLi($server, $user, $pass, $db);

/* comprobar la conexión */
if ($mysqli->connect_errno) {
        
    printf("Falló la conexión: %s\n", $mysqli->connect_error);
    exit();
        
}

$mysqli->set_charset("utf8");



?>