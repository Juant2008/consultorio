<?php
require_once __DIR__ . '/includes/comisiones_sync.php';
cs_silenciar_replicacion();
session_start();
// Validar que la sesión de usuario esté activa
if (!isset($_SESSION['usuario'])) {
    header("Location: error1.php");
    exit();
}

// -----------------------------------------------------------
// 1. GESTIÓN DE CONEXIONES (UTILIZANDO AMBOS ARCHIVOS DE CONEXIÓN)
// -----------------------------------------------------------

// A. CONEXIÓN LOCAL (usa coneccion/conexion.php)
require_once('coneccion/conexion.php'); 
// Asignamos la conexión local
$pdo_local = $pdo_conn; 
unset($pdo_conn); // Liberar $pdo_conn para que el siguiente require lo use

$conexiones = ['local' => $pdo_local];
$errores_db = []; 

// B. CONEXIÓN REMOTA (usa coneccion/conexion2.php)
try {
    // Al requerir el archivo, este debe definir una nueva variable $pdo_conn con la conexión remota
    require_once('coneccion/conexion2.php');
    
    if (isset($pdo_conn)) {
        $pdo_remoto = $pdo_conn;
        
        // ** FIX CRUCIAL: FORZAR MODO DE TRANSACCIÓN Y ERRORES **
        // 1. Forzar que se lancen excepciones para errores
        $pdo_remoto->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        // 2. Desactivar el autocommit explícitamente (fundamental para asegurar que beginTransaction funcione)
        $pdo_remoto->setAttribute(PDO::ATTR_AUTOCOMMIT, false); 
        // 3. Opcional: forzar codificación
        $pdo_remoto->exec("SET NAMES 'utf8'");
        
        $conexiones['remoto'] = $pdo_remoto;
    } else {
        throw new PDOException("El archivo conexion2.php se cargó pero no definió la variable \$pdo_conn.");
    }

} catch (PDOException $e) {
    // Si la conexión remota falla al intentar cargar el archivo (conexion2.php)
    $error_msg_conn = "Error de CONEXIÓN a la base de datos remota (one4cars.com) via conexion2.php: " . $e->getMessage();
    $errores_db[] = $error_msg_conn;
}


// -----------------------------------------------------------
// 2. RECUPERAR Y VALIDAR DATOS DEL FORMULARIO
// -----------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: error.php?msg=Metodo no permitido");
    exit();
}

$id_proveedor = filter_input(INPUT_POST, 'id_proveedor', FILTER_VALIDATE_INT);
$productos_seleccionados = $_POST['seleccionado'] ?? [];
$cantidades = $_POST['cantidad'] ?? [];
$precios_cif = $_POST['precio_cif_item'] ?? [];
$tipo = $_POST['tipo'] ?? 'NO_DEFINIDO';

if (!$id_proveedor) {
    header("Location: error.php?msg=Falta el ID del proveedor.");
    exit();
}

$id_usuario_creador = $_SESSION['id_usuario'];

// -----------------------------------------------------------
// 3. FUNCIÓN CENTRAL DE PROCESAMIENTO (OC + TRANSITO + FABRICANDO)
// -----------------------------------------------------------

/**
 * Procesa la inserción de la OC, sus renglones y actualiza la cantidad_transito y cantidad_fabricando.
 * @param PDO $pdo_conn Objeto de conexión (local o remoto).
 * @param string $db_name Nombre de la base de datos (para fines de depuración).
 * @return int El ID de la Orden de Compra creada.
 * @throws PDOException Si falla alguna operación SQL.
 */
function procesar_orden_y_transito(
    $pdo_conn, 
    $id_proveedor, 
    $total_estimado, 
    $id_usuario_creador, 
    $tipo, 
    $productos_data,
    $db_name
) {
    // 3a. CREAR LA CABECERA DE LA ORDEN DE COMPRA (TAB_ORDENES_COMPRA)
    $estado = 'PENDIENTE';
    $fecha_registro = date('Y-m-d H:i:s');

    $sql_insert_oc = "
        INSERT INTO tab_ordenes_compra (
            id_proveedor, 
            fecha_registro, 
            estado, 
            total_estimado,
            id_usuario_creador,
            tipo_filtro
        ) 
        VALUES (
            :id_proveedor, 
            :fecha_registro, 
            :estado, 
            :total_estimado,
            :id_usuario_creador,
            :tipo_filtro
        )";
    
    $stmt_oc = $pdo_conn->prepare($sql_insert_oc);
    $stmt_oc->bindParam(':id_proveedor', $id_proveedor, PDO::PARAM_INT);
    $stmt_oc->bindParam(':fecha_registro', $fecha_registro, PDO::PARAM_STR);
    $stmt_oc->bindParam(':estado', $estado, PDO::PARAM_STR);
    $stmt_oc->bindParam(':total_estimado', $total_estimado);
    $stmt_oc->bindParam(':id_usuario_creador', $id_usuario_creador, PDO::PARAM_INT);
    $stmt_oc->bindParam(':tipo_filtro', $tipo, PDO::PARAM_STR);
    
    if (!$stmt_oc->execute()) {
        throw new PDOException("Falló la inserción de la cabecera de la OC.");
    }

    $id_orden_compra = $pdo_conn->lastInsertId();

    // CRUCIAL CHECK DE ID
    if (!$id_orden_compra) {
        throw new PDOException("Falló al obtener el ID de la Orden de Compra (LAST_INSERT_ID).");
    }

    // 3b. CREAR LOS DETALLES DE LA ORDEN DE COMPRA (TAB_ORDENES_COMPRA_RENG)
    $sql_insert_renglon = "
        INSERT INTO tab_ordenes_compra_reng (
            id_orden_compra, 
            id_producto, 
            cantidad_pedida, 
            precio_cif_elegido
        ) 
        VALUES (
            :id_orden_compra, 
            :id_producto, 
            :cantidad_pedida, 
            :precio_cif_elegido
        )";
    
    $stmt_renglon = $pdo_conn->prepare($sql_insert_renglon);
    
    // ** SQL ACTUALIZADO: Incluye cantidad_transito y cantidad_fabricando **
    $sql_update_productos = "
        UPDATE tab_productos 
        SET 
            cantidad_transito = cantidad_transito + :cantidad_pedida,
            cantidad_fabricando = cantidad_fabricando + :cantidad_pedida 
        WHERE id_producto = :id_producto
    ";
    $stmt_update_productos = $pdo_conn->prepare($sql_update_productos);

    foreach ($productos_data as $data) {
        $id_prod = $data['id_prod'];
        $cantidad = $data['cantidad'];
        $precio = $data['precio'];

        // 1. Insertar renglón de la OC
        $stmt_renglon->bindParam(':id_orden_compra', $id_orden_compra, PDO::PARAM_INT);
        $stmt_renglon->bindParam(':id_producto', $id_prod, PDO::PARAM_INT);
        $stmt_renglon->bindParam(':cantidad_pedida', $cantidad, PDO::PARAM_INT);
        $stmt_renglon->bindParam(':precio_cif_elegido', $precio);
        $stmt_renglon->execute();
        
        // 2. Actualizar ambos campos en tab_productos
        $stmt_update_productos->bindParam(':cantidad_pedida', $cantidad, PDO::PARAM_INT);
        $stmt_update_productos->bindParam(':id_producto', $id_prod, PDO::PARAM_INT);
        $stmt_update_productos->execute();
    }
    
    return $id_orden_compra;
}

// -----------------------------------------------------------
// 4. PREPARACIÓN DE DATOS Y VALIDACIÓN DE LISTA
// -----------------------------------------------------------
$productos_data_list = [];
$total_estimado = 0;

foreach ($productos_seleccionados as $id_prod => $value) {
    if ((int)$value === 1) {
        $cantidad = (int)($cantidades[$id_prod] ?? 0);
        $precio = (float)($precios_cif[$id_prod] ?? 0.00);
        
        if ($cantidad > 0 && $precio > 0) {
            $productos_data_list[] = [
                'id_prod' => (int)$id_prod,
                'cantidad' => $cantidad,
                'precio' => $precio
            ];
            $total_estimado += $cantidad * $precio;
        }
    }
}

if (empty($productos_data_list)) {
     $error_msg = "Ninguno de los productos seleccionados tiene una cantidad o precio válidos (> 0) para generar la Orden de Compra.";
     header("Location: seleccionar_productos_orden_de_compra.php?id_proveedor={$id_proveedor}&tipo={$tipo}&status=error&msg=" . urlencode($error_msg));
     exit();
}

$id_orden_compra_local = 0;


// -----------------------------------------------------------
// 5. EJECUCIÓN EN AMBAS BASES DE DATOS CON TRANSACCIONES
// -----------------------------------------------------------
foreach ($conexiones as $db_name => $pdo_conn) {
    try {
        
        // FIX ADICIONAL: Establecer Nivel de Aislamiento de Transacción para la remota
        if ($db_name === 'remoto') {
             $pdo_conn->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
        }

        $pdo_conn->beginTransaction();
        
        $current_id_oc = procesar_orden_y_transito(
            $pdo_conn, 
            $id_proveedor, 
            $total_estimado, 
            $id_usuario_creador, 
            $tipo, 
            $productos_data_list,
            $db_name // Nombre de la DB para el reporte
        );
        
        $pdo_conn->commit();
        
        // Guardar el ID de la OC de la base de datos local
        if ($db_name === 'local') {
            $id_orden_compra_local = $current_id_oc;
        }

    } catch (PDOException $e) {
        // En caso de error de TRANSACCIÓN, intentar deshacer
        if ($pdo_conn->inTransaction()) {
            $pdo_conn->rollBack();
        }
        
        $error_message = $e->getMessage();
        
        // Obtener información detallada del error de PDO
        $error_info = $pdo_conn->errorInfo();
        if ($error_info[0] !== '00000') {
             $error_message .= " [PDO Code: {$error_info[0]}, Driver Code: {$error_info[1]}, Info: {$error_info[2]}]";
        }
        
        $errores_db[] = "Error de TRANSACCIÓN en DB **{$db_name}**: " . $error_message;
    }
}


// -----------------------------------------------------------
// 6. REDIRECCIONAR AL RESULTADO FINAL
// -----------------------------------------------------------

if (empty($errores_db)) {
    // Éxito en ambas DBs
    $msg_exito = "La Orden de Compra **N° {$id_orden_compra_local}** ha sido guardada como PENDIENTE y la cantidad en tránsito/fabricación actualizada en **ambas** bases de datos, con un total estimado de $" . number_format($total_estimado, 2);
    
    header("Location: seleccionar_productos_orden_de_compra.php?id_proveedor={$id_proveedor}&tipo={$tipo}&status=success&msg=" . urlencode($msg_exito));
    exit();
    
} else {
    // Fracaso en una o ambas DBs
    $error_title = "Error al Guardar la Orden de Compra";
    
    $error_msg_final = "La Orden de Compra **N° {$id_orden_compra_local}** fue guardada correctamente en la base de datos **local**, pero falló en la base de datos **remota** (one4cars.com) durante el proceso.";
        
    $error_msg_final .= "<br><br><b>Detalles del Error en DB Remota:</b> <ul>";
    foreach ($errores_db as $error) {
        if (strpos($error, 'remoto') !== false) {
             $error_msg_final .= "<li>" . htmlspecialchars($error) . "</li>";
        }
    }
    $error_msg_final .= "</ul>";

    header("Location: seleccionar_productos_orden_de_compra.php?id_proveedor={$id_proveedor}&tipo={$tipo}&status=error&msg=" . urlencode($error_title . ': ' . strip_tags($error_msg_final)));
    exit();
}
?>