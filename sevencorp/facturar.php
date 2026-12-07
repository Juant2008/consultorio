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
  $total_precio=$_GET['total_desc'];
  $total_productos=0;
	$id_factura=$_GET['id_factura'];	
	$id_pedido=$_GET['id_pedido'];		
	$id_usuario=$_SESSION['id_usuario'];
	$fecha_reg=$_GET['fecha_reg'];
	$total=$_GET['total'];
	$nombres=$_GET['nombres'];
	$direccion=$_GET['direccion'];	
	$descuento=$_GET['descuento'];
	$total_desc=$_GET['total_desc'];
	$id_cliente=$_GET['id_cliente'];
	$cedula=$_GET['cedula'];
	$telefono=$_GET['telefono'];
	$id_vendedor=$_GET['id_vendedor'];
	$vendedor=$_GET['vendedor'];
	$zona=$_GET['zona'];
	$celular=$_GET['celular'];
	$volumen=0;
  $peso=0;
	$_SESSION['nombres']=$_GET['nombres'];
	$_SESSION['id_factura_rep']=$id_factura;

	$_SESSION['fecha_reg_rep']=$fecha_reg;
	$_SESSION['total']=$total;
	$_SESSION['nombres']=$_GET['nombres'];
	$_SESSION['descuento_rep']=$descuento;
	$_SESSION['total_desc']=$total_desc;

	$sql="SELECT *,tab_pedidos_reng.id_fact_reng, tab_pedidos_reng.id_factura, ";
  	$sql.="tab_pedidos_reng.nro_reglon, tab_pedidos_reng.id_producto, ";
  	$sql.="tab_productos.producto, tab_productos.descripcion, ";
  	$sql.="tab_pedidos_reng.cantidad, tab_pedidos_reng.precio_unitario, ";
  	$sql.="tab_pedidos_reng.precio_total FROM tab_productos ";
    $sql.="INNER JOIN tab_pedidos_reng ON (tab_productos.id_producto = tab_pedidos_reng.id_producto) ";
	  $sql.="WHERE (tab_pedidos_reng.id_factura = ".$id_pedido.") ";
	  $sql.="ORDER BY tab_pedidos_reng.nro_reglon";

	$row = $mysqli->query($sql);
	//$fila = $row->fetch_assoc();
echo $id_pedido;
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
				"peso_total"  => $fila['peso_total'],					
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
<title>SevenCorp - Pedido Nº <?php echo  $_GET['nro_factura'];echo  " ";echo  $_SESSION['nombres']   ?> </title>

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
	<?php 

	$valores_fecha_act = explode('-', $_SESSION['fecha']);
$fecha_act=$valores_fecha_act[2]."-".$valores_fecha_act[1]."-".$valores_fecha_act[0];
$hora_actual=$_SESSION['hora_actual'];
$sql="SELECT * FROM tab_correlativos";
$query = $mysqli->query($sql);
$row=$query->fetch_assoc();

$nro_factura=$row["nro_factura"];
$nro_factura_nuevo=$nro_factura+1;
$comision=$total_desc-($total_desc*0.90);
	echo $fecha_act;
	echo $nro_factura_nuevo;
	echo $id_pedido;





$sql3="SELECT *,id_factura, nro_factura FROM tab_facturas WHERE (nro_factura = ".$nro_factura_nuevo.")";
$query3=$mysqli->query($sql3);
$row3=$query3->fetch_assoc();
$id_factura=$row3["id_factura"];


$sql2="UPDATE tab_pedidos set facturado = 'SI'  WHERE id_factura = $id_pedido ";
$query2=$mysqli->query($sql2);


$sql3="INSERT INTO tab_facturas (id_factura, nro_factura, fecha_reg, hora_reg, id_cliente,nombres,apellidos,direccion,telefono,celular,cedula, total,descuento,total_desc, anulado,id_user,id_vendedor,tipo_precio,dias_credito,rif,facturado,volumen,peso,oferta,pagada,dias_pago,vendedor,nombre,celular_vendedor,comision,comision,pagada,entregada,zona,comision_cliente_nuevo,comision_por_despacho,direcciongoogle,id_transporte,comision_transporte,comision_transporte_pagada,abono_factura) select id_factura, '', fecha_reg,  hora_reg, id_cliente,nombres,apellidos,direccion,telefono,celular,cedula, total,descuento,total_desc, anulado,id_user,id_vendedor,tipo_precio,dias_credito,rif,facturado,volumen,peso,oferta,pagada,dias_pago,vendedor,nombre,celular_vendedor,comision,comision,pagada,entregada,zona,comision_cliente_nuevo,comision_por_despacho,direcciongoogle,id_transporte,comision_transporte,comision_transporte_pagada,abono_factura from tab_pedidos  WHERE id_factura = $id_pedido";
if (! $sql3) {
    echo "Error en la inserción: " . $mysqli->error;}
$query3=$mysqli->query($sql3);

$sql4="INSERT INTO 
tab_facturas_reng (
'', nro_factura, fecha_reg, hora_reg, id_cliente,nombres,apellidos,direccion,telefono,celular,cedula, total,descuento,total_desc, anulado,id_user,id_vendedor,tipo_precio,dias_credito,rif,facturado,volumen,peso,oferta,pagada,dias_pago,vendedor,nombre,celular_vendedor,comision,comision,pagada,entregada,zona,comision_cliente_nuevo,comision_por_despacho,direcciongoogle,id_transporte,comision_transporte,comision_transporte_pagada,abono_factura) 
select id_factura, nro_factura, fecha_reg,  hora_reg, id_cliente,nombres,apellidos,direccion,telefono,celular,cedula, total,descuento,total_desc, anulado,id_user,id_vendedor,tipo_precio,dias_credito,rif,facturado,volumen,peso,oferta,pagada,dias_pago,vendedor,nombre,celular_vendedor,comision,comision,pagada,entregada,zona,comision_cliente_nuevo,comision_por_despacho,direcciongoogle,id_transporte,comision_transporte,comision_transporte_pagada,abono_factura from tab_pedidos_reng 
  WHERE id_factura = $id_pedido";
$query4=$mysqli->query($sql4);


// Buscar id_factura


	







// Guarda datos en tab_correlativos
$sql3="UPDATE tab_correlativos SET nro_factura=$nro_factura_nuevo";
$query3=$mysqli->query($sql3);      



//Guarda datos en tab_facturas_reng


$sql1="UPDATE tab_facturas AS C  INNER JOIN tab_vendedores as v on c.vendedor=v.nombre set c.id_vendedor=v.id_vendedor ";
$query = $mysqli->query($sql1);

$sql5="UPDATE tab_facturas AS C  INNER JOIN tab_vendedores as v on c.vendedor=v.nombre set c.cedula_vendedor=v.cedula_vendedor ";
$query = $mysqli->query($sql5);
$sql6="UPDATE tab_facturas AS C  INNER JOIN tab_vendedores as v on c.vendedor=v.nombre set c.celular_vendedor=v.celular_vendedor ";
$query = $mysqli->query($sql6);
$sql7="UPDATE tab_facturas_reng AS C  INNER JOIN tab_facturas as v on c.id_factura=v.id_factura set c.fecha_reg=v.fecha_reg ";
$query = $mysqli->query($sql7);
$sql8="UPDATE tab_facturas_reng AS C  INNER JOIN tab_productos as v on c.id_producto=v.id_producto set c.margen=v.margen ";
$query = $mysqli->query($sql8);
$sql9="UPDATE tab_facturas_reng AS C  INNER JOIN tab_productos as v on c.id_producto=v.id_producto set c.tipo=v.tipo ";
$query = $mysqli->query($sql9);
$sq21="UPDATE tab_facturas_reng AS C  INNER JOIN tab_facturas as v on c.id_factura=v.id_factura set c.id_cliente=v.id_cliente ";
$query = $mysqli->query($sq21);
$sq22="UPDATE tab_facturas_reng AS C  INNER JOIN tab_facturas as v on c.id_factura=v.id_factura set c.fecha_reg=v.fecha_reg ";
$query = $mysqli->query($sq22);

 $sql19="UPDATE tab_pedidos SET facturado = 'SI' ";
    $sql19.="WHERE (id_factura = ".$id_pedido.")"; 

    $query19 = $mysqli->query($sql9);

//Guarda datos en tab_facturas_monedas
$sql5="SELECT moneda, valor_cambio FROM tab_monedas ORDER BY id_moneda";
$query5=$mysqli->query($sql5);
while ($row5=$query5->fetch_assoc()) {

	$moneda5=$row5['moneda'];
	$valor_cambio5=$row5['valor_cambio'];

	$sql6="INSERT INTO tab_facturas_monedas (id_factura,moneda,valor_cambio) ";
	$sql6.="VALUES ('$id_factura','$moneda5','$valor_cambio5')";
	$query6=$mysqli->query($sql6);

}//$row5=$query5->fetch_assoc()

// Chequea si el cliente tiene movimientos
$sql8="SELECT movimiento "; 
$sql8.="FROM tab_clientes WHERE (id_cliente = $id_cliente)";

$query8 = $mysqli->query($sql8);
$row8=$query8->fetch_assoc();
$movimiento8=$row8['movimiento'];

if($movimiento8=='no'){

	$sql9="UPDATE tab_clientes SET movimiento = 'si' ";
	$sql9.="WHERE (tab_clientes.id_cliente = ".$id_cliente.")"; 

	$query9 = $mysqli->query($sql9);

}

$id_usuario_cp=$_SESSION["id_usuario"];

// Chequea si el usuario tiene movimientos
$sql8="SELECT movimiento "; 
$sql8.="FROM tab_usuarios WHERE (id_usuario = $id_usuario_cp)";

$query8 = $mysqli->query($sql8);
$row8=$query8->fetch_assoc();
$movimiento8=$row8['movimiento'];

if($movimiento8=='no'){

    $sql9="UPDATE tab_usuarios SET movimiento = 'si' ";
    $sql9.="WHERE (id_usuario = ".$id_usuario_cp.")"; 

    $query9 = $mysqli->query($sql9);

}
?>
<div class="container">

<br/>

<div>

<div align="right" style="float:right;">

<img src='imagen/imgvenezon1.png' alt='logo SevenCorp' width='30%' height='auto'>

<img src='imagen/qr-code.png' alt='logo SevenCorp' width='10%' height='auto'>

</div>

<div>

<p class="usuario2">
	<br><font size="3px">Fecha Nota: </font><font size="4px"><font size="3px"><?php echo $fecha_reg; ?></font>
	<font size="5px">Nota Nro.:</font> <font size="6px"> <?php echo $nro_factura; ?></font><br>


	<font size="6px">Cliente:</font><font size="5px"> <?php echo $_SESSION['nombres'] ; ?></font>
	<br>	<font size="6px">Direccion:</font><font size="5px"> <?php echo $_SESSION['direccion'] ; ?></font>
	<font size="5px">Cédula o Rif: </font><font size="5px"><?php echo $_SESSION['cedula']; ?> </font>
	<font size="5px">Telefono: </font><font size="5px"><?php echo $_SESSION['telefono']; ?> </font>
	<font size="5px">Celular: </font><font size="5px"><?php echo $_SESSION['celular']; ?> </font>


		<br/>


		<b>Vendedor:</b> <?php echo $_SESSION['nombre']; ?>
		<br/>

</p>
<a id="menu" href="panel.php">Menu</a>
<a id="volver" href="buscar_pedidos.php?id_cliente=<?php echo $_SESSION['id_cliente'] ?>">Volver</a>
<a href="#" id="Imprimir" onclick="printe()">Imprimir</a>  
</div>


</div>

<div class="table-responsive">

<?php if(isset($_SESSION['productos2'])) { ?>

<form id="formulario_renglones" method="post" action="crear_factura.php">

<table class="table table-bordered">

  <thead>
	<tr>
	  
	  <th class='table-header' width='5%'>Nro.</th>
	  <th class='table-header' width='12%'>Producto</th>
	  <!--<th class='table-header' width='5%'>Volumen</th> -->	    
	  <th class='table-header' width='37.5%'>Descripción</th>
	  <th class='table-header' width='10%'><div style="vertical-align:middle">Equivalencias</div></th>	  
	  <th class='table-header' width='5%'>Cantidad</th>
	  <th class='table-header' width='10%'>Prec/Unit</th>
	  <th class='table-header' width='10%'>Prec/Total</th>
	  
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

?>

	<tr class='table-row'>
		  <?php $total_precio=$_SESSION['productos2'][$nro_reglon]['cantidad']*$_SESSION['productos2'][$nro_reglon]['precio']; ?>
		<td><?php echo $_SESSION['productos2'][$nro_reglon]['orden'] ?></td>
		<td><?php echo $_SESSION['productos2'][$nro_reglon]['producto'] ?></td>
		<!--<td align = "center"><font size="3px" color="black" ><?php echo $_SESSION['productos2'][$nro_reglon]['volumen_total']*$_SESSION['productos2'][$nro_reglon]['cantidad'] ?></td> -->		
		<td><?php echo $_SESSION['productos2'][$nro_reglon]['descripcion'] ?></td>
		<td><?php echo $_SESSION['productos2'][$nro_reglon]['equivalencia'] ?></td>		
		<td><div class="cantidad"><?php echo $_SESSION['productos2'][$nro_reglon]['cantidad'] ?></div></td>
		<td><div class="monto"><?php echo number_format($_SESSION['productos2'][$nro_reglon]['precio'],2,',','.') ?></div></td>
		<td><div class="monto"><?php echo number_format($_SESSION['productos2'][$nro_reglon]['cantidad']*$_SESSION['productos2'][$nro_reglon]['precio'],2,',','.'); ?></div></td>
		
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

	<b>Sub-Total</b>: <?php echo number_format($_SESSION['total'],2,',','.'); ?>
	<br/>
	<b>Descuento(%)</b>: <?php echo number_format($_SESSION['descuento_rep'],2,',','.'); ?>
	<br/>
	<b>Total</b>: <?php echo number_format($_SESSION['total_desc'],2,',','.'); ?>
	<br/>
	<b>Nro. de Productos:</b> <?php echo number_format($cantidad2,0,',','.'); ?>
	
</div>
	<b>Volumen:</b> <?php echo number_format($volumen,6,',','.');echo" "; echo"pies cubicos";; ?>
	<b>Peso:</b> <?php echo number_format($peso,4,',','.');echo" "; echo"kilos"; ?>	
</form>

<?php 

} // if(isset($_SESSION['productos2']))

?>


</div>
	<b>Dirección:</b> Torre Xpress Macaracuay.
	<br/>
	<b>Telf:</b>0412 7021516  /  0212 9885266.



<form id="formulario_moneda" method="post" action="return false" onsubmit="return false">

	<b>Ver factura en otra moneda: </b><select name="pass" id="pass"><?php echo $combobit2;?></select>
	<button class="btn btn-xs btn-success" name="submit3" onclick="Validar2(1,document.getElementById('pass').value);" style="font-family: Arial; font-size: 12pt;"><b>Vista</b></button></p>

</form>

 </p>
</center>
<p>
	</p>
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
$sql1="UPDATE tab_pedidos SET facturado = 'SI' where id_factura=$id_pedido ";
$query = $mysqli->query($sql1);

   

    $query19 = $mysqli->query($sql9);
$sql1="UPDATE tab_pedidos_reng AS C  INNER JOIN tab_productos as v on c.id_producto=v.id_producto set c.volumen=v.volumen, c.volumen_total = v.volumen*c.cantidad  WHERE c.id_factura = " . (int)($id_factura ?? 0) . "";
$query = $mysqli->query($sql1);

$sql1="UPDATE tab_pedidos_reng AS C  INNER JOIN tab_productos as v on c.id_producto=v.id_producto set c.peso=v.peso, c.peso_total = c.peso*c.cantidad";
$query = $mysqli->query($sql1);
?>
</script>

<div class="usuario3">
<a id="menu" href="panel.php">Menu</a>
<a id="volver" href="buscar_pedidos.php?id_cliente=<?php echo $_SESSION['id_cliente'] ?>">Volver</a>
<a href="#" id="Imprimir" onclick="printe()">Imprimir</a>  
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
<div id="resultado"></div>
</div>		
</body>
</html>