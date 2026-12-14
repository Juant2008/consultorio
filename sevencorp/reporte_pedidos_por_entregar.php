<?php
session_start();
define("NRO_REGISTROS", 200);
require_once('coneccion/conexion.php'); // Asegúrate de que esta ruta sea correcta

// --- Validación de Sesión ---
if (!isset($_SESSION['usuario'])) {
    header("Location: error1.php");
    exit();
}

// --- Lógica de Obtención de Datos del Cliente (si aplica) ---
// Este bloque solo se ejecuta si se pasa un id_cliente en la URL.
// Se asume que es para pre-seleccionar o mostrar información de un cliente específico.
if (isset($_GET['id_cliente'])) {
    $id_cliente = $_GET['id_cliente'];
    $sql2 = 'SELECT *, zona FROM tab_clientes WHERE (id_cliente = :id_cliente)';
    $query2 = $pdo_conn->prepare($sql2);
    $query2->bindValue(':id_cliente', $id_cliente, PDO::PARAM_INT);
    $query2->execute();
    $results = $query2->fetchAll(PDO::FETCH_OBJ);

    if ($query2->rowCount() > 0) {
        foreach ($results as $result) {
            // Se almacenan los datos del cliente en sesión.
            $_SESSION['nombres'] = $result->nombres;
            $_SESSION['vendedor'] = $result->vendedor;
            $_SESSION['id_vendedor'] = $result->id_vendedor;
            $_SESSION['direccion'] = $result->direccion;
            $_SESSION['cedula'] = $result->cedula;
            $_SESSION['celular'] = $result->celular;
            $_SESSION['direcciongooglemap'] = $result->direcciongooglemap;
            $_SESSION['id_cliente'] = $result->id_cliente;
            $_SESSION['telefono'] = $result->telefono;
            $_SESSION['zona'] = $result->zona;
        }
    }
}

// --- Función para Formatear Fechas ---
function verfecha($vfecha) {
    $fch = explode("-", $vfecha);
    return $fch[2] . "-" . $fch[1] . "-" . $fch[0];
}

// --- Lógica de Búsqueda y Paginación ---
$search_keyword = '';
if (!empty($_POST['search']['keyword'])) {
    $search_keyword = $_POST['search']['keyword'];
}

$page = 1;
$start = 0;
if (!empty($_POST["page"])) {
    $page = $_POST["page"];
    $start = ($page - 1) * NRO_REGISTROS;
}

// SQL base para las facturas pendientes de entrega
$sql = 'SELECT * FROM tab_facturas WHERE (nro_factura LIKE :keyword OR fecha_reg LIKE :keyword OR total LIKE :keyword OR descuento LIKE :keyword OR total_desc LIKE :keyword) AND entregada = "NO" AND anulado = "no" AND vendedor <> "MANUEL FERRAZ" ORDER BY zona, nombres DESC';

// Actualización de direcciones de Google (considerar mover esto a un cron job o un evento, no en cada carga de página)
$sql_update_google_map = "UPDATE tab_facturas AS C INNER JOIN tab_clientes as v ON c.id_cliente = v.id_cliente SET c.direcciongoogle = v.direcciongooglemap";
$pdo_conn->query($sql_update_google_map);

// Preparación para la paginación
$pagination_statement = $pdo_conn->prepare($sql);
$pagination_statement->bindValue(':keyword', '%' . $search_keyword . '%', PDO::PARAM_STR);
$pagination_statement->execute();
$row_count = $pagination_statement->rowCount();

$per_page_html = '';
if (!empty($row_count)) {
    $per_page_html .= "<div class='pagination-controls'>";
    $page_count = ceil($row_count / NRO_REGISTROS);
    if ($page_count > 1) {
        for ($i = 1; $i <= $page_count; $i++) {
            if ($i == $page) {
                $per_page_html .= '<button type="submit" name="page" value="' . $i . '" class="page-button current">' . $i . '</button>';
            } else {
                $per_page_html .= '<button type="submit" name="page" value="' . $i . '" class="page-button">' . $i . '</button>';
            }
        }
    }
    $per_page_html .= "</div>";
}

// Consulta principal para los resultados de la página actual
$query = $sql . " LIMIT " . $start . "," . NRO_REGISTROS;
$pdo_statement = $pdo_conn->prepare($query);
$pdo_statement->bindValue(':keyword', '%' . $search_keyword . '%', PDO::PARAM_STR);
$pdo_statement->execute();
$resultados = $pdo_statement->fetchAll(PDO::FETCH_ASSOC);

// Actualizaciones de comisiones (considerar mover esto a un proceso de fondo si no es crítico para cada carga de página)
$sql3 = 'UPDATE tab_facturas a SET a.comision_cliente_nuevo = a.comision * 0.02 WHERE fecha_reg = (SELECT MIN(fecha_reg) FROM tab_facturas b WHERE a.id_cliente = b.id_cliente)';
$pdo_conn->prepare($sql3)->execute();

$sql4 = 'UPDATE tab_facturas a SET a.comision_por_despacho = ROUND(a.total_desc*0.02, 2) WHERE zona = "LA GUAIRA" OR ZONA = "HIGUEROTE"';
$pdo_conn->prepare($sql4)->execute();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>SevenCorp - Reporte de Despachos Pendientes</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/normalize/8.0.1/normalize.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" type="text/css" href="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.4/jquery-confirm.min.css"/>
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.4/jquery-confirm.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="shortcut icon" href="imagen/avatar.png" />

    <style>
        /* Variables CSS para facilitar el cambio de tema */
        :root {
            --primary-color: #007bff; /* Azul vibrante */
            --primary-dark: #0056b3;
            --secondary-color: #6c757d; /* Gris para botones secundarios */
            --accent-color: #28a745; /* Verde para éxito/entregado */
            --warning-color: #ffc107; /* Amarillo para pendiente */
            --danger-color: #dc3545; /* Rojo para anulado/error */
            --text-color-dark: #333;
            --text-color-light: #fff;
            --bg-light: #f8f9fa;
            --bg-white: #ffffff;
            --border-color: #e9ecef;
            --shadow-light: 0 4px 12px rgba(0, 0, 0, 0.06);
            --shadow-hover: 0 6px 18px rgba(0, 0, 0, 0.1);
        }

        body {
            font-family: 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background-color: var(--bg-light);
            color: var(--text-color-dark);
            line-height: 1.6;
            margin: 0;
            padding: 25px;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        .container {
            max-width: 1300px;
            margin: 0 auto;
            background-color: var(--bg-white);
            padding: 35px;
            border-radius: 12px;
            box-shadow: var(--shadow-light);
        }

        /* Header y Navegación */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 25px;
            border-bottom: 1px solid var(--border-color);
        }

        .header img {
            max-width: 200px;
            height: auto;
            margin-right: 20px;
        }

        .header h1 {
            font-size: 2.5em;
            color: var(--primary-color);
            margin: 0;
            flex-grow: 1;
            text-align: center;
            font-weight: 700;
        }

        .nav-links {
            text-align: center;
            margin-top: 25px;
            margin-bottom: 30px;
            display: flex;
            justify-content: center;
            gap: 15px; /* Espacio entre botones */
        }

        .nav-links a {
            background-color: var(--secondary-color);
            color: var(--text-color-light);
            padding: 12px 25px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            transition: background-color 0.3s ease, transform 0.2s ease;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        }

        .nav-links a:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0,0,0,0.15);
        }

        /* Búsqueda y Paginación */
        .search-form {
            display: flex;
            justify-content: center; /* Centrar el formulario de búsqueda */
            gap: 10px; /* Espacio entre el input y el botón */
            margin-bottom: 30px;
            flex-wrap: wrap; /* Permitir que los elementos se envuelvan en pantallas pequeñas */
        }

        .search-form input[type="text"] {
            padding: 12px 18px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            font-size: 1em;
            width: 350px; /* Ancho fijo para el input */
            max-width: 100%; /* Asegurar que no se desborde */
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }

        .search-form input[type="text"]:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.25);
            outline: none;
        }

        .search-button {
            background-color: var(--primary-color);
            color: var(--text-color-light);
            padding: 12px 25px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: background-color 0.3s ease, transform 0.2s ease;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        }

        .search-button:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
        }

        .pagination-controls {
            text-align: center;
            margin: 35px 0;
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 8px; /* Espacio entre botones de paginación */
        }

        .page-button {
            background-color: var(--secondary-color);
            color: var(--text-color-light);
            padding: 10px 18px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 500;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }

        .page-button:hover {
            background-color: var(--primary-dark);
            transform: translateY(-1px);
        }

        .page-button.current {
            background-color: var(--primary-color);
            font-weight: 700;
            box-shadow: 0 2px 6px rgba(0, 123, 255, 0.3);
        }

        /* Grid de Órdenes (Cards) */
        .order-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 25px;
            padding: 10px 0;
        }

        .order-card {
            background-color: var(--bg-white);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            box-shadow: var(--shadow-light);
            padding: 20px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            overflow: hidden; /* Asegura que no haya desbordamiento si el contenido es grande */
        }

        .order-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-hover);
        }

        .card-header {
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
        }

        .card-header h3 {
            margin: 0;
            font-size: 1.5em;
            color: var(--primary-color);
            font-weight: 600;
            flex-grow: 1;
        }

        .card-header .status-badge {
            font-size: 0.9em;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 600;
            text-transform: uppercase;
            color: var(--text-color-light);
        }

        .status-badge.pending { background-color: var(--warning-color); color: var(--text-color-dark); }
        .status-badge.delivered { background-color: var(--accent-color); }
        .status-badge.cancelled { background-color: var(--danger-color); }
        .status-badge.photo-missing { background-color: var(--secondary-color); }


        .card-body {
            flex-grow: 1;
            margin-bottom: 15px;
        }

        .card-body p {
            margin: 8px 0;
            font-size: 0.95em;
            color: var(--text-color-dark);
            display: flex;
            align-items: center;
            gap: 8px; /* Espacio entre ícono y texto */
        }

        .card-body p strong {
            color: var(--text-color-dark);
            font-weight: 600;
        }

        .card-body i {
            color: var(--primary-color);
            font-size: 1.1em;
        }

        .card-footer {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-footer .action-button {
            background-color: var(--primary-color);
            color: var(--text-color-light);
            padding: 10px 18px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 500;
            text-decoration: none;
            transition: background-color 0.3s ease, transform 0.2s ease;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .card-footer .action-button.anular {
            background-color: var(--danger-color);
        }

        .card-footer .action-button:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
        }
        .card-footer .action-button.anular:hover {
             background-color: #c82333; /* Darker red */
        }


        .no-results {
            text-align: center;
            padding: 40px;
            font-size: 1.2em;
            color: var(--secondary-color);
        }

        /* Media Queries para Responsividad */
        @media (max-width: 992px) {
            .container {
                padding: 25px;
            }
            .header h1 {
                font-size: 2em;
            }
            .order-grid {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                text-align: center;
                gap: 15px;
            }
            .header img {
                margin-right: 0;
            }
            .nav-links {
                flex-direction: column;
                gap: 10px;
            }
            .search-form {
                flex-direction: column;
                align-items: center;
                gap: 15px;
            }
            .search-form input[type="text"] {
                width: 90%;
            }
            .search-button {
                width: 90%;
            }
            .order-grid {
                grid-template-columns: 1fr; /* Una columna en móviles */
                gap: 20px;
            }
            .card-header h3 {
                font-size: 1.3em;
            }
            .card-body p {
                font-size: 0.9em;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 15px;
            }
            .container {
                padding: 15px;
            }
            .header h1 {
                font-size: 1.8em;
            }
            .nav-links a, .search-button, .page-button, .action-button {
                padding: 10px 20px;
                font-size: 0.9em;
            }
        }

        /* Estilos de Impresión */
        @media print {
            .header, .nav-links, .search-form, .pagination-controls, .card-footer .action-button {
                display: none !important;
            }
            body {
                background-color: #fff;
                padding: 0;
            }
            .container {
                box-shadow: none;
                border-radius: 0;
                padding: 0;
                width: 100%;
                max-width: none;
            }
            .order-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            .order-card {
                border: 1px solid #ddd;
                box-shadow: none;
                page-break-inside: avoid;
                margin-bottom: 15px;
            }
            .card-header, .card-footer {
                border-color: #eee;
            }
        }
    </style>

    <script>
        // Función para imprimir la página
        function printe() {
            window.print();
        }

        // JavaScript para mensajes de confirmación con jQuery-Confirm
        $(document).ready(function() {
            <?php if (isset($_SESSION['factura_guardada']) && $_SESSION['factura_guardada'] == "si") : ?>
                $.confirm({
                    title: 'Mensaje',
                    content: '<span style="color:var(--accent-color)">Datos guardados con éxito.</span>',
                    type: 'green',
                    icon: 'fas fa-check-circle',
                    autoClose: 'Cerrar|3000',
                    buttons: { Cerrar: function () {} }
                });
                <?php unset($_SESSION['factura_guardada']); unset($_SESSION['descuento']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['factura_anulada']) && $_SESSION['factura_anulada'] == "si") : ?>
                $.confirm({
                    title: 'Mensaje',
                    content: '<span style="color:var(--accent-color)">Factura anulada con éxito.</span>',
                    type: 'green',
                    icon: 'fas fa-check-circle',
                    autoClose: 'Cerrar|3000',
                    buttons: { Cerrar: function () {} }
                });
                <?php unset($_SESSION['factura_anulada']); ?>
            <?php endif; ?>
        });

        // Confirmación para anular factura
        function Validar4(id_factura, nro_factura, id_vendedor) {
            $.confirm({
                title: 'Confirmación',
                content: '¿Confirma en anular <br/> la factura Nro. <strong>' + nro_factura + '</strong>?',
                type: 'red',
                icon: 'fas fa-exclamation-triangle',
                buttons: {
                    confirmar: {
                        text: 'Sí, Anular',
                        btnClass: 'btn-danger',
                        action: function() {
                            window.location.href = "anular_factura_validar.php?id_factura=" + id_factura + "&id_vendedor=" + id_vendedor;
                        }
                    },
                    cancelar: {
                        text: 'Cancelar',
                        btnClass: 'btn-secondary',
                        action: function() {}
                    }
                }
            });
        }
    </script>
</head>
<body>
    <div class="container">
        <div class="header">
            <img src='imagen/imgvenezon1.png' alt='Logo SevenCorp'>
            <h1>Reporte de Despachos Pendientes</h1>
        </div>

        <div class="nav-links">
            <a href="panel.php"><i class="fas fa-home"></i> Menú Principal</a>
            <a href="despacho.php"><i class="fas fa-arrow-alt-circle-left"></i> Volver a Despachos</a>
            <a href="#" onclick="printe()"><i class="fas fa-print"></i> Imprimir Reporte</a>
        </div>

        <form name='frmSearch' action='' method='post' class="search-form">
            <input type='text' name='search[keyword]' value="<?php echo htmlspecialchars($search_keyword); ?>" id='keyword' placeholder="Buscar Nro. Nota, Fecha, Cliente..." maxlength='50'>
            <button type="submit" class="search-button"><i class="fas fa-search"></i> Buscar</button>
        </form>

        <?php echo $per_page_html; // Controles de paginación ?>

        <div class="order-grid">
            <?php if (!empty($resultados)) : ?>
                <?php foreach ($resultados as $row) :
                    $fecha_reg_formatted = verfecha($row['fecha_reg']);
                    $nombre_vendedor = $row['vendedor'];

                    // Determinar estado de entrega y clase CSS
                    $delivery_status_text = 'Desconocido';
                    $status_badge_class = 'status-badge';

                    if ($row['anulado'] == 'si') {
                        $delivery_status_text = 'Anulado';
                        $status_badge_class .= ' cancelled';
                    } elseif ($row['entregada'] == 'NO') {
                        $delivery_status_text = 'Pendiente';
                        $status_badge_class .= ' pending';
                    } else { // Si 'entregada' es 'SI' y no está anulado
                        $delivery_status_text = 'Entregado';
                        $status_badge_class .= ' delivered';
                    }

                    // Estado de la foto del cliente
                    $ruta_imagen = 'imagen/' . $row['cedula'] . '.jpg';
                    $foto_status_text = file_exists($ruta_imagen) ? "Foto OK" : "FALTA FOTO";
                    $photo_status_badge_class = 'status-badge ' . (file_exists($ruta_imagen) ? 'delivered' : 'photo-missing'); // Reutilizando clases para colores
                ?>
                    <div class="order-card">
                        <div class="card-header">
                            <h3>Nota Nro. <?php echo htmlspecialchars($row['nro_factura']); ?></h3>
                            <span class="<?php echo $status_badge_class; ?>"><?php echo htmlspecialchars($delivery_status_text); ?></span>
                        </div>
                        <div class="card-body">
                            <p><i class="fas fa-user"></i> <strong>Cliente:</strong> <?php echo htmlspecialchars($row['nombres']); ?></p>
                            <p><i class="fas fa-map-marker-alt"></i> <strong>Dirección:</strong> <?php echo htmlspecialchars($row['direccion']); ?></p>
                            <p><i class="fas fa-mobile-alt"></i> <strong>Celular:</strong> <?php echo htmlspecialchars($row['celular']); ?></p>
                            <p><i class="fas fa-globe"></i> <strong>Zona:</strong> <?php echo htmlspecialchars($row['zona']); ?></p>
                            <p><i class="fas fa-calendar-alt"></i> <strong>Fecha Reg.:</strong> <?php echo htmlspecialchars($fecha_reg_formatted); ?></p>
                            <p><i class="fas fa-hand-holding-usd"></i> <strong>Total Factura:</strong> $<?php echo number_format($row['total_desc'], 2, ',', '.'); ?></p>
                            <p><i class="fas fa-camera"></i> <strong>Firma Sello Cliente:</strong> <span class="<?php echo $photo_status_badge_class; ?>"><?php echo htmlspecialchars($foto_status_text); ?></span></p>
                        </div>
                        <div class="card-footer">
                            <?php if ($row['anulado'] == 'no' && isset($_SESSION['usuario_rol']) && $_SESSION['usuario_rol'] == 'admin') : // Solo si no está anulado y el usuario es admin
                            // Considera si "Anular" debe estar en el reporte de despachos o en un módulo de gestión de órdenes.
                            // Por ahora, lo mantenemos visible pero con condición.
                            ?>
                                <button class="action-button anular" onclick="Validar4('<?php echo $row['id_factura']; ?>', '<?php echo $row['nro_factura']; ?>', '<?php echo $row['id_vendedor']; ?>')"><i class="fas fa-ban"></i> Anular</button>
                            <?php endif; ?>
                            <a href="view_order_details.php?id=<?php echo htmlspecialchars($row['id_factura']); ?>" class="action-button"><i class="fas fa-info-circle"></i> Ver Detalles</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else : ?>
                <div class="no-results">
                    <i class="fas fa-box-open" style="font-size: 3em; margin-bottom: 15px;"></i>
                    <p>No se encontraron pedidos pendientes de entrega que coincidan con los criterios de búsqueda.</p>
                </div>
            <?php endif; ?>
        </div>

        <?php echo $per_page_html; // Controles de paginación al final también ?>

    </div>

</body>
</html>