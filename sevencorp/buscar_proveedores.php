<?php
session_start();
define("NRO_REGISTROS",100);
require_once('coneccion/conexion.php');
require_once(__DIR__ . '/includes/remote_retry.php');

// Ejecuta el recálculo en local y deja constancia del mismo cambio para el remoto.
function bp_ejecutar_en_ambas($sql, $descripcion) {
    global $pdo_conn;
    $resultado = $pdo_conn->query($sql);
    rr_ejecutar_remoto($sql, array(), $descripcion);
    return $resultado;
}

// Si se cerro la sesión por otro lado
$definido=isset($_SESSION['usuario']);

// No está definido la variable
if ($definido==false){

    header("Location:error1.php");
  exit();
         
}

?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">	
<title>SevenCorp - Proveedores - Lista de Proveedores que han Cotizado</title>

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
  .th_color{

  	background: green;

  }
  .navbar{

  	background: yellow;

  }
  .body1{

  	background:silver;

  }
                .btn-7{

  width: 40px
  padding: 1px;
  border: 1PX;
  margin-bottom: 1px;
  box-sizing: border-box;
  font-size: 1.5rem;
  text-align: center;
  text-decoration: none;
  border: 3px solid #0016b0;
  margin-bottom: 1px;
  margin-bottom: 1px;
  border: 3px solid #0016b0;
  background: lightyellow;
  color: #000;
  } 
              .btn-6{

  width: 100%;
  padding: 1px;
  border: 1PX;
  margin-bottom: 1px;
  box-sizing: border-box;
  font-size: 1.5rem;
  text-align: center;
  text-decoration: none;
  border: 3px solid #0016b0;
  margin-bottom: 1px;
  margin-bottom: 1px;
  border: 3px solid #0016b0;
  background: lightyellow;
  color: #000;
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
    <style>
        body {
            background-color: #f8f9fa; /* Gris claro de fondo */
            text-align: center; /* Centrar contenido general */
        }

        .navbar {
            background-color: #007bff; /* Azul para la barra de navegación */
        }

        .navbar-brand,
        .navbar-nav .nav-link {
            color: white !important; /* Texto blanco en la barra de navegación */
        }

        .container {
            margin-top: 4px; /* Espacio superior para el contenido */
        }

        h3 {
            color: #343a40; /* Color de encabezado más oscuro */
        }
.row {
    display: flex; /* Asegúrate de que sea flexbox para controlar la alineación */
    justify-content: flex-end; /* Coloca los elementos al final (derecha) del contenedor */
}
        .btn-custom {
            background-color: #007bff; /* Azul para los botones */
            border-color: #007bff;
            color: white;
            padding: 3px 4px;
        width:180px;            
            margin: 1px;
            border-radius: 4px;
            transition: background-color 0.3s ease; /* Transición suave al pasar el mouse */
            text-decoration: none !important; /* Evitar subrayado en enlaces botón */
            display: inline-block; /* Para aplicar padding y margin correctamente */
        }

        .btn-custom:hover {
            background-color: #0069d9; /* Azul más oscuro al pasar el mouse */
            border-color: #0062cc;
                  width:180px;       
            color: white;
        }

        .panel-footer {
            background-color: #f8f9fa; /* Gris claro para el pie de página */
            padding: 3px;
            text-align: center;
        }

        .img-logo {
            max-width: 200px;
            height: auto;
        }

        /* Estilos para los botones de la barra de navegación */
        .navbar .btn {
            margin-left: 30px; /* Espacio entre botones */
            margin-top: auto; /* Centrar verticalmente */
            margin-bottom: auto; /* Centrar verticalmente */
        }

        /* Estilos para los botones de menú principal */
        .menu-buttons a {
            background:#1AAB8A;
            color:#fff;
            border:none;
            position:relative;
            width:190px;
            height:24px;
            font-size:1.1em;
            padding:0 1em;
            cursor:pointer;
            transition:800ms ease all;
            outline:none;
            text-decoration: none !important;
            display: inline-block;
            margin: 4px;
            border-radius: 4px;

        }
        .menu-buttons a:hover{
            background:#fff;
            color:#1AAB8A;
        }
        .menu-buttons a:before, .menu-buttons a:after{
            content:'';
            position:absolute;
            top:0;
            right:0;
            height:2px;
            width:0;
            background: #1AAB8A;
            transition:400ms ease all;
        }
                     .img{
  margin:10px auto;
  border-radius:50px;
  border: 10px solid #999;
  padding:20px 5px 5px;  width:200px;
  height: 150px;
  overflow: hidden;
  
  }
        .dropdown {
    position: relative;
    display: inline-block;
}

.dropdown-content {
    display: none;
    position: absolute;
    background-color: #f9f9f9;
    min-width: 160px;
    box-shadow: 0px 8px 8px 0px rgba(0,0,0,0.2);
    z-index: 1;
}

.dropdown-content a {
    color: black;
    padding: 1px 1px;
    text-decoration: none;
    display: block;
}

.dropdown-content a:hover {background-color: #ddd;}

.dropdown:hover .dropdown-content {display: block;}

.dropdown:hover .dropbtn {background-color: #1AAB8A;} /* Optional: change button color on hover */
.dropbtn {
    background:#1AAB8A;
    color:#fff;
    border:none;
    position:relative;
    height:34px;
    font-size:1.6em;
    padding:0 1em;
    cursor:pointer;
    transition:800ms ease all;
    outline:none;
}
.dropbtn:hover{
    background:#fff;
    color:#1AAB8A;
}
.dropbtn:before, .dropbtn:after{
    content:'';
    position:absolute;
    top:0;
    right:0;
    height:1px;
    width:0;
    background: #1AAB8A;
    transition:400ms ease all;
}
.dropbtn:after{
    right:inherit;
    top:inherit;
    left:0;
    bottom:0;
}
.dropbtn:hover:before, .dropbtn:hover:after{
    width:100%;
    transition:800ms ease all;
}
        .menu-buttons a:after{
            right:inherit;
            top:inherit;
            left:0;
            bottom:0;
        }
        .menu-buttons a:hover:before, .menu-buttons a:hover:after{
            width:100%;
            transition:800ms ease all;
        }

        .add {
            border-radius: 8px;
            border: 10px solid #a6abad;
            background-color:darkgray;
            display: inline-block;
            margin: 1px;
        }

        .add img {
            max-width: 100%;
            height: auto;
            display: block; /* Para evitar espacio extra debajo de la imagen */
        }
    </style>
    <script>
        function printe() {
            const menu = document.getElementById("menu");
            const volver = document.getElementById("volver");
            const imprimir = document.getElementById("Imprimir");
            const botonesMenu = document.getElementById("botones-menu");

            if (menu) menu.style.display = 'none';
            if (volver) volver.style.display = 'none';
            if (imprimir) imprimir.style.display = 'none';
            if (botonesMenu) botonesMenu.style.display = 'none';

            window.print();

            if (menu) menu.style.display = 'inline';
            if (volver) volver.style.display = 'inline';
            if (imprimir) imprimir.style.display = 'inline';
            if (botonesMenu) botonesMenu.style.display = 'block';
        }
    </script>
</head>

<body>
    <nav class="navbar navbar-expand-lg">
        <div class="container-fluid">
            <a class="navbar-brand" href="../panimport/buscar_clientes.php">
                <img src='../sevencorp/imagen/imgvenezon1.png' alt="SevenCorp Logo" class="img-logo">
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                    aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="panel.php" id="menu">Menu</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="panel.php" id="volver">Volver</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" onclick="printe()" id="Imprimir">Imprimir</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>


    <div class="menu-buttons mt-12">

        <td>
    <div class="dropdown" >
        <button class="dropbtn"><font color ="black" size="4px">Ventas</font></button>
        <div class="dropdown-content">
            <a href="buscar_clientes.php">Ventas</a>            
            <a href="facturas.php">Facturas</a>
            <a href="devoluciones.php">Devoluciones</a>
            <a href="historia_dolar.php"  >Historia Dolar</a>
            <a href="pedido_accion.php">Pedidos</a>                           
            <a href="https://api.whatsapp.com/send?phone=<?php echo "584127021516";?>" >WHATSAPP</a>
            <a href="https://calendar.google.com/calendar/u/3/r" >Calendario</a>


        </div>
    </div>
</td>
        <td>
    <div class="dropdown" >
        <button class="dropbtn"><font color ="black" size="4px">Clientes</font></button>
        <div class="dropdown-content">
            <a href="buscar_clientes.php">Clientes</a>          
            <a href="buscar_clientes_vendedores.php">Clientes con Facturas</a>
            <a href="pedido_accion.php">Pedidos</a>            
            <a href="buscar_zonas.php">Zonas de Clientes</a>
            <a href="clientes_nuevos.php" class="btn btn-custom">Clientes Nuevos</a>            
            <a href="clientes_historico_compras_por_zona.php" class="btn btn-custom">Clientes por Zona</a>
            <a href="buscar_zonas.php" class="btn btn-custom">Zonas Clientes</a>
            <a href="reporte_clientes_por_visitar.php" class="btn btn-custom">Clientes por Visitar</a>
            <a href="reporte_clientes_por_visitar_por_zona.php" class="btn btn-custom">Visitar Clientes Zona</a>
            <a href="calendario_visitas.php" class="btn btn-custom">Visitas Hechas</a>
            <a href="calendario_por_visitar.php" class="btn btn-custom">Visitas por Realizar</a>
            <a href="encuesta.php" class="btn btn-custom">Encuesta Clientes</a>            
            <a href="calendario_por_visitar_todos.php" class="btn btn-custom">Calendarios Todos</a>            
            <a href="https://www.notion.so/CRM-034c2cdf9b11407a9aa44c1fe005ea25" >CRM CLIENTES</a>
        </div>
    </div>
</td>
        <td>
    <div class="dropdown" >
        <button class="dropbtn"><font color ="black" size="4px">Productos</font></button>
        <div class="dropdown-content">
        <a href="productos.php">Productos</a>
        <a href="almacen.php">Almacen</a>
        <a href="devoluciones.php">Devoluciones</a>        
        <a href="pedidos_almacen.php">Pedido Almacen</a>
        <a href="pedido_accion.php">Pedidos</a>     
        <a href="modelos_toyota.php">Modelos Toyota</a>   
        <a href="catalogos.php"  >Catalogo</a>
        <a href="busqueda_modelos.php"  >Buscar</a>
        <a href="modelo_crear.php"  >Crear Modelo</a> 
        <a href="buscar_modelos.php"  >Editar Modelo</a> 
        <a href="estadistica_modelos.php"  >Estadistica Modelos</a>
        </div>
    </div>
</td>
        <td>
    <div class="dropdown" >
        <button class="dropbtn"><font color ="black" size="4px">Listas</font></button>
        <div class="dropdown-content">
       
        <a href="elegir_precio_lista.php">Listas</a>
        <a href="elegir_precio_lista_por_marca.php"> Listas Marcas   </a> 
     </div>
    </div>
</td>

        <td>
    <div class="dropdown" >
        <button class="dropbtn"><font color ="black" size="4px">Almacen</font></button>
        <div class="dropdown-content">
       
             <a href="despacho.php">Despacho</a>
            <a href="pedidos_almacen.php">Pedido Almacen</a>
            <a href="inventario.php">Inventario</font></button></a></td>  
            <a href="toma_inventario.php">Toma de Inventario</button></a>
            <a href="reportes_inventario_vista.php">Reporte de Inventario Oficina</button></a>
            <a href="reportes_inventario_vista_almacen.php">Reporte de Inventario Almacen</button></a>
            <a href="reporte_inventario_existencias.php">Reporte Existencias</button></a>
            <a href="reportes_inventario_sobre_existencia.php">Reporte Existencias mas de 1000</button></a>
            <a href="reporte_fallas_oficina.php">Pedido a Almacen</button></a>
            <a href="reporte_fallas_proveedores.php">Reporte Fallas a Fabrica</button></a>
            <a href="buscar_proveedores_transferencias.php">Reporte Transferencias Inventario</button></a>
            <a href="pedido_transito_china.php">Pedido en Transito China</button></a>
            <a href="activar_transito.php">Activar Productos</button></a>  

     </div>
    </div>
</td>

        <td>
    <div class="dropdown" >
        <button class="dropbtn"><font color ="black" size="4px">Web</font></button>
        <div class="dropdown-content">
        <a href="https://www.one4cars.com/sevencorp" >Ventas Web</a>            
        <a href="https://www.one4cars.com/sevencorpweb" >Gerencia</a>
        <a href="https://www.one4cars.com/mayoristas" >Detales</a>
        <a href="../ruta51/panel.php?usuario=RUTA51" >Ruta 51 Nuevo</a>
     </div>
    </div>
</td>

        <td>
    <div class="dropdown" >
        <button class="dropbtn"><font color ="black" size="4px">Vendedores</font></button>
        <div class="dropdown-content">
        <a href="buscar_vendedores.php">Vendedores</a>       
        <a href="https://www.one4cars.com/sevencorp" >Ventas Web</a>   
        <a href="retirar_pagos.php">Retirar Pagos</a>                 
     </div>
    </div>
</td>

        <td>
    <div class="dropdown" >
        <button class="dropbtn"><font color ="black" size="4px">Compras</font></button>
        <div class="dropdown-content">
        <a href="buscar_proveedores_old.php">Compras</a>
        <a href="buscar_proveedores_todos.php"><b><span class="parpadea text">Buscar</a></button></FONT>
        <a href="proveedores_crear.php"><b><span class="parpadea text">Agregar</a></button></FONT>
        <a href="buscar_pedidos_elegidos_cotizaciones_proveed.php"><b><span class="parpadea text">Cotizaciones Elegidas</a></button></FONT>
        <a href="comparacion_productos_elegidos_cotizaciones_proveed.php"><b><span class="parpadea text">Comparacion</a></button></FONT>
        <a href="comparacion_cotizaciones_proveedores.php"><b><span class="parpadea text">Comparacion Cotizaciones </a></button></FONT>
        <a href="buscar_pedidos_fabricando_proveed_todos.php?vendedor=<?php echo $_SESSION['usuario'] ?>">  Fabricando</a></button></FONT>
        <a href="fletes.php">  <td align = "center">  Fletes</a></button> </FONT>
        <a href="buscar_proveedores_old.php">Nueva Cotizacion</a></button> </FONT> 
        <a href="elegir_productos_proveedor.php">Productos Economicos</a></button> </FONT>     
              
     </div>
    </div>
</td>

        <td>
    <div class="dropdown" >
        <button class="dropbtn"><font color ="black" size="4px">Registros</font></button>
        <div class="dropdown-content">
            <center>
      <a class="add" href="../consultapanimport/registrodineropanimport.php" target="_blank"><img width='100px' src="../panimport/imagen/panimport.png" alt="PanImport"></a>
        <a class="add" href="../consultaweblocal2/registrodineroruta51.php" target="_blank"><img width='80px' src="../panimport/imagen/ruta51.png" alt="Ruta 51"></a>
        <a class="add" href="../consultaweblocal2/registrodinero.php" target="_blank"><img width='144px' height='auto' src="../sevencorp/imagen/imgSevenCorp1.png" alt="SevenCorp"></a>
              
     </div>
    </div>
</td>



  </p>	

  <div class="row">
    <div class="col-md-12">
      <h2>Proveedores - Lista de Proveedores que han Cotizado</h2>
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

$sql1="UPDATE tab_cotizaciones_reng AS a  INNER JOIN tab_productos as b on a.id_producto=b.id_producto 
set   a.volumen=b.volumen,
      a.nacionalizacion=a.cantidad*a.precio_unitario*0.16,
      a.producto=b.producto ";
$query = $pdo_conn->query($sql1);

   $sql6="UPDATE tab_facturas AS c  INNER JOIN tab_clientes as v on c.id_cliente=v.id_cliente set c.direcciongoogle=v.direcciongooglemap ";
$query = bp_ejecutar_en_ambas($sql6, 'facturas direcciongoogle');
   $sql6="UPDATE tab_facturas AS c  INNER JOIN tab_zonas as v on c.zona=v.zona set c.tarifa=v.tarifa ";
$query = bp_ejecutar_en_ambas($sql6, 'facturas tarifa');

   $sql6="UPDATE tab_cotizaciones_reng AS c  INNER JOIN tab_productos as v on c.id_producto=v.id_producto set c.altura=v.altura,c.diametro_externo=v.diametro_externo,c.rosca=v.rosca ";
   $query = $pdo_conn->query($sql6);

   $sql7="UPDATE tab_cotizaciones_reng AS c  INNER JOIN tab_productos as v on c.id_producto=v.id_producto set c.altura=v.altura,c.diametro_externo=v.diametro_externo,c.rosca=v.rosca,c.volumen=v.altura*v.diametro_externo*v.rosca/1000000,v.volumen=v.altura*v.diametro_externo*v.rosca/1000000 where c.tipo='FILTROAIRE' ";
   // tab_productos es tabla espejo: replicar el recálculo en remoto.
   $query = bp_ejecutar_en_ambas($sql7, 'productos volumen FILTROAIRE');

   $sql7                = "UPDATE tab_cotizaciones_reng a 
SET    a.precio_costo_minimo = (SELECT MIN(precio_unitario) as precio_unitario
                 FROM   tab_cotizaciones_reng b 
                 WHERE  a.id_producto = b.id_producto and b.id_proveed  = 11) WHERE   id_proveed  = 11";
   $query = $pdo_conn->query($sql7);
   $sql7                = "UPDATE tab_cotizaciones_reng a 
SET    a.precio_costo_minimo = (SELECT MIN(precio_unitario) as precio_unitario
                 FROM   tab_cotizaciones_reng b 
                 WHERE  a.id_producto = b.id_producto and b.id_proveed  = 12) WHERE   id_proveed  = 12";
   $query = $pdo_conn->query($sql7);
      $sql7                = "UPDATE tab_cotizaciones_reng a 
SET    a.precio_costo_minimo = (SELECT MIN(precio_unitario) as precio_unitario
                 FROM   tab_cotizaciones_reng b 
                 WHERE  a.id_producto = b.id_producto and b.id_proveed  = 13) WHERE   id_proveed  = 13";
   $query = $pdo_conn->query($sql7);
      $sql7                = "UPDATE tab_cotizaciones_reng a 
SET    a.precio_costo_minimo = (SELECT MIN(precio_unitario) as precio_unitario
                 FROM   tab_cotizaciones_reng b 
                 WHERE  a.id_producto = b.id_producto and b.id_proveed  = 31) WHERE   id_proveed  = 31";
   $query = $pdo_conn->query($sql7);
      $sql7                = "UPDATE tab_cotizaciones_reng a 
SET    a.precio_costo_minimo = (SELECT MIN(precio_unitario) as precio_unitario
                 FROM   tab_cotizaciones_reng b 
                 WHERE  a.id_producto = b.id_producto and b.id_proveed  = 32) WHERE   id_proveed  = 32";
   $query = $pdo_conn->query($sql7);
      $sql7                = "UPDATE tab_cotizaciones_reng a 
SET    a.precio_costo_minimo = (SELECT MIN(precio_unitario) as precio_unitario
                 FROM   tab_cotizaciones_reng b 
                 WHERE  a.id_producto = b.id_producto and b.id_proveed  = 33) WHERE   id_proveed  = 33";
   $query = $pdo_conn->query($sql7);
      $sql7                = "UPDATE tab_cotizaciones_reng a 
SET    a.precio_costo_minimo = (SELECT MIN(precio_unitario) as precio_unitario
                 FROM   tab_cotizaciones_reng b 
                 WHERE  a.id_producto = b.id_producto and b.id_proveed  = 34) WHERE   id_proveed  = 34";
   $query = $pdo_conn->query($sql7);
      $sql7                = "UPDATE tab_cotizaciones_reng a 
SET    a.precio_costo_minimo = (SELECT MIN(precio_unitario) as precio_unitario
                 FROM   tab_cotizaciones_reng b 
                 WHERE  a.id_producto = b.id_producto and b.id_proveed  = 35) WHERE   id_proveed  = 35";
   $query = $pdo_conn->query($sql7);
      $sql7                = "UPDATE tab_cotizaciones_reng a 
SET    a.precio_costo_minimo = (SELECT MIN(precio_unitario) as precio_unitario
                 FROM   tab_cotizaciones_reng b 
                 WHERE  a.id_producto = b.id_producto and b.id_proveed  = 36) WHERE   id_proveed  = 36";
   $query = $pdo_conn->query($sql7);
      $sql7                = "UPDATE tab_cotizaciones_reng a 
SET    a.precio_costo_minimo = (SELECT MIN(precio_unitario) as precio_unitario
                 FROM   tab_cotizaciones_reng b 
                 WHERE  a.id_producto = b.id_producto and b.id_proveed  = 37) WHERE   id_proveed  = 37";
   $query = $pdo_conn->query($sql7);   
  $sql = 'SELECT *,b.id_proveed as id_proveed, c.id_proveedor,
  sum(b.precio_total)                              as total_fabricando, 
  sum(b.cantidad)                                  as total_cantidad_fabricando, 
  sum(b.volumen)                                   as total_volumen_fabricando

  FROM       tab_proveedores                       as a 
  inner join tab_pedidos_fabricando_reng           as b on a.id_proveedor = b.id_proveed
  inner join tab_pedidos_fabricando                as c on c.nro_factura_proveedor = b.id_factura_proveedor
  where      c.enviado="NO"  

  group by   b.id_proveed
  ORDER BY   b.id_proveed asc  ';

  
  /* Pagination Code starts */
  $per_page_html = '';
  $page = 1;
  $start=0;
  if(!empty($_POST["page"])) {
    $page = $_POST["page"];
    $start=($page-1) * NRO_REGISTROS;
    $nro=$start;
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
?>
<form name='frmSearch' action='' method='post'>
<div style='text-align:right;margin:5px 0px;'>

<div class="table-responsive tableFixHead">
<table class="table table-hover table-bordered mb-0 TableFixeada">
  <thead>
  <tr class='th_color'>
        
    <th class='table-header' width='0.55%'>Nombres</th>
   
    <th class='table-header' width='0.11%'>Cotizando</th>
    <th class='table-header' width='0.11%'>Fabricando</th>
    <th class='table-header' width='0.1%'>Enlace</th>
    <th class='table-header' width='0.1%'>Accion</th>    
  </tr>
  </thead>

<div class="table-responsive">
<table class="table table-bordered table-hover">
  <thead>
  <tr class='th_color'>
        


  </tr>
  </thead>
  <tbody id='table-body'>
           

  <?php
  $id_proveedor_transito='';
  if(!empty($resultados)) {
    foreach($resultados as $row) {
$total_transito=0;
$total_volumen_cotizando=0;
$total_cantidad_fabricando=0;      
$id_proveedor_transito='';
$total_volumen_transito=0;
$total_cantidad_fabricando=$row['total_cantidad_fabricando'];
$total_fabricando=$row['total_fabricando'];
$total_volumen_fabricando=$row['total_volumen_fabricando'];
$id_proveedor_fabricando=$row['id_proveed'];
  }
    }
  echo "";
$id_proveedor_fabricando="";
  $sql = 'SELECT *,
  sum(b.precio_total) as total_transito, 
  sum(b.cantidad) as total_cantidad_transito, 
  sum(b.volumen) as total_volumen_transito

  FROM tab_proveedores as a 
  inner join tab_pedidos_transito_reng           as b on a.id_proveedor = b.id_proveed
  
  where b.transito="SI"  

  group by b.id_proveed
  ORDER BY b.id_proveed asc  ';
  
  /* Pagination Code starts */
  $per_page_html = '';
  $page = 1;
  $start=0;
  if(!empty($_POST["page"])) {
    $page = $_POST["page"];
    $start=($page-1) * NRO_REGISTROS;
    $nro=$start;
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
?>
<form name='frmSearch' action='' method='post'>
<div style='text-align:right;margin:20px 0px;'>

<!--<input type='text' name='search[keyword]' value="<?php echo $search_keyword; ?>" id='keyword' maxlength='25'>-->




  <tbody id='table-body'>
  <?php
  if(!empty($resultados)) {
    foreach($resultados as $row) {
$total_transito=$row['total_transito'];
$total_cantidad_transito=$row['total_cantidad_transito'];
$total_volumen_transito=$row['total_volumen_transito'];
$id_proveedor_transito=$row['id_proveed'];
        }
  }

?>
<form name='frmSearch' action='' method='post'>
<div style='text-align:right;margin:20px 0px;'>

<!--<input type='text' name='search[keyword]' value="<?php echo $search_keyword; ?>" id='keyword' maxlength='25'>-->




  <tbody id='table-body'>
  <?php


	$sql = 'SELECT *,
  sum(b.precio_total)                 as total_cotizando,
  sum(b.cantidad)                     as total_cantidad_cotizando, 
  sum(b.volumen*b.cantidad)           as total_volumen_cotizando
  FROM tab_proveedores                as a 
  inner join tab_cotizaciones_reng    as b on a.id_proveedor = b.id_proveed

  group by b.id_proveed
  ORDER BY b.id_proveed asc  ';
	
	/* Pagination Code starts */
	$per_page_html = '';
	$page = 1;
	$start=0;
	if(!empty($_POST["page"])) {
		$page = $_POST["page"];
		$start=($page-1) * NRO_REGISTROS;
    $nro=$start;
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

?>
<form name='frmSearch' action='' method='post'>
<div style='text-align:right;margin:20px 0px;'>

<!--<input type='text' name='search[keyword]' value="<?php echo $search_keyword; ?>" id='keyword' maxlength='25'>-->



  <tbody id='table-body'>
	<?php
	if(!empty($resultados)) {
		foreach($resultados as $row) {
$total_cotizando=$row['total_cotizando'];
$total_cantidad_cotizando=$row['total_cantidad_cotizando'];
$total_volumen_cotizando=$row['total_volumen_cotizando'];    
$id_proveedor_cotizando=$row['id_proveed'];

	?>
<?php 
  $total_elegidas="";
$total_cantidad_elegidas="";
$total_volumen_elegidas="";


  $sql = 'SELECT *,b.id_proveed as id_proveedor,
  sum(b.precio_total) as total_elegidas, 
  sum(b.volumen*b.cantidad) as total_volumen_elegidas,
  sum(b.cantidad) as total_cantidad_elegidas
  FROM       tab_proveedores as a 
  inner join tab_cotizaciones_reng as b on a.id_proveedor = b.id_proveed

  where b.elegida="SI"  
  group by b.id_proveed  ';
  
  /* Pagination Code starts */
  $per_page_html = '';
  $page = 1;
  $start=0;
  if(!empty($_POST["page"])) {
    $page = $_POST["page"];
    $start=($page-1) * NRO_REGISTROS;
    $nro=$start;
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

  if(!empty($resultados)) {
    foreach($resultados as $row1 ) {

  $total_elegidas=$row1['total_elegidas'];
  $total_cantidad_elegidas=$row1['total_cantidad_elegidas'];
  $total_volumen_elegidas=$row1['total_volumen_elegidas'];
  $id_proveedor_elegidas=$row1['id_proveed']; 


?>
  <?php  $sql = 'SELECT *,b.id_proveed as id_proveed, c.id_proveedor,
  sum(b.precio_total) as total_fabricando, 
  sum(b.cantidad) as total_cantidad_fabricando, 
  sum(b.volumen) as total_volumen_fabricando,
  a.telefono as telefono
  FROM tab_proveedores as a 
  inner join tab_pedidos_fabricando_reng           as b on a.id_proveedor = b.id_proveed
  inner join tab_pedidos_fabricando                as c on c.nro_factura_proveedor = b.id_factura_proveedor
  where c.enviado="NO"  

  group by b.id_proveed
  ORDER BY b.id_proveed asc  ';
  
  /* Pagination Code starts */
  $per_page_html = '';
  $page = 1;
  $start=0;
  if(!empty($_POST["page"])) {
    $page = $_POST["page"];
    $start=($page-1) * NRO_REGISTROS;
    $nro=$start;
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
?>
    <?php
  

  ?>
    <?php
    }
      }

    
  
  ?>
    <tr class='table-row'>
		
		<td  style="vertical-align:left" align="left"><button class="btn-6"><FONT SIZE=3.5 FACE=" verdana" SIZE=6 COLOR="black" align="left"><?php echo $row['nombres']; ?>
		<br><FONT SIZE=3.5 FACE=" verdana" SIZE=6 COLOR="black" align="left"><?php echo $row['apellidos']; ?>
    <br><FONT SIZE=3.5 FACE=" verdana" SIZE=6 COLOR="black" align="left"><?php echo $row['correo']; ?>
    <br><FONT SIZE=3.5 FACE=" verdana" SIZE=6 COLOR="black" align="left"><?php echo $row['telefono']; ?></td>
          <td  style="vertical-align:middle"  style="vertical-align:middle" align="left">
            <FONT SIZE=3.5 FACE=" verdana" SIZE=6 COLOR="black" align="left"><?php echo number_format($total_cotizando,2); ?><?php echo "   "; ?><?php echo "$"; ?><br>
            <FONT SIZE=3 FACE=" verdana" SIZE=7 COLOR="black" align="left">  <?php echo number_format($total_cantidad_cotizando,0)?><?php echo "   "; ?><?php echo "Piezas"; ?><br>
            <FONT SIZE=3 FACE=" verdana" SIZE=7 COLOR="black" align="left">  <?php echo number_format($total_volumen_cotizando,2); ?><?php echo "   "; ?><?php echo "M3"; ?></td></td>
            

      <?php if ( $id_proveedor_transito == $row['id_proveed']) {?>   
          <td  style="vertical-align:middle"  style="vertical-align:middle" align="center"><FONT SIZE=3.5 FACE=" verdana" SIZE=6 COLOR="black" align="center"><?php echo number_format($total_transito,2);  ?><br><FONT SIZE=3 FACE=" verdana" SIZE=7 COLOR="black" align="center"><?php echo number_format($total_cantidad_transito,2); ?><br><FONT SIZE=3 FACE=" verdana" SIZE=7 COLOR="black" align="center"><?php echo number_format($total_volumen_transito,2); ?><?php echo "   "; ?><?php echo "M3"; ?></td>
      <?php }else{?>
      <td align="center"><?php echo ""; ?></td>
<?php  } ?>  


		<td align="center">
      

      <a href="#" onclick="Validar3(<?php echo $row['id_proveedor'] ?>, '<?php echo $row['nombres'] ?>')"><FONT SIZE=3 FACE="VERDANA verdana" SIZE=5 COLOR="black" align="center"><FONT SIZE=3px FACE="VERDANA verdana"  COLOR="black" align="center">Editar</a>
      <br><a href="#" onclick="Validar4(<?php echo $row['id_proveedor']?>, '<?php echo $row['nombres'] ?>')"><FONT SIZE=3 FACE="VERDANA verdana" SIZE=5 COLOR="black" align="center">Eliminar</a>
      <br><a href="buscar_facturas_proveed.php?id_proveedor=<?php echo $row['id_proveedor'] ?>"><FONT SIZE=3 FACE="VERDANA verdana" SIZE=5 COLOR="black" align="center">elegidas</a>
      <br><a href="buscar_pedidos_transito_proveed.php?id_proveedor=<?php echo $row['id_proveedor'] ?>"><FONT SIZE=3 FACE="VERDANA verdana" SIZE=5 COLOR="black" align="center">Transito</a>
      <br><a href="buscar_pedidos_fabricando_proveed.php?id_proveedor=<?php echo $row['id_proveedor'] ?>"><FONT SIZE=3 FACE="VERDANA verdana" SIZE=5 COLOR="black" align="center">Fabricando</a> 

      <br><a href="orden_de_compra_pedidos_cotizados_proveed.php?id_proveedor=<?php echo $row['id_proveedor'] ?>&cedula_proveedor=<?php echo $row['cedula_proveedor'] ?>&fecha_reg=<?php echo $row['fecha_reg'] ?>&apellidos=<?php echo $row['apellidos'] ?>&correo=<?php echo $row['correo'] ?>&telefono_proveed=<?php echo $row['telefono'] ?>&nombres=<?php echo $row['nombres'] ?>"><FONT SIZE=3 FACE="VERDANA verdana" SIZE=5 COLOR="black" align="center">Productos Cotizados</a>        
    <td align="center">  
     <a href="buscar_pedidos_cotizaciones_proveed.php?id_proveedor=<?php echo $row['id_proveedor'] ?>&nombres=<?php echo $row['nombres'] ?>"><FONT SIZE=3 FACE="VERDANA verdana" SIZE=5 COLOR="black" align="center">Cotizaciones</a>   
   <br><a href="buscar_cotizaciones_proveed.php?id_proveedor=<?php echo $row['id_proveedor'] ?>"><FONT SIZE=3 FACE="VERDANA verdana" SIZE=5 COLOR="black" align="center">Cotizar por Lineas</a>   

     <br><a href="cotizaciones_proveedor_seleccionado.php?id_proveedor=<?php echo $row['id_proveedor'] ?>&nombres=<?php echo $row['nombres'] ?>"><font size="2px" face="VERDANA" color="black" align = "center">Productos cotizados</a> </font><br> 
       <a href="cotizaciones_elegidas_proveedor_seleccionado.php?
direccion=<?php echo $row['direccion']; ?>& 
apellidos=<?php echo $row['apellidos']; ?>& 
correo=<?php echo $row['correo']; ?>& 
nombres=<?php echo $row['nombres']; ?>& 
direccion=<?php echo $row['direccion']; ?>& 
precio_costo=<?php echo $row['precio_costo']; ?>& 
id_producto=<?php echo $row['id_producto']; ?>& 
telefono_proveed=<?php echo $row['telefono']; ?>& 
volumen=<?php echo $row['volumen']; ?>& 
cedula_proveedor=<?php echo $row['cedula_proveedor']; ?>& 
pedido=<?php echo $row['pedido']; ?>& 
peso=<?php echo $row['peso']; ?>& 
peso_bulto=<?php echo $row['peso_bulto']; ?>& 
alto=<?php echo $row['alto']; ?>& 
ancho=<?php echo $row['ancho']; ?>& 
profundidad=<?php echo $row['profundidad']; ?>& 
id_proveedor=<?php echo $row['id_proveedor']; ?>     ">
          <font size="2px" face="VERDANA" color="black" align = "center">Productos Elegidos</a> </font><br>      
    </td>

	  </tr>

<?php   }} ?>
  </tbody>

</table>
</div>
<?php echo $per_page_html; ?>
</form>

</div>
</div>
  </div>
</div>
<script>

// Editar proveedor
function Validar3(id_proveedor, nombres)
{

$.confirm({
title: 'Mensaje',
content: '¿Confirma en editar <br/> el proveedor '+nombres+'?',
animation: 'scale',
closeAnimation: 'zoom',
buttons: {
    confirm: {
        text: 'Si',
        btnClass: 'btn-orange',

           action: function(){

           window.location.href="proveedores_editar.php?id_proveedor="+id_proveedor;           
             
           } // action: function(){

    }, // confirm: {

    cancelar: function(){
              
    } // cancelar: function()
    
  } // buttons
  
}); // $.confirm

}

// Eliminar proveedor
function Validar4(id_proveedor, nombres)
{

$.confirm({
title: 'Mensaje',
content: '¿Confirma en eliminar <br/> el proveedor '+nombres+'?',
animation: 'scale',
closeAnimation: 'zoom',
buttons: {
    confirm: {
        text: 'Si',
        btnClass: 'btn-orange',

           action: function(){

           window.location.href="proveedores_eliminar_validar.php?id_proveedor="+id_proveedor;           
             
           } // action: function(){

    }, // confirm: {

    cancelar: function(){
              
    } // cancelar: function()
    
  } // buttons
  
}); // $.confirm

}

</script>

<?php 

// Proveedor guardado
if ( isset($_SESSION['proveedor_guardado']) && $_SESSION['proveedor_guardado'] == "si" ) {

    unset($_SESSION['proveedor_guardado']);
    
    echo "<script>

    $.confirm({
      title: 'Mensaje',
      content: '<span style=color:black>Datos guardado con éxito.</span>',
      autoClose: 'Cerrar|3000',
      buttons: {
          Cerrar: function () {
            
          }
      }
    
    });</script>";

}

if ( isset($_SESSION['proveedor_eliminado']) && $_SESSION['proveedor_eliminado'] == "si" ) {

    unset($_SESSION['proveedor_eliminado']);
    
    echo "<script>

    $.confirm({
      title: 'Mensaje',
      content: '<span style=color:black>Proveedor eliminado con éxito.</span>',
      autoClose: 'Cerrar|3000',
      buttons: {
          Cerrar: function () {
            
          }
      }
    
    });</script>";

}

if ( isset($_SESSION['proveedor_tiene_factura']) && $_SESSION['proveedor_tiene_factura'] == "si" ) {

    unset($_SESSION['proveedor_tiene_factura']);
    
    echo "<script>

    $.confirm({
      title: 'Mensaje',
      content: '<span style=color:red>No se puede eliminar el proveedor <br/>porque tiene facturas.</span>',
      autoClose: 'Cerrar|3000',
      buttons: {
          Cerrar: function () {
            
          }
      }
    
    });</script>";

}

?>
<div class="panel-footer">
  <div class="container">
    <?php 
  	// mini Sistemas cjcv
  	require("mini.php"); 
	?>
  </div>
</div>

</body>
</html>