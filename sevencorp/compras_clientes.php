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

<link rel="stylesheet" href="demo/libs/bundleb.css">
<script src="demo/libs/bundleb.js"></script>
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
   width:220px;
  height: 200px;
  overflow: hidden;



  
  }
    .img2{
  margin:10px auto;
  border-radius:50px;
  border: 10px solid #999;
  padding:10px;
  width:250px;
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
  background-color:lightyellow;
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
  box-shadow: inset 220px 220px 0 0 #dddddd;
}

#outer {
  width: 254px;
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
    background-color:lightyellow;
    border-radius: 3px;
    border: 12px solid #a6abad;
    background-color:darkgray;

}
    .caja{
  width:  125px;
  align-items: center;
  align:center  ;
  justify-content: center;
  align-items: center;
  background: lightyellow;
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
    background-color:lightyellow;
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

  @media screen and (max-width:00px ) {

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
<td><div class="button_slide slide_right"><a href="buscar_proveedores_olb.php"><font color ="black" size="1px"><button>Compras</font></button></a></td></div>     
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

<div class="table-responsive tableFixHead">
<table class="table table-hover table-bordered table-responsive TableFixeada">
  <thead>
  <tr class='th_color'>
        
    <th class = "th_color" align="center" width='3%'>Nombres</th>
    <tD  align="center" class='table-header' width='1%'>Direccion</tD>   
    <tD  align="center" class='table-header' width='0.01%'>Foto</tD>  
    <tD align="center"  class='table-header' width='1%'>Zona</tD> 
    <tD  align="center" class='table-header' width='0.1%'>Datos</tD>      
    <tD  align="center" class='table-header' width='0.8%'>Accion</tD>      
       <tD  align="center" class='table-header' width='0.8%'>Contacto</tD>
  </tr>




      <img src='imagen/imgvenezon1.png' alt='logo SevenCorp' width='200px' height='auto'>
   <p><div> <FONT FACE="verdana" SIZE=2 COLOR="green" align="center"><h3>Reporte Clientes Por Fecha</h3> </div> </FONT>
<center>
    <a id="menu" href="panel.php">Menu</a>

    <a id="volver" href="buscar_vendedores.php">Volver</a>
    <a href="#" id="Imprimir" onclick="printe()">Imprimir</a> 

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
 $sql = 'SELECT *, MAX(a.fecha_reg) AS ultima_fecha_compra, 
                   avg(a.dias_pago) as dias_pago_cliente,
                  avg(a.total_desc) as promedio_compras,
                  a.fecha_reg as fecha_reg,

count(a.nro_factura) as cant_facturas,
a.id_vendedor,
b.redsocial                                           as redsocial,
b.direccion                                           as direccion,
b.apellidos                                           as apellidos,
b.visitado                                            as visitado,
a.id_vendedor                                         as id_vendedor,

    b.id_cliente                                      as id_cliente,
    b.vendedor                                        as nombre, 
    avg(a.dias_pago)                                  as dias_pago_cliente,
    max(a.dias_pago)                                  as dias_pago_cliente_atrasado,    
    b.tipo                                            as tipo2                  
   
FROM tab_facturas as a inner join tab_clientes as b on a.id_cliente=b.id_cliente
GROUP BY a.id_cliente
ORDER BY a.zona,ultima_fecha_compra ASC';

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
    foreach($resultados as $row) {
      $valores_fecha_reg = explode('-', $row['fecha_reg']);
      $fecha_reg=$row['fecha_reg'];
      $datetime1 = date_create($fecha_reg);
      $datetime2 = date_create($fechaActual);
      $contador = date_diff($datetime1, $datetime2);
      $differenceFormat = '%a';
           $dias_pago= $contador->format($differenceFormat); 

?>
<?php 
$puntaje_compras=0;
$puntaje_pago=0;


     $imagen=$row['cedula'].'.jpg'     ;
 $foto="<img height=150px "."src='imagen/".$imagen."'>" ;
 ?>
<?php 
if ($row['dias_pago_cliente']>59 and $row['dias_pago_cliente'] <> 0 ) {
$puntaje_pago=-200;
}elseif ($row['dias_pago_cliente']>=50 and $row['dias_pago_cliente'] <> 0 ){
$puntaje_pago=-100;
}elseif ($row['dias_pago_cliente']>=45 and $row['dias_pago_cliente'] <> 0 ){
$puntaje_pago=1;
}elseif ($row['dias_pago_cliente']>=39 and $row['dias_pago_cliente'] <> 0 ){
$puntaje_pago=100;
}elseif ($row['dias_pago_cliente']>=31 and $row['dias_pago_cliente'] <> 0 ){
$puntaje_pago=200;
}elseif (($row['dias_pago_cliente']<=30 and $row['dias_pago_cliente'] <> 0)  or ($row['dias_pago_cliente']<>0 and $row['dias_pago_cliente'] <=0)){  
$puntaje_pago=250;  
}else{
$puntaje_pago=0;
 } 

if ($row['promedio_compras']<=100 and $puntaje_pago <> 0) {
$puntaje_compras=50;
}elseif ($row['promedio_compras']<=120 and $puntaje_pago > 0){
$puntaje_compras=100;
}elseif ($row['promedio_compras']<=150 and $puntaje_pago > 0){
$puntaje_compras=100;
}elseif ($row['promedio_compras']<=200 and $puntaje_pago > 0){  
$puntaje_compras=200;  
}elseif ($row['promedio_compras']<=250 and $puntaje_pago > 0){
$puntaje_compras=250;
}elseif ($row['promedio_compras']>=251 and $puntaje_pago > 0){
$puntaje_compras=300;

}
//echo $row['dias_pago_cliente'];
//echo $puntaje_compras;
//echo $puntaje_pago;?>
<div class="container">

 <?php    $imagen=$row['cedula'].'.jpg'     ;
 $foto="<img height=160px "."src='imagen/".$imagen."'>" ;


?>
</div class ="btn-16">
 <tr class='img'>
<center>
    <td  class="btn-6"> <B> <font size="2px" face="verdana" color="black" align = "center"><?php echo $row['nombres']; ?></B><br><?php echo"Sr(a)"; ?><?php echo" "; ?><?php echo $row['apellidos']; ?><font size="1px" face="verdana" color="black" align = "center"><br><?php echo $row['cedula']; ?><br><?php echo $row['direccion']; ?><br> 
              <B> <font size="2px" face="verdana" color="black" align = "center">Telefono: <?php echo $row['celular']; ?>  
  <a id="volver" href="<?php echo $row['direcciongooglemap'];?>"  target="_blank" ><font size="1px" face="verdana" color="black" align = "center"><button class="btn-6"><?php echo "Ver Direccion";    ?> </a></button>
<br><font size="1px" face="verdana" color="blue" align = "center"><?php echo "Cliente Visitado"; ?><?php echo " "; ?><font size="2px" face="verdana" color="red" align = "center"> <?php echo $row['visitado']; ?>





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
<br><font size="1px" face="verdana" color="blue" align = "center"><?php echo "ACCESO WEB"; ?><br><font size="1px" face="verdana" color="red" align = "center"> <?php echo $row['usuario']; ?><br><?php echo $row['clave']; ?>


        </button>


   <!-- <br><?php echo " Puntaje de Credito"; echo " "; echo $puntaje_compras+$puntaje_pago; ?>
    <br><?php echo " Puntaje Compras"; echo " "; echo $puntaje_compras; ?>
    <br><?php echo " Puntaje Pagos"; echo " "; echo $puntaje_pago; ?>
    <br><?php echo " Promedio dias Pago"; echo " "; echo number_format($row['dias_pago_cliente'],0);?>-->


<font size="2px" face="verdana" color="lighskyblue" align = "center"><br>Mayor Retraso: <?php echo number_format($row['dias_pago_cliente_atrasado'],0); ?><?php echo " " ?>Dias
</a></button><font size="2px" face="verdana" color="lighskyblue" align = "center"><br>Promedio Pago: <?php        echo number_format($row['dias_pago_cliente'],0); ?><?php        echo " " ?>Dias 
</a></button><font size="2px" face="verdana" color="lighskyblue" align = "center"><br>Promedio Compras: <?php        echo number_format($row['promedio_compras'],0); ?><?php echo " " ?><?php echo "$" ?>

<br></a></button><font size="2px" face="verdana" color="black" align = "center">Activo:<b> <font size="3px" face="verdana" color="black" align = "center"> <?php  echo $row['activo'];  ?>

     <br>  <font size="2px" face="verdana" color="black" align = "center"><?php echo $dias_pago; ?><?php echo " " ?><font size="1px" face="verdana" color="BLACK" align = "center"><?php echo ""; ?><?php echo "Dias sin Comprar: "; ?>  <br> <?php echo "Tipo: "; ?> <font size="1px" face="verdana" color="black" align = "center"><?php echo $row['tipo']; ?><br> <font size="2px" face="verdana" color="black" align = "center">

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
<br></a></button><font size="1px" face="verdana" color="black" align = "center"><b> <font size="1px" face="verdana" color="black" align = "center"> <?php  echo $row['zona'];  ?>

  </td>



<td>
  <div class="btn-6">
<a href="clientes_editar_todos.php?
id_cliente=<?php echo $row ['id_cliente'] ?>& 
nombres=<?php    echo $row ['nombres'] ?>& 
cedula=<?php echo $row ['cedula'] ?>& 
zona=<?php echo $row ['zona'] ?>& 
direccion=<?php echo $row  ['direccion'] ?>& 
redsocial=<?php echo $row  ['redsocial'] ?>& 
telefono=<?php echo $row ['telefono'] ?>&
&zona=<?php    echo $row['zona'] ?>&
tipo=<?php    echo $row['tipo'] ?>
activo=<?php    echo $row['activo'] ?>
vendedor=<?php echo $row ['vendedor'] ?>&
nombre=<?php echo $row ['vendedor'] ?>&
celular=<?php echo $row  ['celular'] ?>    "> <font  face="verdana" color="lighblue" align = "center"><button class="btn-6">Edita Cliente</a></button><br>

     <font size="2px" face="verdana" color="black" align = "center"><div style="text-align: center; background-color: lightyellow; color: red;">
<a href="historial_pago_cliente.php?
id_cliente=<?php echo $row ['id_cliente'] ?>& 
nombres=<?php    echo $row ['nombres'] ?>& 
cedula=<?php echo $row ['cedula'] ?>& 
zona=<?php echo $row ['zona'] ?>& 
direccion=<?php echo $row  ['direccion'] ?>& 
telefono=<?php echo $row ['telefono'] ?>& 
nombre=<?php echo $row ['vendedor'] ?>&
celular=<?php echo $row  ['celular'] ?>    "> <font size="2px" face="verdana" color="black" align = "center"><button class="btn-6">Historia</a><br>

 <font size="2px" face="verdana" color="black" align = "center"><div style="text-align: center; background-color:lightblue ; color: red;">
<a href="buscar_facturas_pendientes.php?id_cliente=<?php echo $row ['id_cliente'] ?>&nombres=<?php echo $row ['nombres'] ?>&cedula=<?php echo $row ['cedula'] ?>&zona=<?php echo $row  ['zona'] ?>&id_vendedor=<?php echo $row  ['id_vendedor'] ?>&vendedor=<?php echo $row  ['vendedor'] ?>&direccion=<?php echo $row  ['direccion'] ?>&telefono=<?php echo $row  ['telefono'] ?>&nombre=<?php echo $row ['vendedor'] ?>&celular=<?php echo $row ['celular'] ?>    "> <font size="3px" face="verdana" color="black" align = "center"><button class="btn-6">Pendientes</a><br>
<td>
    <div class="btn-6">
<font size="1px" face="verdana" color="black" align = "center"><div style="text-align: center; background-color:lightyellow ; color: red;">
<a href="elegir_precio.php?
id_cliente=<?php echo $row['id_cliente'] ?>& 
tipo=<?php echo $row['tipo'] ?>&   
nombres=<?php    echo $row['nombres'] ?>& 
telefono=<?php echo $row['telefono'] ?>& 
cedula=<?php echo $row['cedula'] ?>& 
zona=<?php echo $row['zona'] ?>&
id_vendedor=<?php echo $row['id_vendedor'] ?>&
vendedor=<?php echo $row['vendedor'] ?>& 
direccion=<?php echo $row['direccion'] ?>& 
nombre=<?php echo $row['vendedor'] ?>&
celular=<?php echo $row['celular'] ?>            "> <font size="3px" face="verdana" color="red" align = "center"><button class="btn-6">Facturar Nuevo</a><br>

 <font size="2px" face="verdana" color="black" align = "center"><div style="text-align: center; background-color:lightyellow ; color: red;">
<a href="elegir_producto.php?
id_cliente=<?php echo $row['id_cliente'] ?>& 
nombres=<?php    echo $row['nombres'] ?>& 
telefono=<?php echo $row['telefono'] ?>& 
cedula=<?php echo $row['cedula'] ?>& 
zona=<?php echo $row['zona'] ?>&
id_vendedor=<?php echo $row['id_vendedor'] ?>&
vendedor=<?php echo $row['vendedor'] ?>& 
direccion=<?php echo $row['direccion'] ?>& 
nombre=<?php echo $row['vendedor'] ?>&
celular=<?php echo $row['celular'] ?>            "> <font size="3px" face="verdana" color="red" align = "center"><button class="btn-6">Facturar/Oferta/Dia</a><br>
  <div style="text-align: center; background-color: lightyellow; color: red;">
<a href="reporte_facturas_clientes.php?
id_cliente=<?php echo $row['id_cliente'] ?>& 
nombres=<?php    echo $row['nombres'] ?>& 
cedula=<?php echo $row['cedula'] ?>& 
zona=<?php echo $row['zona'] ?>&
id_vendedor=<?php echo $row  ['id_vendedor'] ?>&
vendedor=<?php echo $row['vendedor'] ?>& 
direccion=<?php echo $row  ['direccion'] ?>& 
telefono=<?php echo $row ['telefono'] ?>& 
nombre=<?php echo $row ['vendedor'] ?>&
celular=<?php echo $row  ['celular'] ?>    "> <font size="3px" face="verdana" color="black" align = "center"><button class="btn-6">Estado Cuenta</a><br> 



  <td align = "center" >
    <div class="btn-6">    <a href="https://api.whatsapp.com/send?phone=<?php echo $row ['celular'];?>&text=SALUDOS,%20<?php echo $row  ['apellidos'];?>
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
%20comercial." target="_blank"><button class="btn-6">Satisfaccion  </a></button><br> 

 <a href="https://api.whatsapp.com/send?phone=<?php echo $row  ['celular'];?>&text=SALUDOS amigo%20 <?php echo $row ['apellidos'];?>
%20Estimado, <?php echo $row ['apellidos'];?>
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
%20<?php echo $row ['vendedor'];?>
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
%20%20%20LOGIN : <?php echo $row ['usuario'];?>
%20%20%20%20PASSWORD :
%20<?php echo $row ['clave'];?>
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
%20un abrazo y Exitos" target="_blank"><button class="btn-6">Contacto</a></button><br>     


     <a align = "center" href="https://api.whatsapp.com/send?phone=<?php echo $row ['celular'];?>&text=SALUDOS amigo%20 <?php echo $row  ['apellidos'];?>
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
%20%20%20LOGIN : <?php echo $row ['usuario'];?>
%20y
%20su
%20%20%20%20PASSWORD :
%20<?php echo $row ['clave'];?>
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
%20un abrazo y Exitos" target="_blank"><button class="btn-6">Recordatorio</a></button><br> 



   <button class="btn-6">    <a href="cliente_visitado_vendedor.php?id_cliente=<?php echo $row['id_cliente'] ?>&usuario=<?php echo $row['usuario'] ?>&id_vendedor=<?php echo $row  ['id_vendedor'] ?>&id_cliente=<?php echo $row  ['id_cliente'] ?>&
nombres=<?php echo $row['nombres'] ?>& 
vendedor=<?php echo $row['vendedor'] ?>& 
nombre=<?php echo $row['vendedor'] ?> ">Visita/Vendedor</a>

   <button class="btn-6">    <a href="cliente_visitado_por_otro_vendedor.php?id_cliente=<?php echo $row['id_cliente'] ?>&usuario=<?php echo $row['usuario'] ?>&id_vendedor=<?php echo $row  ['id_vendedor'] ?>&id_cliente=<?php echo $row  ['id_cliente'] ?>&
nombres=<?php echo $row['nombres'] ?>& 
vendedor=<?php echo $row['vendedor'] ?>& 
nombre=<?php echo $row['vendedor'] ?> ">Otro Vendedor</a>


  <br>
   <button class="btn-6">    <a href="cliente_visitado_oficina.php?id_cliente=<?php echo $row['id_cliente'] ?>&usuario=<?php echo $row['usuario'] ?>&id_vendedor=<?php echo $row  ['id_vendedor'] ?>&id_cliente=<?php echo $row  ['id_cliente'] ?>&
nombres=<?php echo $row['nombres'] ?>& 
vendedor=<?php echo $row['vendedor'] ?>& 
nombre=<?php echo $row['vendedor'] ?> ">Visita/ Oficina</a>






</tr>

<?php }}   ?>










  




        <?php 

 ?>
 


    
      <?php
      
       
  ?>


 
    </td>

    </tr>
    <?php
    
    ?>
<tr class='table-row'>
    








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






<table class="table table-bordered table-hover">  
  <thead>
  <tr class='th_color'>
    
    

  </tr>
  </thead>

  <tbody id='table-body'>







 

              



  



      <?php
      ?>
      
      <?php
      ?>

      <?php
      
        


      ?>
    </td>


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
 $sql = 'SELECT *, max(fecha_reg) FROM tab_facturas  WHERE (nro_factura LIKE :keyword OR fecha_reg LIKE :keyword OR total LIKE :keyword OR descuento LIKE :keyword OR total_desc LIKE :keyword)   AND anulado= "no"  AND vendedor <> "MANUEL FERRAZ" ORDER BY ZONA DESC ';


   $sql6="UPDATE tab_facturas AS a  INNER JOIN tab_clientes as v on a.id_cliente=v.id_cliente set a.direcciongoogle=v.direcciongooglemap ";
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

  $valores_fecha_reg = explode('-', $row ['fecha_reg']);
  $fecha_reg=$valores_fecha_reg[2]."-".$valores_fecha_reg[1]."-".$valores_fecha_reg[0];
  $nombre=$row ['vendedor'];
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
    </td>

    </tr>
    <?php
    }
    ?>
<form name='frmSearch' action='' method='post'>
<div style='text-align:right;margin:20px 0px;'>

<!--<input type='text' name='search[keyword]' value="<?php echo $search_keyword; ?>" id='keyword' maxlength='25'>-->






<table class="table table-bordered table-hover">  
  <thead>
  <tr class='th_color'>
    

  </tr>
  </thead>

  <tbody id='table-body'>



  
    <td>
<tr class='table-row'>
    





    <?php if($nombre!=='OFICINA'){; ?>    


          <?php }} ?>

  
  


 </div>
        <tr class='table-row'>
        <td><?php echo  ""; ?></td>
        <td><?php echo  ""; ?></td>  
      <td align="center"> <b><?php echo  ""; ?></td>          
                <td><div ><?php echo  ""; ?></div></td>
        <td><?php echo  ""; ?></td>  

        </tr> 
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
