<?php
session_start();
define("NRO_REGISTROS", 50);
require_once('coneccion/conexion.php'); // Assuming this connects to PDO

// If the session was closed elsewhere
$definido = isset($_SESSION['usuario']);
// Variable is not defined
if ($definido == false) {
    header("Location: error1.php");
    exit();
}
$search_keyword="";
// --- API Functions for Dolar Rates ---
function obtenerDolarOficial() {
    $url = "https://ve.dolarapi.com/v1/dolares/oficial";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);
    $data = json_decode($response, true);
    if ($data === null || !isset($data['promedio'])) {
        return "N/A"; // Return Not Applicable if data is not available
    }
    return $data['promedio'];
}

function obtenerDolarParalelo() {
    $url = "https://ve.dolarapi.com/v1/dolares/paralelo";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);
    $data = json_decode($response, true);
    if ($data === null || !isset($data['promedio'])) {
        return "N/A"; // Return Not Applicable if data is not available
    }
    return $data['promedio'];
}

$dolarOficial = obtenerDolarOficial();
$dolarParalelo = obtenerDolarParalelo();

// Initialize variables for vendor details to avoid undefined notices
$id_vendedor = $_GET['id_vendedor'] ?? null;
$nombre_vendedor = $_SESSION['nombre'] ?? '';
$direccion_vendedor = $_SESSION['direccion'] ?? '';
$cedula_vendedor = $_SESSION['cedula_vendedor'] ?? '';
$telefono_vendedor = $_SESSION['telefono_vendedor'] ?? '';
$celular_vendedor = $_SESSION['celular_vendedor'] ?? '';

if ($id_vendedor) {
    // Sanitize id_vendedor for database query
    $id_vendedor = filter_var($id_vendedor, FILTER_SANITIZE_NUMBER_INT);

    $sql_vendedor = 'SELECT * FROM tab_vendedores WHERE id_vendedor = :id_vendedor';
    $query_vendedor = $pdo_conn->prepare($sql_vendedor);
    $query_vendedor->bindParam(':id_vendedor', $id_vendedor, PDO::PARAM_INT);
    $query_vendedor->execute();
    $result_vendedor = $query_vendedor->fetch(PDO::FETCH_OBJ);

    if ($result_vendedor) {
        // Update session variables AND local variables for immediate use
        $_SESSION['nombre'] = $nombre_vendedor = $result_vendedor->nombre;
        $_SESSION['direccion'] = $direccion_vendedor = $result_vendedor->direccion;
        $_SESSION['cedula_vendedor'] = $cedula_vendedor = $result_vendedor->cedula_vendedor;
        $_SESSION['id_vendedor'] = $id_vendedor = $result_vendedor->id_vendedor;
        $_SESSION['telefono_vendedor'] = $telefono_vendedor = $result_vendedor->telefono_vendedor;
        $_SESSION['celular_vendedor'] = $celular_vendedor = $result_vendedor->celular_vendedor;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>SevenCorp - Facturas Pendientes</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script type="text/javascript" src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <link rel="stylesheet" type="text/css" href="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.4/jquery-confirm.min.css"/>
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.4/jquery-confirm.min.js"></script>

    <link rel="shortcut icon" href="imagen/avatar.png" />
    <meta name="viewport" content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">

    <style type="text/css">
        :root {
            --primary-color: #007bff; /* Blue */
            --secondary-color: #6c757d; /* Gray */
            --success-color: #28a745; /* Green */
            --danger-color: #dc3545; /* Red */
            --info-color: #17a2b8;    /* Cyan */
            --warning-color: #ffc107; /* Yellow */
            --light-bg: #f8f9fa;      /* Light gray background */
            --dark-text: #343a40;     /* Dark gray text */
            --border-color: #dee2e6;  /* Light border */
            --card-bg: #ffffff;      /* White card background */
            --header-bg: #e9ecef;     /* Table header background */
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: var(--dark-text);
            background-color: var(--light-bg);
            padding-bottom: 30px; /* Add some padding to the bottom */
        }

        /* --- Navbar --- */
        .navbar {
            background-color: var(--card-bg);
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            padding: 10px 0;
            margin-bottom: 20px;
        }

        .navbar-brand img {
            height: 45px; /* Adjust logo size */
            margin-right: 15px;
        }

        .navbar-nav .nav-link {
            color: var(--dark-text);
            font-weight: 500;
            margin: 0 10px;
            transition: color 0.3s ease;
        }

        .navbar-nav .nav-link:hover {
            color: var(--primary-color);
        }

        /* --- Main Container & Headings --- */
        .container {
            padding-top: 2px;
        }

        h2, h3 {
            color: var(--primary-color);
            margin-bottom: 25px;
            text-align: center;
            font-weight: 600;
        }

        /* --- Rate Display --- */
        .rate-display {
            background-color: var(--warning-color);
            color: var(--dark-text);
            padding: 10px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            text-align: center;
            font-weight: bold;
            font-size: 1.1em;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        /* --- Seller Profile Card --- */
        .seller-profile-card {
            background-color: var(--card-bg);
            border-radius: 12px;
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.08);
            padding: 25px;
            margin-bottom: 30px;
            border: 1px solid var(--border-color);
        }

        .seller-profile-card p {
            margin-bottom: 8px;
            font-size: 1.05rem;
            color: #555;
        }

        .seller-profile-card p strong {
            color: var(--dark-text);
            margin-right: 5px;
        }

        /* --- Search Bar --- */
        .search-container {
            margin-bottom: 25px;
        }

        .search-input-group .form-control {
            border-radius: 8px 0 0 8px;
        }

        .search-input-group .btn {
            border-radius: 0 8px 8px 0;
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }

        .search-input-group .btn:hover {
            background-color: #0056b3;
            border-color: #0056b3;
        }

        /* --- Table Styling --- */
        .table-responsive {
            background-color: var(--card-bg);
            border-radius: 12px;
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.08);
            padding: 15px;
            overflow-x: auto; /* Ensure horizontal scrolling for small screens */
            border: 1px solid var(--border-color);
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 0; /* Remove default margin */
            min-width: 1100px; /* Adjust minimum width to accommodate all columns */
        }

        .table th,
        .table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle; /* Align content vertically in the middle */
        }

        .table thead th {
            background-color: var(--header-bg);
            color: var(--dark-text);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85em;
        }

        .table tbody tr:hover {
            background-color: var(--light-bg);
        }

        .table tbody tr:last-child td {
            border-bottom: none;
        }

        .monto {
            text-align: right;
            font-weight: 500;
        }

        /* Status Badges */
        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 5px;
            font-weight: bold;
            text-align: center;
            min-width: 80px; /* Ensure consistent width */
        }

        .status-badge.paid {
            background-color: #d4edda; /* Light green */
            color: #155724; /* Dark green */
        }

        .status-badge.unpaid {
            background-color: #f8d7da; /* Light red */
            color: #721c24; /* Dark red */
        }

        /* Action Buttons in table */
        .action-link {
            display: block; /* Make links block-level for spacing */
            padding: 8px 4px;
            margin-bottom: 5px; /* Space between links */
            border-radius: 5px;
            text-decoration: none;
            font-size: 0.7em;
            font-weight: 600;
            transition: background-color 0.3s ease, transform 0.2s ease;
            text-align: center;
        }

        .action-link:last-child {
            margin-bottom: 0;
        }

        .action-view {
            background-color: var(--info-color);
            color: white;
        }

        .action-view:hover {
            background-color: #138496;
            transform: translateY(-1px);
        }

        .action-pay-invoice {
            background-color: var(--primary-color);
            color: white;
        }

        .action-pay-invoice:hover {
            background-color: #0056b3;
            transform: translateY(-1px);
        }

        .action-pay-commission {
            background-color: var(--success-color);
            color: white;
        }

        .action-pay-commission:hover {
            background-color: #218838;
            transform: translateY(-1px);
        }

        .action-pay-commission-type {
            background-color: #6f42c1; /* Purple for different commission types */
            color: white;
        }

        .action-pay-commission-type:hover {
            background-color: #592e99;
            transform: translateY(-1px);
        }

        .action-pay-commission-bolivares {
            background-color: #fd7e14; /* Orange for Bolivares */
            color: white;
        }

        .action-pay-commission-bolivares:hover {
            background-color: #cb630e;
            transform: translateY(-1px);
        }
        
        .action-button-group {
            display: flex;
            flex-direction: column;
            gap: 5px; /* Space between action buttons */
        }

        /* Pagination */
        .pagination-container {
            text-align: center;
            margin-top: 25px;
        }

        .btn-page {
            display: inline-block;
            padding: 8px 15px;
            margin: 0 5px;
            border: 1px solid var(--primary-color);
            border-radius: 5px;
            background-color: white;
            color: var(--primary-color);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-page.current,
        .btn-page:hover {
            background-color: var(--primary-color);
            color: white;
        }

        /* Total Row at the bottom */
        .total-summary-row {
            background-color: #f0f0f0;
            font-weight: bold;
            border-top: 2px solid var(--border-color);
        }

        .total-summary-row td {
            font-size: 1.1em;
            color: var(--dark-text);
        }

        .total-summary-row .total-value {
            text-align: center;
            color: var(--success-color);
            font-size: 1.2em;
        }

        /* Responsive adjustments for tables */
        @media (max-width: 1400px) {
            .table {
                min-width: 1400px; /* Adjust min-width for slightly smaller screens */
            }
        }
        @media (max-width: 992px) {
            .table {
                min-width: 800px; /* Further adjust for tablets */
            }
        }
        @media (max-width: 500px) {
            .table-responsive {
                padding: 10px;
            }
            .table {
                min-width: unset; /* Remove min-width to allow full collapse */
                border: 1px solid var(--border-color); /* Add border to table itself */
                border-radius: 8px;
            }

            .table thead {
                display: none; /* Hide headers on small screens */
            }

            .table, .table tbody, .table tr, .table td {
                display: block; /* Make table elements stack */
                width: 100%;
            }

            .table tr {
                margin-bottom: 15px;
                border: 1px solid var(--border-color);
                border-radius: 8px;
                box-shadow: 0 2px 5px rgba(0,0,0,0.05);
                padding: 10px;
                background-color: var(--card-bg);
            }

            .table td {
                text-align: right;
                padding-left: 10%; /* Space for the data-label */
                position: relative;
                border: none; /* Remove individual cell borders */
                font-size: 0.9em;
            }

            .table td::before {
                content: attr(data-label); /* Use data-label for pseudo-element */
                position: absolute;
                left: 15px;
                width: calc(5% - 3px);
                text-align: left;
                font-weight: 300;
                color: var(--primary-color);
            }
            .monto {
                text-align: right;
            }
            .action-link {
                margin-top: 10px; /* Add space between links on mobile */
            }
            .total-summary-row {
                display: flex; /* Use flexbox for total row on mobile */
                flex-direction: column;
                align-items: flex-end;
                padding: 15px;
                border-radius: 8px;
                background-color: var(--card-bg);
                box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            }
            .total-summary-row td {
                width: 100%;
                text-align: right;
                padding: 5px 0;
                border-bottom: none;
            }
        }
    </style>
    <style type="text/css">
        /* ===== Presentación profesional y compacta ===== */
        :root {
            --primary-color: #0f3f78;
            --secondary-color: #64748b;
            --success-color: #16a34a;
            --danger-color: #dc2626;
            --info-color: #1d4ed8;
            --warning-color: #d97706;
            --light-bg: #eef2f7;
            --dark-text: #0f172a;
            --border-color: #e2e8f0;
            --card-bg: #ffffff;
            --header-bg: #f8fafc;
        }
        body {
            font-family: Inter, 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #eef2f7;
            color: #0f172a;
            font-size: 13px;
            padding-bottom: 16px;
        }
        .navbar {
            position: sticky;
            top: 0;
            z-index: 30;
            background: #fff;
            border-bottom: 1px solid #e2e8f0;
            box-shadow: 0 1px 2px rgba(15,23,42,.05);
            padding: 7px 0;
            margin-bottom: 12px;
        }
        .navbar-brand img { height: 34px; width: auto; margin-right: 10px; }
        .navbar-nav .nav-link {
            color: #334155;
            font-weight: 600;
            font-size: 12.5px;
            border-radius: 8px;
            padding: 7px 10px !important;
            margin: 0 1px;
            transition: background-color .15s ease, color .15s ease;
        }
        .navbar-nav .nav-link:hover { background: #eff6ff; color: #0f3f78; }
        .container { max-width: 1600px; padding: 0 16px 16px; }
        h2, h3 {
            color: #0f172a;
            text-align: left;
            font-weight: 800;
            letter-spacing: -.3px;
            margin-bottom: 10px;
        }
        h2.mb-4 { font-size: 18px; margin-bottom: 10px !important; }
        .rate-display {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            background: transparent;
            border: none;
            box-shadow: none;
            padding: 0;
            margin: 0 0 10px;
            color: #475569;
            font-size: 11.5px;
            font-weight: 600;
            text-align: left;
        }
        .rate-display span {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 999px;
            padding: 4px 11px;
        }
        .rate-display strong { color: #0f3f78; font-weight: 800; }
        .seller-profile-card {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 6px 18px;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 1px 2px rgba(15,23,42,.05);
            padding: 11px 16px;
            margin-bottom: 12px;
        }
        .seller-profile-card h3 { display: none; }
        .seller-profile-card p {
            margin: 0;
            font-size: 12px;
            color: #0f172a;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .seller-profile-card p strong {
            display: block;
            margin: 0 0 1px;
            color: #64748b;
            font-size: 9.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .4px;
        }
        .search-input-group .form-control {
            border-radius: 9px 0 0 9px;
            border: 1px solid #d7dfea;
            padding: 7px 11px;
            font-size: 12.5px;
        }
        .search-input-group .btn {
            border-radius: 0 9px 9px 0;
            background: #0f3f78;
            border-color: #0f3f78;
            color: #fff;
            padding: 0 14px;
        }
        .search-input-group .btn:hover { background: #0d3564; border-color: #0d3564; }
        .table-responsive {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 1px 2px rgba(15,23,42,.05);
            padding: 0;
            overflow-x: auto;
        }
        .table {
            width: 100%;
            min-width: 0;
            table-layout: fixed;
            margin-bottom: 0;
            font-size: 11.5px;
            border-collapse: separate;
            border-spacing: 0;
        }
        .table th, .table td {
            padding: 6px 8px;
            border-bottom: 1px solid #eef2f7;
            vertical-align: middle;
        }
        .table thead th {
            position: sticky;
            top: 0;
            z-index: 2;
            background: #f8fafc;
            color: #64748b;
            font-size: 9.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .35px;
            border-bottom: 1px solid #e2e8f0;
            white-space: normal;
            overflow-wrap: anywhere;
            padding: 8px;
        }
        .table tbody tr:hover { background: #fafbfd; }
        .table tbody tr:last-child td { border-bottom: 1px solid #eef2f7; }
        .table td[data-label="Total"],
        .table td[data-label="Pagada"],
        .table td[data-label="Comisión Pagada"],
        .table td[data-label="Pagada en BS"],
        .table td[data-label="Comisión 10%"],
        .table td[data-label="Comisión 2%"],
        .table td[data-label="Comisión 8%"] { white-space: nowrap; }
        .table td[data-label="Nota"] { min-width: 150px; width: 18%; }
        .nota-num { font-weight: 800; color: #0f3f78; font-size: 12px; line-height: 1.25; }
        .nota-cli {
            font-size: 11px;
            font-weight: 600;
            color: #0f172a;
            line-height: 1.25;
            white-space: normal;
            overflow-wrap: anywhere;
        }
        .nota-meta {
            font-size: 10px;
            color: #64748b;
            line-height: 1.3;
            white-space: normal;
            overflow-wrap: anywhere;
        }
        .monto { text-align: right; font-weight: 700; white-space: nowrap; }
        .table th:nth-child(1), .table td:nth-child(1) { width: 16%; }
        .table th:nth-child(2), .table td:nth-child(2) { width: 8%; }
        .table th:nth-child(3), .table td:nth-child(3) { width: 7%; }
        .table th:nth-child(4), .table td:nth-child(4) { width: 8%; }
        .table th:nth-child(5), .table td:nth-child(5) { width: 7%; }
        .table th:nth-child(6), .table td:nth-child(6) { width: 8%; }
        .table th:nth-child(7), .table td:nth-child(7) { width: 7%; }
        .table th:nth-child(8), .table td:nth-child(8) { width: 7%; }
        .table th:nth-child(9), .table td:nth-child(9) { width: 9%; }
        .table th:nth-child(10), .table td:nth-child(10) { width: 21%; }
        .status-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 700;
            min-width: 0;
            text-align: center;
        }
        .status-badge.paid { background: #ecfdf3; color: #15803d; border: 1px solid #bbf7d0; }
        .status-badge.unpaid { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
        .acciones-cell { width: auto; min-width: 0; }
        .acciones-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 4px;
        }
        .action-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            margin: 0;
            padding: 4px 5px;
            border-radius: 6px;
            border: 1px solid transparent;
            font-size: 9.5px;
            font-weight: 700;
            line-height: 1.15;
            text-align: center;
            text-decoration: none;
            white-space: normal;
            overflow: visible;
            text-overflow: clip;
            transition: filter .15s ease;
        }
        .action-link i { font-size: 9px; }
        .action-link:hover { filter: brightness(.93); transform: none; }
        .action-view { background: #eff6ff; color: #1d4ed8; border-color: #dbeafe; }
        .action-pay-invoice { background: #0f3f78; color: #fff; }
        .action-pay-commission { background: #16a34a; color: #fff; }
        .action-pay-commission-type { background: #7c3aed; color: #fff; }
        .action-pay-commission-bolivares { background: #ea580c; color: #fff; }
        .btn-danger { background: #dc2626; border-color: #dc2626; color: #fff; }
        .pagination-container { padding: 10px 12px; margin-top: 0; text-align: center; }
        .btn-page {
            padding: 5px 10px;
            margin: 0 2px;
            border: 1px solid #e2e8f0;
            border-radius: 7px;
            background: #fff;
            color: #334155;
            font-weight: 700;
            font-size: 11.5px;
        }
        .btn-page.current, .btn-page:hover { background: #0f3f78; border-color: #0f3f78; color: #fff; }
        .total-summary-row { background: #f8fafc; }
        .total-summary-row td { font-size: 11.5px; color: #0f172a; border-top: 2px solid #e2e8f0; padding: 8px; }
        .total-summary-row .total-value { color: #15803d; font-size: 12.5px; }
        @media (max-width: 1200px) {
            .seller-profile-card { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        @media (max-width: 992px) {
            .seller-profile-card { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .action-link { font-size: 9px; padding: 4px; }
            .action-link i { display: none; }
        }
        @media (max-width: 576px) {
            .table { table-layout: auto; }
            .seller-profile-card { grid-template-columns: 1fr; }
            .acciones-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .table { min-width: 0; }
        }
        @media print {
            .navbar, .search-input-group, .pagination-container, .acciones-cell { display: none !important; }
            body { background: #fff; }
            .table-responsive { border: none; box-shadow: none; }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg">
        <div class="container-fluid">
            <a class="navbar-brand" href="../panimport/comision_facturas_vendedores.php">
                <img src='../sevencorp/imagen/imgSevenCorp1.png' alt="SevenCorp Logo" width="150" height="auto">
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                    aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="panel.php"><i class="fas fa-home me-1"></i> Menú Principal</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="buscar_vendedores.php"><i class="fas fa-arrow-alt-circle-left me-1"></i> Volver</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" onclick="printe()"><i class="fas fa-print me-1"></i> Imprimir</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="rate-display">
            <span>Dólar Oficial: <strong>$ <?php echo htmlspecialchars($dolarOficial); ?></strong></span> |
            <span>Dólar Paralelo: <strong>$ <?php echo htmlspecialchars($dolarParalelo); ?></strong></span>
        </div>

        <div class="seller-profile-card">
            <h3 class="text-center mb-3">Información del Vendedor</h3>
            <p><strong>Vendedor:</strong> <?php echo htmlspecialchars($nombre_vendedor); ?></p>
            <p><strong>Cédula o Rif:</strong> <?php echo htmlspecialchars($cedula_vendedor); ?></p>
            <p><strong>Dirección:</strong> <?php echo htmlspecialchars($direccion_vendedor); ?></p>
            <p><strong>Teléfono:</strong> <?php echo htmlspecialchars($telefono_vendedor); ?></p>
            <p><strong>Celular:</strong> <?php echo htmlspecialchars($celular_vendedor); ?></p>
        </div>

        <h2 class="mb-4">Facturas Pendientes por Cobrar - Lista</h2>

        <form name='frmSearch' action='' method='post'>
            <div class="row mb-4 justify-content-end">
                <div class="col-md-6 col-lg-4">
                    <div class="input-group search-input-group">
                        <input type="text" class="form-control" placeholder="Buscar..." name='search[keyword]' value="<?php echo htmlspecialchars($search_keyword); ?>" maxlength='50'>
                        <button class="btn" type="submit"><span class="fas fa-search"></span></button>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Nota</th>

                            <th>Total</th>
                            <th>Pagada</th>
                            <th>Comisión Pagada</th>
                            <th>Pagada en BS</th>                            
                            <th>Comisión 10%</th>
                            <th>Comisión 2%</th>
                            <th>Comisión 8%</th>
                            <th>Total Comisión</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        function verfecha($vfecha) {
                            $fch = explode("-", $vfecha);
                            return $fch[2] . "-" . $fch[1] . "-" . $fch[0];
                        }

                        $search_keyword = $_POST['search']['keyword'] ?? '';

                        // Update commission calculations (these queries seem to run globally, not per invoice)
                        // It's unusual to run UPDATE queries inside a display loop. Consider moving these to a separate script or cron job.
                        $sql3 = 'UPDATE tab_facturas a SET a.comision_cliente_nuevo = a.total_desc * 0.02 WHERE fecha_reg = (SELECT MIN(fecha_reg) FROM tab_facturas b WHERE a.id_cliente = b.id_cliente)';
                        $query3_update = $pdo_conn->prepare($sql3);
                        $query3_update->execute();

                        $sql4 = 'UPDATE tab_facturas a SET a.comision_por_despacho = ROUND(a.total_desc*0.02, 2) WHERE zona = "LA GUAIRA" OR ZONA="HIGUEROTE"';
                        $query4_update = $pdo_conn->prepare($sql4);
                        $query4_update->execute();

                        // SQL for main query (pagination)
                        // Added 'nombres' and 'vendedor' to search for better user experience
                        $sql = 'SELECT * FROM tab_facturas WHERE (nro_factura LIKE :keyword OR fecha_reg LIKE :keyword OR total LIKE :keyword OR descuento LIKE :keyword OR total_desc LIKE :keyword OR nombres LIKE :keyword OR vendedor LIKE :keyword) AND (id_vendedor = :id_vendedor_param AND pagada="SI" AND comision_pagada = "NO" AND id_vendedor <> 10) and anulado <> "si" ORDER BY fecha_reg DESC, id_factura ASC';

                        $page = 1;
                        $start = 0;
                        if (!empty($_POST["page"])) {
                            $page = $_POST["page"];
                            $start = ($page - 1) * NRO_REGISTROS;
                        }
                        $limit = " LIMIT " . $start . "," . NRO_REGISTROS;

                        $pagination_statement = $pdo_conn->prepare($sql);
                        $pagination_statement->bindValue(':keyword', '%' . $search_keyword . '%', PDO::PARAM_STR);
                        $pagination_statement->bindParam(':id_vendedor_param', $_SESSION['id_vendedor'], PDO::PARAM_INT);
                        $pagination_statement->execute();

                        $row_count = $pagination_statement->rowCount();
                        $per_page_html = '';
                        if (!empty($row_count)) {
                            $per_page_html .= "<div class='pagination-container'>";
                            $page_count = ceil($row_count / NRO_REGISTROS);
                            if ($page_count > 1) {
                                for ($i = 1; $i <= $page_count; $i++) {
                                    $current_class = ($i == $page) ? ' current' : '';
                                    $per_page_html .= '<button type="submit" name="page" value="' . $i . '" class="btn-page' . $current_class . '">' . $i . '</button>';
                                }
                            }
                            $per_page_html .= "</div>";
                        }

                        $query = $sql . $limit;
                        $pdo_statement = $pdo_conn->prepare($query);
                        $pdo_statement->bindValue(':keyword', '%' . $search_keyword . '%', PDO::PARAM_STR);
                        $pdo_statement->bindParam(':id_vendedor_param', $_SESSION['id_vendedor'], PDO::PARAM_INT);
                        $pdo_statement->execute();
                        $resultados = $pdo_statement->fetchAll(PDO::FETCH_ASSOC);

                        $total_comision_general = 0;
                        $total_por_cobrar_general = 0;

                        if (!empty($resultados)) {
                            foreach ($resultados as $row) {
                                $fecha_reg_formatted = verfecha($row['fecha_reg']);

                                // Calculate total commission for the line based on original logic
                                // Note: The original code for $total_comision_linea was simply $row['comision']
                                // I'm calculating it based on the individual commission columns if they're meant to sum up.
                                // If 'comision' already includes all, then simplify this.
                                $current_comision_linea = floatval($row['comision'] ?? 0);
                                if ($row['vendedor'] !== "MARTIN RAMIREZ" && $row['vendedor'] !== "JESUS ALFREDO LADERA MORENO" && $row['vendedor'] !== "WILLIAM ANDRES RODRIGUEZ MONASTERIOS") {
                                    $current_comision_linea += floatval($row['comision_cliente_nuevo'] ?? 0);
                                    $current_comision_linea += floatval($row['comision_por_despacho'] ?? 0);
                                } else {
                                    $current_comision_linea += floatval($row['comision_2'] ?? 0);
                                    $current_comision_linea += floatval($row['comision_8'] ?? 0);
                                }

                                ?>
                                <tr class='table-row'>
                                    <td data-label="Nota">
                                        <div class="nota-num" title="Nota #<?php echo htmlspecialchars($row['nro_factura']); ?>">#<?php echo htmlspecialchars($row['nro_factura']); ?></div>
                                        <div class="nota-cli" title="<?php echo htmlspecialchars($row['nombres']); ?>"><?php echo htmlspecialchars($row['nombres']); ?></div>
                                        <?php
                                            $cl_cedula = trim((string)($row['cedula'] ?? ''));
                                            $cl_tel    = trim((string)($row['celular'] ?? ''));
                                            if ($cl_tel === '') $cl_tel = trim((string)($row['telefono'] ?? ''));
                                        ?>
                                        <?php if ($cl_cedula !== '' || $cl_tel !== ''): ?>
                                            <div class="nota-meta">
                                                <?php echo $cl_cedula !== '' ? 'C.I. ' . htmlspecialchars($cl_cedula) : ''; ?>
                                                <?php echo ($cl_cedula !== '' && $cl_tel !== '') ? ' · ' : ''; ?>
                                                <?php echo $cl_tel !== '' ? 'Tel. ' . htmlspecialchars($cl_tel) : ''; ?>
                                            </div>
                                        <?php endif; ?>
                                        <div class="nota-meta"><?php echo htmlspecialchars($fecha_reg_formatted); ?> · <?php echo htmlspecialchars($row['vendedor']); ?></div>
                                    </td>
                
                                    <td data-label="Total" class="monto"><?php echo number_format($row['total'], 2, ',', '.'); ?></td>
                                    <td data-label="Pagada">
                                        <span class="status-badge <?php echo ($row['pagada'] == 'SI' ? 'paid' : 'unpaid'); ?>">
                                            <?php echo htmlspecialchars($row['pagada']); ?>
                                        </span>
                                    </td>
                               






                              
                                    <td data-label="Comisión Pagada">
                                        <span class="status-badge <?php echo ($row['comision_pagada'] == 'SI' ? 'paid' : 'unpaid'); ?>">
                                            <?php echo htmlspecialchars($row['comision_pagada']); ?>
                                        </span>
                                    </td>
                                      <td data-label="Total" class="monto"><?php echo $row['abono_bolivares']; ?></td>

                                    <td data-label="Comisión 10%"><?php echo number_format($row['comision'] ?? 0, 2, ',', '.'); ?></td>
                                    <td data-label="Comisión 2%"><?php echo number_format($row['comision_2'] ?? 0, 2, ',', '.'); ?></td>
                                    <td data-label="Comisión 8%"><?php echo number_format($row['comision_8'] ?? 0, 2, ',', '.'); ?></td>
                                    <td data-label="Total Comisión">

                                    <?php if ($row['abono_bolivares']=="SI") {  ?>
                                        <strong class="text-success"><?php echo number_format($row['comision'], 2, ',', '.'); ?> $</strong><br>
                                        <strong class="text-success"><?php echo number_format($row['comision']*$dolarOficial, 2, ',', '.'); ?> Bs.</strong>

                                 <?php    } else { ?>
                                        <strong class="text-success"><?php echo number_format($row['comision'], 2, ',', '.'); ?></strong>
                                <?php     }
                                     ?>





                                    </td>
                                    <td data-label="Acciones" class="acciones-cell">
                                        <div class="acciones-grid">
                                        <a href="factura_reporte_vendedores_comisiones.php?
                                            id_factura=<?php echo htmlspecialchars($row['id_factura']); ?>&
                                            id_cliente=<?php echo htmlspecialchars($row['id_cliente']); ?>&
                                            nombres=<?php echo htmlspecialchars($row['nombres']); ?>&
                                            volumen=<?php echo htmlspecialchars($row['volumen']); ?>&
                                            cedula=<?php echo htmlspecialchars($row['cedula']); ?>&
                                            direccion=<?php echo htmlspecialchars($row['direccion']); ?>&
                                            nro_factura=<?php echo htmlspecialchars($row['nro_factura']); ?>&
                                            vendedor=<?php echo htmlspecialchars($row['vendedor']); ?>&
                                            id_vendedor=<?php echo htmlspecialchars($row['id_vendedor']); ?>&
                                            fecha_reg=<?php echo htmlspecialchars($fecha_reg_formatted); ?>&
                                            total=<?php echo htmlspecialchars($row['total']); ?>&
                                            descuento=<?php echo htmlspecialchars($row['descuento']); ?>&
                                            total_desc=<?php echo htmlspecialchars($row['total_desc']); ?>"
                                            class="action-link action-view">
                                            <i class="fas fa-eye me-1"></i> Ver
                                        </a>
                                        <?php if ($row['pagada'] == 'NO') { ?>
                                            <a href="pagar_facturas_vendedores.php?
                                                id_factura=<?php echo htmlspecialchars($row['id_factura']); ?>&
                                                nro_factura=<?php echo htmlspecialchars($row['nro_factura']); ?>&
                                                vendedor=<?php echo htmlspecialchars($row['vendedor']); ?>&
                                                id_vendedor=<?php echo htmlspecialchars($row['id_vendedor']); ?>&
                                                fecha_reg=<?php echo htmlspecialchars($fecha_reg_formatted); ?>&
                                                total=<?php echo htmlspecialchars($row['total']); ?>&
                                                descuento=<?php echo htmlspecialchars($row['descuento']); ?>&
                                                total_desc=<?php echo htmlspecialchars($row['total_desc']); ?>"
                                                class="action-link action-pay-invoice">
                                                <i class="fas fa-dollar-sign me-1"></i> Factura
                                            </a>
                                        <?php } ?>
                                        <button type="button" class="action-link btn btn-danger" onclick="Validar4(<?php echo htmlspecialchars($row['id_factura']); ?>, '<?php echo htmlspecialchars($row['nro_factura']); ?>', <?php echo htmlspecialchars($row['id_vendedor']); ?>)">
                                            <i class="fas fa-ban me-1"></i> Anular
                                        </button>
                                        <?php if ($row['pagada'] == 'SI' && $row['comision_pagada'] == 'NO' && $row['vendedor'] != 'OFICINA') { ?>
                                            <a href="pagar_comision.php?
                                                id_factura=<?php echo htmlspecialchars($row['id_factura']); ?>&
                                                nro_factura=<?php echo htmlspecialchars($row['nro_factura']); ?>&
                                                vendedor=<?php echo htmlspecialchars($row['vendedor']); ?>&
                                                pagada=<?php echo htmlspecialchars($row['pagada']); ?>&
                                                comision_pagada=<?php echo htmlspecialchars($row['comision_pagada']); ?>&
                                                celular_vendedor=<?php echo htmlspecialchars($row['celular_vendedor']); ?>&
                                                nombres=<?php echo htmlspecialchars($row['nombres']); ?>&
                                                cedula_vendedor=<?php echo htmlspecialchars($row['cedula_vendedor']); ?>&
                                                id_vendedor=<?php echo htmlspecialchars($row['id_vendedor']); ?>&
                                                fecha_reg=<?php echo htmlspecialchars($fecha_reg_formatted); ?>&
                                                total=<?php echo htmlspecialchars($row['total']); ?>&
                                                descuento=<?php echo htmlspecialchars($row['descuento']); ?>&
                                                total_desc=<?php echo htmlspecialchars($row['total_desc']); ?>"
                                                class="action-link action-pay-commission">
                                                <i class="fas fa-money-bill-wave me-1"></i> Comisión $
                                            </a>
                                            <a href="pagar_comision_cliente_nuevo.php?
                                                id_factura=<?php echo htmlspecialchars($row['id_factura']); ?>&
                                                nro_factura=<?php echo htmlspecialchars($row['nro_factura']); ?>&
                                                vendedor=<?php echo htmlspecialchars($row['vendedor']); ?>&
                                                pagada=<?php echo htmlspecialchars($row['pagada']); ?>&
                                                comision_pagada=<?php echo htmlspecialchars($row['comision_pagada']); ?>&
                                                celular_vendedor=<?php echo htmlspecialchars($row['celular_vendedor']); ?>&
                                                nombres=<?php echo htmlspecialchars($row['nombres']); ?>&
                                                cedula_vendedor=<?php echo htmlspecialchars($row['cedula_vendedor']); ?>&
                                                id_vendedor=<?php echo htmlspecialchars($row['id_vendedor']); ?>&
                                                fecha_reg=<?php echo htmlspecialchars($fecha_reg_formatted); ?>&
                                                total=<?php echo htmlspecialchars($row['total']); ?>&
                                                descuento=<?php echo htmlspecialchars($row['descuento']); ?>&
                                                total_desc=<?php echo htmlspecialchars($row['total_desc']); ?>"
                                                class="action-link action-pay-commission-type">
                                                <i class="fas fa-users me-1"></i> Nuevo
                                            </a>
                                            <a href="pagar_comision_2.php?
                                                id_factura=<?php echo htmlspecialchars($row['id_factura']); ?>&
                                                nro_factura=<?php echo htmlspecialchars($row['nro_factura']); ?>&
                                                vendedor=<?php echo htmlspecialchars($row['vendedor']); ?>&
                                                pagada=<?php echo htmlspecialchars($row['pagada']); ?>&
                                                comision_pagada=<?php echo htmlspecialchars($row['comision_pagada']); ?>&
                                                celular_vendedor=<?php echo htmlspecialchars($row['celular_vendedor']); ?>&
                                                nombres=<?php echo htmlspecialchars($row['nombres']); ?>&
                                                cedula_vendedor=<?php echo htmlspecialchars($row['cedula_vendedor']); ?>&
                                                id_vendedor=<?php echo htmlspecialchars($row['id_vendedor']); ?>&
                                                fecha_reg=<?php echo htmlspecialchars($fecha_reg_formatted); ?>&
                                                total=<?php echo htmlspecialchars($row['total']); ?>&
                                                descuento=<?php echo htmlspecialchars($row['descuento']); ?>&
                                                total_desc=<?php echo htmlspecialchars($row['total_desc']); ?>"
                                                class="action-link action-pay-commission-type">
                                                <i class="fas fa-percent me-1"></i> 2%
                                            </a>
                                            <a href="pagar_comision_8.php?
                                                id_factura=<?php echo htmlspecialchars($row['id_factura']); ?>&
                                                nro_factura=<?php echo htmlspecialchars($row['nro_factura']); ?>&
                                                vendedor=<?php echo htmlspecialchars($row['vendedor']); ?>&
                                                pagada=<?php echo htmlspecialchars($row['pagada']); ?>&
                                                comision_pagada=<?php echo htmlspecialchars($row['comision_pagada']); ?>&
                                                celular_vendedor=<?php echo htmlspecialchars($row['celular_vendedor']); ?>&
                                                nombres=<?php echo htmlspecialchars($row['nombres']); ?>&
                                                cedula_vendedor=<?php echo htmlspecialchars($row['cedula_vendedor']); ?>&
                                                id_vendedor=<?php echo htmlspecialchars($row['id_vendedor']); ?>&
                                                fecha_reg=<?php echo htmlspecialchars($fecha_reg_formatted); ?>&
                                                total=<?php echo htmlspecialchars($row['total']); ?>&
                                                descuento=<?php echo htmlspecialchars($row['descuento']); ?>&
                                                total_desc=<?php echo htmlspecialchars($row['total_desc']); ?>"
                                                class="action-link action-pay-commission-type">
                                                <i class="fas fa-percent me-1"></i> 8%
                                            </a>
                                            <a href="pagar_comision_zelle.php?
                                                id_factura=<?php echo htmlspecialchars($row['id_factura']); ?>&
                                                nro_factura=<?php echo htmlspecialchars($row['nro_factura']); ?>&
                                                vendedor=<?php echo htmlspecialchars($row['vendedor']); ?>&
                                                pagada=<?php echo htmlspecialchars($row['pagada']); ?>&
                                                comision_pagada=<?php echo htmlspecialchars($row['comision_pagada']); ?>&
                                                celular_vendedor=<?php echo htmlspecialchars($row['celular_vendedor']); ?>&
                                                nombres=<?php echo htmlspecialchars($row['nombres']); ?>&
                                                cedula_vendedor=<?php echo htmlspecialchars($row['cedula_vendedor']); ?>&
                                                id_vendedor=<?php echo htmlspecialchars($row['id_vendedor']); ?>&
                                                fecha_reg=<?php echo htmlspecialchars($fecha_reg_formatted); ?>&
                                                total=<?php echo htmlspecialchars($row['total']); ?>&
                                                descuento=<?php echo htmlspecialchars($row['descuento']); ?>&
                                                total_desc=<?php echo htmlspecialchars($row['total_desc']); ?>"
                                                class="action-link action-pay-commission">
                                                <i class="fas fa-money-check-dollar me-1"></i> Zelle
                                            </a>
                                        <?php } ?>
                                        <?php if ($row['pagada'] == 'SI' && $row['comision_pagada'] == 'NO' && $row['vendedor'] != 'OFICINA') { ?>
                                            <a href="pagar_comision_bolivares.php?
                                                id_factura=<?php echo htmlspecialchars($row['id_factura']); ?>&
                                                dolaroficial=<?php echo htmlspecialchars($dolarOficial); ?>&
                                                nro_factura=<?php echo htmlspecialchars($row['nro_factura']); ?>&
                                                vendedor=<?php echo htmlspecialchars($row['vendedor']); ?>&
                                                id_cliente=<?php echo htmlspecialchars($row['id_cliente']); ?>&
                                                pagada=<?php echo htmlspecialchars($row['pagada']); ?>&
                                                comision_pagada=<?php echo htmlspecialchars($row['comision_pagada']); ?>&
                                                celular_vendedor=<?php echo htmlspecialchars($row['celular_vendedor']); ?>&
                                                nombres=<?php echo htmlspecialchars($row['nombres']); ?>&
                                                cedula_vendedor=<?php echo htmlspecialchars($row['cedula_vendedor']); ?>&
                                                id_vendedor=<?php echo htmlspecialchars($row['id_vendedor']); ?>&
                                                fecha_reg=<?php echo htmlspecialchars($fecha_reg_formatted); ?>&
                                                total=<?php echo htmlspecialchars($row['total']); ?>&
                                                descuento=<?php echo htmlspecialchars($row['descuento']); ?>&
                                                total_desc=<?php echo htmlspecialchars($row['total_desc']); ?>"
                                                class="action-link action-pay-commission-bolivares">
                                                <i class="fas fa-sack-dollar me-1"></i> Comisión Bs
                                            </a>
                                        <?php } ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php
                                $total_comision_general += $row['comision'];
                                $total_por_cobrar_general += floatval($row['total_desc']);
                            }
                        } else {
                            echo "<tr><td colspan='15' class='text-center py-4'>No se encontraron facturas pendientes.</td></tr>";
                        }
                        ?>
                    </tbody>
                    <tfoot>
                        <tr class="total-summary-row">
                            <td class="text-end"><strong>Total Facturado Pendiente:</strong></td>
                            <td class="monto"><strong><?php echo number_format($total_por_cobrar_general, 2, ',', '.'); ?></strong></td>
                            <td colspan="6" class="text-end"><strong>Total Comisión Pendiente:</strong></td>
                            <td class="monto"><strong><?php echo number_format($total_comision_general, 2, ',', '.'); ?></strong></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <?php echo $per_page_html; ?>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function printe() {
            window.print();
        }

        // Anular factura
        function Validar4(id_factura, nro_factura, id_vendedor) {
            $.confirm({
                title: 'Confirmación',
                content: '¿Confirma en anular la factura nro. <b>' + nro_factura + '</b>?',
                type: 'red',
                animation: 'scale',
                closeAnimation: 'zoom',
                buttons: {
                    confirm: {
                        text: 'Sí, Anular',
                        btnClass: 'btn-danger',
                        action: function () {
                            window.location.href = "anular_factura_validar.php?id_factura=" + id_factura + "&id_vendedor=" + id_vendedor;
                        }
                    },
                    cancelar: {
                        text: 'Cancelar',
                        btnClass: 'btn-secondary',
                        action: function () {
                            // Do nothing, just close the dialog
                        }
                    }
                }
            });
        }

        <?php
        // Display success/error messages using jQuery Confirm
        if (isset($_SESSION['factura_guardada']) && $_SESSION['factura_guardada'] == "si") {
            unset($_SESSION['factura_guardada']);
            unset($_SESSION['descuento']);
            echo "
            $(document).ready(function() {
                $.confirm({
                    title: 'Éxito',
                    content: '<span class=\"text-success\"><i class=\"fas fa-check-circle me-2\"></i>Datos guardados con éxito.</span>',
                    type: 'green',
                    autoClose: 'Cerrar|3000',
                    buttons: {
                        Cerrar: function () {}
                    }
                });
            });";
        }

        if (isset($_SESSION['factura_anulada']) && $_SESSION['factura_anulada'] == "si") {
            unset($_SESSION['factura_anulada']);
            echo "
            $(document).ready(function() {
                $.confirm({
                    title: 'Anulada',
                    content: '<span class=\"text-success\"><i class=\"fas fa-check-circle me-2\"></i>Factura anulada con éxito.</span>',
                    type: 'green',
                    autoClose: 'Cerrar|3000',
                    buttons: {
                        Cerrar: function () {}
                    }
                });
            });";
        }
        ?>
    </script>
</body>
</html>