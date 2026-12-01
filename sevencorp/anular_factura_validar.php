<?php

require_once __DIR__ . '/includes/comisiones_sync.php';
cs_silenciar_replicacion();
sleep(1);
session_start();

// Si se cerró la sesión por otro lado
if (!isset($_SESSION['usuario'])) {
    header("Location: error1.php");
    exit();
}

$id_factura = $_GET["id_factura"] ?? null;
$id_vendedor = $_GET["id_vendedor"] ?? null;

if (empty($id_factura)) {
    $_SESSION['error_operacion'] = "si";
    $_SESSION['error_content'] = "ID de factura no proporcionado.";
    header("Location: facturas.php");
    exit();
}

// Incluir ambas conexiones. Las variables $mysqli_local y $mysqli_remote ya están definidas.
require("coneccion/conexion_local.php");
require("coneccion/conexion_remota.php");

// Verificar que ambas conexiones sean válidas
if ($mysqli_local->connect_errno) {
    $_SESSION['error_operacion'] = "si";
    $_SESSION['error_content'] = "Error de conexión a la base de datos LOCAL: " . $mysqli_local->connect_error;
    header("Location: facturas.php");
    exit();
}

if ($mysqli_remote->connect_errno) {
    $_SESSION['error_operacion'] = "si";
    $_SESSION['error_content'] = "Error de conexión a la base de datos REMOTA: " . $mysqli_remote->connect_error;
    header("Location: facturas.php");
    exit();
}

// Iniciar una transacción en ambas bases de datos
$mysqli_local->begin_transaction();
$mysqli_remote->begin_transaction();

// Paso 1: Obtener los productos del renglón de la factura
$sql = "SELECT id_producto, cantidad FROM tab_facturas_reng WHERE id_factura = ?";
$stmt_local = $mysqli_local->prepare($sql);
$stmt_local->bind_param("i", $id_factura);
$stmt_local->execute();
$row_local = $stmt_local->get_result();
$total_rows = $row_local->num_rows;

if ($total_rows == 0) {
    // No hay productos, solo anular la factura
    $stmt_local->close();
    $sql_anular = "UPDATE tab_facturas SET anulado = 'si' WHERE id_factura = ?";
    
    // Anular en base de datos local
    $stmt_anular_local = $mysqli_local->prepare($sql_anular);
    $stmt_anular_local->bind_param("i", $id_factura);
    if (!$stmt_anular_local->execute()) {
        $mysqli_local->rollback();
        $_SESSION['error_operacion'] = "si";
        $_SESSION['error_content'] = "Error al anular la factura en la base de datos local.";
        header("Location: facturas.php");
        exit();
    }
    $stmt_anular_local->close();

    // Anular en base de datos remota
    $stmt_anular_remote = $mysqli_remote->prepare($sql_anular);
    $stmt_anular_remote->bind_param("i", $id_factura);
    if (!$stmt_anular_remote->execute()) {
        $mysqli_remote->rollback();
        $mysqli_local->rollback(); // Revertir también la local si la remota falla
        $_SESSION['error_operacion'] = "si";
        $_SESSION['error_content'] = "Error al anular la factura en la base de datos remota.";
        header("Location: facturas.php");
        exit();
    }
    $stmt_anular_remote->close();

} else {
    // Hay productos, procesar devolución de inventario
    $sql_update_stock = "UPDATE tab_productos SET cantidad_venta = cantidad_venta - ?, cantidad_existencia = cantidad_existencia + ? WHERE id_producto = ?";
    $stmt_update_local = $mysqli_local->prepare($sql_update_stock);
    $stmt_update_remote = $mysqli_remote->prepare($sql_update_stock);

    while ($fila = $row_local->fetch_assoc()) {
        $id_producto = $fila['id_producto'];
        $cantidad_anulada = $fila['cantidad'];

        // Actualizar en base de datos local
        $stmt_update_local->bind_param("ddi", $cantidad_anulada, $cantidad_anulada, $id_producto);
        if (!$stmt_update_local->execute()) {
            $mysqli_local->rollback();
            $mysqli_remote->rollback();
            $_SESSION['error_operacion'] = "si";
            $_SESSION['error_content'] = "Error al actualizar el stock en la base de datos local.";
            header("Location: facturas.php");
            exit();
        }

        // Actualizar en base de datos remota
        $stmt_update_remote->bind_param("ddi", $cantidad_anulada, $cantidad_anulada, $id_producto);
        if (!$stmt_update_remote->execute()) {
            $mysqli_local->rollback();
            $mysqli_remote->rollback();
            $_SESSION['error_operacion'] = "si";
            $_SESSION['error_content'] = "Error al actualizar el stock en la base de datos remota.";
            header("Location: facturas.php");
            exit();
        }
    }

    $stmt_local->close();
    $stmt_update_local->close();
    $stmt_update_remote->close();

    // Anular la factura después de actualizar todos los productos
    $sql_anular = "UPDATE tab_facturas SET anulado = 'si' WHERE id_factura = ?";
    $stmt_anular_local = $mysqli_local->prepare($sql_anular);
    $stmt_anular_remote = $mysqli_remote->prepare($sql_anular);
    
    // Anular en base de datos local
    $stmt_anular_local->bind_param("i", $id_factura);
    if (!$stmt_anular_local->execute()) {
        $mysqli_local->rollback();
        $mysqli_remote->rollback();
        $_SESSION['error_operacion'] = "si";
        $_SESSION['error_content'] = "Error al anular la factura en la base de datos local.";
        header("Location: facturas.php");
        exit();
    }

    // Anular en base de datos remota
    $stmt_anular_remote->bind_param("i", $id_factura);
    if (!$stmt_anular_remote->execute()) {
        $mysqli_local->rollback();
        $mysqli_remote->rollback();
        $_SESSION['error_operacion'] = "si";
        $_SESSION['error_content'] = "Error al anular la factura en la base de datos remota.";
        header("Location: facturas.php");
        exit();
    }
    
    $stmt_anular_local->close();
    $stmt_anular_remote->close();
}

// Actualizar movimiento del usuario
$id_usuario_cp = $_SESSION["id_usuario"];
$sql_user_local = "UPDATE tab_usuarios SET movimiento = 'si' WHERE id_usuario = ?";
$stmt_user_local = $mysqli_local->prepare($sql_user_local);
$stmt_user_local->bind_param("i", $id_usuario_cp);

if (!$stmt_user_local->execute()) {
    $mysqli_local->rollback();
    $mysqli_remote->rollback();
    $_SESSION['error_operacion'] = "si";
    $_SESSION['error_content'] = "Error al actualizar el movimiento del usuario local.";
    header("Location: facturas.php");
    exit();
}
$stmt_user_local->close();

$sql_user_remote = "UPDATE tab_usuarios SET movimiento = 'si' WHERE id_usuario = ?";
$stmt_user_remote = $mysqli_remote->prepare($sql_user_remote);
$stmt_user_remote->bind_param("i", $id_usuario_cp);
if (!$stmt_user_remote->execute()) {
    $mysqli_local->rollback();
    $mysqli_remote->rollback();
    $_SESSION['error_operacion'] = "si";
    $_SESSION['error_content'] = "Error al actualizar el movimiento del usuario remoto.";
    header("Location: facturas.php");
    exit();
}
$stmt_user_remote->close();


// Si todas las operaciones fueron exitosas, hacer commit en ambas transacciones
$mysqli_local->commit();
$mysqli_remote->commit();

$_SESSION['factura_anulada'] = "si";
$id_vendedor = $_SESSION["id_vendedor"] ?? null;
echo "<script>location.href = 'buscar_facturas_vendedores_al_cobro.php?id_vendedor=$id_vendedor'</script>";

?>