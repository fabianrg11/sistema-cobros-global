<?php
/**
 * Gestión de rutas de cobro - Panel de administración
 * Sistema de Gestión de Créditos y Cobros
 */

// Iniciar sesión
session_start();

// Verificar si el usuario está autenticado y es administrador
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] !== 'administrador') {
    // Redirigir a la página de inicio de sesión
    header('Location: ../login.php?redireccion=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

// Incluir archivos necesarios
require_once '../app/config/database.php';
require_once '../app/models/Ruta.php';
require_once '../app/models/Usuario.php';
require_once '../app/models/Cliente.php';

// Instanciar modelos
$ruta_model = new Ruta();
$usuario_model = new Usuario();
$cliente_model = new Cliente();

// Obtener cobradores activos
$cobradores = $usuario_model->obtenerCobradores();

// Procesar acciones
$mensaje = '';
$tipo_mensaje = '';

// Acción: Crear ruta
if (isset($_POST['accion']) && $_POST['accion'] === 'crear') {
    $nombre = $_POST['nombre'] ?? '';
    $descripcion = $_POST['descripcion'] ?? '';
    $cobrador_id = $_POST['cobrador_id'] ?? 0;
    $dia_semana = $_POST['dia_semana'] ?? '';
    $zona = $_POST['zona'] ?? '';
    
    // Validar datos
    if (empty($nombre) || empty($cobrador_id)) {
        $mensaje = 'El nombre y el cobrador son obligatorios';
        $tipo_mensaje = 'danger';
    } else {
        // Crear ruta
        $resultado = $ruta_model->crear([
            'nombre' => $nombre,
            'descripcion' => $descripcion,
            'cobrador_id' => $cobrador_id,
            'dia_semana' => $dia_semana,
            'zona' => $zona
        ]);
        
        if ($resultado) {
            $mensaje = 'Ruta creada correctamente';
            $tipo_mensaje = 'success';
        } else {
            $mensaje = 'Error al crear la ruta';
            $tipo_mensaje = 'danger';
        }
    }
}

// Acción: Editar ruta
if (isset($_POST['accion']) && $_POST['accion'] === 'editar') {
    $id = $_POST['id'] ?? 0;
    $nombre = $_POST['nombre'] ?? '';
    $descripcion = $_POST['descripcion'] ?? '';
    $cobrador_id = $_POST['cobrador_id'] ?? 0;
    $dia_semana = $_POST['dia_semana'] ?? '';
    $zona = $_POST['zona'] ?? '';
    
    // Validar datos
    if (empty($nombre) || empty($cobrador_id)) {
        $mensaje = 'El nombre y el cobrador son obligatorios';
        $tipo_mensaje = 'danger';
    } else {
        // Actualizar ruta
        $resultado = $ruta_model->actualizar($id, [
            'nombre' => $nombre,
            'descripcion' => $descripcion,
            'cobrador_id' => $cobrador_id,
            'dia_semana' => $dia_semana,
            'zona' => $zona
        ]);
        
        if ($resultado) {
            $mensaje = 'Ruta actualizada correctamente';
            $tipo_mensaje = 'success';
        } else {
            $mensaje = 'Error al actualizar la ruta';
            $tipo_mensaje = 'danger';
        }
    }
}

// Acción: Eliminar ruta
if (isset($_GET['accion']) && $_GET['accion'] === 'eliminar' && isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // Verificar si hay clientes asignados a esta ruta
    $clientes_asignados = $cliente_model->contarClientesPorRuta($id);
    
    if ($clientes_asignados > 0) {
        $mensaje = 'No se puede eliminar esta ruta porque tiene ' . $clientes_asignados . ' clientes asignados';
        $tipo_mensaje = 'danger';
    } else {
        $resultado = $ruta_model->eliminar($id);
        
        if ($resultado) {
            $mensaje = 'Ruta eliminada correctamente';
            $tipo_mensaje = 'success';
        } else {
            $mensaje = 'Error al eliminar la ruta';
            $tipo_mensaje = 'danger';
        }
    }
}

// Acción: Asignar cliente a ruta
if (isset($_POST['accion']) && $_POST['accion'] === 'asignar_cliente') {
    $ruta_id = $_POST['ruta_id'] ?? 0;
    $cliente_id = $_POST['cliente_id'] ?? 0;
    
    if (empty($ruta_id) || empty($cliente_id)) {
        $mensaje = 'Debe seleccionar una ruta y un cliente';
        $tipo_mensaje = 'danger';
    } else {
        $resultado = $cliente_model->actualizarRuta($cliente_id, $ruta_id);
        
        if ($resultado) {
            $mensaje = 'Cliente asignado a la ruta correctamente';
            $tipo_mensaje = 'success';
        } else {
            $mensaje = 'Error al asignar el cliente a la ruta';
            $tipo_mensaje = 'danger';
        }
    }
}

// Acción: Remover cliente de ruta
if (isset($_GET['accion']) && $_GET['accion'] === 'remover_cliente' && isset($_GET['cliente_id'])) {
    $cliente_id = $_GET['cliente_id'];
    
    $resultado = $cliente_model->actualizarRuta($cliente_id, null);
    
    if ($resultado) {
        $mensaje = 'Cliente removido de la ruta correctamente';
        $tipo_mensaje = 'success';
    } else {
        $mensaje = 'Error al remover el cliente de la ruta';
        $tipo_mensaje = 'danger';
    }
}

// Filtros y paginación
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$por_pagina = 10;
$busqueda = $_GET['busqueda'] ?? '';
$cobrador_filtro = isset($_GET['cobrador_id']) ? (int)$_GET['cobrador_id'] : 0;

// Obtener rutas
$rutas = $ruta_model->obtenerTodos($busqueda, $cobrador_filtro, $pagina, $por_pagina);
$total_rutas = $ruta_model->contarTotal($busqueda, $cobrador_filtro);
$total_paginas = ceil($total_rutas / $por_pagina);

// Clientes disponibles (sin ruta asignada) para el modal de asignación
$clientes_disponibles = $cliente_model->obtenerClientesSinRuta();

// Incluir cabecera del panel de administración
$titulo_pagina = 'Gestión de Rutas';
include 'includes/header.php';
?>

<!-- Contenido principal -->
<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800"><?php echo $titulo_pagina; ?></h1>
    
    <?php if (!empty($mensaje)): ?>
    <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show" role="alert">
        <?php echo $mensaje; ?>
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    <?php endif; ?>
    
    <!-- Tarjeta: Lista de rutas -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">Rutas de cobro</h6>
            <div>
                <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalCrearRuta">
                    <i class="fas fa-map-marked-alt fa-sm"></i> Nueva Ruta
                </button>
            </div>
        </div>
        <div class="card-body">
            <!-- Filtros -->
            <form method="GET" action="" class="form-inline mb-4">
                <div class="form-group mr-2">
                    <input type="text" class="form-control form-control-sm" name="busqueda" placeholder="Buscar..." value="<?php echo htmlspecialchars($busqueda); ?>">
                </div>
                <div class="form-group mr-2">
                    <select class="form-control form-control-sm" name="cobrador_id">
                        <option value="">Todos los cobradores</option>
                        <?php foreach ($cobradores as $cobrador): ?>
                            <option value="<?php echo $cobrador['id']; ?>" <?php echo $cobrador_filtro == $cobrador['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cobrador['nombre'] . ' ' . $cobrador['apellido']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-sm btn-primary mr-2">Filtrar</button>
                <a href="rutas.php" class="btn btn-sm btn-secondary">Limpiar</a>
            </form>
            
            <!-- Tabla de rutas -->
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover" width="100%" cellspacing="0">
                    <thead class="bg-primary text-white">
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Descripción</th>
                            <th>Cobrador</th>
                            <th>Zona</th>
                            <th>Día</th>
                            <th>Clientes</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rutas)): ?>
                        <tr>
                            <td colspan="8" class="text-center">No se encontraron rutas</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($rutas as $ruta): ?>
                            <tr>
                                <td><?php echo $ruta['id']; ?></td>
                                <td><?php echo htmlspecialchars($ruta['nombre']); ?></td>
                                <td><?php echo htmlspecialchars($ruta['descripcion'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($ruta['cobrador_nombre'] . ' ' . $ruta['cobrador_apellido']); ?></td>
                                <td><?php echo htmlspecialchars($ruta['zona'] ?? ''); ?></td>
                                <td>
                                    <?php 
                                    $dias = [
                                        1 => 'Lunes',
                                        2 => 'Martes',
                                        3 => 'Miércoles',
                                        4 => 'Jueves',
                                        5 => 'Viernes',
                                        6 => 'Sábado',
                                        7 => 'Domingo'
                                    ];
                                    echo $dias[$ruta['dia_semana']] ?? '';
                                    ?>
                                </td>
                                <td class="text-center">
                                    <?php
                                    $total_clientes = $cliente_model->contarClientesPorRuta($ruta['id']);
                                    echo $total_clientes;
                                    ?>
                                    <button class="btn btn-sm btn-info ml-2" 
                                           onclick="window.location.href='rutas_clientes.php?ruta_id=<?php echo $ruta['id']; ?>'">
                                        <i class="fas fa-users fa-sm"></i>
                                    </button>
                                    <button class="btn btn-sm btn-success ml-1" 
                                           data-toggle="modal" 
                                           data-target="#modalAsignarCliente" 
                                           data-ruta-id="<?php echo $ruta['id']; ?>"
                                           data-ruta-nombre="<?php echo htmlspecialchars($ruta['nombre']); ?>">
                                        <i class="fas fa-user-plus fa-sm"></i>
                                    </button>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-primary btn-editar-ruta" 
                                            data-id="<?php echo $ruta['id']; ?>"
                                            data-nombre="<?php echo htmlspecialchars($ruta['nombre']); ?>"
                                            data-descripcion="<?php echo htmlspecialchars($ruta['descripcion'] ?? ''); ?>"
                                            data-cobrador-id="<?php echo $ruta['cobrador_id']; ?>"
                                            data-dia-semana="<?php echo $ruta['dia_semana']; ?>"
                                            data-zona="<?php echo htmlspecialchars($ruta['zona'] ?? ''); ?>"
                                            data-toggle="modal" data-target="#modalEditarRuta">
                                        <i class="fas fa-edit fa-sm"></i>
                                    </button>
                                    <?php if ($total_clientes == 0): ?>
                                        <a href="rutas.php?accion=eliminar&id=<?php echo $ruta['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('¿Está seguro de eliminar esta ruta?');">
                                            <i class="fas fa-trash fa-sm"></i>
                                        </a>
                                    <?php else: ?>
                                        <button class="btn btn-sm btn-secondary" disabled title="No se puede eliminar esta ruta porque tiene clientes asignados">
                                            <i class="fas fa-trash fa-sm"></i>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Paginación -->
            <?php if ($total_paginas > 1): ?>
            <nav aria-label="Paginación">
                <ul class="pagination justify-content-center">
                    <?php if ($pagina > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="rutas.php?pagina=1&busqueda=<?php echo urlencode($busqueda); ?>&cobrador_id=<?php echo $cobrador_filtro; ?>">
                            <i class="fas fa-angle-double-left"></i>
                        </a>
                    </li>
                    <li class="page-item">
                        <a class="page-link" href="rutas.php?pagina=<?php echo $pagina - 1; ?>&busqueda=<?php echo urlencode($busqueda); ?>&cobrador_id=<?php echo $cobrador_filtro; ?>">
                            <i class="fas fa-angle-left"></i>
                        </a>
                    </li>
                    <?php else: ?>
                    <li class="page-item disabled">
                        <a class="page-link" href="#"><i class="fas fa-angle-double-left"></i></a>
                    </li>
                    <li class="page-item disabled">
                        <a class="page-link" href="#"><i class="fas fa-angle-left"></i></a>
                    </li>
                    <?php endif; ?>
                    
                    <?php
                    $inicio_paginas = max(1, $pagina - 2);
                    $fin_paginas = min($total_paginas, $pagina + 2);
                    
                    for ($i = $inicio_paginas; $i <= $fin_paginas; $i++):
                    ?>
                    <li class="page-item <?php echo $i === $pagina ? 'active' : ''; ?>">
                        <a class="page-link" href="rutas.php?pagina=<?php echo $i; ?>&busqueda=<?php echo urlencode($busqueda); ?>&cobrador_id=<?php echo $cobrador_filtro; ?>">
                            <?php echo $i; ?>
                        </a>
                    </li>
                    <?php endfor; ?>
                    
                    <?php if ($pagina < $total_paginas): ?>
                    <li class="page-item">
                        <a class="page-link" href="rutas.php?pagina=<?php echo $pagina + 1; ?>&busqueda=<?php echo urlencode($busqueda); ?>&cobrador_id=<?php echo $cobrador_filtro; ?>">
                            <i class="fas fa-angle-right"></i>
                        </a>
                    </li>
                    <li class="page-item">
                        <a class="page-link" href="rutas.php?pagina=<?php echo $total_paginas; ?>&busqueda=<?php echo urlencode($busqueda); ?>&cobrador_id=<?php echo $cobrador_filtro; ?>">
                            <i class="fas fa-angle-double-right"></i>
                        </a>
                    </li>
                    <?php else: ?>
                    <li class="page-item disabled">
                        <a class="page-link" href="#"><i class="fas fa-angle-right"></i></a>
                    </li>
                    <li class="page-item disabled">
                        <a class="page-link" href="#"><i class="fas fa-angle-double-right"></i></a>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal: Crear Ruta -->
<div class="modal fade" id="modalCrearRuta" tabindex="-1" role="dialog" aria-labelledby="modalCrearRutaLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalCrearRutaLabel">Crear nueva ruta</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="accion" value="crear">
                    
                    <div class="form-group">
                        <label for="nombre">Nombre *</label>
                        <input type="text" class="form-control" id="nombre" name="nombre" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="descripcion">Descripción</label>
                        <textarea class="form-control" id="descripcion" name="descripcion" rows="3"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="cobrador_id">Cobrador asignado *</label>
                        <select class="form-control" id="cobrador_id" name="cobrador_id" required>
                            <option value="">Seleccione un cobrador</option>
                            <?php foreach ($cobradores as $cobrador): ?>
                                <option value="<?php echo $cobrador['id']; ?>">
                                    <?php echo htmlspecialchars($cobrador['nombre'] . ' ' . $cobrador['apellido']); ?>
                                    <?php if (!empty($cobrador['zona'])): ?>
                                        (<?php echo htmlspecialchars($cobrador['zona']); ?>)
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="dia_semana">Día de la semana</label>
                        <select class="form-control" id="dia_semana" name="dia_semana">
                            <option value="">Seleccione un día</option>
                            <option value="1">Lunes</option>
                            <option value="2">Martes</option>
                            <option value="3">Miércoles</option>
                            <option value="4">Jueves</option>
                            <option value="5">Viernes</option>
                            <option value="6">Sábado</option>
                            <option value="7">Domingo</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="zona">Zona</label>
                        <input type="text" class="form-control" id="zona" name="zona">
                        <small class="form-text text-muted">Área geográfica de la ruta (Ej: Norte, Sur, Centro)</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Editar Ruta -->
<div class="modal fade" id="modalEditarRuta" tabindex="-1" role="dialog" aria-labelledby="modalEditarRutaLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalEditarRutaLabel">Editar ruta</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="accion" value="editar">
                    <input type="hidden" name="id" id="editar_id">
                    
                    <div class="form-group">
                        <label for="editar_nombre">Nombre *</label>
                        <input type="text" class="form-control" id="editar_nombre" name="nombre" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="editar_descripcion">Descripción</label>
                        <textarea class="form-control" id="editar_descripcion" name="descripcion" rows="3"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="editar_cobrador_id">Cobrador asignado *</label>
                        <select class="form-control" id="editar_cobrador_id" name="cobrador_id" required>
                            <option value="">Seleccione un cobrador</option>
                            <?php foreach ($cobradores as $cobrador): ?>
                                <option value="<?php echo $cobrador['id']; ?>">
                                    <?php echo htmlspecialchars($cobrador['nombre'] . ' ' . $cobrador['apellido']); ?>
                                    <?php if (!empty($cobrador['zona'])): ?>
                                        (<?php echo htmlspecialchars($cobrador['zona']); ?>)
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="editar_dia_semana">Día de la semana</label>
                        <select class="form-control" id="editar_dia_semana" name="dia_semana">
                            <option value="">Seleccione un día</option>
                            <option value="1">Lunes</option>
                            <option value="2">Martes</option>
                            <option value="3">Miércoles</option>
                            <option value="4">Jueves</option>
                            <option value="5">Viernes</option>
                            <option value="6">Sábado</option>
                            <option value="7">Domingo</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="editar_zona">Zona</label>
                        <input type="text" class="form-control" id="editar_zona" name="zona">
                        <small class="form-text text-muted">Área geográfica de la ruta (Ej: Norte, Sur, Centro)</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Asignar Cliente a Ruta -->
<div class="modal fade" id="modalAsignarCliente" tabindex="-1" role="dialog" aria-labelledby="modalAsignarClienteLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="modalAsignarClienteLabel">Asignar cliente a ruta</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="accion" value="asignar_cliente">
                    <input type="hidden" name="ruta_id" id="asignar_ruta_id">
                    
                    <div class="form-group">
                        <label>Ruta:</label>
                        <p id="asignar_ruta_nombre" class="font-weight-bold"></p>
                    </div>
                    
                    <div class="form-group">
                        <label for="cliente_id">Cliente *</label>
                        <select class="form-control" id="cliente_id" name="cliente_id" required>
                            <option value="">Seleccione un cliente</option>
                            <?php foreach ($clientes_disponibles as $cliente): ?>
                                <option value="<?php echo $cliente['id']; ?>">
                                    <?php echo htmlspecialchars($cliente['nombre'] . ' ' . $cliente['apellido']); ?>
                                    (<?php echo htmlspecialchars($cliente['direccion']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (empty($clientes_disponibles)): ?>
                        <small class="text-muted">No hay clientes disponibles para asignar.</small>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success" <?php echo empty($clientes_disponibles) ? 'disabled' : ''; ?>>Asignar Cliente</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // Cargar datos en el modal de edición
    document.addEventListener('DOMContentLoaded', function() {
        const botonesEditar = document.querySelectorAll('.btn-editar-ruta');
        
        botonesEditar.forEach(function(boton) {
            boton.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const nombre = this.getAttribute('data-nombre');
                const descripcion = this.getAttribute('data-descripcion');
                const cobrador_id = this.getAttribute('data-cobrador-id');
                const dia_semana = this.getAttribute('data-dia-semana');
                const zona = this.getAttribute('data-zona');
                
                document.getElementById('editar_id').value = id;
                document.getElementById('editar_nombre').value = nombre;
                document.getElementById('editar_descripcion').value = descripcion;
                document.getElementById('editar_cobrador_id').value = cobrador_id;
                document.getElementById('editar_dia_semana').value = dia_semana;
                document.getElementById('editar_zona').value = zona;
            });
        });
        
        // Configurar modal de asignación de cliente
        $('#modalAsignarCliente').on('show.bs.modal', function (event) {
            const button = $(event.relatedTarget);
            const rutaId = button.data('ruta-id');
            const rutaNombre = button.data('ruta-nombre');
            
            const modal = $(this);
            modal.find('#asignar_ruta_id').val(rutaId);
            modal.find('#asignar_ruta_nombre').text(rutaNombre);
        });
    });
</script>

<?php
// Incluir footer del panel de administración
include 'includes/footer.php';
?>
