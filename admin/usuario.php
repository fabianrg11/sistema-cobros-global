<?php
/**
 * Gestión de usuarios - Panel de administración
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
require_once '../app/models/Usuario.php';

// Instanciar modelo
$usuario_model = new Usuario();

// Procesar acciones
$mensaje = '';
$tipo_mensaje = '';

// Acción: Crear usuario
if (isset($_POST['accion']) && $_POST['accion'] === 'crear') {
    $nombre = $_POST['nombre'] ?? '';
    $apellido = $_POST['apellido'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $rol = $_POST['rol'] ?? '';
    $zona = $_POST['zona'] ?? '';
    
    // Validar datos
    if (empty($nombre) || empty($apellido) || empty($email) || empty($password) || empty($rol)) {
        $mensaje = 'Todos los campos marcados con * son obligatorios';
        $tipo_mensaje = 'danger';
    } else {
        // Crear usuario
        $resultado = $usuario_model->crear([
            'nombre' => $nombre,
            'apellido' => $apellido,
            'email' => $email,
            'password' => $password,
            'rol' => $rol,
            'zona' => $zona,
            'estado' => 1
        ]);
        
        if ($resultado) {
            $mensaje = 'Usuario creado correctamente';
            $tipo_mensaje = 'success';
        } else {
            $mensaje = 'Error al crear el usuario. Puede que el email ya esté en uso';
            $tipo_mensaje = 'danger';
        }
    }
}

// Acción: Editar usuario
if (isset($_POST['accion']) && $_POST['accion'] === 'editar') {
    $id = $_POST['id'] ?? 0;
    $nombre = $_POST['nombre'] ?? '';
    $apellido = $_POST['apellido'] ?? '';
    $email = $_POST['email'] ?? '';
    $rol = $_POST['rol'] ?? '';
    $zona = $_POST['zona'] ?? '';
    
    // Validar datos
    if (empty($nombre) || empty($apellido) || empty($email) || empty($rol)) {
        $mensaje = 'Todos los campos marcados con * son obligatorios';
        $tipo_mensaje = 'danger';
    } else {
        // Preparar datos para actualizar
        $datos = [
            'nombre' => $nombre,
            'apellido' => $apellido,
            'email' => $email,
            'rol' => $rol,
            'zona' => $zona
        ];
        
        // Si se proporciona una nueva contraseña, incluirla
        if (!empty($_POST['password'])) {
            $datos['password'] = $_POST['password'];
        }
        
        // Actualizar usuario
        $resultado = $usuario_model->actualizar($id, $datos);
        
        if ($resultado) {
            $mensaje = 'Usuario actualizado correctamente';
            $tipo_mensaje = 'success';
        } else {
            $mensaje = 'Error al actualizar el usuario';
            $tipo_mensaje = 'danger';
        }
    }
}

// Acción: Cambiar estado usuario
if (isset($_GET['accion']) && $_GET['accion'] === 'cambiar_estado' && isset($_GET['id'])) {
    $id = $_GET['id'];
    $estado = isset($_GET['estado']) ? ($_GET['estado'] == '1' ? 1 : 0) : 0;
    
    $resultado = $usuario_model->cambiarEstado($id, $estado);
    
    if ($resultado) {
        $mensaje = 'Estado del usuario actualizado correctamente';
        $tipo_mensaje = 'success';
    } else {
        $mensaje = 'Error al actualizar el estado del usuario';
        $tipo_mensaje = 'danger';
    }
}

// Filtros y paginación
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$por_pagina = 10;
$busqueda = $_GET['busqueda'] ?? '';
$rol_filtro = $_GET['rol'] ?? '';

// Obtener usuarios
$usuarios = $usuario_model->obtenerTodos($busqueda, $rol_filtro, $pagina, $por_pagina);
$total_usuarios = $usuario_model->contarTotal($busqueda, $rol_filtro);
$total_paginas = ceil($total_usuarios / $por_pagina);

// Incluir cabecera del panel de administración
$titulo_pagina = 'Gestión de Usuarios';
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
    
    <!-- Tarjeta: Lista de usuarios -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">Usuarios registrados</h6>
            <div>
                <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalCrearUsuario">
                    <i class="fas fa-user-plus fa-sm"></i> Nuevo Usuario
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
                    <select class="form-control form-control-sm" name="rol">
                        <option value="">Todos los roles</option>
                        <option value="administrador" <?php echo $rol_filtro === 'administrador' ? 'selected' : ''; ?>>Administrador</option>
                        <option value="cobrador" <?php echo $rol_filtro === 'cobrador' ? 'selected' : ''; ?>>Cobrador</option>
                        <option value="supervisor" <?php echo $rol_filtro === 'supervisor' ? 'selected' : ''; ?>>Supervisor</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-sm btn-primary mr-2">Filtrar</button>
                <a href="usuario.php" class="btn btn-sm btn-secondary">Limpiar</a>
            </form>
            
            <!-- Tabla de usuarios -->
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover" width="100%" cellspacing="0">
                    <thead class="bg-primary text-white">
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Email</th>
                            <th>Rol</th>
                            <th>Zona</th>
                            <th>Estado</th>
                            <th>F. Registro</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($usuarios)): ?>
                        <tr>
                            <td colspan="8" class="text-center">No se encontraron usuarios</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($usuarios as $usuario): ?>
                            <tr>
                                <td><?php echo $usuario['id']; ?></td>
                                <td><?php echo htmlspecialchars($usuario['nombre'] . ' ' . $usuario['apellido']); ?></td>
                                <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                                <td>
                                    <?php if ($usuario['rol'] === 'administrador'): ?>
                                        <span class="badge badge-primary">Administrador</span>
                                    <?php elseif ($usuario['rol'] === 'cobrador'): ?>
                                        <span class="badge badge-success">Cobrador</span>
                                    <?php elseif ($usuario['rol'] === 'supervisor'): ?>
                                        <span class="badge badge-info">Supervisor</span>
                                    <?php else: ?>
                                        <span class="badge badge-secondary"><?php echo ucfirst($usuario['rol']); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($usuario['zona'] ?? ''); ?></td>
                                <td>
                                    <?php if ($usuario['estado']): ?>
                                        <span class="badge badge-success">Activo</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($usuario['fecha_registro'])); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-primary btn-editar-usuario" 
                                        data-id="<?php echo $usuario['id']; ?>"
                                        data-nombre="<?php echo htmlspecialchars($usuario['nombre']); ?>"
                                        data-apellido="<?php echo htmlspecialchars($usuario['apellido']); ?>"
                                        data-email="<?php echo htmlspecialchars($usuario['email']); ?>"
                                        data-rol="<?php echo $usuario['rol']; ?>"
                                        data-zona="<?php echo htmlspecialchars($usuario['zona'] ?? ''); ?>"
                                        data-toggle="modal" data-target="#modalEditarUsuario">
                                        <i class="fas fa-edit fa-sm"></i>
                                    </button>
                                    <?php if ($usuario['id'] != $_SESSION['usuario_id']): ?>
                                        <?php if ($usuario['estado']): ?>
                                            <a href="usuario.php?accion=cambiar_estado&id=<?php echo $usuario['id']; ?>&estado=0" class="btn btn-sm btn-danger" onclick="return confirm('¿Está seguro de desactivar este usuario?');">
                                                <i class="fas fa-user-slash fa-sm"></i>
                                            </a>
                                        <?php else: ?>
                                            <a href="usuario.php?accion=cambiar_estado&id=<?php echo $usuario['id']; ?>&estado=1" class="btn btn-sm btn-success" onclick="return confirm('¿Está seguro de activar este usuario?');">
                                                <i class="fas fa-user-check fa-sm"></i>
                                            </a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <!-- No permitir cambiar el estado del propio usuario -->
                                        <button class="btn btn-sm btn-secondary" disabled>
                                            <i class="fas fa-user-shield fa-sm"></i>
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
                        <a class="page-link" href="usuario.php?pagina=1&busqueda=<?php echo urlencode($busqueda); ?>&rol=<?php echo urlencode($rol_filtro); ?>">
                            <i class="fas fa-angle-double-left"></i>
                        </a>
                    </li>
                    <li class="page-item">
                        <a class="page-link" href="usuario.php?pagina=<?php echo $pagina - 1; ?>&busqueda=<?php echo urlencode($busqueda); ?>&rol=<?php echo urlencode($rol_filtro); ?>">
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
                        <a class="page-link" href="usuario.php?pagina=<?php echo $i; ?>&busqueda=<?php echo urlencode($busqueda); ?>&rol=<?php echo urlencode($rol_filtro); ?>">
                            <?php echo $i; ?>
                        </a>
                    </li>
                    <?php endfor; ?>
                    
                    <?php if ($pagina < $total_paginas): ?>
                    <li class="page-item">
                        <a class="page-link" href="usuario.php?pagina=<?php echo $pagina + 1; ?>&busqueda=<?php echo urlencode($busqueda); ?>&rol=<?php echo urlencode($rol_filtro); ?>">
                            <i class="fas fa-angle-right"></i>
                        </a>
                    </li>
                    <li class="page-item">
                        <a class="page-link" href="usuario.php?pagina=<?php echo $total_paginas; ?>&busqueda=<?php echo urlencode($busqueda); ?>&rol=<?php echo urlencode($rol_filtro); ?>">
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

<!-- Modal: Crear Usuario -->
<div class="modal fade" id="modalCrearUsuario" tabindex="-1" role="dialog" aria-labelledby="modalCrearUsuarioLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalCrearUsuarioLabel">Crear nuevo usuario</h5>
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
                        <label for="apellido">Apellido *</label>
                        <input type="text" class="form-control" id="apellido" name="apellido" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Contraseña *</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="rol">Rol *</label>
                        <select class="form-control" id="rol" name="rol" required>
                            <option value="">Seleccione un rol</option>
                            <option value="administrador">Administrador</option>
                            <option value="cobrador">Cobrador</option>
                            <option value="supervisor">Supervisor</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="zona">Zona (para cobradores)</label>
                        <input type="text" class="form-control" id="zona" name="zona">
                        <small class="form-text text-muted">Área geográfica asignada al cobrador (Ej: Norte, Sur, Centro)</small>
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

<!-- Modal: Editar Usuario -->
<div class="modal fade" id="modalEditarUsuario" tabindex="-1" role="dialog" aria-labelledby="modalEditarUsuarioLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalEditarUsuarioLabel">Editar usuario</h5>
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
                        <label for="editar_apellido">Apellido *</label>
                        <input type="text" class="form-control" id="editar_apellido" name="apellido" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="editar_email">Email *</label>
                        <input type="email" class="form-control" id="editar_email" name="email" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="editar_password">Contraseña (dejar en blanco para no cambiar)</label>
                        <input type="password" class="form-control" id="editar_password" name="password">
                        <small class="form-text text-muted">Si no desea cambiar la contraseña, deje este campo en blanco</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="editar_rol">Rol *</label>
                        <select class="form-control" id="editar_rol" name="rol" required>
                            <option value="">Seleccione un rol</option>
                            <option value="administrador">Administrador</option>
                            <option value="cobrador">Cobrador</option>
                            <option value="supervisor">Supervisor</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="editar_zona">Zona (para cobradores)</label>
                        <input type="text" class="form-control" id="editar_zona" name="zona">
                        <small class="form-text text-muted">Área geográfica asignada al cobrador (Ej: Norte, Sur, Centro)</small>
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

<script>
    // Cargar datos en el modal de edición
    document.addEventListener('DOMContentLoaded', function() {
        const botonesEditar = document.querySelectorAll('.btn-editar-usuario');
        
        botonesEditar.forEach(function(boton) {
            boton.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const nombre = this.getAttribute('data-nombre');
                const apellido = this.getAttribute('data-apellido');
                const email = this.getAttribute('data-email');
                const rol = this.getAttribute('data-rol');
                const zona = this.getAttribute('data-zona');
                
                document.getElementById('editar_id').value = id;
                document.getElementById('editar_nombre').value = nombre;
                document.getElementById('editar_apellido').value = apellido;
                document.getElementById('editar_email').value = email;
                document.getElementById('editar_rol').value = rol;
                document.getElementById('editar_zona').value = zona;
                
                // Limpiar contraseña
                document.getElementById('editar_password').value = '';
            });
        });
        
        // Mostrar/ocultar campo zona según el rol
        const rolSelects = [
            document.getElementById('rol'), 
            document.getElementById('editar_rol')
        ];
        
        rolSelects.forEach(function(select) {
            if (select) {
                select.addEventListener('change', function() {
                    const zonaField = this.id === 'rol' ? 
                        document.getElementById('zona') : 
                        document.getElementById('editar_zona');
                    
                    const zonaGroup = zonaField.closest('.form-group');
                    
                    if (this.value === 'cobrador') {
                        zonaGroup.style.display = 'block';
                    } else {
                        zonaGroup.style.display = 'none';
                        zonaField.value = '';
                    }
                });
            }
        });
    });
</script>

<?php
// Incluir footer del panel de administración
include 'includes/footer.php';
?>
