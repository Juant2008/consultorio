<?php
session_start();
define("NRO_REGISTROS",50);
require_once('coneccion/conexion.php');

// Si se cerro la sesión por otro lado
$definido=isset($_SESSION['usuario']);
// No está definido la variable
if ($definido==false){

    header("Location:error1.php");

  exit();
         
}

if(isset($_GET['id_vendedor'])){

	$id_vendedor=$_GET['id_vendedor'];
  $nombre=$_SESSION['nombre'];


	$sql2='SELECT * FROM tab_vendedores WHERE (id_vendedor = '.$id_vendedor.')';
    
	$query2 = $pdo_conn -> prepare($sql2); 
	$query2 -> execute(); 
	$results = $query2 -> fetchAll(PDO::FETCH_OBJ); 

	if($query2 -> rowCount() > 0) { 
	
	  foreach($results as $result) { 

	    $_SESSION['nombre']               = $result -> nombre;
	    $_SESSION['direccion']            = $result -> direccion;	    
	    $_SESSION['cedula_vendedor']      = $result -> cedula_vendedor;
	    $_SESSION['id_vendedor']          = $result -> id_vendedor;
	    $_SESSION['telefono_vendedor']    = $result -> telefono_vendedor;
	    $_SESSION['celular_vendedor']     = $result -> celular_vendedor; 


$nombre=$_SESSION['nombre'];
$direccion=$_SESSION['direccion'];
$cedula_vendedor=$_SESSION['cedula_vendedor'];
$id_vendedor= $_SESSION['id_vendedor'];
$telefono_vendedor=$_SESSION['telefono_vendedor'];
$vendedor=$_SESSION['vendedor'];
$celular_vendedor=$_SESSION['celular_vendedor'];

      } // foreach($results as $result)

    } // if($query2 -> rowCount() > 0)
		
} // if(isset($_GET['id_vendedor']))	

?>
<!DOCTYPE html>
<html>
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
</head>
<body class="body1">
  <header align="left">
          
          <td><a href="../panimport/comision_facturas_vendedores.php" ><img src='../sevencorp/imagen/imgSevenCorp1.png' width='250px'  height='auto' alt="Paisaje"></a></td> 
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
	<b>Teléfono:</b>     <?php echo $_SESSION['telefono_vendedor']; ?>
	<br/>
	<b>Vendedor:</b>     <?php echo $_SESSION['celular_vendedor']; ?>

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



	$sql3='update tab_facturas a set a.comision_cliente_nuevo = a.total_desc*0.02   where fecha_reg = (select min(fecha_reg) from tab_facturas b where a.id_cliente = b.id_cliente )';
				$query2 = $pdo_conn -> prepare($sql3); 
				$query2 -> execute(); 
				$results = $query2 -> fetchAll(PDO::FETCH_OBJ);

 	$sql4='update tab_facturas a set a.comision_por_despacho = ROUND(a.total_desc*0.02, 2)   where zona = "LA GUAIRA" OR ZONA="HIGUEROTE"';
				$query2 = $pdo_conn -> prepare($sql4); 
				$query2 -> execute(); 
				$results = $query2 -> fetchAll(PDO::FETCH_OBJ);
	$search_keyword = '';
	if(!empty($_POST['search']['keyword'])) {
		$search_keyword = $_POST['search']['keyword'];
	}
	$sql = 'SELECT * FROM tab_facturas WHERE (nro_factura LIKE :keyword OR fecha_reg LIKE :keyword OR total LIKE :keyword OR descuento LIKE :keyword OR total_desc LIKE :keyword) AND (id_vendedor = '.$_SESSION['id_vendedor'].' AND pagada="SI" and anulado ="no" and comision_pagada = "NO") ORDER BY fecha_reg DESC, id_factura DESC';
	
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


	$sql3='update tab_facturas a set a.comision_cliente_nuevo = a.total_desc*0.02   where fecha_reg = (select min(fecha_reg) from tab_facturas b where a.id_cliente = b.id_cliente )';
				$query2 = $pdo_conn -> prepare($sql3); 
				$query2 -> execute(); 
				$results = $query2 -> fetchAll(PDO::FETCH_OBJ);

 	$sql4='update tab_facturas a set a.comision_por_despacho = ROUND(a.total_desc*0.02, 2)   where zona = "LA GUAIRA" OR ZONA="HIGUEROTE"';
				$query2 = $pdo_conn -> prepare($sql4); 
				$query2 -> execute(); 
				$results = $query2 -> fetchAll(PDO::FETCH_OBJ);

				  	$query = $sql.$limit;
	$pdo_statement = $pdo_conn->prepare($query);
	$pdo_statement->bindValue(':keyword', '%' . $search_keyword . '%', PDO::PARAM_STR);
	$pdo_statement->execute();
	$resultados = $pdo_statement->fetchAll();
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

<div class="table-responsive">


<table class="table table-bordered table-hover">
  <thead>
	<tr class='th_color'>
	  
	  <th class='table-header' width='8%'>Nota</th>
	  <th class='table-header' width='8%'>Cliente</th>	  
	  <th class='table-header' width='8%'>Fecha</th>
	  <th class='table-header' width='5%' >Total.</th>
	  <th class='table-header' width='8%' >Pagada</th>	
	  <th class='table-header' width='8%' >Comision  Pagada</th>		    
	  <th class='table-header' width='8%'>Vendedor</th>
	  <th class='table-header' width='8%'>Comision</th>
	  <th class='table-header' width='8%'>Comision Cliente Nuevo</th>
	  <th class='table-header' width='8%'>Comision por Despacho</th>	  
	  <th class='table-header' width='8%'>Total Comision</th>	  
	  <th class='table-header' width='12%'>Enlace</th>

	</tr>
  </thead>
  <tbody id='table-body'>
	<?php
	$total_comision=0;	
	$total_por_cobrar=0;
	$total_comision_linea=0;	
	if(!empty($resultados)) {
		foreach($resultados as $row) {

			/*
			$valores[0], año
			$valores[1], mes
			$valores[2], dia
			*/

			  $valores_fecha_reg = explode('-', $row['fecha_reg']);
			  $fecha_reg=$valores_fecha_reg[2]."-".$valores_fecha_reg[1]."-".$valores_fecha_reg[0];
        $total_comision_linea=number_format(number_format($row['comision_cliente_nuevo'],2)+number_format($row['comision_por_despacho'],2)+number_format($row['comision'],2),2)
	      ?>
				<tr class='table-row'>
				<td><?php echo $row['nro_factura']; ?></td>
				<td><?php echo $row['nombres']; ?></td>		
				<td><?php echo $fecha_reg; ?></td>
				<td><div class="monto"><?php echo number_format($row['total_desc'],2,',','.'); ?></div></td>
				<td><div style="text-align: center; background-color: lightblue; color: red;"><?php echo $row['pagada']; ?></td>
				<td><div style="text-align: center; background-color: lightblue; color: red;"><?php echo $row['comision_pagada']; ?></td>		
				<td><?php echo $row['vendedor']; ?></td>
        <?php if ($row['vendedor']!=="MARTIN RAMIREZ" and $row['vendedor']!=="JESUS ALFREDO LADERA MORENO" and $row['vendedor']!=="WILLIAM ANDRES RODRIGUEZ MONASTERIOS") {?>
	      <td><div style="text-align: center; background-color: lightblue; color: red;"><?php echo $row['comision']; ?></td>
		    <td><div style="text-align: center; background-color: lightblue; color: red;"><?php echo $row['comision_cliente_nuevo']; ?></td>
		    <td><div style="text-align: center; background-color: lightblue; color: red;"><?php echo $row['comision_por_despacho']; ?></td>
		    <td><div style="text-align: center; background-color: lightblue; color: black;"><?php echo number_format($total_comision_linea,2) ; ?></td>	
		  	<?php }else{ 	
		    ?><td><div style="text-align: center; background-color: lightblue; color: red;"><?php echo $row['comision']; ?></td> <?php
		    ?><td><div style="text-align: center; background-color: lightblue; color: red;"><?php echo ""; ?></td> <?php 
		    ?><td><div style="text-align: center; background-color: lightblue; color: red;"><?php echo ""; ?></td> <?php 
		    ?><td><div style="text-align: center; background-color: lightblue; color: red;"><?php echo ""; ?></td> <?php 	

				  	  } ?>	
		
				<?php 
if ($row['vendedor']!=="MARTIN RAMIREZ" and $row['vendedor']!=="JESUS ALFREDO LADERA MORENO" and $row['vendedor']!=="WILLIAM ANDRES RODRIGUEZ MONASTERIOS") {
				$total_comision=number_format($total_comision,2)+number_format($row['comision'],2)+number_format($row['comision_cliente_nuevo'],2)+number_format($row['comision_por_despacho'],2); 
     }else{
        $total_comision=$total_comision+$row['comision'];
				$total_por_cobrar=$total_por_cobrar+number_format($row['total_desc'],2);} 
				$total_por_cobrar=$total_por_cobrar+number_format($row['total_desc'],2); ?>
				<td>
<?php 

			 ?>
			<div style="text-align: center; background-color: lightblue; color: red;">

			<a href="factura_reporte_vendedores_comisiones.php?
			id_factura=<?php echo $row['id_factura']; ?>&
			id_cliente=<?php echo $row['id_cliente']; ?>&	
			nombres=<?php echo $row['nombres']; ?>&
			volumen=<?php echo $row['volumen']; ?>&			
			cedula=<?php echo $row['cedula']; ?>&			
			direccion=<?php echo $row['direccion']; ?>&	
			nro_factura=<?php echo $row['nro_factura']; ?>&
			vendedor=<?php echo $row['vendedor']; ?>&
			id_vendedor=<?php echo $row['id_vendedor']; ?>&			
			fecha_reg=<?php echo $fecha_reg; ?>&
			total=<?php echo $row['total'] ;?>&
			descuento=<?php echo $row['descuento'] ;?>&
			total_desc=<?php echo $row['total_desc']; ?>">Ver Factura</a> 
			<?php ?>
			<div style="text-align: center; background-color: lightgreen; color: red;"><?php if($row['pagada']=='NO'){ ?>
			<a href="pagar_facturas_vendedores.php?
			id_factura=<?php echo $row['id_factura'] ;?>&
			nro_factura=<?php echo $row['nro_factura']; ?>&
			vendedor=<?php echo $row['vendedor'] ;?>&
			id_vendedor=<?php echo $row['id_vendedor']; ?>&			
			fecha_reg=<?php echo $fecha_reg; ?>&
			total=<?php echo $row['total'] ;?>&
			descuento=<?php echo $row['descuento'] ;?>&
			total_desc=<?php echo $row['total_desc']; ?>">Pagar Factura</a> 
<?php } ?>
			<div style="text-align: center; background-color: lightgreen; color: red;"><?php if($row['pagada']=='SI' AND $row['comision_pagada']=='NO' AND $row['nombre']<>'OFICINA'){ ?>
			<a href="pagar_comision.php?
			id_factura=<?php echo $row['id_factura'] ;?>&
			nro_factura=<?php echo $row['nro_factura']; ?>&
			vendedor=<?php echo $row['vendedor'] ;?>&
			pagada=<?php echo $row['pagada'] ;?>&	
			comision_pagada=<?php echo $row['comision_pagada'] ;?>&		
			cedula_vendedor=<?php echo $row['cedula_vendedor'] ;?>&			
			id_vendedor=<?php echo $row['id_vendedor']; ?>&			
			fecha_reg=<?php echo $fecha_reg; ?>&
			total=<?php echo $row['total'] ;?>&
			descuento=<?php echo $row['descuento'] ;?>&
			total_desc=<?php echo $row['total_desc']; ?>">Pagar Comision</a> 

			<?php
			?>

			<?php
			
			
}
			?>
		</td>

	  </tr>
    <?php
		}
		?>
<tr class='table-row'>
		
		<td><?php echo ""; ?></td>
		<td><?php echo ""; ?></td>		
		<td><?php echo ""; ?></td>
		<td><div class="monto"><?php echo ""; ?></div></td>
		<td><div class="monto"><?php echo ""; ?></div></td>
		<td><div class="monto"><?php echo ""; ?></div></td>
		<td><?php echo ""; ?></td>
				<td><?php echo ""; ?></td>
		<td><FONT FACE="impact" SIZE=3 COLOR="black" align="center"    ><?php echo "TOTAL"; ?></td>		
		<td><FONT FACE="impact" SIZE=3 COLOR="black" align="center"    ><?php echo "COMISION"; ?></td>
		<td><FONT FACE="impact" SIZE=3 COLOR="black" align="center"    ><?php echo  number_format($total_comision,2); ?></td>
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
</body>
</html>