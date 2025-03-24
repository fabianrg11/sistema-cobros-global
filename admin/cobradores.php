<?php
/**
 * Gestión de Cobradores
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
require_once '../app/models/Usuario.php';

// Instanciar modelos
$usuario_model = new Usuario();

// Título de la página
$titulo_pagina = "Gestión de Cobradores";

// Procesar filtros
$filtros = [
    'rol' => 'cobrador' // Siempre filtramos por rol cobrador
];
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$por_pagina = 10;

if (isset($_GET['busqueda']) && !empty($_GET['busqueda'])) {
    $filtros['busqueda'] = $_GET['busqueda'];
}

if (isset($_GET['estado'])) {
    $filtros['estado'] = $_GET['estado'] === '1' ? true : false;
}

if (isset($_GET['zona']) && !empty($_GET['zona'])) {
    $filtros['zona'] = $_GET['zona'];
}

// Obtener cobradores según filtros
// Extraer los filtros individuales para pasarlos a los métodos
$busqueda = isset($filtros['busqueda']) ? $filtros['busqueda'] : '';
$rol = isset($filtros['rol']) ? $filtros['rol'] : 'cobrador'; // Siempre filtramos por rol cobrador

// Obtener cobradores según filtros
$cobradores = $usuario_model->obtenerTodos($busqueda, $rol, $pagina, $por_pagina);
$total_cobradores = $usuario_model->contarTotal($busqueda, $rol);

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
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNuevoCobrador">
                            <i class="fas fa-plus me-1"></i> Nuevo Cobrador
                        </button>
                    </div>
                </div>
                
                <?php if (!empty($mensaje)): ?>
                <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show" role="alert">
                    <?php echo $mensaje; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
                <?php endif; ?>
                
                <!-- Filtros de búsqueda -->
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Filtros de Búsqueda</h6>
                    </div>
                    <div class="card-body">
                        <form action="cobradores.php" method="GET" class="row g-3">
                            <div class="col-md-4">
                                <label for="busqueda" class="form-label">Buscar</label>
                                <input type="text" class="form-control" id="busqueda" name="busqueda" 
                                       value="<?php echo isset($filtros['busqueda']) ? htmlspecialchars($filtros['busqueda']) : ''; ?>"
                                       placeholder="Nombre, apellido, email...">
                            </div>
                            <div class="col-md-3">
                                <label for="estado" class="form-label">Estado</label>
                                <select class="form-select" id="estado" name="estado">
                                    <option value="">Todos</option>
                                    <option value="1" <?php echo (isset($filtros['estado']) && $filtros['estado'] === true) ? 'selected' : ''; ?>>Activo</option>
                                    <option value="0" <?php echo (isset($filtros['estado']) && $filtros['estado'] === false) ? 'selected' : ''; ?>>Inactivo</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="zona" class="form-label">Zona</label>
                                <select class="form-select" id="zona" name="zona">
                                    <option value="">Todas</option>
                                    <option value="Norte" <?php echo (isset($filtros['zona']) && $filtros['zona'] == 'Norte') ? 'selected' : ''; ?>>Norte</option>
                                    <option value="Sur" <?php echo (isset($filtros['zona']) && $filtros['zona'] == 'Sur') ? 'selected' : ''; ?>>Sur</option>
                                    <option value="Este" <?php echo (isset($filtros['zona']) && $filtros['zona'] == 'Este') ? 'selected' : ''; ?>>Este</option>
                                    <option value="Oeste" <?php echo (isset($filtros['zona']) && $filtros['zona'] == 'Oeste') ? 'selected' : ''; ?>>Oeste</option>
                                    <option value="Centro" <?php echo (isset($filtros['zona']) && $filtros['zona'] == 'Centro') ? 'selected' : ''; ?>>Centro</option>
                                </select>
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <div class="d-grid gap-2 w-100">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search me-1"></i> Filtrar
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Tabla de Cobradores -->
                <div class="card shadow mb-4">
                    <div class="card-header py-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 font-weight-bold text-primary">Listado de Cobradores</h6>
                        <span class="badge bg-primary"><?php echo $total_cobradores; ?> cobradores encontrados</span>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nombre</th>
                                        <th>Email</th>
                                        <th>Teléfono</th>
                                        <th>Zona</th>
                                        <th>Clientes Asignados</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($cobradores)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center">No se encontraron cobradores</td>
                                    </tr>
                                    <?php else: ?>
                                    <?php foreach ($cobradores as $cobrador): ?>
                                    <tr>
                                        <td><?php echo $cobrador['id']; ?></td>
                                        <td><?php echo $cobrador['nombre'] . ' ' . $cobrador['apellido']; ?></td>
                                        <td><?php echo $cobrador['email']; ?></td>
                                        <td><?php echo $cobrador['telefono']; ?></td>
                                        <td><?php echo $cobrador['zona']; ?></td>
                                        <td class="text-center">
                                            <?php 
                                                // En un entorno real, aquí iría una consulta para contar clientes
                                                echo '<span class="badge bg-secondary">10</span>'; 
                                            ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $cobrador['estado'] ? 'success' : 'danger'; ?>">
                                                <?php echo $cobrador['estado'] ? 'Activo' : 'Inactivo'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <button type="button" class="btn btn-info btn-ver-cobrador" data-id="<?php echo $cobrador['id']; ?>" title="Ver detalles">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button type="button" class="btn btn-primary btn-editar-cobrador" data-id="<?php echo $cobrador['id']; ?>" title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <a href="rutas.php?cobrador_id=<?php echo $cobrador['id']; ?>" class="btn btn-success" title="Ver rutas">
                                                    <i class="fas fa-route"></i>
                                                </a>
                                                <?php if ($cobrador['estado']): ?>
                                                <button type="button" class="btn btn-danger btn-desactivar-cobrador" data-id="<?php echo $cobrador['id']; ?>" title="Desactivar">
                                                    <i class="fas fa-user-slash"></i>
                                                </button>
                                                <?php else: ?>
                                                <button type="button" class="btn btn-success btn-activar-cobrador" data-id="<?php echo $cobrador['id']; ?>" title="Activar">
                                                    <i class="fas fa-user-check"></i>
                                                </button>
                                                <?php endif; ?>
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
                        <nav aria-label="Paginación de cobradores">
                            <ul class="pagination justify-content-center mt-4">
                                <li class="page-item <?php echo ($pagina <= 1) ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?pagina=<?php echo $pagina - 1; ?><?php echo isset($filtros['busqueda']) ? '&busqueda=' . urlencode($filtros['busqueda']) : ''; ?><?php echo isset($filtros['estado']) ? '&estado=' . $filtros['estado'] : ''; ?><?php echo isset($filtros['zona']) ? '&zona=' . urlencode($filtros['zona']) : ''; ?>" tabindex="-1">Anterior</a>
                                </li>
                                
                                <?php for($i = max(1, $pagina - 2); $i <= min($pagina + 2, $total_paginas); $i++): ?>
                                <li class="page-item <?php echo ($i == $pagina) ? 'active' : ''; ?>">
                                    <a class="page-link" href="?pagina=<?php echo $i; ?><?php echo isset($filtros['busqueda']) ? '&busqueda=' . urlencode($filtros['busqueda']) : ''; ?><?php echo isset($filtros['estado']) ? '&estado=' . $filtros['estado'] : ''; ?><?php echo isset($filtros['zona']) ? '&zona=' . urlencode($filtros['zona']) : ''; ?>"><?php echo $i; ?></a>
                                </li>
                                <?php endfor; ?>
                                
                                <li class="page-item <?php echo ($pagina >= $total_paginas) ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?pagina=<?php echo $pagina + 1; ?><?php echo isset($filtros['busqueda']) ? '&busqueda=' . urlencode($filtros['busqueda']) : ''; ?><?php echo isset($filtros['estado']) ? '&estado=' . $filtros['estado'] : ''; ?><?php echo isset($filtros['zona']) ? '&zona=' . urlencode($filtros['zona']) : ''; ?>">Siguiente</a>
                                </li>
                            </ul>
                        </nav>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Modal Nuevo Cobrador -->
    <div class="modal fade" id="modalNuevoCobrador" tabindex="-1" aria-labelledby="modalNuevoCobradorLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalNuevoCobradorLabel">Nuevo Cobrador</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <form id="formNuevoCobrador" action="procesar_cobrador.php" method="POST">
                        <input type="hidden" name="accion" value="crear">
                        <input type="hidden" name="rol" value="cobrador">
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="nombre" class="form-label">Nombre *</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" required>
                            </div>
                            <div class="col-md-6">
                                <label for="apellido" class="form-label">Apellido *</label>
                                <input type="text" class="form-control" id="apellido" name="apellido" required>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email *</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                            <div class="col-md-6">
                                <label for="telefono" class="form-label">Teléfono *</label>
                                <input type="tel" class="form-control" id="telefono" name="telefono" required>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="password" class="form-label">Contraseña *</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                                <div class="form-text">Mínimo 8 caracteres</div>
                            </div>
                            <div class="col-md-6">
                                <label for="confirm_password" class="form-label">Confirmar Contraseña *</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="zona" class="form-label">Zona Asignada *</label>
                            <select class="form-select" id="zona_modal" name="zona" required>
                                <option value="">Seleccione una zona</option>
                                <option value="Norte">Norte</option>
                                <option value="Sur">Sur</option>
                                <option value="Este">Este</option>
                                <option value="Oeste">Oeste</option>
                                <option value="Centro">Centro</option>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" form="formNuevoCobrador" class="btn btn-primary">Guardar Cobrador</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal Editar Cobrador -->
    <div class="modal fade" id="modalEditarCobrador" tabindex="-1" aria-labelledby="modalEditarCobradorLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalEditarCobradorLabel">Editar Cobrador</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <form id="formEditarCobrador" action="procesar_cobrador.php" method="POST">
                        <input type="hidden" name="accion" value="editar">
                        <input type="hidden" name="cobrador_id" id="editar_cobrador_id">
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="editar_nombre" class="form-label">Nombre *</label>
                                <input type="text" class="form-control" id="editar_nombre" name="nombre" required>
                            </div>
                            <div class="col-md-6">
                                <label for="editar_apellido" class="form-label">Apellido *</label>
                                <input type="text" class="form-control" id="editar_apellido" name="apellido" required>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="editar_email" class="form-label">Email *</label>
                                <input type="email" class="form-control" id="editar_email" name="email" required>
                            </div>
                            <div class="col-md-6">
                                <label for="editar_telefono" class="form-label">Teléfono *</label>
                                <input type="tel" class="form-control" id="editar_telefono" name="telefono" required>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="editar_password" class="form-label">Nueva Contraseña</label>
                                <input type="password" class="form-control" id="editar_password" name="password">
                                <div class="form-text">Dejar en blanco para mantener la actual</div>
                            </div>
                            <div class="col-md-6">
                                <label for="editar_confirm_password" class="form-label">Confirmar Nueva Contraseña</label>
                                <input type="password" class="form-control" id="editar_confirm_password" name="confirm_password">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="editar_zona" class="form-label">Zona Asignada *</label>
                            <select class="form-select" id="editar_zona" name="zona" required>
                                <option value="">Seleccione una zona</option>
                                <option value="Norte">Norte</option>
                                <option value="Sur">Sur</option>
                                <option value="Este">Este</option>
                                <option value="Oeste">Oeste</option>
                                <option value="Centro">Centro</option>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" form="formEditarCobrador" class="btn btn-primary">Actualizar Cobrador</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal Ver Cobrador -->
    <div class="modal fade" id="modalVerCobrador" tabindex="-1" aria-labelledby="modalVerCobradorLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalVerCobradorLabel">Detalles del Cobrador</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body" id="detalles-cobrador">
                    <!-- Aquí se cargarán los detalles del cobrador vía AJAX -->
                    <div class="text-center">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Cargando...</span>
                        </div>
                        <p class="mt-2">Cargando información...</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    <a href="#" id="btnVerRutas" class="btn btn-success">Ver Rutas</a>
                    <button type="button" id="btnEditarDesdeVer" class="btn btn-primary">Editar Cobrador</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal Confirmar Cambio de Estado -->
    <div class="modal fade" id="modalConfirmarEstado" tabindex="-1" aria-labelledby="modalConfirmarEstadoLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalConfirmarEstadoLabel">Confirmar Cambio de Estado</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p id="mensaje-confirmacion">¿Estás seguro de que deseas cambiar el estado de este cobrador?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <form id="formCambiarEstado" action="procesar_cobrador.php" method="POST">
                        <input type="hidden" name="accion" value="cambiar_estado">
                        <input type="hidden" name="cobrador_id" id="cambiar_estado_cobrador_id">
                        <input type="hidden" name="estado" id="cambiar_estado_valor">
                        <button type="submit" class="btn btn-danger" id="btn-confirmar-estado">Confirmar</button>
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
            // Validación de contraseñas
            document.getElementById('formNuevoCobrador').addEventListener('submit', function(e) {
                const password = document.getElementById('password').value;
                const confirmPassword = document.getElementById('confirm_password').value;
                
                if (password !== confirmPassword) {
                    e.preventDefault();
                    alert('Las contraseñas no coinciden');
                    return false;
                }
                
                if (password.length < 8) {
                    e.preventDefault();
                    alert('La contraseña debe tener al menos 8 caracteres');
                    return false;
                }
                
                return true;
            });
            
            document.getElementById('formEditarCobrador').addEventListener('submit', function(e) {
                const password = document.getElementById('editar_password').value;
                const confirmPassword = document.getElementById('editar_confirm_password').value;
                
                if (password && password !== confirmPassword) {
                    e.preventDefault();
                    alert('Las contraseñas no coinciden');
                    return false;
                }
                
                if (password && password.length < 8) {
                    e.preventDefault();
                    alert('La contraseña debe tener al menos 8 caracteres');
                    return false;
                }
                
                return true;
            });
            
            // Botones para editar cobrador
            document.querySelectorAll('.btn-editar-cobrador').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    const cobrador_id = this.getAttribute('data-id');
                    cargarDatosCobrador(cobrador_id, 'editar');
                });
            });
            
            // Botones para ver cobrador
            document.querySelectorAll('.btn-ver-cobrador').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    const cobrador_id = this.getAttribute('data-id');
                    cargarDatosCobrador(cobrador_id, 'ver');
                });
            });
            
            // Botones para desactivar cobrador
            document.querySelectorAll('.btn-desactivar-cobrador').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    const cobrador_id = this.getAttribute('data-id');
                    document.getElementById('cambiar_estado_cobrador_id').value = cobrador_id;
                    document.getElementById('cambiar_estado_valor').value = '0';
                    document.getElementById('mensaje-confirmacion').textContent = '¿Estás seguro de que deseas desactivar este cobrador?';
                    document.getElementById('btn-confirmar-estado').className = 'btn btn-danger';
                    
                    const modal = new bootstrap.Modal(document.getElementById('modalConfirmarEstado'));
                    modal.show();
                });
            });
            
            // Botones para activar cobrador
            document.querySelectorAll('.btn-activar-cobrador').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    const cobrador_id = this.getAttribute('data-id');
                    document.getElementById('cambiar_estado_cobrador_id').value = cobrador_id;
                    document.getElementById('cambiar_estado_valor').value = '1';
                    document.getElementById('mensaje-confirmacion').textContent = '¿Estás seguro de que deseas activar este cobrador?';
                    document.getElementById('btn-confirmar-estado').className = 'btn btn-success';
                    
                    const modal = new bootstrap.Modal(document.getElementById('modalConfirmarEstado'));
                    modal.show();
                });
            });
            
            // Botón para editar desde ver
            document.getElementById('btnEditarDesdeVer').addEventListener('click', function() {
                const cobrador_id = document.getElementById('btnVerRutas').getAttribute('data-id');
                
                // Cerrar modal de ver
                const modalVer = bootstrap.Modal.getInstance(document.getElementById('modalVerCobrador'));
                modalVer.hide();
                
                // Cargar datos en modal de editar y mostrarlo
                cargarDatosCobrador(cobrador_id, 'editar');
            });
            
            // Función para cargar datos del cobrador
            function cargarDatosCobrador(cobrador_id, accion) {
                // Aquí iría el código AJAX para cargar los datos del cobrador
                // y mostrarlos en el modal correspondiente
                
                if (accion === 'editar') {
                    document.getElementById('editar_cobrador_id').value = cobrador_id;
                    // Mostrar modal de editar
                    const modal = new bootstrap.Modal(document.getElementById('modalEditarCobrador'));
                    modal.show();
                } else if (accion === 'ver') {
                    // Actualizar enlace de ver rutas
                    document.getElementById('btnVerRutas').href = 'rutas.php?cobrador_id=' + cobrador_id;
                    document.getElementById('btnVerRutas').setAttribute('data-id', cobrador_id);
                    
                    // Mostrar modal de ver
                    const modal = new bootstrap.Modal(document.getElementById('modalVerCobrador'));
                    modal.show();
                    
                    // Simular carga de datos
                    setTimeout(() => {
                        const detallesCobrador = document.getElementById('detalles-cobrador');
                        detallesCobrador.innerHTML = '<div class="alert alert-info">Datos del cobrador ID #' + cobrador_id + ' (simulados)</div>' +
                            '<p>En un entorno de producción, aquí se cargarían los detalles completos del cobrador vía AJAX.</p>' +
                            '<div class="row mt-3">' +
                            '   <div class="col-md-6">' +
                            '       <p><strong>Clientes asignados:</strong> 10</p>' +
                            '       <p><strong>Pagos pendientes hoy:</strong> 5</p>' +
                            '   </div>' +
                            '   <div class="col-md-6">' +
                            '       <p><strong>Monto a recaudar hoy:</strong> $1,500.00</p>' +
                            '       <p><strong>Desempeño este mes:</strong> 85%</p>' +
                            '   </div>' +
                            '</div>';
                    }, 1000);
                }
            }
        });
    </script>
</body>
</html>