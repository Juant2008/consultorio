<?php 
session_start();
define("NRO_REGISTROS",500);
require_once('coneccion/conexion.php');
$suma=0;
// Si se cerro la sesión por otro lado
$definido=isset($_SESSION['usuario']);
// No está definido la variable
if ($definido==false){

    header("Location:error1.php");
    exit();
         
}
   $sql6="UPDATE tab_clientes  set cedula=trim(cedula); ";
$query = $pdo_conn->query($sql6); 

   $fechaActual = date('Y-m-d');
if(isset($_GET['id_vendedor'])){

  $id_vendedor=$_GET['id_vendedor'];
  $_SESSION['id_vendedor']=$_GET['id_vendedor'];

  $sql2='SELECT *,zona FROM tab_clientes WHERE (id_vendedor = "'.$id_vendedor.'") AND activo="SI" ';
    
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
      $_SESSION['visitado']          = $result -> visitado;      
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
$id_vendedor=$_SESSION['id_vendedor'];
   ?> 
   <!DOCTYPE html>
<html>
<head>

<meta charset="utf-8">
<title>SevenCorp - Clientes <?php echo $_SESSION['nombre'] ?>  ?></title>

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
button{
  background:#1AAB8A;
  color:#fff;
  border:none;
  position:relative;
  height:25px;
  font-size:1.6em;
  padding:0 1em;
  cursor:pointer;
  transition:800ms ease all;
  outline:none;
}
.btn-custom {
  background-color: #cf2020;
  border-color: #c21313;
  color:#0d0d0d;
}
.btn-custom:hover,
.btn-custom:focus,
.btn-custom:active,
.btn-custom.active {
  background-color: #bf1010;
  border-color: #a70000;
  color:#0d0d0d;
}
.btn-custom.disabled:hover,
.btn-custom.disabled:focus,
.btn-custom.disabled:active,
.btn-custom.disabled.active,
.btn-custom[disabled]:hover,
.btn-custom[disabled]:focus,
.btn-custom[disabled]:active,
.btn-custom[disabled].active,
fieldset[disabled] .btn-custom:hover,
fieldset[disabled] .btn-custom:focus,
fieldset[disabled] .btn-custom:active,
fieldset[disabled] .btn-custom.active {
  background-color: #cf2020;
  border-color: #c21313;
  color:#0d0d0d;
}
button{
  background:#1AAB8A;
  color:#fff;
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
  .button_slide {
  color: blue;
  background-color:darkorange;
  border: 1px solid #g2g0g0;
  border-radius: 0px;
  padding: 1px 1px;
  display: inline-block;
  font-family: "helvetica", monospace;
  font-size: 11px;
  letter-spacing: 1px;
  cursor: pointer;
  box-shadow: inset 0 0 0 0 #gggggg;
  -webkit-transition: ease-out 0.4s;
  -moz-transition: ease-out 0.4s;
  transition: ease-out 0.4s;
}
          .btn-6{

  
  width: 80px;
  padding: 1px;
  border: none;
  margin-bottom: 1px;
  box-sizing: border-box;
  font-size: 0.5rem;
  text-align: center;
  text-decoration: none;
  background: lightyellow;
  color: #000;
  } 
          .btn-7{

  
  width: 100%;
  padding: 1px;
  border: none;
  margin-bottom: 1px;
  box-sizing: border-box;
  font-size: 1rem;
  text-align: center;
  text-decoration: none;
  background: lightblue;
  color: #000;
  } 
.slide_down:hover {
  box-shadow: inset 0 100px 0 0 #bbbbbb;
}

.slide_right:hover {
  box-shadow: inset 200px 0 0 0 #aaaaaa;
}

.slide_left:hover {
  box-shadow: inset 0 0 0 50px #cccccc;
}

.slide_diagonal:hover {
  box-shadow: inset 300px 50px 0 0 #dddddd;
}

#outer {
  width: 300px;
  margin: 10px auto 0 auto;
  text-align: center;
}
  .btn{
  text-align: center;
    padding: 1px;
    font-weight: 600;
    font-size: 2px;
    color:  black;
    background-color:lightyellow;
    border-radius: 10px;
    border: 5px solid #0016b0;
  }

    .btn-3{
        height: 320px;
width: 220PX;
  justify-content: center;
    padding: 10px;
    font-weight: 600;
    font-size: 20px;
    color:  black;
    background-color:LIGHTorange;
    border-radius: 10px;
    border: 1px solid #0016b0;
  }
      .btn-4{
          height: 320px;
width: 200PX;
  justify-content: center;
    padding: 10px;
    font-weight: 600;
    font-size: 20px;
    color:  black;
    background-color:LIGHTorange;
    border-radius: 10px;
    border: 1px solid #0016b0;
  }
        .btn-5{

    padding: 1px;
    font-weight: 600;
    font-size: 20px;
    color:  black;
    background-color:lightseagreen;
    border-radius: 10px;
    border: 1px solid #0016b0;
  }
  .btn:hover{
    color: black;
    background-color:lightgreen ;
  }
  .btn-1{
    text-decoration: none;
    padding: 1px;
    font-weight: 600;
    font-size: 20px;
    color:  black;
    background-color:darkgray;
    border-radius: 5px;
    border: 1px solid #0016b0;
  }
  .btn-1:hover{
    color:  black;
    background-color:#1883ba;
  }
  .add{
    background-image: url('../sevencorp/imagen/imgSevenCorp1.png');
    background-color:darkorange;
    border-radius: 5px;
    border: 5px solid #a6abad;
    background-color:darkgray;

}
    .caja{

  flex-flow: column wrap;
  justify-content: center;
  align-items: center;
  background: white;
}
    .img{
  margin:1px auto;
  border-radius:50px;
  border: 10px solid #999;
  padding:1px 5px 5px;  width:100px;
  height: 150px;
  overflow: hidden;



  
  }
      .btn-2{
    text-decoration: none;
    padding: 10px;
    font-weight: 600;
    font-size: 20px;
    color:  black;
    background-color:darkgray;
    border-radius: 10px;
    border: 1px solid #0016b0;
  }
  .btn-2:hover{

    color:  black;
    background-color:darkgray; ;
  }
    #container {
      display: inline-block;
  width: 100px;
  height: 500px;
  padding: 5px;
  border-style: solid;
  font-size: 11px;
  background-color: lightblue;
  overflow: hidden;
  width: 400px;
}
</style>

<style type="text/css">

    .btn-6{

    justify-content: center;
  width: 150px;
  padding: 1px;
  border: 4px;
  margin-bottom: 2px;
  box-sizing: border-box;
  font-size: 1.4rem;
  text-align: center;
  text-decoration: none;
    background-color:lightyellow;
  color: #000;
  } 
    .btn-8{
        height: 320px;
width: 160px;
    padding: 1px;
    font-weight: 600;
    font-size: 20px;
    color:  black;
    background-color:LIGHTorange;
    border-radius: 10px;
    border: 1px solid #0016b0;
  }

  .productodato{

    font-size:19px; 
    text-align:center;
    
  }
    .caja{
  display: flex;
  flex-flow: column wrap;
  justify-content: center;
  align-items: center;
  background: white;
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
  
  @media screen and (max-width:200px ) {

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
  <title>Menú Desplegable de Ventas</title>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
</head>
<body>
<td>  <div class="button_slide slide_right"><a href="buscar_clientes.php">               <font color ="black" size="1px"><button>Ventas           </font></a></button></td></div>  
<td><div class="button_slide slide_right"><a href="pedido_accion.php">                 <font color ="black" size="1px"><button>Pedidos          </font></button></a></td></div>         
<td><div class="button_slide slide_right"><a href="buscar_clientes_vendedores.php">    <font color ="black" size="1px"><button>Clientes         </font></button></a></td></div>   
<td><div class="button_slide slide_right"><a href="buscar_zonas.php">                  <font color ="black" size="1px"><button>Zonas de Clientes</font></button></a></td></div>   
<dh><div class="button_slide slide_right"><a href="facturas.php">                      <font color ="black" size="1px"><button>Facturas         </font></button></a></td></div>   
<td><div class="button_slide slide_right"><a href="productos.php">                     <font color ="black" size="1px"><button>Productos        </font></button></a></td></div>   
<td><div class="button_slide slide_right"><a href="devoluciones.php">                  <font color ="black" size="1px"><button>Devoluciones     </font></button></a></td></div>
<td><div class="button_slide slide_right"><a href="elegir_precio_lista.php">           <font color ="black" size="1px"><button>Listas           </font></button></a></td></div>  
<td><div class="button_slide slide_right"><a href="elegir_precio_lista_por_marca.php"> <font color ="black" size="1px"><button>Listas Marcas    </font></button></a></td></div>  


<td><div class="button_slide slide_right"><a href="almacen.php">                       <font color ="black" size="1px"><button>Almacen          </font></button></a></td></div> 
<td><div class="button_slide slide_right"><a href="despacho.php">                      <font color ="black" size="1px"><button>Despacho         </font></button></a></td></div> 
<td><div class="button_slide slide_right"><a href="buscar_vendedores.php">             <font color ="black" size="1px"><button>Vendedores       </font></button></a></td></div>
<td><div class="button_slide slide_right"><a href="pedidos_almacen.php">               <font color ="black" size="1px"><button>Pedido Almacen   </font></button></a></td></div>    
<td><div class="button_slide slide_right"><a href="retirar_pagos.php">                 <font color ="black" size="1px"><button>Retirar Pagos    </font></button></a></td></div>         

<div>  
<td><div class="button_slide slide_right"><a href="buscar_proveedores_old.php"><font color ="black" size="1px"><button>Compras</font></button></a></td></div>     
<td><div class="button_slide slide_right"><a href="https://www.one4cars.com/sevencorp" ><font color ="black" size="1px"><button>Ventas Web       </font></button></a></td></div> 
<td><div class="button_slide slide_right"><a href="https://www.one4cars.com/sevencorpweb"target="_blank"><font color ="black" size="1px"><button>Gerencia      </font></button></a></td></div>  
<td><div class="button_slide slide_right"><a href="https://www.one4cars.com/mayoristas"target="_blank">  <font color ="black" size="1px"><button>Detales       </font></button></a></td></div> 
<td><div class="button_slide slide_right"><a href="https://calendar.google.com/calendar/u/3/r"target="_blank">         <font color ="black" size="1px"><button>Calendario</font></button></a></td> </div>     
<td><div class="button_slide slide_right"><a href="https://api.whatsapp.com/send?phone=<?php echo "584127021516";?> " target="_blank"><font  color ="black" size="1px"><button>WHATSAPP</font></button></a></td></div> 
<td><div class="button_slide slide_right"><a href="https://www.notion.so/CRM-034c2cdf9b11407a9aa44c1fe005ea25" target="_blank"><font face="helvetica" size="1px" color ="black" size="1px"><button>CRM CLIENTES</font></button></a></td></div> 

<td><div class="button_slide slide_right"><a href="../ruta51/panel.php?usuario=<?php echo "RUTA51"; ?> " target="_blank" ><font  color ="black" size="1px"><button>Ruta 51 Nuevo</font></button></a></td></div> 
<td><div class="button_slide slide_right"><a href="catalogos.php" target="_blank" ><font  color ="black" size="1px"><button>Catalogo</font></button></a></td></div> 

<td><div class="button_slide slide_right"><a href="busqueda_modelos.php" target="_blank" ><font  color ="black" size="1px"><button>Buscar</font></button></a></td></div> 
<td><div class="button_slide slide_right"><a href="modelo_crear.php" target="_blank" ><font  color ="black" size="1px"><button>Crear Modelo</font></button></a></td></div> 
<td><div class="button_slide slide_right"><a href="buscar_modelos.php" target="_blank" ><font  color ="black" size="1px"><button>Editar Modelo</font></button></a></td></div> 
<td><div class="button_slide slide_right"><a href="estadistica_modelos.php" target="_blank" ><font  color ="black" size="1px"><button>Estadistica Modelos</font></button></a></td></div> 
<td><div class="button_slide slide_right"><a href="historia_dolar.php" target="_blank" ><font  color ="black" size="1px"><button>Historia Dolar</font></button></a></td></div> 

<td><div class="button_slide slide_right"><a href="logout.php"><font color ="black" size="1px"><button>Salir</font></button></a></td></div>         
</tr>
 <br> <td><div class="button_slide slide_right"><a class="button"  href="../consultapanimport/registrodineropanimport.php" target="_blank"><img width='100px' src="../panimport/imagen/panimport.png" alt=""></font></a></td></div>        
        <td><a class="add"  href="../consultaweblocal2/registrodineroruta51.php" target="_blank"><img width='80px' src="../panimport/imagen/ruta51.png" target="_blank" alt=""></a></td> 
        <td><a  class="add"  href="../consultaweblocal2/registrodinero.php" target="_blank"><img width='145px'  height='auto' src="../sevencorp/imagen/imgSevenCorp1.png" target="_blank" alt=""></font></a></td></div> 

  <table class="table table-bordered table-hover">  
  <thead>




      <img src='imagen/imgvenezon1.png' alt='logo SevenCorp' width='200px' height='auto'>
   <p><div> <FONT FACE="verdana" SIZE=2 COLOR="green" align="center"><h3>Reporte Clientes Fieles</h3> </div> </FONT>
<center>
    <a id="menu" href="panel.php">Menu</a>

    <a id="volver" href="buscar_clientes.php">Volver</a>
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
try {
    // Consulta SQL para obtener los clientes fieles con información adicional
    $sql = "SELECT
    c.nombres,
    c.direccion,
    c.apellidos AS apellidos,
    c.cedula AS cedula,
    c.celular AS celular,
    c.id_cliente AS id_cliente,
    c.redsocial AS redsocial,
    c.zona AS zona,
    c.id_vendedor AS id_vendedor,
    c.telefono AS telefono,
    c.tipo AS tipo,
    c.direcciongooglemap AS direcciongooglemap,
    f.vendedor AS vendedor,
    f.fecha_reg AS fecha_reg,
    c.usuario AS usuario,
    c.activo AS activo,
    f.dias_pago AS dias_pago,
    MAX(f.dias_pago) AS dias_pago_cliente_atrasado,
    AVG(f.dias_pago) AS dias_pago_cliente,
    AVG(f.total_desc) AS promedio_compras,
    c.clave AS clave,
    c.visitado AS visitado,
    c.zona
FROM
    tab_clientes c
JOIN
    tab_facturas f ON c.id_cliente = f.id_cliente
WHERE
    YEAR(f.fecha_reg) = YEAR(CURDATE()) AND MONTH(f.fecha_reg) IN (MONTH(CURDATE()) - 1, MONTH(CURDATE()))
GROUP BY
    c.id_cliente
HAVING
    SUM(CASE WHEN MONTH(f.fecha_reg) = MONTH(CURDATE()) THEN 1 ELSE 0 END) > 0 AND
    SUM(CASE WHEN MONTH(f.fecha_reg) = MONTH(CURDATE()) - 1 THEN 1 ELSE 0 END) > 0 AND
    c.id_vendedor <> 20 
    and  c.tipo <> 'MAYOR'    and  c.tipo <> 'GRAN MAYOR'    and  c.tipo <> 'GRAN MAYOR CON DESCUENTO'    
    order by c.zona";

    // Ejecutar la consulta
    $stmt = $pdo_conn->query($sql);

    // Verificar si se encontraron clientes
    if ($stmt->rowCount() > 0) {
        // Iniciar la tabla HTML
        echo "<table border='1'>";
        echo "
        <tr>
        <th>Nombre</th>
        <th>Dirección</th>
        <th>Foto</th>
        <th>Zona</th>

        </tr>";

    ?>



  


              <?php 

        // Recorrer los resultados y mostrar cada cliente en una fila de la tabla
        while ($row2= $stmt->fetch(PDO::FETCH_ASSOC)) {
            $nombre = $row2["nombres"];
            $direccion = $row2["direccion"];
            $zona = $row2["zona"];
  $valores_fecha_reg = explode('-', $row2['fecha_reg']);
  $fecha_reg=$valores_fecha_reg[2]."-".$valores_fecha_reg[1]."-".$valores_fecha_reg[0];
  $nombre=$row2['vendedor'];
  $datetime1 = date_create($fecha_reg);
  $datetime2 = date_create($fechaActual);
  $contador = date_diff($datetime1, $datetime2);
    $differenceFormat = '%a';
$dias_pago= $contador->format($differenceFormat); 



            ?>
            <center>
  <td  class="img">
        <div class="btn-3"><B> <font size="2px" face="verdana" color="black" align = "center"><?php echo $row2['nombres']; ?></B><br><?php echo"Sr(a)"; ?><?php echo" "; ?><?php echo $row2['apellidos']; ?><font size="1px" face="verdana" color="black" align = "center"><br><?php echo $row2['cedula']; ?><br><?php echo $row2['direccion']; ?><br> 
              <B> <font size="2px" face="verdana" color="black" align = "center">Telefono: <?php echo $row2['celular']; ?>  
  <a id="volver" href="<?php echo $row2['direcciongooglemap'];?>"  target="_blank" ><font size="1px" face="verdana" color="black" align = "center"><button class="btn-6"><?php echo "Ver Direccion";    ?> </a></button>
<br><font size="1px" face="verdana" color="blue" align = "center"><?php echo "Cliente Visitado"; ?><?php echo " "; ?><font size="2px" face="verdana" color="red" align = "center"> <?php echo $row2['visitado']; ?>





        <td align="left"> <div class="btn-4">
     
<br><font size="1px" face="verdana" color="blue" align = "center"><?php echo "ACCESO WEB"; ?><br><font size="1px" face="verdana" color="red" align = "center"> <?php echo $row2['usuario']; ?><br><?php echo $row2['clave']; ?>


        </button>


   <!-- <br><?php echo " Puntaje de Credito"; echo " "; echo $puntaje_compras+$puntaje_pago; ?>
    <br><?php echo " Puntaje Compras"; echo " "; echo $puntaje_compras; ?>
    <br><?php echo " Puntaje Pagos"; echo " "; echo $puntaje_pago; ?>
    <br><?php echo " Promedio dias Pago"; echo " "; echo number_format($row2['dias_pago_cliente'],0);?>-->
 <?php    $imagen=$row2['cedula'].'.jpg'     ;
 $foto="<img height=160px "."src='imagen/".$imagen."'>" ;?>

<font size="2px" face="verdana" color="lighskyblue" align = "center"><br>Mayor Retraso: <?php echo number_format($row2['dias_pago_cliente_atrasado'],0); ?><?php echo " " ?>Dias
</a></button><font size="2px" face="verdana" color="lighskyblue" align = "center"><br>Promedio Pago: <?php        echo number_format($row2['dias_pago_cliente'],0); ?><?php        echo " " ?>Dias 
</a></button><font size="2px" face="verdana" color="lighskyblue" align = "center"><br>Promedio Compras: <?php        echo number_format($row2['promedio_compras'],0); ?><?php echo " " ?><?php echo "$" ?>

<br></a></button><font size="2px" face="verdana" color="black" align = "center">Activo:<b> <font size="3px" face="verdana" color="black" align = "center"> <?php  echo $row2['activo'];  ?>

     <br>  <font size="2px" face="verdana" color="black" align = "center"><?php echo $dias_pago; ?><?php echo " " ?><font size="1px" face="verdana" color="BLACK" align = "center"><?php echo ""; ?><?php echo "Dias sin Comprar: "; ?>  <br> <?php echo "Tipo: "; ?> <font size="1px" face="verdana" color="black" align = "center"><?php echo $row2['tipo']; ?><br> <font size="2px" face="verdana" color="black" align = "center">

</td>

  <td>
    <div class="caja">
      <?php if (isset($foto)) {?>
<br></a></button><font size="2px" face="verdana" color="black" align = "center"><b> <font size="3px" face="verdana" color="black" align = "center"> <?php  echo $foto;  ?>
    <?php  }else{ ?>
    <br></a></button><font size="2px" face="verdana" color="black" align = "center"><b> <font size="3px" face="verdana" color="black" align = "center"> <?php  echo " ";  ?>
    <?php  } ?>
</div>
  </td>
  <td>
<br></a></button><font size="1px" face="verdana" color="black" align = "center"><b> <font size="1px" face="verdana" color="black" align = "center"> <?php  echo $row2['zona'];  ?>

  </td>



<td>
  <div class="btn-8">
<a href="clientes_editar_todos.php?
id_cliente=<?php echo $row2['id_cliente'] ?>& 
nombres=<?php    echo $row2['nombres'] ?>& 
cedula=<?php echo $row2['cedula'] ?>& 
zona=<?php echo $row2['zona'] ?>& 
direccion=<?php echo $row2 ['direccion'] ?>& 
redsocial=<?php echo $row2 ['redsocial'] ?>& 
telefono=<?php echo $row2['telefono'] ?>&
&zona=<?php    echo $row2['zona'] ?>&
tipo=<?php    echo $row2['tipo'] ?>
activo=<?php    echo $row2['activo'] ?>
vendedor=<?php echo $row2['vendedor'] ?>&
nombre=<?php echo $row2['vendedor'] ?>&
celular=<?php echo $row2 ['celular'] ?>    "> <font  face="verdana" color="lighblue" align = "center"><button class="btn-6">Edita Cliente</a></button><br>

     <font size="2px" face="verdana" color="black" align = "center"><div style="text-align: center; background-color: lightyellow; color: red;">
<a href="historial_pago_cliente.php?
id_cliente=<?php echo $row2['id_cliente'] ?>& 
nombres=<?php    echo $row2['nombres'] ?>& 
cedula=<?php echo $row2['cedula'] ?>& 
zona=<?php echo $row2['zona'] ?>& 
direccion=<?php echo $row2 ['direccion'] ?>& 
telefono=<?php echo $row2['telefono'] ?>& 
nombre=<?php echo $row2['vendedor'] ?>&
celular=<?php echo $row2 ['celular'] ?>    "> <font size="2px" face="verdana" color="black" align = "center"><button class="btn-6">Historia</a><br>

 <font size="2px" face="verdana" color="black" align = "center"><div style="text-align: center; background-color:lightblue ; color: red;">
<a href="buscar_facturas_pendientes.php?id_cliente=<?php echo $row2['id_cliente'] ?>&nombres=<?php echo $row2['nombres'] ?>&cedula=<?php echo $row2['cedula'] ?>&zona=<?php echo $row2['zona'] ?>&id_vendedor=<?php echo $row2 ['id_vendedor'] ?>&vendedor=<?php echo $row2 ['vendedor'] ?>&direccion=<?php echo $row2 ['direccion'] ?>&telefono=<?php echo $row2 ['telefono'] ?>&nombre=<?php echo $row2['vendedor'] ?>&celular=<?php echo $row2['celular'] ?>    "> <font size="3px" face="verdana" color="black" align = "center"><button class="btn-6">Factura Pendientes</a><br>
<td>
    <div class="btn-8">
<font size="1px" face="verdana" color="black" align = "center"><div style="text-align: center; background-color:lightyellow ; color: red;">
<a href="elegir_precio.php?
id_cliente=<?php echo $row2['id_cliente'] ?>& 
tipo=<?php echo $row2['tipo'] ?>&   
nombres=<?php    echo $row2['nombres'] ?>& 
telefono=<?php echo $row2['telefono'] ?>& 
cedula=<?php echo $row2['cedula'] ?>& 
zona=<?php echo $row2['zona'] ?>&
id_vendedor=<?php echo $row2['id_vendedor'] ?>&
vendedor=<?php echo $row2['vendedor'] ?>& 
direccion=<?php echo $row2['direccion'] ?>& 
nombre=<?php echo $row2['vendedor'] ?>&
celular=<?php echo $row2['celular'] ?>            "> <font size="3px" face="verdana" color="red" align = "center"><button class="btn-6">Facturar Nuevo</a><br>

 <font size="2px" face="verdana" color="black" align = "center"><div style="text-align: center; background-color:lightyellow ; color: red;">
<a href="elegir_producto.php?
id_cliente=<?php echo $row2['id_cliente'] ?>& 
nombres=<?php    echo $row2['nombres'] ?>& 
telefono=<?php echo $row2['telefono'] ?>& 
cedula=<?php echo $row2['cedula'] ?>& 
zona=<?php echo $row2['zona'] ?>&
id_vendedor=<?php echo $row2['id_vendedor'] ?>&
vendedor=<?php echo $row2['vendedor'] ?>& 
direccion=<?php echo $row2['direccion'] ?>& 
nombre=<?php echo $row2['vendedor'] ?>&
celular=<?php echo $row2['celular'] ?>            "> <font size="3px" face="verdana" color="red" align = "center"><button class="btn-6">Facturar Oferta Dia</a><br>
  <div style="text-align: center; background-color: lightyellow; color: red;">
<a href="reporte_facturas_clientes.php?
id_cliente=<?php echo $row2['id_cliente'] ?>& 
nombres=<?php    echo $row2['nombres'] ?>& 
cedula=<?php echo $row2['cedula'] ?>& 
zona=<?php echo $row2['zona'] ?>&
id_vendedor=<?php echo $row2 ['id_vendedor'] ?>&
vendedor=<?php echo $row2['vendedor'] ?>& 
direccion=<?php echo $row2 ['direccion'] ?>& 
telefono=<?php echo $row2['telefono'] ?>& 
nombre=<?php echo $row2['vendedor'] ?>&
celular=<?php echo $row2 ['celular'] ?>    "> <font size="3px" face="verdana" color="black" align = "center"><button class="btn-6">Estado Cuenta</a><br> 



  <td align = "center" >
    <div class="btn-8">    <a href="https://api.whatsapp.com/send?phone=<?php echo $row2['celular'];?>&text=SALUDOS,%20<?php echo $row2 ['apellidos'];?>
%20Recibe
%20un
%20cordial
%20saludo
%20de
%20la
%20gerencia
%20de
%20ventas
%20de
%20ONE4CARS
%20estamos
%20muy
%20contentos
%20de
%20poder
%20formar
%20parte
%20de
%20sus
%20proveedores,
%20queremos
%20conocer
%20como
%20ha
%20sido
%20el
%20feedback
%20con
%20sus
%20apreciados
%20clientes
%20y
%20nuestros
%20productos,
%20le
%20agradecemos
%20de
%20antemano
%20la
%20gentileza
%20de
%20sus
%20comentarios,
%20estamos
%20muy
%20contentos
%20de
%20contar
%20con
%20usted
%20como
%20aliado
%20comercial." target="_blank"><button class="btn-6">Contacto Satisfaccion  </a></button><br> 

 <a href="https://api.whatsapp.com/send?phone=<?php echo $row2 ['celular'];?>&text=SALUDOS amigo%20 <?php echo $row2['apellidos'];?>
%20Estimado, <?php echo $row2['apellidos'];?>
%20Recibe
%20un
%20cordial
%20saludo
%20de
%20la
%20gerencia
%20de
%20ventas
%20de
%20ONE4CARS
%20estamos
%20muy
%20contentos
%20de
%20poder
%20formar
%20parte
%20de
%20sus
%20proveedores,
%20Nuestro
%20Representante
%20en
%20la
%20zona
%20lo
%20aprecia
%20mucho
%20como
%20cliente,
%20Nuestro
%20vendedor
%20es
%20<?php echo $row2['vendedor'];?>
%20
%20
%20
%20
%20
%20y
%20en
%20reiteradas
%20oportunidades
%20nos
%20ha
%20recomendado
%20que
%20nuestro
%20producto
%20deberia
%20estar
%20siempre
%20en
%20su
%20apreciado
%20negocio,
%20queremos
%20expresarle
%20que
%20somos
%20la
%20fuente
%20principal
%20en
%20el
%20pais
%20como
%20distribuidores
%20exclusivos
%20de
%20la
%20marca
%20ONE4CARS,
%20que
%20distribuye
%20Filtros
%20de
%20Aceite,
%20Filtros
%20de
%20Gasolina,
%20Rodamientos
%20de
%20Rueda,
%20Bujias,
%20correas
%20Micro
%20V, 
%20Tapas
%20de
%20Radiador,
%20Poleas,
%20entre
%20otros
%20productos,
%20queremos
%20invitarlo
%20a
%20accesar
%20a
%20nuestro
%20portal web
%20https://one4cars.com/
%20,
%20e
%20ingresar
%20al
%20Area
%20Comercios
%20con su
%20%20%20LOGIN : <?php echo $row2['usuario'];?>
%20%20%20%20PASSWORD :
%20<?php echo $row2['clave'];?>
%20Alli
%20Podras
%20hacer
%20tus
%20pedidos,
%20encontraras los listados de Precio,
%20tus Facturas Pendientes,
%20Historial de Facturas y estadisticas muy utiles,
%20Te
%20invito a revisar y actualizar tu inventario con nuestros productos,
%20que en cuanto a Garantia, Precio y Calidad, 
%20Tenemos la mejor Oferta,
%20Cualquier
%20comentario acerca de la plataforma sera bien recibido,
%20estamos
%20muy
%20contentos
%20de
%20contar
%20con
%20usted
%20como
%20aliado
%20comercial.
%20un abrazo y Exitos" target="_blank"><button class="btn-6">Contacto WEB</a></button><br>     


     <a align = "center" href="https://api.whatsapp.com/send?phone=<?php echo $row2['celular'];?>&text=SALUDOS amigo%20 <?php echo $row2 ['apellidos'];?>
%20ya
%20ingresó
%20en
%20www.one4cars.com
%20en
%20el
%20área
%20de
%20comercios
%20con
%20su
%20%20%20LOGIN : <?php echo $row2['usuario'];?>
%20y
%20su
%20%20%20%20PASSWORD :
%20<?php echo $row2['clave'];?>
%20?
%20Alli
%20puedes
%20hacer
%20tus
%20pedidos
%20y
%20consultar
%20informacion
%20del
%20interés
%20de
%20tu
%20tienda,
%20te
%20invito a revisar y actualizar tu inventario con nuestros productos,
%20O
%20SI
%20prefieres
%20indicanos
%20si te mandamos un excelente Vendedor
%20para que te visite Regularmente
%20de acuerdo a tu Agenda,
%20Recuerda
%20que en cuanto a Garantia, Precio y Calidad, 
%20Tenemos la mejor Oferta,
%20Cualquier
%20comentario acerca de la plataforma será bien recibido,
%20estamos
%20muy
%20contentos
%20de
%20contar
%20con
%20usted
%20como
%20aliado
%20comercial.
%20un abrazo y Exitos" target="_blank"><button class="btn-6">Recordatorio WEB</a></button><br> 



   <button class="btn-6">    <a href="cliente_visitado_vendedor.php?id_cliente=<?php echo $row2['id_cliente'] ?>&usuario=<?php echo $row2['usuario'] ?>&id_vendedor=<?php echo $row2 ['id_vendedor'] ?>&id_cliente=<?php echo $row2 ['id_cliente'] ?>&
nombres=<?php echo $row2['nombres'] ?>& 
vendedor=<?php echo $row2['vendedor'] ?>& 
nombre=<?php echo $row2['vendedor'] ?> ">Visitado Vendedor</a>

   <button class="btn-6">    <a href="cliente_visitado_por_otro_vendedor.php?id_cliente=<?php echo $row2['id_cliente'] ?>&usuario=<?php echo $row2['usuario'] ?>&id_vendedor=<?php echo $row2 ['id_vendedor'] ?>&id_cliente=<?php echo $row2 ['id_cliente'] ?>&
nombres=<?php echo $row2['nombres'] ?>& 
vendedor=<?php echo $row2['vendedor'] ?>& 
nombre=<?php echo $row2['vendedor'] ?> ">Visita Otro Vendedor</a>


  <br>
   <button class="btn-6">    <a href="cliente_visitado_oficina.php?id_cliente=<?php echo $row2['id_cliente'] ?>&usuario=<?php echo $row2['usuario'] ?>&id_vendedor=<?php echo $row2 ['id_vendedor'] ?>&id_cliente=<?php echo $row2 ['id_cliente'] ?>&
nombres=<?php echo $row2['nombres'] ?>& 
vendedor=<?php echo $row2['vendedor'] ?>& 
nombre=<?php echo $row2['vendedor'] ?> ">Visitado por Oficina</a>






</tr> <?php        }

        // Cerrar la tabla HTML
        echo "</table>";

    } else {
        echo "No se encontraron clientes que cumplan con la condición de fidelidad.";
    }

} catch (PDOException $e) {
    // Manejar errores de conexión o consulta
    echo "Error: " . $e->getMessage();
} finally {
    // Cerrar la conexión (opcional)
    $pdo_conn = null;
}

?>
<form name='frmSearch' action='' method='post'>
<div style='text-align:right;margin:20px 0px;'>

<!--<input type='text' name='search[keyword]' value="<?php echo $search_keyword; ?>" id='keyword' maxlength='25'>-->

    </td>

    </tr>
    <?php
    ?>

<?php 
    $id=0;

  if(!empty($resultados)) {
    foreach($resultados as $row2) {

$id=$id+1;
       if(!empty($_POST['search']['keyword'])) {
    $search_keyword = $_POST['search']['keyword'];
  }
 


 $sql = 'SELECT *, 
    SUM(IF(a.tipo = "BOMBA"            , precio_total, 0)) AS Bomba,
    SUM(IF(a.tipo = "BUJIA"            , precio_total, 0)) AS Bujia, 
    SUM(IF(a.tipo = "CORREA"           , precio_total, 0)) AS Correa,    
    SUM(IF(a.tipo = "FILTRO"           , precio_total, 0)) AS Filtro,
    SUM(IF(a.tipo = "FILTROGAS"        , precio_total, 0)) AS Filtro_gas,    
    SUM(IF(a.tipo = "POLEA"            , precio_total, 0)) AS Polea, 
    SUM(IF(a.tipo = "ROLINERA"         , precio_total, 0)) AS Rolinera,   
    SUM(IF(a.tipo = "SILICON"          , precio_total, 0)) AS Silicon,      
    SUM(IF(a.tipo = "TAPARADIADOR"     , precio_total, 0)) AS Tapa_radiador,    
    SUM(IF(a.tipo = "BOMBAAGUA"        , precio_total, 0)) AS Bomba_agua,  

    SUM(IF(a.tipo = "CRUCETA"          , precio_total, 0)) AS Cruceta,    
    SUM(IF(a.tipo = "ESTOPERA"         , precio_total, 0)) AS Estopera, 
    SUM(IF(a.tipo = "FILTROAIRE"       , precio_total, 0)) AS Filtroaire,    
    SUM(IF(a.tipo = "LAPIZ"            , precio_total, 0)) AS Lapiz,   
    SUM(IF(a.tipo = "MUNON"            , precio_total, 0)) AS Munon,    
    SUM(IF(a.tipo = "PUENTECARDAN"     , precio_total, 0)) AS Puente_cardan, 
    SUM(IF(a.tipo = "PUNTATRIPOIDE"    , precio_total, 0)) AS Punta_tripoide,   
    SUM(IF(a.tipo = "TERMINAL"         , precio_total, 0)) AS Terminal,  

avg(dias_pago)                                            as dias_pago_cliente,
avg(total_desc)                                            as promedio_compras,
   


count(c.nro_factura) as cant_facturas,
a.id_vendedor,
  MAX(c.fecha_reg) as fecha_reg,
d.redsocial                                           as redsocial,
a.margen                                              as margen,
c.id_vendedor                                         as vendedor,
    SUM(a.precio_total)                               AS total, 
    d.cedula                                          as cedula,
    d.id_cliente                                      as id_cliente,
    sum(a.cantidad)                                   AS ventas_productos,
    c.nombre                                          as nombre, 
    avg(c.dias_pago)                                  as dias_pago_cliente,
    max(c.dias_pago)                                  as dias_pago_cliente_atrasado,    
    a.id_producto, a.cantidad, b.producto, b.id_producto, 
    a.tipo                                            as tipo, 
    b.producto                                        AS producto,
    b.cantidad_existencia                             AS existencia,
    b.tipo                                            as tipo2
    FROM  tab_facturas_reng AS a inner join tab_productos b on a.id_producto = b.id_producto 
                                 inner join tab_clientes as d on a.id_cliente=d.id_cliente
                                 inner join tab_facturas AS c on a.id_factura = c.id_factura where  c.id_cliente = "'.$row2['id_cliente'].'"  AND d.activo="SI" ';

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

  
  $query = $sql.$limit;
  $pdo_statement = $pdo_conn->prepare($query);

  $pdo_statement->execute();
  $resultados = $pdo_statement->fetchAll();

   // foreach($results as $result)

     // if($query2 -> rowCount() > 0)
           $datetime = new DateTime();
   $fechaActual = date('Y-m-d');
$total_suma=0;
  if(!empty($resultados)) {
    foreach($resultados as $row2) {
      $valores_fecha_reg = explode('-', $row2['fecha_reg']);
      $fecha_reg=$row2['fecha_reg'];
      $datetime1 = date_create($fecha_reg);
      $datetime2 = date_create($fechaActual);
      $contador = date_diff($datetime1, $datetime2);
      $differenceFormat = '%a';
           $dias_pago= $contador->format($differenceFormat); 

?>
<?php 
$puntaje_compras=0;
$puntaje_pago=0;


     $imagen=$row2['cedula'].'.jpg'     ;
 $foto="<img height=150px "."src='imagen/".$imagen."'>" ;
 ?>
<?php 
if ($row2['dias_pago_cliente']>59 and $row2['dias_pago_cliente'] <> 0 ) {
$puntaje_pago=-200;
}elseif ($row2['dias_pago_cliente']>=50 and $row2['dias_pago_cliente'] <> 0 ){
$puntaje_pago=-100;
}elseif ($row2['dias_pago_cliente']>=45 and $row2['dias_pago_cliente'] <> 0 ){
$puntaje_pago=1;
}elseif ($row2['dias_pago_cliente']>=39 and $row2['dias_pago_cliente'] <> 0 ){
$puntaje_pago=100;
}elseif ($row2['dias_pago_cliente']>=31 and $row2['dias_pago_cliente'] <> 0 ){
$puntaje_pago=200;
}elseif (($row2['dias_pago_cliente']<=30 and $row2['dias_pago_cliente'] <> 0)  or ($row2['dias_pago_cliente']<>0 and $row2['dias_pago_cliente'] <=0)){  
$puntaje_pago=250;  
}else{
$puntaje_pago=0;
 } 

if ($row2['promedio_compras']<=100 and $puntaje_pago <> 0) {
$puntaje_compras=50;
}elseif ($row2['promedio_compras']<=120 and $puntaje_pago > 0){
$puntaje_compras=100;
}elseif ($row2['promedio_compras']<=150 and $puntaje_pago > 0){
$puntaje_compras=100;
}elseif ($row2['promedio_compras']<=200 and $puntaje_pago > 0){  
$puntaje_compras=200;  
}elseif ($row2['promedio_compras']<=250 and $puntaje_pago > 0){
$puntaje_compras=250;
}elseif ($row2['promedio_compras']>=251 and $puntaje_pago > 0){
$puntaje_compras=300;

}
//echo $row2['dias_pago_cliente'];
//echo $puntaje_compras;
//echo $puntaje_pago;

     $imagen=$row2['cedula'].'.jpg'     ;
 $foto="<img height=150px "."src='imagen/".$imagen."'>" ;
?>
<center>

    <td  class="img">
        <div class="btn-3"><B> <font size="2px" face="verdana" color="black" align = "center"><?php echo $row2['nombres']; ?></B><br><?php echo"Sr(a)"; ?><?php echo" "; ?><?php echo $row2['apellidos']; ?><font size="1px" face="verdana" color="black" align = "center"><br><?php echo $row2['cedula']; ?><br><?php echo $row2['direccion']; ?><br> 
              <B> <font size="2px" face="verdana" color="black" align = "center">Telefono: <?php echo $row2['celular']; ?>  
  <a id="volver" href="<?php echo $row2['direcciongooglemap'];?>"  target="_blank" ><font size="1px" face="verdana" color="black" align = "center"><button class="btn-6"><?php echo "Ver Direccion";    ?> </a></button>
<br><font size="1px" face="verdana" color="blue" align = "center"><?php echo "Cliente Visitado"; ?><?php echo " "; ?><font size="2px" face="verdana" color="red" align = "center"> <?php echo $row2['visitado']; ?>





        <td align="left"> <div class="btn-4">
<?php     
      if ($puntaje_pago+$puntaje_compras>=600 and $puntaje_pago  <> 0 and $puntaje_compras <> 0) {?>
</a></button><font size="1px" face="verdana" color="black" align = "center">Credito:<b> <font size="1px" face="verdana" color="black" align = "center"> <?php        echo "Excepcional"; ?>
<?php }elseif ($puntaje_pago+$puntaje_compras<=200 and $puntaje_pago  <> 0  and $puntaje_compras  <> 0  ) {?>
</a></button><font size="1px" face="verdana" color="black" align = "center">Credito:<b> <font size="1px" face="verdana" color="black" align = "center"> <?php        echo "Desfavorable"; ?>
<?php }elseif ($puntaje_pago+$puntaje_compras<=300 and $puntaje_pago <> 0   and $puntaje_compras  <> 0) {?>
</a></button><font size="1px" face="verdana" color="black" align = "center">Credito:<b> <font size="1px" face="verdana" color="black" align = "center"> <?php        echo "Regular"; ?>
<?php }elseif ($puntaje_pago+$puntaje_compras<=449 and $puntaje_pago <> 0   and $puntaje_compras  <> 0) {?>
</a></button><font size="1px" face="verdana" color="black" align = "center">Credito:<b> <font size="1px" face="verdana" color="black" align = "center"> <?php        echo "Regular"; ?>
<?php }elseif ($puntaje_pago+$puntaje_compras<=500 and $puntaje_pago <> 0  and $puntaje_compras <> 0) {?>
</a></button><font size="1px" face="verdana" color="black" align = "center">Credito:<b> <font size="1px" face="verdana" color="black" align = "center"> <?php        echo "Bueno"; ?>
<?php }elseif ($puntaje_pago+$puntaje_compras<=600 and $puntaje_pago  <> 0  and $puntaje_compras  <> 0) {?>
</a></button><font size="1px" face="verdana" color="black" align = "center">Credito:<b> <font size="1px" face="verdana" color="black" align = "center"> <?php        echo "Muy Bueno"; ?>
<?php }elseif ($puntaje_pago+$puntaje_compras < 0 ) {?>
</a></button><font size="1px" face="verdana" color="black" align = "center">Credito:<b> <font size="1px" face="verdana" color="black" align = "center"> <?php        echo "Muy Desfavorable"; ?>
<?php }else{?>
</a></button><font size="1px" face="verdana" color="black" align = "center">Credito:<b> <font size="1px" face="verdana" color="black" align = "center"> <?php        echo "Sin Pagos"; ?>
<?php } ?>
<br><font size="1px" face="verdana" color="blue" align = "center"><?php echo "ACCESO WEB"; ?><br><font size="1px" face="verdana" color="red" align = "center"> <?php echo $row2['usuario']; ?><br><?php echo $row2['clave']; ?>


        </button>


   <!-- <br><?php echo " Puntaje de Credito"; echo " "; echo $puntaje_compras+$puntaje_pago; ?>
    <br><?php echo " Puntaje Compras"; echo " "; echo $puntaje_compras; ?>
    <br><?php echo " Puntaje Pagos"; echo " "; echo $puntaje_pago; ?>
    <br><?php echo " Promedio dias Pago"; echo " "; echo number_format($row2['dias_pago_cliente'],0);?>-->


<font size="2px" face="verdana" color="lighskyblue" align = "center"><br>Mayor Retraso: <?php echo number_format($row2['dias_pago_cliente_atrasado'],0); ?><?php echo " " ?>Dias
</a></button><font size="2px" face="verdana" color="lighskyblue" align = "center"><br>Promedio Pago: <?php        echo number_format($row2['dias_pago_cliente'],0); ?><?php        echo " " ?>Dias 
</a></button><font size="2px" face="verdana" color="lighskyblue" align = "center"><br>Promedio Compras: <?php        echo number_format($row2['promedio_compras'],0); ?><?php echo " " ?><?php echo "$" ?>

<br></a></button><font size="2px" face="verdana" color="black" align = "center">Activo:<b> <font size="3px" face="verdana" color="black" align = "center"> <?php  echo $row2['activo'];  ?>

     <br>  <font size="2px" face="verdana" color="black" align = "center"><?php echo $dias_pago; ?><?php echo " " ?><font size="1px" face="verdana" color="BLACK" align = "center"><?php echo ""; ?><?php echo "Dias sin Comprar: "; ?>  <br> <?php echo "Tipo: "; ?> <font size="1px" face="verdana" color="black" align = "center"><?php echo $row2['tipo']; ?><br> <font size="2px" face="verdana" color="black" align = "center">

</td>

  <td>
    <div class="caja">
      <?php if (isset($foto)) {?>
<br></a></button><font size="2px" face="verdana" color="black" align = "center"><b> <font size="3px" face="verdana" color="black" align = "center"> <?php  echo $foto;  ?>
    <?php  }else{ ?>
    <br></a></button><font size="2px" face="verdana" color="black" align = "center"><b> <font size="3px" face="verdana" color="black" align = "center"> <?php  echo " ";  ?>
    <?php  } ?>
</div>
  </td>
  <td>
<br></a></button><font size="1px" face="verdana" color="black" align = "center"><b> <font size="1px" face="verdana" color="black" align = "center"> <?php  echo $row2['zona'];  ?>

  </td>



<td>
  <div class="btn-8">
<a href="clientes_editar_todos.php?
id_cliente=<?php echo $row2['id_cliente'] ?>& 
nombres=<?php    echo $row2['nombres'] ?>& 
cedula=<?php echo $row2['cedula'] ?>& 
zona=<?php echo $row2['zona'] ?>& 
direccion=<?php echo $row2 ['direccion'] ?>& 
redsocial=<?php echo $row2 ['redsocial'] ?>& 
telefono=<?php echo $row2['telefono'] ?>&
&zona=<?php    echo $row2['zona'] ?>&
tipo=<?php    echo $row2['tipo'] ?>
activo=<?php    echo $row2['activo'] ?>
vendedor=<?php echo $row2['vendedor'] ?>&
nombre=<?php echo $row2['vendedor'] ?>&
celular=<?php echo $row2 ['celular'] ?>    "> <font  face="verdana" color="lighblue" align = "center"><button class="btn-6">Edita Cliente</a></button><br>

     <font size="2px" face="verdana" color="black" align = "center"><div style="text-align: center; background-color: lightyellow; color: red;">
<a href="historial_pago_cliente.php?
id_cliente=<?php echo $row2['id_cliente'] ?>& 
nombres=<?php    echo $row2['nombres'] ?>& 
cedula=<?php echo $row2['cedula'] ?>& 
zona=<?php echo $row2['zona'] ?>& 
direccion=<?php echo $row2 ['direccion'] ?>& 
telefono=<?php echo $row2['telefono'] ?>& 
nombre=<?php echo $row2['vendedor'] ?>&
celular=<?php echo $row2 ['celular'] ?>    "> <font size="2px" face="verdana" color="black" align = "center"><button class="btn-6">Historia</a><br>

 <font size="2px" face="verdana" color="black" align = "center"><div style="text-align: center; background-color:lightblue ; color: red;">
<a href="buscar_facturas_pendientes.php?id_cliente=<?php echo $row2['id_cliente'] ?>&nombres=<?php echo $row2['nombres'] ?>&cedula=<?php echo $row2['cedula'] ?>&zona=<?php echo $row2 ['zona'] ?>&id_vendedor=<?php echo $row2 ['id_vendedor'] ?>&vendedor=<?php echo $row2 ['vendedor'] ?>&direccion=<?php echo $row2 ['direccion'] ?>&telefono=<?php echo $row2 ['telefono'] ?>&nombre=<?php echo $row2['vendedor'] ?>&celular=<?php echo $row2['celular'] ?>    "> <font size="3px" face="verdana" color="black" align = "center"><button class="btn-6">Factura Pendientes</a><br>
<td>
    <div class="btn-8">
<font size="1px" face="verdana" color="black" align = "center"><div style="text-align: center; background-color:lightyellow ; color: red;">
<a href="elegir_precio.php?
id_cliente=<?php echo $row2['id_cliente'] ?>& 
tipo=<?php echo $row2['tipo'] ?>&   
nombres=<?php    echo $row2['nombres'] ?>& 
telefono=<?php echo $row2['telefono'] ?>& 
cedula=<?php echo $row2['cedula'] ?>& 
zona=<?php echo $row2['zona'] ?>&
id_vendedor=<?php echo $row2['id_vendedor'] ?>&
vendedor=<?php echo $row2['vendedor'] ?>& 
direccion=<?php echo $row2['direccion'] ?>& 
nombre=<?php echo $row2['vendedor'] ?>&
celular=<?php echo $row2['celular'] ?>            "> <font size="3px" face="verdana" color="red" align = "center"><button class="btn-6">Facturar Nuevo</a><br>

 <font size="2px" face="verdana" color="black" align = "center"><div style="text-align: center; background-color:lightyellow ; color: red;">
<a href="elegir_producto.php?
id_cliente=<?php echo $row2['id_cliente'] ?>& 
nombres=<?php    echo $row2['nombres'] ?>& 
telefono=<?php echo $row2['telefono'] ?>& 
cedula=<?php echo $row2['cedula'] ?>& 
zona=<?php echo $row2['zona'] ?>&
id_vendedor=<?php echo $row2['id_vendedor'] ?>&
vendedor=<?php echo $row2['vendedor'] ?>& 
direccion=<?php echo $row2['direccion'] ?>& 
nombre=<?php echo $row2['vendedor'] ?>&
celular=<?php echo $row2['celular'] ?>            "> <font size="3px" face="verdana" color="red" align = "center"><button class="btn-6">Facturar Oferta Dia</a><br>
  <div style="text-align: center; background-color: lightyellow; color: red;">
<a href="reporte_facturas_clientes.php?
id_cliente=<?php echo $row2['id_cliente'] ?>& 
nombres=<?php    echo $row2['nombres'] ?>& 
cedula=<?php echo $row2['cedula'] ?>& 
zona=<?php echo $row2['zona'] ?>&
id_vendedor=<?php echo $row2 ['id_vendedor'] ?>&
vendedor=<?php echo $row2['vendedor'] ?>& 
direccion=<?php echo $row2 ['direccion'] ?>& 
telefono=<?php echo $row2['telefono'] ?>& 
nombre=<?php echo $row2['vendedor'] ?>&
celular=<?php echo $row2 ['celular'] ?>    "> <font size="3px" face="verdana" color="black" align = "center"><button class="btn-6">Estado Cuenta</a><br> 



  <td align = "center" >
    <div class="btn-8">    <a href="https://api.whatsapp.com/send?phone=<?php echo $row2['celular'];?>&text=SALUDOS,%20<?php echo $row2 ['apellidos'];?>
%20Recibe
%20un
%20cordial
%20saludo
%20de
%20la
%20gerencia
%20de
%20ventas
%20de
%20ONE4CARS
%20estamos
%20muy
%20contentos
%20de
%20poder
%20formar
%20parte
%20de
%20sus
%20proveedores,
%20queremos
%20conocer
%20como
%20ha
%20sido
%20el
%20feedback
%20con
%20sus
%20apreciados
%20clientes
%20y
%20nuestros
%20productos,
%20le
%20agradecemos
%20de
%20antemano
%20la
%20gentileza
%20de
%20sus
%20comentarios,
%20estamos
%20muy
%20contentos
%20de
%20contar
%20con
%20usted
%20como
%20aliado
%20comercial." target="_blank"><button class="btn-6">Contacto Satisfaccion  </a></button><br> 

 <a href="https://api.whatsapp.com/send?phone=<?php echo $row2 ['celular'];?>&text=SALUDOS amigo%20 <?php echo $row2['apellidos'];?>
%20Estimado, <?php echo $row2['apellidos'];?>
%20Recibe
%20un
%20cordial
%20saludo
%20de
%20la
%20gerencia
%20de
%20ventas
%20de
%20ONE4CARS
%20estamos
%20muy
%20contentos
%20de
%20poder
%20formar
%20parte
%20de
%20sus
%20proveedores,
%20Nuestro
%20Representante
%20en
%20la
%20zona
%20lo
%20aprecia
%20mucho
%20como
%20cliente,
%20Nuestro
%20vendedor
%20es
%20<?php echo $row2['vendedor'];?>
%20
%20
%20
%20
%20
%20y
%20en
%20reiteradas
%20oportunidades
%20nos
%20ha
%20recomendado
%20que
%20nuestro
%20producto
%20deberia
%20estar
%20siempre
%20en
%20su
%20apreciado
%20negocio,
%20queremos
%20expresarle
%20que
%20somos
%20la
%20fuente
%20principal
%20en
%20el
%20pais
%20como
%20distribuidores
%20exclusivos
%20de
%20la
%20marca
%20ONE4CARS,
%20que
%20distribuye
%20Filtros
%20de
%20Aceite,
%20Filtros
%20de
%20Gasolina,
%20Rodamientos
%20de
%20Rueda,
%20Bujias,
%20correas
%20Micro
%20V, 
%20Tapas
%20de
%20Radiador,
%20Poleas,
%20entre
%20otros
%20productos,
%20queremos
%20invitarlo
%20a
%20accesar
%20a
%20nuestro
%20portal web
%20https://one4cars.com/
%20,
%20e
%20ingresar
%20al
%20Area
%20Comercios
%20con su
%20%20%20LOGIN : <?php echo $row2['usuario'];?>
%20%20%20%20PASSWORD :
%20<?php echo $row2['clave'];?>
%20Alli
%20Podras
%20hacer
%20tus
%20pedidos,
%20encontraras los listados de Precio,
%20tus Facturas Pendientes,
%20Historial de Facturas y estadisticas muy utiles,
%20Te
%20invito a revisar y actualizar tu inventario con nuestros productos,
%20que en cuanto a Garantia, Precio y Calidad, 
%20Tenemos la mejor Oferta,
%20Cualquier
%20comentario acerca de la plataforma sera bien recibido,
%20estamos
%20muy
%20contentos
%20de
%20contar
%20con
%20usted
%20como
%20aliado
%20comercial.
%20un abrazo y Exitos" target="_blank"><button class="btn-6">Contacto WEB</a></button><br>     


     <a align = "center" href="https://api.whatsapp.com/send?phone=<?php echo $row2['celular'];?>&text=SALUDOS amigo%20 <?php echo $row2 ['apellidos'];?>
%20ya
%20ingresó
%20en
%20www.one4cars.com
%20en
%20el
%20área
%20de
%20comercios
%20con
%20su
%20%20%20LOGIN : <?php echo $row2['usuario'];?>
%20y
%20su
%20%20%20%20PASSWORD :
%20<?php echo $row2['clave'];?>
%20?
%20Alli
%20puedes
%20hacer
%20tus
%20pedidos
%20y
%20consultar
%20informacion
%20del
%20interés
%20de
%20tu
%20tienda,
%20te
%20invito a revisar y actualizar tu inventario con nuestros productos,
%20O
%20SI
%20prefieres
%20indicanos
%20si te mandamos un excelente Vendedor
%20para que te visite Regularmente
%20de acuerdo a tu Agenda,
%20Recuerda
%20que en cuanto a Garantia, Precio y Calidad, 
%20Tenemos la mejor Oferta,
%20Cualquier
%20comentario acerca de la plataforma será bien recibido,
%20estamos
%20muy
%20contentos
%20de
%20contar
%20con
%20usted
%20como
%20aliado
%20comercial.
%20un abrazo y Exitos" target="_blank"><button class="btn-6">Recordatorio WEB</a></button><br> 



   <button class="btn-6">    <a href="cliente_visitado_vendedor.php?id_cliente=<?php echo $row2['id_cliente'] ?>&usuario=<?php echo $row2['usuario'] ?>&id_vendedor=<?php echo $row2 ['id_vendedor'] ?>&id_cliente=<?php echo $row2 ['id_cliente'] ?>&
nombres=<?php echo $row2['nombres'] ?>& 
vendedor=<?php echo $row2['vendedor'] ?>& 
nombre=<?php echo $row2['vendedor'] ?> ">Visitado Vendedor</a>

   <button class="btn-6">    <a href="cliente_visitado_por_otro_vendedor.php?id_cliente=<?php echo $row2['id_cliente'] ?>&usuario=<?php echo $row2['usuario'] ?>&id_vendedor=<?php echo $row2 ['id_vendedor'] ?>&id_cliente=<?php echo $row2 ['id_cliente'] ?>&
nombres=<?php echo $row2['nombres'] ?>& 
vendedor=<?php echo $row2['vendedor'] ?>& 
nombre=<?php echo $row2['vendedor'] ?> ">Visita Otro Vendedor</a>


  <br>
   <button class="btn-6">    <a href="cliente_visitado_oficina.php?id_cliente=<?php echo $row2['id_cliente'] ?>&usuario=<?php echo $row2['usuario'] ?>&id_vendedor=<?php echo $row2 ['id_vendedor'] ?>&id_cliente=<?php echo $row2 ['id_cliente'] ?>&
nombres=<?php echo $row2['nombres'] ?>& 
vendedor=<?php echo $row2['vendedor'] ?>& 
nombre=<?php echo $row2['vendedor'] ?> ">Visitado por Oficina</a>







<?php }}  }} ?>










  




        <?php 

 ?>
 


    
      <?php
      
       
  ?>



    <?php
    
    ?>

    








 </div>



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

<form name='frmSearch' action='' method='post'>
<div style='text-align:right;margin:20px 0px;'>

<!--<input type='text' name='search[keyword]' value="<?php echo $search_keyword; ?>" id='keyword' maxlength='25'>-->







 
  </thead>

  <tbody id='table-body'>







 

              



  



      <?php
      ?>
      
      <?php
      ?>

      <?php
      
        


      ?>



    <?php

    ?>

  
</body>
</html>
<?php 
require_once('../panimport/coneccion/conexion.php');



 
  $search_keyword = '';
  if(!empty($_POST['search']['keyword'])) {
    $search_keyword = $_POST['search']['keyword'];
  }
 $sql = 'SELECT * FROM tab_facturas  WHERE (nro_factura LIKE :keyword OR fecha_reg LIKE :keyword OR total LIKE :keyword OR descuento LIKE :keyword OR total_desc LIKE :keyword)   AND entregada = "NO"  and anulado= "no"  AND vendedor <> "MANUEL FERRAZ" ORDER BY ZONA DESC ';
   $sql6="UPDATE tab_facturas AS C  INNER JOIN tab_clientes as v on c.id_cliente=v.id_cliente set c.direcciongoogle=v.direcciongooglemap ";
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




  </thead>


  <tbody id='table-body'>
  <?php
  $datetime = new DateTime();
  $fechaActual = date('Y-m-d');

  $total_comision=0;
  $total_por_cobrar_panimport=0;
  $total_comision_linea=0;    
  if(!empty($resultados)) {
    foreach($resultados as $row) {

      /*
      $valores[0], año
      $valores[1], mes
      $valores[2], dia
      */

  $valores_fecha_reg = explode('-', $row2['fecha_reg']);
  $fecha_reg=$valores_fecha_reg[2]."-".$valores_fecha_reg[1]."-".$valores_fecha_reg[0];
  $nombre=$row2['vendedor'];
  $total_comision_linea=$row ['comision_cliente_nuevo']+$row ['comision_por_despacho']+$row  ['comision'];
  $total_por_cobrar_panimport=$total_por_cobrar_panimport+$row ['total_desc'];
  $total_comision=$total_comision+$total_comision_linea;
  $datetime1 = date_create($fecha_reg);
  $datetime2 = date_create($fechaActual);
  $contador = date_diff($datetime1, $datetime2);
    $differenceFormat = '%a';
    ?>



  


              <?php $dias_pago= $contador->format($differenceFormat); ?>


        <?php 

 ?>
 


    
      <?php
      
        if($row  ['anulado']=='no'){

          $id_factura_anular=$row  ['id_factura'];
          $nro_factura=$row  ['nro_factura'];
  

  ?>
          <div style="text-align: center; background-color: lightcoral; color: red;"><?php 

      
        }else{

          echo "";
}


      ?>

    <?php
    }
    ?>
<form name='frmSearch' action='' method='post'>
<div style='text-align:right;margin:20px 0px;'>

<!--<input type='text' name='search[keyword]' value="<?php echo $search_keyword; ?>" id='keyword' maxlength='25'>-->





    




  

    





    <?php if($nombre!=='OFICINA'){; ?>    


          <?php }} ?>

  
  


<script>

function Validar3(id_cliente, nombre)
{

$.confirm({
title: 'Mensaje',
content: '¿Confirma en editar <br/> el cliente '+nombre+'?',
animation: 'scale',
closeAnimation: 'zoom',
buttons: {
    confirm: {
        text: 'Si',
        btnClass: 'btn-orange',

           action: function(){

           window.location.href="clientes_editar_vendedor.php?id_cliente="+id_cliente;           
             
           } // action: function(){

    }, // confirm: {

    cancelar: function(){
              
    } // cancelar: function()
    
  } // buttons
  
}); // $.confirm

}
function Validar5(id_vendedor, nombre)
{

$.confirm({
title: 'Mensaje',
content: '¿Confirma en editar La Comision de <br/> el Vendedor '+nombre+'?',
animation: 'scale',
closeAnimation: 'zoom',
buttons: {
    confirm: {
        text: 'Si',
        btnClass: 'btn-orange',

           action: function(){

           window.location.href="vendedores_comision_editar.php?id_vendedor="+id_vendedor;           
             
           } // action: function(){

    }, // confirm: {

    cancelar: function(){
              
    } // cancelar: function()
    
  } // buttons
  
}); // $.confirm

}

// Eliminar cliente
function Validar4(id_vendedor, nombre)
{

$.confirm({
title: 'Mensaje',
content: '¿Confirma en eliminar <br/> el cliente '+nombre+'?',
animation: 'scale',
closeAnimation: 'zoom',
buttons: {
    confirm: {
        text: 'Si',
        btnClass: 'btn-orange',

           action: function(){

           window.location.href="vendedores_eliminar_validar.php?nombre="+nombre;           
             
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
