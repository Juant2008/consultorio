<?php 
require("coneccion/connection.php");
session_start();

define("NRO_REGISTROS",200);
require_once('coneccion/conexion.php');

// Si se cerro la sesión por otro lado

/*
Nota:
echo $_SESSION['productos2'][1]['id_producto'];
exit();
*/


$bomba_gas='NO';
$rolinera='NO';
$polea='NO';
$correa='NO';
$total_reng=0;
if(isset($_GET['id_factura'])){

	$id_factura=$_GET['id_factura'];	
	$nro_factura=$_GET['nro_factura'];
	$fecha_reg=$_GET['fecha_reg'];
	$total=$_GET['total'];
	$celular=$_GET['celular'];
	$telefono=$_GET['telefono'];
	$nombres=$_GET['nombres'];
	$descuento=$_GET['descuento'];	
	$id_cliente=$_GET['id_cliente'];	
	$direccion=$_GET['direccion'];	
	$total_desc=$_GET['total_desc'];
	$nombre=$_GET['vendedor'];
	$total=$_GET['total'];
	$cedula=$_GET['cedula'];	
	$zona=$_GET['zona'];	
	$volumen=0;
  $peso=0;
	$_SESSION['nombres']=$_GET['nombres'];
	$_SESSION['id_factura_rep']=$id_factura;
	$_SESSION['nro_factura_rep']=$nro_factura;
	$_SESSION['fecha_reg_rep']=$fecha_reg;
	$_SESSION['total']=$total;
	$_SESSION['celular']=$celular;
	$_SESSION['telefono']=$telefono;	
	$_SESSION['id_cliente']=$id_cliente;	
	$_SESSION['nombres']=$_GET['nombres'];
	$_SESSION['descuento_rep']=$descuento;
	$_SESSION['total_desc']=$total_desc;
	$_SESSION['total']=$total;	
	$_SESSION['nombre']=$nombre;
	$_SESSION['direccion']=$direccion;
	$_SESSION['cedula']=$cedula;
	$_SESSION['zona']=$zona;
	$sql="SELECT *,tab_facturas_reng.id_fact_reng, tab_facturas_reng.id_factura, ";
  	$sql.="tab_facturas_reng.nro_reglon, tab_facturas_reng.id_producto,tab_facturas_reng.porcentaje, ";
  	$sql.="tab_productos.producto, tab_productos.tipo, tab_productos.descripcion,tab_facturas.nro_factura, ";
  	$sql.="tab_facturas_reng.cantidad, tab_facturas_reng.precio_unitario,tab_facturas.abono_factura,tab_facturas.vendedor, ";
  	$sql.="tab_facturas_reng.precio_total FROM tab_productos ";
    $sql.="INNER JOIN tab_facturas_reng ON (tab_productos.id_producto = tab_facturas_reng.id_producto) ";
 
    $sql.="INNER JOIN tab_facturas ON (tab_facturas.id_factura = tab_facturas_reng.id_factura) ";    
	  $sql.="WHERE (tab_facturas_reng.id_factura = '".$id_factura."') ";
	  $sql.="ORDER BY tab_facturas_reng.tipo,tab_facturas_reng.producto";

	$row = $mysqli->query($sql);
	//$fila = $row->fetch_assoc();

	$total_renglones=$row->num_rows;
	$_SESSION['total_renglones_rep']=$total_renglones;

	//$fila['precio_unitario']

	if($total_renglones!=0){

		$i=0;
		while ($fila = $row->fetch_assoc()) { 	

			$i++;
			$_SESSION['productos2'][$i]=array(

				"cantidad" => $fila['cantidad'],
				"producto" => $fila['producto'],
				"descripcion" => $fila['descripcion'],
				"equivalencia" => $fila['equivalencia'],				
				"precio" => $fila['precio_unitario'],
				"volumen_total"  => $fila['volumen_total'],
				"abono_factura"  => $fila['abono_factura'],
				"peso_total"  => $fila['peso_total'],	
				"tipo"  => $fila['tipo'],									
				"vendedor"  => $fila['vendedor'],	
				"porcentaje"  => $fila['porcentaje'],									
				"orden"  => $i

			);	

		} // for($i=0;$i<$_SESSION['total_productos'];$i++)

	}else{ // if($total_renglones1=0)

		echo "Factura no tiene productos";
		exit();

	} // if($total_renglones1=0)

} // if(isset($_GET['id_factura']))



// Tabla monedas
$sql2="SELECT moneda FROM tab_monedas ORDER BY id_moneda";
$query2 = $mysqli->query($sql2);
$combobit2="<option value='Seleccione'>Seleccione</option>";
while ($row2=$query2->fetch_assoc()) { 

  $combobit2.=" <option value='".$row2['moneda']."'>".$row2['moneda']."</option>"; 
 
}
// --- INICIO LÓGICA QR EXTRAÍDA ---
$usuario_cliente_qr = ''; 
$sql_cliente_qr = "SELECT usuario FROM tab_clientes WHERE id_cliente = '" . $id_cliente . "'";
$query_cliente_qr = $mysqli->query($sql_cliente_qr);

if ($query_cliente_qr && $query_cliente_qr->num_rows > 0) {
    $fila_cliente_qr = $query_cliente_qr->fetch_assoc();
    $usuario_cliente_qr = $fila_cliente_qr['usuario'] ?? '';
}

$dominio_base = "https://www.one4cars.com/";
$qr_data_redireccion = $dominio_base . $usuario_cliente_qr;
$qr_generator_url = 'generate_qr.php?data=' . urlencode($qr_data_redireccion);
// --- FIN LÓGICA QR ---
?>
<!DOCTYPE html>
<html>
<head>

<meta charset="utf-8">
<title> - GUIA DE DESPACHO Nº <?php echo  $_GET['nro_factura'];echo  " ";echo  $_GET['nombres']   ?> </title>

<link rel="stylesheet" href="demo/libs/bundled.css">
<script src="demo/libs/bundled.js"></script>
<script src="js/jquery-latest.js"></script>
<link rel="stylesheet" type="text/css" href="css/jquery-confirm.css"/>
<script type="text/javascript" src="js/jquery-confirm.js"></script>

<link rel="stylesheet" type="text/css" href="bootstrap/css/bootstrap.min.css">
<script src="bootstrap/js/bootstrap.min.js"></script>
<link rel="stylesheet" href="fonts/style.css">

<link rel="shortcut icon" href="imagen/avatar.png" />
<meta name="viewport" content="width=1024, user-scalable=yes">

<style type="text/css">
  body { font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #eef1f5; color: #333; }
  .container { background: #fff; padding: 40px; border-radius: 8px; box-shadow: 0 2px 15px rgba(0,0,0,0.08); margin-top: 30px; margin-bottom: 30px; max-width: 1000px; }
  
  /* Header */
  .invoice-header-top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 40px; border-bottom: 2px solid #f0f0f0; padding-bottom: 20px; }
  .invoice-logo img { height: 50px }
  .invoice-meta { text-align: right; }
  .invoice-meta h2 { margin: 0 0 5px; color: #2c3e50; font-weight: 800; font-size: 24px; text-transform: uppercase; letter-spacing: 1px; }
  .invoice-meta h4 { margin: 2px 0; color: #7f8c8d; font-size: 14px; font-weight: 500; }
  
  /* Client Info */
  .client-section { display: flex; justify-content: space-between; background: #f8f9fa; padding: 25px; border-radius: 6px; margin-bottom: 30px; border: 1px solid #e9ecef; }
  .client-col { width: 48%; }
  .client-col h5 { color: #007bff; font-weight: 700; margin-top: 0; margin-bottom: 15px; text-transform: uppercase; font-size: 13px; letter-spacing: 0.5px; border-bottom: 1px solid #dee2e6; padding-bottom: 8px; }
  .info-row { display: flex; margin-bottom: 8px; font-size: 14px; }
  .info-label { font-weight: 600; color: #555; width: 100px; flex-shrink: 0; }
  .info-value { color: #000; font-weight: 500; }

  /* Table */
  .table-invoice { width: 100%; margin-bottom: 30px; border-collapse: collapse; }
  .table-invoice thead th { background-color: #2c3e50; color: #fff; padding: 12px 15px; text-align: left; font-weight: 600; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; }
  .table-invoice tbody td { padding: 12px 15px; border-bottom: 1px solid #eee; font-size: 14px; color: #555; vertical-align: middle; }
  .table-invoice tbody tr:nth-child(even) { background-color: #f9f9f9; }
  .text-right { text-align: right !important; }
  .text-center { text-align: center !important; }
  .qty-badge { background: #e9ecef; padding: 4px 10px; border-radius: 12px; font-weight: bold; font-size: 12px; }

  /* Totals */
  .totals-container { display: flex; justify-content: flex-end; margin-bottom: 40px; }
  .totals-box { width: 350px; background: #f8f9fa; padding: 20px; border-radius: 6px; border: 1px solid #e9ecef; }
  .total-row { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 15px; }
  .total-row.final { border-top: 2px solid #dee2e6; padding-top: 10px; margin-top: 10px; font-size: 18px; font-weight: 800; color: #2c3e50; }
  .total-label { color: #666; }
  .total-value { font-weight: 700; color: #333; }

  /* Info Cards */
  .info-card { border-left: 4px solid; padding: 15px 20px; margin-bottom: 20px; background: #fff; box-shadow: 0 2px 5px rgba(0,0,0,0.05); border-radius: 0 4px 4px 0; }
  .info-card.payment { border-color: #28a745; background-color: #fafffb; }
  .info-card.warranty { border-color: #17a2b8; background-color: #f0fcff; }
  .info-card.quote { border-color: #ffc107; background-color: #fffdf5; text-align: center; font-style: italic; }
  .info-card-title { font-weight: 700; margin-bottom: 8px; font-size: 15px; text-transform: uppercase; }
  .info-card.payment .info-card-title { color: #28a745; }
  .info-card.warranty .info-card-title { color: #17a2b8; }
  .info-card.quote .info-card-title { color: #d39e00; }

@media print {
    .no-print, #menu, #volver, #Imprimir, #formulario_moneda, .btn-regresar {
        display: none !important;
    }
    body { background: #fff; font-size: 12px; }
    .container { box-shadow: none; padding: 0; margin: 0; max-width: 100%; width: 100%; }
    .client-section, .totals-box, .info-card { background-color: #fff !important; border: 1px solid #ddd !important; }
    .table-invoice thead th { background-color: #eee !important; color: #000 !important; border-bottom: 2px solid #000; }
    a { text-decoration: none; color: #000; }
}

  .button-bar {
    position: -webkit-sticky; /* For Safari */
    position: sticky;
    bottom: 0;
    background-color: rgba(255, 255, 255, 0.95);
    padding: 10px 0;
    border-top: 1px solid #e0e0e0;
    box-shadow: 0 -2px 8px rgba(0,0,0,0.1);
    z-index: 1000;
  }

  @media (max-width: 767.98px) {
    .button-bar .btn {
      width: 90%;
      margin: 5px auto !important;
    }
  }
</style>
<style>
  body { 
    background-color: #525659; /* Fondo gris oscuro tipo visor de PDF */
    margin: 0; 
    padding: 20px;
  }

  /* Contenedor principal: Simula la hoja de papel */
  .container { 
    background: #fff !important; 
    width: 21cm; /* Ancho estándar A4 */
    min-height: 27.9cm; 
    margin: 0 auto; 
    padding: 1.5cm; 
    box-shadow: 0 0 10px rgba(0,0,0,0.5); /* Sombra para resaltar la "hoja" */
    box-sizing: border-box;
    position: relative;
  }

  /* Tabla y textos */
  table { width: 100%; border-collapse: collapse; }
  th { background-color: #f2f2f2 !important; color: #000 !important; }
  
  /* Ajustes para Impresión */
  @media print {
    body { background: none; padding: 0; }
    .container { 
        width: 100%; 
        box-shadow: none; 
        margin: 0; 
        padding: 0; 
    }
    .no-print { display: none !important; }
  }
</style>
<script>
function printe(){
  //desaparece el boton
  document.getElementById("menu").style.display='none';
  document.getElementById("volver").style.display='none';
  document.getElementById("Imprimir").style.display='none';
  document.getElementById("formulario_moneda").style.display='none';
  //se imprime la pagina
  window.print();
  //reaparece el boton
  document.getElementById("menu").style.display='inline';
  document.getElementById("volver").style.display='inline';
  document.getElementById("Imprimir").style.display='inline';
  document.getElementById("formulario_moneda").style.display='inline';

}
</script>

</head>

<body>

<div class="container">

<br/>

<div>

<div class="invoice-header-top">
    <div class="invoice-logo">
        <img src='imagen/imgSevenCorp1.png' alt='logo SevenCorp'>
    </div>

    <div class="invoice-meta">
        <h2>Guía de Despacho</h2>
        <h4>Nro: <span class="highlight"><?php echo htmlspecialchars($nro_factura); ?></span></h4>
        <h4>Fecha: <?php echo htmlspecialchars($fecha_reg); ?></h4>
    </div>

</div>
<div class="no-print text-center my-4">
    <button onclick="window.print();" class="btn btn-primary">
        <i class="fas fa-print"></i> Imprimir Factura
    </button>
<div class="client-section">
    <div class="client-col">
        <h5>Datos del Cliente</h5>
        <div class="info-row">
            <span class="info-label">Cliente:</span>
            <span class="info-value"><?php echo htmlspecialchars($_GET['nombres']); ?></span>
        </div>
        <div class="info-row">
            <span class="info-label">Cédula/Rif:</span>
            <span class="info-value"><?php echo htmlspecialchars($_GET['cedula']); ?></span>
        </div>
        <div class="info-row">
            <span class="info-label">Teléfono:</span>
            <span class="info-value"><?php echo htmlspecialchars($_SESSION['telefono']); ?> <?php if (!empty($_GET['celular'])) echo " / " . htmlspecialchars($_GET['celular']); ?></span>
        </div>
    </div>
    <div style="position: absolute; top: 10px; right: 20px; text-align: center;">
    <img src="<?php echo $qr_generator_url; ?>" style="width: 90px; height: 90px; border: 1px solid #ccc;">
    <p style="font-size: 9px; margin: 0;">Perfil Cliente</p>
</div>
    <div class="client-col">
        <h5>Información de Envío</h5>
        <?php if (!empty($_GET['direccion'])): ?>
        <div class="info-row">
            <span class="info-label">Dirección:</span>
            <span class="info-value"><?php echo htmlspecialchars($_GET['direccion']); ?></span>
        </div>
        <?php endif; ?>
        <?php if (!empty($_SESSION['zona'])): ?>
        <div class="info-row">
            <span class="info-label">Zona:</span>
            <span class="info-value"><?php echo htmlspecialchars($_SESSION['zona']); ?></span>
        </div>
        <?php endif; ?>
        <div class="info-row">
            <span class="info-label">Vendedor:</span>
            <span class="info-value"><?php echo htmlspecialchars($_GET['nombre']); ?></span>
        </div>
    </div>
</div>


</div>

<div class="table-responsive">

<?php if(isset($_SESSION['productos2'])) { ?>

<form id="formulario_renglones" method="post" action="crear_factura.php">

<table class="table-invoice">

  <thead>
	<tr>
	  <th width='5%'>Nro.</th>
	  <th width='15%'>Producto</th>
	  <th width='45%'>Descripción</th>
	  <th width='10%' class="text-center">Cant.</th>
	  <th width='12%' class="text-right">Prec/Unit</th>
	  <th width='13%' class="text-right">Total</th>
	</tr>
  </thead>

  <tbody id='table-body'>
	
<?php

	//$totalprice=0;
	$nro_reng2=0;
	$cantidad2=0;
	
	for($i=0;$i<$total_renglones;$i++){

		$nro_reng2++;
		$nro_reglon=$nro_reng2;
		
		//$subtotal=$_SESSION['productos2'][$nro_reglon]['cantidad']*$_SESSION['productos2'][$nro_reglon]['precio'];
		//$totalprice+=$subtotal;
if ($_SESSION['productos2'][$nro_reglon]['producto']=="E2068" or $_SESSION['productos2'][$nro_reglon]['producto']=="E2069" or $_SESSION['productos2'][$nro_reglon]['producto']=="E2157" or $_SESSION['productos2'][$nro_reglon]['producto']=="e8012" or  $_SESSION['productos2'][$nro_reglon]['producto']=="23220-21132" ) {
$bomba_gas='SI';
}
if ($_SESSION['productos2'][$nro_reglon]['tipo']=="ROLINERA" or $_SESSION['productos2'][$nro_reglon]['tipo']=="POLEA") {
$rolinera="SI";
}
if ( $_SESSION['productos2'][$nro_reglon]['tipo']=="CORREA") {
$correa="SI";
}
		$cantidad2+=$_SESSION['productos2'][$nro_reglon]['cantidad'];
$descripcion=$_SESSION['productos2'][$nro_reglon]['descripcion'];

?>

	<tr class='table-row'>
		<td><?php echo $_SESSION['productos2'][$nro_reglon]['orden'] ?></td>
		<td><b><?php echo $_SESSION['productos2'][$nro_reglon]['producto'] ?></b></td>
		<td><?php echo substr($descripcion, 0, 64) ?></td>
		<td class="text-center"><span class="qty-badge"><?php echo $_SESSION['productos2'][$nro_reglon]['cantidad'] ?></span></td>
		<td class="text-right"><?php echo number_format($_SESSION['productos2'][$nro_reglon]['precio']/$_SESSION['productos2'][$nro_reglon]['porcentaje'],2,',','.') ?></td>
		<td class="text-right"><?php echo number_format($_SESSION['productos2'][$nro_reglon]['cantidad']*$_SESSION['productos2'][$nro_reglon]['precio']/$_SESSION['productos2'][$nro_reglon]['porcentaje'],2,',','.'); ?></td>

<?php $total_reng=$total_reng+($_SESSION['productos2'][$nro_reglon]['cantidad']*$_SESSION['productos2'][$nro_reglon]['precio']/$_SESSION['productos2'][$nro_reglon]['porcentaje']); ?>
<?php
$volumen=$volumen+$_SESSION['productos2'][$nro_reglon]['volumen_total'];
$peso=$peso+$_SESSION['productos2'][$nro_reglon]['peso_total'];
	} // for($i=0;$i<$_SESSION['total_productos'];$i++)

	//$_SESSION['totalprice']=$totalprice;

?>

  </tbody>
</table>

<div class="totals-container">
    <div class="totals-box">
        <div class="total-row">
            <span class="total-label">Sub-Total:</span>
            <span class="total-value"><?php echo number_format($total_reng,2); ?></span>
        </div>
        <div class="total-row">
            <span class="total-label">Descuento:</span>
            <span class="total-value"><?php echo $_SESSION['productos2'][$nro_reglon]['abono_factura']; ?></span>
        </div>
        <div class="total-row final">
            <span class="total-label">Total:</span>
            <span class="total-value">
                <?php if (($total_reng-$_SESSION['productos2'][$nro_reglon]['abono_factura'])==0) {
                    echo number_format(($_SESSION['total']-$_SESSION['productos2'][$nro_reglon]['abono_factura'])/$_SESSION['productos2'][$nro_reglon]['porcentaje'],2,',','.');
                } else {
                    echo number_format(($total_reng-$_SESSION['productos2'][$nro_reglon]['abono_factura']),2);
                } ?>
            </span>
        </div>
        <div class="total-row" style="margin-top: 15px; font-size: 13px;">
            <span class="total-label">Nro. de Productos:</span>
            <span class="total-value"><?php echo number_format($cantidad2,0,',','.'); ?></span>
        </div>
    </div>
</div>
<?php 
if ($_SESSION['total_desc']>300) {
$promocion="SI";}
$mod_date = strtotime($fecha_reg."+ 31 days");
$fechaActual=date("Y-m-d");
      $datetime1 = date_create($fecha_reg);
      $datetime2 = date_create($fechaActual);
      $contador = date_diff($datetime1, $datetime2);
      $differenceFormat = '%a';
      $dias_pago= $contador->format($differenceFormat); 
 if( $dias_pago > 12545) {?>
 <table class="table table-bordered">
<tr>
	<td><font size="5px" align="left">El monto a pagar en  <b> <b>Divisas,</b>  

		<?php if ($_SESSION['total']/$_SESSION['productos2'][$nro_reglon]['porcentaje']-$_SESSION['productos2'][$nro_reglon]['abono_factura']=0) {?>
<br> será <b><?php echo number_format($_SESSION['total']/$_SESSION['productos2'][$nro_reglon]['porcentaje'],2); ?></font>
		<?php }else{ ?>
	<br> será <b><?php echo number_format($_SESSION['total']/$_SESSION['productos2'][$nro_reglon]['porcentaje']-$_SESSION['productos2'][$nro_reglon]['abono_factura'],2); ?></font>
<?php 	} ?>
</form>
</tr>
</table>
 <table class="table table-bordered">
<tr>

	<td><b><font size="4px" align="left">Su acceso a nuestra pagina https://www.one4cars.com esta habilitado, ingrese en el area Comercios con su usuario :</b> <?php echo " "; echo"y su clave privada de acceso, recuerde que en cuanto a Garantia, Precio y Calidad, Tenemos la mejor Oferta";; ?>

</form>


<tr>

	<td><b>Volumen:</b> <?php echo number_format($volumen,6,',','.');echo" "; echo"pies cubicos";; ?>
	<br><b>Peso:</b> <?php echo number_format($peso,4,',','.');echo" "; echo"kilos"; ?>	
</form>
</tr>
</table>
<?php 

 }else{?>

<div class="info-card payment">
    <p class="info-card-title">Información de Pago</p>
    <p>
        Si el Pago lo va a realizar en Bolívares el Monto es:
        <b><?php echo number_format($total_reng-$_SESSION['productos2'][$nro_reglon]['abono_factura'], 2); ?> $ x Cotización BCV</b>
    </p>
    <p>
        Si el Pago lo va a realizar en Divisas y antes de la fecha:
        <b><?php echo date("d-m-Y", $mod_date); ?></b>,
        la nota tendrá un <b><?php ECHO (1-$_SESSION['productos2'][$nro_reglon]['porcentaje'])*100?>%</b> de descuento y el monto a pagar será:
        <b><?php echo number_format($total_reng*$_SESSION['productos2'][$nro_reglon]['porcentaje'] - ($_SESSION['productos2'][$nro_reglon]['abono_factura'] ?? 0), 2); ?> $</b>
    </p>
</div>

<div class="info-card warranty">
    <p class="info-card-title">Información de Garantía</p>
    <?php if ($bomba_gas=='SI') {?>
        <p>
            <b>Importante:</b> Todos nuestros productos disfrutan de una garantía de fábrica. En el caso de las bombas de gasolina, si no son conectadas con la polaridad correcta, pueden quemarse en su instalación. Este tipo de fallas provocadas por la práctica equivocada no gozan de garantía.
        </p>
    <?php } ?>
    <?php if ($correa=='SI') {?>
        <p>
          </b>  Correas: Todas nuestras Correas son fabricadas en <b>EPDM</b>, el material que usan las mejores marcas.
        </p>
    <?php } ?>
    <?php if ($rolinera=='SI' or $polea=="SI") {?>
        <p>
            Rodamientos y Poleas:</b> Todos nuestros Rodamientos Y Poleas contienen Grasa <b>SHELL GADUS S3 V220C 2</b>, ofreciendo un excelente rendimiento frente a la oxidación a altas temperaturas, así como otros aditivos que mejoran sus propiedades anti-oxidantes, anti-desgaste y anti-corrosión.
        </p>
    <?php } ?>

</div>
<?php 	
$vector = array(
1 => "¡Imagina la satisfacción de cerrar un gran negocio! Sentirás una oleada de energía que te motivará a seguir adelante y alcanzar aún más metas.",
2 => "Acepta que no siempre tienes la razón, la humildad te permite aprender de otros y mejorar tu perspectiva. ",
3 => "Agradece a tus clientes. Su confianza y preferencia son la base de tu éxito. Demuestra tu agradecimiento con un servicio excepcional y una atención personalizada.",
4 => "Alcanzar tus metas de ventas te genera satisfacción personal y te impulsa a seguir creciendo.",
5 => "Aprende cosas nuevas y sal de tu rutina. La curiosidad y el aprendizaje te ayudan a mantenerte activo y a generar satisfacción.",
6 => "Aprende de los mejores. Rodéate de personas exitosas, busca mentores que te inspiren y aprende de sus experiencias y conocimientos.",
7 => "Aprende de tus errores, cada error es una oportunidad para mejorar y hacer las cosas de manera más efectiva. ",
8 => "Aprender no solo te enriquece a ti, sino que también te permite compartir tu conocimiento y contribuir al mundo. ",
9 => "Ayuda a los demás sin esperar nada a cambio. Dar desinteresadamente te hace sentir bien y te llena de satisfacción, generando un círculo virtuoso de positividad.",
10 => "Ayudar a tus compañeros a alcanzar sus objetivos también te beneficia. Compartir tu conocimiento y experiencia te hace sentir bien y te llena de satisfacción.",
11 => "Busca la retroalimentación de tus clientes y colegas. ",
12 => "Busca oportunidades para aprender nuevas habilidades y conocimientos. ",
13 => "Cada NO es una oportunidad para aprender y crecer. No te desanimes, analiza tus errores, toma impulso y continúa hacia adelante.",
14 => "Cada cliente satisfecho es una inyección de motivación. Tu trabajo tiene un impacto real en la vida de las personas, y eso te llena de positividad.",
15 => "Cada interacción con un cliente es una oportunidad para brillar. Demuestra tu talento, conecta con sus necesidades y crea una experiencia memorable.",
16 => "Cada interacción con un cliente es una oportunidad para crear una conexión duradera. Construye relaciones de confianza y fideliza a tus clientes.",
17 => "Cada nuevo reto es una aventura emocionante. Salir de tu zona de confort te llena de adrenalina y te ayuda a descubrir tu verdadero potencial.",
18 => "Celebra cada logro, por pequeño que sea. El reconocimiento te motivará a seguir adelante y alcanzar objetivos aún más grandes.",
19 => "Celebrar tus logros es importante. Disfruta de tus éxitos, por pequeños que sean, y libera energía que te impulse a seguir cosechando triunfos.",
20 => "Comparte tu conocimiento con otros, la enseñanza es una forma de aprender y de fortalecer el aprendizaje mutuo.",
21 => "Comparte tu éxito. Ayuda a otros a crecer, comparte tus estrategias con tus compañeros y celebra juntos los logros del equipo.",
22 => "Concéntrate en el presente y disfruta de cada momento. Vivir con atención plena te ayuda a apreciar las pequeñas cosas y a aumentar tu bienestar.",
23 => "Conciliar tu vida personal y profesional es fundamental para tu bienestar. Tener un equilibrio entre tu trabajo y tu vida personal te permite disfrutar al máximo de ambos.",
24 => "Confía en tu equipo. En ONE4CARS, no estás solo. Tienes el apoyo de tus compañeros, de tus líderes y de toda la empresa para ayudarte a alcanzar tus objetivos.",
25 => "Confía en tu intuición. Tu instinto te puede guiar hacia el éxito. Sigue tu voz interior y siente la satisfacción de tomar las decisiones correctas.",
26 => "Crea un plan de acción para alcanzar tus metas de ventas. ",
27 => "Cree en ti mismo y en tu capacidad para alcanzar tus metas. ",
28 => "Cuida tu salud física y mental. Dormir bien, comer sano y hacer ejercicio te ayudan a mantenerte en equilibrio y a producir energía de forma natural.",
29 => "Deja huella en el mundo de las ventas. Sé un vendedor ONE4CARS excepcional, un ejemplo a seguir por tus compañeros y un referente en la industria.",
30 => "Deja un legado. Inspira a las nuevas generaciones de vendedores, transmite tu pasión por los autos y contribuye a construir un futuro mejor para ONE4CARS.",
31 => "Deja una huella imborrable en tus clientes. Ofrece una experiencia excepcional, crea relaciones duraderas y genera un impacto positivo en sus vidas.",
32 => "Desarrolla habilidades de comunicación y persuasión. ",
33 => "Desarrolla tu inteligencia emocional. Comprende las necesidades de tus clientes y conecta con ellos a un nivel más profundo.",
34 => "Diviértete en el proceso. Vender no tiene que ser solo trabajo, disfruta de la interacción con tus clientes, de los logros alcanzados y del camino hacia el éxito.",
35 => "El aprendizaje es un viaje sin fin, disfruta del camino y de las nuevas perspectivas que se abren en cada etapa. ",
36 => "El cambio es inevitable, aceptarlo te permite adaptarte y aprovechar las nuevas oportunidades que se presentan. ",
37 => "El cambio puede ser desafiante, pero también puede ser gratificante, enfócate en los beneficios que el cambio puede traer a tu vida.",
38 => "El cambio puede ser una fuente de innovación y crecimiento, ábrete a nuevas posibilidades y explora nuevos caminos.",
39 => "El conocimiento es poder. Mantente actualizado sobre las últimas tendencias del mercado automovilístico, las características de los autos y las necesidades de tus clientes.",
40 => "El equilibrio es fundamental para tu bienestar. Cuida tu salud física y mental, dedica tiempo a tu familia y amigos y disfruta de la vida al máximo.",
41 => "El éxito no es un destino, es un camino. Disfruta del viaje, aprende de cada experiencia y vive cada día con pasión por las ventas.",
42 => "El éxito no tiene límites. Sigue aprendiendo, creciendo y desafiándote a ti mismo, y alcanzarás metas que jamás imaginaste.",
43 => "El futuro es tuyo. Construye tu propio camino hacia el éxito, define tus metas, crea un plan de acción y trabaja duro para alcanzarlas.",
44 => "El optimismo te ayuda a superar los desafíos. Mantén una actitud positiva, enfócate en las soluciones y enfrenta cada dificultad con esperanza y determinación.",
45 => "El trabajo en equipo en ONE4CARS es contagioso. La colaboración y el apoyo mutuo generan un ambiente positivo que libera alegría y aumenta la productividad.",
46 => "El trabajo en equipo es fundamental para el éxito. Colabora con tus compañeros, compartan ideas y juntos logren resultados extraordinarios.",
47 => "En ONE4CARS te brindamos las herramientas y el apoyo que necesitas para convertirte en un vendedor excepcional.",
48 => "En ONE4CARS, celebramos el éxito individual y colectivo. Sentirte parte de un equipo ganador te llena de orgullo y te impulsa a seguir adelante.",
49 => "En ONE4CARS, celebramos el trabajo en equipo y la colaboración. Sentirte parte de un equipo unido te da la fuerza para afrontar cualquier desafío.",
50 => "En ONE4CARS, celebramos la diversidad y la inclusión. Sentirte valorado por lo que eres te da la confianza para ser tú mismo y dar lo mejor de ti.",
51 => "En ONE4CARS, creemos en el poder del trabajo en equipo. Colabora con tus compañeros, compartan ideas y juntos alcancen resultados extraordinarios.",
52 => "En ONE4CARS, creemos en el potencial de cada uno de nuestros vendedores. Desarrolla tu talento, expande tus habilidades y conviértete en un líder en el mundo de las ventas.",
53 => "En ONE4CARS, creemos en la importancia del desarrollo sostenible. Ser parte de una empresa responsable te llena de orgullo y te motiva a contribuir a un futuro mejor.",
54 => "En ONE4CARS, creemos en la importancia del equilibrio entre la vida personal y profesional. Tener un equilibrio entre tu trabajo y tu vida personal te permite disfrutar al máximo",
55 => "En ONE4CARS, formamos una gran familia. Apoya a tus compañeros, colabora con ellos y juntos construyan un futuro brillante para el equipo.",
56 => "En ONE4CARS, no solo vendemos autos, creamos sueños. Sé parte de la historia de tus clientes y ayúdales a alcanzar sus metas.",
57 => "En ONE4CARS, nos preocupamos por tu salud física y mental. Sentirte bien contigo mismo te da la energía y la motivación para alcanzar tus metas.",
58 => "En ONE4CARS, promovemos un ambiente de trabajo positivo y colaborativo. Sentirte parte de una familia te da la motivación para afrontar cada día con energía y entusiasmo.",
59 => "En ONE4CARS, te brindamos la oportunidad de aprender de los mejores. Ser mentorizado por un profesional experimentado te permite crecer como persona y como profesional.",
60 => "En ONE4CARS, te brindamos la oportunidad de aprender y crecer continuamente.",
61 => "En ONE4CARS, te brindamos la oportunidad de dejar huella en el mundo. Ser parte de una empresa que cambia el mundo te llena de satisfacción y te motiva a seguir adelante.",
62 => "En ONE4CARS, te brindamos la oportunidad de dejar huella en la empresa. Ser parte del legado de ONE4CARS te llena de satisfacción y te motiva a seguir adelante.",
63 => "En ONE4CARS, te brindamos la oportunidad de desarrollar tu liderazgo. Ser líder te permite inspirar a otros y marcar la diferencia en el mundo.",
64 => "En ONE4CARS, te brindamos la oportunidad de desarrollar tus habilidades y conocimientos.",
65 => "En ONE4CARS, te brindamos la oportunidad de trabajar con los mejores. Aprender de los mejores te permite desarrollar tus habilidades y alcanzar tu máximo potencial.",
66 => "En ONE4CARS, te brindamos la oportunidad de trabajar en proyectos innovadores. Ser parte de proyectos que cambian el mundo te llena de orgullo y te motiva a seguir adelante.",
67 => "En ONE4CARS, te brindamos la oportunidad de trabajar en un ambiente internacional. Ser parte de una empresa global te permite conocer nuevas culturas y ampliar tus horizontes.",
68 => "En ONE4CARS, te brindamos las herramientas y el apoyo que necesitas para alcanzar tu máximo potencial. ¡Aprovecha al máximo los recursos disponibles!",
69 => "En ONE4CARS, te brindamos las herramientas y el apoyo que necesitas para alcanzar tu máximo potencial. Sentirte respaldado te da la confianza para afrontar cualquier desafío.",
70 => "En ONE4CARS, te desafiamos a ser la mejor versión de ti mismo. Sentirte en constante crecimiento te llena de satisfacción y te motiva a seguir adelante.",
71 => "En ONE4CARS, te invitamos a ser creativo y proactivo. Aportar nuevas ideas te hace sentir parte importante del equipo y te da la oportunidad de marcar la diferencia.",
72 => "En ONE4CARS, te invitamos a ser parte de una familia. Sentirte querido y valorado te da la confianza para ser tú mismo y dar lo mejor de ti.",
73 => "En ONE4CARS, te ofrecemos oportunidades de crecimiento profesional. Desarrollar tus habilidades y conocimientos te llena de satisfacción y te abre nuevas puertas.",
74 => "En ONE4CARS, te ofrecemos un paquete de beneficios integral que te permite disfrutar de una buena calidad de vida. Sentirte seguro y respaldado te da la tranquilidad para enfocar",
75 => "En ONE4CARS, te ofrecemos un trabajo desafiante y gratificante. Sentirte desafiado y motivado te permite alcanzar tu máximo potencial y te llena de satisfacción.",
76 => "Escucha con atención las opiniones de otros, incluso si son diferentes a las tuyas, pueden ayudarte a ver las cosas desde otra perspectiva. ",
77 => "Establece metas alcanzables y celebra cada paso que das hacia ellas. Sentirás la satisfacción de avanzar y la motivación te impulsará a seguir adelante.",
78 => "Establece metas para tu desarrollo personal y profesional.",
79 => "Establece metas SMART (específicas, medibles, alcanzables, relevantes y con un plazo definido). ",
80 => "Estar dispuesto al cambio te permite evolucionar como persona y como profesional, abre tu mente y tu corazón a nuevas posibilidades.",
81 => "Forma parte de una empresa innovadora y en constante crecimiento. Ser parte del cambio te llena de entusiasmo y te inspira a seguir aprendiendo y evolucionando.",
82 => "Haz una lista de tus fortalezas y debilidades como vendedor.",
83 => "Identificar tus áreas de mejora te ayuda a desarrollar estrategias para alcanzar tus metas de ventas.",
84 => "Inspira a otros con tu ejemplo. Sé un líder positivo, comparte tu conocimiento y ayuda a tus compañeros a alcanzar su máximo potencial.",
85 => "Invierte en tu aprendizaje, es la mejor inversión que puedes hacer para tu futuro personal y profesional. ",
86 => "Invierte en tu desarrollo personal, es la mejor inversión que puedes hacer para tu futuro. ",
87 => "La actitud lo es todo. Mantén una mentalidad positiva, enfócate en las soluciones y enfrenta cada desafío con optimismo.",
88 => "La actitud positiva es contagiosa. Sonríe, sé amable y mantén una buena actitud, y verás cómo la alegría fluye en ti y en tu entorno.",
89 => "La autoevaluación te ayuda a desarrollar la confianza en ti mismo y a creer en tu capacidad para alcanzar tus metas.",
90 => "La autoevaluación te permite conocer tus fortalezas y debilidades como vendedor. ",
91 => "La autoevaluación te permite ser más eficiente y productivo en tu trabajo. ",
92 => "La clave del éxito en ventas reside en la pasión y la persistencia. Cultiva una actitud positiva, enfócate en tus objetivos y nunca te rindas.",
93 => "La comunicación efectiva es fundamental para el éxito. Escucha atentamente, comprende las necesidades de tus clientes y ofrece soluciones personalizadas.",
94 => "La confianza en ti mismo es tu mejor arma. Confía en tus habilidades, defiende tu valor y conquista el mundo de las ventas.",
95 => "La confianza en uno mismo es clave para el éxito. Cuando crees en ti mismo, tu cuerpo libera motivación que te impulsa a tomar acción y lograr tus objetivos.",
96 => "La confianza en uno mismo es tu mejor herramienta. Cree en tus capacidades, defiende tu valor y conquista cada desafío con determinación.",
97 => "La constancia te lleva a la cima. Sé perseverante en tu trabajo, no te rindas ante los obstáculos y continúa avanzando hacia tus objetivos.",
98 => "La creatividad te diferencia de la competencia. Busca nuevas formas de conectar con tus clientes, de presentar los autos y de generar experiencias memorables.",
99 => "La curiosidad es el motor del aprendizaje, aliméntala con preguntas, investigaciones y nuevas experiencias",
100 => "La disciplina y la organización son tus aliados. Planifica tu tiempo, establece prioridades y enfócate en las tareas que te acercan a tus objetivos.",
101 => "La educación formal es solo el comienzo, el aprendizaje continuo te permite actualizarte y adaptarte a un mundo en constante cambio. ",
102 => "La empatía te permite conectar con tus clientes. Ponte en su lugar, comprende sus necesidades y ofrece soluciones que realmente satisfagan sus expectativas.",
103 => "La gratitud te hace valorar lo que tienes. Agradece las oportunidades, reconoce el apoyo de tus compañeros y celebra cada logro que alcances.",
104 => "La honestidad y la transparencia son pilares fundamentales en las ventas. Construye relaciones de confianza con tus clientes y genera un impacto positivo en su experiencia.",
105 => "La humildad te permite aprender y crecer. Reconoce tus errores, aprende de ellos y busca la manera de mejorar continuamente.",
106 => "La innovación es la clave para destacarse en el mercado. Sé creativo, busca nuevas estrategias y soluciones que te hagan único.",
107 => "La innovación es la clave para destacarse en el mercado. Sé creativo, busca nuevas soluciones y ofrece una experiencia única a tus clientes.",
108 => "La organización te permite optimizar tu tiempo. Planifica tu agenda, establece prioridades y utiliza herramientas que te ayuden a ser más eficiente.",
109 => "La paciencia es una virtud. No esperes resultados inmediatos, trabaja duro con perseverancia y disfruta del camino hacia el éxito.",
110 => "La pasión por los autos es tu motor. Comparte tu conocimiento, transmite tu entusiasmo y contagia a tus clientes con tu pasión por el mundo automotriz.",
111 => "La perseverancia es la clave para superar los obstáculos. No te rindas ante las dificultades, sigue adelante con determinación y alcanzarás tus objetivos.",
112 => "La proactividad es tu mejor aliada. Anticípate a las necesidades de tus clientes, ofrece soluciones personalizadas y sorpréndelos con tu atención al detalle.",
113 => "La puntualidad demuestra tu compromiso. Sé puntual en tus citas, entregas y comunicaciones, y demuestra que eres un profesional serio y confiable.",
114 => "La responsabilidad te hace un profesional confiable. Cumple con tus promesas, entrega resultados y genera confianza en tus clientes.",
115 => "La satisfacción de un cliente es la mejor recompensa. Enfócate en brindar una experiencia excepcional y disfruta del éxito que cosecharás.",
116 => "La valentía te impulsa a tomar riesgos. Atrévete a salir de tu zona de confort, explora nuevas posibilidades y descubre tu verdadero potencial.",
117 => "Las metas de ventas son esenciales para el éxito de cualquier empresa, ayudan a generar ingresos y a mantener la competitividad.",
118 => "Las metas de ventas te ayudan a medir tu progreso y a identificar áreas de mejora. ",
119 => "Las metas de ventas te dan un objetivo claro y te motivan a dar lo mejor de ti. ",
120 => "Los desafíos son oportunidades para crecer y aprender. Superar obstáculos libera energía y te impulsa a seguir adelante con más fuerza y determinación.",
121 => "Mantén una actitud de aprendizaje constante. El conocimiento es poder y te ayuda a tomar mejores decisiones. Aprende algo nuevo cada día y siente la satisfacción de crecer intelectualmente",
122 => "Mantén una actitud positiva, incluso en los momentos difíciles. El optimismo te ayudará a superar los obstáculos y alcanzar tus metas.",
123 => "Mantente actualizado sobre las últimas tendencias del mercado. ",
124 => "No hay edad para aprender, cada etapa de la vida ofrece oportunidades para crecer y desarrollar nuevas habilidades",
125 => "No te aferres al pasado, el presente y el futuro son donde puedes crear nuevas oportunidades y construir un futuro mejor. ",
126 => "No te rindas fácilmente, persevera y sigue adelante hasta alcanzar tus metas.",
127 => "No tengas miedo a desafiar lo que sabes, el aprendizaje implica cuestionar el status quo y buscar nuevas ideas. ",
128 => "No tengas miedo a lo desconocido, la aventura del cambio puede llevarte a descubrir cosas maravillosas. ",
129 => "No tengas miedo de salir de tu zona de confort. Asume nuevos retos, aprende constantemente y expande tu potencial como vendedor.",
130 => "Nos comprometemos a crear un ambiente de trabajo donde te sientas feliz y motivado. Sentirte bien en tu trabajo te permite disfrutar de lo que haces y alcanzar tus metas.",
131 => "Nunca dejes de aprender. Mantente actualizado sobre las últimas tendencias del mercado, las características de los autos y las necesidades de tus clientes.",
132 => "Nunca dejes de aprender. Manténte actualizado,",
133 => "Ofrece un excelente servicio al cliente. ",
134 => "Practica la gratitud. Agradecer las cosas buenas de tu vida te ayuda a enfocarte en lo positivo y a aumentar tu bienestar.",
135 => "Practica la meditación o el mindfulness. Estas actividades te ayudan a conectar con tu interior y a aumentar tu bienestar general.",
136 => "Pregúntate a ti mismo qué puedes hacer para mejorar tu rendimiento. ",
137 => "Recuerda por qué empezaste. Recuerda la pasión que te llevó a las ventas, mantén viva la llama y nunca pierdas de vista tus objetivos.",
138 => "Recuerda que el éxito no se logra de la noche a la mañana, se requiere esfuerzo, dedicación y perseverancia.",
139 => "Resistirse al cambio solo genera frustración, la flexibilidad te permite navegar los cambios con mayor facilidad. ",
140 => "Rodéate de belleza y armonía. La naturaleza, el arte y la música te ayudan a relajarte y a aumentar tu bienestar.",
141 => "Rodéate de personas positivas y exitosas. Su energía y entusiasmo te contagiarán y te ayudarán a mantenerte motivado y lleno de alegría.",
142 => "Rodéate de personas que te inspiren a aprender y que te motiven a seguir creciendo.",
143 => "Sé flexible en tu forma de pensar, la rigidez solo te limita, la apertura te permite adaptarte a nuevas situaciones. ",
144 => "Sé honesto contigo mismo y reconoce tus errores. ",
145 => "Sé organizado y disciplinado en tu trabajo. ",
146 => "Sé proactivo y busca nuevas oportunidades de negocio. ",
147 => "Sé resiliente y aprende de tus errores. No te desanimes ante las dificultades, levántate con más fuerza y aprende de cada experiencia para mejorar.",
148 => "Sé un embajador de ONE4CARS. Representa con orgullo nuestra marca, comparte nuestros valores y contribuye a construir una empresa aún más exitosa.",
149 => "Sé un vendedor integral. Ofrece un servicio completo al cliente, desde la atención personalizada hasta el asesoramiento experto.",
150 => "Sé un vendedor ONE4CARS integral. No solo vendas autos, ofrece una experiencia excepcional al cliente que lo haga sentir valorado y escuchado.",
151 => "Sé un vendedor ONE4CARS memorable. Inspira a otros con tu ejemplo, comparte tu pasión por los autos y contribuye al éxito del equipo.",
152 => "Sé un vendedor proactivo. Anticípate a las necesidades de tus clientes, ofrece soluciones personalizadas y sorpréndelos con tu atención al detalle.",
153 => "Ser honesto contigo mismo durante la autoevaluación es fundamental para el crecimiento personal y profesional. ",
154 => "Superar tus metas de ventas te permite ganar más dinero y alcanzar tus objetivos financieros. ",
155 => "Te invitamos a ser parte de una comunidad comprometida con la excelencia. Ser parte de un equipo de alto rendimiento te llena de motivación y te impulsa a dar lo mejor de ti.",
156 => "Te invitamos a ser parte de una empresa que se preocupa por el bienestar de sus empleados. Sentirte cuidado y valorado te da la tranquilidad para enfocarte en tu trabajo.",
157 => "Te ofrecemos un paquete de beneficios competitivo que te permite disfrutar de una buena calidad de vida. Sentirte seguro y respaldado te da la tranquilidad para enfocarte en tu t",
158 => "Tu capacidad para adaptarte a diferentes culturas y entornos es clave para el éxito. Ser adaptable y abierto a nuevas experiencias te permite desenvolverte con éxito en cualquier entorno.",
159 => "Tu capacidad para adaptarte a los cambios es clave para el éxito. Ser flexible y resiliente te permite superar los desafíos y alcanzar tus metas.",
160 => "Tu capacidad para comunicarte efectivamente es fundamental para el éxito. Ser capaz de transmitir tus ideas y conectar con otros te abre nuevas puertas y te permite alcanzar tus metas.",
161 => "Tu capacidad para conectar con los clientes es invaluable. Desarrolla tu inteligencia emocional, crea relaciones duraderas y fideliza a tus clientes.",
162 => "Tu capacidad para gestionar tu tiempo y organizar tu trabajo es fundamental para el éxito. Ser eficiente y organizado te permite aprovechar al máximo tu tiempo y alcanzar tus metas",
163 => "Tu capacidad para motivar e inspirar a otros es fundamental para el éxito. Ser un líder positivo te permite crear un equipo de alto rendimiento y alcanzar grandes logros.",
164 => "Tu capacidad para resolver problemas y tomar decisiones es clave para el éxito. Ser capaz de pensar estratégicamente y tomar decisiones acertadas te permite alcanzar tus objetivos",
165 => "Tu dedicación y compromiso son la base del éxito. Esfuérzate por dar lo mejor de ti en cada interacción con tus clientes.",
166 => "Tu energía y entusiasmo son contagiosos. Crea un ambiente positivo en tu trabajo, contagia tu pasión por los autos y motiva a tus compañeros.",
167 => "Tu entusiasmo es contagioso, vendedor ONE4CARS. Inspira a tus clientes, contagia tu pasión por los autos y cierra cada venta con éxito.",
168 => "Tu liderazgo y capacidad para inspirar a otros son valorados. Ser reconocido por tus habilidades te llena de orgullo y te motiva a seguir creciendo como profesional.",
169 => "Tu opinión es importante para nosotros. Ser escuchado y valorado te hace sentir parte importante del equipo y te motiva a dar lo mejor de ti.",
170 => "Tu pasión por los autos es tu motor. Comparte tu conocimiento, transmite tu entusiasmo y contagia a tus clientes con tu pasión por el mundo automotriz.",
171 => "Tu pasión por los autos es tu motor. Enciende tu entusiasmo, comparte tu conocimiento y transmite tu pasión a tus clientes.",
172 => "Tu pasión por los autos es un motor que te impulsa a seguir adelante. Sentirte conectado con tu trabajo te llena de energía y te motiva a dar lo mejor de ti.",
173 => "Tu potencial es ilimitado, vendedor ONE4CARS. Atrévete a desafiar los límites, explora nuevas posibilidades y conquista cada meta que te propongas.",
174 => "Tu potencial es ilimitado. Desarrolla tus habilidades, explora nuevas posibilidades y alcanza el éxito que siempre has deseado.",
175 => "Tu sonrisa es tu mejor tarjeta de presentación. Mantén una actitud positiva, genera confianza y crea un ambiente agradable para tus clientes.",
176 => "Tu talento y esfuerzo son reconocidos y valorados. Recibir feedback positivo te motiva a seguir creciendo y a dar lo mejor de ti.",
177 => "Tu talento y tu esfuerzo son la fórmula perfecta para el éxito. Cree en ti mismo, trabaja duro y alcanzarás cada meta que te propongas.",
178 => "Tu trabajo es importante para el éxito de nuestros clientes. Sentirte parte de algo que mejora la vida de otros te llena de satisfacción y te motiva a dar lo mejor de ti.",
179 => "Tu trabajo es importante para el futuro de ONE4CARS. Sentirte parte de algo grande te llena de motivación y te impulsa a dar lo mejor de ti.",
180 => "Tu trabajo tiene un impacto positivo en la vida de las personas. Ayudar a otros a cumplir sus sueños te llena de satisfacción y te motiva a seguir adelante.",
181 => "Utiliza técnicas de afirmaciones positivas. Repite frases que te motiven y te hagan sentir bien contigo mismo. La motivación te ayudará a creer en ti mismo y a alcanzar tus metas",
182 => "Vende con pasión, vende con integridad, vende con ONE4CARS.",
183 => "Vender no es solo un trabajo, es una oportunidad para transformar vidas. Cada auto que vendes representa un nuevo comienzo para tu cliente.",
184 => "Visualiza tu éxito en detalle. Cuanto más vívida sea tu visualización, mayor será la liberación de motivación en tu cerebro.",
185 => "Visualízate alcanzando tus metas. Cierra los ojos e imagina el éxito que deseas obtener. Sentirás una oleada de motivación que te dará la energía para hacerlo realidad.",
186 => "Tu Negocio Puede ser Modesto, pero el cliente regresa por todo lo que transmites. Ahi esta tu magia. ",
);

$numero = rand(1,185);?>
<div class="info-card quote">
    <p class="info-card-title"><?php echo "$vector[$numero]"; ?></p>
    <p>
        <b>Su acceso a nuestra pagina <a href="https://www.one4cars.com" target="_blank">https://www.one4cars.com</a> esta habilitado, ingrese en el area Comercios con su usuario :</b>
        <?php echo " "; echo "y su clave privada de acceso, recuerde que en cuanto a Garantia, Precio y Calidad, Tenemos la mejor Oferta"; ?>
    </p>
</div>

<div class="info-card warranty">
    <p class="info-card-title">Volumen y Peso</p>
    <p>
        <b>Volumen:</b> <?php echo number_format($volumen, 6, ',', '.'); echo" "; echo"pies cubicos"; ?>
        <br><b>Peso:</b> <?php echo number_format($peso, 4, ',', '.'); echo" "; echo"kilos"; ?>
    </p>
</div>




</center>
    <?php  
     
}
} // if(isset($_SESSION['productos2']))

?>

</head>




  </p>  


<?php

function verfecha($vfecha)
{
$fch=explode("-",$vfecha);
$tfecha=$fch[2]."-".$fch[1]."-".$fch[0];
return $tfecha;
}
  
  $search_keyword = '';

$cantidad_volumen=0;  
$cantidad_productos_pedida=0;
$monto_productos_pedida=0;
$fecha=$_GET['fecha_reg'];
  $sql = 'SELECT * FROM   tab_productos_dañados as a inner join  tab_productos_dañados_reng as b on a.nro_factura=b.id_factura 
 																									   inner join  tab_productos              as c on b.id_producto=c.id_producto
  where a.id_cliente = "'.$_GET['id_cliente'].'"   ';
  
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

  $pagination_statement->execute();

  $row_count = $pagination_statement->rowCount();
  if(!empty($row_count)){
    $per_page_html .= "<div style='text-align:center;margin:20px 0px;'>";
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

  $pdo_statement->execute();
  $resultados = $pdo_statement->fetchAll();
?>
<form name='frmSearch' action='' method='post'>
<div style='text-align:right;margin:20px 0px;'>

<!--<input type='text' name='search[keyword]' value="<?php echo $search_keyword; ?>" id='keyword' maxlength='25'>-->



  </tr>
  </thead>
  <tbody id='table-body'>
  	 <font size="4px" face="verdana" color="black" align = "center">

<?php 
  if(!empty($resultados)) {
    foreach($resultados as $row) {

  ?>
    <?php if ($row['cantidad_existencia']+$row['cantidad_existencia_almacen']>0 and $row['producto_entregado']=="NO") {  
echo "Esta siendo entregada  ";?> <?php echo " "; ?> <?php echo $row['cantidad']; }?>
    <tr class='table-row'>

    <?php if ($row['cantidad_existencia']+$row['cantidad_existencia_almacen']>0 and $row['producto_entregado']=="NO") {?>
       <td><font size="4px" face="verdana" color="black" align = "center"><?php echo ""; ?><?php echo $row['tipo'];?></td>   	
    <td><font size="4px" face="verdana" color="black" align = "center"><?php echo $row['producto']; ?></td>  <?php   } ?>    

    <?php if ($row['producto_recibido']=="NO") {?>
       <br> 	<?php 	echo "Se debe Retirar "; ?>  <?php echo " "; ?> <?php echo $row['cantidad']; ?>
   <td><font size="4px" face="verdana" color="black" align = "center"><?php echo ""; ?><?php echo $row['tipo'];?></td> 	
    <td><font size="4px" face="verdana" color="black" align = "center"><?php echo $row['producto']; ?></td>  <?php } ?>  <br> 

   <?php
    }  
  }

  ?>

  </tbody>

</table>

</form>

<script>

// Editar proveedor
function Validar3(id_proveedor, producto)
{

$.confirm({
title: 'Mensaje',
content: '¿Confirma en editar <br/> el producto '+producto+'?',
animation: 'scale',
closeAnimation: 'zoom',
buttons: {
    confirm: {
        text: 'Si',
        btnClass: 'btn-orange',

           action: function(){

           window.location.href="proveedores_editar.php?id_proveedor="+id_proveedor;           
             
           } // action: function(){

    }, // confirm: {

    cancelar: function(){
              
    } // cancelar: function()
    
  } // buttons
  
}); // $.confirm

}

// Eliminar proveedor
function Validar4(id_proveedor, Producto)
{

$.confirm({
title: 'Mensaje',
content: '¿Confirma en eliminar <br/> el proveedor '+Producto+'?',
animation: 'scale',
closeAnimation: 'zoom',
buttons: {
    confirm: {
        text: 'Si',
        btnClass: 'btn-orange',

           action: function(){

           window.location.href="renglones_orden_de_compra_eliminar_validar.php?id_producto="+id_producto;           
             
           } // action: function(){

    }, // confirm: {

    cancelar: function(){
              
    } // cancelar: function()
    
  } // buttons
  
}); // $.confirm

}

</script>

<?php 

// Proveedor guardado
if ( isset($_SESSION['proveedor_guardado']) && $_SESSION['proveedor_guardado'] == "si" ) {

    unset($_SESSION['proveedor_guardado']);
    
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

if ( isset($_SESSION['proveedor_eliminado']) && $_SESSION['proveedor_eliminado'] == "si" ) {

    unset($_SESSION['proveedor_eliminado']);
    
    echo "<script>

    $.confirm({
      title: 'Mensaje',
      content: '<span style=color:green>Proveedor eliminado con éxito.</span>',
      autoClose: 'Cerrar|3000',
      buttons: {
          Cerrar: function () {
            
          }
      }
    
    });</script>";

}

if ( isset($_SESSION['proveedor_tiene_factura']) && $_SESSION['proveedor_tiene_factura'] == "si" ) {

    unset($_SESSION['proveedor_tiene_factura']);
    
    echo "<script>

    $.confirm({
      title: 'Mensaje',
      content: '<span style=color:red>No se puede eliminar el proveedor <br/>porque tiene facturas.</span>',
      autoClose: 'Cerrar|3000',
      buttons: {
          Cerrar: function () {
            
          }
      }
    
    });</script>";

}

?>

    <?php 
    // mini Sistemas cjcv

  ?>




	<br><br><center>		<?php 	if ($_SESSION['nombre']=="JANSELY PRIETO") {?>
<b><font size="4px" align="left">EL RETIRO DEL DINERO AL COBRO ES Y DEBE SER RETIRADO POR EL SEÑOR OSCAR CALLES.</b> <?php echo " "; ?><?php 		} ?>





<form id="formulario_moneda" method="post" action="return false" onsubmit="return false">

	
</form>

</center>

<script>

// Boton Moneda
function Validar2(user, pass)
{

// No seleccionó la moneda
var pass3=pass; 

if (pass3=="Seleccione") {
 
    $.alert({

   		title: 'Mensaje',
   		content: '<span style=color:red>No seleccionó la moneda.</span>',
   		animation: 'scale',
   		closeAnimation: 'scale',
   		buttons: {
       		okay: {
           		text: 'Cerrar',
           		btnClass: 'btn-warning'
       		}
   		}

    });

} else {

	$.ajax({
    	url: "factura_reporte_validar.php",
    	type: "POST",
    	data: "user="+user+"&pass="+pass,
    	beforeSend: function () {
        	$("#resultado").html("<img src='imagen/loader-small.gif'/><font color='green'>&nbsp&nbspProcesando, por favor espere...</font>");
        },
    	success: function(resp){
        	$('#resultado').html(resp)
    	}        
    });

}

}
<?php  
$sql1="UPDATE tab_facturas_reng AS C  INNER JOIN tab_productos as v on c.id_producto=v.id_producto set c.volumen=v.volumen, c.volumen_total = v.volumen*c.cantidad WHERE c.id_factura = " . (int)($id_factura ?? 0) . " ";
$query = $mysqli->query($sql1);
if (function_exists('cs_replicar_recalculo_comisiones')) { cs_replicar_recalculo_comisiones($sql1); }

$sql1="UPDATE tab_facturas_reng AS C  INNER JOIN tab_productos as v on c.id_producto=v.id_producto set c.peso=v.peso, c.peso_total = v.peso*c.cantidad WHERE c.id_factura = " . (int)($id_factura ?? 0) . "";
$query = $mysqli->query($sql1);
if (function_exists('cs_replicar_recalculo_comisiones')) { cs_replicar_recalculo_comisiones($sql1); }
?>
</script>

</div>

<center>
<?php 

if ($nombres   !== 'IMPORTACIONES JJ 8.1 C.A.' AND  $nombres   !== 'CONSORCIO SURTEXPRESS C.A.'   AND  $nombres   !== 'VENAMERICAN C.A.' AND  $nombres   !== 'JOSE GREGORIO PINEDA' AND  $nombres   !== 'FRANCO HERMANOS C.A.' AND  $nombres   !== 'TOTAL OIL IMPORT, C.A.') {

$total_silicon=($total / 200);

if ($total > 200) {?><font size="6px" face="impact" color="green" align = "center" ><?php 
//echo floor($total_silicon)."     ". "";
}
}

 ?>
 
 <style>
    /* Oculta botones al imprimir */
    @media print {
        .no-print, #volver, .btn { display: none !important; }
        body { margin: 0; }
    }
</style>

<script>
    // Dispara el cuadro de impresión automáticamente
    window.onload = function() {
        setTimeout(function() {
            window.print();
        }, 800);
    };
</script>

 <div class="no-print text-center my-4">
    <hr>
    <div class="d-flex flex-column flex-md-row justify-content-center">
        <a id="volver" class="btn btn-secondary m-1" href="javascript:history.back();">
            ⬅ Volver
        </a>

        <button id="Imprimir" class="btn btn-primary m-1" onclick="printe();">
            🖨️ Imprimir Reporte
        </button>

        <a id="menu" class="btn btn-info m-1" href="panel.php">
            Menú Principal
        </a>
    </div>
</div>

<div id="resultado"></div>
</body>
</html>
