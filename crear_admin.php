<?php
/**
 * Script para crear un usuario administrador
 * Sistema de Gestión de Créditos y Cobros
 */

// Incluir configuración de base de datos
require_once 'app/config/database.php';

// Obtener instancia de la base de datos
$db = Database::getInstance();

// Contraseña sin cifrar para mostrar al usuario
$password_plain = "admin123";

// Cifrar contraseña
$password_hash = password_hash($password_plain, PASSWORD_DEFAULT);

// Verificar si ya existe el usuario admin
$sql_verificar = "SELECT COUNT(*) as total FROM usuarios WHERE email = ?";
$resultado = $db->query($sql_verificar, ["admin@sistema.com"]);
$datos = $resultado->fetch();

if ($datos['total'] > 0) {
    // Actualizar la contraseña del usuario existente
    $sql = "UPDATE usuarios SET password = ? WHERE email = ?";
    $db->query($sql, [$password_hash, "admin@sistema.com"]);
    echo "Usuario administrador actualizado exitosamente. <br>";
} else {
    // Crear nuevo usuario administrador
    $sql = "INSERT INTO usuarios (nombre, apellido, email, password, telefono, rol, estado) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    
    $db->query($sql, [
        "Admin", 
        "Sistema", 
        "admin@sistema.com", 
        $password_hash, 
        "123456789", 
        "administrador", 
        true
    ]);
    echo "Usuario administrador creado exitosamente. <br>";
}

echo "Credenciales de acceso: <br>";
echo "Email: admin@sistema.com <br>";
echo "Contraseña: " . $password_plain . " <br>";
echo "<br>Usa estas credenciales para iniciar sesión.";
