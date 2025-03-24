<?php
/**
 * Página principal de la aplicación móvil
 * Sistema de Gestión de Créditos y Cobros
 */

// Iniciar sesión
session_start();

// Verificar si el usuario está autenticado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../login.php');
    exit;
}

// Si es administrador, redirigir al panel administrativo
if (isset($_SESSION['usuario_rol']) && $_SESSION['usuario_rol'] === 'administrador') {
    header('Location: ../admin/index.php');
    exit;
}

// Redirigir a la página de cobros (página principal de cobradores)
header('Location: cobros.php');
exit;
