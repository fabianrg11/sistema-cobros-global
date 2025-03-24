<?php
/**
 * Procesamiento de operaciones de clientes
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
require_once '../app/models/Cliente.php';
require_once '../app/models/Credito.php';

// Instanciar modelos
$cliente_model = new Cliente();
$credito_model = new Credito();

// Verificar que se ha enviado una acción
if (!isset($_POST['accion'])) {
    $_SESSION['mensaje'] = 'Acción no especificada.';
    $_SESSION['tipo_mensaje'] = 'danger';
    header('Location: clientes.php');
    exit;
}

$accion = $_POST['accion'];

// Procesar según la acción solicitada
switch ($accion) {
    case 'crear':
        crearCliente();
        break;
    
    case 'editar':
        editarCliente();
        break;
    
    case 'eliminar':
        eliminarCliente();
        break;
    
    default:
        $_SESSION['mensaje'] = 'Acción desconocida.';
        $_SESSION['tipo_mensaje'] = 'danger';
        header('Location: clientes.php');
        exit;
}

/**
 * Crear un nuevo cliente
 */
function crearCliente() {
    global $cliente_model;
    
    // Validar campos requeridos
    $campos_requeridos = ['nombre', 'apellido', 'telefono', 'direccion', 'zona', 'identificacion'];
    
    foreach ($campos_requeridos as $campo) {
        if (!isset($_POST[$campo]) || empty($_POST[$campo])) {
            $_SESSION['mensaje'] = 'Todos los campos marcados con * son obligatorios.';
            $_SESSION['tipo_mensaje'] = 'danger';
            header('Location: clientes.php');
            exit;
        }
    }
    
    // Preparar datos
    $datos_cliente = [
        'nombre' => trim($_POST['nombre']),
        'apellido' => trim($_POST['apellido']),
        'telefono' => trim($_POST['telefono']),
        'whatsapp' => !empty($_POST['whatsapp']) ? trim($_POST['whatsapp']) : null,
        'direccion' => trim($_POST['direccion']),
        'zona' => trim($_POST['zona']),
        'referencias_direccion' => !empty($_POST['referencias_direccion']) ? trim($_POST['referencias_direccion']) : null,
        'identificacion' => trim($_POST['identificacion']),
        'fecha_nacimiento' => !empty($_POST['fecha_nacimiento']) ? $_POST['fecha_nacimiento'] : null,
        'cobrador_id' => !empty($_POST['cobrador_id']) ? $_POST['cobrador_id'] : null
    ];
    
    // Crear cliente
    $cliente_id = $cliente_model->crear($datos_cliente);
    
    if ($cliente_id) {
        $_SESSION['mensaje'] = 'Cliente creado exitosamente.';
        $_SESSION['tipo_mensaje'] = 'success';
    } else {
        $_SESSION['mensaje'] = 'Error al crear el cliente. Por favor, inténtalo de nuevo.';
        $_SESSION['tipo_mensaje'] = 'danger';
    }
    
    header('Location: clientes.php');
    exit;
}

/**
 * Editar cliente existente
 */
function editarCliente() {
    global $cliente_model;
    
    // Validar ID del cliente
    if (!isset($_POST['cliente_id']) || empty($_POST['cliente_id'])) {
        $_SESSION['mensaje'] = 'ID de cliente no especificado.';
        $_SESSION['tipo_mensaje'] = 'danger';
        header('Location: clientes.php');
        exit;
    }
    
    $cliente_id = $_POST['cliente_id'];
    
    // Validar campos requeridos
    $campos_requeridos = ['nombre', 'apellido', 'telefono', 'direccion', 'zona', 'identificacion'];
    
    foreach ($campos_requeridos as $campo) {
        if (!isset($_POST[$campo]) || empty($_POST[$campo])) {
            $_SESSION['mensaje'] = 'Todos los campos marcados con * son obligatorios.';
            $_SESSION['tipo_mensaje'] = 'danger';
            header('Location: clientes.php');
            exit;
        }
    }
    
    // Preparar datos
    $datos_cliente = [
        'nombre' => trim($_POST['nombre']),
        'apellido' => trim($_POST['apellido']),
        'telefono' => trim($_POST['telefono']),
        'whatsapp' => !empty($_POST['whatsapp']) ? trim($_POST['whatsapp']) : null,
        'direccion' => trim($_POST['direccion']),
        'zona' => trim($_POST['zona']),
        'referencias_direccion' => !empty($_POST['referencias_direccion']) ? trim($_POST['referencias_direccion']) : null,
        'identificacion' => trim($_POST['identificacion']),
        'fecha_nacimiento' => !empty($_POST['fecha_nacimiento']) ? $_POST['fecha_nacimiento'] : null,
        'cobrador_id' => !empty($_POST['cobrador_id']) ? $_POST['cobrador_id'] : null
    ];
    
    // Actualizar cliente
    $actualizado = $cliente_model->actualizar($cliente_id, $datos_cliente);
    
    if ($actualizado) {
        $_SESSION['mensaje'] = 'Cliente actualizado exitosamente.';
        $_SESSION['tipo_mensaje'] = 'success';
    } else {
        $_SESSION['mensaje'] = 'Error al actualizar el cliente. Por favor, inténtalo de nuevo.';
        $_SESSION['tipo_mensaje'] = 'danger';
    }
    
    header('Location: clientes.php');
    exit;
}

/**
 * Eliminar cliente
 */
function eliminarCliente() {
    global $cliente_model, $credito_model;
    
    // Validar ID del cliente
    if (!isset($_POST['cliente_id']) || empty($_POST['cliente_id'])) {
        $_SESSION['mensaje'] = 'ID de cliente no especificado.';
        $_SESSION['tipo_mensaje'] = 'danger';
        header('Location: clientes.php');
        exit;
    }
    
    $cliente_id = $_POST['cliente_id'];
    
    // Verificar si el cliente tiene créditos activos
    if ($credito_model->clienteTieneCreditosActivos($cliente_id)) {
        $_SESSION['mensaje'] = 'No se puede eliminar el cliente porque tiene créditos activos.';
        $_SESSION['tipo_mensaje'] = 'warning';
        header('Location: clientes.php');
        exit;
    }
    
    // Intentar eliminar el cliente
    try {
        // Primero cambiar el estado a inactivo en lugar de eliminar físicamente
        $actualizado = $cliente_model->cambiarEstado($cliente_id, 'inactivo');
        
        if ($actualizado) {
            $_SESSION['mensaje'] = 'Cliente desactivado exitosamente.';
            $_SESSION['tipo_mensaje'] = 'success';
        } else {
            $_SESSION['mensaje'] = 'Error al desactivar el cliente. Por favor, inténtalo de nuevo.';
            $_SESSION['tipo_mensaje'] = 'danger';
        }
    } catch (Exception $e) {
        $_SESSION['mensaje'] = 'Error al procesar la solicitud: ' . $e->getMessage();
        $_SESSION['tipo_mensaje'] = 'danger';
    }
    
    header('Location: clientes.php');
    exit;
}