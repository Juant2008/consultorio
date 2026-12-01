<?php
require_once __DIR__ . '/includes/comisiones_sync.php';
cs_silenciar_replicacion();
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();

// Carga robusta de la conexión local
require_once("coneccion/conexion.php");
$conn1 = null;
if (isset($pdo_conn) && $pdo_conn instanceof PDO) { $conn1 = $pdo_conn; }
elseif (isset($conexion) && $conexion instanceof PDO) { $conn1 = $conexion; }
elseif (isset($conn) && $conn instanceof PDO) { $conn1 = $conn; }

// Carga robusta de la conexión remota
$conn2 = null;
if (file_exists("coneccion/conexion2.php")) {
    @include_once("coneccion/conexion2.php");
    if (isset($pdo_conn2) && $pdo_conn2 instanceof PDO) { $conn2 = $pdo_conn2; }
    elseif (isset($conexion2) && $conexion2 instanceof PDO) { $conn2 = $conexion2; }
    elseif (isset($conn2) && $conn2 instanceof PDO) { $conn2 = $conn2; }
    elseif (isset($pdo_conn) && $pdo_conn instanceof PDO && $pdo_conn !== $conn1) { $conn2 = $pdo_conn; }
}

// Capturar parámetros de forma segura
$id_reng   = $_REQUEST['id_fact_reng'] ?? $_REQUEST['id'] ?? 0;
$id_fact   = $_REQUEST['id_factura'] ?? 0;
$id_prod   = $_REQUEST['id_producto'] ?? 0;
$cantidad  = (float)($_REQUEST['cantidad'] ?? 0);

if (!$id_reng) {
    die("<script>alert('Error crítico: Falta el ID del renglón a eliminar.'); window.history.back();</script>");
}

$bases = [
    'Local' => $conn1,
    'Remota' => $conn2
];

$eliminaciones_exitosas = 0;
$detalles_proceso = [];

foreach ($bases as $nombre_db => $db) {
    if (!$db) {
        $detalles_proceso[] = "[$nombre_db] Sin conexión activa.";
        continue;
    }

    try {
        // Asegurar modo de excepción en PDO
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        if (!$db->inTransaction()) {
            $db->beginTransaction();
        }

        // 1. Buscar el renglón para obtener datos reales
        $stmt_check = $db->prepare("SELECT id_factura, cantidad FROM tab_facturas_reng WHERE id_fact_reng = ?");
        $stmt_check->execute([$id_reng]);
        $renglon_datos = $stmt_check->fetch(PDO::FETCH_ASSOC);

        if (!$renglon_datos) {
            if ($db->inTransaction()) $db->rollBack();
            $detalles_proceso[] = "[$nombre_db] El renglón ID $id_reng no existe en esta tabla.";
            continue;
        }

        $id_fact_real = $renglon_datos['id_factura'];
        $cant_real = (float)$renglon_datos['cantidad'];
        $cant_a_devolver = ($cantidad > 0) ? $cantidad : $cant_real;

        if (!$id_fact && $id_fact_real) {
            $id_fact = $id_fact_real;
        }

        // 2. RESTAURAR INVENTARIO DEL PRODUCTO (devolver stock)
        if ($id_prod > 0 && $cant_a_devolver > 0) {
            $sql_revertir = "UPDATE tab_productos SET 
                             cantidad_existencia = cantidad_existencia + ?, 
                             cantidad_venta = GREATEST(0, cantidad_venta - ?) 
                             WHERE id_producto = ?";
            $stmt_rev = $db->prepare($sql_revertir);
            $stmt_rev->execute([$cant_a_devolver, $cant_a_devolver, $id_prod]);
        }

        // 3. ELIMINAR EL RENGLÓN DE LA FACTURA
        $sql_delete = "DELETE FROM tab_facturas_reng WHERE id_fact_reng = ?";
        $stmt_del = $db->prepare($sql_delete);
        $stmt_del->execute([$id_reng]);
        
        $filas_afectadas = $stmt_del->rowCount();

        // 4. RECALCULAR TOTAL FACTURA
        $sql_sum = "SELECT SUM((cantidad * precio_unitario) * (1 - (descuento/100))) FROM tab_facturas_reng WHERE id_factura = ?";
        $stmt_sum = $db->prepare($sql_sum);
        $stmt_sum->execute([$id_fact_real]);
        $nuevo_total = (float)($stmt_sum->fetchColumn() ?: 0);

        // 5. CALCULAR COMISIÓN (10%)
        $comision = $nuevo_total * 0.10;

        // 6. ACTUALIZAR CABECERA DE LA FACTURA
        $sql_fact = "UPDATE tab_facturas SET total = ?, total_desc = ?, comision = ? WHERE id_factura = ?";
        $db->prepare($sql_fact)->execute([$nuevo_total, $nuevo_total, $comision, $id_fact_real]);

        if ($db->inTransaction()) {
            $db->commit();
        }
        
        $eliminaciones_exitosas++;
        $detalles_proceso[] = "[$nombre_db] Eliminado con éxito (Filas afectadas: $filas_afectadas).";

    } catch (Exception $e) {
        if ($db && $db->inTransaction()) {
            try { $db->rollBack(); } catch (Exception $ex) {}
        }
        $detalles_proceso[] = "[$nombre_db] Error SQL: " . $e->getMessage();
    }
}

$id_fact_redir = ($id_fact > 0) ? $id_fact : 6402;

if ($eliminaciones_exitosas === 0) {
    $mensaje_debug = implode("\\n", $detalles_proceso);
    echo "<script>
            alert('No se pudo eliminar el renglón en ninguna base de datos.\\n\\nDetalles técnicos:\\n" . addslashes($mensaje_debug) . "');
            window.history.back();
          </script>";
    exit;
}

echo "<script>
        alert('¡Renglón eliminado y stock devuelto exitosamente!');
        if (window.opener && !window.opener.closed) {
            window.opener.location.reload();
            window.close();
        } else {
            window.location.href = 'editar_factura.php?id_factura=" . (int)$id_fact_redir . "';
        }
      </script>";
?>