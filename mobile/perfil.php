<?php
/**
 * Página de perfil de usuario para la app móvil
 * Sistema de Gestión de Créditos y Cobros
 */

// Iniciar sesión
session_start();

// Verificar si el usuario está autenticado
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] !== 'cobrador') {
    header('Location: ../login.php');
    exit;
}

// Incluir controladores
require_once '../app/controllers/AuthController.php';

// Instanciar controlador
$auth_controller = new AuthController();

// Obtener datos del usuario actual
$usuario_id = $_SESSION['usuario_id'];
$usuario = $auth_controller->obtenerUsuarioPorId($usuario_id);

// Obtener estadísticas del cobrador si es necesario
$estadisticas = [
    'pagos_hoy' => 0,
    'monto_cobrado_hoy' => 0,
    'pagos_semana' => 0,
    'monto_cobrado_semana' => 0,
    'pagos_mes' => 0,
    'monto_cobrado_mes' => 0,
    'clientes_asignados' => 0
];

// Si se envió el formulario de cambio de contraseña
$mensaje = '';
$tipo_mensaje = '';

if (isset($_POST['cambiar_password'])) {
    $password_actual = $_POST['password_actual'];
    $password_nueva = $_POST['password_nueva'];
    $password_confirmar = $_POST['password_confirmar'];
    
    // Verificar que la nueva contraseña coincida con la confirmación
    if ($password_nueva !== $password_confirmar) {
        $mensaje = 'Las contraseñas no coinciden';
        $tipo_mensaje = 'danger';
    } 
    // Verificar longitud mínima
    elseif (strlen($password_nueva) < 8) {
        $mensaje = 'La contraseña debe tener al menos 8 caracteres';
        $tipo_mensaje = 'danger';
    } 
    // Intentar cambiar la contraseña
    else {
        $resultado = $auth_controller->cambiarPassword($usuario_id, $password_actual, $password_nueva);
        
        if ($resultado['exito']) {
            $mensaje = $resultado['mensaje'];
            $tipo_mensaje = 'success';
        } else {
            $mensaje = $resultado['mensaje'];
            $tipo_mensaje = 'danger';
        }
    }
}

// Título de la página
$titulo_pagina = "Mi Perfil";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0d6efd">
    <title><?php echo $titulo_pagina; ?> - Sistema de Cobros</title>
    
    <!-- CSS Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- CSS Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- CSS personalizado -->
    <link rel="stylesheet" href="../assets/css/mobile-style.css">
    
    <!-- PWA manifest -->
    <link rel="manifest" href="manifest.json">
</head>
<body>
    <!-- Cabecera -->
    <header class="bg-primary text-white py-3">
        <div class="container">
            <h1 class="h4 mb-0">Mi Perfil</h1>
        </div>
    </header>
    
    <!-- Contenido principal -->
    <div class="container my-4">
        <?php if (!empty($mensaje)): ?>
        <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show" role="alert">
            <?php echo $mensaje; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
        <?php endif; ?>
        
        <!-- Tarjeta de perfil -->
        <div class="card mb-4 shadow">
            <div class="card-body text-center pt-4">
                <div class="avatar-container mb-3">
                    <div class="avatar-circle bg-primary">
                        <span class="avatar-initials">
                            <?php 
                                echo substr($usuario['nombre'], 0, 1) . substr($usuario['apellido'], 0, 1); 
                            ?>
                        </span>
                    </div>
                </div>
                <h2 class="h5 mb-1"><?php echo $usuario['nombre'] . ' ' . $usuario['apellido']; ?></h2>
                <p class="text-muted"><?php echo $usuario['email']; ?></p>
                <p class="badge bg-primary"><?php echo ucfirst($usuario['rol']); ?></p>
                
                <?php if (!empty($usuario['zona'])): ?>
                <div class="text-start mt-3">
                    <p><strong>Zona asignada:</strong> <?php echo $usuario['zona']; ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Métricas de desempeño -->
        <div class="card mb-4 shadow">
            <div class="card-header">
                <h3 class="h5 mb-0">Métricas de Desempeño</h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-6 mb-3">
                        <div class="text-center">
                            <h4 class="h2 text-primary mb-1"><?php echo number_format($estadisticas['pagos_hoy']); ?></h4>
                            <p class="text-muted small mb-0">Pagos hoy</p>
                        </div>
                    </div>
                    <div class="col-6 mb-3">
                        <div class="text-center">
                            <h4 class="h2 text-primary mb-1">$<?php echo number_format($estadisticas['monto_cobrado_hoy'], 2); ?></h4>
                            <p class="text-muted small mb-0">Monto cobrado hoy</p>
                        </div>
                    </div>
                    <div class="col-6 mb-3">
                        <div class="text-center">
                            <h4 class="h2 text-primary mb-1"><?php echo number_format($estadisticas['pagos_semana']); ?></h4>
                            <p class="text-muted small mb-0">Pagos esta semana</p>
                        </div>
                    </div>
                    <div class="col-6 mb-3">
                        <div class="text-center">
                            <h4 class="h2 text-primary mb-1">$<?php echo number_format($estadisticas['monto_cobrado_semana'], 2); ?></h4>
                            <p class="text-muted small mb-0">Monto semanal</p>
                        </div>
                    </div>
                </div>
                <hr>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span>Objetivo mensual</span>
                    <span>75%</span>
                </div>
                <div class="progress mb-4" style="height: 10px;">
                    <div class="progress-bar bg-success" role="progressbar" style="width: 75%;" aria-valuenow="75" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
                <div class="text-center">
                    <a href="reportes.php" class="btn btn-sm btn-outline-primary">Ver detalles completos</a>
                </div>
            </div>
        </div>
        
        <!-- Cambiar contraseña -->
        <div class="card mb-4 shadow">
            <div class="card-header">
                <h3 class="h5 mb-0">Cambiar Contraseña</h3>
            </div>
            <div class="card-body">
                <form id="cambiarPasswordForm" method="POST" action="">
                    <div class="mb-3">
                        <label for="password_actual" class="form-label">Contraseña Actual</label>
                        <input type="password" class="form-control" id="password_actual" name="password_actual" required>
                    </div>
                    <div class="mb-3">
                        <label for="password_nueva" class="form-label">Nueva Contraseña</label>
                        <input type="password" class="form-control" id="password_nueva" name="password_nueva" required minlength="8">
                        <div class="form-text">Mínimo 8 caracteres</div>
                    </div>
                    <div class="mb-3">
                        <label for="password_confirmar" class="form-label">Confirmar Nueva Contraseña</label>
                        <input type="password" class="form-control" id="password_confirmar" name="password_confirmar" required minlength="8">
                    </div>
                    <div class="d-grid">
                        <button type="submit" name="cambiar_password" class="btn btn-primary">Cambiar Contraseña</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Cerrar sesión -->
        <div class="d-grid mb-4">
            <a href="../logout.php" class="btn btn-danger">
                <i class="fas fa-sign-out-alt me-2"></i> Cerrar Sesión
            </a>
        </div>
    </div>
    
    <!-- Barra de navegación inferior -->
    <nav class="navbar navbar-dark bg-primary fixed-bottom">
        <div class="container-fluid">
            <div class="navbar-nav flex-row justify-content-around w-100">
                <a class="nav-link text-center" href="cobros.php">
                    <i class="fas fa-money-bill-wave d-block"></i>
                    Cobros
                </a>
                <a class="nav-link text-center" href="escanear.php">
                    <i class="fas fa-qrcode d-block"></i>
                    Escanear
                </a>
                <a class="nav-link text-center" href="offline.php">
                    <i class="fas fa-cloud-upload-alt d-block"></i>
                    Sincronizar
                </a>
                <a class="nav-link active text-center" href="perfil.php">
                    <i class="fas fa-user d-block"></i>
                    Perfil
                </a>
            </div>
        </div>
    </nav>
    
    <!-- Toast de notificación -->
    <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 11">
        <div id="liveToast" class="toast hide" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="toast-header">
                <strong class="me-auto" id="toastTitle">Notificación</strong>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Cerrar"></button>
            </div>
            <div class="toast-body" id="toastMessage">
                Mensaje de notificación aquí.
            </div>
        </div>
    </div>
    
    <!-- JavaScript de Bootstrap -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- JavaScript personalizado -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Validación del formulario de cambio de contraseña
            const formCambiarPassword = document.getElementById('cambiarPasswordForm');
            const passwordNueva = document.getElementById('password_nueva');
            const passwordConfirmar = document.getElementById('password_confirmar');
            
            if (formCambiarPassword) {
                formCambiarPassword.addEventListener('submit', function(event) {
                    // Verificar que las contraseñas coincidan
                    if (passwordNueva.value !== passwordConfirmar.value) {
                        event.preventDefault();
                        mostrarNotificacion('Error', 'Las contraseñas no coinciden', 'danger');
                        return false;
                    }
                    
                    // Verificar longitud mínima
                    if (passwordNueva.value.length < 8) {
                        event.preventDefault();
                        mostrarNotificacion('Error', 'La contraseña debe tener al menos 8 caracteres', 'danger');
                        return false;
                    }
                });
            }
            
            // Función para mostrar notificación
            function mostrarNotificacion(titulo, mensaje, tipo) {
                const toast = document.getElementById('liveToast');
                const toastTitle = document.getElementById('toastTitle');
                const toastMessage = document.getElementById('toastMessage');
                
                if (!toast || !toastTitle || !toastMessage) return;
                
                // Actualizar contenido
                toastTitle.textContent = titulo;
                toastMessage.textContent = mensaje;
                
                // Actualizar clase de estilo según tipo
                toast.classList.remove('bg-success', 'bg-danger', 'bg-warning');
                
                if (tipo === 'success') {
                    toast.classList.add('bg-success', 'text-white');
                } else if (tipo === 'danger') {
                    toast.classList.add('bg-danger', 'text-white');
                } else if (tipo === 'warning') {
                    toast.classList.add('bg-warning', 'text-dark');
                }
                
                // Mostrar notificación
                const bsToast = new bootstrap.Toast(toast);
                bsToast.show();
            }
            
            // PWA
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.register('../service-worker.js')
                    .then(reg => console.log('Service Worker registrado', reg))
                    .catch(err => console.log('Error al registrar Service Worker', err));
            }
        });
    </script>
    
    <style>
        /* Estilos para el avatar */
        .avatar-container {
            display: flex;
            justify-content: center;
        }
        .avatar-circle {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            color: white;
            font-size: 1.5rem;
            font-weight: bold;
        }
        .avatar-initials {
            text-transform: uppercase;
        }
    </style>
</body>
</html>