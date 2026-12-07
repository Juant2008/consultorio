<?php 
require("coneccion/connection.php");
session_start();

/*
Nota:
echo $_SESSION['productos2'][1]['id_producto'];
exit();
*/

// Si se cerro la sesión por otro lado
$definido=isset($_SESSION['usuario']);
// No está definido la variable
if ($definido==false){

    header("Location:error1.php");
    exit();
         
}

if(isset($_GET['id_factura'])){
	$id_cliente=$_GET['id_cliente'];
	$id_vendedor=$_GET['id_vendedor'];
	$vendedor=$_GET['vendedor'];		
	$id_factura=$_GET['id_factura'];
	$direccion=$_GET['direccion'];		
	$nro_factura=$_GET['nro_factura'];
	$fecha_reg=$_GET['fecha_reg'];
	$total=$_GET['total'];
	$nombres=$_GET['nombres'];
	$descuento=$_GET['descuento'];	
	$cedula=$_GET['cedula'];		
	$celular=$_GET['celular'];
	$telefono=$_GET['telefono'];
	$total_desc=$_GET['total_desc'];
  $volumen=0;
  $peso=0;
  $_SESSION['id_cliente']=$id_cliente;  
	$_SESSION['id_vendedor']=$id_vendedor;
	$_SESSION['vendedor']=$vendedor; 
	$_SESSION['id_factura_rep']=$id_factura;  
	$_SESSION['direccion']=$direccion;
	$_SESSION['nro_factura_rep']=$nro_factura;  
	$_SESSION['fecha_reg_rep']=$fecha_reg;
	$_SESSION['total']=$total;		 	
	$_SESSION['nombres']=$nombres; 
	$_SESSION['descuento_rep']=$descuento;
	$_SESSION['cedula']=$cedula;	
	$_SESSION['celular']=$celular;  
	$_SESSION['telefono']=$telefono; 
	$_SESSION['total_desc']=$total_desc;

	$sql="SELECT *,tab_facturas_reng.id_fact_reng, tab_facturas_reng.id_factura, ";
  	$sql.="tab_facturas_reng.nro_reglon, tab_facturas_reng.id_producto,tab_facturas_reng.porcentaje,tab_facturas.abono_bolivares, ";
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
				"ubicacion" => $fila['ubicacion'],				
				"producto" => $fila['producto'],
				"descripcion" => $fila['descripcion'],
				"equivalencia" => $fila['equivalencia'],				
				"precio" => $fila['precio_unitario'],
				"volumen_total"  => $fila['volumen_total'],
				"peso_total"  => $fila['peso_total'],
				"porcentaje"  => $fila['porcentaje'],				
				"orden"  => $i

			);	

		} // for($i=0;$i<$_SESSION['total_productos'];$i++)

	}else{ // if($total_renglones1=0)

		echo "Factura no tiene productos";
		exit();

	} // if($total_renglones1=0)

} // if(isset($_GET['id_factura']))

/*
  Escala automatica del documento:
  Mientras menos renglones tenga la nota/factura, mas grande se muestra
  (aprovechando toda la pagina). A medida que aumentan los renglones,
  todas las letras y espacios se van achicando para que quepa en una hoja.
*/
$renglones_escala = isset($total_renglones) ? (int)$total_renglones : 0;
if ($renglones_escala <= 2) {
	$escala = 1.35;
} elseif ($renglones_escala <= 4) {
	$escala = 1.24;
} elseif ($renglones_escala <= 7) {
	$escala = 1.15;
} elseif ($renglones_escala <= 10) {
	$escala = 1.07;
} elseif ($renglones_escala <= 14) {
	$escala = 1.00;
} else {
	$escala = max(0.50, 1.00 - (($renglones_escala - 14) * 0.021));
}
$escala_css = number_format($escala, 4, '.', '');

// Tabla monedas
$sql2="SELECT moneda FROM tab_monedas ORDER BY id_moneda";
$query2 = $mysqli->query($sql2);
$combobit2="<option value='Seleccione'>Seleccione</option>";
while ($row2=$query2->fetch_assoc()) { 

  $combobit2.=" <option value='".$row2['moneda']."'>".$row2['moneda']."</option>"; 
 
}

?>
<!DOCTYPE html>
<html>
<head>

<meta charset="utf-8">
<title size="6px"> Nota de Entrega <?php echo $_SESSION['nro_factura_rep'] ;echo " " ; echo $_SESSION['nombres'] ;   ?>  </title>

<link rel="stylesheet" href="demo/libs/bundled.css">
<script src="demo/libs/bundled.js"></script>
<script src="js/jquery-latest.js"></script>
<link rel="stylesheet" type="text/css" href="css/jquery-confirm.css"/>
<script type="text/javascript" src="js/jquery-confirm.js"></script>

<link rel="stylesheet" type="text/css" href="bootstrap/css/bootstrap.min.css">
<script src="bootstrap/js/bootstrap.min.js"></script>
<link rel="stylesheet" href="fonts/style.css">

<link rel="shortcut icon" href="imagen/avatar.png" />
<meta name="viewport" content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">

<style type="text/css">

  /* ===================== Estilo tipo factura ===================== */

  :root {
    --esc: <?php echo $escala_css; ?>;
  }

  body {
    background: #fff;
    color: #212529;
    font-family: Arial, Helvetica, sans-serif;
    font-size: calc(14px * var(--esc));
  }

  .container {
    width: 100%;
    max-width: 100%;
    box-sizing: border-box;
    padding: 0.6em 1em 1.4em 1em;
  }

  .usuario3 {
    color: black;
    font-size: calc(16px * var(--esc));
  }

  .total_factura {
    text-align: right;
    font-size: calc(16px * var(--esc));
  }

  .cantidad {
    width: 4.6em;
    text-align: center;
  }

  .monto {
    text-align: right;
  }

  #pass {
    width: 8.6em;
    height: 1.8em;
  }

  /* ---------- Encabezado ---------- */
  .header-top {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 1em;
    margin-bottom: 0.7em;
    padding-bottom: 0.55em;
    border-bottom: 3px solid #007bff;
  }

  .header-top .logo-block {
    flex: 0 0 auto;
  }

  .header-top .logo-block img {
    max-width: calc(190px * var(--esc));
    max-height: calc(95px * var(--esc));
    width: auto;
    height: auto;
  }

  .guia-despacho-box {
    display: inline-block;
    border: 2px solid #007bff;
    background-color: #e7f3ff;
    border-radius: 5px;
    padding: 0.35em 0.8em;
  }

  .guia-despacho-box, .guia-despacho-box * {
    font-size: calc(18px * var(--esc)) !important;
    line-height: 1.25 !important;
    text-transform: uppercase !important;
    font-weight: bold !important;
    color: #03305c !important;
  }

  .guia-despacho-box h4 {
    margin: 0 !important;
  }

  /* ---------- Datos del cliente ---------- */
  .customer-info-box {
    border: 2px solid #007bff;
    padding: 0.55em 0.7em;
    margin-bottom: 0.7em;
    border-radius: 5px;
    background-color: #f8f9fa;
    display: flex;
    align-items: flex-start;
    gap: 0.8em;
  }

  .customer-info-main {
    flex: 1 1 auto;
    min-width: 0;
  }

  .customer-info-row {
    display: flex;
    flex-wrap: wrap;
    gap: 0.35em 0.8em;
    margin-bottom: 0.2em;
    align-items: baseline;
  }

  .customer-info-row.single-line {
    flex-wrap: nowrap;
  }

  .customer-info-row.single-line .customer-info-data {
    min-width: 0;
  }

  .customer-info-label {
    font-weight: bold;
    font-size: 0.95em;
    color: #03305c;
    flex-shrink: 0;
  }

  .customer-info-data {
    font-size: 1em;
    font-weight: bold;
    word-break: break-word;
  }

  .customer-info-actions {
    margin-top: 0.4em;
  }

  .customer-info-actions a {
    margin-right: 0.9em;
    font-weight: bold;
  }

  /* ---------- Tabla de renglones ---------- */
  .table-responsive {
    border: none;
  }

  table.table {
    border-collapse: collapse;
    width: 100%;
    margin-bottom: 0.6em;
  }

  table.table thead th {
    background: #e7f3ff;
    color: #03305c;
    text-align: center;
    vertical-align: middle;
    border: 1px solid #007bff !important;
    padding: 0.35em 0.3em;
    font-size: calc(12px * var(--esc));
    font-weight: bold;
  }

  table.table tbody td {
    border: 1px solid #adb5bd !important;
    padding: 0.28em;
    vertical-align: middle;
    font-size: calc(12px * var(--esc));
  }

  /* Las etiquetas <font> heredadas no deben achicar el texto de la tabla */
  table.table font {
    font-size: inherit !important;
  }

  /* ---------- Totales ---------- */
  .total_factura {
    border: 2px solid #007bff;
    border-radius: 5px;
    background: #f8f9fa;
    padding: 0.4em 0.7em;
    margin-bottom: 0.6em;
    text-align: right;
  }

  .total-line {
    margin: 0.12em 0;
    font-size: 0.95em;
  }

  .total-line .total-label {
    font-weight: bold;
    color: #03305c;
  }

  .total-line .total-value {
    font-weight: bold;
    font-size: 1.15em;
  }

  /* ---------- Volumen y peso ---------- */
  .volume-weight-box {
    border: 1px solid #6c757d;
    padding: 0.3em 0.6em;
    margin-bottom: 0.6em;
    border-radius: 5px;
    background-color: #f8f9fa;
  }

  .volume-weight-title {
    font-size: 1em;
    font-weight: bold;
    margin: 0 0 0.15em 0;
    color: #343a40;
  }

  .volume-weight-text {
    font-size: 0.95em;
    margin: 0;
  }

  /* ---------- Información de pago ---------- */
  .payment-info-box {
    border: 2px solid #28a745;
    padding: 0.4em 0.7em;
    margin-bottom: 0.6em;
    border-radius: 5px;
    background-color: #d4edda;
  }

  .payment-info-title {
    font-size: 1.05em;
    font-weight: bold;
    color: #1e7e34;
    margin: 0 0 0.2em 0;
  }

  .payment-info-paragraph {
    font-size: 0.95em;
    margin: 0 0 0.2em 0;
  }

  .payment-info-highlight {
    font-weight: bold;
    color: #1e7e34;
    font-size: 1.15em;
  }

  /* ---------- Impresión ---------- */
  @media print {
    @page {
      size: auto;
      margin: 8mm;
    }

    * {
      font-family: Arial, Helvetica, sans-serif !important;
      font-size: calc(9pt * var(--esc)) !important;
      line-height: 1.2 !important;
    }

    html, body {
      margin: 0;
      padding: 0;
      background: #fff !important;
    }

    a, #menu, #volver, #Imprimir, #formulario_moneda, #resultado {
      display: none !important;
    }

    .container {
      width: 100% !important;
      max-width: 100% !important;
      margin: 0 !important;
      padding: 0 !important;
    }

    .table-responsive {
      overflow: visible !important;
    }

    .header-top {
      display: flex !important;
      align-items: center !important;
      flex-wrap: wrap !important;
      gap: calc(10px * var(--esc)) !important;
      margin-bottom: calc(4pt * var(--esc)) !important;
      padding-bottom: calc(4pt * var(--esc)) !important;
      page-break-inside: avoid;
      break-inside: avoid;
    }

    .header-top .logo-block img {
      max-width: 55mm !important;
      max-height: 22mm !important;
    }

    .guia-despacho-box {
      display: inline-block !important;
      padding: calc(3pt * var(--esc)) calc(8pt * var(--esc)) !important;
      margin: 0 !important;
      border: 2px solid #007bff !important;
      background: #e7f3ff !important;
      page-break-inside: avoid;
      break-inside: avoid;
    }

    .guia-despacho-box,
    .guia-despacho-box * {
      font-size: calc(13pt * var(--esc)) !important;
      line-height: 1.2 !important;
      color: #03305c !important;
    }

    .customer-info-box {
      padding: calc(3pt * var(--esc)) calc(5pt * var(--esc)) !important;
      margin: 0 0 calc(4pt * var(--esc)) 0 !important;
      border-radius: 3px !important;
      background: #fff !important;
      page-break-inside: avoid;
      break-inside: avoid;
    }

    .customer-info-row {
      display: flex !important;
      flex-wrap: wrap !important;
      gap: calc(6px * var(--esc)) !important;
      margin-bottom: calc(1pt * var(--esc)) !important;
    }

    .customer-info-row.single-line {
      flex-wrap: nowrap !important;
    }

    .customer-info-label,
    .customer-info-data,
    .customer-info-label *,
    .customer-info-data * {
      font-size: calc(8.5pt * var(--esc)) !important;
      line-height: 1.2 !important;
    }

    table, table * {
      font-size: calc(8.5pt * var(--esc)) !important;
    }

    table.table {
      width: 100% !important;
      border-collapse: collapse !important;
      margin: calc(4pt * var(--esc)) 0 !important;
      border: 1px solid #666 !important;
    }

    .print-renglones {
      table-layout: fixed !important;
      width: 100% !important;
      line-height: 1.2 !important;
    }

    .print-renglones th:nth-child(1), .print-renglones td:nth-child(1) { width: 6% !important; }
    .print-renglones th:nth-child(2), .print-renglones td:nth-child(2) { width: 15% !important; }
    .print-renglones th:nth-child(3), .print-renglones td:nth-child(3) { width: 40% !important; }
    .print-renglones th:nth-child(4), .print-renglones td:nth-child(4) { width: 9% !important; }
    .print-renglones th:nth-child(5), .print-renglones td:nth-child(5) { width: 15% !important; }
    .print-renglones th:nth-child(6), .print-renglones td:nth-child(6) { width: 15% !important; }

    thead {
      display: table-header-group;
    }

    tr, .customer-info-box, .payment-info-box, .volume-weight-box, .total_factura {
      page-break-inside: avoid;
      break-inside: avoid;
    }

    th, td {
      padding: calc(2pt * var(--esc)) calc(3pt * var(--esc)) !important;
      border: 1px solid #666 !important;
      vertical-align: middle;
      overflow-wrap: break-word;
    }

    .print-renglones th, .print-renglones td {
      white-space: normal;
    }

    .print-renglones th {
      background: #e7f3ff !important;
      color: #03305c !important;
    }

    .print-renglones th:nth-child(1), .print-renglones td:nth-child(1),
    .print-renglones th:nth-child(4), .print-renglones td:nth-child(4) {
      text-align: center !important;
    }

    .print-renglones th:nth-child(5), .print-renglones td:nth-child(5),
    .print-renglones th:nth-child(6), .print-renglones td:nth-child(6) {
      text-align: right !important;
      white-space: nowrap !important;
    }

    .print-renglones td:nth-child(3) {
      font-size: calc(8pt * var(--esc)) !important;
    }

    .print-renglones td:nth-child(2), .print-renglones td:nth-child(2) *,
    .print-renglones td:nth-child(4), .print-renglones td:nth-child(4) *,
    .print-renglones td:nth-child(5), .print-renglones td:nth-child(5) *,
    .print-renglones td:nth-child(6), .print-renglones td:nth-child(6) * {
      font-size: calc(10pt * var(--esc)) !important;
    }

    .cantidad {
      width: auto !important;
      text-align: center !important;
      white-space: nowrap !important;
    }

    .monto {
      text-align: right !important;
      white-space: nowrap !important;
    }

    .total_factura {
      padding: calc(2pt * var(--esc)) calc(4pt * var(--esc)) !important;
      margin: 0 0 4pt 0 !important;
      border-radius: 3px !important;
      background: #fff !important;
    }

    .total_factura, .total_factura * {
      font-size: calc(9.5pt * var(--esc)) !important;
      line-height: 1.2 !important;
    }

    .total_factura .total-value {
      font-size: calc(11pt * var(--esc)) !important;
    }

    .payment-info-box, .volume-weight-box {
      padding: calc(2pt * var(--esc)) calc(4pt * var(--esc)) !important;
      margin: 0 0 2pt 0 !important;
      border-width: 1px !important;
      page-break-inside: avoid;
      break-inside: avoid;
    }

    .payment-info-box, .payment-info-box *,
    .volume-weight-box, .volume-weight-box * {
      font-size: calc(7.5pt * var(--esc)) !important;
      line-height: 1.1 !important;
    }

    .payment-info-box p, .volume-weight-box p {
      display: inline !important;
      margin: 0 !important;
    }

    .payment-info-box .payment-info-title,
    .volume-weight-box .volume-weight-title {
      display: block !important;
      margin: 0 0 1pt 0 !important;
    }

    .payment-info-box .payment-info-paragraph {
      display: block !important;
      margin: 0 !important;
    }

    .payment-info-highlight, .payment-info-highlight * {
      font-size: calc(10pt * var(--esc)) !important;
      line-height: 1.1 !important;
      margin: 0 !important;
    }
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

<div class="header-top">

<div class="logo-block" align="center">

<img src='imagen/logomanuelferraz.png' alt='logo SevenCorp'>

</div>

<div class="guia-despacho-box">
	<div class="guia-despacho-item">
		<h4 class="text-uppercase text-secondary mb-0"><span class="font-weight-bold">Nota de Entrega Nro.: <?php echo $nro_factura; ?></span></h4>
		<h4>Fecha Nota: <?php echo $fecha_reg; ?></h4>
	</div>
</div>

</div>

<div>
<?php 

if(isset($_GET['id_cliente'])){
$sql2="SELECT * FROM tab_clientes where id_cliente = id_cliente";
$query2 = $mysqli->query($sql2);
$combobit2="<option value='Seleccione'>Seleccione</option>";
while ($row2=$query2->fetch_assoc()) { 
	$direccion=$row2['direccion'];
}
}
 ?>
<div class="customer-info-box">
<div class="customer-info-main">

	<div class="customer-info-row">
		<span class="customer-info-label">Cliente:</span>
		<span class="customer-info-data"><?php echo $_SESSION['nombres'] ; ?></span>
		<span class="customer-info-label">Cédula o Rif:</span>
		<span class="customer-info-data"><?php echo $_SESSION['cedula']; ?></span>
	</div>

	<div class="customer-info-row single-line">
		<span class="customer-info-label">Direccion:</span>
		<span class="customer-info-data"><?php echo $_SESSION['direccion'] ; ?></span>
	</div>

	<div class="customer-info-row">
		<span class="customer-info-label">Telefono:</span>
		<span class="customer-info-data"><?php echo $_SESSION['telefono']; ?></span>
		<span class="customer-info-label">Celular:</span>
		<span class="customer-info-data"><?php echo $_SESSION['celular']; ?></span>
	</div>

	<div class="customer-info-row">
		<span class="customer-info-label">Vendedor:</span>
		<span class="customer-info-data"><?php echo $_SESSION['vendedor']; ?></span>
	</div>

	<div class="customer-info-actions">
		<a id="menu" href="panel.php">Menu</a>
		<a id="volver" href="buscar_facturas_vendedores_al_cobro.php?nombre=<?php echo $_SESSION['vendedor'] ?>">Volver</a>
		<a href="#" id="Imprimir" onclick="printe()">Imprimir</a>
	</div>

</div>
</div>

</div>

<div class="table-responsive">

<?php if(isset($_SESSION['productos2'])) { ?>

<form id="formulario_renglones" method="post" action="crear_factura.php">

<table class="table table-bordered print-renglones">

  <thead>
	<tr>
	  
	  <th class='table-header' width='6%'><font size="2px">Nro.</th>
   
	  <th class='table-header' width='15%'><font size="2px">Producto</th>
	  <!--<th class='table-header' width='5%'>Volumen</th> -->	    
	  <th class='table-header' width='40%'><font size="2px">Descripción</th>
	  <th class='table-header' width='9%'><font size="2px">Cantidad</th>
	  <th class='table-header' width='15%'><font size="2px">Prec/Unit</th>
	  <th class='table-header' width='15%'><font size="2px">Prec/Total</th>
	  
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

		$cantidad2+=$_SESSION['productos2'][$nro_reglon]['cantidad'];
				$descripcion = $_SESSION['productos2'][$nro_reglon]['descripcion'];

?>

	<tr class='table-row'>
		  
		<td><font size="2px"><?php echo $_SESSION['productos2'][$nro_reglon]['orden'] ?></td>
		
		<td><font size="2px"><?php echo $_SESSION['productos2'][$nro_reglon]['producto'] ?></td>
		<!--<td align = "center"><font size="3px" color="black" ><?php echo $_SESSION['productos2'][$nro_reglon]['volumen_total']*$_SESSION['productos2'][$nro_reglon]['cantidad'] ?></td> -->		
		<td><font size="2px"><?php echo substr($descripcion, 0, 70) ?></td>
		<td><font size="2px"><div class="cantidad"><?php echo $_SESSION['productos2'][$nro_reglon]['cantidad'] ?></div></td>
		<td><font size="2px"><div class="monto"><?php echo number_format($_SESSION['productos2'][$nro_reglon]['precio']/0.80/$_SESSION['productos2'][$nro_reglon]['porcentaje'],2,',','.') ?></div></td>
		<td><font size="2px"><div class="monto"><?php echo number_format($_SESSION['productos2'][$nro_reglon]['cantidad']*$_SESSION['productos2'][$nro_reglon]['precio']/0.80/$_SESSION['productos2'][$nro_reglon]['porcentaje'],2,',','.'); ?></div></td>
	</tr>

<?php
$volumen=$volumen+$_SESSION['productos2'][$nro_reglon]['volumen_total'];
$peso=$peso+$_SESSION['productos2'][$nro_reglon]['peso_total'];
	} // for($i=0;$i<$_SESSION['total_productos'];$i++)

	//$_SESSION['totalprice']=$totalprice;

?>

  </tbody>
</table>

<div class="total_factura">

	<div class="total-line">
		<span class="total-label">Sub-Total</span>: <span class="total-value"><?php echo number_format($_GET['total']/0.80/$_SESSION['productos2'][$nro_reglon]['porcentaje'],2,',','.'); ?></span>
	</div>
	<div class="total-line">
		<span class="total-label">Descuento(%)</span>: <span class="total-value"><?php echo 0.00; ?></span>
	</div>
	<div class="total-line">
		<span class="total-label">Sub-Total</span>: <span class="total-value"><?php echo number_format($_GET['total']/0.80/$_SESSION['productos2'][$nro_reglon]['porcentaje'],2,',','.'); ?></span>
	</div>
	<div class="total-line">
		<span class="total-label">Nro. de Productos:</span> <span class="total-value"><?php echo number_format($cantidad2,0,',','.'); ?></span>
	</div>
	
</div>

<div class="volume-weight-box">
	<p class="volume-weight-title">Volumen y Peso</p>
	<p class="volume-weight-text">
		<b>Volumen:</b> <?php echo number_format($volumen,6,',','.');echo" "; echo"pies cubicos";; ?>
		<br><b>Peso:</b> <?php echo number_format($peso,4,',','.');echo" "; echo"kilos"; ?>
	</p>
</div>
</form>

<?php 

} // if(isset($_SESSION['productos2']))

?>

</div> <?php // class="table-responsive" ?>

<p>


</p>

<div class="payment-info-box">
    <p class="payment-info-title">Información de Pago</p>
    <p class="payment-info-paragraph">
        Si el Pago lo va a realizar en Bolívares el Monto es:
        <span class="payment-info-highlight">
            <?php echo number_format($_SESSION['total']/.80/$_SESSION['productos2'][$nro_reglon]['porcentaje'], 2); ?> $ x Cotización BCV
        </span>
    </p>
    <p class="payment-info-paragraph">
        Si el Pago lo va a realizar en Divisas y antes de la fecha:
        <span class="payment-info-highlight"><?php echo date("d-m-Y", $mod_date ?? time()); ?></span>,
        la nota tendrá un <span class="payment-info-highlight"><?php ECHO (1-$_SESSION['productos2'][$nro_reglon]['porcentaje'])*100?> %</span> de descuento y el monto a pagar será:
        <span class="payment-info-highlight">
            <?php echo number_format($_SESSION['total']/0.80 - ($_SESSION['productos2'][$nro_reglon]['abono_factura'] ?? 0), 2); ?><?php echo  " "; ?><?php echo "$"; ?>
        </span>
    </p>
</div>

<form id="formulario_moneda" method="post" action="return false" onsubmit="return false">

	<b>Ver factura en otra moneda: </b><select name="pass" id="pass"><?php echo $combobit2;?></select>
	<button class="btn btn-xs btn-success" name="submit3" onclick="Validar2(1,document.getElementById('pass').value);" style="font-family: Arial; font-size: 12pt;"><b>Vista</b></button></p>

</form>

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
$sql1="UPDATE tab_facturas_reng AS C  INNER JOIN tab_productos as v on c.id_producto=v.id_producto set c.volumen=v.volumen, c.volumen_total = v.volumen*c.cantidad  WHERE c.id_factura = " . (int)($id_factura ?? 0) . "";
$query = $mysqli->query($sql1);

$sql1="UPDATE tab_facturas_reng AS C  INNER JOIN tab_productos as v on c.id_producto=v.id_producto set c.peso=v.peso, c.peso_total = v.peso*c.cantidad WHERE c.id_factura = " . (int)($id_factura ?? 0) . "";
$query = $mysqli->query($sql1);
?>
</script>

<div class="usuario3">
<a id="menu" href="panel.php">Menu</a>
<a id="volver" href="facturas.php?id_vendedor=<?php echo $_SESSION['id_vendedor'] ?>">Volver</a>
<a href="#" id="Imprimir" onclick="printe()">Imprimir</a>  
</div>
<div id="resultado"></div>
</div>		
</body>
</html>
