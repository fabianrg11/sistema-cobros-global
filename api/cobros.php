<?php
/**
 * API de cobros para la aplicación móvil
 * Sistema de Gestión de Créditos y Cobros
 */

// Configurar headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Si es una solicitud OPTIONS, terminar aquí (para CORS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Iniciar sesión
session_start();

// Verificar si el usuario está autenticado
if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode([
        'exito' => false,
        'mensaje' => 'No autorizado',
        'codigo' => 401
    ]);
    exit;
}

// Incluir controladores y modelos necesarios
require_once '../app/controllers/PagoController.php';
require_once '../app/models/Pago.php';
require_once '../app/models/Cliente.php';

// Instanciar controladores
$pago_controller = new PagoController();

// Obtener método HTTP
$metodo = $_SERVER['REQUEST_METHOD'];

// Procesar según el método HTTP
switch ($metodo) {
    case 'GET':
        obtenerCobros();
        break;
    
    case 'POST':
        procesarCobro();
        break;
    
    default:
        http_response_code(405);
        echo json_encode([
            'exito' => false,
            'mensaje' => 'Método no permitido',
            'codigo' => 405
        ]);
        break;
}

/**
 * Obtener lista de cobros para el cobrador actual
 */
function obtenerCobros() {
    global $pago_controller;
    
    // Obtener parámetros
    $fecha = isset($_GET['fecha']) ? $_GET['fecha'] : date('Y-m-d');
    $cobrador_id = $_SESSION['usuario_id'];
    
    // Obtener cobros pendientes para hoy
    try {
        $pagos_pendientes = $pago_controller->obtenerPagosPendientesCobrador($cobrador_id, $fecha);
        
        // Responder con los datos
        echo json_encode([
            'exito' => true,
            'mensaje' => 'Cobros obtenidos correctamente',
            'fecha' => $fecha,
            'cobros' => $pagos_pendientes
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'exito' => false,
            'mensaje' => 'Error al obtener cobros: ' . $e->getMessage(),
            'codigo' => 500
        ]);
    }
}

/**
 * Procesar un cobro
 */
function procesarCobro() {
    global $pago_controller;
    
    // Obtener datos JSON del cuerpo de la solicitud
    $json = file_get_contents('php://input');
    $datos = json_decode($json, true);
    
    // Verificar datos recibidos
    if (!$json || !$datos) {
        http_response_code(400);
        echo json_encode([
            'exito' => false,
            'mensaje' => 'Datos inválidos o no proporcionados',
            'codigo' => 400
        ]);
        exit;
    }
    
    // Validar acción
    if (!isset($datos['accion'])) {
        http_response_code(400);
        echo json_encode([
            'exito' => false,
            'mensaje' => 'Acción no especificada',
            'codigo' => 400
        ]);
        exit;
    }
    
    // Procesar según la acción
    switch ($datos['accion']) {
        case 'procesar_pago':
            procesarPago($datos);
            break;
        
        case 'procesar_pago_qr':
            procesarPagoQR($datos);
            break;
        
        case 'cliente_no_encontrado':
            clienteNoEncontrado($datos);
            break;
        
        default:
            http_response_code(400);
            echo json_encode([
                'exito' => false,
                'mensaje' => 'Acción desconocida',
                'codigo' => 400
            ]);
            break;
    }
}

/**
 * Procesar pago manual
 */
function procesarPago($datos) {
    global $pago_controller;
    
    // Validar campos requeridos
    $campos_requeridos = ['pago_id', 'monto', 'metodo_pago'];
    
    foreach ($campos_requeridos as $campo) {
        if (!isset($datos[$campo]) || empty($datos[$campo])) {
            http_response_code(400);
            echo json_encode([
                'exito' => false,
                'mensaje' => 'Campo requerido no proporcionado: ' . $campo,
                'codigo' => 400
            ]);
            exit;
        }
    }
    
    // Establecer cobrador_id desde sesión
    $datos['cobrador_id'] = $_SESSION['usuario_id'];
    
    // Preparar datos de ubicación (opcional)
    $ubicacion = null;
    if (isset($datos['latitud']) && isset($datos['longitud'])) {
        $ubicacion = [
            'latitud' => $datos['latitud'],
            'longitud' => $datos['longitud']
        ];
    }
    
    // Llamar al controlador para procesar el pago
    try {
        // Esta función debería estar en el controlador de pagos
        $resultado = $pago_controller->procesarPago(
            $datos['pago_id'],
            $datos['cobrador_id'],
            $datos['monto'],
            $datos['metodo_pago'],
            $datos['codigo_transaccion'] ?? null,
            $ubicacion
        );
        
        if ($resultado['exito']) {
            echo json_encode([
                'exito' => true,
                'mensaje' => 'Pago procesado correctamente',
                'comprobante_path' => $resultado['comprobante_path'] ?? null,
                'comprobante_enviado' => $resultado['comprobante_enviado'] ?? false,
                'datos' => $resultado
            ]);
        } else {
            http_response_code(400);
            echo json_encode([
                'exito' => false,
                'mensaje' => $resultado['mensaje'],
                'codigo' => 400
            ]);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'exito' => false,
            'mensaje' => 'Error al procesar pago: ' . $e->getMessage(),
            'codigo' => 500
        ]);
    }
}

/**
 * Procesar pago mediante QR
 */
function procesarPagoQR($datos) {
    global $pago_controller;
    
    // Validar campos requeridos
    $campos_requeridos = ['qr_content', 'monto', 'metodo_pago'];
    
    foreach ($campos_requeridos as $campo) {
        if (!isset($datos[$campo]) || empty($datos[$campo])) {
            http_response_code(400);
            echo json_encode([
                'exito' => false,
                'mensaje' => 'Campo requerido no proporcionado: ' . $campo,
                'codigo' => 400
            ]);
            exit;
        }
    }
    
    // Establecer cobrador_id desde sesión
    $datos['cobrador_id'] = $_SESSION['usuario_id'];
    
    // Preparar datos de ubicación (opcional)
    $ubicacion = null;
    if (isset($datos['latitud']) && isset($datos['longitud'])) {
        $ubicacion = [
            'latitud' => $datos['latitud'],
            'longitud' => $datos['longitud']
        ];
    }
    
    // Llamar al controlador para procesar el pago mediante QR
    try {
        $resultado = $pago_controller->procesarPagoQR(
            $datos['qr_content'],
            $datos['cobrador_id'],
            $datos['monto'],
            $datos['metodo_pago'],
            $ubicacion
        );
        
        if ($resultado['exito']) {
            echo json_encode([
                'exito' => true,
                'mensaje' => 'Pago procesado correctamente mediante QR',
                'comprobante_path' => $resultado['comprobante_path'] ?? null,
                'comprobante_enviado' => $resultado['comprobante_enviado'] ?? false,
                'datos' => $resultado
            ]);
        } else {
            http_response_code(400);
            echo json_encode([
                'exito' => false,
                'mensaje' => $resultado['mensaje'],
                'codigo' => 400
            ]);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'exito' => false,
            'mensaje' => 'Error al procesar pago QR: ' . $e->getMessage(),
            'codigo' => 500
        ]);
    }
}

/**
 * Registrar cliente no encontrado
 */
function clienteNoEncontrado($datos) {
    global $pago_controller;
    
    // Validar campos requeridos
    $campos_requeridos = ['pago_id', 'nota'];
    
    foreach ($campos_requeridos as $campo) {
        if (!isset($datos[$campo]) || empty($datos[$campo])) {
            http_response_code(400);
            echo json_encode([
                'exito' => false,
                'mensaje' => 'Campo requerido no proporcionado: ' . $campo,
                'codigo' => 400
            ]);
            exit;
        }
    }
    
    // Establecer cobrador_id desde sesión
    $datos['cobrador_id'] = $_SESSION['usuario_id'];
    
    // Llamar al controlador para registrar cliente no encontrado
    try {
        $resultado = $pago_controller->marcarClienteNoEncontrado(
            $datos['pago_id'],
            $datos['cobrador_id'],
            $datos['nota']
        );
        
        if ($resultado['exito']) {
            echo json_encode([
                'exito' => true,
                'mensaje' => 'Visita registrada como cliente no encontrado',
                'datos' => $resultado
            ]);
        } else {
            http_response_code(400);
            echo json_encode([
                'exito' => false,
                'mensaje' => $resultado['mensaje'],
                'codigo' => 400
            ]);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'exito' => false,
            'mensaje' => 'Error al registrar visita: ' . $e->getMessage(),
            'codigo' => 500
        ]);
    }
}
