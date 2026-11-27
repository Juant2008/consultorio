<?php

require("coneccion/connection.php");
require_once(__DIR__ . '/includes/remote_retry.php');
session_start();

// Si se cerro la sesión por otro lado
$definido=isset($_SESSION['usuario']);
// No está definido la variable
if ($definido==false){

	header("Location:error1.php");
	exit();
         
}

//echo "Funciona ...";
//echo $_SESSION['cantidad3'][2];
//echo $_SESSION['orden3'];
//exit();

// Chequea si hay un valor vacio
// for($i=0;$i<$_SESSION['total_productos'];$i++)

// Chequea si hay existencia



/*

$_SESSION['carrito'][$i]['precio']
$_SESSION['carrito'][$i]['cantidad']

$_SESSION['id_cliente']
$_SESSION["id_usuario"]
$_SESSION['fecha']

$valores[0], año
$valores[1], mes
$valores[2], dia

*/
$nro_factura=$_GET['nro_factura'];
$id_transporte=$_GET['id_transporte'];
$transporte=$_SESSION['transporte'];
$fecha=date('Y-m-d');

// Guarda datos en tab_facturas
$sql2="UPDATE tab_facturas set comision_transporte_pagada = 'SI' WHERE id_transporte = $id_transporte ";
$query2=$mysqli->query($sql2);
// antes sólo se escribía en local: ahora se replica al remoto (o queda encolado)
rr_ejecutar_remoto($sql2, array(), 'pago comision transporte id ' . $id_transporte);





$_SESSION['factura_guardada']="si";
echo "<script>location.href = 'comision_transporte.php?id_transporte=$id_transporte'</script>";

?>