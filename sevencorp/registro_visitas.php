<?php 
session_start();
define("NRO_REGISTROS",1000);
require_once('coneccion/conexion.php');
$suma=0;
// Si se cerro la sesión por otro lado
$definido=isset($_SESSION['usuario']);
// No está definido la variable
if ($definido==false){

    header("Location:error1.php");
    exit();
         
}
if(isset($_GET['id_vendedor'])){

  $id_vendedor=$_GET['id_vendedor'];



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
  $nombre=$_SESSION['nombre']; 
   ?> 
   <!DOCTYPE html>
<html>
<head>

<meta charset="utf-8">
<title>SevenCorp - Reporte Facturas por Cobrar <?php echo  $_SESSION['nombre']  ?></title>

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


          <td><a href="../panimport/reporte_facturas_vendedores.php?
      nombre=<?php echo $_SESSION['nombre']?>&
      id_vendedor=<?php echo $_SESSION['id_vendedor']?>&
      direccion=<?php echo $_SESSION['direccion']?>& 
      telefono_vendedor=<?php echo $_SESSION['telefono_vendedor']?>& 
      cedula_vendedor=<?php echo $_SESSION['cedula_vendedor']?>&
      id_vendedor=<?php echo $_SESSION['id_vendedor']?>&        
      celular_vendedor=<?php echo $_SESSION['celular_vendedor']?>" ><img src='../sevencorp/imagen/imgSevenCorp1.png' width='250px'  height='auto' alt="Paisaje"></a></td> 
   <p><div> <FONT FACE="impact" SIZE=2 COLOR="green" align="center"><h3>Reporte Facturas por Cobrar Vendedores</h3> </div> </FONT>
<center>
    <a id="menu" href="panel.php">Menu</a>
    <a id="volver" href="buscar_vendedores.php">Volver</a>
    <a href="#" id="Imprimir" SIZE : landscape onclick="printe()">Imprimir</a> 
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
  $sql = 'SELECT * FROM tab_visitas  ORDER BY fecha_reg DESC';
  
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

      <span class="input-group-btn">

      </span>
    </div><!-- /input-group -->
  </div><!-- /.col-lg-6 -->
</div><!-- /.row -->
</div>
</nav>

<div class="table-responsive">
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
  <b>Celular:</b>     <?php echo $_SESSION['celular_vendedor']; ?>



<table class="table table-bordered table-hover">
  <thead>
  <tr class='th_color'>
    
    <th class='table-header'  style="vertical-align:middle" width='1%'><div style="text-align: center;  color: black;"><FONT FACE="impact" SIZE=3 COLOR="black"    >Fecha</th>
   <th class='table-header'  style="vertical-align:middle" width='3%'><div style="text-align: center;  color: black;"><FONT FACE="impact" SIZE=3 COLOR="black" align="center"    >Cliente</th>    



  </tr>
  </thead>
  <tbody id='table-body'>
  <?php
  $datetime = new DateTime();
  $fechaActual = date('Y-m-d');
$total_por_cobrar_con_atraso=0;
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

  $datetime1 = date_create($fecha_reg);
  $datetime2 = date_create($fechaActual);
  $contador = date_diff($datetime1, $datetime2);
    $differenceFormat = '%a';


    ?>
        <tr class='table-row'>


        <td><?php echo $fecha_reg; ?></td>
        <td><?php echo $row['nombres']; ?></td>           
      
       


  




        <?php 

 ?>
 


    
      <?php
      

  

  

      ?>
    </td>

    </tr>
    <?php
    }
    ?>
<tr class='table-row'>
    


    <td><div class="monto"><?php echo ""; ?></div></td>
    <td><div class="monto"><?php echo ""; ?></div></td>
    <td><FONT FACE="impact" SIZE=3 COLOR="black" align="center"    ><?php echo "Total"; ?></td>   
    <td><FONT FACE="impact" SIZE=3 COLOR="black" align="center"    ><?php echo "Por Cobrar"; ?></td>
    <td><FONT FACE="impact" SIZE=3 COLOR="darkgreen" align="center"    ><div class="monto"><?php echo number_format($total_por_cobrar,2); ?></div></td>
        <?php if ($_SESSION['nombre']<>'MANUEL FERRAZ' AND $_SESSION['nombre']<>'OFICINA') {?>  
  <td><FONT FACE="impact" SIZE=3 COLOR="darkgreen" align="center"    ><div class="monto"><?php echo number_format($total_por_cobrar_con_atraso/0.80,2); ?></div></td>
    <td><FONT FACE="impact" SIZE=3 COLOR="darkgreen" align="center"    ><div class="monto"><?php echo number_format($total_comision,2); ?></div></td>


          <?php
      }
      ?>
    <?php 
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


 <div class="productodato">
   <?php

      // echo "<b>Total Ganancia: </b>".number_format($total_ganacia,2,',','.');

    ?>
  </div>  

</div>  

</div>

<br/>

<div class="form-horizontal">

  <div class="form-group">

    <div class="usuario3">

    </div>

  </div> <!-- class="form-group" -->  

</div>

</div> <!-- class="container" -->   
</body>
</html>
