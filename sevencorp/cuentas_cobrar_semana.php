<?php 
session_start();
define("NRO_REGISTROS",5000);
require_once('coneccion/conexion.php');
$suma=0;
// Si se cerro la sesión por otro lado
$definido=isset($_SESSION['usuario']);
// No está definido la variable
if ($definido==false){

    header("Location:error1.php");
    exit();
         
}
$fechaActual = date('y-m-d');

if(isset($_GET['id_vendedor'])){

  $id_vendedor=$_GET['id_vendedor'];

  $sql2='SELECT * FROM tab_vendedores WHERE (id_vendedor = '.$id_vendedor.')';
    
  $query2 = $pdo_conn -> prepare($sql2); 
  $query2 -> execute(); 
  $results = $query2 -> fetchAll(PDO::FETCH_OBJ); 

  if($query2 -> rowCount() > 0) { 
  
    foreach($results as $result) { 

      $_SESSION['nombre']               = $result -> nombre;
      $_SESSION['cedula_vendedor']      = $result -> cedula_vendedor;
      $_SESSION['id_vendedor']          = $result -> id_vendedor;
      $_SESSION['telefono_vendedor']    = $result -> telefono_vendedor;
      $_SESSION['nombre']               = $result -> nombre;  
      $_SESSION['nombre']               = $result -> nombre;  
      $_SESSION['celular_vendedor']     = $result -> celular_vendedor;  

      } // foreach($results as $result)

    } // if($query2 -> rowCount() > 0)
    
} // if(isset($_GET['id_vendedor']))  nombre


   ?>  
   <!DOCTYPE html>
<html>
<head>

<meta charset="utf-8">
<title>SevenCorp - Reporte Facturas por Cobrar Semana <?php echo  $_SESSION['nombre']  ?></title>

<link rel="stylesheet" href="demo/libs/bundled.css">
<script src="demo/libs/bundled.js"></script>
<script src="js/jquery-latest.js"></script>
<link rel="stylesheet" type="text/css" href="css/jquery-confirm.css"/>
<script type="text/javascript" src="js/jquery-confirm.js"></script>

<link rel="stylesheet" type="text/css" >
<script ></script>
<link rel="stylesheet" href="fonts/style.css">

<link rel="shortcut icon" href="imagen/avatar.png" />

<style type="text/css">
  
  .productodato{

    font-size:19px; 
    text-align:center;
    
  }
    .descripcion{

  text-align:left;   

  }
  .monto{

  text-align:center;   

  }
  .cantidad{

    width:65px;
    text-align:center;

  }
  
  @media screen and (max-width:400px ) {

  .productodato{

    font-size:19px; 
    
  }
     
  }   
    
</style>
  <style>
            @media print{
              .no-print, .no-print *{
                display: none !important;}}
   

</style>

<script>
function printe(){
  //desaparece el boton
  document.getElementById("menu").style.display='none';
  document.getElementById("volver").style.display='none';
  document.getElementById("Imprimir").style.display='none';
  
  //se imprime la pagina
  window.print();
  //reaparece el boton
  document.getElementById("menu").style.display='inline';
  document.getElementById("volver").style.display='inline';
  document.getElementById("Imprimir").style.display='inline';
  
}
</script>

</head>

<body>
  <header align="left">

          <td><a href="../panimport/cuentas_por_cobrar_oficina.php" ><img src='../sevencorp/imagen/imgSevenCorp1.png' width='250px'  height='auto' alt="Paisaje"></a></td> 
   <p><div> <FONT FACE="verdana" SIZE=2 COLOR="green" align="center"><h3>Reporte Facturas por Cobrar </h3> </div> </FONT>
<center>

    <a id="menu" href="panel.php">Menu</a>

    <a id="volver" href="buscar_vendedores.php">Volver</a>
    <a href="#" id="Imprimir" onclick="printe()">Imprimir</a> 
  </div>
    <br><FONT FACE="verdana" SIZE=5 COLOR="black" align="center"    ><?php echo $fechaActual; ?></font>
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

 $sql = 'SELECT * FROM tab_facturas  WHERE (nro_factura LIKE :keyword)   
 and id_cliente <> 334
 and id_cliente <> 512
 and id_cliente <> 539
 and id_cliente <> 389
 and id_cliente <> 440
 and id_cliente <> 405
 and id_cliente <> 555 
 and anulado = "no"


 and pagada="NO" 
 ORDER BY  fecha_reg asc  ';
   $sql6="UPDATE tab_facturas AS C  INNER JOIN tab_clientes as v on c.id_cliente=v.id_cliente set c.direcciongoogle=v.direcciongooglemap,  c.apellidos=v.apellidos   ";
$query = $pdo_conn->query($sql6); 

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








   <a align="center"><img src='imagen/imgSevenCorp1.png' alt='logo SevenCorp' width='100px' height='auto' align="center">   <a align="center"><img src='../panimport/imagen/panimport.png' alt='logo SevenCorp' width='100px' height='auto' align="center">

<table class="table table-bordered table-hover">
  <thead>
  <tr class='th_color'>
    
    <th class='table-header' width='1%'><FONT FACE="verdana" SIZE=3 COLOR="black" align="center"    >Nota</th>
    <th class='table-header' width='1%'><FONT FACE="verdana" SIZE=3 COLOR="black" align="center"    >Fecha</th>      
    <th class='table-header' width='7%'><FONT FACE="verdana" SIZE=3 COLOR="black" align="center"    >Cliente</th> 
    <th class='table-header' width='7%'><FONT FACE="verdana" SIZE=3 COLOR="black" align="center"    >Contacto</th>          
    <th class='table-header' width='8%'><FONT FACE="verdana" SIZE=3 COLOR="black" align="center"    >Direccion</th>
    <th class='table-header' width='2%'><FONT FACE="verdana" SIZE=3 COLOR="black" align="center"    >Telefono</th>   
    <th class='table-header' width='5%'><FONT FACE="verdana" SIZE=3 COLOR="black" align="center"    >Celular</th>  
    <th class='table-header' width='1%' ><FONT FACE="verdana" SIZE=3 COLOR="black" align="center"   >Total.</th>
    <th class='table-header' width='2%' ><FONT FACE="verdana" SIZE=3 COLOR="black" align="center"   >Zona.</th>  
    <th class='table-header' width='2%' ><FONT FACE="verdana" SIZE=3 COLOR="black" align="center"   >Vendedor.</th>            
    <th class='table-header' width='2%' ><FONT FACE="verdana" SIZE=3 COLOR="black" align="center"   >Dias.</th>
    <td class='no-print' width='2%' ><FONT FACE="verdana" SIZE=3 COLOR="black" align="center"       >Notificar.</th>   


  </tr>
  </thead>
  <tbody id='table-body'>
  <?php
  $datetime = new DateTime();
  $fechaActual = date('Y-m-d');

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
$nombre=$row['vendedor'];
$total_comision_linea=$row['comision_cliente_nuevo']+$row['comision_por_despacho']+$row['comision'];
$total_por_cobrar=$total_por_cobrar+$row['total_desc'];
$total_comision=$total_comision+$total_comision_linea;
$datetime1 = date_create($fecha_reg);
$datetime2 = date_create($fechaActual);
$contador = date_diff($datetime1, $datetime2);
$differenceFormat = '%a';
$dias_pago= $contador->format($differenceFormat); 

    ?>
        <tr class='table-row'>
            <?php if ($dias_pago<=23) {?>
                     <?php echo ""; ?></td> 
   <?php        }else{ ?>
    <td><a href="factura_full_reporte.php?id_factura=<?php echo $row['id_factura'] ;?>&nro_factura=<?php echo $row['nro_factura']; ?>&nombres=<?php echo $row['nombres']; ?>&cedula=<?php echo $row['cedula']; ?>&total=<?php echo $row['total']; ?>&total_desc=<?php echo $row['total_desc']; ?>&celular=<?php echo $row['celular']; ?>&telefono=<?php echo $row['telefono']; ?>&nombre=<?php echo $row['nombre']; ?>&direccion=<?php echo $row['direccion']; ?>&descuento=<?php echo $row['descuento']; ?>&zona=<?php echo $row['zona']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>" > 
      <?php echo $row['nro_factura']; ?> <a></td> 
        <td><?php echo $row['fecha_reg']; ?></td>        
        <td><?php echo $row['nombres']; ?></td> 
        <td><?php echo $row['apellidos']; ?></td>             
        <td><div><?php echo $row['direccion']; ?></div></td>
        <td><?php echo $row['telefono']; ?></td>  
        <td><?php echo $row['celular']; ?></td>  
        <?php if ($dias_pago<=40 ) {?>
                <td>   <?php echo number_format($row['total_desc'],2);?></td> 
 <?php        }else{ ?>

        <td><?php echo number_format($row['total']/.8-$row['abono_factura'],2);} ?></td>  


        <td><?php echo $row['zona']; ?></td>  
        <td><?php echo $row['vendedor']; ?></td>          
        <?php if ($dias_pago>15) {?>

    <td><font size="3px" face="verdana" color="red" align = "center">
      <div style="text-align: center;  color: red;"><?php echo $contador->format($differenceFormat);?>

  <td class='no-print'> 
              <div style="text-align: center; background-color: lightyellow; color: red;">
<font size="2px" face="verdana" color="black" align = "center"><div style="text-align: center; background-color: lightcoral; color: red;">
<a href="pagos_factura.php?cedula=<?php echo $row['cedula_vendedor'] ;?>&
  monto_a_entregar=<?php echo $row['total']-$row['abono_factura']; ?>&
nro_factura=<?php echo $row['nro_factura']; ?>&
vendedor=<?php echo $row['vendedor'] ;?>&
nombre=<?php echo $row['vendedor'] ;?>&
nombres=<?php echo $row['nombres'] ;?>&
abono_factura=<?php echo $row['abono_factura'] ;?>&
id_vendedor=<?php echo $row['id_vendedor']; ?>&
fecha_reg=<?php echo $fecha_reg; ?>&
dias_pago=<?php echo $dias_pago; ?>&
total=<?php echo $row['total'] ;?>&
comision=<?php echo $row['comision'] ;?>&
descuento=<?php echo $row['descuento'] ;?>&
descuento_pago=<?php echo $row['descuento_pago'] ;?>&
total_desc=<?php echo $row['total_desc']; ?>"><font size="2px" face="verdana" color="black" align = "center">Pasar Cobrando</a><br>
              <div style="text-align: center; background-color: lightyellow; color: red;">
   <a class='no-print' href="https://api.whatsapp.com/send?phone=<?php echo $row['celular'];?>&text=Saludos%20Cordiales,%20
    <?php echo $row['nombres'];?>%20Le%20Notificamos%20que%20la%20Nota%20<?php echo $row['nro_factura'];?>%20por%20un%20monto%20de%20%20$
    <?php echo number_format($row['total_desc'],2);?>%20,%20esta%20llegando%20%20a%20su%20vencimiento%20%20Muchas%20Gracias%20por%20su%20Atenciòn." target="_blank">Notificacion Vencimiento</a><br>


        <?php $mod_date = strtotime($fecha_reg."+ 31 days"); ?>


                        <div style="text-align: center; background-color: lightskyblue; color: red;">

      <a href="https://api.whatsapp.com/send?phone=<?php echo $row['celular'];?>&text=Saludos%20Cordiales,%20*<?php echo $row['nombres'];?>*
        %20Le%20Notificamos%20que%20la%20Nota%20*<?php echo $row['nro_factura'];?>*%20por%20un%20monto%20de%20%20*$<?php echo number_format($row['total_desc']/.80,2);?>*%20,que%20presenta%20*<?php echo $dias_pago;?>%20dias*%20de%20su%20%20emision%20esta%20%20próximo%20a%20llegar%20al%20limite%20para%20poder%20disfrutar%20de%20su%20Descuento,%20la%20fecha%20limite%20para%20pagar%20la%20factura%20es%20*<?php echo  date("d-m-Y",$mod_date);?>*%20el%20descuento%20es%20del%20*20%%20 %20y%20el%20monto%20a%20pagar%20en divisas%20antes%20de%20esa%20fecha%20es%20*$<?php echo number_format($row['total_desc'],2);?>*,%20%20%20*Aproveche%20y%20no%20pierda%20su%20Descuento*." target="_blank">Notificacion Perdida Descuento</a><br>  

                        <div style="text-align: center; background-color: lightgoldenrodyellow; color: red;">
      <a href="https://api.whatsapp.com/send?phone=<?php echo $row['celular'];?>&text=Saludos%20Cordiales,%20<?php echo $row['nombres'];?>
        %20Le%20Notificamos%20que%20la%20Nota%20
                <?php echo $row['nro_factura'];?>
                        %20por%20un%20monto%20de%20%20$
        <?php echo number_format($row['total']/0.80-$row['abono_factura'],2);?>

        %20,%20presenta%20
        <?php echo $dias_pago;?>%20dias%20de%20su%20%20emision%20y%20debe%20


        %20ser%20cancelada,%20agradecido%20de%20antemano%20por%20colaboracion%20,gracias%20por%20su%20Atenciòn." target="_blank">Notificacion de Atraso</a><br>
  <?php
   }
   } 
   }
   }





require_once('../panimport/coneccion/conexion.php');



 
  $search_keyword = '';
  if(!empty($_POST['search']['keyword'])) {
    $search_keyword = $_POST['search']['keyword'];
  }
 $sql = 'SELECT * FROM tab_facturas  WHERE (nro_factura LIKE :keyword)   
  


 and pagada="NO" 
 ORDER BY fecha_reg asc  ';

   $sql6="UPDATE tab_facturas AS C  INNER JOIN tab_clientes as v on c.id_cliente=v.id_cliente set c.direcciongoogle=v.direcciongooglemap order by c.fecha_reg";
$query = $pdo_conn->query($sql6); 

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

<!--<input type='text' name='search[keyword]' value="<?php echo $search_keyword; ?>" id='keyword' maxlength='25'>-->





  <thead>




  <tr class='th_color'>
    
    <th class='table-header' width='1%'><FONT FACE="verdana" SIZE=3 COLOR="black" align="center"    >Nota</th>
    <th class='table-header' width='1%'><FONT FACE="verdana" SIZE=3 COLOR="black" align="center"    >Fecha</th>      
    <th class='table-header' width='7%'><FONT FACE="verdana" SIZE=3 COLOR="black" align="center"    >Cliente</th> 
    <th class='table-header' width='7%'><FONT FACE="verdana" SIZE=3 COLOR="black" align="center"    >Contacto</th>          
    <th class='table-header' width='8%'><FONT FACE="verdana" SIZE=3 COLOR="black" align="center"    >Direccion</th>
    <th class='table-header' width='2%'><FONT FACE="verdana" SIZE=3 COLOR="black" align="center"    >Telefono</th>   
    <th class='table-header' width='5%'><FONT FACE="verdana" SIZE=3 COLOR="black" align="center"    >Celular</th>  
    <th class='table-header' width='1%' ><FONT FACE="verdana" SIZE=3 COLOR="black" align="center"   >Total.</th>
    <th class='table-header' width='2%' ><FONT FACE="verdana" SIZE=3 COLOR="black" align="center"   >Zona.</th>  
    <th class='table-header' width='2%' ><FONT FACE="verdana" SIZE=3 COLOR="black" align="center"   >Vendedor.</th>            
    <th class='table-header' width='2%' ><FONT FACE="verdana" SIZE=3 COLOR="black" align="center"   >Dias.</th>
    <td class='no-print' width='2%' ><FONT FACE="verdana" SIZE=3 COLOR="black" align="center"       >Notificar.</th>            



  </tr>

  <?php
  $datetime = new DateTime();
  $fechaActual = date('Y-m-d');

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
      $nombre=$row['vendedor'];
      $total_comision_linea=$row['comision_cliente_nuevo']+$row['comision_por_despacho']+$row['comision'];
      $total_por_cobrar=$total_por_cobrar+$row['total_desc'];
      $total_comision=$total_comision+$total_comision_linea;
      $datetime1 = date_create($fecha_reg);
      $datetime2 = date_create($fechaActual);
      $contador = date_diff($datetime1, $datetime2);
      $differenceFormat = '%a';
      $dias_pago= $contador->format($differenceFormat); 
    ?>

           <?php if ($dias_pago<23 ) {?>
                   <?php echo ""; ?></td> 
 <?php        }else{ ?>
    <td><a href="factura_full_reporte.php?id_factura=<?php echo $row['id_factura'] ;?>&nro_factura=<?php echo $row['nro_factura']; ?>&nombres=<?php echo $row['nombres']; ?>&cedula=<?php echo $row['cedula']; ?>&total=<?php echo $row['total']; ?>&total_desc=<?php echo $row['total_desc']; ?>&celular=<?php echo $row['celular']; ?>&telefono=<?php echo $row['telefono']; ?>&nombre=<?php echo $row['nombre']; ?>&direccion=<?php echo $row['direccion']; ?>&descuento=<?php echo $row['descuento']; ?>&abono_factura=<?php echo $row['abono_factura']; ?>&zona=<?php echo $row['zona']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>" > 
      <?php echo $row['nro_factura']; ?> <a>
        <td><?php echo $row['fecha_reg']; ?></td>        
        <td><?php echo $row['nombres']; ?></td>
        <td><?php echo $row['apellidos']; ?></td>             
        <td><div ><?php echo $row['direccion']; ?></div></td>
        <td><?php echo $row['telefono']; ?></td>                  
        <td><?php echo $row['celular']; ?></td>  
        <?php if ($dias_pago<=40   ) {?>
                   <td><?php echo number_format($row['total_desc'],2);?></td> 
 <?php        }else{ ?>

        <td><?php echo number_format($row['total']/.8-$row['abono_factura'],2);} ?></td>  
 
        <td><?php echo $row['zona']; ?></td>  
        <td><?php echo $row['vendedor']; ?></td>          
        <?php if ($dias_pago>23) {?>
    <td>

      <font size="3px" face="verdana" color="red" align = "center"><div style="text-align: center;  color: red;"><?php echo $contador->format($differenceFormat);?>

  <td class='no-print'> 
              <div style="text-align: center; background-color: lightyellow; color: red;">
<font size="2px" face="verdana" color="black" align = "center"><div style="text-align: center; background-color: lightcoral; color: red;">
<a href="pagos_factura.php?cedula=<?php echo $row['cedula_vendedor'] ;?>&
  monto_a_entregar=<?php echo $row['total']-$row['abono_factura']; ?>&
nro_factura=<?php echo $row['nro_factura']; ?>&
vendedor=<?php echo $row['vendedor'] ;?>&
nombre=<?php echo $row['vendedor'] ;?>&
nombres=<?php echo $row['nombres'] ;?>&
abono_factura=<?php echo $row['abono_factura'] ;?>&
id_vendedor=<?php echo $row['id_vendedor']; ?>&
fecha_reg=<?php echo $fecha_reg; ?>&
dias_pago=<?php echo $dias_pago; ?>&
total=<?php echo $row['total'] ;?>&
comision=<?php echo $row['comision'] ;?>&
descuento=<?php echo $row['descuento'] ;?>&
descuento_pago=<?php echo $row['descuento_pago'] ;?>&
total_desc=<?php echo $row['total_desc']; ?>"><font size="2px" face="verdana" color="black" align = "center">Pasar Cobrando</a><br>
              <div style="text-align: center; background-color: lightyellow; color: red;">
   <a class='no-print' href="https://api.whatsapp.com/send?phone=<?php echo $row['celular'];?>&text=Saludos%20Cordiales,%20
    <?php echo $row['nombres'];?>%20Le%20Notificamos%20que%20la%20Nota%20<?php echo $row['nro_factura'];?>%20por%20un%20monto%20de%20%20$
    <?php echo number_format($row['total_desc'],2);?>%20,%20esta%20llegando%20%20a%20su%20vencimiento%20%20Muchas%20Gracias%20por%20su%20Atenciòn." target="_blank">Notificacion Vencimiento</a><br>


        <?php $mod_date = strtotime($fecha_reg."+ 31 days"); ?>


                        <div style="text-align: center; background-color: lightskyblue; color: red;">

      <a href="https://api.whatsapp.com/send?phone=<?php echo $row['celular'];?>&text=Saludos%20Cordiales,%20*<?php echo $row['nombres'];?>*
        %20Le%20Notificamos%20que%20la%20Nota%20*<?php echo $row['nro_factura'];?>*%20por%20un%20monto%20de%20%20*$<?php echo number_format($row['total_desc']/.80,2);?>*%20,que%20presenta%20*<?php echo $dias_pago;?>%20dias*%20de%20su%20%20emision%20esta%20%20próximo%20a%20llegar%20al%20limite%20para%20poder%20disfrutar%20de%20su%20Descuento,%20la%20fecha%20limite%20para%20pagar%20la%20factura%20es%20*<?php echo  date("d-m-Y",$mod_date);?>*%20el%20descuento%20es%20del%20*20%%20 %20y%20el%20monto%20a%20pagar%20en divisas%20antes%20de%20esa%20fecha%20es%20*$<?php echo number_format($row['total_desc'],2);?>*,%20%20%20*Aproveche%20y%20no%20pierda%20su%20Descuento*." target="_blank">Notificacion Perdida Descuento</a><br>  

                        <div style="text-align: center; background-color: lightgoldenrodyellow; color: red;">
      <a href="https://api.whatsapp.com/send?phone=<?php echo $row['celular'];?>&text=Saludos%20Cordiales,%20<?php echo $row['nombres'];?>
        %20Le%20Notificamos%20que%20la%20Nota%20
                <?php echo $row['nro_factura'];?>
                        %20por%20un%20monto%20de%20%20$
        <?php echo number_format($row['total']/0.80-$row['abono_factura'],2);?>

        %20,%20presenta%20
        <?php echo $dias_pago;?>%20dias%20de%20su%20%20emision%20y%20debe%20


        %20ser%20cancelada,%20agradecido%20de%20antemano%20por%20colaboracion%20,gracias%20por%20su%20Atenciòn." target="_blank">Notificacion de Atraso</a><br>
<?php }} ?></tr>



    <?php
    }
    }
    ?>










</body>
</html>
