<?php
/**
 * Buscador Global - Escritorio Equipo de Marketing
 * Sistema de Gestión de Créditos y Cobros
 *
 * Permite buscar en clientes, créditos, pagos y cobradores
 * desde un solo lugar para facilitar el trabajo del equipo de marketing.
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
require_once '../app/models/Cliente.php';
require_once '../app/models/Credito.php';
require_once '../app/models/Pago.php';
require_once '../app/models/Usuario.php';

// Instanciar modelos
$cliente_model = new Cliente();
$credito_model = new Credito();
$pago_model = new Pago();
$usuario_model = new Usuario();

// Título de la página
$titulo_pagina = "Buscador Global - Marketing";

// Obtener término de búsqueda
$termino = isset($_GET['q']) ? trim($_GET['q']) : '';
$seccion = isset($_GET['seccion']) ? $_GET['seccion'] : 'todos';

// Resultados
$resultados_clientes = [];
$resultados_creditos = [];
$resultados_pagos = [];
$resultados_cobradores = [];

$total_resultados = 0;

if (!empty($termino)) {
    // Buscar en clientes
    if ($seccion === 'todos' || $seccion === 'clientes') {
        $resultados_clientes = $cliente_model->obtenerTodos(['busqueda' => $termino], 1, 20);
    }

    // Buscar en créditos
    if ($seccion === 'todos' || $seccion === 'creditos') {
        $resultados_creditos = $credito_model->obtenerTodos(['busqueda' => $termino], 1, 20);
    }

    // Buscar en pagos
    if ($seccion === 'todos' || $seccion === 'pagos') {
        $resultados_pagos = $pago_model->obtenerTodos($termino, 20);
    }

    // Buscar en cobradores
    if ($seccion === 'todos' || $seccion === 'cobradores') {
        $resultados_cobradores = $usuario_model->obtenerCobradoresTotales($termino, '', '', 1, 20);
    }

    $total_resultados = count($resultados_clientes) + count($resultados_creditos) + count($resultados_pagos) + count($resultados_cobradores);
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

    <style>
        .search-hero {
            background: linear-gradient(135deg, #4e73df 0%, #224abe 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            border-radius: 0.5rem;
        }
        .search-hero .form-control-lg {
            font-size: 1.2rem;
            padding: 0.8rem 1.2rem;
        }
        .result-card {
            transition: transform 0.2s, box-shadow 0.2s;
            cursor: pointer;
        }
        .result-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,.15);
        }
        .result-type-badge {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .search-stats {
            font-size: 0.9rem;
            color: #6c757d;
        }
        .section-filter .btn {
            border-radius: 20px;
            padding: 0.3rem 1rem;
            font-size: 0.85rem;
        }
        .section-filter .btn.active {
            font-weight: 600;
        }
        .highlight {
            background-color: #fff3cd;
            padding: 0 2px;
            border-radius: 2px;
        }
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #6c757d;
        }
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include 'includes/sidebar.php'; ?>

            <!-- Contenido principal -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <!-- Barra de búsqueda principal -->
                <div class="search-hero mt-3">
                    <div class="container">
                        <div class="text-center mb-3">
                            <h2><i class="fas fa-search me-2"></i>Buscador Global - Marketing</h2>
                            <p class="mb-0 opacity-75">Busca en clientes, créditos, pagos y cobradores desde un solo lugar</p>
                        </div>
                        <form action="busqueda.php" method="GET" class="row justify-content-center">
                            <div class="col-md-8">
                                <div class="input-group input-group-lg">
                                    <input type="text" class="form-control" id="busqueda-global" name="q"
                                           value="<?php echo htmlspecialchars($termino); ?>"
                                           placeholder="Nombre, teléfono, identificación, zona..."
                                           autofocus autocomplete="off">
                                    <input type="hidden" name="seccion" id="seccion-input" value="<?php echo htmlspecialchars($seccion); ?>">
                                    <button class="btn btn-light" type="submit">
                                        <i class="fas fa-search"></i> Buscar
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <?php if (!empty($termino)): ?>
                <!-- Filtros de sección -->
                <div class="section-filter mb-3 d-flex flex-wrap gap-2 align-items-center">
                    <span class="search-stats me-2">
                        <strong><?php echo $total_resultados; ?></strong> resultado<?php echo $total_resultados !== 1 ? 's' : ''; ?> para "<strong><?php echo htmlspecialchars($termino); ?></strong>"
                    </span>
                    <div class="d-flex gap-1">
                        <a href="?q=<?php echo urlencode($termino); ?>&seccion=todos"
                           class="btn btn-sm <?php echo $seccion === 'todos' ? 'btn-primary active' : 'btn-outline-primary'; ?>">
                            <i class="fas fa-globe me-1"></i>Todos
                        </a>
                        <a href="?q=<?php echo urlencode($termino); ?>&seccion=clientes"
                           class="btn btn-sm <?php echo $seccion === 'clientes' ? 'btn-info active' : 'btn-outline-info'; ?>">
                            <i class="fas fa-users me-1"></i>Clientes
                            <?php if (!empty($resultados_clientes)): ?>
                            <span class="badge bg-white text-dark"><?php echo count($resultados_clientes); ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="?q=<?php echo urlencode($termino); ?>&seccion=creditos"
                           class="btn btn-sm <?php echo $seccion === 'creditos' ? 'btn-success active' : 'btn-outline-success'; ?>">
                            <i class="fas fa-money-bill-wave me-1"></i>Créditos
                            <?php if (!empty($resultados_creditos)): ?>
                            <span class="badge bg-white text-dark"><?php echo count($resultados_creditos); ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="?q=<?php echo urlencode($termino); ?>&seccion=pagos"
                           class="btn btn-sm <?php echo $seccion === 'pagos' ? 'btn-warning active' : 'btn-outline-warning'; ?>">
                            <i class="fas fa-cash-register me-1"></i>Pagos
                            <?php if (!empty($resultados_pagos)): ?>
                            <span class="badge bg-white text-dark"><?php echo count($resultados_pagos); ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="?q=<?php echo urlencode($termino); ?>&seccion=cobradores"
                           class="btn btn-sm <?php echo $seccion === 'cobradores' ? 'btn-secondary active' : 'btn-outline-secondary'; ?>">
                            <i class="fas fa-user-tie me-1"></i>Cobradores
                            <?php if (!empty($resultados_cobradores)): ?>
                            <span class="badge bg-white text-dark"><?php echo count($resultados_cobradores); ?></span>
                            <?php endif; ?>
                        </a>
                    </div>
                </div>

                <?php if ($total_resultados === 0): ?>
                <div class="empty-state">
                    <i class="fas fa-search"></i>
                    <h4>No se encontraron resultados</h4>
                    <p>Intenta con otros términos de búsqueda o revisa los filtros.</p>
                </div>
                <?php endif; ?>

                <!-- Resultados de Clientes -->
                <?php if (!empty($resultados_clientes)): ?>
                <div class="card shadow mb-4">
                    <div class="card-header py-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 font-weight-bold text-info">
                            <i class="fas fa-users me-2"></i>Clientes (<?php echo count($resultados_clientes); ?>)
                        </h6>
                        <a href="clientes.php?busqueda=<?php echo urlencode($termino); ?>" class="btn btn-sm btn-outline-info">
                            Ver todos <i class="fas fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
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
                                    <?php foreach ($resultados_clientes as $cliente): ?>
                                    <tr>
                                        <td><?php echo $cliente['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($cliente['nombre'] . ' ' . $cliente['apellido']); ?></strong>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($cliente['identificacion'] ?? ''); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($cliente['telefono']); ?></td>
                                        <td><small><?php echo htmlspecialchars($cliente['direccion']); ?></small></td>
                                        <td><span class="badge bg-light text-dark"><?php echo htmlspecialchars($cliente['zona']); ?></span></td>
                                        <td><?php echo isset($cliente['cobrador_nombre']) ? htmlspecialchars($cliente['cobrador_nombre'] . ' ' . $cliente['cobrador_apellido']) : '<em class="text-muted">No asignado</em>'; ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $cliente['estado'] === 'activo' ? 'success' : ($cliente['estado'] === 'bloqueado' ? 'danger' : 'secondary'); ?>">
                                                <?php echo ucfirst($cliente['estado']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="clientes.php?busqueda=<?php echo urlencode($cliente['nombre']); ?>" class="btn btn-info" title="Ver">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="creditos.php?cliente_id=<?php echo $cliente['id']; ?>" class="btn btn-success" title="Créditos">
                                                    <i class="fas fa-money-bill-wave"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Resultados de Créditos -->
                <?php if (!empty($resultados_creditos)): ?>
                <div class="card shadow mb-4">
                    <div class="card-header py-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 font-weight-bold text-success">
                            <i class="fas fa-money-bill-wave me-2"></i>Créditos (<?php echo count($resultados_creditos); ?>)
                        </h6>
                        <a href="creditos.php?busqueda=<?php echo urlencode($termino); ?>" class="btn btn-sm btn-outline-success">
                            Ver todos <i class="fas fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Cliente</th>
                                        <th>Monto Préstamo</th>
                                        <th>Monto Total</th>
                                        <th>Cuotas</th>
                                        <th>Fecha Inicio</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($resultados_creditos as $credito): ?>
                                    <tr>
                                        <td><?php echo $credito['id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($credito['cliente_nombre'] . ' ' . $credito['cliente_apellido']); ?></strong></td>
                                        <td>$<?php echo number_format($credito['monto_prestamo'], 2); ?></td>
                                        <td>$<?php echo number_format($credito['monto_total'], 2); ?></td>
                                        <td><?php echo $credito['numero_cuotas']; ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($credito['fecha_inicio'])); ?></td>
                                        <td>
                                            <span class="badge bg-<?php
                                                echo $credito['estado'] === 'activo' ? 'success' :
                                                    ($credito['estado'] === 'completado' ? 'primary' :
                                                    ($credito['estado'] === 'mora' ? 'danger' : 'warning')); ?>">
                                                <?php echo ucfirst($credito['estado']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="creditos.php?cliente_id=<?php echo $credito['cliente_id']; ?>" class="btn btn-sm btn-success" title="Ver crédito">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Resultados de Pagos -->
                <?php if (!empty($resultados_pagos)): ?>
                <div class="card shadow mb-4">
                    <div class="card-header py-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 font-weight-bold text-warning">
                            <i class="fas fa-cash-register me-2"></i>Pagos (<?php echo count($resultados_pagos); ?>)
                        </h6>
                        <a href="pagos.php" class="btn btn-sm btn-outline-warning">
                            Ver todos <i class="fas fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Cliente</th>
                                        <th>Monto</th>
                                        <th>Cuota</th>
                                        <th>Fecha Vencimiento</th>
                                        <th>Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($resultados_pagos as $pago): ?>
                                    <tr>
                                        <td><?php echo $pago['id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars(($pago['cliente_nombre'] ?? '') . ' ' . ($pago['cliente_apellido'] ?? '')); ?></strong></td>
                                        <td>$<?php echo number_format($pago['monto'], 2); ?></td>
                                        <td><?php echo $pago['numero_cuota'] ?? '-'; ?></td>
                                        <td><?php echo isset($pago['fecha_vencimiento']) ? date('d/m/Y', strtotime($pago['fecha_vencimiento'])) : '-'; ?></td>
                                        <td>
                                            <span class="badge bg-<?php
                                                echo $pago['estado'] === 'pagado' ? 'success' :
                                                    ($pago['estado'] === 'pendiente' ? 'warning' :
                                                    ($pago['estado'] === 'atrasado' ? 'danger' : 'info')); ?>">
                                                <?php echo ucfirst($pago['estado']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Resultados de Cobradores -->
                <?php if (!empty($resultados_cobradores)): ?>
                <div class="card shadow mb-4">
                    <div class="card-header py-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 font-weight-bold text-secondary">
                            <i class="fas fa-user-tie me-2"></i>Cobradores (<?php echo count($resultados_cobradores); ?>)
                        </h6>
                        <a href="cobradores.php?busqueda=<?php echo urlencode($termino); ?>" class="btn btn-sm btn-outline-secondary">
                            Ver todos <i class="fas fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Nombre</th>
                                        <th>Email</th>
                                        <th>Zona</th>
                                        <th>Clientes Asignados</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($resultados_cobradores as $cobrador): ?>
                                    <tr>
                                        <td><?php echo $cobrador['id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($cobrador['nombre'] . ' ' . $cobrador['apellido']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($cobrador['email']); ?></td>
                                        <td><span class="badge bg-light text-dark"><?php echo htmlspecialchars($cobrador['zona'] ?? 'Sin zona'); ?></span></td>
                                        <td><?php echo $cobrador['clientes_asignados'] ?? 0; ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $cobrador['estado'] == 1 ? 'success' : 'secondary'; ?>">
                                                <?php echo $cobrador['estado'] == 1 ? 'Activo' : 'Inactivo'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="cobradores.php?busqueda=<?php echo urlencode($cobrador['nombre']); ?>" class="btn btn-sm btn-secondary" title="Ver">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <?php else: ?>
                <!-- Estado inicial sin búsqueda -->
                <div class="empty-state">
                    <i class="fas fa-search"></i>
                    <h4>Escribe un término para buscar</h4>
                    <p>Puedes buscar por nombre, teléfono, identificación, zona o email en todas las secciones del sistema.</p>
                    <div class="row justify-content-center mt-4">
                        <div class="col-md-8">
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <div class="card text-center p-3 result-card" onclick="document.getElementById('busqueda-global').focus()">
                                        <i class="fas fa-users fa-2x text-info mb-2"></i>
                                        <strong>Clientes</strong>
                                        <small class="text-muted">Nombre, teléfono, ID</small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="card text-center p-3 result-card" onclick="document.getElementById('busqueda-global').focus()">
                                        <i class="fas fa-money-bill-wave fa-2x text-success mb-2"></i>
                                        <strong>Créditos</strong>
                                        <small class="text-muted">Por cliente</small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="card text-center p-3 result-card" onclick="document.getElementById('busqueda-global').focus()">
                                        <i class="fas fa-cash-register fa-2x text-warning mb-2"></i>
                                        <strong>Pagos</strong>
                                        <small class="text-muted">Nombre, estado</small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="card text-center p-3 result-card" onclick="document.getElementById('busqueda-global').focus()">
                                        <i class="fas fa-user-tie fa-2x text-secondary mb-2"></i>
                                        <strong>Cobradores</strong>
                                        <small class="text-muted">Nombre, email, zona</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <!-- JavaScript de Bootstrap -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Atajo de teclado: Ctrl+K para enfocar búsqueda
        document.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                document.getElementById('busqueda-global').focus();
                document.getElementById('busqueda-global').select();
            }
        });
    </script>
</body>
</html>
