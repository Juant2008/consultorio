<?php
// includes/comisiones_sync.php
// Mantiene IDÉNTICAS las tablas tab_facturas y tab_facturas_reng cuando un
// reporte hace UPDATE en la BD local. Se engancha en coneccion/conexion.php,
// así que cubre tanto los reportes actuales como los futuros.
// Si el remoto falla, rr_ejecutar_remoto() encola la sentencia para reintentarla.
//
// NO se replican aquí whatsapp_notificado / whatsapp_mora: son del notificador
// y una replicación local->remoto podría bajar un SI a NO (está prohibido).

function cs_columnas_sincronizadas() {
    return array(
        'tab_facturas' => array(
            'comision', 'comision_2', 'comision_8',
            'comision_pagada', 'comision_2_pagada', 'comision_8_pagada',
            'comision_cliente_nuevo', 'comision_cliente_nuevo_pagada',
            'comision_por_despacho',
            'comision_transporte', 'comision_transporte_pagada',
            'direcciongoogle', 'zona', 'apellidos', 'id_vendedor', 'nombre', 'vendedor',
            // Los reportes refrescan estos datos del cliente en la factura.
            // Sin ellos en la lista, local y remoto se quedan con teléfonos
            // distintos cuando se edita un cliente (caso facturas 1764 y 5862).
            'nombres', 'direccion', 'telefono', 'celular',
        ),
        'tab_facturas_reng' => array(
            'volumen', 'volumen_total', 'peso', 'peso_total',
            'tipo', 'ubicacion', 'id_cliente', 'fecha_reg',
        ),
        // Stock de productos: actualizaciones locales (órdenes de compra,
        // fabricación, tránsito, ajustes) deben reflejarse en remoto.
        'tab_productos' => array(
            'cantidad_fabricando', 'cantidad_transito',
            'cantidad_existencia', 'cantidad_existencia_almacen',
        ),
    );
}

// Detecta UPDATE sobre alguna de las tablas espejo que modifique columnas
// desnormalizadas (comisiones, mapa del cliente, volumen/peso de renglones).
function cs_update_que_replicar($sql) {
    $sql = (string)$sql;
    if (!preg_match('/^\s*(?:(?:--[^\r\n]*|#[^\r\n]*|\/\*.*?\*\/)\s*)*UPDATE\b/is', $sql)) {
        return null;
    }
    // Solo la cláusula SET, para no confundir columnas del WHERE.
    if (!preg_match('/\bSET\b(.*?)(?:\bWHERE\b|\bORDER\s+BY\b|\bLIMIT\b|$)/is', $sql, $m)) {
        return null;
    }
    $set = $m[1];
    foreach (cs_columnas_sincronizadas() as $tabla => $columnas) {
        if (!preg_match('/\b' . preg_quote($tabla, '/') . '\b/i', $sql)) continue;
        $encontradas = array();
        foreach ($columnas as $col) {
            if (preg_match('/(?:\.|^|[\s,])`?' . preg_quote($col, '/') . '`?\s*=/i', $set)) {
                $encontradas[] = $col;
            }
        }
        if ($encontradas) {
            return array('tabla' => $tabla, 'columnas' => $encontradas);
        }
    }
    return null;
}

function cs_es_recalculo_comisiones($sql) {
    return cs_update_que_replicar($sql) !== null;
}

// El hosting corre MySQL en Linux: los alias son sensibles a mayúsculas.
// Local (Windows) acepta "AS C ... c.columna", remoto no. Se unifica la
// capitalización de cada alias con la usada en su declaración.
function cs_normalizar_alias($sql) {
    $reservadas = array('set', 'where', 'inner', 'left', 'right', 'outer', 'join', 'on', 'order', 'group', 'limit', 'having', 'as', 'using');
    if (!preg_match_all('/\b(?:UPDATE|FROM|JOIN)\s+`?[A-Za-z_][A-Za-z0-9_]*`?\s+(?:AS\s+)?([A-Za-z_][A-Za-z0-9_]*)/i', $sql, $m)) {
        return $sql;
    }
    foreach ($m[1] as $alias) {
        if (in_array(strtolower($alias), $reservadas, true)) continue;
        $sql = preg_replace('/\b' . preg_quote($alias, '/') . '\s*\.\s*([A-Za-z_][A-Za-z0-9_]*)/i', $alias . '.$1', $sql);
    }
    return $sql;
}

// MySQL 5.7 del hosting rechaza "UPDATE tab_facturas ... WHERE fecha_reg =
// (SELECT MIN(fecha_reg) FROM tab_facturas ...)" (error 1093). Se reescribe
// como JOIN con tabla derivada, equivalente y sí aceptado allí.
function cs_sql_para_remoto($sql) {
    $sql = cs_normalizar_alias((string)$sql);
    // MySQL 5.7 no permite ORDER BY en UPDATE con JOIN (error 1221).
    // El orden no afecta el resultado de la actualización, se omite.
    $sql = preg_replace('/\s+ORDER\s+BY\s+[^;]+$/i', '', $sql);
    $patron = '/^\s*UPDATE\s+tab_facturas\s+a\s+SET\s+a\.([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(.+?)\s+WHERE\s+fecha_reg\s*=\s*\(\s*SELECT\s+MIN\(fecha_reg\)\s+FROM\s+tab_facturas\s+b\s+WHERE\s+a\.([A-Za-z_][A-Za-z0-9_]*)\s*=\s*b\.\3\s*\)\s*$/is';
    if (!preg_match($patron, $sql, $m)) {
        return $sql;
    }
    $campo = $m[3];
    return 'UPDATE tab_facturas a '
        . 'JOIN (SELECT ' . $campo . ', MIN(fecha_reg) AS fecha_min FROM tab_facturas GROUP BY ' . $campo . ') b '
        . 'ON a.' . $campo . ' = b.' . $campo . ' AND a.fecha_reg = b.fecha_min '
        . 'SET a.' . $m[1] . ' = ' . trim($m[2]);
}

function cs_replicar_recalculo_comisiones($sql, $params = array(), $origen = '') {
    if (!cs_es_recalculo_comisiones($sql)) {
        return false;
    }
    if (!function_exists('rr_ejecutar_remoto')) {
        require_once __DIR__ . '/remote_retry.php';
    }
    if ($origen === '') {
        $origen = basename((string)($_SERVER['SCRIPT_NAME'] ?? 'cli'));
    }
    return rr_ejecutar_remoto(cs_sql_para_remoto($sql), $params, 'sync UPDATE (' . $origen . ')');
}

function cs_valores_iguales($a, $b) {
    $a = (string)$a;
    $b = (string)$b;
    if ($a === $b) return true;
    // mysqli devuelve decimales como "277.740" y PDO como "277.74": numéricamente son iguales.
    if (is_numeric($a) && is_numeric($b)) return (float)$a == (float)$b;
    return false;
}

// ---------------------------------------------------------------------------
// Alineación final de una factura recién creada.
// Copia al remoto las columnas que difieran de la fila local (cabecera y
// renglones). Los campos de WhatsApp se tratan aparte: si cualquier BD tiene
// SI, se pone SI en ambas; nunca se baja SI a NO.
// Devuelve el número de columnas corregidas.
// ---------------------------------------------------------------------------
function cs_alinear_factura_remoto($nro_factura, $mysqli_local) {
    try {
        return cs_alinear_factura_remoto_interno($nro_factura, $mysqli_local);
    } catch (Throwable $e) {
        error_log('alineación remota fallida (la factura ya quedó en local): ' . $e->getMessage());
        return 0;
    }
}

function cs_alinear_factura_remoto_interno($nro_factura, $mysqli_local) {
    $nro_factura = (int)$nro_factura;
    if (!$nro_factura || !($mysqli_local instanceof mysqli)) return 0;
    if (!function_exists('rr_ejecutar_remoto')) {
        require_once __DIR__ . '/remote_retry.php';
    }
    $remoto = rr_remoto();
    $arregladas = 0;

    $ql = $mysqli_local->query("SELECT * FROM tab_facturas WHERE nro_factura = $nro_factura LIMIT 1");
    $local = ($ql instanceof mysqli_result) ? $ql->fetch_assoc() : null;
    if (!$local) return 0;
    $qr = $remoto->query("SELECT * FROM tab_facturas WHERE nro_factura = $nro_factura LIMIT 1");
    $remoto_row = $qr->fetch(PDO::FETCH_ASSOC);
    if (!$remoto_row) return 0; // aún no llegó: la cola de reintentos la insertará

    // Campos normales: se copia el valor LOCAL al REMOTO.
    $sets = array();
    $vals = array();
    foreach ($local as $col => $valor) {
        if (in_array($col, array('whatsapp_notificado', 'whatsapp_mora'), true)) continue;
        if (!array_key_exists($col, $remoto_row)) continue;
        if (cs_valores_iguales($valor, $remoto_row[$col])) continue;
        $sets[] = '`' . $col . '` = ?';
        $vals[] = $valor;
    }
    if ($sets) {
        $sql = 'UPDATE tab_facturas SET ' . implode(', ', $sets) . ' WHERE nro_factura = ?';
        $vals[] = $nro_factura;
        if (rr_ejecutar_remoto($sql, $vals, 'alineación factura ' . $nro_factura)) {
            $arregladas += count($sets);
        }
    }

    // WhatsApp: SI gana sobre NO en ambas BD.
    foreach (array('whatsapp_notificado', 'whatsapp_mora') as $campo) {
        $lv = isset($local[$campo]) ? (string)$local[$campo] : '';
        $rv = isset($remoto_row[$campo]) ? (string)$remoto_row[$campo] : '';
        if ($lv === 'SI' && $rv !== 'SI') {
            if (rr_ejecutar_remoto("UPDATE tab_facturas SET $campo = 'SI' WHERE nro_factura = ?", array($nro_factura), 'alineación ' . $campo . ' ' . $nro_factura)) $arregladas++;
        } elseif ($rv === 'SI' && $lv !== 'SI') {
            @$mysqli_local->query("UPDATE tab_facturas SET $campo = 'SI' WHERE nro_factura = $nro_factura");
            $arregladas++;
        }
    }

    // Renglones: se comparan por el id_factura real de la fila local (la
    // numeración de factura y la llave interna no siempre coinciden) y se
    // corrige el remoto por su PK.
    $id_factura_local = isset($local['id_factura']) ? (int)$local['id_factura'] : $nro_factura;
    $qlr = $mysqli_local->query("SELECT * FROM tab_facturas_reng WHERE id_factura = $id_factura_local ORDER BY nro_reglon, id_fact_reng");
    $rr_ = $remoto->query("SELECT * FROM tab_facturas_reng WHERE id_factura = $id_factura_local ORDER BY nro_reglon, id_fact_reng");
    $filas_local = ($qlr instanceof mysqli_result) ? $qlr->fetch_all(MYSQLI_ASSOC) : array();
    $filas_remoto = $rr_ ? $rr_->fetchAll(PDO::FETCH_ASSOC) : array();
    foreach ($filas_local as $i => $fila) {
        if (!isset($filas_remoto[$i])) break;
        $otra = $filas_remoto[$i];
        $sets = array();
        $vals = array();
        foreach ($fila as $col => $valor) {
            if ($col === 'id_fact_reng' || !array_key_exists($col, $otra)) continue;
            if (cs_valores_iguales($valor, $otra[$col])) continue;
            $sets[] = '`' . $col . '` = ?';
            $vals[] = $valor;
        }
        if ($sets) {
            $sql = 'UPDATE tab_facturas_reng SET ' . implode(', ', $sets) . ' WHERE id_fact_reng = ?';
            $vals[] = $otra['id_fact_reng'];
            if (rr_ejecutar_remoto($sql, $vals, 'alineación reng ' . $nro_factura . '#' . ($i + 1))) {
                $arregladas += count($sets);
            }
        }
    }
    return $arregladas;
}

if (!class_exists('ComisionesSyncStatement', false)) {
    class ComisionesSyncStatement extends PDOStatement
    {
        public function execute(?array $params = null): bool
        {
            $ok = parent::execute($params);
            if ($ok) {
                cs_replicar_recalculo_comisiones($this->queryString, (array)$params);
            }
            return $ok;
        }
    }
}

if (!class_exists('ComisionesSyncPDO', false)) {
    class ComisionesSyncPDO extends PDO
    {
        public function __construct(string $dsn, ?string $username = null, ?string $password = null, ?array $options = null)
        {
            parent::__construct($dsn, $username, $password, $options);
            $this->setAttribute(PDO::ATTR_STATEMENT_CLASS, array('ComisionesSyncStatement'));
        }

        public function query(string $statement, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
        {
            if ($fetchMode === null) {
                $resultado = parent::query($statement);
            } else {
                $resultado = parent::query($statement, $fetchMode, ...$fetchModeArgs);
            }
            if ($resultado !== false) {
                cs_replicar_recalculo_comisiones($statement);
            }
            return $resultado;
        }
    }
}

// Las páginas del panel (facturas.php, panel.php) crean la conexión mysqli
// directamente en conexion_master.php y no pasan por ComisionesSyncPDO. Esta
// subclase hace que TODOS sus UPDATE replicate automáticamente, sin depender
// de que cada página recuerde llamar a cs_replicar_recalculo_comisiones().
if (!class_exists('ComisionesSyncMySQLi', false)) {
    class ComisionesSyncMySQLi extends mysqli
    {
        public function query(string $query, int $result_mode = MYSQLI_STORE_RESULT): mysqli_result|bool
        {
            $resultado = parent::query($query, $result_mode);
            if ($resultado !== false) {
                cs_replicar_recalculo_comisiones($query, array(), 'mysqli');
            }
            return $resultado;
        }
    }
}
