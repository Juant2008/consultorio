<?php
require_once __DIR__ . '/includes/comisiones_sync.php';
cs_silenciar_replicacion();
require_once("coneccion/connection.php");      // DB Local ($mysqli)
require_once("coneccion/conexion_sevencorp.php"); // DB Web ($mysqli_web)
session_start();
if (empty($mysqli_web)) { http_response_code(503); die("Sin conexion a la base de datos web (limite de conexiones del hosting agotado). Intente de nuevo en unos minutos."); }

if (!isset($_GET['id_orden'])) {
    die("Error: No se recibió el ID de la orden.");
}

$id_orden = $mysqli->real_escape_string($_GET['id_orden']);
$fecha_hoy = date("Y-m-d");

// --- PASO 1: CONFIGURACIÓN DE SESIÓN ---
$sql_sesion = "SELECT a.customer_id, a.nombres, a.cedula, b.id_vendedor 
               FROM orden a 
               INNER JOIN tab_clientes b ON a.customer_id = b.id_cliente 
               WHERE a.id = '$id_orden' LIMIT 1";
$res_s = $mysqli_web->query($sql_sesion);
if($dat_s = $res_s->fetch_assoc()){
    $_SESSION['id_cliente']  = $dat_s['customer_id'];
    $_SESSION['nombres']     = $dat_s['nombres'];
    $_SESSION['cedula']      = $dat_s['cedula'];
    $_SESSION['id_vendedor'] = $dat_s['id_vendedor'];
    $_SESSION['tipo_precio'] = "precio_minimo"; 
    $_SESSION['precio']      = "precio_minimo";
}

$mensajes_informativos = [];

// --- PASO 2: PROCESAR TRANSFERENCIA Y REGISTRO EN ALMACÉN ---
if (isset($_POST['ejecutar_transferencia'])) {
    if (isset($_POST['transferir']) && is_array($_POST['transferir'])) {
        foreach ($_POST['transferir'] as $id_p => $datos) {
            $unidades_a_mover = (int)$datos['unidades'];
            $bultos_a_mover   = (float)$datos['bultos'];
            $cod_producto     = $mysqli->real_escape_string($datos['codigo']);
            $nom_producto     = $mysqli->real_escape_string($datos['nombre']);

            if ($unidades_a_mover > 0) {
                // 1. Mover el stock localmente
                $mysqli->query("UPDATE tab_productos SET 
                               cantidad_existencia = cantidad_existencia + $unidades_a_mover, 
                               cantidad_existencia_almacen = cantidad_existencia_almacen - $unidades_a_mover 
                               WHERE id_producto = '$id_p'");

                // 2. REGISTRAR EN tab_pedido_almacen para el despacho
                $sql_insert_almacen = "INSERT INTO tab_pedido_almacen 
                    (producto, tipo, fecha, cantidad, retirado, cantidad_bulto, id_producto) 
                    VALUES 
                    ('$nom_producto', 'TRANSFERENCIA WEB #$id_orden', '$fecha_hoy', '$unidades_a_mover', 'NO', '$unidades_a_mover', '$cod_producto')";
                
                $mysqli->query($sql_insert_almacen);
            }
        }
    }
    header("Location: procesar_pedido_nuevo.php?id_orden=$id_orden&stock_listo=si");
    exit();
}

// --- PASO 3: ANÁLISIS DE ARTÍCULOS, PRECIOS Y STOCK ---
$res_items = $mysqli_web->query("SELECT id, producto, quantity FROM orden_articulos WHERE order_id = '$id_orden'");
$articulos_para_transferir = [];

while ($item = $res_items->fetch_assoc()) {
    $id_item_web = $item['id'];
    $codigo = $mysqli->real_escape_string($item['producto']);
    $cantidad_pedida = (int)$item['quantity'];

    $res_p = $mysqli->query("SELECT id_producto, producto, descripcion, precio_minimo, cantidad_existencia, 
                             cantidad_existencia_almacen, unidades_bulto 
                             FROM tab_productos 
                             WHERE (producto = '$codigo' OR cod_producto_2 = '$codigo') LIMIT 1");
    
    if ($prod = $res_p->fetch_assoc()) {
        // Sincronizar precio mínimo a la web
        $p_min = $prod['precio_minimo'];
        $mysqli_web->query("UPDATE orden_articulos SET precio_unitario = '$p_min' WHERE id = '$id_item_web'");

        $stock_total = $prod['cantidad_existencia'] + $prod['cantidad_existencia_almacen'];

        if ($cantidad_pedida > $stock_total) {
            // No alcanza ni con ambos almacenes: SE ELIMINA
            $mysqli_web->query("DELETE FROM orden_articulos WHERE id = '$id_item_web'");
            $mensajes_informativos[] = ['tipo' => 'danger', 'texto' => "Producto <strong>{$prod['producto']}</strong> eliminado por falta de stock total."];
        } 
        elseif ($cantidad_pedida > $prod['cantidad_existencia']) {
            // Falta en temporal pero hay en almacén: SE PREPARA PARA TRANSFERIR
            $prod['cantidad_pedida'] = $cantidad_pedida;
            $articulos_para_transferir[] = $prod;
        }
    }
}

// Si todo está ok y no hay que mover nada, saltar a factura
if (empty($articulos_para_transferir) && empty($mensajes_informativos)) {
    header("Location: procesar_pedido_nuevo.php?id_orden=$id_orden&stock_listo=si");
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Sincronización y Pedido Almacén</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        body { background: #0f172a; color: #f8fafc; font-family: 'Segoe UI', sans-serif; }
        .card-almacen { background: #1e293b; border: 1px solid #2563eb; border-radius: 12px; padding: 25px; }
        .table-custom { color: #cbd5e1; }
        .badge-bulto { background: #f59e0b; color: #000; font-weight: bold; padding: 8px; }
    </style>
</head>
<body>
<div class="container mt-5">
    <div class="text-center mb-4">
        <h2><i class="fas fa-truck-loading text-primary"></i> Control de Despacho Almacén</h2>
        <p>Orden #<?php echo $id_orden; ?> | Cliente: <?php echo $_SESSION['nombres']; ?></p>
    </div>

    <?php foreach ($mensajes_informativos as $m): ?>
        <div class="alert alert-<?php echo $m['tipo']; ?>"><?php echo $m['texto']; ?></div>
    <?php endforeach; ?>

    <?php if (!empty($articulos_para_transferir)): ?>
    <div class="card-almacen shadow">
        <h4 class="mb-4 text-info">Productos a solicitar al Almacén Principal</h4>
        <form method="POST">
            <div class="table-responsive">
                <table class="table table-custom">
                    <thead>
                        <tr>
                            <th>Código / Producto</th>
                            <th class="text-center">Pedido</th>
                            <th class="text-center">Disp. Temporal</th>
                            <th class="text-center">A solicitar (Bultos)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($articulos_para_transferir as $row): 
                            $faltante = $row['cantidad_pedida'] - $row['cantidad_existencia'];
                            $uds_bulto = ($row['unidades_bulto'] > 0) ? $row['unidades_bulto'] : 1;
                            $bultos = ceil($faltante / $uds_bulto);
                            $total_uds = $bultos * $uds_bulto;
                        ?>
                        <tr>
                            <td>
                                <strong><?php echo $row['producto']; ?></strong><br>
                                <small class="text-muted"><?php echo $row['id_producto']; ?></small>
                                <input type="hidden" name="transferir[<?php echo $row['id_producto']; ?>][unidades]" value="<?php echo $total_uds; ?>">
                                <input type="hidden" name="transferir[<?php echo $row['id_producto']; ?>][bultos]" value="<?php echo $bultos; ?>">
                                <input type="hidden" name="transferir[<?php echo $row['id_producto']; ?>][codigo]" value="<?php echo $row['id_producto']; ?>">
                                <input type="hidden" name="transferir[<?php echo $row['id_producto']; ?>][nombre]" value="<?php echo $row['producto']; ?>">
                            </td>
                            <td class="text-center"><?php echo $row['cantidad_pedida']; ?></td>
                            <td class="text-center text-danger"><?php echo $row['cantidad_existencia']; ?></td>
                            <td class="text-center">
                                <span class="badge badge-bulto">
                                    <i class="fas fa-box"></i> <?php echo $bultos; ?> Bultos (<?php echo $total_uds; ?> uds)
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <button type="submit" name="ejecutar_transferencia" class="btn btn-primary btn-block btn-lg mt-3">
                REGISTRAR PEDIDO AL ALMACÉN Y FACTURAR <i class="fas fa-paper-plane ml-2"></i>
            </button>
        </form>
    </div>
    <?php else: ?>
        <div class="text-center mt-5">
            <a href="procesar_pedido_nuevo.php?id_orden=<?php echo $id_orden; ?>&stock_listo=si" class="btn btn-success btn-lg">
                TODO LISTO - GENERAR FACTURA <i class="fas fa-arrow-right"></i>
            </a>
        </div>
    <?php endif; ?>
</div>
</body>
</html>