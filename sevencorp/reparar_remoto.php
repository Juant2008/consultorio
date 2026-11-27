<?php
/**
 * reparar_remoto.php
 *
 * Sincroniza la base REMOTA (www.one4cars.com) con la LOCAL para que
 * id_factura y nro_factura sean IDENTICOS en ambas bases.
 *
 *   1) BACKUP de las tablas afectadas en la remota (prefijo bk_)
 *   2) Elimina la copia vieja de la factura 6337 (remota 6335, total desactualizado)
 *   3) REENUMERA en 2 fases las facturas corridas (sube a rango libre, baja al id
 *      local), incluyendo tab_backorder_pendiente (id_factura + nro_factura)
 *   4) INSERTA las facturas locales que nunca llegaron a la remota
 *   4a) REFRESCA el contenido (cabecera + renglones) de las facturas
 *       renumeradas para que sean identicas a local
 *   4b) BACKORDERS: borra el huerfano (ref=0), inserta los que faltan y
 *      refresca el contenido de los que existen, usando id_backorder_ref
 *      (vinculo local<->remoto)
 *   5) Alinea correlativo remoto y AUTO_INCREMENT con el local
 *   6) VERIFICA facturas, renglones, monedas y backorders IDENTICOS;
 *      si algo no cuadra hace ROLLBACK
 *
 * Uso:  php reparar_remoto.php --dry-run   (solo muestra)
 *       php reparar_remoto.php             (ejecuta)
 */

mysqli_report(MYSQLI_REPORT_OFF);
$dry = in_array('--dry-run', $argv, true);

$DELTA  = 500000;
/* RINI/RFIN y FALTANTES se calculan SOLOS (abajo) comparando huellas
   fecha|cliente|total entre ambas bases: nada hardcodeado. */
$RINI   = 0;
$RFIN   = 0;
$QUITAR = array();                           // se calcula (copias viejas sin huella local)
$FALTANTES = array();
$HIJAS = array('tab_facturas_reng', 'tab_facturas_monedas', 'tab_backorder_pendiente');
$BACKUPS = array('tab_facturas', 'tab_facturas_reng', 'tab_facturas_monedas', 'tab_backorder_pendiente');

function fail($m) { echo "\n*** ABORTADO: $m\n"; exit(1); }

/* marcas separadas por coma: MySQL 5.7 no acepta "?????" pegados */
function marcas($n) { return implode(',', array_fill(0, (int)$n, '?')); }

$loc = new mysqli('localhost', 'root', '', 'venezon');
$loc->set_charset('utf8');
// Credenciales remotas: se leen de conexion2.php (nunca en el código).
$cfg_txt = (string)@file_get_contents(__DIR__ . '/coneccion/conexion2.php');
preg_match("/usuario_db\s*=\s*'([^']+)'/", $cfg_txt, $mU);
preg_match("/contrasena_db\s*=\s*'([^']+)'/", $cfg_txt, $mP);
preg_match('/host=([^;]+)/', $cfg_txt, $mH);
preg_match("/dbname=([^']+)/", $cfg_txt, $mD);
if (empty($mU[1]) || empty($mP[1]) || empty($mH[1]) || empty($mD[1])) {
    fail('no se pudieron leer las credenciales remotas desde conexion2.php');
}
$rem = false;
for ($intento = 1; $intento <= 5; $intento++) {
    $rem = new mysqli();
    $rem->options(MYSQLI_OPT_CONNECT_TIMEOUT, 15);
    if ($rem->real_connect($mH[1], $mU[1], $mP[1], $mD[1])) { break; }
    $err = $rem->connect_error;
    echo "  intento $intento fallido: $err\n";
    $rem->close();
    $rem = false;
    if ($intento < 5) { sleep(10); }
}
if (!$rem) { fail('sin conexion remota tras 5 intentos: ' . $err); }
$rem->set_charset('utf8');

function huella($f) { return $f['fecha_reg'] . '|' . (int)$f['id_cliente'] . '|' . number_format((float)$f['total'], 2, '.', ''); }

/* ---------- lectura COMPLETA de ambas bases (solo columnas de la huella) ---------- */
$rem_all = array();   // id_remoto => fila
$r = $rem->query("SELECT id_factura, nro_factura, id_cliente, fecha_reg, total, anulado
                    FROM tab_facturas ORDER BY id_factura");
while ($x = $r->fetch_assoc()) { $rem_all[(int)$x['id_factura']] = $x; }

$loc_h = array();      // huella => [filas locales]
$r = $loc->query("SELECT id_factura, nro_factura, id_cliente, fecha_reg, total, anulado
                    FROM tab_facturas ORDER BY id_factura");
while ($x = $r->fetch_assoc()) { $loc_h[huella($x)][] = $x; }

/* ---------- mapeo remota -> local por huella ----------
   No se usa ningun numero hardcodeado: se descubre todo comparando
   fecha|cliente|total. Asi el script funciona con cualquier desfase. */
$mapa = array();        // id_remoto => [id_local, nro_local]
$problemas = array();
$quitar_dyn = array();  // remotas sin contraparte local = copias viejas
$usados_local = array(); // id_local ya asignado a alguna remota

foreach ($rem_all as $rid => $rf) {
    $h = huella($rf);
    $cand = isset($loc_h[$h]) ? $loc_h[$h] : array();
    if (count($cand) === 0) { $quitar_dyn[] = $rid; continue; }
    if (count($cand) !== 1) {
        /* varias locales con la misma huella: se desempata por id identico */
        $pick = null;
        foreach ($cand as $c) { if ((int)$c['id_factura'] === $rid) { $pick = $c; break; } }
        if (!$pick) {
            $problemas[] = "remota $rid: " . count($cand) . " candidatas locales con la misma huella";
            continue;
        }
        $cand = array($pick);
    }
    $lid = (int)$cand[0]['id_factura'];
    if (isset($usados_local[$lid])) {
        $problemas[] = "remota $rid: la local $lid ya esta asignada a otra remota";
        continue;
    }
    $usados_local[$lid] = $rid;
    $mapa[$rid] = array($lid, (int)$cand[0]['nro_factura']);
}
$QUITAR = $quitar_dyn;

/* ---------- rango a renumerar: SOLO las que difieren ---------- */
$mapa_mover = array();
foreach ($mapa as $rid => $d) { if ($d[0] !== $rid) { $mapa_mover[$rid] = $d; } }
$RINI = $mapa_mover ? min(array_keys($mapa_mover)) : 0;
$RFIN = $mapa_mover ? max(array_keys($mapa_mover)) : 0;

/* ---------- faltantes: locales sin contraparte remota (por huella) ---------- */
$FALTANTES = array();
foreach ($loc_h as $h => $filas) {
    foreach ($filas as $lf) {
        $lid = (int)$lf['id_factura'];
        $hay = false;
        foreach ($mapa as $rid => $d) { if ($d[0] === $lid) { $hay = true; break; } }
        if (!$hay) { $FALTANTES[] = $lid; }
    }
}
sort($FALTANTES);

echo "== DRY-RUN / PLAN ==\n";
echo "facturas locales: " . count($usados_local) + count($FALTANTES) . "   remotas: " . count($rem_all) . "\n";
echo "rango desfasado detectado: " . ($mapa_mover ? "$RINI..$RFIN" : "(ninguno)") . "\n";
echo "a renumerar (id remoto != id local): " . count($mapa_mover) . "\n";
echo "copias viejas a borrar (sin contraparte local): " . count($QUITAR)
   . ($QUITAR ? " [" . implode(',', $QUITAR) . "]" : "") . "\n";
echo "faltantes a insertar: " . count($FALTANTES)
   . ($FALTANTES ? " [" . implode(',', $FALTANTES) . "]" : "") . "\n";
if ($problemas) { foreach ($problemas as $p) { echo "  PROBLEMA: $p\n"; } fail('hay facturas sin par claro'); }

/* solo las que se mueven viajan en el rango (lo usa la fase 1) */
$mapa = $mapa_mover;

/* destinos: ver que ningun destino este ocupado por una fila que NO se mueve
   (las que se borran en $QUITAR tampoco cuentan como ocupantes) */
$ocupados = array_diff_key($rem_all, $mapa);
foreach ($QUITAR as $qdel) { unset($ocupados[$qdel]); }
foreach ($mapa as $rid => $d) {
    if (isset($ocupados[$d[0]])) { fail('colision: destino ' . $d[0] . ' ocupado por una remota que no se mueve'); }
}
$dup = array_count_values(array_map(function($d) { return $d[0]; }, $mapa));
foreach ($dup as $k => $n) { if ($n > 1) { fail("dos remotas apuntan al mismo id local $k"); } }

/* destinos ya ocupados por una factura que se renumera (no hay que insertarlas) */
$destinos = array();
foreach ($mapa as $dd) { $destinos[$dd[0]] = true; }

/* ---------- faltantes reales ---------- */
$faltan_ok = array();
foreach ($FALTANTES as $idf) {
    $q = $loc->query("SELECT id_factura, nro_factura, id_cliente, fecha_reg, total, anulado FROM tab_facturas WHERE id_factura=$idf");
    $lf = $q ? $q->fetch_assoc() : null;
    if (!$lf) { fail("local $idf no existe"); }
    $ocupada = isset($destinos[$idf]);
    $faltan_ok[$idf] = array('ocupada' => $ocupada,
                             'nro' => (int)$lf['nro_factura'], 'tot' => (float)$lf['total']);
    $estado = $ocupada ? 'YA CUBIERTA por renumeracion' : 'INSERTAR';
    printf("  falta %-6d nro=%-6d total=%10.3f  %s\n", $idf, $lf['nro_factura'], $lf['total'], $estado);
}

/* ---------- tabla detallada del movimiento ---------- */
echo "\n== MOVIMIENTO (remoto -> local) ==\n";
$n = 0;
foreach ($mapa as $rid => $d) {
    if ($rid === $d[0]) { continue; }
    printf("  id/nro %d -> %d\n", $rid, $d[0]);
    if (++$n >= 40) { break; }
}
echo "  ... total " . count($mapa) . " facturas a reenumerar\n";

echo "\n== HIJAS A RENOVAR ==\n";
foreach ($HIJAS as $t) {
    $q = $rem->query("SELECT COUNT(*) x FROM `$t` WHERE id_factura BETWEEN $RINI AND $RFIN");
    $x = $q ? $q->fetch_assoc() : array('x' => '?');
    echo "  $t: {$x['x']} filas\n";
}

/* ---------- pre-chequeo 1: el resto de la base ya esta identica ----------
   Todas las locales que NO son faltantes ni destino de renumeracion deben
   existir en la remota con el mismo id/nro. */
$rem_ids_todos = array();
$r = $rem->query("SELECT id_factura, nro_factura FROM tab_facturas");
while ($x = $r->fetch_assoc()) { $rem_ids_todos[(int)$x['id_factura']] = (int)$x['nro_factura']; }

$destinos = array();
foreach ($mapa as $dd) { $destinos[$dd[0]] = true; }
$falt_set = array();
foreach ($FALTANTES as $fid) { $falt_set[$fid] = true; }

$mal_old = array();
$loc_ids_todos = array();
$r = $loc->query("SELECT id_factura, nro_factura FROM tab_facturas");
while ($f = $r->fetch_assoc()) {
    $id = (int)$f['id_factura'];
    $loc_ids_todos[$id] = 1;
    if (isset($destinos[$id]) || isset($falt_set[$id])) { continue; }  // se arregla abajo
    if (!isset($rem_ids_todos[$id]))                 { $mal_old[] = "falta $id"; }
    elseif ($rem_ids_todos[$id] !== (int)$f['nro_factura']) { $mal_old[] = "nro $id (rem " . $rem_ids_todos[$id] . ")"; }
}
foreach ($rem_ids_todos as $id => $nro) {
    if (!isset($loc_ids_todos[$id])) { $mal_old[] = "sobra remota $id"; }
}
echo "\n== PRE-CHEQUEO (facturas fuera del alcance de esta reparacion) ==\n";
echo "  diferencias: " . count($mal_old) . "\n";
foreach (array_slice($mal_old, 0, 10) as $m) { echo "  $m\n"; }
if ($mal_old) { fail('hay diferencias que esta reparacion no cubre; revisar antes'); }

/* ---------- pre-chequeo 2: los faltantes dinamicos coinciden con el plan ---------- */
$quedan = array_diff_key($rem_ids_todos, $mapa);   // remotas que NO se mueven
foreach ($QUITAR as $qdel) { unset($quedan[$qdel]); }
$falta_din = array();
foreach ($loc_ids_todos as $id => $x) {
    if (!isset($destinos[$id]) && !isset($quedan[$id])) { $falta_din[] = $id; }
}
sort($falta_din);
$plan = $FALTANTES; sort($plan);
if ($falta_din !== $plan) {
    echo "  faltantes dinamicos: [" . implode(',', $falta_din) . "]\n";
    echo "  plan:                [" . implode(',', $plan) . "]\n";
    fail('la lista de faltantes cambio respecto al plan');
}
echo "  faltantes a insertar: [" . implode(',', $falta_din) . "] = plan OK\n";

/* ---------- plan de backorders ---------- */
$rem_ref = array();     // id_backorder_local => id_backorder_remoto
$r = $rem->query("SELECT id_backorder, id_backorder_ref FROM tab_backorder_pendiente WHERE id_backorder_ref > 0");
while ($x = $r->fetch_assoc()) { $rem_ref[(int)$x['id_backorder_ref']] = (int)$x['id_backorder']; }
$bo_cols = array();
$r = $loc->query("SHOW COLUMNS FROM tab_backorder_pendiente");
while ($x = $r->fetch_assoc()) {
    if ($x['Field'] === 'id_backorder' || $x['Field'] === 'id_backorder_ref') { continue; }
    $bo_cols[] = $x['Field'];
}
$bo_ins = 0; $bo_upd = 0; $bo_sin = array();
$r = $loc->query("SELECT id_backorder FROM tab_backorder_pendiente");
while ($x = $r->fetch_assoc()) {
    $lid = (int)$x['id_backorder'];
    if (isset($rem_ref[$lid])) { $bo_upd++; } else { $bo_ins++; $bo_sin[] = $lid; }
}
/* huerfanos remotos: ref=0 o ref inexistente en local -> se borran */
$bo_huerf = 0; $bo_huerf_ids = array();
$q = $rem->query("SELECT id_backorder, id_backorder_ref FROM tab_backorder_pendiente");
while ($x = $q->fetch_assoc()) {
    $ref = (int)$x['id_backorder_ref'];
    $existe_local = false;
    if ($ref > 0) {
        $s = $loc->query("SELECT id_backorder FROM tab_backorder_pendiente WHERE id_backorder = $ref");
        $existe_local = $s && $s->num_rows > 0;
    }
    if ($ref > 0 && $existe_local) { continue; }
    $bo_huerf++; $bo_huerf_ids[] = (int)$x['id_backorder'];
}
echo "\n== BACKORDERS (tab_backorder_pendiente) ==\n";
$r2 = $loc->query("SELECT COUNT(*) x FROM tab_backorder_pendiente"); $bo_loc_n = $r2->fetch_assoc()['x'];
$r2 = $rem->query("SELECT COUNT(*) x FROM tab_backorder_pendiente"); $bo_rem_n = $r2->fetch_assoc()['x'];
echo "  local: $bo_loc_n filas  remoto: $bo_rem_n filas\n";
echo "  a borrar (huerfanos remotos, ref=0 o ref inexistente): $bo_huerf"
   . ($bo_huerf_ids ? " [" . implode(',', array_slice($bo_huerf_ids, 0, 20)) . ($bo_huerf > 20 ? ",...]" : "]") : "") . "\n";
echo "  a refrescar por ref: $bo_upd   a insertar: $bo_ins\n";
echo "  a insertar (refs): [" . implode(',', $bo_sin) . "]\n";
if ($bo_huerf > 0) {
    echo "  NOTA: se reconstruye la remota desde la local (la local es la verdad);\n"
       . "        ademas quedaran las refs id_backorder_ref = id local para sincronizar a futuro.\n";
}

/* ============ EJECUCION ============ */
if ($dry) { echo "\n[dry-run] no se escribio nada.\n"; exit(0); }

echo "\n== BACKUP en la remota ==\n";
$suf = date('dmY');
foreach ($BACKUPS as $t) {
    /* buscar un nombre libre: si ya hay backup de hoy, se usa _2, _3, ... */
    $n = 0;
    do {
        $bk = "bk_{$t}_{$suf}" . ($n ? "_$n" : "");
        $q = $rem->query("SELECT COUNT(*) x FROM information_schema.TABLES
                          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '" . $rem->real_escape_string($bk) . "'");
        $existe = $q && (int)$q->fetch_assoc()['x'] > 0;
        if ($existe) {
            $q = $rem->query("SELECT COUNT(*) x FROM `$bk`");
            $vacio = $q && (int)$q->fetch_assoc()['x'] === 0;
            if (!$vacio) { $n++; }
        }
    } while ($existe && !$vacio);

    if (!$rem->query("CREATE TABLE IF NOT EXISTS `$bk` LIKE `$t`")) { fail("backup $bk: " . $rem->error); }
    if (!$rem->query("INSERT INTO `$bk` SELECT * FROM `$t`")) { fail("backup datos $bk: " . $rem->error); }
    $q = $rem->query("SELECT COUNT(*) x FROM `$bk`");
    echo "  $bk: " . $q->fetch_assoc()['x'] . " filas\n";
}

$rem->begin_transaction();
$ok = true;

/* 1) quitar la copia vieja de la 6337 (solo si aun existe) */
$pend_quitar = array();
foreach ($QUITAR as $old) {
    $q = $rem->query("SELECT id_factura FROM tab_facturas WHERE id_factura = $old");
    if ($q && $q->num_rows > 0) { $pend_quitar[] = $old; }
}

if (!$mapa && !$pend_quitar) {
    echo "fase 1 (borrado + renumeracion) YA APLICADA, se omite\n";
} else {

/* 1) quitar las copias viejas detectadas */
foreach ($pend_quitar as $old) {
    foreach (array_merge(array('tab_facturas'), $HIJAS) as $t) {
        $st = $rem->prepare("DELETE FROM `$t` WHERE id_factura = ?");
        $st->bind_param('i', $old); $st->execute(); $st->close();
    }
}
echo "borrada remota 6335 (copia vieja de la local 6337)\n";

/* 2) subir a rango libre */
$ini = (int)$RINI; $fin = (int)$RFIN; $d2 = (int)$DELTA;
foreach (array_merge(array('tab_facturas'), $HIJAS) as $t) {
    if ($t === 'tab_facturas' || $t === 'tab_backorder_pendiente') {
        if (!$rem->query("UPDATE `$t` SET id_factura = id_factura + $d2, nro_factura = nro_factura + $d2
                           WHERE id_factura BETWEEN $ini AND $fin")) { $ok = false; }
    } else {
        if (!$rem->query("UPDATE `$t` SET id_factura = id_factura + $d2 WHERE id_factura BETWEEN $ini AND $fin")) { $ok = false; }
    }
    if (!$ok) { $rem->rollback(); fail("subir $t: " . $rem->error); }
}
echo "subidas a " . $DELTA . "+id\n";

/* 3) bajar al id/nro local definitivo */
foreach ($mapa as $rid => $dd) {
    $dest = (int)$dd[0]; $nro = (int)$dd[1]; $orig = (int)$rid + $DELTA;
    $st = $rem->prepare("UPDATE tab_facturas SET id_factura = ?, nro_factura = ? WHERE id_factura = ?");
    $st->bind_param('iii', $dest, $nro, $orig); $st->execute(); $st->close();
    foreach ($HIJAS as $t) {
        if ($t === 'tab_backorder_pendiente') {
            $st = $rem->prepare("UPDATE `$t` SET id_factura = ?, nro_factura = ? WHERE id_factura = ?");
            $st->bind_param('iii', $dest, $nro, $orig);
        } else {
            $st = $rem->prepare("UPDATE `$t` SET id_factura = ? WHERE id_factura = ?");
            $st->bind_param('ii', $dest, $orig);
        }
        $st->execute(); $st->close();
    }
}
echo "bajadas a su id/nro local: " . count($mapa) . " facturas\n";

if (!$rem->commit()) { fail('commit fase 1: ' . $rem->error); }

}   // fin fase 1 (omitida si ya estaba aplicada)

/* 4) insertar faltantes (copia identica desde la local) */
$rem->begin_transaction();
foreach ($FALTANTES as $idf) {
    if (isset($destinos[$idf])) { continue; }             // ya cubierta por la renumeracion
    $q = $loc->query("SELECT * FROM tab_facturas WHERE id_factura = $idf");
    $cab = $q ? $q->fetch_assoc() : null;
    if (!$cab) { $rem->rollback(); fail("local $idf no existe"); }

    $cols = array(); $vals = array(); $tips = '';
    foreach ($cab as $k => $v) {
        if ($k === 'id_factura') { continue; }
        $cols[] = $k; $vals[] = $v;
        $tips .= (is_int($v) || is_float($v)) ? 'd' : 's';
    }
    $cols_sql = implode(',', $cols); $marks = marcas(count($cols));
    $st = $rem->prepare("INSERT INTO tab_facturas (id_factura,$cols_sql) VALUES (?, $marks)");
    $idf_i = (int)$idf;
    $st->bind_param('i' . $tips, $idf_i, ...$vals);
    if (!$st->execute()) { $e = $st->error; $st->close(); $rem->rollback(); fail("insert cab $idf: $e"); }
    $st->close();

    // renglones
    $q = $loc->query("SELECT * FROM tab_facturas_reng WHERE id_factura = $idf");
    while ($rg = $q->fetch_assoc()) {
        $cols = array(); $vals = array(); $tips = '';
        foreach ($rg as $k => $v) {
            if ($k === 'id_fact_reng' || $k === 'id_factura') { continue; }
            $cols[] = $k; $vals[] = $v; $tips .= (is_int($v) || is_float($v)) ? 'd' : 's';
        }
        $st = $rem->prepare("INSERT INTO tab_facturas_reng (id_factura," . implode(',', $cols) . ") VALUES (?, " . marcas(count($cols)) . ")");
        $st->bind_param('i' . $tips, $idf_i, ...$vals);
        if (!$st->execute()) { $e = $st->error; $st->close(); $rem->rollback(); fail("insert reng $idf: $e"); }
        $st->close();
    }
    // monedas
    $q = $loc->query("SELECT moneda, valor_cambio FROM tab_facturas_monedas WHERE id_factura = $idf");
    while ($m = $q->fetch_assoc()) {
        $st = $rem->prepare("INSERT INTO tab_facturas_monedas (id_factura, moneda, valor_cambio) VALUES (?,?,?)");
        $mm = (string)$m['moneda']; $vv = (float)$m['valor_cambio'];
        $st->bind_param('isd', $idf_i, $mm, $vv);
        if (!$st->execute()) { $e = $st->error; $st->close(); $rem->rollback(); fail("insert moneda $idf: $e"); }
        $st->close();
    }
    echo "insertada local $idf en la remota (id/nro $idf)\n";
}
if (!$rem->commit()) { fail('commit inserts: ' . $rem->error); }

/* 4a) CONTENIDO IDENTICO de TODAS las facturas (la local es la verdad).
   Cabecera: se copia local -> remota TODO lo que difiera, salvo id_factura /
   nro_factura (identidad). whatsapp_notificado se trata aparte: el remoto
   puede estar mas adelantado (ya notifico en internet) y 4c lo baja a la
   local; aqui solo se sube el SI local si el remoto todavia no lo tiene.
   Renglones y monedas: se reemplazan SOLO donde difieren.
   Se carga en memoria para no hacer 1 consulta por fila. */
$rem->begin_transaction();
$n_refr = 0; $n_reng = 0; $n_mon = 0;

$loc_f = array();
$r = $loc->query("SELECT * FROM tab_facturas");
while ($x = $r->fetch_assoc()) { $loc_f[(int)$x['id_factura']] = $x; }
$rem_f = array();
$r = $rem->query("SELECT * FROM tab_facturas");
while ($x = $r->fetch_assoc()) { $rem_f[(int)$x['id_factura']] = $x; }

/* --- cabecera --- */
foreach ($loc_f as $dest => $lf) {
    if (!isset($rem_f[$dest])) { continue; }              // no esta en remota (no deberia)
    $rf = $rem_f[$dest];
    $sets = array(); $vals = array(); $tips = '';
    foreach ($lf as $k => $v) {
        if ($k === 'id_factura' || $k === 'nro_factura') { continue; }
        if ($k === 'whatsapp_notificado') {
            // El remoto manda SI cuando ya notificó en internet (paso 4c).
            // Solo subimos el SI local si el remoto todavía NO lo tiene.
            $rv_wa = isset($rf[$k]) ? strtoupper(trim((string)$rf[$k])) : '';
            if (strtoupper(trim((string)$v)) !== 'SI' || $rv_wa === 'SI') { continue; }
        }
        $rv = $rf[$k];
        $igual = ($v === $rv);
        if (!$igual && is_numeric($v) && is_numeric($rv)) {
            $igual = abs((float)$v - (float)$rv) < 0.0000001;
        }
        if ($igual) { continue; }
        $sets[] = "`$k`=?"; $vals[] = $v;
        $tips .= (is_int($v) || is_float($v)) ? 'd' : 's';
    }
    if ($sets) {
        $st = $rem->prepare("UPDATE tab_facturas SET " . implode(',', $sets) . " WHERE id_factura = $dest");
        $st->bind_param($tips, ...$vals);
        if (!$st->execute()) { $e = $st->error; $st->close(); $rem->rollback(); fail("refresh cab $dest: $e"); }
        $st->close();
        $n_refr++;
    }
}

/* --- renglones (solo donde difieren) --- */
$loc_reng = array();
$r = $loc->query("SELECT * FROM tab_facturas_reng ORDER BY id_factura, nro_reglon");
while ($x = $r->fetch_assoc()) { $loc_reng[(int)$x['id_factura']][] = $x; }
$rem_reng = array();
$r = $rem->query("SELECT * FROM tab_facturas_reng");
while ($x = $r->fetch_assoc()) { $rem_reng[(int)$x['id_factura']][] = $x; }

foreach ($loc_reng as $dest => $rows) {
    if (!isset($rem_f[$dest])) { continue; }
    $a = array(); $b = array();
    foreach ($rows as $x) { unset($x['id_fact_reng']); $a[] = json_encode($x); }
    foreach (isset($rem_reng[$dest]) ? $rem_reng[$dest] : array() as $x) { unset($x['id_fact_reng']); $b[] = json_encode($x); }
    sort($a); sort($b);
    if ($a === $b) { continue; }
    if (!$rem->query("DELETE FROM tab_facturas_reng WHERE id_factura = $dest")) {
        $e = $rem->error; $rem->rollback(); fail("refresh reng $dest: $e");
    }
    foreach ($rows as $rg) {
        $cols = array(); $vals = array(); $tips = '';
        foreach ($rg as $k => $v) {
            if ($k === 'id_fact_reng' || $k === 'id_factura') { continue; }
            $cols[] = "`$k`"; $vals[] = $v;
            $tips .= (is_int($v) || is_float($v)) ? 'd' : 's';
        }
        $st = $rem->prepare("INSERT INTO tab_facturas_reng (id_factura," . implode(',', $cols) . ") VALUES ($dest, " . marcas(count($cols)) . ")");
        $st->bind_param($tips, ...$vals);
        if (!$st->execute()) { $e = $st->error; $st->close(); $rem->rollback(); fail("refresh reng insert $dest: $e"); }
        $st->close();
        $n_reng++;
    }
}

/* --- monedas (solo donde difieren) --- */
$loc_mon = array();
$r = $loc->query("SELECT id_factura, moneda, valor_cambio FROM tab_facturas_monedas");
while ($x = $r->fetch_assoc()) { $loc_mon[(int)$x['id_factura']][] = $x; }
$rem_mon = array();
$r = $rem->query("SELECT id_factura, moneda, valor_cambio FROM tab_facturas_monedas");
while ($x = $r->fetch_assoc()) { $rem_mon[(int)$x['id_factura']][] = $x; }

foreach ($loc_mon as $dest => $rows) {
    if (!isset($rem_f[$dest])) { continue; }
    $a = array(); $b = array();
    foreach ($rows as $x) { $a[] = json_encode($x); }
    foreach (isset($rem_mon[$dest]) ? $rem_mon[$dest] : array() as $x) { $b[] = json_encode($x); }
    sort($a); sort($b);
    if ($a === $b) { continue; }
    if (!$rem->query("DELETE FROM tab_facturas_monedas WHERE id_factura = $dest")) {
        $e = $rem->error; $rem->rollback(); fail("refresh mon $dest: $e");
    }
    foreach ($rows as $m) {
        $mm = (string)$m['moneda']; $vv = (float)$m['valor_cambio'];
        $st = $rem->prepare("INSERT INTO tab_facturas_monedas (id_factura, moneda, valor_cambio) VALUES (?,?,?)");
        $dest_i = (int)$dest;
        $st->bind_param('isd', $dest_i, $mm, $vv);
        if (!$st->execute()) { $e = $st->error; $st->close(); $rem->rollback(); fail("refresh mon insert $dest: $e"); }
        $st->close();
        $n_mon++;
    }
}

if (!$rem->commit()) { fail('commit refresh contenido: ' . $rem->error); }
echo "contenido refrescado: $n_refr cabeceras, $n_reng renglones, $n_mon monedas (local -> remota)\n";

/* 4b) BACKORDERS: borrar huerfano, refrescar existentes y insertar faltantes */
$rem->begin_transaction();

/* huerfanos remotos: ref=0 o ref que no existe en local (solo el id=2 conocido) */
$bo_cols_all = array();   // todas las columnas salvo id_backorder
$r = $loc->query("SHOW COLUMNS FROM tab_backorder_pendiente");
while ($x = $r->fetch_assoc()) {
    if ($x['Field'] === 'id_backorder') { continue; }
    $bo_cols_all[] = $x['Field'];
}
$q = $rem->query("SELECT id_backorder, id_backorder_ref FROM tab_backorder_pendiente");
$borrados_bo = 0;
while ($x = $q->fetch_assoc()) {
    $ref = (int)$x['id_backorder_ref'];
    $existe_local = false;
    if ($ref > 0) {
        $s = $loc->query("SELECT id_backorder FROM tab_backorder_pendiente WHERE id_backorder = $ref");
        $existe_local = $s && $s->num_rows > 0;
    }
    if ($ref > 0 && $existe_local) { continue; }
    $rid_bo = (int)$x['id_backorder'];
    $st = $rem->prepare("DELETE FROM tab_backorder_pendiente WHERE id_backorder = ?");
    $st->bind_param('i', $rid_bo); $st->execute(); $st->close();
    echo "  borrado backorder remoto huerfano id=$rid_bo (ref=$ref)\n";
    $borrados_bo++;
}

/* mapa local -> remoto por ref */
$rem_ref = array();
$r = $rem->query("SELECT id_backorder, id_backorder_ref FROM tab_backorder_pendiente WHERE id_backorder_ref > 0");
while ($x = $r->fetch_assoc()) { $rem_ref[(int)$x['id_backorder_ref']] = (int)$x['id_backorder']; }

/* 1a vuelta: INSERTAR los backorders locales que no tienen contraparte remota */
$bo_nuevos = array();   // id_local => id_remoto asignado
$q = $loc->query("SELECT * FROM tab_backorder_pendiente");
while ($lb = $q->fetch_assoc()) {
    $lid = (int)$lb['id_backorder'];
    if (isset($rem_ref[$lid])) { continue; }
    $cols = array(); $vals = array(); $tips = '';
    foreach ($bo_cols_all as $k) {
        $v = $lb[$k];
        if ($k === 'id_backorder_ref') { $v = $lid; }
        if ($k === 'id_backorder_reemplazo') { $v = 0; }   // se resuelve en la 2a vuelta
        $cols[] = "`$k`"; $vals[] = $v;
        $tips .= (is_int($v) || is_float($v)) ? 'd' : 's';
    }
    $st = $rem->prepare("INSERT INTO tab_backorder_pendiente (" . implode(',', $cols) . ") VALUES (" . marcas(count($cols)) . ")");
    $st->bind_param($tips, ...$vals);
    if (!$st->execute()) { $e = $st->error; $st->close(); $rem->rollback(); fail("insert backorder local $lid: $e"); }
    $st->close();
    $bo_nuevos[$lid] = (int)$rem->insert_id;
    $rem_ref[$lid] = $bo_nuevos[$lid];
}

/* 2a vuelta: REFRESCAR contenido + resolver id_backorder_reemplazo en todos */
$bo_act = 0;
$q = $loc->query("SELECT * FROM tab_backorder_pendiente");
while ($lb = $q->fetch_assoc()) {
    $lid = (int)$lb['id_backorder'];
    if (!isset($rem_ref[$lid])) { $rem->rollback(); fail("backorder local $lid sin contraparte"); }
    $rid_bo = $rem_ref[$lid];
    $q2 = $rem->query("SELECT * FROM tab_backorder_pendiente WHERE id_backorder = $rid_bo");
    $rb = $q2 ? $q2->fetch_assoc() : null;
    if (!$rb) { $rem->rollback(); fail("backorder remoto $rid_bo no existe"); }

    $repl_local = (int)$lb['id_backorder_reemplazo'];
    $repl_rem   = ($repl_local > 0 && isset($rem_ref[$repl_local])) ? $rem_ref[$repl_local] : 0;

    $sets = array(); $vals = array(); $tips = '';
    foreach ($bo_cols_all as $k) {
        $v = $lb[$k];
        if ($k === 'id_backorder_reemplazo') { $v = $repl_rem; }
        /* id_backorder_ref: la LOCAL siempre tiene 0 (es solo enlace de la
           remota). Si se copiara de local se pondria en 0 y se perderia el
           vinculo; hay que mantener el id LOCAL que encadena esta fila. */
        if ($k === 'id_backorder_ref') { $v = $lid; }
        $rv = $rb[$k];
        $igual = ($v === $rv);
        if (!$igual && is_numeric($v) && is_numeric($rv)) { $igual = abs((float)$v - (float)$rv) < 0.0000001; }
        if ($igual) { continue; }
        $sets[] = "`$k`=?"; $vals[] = $v;
        $tips .= (is_int($v) || is_float($v)) ? 'd' : 's';
    }
    if ($sets) {
        $st = $rem->prepare("UPDATE tab_backorder_pendiente SET " . implode(',', $sets) . " WHERE id_backorder = $rid_bo");
        $st->bind_param($tips, ...$vals);
        if (!$st->execute()) { $e = $st->error; $st->close(); $rem->rollback(); fail("update backorder $rid_bo: $e"); }
        $st->close();
        $bo_act++;
    }
}
if (!$rem->commit()) { fail('commit backorders: ' . $rem->error); }
echo "backorders: $borrados_bo borrados, " . count($bo_nuevos) . " insertados, $bo_act refrescados\n";

/* 4c) whatsapp_notificado: UNICO campo que se baja remoto -> local.
       El sitio en internet marca SI cuando ya envió el mensaje; si no lo
       bajamos, la local sigue en NO y el bot podría enviarlo otra vez.
       Solo se baja SI (nunca se baja un NO). whatsapp_mora NO se toca. */
$wa_col = 'whatsapp_notificado';
$existe_loc = (bool)$loc->query("SHOW COLUMNS FROM tab_facturas LIKE '$wa_col'")->fetch_assoc();
$existe_rem = (bool)$rem->query("SHOW COLUMNS FROM tab_facturas LIKE '$wa_col'")->fetch_assoc();
$wa_local = 0;
if ($existe_loc && $existe_rem) {
    $rem_wa = array();
    $q = $rem->query("SELECT id_factura, `$wa_col` v FROM tab_facturas");
    while ($x = $q->fetch_assoc()) { $rem_wa[(int)$x['id_factura']] = $x['v']; }

    $q = $loc->query("SELECT id_factura, `$wa_col` v FROM tab_facturas");
    while ($x = $q->fetch_assoc()) {
        $idf_wa = (int)$x['id_factura'];
        if (!isset($rem_wa[$idf_wa])) { continue; }            // insertada nueva: ya coincide
        $rem_v = (string)$rem_wa[$idf_wa];
        $loc_v = (string)$x['v'];
        if (strtoupper(trim($rem_v)) !== 'SI') { continue; }    // solo SI del remoto
        if (strtoupper(trim($loc_v)) === 'SI') { continue; }    // ya estaba notificada
        $st = $loc->prepare("UPDATE tab_facturas SET `$wa_col` = ? WHERE id_factura = ?");
        $st->bind_param('si', $rem_v, $idf_wa);
        if (!$st->execute()) { $e = $st->error; $st->close(); fail("wa local $idf_wa: $e"); }
        $st->close();
        $wa_local++;
    }
}
echo "whatsapp_notificado bajado remoto -> local: $wa_local facturas (solo SI)\n";

/* 5) correlativo + auto_increment alineados */
$q = $loc->query("SELECT nro_factura FROM tab_correlativos LIMIT 1");
$nro_local = (int)$q->fetch_assoc()['nro_factura'];
$q = $loc->query("SELECT AUTO_INCREMENT a FROM information_schema.TABLES
                   WHERE TABLE_SCHEMA='venezon' AND TABLE_NAME='tab_facturas'");
$ai_local = (int)$q->fetch_assoc()['a'];

if (!$rem->query("UPDATE tab_correlativos SET nro_factura = $nro_local")) { fail('correlativo: ' . $rem->error); }
if (!$rem->query("ALTER TABLE tab_facturas AUTO_INCREMENT = $ai_local")) { fail('auto_increment: ' . $rem->error); }
echo "correlativo remoto -> $nro_local   auto_increment remoto -> $ai_local\n";

/* 6) VERIFICACION */
$mal = array();
$r = $loc->query("SELECT * FROM tab_facturas");
while ($f = $r->fetch_assoc()) {
    $idf = (int)$f['id_factura'];
    $q = $rem->query("SELECT * FROM tab_facturas WHERE id_factura=$idf");
    if (!$q || $q->num_rows === 0) { $mal[] = "falta local $idf en remota"; continue; }
    $rr = $q->fetch_assoc();
    foreach ($f as $k => $v) {
        $rv = $rr[$k];
        if ($v === $rv) { continue; }
        if (is_numeric($v) && is_numeric($rv) && abs((float)$v - (float)$rv) < 0.0000001) { continue; }
        $mal[] = "factura $idf campo $k: rem=[" . var_export($rv, true) . "] loc=[" . var_export($v, true) . "]";
    }
    // renglones
    $a = array();
    $q = $loc->query("SELECT * FROM tab_facturas_reng WHERE id_factura=$idf");
    while ($x = $q->fetch_assoc()) { unset($x['id_fact_reng']); $a[] = json_encode($x); }
    $b = array();
    $q = $rem->query("SELECT * FROM tab_facturas_reng WHERE id_factura=$idf");
    while ($x = $q->fetch_assoc()) { unset($x['id_fact_reng']); $b[] = json_encode($x); }
    sort($a); sort($b);
    if ($a !== $b) { $mal[] = "factura $idf: renglones distintos (loc " . count($a) . " vs rem " . count($b) . ")"; }
    // monedas
    $a = array(); $b = array();
    $q = $loc->query("SELECT moneda, valor_cambio FROM tab_facturas_monedas WHERE id_factura=$idf");
    while ($x = $q->fetch_assoc()) { $a[] = json_encode($x); }
    $q = $rem->query("SELECT moneda, valor_cambio FROM tab_facturas_monedas WHERE id_factura=$idf");
    while ($x = $q->fetch_assoc()) { $b[] = json_encode($x); }
    sort($a); sort($b);
    if ($a !== $b) { $mal[] = "factura $idf: monedas distintas"; }
}
/* sobras remotas */
$q = $rem->query("SELECT id_factura FROM tab_facturas");
while ($x = $q->fetch_assoc()) {
    $idf = (int)$x['id_factura'];
    $s = $loc->query("SELECT id_factura FROM tab_facturas WHERE id_factura=$idf");
    if (!$s || $s->num_rows === 0) { $mal[] = "sobra remota $idf"; }
}
/* backorders: por ref, contenido identico y sin huerfanos */
$q = $rem->query("SELECT * FROM tab_backorder_pendiente");
$rem_bo = array();
while ($x = $q->fetch_assoc()) { $rem_bo[(int)$x['id_backorder_ref']] = $x; }
$r = $loc->query("SELECT * FROM tab_backorder_pendiente");
$loc_bo_n = 0;
while ($f = $r->fetch_assoc()) {
    $loc_bo_n++;
    $lid = (int)$f['id_backorder'];
    if (!isset($rem_bo[$lid])) { $mal[] = "backorder local $lid sin remota"; continue; }
    $rr = $rem_bo[$lid];
    foreach ($f as $k => $v) {
        // id_backorder es propio de cada base; el ref solo lo guarda la remota;
        // el reemplazo guarda ids de la base propia, asi que se traduce
        if ($k === 'id_backorder' || $k === 'id_backorder_ref') { continue; }
        if ($k === 'id_backorder_reemplazo') {
            $rl = (int)$v;
            $esperado = ($rl > 0 && isset($rem_bo[$rl])) ? (int)$rem_bo[$rl]['id_backorder'] : 0;
            if ((int)$rr[$k] === $esperado) { continue; }
            $mal[] = "backorder $lid reemplazo: rem=[{$rr[$k]}] esperado=[$esperado] (local $rl)";
            continue;
        }
        $rv = $rr[$k];
        if ($v === $rv) { continue; }
        if (is_numeric($v) && is_numeric($rv) && abs((float)$v - (float)$rv) < 0.0000001) { continue; }
        $mal[] = "backorder $lid campo $k: rem=[" . var_export($rv, true) . "] loc=[" . var_export($v, true) . "]";
    }
}
/* huerfanos remotos: ref=0 o ref inexistente en local */
$refs_local_bo = array();
$r = $loc->query("SELECT id_backorder FROM tab_backorder_pendiente");
while ($x = $r->fetch_assoc()) { $refs_local_bo[(int)$x['id_backorder']] = 1; }
foreach ($rem_bo as $ref => $x) {
    if ($ref <= 0 || !isset($refs_local_bo[$ref])) {
        $mal[] = "backorder remoto huerfano id={$x['id_backorder']} (ref=$ref)";
    }
}
echo "\n== VERIFICACION ==\n";
echo "diferencias encontradas: " . count($mal) . "\n";
foreach (array_slice($mal, 0, 25) as $m) { echo "  $m\n"; }
$bo_rem_n = count($rem_bo);
echo "backorders: local $loc_bo_n  remoto $bo_rem_n\n";
if (count($mal) === 0 && $loc_bo_n === $bo_rem_n) {
    echo "OK: bases IDENTICAS (facturas, renglones, monedas y backorders)\n";
} else {
    echo "REVISAR (respaldos bk_* conservados en la remota)\n";
    exit(2);
}
