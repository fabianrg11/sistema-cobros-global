<?php
/**
 * Página de cierre de sesión
 * Sistema de Gestión de Créditos y Cobros
 */

// Iniciar sesión
session_start();

// Incluir controlador de autenticación
require_once 'app/controllers/AuthController.php';

// Instanciar controlador
$auth_controller = new AuthController();

// Cerrar sesión
$auth_controller->logout();

// Redireccionar al login
header('Location: login.php');
exit;
