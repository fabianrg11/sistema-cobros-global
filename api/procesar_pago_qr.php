<?php
/**
 * API para procesar pagos mediante escaneo de QR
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
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] !== 'cobrador') {
    echo json_encode([
        'exito' => false,
        'mensaje' => 'No autorizado',
        'codigo' => 401
    ]);
    exit;
}

// Incluir controladores y helpers necesarios
require_once '../app/controllers/PagoController.php';
require_once '../app/helpers/qr_helper.php';

// Obtener datos JSON del cuerpo de la solicitud
$datos = json_decode(file_get_contents('php://input'), true);

// Verificar datos requeridos
if (!isset($datos['qr_content']) || empty($datos['qr_content']) ||
    !isset($datos['cobrador_id']) || empty($datos['cobrador_id']) ||
    !isset($datos['monto']) || empty($datos['monto'])) {
    
    echo json_encode([
        'exito' => false,
        'mensaje' => 'Faltan datos requeridos',
        'codigo' => 400
    ]);
    exit;
}

// Instanciar controlador de pagos
$pago_controller = new PagoController();

// Preparar datos para el procesamiento
$qr_content = $datos['qr_content'];
$cobrador_id = $datos['cobrador_id'];
$monto = floatval($datos['monto']);
$metodo_pago = $datos['metodo_pago'] ?? 'efectivo';
$codigo_transaccion = $datos['codigo_transaccion'] ?? null;

// Datos de ubicación
$ubicacion = null;
if (isset($datos['latitud']) && isset($datos['longitud'])) {
    $ubicacion = [
        'latitud' => $datos['latitud'],
        'longitud' => $datos['longitud']
    ];
}

// Verificar que el cobrador sea el mismo que está autenticado
if ($cobrador_id != $_SESSION['usuario_id']) {
    echo json_encode([
        'exito' => false,
        'mensaje' => 'No autorizado para procesar pagos como este cobrador',
        'codigo' => 403
    ]);
    exit;
}

// Procesar el pago
try {
    // Procesar mediante el controlador
    $resultado = $pago_controller->procesarPagoQR(
        $qr_content,
        $cobrador_id,
        $monto,
        $metodo_pago,
        $ubicacion
    );
    
    // Si hay código de transacción, actualizarlo
    if ($metodo_pago === 'transferencia' && $codigo_transaccion && $resultado['exito']) {
        // Obtener el modelo de pago e ID del pago procesado
        $pago_model = new Pago();
        $pago_id = $resultado['pago']['id'];
        
        // Actualizar código de transacción
        $pago_model->actualizarCodigoTransaccion($pago_id, $codigo_transaccion);
    }
    
    // Agregar código de respuesta para la API
    $resultado['codigo'] = $resultado['exito'] ? 200 : 400;
    
    // Enviar respuesta
    echo json_encode($resultado);
    
} catch (Exception $e) {
    // Registrar error
    error_log("Error al procesar pago QR: " . $e->getMessage());
    
    // Responder con error
    echo json_encode([
        'exito' => false,
        'mensaje' => 'Error al procesar el pago: ' . $e->getMessage(),
        'codigo' => 500
    ]);
    exit;
}
