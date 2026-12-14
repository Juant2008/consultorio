<?php
session_start();
define("NRO_REGISTROS", 1000);
require_once('coneccion/conexion.php');
$suma = 0;
// Si se cerro la sesión por otro lado
$definido = isset($_SESSION['usuario']);
// No está definido la variable
if ($definido == false) {
    header("Location:error1.php");
    exit();
}
if (isset($_GET['id_cliente'])) {
    $id_cliente = $_GET['id_cliente'];
    $nombres = $_GET['nombres'];
    $nombre = $_SESSION['nombres'];

    $sql2 = 'SELECT * FROM tab_clientes WHERE (nombres = "' . $nombres . '")';
    $query2 = $pdo_conn->prepare($sql2);
    $query2->execute();
    $results = $query2->fetchAll(PDO::FETCH_OBJ);

    if ($query2->rowCount() > 0) {
        foreach ($results as $result) {
            $_SESSION['nombres'] = $result->nombres;
            $_SESSION['direccion'] = $result->direccion;
            $_SESSION['cedula'] = $result->cedula;
            $_SESSION['id_cliente'] = $result->id_cliente;
            $_SESSION['telefono'] = $result->telefono;
            $_SESSION['celular'] = $result->celular;

            $nombre = $_SESSION['nombres'];
            $direccion = $_SESSION['direccion'];
            $cedula = $_SESSION['cedula'];
            $id_cliente = $_SESSION['id_cliente'];
            $telefono = $_SESSION['telefono'];
            $vendedor = $_SESSION['vendedor'] ?? '';
            $celular = $_SESSION['celular'];
        } // foreach
    } // if rowCount
} // if isset GET id_cliente

$search_keyword = '';
if (!empty($_POST['search']['keyword'])) {
    $search_keyword = $_POST['search']['keyword'];
}

$sql = 'SELECT *
        FROM tab_facturas
        WHERE id_cliente = ' . $_SESSION['id_cliente'] . ' AND pagada="SI" and anulado ="no" ';

if (!empty($search_keyword)) {
    $sql .= ' AND nro_factura LIKE :keyword ';
}

$sql .= ' ORDER BY fecha_reg DESC, id_factura DESC';

/* Pagination Code starts */
$per_page_html = '';
$page = 1;
$start = 0;
if (!empty($_POST["page"])) {
    $page = $_POST["page"];
    $start = ($page - 1) * NRO_REGISTROS;
}
$limit = " limit " . $start . "," . NRO_REGISTROS;
$pagination_statement = $pdo_conn->prepare($sql);

if (!empty($search_keyword)) {
    $pagination_statement->bindValue(':keyword', '%' . $search_keyword . '%', PDO::PARAM_STR);
}

$pagination_statement->execute();
$row_count = $pagination_statement->rowCount();
if (!empty($row_count)) {
    $per_page_html .= "<div class='pagination-container'>";
    $page_count = ceil($row_count / NRO_REGISTROS);
    if ($page_count > 1) {
        echo "<form name='frmPage' action='' method='post'>";
        if (!empty($search_keyword)) {
            echo "<input type='hidden' name='search[keyword]' value='" . $search_keyword . "'>";
        }
        for ($i = 1; $i <= $page_count; $i++) {
            echo '<button type="submit" name="page" value="' . $i . '" class="btn-page ' . ($i == $page ? 'current' : '') . '">' . $i . '</button>';
        }
        echo "</form>";
    }
    $per_page_html .= "</div>";
}

$query = $sql . $limit;
$pdo_statement = $pdo_conn->prepare($query);

if (!empty($search_keyword)) {
    $pdo_statement->bindValue(':keyword', '%' . $search_keyword . '%', PDO::PARAM_STR);
}

$pdo_statement->execute();
$resultados = $pdo_statement->fetchAll();

$sql3 = 'update tab_facturas a set a.comision_cliente_nuevo = a.comision*0.02  where fecha_reg = (select min(fecha_reg) from tab_facturas b where a.id_cliente = b.id_cliente )';
$query2 = $pdo_conn->prepare($sql3);
$query2->execute();
$results = $query2->fetchAll(PDO::FETCH_OBJ);

$sql4 = 'update tab_facturas a set a.comision_por_despacho = ROUND(a.total_desc*0.02, 2)  where zona = "LA GUAIRA" OR ZONA="HIGUEROTE"';
$query2 = $pdo_conn->prepare($sql4);
$query2->execute();
$results = $query2->fetchAll(PDO::FETCH_OBJ);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>SevenCorp - Historial de Pagos de <?php echo $_SESSION['nombres'] ?? 'Cliente'; ?></title>
    <link rel="shortcut icon" href="imagen/avatar.png"/>
    <meta name="viewport" content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="css/style.css">
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.4/jquery-confirm.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.4/jquery-confirm.min.js"></script>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            background-color: #f4f4f4;
            color: #333;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        header {
            background-color: #343a40;
            color: white;
            padding: 1rem 0;
            text-align: center;
        }

        header h3 {
            color: #28a745;
            margin-bottom: 0.5rem;
        }

        header a {
            color: white;
            margin: 0 1rem;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        header a:hover {
            color: #f8f9fa;
        }

        .container {
            background-color: #fff;
            padding: 2rem;
            margin: 2rem auto;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            max-width: 90%;
            flex-grow: 1;
        }

        .search-bar {
            margin-bottom: 1.5rem;
            display: flex;
            justify-content: flex-end;
            align-items: center;
        }

        .search-bar label {
            margin-right: 0.5rem;
            color: #555;
        }

        .search-bar input[type="text"] {
            padding: 0.5rem;
            border: 1px solid #ced4da;
            border-radius: 4px;
        }

        .search-bar button {
            background-color: #007bff;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .search-bar button:hover {
            background-color: #0056b3;
        }

        .table-responsive {
            margin-top: 20px;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }

        .table th, .table td {
            padding: 12px 15px;
            text-align: center;
            border-bottom: 1px solid #e0e0e0;
        }

        .table thead th {
            background-color: #007bff;
            color: white;
            font-weight: bold;
            text-transform: uppercase;
        }

        .table tbody tr:nth-child(even) {
            background-color: #f2f2f2;
        }

        .table tbody tr:hover {
            background-color: #d1ecf1;
        }

        .table td.monto {
            text-align: right;
            font-weight: bold;
        }

        .table td.red {
            color: red;
        }

        .pagination-container {
            text-align: center;
            margin-top: 20px;
        }

        .btn-page {
            background-color: #f8f9fa;
            color: #495057;
            border: 1px solid #ced4da;
            padding: 0.5rem 0.75rem;
            margin: 0 5px;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .btn-page:hover {
            background-color: #e9ecef;
        }

        .btn-page.current {
            background-color: #007bff;
            color: white;
            border-color: #007bff;
        }

        .user-info {
            margin-top: 20px;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background-color: #f9f9f9;
        }

        .user-info p {
            margin-bottom: 0.5rem;
        }

        .total-info {
            margin-top: 20px;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background-color: #e9ecef;
            text-align: right;
            font-weight: bold;
        }

        .total-info p {
            margin-bottom: 0;
        }
    </style>

    <script>
        function printe() {
            $("#menu, #volver, #Imprimir").hide();
            window.print();
            $("#menu, #volver, #Imprimir").show();
        }

        function Validar4(id_factura, nro_factura, id_cliente) {
            $.confirm({
                title: 'Mensaje',
                content: '¿Confirma anular la factura nro. ' + nro_factura + '?',
                animation: 'scale',
                closeAnimation: 'zoom',
                buttons: {
                    confirm: {
                        text: 'Si, Anular',
                        btnClass: 'btn-danger',
                        action: function () {
                            window.location.href = "anular_factura_validar.php?id_factura=" + id_factura + "&id_cliente=" + id_cliente;
                        }
                    },
                    cancelar: {
                        text: 'No',
                        btnClass: 'btn-secondary'
                    }
                }
            });
        }
    </script>

</head>

<body>
<header>
    <a href="../panimport/historial_pago_cliente.php"><img src='../sevencorp/imagen/imgSevenCorp1.png' width='200px' height='auto' alt="SevenCorp Logo"></a>
    <h3>Reporte Estado de Cuenta Cliente</h3>
    <div>
        <a id="menu" href="panel.php" class="btn btn-outline-light">Menú</a>
        <a id="volver" href="panel.php" class="btn btn-outline-light">Volver</a>
        <a href="#" id="Imprimir" onclick="printe()" class="btn btn-outline-light">Imprimir</a>
    </div>
</header>

<div class="container">
    <div class="user-info">
        <p><b>Cliente:</b> <?php echo $_SESSION['nombres'] ?? ''; ?></p>
        <p><b>Cédula o Rif:</b> <?php echo $_SESSION['cedula'] ?? ''; ?></p>
        <p><b>Dirección:</b> <?php echo $_SESSION['direccion'] ?? ''; ?></p>
        <p><b>Teléfono:</b> <?php echo $_SESSION['telefono'] ?? ''; ?></p>
        <p><b>Celular:</b> <?php echo $_SESSION['celular'] ?? ''; ?></p>
    </div>

    <div class="search-bar">
        <form name='frmSearch' action='' method='post' class="form-inline">
            <label for='keyword' class="mr-2">Buscar por Nro. de Factura:</label>
            <input type='text' name='search[keyword]' value="<?php echo $search_keyword; ?>" id='keyword' class="form-control mr-2">
            <button type='submit' class='btn btn-primary'>Buscar</button>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-hover">
            <thead>
            <tr class='thead-dark'>
                <th>Nota</th>
                <th>Cliente</th>
                <th>Fecha</th>
                <th>Días</th>
                <th>Total</th>
            </tr>
            </thead>
            <tbody id='table-body'>
            <?php
            $datetime = new DateTime();
            $fechaActual = date('Y-m-d');
            $total_por_cobrar = 0;

            if (!empty($resultados)) {
                foreach ($resultados as $row) {
                    $valores_fecha_reg = explode('-', $row['fecha_reg']);
                    $fecha_reg = $valores_fecha_reg[2] . "-" . $valores_fecha_reg[1] . "-" . $valores_fecha_reg[0];
                    $nombre = $row['vendedor'];
                    $total_por_cobrar += $row['total_desc'];
                    $datetime1 = date_create($fecha_reg);
                    $datetime2 = date_create($fechaActual);
                    $contador = date_diff($datetime1, $datetime2);
                    $differenceFormat = '%a';
                    ?>
                    <tr class='table-row'>
                        <td> <a href="factura_full_reporte.php?
                                id_factura=<?php echo $row['id_factura']; ?>&
                                nro_factura=<?php echo $row['nro_factura']; ?>&
                                vendedor=<?php echo $row['vendedor']; ?>&
                                cedula=<?php echo $row['cedula']; ?>&
                                nombres=<?php echo $row['nombres']; ?>&
                                nombre=<?php echo $row['vendedor']; ?>&
                                direccion=<?php echo $row['direccion']; ?>&
                                id_vendedor=<?php echo $row['id_vendedor']; ?>&
                                celular=<?php echo $row['celular']; ?>&
                                telefono=<?php echo $row['telefono']; ?>&
                                zona=<?php echo $row['zona']; ?>&
                                id_cliente=<?php echo $row['id_cliente']; ?>&
                                fecha_reg=<?php echo $row['fecha_reg']; ?>&
                                total=<?php echo $row['total'] ;?>&
                                descuento=<?php echo $row['descuento'] ;?>&
                                total_desc=<?php echo $row['total_desc']; ?>"
                                class="factura-link">
                                <?php echo $row['nro_factura']; ?></td>
                        <td><?php echo $row['nombres']; ?></td>
                        <td><?php echo $fecha_reg; ?></td>
                        <td class="<?php echo ($contador->format($differenceFormat) > '15') ? 'red' : ''; ?>"><?php echo $contador->format($differenceFormat); ?></td>
                        <td class="monto"><?php echo number_format($row['total_desc'], 2, ',', '.'); ?></td>
                    </tr>
                    <?php
                }
                ?>
                <tr class='table-row'>
                    <td></td>
                    <td></td>
                    <th>Total Por Cobrar</th>
                    <td></td>
                    <th class="monto"><?php echo number_format($total_por_cobrar, 2, ',', '.'); ?></th>
                </tr>
                <?php
            } else {
                echo "<tr><td colspan='5' class='text-center'>No se encontraron pagos para este cliente con el criterio de búsqueda.</td></tr>";
}
?>
</tbody>
</table>
</div>
<?php echo $per_page_html ?? ''; ?>

<script>
<?php
if (isset($_SESSION['factura_guardada']) && $_SESSION['factura_guardada'] == "si") {
    echo "$.confirm({
        title: 'Mensaje',
        content: '<span style=color:green>Datos guardados con éxito.</span>',
        autoClose: 'Cerrar|3000',
        buttons: {
            Cerrar: function () {}
        }
    });";
    unset($_SESSION['factura_guardada']);
    unset($_SESSION['descuento']);
}

if (isset($_SESSION['factura_anulada']) && $_SESSION['factura_anulada'] == "si") {
    echo "$.confirm({
        title: 'Mensaje',
        content: '<span style=color:green>Factura anulada con éxito.</span>',
        autoClose: 'Cerrar|3000',
        buttons: {
            Cerrar: function () {}
        }
    });";
    unset($_SESSION['factura_anulada']);
}
?>
</script>