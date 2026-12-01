<?php
require_once __DIR__ . '/includes/comisiones_sync.php';
cs_silenciar_replicacion();
ini_set('display_errors', 0);
session_start();

require_once("coneccion/conexion.php");
$conn1 = $pdo_conn;
require_once("coneccion/conexion2.php");
$conn2 = $pdo_conn;

$id_fact       = $_POST['id_factura'] ?? 0;
$nuevo_id_prod = $_POST['nuevo_id_producto'] ?? 0;
$n_cant        = (float)($_POST['nueva_cantidad'] ?? 0);
$n_prec        = (float)($_POST['nuevo_precio'] ?? 0);
$n_desc        = (float)($_POST['nuevo_desc'] ?? 0);

$precio_total_nuevo = ($n_cant * $n_prec) * (1 - ($n_desc / 100));

try {
    $bases = [$conn1, $conn2];

    foreach ($bases as $db) {
        if (!$db) continue;
        $db->beginTransaction();

        // 1. VALIDACIÓN DE STOCK DEL PRODUCTO
        $st_stock = $db->prepare("SELECT cantidad_existencia, cantidad_existencia_almacen, producto, precio_cif, margen_minimo, margen_distribuidor_minimo FROM tab_productos WHERE id_producto = ?");
        $st_stock->execute([$nuevo_id_prod]);
        $prod_info = $st_stock->fetch(PDO::FETCH_ASSOC);

        if (!$prod_info) {
            throw new Exception("El producto seleccionado no existe en una de las bases de datos.");
        }

        $stock_actual      = (float)$prod_info['cantidad_existencia'];
        $stock_almacen     = (float)$prod_info['cantidad_existencia_almacen'];
        $stock_total       = $stock_actual + $stock_almacen;
        $nombre_prod_nuevo = $prod_info['producto'];

        if ($stock_total < $n_cant) {
            throw new Exception("Stock insuficiente para '{$nombre_prod_nuevo}'. Stock disponible: {$stock_total}, Requerido: {$n_cant}.");
        }

        // 1b. OBTENER PORCENTAJE VIGENTE DE tab_porcentaje
        $st_porc = $db->prepare("SELECT porcentaje FROM tab_porcentaje LIMIT 1");
        $st_porc->execute();
        $porcentaje_valor = (float)($st_porc->fetchColumn() ?: 1);

        // 1c. CALCULAR CAMPOS ADICIONALES (margen, utilidad, margen_distribuidor, utilidad_distribuidor)
        $precio_cif = (float)$prod_info['precio_cif'];
        $margen = (float)$prod_info['margen_minimo'];
        $margen_distribuidor = (float)$prod_info['margen_distribuidor_minimo'];
        $costo_distribuidor = $margen_distribuidor > 0 ? $precio_cif / $margen_distribuidor : 0;
        $utilidad = $margen > 0 ? (($precio_cif / $margen) - $precio_cif) * $n_cant : 0;
        $utilidad_distribuidor = $margen_distribuidor > 0 ? (($costo_distribuidor / $margen_distribuidor) - $costo_distribuidor) * $n_cant : 0;

        // 2. OBTENER EL MÁXIMO nro_reglon ACTUAL PARA ESTA FACTURA
        $st_max = $db->prepare("SELECT MAX(nro_reglon) FROM tab_facturas_reng WHERE id_factura = ?");
        $st_max->execute([$id_fact]);
        $max_reglon = (int)($st_max->fetchColumn() ?: 0);
        $nuevo_reglon = $max_reglon + 1;

        // 3. INSERTAR EL NUEVO RENGLÓN EN LA FACTURA
        $sql_insert = "INSERT INTO tab_facturas_reng (id_factura, nro_reglon, id_producto, producto, cantidad, precio_unitario, precio_total, descuento, margen, utilidad, margen_distribuidor, utilidad_distribuidor, porcentaje) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $db->prepare($sql_insert)->execute([$id_fact, $nuevo_reglon, $nuevo_id_prod, $nombre_prod_nuevo, $n_cant, $n_prec, $precio_total_nuevo, $n_desc, $margen, $utilidad, $margen_distribuidor, $utilidad_distribuidor, $porcentaje_valor]);

        // 4. ACTUALIZAR INVENTARIO DEL PRODUCTO
        // Aumentar cantidad_venta y disminuir cantidad_existencia
        $sql_stock = "UPDATE tab_productos SET 
                      cantidad_venta = cantidad_venta + ?, 
                      cantidad_existencia = cantidad_existencia - ? 
                      WHERE id_producto = ?";
        $db->prepare($sql_stock)->execute([$n_cant, $n_cant, $nuevo_id_prod]);

        // 5. RECALCULAR TOTAL FACTURA
        $sql_sum = "SELECT SUM(precio_total) FROM tab_facturas_reng WHERE id_factura = ?";
        $stmt_sum = $db->prepare($sql_sum);
        $stmt_sum->execute([$id_fact]);
        $nuevo_total = (float)($stmt_sum->fetchColumn() ?: 0);

        // 6. CALCULAMOS LA COMISIÓN (10%)
        $comision = $nuevo_total * 0.10;

        // 7. ACTUALIZAR CABECERA DE LA FACTURA
        $sql_fact = "UPDATE tab_facturas SET total = ?, total_desc = ?, comision = ? WHERE id_factura = ?";
        $db->prepare($sql_fact)->execute([$nuevo_total, $nuevo_total, $comision, $id_fact]);

        $db->commit();
    }

    echo "<script>
            alert('¡Producto Insertado Exitosamente!\\n- Producto: " . addslashes($nombre_prod_nuevo) . "\\n- Cantidad: " . $n_cant . "\\n- Subtotal: $" . number_format($precio_total_nuevo, 2) . "\\n- Stock ajustado y totales recalculados.');
            window.opener.location.reload();
            window.close();
          </script>";

} catch (Exception $e) {
    if (isset($conn1) && $conn1->inTransaction()) $conn1->rollBack();
    if (isset($conn2) && $conn2->inTransaction()) $conn2->rollBack();
    echo "<script>alert('Error: " . addslashes($e->getMessage()) . "');</script>";
}
?>
