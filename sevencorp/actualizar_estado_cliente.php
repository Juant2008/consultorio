<?php
// logica/actualizar_estado_cliente.php
header('Content-Type: application/json');

require_once(__DIR__ . '/includes/remote_retry.php');

try {
    // 1. Cargar conexión local
    require_once(__DIR__ . '/coneccion/conexion.php');
    $pdo_local = $pdo_conn; // Guardamos la conexión local en una variable única
    unset($pdo_conn);
    $pdo_local->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo_local->exec('SET NAMES utf8mb4');

    // 2. Cargar conexión remota (solo para lectura/verificación; las escrituras
    //    pasan por la cola de reintentos si el hosting no responde).
    require_once(__DIR__ . '/coneccion/conexion2.php');
    $pdo_remoto = $pdo_conn;
    unset($pdo_conn);
    $pdo_remoto->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo_remoto->exec('SET NAMES utf8mb4');

    $response = array('success' => false, 'message' => '', 'remote' => 'no');

    if (isset($_POST['id_cliente']) && isset($_POST['activo'])) {
        $id_cliente = intval($_POST['id_cliente']);
        $activo = ($_POST['activo'] === 'NO') ? 'NO' : 'SI';

        // Local siempre se escribe primero: es la fuente de verdad.
        $stmt1 = $pdo_local->prepare("UPDATE tab_clientes SET activo = ? WHERE id_cliente = ?");
        $stmt1->execute(array($activo, $id_cliente));

        $sqlRemoto = "UPDATE tab_clientes SET activo = ? WHERE id_cliente = ?";
        $okRemoto = rr_ejecutar_remoto($sqlRemoto, array($activo, $id_cliente), 'cliente ' . $id_cliente . ' activo');

        $response['success'] = true;
        $response['remote'] = $okRemoto ? 'ok' : 'pendiente';
        $response['message'] = $okRemoto
            ? 'Estado actualizado en ambos servidores.'
            : 'Estado actualizado en local; el remoto quedó pendiente de reintento.';
    } else {
        $response['message'] = 'Datos incompletos.';
    }
} catch (Exception $e) {
    $response = array(
        'success' => false,
        'message' => 'Error al actualizar: ' . $e->getMessage(),
        'remote'  => 'no',
    );
}

echo json_encode($response);
