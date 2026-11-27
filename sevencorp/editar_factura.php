<?php
session_start();

// =============================================================================
// 1. CARGA DE CONEXIONES (Solución al problema de sobrescritura)
// =============================================================================
require_once("coneccion/conexion.php"); 
$db_local = $pdo_conn; // Capturamos la conexión local inmediatamente
require_once(__DIR__ . '/includes/remote_retry.php');

$db_remota = null;
if (file_exists("coneccion/conexion2.php")) {
    include("coneccion/conexion2.php"); 
    $db_remota = $pdo_conn; // Capturamos la conexión remota (que también se llama $pdo_conn)
}

// Validar Sesión
if (!isset($_SESSION['usuario'])) {
    header("Location: error1.php");
    exit();
}

// Obtener ID de factura
$id_factura = $_GET['id_factura'] ?? ($_POST['id_factura'] ?? null);
if (!$id_factura) { die("Error: ID de factura no recibido."); }

$mensaje = "";
if (isset($_GET['actualizado']) && $_GET['actualizado'] == 1) {
    if (isset($_GET['remote']) && $_GET['remote'] === 'pendiente') {
        $mensaje = "Precios, totales y comisiones actualizados en LOCAL. El remoto quedó pendiente de reintento.";
    } else {
        $mensaje = "¡Precios, totales y comisiones actualizados correctamente en ambas bases de datos!";
    }
}

// =============================================================================
// 2. PROCESO DE GUARDADO DE PRECIOS (Lógica de Negocio)
// =============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_precios'])) {
    $tipo_precio_actual = $_POST['tipo_precio_sel'] ?? 'minimo';

    try {
        // A. Obtener datos actuales de la factura para calcular proporción de comisiones
        $stmt_fo = $db_local->prepare("SELECT total, comision, comision_2, comision_8, comision_cliente_nuevo, comision_transporte FROM tab_facturas WHERE id_factura = ?");
        $stmt_fo->execute([$id_factura]);
        $factura_old = $stmt_fo->fetch(PDO::FETCH_ASSOC);

        if (!$factura_old) { throw new Exception("Factura no encontrada en la base de datos local."); }
        $old_total = floatval($factura_old['total'] ?? 0);

        // B. Obtener renglones y precios base desde tab_productos
        $sql_r = "SELECT r.id_fact_reng, r.id_producto, r.cantidad, r.descuento, 
                         p.precio_minimo, p.precio_gran_mayor_jj 
                  FROM tab_facturas_reng r 
                  LEFT JOIN tab_productos p ON r.id_producto = p.id_producto 
                  WHERE r.id_factura = ?";
        $stmt_r_act = $db_local->prepare($sql_r);
        $stmt_r_act->execute([$id_factura]);
        $renglones_act = $stmt_r_act->fetchAll(PDO::FETCH_ASSOC);

        $nuevo_total_acumulado = 0;
        $remote_ok = true;

        // C. Actualizar cada renglón en LOCAL y REMOTO
        foreach ($renglones_act as $ren) {
            $p_min = floatval($ren['precio_minimo'] ?? 0);
            $p_gm  = floatval($ren['precio_gran_mayor_jj'] ?? 0); 
            $cant  = floatval($ren['cantidad'] ?? 0);
            $desc  = floatval($ren['descuento'] ?? 0);
            
            // Regla de cálculo de precio unitario
            $nuevo_precio = $p_min;
            if ($tipo_precio_actual === 'descuento') {
                $nuevo_precio = $p_min * 0.90;
            } elseif ($tipo_precio_actual === 'max_descuento') {
                $nuevo_precio = $p_min * 0.90 * 0.80;
            } elseif ($tipo_precio_actual === 'gran_mayor') {
                $nuevo_precio = $p_gm;
            }
            
            // Calcular subtotal del renglón: (Cant * Precio) - Descuento%
            $subtotal_renglon = ($cant * $nuevo_precio) * (1 - ($desc / 100));
            $nuevo_total_acumulado += $subtotal_renglon;
            $id_renglon = $ren['id_fact_reng'];

            // Actualizar LOCAL (tab_facturas_reng)
            $upd_reng_l = $db_local->prepare("UPDATE tab_facturas_reng SET precio_unitario = ?, precio_total = ? WHERE id_fact_reng = ?");
            $upd_reng_l->execute([$nuevo_precio, $subtotal_renglon, $id_renglon]);

            // Actualizar REMOTO (tab_facturas_reng) con reintento automático.
            $sqlRenRemoto = "UPDATE tab_facturas_reng SET precio_unitario = ?, precio_total = ? WHERE id_fact_reng = ?";
            if (!rr_ejecutar_remoto($sqlRenRemoto, [$nuevo_precio, $subtotal_renglon, $id_renglon], 'editar_factura reng ' . $id_renglon)) {
                $remote_ok = false;
            }
        }
        
        // D. Calcular factor de proporción para actualizar comisiones
        $factor = ($old_total > 0) ? ($nuevo_total_acumulado / $old_total) : 1;
        $n_com1 = floatval($factura_old['comision']) * $factor;
        $n_com2 = floatval($factura_old['comision_2']) * $factor;
        $n_com8 = floatval($factura_old['comision_8']) * $factor;
        $n_comN = floatval($factura_old['comision_cliente_nuevo']) * $factor;
        $n_comT = floatval($factura_old['comision_transporte']) * $factor;

        // E. Actualizar Cabecera de Factura en LOCAL
        $upd_fact_l = $db_local->prepare("UPDATE tab_facturas SET total = ?, total_desc = ?, tipo_precio = ?, comision = ?, comision_2 = ?, comision_8 = ?, comision_cliente_nuevo = ?, comision_transporte = ? WHERE id_factura = ?");
        $upd_fact_l->execute([$nuevo_total_acumulado, $nuevo_total_acumulado, $tipo_precio_actual, $n_com1, $n_com2, $n_com8, $n_comN, $n_comT, $id_factura]);

        // F. Actualizar Cabecera de Factura en REMOTO (nunca toca whatsapp_notificado).
        $sqlFactRemoto = "UPDATE tab_facturas SET total = ?, total_desc = ?, tipo_precio = ?, comision = ?, comision_2 = ?, comision_8 = ?, comision_cliente_nuevo = ?, comision_transporte = ? WHERE id_factura = ?";
        if (!rr_ejecutar_remoto($sqlFactRemoto, [$nuevo_total_acumulado, $nuevo_total_acumulado, $tipo_precio_actual, $n_com1, $n_com2, $n_com8, $n_comN, $n_comT, $id_factura], 'editar_factura cabecera ' . $id_factura)) {
            $remote_ok = false;
        }
        
        header("Location: editar_factura.php?id_factura=" . $id_factura . "&actualizado=1&remote=" . ($remote_ok ? 'ok' : 'pendiente'));
        exit();

    } catch (Exception $e) {
        $mensaje = "Error al procesar: " . $e->getMessage();
    }
}

// 3. Consultar datos actuales para mostrar en la vista
$stmt_fact = $db_local->prepare("SELECT * FROM tab_facturas WHERE id_factura = ?");
$stmt_fact->execute([$id_factura]);
$factura = $stmt_fact->fetch(PDO::FETCH_ASSOC);

if (!$factura) { die("Error: Factura no encontrada."); }

$tipo_precio_actual = $factura['tipo_precio'] ?? 'minimo';
$clientes_restringidos = [5, 12, 45];
$ocultar_bs = in_array($factura['id_cliente'], $clientes_restringidos);
$pagada    = (strtoupper($factura['pagada'] ?? 'NO') === 'SI') ? 'SI' : 'NO';
$entregada = (strtoupper($factura['entregada'] ?? 'NO') === 'SI') ? 'SI' : 'NO';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Factura #<?php echo htmlspecialchars($factura['nro_factura']); ?> | SevenCorp</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f4f7f6; }
        .main-card { border-radius: 15px; border: none; box-shadow: 0 5px 20px rgba(0,0,0,0.08); margin-top: 25px; overflow: hidden;}
        .card-header-custom { background: #2c3e50; color: white; padding: 20px; border: none; }
        .table thead th { background: #f8f9fa; color: #7f8c8d; text-transform: uppercase; font-size: 11px; border: none; }
        .product-name { font-weight: 600; color: #34495e; }
        .btn-edit { background: #f39c12; color: white; border-radius: 8px; border: none; padding: 5px 12px; transition: 0.3s; }
        .btn-edit:hover { background: #e67e22; transform: scale(1.05); color: white;}
        .btn-delete { background: #e74c3c; color: white; border-radius: 8px; border: none; padding: 5px 12px; transition: 0.3s; margin-left: 5px; }
        .btn-delete:hover { background: #c0392b; transform: scale(1.05); color: white;}
        .total-box { background: #fff; padding: 25px; border-radius: 0 0 15px 15px; border-top: 1px solid #eee; }
        .price-usd { color: #27ae60; font-weight: 600; }
        .badge-estado { font-size: 12px; padding: 8px 14px; border-radius: 20px; letter-spacing: 0.5px; }
        .estado-ok { background: #27ae60; color: #fff; }
        .estado-no { background: #e74c3c; color: #fff; }
        .estado-box { background: #fff; padding: 20px 25px; border-top: 1px solid #eee; }
        .btn-estado { border: none; border-radius: 8px; padding: 8px 16px; font-size: 12px; font-weight: 600; color: #fff; transition: 0.3s; }
        .btn-estado:hover { transform: scale(1.05); color: #fff; }
        .btn-pagada { background: #2980b9; }
        .btn-entregada { background: #8e44ad; }
        .selector-precio-box { background: #fff; padding: 15px 25px; border-bottom: 1px solid #eee; }
    </style>
</head>
<body>

<div class="container mb-5">
    <div class="card main-card">
        <div class="card-header-custom d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center flex-wrap">
                <h4 class="mb-0 mr-3"><i class="fas fa-file-alt mr-2"></i> Factura #<?php echo htmlspecialchars($factura['nro_factura']); ?></h4>
                <span class="badge-estado mr-2 <?php echo ($pagada === 'SI') ? 'estado-ok' : 'estado-no'; ?>">
                    <i class="fas fa-money-check-alt mr-1"></i> <?php echo ($pagada === 'SI') ? 'PAGADA' : 'NO PAGADA'; ?>
                </span>
                <span class="badge-estado <?php echo ($entregada === 'SI') ? 'estado-ok' : 'estado-no'; ?>">
                    <i class="fas fa-truck mr-1"></i> <?php echo ($entregada === 'SI') ? 'ENTREGADA' : 'NO ENTREGADA'; ?>
                </span>
            </div>
            <a href="facturas.php" class="btn btn-sm btn-outline-light rounded-pill">Volver</a>
        </div>

        <?php if(!empty($mensaje)): ?>
            <div class="alert alert-success m-3 mb-0" role="alert">
                <i class="fas fa-check-circle mr-1"></i> <?php echo $mensaje; ?>
            </div>
        <?php endif; ?>

        <!-- Selector de Tipo de Precio -->
        <form method="POST" action="">
            <input type="hidden" name="id_factura" value="<?php echo $id_factura; ?>">
            <div class="selector-precio-box d-flex justify-content-between align-items-center flex-wrap">
                <div class="form-group mb-0 mr-3 flex-grow-1">
                    <label for="tipo_precio_select" class="font-weight-bold small text-uppercase text-muted mb-1"><i class="fas fa-tags mr-1"></i> Seleccionar Tipo de Precio:</label>
                    <select id="tipo_precio_select" name="tipo_precio_sel" class="form-control" onchange="cambiarTipoPrecioVisual()">
                        <option value="minimo" <?php echo ($tipo_precio_actual === 'minimo') ? 'selected' : ''; ?>>Precio Mínimo (Base)</option>
                        <option value="descuento" <?php echo ($tipo_precio_actual === 'descuento') ? 'selected' : ''; ?>>Precio Cliente con Descuento (-10% sobre mínimo)</option>
                        <option value="max_descuento" <?php echo ($tipo_precio_actual === 'max_descuento') ? 'selected' : ''; ?>>Cliente con Máximo Descuento (-10% y -20% sobre mínimo)</option>
                        <option value="gran_mayor" <?php echo ($tipo_precio_actual === 'gran_mayor') ? 'selected' : ''; ?>>Precio Gran Mayor (Precio Gran Mayor JJ)</option>
                    </select>
                </div>
                <div class="form-group mb-0 mt-4">
                    <button type="submit" name="guardar_precios" class="btn btn-primary px-4">
                        <i class="fas fa-save mr-1"></i> Guardar Cambios de Precios
                    </button>
                </div>
            </div>
        </form>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th class="pl-4">Producto</th>
                            <th class="text-center">Cant.</th>
                            <th class="text-right">Precio ($)</th>
                            <?php if(!$ocultar_bs): ?>
                                <th class="text-right">Precio (BS)</th>
                            <?php endif; ?>
                            <th class="text-right">Subtotal</th>
                            <th class="text-center">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $stmt_r = $db_local->prepare("SELECT r.*, p.precio_minimo, p.precio_gran_mayor_jj FROM tab_facturas_reng r LEFT JOIN tab_productos p ON r.id_producto = p.id_producto WHERE r.id_factura = ?");
                    $stmt_r->execute([$id_factura]);
                    $renglones_result = $stmt_r->fetchAll(PDO::FETCH_ASSOC);

                    foreach ($renglones_result as $row):
                        $sub = floatval($row['precio_total']);
                    ?>
                        <tr class="fila-producto" 
                            data-precio-minimo="<?php echo $row['precio_minimo']; ?>"
                            data-precio-granmayor="<?php echo $row['precio_gran_mayor_jj']; ?>"
                            data-cantidad="<?php echo $row['cantidad']; ?>"
                            data-descuento="<?php echo $row['descuento']; ?>">
                            <td class="pl-4 product-name"><?php echo htmlspecialchars($row['producto'] ?? 'Producto #' . $row['id_producto']); ?></td>
                            <td class="text-center"><span class="badge badge-light p-2"><?php echo $row['cantidad']; ?></span></td>
                            <td class="text-right price-usd precio-usd-cell">$<?php echo number_format($row['precio_unitario'], 2); ?></td>
                            
                            <?php if(!$ocultar_bs): ?>
                                <td class="text-right text-muted precio-bs-cell">
                                    <?php echo number_format($row['precio_unitario'] * ($factura['dolaroficial'] ?? 1), 2); ?>
                                </td>
                            <?php endif; ?>

                            <td class="text-right font-weight-bold subtotal-cell">$<?php echo number_format($sub, 2); ?></td>
                            <td class="text-center">
                                <button onclick="abrirEditor('<?php echo $row['id_fact_reng']; ?>', '<?php echo $id_factura; ?>', '<?php echo $row['id_producto']; ?>', '<?php echo urlencode($row['producto'] ?? ''); ?>', '<?php echo $row['cantidad']; ?>', '<?php echo $row['precio_unitario']; ?>', '<?php echo $row['descuento']; ?>')" class="btn-edit" title="Editar renglón">
                                    <i class="fas fa-pencil-alt"></i>
                                </button>
                                <button onclick="eliminarRenglon('<?php echo $row['id_fact_reng']; ?>', '<?php echo $id_factura; ?>', '<?php echo $row['id_producto']; ?>', '<?php echo $row['cantidad']; ?>', '<?php echo urlencode($row['producto'] ?? ''); ?>')" class="btn-delete" title="Eliminar">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="estado-box d-flex justify-content-between align-items-center flex-wrap">
            <div class="mb-2 mb-md-0">
                <p class="text-muted mb-2 small font-weight-bold text-uppercase">Estado de la factura (editable)</p>
                <span id="badge_pagada" class="badge-estado mr-2 <?php echo ($pagada === 'SI') ? 'estado-ok' : 'estado-no'; ?>">
                    Pago: <?php echo ($pagada === 'SI') ? 'SI' : 'NO'; ?>
                </span>
                <span id="badge_entregada" class="badge-estado <?php echo ($entregada === 'SI') ? 'estado-ok' : 'estado-no'; ?>">
                    Entrega: <?php echo ($entregada === 'SI') ? 'SI' : 'NO'; ?>
                </span>
            </div>
            <div>
                <button id="btn_pagada" type="button" onclick="cambiarEstado('pagada', '<?php echo $pagada; ?>')" class="btn-estado btn-pagada mr-2">
                    <i class="fas fa-sync-alt mr-1"></i> <?php echo ($pagada === 'SI') ? 'Marcar NO pagada' : 'Marcar PAGADA'; ?>
                </button>
                <button id="btn_entregada" type="button" onclick="cambiarEstado('entregada', '<?php echo $entregada; ?>')" class="btn-estado btn-entregada">
                    <i class="fas fa-sync-alt mr-1"></i> <?php echo ($entregada === 'SI') ? 'Marcar NO entregada' : 'Marcar ENTREGADA'; ?>
                </button>
            </div>
            <div id="cargando_estado" style="display:none;" class="w-100 text-center text-muted small mt-2">
                <i class="fas fa-spinner fa-spin mr-1"></i> Sincronizando ambas bases de datos...
            </div>
        </div>

        <div class="total-box text-right pr-4">
            <div class="d-flex justify-content-between align-items-center">
                <button onclick="agregarProducto()" class="btn btn-success rounded-pill px-4 py-2">
                    <i class="fas fa-plus-circle mr-1"></i> Agregar Producto
                </button>
                <div>
                    <p class="text-muted mb-0 small">TOTAL FACTURA</p>
                    <h2 id="total-general-display" class="text-dark font-weight-bold mb-0">$<?php echo number_format($factura['total'] ?? 0, 2); ?></h2>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script>
function cambiarTipoPrecioVisual() {
    var tipo = document.getElementById('tipo_precio_select').value;
    var filas = document.querySelectorAll('.fila-producto');
    var totalGeneral = 0;
    var tasaCambio = <?php echo json_encode($factura['dolaroficial'] ?? 1); ?>;

    filas.forEach(function(fila) {
        var pMin = parseFloat(fila.getAttribute('data-precio-minimo')) || 0;
        var pGm = parseFloat(fila.getAttribute('data-precio-granmayor')) || 0;
        var cant = parseFloat(fila.getAttribute('data-cantidad')) || 0;
        var desc = parseFloat(fila.getAttribute('data-descuento')) || 0;

        var nuevoPrecio = pMin;
        if (tipo === 'descuento') {
            nuevoPrecio = pMin * 0.90;
        } else if (tipo === 'max_descuento') {
            nuevoPrecio = pMin * 0.90 * 0.80;
        } else if (tipo === 'gran_mayor') {
            nuevoPrecio = pGm;
        }

        var celdaPrecio = fila.querySelector('.precio-usd-cell');
        celdaPrecio.textContent = '$' + nuevoPrecio.toFixed(2);

        var celdaBs = fila.querySelector('.precio-bs-cell');
        if (celdaBs) {
            celdaBs.textContent = (nuevoPrecio * tasaCambio).toFixed(2);
        }

        var sub = (cant * nuevoPrecio) * (1 - (desc / 100));
        var celdaSub = fila.querySelector('.subtotal-cell');
        celdaSub.textContent = '$' + sub.toFixed(2);

        totalGeneral += sub;
    });

    document.getElementById('total-general-display').textContent = '$' + totalGeneral.toFixed(2);
}

function abrirEditor(id_reng, id_fact, id_prod, prod, cant, prec, desc) {
    var url = "proceso_global_editar.php?id_fact_reng="+id_reng+"&id_factura="+id_fact+"&id_producto="+id_prod+"&producto="+prod+"&cantidad="+cant+"&precio_unitario="+prec+"&descuento="+desc;
    window.open(url, 'Editor', 'width=650,height=700,top=100,left=400');
}

function agregarProducto() {
    var url = "proceso_global_insertar.php?id_factura=<?php echo $id_factura; ?>";
    window.open(url, 'InsertarProducto', 'width=650,height=700,top=100,left=400');
}

function eliminarRenglon(id_reng, id_fact, id_prod, cant, prod) {
    var nombreProd = decodeURIComponent(prod);
    if (!confirm("¿Está seguro de eliminar el producto \"" + nombreProd + "\" de la factura?")) return;
    window.location.href = "proceso_global_eliminar.php?id_fact_reng=" + id_reng + "&id_factura=" + id_fact + "&id_producto=" + id_prod + "&cantidad=" + cant;
}

function cambiarEstado(campo, valorActual) {
    var valorNuevo = (valorActual === 'SI') ? 'NO' : 'SI';
    if (!confirm("¿Desea cambiar el estado de " + campo + " a " + valorNuevo + "?")) return;

    $("#cargando_estado").show();
    $.ajax({
        url: "proceso_global_estado.php",
        type: "POST",
        data: { id_factura: <?php echo (int)$id_factura; ?>, campo: campo, valor: valorNuevo },
        dataType: "json",
        success: function(resp) {
            $("#cargando_estado").hide();
            if (resp.ok) { alert(resp.mensaje); location.reload(); } 
            else { alert("Error: " + resp.error); }
        },
        error: function() {
            $("#cargando_estado").hide();
            alert("Error de comunicación.");
        }
    });
}
</script>
</body>
</html>