<?php
/**
 * MÓDULO DE REVERSIÓN DE DEVOLUCIONES / NOTAS DE CRÉDITO
 * Sistema ERP / ONE4CARS
 */

ob_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Conexión exacta PDO solicitada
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
// 1. PROCESAMIENTO AJAX / POST (EJECUTAR REVERSIÓN)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'procesar_reversion') {
    while (ob_get_level()) { ob_end_clean(); }
    header('Content-Type: application/json; charset=utf-8');
    
    $nro_nota = trim($_POST['nro_nota'] ?? '');
    $items_raw = $_POST['items'] ?? []; // Array de [id_producto => cantidad_a_reversar]

    if (empty($nro_nota)) {
        echo json_encode(['status' => 'ERROR', 'mensaje' => 'El número de Nota de Crédito es obligatorio.']);
        exit;
    }

    try {
        $pdo_conn->beginTransaction();

        // Consultar cabecera de la Nota de Crédito
        $stmt_nc = $pdo_conn->prepare("SELECT * FROM tab_notas_credito WHERE nro_nota = ? FOR UPDATE");
        $stmt_nc->execute([$nro_nota]);
        $nc = $stmt_nc->fetch(PDO::FETCH_ASSOC);

        if (!$nc) {
            throw new Exception("La Nota de Crédito N° $nro_nota no existe en el sistema.");
        }

        $nro_factura = $nc['nro_factura'];
        
        // Consultar factura original asociada usando la columna 'total'
        $stmt_fac = $pdo_conn->prepare("SELECT * FROM tab_facturas WHERE nro_factura = ? FOR UPDATE");
        $stmt_fac->execute([$nro_factura]);
        $factura = $stmt_fac->fetch(PDO::FETCH_ASSOC);

        if (!$factura) {
            throw new Exception("La factura asociada N° $nro_factura no fue encontrada.");
        }

        $monto_factura_actual = (float)$factura['total'];
        $monto_nc_original = (float)$nc['monto_total'];

        $monto_a_reintegrar_deuda = 0.00;
        $items_procesados = 0;

        foreach ($items_raw as $id_producto => $cant_rev) {
            $id_prod = (int)$id_producto;
            $cantidad_reversar = (int)$cant_rev;

            if ($cantidad_reversar <= 0) continue;

            // Consultar renglón de la Nota de Crédito
            $stmt_nc_reng = $pdo_conn->prepare("SELECT * FROM tab_notas_credito_reng WHERE id_nota = ? AND id_producto = ?");
            $stmt_nc_reng->execute([$nc['id_nota'], $id_prod]);
            $renglon_nc = $stmt_nc_reng->fetch(PDO::FETCH_ASSOC);

            if (!$renglon_nc) {
                throw new Exception("El producto ID $id_prod no forma parte de esta Nota de Crédito.");
            }

            $cantidad_en_nc = (int)$renglon_nc['cantidad'];
            $precio_unitario = (float)$renglon_nc['precio_unitario'];

            if ($cantidad_reversar > $cantidad_en_nc) {
                throw new Exception("La cantidad a reversar ($cantidad_reversar) supera la cantidad devuelta originalmente ($cantidad_en_nc).");
            }

            $subtotal_reversado = $cantidad_reversar * $precio_unitario;
            $monto_a_reintegrar_deuda += $subtotal_reversado;
            $items_procesados++;

            // A. RESTAURAR INVENTARIO (Descontar usando cantidad_existencia)
            $columna_stock = 'cantidad_existencia';
            
            // Verificar stock suficiente antes de restar
            $stmt_check_stock = $pdo_conn->prepare("SELECT $columna_stock FROM tab_productos WHERE id_producto = ? FOR UPDATE");
            $stmt_check_stock->execute([$id_prod]);
            $prod_stock = $stmt_check_stock->fetch(PDO::FETCH_ASSOC);
            
            if (!$prod_stock || (int)$prod_stock[$columna_stock] < $cantidad_reversar) {
                throw new Exception("No hay suficiente stock físico para reversar el producto ID $id_prod (Stock actual menor a lo que se quiere retirar).");
            }

            $stmt_stock_upd = $pdo_conn->prepare("UPDATE tab_productos SET $columna_stock = $columna_stock - ? WHERE id_producto = ?");
            $stmt_stock_upd->execute([$cantidad_reversar, $id_prod]);

            // B. ACTUALIZAR O ELIMINAR RENGLÓN DE NC (Usando id_renglon)
            if ($cantidad_reversar === $cantidad_en_nc) {
                $stmt_del_reng = $pdo_conn->prepare("DELETE FROM tab_notas_credito_reng WHERE id_renglon = ?");
                $stmt_del_reng->execute([$renglon_nc['id_renglon']]);
            } else {
                $nueva_cantidad_nc = $cantidad_en_nc - $cantidad_reversar;
                $nuevo_subtotal_nc = $nueva_cantidad_nc * $precio_unitario;
                
                $stmt_upd_reng = $pdo_conn->prepare("UPDATE tab_notas_credito_reng SET cantidad = ?, monto_total = ? WHERE id_renglon = ?");
                $stmt_upd_reng->execute([$nueva_cantidad_nc, $nuevo_subtotal_nc, $renglon_nc['id_renglon']]);
            }
        }

        if ($items_procesados === 0) {
            throw new Exception("Debe seleccionar al menos un producto y una cantidad mayor a cero para reversar.");
        }

        // C. ACTUALIZAR MONTO TOTAL DE LA NOTA DE CRÉDITO
        $nuevo_monto_nc = $monto_nc_original - $monto_a_reintegrar_deuda;
        if ($nuevo_monto_nc <= 0) {
            $stmt_del_nc = $pdo_conn->prepare("DELETE FROM tab_notas_credito WHERE id_nota = ?");
            $stmt_del_nc->execute([$nc['id_nota']]);
        } else {
            $stmt_upd_nc_total = $pdo_conn->prepare("UPDATE tab_notas_credito SET monto_total = ? WHERE id_nota = ?");
            $stmt_upd_nc_total->execute([$nuevo_monto_nc, $nc['id_nota']]);
        }

        // D. VOLVER A SUMAR EL MONTO A LA FACTURA ORIGINAL USANDO 'total'
        $nuevo_monto_factura = $monto_factura_actual + $monto_a_reintegrar_deuda;
        $stmt_upd_fac = $pdo_conn->prepare("UPDATE tab_facturas SET total = ? WHERE nro_factura = ?");
        $stmt_upd_fac->execute([$nuevo_monto_factura, $nro_factura]);

        $pdo_conn->commit();

        echo json_encode([
            'status' => 'OK',
            'mensaje' => '¡Reversión procesada con éxito! Se restauró el inventario y se ajustó la factura.',
            'monto_reintegrado' => number_format($monto_a_reintegrar_deuda, 2, ',', '.'),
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
// 2. CONSULTA AJAX PARA CARGAR DATOS DE LA NOTA DE CRÉDITO
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['buscar_nc'])) {
    while (ob_get_level()) { ob_end_clean(); }
    header('Content-Type: application/json; charset=utf-8');
    $nro_nota = trim($_GET['buscar_nc']);

    try {
        $stmt = $pdo_conn->prepare("SELECT nc.*, c.nombres as cliente_nombre FROM tab_notas_credito nc LEFT JOIN tab_clientes c ON nc.id_cliente = c.id_cliente WHERE nc.nro_nota = ?");
        $stmt->execute([$nro_nota]);
        $nc = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$nc) {
            echo json_encode(['status' => 'ERROR', 'mensaje' => "La Nota de Crédito N° $nro_nota no fue encontrada."]);
            exit;
        }

        $stmt_reng = $pdo_conn->prepare("
            SELECT r.*, p.descripcion as producto_descripcion 
            FROM tab_notas_credito_reng r 
            LEFT JOIN tab_productos p ON r.id_producto = p.id_producto 
            WHERE r.id_nota = ?
        ");
        $stmt_reng->execute([$nc['id_nota']]);
        $renglones = $stmt_reng->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'status' => 'OK',
            'nc' => $nc,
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
    <title>Reversión de Devoluciones y Notas de Crédito - ONE4CARS</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .navbar { box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .card { border-radius: 12px; border: none; box-shadow: 0 4px 12px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .table-responsive { max-height: 500px; }
        .table th { background-color: #343a40; color: white; position: sticky; top: 0; z-index: 1; }
    </style>
</head>
<body>

    <nav class="navbar navbar-dark bg-dark">
        <div class="container-fluid px-4">
            <span class="navbar-brand mb-0 h1"><i class="fa-solid fa-car-rear text-danger me-2"></i>ONE4CARS <span class="text-muted fs-6">| Reversión de Notas de Crédito</span></span>
            <a href="gestion_devoluciones_nc.php" class="btn btn-outline-light btn-sm"><i class="fa-solid fa-arrow-left me-1"></i> Ir a Devoluciones</a>
        </div>
    </nav>

    <div class="container my-4">
        
        <!-- BUSCADOR DE NOTA DE CRÉDITO -->
        <div class="card p-4">
            <h5 class="mb-3 text-secondary fw-bold"><i class="fa-solid fa-file-arrow-down me-2 text-warning"></i>1. Buscar Nota de Crédito a Reversar</h5>
            <div class="row g-3 align-items-center">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="fa-solid fa-hashtag text-muted"></i></span>
                        <input type="text" id="nro_nc_input" class="form-control" placeholder="Ej: NC-000001" autocomplete="off">
                    </div>
                </div>
                <div class="col-md-3">
                    <button type="button" id="btn_buscar_nc" class="btn btn-warning w-100 fw-bold text-dark"><i class="fa-solid fa-magnifying-glass me-1"></i> Cargar NC</button>
                </div>
            </div>
        </div>

        <!-- CONTENEDOR DE FORMULARIO DE REVERSIÓN -->
        <div id="contenedor_reversion" style="display: none;">
            <form id="form_reversion">
                <input type="hidden" name="accion" value="procesar_reversion">
                <input type="hidden" name="nro_nota" id="hidden_nro_nota">

                <!-- DATOS GENERALES -->
                <div class="card p-4">
                    <h5 class="mb-3 text-secondary fw-bold"><i class="fa-solid fa-circle-info me-2 text-warning"></i>2. Información de la Nota de Crédito</h5>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold text-muted small">CLIENTE:</label>
                            <input type="text" id="info_cliente" class="form-control bg-light fw-bold" readonly>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold text-muted small">FACTURA AFECTADA:</label>
                            <input type="text" id="info_factura" class="form-control bg-light fw-bold" readonly>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold text-muted small">ALMACÉN DE ORIGEN:</label>
                            <input type="text" id="info_almacen" class="form-control bg-light fw-bold text-danger" readonly>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold text-muted small">MOTIVO ORIGINAL:</label>
                            <input type="text" id="info_motivo" class="form-control bg-light" readonly>
                        </div>
                    </div>
                </div>

                <!-- TABLA DE ÍTEMS DEVUELTOS -->
                <div class="card p-4">
                    <h5 class="mb-3 text-secondary fw-bold"><i class="fa-solid fa-boxes-stacked me-2 text-warning"></i>3. Seleccionar Productos a Reversar (Restaurar Deuda / Retirar Stock)</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle border">
                            <thead>
                                <tr>
                                    <th>ID Producto</th>
                                    <th>Descripción Producto</th>
                                    <th>Precio Unit. ($)</th>
                                    <th>Cant. Devuelta Origin.</th>
                                    <th style="width: 160px;">Cant. a Reversar</th>
                                    <th>Subtotal Reversado ($)</th>
                                </tr>
                            </thead>
                            <tbody id="tabla_renglones_reversion">
                                <!-- Dinámico vía AJAX -->
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center mt-3 p-3 bg-light rounded border">
                        <h4 class="mb-0 text-dark fw-bold">Total Reintegrado a la Factura:</h4>
                        <h2 class="mb-0 text-warning fw-bold text-dark" id="total_reversion_display">$ 0,00</h2>
                    </div>
                </div>

                <!-- BOTÓN DE EJECUCIÓN -->
                <div class="text-end mb-5">
                    <button type="submit" id="btn_procesar_reversion" class="btn btn-warning btn-lg px-5 shadow fw-bold text-dark"><i class="fa-solid fa-rotate-left me-2"></i> Procesar Reversión</button>
                </div>
            </form>
        </div>

    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(document).ready(function() {
            function cargarNC(nroNota) {
                if (!nroNota) return;

                Swal.fire({
                    title: 'Buscando Nota de Crédito...',
                    allowOutsideClick: false,
                    didOpen: () => { Swal.showLoading(); }
                });

                $.ajax({
                    url: 'reversar_devolucion_nc.php',
                    type: 'GET',
                    data: { buscar_nc: nroNota },
                    dataType: 'json',
                    success: function(response) {
                        Swal.close();
                        if (response.status === 'OK') {
                            let nc = response.nc;
                            let renglones = response.renglones;

                            $('#nro_nc_input').val(nc.nro_nota);
                            $('#hidden_nro_nota').val(nc.nro_nota);
                            $('#info_cliente').val(nc.cliente_nombre || 'Cliente ID: ' + nc.id_cliente);
                            $('#info_factura').val('Factura N°: ' + nc.nro_factura);
                            $('#info_almacen').val('Almacén ' + (nc.almacen_destino ? nc.almacen_destino.toUpperCase() : 'GENERAL'));
                            $('#info_motivo').val(nc.motivo || 'Sin motivo especificado');

                            if (renglones.length === 0) {
                                Swal.fire('Aviso', 'Esta Nota de Crédito no tiene renglones activos.', 'warning');
                            }

                            let html = '';
                            renglones.forEach(function(r) {
                                let precioRenglon = parseFloat(r.precio_unitario) || 0;
                                let cantidadOriginal = parseInt(r.cantidad) || 0;
                                let nombreProd = r.producto_descripcion || 'Producto ID: ' + r.id_producto;

                                html += `<tr>
                                    <td><strong class="text-dark">ID: ${r.id_producto}</strong></td>
                                    <td>${nombreProd}</td>
                                    <td class="fw-bold text-secondary">$ ${precioRenglon.toLocaleString('es-VE', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                                    <td><span class="badge bg-secondary fs-6">${cantidadOriginal}</span></td>
                                    <td>
                                        <input type="number" name="items[${r.id_producto}]" class="form-control form-control-sm input-cant-rev fw-bold text-center" 
                                               min="0" max="${cantidadOriginal}" value="0" data-precio="${precioRenglon}" data-max="${cantidadOriginal}">
                                    </td>
                                    <td class="subtotal-item-rev fw-bold text-dark">$ 0,00</td>
                                </tr>`;
                            });

                            $('#tabla_renglones_reversion').html(html);
                            $('#contenedor_reversion').fadeIn();
                        } else {
                            Swal.fire('Error', response.mensaje, 'error');
                            $('#contenedor_reversion').fadeOut();
                        }
                    },
                    error: function(xhr) {
                        Swal.close();
                        console.error(xhr.responseText);
                        Swal.fire('Error', 'Error de conexión con el servidor.', 'error');
                    }
                });
            }

            // Capturar por URL si se pasa ?nro_nota=...
            const urlParams = new URLSearchParams(window.location.search);
            const ncUrl = urlParams.get('nro_nota');
            if (ncUrl) {
                $('#nro_nc_input').val(ncUrl);
                cargarNC(ncUrl);
            }

            // Buscar mediante botón o Enter
            $('#btn_buscar_nc, #nro_nc_input').on('click keypress', function(e) {
                if (e.type === 'keypress' && e.which !== 13) return;
                if (e.type === 'keypress') e.preventDefault();

                let nroNota = $('#nro_nc_input').val().trim();
                if (!nroNota) {
                    Swal.fire('Atención', 'Ingrese un número de Nota de Crédito válido.', 'warning');
                    return;
                }
                cargarNC(nroNota);
            });

            // Cálculo en tiempo real
            $(document).on('input', '.input-cant-rev', function() {
                let input = $(this);
                let max = parseInt(input.attr('max')) || 0;
                let val = parseInt(input.val()) || 0;

                if (val < 0) { input.val(0); val = 0; }
                if (val > max) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Cantidad excedida',
                        text: 'No puedes reversar más de lo que se devolvió originalmente (' + max + ').',
                        timer: 2000,
                        showConfirmButton: false
                    });
                    input.val(max);
                    val = max;
                }

                let precio = parseFloat(input.data('precio')) || 0;
                let subtotal = val * precio;
                input.closest('tr').find('.subtotal-item-rev').text('$ ' + subtotal.toLocaleString('es-VE', {minimumFractionDigits: 2, maximumFractionDigits: 2}));

                calcularTotalReversion();
            });

            function calcularTotalReversion() {
                let total = 0;
                $('.input-cant-rev').each(function() {
                    let val = parseInt($(this).val()) || 0;
                    let precio = parseFloat($(this).data('precio')) || 0;
                    total += val * precio;
                });
                $('#total_reversion_display').text('$ ' + total.toLocaleString('es-VE', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
            }

            // Enviar formulario de reversión
            $('#form_reversion').on('submit', function(e) {
                e.preventDefault();

                let totalActualText = $('#total_reversion_display').text().replace('$', '').replace(/\./g, '').replace(',', '.').trim();
                let totalActual = parseFloat(totalActualText) || 0;

                if (totalActual <= 0) {
                    Swal.fire('Atención', 'Debe seleccionar al menos un producto con cantidad mayor a 0 para procesar la reversión.', 'warning');
                    return;
                }

                Swal.fire({
                    title: '¿Confirmar Reversión?',
                    text: 'Se retirará la mercancía del inventario, se disminuirá/anulará la Nota de Crédito y se sumará de nuevo el monto a la factura original del cliente.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, procesar reversión',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        Swal.fire({ title: 'Procesando reversión...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });

                        $.ajax({
                            url: 'reversar_devolucion_nc.php',
                            type: 'POST',
                            data: $('#form_reversion').serialize(),
                            dataType: 'json',
                            success: function(response) {
                                Swal.close();
                                if (response.status === 'OK') {
                                    Swal.fire({
                                        icon: 'success',
                                        title: '¡Reversión Exitosa!',
                                        html: `<b>${response.mensaje}</b><br>Monto reintegrado a factura: <b>$ ${response.monto_reintegrado}</b><br>Nuevo saldo factura: <b>$ ${response.nuevo_monto_factura}</b>`,
                                        confirmButtonText: 'Aceptar'
                                    }).then(() => {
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