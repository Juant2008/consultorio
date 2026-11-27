<?php
// includes/comisiones_sync.php
// Replica al remoto los UPDATE de recálculo de comisiones que los reportes
// ejecutan en la BD local. Se engancha en coneccion/conexion.php para que
// todo reporte que use $pdo_conn quede cubierto, incluidos los futuros.
// Si el remoto falla, rr_ejecutar_remoto() encola la sentencia para reintentarla.

function cs_es_recalculo_comisiones($sql) {
    $sql = (string)$sql;
    // Permite comentarios iniciales delante del UPDATE.
    if (!preg_match('/^\s*(?:(?:--[^\r\n]*|#[^\r\n]*|\/\*.*?\*\/)\s*)*UPDATE\b/is', $sql)) {
        return false;
    }
    if (stripos($sql, 'tab_facturas') === false) {
        return false;
    }
    return (bool)preg_match('/\b(?:comision_cliente_nuevo|comision_por_despacho|comision_transporte_pagada)\b/i', $sql);
}

// MySQL 5.7 del hosting rechaza "UPDATE tab_facturas ... WHERE fecha_reg =
// (SELECT MIN(fecha_reg) FROM tab_facturas ...)" (error 1093). Se reescribe
// como JOIN con tabla derivada, que es equivalente y sí se acepta allí.
function cs_sql_para_remoto($sql) {
    $sql = (string)$sql;
    $patron = '/^\s*UPDATE\s+tab_facturas\s+a\s+SET\s+a\.(comision_cliente_nuevo|comision_por_despacho)\s*=\s*(.+?)\s+WHERE\s+fecha_reg\s*=\s*\(\s*SELECT\s+MIN\(fecha_reg\)\s+FROM\s+tab_facturas\s+b\s+WHERE\s+a\.([A-Za-z_][A-Za-z0-9_]*)\s*=\s*b\.\3\s*\)\s*$/is';
    if (!preg_match($patron, $sql, $m)) {
        return $sql;
    }
    $campo = $m[3];
    return 'UPDATE tab_facturas a '
        . 'JOIN (SELECT ' . $campo . ', MIN(fecha_reg) AS fecha_min FROM tab_facturas GROUP BY ' . $campo . ') b '
        . 'ON a.' . $campo . ' = b.' . $campo . ' AND a.fecha_reg = b.fecha_min '
        . 'SET a.' . $m[1] . ' = ' . trim($m[2]);
}

function cs_replicar_recalculo_comisiones($sql, $origen = '') {
    if (!cs_es_recalculo_comisiones($sql)) {
        return false;
    }
    if (!function_exists('rr_ejecutar_remoto')) {
        require_once __DIR__ . '/remote_retry.php';
    }
    if ($origen === '') {
        $origen = basename((string)($_SERVER['SCRIPT_NAME'] ?? 'cli'));
    }
    return rr_ejecutar_remoto(cs_sql_para_remoto($sql), array(), 'recalculo comisiones (' . $origen . ')');
}

if (!class_exists('ComisionesSyncStatement', false)) {
    class ComisionesSyncStatement extends PDOStatement
    {
        public function execute(?array $params = null): bool
        {
            $ok = parent::execute($params);
            if ($ok) {
                cs_replicar_recalculo_comisiones($this->queryString);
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
