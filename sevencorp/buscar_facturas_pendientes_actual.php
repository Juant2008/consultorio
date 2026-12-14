<?php
session_start();
define("NRO_REGISTROS", 200);
require_once('coneccion/conexion.php');

// Si se cerro la sesión por otro lado
$definido = isset($_SESSION['usuario']);
date_default_timezone_set("America/caracas");
// No está definido la variable
if ($definido == false) {
    header("Location:error1.php");
    exit();
}

$calculated_total = 0;

function obtenerDolaroficial()
{
    $url = "https://ve.dolarapi.com/v1/dolares/oficial";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);
    $data = json_decode($response, true);
    if ($data === null) {
        return "Error al decodificar la respuesta JSON";
    }
    return $data['promedio'];
}

$_SESSION['porcentaje'] = $_SESSION['porcentaje'] ?? 1;
$dolaroficial = obtenerDolaroficial();

function obtenerDolarParalelo()
{
    $url = "https://ve.dolarapi.com/v1/dolares/paralelo";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);
    $data = json_decode($response, true);
    if ($data === null) {
        return "Error al decodificar la respuesta JSON";
    }
    return $data['promedio'];
}

if (isset($_GET['id_cliente'])) {
    $id_cliente = $_GET['id_cliente'];
    $_SESSION['id_cliente'] = $_GET['id_cliente'];
    $_SESSION['vendedor'] = $_GET['vendedor'];
    $tipo = $_SESSION['tipo'];

    $sql2 = 'SELECT * FROM tab_clientes WHERE (id_cliente = "' . $id_cliente . '")';
    $query2 = $pdo_conn->prepare($sql2);
    $query2->execute();
    $results = $query2->fetchAll(PDO::FETCH_OBJ);

    if ($query2->rowCount() > 0) {
        foreach ($results as $result) {
            $_SESSION['vendedor'] = $result->vendedor;
            $_SESSION['celular'] = $result->celular;
            $_SESSION['cedula'] = $result->cedula;
            $_SESSION['nombres'] = $result->nombres;
            $_SESSION['direccion'] = $result->direccion;
            $_SESSION['nombre'] = $result->vendedor;
            $_SESSION['nombres'] = $result->nombres;

        }
    }
}
$nombres = $_SESSION['nombres'];
$nombre = $_SESSION['nombre'];
$celular = $_SESSION['celular'];
$cedula = $_SESSION['cedula'];
$id_cliente = $_SESSION['id_cliente'];
$vendedor = $_SESSION['vendedor'];
$direccion = $_SESSION['direccion'];

$sql3 = 'update tab_facturas as a  inner join tab_clientes as b on a.id_cliente=b.id_cliente set a.id_vendedor = a.id_vendedor   where  a.vendedor = b.vendedor ';
$query2 = $pdo_conn->prepare($sql3);
$query2->execute();

$dolarParalelo = obtenerDolarParalelo();
$diferencia = 0;
if ($dolarParalelo != 0) {
    $diferencia = number_format((1 - ($dolaroficial / $dolarParalelo)) * 100, 2);
}
$_SESSION['dolaroficial'] = $dolaroficial;

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>SevenCorp - Facturas Pendientes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="fonts/style.css">
    <link rel="shortcut icon" href="imagen/avatar.png" />
    <link rel="stylesheet" type="text/css" href="css/jquery-confirm.css" />
    <style>
        :root {
            --primary-color: #005f73;
            --secondary-color: #0a9396;
            --accent-color: #ee9b00;
            --background-color: #f8f9fa;
            --text-color: #343a40;
            --light-grey: #e9ecef;
            --white: #ffffff;
            --danger-color: #9b2226;
            --success-color: #2a9d8f;
            --warning-color: #fca311;
            --font-family-sans-serif: "Poppins", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }

        body {
            font-family: var(--font-family-sans-serif);
            background-color: var(--background-color);
            color: var(--text-color);
        }

        .navbar {
            background-color: var(--white) !important;
            box-shadow: 0 2px 4px rgba(0,0,0,.05);
            border-bottom: 1px solid var(--light-grey);
        }

        .img-logo {
            width: 140px;
        }

        .main-container {
            padding: 1rem 1.5rem;
        }

        .client-info {
            background-color: var(--white);
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 6px rgba(0,0,0,.05);
        }

        .client-info p {
            margin-bottom: 0.5rem;
        }

        .client-info strong {
            color: var(--primary-color);
        }

        .table-responsive {
            background-color: var(--white);
            padding: 1rem;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,.05);
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.875rem;
        }

        .table th, .table td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid var(--light-grey);
            vertical-align: middle;
        }

        .table th {
            background-color: var(--background-color);
            font-weight: 600;
            color: var(--primary-color);
            white-space: nowrap;
        }

        tbody tr:hover {
            background-color: #f1f3f5;
        }

        .btn-sm {
            padding: 0.375rem 0.75rem;
            font-size: 0.875rem;
        }

        .highlight-red { color: var(--danger-color); font-weight: bold; }

        .status-badge {
            padding: 0.35em 0.65em;
            font-size: 75%;
            font-weight: 700;
            line-height: 1;
            color: #fff;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
            border-radius: 50rem;
        }

        .status-paid { background-color: var(--success-color); }
        .status-pending { background-color: var(--warning-color); color: var(--text-color);}
        .status-overdue { background-color: var(--danger-color); }

        .ecommerce-menu {
            background-color: var(--primary-color);
            padding: 5px 0;
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
            z-index: 1000;
        }

        .ecommerce-dropdown .ecommerce-dropbtn {
            background-color: transparent;
            color: white;
            padding: 8px 15px;
            font-size: 14px;
            border: none;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .ecommerce-dropdown:hover .ecommerce-dropbtn {
            background-color: var(--secondary-color);
        }

        .ecommerce-dropdown-content {
            display: none;
            position: absolute;
            background-color: #f9f9f9;
            min-width: 200px;
            box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.2);
            z-index: 1001;
            border-radius: 0 0 6px 6px;
        }

        .ecommerce-dropdown-content a {
            color: black;
            padding: 12px 16px;
            text-decoration: none;
            display: block;
            font-size: 14px;
        }

        .ecommerce-dropdown-content a:hover { background-color: #f1f1f1; }
        .ecommerce-dropdown:hover .ecommerce-dropdown-content { display: block; }

        .ecommerce-logout a {
            padding: 8px 15px;
            text-decoration: none;
            color: var(--accent-color);
            font-weight: bold;
        }

        h1 {
            color: var(--primary-color);
            font-size: 1.75rem;
            margin-bottom: 1rem;
            font-weight: 600;
        }
        
        .btn-page {
            border: 1px solid #ccc;
            padding: 5px 10px;
            margin: 0 2px;
            cursor: pointer;
            background-color: #fff;
        }
        .btn-page.current {
            background-color: var(--primary-color);
            color: #fff;
            border-color: var(--primary-color);
        }

        /* Estilos para los botones dentro de los menús desplegables de la columna Acciones */
        .table td .dropdown-menu a {
            width: 150px; /* Tamaño uniforme para todos los links en los dropdowns */
            text-align: center;
            margin: 2px auto; /* Centrar y separar un poco */
        }

        .button-style {
            padding: 0.375rem 0.5rem;
            font-size: 0.75rem;
            line-height: 1;
            border-radius: 4px;
            text-align: center;
            text-decoration: none;
            display: inline-block;
            transition: background-color 0.2s;
        }
        .button-green {
            background-color: var(--success-color);
            color: var(--white);
            border: 1px solid var(--success-color);
        }
        .button-green:hover {
            background-color: #248b7e;
            color: var(--white);
        }
        .button-blue {
            background-color: var(--primary-color);
            color: var(--white);
            border: 1px solid var(--primary-color);
        }
        .button-blue:hover {
            background-color: #004d60;
            color: var(--white);
        }
        .button-link-red {
            background-color: var(--danger-color);
            color: var(--white);
            border: 1px solid var(--danger-color);
        }
        .button-link-red:hover {
            background-color: #7b1c20;
            color: var(--white);
        }
        .button-link-orange {
            background-color: var(--warning-color);
            color: var(--text-color);
            border: 1px solid var(--warning-color);
        }
        .button-link-orange:hover {
            background-color: #e59300;
            color: var(--white);
        }
        .ancho-fijo {
            /* Se ha reemplazado por .table td .dropdown-menu a para un mejor control de Bootstrap */
            width: 100%;
        }
        
        /* --- ESTILOS PARA DAR COLOR A LOS MENÚS INTERNOS --- */
        
        /* Factura (Primary/Azul) */
        .dropdown-menu-primary .dropdown-item {
            color: var(--primary-color); /* Texto por defecto azul */
        }
        .dropdown-menu-primary .dropdown-item:hover,
        .dropdown-menu-primary .dropdown-item:focus {
            background-color: var(--primary-color); /* Fondo azul al pasar el ratón */
            color: var(--white) !important; /* Texto blanco al pasar el ratón */
        }
        /* Asegurar que los botones con estilo custom mantengan sus colores en Factura */
        .dropdown-menu-primary .button-style {
            color: var(--white) !important; 
        }

        /* Pagos (Success/Verde) */
        .dropdown-menu-success .dropdown-item {
            color: var(--success-color); /* Texto por defecto verde */
        }
        .dropdown-menu-success .dropdown-item:hover,
        .dropdown-menu-success .dropdown-item:focus {
            background-color: var(--success-color); /* Fondo verde al pasar el ratón */
            color: var(--white) !important; /* Texto blanco al pasar el ratón */
        }

        /* Mensajes (Info/Azul Claro) */
        .dropdown-menu-info .dropdown-item {
            color: var(--secondary-color); /* Texto por defecto azul claro/cyan */
        }
        .dropdown-menu-info .dropdown-item:hover,
        .dropdown-menu-info .dropdown-item:focus {
            background-color: var(--secondary-color); /* Fondo azul claro/cyan al pasar el ratón */
            color: var(--white) !important; /* Texto blanco al pasar el ratón */
        }

        /* + Acciones (Warning/Naranja) */
        .dropdown-menu-warning .dropdown-item {
            color: var(--accent-color); /* Texto por defecto naranja */
        }
        .dropdown-menu-warning .dropdown-item:hover,
        .dropdown-menu-warning .dropdown-item:focus {
            background-color: var(--accent-color); /* Fondo naranja al pasar el ratón */
            color: var(--text-color) !important; /* Texto oscuro al pasar el ratón */
        }
        
        /* --- FIN ESTILOS PARA DAR COLOR A LOS MENÚS INTERNOS --- */


        @media print {
            body { background-color: var(--white); }
            .no-print { display: none !important; }
            .main-container, .client-info, .table-responsive {
                box-shadow: none;
                border: none;
                padding: 0;
                margin: 0;
            }
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg no-print">
        <div class="container-fluid">
            <a class="navbar-brand" href="../panimport/buscar_clientes.php">
                <img src='../sevencorp/imagen/imgvenezon1.png' alt="SevenCorp Logo" class="img-logo">
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
                <ul class="navbar-nav align-items-center">
                    <li class="nav-item"><a class="nav-link" href="panel.php">Menú Principal</a></li>
                    <li class="nav-item"><a class="nav-link" href="panel.php">Volver al Panel</a></li>
                    <li class="nav-item"><a class="nav-link" href="#" onclick="window.print()">Imprimir</a></li>
                    <li class="nav-item">
                        <span class="navbar-text small ms-3">
                            <?php echo "Dolar Oficial: $" . htmlspecialchars($dolaroficial) . " / Paralelo: $" . htmlspecialchars($dolarParalelo) . " (" . htmlspecialchars($diferencia) . "%)"; ?>
                        </span>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="ecommerce-menu no-print">
        <div class="ecommerce-dropdown">
            <button class="ecommerce-dropbtn">Ventas</button>
            <div class="ecommerce-dropdown-content">
                <a href="buscar_clientes.php">Ventas</a>
                <a href="facturas.php">Facturas</a>
                <a href="dashboard_ventas.php">Dashboard Ventas</a>            
                <a href="actualiza_cantidad_despachada.php">Actualiza Despacho</a>            
                <a href="pedido_accion.php">Pedidos</a>
                <a href="devoluciones_sin_entregar.php">Devoluciones Pendientes</a>
                <a href="devoluciones_entregadas.php">Devoluciones Completadas</a>
                <a href="reporte_devoluciones_productos.php">Reporte Total Devoluciones</a>
            </div>
        </div>

        <div class="ecommerce-dropdown">
            <button class="ecommerce-dropbtn">Clientes</button>
            <div class="ecommerce-dropdown-content">
                <a href="crm_visitas.php">CRM Clientes</a>
                <a href="dashboard_clientes.php">Dashboard Clientes</a>            
                <a href="clientes_nuevos.php" >Nuevos Clientes</a>
                <a href="buscar_clientes_vendedores.php">Clientes con Facturas</a>
                <a href="encuesta.php" >Encuesta Clientes</a>
                <a href="https://www.notion.so/CRM-034c2cdf9b11407a9aa44c1fe005ea25" target="_blank">CRM Clientes</a>
            </div>
        </div>

        <div class="ecommerce-dropdown">
            <button class="ecommerce-dropbtn">Visitas Clientes</button>
            <div class="ecommerce-dropdown-content">
                <a href="reporte_clientes_por_visitar.php" >Clientes por Visitar (General)</a>
                <a href="dashboard_visitas.php" >Dashboard Visitas</a>            
                <a href="reporte_clientes_por_visitar_por_zona.php" >Clientes por Visitar (Zona)</a>
                <a href="reporte_clientes_por_visitar_por_vendedor.php" >Clientes por Visitar (Vendedor)</a>
                <a href="calendario_visitas.php" >Visitas Realizadas</a>
                <a href="calendario_por_visitar.php" >Visitas Planificadas</a>
                <a href="calendario_por_visitar_todos.php" >Todos los Calendarios</a>
                <a href="buscar_zonas.php">Zonas de Clientes</a>
                <a href="clientes_historico_compras_por_zona.php" >Histórico Compras por Zona</a>
            </div>
        </div>

        <div class="ecommerce-dropdown">
            <button class="ecommerce-dropbtn">Productos</button>
            <div class="ecommerce-dropdown-content">
                <a href="productos.php">Gestión de Productos</a>
                <a href="dashboard_productos.php">Dashboard Productos</a>              
                <a href="dashboard_almacen.php">Dashboard Almacen</a>            
                <a href="catalogos.php">Catálogo</a>
                <a href="modelos_toyota.php">Modelos Toyota</a>
                <a href="busqueda_modelos.php">Buscar Modelos</a>
                <a href="modelo_crear.php">Crear Modelo</a>
                <a href="buscar_modelos.php">Editar Modelo</a>
                <a href="estadistica_modelos.php">Estadísticas de Modelos</a>
                <a href="devoluciones.php">Devoluciones de Productos</a>
            </div>
        </div>

        <div class="ecommerce-dropdown">
            <button class="ecommerce-dropbtn">Listas de Precios</button>
            <div class="ecommerce-dropdown-content">
                <a href="elegir_precio_lista.php">Listas Generales</a>
                <a href="elegir_precio_lista_por_marca.php">Listas por Marca</a>
                <a href="lista_precios_detales_web.php">Listas Preimpresas</a>
                <a href="historia_dolar.php">Historial Dólar</a>
            </div>
        </div>

        <div class="ecommerce-dropdown">
            <button class="ecommerce-dropbtn">Almacén</button>
            <div class="ecommerce-dropdown-content">
                <a href="almacen.php">Gestión General</a>
                <a href="dashboard_almacen.php">Dashboard Almacen</a>            
                <a href="despacho.php" target="_blank">Despachos</a>
                <a href="reporte_pendientes_por_cliente.php?vendedor=<?php echo urlencode($_SESSION['usuario']); ?>">Productos por Despachar</a>
                <a href="reporte_productos_pendientes.php?vendedor=<?php echo urlencode($_SESSION['usuario']); ?>">Listado por Despachar</a>            
                <a href="pedidos_almacen.php" target="_blank">Pedidos al Almacén</a>
                <a href="reporte_fallas_oficina.php">Pedidos a Almacén (Fallas)</a>
            </div>
        </div>

        <div class="ecommerce-dropdown">
            <button class="ecommerce-dropbtn">Inventario</button>
            <div class="ecommerce-dropdown-content">
                <a href="inventario.php">Inventario Actual</a>
                <a href="dashboard_reposicion_inventario.php">Dashboard Inventario</a>
                <a href="toma_inventario.php">Toma de Inventario</a>
                <a href="reportes_inventario_vista.php">Reporte Inventario Oficina</a>
                <a href="reportes_inventario_vista_almacen.php">Reporte Inventario Almacén</a>
                <a href="reporte_inventario_existencias.php">Reporte de Existencias</a>
                <a href="reportes_inventario_sobre_existencia.php">Reporte Exceso Existencias</a>
            </div>
        </div>

        <div class="ecommerce-dropdown">
            <button class="ecommerce-dropbtn">Proveedores</button>
            <div class="ecommerce-dropdown-content">
                <a href="buscar_proveedores_todos.php">Buscar Proveedores</a>
                <a href="dashboard_proveedores.php">Dashboard Proveedores</a>
                <a href="proveedores_crear.php">Agregar Proveedor</a>
                <a href="reporte_fallas_proveedores.php">Reporte Fallas a Fábrica</a>
                <a href="buscar_pedidos_fabricando_proveed_todos.php?vendedor=<?php echo $_SESSION['usuario'] ?>">Pedidos en Fabricación</a>
                <a href="pedido_transito_china.php">Pedidos en Tránsito China</a>            
                <a href="buscar_proveedores_transferencias.php">Reporte Transferencias</a>
            </div>
        </div>

        <div class="ecommerce-dropdown">
            <button class="ecommerce-dropbtn">Compras</button>
            <div class="ecommerce-dropdown-content">
                <a href="buscar_proveedores_old.php">Nueva Cotización</a>
                <a href="codigos_arancelarios.php">Codigos Arancelarios</a>            
                <a href="buscar_pedidos_elegidos_cotizaciones_proveed.php">Cotizaciones Elegidas</a>
                <a href="comparacion_productos_elegidos_cotizaciones_proveed.php">Comparación de Productos</a>
                <a href="comparacion_cotizaciones_proveedores.php">Comparación de Cotizaciones</a>
                <a href="elegir_productos_proveedor.php">Productos Económicos</a>
                <a href="activar_transito.php">Activar Productos</a>
                <a href="fletes.php">Gestión de Fletes</a>
                <a href="compras_mercancia_por_producto.php"> Compras Mercancia</a>   
                <a href="registrar_entradas.php"> Registrar Entradas</a>                        
            </div>
        </div>

        <div class="ecommerce-dropdown">
            <button class="ecommerce-dropbtn">Web / Plataformas</button>
            <div class="ecommerce-dropdown-content">
                <a href="https://www.one4cars.com/sevencorp" target="_blank">Ventas Web (SevenCorp)</a>
                <a href="https://www.one4cars.com/gerenciaweb" target="_blank">Gerencia Web</a>
                <a href="https://www.one4cars.com/mayoristas" target="_blank">Detalles (Mayoristas)</a>
                <a href="../ruta51/panel.php?usuario=RUTA51" target="_blank">Ruta 51 (Nuevo)</a>
                <a href="https://calendar.google.com/calendar/u/3/r" target="_blank">Calendario Google</a>
                <a href="retirar_pagos.php">Retirar Pagos (Vendedores)</a>
            </div>
        </div>

        <div class="ecommerce-dropdown">
            <button class="ecommerce-dropbtn">Vendedores</button>
            <div class="ecommerce-dropdown-content">
                <a href="buscar_vendedores.php">Gestión de Vendedores</a>
                <a href="abrir_reportes_vendedores.php" target="_blank">Estados de Cuenta</a>            
                <a href="https://www.one4cars.com/sevencorp" target="_blank">Panel de Ventas Web</a>
                <a href="dashboard_vendedores.php">Dashboard Vendedores</a>            
                <a href="retirar_pagos.php">Retiro de Pagos</a>
            </div>
        </div>

        <div class="ecommerce-dropdown">
            <button class="ecommerce-dropbtn">Registros Financieros</button>
            <div class="ecommerce-dropdown-content">
                <div class="text-center p-2">
                    <a class="d-block mb-2" href="../consultapanimport/registrodineropanimport.php" target="_blank"><img height='25' src="../panimport/imagen/panimport.png" alt="PanImport"></a>
                    <a class="d-block mb-2" href="../consultaweblocal2/registrodineroruta51.php" target="_blank" ><img width='95' src="../panimport/imagen/ruta51.png" alt="Ruta 51"></a>
                    <a class="d-block mb-2" href="../consultaweblocal2/registrodinero.php" target="_blank"><img width='95' height='25' src="../sevencorp/imagen/ONE4CARS.jpg" alt="SevenCorp"></a>
                    <a class="d-block" href="control_dolar.php" target="_blank"><img width='95' height='55' src="../sevencorp/imagen/bolivar_dolar.jpg" alt="Control Dolar"></a>                
                </div>
            </div>
        </div>
        <?php
        $numero_limpio = str_replace(' ', '', $_SESSION['celular']);
        $numero_limpio = ltrim($numero_limpio, '0');
        ?>
        <div class="ecommerce-dropdown">
            <button class="ecommerce-dropbtn">Reportes Vendedor</button>
            <div class="ecommerce-dropdown-content">
                <a href="vendedor_con_comision_pendiente.php?id_vendedor=<?php echo $_SESSION['id_vendedor']?>">Comision Pendiente</a>
                <a href="historial_cobro_vendedor.php?id_cliente=<?php echo $_SESSION['id_cliente'] ?>&vendedor=<?php echo $_SESSION['vendedor'] ?>">Historial Vendedor</a>
                <a href="analisis_clientes.php">Analisis Clientes</a>
                <a href="buscar_facturas_vendedores_al_cobro.php?id_cliente=<?php echo $_SESSION['id_cliente'] ?>&id_vendedor=<?php echo $_SESSION['id_vendedor'] ?>">Estado de Cuenta</a>
                <a href="https://wa.me/58<?php echo $numero_limpio; ?>" target="_blank">WhatsApp</a>
            </div>
        </div>

        <div class="ecommerce-logout">
            <a href="logout.php">Salir</a>
        </div>
    </div>

    <div class="main-container">
        <div class="client-info">
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Cliente:</strong> <?php echo htmlspecialchars($nombres); ?></p>
                    <p><strong>Cédula o Rif:</strong> <?php echo htmlspecialchars($cedula); ?></p>
                    <p><strong>Vendedor:</strong> <?php echo htmlspecialchars($vendedor); ?></p>                    
                </div>
                <div class="col-md-6">
                    <p><strong>Dirección:</strong> <?php echo htmlspecialchars($direccion); ?></p>
                    <p><strong>Celular:</strong> <?php echo htmlspecialchars($celular); ?></p>
                </div>
            </div>
        </div>

        <?php
        $search_keyword = '';
        if(!empty($_POST['search']['keyword'])) {
            $search_keyword = $_POST['search']['keyword'];
        }
        $sql = 'SELECT *,a.descuento_pago,a.total as total,a.fecha_reg,a.porcentaje as porcentaje, a.descuento as descuento, a.zona, a.vendedor as vendedor, a.nombre as nombre, a.cedula_vendedor as cedula_vendedor, a.celular_vendedor as celular_vendedor
        FROM tab_facturas as a 
        inner join tab_clientes as b on a.id_cliente=b.id_cliente 
        WHERE (a.nro_factura LIKE :keyword OR a.fecha_reg LIKE :keyword OR  a.nombres LIKE :keyword OR  a.vendedor LIKE :keyword OR a.total LIKE :keyword OR a.descuento LIKE :keyword OR a.total_desc LIKE :keyword) 
        AND (a.id_cliente = :id_cliente  AND a.pagada="NO" and anulado="no" ) 
        ORDER BY a.fecha_reg DESC, a.id_factura DESC';
        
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
        $pagination_statement->bindValue(':id_cliente', $_GET['id_cliente'], PDO::PARAM_STR);
        $pagination_statement->execute();

        $row_count = $pagination_statement->rowCount();
        if(!empty($row_count)){
            $per_page_html .= "<div class='text-center my-3'>";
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
        $pdo_statement->bindValue(':id_cliente', $_GET['id_cliente'], PDO::PARAM_STR);
        $pdo_statement->execute();
        $resultados = $pdo_statement->fetchAll();

        // These updates seem to run for every page load, which might be inefficient.
        // They are kept as per original logic.
        $sql3='update tab_facturas a set a.comision_cliente_nuevo = a.comision*0.02 where fecha_reg = (select min(fecha_reg) from tab_facturas b where a.id_cliente = b.id_cliente )';
        $query2 = $pdo_conn->prepare($sql3); 
        $query2->execute(); 

        $sql3='update tab_facturas as a inner join tab_clientes as b on a.id_cliente = b.id_cliente set a.id_vendedor = B.id_vendedor where a.vendedor = b.vendedor';
        $query2 = $pdo_conn->prepare($sql3); 
        $query2->execute(); 

        $sql4='update tab_facturas a set a.comision_por_despacho = ROUND(a.total_desc*0.02, 2) where zona = "LA GUAIRA" OR ZONA="HIGUEROTE"';
        $query2 = $pdo_conn->prepare($sql4); 
        $query2->execute(); 
        ?>
        
        <form name='frmSearch' action='' method='post' class="no-print">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="btn-group" role="group">
                    <a class="btn btn-outline-dark btn-sm" href="vendedor_con_comision_pendiente.php?id_vendedor=<?php echo $_SESSION['id_vendedor']?>">Comisión Pendiente</a>
                    <a class="btn btn-outline-dark btn-sm" href="historial_cobro_vendedor.php?id_cliente=<?php echo $_SESSION['id_cliente'] ?>&vendedor=<?php echo $_SESSION['vendedor'] ?>&cedula=<?php echo $_SESSION['cedula'] ?>&direccion=<?php echo $_SESSION['direccion'] ?>">Historial Vendedor</a>
                    <a class="btn btn-outline-dark btn-sm" href="analisis_clientes.php">Análisis Clientes</a>
                    <a class="btn btn-outline-dark btn-sm" href="buscar_facturas_vendedores_al_cobro.php?id_cliente=<?php echo $_SESSION['id_cliente'] ?>&id_vendedor=<?php echo $_SESSION['id_vendedor'] ?>&cedula=<?php echo $_SESSION['cedula'] ?>&direccion=<?php echo $_SESSION['direccion'] ?>">Estado de Cuenta</a>
                </div>
                <div class="input-group" style="max-width: 300px;">
                    <input type='text' class="form-control" placeholder="Buscar..." name='search[keyword]' value="<?php echo $search_keyword; ?>" id='keyword' maxlength='50'>
                    <button class="btn btn-outline-secondary" type="submit"><i class="fas fa-search"></i></button>
                </div>
            </div>

            <?php if ($_GET['id_cliente']==923): ?>
                <div class="alert alert-info">Este cliente tiene una condicion de pago Especial, su pago es en Bolivares, y su tipo es <?php echo htmlspecialchars($_GET['tipo']); ?></div>
            <?php endif; ?>

            <?php if ($_GET['id_cliente']==955): ?>
                <div class="alert alert-info">Este cliente tiene una condicion de pago Especial, tiene un descuento del 10% - 5 %, y su tipo es <?php echo htmlspecialchars($_GET['tipo']); ?></div>
            <?php endif; ?>

            <h1>Listado de Notas y Facturas</h1>

            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Nota Info</th>
                            <th class="text-center">Abono Bs.</th>
                            <th class="text-center">Días</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">Abono</th>
                            <th class="text-end">Pendiente</th>
                            <th class="text-end">Penalidad</th>
                            <th class="text-center">Pagada</th>
                            <th class="text-center">Comisión Pagada</th>
                            <th class="text-end">Pago en Bs.</th>
                            <th class="text-end">Comisión Venta</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    if(!empty($resultados)) {
                        foreach($resultados as $row) {
                            $valores_fecha_reg = explode('-', $row['fecha_reg']);
                            $fecha_reg = $valores_fecha_reg[2]."-".$valores_fecha_reg[1]."-".$valores_fecha_reg[0];
                            
                            $fecha_vencimiento = new DateTime($row['fecha_reg']);
                            $fecha_actual = new DateTime();
                            $contador = $fecha_vencimiento->diff($fecha_actual);
                            $days_overdue = (int)$contador->format('%a');

                            $is_not_specific_type_or_vendedor = (
                                (string)$row['vendedor'] !== 'MANUEL FERRAZ' &&
                                (string)$row['tipo'] !== 'GRAN MAYOR' &&
                                (string)$row['tipo'] !== 'GRAN MAYOR CON DESCUENTO' &&
                                (string)$row['tipo'] !== 'MAYOR'
                            );

                            if ((int)$row['id_cliente'] === 955) {
                                $calculated_total = (float)$row['total'] * 0.90 * 0.95;
                            } else {
                                $calculated_total = (float)($row['total'] - $row['abono_factura']) / $row['porcentaje'];
                            }
                            
                            $porcentaje_pantalla = "";
                            if ($row['porcentaje']=='0.7') $porcentaje_pantalla="FACTURA CON 30%";
                            elseif ($row['porcentaje']=='0.6') $porcentaje_pantalla="FACTURA CON 40%";
                            elseif ($row['porcentaje']=='0.55') $porcentaje_pantalla="FACTURA CON 45%";
                            elseif ($row['porcentaje']=='0.50') $porcentaje_pantalla="FACTURA CON 50%";
                            elseif ($row['porcentaje']=='0.80') $porcentaje_pantalla="FACTURA CON 20%";

                            $display_penalty_amount = 0;
                            if (($days_overdue > 45 && (string)$row['descuento'] == 'SI' && $is_not_specific_type_or_vendedor) || $row['abono_bolivares'] == "SI") {
                                $display_penalty_amount = ((float)$row['total'] / $row['porcentaje']) - (float)$row['abono_factura'];
                            }
                            
                            $total_factura = $row['total'];
                            if ($row['id_cliente'] == 955) {
                                $total_factura = $row['total'] * 0.90 * 0.95;
                            } elseif ($row['abono_bolivares'] == "SI") {
                                $total_factura = $row['total'] / $row['porcentaje'];
                            }
                    ?>
                        <tr>
                            <td>
                                <div class="fw-bold"><?php echo htmlspecialchars($row['nro_factura']); ?></div>
                                <div class="small text-muted"><?php echo htmlspecialchars($fecha_reg); ?></div>
                                <div class="highlight-red small"><?php echo htmlspecialchars($porcentaje_pantalla); ?></div>
                                <div class="small">Facturado: <?php echo htmlspecialchars($row['facturado']); ?></div>
                                <div class="small text-primary"><?php echo htmlspecialchars($row['tipo']); ?></div>
                                <div class="small"><b><?php echo htmlspecialchars($row['vendedor']); ?></b></div>
                            </td>
                            <td class="text-center"><?php echo ((string)$row['abono_bolivares'] === 'SI') ? 'SÍ' : 'NO'; ?></td>
                            <td class="text-center">
                                <?php 
                                $dias_class = 'bg-success';
                                if ($days_overdue > 15) $dias_class = 'bg-danger';
                                elseif ($days_overdue > 7) $dias_class = 'bg-warning text-dark';
                                ?>
                                <span class="badge <?php echo $dias_class; ?>"><?php echo $days_overdue; ?></span>
                            </td>
                            <td class="text-end"><?php echo '$' . number_format($total_factura, 2, ',', '.'); ?></td>
                            <td class="text-end"><?php echo '$' . number_format((float)$row['abono_factura'], 2, ',', '.'); ?></td>
                            <td class="text-end fw-bold"><?php echo '$' . number_format($total_factura - (float)$row['abono_factura'], 2, ',', '.'); ?></td>
                            <td class="text-end text-danger"><?php echo ($display_penalty_amount > 0) ? '$' . number_format($display_penalty_amount, 2, ',', '.') : '0.00'; ?></td>
                            <td class="text-center">
                                <span class="status-badge <?php echo ((string)$row['pagada'] === 'SI') ? 'status-paid' : (($days_overdue > 15) ? 'status-overdue' : 'status-pending'); ?>"><?php echo htmlspecialchars($row['pagada']); ?></span>
                            </td>
                            <td class="text-center">
                                <span class="status-badge <?php echo ((string)$row['comision_pagada'] === 'SI') ? 'status-paid' : 'status-pending'; ?>"><?php echo htmlspecialchars($row['comision_pagada']); ?></span>
                            </td>
                            <td class="text-end">
                                <?php 
                                $pago_bs = 0;
                                if ((int)$row['id_cliente'] !== 955) {
                                    $pago_bs = (($row['total'] / $row['porcentaje']) - (float)$row['abono_factura']) * $dolaroficial;
                                }
                                echo 'Bs. ' . number_format($pago_bs, 2, ',', '.');
                                ?>
                            </td>
                            <td class="text-end">
                                <?php
                                if ((string)$row['vendedor'] === "MANUEL FERRAZ") {
                                    echo '$' . number_format(((float)$row['total'] / $row['porcentaje']) - (float)$row['total'], 2, ',', '.');
                                } elseif ((string)$row['vendedor'] !== "OFICINA") {
                                    echo '$' . number_format((float)$row['comision'], 2, ',', '.');
                                }
                                ?>
                            </td>
                            <td class="text-center">
                                <div class="btn-group" role="group">
                                    <button class="btn btn-primary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        Factura
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end p-1 dropdown-menu-primary">
                                        <li><a class="dropdown-item" href="factura_reporte.php?id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $row['vendedor']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&nombres=<?php echo $row['nombres']; ?>&cedula=<?php echo $row['cedula']; ?>&telefono=<?php echo $row['telefono']; ?>&direccion=<?php echo $row['direccion']; ?>&tipo=<?php echo $row['tipo']; ?>&zona=<?php echo $row['zona']; ?>&abono_factura=<?php echo $row['abono_factura']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&total=<?php echo $total_factura; ?>&descuento=<?php echo $row['descuento']; ?>&descuento_pago=<?php echo $row['descuento_pago']; ?>&total_desc=<?php echo $row['total_desc']; ?>" class="dropdown-item button-style button-green text-white">Ver Factura</a></li>

                                         <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item" href="factura_full_reporte.php?id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&descuento=<?php echo $row['descuento']; ?>&total_desc=<?php echo $row['total_desc']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&total=<?php echo $total_factura; ?>&zona=<?php echo $row['zona']; ?>&vendedor=<?php echo $row['vendedor']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&telefono=<?php echo $row['telefono']; ?>&celular=<?php echo $row['celular']; ?>&cedula=<?php echo $row['cedula']; ?>&nombres=<?php echo $row['nombres']; ?>&direccion=<?php echo $row['direccion']; ?>&descuento_pago=<?php echo $row['descuento_pago']; ?>" class="dropdown-item button-style button-green text-white">Sin Dcto</a></li>

                                        <li><a class="dropdown-item" href="factura_full_reporte_dolares.php?id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&descuento=<?php echo $row['descuento']; ?>&total_desc=<?php echo $row['total_desc']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&total=<?php echo $total_factura; ?>&zona=<?php echo $row['zona']; ?>&vendedor=<?php echo $row['vendedor']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&telefono=<?php echo $row['telefono']; ?>&celular=<?php echo $row['celular']; ?>&cedula=<?php echo $row['cedula']; ?>&nombres=<?php echo $row['nombres']; ?>&direccion=<?php echo $row['direccion']; ?>&descuento_pago=<?php echo $row['descuento_pago']; ?>" class="dropdown-item button-style button-green text-white">Sin Dcto $</a></li>
                               
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <a href="factura_full_reporte_15_dias.php?
                                                id_factura=<?php echo $row['id_factura']; ?>&
                                                nro_factura=<?php echo $row['nro_factura']; ?>&
                                                vendedor=<?php echo $row['vendedor']; ?>&
                                                cedula=<?php echo $row['cedula']; ?>&
                                                nombres=<?php echo $row['nombres']; ?>&
                                                direccion=<?php echo $row['direccion']; ?>&
                                                id_vendedor=<?php echo $row['id_vendedor']; ?>&
                                                id_cliente=<?php echo $row['id_cliente']; ?>&
                                                fecha_reg=<?php echo $row['fecha_reg']; ?>&
                                                total=<?php echo $total_factura; ?>&
                                                descuento=<?php echo $row['descuento']; ?>&
                                                descuento_pago=<?php echo $row['descuento_pago']; ?>&
                                                total_desc=<?php echo $row['total_desc']; ?>" class="dropdown-item button-style button-green text-white">15 Días</a>
                                        </li>
                                        <li>
                                            <a href="factura_full_reporte_contado.php?
                                                id_factura=<?php echo $row['id_factura']; ?>&
                                                nro_factura=<?php echo $row['nro_factura']; ?>&
                                                vendedor=<?php echo $row['vendedor']; ?>&
                                                cedula=<?php echo $row['cedula']; ?>&
                                                nombres=<?php echo $row['nombres']; ?>&
                                                direccion=<?php echo $row['direccion']; ?>&
                                                id_vendedor=<?php echo $row['id_vendedor']; ?>&
                                                id_cliente=<?php echo $row['id_cliente']; ?>&
                                                fecha_reg=<?php echo $row['fecha_reg']; ?>&
                                                total=<?php echo $total_factura; ?>&
                                                descuento=<?php echo $row['descuento']; ?>&
                                                descuento_pago=<?php echo $row['descuento_pago']; ?>&
                                                total_desc=<?php echo $row['total_desc']; ?>" class="dropdown-item button-style button-green text-white">Contado</a>
                                        </li>
                                        <li>
                                            <a href="factura_reporte_sin_descuento.php?
                                                id_factura=<?php echo $row['id_factura']; ?>&
                                                nro_factura=<?php echo $row['nro_factura']; ?>&
                                                vendedor=<?php echo $row['vendedor']; ?>&
                                                cedula=<?php echo $row['cedula']; ?>&
                                                abono_factura=<?php echo $row['abono_factura']; ?>&
                                                nombres=<?php echo $row['nombres']; ?>&
                                                direccion=<?php echo $row['direccion']; ?>&
                                                id_vendedor=<?php echo $row['id_vendedor']; ?>&
                                                id_cliente=<?php echo $row['id_cliente']; ?>&
                                                fecha_reg=<?php echo $row['fecha_reg']; ?>&
                                                total=<?php echo $total_factura; ?>&
                                                descuento=<?php echo $row['descuento']; ?>&
                                                descuento_pago=<?php echo $row['descuento_pago']; ?>&
                                                total_desc=<?php echo $row['total_desc']; ?>" class="dropdown-item button-style button-green text-white">Factura Full</a>
                                        </li>
                                                <li><a class="dropdown-item" href="facturas_editar.php?id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $row['vendedor']; ?>&abono_factura=<?php echo $row['abono_factura']; ?>&celular=<?php echo $row['celular']; ?>&cedula=<?php echo $row['cedula']; ?>&zona=<?php echo $row['zona']; ?>&nombres=<?php echo $row['nombres']; ?>&apellidos=<?php echo $row['apellidos']; ?>&direccion=<?php echo $row['direccion']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&total=<?php echo $total_factura; ?>&descuento=<?php echo $row['descuento']; ?>&descuento_pago=<?php echo $row['descuento_pago']; ?>&total_desc=<?php echo $row['total_desc']; ?>">Editar</a></li>
                                        <?php if ($row['anulado'] === 'no'): ?>
                                        <li><a class="dropdown-item" href="#" onclick="Validar4(<?php echo $row['id_factura']; ?>, '<?php echo $row['nro_factura']; ?>')">Anular</a></li>
                                        <?php endif; ?>
                                    </ul>
                                </div>
                                
                                <div class="btn-group" role="group">
                                    <button class="btn btn-success btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        Pagos
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end p-1 dropdown-menu-success">
                                        <li><h6 class="dropdown-header">Cobros</h6></li>
                                        <li><a class="dropdown-item" href="pagar_facturas.php?id_factura=<?php echo $row['id_factura']; ?>&zona=<?php echo $row['zona']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $row['vendedor']; ?>&abono_factura=<?php echo $row['abono_factura']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&cedula=<?php echo $row['cedula']; ?>&direccion=<?php echo $row['direccion']; ?>&cedula_vendedor=<?php echo $row['cedula_vendedor']; ?>&celular_vendedor=<?php echo $row['celular_vendedor']; ?>&nombres=<?php echo $row['nombres']; ?>&nombre=<?php echo $row['vendedor']; ?>&pagada=<?php echo $row['pagada']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&descuento=<?php echo $row['descuento']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&dias_pago=<?php echo $days_overdue; ?>&total=<?php echo $total_factura; ?>&descuento_pago=<?php echo $row['descuento_pago']; ?>&total_desc=<?php echo $row['total_desc']; ?>">Efectivo</a></li>
                                        <li><a class="dropdown-item" href="pagar_facturas_bolivares_validar.php?dolaroficial=<?php echo $_SESSION['dolaroficial']; ?>&abono_factura=<?php echo $row['abono_factura']; ?>&total=<?php echo $total_factura / $row['porcentaje']; ?>&id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&dias_pago=<?php echo $days_overdue; ?>&vendedor=<?php echo $row['vendedor']; ?>&direccion=<?php echo $row['direccion']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&dolarParalelo=<?php echo $dolarParalelo; ?>&dolarOficial=<?php echo $dolaroficial; ?>&cedula=<?php echo $row['cedula']; ?>&zona=<?php echo $row['zona']; ?>&pagada=<?php echo $row['pagada']; ?>&descuento=<?php echo $row['descuento']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&descuento_pago=<?php echo $row['descuento_pago']; ?>&total_desc=<?php echo $row['total']; ?>">Bolívares</a></li>
                                        <li><a class="dropdown-item" href="pagar_facturas_zelle.php?id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $row['vendedor']; ?>&abono_factura=<?php echo $row['abono_factura']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&cedula=<?php echo $row['cedula']; ?>&zona=<?php echo $row['zona']; ?>&nombres=<?php echo $row['nombres']; ?>&nombre=<?php echo $row['vendedor']; ?>&pagada=<?php echo $row['pagada']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&descuento=<?php echo $row['descuento']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&dias_pago=<?php echo $days_overdue; ?>&total=<?php echo $total_factura; ?>&descuento_pago=<?php echo $row['descuento_pago']; ?>&total_desc=<?php echo $row['total_desc']; ?>">Zelle</a></li>
                                        <li>
                                            <a href="abono_factura_panama.php?
                                                id_factura=<?php echo $row['id_factura']; ?>&
                                                nro_factura=<?php echo $row['nro_factura']; ?>&
                                                id_cliente=<?php echo $row['id_cliente']; ?>&
                                                vendedor=<?php echo $row['vendedor']; ?>&
                                                dolaroficial=<?php echo $dolaroficial; ?>&
                                                nombre=<?php echo $row['vendedor']; ?>&
                                                abono_factura=<?php echo $row['abono_factura']; ?>&
                                                zona=<?php echo $row['zona']; ?>&
                                                cedula=<?php echo $row['cedula']; ?>&
                                                pagada=<?php echo $row['pagada']; ?>&
                                                id_vendedor=<?php echo $row['id_vendedor']; ?>&
                                                fecha_reg=<?php echo $row['fecha_reg']; ?>&
                                                dias_pago=<?php echo $days_overdue; ?>&
                                                total=<?php echo $total_factura; ?>&
                                                descuento=<?php echo $row['descuento']; ?>&
                                                descuento_pago=<?php echo $row['descuento_pago']; ?>&
                                                total_desc=<?php echo $row['total_desc']; ?>" class="dropdown-item button-style button-blue text-white">Cobro/Panama</a>
                                        </li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><h6 class="dropdown-header">Abonos</h6></li>
                                        <li><a class="dropdown-item" href="abono_factura.php?id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&vendedor=<?php echo $row['vendedor']; ?>&nombre=<?php echo $row['vendedor']; ?>&abono_factura=<?php echo $row['abono_factura']; ?>&zona=<?php echo $row['zona']; ?>&cedula=<?php echo $row['cedula']; ?>&pagada=<?php echo $row['pagada']; ?>&dolaroficial=<?php echo $dolaroficial; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&dias_pago=<?php echo $days_overdue; ?>&total=<?php echo $total_factura; ?>&descuento=<?php echo $row['descuento']; ?>&descuento_pago=<?php echo $row['descuento_pago']; ?>&total_desc=<?php echo $row['total_desc']; ?>">Abono/Efectivo</a></li>
                                        <li><a class="dropdown-item" href="abono_factura_zelle.php?id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $row['vendedor']; ?>&abono_factura=<?php echo $row['abono_factura']; ?>&zona=<?php echo $row['zona']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&cedula=<?php echo $row['cedula']; ?>&nombre=<?php echo $row['vendedor']; ?>&pagada=<?php echo $row['pagada']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&dias_pago=<?php echo $days_overdue; ?>&total=<?php echo $total_factura; ?>&descuento=<?php echo $row['descuento']; ?>&descuento_pago=<?php echo $row['descuento_pago']; ?>&total_desc=<?php echo $row['total_desc']; ?>">Abono/Zelle</a></li>
                                        <li><a class="dropdown-item" href="abono_factura_bolivares.php?id_factura=<?php echo $row['id_factura']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&abono_factura=<?php echo $row['abono_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $row['vendedor']; ?>&dolaroficial=<?php echo $dolaroficial; ?>&nombre=<?php echo $row['vendedor']; ?>&pagada=<?php echo $row['pagada']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&dias_pago=<?php echo $days_overdue; ?>&total=<?php echo $total_factura; ?>&descuento=<?php echo $row['descuento']; ?>&descuento_pago=<?php echo $row['descuento_pago']; ?>&total_desc=<?php echo $row['total_desc']; ?>">Abono/Bolívares</a></li>
                                        <li><a class="dropdown-item" href="ver_abono_factura.php?id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&porcentaje=<?php echo $row['porcentaje']; ?>&abono_bolivares=<?php echo $row['abono_bolivares']; ?>&vendedor=<?php echo $row['vendedor']; ?>&abono_factura=<?php echo $row['abono_factura']; ?>&zona=<?php echo $row['zona']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&cedula=<?php echo $row['cedula']; ?>&nombre=<?php echo $row['vendedor']; ?>&nombres=<?php echo $row['nombres']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&dias_pago=<?php echo $days_overdue; ?>&total=<?php echo $total_factura; ?>&descuento=<?php echo $row['descuento']; ?>&descuento_pago=<?php echo $row['descuento_pago']; ?>&total_desc=<?php echo $row['total_desc']; ?>">Ver Abonos</a></li>
                                    </ul>
                                </div>
                                
                                <div class="btn-group" role="group">
                                    <button class="btn btn-info btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        Mensajes
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end dropdown-menu-info">
                                        <li><a class="dropdown-item" href="https://api.whatsapp.com/send?phone=<?php echo $row['celular']; ?>&text=SALUDOS,%20<?php echo $row['nombres']; ?>%20Fue%20recibido%20El%20pedido%20tomado%20por%20el%20vendedor%20<?php echo $row['vendedor']; ?>%20,%20fue%20facturado%20%20Satisfactoriamente%20con%20La%20Nota%20Numero%20<?php echo $row['nro_factura']; ?>%20por%20un%20monto%20de%20%20$<?php echo number_format($row['total_desc'], 2); ?>%20y%20será%20despachado%20de%20inmediato%20%20Muchas%20Gracias%20por%20su%20Compra." target="_blank">Pedido</a></li>
                                        <li><a class="dropdown-item" href="https://api.whatsapp.com/send?phone=<?php echo $row['celular']; ?>&text=SALUDOS,%20<?php echo $row['nombres']; ?>%20Fue%20recibido%20El%20pago%20entregado%20al%20vendedor(a)%20<?php echo $row['vendedor']; ?>%20,%20por%20el%20%20pago%20de%20La%20Nota%20Numero%20<?php echo $row['nro_factura']; ?>%20por%20un%20monto%20de%20%20$<?php echo number_format($row['total_desc'], 2); ?>%20Muchas%20Gracias%20por%20su%20Pago." target="_blank">Pago</a></li>
                                        <li><a class="dropdown-item" href="https://api.whatsapp.com/send?phone=<?php echo $row['celular']; ?>&text=SALUDOS,%20<?php echo $row['nombres']; ?>%20Fue%20Despachado%20El%20pedido%20tomado%20por%20el%20vendedor%20<?php echo $row['vendedor']; ?>%20Satisfactoriamente%20con%20La%20Nota%20Numero%20<?php echo $row['nro_factura']; ?>%20por%20un%20monto%20de%20%20$<?php echo number_format($row['total_desc'], 2); ?>%20Muchas%20Gracias%20por%20su%20Compra." target="_blank">Entrega</a></li>
                                    </ul>
                                </div>

                                <div class="btn-group mt-1" role="group">
                                    <button class="btn btn-warning btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        + Acciones
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end p-1 dropdown-menu-warning" style="min-width: 250px;">
                                        
                                        <li><h6 class="dropdown-header">Comisión y Cobranza</h6></li>
                                        <li>
                                            <a href="pagar_comision_2.php?
                                                id_factura=<?php echo $row['id_factura']; ?>&
                                                nro_factura=<?php echo $row['nro_factura']; ?>&
                                                vendedor=<?php echo $row['vendedor']; ?>&
                                                pagada=<?php echo $row['pagada']; ?>&
                                                comision_pagada=<?php echo $row['comision_pagada']; ?>&
                                                celular_vendedor=<?php echo $row['celular_vendedor']; ?>&
                                                nombres=<?php echo $row['nombres']; ?>&
                                                cedula_vendedor=<?php echo $row['cedula_vendedor']; ?>&
                                                id_vendedor=<?php echo $row['id_vendedor']; ?>&
                                                fecha_reg=<?php echo $row['fecha_reg']; ?>&
                                                total=<?php echo $total_factura; ?>&
                                                descuento=<?php echo $row['descuento']; ?>&
                                                total_desc=<?php echo $row['total_desc']; ?>" class="dropdown-item button-style button-green text-white">Comision/2%</a>
                                        </li>
                                        <li>
                                            <a href="pagos_factura_cobro.php?
                                                cedula=<?php echo $row['cedula_vendedor']; ?>&
                                                monto_a_entregar=<?php echo $row['total'] - $row['abono_factura']; ?>&
                                                nro_factura=<?php echo $row['nro_factura']; ?>&
                                                vendedor=<?php echo $_SESSION['vendedor']; ?>&
                                                nombre=<?php echo $_SESSION['vendedor']; ?>&
                                                nombres=<?php echo $row['nombres']; ?>&
                                                abono_factura=<?php echo $row['abono_factura']; ?>&
                                                id_vendedor=<?php echo $row['id_vendedor']; ?>&
                                                fecha_reg=<?php echo $row['fecha_reg']; ?>&
                                                dias_pago=<?php echo $days_overdue; ?>&
                                                total=<?php echo $total_factura; ?>&
                                                direccion=<?php echo $row['direccion']; ?>&
                                                telefono_vendedor=<?php echo $row['celular_vendedor']; ?>&
                                                celular_vendedor=<?php echo $row['celular_vendedor']; ?>&
                                                correo=<?php echo $row['correo']; ?>&
                                                comision=<?php echo $row['comision']; ?>&
                                                descuento=<?php echo $row['descuento']; ?>&
                                                total_desc=<?php echo $row['total_desc']; ?>" class="dropdown-item button-style button-green text-white">Pasar_Cobrando</a>
                                        </li>
                                        
                                        <li><hr class="dropdown-divider"></li>
                                        <li><h6 class="dropdown-header">Alertas de WhatsApp</h6></li>
                                        <li>
                                            <a href="https://api.whatsapp.com/send?phone=<?php echo $row['celular']; ?>&text=Saludos%20Cordiales,%20<?php echo $row['nombres']; ?>%20Le%20Notificamos%20que%20la%20Nota%20<?php echo $row['nro_factura']; ?>%20por%20un%20monto%20de%20%20$<?php echo number_format($row['total_desc'], 2); ?>%20,%20esta%20llegando%20%20a%20su%20vencimiento%20%20Muchas%20Gracias%20por%20su%20Atenciòn." target="_blank" class="dropdown-item button-style button-green text-white">Vencimiento</a>
                                        </li>
                                        <li>
                                            <?php $mod_date = strtotime($row['fecha_reg'] . "+ 31 days"); ?>
                                            <a href="https://api.whatsapp.com/send?phone=<?php echo $row['celular']; ?>&text=Saludos%20Cordiales,%20*<?php echo $row['nombres']; ?>*%20Le%20Notificamos%20que%20la%20Nota%20*<?php echo $row['nro_factura']; ?>*%20por%20un%20monto%20de%20%20*$<?php echo number_format($row['total_desc'] / $row['total'], 2); ?>*%20,que%20presenta%20*<?php echo $days_overdue; ?>%20dias*%20de%20su%20%20emision%20esta%20%20próximo%20a%20llegar%20al%20limite%20para%20poder%20disfrutar%20de%20su%20Descuento,%20la%20fecha%20limite%20para%20pagar%20la%20factura%20es%20*<?php echo date("d-m-Y", $mod_date); ?>*%20eldescuento%20es%20del%20*30%%20 %20y%20el%20monto%20a%20pagar%20en divisas%20antes%20de%20esa%20fecha%20es%20*$<?php echo number_format($row['total_desc'], 2); ?>*,%20%20%20*Aproveche%20y%20no%20pierda%20su%20Descuento*." target="_blank" class="dropdown-item button-link-orange button-style text-dark">Perdida Descuento</a>
                                        </li>
                                        <li>
                                            <a href="https://api.whatsapp.com/send?phone=<?php echo $row['celular']; ?>&text=Saludos%20Cordiales,%20<?php echo $row['nombres']; ?>%20Le%20Notificamos%20que%20la%20Nota%20<?php echo $row['nro_factura']; ?>%20por%20un%20monto%20de%20%20$<?php echo number_format($row['total'] / $row['total'] - $row['abono_factura'], 2); ?>%20,%20presenta%20<?php echo $days_overdue; ?>%20dias%20de%20su%20%20emision%20y%20debe%20%20ser%20cancelada,%20agradecido%20de%20antemano%20por%20colaboracion%20,gracias%20por%20su%20Atenciòn." target="_blank" class="dropdown-item button-link-red button-style text-white">Atraso</a>
                                        </li>
                                    </ul>
                                </div>
                                </td>
                        </tr>
                    <?php
                        }
                    } else {
                        echo "<tr><td colspan='12' class='text-center p-4'>No se encontraron facturas pendientes.</td></tr>";
                    }
                    ?>
                    </tbody>
                </table>
            </div>
            <div class="no-print mt-3"><?php echo $per_page_html; ?></div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/jquery.min.js"></script>
    <script src="js/jquery-confirm.js"></script>
    <script>
        function Validar4(id_factura, nro_factura) {
            $.confirm({
                title: 'Confirmar Anulación',
                content: '¿Está seguro de que desea anular la factura nro. ' + nro_factura + '?',
                buttons: {
                    confirm: {
                        text: 'Anular',
                        btnClass: 'btn-danger',
                        action: function () {
                            window.location.href = 'anular_factura_validar.php?id_factura=' + id_factura + '&id_cliente=<?php echo $_SESSION['id_cliente']; ?>';
                        }
                    },
                    cancel: function () {
                        // No action
                    }
                }
            });
        }
    </script>
</body>
</html>