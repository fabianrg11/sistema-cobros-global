<?php
/**
 * Procesamiento de operaciones de créditos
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
require_once '../app/models/Credito.php';
require_once '../app/models/Cliente.php';

// Instanciar modelos
$credito_model = new Credito();
$cliente_model = new Cliente();

// Verificar que se ha enviado una acción
if (!isset($_POST['accion'])) {
    $_SESSION['mensaje'] = 'Acción no especificada.';
    $_SESSION['tipo_mensaje'] = 'danger';
    header('Location: creditos.php');
    exit;
}

$accion = $_POST['accion'];

// Procesar según la acción solicitada
switch ($accion) {
    case 'crear':
        crearCredito();
        break;
    
    case 'editar':
        editarCredito();
        break;
    
    case 'cancelar':
        cancelarCredito();
        break;
    
    default:
        $_SESSION['mensaje'] = 'Acción desconocida.';
        $_SESSION['tipo_mensaje'] = 'danger';
        header('Location: creditos.php');
        exit;
}

/**
 * Crear un nuevo crédito
 */
function crearCredito() {
    global $credito_model, $cliente_model;
    
    // Validar campos requeridos
    $campos_requeridos = ['cliente_id', 'monto_prestamo', 'interes_porcentaje', 'numero_cuotas', 'fecha_inicio', 'usuario_id'];
    
    foreach ($campos_requeridos as $campo) {
        if (!isset($_POST[$campo]) || empty($_POST[$campo])) {
            $_SESSION['mensaje'] = 'Todos los campos marcados con * son obligatorios.';
            $_SESSION['tipo_mensaje'] = 'danger';
            header('Location: creditos.php');
            exit;
        }
    }
    
    // Obtener datos del cliente
    $cliente_id = $_POST['cliente_id'];
    $cliente = $cliente_model->obtenerPorId($cliente_id);
    
    if (!$cliente) {
        $_SESSION['mensaje'] = 'El cliente seleccionado no existe.';
        $_SESSION['tipo_mensaje'] = 'danger';
        header('Location: creditos.php');
        exit;
    }
    
    // Preparar datos
    $datos_credito = [
        'cliente_id' => $cliente_id,
        'monto_prestamo' => floatval($_POST['monto_prestamo']),
        'interes_porcentaje' => floatval($_POST['interes_porcentaje']),
        'numero_cuotas' => intval($_POST['numero_cuotas']),
        'fecha_inicio' => $_POST['fecha_inicio'],
        'usuario_id' => $_POST['usuario_id'],
        'notas' => !empty($_POST['notas']) ? trim($_POST['notas']) : null,
        'cobrador_id' => !empty($_POST['cobrador_id']) ? $_POST['cobrador_id'] : $cliente['cobrador_id']
    ];
    
    // Crear crédito
    $credito_id = $credito_model->crear($datos_credito);
    
    if ($credito_id) {
        $_SESSION['mensaje'] = 'Crédito creado exitosamente.';
        $_SESSION['tipo_mensaje'] = 'success';
        header('Location: creditos.php?cliente_id=' . $cliente_id);
    } else {
        $_SESSION['mensaje'] = 'Error al crear el crédito. Por favor, inténtalo de nuevo.';
        $_SESSION['tipo_mensaje'] = 'danger';
        header('Location: creditos.php?cliente_id=' . $cliente_id);
    }
    exit;
}

/**
 * Editar crédito existente
 */
function editarCredito() {
    global $credito_model;
    
    // Validar ID del crédito
    if (!isset($_POST['credito_id']) || empty($_POST['credito_id'])) {
        $_SESSION['mensaje'] = 'ID de crédito no especificado.';
        $_SESSION['tipo_mensaje'] = 'danger';
        header('Location: creditos.php');
        exit;
    }
    
    $credito_id = $_POST['credito_id'];
    
    // Obtener el crédito actual
    $credito = $credito_model->obtenerPorId($credito_id);
    
    if (!$credito) {
        $_SESSION['mensaje'] = 'El crédito no existe.';
        $_SESSION['tipo_mensaje'] = 'danger';
        header('Location: creditos.php');
        exit;
    }
    
    // Redirección base
    $redireccion = 'creditos.php';
    if (isset($_POST['cliente_id']) && !empty($_POST['cliente_id'])) {
        $redireccion .= '?cliente_id=' . $_POST['cliente_id'];
    }
    
    // Verificar si el crédito está en un estado que permite edición
    if ($credito['estado'] == 'completado' || $credito['estado'] == 'cancelado') {
        $_SESSION['mensaje'] = 'No se puede editar un crédito ' . $credito['estado'] . '.';
        $_SESSION['tipo_mensaje'] = 'warning';
        header('Location: ' . $redireccion);
        exit;
    }
    
    // Preparar datos
    $datos_credito = [];
    
    // Campos que se pueden editar (limitados para mantener integridad)
    if (isset($_POST['cobrador_id']) && !empty($_POST['cobrador_id'])) {
        $datos_credito['cobrador_id'] = $_POST['cobrador_id'];
    }
    
    if (isset($_POST['notas'])) {
        $datos_credito['notas'] = trim($_POST['notas']);
    }
    
    // Si el crédito está pendiente, se pueden modificar más campos
    if ($credito['estado'] == 'pendiente') {
        if (isset($_POST['monto_prestamo']) && !empty($_POST['monto_prestamo'])) {
            $datos_credito['monto_prestamo'] = floatval($_POST['monto_prestamo']);
        }
        
        if (isset($_POST['interes_porcentaje']) && !empty($_POST['interes_porcentaje'])) {
            $datos_credito['interes_porcentaje'] = floatval($_POST['interes_porcentaje']);
        }
        
        if (isset($_POST['numero_cuotas']) && !empty($_POST['numero_cuotas'])) {
            $datos_credito['numero_cuotas'] = intval($_POST['numero_cuotas']);
        }
        
        if (isset($_POST['fecha_inicio']) && !empty($_POST['fecha_inicio'])) {
            $datos_credito['fecha_inicio'] = $_POST['fecha_inicio'];
        }
    }
    
    // Si no hay datos para actualizar
    if (empty($datos_credito)) {
        $_SESSION['mensaje'] = 'No se realizaron cambios al crédito.';
        $_SESSION['tipo_mensaje'] = 'info';
        header('Location: ' . $redireccion);
        exit;
    }
    
    // Actualizar crédito
    $actualizado = $credito_model->actualizar($credito_id, $datos_credito);
    
    if ($actualizado) {
        $_SESSION['mensaje'] = 'Crédito actualizado exitosamente.';
        $_SESSION['tipo_mensaje'] = 'success';
    } else {
        $_SESSION['mensaje'] = 'Error al actualizar el crédito. Por favor, inténtalo de nuevo.';
        $_SESSION['tipo_mensaje'] = 'danger';
    }
    
    header('Location: ' . $redireccion);
    exit;
}

/**
 * Cancelar crédito
 */
function cancelarCredito() {
    global $credito_model;
    
    // Validar ID del crédito
    if (!isset($_POST['credito_id']) || empty($_POST['credito_id'])) {
        $_SESSION['mensaje'] = 'ID de crédito no especificado.';
        $_SESSION['tipo_mensaje'] = 'danger';
        header('Location: creditos.php');
        exit;
    }
    
    $credito_id = $_POST['credito_id'];
    
    // Obtener el crédito actual
    $credito = $credito_model->obtenerPorId($credito_id);
    
    if (!$credito) {
        $_SESSION['mensaje'] = 'El crédito no existe.';
        $_SESSION['tipo_mensaje'] = 'danger';
        header('Location: creditos.php');
        exit;
    }
    
    // Redirección base
    $redireccion = 'creditos.php';
    if (isset($credito['cliente_id']) && !empty($credito['cliente_id'])) {
        $redireccion .= '?cliente_id=' . $credito['cliente_id'];
    }
    
    // Verificar si el crédito está en un estado que permite cancelación
    if ($credito['estado'] == 'completado' || $credito['estado'] == 'cancelado') {
        $_SESSION['mensaje'] = 'No se puede cancelar un crédito ' . $credito['estado'] . '.';
        $_SESSION['tipo_mensaje'] = 'warning';
        header('Location: ' . $redireccion);
        exit;
    }
    
    // Validar que se proporcione un motivo
    if (!isset($_POST['motivo']) || empty($_POST['motivo'])) {
        $_SESSION['mensaje'] = 'Debe proporcionar un motivo para la cancelación.';
        $_SESSION['tipo_mensaje'] = 'warning';
        header('Location: ' . $redireccion);
        exit;
    }
    
    // Preparar datos
    $datos_credito = [
        'estado' => 'cancelado',
        'notas' => ($credito['notas'] ? $credito['notas'] . "\n\n" : '') . 
                   "CANCELADO el " . date('Y-m-d H:i:s') . " por " . $_SESSION['usuario_nombre'] . ".\n" .
                   "Motivo: " . trim($_POST['motivo'])
    ];
    
    // Actualizar crédito
    $actualizado = $credito_model->actualizar($credito_id, $datos_credito);
    
    if ($actualizado) {
        $_SESSION['mensaje'] = 'Crédito cancelado exitosamente.';
        $_SESSION['tipo_mensaje'] = 'success';
    } else {
        $_SESSION['mensaje'] = 'Error al cancelar el crédito. Por favor, inténtalo de nuevo.';
        $_SESSION['tipo_mensaje'] = 'danger';
    }
    
    header('Location: ' . $redireccion);
    exit;
}
