<?php
session_start(); // This must be the very first thing in the script, before any output.
// Define constants or include other necessary files that don't produce output.
define("NRO_REGISTROS", 200);
require_once('includes/tasas_binance.php');

// Include database connections here, ensuring they don't produce any output.
// These files (conexion.php, conexion4_1.php, Configuracion2.php, conexion5.php)
// should ONLY contain PHP code for connection and nothing else (no blank lines, spaces outside PHP tags).
require_once('coneccion/conexion.php'); // PDO connection
// We'll require other connections *inside* the POST block when they are needed.
// --- INICIO DE SUSTITUCIÓN ---
$dias_pago_calculado = 0;
// Usamos la conexión PDO $pdo_conn que ya está definida en la línea 11
$stmt_fecha = $pdo_conn->prepare("SELECT fecha_reg FROM tab_facturas WHERE nro_factura = :nro LIMIT 1");
$nro_factura_param = $_GET['nro_factura'] ?? $_POST['nro_factura'] ?? '';
$stmt_fecha->execute([':nro' => $nro_factura_param]);
$row_f = $stmt_fecha->fetch(PDO::FETCH_ASSOC);
$total_get  = $_GET['total'] ?? $_POST['total_original_invoice'] ?? 0;
if ($row_f && !empty($row_f['fecha_reg'])) {
    $fecha_actual = new DateTime(date('Y-m-d'));
    $fecha_factura = new DateTime($row_f['fecha_reg']);
    $intervalo = $fecha_factura->diff($fecha_actual);
    $dias_pago_calculado = $intervalo->days;
    
    if ($fecha_actual < $fecha_factura) {
        $dias_pago_calculado = $dias_pago_calculado * -1;
    }
}

// IGUALACIÓN CRÍTICA: 
// Pasamos el cálculo a la variable que ya usa el resto de tu programa (las 740 líneas)
$dias_pago_session = $dias_pago_calculado; 
// --- FIN DE SUSTITUCIÓN ---


// --- Start of POST request processing (move this to the very top) ---
if (isset($_POST['enviar'])) {
    // Collect and sanitize POST data
    $id_factura_posted = $_POST['id_factura'];
    $nro_factura_posted = $_POST['nro_factura'];
    $nombres_posted = $_POST['nombres'];

    // Original total of the invoice (from hidden input, set by GET)
    $total_original_invoice = floatval($_POST['total_original_invoice']);
    // Abono already registered (from hidden input, set by GET)
    $abono_factura_anterior = floatval($_POST['abono_factura_anterior']);
    // New amount being paid NOW by the user (from form input)
    $monto_abono_actual = floatval($_POST['monto_abono_actual']);
    // The new total abono (previous + current) for the invoice, passed from JS hidden input
    $abono_factura_to_save = floatval($_POST['abono_factura_nuevo']);

    $dolarOficial_posted = floatval($_POST['dolarOficial']); // Solo referencia BCV: NO se usa para cobrar
    $dolarbinance_posted = floatval($_POST['dolarBinance']);

    // El cobro es SIEMPRE a la tasa Binance (compra de USDT por Banesco), nunca a BCV
    if ($dolarbinance_posted <= 0) {
        $dolarbinance_posted = obtener_dolar_binance_compra();
    }
    if ($dolarbinance_posted <= 0) {
        $_SESSION['message'] = ['type' => 'error', 'text' => 'No se pudo obtener la cotización Binance. El pago no fue grabado.'];
        header("Location: buscar_facturas_vendedores_al_cobro.php?id_cliente=" . urlencode($_SESSION['id_cliente'] ?? ''));
        exit();
    }

    // Calculate the total payment in bolivares for this CURRENT transaction
    $total_bolivares_current_payment = $monto_abono_actual * $dolarbinance_posted;

    // Determine if the invoice is fully paid
    $pagada_status    = 'SI';
    $entregada_status = 'SI';
    $cobrado_status   = 'SI';
    $abono_bolivares  = 'SI';

    $dias_pago_session = $_POST['dias_pago'] ?? $_GET['dias_pago'] ?? 0;
    $errores_db = array();

    // --- Update tab_facturas (main database) using PDO ---
// --- Update tab_facturas (main database) using PDO ---
    try {
        // CORRECCIÓN: Se agregaron los marcadores correctos y se aseguró que coincidan con bindParam
        $stmt = $pdo_conn->prepare("UPDATE tab_facturas SET
            pagada = :pagada,
            entregada = :entregada,
            cobrado = :cobrado,
            dias_pago = :dias_pago,
            total_desc = :total_desc,
            abono_factura = :abono_factura,
            abono_bolivares = :abono_bolivares
            WHERE nro_factura = :nro_factura");

        // Asignación estricta de parámetros
        $stmt->bindParam(':pagada', $pagada_status, PDO::PARAM_STR);
        $stmt->bindParam(':entregada', $entregada_status, PDO::PARAM_STR);
        $stmt->bindParam(':cobrado', $cobrado_status, PDO::PARAM_STR);
        $stmt->bindParam(':dias_pago', $dias_pago_session, PDO::PARAM_INT);
        $stmt->bindParam(':total_desc', $total_original_invoice, PDO::PARAM_STR);
        $stmt->bindParam(':abono_factura', $abono_factura_to_save, PDO::PARAM_STR);
        $stmt->bindParam(':abono_bolivares', $abono_bolivares, PDO::PARAM_STR);
        $stmt->bindParam(':nro_factura', $nro_factura_posted, PDO::PARAM_STR);
        
        $stmt->execute();

        // --- Update tab_pagos (main database) using PDO ---
        $stmt_pagos = $pdo_conn->prepare("UPDATE tab_pagos  SET cobrado = :cobrado , retirar = 'NO' WHERE nro_factura = :nro_factura");
        $stmt_pagos->bindParam(':cobrado', $cobrado_status, PDO::PARAM_STR);
        $stmt_pagos->bindParam(':nro_factura', $nro_factura_posted, PDO::PARAM_STR);
        $stmt_pagos->execute();

    } catch (PDOException $e) {
        // Esto imprimirá el error exacto en el log del servidor si algo falla
        error_log("Database error updating main DB: " . $e->getMessage());
        $errores_db[] = 'BD local (venezon): ' . $e->getMessage();
    }
    // --- Updates for other databases (using MySQLi connections as per original) ---
    // Only require/include connection files if they are not already.
    // Ensure these files ONLY contain connection code and no extraneous output.

    // Update for conexion4_1.php (BD REMOTA: este archivo crea $conexion, NO $mysqli)
    require_once('conexion4_1.php');
    if (isset($conexion) && $conexion) {
        $pagada_status_sql = mysqli_real_escape_string($conexion, $pagada_status);
        $entregada_status_sql = mysqli_real_escape_string($conexion, $entregada_status);
        $cobrado_status_sql = mysqli_real_escape_string($conexion, $cobrado_status);
        $nro_factura_posted_sql = mysqli_real_escape_string($conexion, $nro_factura_posted);
        $dias_pago_sql = (int)$dias_pago_session;
        $total_original_invoice_sql = (float)$total_original_invoice;
        $abono_factura_to_save_sql = (float)$abono_factura_to_save;

        $VARACTSQL = "UPDATE tab_facturas SET pagada = 'SI',abono_bolivares = '$abono_bolivares' , entregada = '$entregada_status_sql', cobrado = '$cobrado_status_sql', dias_pago = $dias_pago_sql, total_desc = $total_original_invoice_sql, abono_factura = $abono_factura_to_save_sql WHERE nro_factura = '$nro_factura_posted_sql'";
        if (!mysqli_query($conexion, $VARACTSQL)) {
            error_log("Error updating via conexion4_1.php: " . mysqli_error($conexion));
            $errores_db[] = 'BD remota (4_1): ' . mysqli_error($conexion);
        }
        mysqli_close($conexion);
        unset($conexion); // conexion5.php creará después su propia conexión LOCAL
    } else {
        error_log("MySQLi connection not available from conexion4_1.php");
        $errores_db[] = 'No se pudo conectar a la BD remota (4_1).';
    }

    // Update for Configuracion2.php (BD REMOTA: misma BD one4cars, tablas adicionales)
    require_once('coneccion/Configuracion2.php');
    if (isset($mysqli) && $mysqli) {
        $pagada_status_sql = $mysqli->real_escape_string($pagada_status);
        $entregada_status_sql = $mysqli->real_escape_string($entregada_status);
        $cobrado_status_sql = $mysqli->real_escape_string($cobrado_status);
        $nro_factura_posted_sql = $mysqli->real_escape_string($nro_factura_posted);
        $dias_pago_sql = (int)$dias_pago_session;
        $total_original_invoice_sql = (float)$total_original_invoice;
        $abono_factura_to_save_sql = (float)$abono_factura_to_save;

        $sql_config2_facturas = "UPDATE tab_facturas SET pagada = 'SI' ,abono_bolivares = '$abono_bolivares' , entregada = '$entregada_status_sql', cobrado = '$cobrado_status_sql', dias_pago = $dias_pago_sql, total_desc = $total_original_invoice_sql, abono_factura = $abono_factura_to_save_sql WHERE nro_factura = '$nro_factura_posted_sql'";
        if (!$mysqli->query($sql_config2_facturas)) {
            error_log("Error updating facturas via Configuracion2.php: " . $mysqli->error);
            $errores_db[] = 'BD remota (facturas): ' . $mysqli->error;
        }

        $sql_config2_reporte_pagos = "UPDATE tab_reporte_pagos SET cobrado = '$cobrado_status_sql' WHERE nro_factura = '$nro_factura_posted_sql'";
        if (!$mysqli->query($sql_config2_reporte_pagos)) {
            error_log("Error updating reporte_pagos via Configuracion2.php: " . $mysqli->error);
            $errores_db[] = 'BD remota (reporte_pagos): ' . $mysqli->error;
        }

        $sql_config2_pagos = "UPDATE tab_pagos SET cobrado = '$cobrado_status_sql' , retirar = 'NO' WHERE nro_factura = '$nro_factura_posted_sql'";
        if (!$mysqli->query($sql_config2_pagos)) {
            error_log("Error updating pagos via Configuracion2.php: " . $mysqli->error);
            $errores_db[] = 'BD remota (pagos): ' . $mysqli->error;
        }
        $mysqli->close();
        unset($mysqli);
    } else {
        error_log("MySQLi connection not available from Configuracion2.php");
        $errores_db[] = 'No se pudo conectar a la BD remota (Config2).';
    }

    // --- Insert into registroone4cars and registroruta51 ---
    $fecha = date('Y-m-d');
    $cliente_name = $_SESSION['nombres'] ?? $nombres_cliente_get;
    $operacion = "DEPOSITOS";
    $bancoorigen = 0; // Placeholder
    $bancodestino = "BANESCO VENEZUELA";
    $tiposalida = 0; // Placeholder
    $quienrecibe = $_SESSION['vendedor'] ?? $nombre_vendedor;
    $indiquegasto = 0; // Placeholder
    $impuesto = 0; // Placeholder
    $flete = 0; // Placeholder
    $proveedor = 0; // Placeholder
    $numerofactura = $nro_factura_posted;
    $divisa = "BOLIVARES";
    $monto_dolares_actual_abono = (float)$monto_abono_actual;
    $monto_bolivares_actual_abono = (float)$total_bolivares_current_payment;

    $razondeposito = 'Venta ' . $cliente_name . ' Pago Nota No ' . $nro_factura_posted . ' PAGO BINANCE POR BANESCO. Monto en Bolívares: ' . number_format($monto_bolivares_actual_abono, 2, '.', '');
    $razon = 'Venta ' . $cliente_name . ' Pago Nota ' . $nro_factura_posted . ' PAGO BINANCE (COMPRA POR BANESCO). Monto en Dólares: ' . number_format($monto_dolares_actual_abono, 2, '.', '') . ' Cotización Binance (compra): ' . number_format($dolarbinance_posted, 2, '.', '') . ' Cotización BCV (solo referencia): ' . number_format($dolarOficial_posted, 2, '.', '') . ' Monto en Bolívares: ' . number_format($monto_bolivares_actual_abono, 2, '.', '');

    // For registroone4cars via conexion5.php
    require_once("coneccion/conexion5.php"); // This must provide a *distinct* $conexion variable
    if (isset($conexion) && $conexion) { // Check if $conexion (from conexion5.php) is available
        $fecha_sql = $conexion->real_escape_string($fecha);
        $operacion_sql = $conexion->real_escape_string($operacion);
        $bancodestino_sql = $conexion->real_escape_string($bancodestino);
        $quienrecibe_sql = $conexion->real_escape_string($quienrecibe);
        $razondeposito_sql = $conexion->real_escape_string($razondeposito);
        $cliente_name_sql = $conexion->real_escape_string($cliente_name);
        $numerofactura_sql = $conexion->real_escape_string($numerofactura);
        $divisa_sql = $conexion->real_escape_string($divisa);
        $razon_sql = $conexion->real_escape_string($razon);
        $bancoorigen_sql = (int)$bancoorigen;
        $tiposalida_sql = (int)$tiposalida;
        $indiquegasto_sql = (float)$indiquegasto;
        $impuesto_sql = (float)$impuesto;
        $flete_sql = (float)$flete;
        $proveedor_sql = (int)$proveedor;
        $monto_bolivares_actual_abono_sql = (float)$monto_bolivares_actual_abono;

        $insert_query_one4cars = "INSERT INTO registroone4cars (ID, fecha, operacion, bancoorigen, bancodestino, tiposalida, quienrecibe, indiquegasto, impuesto, razondeposito, flete, proveedor, cliente, numerofactura, monto, divisa, razon) VALUES (NULL, '$fecha_sql', '$operacion_sql', $bancoorigen_sql, '$bancodestino_sql', $tiposalida_sql, '$quienrecibe_sql', $indiquegasto_sql, $impuesto_sql, '$razondeposito_sql', $flete_sql, $proveedor_sql, '$cliente_name_sql', '$numerofactura_sql', '0', '$divisa_sql', '$razon_sql')";
        if (!mysqli_query($conexion, $insert_query_one4cars)) {
            error_log("Error al agregar registro a registroone4cars (conexion5.php): " . mysqli_error($conexion));
            $errores_db[] = 'BD local (registroone4cars): ' . mysqli_error($conexion);
        }
    } else {
        error_log("MySQLi connection not available from conexion5.php");
        $errores_db[] = 'No se pudo conectar a la BD local de reportes (buscador).';
    }

    // For registroruta51 via conexion5.php (using the same $conexion, assuming it's still open)
    if (isset($conexion) && $conexion) { // Re-check if $conexion is still valid
        $insert_query_ruta51 = "INSERT INTO registroruta51 (ID, fecha, operacion, bancoorigen, bancodestino, tiposalida, quienrecibe, indiquegasto, impuesto, razondeposito, flete, proveedor, cliente, numerofactura, monto, divisa, razon) VALUES (NULL, '$fecha_sql', '$operacion_sql', $bancoorigen_sql, '$bancodestino_sql', $tiposalida_sql, '$quienrecibe_sql', $indiquegasto_sql, $impuesto_sql, '$razondeposito_sql', $flete_sql, $proveedor_sql, '$cliente_name_sql', '$numerofactura_sql', '$monto_bolivares_actual_abono_sql', '$divisa_sql', '$razon_sql')";
        if (!mysqli_query($conexion, $insert_query_ruta51)) {
            error_log("Error al agregar registro a registroruta51 (conexion5.php): " . mysqli_error($conexion));
            $errores_db[] = 'BD local (registroruta51): ' . mysqli_error($conexion);
        }
        if (isset($conexion)) mysqli_close($conexion); // Close connection for conexion5.php
    }

    // --- Resultado final: local + remota ---
    if (empty($errores_db)) {
        $_SESSION['message'] = [
            'type' => 'success',
            'text' => 'Pago grabado en BD local (venezon/buscador) y BD remota (one4cars) con tasa Binance (compra por Banesco).'
        ];
    } else {
        $_SESSION['message'] = [
            'type' => 'error',
            'text' => 'El pago se procesó pero hubo errores: ' . implode(' | ', $errores_db)
        ];
    }

    // --- AFTER ALL PROCESSING, REDIRECT ---
    header("Location: buscar_facturas_vendedores_al_cobro.php?id_cliente=" . urlencode($_SESSION['id_cliente'] ?? ''));
    exit(); // Always exit after a header redirect
}
// --- End of POST request processing ---

// Variable initialization and data fetching for initial page load
// If it's a GET request, or the POST failed and didn't redirect, the page will continue to load normally below.
$definido = isset($_SESSION['usuario']);
if ($definido == false) {
    header("Location: error1.php");
    exit();
}

$id_usuario = $_SESSION['id_usuario'];
$nro = 0; // Unused variable

$id_factura = $_GET['id_factura'] ?? null;
$nombre_vendedor = $_GET['vendedor'] ?? null;
$pagada = $_GET['pagada'] ?? null;
$dias_pago = $_GET['dias_pago'] ?? null;
$nro_factura_get = $_GET['nro_factura'] ?? null;
$nombres_cliente_get = $_GET['nombres'] ?? null;
$total_get = (float)($_GET['total'] ?? 0);
$abono_factura_get = (float)($_GET['abono_factura'] ?? 0);
$dolarOficial_get = (float)($_GET['dolarOficial'] ?? 0);
$dolarBinance_get = (float)($_GET['dolarBinance'] ?? 0);
// La tasa por defecto es siempre Binance (compra por Banesco), nunca BCV
$tasa_binance_compra = obtener_dolar_binance_compra();
if ($tasa_binance_compra > 0) {
    $dolarBinance_get = $tasa_binance_compra;
}
// Initialize DB-fetched variables for the display part of the page
$nro_factura = "";
$abono_factura_db = 0;
$id_cliente = "";
$total_db = 0;
$total_desc_db = 0;
$descuento = 0;
$nombres_cliente = "";
$vendedor_db = "";
$cedula_vendedor = "";
$celular_vendedor = "";
$comision = 0;
$comision_pagada = "";
$abono_bolivares = "NO";

// Fetch invoice details from tab_facturas using PDO if id_factura is provided
if ($id_factura) {
    try {
        // Ensure $pdo_conn is available from 'coneccion/conexion.php'
        $sql2 = 'SELECT * FROM tab_facturas WHERE (id_factura = :id_factura)';
        $query2 = $pdo_conn->prepare($sql2);
        $query2->bindParam(':id_factura', $id_factura, PDO::PARAM_INT);
        $query2->execute();
        $results = $query2->fetchAll(PDO::FETCH_OBJ);

        if ($query2->rowCount() > 0) {
            foreach ($results as $result) {
                $nro_factura = $result->nro_factura;
                $abono_factura_db = (float)$result->abono_factura;
                $id_cliente = $result->id_cliente;
                $total_db = (float)$result->total;
                $total_desc_db = (float)$result->total_desc;
                $descuento = (float)$result->descuento;
                $nombres_cliente = $result->nombres;
                $vendedor_db = $result->vendedor;
                $cedula_vendedor = $result->cedula_vendedor;
                $celular_vendedor = $result->celular_vendedor;
                $comision = (float)$result->comision;
                $comision_pagada = $result->comision_pagada;
                $abono_bolivares = $result->abono_bolivares;

                // Update session variables for consistency
                $_SESSION['nro_factura'] = $nro_factura;
                $_SESSION['id_cliente'] = $id_cliente;
                $_SESSION['total'] = $total_db;
                $_SESSION['total_desc'] = $total_desc_db;
                $_SESSION['descuento'] = $descuento;
                $_SESSION['nombres'] = $nombres_cliente;
                $_SESSION['vendedor'] = $vendedor_db;
                $_SESSION['cedula_vendedor'] = $cedula_vendedor;
                $_SESSION['celular_vendedor'] = $celular_vendedor;
                $_SESSION['comision'] = $comision;
                $_SESSION['comision_pagada'] = $comision_pagada;
                $_SESSION['dias_pago'] = $dias_pago;
            }
        }
    } catch (PDOException $e) {
        error_log("Database error fetching invoice: " . $e->getMessage());
        echo "<script>alert('Error al cargar los datos de la factura. Por favor, intente de nuevo más tarde.');</script>";
    }
}

// Calculate derived values based on current (or initial) state for display purposes
$monto_pendiente_display = ($total_get - $abono_factura_get);
$amount_to_pay_initial = $monto_pendiente_display;
$total_bolivares_display = $amount_to_pay_initial * $dolarBinance_get;
$dolares_recuperados_display = ($total_bolivares_display > 0 && $dolarBinance_get > 0) ? $total_bolivares_display / $dolarBinance_get : 0;
$factura_neta_sin_comision_display = $total_get * 0.90;

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>SevenCorp - Pago de Factura</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="shortcut icon" href="imagen/avatar.png" />
    <meta name="viewport" content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
    <style type="text/css">
        :root {
            --primary-color: #007bff;
            --secondary-color: #6c757d;
            --success-color: #28a745;
            --info-color: #17a2b8;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --light-bg: #f8f9fa;
            --dark-bg: #343a40;
            --white: #ffffff;
            --text-color: #333;
            --border-color: #dee2e6;
            --card-bg: #ffffff;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-bg);
            color: var(--text-color);
            line-height: 1.6;
        }
        .navbar {
            background-color: var(--white);
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            padding: 10px 0;
        }
        .navbar-brand img {
            height: 45px;
            margin-right: 15px;
        }
        .navbar-nav .nav-link {
            color: var(--text-color);
            font-weight: 500;
            margin: 0 10px;
            transition: color 0.3s ease;
        }
        .navbar-nav .nav-link:hover {
            color: var(--primary-color);
        }
        .container.mt-4 {
            padding-top: 20px;
        }
        h2, h3 {
            color: var(--primary-color);
            margin-bottom: 25px;
            text-align: center;
            font-weight: 600;
        }
        .payment-card {
            background-color: var(--card-bg);
            border-radius: 12px;
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.1);
            padding: 30px;
            max-width: 600px;
            margin: 30px auto;
            border: 1px solid var(--border-color);
        }
        .form-label {
            font-weight: 600;
            color: var(--text-color);
            margin-bottom: 5px;
            display: block;
            text-align: left;
        }
        .form-control {
            border-radius: 8px;
            border: 1px solid var(--border-color);
            padding: 10px 15px;
            font-size: 1rem;
            box-shadow: inset 0 1px 3px rgba(0, 0, 0, 0.05);
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(0, 123, 255, 0.25);
            outline: none;
        }
        .input-group-text {
            background-color: var(--primary-color);
            color: var(--white);
            border: 1px solid var(--primary-color);
            border-radius: 8px 0 0 8px;
            padding: 10px 15px;
        }
        .input-group .form-control:first-child {
             border-radius: 0 8px 8px 0;
        }
        .input-group {
            margin-bottom: 15px;
        }
        .info-text {
            color: #555;
            font-size: 0.95rem;
            margin-bottom: 10px;
            text-align: left;
        }
        .payment-details {
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid var(--border-color);
        }
        .payment-details p {
            margin-bottom: 8px;
            font-size: 1.05rem;
            text-align: left;
        }
        .payment-details p strong {
            color: var(--primary-color);
        }
        .payment-info-box {
            background-color: #e9f2ff;
            border: 1px solid #cce5ff;
            border-radius: 8px;
            padding: 15px;
            margin-top: 20px;
            text-align: left;
            color: #004085;
            font-weight: 500;
        }
        .payment-info-box strong {
            color: #002752;
        }
        .btn-action {
            padding: 12px 25px;
            font-size: 1rem;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .btn-success {
            background-color: var(--success-color);
            border-color: var(--success-color);
            color: var(--white);
        }
        .btn-success:hover {
            background-color: #218838;
            border-color: #1e7e34;
            color: var(--white);
            transform: translateY(-2px);
        }
        .btn-secondary-custom {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
            color: var(--white);
        }
        .btn-secondary-custom:hover {
            background-color: #5a6268;
            border-color: #545b62;
            color: var(--white);
            transform: translateY(-2px);
        }
        .btn-toolbar {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 25px;
        }
        @media print {
            body * {
                visibility: hidden;
            }
            .payment-card, .payment-card * {
                visibility: visible;
            }
            .payment-card {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                box-shadow: none;
                border: none;
                padding: 0;
                margin: 0;
            }
            .navbar, .btn-toolbar, .info-text {
                display: none;
            }
        }
        @media (max-width: 768px) {
            .payment-card {
                padding: 20px;
                margin: 20px auto;
            }
            .form-control, .btn-action {
                font-size: 0.9rem;
                padding: 8px 12px;
            }
            h2, h3 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body class="body1">

    <nav class="navbar navbar-expand-lg">
        <div class="container-fluid">
            <a class="navbar-brand" href="../panimport/buscar_facturas_pendientes.php">
                <img src='../panimport/imagen/imgSevenCorp1.png' alt="SevenCorp Logo">
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                    aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="panel.php"><i class="fas fa-home me-1"></i> Menú Principal</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="buscar_facturas_vendedores_al_cobro.php?id_cliente=<?php echo htmlspecialchars($_SESSION['id_cliente'] ?? ''); ?>">
                            <i class="fas fa-arrow-alt-circle-left me-1"></i> Volver
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" onclick="printe()"><i class="fas fa-print me-1"></i> Imprimir</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h2>Detalle y Abono de Factura</h2>

        <div class="payment-card">
            <h3>Factura #<?php echo htmlspecialchars($nro_factura_get); ?></h3>
            <p class="info-text">Complete los detalles del pago para registrar el abono.</p>

            <form name="f1" method="post">
                <input type="hidden" name="id_factura" value="<?php echo htmlspecialchars($id_factura); ?>">
                <input type="hidden" name="nro_factura" value="<?php echo htmlspecialchars($nro_factura_get); ?>">
                <input type="hidden" name="nombres" value="<?php echo htmlspecialchars($_SESSION['nombres'] ?? $nombres_cliente_get); ?>">
                <input type="hidden" name="total_original_invoice" value="<?php echo htmlspecialchars($total_get); ?>">
                <input type="hidden" name="abono_factura_anterior" value="<?php echo htmlspecialchars($abono_factura_get); ?>">
                <input type="hidden" name="dias_pago" value="<?php echo htmlspecialchars($dias_pago_session); ?>">
                <input type="hidden" id="abono_factura_nuevo" name="abono_factura_nuevo" value="">

                <div class="mb-3">
                    <label for="nombres_cliente" class="form-label">Cliente:</label>
                    <input type="text" class="form-control" id="nombres_cliente" value="<?php echo htmlspecialchars($_SESSION['nombres'] ?? $nombres_cliente_get); ?>" readonly>
                </div>

                <div class="mb-3">
                    <label for="total_desc_display" class="form-label">Monto de la Factura:</label>
                    <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input type="text" class="form-control" id="total_desc_display" value="<?php echo number_format($total_get, 2, '.', ''); ?>" readonly>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="abono_factura_display" class="form-label">Abono Anterior:</label>
                    <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input type="text" class="form-control" id="abono_factura_display" value="<?php echo number_format($abono_factura_get, 2, '.', ''); ?>" readonly>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="monto_pendiente" class="form-label">Monto Pendiente:</label>
                    <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input type="text" class="form-control" id="monto_pendiente" value="<?php echo number_format($monto_pendiente_display, 2, '.', ''); ?>" readonly>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="monto_abono_actual" class="form-label">Monto de Abono Actual (USD):</label>
                    <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input type="number" step="0.01" class="form-control" id="monto_abono_actual" name="monto_abono_actual" value="<?php echo number_format($amount_to_pay_initial, 2, '.', ''); ?>" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="dolarOficial" class="form-label">Cotización BCV (solo referencia):</label>
                    <div class="input-group">
                        <span class="input-group-text">Bs/$</span>
                        <input type="number" step="0.01" class="form-control" id="dolarOficial" name="dolarOficial" value="<?php echo number_format($dolarOficial_get, 2, '.', ''); ?>" required>
                    </div>
                </div>

           <div class="mb-3">
                    <label for="campo_dias_pago" class="form-label">Dias en los que esta Pagando la Nota:</label>
                    <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input type="text" class="form-control" id="campo_dias_pago" value="<?php echo $dias_pago_session; ?>" readonly>
                    </div>
                </div>


                <div class="mb-3">
                    <label for="dolarBinance" class="form-label">Cotización Binance - compra por Banesco (Bs/$):</label>
                    <div class="input-group">
                        <span class="input-group-text">Bs/$</span>
                        <input type="number" step="0.01" class="form-control" id="dolarBinance" name="dolarBinance" value="<?php echo number_format($dolarBinance_get, 2, '.', ''); ?>" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="total_bolivares" class="form-label text-success">Monto Total del Pago (Bs):</label>
                    <div class="input-group">
                        <span class="input-group-text">Bs</span>
                        <input type="text" class="form-control" id="total_bolivares" name="total_bolivares" value="<?php echo number_format($total_bolivares_display, 2, '.', ''); ?>" readonly>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="total_a_recibir_bs" class="form-label text-success">Total a Recibir (Bs):</label>
                    <div class="input-group">
                        <span class="input-group-text">Bs</span>
                        <input type="text" class="form-control" id="total_a_recibir_bs" value="<?php echo number_format($total_bolivares_display, 2, '.', ''); ?>" readonly>
                    </div>
                </div>

                <div class="payment-info-box">
                    <p><strong>Dólar BCV (referencia): <span id="display_dolar_oficial"><?php echo number_format($dolarOficial_get, 2, '.', ''); ?></span></strong></p>
                    <p><strong>Dólar Binance (compra/Banesco): <span id="display_dolar_binance"><?php echo number_format($dolarBinance_get, 2, '.', ''); ?></span></strong></p>
                    <p><strong>Monto Total del Pago (Bs): <span id="display_monto_total"><?php echo number_format($total_bolivares_display, 2, '.', ''); ?></span></strong></p>
                    <p><strong>Dólares Recuperados: <span id="display_dolares_recuperados"><?php echo number_format($dolares_recuperados_display, 2, '.', ''); ?></span></strong></p>
                </div>

                <div class="payment-info-box">
                    <p><strong>Información de Pago Móvil:</strong></p>
                    <p><strong>Teléfono:</strong> 0414-253-1553</p>
                    <p><strong>Cédula:</strong> 10.537.538</p>
                    <p><strong>Banco:</strong> Banesco</p>
                </div>

    <div class="payment-info-box">
                    <p><strong>Información de Pago Móvil:</strong></p>
                    <p><strong>Teléfono:</strong> 0414-242-3348</p>
                    <p><strong>Cédula:</strong> 12.959.286</p>
                    <p><strong>Banco:</strong> Banesco</p>
                </div>
                <div class="btn-toolbar">
                    <button type="submit" name="enviar" class="btn btn-success btn-action">
                        <i class="fas fa-save me-2"></i> Guardar Pago
                    </button>
                    <a href="buscar_facturas_vendedores_al_cobro.php?id_cliente=<?php echo htmlspecialchars($_SESSION['id_cliente'] ?? ''); ?>" class="btn btn-secondary-custom btn-action">
                        <i class="fas fa-undo me-2"></i> Regresar
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function printe() {
            window.print();
        }

        document.addEventListener('DOMContentLoaded', function() {
            const montoAbonoActualInput = document.getElementById('monto_abono_actual');
            const dolarOficialInput = document.getElementById('dolarOficial');
            const dolarBinanceInput = document.getElementById('dolarBinance');

            const totalFactura = parseFloat(document.getElementById('total_desc_display').value);
            const abonoAnterior = parseFloat(document.getElementById('abono_factura_display').value);
            const montoPendiente = parseFloat(document.getElementById('monto_pendiente').value);

            const campo_dias_pagoDisplay = document.getElementById('campo_dias_pago');
            const totalBolivaresDisplay = document.getElementById('total_bolivares');
            const totalARecibirBsDisplay = document.getElementById('total_a_recibir_bs');
            const displayDolarOficial = document.getElementById('display_dolar_oficial');
            const displayDolarBinance = document.getElementById('display_dolar_binance');
            const displayMontoTotal = document.getElementById('display_monto_total');
            const displayDolaresRecuperados = document.getElementById('display_dolares_recuperados');
            const abonoFacturaNuevoHidden = document.getElementById('abono_factura_nuevo');


            function updateCalculations() {
                let montoAbonoActual = parseFloat(montoAbonoActualInput.value);
                let dolarOficial = parseFloat(dolarOficialInput.value);
                let dolarBinance = parseFloat(dolarBinanceInput.value);

                if (isNaN(montoAbonoActual)) montoAbonoActual = 0;
                if (isNaN(dolarOficial)) dolarOficial = 0;
                if (isNaN(dolarBinance)) dolarBinance = 0;

                const montoPagoBolivares = montoAbonoActual * dolarBinance;
                const dolaresRecuperados = (dolarBinance > 0) ? montoPagoBolivares / dolarBinance : 0;

                totalBolivaresDisplay.value = montoPagoBolivares.toFixed(2);
                totalARecibirBsDisplay.value = montoPagoBolivares.toFixed(2);

                displayDolarOficial.textContent = dolarOficial.toFixed(2);
                displayDolarBinance.textContent = dolarBinance.toFixed(2);
                displayMontoTotal.textContent = montoPagoBolivares.toFixed(2);
                displayDolaresRecuperados.textContent = dolaresRecuperados.toFixed(2);

                const newAbonoTotal = abonoAnterior + montoAbonoActual;
                abonoFacturaNuevoHidden.value = newAbonoTotal.toFixed(2);
            }

            montoAbonoActualInput.addEventListener('input', updateCalculations);
            dolarOficialInput.addEventListener('input', updateCalculations);
            dolarBinanceInput.addEventListener('input', updateCalculations);

            updateCalculations();
        });
    </script>
</body>
</html>