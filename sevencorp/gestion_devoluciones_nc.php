<?php
/**
 * MÓDULO INTEGRAL DE DEVOLUCIONES Y NOTAS DE CRÉDITO
 * Sistema ERP / ONE4CARS
 */

// Evitar cualquier salida previa que afecte las respuestas JSON de AJAX
ob_start();

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Conexión centralizada mediante PDO
$usuario_db = 'root';
$contrasena_db = '';
$nombre_db = 'venezon';

require_once __DIR__ . '/includes/comisiones_sync.php';

try {
    $pdo_conn = new ComisionesSyncPDO('mysql:host=localhost;dbname=' . $nombre_db . ';charset=utf8mb4', $usuario_db, $contrasena_db);
    $pdo_conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Error de conexión a la base de datos: " . $e->getMessage());
}

// ==========================================
// PROCESAMIENTO AJAX / POST (PROCESAR DEVOLUCIÓN)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'procesar_devolucion') {
    while (ob_get_level()) { ob_end_clean(); }
    header('Content-Type: application/json; charset=utf-8');
    
    $nro_factura = trim($_POST['nro_factura'] ?? '');
    $almacen = trim($_POST['almacen_destino'] ?? 'intermedio');
    $motivo = trim($_POST['motivo'] ?? '');
    $items_raw = $_POST['items'] ?? []; 

    if (empty($nro_factura)) {
        echo json_encode(['status' => 'ERROR', 'mensaje' => 'El número de factura es obligatorio.']);
        exit;
    }

    try {
        $pdo_conn->beginTransaction();

        // 1. Consultar factura original
        $stmt_fac = $pdo_conn->prepare("SELECT * FROM tab_facturas WHERE nro_factura = ? FOR UPDATE");
        $stmt_fac->execute([$nro_factura]);
        $factura = $stmt_fac->fetch(PDO::FETCH_ASSOC);

        if (!$factura) {
            throw new Exception("La factura N° $nro_factura no existe en el sistema.");
        }

        $id_cliente = $factura['id_cliente'];
        $id_vendedor = $factura['id_vendedor'];
        $monto_factura_orig = (float)($factura['total'] ?? 0);

        // 2. Generar correlativo de Nota de Crédito
        $stmt_corr = $pdo_conn->prepare("SELECT * FROM tab_correlativos FOR UPDATE");
        $stmt_corr->execute();
        $row_corr = $stmt_corr->fetch(PDO::FETCH_ASSOC);
        
        $columna_correlativo_nc = '';

        if ($row_corr) {
            if (array_key_exists('correlativo_nc', $row_corr)) {
                $columna_correlativo_nc = 'correlativo_nc';
            } elseif (array_key_exists('nc', $row_corr)) {
                $columna_correlativo_nc = 'nc';
            } elseif (array_key_exists('correlativo', $row_corr)) {
                $columna_correlativo_nc = 'correlativo';
            }

            if ($columna_correlativo_nc) {
                $nro_nc_num = (int)$row_corr[$columna_correlativo_nc] + 1;
                $nro_nota = "NC-" . str_pad($nro_nc_num, 6, "0", STR_PAD_LEFT);
                
                $stmt_upd_corr = $pdo_conn->prepare("UPDATE tab_correlativos SET $columna_correlativo_nc = ?");
                $stmt_upd_corr->execute([$nro_nc_num]);
            } else {
                $nro_nota = "NC-" . time();
            }
        } else {
            $nro_nota = "NC-" . time();
        }

        // 3. Insertar cabecera de la Nota de Crédito
        $fecha_actual = date('Y-m-d H:i:s');
        $stmt_inc = $pdo_conn->prepare("INSERT INTO tab_notas_credito (nro_nota, nro_factura, id_cliente, id_vendedor, fecha, monto_total, motivo, almacen_destino) 
                                   VALUES (?, ?, ?, ?, ?, 0.00, ?, ?)");
        $stmt_inc->execute([$nro_nota, $nro_factura, $id_cliente, $id_vendedor, $fecha_actual, $motivo, $almacen]);
        $id_nota = $pdo_conn->lastInsertId();

        $monto_total_nc = 0.00;
        $items_procesados = 0;

        // 4. Procesar renglones de devolución
        foreach ($items_raw as $id_producto => $cantidad_devuelta) {
            $id_prod = (int)$id_producto;
            $cant_dev = (int)$cantidad_devuelta;

            if ($cant_dev <= 0) continue;

            $stmt_reng = $pdo_conn->prepare("SELECT * FROM tab_facturas_reng WHERE id_factura = ? AND id_producto = ?");
            $stmt_reng->execute([$nro_factura, $id_prod]);
            $renglon = $stmt_reng->fetch(PDO::FETCH_ASSOC);

            if (!$renglon) {
                throw new Exception("El producto ID $id_prod no forma parte de la factura $nro_factura.");
            }

            $precio_unitario = (float)($renglon['precio'] ?? $renglon['precio_unitario'] ?? 0);
            $cant_facturada = (int)($renglon['cantidad'] ?? 0);

            if ($cant_dev > $cant_facturada) {
                throw new Exception("La cantidad a devolver ($cant_dev) supera la cantidad facturada ($cant_facturada).");
            }

            $subtotal_item = $cant_dev * $precio_unitario;
            $monto_total_nc += $subtotal_item;
            $items_procesados++;

            $stmt_ins_reng = $pdo_conn->prepare("INSERT INTO tab_notas_credito_reng (id_nota, nro_nota, id_producto, cantidad, precio_unitario, monto_total) 
                                            VALUES (?, ?, ?, ?, ?, ?)");
            $stmt_ins_reng->execute([$id_nota, $nro_nota, $id_prod, $cant_dev, $precio_unitario, $subtotal_item]);

            // Se utiliza cantidad_existencia para el almacén intermedio y stock_general para el general
            $columna_stock = ($almacen === 'general') ? 'stock_general' : 'cantidad_existencia';
            $stmt_stock = $pdo_conn->prepare("UPDATE tab_productos SET $columna_stock = $columna_stock + ? WHERE id_producto = ?");
            $stmt_stock->execute([$cant_dev, $id_prod]);
        }

        if ($items_procesados === 0) {
            throw new Exception("Debe seleccionar al menos un producto con cantidad mayor a cero.");
        }

        $stmt_upd_nc = $pdo_conn->prepare("UPDATE tab_notas_credito SET monto_total = ? WHERE id_nota = ?");
        $stmt_upd_nc->execute([$monto_total_nc, $id_nota]);

        $nuevo_monto_factura = $monto_factura_orig - $monto_total_nc;
        $stmt_upd_fac = $pdo_conn->prepare("UPDATE tab_facturas SET total = ? WHERE nro_factura = ?");
        $stmt_upd_fac->execute([$nuevo_monto_factura, $nro_factura]);

        $pdo_conn->commit();

        echo json_encode([
            'status' => 'OK',
            'mensaje' => '¡Nota de Crédito generada y devolución procesada con éxito!',
            'nro_nota' => $nro_nota,
            'monto_total_nc' => number_format($monto_total_nc, 2, ',', '.'),
            'nuevo_monto_factura' => number_format($nuevo_monto_factura, 2, ',', '.')
        ]);
    } catch (Exception $e) {
        if ($pdo_conn->inTransaction()) {
            $pdo_conn->rollBack();
        }
        echo json_encode(['status' => 'ERROR', 'mensaje' => $e->getMessage()]);
    }
    exit;
}

// ==========================================
// CONSULTA AJAX PARA CARGAR DATOS DE FACTURA
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['buscar_factura'])) {
    while (ob_get_level()) { ob_end_clean(); }
    header('Content-Type: application/json; charset=utf-8');
    $nro_fac = trim($_GET['buscar_factura']);

    try {
        $stmt = $pdo_conn->prepare("SELECT f.*, f.total AS monto_original_factura, c.nombres as cliente_nombre FROM tab_facturas f LEFT JOIN tab_clientes c ON f.id_cliente = c.id_cliente WHERE f.nro_factura = ?");
        $stmt->execute([$nro_fac]);
        $fac = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$fac) {
            echo json_encode(['status' => 'ERROR', 'mensaje' => "La factura N° $nro_fac no fue encontrada en la base de datos."]);
            exit;
        }

        $stmt_reng = $pdo_conn->prepare("
            SELECT r.*, p.descripcion as producto_descripcion, p.producto as codigo_producto 
            FROM tab_facturas_reng r 
            LEFT JOIN tab_productos p ON r.id_producto = p.id_producto 
            WHERE r.id_factura = ?
        ");
        $stmt_reng->execute([$nro_fac]);
        $renglones = $stmt_reng->fetchAll(PDO::FETCH_ASSOC);

        $monto_final = floatval($fac['monto_original_factura'] ?? $fac['total'] ?? 0);

        echo json_encode([
            'status' => 'OK',
            'factura' => $fac,
            'monto_factura' => $monto_final,
            'renglones' => $renglones
        ]);
    } catch (Exception $e) {
        echo json_encode(['status' => 'ERROR', 'mensaje' => $e->getMessage()]);
    }
    exit;
}

ob_end_flush();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Devoluciones y Notas de Crédito - ONE4CARS</title>
    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1e293b;
            --accent-red: #dc2626;
            --bg-body: #f8fafc;
        }
        body { background-color: var(--bg-body); font-family: 'Inter', sans-serif; color: #334155; }
        .navbar { background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); }
        .card { border-radius: 16px; border: none; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.04), 0 4px 6px -4px rgba(0,0,0,0.02); background: #ffffff; margin-bottom: 24px; transition: all 0.3s ease; }
        .card:hover { box-shadow: 0 20px 25px -5px rgba(0,0,0,0.08), 0 8px 10px -6px rgba(0,0,0,0.04); }
        .table th { background-color: #f1f5f9; color: #475569; font-weight: 600; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.05em; padding: 1rem; border-top: none; }
        .table td { padding: 1rem; vertical-align: middle; color: #1e293b; }
        .form-control, .form-select { border-radius: 10px; border: 1px solid #cbd5e1; padding: 0.75rem 1rem; font-size: 0.95rem; }
        .form-control:focus, .form-select:focus { border-color: #3b82f6; box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1); }
        .btn-primary { background-color: #2563eb; border: none; border-radius: 10px; padding: 0.75rem 1.5rem; font-weight: 600; transition: all 0.2s; }
        .btn-primary:hover { background-color: #1d4ed8; transform: translateY(-1px); }
        .btn-success { background-color: #16a34a; border: none; border-radius: 12px; padding: 1rem 2rem; font-weight: 600; transition: all 0.2s; }
        .btn-success:hover { background-color: #15803d; transform: translateY(-1px); }
        .badge-codigo { background-color: #e2e8f0; color: #334155; font-weight: 600; padding: 0.4em 0.8em; border-radius: 8px; font-size: 0.85rem; }
        .total-box { background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); border: 1px solid #e2e8f0; border-radius: 14px; }
    </style>
</head>
<body>

    <nav class="navbar navbar-dark py-3">
        <div class="container-fluid px-4">
            <span class="navbar-brand mb-0 h1 fw-bold fs-4">
                <i class="fa-solid fa-car-rear text-danger me-2"></i>ONE4CARS 
                <span class="text-light opacity-50 fw-normal fs-6 ms-2">| Módulo Premium de Notas de Crédito y Devoluciones</span>
            </span>
            <a id="btn_volver_pendientes" href="buscar_facturas_pendientes.php" class="btn btn-outline-light btn-sm rounded-pill px-3 fw-semibold">
                <i class="fa-solid fa-arrow-left me-1"></i> Volver a Facturas Pendientes
            </a>
        </div>
    </nav>

    <div class="container my-5" style="max-width: 1200px;">
        
        <!-- BUSCADOR DE FACTURA -->
        <div class="card p-4 p-md-5">
            <div class="d-flex align-items-center mb-4">
                <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-4 me-3">
                    <i class="fa-solid fa-file-invoice-dollar fa-lg"></i>
                </div>
                <div>
                    <h4 class="fw-bold mb-1 text-dark">Búsqueda de Factura</h4>
                    <p class="text-muted text-sm mb-0">Ingrese el número de la factura para procesar su devolución y nota de crédito.</p>
                </div>
            </div>
            
            <div class="row g-3 align-items-center">
                <div class="col-md-6">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0 rounded-start-4 ps-3"><i class="fa-solid fa-hashtag text-muted"></i></span>
                        <input type="text" id="nro_factura_input" class="form-control border-start-0 rounded-end-4" placeholder="Ej: 6357" autocomplete="off">
                    </div>
                </div>
                <div class="col-md-4">
                    <button type="button" id="btn_buscar_factura" class="btn btn-primary w-100 shadow-sm">
                        <i class="fa-solid fa-magnifying-glass me-2"></i> Cargar Factura
                    </button>
                </div>
            </div>
        </div>

        <!-- CONTENEDOR DE FORMULARIO DE DEVOLUCIÓN -->
        <div id="contenedor_devolucion" style="display: none;">
            <form id="form_devolucion">
                <input type="hidden" name="accion" value="procesar_devolucion">
                <input type="hidden" name="nro_factura" id="hidden_nro_factura">

                <!-- DATOS GENERALES Y DESTINO -->
                <div class="card p-4 p-md-5">
                    <div class="d-flex align-items-center mb-4">
                        <div class="bg-warning bg-opacity-10 text-warning p-3 rounded-4 me-3">
                            <i class="fa-solid fa-warehouse fa-lg"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-1 text-dark">Detalles de la Devolución</h4>
                            <p class="text-muted text-sm mb-0">Verifique los datos del cliente y configure el reingreso al inventario.</p>
                        </div>
                    </div>

                    <div class="row g-4">
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted small text-uppercase">Cliente:</label>
                            <input type="text" id="info_cliente" class="form-control bg-light fw-bold text-dark" readonly>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted small text-uppercase">Monto Original Factura:</label>
                            <input type="text" id="info_monto" class="form-control bg-light fw-bold text-success" readonly>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-danger small text-uppercase">Almacén de Reingreso (*):</label>
                            <select name="almacen_destino" class="form-select border-danger fw-bold shadow-sm" required>
                                <option value="intermedio">Almacén Intermedio (Stock Disponible)</option>
                                <option value="general">Almacén General (Bultos/Cajas)</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold text-muted small text-uppercase">Motivo de la Devolución / Nota de Crédito:</label>
                            <textarea name="motivo" class="form-control" rows="3" placeholder="Ej: Devolución por mercancía defectuosa o excedente..." required></textarea>
                        </div>
                    </div>
                </div>

                <!-- TABLA DE PRODUCTOS FACTURADOS -->
                <div class="card p-4 p-md-5">
                    <div class="d-flex align-items-center mb-4">
                        <div class="bg-success bg-opacity-10 text-success p-3 rounded-4 me-3">
                            <i class="fa-solid fa-boxes-stacked fa-lg"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-1 text-dark">Selección de Ítems a Devolver</h4>
                            <p class="text-muted text-sm mb-0">Ajuste las cantidades de los productos que regresan al almacén.</p>
                        </div>
                    </div>

                    <div class="table-responsive rounded-4 border">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Código</th>
                                    <th>Descripción Producto</th>
                                    <th>Precio Unit. ($)</th>
                                    <th class="text-center">Cant. Facturada</th>
                                    <th class="text-center" style="width: 180px;">Cant. a Devolver</th>
                                    <th class="text-end">Subtotal Devuelto ($)</th>
                                </tr>
                            </thead>
                            <tbody id="tabla_renglones_body">
                                <!-- Se llena dinámicamente vía AJAX -->
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="total-box d-flex justify-content-between align-items-center mt-4 p-4">
                        <div>
                            <span class="text-muted fw-semibold d-block">Resumen Financiero</span>
                            <h4 class="mb-0 text-dark fw-bold">Total Nota de Crédito:</h4>
                        </div>
                        <h2 class="mb-0 text-success fw-bolder" id="total_nc_display">$ 0,00</h2>
                    </div>
                </div>

                <!-- BOTÓN DE EJECUCIÓN -->
                <div class="text-end mb-5">
                    <button type="submit" id="btn_procesar" class="btn btn-success btn-lg shadow-lg">
                        <i class="fa-solid fa-check-circle me-2"></i> Procesar Devolución y Emitir NC
                    </button>
                </div>
            </form>
        </div>

    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(document).ready(function() {
            function cargarFactura(nroFac) {
                if (!nroFac) return;

                Swal.fire({
                    title: 'Cargando factura...',
                    text: 'Consultando base de datos...',
                    allowOutsideClick: false,
                    didOpen: () => { Swal.showLoading(); }
                });

                $.ajax({
                    url: 'gestion_devoluciones_nc.php',
                    type: 'GET',
                    data: { buscar_factura: nroFac },
                    dataType: 'json',
                    success: function(response) {
                        Swal.close();
                        if (response.status === 'OK') {
                            let fac = response.factura;
                            let renglones = response.renglones;
                            
                            let montoFactura = parseFloat(response.monto_factura ?? fac.monto_original_factura ?? fac.total ?? 0);

                            $('#nro_factura_input').val(fac.nro_factura);
                            $('#hidden_nro_factura').val(fac.nro_factura);
                            $('#info_cliente').val(fac.cliente_nombre || 'Cliente ID: ' + fac.id_cliente);
                            $('#info_monto').val('$ ' + montoFactura.toLocaleString('es-VE', {minimumFractionDigits: 2, maximumFractionDigits: 2}));

                            if (fac.id_cliente) {
                                $('#btn_volver_pendientes').attr('href', 'buscar_facturas_pendientes.php?id_cliente=' + fac.id_cliente);
                            }

                            if (renglones.length === 0) {
                                Swal.fire('Aviso', 'La factura existe pero no tiene renglones registrados.', 'warning');
                            }

                            let html = '';
                            renglones.forEach(function(r) {
                                let precioRenglon = parseFloat(r.precio ?? r.precio_unitario) || 0;
                                let cantidadFacturada = parseInt(r.cantidad) || 0;
                                let codigoProd = r.codigo_producto || r.producto || 'N/D';
                                let nombreProd = r.producto_descripcion || 'Producto ID: ' + r.id_producto;

                                html += `<tr>
                                    <td><span class="badge-codigo">${codigoProd}</span></td>
                                    <td class="fw-medium">${nombreProd}</td>
                                    <td class="fw-bold text-secondary">$ ${precioRenglon.toLocaleString('es-VE', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                                    <td class="text-center"><span class="badge bg-light text-dark border fs-6 px-3 py-1">${cantidadFacturada}</span></td>
                                    <td class="text-center">
                                        <input type="number" name="items[${r.id_producto}]" class="form-control form-control-sm input-cant-dev fw-bold text-center shadow-sm" 
                                               min="0" max="${cantidadFacturada}" value="0" data-precio="${precioRenglon}" data-max="${cantidadFacturada}">
                                    </td>
                                    <td class="subtotal-item fw-bold text-primary text-end">$ 0,00</td>
                                </tr>`;
                            });

                            $('#tabla_renglones_body').html(html);
                            $('#contenedor_devolucion').fadeIn(400);
                        } else {
                            Swal.fire('Error', response.mensaje, 'error');
                            $('#contenedor_devolucion').fadeOut(200);
                        }
                    },
                    error: function(xhr, status, error) {
                        Swal.close();
                        console.error(xhr.responseText);
                        Swal.fire('Error', 'Error de conexión o respuesta inválida del servidor.', 'error');
                    }
                });
            }

            const urlParams = new URLSearchParams(window.location.search);
            const facturaUrl = urlParams.get('nro_factura');
            if (facturaUrl) {
                $('#nro_factura_input').val(facturaUrl);
                cargarFactura(facturaUrl);
            }

            $('#btn_buscar_factura, #nro_factura_input').on('click keypress', function(e) {
                if (e.type === 'keypress' && e.which !== 13) return;
                if (e.type === 'keypress') e.preventDefault();

                let nroFac = $('#nro_factura_input').val().trim();
                if (!nroFac) {
                    Swal.fire('Atención', 'Por favor ingrese un número de factura válido.', 'warning');
                    return;
                }
                cargarFactura(nroFac);
            });

            $(document).on('input', '.input-cant-dev', function() {
                let input = $(this);
                let max = parseInt(input.attr('max')) || 0;
                let val = parseInt(input.val()) || 0;

                if (val < 0) { input.val(0); val = 0; }
                if (val > max) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Cantidad excedida',
                        text: 'No puedes devolver más de la cantidad facturada (' + max + ').',
                        timer: 2000,
                        showConfirmButton: false
                    });
                    input.val(max);
                    val = max;
                }

                let precio = parseFloat(input.data('precio')) || 0;
                let subtotal = val * precio;
                input.closest('tr').find('.subtotal-item').text('$ ' + subtotal.toLocaleString('es-VE', {minimumFractionDigits: 2, maximumFractionDigits: 2}));

                calcularTotalNC();
            });

            function calcularTotalNC() {
                let total = 0;
                $('.input-cant-dev').each(function() {
                    let val = parseInt($(this).val()) || 0;
                    let precio = parseFloat($(this).data('precio')) || 0;
                    total += val * precio;
                });
                $('#total_nc_display').text('$ ' + total.toLocaleString('es-VE', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
            }

            $('#form_devolucion').on('submit', function(e) {
                e.preventDefault();

                let totalActualText = $('#total_nc_display').text().replace('$', '').replace(/\./g, '').replace(',', '.').trim();
                let totalActual = parseFloat(totalActualText) || 0;

                if (totalActual <= 0) {
                    Swal.fire('Atención', 'Debe seleccionar al menos un producto con cantidad mayor a 0 para generar la Nota de Crédito.', 'warning');
                    return;
                }

                Swal.fire({
                    title: '¿Confirmar Devolución?',
                    text: 'Se generará la Nota de Crédito, se ajustará la factura y se reingresará la mercancía al inventario.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, procesar',
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: '#16a34a',
                    cancelButtonColor: '#dc2626'
                }).then((result) => {
                    if (result.isConfirmed) {
                        Swal.fire({ title: 'Procesando...', text: 'Actualizando inventarios y generando NC...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });

                        $.ajax({
                            url: 'gestion_devoluciones_nc.php',
                            type: 'POST',
                            data: $('#form_devolucion').serialize(),
                            dataType: 'json',
                            success: function(response) {
                                Swal.close();
                                if (response.status === 'OK') {
                                    Swal.fire({
                                        icon: 'success',
                                        title: '¡Éxito!',
                                        html: `<b>${response.mensaje}</b><br><br>Nro Nota: <b>${response.nro_nota}</b><br>Monto NC: <b>$ ${response.monto_total_nc}</b>`,
                                        showCancelButton: true,
                                        confirmButtonText: '<i class="fa-solid fa-print me-1"></i> Ver / Imprimir NC',
                                        cancelButtonText: 'Cerrar',
                                        confirmButtonColor: '#2563eb',
                                        cancelButtonColor: '#64748b'
                                    }).then((resModal) => {
                                        if (resModal.isConfirmed) {
                                            window.open('ver_nota_credito.php?nro_nota=' + response.nro_nota, '_blank');
                                        }
                                        location.reload();
                                    });
                                } else {
                                    Swal.fire('Error', response.mensaje, 'error');
                                }
                            },
                            error: function(xhr) {
                                Swal.close();
                                console.error(xhr.responseText);
                                Swal.fire('Error', 'Ocurrió un error crítico al procesar la solicitud.', 'error');
                            }
                        });
                    }
                });
            });
        });
    </script>
</body>
</html>