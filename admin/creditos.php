<?php
/**
 * Gestión de Créditos
 * Sistema de Gestión de Créditos y Cobros
 */

// Suprimir advertencias de deprecated
error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);

// Iniciar sesión
session_start();

// Verificar si el usuario está autenticado
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] !== 'administrador') {
    header('Location: ../login.php');
    exit;
}

// Incluir controladores y modelos necesarios
require_once '../app/models/Cliente.php';
require_once '../app/models/Credito.php';
require_once '../app/models/Usuario.php';

// Instanciar modelos
$cliente_model = new Cliente();
$credito_model = new Credito();
$usuario_model = new Usuario();

// Título de la página
$titulo_pagina = "Gestión de Créditos";

// Determinar si estamos filtrando por cliente
$cliente_id = isset($_GET['cliente_id']) ? (int)$_GET['cliente_id'] : null;
$cliente = null;

if ($cliente_id) {
    $cliente = $cliente_model->obtenerPorId($cliente_id);
    if ($cliente) {
        $titulo_pagina = "Créditos de " . $cliente['nombre'] . ' ' . $cliente['apellido'];
    }
}

// Procesar filtros
$filtros = [];
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$por_pagina = 10;

if ($cliente_id) {
    $filtros['cliente_id'] = $cliente_id;
}

if (isset($_GET['estado']) && !empty($_GET['estado'])) {
    $filtros['estado'] = $_GET['estado'];
}

if (isset($_GET['fecha_inicio']) && !empty($_GET['fecha_inicio'])) {
    $filtros['fecha_inicio'] = $_GET['fecha_inicio'];
}

if (isset($_GET['fecha_fin']) && !empty($_GET['fecha_fin'])) {
    $filtros['fecha_fin'] = $_GET['fecha_fin'];
}

if (isset($_GET['busqueda']) && !empty($_GET['busqueda'])) {
    $filtros['busqueda'] = $_GET['busqueda'];
}

// Obtener créditos según filtros
$creditos = $credito_model->obtenerTodos($filtros, $pagina, $por_pagina);
$total_creditos = $credito_model->contarTotal($filtros);
$total_paginas = ceil($total_creditos / $por_pagina);

// Mensajes de operaciones
$mensaje = '';
$tipo_mensaje = '';

if (isset($_SESSION['mensaje'])) {
    $mensaje = $_SESSION['mensaje'];
    $tipo_mensaje = $_SESSION['tipo_mensaje'] ?? 'success';
    unset($_SESSION['mensaje']);
    unset($_SESSION['tipo_mensaje']);
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $titulo_pagina; ?> - Sistema de Cobros</title>
    
    <!-- CSS Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- CSS Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- CSS personalizado -->
    <link rel="stylesheet" href="../assets/css/admin-style.css">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include 'includes/sidebar.php'; ?>
            
            <!-- Contenido principal -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2"><?php echo $titulo_pagina; ?></h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <?php if ($cliente): ?>
                        <a href="clientes.php" class="btn btn-outline-secondary me-2">
                            <i class="fas fa-arrow-left me-1"></i> Volver a Clientes
                        </a>
                        <?php endif; ?>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNuevoCredito" <?php echo $cliente_id ? '' : 'disabled'; ?>>
                            <i class="fas fa-plus me-1"></i> Nuevo Crédito
                        </button>
                    </div>
                </div>
                
                <?php if (!empty($mensaje)): ?>
                <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show" role="alert">
                    <?php echo $mensaje; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
                <?php endif; ?>
                
                <?php if (!$cliente && !$cliente_id): ?>
                <!-- Mensaje para seleccionar cliente primero -->
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    Para crear un nuevo crédito, primero debe <a href="clientes.php" class="alert-link">seleccionar un cliente</a>.
                </div>
                <?php endif; ?>
                
                <!-- Filtros de búsqueda -->
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Filtros de Búsqueda</h6>
                    </div>
                    <div class="card-body">
                        <form action="creditos.php" method="GET" class="row g-3">
                            <?php if ($cliente_id): ?>
                            <input type="hidden" name="cliente_id" value="<?php echo $cliente_id; ?>">
                            <?php endif; ?>
                            
                            <div class="col-md-3">
                                <label for="estado" class="form-label">Estado</label>
                                <select class="form-select" id="estado" name="estado">
                                    <option value="">Todos</option>
                                    <option value="activo" <?php echo (isset($filtros['estado']) && $filtros['estado'] == 'activo') ? 'selected' : ''; ?>>Activo</option>
                                    <option value="pendiente" <?php echo (isset($filtros['estado']) && $filtros['estado'] == 'pendiente') ? 'selected' : ''; ?>>Pendiente</option>
                                    <option value="completado" <?php echo (isset($filtros['estado']) && $filtros['estado'] == 'completado') ? 'selected' : ''; ?>>Completado</option>
                                    <option value="cancelado" <?php echo (isset($filtros['estado']) && $filtros['estado'] == 'cancelado') ? 'selected' : ''; ?>>Cancelado</option>
                                    <option value="mora" <?php echo (isset($filtros['estado']) && $filtros['estado'] == 'mora') ? 'selected' : ''; ?>>En Mora</option>
                                </select>
                            </div>
                            
                            <div class="col-md-3">
                                <label for="fecha_inicio" class="form-label">Fecha Desde</label>
                                <input type="date" class="form-control" id="fecha_inicio" name="fecha_inicio" 
                                       value="<?php echo isset($filtros['fecha_inicio']) ? $filtros['fecha_inicio'] : ''; ?>">
                            </div>
                            
                            <div class="col-md-3">
                                <label for="fecha_fin" class="form-label">Fecha Hasta</label>
                                <input type="date" class="form-control" id="fecha_fin" name="fecha_fin" 
                                       value="<?php echo isset($filtros['fecha_fin']) ? $filtros['fecha_fin'] : ''; ?>">
                            </div>
                            
                            <div class="col-md-3 d-flex align-items-end">
                                <div class="d-grid gap-2 w-100">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search me-1"></i> Filtrar
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Tabla de Créditos -->
                <div class="card shadow mb-4">
                    <div class="card-header py-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 font-weight-bold text-primary">Listado de Créditos</h6>
                        <span class="badge bg-primary"><?php echo $total_creditos; ?> créditos encontrados</span>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <?php if (!$cliente): ?>
                                        <th>Cliente</th>
                                        <?php endif; ?>
                                        <th>Monto Préstamo</th>
                                        <th>Total a Pagar</th>
                                        <th>Cuotas</th>
                                        <th>Fecha Inicio</th>
                                        <th>Fecha Fin</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($creditos)): ?>
                                    <tr>
                                        <td colspan="<?php echo $cliente ? '8' : '9'; ?>" class="text-center">No se encontraron créditos</td>
                                    </tr>
                                    <?php else: ?>
                                    <?php foreach ($creditos as $credito): ?>
                                    <tr>
                                        <td><?php echo $credito['id']; ?></td>
                                        <?php if (!$cliente): ?>
                                        <td>
                                            <a href="creditos.php?cliente_id=<?php echo $credito['cliente_id']; ?>">
                                                <?php echo $credito['cliente_nombre'] . ' ' . $credito['cliente_apellido']; ?>
                                            </a>
                                        </td>
                                        <?php endif; ?>
                                        <td>$<?php echo number_format($credito['monto_prestamo'], 2); ?></td>
                                        <td>$<?php echo number_format($credito['monto_total'], 2); ?></td>
                                        <td><?php echo $credito['numero_cuotas']; ?> x $<?php echo number_format($credito['valor_cuota'], 2); ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($credito['fecha_inicio'])); ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($credito['fecha_fin_estimada'])); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo getStatusColorCredito($credito['estado']); ?>">
                                                <?php echo getStatusLabelCredito($credito['estado']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <button type="button" class="btn btn-info btn-ver-credito" data-id="<?php echo $credito['id']; ?>" title="Ver detalles">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button type="button" class="btn btn-primary btn-editar-credito" data-id="<?php echo $credito['id']; ?>" title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <a href="pagos.php?credito_id=<?php echo $credito['id']; ?>" class="btn btn-success" title="Ver pagos">
                                                    <i class="fas fa-receipt"></i>
                                                </a>
                                                <button type="button" class="btn btn-danger btn-cancelar-credito" data-id="<?php echo $credito['id']; ?>" title="Cancelar crédito">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Paginación -->
                        <?php if ($total_paginas > 1): ?>
                        <nav aria-label="Paginación de créditos">
                            <ul class="pagination justify-content-center mt-4">
                                <li class="page-item <?php echo ($pagina <= 1) ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?pagina=<?php echo $pagina - 1; ?><?php echo isset($filtros['cliente_id']) ? '&cliente_id=' . $filtros['cliente_id'] : ''; ?><?php echo isset($filtros['estado']) ? '&estado=' . $filtros['estado'] : ''; ?><?php echo isset($filtros['fecha_inicio']) ? '&fecha_inicio=' . $filtros['fecha_inicio'] : ''; ?><?php echo isset($filtros['fecha_fin']) ? '&fecha_fin=' . $filtros['fecha_fin'] : ''; ?>" tabindex="-1">Anterior</a>
                                </li>
                                
                                <?php for($i = max(1, $pagina - 2); $i <= min($pagina + 2, $total_paginas); $i++): ?>
                                <li class="page-item <?php echo ($i == $pagina) ? 'active' : ''; ?>">
                                    <a class="page-link" href="?pagina=<?php echo $i; ?><?php echo isset($filtros['cliente_id']) ? '&cliente_id=' . $filtros['cliente_id'] : ''; ?><?php echo isset($filtros['estado']) ? '&estado=' . $filtros['estado'] : ''; ?><?php echo isset($filtros['fecha_inicio']) ? '&fecha_inicio=' . $filtros['fecha_inicio'] : ''; ?><?php echo isset($filtros['fecha_fin']) ? '&fecha_fin=' . $filtros['fecha_fin'] : ''; ?>"><?php echo $i; ?></a>
                                </li>
                                <?php endfor; ?>
                                
                                <li class="page-item <?php echo ($pagina >= $total_paginas) ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?pagina=<?php echo $pagina + 1; ?><?php echo isset($filtros['cliente_id']) ? '&cliente_id=' . $filtros['cliente_id'] : ''; ?><?php echo isset($filtros['estado']) ? '&estado=' . $filtros['estado'] : ''; ?><?php echo isset($filtros['fecha_inicio']) ? '&fecha_inicio=' . $filtros['fecha_inicio'] : ''; ?><?php echo isset($filtros['fecha_fin']) ? '&fecha_fin=' . $filtros['fecha_fin'] : ''; ?>">Siguiente</a>
                                </li>
                            </ul>
                        </nav>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Modal Nuevo Crédito -->
    <div class="modal fade" id="modalNuevoCredito" tabindex="-1" aria-labelledby="modalNuevoCreditoLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalNuevoCreditoLabel">Nuevo Crédito</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <form id="formNuevoCredito" action="procesar_credito.php" method="POST">
                        <input type="hidden" name="accion" value="crear">
                        <input type="hidden" name="cliente_id" value="<?php echo $cliente_id; ?>">
                        <input type="hidden" name="usuario_id" value="<?php echo $_SESSION['usuario_id']; ?>">
                        
                        <!-- Información del Cliente -->
                        <?php if ($cliente): ?>
                        <div class="alert alert-info">
                            <h6>Cliente: <?php echo $cliente['nombre'] . ' ' . $cliente['apellido']; ?></h6>
                            <p class="mb-0">
                                <strong>Identificación:</strong> <?php echo $cliente['identificacion']; ?><br>
                                <strong>Teléfono:</strong> <?php echo $cliente['telefono']; ?><br>
                                <strong>Dirección:</strong> <?php echo $cliente['direccion']; ?>
                            </p>
                        </div>
                        <?php endif; ?>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="monto_prestamo" class="form-label">Monto del Préstamo *</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" class="form-control" id="monto_prestamo" name="monto_prestamo" step="0.01" min="0" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="interes_porcentaje" class="form-label">Interés (%) *</label>
                                <div class="input-group">
                                    <input type="number" class="form-control" id="interes_porcentaje" name="interes_porcentaje" step="0.01" min="0" required>
                                    <span class="input-group-text">%</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="monto_total" class="form-label">Monto Total a Pagar</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" class="form-control" id="monto_total" step="0.01" readonly>
                                </div>
                                <div class="form-text">Préstamo + Interés</div>
                            </div>
                            <div class="col-md-6">
                                <label for="numero_cuotas" class="form-label">Número de Cuotas *</label>
                                <input type="number" class="form-control" id="numero_cuotas" name="numero_cuotas" min="1" required>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="valor_cuota" class="form-label">Valor de cada Cuota</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" class="form-control" id="valor_cuota" step="0.01" readonly>
                                </div>
                                <div class="form-text">Monto Total / Número de Cuotas</div>
                            </div>
                            <div class="col-md-6">
                                <label for="fecha_inicio" class="form-label">Fecha de Inicio *</label>
                                <input type="date" class="form-control" id="fecha_inicio" name="fecha_inicio" required>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="fecha_fin" class="form-label">Fecha de Finalización Estimada</label>
                                <input type="date" class="form-control" id="fecha_fin" readonly>
                                <div class="form-text">Se calcula automáticamente</div>
                            </div>
                            <div class="col-md-6">
                                <label for="cobrador_id" class="form-label">Cobrador Asignado</label>
                                <select class="form-select" id="cobrador_id" name="cobrador_id">
                                    <option value="">Seleccione un cobrador</option>
                                    <?php foreach ($usuario_model->obtenerCobradores() as $cobrador): ?>
                                    <option value="<?php echo $cobrador['id']; ?>" <?php echo ($cliente && $cliente['cobrador_id'] == $cobrador['id']) ? 'selected' : ''; ?>>
                                        <?php echo $cobrador['nombre'] . ' ' . $cobrador['apellido']; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="notas" class="form-label">Notas</label>
                            <textarea class="form-control" id="notas" name="notas" rows="3"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" form="formNuevoCredito" class="btn btn-primary">Guardar Crédito</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal Ver Crédito -->
    <div class="modal fade" id="modalVerCredito" tabindex="-1" aria-labelledby="modalVerCreditoLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalVerCreditoLabel">Detalles del Crédito</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body" id="detalles-credito">
                    <!-- Aquí se cargarán los detalles del crédito vía AJAX -->
                    <div class="text-center">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Cargando...</span>
                        </div>
                        <p class="mt-2">Cargando información...</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    <a href="#" id="btnVerPagos" class="btn btn-success">Ver Pagos</a>
                    <button type="button" id="btnEditarDesdeVer" class="btn btn-primary">Editar Crédito</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal Confirmar Cancelación de Crédito -->
    <div class="modal fade" id="modalConfirmarCancelar" tabindex="-1" aria-labelledby="modalConfirmarCancelarLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalConfirmarCancelarLabel">Confirmar Cancelación de Crédito</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p>¿Estás seguro de que deseas cancelar este crédito? Esta acción marcará el crédito como cancelado.</p>
                    <div class="form-group">
                        <label for="motivo_cancelacion" class="form-label">Motivo de la cancelación</label>
                        <textarea class="form-control" id="motivo_cancelacion" name="motivo_cancelacion" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <form id="formCancelarCredito" action="procesar_credito.php" method="POST">
                        <input type="hidden" name="accion" value="cancelar">
                        <input type="hidden" name="credito_id" id="cancelar_credito_id">
                        <input type="hidden" name="motivo" id="motivo_hidden">
                        <button type="submit" class="btn btn-danger">Confirmar Cancelación</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <!-- JavaScript de Bootstrap -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- JavaScript personalizado -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Cálculos automáticos para el formulario de nuevo crédito
            const montoPrestamo = document.getElementById('monto_prestamo');
            const interesPorcentaje = document.getElementById('interes_porcentaje');
            const montoTotal = document.getElementById('monto_total');
            const numeroCuotas = document.getElementById('numero_cuotas');
            const valorCuota = document.getElementById('valor_cuota');
            const fechaInicio = document.getElementById('fecha_inicio');
            const fechaFin = document.getElementById('fecha_fin');
            
            // Función para calcular montos
            function calcularMontos() {
                const prestamo = parseFloat(montoPrestamo.value) || 0;
                const interes = parseFloat(interesPorcentaje.value) || 0;
                const cuotas = parseInt(numeroCuotas.value) || 1;
                
                // Calcular monto total (préstamo + interés)
                const total = prestamo * (1 + (interes / 100));
                montoTotal.value = total.toFixed(2);
                
                // Calcular valor de cada cuota
                const cuota = total / cuotas;
                valorCuota.value = cuota.toFixed(2);
                
                // Calcular fecha fin estimada
                if (fechaInicio.value) {
                    const inicio = new Date(fechaInicio.value);
                    const fin = new Date(inicio);
                    fin.setDate(fin.getDate() + cuotas);
                    
                    const year = fin.getFullYear();
                    const month = String(fin.getMonth() + 1).padStart(2, '0');
                    const day = String(fin.getDate()).padStart(2, '0');
                    fechaFin.value = `${year}-${month}-${day}`;
                }
            }
            
            // Asignar eventos para cálculos automáticos
            montoPrestamo.addEventListener('input', calcularMontos);
            interesPorcentaje.addEventListener('input', calcularMontos);
            numeroCuotas.addEventListener('input', calcularMontos);
            fechaInicio.addEventListener('change', calcularMontos);
            
            // Establecer fecha de inicio por defecto
            const hoy = new Date();
            const year = hoy.getFullYear();
            const month = String(hoy.getMonth() + 1).padStart(2, '0');
            const day = String(hoy.getDate()).padStart(2, '0');
            fechaInicio.value = `${year}-${month}-${day}`;
            calcularMontos();
            
            // Botones para ver crédito
            document.querySelectorAll('.btn-ver-credito').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    const credito_id = this.getAttribute('data-id');
                    
                    // Mostrar modal
                    const modal = new bootstrap.Modal(document.getElementById('modalVerCredito'));
                    modal.show();
                    
                    // Actualizar enlace de ver pagos
                    document.getElementById('btnVerPagos').href = 'pagos.php?credito_id=' + credito_id;
                    
                    // Cargar detalles (simulado - en producción usaría AJAX)
                    setTimeout(() => {
                        const detallesCredito = document.getElementById('detalles-credito');
                        detallesCredito.innerHTML = '<div class="alert alert-info">Datos del crédito ID #' + credito_id + ' (simulados)</div>' +
                            '<p>En un entorno de producción, aquí se cargarían los detalles completos del crédito vía AJAX.</p>';
                    }, 1000);
                });
            });
            
            // Botones para cancelar crédito
            document.querySelectorAll('.btn-cancelar-credito').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    const credito_id = this.getAttribute('data-id');
                    document.getElementById('cancelar_credito_id').value = credito_id;
                    
                    // Mostrar modal de confirmación
                    const modal = new bootstrap.Modal(document.getElementById('modalConfirmarCancelar'));
                    modal.show();
                });
            });
            
            // Manejar el envío del formulario de cancelación
            document.getElementById('formCancelarCredito').addEventListener('submit', function(e) {
                const motivo = document.getElementById('motivo_cancelacion').value.trim();
                if (!motivo) {
                    e.preventDefault();
                    alert('Por favor, ingresa un motivo para la cancelación.');
                    return false;
                }
                document.getElementById('motivo_hidden').value = motivo;
                return true;
            });
        });
    </script>
</body>
</html>

<?php
/**
 * Funciones auxiliares
 */

// Obtener color según estado del crédito
function getStatusColorCredito($estado) {
    switch ($estado) {
        case 'activo':
            return 'success';
        case 'pendiente':
            return 'info';
        case 'completado':
            return 'primary';
        case 'cancelado':
            return 'secondary';
        case 'mora':
            return 'danger';
        default:
            return 'secondary';
    }
}

// Obtener etiqueta según estado del crédito
function getStatusLabelCredito($estado) {
    switch ($estado) {
        case 'activo':
            return 'Activo';
        case 'pendiente':
            return 'Pendiente';
        case 'completado':
            return 'Completado';
        case 'cancelado':
            return 'Cancelado';
        case 'mora':
            return 'En Mora';
        default:
            return ucfirst($estado);
    }
}