<?php
/**
 * Página de inicio de sesión
 * Sistema de Gestión de Créditos y Cobros
 */

// Iniciar sesión
session_start();

// Verificar si ya hay una sesión activa
if (isset($_SESSION['usuario_id'])) {
    // Redireccionar a la página principal
    header('Location: index.php');
    exit;
}

// Incluir controlador de autenticación
require_once 'app/controllers/AuthController.php';

// Mensaje de error
$error_mensaje = '';

// Procesar inicio de sesión
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validar campos
    if (empty($_POST['email']) || empty($_POST['password'])) {
        $error_mensaje = 'Todos los campos son obligatorios';
    } else {
        // Inicializar controlador
        $auth_controller = new AuthController();
        
        // Intentar iniciar sesión
        $resultado = $auth_controller->login($_POST['email'], $_POST['password']);
        
        if ($resultado['exito']) {
            // Redireccionar a la página principal
            header('Location: index.php');
            exit;
        } else {
            $error_mensaje = $resultado['mensaje'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - Sistema de Cobros</title>
    
    <!-- CSS Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- CSS Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body {
            background-color: #f8f9fa;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .login-container {
            max-width: 400px;
            width: 100%;
            padding: 20px;
        }
        
        .login-card {
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .login-header {
            background-color: #0d6efd;
            color: white;
            padding: 20px;
            text-align: center;
        }
        
        .login-form {
            padding: 20px;
        }
        
        .form-floating {
            margin-bottom: 20px;
        }
        
        .btn-login {
            width: 100%;
            padding: 10px;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="card login-card">
            <div class="login-header">
                <h2 class="h4 mb-0">Sistema de Cobros</h2>
                <p class="mb-0">Inicia sesión para continuar</p>
            </div>
            
            <div class="login-form">
                <?php if (!empty($error_mensaje)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error_mensaje; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="login.php">
                    <div class="form-floating">
                        <input type="email" class="form-control" id="email" name="email" placeholder="correo@ejemplo.com" required>
                        <label for="email">Correo Electrónico</label>
                    </div>
                    
                    <div class="form-floating">
                        <input type="password" class="form-control" id="password" name="password" placeholder="Contraseña" required>
                        <label for="password">Contraseña</label>
                    </div>
                    
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" value="" id="rememberMe">
                        <label class="form-check-label" for="rememberMe">
                            Recordarme
                        </label>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-login">
                        <i class="fas fa-sign-in-alt me-2"></i> Iniciar Sesión
                    </button>
                </form>
                
                <div class="text-center mt-3">
                    <a href="#" class="text-decoration-none small" data-bs-toggle="modal" data-bs-target="#recuperarModal">
                        ¿Olvidaste tu contraseña?
                    </a>
                </div>
            </div>
        </div>
        
        <div class="text-center mt-3 text-muted small">
            <p>&copy; 2023 Sistema de Gestión de Créditos y Cobros</p>
            <p>
                <a href="https://www.youtube.com/redirect?event=video_description&redir_token=QUFFLUhqblRyZ0ROOUFfTUtXeEk3dVgwdWg3dXhYZl9SUXxBQ3Jtc0trM09rZURBcUplTUl5RklmZDBOMDZKY1c5eHdKUTllY3p2T3pDekxwQzNtUG95c3oyblg3NVBHX2ozQ1lkVUVnTklVVS1jT3N5MzJjSnk4YTlrckpneTVSaERQUGg4bXNOQjZvZFZZTnZMS0FFd3NLYw&q=https%3A%2F%2Fgithub.com%2Fzubair-trabzada%2Fai-marketing-claude&v=q6Ywzr3Hk10" target="_blank" rel="noopener noreferrer" class="text-decoration-none">
                    <i class="fab fa-youtube me-1"></i> Ver Tutorial en YouTube
                </a>
            </p>
        </div>
    </div>
    
    <!-- Modal Recuperar Contraseña -->
    <div class="modal fade" id="recuperarModal" tabindex="-1" aria-labelledby="recuperarModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="recuperarModalLabel">Recuperar Contraseña</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Ingresa tu correo electrónico y te enviaremos instrucciones para restablecer tu contraseña.</p>
                    
                    <div class="mb-3">
                        <label for="recuperarEmail" class="form-label">Correo Electrónico</label>
                        <input type="email" class="form-control" id="recuperarEmail" placeholder="correo@ejemplo.com">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="btnRecuperar">Enviar Instrucciones</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- JavaScript de Bootstrap -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- JavaScript personalizado -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Botón para recuperar contraseña
            document.getElementById('btnRecuperar').addEventListener('click', function() {
                const email = document.getElementById('recuperarEmail').value;
                
                if (!email) {
                    alert('Por favor, ingresa tu correo electrónico');
                    return;
                }
                
                // Simulación de envío (en producción se haría una petición AJAX)
                alert('Se han enviado instrucciones a tu correo electrónico.');
                
                // Cerrar modal
                const modal = bootstrap.Modal.getInstance(document.getElementById('recuperarModal'));
                modal.hide();
            });
        });
    </script>
</body>
</html>
