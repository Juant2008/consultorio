<?php
// modules/alerta_tablas_header.php
// Alerta del header cuando las tablas locales y remotas no coinciden.
// Incluir después de tablas_diff_estado.php cargado por los headers.

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

$td_estado = null;
if (isset($GLOBALS['tablas_diff_estado']) && is_array($GLOBALS['tablas_diff_estado'])) {
    $td_estado = $GLOBALS['tablas_diff_estado'];
} elseif (isset($_SESSION['td_datos']) && is_array($_SESSION['td_datos'])) {
    $td_estado = $_SESSION['td_datos'];
}

if (!$td_estado || empty($td_estado['estado']) || $td_estado['estado'] !== 'diff') {
    return;
}

$td_partes = array();
if (!empty($td_estado['tablas']) && is_array($td_estado['tablas'])) {
    foreach ($td_estado['tablas'] as $info) {
        if (empty($info['diff'])) continue;
        $label = htmlspecialchars(isset($info['label']) ? $info['label'] : '', ENT_QUOTES);
        $filas = isset($info['filas']) ? (int)$info['filas'] : 0;
        $td_partes[] = $label . ($filas > 0 ? ' ' . $filas : '');
    }
}
$td_detalle = $td_partes ? implode(', ', $td_partes) : 'diferencias detectadas';
$td_total   = isset($td_estado['total']) ? (int)$td_estado['total'] : 0;
$auto_repair_activo = !is_file(__DIR__ . '/auto_reparacion.disabled');
?>
<style>
/* Estilos con !important para ganar a la regla global que pone todo el texto en blanco. */
#alerta-tablas-remotas,
#alerta-tablas-remotas * {
    color: #3b2500 !important;
}
#alerta-tablas-remotas {
    background: linear-gradient(90deg, #ffd166 0%, #fff0b3 100%) !important;
    border: 1px solid #c77f00 !important;
    border-left: 5px solid #b45309 !important;
    padding: 8px 14px !important;
    font-size: 12px;
    line-height: 1.4;
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    position: relative;
    z-index: 2000;
    box-shadow: 0 2px 6px rgba(0, 0, 0, .18);
}
#alerta-tablas-remotas strong {
    background: #b45309;
    color: #fff8e1 !important;
    padding: 3px 9px;
    border-radius: 4px;
    font-size: 12px;
    letter-spacing: .2px;
    white-space: nowrap;
}
#alerta-tablas-remotas span {
    font-weight: 600;
}
#alerta-tablas-remotas .alerta-causas {
    flex-basis: 100%;
    font-size: 11px;
    font-weight: 500;
    opacity: 1;
    cursor: help;
    text-decoration: underline dotted rgba(59, 37, 0, .5);
    text-underline-offset: 2px;
}
#alerta-tablas-remotas a {
    color: #0b3d91 !important;
    background: #fff8dc;
    border: 1px solid #c77f00;
    border-radius: 5px;
    padding: 3px 9px;
    font-weight: 700;
    text-decoration: underline;
    white-space: nowrap;
}
#alerta-tablas-remotas a:hover {
    background: #fff;
    color: #06245c !important;
}
</style>
<div id="alerta-tablas-remotas" role="alert" aria-live="polite">
    <strong><i class="fas fa-exclamation-triangle me-1"></i> Tablas desincronizadas</strong>
    <span>Hay diferencias entre la BD local y la remota: <?php echo $td_detalle; ?><?php echo $td_total > 0 ? ' (' . $td_total . ' filas)' : ''; ?>.</span>
    <?php if (!empty($td_estado['causas']) && is_array($td_estado['causas'])): ?>
        <span class="alerta-causas"
              <?php if (!empty($td_estado['causas_detalle'])): ?>
              title="<?php echo htmlspecialchars(implode(' | ', $td_estado['causas_detalle']), ENT_QUOTES); ?>"
              <?php endif; ?>>
            <i class="fas fa-crosshairs me-1"></i> Causa probable:
            <?php
            $td_causas_txt = array();
            foreach ($td_estado['causas'] as $td_causa) {
                $td_causas_txt[] = htmlspecialchars((string)$td_causa, ENT_QUOTES);
            }
            echo implode(' · ', $td_causas_txt);
            ?>. <?php echo $auto_repair_activo ? 'El auto-reparador lo corrige solo.' : 'Revisar/arreglar ese programa antes de sincronizar.'; ?>
        </span>
    <?php endif; ?>
    <?php if (!$auto_repair_activo): ?>
    <a href="sincronizar_tablas_remotas.php" target="_blank"
       title="Abre el script de sincronización en una pestaña nueva">
        Correr sincronizar_tablas_remotas.php <i class="fas fa-external-link-alt"></i>
    </a>
    <?php else: ?>
        <span style="font-weight:700; color:#166534 !important;">
            <i class="fas fa-robot me-1"></i> Auto-reparador activo: se corrige solo (max. 5 min).
        </span>
    <?php endif; ?>
</div>
