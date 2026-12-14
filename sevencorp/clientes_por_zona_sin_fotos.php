<?php
session_start();
define("NRO_REGISTROS", 200);
require_once('coneccion/conexion.php'); // Asegúrate de que esta ruta sea correcta para tu configuración

// Si se cerró la sesión por otro lado
if (!isset($_SESSION['usuario'])) {
    header("Location:error1.php");
    exit();
}

if (isset($_GET['id_cliente'])) {
    $id_cliente = $_GET['id_cliente'];

    $sql_cliente = 'SELECT nombres, apellidos, vendedor, id_vendedor, direccion, cedula, celular, direcciongooglemap, id_cliente, telefono, zona FROM tab_clientes WHERE id_cliente = :id_cliente ';
    $query_cliente = $pdo_conn->prepare($sql_cliente);
    $query_cliente->bindParam(':id_cliente', $id_cliente, PDO::PARAM_INT);
    $query_cliente->execute();
    $result_cliente = $query_cliente->fetch(PDO::FETCH_OBJ);

    if ($result_cliente) {
        $_SESSION['nombres'] = $result_cliente->nombres;
        $_SESSION['nombre'] = $result_cliente->vendedor;
        $_SESSION['vendedor'] = $result_cliente->vendedor;
        $_SESSION['id_vendedor'] = $result_cliente->id_vendedor;
        $_SESSION['direccion'] = $result_cliente->direccion;
        $_SESSION['cedula'] = $result_cliente->cedula;
        $_SESSION['celular'] = $result_cliente->celular;
        $_SESSION['direcciongooglemap'] = $result_cliente->direcciongooglemap;
        $_SESSION['id_cliente'] = $result_cliente->id_cliente;
        $_SESSION['telefono'] = $result_cliente->telefono;
        $_SESSION['zona'] = $result_cliente->zona;
        $nombre = $result_cliente->vendedor;
        $zona = $result_cliente->zona;
        $direccion = $_SESSION['direccion'];
        $cedula = $result_cliente->cedula;
    }
}

function verfecha($vfecha) {
    $fch = explode("-", $vfecha);
    return $fch[2] . "-" . $fch[1] . "-" . $fch[0];
}

$search_keyword = isset($_POST['search']['keyword']) ? $_POST['search']['keyword'] : '';
$punto_cardinal_filtro = isset($_POST['punto_cardinal']) ? $_POST['punto_cardinal'] : '';
$page = isset($_POST["page"]) ? $_POST["page"] : 1;
$start = ($page - 1) * NRO_REGISTROS;
$limit = " LIMIT " . $start . ", " . NRO_REGISTROS;

// Update direcciongoogle in tab_facturas
$sql_update_google = "UPDATE tab_facturas AS C INNER JOIN tab_clientes as v ON c.id_cliente = v.id_cliente SET c.direcciongoogle = v.direcciongooglemap";
$pdo_conn->query($sql_update_google);

// Fetch facturas pendientes de entrega (SevenCorp)
$where_seven = 'WHERE (c.nombres LIKE :keyword OR c.direccion LIKE :keyword OR c.cedula LIKE :keyword OR c.celular LIKE :keyword)'; // Puedes añadir más columnas de tab_clientes aquí si lo deseas
if (!empty($punto_cardinal_filtro)) {
    $where_seven .= ' AND z.punto_cardinal = :punto_cardinal';
}

// Consulta modificada para "Pedidos por Entregar - SevenCorp"
// Ahora selecciona directamente de tab_clientes y se une a tab_zonas
// NOTA: Esta sección ahora listará CLIENTES, no facturas pendientes de entrega.
// Si deseas seguir listando facturas pendientes, no uses esta modificación aquí.
$sql_seven = 'SELECT c.id_cliente, c.nombres, c.direccion, c.celular, c.zona, c.cedula FROM tab_clientes c INNER JOIN tab_zonas z ON c.zona = z.zona ' . $where_seven . ' ORDER BY c.direccion ASC ' . $limit;
$stmt_seven = $pdo_conn->prepare($sql_seven);
$stmt_seven->bindValue(':keyword', '%' . $search_keyword . '%', PDO::PARAM_STR);
if (!empty($punto_cardinal_filtro)) {
    $stmt_seven->bindParam(':punto_cardinal', $punto_cardinal_filtro, PDO::PARAM_STR);
}
$stmt_seven->execute();
$resultados_seven = $stmt_seven->fetchAll();

// Paginación para esta sección (ahora de clientes)
$sql_count_seven = 'SELECT COUNT(c.id_cliente) FROM tab_clientes c INNER JOIN tab_zonas z ON c.zona = z.zona ' . $where_seven;
$stmt_count_seven = $pdo_conn->prepare($sql_count_seven);
$stmt_count_seven->bindValue(':keyword', '%' . $search_keyword . '%', PDO::PARAM_STR);
if (!empty($punto_cardinal_filtro)) {
    $stmt_count_seven->bindParam(':punto_cardinal', $punto_cardinal_filtro, PDO::PARAM_STR);
}
$stmt_count_seven->execute();
$row_count_seven = $stmt_count_seven->fetchColumn();
$page_count_seven = ceil($row_count_seven / NRO_REGISTROS);
$per_page_html_seven = "<div class='pagination-container'>";
if ($page_count_seven > 1) {
    echo "<form name='frmSearchSevenPage' action='' method='post'>";
    if (!empty($search_keyword)) {
        echo '<input type="hidden" name="search[keyword]" value="' . htmlspecialchars($search_keyword) . '">';
    }
    if (!empty($punto_cardinal_filtro)) {
        echo '<input type="hidden" name="punto_cardinal" value="' . htmlspecialchars($punto_cardinal_filtro) . '">';
    }
    for ($i = 1; $i <= $page_count_seven; $i++) {
        echo '<input type="submit" name="page" value="' . $i . '" class="btn-page ' . ($i == $page ? 'current' : '') . '" />';
    }
    echo "</form>";
}
$per_page_html_seven .= "</div>";

// Update comisiones
$sql_comision_nuevo = 'UPDATE tab_facturas a SET a.comision_cliente_nuevo = a.comision * 0.02 WHERE fecha_reg = (SELECT MIN(fecha_reg) FROM tab_facturas b WHERE a.id_cliente = b.id_cliente)';
$pdo_conn->query($sql_comision_nuevo);

$sql_comision_despacho = 'UPDATE tab_facturas a SET a.comision_por_despacho = ROUND(a.total_desc*0.02, 2) WHERE zona = "LA GUAIRA" OR ZONA = "HIGUEROTE"';
$pdo_conn->query($sql_comision_despacho);


// Pagination for productos dañados - No se aplica filtro de punto cardinal aquí según tu petición
$sql_count_damaged = 'SELECT COUNT(*) FROM tab_productos_dañados_reng as a INNER JOIN tab_productos_dañados as b ON a.id_factura = b.nro_factura INNER JOIN tab_clientes as d ON b.id_cliente = d.id_cliente INNER JOIN tab_productos as C ON a.id_producto = c.id_producto WHERE (producto_entregado = "NO" AND producto_recibido = "SI") OR (producto_entregado = "NO" AND producto_recibido = "NO") OR (producto_entregado = "SI" AND producto_recibido = "NO")';
$stmt_count_damaged = $pdo_conn->prepare($sql_count_damaged);
$stmt_count_damaged->execute();
$row_count_damaged = $stmt_count_damaged->fetchColumn();
$page_count_damaged = ceil($row_count_damaged / NRO_REGISTROS);
$per_page_html_damaged = "<div class='pagination-container'>";
if ($page_count_damaged > 1) {
    echo "<form name='frmSearchDamagedPage' action='' method='post'>";
    if (!empty($search_keyword)) {
        echo '<input type="hidden" name="search[keyword]" value="' . htmlspecialchars($search_keyword) . '">';
    }
    // No point_cardinal filter for damaged products pagination
    for ($i = 1; $i <= $page_count_damaged; $i++) {
        echo '<input type="submit" name="page" value="' . $i . '" class="btn-page ' . ($i == $page ? 'current' : '') . '" />';
    }
    echo "</form>";
}
$per_page_html_damaged .= "</div>";

// Fetch facturas pendientes de entrega (PanImport) - Aplicar filtro si se selecciona
// Asegúrate de que 'panimport/coneccion/conexion.php' apunta a la base de datos correcta
require_once('../panimport/coneccion/conexion.php');
$pdo_conn_panimport = new PDO("mysql:host=localhost;dbname=panimport", "root", ""); // Ajusta las credenciales si es necesario
$pdo_conn_panimport->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$where_panimport = 'WHERE (f.nro_factura LIKE :keyword OR f.fecha_reg LIKE :keyword OR f.total LIKE :keyword OR f.descuento LIKE :keyword OR f.total_desc LIKE :keyword) AND f.entregada = "NO" AND f.anulado = "no" AND f.vendedor <> "MANUEL FERRAZ"';
if (!empty($punto_cardinal_filtro)) {
    $where_panimport .= ' AND z.punto_cardinal = :punto_cardinal';
}
$sql_panimport = 'SELECT f.*, c.nombres, c.direccion, c.celular, c.zona
                   FROM tab_facturas f
                   INNER JOIN tab_clientes c ON f.id_cliente = c.id_cliente
                   INNER JOIN tab_zonas z ON c.zona = z.zona '
                   . $where_panimport . '
                   ORDER BY c.zona DESC ' . $limit;
$stmt_panimport = $pdo_conn_panimport->prepare($sql_panimport);
$stmt_panimport->bindValue(':keyword', '%' . $search_keyword . '%', PDO::PARAM_STR);
if (!empty($punto_cardinal_filtro)) {
    $stmt_panimport->bindParam(':punto_cardinal', $punto_cardinal_filtro, PDO::PARAM_STR);
}
$stmt_panimport->execute();
$resultados_panimport = $stmt_panimport->fetchAll();

// Pagination for PanImport
$sql_count_panimport = 'SELECT COUNT(f.id_factura)
                           FROM tab_facturas f
                           INNER JOIN tab_clientes c ON f.id_cliente = c.id_cliente
                           INNER JOIN tab_zonas z ON c.zona = z.zona '
                           . $where_panimport;
$stmt_count_panimport = $pdo_conn_panimport->prepare($sql_count_panimport);
$stmt_count_panimport->bindValue(':keyword', '%' . $search_keyword . '%', PDO::PARAM_STR);
if (!empty($punto_cardinal_filtro)) {
    $stmt_count_panimport->bindParam(':punto_cardinal', $punto_cardinal_filtro, PDO::PARAM_STR);
}
$stmt_count_panimport->execute();
$row_count_panimport = $stmt_count_panimport->fetchColumn();
$page_count_panimport = ceil($row_count_panimport / NRO_REGISTROS);
$per_page_html_panimport = "<div class='pagination-container'>";
if ($page_count_panimport > 1) {
    echo "<form name='frmSearchPanImportPage' action='' method='post'>";
    if (!empty($search_keyword)) {
        echo '<input type="hidden" name="search[keyword]" value="' . htmlspecialchars($search_keyword) . '">';
    }
    if (!empty($punto_cardinal_filtro)) {
        echo '<input type="hidden" name="punto_cardinal" value="' . htmlspecialchars($punto_cardinal_filtro) . '">';
    }
    for ($i = 1; $i <= $page_count_panimport; $i++) {
        echo '<input type="submit" name="page" value="' . $i . '" class="btn-page ' . ($i == $page ? 'current' : '') . '" />';
    }
    echo "</form>";
}
$per_page_html_panimport .= "</div>";

// Obtener los puntos cardinales únicos para el menú desplegable
$sql_puntos_cardinales = "SELECT DISTINCT punto_cardinal FROM tab_zonas ORDER BY punto_cardinal";
$stmt_puntos_cardinales = $pdo_conn->prepare($sql_puntos_cardinales);
$stmt_puntos_cardinales->execute();
$puntos_cardinales = $stmt_puntos_cardinales->fetchAll(PDO::FETCH_COLUMN);

// --- Lógica para Clientes sin Foto ---
$clientes_sin_foto_por_zona = [];

// Apply filter for "Clientes sin Foto" if a cardinal point is selected
if (!empty($punto_cardinal_filtro)) {
    $sql_all_clients = 'SELECT id_cliente, nombres, cedula, zona, direccion, celular FROM tab_clientes WHERE zona = :zona ORDER BY zona, nombres';
    $stmt_all_clients = $pdo_conn->prepare($sql_all_clients);
    $stmt_all_clients->bindParam(':zona', $punto_cardinal_filtro, PDO::PARAM_STR);
} else {
    // If no cardinal point is selected, fetch all clients
    $sql_all_clients = 'SELECT id_cliente, nombres, cedula, zona, direccion, celular FROM tab_clientes ORDER BY zona, nombres';
    $stmt_all_clients = $pdo_conn->prepare($sql_all_clients);
}

$stmt_all_clients->execute();
$all_clients = $stmt_all_clients->fetchAll(PDO::FETCH_ASSOC);

foreach ($all_clients as $client) {
    $imagen_cliente_path = 'imagen/' . $client['cedula'] . '.jpg';
    if (!file_exists($imagen_cliente_path)) {
        $zona_cliente = $client['zona'];
        if (!isset($clientes_sin_foto_por_zona[$zona_cliente])) {
            $clientes_sin_foto_por_zona[$zona_cliente] = [];
        }
        $clientes_sin_foto_por_zona[$zona_cliente][] = $client;
    }
}
// Combine all clients without photos into a single array for unified display
$all_clientes_without_photo_flat = [];
foreach ($clientes_sin_foto_por_zona as $zona_group) {
    $all_clientes_without_photo_flat = array_merge($all_clientes_without_photo_flat, $zona_group);
}
// Sort the flattened array by zone and then by name
usort($all_clientes_without_photo_flat, function($a, $b) {
    $zone_compare = strcmp($a['zona'], $b['zona']);
    if ($zone_compare === 0) {
        return strcmp($a['nombres'], $b['nombres']);
    }
    return $zone_compare;
});
// --- Fin Lógica para Clientes sin Foto ---

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SevenCorp - Reporte Consolidado</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="css/jquery-confirm.css"/>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            color: #333;
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
            padding-top: 20px;
        }

        .container {
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            padding: 20px; /* Reduced padding */
            width: 95%;
            max-width: 1200px;
            margin-bottom: 20px;
        }

        .logo-container {
            text-align: left;
            margin-bottom: 15px; /* Reduced margin */
        }

        .logo {
            max-width: 200px;
            height: auto;
        }

        .navigation {
            margin-bottom: 10px; /* Reduced margin */
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .navigation a {
            margin-right: 15px;
            text-decoration: none;
            color: #007bff;
            font-weight: bold;
            transition: color 0.3s ease;
        }

        .navigation a:hover {
            color: #0056b3;
        }

        .search-container {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .report-title {
            font-size: 2em; /* Slightly reduced font size */
            color: #343a40;
            margin-bottom: 15px; /* Reduced margin */
            text-align: center;
            padding-bottom: 5px;
            border-bottom: 2px solid #007bff;
        }

        .section-subtitle {
            font-size: 1.5em;
            color: #495057;
            margin-top: 25px; /* Reduced margin */
            margin-bottom: 10px; /* Reduced margin */
            text-align: left;
            border-bottom: 1px dashed #ced4da;
            padding-bottom: 5px;
        }

        .table-responsive {
            margin-bottom: 15px; /* Reduced margin */
        }

        .table {
            width: 100%;
            margin-bottom: 0.5rem; /* Reduced margin */
            color: #212529;
            border-collapse: collapse;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05); /* Lighter shadow */
        }

        .table th,
        .table td {
            padding: 8px 12px; /* Reduced padding */
            text-align: center;
            border-bottom: 1px solid #e0e0e0;
            font-size: 0.9em; /* Slightly smaller font for table content */
        }

        .table thead th {
            background-color: #007bff;
            color: white;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 1em;
        }

        .table tbody tr:nth-child(even) {
            background-color: #f8f8f8; /* Lighter background */
        }

        .table tbody tr:hover {
            background-color: #e2f3fa; /* Lighter hover color */
        }

        .table td.descripcion {
            text-align: left;
        }

        .pagination-container {
            text-align: center;
            margin-top: 10px; /* Reduced margin */
            margin-bottom: 20px; /* Add some space after pagination */
        }

        .btn-page {
            border: 1px solid #ccc;
            color: #333;
            background-color: #f8f9fa;
            padding: 6px 10px; /* Reduced padding */
            text-decoration: none;
            margin: 0 3px; /* Reduced margin */
            border-radius: 4px;
            transition: background-color 0.3s ease;
            cursor: pointer;
            font-size: 0.85em;
        }

        .btn-page:hover {
            background-color: #e0e0e0;
        }

        .btn-page.current {
            background-color: #007bff;
            color: white;
            border-color: #007bff;
        }

        /* Print Specific Styles */
        @media print {
            .navigation,
            .search-container,
            .pagination-container,
            .mostrar-en-pantalla {
                display: none !important; /* Ocultar al imprimir */
            }
            .mostrar-en-impresion {
                display: inline !important; /* Mostrar al imprimir */
            }
            body {
                background-color: #fff;
                padding-top: 0;
            }
            .container {
                box-shadow: none;
                border-radius: 0;
                padding: 0;
                margin-bottom: 0;
            }
            .report-title, .section-subtitle {
                margin-top: 10px; /* Adjust for print */
                margin-bottom: 5px;
                padding-top: 5px;
                padding-bottom: 2px;
                font-size: 1.8em;
            }
            .section-subtitle {
                font-size: 1.2em;
            }
            .table-responsive {
                margin-bottom: 5px;
            }
            .table th, .table td {
                padding: 5px 8px; /* Further reduced for print */
                font-size: 0.8em;
            }
            /* No page breaks for zone headings if they were present */
            .zona-heading { /* Ensure this doesn't create page breaks if it somehow reappears */
                page-break-before: auto !important;
            }
        }
    </style>
    <script src="js/jquery-latest.js"></script>
    <script type="text/javascript" src="js/jquery-confirm.js"></script>
    <script>
        function printe() {
            document.getElementById("menu").style.display = 'none';
            document.getElementById("volver").style.display = 'none';
            document.getElementById("Imprimir").style.display = 'none';
            window.print();
            document.getElementById("menu").style.display = 'inline';
            document.getElementById("volver").style.display = 'inline';
            document.getElementById("Imprimir").style.display = 'inline';
        }

        function Validar4(id_factura, nro_factura, id_vendedor) {
            $.confirm({
                title: 'Mensaje',
                content: '¿Confirma en anular <br/> la factura nro. ' + nro_factura + '?',
                animation: 'scale',
                closeAnimation: 'zoom',
                buttons: {
                    confirm: {
                        text: 'Si',
                        btnClass: 'btn-orange',
                        action: function () {
                            window.location.href = "anular_factura_validar.php?id_factura=" + id_factura + "&id_vendedor=" + id_vendedor;
                        }
                    },
                    cancelar: function () {
                    }
                }
            });
        }
    </script>
</head>
<body>
    <div class="container">
        <div class="logo-container">
            <img src='imagen/imgvenezon1.png' alt='logo SevenCorp' class='logo'>
        </div>
        <nav class="navigation">
            <div id="menu">
                <a href="panel.php"><i class="fas fa-home"></i> Menu</a>
                <a href="despacho.php" id="volver"><i class="fas fa-arrow-left"></i> Volver</a>
                <a href="#" id="Imprimir" onclick="printe()"><i class="fas fa-print"></i> Imprimir</a>
            </div>
            <div class="search-container">
                <form name='frmFiltroPuntoCardial' action='' method='post'>
                    <select name='punto_cardinal' class='form-control form-control-sm' onchange='this.form.submit()'>
                        <option value=''>Todos los Puntos Cardinales</option>
                        <?php
                        foreach ($puntos_cardinales as $punto) {
                            $selected = ($punto == $punto_cardinal_filtro) ? 'selected' : '';
                            echo "<option value='" . htmlspecialchars($punto) . "' " . $selected . ">" . htmlspecialchars($punto) . "</option>";
                        }
                        ?>
                    </select>
                    <?php if (!empty($search_keyword)): ?>
                        <input type="hidden" name="search[keyword]" value="<?php echo htmlspecialchars($search_keyword); ?>">
                    <?php endif; ?>
                </form>
                <form name='frmSearchKeyword' action='' method='post'>
                    <div class="input-group">
                        <input type="text" name="search[keyword]" class="form-control form-control-sm" placeholder="Buscar por Nota, Cliente...">
                        <div class="input-group-append">
                            <button class="btn btn-outline-secondary btn-sm" type="submit"><i class="fas fa-search"></i></button>
                        </div>
                    </div>
                    <?php if (!empty($punto_cardinal_filtro)): ?>
                        <input type="hidden" name="punto_cardinal" value="<?php echo htmlspecialchars($punto_cardinal_filtro); ?>">
                    <?php endif; ?>
                </form>
            </div>
        </nav>

        <h2 class="report-title">Reporte Consolidado de Despachos y Clientes</h2>

       
                    </tbody>
                </table>
                <?php echo $per_page_html_seven; ?>
            </form>
        </div>

        ---
        <div class="table-responsive">
            <?php if (!empty($all_clientes_without_photo_flat)): ?>
                <table class="table table-bordered table-hover">
                    <thead>
                        <tr class='thead-dark'>
                            <th class='table-header'>Cédula</th>
                            <th class='table-header'>Cliente</th>
                            <th class='table-header'>Dirección</th>
                            <th class='table-header'>Celular</th>
                            <th class='table-header'>Zona</th> </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($all_clientes_without_photo_flat as $cliente_sin_foto): ?>
                            <tr class='table-row'>
                                <td align="center"><?php echo htmlspecialchars($cliente_sin_foto['cedula']); ?></td>
                                <td align="center"><?php echo htmlspecialchars($cliente_sin_foto['nombres']); ?></td>
                                <td align="left" class="descripcion"><div><?php echo htmlspecialchars($cliente_sin_foto['direccion']); ?></div></td>
                                <td align="center"><?php echo htmlspecialchars($cliente_sin_foto['celular']); ?></td>
                                <td align="center"><?php echo htmlspecialchars($cliente_sin_foto['zona']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="text-center">Todos los clientes tienen foto registrada o no hay clientes que mostrar para la zona seleccionada.</p>
            <?php endif; ?>
        </div>

        ---
        
                    </tbody>
                </table>
                <?php echo $per_page_html_damaged; ?>
            </form>
        </div>

        ---
      
                    </tbody>
                </table>
                <?php echo $per_page_html_panimport; ?>
            </form>
        </div>
    </div>
</body>
</html>
<?php
if (isset($_SESSION['factura_guardada']) && $_SESSION['factura_guardada'] == "si") {
    unset($_SESSION['factura_guardada']);
    unset($_SESSION['descuento']);
    echo "<script>
        $.confirm({
            title: 'Mensaje',
            content: '<span style=color:green>Datos guardado con éxito.</span>',
            autoClose: 'Cerrar|3000',
            buttons: {
                Cerrar: function () {}
            }
        });</script>";
}

if (isset($_SESSION['factura_anulada']) && $_SESSION['factura_anulada'] == "si") {
    unset($_SESSION['factura_anulada']);
    echo "<script>
        $.confirm({
            title: 'Mensaje',
            content: '<span style=color:green>Factura anulado con éxito.</span>',
            autoClose: 'Cerrar|3000',
            buttons: {
                Cerrar: function () {}
            }
        });</script>";
}
?>