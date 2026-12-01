<?php
require_once __DIR__ . '/includes/comisiones_sync.php';
cs_silenciar_replicacion();
// Incluir conexiones como se usan en tus archivos
require_once("coneccion/connection.php");      // DB Local ($mysqli)
require_once("coneccion/conexion_sevencorp.php"); // DB Web ($mysqli_web)
session_start();
if (empty($mysqli_web)) { http_response_code(503); die("Sin conexion a la base de datos web (limite de conexiones del hosting agotado). Intente de nuevo en unos minutos."); }

if (!isset($_GET['id_orden'])) {
    die("ID de orden no proporcionado.");
}

$id_orden = $mysqli->real_escape_string($_GET['id_orden']);

// 1. OBTENER CABECERA DEL PEDIDO DESDE LA WEB
$sql_orden = "SELECT * FROM orden WHERE id = '$id_orden'";
$res_orden = $mysqli_web->query($sql_orden);
$orden = $res_orden->fetch_assoc();

if (!$orden) die("Pedido no encontrado en la web.");

// 2. BUSCAR CLIENTE LOCAL (Usando RIF/Cédula para vincular sistemas)
$cedula_cliente = $orden['cedula_cliente']; 
$sql_cliente = "SELECT * FROM tab_clientes WHERE cedula = '$cedula_cliente'";
$res_cliente = $mysqli->query($sql_cliente);
$cliente = $res_cliente->fetch_assoc();

if (!$cliente) die("El cliente del pedido no existe en el sistema local.");

// 3. CONFIGURAR SESIÓN DEL CLIENTE (Igual que elegir_precio.php)
$_SESSION['id_cliente'] = $cliente['id_cliente'];
$_SESSION['nombres']    = $cliente['nombres'];
$_SESSION['cedula']     = $cliente['cedula'];
$_SESSION['vendedor']   = $cliente['vendedor'];
$_SESSION['tipo']       = $cliente['tipo']; // Tipo de cliente para precios
$_SESSION['id_vendedor'] = $cliente['id_vendedor'];

// 4. LIMPIAR CARRITO ANTERIOR
unset($_SESSION['carrito']);
$_SESSION['total_productos'] = 0;

// 5. PROCESAR ARTÍCULOS Y VALIDAR EXISTENCIAS
$sql_art = "SELECT * FROM orden_articulos WHERE id_orden = '$id_orden'";
$res_art = $mysqli_web->query($sql_art);

while ($item = $res_art->fetch_assoc()) {
    $codigo = $item['codigo_articulo']; // Campo según tu join en cargar_pedido.php
    $cantidad_pedida = $item['cantidad_pedida'];

    // Buscar producto localmente con sus precios y existencias
    $sql_p = "SELECT * FROM tab_productos WHERE producto = '$codigo' OR cod_producto_2 = '$codigo'";
    $res_p = $mysqli->query($sql_p);
    $prod = $res_p->fetch_assoc();

    if ($prod) {
        $id_p = $prod['id_producto'];
        $existencia_temp = $prod['cantidad_existencia'];
        $existencia_alm  = $prod['cantidad_existencia_almacen'];
        $bulto_unidades  = $prod['cantidad_bulto'];

        // Lógica de transferencia si falta en temporal
        if ($cantidad_pedida > $existencia_temp) {
            $faltante = $cantidad_pedida - $existencia_temp;
            $bultos_a_mover = ceil($faltante / $bulto_unidades);
            $unidades_a_mover = $bultos_a_mover * $bulto_unidades;

            // Validar que el almacén tenga lo necesario
            if ($unidades_a_mover > $existencia_alm) {
                $unidades_a_mover = floor($existencia_alm / $bulto_unidades) * $bulto_unidades;
            }

            if ($unidades_a_mover > 0) {
                // Ejecutar transferencia en DB Local
                $mysqli->query("UPDATE tab_productos SET 
                    cantidad_existencia = cantidad_existencia + $unidades_a_mover, 
                    cantidad_existencia_almacen = cantidad_existencia_almacen - $unidades_a_mover 
                    WHERE id_producto = '$id_p'");
                
                $existencia_temp += $unidades_a_mover; // Actualizar valor para el carrito
            }
        }

        // Determinar precio según el tipo de cliente (Lógica de crear_factura_nuevo.php)
        // NOTA: Aquí usamos el tipo_precio por defecto del cliente o redirigimos a elegir_precio.php
        // Para este ejemplo, cargaremos los datos y dejaremos que el usuario elija el precio.
        
        $_SESSION['total_productos']++;
        $_SESSION['carrito'][$_SESSION['total_productos']] = array(
            "id_producto"    => $id_p,
            "cantidad"       => min($cantidad_pedida, $existencia_temp), // Carga lo que hay disponible
            "producto"       => $prod['producto'],
            "descripcion"    => $prod['descripcion'],
            "cantidad_bulto" => $prod['cantidad_bulto'],
            "cantidad_minima"=> $prod['cantidad_minima'],
            "precio"         => 0, // Se actualizará en el siguiente paso
            "orden"          => $_SESSION['total_productos']
        );
    }
}

// 6. REDIRIGIR PARA SELECCIONAR PRECIO
// Esto permite que el usuario elija el tipo de precio y el sistema recalcule todo.
header("Location: elegir_precio.php?id_cliente=".$cliente['id_cliente']."&cedula=".$cliente['cedula']);
exit();