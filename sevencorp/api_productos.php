<?php
// ====================================================
// Configuración de la Base de Datos
// ¡IMPORTANTE! Reemplaza estos valores con tus credenciales reales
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
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error de conexión a la base de datos: ' . $e->getMessage()]);
    exit;
}

// ----------------------------------------------------
// FUNCIONES DE LECTURA (GET)
// ----------------------------------------------------

function getUniqueTypes($pdo) {
    try {
        $stmt = $pdo->query("SELECT tipo FROM tipo ORDER BY tipo ASC");
        $types = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
        return ['success' => true, 'types' => $types];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Error al obtener tipos: ' . $e->getMessage()];
    }
}

function getUniqueMarcas($pdo) {
    try {
        $stmt = $pdo->query("SELECT DISTINCT marca FROM tab_modelos WHERE marca IS NOT NULL AND marca != '' ORDER BY marca ASC");
        $marcas = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
        return ['success' => true, 'marcas' => $marcas];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Error al obtener marcas: ' . $e->getMessage()];
    }
}

function getUniqueModels($pdo) {
    try {
        $stmt = $pdo->query("SELECT DISTINCT modelo FROM tab_modelos WHERE modelo IS NOT NULL AND modelo != '' ORDER BY modelo ASC"); 
        $models = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
        return ['success' => true, 'models' => $models];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Error al obtener modelos: ' . $e->getMessage()];
    }
}

function getModelsByMarca($pdo, $marca) {
    if (empty($marca)) {
        return getUniqueModels($pdo);
    }
    try {
        $sql = "SELECT DISTINCT modelo FROM tab_modelos WHERE marca = ? AND modelo IS NOT NULL AND modelo != '' ORDER BY modelo ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$marca]);
        $models = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
        return ['success' => true, 'models' => $models];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Error al obtener modelos por marca: ' . $e->getMessage()];
    }
}

function searchProducts($pdo, $tipo, $fabrica, $modelo) {
    // MODIFICACIÓN: Se añaden los 3 campos extra a la selección.
    $sql = "SELECT id_producto, producto, descripcion, 
                   diametro_externo, altura, diametro_interno, 
                   fabrica, modelo, precio_cif, cantidad_existencia ,cantidad_existencia_almacen
            FROM tab_productos 
            WHERE 1=1 
            AND tipo != 'FILTRO'"; 

    $params = [];

    if (!empty($tipo)) {
        $sql .= " AND tipo = ?";
        $params[] = $tipo;
    }
    
    // Búsqueda flexible de Fábrica (campo 'fabrica' O 'descripcion')
    if (!empty($fabrica)) {
        $sql .= " AND (fabrica = ? OR descripcion LIKE ?)"; 
        $params[] = $fabrica; 
        $params[] = "%" . $fabrica . "%";
    }
    
    // Búsqueda flexible de Modelo (campo 'modelo' O 'descripcion')
    if (!empty($modelo)) {
        $sql .= " AND (modelo = ? OR descripcion LIKE ?)"; 
        $params[] = $modelo; 
        $params[] = "%" . $modelo . "%";
    }

    $sql .= " LIMIT 1000";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return ['success' => true, 'productos' => $productos];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Error en la búsqueda de productos: ' . $e->getMessage()];
    }
}

function getProductById($pdo, $id_producto) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM tab_productos WHERE id_producto = ?");
        $stmt->execute([$id_producto]);
        $producto = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($producto) {
            return ['success' => true, 'producto' => $producto];
        } else {
            return ['success' => false, 'message' => 'Producto no encontrado.'];
        }
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Error al obtener el detalle del producto: ' . $e->getMessage()];
    }
}

// ----------------------------------------------------
// FUNCIONES DE ACTUALIZACIÓN (POST)
// ----------------------------------------------------

// 1. Función de corrección masiva para Fábrica
function bulkUpdateFabrica($pdo, $productos_ids, $fabrica_value) {
    if (empty($productos_ids) || empty($fabrica_value)) {
        return ['success' => false, 'message' => 'Faltan IDs de producto o el valor de Fábrica para la actualización.'];
    }

    $placeholders = implode(',', array_fill(0, count($productos_ids), '?'));
    
    // Actualiza SÓLO SI el campo 'fabrica' es NULL o tiene solo espacios (usando TRIM)
    $sql = "UPDATE tab_productos SET fabrica = ? WHERE id_producto IN ($placeholders) AND (fabrica IS NULL OR TRIM(fabrica) = '')";
    
    $params = array_merge([$fabrica_value], $productos_ids);

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return ['success' => true, 'message' => "Se corrigieron automáticamente {$stmt->rowCount()} registros vacíos con la Fábrica: {$fabrica_value}."];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Error en la actualización masiva de Fábrica: ' . $e->getMessage()];
    }
}

// 2. Función de corrección masiva para Modelo
function bulkUpdateModelo($pdo, $productos_ids, $modelo_value) {
    if (empty($productos_ids) || empty($modelo_value)) {
        return ['success' => false, 'message' => 'Faltan IDs de producto o el valor de Modelo para la actualización.'];
    }

    $placeholders = implode(',', array_fill(0, count($productos_ids), '?'));
    
    // Actualiza SÓLO SI el campo 'modelo' es NULL o tiene solo espacios (usando TRIM)
    $sql = "UPDATE tab_productos SET modelo = ? WHERE id_producto IN ($placeholders) AND (modelo IS NULL OR TRIM(modelo) = '')";
    
    $params = array_merge([$modelo_value], $productos_ids);

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return ['success' => true, 'message' => "Se corrigieron automáticamente {$stmt->rowCount()} registros vacíos con el Modelo: {$modelo_value}."];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Error en la actualización masiva de Modelo: ' . $e->getMessage()];
    }
}


// ----------------------------------------------------
// MANEJO DE REQUESTS GET
// ----------------------------------------------------

if (isset($_GET['action']) && $_SERVER['REQUEST_METHOD'] === 'GET') {
    header('Content-Type: application/json');
    $action = $_GET['action'];

    switch ($action) {
        case 'get_types':
            echo json_encode(getUniqueTypes($pdo));
            break;
        case 'get_marcas':
            echo json_encode(getUniqueMarcas($pdo));
            break;
        case 'get_models':
            echo json_encode(getUniqueModels($pdo));
            break;
        case 'get_models_by_marca':
            $marca = $_GET['marca'] ?? '';
            echo json_encode(getModelsByMarca($pdo, $marca));
            break;
        case 'search_products':
            $tipo = $_GET['tipo'] ?? '';
            $fabrica = $_GET['fabrica'] ?? '';
            $modelo = $_GET['modelo'] ?? '';
            echo json_encode(searchProducts($pdo, $tipo, $fabrica, $modelo));
            break;
        // Manejadores explícitos para acciones POST recibidas erróneamente como GET
        case 'bulk_update_fabrica':
        case 'bulk_update_modelo':
            http_response_code(405); // Método No Permitido
            echo json_encode(['success' => false, 'message' => "Error: La acción '{$action}' debe ser solicitada mediante el método POST."]);
            break;
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Acción GET no válida.']);
    }
    exit;
}

if (isset($_GET['id_producto']) && $_SERVER['REQUEST_METHOD'] === 'GET') {
    header('Content-Type: application/json');
    echo json_encode(getProductById($pdo, $_GET['id_producto']));
    exit;
}

// ----------------------------------------------------
// MANEJO DE REQUESTS POST
// ----------------------------------------------------

$is_json_post = (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false);

// HANDLER POST: Actualización Masiva (Para la autocorrección de Fábrica)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'bulk_update_fabrica') {
    header('Content-Type: application/json');
    
    if (!$is_json_post) {
        http_response_code(415); // Unsupported Media Type
        echo json_encode(['success' => false, 'message' => 'Tipo de contenido incorrecto. Debe ser application/json.']);
        exit;
    }
    
    $data = json_decode(file_get_contents("php://input"), true);
    
    $ids = $data['ids'] ?? [];
    $fabrica = $data['fabrica'] ?? '';

    $clean_ids = array_filter($ids, 'is_numeric');

    if (empty($clean_ids) || empty($fabrica)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Datos faltantes o incorrectos para la autocorrección de Fábrica.']);
        exit;
    }

    $response = bulkUpdateFabrica($pdo, $clean_ids, $fabrica);
    echo json_encode($response);
    exit;
}

// HANDLER POST: Actualización Masiva (Para la autocorrección de Modelo)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'bulk_update_modelo') {
    header('Content-Type: application/json');
    
    if (!$is_json_post) {
        http_response_code(415); // Unsupported Media Type
        echo json_encode(['success' => false, 'message' => 'Tipo de contenido incorrecto. Debe ser application/json.']);
        exit;
    }

    $data = json_decode(file_get_contents("php://input"), true);
    
    $ids = $data['ids'] ?? [];
    $modelo = $data['modelo'] ?? '';

    $clean_ids = array_filter($ids, 'is_numeric');
    
    if (empty($clean_ids) || empty($modelo)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Datos faltantes o incorrectos para la autocorrección de Modelo.']);
        exit;
    }

    $response = bulkUpdateModelo($pdo, $clean_ids, $modelo);
    echo json_encode($response);
    exit;
}

// HANDLER POST: Actualización de un producto individual (Se ejecuta si no fue ninguna acción de bulk)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    // Comprobación de que no es una acción POST no implementada
    if (isset($_GET['action'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => "Error: La acción POST '{$_GET['action']}' no está implementada para la actualización individual o no usa el Content-Type correcto."]);
        exit;
    }
    
    // --- Lógica de Actualización de Producto Individual ---
    if (!$is_json_post) {
        http_response_code(415);
        echo json_encode(['success' => false, 'message' => 'Tipo de contenido no soportado. Debe ser application/json.']);
        exit;
    }

    $data = json_decode(file_get_contents("php://input"), true);

    if (!isset($data['id_producto']) || empty($data['id_producto'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID de producto requerido para guardar.']);
        exit;
    }

    $id_producto = $data['id_producto'];
    unset($data['id_producto']); 

    $setClauses = [];
    $params = [];
    $readOnlyFields = ['fecha_reg', 'hora_reg', 'id_usuario']; 

    foreach ($data as $key => $value) {
        if (!in_array($key, $readOnlyFields)) {
            $setClauses[] = "`$key` = ?";
            $params[] = $value; 
        }
    }

    if (empty($setClauses)) {
        echo json_encode(['success' => true, 'message' => 'Los datos ya estaban actualizados o no hubo cambios.']);
        exit;
    }

    $sql = "UPDATE tab_productos SET " . implode(', ', $setClauses) . " WHERE id_producto = ?";
    $params[] = $id_producto;

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Producto actualizado con éxito.']);
        } else {
            echo json_encode(['success' => true, 'message' => 'Los datos ya estaban actualizados o no hubo cambios.']);
        }
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error al ejecutar la actualización: ' . $e->getMessage()]);
    }
    exit;
}
?>