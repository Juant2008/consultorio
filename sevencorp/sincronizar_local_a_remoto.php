<?php
require_once __DIR__ . '/includes/comisiones_sync.php';
cs_silenciar_replicacion();
// Conexiones (Asegúrate de tener ambas definidas)
require_once('coneccion/conexion_local.php'); // $pdo_local
require_once('coneccion/conexion_remota.php'); // $pdo_remoto

// 1. Obtener todos los productos del local
$stmt = $pdo_local->query("SELECT * FROM tab_productos");
$productos = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($productos as $row) {
    // Preparar columnas y valores para el INSERT dinámico
    $columnas = array_keys($row);
    $campos = implode(", ", $columnas);
    $placeholders = ":" . implode(", :", $columnas);
    
    // 2. Insertar en remoto o actualizar si el id_producto ya existe
    $sql_update = "INSERT INTO tab_productos ($campos) VALUES ($placeholders) 
                   ON DUPLICATE KEY UPDATE " . 
                   implode(", ", array_map(fn($c) => "$c = VALUES($c)", $columnas));
    
    $stmt_remoto = $pdo_remoto->prepare($sql_update);
    $stmt_remoto->execute($row);
    
    // 3. Gestión de Imagen: Copiar al servidor si es necesario
    $nombre_imagen = $row['producto'] . '.jpg'; // Según tu instrucción: campo 'producto' + .jpg
    $ruta_local = __DIR__ . '/imagen/' . $nombre_imagen;
    
    if (file_exists($ruta_local)) {
        // Aquí puedes usar FTP o una llamada a una API en el remoto para subir la foto
        // Esta es una lógica conceptual de subida
        upload_to_remote($ruta_local, '/public_html/imagen/' . $nombre_imagen);
    }
}
echo "Sincronización completada.";

function upload_to_remote($local, $remote) {
    // Implementa tu lógica de FTP aquí
    $ftp_conn = ftp_connect("tuserver.com");
    ftp_login($ftp_conn, "usuario", "password");
    ftp_put($ftp_conn, $remote, $local, FTP_BINARY);
    ftp_close($ftp_conn);
}
?>