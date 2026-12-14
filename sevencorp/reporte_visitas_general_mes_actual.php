<?php 
session_start();
define("NRO_REGISTROS", 1000);
require_once('coneccion/conexion2.php');
require_once __DIR__ . '/includes/comisiones_sync.php';

// Validación de Sesión
$definido = isset($_SESSION['usuario']);
if ($definido == false){
    header("Location:error1.php");
    exit();
}

// Lógica para cambiar de vendedor
if(isset($_GET['vendedor'])){
    $vendedor = $_GET['vendedor'];
    $_SESSION['nombre'] = $_GET['vendedor'];

    $sql2 = 'SELECT * FROM tab_vendedores WHERE (nombre = "'.$vendedor.'" )';
    $query2 = $pdo_conn->prepare($sql2); 
    $query2->execute(); 
    $results = $query2->fetchAll(PDO::FETCH_OBJ); 

    if($query2->rowCount() > 0) { 
        foreach($results as $result) { 
            $_SESSION['nombre']            = $result->nombre;
            $_SESSION['direccion']         = $result->direccion;     
            $_SESSION['cedula_vendedor']   = $result->cedula_vendedor;
            $_SESSION['id_vendedor']       = $result->id_vendedor;
            $_SESSION['telefono_vendedor'] = $result->telefono_vendedor;
            $_SESSION['celular_vendedor']  = $result->celular_vendedor; 
            $_SESSION['vendedor']          = $result->nombre;
        }
    }
}

// Variables de sesión
$nombre            = $_SESSION['nombre'];
$direccion         = $_SESSION['direccion'];
$cedula_vendedor   = $_SESSION['cedula_vendedor'];
$id_vendedor       = $_SESSION['id_vendedor'];
$telefono_vendedor = $_SESSION['telefono_vendedor'];
$vendedor          = $_SESSION['vendedor'];
$celular_vendedor  = $_SESSION['celular_vendedor'];

// Datos de Fecha
$anioActual = date("Y");
$mesActualNumero = date("n");
$nombresMeses = array(1=>"Enero", 2=>"Febrero", 3=>"Marzo", 4=>"Abril", 5=>"Mayo", 6=>"Junio", 7=>"Julio", 8=>"Agosto", 9=>"Septiembre", 10=>"Octubre", 11=>"Noviembre", 12=>"Diciembre");
$nombreMesActual = $nombresMeses[$mesActualNumero];

// Actualización de comisiones
$sql4 = 'UPDATE tab_facturas a SET a.comision_por_despacho = ROUND(a.total_desc*0.02, 2) WHERE zona = "LA GUAIRA" OR ZONA="HIGUEROTE"';
$query2 = $pdo_conn->prepare($sql4); 
$query2->execute(); 
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SevenCorp | Reporte Visitas</title>
    
    <!-- Fuentes y Iconos -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Bootstrap y Plugins -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="css/jquery-confirm.css"/>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="js/jquery-confirm.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <style>
        /* --- VARIABLES DEL TEMA (Dark Mode) --- */
        :root {
            --bg: #0f172a;         
            --surface: #1e293b;    
            --accent: #38bdf8;     
            --gold: #f59e0b;       
            --danger: #ef4444;     
            --success: #10b981;    
            --white: #f1f5f9;      
            --gray: #94a3b8;       
        }

        body {
            background-color: var(--bg);
            color: var(--white);
            font-family: 'Inter', sans-serif;
            font-size: 13px;
            padding-top: 70px;
        }

        /* Override Global */
        body, h1, h2, h3, h4, h5, h6, p, div, span, td, th, a, li, b, strong, small {
            color: var(--white);
        }

        .text-primary, .text-info { color: var(--accent) !important; }
        .text-success { color: var(--success) !important; }
        .text-danger { color: var(--danger) !important; }
        .text-warning { color: var(--gold) !important; }
        .text-muted { color: var(--gray) !important; }
        
        /* NAVBAR */
        .navbar-custom {
            background: rgba(15, 23, 42, 0.98);
            border-bottom: 1px solid rgba(255,255,255,0.1);
            position: fixed;
            top: 0; width: 100%; z-index: 2000;
            padding: 5px 0;
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.5);
        }
        .nav-link { color: var(--gray) !important; transition: 0.3s; font-weight: 500; font-size: 12px; }
        .nav-link:hover { color: var(--accent) !important; }
        .btn-logout {
            background: rgba(239, 68, 68, 0.2); color: #fff !important; border: 1px solid var(--danger);
            padding: 4px 12px; border-radius: 50px; font-weight: 700; transition: 0.3s; font-size: 11px;
        }
        .btn-logout:hover { background: var(--danger); }

        /* MEGA MENÚ */
        .ecommerce-menu {
            display: flex; flex-wrap: wrap; justify-content: center; gap: 4px; padding: 8px 10px;
            background: var(--surface); border-radius: 15px; border: 1px solid rgba(255,255,255,0.05);
            margin-bottom: 25px; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.3);
            position: relative; z-index: 1500;
        }
        .ecommerce-dropdown { position: relative; display: inline-block; }
        .ecommerce-dropbtn {
            background: transparent; color: var(--accent) !important; border: 1px solid rgba(56, 189, 248, 0.2);
            padding: 5px 8px; border-radius: 50px; cursor: pointer; font-size: 11px; font-weight: 600;
            text-transform: uppercase; transition: all 0.3s ease; white-space: nowrap;
        }
        .ecommerce-dropbtn:hover { background: var(--accent); color: #000 !important; box-shadow: 0 0 10px rgba(56, 189, 248, 0.4); }
        .ecommerce-dropdown-content {
            display: none; position: absolute; background-color: var(--surface); min-width: 220px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.9); z-index: 99999; border: 1px solid var(--accent);
            border-radius: 12px; top: 100%; left: 0; padding: 10px 0;
        }
        .ecommerce-dropdown::after { content: ""; position: absolute; top: 100%; left: 0; width: 100%; height: 15px; display: block; }
        .ecommerce-dropdown-content a {
            color: var(--white) !important; padding: 8px 15px; text-decoration: none; display: block;
            font-size: 12px; border-bottom: 1px solid rgba(255,255,255,0.05); transition: 0.2s; text-align: left;
        }
        .ecommerce-dropdown-content a:hover { background-color: rgba(56, 189, 248, 0.2); color: var(--accent) !important; padding-left: 20px; }
        .ecommerce-dropdown:hover .ecommerce-dropdown-content { display: block; }

        /* TABLA CON SCROLL */
        .table-fix-height {
            max-height: 65vh; overflow-y: auto; border-radius: 15px;
            border: 1px solid rgba(255,255,255,0.1); box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        .table { margin-bottom: 0; width: 100%; border-collapse: separate; border-spacing: 0; }
        .table thead th {
            position: sticky; top: 0; z-index: 10; background-color: var(--surface) !important;
            color: var(--accent) !important; text-transform: uppercase; font-size: 0.75rem;
            padding: 12px; border-bottom: 2px solid var(--accent);
        }
        .table tbody td {
            background-color: rgba(30, 41, 59, 0.6); vertical-align: middle;
            border-bottom: 1px solid rgba(255,255,255,0.05); font-size: 0.85rem; padding: 8px;
        }
        .table tbody tr:hover td { background-color: rgba(56, 189, 248, 0.1); }

        /* BOTONES ACCIÓN (Estilo del programa anterior) */
        .btn-action {
            display: block; width: 100%; padding: 4px 8px; margin-bottom: 3px;
            font-size: 0.7rem; font-weight: 700; text-decoration: none; border-radius: 6px;
            transition: all 0.2s; text-align: center; border: 1px solid; white-space: nowrap;
        }
        .btn-red { color: var(--danger); border-color: var(--danger); background: rgba(239, 68, 68, 0.1); }
        .btn-red:hover { background: var(--danger); color: #fff !important; }

        /* PANELES */
        .info-panel {
            background: var(--surface); border-radius: 15px; padding: 15px;
            border: 1px solid rgba(255,255,255,0.05); margin-bottom: 15px;
        }
        .form-control {
            background-color: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: white;
        }
        .form-control:focus {
            background-color: rgba(0,0,0,0.5); border-color: var(--accent); color: white; box-shadow: none;
        }

        @media print {
            .navbar-custom, .ecommerce-menu, .no-print { display: none !important; }
            .table-fix-height { max-height: none; overflow: visible; }
            body { padding-top: 0; background: white; color: black !important; }
            * { color: black !important; }
        }
    </style>
    <script>
        function printe() { window.print(); }
        
        // Función para confirmar borrado (Estilo Jquery-Confirm)
        function ConfirmarBorrar(id) {
            $.confirm({
                title: 'Confirmar',
                content: '¿Seguro que desea eliminar esta visita?',
                theme: 'modern',
                buttons: {
                    confirm: {
                        text: 'Eliminar',
                        btnClass: 'btn-red',
                        action: function(){
                            window.location.href = "borrar_visita_vendedor.php?id=" + id;
                        }
                    },
                    cancel: {
                        text: 'Cancelar'
                    }
                }
            });
        }
    </script>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-custom">
    <div class="container-fluid">
        <a class="navbar-brand d-flex align-items-center gap-2" href="#">
            <img src="../sevencorp/imagen/brand_logo.png" height="30" alt="Logo">
            <span class="d-none d-md-block fw-bold text-white" style="font-size: 14px;">DASHBOARD</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <i class="fas fa-bars text-accent"></i>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav w-100 align-items-center justify-content-end gap-2">
                <li class="nav-item"><a class="nav-link" href="panel.php" id="menu"><i class="fas fa-home me-1"></i> Menu</a></li>
                <li class="nav-item"><a class="nav-link" href="buscar_vendedores.php" id="volver"><i class="fas fa-undo me-1"></i> Volver</a></li>
                <li class="nav-item"><a class="nav-link" href="#" onclick="printe()" id="Imprimir"><i class="fas fa-print me-1"></i> Imprimir</a></li>
                <li class="nav-item border-start border-secondary ps-3">
                    <span class="fw-bold" style="color: var(--gold) !important; font-size: 13px;">
                        <?php echo isset($_SESSION['porcentaje']) ? "VIGENTE: " . number_format((1 - $_SESSION['porcentaje']) * 100, 0) . "%" : ""; ?>
                    </span>
                </li>
                <li class="nav-item"><a class="btn-logout text-decoration-none" href="logout.php"><i class="fas fa-power-off me-1"></i> SALIR</a></li>
            </ul>
        </div>
    </div>
</nav>

<!-- MENÚ PRINCIPAL -->
<div class="container-fluid mt-3">
    <div class="ecommerce-menu" id="botones-menu">
        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Ventas</button><div class="ecommerce-dropdown-content"><a href="buscar_clientes.php" target="_blank">Ventas</a><a href="buscar_clientes_actual.php">Ventas Nuevo</a><a href="dashboard_ventas.php" target="_blank">Dashboard Ventas</a><a href="pedidos_web.php">Pedidos WEB</a><a href="pedido_accion.php">Pedidos</a><a href="devoluciones_sin_entregar.php">Devoluciones Pendientes</a><a href="devoluciones_entregadas.php">Devoluciones Completadas</a><a href="reporte_devoluciones_productos.php">Reporte Total Devoluciones</a><a href="https://api.whatsapp.com/send?phone=584127021516" target="_blank">WhatsApp</a></div></div>
        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Facturas</button><div class="ecommerce-dropdown-content"><a href="facturas.php" target="_blank">Facturas</a><a href="https://www.one4cars.com/pendientes_foto.php" target="_blank">Facturas sin Foto</a><a href="https://www.one4cars.com/lista_facturas.php" target="_blank">Lista Facturas</a><a href="https://www.one4cars.com/limpiar_fotos.php" target="_blank">Limpiar Fotos</a></div></div>
        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Clientes</button><div class="ecommerce-dropdown-content"><a href="crm_visitas.php">CRM Clientes</a><a href="https://www.one4cars.com/aprobadora_clientes.php">Aprobar Clientes</a><a href="dashboard_clientes.php">Dashboard Clientes</a><a href="https://www.one4cars.com/buscar/puntos_de_venta_modificados.php">Clientes Perfil</a><a href="clientes_nuevos.php">Nuevos Clientes</a><a href="buscar_clientes_vendedores.php">Clientes con Facturas</a><a href="encuesta.php">Encuesta Clientes</a><a href="actualizar_dias_pago.php">Actualizar Dias Pago</a></div></div>
        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Visitas</button><div class="ecommerce-dropdown-content"><a href="reporte_clientes_por_visitar.php">Clientes por Visitar (General)</a><a href="dashboard_visitas.php">Dashboard Visitas</a><a href="reporte_clientes_por_visitar_por_zona.php">Clientes por Visitar (Zona)</a><a href="reporte_clientes_por_visitar_por_vendedor.php">Clientes por Visitar (Vendedor)</a><a href="calendario_visitas.php">Visitas Realizadas</a><a href="calendario_por_visitar.php">Visitas Planificadas</a><a href="calendario_por_visitar_todos.php">Todos los Calendarios</a><a href="buscar_zonas.php">Zonas de Clientes</a><a href="clientes_historico_compras_por_zona.php">Histórico Compras por Zona</a></div></div>
        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Productos</button><div class="ecommerce-dropdown-content"><a href="productos.php">Gestión de Productos</a><a href="dashboard_productos.php">Dashboard Productos</a><a href="https://one4cars.com/sevencorpweb/productos_transito_web.php?vendedor=jcabral69">Producto Transito</a><a href="dashboard_almacen.php">Dashboard Almacen</a><a href="editar_productos.php" target="_blank">Editar Productos</a><a href="catalogos.php">Catálogo</a><a href="modelos_toyota.php">Modelos Toyota</a><a href="busqueda_modelos.php">Buscar Modelos</a><a href="modelo_crear.php">Crear Modelo</a><a href="buscar_modelos.php">Editar Modelo</a><a href="estadistica_modelos.php">Estadísticas de Modelos</a><a href="devoluciones.php">Devoluciones de Productos</a><a href="empaques_totales.php">Empaques</a></div></div>
        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Precios</button><div class="ecommerce-dropdown-content"><a href="https://www.one4cars.com/sevencorpweb/menu_precios.php">Listas Precios Nuevo</a><a href="elegir_precio_lista.php">Listas Generales</a><a href="elegir_precio_lista_por_marca.php">Listas por Marca</a><a href="lista_precios_detales_web.php">Listas Preimpresas</a><a href="historia_dolar.php">Historial Dólar</a></div></div>
        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Almacén</button><div class="ecommerce-dropdown-content"><a href="almacen.php">Gestión General</a><a href="dashboard_almacen.php">Dashboard Almacen</a><a href="despacho.php" target="_blank">Despachos</a><a href="reporte_pendientes_por_cliente.php">Productos por Despachar</a><a href="reporte_productos_pendientes.php">Listado por Despachar</a><a href="actualiza_cantidad_despachada.php">Actualiza Despacho</a><a href="pedidos_almacen.php" target="_blank">Pedidos al Almacén</a><a href="reporte_fallas_oficina.php">Pedidos a Almacén (Fallas)</a></div></div>
        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Inventario</button><div class="ecommerce-dropdown-content"><a href="inventario.php">Inventario Actual</a><a href="dashboard_reposicion_inventario.php">Dashboard Inventario</a><a href="toma_inventario.php">Toma de Inventario</a><a href="reportes_inventario_vista.php">Reporte Inventario Oficina</a><a href="reportes_inventario_vista_almacen.php">Reporte Inventario Almacén</a><a href="reporte_inventario_existencias.php">Reporte de Existencias</a><a href="reportes_inventario_sobre_existencia.php">Reporte Exceso Existencias</a></div></div>
        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Proveedores</button><div class="ecommerce-dropdown-content"><a href="buscar_proveedores_todos.php">Buscar Proveedores</a><a href="dashboard_proveedores.php">Dashboard Proveedores</a><a href="proveedores_crear.php">Agregar Proveedor</a><a href="reporte_fallas_proveedores.php">Reporte Fallas a Fábrica</a><a href="listar_oc_pendientes_todos.php">Pedidos en Fabricación</a><a href="pedido_transito_china.php">Pedidos en Tránsito China</a><a href="buscar_proveedores_transferencias.php">Reporte Transferencias</a></div></div>
        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Compras</button><div class="ecommerce-dropdown-content"><a href="buscar_proveedores_old.php">Compras Proveedores</a><a href="codigos_arancelarios.php">Codigos Arancelarios</a><a href="buscar_pedidos_elegidos_cotizaciones_proveed.php">Cotizaciones Elegidas</a><a href="comparacion_productos_elegidos_cotizaciones_proveed.php">Comparación de Productos</a><a href="comparacion_cotizaciones_proveedores.php">Comparación de Cotizaciones</a><a href="elegir_productos_proveedor.php">Productos Económicos</a><a href="activar_transito.php">Activar Productos</a><a href="fletes.php">Gestión de Fletes</a><a href="compras_mercancia_por_producto.php"> Compras Mercancia</a><a href="registrar_entradas.php"> Registrar Entradas</a></div></div>
        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Web</button><div class="ecommerce-dropdown-content"><a href="https://www.one4cars.com/admin_blog.php" target="_blank">BLOG</a><a href="https://www.one4cars.com/sevencorp" target="_blank">Ventas Web (SevenCorp)</a><a href="https://www.one4cars.com/sevencorpweb" target="_blank">Gerencia Web</a><a href="https://www.one4cars.com/mayoristas" target="_blank">Detalles (Mayoristas)</a><a href="../ruta51/panel.php?usuario=RUTA51" target="_blank">Ruta 51 (Nuevo)</a><a href="https://calendar.google.com/calendar/u/3/r" target="_blank">Calendario Google</a><a href="retirar_pagos.php">Retirar Pagos (Vendedores)</a></div></div>
        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Vendedores</button><div class="ecommerce-dropdown-content"><a href="buscar_vendedores.php">Gestión de Vendedores</a><a href="vendedores_con_comision_pendiente.php" target="_blank">Comisiones Pendientes</a><a href="abrir_reportes_vendedores.php" target="_blank">Estados de Cuenta</a><a href="https://www.one4cars.com/sevencorp" target="_blank">Panel de Ventas Web</a><a href="dashboard_vendedores.php">Dashboard Vendedores</a><a href="retirar_pagos.php">Retiro de Pagos</a></div></div>
        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Registros</button><div class="ecommerce-dropdown-content"><a href="../consultapanimport/registrodineropanimport.php" target="_blank">Panimport</a><a href="../consultaweblocal2/registrodineroruta51.php" target="_blank">Ruta 51</a><a href="../consultaweblocal2/registrodinero.php" target="_blank">SevenCorp</a><a href="control_dolar.php" target="_blank">Dólar</a></div></div>
    </div>
</div>

<!-- CONTENIDO PRINCIPAL -->
<div class="container-fluid">

    <!-- Panel de Información -->
    <div class="info-panel shadow-sm">
        <div class="row align-items-center">
            <div class="col-md-8">
                <span class="badge bg-primary mb-2">REPORTE DE VISITAS</span>
                <h4 class="fw-bold mb-1 text-white">
                    <?php echo htmlspecialchars($_SESSION['nombre']); ?>
                </h4>
                <p class="text-muted mb-0 small">
                    <i class="fas fa-calendar-alt me-1"></i> <?php echo $nombreMesActual . " " . $anioActual; ?> | 
                    <i class="fas fa-id-card me-1"></i> <?php echo $_SESSION['cedula_vendedor']; ?>
                </p>
            </div>
            <div class="col-md-4 text-md-end">
                <a href="../panimport/reporte_facturas_vendedores.php?nombre=<?php echo $_SESSION['nombre']?>&id_vendedor=<?php echo $_SESSION['id_vendedor']?>" class="btn btn-outline-light btn-sm">
                    <i class="fas fa-external-link-alt me-1"></i> Ver Reporte Facturas
                </a>
            </div>
        </div>
    </div>

    <?php
    // Lógica de Búsqueda y Paginación
    $search_keyword = '';
    if(!empty($_POST['search']['keyword'])) {
        $search_keyword = $_POST['search']['keyword'];
    }

    // Consulta SQL
    $sql = 'SELECT * FROM eventoscalendar  
            WHERE id_vendedor = "'.$id_vendedor.'" 
            AND MONTH(fecha_inicio) = MONTH(CURDATE()) 
            AND YEAR(fecha_inicio) = YEAR(CURDATE())';
    
    if(!empty($search_keyword)) {
        $sql .= ' AND (nombres LIKE :keyword OR vendedor LIKE :keyword)';
    }
    
    $sql .= ' ORDER BY fecha_inicio DESC';

    // Paginación
    $per_page_html = '';
    $page = 1;
    $start = 0;
    if(!empty($_POST["page"])) {
        $page = $_POST["page"];
        $start = ($page-1) * NRO_REGISTROS;
    }
    $limit = " limit " . $start . "," . NRO_REGISTROS;
    
    $pagination_statement = $pdo_conn->prepare($sql);
    if(!empty($search_keyword)) {
        $pagination_statement->bindValue(':keyword', '%' . $search_keyword . '%', PDO::PARAM_STR);
    }
    $pagination_statement->execute();

    $row_count = $pagination_statement->rowCount();
    if(!empty($row_count)){
        $per_page_html .= "<div style='text-align:center;margin:20px 0px;' class='no-print'>";
        $page_count = ceil($row_count/NRO_REGISTROS);
        if($page_count > 1) {
            for($i=1; $i<=$page_count; $i++){
                if($i == $page){
                    $per_page_html .= '<input type="submit" name="page" value="' . $i . '" class="btn btn-sm btn-primary mx-1" />';
                } else {
                    $per_page_html .= '<input type="submit" name="page" value="' . $i . '" class="btn btn-sm btn-outline-secondary mx-1" />';
                }
            }
        }
        $per_page_html .= "</div>";
    }
    
    $query = $sql.$limit;
    $pdo_statement = $pdo_conn->prepare($query);
    if(!empty($search_keyword)) {
        $pdo_statement->bindValue(':keyword', '%' . $search_keyword . '%', PDO::PARAM_STR);
    }
    $pdo_statement->execute();
    $resultados = $pdo_statement->fetchAll();
    ?>

    <!-- Buscador -->
    <form name='frmSearch' action='' method='post' class="mb-3 no-print">
        <div class="row justify-content-end">
            <div class="col-md-4">
                <div class="input-group">
                    <input type="text" class="form-control" placeholder="Buscar cliente..." name='search[keyword]' value="<?php echo $search_keyword; ?>" id='keyword'>
                    <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i></button>
                </div>
            </div>
        </div>
    </form>

    <!-- TABLA DE RESULTADOS -->
    <div class="table-fix-height mb-4">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th class="text-center">Fecha</th>  
                    <th class="text-center">Cliente</th> 
                    <th class="text-center">Vendedor</th>       
                    <th class="text-center">Monto</th>  
                    <th class="text-center">Acción</th> 
                </tr>
            </thead>
            <tbody>
            <?php
            if(!empty($resultados)) {
                foreach($resultados as $row) {
                    $valores_fecha_reg = explode('-', $row['fecha_inicio']);
                    $fecha_reg = $valores_fecha_reg[2]."-".$valores_fecha_reg[1]."-".$valores_fecha_reg[0];
            ?>
                <tr>
                    <td class="text-center text-white"><?php echo $fecha_reg; ?></td>
                    <td class="text-center fw-bold text-info"><?php echo $row['nombres']; ?></td>  
                    <td class="text-center text-muted"><?php echo $row['vendedor']; ?></td>                   
                    <td class="text-center text-success fw-bold"><?php echo $row['monto']; ?></td>           
                    <td class="text-center">
                        <!-- BOTÓN CON ESTILO DEL PROGRAMA ANTERIOR (BOTE DE BASURA) -->
                        </a>
                    </td>
                </tr>
            <?php
                }
            } else {
                echo "<tr><td colspan='5' class='text-center text-muted py-4'>No se encontraron visitas registradas este mes.</td></tr>";
            }
            ?>
            </tbody>
        </table>
    </div>
    <?php echo $per_page_html; ?>

</div> <!-- Container -->

</body>
</html>