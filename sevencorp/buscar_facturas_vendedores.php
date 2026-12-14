<?php
session_start();
define("NRO_REGISTROS",1000);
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
if(isset($_GET['id_vendedor'])){
	$id_vendedor       =$_GET['id_vendedor'];
	$nombre            =$_GET['nombre'];
	$direccion         =$_GET['direccion'];		
	$telefono_vendedor =$_GET['telefono_vendedor'];
	$celular_vendedor  =$_GET['celular_vendedor'];
	$cedula_vendedor   =$_GET['cedula_vendedor'];
	$correo_vendedor   =$_GET['correo_vendedor'];	
  $volumen=0;
  $peso   =0;
	$_SESSION['id_vendedor']        =$_GET['id_vendedor'];   
	$_SESSION['nombre']             =$_GET['nombre'];  
	$_SESSION['celular_vendedor']   =$celular_vendedor;
	$_SESSION['direccion']          =$_GET['direccion'];
	$_SESSION['telefono_vendedor']  =$_GET['telefono_vendedor'];
	$_SESSION['cedula_vendedor']    =$_GET['cedula_vendedor'];
	$_SESSION['correo_vendedor']    =$_GET['correo_vendedor'];
}else{
	$id_vendedor       =$_SESSION['id_vendedor'];
	$nombre            =$_SESSION['nombre'];
	$direccion         =$_SESSION['direccion'];		

	$celular_vendedor  =$_SESSION['celular_vendedor'];
	$cedula_vendedor   =$_SESSION['cedula_vendedor'];
}

?>
<!DOCTYPE html>
<html>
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
<head>
<meta charset="utf-8">
<title>SevenCorp - Facturas - Lista</title>
<link rel="stylesheet" type="text/css" href="bootstrap/css/bootstrap.min.css">
<script type="text/javascript" src="js/jquery.min.js"></script>
<script src="bootstrap/js/bootstrap.min.js"></script>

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
  .pagina {
   padding:8px 16px;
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
  .th_color{

  	background: green;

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
  .encab{

  	font-size:18px;

  }
  @media screen and (max-width:400px ) {

  .menu2{

  	font-size:19px;
  	color:black;

   }
   
  }	  

</style>
<script>
function printe(){
  //desaparece el boton

  document.getElementById("Imprimir").style.display='none';
  
  //se imprime la pagina
  window.print();

  document.getElementById("Imprimir").style.display='inline';
  
}
</script>
</head>
<body class="body1">
  <header align="left">
          
    <td><a href="../panimport/buscar_facturas_vendedores.php" ><img src='../sevencorp/imagen/imgSevenCorp1.png' width='250px'  height='auto' alt="Paisaje"></a></td> 
    <div class="">

    
      <a class="navbar-brand" align="left"><span class="menu2"><a href="panel.php">Menu</a></span></a> 

    <a id="volver" href="buscar_vendedores.php">Volver</a>
    <a href="#" id="Imprimir" size : landscape onclick="printe()">Imprimir</a> 

    </div>
    
    <!-- /.navbar-collapse --> 
  </div>
  <!-- /.container-fluid --> 
</nav>
<div class="container">
   <p class="usuario3">

	<span class="encab">	
	<span class="text-danger">

	</span>
	</span>
	<br/>
	<b>Vendedor:</b>      <?php echo $_SESSION['nombre']; ?>

	<b>Cédula o Rif:</b> <?php echo $_SESSION['cedula_vendedor']; ?>
	<br/>
	<b>Direccion:</b> <?php echo $_SESSION['direccion']; ?>	
	<br/>

	<b>Celular:</b>     <?php echo $_SESSION['celular_vendedor']; ?>

		<br/>


	
  </p>		
  <div class="row">
    <div class="col-md-12">
      <h2>Vendedores - Facturas Pendientes por Cobrar- Lista</h2>
    </div>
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
	$sql = 'SELECT *, descuento_pago FROM tab_facturas WHERE (nro_factura LIKE :keyword OR fecha_reg LIKE :keyword OR  nombres LIKE :keyword OR  nombre LIKE :keyword OR total LIKE :keyword OR descuento LIKE :keyword OR total_desc LIKE :keyword) AND (id_vendedor = '.$_SESSION['id_vendedor'].' AND pagada="NO" and anulado ="no") ORDER BY fecha_reg DESC, id_factura DESC';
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
	$pdo_statement->bindValue(':keyword', '%' . $search_keyword . '%', PDO::PARAM_STR);
	$pdo_statement->execute();
	$resultados = $pdo_statement->fetchAll();


 	$sql3='update tab_facturas a set a.comision_cliente_nuevo = a.comision*0.02   where fecha_reg = (select min(fecha_reg) from tab_facturas b where a.id_cliente = b.id_cliente )';
				$query2 = $pdo_conn -> prepare($sql3); 
				$query2 -> execute(); 
				$results = $query2 -> fetchAll(PDO::FETCH_OBJ);

 	$sql4='update tab_facturas a set a.comision_por_despacho = ROUND(a.total_desc*0.02, 2)   where zona = "LA GUAIRA" OR ZONA="HIGUEROTE"';
				$query2 = $pdo_conn -> prepare($sql4); 
				$query2 -> execute(); 
				$results = $query2 -> fetchAll(PDO::FETCH_OBJ);
?>
<form name='frmSearch' action='' method='post'>
<div style='text-align:right;margin:20px 0px;'>

<!--<input type='text' name='search[keyword]' value="<?php echo $search_keyword; ?>" id='keyword' maxlength='25'>-->

<div class="row"><div class="col-lg-6"></div>
  <div class="col-lg-6">
    <div class="input-group">
      <input type="text" class="form-control" placeholder="Busqueda..."  name='search[keyword]' value="<?php echo $search_keyword; ?>" id='keyword' maxlength='50'>
      <span class="input-group-btn">
        <button class="btn btn-default" type="button"><span class="glyphicon glyphicon-search"></span></button>
      </span>
    </div><!-- /input-group -->
  </div><!-- /.col-lg-6 -->
</div><!-- /.row -->
</div>

<table class="table table-bordered table-hover">
  <thead>
	<tr class='th_color'>
	  
	  <td  width='1%'>Nota</td>
	  <td  width='6%'>Cliente</td>	
	  <td  width='1%'>Direccion</td>
	  <td  width='1%'>Celular</td>	 
	  <td class='date'>Fecha</td>	 	  	    	  
	  <td  width='1%'>Dias</td>	
	  <td  width='1%'>Total</td>	
	  <td  width='1%'>Abono</td>		  	  
	  <td  width='1%'>Total con desc.</td>
	  <td  width='1%'>Entregada</td>	
	  <td  width='1%'>Factura Pagada</td>	
	  <td  width='1%'>Comision  Pagada</td>		    
	  <td  width='1%'>Vendedor</td>
	  		<?php if ($_SESSION['nombre']=="MANUEL FERRAZ") {?>
	  <td  width='1%'>Total Nota Cliente</td>	
	  <?php   }?>
	  <td  width='5%'>Comis</td>
	  <td  width='10%'>Impresion</td>	  
	  <td  width='10%'>Pagos y Abonos</td>
	  <td  width='10%'>Notificaciones</td>	 

	</tr>
					<a href="historial_cobro_vendedor.php?
id_vendedor=<?php echo $_SESSION['id_vendedor'] ?>& 
nombre=<?php    echo $_SESSION['nombre'] ?>& 
cedula_vendedor=<?php echo $_SESSION['cedula_vendedor'] ?>& 
direccion=<?php echo $_SESSION['direccion'] ?>& 

celular_vendedor=<?php echo $_SESSION['celular_vendedor'] ?>&  
nombre=<?php echo $_SESSION['vendedor'] ?>  "> <font size="4px" face="impact" color="green" align = "center">Historial Vendedor</a><br>
	<a href="analisis_clientes.php">Analisis Clientes</a>
  </thead>
  <tbody id='table-body'>
	<?php
	$total_comision_venta=0;	
	$total_comision=0;
	$total_por_cobrar=0;
	$total_venta=0;
			$datetime = new DateTime();
	$fechaActual = date('Y-m-d');
	if(!empty($resultados)) {
		foreach($resultados as $row) {

			/*
			$valores[0], año
			$valores[1], mes
			$valores[2], dia
			*/
		$valores_fecha_reg = explode('-', $row['fecha_reg']);
			$fecha_reg=$valores_fecha_reg[2]."-".$valores_fecha_reg[1]."-".$valores_fecha_reg[0];
			$total_comision_linea=$row['comision_cliente_nuevo']+$row['comision_por_despacho']+$row['comision'];
			$total_por_cobrar=$total_por_cobrar+$row['total_desc'];

			$datetime1 = date_create($fecha_reg);
  		$datetime2 = date_create($fechaActual);
  		$contador = date_diff($datetime1, $datetime2);
    	$differenceFormat = '%a';

	  ?>
	  <tr class='table-row'>
		
		<td><?php echo $row['nro_factura']; ?></td>
		<td><?php echo $row['nombres']; ?></td>	
		<td><?php echo $row['direccion']; ?></td>		
		<td><?php echo $row['celular']; ?></td>						
		<td><?php echo $fecha_reg; ?></td>
<?php if(   $row['pagada']=='SI' ){?>	
	
		<td><font size="3px" face="impact" color="red" align = "center"><div style="text-align: center;  color: green;"><?php echo $row['dias_pago']; ?>

<?php }elseif( $contador->format($differenceFormat)> '15' ){?>

		<td><font size="3px" face="impact" color="red" align = "center"><div style="text-align: center;  color: red;"><?php echo $contador->format($differenceFormat); ?>
				
		<?php }elseif( $row['pagada']=='SI' ){?>

			<td><font size="3px" face="impact" color="red" align = "center"><div style="text-align: center;  color: black;"><?php echo $dias_pago; ?>

		<?php }elseif(  $row['pagada']=='NO' ){?>

		<td><font size="3px" face="impact" color="red" align = "center"><div style="text-align: center;  color: red;"><?php echo $contador->format($differenceFormat); ?>

						<?php } ?>	
						<td align = "center"><font size="3px" face="impact" color="black" align = "center"><?php echo number_format($row['total_desc'],2,',','.'); ?></div></td>
							<?php $dias_pago= $contador->format($differenceFormat); ?>
            <td align = "center"><font size="3px" face="impact" color="black" align = "center"><?php echo number_format($row['abono_factura'],2,',','.'); ?></div></td>
							<?php $dias_pago= $contador->format($differenceFormat); ?>													
						<td align = "center"><font size="3px" face="impact" color="green" align = "center"><?php echo number_format($row['total_desc'],2,',','.'); ?></div></td>
							<?php $dias_pago= $contador->format($differenceFormat); ?>
		<td><div style="text-align: center; background-color: lightblue; color: red;"><?php echo $row['entregada']; ?></td>
		<td><div style="text-align: center; background-color: lightblue; color: red;"><?php echo $row['pagada']; ?></td>
		<td><div style="text-align: center; background-color: lightblue; color: red;"><?php echo $row['comision_pagada']; ?></td>		
		<td><?php echo $row['vendedor']; ?></td>
<?php if ($row['nombres']=="MANUEL FERRAZ") {?>
				<td><?php echo ""; ?></td>
				<td><?php echo ""; ?></td>
				<?php 
}else{ ?>
		<?php if ($row['vendedor']=="MANUEL FERRAZ" ) {?>
	<td align = "center"><font size="3px" face="impact" color="red" align = "center"><?php echo  number_format(($row['total_desc']/0.70),2); ?></td>			
	<td align = "center"><font size="3px" face="impact" color="red" align = "center"><?php echo  number_format(($row['total_desc']/0.70)-$row['total_desc'],2); ?></td>
	<?php 	$total_comision_venta=$total_comision_venta+($row['total_desc']/0.70)-$row['total_desc']; ?>
			<?php 
		}else{ ?>
		<td align = "center"><font size="3px" face="impact" color="red" align = "center"><?php echo $row['comision']; ?></td>

<?php }} ?>
	

			<font size="3px" face="impact" color="black" align = "center">
				<?php 
				$total_comision=$total_comision+$row['comision'];
			$total_venta=$total_venta+$row['total_desc'];			
			 ?>
			<td style="text-align: center; background-color: lightblue; color: red;">
		  <a href="factura_reporte_vendedores.php?
      id_factura=<?php echo $row['id_factura']; ?>&
      nro_factura=<?php echo $row['nro_factura']; ?>&
      vendedor=<?php echo $row['vendedor']; ?>&
      cedula=<?php echo $row['cedula']; ?>&     
      nombres=<?php echo $row['nombres']; ?>&  
      celular=<?php echo $row['celular']; ?>&   
      zona=<?php echo $row['zona']; ?>&         
      telefono=<?php echo $row['telefono']; ?>&    
      direccion=<?php echo $row['direccion']; ?>&
      id_vendedor=<?php echo $row['id_vendedor']; ?>&
      id_cliente=<?php echo $row['id_cliente']; ?>& 
      fecha_reg=<?php echo $row['fecha_reg']; ?>&
      total=<?php echo $row['total'] ;?>&
      descuento=<?php echo $row['descuento'] ;?>&
      descuento_pago=<?php echo $row['descuento_pago'] ;?>&      
			total_desc=<?php echo $row['total_desc']; ?>">Ver Factura</a> 
			<div style="text-align: center; background-color: lightgreen;">
						<a href="factura_full_reporte.php?
			id_factura=<?php echo $row['id_factura']; ?>&
			nro_factura=<?php echo $row['nro_factura']; ?>&
			vendedor=<?php echo $row['vendedor']; ?>&
			cedula=<?php echo $row['cedula']; ?>&			
			nombres=<?php echo $row['nombres']; ?>&		
			direccion=<?php echo $row['direccion']; ?>&
			celular=<?php echo $row['celular']; ?>&		
			telefono=<?php echo $row['telefono']; ?>&		
			zona=<?php echo $row['zona']; ?>&								
			id_vendedor=<?php echo $row['id_vendedor']; ?>&
			id_cliente=<?php echo $row['id_cliente']; ?>&	
			fecha_reg=<?php echo $fecha_reg; ?>&
			total=<?php echo $row['total'] ;?>&
			descuento=<?php echo $row['descuento'] ;?>&
			descuento_pago=<?php echo $row['descuento_pago'] ;?>&			
			total_desc=<?php echo $row['total_desc']; ?>">Factura sin Dcto</a> 	
			<?php ?>
<div style="text-align: center; background-color: lightyellow;">
			<a href="factura_full_reporte_15_dias.php?
			id_factura=<?php echo $row['id_factura']; ?>&
			nro_factura=<?php echo $row['nro_factura']; ?>&
			vendedor=<?php echo $row['vendedor']; ?>&
			cedula=<?php echo $row['cedula']; ?>&			
			nombres=<?php echo $row['nombres']; ?>&	
			descuento=<?php echo $row['descuento'] ;?>&
			direccion=<?php echo $row['direccion']; ?>&		
			id_vendedor=<?php echo $row['id_vendedor']; ?>&
			id_cliente=<?php echo $row['id_cliente']; ?>&	
			fecha_reg=<?php echo $fecha_reg; ?>&
			total=<?php echo $row['total'] ;?>&
			zona=<?php echo $row['zona'] ;?>&			
			descuento=<?php echo $row['descuento'] ;?>&
			descuento_pago=<?php echo $row['descuento_pago'] ;?>&				
			total_desc=<?php echo $row['total_desc']; ?>">Factura sin Dcto 15 Dias</a> 	

			<div style="text-align: center; background-color: lightgreen;">
			<a href="factura_full_reporte_7_dias.php?
			id_factura=<?php echo $row['id_factura']; ?>&
			nro_factura=<?php echo $row['nro_factura']; ?>&
			vendedor=<?php echo $row['vendedor']; ?>&
			cedula=<?php echo $row['cedula']; ?>&			
			nombres=<?php echo $row['nombres']; ?>&	
			descuento=<?php echo $row['descuento'] ;?>&
			direccion=<?php echo $row['direccion']; ?>&		
			id_vendedor=<?php echo $row['id_vendedor']; ?>&
			id_cliente=<?php echo $row['id_cliente']; ?>&	
			fecha_reg=<?php echo $fecha_reg; ?>&
			total=<?php echo $row['total'] ;?>&
			zona=<?php echo $row['zona'] ;?>&			
			descuento=<?php echo $row['descuento'] ;?>&
			descuento_pago=<?php echo $row['descuento_pago'] ;?>&				
			total_desc=<?php echo $row['total_desc']; ?>">Factura sin Dcto 7 Dias</a> 	

				<div style="text-align: center; background-color: lightyellow;">
			<a href="factura_full_reporte_contado.php?
			id_factura=<?php echo $row['id_factura']; ?>&
			nro_factura=<?php echo $row['nro_factura']; ?>&
			vendedor=<?php echo $row['vendedor']; ?>&
			cedula=<?php echo $row['cedula']; ?>&			
			nombres=<?php echo $row['nombres']; ?>&		
			direccion=<?php echo $row['direccion']; ?>&		
			id_vendedor=<?php echo $row['id_vendedor']; ?>&
			id_cliente=<?php echo $row['id_cliente']; ?>&	
			fecha_reg=<?php echo $fecha_reg; ?>&
			zona=<?php echo $row['zona'] ;?>&					
			total=<?php echo $row['total'] ;?>&
			descuento=<?php echo $row['descuento'] ;?>&
			descuento_pago=<?php echo $row['descuento_pago'] ;?>&			
			total_desc=<?php echo $row['total_desc']; ?>">Factura Contado</a> 
		<td>				<div style="text-align: center; background-color: lightblue;">
			<a href="facturas_editar.php?
			id_factura=<?php echo $row['id_factura']; ?>&
			nro_factura=<?php echo $row['nro_factura']; ?>&
			vendedor=<?php echo $row['vendedor']; ?>&
			celular=<?php echo $row['celular']; ?>&			
			cedula=<?php echo $row['cedula']; ?>&			
			nombres=<?php echo $row['nombres']; ?>&	
			apellidos=<?php echo $row['apellidos']; ?>&					
			direccion=<?php echo $row['direccion']; ?>&		
			id_vendedor=<?php echo $row['id_vendedor']; ?>&
			id_cliente=<?php echo $row['id_cliente']; ?>&	
			fecha_reg=<?php echo $fecha_reg; ?>&
			total=<?php echo $row['total'] ;?>&
			descuento=<?php echo $row['descuento'] ;?>&
			descuento_pago=<?php echo $row['descuento_pago'] ;?>&				
			total_desc=<?php echo $row['total_desc']; ?>">Editar Factura</a> 	

			<div style="text-align: center; background-color: lightgreen;">
			<a href="ver_abono_factura.php?
			id_factura=<?php echo $row['id_factura'] ;?>&
			nro_factura=<?php echo $row['nro_factura']; ?>&
			vendedor=<?php echo $row['vendedor'] ;?>&
			nombre=<?php echo $row['vendedor'] ;?>&			
			nombres=<?php echo $row['nombres'] ;?>&			
			id_vendedor=<?php echo $row['id_vendedor']; ?>&			
			fecha_reg=<?php echo $fecha_reg; ?>&
						dias_pago=<?php echo $dias_pago; ?>&	
			total=<?php echo $row['total'] ;?>&
			descuento=<?php echo $row['descuento'] ;?>&
      descuento_pago=<?php echo $row['descuento_pago'] ;?>&     			
			total_desc=<?php echo $row['total_desc']; ?>">Ver Abonos</a> 

			<div style="text-align: center; background-color: lightskyblue;">
			<a href="factura_reporte_vendedores_clientes.php?
      id_factura=<?php echo $row['id_factura']; ?>&
      nro_factura=<?php echo $row['nro_factura']; ?>&
      vendedor=<?php echo $row['vendedor']; ?>&
      cedula=<?php echo $row['cedula']; ?>&     
      nombres=<?php echo $row['nombres']; ?>&  
      celular=<?php echo $row['celular']; ?>&   
      telefono=<?php echo $row['telefono']; ?>&    
      direccion=<?php echo $row['direccion']; ?>&
      id_vendedor=<?php echo $row['id_vendedor']; ?>&
      id_cliente=<?php echo $row['id_cliente']; ?>& 
      fecha_reg=<?php echo $row['fecha_reg']; ?>&
      total=<?php echo $row['total'] ;?>&
      descuento=<?php echo $row['descuento'] ;?>&
      descuento_pago=<?php echo $row['descuento_pago'] ;?>&           
			total_desc=<?php echo $row['total_desc']; ?>">Ver Nota Ferraz</a> 

								<?php
			
			$celular=$row['celular'];?>
			<div style="text-align: center; background-color: lightgreen; color: red;"><?php if($row['pagada']=='NO'){ ?>
			<a href="pagar_facturas_vendedores.php?
			id_factura=<?php echo $row['id_factura'] ;?>&
			nombres=<?php echo $row['nombres'] ;?>&			
			nro_factura=<?php echo $row['nro_factura'] ;?>&			
			pagada=<?php echo $row['pagada'] ;?>&
			nro_factura=<?php echo $row['nro_factura']; ?>&
			vendedor=<?php echo $row['vendedor'] ;?>&
			id_vendedor=<?php echo $row['id_vendedor']; ?>&		
			dias_pago=<?php echo $dias_pago; ?>&	
			fecha_reg=<?php echo $fecha_reg; ?>&
			total=<?php echo $row['total'] ;?>&
			descuento=<?php echo $row['descuento'] ;?>&
      descuento_pago=<?php echo $row['descuento_pago'] ;?>&     			
			total_desc=<?php echo $row['total_desc']; ?>">Pagar Factura</a> <br>

											<div style="text-align: center; background-color: lightskyblue; color: red;"><?php if($row['pagada']=='NO'){ ?>
			<a href="abono_factura.php?
			id_factura=<?php echo $row['id_factura'] ;?>&
			nombres=<?php echo $row['nombres'] ;?>&			
			nro_factura=<?php echo $row['nro_factura'] ;?>&			
			pagada=<?php echo $row['pagada'] ;?>&
			nro_factura=<?php echo $row['nro_factura']; ?>&
			vendedor=<?php echo $row['vendedor'] ;?>&
			id_vendedor=<?php echo $row['id_vendedor']; ?>&		
			dias_pago=<?php echo $dias_pago; ?>&	
			fecha_reg=<?php echo $fecha_reg; ?>&
			total=<?php echo $row['total'] ;?>&
			descuento=<?php echo $row['descuento'] ;?>&
      descuento_pago=<?php echo $row['descuento_pago'] ;?>&     			
			total_desc=<?php echo $row['total_desc']; ?>">Abono Facturas</a> <br>
			<?php
			}}
			?>

			<div style="text-align: center; background-color: lightgreen; color: red;"><?php if($row['pagada']=='SI' and $row['comision_pagada']=='NO'){ ?>
			<a href="pagar_comision.php?
			id_factura=<?php echo $row['id_factura'] ;?>&
			nro_factura=<?php echo $row['nro_factura']; ?>&
			vendedor=<?php echo $row['vendedor'] ;?>&
			id_vendedor=<?php echo $row['id_vendedor']; ?>&			
			fecha_reg=<?php echo $fecha_reg; ?>&
			total=<?php echo $row['total'] ;?>&
			descuento=<?php echo $row['descuento'] ;?>&
      descuento_pago=<?php echo $row['descuento_pago'] ;?>&     			
			total_desc=<?php echo $row['total_desc']; ?>">Pagar Comision</a> 
			<?php
			}
			?>
			<?php
			
				if($row['anulado']=='no'){

					$id_factura_anular=$row['id_factura'];
					$nro_factura=$row['nro_factura'];
	

	?>
					<div style="text-align: center; background-color: lightcoral; color: red;"><?php 
					echo "<a href='#' onclick='Validar4($id_factura_anular, $nro_factura)'>Anular Factura</a>";
			
				}else{

					echo "";
}



			?>



			<td>
				<div style="text-align: center; background-color: lightskyblue; color: red;">

			<a href="https://api.whatsapp.com/send?phone=<?php echo $row['celular'];?>&text=SALUDOS,%20<?php echo $row['nombres'];?>
				%20Fue%20recibido%20El%20pedido%20tomado%20por%20el%20vendedor%20
				<?php echo $row['vendedor'];?>
				%20,%20fue%20facturado%20%20Satisfactoriamente%20con%20La%20Nota%20Numero%20
				<?php echo $row['nro_factura'];?>
				%20por%20un%20monto%20de%20%20$
				<?php echo number_format($row['total_desc'],2);?>
				%20y%20será%20despachado%20de%20inmediato%20
				%20Muchas%20Gracias%20por%20su%20Compra." target="_blank">Notificacion de Pedido</a><br>


												<?php
			
			$celular=$row['celular'];?>
				<div style="text-align: center; background-color: lightyellow; color: red;">

			<a href="https://api.whatsapp.com/send?phone=<?php echo $row['celular'];?>&text=SALUDOS,%20<?php echo $row['nombres'];?>
				%20Fue%20recibido%20El%20pago%20entregado%20al%20vendedor(a)%20
				<?php echo $row['vendedor'];?>
				%20,%20por%20el%20%20pago%20de%20La%20Nota%20Numero%20
				<?php echo $row['nro_factura'];?>
				%20por%20un%20monto%20de%20%20$
				<?php echo number_format($row['total_desc'],2);?>

				%20Muchas%20Gracias%20por%20su%20Pago." target="_blank">Notificacion de Pago</a><br>


										<div style="text-align: center; background-color: lightskyblue; color: red;">
							<a href="https://api.whatsapp.com/send?phone=<?php echo $row['celular'];?>&text=SALUDOS,%20<?php echo $row['nombres'];?>
				%20Fue%20Despachado%20El%20pedido%20tomado%20por%20el%20vendedor%20
				<?php echo $row['nombre'];?>
				%20 Satisfactoriamente%20con%20La%20Nota%20Numero%20
				<?php echo $row['nro_factura'];?>
				%20por%20un%20monto%20de%20%20$
				<?php echo number_format($row['total_desc'],2);?>
				%20Muchas%20Gracias%20por%20su%20Compra." target="_blank">Notificacion de Entrega</a>

												<div style="text-align: center; background-color: lightyellow; color: red;">

			<a href="https://api.whatsapp.com/send?phone=<?php echo $row['celular'];?>&text=Saludos%20Cordiales,%20<?php echo $row['nombres'];?>
				%20Le%20Notificamos%20que%20la%20Nota%20
								<?php echo $row['nro_factura'];?>
												%20por%20un%20monto%20de%20%20$
				<?php echo number_format($row['total_desc'],2);?>

				%20,%20esta%20llegando%20%20a%20su%20vencimiento%20


				%20Muchas%20Gracias%20por%20su%20Atenciòn." target="_blank">Notificacion Vencimiento</a><br>


												<div style="text-align: center; background-color: lightskyblue; color: red;">

			<a href="https://api.whatsapp.com/send?phone=<?php echo $row['celular'];?>&text=Saludos%20Cordiales,%20<?php echo $row['nombres'];?>
				%20Le%20Notificamos%20que%20la%20Nota%20
								<?php echo $row['nro_factura'];?>
												%20por%20un%20monto%20de%20%20$
				<?php echo number_format($row['total_desc'],2);?>

				%20,%20presenta%20
				<?php echo $dias_pago;?>%20dias%20de%20su%20%20emision%20y%20debe%20


				%20ser%20cancelada,%20agradecido%20de%20antemano%20por%20colaboracion%20,gracias%20por%20su%20Atenciòn." target="_blank">Notificacion de Atraso</a><br>
		</td>

	  </tr>
    <?php
		}
		?>
<tr class='table-row'>
		



		<td><div class="monto"><?php echo ""; ?></div></td>
				<td align="center"><FONT FACE="impact" SIZE=3 COLOR="black" align="center"    ><?php echo "TOTAL"; ?></td>	
		<td><FONT FACE="impact" SIZE=3 COLOR="black" align="center"    ><?php echo "POR"; ?></td>		
		<td><FONT FACE="impact" SIZE=3 COLOR="black" align="center"    ><?php echo "COBRAR"; ?></td>
		<td><FONT FACE="impact" SIZE=3 COLOR="darkgreen" align="center"    ><div class="monto"><?php echo number_format($total_por_cobrar,2); ?></div></td>


		
		<td><?php echo ""; ?></td>
		<td><?php echo ""; ?></td>
		<td><?php echo ""; ?></td>	
		<td><FONT FACE="impact" SIZE=3 COLOR="black" align="center"    ><?php echo "Total"; ?></td>		
		<td><FONT FACE="impact" SIZE=3 COLOR="black" align="center"    ><?php echo "Comision"; ?></td>
		<td align="center"><FONT FACE="impact" SIZE=3 COLOR="red" align="center"    ><?php echo number_format($total_comision,2); ?></td>
		<td>

		<?php 
	}

	?>


<script>

// Anular factura
function Validar4(id_factura, nro_factura, id_vendedor)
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

           window.location.href="anular_factura_validar.php?id_factura="+id_factura+"&id_vendedor="+id_vendedor;           
             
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

    <a href="#" id="Imprimir" onclick="printe()">Imprimir</a> 
    </div>

  </div> <!-- class="form-group" -->  

</div>
</body>
</html>