<?php
/**
 * Página principal - Sistema de Gestión de Créditos y Cobros
 * Redirecciona según el rol del usuario
 */

// Iniciar sesión
session_start();

// Verificar si hay sesión activa
if (isset($_SESSION['usuario_id']) && isset($_SESSION['usuario_rol'])) {
    // Redireccionar según el rol
    if ($_SESSION['usuario_rol'] === 'administrador') {
        header('Location: admin/index.php');
        exit;
    } elseif ($_SESSION['usuario_rol'] === 'cobrador') {
        header('Location: mobile/cobros.php');
        exit;
    }
}

// Si no hay sesión o el rol no es válido, redirigir al login
header('Location: login.php');
exit;
