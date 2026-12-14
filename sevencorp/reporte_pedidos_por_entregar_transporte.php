<?php 
session_start();
define("NRO_REGISTROS",50);
require_once('coneccion/conexion.php');
$suma=0;
// Si se cerro la sesión por otro lado
$definido=isset($_SESSION['usuario']);
// No está definido la variable
if ($definido==false){

    header("Location:error1.php");
    exit();
         
}
if(isset($_GET['id_cliente'])){

  $id_cliente=$_GET['id_cliente'];



  $sql2='SELECT *,zona FROM tab_clientes WHERE (id_cliente = '.$id_cliente.')';
    
  $query2 = $pdo_conn -> prepare($sql2); 
  $query2 -> execute(); 
  $results = $query2 -> fetchAll(PDO::FETCH_OBJ); 

  if($query2 -> rowCount() > 0) { 
  
    foreach($results as $result) { 

      $cliente                       = $result -> nombres." ".$result -> apellidos;
      $_SESSION['nombres']           = $result -> nombres;
      $_SESSION['nombre']            = $result -> vendedor; 
      $_SESSION['vendedor']          = $result -> vendedor;     
      $_SESSION['id_vendedor']       = $result -> id_vendedor;
      $_SESSION['direccion']         = $result -> direccion;
      $_SESSION['cedula']            = $result -> cedula;
      $_SESSION['celular']           = $result -> celular;      
      $_SESSION['direcciongooglemap']= $result -> direcciongooglemap;       
      $_SESSION['id_cliente']        = $result -> id_cliente;
      $_SESSION['telefono']          = $result -> telefono;
      $_SESSION['vendedor']          = $result -> vendedor;  
     $_SESSION['zona']          = $result -> zona;  
      $nombre=$result -> vendedor;
$zona= $result -> zona;
$direccion=$_SESSION['direccion'];
$cedula=$_SESSION['direccion'];


      } // foreach($results as $result)

    } // if($query2 -> rowCount() > 0)
    
} // if(isset($_GET['id_cliente'])) 
   ?> 
   <!DOCTYPE html>
<html>
<head>

<meta charset="utf-8">
<title>SevenCorp - Reporte Despachos  ?></title>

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


 <td><a href="../panimport/reporte_pedidos_por_entregar_transporte.php" ><img src='../sevencorp/imagen/imgvenezon1.png' width='250px' height='auto' alt="Paisaje"></a></td>    <p><div> <FONT FACE="impact" SIZE=2 COLOR="green" align="center"><h3>Reporte Pedidos por Entregar</h3> </div> </FONT>
<center>
    <a id="menu" href="panel.php">Menu</a>

    <a id="volver" href="despacho.php">Volver</a>
    <a href="#" id="Imprimir" onclick="printe()">Imprimir</a> 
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
 $sql = 'SELECT * FROM tab_facturas  WHERE (nro_factura LIKE :keyword OR fecha_reg LIKE :keyword OR total LIKE :keyword OR descuento LIKE :keyword OR total_desc LIKE :keyword)   AND entregada = "NO" ORDER BY ZONA DESC ';

   $sql6="UPDATE tab_facturas AS C  INNER JOIN tab_clientes as v on c.id_cliente=v.id_cliente set c.direcciongoogle=v.direcciongooglemap ";
$query = $pdo_conn->query($sql6); 
   $sql6="UPDATE tab_facturas AS C  INNER JOIN tab_zonas as v on c.zona=v.zona set c.tarifa=v.tarifa ";
$query = $pdo_conn->query($sql6);
   $sql6="UPDATE tab_clientes AS C  INNER JOIN tab_zonas as v on c.zona=v.zona set c.tarifa=v.tarifa ";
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

    </td>

    </tr>
    <?php
    ?>

    







 
    <?php 





require_once('../sevencorp/coneccion/conexion.php');



 
  $search_keyword = '';
  if(!empty($_POST['search']['keyword'])) {
    $search_keyword = $_POST['search']['keyword'];
  }
 $sql = 'SELECT * FROM tab_facturas  WHERE (nro_factura LIKE :keyword OR fecha_reg LIKE :keyword OR total LIKE :keyword OR descuento LIKE :keyword OR total_desc LIKE :keyword)   AND entregada = "NO" ORDER BY ZONA DESC ';
   $sql6="UPDATE tab_facturas AS C  INNER JOIN tab_clientes as v on c.id_cliente=v.id_cliente set c.direcciongoogle=v.direcciongooglemap ";
$query = $pdo_conn->query($sql6); 
   $sql6="UPDATE tab_facturas AS C  INNER JOIN tab_clientes as v on c.id_cliente=v.id_cliente set c.direcciongoogle=v.direcciongooglemap ";
$query = $pdo_conn->query($sql6);
   $sql6="UPDATE tab_facturas AS C  INNER JOIN tab_zonas as v on c.zona=v.zona set c.tarifa=v.tarifa ";
$query = $pdo_conn->query($sql6);
   $sql6="UPDATE tab_clientes AS C  INNER JOIN tab_zonas as v on c.zona=v.zona set c.tarifa=v.tarifa ";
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








<table class="table table-bordered table-hover">
  <thead>
  <tr class='th_color'>
    
    <th class='table-header' width='1%'><FONT FACE="impact" SIZE=3 COLOR="black" align="center"    >Nota</th>
    <th class='table-header' width='1%'><FONT FACE="impact" SIZE=3 COLOR="black" align="center"    >Cliente</th>    

    <th class='table-header' width='8%'><FONT FACE="impact" SIZE=3 COLOR="black" align="center"    >Direccion</th> 
    <th class='table-header' width='1%'><FONT FACE="impact" SIZE=3 COLOR="black" align="center"    >Celular</th>  

    <th class='table-header' width='1%' ><FONT FACE="impact" SIZE=3 COLOR="black" align="center"    >Zona.</th>   
    <th class='table-header' width='1%' ><FONT FACE="impact" SIZE=3 COLOR="black" align="center"    >Tarifa.</th>   
     
    <th class='table-header' width='2%' ><FONT FACE="impact" SIZE=3 COLOR="black" align="center"    >Firma Sello Cliente.</th>    


  </tr>
  </thead>
  <tbody id='table-body'>
  <?php
  $datetime = new DateTime();
  $fechaActual = date('Y-m-d');
  $total_envio=0;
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
    ?>
        <tr class='table-row'>
        <td><?php echo $row['nro_factura']; ?></td>
        <td><?php echo $row['nombres']; ?></td>   
                <td><div ><?php echo $row['direccion']; ?></div></td>
        <td><?php echo $row['celular']; ?></td>  
 
        <td><?php echo $row['zona']; ?></td>  
        <td><?php echo number_format($row['total_desc']*0.02,2); ?></td> 
             <td><?php echo ""; ?></td>  

<?php $total_envio=$total_envio+($row['total_desc']*0.02); ?>
  




        <?php 

 ?>
 


    
      <?php
      
        if($row['anulado']=='no'){

          $id_factura_anular=$row['id_factura'];
          $nro_factura=$row['nro_factura'];
  

  ?>
          <div style="text-align: center; background-color: lightcoral; color: red;"><?php 

      
        }else{

          echo "";
}


      ?>
    </td>

    </tr>
    <?php
    }
    ?>
<tr class='table-row'>
    





    <?php if($nombre!=='OFICINA'){;  
      ?>    


          <?php
      }
      ?>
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





</body>
</html>
<?php 
require_once('../panimport/coneccion/conexion.php');



 
  $search_keyword = '';
  if(!empty($_POST['search']['keyword'])) {
    $search_keyword = $_POST['search']['keyword'];
  }
     $sql6="UPDATE tab_facturas AS C  INNER JOIN tab_clientes as v on c.id_cliente=v.id_cliente set c.direcciongoogle=v.direcciongooglemap ";
$query = $pdo_conn->query($sql6); 
 $sql = 'SELECT *,total_desc FROM tab_facturas  WHERE (nro_factura LIKE :keyword OR fecha_reg LIKE :keyword OR total LIKE :keyword OR descuento LIKE :keyword OR total_desc LIKE :keyword)   AND entregada = "NO" ORDER BY ZONA DESC ';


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
    ?>
        <tr class='table-row'>
        <td><?php echo $row['nro_factura']; ?></td>
        <td><?php echo $row['nombres']; ?></td>   
                <td><div ><?php echo $row['direccion']; ?></div></td>
        <td><?php echo $row['celular']; ?></td>  

        <td><?php echo $row['zona']; ?></td> 

        <td><?php echo number_format($row['total_desc']*0.02,2); ?></td>          
        <td><?php echo ""; ?></td>  
 
<?php $total_envio=$total_envio+($row['total_desc']*0.02); ?>

  




        <?php 

 ?>
 


    
      <?php
      
        if($row['anulado']=='no'){

          $id_factura_anular=$row['id_factura'];
          $nro_factura=$row['nro_factura'];
  

  ?>
          <div style="text-align: center; background-color: lightcoral; color: red;"><?php 

      
        }else{

          echo "";
}


      ?>
    </td>

    </tr>
    <?php
    }
    ?>

    





    <?php if($nombre!=='OFICINA'){;  
      ?>    


          <?php
      }
      ?>
    <?php 
  }

  ?>
<tr class='table-row'>
        <td><?php echo ""; ?></td>
  <td><?php echo ""; ?></td> 
  <td><?php echo ""; ?></td>
  <td><?php echo ""; ?></td>

  <td><?php echo ""; ?></td> 

        <td><?php echo number_format($total_envio,2); ?></td>          
        <td><?php echo ""; ?></td>  

 </div>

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
  ?>
 </div>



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


  
</body>
</html>
