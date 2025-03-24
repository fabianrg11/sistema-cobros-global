<?php
/**
 * Procesamiento de operaciones de cobradores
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
require_once '../app/models/Usuario.php';

// Instanciar modelos
$usuario_model = new Usuario();

// Verificar que se ha enviado una acción
if (!isset($_POST['accion'])) {
    $_SESSION['mensaje'] = 'Acción no especificada.';
    $_SESSION['tipo_mensaje'] = 'danger';
    header('Location: cobradores.php');
    exit;
}

$accion = $_POST['accion'];

// Procesar según la acción solicitada
switch ($accion) {
    case 'crear':
        crearCobrador();
        break;
    
    case 'editar':
        editarCobrador();
        break;
    
    case 'cambiar_estado':
        cambiarEstadoCobrador();
        break;
    
    default:
        $_SESSION['mensaje'] = 'Acción desconocida.';
        $_SESSION['tipo_mensaje'] = 'danger';
        header('Location: cobradores.php');
        exit;
}

/**
 * Crear un nuevo cobrador
 */
function crearCobrador() {
    global $usuario_model;
    
    // Validar campos requeridos
    $campos_requeridos = ['nombre', 'apellido', 'email', 'telefono', 'password', 'confirm_password', 'zona', 'rol'];
    
    foreach ($campos_requeridos as $campo) {
        if (!isset($_POST[$campo]) || empty($_POST[$campo])) {
            $_SESSION['mensaje'] = 'Todos los campos marcados con * son obligatorios.';
            $_SESSION['tipo_mensaje'] = 'danger';
            header('Location: cobradores.php');
            exit;
        }
    }
    
    // Validar que las contraseñas coincidan
    if ($_POST['password'] !== $_POST['confirm_password']) {
        $_SESSION['mensaje'] = 'Las contraseñas no coinciden.';
        $_SESSION['tipo_mensaje'] = 'danger';
        header('Location: cobradores.php');
        exit;
    }
    
    // Validar longitud de la contraseña
    if (strlen($_POST['password']) < 8) {
        $_SESSION['mensaje'] = 'La contraseña debe tener al menos 8 caracteres.';
        $_SESSION['tipo_mensaje'] = 'danger';
        header('Location: cobradores.php');
        exit;
    }
    
    // Verificar que el email no exista ya
    if ($usuario_model->existeEmail($_POST['email'])) {
        $_SESSION['mensaje'] = 'El email ya está en uso. Por favor, utiliza otro.';
        $_SESSION['tipo_mensaje'] = 'danger';
        header('Location: cobradores.php');
        exit;
    }
    
    // Preparar datos
    $datos_usuario = [
        'nombre' => trim($_POST['nombre']),
        'apellido' => trim($_POST['apellido']),
        'email' => trim($_POST['email']),
        'password' => $_POST['password'],
        'telefono' => trim($_POST['telefono']),
        'rol' => $_POST['rol'],
        'zona' => trim($_POST['zona']),
        'estado' => true
    ];
    
    // Crear usuario
    $usuario_id = $usuario_model->crear($datos_usuario);
    
    if ($usuario_id) {
        $_SESSION['mensaje'] = 'Cobrador creado exitosamente.';
        $_SESSION['tipo_mensaje'] = 'success';
    } else {
        $_SESSION['mensaje'] = 'Error al crear el cobrador. Por favor, inténtalo de nuevo.';
        $_SESSION['tipo_mensaje'] = 'danger';
    }
    
    header('Location: cobradores.php');
    exit;
}

/**
 * Editar cobrador existente
 */
function editarCobrador() {
    global $usuario_model;
    
    // Validar ID del cobrador
    if (!isset($_POST['cobrador_id']) || empty($_POST['cobrador_id'])) {
        $_SESSION['mensaje'] = 'ID de cobrador no especificado.';
        $_SESSION['tipo_mensaje'] = 'danger';
        header('Location: cobradores.php');
        exit;
    }
    
    $cobrador_id = $_POST['cobrador_id'];
    
    // Validar campos requeridos
    $campos_requeridos = ['nombre', 'apellido', 'email', 'telefono', 'zona'];
    
    foreach ($campos_requeridos as $campo) {
        if (!isset($_POST[$campo]) || empty($_POST[$campo])) {
            $_SESSION['mensaje'] = 'Todos los campos marcados con * son obligatorios.';
            $_SESSION['tipo_mensaje'] = 'danger';
            header('Location: cobradores.php');
            exit;
        }
    }
    
    // Obtener cobrador actual
    $cobrador = $usuario_model->obtenerPorId($cobrador_id);
    
    if (!$cobrador) {
        $_SESSION['mensaje'] = 'El cobrador no existe.';
        $_SESSION['tipo_mensaje'] = 'danger';
        header('Location: cobradores.php');
        exit;
    }
    
    // Verificar que el email no exista ya (a menos que sea el mismo cobrador)
    if ($cobrador['email'] !== $_POST['email'] && $usuario_model->existeEmail($_POST['email'])) {
        $_SESSION['mensaje'] = 'El email ya está en uso. Por favor, utiliza otro.';
        $_SESSION['tipo_mensaje'] = 'danger';
        header('Location: cobradores.php');
        exit;
    }
    
    // Preparar datos
    $datos_usuario = [
        'nombre' => trim($_POST['nombre']),
        'apellido' => trim($_POST['apellido']),
        'email' => trim($_POST['email']),
        'telefono' => trim($_POST['telefono']),
        'zona' => trim($_POST['zona'])
    ];
    
    // Si se proporciona una nueva contraseña, validarla y agregarla a los datos
    if (!empty($_POST['password'])) {
        // Validar que las contraseñas coincidan
        if ($_POST['password'] !== $_POST['confirm_password']) {
            $_SESSION['mensaje'] = 'Las contraseñas no coinciden.';
            $_SESSION['tipo_mensaje'] = 'danger';
            header('Location: cobradores.php');
            exit;
        }
        
        // Validar longitud de la contraseña
        if (strlen($_POST['password']) < 8) {
            $_SESSION['mensaje'] = 'La contraseña debe tener al menos 8 caracteres.';
            $_SESSION['tipo_mensaje'] = 'danger';
            header('Location: cobradores.php');
            exit;
        }
        
        $datos_usuario['password'] = $_POST['password'];
    }
    
    // Actualizar usuario
    $actualizado = $usuario_model->actualizar($cobrador_id, $datos_usuario);
    
    if ($actualizado) {
        $_SESSION['mensaje'] = 'Cobrador actualizado exitosamente.';
        $_SESSION['tipo_mensaje'] = 'success';
    } else {
        $_SESSION['mensaje'] = 'Error al actualizar el cobrador. Por favor, inténtalo de nuevo.';
        $_SESSION['tipo_mensaje'] = 'danger';
    }
    
    header('Location: cobradores.php');
    exit;
}

/**
 * Cambiar estado de un cobrador (activar/desactivar)
 */
function cambiarEstadoCobrador() {
    global $usuario_model;
    
    // Validar ID del cobrador
    if (!isset($_POST['cobrador_id']) || empty($_POST['cobrador_id'])) {
        $_SESSION['mensaje'] = 'ID de cobrador no especificado.';
        $_SESSION['tipo_mensaje'] = 'danger';
        header('Location: cobradores.php');
        exit;
    }
    
    // Validar estado
    if (!isset($_POST['estado'])) {
        $_SESSION['mensaje'] = 'Estado no especificado.';
        $_SESSION['tipo_mensaje'] = 'danger';
        header('Location: cobradores.php');
        exit;
    }
    
    $cobrador_id = $_POST['cobrador_id'];
    $estado = (bool)$_POST['estado'];
    
    // Cambiar estado
    $actualizado = $usuario_model->cambiarEstado($cobrador_id, $estado);
    
    if ($actualizado) {
        $_SESSION['mensaje'] = 'Estado del cobrador actualizado exitosamente.';
        $_SESSION['tipo_mensaje'] = 'success';
    } else {
        $_SESSION['mensaje'] = 'Error al actualizar el estado del cobrador. Por favor, inténtalo de nuevo.';
        $_SESSION['tipo_mensaje'] = 'danger';
    }
    
    header('Location: cobradores.php');
    exit;
}
