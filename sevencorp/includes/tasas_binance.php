<?php
/**
 * Cotización de Binance para COMPRA de USDT pagando por Banesco.
 *
 * La API devuelve:
 *   - "binance"       => tasa de compra (la que se usa para cobrar)
 *   - "binance_venta" => tasa de venta (NO se usa para cobrar)
 *   - "bcv"           => tasa oficial BCV (NO se usa para cobrar)
 */
if (!function_exists('obtener_dolar_binance_compra')) {
    function obtener_dolar_binance_compra() {
        $cache_key      = 'dolar_binance_compra';
        $cache_time_key = 'dolar_binance_compra_time';
        $cache_duration = 300; // 5 minutos

        if (isset($_SESSION[$cache_key], $_SESSION[$cache_time_key])
            && (time() - (int)$_SESSION[$cache_time_key] < $cache_duration)
            && (float)$_SESSION[$cache_key] > 0) {
            return (float) $_SESSION[$cache_key];
        }

        $url  = 'https://api-dollar-0f0i.onrender.com/api/dolar/ves';
        $opts = array(
            'http' => array('timeout' => 5, 'user_agent' => 'Mozilla/5.0'),
            'ssl'  => array('verify_peer' => false, 'verify_peer_name' => false),
        );

        $response = @file_get_contents($url, false, stream_context_create($opts));
        $valor    = 0.0;

        if ($response !== false) {
            $data = json_decode($response, true);
            if (is_array($data) && isset($data['binance']) && (float)$data['binance'] > 0) {
                $valor = (float)$data['binance']; // COMPRA (Banesco)
            }
        }

        // Fallback: último valor válido guardado en sesión
        if ($valor <= 0 && isset($_SESSION['dolarBinance']) && (float)$_SESSION['dolarBinance'] > 0) {
            $valor = (float)$_SESSION['dolarBinance'];
        }
        if ($valor <= 0 && isset($_SESSION[$cache_key]) && (float)$_SESSION[$cache_key] > 0) {
            $valor = (float)$_SESSION[$cache_key];
        }

        if ($valor > 0) {
            $_SESSION[$cache_key]      = $valor;
            $_SESSION[$cache_time_key] = time();
            $_SESSION['dolarBinance']  = $valor;
            $_SESSION['dolar_binance'] = $valor;
        }

        return $valor;
    }
}
