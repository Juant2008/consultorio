<?php
session_start();
define("NRO_REGISTROS",200);
require_once('coneccion/conexion.php');

// Si se cerro la sesión por otro lado
$definido=isset($_SESSION['usuario']);
date_default_timezone_set("America/caracas");
// No está definido la variable
if ($definido==false){

    header("Location:error1.php");

  exit();
         if(isset($_POST['test1'])){
    echo "checked value1"."<br>";
}  
}
$calculated_total=0;
function obtener_dolar_con_cache($type) {
    $type_real = ($type === 'binance') ? 'paralelo' : $type;
    $cache_key = 'dolar_' . $type_real;
    $cache_time_key = 'dolar_' . $type_real . '_time';
    $cache_duration = 900; 

    if (isset($_SESSION[$cache_key], $_SESSION[$cache_time_key]) && (time() - $_SESSION[$cache_time_key] < $cache_duration)) {
        return (float) $_SESSION[$cache_key];
    }

    $url = ($type_real === 'oficial') ? "https://api.dolarvzla.com/public/exchange-rate" : "https://ve.dolarapi.com/v1/dolares/paralelo";

    $context = stream_context_create(['http' => ['timeout' => 7]]);
    $response = @file_get_contents($url, false, $context);

    $get_fallback = function() use ($cache_key) {
        return (isset($_SESSION[$cache_key]) && is_numeric($_SESSION[$cache_key])) ? (float) $_SESSION[$cache_key] : 0.0;
    };

    if ($response === false) return $get_fallback();

    $data = json_decode($response, true);
    $valor = ($type_real === 'oficial') ? ($data['current']['usd'] ?? 0.0) : ($data['promedio'] ?? 0.0);

    if ($valor <= 0) return $get_fallback();

    $_SESSION[$cache_key] = (float) $valor;
    $_SESSION[$cache_time_key] = time();
    return (float) $valor;
}

// Comprobación de la "Factura Firmada" con caché en sesión y timeout corto.
// Evita hacer una petición HTTP por cada factura en cada carga de la página.
function factura_firmada_existe($nro_factura) {
    $key = 'firma_' . $nro_factura;
    if (isset($_SESSION['factura_firmada_cache'][$key])) {
        return $_SESSION['factura_firmada_cache'][$key]['existe'];
    }
    return false;
}

// Precarga la existencia de las facturas firmadas de forma paralela y con caché.
function precargar_facturas_firmadas($nro_facturas, $ttl = 3600) {
    if (empty($nro_facturas)) return;
    if (!isset($_SESSION['factura_firmada_cache']) || !is_array($_SESSION['factura_firmada_cache'])) {
        $_SESSION['factura_firmada_cache'] = array();
    }
    $pendientes = array();
    foreach ($nro_facturas as $nf) {
        $key = 'firma_' . $nf;
        if (!isset($_SESSION['factura_firmada_cache'][$key]) || (time() - $_SESSION['factura_firmada_cache'][$key]['ts'] >= $ttl)) {
            $pendientes[$key] = $nf;
        }
    }
    if (empty($pendientes)) return;

    // Sin cURL: comprobación en serie con timeout corto
    if (!function_exists('curl_multi_init')) {
        foreach ($pendientes as $key => $nf) {
            $ctx = stream_context_create(array('http' => array('timeout' => 3, 'ignore_errors' => true)));
            $fh = @get_headers("https://www.one4cars.com/uploads/notas/" . $nf . ".jpg", 0, $ctx);
            $_SESSION['factura_firmada_cache'][$key] = array('ts' => time(), 'existe' => ($fh && strpos($fh[0], '200') !== false));
        }
        return;
    }

    // Con cURL: comprobación en paralelo (una sola espera para todas las facturas)
    $mh = curl_multi_init();
    $handles = array();
    foreach ($pendientes as $key => $nf) {
        $ch = curl_init("https://www.one4cars.com/uploads/notas/" . $nf . ".jpg");
        curl_setopt($ch, CURLOPT_NOBODY, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 4);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_multi_add_handle($mh, $ch);
        $handles[$key] = $ch;
    }
    $running = null;
    do {
        curl_multi_exec($mh, $running);
        if ($running) curl_multi_select($mh, 1);
    } while ($running > 0);
    foreach ($handles as $key => $ch) {
        $_SESSION['factura_firmada_cache'][$key] = array('ts' => time(), 'existe' => (curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200));
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
    }
    curl_multi_close($mh);
}

// 3. Definición de los "Alias" (lo que pide panel.php)
function obtenerDolarOficial() { return obtener_dolar_con_cache('oficial'); }
function obtenerDolarParalelo() { return obtener_dolar_con_cache('paralelo'); }

// 4. ASIGNACIÓN DE VARIABLES (Esto quita los "Undefined variable")
$dolarOficial = obtenerDolarOficial();
$dolarParalelo = obtenerDolarParalelo();

// A partir de aquí, el resto de tu panel.php funcionará bien.
// Aviso de sincronización remota: se muestra UNA sola vez tras guardar/anular
// (lo setean pedido_factura_rapido_guardar.php y backorder_facturar.php).
if (!empty($_SESSION['factura_rapido_msg']) && is_array($_SESSION['factura_rapido_msg'])) {
    $msg_sr   = $_SESSION['factura_rapido_msg'];
    unset($_SESSION['factura_rapido_msg']);
    $rem_ok   = !empty($msg_sr['remoto_ok']);
    $txt_sync = '<b>Factura Nro. ' . (int)($msg_sr['nro'] ?? 0) . '</b> guardada en LOCAL. ';
    $txt_sync .= $rem_ok
        ? 'Replicada en la base REMOTA.'
        : 'Remota NO replicada: ' . htmlspecialchars((string)($msg_sr['remoto_err'] ?? 'desconocido'));
    $bg = $rem_ok ? '#d4edda' : '#fff3cd';
    $bd = $rem_ok ? '#28a745' : '#ffc107';
    echo '<div style="margin:8px 12px;padding:8px 12px;border:1px solid ' . $bd
        . ';border-radius:4px;background:' . $bg . ';font-size:13px;">'
        . $txt_sync . '</div>';
}
?>
<?php 

$pedidos_totales=0;
$fecha_anterior=0;
 $fecha_larga = date("Y-m-d h:i:s");
 $fecha = date("Y-m-d");

// Ejemplo de uso

$dolarOficial = obtenerDolarOficial();
echo " Oficial: Bs" . (is_numeric($dolarOficial) ? number_format($dolarOficial, 2) : $dolarOficial);
echo " ";


$dolarParalelo = obtenerDolarParalelo();
echo " Paralelo: $" . (is_numeric($dolarParalelo) ? number_format($dolarParalelo, 2) : $dolarParalelo);
echo " ";


if (isset($_GET['id_vendedor'])) {
$_SESSION['id_vendedor']=$_GET['id_vendedor'];
}



$diferencia= number_format((1-($dolarOficial/$dolarParalelo))*100,2); 
echo " ";

$porcentaje_sesion = $_SESSION['porcentaje'] ?? 0;
if ($porcentaje_sesion == 0.7) {?>
 <FONT FACE="helvetica" SIZE=3 COLOR="blue"  ><span class="parpadea text"> <?php    echo "Porcentaje 30%";
} elseif ($porcentaje_sesion == 0.65) {?>
 <FONT FACE="helvetica" SIZE=3 COLOR="blue"  ><span class="parpadea text"> <?php    echo "Porcentaje 35%";
} elseif ($porcentaje_sesion == 0.6) {?>
<FONT FACE="helvetica" SIZE=3 COLOR="blue"  ><span class="parpadea text"> <?php     echo "Porcentaje 40%";
} elseif ($porcentaje_sesion == 0.55) {?>
 <FONT FACE="helvetica" SIZE=3 COLOR="blue"  ><span class="parpadea text"> <?php    echo "Porcentaje 45%";
} elseif ($porcentaje_sesion == 0.5) {?>
<FONT FACE="helvetica" SIZE=3 COLOR="blue"  ><span class="parpadea text"> <?php     echo "Porcentaje 50%";
}elseif ($porcentaje_sesion == 0.45) {?>
<FONT FACE="helvetica" SIZE=3 COLOR="blue"  ><span class="parpadea text"> <?php     echo "Porcentaje 55%";
}elseif ($porcentaje_sesion == 0.40) {?>
<FONT FACE="helvetica" SIZE=3 COLOR="blue"  ><span class="parpadea text"> <?php     echo "Porcentaje 60%";
}elseif ($porcentaje_sesion == 0.35) {?>
<FONT FACE="helvetica" SIZE=3 COLOR="blue"  ><span class="parpadea text"> <?php     echo "Porcentaje 65%";
} else { ?>
  <FONT FACE="helvetica" SIZE=3 COLOR="blue"  ><span class="parpadea text">
 <?php    echo "Debe Indicar un Porcentaje";
}
echo " "; echo "Diferencia de:  "; echo $diferencia;echo " ";echo " %";?>
</span></FONT></span></FONT></span></FONT></span>
 <style>
        body {
            font-family: Arial, sans-serif;
            margin: 12px;
            background-color: #f4f4f4;
            color: #333;
        }

        .invoice-list-container {
            background-color: #fff;
            padding: 14px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            overflow-x: auto; /* For responsive tables */
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 2px;
        }

        th, td {
            padding: 1px 1px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: #f2f2f2;
            font-weight: bold;
            color: #555;
        }

        tr:hover {
            background-color: #f9f9f9;
        }

        .highlight-red {
            color: green;
            font-weight: bold;
        }

 
        .button-style:hover {
            opacity: 0.9;
        }

        .button-blue {
            background-color: #3498db;
        }

        .button-green {
            background-color: #2ecc71;
        }

        .button-yellow {
            background-color: #f39c12;
        }

        .button-red {
            background-color: #e74c3c;
        }

        .button-alt {
            background-color: #95a5a6; /* A neutral alternative */
        }

        .button-group {
            display: flex;
            flex-wrap: wrap;
            gap: 1px; /* Space between buttons */
            justify-content: flex-start;
        }

        .status-badge {
            display: inline-block;
            padding: 2px 3px;
            border-radius: 4px;
            font-size: 0.8em;
            font-weight: bold;
            color: black;
            text-transform: uppercase;
        }

        .status-paid {
            background-color: #2ecc71;
        }

        .status-pending {
            background-color: #f39c12;
        }

        .status-overdue {
            background-color: #e74c3c;
        }

        .product-section-title {
            font-weight: bold;
            margin-top: 1px;
            margin-bottom: 5px;
            color: #444;
        }

        .price-display {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 5px 0;
        }

        .price-label {
            font-weight: bold;
            flex-basis: 40%;
        }

        .price-value {
            flex-basis: 60%;
            text-align: right;
        }

        .info-box {
            background-color: #ecf0f1;
            padding: 1px;
            border-radius: 4px;
            margin-top: 1px;
            border: 1px solid #bdc3c7;
        }
        /* Styling for the table cell containing the product info */
td {
  /* This ensures the content doesn't stick to the edges of the cell */
  padding: 1px;
  vertical-align: top; /* Align content to the top of the cell */
}

/* Styling for the inner div to create the "card" effect */
.product-card-content {
  /* Basic card-like appearance */
  border: 1px solid #e0e0e0; /* Light gray border */
  border-radius: 8px; /* Slightly rounded corners */
  padding: 12px; /* Internal spacing */
  background-color: #ffffff; /* White background */
  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05); /* Subtle shadow for depth */
  transition: all 0.2s ease-in-out; /* Smooth transition for hover effects */
}

/* Hover effect for an interactive feel */
.product-card-content:hover {
  border-color: #007bff; /* Highlight border on hover (e.g., a common e-commerce blue) */
  box-shadow: 0 6px 12px rgba(0, 0, 0, 0.1); /* Slightly larger shadow on hover */
  transform: translateY(-2px); /* Slight lift effect */
}

/* Enhancing the highlight-red class */
.highlight-red {
  color: #dc3545; /* A standard, noticeable red for important info */
  font-weight: bold; /* Make it stand out */
}

/* General text styling within the card */
.product-card-content br {
  margin-bottom: 4px; /* Add a little space between lines */
}

.product-card-content span {
  display: block; /* Make spans take full width for better spacing */
  line-height: 1.35; /* Improve readability */
}
    </style>

  <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f0f2f5;
            margin: 12px;
        }

        /* Container for all product cards - NOW HORIZONTAL */
        .product-container-horizontal {
            display: flex; /* Use Flexbox for horizontal layout */
            overflow-x: auto; /* Enable horizontal scrolling if content overflows */
            gap: 16px; /* Space between cards */
            padding-bottom: 8px; /* Add some padding for scrollbar visibility */
            -webkit-overflow-scrolling: touch; /* Smooth scrolling on iOS */
            scrollbar-width: thin; /* Firefox */
            scrollbar-color: #ccc #f0f2f5; /* Firefox */
        }

        /* Optional: Style for the scrollbar */
        .product-container-horizontal::-webkit-scrollbar {
            height: 8px; /* Height of the horizontal scrollbar */
        }

        .product-container-horizontal::-webkit-scrollbar-thumb {
            background-color: #ccc; /* Color of the scrollbar thumb */
            border-radius: 10px;
        }

        .product-container-horizontal::-webkit-scrollbar-track {
            background-color: #f0f2f5; /* Color of the scrollbar track */
        }

        .product-card {
            flex: 0 0 320px; /* Do not grow, do not shrink, fixed width */
            border: 1px solid #e0e0e0;
            padding: 16px;
            border-radius: 8px;
            background-color: #fff;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            height: auto; /* Adjust height based on content */
            min-height: 360px; /* Minimum height for cards to look consistent */
        }

        .product-header {
            margin-bottom: 12px;
            border-bottom: 1px solid #eee;
            padding-bottom: 8px;
        }

        .product-title {
            font-size: 0.9em;
            font-weight: bold;
            color: #333;
            margin-bottom: 4px;
        }

        .product-subtitle {
            font-size: 1em;
            color: #777;
            margin-bottom: 8px;
        }

        .product-details-list {
            font-size: 0.9em;
            color: #555;
            margin-bottom: 12px;
        }

        .product-details-list b {
            color: #333;
        }

        .highlight-red {
            color: #e74c3c !important;
            font-weight: bold;
        }

        .highlight-blue {
            color: #3498db !important;
            font-weight: bold;
        }

        .highlight-green {
            color: #2ecc71 !important;
            font-weight: bold;
        }

        .product-section-title {
            font-size: 0.9em;
            font-weight: bold;
            color: #555;
            margin-top: 12px;
            margin-bottom: 8px;
            border-top: 1px dashed #eee;
            padding-top: 8px;
        }

        .price-display {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
            padding: 4px 0;
            border-bottom: 1px dotted #eee;
        }

        .price-label {
            font-size: 0.9em;
            color: #666;
            flex-shrink: 0; /* Prevent label from shrinking */
        }

        .price-value {
            font-size: 0.9em;
            font-weight: bold;
            color: #2c3e50;
        }

        .button-group {
            display: flex;
            flex-wrap: wrap;
            gap: 1px;
            margin-top: 1px;
        }

        .button-style {
            background-color: #007bff;
            color: black;
                    display: inline-block;
            border: none;
            padding: 7px 13px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.65em;
            transition: background-color 0.2s ease;
            black-space: nowrap; /* Prevent text from wrapping inside button */
            flex-grow: 1; /* Allow buttons to grow and fill space */
            text-align: center;
            text-decoration: none; /* Remove underline from links styled as buttons */
        }
 

        .button-style:hover {
            background-color: #0056b3;
        }

        .button-style-alt {
            background-color: #ffc107;
            color: black;
        }

        .button-style-alt:hover {
            background-color: black;
        }

        .button-style-danger {
            background-color: #dc3545;
        }

        .button-style-danger:hover {
            background-color: #c82333;
        }

        /* Specific button colors for status/money */
        .button-green { background-color: #28a745; color: black; }
        .button-green:hover { background-color: #218838; }
        .button-blue { background-color: #17a2b8; color: black; }
        .button-blue:hover { background-color: #138496; }
        .button-red { background-color: #dc3545; color: black; }
        .button-red:hover { background-color: #c82333; }
        .button-yellow { background-color: #ffc107; color: #333; }
        .button-yellow:hover { background-color: #e0a800; }
        .button-black { background-color: #343a40; color: black; }
        .button-black:hover { background-color: #23272b; }


        .status-badge {
            display: inline-block;
            padding: 4px 9px;
            border-radius: 5px;
            font-weight: bold;
            font-size: 0.85em;
            margin-top: 8px;
            text-align: center;
        }

        .status-paid {
            background-color: #d4edda;
            color: #155724;
        }

        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-overdue {
            background-color: #f8d7da;
            color: #721c24;
        }

        .info-box {
            background-color: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 5px;
            padding: 8px;
            margin-top: 8px;
            font-size: 0.85em;
            color: #333;
        }

        .text-center {
            text-align: center;
        }

        /* No specific media queries needed for horizontal, as overflow-x handles it.
           You might adjust .product-card width for very small screens if desired. */
        @media (max-width: 600px) {
            .product-card {
                flex: 0 0 90%; /* On very small screens, take up most of the width */
            }
        }
    </style>
<style type="text/css">
    .tableFixHead    { overflow-y: auto; height: 340px; }
  .tableFixHead th { position: sticky; top: 0; }
  .TableFixeada  { border-collapse: collapse; width: 100%; }
th     { background:#eee; }


  .pagina {
   padding:7px 14px;
   border:1px solid #ccc;
   color:#333;
   font-weight:bold;
  }
  .usuario3 {

  color:black;
  font-size:16px;
  
  }
  .monto{

  text-align:right;   

  }
  .monto2{

  text-align:center;    

  }
  .th_color{

    background: green;
  width: 500%;    

  }
  .navbar{

    background: yellow;

  }
  .body1{

    background:silver;

  }
  .menu2{

    font-size:24px;
    color:black;

  }
        .img{
  margin:8px auto;
  border-radius:50px;
  border: 10px solid #999;
  padding:4px 5px 5px;  width:100px;
  height: 50px;
  overflow: hidden;



  
  }
         .btn-6{

  
  width: 500%;
  padding: 1px;
  border: none;
  margin-bottom: 1px;
  box-sizing: border-box;
  font-size:0.9rem;
  text-align: center;
  text-decoration: none;
  background: lightgoldenrodyellow;
  color: ;
        padding: 1px;
      font-weight: 600;

      color:  black;
      background-color:lightyellow;
      border-radius: 10px;
      border: 2px solid #0016b0;
  } 
  .encab{

    font-size:18px;

  }

 @media screen and (max-width:600px ) {

 .menu2{

    font-size:10px;
    color:black;

  } 

 }

</style>
 <style>
        body {
            background-color: #f8f9fa; /* Gris claro de fondo */
            text-align: center; /* Centrar contenido general */
        }

        .navbar {
            background-color: #007bff; /* Azul para la barra de navegación */
        }

        .navbar-brand,
        .navbar-nav .nav-link {
            color: black !important; /* Texto blanco en la barra de navegación */
        }

        .container {
            margin-top: 3px; /* Espacio superior para el contenido */
        }

        h3 {
            color: #343a40; /* Color de encabezado más oscuro */
        }
.row {
    display: flex; /* Asegúrate de que sea flexbox para controlar la alineación */
    justify-content: flex-end; /* Coloca los elementos al final (derecha) del contenedor */
}
        .btn-custom {
            background-color: #007bff; /* Azul para los botones */
            border-color: #007bff;
            color: black;
            padding: 3px 4px;
        width:180px;            
            margin: 1px;
            border-radius: 4px;
            transition: background-color 0.3s ease; /* Transición suave al pasar el mouse */
            text-decoration: none !important; /* Evitar subrayado en enlaces botón */
            display: inline-block; /* Para aplicar padding y margin correctamente */
        }

        .btn-custom:hover {
            background-color: #0069d9; /* Azul más oscuro al pasar el mouse */
            border-color: #0062cc;
                  width:180px;       
            color: black;
        }

        .panel-footer {
            background-color: #f8f9fa; /* Gris claro para el pie de página */
            padding: 3px;
            text-align: center;
        }

        .img-logo {
            max-width: 200px;
            height: auto;
        }

        /* Estilos para los botones de la barra de navegación */
        .navbar .btn {
            margin-left: 27px; /* Espacio entre botones */
            margin-top: auto; /* Centrar verticalmente */
            margin-bottom: auto; /* Centrar verticalmente */
        }

        /* Estilos para los botones de menú principal */
        .menu-buttons a {
            background:#1AAB8A;
            color:#fff;
            border:none;
            position:relative;
            width:150px;
            height:34px;
            font-size:0.9em;
            padding:0 1em;
            cursor:pointer;
            transition:800ms ease all;
            outline:none;
            text-decoration: none !important;
            display: inline-block;
            margin: 1px;
            border-radius: 4px;

        }
        .menu-buttons a:hover{
            background:#fff;
            color:#1AAB8A;
        }
        .menu-buttons a:before, .menu-buttons a:after{
            content:'';
            position:absolute;
            top:0;
            right:0;
            height:2px;
            width:0;
            background: #1AAB8A;
            transition:400ms ease all;
        }
                     .img{
  margin:1px auto;
  border-radius:50px;
  border: 1px solid #999;
  padding:2px 5px 5px;  width:200px;
  height: 5px;
  overflow: hidden;
  
  }
        .dropdown {
    position: relative;
    display: inline-block;
}

.dropdown-content {
    display: none;
    position: absolute;
    background-color: #f9f9f9;
    min-width: 100px;
    box-shadow: 0px 8px 8px 0px rgba(0,0,0,0.2);
    z-index: 1;
}

.dropdown-content a {
    color: black;
    padding: 1px 1px;
    text-decoration: none;
    display: block;
}

.dropdown-content a {
    color: black;
    padding: 1px 1px;
    text-decoration: none;
    display: block;
}

.dropdown-content a:hover {background-color: #ddd;}

.dropdown:hover .dropdown-content {display: block;}

.dropdown:hover .dropbtn {background-color: #1AAB8A;} /* Optional: change button color on hover */
.dropbtn {
    background:#1AAB8A;
    color:#fff;
    border:none;
    position:relative;
    height:34px;
    font-size:0.9em;
    padding:0 1em;
    cursor:pointer;
    transition:800ms ease all;
    outline:none;
}
.dropbtn:hover{
    background:#fff;
    color:#1AAB8A;
}
.dropbtn:before, .dropbtn:after{
    content:'';
    position:absolute;
    top:0;
    right:0;
    height:1px;
    width:0;
    background: #1AAB8A;
    transition:400ms ease all;
}
.dropbtn:after{
    right:inherit;
    top:inherit;
    left:0;
    bottom:0;
}
.dropbtn:hover:before, .dropbtn:hover:after{
    width:100%;
    transition:800ms ease all;
}
        .menu-buttons a:after{
            right:inherit;
            top:inherit;
            left:0;
            bottom:0;
        }
        .menu-buttons a:hover:before, .menu-buttons a:hover:after{
            width:100%;
            transition:800ms ease all;
        }

        .add {
            border-radius: 8px;
            border: 1px solid #a6abad;
            background-color:darkgray;
            display: inline-block;
            margin: 1px;
        }
        .add img {
            max-width: 50%;
            height: 15px;
            display: block; /* Para evitar espacio extra debajo de la imagen */
        }
    </style>

<style>


    .ecommerce-dropdown {
        position: relative;
    }

    .ecommerce-dropbtn {
        background-color: #007bff; /* Primary blue color */
        color: #fff;
        padding: 7px 11px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        font-size: 0.9em;
               min-width: 80px;
        transition: background-color 0.3s ease;
    }

    .ecommerce-dropbtn:hover {
        background-color: #0056b3; /* Darker shade of blue */
    }

    .ecommerce-dropdown-content {
        display: none;
        position: absolute;
        background-color: #fff;
        min-width: 180px;
        box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.2);
        z-index: 1;
        border: 1px solid #ccc;
        border-radius: 5px;
        padding: 4px 0;
        font-size: 1.3em;
    }

    .ecommerce-dropdown-content a {
        color: #333;
        padding: 7px 14px;
        text-decoration: none;
        display: block;
        transition: background-color 0.3s ease;
    }

    .ecommerce-dropdown-content a:hover {
        background-color: #f1f1f1;
    }

    .ecommerce-dropdown:hover .ecommerce-dropdown-content {
        display: block;
             font-size: 0.9em;
    }

    .ecommerce-logout {
        margin-left: 13px; /* Add some space between the last dropdown and logout */
    }

    .ecommerce-logout a {
        display: inline-block;
        background-color: #dc3545; /* Danger red color */
        color: white;
        padding: 7px 11px;
        text-decoration: none;
        border-radius: 5px;
        font-size: 0.95em;
        transition: background-color 0.3s ease;
    }

    .ecommerce-logout a:hover {
        background-color: #c82333; /* Darker shade of red */
    }

    .parpadea {
        animation: blink 1s infinite;
    }

    @keyframes blink {
        50% { opacity: 0; }
    }

    .text {
        font-weight: bold;
        color: green; /* Puedes ajustar el color */
    }
</style>

  <style>
    .ecommerce-menu {
        display: flex;
        gap: 13px;
        margin: 12px auto 0; /* Center horizontally */
        padding: 8px 13px;
        background-color: #f8f9fa;
        border-bottom: 1px solid #ddd;
        width: fit-content; /* Adjust width to content */
        border-radius: 5px; /* Optional: Add rounded corners to the menu bar */
    }

    .ecommerce-dropdown {
        position: relative;
    }

    .ecommerce-dropbtn {
        background-color: #007bff; /* Primary blue color */
        color: #fff;
        padding: 1px 1px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        font-size: 0.9em;
        transition: background-color 0.3s ease;
    }

    .ecommerce-dropbtn:hover {
        background-color: #0056b3; /* Darker shade of blue */
    }

    .ecommerce-dropdown-content {
        display: none;
        position: absolute;
        background-color: #fff;
        min-width: 180px;
        box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.2);
        z-index: 1;
        border: 1px solid #ccc;
        border-radius: 5px;
        padding: 4px 0;
        font-size: 0.9em;
    }

    .ecommerce-dropdown-content a {
        color: #333;
        padding: 7px 14px;
        text-decoration: none;
        display: block;
        transition: background-color 0.3s ease;
    }

    .ecommerce-dropdown-content a:hover {
        background-color: #f1f1f1;
    }

    .ecommerce-dropdown:hover .ecommerce-dropdown-content {
        display: block;
    }

    .ecommerce-logout {
        margin-left: 13px; /* Add some space between the last dropdown and logout */
    }

    .ecommerce-logout a {
        display: inline-block;
        background-color: #dc3545; /* Danger red color */
        color: white;
        padding: 7px 11px;
        text-decoration: none;
        border-radius: 5px;
        font-size: 0.9em;
        transition: background-color 0.3s ease;
    }

    .ecommerce-logout a:hover {
        background-color: #c82333; /* Darker shade of red */
    }

    .parpadea {
        animation: blink 1s infinite;
    }

    @keyframes blink {
        50% { opacity: 0; }
    }

    .text {
        font-weight: bold;
        color: green; /* Puedes ajustar el color */
    }
</style>
    <style>
               body {
            font-family: Arial, sans-serif;
            margin: 12px;
            background-color: #f4f4f4;
            color: #333;
        }

        .invoice-list-container {
            background-color: #fff;
            padding: 14px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            overflow-x: auto; /* For responsive tables */
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 2px;
        }

        th, td {
            padding: 1px 1px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: #f2f2f2;
            font-weight: bold;
            color: #555;
        }

        tr:hover {
            background-color: #f9f9f9;
        }

        .highlight-red {
            color: green;
            font-weight: bold;
        }

 
        .button-style:hover {
            opacity: 0.9;
        }

        .button-blue {
            background-color: #3498db;
        }

        .button-green {
            background-color: #2ecc71;
        }

        .button-yellow {
            background-color: #f39c12;
        }

        .button-red {
            background-color: #e74c3c;
        }

        .button-alt {
            background-color: #95a5a6; /* A neutral alternative */
        }

        .button-group {
            display: flex;
            flex-wrap: wrap;
            gap: 1px; /* Space between buttons */
            justify-content: flex-start;
        }

        .status-badge {
            display: inline-block;
            padding: 2px 3px;
            border-radius: 4px;
            font-size: 0.9em;
            color: black;
            text-transform: uppercase;
        }

        .status-paid {
            background-color: #2ecc71;
        }
        .ancho-fijo {
    width: 100%;
    max-width: 100%;
    box-sizing: border-box;
}

        .status-pending {
            background-color: #f39c12;
        }

        .status-overdue {
            background-color: #e74c3c;
        }

        .product-section-title {
            font-weight: bold;
            margin-top: 1px;
            margin-bottom: 5px;
            color: #444;
        }

        .price-display {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 4px 0;
        }

        .price-label {
            font-weight: bold;
            flex-basis: 40%;
        }

        .price-value {
            flex-basis: 60%;
            text-align: right;
        }

        .info-box {
            background-color: #ecf0f1;
            padding: 1px;
            border-radius: 4px;
            margin-top: 1px;
            border: 1px solid #bdc3c7;
        }
        /* Styling for the table cell containing the product info */
td {
  /* This ensures the content doesn't stick to the edges of the cell */
  padding: 1px;
  vertical-align: top; /* Align content to the top of the cell */
}
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa; /* Light gray background */
            color: #333;
        }

        /* --- Navbar Styling --- */
        .navbar {
            background-color: #ffffff; /* White background for navbar */
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1); /* Subtle shadow */
            padding: 8px 0;
        }

        .navbar-brand .img-logo {
            height: 40px; /* Adjust logo size */
            margin-right: 13px;
        }

        .navbar-nav .nav-link {
            color: #555; /* Darker text for links */
            font-weight: 500;
            margin: 0 9px;
            transition: color 0.3s ease;
        }

        .navbar-nav .nav-link:hover {
            color: #007bff; /* Primary blue on hover */
        }

        /* --- Main Menu Buttons (Dropdowns) --- */
        .menu-buttons {
            display: flex;
            flex-wrap: wrap; /* Allows buttons to wrap on smaller screens */
            justify-content: center; /* Center the button groups */
            gap: 13px; /* Space between dropdown buttons */
            padding: 18px 13px;
            background-color: #e9ecef; /* Slightly darker background for the menu strip */
            border-bottom: 1px solid #dee2e6;
            box-shadow: inset 0 -1px 3px rgba(0, 0, 0, 0.05);
        }
.product-card-content:hover {
  border-color: #007bff; /* Highlight border on hover (e.g., a common e-commerce blue) */
  box-shadow: 0 6px 12px rgba(0, 0, 0, 0.1); /* Slightly larger shadow on hover */
  transform: translateY(-2px); /* Slight lift effect */
}

/* Enhancing the highlight-red class */
.highlight-red {
  color: #dc3545; /* A standard, noticeable red for important info */
  font-weight: bold; /* Make it stand out */
}

/* General text styling within the card */
.product-card-content br {
  margin-bottom: 4px; /* Add a little space between lines */
}

.product-card-content span {
  display: block; /* Make spans take full width for better spacing */
  line-height: 1.35; /* Improve readability */
}
    .product-card-content {
  /* Basic card-like appearance */
  border: 1px solid #e0e0e0; /* Light gray border */
  border-radius: 8px; /* Slightly rounded corners */
  padding: 12px; /* Internal spacing */
  background-color: #ffffff; /* White background */
  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05); /* Subtle shadow for depth */
  transition: all 0.2s ease-in-out; /* Smooth transition for hover effects */
}

        .dropbtn {
            background-color: #007bff; /* Primary blue for main buttons */
            color: white;
            padding: 10px 18px;
            font-size: 16px;
            font-weight: bold;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            min-width: 120px; /* Ensure consistent button width */
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
            transition: background-color 0.3s ease, transform 0.2s ease;
        }

        .dropbtn:hover, .dropbtn:focus {
            background-color: #0056b3; /* Darker blue on hover */
            transform: translateY(-2px); /* Slight lift effect */
        }


  

        /* Flashing text for "Buscar" and "Agregar" in Compras */
        .parpadea.text {
            animation: blinker 1s linear infinite;
        }

        @keyframes blinker {
            50% {
                opacity: 0;
            }
        }
        /* For the "Salir" button, make it stand out */
                    .dropdown {
         
    </style>
    <script>
        function printe() {
            const menu = document.getElementById("menu");
            const volver = document.getElementById("volver");
            const imprimir = document.getElementById("Imprimir");
            const botonesMenu = document.getElementById("botones-menu");

            if (menu) menu.style.display = 'none';
            if (volver) volver.style.display = 'none';
            if (imprimir) imprimir.style.display = 'none';
            if (botonesMenu) botonesMenu.style.display = 'block';

            window.print();

            if (menu) menu.style.display = 'inline';
            if (volver) volver.style.display = 'inline';
            if (imprimir) imprimir.style.display = 'inline';
            if (botonesMenu) botonesMenu.style.display = 'block';
        }
    </script>
    <?php   
$row['porcentaje'] = $_SESSION['porcentaje'] ?? 0;

$id_cliente = $_GET['id_cliente'] ?? $_SESSION['id_cliente'] ?? 0;
$vendedor   = $_GET['vendedor'] ?? $_SESSION['vendedor'] ?? '';
$tipo       = $_GET['tipo'] ?? $_SESSION['tipo'] ?? '';
$cedula     = $_GET['cedula'] ?? $_SESSION['cedula'] ?? '';
$celular    = $_GET['celular'] ?? $_SESSION['celular'] ?? '';
$direccion  = $_SESSION['direccion'] ?? '';
$nombre     = $_SESSION['nombre'] ?? '';

if(isset($_GET['id_cliente'])){
    $id_cliente                    =$_GET['id_cliente'];
  $_SESSION['id_cliente']        =$_GET['id_cliente'];  
    $_SESSION['vendedor']        =$_GET['vendedor'] ?? '';  
  $tipo=$_GET['tipo'] ?? '';
  
  $volumen=0;
  $peso=0;
  $pedidos_totales=0;
  $fecha_anterior=0;
  $fecha_larga = date("Y-m-d h:i:s");
  $fecha = date("Y-m-d");

    
  $sql2='SELECT * FROM tab_clientes WHERE (id_cliente = "'.$id_cliente.'")';
    
      $query2 = $pdo_conn -> prepare($sql2); 
        $query2 -> execute(); 
  $results = $query2 -> fetchAll(PDO::FETCH_OBJ); 

  if($query2 -> rowCount() > 0) { 

    
  
    foreach($results as $result) { 
      $_SESSION['vendedor']       = $result -> vendedor;
      $_SESSION['celular']       = $result -> celular;
      $_SESSION['cedula']        = $result -> cedula;
      $_SESSION['nombres']             = $result -> nombres;
      $_SESSION['direccion']         = $result -> direccion;
      $_SESSION['nombre']         = $result -> vendedor;      
  $celular               =$_SESSION['celular'];
  $cedula                =$_SESSION['cedula'];
  $id_cliente                    =$_SESSION['id_cliente'];
  $vendedor                       =$_SESSION['vendedor'];
  $direccion                      =$_SESSION['direccion'];  
  $nombre                      =$_SESSION['nombre']; 


      } // foreach($results as $result)

    } // if($query2 -> rowCount() > 0) { 
    


  }ELSE{
  $nombre                      =$_SESSION['nombre'] ?? ''; 
    $celular               =$_SESSION['celular'] ?? '';
    $cedula                =$_SESSION['cedula'] ?? '';
    $id_cliente                    =$_SESSION['id_cliente'] ?? 0;
    $vendedor                       =$_SESSION['vendedor'] ?? '';
    $direccion                      =$_SESSION['direccion'] ?? '';      
}
function obtenerDolarBinance() { return obtener_dolar_con_cache('binance'); }

$dolarParalelo = obtenerDolarParalelo();
$dolarBinance = obtenerDolarBinance();
$_SESSION['dolarOficial']=$dolarOficial;
$_SESSION['dolarBinance']=$dolarBinance;
if ($dolarParalelo<>0) {
$diferencia= number_format((1-($dolarOficial/$dolarParalelo))*100,2); 

$_SESSION['dolarOficial']=$dolarOficial;
}
?>
<?php include('includes/header.php'); ?>
<style>
    /* ===== TAMAÑO JUSTO DE PAGINA Y TABLA ===== */
    body {
        zoom: 1 !important;
        transform: none !important;
        width: 100% !important;
        background-color: var(--bg) !important;
        color: var(--white) !important;
    }

    /* Franja de datos del cliente (fuera de la tarjeta, sobre fondo oscuro) */
    .bfp-cliente-info b { color: #e2e8f0 !important; }
    .bfp-cliente-info { color: #e2e8f0 !important; }

    /* Tarjeta blanca de contenido */
    .panel-body {
        background: #ffffff !important;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.3);
        padding: 10px !important;
        margin: 8px !important;
        width: calc(100% - 16px) !important;
        max-width: 100% !important;
        box-sizing: border-box !important;
        color: #1e293b !important;
    }
    .panel-body b, .panel-body strong { color: #1e293b !important; }

    /* Anula el color claro que el header aplica a span/td (linea 202 header.php).
       Mantiene rojo en .highlight-red y colores de .status-badge. */
    .panel-body td,
    .panel-body td span:not(.highlight-red):not(.status-badge),
    .panel-body td b,
    .panel-body td div {
        color: #1e293b !important;
    }
    .panel-body td .highlight-red { color: #dc3545 !important; }
    .panel-body td a:not(.button-style):not([class*="button"]) { color: #017E84 !important; font-weight: 700; }

    /* Letras negras en columnas de acciones (td 12..15), conservando colores de botones/badges */
    td:nth-child(n+12) { color: #000 !important; }
    td:nth-child(n+12) span:not(.status-badge):not([class*="button"]),
    td:nth-child(n+12) b,
    td:nth-child(n+12) div:not(.button-style) { color: #000 !important; }
    td:nth-child(n+12) a:not(.button-style):not([class*="button"]) { color: #000 !important; }

    h1 {
        color: #1e293b !important;
        font-size: 16px !important;
        font-weight: 700 !important;
        text-align: left !important;
        border-bottom: 2px solid #e2e8f0 !important;
        padding-bottom: 6px !important;
        margin: 6px 0 !important;
    }

    /* ===== TABLA: ANCHO JUSTO A LA PANTALLA ===== */
    table.container, table {
        width: 100% !important;
        max-width: 100% !important;
        table-layout: auto !important;
        border-collapse: collapse !important;
        background-color: #fff !important;
        margin: 0 !important;
    }
    th {
        background-color: #3C3C51 !important;
        color: #ffffff !important;
        font-weight: 700 !important;
        font-size: 9.5px !important;
        text-transform: uppercase !important;
        padding: 4px 3px !important;
        text-align: center !important;
        border: 1.5px solid #444 !important;
        vertical-align: middle !important;
        line-height: 1.15 !important;
    }
    td {
        padding: 3px 3px !important;
        font-size: 10px !important;
        font-weight: 700 !important;
        vertical-align: top !important;
        text-align: left !important;
        border: 1.5px solid #444 !important;
        color: #1e293b !important;
        background: #fff !important;
        line-height: 1.2 !important;
    }
    tr:hover td { background-color: #F5F0F4 !important; }

    /* Valores centrados en una sola linea: Abono Bolivares, Dias, Total, Abono, Pendiente,
       Pagar Bolivares, Pagada, Comision Pagada, Paga en Bolivares, Comision Venta (td 2..11) */
    td:nth-child(n+2):nth-child(-n+11) { text-align: center !important; white-space: nowrap; }
    td:nth-child(n+2):nth-child(-n+11) .button-style { display: inline-block; white-space: nowrap; }

    /* ===== COLORES ORIGINALES DE BOTONES (paleta original) ===== */
    .button-style {
        display: block !important;
        width: 100% !important;
        border: 1px solid transparent !important;
        border-radius: 3px !important;
        padding: 2px 4px !important;
        font-size: 9.5px !important;
        font-weight: 700 !important;
        text-align: center !important;
        text-decoration: none !important;
        color: #333 !important;
        margin: 1px 0 !important;
        line-height: 1.2 !important;
        cursor: pointer !important;
        background: #fff !important;
        box-sizing: border-box !important;
    }
    td:nth-child(n+2):nth-child(-n+11) .button-style {
        display: inline-block !important;
        width: auto !important;
        margin: 1px !important;
    }
    .button-style:hover { filter: brightness(0.95) !important; }
    .button-green { background-color: #28a745 !important; border-color: #28a745 !important; color: #fff !important; }
    .button-blue { background-color: #17a2b8 !important; border-color: #17a2b8 !important; color: #fff !important; }
    .button-red { background-color: #dc3545 !important; border-color: #dc3545 !important; color: #fff !important; }
    .button-yellow { background-color: #ffc107 !important; border-color: #ffc107 !important; color: #333 !important; }
    .button-black { background-color: #343a40 !important; border-color: #343a40 !important; color: #fff !important; }
    .button-style-alt { background-color: #ffc107 !important; color: #333 !important; }
    .button-style-danger { background-color: #dc3545 !important; color: #fff !important; }
    .button-link-orange, .button-link-red { color: #fff !important; }
    .ancho-fijo { width: 100% !important; min-width: 78px !important; box-sizing: border-box !important; }
    /* ===== COLUMNAS DESTACADAS: Dias, Total, Abono, Pendiente, Pagar Bolivares,
       Pagada, Comision Pagada, Paga en Bolivares, Comision Venta (td 3..11) ===== */
    td:nth-child(n+3):nth-child(-n+11) .button-style {
        font-weight: 700 !important;
        font-size: 10.5px !important;
        letter-spacing: 0.1px;
        box-shadow: 0 1px 2px rgba(0,0,0,0.12);
    }
    td:nth-child(n+3):nth-child(-n+11) .status-badge {
        font-size: 10px !important;
        font-weight: 700 !important;
    }

    /* ===== BADGES DE ESTADO ===== */
    .status-badge {
        display: inline-block !important;
        padding: 2px 6px !important;
        border-radius: 4px !important;
        font-size: 9.5px !important;
        font-weight: 700 !important;
        text-transform: uppercase !important;
        color: #000 !important;
    }
    .status-paid { background-color: #28a745 !important; color: #fff !important; }
    .status-pending { background-color: #ffc107 !important; color: #333 !important; }
    .status-overdue { background-color: #dc3545 !important; color: #fff !important; }

    .highlight-red { color: #dc3545 !important; font-weight: 700 !important; }

    /* ===== BUSQUEDA ===== */
    .form-control {
        border-radius: 3px !important;
        border: 1px solid #cbd5e1 !important;
        background-color: #fff !important;
        color: #1e293b !important;
        font-size: 11px !important;
        height: auto !important;
        padding: 3px 6px !important;
    }

    /* ===== PAGINACION ===== */
    .btn-page {
        border: 1px solid #cbd5e1 !important;
        background-color: #fff !important;
        color: #212529 !important;
        padding: 2px 7px !important;
        margin: 2px !important;
        border-radius: 4px !important;
        cursor: pointer !important;
        font-weight: 700 !important;
        font-size: 10px !important;
    }
    .btn-page:hover { background-color: #e2e8f0 !important; }
    .btn-page.current { background-color: #0d6efd !important; border-color: #0d6efd !important; color: #fff !important; }

    /* Contenedores usados como envoltorios (no menus reales) */
    .dropdown, .ecommerce-dropdown {
        display: block !important;
        position: static !important;
    }

    /* Barra de acciones superior (botones simples) */
    .panel-body > button {
        background: #fff !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 3px !important;
        padding: 2px 6px !important;
        margin: 1px !important;
        font-size: 10px !important;
        font-weight: 700 !important;
    }
    .panel-body > button a { text-decoration: none !important; color: inherit !important; }

    /* Boton Backorder: conserva su fondo ambar con letra blanca */
    .panel-body > button.btn-backorder,
    .btn-backorder {
        background: #b45309 !important;
        border-color: #b45309 !important;
        color: #fff !important;
    }
    .btn-backorder a, .btn-backorder a font { color: #fff !important; }

    .usuario3 { color: #1e293b !important; }

    /* ===== MENUS: forzar que abran ABAJO del boton que los abre =====
       (anula los estilos tempranos duplicados de este archivo) */
    .ecommerce-menu { position: relative !important; overflow: visible !important; z-index: 1500 !important; }
    .ecommerce-dropdown { position: relative !important; display: inline-block !important; }
    .ecommerce-dropdown-content {
        position: absolute !important;
        top: 100% !important;
        left: 0 !important;
        right: auto !important;
        min-width: 220px;
        background-color: var(--surface) !important;
        border: 1px solid var(--accent) !important;
        border-radius: 12px;
        box-shadow: 0 10px 40px rgba(0,0,0,0.9) !important;
        z-index: 99999 !important;
        padding: 8px 0 !important;
        margin-top: 0 !important;
        font-size: 11px !important;
    }
    .ecommerce-dropdown:hover .ecommerce-dropdown-content { display: block !important; }

    /* Submenus (Pedidos, Devoluciones, etc): tambien abran abajo */
    .ecommerce-submenu { position: relative !important; }
    .ecommerce-submenu-content {
        position: absolute !important;
        top: 100% !important;
        left: 0 !important;
        right: auto !important;
        min-width: 220px;
        background-color: var(--surface) !important;
        border: 1px solid var(--accent) !important;
        border-radius: 12px;
        box-shadow: 0 10px 40px rgba(0,0,0,0.9) !important;
        z-index: 100000 !important;
        padding: 8px 0 !important;
        font-size: 11px !important;
    }
    .ecommerce-submenu:hover > .ecommerce-submenu-content { display: block !important; }

    /* Estilos del Selector Dinámico de Cliente */
    .cliente-selector-container {
        background: #1e293b;
        padding: 8px 14px;
        border-radius: 8px;
        margin: 6px 0 10px 0;
        display: flex;
        align-items: center;
        gap: 12px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.25);
    }
    .cliente-selector-container label {
        color: #f8fafc;
        font-weight: 700;
        font-size: 12.5px;
        margin: 0;
        white-space: nowrap;
    }
    .cliente-selector-container input {
        flex: 1;
        padding: 6px 12px;
        border-radius: 6px;
        border: 1px solid #475569;
        background-color: #0f172a;
        color: #f8fafc;
        font-size: 12px;
        outline: none;
        transition: border-color 0.2s;
    }
    .cliente-selector-container input:focus {
        border-color: #3b82f6;
        box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.4);
    }

    @media print {
        body { zoom: 1 !important; transform: none !important; width: 100% !important; background-color: #fff !important; color: #000 !important; }
        .panel-body { box-shadow: none !important; border: 1px solid #ccc !important; }
    }
</style>

<!-- BUSCADOR DINÁMICO DE CLIENTES (CAMBIO RÁPIDO) -->
<div class="cliente-selector-container">
    <label for="cliente_selector"><i class="glyphicon glyphicon-user"></i> Cambiar / Seleccionar Cliente:</label>
    <input list="lista_clientes" id="cliente_selector" placeholder="Escriba Nombre del negocio, Cédula/RIF o ID para cambiar..." autocomplete="off">
    <datalist id="lista_clientes">
        <?php
        try {
            $sql_cl = "SELECT c.id_cliente, c.nombres, c.cedula, c.vendedor, c.tipo
                       FROM tab_clientes c
                       WHERE EXISTS (
                           SELECT 1
                           FROM tab_facturas f
                           WHERE f.id_cliente = c.id_cliente
                             AND COALESCE(UPPER(TRIM(f.pagada)), '') <> 'SI'
                             AND COALESCE(UPPER(TRIM(f.anulado)), '') <> 'SI'
                       )
                       ORDER BY c.nombres ASC";
            $stmt_cl = $pdo_conn->query($sql_cl);
            while ($cl = $stmt_cl->fetch(PDO::FETCH_ASSOC)) {
                $val_label = htmlspecialchars($cl['nombres']) . " | RIF/CI: " . htmlspecialchars($cl['cedula']) . " (ID: " . $cl['id_cliente'] . ")";
                echo '<option value="' . $val_label . '" data-id="' . $cl['id_cliente'] . '" data-vendedor="' . htmlspecialchars($cl['vendedor']) . '" data-tipo="' . htmlspecialchars($cl['tipo']) . '" data-cedula="' . htmlspecialchars($cl['cedula']) . '"></option>';
            }
        } catch (Exception $e) {}
        ?>
    </datalist>
</div>

<script>
document.getElementById('cliente_selector').addEventListener('input', function(e) {
    var val = this.value;
    var list = document.getElementById('lista_clientes').options;
    for (var i = 0; i < list.length; i++) {
        if (list[i].value === val) {
            var idCliente = list[i].getAttribute('data-id');
            var vendedor = list[i].getAttribute('data-vendedor');
            var tipo = list[i].getAttribute('data-tipo');
            var cedula = list[i].getAttribute('data-cedula');
            
            window.location.href = 'buscar_facturas_pendientes.php?id_cliente=' + encodeURIComponent(idCliente) + 
                                   '&vendedor=' + encodeURIComponent(vendedor) + 
                                   '&tipo=' + encodeURIComponent(tipo) + 
                                   '&cedula=' + encodeURIComponent(cedula);
            break;
        }
    }
});
</script>

    <div class="bfp-cliente-info">
        <b>Cliente:</b>     <?php echo $_SESSION['nombres'] ?? $_SESSION['vendedor'] ?? $vendedor; ?>; 
        <b>Cédula o Rif:</b> <?php echo $_SESSION['cedula'] ?? $cedula; ?>
        <br/>
        <b>Direccion:</b>    <?php echo $_SESSION['direccion'] ?? $direccion; ?>    
        <br/>
        <b>Celular:</b>      <?php echo $_SESSION['celular'] ?? $celular; ?>
        <br>
        <?php 
        echo "Dolar Oficial es: $" . $dolarOficial;
        echo " Paralelo: $" . $dolarParalelo;
        echo " "; echo "Diferencia de:  "; echo $diferencia;echo " ";echo " %";
        ?>
    </div>

    
  <div class="row">
    <div class="col-md-12">
<div class="panel-body">
<?php
function verfecha($vfecha)
{
$fch=explode("-",$vfecha);
$tfecha=$fch[2]."-".$fch[1]."-".$fch[0];
return $tfecha;
}
  
    $search_keyword = '';
    if(!empty($_POST['search']['keyword'])) {
        $search_keyword = $_POST['search']['keyword'];
    }
    $sql = 'SELECT *,a.descuento_pago,a.total as total,a.fecha_reg,a.porcentaje as porcentaje, a.descuento as descuento, a.zona, a.vendedor as vendedor, a.nombre as nombre, a.cedula_vendedor as cedula_vendedor, a.celular_vendedor as celular_vendedor
    FROM tab_facturas as a 
    inner join tab_clientes as b on a.id_cliente=b.id_cliente 
    WHERE (a.nro_factura LIKE :keyword OR a.fecha_reg LIKE :keyword OR  a.nombres LIKE :keyword OR  a.vendedor LIKE :keyword OR a.total LIKE :keyword OR a.descuento LIKE :keyword OR a.total_desc LIKE :keyword) 
    AND (a.id_cliente = "'. $id_cliente .'" AND a.pagada<> "SI" and anulado="no" ) 
  ORDER BY a.fecha_reg DESC, a.id_factura DESC';
    
    /* Pagination Code starts */
    $per_page_html = '';
    $page = 1;
    $start=0;
    if(!empty($_POST["page"])) {
        $page = $_POST["page"];
        $start=($page-1) * NRO_REGISTROS;
    }
    $limit=" limit " . $start . "," . NRO_REGISTROS;
    $pagination_statement = $pdo_conn->prepare($sql);
    $pagination_statement->bindValue(':keyword', '%' . $search_keyword . '%', PDO::PARAM_STR);
    $pagination_statement->execute();

    $row_count = $pagination_statement->rowCount();
    if(!empty($row_count)){
        $per_page_html .= "<div style='text-align:center;margin:14px 0px;'>";
        $page_count=ceil($row_count/NRO_REGISTROS);
        if($page_count>1) {
            for($i=1;$i<=$page_count;$i++){
                if($i==$page){
                    $per_page_html .= '<input type="submit" name="page" value="' . $i . '" class="btn-page current" />';
                } else {
                    $per_page_html .= '<input type="submit" name="page" value="' . $i . '" class="btn-page" />';
                }
            }
        }
        $per_page_html .= "</div>";
    }
    $query = $sql.$limit;
    $pdo_statement = $pdo_conn->prepare($query);
    $pdo_statement->bindValue(':keyword', '%' . $search_keyword . '%', PDO::PARAM_STR);
    $pdo_statement->execute();
    $resultados = $pdo_statement->fetchAll();

    // Precargar en paralelo (y con caché) la existencia de las facturas firmadas
    $nro_facturas_a_verificar = array();
    foreach ($resultados as $r) { $nro_facturas_a_verificar[] = $r['nro_factura']; }
    precargar_facturas_firmadas($nro_facturas_a_verificar);


    // Mantiene al día comisiones y vendedor, pero sin ejecutar los UPDATE
    // en cada carga (máximo una vez cada 10 minutos por sesión).
    if (!isset($_SESSION['sync_comisiones_ts']) || (time() - $_SESSION['sync_comisiones_ts']) > 600) {


        // Solo las facturas del cliente actual. Antes se actualizaba toda la
        // tabla y eso bloqueaba filas y producía deadlocks con otras pantallas.
        try {
            $sql3 = 'update tab_facturas as a inner join tab_clientes as b on a.id_cliente = b.id_cliente
                     set a.id_vendedor = B.id_vendedor
                     where a.vendedor = b.vendedor and a.id_cliente = ' . (int)$id_cliente;
            $pdo_conn->exec($sql3);
        } catch (Throwable $e) {
            error_log('sync comisiones vendedor: ' . $e->getMessage());
        }

        try {
            $sql4 = 'update tab_facturas a set a.comision_por_despacho = ROUND(a.total_desc*0.02, 2)
                     where (zona = "LA GUAIRA" OR ZONA = "HIGUEROTE") and a.id_cliente = ' . (int)$id_cliente;
            $pdo_conn->exec($sql4);
        } catch (Throwable $e) {
            error_log('sync comision por despacho: ' . $e->getMessage());
        }

    $_SESSION['sync_comisiones_ts'] = time();
    }
?>
    <button><a href="vendedor_con_comision_pendiente.php?id_vendedor=<?php echo $_SESSION['id_vendedor'] ?? 0; ?>"><font size="2px" face="Verdana" color="black" align = "center">Comision Pendiente</a></button>
    <button><a href="historial_cobro_vendedor.php?id_cliente=<?php echo $_SESSION['id_cliente'] ?? $id_cliente; ?>&vendedor=<?php echo $_SESSION['vendedor'] ?? $vendedor; ?>&cedula=<?php echo $_SESSION['cedula'] ?? $cedula; ?>&direccion=<?php echo $_SESSION['direccion'] ?? $direccion; ?>&vendedor=<?php echo $_SESSION['vendedor'] ?? $vendedor; ?>"><font size="2px" face="Verdana" color="black" align = "center">Historial Vendedor</a></button>
    <button><a href="analisis_clientes.php"><font size="2px" face="Verdana" color="black" align = "center">Analisis Clientes</a></font></font></BUTTON>
    <button><a href="buscar_facturas_vendedores_al_cobro.php?id_cliente=<?php echo $_SESSION['id_cliente'] ?? $id_cliente; ?>&id_vendedor=<?php echo $_SESSION['id_vendedor'] ?? 0; ?>&cedula=<?php echo $_SESSION['cedula'] ?? $cedula; ?>&direccion=<?php echo $_SESSION['direccion'] ?? $direccion; ?>&vendedor=<?php echo $_SESSION['vendedor'] ?? $vendedor; ?>"><font size="2px" face="Verdana" color="black" align = "center">Estado de Cuenta Vendedor</a></font></font></BUTTON>

<?php
/* ------------------------------------------------------------------
   BACK ORDER del cliente: boton para facturarlo cuando llega la
   mercancia (pendiente de tab_backorder_pendiente).
   ------------------------------------------------------------------ */
$id_cliente_bo = 0;
if (isset($_GET['id_cliente'])) {
    $id_cliente_bo = (int)$_GET['id_cliente'];
} elseif (isset($_SESSION['id_cliente'])) {
    $id_cliente_bo = (int)$_SESSION['id_cliente'];
}
$bo_cliente = array();
if ($id_cliente_bo > 0 && isset($pdo_conn)) {
    try {
        $chk = $pdo_conn->query("SELECT COUNT(*) AS c
                                   FROM information_schema.tables
                                  WHERE table_schema = DATABASE()
                                    AND table_name = 'tab_backorder_pendiente'")->fetch(PDO::FETCH_ASSOC);
        if (!empty($chk['c'])) {
            $st_bo = $pdo_conn->prepare("SELECT id_backorder, fecha_reg
                                           FROM tab_backorder_pendiente
                                          WHERE id_cliente = ? AND estado = 'PENDIENTE'
                                          ORDER BY id_backorder DESC");
            $st_bo->execute(array($id_cliente_bo));
            $bo_cliente = $st_bo->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Exception $e_bo) {
        $bo_cliente = array();
    }
}
$n_bo = count($bo_cliente);
$destino_bo = ($n_bo === 1)
    ? 'backorder_facturar.php?id=' . (int)$bo_cliente[0]['id_backorder']
    : 'backorder_pendiente.php?estado=PENDIENTE&cliente=' . $id_cliente_bo;
?>
<button class="btn-backorder">
    <a href="<?php echo $destino_bo; ?>" style="text-decoration:none;">
        <font size="2px" face="Verdana" color="white">Facturar Backorder (<?php echo $n_bo; ?>)</font>
    </a>
</button>
<?php if ($n_bo > 1): ?>
<button>
    <a href="backorder_pendiente.php?estado=PENDIENTE&cliente=<?php echo $id_cliente_bo; ?>">
        <font size="2px" face="Verdana" color="black">Ver pendientes</font>
    </a>
</button>
<?php endif; ?>

<form name='frmSearch' action='' method='post'>
    <?php if ($id_cliente==923) { ?>
<font size="5px" face="Verdana" color="black" align = "center">Este cliente tiene una condicion de pago Especial, su pago es en Bolivares, y su tipo es <?php echo " "; ?> <?php echo $tipo; ?>

<?php } else { ?>

<?php } ?>

    <?php if ($id_cliente==955 or $id_cliente==674) { ?>
<font size="5px" face="Verdana" color="black" align = "center">Este cliente tiene una condicion de pago Especial, tiene un descuento y su tipo es <?php echo " "; ?> <?php echo $tipo; ?>

<?php } else { ?>

<?php } ?>
<div style='text-align:right;margin:10px 0px;'>

<!--<input type='text' name='search[keyword]' value="<?php echo $search_keyword; ?>" id='keyword' maxlength='25'>-->

<div class="row"><div class="col-lg-2"></div>
  <div class="col-lg-2">
    <div class="input-group">
      <input type="text" class="form-control" placeholder="Busqueda..."  name='search[keyword]' value="<?php echo $search_keyword; ?>" id='keyword' maxlength='50'>
      <span class="input-group-btn">
        <button class="btn btn-default" type="submit"><span class="glyphicon glyphicon-search"></span></button>
      </span>
    </div><!-- /input-group -->
  </div><!-- /.col-lg-6 -->
</div><!-- /.row -->


</div>
      <h1>Listado de Notas y Facturas</h1>

<table class="container">

  <tbody container id='table-body'>
    <?php
     $total_comision_venta=0;
     $total_por_cobrar_a_tiempo=0;
     $total_por_cobrar_full=0;
     $total_comision=0;
     $total_por_cobrar=0;
     $total_venta=0;
     $datetime = new DateTime();
     $fechaActual = date('Y-m-d');
    if(!empty($resultados)) {
        foreach($resultados as $row) {
  $vendedor=$row['vendedor'];
    $nombre=$row['nombre'];
    $_SESSION['cedula']=$row['cedula'];

            /*
            $valores[0], año
            $valores[1], mes
            $valores[2], dia
            */
        $valores_fecha_reg = explode('-', $row['fecha_reg']);
            $fecha_reg=$valores_fecha_reg[2]."-".$valores_fecha_reg[1]."-".$valores_fecha_reg[0];
            $total_comision_linea=$row['comision_cliente_nuevo']+$row['comision_por_despacho']+$row['comision'];
            $total_por_cobrar=$total_por_cobrar+($row['total']-$row['abono_factura']);
$monto_nuevo=0;
            $datetime1 = date_create($fecha_reg);
        $datetime2 = date_create($fechaActual);
        $contador = date_diff($datetime1, $datetime2);
        $differenceFormat = '%a';
$dias_pago= $contador->format($differenceFormat);
      ?>

    <div class="">
       <?php
// --- START: Pre-calculations for the current row ---

$fecha_vencimiento = new DateTime($row['fecha_reg']); // Assuming fecha_reg is the invoice date
$fecha_actual = new DateTime();
$contador = $fecha_vencimiento->diff($fecha_actual);
$days_overdue = (int)$contador->format('%a');

// Define the complex exclusion condition once
$is_not_specific_type_or_vendedor = (
    (string)$row['vendedor'] !== 'MANUEL FERRAZ' &&
    (string)$row['tipo'] !== 'GRAN MAYOR' &&
    (string)$row['tipo'] !== 'GRAN MAYOR CON DESCUENTO' &&
    (string)$row['tipo'] !== 'MAYOR'
);

// --- Calculate Total (for "Total" column) ---
if ((int)$row['id_cliente'] === 955  ) {
    // Specific rule for client 955: original total * 0.90 * 0.95
    $calculated_total = (float)$row['total'] * 0.90 * 0.95;
} elseif ((int)$row['id_cliente'] === 674) {
    // For other cases, apply the $row['porcentaje'] division
    $calculated_total = (float)$row['total'] * 0.90 * 0.90;
} else {
    // For other cases, apply the $row['porcentaje'] division
    $calculated_total = (float)($row['total'] - $row['abono_factura']) ;
}

$porcentaje_pantalla = "";
   if ($row['porcentaje']=='0.7') {
      $porcentaje_pantalla="FACTURA CON 30%";
      } elseif ($row['porcentaje']=='0.6') {
      $porcentaje_pantalla="FACTURA CON 40%";
      }elseif ($row['porcentaje']=='0.55') {
      $porcentaje_pantalla="FACTURA CON 45%";
      }elseif ($row['porcentaje']=='0.50') {
      $porcentaje_pantalla="FACTURA CON 50%";
      }elseif ($row['porcentaje']=='0.80') {
      $porcentaje_pantalla="FACTURA CON 20%";
      }
      
       
// --- Calculate Pendiente (for "Pendiente" column) ---
// The base for 'Pendiente' should be the 'calculated_total' minus 'abono_factura'
$calculated_pendiente = $calculated_total - (float)$row['abono_factura'];

// --- Calculate Dólar (Si aplica) (for "Dólar (Si aplica)" column - seems to be penalty) ---
$display_penalty_amount = 0;
if (($days_overdue > 45 && (string)$row['descuento'] == 'SI' && $is_not_specific_type_or_vendedor) || $row['abono_bolivares'] == "SI") {
      $display_penalty_amount = ((float)$row['total'] ) - (float)$row['abono_factura'];
}

// --- Calculate Total Final (for "Total Final" column) ---
// This column seems to represent a "base total" for commission or a specific vendor.
$total_final_amount = 0;
if ((string)$row['vendedor'] === "MANUEL FERRAZ" || (string)$row['vendedor'] === "OFICINA") {
    $total_final_amount = (float)$row['total'] ;
} else {
    // This `$monto_nuevo` MUST be defined elsewhere in your script.
    // If not, it will cause an error. For safety, I'll use calculated_total as a fallback.
    $total_final_amount = isset($monto_nuevo) ? (float)$monto_nuevo : $calculated_total;
}

// --- END: Pre-calculations for the current row ---
?>
            <thead>
                <tr>
                    <th>Nota No.</th>
                    <th>Abono Bolívares</th>
                    <th>Días </th>
                    <th>Total</th>
                    <th>Abono</th>
                    <th>Pendiente</th>
                    <th>Pagar Bolivares  </th>
                    <th>Pagada</th>
                    <th>Comisión Pagada</th>
                    <th align="center">Paga en Bolivares</th>
                    <th>Comisión Venta</th>
                    <th>Acciones de Factura</th>
                    <th>Opciones de Cobro</th>
                    <th>Opciones de Abono</th>
                    <th>Mensajes</th>
                </tr>
            </thead>
<tr>
    <td>
        <div class="ecommerce-dropdown">
            <span class="highlight-red"><?php echo htmlspecialchars($row['nro_factura']); ?> <?php echo " "; ?> <br><?php echo htmlspecialchars($porcentaje_pantalla); ?><br> </span>
            <span class="ecommerce-dropdown">Facturado:<?php echo " "; ?> <?php echo htmlspecialchars($row['facturado']); ?></span>

           <?php echo htmlspecialchars($fecha_reg); ?></b>
            <br><b><?php echo htmlspecialchars($row['nombres']); ?></b>
            <br><?php echo htmlspecialchars($row['apellidos']); ?>
            <span class="highlight-red"><?php echo htmlspecialchars($row['tipo']); ?></span>

               <b><?php echo htmlspecialchars($nombre); ?></b>
            <?php
            $map_url = trim((string)($row['direcciongooglemap'] ?? ''));
            if ($map_url === '' || strtoupper($map_url) === 'N/S') {
                $map_url = 'https://www.google.com/maps/search/?api=1&query=' . urlencode(trim($row['direccion'] . ' ' . $row['nombres'] . ' ' . $row['apellidos']));
            }
            ?>
            <br><span style="font-size: 0.9em; color: black; background: #fff; padding: 1px 3px; display: inline-block;"><a href="<?php echo htmlspecialchars($map_url); ?>" target="_blank" style="color: #017E84; text-decoration: underline; font-weight: 700;" title="Ver en Google Maps"><?php echo htmlspecialchars($row['direccion']); ?></a> <b> <?php echo htmlspecialchars($row['celular']); ?> </b></span>
        </div>
    </td>
    <center>
    <td align="center"><b><?php echo ((string)$row['abono_bolivares'] === 'SI') ? 'SÍ' : 'NO'; ?></b></td>

    <td>
        <?php if ((string)$row['pagada'] === 'SI'): ?>
            <button class="button-style button-green"><?php echo htmlspecialchars($row['dias_pago']); ?></button>
        <?php elseif ($days_overdue > 15): ?>
            <button class="button-style button-yellow"><?php echo $days_overdue; ?></button>
        <?php else: // $row['pagada'] == 'NO' and $days_overdue <= 15 ?>
            <button class="button-style button-red"><?php echo $days_overdue; ?></button>
        <?php endif; ?>
    </td>

<?php
// 1. Inicializar la variable $total_factura con el valor base
$total_factura = $row['total'];
$total_a_mostrar = $row['total'];

// 2. Aplicar las condiciones para calcular el total (lógica de negocio)
if ($row['abono_bolivares'] == "SI") {
    // Para esta condición, la factura total y lo que se muestra es el valor base
    $total_factura = $row['total'];
    $total_a_mostrar = $row['total'];
} elseif ($row['id_cliente'] == 955) {
    // Cliente 955: aplica descuento y calcula el valor a mostrar (posible conversión)
    $total_factura = $row['total'] ; // Aplica descuentos (10% y 5%)
    $total_a_mostrar = $row['total'] ;   // Muestra valor converted
} elseif ($row['id_cliente'] == 674) {
    // Cliente 674: aplica descuento y calcula el valor a mostrar (posible conversión)
    $total_factura = $row['total'] ; // Aplica descuentos (10% y 10%)
    $total_a_mostrar = $row['total'] ;    // Muestra valor converted
}
// Si ninguna condición se cumple, $total_factura y $total_a_mostrar mantienen el valor base ($row['total'])
// Nota: La conversión $total_a_mostrar se mantiene solo para los clientes específicos.

// 3. Presentar los datos (Código HTML unificado)
// Este bloque se ejecuta una sola vez con los valores ya calculados
?>
<td>
    <button class="button-style button-blue">$<?php echo number_format($total_a_mostrar, 2, ',', '.'); ?></button>
    </td>
<td>
    <button class="button-style">$<?php echo number_format((float)$row['abono_factura'], 2, ',', '.'); ?></button>
</td>
<td>
    <button class="button-style button-green">$<?php echo number_format($total_factura - $row['abono_factura'], 2, ',', '.'); ?></button>
</td>
<?php
// Ya no se requiere un bloque 'else' después del 'elseif' si el HTML es común.
?>








          <td>         <?php if ($display_penalty_amount > 0): ?>
            <button class="button-style button-red">$<?php echo number_format($display_penalty_amount, 2, ',', '.'); ?></button>
        <?php else: ?>
            <button class="button-style button-red">$<?php echo number_format(($total_factura - $row['abono_factura'])/$row['porcentaje'] , 2, ',', '.'); ?></button>
        <?php endif; ?>
    </td>
    <td>
        <span class="status-badge <?php echo ((string)$row['pagada'] === 'SI') ? 'status-paid' : (($days_overdue > 15) ? 'status-overdue' : 'status-pending'); ?>"><?php echo htmlspecialchars($row['pagada']); ?></span></td>
    <td>
        <span class="status-badge <?php echo ((string)$row['comision_pagada'] === 'SI') ? 'status-paid' : 'status-pending'; ?>"><?php echo htmlspecialchars($row['comision_pagada']); ?></span>
    </td>


  <?php if (((int)$row['id_cliente'] === 955 or (int)$row['id_cliente'] === 674) ) { ?>
        <td>    <button class="button-style button-yellow">$<?php echo 0.00; ?></button>
   <?php  } else { ?>
          <td>  <button class="button-style button-yellow">$<?php echo number_format((($row['total']) - (float)$row['abono_factura'])/$row['porcentaje']*$dolarOficial, 2, ',', '.'); ?></button>
               <?php $total_bolivares = (($row['total']) ) ;  ?>
  <?php   }      ?>
    </td>
    <td>
        <?php if ((string)$row['vendedor'] === "MANUEL FERRAZ"): ?>
            <button class="button-style button-yellow">$<?php echo number_format( ((float)$row['total'] ) - (float)$row['total'], 2, ',', '.'); ?></button>
        <?php elseif ((string)$row['vendedor'] !== "OFICINA"): ?>
            <div class="button-group">

 <?php if ($row['abono_bolivares']=="SI") { ?>
                <button class="button-style button-yellow">$<?php echo number_format((float)$row['comision'], 2, ',', '.'); ?> <br>

               <button class="button-style button-yellow"> BS.<?php echo " "; ?><?php echo number_format((float)$row['comision']*$dolarOficial, 2, ',', '.'); ?>


<?php } else { ?>
             <button class="button-style button-yellow">$<?php echo number_format((float)$row['comision'], 2, ',', '.'); ?> <br>
             </button>
            <!--    <button class="button-style button-yellow">$<?php echo number_format((float)$row['comision_2'], 2, ',', '.'); ?></button>
                <button class="button-style button-yellow">$<?php echo number_format((float)$row['comision_8'], 2, ',', '.'); ?></button>-->
            </div>

<?php }   ?>

        <?php endif; ?>
    </td>
   <td>
  <?php if (($_SESSION['vendedor'] ?? '') !== "MANUEL FERRAZ") { ?>
    <div class="dropdown" align="center">
        <a href="factura_reporte.php?
            id_factura=<?php echo $row['id_factura']; ?>&
            nro_factura=<?php echo $row['nro_factura']; ?>&
            tipo=<?php echo $row['tipo']; ?>&
            fecha_reg=<?php echo $row['fecha_reg']; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>&
            abono_factura=<?php echo $row['abono_factura']; ?>&            
            id_cliente=<?php echo $row['id_cliente']; ?>&
            total=<?php echo $total_factura; ?>&
            zona=<?php echo $row['zona']; ?>&
            vendedor=<?php echo $row['vendedor']; ?>&
            id_vendedor=<?php echo $row['id_vendedor']; ?>&
            telefono=<?php echo $row['telefono']; ?>&
            celular=<?php echo $row['celular']; ?>&
            total=<?php echo $total_factura; ?>&            
            cedula=<?php echo $row['cedula']; ?>&
            nombres=<?php echo $row['nombres']; ?>&
            direccion=<?php echo $row['direccion']; ?>&
            descuento_pago=<?php echo $row['descuento_pago']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-green  ancho-fijo">Ver Factura</a>
    </div>
    <?php if ($row['tipo']=="DETAL CON DESCUENTO") { ?>

    <div class="dropdown" align="center">
        <a href="factura_full_reporte.php?
            id_factura=<?php echo $row['id_factura']; ?>&
            nro_factura=<?php echo $row['nro_factura']; ?>&
            tipo=<?php echo $row['tipo']; ?>&
            fecha_reg=<?php echo $row['fecha_reg']; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>&
            id_cliente=<?php echo $row['id_cliente']; ?>&
            total=<?php echo $total_factura; ?>&
            zona=<?php echo $row['zona']; ?>&
            vendedor=<?php echo $row['vendedor']; ?>&
            id_vendedor=<?php echo $row['id_vendedor']; ?>&
            telefono=<?php echo $row['telefono']; ?>&
            celular=<?php echo $row['celular']; ?>&
            total=<?php echo $total_factura; ?>&            
            cedula=<?php echo $row['cedula']; ?>&
            nombres=<?php echo $row['nombres']; ?>&
            direccion=<?php echo $row['direccion']; ?>&
            descuento_pago=<?php echo $row['descuento_pago']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-green  ancho-fijo">Sin Dcto</a>
    </div>


    <?php  } else { ?>
    <div class="dropdown" align="center">
        <a href="factura_full_reporte.php?
            id_factura=<?php echo $row['id_factura']; ?>&
            nro_factura=<?php echo $row['nro_factura']; ?>&
            tipo=<?php echo $row['tipo']; ?>&
            fecha_reg=<?php echo $row['fecha_reg']; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>&
            id_cliente=<?php echo $row['id_cliente']; ?>&
            total=<?php echo $total_factura; ?>&
            zona=<?php echo $row['zona']; ?>&
            vendedor=<?php echo $row['vendedor']; ?>&
            id_vendedor=<?php echo $row['id_vendedor']; ?>&
            telefono=<?php echo $row['telefono']; ?>&
            celular=<?php echo $row['celular']; ?>&
            total=<?php echo $total_factura; ?>&            
            cedula=<?php echo $row['cedula']; ?>&
            nombres=<?php echo $row['nombres']; ?>&
            direccion=<?php echo $row['direccion']; ?>&
            descuento_pago=<?php echo $row['descuento_pago']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-green  ancho-fijo">Sin Dcto</a>
    </div>


    <div class="dropdown" align="center">
        <a href="factura_full_reporte_dolares.php?
            id_factura=<?php echo $row['id_factura']; ?>&
            nro_factura=<?php echo $row['nro_factura']; ?>&
            fecha_reg=<?php echo $row['fecha_reg']; ?>&
            abono_factura=<?php echo $row['abono_factura']; ?>&            
            descuento=<?php echo $row['descuento']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>&
            id_cliente=<?php echo $row['id_cliente']; ?>&
            total=<?php echo $total_factura; ?>&
            zona=<?php echo $row['zona']; ?>&
            vendedor=<?php echo $row['vendedor']; ?>&
            id_vendedor=<?php echo $row['id_vendedor']; ?>&
            telefono=<?php echo $row['telefono']; ?>&
            celular=<?php echo $row['celular']; ?>&
            total=<?php echo $total_factura; ?>&            
            cedula=<?php echo $row['cedula']; ?>&
            nombres=<?php echo $row['nombres']; ?>&
            direccion=<?php echo $row['direccion']; ?>&
            descuento_pago=<?php echo $row['descuento_pago']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-green  ancho-fijo">Sin Dcto $</a>
    </div>


<?php if ($row['id_cliente']==547) {?>
        <div class="dropdown" align="center">
        <a href="factura_full_reporte_kaba.php?
            id_factura=<?php echo $row['id_factura']; ?>&
            nro_factura=<?php echo $row['nro_factura']; ?>&
            fecha_reg=<?php echo $row['fecha_reg']; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>&
            id_cliente=<?php echo $row['id_cliente']; ?>&
            total=<?php echo $total_factura; ?>&
            zona=<?php echo $row['zona']; ?>&
            vendedor=<?php echo $row['vendedor']; ?>&
            id_vendedor=<?php echo $row['id_vendedor']; ?>&
            telefono=<?php echo $row['telefono']; ?>&
            celular=<?php echo $row['celular']; ?>&
            total=<?php echo $total_factura; ?>&            
            cedula=<?php echo $row['cedula']; ?>&
            nombres=<?php echo $row['nombres']; ?>&
            direccion=<?php echo $row['direccion']; ?>&
            descuento_pago=<?php echo $row['descuento_pago']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-green  ancho-fijo">Factura KABA</a>
    </div>
<?php } elseif ($row['id_cliente']==955) {?>
        <div class="dropdown" align="center">
        <a href="factura_full_reporte_cahersi.php?
            id_factura=<?php echo $row['id_factura']; ?>&
            nro_factura=<?php echo $row['nro_factura']; ?>&
            fecha_reg=<?php echo $row['fecha_reg']; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>&
            id_cliente=<?php echo $row['id_cliente']; ?>&
            total=<?php echo $total_factura; ?>&
            zona=<?php echo $row['zona']; ?>&
            vendedor=<?php echo $row['vendedor']; ?>&
            id_vendedor=<?php echo $row['id_vendedor']; ?>&
            telefono=<?php echo $row['telefono']; ?>&
            celular=<?php echo $row['celular']; ?>&
            total=<?php echo $total_factura; ?>&            
            cedula=<?php echo $row['cedula']; ?>&
            nombres=<?php echo $row['nombres']; ?>&
            direccion=<?php echo $row['direccion']; ?>&
            descuento_pago=<?php echo $row['descuento_pago']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-green  ancho-fijo">Factura CAHERSI</a>
    </div>
<?php } elseif ($row['id_cliente']==923 ) {?>
        <div class="dropdown" align="center">
        <a href="factura_full_reporte_kaba.php?
            id_factura=<?php echo $row['id_factura']; ?>&
            nro_factura=<?php echo $row['nro_factura']; ?>&
            fecha_reg=<?php echo $row['fecha_reg']; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>&
            id_cliente=<?php echo $row['id_cliente']; ?>&
            total=<?php echo $total_factura; ?>&
            zona=<?php echo $row['zona']; ?>&
            vendedor=<?php echo $row['vendedor']; ?>&
            id_vendedor=<?php echo $row['id_vendedor']; ?>&
            telefono=<?php echo $row['telefono']; ?>&
            celular=<?php echo $row['celular']; ?>&
            total=<?php echo $total_factura; ?>&            
            cedula=<?php echo $row['cedula']; ?>&
            nombres=<?php echo $row['nombres']; ?>&
            direccion=<?php echo $row['direccion']; ?>&
            descuento_pago=<?php echo $row['descuento_pago']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-green  ancho-fijo">Factura CHINLLI</a>
    </div>
<?php }elseif ($row['id_cliente']==658) {?>
        <div class="dropdown" align="center">
        <a href="factura_full_reporte_kaba.php?
            id_factura=<?php echo $row['id_factura']; ?>&
            nro_factura=<?php echo $row['nro_factura']; ?>&
            fecha_reg=<?php echo $row['fecha_reg']; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>&
            id_cliente=<?php echo $row['id_cliente']; ?>&
            total=<?php echo $total_factura; ?>&
            zona=<?php echo $row['zona']; ?>&
            vendedor=<?php echo $row['vendedor']; ?>&
            id_vendedor=<?php echo $row['id_vendedor']; ?>&
            telefono=<?php echo $row['telefono']; ?>&
            celular=<?php echo $row['celular']; ?>&
            total=<?php echo $total_factura; ?>&            
            cedula=<?php echo $row['cedula']; ?>&
            nombres=<?php echo $row['nombres']; ?>&
            direccion=<?php echo $row['direccion']; ?>&
            descuento_pago=<?php echo $row['descuento_pago']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-green  ancho-fijo">Factura KRP</a>
    </div>
<?php } elseif ($row['id_cliente']==923) {?>
        <div class="dropdown" align="center">
        <a href="factura_full_reporte_tecnobaterias.php?
            id_factura=<?php echo $row['id_factura']; ?>&
            nro_factura=<?php echo $row['nro_factura']; ?>&
            fecha_reg=<?php echo $row['fecha_reg']; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>&
            id_cliente=<?php echo $row['id_cliente']; ?>&
            total=<?php echo $total_factura; ?>&
            zona=<?php echo $row['zona']; ?>&
            vendedor=<?php echo $row['vendedor']; ?>&
            id_vendedor=<?php echo $row['id_vendedor']; ?>&
            telefono=<?php echo $row['telefono']; ?>&
            celular=<?php echo $row['celular']; ?>&
            total=<?php echo $total_factura; ?>&            
            cedula=<?php echo $row['cedula']; ?>&
            nombres=<?php echo $row['nombres']; ?>&
            direccion=<?php echo $row['direccion']; ?>&
            descuento_pago=<?php echo $row['descuento_pago']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-green  ancho-fijo">Factura Tecnobaterias</a>
    </div>
<?php }else {?>

        <div class="dropdown" align="center">
        <a href="factura_full_reporte_tecnobaterias.php?
            id_factura=<?php echo $row['id_factura']; ?>&
            nro_factura=<?php echo $row['nro_factura']; ?>&
            fecha_reg=<?php echo $row['fecha_reg']; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>&
            id_cliente=<?php echo $row['id_cliente']; ?>&
            total=<?php echo $total_factura; ?>&
            zona=<?php echo $row['zona']; ?>&
            vendedor=<?php echo $row['vendedor']; ?>&
            id_vendedor=<?php echo $row['id_vendedor']; ?>&
            telefono=<?php echo $row['telefono']; ?>&
            celular=<?php echo $row['celular']; ?>&
            total=<?php echo $total_factura; ?>&            
            cedula=<?php echo $row['cedula']; ?>&
            nombres=<?php echo $row['nombres']; ?>&
            direccion=<?php echo $row['direccion']; ?>&
            descuento_pago=<?php echo $row['descuento_pago']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-green  ancho-fijo">Sin Vendedor</a>
    </div>

<?php }
?>



    <?php  }
     ?>


    <div class="dropdown" align="center">
        <a href="factura_full_reporte_15_dias.php?
            id_factura=<?php echo $row['id_factura']; ?>&
            nro_factura=<?php echo $row['nro_factura']; ?>&
            fecha_reg=<?php echo $row['fecha_reg']; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>&
            id_cliente=<?php echo $row['id_cliente']; ?>&
            total=<?php echo $total_factura; ?>&
            zona=<?php echo $row['zona']; ?>&
            vendedor=<?php echo $row['vendedor']; ?>&
            id_vendedor=<?php echo $row['id_vendedor']; ?>&
            telefono=<?php echo $row['telefono']; ?>&
            celular=<?php echo $row['celular']; ?>&
            total=<?php echo $total_factura; ?>&            
            cedula=<?php echo $row['cedula']; ?>&
            nombres=<?php echo $row['nombres']; ?>&
            direccion=<?php echo $row['direccion']; ?>&
            descuento_pago=<?php echo $row['descuento_pago']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-green  ancho-fijo">15 Dias</a>
    </div>
    <div class="dropdown" align="center">
        <a href="factura_full_reporte_contado.php?
            id_factura=<?php echo $row['id_factura']; ?>&
            nro_factura=<?php echo $row['nro_factura']; ?>&
            fecha_reg=<?php echo $row['fecha_reg']; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>&
            id_cliente=<?php echo $row['id_cliente']; ?>&
            total=<?php echo $total_factura; ?>&
            zona=<?php echo $row['zona']; ?>&
            vendedor=<?php echo $row['vendedor']; ?>&
            id_vendedor=<?php echo $row['id_vendedor']; ?>&
            telefono=<?php echo $row['telefono']; ?>&
            celular=<?php echo $row['celular']; ?>&
            total=<?php echo $total_factura; ?>&            
            cedula=<?php echo $row['cedula']; ?>&
            nombres=<?php echo $row['nombres']; ?>&
            direccion=<?php echo $row['direccion']; ?>&
            descuento_pago=<?php echo $row['descuento_pago']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-green  ancho-fijo">Contado</a>
    </div>
    <div class="dropdown" align="center">
        <a href="factura_reporte_sin_descuento.php?
            id_factura=<?php echo $row['id_factura']; ?>&
            nro_factura=<?php echo $row['nro_factura']; ?>&
            fecha_reg=<?php echo $row['fecha_reg']; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>&
            id_cliente=<?php echo $row['id_cliente']; ?>&
            total=<?php echo $total_factura; ?>&
            zona=<?php echo $row['zona']; ?>&
            vendedor=<?php echo $row['vendedor']; ?>&
            id_vendedor=<?php echo $row['id_vendedor']; ?>&
            telefono=<?php echo $row['telefono']; ?>&
            celular=<?php echo $row['celular']; ?>&
            total=<?php echo $total_factura; ?>&            
            cedula=<?php echo $row['cedula']; ?>&
            nombres=<?php echo $row['nombres']; ?>&
            direccion=<?php echo $row['direccion']; ?>&
            descuento_pago=<?php echo $row['descuento_pago']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-green  ancho-fijo">Factura Full</a>
    </div>
<?php } else { ?>
    <div class="dropdown" align="center">
        <a href="factura_reporte.php?
            id_factura=<?php echo $row['id_factura']; ?>&
            nro_factura=<?php echo $row['nro_factura']; ?>&
            tipo=<?php echo $row['tipo']; ?>&
            fecha_reg=<?php echo $row['fecha_reg']; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>&
            id_cliente=<?php echo $row['id_cliente']; ?>&
            total=<?php echo $total_factura; ?>&
            zona=<?php echo $row['zona']; ?>&
            vendedor=<?php echo $row['vendedor']; ?>&
            id_vendedor=<?php echo $row['id_vendedor']; ?>&
            telefono=<?php echo $row['telefono']; ?>&
            celular=<?php echo $row['celular']; ?>&
            total=<?php echo $total_factura; ?>&            
            cedula=<?php echo $row['cedula']; ?>&
            nombres=<?php echo $row['nombres']; ?>&
            direccion=<?php echo $row['direccion']; ?>&
            descuento_pago=<?php echo $row['descuento_pago']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-green  ancho-fijo">Ver/Factura</a>
    </div>
    <div class="dropdown" align="center">
        <a href="factura_ferraz_caracas_nueva2.php?
            id_factura=<?php echo $row['id_factura']; ?>&
            nro_factura=<?php echo $row['nro_factura']; ?>&
            fecha_reg=<?php echo $row['fecha_reg']; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>&
            id_cliente=<?php echo $row['id_cliente']; ?>&
            abono_factura=<?php echo $row['abono_factura']; ?>&              
            total=<?php echo $total_factura; ?>&
            zona=<?php echo $row['zona']; ?>&
            vendedor=<?php echo $row['vendedor']; ?>&
            id_vendedor=<?php echo $row['id_vendedor']; ?>&
            telefono=<?php echo $row['telefono']; ?>&
            celular=<?php echo $row['celular']; ?>&
            total=<?php echo $total_factura; ?>&            
            cedula=<?php echo $row['cedula']; ?>&
            nombres=<?php echo $row['nombres']; ?>&
            direccion=<?php echo $row['direccion']; ?>&
            descuento_pago=<?php echo $row['descuento_pago']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-green  ancho-fijo">Ver/Nota/Ferraz</a>
    </div>
<?php } ?>
<div class="dropdown" align="center">
    <a href="facturas_editar.php?
            id_factura=<?php echo $row['id_factura']; ?>&
            nro_factura=<?php echo $row['nro_factura']; ?>&
            fecha_reg=<?php echo $row['fecha_reg']; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>&
            id_cliente=<?php echo $row['id_cliente']; ?>&
            total=<?php echo $total_factura; ?>&
            zona=<?php echo $row['zona']; ?>&
            vendedor=<?php echo $row['vendedor']; ?>&
            id_vendedor=<?php echo $row['id_vendedor']; ?>&
            telefono=<?php echo $row['telefono']; ?>&
            celular=<?php echo $row['celular']; ?>&
            total=<?php echo $total_factura; ?>&            
            cedula=<?php echo $row['cedula']; ?>&
            nombres=<?php echo $row['nombres']; ?>&
            direccion=<?php echo $row['direccion']; ?>&
            descuento_pago=<?php echo $row['descuento_pago']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-green  ancho-fijo">Editar Factura</a>
</div>
      <div class="dropdown" align="center">
        <a href="ver_soporte_pago.php?
            nro_factura=<?php echo $row['nro_factura']; ?>" class="button-style button-blue  ancho-fijo">VER SOPORTE</a>
    </div>
<?php if ($row['tipo'] === "GRAN MAYOR CON DESCUENTO") { ?>
    <td>



    <div class="dropdown" align="center">
        <a href="pagar_facturas.php?
            id_factura=<?php echo $row['id_factura']; ?>&
            zona=<?php echo $row['zona']; ?>&
            nro_factura=<?php echo $row['nro_factura']; ?>&
            vendedor=<?php echo $row['vendedor']; ?>&
            abono_factura=<?php echo $row['abono_factura']; ?>&
            id_cliente=<?php echo $row['id_cliente']; ?>&
            cedula=<?php echo $row['cedula']; ?>&
            direccion=<?php echo $row['direccion']; ?>&
            cedula_vendedor=<?php echo $_SESSION['cedula_vendedor'] ?? ''; ?>&
            celular_vendedor=<?php echo $_SESSION['celular_vendedor'] ?? ''; ?>&
            nombres=<?php echo $row['nombres']; ?>&
            nombre=<?php echo $row['vendedor']; ?>&
            abono_factura=<?php echo $row['abono_factura']; ?>&
            pagada=<?php echo $row['pagada']; ?>&
            id_vendedor=<?php echo $row['id_vendedor']; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            fecha_reg=<?php echo $row['fecha_reg']; ?>&
            dias_pago=<?php echo $days_overdue; ?>&
            total=<?php echo $total_factura; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            descuento_pago=<?php echo $row['descuento_pago']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-blue  ancho-fijo">Cobro/Efectivo</a>
    </div>

<?php } elseif ($row['tipo'] === "CHINLLI") {?>
       <td>
    <div class="dropdown" align="center">
        <a href="pagar_facturas_tecnobaterias.php?
            id_factura=<?php echo $row['id_factura']; ?>&
            zona=<?php echo $row['zona']; ?>&
            nro_factura=<?php echo $row['nro_factura']; ?>&
            vendedor=<?php echo $row['vendedor']; ?>&
            abono_factura=<?php echo $row['abono_factura']; ?>&
            id_cliente=<?php echo $row['id_cliente']; ?>&
            cedula=<?php echo $row['cedula']; ?>&
            direccion=<?php echo $row['direccion']; ?>&
            cedula_vendedor=<?php echo $row['cedula_vendedor']; ?>&
            celular_vendedor=<?php echo $row['celular_vendedor']; ?>&
            nombres=<?php echo $row['nombres']; ?>&
            nombre=<?php echo $row['vendedor']; ?>&
            abono_factura=<?php echo $row['abono_factura']; ?>&
            pagada=<?php echo $row['pagada']; ?>&
            id_vendedor=<?php echo $row['id_vendedor']; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            fecha_reg=<?php echo $row['fecha_reg']; ?>&
            dias_pago=<?php echo $days_overdue; ?>&
            total=<?php echo $total_factura; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            descuento_pago=<?php echo $row['descuento_pago']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-blue  ancho-fijo">Cobro GRAN MAYOR</a>
    </div>
<?php } elseif ($row['tipo'] === "TECNOBATERIAS") {?>
       <td>
    <div class="dropdown" align="center">
        <a href="pagar_facturas_tecnobaterias.php?
            id_factura=<?php echo $row['id_factura']; ?>&
            zona=<?php echo $row['zona']; ?>&
            nro_factura=<?php echo $row['nro_factura']; ?>&
            vendedor=<?php echo $row['vendedor']; ?>&
            abono_factura=<?php echo $row['abono_factura']; ?>&
            id_cliente=<?php echo $row['id_cliente']; ?>&
            cedula=<?php echo $row['cedula']; ?>&
            direccion=<?php echo $row['direccion']; ?>&
            cedula_vendedor=<?php echo $row['cedula_vendedor']; ?>&
            celular_vendedor=<?php echo $row['celular_vendedor']; ?>&
            nombres=<?php echo $row['nombres']; ?>&
            nombre=<?php echo $row['vendedor']; ?>&
            abono_factura=<?php echo $row['abono_factura']; ?>&
            pagada=<?php echo $row['pagada']; ?>&
            id_vendedor=<?php echo $row['id_vendedor']; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            fecha_reg=<?php echo $row['fecha_reg']; ?>&
            dias_pago=<?php echo $days_overdue; ?>&
            total=<?php echo $total_factura; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            descuento_pago=<?php echo $row['descuento_pago']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-blue  ancho-fijo">Cobro/Tecnobaterias</a>
    </div>
<?php  } else { ?>
     <td>
    <div class="dropdown" align="center">
        <a href="pagar_facturas.php?
            id_factura=<?php echo $row['id_factura']; ?>&
            id_vendedor=<?php echo $row['id_vendedor']; ?>&
            zona=<?php echo $row['zona']; ?>&
            nro_factura=<?php echo $row['nro_factura']; ?>&
            vendedor=<?php echo $row['vendedor']; ?>&
            abono_factura=<?php echo $row['abono_factura']; ?>&
            id_cliente=<?php echo $row['id_cliente']; ?>&
            cedula=<?php echo $row['cedula']; ?>&
            direccion=<?php echo $row['direccion']; ?>&
            nombres=<?php echo $row['nombres']; ?>&
            nombre=<?php echo $row['vendedor']; ?>&
            abono_factura=<?php echo $row['abono_factura']; ?>&
            pagada=<?php echo $row['pagada']; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            fecha_reg=<?php echo $row['fecha_reg']; ?>&
            dias_pago=<?php echo $days_overdue; ?>&
            total=<?php echo $total_factura; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            descuento_pago=<?php echo $row['descuento_pago']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-blue  ancho-fijo">Cobro/Efectivo</a>
    </div>
<?php } ?>

<?php if ($row['id_cliente']== 674 or ($row['id_cliente']==955)) { ?>

<?php } elseif ($row['tipo'] === "TECNOBATERIAS") {?>
  
    <div class="dropdown" align="center">
        <a href="pagar_facturas_bolivares_tecnobaterias_validar.php?
            id_factura=<?php echo $row['id_factura']; ?>&
            zona=<?php echo $row['zona']; ?>&
            nro_factura=<?php echo $row['nro_factura']; ?>&
            vendedor=<?php echo $row['vendedor']; ?>&
            abono_factura=<?php echo $row['abono_factura']; ?>&
            id_cliente=<?php echo $row['id_cliente']; ?>&
            cedula=<?php echo $row['cedula']; ?>&
            direccion=<?php echo $row['direccion']; ?>&
            cedula_vendedor=<?php echo $row['cedula_vendedor']; ?>&
            celular_vendedor=<?php echo $row['celular_vendedor']; ?>&
            nombres=<?php echo $row['nombres']; ?>&
            nombre=<?php echo $row['vendedor']; ?>&
            abono_factura=<?php echo $row['abono_factura']; ?>&
            pagada=<?php echo $row['pagada']; ?>&
            id_vendedor=<?php echo $row['id_vendedor']; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            fecha_reg=<?php echo $row['fecha_reg']; ?>&
            dias_pago=<?php echo $days_overdue; ?>&
            total=<?php echo $total_bolivares ?? 0; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            descuento_pago=<?php echo $row['descuento_pago']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-blue  ancho-fijo">Bs/Tecnobaterias</a>
    </div>

<?php } elseif ($row['tipo'] === "CHINLLI") {?>
  
    <div class="dropdown" align="center">
        <a href="pagar_facturas_bolivares_chinlli_validar.php?
            id_factura=<?php echo $row['id_factura']; ?>&
            zona=<?php echo $row['zona']; ?>&
            nro_factura=<?php echo $row['nro_factura']; ?>&
            vendedor=<?php echo $row['vendedor']; ?>&
            abono_factura=<?php echo $row['abono_factura']; ?>&
            id_cliente=<?php echo $row['id_cliente']; ?>&
            cedula=<?php echo $row['cedula']; ?>&
            direccion=<?php echo $row['direccion']; ?>&
            cedula_vendedor=<?php echo $row['cedula_vendedor']; ?>&
            celular_vendedor=<?php echo $row['celular_vendedor']; ?>&
            nombres=<?php echo $row['nombres']; ?>&
            nombre=<?php echo $row['vendedor']; ?>&
            abono_factura=<?php echo $row['abono_factura']; ?>&
            pagada=<?php echo $row['pagada']; ?>&
            id_vendedor=<?php echo $row['id_vendedor']; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            fecha_reg=<?php echo $row['fecha_reg']; ?>&
            dias_pago=<?php echo $days_overdue; ?>&
            total=<?php echo $total_bolivares ?? 0; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            descuento_pago=<?php echo $row['descuento_pago']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-blue  ancho-fijo">Bs GRAN MAYOR</a>
    </div>    
<?php } else { ?>
<div class="dropdown" align="center">
 <a href="pagar_facturas_bolivares_validar.php?
        dolarOficial=<?php echo $_SESSION['dolarOficial']; ?>&
        total=<?php echo          $total_bolivares ?? 0 ; ?>&        
        abono_factura=<?php echo $row['abono_factura']; ?>&
        porcentaje=<?php echo $row['porcentaje']; ?>&
        id_factura=<?php echo $row['id_factura']; ?>&
        nro_factura=<?php echo $row['nro_factura']; ?>&
        dias_pago=<?php echo $days_overdue; ?>&
        vendedor=<?php echo $row['vendedor']; ?>&
        direccion=<?php echo $row['direccion']; ?>&
        abono_factura=<?php echo $row['abono_factura']; ?>&
        id_cliente=<?php echo $row['id_cliente']; ?>&
        dolarParalelo=<?php echo $dolarParalelo; ?>&
        dolarOficial=<?php echo $dolarOficial; ?>&
        cedula=<?php echo $row['cedula']; ?>&
        zona=<?php echo $row['zona']; ?>&
     
        pagada=<?php echo $row['pagada']; ?>&
        id_cliente=<?php echo $row['id_cliente']; ?>&
        descuento=<?php echo $row['descuento']; ?>&
        fecha_reg=<?php echo $row['fecha_reg']; ?>&
        descuento=<?php echo $row['descuento']; ?>&
        descuento_pago=<?php echo $row['descuento_pago']; ?>&
        total_desc=<?php echo $row['total']; ?>" class="button-style button-yellow  ancho-fijo">Cobro_Bolívares</a>
</div>
<div class="dropdown" align="center">
          <a href="pagar_facturas_binance_validar.php?dolarOficial=<?php echo $_SESSION['dolarOficial']; ?>&total=<?php echo $total_bolivares ?? 0; ?>&abono_factura=<?php echo $row['abono_factura']; ?>&id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&dias_pago=<?php echo $days_overdue; ?>&vendedor=<?php echo $row['vendedor']; ?>&direccion=<?php echo $row['direccion']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&dolarBinance=<?php echo $dolarBinance; ?>&cedula=<?php echo $row['cedula']; ?>&zona=<?php echo $row['zona']; ?>&pagada=<?php echo $row['pagada']; ?>&descuento=<?php echo $row['descuento']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&descuento_pago=<?php echo $row['descuento_pago']; ?>&total_desc=<?php echo $row['total']; ?>" class="button-style button-yellow  ancho-fijo">Cobro Binance</a> 
</div>
<?php } ?>

    
<div class="dropdown" align="center">
    <a href="pagar_facturas_zelle.php?
        id_factura=<?php echo $row['id_factura']; ?>&
        nro_factura=<?php echo $row['nro_factura']; ?>&
        vendedor=<?php echo $row['vendedor']; ?>&
        abono_factura=<?php echo $row['abono_factura']; ?>&
        id_cliente=<?php echo $row['id_cliente']; ?>&
        cedula=<?php echo $row['cedula']; ?>&
        zona=<?php echo $row['zona']; ?>&
        nombres=<?php echo $row['nombres']; ?>&
        nombre=<?php echo $row['vendedor']; ?>&
        abono_factura=<?php echo $row['abono_factura']; ?>&
        pagada=<?php echo $row['pagada']; ?>&
        id_vendedor=<?php echo $row['id_vendedor']; ?>&
        descuento=<?php echo $row['descuento']; ?>&
        fecha_reg=<?php echo $row['fecha_reg']; ?>&
        dias_pago=<?php echo $days_overdue; ?>&
            total=<?php echo $total_factura; ?>&
        descuento=<?php echo $row['descuento']; ?>&
        descuento_pago=<?php echo $row['descuento_pago']; ?>&
        total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-blue  ancho-fijo">Cobro Zelle</a>
</div>
<div class="dropdown" align="center">
    <a href="abono_factura_panama.php?
        id_factura=<?php echo $row['id_factura']; ?>&
        nro_factura=<?php echo $row['nro_factura']; ?>&
        id_cliente=<?php echo $row['id_cliente']; ?>&
        vendedor=<?php echo $row['vendedor']; ?>&
        dolarOficial=<?php echo $dolarOficial; ?>&
        nombre=<?php echo $row['vendedor']; ?>&
        abono_factura=<?php echo $row['abono_factura']; ?>&
        zona=<?php echo $row['zona']; ?>&
        cedula=<?php echo $row['cedula']; ?>&
        pagada=<?php echo $row['pagada']; ?>&
        id_vendedor=<?php echo $row['id_vendedor']; ?>&
        fecha_reg=<?php echo $row['fecha_reg']; ?>&
        dias_pago=<?php echo $days_overdue; ?>&
            total=<?php echo $total_factura; ?>&
        descuento=<?php echo $row['descuento']; ?>&
        descuento_pago=<?php echo $row['descuento_pago']; ?>&
        total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-blue  ancho-fijo">Cobro/Panama</a>
</div>
<div class="dropdown" align="center">
    <a href="pagos_factura_cobro.php?
        cedula=<?php echo $row['cedula_vendedor']; ?>&
        monto_a_entregar=<?php echo $row['total'] - $row['abono_factura']; ?>&
        nro_factura=<?php echo $row['nro_factura']; ?>&
        vendedor=<?php echo $_SESSION['vendedor'] ?? $vendedor; ?>&
        nombre=<?php echo $_SESSION['vendedor'] ?? $vendedor; ?>&
        nombres=<?php echo $row['nombres']; ?>&
        abono_factura=<?php echo $row['abono_factura']; ?>&
        id_vendedor=<?php echo $row['id_vendedor']; ?>&
        fecha_reg=<?php echo $row['fecha_reg']; ?>&
        dias_pago=<?php echo $days_overdue; ?>&
            total=<?php echo $total_factura; ?>&
        direccion=<?php echo $row['direccion']; ?>&
        telefono_vendedor=<?php echo $row['celular_vendedor']; ?>&
        celular_vendedor=<?php echo $row['celular_vendedor']; ?>&
        correo=<?php echo $row['correo'] ?? ''; ?>&
        comision=<?php echo $row['comision']; ?>&
        descuento=<?php echo $row['descuento']; ?>&
            total=<?php echo $total_factura; ?>&        
        descuento_pago=<?php echo $row['descuento_pago']; ?>&
        total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-green  ancho-fijo">Pasar_Cobrando</a>
</div>
<div class="dropdown" align="center">
    <a href="pagar_comision_2.php?
        id_factura=<?php echo $row['id_factura']; ?>&
        nro_factura=<?php echo $row['nro_factura']; ?>&
        vendedor=<?php echo $row['vendedor']; ?>&
        pagada=<?php echo $row['pagada']; ?>&
        comision_pagada=<?php echo $row['comision_pagada']; ?>&
        celular_vendedor=<?php echo $row['celular_vendedor']; ?>&
        nombres=<?php echo $row['nombres']; ?>&
        cedula_vendedor=<?php echo $row['cedula_vendedor']; ?>&
        id_vendedor=<?php echo $row['id_vendedor']; ?>&
        fecha_reg=<?php echo $row['fecha_reg']; ?>&
            total=<?php echo $total_factura; ?>&
        descuento=<?php echo $row['descuento']; ?>&
        total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-green  ancho-fijo">Comision/2%</a>
</div>
<div class="dropdown" align="center">
    <a href="reporte_visitas_general_cliente.php?id_cliente=<?php echo $row['id_cliente']; ?>" class="button-style button-green">Reporte Visitas</a>
</div>
 <td>
<?php if ($row['pagada'] <> 'SI') { ?>
    <div class="dropdown" align="center">
        <a href="abono_factura.php?
            id_factura=<?php echo $row['id_factura']; ?>&
            nro_factura=<?php echo $row['nro_factura']; ?>&
            id_cliente=<?php echo $row['id_cliente']; ?>&
            vendedor=<?php echo $row['vendedor']; ?>&
            nombre=<?php echo $row['vendedor']; ?>&
            abono_factura=<?php echo $row['abono_factura']; ?>&
            zona=<?php echo $row['zona']; ?>&
            cedula=<?php echo $row['cedula']; ?>&
            pagada=<?php echo $row['pagada']; ?>&
            dolarOficial=<?php echo $dolarOficial; ?>&
            id_vendedor=<?php echo $row['id_vendedor']; ?>&
            fecha_reg=<?php echo $row['fecha_reg']; ?>&
            dias_pago=<?php echo $days_overdue; ?>&
            total=<?php echo $total_factura; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            descuento_pago=<?php echo $row['descuento_pago']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-blue  ancho-fijo">Abono/Efectivo</a>
    </div>
    <div class="dropdown" align="center">
        <a href="abono_factura_zelle.php?
            id_factura=<?php echo $row['id_factura']; ?>&
            nro_factura=<?php echo $row['nro_factura']; ?>&
            vendedor=<?php echo $row['vendedor']; ?>&
            abono_factura=<?php echo $row['abono_factura']; ?>&
            zona=<?php echo $row['zona']; ?>&
            id_cliente=<?php echo $row['id_cliente']; ?>&
            cedula=<?php echo $row['cedula']; ?>&
            nombre=<?php echo $row['vendedor']; ?>&
            abono_factura=<?php echo $row['abono_factura']; ?>&
            pagada=<?php echo $row['pagada']; ?>&
            id_vendedor=<?php echo $row['id_vendedor']; ?>&
            fecha_reg=<?php echo $row['fecha_reg']; ?>&
            dias_pago=<?php echo $days_overdue; ?>&
            total=<?php echo $total_factura; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            descuento_pago=<?php echo $row['descuento_pago']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-blue  ancho-fijo">Abono/Zelle</a>
    </div>

    <?php if ($row['id_cliente']==674 or ($row['id_cliente']==955)) {
} else { ?>

    <div class="dropdown" align="center">
        <a href="abono_factura_bolivares.php?
            id_factura=<?php echo $row['id_factura']; ?>&
            id_cliente=<?php echo $row['id_cliente']; ?>&
            abono_factura=<?php echo $row['abono_factura']; ?>&
            nro_factura=<?php echo $row['nro_factura']; ?>&
            vendedor=<?php echo $row['vendedor']; ?>&
            dolarOficial=<?php echo $dolarOficial; ?>&
            nombre=<?php echo $row['vendedor']; ?>&
            pagada=<?php echo $row['pagada']; ?>&
            id_vendedor=<?php echo $row['id_vendedor']; ?>&
            fecha_reg=<?php echo $row['fecha_reg']; ?>&
            dias_pago=<?php echo $days_overdue; ?>&
            total=<?php echo $total_factura; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            descuento_pago=<?php echo $row['descuento_pago']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-yellow  ancho-fijo">Abono/Bolivares</a>
    </div>
    <div class="dropdown" align="center">
                        <a href="abono_factura_binance.php?id_factura=<?php echo $row['id_factura']; ?>&dolarBinance=<?php echo $dolarBinance; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $row['vendedor']; ?>&nombre=<?php echo $row['vendedor']; ?>&pagada=<?php echo $row['pagada']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&dias_pago=<?php echo $days_overdue; ?>&total=<?php echo $total_factura; ?>&descuento=<?php echo $row['descuento']; ?>&descuento_pago=<?php echo $row['descuento_pago']; ?>&total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-yellow  ancho-fijo">Abono Binance</a>
  </div>
    <?php } ?>

    <div class="dropdown" align="center">
        <a href="ver_abono_factura.php?
            id_factura=<?php echo $row['id_factura']; ?>&
            nro_factura=<?php echo $row['nro_factura']; ?>&
            porcentaje=<?php echo $row['porcentaje']; ?>&            
            abono_bolivares=<?php echo $row['abono_bolivares']; ?>&            
            vendedor=<?php echo $row['vendedor']; ?>&
            abono_factura=<?php echo $row['abono_factura']; ?>&
            zona=<?php echo $row['zona']; ?>&
            id_cliente=<?php echo $row['id_cliente']; ?>&
            cedula=<?php echo $row['cedula']; ?>&
            nombre=<?php echo $row['vendedor']; ?>&
            abono_factura=<?php echo $row['abono_factura']; ?>&
            nombres=<?php echo $row['nombres']; ?>&
            id_vendedor=<?php echo $row['id_vendedor']; ?>&
            fecha_reg=<?php echo $row['fecha_reg']; ?>&
            dias_pago=<?php echo $days_overdue; ?>&
            total=<?php echo $total_factura; ?>&
            descuento=<?php echo $row['descuento']; ?>&
            descuento_pago=<?php echo $row['descuento_pago']; ?>&
            total_desc=<?php echo $row['total_desc']; ?>" class="button-style button-blue ancho-fijo">Ver Abonos</a>
    </div>
<?php } ?>
<div class="dropdown" align="center">
<?php
if ($row['anulado'] === 'no') {
    $id_factura_anular = $row['id_factura'];
    $nro_factura = $row['nro_factura'];
    echo "<a href='#' onclick='Validar4($id_factura_anular, $nro_factura)' class='button-style button-blue ancho-fijo'>Anular Factura</a>";
}
?>

</div>
<!-- Dentro de la tabla de facturas pendientes de buscar_facturas_pendientes.php -->

    <a href="gestion_devoluciones_nc.php?nro_factura=<?php echo urlencode($row['nro_factura']); ?>" 
       class="btn btn-sm btn-outline-danger fw-bold mb-1 d-block text-center" 
       title="Procesar Devolución y Nota de Crédito">
        <i class="fa-solid fa-rotate-left me-1"></i> Devolución / NC
    </a>
    <?php
    // Verificar si esta factura tiene notas de crédito asociadas en tab_notas_credito
    $stmt_nc_check = $pdo_conn->prepare("SELECT nro_nota FROM tab_notas_credito WHERE nro_factura = ?");
    $stmt_nc_check->execute([$row['nro_factura']]);
    $notas_credito_asociadas = $stmt_nc_check->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($notas_credito_asociadas)) {
        foreach ($notas_credito_asociadas as $nc_item) {
            echo '<a href="ver_nota_credito.php?nro_nota=' . urlencode($nc_item['nro_nota']) . '" target="_blank" class="button-style button-blue ancho-fijo" style="background-color: #0284c7 !important; color: #fff !important; margin-top: 2px;" title="Ver Nota de Crédito"><i class="fa-solid fa-file-invoice me-1"></i> NC: ' . htmlspecialchars($nc_item['nro_nota']) . '</a>';
            echo '<a href="reversar_devolucion_nc.php?nro_nota=' . urlencode($nc_item['nro_nota']) . '" target="_blank" class="button-style button-blue ancho-fijo" style="background-color: #0284c7 !important; color: #fff !important; margin-top: 2px;" title="Reversar Nota de Crédito"><i class="fa-solid fa-file-invoice me-1"></i>Reversar NC: ' . htmlspecialchars($nc_item['nro_nota']) . '</a>';

        }
    }
    ?>

<TD>
                                <?php 
    $path = "https://www.one4cars.com/uploads/notas/" . $row['nro_factura'] . ".jpg";

    // Comprobación con caché (evita una petición HTTP por fila en cada carga)
    $existe = factura_firmada_existe($row['nro_factura']);

    if ($existe): ?>
        <a href="<?= $path ?>?v=<?= time() ?>" target="_blank"  target="_blank" class="button-style button-green ancho-fijo">Factura Firmada</a>
<?php endif; ?> 
<div class="dropdown" align="center">
    <a href="https://api.whatsapp.com/send?phone=<?php echo $row['celular']; ?>&text=SALUDOS,%20<?php echo $row['nombres']; ?>%20Fue%20recibido%20El%20pedido%20tomado%20por%20el%20vendedor%20<?php echo $row['vendedor']; ?>%20,%20fue%20facturado%20%20Satisfactoriamente%20con%20La%20Nota%20Numero%20<?php echo $row['nro_factura']; ?>%20por%20un%20monto%20de%20%20$<?php echo number_format($row['total_desc'], 2); ?>%20y%20será%20despachado%20de%20inmediato%20%20Muchas%20Gracias%20por%20su%20Compra." target="_blank" class="button-style button-green ancho-fijo">Pedido</a>
</div>
<div class="dropdown" align="center">
    <a href="https://api.whatsapp.com/send?phone=<?php echo $row['celular']; ?>&text=SALUDOS,%20<?php echo $row['nombres']; ?>%20Fue%20recibido%20El%20pago%20entregado%20al%20vendedor(a)%20<?php echo $row['vendedor']; ?>%20,%20por%20el%20%20pago%20de%20La%20Nota%20Numero%20<?php echo $row['nro_factura']; ?>%20por%20un%20monto%20de%20%20$<?php echo number_format($row['total_desc'], 2); ?>%20Muchas%20Gracias%20por%20su%20Pago." target="_blank" class="button-style button-green ancho-fijo">Pago</a>
</div>
<div class="dropdown" align="center">
    <a href="https://api.whatsapp.com/send?phone=<?php echo $row['celular']; ?>&text=SALUDOS,%20<?php echo $row['nombres']; ?>%20Fue%20Despachado%20El%20pedido%20tomado%20por%20el%20vendedor%20<?php echo $row['vendedor']; ?>%20Satisfactoriamente%20con%20La%20Nota%20Numero%20<?php echo $row['nro_factura']; ?>%20por%20un%20monto%20de%20%20$<?php echo number_format($row['total_desc'], 2); ?>%20Muchas%20Gracias%20por%20su%20Compra." target="_blank" class="button-style button-green ancho-fijo">Entrega</a>
</div>
<div class="dropdown" align="center">
    <a href="https://api.whatsapp.com/send?phone=<?php echo $row['celular']; ?>&text=Saludos%20Cordiales,%20<?php echo $row['nombres']; ?>%20Le%20Notificamos%20que%20la%20Nota%20<?php echo $row['nro_factura']; ?>%20por%20un%20monto%20de%20%20$<?php echo number_format($row['total_desc'], 2); ?>%20,%20esta%20llegando%20%20a%20su%20vencimiento%20%20Muchas%20Gracias%20por%20su%20Atenciòn." target="_blank" class="button-style button-green ancho-fijo">Vencimiento</a>
</div>
<div class="dropdown" align="center">
    <?php $mod_date = strtotime($row['fecha_reg'] . "+ 31 days"); ?>
    <a href="https://api.whatsapp.com/send?phone=<?php echo $row['celular']; ?>&text=Saludos%20Cordiales,%20*<?php echo $row['nombres']; ?>*%20Le%20Notificamos%20que%20la%20Nota%20*<?php echo $row['nro_factura']; ?>*%20por%20un%20monto%20de%20%20*$<?php echo number_format($row['total_desc'] / ($row['total'] > 0 ? $row['total'] : 1), 2); ?>*%20,que%20presenta%20*<?php echo $days_overdue; ?>%20dias*%20de%20su%20%20emision%20esta%20%20próximo%20a%20llegar%20al%20limite%20para%20poder%20disfrutar%20de%20su%20Descuento,%20la%20fecha%20limite%20para%20pagar%20la%20factura%20es%20*<?php echo date("d-m-Y", $mod_date); ?>*%20eldescuento%20es%20del%20*30%%20 %20y%20el%20monto%20a%20pagar%20en divisas%20antes%20de%20esa%20fecha%20es%20*$<?php echo number_format($row['total_desc'], 2); ?>*,%20%20%20*Aproveche%20y%20no%20pierda%20su%20Descuento*." target="_blank" class="button-link-orange button-style button-green  ancho-fijo">Perdida Descuento</a>
</div>
<div class="dropdown" align="center">
    <a href="https://api.whatsapp.com/send?phone=<?php echo $row['celular']; ?>&text=Saludos%20Cordiales,%20<?php echo $row['nombres']; ?>%20Le%20Notificamos%20que%20la%20Nota%20<?php echo $row['nro_factura']; ?>%20por%20un%20monto%20de%20%20$<?php echo number_format(($row['total'] > 0 ? $row['total'] / $row['total'] : 1) - $row['abono_factura'], 2); ?>%20,%20presenta%20<?php echo $days_overdue; ?>%20dias%20de%20su%20%20emision%20y%20debe%20%20ser%20cancelada,%20agradecido%20de%20antemano%20por%20colaboracion%20,grgracias%20por%20su%20Atenciòn." target="_blank" class="button-link-red button-style button-green ancho-fijo">Atraso</a>
</div>
    <script>
        function Validar4(id_factura_anular, nro_factura) {
            if (confirm("¿Estás seguro de que quieres anular la factura " + nro_factura + "?")) {
                window.location.href = 'anular_factura.php?id_factura=' + id_factura_anular + '&nro_factura=' + nro_factura;
            }
        }
    </script>

<?php   
}}
require_once('coneccion/conexion2.php');





 ?>

<script>

// Anular factura
function Validar4(id_factura, nro_factura, id_cliente)
{

$.confirm({
title: 'Mensaje',
content: '¿Confirma en anular <br/> la factura nro. '+nro_factura+'?',
animation: 'scale',
closeAnimation: 'zoom',
buttons: {
    confirm: {
        text: 'Si',
        btnClass: 'btn-orange',

           action: function(){

           window.location.href="anular_factura_validar.php?id_factura="+id_factura+"&id_cliente="+id_cliente;           
             
           } // action: function(){

    }, // confirm: {

    cancelar: function(){
              
    } // cancelar: function()
    
  } // buttons
  
}); // $.confirm

}

</script>

<?php 

    if ( isset($_SESSION['factura_guardada']) && $_SESSION['factura_guardada'] == "si" ) {

        unset($_SESSION['factura_guardada']);
        unset($_SESSION['descuento']);

        echo "<script>

        $.confirm({
        title: 'Mensaje',
        content: '<span style=color:green>Datos guardado con éxito.</span>',
        autoClose: 'Cerrar|3000',
        buttons: {
            Cerrar: function () {
            
            }
        }
        
        });</script>";

    }

?>

<?php 

    if ( isset($_SESSION['factura_anulada']) && $_SESSION['factura_anulada'] == "si" ) {

        unset($_SESSION['factura_anulada']);
        
        echo "<script>

        $.confirm({
        title: 'Mensaje',
        content: '<span style=color:green>Factura anulado con éxito.</span>',
        autoClose: 'Cerrar|3000',
        buttons: {
            Cerrar: function () {
            
            }
        }

        
        });</script>";

    }

?>


  </div>
</div>
<div class="form-horizontal">

  <div class="form-group">

    <div class="usuario3">

    </div>

  </div> <!-- class="form-group" -->  

</div>
</body>
</html>

