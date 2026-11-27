<?php
if (session_status() === PHP_SESSION_NONE) session_start();

// Reintenta escrituras que quedaron pendientes en la BD remota.
require_once(__DIR__ . '/remote_retry.php');
rr_procesar_si_hay_pendientes();

// --- Estado de las 5 tablas local vs remota (cache 5 min) ---
// Si el sincronizador borra el archivo de caché, la sesión se considera vencida.
function tablas_diff_cache_vigente_odoo() {
    if (!isset($_SESSION['td_estado'], $_SESSION['td_datos'], $_SESSION['td_t'])) return false;
    if ((time() - (int)$_SESSION['td_t']) >= 300) return false;
    $archivo = dirname(__DIR__) . '/modules/cache_tablas_diff.json';
    clearstatcache(true, $archivo);
    $actual = is_file($archivo) ? (int)filemtime($archivo) : 0;
    return $actual === (int)($_SESSION['td_file_t'] ?? 0);
}

function header_url_tablas_diff_odoo() {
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

function obtener_tablas_diff_header() {
    if (tablas_diff_cache_vigente_odoo()) return $_SESSION['td_datos'];

    $ctx = stream_context_create(array(
        'ssl'  => array('verify_peer' => false, 'verify_peer_name' => false),
        'http' => array('timeout' => 12, 'user_agent' => 'Mozilla/5.0'),
    ));
    $raw = @file_get_contents(header_url_tablas_diff_odoo(), false, $ctx);
    $d = json_decode((string)$raw, true);
    if (is_array($d) && isset($d['estado'])) {
        $_SESSION['td_estado'] = $d['estado'];
        $_SESSION['td_datos']  = $d;
        $_SESSION['td_t']      = time();
        $archivo_td = dirname(__DIR__) . '/modules/cache_tablas_diff.json';
        clearstatcache(true, $archivo_td);
        $_SESSION['td_file_t'] = is_file($archivo_td) ? (int)filemtime($archivo_td) : 0;
        return $d;
    }
    return array('estado' => 'error', 'texto' => 'TABLAS: SIN VERIFICAR', 'tablas' => array(), 'total' => 0);
}

$tablas_diff_estado_odoo = obtener_tablas_diff_header();
$GLOBALS['tablas_diff_estado'] = $tablas_diff_estado_odoo;

function obtener_dolar_header($type) {
    $cache_key = 'dolar_' . $type;
    $cache_time = 'dolar_' . $type . '_time';
    $cache_duration = 300;

    if (isset($_SESSION[$cache_key]) && isset($_SESSION[$cache_time])) {
        if ((time() - $_SESSION[$cache_time]) < $cache_duration) {
            return $_SESSION[$cache_key];
        }
    }

    $stream_opts = [
        "ssl" => ["verify_peer" => false, "verify_peer_name" => false], 
        "http" => ["timeout" => 2, "user_agent" => "Mozilla/5.0"]
    ];
    $val = 0;

    try {
        if ($type === 'binance') {
            $url = "https://api-dollar-0f0i.onrender.com/api/dolar/ves";
            $res = @file_get_contents($url, false, stream_context_create($stream_opts));
            if ($res) {
                $d = json_decode($res, true);
                $val = isset($d['binance']) ? (float)$d['binance'] : 0;
            }
        } elseif ($type === 'euro') {
            $url = "https://ve.dolarapi.com/v1/euros/oficial";
            $res = @file_get_contents($url, false, stream_context_create($stream_opts));
            if ($res) {
                $d = json_decode($res, true);
                $val = $d['promedio'] ?? 0;
            }
        } else {
            $url = "https://ve.dolarapi.com/v1/dolares/" . ($type == 'oficial' ? 'oficial' : 'paralelo');
            $res = @file_get_contents($url, false, stream_context_create($stream_opts));
            if ($res) {
                $d = json_decode($res, true);
                $val = $d['promedio'] ?? 0;
            }
        }
    } catch (Exception $e) { $val = 0; }

    if ($val <= 0) {
        if (isset($_SESSION[$cache_key])) {
            $val = $_SESSION[$cache_key];
        } else {
            if ($type == 'oficial') $val = 45.50;
            elseif ($type == 'binance') $val = 55.10;
            elseif ($type == 'euro') $val = 48.50;
            else $val = 54.20;
        }
    } else {
        $_SESSION[$cache_key] = $val;
        $_SESSION[$cache_time] = time();
    }

    return $val;
}

$dolarOficial  = obtener_dolar_header('oficial');
$dolarParalelo = obtener_dolar_header('paralelo');
$dolarBinance  = obtener_dolar_header('binance');
$euroOficial   = obtener_dolar_header('euro');
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="/sevencorp/">
    <title>SevenCorp | Panel</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="css/jquery-confirm.css"/>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="js/jquery-confirm.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <style>
        :root {
            --odoo-primary: #714B67;
            --odoo-primary-dark: #5D3C55;
            --odoo-primary-light: #875A7B;
            --odoo-secondary: #017E84;
            --odoo-success: #28a745;
            --odoo-danger: #dc3545;
            --odoo-warning: #f0ad4e;
            --odoo-info: #17a2b8;
            --odoo-bg: #F7F7F7;
            --odoo-sidebar: #3C3C51;
            --odoo-white: #FFFFFF;
            --odoo-text: #333333;
            --odoo-text-light: #6B6B80;
            --odoo-border: #DEE2E6;
            --odoo-card-shadow: 0 1px 3px rgba(0,0,0,0.08);
            --odoo-hover: #F0F0F0;
        }

        * { box-sizing: border-box; }

        body {
            background-color: var(--odoo-bg);
            color: var(--odoo-text);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            font-size: 13px;
            margin: 0;
            padding: 0;
            padding-top: 56px;
        }

        /* ===== TOP NAVBAR ===== */
        .odoo-navbar {
            background: var(--odoo-white);
            border-bottom: 1px solid var(--odoo-border);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 2000;
            height: 56px;
            display: flex;
            align-items: center;
            padding: 0 16px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.06);
        }

        .odoo-navbar .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            margin-right: 24px;
        }

        .odoo-navbar .brand img {
            height: 36px;
            border-radius: 6px;
        }

        .odoo-navbar .brand span {
            font-weight: 700;
            font-size: 15px;
            color: var(--odoo-primary);
            letter-spacing: -0.3px;
        }

        .odoo-navbar-nav {
            display: flex;
            align-items: center;
            gap: 4px;
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .odoo-navbar-nav .nav-item .nav-link {
            color: var(--odoo-text-light);
            font-size: 13px;
            font-weight: 500;
            padding: 8px 12px;
            border-radius: 6px;
            transition: all 0.15s ease;
            display: flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
        }

        .odoo-navbar-nav .nav-item .nav-link:hover {
            background: var(--odoo-hover);
            color: var(--odoo-primary);
        }

        .odoo-navbar-right {
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .odoo-badge {
            background: var(--odoo-primary);
            color: white;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }

        .odoo-btn-logout {
            background: transparent;
            color: var(--odoo-danger);
            border: 1px solid var(--odoo-danger);
            padding: 5px 14px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.15s ease;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .odoo-btn-logout:hover {
            background: var(--odoo-danger);
            color: white;
        }

        /* ===== DOLLAR TICKER ===== */
        .odoo-ticker {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-left: 20px;
            padding-left: 20px;
            border-left: 1px solid var(--odoo-border);
        }

        .odoo-ticker-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            line-height: 1.2;
        }

        .odoo-ticker-item .label {
            font-size: 9px;
            font-weight: 600;
            color: var(--odoo-text-light);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .odoo-ticker-item .value {
            font-size: 12px;
            font-weight: 700;
        }

        .odoo-ticker-item .value.bcv { color: var(--odoo-secondary); }
        .odoo-ticker-item .value.paralelo { color: var(--odoo-warning); }
        .odoo-ticker-item .value.binance { color: #F3BA2F; }
        .odoo-ticker-item .value.euro { color: #714B67; }
        .odoo-ticker-item .value.dif { color: var(--odoo-info); }

        /* ===== SIDEBAR MENU (ACCORDION) ===== */
        .odoo-sidebar {
            position: fixed;
            top: 56px;
            left: 0;
            bottom: 0;
            width: 220px;
            background: var(--odoo-sidebar);
            overflow-y: auto;
            z-index:1500;
            padding: 8px 0;
        }

        .odoo-sidebar .menu-group {
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }

        .odoo-sidebar .menu-group-title {
            display: flex;
            align-items: center;
            gap: 10px;
            color: rgba(255,255,255,0.85);
            font-size: 13px;
            font-weight: 500;
            padding: 11px 16px;
            cursor: pointer;
            user-select: none;
            transition: all 0.15s ease;
            border-left: 3px solid transparent;
        }

        .odoo-sidebar .menu-group-title:hover {
            background: rgba(255,255,255,0.06);
            color: #fff;
        }

        .odoo-sidebar .menu-group.open > .menu-group-title {
            background: rgba(255,255,255,0.05);
            color: #fff;
            border-left-color: var(--odoo-secondary);
        }

        .odoo-sidebar .menu-group-title .group-icon {
            width: 18px;
            text-align: center;
            font-size: 13px;
            color: rgba(255,255,255,0.5);
        }

        .odoo-sidebar .menu-group.open > .menu-group-title .group-icon {
            color: var(--odoo-secondary);
        }

        .odoo-sidebar .menu-group-title .group-arrow {
            margin-left: auto;
            font-size: 10px;
            color: rgba(255,255,255,0.35);
            transition: transform 0.2s ease;
        }

        .odoo-sidebar .menu-group.open > .menu-group-title .group-arrow {
            transform: rotate(90deg);
            color: var(--odoo-secondary);
        }

        .odoo-sidebar .menu-group-items {
            display: none;
            background: rgba(0,0,0,0.12);
        }

        .odoo-sidebar .menu-group.open > .menu-group-items {
            display: block;
        }

        .odoo-sidebar .menu-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 16px 8px 22px;
            color: rgba(255,255,255,0.65);
            text-decoration: none;
            font-size: 12.5px;
            font-weight: 400;
            transition: all 0.15s ease;
            border-left: 3px solid transparent;
        }

        .odoo-sidebar .menu-item:hover {
            background: rgba(255,255,255,0.08);
            color: #fff;
            border-left-color: var(--odoo-secondary);
        }

        .odoo-sidebar .menu-item i {
            width: 16px;
            text-align: center;
            font-size: 12px;
            color: rgba(255,255,255,0.4);
        }

        .odoo-sidebar .menu-item:hover i {
            color: var(--odoo-secondary);
        }

        /* Nested submenu within accordion */
        .odoo-sidebar .submenu {
            position: relative;
        }

        .odoo-sidebar .submenu > .menu-item::after {
            content: "\f105";
            font-family: "Font Awesome 6 Free";
            font-weight: 900;
            margin-left: auto;
            font-size: 10px;
            color: rgba(255,255,255,0.3);
            transition: transform 0.2s;
        }

        .odoo-sidebar .submenu:hover > .menu-item::after {
            transform: rotate(90deg);
            color: var(--odoo-secondary);
        }

        .odoo-sidebar .submenu-content {
            display: none;
            background: rgba(0,0,0,0.18);
        }

        .odoo-sidebar .submenu:hover .submenu-content {
            display: block;
        }

        .odoo-sidebar .submenu-content .menu-item {
            padding-left: 38px;
            font-size: 12px;
        }

        /* ===== MAIN CONTENT ===== */
        .odoo-main {
            margin-left: 220px;
            padding: 20px 24px;
            min-height: calc(100vh - 56px);
        }

        /* ===== CARDS (ODOO STYLE) ===== */
        .odoo-card {
            background: var(--odoo-white);
            border: 1px solid var(--odoo-border);
            border-radius: 8px;
            box-shadow: var(--odoo-card-shadow);
            margin-bottom: 20px;
            overflow: hidden;
        }

        .odoo-card-header {
            background: var(--odoo-white);
            border-bottom: 1px solid var(--odoo-border);
            padding: 12px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .odoo-card-header h5 {
            margin: 0;
            font-size: 14px;
            font-weight: 600;
            color: var(--odoo-text);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .odoo-card-header h5 i {
            color: var(--odoo-primary);
        }

        .odoo-card-body {
            padding: 16px;
        }

        .odoo-card-body.p-0 {
            padding: 0;
        }

        /* ===== TABLES ===== */
        .odoo-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }

        .odoo-table thead th {
            background: #F8F9FA;
            border-bottom: 2px solid var(--odoo-border);
            padding: 10px 12px;
            font-weight: 600;
            color: var(--odoo-text-light);
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            white-space: nowrap;
        }

        .odoo-table tbody td {
            padding: 10px 12px;
            border-bottom: 1px solid #F0F0F0;
            vertical-align: middle;
            color: var(--odoo-text);
        }

        .odoo-table tbody tr:hover {
            background: #F8F9FA;
        }

        .odoo-table tbody tr:last-child td {
            border-bottom: none;
        }

        .odoo-table .row-total {
            background: #F8F9FA;
            font-weight: 700;
        }

        .odoo-table .row-total td {
            border-top: 2px solid var(--odoo-border);
        }

        /* ===== BUTTONS (ODOO STYLE) ===== */
        .odoo-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
            border: none;
            cursor: pointer;
            transition: all 0.15s ease;
            text-decoration: none;
            white-space: nowrap;
        }

        .odoo-btn-primary {
            background: var(--odoo-primary);
            color: white;
        }
        .odoo-btn-primary:hover { background: var(--odoo-primary-dark); color: white; }

        .odoo-btn-success {
            background: var(--odoo-success);
            color: white;
        }
        .odoo-btn-success:hover { background: #218838; color: white; }

        .odoo-btn-danger {
            background: var(--odoo-danger);
            color: white;
        }
        .odoo-btn-danger:hover { background: #c82333; color: white; }

        .odoo-btn-warning {
            background: var(--odoo-warning);
            color: #212529;
        }
        .odoo-btn-warning:hover { background: #e0a800; color: #212529; }

        .odoo-btn-info {
            background: var(--odoo-info);
            color: white;
        }
        .odoo-btn-info:hover { background: #138496; color: white; }

        .odoo-btn-outline {
            background: transparent;
            border: 1px solid var(--odoo-border);
            color: var(--odoo-text);
        }
        .odoo-btn-outline:hover { background: var(--odoo-hover); }

        .odoo-btn-sm {
            padding: 3px 8px;
            font-size: 11px;
        }

        .odoo-btn-xs {
            padding: 2px 6px;
            font-size: 10px;
        }

        /* ===== FORMS ===== */
        .odoo-form-control {
            background: var(--odoo-white);
            border: 1px solid #CCC;
            border-radius: 4px;
            padding: 6px 10px;
            font-size: 13px;
            color: var(--odoo-text);
            transition: border-color 0.15s;
        }

        .odoo-form-control:focus {
            border-color: var(--odoo-primary);
            outline: none;
            box-shadow: 0 0 0 2px rgba(113,75,103,0.15);
        }

        .odoo-form-select {
            background: var(--odoo-white);
            border: 1px solid #CCC;
            border-radius: 4px;
            padding: 6px 10px;
            font-size: 13px;
            color: var(--odoo-text);
        }

        .odoo-form-label {
            font-size: 12px;
            font-weight: 600;
            color: var(--odoo-text-light);
            margin-bottom: 4px;
        }

        /* ===== STATUS BADGES ===== */
        .odoo-status {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
        }

        .odoo-status-success { background: #D4EDDA; color: #155724; }
        .odoo-status-danger { background: #F8D7DA; color: #721C24; }
        .odoo-status-warning { background: #FFF3CD; color: #856404; }
        .odoo-status-info { background: #D1ECF1; color: #0C5460; }

        /* ===== SECTION TITLE ===== */
        .odoo-section-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--odoo-text);
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .odoo-section-title i {
            color: var(--odoo-primary);
        }

        /* ===== ALERTA BAR ===== */
        #db-sync-warning {
            display:none;
            position:fixed;
            top:56px;
            left:220px;
            right:0;
            z-index:1999;
            padding:8px 20px;
            font-size:12px;
            font-weight:600;
            text-align:center;
            cursor:pointer;
        }

        /* ===== FOOTER ===== */
        .odoo-footer {
            text-align: center;
            padding: 20px;
            margin-top: 40px;
            border-top: 1px solid var(--odoo-border);
            color: var(--odoo-text-light);
            font-size: 12px;
        }

        /* ===== UTILITY ===== */
        .text-odoo-primary { color: var(--odoo-primary) !important; }
        .text-odoo-success { color: var(--odoo-success) !important; }
        .text-odoo-danger { color: var(--odoo-danger) !important; }
        .text-odoo-warning { color: var(--odoo-warning) !important; }
        .bg-odoo-primary { background: var(--odoo-primary) !important; }

        .parpadea { animation: blink 1s infinite; }
        @keyframes blink { 50% { opacity: 0.5; } }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 992px) {
            .odoo-sidebar { display: none; }
            .odoo-main { margin-left: 0; }
            #db-sync-warning { left: 0; }
        }

        /* ===== SCROLLBAR ===== */
        .odoo-sidebar::-webkit-scrollbar { width: 6px; }
        .odoo-sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.2); border-radius: 3px; }

        /* ===== MODULES OVERRIDE (Bootstrap to Odoo) ===== */
        .odoo-main .card {
            background: var(--odoo-white);
            border: 1px solid var(--odoo-border);
            border-radius: 8px;
            box-shadow: var(--odoo-card-shadow);
            margin-bottom: 20px;
        }

        .odoo-main .card-header {
            background: var(--odoo-white) !important;
            border-bottom: 1px solid var(--odoo-border);
            color: var(--odoo-text) !important;
            border-radius: 8px 8px 0 0 !important;
            padding: 12px 16px;
        }

        .odoo-main .card-header h5,
        .odoo-main .card-header h6 {
            color: var(--odoo-text) !important;
            font-size: 14px;
            font-weight: 600;
            margin: 0;
        }

        .odoo-main .card-body {
            padding: 16px;
        }

        .odoo-main .table {
            --bs-table-bg: transparent;
            --bs-table-color: var(--odoo-text);
            --bs-table-border-color: #F0F0F0;
            font-size: 12px;
        }

        .odoo-main .table thead th {
            background: #F8F9FA;
            border-bottom: 2px solid var(--odoo-border);
            color: var(--odoo-text-light);
            font-weight: 600;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            padding: 10px 12px;
        }

        .odoo-main .table td {
            padding: 10px 12px;
            vertical-align: middle;
        }

        .odoo-main .table-striped > tbody > tr:nth-of-type(odd) > * {
            --bs-table-accent-bg: rgba(0,0,0,0.015);
        }

        .odoo-main .table-hover > tbody > tr:hover > * {
            --bs-table-hover-bg: #F8F9FA;
        }

        .odoo-main .table-dark {
            --bs-table-bg: #3C3C51;
            --bs-table-color: #fff;
            --bs-table-border-color: rgba(255,255,255,0.1);
        }

        .odoo-main .table-dark thead {
            background: #3C3C51;
        }

        .odoo-main .table-light {
            --bs-table-bg: #F8F9FA;
            --bs-table-color: var(--odoo-text);
            --bs-table-border-color: var(--odoo-border);
        }

        .odoo-main .table-active {
            --bs-table-bg: #E9ECEF;
            --bs-table-color: var(--odoo-text);
        }

        .odoo-main .table-secondary {
            --bs-table-bg: #E9ECEF;
            --bs-table-color: var(--odoo-text);
        }

        .odoo-main .table-success {
            --bs-table-bg: #D4EDDA;
            --bs-table-color: #155724;
        }

        .odoo-main .table-warning {
            --bs-table-bg: #FFF3CD;
            --bs-table-color: #856404;
        }

        .odoo-main .table-danger {
            --bs-table-bg: #F8D7DA;
            --bs-table-color: #721C24;
        }

        .odoo-main .table-info {
            --bs-table-bg: #D1ECF1;
            --bs-table-color: #0C5460;
        }

        /* Override card header colors per module */
        .odoo-main .card-header.bg-primary {
            background: var(--odoo-primary) !important;
            color: white !important;
            border-color: var(--odoo-primary) !important;
        }
        .odoo-main .card-header.bg-primary h5 { color: white !important; }

        .odoo-main .card-header.bg-success {
            background: var(--odoo-success) !important;
            color: white !important;
            border-color: var(--odoo-success) !important;
        }
        .odoo-main .card-header.bg-success h5 { color: white !important; }

        .odoo-main .card-header.bg-danger {
            background: var(--odoo-danger) !important;
            color: white !important;
            border-color: var(--odoo-danger) !important;
        }
        .odoo-main .card-header.bg-danger h5 { color: white !important; }

        .odoo-main .card-header.bg-warning {
            background: var(--odoo-warning) !important;
            color: #212529 !important;
            border-color: var(--odoo-warning) !important;
        }
        .odoo-main .card-header.bg-warning h5 { color: #212529 !important; }

        .odoo-main .card-header.bg-info {
            background: var(--odoo-info) !important;
            color: white !important;
            border-color: var(--odoo-info) !important;
        }
        .odoo-main .card-header.bg-info h5 { color: white !important; }

        .odoo-main .card-header.bg-dark {
            background: #3C3C51 !important;
            color: white !important;
            border-color: #3C3C51 !important;
        }
        .odoo-main .card-header.bg-dark h5 { color: white !important; }

        /* Buttons within modules */
        .odoo-main .btn {
            border-radius: 4px;
            font-weight: 500;
            font-size: 12px;
            transition: all 0.15s ease;
        }

        .odoo-main .btn-sm {
            padding: 4px 10px;
            font-size: 11px;
        }

        .odoo-main .btn-primary {
            background: var(--odoo-primary);
            border-color: var(--odoo-primary);
        }
        .odoo-main .btn-primary:hover {
            background: var(--odoo-primary-dark);
            border-color: var(--odoo-primary-dark);
        }

        .odoo-main .btn-success {
            background: var(--odoo-success);
            border-color: var(--odoo-success);
        }

        .odoo-main .btn-danger {
            background: var(--odoo-danger);
            border-color: var(--odoo-danger);
        }

        .odoo-main .btn-warning {
            background: var(--odoo-warning);
            border-color: var(--odoo-warning);
            color: #212529;
        }

        .odoo-main .btn-info {
            background: var(--odoo-info);
            border-color: var(--odoo-info);
        }

        .odoo-main .btn-dark {
            background: #3C3C51;
            border-color: #3C3C51;
        }

        .odoo-main .btn-outline-primary {
            color: var(--odoo-primary);
            border-color: var(--odoo-primary);
        }
        .odoo-main .btn-outline-primary:hover {
            background: var(--odoo-primary);
            color: white;
        }

        .odoo-main .btn-outline-dark {
            color: #3C3C51;
            border-color: #3C3C51;
        }
        .odoo-main .btn-outline-dark:hover {
            background: #3C3C51;
            color: white;
        }

        .odoo-main .btn-outline-info {
            color: var(--odoo-info);
            border-color: var(--odoo-info);
        }
        .odoo-main .btn-outline-info:hover {
            background: var(--odoo-info);
            color: white;
        }

        .odoo-main .btn-outline-danger {
            color: var(--odoo-danger);
            border-color: var(--odoo-danger);
        }
        .odoo-main .btn-outline-danger:hover {
            background: var(--odoo-danger);
            color: white;
        }

        .odoo-main .btn-outline-warning {
            color: #856404;
            border-color: var(--odoo-warning);
        }
        .odoo-main .btn-outline-warning:hover {
            background: var(--odoo-warning);
            color: #212529;
        }

        .odoo-main .btn-link {
            color: var(--odoo-primary);
            text-decoration: none;
        }
        .odoo-main .btn-link:hover {
            color: var(--odoo-primary-dark);
        }

        /* Forms within modules */
        .odoo-main .form-control,
        .odoo-main .form-select {
            background: var(--odoo-white);
            border: 1px solid #CCC;
            border-radius: 4px;
            color: var(--odoo-text);
            font-size: 12px;
        }

        .odoo-main .form-control:focus,
        .odoo-main .form-select:focus {
            border-color: var(--odoo-primary);
            box-shadow: 0 0 0 2px rgba(113,75,103,0.15);
        }

        .odoo-main .form-control-sm,
        .odoo-main .form-select-sm {
            font-size: 11px;
            padding: 3px 8px;
        }

        /* Text colors */
        .odoo-main .text-primary { color: var(--odoo-primary) !important; }
        .odoo-main .text-success { color: var(--odoo-success) !important; }
        .odoo-main .text-danger { color: var(--odoo-danger) !important; }
        .odoo-main .text-warning { color: var(--odoo-warning) !important; }
        .odoo-main .text-info { color: var(--odoo-info) !important; }
        .odoo-main .text-muted { color: var(--odoo-text-light) !important; }
        .odoo-main .text-white { color: #fff !important; }
        .odoo-main .text-dark { color: var(--odoo-text) !important; }

        /* Background colors for rows */
        .odoo-main .bg-primary { background-color: var(--odoo-primary) !important; }
        .odoo-main .bg-success { background-color: var(--odoo-success) !important; }
        .odoo-main .bg-danger { background-color: var(--odoo-danger) !important; }
        .odoo-main .bg-warning { background-color: var(--odoo-warning) !important; }
        .odoo-main .bg-info { background-color: var(--odoo-info) !important; }
        .odoo-main .bg-dark { background-color: #3C3C51 !important; }
        .odoo-main .bg-light { background-color: #F8F9FA !important; }

        /* Borders */
        .odoo-main .border-warning { border-color: var(--odoo-warning) !important; }
        .odoo-main .border-info { border-color: var(--odoo-info) !important; }
        .odoo-main .border-danger { border-color: var(--odoo-danger) !important; }
        .odoo-main .border-primary { border-color: var(--odoo-primary) !important; }
        .odoo-main .border-success { border-color: var(--odoo-success) !important; }

        /* Badges */
        .odoo-main .badge { border-radius: 4px; font-weight: 600; }

        /* Responsive tables */
        .odoo-main .table-responsive {
            border: none;
        }

        /* Animation */
        .odoo-main .parpadea { animation: blink 1s infinite; }
    </style>
    
    <script>
        function printe() { window.print(); }
    </script>
</head>
<body>

<div id="db-sync-warning"></div>
<script>
(function(){
    var cache = localStorage.getItem('db_sync_status');
    if(cache){
        try {
            var d = JSON.parse(cache);
            if(d.last_check && (Date.now()/1000 - d.last_check) < 300){
                mostrarAvisoDB(d);
                return;
            }
        } catch(e){}
    }
    fetch('logica/verificar_db_remota.php')
        .then(function(r){ return r.json(); })
        .then(function(d){
            if(d.success){
                localStorage.setItem('db_sync_status', JSON.stringify(d));
                mostrarAvisoDB(d);
            }
        })
        .catch(function(){});
})();
function mostrarAvisoDB(d){
    var el = document.getElementById('db-sync-warning');
    if(!el) return;
    if(d.status === 'SYNC_OK'){
        el.style.display = 'none';
        return;
    }
    el.style.display = 'block';
    if(d.status === 'ADVERTENCIA'){
        el.style.background = '#FFF3CD';
        el.style.color = '#856404';
        el.style.borderBottom = '2px solid #FFC107';
    } else if(d.status === 'CRITICO'){
        el.style.background = '#F8D7DA';
        el.style.color = '#721C24';
        el.style.borderBottom = '2px solid #DC3545';
    } else if(d.status === 'ERROR_CONEXION'){
        el.style.background = '#D1ECF1';
        el.style.color = '#0C5460';
        el.style.borderBottom = '2px solid #17A2B8';
    }
    var msg = 'DB: ';
    if(d.status === 'ERROR_CONEXION') msg += 'No se pudo conectar a la base remota';
    else msg += d.total_issues + ' diferencias | Local:' + d.tables_local + ' Remota:' + d.tables_remote + ' OK:' + d.matched;
    msg += ' — Click para ver detalles';
    el.innerHTML = msg;
}
</script>

<!-- TOP NAVBAR -->
<nav class="odoo-navbar">
    <a class="brand" href="panel_nuevo.php">
        <img src="../sevencorp/imagen/brand_logo.jpg" alt="Logo">
        <span>SevenCorp</span>
    </a>

    <ul class="odoo-navbar-nav">
        <li class="nav-item"><a class="nav-link" href="panel_nuevo.php"><i class="fas fa-home"></i> Inicio</a></li>
        <li class="nav-item"><a class="nav-link" href="#" onclick="printe()"><i class="fas fa-print"></i> Imprimir</a></li>
        <li class="nav-item"><a class="nav-link" href="/sevencorp/REPUESTOS2.php" target="_blank"><i class="fas fa-box"></i> Recursos</a></li>
        <li class="nav-item"><a class="nav-link" href="generar_alerta.php" target="_blank"><i class="fas fa-bell"></i> Alerta</a></li>
    </ul>

    <div class="odoo-ticker">
        <div class="odoo-ticker-item">
            <span class="label">BCV</span>
            <span class="value bcv"><?php echo number_format($dolarOficial, 2, ',', '.'); ?></span>
        </div>
        <div class="odoo-ticker-item">
            <span class="label">Paralelo</span>
            <span class="value paralelo"><?php echo number_format($dolarParalelo, 2, ',', '.'); ?></span>
        </div>
        <div class="odoo-ticker-item">
            <span class="label">Binance</span>
            <span class="value binance"><?php echo number_format($dolarBinance, 2, ',', '.'); ?></span>
        </div>
        <div class="odoo-ticker-item">
            <span class="label">Euro</span>
            <span class="value euro"><?php echo number_format($euroOficial, 2, ',', '.'); ?></span>
        </div>
        <div class="odoo-ticker-item">
            <span class="label">Dif</span>
            <span class="value dif">
                <?php 
                    $max_paralelo = max($dolarParalelo, $dolarBinance);
                    $dif = ($max_paralelo > 0) ? (1 - ($dolarOficial / $max_paralelo)) * 100 : 0;
                    echo number_format($dif, 2, ',', '.') . ' %'; 
                ?>
            </span>
        </div>

        <div class="odoo-ticker-item" style="padding-left:8px;border-left:1px solid rgba(255,255,255,.15);">
            <?php require_once(__DIR__ . '/../modules/badge_remoto_header.php'); ?>
        </div>
    </div>

    <div class="odoo-navbar-right">
        <span class="odoo-badge">
            <?php echo isset($_SESSION['porcentaje']) ? "VIGENTE: " . number_format((1 - $_SESSION['porcentaje']) * 100, 0) . "%" : ""; ?>
        </span>
        <a class="odoo-btn-logout" href="logout.php"><i class="fas fa-power-off"></i> Salir</a>
    </div>
</nav>

<?php
// Alerta si las 5 tablas local/remota no coinciden (cacheada 5 min).
require_once(__DIR__ . '/../modules/alerta_tablas_header.php');
?>

<!-- SIDEBAR -->
<aside class="odoo-sidebar">
    <div class="menu-group" data-group="ventas">
        <div class="menu-group-title"><i class="fas fa-shopping-cart group-icon"></i> Ventas <i class="fas fa-chevron-right group-arrow"></i></div>
        <div class="menu-group-items">
            <a class="menu-item" href="buscar_clientes_nuevo.php" target="_blank"><i class="fas fa-tag"></i> Ventas</a>
            <a class="menu-item" href="dashboard_ventas.php" target="_blank"><i class="fas fa-chart-line"></i> Dashboard Ventas</a>
            <div class="submenu">
                <a class="menu-item" href="#"><i class="fas fa-file-invoice"></i> Pedidos</a>
                <div class="submenu-content">
                    <a class="menu-item" href="pedidos_web.php">Pedidos WEB</a>
                    <a class="menu-item" href="pedido_accion.php">Pedidos</a>
                </div>
            </div>
            <div class="submenu">
                <a class="menu-item" href="#"><i class="fas fa-undo"></i> Devoluciones</a>
                <div class="submenu-content">
                    <a class="menu-item" href="devoluciones_sin_entregar.php">Pendientes</a>
                    <a class="menu-item" href="devoluciones_entregadas.php">Completadas</a>
                    <a class="menu-item" href="reporte_devoluciones_productos.php">Reporte Total</a>
                </div>
            </div>
            <a class="menu-item" href="https://api.whatsapp.com/send?phone=584127021516" target="_blank"><i class="fab fa-whatsapp"></i> WhatsApp</a>
            <a class="menu-item" href="historial_chat.php" target="_blank"><i class="fas fa-comments"></i> Historial Chat</a>
            <a class="menu-item" href="https://one4cars-bot.onrender.com/cobranza" target="_blank"><i class="fas fa-money-bill"></i> Cobranzas</a>
            <a class="menu-item" href="calculadora_cotizacion.php" target="_blank"><i class="fas fa-calculator"></i> Calculadora Divisas</a>
            <a class="menu-item" href="calculadora_reversa.php" target="_blank"><i class="fas fa-calculator"></i> Calculadora Facturas</a>
        </div>
    </div>

    <div class="menu-group" data-group="facturacion">
        <div class="menu-group-title"><i class="fas fa-file-invoice-dollar group-icon"></i> Facturación <i class="fas fa-chevron-right group-arrow"></i></div>
        <div class="menu-group-items">
            <a class="menu-item" href="facturas.php" target="_blank"><i class="fas fa-file-invoice"></i> Facturas</a>
            <a class="menu-item" href="https://www.one4cars.com/subir_nota.php" target="_blank"><i class="fas fa-upload"></i> Subir Facturas</a>
            <a class="menu-item" href="https://www.one4cars.com/pendientes_foto.php" target="_blank"><i class="fas fa-camera"></i> Facturas sin Foto</a>
            <a class="menu-item" href="https://www.one4cars.com/lista_facturas.php" target="_blank"><i class="fas fa-list"></i> Lista Facturas</a>
            <a class="menu-item" href="https://www.one4cars.com/limpiar_fotos.php" target="_blank"><i class="fas fa-broom"></i> Limpiar Fotos</a>
        </div>
    </div>

    <div class="menu-group" data-group="clientes">
        <div class="menu-group-title"><i class="fas fa-users group-icon"></i> Clientes <i class="fas fa-chevron-right group-arrow"></i></div>
        <div class="menu-group-items">
            <a class="menu-item" href="crm_dashboard.php"><i class="fas fa-chart-pie"></i> CRM Dashboard</a>
            <a class="menu-item" href="crm_visitas.php"><i class="fas fa-user-friends"></i> CRM Clientes</a>
            <a class="menu-item" href="recompra_historial.php"><i class="fas fa-sync-alt"></i> Recompra / Historial</a>
            <a class="menu-item" href="https://www.one4cars.com/aprobadora_clientes.php" target="_blank"><i class="fas fa-check-circle"></i> Aprobar Clientes</a>
            <a class="menu-item" href="dashboard_clientes.php"><i class="fas fa-tachometer-alt"></i> Dashboard Clientes</a>
            <a class="menu-item" href="https://www.one4cars.com/buscar/puntos_de_venta_modificados.php" target="_blank"><i class="fas fa-user-edit"></i> Clientes Perfil</a>
            <a class="menu-item" href="clientes_nuevos.php"><i class="fas fa-user-plus"></i> Nuevos Clientes</a>
            <a class="menu-item" href="buscar_clientes_vendedores.php"><i class="fas fa-file-invoice"></i> Clientes con Facturas</a>
            <a class="menu-item" href="encuesta.php"><i class="fas fa-poll"></i> Encuesta Clientes</a>
            <a class="menu-item" href="proxima_visita.php"><i class="fas fa-calendar-check"></i> Visitas Clientes</a>
            <a class="menu-item" href="gestion_vendedores.php"><i class="fas fa-user-cog"></i> Asignar Clientes</a>
            <a class="menu-item" href="actualizar_dias_pago.php"><i class="fas fa-calendar"></i> Actualizar Dias Pago</a>
            <a class="menu-item" href="actualizar_foto.php"><i class="fas fa-camera"></i> Clientes sin Foto</a>
            <a class="menu-item" href="reparar_tab_clientes.php"><i class="fas fa-tools"></i> Reparar Tabla Clientes</a>
        </div>
    </div>

    <div class="menu-group" data-group="visitas">
        <div class="menu-group-title"><i class="fas fa-route group-icon"></i> Visitas <i class="fas fa-chevron-right group-arrow"></i></div>
        <div class="menu-group-items">
            <a class="menu-item" href="visitas_del_dia.php"><i class="fas fa-calendar-day"></i> Visitas del Día</a>
            <a class="menu-item" href="rutas_alerta.php"><i class="fas fa-bell"></i> Alertas de Rutas</a>
            <a class="menu-item" href="reporte_clientes_por_visitar.php"><i class="fas fa-list"></i> Clientes por Visitar</a>
            <a class="menu-item" href="dashboard_visitas.php"><i class="fas fa-tachometer-alt"></i> Dashboard Visitas</a>
            <a class="menu-item" href="reporte_clientes_por_visitar_por_zona.php"><i class="fas fa-map-marker-alt"></i> Por Zona</a>
            <a class="menu-item" href="reporte_clientes_por_visitar_por_vendedor.php"><i class="fas fa-user"></i> Por Vendedor</a>
            <a class="menu-item" href="calendario_visitas.php"><i class="fas fa-calendar-check"></i> Visitas Realizadas</a>
            <a class="menu-item" href="calendario_por_visitar.php"><i class="fas fa-calendar-alt"></i> Visitas Planificadas</a>
            <a class="menu-item" href="calendario_por_visitar_todos.php"><i class="fas fa-calendar"></i> Todos Calendarios</a>
            <a class="menu-item" href="buscar_zonas.php"><i class="fas fa-map"></i> Zonas de Clientes</a>
            <a class="menu-item" href="clientes_historico_compras_por_zona.php"><i class="fas fa-history"></i> Histórico por Zona</a>
        </div>
    </div>

    <div class="menu-group" data-group="productos">
        <div class="menu-group-title"><i class="fas fa-boxes group-icon"></i> Productos <i class="fas fa-chevron-right group-arrow"></i></div>
        <div class="menu-group-items">
            <a class="menu-item" href="productos.php" target="_blank"><i class="fas fa-box"></i> Gestión de Productos</a>
            <a class="menu-item" href="dashboard_productos.php"><i class="fas fa-tachometer-alt"></i> Dashboard Productos</a>
            <a class="menu-item" href="https://one4cars.com/sevencorpweb/productos_transito_web.php?vendedor=jcabral69" target="_blank"><i class="fas fa-shipping-fast"></i> Producto Transito</a>
            <a class="menu-item" href="editar_productos.php" target="_blank"><i class="fas fa-edit"></i> Editar Productos</a>
            <a class="menu-item" href="catalogos.php"><i class="fas fa-book"></i> Catálogo</a>
            <div class="submenu">
                <a class="menu-item" href="#"><i class="fas fa-car"></i> Modelos</a>
                <div class="submenu-content">
                    <a class="menu-item" href="modelos_toyota.php">Ver Modelos</a>
                    <a class="menu-item" href="busqueda_modelos.php">Buscar Modelos</a>
                    <a class="menu-item" href="modelo_crear.php">Crear Modelo</a>
                    <a class="menu-item" href="buscar_modelos.php">Editar Modelo</a>
                    <a class="menu-item" href="estadistica_modelos.php">Estadísticas</a>
                </div>
            </div>
            <a class="menu-item" href="estadistica_modelos.php"><i class="fas fa-chart-bar"></i> Estadísticas</a>
            <a class="menu-item" href="devoluciones.php"><i class="fas fa-undo"></i> Devoluciones Productos</a>
            <a class="menu-item" href="empaques_totales.php"><i class="fas fa-box"></i> Empaques</a>
            <a class="menu-item" href="margenes_ganancia.php" target="_blank"><i class="fas fa-percentage"></i> Márgenes Ganancia</a>
        </div>
    </div>

    <div class="menu-group" data-group="precios">
        <div class="menu-group-title"><i class="fas fa-tags group-icon"></i> Precios <i class="fas fa-chevron-right group-arrow"></i></div>
        <div class="menu-group-items">
            <a class="menu-item" href="https://www.one4cars.com/sevencorpweb/menu_precios.php" target="_blank"><i class="fas fa-tag"></i> Listas Precios Nuevo</a>
            <a class="menu-item" href="elegir_precio_lista.php"><i class="fas fa-list"></i> Listas Generales</a>
            <a class="menu-item" href="elegir_precio_lista_por_marca.php"><i class="fas fa-filter"></i> Listas por Marca</a>
            <a class="menu-item" href="lista_precios_detales_web.php"><i class="fas fa-print"></i> Listas Preimpresas</a>
            <a class="menu-item" href="catalogo_autopartes.php"><i class="fas fa-book-open"></i> Catálogo Autopartes</a>
            <a class="menu-item" href="catalogo_autopartes_one4cars_premium.php"><i class="fas fa-th"></i> Catálogo Cuadrícula</a>
            <a class="menu-item" href="historia_dolar.php" target="_blank"><i class="fas fa-history"></i> Historial Dólar</a>
        </div>
    </div>

    <div class="menu-group" data-group="almacen">
        <div class="menu-group-title"><i class="fas fa-warehouse group-icon"></i> Almacén <i class="fas fa-chevron-right group-arrow"></i></div>
        <div class="menu-group-items">
            <a class="menu-item" href="almacen.php"><i class="fas fa-dolly"></i> Gestión General</a>
            <a class="menu-item" href="dashboard_almacen.php"><i class="fas fa-tachometer-alt"></i> Dashboard Almacén</a>
            <a class="menu-item" href="despacho.php" target="_blank"><i class="fas fa-truck"></i> Despachos</a>
            <a class="menu-item" href="reporte_pendientes_por_cliente.php"><i class="fas fa-clock"></i> Productos por Despachar</a>
            <a class="menu-item" href="reporte_productos_pendientes.php"><i class="fas fa-list-ul"></i> Listado por Despachar</a>
            <a class="menu-item" href="actualiza_cantidad_despachada.php"><i class="fas fa-edit"></i> Actualiza Despacho</a>
            <a class="menu-item" href="pedido_almacen.php" target="_blank"><i class="fas fa-clipboard-list"></i> Pedidos al Almacén</a>
            <a class="menu-item" href="pedido_historico_almacen.php" target="_blank"><i class="fas fa-history"></i> Histórico Pedidos</a>
            <a class="menu-item" href="reporte_fallas_oficina.php"><i class="fas fa-exclamation-triangle"></i> Pedidos a Almacén (Fallas)</a>
        </div>
    </div>

    <div class="menu-group" data-group="inventario">
        <div class="menu-group-title"><i class="fas fa-clipboard-list group-icon"></i> Inventario <i class="fas fa-chevron-right group-arrow"></i></div>
        <div class="menu-group-items">
            <a class="menu-item" href="inventario.php"><i class="fas fa-boxes"></i> Inventario Actual</a>
            <a class="menu-item" href="dashboard_reposicion_inventario.php"><i class="fas fa-tachometer-alt"></i> Dashboard Inventario</a>
            <a class="menu-item" href="toma_inventario.php"><i class="fas fa-clipboard-check"></i> Toma de Inventario</a>
            <a class="menu-item" href="reportes_inventario_vista.php"><i class="fas fa-file-alt"></i> Reporte Oficina</a>
            <a class="menu-item" href="reportes_inventario_vista_almacen.php"><i class="fas fa-file-alt"></i> Reporte Almacén</a>
            <a class="menu-item" href="reporte_inventario_existencias.php"><i class="fas fa-box-open"></i> Reporte Existencias</a>
            <a class="menu-item" href="etiquetas.php" target="_blank"><i class="fas fa-barcode"></i> Empaque</a>
            <a class="menu-item" href="etiquetas2.php" target="_blank"><i class="fas fa-tag"></i> Etiquetas</a>
            <a class="menu-item" href="actualizar_tamano_empaque.php" target="_blank"><i class="fas fa-ruler"></i> Medidas Empaque</a>
            <a class="menu-item" href="reportes_inventario_sobre_existencia.php"><i class="fas fa-exclamation-circle"></i> Exceso Existencias</a>
            <a class="menu-item" href="impacto_agotamiento.php"><i class="fas fa-exclamation-triangle"></i> Impacto x Agotamiento</a>
        </div>
    </div>

    <div class="menu-group" data-group="proveedores">
        <div class="menu-group-title"><i class="fas fa-handshake group-icon"></i> Proveedores <i class="fas fa-chevron-right group-arrow"></i></div>
        <div class="menu-group-items">
            <a class="menu-item" href="buscar_proveedores_todos.php"><i class="fas fa-search"></i> Buscar Proveedores</a>
            <a class="menu-item" href="dashboard_proveedores.php"><i class="fas fa-tachometer-alt"></i> Dashboard Proveedores</a>
            <a class="menu-item" href="proveedores_crear.php"><i class="fas fa-plus-circle"></i> Agregar Proveedor</a>
            <a class="menu-item" href="reporte_fallas_proveedores.php"><i class="fas fa-exclamation-triangle"></i> Reporte Fallas</a>
            <a class="menu-item" href="listar_oc_pendientes_todos.php"><i class="fas fa-industry"></i> Pedidos en Fabricación</a>
            <a class="menu-item" href="pedido_transito_china.php"><i class="fas fa-ship"></i> Pedidos en Tránsito</a>
            <a class="menu-item" href="buscar_proveedores_transferencias.php"><i class="fas fa-exchange-alt"></i> Reporte Transferencias</a>
        </div>
    </div>

    <div class="menu-group" data-group="compras">
        <div class="menu-group-title"><i class="fas fa-shopping-bag group-icon"></i> Compras <i class="fas fa-chevron-right group-arrow"></i></div>
        <div class="menu-group-items">
            <a class="menu-item" href="buscar_proveedores_old.php" target="_blank"><i class="fas fa-cart-plus"></i> Compras Proveedores</a>
            <a class="menu-item" href="codigos_arancelarios.php"><i class="fas fa-hashtag"></i> Códigos Arancelarios</a>
            <a class="menu-item" href="buscar_pedidos_elegidos_cotizaciones_proveed.php"><i class="fas fa-check-double"></i> Cotizaciones Elegidas</a>
            <a class="menu-item" href="comparacion_productos_elegidos_cotizaciones_proveed.php"><i class="fas fa-balance-scale"></i> Comparación Productos</a>
            <a class="menu-item" href="comparacion_cotizaciones_proveedores.php"><i class="fas fa-balance-scale-left"></i> Comparación Cotizaciones</a>
            <a class="menu-item" href="elegir_productos_proveedor.php"><i class="fas fa-hand-holding-usd"></i> Productos Económicos</a>
            <a class="menu-item" href="activar_transito.php"><i class="fas fa-toggle-on"></i> Activar Productos</a>
            <a class="menu-item" href="fletes.php"><i class="fas fa-shipping-fast"></i> Gestión de Fletes</a>
            <a class="menu-item" href="compras_mercancia_por_producto.php"><i class="fas fa-box-open"></i> Compras Mercancía</a>
            <a class="menu-item" href="registrar_entradas.php"><i class="fas fa-dolly"></i> Reposición Productos</a>
            <a class="menu-item" href="cargador_cotizaciones.php"><i class="fas fa-file-upload"></i> Cargar Cotizaciones</a>
            <a class="menu-item" href="cargador_facturas.php"><i class="fas fa-file-upload"></i> Cargar Compras</a>
            <a class="menu-item" href="analisis_productos.php"><i class="fas fa-chart-scatter"></i> Análisis Productos</a>
            <a class="menu-item" href="analisis_cotizaciones_seleccion.php" target="_blank"><i class="fas fa-check-circle"></i> Selección Cotizados</a>
        </div>
    </div>

    <div class="menu-group" data-group="web">
        <div class="menu-group-title"><i class="fas fa-globe group-icon"></i> Web <i class="fas fa-chevron-right group-arrow"></i></div>
        <div class="menu-group-items">
            <a class="menu-item" href="https://www.one4cars.com/admin_blog.php" target="_blank"><i class="fas fa-rss"></i> BLOG</a>
            <a class="menu-item" href="https://www.one4cars.com/sevencorp" target="_blank"><i class="fas fa-globe"></i> Ventas Web</a>
            <a class="menu-item" href="https://www.one4cars.com/sevencorpweb" target="_blank"><i class="fas fa-tachometer-alt"></i> Gerencia Web</a>
            <a class="menu-item" href="https://www.one4cars.com/mayoristas" target="_blank"><i class="fas fa-store"></i> Mayoristas</a>
            <a class="menu-item" href="../ruta51/panel.php?usuario=RUTA51" target="_blank"><i class="fas fa-route"></i> Ruta 51</a>
            <a class="menu-item" href="https://www.one4cars.com/sevencorpweb/imagen/induccion_vendedores.pdf" target="_blank"><i class="fas fa-file-pdf"></i> Inducción Vendedores</a>
            <a class="menu-item" href="https://calendar.google.com/calendar/u/3/r" target="_blank"><i class="fas fa-calendar"></i> Calendario Google</a>
            <a class="menu-item" href="retirar_pagos.php"><i class="fas fa-money-bill-wave"></i> Retirar Pagos</a>
            <a class="menu-item" href="https://www.one4cars.com/admin_licencias.php" target="_blank"><i class="fas fa-cog"></i> ADMIN</a>
            <a class="menu-item" href="verificar_db_detalle.php" target="_blank"><i class="fas fa-database"></i> Diagnóstico DB</a>
            <a class="menu-item" href="sync/verificar.php" target="_blank"><i class="fas fa-sync"></i> Verificar Sync DB</a>
            <a class="menu-item" href="sincronizar_tablas_remotas.php" target="_blank"><i class="fas fa-sync-alt"></i> Sincronizar Tablas Remotas</a>
            <a class="menu-item" href="sync/detalle_diferencias.php" target="_blank"><i class="fas fa-code-branch"></i> Verificar Estructura DB</a>
            <a class="menu-item" href="https://one4cars-bot.onrender.com/marketing-panel" target="_blank"><i class="fas fa-bullhorn"></i> Marketing</a>
            <a class="menu-item" href="generar_posts_instagram.php"><i class="fab fa-instagram"></i> Posts Instagram</a>
        </div>
    </div>

    <div class="menu-group" data-group="vendedores">
        <div class="menu-group-title"><i class="fas fa-user-tie group-icon"></i> Vendedores <i class="fas fa-chevron-right group-arrow"></i></div>
        <div class="menu-group-items">
            <a class="menu-item" href="buscar_vendedores.php"><i class="fas fa-users"></i> Gestión de Vendedores</a>
            <a class="menu-item" href="dashboard_vendedores_nuevo.php"><i class="fas fa-chart-bar"></i> Dashboard Rendimiento</a>
            <a class="menu-item" href="vendedores_con_comision_pendiente.php" target="_blank"><i class="fas fa-coins"></i> Comisiones Pendientes</a>
            <a class="menu-item" href="abrir_reportes_vendedores.php" target="_blank"><i class="fas fa-file-alt"></i> Estados de Cuenta</a>
            <a class="menu-item" href="https://www.one4cars.com/sevencorp" target="_blank"><i class="fas fa-globe"></i> Panel Ventas Web</a>
            <a class="menu-item" href="dashboard_vendedores.php"><i class="fas fa-tachometer-alt"></i> Dashboard Vendedores</a>
            <a class="menu-item" href="retirar_pagos.php"><i class="fas fa-money-bill"></i> Retiro de Pagos</a>
        </div>
    </div>

    <div class="menu-group" data-group="registros">
        <div class="menu-group-title"><i class="fas fa-database group-icon"></i> Registros <i class="fas fa-chevron-right group-arrow"></i></div>
        <div class="menu-group-items">
            <a class="menu-item" href="../consultapanimport/registrodineropanimport.php" target="_blank"><i class="fas fa-file-invoice-dollar"></i> Panimport</a>
            <a class="menu-item" href="../consultaweblocal2/registrodineroruta51.php" target="_blank"><i class="fas fa-file-invoice-dollar"></i> Ruta 51</a>
            <a class="menu-item" href="../consultaweblocal2/registrodinero.php" target="_blank"><i class="fas fa-file-invoice-dollar"></i> SevenCorp</a>
            <a class="menu-item" href="control_dolar_test.php" target="_blank"><i class="fas fa-dollar-sign"></i> Dólar</a>
            <a class="menu-item" href="ejecutar_limpieza.py" target="_blank"><i class="fas fa-broom"></i> Limpiar Carpetas</a>
            <a class="menu-item" href="api_activa.php" target="_blank"><i class="fas fa-plug"></i> API ACTIVA</a>
            <a class="menu-item" href="https://one4cars-bot.onrender.com/" target="_blank"><i class="fas fa-robot"></i> BOT</a>
            <a class="menu-item" href="verificar_db_detalle.php" target="_blank"><i class="fas fa-database"></i> Diagnóstico DB</a>
            <a class="menu-item" href="control_gastos.php" target="_blank"><i class="fas fa-wallet"></i> Control Gastos</a>
        </div>
    </div>
</aside>

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.odoo-sidebar .menu-group-title').forEach(function(title) {
        title.addEventListener('click', function(e) {
            e.preventDefault();
            var group = this.parentElement;
            var wasOpen = group.classList.contains('open');
            
            // Opcional: cerrar otros grupos (modo acordeón puro)
            // document.querySelectorAll('.odoo-sidebar .menu-group.open').forEach(function(g) {
            //     if (g !== group) g.classList.remove('open');
            // });
            
            group.classList.toggle('open', !wasOpen);
        });
    });
});
</script>
