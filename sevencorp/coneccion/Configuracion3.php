<?php
$server = "localhost"; 
$user = "root";
$pass = "";
$db_name = "venezon"; // Cambié el nombre de la variable para no chocar con el objeto

require_once __DIR__ . '/../includes/comisiones_sync.php';

$db = new ComisionesSyncMySQLi($server, $user, $pass, $db_name); // Ahora se llama $db

if ($db->connect_errno) {
    printf("Falló la conexión: %s\n", $db->connect_error);
    exit();
}

$db->set_charset("utf8");
?>