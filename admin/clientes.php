<?php
/**
 * Gestión de Clientes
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
require_once '../app/models/Usuario.php';

// Instanciar modelos
$cliente_model = new Cliente();
$usuario_model = new Usuario();

// Obtener cobradores para el select
$cobradores = $usuario_model->obtenerCobradores();

// Título de la página
$titulo_pagina = "Gestión de Clientes";

// Procesar filtros
$filtros = [];
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$por_pagina = 10;

if (isset($_GET['busqueda']) && !empty($_GET['busqueda'])) {
    $filtros['busqueda'] = $_GET['busqueda'];
}

if (isset($_GET['estado']) && !empty($_GET['estado'])) {
    $filtros['estado'] = $_GET['estado'];
}

if (isset($_GET['zona']) && !empty($_GET['zona'])) {
    $filtros['zona'] = $_GET['zona'];
}

if (isset($_GET['cobrador_id']) && !empty($_GET['cobrador_id'])) {
    $filtros['cobrador_id'] = $_GET['cobrador_id'];
}

// Obtener clientes según filtros
$clientes = $cliente_model->obtenerTodos($filtros, $pagina, $por_pagina);
$total_clientes = $cliente_model->contarTotal($filtros);
$total_paginas = ceil($total_clientes / $por_pagina);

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
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNuevoCliente">
                            <i class="fas fa-plus me-1"></i> Nuevo Cliente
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
                        <form action="clientes.php" method="GET" class="row g-3">
                            <div class="col-md-4">
                                <label for="busqueda" class="form-label">Buscar</label>
                                <input type="text" class="form-control" id="busqueda" name="busqueda" 
                                       value="<?php echo isset($filtros['busqueda']) ? htmlspecialchars($filtros['busqueda']) : ''; ?>"
                                       placeholder="Nombre, apellido, identificación...">
                            </div>
                            <div class="col-md-2">
                                <label for="estado" class="form-label">Estado</label>
                                <select class="form-select" id="estado" name="estado">
                                    <option value="">Todos</option>
                                    <option value="activo" <?php echo (isset($filtros['estado']) && $filtros['estado'] == 'activo') ? 'selected' : ''; ?>>Activo</option>
                                    <option value="inactivo" <?php echo (isset($filtros['estado']) && $filtros['estado'] == 'inactivo') ? 'selected' : ''; ?>>Inactivo</option>
                                    <option value="bloqueado" <?php echo (isset($filtros['estado']) && $filtros['estado'] == 'bloqueado') ? 'selected' : ''; ?>>Bloqueado</option>
                                </select>
                            </div>
                            <div class="col-md-2">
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
                            <div class="col-md-2">
                                <label for="cobrador_id" class="form-label">Cobrador</label>
                                <select class="form-select" id="cobrador_id" name="cobrador_id">
                                    <option value="">Todos</option>
                                    <?php foreach ($cobradores as $cobrador): ?>
                                    <option value="<?php echo $cobrador['id']; ?>" <?php echo (isset($filtros['cobrador_id']) && $filtros['cobrador_id'] == $cobrador['id']) ? 'selected' : ''; ?>>
                                        <?php echo $cobrador['nombre'] . ' ' . $cobrador['apellido']; ?>
                                    </option>
                                    <?php endforeach; ?>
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
                
                <!-- Tabla de Clientes -->
                <div class="card shadow mb-4">
                    <div class="card-header py-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 font-weight-bold text-primary">Listado de Clientes</h6>
                        <span class="badge bg-primary"><?php echo $total_clientes; ?> clientes encontrados</span>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nombre</th>
                                        <th>Teléfono</th>
                                        <th>Dirección</th>
                                        <th>Zona</th>
                                        <th>Cobrador</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($clientes)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center">No se encontraron clientes</td>
                                    </tr>
                                    <?php else: ?>
                                    <?php foreach ($clientes as $cliente): ?>
                                    <tr>
                                        <td><?php echo $cliente['id']; ?></td>
                                        <td><?php echo $cliente['nombre'] . ' ' . $cliente['apellido']; ?></td>
                                        <td><?php echo $cliente['telefono']; ?></td>
                                        <td><?php echo $cliente['direccion']; ?></td>
                                        <td><?php echo $cliente['zona']; ?></td>
                                        <td><?php echo isset($cliente['cobrador_nombre']) ? $cliente['cobrador_nombre'] . ' ' . $cliente['cobrador_apellido'] : 'No asignado'; ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo getStatusColorCliente($cliente['estado']); ?>">
                                                <?php echo getStatusLabelCliente($cliente['estado']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <button type="button" class="btn btn-info btn-ver-cliente" data-id="<?php echo $cliente['id']; ?>" title="Ver detalles">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button type="button" class="btn btn-primary btn-editar-cliente" data-id="<?php echo $cliente['id']; ?>" title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <a href="creditos.php?cliente_id=<?php echo $cliente['id']; ?>" class="btn btn-success" title="Ver créditos">
                                                    <i class="fas fa-money-bill-wave"></i>
                                                </a>
                                                <button type="button" class="btn btn-danger btn-eliminar-cliente" data-id="<?php echo $cliente['id']; ?>" title="Eliminar">
                                                    <i class="fas fa-trash"></i>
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
                        <nav aria-label="Paginación de clientes">
                            <ul class="pagination justify-content-center mt-4">
                                <li class="page-item <?php echo ($pagina <= 1) ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?pagina=<?php echo $pagina - 1; ?><?php echo isset($filtros['busqueda']) ? '&busqueda=' . urlencode($filtros['busqueda']) : ''; ?><?php echo isset($filtros['estado']) ? '&estado=' . urlencode($filtros['estado']) : ''; ?><?php echo isset($filtros['zona']) ? '&zona=' . urlencode($filtros['zona']) : ''; ?><?php echo isset($filtros['cobrador_id']) ? '&cobrador_id=' . urlencode($filtros['cobrador_id']) : ''; ?>" tabindex="-1">Anterior</a>
                                </li>
                                
                                <?php for($i = max(1, $pagina - 2); $i <= min($pagina + 2, $total_paginas); $i++): ?>
                                <li class="page-item <?php echo ($i == $pagina) ? 'active' : ''; ?>">
                                    <a class="page-link" href="?pagina=<?php echo $i; ?><?php echo isset($filtros['busqueda']) ? '&busqueda=' . urlencode($filtros['busqueda']) : ''; ?><?php echo isset($filtros['estado']) ? '&estado=' . urlencode($filtros['estado']) : ''; ?><?php echo isset($filtros['zona']) ? '&zona=' . urlencode($filtros['zona']) : ''; ?><?php echo isset($filtros['cobrador_id']) ? '&cobrador_id=' . urlencode($filtros['cobrador_id']) : ''; ?>"><?php echo $i; ?></a>
                                </li>
                                <?php endfor; ?>
                                
                                <li class="page-item <?php echo ($pagina >= $total_paginas) ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?pagina=<?php echo $pagina + 1; ?><?php echo isset($filtros['busqueda']) ? '&busqueda=' . urlencode($filtros['busqueda']) : ''; ?><?php echo isset($filtros['estado']) ? '&estado=' . urlencode($filtros['estado']) : ''; ?><?php echo isset($filtros['zona']) ? '&zona=' . urlencode($filtros['zona']) : ''; ?><?php echo isset($filtros['cobrador_id']) ? '&cobrador_id=' . urlencode($filtros['cobrador_id']) : ''; ?>">Siguiente</a>
                                </li>
                            </ul>
                        </nav>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Modal Nuevo Cliente -->
    <div class="modal fade" id="modalNuevoCliente" tabindex="-1" aria-labelledby="modalNuevoClienteLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalNuevoClienteLabel">Nuevo Cliente</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <form id="formNuevoCliente" action="procesar_cliente.php" method="POST">
                        <input type="hidden" name="accion" value="crear">
                        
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
                                <label for="identificacion" class="form-label">Identificación *</label>
                                <input type="text" class="form-control" id="identificacion" name="identificacion" required>
                            </div>
                            <div class="col-md-6">
                                <label for="fecha_nacimiento" class="form-label">Fecha de Nacimiento</label>
                                <input type="date" class="form-control" id="fecha_nacimiento" name="fecha_nacimiento">
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="telefono" class="form-label">Teléfono *</label>
                                <input type="tel" class="form-control" id="telefono" name="telefono" required>
                            </div>
                            <div class="col-md-6">
                                <label for="whatsapp" class="form-label">WhatsApp</label>
                                <input type="tel" class="form-control" id="whatsapp" name="whatsapp">
                                <div class="form-text">Si es diferente del teléfono principal</div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="direccion" class="form-label">Dirección *</label>
                            <input type="text" class="form-control" id="direccion" name="direccion" required>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="zona" class="form-label">Zona *</label>
                                <select class="form-select" id="zona_modal" name="zona" required>
                                    <option value="">Seleccione una zona</option>
                                    <option value="Norte">Norte</option>
                                    <option value="Sur">Sur</option>
                                    <option value="Este">Este</option>
                                    <option value="Oeste">Oeste</option>
                                    <option value="Centro">Centro</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="cobrador_id_modal" class="form-label">Cobrador Asignado</label>
                                <select class="form-select" id="cobrador_id_modal" name="cobrador_id">
                                    <option value="">Seleccione un cobrador</option>
                                    <?php foreach ($cobradores as $cobrador): ?>
                                    <option value="<?php echo $cobrador['id']; ?>">
                                        <?php echo $cobrador['nombre'] . ' ' . $cobrador['apellido']; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="referencias_direccion" class="form-label">Referencias de la Dirección</label>
                            <textarea class="form-control" id="referencias_direccion" name="referencias_direccion" rows="2"></textarea>
                            <div class="form-text">Detalles adicionales para ubicar la dirección</div>
                        </div>
                        
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" form="formNuevoCliente" class="btn btn-primary">Guardar Cliente</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal Editar Cliente -->
    <div class="modal fade" id="modalEditarCliente" tabindex="-1" aria-labelledby="modalEditarClienteLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalEditarClienteLabel">Editar Cliente</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <form id="formEditarCliente" action="procesar_cliente.php" method="POST">
                        <input type="hidden" name="accion" value="editar">
                        <input type="hidden" name="cliente_id" id="editar_cliente_id">
                        
                        <!-- Los mismos campos que en Nuevo Cliente, pero con IDs diferentes -->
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
                        
                        <!-- Resto de campos similares al formulario de nuevo cliente -->
                        <!-- ... -->
                        
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" form="formEditarCliente" class="btn btn-primary">Actualizar Cliente</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal Ver Cliente -->
    <div class="modal fade" id="modalVerCliente" tabindex="-1" aria-labelledby="modalVerClienteLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalVerClienteLabel">Detalles del Cliente</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body" id="detalles-cliente">
                    <!-- Aquí se cargarán los detalles del cliente vía AJAX -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    <a href="#" id="btnVerCreditos" class="btn btn-success">Ver Créditos</a>
                    <button type="button" id="btnEditarDesdeVer" class="btn btn-primary">Editar Cliente</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal Confirmar Eliminación -->
    <div class="modal fade" id="modalConfirmarEliminar" tabindex="-1" aria-labelledby="modalConfirmarEliminarLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalConfirmarEliminarLabel">Confirmar Eliminación</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p>¿Estás seguro de que deseas eliminar este cliente? Esta acción no se puede deshacer.</p>
                    <p class="text-danger">Nota: Si el cliente tiene créditos activos, no podrá ser eliminado.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <form id="formEliminarCliente" action="procesar_cliente.php" method="POST">
                        <input type="hidden" name="accion" value="eliminar">
                        <input type="hidden" name="cliente_id" id="eliminar_cliente_id">
                        <button type="submit" class="btn btn-danger">Eliminar</button>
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
            // Botones para editar cliente
            document.querySelectorAll('.btn-editar-cliente').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    const cliente_id = this.getAttribute('data-id');
                    cargarDatosCliente(cliente_id, 'editar');
                });
            });
            
            // Botones para ver cliente
            document.querySelectorAll('.btn-ver-cliente').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    const cliente_id = this.getAttribute('data-id');
                    cargarDatosCliente(cliente_id, 'ver');
                });
            });
            
            // Botones para eliminar cliente
            document.querySelectorAll('.btn-eliminar-cliente').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    const cliente_id = this.getAttribute('data-id');
                    document.getElementById('eliminar_cliente_id').value = cliente_id;
                    const modal = new bootstrap.Modal(document.getElementById('modalConfirmarEliminar'));
                    modal.show();
                });
            });
            
            // Botón para editar desde ver
            document.getElementById('btnEditarDesdeVer').addEventListener('click', function() {
                const cliente_id = document.getElementById('btnVerCreditos').getAttribute('data-id');
                
                // Cerrar modal de ver
                const modalVer = bootstrap.Modal.getInstance(document.getElementById('modalVerCliente'));
                modalVer.hide();
                
                // Cargar datos en modal de editar y mostrarlo
                cargarDatosCliente(cliente_id, 'editar');
            });
            
            // Función para cargar datos del cliente
            function cargarDatosCliente(cliente_id, accion) {
                // Aquí iría el código AJAX para cargar los datos del cliente
                // y mostrarlos en el modal correspondiente
                
                if (accion === 'editar') {
                    document.getElementById('editar_cliente_id').value = cliente_id;
                    // Mostrar modal de editar
                    const modal = new bootstrap.Modal(document.getElementById('modalEditarCliente'));
                    modal.show();
                } else if (accion === 'ver') {
                    // Actualizar enlace de ver créditos
                    document.getElementById('btnVerCreditos').href = 'creditos.php?cliente_id=' + cliente_id;
                    document.getElementById('btnVerCreditos').setAttribute('data-id', cliente_id);
                    
                    // Mostrar modal de ver
                    const modal = new bootstrap.Modal(document.getElementById('modalVerCliente'));
                    modal.show();
                }
            }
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
