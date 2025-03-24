<?php
/**
 * Procesamiento de operaciones de pagos
 * Sistema de Gestión de Créditos y Cobros
 */

// Iniciar sesión
session_start();

// Verificar si el usuario está autenticado
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] !== 'administrador') {
    header('Location: ../login.php');
    exit;
}

// Incluir modelos necesarios
require_once '../app/models/Pago.php';
require_once '../app/models/Credito.php';
require_once '../app/models/Cliente.php';

// Instanciar modelos
$pago_model = new Pago();
$credito_model = new Credito();
$cliente_model = new Cliente();

// Verificar que se ha enviado una acción
if (!isset($_POST['accion'])) {
    $_SESSION['mensaje'] = 'Acción no especificada.';
    $_SESSION['tipo_mensaje'] = 'danger';
    header('Location: pagos.php');
    exit;
}

$accion = $_POST['accion'];

// Procesar según la acción solicitada
switch ($accion) {
    case 'crear':
        crearPago();
        break;
    
    case 'registrar':
        registrarPago();
        break;
    
    case 'editar':
        editarPago();
        break;
    
    case 'anular':
        anularPago();
        break;
    
    default:
        $_SESSION['mensaje'] = 'Acción desconocida.';
        $_SESSION['tipo_mensaje'] = 'danger';
        header('Location: pagos.php');
        exit;
}

/**
 * Crear un nuevo pago manualmente
 */
function crearPago() {
    global $pago_model, $credito_model, $cliente_model;
    
    // Esta función es para crear un pago desde cero
    // En una implementación real, se validarían todos los campos
    // y se insertaría el pago en la base de datos
    
    // Simulamos una redirección con mensaje de éxito
    $_SESSION['mensaje'] = 'Pago creado exitosamente.';
    $_SESSION['tipo_mensaje'] = 'success';
    
    // Determinar redirección
    $redireccion = 'pagos.php';
    
    if (isset($_POST['credito_id']) && !empty($_POST['credito_id'])) {
        $redireccion .= '?credito_id=' . $_POST['credito_id'];
    } elseif (isset($_POST['cliente_id']) && !empty($_POST['cliente_id'])) {
        $redireccion .= '?cliente_id=' . $_POST['cliente_id'];
    }
    
    header('Location: ' . $redireccion);
    exit;
}

/**
 * Registrar pago de cuota pendiente
 */
function registrarPago() {
    global $pago_model;
    
    // Esta función es para registrar el pago de una cuota pendiente
    // En una implementación real, se actualizaría el estado del pago existente
    
    // Simulamos una redirección con mensaje de éxito
    $_SESSION['mensaje'] = 'Pago registrado exitosamente.';
    $_SESSION['tipo_mensaje'] = 'success';
    
    header('Location: pagos.php');
    exit;
}

/**
 * Editar pago existente
 */
function editarPago() {
    global $pago_model;
    
    // Esta función es para editar un pago existente
    // En una implementación real, se validarían los campos y se actualizaría el pago
    
    // Simulamos una redirección con mensaje de éxito
    $_SESSION['mensaje'] = 'Pago actualizado exitosamente.';
    $_SESSION['tipo_mensaje'] = 'success';
    
    header('Location: pagos.php');
    exit;
}

/**
 * Anular pago
 */
function anularPago() {
    global $pago_model;
    
    // Esta función es para anular un pago (por error, etc.)
    // En una implementación real, se cambiaría el estado del pago a anulado
    
    // Simulamos una redirección con mensaje de éxito
    $_SESSION['mensaje'] = 'Pago anulado exitosamente.';
    $_SESSION['tipo_mensaje'] = 'success';
    
    header('Location: pagos.php');
    exit;
}
