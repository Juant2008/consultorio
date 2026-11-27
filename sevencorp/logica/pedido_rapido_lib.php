<?php
/**
 * logica/pedido_rapido_lib.php
 *
 * Libreria compartida del modulo de FACTURACION RAPIDA POR PEDIDO PEGADO.
 * Archivos que la usan:
 *   - pedido_factura_rapido.php          (pegar pedido + revisar + elegir cliente)
 *   - pedido_factura_rapido_guardar.php  (transfiere almacen -> oficina y graba la factura)
 *   - pedido_factura_rapido_imprimir.php (impresion de la factura)
 *
 * NO modifica ningun archivo del flujo actual (buscar_clientes / elegir_precio /
 * crear_factura_nuevo / transferir_productos_panel).
 */

/* ------------------------------------------------------------------ */
/* Utilidades                                                          */
/* ------------------------------------------------------------------ */
function pr_sesion_ok()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION['usuario']) || $_SESSION['usuario'] === '') {
        header('Location: error1.php');
        exit();
    }
}

/**
 * bind_param() de mysqli exige referencias. Esta funcion empaqueta los
 * valores en un array de referencias y lo llama correctamente.
 */
function pr_bind($stmt, $tipos, array $params)
{
    $stmt->bind_param($tipos, ...$params);
}

function pr_ejecutar($stmt, $tipos, array $params)
{
    if (strlen($tipos) !== count($params)) {
        throw new Exception(
            'bind_param incoherente: ' . strlen($tipos) . ' tipo(s) para '
            . count($params) . ' valor(es).'
        );
    }
    $stmt->bind_param($tipos, ...$params);
    return $stmt->execute();
}
/* ------------------------------------------------------------------ */
/* 1) PARSEO DEL PEDIDO PEGADO                                        */
/* ------------------------------------------------------------------ */
/* 1) PARSEO DEL PEDIDO PEGADO                                        */
/* ------------------------------------------------------------------ */
/**
 * Normaliza un archivo pegado/cargado (.txt / .csv / .tsv):
 * quita BOM, convierte a UTF-8 si hace falta y limpia los espacios
 * invisibles. Devuelve el listado tal cual (una línea por producto).
 */
function pr_normalizar_listado($crudo)
{
    $s = (string)$crudo;
    if ($s === '') {
        return '';
    }
    // BOM de UTF-8 / UTF-16LE
    if (substr($s, 0, 3) === "\xEF\xBB\xBF") {
        $s = substr($s, 3);
    } elseif (substr($s, 0, 2) === "\xFF\xFE") {
        $t = @iconv('UTF-16LE', 'UTF-8', substr($s, 2));
        if ($t !== false) {
            $s = $t;
        }
    }
    // Si no es UTF-8 valido se convierte desde Latin-1
    if (!@mb_check_encoding($s, 'UTF-8')) {
        $t = @iconv('ISO-8859-1', 'UTF-8//TRANSLIT', $s);
        if ($t !== false) {
            $s = $t;
        }
    }
    $s = str_replace("\xc2\xa0", ' ', $s);
    return rtrim($s, "\r\n");
}

/**
 * Formatos aceptados por línea:
 *   ML3807.  cant 3
 *   FGM549. cant 2
 *   MF986.     cant 12
 *   100944    cant 12
 *   1) RC9YC4 cantidad 4
 *   ML3807 x 3
 *   ML3807 3                (codigo + cantidad al final)
 *   ML3807 3; FGM549 2       (varios renglones en la misma linea)
 *
 * Devuelve: ['items' => [codigo,cantidad,origen], 'ignoradas' => [texto]]
 */
function pr_parsear_pedido($texto, $mysqli = null)
{
    $items     = array();
    $ignoradas = array();

    $texto = str_replace("\xc2\xa0", ' ', (string)$texto);
    $crudas = preg_split('/\r\n|\r|\n/', $texto);

    foreach ($crudas as $linea) {
        $linea = trim($linea);
        if ($linea === '') {
            continue;
        }
        // Varios renglones en una sola linea
        $partes = preg_split('/\s*[;|]\s*/', $linea);
        foreach ($partes as $parte) {
            $parte = trim($parte);
            if ($parte === '') {
                continue;
            }
            // "38006X 438008X 4" = dos renglones pegados con el separador "X"
            foreach (pr_separar_x($parte, $mysqli) as $trozo) {
                $trozo = trim($trozo);
                if ($trozo === '') {
                    continue;
                }
                $r = pr_parsear_linea($trozo, $mysqli);
                if ($r === null) {
                    $ignoradas[] = $trozo;
                } else {
                    $items[] = $r;
                }
            }
        }
    }

    // Si se pego un renglon contra otro ("... 10" + "15678-31010 ...") o el
    // codigo no existe, intenta separarlo con ayuda de tab_productos.
    if ($mysqli instanceof mysqli) {
        $items = pr_reparar_items($mysqli, $items);
        // El vendedor pudo escribir la DESCRIPCION en vez del codigo:
        // "FILTRO ACEITE COROLLA 2" / "2 FILTRO ACEITE COROLLA" -> ML4967
        $items = pr_resolver_items_descripcion($mysqli, $items);
    }

    // Agrupa codigos repetidos sumando cantidades
    $acum = array();
    foreach ($items as $it) {
        $key = $it['codigo'];
        if (isset($acum[$key])) {
            $acum[$key]['cantidad'] += $it['cantidad'];
            $acum[$key]['origen'][]   = $it['origen'];
        } else {
            $it['origen'] = array($it['origen']);
            $acum[$key]   = $it;
        }
    }

    return array(
        'items'     => array_values($acum),
        'ignoradas' => $ignoradas,
    );
}

/**
 * El vendedor separa cantidad con "X" y a veces pega todos los renglones en
 * una sola linea (se perdieron los saltos de linea al copiarlo):
 *   "38006X 438008X 438009X 4"  ->  "38006 4"  "38008 4"  "38009 4"
 * Solo se parte cuando la parte izquierda EXISTE en tab_productos, asi un
 * codigo que traiga una "x" pegada no se rompe.
 */
function pr_separar_x($texto, $mysqli = null)
{
    $t = trim((string)$texto);
    if ($t === '' || !preg_match_all('/[x\*\x{00D7}]/iu', $t, $mm) || count($mm[0]) < 2) {
        return array($t);   // un solo "X": lo parsea el camino normal
    }

    $salida = array();
    $resto  = $t;
    while ($resto !== '') {
        // primero corta donde la izquierda SI es un codigo de tab_productos;
        // si ningun corte cumple, corta igual por estructura (el codigo que no
        // exista queda marcado con su sugerencia, como siempre).
        $corte = pr_cortar_seccion_x($resto, $mysqli, true);
        if ($corte === null) {
            $corte = pr_cortar_seccion_x($resto, $mysqli, false);
        }
        if ($corte === null) {
            $salida[] = $resto;
            break;
        }
        $salida[] = $corte['texto'];
        $resto    = $corte['resto'];
    }
    return $salida;
}

/**
 * Corta el PRIMER "CODIGO x CANTIDAD" de un texto con varios pegados.
 * Devuelve array('texto' => 'CODIGO cantidad', 'resto' => '...') o null.
 * La cantidad se corta en el punto donde empieza el SIGUIENTE "codigo X".
 */
function pr_cortar_seccion_x($t, $mysqli = null, $solo_existente = true)
{
    if (!preg_match_all('/[x\*\x{00D7}]/iu', $t, $mm, PREG_OFFSET_CAPTURE)) {
        return null;
    }
    $largo = strlen($t);

    foreach ($mm[0] as $mk) {
        $p   = $mk[1];
        $izq = trim(substr($t, 0, $p));
        if ($izq === '') {
            continue;
        }
        $i = $p + strlen($mk[0]);
        while ($i < $largo && ($t[$i] === ' ' || $t[$i] === "\t")) {
            $i++;
        }
        if ($i >= $largo || !ctype_digit($t[$i])) {
            continue;
        }
        $j = $i;
        while ($j < $largo && ctype_digit($t[$j])) {
            $j++;
        }

        $codigo = pr_normaliza_codigo($izq);
        if ($codigo === '' || strlen($codigo) > 40) {
            continue;
        }
        if (!$solo_existente && strpos($codigo, ' ') !== false) {
            continue;   // respaldo: solo trozos de UNA palabra (parece codigo)
        }
        if ($solo_existente && $mysqli instanceof mysqli && !pr_existe_producto($mysqli, $codigo)) {
            continue;   // la izquierda no es un codigo real: se prueba otro corte
        }

        $digitos = substr($t, $i, $j - $i);
        for ($k = 1; $k <= strlen($digitos); $k++) {
            $cant  = (int)substr($digitos, 0, $k);
            $resto = trim(substr($t, $i + $k));
            if ($resto === '') {
                return array('texto' => $codigo . ' ' . $cant, 'resto' => '');
            }
            // El resto debe arrancar con otro "codigo X" (structure check)
            if (preg_match('/^([^\s]*[^\s*x\*\x{00D7}])\s*[x\*\x{00D7}]\s*\d/iu', $resto)) {
                return array('texto' => $codigo . ' ' . $cant, 'resto' => $resto);
            }
        }
    }
    return null;
}

/**
 * ¿Existe el codigo tal cual en tab_productos? (SOLO coincidencia exacta,
 * sin LIKE, para no confundir "8-31010" con "15678-31010").
 */
function pr_existe_producto($mysqli, $codigo)
{
    $codigo = trim((string)$codigo);
    if ($codigo === '') {
        return false;
    }
    $sql = 'SELECT 1 FROM tab_productos
            WHERE producto = ? OR cod_producto_1 = ? OR cod_producto_2 = ?
               OR TRIM(equivalencia) = ?
            LIMIT 1';
    if ($stmt = $mysqli->prepare($sql)) {
        pr_ejecutar($stmt, 'ssss', array($codigo, $codigo, $codigo, $codigo));
        $row = $stmt->get_result()->fetch_row();
        $stmt->close();
        return !empty($row);
    }
    return false;
}

/**
 * Revisa los renglones cuyo codigo no esta en tab_productos y trata de
 * separarlos. Ej: "15678-21010 1015678-31010" con cantidad 10 se convierte en
 *   15678-21010 x 10   y   15678-31010 x 10
 */
function pr_reparar_items($mysqli, array $items)
{
    $salida = array();
    foreach ($items as $it) {
        $codigo = (string)$it['codigo'];
        if (pr_existe_producto($mysqli, $codigo)) {
            $salida[] = $it;
            continue;
        }
        if (strpos($codigo, ' ') === false) {
            // "1015678-31010" = "10" pegado al inicio de "15678-31010":
            // el prefijo que sobra es la cantidad de la linea anterior.
            $corte = pr_cortar_cantidad($mysqli, $codigo);
            $salida[] = ($corte !== null)
                ? array(
                    'codigo'   => $corte['codigo'],
                    'cantidad' => max(1, (int)$it['cantidad']),
                    'origen'   => $it['origen'],
                )
                : $it;
            continue;
        }
        $rep = pr_reparar_texto($mysqli, $codigo, (int)$it['cantidad']);
        if (count($rep) === 1 && $rep[0]['codigo'] === $codigo) {
            $salida[] = $it;
            continue;
        }
        foreach ($rep as $r) {
            $salida[] = array(
                'codigo'   => $r['codigo'],
                'cantidad' => $r['cantidad'],
                'origen'   => $it['origen'],
            );
        }
    }
    return $salida;
}

function pr_reparar_texto($mysqli, $codigo, $cantidad)
{
    $toks   = preg_split('/\s+/', trim((string)$codigo), -1, PREG_SPLIT_NO_EMPTY);
    $salida = array();
    $acc    = '';

    foreach ($toks as $t) {
        if (preg_match('/^\d+$/', $t)) {                 // cantidad suelta
            if ($acc !== '' && pr_existe_producto($mysqli, $acc)) {
                $salida[] = array('codigo' => $acc, 'cantidad' => (int)$t);
                $acc = '';
                continue;
            }
            if ($acc !== '') {
                // los digitos forman parte del codigo: "MF 5870"
                $acc .= ' ' . $t;
                continue;
            }
            continue;
        }

        $nuevo = trim($acc . ' ' . $t);
        if (pr_existe_producto($mysqli, $nuevo)) {
            $acc = $nuevo;
            continue;
        }

        if ($acc !== '') {
            // la cantidad vino pegada al principio del codigo:
            // "1015678-31010" = "10" + "15678-31010"
            $corte = pr_cortar_cantidad($mysqli, $t);
            if ($corte !== null) {
                $salida[] = array('codigo' => $acc, 'cantidad' => $corte['cantidad']);
                $acc = $corte['codigo'];
                continue;
            }
        }

        $acc = $nuevo;
    }

    if ($acc !== '') {
        $salida[] = array('codigo' => $acc, 'cantidad' => max(1, (int)$cantidad));
    }

    return $salida;
}

/**
 * "1015678-31010" -> ['cantidad'=>10,'codigo'=>'15678-31010'] si el resto
 * existe exacto en tab_productos; null si no se puede separar.
 */
function pr_cortar_cantidad($mysqli, $token)
{
    if (!preg_match('/^\d{2,12}\D/', $token)) {   // tiene que empezar con digitos y seguir con un codigo
        return null;
    }
    $largo = strlen($token);
    for ($i = 1; $i <= min(6, $largo - 2); $i++) {
        $cant  = substr($token, 0, $i);
        $resto = trim(substr($token, $i));
        if ($resto !== '' && pr_existe_producto($mysqli, $resto)) {
            return array('cantidad' => (int)$cant, 'codigo' => $resto);
        }
    }
    return null;
}

function pr_normaliza_codigo($codigo)
{
    $codigo = strtoupper(trim((string)$codigo));
    $codigo = preg_replace('/[\s\.,;:\-#*]+$/', '', $codigo);  // "ML3387.-" -> "ML3387"
    $codigo = preg_replace('/^[\s\.,;:\-#*]+/', '', $codigo);
    return trim($codigo);
}

/**
 * Devuelve el codigo TAL COMO ESTA en tab_productos, probando las variantes
 * normales de escritura: "MF 5870" / "MF.5870" / "mf-5870" -> "MF5870".
 * Devuelve '' si ninguna variante existe.
 */
function pr_codigo_real($mysqli, $codigo)
{
    $codigo = pr_normaliza_codigo($codigo);
    if ($codigo === '' || !($mysqli instanceof mysqli)) {
        return '';
    }
    if (pr_existe_producto($mysqli, $codigo)) {
        return $codigo;
    }
    $variantes = array(
        preg_replace('/[\s\.]+/', '', $codigo),   // "MF 5870" -> "MF5870"
        preg_replace('/\s+/', '.', $codigo),      // "MF 5870" -> "MF.5870"
        preg_replace('/[\s\.]+/', '-', $codigo),  // "MF 5870" -> "MF-5870"
        str_replace('.', '', $codigo),
    );
    foreach (array_unique($variantes) as $v) {
        $v = pr_normaliza_codigo($v);
        if ($v !== '' && $v !== $codigo && pr_existe_producto($mysqli, $v)) {
            return $v;
        }
    }
    return '';
}

/* ------------------------------------------------------------------ */
/* 1b) CONFUSIONES LETRA <-> NUMERO (lectura de foto / dedazo)          */
/*     "2S653B438AB" leido como "256538438AB" (S=5, B=8)               */
/* ------------------------------------------------------------------ */
function pr_pares_confundibles()
{
    return array(
        'S' => array('5'), '5' => array('S'),
        'B' => array('8'), '8' => array('B'),
        'O' => array('0'), '0' => array('O'),
        'I' => array('1'), 'L' => array('1'), '1' => array('I', 'L'),
        'Z' => array('2'), '2' => array('Z'),
        'G' => array('6'), '6' => array('G'),
        'T' => array('7'), '7' => array('T'),
        'Q' => array('9'), '9' => array('Q'),
        'A' => array('4'), '4' => array('A'),
        'E' => array('3'), '3' => array('E'),
    );
}

/**
 * Genera variantes del codigo cambiando hasta 2 caracteres confundibles.
 * Se usa para sugerir (y corregir, si es unico) lo que la foto leyo mal.
 */
function pr_variantes_confundibles($codigo, $max_cambios = 2, $tope = 200)
{
    $base = strtoupper(trim((string)$codigo));
    if ($base === '') {
        return array();
    }
    $mapa = pr_pares_confundibles();
    $largo = strlen($base);
    $cambios = array();
    for ($i = 0; $i < $largo; $i++) {
        $c = $base[$i];
        if (isset($mapa[$c])) {
            $cambios[$i] = $mapa[$c];
        }
    }
    if (empty($cambios)) {
        return array();
    }

    $vistos = array($base => $base);

    foreach ($cambios as $i => $reemplazos) {
        foreach ($reemplazos as $r) {
            $v = $base;
            $v[$i] = $r;
            $vistos[$v] = $v;
        }
    }

    if ($max_cambios >= 2) {
        $pos = array_keys($cambios);
        $npos = count($pos);
        for ($a = 0; $a < $npos; $a++) {
            for ($b = $a + 1; $b < $npos; $b++) {
                foreach ($cambios[$pos[$a]] as $ra) {
                    foreach ($cambios[$pos[$b]] as $rb) {
                        $v = $base;
                        $v[$pos[$a]] = $ra;
                        $v[$pos[$b]] = $rb;
                        $vistos[$v] = $v;
                        if (count($vistos) >= $tope) {
                            break 4;
                        }
                    }
                }
            }
        }
    }

    return array_values($vistos);
}

/**
 * Busca en tab_productos las variantes confundibles del codigo.
 * Devuelve filas (producto, descripcion) ordenadas por activo.
 */
function pr_productos_confundibles($mysqli, $codigo, $limite = 8)
{
    if (!($mysqli instanceof mysqli)) {
        return array();
    }
    $base = strtoupper(trim((string)$codigo));
    $vars = pr_variantes_confundibles($base, 2, 200);
    $vars = array_values(array_diff($vars, array($base)));
    if (count($vars) === 0) {
        return array();
    }

    $marcas = implode(',', array_fill(0, count($vars), '?'));
    $sql = 'SELECT producto, descripcion FROM tab_productos
             WHERE producto IN (' . $marcas . ')
                OR cod_producto_1 IN (' . $marcas . ')
                OR cod_producto_2 IN (' . $marcas . ')
                OR TRIM(equivalencia) IN (' . $marcas . ')
             ORDER BY (activo = "SI") DESC, producto ASC
             LIMIT ' . (int)$limite;
    $tipos  = str_repeat('s', 4 * count($vars));
    $params = array_merge($vars, $vars, $vars, $vars);

    if (!($stmt = $mysqli->prepare($sql))) {
        return array();
    }
    pr_ejecutar($stmt, $tipos, $params);
    $filas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $filas ? $filas : array();
}

/**
 * Correccion automatica SOLO si todas las variantes apuntan al MISMO producto.
 * Si hay mas de un candidato, no se toca el codigo y se deja la sugerencia.
 */
function pr_codigo_confundible($mysqli, $codigo)
{
    $filas = pr_productos_confundibles($mysqli, $codigo, 10);
    $productos = array();
    foreach ($filas as $f) {
        $productos[(string)$f['producto']] = 1;
    }
    return (count($productos) === 1) ? array_key_first($productos) : '';
}

/**
 * Parsea el cuerpo de un renglon (sin numeracion ni viñetas).
 * Devuelve array(codigo, cantidad, origen) o null si no trae cantidad.
 */
function pr_parsear_cuerpo($texto, $mysqli = null)
{
    $t = trim((string)$texto);
    if ($t === '') {
        return null;
    }

    // Unidad al final ("B11001. 2 1Bolsas"): no es cantidad ni codigo.
    // A veces la unidad trae la cantidad pegada y ES la cantidad
    // ("B11001 1BOLSA" = 1 bolsa): se prueban las dos lecturas y se queda
    // la que de un producto que exista.
    $uni = '(?:bolsas?|unidades?|und(?:es)?|uds?|cajas?|pzas?|piezas?|paqs?|paquetes?|packs?|juegos?|sets?)';
    if (preg_match('/\s+\d+\s*' . $uni . '\.?\s*$/iu', $t)) {
        $sin_unidad = trim(preg_replace('/\s+\d+\s*' . $uni . '\.?\s*$/iu', '', $t));
        $con_numero = trim(preg_replace('/(\d+)\s*' . $uni . '\.?\s*$/iu', '$1', $t));
        if ($mysqli instanceof mysqli && $sin_unidad !== '' && $con_numero !== ''
            && $con_numero !== $sin_unidad) {
            $a  = pr_parsear_cuerpo($sin_unidad, $mysqli);
            $b  = pr_parsear_cuerpo($con_numero, $mysqli);
            $ok_a = ($a !== null && pr_existe_producto($mysqli, $a['codigo']));
            $ok_b = ($b !== null && pr_existe_producto($mysqli, $b['codigo']));
            if ($ok_b && !$ok_a) {
                $t = $con_numero;      // "B11001 1BOLSA" -> B11001 1
            } elseif ($ok_a || !$ok_b) {
                $t = $sin_unidad;      // "B.11001. 2 1Bolsas" -> B.11001. 2
            } else {
                $t = $sin_unidad;
            }
        } else {
            $t = $sin_unidad;
        }
    }

    $codigo = null;
    $cant   = null;

    if (preg_match('/^(.*?)[\s\.,;:\-]*(?:cant(?:idad)?|ctd|uds?|unid(?:ad)?es?|un)\s*\.?\s*[:=]?\s*(\d+)\s*$/iu', $t, $m)) {
        // a) palabra clave de cantidad: cant / cantidad / ctd / uds / un
        $codigo = $m[1];
        $cant   = (int)$m[2];
    } elseif (preg_match('/^(.*?)\s*[x\*\x{00D7}]\s*(\d+)\s*$/iu', $t, $m)) {
        // b) codigo x cantidad
        $codigo = $m[1];
        $cant   = (int)$m[2];
    } elseif (preg_match('/^(.*?)\s*=\s*(\d+)\s*$/u', $t, $m)) {
        // c) codigo = cantidad
        $codigo = $m[1];
        $cant   = (int)$m[2];
    } else {
        // d) primera palabra = codigo, ultima palabra numerica = cantidad
        $toks = preg_split('/[\s\.,]+/u', $t, -1, PREG_SPLIT_NO_EMPTY);
        if (count($toks) >= 2 && preg_match('/^\d+$/', (string)end($toks))) {
            $toks_ori = $toks;
            $cant   = (int)array_pop($toks);
            $codigo = implode(' ', $toks);
            // "6 354" / "6  354": si el codigo propuesto NO existe pero el
            // PRIMER token es numerico y el resto SI es producto, se lee
            // como cantidad PRIMERO ("6 354" -> 354 x 6, no 6 x 354).
            if ($mysqli instanceof mysqli
                && !pr_existe_producto($mysqli, pr_normaliza_codigo($codigo))
                && preg_match('/^\d+$/', (string)$toks_ori[0])) {
                $cod_r = pr_normaliza_codigo(implode(' ', array_slice($toks_ori, 1)));
                if ($cod_r !== '' && pr_existe_producto($mysqli, $cod_r)) {
                    $codigo = $cod_r;
                    $cant   = (int)$toks_ori[0];
                }
            }
        } elseif ($mysqli instanceof mysqli
                  && !pr_existe_producto($mysqli, pr_normaliza_codigo($t))
                  && preg_match('/^(.*?)\s*[\-–—]\s*(\d{1,6})\s*$/u', $t, $m)
                  && pr_existe_producto($mysqli, pr_normaliza_codigo($m[1]))) {
            // e) "ML13-2", "ML16 -2", "ML3387- 2": codigo - cantidad
            $codigo = pr_normaliza_codigo($m[1]);
            $cant   = (int)$m[2];
        } elseif ($mysqli instanceof mysqli
                  && preg_match('/^(\d{1,6})(?:\s+|\s*[\-–—]\s*)(.+)$/u', $t, $m)) {
            // f) "2 ML4967", "2-ML4967": cantidad PRIMERO
            $resto  = pr_normaliza_codigo($m[2]);
            $existe = pr_existe_producto($mysqli, $resto);
            if (!$existe) {
                // el resto puede ser una DESCRIPCION: "2 FILTRO ACEITE COROLLA"
                $existe = !empty(pr_resolver_por_descripcion($mysqli, $resto)['candidatos']);
            }
            if (!$existe) {
                return null;
            }
            $codigo = $resto;
            $cant   = (int)$m[1];
        } else {
            return null; // linea sin cantidad (encabezados, etc.)
        }
    }

    $codigo = pr_normaliza_codigo($codigo);

    if ($codigo === '' || $cant === null || $cant <= 0) {
        return null;
    }

    return array(
        'codigo'   => $codigo,
        'cantidad' => $cant,
        'origen'   => trim($texto),
    );
}

function pr_parsear_linea($texto, $mysqli = null)
{
    $origen = trim((string)$texto);
    if ($origen === '') {
        return null;
    }
    $t = $origen;

    /* 0) Codigo de PRODUCTO REAL seguido de la cantidad, con punto / espacio
          y "=" o "x" opcionales:
          "31523. = 12"  "31523.=12"  "31523. 12"  "354. 6"  "31523. x 12"
          El truco: el token inicial SI existe en tab_productos, luego es el
          CODIGO (no una cantidad). Sin esta regla la 1) abajo leeria
          "31523" como cantidad y dejaria "= 12" como cuerpo -> nula. */
    if ($mysqli instanceof mysqli
        && preg_match('/^([A-Za-z0-9][A-Za-z0-9\.\-_]*)\s*[=x*\x{00D7}]?\s*(\d{1,6})\s*$/u', $t, $m)
        && (int)$m[2] > 0) {
        $cod0 = pr_normaliza_codigo($m[1]);
        if ($cod0 !== '' && pr_existe_producto($mysqli, $cod0)) {
            return array(
                'codigo'   => $cod0,
                'cantidad' => (int)$m[2],
                'origen'   => $origen,
            );
        }
    }

    /* 1) Cantidad PRIMERO con punto / parentesis:
          "2. ML4967"  "2.ML4967"  "2) ML4967"  "2. FILTRO ACEITE COROLLA"      */
    if (preg_match('/^(\d{1,6})\s*[\)\.:]\s*(.+)$/u', $t, $m)) {
        $cuerpo  = trim($m[2]);
        $interno = pr_parsear_cuerpo($cuerpo, $mysqli);
        if ($interno !== null) {
            // el cuerpo ya trae su cantidad: el numero era numeracion de lista
            $interno['origen'] = $origen;
            return $interno;
        }
        $codigo = pr_normaliza_codigo($cuerpo);
        if ($codigo !== '' && (int)$m[1] > 0 && $mysqli instanceof mysqli
            && (pr_existe_producto($mysqli, $codigo)
                || !empty(pr_resolver_por_descripcion($mysqli, $codigo)['candidatos']))) {
            return array(
                'codigo'   => $codigo,
                'cantidad' => (int)$m[1],
                'origen'   => $origen,
            );
        }
        $t = $cuerpo;   // no se pudo: sigue como viñeta normal
    }

    /* 1b) Cantidad PRIMERO separada por guion: "6 - 6PK2250", "4-354".
          Solo se acepta si el TEXTO completo no es ya un codigo (para no
          romper "123456-386") y el resto si lo es (codigo o descripcion).
          Si el resto no es un producto, el "n - " se toma como numeracion
          de lista y se ignora, como hasta ahora. */
    if ($mysqli instanceof mysqli
        && preg_match('/^(\d{1,6})\s*[\-–—]\s*(.+)$/u', $t, $m)
        && !pr_existe_producto($mysqli, pr_normaliza_codigo($t))) {
        $cuerpo = trim($m[2]);
        $codigo = pr_normaliza_codigo($cuerpo);
        if ($codigo !== '' && (int)$m[1] > 0
            && (pr_existe_producto($mysqli, $codigo)
                || !empty(pr_resolver_por_descripcion($mysqli, $codigo)['candidatos']))) {
            return array(
                'codigo'   => $codigo,
                'cantidad' => (int)$m[1],
                'origen'   => $origen,
            );
        }
    }

    /* 1c) Codigo PRIMERO con guion y cantidad detras: "354 - 6", "RC124 - 30".
          Solo se acepta si la parte izquierda SI existe en tab_productos, para
          no interferir con numeracion de lista tipo "12 - FILTRO ..." (ahi la
          izquierda no es producto y la linea sigue al limpiador de numeracion). */
    if ($mysqli instanceof mysqli
        && preg_match('/^(.*?)\s*[\-–—]\s*(\d{1,6})\s*$/u', $t, $m)) {
        $cod_izq = pr_normaliza_codigo($m[1]);
        if ($cod_izq !== '' && pr_existe_producto($mysqli, $cod_izq)) {
            return array(
                'codigo'   => $cod_izq,
                'cantidad' => (int)$m[2],
                'origen'   => $origen,
            );
        }
    }

    // Quita numeracion / viñetas iniciales: "1)", "1.", "1 -", "-", "*", "#"
    // CUIDADO: no debe tocar codigos con guion tipo "15678-21010" (por eso el
    // marcador tiene que ir seguido de espacio/cierre, y los digitos van cortos).
    $t = preg_replace('/^\s*(?:\d{1,4}\s*[\)\.:]\s*|\d{1,4}\s+-\s+|[\-\*#]\s+)/', '', $t);
    $t = trim($t);
    if ($t === '') {
        return null;
    }

    $r = pr_parsear_cuerpo($t, $mysqli);
    if ($r !== null) {
        $r['origen'] = $origen;
        return $r;
    }

    /* La linea entera ES un codigo de producto -> cantidad 1
       (p.ej. "386" o "SET17" sueltos en el listado). */
    if ($mysqli instanceof mysqli) {
        $solo = pr_normaliza_codigo($t);
        if ($solo !== '' && pr_existe_producto($mysqli, $solo)) {
            return array(
                'codigo'   => $solo,
                'cantidad' => 1,
                'origen'   => $origen,
            );
        }
    }
    return null;
}

/* ------------------------------------------------------------------ */
/* 1c) BUSQUEDA POR DESCRIPCION                                        */
/*     "FILTRO ACEITE COROLLA 2" / "2 FILTRO ACEITE COROLLA" -> ML4967 */
/* ------------------------------------------------------------------ */

/**
 * Palabras utiles de un texto para buscar en tab_productos.descripcion.
 * Descarta cantidades, anos y codigos (todo lo que empieza con digito),
 * palabras de menos de 2 letras y repetidas.
 */
function pr_palabras_clave($texto)
{
    $texto  = preg_replace('/\s+/u', ' ', mb_strtoupper(trim((string)$texto), 'UTF-8'));
    $muletillas = array(
        'DE', 'DEL', 'LA', 'EL', 'LOS', 'LAS', 'Y', 'O', 'EN', 'CON', 'PARA',
        'POR', 'UN', 'UNA', 'AL', 'SE', 'SU', 'SUS', 'ES', 'A', 'E',
    );
    $salida = array();
    $vistas = array();
    foreach (explode(' ', (string)$texto) as $p) {
        $p = trim($p, ".,;:()[]{}\"'`\t");
        if ($p === '' || mb_strlen($p, 'UTF-8') < 2) {
            continue;
        }
        if (preg_match('/^\d/', $p)) {        // "2", "1.8", "15678-21010", "2003-2008"
            continue;
        }
        if (in_array($p, $muletillas, true)) {
            continue;
        }
        if (isset($vistas[$p])) {
            continue;
        }
        $vistas[$p] = 1;
        $salida[]   = $p;
    }
    return $salida;
}

/**
 * Busca productos cuya DESCRIPCION contenga las palabras del texto.
 * Empieza exigiendo 4 coincidencias, despues 3 y como minimo 2 (nunca 1,
 * para no adivinar). Devuelve:
 *   candidatos => filas del mejor nivel (ordenadas por activo y ventas)
 *   unico      => codigo a usar solo cuando se puede decidir sin riesgo
 */
function pr_resolver_por_descripcion($mysqli, $texto, $limite = 5)
{
    $res = array('unico' => null, 'candidatos' => array(), 'nivel' => 0);

    if (!($mysqli instanceof mysqli)) {
        return $res;
    }
    $palabras = pr_palabras_clave($texto);
    if (count($palabras) < 2) {
        return $res;
    }

    $expr = '';
    $par  = array();
    foreach ($palabras as $p) {
        $expr .= ($expr === '' ? '' : ' + ') . '(UPPER(descripcion) LIKE ?)';
        $par[] = '%' . $p . '%';
    }

    $sql = 'SELECT * FROM (
                SELECT producto, descripcion, activo, cantidad_venta,
                       (' . $expr . ') AS coincidencias
                FROM tab_productos
             ) x
             WHERE x.coincidencias >= 2
             ORDER BY x.coincidencias DESC,
                      (x.activo = "SI") DESC,
                      x.cantidad_venta DESC,
                      CHAR_LENGTH(x.descripcion) ASC,
                      x.producto ASC
             LIMIT ' . (int)$limite;

    if (!($stmt = $mysqli->prepare($sql))) {
        return $res;
    }
    pr_ejecutar($stmt, str_repeat('s', count($par)), $par);
    $filas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    if (!$filas) {
        return $res;
    }

    // mejor nivel de coincidencias (4 -> 3 -> 2)
    $nivel = (int)$filas[0]['coincidencias'];
    $cand  = array();
    foreach ($filas as $f) {
        if ((int)$f['coincidencias'] !== $nivel) {
            break;
        }
        $cand[] = $f;
    }

    $res['nivel']      = $nivel;
    $res['candidatos'] = $cand;

    if (count($cand) === 1) {
        $res['unico'] = (string)$cand[0]['producto'];
        return $res;
    }

    // Empate en coincidencias: se decide solo si el primero esta activo
    // y el segundo no, o si vende mas que el segundo.
    $a = $cand[0];
    $b = $cand[1];
    $decidido = (strtoupper((string)$a['activo']) === 'SI'
                 && strtoupper((string)$b['activo']) !== 'SI')
             || ((int)$a['cantidad_venta'] > (int)$b['cantidad_venta']);

    if ($decidido) {
        $res['unico'] = (string)$a['producto'];
    }
    return $res;
}

/**
 * Pasa por encima los renglones cuyo "codigo" todavia no existe y los
 * deja como corresponde:
 *   - variante de escritura:  "MF 5870" / "MF.5870" -> MF5870
 *   - descripcion del producto: "FILTRO ACEITE COROLLA" -> ML4967
 */
function pr_resolver_items_descripcion($mysqli, array $items)
{
    foreach ($items as $k => $it) {
        if (pr_existe_producto($mysqli, $it['codigo'])) {
            continue;
        }
        $real = pr_codigo_real($mysqli, $it['codigo']);
        if ($real !== '') {
            $items[$k]['codigo'] = $real;
            continue;
        }
        // La foto/el vendedor confundio letras con numeros
        // ("256538438AB" -> "2S653B438AB"). Solo se corrige si es unico.
        $confundible = pr_codigo_confundible($mysqli, $it['codigo']);
        if ($confundible !== '') {
            $items[$k]['codigo'] = $confundible;
            continue;
        }
        $r = pr_resolver_por_descripcion($mysqli, $it['codigo']);
        if (!empty($r['unico'])) {
            $items[$k]['codigo'] = $r['unico'];
        }
    }
    return $items;
}

/* ------------------------------------------------------------------ */
/* 1b) SUGERENCIAS cuando el codigo no existe                          */
/* ------------------------------------------------------------------ */
/**
 * Cuando un codigo no esta en tab_productos devuelve parecidas para
 * corregir el dedazo (ej: "90368-35029" -> sugiere "90369-35029").
 * Busca por el codigo entero, por sus digitos y por el codigo sin guiones.
 */
function pr_sugerencias_producto($mysqli, $codigo, $limite = 5)
{
    $codigo = trim((string)$codigo);
    if ($codigo === '') {
        return array();
    }

    $candidatos = array($codigo, str_replace(' ', '', $codigo), str_replace('-', '', $codigo));
    if (preg_match_all('/\d{4,}/', $codigo, $m)) {
        foreach ($m[0] as $dig) {
            $candidatos[] = $dig;
        }
    }
    if (strlen($codigo) >= 6) {
        $candidatos[] = substr($codigo, 0, 6);   // "1015678-31010" -> "1015678"
    }

    $salida = array();
    $vistos = array();

    // 1) El vendedor pudo escribir la DESCRIPCION en vez del codigo
    //    ("FILTRO ACEITE COROLLA") -> esos candidatos van primero.
    $desc = pr_resolver_por_descripcion($mysqli, $codigo, $limite);
    foreach ($desc['candidatos'] as $d) {
        $p = (string)$d['producto'];
        if (!isset($vistos[$p])) {
            $vistos[$p] = 1;
            $salida[]   = $d;
        }
    }

    // 1b) Letras confundidas con numeros por la IA / el dedazo
    //     ("256538438AB" -> "2S653B438AB": S leida como 5, B como 8).
    //     Van antes que el LIKE porque el codigo mal leido no coincide con
    //     ningun LIKE parcial.
    foreach (pr_productos_confundibles($mysqli, $codigo, $limite) as $f) {
        $p = (string)$f['producto'];
        if (!isset($vistos[$p])) {
            $vistos[$p] = 1;
            $salida[]   = $f;
        }
    }

    // 2) Dedazo clasico en el codigo
    foreach (array_unique($candidatos) as $cand) {
        $cand = trim($cand);
        if ($cand === '' || strlen($cand) < 3) {
            continue;
        }
        $like = '%' . $cand . '%';
        $sql  = 'SELECT producto, descripcion FROM tab_productos
                  WHERE producto LIKE ? OR cod_producto_1 LIKE ? OR cod_producto_2 LIKE ?
                  ORDER BY (activo = "SI") DESC, producto ASC
                  LIMIT ' . (int)$limite;
        if ($stmt = $mysqli->prepare($sql)) {
            pr_ejecutar($stmt, 'sss', array($like, $like, $like));
            $res = $stmt->get_result();
            while ($r = $res->fetch_assoc()) {
                $p = (string)$r['producto'];
                if (!isset($vistos[$p])) {
                    $vistos[$p] = 1;
                    $salida[]   = $r;
                }
            }
            $stmt->close();
        }
        if (count($salida) >= $limite) {
            break;
        }
    }

    // 3) El lector de foto confunde letras con numeros
    //    ("6691-3C083-AA" leido por "6G91-3C083-AA"): se busca por las
    //    partes del codigo y se ordena por parecido.
    if (count($salida) < $limite && $mysqli instanceof mysqli) {
        $norm = function ($s) {
            return strtoupper(preg_replace('/[^0-9A-Za-z]/', '', (string)$s));
        };
        $mio         = $norm($codigo);
        $por_parecido = array();
        foreach (preg_split('/[^0-9A-Za-z]+/', $codigo, -1, PREG_SPLIT_NO_EMPTY) as $pt) {
            if (strlen($pt) < 5) {
                continue;   // partes cortas traen demasiado ruido
            }
            $like = '%' . $pt . '%';
            $sql  = 'SELECT producto, descripcion FROM tab_productos
                      WHERE producto LIKE ? OR cod_producto_1 LIKE ? OR cod_producto_2 LIKE ?
                      ORDER BY (activo = "SI") DESC, producto ASC
                      LIMIT 30';
            if ($stmt = $mysqli->prepare($sql)) {
                pr_ejecutar($stmt, 'sss', array($like, $like, $like));
                $res = $stmt->get_result();
                while ($r = $res->fetch_assoc()) {
                    $p = (string)$r['producto'];
                    if (isset($vistos[$p])) {
                        continue;
                    }
                    $dist = levenshtein($mio, $norm($p));
                    if ($dist > 3) {
                        continue;   // demasiado lejos
                    }
                    $vistos[$p]        = 1;
                    $por_parecido[$p] = array('fila' => $r, 'dist' => $dist);
                }
                $stmt->close();
            }
        }
        uasort($por_parecido, function ($a, $b) {
            return ($a['dist'] == $b['dist']) ? 0 : (($a['dist'] < $b['dist']) ? -1 : 1);
        });
        foreach ($por_parecido as $p) {
            $salida[] = $p['fila'];
            if (count($salida) >= $limite) {
                break;
            }
        }
    }

    return array_slice($salida, 0, $limite);
}

/* ------------------------------------------------------------------ */
/* CORRECCION DE UN CODIGO POR UNA SUGERENCIA                          */
/* ------------------------------------------------------------------ */

/** Patron regex de un codigo tolerando separadores ("MF.5870" ~ MF5870). */
function pr_patron_codigo($codigo)
{
    $codigo = trim((string)$codigo);
    if ($codigo === '') {
        return '';
    }
    $letras = preg_split('//u', $codigo, -1, PREG_SPLIT_NO_EMPTY);
    if (!is_array($letras) || count($letras) === 0) {
        return '';
    }
    $sep    = '[ \t.,;:\-#*]*';
    $patron = '';
    foreach ($letras as $i => $l) {
        if ($i > 0) {
            $patron .= $sep;
        }
        $patron .= preg_quote($l, '/');
    }
    return $patron;
}

/**
 * Cambia un codigo que NO existe por el sugerido, DENTRO del texto que se esta
 * pegando (el renglon queda corregido y la cantidad se conserva).
 *
 * Tolera: mayusculas/minusculas y puntos, espacios o guiones intercalados
 * ("9594a829" y "MF. 5870" se reemplazan igual). Si no encuentra el codigo
 * devuelve el texto tal cual.
 */
function pr_reemplazar_codigo_en_texto($texto, $de, $por)
{
    $texto = (string)$texto;
    $de    = trim((string)$de);
    $por   = trim((string)$por);
    if ($texto === '' || $de === '' || $por === '' || $de === $por) {
        return $texto;
    }
    $nuevo = str_replace(array('\\', '$'), array('\\\\', '\\$'), $por);

    // La foto/OCR deja el "X" multiplicador PEGADO al codigo ("6203X 10"):
    // ese "X" no debe romper el cierre de la palabra. Ademas el codigo no
    // puede estar pegado a letras/digitos ("16203" no contiene "6203").
    $izq = '(?<![0-9A-Za-z])';
    $der = '(?:(?![0-9A-Za-z])|(?=[Xx\x{00D7}][ \t]*\d))';

    // 1) tal como se escribio (solo cambia que no importan las mayusculas)
    $res = preg_replace('/' . $izq . preg_quote($de, '/') . $der . '/ui', $nuevo, $texto);
    if (is_string($res) && $res !== $texto) {
        return $res;
    }

    // 2) con separadores entre los caracteres: "MF. 5870" ~ MF5870
    $patron = pr_patron_codigo($de);
    if ($patron !== '') {
        $res = preg_replace('/' . $izq . $patron . $der . '/ui', $nuevo, $texto);
        if (is_string($res) && $res !== $texto) {
            return $res;
        }
    }
    return $texto;
}

/* ------------------------------------------------------------------ */
/* DESCARTAR RENGLONES QUE YA NO SE PUEDEN ENCONTRAR                   */
/* ------------------------------------------------------------------ */

/** Cantidad de lineas con contenido de un texto. */
function pr_contar_lineas($texto)
{
    $l = preg_split('/\r\n|\r|\n/', (string)$texto);
    return count(array_filter(array_map('trim', $l), 'strlen'));
}

/**
 * Quita del texto las lineas cuyo codigo NO existe en tab_productos
 * (el usuario ya compro que aca no se va a encontrar).
 * Devuelve el texto sin esas lineas.
 */
function pr_descartar_no_encontrados($texto, $mysqli)
{
    $texto = (string)$texto;
    if ($texto === '' || !($mysqli instanceof mysqli)) {
        return $texto;
    }
    $salida = array();
    foreach (preg_split('/\r\n|\r|\n/', $texto) as $l) {
        $p = (trim($l) === '') ? null : pr_parsear_linea($l, $mysqli);
        if ($p !== null && !pr_existe_producto($mysqli, $p['codigo'])) {
            continue;   // se descarta
        }
        $salida[] = $l;
    }
    return implode("\n", $salida);
}

/**
 * Quita del texto las lineas de UN codigo concreto (el que el usuario decidio
 * descartar). Devuelve el texto sin esas lineas.
 */
function pr_descartar_codigo_del_texto($texto, $codigo, $mysqli = null)
{
    $texto  = (string)$texto;
    $codigo = trim((string)$codigo);
    if ($texto === '' || $codigo === '') {
        return $texto;
    }
    $objetivo = pr_normaliza_codigo($codigo);
    if ($objetivo === '') {
        return $texto;
    }
    $salida = array();
    foreach (preg_split('/\r\n|\r|\n/', $texto) as $l) {
        $p = (trim($l) === '') ? null : pr_parsear_linea($l, $mysqli);
        if ($p !== null && pr_normaliza_codigo($p['codigo']) === $objetivo) {
            continue;   // se descarta
        }
        $salida[] = $l;
    }
    return implode("\n", $salida);
}
/* 2) BUSQUEDA DEL PRODUCTO                                           */
/* ------------------------------------------------------------------ */
function pr_buscar_producto($mysqli, $codigo)
{
    $codigo = trim((string)$codigo);
    if ($codigo === '') {
        return array();
    }

    // Coincidencia exacta: producto / cod_producto_1 / cod_producto_2 / equivalencia
    $sql = 'SELECT * FROM tab_productos
            WHERE producto = ? OR cod_producto_1 = ? OR cod_producto_2 = ?
               OR TRIM(equivalencia) = ?
            ORDER BY (activo = "SI") DESC, id_producto ASC
            LIMIT 1';
    if ($stmt = $mysqli->prepare($sql)) {
        pr_ejecutar($stmt, 'ssss', array($codigo, $codigo, $codigo, $codigo));
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($row) {
            return $row;
        }
    }

    // Respaldo: descripcion / equivalencia (solo si el resultado es unico)
    $like = '%' . $codigo . '%';
    $sql  = 'SELECT * FROM tab_productos
             WHERE descripcion LIKE ? OR equivalencia LIKE ?
             ORDER BY (activo = "SI") DESC, id_producto ASC
             LIMIT 2';
    if ($stmt = $mysqli->prepare($sql)) {
        pr_ejecutar($stmt, 'ss', array($like, $like));
        $res  = $stmt->get_result();
        $filas = array();
        while ($res && ($r = $res->fetch_assoc())) {
            $filas[] = $r;
        }
        $stmt->close();
        if (count($filas) === 1) {
            return $filas[0];
        }
    }

    return array();
}

/* ------------------------------------------------------------------ */
/* 3) LISTA DE PRECIOS SEGUN EL TIPO DE CLIENTE                       */
/* ------------------------------------------------------------------ */
function pr_opciones_precio($tipo_cliente, $vendedor)
{
    $tipo_cliente = strtoupper(trim((string)$tipo_cliente));
    $vendedor     = strtoupper(trim((string)$vendedor));

    if ($tipo_cliente === 'DETAL' && $vendedor !== 'MANUEL FERRAZ') {
        return array(
            'precio_minimo'        => 'Factura Oferta',
            'precio_minimo_optimo' => 'Precio Minimo Optimo',
        );
    }
    if ($tipo_cliente === 'SUPER') {
        return array('precio_super' => 'Precio Super');
    }
    if ($tipo_cliente === 'CHINLLI') {
        return array('precio_chinlli' => 'Precio Chinlli');
    }
    if ($tipo_cliente === 'TECNOBATERIAS') {
        return array('precio_tecnobaterias' => 'Precio Tecnobaterias');
    }
    if ($tipo_cliente === 'DETAL SIN VENDEDOR') {
        return array('detal_sin_vendedor' => 'Detal sin Vendedor');
    }
    if ($tipo_cliente === 'DETAL CON DESCUENTO') {
        return array('detal_con_descuento' => 'Detal con Descuento');
    }
    if ($tipo_cliente === 'DETAL CON DESCUENTO MAXIMO') {
        return array('detal_con_descuento_maximo' => 'Detal con Descuento Maximo');
    }
    if ($tipo_cliente === 'GRAN MAYOR BOLIVARES') {
        return array('mayor_bolivares' => 'Mayor Bolivares');
    }
    if ($tipo_cliente === 'MAYOR' || $vendedor === 'MANUEL FERRAZ') {
        return array(
            'precio_gran_mayor'        => 'Precio Mayor (Ferraz)',
            'precio_gran_mayor_optimo' => 'Mayor Optimo',
        );
    }
    if ($tipo_cliente === 'GRAN MAYOR') {
        return array(
            'precio_gran_mayor_jj'        => 'Precio JJ',
            'precio_gran_mayor_jj_optimo' => 'Precio JJ Optimo',
        );
    }
    if ($tipo_cliente === 'GRAN MAYOR CON DESCUENTO') {
        return array('precio_gran_mayor_con_descuento' => 'Gran Mayor con Descuento');
    }

    return array(
        'precio_final'        => 'Precio Full',
        'precio_final_optimo' => 'Precio Full Optimo',
    );
}

/** Precio unitario. Misma logica que crear_factura_nuevo.php */
function pr_precio($tipo_precio, $p)
{
    switch ($tipo_precio) {
        case 'precio_gran_mayor_jj_optimo':     return $p['precio_gran_mayor_jj_optimo'];
        case 'precio_super':                    return $p['precio_gran_mayor_jj'];
        case 'precio_chinlli':                  return $p['precio_gran_mayor_jj'];
        case 'precio_tecnobaterias':            return $p['precio_gran_mayor_jj'];
        case 'detal_con_descuento_maximo':      return $p['precio_minimo'] * 0.90 * 0.90;
        case 'detal_con_descuento':             return $p['precio_minimo'] * 0.90 * 0.95;
        case 'precio_gran_mayor':               return $p['precio_gran_mayor'];
        case 'precio_gran_mayor_jj':            return $p['precio_gran_mayor_jj'];
        case 'detal_sin_vendedor':              return $p['precio_minimo'] * 0.9;
        case 'mayor_bolivares':                 return $p['precio_gran_mayor_jj'];
        case 'precio_minimo':                   return $p['precio_minimo'];
        case 'precio_minimo_optimo':            return $p['precio_minimo_optimo'];
        case 'precio_final_optimo':             return $p['precio_final_optimo'];
        case 'precio_final':                    return $p['precio_final'];
        case 'precio_gran_mayor_optimo':        return $p['precio_gran_mayor_optimo'];
        case 'precio_distribuidor':             return $p['precio_distribuidor'];
        case 'precio_gran_mayor_con_descuento': return $p['precio_gran_mayor_con_descuento'];
        default:                                return $p['precio_final'];
    }
}

/**
 * Categoriza al cliente para la facturacion rapida: su historial de PAGOS
 * (dias promedio de cobro) junto al VOLUMEN de compras se traduce en una
 * etiqueta de credito y un plazo sugerido (dias de credito a mostrar).
 *
 * Usa los mismos umbrales de la etiqueta "Crédito" de buscar_clientes.php,
 * pero con el puntaje de compras calculado de forma consistente sobre el
 * promedio por factura (alli se mezclaba con los dias de pago), y con un
 * tercer factor de VOLUMEN total comprado: un cliente que compra mucho y
 * paga con plazo (por eso tarda) no puede quedar como "Muy Desfavorable".
 *
 * Devuelve: n_facturas, n_pagadas, dias_prom, prom_compra, volumen,
 *           puntaje, puntaje_pago, puntaje_compras, puntaje_volumen,
 *           categoria, plazo_dias, color.
 */
function pr_categoria_cliente($db, $id_cliente)
{
    $out = array(
        'n_facturas'  => 0, 'n_pagadas' => 0, 'dias_prom'   => 0.0,
        'prom_compra' => 0.0, 'volumen'  => 0.0, 'puntaje'    => 0,
        'puntaje_pago' => 0, 'puntaje_compras' => 0, 'puntaje_volumen' => 0,
        'categoria'   => 'Sin pagos', 'plazo_dias' => 0, 'color' => '#475569',
    );
    $id_cliente = (int)$id_cliente;
    if ($id_cliente <= 0) {
        return $out;
    }
    if (!($stmt = $db->prepare(
        'SELECT COUNT(*) n,
                SUM(CASE WHEN pagada LIKE "SI%" THEN 1 ELSE 0 END) npag,
                AVG(CASE WHEN pagada LIKE "SI%" THEN dias_pago END) dprom,
                AVG(total_desc) prom,
                SUM(total_desc) vol
           FROM tab_facturas
          WHERE id_cliente = ? AND anulado = "no"'))) {
        return $out;
    }
    pr_ejecutar($stmt, 'i', array($id_cliente));
    $f = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$f || (int)$f['n'] === 0) {
        return $out;   // nunca compro: Sin pagos / contado
    }
    $out['n_facturas']   = (int)$f['n'];
    $out['n_pagadas']    = (int)($f['npag'] ?? 0);
    $out['dias_prom']    = (float)($f['dprom'] ?? 0);
    $out['prom_compra']  = (float)($f['prom'] ?? 0);
    $out['volumen']      = (float)($f['vol'] ?? 0);
    if ($out['n_pagadas'] === 0) {
        return $out;   // solo facturas por cobrar: Sin pagos / contado
    }

    /* puntaje de PAGO: dias promedio de cobro */
    $d = $out['dias_prom'];
    if ($d > 60)     { $pp = -200; }
    elseif ($d > 55) { $pp = -100; }
    elseif ($d > 50) { $pp = -50;  }
    elseif ($d > 45) { $pp = 100;  }
    elseif ($d >= 40){ $pp = 200;  }
    else             { $pp = 400;  }   // <40 d (incluye 0 = paga el mismo dia)

    /* puntaje de COMPRAS: promedio por factura */
    $p = $out['prom_compra'];
    if ($p < 50)      { $pc = 50;  }
    elseif ($p < 100) { $pc = 100; }
    elseif ($p < 150) { $pc = 150; }
    elseif ($p < 250) { $pc = 250; }
    elseif ($p < 300) { $pc = 300; }
    elseif ($p < 400) { $pc = 350; }
    else              { $pc = 400; }

    /* puntaje de VOLUMEN: total comprado (facturas no anuladas). Un cliente
       que compra muchisimo merece plazo aunque su cobro sea lento: el pago
       tardio muchas veces es consecuencia del plazo que ya se le dio. */
    $v = $out['volumen'];
    if ($v >= 40000)     { $pv = 400; }
    elseif ($v >= 15000) { $pv = 300; }
    elseif ($v >= 5000)  { $pv = 200; }
    elseif ($v >= 1000)  { $pv = 100; }
    else                 { $pv = 0;   }

    $total          = $pp + $pc + $pv;
    $out['puntaje']         = $total;
    $out['puntaje_pago']    = $pp;
    $out['puntaje_compras'] = $pc;
    $out['puntaje_volumen'] = $pv;
    if ($total >= 600)     {
        $out['categoria'] = 'Excepcional'; $out['plazo_dias'] = 60; $out['color'] = '#14532d';
    } elseif ($total >= 500) {
        $out['categoria'] = 'Bueno';       $out['plazo_dias'] = 30; $out['color'] = '#1d4ed8';
    } elseif ($total >= 400) {
        $out['categoria'] = 'Regular';     $out['plazo_dias'] = 15; $out['color'] = '#a16207';
    } elseif ($total >= 300) {
        $out['categoria'] = 'Aceptable';   $out['plazo_dias'] = 0;  $out['color'] = '#475569';
    } elseif ($total <= 200) {
        $out['categoria'] = 'Muy Desfavorable'; $out['plazo_dias'] = 0; $out['color'] = '#991b1b';
    } else {
        $out['categoria'] = 'Desfavorable'; $out['plazo_dias'] = 0; $out['color'] = '#991b1b';
    }
    return $out;
}

/* ------------------------------------------------------------------ */
/* 4) TRANSFERENCIA ALMACEN -> OFICINA                                */
/* ------------------------------------------------------------------ */
/**
 * Calcula cuantos BULTOS hay que pasar de cantidad_existencia_almacen a
 * cantidad_existencia para que la factura nunca deje existencia negativa.
 *
 *   faltante   = cantidad - existencia_oficina
 *   bultos     = ceil(faltante / cantidad_bulto)
 *   transferir = bultos * cantidad_bulto   (limitado a lo que hay en almacen)
 */
function pr_calcular_stock($p, $cantidad, $tipo_bulto_preferido = 0)
{
    $oficina = (int)$p['cantidad_existencia'];
    $almacen = (int)$p['cantidad_existencia_almacen'];

    // Resolver tamaños de bulto disponibles (con fallback)
    $b1 = (int)($p['cantidad_bulto'] ?? 0) > 0 ? (int)$p['cantidad_bulto'] : (int)($p['unidades_bulto'] ?? 0);
    $b2 = (int)($p['cantidad_bulto_tipo_1'] ?? 0) > 0 ? (int)$p['cantidad_bulto_tipo_1'] : (int)($p['unidades_bulto_tipo_1'] ?? 0);
    $b3 = (int)($p['cantidad_bulto_tipo_2'] ?? 0) > 0 ? (int)$p['cantidad_bulto_tipo_2'] : (int)($p['unidades_bulto_tipo_2'] ?? 0);
    $mapa_bultos = array(1 => $b1, 2 => $b2, 3 => $b3);

    // Elegir tipo de bulto
    if ($tipo_bulto_preferido > 0 && isset($mapa_bultos[$tipo_bulto_preferido]) && $mapa_bultos[$tipo_bulto_preferido] > 0) {
        $bulto = $mapa_bultos[$tipo_bulto_preferido];
    } else {
        // Elegir el primer tipo disponible
        $bulto = 1;
        foreach ($mapa_bultos as $b) {
            if ($b > 0) { $bulto = $b; break; }
        }
    }
    if ($bulto <= 0) {
        $bulto = 1;
    }

    $faltante   = (int)$cantidad - $oficina;
    $transferir = 0;
    $bultos     = 0;

    if ($faltante > 0) {
        $bultos     = (int)ceil($faltante / $bulto);
        $transferir = $bultos * $bulto;
        if ($transferir > $almacen) {
            $transferir = $almacen;
            $bultos     = (int)ceil($transferir / $bulto);
        }
    }

    $disponible = $oficina + $transferir;

    return array(
        'oficina'       => $oficina,
        'almacen'       => $almacen,
        'bulto'         => $bulto,
        'b1'            => $b1,
        'b2'            => $b2,
        'b3'            => $b3,
        'faltante'      => max(0, $faltante),
        'bultos'        => $bultos,
        'transferir'    => $transferir,
        'disponible'    => $disponible,
        'alcanza'       => ($disponible >= (int)$cantidad),
        'sin_mercancia' => ($almacen <= 0 && $faltante > 0),
    );
}

/**
 * Reparte una cantidad pedida entre lo que se factura HOY y el BACK ORDER.
 *
 *   ahora     = lo que alcanza con oficina + transferencia de almacen
 *   backorder = lo que falta y esta en transito (tab_productos.cantidad_fabricando)
 *
 * $st['alcanza'] pasa a ser true si TODO se puede cubrir (hoy o en transito);
 * si falta y no hay cantidad_fabricando suficiente, la linea se bloquea.
 */
function pr_calcular_reparto($p, $cantidad)
{
    $st = pr_calcular_stock($p, $cantidad);

    $fabricando = max(0, (int)($p['cantidad_fabricando'] ?? 0));
    $cant       = max(0, (int)$cantidad);
    $ahora      = min($cant, (int)$st['disponible']);
    $falta      = $cant - $ahora;

    $puede_back = ($falta > 0) && ($fabricando >= $falta);

    $st['ahora']           = $ahora;
    $st['backorder']       = $falta;
    $st['fabricando']      = $fabricando;
    $st['puede_backorder'] = $puede_back;
    $st['alcanza']         = ($falta === 0) || $puede_back;

    return $st;
}

/* ------------------------------------------------------------------ */
/* 5) TRANSFERENCIAS PENDIENTES (lo que hay que aprobar)               */
/* ------------------------------------------------------------------ */
/**
 * Devuelve el listado de productos que exigirian una transferencia
 * almacen -> oficina (en bultos completos) para poder facturar.
 * Se usa para:
 *   - notificar y pedir APROBACION antes de guardar
 *   - mostrar el detalle en la pantalla de revision
 */
function pr_transferencias_pendientes($db, array $renglones)
{
    $lista = array();

    foreach ($renglones as $i => $r) {
        if (!isset($r['incluir']) || !$r['incluir']) {
            continue;
        }
        $id_producto = (int)$r['id_producto'];
        // Si la linea se parte, la transferencia se calcula SOLO sobre lo que
        // se factura ahora (el back order no mueve mercancia aun).
        $cantidad = isset($r['cantidad_ahora']) ? (int)$r['cantidad_ahora'] : (int)$r['cantidad'];
        if ($id_producto <= 0 || $cantidad <= 0) {
            continue;
        }

        if ($stmt = $db->prepare('SELECT * FROM tab_productos WHERE id_producto = ?')) {
            pr_ejecutar($stmt, 'i', array($id_producto));
            $p = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        } else {
            continue;
        }
        if (!$p) {
            continue;
        }

        $st = pr_calcular_stock($p, $cantidad);
        if ($st['transferir'] <= 0) {
            continue;
        }

        $b1 = (int)($p['cantidad_bulto'] ?? 0) > 0 ? (int)$p['cantidad_bulto'] : (int)($p['unidades_bulto'] ?? 0);
        $b2 = (int)($p['cantidad_bulto_tipo_1'] ?? 0) > 0 ? (int)$p['cantidad_bulto_tipo_1'] : (int)($p['unidades_bulto_tipo_1'] ?? 0);
        $b3 = (int)($p['cantidad_bulto_tipo_2'] ?? 0) > 0 ? (int)$p['cantidad_bulto_tipo_2'] : (int)($p['unidades_bulto_tipo_2'] ?? 0);
        $num_tipos = ($b1 > 0 ? 1 : 0) + ($b2 > 0 ? 1 : 0) + ($b3 > 0 ? 1 : 0);

        $lista[] = array(
            'id_producto' => $id_producto,
            'producto'    => (string)$p['producto'],
            'descripcion' => (string)mb_substr((string)$p['tipo'], 0, 60, 'UTF-8'),
            'cantidad'    => $cantidad,
            'oficina'     => $st['oficina'],
            'almacen'     => $st['almacen'],
            'bulto'       => $st['bulto'],
            'b1'          => $b1,
            'b2'          => $b2,
            'b3'          => $b3,
            'num_tipos'   => $num_tipos,
            'bultos'      => $st['bultos'],
            'transferir'  => $st['transferir'],
        );
    }

    return $lista;
}

/** Texto html del listado de transferencias (para la notificacion). */
function pr_html_transferencias(array $pendientes)
{
    if (count($pendientes) === 0) {
        return '';
    }
    $h = '<table class="pr-tabla" style="margin-top:6px;">'
       . '<thead><tr><th>#</th><th>Código</th><th>Descripción</th>'
       . '<th style="text-align:right">Oficina</th><th style="text-align:right">Almacén</th>'
       . '<th style="text-align:right">Bulto</th><th style="text-align:right">Tipo</th>'
       . '<th style="text-align:right">Bultos a transferir</th>'
       . '<th style="text-align:right">Unidades</th></tr></thead><tbody>';
    $tb = 0;
    $tu = 0;
    foreach ($pendientes as $i => $t) {
        $tb += (int)$t['bultos'];
        $tu += (int)$t['transferir'];
        $h .= '<tr><td>' . ($i + 1) . '</td>'
            . '<td><b>' . htmlspecialchars($t['producto']) . '</b></td>'
            . '<td style="font-size:11px;">' . htmlspecialchars($t['descripcion']) . '</td>'
            . '<td style="text-align:right">' . number_format($t['oficina'], 0) . '</td>'
            . '<td style="text-align:right">' . number_format($t['almacen'], 0) . '</td>'
            . '<td style="text-align:right">' . number_format($t['bulto'], 0) . '</td>'
            . '<td style="text-align:right;">';
        if (($t['num_tipos'] ?? 1) > 1) {
            $h .= '<select name="tipo_bulto_bo[' . (int)$t['id_producto'] . ']" '
                . 'class="form-select form-select-sm" style="width:auto; display:inline-block; font-size:11px;" '
                . 'onchange="recalcularTransferencia(this)">'
                . (($t['b1'] > 0) ? '<option value="1"' . ($t['bulto'] == $t['b1'] ? ' selected' : '') . '>T1 (' . $t['b1'] . ')</option>' : '')
                . (($t['b2'] > 0) ? '<option value="2"' . ($t['bulto'] == $t['b2'] ? ' selected' : '') . '>T2 (' . $t['b2'] . ')</option>' : '')
                . (($t['b3'] > 0) ? '<option value="3"' . ($t['bulto'] == $t['b3'] ? ' selected' : '') . '>T3 (' . $t['b3'] . ')</option>' : '')
                . '</select>';
        } else {
            $h .= '<span style="font-size:11px;">Único</span>';
        }
        $h .= '</td>'
            . '<td style="text-align:right"><b>' . number_format($t['bultos'], 0) . '</b></td>'
            . '<td style="text-align:right"><b>' . number_format($t['transferir'], 0) . '</b></td></tr>';
    }
    $h .= '</tbody><tfoot><tr><td colspan="7" style="text-align:right">TOTAL</td>'
        . '<td style="text-align:right"><b>' . number_format($tb, 0) . '</b></td>'
        . '<td style="text-align:right"><b>' . number_format($tu, 0) . '</b></td></tr></tfoot></table>';
    return $h;
}

/** Plano simple de las transferencias (para mensajes de error / correo). */
function pr_texto_transferencias(array $pendientes)
{
    $lineas = array();
    foreach ($pendientes as $t) {
        $lineas[] = $t['producto'] . ' -> ' . $t['bultos'] . ' bulto(s) de '
                  . $t['bulto'] . ' = ' . $t['transferir'] . ' und.';
    }
    return implode("\n", $lineas);
}

/** Huella de la lista de transferencias (para no perder la aprobacion si el
 *  listado no cambio al volver desde un error). */
function pr_hash_aprobacion(array $pendientes)
{
    return md5(json_encode($pendientes));
}

/**
 * Devuelve al alta del pedido conservando el listado y mostrando el motivo
 * del fallo. Se usa en vez de una pagina de error para no perder el texto
 * que el usuario cargo.
 */
function pr_volver_con_error($mensaje)
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['pedido_rapido_error']   = (string)$mensaje;
    $_SESSION['pedido_rapido_post']    = $_POST;
    if (isset($_POST['aprob_transfer']) && $_POST['aprob_transfer'] === 'SI') {
        $_SESSION['pedido_rapido_aprob'] = 'SI';
    } else {
        unset($_SESSION['pedido_rapido_aprob']);
    }
    header('Location: pedido_factura_rapido.php');
    exit();
}

/**
 * Arma la URL de buscar_facturas_pendientes.php (donde se imprimen las
 * facturas del cliente) a partir de los datos de tab_clientes. Se usa
 * despues de guardar: facturar y luego ir directo a imprimir.
 */
function pr_url_buscar_facturas(array $cliente)
{
    $nombre = trim((string)($cliente['nombres'] ?? '') . ' ' . (string)($cliente['apellidos'] ?? ''));
    if ($nombre === '') {
        $nombre = trim((string)($cliente['nombres'] ?? ''));
    }
    $vendedor = (string)($cliente['vendedor'] ?? '');

    $qs = http_build_query(array(
        'id_cliente'  => (int)($cliente['id_cliente'] ?? 0),
        'nombres'     => $nombre,
        'cedula'      => (string)($cliente['cedula'] ?? ''),
        'zona'        => (string)($cliente['zona'] ?? ''),
        'direccion'   => (string)($cliente['direccion'] ?? ''),
        'telefono'    => (string)($cliente['telefono'] ?? ''),
        'celular'     => (string)($cliente['celular'] ?? ''),
        'id_vendedor' => (string)($cliente['id_vendedor'] ?? ''),
        'vendedor'    => $vendedor,
        'nombre'      => $vendedor,
        'tipo'        => (string)($cliente['tipo'] ?? ''),
    ), '', '&');

    return 'buscar_facturas_pendientes.php?' . $qs;
}

/* ------------------------------------------------------------------ */
/* 6) GUARDADO DE LA FACTURA (local o remoto)                         */
/* ------------------------------------------------------------------ */
/**
 * Ejecuta TODO el proceso sobre la base indicada:
 *   a) transfiere almacen -> oficina en bultos completos
 *   b) descuenta la existencia de oficina
 *   c) inserta tab_facturas + tab_facturas_reng + tab_facturas_monedas
 *   d) avanza tab_correlativos
 *
 * @return array ['ok'=>bool,'error'=>'','nro'=>int,'id'=>int,'transferencias'=>array]
 */
function pr_guardar_factura($db, $datos, $es_local = true)
{
    $cliente    = $datos['cliente'];
    $renglones  = $datos['renglones'];
    $descuento  = (float)$datos['descuento'];
    $porcentaje = (float)$datos['porcentaje'];

    $out = array('ok' => false, 'error' => '', 'nro' => 0, 'id' => 0,
                 'id_backorder' => 0, 'id_backorder_reemplazo' => 0,
                 'transferencias' => array(), 'transferencias_pendientes' => array());

    if (!is_array($cliente) || empty($cliente['id_cliente'])) {
        $out['error'] = 'Debe elegir el cliente.';
        return $out;
    }
    if (!is_array($renglones) || count($renglones) === 0) {
        $out['error'] = 'El pedido no tiene renglones.';
        return $out;
    }

    // El back order vive en tablas propias: se aseguran de existir antes.
    if (!empty($datos['backorder']) || !empty($datos['backorder_convertir'])) {
        pr_crear_tablas_backorder($db);
    }

    $db->begin_transaction();

    try {
        /* --- 0. COMPROMISO DE STOCK: libera ANTES de leer ---------------
           Lo que este back order tenia comprometido (lo que se esta
           facturando ahora: backorder_convertir, o el que se va a
           reemplazar) se devuelve primero al inventario, para que la
           factura use esas mismas piezas de oficina y para que los UPDATE
           absolutos de tab_productos (paso 10) se calculen sobre el stock
           ya liberado.  La reserva del back order NUEVO se aplica despues
           del paso 10 (esos absolutos pisarian un descuento anterior). */
        if (!empty($datos['backorder_convertir'])) {
            pr_liberar_reservas_backorder($db, (int)$datos['backorder_convertir']);
        }
        if (!empty($datos['backorder']) && !empty($datos['backorder_reemplazar'])) {
            pr_liberar_reservas_backorder($db, (int)$datos['backorder_reemplazar']);
        }

        /* --- 1. Recarga los productos con bloqueo de fila --- */
        $productos = array();
        $total     = 0.0;

        foreach ($renglones as $i => $r) {
            $id_producto = (int)$r['id_producto'];
            $cantidad    = (int)$r['cantidad'];
            $precio      = (float)$r['precio'];

            if ($id_producto <= 0 || $cantidad <= 0 || $precio < 0) {
                throw new Exception('Renglon ' . ($i + 1) . ': codigo o cantidad invalidos.');
            }

            if ($stmt = $db->prepare('SELECT * FROM tab_productos WHERE id_producto = ? FOR UPDATE')) {
                pr_ejecutar($stmt, 'i', array($id_producto));
                $p = $stmt->get_result()->fetch_assoc();
                $stmt->close();
            } else {
                throw new Exception('No se pudo leer el producto: ' . $db->error);
            }

            if (!$p) {
                /* Replicacion remota: el producto puede no existir ahi (bases
                   desfasadas). No se aborta; se replican los renglones tal cual. */
                if ($es_local) {
                    throw new Exception('El producto ' . (string)$r['codigo'] . ' ya no existe.');
                }
                $p = array('producto' => (string)$r['codigo'], 'tipo' => '',
                           'cantidad_oficina' => 0, 'cantidad_almacen' => 0);
            }

            $st = pr_calcular_stock($p, $cantidad);
            /* El stock de la REMOTA no es la verdad (puede estar en 0 o
               desactualizado): solo la LOCAL valida disponibilidad. */
            if (!$st['alcanza'] && $es_local) {
                throw new Exception(
                    $p['producto'] . ': no alcanza la mercancia. Oficina ' . $st['oficina'] .
                    ' + Almacen ' . $st['almacen'] . ' y se necesitan ' . $cantidad . '.'
                );
            }

            $p['_stock']    = $st;
            $p['_cantidad'] = $cantidad;
            $p['_precio']   = $precio;
            $productos[$i]  = $p;

            $total += $cantidad * $precio;
        }

        $total_desc = $total - $total * $descuento / 100;

        /* --- 1b. APROBACION de la transferencia almacen -> oficina --- */
        $pendientes = array();
        foreach ($productos as $p) {
            if ((int)$p['_stock']['transferir'] > 0) {
                $pendientes[] = array(
                    'producto'    => (string)$p['producto'],
                    'descripcion' => (string)mb_substr((string)$p['tipo'], 0, 60, 'UTF-8'),
                    'bulto'       => (int)$p['_stock']['bulto'],
                    'bultos'      => (int)$p['_stock']['bultos'],
                    'transferir'  => (int)$p['_stock']['transferir'],
                );
            }
        }
        if (count($pendientes) > 0 && empty($datos['transferencia_aprobada']) && $es_local) {
            throw new Exception(
                "TRANSFERENCIA SIN APROBAR\n"
                . "Se deben transferir del almacen a la oficina:\n"
                . pr_texto_transferencias($pendientes)
            );
        }
        $out['transferencias_pendientes'] = $pendientes;

        // La fecha/hora se congelan una sola vez (en pedido_factura_rapido_guardar.php)
        // para que la INSERT local y la remota usen EXACTAMENTE el mismo valor.
        // Antes cada llamada a pr_guardar_factura() calculaba date() por su cuenta
        // y la remota quedaba con hora_reg distinto.
        $fecha   = (string)($datos['fecha_reg'] ?? date('Y-m-d'));
        $hora    = (string)($datos['hora_reg'] ?? date('H:i:s'));
        $id_user = (int)($_SESSION['id_usuario'] ?? 0);

        /* Los UPDATE sobre tab_productos se dejan para el final: esa tabla es
           MyISAM y no participa de la transaccion, asi que se aplican recien
           cuando todo lo demas (InnoDB) ya quedo escrito. */
        $post_updates = array();

        /* --- 2. Transferencia almacen -> oficina --- */
        foreach ($productos as $p) {
            $tr = (int)$p['_stock']['transferir'];
            if ($tr <= 0) {
                continue;
            }
            $id_producto   = (int)$p['id_producto'];
            $nueva_oficina = (int)$p['_stock']['oficina'] + $tr;
            $nuevo_almacen = (int)$p['_stock']['almacen'] - $tr;

            $post_updates[] = array(
                'id_producto' => $id_producto,
                'oficina'     => $nueva_oficina,
                'almacen'     => $nuevo_almacen,
                'entrada'     => $tr,   // se suma en cantidad_entrada_oficina
                'venta'       => 0,     // se suma en cantidad_venta
                'producto'    => (string)$p['producto'],
            );

            $id_prov      = '1';
            $producto_ins = mb_substr((string)$p['producto'], 0, 145, 'UTF-8');
            $desc_ins     = mb_substr((string)$p['descripcion'], 0, 145, 'UTF-8');
            $tipo_ins     = mb_substr((string)$p['tipo'], 0, 45, 'UTF-8');
            $retirado     = 'NO';

            if (!($stmt = $db->prepare(
                'INSERT INTO tab_registros_salida_almacen
                    (id_proveedor, producto, descripcion, tipo, fecha, cantidad, retirado)
                 VALUES (?,?,?,?,?,?,?)'
            ))) {
                throw new Exception('Error al registrar salida: ' . $db->error);
            }
            pr_ejecutar($stmt, 'sssssis', array($id_prov, $producto_ins, $desc_ins, $tipo_ins, $fecha, $tr, $retirado));
            if ($stmt->errno) {
                $stmt->close();
                throw new Exception('No se registro la salida de almacen de ' . $p['producto'] . '.');
            }
            $stmt->close();

            /* Lo deja visible en la pantalla de PEDIDO DE ALMACEN
               (pedido_almacen.php) para que logistica lo apruebe/remita. */
            $id_prod_s = (string)$id_producto;
            $ya        = false;
            if ($stmt = $db->prepare(
                'SELECT id_registro FROM tab_pedido_almacen
                  WHERE id_producto = ? AND cantidad = ? AND retirado = "NO" AND fecha = ?
                  LIMIT 1'
            )) {
                pr_ejecutar($stmt, 'sis', array($id_prod_s, $tr, $fecha));
                $ya = (bool)$stmt->get_result()->fetch_assoc();
                $stmt->close();
            }
            if (!$ya) {
                if (!($stmt = $db->prepare(
                    'INSERT INTO tab_pedido_almacen
                        (producto, tipo, fecha, cantidad, retirado, cantidad_bulto, id_producto)
                     VALUES (?,?,?,?,?,?,?)'
                ))) {
                    throw new Exception('Error al registrar el pedido al almacen: ' . $db->error);
                }
                pr_ejecutar($stmt, 'sssisds',
                    array($producto_ins, $tipo_ins, $fecha, $tr, 'NO',
                          (float)$p['_stock']['bulto'], $id_prod_s));
                if ($stmt->errno) {
                    $stmt->close();
                    throw new Exception('No se registro el pedido al almacen de ' . $p['producto'] . '.');
                }
                $stmt->close();
            }

            $out['transferencias'][] = array(
                'producto' => $p['producto'],
                'bultos'   => (int)$p['_stock']['bultos'],
                'bulto'    => (int)$p['_stock']['bulto'],
                'cantidad' => $tr,
            );
        }

        /* --- 3. Descuento de la existencia de oficina (lo que se factura) ---
           Se acumula en $post_updates: tab_productos es MyISAM (fuera de la
           transaccion) y sus UPDATE se aplican recien al final. */
        foreach ($productos as $p) {
            $id_producto = (int)$p['id_producto'];
            $cant        = (int)$p['_cantidad'];
            $encontrado  = false;
            foreach ($post_updates as $k => $u) {
                if ((int)$u['id_producto'] === $id_producto) {
                    $post_updates[$k]['oficina'] -= $cant;
                    $post_updates[$k]['venta']   += $cant;
                    $encontrado = true;
                    break;
                }
            }
            if (!$encontrado) {
                $post_updates[] = array(
                    'id_producto' => $id_producto,
                    'oficina'     => (int)$p['_stock']['oficina'] - $cant,
                    'almacen'     => (int)$p['_stock']['almacen'],
                    'entrada'     => 0,
                    'venta'       => $cant,
                    'producto'    => (string)$p['producto'],
                );
            }
        }

        /* --- 4. Correlativo ---
           En la REMOTA no se genera un numero nuevo: se usa EL MISMO id/nro
           que quedo en la base local (datos['forzar_nro'], datos['forzar_id'])
           para que ambas bases queden identicas. */
        $forzar_nro = (int)($datos['forzar_nro'] ?? 0);
        $forzar_id  = (int)($datos['forzar_id']  ?? 0);
        if (!$es_local && $forzar_nro > 0) {
            $nro_nuevo = $forzar_nro;
        } else {
            $nro = 0;
            if ($stmt = $db->prepare('SELECT nro_factura FROM tab_correlativos LIMIT 1 FOR UPDATE')) {
                $stmt->execute();
                $row = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                if ($row) {
                    $nro = (int)$row['nro_factura'];
                }
            }
            $nro_nuevo = $nro + 1;
        }

        /* --- 5. Cabecera tab_facturas --- */
        $c            = $cliente;
        $id_cliente   = (int)$c['id_cliente'];
        $nombres      = (string)($c['nombres'] ?? '');
        $apellidos    = (string)($c['apellidos'] ?? '');
        $cedula       = (string)($c['cedula'] ?? '');
        $direccion    = (string)($c['direccion'] ?? '');
        $telefono     = (string)($c['telefono'] ?? '');
        $celular      = (string)($c['celular'] ?? '');
        $zona         = (string)($c['zona'] ?? '');
        $vendedor     = (string)($c['vendedor'] ?? '');
        $id_vendedor  = (string)($c['id_vendedor'] ?? '');
        $tipo_cliente = (string)($c['tipo'] ?? '');

        $comision = 0.0;
        if ($id_vendedor === 'OFICINA' || $vendedor === 'MANUEL FERRAZ') {
            $comision = 0;
        } elseif ($tipo_cliente === 'GRAN MAYOR CON DESCUENTO') {
            $comision = $total_desc * 0.05;
        } else {
            $comision = $total_desc * 0.10;
        }

        $tipo_precio  = substr((string)$datos['tipo_precio'], 0, 15);
        $divisa       = 'DOLAR';
        $dolaroficial = (float)($_SESSION['dolar_oficial'] ?? 0);
        $dias_credito = 0;
        $id_user_i    = (int)$id_user;
        $id_vend_i    = (int)$id_vendedor;      // tab_facturas.id_vendedor es INT
        $id_vend_s    = substr($id_vendedor, 0, 10); // tab_facturas_reng.id_vendedor es VARCHAR
        $pagada = 'NO'; $comision_pagada = 'NO'; $entregada = 'NO';
        $descuento_pago = 'SI'; $reportado = 'NO'; $cobrado = 'NO'; $facturado = 'NO';
        $abono = 0.0; $anulado = 'no';

        /* En remota se inserta tambien el id_factura (el mismo de local).
           En local se omite y lo genera el AUTO_INCREMENT. */
$cols_ins = '(nro_factura, fecha_reg, hora_reg, id_cliente, nombres, apellidos,'
                  . ' cedula, rif, direccion, telefono, celular,'
                  . ' total, descuento, total_desc, id_user, id_vendedor, tipo_precio, dias_credito,'
                  . ' pagada, comision_pagada, vendedor, nombre, comision, entregada, zona,'
                  . ' descuento_pago, reportado, cobrado, facturado, porcentaje, divisa,'
                  . ' dolaroficial, abono_factura, cedula_vendedor, celular_vendedor, anulado)';
        
        // CORRECCIÓN: Se agregan las comas separadoras entre los signos ?
        $marks    = implode(',', array_fill(0, 36, '?'));
        
        $tipos    = 'i' . 'ss' . 'i' . str_repeat('s', 7) . str_repeat('d', 3)
                  . 'ii' . 's' . 'i' . str_repeat('s', 4) . 'd' . str_repeat('s', 6)
                  . 'd' . 's' . 'dd' . str_repeat('s', 3);
        $params = array(
            $nro_nuevo, $fecha, $hora, $id_cliente, $nombres, $apellidos,
            $cedula, $cedula, $direccion, $telefono, $celular,
            $total, $descuento, $total_desc, $id_user_i, $id_vend_i, $tipo_precio, $dias_credito,
            $pagada, $comision_pagada, $vendedor, $vendedor, $comision, $entregada, $zona,
            $descuento_pago, $reportado, $cobrado, $facturado, $porcentaje, $divisa,
            $dolaroficial, $abono, $cedula, $celular, $anulado
        );

        if (!$es_local && $forzar_id > 0) {
            $cols_ins = '(id_factura, ' . substr($cols_ins, 1);
            $marks    = implode(',', array_fill(0, 37, '?')); // id_factura + 36 campos con comas
            $tipos    = 'i' . $tipos;
            array_unshift($params, $forzar_id);
        }
        $sql = 'INSERT INTO tab_facturas ' . $cols_ins . ' VALUES (' . $marks . ')';
        if (!($stmt = $db->prepare($sql))) {
            throw new Exception('No se pudo preparar la factura: ' . $db->error);
        }
        pr_ejecutar($stmt, $tipos, $params);
        if ($stmt->errno) {
            $err = $stmt->error;
            $stmt->close();
            throw new Exception('No se guardo la cabecera de la factura: ' . $err);
        }
        $id_factura = ($forzar_id > 0 && !$es_local) ? $forzar_id : (int)$db->insert_id;
        $stmt->close();

        /* --- 6. Avanza el correlativo ---
               LOCAL: avanza su propio correlativo.
               REMOTA (replicacion con forzar_nro): tambien se pone al valor
               forzado, para que ambas bases queden identicas; sin esto la
               remota se queda atras en cada factura replicada. GREATEST evita
               retroceder si se reejecuta con un numero viejo. */
        if ($es_local) {
            if ($stmt = $db->prepare('UPDATE tab_correlativos SET nro_factura = ?')) {
                pr_ejecutar($stmt, 'i', array($nro_nuevo));
                $stmt->close();
            }
        } else if ($forzar_nro > 0) {
            if ($stmt = $db->prepare('UPDATE tab_correlativos SET nro_factura = GREATEST(nro_factura, ?)')) {
                pr_ejecutar($stmt, 'i', array($forzar_nro));
                $stmt->close();
            }
        }

        /* --- 7. Renglones --- */
        $nro_reglon = 0;
        $sql_reng = 'INSERT INTO tab_facturas_reng
                      (id_factura, nro_reglon, id_producto, producto, cantidad, precio_unitario,
                       precio_total, descuento, precio_unitario_desc, precio_costo,
                       volumen, volumen_total, peso, peso_total,
                       fecha_reg, id_cliente, tipo, margen, utilidad,
                       margen_distribuidor, utilidad_distribuidor, id_vendedor,
                       cantidad_pendiente, cantidad_despachada, porcentaje, ubicacion)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
        // 1-16 id_factura,nro_reglon,id_producto,producto,cantidad,precio_unitario,
        //      precio_total,descuento,precio_unitario_desc,precio_costo,volumen,
        //      volumen_total,peso,peso_total,fecha_reg,id_cliente
        // 17-26 tipo,margen,utilidad,margen_distribuidor,utilidad_distribuidor,
        //      id_vendedor,cantidad_pendiente,cantidad_despachada,porcentaje,ubicacion
        $tipos_reng = 'iiisi' . str_repeat('d', 9) . 'si'   // 1-16
                    . 's' . str_repeat('d', 4) . 's'
                    . 'ii' . 'd' . 's';                     // 17-26

        foreach ($productos as $p) {
            $nro_reglon++;
            $id_producto   = (int)$p['id_producto'];
            $producto      = mb_substr((string)$p['producto'], 0, 145, 'UTF-8');
            $cantidad      = (int)$p['_cantidad'];
            $precio_u      = (float)$p['_precio'];
            $precio_total  = $cantidad * $precio_u;
            $precio_u_desc = $precio_u - $precio_u * $descuento / 100;
            $precio_costo  = (float)$p['precio_cif'];
            $margen        = (float)$p['margen_minimo'];
            $margen_dist   = (float)$p['margen_distribuidor_minimo'];
            $utilidad      = ($margen > 0) ? ((($precio_costo / $margen) - $precio_costo) * $cantidad) : 0.0;
            $costo_dist    = ($margen_dist > 0) ? ($precio_costo / $margen_dist) : 0.0;
            $utilidad_dist = ($margen_dist > 0)
                ? (($costo_dist / $margen_dist) - $costo_dist) * $cantidad : 0.0;
            $volumen       = (float)$p['volumen'];
            $peso          = (float)$p['peso'];
            $volumen_total = $volumen * $cantidad;
            $peso_total    = $peso * $cantidad;
            $tipo_prod     = (string)$p['tipo'];
            $ubicacion     = mb_substr((string)($p['ubicacion'] ?? ''), 0, 45, 'UTF-8');
            $c_pendiente   = 0;
            $c_despachada  = 0;

            if (!($stmt = $db->prepare($sql_reng))) {
                throw new Exception('No se pudo preparar el renglon: ' . $db->error);
            }
            $params = array(
                $id_factura, $nro_reglon, $id_producto, $producto, $cantidad, $precio_u,
                $precio_total, $descuento, $precio_u_desc, $precio_costo,
                $volumen, $volumen_total, $peso, $peso_total,
                $fecha, $id_cliente, $tipo_prod, $margen, $utilidad,
                $margen_dist, $utilidad_dist, $id_vend_s,
                $c_pendiente, $c_despachada, $porcentaje, $ubicacion
            );
            pr_ejecutar($stmt, $tipos_reng, $params);
            if ($stmt->errno) {
                $err = $stmt->error;
                $stmt->close();
                throw new Exception('No se guardo el renglon de ' . $producto . ': ' . $err);
            }
            $stmt->close();
        }

        /* --- 8. Factura en las demas monedas --- */
        if ($res = $db->query('SELECT moneda, valor_cambio FROM tab_monedas ORDER BY id_moneda')) {
            while ($m = $res->fetch_assoc()) {
                $moneda = (string)$m['moneda'];
                $valor  = (float)$m['valor_cambio'];
                if ($s2 = $db->prepare('INSERT INTO tab_facturas_monedas (id_factura, moneda, valor_cambio) VALUES (?,?,?)')) {
                    pr_ejecutar($s2, 'isd', array($id_factura, $moneda, $valor));
                    $s2->close();
                }
            }
        }

        /* --- 9. Marca movimiento del cliente / usuario --- */
        if ($stmt = $db->prepare("UPDATE tab_clientes SET movimiento = 'si', visitado = 'SI' WHERE id_cliente = ?")) {
            pr_ejecutar($stmt, 'i', array($id_cliente));
            $stmt->close();
        }
        if ($id_user > 0 && ($stmt = $db->prepare("UPDATE tab_usuarios SET movimiento = 'si' WHERE id_usuario = ?"))) {
            pr_ejecutar($stmt, 'i', array($id_user));
            $stmt->close();
        }

        /* --- 9b. BACK ORDER: guarda lo que quedo pendiente por llegar --- */
        if (!empty($datos['backorder'])) {
            $bo  = $datos['backorder'];
            $rep = (int)($datos['backorder_reemplazar'] ?? 0);
            if ($rep > 0) {
                // se esta EDITANDO un back order: se reemplaza en vez de crear otro
                pr_reemplazar_backorder($db, $rep, $cliente, $bo);
                $out['id_backorder'] = $rep;
            } else {
                $out['id_backorder'] = pr_insertar_backorder(
                    $db, $cliente, $bo,
                    (int)($bo['nro_factura_origen'] ?? $nro_nuevo),
                    (int)($bo['id_factura_origen'] ?? $id_factura),
                    (int)($bo['id_backorder_reemplazo'] ?? 0)
                );
            }
            $out['id_backorder_reemplazo'] = (int)($bo['id_backorder_reemplazo'] ?? 0);
        }

        /* --- 9d. Estadistica de lo que NO se vende por falta de mercancia --- */
        if (!empty($datos['sin_stock'])) {
            pr_registrar_sin_stock($db, $datos['sin_stock'], $cliente, 'FACTURACION_RAPIDA');
        }

        /* --- 9c. El back order que se esta facturando ahora queda FACTURADO --- */
        if (!empty($datos['backorder_convertir'])) {
            pr_convertir_backorder($db, (int)$datos['backorder_convertir'],
                                   (int)$id_factura, (int)$nro_nuevo);
        }

        /* --- 10. Aplica los cambios de tab_productos (MyISAM, fuera de la
                  transaccion): transferencia almacen -> oficina y descuento --- */
        foreach ($post_updates as $u) {
            if (!($stmt = $db->prepare(
                'UPDATE tab_productos
                    SET cantidad_existencia        = ?,
                        cantidad_existencia_almacen = ?,
                        cantidad_entrada_oficina    = cantidad_entrada_oficina + ?,
                        cantidad_venta              = cantidad_venta + ?
                  WHERE id_producto = ?'
            ))) {
                throw new Exception('Error al actualizar las existencias: ' . $db->error);
            }
            pr_ejecutar($stmt, 'iiiis',
                array($u['oficina'], $u['almacen'], $u['entrada'], $u['venta'],
                      (int)$u['id_producto']));
            if ($stmt->errno) {
                $err = $stmt->error;
                $stmt->close();
                throw new Exception('No se pudo actualizar la existencia de '
                    . $u['producto'] . ': ' . $err);
            }
            $stmt->close();
        }

        /* --- 11. COMPROMISO DE STOCK del back order recien creado ------
           DESPUES de los UPDATE absolutos del paso 10 (los valores salen de
           lecturas hechas antes de reservar: un descuento anterior se
           pisaria) y antes del commit. */
        if (!empty($out['id_backorder'])) {
            pr_aplicar_reservas_backorder($db, (int)$out['id_backorder']);
        }

        $db->commit();

        $out['ok']  = true;
        $out['nro'] = $nro_nuevo;
        $out['id']  = $id_factura;
        return $out;

    } catch (Exception $e) {
        $db->rollback();
        $out['error']          = $e->getMessage();
        $out['transferencias'] = array();
        return $out;
    }
}

/* ------------------------------------------------------------------ */
/* 7) BACK ORDER (mercancia en transito: tab_productos.cantidad_fabricando)
/* ------------------------------------------------------------------ */
/**
 * Crea (si no existen) las tablas del back order pendiente.
 * Se llama de forma perezosa: solo cuando hace falta grabar/leer un back order.
 */
function pr_crear_tablas_backorder($db)
{
    $sql = array(
        'CREATE TABLE IF NOT EXISTS tab_backorder_pendiente (
            id_backorder            INT(11) NOT NULL AUTO_INCREMENT,
            fecha_reg               DATE NOT NULL,
            hora_reg                VARCHAR(20) NOT NULL DEFAULT "",
            id_cliente              INT(11) NOT NULL DEFAULT 0,
            nombres                 VARCHAR(200) NOT NULL DEFAULT "",
            apellidos               VARCHAR(120) NOT NULL DEFAULT "",
            cedula                  VARCHAR(50) NOT NULL DEFAULT "",
            direccion               VARCHAR(250) NOT NULL DEFAULT "",
            telefono                VARCHAR(50) NOT NULL DEFAULT "",
            celular                 VARCHAR(100) NOT NULL DEFAULT "",
            zona                    VARCHAR(100) NOT NULL DEFAULT "",
            vendedor                VARCHAR(100) NOT NULL DEFAULT "",
            id_vendedor             VARCHAR(30) NOT NULL DEFAULT "",
            tipo_precio             VARCHAR(40) NOT NULL DEFAULT "",
            descuento               DOUBLE(15,3) NOT NULL DEFAULT 0,
            total                   DOUBLE(15,3) NOT NULL DEFAULT 0,
            total_desc              DOUBLE(15,3) NOT NULL DEFAULT 0,
            porcentaje              FLOAT(10,2) NOT NULL DEFAULT 0,
            dolaroficial            DECIMAL(10,2) NOT NULL DEFAULT 0,
            id_user                 INT(11) NOT NULL DEFAULT 0,
            id_factura_origen       INT(11) NOT NULL DEFAULT 0,
            nro_factura_origen      INT(11) NOT NULL DEFAULT 0,
            estado                  ENUM("PENDIENTE","FACTURADO","ANULADO") NOT NULL DEFAULT "PENDIENTE",
            id_factura              INT(11) NOT NULL DEFAULT 0,
            nro_factura             INT(11) NOT NULL DEFAULT 0,
            fecha_factura           DATE NULL DEFAULT NULL,
            id_backorder_reemplazo  INT(11) NOT NULL DEFAULT 0,
            id_backorder_ref        INT(11) NOT NULL DEFAULT 0,
            observacion             VARCHAR(250) NOT NULL DEFAULT "",
            PRIMARY KEY (id_backorder),
            KEY idx_bo_estado (estado),
            KEY idx_bo_cliente (id_cliente)
        ) ENGINE=InnoDB',
        'CREATE TABLE IF NOT EXISTS tab_backorder_pendiente_reng (
            id_backorder_reng   INT(11) NOT NULL AUTO_INCREMENT,
            id_backorder        INT(11) NOT NULL,
            nro_reglon          INT(11) NOT NULL DEFAULT 0,
            id_producto         INT(11) NOT NULL DEFAULT 0,
            producto            VARCHAR(145) NOT NULL DEFAULT "",
            descripcion         VARCHAR(255) NOT NULL DEFAULT "",
            cantidad            INT(11) NOT NULL DEFAULT 0,
            precio_unitario     DOUBLE(15,3) NOT NULL DEFAULT 0,
            precio_total        DOUBLE(15,3) NOT NULL DEFAULT 0,
            cantidad_fabricando INT(11) NOT NULL DEFAULT 0,
            cantidad_reservada  INT(11) NOT NULL DEFAULT 0,
            fecha_reg           DATE NOT NULL,
            PRIMARY KEY (id_backorder_reng),
            KEY idx_bor_backorder (id_backorder)
        ) ENGINE=InnoDB',
    );
    foreach ($sql as $q) {
        if (!$db->query($q)) {
            throw new Exception('No se pudo preparar la tabla de back order: ' . $db->error);
        }
    }

    /* tipo_precio: "precio_gran_mayor" tiene 18 caracteres y la columna se
       creo con 15 (se cortaba el valor). Se ensancha si hace falta. */
    $res = $db->query("SELECT CHARACTER_MAXIMUM_LENGTH AS len
                         FROM information_schema.COLUMNS
                        WHERE TABLE_SCHEMA = DATABASE()
                          AND TABLE_NAME   = 'tab_backorder_pendiente'
                          AND COLUMN_NAME  = 'tipo_precio'");
    if ($res && ($col = $res->fetch_assoc())) {
        if ((int)$col['len'] < 40) {
            if (!$db->query('ALTER TABLE tab_backorder_pendiente
                             MODIFY tipo_precio VARCHAR(40) NOT NULL DEFAULT ""')) {
                throw new Exception('No se pudo ampliar tipo_precio: ' . $db->error);
            }
        }
    }
    if ($res) {
        $res->free();
    }

    /* Migracion perezosa de las columnas del COMPROMISO DE STOCK (Q4):
       - reng.cantidad_reservada: unidades de este renglon que se descontaron
         de la existencia de OFICINA al crear el back order.
       - cab.id_backorder_ref: en la BD remota guarda el id del back order
         LOCAL (los ids no coinciden entre bases: remota 1..12, local 5..71). */
    $migrar = array(
        'tab_backorder_pendiente'      => array('id_backorder_ref'    => 'INT(11) NOT NULL DEFAULT 0'),
        'tab_backorder_pendiente_reng' => array('cantidad_reservada'  => 'INT(11) NOT NULL DEFAULT 0'),
    );
    foreach ($migrar as $tabla => $columnas) {
        foreach ($columnas as $columna => $definicion) {
            $q     = "SELECT COUNT(*) AS c FROM information_schema.COLUMNS
                       WHERE TABLE_SCHEMA = DATABASE()
                         AND TABLE_NAME   = '" . $tabla . "'
                         AND COLUMN_NAME  = '" . $columna . "'";
            $existe = false;
            if ($res = $db->query($q)) {
                $row = $res->fetch_assoc();
                $existe = ((int)($row['c'] ?? 0)) > 0;
                $res->free();
            }
            if (!$existe) {
                if (!$db->query('ALTER TABLE ' . $tabla . ' ADD COLUMN ' . $columna . ' ' . $definicion)) {
                    throw new Exception('No se pudo agregar ' . $tabla . '.' . $columna . ': ' . $db->error);
                }
            }
        }
    }
}

/**
 * COMPROMISO DE STOCK (Q4)
 *
 * Un back order COMPROMETE existencia de OFICINA (tab_productos.
 * cantidad_existencia): al crearlo se descuentan las piezas que se le
 * prometieron, y esa misma cantidad se devuelve al inventario cuando el
 * back order se anula, se elimina o se factura.
 *
 *   reserva = min(cantidad pedida, existencia actual de oficina)
 *
 * Cada renglon guarda en cantidad_reservada lo que realmente se desconto,
 * de modo que liberar sea exacto e idempotente.  tab_productos es MyISAM
 * (fuera de la transaccion): por eso todos los movimientos son UPDATEs
 * relativos (+/-) y jamas se escriben valores absolutos.
 */

/**
 * Descuenta de la existencia de OFICINA lo que necesita un renglon de back
 * order y devuelve las unidades realmente reservadas (nunca deja la
 * existencia en negativo).
 */
function pr_reservar_stock($db, $id_producto, $cantidad)
{
    $id_producto = (int)$id_producto;
    $cantidad    = (int)$cantidad;
    if ($id_producto <= 0 || $cantidad <= 0) {
        return 0;
    }
    $oficina = 0;
    if ($stmt = $db->prepare('SELECT cantidad_existencia FROM tab_productos
                               WHERE id_producto = ?')) {
        pr_ejecutar($stmt, 'i', array($id_producto));
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($row) {
            $oficina = (int)$row['cantidad_existencia'];
        }
    } else {
        throw new Exception('No se pudo leer la existencia: ' . $db->error);
    }
    $reservada = min($cantidad, max(0, $oficina));
    if ($reservada <= 0) {
        return 0;
    }
    if (!($stmt = $db->prepare('UPDATE tab_productos
                                  SET cantidad_existencia = cantidad_existencia - ?
                                WHERE id_producto = ?'))) {
        throw new Exception('No se pudo reservar la existencia: ' . $db->error);
    }
    pr_ejecutar($stmt, 'ii', array($reservada, $id_producto));
    if ($stmt->errno) {
        $err = $stmt->error;
        $stmt->close();
        throw new Exception('No se pudo reservar la existencia: ' . $err);
    }
    $stmt->close();
    return $reservada;
}

/** Devuelve al inventario de OFICINA unidades que estaban comprometidas. */
function pr_liberar_stock($db, $id_producto, $cantidad)
{
    $id_producto = (int)$id_producto;
    $cantidad    = (int)$cantidad;
    if ($id_producto <= 0 || $cantidad <= 0) {
        return 0;
    }
    if (!($stmt = $db->prepare('UPDATE tab_productos
                                  SET cantidad_existencia = cantidad_existencia + ?
                                WHERE id_producto = ?'))) {
        throw new Exception('No se pudo liberar la existencia: ' . $db->error);
    }
    pr_ejecutar($stmt, 'ii', array($cantidad, $id_producto));
    if ($stmt->errno) {
        $err = $stmt->error;
        $stmt->close();
        throw new Exception('No se pudo liberar la existencia: ' . $err);
    }
    $stmt->close();
    return $cantidad;
}

/**
 * Compromete la existencia de todos los renglones del back order que aun no
 * lo tengan y anota en cada uno lo reservado.
 *
 * EN PR_GUARDAR_FACTURA se llama DESPUES de los UPDATE absolutos de
 * tab_productos (paso 10): esos valores salen de lecturas hechas antes de
 * reservar y pisarian cualquier descuento hecho antes.
 *
 * @return int unidades reservadas en total
 */
function pr_aplicar_reservas_backorder($db, $id_backorder)
{
    $id_backorder = (int)$id_backorder;
    if ($id_backorder <= 0) {
        return 0;
    }
    $total = 0;
    if (!($stmt = $db->prepare(
        'SELECT r.id_backorder_reng, r.id_producto, r.cantidad
           FROM tab_backorder_pendiente_reng r
           JOIN tab_backorder_pendiente b ON b.id_backorder = r.id_backorder
          WHERE r.id_backorder = ?
            AND b.estado = "PENDIENTE"
            AND r.cantidad_reservada = 0
            AND r.cantidad > 0'))) {
        throw new Exception('No se pudieron leer los renglones: ' . $db->error);
    }
    pr_ejecutar($stmt, 'i', array($id_backorder));
    $res   = $stmt->get_result();
    $linea = array();
    while ($r = $res->fetch_assoc()) {
        $linea[] = $r;
    }
    $stmt->close();

    foreach ($linea as $r) {
        $reservada = pr_reservar_stock($db, (int)$r['id_producto'], (int)$r['cantidad']);
        if ($reservada <= 0) {
            continue;
        }
        if (!($s2 = $db->prepare('UPDATE tab_backorder_pendiente_reng
                                    SET cantidad_reservada = ?
                                  WHERE id_backorder_reng = ?'))) {
            throw new Exception('No se pudo anotar la reserva: ' . $db->error);
        }
        pr_ejecutar($s2, 'ii', array($reservada, (int)$r['id_backorder_reng']));
        if ($s2->errno) {
            $err = $s2->error;
            $s2->close();
            throw new Exception('No se pudo anotar la reserva: ' . $err);
        }
        $s2->close();
        $total += $reservada;
    }
    return $total;
}

/**
 * Devuelve al inventario TODAS las reservas de un back order (las pone en 0).
 * Idempotente: el renglon se pone en 0 con condicion (affected_rows), asi que
 * una reserva ya liberada jamas se libera dos veces.
 *
 * Se usa al FACTURAR (antes de leer la existencia, para que la factura pueda
 * usar esas mismas piezas), al REEMPLAZAR, al ELIMINAR y al ANULAR.
 *
 * @return int unidades devueltas al inventario
 */
function pr_liberar_reservas_backorder($db, $id_backorder)
{
    $id_backorder = (int)$id_backorder;
    if ($id_backorder <= 0) {
        return 0;
    }
    $total = 0;
    if (!($stmt = $db->prepare(
        'SELECT id_backorder_reng, id_producto, cantidad_reservada
           FROM tab_backorder_pendiente_reng
          WHERE id_backorder = ? AND cantidad_reservada > 0'))) {
        throw new Exception('No se pudieron leer las reservas: ' . $db->error);
    }
    pr_ejecutar($stmt, 'i', array($id_backorder));
    $res   = $stmt->get_result();
    $linea = array();
    while ($r = $res->fetch_assoc()) {
        $linea[] = $r;
    }
    $stmt->close();

    foreach ($linea as $r) {
        $reservada = (int)$r['cantidad_reservada'];
        if ($reservada <= 0) {
            continue;
        }
        if (!($s2 = $db->prepare(
            'UPDATE tab_backorder_pendiente_reng
                SET cantidad_reservada = 0
              WHERE id_backorder_reng = ? AND cantidad_reservada = ?'))) {
            throw new Exception('No se pudo liberar la reserva: ' . $db->error);
        }
        pr_ejecutar($s2, 'ii', array((int)$r['id_backorder_reng'], $reservada));
        $marcado = ($s2->affected_rows > 0);
        $s2->close();
        if (!$marcado) {
            continue;   // otra ejecucion ya la libero
        }
        pr_liberar_stock($db, (int)$r['id_producto'], $reservada);
        $total += $reservada;
    }
    return $total;
}

/**
 * Id del back order REMOTO que replica al back order LOCAL con ese id
 * (columna id_backorder_ref).  Devuelve 0 si no esta replicado o si la
 * tabla/columna aun no existe en esa base.
 */
function pr_bo_remoto_id($db, $id_backorder_local)
{
    $id = (int)$id_backorder_local;
    if ($id <= 0) {
        return 0;
    }
    $out = 0;
    if ($stmt = $db->prepare('SELECT id_backorder FROM tab_backorder_pendiente
                               WHERE id_backorder_ref = ? LIMIT 1')) {
        pr_ejecutar($stmt, 'i', array($id));
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($row) {
            $out = (int)$row['id_backorder'];
        }
    }
    return $out;
}

/**
 * Anota en la base remota que ese back order REMOTO replica al back order
 * LOCAL indicado (nunca pisa un ref que apunte a otro back order local).
 */
function pr_fijar_id_backorder_ref($db, $id_backorder_remoto, $id_backorder_local)
{
    $id_backorder_remoto = (int)$id_backorder_remoto;
    $id_backorder_local  = (int)$id_backorder_local;
    if ($id_backorder_remoto <= 0 || $id_backorder_local <= 0) {
        return false;
    }
    if (!($stmt = $db->prepare('UPDATE tab_backorder_pendiente
                                  SET id_backorder_ref = ?
                                WHERE id_backorder = ?
                                  AND (id_backorder_ref = 0 OR id_backorder_ref = ?)'))) {
        return false;
    }
    pr_ejecutar($stmt, 'iii', array($id_backorder_local, $id_backorder_remoto, $id_backorder_local));
    $ok = ($stmt->affected_rows > 0);
    $stmt->close();
    return $ok;
}

/**
 * Replica (best effort) la ANULACION o ELIMINACION de un back order LOCAL
 * hacia la base remota: busca su contraparte por id_backorder_ref y aplica
 * la misma accion, lo que libera tambien la existencia de oficina REMOTA.
 * No lanza excepcion: devuelve true/false.
 */
function pr_backorder_remoto_accion($id_backorder_local, $accion, $motivo = '')
{
    $id_backorder_local = (int)$id_backorder_local;
    if ($id_backorder_local <= 0 || !pr_hay_internet()) {
        return false;
    }
    require_once dirname(__DIR__) . '/coneccion/conexion_sevencorp.php';
    if (empty($mysqli_web) || !($mysqli_web instanceof mysqli)) {
        return false;
    }
    $id_remoto = pr_bo_remoto_id($mysqli_web, $id_backorder_local);
    if ($id_remoto <= 0) {
        return false;   // nunca se replico: la remota no tiene nada que liberar
    }
    try {
        if ($accion === 'eliminar') {
            return (bool)pr_eliminar_backorder($mysqli_web, $id_remoto);
        }
        return (bool)pr_anular_backorder(
            $mysqli_web, $id_remoto,
            ($motivo !== '') ? $motivo : 'anulado desde el listado'
        );
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Graba un back order pendiente (cabecera + renglones) y devuelve su id.
 * Debe llamarse DENTRO de una transaccion.
 */
function pr_insertar_backorder($db, array $cliente, array $bo, $nro_origen, $id_origen, $reemplazo = 0)
{
    $fecha  = $bo['fecha'] ?? date('Y-m-d');
    $hora   = $bo['hora'] ?? date('H:i:s');
    $total  = (float)($bo['total'] ?? 0);
    $desc   = (float)($bo['descuento'] ?? 0);
    $totald = (float)($bo['total_desc'] ?? ($total - $total * $desc / 100));

    $sql = 'INSERT INTO tab_backorder_pendiente
              (fecha_reg, hora_reg, id_cliente, nombres, apellidos, cedula, direccion,
               telefono, celular, zona, vendedor, id_vendedor, tipo_precio,
               descuento, total, total_desc, porcentaje, dolaroficial, id_user,
               id_factura_origen, nro_factura_origen, estado, id_backorder_reemplazo, observacion)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,"PENDIENTE",?,?)';
    if (!($stmt = $db->prepare($sql))) {
        throw new Exception('No se pudo preparar el back order: ' . $db->error);
    }
    $c      = $cliente;
    $params = array(
        $fecha, $hora,
        (int)($c['id_cliente'] ?? 0),
        (string)($c['nombres'] ?? ''), (string)($c['apellidos'] ?? ''),
        (string)($c['cedula'] ?? ''), (string)($c['direccion'] ?? ''),
        (string)($c['telefono'] ?? ''), (string)($c['celular'] ?? ''),
        (string)($c['zona'] ?? ''), (string)($c['vendedor'] ?? ''),
        (string)($c['id_vendedor'] ?? ''), (string)($bo['tipo_precio'] ?? ''),
        $desc, $total, $totald,
        (float)($bo['porcentaje'] ?? 0),
        (float)($bo['dolaroficial'] ?? 0),
        (int)($bo['id_user'] ?? 0),
        (int)$id_origen, (int)$nro_origen,
        (int)$reemplazo, (string)($bo['observacion'] ?? ''),
    );
    pr_ejecutar($stmt, 'ss' . 'i' . str_repeat('s', 10) . 'ddddd' . 'iiii' . 's', $params);
    if ($stmt->errno) {
        $err = $stmt->error;
        $stmt->close();
        throw new Exception('No se guardo el back order: ' . $err);
    }
    $id_backorder = (int)$db->insert_id;
    $stmt->close();

    $nro = 0;
    foreach ($bo['renglones'] as $r) {
        $nro++;
        $id_producto = (int)$r['id_producto'];
        $cantidad    = (int)$r['cantidad'];
        $precio      = (float)$r['precio'];
        if ($id_producto <= 0 || $cantidad <= 0) {
            throw new Exception('Back order: renglon invalido (' . (string)($r['codigo'] ?? '') . ').');
        }
        $sql = 'INSERT INTO tab_backorder_pendiente_reng
                  (id_backorder, nro_reglon, id_producto, producto, descripcion,
                   cantidad, precio_unitario, precio_total, cantidad_fabricando, fecha_reg)
                VALUES (?,?,?,?,?,?,?,?,?,?)';
        if (!($stmt = $db->prepare($sql))) {
            throw new Exception('No se pudo preparar el renglon del back order: ' . $db->error);
        }
        $params = array(
            $id_backorder, $nro, $id_producto,
            mb_substr((string)($r['codigo'] ?? ''), 0, 145, 'UTF-8'),
            mb_substr((string)($r['descripcion'] ?? ''), 0, 255, 'UTF-8'),
            $cantidad, $precio, $cantidad * $precio,
            (int)($r['fabricando'] ?? 0), $fecha,
        );
        pr_ejecutar($stmt, 'iiissiddis', $params);
        if ($stmt->errno) {
            $err = $stmt->error;
            $stmt->close();
            throw new Exception('No se guardo el renglon del back order: ' . $err);
        }
        $stmt->close();
    }

    return $id_backorder;
}

/**
 * Marca un back order como FACTURADO apuntando a la factura recien creada.
 * Debe llamarse DENTRO de la transaccion que crea la factura.
 */
function pr_convertir_backorder($db, $id_backorder, $id_factura, $nro_factura)
{
    $id_backorder = (int)$id_backorder;
    $row          = null;
    if ($stmt = $db->prepare('SELECT id_backorder, estado FROM tab_backorder_pendiente
                               WHERE id_backorder = ? FOR UPDATE')) {
        pr_ejecutar($stmt, 'i', array($id_backorder));
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
    if (!$row) {
        throw new Exception('El back order ' . $id_backorder . ' no existe.');
    }
    if ($row['estado'] !== 'PENDIENTE') {
        throw new Exception('El back order ' . $id_backorder . ' ya estaba '
            . strtolower($row['estado']) . '.');
    }

    if (!($stmt = $db->prepare('UPDATE tab_backorder_pendiente
              SET estado = "FACTURADO", id_factura = ?, nro_factura = ?,
                  fecha_factura = ? , observacion = CONCAT(observacion, " | facturado")
            WHERE id_backorder = ?'))) {
        throw new Exception('No se pudo actualizar el back order: ' . $db->error);
    }
    pr_ejecutar($stmt, 'iisi', array((int)$id_factura, (int)$nro_factura,
        date('Y-m-d'), $id_backorder));
    if ($stmt->errno) {
        $err = $stmt->error;
        $stmt->close();
        throw new Exception('No se pudo marcar el back order como facturado: ' . $err);
    }
    $stmt->close();
}

/** Cabecera + renglones de un back order (o array vacio si no existe). */
function pr_leer_backorder($db, $id_backorder)
{
    $id_backorder = (int)$id_backorder;
    $out          = array('cab' => array(), 'reng' => array());
    if ($id_backorder <= 0) {
        return $out;
    }
    if ($stmt = $db->prepare('SELECT * FROM tab_backorder_pendiente WHERE id_backorder = ?')) {
        pr_ejecutar($stmt, 'i', array($id_backorder));
        $out['cab'] = $stmt->get_result()->fetch_assoc() ?? array();
        $stmt->close();
    }
    if (empty($out['cab'])) {
        return $out;
    }
    if ($stmt = $db->prepare('SELECT * FROM tab_backorder_pendiente_reng
                               WHERE id_backorder = ? ORDER BY nro_reglon')) {
        pr_ejecutar($stmt, 'i', array($id_backorder));
        $res = $stmt->get_result();
        while ($r = $res->fetch_assoc()) {
            $out['reng'][] = $r;
        }
        $stmt->close();
    }
    return $out;
}

/**
 * Graba SOLO un back order pendiente (cuando hoy no alcanza nada del pedido
 * y todo queda en transito). No crea factura.
 * @param int  $reemplazar si es > 0, REEMPLAZA ese back order (misma cabecera,
 *                         renglones nuevos) en vez de crear otro
 * @return array ['ok'=>bool,'error'=>'','id_backorder'=>int]
 */
function pr_guardar_backorder_solo($db, array $cliente, array $bo, array $sin_stock = array(),
                                   $reemplazar = 0)
{
    $out = array('ok' => false, 'error' => '', 'id_backorder' => 0, 'registrados' => 0);
    try {
        pr_crear_tablas_backorder($db);
        if (count($sin_stock) > 0) {
            pr_crear_tabla_estadistica($db);
        }
    } catch (Exception $e) {
        $out['error'] = $e->getMessage();
        return $out;
    }
    $db->begin_transaction();
    try {
        if ((int)$reemplazar > 0) {
            /* el back order viejo devuelve sus piezas antes de reescribirse */
            pr_liberar_reservas_backorder($db, (int)$reemplazar);
            pr_reemplazar_backorder($db, (int)$reemplazar, $cliente, $bo);
            $out['id_backorder'] = (int)$reemplazar;
        } else {
            $out['id_backorder'] = pr_insertar_backorder($db, $cliente, $bo, 0, 0, 0);
        }
        /* compromete la existencia de oficina de lo recien guardado
           (aqui no hay UPDATE absolutos de tab_productos que lo pisen) */
        pr_aplicar_reservas_backorder($db, $out['id_backorder']);
        if (count($sin_stock) > 0) {
            $out['registrados'] = pr_registrar_sin_stock($db, $sin_stock, $cliente, 'FACTURACION_RAPIDA');
        }
        $db->commit();
        $out['ok'] = true;
    } catch (Exception $e) {
        $db->rollback();
        $out['error']        = $e->getMessage();
        $out['id_backorder'] = 0;
    }
    return $out;
}

/**
 * REEMPLAZA un back order existente: la cabecera se actualiza con el cliente
 * y los totales actuales, y los renglones se borran y se vuelven a grabar.
 * (Se llama DENTRO de la transaccion del llamador; no abre la suya ni hace
 *  DDL: las tablas deben estar creadas antes por el llamador.)
 *
 * No se puede sobre un back order ya FACTURADO.
 */
function pr_reemplazar_backorder($db, $id_backorder, array $cliente, array $bo)
{
    $id_backorder = (int)$id_backorder;
    if ($id_backorder <= 0) {
        throw new Exception('No hay back order que reemplazar.');
    }

    $cab = null;
    if ($stmt = $db->prepare('SELECT id_backorder, estado, nro_factura
                                FROM tab_backorder_pendiente
                               WHERE id_backorder = ? FOR UPDATE')) {
        pr_ejecutar($stmt, 'i', array($id_backorder));
        $cab = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
    if (!$cab) {
        throw new Exception('El back order #' . $id_backorder . ' ya no existe.');
    }
    if ($cab['estado'] === 'FACTURADO') {
        throw new Exception('El back order #' . $id_backorder
            . ' ya fue facturado (F/' . (int)($cab['nro_factura'] ?? 0)
            . '): no se puede modificar.');
    }

    $fecha      = $bo['fecha'] ?? date('Y-m-d');
    $hora       = $bo['hora']  ?? date('H:i:s');
    $descuento  = (float)($bo['descuento'] ?? 0);
    $total      = 0.0;
    foreach ($bo['renglones'] as $r) {
        $total += (int)$r['cantidad'] * (float)$r['precio'];
    }
    $total_desc = $total - $total * $descuento / 100;

    $sql = 'UPDATE tab_backorder_pendiente
               SET fecha_reg = ?, hora_reg = ?, id_cliente = ?, nombres = ?, apellidos = ?,
                   cedula = ?, direccion = ?, telefono = ?, celular = ?, zona = ?,
                   vendedor = ?, id_vendedor = ?, tipo_precio = ?, descuento = ?,
                   total = ?, total_desc = ?, porcentaje = ?, dolaroficial = ?,
                   id_user = ?, estado = "PENDIENTE",
                   observacion = CONCAT(observacion, " | modificado ")
               WHERE id_backorder = ?';
    if (!($stmt = $db->prepare($sql))) {
        throw new Exception('No se pudo actualizar el back order: ' . $db->error);
    }
    pr_ejecutar($stmt, 'ssi' . 'ssssssssss' . 'ddddd' . 'ii', array(
        $fecha, $hora,
        (int)($cliente['id_cliente'] ?? 0),
        (string)($cliente['nombres'] ?? ''), (string)($cliente['apellidos'] ?? ''),
        (string)($cliente['cedula'] ?? ''), (string)($cliente['direccion'] ?? ''),
        (string)($cliente['telefono'] ?? ''), (string)($cliente['celular'] ?? ''),
        (string)($cliente['zona'] ?? ''), (string)($cliente['vendedor'] ?? ''),
        (string)($cliente['id_vendedor'] ?? ''),
        (string)($bo['tipo_precio'] ?? ''), $descuento,
        $total, $total_desc, (float)($bo['porcentaje'] ?? 0),
        (float)($bo['dolaroficial'] ?? 0), (int)($bo['id_user'] ?? 0),
        $id_backorder,
    ));
    if ($stmt->errno) {
        $err = $stmt->error;
        $stmt->close();
        throw new Exception('No se pudo actualizar el back order: ' . $err);
    }
    $stmt->close();

    if (!($stmt = $db->prepare('DELETE FROM tab_backorder_pendiente_reng WHERE id_backorder = ?'))) {
        throw new Exception('No se pudieron borrar los renglones: ' . $db->error);
    }
    pr_ejecutar($stmt, 'i', array($id_backorder));
    $stmt->close();

    $nro = 0;
    foreach ($bo['renglones'] as $r) {
        $nro++;
        $id_producto = (int)$r['id_producto'];
        $cantidad    = (int)$r['cantidad'];
        $precio      = (float)$r['precio'];
        if ($id_producto <= 0 || $cantidad <= 0) {
            throw new Exception('Back order: renglon invalido (' . (string)($r['codigo'] ?? '') . ').');
        }
        $sql = 'INSERT INTO tab_backorder_pendiente_reng
                  (id_backorder, nro_reglon, id_producto, producto, descripcion,
                   cantidad, precio_unitario, precio_total, cantidad_fabricando, fecha_reg)
                VALUES (?,?,?,?,?,?,?,?,?,?)';
        if (!($stmt = $db->prepare($sql))) {
            throw new Exception('No se pudo preparar el renglon: ' . $db->error);
        }
        pr_ejecutar($stmt, 'iiissiddis', array(
            $id_backorder, $nro, $id_producto,
            mb_substr((string)($r['codigo'] ?? ''), 0, 145, 'UTF-8'),
            mb_substr((string)($r['descripcion'] ?? ''), 0, 255, 'UTF-8'),
            $cantidad, $precio, $cantidad * $precio,
            (int)($r['fabricando'] ?? 0), $fecha,
        ));
        if ($stmt->errno) {
            $err = $stmt->error;
            $stmt->close();
            throw new Exception('No se guardo el renglon del back order: ' . $err);
        }
        $stmt->close();
    }
    return true;
}

/**
 * ELIMINA un back order (cabecera + renglones). No se puede eliminar
 * uno ya FACTURADO: para eso se anula desde la factura.
 */
function pr_eliminar_backorder($db, $id_backorder)
{
    $id_backorder = (int)$id_backorder;
    if ($id_backorder <= 0) {
        throw new Exception('No hay back order que eliminar.');
    }
    pr_crear_tablas_backorder($db);

    $estado = null;
    if ($stmt = $db->prepare('SELECT estado FROM tab_backorder_pendiente WHERE id_backorder = ?')) {
        pr_ejecutar($stmt, 'i', array($id_backorder));
        $f = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $estado = (string)($f['estado'] ?? '');
    }
    if ($estado === '') {
        throw new Exception('El back order #' . $id_backorder . ' ya no existe.');
    }
    if ($estado === 'FACTURADO') {
        throw new Exception('El back order #' . $id_backorder
            . ' esta FACTURADO: no se puede eliminar (anule la factura si hace falta).');
    }

    $db->begin_transaction();
    try {
        /* devuele al inventario lo que este back order tenia comprometido
           (los renglones se borran: sin esto la existencia quedaria
           descontada para siempre) */
        pr_liberar_reservas_backorder($db, $id_backorder);

        if (!($stmt = $db->prepare('DELETE FROM tab_backorder_pendiente_reng WHERE id_backorder = ?'))) {
            throw new Exception($db->error);
        }
        pr_ejecutar($stmt, 'i', array($id_backorder));
        $stmt->close();

        if (!($stmt = $db->prepare('DELETE FROM tab_backorder_pendiente WHERE id_backorder = ?'))) {
            throw new Exception($db->error);
        }
        pr_ejecutar($stmt, 'i', array($id_backorder));
        $ok = $stmt->affected_rows;
        $stmt->close();
        $db->commit();
    } catch (Exception $e) {
        $db->rollback();
        throw $e;
    }
    if ($ok <= 0) {
        throw new Exception('El back order #' . $id_backorder . ' ya no existe.');
    }
    return true;
}

/** Marca un back order como ANULADO (sin borrarlo: queda el historial). */
function pr_anular_backorder($db, $id_backorder, $motivo = '')
{
    $id_backorder = (int)$id_backorder;
    if ($id_backorder <= 0) {
        return false;
    }
    pr_crear_tablas_backorder($db);
    $obs = ($motivo !== '') ? (' | ' . $motivo) : ' | anulado';
    if ($stmt = $db->prepare(
        'UPDATE tab_backorder_pendiente
            SET estado = "ANULADO", observacion = CONCAT(observacion, ?)
          WHERE id_backorder = ? AND estado <> "FACTURADO"'
    )) {
        pr_ejecutar($stmt, 'si', array($obs, $id_backorder));
        $ok = $stmt->affected_rows > 0;
        $stmt->close();
        if ($ok) {
            /* el back order dejo de estar pendiente: sus piezas vuelven al
               inventario de oficina (en la base en la que se anulo) */
            pr_liberar_reservas_backorder($db, $id_backorder);
        }
        return $ok;
    }
    return false;
}

/* ------------------------------------------------------------------ */
/* 8) ESTADISTICA DE LO QUE NO SE PUDO VENDER (sin stock ni transito)  */
/* ------------------------------------------------------------------ */
/**
 * Tabla de estadistica: cada vez que un producto pedido NO se pudo vender
 * (no hay en oficina, no hay en almacen y no viene en transito) se registra
 * aqui la cantidad pedida para saber cuantas ventas dejamos de hacer.
 */
function pr_crear_tabla_estadistica($db)
{
    $sql = 'CREATE TABLE IF NOT EXISTS tab_pedido_sin_stock (
        id_sin_stock       INT(11) NOT NULL AUTO_INCREMENT,
        fecha_reg          DATE NOT NULL,
        hora_reg           VARCHAR(20) NOT NULL DEFAULT "",
        id_producto        INT(11) NOT NULL DEFAULT 0,
        producto           VARCHAR(145) NOT NULL DEFAULT "",
        descripcion        VARCHAR(255) NOT NULL DEFAULT "",
        cantidad_pedida    INT(11) NOT NULL DEFAULT 0,
        cantidad_disponible INT(11) NOT NULL DEFAULT 0,
        cantidad_transito  INT(11) NOT NULL DEFAULT 0,
        id_cliente         INT(11) NOT NULL DEFAULT 0,
        cliente            VARCHAR(200) NOT NULL DEFAULT "",
        id_user            INT(11) NOT NULL DEFAULT 0,
        origen             VARCHAR(50) NOT NULL DEFAULT "FACTURACION_RAPIDA",
        PRIMARY KEY (id_sin_stock),
        KEY idx_ssin_producto (id_producto),
        KEY idx_ssin_fecha (fecha_reg)
    ) ENGINE=InnoDB';
    if (!$db->query($sql)) {
        throw new Exception('No se pudo crear la tabla de estadistica: ' . $db->error);
    }
}

/**
 * Registra los productos que quedaron fuera por falta de mercancia.
 * $lineas = [ ['id_producto','codigo','descripcion','cantidad','disponible','transito'], ... ]
 * Debe llamarse DENTRO de la transaccion (se registra al facturar, no al revisar).
 */
function pr_registrar_sin_stock($db, array $lineas, array $cliente = array(), $origen = 'FACTURACION_RAPIDA')
{
    if (count($lineas) === 0) {
        return 0;
    }
    pr_crear_tabla_estadistica($db);

    $fecha  = date('Y-m-d');
    $hora   = date('H:i:s');
    $n      = (int)($cliente['id_cliente'] ?? 0);
    $nombre = trim((string)($cliente['nombres'] ?? '') . ' ' . (string)($cliente['apellidos'] ?? ''));
    $id_user = (int)($_SESSION['id_usuario'] ?? 0);

    $sql = 'INSERT INTO tab_pedido_sin_stock
              (fecha_reg, hora_reg, id_producto, producto, descripcion,
               cantidad_pedida, cantidad_disponible, cantidad_transito,
               id_cliente, cliente, id_user, origen)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?)';
    if (!($stmt = $db->prepare($sql))) {
        throw new Exception('No se pudo preparar la estadistica: ' . $db->error);
    }
    $ok = 0;
    foreach ($lineas as $l) {
        $params = array(
            $fecha, $hora,
            (int)($l['id_producto'] ?? 0),
            mb_substr((string)($l['codigo'] ?? ''), 0, 145, 'UTF-8'),
            mb_substr((string)($l['descripcion'] ?? ''), 0, 255, 'UTF-8'),
            (int)($l['cantidad'] ?? 0),
            (int)($l['disponible'] ?? 0),
            (int)($l['transito'] ?? 0),
            $n, mb_substr($nombre, 0, 200, 'UTF-8'), $id_user,
            mb_substr((string)$origen, 0, 50, 'UTF-8'),
        );
        pr_ejecutar($stmt, 'ss' . 'i' . 'ss' . 'iiii' . 's' . 'i' . 's', $params);
        if ($stmt->errno) {
            $err = $stmt->error;
            $stmt->close();
            throw new Exception('No se registro la estadistica: ' . $err);
        }
        $ok++;
    }
    $stmt->close();
    return $ok;
}

/** Resumen de la estadistica: cuantas veces se pidio y cuantas unidades. */
function pr_resumen_sin_stock($db, $dias = 30)
{
    $dias  = max(1, (int)$dias);
    $lista = array();
    $sql   = 'SELECT producto, MAX(descripcion) AS descripcion,
                     COUNT(*) AS veces, SUM(cantidad_pedida) AS unidades,
                     MAX(cantidad_disponible) AS disponible, MAX(cantidad_transito) AS transito,
                     MAX(fecha_reg) AS ultima
                FROM tab_pedido_sin_stock
               WHERE fecha_reg >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
               GROUP BY producto
               ORDER BY unidades DESC, veces DESC';
    if ($stmt = $db->prepare($sql)) {
        pr_ejecutar($stmt, 'i', array($dias));
        $res = $stmt->get_result();
        while ($r = $res->fetch_assoc()) {
            $lista[] = $r;
        }
        $stmt->close();
    }
    return $lista;
}

/** ¿Hay salida a internet para replicar en la base remota? */
function pr_hay_internet()
{
    $ok = @fsockopen('www.one4cars.com', 80, $errno, $errstr, 5);
    if ($ok) {
        fclose($ok);
        return true;
    }
    return false;
}

/* ------------------------------------------------------------------ */
/* 9) PEDIDO WEB (orden de la tienda)                                  */
/* ------------------------------------------------------------------ */
/**
 * Renglones de un pedido que llega por la web (tabla orden_articulos).
 *
 * Primero los busca en la base LOCAL (venezon.orden_articulos, la que ya
 * usa este modulo); si ahi no estan, va a la base REMOTA del ecommerce
 * (www.one4cars.com), que es la misma que consulta reporte_nota.php.
 *
 * $panimport = 'SI' -> usa conexion7, distinto de 'SI' -> conexion9
 * (misma regla que reporte_nota.php).
 *
 * @return array [ ['producto','descripcion','cantidad','precio'], ... ]
 */
function pr_lineas_orden_web($db, $order_id, $panimport = 'NO')
{
    $order_id = (int)$order_id;
    if ($order_id <= 0) {
        return array();
    }
    $lineas = array();

    /* 1) base local */
    try {
        if ($stmt = $db->prepare('SELECT producto, descripcion, quantity, precio_unitario
                                    FROM orden_articulos
                                   WHERE order_id = ?
                                   ORDER BY producto')) {
            pr_ejecutar($stmt, 'i', array($order_id));
            $res = $stmt->get_result();
            while ($r = $res->fetch_assoc()) {
                $lineas[] = array(
                    'producto'    => (string)$r['producto'],
                    'descripcion' => (string)$r['descripcion'],
                    'cantidad'    => (int)$r['quantity'],
                    'precio'      => (float)$r['precio_unitario'],
                );
            }
            $stmt->close();
        }
    } catch (Exception $e) {
        $lineas = array();
    }
    if (count($lineas) > 0) {
        return $lineas;
    }

    /* 2) base remota del ecommerce (la del pedido web) */
    try {
        $antes = ini_get('mysqli.connect_timeout');
        ini_set('mysqli.connect_timeout', '8');
        if ((string)$panimport === 'SI') {
            require __DIR__ . '/../coneccion/conexion7.php';   // define $mysqli remoto
            $rem = isset($mysqli) ? $mysqli : null;
        } else {
            require __DIR__ . '/../coneccion/conexion9.php';   // define $conexion remoto
            $rem = isset($conexion) ? $conexion : null;
        }
        ini_set('mysqli.connect_timeout', (string)$antes);

        if ($rem) {
            $q = 'SELECT producto, descripcion, quantity, precio_unitario
                    FROM orden_articulos
                   WHERE order_id = ' . $order_id . '
                   ORDER BY producto';
            if ($res = $rem->query($q)) {
                while ($r = $res->fetch_assoc()) {
                    $lineas[] = array(
                        'producto'    => (string)$r['producto'],
                        'descripcion' => (string)$r['descripcion'],
                        'cantidad'    => (int)$r['quantity'],
                        'precio'      => (float)$r['precio_unitario'],
                    );
                }
            }
        }
    } catch (Exception $e) {
        $lineas = array();
    }
    return $lineas;
}

/* ------------------------------------------------------------------ */
/* 9b) PEDIDOS WEB DEL CLIENTE (y marcarlos como facturados)           */
/* ------------------------------------------------------------------ */

/**
 * Conexion a la BD de la TIENDA (la unica que tiene los pedidos web reales).
 * Se cachea durante la peticion. Devuelve null si no hay internet.
 */
function pr_db_tienda()
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    $cache = null;
    $antes = ini_get('mysqli.connect_timeout');
    ini_set('mysqli.connect_timeout', '8');
    try {
        $ruta = __DIR__ . '/../coneccion/conexion9.php';
        if (is_file($ruta)) {
            $conexion = null;
            require $ruta;                 // define $conexion
            if (is_object($conexion) && !$conexion->connect_errno) {
                $cache = $conexion;
            }
        }
    } catch (Exception $e) {
        $cache = null;
    }
    ini_set('mysqli.connect_timeout', (string)$antes);
    return $cache;
}

/**
 * Pedidos web (tabla `orden`) de un cliente que aun NO estan facturados.
 * El cruce se hace primero por `customer_id` (= tab_clientes.id_cliente) y,
 * si eso no da nada, por `cedula`. Se leen la BD de la tienda y la local
 * (cualquiera de las dos puede tener el pedido) y se unen por `id`.
 */
function pr_pedidos_web_pendientes($db_local, $id_cliente)
{
    $id_cliente = (int)$id_cliente;
    if ($id_cliente <= 0) {
        return array();
    }

    $cedula = '';
    if ($db_local) {
        try {
            if ($s = $db_local->prepare(
                'SELECT cedula FROM tab_clientes WHERE id_cliente = ?'
            )) {
                pr_ejecutar($s, 'i', array($id_cliente));
                $f = $s->get_result()->fetch_assoc();
                $s->close();
                $cedula = trim((string)($f['cedula'] ?? ''));
            }
        } catch (Exception $e) {
            $cedula = '';
        }
    }

    $conexiones = array();
    $tienda = pr_db_tienda();
    if ($tienda) {
        $conexiones[] = $tienda;
    }
    if ($db_local) {
        $conexiones[] = $db_local;
    }

    $salida = array();
    foreach ($conexiones as $db) {
        $cruces = array(array('customer_id', $id_cliente, 'i'));
        if ($cedula !== '') {
            $cruces[] = array('cedula', $cedula, 's');
        }
        foreach ($cruces as $cruce) {
            $encontrados_antes = count($salida);
            try {
                if ($s = $db->prepare(
                    'SELECT id, created, total_price, nombres
                       FROM orden
                      WHERE facturado = \'NO\' AND pendiente = \'NO\'
                        AND ' . $cruce[0] . ' = ?
                      ORDER BY id DESC'
                )) {
                    pr_ejecutar($s, $cruce[2], array($cruce[1]));
                    $r = $s->get_result();
                    while ($f = $r->fetch_assoc()) {
                        $oid = (int)$f['id'];
                        $salida[$oid] = array(
                            'id'      => $oid,
                            'fecha'   => (string)$f['created'],
                            'total'   => (float)$f['total_price'],
                            'nombres' => (string)$f['nombres'],
                        );
                    }
                    $s->close();
                }
            } catch (Exception $e) {
                /* una tabla que no existe no debe tumbar la pagina */
            }
            /* si `customer_id` ya dio resultado no hace falta cruzar por cedula */
            if (count($salida) > $encontrados_antes) {
                break;
            }
        }
    }

    $salida = array_values($salida);
    usort($salida, function ($a, $b) {
        return $b['id'] <=> $a['id'];
    });
    return $salida;
}

/**
 * Marca un pedido web como facturado (`orden.facturado = 'SI'`).
 * Se intenta en la BD de la tienda y en la local.
 * Devuelve array('ok' => bool, 'filas' => int, 'error' => string).
 */
function pr_marcar_orden_facturada($db_local, $order_id)
{
    $res = array('ok' => false, 'filas' => 0, 'error' => '');
    $order_id = (int)$order_id;
    if ($order_id <= 0) {
        $res['error'] = 'pedido web invalido';
        return $res;
    }

    $conexiones = array();
    $tienda = pr_db_tienda();
    if ($tienda) {
        $conexiones[] = $tienda;
    }
    if ($db_local) {
        $conexiones[] = $db_local;
    }
    if (!count($conexiones)) {
        $res['error'] = 'sin conexion a la base de la tienda';
        return $res;
    }

    $errores = array();
    foreach ($conexiones as $db) {
        try {
            if ($s = $db->prepare(
                'UPDATE orden SET facturado = \'SI\' WHERE id = ?'
            )) {
                pr_ejecutar($s, 'i', array($order_id));
                if ($s->affected_rows > 0) {
                    $res['filas'] += (int)$s->affected_rows;
                }
                $res['ok'] = true;
                $s->close();
            } else {
                $errores[] = $db->error;
            }
        } catch (Exception $e) {
            $errores[] = $e->getMessage();
        }
    }

    if (!$res['ok'] && count($errores)) {
        $res['error'] = implode('; ', $errores);
    } elseif ($res['ok'] && $res['filas'] === 0) {
        /* ya estaba en 'SI' (afectadas = 0): no es un error */
        $res['error'] = 'el pedido ya estaba marcado como facturado';
    }
    return $res;
}

/**
 * Back orders (tab_backorder_pendiente) de un cliente que siguen PENDIENTES.
 * Devuelve array con id, fecha, total, renglones y factura de origen.
 */
function pr_backorders_cliente($db, $id_cliente)
{
    $id_cliente = (int)$id_cliente;
    if ($id_cliente <= 0 || !$db) {
        return array();
    }
    $salida = array();
    try {
        if ($s = $db->prepare(
            'SELECT b.id_backorder, b.fecha_reg, b.total_desc, b.nombres,
                    b.nro_factura_origen, b.observacion,
                    (SELECT COUNT(*) FROM tab_backorder_pendiente_reng r
                      WHERE r.id_backorder = b.id_backorder) AS renglones
               FROM tab_backorder_pendiente b
              WHERE b.id_cliente = ? AND b.estado = "PENDIENTE"
              ORDER BY b.id_backorder DESC'
        )) {
            pr_ejecutar($s, 'i', array($id_cliente));
            $r = $s->get_result();
            while ($f = $r->fetch_assoc()) {
                $salida[] = array(
                    'id'                => (int)$f['id_backorder'],
                    'fecha'             => (string)$f['fecha_reg'],
                    'total'             => (float)$f['total_desc'],
                    'renglones'         => (int)$f['renglones'],
                    'nro_factura_origen'=> (int)$f['nro_factura_origen'],
                    'nombres'           => (string)$f['nombres'],
                    'observacion'       => (string)$f['observacion'],
                );
            }
            $s->close();
        }
    } catch (Exception $e) {
        /* la tabla se crea en la primera factura con back order */
        $salida = array();
    }
    return $salida;
}

/* ------------------------------------------------------------------ */
/* 10) LECTURA DE LA FOTO DEL PEDIDO (IA / DeepSeek)                   */
/* ------------------------------------------------------------------ */
/**
 * Clave de la API. Vive en api_deepseek.json (raiz del proyecto):
 * puede ser un string pelado ("240af...") o un JSON con api_key/key/token.
 */
function pr_clave_api_foto()
{
    $ruta = __DIR__ . '/../api_deepseek.json';
    if (!is_file($ruta)) {
        throw new Exception("No existe api_deepseek.json (clave de la API).");
    }
    $crudo = trim((string)file_get_contents($ruta));
    if ($crudo === '') {
        throw new Exception("api_deepseek.json esta vacio.");
    }
    $datos = json_decode($crudo, true);
    if (is_array($datos)) {
        foreach (array('api_key', 'key', 'token', 'apiKey', 'secret') as $c) {
            if (!empty($datos[$c]) && is_string($datos[$c])) {
                return trim($datos[$c]);
            }
        }
        throw new Exception("api_deepseek.json no tiene api_key/key/token.");
    }
    /* string pelado: se quitan comillas y saltos de linea */
    $crudo = trim($crudo, " \t\n\r\0\x0B\"'");
    if ($crudo === '') {
        throw new Exception("api_deepseek.json no tiene una clave valida.");
    }
    return $crudo;
}

/**
 * Endpoint de chat/completions. Por defecto el de DeepSeek; se puede
 * cambiar con "base_url" en api_deepseek.json (servidor proxy propio).
 */
function pr_api_foto_url()
{
    $por_defecto = 'https://api.deepseek.com/chat/completions';
    $ruta = __DIR__ . '/../api_deepseek.json';
    if (!is_file($ruta)) {
        return $por_defecto;
    }
    $datos = json_decode((string)file_get_contents($ruta), true);
    if (!is_array($datos)) {
        return $por_defecto;
    }
    foreach (array('base_url', 'api_url', 'endpoint', 'url') as $c) {
        if (!empty($datos[$c]) && is_string($datos[$c])
            && preg_match('#^https?://#i', trim($datos[$c]))) {
            return rtrim(trim($datos[$c]), '/');
        }
    }
    return $por_defecto;
}

/**
 * Lee una FOTO de un pedido (manuscrita o impresa) con la IA de DeepSeek
 * y devuelve el listado en texto, una linea por producto:
 *
 *   CODIGO CANTIDAD
 *   ML3807 12
 *
 * Va en dos pasadas: la PRIMERA sin razonamiento (rapida, ~3 segundos) y,
 * solo si el resultado no se entiende como pedido, una SEGUNDA con
 * razonamiento (lenta pero mas precisa). Asi no se arriesga el resultado.
 *
 * @param string       $ruta_foto ruta absoluta de la imagen (jpg/png/webp/gif)
 * @param mysqli|null  $mysqli    si se pasa, se controla que los codigos existan
 * @return string listado en texto
 */
function pr_leer_foto_pedido($ruta_foto, $mysqli = null)
{
    $ruta_foto = (string)$ruta_foto;
    if ($ruta_foto === '' || !is_file($ruta_foto)) {
        throw new Exception('No se recibio ninguna foto del pedido.');
    }

    $tam = filesize($ruta_foto);
    if ($tam > 30 * 1024 * 1024) {
        throw new Exception('La foto pesa mas de 30 MB: reduzca el tamano.');
    }

    $mime = 'image/jpeg';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $m = finfo_file($finfo, $ruta_foto);
            if ($m) {
                $mime = (string)$m;
            }
            finfo_close($finfo);
        }
    }
    $permitidos = array('image/jpeg', 'image/png', 'image/webp', 'image/gif');
    if (!in_array($mime, $permitidos, true)) {
        throw new Exception('El archivo no es una imagen (jpeg, png, webp o gif).');
    }

    $base64 = base64_encode((string)file_get_contents($ruta_foto));

    $sistema = 'Eres un asistente que transcribe pedidos de repuestos tomados en foto. '
        . 'Devuelve SOLO el listado del pedido, UN PRODUCTO POR LINEA y en el formato exacto: '
        . 'CODIGOCANTIDAD separados por un espacio (ejemplo: ML3807 12). '
        . 'No agregues titulos, explicaciones, viñetas, signos $ ni palabras como "cantidad". '
        . 'Distingue con cuidado S de 5, B de 8, O de 0, I/L de 1, Z de 2, G de 6 '
        . 'y T de 7: son errores frecuentes en repuestos (ej. 2S653B438AB NO es 256538438AB). '
        . 'Si un codigo es ilegible, escribe lo que alcanzes a leer. '
        . 'Si en la foto hay varias hojas o secciones, transcribe todas las lineas.';

    $usuario = 'Transcribe el pedido de esta imagen:';

    $clave = pr_clave_api_foto();

    /* deepseek-flash "razona" antes de responder (reasoning): eso puede tardar
       de 4 a 70 segundos o gastarse los tokens (finish_reason "length" y
       content VACIO). Por eso:
         pasada 0 -> SIN razonamiento (rapida, ~3 segundos)
         pasada 1 -> con razonamiento, SOLO si la rapida no salio bien
       y se conserva el mejor texto de las dos pasadas. */
    $mejor        = '';
    $mejor_puntos = -1;
    $motivo       = '';

    for ($pasada = 0; $pasada < 2; $pasada++) {
        $sin_pensar = ($pasada === 0);
        $texto      = '';
        $rechazado  = false;

        // con un texto en mano ya no hace falta pedir mas tokens
        $presupuestos = ($mejor === '') ? array(8000, 20000) : array(8000);

        foreach ($presupuestos as $max_tokens) {
            $datos = array(
                'model'  => 'deepseek-flash',
                'messages' => array(
                    array('role' => 'system', 'content' => $sistema),
                    array('role' => 'user', 'content' => array(
                        array('type' => 'text', 'text' => $usuario),
                        array('type' => 'image_url', 'image_url' => array(
                            'url' => 'data:' . $mime . ';base64,' . $base64,
                        )),
                    )),
                ),
                'max_tokens'  => $max_tokens,
                'temperature' => 0,
            );
            if ($sin_pensar) {
                $datos['thinking'] = array('type' => 'disabled');
            }
            $payload = json_encode($datos, JSON_UNESCAPED_UNICODE);

            $ch = curl_init(pr_api_foto_url());
            curl_setopt_array($ch, array(
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $payload,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 180,
                CURLOPT_CONNECTTIMEOUT => 20,
                CURLOPT_HTTPHEADER     => array(
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $clave,
                ),
            ));
            $respuesta = curl_exec($ch);
            $error     = curl_error($ch);
            $codigo    = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($respuesta === false) {
                throw new Exception('No se pudo contactar la API de IA: ' . $error);
            }
            $json = json_decode((string)$respuesta, true);
            if ($codigo !== 200) {
                $msg = '';
                if (is_array($json)) {
                    $msg = (string)($json['error']['message'] ?? (string)respuesta_o_vacio($json));
                }
                if ($msg === '') {
                    $msg = substr((string)$respuesta, 0, 300);
                }
                if ($codigo === 401) {
                    throw new Exception("La clave de api_deepseek.json no es valida (401).\n"
                        . "Genere una nueva en https://platform.deepseek.com y peguela en el archivo.\n\n"
                        . $msg);
                }
                if ($sin_pensar) {
                    // el proveedor no acepto "thinking": se sigue con la pasada normal
                    $rechazado = true;
                    break;
                }
                throw new Exception('La API de IA respondio ' . $codigo . ': ' . $msg);
            }

            $texto = (string)($json['choices'][0]['message']['content'] ?? '');
            if (trim($texto) !== '') {
                break;
            }
            if ((string)($json['choices'][0]['finish_reason'] ?? '') === 'length') {
                $motivo = 'se quedo sin tokens (pensando demasiado)';
                continue;   // repite con mas presupuesto
            }
            break;          // otra cosa: no insiste
        }

        if ($rechazado || trim($texto) === '') {
            continue;       // esta pasada no sirvio: sigue con la siguiente
        }

        $puntos = pr_puntos_texto_pedido($mysqli, $texto);
        if ($puntos > $mejor_puntos) {
            $mejor_puntos = $puntos;
            $mejor        = $texto;
        }
        if ($mysqli === null || pr_texto_pedido_bueno($mysqli, $texto)) {
            return pr_limpiar_texto_pedido($texto);
        }
        // salio rapida pero con codigos raros: se repite pensando
    }

    if (trim($mejor) !== '') {
        return pr_limpiar_texto_pedido($mejor);
    }

    throw new Exception('La IA no devolvio texto'
        . ($motivo !== '' ? ': ' . $motivo : '')
        . '. Reintente o use una foto mas clara.');
}

/**
 * ¿El texto que devolvio la IA se entiende como un pedido?
 *  - tiene al menos un producto
 *  - todos los codigos existen en tab_productos
 *  - ninguna linea con letras Y digitos quedo ignorada ("B11001 1BOLS")
 */
function pr_texto_pedido_bueno($mysqli, $texto)
{
    if (!($mysqli instanceof mysqli)) {
        return true;
    }
    $p = pr_parsear_pedido($texto, $mysqli);
    if (count($p['items']) === 0) {
        return false;
    }
    foreach ($p['items'] as $it) {
        if (!pr_existe_producto($mysqli, $it['codigo'])) {
            return false;
        }
    }
    foreach ($p['ignoradas'] as $l) {
        if (preg_match('/[A-Za-z]/', $l) && preg_match('/\d/', $l)) {
            return false;
        }
    }
    return true;
}

/**
 * Puntuacion de un texto para elegir el MEJOR de los dos intentos:
 * +10 por cada producto que exista, -5 por cada linea rara ignorada.
 */
function pr_puntos_texto_pedido($mysqli, $texto)
{
    if (!($mysqli instanceof mysqli)) {
        return 0;
    }
    $p     = pr_parsear_pedido($texto, $mysqli);
    $puntos = 0;
    foreach ($p['items'] as $it) {
        $puntos += pr_existe_producto($mysqli, $it['codigo']) ? 10 : -5;
    }
    foreach ($p['ignoradas'] as $l) {
        if (preg_match('/[A-Za-z]/', $l) && preg_match('/\d/', $l)) {
            $puntos -= 5;
        }
    }
    return $puntos;
}

function pr_limpiar_texto_pedido($texto)
{
    $texto = (string)$texto;
    $texto = preg_replace('/^```[a-z]*\s*/mi', '', $texto);
    $texto = preg_replace('/\s*```$/mi', '', $texto);
    $texto = str_replace("\r\n", "\n", $texto);
    return trim($texto);
}

/* mensaje auxiliar de error de la API */
function respuesta_o_vacio($json)
{
    return (string)($json['message'] ?? '');
}

/* Reglas de empaque (cajas completas): viven en logica/empaque_lib.php
   para poder usarlas tambien en los reportes de factura. */
require_once(__DIR__ . '/empaque_lib.php');
