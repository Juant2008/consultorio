<?php 
session_start();
define("NRO_REGISTROS",300);
require_once('coneccion/conexion.php');
$suma=0;
// Si se cerro la sesión por otro lado
$definido=isset($_SESSION['usuario']);
// No está definido la variable
if ($definido==false){

    header("Location:error1.php");
    exit();
         
}

$id_vendedor_get = $_GET['id_vendedor'] ?? $_SESSION['id_vendedor'] ?? null;
$zona_filtro = $_POST['zona_filtro'] ?? '';

   $sql6="UPDATE tab_clientes  set cedula=trim(cedula); ";
$query = $pdo_conn->query($sql6); 

   $sql6="UPDATE tab_clientes as a inner join tab_visitas as b on a.id_cliente=b.id_cliente  set a.visitado=b.visita_realizada where a.id_cliente=b.id_cliente ";
$query = $pdo_conn->query($sql6); 


   $fechaActual = date('Y-m-d');
if(isset($id_vendedor_get)){

  $id_vendedor=$id_vendedor_get;
  $_SESSION['id_vendedor']=$id_vendedor_get;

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

// Obtener las zonas disponibles para el vendedor
$sql_zonas_disponibles = 'SELECT DISTINCT zona FROM tab_clientes WHERE id_vendedor = :id_vendedor AND activo="SI" ORDER BY zona ASC';
$query_zonas_disponibles = $pdo_conn->prepare($sql_zonas_disponibles);
$query_zonas_disponibles->bindValue(':id_vendedor', $id_vendedor, PDO::PARAM_INT);
$query_zonas_disponibles->execute();
$zonas_disponibles = $query_zonas_disponibles->fetchAll(PDO::FETCH_COLUMN);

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
  font-size:1em;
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
  .button_slide {
  color: blue;
  background-color:darkorange;
  border: 1px solid #g2g0g0;
  border-radius: 0px;
  padding: 1px 1px;
  display: inline-block;
  font-family: "helvetica", monospace;
  font-size: 10px;
  letter-spacing: 1px;
  cursor: pointer;
  box-shadow: inset 0 0 0 0 #gggggg;
  -webkit-transition: ease-out 0.4s;
  -moz-transition: ease-out 0.4s;
  transition: ease-out 0.4s;
}
          .btn-6{

  
  width: 70px;
  padding: 1px;
  border: none;
  margin-bottom: 1px;
  box-sizing: border-box;
  font-size: 1px;
  text-align: center;
  text-decoration: none;
  background: lightyellow;
  color: #000;
  } 
          .btn-7{

  
  width: 50%;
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
    font-size: 1px;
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
width: 100PX;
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
        width:140px;            
            margin: 1px;
            border-radius: 4px;
            transition: background-color 0.3s ease; /* Transición suave al pasar el mouse */
            text-decoration: none !important; /* Evitar subrayado en enlaces botón */
            display: inline-block; /* Para aplicar padding y margin correctamente */
        }

        .btn-custom:hover {
            background-color: #0069d9; /* Azul más oscuro al pasar el mouse */
            border-color: #0062cc;
                  width:120px;       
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
            width:140px;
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
    font-size:1em;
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
        <button class="dropbtn"><font color ="black" size="4px">Ventas</font>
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
        <button class="dropbtn"><font color ="black" size="4px">Clientes</font>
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
        <button class="dropbtn"><font color ="black" size="4px">Productos</font>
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
        <button class="dropbtn"><font color ="black" size="4px">Listas</font>
        <div class="dropdown-content">
       
        <a href="elegir_precio_lista.php">Listas</a>
        <a href="elegir_precio_lista_por_marca.php"> Listas Marcas   </a> 
     </div>
    </div>
</td>

        <td>
    <div class="dropdown" >
        <button class="dropbtn"><font color ="black" size="4px">Almacen</font>
        <div class="dropdown-content">
       
             <a href="despacho.php">Despacho</a>
            <a href="pedidos_almacen.php">Pedido Almacen</a>
            <a href="inventario.php">Inventario</font></a></td>  
            <a href="toma_inventario.php">Toma de Inventario</a>
            <a href="reportes_inventario_vista.php">Reporte de Inventario Oficina</a>
            <a href="reportes_inventario_vista_almacen.php">Reporte de Inventario Almacen</a>
            <a href="reporte_inventario_existencias.php">Reporte Existencias</a>
            <a href="reportes_inventario_sobre_existencia.php">Reporte Existencias mas de 1000</a>
            <a href="reporte_fallas_oficina.php">Pedido a Almacen</a>
            <a href="reporte_fallas_proveedores.php">Reporte Fallas a Fabrica</a>
            <a href="buscar_proveedores_transferencias.php">Reporte Transferencias Inventario</a>
            <a href="pedido_transito_china.php">Pedido en Transito China</a>
            <a href="activar_transito.php">Activar Productos</a>  

     </div>
    </div>
</td>

        <td>
    <div class="dropdown" >
        <button class="dropbtn"><font color ="black" size="4px">Web</font>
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
        <button class="dropbtn"><font color ="black" size="4px">Vendedores</font>
        <div class="dropdown-content">
        <a href="buscar_vendedores.php">Vendedores</a>       
        <a href="https://www.one4cars.com/sevencorp" >Ventas Web</a>   
        <a href="retirar_pagos.php">Retirar Pagos</a>                 
     </div>
    </div>
</td>

        <td>
    <div class="dropdown" >
        <button class="dropbtn"><font color ="black" size="4px">Compras</font>
        <div class="dropdown-content">
         <a href="buscar_proveedores.php">Compras</a>
        <a href="buscar_proveedores_todos.php"><b>Buscar</a></FONT>
        <a href="proveedores_crear.php"><b>Agregar</a></FONT>
        <a href="buscar_pedidos_elegidos_cotizaciones_proveed.php"><b>Cotizaciones Elegidas</a></FONT>
        <a href="comparacion_productos_elegidos_cotizaciones_proveed.php"><b>Comparacion</a></FONT>
        <a href="comparacion_cotizaciones_proveedores.php"><b>Comparacion Cotizaciones </a></FONT>
        <a href="buscar_pedidos_fabricando_proveed_todos.php?vendedor=<?php echo $_SESSION['usuario'] ?>">  Fabricando</a></FONT>
        <a href="fletes.php">  <td align = "center">  Fletes</a> </FONT>
        <a href="buscar_proveedores_old.php">Nueva Cotizacion</a> </FONT> 
        <a href="elegir_productos_proveedor.php">Productos Economicos</a> </FONT>                
     </div>
    </div>
</td>

        <td>
    <div class="dropdown" >
        <button class="dropbtn"><font color ="black" size="4px">Registros</font>
        <div class="dropdown-content">
            <center>
      <a class="add" href="../consultapanimport/registrodineropanimport.php"  target="_blank"><img width='100px' src="../panimport/imagen/panimport.png" alt="PanImport"></a>
        <a class="add" href="../consultaweblocal2/registrodineroruta51.php"  target="_blank"><img width='80px' src="../panimport/imagen/ruta51.png" alt="Ruta 51"></a>
        <a class="add" href="../consultaweblocal2/registrodinero.php" target="_blank" ><img width='144px' height='auto' src="../sevencorp/imagen/imgSevenCorp1.png" alt="SevenCorp"></a>
              
     </div>
    </div>
</td>





       <td>
    <div class="dropdown" >
       <a href="logout.php">    Salir</a>

           </div>

</td>
<?php 
$sql = "SELECT id_vendedor, nombre FROM tab_vendedores WHERE activo = 'SI' ORDER BY nombre ASC";
$result = $pdo_conn->query($sql);

if ($result->rowCount() > 0) {
    echo "<form method='get' action='clientes_vendedor.php'>"; // Cambiado a método GET
    echo "<label for='vendedor'>Selecciona un Vendedor:</label>";
    echo "<select name='id_vendedor' id='vendedor'>";

    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        echo "<option value='" . $row["id_vendedor"] . "'>" . $row["nombre"] . "</option>";
    }

    echo "</select>";
    echo "<input type='submit' value='Seleccionar'>";
    echo "</form>";
} else {
    echo "No se encontraron zonas.";
}
?>
<style type="text/css">

    .btn-6{

    justify-content: center;
  width: 150px;
  padding: 1px;
  border: 1px;
  margin-bottom: 1px;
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
    font-size: 2px;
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

<p><span class="encab"><a href="clientes_crear.php">Agregar Cliente</a></span></p>
  <table class="table table-bordered table-hover">  
  <thead>
  <tr class='th_color'>

    <tD   align="center" width='0.5%'>Cliente</tD>
    <tD  align="center" class='table-header' width='1%'>Direccion</tD>   
    <tD  align="center" class='table-header' width='0.01%'>Foto</tD>  
    <tD align="center"  class='table-header' width='1%'>Zona</tD> 
    <tD  align="center" class='table-header' width='0.1%'>Datos</tD>      
    <tD  align="center" class='table-header' width='0.8%'>Accion</tD>      
       <tD  align="center" class='table-header' width='0.8%'>Contacto</tD>

  </tr>
  </thead>

<?php   if (isset($_GET['id_vendedor'])) {?>
   <p><div> <FONT FACE="verdana" SIZE=2 COLOR="green" align="center"><h3>Reporte Clientes <?php echo $_SESSION['vendedor'] ?></h3> </div> </FONT>
<?php   } else { ?>
    <p><div> <FONT FACE="verdana" SIZE=2 COLOR="green" align="center"><h3>Reporte Clientes Todos</h3> </div> </FONT>
<?php    }?>

<form name='frmFilter' action='clientes_vendedor.php?id_vendedor=<?php echo htmlspecialchars($id_vendedor); ?>' method='post' class="filter-form">
    <div class="row justify-content-center mb-3">
        <div class="col-md-4">
            <div class="form-group">
                <label for="zona_filtro">Filtrar por Zona:</label>
                <select class="form-control" id="zona_filtro" name="zona_filtro" onchange="this.form.submit()">
                    <option value="">Todas las Zonas</option>
                    <?php foreach ($zonas_disponibles as $zona_val): ?>
                        <option value="<?php echo htmlspecialchars($zona_val); ?>" <?php if ($zona_filtro === $zona_val): ?>selected<?php endif; ?>>
                            <?php echo htmlspecialchars($zona_val); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>
</form>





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
 $sql = 'SELECT * FROM tab_clientes  WHERE  id_vendedor = :id_vendedor AND activo="SI"  and tipo <> "VENDEDOR"';
 if (!empty($zona_filtro)) {
    $sql .= ' AND zona = :zona_filtro';
 }
 $sql .= ' ORDER BY zona,nombres DESC ';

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
  $pagination_statement->bindValue(':id_vendedor', $id_vendedor, PDO::PARAM_INT);
  if (!empty($zona_filtro)) {
    $pagination_statement->bindValue(':zona_filtro', $zona_filtro, PDO::PARAM_STR);
  }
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
  $pdo_statement->bindValue(':id_vendedor', $id_vendedor, PDO::PARAM_INT);
  if (!empty($zona_filtro)) {
    $pdo_statement->bindValue(':zona_filtro', $zona_filtro, PDO::PARAM_STR);
  }
  $pdo_statement->execute();
  $resultados = $pdo_statement->fetchAll();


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
    foreach($resultados as $row3) {
      $valores_fecha_reg = explode('-', $row3['fecha_reg']);
      $fecha_reg=$row3['fecha_reg'];
      $datetime1 = date_create($fecha_reg);
      $datetime2 = date_create($fechaActual);
      $contador = date_diff($datetime1, $datetime2);
      $differenceFormat = '%a';
           $dias_pago= $contador->format($differenceFormat); 

?>
<?php 
$puntaje_compras=0;
$puntaje_pago=0;


     $imagen_cliente = 'imagen/' . $row3['cedula'] . '.jpg';
     if (file_exists($imagen_cliente)) {
         $foto = "<img height='150px' src='" . htmlspecialchars($imagen_cliente) . "'>";
     } else {
         $foto = "<img height='150px' src='imagen/imagen_no_disponible.jpg'>";
     }
 ?>
<?php 
if ($row3['dias_pago_cliente']>59 and $row3['dias_pago_cliente'] <> 0 ) {
$puntaje_pago=-200;
}elseif ($row3['dias_pago_cliente']>=50 and $row3['dias_pago_cliente'] <> 0 ){
$puntaje_pago=-100;
}elseif ($row3['dias_pago_cliente']>=45 and $row3['dias_pago_cliente'] <> 0 ){
$puntaje_pago=1;
}elseif ($row3['dias_pago_cliente']>=39 and $row3['dias_pago_cliente'] <> 0 ){
$puntaje_pago=100;
}elseif ($row3['dias_pago_cliente']>=31 and $row3['dias_pago_cliente'] <> 0 ){
$puntaje_pago=200;
}elseif (($row3['dias_pago_cliente']<=30 and $row3['dias_pago_cliente'] <> 0)  or ($row3['dias_pago_cliente']<>0 and $row3['dias_pago_cliente'] <=0)){  
$puntaje_pago=250;  
}else{
$puntaje_pago=0;
 } 

if ($row3['promedio_compras']<=100 and $puntaje_pago <> 0) {
$puntaje_compras=50;
}elseif ($row3['promedio_compras']<=120 and $puntaje_pago > 0){
$puntaje_compras=100;
}elseif ($row3['promedio_compras']<=150 and $puntaje_pago > 0){
$puntaje_compras=100;
}elseif ($row3['promedio_compras']<=200 and $puntaje_pago > 0){  
$puntaje_compras=200;  
}elseif ($row3['promedio_compras']<=250 and $puntaje_pago > 0){
$puntaje_compras=250;
}elseif ($row3['promedio_compras']>=251 and $puntaje_pago > 0){
$puntaje_compras=300;

}
//echo $row3['dias_pago_cliente'];
//echo $puntaje_compras;
//echo $puntaje_pago;

     $imagen_cliente_2 = 'imagen/' . $row2['cedula'] . '.jpg';
     if (file_exists($imagen_cliente_2)) {
         $foto = "<img height='150px' src='" . htmlspecialchars($imagen_cliente_2) . "'>";
     } else {
         $foto = "<img height='150px' src='imagen/imagen_no_disponible.jpg'>";
     }
?>
<center>
  <tr class='img'>
    <td  class="img">
        <B> <font size="1px" face="verdana" color="black" align = "center"><?php echo $row2['nombres']; ?></B><br><?php echo"Sr(a)"; ?><?php echo" "; ?><?php echo $row2['apellidos']; ?><font size="1px" face="verdana" color="black" align = "center"><br><?php echo $row2['cedula']; ?><br><?php echo $row2['direccion']; ?><br> 
              <B> <font size="1px" face="verdana" color="black" align = "center">Telefono: <?php echo $row2['celular']; ?>  
  <a id="volver" href="<?php echo $row3['direcciongooglemap'];?>"   ><font size="1px" face="verdana" color="black" align = "center"><?php echo "Ver Direccion";    ?> </a>
<br><font size="1px" face="verdana" color="black" align = "center"><?php echo "Cliente Visitado"; ?><?php echo " "; ?><font size="1px" face="verdana" color="red" align = "center"> <?php echo $row2['visitado']; ?>





        <td align="left"> 
<?php     
      if ($puntaje_pago+$puntaje_compras>=600 and $puntaje_pago  <> 0 and $puntaje_compras <> 0) {?>
</a><font size="1px" face="verdana" color="black" align = "center">Credito:<b> <font size="1px" face="verdana" color="black" align = "center"> <?php        echo "Excepcional"; ?>
<?php }elseif ($puntaje_pago+$puntaje_compras<=200 and $puntaje_pago  <> 0  and $puntaje_compras  <> 0  ) {?>
</a><font size="1px" face="verdana" color="black" align = "center">Credito:<b> <font size="1px" face="verdana" color="black" align = "center"> <?php        echo "Desfavorable"; ?>
<?php }elseif ($puntaje_pago+$puntaje_compras<=300 and $puntaje_pago <> 0   and $puntaje_compras  <> 0) {?>
</a><font size="1px" face="verdana" color="black" align = "center">Credito:<b> <font size="1px" face="verdana" color="black" align = "center"> <?php        echo "Regular"; ?>
<?php }elseif ($puntaje_pago+$puntaje_compras<=449 and $puntaje_pago <> 0   and $puntaje_compras  <> 0) {?>
</a><font size="1px" face="verdana" color="black" align = "center">Credito:<b> <font size="1px" face="verdana" color="black" align = "center"> <?php        echo "Regular"; ?>
<?php }elseif ($puntaje_pago+$puntaje_compras<=500 and $puntaje_pago <> 0  and $puntaje_compras <> 0) {?>
</a><font size="1px" face="verdana" color="black" align = "center">Credito:<b> <font size="1px" face="verdana" color="black" align = "center"> <?php        echo "Bueno"; ?>
<?php }elseif ($puntaje_pago+$puntaje_compras<=600 and $puntaje_pago  <> 0  and $puntaje_compras  <> 0) {?>
</a><font size="1px" face="verdana" color="black" align = "center">Credito:<b> <font size="1px" face="verdana" color="black" align = "center"> <?php        echo "Muy Bueno"; ?>
<?php }elseif ($puntaje_pago+$puntaje_compras < 0 ) {?>
</a><font size="1px" face="verdana" color="black" align = "center">Credito:<b> <font size="1px" face="verdana" color="black" align = "center"> <?php        echo "Muy Desfavorable"; ?>
<?php }else{?>
</a><font size="1px" face="verdana" color="black" align = "center">Credito:<b> <font size="1px" face="verdana" color="black" align = "center"> <?php        echo "Sin Pagos"; ?>
<?php } ?>
<br><font size="1px" face="verdana" color="black" align = "center"><?php echo "ACCESO WEB"; ?><br><font size="1px" face="verdana" color="red" align = "center"> <?php echo $row2['usuario']; ?><br><?php echo $row2['clave']; ?>


        


   <!-- <br><?php echo " Puntaje de Credito"; echo " "; echo $puntaje_compras+$puntaje_pago; ?>
    <br><?php echo " Puntaje Compras"; echo " "; echo $puntaje_compras; ?>
    <br><?php echo " Puntaje Pagos"; echo " "; echo $puntaje_pago; ?>
    <br><?php echo " Promedio dias Pago"; echo " "; echo number_format($row3['dias_pago_cliente'],0);?>-->


<font size="1px" face="verdana" color="lighskyblue" align = "center"><br>Mayor Retraso: <?php echo number_format($row3['dias_pago_cliente_atrasado'],0); ?><?php echo " " ?>Dias
</a><font size="1px" face="verdana" color="lighskyblue" align = "center"><br>Promedio Pago: <?php        echo number_format($row3['dias_pago_cliente'],0); ?><?php        echo " " ?>Dias 
</a><font size="1px" face="verdana" color="lighskyblue" align = "center"><br>Promedio Compras: <?php        echo number_format($row3['promedio_compras'],0); ?><?php echo " " ?><?php echo "$" ?>

<br>
<button type="button" class="btn-toggle-activo" data-id="<?php echo $row2['id_cliente']; ?>" data-activo="<?php echo $row2['activo']; ?>" style="font-size:10px; padding:3px 10px; border-radius:12px; font-weight:700; cursor:pointer; border:none; color:#fff; background-color:<?php echo ($row2['activo']=='SI') ? '#10b981' : '#6b7280'; ?>;">
  <?php echo ($row2['activo']=='SI') ? '&#10003; SI' : '&#10007; NO'; ?>
</button>

     <br>  <font size="1px" face="verdana" color="black" align = "center"><?php echo $dias_pago; ?><?php echo " " ?><font size="1px" face="verdana" color="BLACK" align = "center"><?php echo ""; ?><?php echo "Dias sin Comprar: "; ?>  <br> <?php echo "Tipo: "; ?> <font size="1px" face="verdana" color="black" align = "center"><?php echo $row2['tipo']; ?><br> <font size="1px" face="verdana" color="black" align = "center">

</td>

  <td>
    <div class="caja">
      <?php if (isset($foto)) {?>
<br></a><font size="1px" face="verdana" color="black" align = "center"><b> <font size="1px" face="verdana" color="black" align = "center"> <?php  echo $foto;  ?>
    <?php  }else{ ?>
    <br></a><font size="1px" face="verdana" color="black" align = "center"><b> <font size="1px" face="verdana" color="black" align = "center"> <?php  echo " ";  ?>
    <?php  } ?>
</div>
  </td>
  <td>
<br></a><font size="1px" face="verdana" color="black" align = "center"><b> <font size="1px" face="verdana" color="black" align = "center"> <?php  echo $row2['zona'];  ?>

  </td>



<td>
  
<a href="clientes_editar_todos.php?
id_cliente=<?php echo $row2 ['id_cliente'] ?>& 
nombres=<?php    echo $row2 ['nombres'] ?>& 
cedula=<?php echo $row2 ['cedula'] ?>& 
zona=<?php echo $row2 ['zona'] ?>& 
direccion=<?php echo $row2  ['direccion'] ?>& 
redsocial=<?php echo $row2  ['redsocial'] ?>& 
telefono=<?php echo $row2 ['telefono'] ?>&
&zona=<?php    echo $row2['zona'] ?>&
tipo=<?php    echo $row2['tipo'] ?>
activo=<?php    echo $row2['activo'] ?>
vendedor=<?php echo $row2 ['vendedor'] ?>&
nombre=<?php echo $row2 ['vendedor'] ?>&
celular=<?php echo $row2  ['celular'] ?>    "> <font  face="verdana" color="black" align = "center">Editar</a><br>

     <font size="1px" face="verdana" color="black" align = "center"><div style="text-align: center; background-color: lightyellow; color: red;">
<a href="historial_pago_cliente.php?
id_cliente=<?php echo $row2 ['id_cliente'] ?>& 
nombres=<?php    echo $row2 ['nombres'] ?>& 
cedula=<?php echo $row2 ['cedula'] ?>& 
zona=<?php echo $row2 ['zona'] ?>& 
direccion=<?php echo $row2  ['direccion'] ?>& 
telefono=<?php echo $row2 ['telefono'] ?>& 
nombre=<?php echo $row2 ['vendedor'] ?>&
celular=<?php echo $row2  ['celular'] ?>    "> <font size="2px" face="verdana" color="black" align = "center">Historia</a><br>

 <font size="1px" face="verdana" color="black" align = "center"><div style="text-align: center; background-color:lightblue ; color: red;">
<a href="buscar_facturas_pendientes.php?id_cliente=<?php echo $row2 ['id_cliente'] ?>&nombres=<?php echo $row2 ['nombres'] ?>&cedula=<?php echo $row2 ['cedula'] ?>&zona=<?php echo $row2  ['zona'] ?>&id_vendedor=<?php echo $row2  ['id_vendedor'] ?>&vendedor=<?php echo $row2['vendedor'] ?>&direccion=<?php echo $row2  ['direccion'] ?>&telefono=<?php echo $row2  ['telefono'] ?>&nombre=<?php echo $row2 ['vendedor'] ?>&celular=<?php echo $row2 ['celular'] ?>    "> <font size="2px" face="verdana" color="black" align = "center">Pendientes</a>
   <br> <div class="menu">     <a href="cliente_visitar_oficina.php?
id_cliente=<?php echo $row2['id_cliente'] ?>&
nombres=<?php echo $row2['nombres'] ?>&
usuario=<?php echo $row2['usuario'] ?>&
id_vendedor=<?php echo $row2['id_vendedor'] ?>&
nombre=<?php echo $row2['vendedor'] ?>&
nombres=<?php echo $row2['nombres'] ?>&
direccion=<?php echo $row2['direccion'] ?>&
telefono=<?php echo $row2  ['telefono'] ?>&
celular=<?php echo $row2  ['celular'] ?>&
rif=<?php echo $row2['cedula'] ?>&
direcciongooglemap=<?php echo $row2['direcciongooglemap'] ?>&
zona=<?php echo $row2['zona'] ?>&
vendedor=<?php echo $row2['vendedor'] ?>& 
nombre=<?php echo $row2['vendedor'] ?> "> <font size="2px" face="verdana" color="black" align = "center">Visitar</a>

      <a  href="visita_hecha_cliente.php?
      vendedor=<?php echo $row2['vendedor']; ?>&
      id_vendedor=<?php echo $row2['id_vendedor']; ?>& 
      cedula=<?php echo $row2['cedula']; ?>& 
      direccion=<?php echo $row2['direccion']; ?>& 
      nombres=<?php echo $row2['nombres']; ?>&
      id_cliente=<?php echo $row2['id_cliente'] ;?>&     
      nombre=<?php echo $row2['vendedor']; ?>& 
      celular=<?php echo $row2['celular']; ?>& 
      panimport=<?php echo "NO"; ?>&       
      fecha_reg=<?php echo $row2['fecha_reg']; ?>" id="Imprimir"><font size="2px" face="verdana" color="black" align = "center">Visitado</a> 
<td>
    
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
celular=<?php echo $row2['celular'] ?>            "> <font size="2px" face="verdana" color="red" align = "center">Facturar/Nuevo</a><br>

 <font size="1px" face="verdana" color="black" align = "center"><div style="text-align: center; background-color:lightyellow ; color: red;">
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
celular=<?php echo $row2['celular'] ?>            "> <font size="2px" face="verdana" color="red" align = "center">Oferta/Dia</a><br>
  <div style="text-align: center; background-color: lightyellow; color: red;">
<a href="reporte_facturas_clientes.php?
id_cliente=<?php echo $row2['id_cliente'] ?>& 
nombres=<?php    echo $row2['nombres'] ?>& 
cedula=<?php echo $row2['cedula'] ?>& 
zona=<?php echo $row2['zona'] ?>&
id_vendedor=<?php echo $row2  ['id_vendedor'] ?>&
vendedor=<?php echo $row2['vendedor'] ?>& 
direccion=<?php echo $row2  ['direccion'] ?>& 
telefono=<?php echo $row2 ['telefono'] ?>& 
nombre=<?php echo $row2 ['vendedor'] ?>&
celular=<?php echo $row2  ['celular'] ?>    "> <font size="2px" face="verdana" color="black" align = "center">Estado/Cuenta</a><br> 



  <td align = "center" >
<?php 
// 1. Define el mensaje con un tono amable, enfocado en el feedback y el apoyo.
$mensaje_feedback = '¡Hola, estimado amigo %s %s! 👋

Desde la gerencia de ventas de ONE4CARS, le enviamos un cordial saludo. Estamos profundamente agradecidos por su confianza y por ser un aliado clave en su zona.

Sabemos que la calidad es lo primero en su negocio, y queremos asegurarle que nuestra marca ONE4CARS está comprometida a respaldarle. Nuestros productos (Filtros, Rodamientos, Bujías, Poleas, etc.) están diseñados para ser su mejor argumento de venta.

Su opinión es muy importante para nosotros. ¿Cómo ha sido el *feedback* de sus clientes con nuestros productos? ¿Hay algo en lo que podamos mejorar o ayudarle a crecer?

Para simplificar su gestión y sus pedidos, recuerde que tiene acceso exclusivo a nuestro portal de comercios:
🔗 https://one4cars.com/mayoristas
🔑 LOGIN: %s
🔒 PASSWORD: %s

Allí encontrará los listados de precios actualizados, herramientas para pedidos, facturas y más. Queremos que sepa que no solo le vendemos repuestos, **somos su socio estratégico**.

¡Estamos listos para escucharle y ayudarle a que su negocio siga avanzando! Un fuerte abrazo y mucho éxito. 💪

Atentamente,
El equipo ONE4CARS';

// 2. Inserta las variables PHP en el mensaje base (asegúrate de que los marcadores coincidan).
$mensaje_formateado_feedback = sprintf(
    $mensaje_feedback,
    $row2['nombres'],   // %s 1: Nombres
    $row2['apellidos'], // %s 2: Apellidos
    $row2['usuario'],   // %s 3: Usuario
    $row2['clave']      // %s 4: Clave
);

// 3. Codifica el mensaje completo para la URL de WhatsApp.
$url_whatsapp_feedback = 'https://api.whatsapp.com/send?phone=' . $row2['celular'] . '&text=' . urlencode($mensaje_formateado_feedback);
?>

<a href="<?php echo $url_whatsapp_feedback; ?>" target="_blank">
    <font size="2px" face="verdana" color="black" align="center">Feedback</font>
</a><br>
<?php if ($row2['vendedor']=="OFICINA") {?>


<a href="https://api.whatsapp.com/send?phone=<?php echo $row2['celular'];?>&text=¡Hola, <?php echo $row2['nombres'];?>! 

Desde ONE4CARS, queremos fortalecer nuestra relación con su negocio, <?php echo " ";?> <?php echo $row2['apellidos'];?>.<?php echo " ";?>  Queremos expresar nuestro sincero agradecimiento por el excelente trato que recibimos durante la visita de nuestro Gerente de Ventas a su tienda. <?php echo " ";?> Su amabilidad habla muy bien de usted y de su local. <?php echo " ";?> 

Por recomendación de Nuestro Gerente, tenemos la intencion en ONE4CARS de impulsar su oferta.<?php echo " ";?>  Somos la fuente principal en Venezuela de la marca ONE4CARS, fabricados con materiales de calidad como Filtros, Rodamientos, Bujías Correas y Poleas, Puntas de Tripoide, Tapas de Radiador y Suspension, y aplicaciones para los vehiculos que mas unidades representan en nuestro pais. <?php echo " ";?>

Acceda a nuestro portal exclusivo para comercios y optimice sus pedidos: https://one4cars.com/
 **LOGIN:** <?php echo $row2['usuario'];?>
 **PASSWORD:** <?php echo $row2['clave'];?>

Encontrará precios actualizados, gestión de facturas y herramientas para mantener su inventario. ONE4CARS le ofrece la mejor Oferta en garantía, precio y calidad.

<?php echo " ";?>¿Comentarios sobre la plataforma? ¡Los valoramos! Queremos ser su mejor aliado comercial.

<?php echo " ";?>Un abrazo y mucho éxito.

<?php echo " ";?> El equipo de ONE4CARS" target="_blank" ><font size="2px" face="verdana" color="black" align = "center" >Contacto/OFICINA</a><br>



<?php } else {?>
<?php 
// 1. Define el mensaje base con saltos de línea (\n\n) para simular párrafos 
//    y marcadores (%s) para las variables. Se usa el mensaje ORIGINAL.
$mensaje_base_original = 'SALUDOS amigo %s. Estimado, %s.

Recibe un cordial saludo de la gerencia de ventas de ONE4CARS. Estamos muy contentos de poder formar parte de sus proveedores. Nuestro Representante en la zona lo aprecia mucho como cliente.

Nuestro vendedor es %s, y en reiteradas oportunidades nos ha recomendado que nuestro producto debería estar siempre en su apreciado negocio.

Queremos expresarle que somos la fuente principal en el país como distribuidores exclusivos de la marca ONE4CARS, que distribuye Filtros de Aceite, Filtros de Gasolina, Rodamientos de Rueda, Bujías, Correas Micro V, Tapas de Radiador, Poleas, entre otros productos.

Queremos invitarlo a accesar a nuestro portal web https://one4cars.com/mayoristas , e ingresar al Área Comercios con su:
LOGIN: %s
PASSWORD: %s

Allí podrás hacer tus pedidos, encontrarás los listados de Precio, tus Facturas Pendientes, Historial de Facturas y estadísticas muy útiles. Te invito a revisar y actualizar tu inventario con nuestros productos, que en cuanto a Garantía, Precio y Calidad, Tenemos la mejor Oferta.

Cualquier comentario acerca de la plataforma será bien recibido. Estamos muy contentos de contar con usted como aliado comercial. Un abrazo y Éxitos.';

// 2. Inserta las variables PHP en el mensaje base (Nota: Se usan los marcadores en el orden que aparecen).
$mensaje_formateado_original = sprintf(
    $mensaje_base_original,
    $row2['nombres'], // %s 1: Nombres
    $row2['apellidos'], // %s 2: Apellidos
    $row2['vendedor'], // %s 3: Vendedor
    $row2['usuario'], // %s 4: Usuario
    $row2['clave'] // %s 5: Clave
);

// 3. Codifica el mensaje completo para la URL de WhatsApp.
$url_whatsapp = 'https://api.whatsapp.com/send?phone=' . $row2['celular'] . '&text=' . urlencode($mensaje_formateado_original);
?>

<a href="<?php echo $url_whatsapp; ?>" target="_blank">
    <font size="2px" face="verdana" color="black" align="center">Contacto_Ventas</font>
</a><br> 

<?php }  ?>

  


<?php 
// 1. Define el mensaje base con saltos de línea (\n\n) para simular párrafos 
//    y marcadores (%s) para las variables.
$mensaje_base = '¡Hola, %s! Desde ONE4CARS, queremos fortalecer nuestra relación con su negocio, Estimada %s.

Queremos expresar nuestro sincero agradecimiento por el excelente trato que recibimos durante la visita de nuestro Gerente de Ventas a su tienda. Su amabilidad habla muy bien de usted y de su local. Por recomendación de Nuestro Gerente, tenemos la intención en ONE4CARS de impulsar su oferta. Somos la fuente principal en Venezuela de la marca ONE4CARS, fabricados con materiales de calidad como Filtros de Aceite y Gasolina, Rodamientos, Bujías Correas y Poleas, Puntas de Tripoide, Tapas de Radiador y Suspension, y aplicaciones para los vehículos que mas unidades representan en nuestro pais.

Acceda a nuestro portal exclusivo para comercios y optimice sus pedidos: https://one4cars.com/mayoristas
LOGIN: %s
PASSWORD: %s

Allí Encontrará precios actualizados, gestión de facturas y herramientas para mantener su inventario. ONE4CARS le ofrece la mejor Oferta en garantía, precio y calidad. ¿Comentarios sobre la plataforma? ¡Los valoramos! Queremos ser su mejor aliado comercial.

Ademas hemos creado una herramienta exclusiva para ti: una página web personalizada para tu negocio. Con ella, podrás compartir fácilmente tus productos con clientes y recibir pedidos directos por WhatsApp, ¡todo desde el siguiente enlace!

https://www.one4cars.com/%s

Esta página promociona los productos que ya nos has comprado y muestra tu ubicación exacta en Google Maps, tu contacto Whatsapp, la foto de tu comércio y tu red social instagram. Está lista para que la uses y la compartas a través de un codigo QR exclusivo que te proporcionamos en el enlace. Un abrazo y mucho éxito de parte del equipo de ONE4CARS';

// 2. Inserta las variables PHP en el mensaje base.
$mensaje_formateado = sprintf(
    $mensaje_base,
    $row2['nombres'],
    $row2['apellidos'],
    $row2['usuario'],
    $row2['clave'],
    $row2['usuario']
);

// 3. Codifica el mensaje completo para la URL de WhatsApp.
$url_whatsapp = 'https://api.whatsapp.com/send?phone=' . $row2['celular'] . '&text=' . urlencode($mensaje_formateado);
?>

<a href="<?php echo $url_whatsapp; ?>" target="_blank">
    <font size="2px" face="verdana" color="black" align="center">Contacto Visita</font>
 



       <a href="cliente_visitado_vendedor.php?id_cliente=<?php echo $row2['id_cliente'] ?>&usuario=<?php echo $row2['usuario'] ?>&id_vendedor=<?php echo $row2  ['id_vendedor'] ?>&id_cliente=<?php echo $row2  ['id_cliente'] ?>&
nombres=<?php echo $row2['nombres'] ?>& 
vendedor=<?php echo $row2['vendedor'] ?>& 
nombre=<?php echo $row2['vendedor'] ?> "><font size="2px" face="verdana" color="black" align = "center">VisitaxVendedor</a>

       <a href="cliente_visitado_por_otro_vendedor.php?id_cliente=<?php echo $row2['id_cliente'] ?>&usuario=<?php echo $row2['usuario'] ?>&id_vendedor=<?php echo $row2  ['id_vendedor'] ?>&id_cliente=<?php echo $row2  ['id_cliente'] ?>&
nombres=<?php echo $row2['nombres'] ?>& 
vendedor=<?php echo $row2['vendedor'] ?>& 
nombre=<?php echo $row2['vendedor'] ?> "><font size="2px" face="verdana" color="black" align = "center">VisitaxOtro</a>


  <br>
       <a href="cliente_visitado_oficina.php?id_cliente=<?php echo $row2['id_cliente'] ?>&usuario=<?php echo $row2['usuario'] ?>&id_vendedor=<?php echo $row2  ['id_vendedor'] ?>&id_cliente=<?php echo $row2  ['id_cliente'] ?>&
nombres=<?php echo $row2['nombres'] ?>& 
vendedor=<?php echo $row2['vendedor'] ?>& 
nombre=<?php echo $row2['vendedor'] ?> "><font size="2px" face="verdana" color="black" align = "center">VisitadoxOficina</a>






</tr>

<?php }}  }} ?>










  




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

  $valores_fecha_reg = explode('-', $row['fecha_reg']);
  $fecha_reg=$valores_fecha_reg[2]."-".$valores_fecha_reg[1]."-".$valores_fecha_reg[0];
  $nombre=$row['vendedor'];
  $total_comision_linea=$row['comision_cliente_nuevo']+$row['comision_por_despacho']+$row  ['comision'];
  $total_por_cobrar_panimport=$total_por_cobrar_panimport+$row['total_desc'];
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

<script>
$(document).ready(function(){
    $('.btn-toggle-activo').on('click', function(){
        var btn = $(this);
        var id_cliente = btn.data('id');
        var estado_actual = btn.data('activo');
        var nuevo_estado = (estado_actual === 'SI') ? 'NO' : 'SI';

        btn.prop('disabled', true).html('...');

        $.ajax({
            url: 'logica/actualizar_estado_cliente.php',
            type: 'POST',
            data: { id_cliente: id_cliente, activo: nuevo_estado },
            dataType: 'json',
            success: function(response){
                if(response.success){
                    btn.data('activo', nuevo_estado);
                    var icono = (nuevo_estado === 'SI') ? '&#10003; SI' : '&#10007; NO';
                    btn.html(icono);
                    btn.css('background-color', (nuevo_estado === 'SI') ? '#10b981' : '#6b7280');
                } else {
                    $.alert({title:'Error', content:'No se pudo actualizar: '+response.message, type:'red'});
                    var icono = (estado_actual === 'SI') ? '&#10003; SI' : '&#10007; NO';
                    btn.html(icono);
                }
            },
            error: function(){
                $.alert({title:'Error', content:'Falla de conexion al actualizar.', type:'red'});
                var icono = (estado_actual === 'SI') ? '&#10003; SI' : '&#10007; NO';
                btn.html(icono);
            },
            complete: function(){
                btn.prop('disabled', false);
            }
        });
    });
});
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
