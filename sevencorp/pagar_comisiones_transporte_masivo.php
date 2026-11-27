<?php
session_start();
require_once("coneccion/conexion.php"); // Conexión PDO por si se requiere
require_once("coneccion/connection.php"); // Conexión mysqli_local original
require_once(__DIR__ . '/includes/remote_retry.php');

// Si se cerró la sesión por otro lado
$definido = isset($_SESSION['usuario']);
if ($definido == false) {
    header("Location:error1.php");
    exit();
}

// Función de validación de internet de tus scripts originales
function verificar_Conexion_Internet(){
    $conectado = @fsockopen("www.one4cars.com", 80, $errnum, $errstr, 5);
    if ($conectado) {
        fclose($conectado);
        return true;
    } else {
        return false;
    }
}

// Recibir los datos enviados por POST desde el formulario
$id_transporte = $_POST['id_transporte'] ?? '';

if (isset($_POST['facturas_pagar']) && is_array($_POST['facturas_pagar'])) {
    $facturas = $_POST['facturas_pagar'];
    
    // --- INICIALIZACIÓN DE CONEXIONES EXTERNAS ---
    $mysqli_local = $mysqli; 
    $hay_internet = verificar_Conexion_Internet();
    
    if ($hay_internet) {
        require_once("coneccion/conexion_sevencorp.php");
        $mysqli_web_sev = $mysqli_web;
        
        require_once("coneccion/conexion_panimport.php");
        $mysqli_pan = $mysqli;
    } else {
        require_once("coneccion/conexion_venezon_local.php");
    }

    // --- BUCLE DE ACTUALIZACIÓN MASIVA ---
    foreach ($facturas as $nro_factura) {
        $nro_factura = intval($nro_factura);
        
        // 1. Actualizar en Local
        $sql_local = "UPDATE tab_facturas SET comision_transporte_pagada = 'SI' WHERE nro_factura = $nro_factura";
        $mysqli_local->query($sql_local);
        
        // 2. Actualizar en Sevencorp: si falla o no hay internet, queda encolado
        $sql_sev = "UPDATE tab_facturas SET comision_transporte_pagada = 'SI' WHERE nro_factura = $nro_factura";
        rr_ejecutar_remoto($sql_sev, array(), 'pago comision transporte masivo nro ' . $nro_factura);
        
        // 3. Actualizar en Panimport (si hay internet)
        if ($hay_internet && isset($mysqli_pan)) {
            $sql_pan = "UPDATE tab_facturas SET comision_transporte_pagada = 'SI' WHERE nro_factura = $nro_factura";
            $mysqli_pan->query($sql_pan);
        }
    }
    
    // Bandera de éxito para disparar la alerta en la interfaz visual
    $_SESSION['factura_guardada'] = "si";
}

// Redireccionar de regreso al listado de comisiones del transporte actual
$redirect_url = "comision_transporte.php";
if (!empty($id_transporte)) {
    $redirect_url .= "?id_transporte=" . urlencode($id_transporte);
}

echo "<script>location.href = '$redirect_url'</script>";
exit();
?>