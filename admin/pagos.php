<?php
/**
 * Gestión de Pagos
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

// Incluir modelos necesarios
require_once '../app/models/Pago.php';
require_once '../app/models/Credito.php';
require_once '../app/models/Cliente.php';
require_once '../app/models/Usuario.php';

// Instanciar modelos
$pago_model = new Pago();
$credito_model = new Credito();
$cliente_model = new Cliente();
$usuario_model = new Usuario();

// Título de la página
$titulo_pagina = "Gestión de Pagos";

// Determinar si estamos filtrando por crédito o cliente
$credito_id = isset($_GET['credito_id']) ? (int)$_GET['credito_id'] : null;
$cliente_id = isset($_GET['cliente_id']) ? (int)$_GET['cliente_id'] : null;

$credito = null;
$cliente = null;

if ($credito_id) {
    $credito = $credito_model->obtenerPorId($credito_id);
    if ($credito) {
        $cliente = $cliente_model->obtenerPorId($credito['cliente_id']);
        $titulo_pagina = "Pagos del Crédito #" . $credito_id;
    }
} elseif ($cliente_id) {
    $cliente = $cliente_model->obtenerPorId($cliente_id);
    if ($cliente) {
        $titulo_pagina = "Pagos de " . $cliente['nombre'] . ' ' . $cliente['apellido'];
    }
}

// Procesar filtros
$filtros = [];
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$por_pagina = 20;

if ($credito_id) {
    $filtros['credito_id'] = $credito_id;
}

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

if (isset($_GET['cobrador_id']) && !empty($_GET['cobrador_id'])) {
    $filtros['cobrador_id'] = $_GET['cobrador_id'];
}

// Para este ejemplo, usaremos un método simple de obtención de pagos
// En una implementación completa, deberías crear métodos adecuados en el modelo Pago
$pagos = [];
$total_pagos = 0;
$total_paginas = 1;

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
                        <?php if ($credito || $cliente): ?>
                        <a href="<?php echo $credito ? 'creditos.php' . ($cliente ? '?cliente_id=' . $cliente['id'] : '') : 'clientes.php'; ?>" class="btn btn-outline-secondary me-2">
                            <i class="fas fa-arrow-left me-1"></i> Volver
                        </a>
                        <?php endif; ?>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNuevoPago" <?php echo (!$credito && !$cliente) ? 'disabled' : ''; ?>>
                            <i class="fas fa-plus me-1"></i> Registrar Pago
                        </button>
                    </div>
                </div>
                
                <?php if (!empty($mensaje)): ?>
                <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show" role="alert">
                    <?php echo $mensaje; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
                <?php endif; ?>
                
                <?php if ($credito): ?>
                <!-- Información del Crédito -->
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Información del Crédito</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Cliente:</strong> <?php echo $cliente['nombre'] . ' ' . $cliente['apellido']; ?></p>
                                <p><strong>Monto del Préstamo:</strong> $<?php echo number_format($credito['monto_prestamo'], 2); ?></p>
                                <p><strong>Monto Total:</strong> $<?php echo number_format($credito['monto_total'], 2); ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Fecha de Inicio:</strong> <?php echo date('d/m/Y', strtotime($credito['fecha_inicio'])); ?></p>
                                <p><strong>Estado:</strong> <span class="badge bg-<?php echo getStatusColorCredito($credito['estado']); ?>"><?php echo getStatusLabelCredito($credito['estado']); ?></span></p>
                                <p><strong>Cuotas:</strong> <?php echo $credito['numero_cuotas']; ?> x $<?php echo number_format($credito['valor_cuota'], 2); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                <?php elseif ($cliente): ?>
                <!-- Información del Cliente -->
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Información del Cliente</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Nombre:</strong> <?php echo $cliente['nombre'] . ' ' . $cliente['apellido']; ?></p>
                                <p><strong>Teléfono:</strong> <?php echo $cliente['telefono']; ?></p>
                                <p><strong>Estado:</strong> <span class="badge bg-<?php echo getStatusColorCliente($cliente['estado']); ?>"><?php echo getStatusLabelCliente($cliente['estado']); ?></span></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Dirección:</strong> <?php echo $cliente['direccion']; ?></p>
                                <p><strong>Zona:</strong> <?php echo $cliente['zona']; ?></p>
                                <p><strong>Identificación:</strong> <?php echo $cliente['identificacion']; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Filtros de búsqueda -->
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Filtros de Búsqueda</h6>
                    </div>
                    <div class="card-body">
                        <form action="pagos.php" method="GET" class="row g-3">
                            <?php if ($credito_id): ?>
                            <input type="hidden" name="credito_id" value="<?php echo $credito_id; ?>">
                            <?php endif; ?>
                            <?php if ($cliente_id): ?>
                            <input type="hidden" name="cliente_id" value="<?php echo $cliente_id; ?>">
                            <?php endif; ?>
                            
                            <div class="col-md-3">
                                <label for="estado" class="form-label">Estado</label>
                                <select class="form-select" id="estado" name="estado">
                                    <option value="">Todos</option>
                                    <option value="pendiente" <?php echo (isset($filtros['estado']) && $filtros['estado'] == 'pendiente') ? 'selected' : ''; ?>>Pendiente</option>
                                    <option value="pagado" <?php echo (isset($filtros['estado']) && $filtros['estado'] == 'pagado') ? 'selected' : ''; ?>>Pagado</option>
                                    <option value="atrasado" <?php echo (isset($filtros['estado']) && $filtros['estado'] == 'atrasado') ? 'selected' : ''; ?>>Atrasado</option>
                                    <option value="condonado" <?php echo (isset($filtros['estado']) && $filtros['estado'] == 'condonado') ? 'selected' : ''; ?>>Condonado</option>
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
                            
                            <?php if (!$credito_id && !$cliente_id): ?>
                            <div class="col-md-3">
                                <label for="cobrador_id" class="form-label">Cobrador</label>
                                <select class="form-select" id="cobrador_id" name="cobrador_id">
                                    <option value="">Todos</option>
                                    <?php foreach ($usuario_model->obtenerCobradores() as $cobrador): ?>
                                    <option value="<?php echo $cobrador['id']; ?>" <?php echo (isset($filtros['cobrador_id']) && $filtros['cobrador_id'] == $cobrador['id']) ? 'selected' : ''; ?>>
                                        <?php echo $cobrador['nombre'] . ' ' . $cobrador['apellido']; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>
                            
                            <div class="<?php echo (!$credito_id && !$cliente_id) ? 'col-md-12' : 'col-md-3'; ?> d-flex align-items-end">
                                <div class="d-grid gap-2 w-100">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search me-1"></i> Filtrar
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Mensaje de Demo -->
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Pantalla de Demostración:</strong> Esta es una versión simplificada de la gestión de pagos. 
                    En una implementación completa, se mostrarían todos los pagos con filtros y paginación.
                </div>
                
                <!-- Tabla de Ejemplo de Pagos -->
                <div class="card shadow mb-4">
                    <div class="card-header py-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 font-weight-bold text-primary">Listado de Pagos</h6>
                    </div>
                    <div class="card-body">
                        <!-- Datos de ejemplo -->
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <?php if (!$cliente_id && !$credito_id): ?>
                                        <th>Cliente</th>
                                        <?php endif; ?>
                                        <?php if (!$credito_id): ?>
                                        <th>Crédito</th>
                                        <?php endif; ?>
                                        <th>Cuota</th>
                                        <th>Monto</th>
                                        <th>Fecha Programada</th>
                                        <th>Fecha Pago</th>
                                        <th>Cobrador</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Fila de ejemplo 1 -->
                                    <tr>
                                        <td>1</td>
                                        <?php if (!$cliente_id && !$credito_id): ?>
                                        <td>Juan Pérez</td>
                                        <?php endif; ?>
                                        <?php if (!$credito_id): ?>
                                        <td><a href="creditos.php?credito_id=1">Crédito #1</a></td>
                                        <?php endif; ?>
                                        <td>1 de 10</td>
                                        <td>$100.00</td>
                                        <td>01/03/2023</td>
                                        <td>01/03/2023</td>
                                        <td>Carlos Rodríguez</td>
                                        <td><span class="badge bg-success">Pagado</span></td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <button type="button" class="btn btn-info" title="Ver detalles">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button type="button" class="btn btn-primary" title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <?php if ($credito_id || $cliente_id): ?>
                                                <button type="button" class="btn btn-secondary" title="Generar comprobante">
                                                    <i class="fas fa-file-pdf"></i>
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <!-- Fila de ejemplo 2 -->
                                    <tr>
                                        <td>2</td>
                                        <?php if (!$cliente_id && !$credito_id): ?>
                                        <td>Juan Pérez</td>
                                        <?php endif; ?>
                                        <?php if (!$credito_id): ?>
                                        <td><a href="creditos.php?credito_id=1">Crédito #1</a></td>
                                        <?php endif; ?>
                                        <td>2 de 10</td>
                                        <td>$100.00</td>
                                        <td>01/04/2023</td>
                                        <td>-</td>
                                        <td>-</td>
                                        <td><span class="badge bg-warning text-dark">Pendiente</span></td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <button type="button" class="btn btn-info" title="Ver detalles">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button type="button" class="btn btn-success" title="Registrar pago" data-bs-toggle="modal" data-bs-target="#modalRegistrarPago">
                                                    <i class="fas fa-money-bill-wave"></i>
                                                </button>
                                                <button type="button" class="btn btn-warning" title="Marcar como atrasado">
                                                    <i class="fas fa-exclamation-triangle"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <!-- Fila de ejemplo 3 -->
                                    <tr>
                                        <td>3</td>
                                        <?php if (!$cliente_id && !$credito_id): ?>
                                        <td>María López</td>
                                        <?php endif; ?>
                                        <?php if (!$credito_id): ?>
                                        <td><a href="creditos.php?credito_id=2">Crédito #2</a></td>
                                        <?php endif; ?>
                                        <td>1 de 12</td>
                                        <td>$150.00</td>
                                        <td>15/02/2023</td>
                                        <td>18/02/2023</td>
                                        <td>Laura Sánchez</td>
                                        <td><span class="badge bg-success">Pagado</span></td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <button type="button" class="btn btn-info" title="Ver detalles">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button type="button" class="btn btn-primary" title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <?php if ($credito_id || $cliente_id): ?>
                                                <button type="button" class="btn btn-secondary" title="Generar comprobante">
                                                    <i class="fas fa-file-pdf"></i>
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Modal Nuevo Pago -->
    <div class="modal fade" id="modalNuevoPago" tabindex="-1" aria-labelledby="modalNuevoPagoLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalNuevoPagoLabel">Registrar Nuevo Pago</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <form id="formNuevoPago" action="procesar_pago.php" method="POST">
                        <input type="hidden" name="accion" value="crear">
                        
                        <?php if ($credito): ?>
                        <input type="hidden" name="credito_id" value="<?php echo $credito['id']; ?>">
                        <input type="hidden" name="cliente_id" value="<?php echo $cliente['id']; ?>">
                        <div class="alert alert-info">
                            <h6>Crédito #<?php echo $credito['id']; ?> - <?php echo $cliente['nombre'] . ' ' . $cliente['apellido']; ?></h6>
                            <p class="mb-0">
                                <strong>Monto por cuota:</strong> $<?php echo number_format($credito['valor_cuota'], 2); ?><br>
                                <strong>Estado:</strong> <span class="badge bg-<?php echo getStatusColorCredito($credito['estado']); ?>"><?php echo getStatusLabelCredito($credito['estado']); ?></span>
                            </p>
                        </div>
                        <?php elseif ($cliente): ?>
                        <input type="hidden" name="cliente_id" value="<?php echo $cliente['id']; ?>">
                        <!-- Selector de crédito -->
                        <div class="mb-3">
                            <label for="credito_id" class="form-label">Crédito *</label>
                            <select class="form-select" id="credito_id" name="credito_id" required>
                                <option value="">Seleccione un crédito</option>
                                <?php
                                // En una implementación real, obtener los créditos activos del cliente
                                ?>
                                <option value="1">Crédito #1 - $1000.00</option>
                                <option value="2">Crédito #2 - $1500.00</option>
                            </select>
                        </div>
                        <?php else: ?>
                        <!-- Selector de cliente -->
                        <div class="mb-3">
                            <label for="cliente_id" class="form-label">Cliente *</label>
                            <select class="form-select" id="cliente_id" name="cliente_id" required>
                                <option value="">Seleccione un cliente</option>
                                <?php
                                // En una implementación real, obtener todos los clientes activos
                                ?>
                                <option value="1">Juan Pérez</option>
                                <option value="2">María López</option>
                            </select>
                        </div>
                        
                        <!-- Selector de crédito (se cargará dinámicamente según el cliente) -->
                        <div class="mb-3">
                            <label for="credito_id" class="form-label">Crédito *</label>
                            <select class="form-select" id="credito_id" name="credito_id" required disabled>
                                <option value="">Primero seleccione un cliente</option>
                            </select>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Selector de cuota (se cargará dinámicamente según el crédito) -->
                        <div class="mb-3">
                            <label for="pago_id" class="form-label">Cuota a pagar *</label>
                            <select class="form-select" id="pago_id" name="pago_id" required <?php echo !$credito ? 'disabled' : ''; ?>>
                                <option value="">Seleccione una cuota</option>
                                <?php if ($credito): ?>
                                <!-- En una implementación real, obtener las cuotas pendientes del crédito -->
                                <option value="2">Cuota 2 - $<?php echo number_format($credito['valor_cuota'], 2); ?> (Vence: 01/04/2023)</option>
                                <option value="3">Cuota 3 - $<?php echo number_format($credito['valor_cuota'], 2); ?> (Vence: 01/05/2023)</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="monto" class="form-label">Monto *</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" class="form-control" id="monto" name="monto" step="0.01" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="fecha_pago" class="form-label">Fecha de Pago *</label>
                                <input type="date" class="form-control" id="fecha_pago" name="fecha_pago" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="metodo_pago" class="form-label">Método de Pago *</label>
                                <select class="form-select" id="metodo_pago" name="metodo_pago" required>
                                    <option value="efectivo">Efectivo</option>
                                    <option value="transferencia">Transferencia</option>
                                    <option value="otro">Otro</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="cobrador_id" class="form-label">Cobrador *</label>
                                <select class="form-select" id="cobrador_id" name="cobrador_id" required>
                                    <option value="">Seleccione un cobrador</option>
                                    <?php foreach ($usuario_model->obtenerCobradores() as $cobrador): ?>
                                    <option value="<?php echo $cobrador['id']; ?>">
                                        <?php echo $cobrador['nombre'] . ' ' . $cobrador['apellido']; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3 d-none" id="seccionTransferencia">
                            <label for="codigo_transaccion" class="form-label">Código de Transacción</label>
                            <input type="text" class="form-control" id="codigo_transaccion" name="codigo_transaccion">
                        </div>
                        
                        <div class="mb-3">
                            <label for="notas" class="form-label">Notas</label>
                            <textarea class="form-control" id="notas" name="notas" rows="3"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" form="formNuevoPago" class="btn btn-primary">Registrar Pago</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal Registrar Pago (para pagos pendientes) -->
    <div class="modal fade" id="modalRegistrarPago" tabindex="-1" aria-labelledby="modalRegistrarPagoLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalRegistrarPagoLabel">Registrar Pago de Cuota</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <form id="formRegistrarPago" action="procesar_pago.php" method="POST">
                        <input type="hidden" name="accion" value="registrar">
                        <input type="hidden" name="pago_id" value="2">
                        
                        <div class="alert alert-info">
                            <h6>Detalles de la Cuota</h6>
                            <p class="mb-0">
                                <strong>Cliente:</strong> Juan Pérez<br>
                                <strong>Crédito:</strong> #1<br>
                                <strong>Cuota:</strong> 2 de 10<br>
                                <strong>Monto:</strong> $100.00<br>
                                <strong>Fecha programada:</strong> 01/04/2023
                            </p>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="registro_monto" class="form-label">Monto *</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" class="form-control" id="registro_monto" name="monto" value="100.00" step="0.01" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="registro_fecha_pago" class="form-label">Fecha de Pago *</label>
                                <input type="date" class="form-control" id="registro_fecha_pago" name="fecha_pago" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="registro_metodo_pago" class="form-label">Método de Pago *</label>
                                <select class="form-select" id="registro_metodo_pago" name="metodo_pago" required>
                                    <option value="efectivo">Efectivo</option>
                                    <option value="transferencia">Transferencia</option>
                                    <option value="otro">Otro</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="registro_cobrador_id" class="form-label">Cobrador *</label>
                                <select class="form-select" id="registro_cobrador_id" name="cobrador_id" required>
                                    <option value="">Seleccione un cobrador</option>
                                    <?php foreach ($usuario_model->obtenerCobradores() as $cobrador): ?>
                                    <option value="<?php echo $cobrador['id']; ?>">
                                        <?php echo $cobrador['nombre'] . ' ' . $cobrador['apellido']; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3 d-none" id="registroSeccionTransferencia">
                            <label for="registro_codigo_transaccion" class="form-label">Código de Transacción</label>
                            <input type="text" class="form-control" id="registro_codigo_transaccion" name="codigo_transaccion">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" form="formRegistrarPago" class="btn btn-success">Registrar Pago</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- JavaScript de Bootstrap -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- JavaScript personalizado -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Detectar cambio en método de pago
            const metodoPago = document.getElementById('metodo_pago');
            const seccionTransferencia = document.getElementById('seccionTransferencia');
            
            if (metodoPago && seccionTransferencia) {
                metodoPago.addEventListener('change', function() {
                    if (this.value === 'transferencia') {
                        seccionTransferencia.classList.remove('d-none');
                    } else {
                        seccionTransferencia.classList.add('d-none');
                    }
                });
            }
            
            // Detectar cambio en método de pago (modal registro)
            const registroMetodoPago = document.getElementById('registro_metodo_pago');
            const registroSeccionTransferencia = document.getElementById('registroSeccionTransferencia');
            
            if (registroMetodoPago && registroSeccionTransferencia) {
                registroMetodoPago.addEventListener('change', function() {
                    if (this.value === 'transferencia') {
                        registroSeccionTransferencia.classList.remove('d-none');
                    } else {
                        registroSeccionTransferencia.classList.add('d-none');
                    }
                });
            }
            
            // En una implementación real, aquí se agregarían funciones para:
            // 1. Cargar créditos al seleccionar un cliente
            // 2. Cargar cuotas al seleccionar un crédito
            // 3. Autocompletar el monto al seleccionar una cuota
        });
    </script>
</body>
</html>

<?php
/**
 * Funciones auxiliares
 */

// Obtener color según estado del cliente
function getStatusColorCliente($estado) {
    switch ($estado) {
        case 'activo':
            return 'success';
        case 'inactivo':
            return 'secondary';
        case 'bloqueado':
            return 'danger';
        default:
            return 'info';
    }
}

// Obtener etiqueta según estado del cliente
function getStatusLabelCliente($estado) {
    switch ($estado) {
        case 'activo':
            return 'Activo';
        case 'inactivo':
            return 'Inactivo';
        case 'bloqueado':
            return 'Bloqueado';
        default:
            return ucfirst($estado);
    }
}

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