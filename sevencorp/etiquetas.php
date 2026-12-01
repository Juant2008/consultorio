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
        die("Error de conexión a la base de datos.");
    }

    // --- LÓGICA DE GUARDADO DE CONFIGURACIÓN DE ETIQUETA ---
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_eti_config') {
        try {
            $stmt = $pdo_conn->prepare("UPDATE tab_productos SET 
                eti_logo_s=:ls, eti_logo_x=:lx, eti_logo_y=:ly,
                eti_cod_s=:cs,  eti_cod_x=:cx,  eti_cod_y=:cy,
                eti_tipo_s=:ts, eti_tipo_x=:tx, eti_tipo_y=:ty,
                eti_desc_s=:ds, eti_desc_x=:dx, eti_desc_y=:dy,
                eti_dim_s=:ms,  eti_dim_x=:mx,  eti_dim_y=:my,
                eti_bar_s=:bs,  eti_bar_x=:bx,  eti_bar_y=:by,
                eti_ref_s=:rs,  eti_ref_x=:rx,  eti_ref_y=:ry
                WHERE producto = :id");
            $stmt->execute([
                'ls'=>$_POST['ls'],'lx'=>$_POST['lx'],'ly'=>$_POST['ly'],
                'cs'=>$_POST['cs'],'cx'=>$_POST['cx'],'cy'=>$_POST['cy'],
                'ts'=>$_POST['ts'],'tx'=>$_POST['tx'],'ty'=>$_POST['ty'],
                'ds'=>$_POST['ds'],'dx'=>$_POST['dx'],'dy'=>$_POST['dy'],
                'ms'=>$_POST['ms'],'mx'=>$_POST['mx'],'my'=>$_POST['my'],
                'bs'=>$_POST['bs'],'bx'=>$_POST['bx'],'by'=>$_POST['by'],
                'rs'=>$_POST['rs'],'rx'=>$_POST['rx'],'ry'=>$_POST['ry'],
                'id'=>$_POST['id_producto']
            ]);
            echo "OK";
        } catch (Exception $e) { echo "Error: " . $e->getMessage(); }
        exit;
    }

    function imgToBase64($url) {
        $data = @file_get_contents($url);
        return $data ? 'data:image/png;base64,' . base64_encode($data) : "";
    }

    $logo_base64 = imgToBase64("imagen/brand_logo.png");
    $color_rojo = "#981519";
    $color_rojo_dark = "#7a1114";
    $color_gris_etiqueta = "#E6E6E6";

    // --- FUNCIÓN DEL INTERIOR DE LA ETIQUETA ---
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
        <rect width="<?php echo $w; ?>" height="<?php echo $h; ?>" fill="<?php echo $color_gris; ?>" />
        <polygon points="0,0 <?php echo $w_red_top; ?>,0 <?php echo $w_red_bot; ?>,<?php echo $h; ?> 0,<?php echo $h; ?>" fill="<?php echo $color_rojo; ?>" />
        <polygon points="0,0 <?php echo $w_red_top; ?>,0 <?php echo $w_red_bot; ?>,<?php echo $h; ?> 0,<?php echo $h; ?>" fill="url(#racingFlag)" />

        <g id="eti-logo-wrap" transform="translate(<?php echo $cfg['lx']; ?>,<?php echo $cfg['ly']; ?>) scale(<?php echo $cfg['ls']; ?>)" style="transform-origin: <?php echo $get_red_cx($h*0.28); ?>px <?php echo $h*0.28; ?>px;">
            <rect x="<?php echo $get_red_cx($h*0.28) - ($get_red_w($h*0.28)*0.41); ?>" y="<?php echo $h*0.17; ?>" width="<?php echo $get_red_w($h*0.28)*0.82; ?>" height="<?php echo $h*0.22; ?>" rx="<?php echo $w * 0.01; ?>" fill="white" />
            <image xlink:href="<?php echo $logo_base64; ?>" x="<?php echo $get_red_cx($h*0.28) - ($get_red_w($h*0.28)*0.37); ?>" y="<?php echo $h*0.18; ?>" width="<?php echo $get_red_w($h*0.28)*0.74; ?>" height="<?php echo $h*0.2; ?>" preserveAspectRatio="xMidYMid meet" />
        </g>

        <g id="eti-ref-wrap" transform="translate(<?php echo $cfg['rx']; ?>,<?php echo $cfg['ry']; ?>) scale(<?php echo $cfg['rs']; ?>)" style="transform-origin: <?php echo $get_red_cx($h*0.7); ?>px <?php echo $h*0.7; ?>px;">
            <?php 
            $wrapped_ref = wordwrap($raw_equiv, 22, "\n", true);
            $ref_parts = explode("\n", $wrapped_ref);
            $ref_start_y_box = $h * 0.58; $ref_avail_h_box = $h * 0.32;
            $base_ref_fs = $h * 0.055;
            $final_ref_fs = (count($ref_parts) * $base_ref_fs * 1.2 > $ref_avail_h_box) ? ($ref_avail_h_box / (count($ref_parts) * 1.2)) : $base_ref_fs;
            foreach ($ref_parts as $idx => $r_line): 
                $y_pos = $ref_start_y_box + ($idx * ($final_ref_fs * 1.2)) + $final_ref_fs;
                if ($y_pos > $h * 0.92) break;
                $max_w_at_y = $get_red_w($y_pos) * 0.75; 
                $est_w_ref = mb_strlen($r_line, 'UTF-8') * $final_ref_fs * 0.6;
                $scale_x_ref = ($est_w_ref > $max_w_at_y) ? ($max_w_at_y / $est_w_ref) : 1; ?>
                <g transform="translate(<?php echo $get_red_cx($y_pos); ?>, <?php echo $y_pos; ?>) scale(<?php echo $scale_x_ref; ?>, 1)"><text x="0" y="0" text-anchor="middle" fill="#FFFFFF" font-family="<?php echo $font_moderna; ?>" font-weight="900" font-size="<?php echo $final_ref_fs; ?>"><?php echo htmlspecialchars($r_line); ?></text></g>
            <?php endforeach; ?>
            <text x="<?php echo $get_red_cx($h*0.95); ?>" y="<?php echo $h*0.95; ?>" text-anchor="middle" fill="white" font-family="<?php echo $font_moderna; ?>" font-weight="500" font-size="<?php echo $h*0.035; ?>">WWW.ONE4CARS.COM</text>
        </g>

        <g id="eti-cod-wrap" transform="translate(<?php echo $cfg['cx']; ?>,<?php echo $cfg['cy']; ?>) scale(<?php echo $cfg['cs']; ?>)" style="transform-origin: <?php echo $rx_center; ?>px <?php echo $h*0.25; ?>px;">
            <text x="<?php echo $rx_center; ?>" y="<?php echo $h*0.11; ?>" text-anchor="middle" fill="<?php echo $color_rojo; ?>" font-family="<?php echo $font_moderna; ?>" font-weight="800" font-size="<?php echo min($h*0.045, $right_w*0.1); ?>">PART NUMBER</text>
            <text x="<?php echo $rx_center; ?>" y="<?php echo $h*0.31; ?>" text-anchor="middle" fill="<?php echo $color_rojo; ?>" font-family="<?php echo $font_moderna; ?>" font-weight="900" font-size="<?php echo $calc_fs($codigo, $h*0.22, $right_w*0.95, 0.65); ?>"><?php echo $codigo; ?></text>
        </g>

        <g id="eti-tipo-wrap" transform="translate(<?php echo $cfg['tx']; ?>,<?php echo $cfg['ty']; ?>) scale(<?php echo $cfg['ts']; ?>)" style="transform-origin: <?php echo $rx_center; ?>px <?php echo $h*0.4; ?>px;">
            <rect x="<?php echo $right_start; ?>" y="<?php echo $h*0.34; ?>" width="<?php echo $right_w; ?>" height="<?php echo $h*0.12; ?>" fill="#1a1a1a" />
            <text x="<?php echo $rx_center; ?>" y="<?php echo ($h*0.34 + $h*0.06) + ($calc_fs($tipo, $h*0.078, $right_w*0.9, 0.65)*0.35); ?>" text-anchor="middle" fill="white" font-family="<?php echo $font_moderna; ?>" font-weight="800" font-size="<?php echo $calc_fs($tipo, $h*0.078, $right_w*0.9, 0.65); ?>"><?php echo $tipo; ?></text>
        </g>

        <g id="eti-desc-wrap" transform="translate(<?php echo $cfg['dx']; ?>,<?php echo $cfg['dy']; ?>) scale(<?php echo $cfg['ds']; ?>)" style="transform-origin: <?php echo $rx_center; ?>px <?php echo $h*0.6; ?>px;">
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

        <g id="eti-dim-wrap" transform="translate(<?php echo $cfg['mx']; ?>,<?php echo $cfg['my']; ?>) scale(<?php echo $cfg['ms']; ?>)" style="transform-origin: <?php echo $rx_center; ?>px <?php echo $h*0.8; ?>px;">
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

        <g id="eti-bar-wrap" transform="translate(<?php echo $cfg['bx']; ?>,<?php echo $cfg['by']; ?>) scale(<?php echo $cfg['bs']; ?>)" style="transform-origin: <?php echo $rx_center; ?>px <?php echo $h*0.9; ?>px;">
            <image xlink:href="<?php echo $barcode_base64; ?>" x="<?php echo $right_start + ($right_w*0.05); ?>" y="<?php echo $h*0.85; ?>" width="<?php echo $right_w * 0.9; ?>" height="<?php echo $h * 0.11; ?>" preserveAspectRatio="none" />
        </g>

        <?php return ob_get_clean();
    }

    // --- FUNCIÓN PARA GENERAR EL SVG ---
    function generar_svg_etiqueta_standalone($reg, $logo_base64, $barcode_base64, $color_rojo, $color_rojo_dark, $color_gris) {
        $escala = 20; 
        $ancho_bd = (!empty($reg['ancho_empaque'])) ? $reg['ancho_empaque'] : 15;
        $alto_bd  = (!empty($reg['alto_empaque'])) ? $reg['alto_empaque'] : 5;
        $modo_vertical = in_array(strtoupper($reg['tipo']),['FILTRO', 'FILTROSGAS', 'FILTROGAS', 'PUENTECARDAN', 'PUNTATRIPOIDE', 'FILTROAIRE']);
        $cm_w = $modo_vertical ? $alto_bd : $ancho_bd; $cm_h = $modo_vertical ? $ancho_bd : $alto_bd;
        if ($cm_h > $cm_w * 1.2) { $tmp = $cm_w; $cm_w = $cm_h; $cm_h = $tmp; }
        $local_w = $cm_w * $escala; $local_h = $cm_h * $escala;
        $inner = get_etiqueta_inner_svg($reg, $logo_base64, $barcode_base64, $color_rojo, $color_rojo_dark, $color_gris, $local_w, $local_h);
        ob_start(); ?>
        <svg id="svgEtiqueta" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 <?php echo $local_w; ?> <?php echo $local_h; ?>" style="width: <?php echo $cm_w; ?>cm; height: <?php echo $cm_h; ?>cm;">
            <defs><pattern id="racingFlag" x="0" y="0" width="40" height="40" patternUnits="userSpaceOnUse" patternTransform="rotate(15)"><rect width="20" height="20" fill="<?php echo $color_rojo_dark; ?>" opacity="0.25"/><rect x="20" y="20" width="20" height="20" fill="<?php echo $color_rojo_dark; ?>" opacity="0.25"/></pattern></defs>
            <?php echo $inner; ?>
        </svg>
        <?php return ob_get_clean();
    }

    $id_pro = isset($_GET['producto']) ? trim($_GET['producto']) : '';
    $producto_encontrado = false; $reg = null;
    if ($id_pro != '') {
        $stmt = $pdo_conn->prepare("SELECT * FROM tab_productos WHERE producto = :id LIMIT 1");
        $stmt->execute(['id' => $id_pro]);
        $reg = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($reg) {
            $producto_encontrado = true;
            $barcode_base64 = imgToBase64("https://bwipjs-api.metafloor.com/?bcid=code128&text=".strtoupper($id_pro)."&scale=3&height=12&includetext=false");
            $svg_etiqueta = generar_svg_etiqueta_standalone($reg, $logo_base64, $barcode_base64, $color_rojo, $color_rojo_dark, $color_gris_etiqueta);
        }
    } else {
        $productos_transito = $pdo_conn->query("SELECT producto, descripcion, cantidad_transito FROM tab_productos WHERE cantidad_transito > 0")->fetchAll(PDO::FETCH_ASSOC);
    }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Configurador de Etiquetas - ONE4CARS</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;700;900&display=swap');
        body { background: #1a1a1a; color: #eee; margin: 0; font-family: 'Inter', sans-serif; display: flex; flex-direction: column; height: 100vh; overflow: hidden; }
        .top-bar { background: #3c3c3c; height: 50px; display: flex; align-items: center; padding: 0 15px; gap: 20px; border-bottom: 1px solid #000; }
        .workspace { flex: 1; display: flex; overflow: hidden; }
        .controls { width: 320px; background: #252525; border-right: 1px solid #444; padding: 15px; overflow-y: auto; font-size: 11px; }
        .control-group { background: #333; padding: 10px; border-radius: 5px; margin-bottom: 10px; border: 1px solid #444; }
        .control-group h4 { margin: 0 0 8px 0; color: #ff9a00; text-transform: uppercase; font-size: 10px; }
        .ctrl-row { display: flex; align-items: center; gap: 10px; margin-bottom: 5px; }
        .ctrl-row label { width: 40px; color: #aaa; }
        .ctrl-row input { flex: 1; accent-color: #ff9a00; cursor: pointer; }
        .val { width: 35px; text-align: right; font-family: monospace; color: #fff; }
        .artboard { flex: 1; display: flex; justify-content: center; align-items: center; background: #222; padding: 20px; }
        .svg-container { background: white; box-shadow: 0 0 50px rgba(0,0,0,0.8); }
        .btn { background: #0078d4; color: white; border: none; padding: 8px 12px; border-radius: 3px; cursor: pointer; font-weight: bold; }
        .btn-save { background: #28a745; width: 100%; padding: 12px; margin-top: 10px; font-size: 14px; }
    </style>
</head>
<body>

<div class="top-bar">
    <b style="color: #ff9a00;">Ai ETIQUETAS</b>
    <form method="GET" style="display:flex; gap:10px;">
        <input type="text" name="producto" value="<?php echo $id_pro; ?>" placeholder="Código...">
        <button type="submit" class="btn">CARGAR</button>
    </form>
    <a href="?" class="btn" style="background:#555; text-decoration:none;">LISTADO</a>
</div>

<div class="workspace">
    <?php if ($producto_encontrado): ?>
    <div class="controls">
        <?php 
        $elementos = [
            ['id'=>'logo', 'name'=>'Logo'], ['id'=>'cod', 'name'=>'Código'], ['id'=>'tipo', 'name'=>'Tipo/Barra'],
            ['id'=>'desc', 'name'=>'Descripción'], ['id'=>'dim', 'name'=>'Medidas'], ['id'=>'bar', 'name'=>'Código Barras'],
            ['id'=>'ref', 'name'=>'Equivalencias']
        ];
        foreach($elementos as $el): 
            $base = "eti_".$el['id']; ?>
            <div class="control-group">
                <h4><?php echo $el['name']; ?></h4>
                <div class="ctrl-row"><label>Esc</label><input type="range" class="sl" data-el="<?php echo $el['id']; ?>" data-p="s" min="0.5" max="2" step="0.01" value="<?php echo $reg[$base.'_s'] ?? 1; ?>"><span class="val"></span></div>
                <div class="ctrl-row"><label>X</label><input type="range" class="sl" data-el="<?php echo $el['id']; ?>" data-p="x" min="-200" max="200" step="1" value="<?php echo $reg[$base.'_x'] ?? 0; ?>"><span class="val"></span></div>
                <div class="ctrl-row"><label>Y</label><input type="range" class="sl" data-el="<?php echo $el['id']; ?>" data-p="y" min="-200" max="200" step="1" value="<?php echo $reg[$base.'_y'] ?? 0; ?>"><span class="val"></span></div>
            </div>
        <?php endforeach; ?>
        <button onclick="guardar()" class="btn btn-save">GUARDAR POSICIONES</button>
    </div>
    <div class="artboard">
        <div class="svg-container"><?php echo $svg_etiqueta; ?></div>
    </div>
    <?php else: ?>
        <div style="padding:50px; text-align:center; width:100%;">
            <h2>Seleccione un producto para configurar</h2>
        </div>
    <?php endif; ?>
</div>

<script>
function updateSVG() {
    document.querySelectorAll('.sl').forEach(s => {
        const elId = s.getAttribute('data-el');
        const param = s.getAttribute('data-p');
        const val = s.value;
        s.nextElementSibling.innerText = val;

        const target = document.getElementById('eti-' + elId + '-wrap');
        if (target) {
            const sx = document.querySelector(`.sl[data-el="${elId}"][data-p="x"]`).value;
            const sy = document.querySelector(`.sl[data-el="${elId}"][data-p="y"]`).value;
            const sc = document.querySelector(`.sl[data-el="${elId}"][data-p="s"]`).value;
            target.setAttribute('transform', `translate(${sx}, ${sy}) scale(${sc})`);
        }
    });
}

function guardar() {
    const fd = new FormData();
    fd.append('action', 'save_eti_config');
    fd.append('id_producto', '<?php echo $id_pro; ?>');

    // Mapeo manual para asegurar que enviamos las claves cortas correctas al PHP
    const map = { 'logo':'l', 'cod':'c', 'tipo':'t', 'desc':'d', 'dim':'m', 'bar':'b', 'ref':'r' };

    document.querySelectorAll('.sl').forEach(s => {
        const key = s.getAttribute('data-p'); // 's', 'x', o 'y'
        const el = s.getAttribute('data-el'); // 'logo', 'cod', etc.
        const shortKey = map[el] + key; // Esto genera 'ls', 'lx', 'ly', etc.
        fd.append(shortKey, s.value);
    });

    fetch(window.location.href, { method: 'POST', body: fd })
    .then(r => r.text())
    .then(res => { 
        if(res.trim()==="OK") alert("Configuración guardada correctamente"); 
        else alert("Error del servidor: " + res); 
    })
    .catch(err => alert("Error de red: " + err));
}

document.querySelectorAll('.sl').forEach(s => s.addEventListener('input', updateSVG));
window.onload = updateSVG;
</script>
</body>
</html>