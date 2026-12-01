<?php 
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

// --- LÓGICA DE GUARDADO PERMANENTE (CONFIGURACIÓN DE TIPO) ---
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
$kilometraje = "100.000 km"; 
$es_filtro_producto = false;

function imgToBase64($url) {
    $data = @file_get_contents($url);
    return $data ? 'data:image/png;base64,' . base64_encode($data) : "";
}

$diez_base64     = imgToBase64("imagen/DIEZ.png");
$veinte_base64   = imgToBase64("imagen/VEINTE.png");
$treinta_base64  = imgToBase64("imagen/TREINTA.png");
$cincuenta_base64= imgToBase64("imagen/CINCUENTA.png");
$cien_base64     = imgToBase64("imagen/CIEN.png");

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
        $largo_real = $reg['profundidad_empaque'] ?? 0;
        $ancho_real = $reg['ancho_empaque'] ?? 0;
        $alto_real  = $reg['alto_empaque'] ?? 0;
        $largo = (!empty($largo_real)) ? $largo_real * $escala_dibujo : 300;
        $ancho = (!empty($ancho_real)) ? $ancho_real * $escala_dibujo : 40;
        $alto  = (!empty($alto_real)) ? $alto_real * $escala_dibujo : 80;
        $tipo_original = trim($reg['tipo']);
        $tipo_upper = strtoupper($tipo_original);
        $codigo = strtoupper(trim($reg['producto']));
        $s1 = $reg['scale_tipo'] ?? (in_array($tipo_upper, ['FILTRO', 'ROLINERA']) ? 1.4 : 0.72);
        $x1 = $reg['x_tipo'] ?? 0; $y1 = $reg['y_tipo'] ?? 0;
        $s2 = $reg['scale_tipo2'] ?? (in_array($tipo_upper, ['FILTRO', 'ROLINERA']) ? 1.7 : 0.9);
        $x2 = $reg['x_tipo2'] ?? 0; $y2 = $reg['y_tipo2'] ?? 0;
        if (in_array($tipo_upper, ['FILTRO', 'ROLINERA'])) $es_filtro_producto = true;
        if (in_array($tipo_upper,['FILTRO', 'FILTROSGAS', 'FILTROGAS', 'PUENTECARDAN', 'PUNTATRIPOIDE', 'FILTROAIRE'])) $modo_vertical = true;
        if (in_array($tipo_upper,['FILTRO', 'FILTROAIRE', 'TAPARADIADOR'])) $kilometraje = "10.000 km";
        elseif (in_array($tipo_upper,[ 'FILTROGAS'])) $kilometraje = "20.000 km";
        elseif (in_array($tipo_upper,['ROLINERA', 'BUJIA' , 'CORREA', 'POLEA', 'MUNON' , 'BOMBA', 'CRUCETA', 'LAPIZ', 'TERMINAL'])) $kilometraje = "50.000 km";
        $traducciones =['BOMBA'=>'FUEL PUMPS','CORREA'=>'BELTS','FILTRO'=>'OIL FILTERS','FILTROAIRE'=>'AIR FILTERS','FILTROGAS'=>'FUEL FILTERS','LAPIZ'=>'STABILIZER BAR LINKS','CRUCETA'=>'UNIVERSAL JOINT','ESTOPERA'=>'OIL SEALS','MUNON'=>'BALL JOINT','POLEA'=>'PULLEYS','PUNTATRIPOIDE'=>'CV JOINT','ROLINERA'=>'BEARINGS','TAPARADIADOR'=>'RADIATOR CAPS','TERMINAL'=>'TIE ROD END'];
        $tipo_db = isset($traducciones[$tipo_upper]) ? $traducciones[$tipo_upper] : $tipo_upper;
    }
}

$y_f = ($ancho * 2) + ($alto * 2);
$pad = max($largo, $ancho, $alto) * 0.3; 
$min_x = -$ancho - $pad; $min_y = -30 - $pad;
$vb_w = ($largo + $ancho + $pad) - $min_x; $vb_h = ($y_f + 30 + $pad) - $min_y;

$logo_base64 = ""; $iso_logo_base64 = ""; $qr_base64 = ""; $barcode_base64 = ""; 
$img_tipo_base64 = ""; $img_tipo2_base64 = "";

if ($id_pro != '' && $producto_encontrado) {
    $logo_base64 = imgToBase64("imagen/brand_logo.png");
    $iso_logo_base64 = imgToBase64("imagen/ISO9001.png");
    $qr_base64 = imgToBase64("https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=https://www.one4cars.com/product/$codigo");
    $barcode_base64 = imgToBase64("https://bwipjs-api.metafloor.com/?bcid=code128&text=$codigo&scale=3&height=12&includetext=false");
    $nombres_tipo =[strtoupper($tipo_original) . ".png", strtolower($tipo_original) . ".png"];
    foreach ($nombres_tipo as $nombre) { if (file_exists("imagen/" . $nombre)) { $img_tipo_base64 = imgToBase64("imagen/" . $nombre); break; } }
    $nombres_tipo2 =[strtoupper($tipo_original) . "2.png", strtolower($tipo_original) . "2.png"];
    foreach ($nombres_tipo2 as $nombre2) { if (file_exists("imagen/" . $nombre2)) { $img_tipo2_base64 = imgToBase64("imagen/" . $nombre2); break; } }
}

function d_cara_iso_completa($x, $y, $w, $h, $logo_brand, $logo_iso, $txt_brand, $txt_tipo, $rojo, $gris, $img_tipo, $img_tipo2, $intercalar = 'ISO', $rotacion_base = 0, $modo_vertical = false, $kilometraje = "", $es_filtro = true) {
    $m = $w / 2;
    $html = "<g transform='translate($x, $y)'>";
    $html .= "<rect width='$m' height='$h' fill='url(#grad_rojo_continuo)' />";
$html .= "<rect width='$m' height='$h' fill='url(#pattern_hex)' />";

// Lado Gris (Derecho) con Efecto Técnico
$html .= "<rect x='$m' width='$m' height='$h' fill='url(#grad_gris_metal)' />"; // Fondo metálico
$html .= "<rect x='$m' width='$m' height='$h' fill='url(#pattern_tech)' />";  // Trama de ingeniería

// Añadimos un "Brillo" diagonal para dar acabado premium (Opcional)
$html .= "<rect x='$m' width='$m' height='$h' fill='white' opacity='0.05' />";
$html .= "<rect width='$m' height='$h' fill='url(#grad_rojo_continuo)' />"; 
$html .= "<rect width='$m' height='$h' fill='url(#pattern_hex)' />";
    $html .= "<rect x='$m' width='$m' height='$h' fill='$gris' />";
    $rot_eff = $modo_vertical ? 90 : $rotacion_base;
    if (abs($rot_eff) == 90 || abs($rot_eff) == 270) { $local_w = $h; $local_h = $m; } else { $local_w = $m; $local_h = $h; }
    $cx_red = $m / 2; $cy_red = $h / 2;
    $html .= "<g transform='translate($cx_red, $cy_red) rotate($rot_eff)'>";
    
  if ($intercalar == 'ISO') {
    $iso_size = min($local_w * 0.65, $local_h * 0.35);
    $km_w = $local_w * 0.85;
    $km_h = min($km_w * 0.78, $local_h * 0.20);
    $font_lft = min($local_h * 0.09, $local_w * 0.16);
    $font_wrr = $font_lft * 0.55;
    $gap = $local_h * 0.05;
    $total_h = $iso_size + $km_h + $font_lft + $font_wrr + ($gap * 4);
    $curr_y = -$total_h / 2;
    $html .= "<image xlink:href='$logo_iso' x='".(-$iso_size/2)."' y='$curr_y' width='$iso_size' height='$iso_size' preserveAspectRatio='xMidYMid meet' />";
    $curr_y += $iso_size + $gap;
    $line_w = $local_w * 0.75;
    $html .= "<line x1='".(-$line_w/2)."' y1='$curr_y' x2='".($line_w/2)."' y2='$curr_y' stroke='#FFFFFF' stroke-width='4' opacity='0.9' />";
    $curr_y += $gap * 0.9;
    global $diez_base64, $veinte_base64, $treinta_base64, $cincuenta_base64, $cien_base64;
    $img_km = $cien_base64;
    if ($kilometraje == "10.000 km") $img_km = $diez_base64;
    elseif ($kilometraje == "20.000 km") $img_km = $veinte_base64;
    elseif ($kilometraje == "30.000 km") $img_km = $treinta_base64;
    elseif ($kilometraje == "50.000 km") $img_km = $cincuenta_base64;
    $html .= "<g clip-path='url(#clipKM)'>";
    $html .= "<image xlink:href='$img_km' x='".(-$km_w/2)."' y='$curr_y' width='$km_w' height='$km_h' preserveAspectRatio='xMidYMid meet' filter='url(#whitefilter)' />";
    $html .= "</g>";
    $curr_y += $km_h + $gap * 0.6;
    $html .= "<line x1='".(-$line_w/2)."' y1='$curr_y' x2='".($line_w/2)."' y2='$curr_y' stroke='#FFFFFF' stroke-width='4' opacity='0.9' />";
    $curr_y += $gap;
    $html .= "<text x='0' y='".($curr_y + $font_lft * 0.8)."' fill='#FFFFFF' font-family='Arial Black, sans-serif' font-size='$font_lft' text-anchor='middle' font-weight='900' style='letter-spacing: 2px;'>LIFETIME</text>";
    $curr_y += $font_lft;
    $html .= "<text x='0' y='".($curr_y + $font_wrr * 0.8)."' fill='#FFFFFF' font-family='Arial Black, sans-serif' font-size='$font_wrr' text-anchor='middle' font-weight='700' opacity='0.9' style='letter-spacing: 8px;'>WARRANTY</text>";
} else {
    $pad_w = $local_w * 0.05; $pad_h = $local_h * 0.05;
    $avail_w = $local_w - ($pad_w * 2); $avail_h = $local_h - ($pad_h * 2);
    $font_tipo_rojo = min($avail_w * 0.08, $avail_h * 0.12);
    $img_avail_h = $avail_h - ($font_tipo_rojo * 1.2) - ($avail_h * 0.02);
    if ($img_tipo2 != "") $html .= "<g class='g-tipo2-dyn'><image xlink:href='$img_tipo2' x='".(-$avail_w/2)."' y='".(-$img_avail_h/2)."' width='$avail_w' height='$img_avail_h' preserveAspectRatio='xMidYMid meet' /></g>";
    $font_orig_rojo = min($avail_w * 0.18, $avail_h * 0.09);
    $html .= "<text x='0' y='".(-$local_h/2 + $pad_h + $font_orig_rojo)."' fill='#FFFFFF' font-family='Arial Black, Arial, sans-serif' font-size='$font_orig_rojo' text-anchor='middle' font-weight='900'>ORIGINAL PARTS</text>";
    $est_w_tipo_red = mb_strlen($txt_tipo, 'UTF-8') * $font_tipo_rojo * 0.65;
    $scale_x_red = ($est_w_tipo_red > $avail_w) ? ($avail_w / $est_w_red_tipo_red) : 1;
    $html .= "<g transform='translate(0, ".($local_h/2 - $pad_h).") scale($scale_x_red, 1)'>";
    $html .= "<text x='0' y='0' fill='#FFFFFF' font-family='Arial Black, Arial, sans-serif' font-size='$font_tipo_rojo' text-anchor='middle' font-weight='900'>$txt_tipo</text>";
    $html .= "</g>";
}
$html .= "</g>";
$cx_gris = $m + ($m / 2); $cy_gris = $h / 2;
$html .= "<g transform='translate($cx_gris, $cy_gris) rotate($rot_eff)'>";
$u_w = $local_w * 0.9; $u_h = $local_h * 0.9;
$h_txt_tipo = $u_h * 0.15; $h_brand = $u_h * 0.20; $h_img_main = $u_h * 0.60;
$start_y = -$u_h / 2;
$font_tipo = min($h_txt_tipo * 0.7, $u_w * 0.12);
$est_w_tipo_gris = mb_strlen($txt_tipo, 'UTF-8') * $font_tipo * 0.65;
$scale_x_gris = ($est_w_tipo_gris > $u_w) ? ($u_w / $est_w_tipo_gris) : 1;
$html .= "<g transform='translate(0, ".($start_y + $h_txt_tipo/2).") scale($scale_x_gris, 1)'>";
$html .= "<text x='0' y='0' fill='#CC0000' font-family='Arial Black, Arial, sans-serif' font-size='$font_tipo' text-anchor='middle' font-weight='bold' alignment-baseline='middle'>$txt_tipo</text>";
$html .= "</g>";
if ($img_tipo != "") $html .= "<g class='g-tipo-dyn'><image xlink:href='$img_tipo' x='".(-$u_w/2)."' y='".($start_y + $h_txt_tipo)."' width='$u_w' height='$h_img_main' preserveAspectRatio='xMidYMid meet' /></g>";
if ($logo_brand != "") {
    $brand_y = $start_y + $h_txt_tipo + $h_img_main + ($u_h * 0.05);
    $html .= "<image xlink:href='$logo_brand' x='".(-$u_w*0.4)."' y='$brand_y' width='".($u_w*0.8)."' height='$h_brand' preserveAspectRatio='xMidYMid meet' />";
}
$html .= "</g></g>";
return $html;
}

// --- FUNCIÓN DE ETIQUETA SINCRONIZADA CON CONFIGURACIÓN INDIVIDUAL ---
function get_etiqueta_inner_svg($reg, $logo_base64, $barcode_base64, $color_rojo, $color_rojo_dark, $color_gris, $w = 600, $h = 300) {
    $font_moderna = " 'Lexend Deca', 'Verdana', 'Arial Black', Arial, sans-serif";
    $codigo = strtoupper(trim($reg['producto'])); 
    $raw_equiv = trim(strtoupper($reg['equivalencia'] ?? ''));
    $tipo_original = strtoupper(trim($reg['tipo'] ?? ''));
    $traducciones_tipo =['BOMBA'=>'FUEL PUMPS','CORREA'=>'BELTS','FILTRO'=>'OIL FILTERS','FILTROAIRE'=>'AIR FILTERS','FILTROGAS'=>'FUEL FILTERS','LAPIZ'=>'STABILIZER BAR LINKS','CRUCETA'=>'UNIVERSAL JOINT','ESTOPERA'=>'OIL SEALS','MUNON'=>'BALL JOINT','POLEA'=>'PULLEYS','PUNTATRIPOIDE'=>'CV JOINT','ROLINERA'=>'BEARINGS','TAPARADIADOR'=>'RADIATOR CAPS','TERMINAL'=>'TIE ROD END'];
    $tipo = isset($traducciones_tipo[$tipo_original]) ? $traducciones_tipo[$tipo_original] : $tipo_original;
    $restringidas = array("APLICACIÓN", "APLICACION", "ONE4CARS", "LAPIZ ESTABILIZADOR", "ESTABILIZADOR", "POLEA", "ACANALADA", "LISA", "BOMBA GASOLINA", "BUJIA", "CORREA", "CRUCETA", "ESTOPERA", "FILTRO ACEITE", "FILTRO DE ACEITE", "FILTRO AILTRO AIRE", "FILTRO AIRE", "FILTRO GASOLINA", "MUNON", "MUÑON", "PUENTE CARDAN", "PUNTA TRIPOIDE", "ROLINERA", "TAPA RADIADOR", "TERMINAL", "no background");
    $temp_desc = str_ireplace($restringidas, "", $reg['descripcion'] ?? '');
    $temp_desc = preg_replace('/\s+/', ' ', $temp_desc); 
    $descripcion = mb_strtoupper(trim($temp_desc, ',.- '), 'UTF-8');
    $w_red_top = $w * 0.35; $w_red_bot = $w * 0.42;
    $get_red_w = function($y) use ($w_red_top, $w_red_bot, $h) { return $w_red_top + (($w_red_bot - $w_red_top) * ($y / $h)); };
    $get_red_cx = function($y) use ($get_red_w) { return $get_red_w($y) / 2; };
    $pad_x = $w * 0.05; $right_start = $w_red_bot + ($w * 0.02); 
    $right_w = $w - $right_start - $pad_x; $rx_center = $right_start + ($right_w / 2); 
    $max_w_desc = $right_w * 0.95;
    $calc_fs = function($text, $max_font, $max_width, $width_factor = 0.60) {
        $len = mb_strlen($text, 'UTF-8'); if ($len === 0) return $max_font;
        $estimated_w = $len * $max_font * $width_factor;
        return ($estimated_w > $max_width) ? ($max_width / ($len * $width_factor)) : $max_font;
    };

    // --- CARGAR CONFIGURACIÓN INDIVIDUAL ---
    $cfg = [
        'ls' => $reg['eti_logo_s'] ?? 1, 'lx' => $reg['eti_logo_x'] ?? 0, 'ly' => $reg['eti_logo_y'] ?? 0,
        'cs' => $reg['eti_cod_s'] ?? 1,  'cx' => $reg['eti_cod_x'] ?? 0,  'cy' => $reg['eti_cod_y'] ?? 0,
        'ts' => $reg['eti_tipo_s'] ?? 1, 'tx' => $reg['eti_tipo_x'] ?? 0, 'ty' => $reg['eti_tipo_y'] ?? 0,
        'ds' => $reg['eti_desc_s'] ?? 1, 'dx' => $reg['eti_desc_x'] ?? 0, 'dy' => $reg['eti_desc_y'] ?? 0,
        'ms' => $reg['eti_dim_s'] ?? 1,  'mx' => $reg['eti_dim_x'] ?? 0,  'my' => $reg['eti_dim_y'] ?? 0,
        'bs' => $reg['eti_bar_s'] ?? 1,  'bx' => $reg['eti_bar_x'] ?? 0,  'by' => $reg['eti_bar_y'] ?? 0,
        'rs' => $reg['eti_ref_s'] ?? 1,  'rx' => $reg['eti_ref_x'] ?? 0,  'ry' => $reg['eti_ref_y'] ?? 0,
    ];

    ob_start(); ?>
<rect width="<?php echo $w; ?>" height="<?php echo $h; ?>" fill="url(#grad_gris_metal)" />
<rect width="<?php echo $w; ?>" height="<?php echo $h; ?>" fill="url(#pattern_tech)" opacity="0.5" />
<polygon points="0,0 <?php echo $w_red_top; ?>,0 <?php echo $w_red_bot; ?>,<?php echo $h; ?> 0,<?php echo $h; ?>" fill="url(#grad_rojo_continuo)" />
<polygon points="0,0 <?php echo $w_red_top; ?>,0 <?php echo $w_red_bot; ?>,<?php echo $h; ?> 0,<?php echo $h; ?>" fill="url(#pattern_hex)" />

    <g transform="translate(<?php echo $cfg['lx']; ?>,<?php echo $cfg['ly']; ?>) scale(<?php echo $cfg['ls']; ?>)" style="transform-origin: <?php echo $get_red_cx($h*0.28); ?>px <?php echo $h*0.28; ?>px;">
        <rect x="<?php echo $get_red_cx($h*0.28) - ($get_red_w($h*0.28)*0.41); ?>" y="<?php echo $h*0.17; ?>" width="<?php echo $get_red_w($h*0.28)*0.82; ?>" height="<?php echo $h*0.22; ?>" rx="<?php echo $w * 0.01; ?>" fill="white" />
        <image xlink:href="<?php echo $logo_base64; ?>" x="<?php echo $get_red_cx($h*0.28) - ($get_red_w($h*0.28)*0.37); ?>" y="<?php echo $h*0.18; ?>" width="<?php echo $get_red_w($h*0.28)*0.74; ?>" height="<?php echo $h*0.2; ?>" preserveAspectRatio="xMidYMid meet" />
    </g>

    <g transform="translate(<?php echo $cfg['rx']; ?>,<?php echo $cfg['ry']; ?>) scale(<?php echo $cfg['rs']; ?>)" style="transform-origin: <?php echo $get_red_cx($h*0.7); ?>px <?php echo $h*0.7; ?>px;">
        <?php 
        $wrapped_ref = wordwrap($raw_equiv, 22, "\n", true);
        $ref_parts = explode("\n", $wrapped_ref);
        $ref_start_y_box = $h * 0.58; $ref_avail_h_box = $h * 0.32;
        $base_ref_fs = $h * 0.055;
        $final_ref_fs = (count($ref_parts) * $base_ref_fs * 1.2 > $ref_avail_h_box) ? ($ref_avail_h_box / (count($ref_parts) * 1.2)) : $base_ref_fs;
        foreach ($ref_parts as $idx => $r_line): 
            $y_pos = $ref_start_y_box + ($idx * ($final_ref_fs * 1.2)) + $final_ref_fs;
            if ($y_pos > $h * 0.92) break;
            $max_w_at_y = $get_red_w($y_pos) * 0.70; 
            $est_w_ref = mb_strlen($r_line, 'UTF-8') * $final_ref_fs * 0.6;
            $scale_x_ref = ($est_w_ref > $max_w_at_y) ? ($max_w_at_y / $est_w_ref) : 1; ?>
            <g transform="translate(<?php echo $get_red_cx($y_pos); ?>, <?php echo $y_pos; ?>) scale(<?php echo $scale_x_ref; ?>, 1)"><text x="0" y="0" text-anchor="middle" fill="#FFFFFF" font-family="<?php echo $font_moderna; ?>" font-weight="900" font-size="<?php echo $final_ref_fs; ?>"><?php echo htmlspecialchars($r_line); ?></text></g>
        <?php endforeach; ?>
        <text x="<?php echo $get_red_cx($h*0.95); ?>" y="<?php echo $h*0.95; ?>" text-anchor="middle" fill="white" font-family="<?php echo $font_moderna; ?>" font-weight="500" font-size="<?php echo $h*0.035; ?>">WWW.ONE4CARS.COM</text>
    </g>

    <g transform="translate(<?php echo $cfg['cx']; ?>,<?php echo $cfg['cy']; ?>) scale(<?php echo $cfg['cs']; ?>)" style="transform-origin: <?php echo $rx_center; ?>px <?php echo $h*0.25; ?>px;">
        <text x="<?php echo $rx_center; ?>" y="<?php echo $h*0.11; ?>" text-anchor="middle" fill="<?php echo $color_rojo; ?>" font-family="<?php echo $font_moderna; ?>" font-weight="800" font-size="<?php echo min($h*0.045, $right_w*0.1); ?>">PART NUMBER</text>
        <text x="<?php echo $rx_center; ?>" y="<?php echo $h*0.31; ?>" text-anchor="middle" fill="<?php echo $color_rojo; ?>" font-family="<?php echo $font_moderna; ?>" font-weight="900" font-size="<?php echo $calc_fs($codigo, $h*0.22, $right_w*0.95, 0.65); ?>"><?php echo $codigo; ?></text>
    </g>

    <g transform="translate(<?php echo $cfg['tx']; ?>,<?php echo $cfg['ty']; ?>) scale(<?php echo $cfg['ts']; ?>)" style="transform-origin: <?php echo $rx_center; ?>px <?php echo $h*0.4; ?>px;">
        <rect x="<?php echo $right_start; ?>" y="<?php echo $h*0.34; ?>" width="<?php echo $right_w; ?>" height="<?php echo $h*0.12; ?>" fill="#1a1a1a" />
        <text x="<?php echo $rx_center; ?>" y="<?php echo ($h*0.34 + $h*0.06) + ($calc_fs($tipo, $h*0.078, $right_w*0.9, 0.65)*0.35); ?>" text-anchor="middle" fill="white" font-family="<?php echo $font_moderna; ?>" font-weight="800" font-size="<?php echo $calc_fs($tipo, $h*0.078, $right_w*0.9, 0.65); ?>"><?php echo $tipo; ?></text>
    </g>

    <g transform="translate(<?php echo $cfg['dx']; ?>,<?php echo $cfg['dy']; ?>) scale(<?php echo $cfg['ds']; ?>)" style="transform-origin: <?php echo $rx_center; ?>px <?php echo $h*0.6; ?>px;">
        <?php 
        $desc_lines = explode("\n", wordwrap($descripcion, 42, "\n", true));
        $base_desc_fs = $h * 0.065;
        $line_h = $base_desc_fs * 1.1;
        $start_y_desc = $h * 0.52;
        foreach($desc_lines as $idx => $line_text): 
            $y_pos_desc = $start_y_desc + ($idx * $line_h);
            if ($y_pos_desc > $h * 0.8) break;
            $est_w = mb_strlen($line_text, 'UTF-8') * $base_desc_fs * 0.55;
            $scale_x = ($est_w > $max_w_desc) ? ($max_w_desc / $est_w) : 1; ?>
            <g transform="translate(<?php echo $rx_center; ?>, <?php echo $y_pos_desc; ?>) scale(<?php echo $scale_x; ?>, 1)"><text x="0" y="0" text-anchor="middle" fill="#000" font-family="<?php echo $font_moderna; ?>" font-weight="300" font-size="<?php echo $base_desc_fs; ?>"><?php echo htmlspecialchars($line_text); ?></text></g>
        <?php endforeach; ?>
    </g>

    <g transform="translate(<?php echo $cfg['mx']; ?>,<?php echo $cfg['my']; ?>) scale(<?php echo $cfg['ms']; ?>)" style="transform-origin: <?php echo $rx_center; ?>px <?php echo $h*0.8; ?>px;">
        <?php 
        $dim_parts =[];
        if (!empty($reg['altura'])) $dim_parts[] = "H: ".$reg['altura'];
        if (!empty($reg['diametro_externo'])) $dim_parts[] = "OD: ".$reg['diametro_externo'];
        if (!empty($reg['rosca'])) $dim_parts[] = "TH: ".$reg['rosca'];
        $dim_str = implode("   ", $dim_parts);
        if ($dim_str !== ""): 
            $dim_fs = $calc_fs($dim_str, $h*0.05, $right_w*0.92, 0.5); ?>
            <text x="<?php echo $rx_center; ?>" y="<?php echo $h*0.81; ?>" text-anchor="middle" fill="<?php echo $color_rojo; ?>" font-family="<?php echo $font_moderna; ?>" font-weight="900" font-size="<?php echo $dim_fs; ?>"><?php echo htmlspecialchars($dim_str); ?></text>
        <?php endif; ?>
    </g>

    <g transform="translate(<?php echo $cfg['bx']; ?>,<?php echo $cfg['by']; ?>) scale(<?php echo $cfg['bs']; ?>)" style="transform-origin: <?php echo $rx_center; ?>px <?php echo $h*0.9; ?>px;">
        <image xlink:href="<?php echo $barcode_base64; ?>" x="<?php echo $right_start + ($right_w*0.05); ?>" y="<?php echo $h*0.85; ?>" width="<?php echo $right_w * 0.9; ?>" height="<?php echo $h * 0.11; ?>" preserveAspectRatio="none" />
    </g>
    <?php return ob_get_clean();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>ONE4CARS - <?php echo $codigo; ?></title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;700;900&display=swap');
        body { background: #1a1a1a; color: #eee; margin: 0; font-family: 'Inter', sans-serif; display: flex; flex-direction: column; height: 100vh; overflow: hidden; }
        .print-bar { background: #ff9a00; color: #000; padding: 10px 20px; display: flex; justify-content: space-around; font-weight: 900; font-size: 14px; border-bottom: 2px solid #cc7a00; text-transform: uppercase; }
        .top-bar { background: #3c3c3c; height: 45px; display: flex; align-items: center; padding: 0 15px; gap: 20px; flex-shrink: 0; }
        .workspace { flex: 1; display: flex; overflow: hidden; }
        .controls { width: 300px; background: #252525; border-right: 1px solid #444; padding: 20px; display: flex; flex-direction: column; gap: 15px; overflow-y: auto; }
        .control-group { background: #333; padding: 12px; border-radius: 6px; border: 1px solid #444; }
        .control-group h4 { margin: 0 0 10px 0; color: #ff9a00; font-size: 11px; text-transform: uppercase; }
        .control-item { margin-bottom: 10px; }
        .control-item label { display: block; font-size: 10px; color: #aaa; margin-bottom: 4px; }
        .control-item input { width: 100%; cursor: pointer; accent-color: #ff9a00; }
        .val-badge { float: right; color: #fff; font-family: monospace; font-size: 10px; }
        .artboard { flex: 1; display: flex; justify-content: center; align-items: center; padding: 30px; background: #222; overflow: auto; }
        #svgCaja { background: white; box-shadow: 0 0 50px rgba(0,0,0,0.8); max-width: 95%; max-height: 85vh; }
        .btn-ai { background: #0078d4; color: white; border: none; padding: 8px 15px; border-radius: 2px; cursor: pointer; font-weight: bold; font-size: 12px; }
        .btn-save { background: #28a745; color: white; border: none; padding: 12px; border-radius: 4px; cursor: pointer; font-weight: bold; text-transform: uppercase; margin-top: 10px; }
    </style>
</head>
<body>
<?php if ($producto_encontrado): ?>
<div class="print-bar">
    <span>Largo: <?php echo $largo_real; ?> cm</span><span>Ancho: <?php echo $ancho_real; ?> cm</span><span>Alto: <?php echo $alto_real; ?> cm</span>
    <span>Cubicaje: <?php echo number_format($largo_real * $ancho_real * $alto_real, 2); ?> cm³</span>
</div>
<?php endif; ?>
<div class="top-bar">
    <span style="color: #ff9a00; font-weight: 900;">Ai</span>
    <form method="GET" style="display:flex; align-items:center; gap:10px;">
        <input type="text" name="producto" value="<?php echo htmlspecialchars($id_pro); ?>" placeholder="Código...">
        <button type="submit" class="btn-ai">CARGAR</button>
    </form>
    <button onclick="descargar()" class="btn-ai" style="background: #ff9a00; color: black; margin-left: auto;">EXPORTAR SVG</button>
</div>
<div class="workspace">
    <?php if ($producto_encontrado): ?>
    <div class="controls">
        <div class="control-group">
            <h4>Imagen Principal (Gris)</h4>
            <div class="control-item"><label>Escala <span class="val-badge" id="v-s1"><?php echo $s1; ?></span></label><input type="range" id="s-s1" min="0.2" max="3" step="0.01" value="<?php echo $s1; ?>"></div>
            <div class="control-item"><label>Mover X <span class="val-badge" id="v-x1"><?php echo $x1; ?></span></label><input type="range" id="s-x1" min="-150" max="150" step="1" value="<?php echo $x1; ?>"></div>
            <div class="control-item"><label>Mover Y <span class="val-badge" id="v-y1"><?php echo $y1; ?></span></label><input type="range" id="s-y1" min="-150" max="150" step="1" value="<?php echo $y1; ?>"></div>
        </div>
        <div class="control-group">
            <h4>Imagen Fondo (Roja)</h4>
            <div class="control-item"><label>Escala <span class="val-badge" id="v-s2"><?php echo $s2; ?></span></label><input type="range" id="s-s2" min="0.2" max="3" step="0.01" value="<?php echo $s2; ?>"></div>
            <div class="control-item"><label>Mover X <span class="val-badge" id="v-x2"><?php echo $x2; ?></span></label><input type="range" id="s-x2" min="-150" max="150" step="1" value="<?php echo $x2; ?>"></div>
            <div class="control-item"><label>Mover Y <span class="val-badge" id="v-y2"><?php echo $y2; ?></span></label><input type="range" id="s-y2" min="-150" max="150" step="1" value="<?php echo $y2; ?>"></div>
        </div>
        <button onclick="guardarConfig()" class="btn-save">Guardar para todos los <?php echo $tipo_original; ?></button>
    </div>
    <?php endif; ?>
    <div class="artboard">
        <?php if ($producto_encontrado): ?>
            <svg id="svgCaja" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="<?php echo "$min_x $min_y $vb_w $vb_h"; ?>">
<defs>
    <!-- 1. Degradado Metálico para la parte Gris -->
    <linearGradient id="grad_gris_metal" x1="0%" y1="0%" x2="100%" y2="0%">
        <stop offset="0%"   style="stop-color:#d1d3d4;stop-opacity:1" />
        <stop offset="50%"  style="stop-color:#ffffff;stop-opacity:1" /> <!-- Reflejo central -->
        <stop offset="100%" style="stop-color:#b3b5b8;stop-opacity:1" />
    </linearGradient>

    <!-- 2. Trama Técnica (Líneas de Ingeniería / Blueprint) -->
    <pattern id="pattern_tech" x="0" y="0" width="100" height="100" patternUnits="userSpaceOnUse">
        <!-- Rejilla fina -->
        <path d="M 100 0 L 0 0 0 100" fill="none" stroke="#a0a0a0" stroke-width="0.2" opacity="0.3"/>
        <!-- Círculos tecnológicos sutiles -->
        <circle cx="50" cy="50" r="30" fill="none" stroke="#a0a0a0" stroke-width="0.1" opacity="0.2" />
        <circle cx="50" cy="50" r="15" fill="none" stroke="#a0a0a0" stroke-width="0.1" opacity="0.1" />
    </pattern>

    <!-- 3. Degradado para el Rojo (con el efecto de continuidad que pediste antes) -->
    <linearGradient id="grad_rojo_continuo" x1="0%" y1="0%" x2="0%" y2="100%">
        <stop offset="0%"   style="stop-color:#7a1114;stop-opacity:1" />
        <stop offset="50%"  style="stop-color:#b31a1e;stop-opacity:1" />
        <stop offset="100%" style="stop-color:#7a1114;stop-opacity:1" />
    </linearGradient>

    <!-- Patrón de Panal para el Rojo -->
    <pattern id="pattern_hex" x="0" y="0" width="16" height="28" patternUnits="userSpaceOnUse" patternTransform="scale(0.4)">
        <path d="M8 0 L16 4.6 L16 13.8 L8 18.4 L0 13.8 L0 4.6 Z" fill="none" stroke="black" stroke-width="1" opacity="0.2"/>
    </pattern>
    
    <filter id="whitefilter"><feColorMatrix in="SourceGraphic" type="matrix" values="0 0 0 0 1 0 0 0 0 1 0 0 0 0 1 0 0 0 1 0" /></filter>
    <clipPath id="clipKM"><rect x="-1000" y="-1000" width="2000" height="1075" /></clipPath>
</defs>
                <g id="diseno-completo">
                    <?php 
                    echo d_cara_iso_completa(0, 0, $largo, $ancho, $logo_base64, $iso_logo_base64, "PREMIUM", $tipo_db, $color_rojo, $color_gris_pdf, $img_tipo_base64, $img_tipo2_base64, 'ISO', 0, $modo_vertical, $kilometraje, $es_filtro_producto);
                    echo d_cara_iso_completa(0, $ancho, $largo, $alto, $logo_base64, $iso_logo_base64, "ORIGINAL", $tipo_db, $color_rojo, $color_gris_pdf, $img_tipo_base64, $img_tipo2_base64, 'PROD', 0, $modo_vertical, $kilometraje, $es_filtro_producto);
                    echo d_cara_iso_completa(0, ($ancho+$alto), $largo, $ancho, $logo_base64, $iso_logo_base64, "ISO 9001", $tipo_db, $color_rojo, $color_gris_pdf, $img_tipo_base64, $img_tipo2_base64, 'ISO', 180, $modo_vertical, $kilometraje, $es_filtro_producto);
                    echo d_cara_iso_completa(0, ($ancho*2+$alto), $largo, $alto, $logo_base64, $iso_logo_base64, "QUALITY", $tipo_db, $color_rojo, $color_gris_pdf, $img_tipo_base64, $img_tipo2_base64, 'PROD', 180, $modo_vertical, $kilometraje, $es_filtro_producto);
                    ?>
                    <g transform="translate(-<?php echo $ancho; ?>, <?php echo $ancho; ?>)">
<rect width="<?php echo $ancho; ?>" height="<?php echo $alto; ?>" fill="url(#grad_gris_central)" />
<rect width="<?php echo $ancho; ?>" height="<?php echo $alto; ?>" fill="url(#pattern_ingenieria)" opacity="0.6" />
                        <?php 
                            $tipos_no_rotar = ['FILTRO', 'FILTROGAS', 'FILTROSGAS', 'FILTROAIRE', 'PUNTATRIPOIDE'];
                            $debe_rotar_cara_izq = !in_array($tipo_upper, $tipos_no_rotar);
                            $rotacion_cara_izq = $debe_rotar_cara_izq ? 270 : 0;
                            $w_disp = $debe_rotar_cara_izq ? $alto : $ancho; $h_disp = $debe_rotar_cara_izq ? $ancho : $alto;
                            $lado_menor_izq = min($w_disp, $h_disp); $qr_dim_izq = $lado_menor_izq * 0.50; 
                            $espacio_libre_izq = ($w_disp - $qr_dim_izq) / 2; $offset_x_izq = ($qr_dim_izq / 2) + ($espacio_libre_izq / 2);
                            $texto_izq = "GLOBAL QUALITY " . $tipo_db;
                            $fs_izq = $lado_menor_izq * 0.08; $ancho_texto_est = strlen($texto_izq) * $fs_izq * 0.65;
                            $scale_texto = ($ancho_texto_est > $h_disp * 0.85) ? ($h_disp * 0.85 / $ancho_texto_est) : 1; ?>
                        <g transform="translate(<?php echo $ancho/2; ?>, <?php echo $alto/2; ?>) rotate(<?php echo $rotacion_cara_izq; ?>)">
                            <image xlink:href="<?php echo $qr_base64; ?>" x="-<?php echo $qr_dim_izq/2; ?>" y="-<?php echo $qr_dim_izq/2; ?>" width="<?php echo $qr_dim_izq; ?>" height="<?php echo $qr_dim_izq; ?>" />
                            <g transform="translate(-<?php echo $offset_x_izq; ?>, 0) rotate(90) scale(<?php echo $scale_texto; ?>)">
                                <text x="0" y="0" text-anchor="middle" font-family="'Arial Black', sans-serif" font-size="<?php echo $fs_izq; ?>" font-weight="900" fill="#CC0000" style="text-transform: uppercase;"><?php echo $texto_izq; ?></text>
                                <text x="0" y="<?php echo $fs_izq * 1.0; ?>" text-anchor="middle" font-family="'Arial Black', sans-serif" font-size="<?php echo $fs_izq * 0.9; ?>" font-weight="900" fill="#666" style="text-transform: uppercase;">ORIGINAL PARTS</text>
                            </g>
                            <g transform="translate(<?php echo $offset_x_izq; ?>, 0) rotate(90)">
                                <image xlink:href="<?php echo $logo_base64; ?>" x="-<?php echo $h_disp*0.35; ?>" y="-<?php echo $espacio_libre_izq*0.4; ?>" width="<?php echo $h_disp*0.7; ?>" height="<?php echo $espacio_libre_izq*0.8; ?>" preserveAspectRatio="xMidYMid meet" />
                            </g>
                        </g>
                    </g>
                    <g transform="translate(<?php echo $largo; ?>, <?php echo $ancho; ?>)">
                        <rect width="<?php echo $ancho; ?>" height="<?php echo $alto; ?>" fill="<?php echo $color_gris_etiqueta; ?>" />
                        <?php 
                        $rot_etiqueta = $modo_vertical ? -90 : 0;
                        $cx_eti = $ancho / 2; $cy_eti = $alto / 2;
                        $local_w_eti = $modo_vertical ? $alto : $ancho; $local_h_eti = $modo_vertical ? $ancho : $alto; $label_rot = 0;
                        if ($local_h_eti > $local_w_eti * 1.2) { $label_rot = 90; $tmp = $local_w_eti; $local_w_eti = $local_h_eti; $local_h_eti = $tmp; } ?>
                        <g transform="translate(<?php echo $cx_eti; ?>, <?php echo $cy_eti; ?>) rotate(<?php echo $rot_etiqueta + $label_rot; ?>)">
                            <svg x="-<?php echo $local_w_eti/2; ?>" y="-<?php echo $local_h_eti/2; ?>" width="<?php echo $local_w_eti; ?>" height="<?php echo $local_h_eti; ?>" viewBox="0 0 <?php echo $local_w_eti; ?> <?php echo $local_h_eti; ?>" preserveAspectRatio="xMidYMid meet"><?php echo get_etiqueta_inner_svg($reg, $logo_base64, $barcode_base64, $color_rojo, $color_rojo_dark, $color_gris_etiqueta, $local_w_eti, $local_h_eti); ?></svg>
                        </g>
                    </g>
                    <g fill="none" stroke-width="0.7">
                        <path stroke="#ff0000" d="M0,0 H<?php echo $largo; ?> M0,0 v-15 l10,-10 h<?php echo max(10, $largo-20); ?> l10,10 v15 M<?php echo $largo; ?>,0 V<?php echo $ancho; ?> H<?php echo $largo+$ancho; ?> V<?php echo $ancho+$alto; ?> H<?php echo $largo; ?> V<?php echo $y_f; ?> L<?php echo $largo*0.9; ?>,<?php echo $y_f+20; ?> H<?php echo $largo*0.1; ?> L0,<?php echo $y_f; ?> V<?php echo $ancho+$alto; ?> H-<?php echo $ancho; ?> V<?php echo $ancho; ?> H0 V0 M0,<?php echo $y_f; ?> l-10,-10 V10 L0,0" />
                        <g stroke="#0000ff" stroke-dasharray="4,2"><line x1="0" y1="<?php echo $ancho; ?>" x2="<?php echo $largo; ?>" y2="<?php echo $ancho; ?>" /><line x1="0" y1="<?php echo $ancho+$alto; ?>" x2="<?php echo $largo; ?>" y2="<?php echo $ancho+$alto; ?>" /><line x1="0" y1="<?php echo $ancho*2+$alto; ?>" x2="<?php echo $largo; ?>" y2="<?php echo $ancho*2+$alto; ?>" /><line x1="0" y1="0" x2="0" y2="<?php echo $y_f; ?>" /><line x1="<?php echo $largo; ?>" y1="0" x2="<?php echo $largo; ?>" y2="<?php echo $y_f; ?>" /></g>
                    </g>
                </g>
            </svg>
        <?php endif; ?>
    </div>
</div>
<script>
function update() {
    const s1 = document.getElementById('s-s1').value; const x1 = document.getElementById('s-x1').value; const y1 = document.getElementById('s-y1').value;
    document.getElementById('v-s1').innerText = s1; document.getElementById('v-x1').innerText = x1; document.getElementById('v-y1').innerText = y1;
    document.querySelectorAll('.g-tipo-dyn').forEach(g => { g.setAttribute('transform', `translate(${x1}, ${y1}) scale(${s1})`); g.style.transformOrigin = "center"; g.style.transformBox = "fill-box"; });
    const s2 = document.getElementById('s-s2').value; const x2 = document.getElementById('s-x2').value; const y2 = document.getElementById('s-y2').value;
    document.getElementById('v-s2').innerText = s2; document.getElementById('v-x2').innerText = x2; document.getElementById('v-y2').innerText = y2;
    document.querySelectorAll('.g-tipo2-dyn').forEach(g => { g.setAttribute('transform', `translate(${x2}, ${y2}) scale(${s2})`); g.style.transformOrigin = "center"; g.style.transformBox = "fill-box"; });
}
function guardarConfig() {
    const data = new FormData(); data.append('action', 'save_config'); data.append('tipo_original', '<?php echo $tipo_original; ?>');
    data.append('s1', document.getElementById('s-s1').value); data.append('x1', document.getElementById('s-x1').value); data.append('y1', document.getElementById('s-y1').value);
    data.append('s2', document.getElementById('s-s2').value); data.append('x2', document.getElementById('s-x2').value); data.append('y2', document.getElementById('s-y2').value);
    fetch(window.location.href, { method: 'POST', body: data }).then(r => r.text()).then(res => { if(res.trim() === "OK") { alert("Guardado para: <?php echo $tipo_original; ?>"); } else { alert("Error: " + res); } }).catch(err => alert("Error: " + err));
}
document.querySelectorAll('input[type="range"]').forEach(i => i.addEventListener('input', update));
window.onload = update;
function descargar() {
    const svg = document.getElementById("svgCaja"); const serializer = new XMLSerializer(); const svgData = serializer.serializeToString(svg);
    const blob = new Blob([svgData], {type: 'image/svg+xml;charset=utf-8'}); const a = document.createElement("a");
    a.href = URL.createObjectURL(blob); a.download = "Packaging_<?php echo $codigo; ?>.svg"; a.click();
}
</script>
</body>
</html>