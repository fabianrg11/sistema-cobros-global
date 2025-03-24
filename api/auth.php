<?php
/**
 * API de autenticación para la aplicación móvil
 * Sistema de Gestión de Créditos y Cobros
 */

// Configurar headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Si es una solicitud OPTIONS, terminar aquí (para CORS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Verificar que sea un método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'exito' => false,
        'mensaje' => 'Método no permitido',
        'codigo' => 405
    ]);
    exit;
}

// Incluir controladores
require_once '../app/controllers/AuthController.php';

// Instanciar controladores
$auth_controller = new AuthController();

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
    case 'login':
        procesarLogin($datos);
        break;
    
    case 'logout':
        procesarLogout();
        break;
    
    case 'verificar_sesion':
        verificarSesion();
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

/**
 * Procesar inicio de sesión
 */
function procesarLogin($datos) {
    global $auth_controller;
    
    // Validar campos requeridos
    if (!isset($datos['email']) || empty($datos['email']) || 
        !isset($datos['password']) || empty($datos['password'])) {
        http_response_code(400);
        echo json_encode([
            'exito' => false,
            'mensaje' => 'Email y contraseña son requeridos',
            'codigo' => 400
        ]);
        exit;
    }
    
    // Procesar inicio de sesión
    $resultado = $auth_controller->login($datos['email'], $datos['password']);
    
    if ($resultado['exito']) {
        // Verificar si es cobrador
        if (isset($resultado['usuario']['rol']) && $resultado['usuario']['rol'] === 'cobrador') {
            echo json_encode([
                'exito' => true,
                'mensaje' => 'Inicio de sesión exitoso',
                'usuario' => [
                    'id' => $resultado['usuario']['id'],
                    'nombre' => $resultado['usuario']['nombre'] . ' ' . $resultado['usuario']['apellido'],
                    'email' => $resultado['usuario']['email'],
                    'rol' => $resultado['usuario']['rol'],
                    'zona' => $resultado['usuario']['zona'] ?? null
                ]
            ]);
        } else {
            // Si no es cobrador, cerrar sesión
            $auth_controller->logout();
            
            http_response_code(403);
            echo json_encode([
                'exito' => false,
                'mensaje' => 'Acceso denegado. Solo los cobradores pueden acceder a la aplicación móvil.',
                'codigo' => 403
            ]);
        }
    } else {
        http_response_code(401);
        echo json_encode([
            'exito' => false,
            'mensaje' => $resultado['mensaje'],
            'codigo' => 401
        ]);
    }
}

/**
 * Procesar cierre de sesión
 */
function procesarLogout() {
    global $auth_controller;
    
    // Iniciar sesión si no está iniciada
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Cerrar sesión
    $auth_controller->logout();
    
    echo json_encode([
        'exito' => true,
        'mensaje' => 'Sesión cerrada correctamente'
    ]);
}

/**
 * Verificar si hay una sesión activa
 */
function verificarSesion() {
    global $auth_controller;
    
    // Iniciar sesión si no está iniciada
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Verificar sesión
    $usuario = $auth_controller->verificarSesion();
    
    if ($usuario) {
        // Verificar si es cobrador
        if ($usuario['rol'] === 'cobrador') {
            echo json_encode([
                'exito' => true,
                'mensaje' => 'Sesión activa',
                'usuario' => [
                    'id' => $usuario['id'],
                    'nombre' => $usuario['nombre'] . ' ' . $usuario['apellido'],
                    'email' => $usuario['email'],
                    'rol' => $usuario['rol'],
                    'zona' => $usuario['zona'] ?? null
                ]
            ]);
        } else {
            http_response_code(403);
            echo json_encode([
                'exito' => false,
                'mensaje' => 'Acceso denegado. Solo los cobradores pueden acceder a la aplicación móvil.',
                'codigo' => 403
            ]);
        }
    } else {
        http_response_code(401);
        echo json_encode([
            'exito' => false,
            'mensaje' => 'No hay una sesión activa',
            'codigo' => 401
        ]);
    }
}
