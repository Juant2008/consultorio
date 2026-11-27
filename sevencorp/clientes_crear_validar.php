<?php  
sleep(1);
require("coneccion/connection.php");
// La BD venezon local es la fuente de verdad. Capturar su conexión ANTES de que
// los includes de panimport sobrescriban $mysqli.
$mysqli_local_vz = $mysqli;
// Las columnas de tab_clientes son utf8mb3/latin1 en AMBAS BD; mantener el
// charset utf8 de la conexión para no provocar error 1366 con caracteres de 4 bytes.
require_once(__DIR__ . '/includes/remote_retry.php');
date_default_timezone_set('America/Caracas');
session_start();

if (!isset($_SESSION['usuario'])){
    header("Location:error1.php");
    exit();
}

// 1. CAPTURA DE DATOS BÁSICOS
$p_id_reg = $_POST['id_registro_web'] ?? "";
$p_nac = strtoupper(substr($_POST['nac'], 0, 1));
$p_ced = $_POST['cedula'] ?? "";
$cedula_completa = $p_nac . "-" . $p_ced;

$usuario = strtoupper($_POST["usuario"]);
$clave = $_POST["clave"];
$nombres = strtoupper(utf8_encode($_POST["nombres"]));
$apellidos = strtoupper(utf8_encode($_POST["apellidos"]));
$direccion = strtoupper(utf8_encode($_POST["direccion"]));
$direcciongooglemap = $_POST["direcciongooglemap"];
$tipo = $_POST["tipo"];
$vendedor = $_POST["vendedor_nombre"];
$id_vendedor = $_POST["id_vendedor"];
$zona = $_POST["zona"];
$tarifa = $_POST["tarifa"];
$mostrar_bs = $_POST["mostrar_bs"];

// 2. CAPTURA DE CAMPOS NUEVOS Y ESPECIALES
$redsocial = strtoupper($_POST["redsocial"] ?? "");
$pagina_web = $_POST["pagina_web"] ?? ""; // URL no se pasa a mayúsculas
$especialidad = $_POST["especialidad"] ?? ""; // Mensaje largo con emojis
$marca = strtoupper($_POST["marca"] ?? "");
$cliente_oficina = $_POST["cliente_oficina"] ?? "NO";

// 3. FORMATEO DE TELÉFONOS (Tu lógica funcional)
function formatearTelefono($num) {
    $limpio = preg_replace('/\D/', '', $num); 
    if (empty($limpio)) return "";
    if (substr($limpio, 0, 1) === '0') { $limpio = substr($limpio, 1); }
    if (substr($limpio, 0, 2) !== '58') { return "+58" . $limpio; }
    return "+" . $limpio;
}

$telefono = formatearTelefono($_POST['telefono']);
$celular = formatearTelefono($_POST['celular']);
$whatsapp = formatearTelefono($_POST['whatsapp']);

// 4. VALIDACIÓN DE CORREO
$correo = trim($_POST['correo']);
if (strpos($correo, '@') === false) { $correo = "SOLICITAR CORREO"; }

// Una sola fecha/hora para TODAS las bases: así local y remoto guardan el mismo valor.
$fecha_act = date('Y-m-d');
$hora_actual = date('H:i:s');
$id_usuario_cp = $_SESSION["id_usuario"];

// 5. PREPARACIÓN DE DATOS PARA INSERCIÓN (Array para facilitar el bind_param)
$d = [
    $cedula_completa, $usuario, $clave, $nombres, $apellidos, $correo, 
    $telefono, $celular, $direccion, $direcciongooglemap, $zona, 
    $tipo, $cliente_oficina, $redsocial, $pagina_web, $especialidad, 
    $whatsapp, $marca, $vendedor, $id_vendedor, $tarifa, $mostrar_bs
];

// 6. LISTA DE CONEXIONES PARA SINCRONIZACIÓN
include 'coneccion/conexion_sevencorp.php'; $db_web_seven = $mysqli_web;
include 'coneccion/conexion_panimport.php'; $db_web_pan = $mysqli;
include '../panimport/coneccion/connection.php'; $db_local_pan = $mysqli;

// LOCAL venezon es la fuente de verdad; REMOTO one4cars es el espejo.
// Panimport se mantiene por compatibilidad, pero no es tabla espejo.
$conexiones = array(
    array('con' => $mysqli_local_vz, 'nombre' => 'LOCAL venezon', 'espejo' => false),
);
if ($db_web_seven) {
    $conexiones[] = array('con' => $db_web_seven, 'nombre' => 'REMOTO one4cars', 'espejo' => true);
}
if ($db_web_pan) $conexiones[] = array('con' => $db_web_pan, 'nombre' => 'panimport web', 'espejo' => false);
if ($db_local_pan) $conexiones[] = array('con' => $db_local_pan, 'nombre' => 'panimport local', 'espejo' => false);

$hubo_pendiente = false;

// Parámetros comunes: la misma fecha/hora y el mismo texto para todas las BD.
$sqlInsertCliente = "INSERT INTO tab_clientes (
    cedula, usuario, clave, nombres, apellidos, correo, 
    telefono, celular, direccion, direcciongooglemap, zona, 
    tipo, cliente_oficina, redsocial, pagina_web, especialidad, 
    whatsapp, marca, vendedor, id_vendedor, tarifa, 
    status, activo, fecha_reg, hora_reg, mostrar_bs, visitado, logueado
) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, 'activo','SI',?,?,?,'NO','NO')";
$paramsInsertCliente = array_merge(array_slice($d, 0, 21), array($fecha_act, $hora_actual, $mostrar_bs));

if (!$db_web_seven) {
    rr_encolar($sqlInsertCliente, $paramsInsertCliente, 'alta cliente remoto ' . $cedula_completa . ' (sin conexión)');
    $hubo_pendiente = true;
}

// 7. EJECUCIÓN DE INSERCIÓN EN TODAS LAS DB
foreach ($conexiones as $dest) {
    $con = $dest['con'];
    $nombre_dest = $dest['nombre'];

    // Evitar duplicados por re-carga de página.
    $check = $con->prepare("SELECT id_cliente FROM tab_clientes WHERE cedula = ?");
    if (!$check) {
        error_log("clientes_crear_validar: fallo SELECT en $nombre_dest: " . $con->error);
        if ($dest['espejo']) {
            rr_encolar($sqlInsertCliente, $paramsInsertCliente, 'alta cliente remoto ' . $cedula_completa);
            $hubo_pendiente = true;
        }
        continue;
    }
    $check->bind_param("s", $cedula_completa);
    $check->execute();
    $check->store_result();
    $ya_existe = ($check->num_rows > 0);
    $check->close();

    if ($ya_existe) continue;

    $stmt = $con->prepare($sqlInsertCliente);
    $ok = false;
    $error_ins = 'prepare falló';
    if ($stmt) {
        // 20 textos + tarifa (int) + fecha + hora + mostrar_bs (int)
        $tipos = str_repeat('s', 20) . 'i' . 'ss' . 'i';
        $refs = array();
        foreach ($paramsInsertCliente as $k => $v) {
            $refs[$k] =& $paramsInsertCliente[$k];
        }
        array_unshift($refs, $tipos);
        call_user_func_array(array($stmt, 'bind_param'), $refs);
        $ok = $stmt->execute();
        $error_ins = $stmt->error;
        $stmt->close();
    } else {
        $error_ins = $con->error;
    }

    if (!$ok) {
        error_log("clientes_crear_validar: fallo INSERT en $nombre_dest: $error_ins");
        if ($dest['espejo']) {
            rr_encolar($sqlInsertCliente, $paramsInsertCliente, 'alta cliente remoto ' . $cedula_completa);
            $hubo_pendiente = true;
        }
    }
}

// 8. MARCAR COMO PROCESADO EN LA WEB (Si viene de un registro previo)
if (!empty($p_id_reg) && $db_web_seven) {
    $db_web_seven->query("UPDATE tab_clientes_vendedores SET pendiente = 'NO', status = '1' WHERE id_cliente = '$p_id_reg'");
}

$_SESSION['cliente_guardado'] = "si";
$_SESSION['cliente_sync_remoto'] = $hubo_pendiente ? 'pendiente' : 'ok';
echo "<script>location.href = 'buscar_clientes.php'</script>";    
?>