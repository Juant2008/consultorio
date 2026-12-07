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
  .usuario3 {

	color:black;
	font-size:16px;
	
  }
  .total_factura{

  	text-align:right;
  	font-size:16px;

  }

  .cantidad{

  	width:65px;
  	text-align:center;

  }

  .monto{

	text-align:right;  	

  }

  #pass{

  	width:120px;
  	height: 25px;

  }
       @media print {
    a {display:none} 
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

<div align="right" style="float:right;">

<img src='imagen/logomanuelferraz.png' alt='logo SevenCorp' width='90%' height=''>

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
<p class="usuario2">
	<b><font size="4px">Nota de Entrega Nro.:</font> <font size="5px"> <?php echo $nro_factura; ?></font>
	<font size="3px">Fecha Nota: </font><font size="4px"><font size="3px"><?php echo $fecha_reg; ?></font><br/>
	<font size="4px">Cliente:</font><font size="3px"> <?php echo $_SESSION['nombres'] ; ?></font><br/>
	<font size="4px">Direccion:</font><font size="3px"> <?php echo $_SESSION['direccion'] ; ?></font><br>
	<font size="4px">Cédula o Rif: </font><font size="3px"><?php echo $_SESSION['cedula']; ?> </font>
	<font size="4px">Telefono: </font><font size="3px"><?php echo $_SESSION['telefono']; ?> </font>
	<font size="4px">Celular: </font><font size="3px"><?php echo $_SESSION['celular']; ?> </font>

	<br/>

		<b>Vendedor:</b> <?php echo $_SESSION['vendedor']; ?>
		<br/>

</p>
<div class ="a">
<a id="menu" href="panel.php">Menu</a>
<a id="volver" href="buscar_facturas_vendedores_al_cobro.php?nombre=<?php echo $_SESSION['vendedor'] ?>">Volver</a>
<a href="#" id="Imprimir" onclick="printe()">Imprimir</a>  
</div>

</div>

<div class="table-responsive">

<?php if(isset($_SESSION['productos2'])) { ?>

<form id="formulario_renglones" method="post" action="crear_factura.php">

<table class="table table-bordered">

  <thead>
	<tr>
	  
	  <th class='table-header' width='5%'><font size="2px">Nro.</th>
  
	  <th class='table-header' width='5%'><font size="2px">Producto</th>
	  <!--<th class='table-header' width='5%'>Volumen</th> -->	    
	  <th class='table-header' width='50.5%'><font size="2px">Descripción</th>
	  <th class='table-header' width='2%'><font size="2px">Cantidad</th>
	  <th class='table-header' width='2%'><font size="2px">Prec/Unit</th>
	  <th class='table-header' width='2%'><font size="2px">Prec/Total</th>
	  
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

	<b><font size="2px">Sub-Total</b>: <?php echo number_format($_GET['total']/0.80/$_SESSION['productos2'][$nro_reglon]['porcentaje'],2,',','.'); ?>
	<br/>
	<b><font size="2px">Descuento(%)</b>: <?php echo 0.00; ?>
	<br/>
	<b><font size="2px">Sub-Total</b>: <?php echo number_format($_GET['total']/0.80/$_SESSION['productos2'][$nro_reglon]['porcentaje'],2,',','.'); ?>
	<br/>
	<b><font size="2px">Nro. de Productos:</b> <?php echo number_format($cantidad2,0,',','.'); ?>
	
</div>
	<b>Volumen:</b> <?php echo number_format($volumen,6,',','.');echo" "; echo"pies cubicos";; ?>
	<br><b>Peso:</b> <?php echo number_format($peso,4,',','.');echo" "; echo"kilos"; ?>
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
            <font size="6px" align="left"><?php echo number_format($_SESSION['total']/.80/$_SESSION['productos2'][$nro_reglon]['porcentaje'], 2); ?> </font>$ x Cotización BCV
        </span>
    </p>
    <p class="payment-info-paragraph">
        Si el Pago lo va a realizar en Divisas y antes de la fecha:
        <span class="payment-info-highlight"><?php echo date("d-m-Y", $mod_date); ?></span>,
        la nota tendrá un <font size="4px" face="Verdana" color="black" align = "center"> <?php ECHO (1-$_SESSION['productos2'][$nro_reglon]['porcentaje'])*100?> %</font> de descuento y el monto a pagar será:
        <span class="payment-info-highlight">
            <font size="4px" face="Verdana" color="black" align = "center"><?php echo number_format($_SESSION['total']/0.80 - ($_SESSION['productos2'][$nro_reglon]['abono_factura'] ?? 0), 2); ?><?php echo  " "; ?><?php echo "$"; ?></font>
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
</html>+