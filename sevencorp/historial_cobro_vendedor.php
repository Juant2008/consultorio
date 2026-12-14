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
$telefono=$_SESSION['telefono_vendedor'];
$vendedor=$_SESSION['vendedor'];
$celular=$_SESSION['celular_vendedor'];

      } // foreach($results as $result)

    } // if($query2 -> rowCount() > 0)
    
} // if(isset($_GET['id_vendedor']))  
   ?> 
   <!DOCTYPE html>
<html>
<head>

<meta charset="utf-8">
<title>SevenCorp - Historial Cobro Vendedor <?php echo  $_SESSION['nombre']  ?></title>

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
      font-size: 10px;
      color:  black;
      background-color:lightyellow;
      border-radius: 10px;
      border: 2px solid #0016b0;
    }

      .btn-3{
  width: 175px;
      padding: 1px;
      font-weight: 300;
      font-size: 8px;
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
      background-color:lightyellow;
      border-radius: 10px;
      border: 2px solid #0016b0;
    }

    .btn:hover{
      color: black;
      background-color:lightyellow ;
    }
     .img{
  margin:5px auto;
  border-radius:50px;
  border: 10px solid #999;
  padding:80px 5px 5px; 
   width:350px;
  height: 200px;
  overflow: hidden;



  
  }
    .img2{
  margin:10px auto;
  border-radius:50px;
  border: 10px solid #999;
  padding:10px;
  width:450px;
  height: 200px;
  overflow: hidden;


  
  }
      .img3{
  margin:10px auto;
  border-radius:50px;
  border: 10px solid #999;
  padding:80px 5px 5px;
  width:180px;
  height: 200px;
  overflow: hidden;


  
  }
        .img4{
  margin:10px auto;
  border-radius:50px;
  border: 10px solid #999;
  padding:80px 5px 5px;
  width:280px;
  height: 200px;
  overflow: hidden;


  
  }
          .img5{
  margin:10px auto;
  border-radius:50px;
  border: 10px solid #999;
  padding:8px;
  width:280px;
  height: 200px;
  overflow: hidden;


  
  }


    .btn-7{
            background-color:lightyellow;
      border-radius: 10px;
      border: 3px solid #0016b0;
  width: 70px;
  padding: 2px;
    height: 200px;
  margin-bottom: 1px;
  box-sizing: border-box;
  font-size: 1rem;
  text-align: center;
  text-decoration: none;

  color: #000;
    }
            .btn-11{
            background-color:lightyellow;
      border-radius: 10px;
      border: 3px solid #0016b0;
  width: 100px;
  padding: 2px;
    height: 200px;
  margin-bottom: 1px;
  box-sizing: border-box;
  font-size: 1rem;
  text-align: center;
  text-decoration: none;

  color: #000;
    }
                .btn-12{
            background-color:lightyellow;
      border-radius: 10px;
      border: 3px solid #0016b0;
  width: 90px;
  padding: 2px;
    height: 200px;
  margin-bottom: 1px;
  box-sizing: border-box;
  font-size: 1rem;
  text-align: center;
  text-decoration: none;

  color: #000;
    }
        .btn-8{
            background-color:lightyellow;
      border-radius: 10px;
      border: 3px solid #0016b0;
  width: 90px;
  padding: 2px;
    height: 200px;
  margin-bottom: 1px;
  box-sizing: border-box;
  font-size: 1rem;
  text-align: center;
  text-decoration: none;

  color: #000;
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
  font-size:0.8em;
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
  border: 0px solid #g2g0g0;
  border-radius: 0px;
  padding: 1px 1px;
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
  box-shadow: inset 400px 350px 0 0 #dddddd;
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


      .btn-4{

    padding: 10px;
    font-weight: 600;
    font-size: 20px;
    color:  black;
    background-color:lightyellow;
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
            .btn-13{
  
  width: 180px;
  padding: 1px;
  border: 1PX;
  margin-bottom: 1px;
  box-sizing: border-box;
  font-size: 1rem;
  text-align: center;
  text-decoration: none;
  background: lightyellow;
  color: #000;
  } 

          .btn-6{
  height: 20px  ;
  width: 120PX  ;
  padding: 0px;
  border: 1PX;
  margin-bottom: 0px;
  box-sizing: border-box;
  font-size: 1rem;
  text-align: center;
  text-decoration: none;
  border: 3px solid #0016b0;
  margin-bottom: 1px;
  margin-bottom: 1px;
  border: 3px solid #0016b0;
  background: lightyellow;
  color: #000;
  } 

          .btn-16{
  height: 200px  ;
  width: 150px  ;
  padding: 1px;
  border: 1PX;
  margin-bottom: 1px;
  box-sizing: border-box;
  font-size: 1rem;
  text-align: center;
  text-decoration: none;
  border: 3px solid #0016b0;
  margin-bottom: 1px;
  margin-bottom: 1px;
  border: 3px solid #0016b0;
  background: lightyellow;
  color: #000;
  } 

          .btn-13{
  height: 20px  ;
  width: 100px  ;
  padding: 1px;
  border: 1PX;
  margin-bottom: 1px;
  box-sizing: border-box;
  font-size: 1rem;
  text-align: center;
  text-decoration: none;
  border: 3px solid #0016b0;
  margin-bottom: 1px;
  margin-bottom: 1px;
  border: 3px solid #0016b0;
  background: lightyellow;
  color: #000;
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
    .caja{
  width:  165px;
  align-items: center;
  align:center  ;
  justify-content: center;
  align-items: center;
  background: darkorange;
}
      .btn-2{
    text-decoration: none;
    padding: 10px;
    font-weight: 600;
    font-size: 10px;
    color:  black;
    background-color:darkgray;
    border-radius: 10px;
    border: 2px solid #0016b0;
  }
  button{
  background:#1AAB8A;
  color:#fff;
  border:none;
  position:relative;
  height:25px;
  font-size:1em;
  padding:0 1em;
  cursor:pointer;
  transition:800ms ease all;
  outline:none;
}
button{
  background:#1AAB8A;
  color:#fff;
  border:none;
  position:relative;
  height:25px;
  font-size:1em;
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
  height:1px;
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


  .btn-2:hover{

    color:  black;
    background-color:darkgray; ;
  }
    #container {
            background-color:lightyellow;
      border-radius: 10px;
      border: 0px solid #0016b0;
  width: 120px;
  padding: 2px;
    height: 400px;
  margin-bottom: 1px;
  box-sizing: border-box;
  font-size: 1rem;
  text-align: center;
  text-decoration: none;

  color: #000;
}
  .btn:hover{
    color: black;
    background-color:lightyellow ;
  }
  .contenedor{
    border: 1px solid black;
    text-align: center;
    display: flex;
}

.columna{
    margin: 0 auto;
    border: 1px solid green;
    float: left;
    width: 50%;
    padding: 10px;
    height: 200px;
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
    font-size: 10px;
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
  height: 1200px;
  padding: 5px;
  border-style: solid;
  font-size: 5px;
  background-color: lightblue;
  overflow: hidden;
  width: 600px;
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
  font-size:8px;
  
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

    font-size:10px;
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
          
         <td><a href="../panimport/historial_cobro_vendedor.php" ><img src='../sevencorp/imagen/imgSevenCorp1.png' width='250px'  height='auto' alt="Paisaje"></a></td> 
    <div class="">

    
      <a class="navbar-brand" align="left"><span class="menu2"><a href="panel.php">Menu</a></span></a> 

    <a id="volver" href="buscar_facturas_pendientes.php">Volver</a>
    <a href="#" id="Imprimir" size : landscape onclick="printe()">Imprimir</a> 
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
  $sql = 'SELECT * FROM tab_facturas WHERE (nro_factura LIKE :keyword OR fecha_reg LIKE :keyword OR total LIKE :keyword OR descuento LIKE :keyword OR total_desc LIKE :keyword) AND (id_vendedor = '.$_SESSION['id_vendedor'].' AND pagada="SI" and anulado ="no") ORDER BY fecha_reg DESC, id_factura DESC';
  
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


  $sql3='update tab_facturas a set a.comision_cliente_nuevo = a.comision*0.02   where fecha_reg = (select min(fecha_reg) from tab_facturas b where a.id_vendedor = b.id_vendedor )';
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
  <b>Cliente:</b>      <?php echo $_SESSION['nombre']; ?>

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
    
    <th class='table-header' width='3%' align="center"><FONT FACE="impact" SIZE=3 COLOR="black" align="center"    >Nota</th>
    <th class='table-header' width='20%' align="center"><FONT FACE="impact" SIZE=3 COLOR="black" align="center"    >Cliente</th>    
    <th class='table-header' width='3%' align="center"><FONT FACE="impact" SIZE=3 COLOR="black" align="center"    >Fecha</th>
    <th class='table-header' width='3%' align="center"><FONT FACE="impact" SIZE=3 COLOR="black" align="center"    >Dias</th>   
    <th class='table-header' width='3%'  align="center"><FONT FACE="impact" SIZE=3 COLOR="black" align="center"    >Total.</th>
        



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
    ?>
        <tr class='table-row'>
        <td><?php echo $row['nro_factura']; ?></td>
        <td><?php echo $row['nombres']; ?></td>   
        <td><?php echo $fecha_reg; ?></td>
<?php if( $contador->format($differenceFormat) > '15' ){?>  

    <td><font size="3px" face="impact" color="black" align = "center"><div style="text-align: center;  color: red;"><?php echo $row['dias_pago']; ?></td>    
    <?php }else{ ?>
        <td><font size="3px" face="impact" color="black" align = "center"><div style="text-align: center;  color: black;"><?php echo $contador->format($differenceFormat); ?></td>    
  <?php } ?>     

        <td><div class="monto"><?php echo number_format($row['total_desc'],2,',','.'); ?></div></td>
  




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
    


    <td><div class="monto"><?php echo ""; ?></div></td>
    <td><div class="monto"><?php echo ""; ?></div></td>
    <td><FONT FACE="impact" SIZE=3 COLOR="black" align="center"    ><?php echo "Total"; ?></td>   
    <td align="center"><FONT FACE="impact" SIZE=3 COLOR="black" align="center"    ><?php echo "Cobrado"; ?></td>
    <td><FONT FACE="impact" SIZE=3 COLOR="darkgreen" align="center"    ><div class="monto"><?php echo number_format($total_por_cobrar,2); ?></div></td>


    <?php if($nombre!=='OFICINA'){;  
      ?>    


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
