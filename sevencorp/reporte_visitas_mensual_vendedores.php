<?php 
session_start();
define("NRO_REGISTROS",1000);
require_once('coneccion/conexion2.php');
require_once __DIR__ . '/includes/comisiones_sync.php';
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
$_SESSION['nombre']=$_GET['id_vendedor'];


  $sql2='SELECT * FROM tab_vendedores WHERE (id_vendedor = "'.$id_vendedor.'" )';
    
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
  $nombre=$_SESSION['vendedor']; 
   ?> 
   <!DOCTYPE html>
<html>
<head>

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
<meta charset="utf-8">


<link rel="stylesheet" href="demo/libs/bundled.css">
<script src="demo/libs/bundled.js"></script>
<script src="js/jquery-latest.js"></script>
<link rel="stylesheet" type="text/css" href="css/jquery-confirm.css"/>
<script type="text/javascript" src="js/jquery-confirm.js"></script>

<link rel="stylesheet" type="text/css" href="bootstrap/css/bootstrap.min.css">
<script src="bootstrap/js/bootstrap.min.js"></script>
<link rel="stylesheet" href="fonts/style.css">


<meta name="viewport" content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
<style type="text/css">

  body{
  text-align:center;
}
body:before{
  content:'';

  display:inline-block;
  vertical-align:middle;
}
 .btn{

      padding: 10px;
      font-weight: 600;
      font-size: 20px;
      color:  black;
      background-color:lightyellow;
      border-radius: 10px;
      border: 2px solid #0016b0;
    }

      .btn-3{

      padding: 10px;
      font-weight: 600;
      font-size: 20px;
      color:  black;
      background-color:darkorange;
      border-radius: 10px;
      border: 2px solid #0016b0;
    }
        .btn-4{

      padding: 10px;
      font-weight: 600;
      font-size: 12px;
      color:  black;
      background-color:lightskyblue;
      border-radius: 10px;
      border: 2px solid #0016b0;
    }

    .btn:hover{
      color: black;
      background-color:lightyellow ;
    }
     .img{
  margin:10px auto;
  border-radius:50px;
  border: 10px solid #999;
  padding:20px 5px 5px;  width:20px;
  height: 10px;
  overflow: hidden;



  
  }
    .img2{
  margin:10px auto;
  border-radius:50px;
  border: 10px solid #999;
  padding:10px;
  width:10px;
  height: 10px;
  overflow: hidden;


  
  }
      .img3{
  margin:10px auto;
  border-radius:50px;
  border: 10px solid #999;
  padding:5px 5px 5px;
  width:1 0px;
  height: 1 0px;
  overflow: hidden;


  
  }
        .img4{
  margin:10px auto;
  border-radius:50px;
  border: 10px solid #999;
  padding:80px 5px 5px;
  width:10px;
  height: 10px;
  overflow: hidden;


  
  }
          .img5{
  margin:10px auto;
  border-radius:50px;
  border: 10px solid #999;
  padding:8px;
  width:10px;
  height: 10px;
  overflow: hidden;


  
  }
    .btn-1{
      text-decoration: none;
      padding: 10px;
      font-weight: 600;
      font-size: 20px;
      color:  black;
      background-color:darkgray;
      border-radius: 10px;
      border: 2px solid #0016b0;
    }
    .btn-1:hover{
      color:  black;
      background-color:#1883ba;
    }
button{
  background:#1AAB8A;
  color:#000000;
  border:none;
  position:relative;
  height:25px;
  font-size:1.6em;
  padding:0 1em;
  cursor:pointer;
  transition:800ms ease all;
  outline:none;
}
button:hover{
  background:#fff;
  color:#1AAB8A;
}
button:before,button:after{
  content:'';
  position:absolute;
  top:0;
  right:0;
  height:2px;
  width:0;
  background: #1AAB8A;
  transition:400ms ease all;
}
button:after{
  right:inherit;
  top:inherit;
  left:0;
  bottom:0;
}
button:hover:before,button:hover:after{
  width:100%;
  transition:800ms ease all;
}
  .button_slide {
  color: blue;
  background-color:darkorange;
  border: 2px solid #g2g0g0;
  border-radius: 0px;
  padding: 2px 1px;
  display: inline-block;
  font-family: "verdana", monospace;
  font-size: 10px;
  letter-spacing: 1px;
  cursor: pointer;
  box-shadow: inset 0 0 0 0 #gggggg;
  -webkit-transition: ease-out 0.4s;
  -moz-transition: ease-out 0.4s;
  transition: ease-out 0.4s;
}

.slide_down:hover {
  box-shadow: inset 0 100px 0 0 #bbbbbb;
}

.slide_right:hover {
  box-shadow: inset 400px 0 0 0 #aaaaaa;
}

.slide_left:hover {
  box-shadow: inset 0 0 0 50px #cccccc;
}

.slide_diagonal:hover {
  box-shadow: inset 400px 50px 0 0 #dddddd;
}

#outer {
  width: 364px;
  margin: 10px auto 0 auto;
  text-align: center;
}
  .btn{

    padding: 10px;
    font-weight: 600;
    font-size: 20px;
    color:  black;
    background-color:lightyellow;
    border-radius: 10px;
    border: 5px solid #0016b0;
  }

    .btn-3{

    padding: 10px;
    font-weight: 600;
    font-size: 20px;
    color:  black;
    background-color:darkorange;
    border-radius: 10px;
    border: 1px solid #0016b0;
  }
      .btn-4{

    padding: 10px;
    font-weight: 600;
    font-size: 20px;
    color:  black;
    background-color:lightskyblue;
    border-radius: 10px;
    border: 1px solid #0016b0;
  }
        .btn-5{

    padding: 10px;
    font-weight: 200;
    font-size: 15px;
    color:  black;
    background-color:lightseagreen;
    border-radius: 10px;
    border: 1px solid #0016b0;
    min-width: 450px;
    text-align:center;
  }
          .btn-6{

  
  width: 100%;
  padding: 2px;
  border: none;
  margin-bottom: 1px;
  box-sizing: border-box;
  font-size: 2rem;
  text-align: center;
  text-decoration: none;
  background: lightyellow;
  color: #000;
  } 

  .btn-1{
    text-decoration: none;
    padding: 2px;
    font-weight: 600;
    font-size: 20px;
    color:  black;
    background-color:darkgray;
    border-radius: 2px;
    border: 2px solid #0016b0;
  }
  .btn-1:hover{
    color:  black;
    background-color:#1883ba;
  }
  .add{
    background-image: url('../sevencorp/imagen/imgSevenCorp1.png');
    background-color:darkorange;
    border-radius: 3px;
    border: 12px solid #a6abad;
    background-color:darkgray;

}
      .btn-2{
    text-decoration: none;
    padding: 10px;
    font-weight: 600;
    font-size: 20px;
    color:  black;
    background-color:darkgray;
    border-radius: 10px;
    border: 2px solid #0016b0;
  }
  .btn-2:hover{

    color:  black;
    background-color:darkgray; ;
  }
    #container {
      display: inline-block;
  width: 10px;
  height: 1200px;
  padding: 10px;
  border-style: solid;
  font-size: 12px;
  background-color: lightblue;
  overflow: hidden;
  width: 10px;
}
  .btn:hover{
    color: black;
    background-color:lightyellow ;
  }
  .btn-1{
    text-decoration: none;
    padding: 5px;
    font-weight: 600;
    font-size: 20px;
    color:  black;
    background-color:darkgray;
    border-radius: 5px;
    border: 2px solid #0016b0;
  }
  .btn-1:hover{
    color:  black;
    background-color:#1883ba;
  }
  .add{
    background-image: url('../sevencorp/imagen/imgSevenCorp1.png');
    background-color:darkorange;
    border-radius: 8px;
    border: 15px solid #a6abad;
    background-color:darkgray;

}
      .btn-2{
    text-decoration: none;
    padding: 10px;
    font-weight: 600;
    font-size: 20px;
    color:  black;
    background-color:darkgray;
    border-radius: 10px;
    border: 2px solid #0016b0;
  }
  .btn-2:hover{

    color:  black;
    background-color:darkgray; ;
  }
    #container {
      display: inline-block;
  width: 200px;
  height: 100px;
  padding: 10px;
  border-style: solid;
  font-size: 14px;
  background-color: lightblue;
  overflow: hidden;
  width: 10px;
}
</style>
<style type="text/css">
    .tableFixHead    { overflow-y: auto; height: 500px; }
  .tableFixHead th { position: sticky; top: 0; }
  .TableFixeada  { border-collapse: collapse; width: 100%; }
th     { background:#eee; }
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
  .th_color{

    background: green;

  }
    .parpadea {
  
  animation-name: parpadeo;
  animation-duration: 1s;
  animation-timing-function: linear;
  animation-iteration-count: infinite;

  -webkit-animation-name:parpadeo;
  -webkit-animation-duration: 1s;
  -webkit-animation-timing-function: linear;
  -webkit-animation-iteration-count: infinite;
}

@-moz-keyframes parpadeo{  
  0% { opacity: 1.0; }
  50% { opacity: 0.0; }
  100% { opacity: 1.0; }
}

@-webkit-keyframes parpadeo {  
  0% { opacity: 1.0; }
  50% { opacity: 0.0; }
   100% { opacity: 1.0; }
}

@keyframes parpadeo {  
  0% { opacity: 1.0; }
   50% { opacity: 0.0; }
  100% { opacity: 1.0; }
} 
  .navbar{

    background: lightyellow;

  }
  .body1{

    background:silver;

  }
  .menu2{

    font-size:22px;
    color:black;

  }
  .encab{

    font-size:18px;

  }

  @media screen and (max-width:200px ) {

  .menu2{

    font-size:19px;
    color:black;

   }
   
  }   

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
<?php 
  $anioActual = date("Y");

  // Obtener el mes actual (en formato numérico)
  $mesActualNumero = date("n");

  // Array con los nombres de los meses en español
  $nombresMeses = array(
    1 => "Enero",
    2 => "Febrero",
    3 => "Marzo",
    4 => "Abril",
    5 => "Mayo",
    6 => "Junio",
    7 => "Julio",
    8 => "Agosto",
    9 => "Septiembre",
    10 => "Octubre",
    11 => "Noviembre",
    12 => "Diciembre"
  );

  // Obtener el nombre del mes actual
 $nombreMesActual = $nombresMeses[$mesActualNumero];
 ?>

          <td><a href="../panimport/reporte_facturas_vendedores.php?
      nombre=<?php echo $_SESSION['nombre']?>&
      id_vendedor=<?php echo $_SESSION['id_vendedor']?>&
      direccion=<?php echo $_SESSION['direccion']?>& 
      telefono_vendedor=<?php echo $_SESSION['telefono_vendedor']?>& 
      cedula_vendedor=<?php echo $_SESSION['cedula_vendedor']?>&
      id_vendedor=<?php echo $_SESSION['id_vendedor']?>&        
      celular_vendedor=<?php echo $_SESSION['celular_vendedor']?>" ><img src='../sevencorp/imagen/imgSevenCorp1.png' width='250px'  height='auto' alt="Paisaje"></a></td> 
   <p><div> <FONT FACE="impact" SIZE=2 COLOR="green" align="center"><h3>Reporte Visitas clientes Vendedor <?php echo " " ?><?php echo $_SESSION['nombre'] ?> 
   <?php echo " "; ?><?php echo $nombreMesActual ?>
   <?php echo " " ?><?php echo  $anioActual ?></h3> </div> </FONT>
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
$sql = "SELECT 
            v.nombre AS vendedor,
            YEAR(e.fecha_inicio) AS anio,
            MONTH(e.fecha_inicio) AS mes,
            COUNT(*) AS cantidad_visitas,
            SUM(e.monto) AS total_ventas
        FROM eventoscalendar e
        INNER JOIN tab_vendedores v ON e.id_vendedor = v.id_vendedor
        WHERE e.id_vendedor = :id_vendedor
        GROUP BY vendedor, anio, mes
        ORDER BY anio DESC, mes DESC";

$pdo_statement = $pdo_conn->prepare($sql);
$pdo_statement->execute([':id_vendedor' => $id_vendedor]); // Pasar el id_vendedor como parámetro
$resultados = $pdo_statement->fetchAll();

function obtenerNombreMes($mes) {
    $nombresMeses = array(
        1 => "Enero",
        2 => "Febrero",
        3 => "Marzo",
        4 => "Abril",
        5 => "Mayo",
        6 => "Junio",
        7 => "Julio",
        8 => "Agosto",
        9 => "Septiembre",
        10 => "Octubre",
        11 => "Noviembre",
        12 => "Diciembre"
    );
    return $nombresMeses[$mes];
}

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


<div class="container">
<table class="table table-hover table-bordered mb-0 TableFixeada">
  <thead>
  <tr class='img3'>
    <th class = "th_color" align="center" width='2%'>Fecha</th>  
    <th class = "th_color" align="center" width='2%'>Vendedor</th>       
      <th class = "th_color" align="center" width='2%'>Cantidad Visitas</th>     
      <th class = "th_color" align="center" width='2%'>Monto</th>  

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

// ... (código anterior)

if(!empty($resultados)) {
    foreach($resultados as $row) {
        $nombreMes = obtenerNombreMes($row['mes']); // Obtener el nombre del mes
        $fechaFormateada = $nombreMes . " " . $row['anio']; // Crear la fecha formateada
        ?>
        <tr class='table-row'>
            <td align="center"><?php echo $fechaFormateada; ?></td> <td align="center"><?php echo $row['vendedor']; ?></td>
            <td align="center"><?php echo $row['cantidad_visitas']; ?></td>
            <td align="center"><?php echo $row['total_ventas']; ?></td>
        </tr>
        <?php
    }
}

?>

 


    
      <?php
      

  

  

      ?>
    </td>

    </tr>

    <?php
    
    ?>
<tr class='table-row'>
    



    <?php 
  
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
