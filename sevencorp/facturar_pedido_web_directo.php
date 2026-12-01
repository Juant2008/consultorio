<?php
require_once __DIR__ . '/includes/comisiones_sync.php';
cs_silenciar_replicacion();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once("coneccion/connection.php");      
require_once("coneccion/conexion_sevencorp.php"); 
session_start();
if (empty($mysqli_web)) { http_response_code(503); die("Sin conexion a la base de datos web (limite de conexiones del hosting agotado). Intente de nuevo en unos minutos."); }

$id_orden = isset($_GET['id_orden']) ? $mysqli->real_escape_string($_GET['id_orden']) : die("Error: ID de orden no recibido.");
$fecha_hoy = date("Y-m-d");

// --- 1. OBTENER EL PORCENTAJE VIGENTE ---
// Ajusta el WHERE si tu campo de vigencia se llama diferente (ej: estado='ACTIVO')
$res_porc = $mysqli->query("SELECT porcentaje FROM tab_porcentaje ORDER BY id_porcentaje DESC LIMIT 1");
$reg_porc = $res_porc->fetch_assoc();
$porcentaje_vigente = ($reg_porc) ? $reg_porc['porcentaje'] : 0;

// --- 2. VALIDACIÓN DE CLIENTE Y ORDEN ---
$res_orden = $mysqli_web->query("SELECT * FROM orden WHERE id = '$id_orden'");
$orden = $res_orden->fetch_assoc();
if (!$orden) die("Orden no encontrada en la web.");

$cedula_c = $orden['cedula'];
$res_cli = $mysqli->query("SELECT * FROM tab_clientes WHERE cedula = '$cedula_c' LIMIT 1");
$cliente = $res_cli->fetch_assoc();
if (!$cliente) die("Error: El cliente no existe localmente.");

// --- 3. NÚMERO DE FACTURA ---
$res_num = $mysqli->query("SELECT MAX(nro_factura) as ultimo FROM tab_facturas");
$reg_num = $res_num->fetch_assoc();
$nuevo_numero = (int)$reg_num['ultimo'] + 1;

// --- 4. PROCESAMIENTO DE ARTÍCULOS ---
$items_para_factura = [];
$total_factura = 0;

$res_art = $mysqli_web->query("SELECT * FROM orden_articulos WHERE order_id = '$id_orden'");
while ($item = $res_art->fetch_assoc()) {
    $codigo = $item['producto'];
    $cant_web = (int)$item['quantity'];

    $res_p = $mysqli->query("SELECT * FROM tab_productos WHERE producto = '$codigo' OR cod_producto_2 = '$codigo' LIMIT 1");
    $prod = $res_p->fetch_assoc();

    if ($prod) {
        $id_p = $prod['id_producto'];
        $precio_usar = $prod['precio_minimo'];
        $total_renglon = $cant_web * $precio_usar;
        $total_factura += $total_renglon;

        // Gestión de Almacén (Si falta stock)
        if ($cant_web > $prod['cantidad_existencia']) {
            $uds_bulto = ($prod['unidades_bulto'] > 0) ? $prod['unidades_bulto'] : 1;
            $faltante = $cant_web - $prod['cantidad_existencia'];
            $bultos = ceil($faltante / $uds_bulto);
            $total_uds_mover = $bultos * $uds_bulto;

            $mysqli->query("INSERT INTO tab_pedido_almacen (producto, tipo, fecha, cantidad, retirado, cantidad_bulto, id_producto) 
                            VALUES ('{$prod['producto']}', 'PEDIDO WEB #$id_orden', '$fecha_hoy', '$total_uds_mover', 'NO', '$bultos', '$id_p')");

            $mysqli->query("UPDATE tab_productos SET 
                            cantidad_existencia = cantidad_existencia + $total_uds_mover, 
                            cantidad_existencia_almacen = cantidad_existencia_almacen - $total_uds_mover 
                            WHERE id_producto = '$id_p'");
        }

        // Descuento de inventario
        $mysqli->query("UPDATE tab_productos SET cantidad_existencia = cantidad_existencia - $cant_web WHERE id_producto = '$id_p'");

        $items_para_factura[] = [
            'id_producto' => $id_p,
            'producto'    => $prod['producto'],
            'cantidad'    => $cant_web,
            'precio'      => $precio_usar,
            'total'       => $total_renglon
        ];
    }
}

if (empty($items_para_factura)) die("Error: Sin productos válidos.");

// --- 5. REGISTRAR CABECERA (tab_facturas) ---
$id_cliente = $cliente['id_cliente'];
$nombres = $mysqli->real_escape_string($cliente['nombres']);
$id_vendedor = $cliente['id_vendedor'];

$sql_factura = "INSERT INTO tab_facturas (nro_factura, id_cliente, nombres, fecha_reg, total, id_vendedor, anulado, porcentaje) 
                VALUES ('$nuevo_numero', '$id_cliente', '$nombres', '$fecha_hoy', '$total_factura', '$id_vendedor', 'no', '$porcentaje_vigente')";

if ($mysqli->query($sql_factura)) {
    // --- 6. REGISTRAR RENGLONES (tab_facturas_reng) ---
    foreach ($items_para_factura as $reng) {
        $sql_reng = "INSERT INTO tab_facturas_reng (id_factura, id_producto, producto, cantidad, precio_unitario, precio_total, porcentaje) 
                     VALUES ('$nuevo_numero', '{$reng['id_producto']}', '{$reng['producto']}', '{$reng['cantidad']}', '{$reng['precio']}', '{$reng['total']}', '$porcentaje_vigente')";
        $mysqli->query($sql_reng);
    }

    // Actualizar web
    $mysqli_web->query("UPDATE orden SET facturado = 'SI' WHERE id = '$id_orden'");

    echo "<div style='font-family:Arial; text-align:center; padding:50px;'>";
    echo "<h2 style='color:green;'>✔️ Factura #$nuevo_numero Generada</h2>";
    echo "<p>Porcentaje aplicado: <strong>$porcentaje_vigente%</strong></p>";
    echo "<a href='pedidos_web  .php'>Volver al Listado</a>";
    echo "</div>";
} else {
    echo "Error: " . $mysqli->error;
}
?>