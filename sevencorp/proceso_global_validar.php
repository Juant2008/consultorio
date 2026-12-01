<?php
require_once __DIR__ . '/includes/comisiones_sync.php';
cs_silenciar_replicacion();
ini_set('display_errors', 0);
session_start();

require_once("coneccion/conexion.php");
$conn1 = $pdo_conn;
require_once("coneccion/conexion2.php");
$conn2 = $pdo_conn;

$id_reng         = $_POST['id_fact_reng'] ?? 0;
$id_fact         = $_POST['id_factura'] ?? 0;
$nuevo_id_prod   = $_POST['nuevo_id_producto'] ?? 0;
$n_cant          = (float)($_POST['nueva_cantidad'] ?? 0);
$n_prec          = (float)($_POST['nuevo_precio'] ?? 0);
$n_desc          = (float)($_POST['nuevo_desc'] ?? 0);

$precio_total_nuevo = ($n_cant * $n_prec) * (1 - ($n_desc / 100));

try {
    // 1. Obtener datos originales del renglón directamente desde la BD local
    $st_old = $conn1->prepare("SELECT id_producto, cantidad FROM tab_facturas_reng WHERE id_fact_reng = ?");
    $st_old->execute([$id_reng]);
    $renglon_original = $st_old->fetch(PDO::FETCH_ASSOC);

    if (!$renglon_original) {
        throw new Exception("El renglón a editar no existe.");
    }

    $id_prod_anterior   = $renglon_original['id_producto'];
    $cantidad_anterior  = (float)$renglon_original['cantidad'];

    $bases = [$conn1, $conn2];

    foreach ($bases as $db) {
        if (!$db) continue;
        $db->beginTransaction();

        // 2. VALIDACIÓN DE STOCK DEL NUEVO PRODUCTO
        $st_stock = $db->prepare("SELECT cantidad_existencia, producto FROM tab_productos WHERE id_producto = ?");
        $st_stock->execute([$nuevo_id_prod]);
        $prod_info = $st_stock->fetch(PDO::FETCH_ASSOC);

        if (!$prod_info) {
            throw new Exception("El producto seleccionado no existe en una de las bases de datos.");
        }

        $stock_actual      = (float)$prod_info['cantidad_existencia'];
        $nombre_prod_nuevo = $prod_info['producto'];

        if ($id_prod_anterior == $nuevo_id_prod) {
            // Si es el mismo producto, evaluamos si el incremento requiere más stock del disponible
            $diferencia_req = $n_cant - $cantidad_anterior;
            if ($diferencia_req > 0 && $stock_actual < $diferencia_req) {
                throw new Exception("Stock insuficiente para '{$nombre_prod_nuevo}'. Stock disponible: {$stock_actual}, Adicional requerido: {$diferencia_req}.");
            }
        } else {
            // Si se está cambiando de producto, la existencia del nuevo producto debe ser >= nueva cantidad
            if ($stock_actual < $n_cant) {
                throw new Exception("Stock insuficiente para el producto '{$nombre_prod_nuevo}'. Stock disponible: {$stock_actual}, Requerido: {$n_cant}.");
            }
        }

        // A. REVERSAR INVENTARIO DEL PRODUCTO ANTERIOR
        // Devolvemos la existencia y restamos de las ventas realizadas
        $sql_reversar = "UPDATE tab_productos SET 
                         cantidad_existencia = cantidad_existencia + ?, 
                         cantidad_venta = cantidad_venta - ? 
                         WHERE id_producto = ?";
        $db->prepare($sql_reversar)->execute([$cantidad_anterior, $cantidad_anterior, $id_prod_anterior]);

        // B. APLICAR NUEVO INVENTARIO AL PRODUCTO NUEVO (Sustituto)
        // Descontamos la nueva cantidad de existencia y sumamos a cantidad de venta
        $sql_aplicar = "UPDATE tab_productos SET 
                        cantidad_existencia = cantidad_existencia - ?, 
                        cantidad_venta = cantidad_venta + ? 
                        WHERE id_producto = ?";
        $db->prepare($sql_aplicar)->execute([$n_cant, $n_cant, $nuevo_id_prod]);

        // C. ACTUALIZAR EL RENGLÓN DE LA FACTURA
        $sql_reng = "UPDATE tab_facturas_reng SET 
                     id_producto = ?, cantidad = ?, precio_unitario = ?, descuento = ?, precio_total = ? 
                     WHERE id_fact_reng = ?";
        $db->prepare($sql_reng)->execute([$nuevo_id_prod, $n_cant, $n_prec, $n_desc, $precio_total_nuevo, $id_reng]);

        // D. RECALCULAR TOTAL FACTURA
        $sql_sum = "SELECT SUM(precio_total) FROM tab_facturas_reng WHERE id_factura = ?";
        $stmt_sum = $db->prepare($sql_sum);
        $stmt_sum->execute([$id_fact]);
        $nuevo_total = (float)($stmt_sum->fetchColumn() ?: 0);

        // E. CALCULAMOS LA COMISIÓN (10%)
        $comision = $nuevo_total * 0.10;

        // F. ACTUALIZAR CABECERA DE LA FACTURA
        $sql_fact = "UPDATE tab_facturas SET total = ?, total_desc = ?, comision = ? WHERE id_factura = ?";
        $db->prepare($sql_fact)->execute([$nuevo_total, $nuevo_total, $comision, $id_fact]);

        $db->commit();
    }

    echo "<script>
            alert('¡Sincronización Completa!\\n- Stock verificado y suficiente.\\n- Producto actualizado correctamente.\\n- Inventarios, comisiones y totales recalculados.');
            window.opener.location.reload();
            window.close();
          </script>";

} catch (Exception $e) {
    if (isset($conn1) && $conn1->inTransaction()) $conn1->rollBack();
    if (isset($conn2) && $conn2->inTransaction()) $conn2->rollBack();
    echo "<script>alert('Error: " . addslashes($e->getMessage()) . "');</script>";
}
?>