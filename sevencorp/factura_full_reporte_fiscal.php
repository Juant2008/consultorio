<?php 
require("coneccion/conexion.php");
require("coneccion/connection.php");
session_start();

// 1. Recepción de datos vía GET
$id_factura = $_GET['id_factura'] ?? '';
$nro_f      = $_GET['nro_factura'] ?? '';
$cliente    = $_GET['nombres'] ?? '';
$rif_ci     = $_GET['cedula'] ?? '';
$dir        = $_GET['direccion'] ?? '';
$fecha_v    = $_GET['fecha_reg'] ?? '';

/**
 * Función corregida para obtener Dólar Paralelo (usando la ruta Bitcoin de la API)
 */
$tasa = obtenerDolaroficial();


// Función para obtener el valor del dólar Paralelo
function obtenerDolaroficial() {
    // URL de la API
    $url = "https://ve.dolarapi.com/v1/dolares/oficial";

    // Inicializar cURL
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    // Añadimos un timeout para evitar que el programa se quede "trancado"
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);

    // Ejecutar la petición y obtener la respuesta
    $response = curl_exec($ch);
    $curl_error = curl_error($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // 1. Verificar error de cURL, respuesta vacía o código HTTP no exitoso
    if ($response === false || $http_code >= 400 || !empty($curl_error)) {
        // En caso de fallo (API caída, timeout), retorna 0.0 como valor seguro.
        return 0.0;
    }

    // 2. Decodificar la respuesta JSON
    $data = json_decode($response, true);

    // 3. Verificar si la decodificación fue exitosa y si el campo 'promedio' existe
    if ($data === null || !is_array($data) || !isset($data['promedio'])) {
        return 0.0;
    }

    // Retornar el valor
    return (float) $data['promedio'];
}

// Verificación de Privacidad
$excluidos = ['IMPORTACIONES JJ 8.1 C.A.', 'CONSORCIO SURTEXPRESS C.A.', 'VENAMERICAN C.A.', 'JOSE GREGORIO PINEDA', 'FRANCO HERMANOS C.A.', 'TOTAL OIL IMPORT, C.A.'];
$mostrarReporte = !in_array($cliente, $excluidos);

$vector = array(1=>"ENERO", 2=>"FEBRERO", 3=>"MARZO", 4=>"ABRIL", 5=>"MAYO", 6=>"JUNIO", 7=>"JULIO", 8=>"AGOSTO", 9=>"SEPTIEMBRE", 10=>"OCTUBRE", 11=>"NOVIEMBRE", 12=>"DICIEMBRE");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Reporte Fiscal Bs - <?php echo $nro_f; ?></title>
    <style>
        body { font-family: 'Courier New', Courier, monospace; font-size: 13px; color: #000; }
        .invoice-box { width: 800px; margin: auto; border: 1px solid #000; padding: 20px; background: #fff; }
        .items-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .items-table th { border: 1px solid #000; background: #eee; padding: 8px; }
        .items-table td { border: 1px solid #000; padding: 8px; }
        .text-right { text-align: right; }
        .total-box { float: right; width: 300px; margin-top: 15px; border: 1px solid #000; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body><div class="no-print" style="text-align:center; margin-bottom:15px;">
    <strong>TASA ACTUAL: <?php echo number_format($tasa, 2, ',', '.'); ?> Bs.</strong> | 
    <button onclick="window.print();">IMPRIMIR</button>
</div>

<div class="invoice-box">
    <?php if (!$mostrarReporte): ?>
        <h2 style="text-align:center;">CLIENTE RESTRINGIDO - NO SE PERMITE VER MONTO EN Bs.</h2>
    <?php else: ?>
        <table width="100%">
            <tr>
                <td>
                    <h2 style="margin:0;">REPORTE FISCAL (Bs.)</h2>
                    <strong>CLIENTE:</strong> <?php echo $cliente; ?><br>
                    <strong>RIF/CI:</strong> <?php echo $rif_ci; ?>
                    <strong>Direccion:</strong> <?php echo $dir; ?>                    
                </td>
                <td class="text-right">
                    <strong>FACTURA:</strong> #<?php echo $nro_f; ?><br>
                    <strong>FECHA:</strong> <?php echo date("d/m/Y", strtotime($fecha_v)); ?>
                </td>
            </tr>
        </table>

        <table class="items-table">
            <thead>
                <tr>
                    <th width="10%">Producto.</th>
                    <th width="40%">DESCRIPCIÓN</th>
                        <th width="10%">CANT.</th>                    
                    <th width="25%">PRECIO Bs.</th>
                    <th width="25%">TOTAL Bs.</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $base_imponible_bs = 0;
                
                // SQL UNIFICADO: Une renglones con factura para obtener el PORCENTAJE
                $sql_reng = "SELECT r.*, p.descripcion, f.porcentaje 
                             FROM tab_facturas_reng r 
                             INNER JOIN tab_productos p ON r.id_producto = p.id_producto 
                             INNER JOIN tab_facturas f ON r.id_factura = f.nro_factura
                             WHERE r.id_factura = '$id_factura'";
                
                $res = $pdo_conn->query($sql_reng);

                while($r = $res->fetch()) {
                    $cant = (float)$r['cantidad'];
                    // Si el porcentaje es 0 o nulo, usamos 1 para no romper la división
                    $factor_porc = ($r['porcentaje'] > 0) ? (float)$r['porcentaje'] : 1;
                    
                    // PRECIO / PORCENTAJE * TASA
                    $producto = ($r['producto'] );
                    $precio_unit_bs = ($r['precio_unitario'] / $factor_porc) * $tasa;
                    $total_linea_bs = $cant * $precio_unit_bs;
                    
                    $base_imponible_bs += $total_linea_bs;
                ?>
                <tr>
                    <td align="center"><?php echo $producto; ?></td>
                    <td><?php echo $r['descripcion']; ?></td>
                    <td align="center"><?php echo $cant; ?></td>                    
                    <td class="text-right"><?php echo number_format($precio_unit_bs, 2, ',', '.'); ?></td>
                    <td class="text-right"><?php echo number_format($total_linea_bs, 2, ',', '.'); ?></td>
                </tr>
                <?php } ?>
            </tbody>
        </table>

        <?php 
            $iva_16 = $base_imponible_bs * 0.16;
            $gran_total_bs = $base_imponible_bs + $iva_16;
        ?>

        <div class="total-box">
            <table width="100%" cellpadding="5">
                <tr>
                    <td>BASE IMPONIBLE:</td>
                    <td class="text-right">Bs. <?php echo number_format($base_imponible_bs, 2, ',', '.'); ?></td>
                </tr>
                <tr>
                    <td>IVA (16%):</td>
                    <td class="text-right">Bs. <?php echo number_format($iva_16, 2, ',', '.'); ?></td>
                </tr>
                <tr style="font-weight:bold; background:#eee;">
                    <td>TOTAL GENERAL:</td>
                    <td class="text-right">Bs. <?php echo number_format($gran_total_bs, 2, ',', '.'); ?></td>
                </tr>
            </table>
        </div>


        <p style="font-size:15px;">Cuenta Corriente 01630206622063015413</p>
        <p style="font-size:15px;">RIF: J411550310</p>
        <p style="font-size:15px;">Beneficiario: Comercializadora Sevencorp 2018</p>
        <p style="font-size:15px;">Banco: Banco del Tesoro</p> 
       
        <p style="font-size:15px;">* Tasa de cambio basada en Dólar BCV: <?php echo number_format($tasa, 2, ',', '.'); ?></p>
    <?php endif; ?>
</div>

<?php 
// Tus consultas originales de actualización al final
$mysqli->query("UPDATE tab_facturas_reng AS C INNER JOIN tab_productos as v on c.id_producto=v.id_producto set c.volumen=v.volumen, c.volumen_total = v.volumen*c.cantidad WHERE c.id_factura = '$id_factura'");
$mysqli->query("UPDATE tab_facturas_reng AS C INNER JOIN tab_productos as v on c.id_producto=v.id_producto set c.peso=v.peso, c.peso_total = v.peso*c.cantidad WHERE c.id_factura = '$id_factura'");
?>
</body>
</html>