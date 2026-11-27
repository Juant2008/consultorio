<?php


require("coneccion/connection.php");
session_start();

// Si se cerro la sesión por otro lado
$definido=isset($_SESSION['usuario']);
// No está definido la variable
if ($definido==false){

	header("Location:error1.php");



	exit();
         
}

$nro_factura=$_GET['nro_factura'];



// Guarda datos en tab_facturas
$sql2="UPDATE tab_facturas set comision_pagada = 'SI'  WHERE nro_factura = $nro_factura ";
$query2=$mysqli->query($sql2);

require("coneccion/conexion_sevencorp.php");
require_once(__DIR__ . '/includes/remote_retry.php');

$sql2="UPDATE tab_facturas set comision_pagada = 'SI'  WHERE nro_factura = $nro_factura ";
rr_ejecutar_remoto($sql2, array(), 'pago comision zelle nro ' . $nro_factura);

$fecha=date('Y-m-d');

$operacion="PAGOS";
$divisa="DOLARES";
$bancoorigen="WELLS FARGO";
$bancodestino="";
$nombre=$_GET['vendedor'];
$tiposalida="COMISIONES";
$quienrecibe=$_GET['vendedor'];
$indiquegasto=0;
$impuesto=0;
$razondeposito='<p>PAGO COMISION '.$_GET['vendedor']. ' Nota # '.$_GET['nro_factura'].'   </p>';
$razon        ='<p>PAGO COMISION '.$_GET['vendedor']. ' Nota # '.$_GET['nro_factura'].'   </p>';
$flete=0;
$proveedor=0;
$numerofactura=$_GET['nro_factura'];
$nombres=$_GET['nombres'];
$cliente=$_GET['nombres'];
$monto= $_GET['total'];
$comision=  $_GET['comision'];

require("coneccion/conexion5.php");



		  	mysqli_query($conexion, "INSERT INTO registroone4cars 
			  (ID,   
			  fecha,   
			  operacion,   
			  bancoorigen,   
			  bancodestino,   
			  tiposalida,    
			  quienrecibe,    
			  indiquegasto,  
			  impuesto,    
			  razondeposito,   
			  flete,    
			  proveedor,    
			  cliente, 
			  numerofactura,    
			  monto,   
			  divisa,     
			  razon) 
			    values 
			  ('0',
			  '$fecha',
			  '$operacion',
			  '$bancoorigen',
			  '$bancodestino', 
			  '$tiposalida', 
			  '$quienrecibe', 
			  '$indiquegasto', 
			  '$impuesto', 
			  '$razondeposito', 
			  '$flete', 
			  '$proveedor', 
			  '$cliente',
			  '$numerofactura', 
			  '$comision', 
			  '$divisa', 
			  '$razon'  )");
			  echo "Registro Agregado";
		  





$_SESSION['factura_guardada']="si";
echo "<script>location.href = 'comision_facturas_vendedores.php'</script>";

?>