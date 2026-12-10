<?php
if (session_status() === PHP_SESSION_NONE) session_start();

// Reintenta escrituras que quedaron pendientes en la BD remota.
require_once(__DIR__ . '/remote_retry.php');
rr_procesar_si_hay_pendientes();

// --- LÓGICA DE MANEJO DEL DÓLAR INTEGRADA ---

// URL de cada tipo de cambio
function dolar_api_url($type) {
    if ($type === 'binance') return "https://api-dollar-0f0i.onrender.com/api/dolar/ves";
    if ($type === 'euro') return "https://ve.dolarapi.com/v1/euros/oficial";
    return "https://ve.dolarapi.com/v1/dolares/" . ($type == 'oficial' ? 'oficial' : 'paralelo');
}

// Extrae el valor numérico de la respuesta JSON (mismos campos que antes)
function dolar_api_parse($type, $res) {
    if (!$res) return 0;
    $d = json_decode($res, true);
    if (!is_array($d)) return 0;
    if ($type === 'binance') return isset($d['binance']) ? (float)$d['binance'] : 0;
    return isset($d['promedio']) ? (float)$d['promedio'] : 0;
}

// ¿El valor de la sesión sigue vigente? (mismo tiempo de caché: 5 minutos)
function dolar_cache_vigente($type) {
    $cache_key = 'dolar_' . $type;
    $cache_time = 'dolar_' . $type . '_time';
    return isset($_SESSION[$cache_key], $_SESSION[$cache_time])
        && ((time() - $_SESSION[$cache_time]) < 300);
}

// URL absoluta del endpoint que comprueba la BD remota (para pedirla en paralelo)
function header_url_badge_remoto() {
    $root = str_replace('\\', '/', (string)($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $dir  = str_replace('\\', '/', __DIR__);
    $ruta = dirname($dir) . '/modules/badge_remoto_estado.php';
    if ($root !== '' && stripos($ruta, $root) === 0) {
        $rel = substr($ruta, strlen($root));
    } else {
        $rel = '/sevencorp/modules/badge_remoto_estado.php';
    }
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . $rel;
}

// URL absoluta del endpoint que compara las 5 tablas (para pedirla en paralelo)
function header_url_tablas_diff() {
    $root = str_replace('\\', '/', (string)($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $dir  = str_replace('\\', '/', __DIR__);
    $ruta = dirname($dir) . '/modules/tablas_diff_estado.php';
    if ($root !== '' && stripos($ruta, $root) === 0) {
        $rel = substr($ruta, strlen($root));
    } else {
        $rel = '/sevencorp/modules/tablas_diff_estado.php';
    }
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . $rel;
}

// ¿El estado de la BD remota de la sesión sigue vigente? (mismo tiempo: 60 segundos)
function badge_remoto_cache_vigente() {
    return isset($_SESSION['br_estado'], $_SESSION['br_texto'], $_SESSION['br_t'], $_SESSION['br_tit'])
        && ((time() - (int)$_SESSION['br_t']) < 60);
}

// La comparación de tablas se cachea 5 minutos en la sesión (y 5 minutos en archivo).
// Si el sincronizador borra el archivo de caché, la sesión se considera vencida.
function tablas_diff_cache_vigente() {
    if (!isset($_SESSION['td_estado'], $_SESSION['td_datos'], $_SESSION['td_t'])) return false;
    if ((time() - (int)$_SESSION['td_t']) >= 300) return false;
    $archivo = dirname(__DIR__) . '/modules/cache_tablas_diff.json';
    clearstatcache(true, $archivo);
    $actual = is_file($archivo) ? (int)filemtime($archivo) : 0;
    return $actual === (int)($_SESSION['td_file_t'] ?? 0);
}

// Descarga en paralelo todas las APIs vencidas y la comprobación de la BD remota
// (una sola pasada por request, en el mismo curl_multi: todo se espera a la vez)
function dolar_precargar() {
    static $ya_se_ejecuto = false;
    if ($ya_se_ejecuto) return;
    $ya_se_ejecuto = true;

    $pendientes = array();
    $timeouts   = array();
    foreach (array('oficial', 'paralelo', 'binance', 'euro') as $t) {
        if (!dolar_cache_vigente($t)) {
            $pendientes[$t] = dolar_api_url($t);
            $timeouts[$t]   = 6;
        }
    }

    if (!badge_remoto_cache_vigente()) {
        $pendientes['__badge'] = header_url_badge_remoto();
        $timeouts['__badge']   = 6;
    }

    if (!tablas_diff_cache_vigente()) {
        $pendientes['__tablas'] = header_url_tablas_diff();
        $timeouts['__tablas']   = 12;
    }

    if (empty($pendientes)) return;

    $respuestas = array();

    if (function_exists('curl_multi_init')) {
        $mh = curl_multi_init();
        $handles = array();
        foreach ($pendientes as $k => $url) {
            $ch = curl_init();
            curl_setopt_array($ch, array(
                CURLOPT_URL            => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => $timeouts[$k],
                CURLOPT_CONNECTTIMEOUT => $timeouts[$k],
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0,
                CURLOPT_USERAGENT      => 'Mozilla/5.0',
            ));
            curl_multi_add_handle($mh, $ch);
            $handles[$k] = $ch;
        }
        $running = null;
        do {
            $status = curl_multi_exec($mh, $running);
            if ($running) curl_multi_select($mh, 0.05);
        } while ($running && $status == CURLM_OK);
        foreach ($handles as $k => $ch) {
            $respuestas[$k] = (curl_errno($ch) === 0) ? curl_multi_getcontent($ch) : '';
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }
        curl_multi_close($mh);
    } else {
        // Respaldo: mismas llamadas originales, una tras otra
        $stream_opts = array(
            "ssl"  => array("verify_peer" => false, "verify_peer_name" => false),
            "http" => array("timeout" => 6, "user_agent" => "Mozilla/5.0")
        );
        foreach ($pendientes as $k => $url) {
            $respuestas[$k] = @file_get_contents($url, false, stream_context_create($stream_opts));
        }
    }

    foreach ($pendientes as $k => $url) {
        $raw = $respuestas[$k] ?? '';

        // Resultado de la BD remota en paralelo (lo usa badge_remoto_header.php)
        if ($k === '__badge') {
            $d = json_decode((string)$raw, true);
            if (is_array($d) && isset($d['estado'], $d['texto'], $d['tit'])) {
                $GLOBALS['badge_remoto_estado'] = $d;
            }
            continue;
        }

        // Resultado de la comparación de tablas (lo usa alerta_tablas_header.php)
        if ($k === '__tablas') {
            $d = json_decode((string)$raw, true);
            if (is_array($d) && isset($d['estado'])) {
                $GLOBALS['tablas_diff_estado'] = $d;
                $_SESSION['td_estado'] = $d['estado'];
                $_SESSION['td_datos']  = $d;
                $_SESSION['td_t']      = time();
                $archivo_td = dirname(__DIR__) . '/modules/cache_tablas_diff.json';
                clearstatcache(true, $archivo_td);
                $_SESSION['td_file_t'] = is_file($archivo_td) ? (int)filemtime($archivo_td) : 0;
            }
            continue;
        }

        $val = dolar_api_parse($k, $raw);
        if ($val > 0) {
            $_SESSION['dolar_' . $k] = $val;
            $_SESSION['dolar_' . $k . '_time'] = time();
        }
    }
}

function obtener_dolar_header($type) {
    $cache_key = 'dolar_' . $type;

    // 1. Caché en sesión vigente
    if (dolar_cache_vigente($type)) return $_SESSION[$cache_key];

    // 2. APIs pendientes descargadas en paralelo (una sola vez por request)
    dolar_precargar();
    if (dolar_cache_vigente($type)) return $_SESSION[$cache_key];

    // 3. Fallback: último valor guardado o valor por defecto
    if (isset($_SESSION[$cache_key]) && $_SESSION[$cache_key] > 0) return $_SESSION[$cache_key];
    if ($type == 'oficial') return 45.50;
    if ($type == 'binance') return 55.10;
    if ($type == 'euro') return 48.50;
    return 54.20;
}

// Asegura que el estado de las tablas esté disponible en este request.
function tablas_diff_asegurar() {
    if (tablas_diff_cache_vigente()) {
        if (!isset($GLOBALS['tablas_diff_estado']) && isset($_SESSION['td_datos'])) {
            $GLOBALS['tablas_diff_estado'] = $_SESSION['td_datos'];
        }
        return;
    }

    // Se suma al mismo curl_multi de las APIs (o se hace directo si ya corrió).
    dolar_precargar();

    if (!isset($GLOBALS['tablas_diff_estado']) && isset($_SESSION['td_datos'])) {
        $GLOBALS['tablas_diff_estado'] = $_SESSION['td_datos'];
    }
    if (isset($GLOBALS['tablas_diff_estado'])) return;

    $ctx = stream_context_create(array('http' => array('timeout' => 12, 'user_agent' => 'Mozilla/5.0')));
    $raw = @file_get_contents(header_url_tablas_diff(), false, $ctx);
    $d = json_decode((string)$raw, true);
    if (is_array($d) && isset($d['estado'])) {
        $GLOBALS['tablas_diff_estado'] = $d;
        $_SESSION['td_estado'] = $d['estado'];
        $_SESSION['td_datos']  = $d;
        $_SESSION['td_t']      = time();
        $archivo_td = dirname(__DIR__) . '/modules/cache_tablas_diff.json';
        clearstatcache(true, $archivo_td);
        $_SESSION['td_file_t'] = is_file($archivo_td) ? (int)filemtime($archivo_td) : 0;
    }
}

// 4. Llamadas a las variables
$dolarOficial  = obtener_dolar_header('oficial');
$dolarParalelo = obtener_dolar_header('paralelo');
$dolarBinance  = obtener_dolar_header('binance');
$euroOficial   = obtener_dolar_header('euro');

// Estado del auto-reparador de tablas (botón del header).
$auto_repair_off = is_file(__DIR__ . '/../modules/auto_reparacion.disabled');

// --- TÍTULO DINÁMICO DE LA PÁGINA ---
if (isset($titulo_pagina) && trim((string)$titulo_pagina) !== '') {
    $titulo_mostrar = trim((string)$titulo_pagina);
} elseif (isset($page_title) && trim((string)$page_title) !== '') {
    $titulo_mostrar = trim((string)$page_title);
} else {
    $archivo_actual = basename($_SERVER['PHP_SELF'] ?? '', '.php');
    if ($archivo_actual !== '' && strtolower($archivo_actual) !== 'index' && strtolower($archivo_actual) !== 'panel') {
        $titulo_mostrar = ucwords(str_replace(array('_', '-'), ' ', $archivo_actual)) . ' | SevenCorp';
    } else {
        $titulo_mostrar = 'SevenCorp | Dashboard Pro';
    }
}
?>



<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="/sevencorp/">
    <title><?php echo htmlspecialchars($titulo_mostrar, ENT_QUOTES, 'UTF-8'); ?></title>
    
    <link rel="stylesheet" href="lib/inter/inter.css"/>
    <link rel="stylesheet" href="lib/fontawesome-6.4.0/css/all.min.css">
    
    <link rel="stylesheet" href="lib/bootstrap-5.3.3/css/bootstrap.min.css">
    <link rel="stylesheet" href="css/jquery-confirm.css"/>
    
    <script src="lib/jquery/jquery-3.6.0.min.js"></script>
    <script src="lib/sweetalert2/sweetalert2.js"></script>
    <script src="js/jquery-confirm.js"></script>
    <script src="lib/bootstrap-5.3.3/js/bootstrap.bundle.min.js"></script>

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
            padding-top: 44px;
        }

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

        .navbar-custom {
            background: rgba(15, 23, 42, 0.98); 
            border-bottom: 1px solid rgba(255,255,255,0.1);
            position: fixed;
            top: 0; width: 100%; z-index: 2000;
            padding: 0;
            min-height: unset;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.5);
        }
        .navbar-custom .navbar { padding-top: 0 !important; padding-bottom: 0 !important; }
        .navbar-custom .navbar-brand { padding-top: 0; padding-bottom: 0; }
        .navbar-custom .navbar-brand img { height: 26px; }
        /* La barra superior siempre visible: si no cabe, los botones pasan a otra línea. */
        .navbar-custom .navbar-collapse { display: flex !important; flex-basis: auto; }
        .navbar-custom .navbar-nav { flex-direction: row; flex-wrap: wrap; row-gap: 4px; }
        .navbar-custom .navbar-toggler { display: none !important; }

        .nav-link { color: var(--gray) !important; transition: 0.3s; font-weight: 500; font-size: 11px; padding: 3px 6px; }
        .nav-link:hover { color: var(--accent) !important; }

        .btn-logout {
            background: rgba(239, 68, 68, 0.2);
            color: #fff !important;
            border: 1px solid var(--danger);
            padding: 4px 12px;
            border-radius: 50px;
            font-weight: 400;
            transition: 0.3s;
            font-size: 8px;
        }
        .btn-logout:hover { background: var(--danger); }

        .ecommerce-menu {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 2px;
            padding: 2px 6px;
            background: var(--surface);
            border-radius: 15px;
            border: 1px solid rgba(255,255,255,0.05);
            margin-bottom: 3px;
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
            padding: 3px 7px;
            border-radius: 50px;
            cursor: pointer;
            font-size: 10px;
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
            top: 100%;       
            left: 0;
            margin-top: 0;   
            padding: 10px 0; 
        }

        .ecommerce-dropdown::after {
            content: "";
            position: absolute;
            top: 100%;
            left: 0;
            width: 100%;
            height: 8px; 
            display: block;
        }

        .ecommerce-dropdown-content a {
            color: var(--white) !important; 
            padding: 8px 15px;
            text-decoration: none;
            display: block;
            font-size: 12px;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            transition: 0.2s;
            text-align: left;
        }
.ecommerce-submenu {
    position: relative;
}

/* El cuadro del submenú con el estilo del tema */
.ecommerce-submenu-content {
    display: none;
    position: absolute;
    left: 100%; /* Aparece a la derecha del menú padre */
    top: -10px; /* Alineado un poco más arriba para compensar el padding */
    background-color: var(--surface); /* Fondo oscuro del tema */
    min-width: 220px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.9);
    z-index: 100000; /* Asegura que esté por encima de todo */
    border: 1px solid var(--accent); /* Borde celeste como el principal */
    border-radius: 12px;
    padding: 10px 0;
}

/* Mostrar al pasar el mouse */
.ecommerce-submenu:hover > .ecommerce-submenu-content {
    display: block;
}

/* Enlaces dentro del submenú con estilo Dark Mode */
.ecommerce-submenu-content a {
    color: var(--white) !important;
    padding: 8px 15px;
    text-decoration: none;
    display: block;
    font-size: 12px;
    border-bottom: 1px solid rgba(255,255,255,0.05);
    transition: 0.2s;
    text-align: left;
    background: transparent;
}

/* Efecto Hover en submenú */
.ecommerce-submenu-content a:hover {
    background-color: rgba(56, 189, 248, 0.2) !important;
    color: var(--accent) !important;
    padding-left: 20px;
}

/* Indicador visual (flecha) en el ítem que tiene submenú */
.ecommerce-submenu > a::after {
    content: " ➔";
    float: right;
    font-size: 10px;
    color: var(--gray);
    margin-left: 10px;
}

/* Ajuste para evitar que el submenú se cierre al intentar mover el mouse hacia él */
.ecommerce-submenu::after {
    content: "";
    position: absolute;
    top: 0;
    right: -15px;
    width: 15px;
    height: 100%;
    display: block;
}
        .ecommerce-dropdown-content a:hover {
            background-color: rgba(56, 189, 248, 0.2);
            color: var(--accent) !important;
            padding-left: 20px;
        }

        .ecommerce-dropdown:hover .ecommerce-dropdown-content { display: block; }

        .card {
            background-color: var(--surface);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.3);
            margin-bottom: 20px;
            position: relative; 
            z-index: 1; 
        }
        
        .card-header {
            background-color: rgba(0, 0, 0, 0.3) !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 20px 20px 0 0 !important;
            padding: 8px 15px;
        }

        .table {
            --bs-table-bg: transparent;
            --bs-table-color: var(--white);
            --bs-table-border-color: rgba(255, 255, 255, 0.1);
            --bs-table-hover-bg: rgba(255, 255, 255, 0.05);
        }
        
        .table-light { --bs-table-bg: rgba(255,255,255,0.05); --bs-table-color: var(--white); }
        .table-striped > tbody > tr:nth-of-type(odd) > * {
            --bs-table-accent-bg: rgba(255, 255, 255, 0.02);
            color: var(--white);
        }

        .form-select, .form-control {
            background-color: #0f172a; border: 1px solid rgba(255,255,255,0.1); color: white;
        }
        .form-select option { background-color: #0f172a; }

        .parpadea { animation: blink 1s infinite; color: var(--danger) !important; }
        @keyframes blink { 50% { opacity: 0.5; } }
    </style>
    
    <script>
        function printe() { window.print(); }

        document.addEventListener('DOMContentLoaded', function() {
            // Si la página hija tiene un <title> propio más abajo o un <h1>/<h2> principal, sincroniza el título
            var titulos = document.querySelectorAll('title');
            if (titulos.length > 1) {
                var ultimoTitulo = titulos[titulos.length - 1].textContent.trim();
                if (ultimoTitulo !== '') {
                    document.title = ultimoTitulo;
                    return;
                }
            }
            <?php if (!isset($titulo_pagina) && !isset($page_title)): ?>
            var encabezado = document.querySelector('h1, h2');
            if (encabezado) {
                var textoEncabezado = encabezado.textContent.replace(/\s+/g, ' ').trim();
                if (textoEncabezado !== '' && textoEncabezado.length <= 60) {
                    document.title = textoEncabezado + ' | SevenCorp';
                }
            }
            <?php endif; ?>
        });
    </script>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-custom">
    <div class="container-fluid">
        <a class="navbar-brand d-flex align-items-center gap-2" href="#">
            <img src="../sevencorp/imagen/brand_logo.jpg" height="30" alt="Logo">
            <span class="d-none d-md-block fw-bold text-white" style="font-size: 12px;">DASHBOARD</span>
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <i class="fas fa-bars text-accent"></i>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav w-100 align-items-center justify-content-end gap-2">
                <li class="nav-item"><a class="nav-link" href="panel.php" id="menu"><i class="fas fa-home me-1"></i> Menu</a></li>
                <li class="nav-item"><a class="nav-link" href="panel.php" id="volver"><i class="fas fa-undo me-1"></i> Volver</a></li>
                <li class="nav-item"><a class="nav-link" href="#" onclick="printe()" id="Imprimir"><i class="fas fa-print me-1"></i> Imprimir</a></li>
                <li class="nav-item"><a class="nav-link" href="/sevencorp/REPUESTOS2.php" target="_blank"><i class="fas fa-box me-1"></i> Recursos</a></li>
                <li class="nav-item"><a class="nav-link" href="generar_alerta.php" target="_blank"><i class="fas fa-bell me-1"></i> Alerta</a></li>
                <li class="nav-item">
                    <a class="nav-link" href="/sevencorp/modules/auto_reparacion_toggle.php?accion=<?php echo $auto_repair_off ? 'on' : 'off'; ?>"
                       title="<?php echo $auto_repair_off ? 'Activar el reparador automático' : 'Desactivar el reparador automático'; ?>"

                        <span style="display:inline-block; padding:4px 9px; border-radius:4px; font-size:12px; font-weight:700; color:#fff; background:<?php echo $auto_repair_off ? '#dc3545' : '#198754'; ?>;">
                            <i class="fas fa-<?php echo $auto_repair_off ? 'play' : 'pause'; ?> me-1"></i>
                            REPARADOR <?php echo $auto_repair_off ? 'OFF' : 'ON'; ?>
                        </span>
                    </a>
                </li>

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
<script>
(function () {
    function ajustarAlturaHeader() {
        var nav = document.querySelector('.navbar-custom');
        if (nav) {
            document.body.style.paddingTop = nav.offsetHeight + 'px';
        }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', ajustarAlturaHeader);
    } else {
        ajustarAlturaHeader();
    }
    window.addEventListener('resize', ajustarAlturaHeader);
})();
</script>

<?php
// Alerta si las 5 tablas local/remota no coinciden (cacheada 5 min).
tablas_diff_asegurar();
require_once(__DIR__ . '/../modules/alerta_tablas_header.php');
?>

<div class="container-fluid mt-0">
    <div class="ecommerce-menu" id="botones-menu">
        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Ventas</button><div class="ecommerce-dropdown-content">


            <a href="buscar_clientes.php" target="_blank">Ventas</a>
            <a href="pedido_factura_rapido.php" target="_blank">Facturar Rapido</a>            
            <a href="dashboard_ventas.php" target="_blank">Dashboard Ventas</a>
            <a href="backorder_pendiente.php?estado=TODOS">Backorders</a>
           <div class="ecommerce-submenu">
                    <a href="#">Pedidos ➔</a>
                    <div class="ecommerce-submenu-content">
            <a href="pedidos_web.php">Pedidos WEB</a>
        <a href="pedido_accion.php">Pedidos</a>
                    </div>
                </div>
           <div class="ecommerce-submenu">
                    <a href="#">Devoluciones ➔</a>
                    <div class="ecommerce-submenu-content">
        <a href="devoluciones_sin_entregar.php">Devoluciones Pendientes</a>
        <a href="devoluciones_entregadas.php">Devoluciones Completadas</a>
            <a href="reporte_devoluciones_productos.php">Reporte Total Devoluciones</a>

                    </div>
                </div>

            <a href="https://api.whatsapp.com/send?phone=584127021516" target="_blank">WhatsApp</a>
          <a href="historial_chat.php" target="_blank">Historial Chat</a>
          <a href="https://one4cars-bot.onrender.com/cobranza" target="_blank">Cobranzas</a>
                <a href="calculadora_cotizacion.php" target="_blank">Calculadora Divisas</a>
                           <a href="calculadora_reversa.php" target="_blank">Calculadora Facturas</a>
            <a href="crm/etiquetas.php">CRM Clientes</a>                          </div></div>


        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Facturas</button><div class="ecommerce-dropdown-content">
            <a href="facturas.php" target="_blank">Facturas</a>
            <a href="facturas_vencidas_zona.php">Facturas Vencidas por Zona</a>
            <a href="devolucion_factura.php" target="_blank">Hacer Nota Credito</a>              
            <a href="notas_credito_retiro.php" target="_blank">Notas de Credito</a>            
            <a href="https://www.one4cars.com/subir_nota.php" target="_blank">Subir Facturas</a>
            <a href="https://www.one4cars.com/pendientes_foto.php" target="_blank">Facturas sin Foto</a><a href="https://www.one4cars.com/lista_facturas.php" target="_blank">Lista Facturas</a>
            <a href="https://www.one4cars.com/limpiar_fotos.php" target="_blank">Limpiar Fotos</a></div></div>
        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Clientes</button><div class="ecommerce-dropdown-content">
        <a href="crm_dashboard.php"><i class="fas fa-chart-pie me-1"></i> CRM Dashboard</a>
        <a href="crm_visitas.php">CRM Clientes</a>
        <a href="recompra_historial.php"><i class="fas fa-sync-alt me-1"></i> Recompra / Historial</a>
        <a href="https://www.one4cars.com/aprobadora_clientes.php">Aprobar Clientes</a>
        <a href="dashboard_clientes.php">Dashboard Clientes</a>
        <a href="https://www.one4cars.com/buscar/puntos_de_venta_modificados.php">Clientes Perfil</a>
        <a href="clientes_nuevos.php">Nuevos Clientes</a>
        <a href="buscar_clientes_vendedores.php">Clientes con Facturas</a>
        <a href="encuesta.php">Encuesta Clientes</a>
        <a href="proxima_visita.php">Visitas Clientes</a>        
        <a href="gestion_vendedores.php">Asignar Clientes</a>            
        <a href="actualizar_dias_pago.php">Actualizar Dias Pago</a>
        <a href="actualizar_foto.php">Clientes sin Foto</a>     
        <a href="reparar_tab_clientes.php">Reparar Tabla Clientes</a>              

    </div></div>

        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Visitas</button><div class="ecommerce-dropdown-content">
        <a href="visitas_del_dia.php"><i class="fas fa-calendar-check me-1"></i> Visitas del Día</a>
        <a href="rutas_alerta.php"><i class="fas fa-bell me-1"></i> Alertas de Rutas</a>
        <a href="reporte_clientes_por_visitar.php">Clientes por Visitar (General)</a>
        <a href="dashboard_visitas.php">Dashboard Visitas</a>
        <a href="reporte_clientes_por_visitar_por_zona.php">Clientes por Visitar (Zona)</a>
        <a href="reporte_clientes_por_visitar_por_vendedor.php">Clientes por Visitar (Vendedor)</a>
        <a href="calendario_visitas.php">Visitas Realizadas</a>
        <a href="calendario_por_visitar.php">Visitas Planificadas</a>
        <a href="calendario_por_visitar_todos.php">Todos los Calendarios</a>
        <a href="buscar_zonas.php">Zonas de Clientes</a>
        <a href="clientes_historico_compras_por_zona.php">Histórico Compras por Zone</a></div></div>

        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Productos</button><div class="ecommerce-dropdown-content">
        <a href="productos.php" target="_blank" >Gestión de Productos</a><a href="dashboard_productos.php">Dashboard Productos</a>
        <a href="https://one4cars.com/sevencorpweb/productos_transito_web.php?vendedor=jcabral69">Producto Transito</a>          

        <a href="editar_productos.php" target="_blank">Editar Productos</a>
        <a href="catalogos.php">Catálogo</a>
        <div class="ecommerce-submenu">
                    <a href="#">Modelos ➔</a>
                    <div class="ecommerce-submenu-content">
                        <a href="modelos_toyota.php">Ver Modelos</a>
                        <a href="busqueda_modelos.php">Buscar Modelos</a>
                        <a href="modelo_crear.php">Crear Modelo</a>
                        <a href="buscar_modelos.php">Editar Modelo</a>
                        <a href="estadistica_modelos.php">Estadísticas de Modelos</a>

                        <a href="modelos_toyota.php">Modelos Toyota</a>

                    </div>
                </div>
        <a href="estadistica_modelos.php">Estadísticas</a>

        <a href="devoluciones.php">Devoluciones de Productos</a>
        <a href="empaques_totales.php">Empaques</a>
        <a href="editar_productos.php" target="_blank">Editar Productos</a>
        <a href="catalogos.php">Catálogo</a>
        <a href="margenes_ganancia.php" target="_blank">Margenes Ganancia</a>
    </div></div>


        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Precios</button><div class="ecommerce-dropdown-content"><a href="https://www.one4cars.com/sevencorpweb/menu_precios.php">Listas Precios Nuevo</a>
            <a href="elegir_precio_lista.php">Listas Generales</a>
            <a href="elegir_precio_lista_por_marca.php">Listas por Marca</a>
        <a href="lista_precios_detales_web.php">Listas Preimpresas</a>
        <a href="catalogo_autopartes.php">Lista Vendedores y Clientes</a>   
        <a href="catalogo_autopartes_one4cars_premium.php">Lista Oficina</a>   

        <!--<a href="catalogo_autopartes_one4cars_premium2.php"  target="_blank">Catalogo Autopartes Imprimir</a> -->

        <a href="historia_dolar.php"  target="_blank">Historial Dólar</a></div></div>
        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Almacén</button><div class="ecommerce-dropdown-content"><a href="almacen.php">Gestión General</a>
            <a href="dashboard_almacen.php">Dashboard Almacen</a>
        <a href="despacho.php" target="_blank">Despachos</a>
        <a href="crear_registro_faltante.php" target="_blank">Faltantes</a>        
        <a href="reporte_pendientes_por_cliente.php">Productos por Despachar</a>
        <a href="reporte_productos_pendientes.php">Listado por Despachar</a>
        <a href="actualiza_cantidad_despachada.php">Actualiza Despacho</a>
        <a href="pedido_almacen.php" target="_blank">Pedidos al Almacén</a>
        <a href="pedido_historico_almacen.php" target="_blank">Historico Pedidos al Almacén</a>        
        <a href="reporte_fallas_oficina.php">Pedidos a Almacén (Fallas)</a></div></div>
        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Inventario</button><div class="ecommerce-dropdown-content">
            <a href="inventario.php">Inventario Actual</a>

            <a href="dashboard_reposicion_inventario.php">Dashboard Inventario</a>

            <a href="toma_inventario.php">Toma de Inventario</a>
            <a href="reportes_inventario_vista.php">Reporte Inventario Oficina</a>
            <a href="reportes_inventario_vista_almacen.php">Reporte Inventario Almacén</a>
            <a href="reporte_inventario_existencias.php">Reporte de Existencias</a>
            <a href="etiquetas.php" target="_blank">Empaque</a>
            <a href="etiquetas2.php" target="_blank">Etiquetas</a>
            <a href="actualizar_tamano_empaque.php" target="_blank">Medidas Empaque</a>

            <a href="reportes_inventario_sobre_existencia.php">Reporte Exceso Existencias</a>
            <a href="impacto_agotamiento.php"><i class="fas fa-exclamation-triangle me-1"></i> Impacto x Agotamiento</a></div></div>


        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Proveedores</button><div class="ecommerce-dropdown-content"><a href="buscar_proveedores_todos.php">Buscar Proveedores</a><a href="dashboard_proveedores.php">Dashboard Proveedores</a><a href="proveedores_crear.php">Agregar Proveedor</a><a href="reporte_fallas_proveedores.php">Reporte Fallas a Fábrica</a><a href="listar_oc_pendientes_todos.php">Pedidos en Fabricación</a><a href="pedido_transito_china.php">Pedidos en Tránsito China</a><a href="buscar_proveedores_transferencias.php">Reporte Transferencias</a></div></div>
        
        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Compras</button><div class="ecommerce-dropdown-content"><a href="buscar_proveedores_old.php"  target="_blank">Compras Proveedores</a>
        <a href="codigos_arancelarios.php">Codigos Arancelarios</a>
        <a href="estudio_aduana.php">Estudio Aduana</a>        
        <a href="buscar_pedidos_elegidos_cotizaciones_proveed.php">Cotizaciones Elegidas</a>
        <a href="comparacion_productos_elegidos_cotizaciones_proveed.php">Comparación de Productos</a>
        <a href="comparacion_cotizaciones_proveedores.php">Comparación de Cotizaciones</a>
        <a href="elegir_productos_proveedor.php">Productos Económicos</a>
        <a href="activar_transito.php">Activar Productos</a>
        <a href="fletes.php">Gestión de Fletes</a>
        <a href="compras_mercancia_por_producto.php"> Compras Mercancia</a>
        <a href="registrar_entradas.php"> Reposicion Productos</a>
        <a href="cargador_cotizaciones.php">Cargar Cotizaciones</a> 
        <!-- Deshabilitado: use Nueva/Proforma para vincular la compra con la OC -->
        <a href="packing_list_almacen.php">Packing List Almacen</a>   
        <a href="analisis_productos.php"> Analisis Productos</a>
        <a href="margenes_ganancia.php"  target="_blank"> Margenes Ganancia</a>        
        <a href="analisis_cotizaciones_seleccion.php"  target="_blank">Seleccion Productos Cotizados</a></div></div>   
        <div class="ecommerce-dropdown">
            <button class="ecommerce-dropbtn">Web</button><div class="ecommerce-dropdown-content"><a href="https://www.one4cars.com/admin_blog.php" target="_blank">BLOG</a><a href="https://www.one4cars.com/sevencorp" target="_blank">Ventas Web (SevenCorp)</a><a href="https://www.one4cars.com/sevencorpweb" target="_blank">Gerencia Web</a><a href="https://www.one4cars.com/mayoristas" target="_blank">Detalles (Mayoristas)</a><a href="../ruta51/panel.php?usuario=RUTA51" target="_blank">Ruta 51 (Nuevo)</a>
                <a href="https://www.one4cars.com/sevencorpweb/imagen/induccion_vendedores.pdf" target="_blank">Induccion Vendedores</a>
            <a href="https://calendar.google.com/calendar/u/3/r" target="_blank">Calendario Google</a><a href="retirar_pagos.php">Retirar Pagos (Vendedores)</a>
            <a href="https://www.one4cars.com/admin_licencias.php" target="_blank">ADMIN</a>
            <a href="verificar_db_detalle.php" target="_blank">Diagnostico DB</a>    
            <a href="sync/verificar.php" target="_blank">Verificar sinc DB</a> 
            <a href="sincronizar_tablas_remotas.php" target="_blank"><i class="fas fa-sync-alt me-1"></i> Sincronizar Tablas Remotas</a>
            <a href="sync/detalle_diferencias.php" target="_blank">Verificar Estrucutura DB</a>                  
            <a href="https://one4cars-bot.onrender.com/marketing-panel" target="_blank">Marketing</a>
            <a href="generar_posts_instagram.php"><i class="fas fa-instagram me-1 text-danger"></i> Posts Instagram</a></div></div>

        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Vendedores</button>
            <div class="ecommerce-dropdown-content">
                <a href="buscar_vendedores.php">Gestión de Vendedores</a>
                <a href="dashboard_vendedores_nuevo.php"><i class="fas fa-chart-bar me-1"></i> Dashboard Rendimiento</a>
                <a href="vendedores_con_comision_pendiente.php" target="_blank">Comisiones Pendientes</a>                
                <a href="abrir_reportes_vendedores.php" target="_blank">Estados de Cuenta</a>
                <a href="https://www.one4cars.com/sevencorp" target="_blank">Panel de Ventas Web</a>
                <a href="dashboard_vendedores.php">Dashboard Vendedores</a>
                <a href="retirar_pagos.php">Retiro de Pagos</a></div></div>
        <div class="ecommerce-dropdown"><button class="ecommerce-dropbtn">Registros</button><div class="ecommerce-dropdown-content">
            <a href="../consultapanimport/registrodineropanimport.php" target="_blank">Panimport</a>
            <a href="../consultaweblocal2/registrodineroruta51.php" target="_blank">Ruta 51</a>
            <a href="../consultaweblocal2/registrodinero.php" target="_blank">SevenCorp</a>
            <a href="control_dolar_test.php" target="_blank">Dólar</a>
            <a href="ejecutar_limpieza.py" target="_blank">Limpíar Carpetas</a>
            <a href="api_activa.php" target="_blank">API ACTIVA</a>
            <a href="https://bot.95-111-228-86.sslip.io" target="_blank">BOT</a>
            <a href="verificar_db_detalle.php" target="_blank"><i class="fas fa-database me-1"></i> Diagnostico DB</a>
            <a href="control_gastos.php" target="_blank" style="border-top:1px solid rgba(255,255,255,0.1);margin-top:4px;padding-top:10px;"><i class="fas fa-wallet me-1"></i> <strong>Control Gastos</strong></a>            
            <a href="crm/index.php" style="border-top:1px solid rgba(255,255,255,0.1);margin-top:4px;padding-top:10px;padding-left:10px;"><i class="fas fa-user-friends me-1"></i> <strong>CRM</strong></a>            
        </div></div>
        
<div class="d-flex align-items-center gap-3 ms-3 px-3 border-start border-secondary">
    <div style="font-size: 10px; line-height: 1.1;">
        <span class="text-muted">BCV</span><br>
        <span class="text-info" style="font-size: 11px;">
            <?php echo number_format($dolarOficial, 2, ',', '.'); ?>
        </span>
    </div>

    <div style="font-size: 10px; line-height: 1.1;">
        <span class="text-muted">PARALELO</span><br>
        <span class="text-warning" style="font-size: 11px;">
            <?php echo number_format($dolarParalelo, 2, ',', '.'); ?>
        </span>
    </div>

    <div style="font-size: 10px; line-height: 1.1;">
        <span class="text-muted">BINANCE</span><br>
        <span style="font-size: 11px; color: #F3BA2F;">
            <?php echo number_format($dolarBinance, 2, ',', '.'); ?>
        </span>
    </div>

    <div style="font-size: 10px; line-height: 1.1;">
        <span class="text-muted">EURO</span><br>
        <span style="font-size: 11px; color: #a78bfa;">
            <?php echo number_format($euroOficial, 2, ',', '.'); ?>
        </span>
    </div>

    <div style="font-size: 10px; line-height: 1.1;">
        <span class="text-muted">Dif</span><br>
        <span class="text-info" style="font-size: 11px;">
            <?php 
                // Diferencia entre BCV y el más alto (Paralelo o Binance)
                $max_paralelo = max($dolarParalelo, $dolarBinance);
                $dif = ($max_paralelo > 0) ? (1 - ($dolarOficial / $max_paralelo)) * 100 : 0;
                echo number_format($dif, 2, ',', '.') . ' %'; 
            ?>
        </span>
    </div>

    <div style="font-size: 10px; line-height: 1.1; display:flex; align-items:center;">
        <?php require_once(__DIR__ . '/../modules/badge_remoto_header.php'); ?>
    </div>
</div>
    </div>
</div>