<?php

require("coneccion/connection.php");
require_once(__DIR__ . '/includes/remote_retry.php');
date_default_timezone_set('America/Caracas');
session_start();

// La factura se graba primero en LOCAL (fuente de verdad). Guardamos las SQL
// resultantes para que el REMOTO inserte exactamente los mismos valores; antes
// se recalculaban desde tab_productos remota y mezclaban variables residuales.
$cf_sql_remoto = array('renglones' => array());
$errores_remoto = array();

function cf_remote_query($mysqli_web, $sql, $descripcion, &$errores) {
    $ok = ($mysqli_web instanceof mysqli) ? (bool)$mysqli_web->query($sql) : false;
    if (!$ok) {
        $error = ($mysqli_web instanceof mysqli) ? $mysqli_web->error : 'sin conexión remota';
        error_log('crear_factura_nuevo_validar [' . $descripcion . ']: ' . $error);
        rr_ejecutar_remoto($sql, array(), $descripcion);
        $errores[] = $descripcion;
    }
    return $ok;
}

// Si se cerro la sesión por otro lado
$definido=isset($_SESSION['usuario']);
// No está definido la variable
if ($definido==false){

	header("Location:error1.php");
	exit();
         
}

$porcentaje = null;

// Verifica si la conexión fue exitosa antes de realizar la consulta
if ($mysqli->connect_errno) {
    // Si la conexión falló, no se puede realizar la consulta
    // La variable $porcentaje ya está en null, lo cual es correcto.
} else {
    // Consulta para seleccionar el valor de la columna 'porcentaje'
    // Se usa LIMIT 1 para obtener solo el primer registro, lo cual es más eficiente
    $sql = "SELECT porcentaje FROM tab_porcentaje LIMIT 1";

    // Ejecutar la consulta
    $resultado = $mysqli->query($sql);

    // Si la consulta fue exitosa y devolvió un registro
    if ($resultado && $resultado->num_rows > 0) {
        // Obtener el registro como un array asociativo
        $fila = $resultado->fetch_assoc();
        
        // Guardar el valor del campo 'porcentaje' en la variable
        $porcentaje = $fila['porcentaje'];
        
        // Liberar el resultado
        $resultado->free();
    }
}

// Cierra la conexión a la base de datos cuando ya no se necesita
// Se recomienda hacer esto al final del script.
// $mysqli->close();

$_SESSION['porcentaje']=$porcentaje;
$entregada="NO";
//echo "Funciona ...";
//echo $_SESSION['cantidad3'][2];
//echo $_SESSION['orden3'];
//exit();

// Chequea si hay un valor vacio
for($i=1;$i<=$_SESSION['total_productos'];$i++){

	if(empty($_SESSION['carrito'][$i]['cantidad'])){

		$_SESSION['nro_reglon_nulo']=$i;
		$_SESSION['cantidad_nulo']="si";

		//echo "<p style='font-family: Arial; font-size: 11pt; color: red'>Debes introducir la cantidad en el reglon nro.".$_SESSION['carrito'][$i]['orden']."</p>";

		echo "<script>location.href = 'crear_factura_nuevo.php'</script>";
		exit();

	}
	
} // for($i=0;$i<$_SESSION['total_productos'];$i++)

// Chequea si hay existencia
for($i=1;$i<=$_SESSION['total_productos'];$i++){

	$id_producto_b=$_SESSION['carrito'][$i]['id_producto'];

	// Buscar id_producto
	$sql3="SELECT *,id_producto, cantidad_producto, cantidad_venta, cantidad_existencia FROM tab_productos WHERE (id_producto = ".$id_producto_b.")";
	$query3=$mysqli->query($sql3);
	$row3=$query3->fetch_assoc();

	if($query3->num_rows==0){

    	$existencia_b=0;

	}else{

		$existencia_b=$row3["cantidad_existencia"];
		$nor_ventas_b=$row3["cantidad_venta"];
		$tipo=$row3["tipo"];
	}	

	//echo $_SESSION['carrito'][$i]['orden'];
	//exit();

	if($_SESSION['carrito'][$i]['cantidad']>$existencia_b){

		$_SESSION['hay_existencia_b']="no";
		$_SESSION['orden_b']=$_SESSION['carrito'][$i]['orden'];
				
		echo "<script>location.href = 'crear_factura_nuevo.php'</script>";
		exit();

	}else{

		$existencia_bd=$existencia_b-$_SESSION['carrito'][$i]['cantidad'];
		$nor_ventas_bd=$nor_ventas_b+$_SESSION['carrito'][$i]['cantidad'];

		// Guarda datos 
		$sql="UPDATE tab_productos SET cantidad_existencia = '".$existencia_bd."', cantidad_venta = '".$nor_ventas_bd."' ";
		$sql.="WHERE (tab_productos.id_producto = ".$id_producto_b.")";

		$query = $mysqli->query($sql);

		$sql="UPDATE tab_productos_nuevos SET cantidad_existencia = '".$existencia_bd."', cantidad_venta = '".$nor_ventas_bd."' ";
		$sql.="WHERE (tab_productos_nuevos.id_producto = ".$id_producto_b.")";

		$query = $mysqli->query($sql);
	}
	
} // for($i=0;$i<$_SESSION['total_productos'];$i++)

$total_productos=0;
// Chequea totales
for($i=1;$i<=$_SESSION['total_productos'];$i++){

	$total_productos=$total_productos+$_SESSION['carrito'][$i]['cantidad']*$_SESSION['carrito'][$i]['precio'];
	
} // for($i=0;$i<$_SESSION['total_productos'];$i++)

if($total_productos!=$_SESSION['totalprice']){

	echo "<p style='font-family: Arial; font-size: 11pt; color: red'>Totales no coinciden</p>";
	exit();

}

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
$id_vendedor=$_SESSION['id_vendedor'];
$vendedor=$_SESSION['vendedor'];
$nombre=$_SESSION['vendedor'];
$direccion=$_SESSION['direccion'];
$telefono=$_SESSION['telefono'];
$celular=$_SESSION['celular'];
$zona=$_SESSION['zona'];
$nombre=$_SESSION['nombre'];
$id_cliente=$_SESSION['id_cliente'];
$nombres=$_SESSION['nombres'];
$cedula=$_SESSION['cedula'];
$id_usuario=$_SESSION["id_usuario"];
$total_precio=$_SESSION['totalprice'];
$descuento=$_SESSION['descuento'];
$total_desc=$_SESSION['total_desc'];
if ($id_vendedor== "OFICINA")
{$comision=0;}
elseif ($vendedor== "MANUEL FERRAZ") 
{$comision=0;}
elseIF ($tipo== "GRAN MAYOR CON DESCUENTO"){
$comision=$_SESSION['total_desc']*0.05;
}ELSE{
$comision=$_SESSION['total_desc']*0.1;
	}


if ($id_vendedor=20 or $id_cliente = 188 ) {
$entregada="SI";
}

$fecha=date('Y-m-d');


$fecha = date('Y-m-d');

// FIX: Si la sesión no tiene la hora, la definimos ahora mismo para evitar el Warning
if (!isset($_SESSION['hora_actual'])) {
    $hora_actual = date('H:i:s');
} else {
    $hora_actual = $_SESSION['hora_actual'];
}
$sql="SELECT * FROM tab_correlativos";
$query = $mysqli->query($sql);
$row=$query->fetch_assoc();

$nro_factura=$row["nro_factura"];
$nro_factura_nuevo=$nro_factura+1;

if ($id_cliente==955) {
$total_desc=$total_precio*0.90*0.95;}

if ($id_cliente==714) {
$total_desc=$total_precio*0.90*0.95;}

if ($id_cliente==516) {
$total_desc=$total_precio*0.95;}

// Guarda datos en tab_facturas
$sql2="INSERT INTO tab_facturas (nro_factura,fecha_reg,hora_reg,id_cliente,  nombres, cedula, rif,direccion, telefono, celular,  total,descuento,total_desc,id_user, id_vendedor, pagada, comision_pagada,vendedor, nombre,  comision,entregada,zona,descuento_pago,reportado,cobrado,facturado,porcentaje) ";
$sql2.="VALUES ('$nro_factura_nuevo','$fecha','$hora_actual','$id_cliente', '$nombres', '$cedula', '$cedula','$direccion', '$telefono', '$celular',  '$total_precio','$descuento','$total_desc','$id_usuario', '$id_vendedor', 'NO', 'NO','$vendedor', '$vendedor',  '$comision','NO','$zona','SI','NO','NO','NO','$porcentaje')";
$query2=$mysqli->query($sql2);
$cf_sql_remoto['factura'] = $sql2; // misma cabecera (misma hora) en remoto
// Buscar id_factura
$sql3="SELECT id_factura, nro_factura FROM tab_facturas WHERE (nro_factura = ".$nro_factura_nuevo.")";
$query3=$mysqli->query($sql3);
$row3=$query3->fetch_assoc();

// Guarda datos en tab_correlativos
$sql3="UPDATE tab_correlativos SET nro_factura=$nro_factura_nuevo";
$query3=$mysqli->query($sql3);      

$id_factura=$row3["id_factura"];

//Guarda datos en tab_facturas_reng
for($i=1;$i<=$_SESSION['total_productos'];$i++){

	$id_orden=$_SESSION['carrito'][$i]['orden'];
	$id_producto=$_SESSION['carrito'][$i]['id_producto'];
    // FIX 1: Definir la variable producto que faltaba
    $producto=$_SESSION['carrito'][$i]['producto']; 
	$cantidad=$_SESSION['carrito'][$i]['cantidad'];
	$precio_unitario=$_SESSION['carrito'][$i]['precio'];
	$precio_total=$_SESSION['carrito'][$i]['cantidad']*$_SESSION['carrito'][$i]['precio'];
	$precio_unitario_desc=$precio_unitario-$precio_unitario*$descuento/100;
	$sql4="SELECT *,precio_compra "; 
  	$sql4.="FROM tab_productos WHERE (id_producto = $id_producto)";
  	$query4 = $mysqli->query($sql4);
  	$row4=$query4->fetch_assoc();
   	$precio_costo=$row4['precio_cif'];
  	$margen=$row4['margen_minimo'];
    $margen_distribuidor=$row4['margen_distribuidor_minimo'];
  	$costo_distribuidor=$precio_costo/$margen_distribuidor;
  	$utilidad=((($precio_costo/$margen))-$precio_costo)*$cantidad ;
  	$utilidad_distribuidor=(($costo_distribuidor / $margen_distribuidor) - $costo_distribuidor) * $cantidad; 
  	$volumen=$row4['volumen'];
	$peso=$row4['peso'];  	
  	$volumen_total=$row4['volumen']*$cantidad;
	$peso_total=$row4['peso']*$cantidad; 	 	

$sql4="INSERT INTO tab_facturas_reng (id_factura,nro_reglon,id_producto,producto,cantidad,precio_unitario,precio_total,descuento,precio_unitario_desc,precio_costo,volumen,peso,volumen_total,peso_total,margen,utilidad,margen_distribuidor,utilidad_distribuidor,tipo,porcentaje) ";

	$sql4.="VALUES ('$nro_factura_nuevo','$id_orden','$id_producto','$producto','$cantidad','$precio_unitario','$precio_total','$descuento','$precio_unitario_desc','$precio_costo','$volumen','$peso','$volumen_total','$peso_total','$margen','$utilidad','$margen_distribuidor','$utilidad_distribuidor','$tipo','$porcentaje')";

	$query4=$mysqli->query($sql4);
	$cf_sql_remoto['renglones'][] = $sql4; // VALUES congelados en LOCAL para el remoto
} // for($i=1;$i<=$_SESSION['total_productos'];$i++)


$sql9="UPDATE tab_facturas_reng AS c INNER JOIN tab_productos  as v on c.id_producto =v.id_producto set c.tipo              =v.tipo ";
$query = $mysqli->query($sql9);
$sq21="UPDATE tab_facturas_reng AS c INNER JOIN tab_facturas   as v on c.id_factura  =v.id_factura  set c.id_cliente        =v.id_cliente ";
$query = $mysqli->query($sq21);
$sql7="UPDATE tab_facturas_reng AS c INNER JOIN tab_facturas   as v on c.id_factura  =v.id_factura  set c.fecha_reg         =v.fecha_reg ";
$query = $mysqli->query($sql7);

$sql7="UPDATE tab_facturas_reng AS c  INNER JOIN tab_facturas as v on c.id_factura=v.id_factura set c.id_cliente=v.id_cliente ";
$query = $mysqli->query($sql7);

$sql8="UPDATE tab_facturas_reng AS C  INNER JOIN tab_productos as v on c.id_producto=v.id_producto set c.ubicacion=v.ubicacion ";
$query = $mysqli->query($sql8);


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

	$sql9="UPDATE tab_clientes SET visitado = 'SI' ";
	$sql9.="WHERE (tab_clientes.id_cliente = ".$id_cliente.")"; 

	$query9 = $mysqli->query($sql9);
	$cf_sql_remoto['visitado'] = $sql9;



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

$sql8="UPDATE tab_facturas_reng AS c INNER JOIN tab_productos  as v on c.id_producto =v.id_producto set c.producto=v.producto ";
    $query9 = $mysqli->query($sql8);







if (verificar_Conexion_Internet()) {
require("coneccion/conexion_sevencorp.php");
}

// La factura ya quedó guardada en LOCAL. Si el remoto no responde (o falla una
// escritura), las SQL congeladas arriba quedan en la cola de reintentos.
if (isset($mysqli_web) && $mysqli_web) {

for($i=1;$i<=$_SESSION['total_productos'];$i++){

	if(empty($_SESSION['carrito'][$i]['cantidad'])){

		$_SESSION['nro_reglon_nulo']=$i;
		$_SESSION['cantidad_nulo']="si";

		//echo "<p style='font-family: Arial; font-size: 11pt; color: red'>Debes introducir la cantidad en el reglon nro.".$_SESSION['carrito'][$i]['orden']."</p>";

		echo "<script>location.href = 'crear_factura_nuevo.php'</script>";
		exit();

	}
	
} // for($i=0;$i<$_SESSION['total_productos'];$i++)

// Chequea si hay existencia
for($i=1;$i<=$_SESSION['total_productos'];$i++){

	$id_producto_b=$_SESSION['carrito'][$i]['id_producto'];

	// Buscar id_producto
	$sql3="SELECT *,id_producto, cantidad_producto, cantidad_venta, cantidad_existencia FROM tab_productos WHERE (id_producto = ".$id_producto_b.")";
	$query3=$mysqli_web->query($sql3);
	$row3=$query3->fetch_assoc();

	if($query3->num_rows==0){

    	$existencia_b=0;

	}else{

		$existencia_b=$row3["cantidad_existencia"];
		$nor_ventas_b=$row3["cantidad_venta"];
		$tipo=$row3["tipo"];
	}	

	//echo $_SESSION['carrito'][$i]['orden'];
	//exit();

	if($_SESSION['carrito'][$i]['cantidad']>$existencia_b){

		$_SESSION['hay_existencia_b']="no";
		$_SESSION['orden_b']=$_SESSION['carrito'][$i]['orden'];
				
		echo "<script>location.href = 'crear_factura_nuevo.php'</script>";
		exit();

	}else{

		$existencia_bd=$existencia_b-$_SESSION['carrito'][$i]['cantidad'];
		$nor_ventas_bd=$nor_ventas_b+$_SESSION['carrito'][$i]['cantidad'];

		// Guarda datos 
		$sql="UPDATE tab_productos SET cantidad_existencia = '".$existencia_bd."', cantidad_venta = '".$nor_ventas_bd."' ";
		$sql.="WHERE (tab_productos.id_producto = ".$id_producto_b.")";

		$query = $mysqli_web->query($sql);
				$sql="UPDATE tab_productos_nuevos SET cantidad_existencia = '".$existencia_bd."', cantidad_venta = '".$nor_ventas_bd."' ";
		$sql.="WHERE (tab_productos_nuevos.id_producto = ".$id_producto_b.")";

		$query = $mysqli_web->query($sql);
	}
	
} // for($i=0;$i<$_SESSION['total_productos'];$i++)

$total_productos=0;
// Chequea totales
for($i=1;$i<=$_SESSION['total_productos'];$i++){

  $total_productos=$total_productos+$_SESSION['carrito'][$i]['cantidad']*$_SESSION['carrito'][$i]['precio'];
	
} // for($i=0;$i<$_SESSION['total_productos'];$i++)

if($total_productos!=$_SESSION['totalprice']){

	echo "<p style='font-family: Arial; font-size: 11pt; color: red'>Totales no coinciden</p>";
	exit();

}
  $fecha_reg = date('Y-m-d');
$id_vendedor=$_SESSION['id_vendedor'];
$vendedor=$_SESSION['vendedor'];
$usuario=$_SESSION['vendedor'];
$direccion=$_SESSION['direccion'];
$telefono=$_SESSION['telefono'];
$celular=$_SESSION['celular'];
$nombre=$_SESSION['nombre'];
$id_cliente=$_SESSION['id_cliente'];
$nombres=$_SESSION['nombres'];
$cedula=$_SESSION['cedula'];
$id_usuario=$_SESSION["id_usuario"];
$total_precio=$_SESSION['totalprice'];
$descuento=$_SESSION['descuento'];
$total_desc=$_SESSION['total_desc'];
if ($id_vendedor== "OFICINA")
{$comision=0;}
elseif ($vendedor== "MANUEL FERRAZ") 
{$comision=0;}
elseIF ($tipo== "GRAN MAYOR CON DESCUENTO"){
$comision=$_SESSION['total_desc']*0.05;
}ELSE{
$comision=$_SESSION['total_desc']*0.1;
	}



$zona=$_SESSION['zona'];
$fecha=date('Y-m-d');


$hora_actual=$_SESSION['hora_actual'];
// FIX: la rama remota NO debe depender de tab_correlativos. Antes aqui se hacia
// "SELECT * FROM tab_correlativos" contra $mysqli_web; si esa tabla fallaba
// (inexistente ese dia / saturacion / otro), $query quedaba en false y la linea
// siguiente "$query->fetch_assoc()" mataba el programa (fatal del 16-oct-2026).
// En su lugar reutilizamos el $nro_factura_nuevo ya calculado en la rama LOCAL
// (linea ~197), lo que ademas garantiza que local y remoto usen el MISMO numero.
// (el UPDATE a tab_correlativos remota se elimino por la misma razon)

$sql2="INSERT INTO eventoscalendar 
(fecha_inicio,
fecha_fin,
usuario, 
id_cliente,
vendedor, 
id_vendedor,
monto,
nombres) "; // Se eliminó 'id' de la lista

$sql2.="VALUES 
('$fecha_reg',
'$fecha_reg',
'$usuario', 
'$id_cliente',
'$vendedor',
'$id_vendedor',
'$total_desc',
'$nombres')"; // Se eliminó el valor NULL/'0'

    $query2=$mysqli_web->query($sql2);



    // Obtener el contador de visitas actual para el cliente
    $sql_select_contador = "SELECT contador_visitas FROM tab_visitas WHERE id_cliente = '".$id_cliente."' ORDER BY fecha_reg DESC LIMIT 1";
    $result_contador = $mysqli->query($sql_select_contador);

    $contador_inicial = 1; // Valor por defecto si no existen registros previos

    if ($result_contador && $result_contador->num_rows > 0) {
        $row_contador = $result_contador->fetch_assoc();
        $contador_inicial = $row_contador['contador_visitas'] + 1;
    }


$sql2="INSERT INTO tab_visitas 
(fecha_reg,
rif,
id_cliente, 
nombres,
direccion, 
telefono,
celular,
id_vendedor, 
nombre,
direcciongooglemap,
zona, 
visita_realizada,
contador_visitas) "; // Se eliminó 'id_visita'

$sql2.="VALUES 
('$fecha_reg',
'$cedula',
'$id_cliente',
'$nombres',
'$direccion',
'$telefono', 
'$celular',
'$id_vendedor',
'$vendedor',
'',
'$zona',
'SI',
'$contador_inicial')"; // Se eliminó el valor NULL/'0'

    $query2=$mysqli_web->query($sql2);

// Guarda datos en tab_facturas: se reutiliza la SQL ya calculada en LOCAL
// (misma hora, misma comisión) en vez de recalcularla con datos remotos.
cf_remote_query($mysqli_web, $cf_sql_remoto['factura'], 'factura cabecera ' . $nro_factura_nuevo, $errores_remoto);

// Buscar id_factura (en la BD remota)
$sql3="SELECT id_factura, nro_factura FROM tab_facturas WHERE (nro_factura = ".$nro_factura_nuevo.")";
$query3=$mysqli_web->query($sql3);
$row3=($query3 instanceof mysqli_result) ? $query3->fetch_assoc() : null;

// FIX: se elimino aqui el "UPDATE tab_correlativos SET nro_factura=..." porque
// esa tabla no existe en la BD remota ($mysqli_web->query() devolvia false).

$id_factura=isset($row3["id_factura"]) ? $row3["id_factura"] : 0;

//Guarda datos en tab_facturas_reng
// Antes se volvían a calcular volumen/peso/costo leyendo tab_productos remota
// y se usaban variables del ÚLTIMO renglón local. Ahora se insertan las SQL
// congeladas en LOCAL: los 20 renglones quedan idénticos en Ambas BD.
foreach ($cf_sql_remoto['renglones'] as $idx => $sqlRen) {
	cf_remote_query($mysqli_web, $sqlRen, 'factura reng ' . ($idx + 1), $errores_remoto);
}

$sql9="UPDATE tab_facturas_reng AS c INNER JOIN tab_productos  as v on c.id_producto =v.id_producto set c.tipo              =v.tipo ";
$query = $mysqli_web->query($sql9);
$sq21="UPDATE tab_facturas_reng AS c INNER JOIN tab_facturas   as v on c.id_factura  =v.id_factura  set c.id_cliente        =v.id_cliente ";
$query = $mysqli_web->query($sq21);
$sql7="UPDATE tab_facturas_reng AS c INNER JOIN tab_facturas   as v on c.id_factura  =v.id_factura  set c.fecha_reg         =v.fecha_reg ";
$query = $mysqli_web->query($sql7);

		$sql="UPDATE tab_productos SET cantidad_existencia = '".$existencia_bd."', cantidad_venta = '".$nor_ventas_bd."' ";
		$sql.="WHERE (tab_productos.id_producto = ".$id_producto_b.")";

		$query = $mysqli_web->query($sql);

		$sql="UPDATE tab_productos_nuevos SET cantidad_existencia = '".$existencia_bd."', cantidad_venta = '".$nor_ventas_bd."' ";
		$sql.="WHERE (tab_productos_nuevos.id_producto = ".$id_producto_b.")";

		$query = $mysqli_web->query($sql);
//Guarda datos en tab_facturas_monedas
$sql5="SELECT moneda, valor_cambio FROM tab_monedas ORDER BY id_moneda";
$query5=$mysqli_web->query($sql5);
while ($query5 instanceof mysqli_result && ($row5=$query5->fetch_assoc())) {

	$moneda5=$row5['moneda'];
	$valor_cambio5=$row5['valor_cambio'];

	$sql6="INSERT INTO tab_facturas_monedas (id_factura,moneda,valor_cambio) ";
	$sql6.="VALUES ('$id_factura','$moneda5','$valor_cambio5')";
	$query6=$mysqli_web->query($sql6);

}//$row5=$query5->fetch_assoc()

// Chequea si el cliente tiene movimientos
$sql8="SELECT movimiento "; 
$sql8.="FROM tab_clientes WHERE (id_cliente = $id_cliente)";

$query8 = $mysqli_web->query($sql8);
$row8=($query8 instanceof mysqli_result) ? $query8->fetch_assoc() : null;
$movimiento8=isset($row8['movimiento']) ? $row8['movimiento'] : '';

if($movimiento8=='no'){

	$sql9="UPDATE tab_clientes SET movimiento = 'si' ";
	$sql9.="WHERE (tab_clientes.id_cliente = ".$id_cliente.")"; 

	$query9 = $mysqli_web->query($sql9);

}


	// visitado debe marcarse en REMOTO (antes se marcaba otra vez en LOCAL con $mysqli).
	cf_remote_query($mysqli_web, $cf_sql_remoto['visitado'], 'cliente visitado ' . $id_cliente, $errores_remoto);

	
$id_usuario_cp=$_SESSION["id_usuario"];

// Chequea si el usuario tiene movimientos
$sql8="SELECT movimiento "; 
$sql8.="FROM tab_usuarios WHERE (id_usuario = $id_usuario_cp)";

$query8 = $mysqli_web->query($sql8);
$row8=($query8 instanceof mysqli_result) ? $query8->fetch_assoc() : null;
$movimiento8=isset($row8['movimiento']) ? $row8['movimiento'] : '';

if($movimiento8=='no'){

    $sql9="UPDATE tab_usuarios SET movimiento = 'si' ";
    $sql9.="WHERE (id_usuario = ".$id_usuario_cp.")"; 

    $query9 = $mysqli_web->query($sql9);

}

}else{
// Sin conexión remota: la factura ya quedó en LOCAL y todo se encola para reintentar.
require("coneccion/conexion_venezon_local.php");
rr_encolar($cf_sql_remoto['factura'], array(), 'factura ' . $nro_factura_nuevo . ' (sin remoto)');
foreach ($cf_sql_remoto['renglones'] as $sqlRen) {
    rr_encolar($sqlRen, array(), 'renglon factura ' . $nro_factura_nuevo . ' (sin remoto)');
}
rr_encolar($cf_sql_remoto['visitado'], array(), 'cliente visitado ' . $id_cliente . ' (sin remoto)');
$errores_remoto[] = 'sin conexión remota';
}




function verificar_Conexion_Internet(){
$conectado=@fsockopen("www.one4cars.com", 80,  $errnum, $errstr , 5 );
if ($conectado) {
fclose($conectado);
return true;
}else{

return false;

}}

          $sql3='update tab_facturas as a inner join tab_clientes as b on a.id_cliente=b.id_cliente set 
a.id_vendedor = b.id_vendedor,
a.nombre      = b.vendedor   ,
a.vendedor    = b.vendedor where nro_factura = "'.$nro_factura_nuevo.'" ';
     $query9 = $mysqli->query($sql3);

// Este ajuste de vendedor también debe reflejarse en el espejo remoto.
if (isset($mysqli_web) && $mysqli_web) {
    cf_remote_query($mysqli_web, $sql3, 'factura vendedor ' . $nro_factura_nuevo, $errores_remoto);
} else {
    rr_encolar($sql3, array(), 'factura vendedor ' . $nro_factura_nuevo . ' (sin remoto)');
}

// Alineación final: la fila recién creada queda idéntica en LOCAL y REMOTO
// (cabecera + renglones). Si el notificador remoto ya marcó WhatsApp, se
// propaga el SI a la local; nunca se baja un SI a NO.
require_once(__DIR__ . '/includes/comisiones_sync.php');
cs_alinear_factura_remoto($nro_factura_nuevo, $mysqli);

$_SESSION['factura_sync_remoto'] = $errores_remoto ? 'pendiente' : 'ok';

unset($_SESSION['carrito']);
unset($_SESSION['total_productos']);
unset($_SESSION['descuento']);
unset($_SESSION['$moneda_s']);

// echo "<script>alert('Factura registrada exitosamente.')</script>";

echo "<script>location.href = 'buscar_facturas_pendientes.php?id_cliente=" . $id_cliente . "&id_vendedor=" . $id_vendedor . " &vendedor=" . $vendedor . "&tipo=" . $tipo . "'</script>";

?>