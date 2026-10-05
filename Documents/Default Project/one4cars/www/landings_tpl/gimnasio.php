<?php
/**
 * PLANTILLA LANDING - GIMNASIO / CENTRO DE ENTRENAMIENTO
 * Identidad: energia, disciplina y resultados. Carbón + naranja, tipografia Poppins.
 * Lee las listas reales del inquilino (planes, actividades y categorias) desde su
 * base de datos; si no hay datos, se ocultan las secciones sin romper la pagina.
 */
require_once __DIR__ . '/data.php';

$nom     = lc_nombre($nombre ?? $storeUpper);
$tag     = lc_tagline('GIMNASIO Y CENTRO DE ENTRENAMIENTO');
$cta     = lc_cta('Quiero empezar');
$zonaTxt = (string)($zona ?? '');
$dirTxtG = (string)($dir ?? '');
$loc     = trim($zonaTxt !== '' ? $zonaTxt : $dirTxtG);
$heroDef = $loc !== ''
    ? '%s en %s. Entrenamiento personalizado, clases dirigidas y planes de membresia para que alcances tus metas.'
    : '%s. Entrenamiento personalizado, clases dirigidas y planes de membresia para que alcances tus metas.';
$heroTxt = lc_hero($heroDef, $nom, $loc);
$categorias = lc_categorias();
$marcasList = lc_marcas();
$wa       = (string)($GLOBALS['waLink'] ?? '');
$dirTxt   = $dirTxtG;
$mapUrl   = (string)($GLOBALS['mapUrl'] ?? '');
$ig       = (string)($GLOBALS['ig'] ?? '');
$email    = (string)($GLOBALS['email'] ?? '');
$ecomUrl  = lc_ecom_url();
$ecomNom  = lc_ecom_nombre();
$waHref   = lc_wa_href('Hola%2C%20quiero%20informaci%C3%B3n%20de%20los%20planes');
$foto     = lc_foto();
$fotoOk   = ($foto !== '' && $foto !== '/sevencorpweb/imagen/.jpg');

$showHero = lsec('hero', true);      $showInfo = lsec('info', true);
$showMet  = lsec('metricas', true);  $showEsp  = lsec('especialidad', true);
$showMar  = lsec('marcas', true);    $showUbi  = lsec('ubicacion', true);

$pilares = [
    ['i'=>'fa-solid fa-id-card-clip','n'=>'Planes a tu medida','d'=>'Mensual, trimestral o anual segun tu ritmo'],
    ['i'=>'fa-solid fa-person-chalkboard','n'=>'Clases dirigidas','d'=>'Spinning, funcional, yoga y mas disciplinas'],
    ['i'=>'fa-solid fa-award','n'=>'Entrenadores certificados','d'=>'Acompanamiento profesional en cada rutina'],
    ['i'=>'fa-solid fa-fire-flame-curved','n'=>'Ambiente que motiva','d'=>'Equipos modernos y comunidad activa'],
];

/* ---------- Datos reales del gimnasio (con fallback silencioso) ---------- */
$gimPlanes = []; $gimActs = []; $gimCats = [];
$dirDias = [1=>'Lunes','Martes','Miercoles','Jueves','Viernes','Sabado',0=>'Domingo'];
try {
    $cfgFile = dirname(__DIR__) . '/' . $storeUpper . '/inventario/config_sistema.php';
    if (is_file($cfgFile)) {
        $raw = (string)@file_get_contents($cfgFile);
        $gk = function ($k) use ($raw) {
            if (preg_match('/define\(\s*["\']' . preg_quote($k, '/') . '["\']\s*,\s*["\']([^"\']*)["\']/', $raw, $m)) return $m[1];
            return '';
        };
        $dbH = $gk('DB_HOST'); $dbN = $gk('DB_NAME'); $dbU = $gk('DB_USER'); $dbP = $gk('DB_PASS'); $slug = $gk('CLIENTE_USUARIO');
        $pre = preg_replace('/[^A-Za-z0-9_]/', '', (string)$slug);
        if ($dbH !== '' && $dbN !== '' && $pre !== '') {
            $pdoG = new PDO("mysql:host={$dbH};dbname={$dbN};charset=utf8mb4", $dbU, $dbP, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 6,
            ]);
            try {
                $st = $pdoG->query("SELECT nombre, descripcion, precio_mensual, cuota_inscripcion, duracion_dias,
                                           dias_acceso, visitas_incluidas, beneficios
                                    FROM {$pre}_tab_gim_planes WHERE activo='SI'
                                    ORDER BY orden ASC, precio_mensual ASC LIMIT 6");
                foreach ($st as $r) $gimPlanes[] = $r;
            } catch (Throwable $e) {}
            try {
                $st = $pdoG->query("SELECT nombre, tipo, descripcion, duracion_min, intensidad, nivel,
                                           cupo_maximo, quema_calorias, area, color
                                    FROM {$pre}_tab_gim_actividades WHERE activo='SI'
                                    ORDER BY orden ASC, nombre ASC LIMIT 8");
                foreach ($st as $r) $gimActs[] = $r;
            } catch (Throwable $e) {}
            try {
                if (!$categorias) {
                    $st = $pdoG->query("SELECT nombre FROM {$pre}_tab_categorias
                                        WHERE estatus='ACTIVO' AND tipo='producto' ORDER BY nombre ASC LIMIT 12");
                    foreach ($st as $r) $gimCats[] = $r['nombre'];
                }
            } catch (Throwable $e) {}
        }
    }
} catch (Throwable $e) {}
if ($categorias && !$gimCats) $gimCats = [];
$showPlanes = !empty($gimPlanes);
$showActs   = !empty($gimActs);
$showCats   = !empty($categorias) || !empty($gimCats);
$catFinal   = $categorias ?: $gimCats;

$actsCount = count($gimActs);
$planesCount = count($gimPlanes);
$m1num = lsec_text('metrica_1_num', $actsCount ? (string)$actsCount : '8');
$m1lbl = lsec_text('metrica_1_label', 'Clases y actividades a la semana');
$m2num = lsec_text('metrica_2_num', $planesCount ? (string)$planesCount : '4');
$m2lbl = lsec_text('metrica_2_label', 'Planes de membresia');
$m3num = lsec_text('metrica_3_num', '24/7');
$m3lbl = lsec_text('metrica_3_label', 'Acceso con control de socios');
$tieneHorario = false;
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($nom) ?> | <?= htmlspecialchars($tag) ?></title>
<meta name="description" content="<?= htmlspecialchars($nom) ?> en <?= htmlspecialchars($loc) ?> - planes de membresia, clases dirigidas y entrenamiento personalizado.">
<meta name="geo.region" content="VE-A">
<meta name="geo.placename" content="<?= htmlspecialchars($loc) ?>">
<meta property="og:title" content="<?= htmlspecialchars($nom) ?>">
<meta property="og:description" content="Tu gimnasio de confianza en <?= htmlspecialchars($loc) ?>. Entrena con planes y clases dirigidas.">
<meta property="og:type" content="business.business">
<meta property="og:url" content="https://www.one4cars.com/<?= htmlspecialchars($storeUpper) ?>/">
<?php if ($fotoOk): ?><meta property="og:image" content="https://www.one4cars.com<?= htmlspecialchars($foto) ?>"><?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
:root{--ink:#1b1d22;--dark:#14161b;--dark2:#1f232b;--accent:#f97316;--accent2:#fb923c;--mut:#7b8290;--line:#e8eaee;--bg:#f7f8fa}
*{margin:0;padding:0;box-sizing:border-box}
html{scroll-behavior:smooth}
body{font-family:'Poppins',sans-serif;background:var(--bg);color:var(--ink);line-height:1.6;overflow-x:hidden}
a{text-decoration:none;color:inherit}
img{max-width:100%}
.wrap{max-width:1140px;margin:0 auto;padding:0 20px}
h1,h2,h3{letter-spacing:-.02em}
.nav{position:fixed;top:0;left:0;right:0;z-index:90;background:rgba(20,22,27,.96);backdrop-filter:blur(10px);box-shadow:0 2px 18px rgba(0,0,0,.25)}
.nav-in{max-width:1140px;margin:0 auto;padding:0 20px;height:70px;display:flex;align-items:center;justify-content:space-between}
.logo{display:flex;align-items:center;gap:9px;font-weight:800;font-size:1.05rem;color:#fff}
.logo .lc{width:36px;height:36px;border-radius:10px;background:var(--accent);color:#fff;display:flex;align-items:center;justify-content:center}
.links{display:flex;gap:26px;list-style:none}
.links a{color:#c9ced8;font-size:.84rem;font-weight:600;transition:color .2s}
.links a:hover{color:var(--accent2)}
.cta-nav{background:var(--accent);color:#fff;padding:.6rem 1.3rem;border-radius:10px;font-weight:700;font-size:.8rem;display:inline-flex;align-items:center;gap:8px;transition:transform .2s,box-shadow .2s;box-shadow:0 6px 18px rgba(249,115,22,.35)}
.cta-nav:hover{transform:translateY(-2px)}
.burger{display:none;background:none;border:1px solid #3a3f4a;color:#fff;font-size:1.1rem;border-radius:10px;width:40px;height:40px;cursor:pointer}
@media(max-width:820px){.links,.cta-nav{display:none}.burger{display:inline-flex;align-items:center;justify-content:center}}
.mmenu{display:none;position:fixed;top:70px;left:0;right:0;background:var(--dark);z-index:89;flex-direction:column;box-shadow:0 12px 30px rgba(0,0,0,.35)}
.mmenu a{padding:14px 24px;color:#e6e8ec;font-weight:600;font-size:.94rem;border-bottom:1px solid #262a33}
.hero{padding:150px 0 60px;background:
  radial-gradient(900px 420px at 100% -10%,rgba(249,115,22,.22),transparent 55%),
  linear-gradient(180deg,#14161b,#1c2027);position:relative;overflow:hidden;color:#fff}
.hero-in{display:grid;grid-template-columns:1.05fr .95fr;gap:46px;align-items:center;position:relative;z-index:2}
.hero .eyebrow{display:inline-flex;align-items:center;gap:8px;background:rgba(249,115,22,.16);color:var(--accent2);font-weight:700;font-size:.74rem;letter-spacing:1.6px;text-transform:uppercase;border:1px solid rgba(249,115,22,.4);padding:6px 14px;border-radius:999px;margin-bottom:18px}
.hero h1{font-size:clamp(2.1rem,5vw,3.4rem);font-weight:800;line-height:1.07;margin-bottom:14px;color:#fff}
.hero h1 span{color:var(--accent)}
.hero p{color:#b9bfc9;font-size:1rem;max-width:520px;margin-bottom:26px}
.hero-actions{display:flex;flex-wrap:wrap;gap:12px;margin-bottom:26px}
.btn{display:inline-flex;align-items:center;gap:9px;padding:.95rem 1.8rem;border-radius:10px;font-weight:700;font-size:.85rem;transition:all .25s;border:0;cursor:pointer}
.btn-dark{background:var(--accent);color:#fff;box-shadow:0 8px 22px rgba(249,115,22,.35)}
.btn-dark:hover{transform:translateY(-2px)}
.btn-gold{background:#fff;color:var(--dark);box-shadow:0 8px 22px rgba(0,0,0,.25)}
.btn-gold:hover{transform:translateY(-2px)}
.btn-line{background:transparent;color:#fff;border:1.5px solid #454b57}
.btn-line:hover{transform:translateY(-2px);border-color:var(--accent)}
.hero-ticks{display:flex;flex-wrap:wrap;gap:18px;font-size:.82rem;color:#c9ced8;font-weight:600}
.hero-ticks i{color:var(--accent);margin-right:6px}
.biz-card{background:#fff;border-radius:20px;padding:22px;box-shadow:0 22px 50px rgba(0,0,0,.35);position:relative;max-width:390px;margin-left:auto;border:1px solid #2c313b}
.biz-card .ph{background:linear-gradient(135deg,#1f232b,#2a2f39);border-radius:14px;display:flex;align-items:center;justify-content:center;padding:26px;color:var(--accent);font-size:3.8rem;margin-bottom:16px;overflow:hidden}
.biz-card .ph img{width:100%;height:170px;object-fit:cover}
.biz-card h3{font-size:1.1rem;color:var(--dark)}
.biz-card p{color:var(--mut);font-size:.84rem;margin-bottom:12px}
.biz-badges{display:flex;gap:8px;flex-wrap:wrap}
.biz-badges span{background:#f4f5f7;color:var(--dark2);font-size:.72rem;font-weight:700;padding:5px 12px;border-radius:999px}
@media(max-width:920px){.hero{padding-top:124px}.hero-in{grid-template-columns:1fr}.biz-card{margin:0 auto;max-width:340px}}
section{padding:60px 20px}
.alt{background:#fff}
.s-head{text-align:center;max-width:680px;margin:0 auto 40px}
.s-tag{display:inline-flex;align-items:center;gap:8px;color:var(--accent);font-weight:700;font-size:.72rem;letter-spacing:1.8px;text-transform:uppercase;margin-bottom:12px}
.s-title{font-size:clamp(1.8rem,3.5vw,2.5rem);font-weight:800;color:var(--dark)}
.s-sub{color:var(--mut);margin-top:8px;font-size:.96rem}
.pilares{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:14px}
.pil{background:#fff;border:1px solid var(--line);border-radius:16px;padding:22px;text-align:center;transition:all .25s}
.pil:hover{transform:translateY(-4px);box-shadow:0 14px 34px rgba(0,0,0,.1);border-color:#fbd0b0}
.pil .ic{width:52px;height:52px;border-radius:14px;background:var(--dark);color:var(--accent);display:flex;align-items:center;justify-content:center;font-size:1.25rem;margin:0 auto 12px}
.pil b{font-size:.96rem;color:var(--dark)}
.pil span{display:block;font-size:.76rem;color:var(--mut);margin-top:4px}
.cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:16px}
.card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:22px;display:flex;flex-direction:column;transition:all .25s;position:relative;overflow:hidden}
.card::before{content:"";position:absolute;left:0;top:0;bottom:0;width:5px;background:var(--accent)}
.card:hover{box-shadow:0 16px 34px rgba(0,0,0,.1);transform:translateY(-3px)}
.card .ic{width:48px;height:48px;border-radius:14px;background:var(--dark);color:var(--accent);display:flex;align-items:center;justify-content:center;font-size:1.2rem;margin-bottom:12px}
.card h3{font-size:1rem;color:var(--dark);margin-bottom:6px}
.card p{color:var(--mut);font-size:.85rem;flex:1;line-height:1.65}
.card .price{margin-top:14px;display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.card .price b{color:var(--dark);font-size:1.15rem}
.card .price span{color:var(--mut);font-size:.78rem}
.chips{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}
.chips i{font-style:normal;background:#fff4ec;color:#c2410c;border:1px solid #fed7aa;font-size:.7rem;font-weight:700;padding:3px 10px;border-radius:999px}
.card .btn{margin-top:14px;width:100%;justify-content:center;background:var(--dark);color:#fff}
.card .btn:hover{background:var(--accent)}
.cats{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:12px}
.cat{background:#fff;border:1px solid var(--line);border-radius:14px;padding:18px;text-align:center;transition:all .25s}
.cat:hover{transform:translateY(-4px);box-shadow:0 14px 34px rgba(0,0,0,.1);border-color:#fbd0b0}
.cat .ic{font-size:2rem;margin-bottom:10px}
.cat b{font-size:.92rem;color:var(--dark);display:block;word-break:break-word}
.cat span{display:block;font-size:.74rem;color:var(--mut);margin-top:4px}
.metrics{background:var(--dark);color:#fff}
.mg{display:grid;grid-template-columns:repeat(3,1fr);gap:18px}
.mc{text-align:center;padding:22px 14px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.14);border-radius:14px}
.mc .mn{font-weight:800;font-size:2.4rem;line-height:1;color:var(--accent2)}
.mc .ml{font-size:.74rem;color:#c3c9d4;text-transform:uppercase;letter-spacing:1px;margin-top:8px;font-weight:600}
@media(max-width:640px){.mg{grid-template-columns:1fr}}
.bg{display:flex;flex-wrap:wrap;gap:10px;justify-content:center}
.bg span{background:#fff;border:1px solid var(--line);padding:.6rem 1.2rem;border-radius:999px;font-size:.84rem;font-weight:600;color:var(--mut);display:inline-flex;align-items:center;gap:8px}
.bg span::before{content:"\2022";color:var(--accent);font-weight:800}
.bg span:hover{border-color:var(--accent);color:var(--accent);transform:translateY(-2px)}
.info-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:14px}
.inf{background:#fff;border:1px solid var(--line);border-radius:14px;padding:20px;text-align:center;transition:all .25s}
.inf:hover{transform:translateY(-4px);box-shadow:0 12px 30px rgba(0,0,0,.1)}
.inf .ci{width:46px;height:46px;border-radius:14px;margin:0 auto 12px;display:flex;align-items:center;justify-content:center;font-size:1.1rem;background:var(--dark);color:var(--accent)}
.inf .ci-wa{background:#e7faf0;color:#22c15e}
.inf .ci-ig{background:#fdeef5;color:#e1306c}
.inf .ci-em{background:#eaf1ff;color:#4a7dee}
.inf h3{font-size:.7rem;text-transform:uppercase;letter-spacing:1.2px;color:var(--mut);font-weight:700;margin-bottom:5px}
.inf .cv{font-size:.9rem;color:var(--dark);font-weight:700;word-break:break-word}
.inf a.ca{display:inline-flex;gap:6px;margin-top:9px;color:var(--accent);font-size:.8rem;font-weight:700}
.inf a.ca:hover{gap:10px}
.mapbox{border-radius:14px;overflow:hidden;border:1px solid var(--line);box-shadow:0 14px 40px rgba(0,0,0,.1)}
.mapbox iframe{width:100%;height:320px;border:0;display:block}
.map-link{display:inline-flex;align-items:center;gap:8px;color:var(--accent);font-weight:700;font-size:.86rem;margin-top:16px}
.map-link:hover{gap:12px}
footer{background:var(--dark);color:#b9c0cb;text-align:center;padding:40px 20px}
footer .flogo{display:inline-flex;align-items:center;gap:8px;color:#fff;font-weight:800;font-size:1.05rem;margin-bottom:10px}
footer .flogo i{color:var(--accent)}
footer p{color:#8a919d;font-size:.8rem}
footer .f-links{display:flex;gap:16px;justify-content:center;flex-wrap:wrap;margin-top:12px}
footer .f-links a{color:#c9ced8;font-size:.78rem}
footer .f-links a:hover{color:var(--accent)}
.wa-float{position:fixed;bottom:22px;right:22px;z-index:95;width:58px;height:58px;border-radius:50%;background:#22c15e;color:#fff;display:flex;align-items:center;justify-content:center;font-size:1.6rem;box-shadow:0 8px 26px rgba(34,193,94,.45);transition:transform .25s}
.wa-float:hover{transform:scale(1.1)}
.reveal{opacity:0;transform:translateY(26px);transition:opacity .6s ease,transform .6s ease}
.reveal.show{opacity:1;transform:none}
</style>
</head>
<body>
<div class="wa-float"><a href="<?= htmlspecialchars($waHref) ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a></div>

<nav class="nav">
  <div class="nav-in">
    <div class="logo"><span class="lc"><i class="fa-solid fa-dumbbell"></i></span> <?= htmlspecialchars($nom) ?></div>
    <ul class="links">
      <li><a href="#nosotros">Nosotros</a></li>
      <?php if($showPlanes): ?><li><a href="#planes">Planes</a></li><?php endif; ?>
      <?php if($showActs): ?><li><a href="#clases">Clases</a></li><?php endif; ?>
      <?php if($showCats): ?><li><a href="#categorias">Tienda</a></li><?php endif; ?>
      <li><a href="#info">Contacto</a></li>
    </ul>
    <?php if($ecomUrl): ?><a href="<?= htmlspecialchars($ecomUrl) ?>" target="_blank" rel="noopener" class="cta-nav"><i class="fa-solid fa-cart-shopping"></i> Tienda</a>
    <?php else: ?><a href="<?= htmlspecialchars($waHref) ?>" target="_blank" rel="noopener" class="cta-nav"><i class="fa-brands fa-whatsapp"></i> <?= htmlspecialchars($cta) ?></a><?php endif; ?>
    <button class="burger" onclick="menu()" aria-label="Menu"><i class="fa-solid fa-bars"></i></button>
  </div>
</nav>
<div class="mmenu" id="mmenu">
  <a href="#nosotros">Nosotros</a>
  <?php if($showPlanes): ?><a href="#planes">Planes</a><?php endif; ?>
  <?php if($showActs): ?><a href="#clases">Clases</a><?php endif; ?>
  <?php if($showCats): ?><a href="#categorias">Tienda</a><?php endif; ?>
  <a href="#info">Contacto</a>
</div>

<?php if($showHero): ?>
<header class="hero">
  <div class="wrap hero-in">
    <div>
      <span class="eyebrow"><i class="fa-solid fa-dumbbell"></i> <?= htmlspecialchars($tag) ?></span>
      <h1><?= htmlspecialchars(lc('hero_titulo', 'Entrena como siempre quisiste')) ?></h1>
      <p><?= htmlspecialchars($heroTxt) ?></p>
      <div class="hero-actions">
        <a href="<?= htmlspecialchars($waHref) ?>" target="_blank" rel="noopener" class="btn btn-dark"><i class="fa-brands fa-whatsapp"></i> <?= htmlspecialchars($cta) ?></a>
        <?php if($ecomUrl): ?><a href="<?= htmlspecialchars($ecomUrl) ?>" target="_blank" rel="noopener" class="btn btn-gold"><i class="fa-solid fa-cart-shopping"></i> Ver catalogo</a><?php endif; ?>
        <?php if($showPlanes): ?><a href="#planes" class="btn btn-line"><i class="fa-solid fa-id-card-clip"></i> Ver planes</a>
        <?php else: ?><a href="#nosotros" class="btn btn-line"><i class="fa-solid fa-layer-group"></i> Explorar</a><?php endif; ?>
      </div>
      <div class="hero-ticks">
        <span><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars(lc('tick1', 'Planes a tu medida')) ?></span>
        <span><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars(lc('tick2', 'Clases dirigidas')) ?></span>
        <span><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars(lc('tick3', 'Entrenadores certificados')) ?></span>
      </div>
    </div>
    <div class="biz-card">
      <div class="ph"><?php if($fotoOk): ?><img src="<?= htmlspecialchars($foto) ?>" alt="<?= htmlspecialchars($nom) ?>"><?php else: ?><i class="fa-solid fa-dumbbell"></i><?php endif; ?></div>
      <h3><?= htmlspecialchars($nom) ?></h3>
      <p><?php if($loc !== ''): ?>Atendiendo a <?= htmlspecialchars($loc) ?> y sus alrededores.<?php else: ?>Entrenamiento personalizado y clases dirigidas.<?php endif; ?></p>
      <div class="biz-badges"><span>Constancia</span><span>Progreso</span><span>Acompañamiento</span></div>
    </div>
  </div>
</header>
<?php endif; ?>

<section id="nosotros" <?= $showHero ? 'style="padding-top:48px"' : '' ?>>
  <div class="wrap">
    <div class="s-head reveal"><span class="s-tag"><?= htmlspecialchars(lsec_text('especialidad_tag', '¿Por que entrenar aqui?')) ?></span><h2 class="s-title"><?= htmlspecialchars(lsec_text('especialidad_titulo', 'Nuestro compromiso contigo')) ?></h2><p class="s-sub"><?= htmlspecialchars(lsec_text('especialidad_sub', 'Disciplina, resultados y una comunidad que te empuja.')) ?></p></div>
    <div class="pilares">
      <?php foreach ($pilares as $p): ?><div class="pil reveal"><div class="ic"><i class="<?= $p['i'] ?>"></i></div><b><?= $p['n'] ?></b><span><?= $p['d'] ?></span></div><?php endforeach; ?>
    </div>
  </div>
</section>

<?php if($showPlanes): ?>
<section id="planes" class="alt">
  <div class="wrap">
    <div class="s-head reveal"><span class="s-tag"><?= htmlspecialchars(lsec_text('planes_tag', 'Membresias')) ?></span><h2 class="s-title"><?= htmlspecialchars(lsec_text('planes_titulo', 'Planes de membresia')) ?></h2><p class="s-sub"><?= htmlspecialchars(lsec_text('planes_sub', 'Elige el plan que se ajusta a tu ritmo de entrenamiento.')) ?></p></div>
    <div class="cards">
      <?php foreach ($gimPlanes as $pl): ?>
        <div class="card reveal">
          <div class="ic"><i class="fa-solid fa-id-card-clip"></i></div>
          <h3><?= htmlspecialchars($pl['nombre']) ?></h3>
          <?php if(!empty($pl['descripcion'])): ?><p><?= htmlspecialchars($pl['descripcion']) ?></p><?php else: ?><p>Acceso completo a las instalaciones y areas habilitadas.</p><?php endif; ?>
          <div class="price">
            <b>$ <?= number_format((float)$pl['precio_mensual'],2,'.',',') ?></b><span>mensual</span>
            <?php if((int)($pl['cuota_inscripcion'] ?? 0) > 0): ?><span><i class="fa-solid fa-file-signature"></i> Inscripcion $ <?= number_format((float)$pl['cuota_inscripcion'],2,'.',',') ?></span><?php endif; ?>
          </div>
          <div class="chips">
            <i><?= (int)$pl['duracion_dias'] ?> dias</i>
            <?php if(!empty($pl['dias_acceso'])): ?><i><?= htmlspecialchars($pl['dias_acceso']) ?></i><?php endif; ?>
            <?php if((int)($pl['visitas_incluidas'] ?? 0) > 0): ?><i><?= (int)$pl['visitas_incluidas'] ?> visita(s)/sem</i><?php endif; ?>
          </div>
          <a class="btn" href="<?= htmlspecialchars($waHref) ?>" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i> Consultar plan</a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if($showActs): ?>
<section id="clases" <?= $showPlanes ? '' : 'class="alt"' ?>>
  <div class="wrap">
    <div class="s-head reveal"><span class="s-tag"><?= htmlspecialchars(lsec_text('clases_tag', 'Agenda')) ?></span><h2 class="s-title"><?= htmlspecialchars(lsec_text('clases_titulo', 'Clases y actividades')) ?></h2><p class="s-sub"><?= htmlspecialchars(lsec_text('clases_sub', 'Reserva tu lugar en nuestras clases dirigidas.')) ?></p></div>
    <div class="cards">
      <?php foreach ($gimActs as $ac): ?>
        <div class="card reveal">
          <div class="ic" style="<?php if(!empty($ac['color'])): ?>background:<?= htmlspecialchars($ac['color']) ?>;color:#fff<?php endif; ?>"><i class="fa-solid fa-person-running"></i></div>
          <h3><?= htmlspecialchars($ac['nombre']) ?></h3>
          <?php if(!empty($ac['descripcion'])): ?><p><?= htmlspecialchars($ac['descripcion']) ?></p><?php else: ?><p>Clase dirigida con entrenador certificado.</p><?php endif; ?>
          <div class="chips">
            <?php if(!empty($ac['duracion_min'])): ?><i><?= (int)$ac['duracion_min'] ?> min</i><?php endif; ?>
            <?php if(!empty($ac['nivel'])): ?><i>Nivel: <?= htmlspecialchars($ac['nivel']) ?></i><?php endif; ?>
            <?php if(!empty($ac['intensidad'])): ?><i>Intensidad <?= htmlspecialchars($ac['intensidad']) ?></i><?php endif; ?>
            <?php if(!empty($ac['cupo_maximo'])): ?><i>Cupo <?= (int)$ac['cupo_maximo'] ?></i><?php endif; ?>
            <?php if((int)$ac['quema_calorias'] > 0): ?><i>~<?= (int)$ac['quema_calorias'] ?> kcal</i><?php endif; ?>
          </div>
          <a class="btn" href="<?= htmlspecialchars($waHref) ?>" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i> Reservar clase</a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if($showCats): ?>
<section id="categorias" class="alt">
  <div class="wrap">
    <div class="s-head reveal"><span class="s-tag"><?= htmlspecialchars(lsec_text('categorias_tag', 'Tienda')) ?></span><h2 class="s-title"><?= htmlspecialchars(lsec_text('categorias_titulo', 'Suplementos y equipamiento')) ?></h2><p class="s-sub"><?= htmlspecialchars(lsec_text('categorias_sub', 'Todo para tu entrenamiento, en un solo lugar.')) ?></p></div>
    <div class="cats">
      <?php $icons = ['fa-solid fa-dumbbell','fa-solid fa-bottle-water','fa-solid fa-shoe-prints','fa-solid fa-user-graduate','fa-solid fa-boxes-stacked','fa-solid fa-hand-holding-heart']; $i=0; ?>
      <?php foreach ($catFinal as $cat): $ic = $icons[$i % count($icons)]; ?>
        <div class="cat reveal"><div class="ic"><i class="<?= $ic ?>"></i></div><b><?= htmlspecialchars(ucwords(strtolower($cat))) ?></b><span>Consultanos por WhatsApp</span></div>
      <?php $i++; endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if($showMar && !empty($marcasList)): ?>
<section id="marcas" <?= $showCats ? '' : 'class="alt"' ?>>
  <div class="wrap">
    <div class="s-head reveal"><span class="s-tag"><?= htmlspecialchars(lsec_text('marcas_tag', 'Marcas')) ?></span><h2 class="s-title"><?= htmlspecialchars(lsec_text('marcas_titulo', 'Trabajamos con lo mejor')) ?></h2><p class="s-sub"><?= htmlspecialchars(lsec_text('marcas_sub', 'Suplementos y equipos de marcas reconocidas.')) ?></p></div>
    <div class="bg reveal"><?php foreach ($marcasList as $m): ?><span><?= htmlspecialchars(ucwords(strtolower($m))) ?></span><?php endforeach; ?></div>
  </div>
</section>
<?php endif; ?>

<?php if($showMet): ?>
<section class="metrics" id="metricas">
  <div class="wrap">
    <div class="mg">
      <div class="mc reveal"><div class="mn"><?= htmlspecialchars($m1num) ?></div><div class="ml"><?= htmlspecialchars($m1lbl) ?></div></div>
      <div class="mc reveal"><div class="mn"><?= htmlspecialchars($m2num) ?></div><div class="ml"><?= htmlspecialchars($m2lbl) ?></div></div>
      <div class="mc reveal"><div class="mn"><?= htmlspecialchars($m3num) ?></div><div class="ml"><?= htmlspecialchars($m3lbl) ?></div></div>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if($showInfo): ?>
<section id="info">
  <div class="wrap">
    <div class="s-head reveal"><span class="s-tag"><?= htmlspecialchars(lsec_text('info_tag', 'Contacto directo')) ?></span><h2 class="s-title"><?= htmlspecialchars(lsec_text('info_titulo', 'Informacion')) ?></h2><p class="s-sub"><?= htmlspecialchars(lsec_text('info_sub', 'Todos los canales para inscribirte o resolver tus dudas.')) ?></p></div>
    <div class="info-grid">
      <?php if($dirTxt): ?><div class="inf reveal"><div class="ci"><i class="fa-solid fa-location-dot"></i></div><h3>Direccion</h3><div class="cv"><?= htmlspecialchars($dirTxt) ?></div><?php if($mapUrl): ?><a href="<?= htmlspecialchars($mapUrl) ?>" target="_blank" rel="noopener" class="ca">Abrir mapa <i class="fa-solid fa-arrow-right"></i></a><?php endif; ?></div><?php endif; ?>
      <?php if($wa): ?><div class="inf reveal"><div class="ci ci-wa"><i class="fa-brands fa-whatsapp"></i></div><h3>WhatsApp</h3><a href="<?= htmlspecialchars($waHref) ?>" target="_blank" rel="noopener" class="ca">Escribir <i class="fa-solid fa-arrow-right"></i></a></div><?php endif; ?>
      <?php if($ig): ?><div class="inf reveal"><div class="ci ci-ig"><i class="fa-brands fa-instagram"></i></div><h3>Instagram</h3><div class="cv">@<?= htmlspecialchars($storeUpper) ?></div><a href="<?= htmlspecialchars($ig) ?>" target="_blank" rel="noopener" class="ca">Seguir <i class="fa-solid fa-arrow-right"></i></a></div><?php endif; ?>
      <?php if($email): ?><div class="inf reveal"><div class="ci ci-em"><i class="fa-solid fa-envelope"></i></div><h3>Correo</h3><div class="cv"><?= htmlspecialchars($email) ?></div><a href="mailto:<?= htmlspecialchars($email) ?>" class="ca">Enviar <i class="fa-solid fa-arrow-right"></i></a></div><?php endif; ?>
      <?php if($ecomUrl): ?><div class="inf reveal"><div class="ci"><i class="fa-solid fa-cart-shopping"></i></div><h3>Tienda online</h3><div class="cv"><?= htmlspecialchars($ecomNom ?: $nom) ?></div><a href="<?= htmlspecialchars($ecomUrl) ?>" target="_blank" rel="noopener" class="ca">Ver catalogo <i class="fa-solid fa-arrow-right"></i></a></div><?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if($showUbi && ($mapUrl || $dirTxt)): ?>
<section id="ubicacion" style="padding-top:0">
  <div class="wrap">
    <div class="s-head reveal"><span class="s-tag"><?= htmlspecialchars(lsec_text('ubicacion_tag', 'Ubicacion')) ?></span><h2 class="s-title"><?= htmlspecialchars(lsec_text('ubicacion_titulo', 'Visitanos')) ?></h2><p class="s-sub"><?= htmlspecialchars(lsec_text('ubicacion_sub', 'Te esperamos en nuestras instalaciones.')) ?></p></div>
    <?php if($dirTxt): ?><div class="mapbox reveal"><iframe src="https://maps.google.com/maps?q=<?= urlencode($dirTxt) ?>&output=embed" allowfullscreen loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe></div><?php endif; ?>
    <?php if($mapUrl): ?><div class="reveal" style="text-align:center"><a href="<?= htmlspecialchars($mapUrl) ?>" target="_blank" rel="noopener" class="map-link"><i class="fa-solid fa-arrow-up-right-from-square"></i> Abrir en Google Maps</a></div><?php endif; ?>
  </div>
</section>
<?php endif; ?>

<footer>
  <div class="wrap">
    <div class="flogo"><i class="fa-solid fa-dumbbell"></i> <?= htmlspecialchars($nom) ?></div>
    <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($nom) ?> - Tu gimnasio de confianza.</p>
    <p style="font-size:.78rem;opacity:.85;margin-top:6px"><?= (($GLOBALS['IDIOMA'] ?? 'es') === 'en') ? 'Website made by' : 'Sitio web hecho por' ?> <strong>Juan Trujillo</strong></p>
    <div class="f-links">
      <?php if($wa): ?><a href="<?= htmlspecialchars($waHref) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?>
      <?php if($ig): ?><a href="<?= htmlspecialchars($ig) ?>" target="_blank" rel="noopener">Instagram</a><?php endif; ?>
      <?php if($ecomUrl): ?><a href="<?= htmlspecialchars($ecomUrl) ?>" target="_blank" rel="noopener">Tienda online</a><?php endif; ?>
    </div>
  </div>
</footer>

<script>
function menu(){var m=document.getElementById('mmenu');m.style.display=m.style.display==='flex'?'none':'flex'}
const ro=new IntersectionObserver(e=>{e.forEach(x=>{if(x.isIntersecting)x.target.classList.add('show')})},{threshold:.12});
document.querySelectorAll('.reveal').forEach(el=>ro.observe(el));
</script>
</body>
</html>
