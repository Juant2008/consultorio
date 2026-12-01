<?php
  function conectar_db() {
    $usuario_db = 'root';
    $contrasena_db = '';
    try {
        require_once __DIR__ . '/../includes/comisiones_sync.php';
        $pdo_conn = new ComisionesSyncPDO('mysql:host=localhost;dbname=venezon', $usuario_db, $contrasena_db);
        $pdo_conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo_conn;
    } catch(PDOException $e) {
        echo 'Error de conexión: ' . $e->getMessage();
    }
}

// Llama a la función para obtener la conexión y asigna el resultado a $conn
$conn = conectar_db();


?>
