<?php
require_once __DIR__ . '/includes/comisiones_sync.php';
cs_silenciar_replicacion();
require_once('coneccion/conexion_local.php');
require_once('coneccion/conexion_remota.php');

$sql = "SELECT * FROM tab_productos";
$resultado = $mysqli_local->query($sql);

if (!$resultado) {
    die("Error en local: " . $mysqli_local->error);
}

// Lista de columnas que DEBEN ser ignoradas por contener caracteres especiales
$columnas_prohibidas = ['flete-20', 'flete-40'];

while ($producto = $resultado->fetch_assoc()) {
    $campos = [];
    $valores = [];
    $updates = [];

    foreach ($producto as $campo => $valor) {
        // Ignorar las columnas problemáticas
        if (in_array($campo, $columnas_prohibidas)) {
            continue;
        }

        // Escapar nombres de columnas con backticks y valores con comillas
        $col_backtick = "`" . $campo . "`";
        $val_escapado = "'" . $mysqli_remote->real_escape_string($valor) . "'";
        
        $campos[] = $col_backtick;
        $valores[] = $val_escapado;
        $updates[] = "$col_backtick = $val_escapado";
    }

    $col_str = implode(", ", $campos);
    $val_str = implode(", ", $valores);
    $upd_str = implode(", ", $updates);

    // Consulta limpia: no incluye flete-20 ni flete-40
    $sql_remota = "INSERT INTO tab_productos ($col_str) VALUES ($val_str) 
                   ON DUPLICATE KEY UPDATE $upd_str";

    if (!$mysqli_remote->query($sql_remota)) {
        // Imprimir el error y la consulta para saber exactamente qué falla
        die("Error SQL: " . $mysqli_remote->error . " | Consulta: " . $sql_remota);
    }
}

echo "Sincronización finalizada.";
?>