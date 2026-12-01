<?php 
// --- CONEXIÓN BASE DE DATOS (Mismo esquema que empaque.php) ---
$usuario_db = 'root';
$contrasena_db = '';
require_once __DIR__ . '/includes/comisiones_sync.php';
try {
    $pdo_conn = new ComisionesSyncPDO('mysql:host=localhost;dbname=venezon', $usuario_db, $contrasena_db);
    $pdo_conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo_conn->exec("SET NAMES 'utf8mb4'");
} catch (PDOException $e) { die("Error de conexión."); }

// --- LÓGICA DE GUARDADO DE COORDENADAS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_coords') {
    try {
        // Guardamos las coordenadas en campos de la tabla productos
        $stmt = $pdo_conn->prepare("UPDATE tab_productos SET 
            x_tipo = :x_img, y_tipo = :y_img, scale_tipo = :s_img,
            x_tipo2 = :x_logo, y_tipo2 = :y_logo, scale_tipo2 = :s_logo,
            eti_cod_x = :x_txt, eti_cod_y = :y_txt, eti_cod_s = :s_txt 
            WHERE producto = :id");
        $stmt->execute([
            'x_img' => $_POST['x_img'], 'y_img' => $_POST['y_img'], 's_img' => $_POST['s_img'],
            'x_logo' => $_POST['x_logo'], 'y_logo' => $_POST['y_logo'], 's_logo' => $_POST['s_logo'],
            'x_txt' => $_POST['x_txt'], 'y_txt' => $_POST['y_txt'], 's_txt' => $_POST['s_txt'],
            'id' => $_POST['id']
        ]);
        echo "OK";
    } catch (Exception $e) { echo "Error: " . $e->getMessage(); }
    exit;
}

// --- CAPTURA DE DATOS DEL PRODUCTO ---
$id_pro = isset($_GET['producto']) ? trim($_GET['producto']) : '';
$reg = null;
if ($id_pro != '') {
    $stmt = $pdo_conn->prepare("SELECT * FROM tab_productos WHERE producto = :id LIMIT 1");
    $stmt->execute(['id' => $id_pro]);
    $reg = $stmt->fetch(PDO::FETCH_ASSOC);
}

function imgToBase64($url) {
    $data = @file_get_contents($url);
    return $data ? 'data:image/png;base64,' . base64_encode($data) : "";
}

// Recursos de Imagen
$logo_base64 = imgToBase64("imagen/brand_logo.png");
$tipo_img = ($reg) ? strtoupper($reg['tipo']) : "FILTRO";
$img_prod_base64 = imgToBase64("imagen/$tipo_img.png");

// Datos de texto
$equivalencia = $reg['equivalencia'] ?? 'PHBA, 99915 YZZD2';
$descripcion = $reg['descripcion'] ?? 'TOYA CAMRY 2007-2011';

// Posiciones iniciales (desde DB o defecto)
$si = $reg['scale_tipo'] ?? 1.0; $xi = $reg['x_tipo'] ?? 0; $yi = $reg['y_tipo'] ?? 0;
$sl = $reg['scale_tipo2'] ?? 1.0; $xl = $reg['x_tipo2'] ?? 0; $yl = $reg['y_tipo2'] ?? 0;
$st = $reg['eti_cod_s'] ?? 1.0; $xt = $reg['eti_cod_x'] ?? 0; $yt = $reg['eti_cod_y'] ?? 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editor de Etiqueta ONE4CARS</title>
    <style>
        body { background: #1a1a1a; color: #eee; margin: 0; font-family: 'Segoe UI', sans-serif; display: flex; flex-direction: column; height: 100vh; overflow: hidden; }
        .top-bar { background: #333; height: 50px; display: flex; align-items: center; padding: 0 20px; gap: 15px; border-bottom: 2px solid #f3ae0d; }
        .workspace { flex: 1; display: flex; overflow: hidden; }
        .controls { width: 320px; background: #252525; border-right: 1px solid #444; padding: 20px; overflow-y: auto; }
        .artboard { flex: 1; display: flex; justify-content: center; align-items: center; background: #111; padding: 20px; }
        .control-group { background: #333; padding: 12px; border-radius: 6px; margin-bottom: 15px; border: 1px solid #444; }
        .control-group h4 { margin: 0 0 10px 0; color: #f3ae0d; font-size: 12px; text-transform: uppercase; }
        label { display: block; font-size: 10px; color: #aaa; margin-bottom: 5px; }
        input[type="range"] { width: 100%; accent-color: #f3ae0d; margin-bottom: 10px; }
        .btn-save { background: #28a745; color: white; border: none; padding: 12px; width: 100%; border-radius: 4px; cursor: pointer; font-weight: bold; }
        .btn-ai { background: #f3ae0d; color: black; border: none; padding: 8px 15px; border-radius: 4px; cursor: pointer; font-weight: bold; }
        svg { background: white; box-shadow: 0 0 40px rgba(0,0,0,0.7); max-width: 100%; height: auto; }
    </style>
</head>
<body>

<div class="top-bar">
    <span style="color: #f3ae0d; font-weight: 900; font-size: 20px;">LABEL STUDIO</span>
    <form method="GET" style="display:flex; gap:10px;">
        <input type="text" name="producto" value="<?php echo $id_pro; ?>" placeholder="Código...">
        <button type="submit" class="btn-ai" style="background:#eee">CARGAR</button>
    </form>
    <button onclick="descargarSVG()" class="btn-ai" style="margin-left:auto">EXPORTAR PARA ILLUSTRATOR</button>
</div>

<div class="workspace">
    <div class="controls">
        <!-- Control Imagen Producto -->
        <div class="control-group">
            <h4>Imagen Producto</h4>
            <label>Escala</label><input type="range" id="si" min="0.2" max="2.5" step="0.01" value="<?php echo $si; ?>">
            <label>Mover X</label><input type="range" id="xi" min="-300" max="300" step="1" value="<?php echo $xi; ?>">
            <label>Mover Y</label><input type="range" id="yi" min="-300" max="300" step="1" value="<?php echo $yi; ?>">
        </div>

        <!-- Control Logo -->
        <div class="control-group">
            <h4>Logo Marca</h4>
            <label>Escala</label><input type="range" id="sl" min="0.2" max="2" step="0.01" value="<?php echo $sl; ?>">
            <label>Mover X</label><input type="range" id="xl" min="-300" max="300" step="1" value="<?php echo $xl; ?>">
            <label>Mover Y</label><input type="range" id="yl" min="-300" max="300" step="1" value="<?php echo $yl; ?>">
        </div>

        <!-- Control Textos -->
        <div class="control-group">
            <h4>Bloque de Textos</h4>
            <label>Escala</label><input type="range" id="st" min="0.5" max="1.5" step="0.01" value="<?php echo $st; ?>">
            <label>Mover X</label><input type="range" id="xt" min="-200" max="200" step="1" value="<?php echo $xt; ?>">
            <label>Mover Y</label><input type="range" id="yt" min="-200" max="200" step="1" value="<?php echo $yt; ?>">
        </div>

        <button onclick="guardarTodo()" class="btn-save">GUARDAR CONFIGURACIÓN</button>
    </div>

    <div class="artboard">
        <?php if($reg): ?>
        <svg id="svgEtiqueta" width="800" height="600" viewBox="0 0 800 600" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <pattern id="hex" x="0" y="0" width="15" height="15" patternUnits="userSpaceOnUse">
                    <path d="M7.5 0 L15 3.75 L15 11.25 L7.5 15 L0 11.25 L0 3.75 Z" fill="none" stroke="#222" stroke-width="0.5"/>
                </pattern>
                <linearGradient id="gold" x1="0%" y1="0%" x2="0%" y2="100%">
                    <stop offset="0%" style="stop-color:#fbc211" />
                    <stop offset="100%" style="stop-color:#d49200" />
                </linearGradient>
            </defs>

            <!-- FONDO DERECHO (Negro con textura) -->
            <rect x="360" y="30" width="410" height="540" fill="#0a0a0a" />
            <rect x="360" y="30" width="410" height="540" fill="url(#hex)" />

            <!-- FONDO IZQUIERDO (Dorado) -->
            <rect x="30" y="30" width="330" height="540" fill="url(#gold)" />

            <!-- BLOQUES EQUIVALENTS (Fijos pero escalables con el grupo de textos) -->
            <g id="grupo-textos" transform="translate(<?php echo $xt; ?>, <?php echo $yt; ?>) scale(<?php echo $st; ?>)" style="transform-origin: 180px 300px;">
                <!-- Bloque 1 -->
                <g transform="translate(50, 90)">
                    <path d="M0,0 H270 L285,15 V70 L270,85 H0 Z" fill="black" />
                    <text x="15" y="35" font-family="Arial, sans-serif" font-weight="bold" font-size="16" fill="#f3ae0d">EQUIVALENTS:</text>
                    <text x="15" y="65" font-family="Arial, sans-serif" font-weight="bold" font-size="20" fill="white"><?php echo $equivalencia; ?></text>
                </g>
                <!-- Bloque 2 -->
                <g transform="translate(50, 200)">
                    <path d="M0,0 H270 L285,15 V70 L270,85 H0 Z" fill="black" />
                    <text x="15" y="35" font-family="Arial, sans-serif" font-weight="bold" font-size="16" fill="#f3ae0d">EQUIVALENTS:</text>
                    <text x="15" y="65" font-family="Arial, sans-serif" font-weight="bold" font-size="20" fill="white"><?php echo $equivalencia; ?></text>
                </g>
                <!-- Aplicación -->
                <g transform="translate(50, 360)" font-family="Arial Black, sans-serif">
                    <text x="0" y="0" font-size="28" fill="black">IPIN: <?php echo $id_pro; ?></text>
                    <line x1="0" y1="10" x2="280" y2="10" stroke="black" stroke-width="3" />
                    <text x="0" y="45" font-size="18" fill="black">CROSS REF:</text>
                    <text x="0" y="75" font-size="20" fill="black"><?php echo $equivalencia; ?></text>
                    <line x1="0" y1="85" x2="330" y2="85" stroke="black" stroke-width="3" />
                    <text x="0" y="120" font-size="18" fill="black">APPLICATION:</text>
                    <text x="0" y="145" font-size="20" fill="black"><?php echo $descripcion; ?></text>
                </g>
            </g>

            <!-- LOGO DINÁMICO -->
            <g id="grupo-logo" transform="translate(<?php echo $xl; ?>, <?php echo $yl; ?>) scale(<?php echo $sl; ?>)" style="transform-origin: 580px 100px;">
                <image xlink:href="<?php echo $logo_base64; ?>" x="400" y="60" width="360" height="90" preserveAspectRatio="xMidYMid meet" />
            </g>

            <!-- TÍTULO PRODUCTO -->
            <text x="390" y="220" font-family="Arial, sans-serif" font-style="italic" font-weight="bold" font-size="35" fill="white"><?php echo strtoupper($tipo_img); ?> FILTER</text>

            <!-- IMAGEN PRODUCTO DINÁMICA -->
            <g id="grupo-imagen" transform="translate(<?php echo $xi; ?>, <?php echo $yi; ?>) scale(<?php echo $si; ?>)" style="transform-origin: 580px 400px;">
                <image xlink:href="<?php echo $img_prod_base64; ?>" x="430" y="250" width="300" height="300" preserveAspectRatio="xMidYMid meet" />
            </g>

            <!-- DECORACIÓN CURVAS -->
            <path d="M360,280 Q500,320 800,250" stroke="#f3ae0d" stroke-width="5" fill="none" />
            <path d="M360,500 Q550,550 800,500" stroke="#f3ae0d" stroke-width="8" fill="none" opacity="0.6" />
        </svg>
        <?php else: ?>
            <p style="color:white">Por favor, ingrese un código de producto válido.</p>
        <?php endif; ?>
    </div>
</div>

<script>
function actualizar() {
    // Imagen Producto
    const si = document.getElementById('si').value;
    const xi = document.getElementById('xi').value;
    const yi = document.getElementById('yi').value;
    document.getElementById('grupo-imagen').setAttribute('transform', `translate(${xi}, ${yi}) scale(${si})`);

    // Logo
    const sl = document.getElementById('sl').value;
    const xl = document.getElementById('xl').value;
    const yl = document.getElementById('yl').value;
    document.getElementById('grupo-logo').setAttribute('transform', `translate(${xl}, ${yl}) scale(${sl})`);

    // Textos
    const st = document.getElementById('st').value;
    const xt = document.getElementById('xt').value;
    const yt = document.getElementById('yt').value;
    document.getElementById('grupo-textos').setAttribute('transform', `translate(${xt}, ${yt}) scale(${st})`);
}

function guardarTodo() {
    const fd = new FormData();
    fd.append('action', 'save_coords');
    fd.append('id', '<?php echo $id_pro; ?>');
    fd.append('s_img', document.getElementById('si').value);
    fd.append('x_img', document.getElementById('xi').value);
    fd.append('y_img', document.getElementById('yi').value);
    fd.append('s_logo', document.getElementById('sl').value);
    fd.append('x_logo', document.getElementById('xl').value);
    fd.append('y_logo', document.getElementById('yl').value);
    fd.append('s_txt', document.getElementById('st').value);
    fd.append('x_txt', document.getElementById('xt').value);
    fd.append('y_txt', document.getElementById('yt').value);

    fetch(window.location.href, { method: 'POST', body: fd })
    .then(r => r.text())
    .then(res => { if(res.trim()==="OK") alert("¡Guardado con éxito!"); else alert("Error al guardar: "+res); });
}

function descargarSVG() {
    const svg = document.getElementById("svgEtiqueta");
    const serializer = new XMLSerializer();
    const svgData = serializer.serializeToString(svg);
    const blob = new Blob([svgData], {type: 'image/svg+xml;charset=utf-8'});
    const a = document.createElement("a");
    a.href = URL.createObjectURL(blob);
    a.download = "Etiqueta_<?php echo $id_pro; ?>.svg";
    a.click();
}

document.querySelectorAll('input[type="range"]').forEach(i => i.addEventListener('input', actualizar));
</script>
</body>
</html>