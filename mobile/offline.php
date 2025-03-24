<?php
/**
 * Funcionalidad offline para la aplicación móvil
 * Sistema de Gestión de Créditos y Cobros
 */

// Iniciar sesión
session_start();

// Verificar si el usuario está autenticado
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] !== 'cobrador') {
    header('Location: ../login.php');
    exit;
}

// Obtener cobrador actual
$cobrador_id = $_SESSION['usuario_id'];
$cobrador_nombre = $_SESSION['usuario_nombre'];

// Título de la página
$titulo_pagina = "Modo Sin Conexión";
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
            <h1 class="h4 mb-0">Modo Sin Conexión</h1>
        </div>
    </header>
    
    <!-- Contenido principal -->
    <div class="container my-4">
        <!-- Estado de conexión -->
        <div class="alert alert-warning" id="offline-alert">
            <i class="fas fa-wifi-slash me-2"></i>
            <strong>Sin conexión a Internet</strong>
            <p class="mb-0">Estás trabajando en modo sin conexión. Los datos se guardarán localmente y se sincronizarán cuando vuelvas a tener conexión.</p>
        </div>
        
        <div class="alert alert-success d-none" id="online-alert">
            <i class="fas fa-wifi me-2"></i>
            <strong>Conexión restaurada</strong>
            <p class="mb-0">Tu conexión a Internet se ha restablecido. Los datos se están sincronizando...</p>
        </div>
        
        <!-- Cobros pendientes de sincronizar -->
        <div class="card shadow mb-4">
            <div class="card-header">
                <h5 class="mb-0">Cobros pendientes de sincronizar</h5>
            </div>
            <div class="card-body">
                <div id="cobros-pendientes-container">
                    <div class="text-center py-4" id="loading-cobros">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Cargando...</span>
                        </div>
                        <p class="mt-2">Cargando cobros pendientes...</p>
                    </div>
                    
                    <div id="lista-cobros-pendientes" class="d-none">
                        <!-- Aquí se cargarán los cobros pendientes almacenados localmente -->
                    </div>
                    
                    <div class="alert alert-info d-none" id="no-cobros-pendientes">
                        <i class="fas fa-info-circle me-2"></i>
                        No hay cobros pendientes de sincronizar.
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Botón de sincronización manual -->
        <div class="d-grid gap-2">
            <button class="btn btn-primary" id="btn-sincronizar">
                <i class="fas fa-sync-alt me-2"></i> Sincronizar datos
            </button>
        </div>
        
        <!-- Área de información de sincronización -->
        <div class="card shadow mt-4">
            <div class="card-header">
                <h5 class="mb-0">Estado de sincronización</h5>
            </div>
            <div class="card-body">
                <ul class="list-group" id="sync-status">
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        Última sincronización
                        <span id="last-sync-time">Nunca</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        Cobros sincronizados
                        <span id="synced-count">0</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        Cobros pendientes
                        <span id="pending-count">0</span>
                    </li>
                </ul>
            </div>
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
                <a class="nav-link active text-center" href="offline.php">
                    <i class="fas fa-cloud-upload-alt d-block"></i>
                    Sincronizar
                </a>
                <a class="nav-link text-center" href="perfil.php">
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
            // Elementos DOM
            const offlineAlert = document.getElementById('offline-alert');
            const onlineAlert = document.getElementById('online-alert');
            const btnSincronizar = document.getElementById('btn-sincronizar');
            const loadingCobros = document.getElementById('loading-cobros');
            const listaCobros = document.getElementById('lista-cobros-pendientes');
            const noCobros = document.getElementById('no-cobros-pendientes');
            const lastSyncTime = document.getElementById('last-sync-time');
            const syncedCount = document.getElementById('synced-count');
            const pendingCount = document.getElementById('pending-count');
            
            // Verificar estado de conexión inicial
            updateConnectionStatus();
            
            // Cargar datos de sincronización al inicio
            loadSyncStatus();
            
            // Cargar cobros pendientes
            loadPendingPayments();
            
            // Evento para detectar cambios en la conexión
            window.addEventListener('online', function() {
                updateConnectionStatus();
                mostrarNotificacion('Conexión restaurada', 'La conexión a Internet ha sido restablecida.', 'success');
            });
            
            window.addEventListener('offline', function() {
                updateConnectionStatus();
                mostrarNotificacion('Sin conexión', 'La conexión a Internet se ha perdido. Trabajando en modo offline.', 'warning');
            });
            
            // Botón para sincronizar manualmente
            btnSincronizar.addEventListener('click', function() {
                if (navigator.onLine) {
                    sincronizarDatos();
                } else {
                    mostrarNotificacion('Sin conexión', 'No hay conexión a Internet. No se pueden sincronizar los datos.', 'danger');
                }
            });
            
            // Función para actualizar el estado de conexión en la UI
            function updateConnectionStatus() {
                if (navigator.onLine) {
                    offlineAlert.classList.add('d-none');
                    onlineAlert.classList.remove('d-none');
                    btnSincronizar.disabled = false;
                } else {
                    offlineAlert.classList.remove('d-none');
                    onlineAlert.classList.add('d-none');
                    btnSincronizar.disabled = true;
                }
            }
            
            // Función para mostrar notificaciones
            function mostrarNotificacion(titulo, mensaje, tipo) {
                const toast = document.getElementById('liveToast');
                const toastTitle = document.getElementById('toastTitle');
                const toastMessage = document.getElementById('toastMessage');
                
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
            
            // Función para cargar el estado de sincronización
            function loadSyncStatus() {
                // Obtener datos de localStorage
                const lastSync = localStorage.getItem('lastSyncTime') || 'Nunca';
                const syncedPayments = JSON.parse(localStorage.getItem('syncedPayments')) || [];
                const pendingPayments = JSON.parse(localStorage.getItem('pendingPayments')) || [];
                
                // Actualizar UI
                lastSyncTime.textContent = lastSync === 'Nunca' ? 'Nunca' : new Date(lastSync).toLocaleString();
                syncedCount.textContent = syncedPayments.length;
                pendingCount.textContent = pendingPayments.length;
            }
            
            // Función para cargar cobros pendientes
            function loadPendingPayments() {
                // Simulamos una carga
                setTimeout(() => {
                    // Obtener cobros pendientes de localStorage
                    const pendingPayments = JSON.parse(localStorage.getItem('pendingPayments')) || [];
                    
                    // Actualizar UI
                    loadingCobros.classList.add('d-none');
                    
                    if (pendingPayments.length === 0) {
                        noCobros.classList.remove('d-none');
                    } else {
                        listaCobros.classList.remove('d-none');
                        
                        // Construir lista de cobros pendientes
                        let html = '';
                        pendingPayments.forEach((pago, index) => {
                            html += `
                                <div class="card mb-3">
                                    <div class="card-body">
                                        <h5 class="card-title">${pago.cliente_nombre}</h5>
                                        <p class="card-text">
                                            <strong>Monto:</strong> $${pago.monto}<br>
                                            <strong>Fecha:</strong> ${new Date(pago.fecha_pago).toLocaleString()}<br>
                                            <strong>Estado:</strong> <span class="badge bg-warning text-dark">Pendiente de sincronizar</span>
                                        </p>
                                        <button class="btn btn-sm btn-danger" onclick="eliminarPagoPendiente(${index})">
                                            <i class="fas fa-trash"></i> Eliminar
                                        </button>
                                    </div>
                                </div>
                            `;
                        });
                        
                        listaCobros.innerHTML = html;
                    }
                }, 1000);
            }
            
            // Función para sincronizar datos
            function sincronizarDatos() {
                // Mostrar loader
                btnSincronizar.disabled = true;
                btnSincronizar.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Sincronizando...';
                
                // Obtener cobros pendientes de localStorage
                const pendingPayments = JSON.parse(localStorage.getItem('pendingPayments')) || [];
                
                // Simular sincronización (en una implementación real, aquí se enviarían los datos al servidor)
                setTimeout(() => {
                    // Actualizar localStorage
                    localStorage.setItem('lastSyncTime', new Date().toISOString());
                    localStorage.setItem('pendingPayments', JSON.stringify([]));
                    
                    // Obtener cobros ya sincronizados
                    const syncedPayments = JSON.parse(localStorage.getItem('syncedPayments')) || [];
                    
                    // Agregar los nuevos cobros sincronizados
                    localStorage.setItem('syncedPayments', JSON.stringify([...syncedPayments, ...pendingPayments]));
                    
                    // Actualizar UI
                    loadSyncStatus();
                    loadPendingPayments();
                    
                    // Restaurar botón
                    btnSincronizar.disabled = false;
                    btnSincronizar.innerHTML = '<i class="fas fa-sync-alt me-2"></i> Sincronizar datos';
                    
                    // Mostrar notificación
                    mostrarNotificacion('Sincronización completada', `Se han sincronizado ${pendingPayments.length} cobros.`, 'success');
                }, 2000);
            }
            
            // Función global para eliminar pagos pendientes
            window.eliminarPagoPendiente = function(index) {
                if (confirm('¿Estás seguro de eliminar este cobro pendiente? Esta acción no se puede deshacer.')) {
                    // Obtener cobros pendientes
                    const pendingPayments = JSON.parse(localStorage.getItem('pendingPayments')) || [];
                    
                    // Eliminar el cobro
                    pendingPayments.splice(index, 1);
                    
                    // Actualizar localStorage
                    localStorage.setItem('pendingPayments', JSON.stringify(pendingPayments));
                    
                    // Actualizar UI
                    loadSyncStatus();
                    loadPendingPayments();
                    
                    // Mostrar notificación
                    mostrarNotificacion('Cobro eliminado', 'El cobro pendiente ha sido eliminado.', 'success');
                }
            };
        });
    </script>
</body>
</html>
