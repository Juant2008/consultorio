<?php 
session_start();
define("NRO_REGISTROS", 1000);
require_once('coneccion/conexion.php');

// 1. OBTENER TASAS DINÁMICAS (OFICIAL Y PARALELO) CON FALLBACK
function obtener_dolar_maestro($type) {
    $cache_key = 'dolar_' . $type;
    $cache_time_key = 'dolar_' . $type . '_time';
    $cache_duration = 900; 

    if (isset($_SESSION[$cache_key], $_SESSION[$cache_time_key]) && (time() - $_SESSION[$cache_time_key] < $cache_duration)) {
        return (float) $_SESSION[$cache_key];
    }

    $context = stream_context_create(['http' => ['timeout' => 5]]);
    $valor = 0.0;

    $url1 = ($type === 'oficial') ? "https://ve.dolarapi.com/v1/dolares/oficial" : "https://ve.dolarapi.com/v1/dolares/paralelo";
    $resp1 = @file_get_contents($url1, false, $context);
    
    if ($resp1 !== false) {
        $data1 = json_decode($resp1, true);
        $valor = (float) ($data1['promedio'] ?? 0.0);
    }

    if ($valor <= 0) {
        $url2 = ($type === 'oficial') ? "https://api.dolarvzla.com/public/exchange-rate" : "https://ve.dolarapi.com/v1/dolares/paralelo";
        $resp2 = @file_get_contents($url2, false, $context);
        if ($resp2 !== false) {
            $data2 = json_decode($resp2, true);
            $valor = ($type === 'oficial') ? (float)($data2['current']['usd'] ?? 0.0) : (float)($data2['promedio'] ?? 0.0);
        }
    }

    if ($valor <= 0 && isset($_SESSION[$cache_key])) return (float)$_SESSION[$cache_key];
    $_SESSION[$cache_key] = $valor;
    $_SESSION[$cache_time_key] = time();
    return $valor;
}

$tasa_bcv_api = obtener_dolar_maestro('oficial');
$tasa_paralelo = obtener_dolar_maestro('paralelo');
$tasa = $tasa_bcv_api; 

// 2. PROCESOS DE SESIÓN Y FILTRADO DE CLIENTE
$definido = isset($_SESSION['usuario']);
if ($definido == false) {
    header("Location:error1.php");
    exit();
}

if(isset($_GET['id_cliente'])){
    $id_cliente = $_GET['id_cliente'];
    $nombres = $_GET['nombres'];
    $sql2 = 'SELECT * FROM tab_clientes WHERE (nombres = "'.$nombres.'")';
    $query2 = $pdo_conn->prepare($sql2); 
    $query2->execute(); 
    $results = $query2->fetchAll(PDO::FETCH_OBJ); 

    if($query2->rowCount() > 0) { 
        foreach($results as $result) { 
            $_SESSION['nombres']    = $result->nombres;
            $_SESSION['direccion']  = $result->direccion;     
            $_SESSION['cedula']     = $result->cedula;
            $_SESSION['id_cliente'] = $result->id_cliente;
            $_SESSION['telefono']   = $result->telefono;
            $_SESSION['celular']    = $result->celular; 
            $_SESSION['vendedor']   = $result->vendedor; 
        }
    }
}

// 3. RESTRICCIÓN DE MONEDA (Personalización 2026)
$mostrar_bolivares = true;
$usuarios_restringidos = [101, 205, 310]; 
if (isset($_SESSION['id_cliente']) && in_array($_SESSION['id_cliente'], $usuarios_restringidos)) {
    $mostrar_bolivares = false;
}

$moneda_view = ($mostrar_bolivares && isset($_GET['ver_en']) && $_GET['ver_en'] == 'VES') ? 'VES' : 'USD';
$simbolo = ($moneda_view == 'VES') ? "Bs." : "$";

// 4. ACTUALIZACIÓN DE COMISIONES (LÍNEAS ORIGINALES)
$sql3 = 'UPDATE tab_facturas a SET a.comision_cliente_nuevo = a.comision*0.02 WHERE fecha_reg = (SELECT min(fecha_reg) FROM (SELECT * FROM tab_facturas) b WHERE a.id_cliente = b.id_cliente)';
$pdo_conn->prepare($sql3)->execute();

$sql4 = 'UPDATE tab_facturas a SET a.comision_por_despacho = ROUND(a.total_desc*0.02, 2) WHERE zona = "LA GUAIRA" OR ZONA="HIGUEROTE"';
$pdo_conn->prepare($sql4)->execute();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>SevenCorp | Historial <?php echo $_SESSION['nombres']; ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { --bg: #0f172a; --surface: #1e293b; --accent: #38bdf8; --gold: #f59e0b; --white: #f8fafc; }
        body { background-color: var(--bg); color: var(--white); font-family: 'Inter', sans-serif; font-size: 13px; }
        .glass-panel { background: var(--surface); border-radius: 25px; padding: 30px; border: 1px solid rgba(255,255,255,0.05); }
        .cotizacion-panel { background: linear-gradient(90deg, rgba(56, 189, 248, 0.1) 0%, rgba(15, 23, 42, 0) 100%); border: 1px solid rgba(56, 189, 248, 0.2); border-radius: 15px; padding: 15px 25px; margin-bottom: 20px; }
        .badge-metodo { font-size: 0.7rem; padding: 4px 8px; border-radius: 5px; text-transform: uppercase; font-weight: bold; }
        .bg-ves { background-color: #f59e0b; color: #000; }
        .bg-usd { background-color: #22c55e; color: #fff; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body>

<div class="container py-4">
    <div class="row align-items-center mb-4 no-print">
        <div class="col-md-6"><img src='../sevencorp/imagen/imgSevenCorp1.png' width='220px'></div>
        <div class="col-md-6 text-md-end mt-3 mt-md-0">
            <a href="panel.php" class="btn btn-outline-light btn-sm">Menú</a>
            <a href="buscar_clientes.php" class="btn btn-outline-light btn-sm">Volver</a>
            <button onclick="window.print()" class="btn btn-primary btn-sm">Imprimir</button>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-4">
            <div class="cotizacion-panel">
                <small class="text-accent d-block fw-bold">BCV (OFICIAL)</small>
                <span class="h4 fw-bold"><?php echo number_format($tasa_bcv_api, 2, ',', '.'); ?> Bs.</span>
            </div>
        </div>
        <div class="col-md-4">
            <div class="cotizacion-panel" style="border-color: var(--gold);">
                <small style="color: var(--gold);" class="d-block fw-bold">PARALELO</small>
                <span class="h4 fw-bold"><?php echo number_format($tasa_paralelo, 2, ',', '.'); ?> Bs.</span>
            </div>
        </div>
        <div class="col-md-4 text-md-end no-print">
            <?php if($mostrar_bolivares): ?>
                <div class="btn-group">
                    <a href="?id_cliente=<?php echo $_SESSION['id_cliente']; ?>&nombres=<?php echo $_SESSION['nombres']; ?>&ver_en=USD" class="btn btn-sm <?php echo $moneda_view == 'USD' ? 'btn-info' : 'btn-outline-info'; ?>">VER USD</a>
                    <a href="?id_cliente=<?php echo $_SESSION['id_cliente']; ?>&nombres=<?php echo $_SESSION['nombres']; ?>&ver_en=VES" class="btn btn-sm <?php echo $moneda_view == 'VES' ? 'btn-info' : 'btn-outline-info'; ?>">VER VES</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="glass-panel">
        <h4 class="text-accent mb-4 fw-bold">ESTADO DE CUENTA: <?php echo $_SESSION['nombres']; ?></h4>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Nota #</th>
                        <th>Vendedor</th>
                        <th>Método / Tasa Pago</th>
                        <th>Fecha</th>
                        <th class="text-center">Días Pago</th>
                        <th class="text-end">Monto Final</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql_fact = 'SELECT * FROM tab_facturas WHERE (id_cliente = "'.$_SESSION['id_cliente'].'" AND pagada="SI" AND anulado ="no") ORDER BY fecha_reg DESC';
                    $stmt = $pdo_conn->prepare($sql_fact);
                    $stmt->execute();
                    $resultados = $stmt->fetchAll();

                    foreach($resultados as $row) {
                        $nro = $row['nro_factura'];
                        
                        // CONSULTA A TAB_ABONOS PARA LA TASA HISTÓRICA
                        $stmt_a = $pdo_conn->prepare("SELECT cotizacion FROM tab_abonos WHERE nro_factura = :nro LIMIT 1");
                        $stmt_a->execute(['nro' => $nro]);
                        $abono_info = $stmt_a->fetch();

                        $tasa_final_item = ($abono_info && $abono_info['cotizacion'] > 0) ? (float)$abono_info['cotizacion'] : $tasa_bcv_api;

                        // LÓGICA DE CÁLCULO CONDICIONADA
                        $es_di = (strpos($row['abono_bolivares'], 'SI') !== false);
                        
                        if ($es_di) {
                            $monto_render = $row['total'] * $tasa_final_item;
                            $simbolo_local = "Bs.";
                        } else {
                            $monto_render = $row['total'];
                            $simbolo_local = "$";
                        }
                    ?>
                    <tr>
                        <td class="fw-bold">#<?php echo $nro; ?></td>
                        <td><?php echo $row['vendedor']; ?></td>
                        <td>
                            <?php if($es_di): ?>
                                <span class="badge-metodo bg-ves">Bolívares (SI)</span>
                                <div style="font-size: 10px; color: var(--gold)">Tasa: <?php echo number_format($tasa_final_item, 2, ',', '.'); ?></div>
                            <?php else: ?>
                                <span class="badge-metodo bg-usd">Divisas ($)</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo date("d-m-Y", strtotime($row['fecha_reg'])); ?></td>
                        <td class="text-center">
                            <span class="badge <?php echo ($row['dias_pago'] > 15) ? 'bg-danger' : 'bg-dark'; ?>" style="font-size: 12px;">
                                <?php echo $row['dias_pago']; ?>
                            </span>
                        </td>
                        <td class="text-end fw-bold" style="font-family: monospace; font-size: 14px;">
                            <?php echo $simbolo_local . " " . number_format($monto_render, 2, ',', '.'); ?>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>