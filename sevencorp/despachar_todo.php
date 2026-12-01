<?php
require_once 'coneccion/connection.php';

if (isset($_POST['nro_factura'])) {
    $nro_factura = $_POST['nro_factura'];

    // Validar el número de factura para evitar inyección SQL
    if (!is_numeric($nro_factura) && !ctype_alnum($nro_factura)) {
        die("Error: Número de factura inválido.");
    }

    try {
        // Iniciar una transacción para asegurar la integridad de los datos
        $mysqli->begin_transaction();

        // Consulta para obtener la cantidad total de cada producto en la factura
        $sql_select_cantidad = "SELECT id_fact_reng, cantidad FROM tab_facturas_reng WHERE id_factura = ?";
        $stmt_select = $mysqli->prepare($sql_select_cantidad);
        $stmt_select->bind_param("s", $nro_factura);
        $stmt_select->execute();
        $result_select = $stmt_select->get_result();

        if ($result_select->num_rows > 0) {
            // Preparar la consulta de actualización
            $sql_update = "UPDATE tab_facturas_reng SET cantidad_despachada = cantidad, cantidad_pendiente = 0 WHERE id_fact_reng = ?";
            $stmt_update = $mysqli->prepare($sql_update);

            while ($row = $result_select->fetch_assoc()) {
                $id_fact_reng = $row['id_fact_reng'];
                
                // Ejecutar la actualización para cada registro de la factura
                $stmt_update->bind_param("s", $id_fact_reng);
                $stmt_update->execute();
            }

            $mysqli->commit();
            echo "¡Todos los productos de la factura N° " . htmlspecialchars($nro_factura) . " han sido marcados como despachados!";
        } else {
            echo "No se encontraron productos para la factura N° " . htmlspecialchars($nro_factura) . ".";
        }
        
    } catch (Exception $e) {
        $mysqli->rollback();
        echo "Error al procesar el despacho: " . $e->getMessage();
        error_log("Error en despachar_todo.php: " . $e->getMessage());
    } finally {
        if (isset($stmt_select)) {
            $stmt_select->close();
        }
        if (isset($stmt_update)) {
            $stmt_update->close();
        }
        $mysqli->close();
    }
} else {
    echo "Error: Número de factura no proporcionado.";
}
?>