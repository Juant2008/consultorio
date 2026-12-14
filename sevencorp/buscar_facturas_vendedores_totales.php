<?php
session_start();
define("NRO_REGISTROS", 1000);
require_once('coneccion/conexion.php');

// Si se cerro la sesión por otro lado
$definido = isset($_SESSION['usuario']);
date_default_timezone_set("America/caracas");

if ($definido == false) {
    header("Location:error1.php");
    exit();
}

// Funciones para obtener tasas de dólar con caché
function obtener_dolar_con_cache($type) {
    $cache_key = 'dolar_' . $type;
    $cache_time_key = 'dolar_' . $type . '_time';
    $cache_duration = 900; 

    if (isset($_SESSION[$cache_key], $_SESSION[$cache_time_key]) && (time() - $_SESSION[$cache_time_key] < $cache_duration)) {
        return (float) $_SESSION[$cache_key];
    }

    $url = ($type === 'oficial') ? "https://api.dolarvzla.com/public/exchange-rate" : (($type === 'paralelo') ? "https://ve.dolarapi.com/v1/dolares/oficial" : "https://ve.dolarapi.com/v1/dolares/binance");
    
    $get_fallback = function() use ($cache_key) {
        return (isset($_SESSION[$cache_key]) && is_numeric($_SESSION[$cache_key])) ? (float) $_SESSION[$cache_key] : 0.0;
    };

    $context = stream_context_create(['http' => ['timeout' => 2]]);
    $response = @file_get_contents($url, false, $context);

    if ($response === false) return $get_fallback();

    $data = json_decode($response, true);
    $valor = ($type === 'oficial') ? ($data['current']['usd'] ?? 0.0) : ($data['promedio'] ?? 0.0);

    if ($valor <= 0) return $get_fallback();

    $_SESSION[$cache_key] = (float) $valor;
    $_SESSION[$cache_time_key] = time();
    return (float) $valor;
}

function obtenerDolarOficial() { return obtener_dolar_con_cache('oficial'); }
function obtenerDolarParalelo() { return obtener_dolar_con_cache('paralelo'); }
function obtenerDolarBinance() { return obtener_dolar_con_cache('binance'); }

$dolarOficial = obtenerDolarOficial();
$dolarParalelo = obtenerDolarParalelo();
$dolarBinance = obtenerDolarBinance();
$_SESSION['dolarOficial'] = $dolarOficial;
$_SESSION['dolarBinance'] = $dolarBinance;

$diferencia = 0;
if ($dolarParalelo != 0) {
    $diferencia = number_format((1 - ($dolarOficial / $dolarParalelo)) * 100, 2); 
}

// Lógica de Vendedor (Soporte para selector superior y GET/SESSION)
if(isset($_GET['buscar_vendedor_id']) && !empty($_GET['buscar_vendedor_id'])){
    $id_vendedor = $_GET['buscar_vendedor_id'];
    $_SESSION['id_vendedor'] = $id_vendedor;
} elseif(isset($_GET['id_vendedor']) && !empty($_GET['id_vendedor'])){
	$id_vendedor = $_GET['id_vendedor'];
	$_SESSION['id_vendedor'] = $_GET['id_vendedor'];   
} else {
	$id_vendedor = $_SESSION['id_vendedor'] ?? '';
}	

$id_vendedor_actual = $_SESSION['id_vendedor'] ?? '';

if (!empty($id_vendedor_actual)) {
    $sql2 = 'SELECT * FROM tab_vendedores WHERE id_vendedor = ?';
    $query2 = $pdo_conn->prepare($sql2); 
    $query2->execute([$id_vendedor_actual]); 
    $result = $query2->fetch(PDO::FETCH_OBJ);

    if($result) { 
        $_SESSION['vendedor'] = $result->nombre;
        $_SESSION['celular_vendedor'] = $result->celular_vendedor;
        $_SESSION['cedula_vendedor'] = $result->cedula_vendedor;
        $_SESSION['nombre'] = $result->nombre;
        $_SESSION['direccion'] = $result->direccion;
        $vendedor = $result->nombre;
        $nombre = $result->nombre;
        $direccion = $result->direccion;
        $telefono_vendedor = $result->telefono_vendedor ?? '';
        $celular_vendedor = $result->celular_vendedor;
        $cedula_vendedor = $result->cedula_vendedor;
        $rif = $result->rif ?? '';
    }
}

// Obtener listado de vendedores activos para el selector superior dinámico
$stmt_all_v = $pdo_conn->prepare("SELECT id_vendedor, nombre FROM tab_vendedores WHERE LOWER(activo) = 'si' ORDER BY nombre ASC");
$stmt_all_v->execute();
$todos_los_vendedores = $stmt_all_v->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>SevenCorp - Facturas Totales Vendedor - Lista</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="css/jquery-confirm.css"/>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="js/jquery-confirm.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<link rel="shortcut icon" href="imagen/avatar.png" />
<meta name="viewport" content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">

<style type="text/css">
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

    body, h1, h2, h3, h4, h5, h6, p, div, span, td, th, a, li, b, strong, small {
        color: var(--white);
    }

    .text-primary, .text-info { color: var(--accent) !important; }
    .text-success { color: var(--success) !important; }
    .text-danger { color: var(--danger) !important; }
    .text-warning { color: var(--gold) !important; }
    .text-muted { color: var(--gray) !important; }
    
    .navbar-custom {
        background: rgba(15, 23, 42, 0.98);
        border-bottom: 1px solid rgba(255,255,255,0.1);
        position: fixed;
        top: 0; width: 100%; z-index: 2000;
        padding: 1px 0;
        box-shadow: 0 4px 30px rgba(0, 0, 0, 0.5);
    }

    .nav-link { color: var(--gray) !important; transition: 0.3s; font-weight: 300; font-size: 12px; }
    .nav-link:hover { color: var(--accent) !important; }

    .btn-logout {
        background: rgba(239, 68, 68, 0.2);
        color: #fff !important;
        border: 1px solid var(--danger);
        padding: 4px 12px;
        border-radius: 50px;
        font-weight: 300;
        transition: 0.3s;
        font-size: 9px;
    }
    .btn-logout:hover { background: var(--danger); }

    .ecommerce-menu {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 1px;
        padding: 1px;
        background: var(--surface);
        border-radius: 15px;
        border: 1px solid rgba(255,255,255,0.05);
        margin-bottom: 25px;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.3);
        position: relative;
        z-index: 1500; 
        overflow: visible !important; 
    }

    .ecommerce-dropdown { position: relative; display: inline-block; }

    .ecommerce-dropbtn {
        background: transparent;
        color: var(--accent) !important;
        border: 1px solid rgba(56, 189, 248, 0.2);
        padding: 5px 8px;
        border-radius: 50px;
        cursor: pointer;
        font-size: 9px;
        font-weight: 300;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        transition: all 0.3s ease;
        white-space: nowrap;
    }

    .ecommerce-dropbtn:hover {
        background: var(--accent);
        color: #000 !important;
        box-shadow: 0 0 10px rgba(56, 189, 248, 0.4);
    }

    .ecommerce-dropdown-content {
        display: none;
        position: absolute;
        background-color: var(--surface); 
        min-width: 220px;
        box-shadow: 0 10px 40px rgba(0,0,0,0.9);
        z-index: 99999; 
        border: 1px solid var(--accent);
        border-radius: 12px;
        top: 100%; left: 0; margin-top: 0; padding: 1px 0;
    }

    .ecommerce-dropdown::after {
        content: ""; position: absolute; top: 100%; left: 0; width: 100%; height: 15px; display: block;
    }

    .ecommerce-dropdown-content a {
        color: var(--white) !important;
        padding: 8px 15px;
        text-decoration: none;
        display: block;
        font-size: 10px;
        border-bottom: 1px solid rgba(255,255,255,0.05);
        transition: 0.2s;
        text-align: left;
    }

    .ecommerce-dropdown-content a:hover {
        background-color: rgba(56, 189, 248, 0.2);
        color: var(--accent) !important;
        padding-left: 20px;
    }

    .ecommerce-dropdown:hover .ecommerce-dropdown-content { display: block; }

    .table {
        margin-bottom: 0; 
        width: 100%;
        border-collapse: separate; 
        border-spacing: 0;
    }

    .table thead th {
        position: sticky;
        top: 0;
        z-index: 10;
        background-color: var(--surface) !important; 
        color: var(--accent) !important;
        text-transform: uppercase;
        font-size: 0.75rem;
        padding: 12px;
        border-bottom: 2px solid var(--accent);
        box-shadow: 0 2px 5px rgba(0,0,0,0.5);
    }

    .table tbody td {
        background-color: rgba(30, 41, 59, 0.6);
        vertical-align: middle;
        border-bottom: 1px solid rgba(255,255,255,0.05);
        font-size: 0.65rem;
        padding: 8px;
    }

    .table tbody tr:hover td {
        background-color: rgba(56, 189, 248, 0.1);
    }

    .btn-action {
        display: block;
        width: 100%;
        padding: 1px 1px;
        margin-bottom: 3px;
        font-size: 0.7rem;
        font-weight: 300;
        text-decoration: none;
        border-radius: 6px;
        transition: all 0.2s;
        text-align: center;
        border: 1px solid;
        white-space: nowrap;
    }
    
    .btn-green { color: var(--success); border-color: var(--success); background: rgba(16, 185, 129, 0.1); }
    .btn-green:hover { background: var(--success); color: #000 !important; }
    
    .btn-blue { color: var(--accent); border-color: var(--accent); background: rgba(56, 189, 248, 0.1); }
    .btn-blue:hover { background: var(--accent); color: #000 !important; }
    
    .btn-gold { color: var(--gold); border-color: var(--gold); background: rgba(245, 158, 11, 0.1); }
    .btn-gold:hover { background: var(--gold); color: #000 !important; }
    
    .btn-red { color: var(--danger); border-color: var(--danger); background: rgba(239, 68, 68, 0.1); }
    .btn-red:hover { background: var(--danger); color: #fff !important; }

    .info-panel {
        background: var(--surface);
        border-radius: 15px;
        padding: 15px;
        border: 1px solid rgba(255,255,255,0.05);
        margin-bottom: 15px;
    }

    .form-control, .form-select {
        background-color: rgba(0,0,0,0.3);
        border: 1px solid rgba(255,255,255,0.1);
        color: white;
    }
    .form-control:focus, .form-select:focus {
        background-color: rgba(0,0,0,0.5);
        border-color: var(--accent);
        color: white;
        box-shadow: none;
    }

    @media print {
        .navbar-custom, .ecommerce-menu, .no-print { display: none !important; }
        body { padding-top: 0; background: white; color: black !important; }
        * { color: black !important; }
    }
</style>
<script>
function printe(){
  document.getElementById("Imprimir").style.display='none';
  window.print();
  document.getElementById("Imprimir").style.display='inline';
}
function abrirFoto(url) {
    if(url) { window.open(url, '_blank'); }
}
</script>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-custom">
    <div class="container-fluid">
        <a class="navbar-brand d-flex align-items-center gap-2" href="#">
            <img src="../sevencorp/imagen/brand_logo.png" height="30" alt="Logo">
            <span class="d-none d-md-block fw-bold text-white" style="font-size: 14px;">SevenCorp - Facturas Totales Vendedor</span>
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <i class="fas fa-bars text-accent"></i>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav w-100 align-items-center justify-content-end gap-2">
                <li class="nav-item"><a class="nav-link" href="panel.php"><i class="fas fa-home me-1"></i> Menu</a></li>
                <li class="nav-item"><a class="nav-link" href="buscar_vendedores.php" id="volver"><i class="fas fa-undo me-1"></i> Volver</a></li>
                <li class="nav-item"><a class="nav-link" href="#" id="Imprimir" onclick="printe()"><i class="fas fa-print me-1"></i> Imprimir</a></li>
                <li class="nav-item">
                    <a class="btn-logout text-decoration-none" href="logout.php"><i class="fas fa-power-off me-1"></i> SALIR</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- MENÚ PRINCIPAL DESPLEGABLE -->
<div class="container-fluid mt-3 no-print">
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
        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Vendedores</button>
            <div class="ecommerce-dropdown-content">
                <a href="buscar_vendedores.php">Gestión de Vendedores</a>
                <a href="vendedores_con_comision_pendiente.php" target="_blank">Comisiones Pendientes</a>                
                <a href="abrir_reportes_vendedores.php" target="_blank">Estados de Cuenta</a>
                <a href="https://www.one4cars.com/sevencorp" target="_blank">Panel de Ventas Web</a>
                <a href="dashboard_vendedores.php">Dashboard Vendedores</a>
                <a href="retirar_pagos.php">Retiro de Pagos</a></div></div>
        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Registros</button><div class="ecommerce-dropdown-content"><a href="../consultapanimport/registrodineropanimport.php" target="_blank">Panimport</a><a href="../consultaweblocal2/registrodineroruta51.php" target="_blank">Ruta 51</a><a href="../consultaweblocal2/registrodinero.php" target="_blank">SevenCorp</a><a href="control_dolar.php" target="_blank">Dólar</a></div></div>
    </div>
</div>

<div class="container-fluid">
   <!-- Panel de Información del Vendedor y Buscador dinámico con selector activo -->
   <div class="info-panel shadow-sm">
        <div class="row align-items-center g-3">
            <div class="col-md-5">
                <h4 class="fw-bold mb-1 text-white"><?php echo htmlspecialchars($nombre ?? 'Seleccione un Vendedor'); ?></h4>
                <p class="text-muted mb-0 small">
                    <i class="fas fa-id-card me-0"></i> Cédula/Rif: <?php echo htmlspecialchars($rif ?: $cedula_vendedor ?? 'N/D'); ?> | 
                    <i class="fas fa-map-marker-alt me-0"></i> <?php echo htmlspecialchars($direccion ?? 'N/D'); ?> |
                    <i class="fas fa-phone me-0"></i> <?php echo htmlspecialchars($celular_vendedor ?? $telefono_vendedor ?? 'N/D'); ?>
                </p>
            </div>
            
            <div class="col-md-7">
                <form method="GET" action="" class="row g-2 justify-content-end">
                    <div class="col-auto">
                        <select name="buscar_vendedor_id" class="form-select form-select-sm" required>
                            <option value="">-- Buscar / Seleccionar Vendedor Activo --</option>
                            <?php foreach ($todos_los_vendedores as $v): ?>
                                <option value="<?php echo $v['id_vendedor']; ?>" <?php echo ($id_vendedor_actual == $v['id_vendedor']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($v['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search me-1"></i> Cargar Vendedor</button>
                    </div>
                </form>
            </div>

            <div class="col-12 border-top border-secondary pt-2 mt-2">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="badge bg-secondary p-2 me-2">TASA OFICIAL: Bs. <?php echo number_format($dolarOficial, 2); ?></span>
                        <span class="badge bg-warning text-dark p-2">PARALELO: Bs. <?php echo number_format($dolarParalelo, 2); ?></span>
                    </div>
                    <div>
                        <span class="text-muted small fw-bold me-2">DIFERENCIA:</span>
                        <span class="h6 fw-bold text-info"><?php echo $diferencia; ?>%</span>
                    </div>
                </div>
            </div>
        </div>
    </div>		

  <div class="row mb-3">
    <div class="col-md-12">
      <h2>Vendedores - Facturas Totales Vendedor - Lista</h2>
    </div>
  </div>

  <div class="row">
    <div class="col-md-12">
<div class="panel-body">
<?php
  if (empty($id_vendedor_actual)):
?>
    <div class="alert alert-warning text-center">Por favor, seleccione un vendedor en el buscador superior para ver sus facturas totales.</div>
<?php 
  else:
    $search_keyword = '';
    if(!empty($_POST['search']['keyword'])) {
        $search_keyword = $_POST['search']['keyword'];
    }
    
    $sql = 'SELECT *, a.descuento_pago, a.fecha_reg, a.zona, a.vendedor as vendedor, a.total_desc as total_desc, a.total as total
    FROM tab_facturas as a 
    INNER JOIN tab_clientes as b on a.id_cliente=b.id_cliente 
    WHERE (a.nro_factura LIKE :keyword OR a.fecha_reg LIKE :keyword OR a.nombres LIKE :keyword OR a.vendedor LIKE :keyword OR a.total LIKE :keyword OR a.descuento LIKE :keyword OR a.total_desc LIKE :keyword) 
    AND anulado = "no" AND a.id_vendedor = :id_vendedor
    ORDER BY a.fecha_reg DESC, a.id_factura DESC';
    
    /* Pagination Code starts */
    $per_page_html = '';
    $page = 1;
    $start = 0;
    if(!empty($_POST["page"])) {
        $page = $_POST["page"];
        $start = ($page-1) * NRO_REGISTROS;
    }
    $limit = " LIMIT " . $start . "," . NRO_REGISTROS;
    
    $pagination_statement = $pdo_conn->prepare($sql);
    $pagination_statement->bindValue(':keyword', '%' . $search_keyword . '%', PDO::PARAM_STR);
    $pagination_statement->bindValue(':id_vendedor', $id_vendedor_actual, PDO::PARAM_INT);
    $pagination_statement->execute();

    $row_count = $pagination_statement->rowCount();
    if(!empty($row_count)){
        $per_page_html .= "<div style='text-align:center;margin:20px 0px;' class='no-print'>";
        $page_count = ceil($row_count/NRO_REGISTROS);
        if($page_count > 1) {
            for($i=1;$i<=$page_count;$i++){
                if($i == $page){
                    $per_page_html .= '<input type="submit" name="page" value="' . $i . '" class="btn btn-sm btn-primary mx-1" />';
                } else {
                    $per_page_html .= '<input type="submit" name="page" value="' . $i . '" class="btn btn-sm btn-outline-secondary mx-1" />';
                }
            }
        }
        $per_page_html .= "</div>";
    }
    
    $query = $sql . $limit;
    $pdo_statement = $pdo_conn->prepare($query);
    $pdo_statement->bindValue(':keyword', '%' . $search_keyword . '%', PDO::PARAM_STR);
    $pdo_statement->bindValue(':id_vendedor', $id_vendedor_actual, PDO::PARAM_INT);
    $pdo_statement->execute();
    $resultados = $pdo_statement->fetchAll();

    // Actualizaciones automáticas requeridas por el sistema
    try {
        $sql3 = 'UPDATE tab_facturas a SET a.comision_cliente_nuevo = a.comision*0.02 WHERE fecha_reg = (SELECT MIN(fecha_reg) FROM tab_facturas b WHERE a.id_cliente = b.id_cliente)';
        $query2 = $pdo_conn->prepare($sql3); 
        $query2->execute(); 

        $sql4 = 'UPDATE tab_facturas a SET a.comision_por_despacho = ROUND(a.total_desc*0.02, 2) WHERE zona = "LA GUAIRA" OR zona = "HIGUEROTE"';
        $query2 = $pdo_conn->prepare($sql4); 
        $query2->execute(); 
    } catch(PDOException $e) {}
?>
<form name='frmSearch' action='' method='post'>
<div class="row mb-3 no-print">
  <div class="col-lg-6">
    <a href="historial_cobro_vendedor.php?id_vendedor=<?php echo $_SESSION['id_vendedor'] ?>&nombre=<?php echo $_SESSION['nombre'] ?>&cedula_vendedor=<?php echo $_SESSION['cedula_vendedor'] ?>&direccion=<?php echo $_SESSION['direccion'] ?>&telefono_vendedor=<?php echo $_SESSION['telefono_vendedor'] ?>&celular_vendedor=<?php echo $_SESSION['celular_vendedor'] ?>" class="btn btn-sm btn-outline-success me-2">Historial Vendedor</a>
    <a href="analisis_clientes.php" class="btn btn-sm btn-outline-info">Analisis Clientes</a>
  </div>
  <div class="col-lg-6">
    <div class="input-group">
      <input type="text" class="form-control" placeholder="Busqueda..." name='search[keyword]' value="<?php echo $search_keyword; ?>" id='keyword' maxlength='50'>
      <button class="btn btn-outline-secondary" type="submit"><span class="glyphicon glyphicon-search"><i class="fas fa-search"></i></span></button>
    </div>
  </div>
</div>

<div class="table-responsive">
<table class="table align-middle">
  <thead>
	<tr class='th_color'>
	  <th width='1%'>Nota</th>
	  <th width='1%'>Dias</th>	
	  <th width='1%'>Total</th>	
	  <th width='1%'>Abono</th>		  	  
	  <th width='1%'>Total con desc.</th>
	  <th></th>
	  <th width='1%'>Factura Pagada</th>	
	  <th width='1%'>Comision Pagada</th>		    
	  <?php if ($_SESSION['nombre']=="MANUEL FERRAZ") {?>
	  <th width='1%'>Total Nota Cliente</th>	
	  <?php }?>
	  <th width='5%'>Comis</th>
	  <th width='10%'>Accion</th>	
	  <th width='10%'>Ver Notas</th>	 
	  <th width='5%'>Notificaciones</th>
	  <th width='10%'>Cobro</th>
	  <th width='10%'>Abonos</th>	 
	</tr>
  </thead>
  <tbody id='table-body'>
	<?php
	 $total_comision_venta=0;
	 $monto_nuevo=0;
	 $total_por_cobrar_a_tiempo=0;
	 $total_por_cobrar_full=0;
	 $total_comision=0;
	 $total_por_cobrar=0;
	 $total_venta=0;
	 $datetime = new DateTime();
	 $fechaActual = date('Y-m-d');
	 
	 if(!empty($resultados)) {
		foreach($resultados as $row) {
			$valores_fecha_reg = explode('-', $row['fecha_reg']);
			$fecha_reg = (count($valores_fecha_reg) == 3) ? $valores_fecha_reg[2]."-".$valores_fecha_reg[1]."-".$valores_fecha_reg[0] : $row['fecha_reg'];
			
			$total_comision_linea = $row['comision_cliente_nuevo'] + $row['comision_por_despacho'] + $row['comision'];
			$total_por_cobrar = $total_por_cobrar + $row['total_desc'];

			$datetime1 = date_create($fecha_reg);
  			$datetime2 = date_create($fechaActual);
  			$contador = date_diff($datetime1, $datetime2);
    		$differenceFormat = '%a';
	  ?>
	 <tr class='img'>
		<td>
			<div class="small text-start">
				<span class="text-info fw-bold" style="font-size:1.5em">Nota No <?php echo $row['nro_factura']; ?></span><br>
				<?php echo $fecha_reg; ?><br>
				<b><?php echo $row['nombres']; ?><br></b>
				Encargado: <?php echo $row['apellidos'];?><br>
				Tipo: <span class="text-danger"><?php echo $row['tipo'];?></span><br>
				<small><?php echo $row['direccion']; ?> <?php echo $row['celular']; ?></small>
				<?php if($row['abono_bolivares']=='SI' ){?> 
					<br>Abono Bolivares: <span class="text-danger">SI</span>
				 <?php }else{ ?>
					<br>Abono Bolivares: <span class="text-danger">NO</span>
				 <?php } ?> 
				<br><b><?php echo $vendedor;?></b>
			</div>
		</td>

		<td>
			<?php if($row['pagada']=='SI' ){?> 
				<span class="badge bg-success"><?php echo $row['dias_pago']; ?></span>
			<?php }elseif( $contador->format($differenceFormat) > '15' ){?>
				<span class="badge bg-danger"><?php echo $contador->format($differenceFormat); ?></span>
			<?php }elseif( $row['pagada']=='SI' ){?>
				<span class="badge bg-success"><?php echo $dias_pago ?? ''; ?></span>
			<?php }elseif(  $row['pagada']=='NO' ){?>
				<span class="badge bg-warning text-dark"><?php echo $contador->format($differenceFormat); ?></span>
			<?php } ?>
		</td>

		<?php if ( $contador->format($differenceFormat) > '45' and ($row['vendedor'] <> 'MANUEL FERRAZ' or ($row['tipo'] <> 'GRAN MAYOR' or $row['tipo'] <> 'MAYOR')) ) {?>
		  <td align="center"><span class="text-info"><?php echo number_format($row['total'],2,',','.'); ?></span></td>
		  <?php $dias_pago= $contador->format($differenceFormat); ?>
		  <td align="center"><span class="text-white"><?php echo number_format($row['abono_factura'],2,',','.'); ?></span></td>
		  <?php $dias_pago= $contador->format($differenceFormat); ?>	
		  <td align="center"><span class="text-success"><?php echo number_format(($row['total'])-$row['abono_factura'],2,',','.'); ?></span></td>
		  <?php $monto_nuevo=$row['total']/0.80; ?>
		<?php }else{ ?>
		  <?php if($row['abono_bolivares']=='SI' ){?> 
			<td align="center"><span class="text-info"><?php echo number_format($row['total']/0.8,2,',','.'); ?></span></td>
		  <?php }else{ ?>
			<td align="center"><span class="text-info"><?php echo number_format($row['total'],2,',','.'); ?></span></td>
		  <?php } ?> 
		  <?php $dias_pago= $contador->format($differenceFormat); ?>
		  <td align="center"><span class="text-white"><?php echo number_format($row['abono_factura'],2,',','.'); ?></span></td>
		  <?php $dias_pago= $contador->format($differenceFormat); ?>	

		  <?php if($row['abono_bolivares']=='SI' ){?> 
			<td align="center"><span class="text-success"><?php echo number_format($row['total']/0.8-$row['abono_factura'],2,',','.'); ?></span></td>
		  <?php }else{ ?>
			<td align="center"><span class="text-success"><?php echo number_format($row['total']-$row['abono_factura'],2,',','.'); ?></span></td>
		  <?php } ?> 
		<?php } ?>
		<?php $dias_pago= $contador->format($differenceFormat); ?>

		<?php if ( $contador->format($differenceFormat) > '45' and $row['descuento']=='SI' and (($row['vendedor'] <> 'MANUEL FERRAZ' or $row['tipo'] <> 'GRAN MAYOR' or $row['tipo'] <> 'MAYOR')) ) {?>
			<td align="center"><span class="text-warning"><?php echo number_format($row['total']/.8-$row['abono_factura'],2,',','.'); ?></span></td>
			<?php $total_por_cobrar_full=$total_por_cobrar_full+($row['total_desc']/.8); ?>
		<?php }else{
			$total_por_cobrar_a_tiempo=$total_por_cobrar_a_tiempo+$row['total_desc'];
		?>
			<td align="center">0.00</td>
		<?php } ?>

		<?php if ($row['anulado']=='no'){ ?>
			<td><span class="badge bg-success"><?php echo $row['pagada']; ?></span></td>
			<td><span class="badge bg-info"><?php echo $row['comision_pagada']; ?></span></td>   
		<?php }else{?>
			<td><span class="badge bg-danger"><?php echo $row['anulado']; ?></span></td>
			<td><span class="badge bg-info"><?php echo $row['comision_pagada']; ?></span></td> 
		<?php } ?>

		<?php if ($row['vendedor']=="MANUEL FERRAZ" OR $row['vendedor'] =="OFICINA") {?>
			<td align="center"><span class="text-warning"><?php echo number_format(($row['total']/0.80),2); ?></span></td>
			<td></td>
        <?php }else{ ?>
		  <?php if ($row['vendedor']=="MANUEL FERRAZ") {?>
			<td align="center"><span class="text-warning"><?php echo number_format(($row['total']/0.70),2); ?></span></td>     
			<td align="center"><span class="text-warning"><?php echo number_format(($row['total']/0.70)-$row['total'],2); ?></span></td>
			<?php $total_comision_venta=$total_comision_venta+($row['total_desc']/0.70)-$row['total_desc']; ?>
		  <?php }else{?>
			<td align="center"><span class="text-warning"><?php echo number_format($monto_nuevo,2); ?></span></td>     
			<td align="center">
			  <button class="btn btn-sm btn-outline-info py-0 px-1"><?php echo number_format(($row['comision']),2); ?></button>
			  <button class="btn btn-sm btn-outline-info py-0 px-1"><?php echo number_format(($row['comision_2']),2); ?></button>
			  <button class="btn btn-sm btn-outline-info py-0 px-1"><?php echo number_format(($row['comision_8']),2); ?></button>
			</td>	
			<?php $total_comision_venta=$total_comision_venta+($row['total_desc']/0.70)-$row['total_desc']; ?>
		  <?php } ?> 
		<?php } ?>

		<?php 
			$total_comision=$total_comision+$row['comision'];
			$total_venta=$total_venta+$row['total_desc'];			
		?>

		<!-- Columna ACCION (Con soporte para reimpresión Manuel Ferraz incluso si está pagada SI) -->
		<td>
		  <?php if ($_SESSION['vendedor']!=="MANUEL FERRAZ" && $row['pagada'] !== 'SI') {?>
			<a href="factura_reporte.php?id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $row['vendedor']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&nombres=<?php echo $row['nombres']; ?>&direccion=<?php echo $row['direccion']; ?>&abono_factura=<?php echo $row['abono_factura']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&fecha_reg=<?php echo $fecha_reg; ?>&total=<?php echo $row['total'] ;?>&descuento=<?php echo $row['descuento'] ;?>&descuento_pago=<?php echo $row['descuento_pago'] ;?>&total_desc=<?php echo $row['total_desc']; ?>" class="btn-action btn-green">Ver/Factura</a> 

			<a href="factura_full_reporte.php?id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $row['vendedor']; ?>&telefono=<?php echo $row['telefono']; ?>&celular=<?php echo $row['celular']; ?>&cedula=<?php echo $row['cedula']; ?>&nombres=<?php echo $row['nombres']; ?>&direccion=<?php echo $row['direccion']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&fecha_reg=<?php echo $fecha_reg; ?>&total=<?php echo $row['total'] ;?>&zona=<?php echo $row['zona'] ;?>&descuento=<?php echo $row['descuento'] ;?>&descuento_pago=<?php echo $row['descuento_pago'] ;?>&total_desc=<?php echo $row['total_desc']; ?>" class="btn-action btn-blue">Factura/sin/Dcto</a>  

			<a href="factura_full_reporte_15_dias.php?id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $row['vendedor']; ?>&cedula=<?php echo $row['cedula']; ?>&nombres=<?php echo $row['nombres']; ?>&direccion=<?php echo $row['direccion']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&fecha_reg=<?php echo $fecha_reg; ?>&total=<?php echo $row['total'] ;?>&descuento=<?php echo $row['descuento'] ;?>&descuento_pago=<?php echo $row['descuento_pago'] ;?>&total_desc=<?php echo $row['total_desc']; ?>" class="btn-action btn-gold">Factura/15/dias</a>         
            
			<a href="factura_full_reporte_contado.php?id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $row['vendedor']; ?>&cedula=<?php echo $row['cedula']; ?>&nombres=<?php echo $row['nombres']; ?>&direccion=<?php echo $row['direccion']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&fecha_reg=<?php echo $fecha_reg; ?>&total=<?php echo $row['total'] ;?>&descuento=<?php echo $row['descuento'] ;?>&descuento_pago=<?php echo $row['descuento_pago'] ;?>&total_desc=<?php echo $row['total_desc']; ?>" class="btn-action btn-green">Factura Contado</a>  

			<a href="factura_reporte_sin_descuento.php?id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $row['vendedor']; ?>&cedula=<?php echo $row['cedula']; ?>&abono_factura=<?php echo $row['abono_factura']; ?>&nombres=<?php echo $row['nombres']; ?>&direccion=<?php echo $row['direccion']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&fecha_reg=<?php echo $fecha_reg; ?>&total=<?php echo $row['total'] ;?>&descuento=<?php echo $row['descuento'] ;?>&descuento_pago=<?php echo $row['descuento_pago'] ;?>&total_desc=<?php echo $row['total_desc']; ?>" class="btn-action btn-blue">Factura Full</a>     
		  <?php } else {?>
			<a href="factura_reporte.php?id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $row['vendedor']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&nombres=<?php echo $row['nombres']; ?>&direccion=<?php echo $row['direccion']; ?>&abono_factura=<?php echo $row['abono_factura']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&fecha_reg=<?php echo $fecha_reg; ?>&total=<?php echo $row['total'] ;?>&descuento=<?php echo $row['descuento'] ;?>&descuento_pago=<?php echo $row['descuento_pago'] ;?>&total_desc=<?php echo $row['total_desc']; ?>" class="btn-action btn-green">Ver/Factura</a> 

			<a href="factura_reporte_vendedores_clientes.php?id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $row['vendedor']; ?>&cedula=<?php echo $row['cedula']; ?>&nombres=<?php echo $row['nombres']; ?>&celular=<?php echo $row['celular']; ?>&telefono=<?php echo $row['telefono']; ?>&abono_factura=<?php echo $row['abono_factura']; ?>&direccion=<?php echo $row['direccion']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&total=<?php echo $row['total'] ;?>&descuento=<?php echo $row['descuento'] ;?>&descuento_pago=<?php echo $row['descuento_pago'] ;?>&total_desc=<?php echo $row['total_desc']; ?>" class="btn-action btn-gold">Ver/Nota/Ferraz</a> 
		  <?php  } ?>
			
		  <a href="facturas_editar.php?id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $row['vendedor']; ?>&abono_factura=<?php echo $row['abono_factura']; ?>&celular=<?php echo $row['celular']; ?>&cedula=<?php echo $row['cedula']; ?>&zona=<?php echo $row['zona']; ?>&nombres=<?php echo $row['nombres']; ?>&apellidos=<?php echo $row['apellidos']; ?>&direccion=<?php echo $row['direccion']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&fecha_reg=<?php echo $fecha_reg; ?>&total=<?php echo $row['total'] ;?>&descuento=<?php echo $row['descuento'] ;?>&descuento_pago=<?php echo $row['descuento_pago'] ;?>&total_desc=<?php echo $row['total_desc']; ?>" class="btn-action btn-red">Editar Factura</a>
		</td>

		<!-- Columna VER NOTAS / WHATSAPP -->
		<td>
		  <a href="https://api.whatsapp.com/send?phone=<?php echo $row['celular'];?>&text=SALUDOS,%20<?php echo $row['nombres'];?>%20Fue%20recibido%20El%20pedido%20tomado%20por%20el%20vendedor%20<?php echo $row['vendedor'];?>%20,%20fue%20facturado%20%20Satisfactoriamente%20con%20La%20Nota%20Numero%20<?php echo $row['nro_factura'];?>%20por%20un%20monto%20de%20%20$<?php echo number_format($row['total_desc'],2);?>%20y%20será%20despachado%20de%20inmediato%20%20Muchas%20Gracias%20por%20su%20Compra." target="_blank" class="btn-action btn-blue">WhatsApp Pedido</a>

		  <a href="https://api.whatsapp.com/send?phone=<?php echo $row['celular'];?>&text=SALUDOS,%20<?php echo $row['nombres'];?>%20Fue%20recibido%20El%20pago%20entregado%20al%20vendedor(a)%20<?php echo $row['vendedor'];?>%20,%20por%20el%20%20pago%20de%20La%20Nota%20Numero%20<?php echo $row['nro_factura'];?>%20por%20un%20monto%20de%20%20$<?php echo number_format($row['total_desc'],2);?>%20Muchas%20Gracias%20por%20su%20Pago." target="_blank" class="btn-action btn-blue">WhatsApp Pago</a>

		  <a href="https://api.whatsapp.com/send?phone=<?php echo $row['celular'];?>&text=SALUDOS,%20<?php echo $row['nombres'];?>%20Fue%20Despachado%20El%20pedido%20tomado%20por%20el%20vendedor%20<?php echo $row['vendedor'];?>%20Satisfactoriamente%20con%20La%20Nota%20Numero%20<?php echo $row['nro_factura'];?>%20por%20un%20monto%20de%20%20$<?php echo number_format($row['total_desc'],2);?>%20Muchas%20Gracias%20por%20su%20Compra." target="_blank" class="btn-action btn-blue">WhatsApp Entrega</a>

		  <a href="https://api.whatsapp.com/send?phone=<?php echo $row['celular'];?>&text=Saludos%20Cordiales,%20<?php echo $row['nombres'];?>%20Le%20Notificamos%20que%20la%20Nota%20<?php echo $row['nro_factura'];?>%20por%20un%20monto%20de%20%20$<?php echo number_format($row['total_desc'],2);?>%20,%20esta%20llegando%20%20a%20su%20vencimiento%20%20Muchas%20Gracias%20por%20su%20Atenciòn." target="_blank" class="btn-action btn-blue">WhatsApp Vencimiento</a>

		  <?php $mod_date = strtotime($fecha_reg."+ 31 days"); ?>
		  <a href="https://api.whatsapp.com/send?phone=<?php echo $row['celular'];?>&text=Saludos%20Cordiales,%20*<?php echo $row['nombres'];?>*%20Le%20Notificamos%20que%20la%20Nota%20*<?php echo $row['nro_factura'];?>*%20por%20un%20monto%20de%20%20*$<?php echo number_format($row['total_desc']/.80,2);?>*%20,que%20presenta%20*<?php echo $dias_pago;?>%20dias*%20de%20su%20%20emision%20esta%20%20próximo%20a%20llegar%20al%20limite%20para%20poder%20disfrutar%20de%20su%20Descuento,%20la%20fecha%20limite%20para%20pagar%20la%20factura%20es%20*<?php echo date("d-m-Y",$mod_date);?>*%20el%20descuento%20es%20del%20*20%%20%20y%20el%20monto%20a%20pagar%20en%20divisas%20antes%20de%20esa%20fecha%20es%20*$<?php echo number_format($row['total_desc'],2);?>*,%20%20%20*Aproveche%20y%20no%20pierda%20su%20Descuento*." target="_blank" class="btn-action btn-green">Perdida/Descuento</a>	

		  <a href="https://api.whatsapp.com/send?phone=<?php echo $row['celular'];?>&text=Saludos%20Cordiales,%20<?php echo $row['nombres'];?>%20Le%20Notificamos%20que%20la%20Nota%20<?php echo $row['nro_factura'];?>%20por%20un%20monto%20de%20%20$<?php echo number_format($row['total']/0.80-$row['abono_factura'],2);?>%20,%20presenta%20<?php echo $dias_pago;?>%20dias%20de%20su%20%20emision%20y%20debe%20ser%20cancelada,%20agradecido%20de%20antemano%20por%20colaboracion%20,gracias%20por%20su%20Atenciòn." target="_blank" class="btn-action btn-gold">WhatsApp Atraso</a>
		</td>

		<!-- Columna NOTIFICACIONES -->
		<td>
		  <span class="badge bg-secondary">Notif. OK</span>
		</td>

		<!-- Columna COBRO -->
		<td>
		  <?php if ($row['tipo']=="GRAN MAYOR CON DESCUENTO") {?>
			<a href="pagar_facturas.php?id_factura=<?php echo $row['id_factura'] ;?>&zona=<?php echo $row['zona']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $row['vendedor'] ;?>&abono_factura=<?php echo $row['abono_factura'] ;?>&id_cliente=<?php echo $row['id_cliente'] ;?>&cedula=<?php echo $row['cedula'] ;?>&direccion=<?php echo $row['direccion'] ;?>&cedula_vendedor=<?php echo $_SESSION['cedula_vendedor'] ;?>&celular_vendedor=<?php echo $_SESSION['celular_vendedor'] ;?>&nombres=<?php echo $row['nombres'] ;?>&nombre=<?php echo $row['vendedor'] ;?>&pagada=<?php echo $row['pagada'] ;?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&descuento=<?php echo $row['descuento']; ?>&fecha_reg=<?php echo $fecha_reg; ?>&dias_pago=<?php echo $dias_pago; ?>&total=<?php echo $row['total'] ;?>&descuento_pago=<?php echo $row['descuento_pago'] ;?>&total_desc=<?php echo $row['total_desc']; ?>" class="btn-action btn-blue">Cobro/Efectivo</a> 
		  <?php } else {?>
			<a href="pagar_facturas.php?id_factura=<?php echo $row['id_factura'] ;?>&zona=<?php echo $row['zona']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $row['vendedor'] ;?>&abono_factura=<?php echo $row['abono_factura'] ;?>&id_cliente=<?php echo $row['id_cliente'] ;?>&cedula=<?php echo $row['cedula'] ;?>&direccion=<?php echo $row['direccion'] ;?>&cedula_vendedor=<?php echo $_SESSION['cedula_vendedor'] ;?>&celular_vendedor=<?php echo $_SESSION['celular_vendedor'] ;?>&nombres=<?php echo $row['nombres'] ;?>&nombre=<?php echo $row['vendedor'] ;?>&pagada=<?php echo $row['pagada'] ;?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&descuento=<?php echo $row['descuento']; ?>&fecha_reg=<?php echo $fecha_reg; ?>&dias_pago=<?php echo $dias_pago; ?>&total=<?php echo $row['total'] ;?>&descuento_pago=<?php echo $row['descuento_pago'] ;?>&total_desc=<?php echo $row['total_desc']; ?>" class="btn-action btn-blue">Cobro/Efectivo</a> 
		  <?php } ?>

		  <a href="pagar_facturas_bolivares_validar.php?abono_factura=<?php echo $row['abono_factura'] ;?>&total=<?php echo $row['total']/0.8 ;?>&id_factura=<?php echo $row['id_factura'] ;?>&nro_factura=<?php echo $row['nro_factura']; ?>&dias_pago=<?php echo $row['dias_pago']; ?>&vendedor=<?php echo $row['vendedor'] ;?>&direccion=<?php echo $row['direccion'] ;?>&id_cliente=<?php echo $row['id_cliente'] ;?>&cedula=<?php echo $row['cedula'] ;?>&zona=<?php echo $row['zona']; ?>&nombres=<?php echo $row['nombres'] ;?>&nombre=<?php echo $row['vendedor'] ;?>&pagada=<?php echo $row['pagada'] ;?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&descuento=<?php echo $row['descuento']; ?>&fecha_reg=<?php echo $fecha_reg; ?>&descuento_pago=<?php echo $row['descuento_pago'] ;?>&total_desc=<?php echo $row['total_desc']; ?>" class="btn-action btn-gold">Cobro/Bolivares</a> 

		  <a href="pagar_facturas_al_cobro_zelle.php?id_factura=<?php echo $row['id_factura'] ;?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $row['vendedor'] ;?>&abono_factura=<?php echo $row['abono_factura'] ;?>&id_cliente=<?php echo $row['id_cliente'] ;?>&cedula=<?php echo $row['cedula'] ;?>&zona=<?php echo $row['zona']; ?>&nombres=<?php echo $row['nombres'] ;?>&nombre=<?php echo $row['vendedor'] ;?>&pagada=<?php echo $row['pagada'] ;?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&descuento=<?php echo $row['descuento']; ?>&fecha_reg=<?php echo $fecha_reg; ?>&dias_pago=<?php echo $dias_pago; ?>&total=<?php echo $row['total'] ;?>&descuento_pago=<?php echo $row['descuento_pago'] ;?>&total_desc=<?php echo $row['total_desc']; ?>" class="btn-action btn-blue">Cobro Zelle</a> 

		  <a href="abono_factura_panama.php?id_factura=<?php echo $row['id_factura'] ;?>&nro_factura=<?php echo $row['nro_factura']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&vendedor=<?php echo $row['vendedor'] ;?>&nombre=<?php echo $row['vendedor'] ;?>&abono_factura=<?php echo $row['abono_factura']; ?>&zona=<?php echo $row['zona']; ?>&cedula=<?php echo $row['cedula'] ;?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&fecha_reg=<?php echo $fecha_reg; ?>&dias_pago=<?php echo $dias_pago; ?>&total=<?php echo $row['total'] ;?>&descuento=<?php echo $row['descuento'] ;?>&descuento_pago=<?php echo $row['descuento_pago'] ;?>&total_desc=<?php echo $row['total_desc']; ?>" class="btn-action btn-gold">Cobro/Panama</a>  

		  <a href="pagos_factura_cobro.php?cedula=<?php echo $row['cedula_vendedor'] ;?>&monto_a_entregar=<?php echo $row['total']-$row['abono_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $_SESSION['vendedor'] ;?>&nombre=<?php echo $_SESSION['vendedor'] ;?>&nombres=<?php echo $row['nombres'] ;?>&abono_factura=<?php echo $row['abono_factura'] ;?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&fecha_reg=<?php echo $fecha_reg; ?>&dias_pago=<?php echo $dias_pago; ?>&total=<?php echo $row['total'] ;?>&direccion=<?php echo $row['direccion']; ?>&telefono_vendedor=<?php echo $row['celular_vendedor']; ?>&celular_vendedor=<?php echo $row['celular_vendedor']; ?>&correo=<?php echo $row['correo'] ?? ''; ?>&comision=<?php echo $row['comision'] ;?>&descuento=<?php echo $row['descuento'] ;?>&descuento_pago=<?php echo $row['descuento_pago'] ;?>&total_desc=<?php echo $row['total_desc']; ?>" class="btn-action btn-green">Pasar Cobrando</a>

		  <a href="pagar_comision_2.php?id_factura=<?php echo $row['id_factura'] ;?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $row['vendedor'] ;?>&pagada=<?php echo $row['pagada'] ;?>&comision_pagada=<?php echo $row['comision_pagada'] ;?>&celular_vendedor=<?php echo $row['celular_vendedor'] ;?>&nombres=<?php echo $row['nombres'] ;?>&cedula_vendedor=<?php echo $row['cedula_vendedor'] ;?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&fecha_reg=<?php echo $fecha_reg; ?>&total=<?php echo $row['total'] ;?>&descuento=<?php echo $row['descuento'] ;?>&total_desc=<?php echo $row['total_desc']; ?>" class="btn-action btn-blue">Pagar/Comision/2%</a> 

		  <?php 
			$id_factura_anular=$row['id_factura'];
			$nro_factura=$row['nro_factura']; 
		  ?>
		  <?php echo "<a href='#' onclick='Validar4($id_factura_anular, $nro_factura)' class='btn-action btn-red'>Anular Factura</a>";?>
		</td>

		<!-- Columna ABONOS -->
		<td>
		  <?php if($row['pagada']=='NO'){ ?>
			<a href="abono_factura_al_cobro.php?id_factura=<?php echo $row['id_factura'] ;?>&nro_factura=<?php echo $row['nro_factura']; ?>&id_cliente=<?php echo $row['id_cliente'] ;?>&vendedor=<?php echo $row['vendedor'] ;?>&nombre=<?php echo $row['vendedor'] ;?>&abono_factura=<?php echo $row['abono_factura'] ;?>&zona=<?php echo $row['zona']; ?>&cedula=<?php echo $row['cedula'] ;?>&pagada=<?php echo $row['nombres'] ;?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&fecha_reg=<?php echo $fecha_reg; ?>&dias_pago=<?php echo $dias_pago; ?>&total=<?php echo $row['total'] ;?>&descuento=<?php echo $row['descuento'] ;?>&descuento_pago=<?php echo $row['descuento_pago'] ;?>&total_desc=<?php echo $row['total_desc']; ?>" class="btn-action btn-blue">Abono/Efectivo</a> 

			<a href="abono_factura_al_cobro_zelle.php?id_factura=<?php echo $row['id_factura'] ;?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $row['vendedor'] ;?>&abono_factura=<?php echo $row['abono_factura'] ;?>&zona=<?php echo $row['zona']; ?>&id_cliente=<?php echo $row['id_cliente'] ;?>&cedula=<?php echo $row['cedula'] ;?>&nombre=<?php echo $row['vendedor'] ;?>&pagada=<?php echo $row['nombres'] ;?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&fecha_reg=<?php echo $fecha_reg; ?>&dias_pago=<?php echo $dias_pago; ?>&total=<?php echo $row['total'] ;?>&descuento=<?php echo $row['descuento'] ;?>&descuento_pago=<?php echo $row['descuento_pago'] ;?>&total_desc=<?php echo $row['total_desc']; ?>" class="btn-action btn-blue">Abono/Zelle</a> 

			<a href="abono_factura_bolivares_al_cobro.php?id_factura=<?php echo $row['id_factura'] ;?>&id_cliente=<?php echo $row['id_cliente']; ?>&abono_factura=<?php echo $row['abono_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $row['vendedor'] ;?>&nombre=<?php echo $row['vendedor'] ;?>&pagada=<?php echo $row['nombres'] ;?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&fecha_reg=<?php echo $fecha_reg; ?>&dias_pago=<?php echo $dias_pago; ?>&total=<?php echo $row['total'] ;?>&descuento=<?php echo $row['descuento'] ;?>&descuento_pago=<?php echo $row['descuento_pago'] ;?>&total_desc=<?php echo $row['total_desc']; ?>" class="btn-action btn-gold">Abono/Bolivares</a> 

			<a href="ver_abono_factura.php?id_factura=<?php echo $row['id_factura'] ;?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $row['vendedor'] ;?>&abono_factura=<?php echo $row['abono_factura'] ;?>&zona=<?php echo $row['zona']; ?>&id_cliente=<?php echo $row['id_cliente'] ;?>&cedula=<?php echo $row['cedula'] ;?>&nombre=<?php echo $row['vendedor'] ;?>&nombres=<?php echo $row['nombres'] ;?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&fecha_reg=<?php echo $fecha_reg; ?>&dias_pago=<?php echo $dias_pago; ?>&total=<?php echo $row['total'] ;?>&descuento=<?php echo $row['descuento'] ;?>&descuento_pago=<?php echo $row['descuento_pago'] ;?>&total_desc=<?php echo $row['total_desc']; ?>" class="btn-action btn-blue">Ver Abonos</a> 
		  <?php } ?>
		</td>
	  </tr>
    <?php
		}
	}
	?>
	<tr class='table-row'>
		<td></td>
		<td></td>
		<td></td>
		<td></td>
		<td></td>
		<td></td>
		<td><span class="fw-bold">TOTAL</span></td>		
		<td><span class="fw-bold">VENTA</span></td>
		<td><span class="fw-bold text-success"><?php echo number_format($total_venta, 2); ?></span></td>
		<td></td>
		<td><span class="fw-bold">TOTAL</span></td>		
		<td><span class="fw-bold">COMISION</span></td>
		<td><span class="fw-bold text-danger"><?php echo number_format($total_comision_venta, 2); ?></span></td>
		<td colspan="3"></td>
	</tr>
  </tbody>
</table>
</div>
</form>

<?php 
  echo $per_page_html; 
  endif;
?>

<script>
function Validar4(id_factura, nro_factura) {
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
                   window.location.href="anular_factura_validar.php?id_factura="+id_factura;           
                }
            },
            cancelar: function(){}
        }
    });
}

function Validar5(id_vendedor, nombre, nro_factura) {
    $.confirm({
        title: 'Mensaje',
        content: '¿Confirma en editar La Comision de la factura '+nro_factura+' <br/>de el Vendedor '+nombre+'?',
        animation: 'scale',
        closeAnimation: 'zoom',
        buttons: {
            confirm: {
                text: 'Si',
                btnClass: 'btn-orange',
                action: function(){
                   window.location.href="vendedores_comision_editar.php?nro_factura="+nro_factura;           
                }
            },
            cancelar: function(){}
        }
    });
}
</script>

<?php 
if (isset($_SESSION['factura_guardada']) && $_SESSION['factura_guardada'] == "si") {
    unset($_SESSION['factura_guardada']);
    unset($_SESSION['descuento']);
    echo "<script>
	$.confirm({
    	title: 'Mensaje',
    	content: '<span style=color:green>Datos guardado con éxito.</span>',
    	autoClose: 'Cerrar|3000',
    	buttons: { Cerrar: function () {} }
	});</script>";
}

if (isset($_SESSION['factura_anulada']) && $_SESSION['factura_anulada'] == "si") {
    unset($_SESSION['factura_anulada']);
    echo "<script>
	$.confirm({
    	title: 'Mensaje',
    	content: '<span style=color:green>Factura anulado con éxito.</span>',
    	autoClose: 'Cerrar|3000',
    	buttons: { Cerrar: function () {} }
	});</script>";
}
?>

</div>		
</div>
</div>
</body>
</html>