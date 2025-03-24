<?php
/**
 * AuthController - Controlador para gestionar la autenticación de usuarios
 * Sistema de Gestión de Créditos y Cobros
 */

require_once __DIR__ . '/../models/Usuario.php';

class AuthController {
    private $usuario_model;
    
    public function __construct() {
        $this->usuario_model = new Usuario();
    }
    
    /**
     * Iniciar sesión de usuario
     * 
     * @param string $email Email del usuario
     * @param string $password Contraseña sin cifrar
     * @return array Resultado del inicio de sesión (éxito, mensaje, datos de usuario)
     */
   public function login($email, $password) {
        // Validar entradas
        if (empty($email) || empty($password)) {
            return [
                'exito' => false,
                'mensaje' => 'Debes ingresar email y contraseña'
            ];
        }
        
        // Buscar usuario por email
        $usuario = $this->usuario_model->obtenerPorEmail($email);
        
        if (!$usuario) {
            return [
                'exito' => false,
                'mensaje' => 'Credenciales incorrectas'
            ];
        }
        
        // Verificar si el usuario está activo
        if (!$usuario['estado']) {
            return [
                'exito' => false,
                'mensaje' => 'Tu cuenta está desactivada. Contacta al administrador.'
            ];
        }
        
        // Verificar contraseña
        if (!password_verify($password, $usuario['password'])) {
            // Para depuración
            error_log("Contraseña proporcionada: " . $password);
            error_log("Hash almacenado: " . $usuario['password']);
            
            // Registrar intento fallido
            $this->registrarIntentoFallido($usuario['id']);
            
            return [
                'exito' => false,
                'mensaje' => 'Credenciales incorrectas'
            ];
        }
        
        // Limpiar datos sensibles
        unset($usuario['password']);
        
        // Iniciar sesión
        session_start();
        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['usuario_email'] = $usuario['email'];
        $_SESSION['usuario_nombre'] = $usuario['nombre'] . ' ' . $usuario['apellido'];
        $_SESSION['usuario_rol'] = $usuario['rol'];
        $_SESSION['usuario_zona'] = $usuario['zona'];
        $_SESSION['tiempo_login'] = time();
        
        // Registrar inicio de sesión exitoso
        $this->registrarInicioSesion($usuario['id']);
        
        return [
            'exito' => true,
            'mensaje' => 'Inicio de sesión exitoso',
            'usuario' => $usuario
        ];
    }
    
    /**
     * Cerrar sesión de usuario
     * 
     * @return boolean Éxito al cerrar sesión
     */
    public function logout() {
        session_start();
        
        // Registrar cierre de sesión
        if (isset($_SESSION['usuario_id'])) {
            $this->registrarCierreSesion($_SESSION['usuario_id']);
        }
        
        // Destruir sesión
        $_SESSION = [];
        
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }
        
        session_destroy();
        
        return true;
    }
    
    /**
     * Verificar si hay una sesión activa
     * 
     * @return boolean|array False si no hay sesión, datos del usuario si hay sesión
     */
    public function verificarSesion() {
        session_start();
        
        if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['tiempo_login'])) {
            return false;
        }
        
        // Verificar tiempo de inactividad (30 minutos)
        $tiempo_inactividad = 30 * 60; // 30 minutos en segundos
        $tiempo_actual = time();
        
        if ($tiempo_actual - $_SESSION['tiempo_login'] > $tiempo_inactividad) {
            // Sesión expirada por inactividad
            $this->logout();
            return false;
        }
        
        // Actualizar tiempo de actividad
        $_SESSION['tiempo_login'] = $tiempo_actual;
        
        // Obtener datos actualizados del usuario
        $usuario = $this->usuario_model->obtenerPorId($_SESSION['usuario_id']);
        
        if (!$usuario || !$usuario['estado']) {
            // Usuario eliminado o desactivado
            $this->logout();
            return false;
        }
        
        // Limpiar datos sensibles
        unset($usuario['password']);
        
        return $usuario;
    }
    
    /**
     * Obtener el rol del usuario actual
     * 
     * @return string|null Rol del usuario o null si no hay sesión
     */
    public function obtenerRolUsuario() {
        session_start();
        
        if (isset($_SESSION['usuario_rol'])) {
            return $_SESSION['usuario_rol'];
        }
        
        return null;
    }
    
    /**
     * Obtener usuario por ID
     * 
     * @param int $id ID del usuario
     * @return array|false Datos del usuario o false si no existe
     */
    public function obtenerUsuarioPorId($id) {
        $usuario = $this->usuario_model->obtenerPorId($id);
        
        if (!$usuario) {
            return false;
        }
        
        // Limpiar datos sensibles
        unset($usuario['password']);
        
        return $usuario;
    }
    
    /**
     * Verificar si el usuario actual tiene un rol específico
     * 
     * @param string|array $roles Rol o roles permitidos
     * @return boolean True si tiene el rol, false si no
     */
    public function tieneRol($roles) {
        $rol_actual = $this->obtenerRolUsuario();
        
        if (!$rol_actual) {
            return false;
        }
        
        if (is_array($roles)) {
            return in_array($rol_actual, $roles);
        }
        
        return $rol_actual === $roles;
    }
    
    /**
     * Cambiar contraseña de usuario
     * 
     * @param int $usuario_id ID del usuario
     * @param string $password_actual Contraseña actual
     * @param string $password_nueva Nueva contraseña
     * @return array Resultado de la operación
     */
    public function cambiarPassword($usuario_id, $password_actual, $password_nueva) {
        // Obtener usuario para verificar contraseña actual
        $usuario = $this->usuario_model->obtenerPorId($usuario_id);
        
        if (!$usuario) {
            return [
                'exito' => false,
                'mensaje' => 'Usuario no encontrado'
            ];
        }
        
        // Verificar contraseña actual
        if (!password_verify($password_actual, $usuario['password'])) {
            return [
                'exito' => false,
                'mensaje' => 'La contraseña actual es incorrecta'
            ];
        }
        
        // Validar nueva contraseña
        if (strlen($password_nueva) < 8) {
            return [
                'exito' => false,
                'mensaje' => 'La nueva contraseña debe tener al menos 8 caracteres'
            ];
        }
        
        // Cifrar nueva contraseña
        $password_hash = password_hash($password_nueva, PASSWORD_DEFAULT);
        
        // Actualizar contraseña
        $actualizado = $this->usuario_model->actualizarPassword($usuario_id, $password_hash);
        
        if (!$actualizado) {
            return [
                'exito' => false,
                'mensaje' => 'Ocurrió un error al cambiar la contraseña'
            ];
        }
        
        return [
            'exito' => true,
            'mensaje' => 'Contraseña actualizada correctamente'
        ];
    }
    
    /**
     * Generar token para restablecer contraseña
     * 
     * @param string $email Email del usuario
     * @return array Resultado de la operación
     */
    public function generarTokenRestablecimiento($email) {
        // Validar email
        if (empty($email)) {
            return [
                'exito' => false,
                'mensaje' => 'Debes ingresar un email válido'
            ];
        }
        
        // Buscar usuario por email
        $usuario = $this->usuario_model->obtenerPorEmail($email);
        
        if (!$usuario) {
            // Por seguridad, no revelamos si el email existe o no
            return [
                'exito' => true,
                'mensaje' => 'Si tu email está registrado, recibirás instrucciones para restablecer tu contraseña'
            ];
        }
        
        // Verificar si el usuario está activo
        if (!$usuario['estado']) {
            return [
                'exito' => false,
                'mensaje' => 'Tu cuenta está desactivada. Contacta al administrador.'
            ];
        }
        
        // Generar token aleatorio
        $token = bin2hex(random_bytes(32));
        $caducidad = date('Y-m-d H:i:s', strtotime('+1 hour')); // Válido por 1 hora
        
        // Guardar token en la base de datos
        $guardado = $this->usuario_model->guardarTokenRestablecimiento($usuario['id'], $token, $caducidad);
        
        if (!$guardado) {
            return [
                'exito' => false,
                'mensaje' => 'Ocurrió un error al procesar tu solicitud. Inténtalo más tarde.'
            ];
        }
        
        // Aquí se enviaría un email con el enlace para restablecer contraseña
        // Implementar más adelante con una librería de email
        
        return [
            'exito' => true,
            'mensaje' => 'Se han enviado instrucciones a tu email para restablecer tu contraseña',
            'token' => $token // Solo para desarrollo, no enviar en producción
        ];
    }
    
    /**
     * Verificar token de restablecimiento de contraseña
     * 
     * @param string $token Token a verificar
     * @return array Resultado de la verificación
     */
    public function verificarTokenRestablecimiento($token) {
        if (empty($token)) {
            return [
                'exito' => false,
                'mensaje' => 'Token inválido'
            ];
        }
        
        $usuario = $this->usuario_model->obtenerPorToken($token);
        
        if (!$usuario) {
            return [
                'exito' => false,
                'mensaje' => 'Token inválido o expirado'
            ];
        }
        
        return [
            'exito' => true,
            'mensaje' => 'Token válido',
            'usuario_id' => $usuario['id']
        ];
    }
    
    /**
     * Registrar intento fallido de inicio de sesión
     * 
     * @param int $usuario_id ID del usuario
     * @return void
     */
    private function registrarIntentoFallido($usuario_id) {
        // Registrar en tabla de registro_actividades
        // Implementar más adelante
    }
    
    /**
     * Registrar inicio de sesión exitoso
     * 
     * @param int $usuario_id ID del usuario
     * @return void
     */
    private function registrarInicioSesion($usuario_id) {
        // Registrar en tabla de registro_actividades
        // Implementar más adelante
    }
    
    /**
     * Registrar cierre de sesión
     * 
     * @param int $usuario_id ID del usuario
     * @return void
     */
    private function registrarCierreSesion($usuario_id) {
        // Registrar en tabla de registro_actividades
        // Implementar más adelante
    }
}