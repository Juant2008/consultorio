<?php 
// =============================================================================
// ONE4CARS - GLOBAL BRAND PACKAGING RENDERER (PHP 8 FIXED VERSION)
// Generador de Diseño con Textos Técnicos Completos y Tipos de Datos Corregidos
// =============================================================================

// --- CONEXIÓN BASE DE DATOS ---
$usuario_db = 'root';
$contrasena_db = '';
require_once __DIR__ . '/includes/comisiones_sync.php';
try {
    $pdo_conn = new ComisionesSyncPDO('mysql:host=localhost;dbname=venezon', $usuario_db, $contrasena_db);
    $pdo_conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo_conn->exec("SET NAMES 'utf8mb4'");
} catch (PDOException $e) {
    die("Error de conexión a la base de datos local.");
}

// --- LÓGICA DE GUARDADO ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_config') {
    try {
        $stmt = $pdo_conn->prepare("UPDATE tab_productos SET 
            scale_tipo = :s1, x_tipo = :x1, y_tipo = :y1, 
            scale_tipo2 = :s2, x_tipo2 = :x2, y_tipo2 = :y2 
            WHERE tipo = :tipo_original");
        $stmt->execute([
            's1' => $_POST['s1'], 'x1' => $_POST['x1'], 'y1' => $_POST['y1'],
            's2' => $_POST['s2'], 'x2' => $_POST['x2'], 'y2' => $_POST['y2'],
            'tipo_original' => $_POST['tipo_original']
        ]);
        echo "OK";
    } catch (Exception $e) { echo "Error: " . $e->getMessage(); }
    exit;
}

// --- CAPTURA DE DATOS ---
$id_pro = isset($_GET['producto']) ? trim($_GET['producto']) : '';
$tipo_db = "AUTO PARTS"; 
$codigo = "S/N";
$tipo_original = "";
$largo_real = 0; $ancho_real = 0; $alto_real = 0;
$producto_encontrado = false;
$modo_vertical = false; 
$kilometraje = "10.000 km"; 

function imgToBase64($url) {
    $data = @file_get_contents($url);
    return $data ? 'data:image/png;base64,' . base64_encode($data) : "";
}

$color_rojo = "#981519";
$color_rojo_dark = "#7a1114";
$color_gris_pdf = "#F2F2F2";
$color_gris_etiqueta = "#E6E6E6";

if ($id_pro != '') {
    $stmt = $pdo_conn->prepare("SELECT * FROM tab_productos WHERE producto = :id LIMIT 1");
    $stmt->execute(['id' => $id_pro]);
    $reg = $stmt->fetch(PDO::FETCH_ASSOC);
    if($reg){
        $producto_encontrado = true;
        $escala_dibujo = 20;
        
        // Forzamos que sean números (float) para evitar errores de PHP 8
        $largo_real = (float)($reg['profundidad_empaque'] ?? 0);
        $ancho_real = (float)($reg['ancho_empaque'] ?? 0);
        $alto_real  = (float)($reg['alto_empaque'] ?? 0);
        
        $largo = ($largo_real > 0) ? $largo_real * $escala_dibujo : 300;
        $ancho = ($ancho_real > 0) ? $ancho_real * $escala_dibujo : 40;
        $alto  = ($alto_real > 0) ? $alto_real * $escala_dibujo : 80;
        
        $tipo_original = trim($reg['tipo']);
        $codigo = strtoupper(trim($reg['producto']));
        $s1 = (float)($reg['scale_tipo'] ?? 0.72); $x1 = (float)($reg['x_tipo'] ?? 0); $y1 = (float)($reg['y_tipo'] ?? 0);
        $s2 = (float)($reg['scale_tipo2'] ?? 0.9); $x2 = (float)($reg['x_tipo2'] ?? 0); $y2 = (float)($reg['y_tipo2'] ?? 0);
        
        if (in_array(strtoupper($tipo_original),['FILTRO', 'FILTROGAS', 'FILTROAIRE'])) $modo_vertical = true;
        
        $traducciones =['BOMBA'=>'FUEL PUMPS','CORREA'=>'BELTS','FILTRO'=>'OIL FILTERS','FILTROAIRE'=>'AIR FILTERS','FILTROGAS'=>'FUEL FILTERS'];
        $tipo_db = isset($traducciones[strtoupper($tipo_original)]) ? $traducciones[strtoupper($tipo_original)] : strtoupper($tipo_original);
    }
}

// --- FUNCIÓN PARA SALTO DE LÍNEA EN SVG (Soportada en PHP 8) ---
function wrapText($text, $x, $y, $maxWidth, $fontSize, $lineHeight) {
    $words = explode(' ', $text);
    $lines = [];
    $currentLine = "";
    
    $maxWidth = (float)$maxWidth;
    $fontSize = (float)$fontSize;
    
    foreach ($words as $word) {
        $testLine = $currentLine === "" ? $word : $currentLine . " " . $word;
        // Usamos strlen y multiplicamos por el factor de ancho del caracter
        if (strlen($testLine) * ($fontSize * 0.6) > $maxWidth) {
            $lines[] = $currentLine;
            $currentLine = $word;
        } else {
            $currentLine = $testLine;
        }
    }
    $lines[] = $currentLine;

    $svg = "";
    foreach ($lines as $i => $line) {
        $dy = ($i === 0) ? 0 : $lineHeight;
        $svg .= "<tspan x='$x' dy='$dy' text-anchor='middle'>$line</tspan>";
    }
    return $svg;
}

// --- RENDERIZADO DE CARAS (TIPO-SAFE) ---
function d_cara_premium($x, $y, $w, $h, $logo_brand, $logo_iso, $modo = 'FRONT', $tipo_db = '', $rojo = '', $gris = '', $img_tipo = '', $img_tipo2 = '', $rotacion = 0) {
    // Forzamos tipos numéricos para evitar el error "string / int"
    $x = (float)$x; $y = (float)$y; $w = (float)$w; $h = (float)$h; $rotacion = (float)$rotacion;
    
    $m = $w / 2; 
    $html = "<g transform='translate($x, $y)'>";
    $html .= "<rect width='$m' height='$h' fill='$rojo' />";
    $html .= "<rect width='$m' height='$h' fill='url(#racing)' />";
    $html .= "<rect x='$m' width='$m' height='$h' fill='$gris' />";
    
    $rot_eff = $rotacion;
    if (abs($rot_eff) == 90 || abs($rot_eff) == 270) { 
        $local_w = $h; 
        $local_h = $m; 
    } else { 
        $local_w = $m; 
        $local_h = $h; 
    }
    
    // LADO ROJO (Técnico/Branding)
    $html .= "<g transform='translate(".($m/2).", ".($h/2).") rotate($rot_eff)'>";
    if ($modo == 'FRONT') {
        $html .= "<text y='-".($local_h*0.3)."' fill='white' font-family='Arial Black' font-size='".($local_w*0.15)." ' text-anchor='middle' font-weight='900'>ONE4CARS</text>";
        $html .= "<text y='-".($local_h*0.1)."' fill='white' font-family='Arial' font-size='".($local_w*0.07)." ' text-anchor='middle' font-weight='bold'>HIGH PERFORMANCE OIL FILTER</text>";
        $html .= "<text y='".($local_h*0.1)."' fill='white' font-family='Arial' font-size='".($local_w*0.05)." ' text-anchor='middle' font-style='italic'>Engineered for performance beyond expectations</text>";
        $html .= "<image xlink:href='$logo_iso' x='".(-$local_w*0.2)."' y='".($local_h*0.2)."' width='".($local_w*0.4)."' height='".($local_w*0.4)."' />";
    } elseif ($modo == 'SIDE1') {
        $html .= "<text y='-".($local_h*0.4)."' fill='white' font-family='Arial Black' font-size='".($local_w*0.1)."' text-anchor='middle'>PERFORMANCE</text>";
        $features = ["✔ High Filtration Efficiency", "✔ High Temp Resistance (120°C)", "✔ Durable Anti-Drain Valve", "✔ Heavy-Duty Steel Case", "✔ Optimized Oil Flow"];
        foreach($features as $i => $f) {
            $html .= "<text y='".(-($local_h*0.2) + ($i*$local_h*0.1))."' fill='white' font-family='Arial' font-size='".($local_w*0.06)."' text-anchor='start' x='".(-$local_w*0.4)."'>$f</text>";
        }
    } elseif ($modo == 'SIDE2') {
        $html .= "<text y='-".($local_h*0.4)."' fill='white' font-family='Arial Black' font-size='".($local_w*0.1)."' text-anchor='middle'>MATERIALS</text>";
        $mats = ["Media: Phenolic Resin", "Seal: Nitrile Rubber (NBR)", "Valve: High-resistance NBR", "Spring: Heat-treated Steel"];
        foreach($mats as $i => $m_text) {
            $html .= "<text y='".(-($local_h*0.2) + ($i*$local_h*0.1))."' fill='white' font-family='Arial' font-size='".($local_w*0.06)."' text-anchor='start' x='".(-$local_w*0.4)."'>$m_text</text>";
        }
    } elseif ($modo == 'BACK') {
        $html .= "<text y='-".($local_h*0.4)."' fill='white' font-family='Arial Black' font-size='".($local_w*0.08)."' text-anchor='middle'>ABOUT ONE4CARS</text>";
        $about = "High-performance filtration systems designed to protect modern engines under demanding conditions.";
        $html .= "<text y='-".($local_h*0.25)."' fill='white' font-family='Arial' font-size='".($local_w*0.05)."' text-anchor='middle'><tspan x='0' dy='0'>".wrapText($about, 0, 0, $local_w*0.8, 10, 12)."</tspan></text>";
        $html .= "<text y='".($local_h*0.1)."' fill='white' font-family='Arial' font-size='".($local_w*0.06)."' text-anchor='middle' font-weight='bold'>INSTALLATION: Lubricate gasket, tighten 3/4 turn.</text>";
    }
    $html .= "</g>";

    // LADO GRIS (Imagen del Producto)
    $html .= "<g transform='translate(".($m + $m/2).", ".($h/2).") rotate($rot_eff)'>";
    $u_w = $local_w * 0.9; $u_h = $local_h * 0.9;
    $html .= "<text y='-".($u_h*0.4)."' fill='#CC0000' font-family='Arial Black' font-size='".($u_w*0.1)."' text-anchor='middle'>$tipo_db</text>";
    if ($img_tipo != "") $html .= "<image xlink:href='$img_tipo' x='".(-$u_w/2)."' y='-".($u_h*0.1)."' width='$u_w' height='".($u_h*0.6)."' preserveAspectRatio='xMidYMid meet' />";
    if ($logo_brand != "") $html .= "<image xlink:href='$logo_brand' x='".(-$u_w*0.4)."' y='".($u_h*0.2)."' width='".($u_w*0.8)."' height='".($u_h*0.2)."' preserveAspectRatio='xMidYMid meet' />";
    $html .= "</g></g>";
    return $html;
}

// --- RESTO DEL DOCUMENTO (HTML/SVG) ---
$y_f = ($ancho * 2) + ($alto * 2);
$pad = max($largo, $ancho, $alto) * 0.3; 
$min_x = -$ancho - $pad; $min_y = -30 - $pad;
$vb_w = ($largo + $ancho + $pad) - $min_x; $vb_h = ($y_f + 30 + $pad) - $min_y;

$logo_base64 = imgToBase64("imagen/brand_logo.png");
$iso_logo_base64 = imgToBase64("imagen/ISO9001.png");
$qr_base64 = imgToBase64("https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=https://www.one4cars.com/product/$codigo");
$barcode_base64 = imgToBase64("https://bwipjs-api.metafloor.com/?bcid=code128&text=$codigo&scale=3&height=12&includetext=false");
$img_tipo_base64 = imgToBase64("imagen/FILTRO.png"); 
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>ONE4CARS Global Renderer</title>
    <style>
        body { background: #1a1a1a; color: #eee; font-family: 'Inter', sans-serif; margin: 0; display: flex; flex-direction: column; height: 100vh; overflow: hidden; }
        .top-bar { background: #3c3c3c; height: 50px; display: flex; align-items: center; padding: 0 20px; gap: 20px; }
        .workspace { flex: 1; display: flex; overflow: hidden; }
        .controls { width: 300px; background: #252525; padding: 20px; border-right: 1px solid #444; overflow-y: auto; }
        .artboard { flex: 1; display: flex; justify-content: center; align-items: center; background: #222; overflow: auto; }
        #svgCaja { background: white; box-shadow: 0 0 50px rgba(0,0,0,0.8); max-width: 95%; max-height: 85vh; }
        .btn-ai { background: #ff9a00; color: black; border: none; padding: 8px 15px; font-weight: bold; cursor: pointer; }
    </style>
</head>
<body>
<div class="top-bar">
    <span style="color: #ff9a00; font-weight: 900; font-size: 20px;">ONE4CARS GLOBAL DESIGN</span>
    <form method="GET" style="display:flex; gap:10px;">
        <input type="text" name="producto" value="<?php echo htmlspecialchars($id_pro); ?>" placeholder="Código...">
        <button type="submit" class="btn-ai">CARGAR PRODUCTO</button>
    </form>
    <button onclick="descargar()" class="btn-ai" style="margin-left:auto;">EXPORTAR SVG</button>
</div>
<div class="workspace">
    <div class="controls">
        <h3>Controles de Diseño</h3>
        <p style="font-size: 12px; color: #aaa;">Versión corregida para PHP 8.0+.</p>
        <hr>
        <div style="font-size: 13px;">
            <strong>Caras renderizadas:</strong><br>
            1. Frontal (Slogan + Marca)<br>
            2. Posterior (About + Instalación)<br>
            3. Lateral 1 (Performance Specs)<br>
            4. Lateral 2 (Material Specs)
        </div>
    </div>
    <div class="artboard">
        <?php if ($producto_encontrado): ?>
            <svg id="svgCaja" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="<?php echo "$min_x $min_y $vb_w $vb_h"; ?>">
                <defs>
                    <pattern id="racing" x="0" y="0" width="20" height="20" patternUnits="userSpaceOnUse" patternTransform="rotate(15)"><rect width="10" height="10" fill="<?php echo $color_rojo_dark; ?>" opacity="0.4"/><rect x="10" y="10" width="10" height="10" fill="<?php echo $color_rojo_dark; ?>" opacity="0.4"/></pattern>
                </defs>
                <g id="diseno-completo">
                    <?php 
                    // Llamadas a d_cara_premium con casting explícito
                    echo d_cara_premium(0, 0, $largo, $ancho, $logo_base64, $iso_logo_base64, 'FRONT', $tipo_db, $color_rojo, $color_gris_pdf, $img_tipo_base64, '', 0);
                    echo d_cara_premium(0, $ancho, $largo, $alto, $logo_base64, $iso_logo_base64, 'BACK', $tipo_db, $color_rojo, $color_gris_pdf, $img_tipo_base64, '', 0);
                    echo d_cara_premium(0, ($ancho+$alto), $largo, $ancho, $logo_base64, $iso_logo_base64, 'SIDE1', $tipo_db, $color_rojo, $color_gris_pdf, $img_tipo_base64, '', 180);
                    echo d_cara_premium(0, ($ancho*2+$alto), $largo, $alto, $logo_base64, $iso_logo_base64, 'SIDE2', $tipo_db, $color_rojo, $color_gris_pdf, $img_tipo_base64, '', 180);
                    ?>
                    <g fill="none" stroke-width="0.7">
                        <path stroke="#ff0000" d="M0,0 H<?php echo $largo; ?> M0,0 v-15 l10,-10 h<?php echo $largo; ?> l10,10 v15 M<?php echo $largo; ?>,0 V<?php echo $y_f; ?> L<?php echo $largo*0.9; ?>,<?php echo $y_f+20; ?> H<?php echo $largo*0.1; ?> L0,<?php echo $y_f; ?> V0" />
                    </g>
                </g>
            </svg>
        <?php else: ?>
            <div style="color: white; text-align: center;">
                <h2>Cargue un producto para ver el diseño</h2>
                <p>Use el buscador de la parte superior</p>
            </div>
        <?php endif; ?>
    </div>
</div>
<script>
function descargar() {
    const svg = document.getElementById("svgCaja"); 
    const serializer = new XMLSerializer(); 
    const svgData = serializer.serializeToString(svg);
    const blob = new Blob([svgData], {type: 'image/svg+xml;charset=utf-8'}); 
    const a = document.createElement("a");
    a.href = URL.createObjectURL(blob); 
    a.download = "ONE4CARS_Global_Design.svg"; 
    a.click();
}
</script>
</body>
</html>