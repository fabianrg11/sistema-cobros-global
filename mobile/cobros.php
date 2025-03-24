<?php
/**
 * Página principal de cobros para la app móvil
 * Sistema de Gestión de Créditos y Cobros
 */

// Iniciar sesión
session_start();

// Verificar si el usuario está autenticado
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] !== 'cobrador') {
    header('Location: ../login.php');
    exit;
}

// Incluir controladores - CORREGIDO: unificar la forma de incluir los controladores
require_once '../app/controllers/PagoController.php';
require_once '../app/controllers/ClienteController.php';

// Instanciar controladores
$pago_controller = new PagoController();
$cliente_controller = new ClienteController();

// Obtener cobrador actual
$cobrador_id = $_SESSION['usuario_id'];
$cobrador_nombre = $_SESSION['usuario_nombre'];
$cobrador_zona = $_SESSION['usuario_zona'] ?? '';

// Obtener fecha actual o la especificada
$fecha = isset($_GET['fecha']) ? $_GET['fecha'] : date('Y-m-d');

// Obtener pagos pendientes para hoy
$pagos_pendientes = $pago_controller->obtenerPagosPendientesCobrador($cobrador_id, $fecha);

// Agrupar pagos por categoría
$pagos_al_dia = [];
$pagos_atrasados = [];
$pagos_criticos = [];

foreach ($pagos_pendientes as $pago) {
    $dias_atraso = (int)$pago['dias_atraso'];
    
    if ($dias_atraso <= 0) {
        $pagos_al_dia[] = $pago;
    } elseif ($dias_atraso <= 3) {
        $pagos_atrasados[] = $pago;
    } else {
        $pagos_criticos[] = $pago;
    }
}

// Contar totales
$total_pendientes = count($pagos_pendientes);
$total_completados = 0; // Implementar conteo de completados

// Título de la página
$titulo_pagina = "Cobros del día";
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
        <div class="container d-flex justify-content-between align-items-center">
            <h1 class="h4 mb-0">Sistema de Cobros</h1>
            <div class="date-display">
                <?php echo date('d/m/Y', strtotime($fecha)); ?>
            </div>
        </div>
    </header>
    
    <!-- Barra de búsqueda -->
    <div class="search-bar bg-light py-2 sticky-top">
        <div class="container">
            <div class="input-group">
                <input type="search" id="buscarCliente" class="form-control" placeholder="Buscar cliente...">
                <button class="btn btn-outline-secondary" type="button">
                    <i class="fas fa-search"></i>
                </button>
            </div>
        </div>
    </div>
    
    <!-- Contador de cobros -->
    <div class="container my-3">
        <div class="row">
            <div class="col">
                <h2 class="h5 mb-3">Tus cobros de hoy</h2>
                <div class="d-flex justify-content-between mb-3">
                    <span class="badge bg-primary rounded-pill py-2 px-3"><?php echo $total_pendientes; ?> pendientes</span>
                    <span class="badge bg-success rounded-pill py-2 px-3"><?php echo $total_completados; ?> completados</span>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Lista de cobros -->
    <div class="container mb-5 pb-5">
        <!-- Cobros Al día -->
        <?php if (!empty($pagos_al_dia)): ?>
        <div class="card mb-3">
            <div class="card-header bg-success bg-opacity-10">
                <div class="d-flex align-items-center">
                    <div class="me-2">
                        <span class="status-dot bg-success"></span>
                    </div>
                    <span class="fw-bold">Al día</span>
                </div>
            </div>
            <?php foreach ($pagos_al_dia as $pago): ?>
            <div class="card mb-0 border-0">
                <div class="card-body cliente-item py-2" data-cliente-id="<?php echo $pago['cliente_id']; ?>">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h3 class="h6 mb-0 fw-bold"><?php echo $pago['cliente_nombre'] . ' ' . $pago['cliente_apellido']; ?></h3>
                            <p class="text-muted small mb-1">
                                <i class="fas fa-map-marker-alt me-1"></i> <?php echo $pago['direccion']; ?>
                            </p>
                            <p class="text-muted small mb-1">
                                <i class="fas fa-phone me-1"></i> <?php echo $pago['telefono']; ?>
                            </p>
                        </div>
                        <div class="text-end">
                            <p class="text-primary fw-bold mb-0">$<?php echo number_format($pago['monto'], 2); ?></p>
                            <small class="text-muted">Cuota <?php echo $pago['numero_cuota']; ?> de <?php echo $pago['numero_cuotas']; ?></small>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between mt-2">
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-outline-secondary btn-phone" data-phone="<?php echo $pago['telefono']; ?>">
                                <i class="fas fa-phone"></i>
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-map" data-address="<?php echo urlencode($pago['direccion']); ?>">
                                <i class="fas fa-map"></i>
                            </button>
                        </div>
                        <button type="button" class="btn btn-primary btn-cobrar" data-bs-toggle="modal" data-bs-target="#modalCobro" data-pago-id="<?php echo $pago['id']; ?>" data-cliente-nombre="<?php echo $pago['cliente_nombre'] . ' ' . $pago['cliente_apellido']; ?>" data-monto="<?php echo $pago['monto']; ?>">
                            Cobrar
                        </button>
                    </div>
                </div>
            </div>
            <hr class="my-0">
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <!-- Cobros Atrasados -->
        <?php if (!empty($pagos_atrasados)): ?>
        <div class="card mb-3">
            <div class="card-header bg-warning bg-opacity-10">
                <div class="d-flex align-items-center">
                    <div class="me-2">
                        <span class="status-dot bg-warning"></span>
                    </div>
                    <span class="fw-bold">Atrasado (1-3 días)</span>
                </div>
            </div>
            <?php foreach ($pagos_atrasados as $pago): ?>
            <div class="card mb-0 border-0">
                <div class="card-body cliente-item py-2" data-cliente-id="<?php echo $pago['cliente_id']; ?>">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h3 class="h6 mb-0 fw-bold"><?php echo $pago['cliente_nombre'] . ' ' . $pago['cliente_apellido']; ?></h3>
                            <p class="text-muted small mb-1">
                                <i class="fas fa-map-marker-alt me-1"></i> <?php echo $pago['direccion']; ?>
                            </p>
                            <p class="text-muted small mb-1">
                                <i class="fas fa-phone me-1"></i> <?php echo $pago['telefono']; ?>
                            </p>
                            <p class="text-warning small mb-0">
                                <i class="fas fa-exclamation-circle me-1"></i> <?php echo $pago['dias_atraso']; ?> día(s) de atraso
                            </p>
                        </div>
                        <div class="text-end">
                            <p class="text-primary fw-bold mb-0">$<?php echo number_format($pago['monto'], 2); ?></p>
                            <small class="text-muted">Cuota <?php echo $pago['numero_cuota']; ?> de <?php echo $pago['numero_cuotas']; ?></small>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between mt-2">
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-outline-secondary btn-phone" data-phone="<?php echo $pago['telefono']; ?>">
                                <i class="fas fa-phone"></i>
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-map" data-address="<?php echo urlencode($pago['direccion']); ?>">
                                <i class="fas fa-map"></i>
                            </button>
                        </div>
                        <button type="button" class="btn btn-primary btn-cobrar" data-bs-toggle="modal" data-bs-target="#modalCobro" data-pago-id="<?php echo $pago['id']; ?>" data-cliente-nombre="<?php echo $pago['cliente_nombre'] . ' ' . $pago['cliente_apellido']; ?>" data-monto="<?php echo $pago['monto']; ?>">
                            Cobrar
                        </button>
                    </div>
                </div>
            </div>
            <hr class="my-0">
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <!-- Cobros Críticos -->
        <?php if (!empty($pagos_criticos)): ?>
        <div class="card mb-3">
            <div class="card-header bg-danger bg-opacity-10">
                <div class="d-flex align-items-center">
                    <div class="me-2">
                        <span class="status-dot bg-danger"></span>
                    </div>
                    <span class="fw-bold">Crítico (4+ días)</span>
                </div>
            </div>
            <?php foreach ($pagos_criticos as $pago): ?>
            <div class="card mb-0 border-0">
                <div class="card-body cliente-item py-2" data-cliente-id="<?php echo $pago['cliente_id']; ?>">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h3 class="h6 mb-0 fw-bold"><?php echo $pago['cliente_nombre'] . ' ' . $pago['cliente_apellido']; ?></h3>
                            <p class="text-muted small mb-1">
                                <i class="fas fa-map-marker-alt me-1"></i> <?php echo $pago['direccion']; ?>
                            </p>
                            <p class="text-muted small mb-1">
                                <i class="fas fa-phone me-1"></i> <?php echo $pago['telefono']; ?>
                            </p>
                            <p class="text-danger small mb-0">
                                <i class="fas fa-exclamation-triangle me-1"></i> <?php echo $pago['dias_atraso']; ?> día(s) de atraso
                            </p>
                        </div>
                        <div class="text-end">
                            <p class="text-primary fw-bold mb-0">$<?php echo number_format($pago['monto'], 2); ?></p>
                            <small class="text-muted">Cuota <?php echo $pago['numero_cuota']; ?> de <?php echo $pago['numero_cuotas']; ?></small>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between mt-2">
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-outline-secondary btn-phone" data-phone="<?php echo $pago['telefono']; ?>">
                                <i class="fas fa-phone"></i>
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-map" data-address="<?php echo urlencode($pago['direccion']); ?>">
                                <i class="fas fa-map"></i>
                            </button>
                        </div>
                        <button type="button" class="btn btn-primary btn-cobrar" data-bs-toggle="modal" data-bs-target="#modalCobro" data-pago-id="<?php echo $pago['id']; ?>" data-cliente-nombre="<?php echo $pago['cliente_nombre'] . ' ' . $pago['cliente_apellido']; ?>" data-monto="<?php echo $pago['monto']; ?>">
                            Cobrar
                        </button>
                    </div>
                </div>
            </div>
            <hr class="my-0">
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <?php if (empty($pagos_pendientes)): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i> No hay cobros pendientes para el día de hoy.
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Barra de navegación inferior -->
    <nav class="navbar navbar-dark bg-primary fixed-bottom">
        <div class="container-fluid">
            <div class="navbar-nav flex-row justify-content-around w-100">
                <a class="nav-link active text-center" href="cobros.php">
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
                <a class="nav-link text-center" href="perfil.php">
                    <i class="fas fa-user d-block"></i>
                    Perfil
                </a>
            </div>
        </div>
    </nav>
    
    <!-- Modal de Cobro -->
    <div class="modal fade" id="modalCobro" tabindex="-1" aria-labelledby="modalCobroLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalCobroLabel">Registrar Cobro</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <form id="formCobro" action="../api/cobros.php" method="POST">
                        <input type="hidden" id="pagoId" name="pago_id">
                        <input type="hidden" id="cobradorId" name="cobrador_id" value="<?php echo $cobrador_id; ?>">
                        <input type="hidden" id="latitud" name="latitud">
                        <input type="hidden" id="longitud" name="longitud">
                        
                        <div class="mb-3">
                            <label for="clienteNombre" class="form-label">Cliente</label>
                            <input type="text" class="form-control" id="clienteNombre" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label for="montoAPagar" class="form-label">Monto a Pagar</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" class="form-control" id="montoAPagar" name="monto" step="0.01" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="metodoPago" class="form-label">Método de Pago</label>
                            <select class="form-select" id="metodoPago" name="metodo_pago" required>
                                <option value="efectivo" selected>Efectivo</option>
                                <option value="transferencia">Transferencia</option>
                                <option value="otro">Otro</option>
                            </select>
                        </div>
                        
                        <div id="seccionTransferencia" class="mb-3 d-none">
                            <label for="codigoTransaccion" class="form-label">Código de Transacción</label>
                            <input type="text" class="form-control" id="codigoTransaccion" name="codigo_transaccion">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-success" id="btnRegistrarPago">
                        <i class="fas fa-check-circle me-1"></i> Registrar Pago
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal de Cliente No Encontrado -->
    <div class="modal fade" id="modalNoEncontrado" tabindex="-1" aria-labelledby="modalNoEncontradoLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalNoEncontradoLabel">Cliente No Encontrado</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <form id="formNoEncontrado" action="../api/visitas.php" method="POST">
                        <input type="hidden" id="pagoIdNoEncontrado" name="pago_id">
                        <input type="hidden" id="cobradorIdNoEncontrado" name="cobrador_id" value="<?php echo $cobrador_id; ?>">
                        
                        <div class="mb-3">
                            <label for="clienteNoEncontrado" class="form-label">Cliente</label>
                            <input type="text" class="form-control" id="clienteNoEncontrado" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label for="notaNoEncontrado" class="form-label">Nota</label>
                            <textarea class="form-control" id="notaNoEncontrado" name="nota" rows="3" placeholder="Ingrese una nota sobre la situación..."></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-warning" id="btnRegistrarNoEncontrado">
                        <i class="fas fa-user-slash me-1"></i> Registrar No Encontrado
                    </button>
                </div>
            </div>
        </div>
    </div>
    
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
            const formCobro = document.getElementById('formCobro');
            const formNoEncontrado = document.getElementById('formNoEncontrado');
            const btnRegistrarPago = document.getElementById('btnRegistrarPago');
            const btnRegistrarNoEncontrado = document.getElementById('btnRegistrarNoEncontrado');
            const metodoPagoSelect = document.getElementById('metodoPago');
            const seccionTransferencia = document.getElementById('seccionTransferencia');
            const buscarInput = document.getElementById('buscarCliente');
            const clienteItems = document.querySelectorAll('.cliente-item');
            const latitudInput = document.getElementById('latitud');
            const longitudInput = document.getElementById('longitud');
            
            // Modal de cobro
            const modalCobro = document.getElementById('modalCobro');
            if (modalCobro) {
                modalCobro.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    const pagoId = button.getAttribute('data-pago-id');
                    const clienteNombre = button.getAttribute('data-cliente-nombre');
                    const monto = button.getAttribute('data-monto');
                    
                    document.getElementById('pagoId').value = pagoId;
                    document.getElementById('clienteNombre').value = clienteNombre;
                    document.getElementById('montoAPagar').value = monto;
                    
                    // Obtener ubicación actual
                    obtenerUbicacion();
                });
            }
            
            // Modal de cliente no encontrado
            const modalNoEncontrado = document.getElementById('modalNoEncontrado');
            document.querySelectorAll('.btn-cobrar').forEach(btn => {
                // Agregar opción "No encontrado" con menú contextual
                btn.addEventListener('contextmenu', function(e) {
                    e.preventDefault();
                    
                    const pagoId = this.getAttribute('data-pago-id');
                    const clienteNombre = this.getAttribute('data-cliente-nombre');
                    
                    document.getElementById('pagoIdNoEncontrado').value = pagoId;
                    document.getElementById('clienteNoEncontrado').value = clienteNombre;
                    
                    // Mostrar modal de no encontrado
                    const modal = new bootstrap.Modal(modalNoEncontrado);
                    modal.show();
                });
            });
            
            // Detectar cambio en método de pago
            if (metodoPagoSelect) {
                metodoPagoSelect.addEventListener('change', function() {
                    if (this.value === 'transferencia') {
                        seccionTransferencia.classList.remove('d-none');
                    } else {
                        seccionTransferencia.classList.add('d-none');
                    }
                });
            }
            
            // Búsqueda de clientes
            if (buscarInput) {
                buscarInput.addEventListener('input', function() {
                    const busqueda = this.value.toLowerCase();
                    
                    clienteItems.forEach(item => {
                        const nombre = item.querySelector('h3').textContent.toLowerCase();
                        const direccion = item.querySelector('p:nth-child(2)').textContent.toLowerCase();
                        
                        if (nombre.includes(busqueda) || direccion.includes(busqueda)) {
                            item.closest('.card').style.display = '';
                        } else {
                            item.closest('.card').style.display = 'none';
                        }
                    });
                });
            }
            
            // Botones de teléfono
            document.querySelectorAll('.btn-phone').forEach(btn => {
                btn.addEventListener('click', function() {
                    const phone = this.getAttribute('data-phone');
                    window.location.href = 'tel:' + phone;
                });
            });
            
            // Botones de mapa
            document.querySelectorAll('.btn-map').forEach(btn => {
                btn.addEventListener('click', function() {
                    const address = this.getAttribute('data-address');
                    window.open('https://maps.google.com/?q=' + address, '_blank');
                });
            });
            
            // Registrar pago
            if (btnRegistrarPago) {
                btnRegistrarPago.addEventListener('click', function() {
                    if (formCobro.checkValidity()) {
                        // Convertir formulario a JSON
                        const formData = new FormData(formCobro);
                        const jsonData = {};
                        formData.forEach((value, key) => {
                            jsonData[key] = value;
                        });
                        
                        // Enviar datos con Fetch API
                        fetch('../api/cobros.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify(jsonData)
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.exito) {
                                // Cerrar modal
                                const modal = bootstrap.Modal.getInstance(modalCobro);
                                modal.hide();
                                
                                // Mostrar notificación
                                mostrarNotificacion('¡Pago registrado!', data.mensaje, 'success');
                                
                                // Recargar página después de 2 segundos
                                setTimeout(() => {
                                    window.location.reload();
                                }, 2000);
                            } else {
                                mostrarNotificacion('Error', data.mensaje, 'danger');
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            mostrarNotificacion('Error', 'Ocurrió un error al procesar el pago', 'danger');
                        });
                    } else {
                        formCobro.reportValidity();
                    }
                });
            }
            
            // Registrar cliente no encontrado
            if (btnRegistrarNoEncontrado) {
                btnRegistrarNoEncontrado.addEventListener('click', function() {
                    if (formNoEncontrado.checkValidity()) {
                        // Convertir formulario a JSON
                        const formData = new FormData(formNoEncontrado);
                        const jsonData = {};
                        formData.forEach((value, key) => {
                            jsonData[key] = value;
                        });
                        
                        // Enviar datos con Fetch API
                        fetch('../api/visitas.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify(jsonData)
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.exito) {
                                // Cerrar modal
                                const modal = bootstrap.Modal.getInstance(modalNoEncontrado);
                                modal.hide();
                                
                                // Mostrar notificación
                                mostrarNotificacion('Visita registrada', data.mensaje, 'warning');
                                
                                // Marcar visualmente como visitado pero no cobrado
                                const clienteItem = document.querySelector(`[data-pago-id="${jsonData.pago_id}"]`).closest('.cliente-item');
                                if (clienteItem) {
                                    clienteItem.classList.add('visitado-no-encontrado');
                                }
                            } else {
                                mostrarNotificacion('Error', data.mensaje, 'danger');
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            mostrarNotificacion('Error', 'Ocurrió un error al registrar la visita', 'danger');
                        });
                    } else {
                        formNoEncontrado.reportValidity();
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
            
            // Función para obtener ubicación
            function obtenerUbicacion() {
                if (navigator.geolocation) {
                    navigator.geolocation.getCurrentPosition(
                        function(position) {
                            latitudInput.value = position.coords.latitude;
                            longitudInput.value = position.coords.longitude;
                        },
                        function(error) {
                            console.warn("Error de geolocalización:", error.message);
                        }
                    );
                }
            }
            
            // Verificar conexión a internet
            window.addEventListener('online', function() {
                mostrarNotificacion('Conexión restablecida', 'Estás conectado a internet nuevamente', 'success');
                
                // Sincronizar datos guardados offline
                sincronizarDatos();
            });
            
            window.addEventListener('offline', function() {
                mostrarNotificacion('Sin conexión', 'Trabajando en modo offline. Los cobros se guardarán localmente', 'warning');
            });
            
            // Función para sincronizar datos offline
            function sincronizarDatos() {
                // Implementar sincronización de localStorage
                // Esta funcionalidad se implementará más adelante
                console.log('Sincronización iniciada');
                
                // Obtener datos guardados localmente
                const pagosPendientes = JSON.parse(localStorage.getItem('pagosPendientes') || '[]');
                
                if (pagosPendientes.length === 0) {
                    console.log('No hay pagos pendientes para sincronizar');
                    return;
                }
                
                // Aquí iría la lógica para sincronizar con el servidor
                console.log(`Hay ${pagosPendientes.length} pagos pendientes de sincronizar`);
            }
            
            // Comportamiento específico para PWA
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.register('../service-worker.js')
                    .then(reg => console.log('Service Worker registrado', reg))
                    .catch(err => console.log('Error al registrar Service Worker', err));
            }
        });
    </script>
</body>
</html>