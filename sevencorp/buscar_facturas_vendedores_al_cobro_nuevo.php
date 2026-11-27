<?php
session_start();
define("NRO_REGISTROS",500);
require_once('coneccion/conexion.php');
require_once('includes/tasas_binance.php');

// --- LÓGICA PHP ORIGINAL (Sin cambios funcionales) ---
$definido=isset($_SESSION['usuario']);
date_default_timezone_set("America/caracas");

if ($definido==false){
    header("Location:error1.php");
    exit();
}

function obtener_dolar_con_cache($type) {
    $cache_key = 'dolar_' . $type;
    $cache_time_key = 'dolar_' . $type . '_time';
    $cache_duration = 900; 

    if (isset($_SESSION[$cache_key], $_SESSION[$cache_time_key]) && (time() - $_SESSION[$cache_time_key] < $cache_duration)) {
        return (float) $_SESSION[$cache_key];
    }

    $url = ($type === 'oficial') ? "https://api.dolarvzla.com/public/exchange-rate" : "https://ve.dolarapi.com/v1/dolares/oficial"; 
    
    // Fallback manual si la API falla
    $get_fallback = function() use ($cache_key) {
        return (isset($_SESSION[$cache_key]) && is_numeric($_SESSION[$cache_key])) ? (float) $_SESSION[$cache_key] : 0.0;
    };

    $context = stream_context_create(['http' => ['timeout' => 2]]); // Timeout bajo para no frenar si falla API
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

$dolarOficial = obtenerDolarOficial();
$dolarParalelo = obtenerDolarParalelo();
$dolarBinance = obtener_dolar_binance_compra(); // Compra USDT por Banesco
$_SESSION['dolarOficial']=$dolarOficial;
$_SESSION['dolarBinance']=$dolarBinance;
$diferencia=0;
if ($dolarParalelo != 0) {
    $diferencia= number_format((1-($dolarOficial/$dolarParalelo))*100,2); 
}

// Endpoint AJAX para búsqueda dinámica de vendedores (solo activo = SI)
if (isset($_GET['ajax_vendedores'])) {
    header('Content-Type: application/json; charset=utf-8');
    $q = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
    try {
        if ($q === '') {
            $stmtVend = $pdo_conn->prepare("SELECT id_vendedor, nombre, cedula_vendedor, celular_vendedor, direccion, activo FROM tab_vendedores WHERE UPPER(TRIM(activo)) = 'SI' ORDER BY nombre ASC LIMIT 30");
            $stmtVend->execute();
        } else {
            $stmtVend = $pdo_conn->prepare("SELECT id_vendedor, nombre, cedula_vendedor, celular_vendedor, direccion, activo FROM tab_vendedores WHERE UPPER(TRIM(activo)) = 'SI' AND (nombre LIKE :q OR cedula_vendedor LIKE :q OR CAST(id_vendedor AS CHAR) LIKE :q) ORDER BY nombre ASC LIMIT 30");
            $stmtVend->bindValue(':q', '%' . $q . '%', PDO::PARAM_STR);
            $stmtVend->execute();
        }
        echo json_encode($stmtVend->fetchAll(PDO::FETCH_ASSOC));
    } catch (PDOException $e) {
        echo json_encode([]);
    }
    exit();
}

// Lógica de Vendedor
if(isset($_GET['id_vendedor'])){
  $id_vendedor = $_GET['id_vendedor'];
  $_SESSION['id_vendedor'] = $_GET['id_vendedor'];  
  
  $sql2='SELECT * FROM tab_vendedores WHERE (id_vendedor = "'.$id_vendedor.'")';
  $query2 = $pdo_conn -> prepare($sql2); 
  $query2 -> execute(); 
  $results = $query2 -> fetchAll(PDO::FETCH_OBJ); 

  if($query2 -> rowCount() > 0) { 
    foreach($results as $result) { 
      $_SESSION['vendedor'] = $result -> nombre;
      $_SESSION['celular_vendedor'] = $result -> celular_vendedor;
      $_SESSION['cedula_vendedor'] = $result -> cedula_vendedor;
      $_SESSION['nombre'] = $result -> nombre;
      $_SESSION['direccion'] = $result -> direccion;
    } 
  } 
}

$id_vendedor_actual = isset($_GET['id_vendedor']) ? $_GET['id_vendedor'] : (isset($_SESSION['id_vendedor']) ? $_SESSION['id_vendedor'] : '');

// Obtener porcentaje
$porcentaje = null;
try {
    $stmt = $pdo_conn->prepare("SELECT porcentaje FROM tab_porcentaje LIMIT 1");
    $stmt->execute();
    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($resultado) {
        $porcentaje = $resultado['porcentaje'];
    }
} catch (PDOException $e) { }
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SevenCorp | Facturas al Cobro</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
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

        /* Override Global de Colores */
        body, h1, h2, h3, h4, h5, h6, p, div, span, td, th, a, li, b, strong, small {
            color: var(--white);
        }

        .text-primary, .text-info { color: var(--accent) !important; }
        .text-success { color: var(--success) !important; }
        .text-danger { color: var(--danger) !important; }
        .text-warning { color: var(--gold) !important; }
        .text-muted { color: var(--gray) !important; }
        .text-dark { color: var(--white) !important; }
        
        [style*="color:black"], [style*="color: black"], [style*="color:#000"] {
            color: var(--white) !important;
        }

        /* Buscador dinámico de vendedores */
        .vendedor-search-wrapper {
            position: relative;
            z-index: 1600;
        }
        .vendedor-resultados-dropdown {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background-color: var(--surface);
            border: 1px solid var(--accent);
            border-radius: 10px;
            max-height: 280px;
            overflow-y: auto;
            z-index: 9999;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.75);
            display: none;
            margin-top: 4px;
        }
        .vendedor-item-option {
            padding: 8px 12px;
            cursor: pointer;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
            transition: background-color 0.15s ease;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .vendedor-item-option:last-child {
            border-bottom: none;
        }
        .vendedor-item-option:hover,
        .vendedor-item-option.active {
            background-color: rgba(56, 189, 248, 0.18);
        }

        /* Destacado de días transcurridos desde creación y valor CERO (0) */
        .badge-dias-creacion {
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-width: 58px;
            padding: 5px 8px;
            border-radius: 10px;
            font-weight: 800;
            line-height: 1.05;
            border: 2px solid;
            text-align: center;
        }
        .badge-dias-creacion .dias-num {
            font-size: 1.3rem;
            font-weight: 800;
            letter-spacing: -0.02em;
        }
        .badge-dias-creacion .dias-txt {
            font-size: 0.56rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-top: 2px;
        }
        .badge-cero-dias {
            min-width: 64px !important;
            padding: 6px 9px !important;
            background: #fbbf24 !important;
            border: 2px solid #ffffff !important;
            border-radius: 11px !important;
            box-shadow: 0 0 14px rgba(251, 191, 36, 0.75) !important;
            transform: scale(1.03);
        }
        .badge-cero-dias .dias-num {
            font-size: 1.7rem !important;
            color: #000000 !important;
            font-weight: 900 !important;
            line-height: 1 !important;
        }
        .badge-cero-dias .dias-txt {
            font-size: 0.6rem !important;
            color: #000000 !important;
            font-weight: 900 !important;
            margin-top: 2px !important;
        }
        .dias-al-dia {
            background: #10b981;
            border-color: #a7f3d0;
            box-shadow: 0 0 12px rgba(16, 185, 129, 0.45);
        }
        .dias-al-dia .dias-num,
        .dias-al-dia .dias-txt {
            color: #052e16 !important;
        }
        .dias-preventa {
            background: #f59e0b;
            border-color: #fde68a;
            box-shadow: 0 0 12px rgba(245, 158, 11, 0.45);
        }
        .dias-preventa .dias-num,
        .dias-preventa .dias-txt {
            color: #1c1917 !important;
        }
        .dias-vencida {
            background: #ef4444;
            border-color: #fecaca;
            box-shadow: 0 0 14px rgba(239, 68, 68, 0.55);
        }
        .dias-vencida .dias-num,
        .dias-vencida .dias-txt {
            color: #ffffff !important;
        }

        /* NAVBAR SUPERIOR */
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

        /* MEGA MENÚ */
        .ecommerce-menu {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 1px;
            padding: 1px 1px;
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

        /* --- ESTILOS ESPECÍFICOS PARA LA TABLA CON SCROLL --- */
        
        .table-fix-height {
            max-height: 65vh; 
            overflow-y: auto; 
            overflow-x: auto; 
            border-radius: 15px;
            border: 1px solid rgba(255,255,255,0.1);
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }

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
            padding: 12px 15px;
            border: 1px solid rgba(255,255,255,0.05);
            margin-bottom: 12px;
        }

        .form-control {
            background-color: rgba(0,0,0,0.3);
            border: 1px solid rgba(255,255,255,0.1);
            color: white;
        }
        .form-control:focus {
            background-color: rgba(0,0,0,0.5);
            border-color: var(--accent);
            color: white;
            box-shadow: none;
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
        function abrirFoto(url) {
            if(url) { window.open(url, '_blank'); }
        }
    </script>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-custom">
    <div class="container-fluid">
        <a class="navbar-brand d-flex align-items-center gap-2" href="#">
            <img src="../sevencorp/imagen/brand_logo.png" height="30" alt="Logo">
            <span class="d-none d-md-block fw-bold text-white" style="font-size: 14px;">Notas Pendientes</span>
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <i class="fas fa-bars text-accent"></i>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav w-100 align-items-center justify-content-end gap-2">
                <li class="nav-item"><a class="nav-link" href="panel.php" id="menu"><i class="fas fa-home me-1"></i> Menu</a></li>
                <li class="nav-item"><a class="nav-link" href="javascript:history.back(-1);" id="volver"><i class="fas fa-undo me-1"></i> Volver</a></li>
                <li class="nav-item"><a class="nav-link" href="#" onclick="printe()" id="Imprimir"><i class="fas fa-print me-1"></i> Imprimir</a></li>
                
                <li class="nav-item border-start border-secondary ps-3">
                    <span class="fw-bold" style="color: var(--gold) !important; font-size: 13px;">
                        <?php echo isset($_SESSION['porcentaje']) ? "VIGENTE: " . number_format((1 - $_SESSION['porcentaje']) * 100, 0) . "%" : ""; ?>
                    </span>
                </li>
                <li class="nav-item">
                    <a class="btn-logout text-decoration-none" href="logout.php"><i class="fas fa-power-off me-1"></i> SALIR</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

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
        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Compras</button><div class="ecommerce-dropdown-content"><a href="buscar_proveedores_old.php">Compras Proveedores</a><a href="codigos_arancelarios.php">Codigos Arancelarios</a><a href="buscar_pedidos_elegidos_cotizaciones_proveed.php">Cotizaciones Elegidas</a><a href="comparacion_productos_elegidos_cotizaciones_proveed.php">Comparación de Productos</a><a href="comparacion_cotizaciones_proveedores.php">Comparación de Cotizaciones</a><a href="elegir_productos_proveedor.php">Productos Económicos</a><a href="activar_transito.php">Activar Productos</a><a href="fletes.php">Gestión de Fletes</a><a href="compras_mercancia_por_producto.php">Compras Mercancia</a><a href="registrar_entradas.php">Registrar Entradas</a></div></div>
        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Web</button><div class="ecommerce-dropdown-content"><a href="https://www.one4cars.com/admin_blog.php" target="_blank">BLOG</a><a href="https://www.one4cars.com/sevencorp" target="_blank">Ventas Web (SevenCorp)</a><a href="https://www.one4cars.com/sevencorpweb" target="_blank">Gerencia Web</a><a href="https://www.one4cars.com/mayoristas" target="_blank">Detalles (Mayoristas)</a><a href="../ruta51/panel.php?usuario=RUTA51" target="_blank">Ruta 51 (Nuevo)</a><a href="https://calendar.google.com/calendar/u/3/r" target="_blank">Calendario Google</a><a href="retirar_pagos.php">Retirar Pagos (Vendedores)</a></div></div>
        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Vendedores</button><div class="ecommerce-dropdown-content"><a href="buscar_vendedores.php">Gestión de Vendedores</a><a href="vendedores_con_comision_pendiente.php" target="_blank">Comisiones Pendientes</a><a href="abrir_reportes_vendedores.php" target="_blank">Estados de Cuenta</a><a href="https://www.one4cars.com/sevencorp" target="_blank">Panel de Ventas Web</a><a href="dashboard_vendedores.php">Dashboard Vendedores</a><a href="retirar_pagos.php">Retiro de Pagos</a></div></div>
        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Registros</button><div class="ecommerce-dropdown-content"><a href="../consultapanimport/registrodineropanimport.php" target="_blank">Panimport</a><a href="../consultaweblocal2/registrodineroruta51.php" target="_blank">Ruta 51</a><a href="../consultaweblocal2/registrodinero.php" target="_blank">SevenCorp</a><a href="control_dolar.php" target="_blank">Dólar</a></div></div>
    </div>
</div>

<div id="zona_estado_cuenta_dinamica" class="container-fluid">
    
    <div class="info-panel shadow-sm">
        <div class="row align-items-center g-2">
            <div class="col-md-4">
                <h4 class="fw-bold mb-1 text-white"><?php echo $_SESSION['vendedor']; ?></h4>
                <p class="text-muted mb-0 small">
                    <i class="fas fa-id-card me-0"></i> <?php echo $_SESSION['cedula_vendedor']; ?> | 
                    <i class="fas fa-map-marker-alt me-0"></i> <?php echo $_SESSION['direccion']; ?>
                </p>
            </div>
            <div class="col-md-4 no-print">
                <div class="vendedor-search-wrapper">
                    <label for="buscador_vendedor_dinamico" class="small text-info fw-bold mb-1 d-block">
                        <i class="fas fa-user-tie me-1"></i> CAMBIAR VENDEDOR (ACTIVOS = SI)
                    </label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-dark border-secondary text-info">
                            <i class="fas fa-search"></i>
                        </span>
                        <input type="text"
                               id="buscador_vendedor_dinamico"
                               class="form-control"
                               placeholder="Escribir nombre, cédula o ID de vendedor activo..."
                               autocomplete="off"
                               value="">
                        <button type="button" id="btn_limpiar_vendedor" class="btn btn-outline-secondary" title="Limpiar búsqueda">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div id="lista_vendedores_dinamica" class="vendedor-resultados-dropdown"></div>
                </div>
            </div>
            <div class="col-md-4 text-md-end">
                <div class="d-flex justify-content-end gap-3">
                    <div class="text-end">
                        <small class="text-muted d-block fw-bold">TASA OFICIAL</small>
                        <span class="h5 fw-bold text-white">Bs. <?php echo number_format($dolarOficial, 2); ?></span>
                    </div>
                    <div class="text-end">
                        <small class="text-muted d-block fw-bold">PARALELO</small>
                        <span class="h5 fw-bold text-warning">Bs. <?php echo number_format($dolarParalelo, 2); ?></span>
                    </div>
                    <div class="text-end">
                        <small class="text-muted d-block fw-bold">DIFERENCIA</small>
                        <span class="h5 fw-bold text-info"><?php echo $diferencia; ?>%</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php
    $search_keyword = '';
    if(!empty($_POST['search']['keyword'])) {
        $search_keyword = $_POST['search']['keyword'];
    }
    ?>
    <form name='frmSearch' action='' method='post' class="mb-3 no-print">
        <div class="row justify-content-end">
            <div class="col-md-4">
                <div class="input-group">
                    <input type="text" class="form-control" placeholder="Buscar factura, cliente..." name='search[keyword]' value="<?php echo $search_keyword; ?>" id='keyword'>
                    <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i></button>
                </div>
            </div>
        </div>
    </form>

    <?php
    $sql_base = 'FROM tab_facturas as a 
    INNER JOIN tab_clientes as b on a.id_cliente=b.id_cliente 
    WHERE (a.nro_factura LIKE :keyword OR a.fecha_reg LIKE :keyword OR  a.nombres LIKE :keyword OR  a.vendedor LIKE :keyword OR a.total LIKE :keyword OR a.descuento LIKE :keyword OR a.total_desc LIKE :keyword) 
    AND (a.id_vendedor = "'.$id_vendedor_actual.'" AND a.pagada <> "SI"  and anulado <> "si" )';

    $sql_count = "SELECT COUNT(*) " . $sql_base;
    $pagination_statement = $pdo_conn->prepare($sql_count);
    $pagination_statement->bindValue(':keyword', '%' . $search_keyword . '%', PDO::PARAM_STR);
    $pagination_statement->execute();
    $row_count = $pagination_statement->fetchColumn(); 

    $per_page_html = '';
    $page = 1;
    $start=0;
    if(!empty($_POST["page"])) {
        $page = $_POST["page"];
        $start=($page-1) * NRO_REGISTROS;
    }
    $limit=" limit " . $start . "," . NRO_REGISTROS;

    if(!empty($row_count)){
        $per_page_html .= "<div style='text-align:center;margin:20px 0px;' class='no-print'>";
        $page_count=ceil($row_count/NRO_REGISTROS);
        if($page_count>1) {
            for($i=1;$i<=$page_count;$i++){
                if($i==$page){
                    $per_page_html .= '<input type="submit" name="page" value="' . $i . '" class="btn btn-sm btn-primary mx-1" />';
                } else {
                    $per_page_html .= '<input type="submit" name="page" value="' . $i . '" class="btn btn-sm btn-outline-secondary mx-1" />';
                }
            }
        }
        $per_page_html .= "</div>";
    }
    
    $sql_data = 'SELECT *,a.descuento_pago,a.fecha_reg,  a.zona, a.vendedor as vendedor , a.id_vendedor as id_vendedor , a.nombre as vendedor ' . $sql_base . ' ORDER BY a.fecha_reg DESC, a.id_factura DESC ' . $limit;
    
    $pdo_statement = $pdo_conn->prepare($sql_data);
    $pdo_statement->bindValue(':keyword', '%' . $search_keyword . '%', PDO::PARAM_STR);
    $pdo_statement->execute();
    $resultados = $pdo_statement->fetchAll();
    ?>

    <div class="align-middle mb-2">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Nota No.</th>
                    <th>Abono Bs</th>
                    <th>Días</th>
                    <th>Total</th>
                    <th>Abono</th>
                    <th>Pendiente</th>
                    <th>Pagar Bs</th>
                    <th>Pagada</th>
                    <th>Com. Pagada</th>
                    <th>Paga en Bs</th>
                    <th>Comisión Venta</th>
                    <th>Acciones</th>
                    <th>Cobro</th>
                    <th>Abono</th>
                    <th>Mensajes</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $total_comision_venta=0;
            $total_por_cobrar_a_tiempo=0;
            $total_por_cobrar_full=0;
            $total_comision=0;
            $total_por_cobrar=0;
            $total_venta=0;
            $datetime = new DateTime();
            $fechaActual = date('Y-m-d');

            if(!empty($resultados)) {
                foreach($resultados as $row) {
                    $vendedor=$row['vendedor'];
                    $nombre=$row['nombre'];
                    $fecha_raw = trim((string)$row['fecha_reg']);
                    $fecha_iso = substr($fecha_raw, 0, 10);
                    $dt_creacion = DateTime::createFromFormat('Y-m-d', $fecha_iso);
                    if (!$dt_creacion) {
                        $valores_fecha_reg = explode('-', $fecha_iso);
                        if (count($valores_fecha_reg) === 3) {
                            $fecha_iso_alt = $valores_fecha_reg[2] . '-' . $valores_fecha_reg[1] . '-' . $valores_fecha_reg[0];
                            $dt_creacion = DateTime::createFromFormat('Y-m-d', $fecha_iso_alt) ?: new DateTime($fecha_raw);
                        } else {
                            $dt_creacion = new DateTime($fecha_raw);
                        }
                    }
                    $dt_creacion->setTime(0, 0, 0);
                    $dt_hoy = new DateTime('today');
                    $contador = $dt_creacion->diff($dt_hoy);
                    $days_overdue = ($dt_hoy >= $dt_creacion) ? (int)$contador->days : 0;
                    $row['fecha_reg'] = $dt_creacion->format('d-m-Y');
                    
                    $total_por_cobrar=$total_por_cobrar+($row['total']-$row['abono_factura']);
                    
                    $porcentaje_pantalla = "";
                    if ($row['porcentaje']=='0.7') $porcentaje_pantalla="FACTURA CON 30%";
                    elseif ($row['porcentaje']=='0.8') $porcentaje_pantalla="FACTURA CON 20%";
                    elseif ($row['porcentaje']=='0.6') $porcentaje_pantalla="FACTURA CON 40%";
                    elseif ($row['porcentaje']=='0.55') $porcentaje_pantalla="FACTURA CON 45%";
                    elseif ($row['porcentaje']=='0.50') $porcentaje_pantalla="FACTURA CON 50%";

                    $total_factura = $row['total'];
                    $total_a_mostrar = $row['total'];
                    if ($row['abono_bolivares'] == "SI") {
                        $total_factura = $row['total'];
                    } elseif ($row['id_cliente'] == 955 || $row['id_cliente'] == 674) {
                        $total_factura = $row['total'];
                    }

                    $display_penalty_amount = 0;
                    if ($row['abono_bolivares'] == "SI") {
                        $display_penalty_amount = ((float)$row['total'] / $row['porcentaje'] - ($row['abono_factura']));
                    }
            ?>
            <tr>
                <td>
                    <div class="small text-start">
                        <span class="text-info fw-bold" style="font-size:1.9em"><?php echo htmlspecialchars($row['nro_factura']); ?></span><br>
                        <span class="text-muted" style="font-size:1.1em"><?php echo htmlspecialchars($porcentaje_pantalla); ?></span><br>
                        <span class="text-white"><?php echo htmlspecialchars($row['fecha_reg']); ?></span><br>
                        <strong class="text-white"><?php echo htmlspecialchars($row['nombres']); ?></strong><br>
                        <span class="text-muted"><?php echo htmlspecialchars($row['apellidos']); ?></span><br>
                        <span class="badge bg-dark border border-secondary"><?php echo htmlspecialchars($row['tipo']); ?></span>
                    </div>
                </td>
                <td align="center">
                    <?php if ((string)$row['abono_bolivares'] === 'SI'): ?>
                        <span class="badge bg-success"><font size="2px" face="Verdana" color="black" align = "center">SÍ</span>
                    <?php else: ?>
                        <span class="badge bg-secondary"><font size="2px" face="Verdana" color="black" align = "center">NO</span>
                    <?php endif; ?>
                </td>
                <td class="text-center">
                    <?php
                        if ((string)$row['pagada'] === 'SI') {
                            $clase_dias = 'dias-al-dia';
                        } elseif ($days_overdue < 30) {
                            $clase_dias = 'dias-preventa';
                        } else {
                            $clase_dias = 'dias-vencida';
                        }
                        if ($days_overdue === 0) {
                            $clase_dias .= ' badge-cero-dias';
                            $etiqueta_dias = 'HOY (0 DÍAS)';
                        } else {
                            $etiqueta_dias = ($days_overdue === 1) ? 'DÍA CREADA' : 'DÍAS CREADA';
                        }
                    ?>
                    <div class="badge-dias-creacion <?php echo $clase_dias; ?>" title="Creada el <?php echo htmlspecialchars($row['fecha_reg']); ?> — <?php echo $days_overdue; ?> días transcurridos">
                        <span class="dias-num"><?php echo $days_overdue; ?></span>
                        <span class="dias-txt"><?php echo $etiqueta_dias; ?></span>
                    </div>
                </td>
                <td><span class="text-info fw-bold">$<?php echo number_format($total_a_mostrar, 2, ',', '.'); ?></span></td>
                <td><span class="text-white">$<?php echo number_format((float)$row['abono_factura'], 2, ',', '.'); ?></span></td>
                <td><span class="text-success fw-bold">$<?php echo number_format($total_factura - $row['abono_factura'], 2, ',', '.'); ?></span></td>
                <td>
                    <span class="text-danger fw-bold">$<?php echo number_format(($total_factura - $row['abono_factura'])/$row['porcentaje'] , 2, ',', '.'); ?></span>
                </td>
                <td>
                    <span class=" <?php echo ((string)$row['pagada'] === 'SI') ? 'bg-success' : (($days_overdue > 30) ? 'bg-danger' : 'bg-warning text-dark'); ?>">
                        <font size="2px" face="Verdana" color="black" align = "center"><?php echo htmlspecialchars($row['pagada']); ?>
                    </span>
                </td>
                <td>
                    <span class="badge <?php echo ((string)$row['comision_pagada'] === 'SI') ? 'bg-success' : 'bg-warning text-dark'; ?>">
                        <font size="2px" face="Verdana" color="black" align = "center"><?php echo htmlspecialchars($row['comision_pagada']); ?>
                    </span>
                </td>
                <td>
                    <?php if (((int)$row['id_cliente'] === 955 or (int)$row['id_cliente'] === 674) ) { ?>
                        <span class="text-warning">$0.00</span>
                    <?php  } else { ?>
                        <span class="text-warning fw-bold">Bs. <?php echo number_format((($row['total']) - (float)$row['abono_factura'])/$row['porcentaje']*$dolarOficial, 2, ',', '.'); ?></span>
                        <?php $total_bolivares = (($row['total']) ) ;  ?>
                    <?php } ?>
                </td>
                <td>
                    <?php if ((string)$row['vendedor'] === "MANUEL FERRAZ"): ?>
                        <span class="text-warning">$0.00</span>
                    <?php elseif ((string)$row['vendedor'] !== "OFICINA"): ?>
                        <?php if ($row['abono_bolivares']=="SI") { ?>
                            <span class="text-warning">$<?php echo number_format((float)$row['comision'], 2, ',', '.'); ?></span><br>
                            <span class="text-warning small">Bs. <?php echo number_format((float)$row['comision']*$dolarOficial, 2, ',', '.'); ?></span>
                        <?php } else { ?>
                            <span class="text-warning">$<?php echo number_format((float)$row['comision'], 2, ',', '.'); ?></span>
                        <?php } ?>
                    <?php endif; ?>
                </td>
                
                <td>
                    <?php if ($_SESSION['vendedor'] !== "MANUEL FERRAZ") { ?>
                        <a href="factura_reporte.php?id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&descuento=<?php echo $row['descuento']; ?>&total_desc=<?php echo $row['total_desc']; ?>&abono_factura=<?php echo $row['abono_factura']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&total=<?php echo $total_factura; ?>&zona=<?php echo $row['zona']; ?>&vendedor=<?php echo $row['vendedor']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&telefono=<?php echo $row['telefono']; ?>&celular=<?php echo $row['celular']; ?>&cedula=<?php echo $row['cedula']; ?>&nombres=<?php echo $row['nombres']; ?>&direccion=<?php echo $row['direccion']; ?>&descuento_pago=<?php echo $row['descuento_pago']; ?>" class="btn-action btn-green">Ver Factura</a>
                        
                        <?php if ($row['tipo']!="DETAL CON DESCUENTO") { ?>
                            <a href="factura_full_reporte.php?id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&descuento=<?php echo $row['descuento']; ?>&total_desc=<?php echo $row['total_desc']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&total=<?php echo $total_factura; ?>&zona=<?php echo $row['zona']; ?>&vendedor=<?php echo $row['vendedor']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&telefono=<?php echo $row['telefono']; ?>&celular=<?php echo $row['celular']; ?>&cedula=<?php echo $row['cedula']; ?>&nombres=<?php echo $row['nombres']; ?>&direccion=<?php echo $row['direccion']; ?>&descuento_pago=<?php echo $row['descuento_pago']; ?>" class="btn-action btn-green">Sin Dcto</a>
                            <a href="factura_full_reporte_dolares.php?id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&descuento=<?php echo $row['descuento']; ?>&total_desc=<?php echo $row['total_desc']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&total=<?php echo $total_factura; ?>&zona=<?php echo $row['zona']; ?>&vendedor=<?php echo $row['vendedor']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&telefono=<?php echo $row['telefono']; ?>&celular=<?php echo $row['celular']; ?>&cedula=<?php echo $row['cedula']; ?>&nombres=<?php echo $row['nombres']; ?>&direccion=<?php echo $row['direccion']; ?>&descuento_pago=<?php echo $row['descuento_pago']; ?>" class="btn-action btn-green">Sin Dcto $</a>
                        <?php } ?>

                        <a href="facturas_editar.php?id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&descuento=<?php echo $row['descuento']; ?>&total_desc=<?php echo $row['total_desc']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&total=<?php echo $total_factura; ?>&zona=<?php echo $row['zona']; ?>&vendedor=<?php echo $row['vendedor']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&telefono=<?php echo $row['telefono']; ?>&celular=<?php echo $row['celular']; ?>&cedula=<?php echo $row['cedula']; ?>&nombres=<?php echo $row['nombres']; ?>&direccion=<?php echo $row['direccion']; ?>&descuento_pago=<?php echo $row['descuento_pago']; ?>" class="btn-action btn-green">Editar</a>
                        <a href="devolucion_factura.php?id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&nombres=<?php echo urlencode($row['nombres']); ?>" class="btn-action btn-gold">Hacer NC</a>
                        <a href="pagos_factura_cobro.php?cedula=<?php echo $row['cedula_vendedor']; ?>&monto_a_entregar=<?php echo $row['total'] - $row['abono_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $_SESSION['vendedor']; ?>&nombre=<?php echo $_SESSION['vendedor']; ?>&nombres=<?php echo $row['nombres']; ?>&abono_factura=<?php echo $row['abono_factura']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&dias_pago=<?php echo $days_overdue; ?>&total=<?php echo $total_factura; ?>&direccion=<?php echo $row['direccion']; ?>&telefono_vendedor=<?php echo $row['celular_vendedor']; ?>&celular_vendedor=<?php echo $row['celular_vendedor']; ?>&correo=<?php echo $row['correo']; ?>&comision=<?php echo $row['comision']; ?>&descuento=<?php echo $row['descuento']; ?>&descuento_pago=<?php echo $row['descuento_pago']; ?>&total_desc=<?php echo $row['total_desc']; ?>" class="btn-action btn-green">Pasar_Cobrando</a>
                    <?php } else { ?>
                        <a href="factura_reporte.php?id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&descuento=<?php echo $row['descuento']; ?>&total_desc=<?php echo $row['total_desc']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&total=<?php echo $total_factura; ?>&zona=<?php echo $row['zona']; ?>&vendedor=<?php echo $row['vendedor']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&telefono=<?php echo $row['telefono']; ?>&celular=<?php echo $row['celular']; ?>&cedula=<?php echo $row['cedula']; ?>&nombres=<?php echo $row['nombres']; ?>&direccion=<?php echo $row['direccion']; ?>&descuento_pago=<?php echo $row['descuento_pago']; ?>" class="btn-action btn-green">Ver/Factura</a>
                    <?php } ?>

                    <?php 
                    $ruta_pago = "https://www.one4cars.com/sevencorp/uploads/pagos/" . $row['id_factura'] . ".jpg";
                    $btn_id_pago = "btn_pago_" . $row['id_factura'];
                    ?>
                    
                    <button id="<?php echo $btn_id_pago; ?>" onclick="abrirFoto('<?php echo $ruta_pago; ?>')" class="btn-action btn-green" style="font-size:10px; cursor:pointer; display:none;">
                        <i class="fas fa-camera"></i> Soporte Pago
                    </button>
                    
                    <img src="<?php echo $ruta_pago; ?>" 
                         style="display:none;" 
                         loading="lazy"
                         onload="document.getElementById('<?php echo $btn_id_pago; ?>').style.display='block'" 
                         onerror="document.getElementById('<?php echo $btn_id_pago; ?>').style.display='none'">
                </td>

                <td> 
                    <?php if ($row['tipo'] === "GRAN MAYOR CON DESCUENTO") { ?>
                        <a href="pagar_facturas.php?id_factura=<?php echo $row['id_factura']; ?>&zona=<?php echo $row['zona']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $row['vendedor']; ?>&abono_factura=<?php echo $row['abono_factura']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&cedula=<?php echo $row['cedula']; ?>&direccion=<?php echo $row['direccion']; ?>&cedula_vendedor=<?php echo $_SESSION['cedula_vendedor']; ?>&celular_vendedor=<?php echo $_SESSION['celular_vendedor']; ?>&nombres=<?php echo $row['nombres']; ?>&nombre=<?php echo $row['vendedor']; ?>&pagada=<?php echo $row['pagada']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&descuento=<?php echo $row['descuento']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&dias_pago=<?php echo $days_overdue; ?>&total=<?php echo $total_factura; ?>&descuento_pago=<?php echo $row['descuento_pago']; ?>&total_desc=<?php echo $row['total_desc']; ?>" class="btn-action btn-blue">Cobro/Efectivo</a>
                    <?php } else { ?>
                        <a href="pagar_facturas.php?id_factura=<?php echo $row['id_factura']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&zona=<?php echo $row['zona']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $row['vendedor']; ?>&abono_factura=<?php echo $row['abono_factura']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&cedula=<?php echo $row['cedula']; ?>&direccion=<?php echo $row['direccion']; ?>&nombres=<?php echo $row['nombres']; ?>&nombre=<?php echo $row['vendedor']; ?>&pagada=<?php echo $row['pagada']; ?>&descuento=<?php echo $row['descuento']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&dias_pago=<?php echo $days_overdue; ?>&total=<?php echo $total_factura; ?>&descuento_pago=<?php echo $row['descuento_pago']; ?>&total_desc=<?php echo $row['total_desc']; ?>" class="btn-action btn-blue">Cobro/Efectivo</a>
                    <?php } ?>

                    <a href="pagar_facturas_zelle.php?id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $row['vendedor']; ?>&abono_factura=<?php echo $row['abono_factura']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&cedula=<?php echo $row['cedula']; ?>&zona=<?php echo $row['zona']; ?>&nombres=<?php echo $row['nombres']; ?>&nombre=<?php echo $row['vendedor']; ?>&pagada=<?php echo $row['pagada']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&descuento=<?php echo $row['descuento']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&dias_pago=<?php echo $days_overdue; ?>&total=<?php echo $total_factura; ?>&descuento_pago=<?php echo $row['descuento_pago']; ?>&total_desc=<?php echo $row['total_desc']; ?>" class="btn-action btn-blue">Cobro Zelle</a>

                    <?php if (!($row['id_cliente']== 674 or $row['id_cliente']==955)) { ?>
                        <a href="pagar_facturas_bolivares_validar.php?dolarOficial=<?php echo $_SESSION['dolarOficial']; ?>&total=<?php echo $total_bolivares; ?>&abono_factura=<?php echo $row['abono_factura']; ?>&id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&dias_pago=<?php echo $days_overdue; ?>&vendedor=<?php echo $row['vendedor']; ?>&direccion=<?php echo $row['direccion']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&dolarParalelo=<?php echo $dolarParalelo; ?>&cedula=<?php echo $row['cedula']; ?>&zona=<?php echo $row['zona']; ?>&pagada=<?php echo $row['pagada']; ?>&descuento=<?php echo $row['descuento']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&descuento_pago=<?php echo $row['descuento_pago']; ?>&total_desc=<?php echo $row['total']; ?>&porcentaje=<?php echo $row['porcentaje']; ?>" class="btn-action btn-gold">Cobro Bs</a>
                    <?php } ?>

                    <a href="pagar_facturas_binance_validar.php?dolarOficial=<?php echo $dolarOficial; ?>&dolarBinance=<?php echo $dolarBinance; ?>&id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $row['vendedor']; ?>&abono_factura=<?php echo $row['abono_factura']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&cedula=<?php echo $row['cedula']; ?>&zona=<?php echo $row['zona']; ?>&nombres=<?php echo $row['nombres']; ?>&nombre=<?php echo $row['vendedor']; ?>&pagada=<?php echo $row['pagada']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&descuento=<?php echo $row['descuento']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&dias_pago=<?php echo $days_overdue; ?>&total=<?php echo $total_factura; ?>&descuento_pago=<?php echo $row['descuento_pago']; ?>&total_desc=<?php echo $row['total_desc']; ?>" class="btn-action btn-gold">Cobro Binance</a>

                    <a href="comision_facturas_vendedores.php?id_vendedor=<?php echo $_SESSION['id_vendedor'] ?>" class="btn-action btn-green">Comisión Pendiente</a>
                </td>

                <td>
                    <?php if ($row['pagada'] <> 'SI') { ?>
                        <a href="abono_factura.php?id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&vendedor=<?php echo $row['vendedor']; ?>&nombre=<?php echo $row['vendedor']; ?>&abono_factura=<?php echo $row['abono_factura']; ?>&zona=<?php echo $row['zona']; ?>&cedula=<?php echo $row['cedula']; ?>&pagada=<?php echo $row['pagada']; ?>&dolarOficial=<?php echo $dolarOficial; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&dias_pago=<?php echo $days_overdue; ?>&total=<?php echo $total_factura; ?>&descuento=<?php echo $row['descuento']; ?>&descuento_pago=<?php echo $row['descuento_pago']; ?>&total_desc=<?php echo $row['total_desc']; ?>" class="btn-action btn-blue">Abono Efec</a>
                        
                        <a href="abono_factura_zelle.php?id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $row['vendedor']; ?>&abono_factura=<?php echo $row['abono_factura']; ?>&zona=<?php echo $row['zona']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&cedula=<?php echo $row['cedula']; ?>&nombre=<?php echo $row['vendedor']; ?>&pagada=<?php echo $row['pagada']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&dias_pago=<?php echo $days_overdue; ?>&total=<?php echo $total_factura; ?>&descuento=<?php echo $row['descuento']; ?>&descuento_pago=<?php echo $row['descuento_pago']; ?>&total_desc=<?php echo $row['total_desc']; ?>" class="btn-action btn-blue">Abono Zelle</a>

                        <?php if (!($row['id_cliente']==674 or $row['id_cliente']==955)) { ?>
                            <a href="abono_factura_bolivares.php?id_factura=<?php echo $row['id_factura']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&abono_factura=<?php echo $row['abono_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $row['vendedor']; ?>&dolarOficial=<?php echo $dolarOficial; ?>&nombre=<?php echo $row['vendedor']; ?>&pagada=<?php echo $row['pagada']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&dias_pago=<?php echo $days_overdue; ?>&total=<?php echo $total_bolivares; ?>&descuento=<?php echo $row['descuento']; ?>&descuento_pago=<?php echo $row['descuento_pago']; ?>&total_desc=<?php echo $row['total_desc']; ?>" class="btn-action btn-gold">Abono Bs</a>
                        <?php } ?>

                        <a href="abono_factura_binance.php?id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&vendedor=<?php echo $row['vendedor']; ?>&abono_factura=<?php echo $row['abono_factura']; ?>&zona=<?php echo $row['zona']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&cedula=<?php echo $row['cedula']; ?>&nombre=<?php echo $row['vendedor']; ?>&pagada=<?php echo $row['pagada']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&dias_pago=<?php echo $days_overdue; ?>&total=<?php echo $total_factura; ?>&descuento=<?php echo $row['descuento']; ?>&descuento_pago=<?php echo $row['descuento_pago']; ?>&total_desc=<?php echo $row['total_desc']; ?>" class="btn-action btn-gold">Abono Binance</a>

                        <a href="ver_abono_factura.php?id_factura=<?php echo $row['id_factura']; ?>&nro_factura=<?php echo $row['nro_factura']; ?>&porcentaje=<?php echo $row['porcentaje']; ?>&abono_bolivares=<?php echo $row['abono_bolivares']; ?>&vendedor=<?php echo $row['vendedor']; ?>&abono_factura=<?php echo $row['abono_factura']; ?>&zona=<?php echo $row['zona']; ?>&id_cliente=<?php echo $row['id_cliente']; ?>&cedula=<?php echo $row['cedula']; ?>&nombre=<?php echo $row['vendedor']; ?>&nombres=<?php echo $row['nombres']; ?>&id_vendedor=<?php echo $row['id_vendedor']; ?>&fecha_reg=<?php echo $row['fecha_reg']; ?>&dias_pago=<?php echo $days_overdue; ?>&total=<?php echo $total_factura; ?>&descuento=<?php echo $row['descuento']; ?>&descuento_pago=<?php echo $row['descuento_pago']; ?>&total_desc=<?php echo $row['total_desc']; ?>" class="btn-action btn-blue">Ver Abonos</a>
                    <?php } ?>
                    <a href="analisis_clientes.php" class="btn-action btn-green">Analisis Clientes</a>
                </td>

                <td>
                    <?php if ($row['anulado'] === 'no') { ?>
                        <a href='#' onclick='Validar4(<?php echo $row['id_factura']; ?>, <?php echo $row['nro_factura']; ?>)' class='btn-action btn-red'>Anular</a>
                    <?php } ?>
                    
                    <?php 
                    $path = "https://www.one4cars.com/uploads/notas/" . $row['nro_factura'] . ".jpg";
                    $btn_id_nota = "btn_nota_" . $row['nro_factura'];
                    $unique_ver = time();
                    ?>
                    
                    <a id="<?php echo $btn_id_nota; ?>" href="<?php echo $path . "?v=" . $unique_ver; ?>" target="_blank" class="btn-action btn-green" style="display:none;">Firmada</a>

                    <img src="<?php echo $path; ?>" 
                         style="display:none;" 
                         loading="lazy"
                         onload="document.getElementById('<?php echo $btn_id_nota; ?>').style.display='block'" 
                         onerror="document.getElementById('<?php echo $btn_id_nota; ?>').style.display='none'">

                    <a href="https://api.whatsapp.com/send?phone=<?php echo $row['celular']; ?>&text=SALUDOS,%0A<?php echo $row['nombres']; ?>%0AFue%20recibido%20El%20pedido%20tomado%20por%20el%20vendedor%20<?php echo $row['vendedor']; ?>%0A,%20fue%20facturado%20%20Satisfactoriamente%20con%20La%20Nota%20Numero%20<?php echo $row['nro_factura']; ?>%0Apor%20un%20monto%20de%20%20$<?php echo number_format($row['total_desc'], 2); ?>%0Ay%20será%20despachado%20de%20inmediato%0A%20%20Muchas%20Gracias%20por%20su%20Compra." target="_blank" class="btn-action btn-green"><i class="fab fa-whatsapp"></i> Pedido</a>
                    
                    <a href="https://api.whatsapp.com/send?phone=<?php echo $row['celular']; ?>&text=SALUDOS,%0A<?php echo $row['nombres']; ?>%0AFue%20recibido%20El%20pago%20entregado%20al%20vendedor(a)%20<?php echo $row['vendedor']; ?>%0A,%20por%20el%20%20pago%20de%20La%20Nota%20Numero%20<?php echo $row['nro_factura']; ?>%0Apor%20un%20monto%20de%20%20$<?php echo number_format($row['total_desc'], 2); ?>%0AMuchas%20Gracias%20por%20su%20Pago." target="_blank" class="btn-action btn-green"><i class="fab fa-whatsapp"></i> Pago</a>
                    
                    <?php $mod_date = strtotime($row['fecha_reg'] . "+ 31 days"); ?>
                    <a href="https://api.whatsapp.com/send?phone=<?php echo $row['celular']; ?>&text=Saludos%20Cordiales,%0A*<?php echo $row['nombres']; ?>*%0ALe%20Notificamos%20que%20la%20Nota%20*<?php echo $row['nro_factura']; ?>*%0Apor%20un%20monto%20de%20%20*$<?php echo number_format($row['total_desc'] / $row['total'], 2); ?>*%0A,que%20presenta%20*<?php echo $days_overdue; ?>%20dias*%20de%20su%20%20emision%20esta%20%20próximo%20a%20llegar%20al%20limite%20para%20poder%20disfrutar%20de%20su%20Descuento,%0Ala%20fecha%20limite%20para%20pagar%20la%20factura%20es%20*<?php echo date("d-m-Y", $mod_date); ?>*%0Ael%20descuento%20es%20del%20*30%%20%0Ay%20el%20monto%20a%20pagar%20en%20divisas%20antes%20de%20esa%20fecha%20es%20*$<?php echo number_format($row['total_desc'], 2); ?>*,%0A%20%20%20*Aproveche%20y%20no%20pierda%20su%20Descuento*." target="_blank" class="btn-action btn-red"><i class="fab fa-whatsapp"></i> Perdida Dcto</a>

                    <a href="historial_cobro_vendedor.php?id_vendedor=<?php echo $_SESSION['id_vendedor'] ?>&vendedor=<?php echo $_SESSION['vendedor'] ?>" class="btn-action btn-green">Historial Vendedor</a>
                </td>
            </tr>
            <?php }} ?>
            </tbody>
        </table>
    </div>
    <?php echo $per_page_html; ?>

    <div class="info-panel text-center no-print">
        <div class="row justify-content-center g-3">
            <div class="col-md-3">
                <div class="p-3 border border-secondary rounded">
                    <small class="text-muted d-block">TOTAL POR COBRAR</small>
                    <span class="h5 text-success fw-bold">$<?php echo number_format($total_por_cobrar, 2); ?></span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3 border border-secondary rounded">
                    <small class="text-muted d-block">A TIEMPO</small>
                    <span class="h5 text-success fw-bold">$<?php echo number_format($total_por_cobrar_a_tiempo, 2); ?></span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3 border border-secondary rounded">
                    <small class="text-muted d-block">CON RETRASO</small>
                    <span class="h5 text-danger fw-bold">$<?php echo number_format($total_por_cobrar_full, 2); ?></span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3 border border-secondary rounded">
                    <small class="text-muted d-block">TOTAL COMISIÓN</small>
                    <span class="h5 text-warning fw-bold">$<?php echo number_format($total_comision, 2); ?></span>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
// Buscador dinámico de vendedores activos (activo = SI) para cambiar estado de cuenta
$(function() {
    let timerBusquedaVend = null;
    let indiceActivo = -1;

    function renderizarVendedores(lista) {
        const $dropdownVend = $('#lista_vendedores_dinamica');
        if (!Array.isArray(lista) || lista.length === 0) {
            $dropdownVend.html('<div class="p-2 text-muted small text-center">No se encontraron vendedores activos</div>').show();
            indiceActivo = -1;
            return;
        }

        let html = '';
        lista.forEach(function(v, idx) {
            const nombreEsc = $('<div>').text(v.nombre || '').html();
            const cedulaEsc = $('<div>').text(v.cedula_vendedor || '').html();
            const idEsc = $('<div>').text(v.id_vendedor || '').html();
            html += `
                <div class="vendedor-item-option" data-id="${idEsc}" data-nombre="${nombreEsc}" data-index="${idx}">
                    <div>
                        <div class="fw-bold text-white small">${nombreEsc}</div>
                        <div class="text-muted" style="font-size: 11px;">CI/RIF: ${cedulaEsc || 'N/A'} <span class="badge bg-success text-dark ms-1">ACTIVO</span></div>
                    </div>
                    <span class="badge bg-dark border border-info text-info">ID #${idEsc}</span>
                </div>
            `;
        });

        $dropdownVend.html(html).show();
        indiceActivo = -1;
    }

    function buscarVendedoresDinamico(termino) {
        const $dropdownVend = $('#lista_vendedores_dinamica');
        $.ajax({
            url: window.location.pathname,
            method: 'GET',
            dataType: 'json',
            cache: false,
            data: {
                ajax_vendedores: 1,
                q: termino,
                _: Date.now()
            },
            success: function(data) {
                renderizarVendedores(data);
            },
            error: function() {
                $dropdownVend.hide();
            }
        });
    }

    function seleccionarVendedorEstadoCuenta(idVendedor) {
        if (!idVendedor) return;
        $('#buscador_vendedor_dinamico').val('');
        $('#lista_vendedores_dinamica').hide();

        const urlActual = new URL(window.location.href);
        urlActual.searchParams.set('id_vendedor', idVendedor);
        window.history.replaceState({}, '', urlActual.toString());

        $.ajax({
            url: urlActual.toString(),
            method: 'GET',
            cache: false,
            success: function(responseHtml) {
                const parsed = $.parseHTML(responseHtml, document, true);
                const $nuevoDoc = $('<div>').append(parsed);
                const $nuevoEstadoCuenta = $nuevoDoc.find('#zona_estado_cuenta_dinamica');
                if ($nuevoEstadoCuenta.length) {
                    $('#zona_estado_cuenta_dinamica').replaceWith($nuevoEstadoCuenta);
                    $('#buscador_vendedor_dinamico').val('');
                    $('#lista_vendedores_dinamica').hide();
                } else {
                    window.location.href = urlActual.toString();
                }
            },
            error: function() {
                window.location.href = urlActual.toString();
            }
        });
    }

    $(document).on('focus input', '#buscador_vendedor_dinamico', function() {
        const valor = $(this).val().trim();
        clearTimeout(timerBusquedaVend);
        timerBusquedaVend = setTimeout(function() {
            buscarVendedoresDinamico(valor);
        }, 150);
    });

    $(document).on('keydown', '#buscador_vendedor_dinamico', function(e) {
        const $dropdownVend = $('#lista_vendedores_dinamica');
        const $items = $dropdownVend.find('.vendedor-item-option');
        if (!$dropdownVend.is(':visible') || $items.length === 0) return;

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            indiceActivo = (indiceActivo + 1) % $items.length;
            $items.removeClass('active').eq(indiceActivo).addClass('active');
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            indiceActivo = (indiceActivo - 1 + $items.length) % $items.length;
            $items.removeClass('active').eq(indiceActivo).addClass('active');
        } else if (e.key === 'Enter') {
            e.preventDefault();
            const $elegido = indiceActivo >= 0 ? $items.eq(indiceActivo) : $items.first();
            if ($elegido.length) {
                seleccionarVendedorEstadoCuenta($elegido.data('id'));
            }
        } else if (e.key === 'Escape') {
            $dropdownVend.hide();
        }
    });

    $(document).on('click', '.vendedor-item-option', function() {
        const idVendedor = $(this).data('id');
        seleccionarVendedorEstadoCuenta(idVendedor);
    });

    $(document).on('click', '#btn_limpiar_vendedor', function() {
        $('#buscador_vendedor_dinamico').val('').focus();
        buscarVendedoresDinamico('');
    });

    $(document).on('click', function(e) {
        if (!$(e.target).closest('.vendedor-search-wrapper').length) {
            $('#lista_vendedores_dinamica').hide();
        }
    });
});

// Anular factura
function Validar4(id_factura, nro_factura, id_vendedor) {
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
                }
            },
            cancelar: function(){}
        }
    });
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
      buttons: { Cerrar: function () {} }
    });</script>";
}

if ( isset($_SESSION['factura_anulada']) && $_SESSION['factura_anulada'] == "si" ) {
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

</body>
</html>
