<?php
// ====================================================
// Configuración de la Base de Datos
// ====================================================
$host = '127.0.0.1'; 
$db   = 'venezon'; 
$user = 'root'; 
$pass = ''; 
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

require_once __DIR__ . '/includes/comisiones_sync.php';
try {
    $pdo = new ComisionesSyncPDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    $pdo = null;
    $error_message = 'Error de conexión a la base de datos: ' . $e->getMessage();
}

// ====================================================
// CONFIGURACIÓN DE CAMPOS Y GRUPOS
// ====================================================

// Campos que serán excluidos del formulario y de la inserción directa.
const EXCLUDE_FIELDS = ['id_producto', 'fecha_reg', 'hora_reg', 'id_usuario']; 

// Grupos de campos y su orden de aparición
const FIELD_GROUPS = [
    'Información Básica y General (Obligatorios *)' => [
        'producto', 'tipo', 'fabrica', 'modelo', 'equivalencia', 'activo', 'proveedor', 'clase', 'marca', 'id_marca_producto', 'status'
    ],
    'Descripción y Características' => [
        'descripcion', 'product_description', 'caracteristicas', 'elegida', 'cantidad_elegida', 'prueba'
    ],
    'Códigos de Producto' => [
        'cod_producto_1', 'cod_producto_2'
    ],
    'Cantidades y Existencias' => [
        'cantidad_existencia', 'cantidad_existencia_almacen', 'cantidad_venta', 'cantidad_producto', 'cantidad_entrada_oficina', 
        'cantidad_fabricando', 'cantidad_transito', 'cantidad_cotizado', 'cantidad_minima'
    ],
    'Costos y Márgenes' => [
        'precio_compra', 'fletes', 'flete_optimo', 'total_gasto', 'precio_cif', 'precio_cif_optimo', 
        'nacionalizacion', 'nacionalizacion_optima', 'factor_nacionalizacion', 'factor_flete', 'factor_fletes',
        'costo_perfect', 'costo_chavakal', 'costo_mgr', 'costo_tva', 'margen_bruto'
    ],
    'Precios de Venta y Márgenes' => [
        'precio_gran_mayor', 'precio_gran_mayor_optimo', 'precio_gran_mayor_con_descuento', 'precio_gran_mayor_con_descuento_optimo',
        'precio_gran_mayor_jj', 'precio_gran_mayor_jj_optimo', 'precio_minimo', 'precio_minimo_optimo', 
        'precio_final', 'precio_final_optimo', 'precio_distribuidor', 'precio_millard', 'precio_interior',
        'margen_gran_mayor', 'margen_gran_mayor_optimo', 'margen_gran_mayor_con_descuento_optimo', 'margen_minimo_optimo', 
        'margen_full_optimo', 'margen_gran_mayor_jj_optimo', 'margen_distribuidor_gran_mayor', 'margen_minimo', 
        'margen_distribuidor_minimo', 'margen_full', 'margen_distribuidor_full', 'ganancia'
    ],
    'Dimensiones Físicas y Peso' => [
        'alto', 'ancho', 'profundidad', 'largo', 'peso_bulto', 'peso', 'libras', 'volumen'
    ],
    'Empaque y Logística' => [
        'unidades_bulto', 'cantidad_bulto', 'unidades_bulto_tipo_1', 'cantidad_bulto_tipo_1', 'unidades_bulto_tipo_2', 
        'cantidad_bulto_tipo_2', 'empaque', 'empaque_completado', 'largo_empaque', 'ancho_empaque', 
        'profundidad_empaque', 'peso_empaque', 'volumen_empaque', 
        'flete20', 'flete40', 'flete-20', 'flete-40', 'fletemetro', 'gastos', 'impuestos', 'codigo_arancelario', 'regimen_legal', 'tarifa', 
        'pedido_maximo', 'pedido_minimo', 'salida'
    ],
    'Aplicaciones y Especificaciones Técnicas' => [
        'ano', 'año', 'motor', 'caja', 'lado', 'transmision',
        'diente_interno', 'diente_externo', 'diente_abs', 'medida_estopera', 'seal', 'espiral', 'labio', 'diametro', 
        'diametro_externo_rodamiento', 'ancho_cono', 'ancho_pista', 'material', 'abs', 'canales', 
        'largo_milimetros', 'largo_pulgadas', 'material_correa', 'caudal', 'presion_max', 'presion_min', 
        'reten', 'diametro_interno', 'diametro_externo', 'rosca', 'entrada', 'altura', 'd1', 'd2', 'k1', 'k2', 'g1', 'g2', 'bar'
    ],
    'Imágenes y Ubicación' => [
        'imagen', 'imagen2', 'imagen3', 'ubicacion', 'facturas'
    ]
];

// Campos de la tabla `tipo` que se pueden transferir a `tab_productos`
// Estos campos deben existir en ambas tablas para que la transferencia funcione.
const TYPE_FIELDS_TO_TRANSFER = [
    'caracteristicas', 'pedido_minimo', 'pedido_maximo', 'product_description',
    'margen_gran_mayor', 'margen_distribuidor_gran_mayor', 'margen_minimo', 
    'margen_distribuidor_minimo', 'margen_full', 'margen_distribuidor_full',
    'margen_full_optimo', 'margen_gran_mayor_optimo', 
    'margen_gran_mayor_con_descuento_optimo', 'margen_minimo_optimo', 
    'margen_gran_mayor_jj_optimo'
];


// Helper para determinar el tipo de input
function get_input_type($field_name) {
    if (in_array($field_name, ['descripcion', 'caracteristicas', 'product_description', 'modelo'])) {
        return 'textarea';
    }
    // Detección de campos numéricos (casi todos los campos que contienen estas palabras clave)
    $numeric_fields = ['precio', 'costo', 'cantidad', 'margen', 'flete', 'total', 'factor', 'ancho', 'alto', 'profundidad', 'largo', 'peso', 'volumen', 'diametro', 'diente', 'unidades', 'd1', 'd2', 'k1', 'k2', 'g1', 'g2', 'bar', 'libras', 'pedido', 'tarifa', 'gastos', 'impuestos'];
    
    foreach ($numeric_fields as $keyword) {
        if (strpos($field_name, $keyword) !== false) {
            return 'number';
        }
    }
    return 'text';
}

function toTitleCase($str) {
    return ucwords(str_replace('_', ' ', $str));
}

// ----------------------------------------------------
// FUNCIONES DE BÚSQUEDA EN BD
// ----------------------------------------------------

function getUniqueTypes($pdo) {
    if (!$pdo) return [];
    try {
        $stmt = $pdo->query("SELECT tipo FROM tipo ORDER BY tipo ASC");
        return array_filter($stmt->fetchAll(PDO::FETCH_COLUMN, 0), function($tipo) {
            return trim(strtoupper($tipo)) !== 'FILTRO';
        });
    } catch (PDOException $e) {
        return [];
    }
}

function getUniqueMarcas($pdo) {
    if (!$pdo) return [];
    try {
        $stmt = $pdo->query("SELECT DISTINCT marca FROM tab_modelos WHERE marca IS NOT NULL AND marca != '' ORDER BY marca ASC");
        return $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
    } catch (PDOException $e) {
        return [];
    }
}

function getTypeDetails($pdo, $tipo) {
    if (!$pdo || empty($tipo)) return null;
    try {
        $stmt = $pdo->prepare("SELECT * FROM tipo WHERE tipo = ?");
        $stmt->execute([$tipo]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return null;
    }
}

$insert_status = null;
$types = $pdo ? getUniqueTypes($pdo) : [];
$marcas = $pdo ? getUniqueMarcas($pdo) : [];


// ====================================================
// Inicialización de variables de formulario
// ====================================================
$product_data = [];
$all_form_fields = []; 
foreach (FIELD_GROUPS as $group => $fields) {
    foreach ($fields as $field) {
        if (!in_array($field, EXCLUDE_FIELDS)) {
            $all_form_fields[] = $field;
            
            // REQUISITO CUMPLIDO: cantidad_bulto = 1 por defecto
            if ($field === 'cantidad_bulto') {
                $product_data[$field] = 1; 
            } elseif (get_input_type($field) === 'number') {
                $product_data[$field] = 0; 
            } else {
                $product_data[$field] = ''; 
            }
        }
    }
}


// ====================================================
// LÓGICA DE PRECARGA DE DATOS DEL TIPO (GET)
// ====================================================
$selected_tipo = '';

if (isset($_GET['tipo']) && !empty($_GET['tipo']) && $pdo) {
    $selected_tipo = $_GET['tipo'];
    $product_data['tipo'] = $selected_tipo; 
    
    $type_details = getTypeDetails($pdo, $selected_tipo);

    if ($type_details) {
        foreach (TYPE_FIELDS_TO_TRANSFER as $field_to_copy) {
            // Verifica que el campo exista en la tabla `tipo` Y en el formulario `tab_productos`
            if (isset($type_details[$field_to_copy]) && in_array($field_to_copy, $all_form_fields)) {
                $value = $type_details[$field_to_copy];
                
                $input_type = get_input_type($field_to_copy); 

                if ($input_type === 'number') {
                    // Si es numérico (NULL, '', o no numérico), se convierte a 0.
                    $value_to_copy = is_numeric($value) ? (float)$value : 0;
                    $product_data[$field_to_copy] = $value_to_copy;
                } elseif ($value !== null) {
                    // Para texto, se usa el valor si no es NULL.
                    $product_data[$field_to_copy] = $value;
                }
            }
        }
    }
}


// ====================================================
// MANEJO DEL FORMULARIO POST (INSERCIÓN)
// ====================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    $post_data = $_POST;
    
    // Sobrescribe $product_data con los valores POSTeados (para rellenar el form si hay error)
    foreach ($product_data as $field => $default_value) {
        if (isset($post_data[$field])) {
            $product_data[$field] = trim($post_data[$field]);
        }
    }

    $cols = [];
    $params = [];
    $required_fields_check = ['producto', 'tipo', 'fabrica']; 
    $missing_required = [];

    // Construir la consulta de inserción
    foreach ($product_data as $field => $value) {
        if (in_array($field, EXCLUDE_FIELDS)) continue; 
        
        $cols[] = "`{$field}`";
        
        $type = get_input_type($field);
        if ($type === 'number') {
            $params[] = is_numeric($value) ? (float)$value : 0;
        } else {
            $params[] = $value;
        }

        if (in_array($field, $required_fields_check) && empty($value)) {
            $missing_required[] = toTitleCase($field);
        }
    }
    
    // 2. Insertar campos de registro
    $cols[] = 'fecha_reg'; $cols[] = 'hora_reg';
    $placeholders = array_fill(0, count($params), '?'); 
    $placeholders[] = 'CURDATE()'; 
    $placeholders[] = 'CURTIME()'; 

    if (!isset($product_data['activo'])) {
        $cols[] = 'activo'; $placeholders[] = '?'; $params[] = 'SI';
    }


    // 3. Validación de campos obligatorios
    if (!empty($missing_required)) {
        $insert_status = ['success' => false, 'message' => 'Faltan campos obligatorios: ' . implode(', ', $missing_required) . '.'];
    } elseif (empty($cols)) {
        $insert_status = ['success' => false, 'message' => 'No se recibió ningún campo para insertar.'];
    } else {
        
        // 4. Preparar la inserción
        $sql = "INSERT INTO tab_productos (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $placeholders) . ")";
        
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params); 
            
            $new_id = $pdo->lastInsertId();
            $insert_status = ['success' => true, 'message' => "Producto **{$product_data['producto']}** insertado con éxito! ID: **{$new_id}**."];
            
            // Si la inserción fue exitosa, resetear los datos del formulario (cantidad_bulto volverá a ser 1 por la inicialización)
            foreach ($product_data as $field => $default_value) {
                 if (get_input_type($field) === 'number') {
                    $product_data[$field] = 0;
                } else {
                    $product_data[$field] = '';
                }
            }

        } catch (PDOException $e) {
            $insert_status = ['success' => false, 'message' => 'Error al insertar en la base de datos: ' . $e->getMessage()];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Insertar Nuevo Producto</title>
    <style>
        /* Estilos simplificados */
        body { font-family: Arial, sans-serif; margin: 20px; background-color: #f4f4f9; }
        .container { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); max-width: 1200px; margin: auto; }
        h1 { color: #333; border-bottom: 2px solid #28a745; padding-bottom: 10px; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 15px; }
        .form-group { display: flex; flex-direction: column; }
        .form-group label { font-weight: bold; margin-bottom: 5px; color: #555; font-size: 14px; }
        .form-group input, .form-group select, .form-group textarea { padding: 10px; border-radius: 4px; border: 1px solid #ccc; width: 100%; box-sizing: border-box; }
        .full-width { grid-column: 1 / -1; }
        .group-section { border: 1px solid #e0e0e0; border-radius: 6px; margin-bottom: 25px; padding: 15px; background-color: #fafafa; }
        .group-title { background-color: #007bff; color: white; padding: 8px 15px; margin: -15px -15px 15px -15px; border-radius: 6px 6px 0 0; font-size: 1.2em; }
        .status-success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; padding: 15px; margin-bottom: 15px; border-radius: 5px; }
        .status-error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; padding: 15px; margin-bottom: 15px; border-radius: 5px; }
        
        <?php if (!empty($selected_tipo)): // Resaltar campos precargados ?>
            <?php foreach (TYPE_FIELDS_TO_TRANSFER as $field): ?>
                #<?php echo $field; ?> {
                    background-color: #e6ffe6 !important; 
                    border-color: #4CAF50 !important;
                }
            <?php endforeach; ?>
        <?php endif; ?>
    </style>
</head>
<body>

<div class="container">
    <h1>Insertar Nuevo Producto en la Base de Datos</h1>

    <?php if (isset($error_message)): ?>
        <div class="status-error">Error Crítico: <?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <?php if ($insert_status): ?>
        <div class="status-<?php echo $insert_status['success'] ? 'success' : 'error'; ?>">
            <?php echo $insert_status['message']; ?>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($selected_tipo)): ?>
        <div class="status-success" style="background-color: #fff3cd; color: #856404; border-color: #ffeeba;">
            **Tipo seleccionado:** `<?php echo htmlspecialchars($selected_tipo); ?>`. El formulario ha sido precargado con los valores de la tabla `tipo`.
        </div>
    <?php endif; ?>

    <?php if ($pdo): ?>
    <form method="POST" action="insertar_productos_nuevos.php">
        
        <?php foreach (FIELD_GROUPS as $group_title => $fields): ?>
            <div class="group-section">
                <div class="group-title"><?php echo $group_title; ?></div>
                <div class="form-grid">
                    <?php foreach ($fields as $field): 
                        if (in_array($field, EXCLUDE_FIELDS)) continue;
                        $label = toTitleCase($field);
                        $input_type = get_input_type($field);
                        $is_required = in_array($field, ['producto', 'tipo', 'fabrica']); 
                        // Aseguramos que el valor actual se obtenga correctamente
                        $current_value = $product_data[$field] ?? ''; 
                        
                        $is_full_width = in_array($field, ['descripcion', 'caracteristicas', 'product_description']);
                    ?>
                        <div class="form-group <?php echo $is_full_width ? 'full-width' : ''; ?>">
                            <label for="<?php echo $field; ?>">
                                <?php echo $label; ?> <?php echo $is_required ? '*' : ''; ?>
                            </label>
                            
                            <?php if ($field === 'tipo'): // Dropdown para Tipo - SOLUCIÓN PARA RECARGA: onchange directo ?>
                                <select id="<?php echo $field; ?>" name="<?php echo $field; ?>" <?php echo $is_required ? 'required' : ''; ?>
                                    onchange="if(this.value){ window.location.href='insertar_productos_nuevos.php?tipo=' + encodeURIComponent(this.value) } else { window.location.href='insertar_productos_nuevos.php' }">
                                    <option value="">-- Seleccione un Tipo --</option>
                                    <?php foreach ($types as $tipo_option): ?>
                                        <option value="<?php echo htmlspecialchars($tipo_option); ?>" <?php echo ($current_value === $tipo_option) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($tipo_option); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                            <?php elseif ($field === 'fabrica'): // Dropdown para Fábrica ?>
                                <select id="<?php echo $field; ?>" name="<?php echo $field; ?>" <?php echo $is_required ? 'required' : ''; ?>>
                                    <option value="">-- Seleccione Fábrica / Marca --</option>
                                    <?php foreach ($marcas as $marca_option): ?>
                                        <option value="<?php echo htmlspecialchars($marca_option); ?>" <?php echo ($current_value === $marca_option) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($marca_option); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                            <?php elseif ($input_type === 'textarea'): // Textarea para campos largos ?>
                                <textarea id="<?php echo $field; ?>" name="<?php echo $field; ?>" rows="3" <?php echo $is_required ? 'required' : ''; ?>><?php echo htmlspecialchars($current_value); ?></textarea>

                            <?php elseif ($input_type === 'number'): // Input para números ?>
                                <input type="number" step="any" id="<?php echo $field; ?>" name="<?php echo $field; ?>" value="<?php echo htmlspecialchars($current_value); ?>" <?php echo $is_required ? 'required' : ''; ?>>

                            <?php elseif ($field === 'activo' || $field === 'elegida' || $field === 'abs'): // Select para booleanos simples ?>
                                <select id="<?php echo $field; ?>" name="<?php echo $field; ?>">
                                    <option value="SI" <?php echo ($current_value === 'SI') ? 'selected' : ''; ?>>SI</option>
                                    <option value="NO" <?php echo ($current_value === 'NO' || $current_value === '') ? 'selected' : ''; ?>>NO</option>
                                </select>

                            <?php else: // Input de texto por defecto ?>
                                <input type="text" id="<?php echo $field; ?>" name="<?php echo $field; ?>" value="<?php echo htmlspecialchars($current_value); ?>" <?php echo $is_required ? 'required' : ''; ?>>

                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>

        <div class="actions">
            <button type="submit">Guardar Producto</button>
            <a href="editar_productos.php">Volver a Listado de Productos</a>
        </div>
    </form>
    <?php endif; ?>
</div>

</body>
</html>