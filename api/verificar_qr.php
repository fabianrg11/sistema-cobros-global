<?php
/**
 * API para verificar códigos QR escaneados
 * Sistema de Gestión de Créditos y Cobros
 */

// Encabezados para API
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Access-Control-Allow-Headers, Content-Type, Access-Control-Allow-Methods, Authorization, X-Requested-With');

// Iniciar sesión
session_start();

// Verificar si el usuario está autenticado
if (!isset($_SESSION['usuario_id']) || ($_SESSION['usuario_rol'] !== 'cobrador' && $_SESSION['usuario_rol'] !== 'administrador')) {
    echo json_encode([
        'exito' => false,
        'mensaje' => 'No autorizado',
        'codigo' => 401
    ]);
    exit;
}

// Incluir helpers y modelos necesarios
require_once '../app/helpers/qr_helper.php';
require_once '../app/models/Cliente.php';
require_once '../app/models/Pago.php';
require_once '../app/models/Credito.php';

// Obtener datos JSON del cuerpo de la solicitud
$datos = json_decode(file_get_contents('php://input'), true);

// Verificar si se recibió el contenido del QR
if (!isset($datos['qr_content']) || empty($datos['qr_content'])) {
    echo json_encode([
        'exito' => false,
        'mensaje' => 'Contenido del QR no proporcionado',
        'codigo' => 400
    ]);
    exit;
}

// Procesar el contenido del QR
try {
    // Descifrar el contenido del QR
    $qr_content = $datos['qr_content'];
    $datos_qr = verificarQR($qr_content);
    
    if (!$datos_qr) {
        echo json_encode([
            'exito' => false,
            'mensaje' => 'Código QR inválido o corrupto',
            'codigo' => 400
        ]);
        exit;
    }
    
    // Instanciar modelos
    $cliente_model = new Cliente();
    $pago_model = new Pago();
    $credito_model = new Credito();
    
    // Obtener datos del cliente
    $cliente_id = $datos_qr['id'];
    $cliente = $cliente_model->obtenerPorId($cliente_id);
    
    if (!$cliente) {
        echo json_encode([
            'exito' => false,
            'mensaje' => 'Cliente no encontrado',
            'codigo' => 404
        ]);
        exit;
    }
    
    // Verificar si el cliente está activo
    if ($cliente['estado'] !== 'activo') {
        echo json_encode([
            'exito' => false,
            'mensaje' => 'Este cliente está ' . $cliente['estado'] . '. No se pueden procesar pagos.',
            'codigo' => 403
        ]);
        exit;
    }
    
    // Obtener el pago pendiente más antiguo del cliente
    $pago_pendiente = $pago_model->obtenerPagoPendienteMasAntiguo($cliente_id);
    
    if (!$pago_pendiente) {
        echo json_encode([
            'exito' => false,
            'mensaje' => 'No hay pagos pendientes para este cliente',
            'codigo' => 404
        ]);
        exit;
    }
    
    // Obtener datos del crédito
    $credito = $credito_model->obtenerPorId($pago_pendiente['credito_id']);
    
    if (!$credito) {
        echo json_encode([
            'exito' => false,
            'mensaje' => 'Error: No se encontró el crédito asociado',
            'codigo' => 404
        ]);
        exit;
    }
    
    // Calcular días de atraso
    $fecha_programada = new DateTime($pago_pendiente['fecha_programada']);
    $fecha_actual = new DateTime();
    $dias_atraso = $fecha_actual > $fecha_programada 
                 ? $fecha_actual->diff($fecha_programada)->days 
                 : 0;
    
    // Preparar respuesta
    echo json_encode([
        'exito' => true,
        'mensaje' => 'Código QR verificado correctamente',
        'codigo' => 200,
        'cliente' => [
            'id' => $cliente['id'],
            'nombre' => $cliente['nombre'],
            'apellido' => $cliente['apellido'],
            'direccion' => $cliente['direccion'],
            'telefono' => $cliente['telefono'],
            'zona' => $cliente['zona']
        ],
        'pago' => [
            'id' => $pago_pendiente['id'],
            'credito_id' => $pago_pendiente['credito_id'],
            'monto' => $pago_pendiente['monto'],
            'fecha_programada' => $pago_pendiente['fecha_programada'],
            'numero_cuota' => $pago_pendiente['numero_cuota'],
            'total_cuotas' => $credito['numero_cuotas'],
            'dias_atraso' => $dias_atraso
        ],
        'credito' => [
            'id' => $credito['id'],
            'monto_total' => $credito['monto_total'],
            'numero_cuotas' => $credito['numero_cuotas'],
            'valor_cuota' => $credito['valor_cuota'],
            'fecha_inicio' => $credito['fecha_inicio'],
            'fecha_fin_estimada' => $credito['fecha_fin_estimada']
        ]
    ]);
    
} catch (Exception $e) {
    // Registrar error
    error_log("Error al verificar QR: " . $e->getMessage());
    
    // Responder con error
    echo json_encode([
        'exito' => false,
        'mensaje' => 'Error al procesar el código QR: ' . $e->getMessage(),
        'codigo' => 500
    ]);
    exit;
}
