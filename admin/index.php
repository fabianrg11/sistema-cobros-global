<?php
/**
 * Dashboard Administrativo
 * Sistema de Gestión de Créditos y Cobros
 */

// Iniciar sesión
session_start();

// Verificar si el usuario está autenticado
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] !== 'administrador') {
    header('Location: ../login.php');
    exit;
}

// Suprimir advertencias de deprecated
error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);

// Resto del código del archivo...
// Incluir controladores y modelos necesarios
require_once '../app/controllers/AuthController.php';
require_once '../app/models/Cliente.php';
require_once '../app/models/Credito.php';
require_once '../app/models/Pago.php';
require_once '../app/models/Usuario.php';

// Instanciar modelos
$cliente_model = new Cliente();
$credito_model = new Credito();
$pago_model = new Pago();
$usuario_model = new Usuario();

// Obtener estadísticas
$stats_clientes = $cliente_model->obtenerEstadisticas();
$stats_creditos = $credito_model->obtenerEstadisticas();

// Obtener fecha actual
$fecha_hoy = date('Y-m-d');
$fecha_inicio_mes = date('Y-m-01');
$fecha_fin_mes = date('Y-m-t');

// Obtener estadísticas de pagos del mes actual
$stats_pagos = $pago_model->obtenerEstadisticas($fecha_inicio_mes, $fecha_fin_mes);

// Obtener los últimos 5 pagos registrados
$ultimos_pagos = $pago_model->obtenerUltimos(5);

// Obtener cobradores activos
$cobradores = $usuario_model->obtenerCobradores();

// Título de la página
$titulo_pagina = "Dashboard";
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
                    <h1 class="h2">Dashboard</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary">
                                <i class="fas fa-download me-1"></i> Exportar
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary">
                                <i class="fas fa-print me-1"></i> Imprimir
                            </button>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle">
                            <i class="fas fa-calendar me-1"></i> Esta semana
                        </button>
                    </div>
                </div>
                
                <!-- Tarjetas de estadísticas -->
                <div class="row">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-primary shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                            Total a Cobrar Hoy</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">$<?php echo number_format($stats_pagos['monto_recaudado_hoy'] ?? 0, 2); ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-calendar fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-success shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                            Cobros Realizados (Mes)</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">$<?php echo number_format($stats_pagos['monto_recaudado'] ?? 0, 2); ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-dollar-sign fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-info shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                            Clientes Activos</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo number_format($stats_clientes['activos'] ?? 0); ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-users fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-warning shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                            Clientes Atrasados</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo number_format($stats_clientes['con_pagos_atrasados'] ?? 0); ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Gráficos -->
                <div class="row">
                    <!-- Gráfico de Pagos por Día -->
                    <div class="col-xl-8 col-lg-7">
                        <div class="card shadow mb-4">
                            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                                <h6 class="m-0 font-weight-bold text-primary">Pagos Recibidos por Día</h6>
                                <div class="dropdown no-arrow">
                                    <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink"
                                        data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                        <i class="fas fa-ellipsis-v fa-sm fa-fw text-gray-400"></i>
                                    </a>
                                    <div class="dropdown-menu dropdown-menu-right shadow animated--fade-in"
                                        aria-labelledby="dropdownMenuLink">
                                        <div class="dropdown-header">Opciones:</div>
                                        <a class="dropdown-item" href="#">Ver Detalle</a>
                                        <a class="dropdown-item" href="#">Exportar</a>
                                        <div class="dropdown-divider"></div>
                                        <a class="dropdown-item" href="#">Otra Acción</a>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="chart-area">
                                    <canvas id="pagosPorDiaChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Gráfico de Pagos por Zona -->
                    <div class="col-xl-4 col-lg-5">
                        <div class="card shadow mb-4">
                            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                                <h6 class="m-0 font-weight-bold text-primary">Pagos por Zona</h6>
                                <div class="dropdown no-arrow">
                                    <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink"
                                        data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                        <i class="fas fa-ellipsis-v fa-sm fa-fw text-gray-400"></i>
                                    </a>
                                    <div class="dropdown-menu dropdown-menu-right shadow animated--fade-in"
                                        aria-labelledby="dropdownMenuLink">
                                        <div class="dropdown-header">Opciones:</div>
                                        <a class="dropdown-item" href="#">Ver Detalle</a>
                                        <a class="dropdown-item" href="#">Exportar</a>
                                        <div class="dropdown-divider"></div>
                                        <a class="dropdown-item" href="#">Otra Acción</a>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="chart-pie pt-4 pb-2">
                                    <canvas id="pagosPorZonaChart"></canvas>
                                </div>
                                <div class="mt-4 text-center small">
                                    <?php
                                    $zonas = ['Norte', 'Sur', 'Este', 'Oeste', 'Centro'];
                                    $colores = ['#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b'];
                                    
                                    foreach ($zonas as $index => $zona) {
                                        $color = $colores[$index % count($colores)];
                                        echo '<span class="mr-2">';
                                        echo '<i class="fas fa-circle" style="color: ' . $color . '"></i> ' . $zona;
                                        echo '</span>';
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Cobradores en Ruta y Últimos Pagos -->
                <div class="row">
                    <!-- Tabla de Cobradores -->
                    <div class="col-xl-6">
                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">Cobradores en Ruta</h6>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-bordered" width="100%" cellspacing="0">
                                        <thead>
                                            <tr>
                                                <th>Cobrador</th>
                                                <th>Zona</th>
                                                <th>Progreso</th>
                                                <th>Recaudado</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($cobradores as $cobrador): ?>
                                            <?php
                                                // Obtener estadísticas del cobrador para hoy
                                                $stats_cobrador = $pago_model->obtenerEstadisticasCobrador($cobrador['id'], $fecha_hoy);
                                                $total_cobros = $stats_cobrador['total_pagos'] ?? 0;
                                                $cobros_completados = $stats_cobrador['pagos_completados'] ?? 0;
                                                $progreso = ($total_cobros > 0) ? ($cobros_completados / $total_cobros) * 100 : 0;
                                            ?>
                                            <tr>
                                                <td><?php echo $cobrador['nombre'] . ' ' . $cobrador['apellido']; ?></td>
                                                <td><?php echo $cobrador['zona']; ?></td>
                                                <td>
                                                    <div class="progress">
                                                        <div class="progress-bar bg-<?php echo getProgressColor($progreso); ?>" role="progressbar" style="width: <?php echo $progreso; ?>%" 
                                                            aria-valuenow="<?php echo $progreso; ?>" aria-valuemin="0" aria-valuemax="100">
                                                            <?php echo round($progreso); ?>%
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>$<?php echo number_format($stats_cobrador['monto_recaudado'] ?? 0, 2); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Tabla de Últimos Pagos -->
                    <div class="col-xl-6">
                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">Últimos Pagos Registrados</h6>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-bordered" width="100%" cellspacing="0">
                                        <thead>
                                            <tr>
                                                <th>Cliente</th>
                                                <th>Monto</th>
                                                <th>Fecha</th>
                                                <th>Estado</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($ultimos_pagos as $pago): ?>
                                            <tr>
                                                <td><?php echo $pago['cliente_nombre'] . ' ' . $pago['cliente_apellido']; ?></td>
                                                <td>$<?php echo number_format($pago['monto'], 2); ?></td>
                                                <td><?php echo date('d/m/Y H:i', strtotime($pago['fecha_pago'])); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo getStatusColor($pago['estado']); ?>">
                                                        <?php echo getStatusLabel($pago['estado']); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <!-- JavaScript de Bootstrap -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- JavaScript de Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- JavaScript personalizado -->
    <script>
        // Datos para gráficos
        const pagosPorDiaData = {
            labels: <?php echo json_encode(array_column($stats_pagos['pagos_por_dia'] ?? [], 'fecha')); ?>,
            datasets: [{
                label: 'Monto Recaudado',
                backgroundColor: 'rgba(78, 115, 223, 0.05)',
                borderColor: 'rgba(78, 115, 223, 1)',
                pointBackgroundColor: 'rgba(78, 115, 223, 1)',
                pointBorderColor: '#fff',
                pointHoverBackgroundColor: '#fff',
                pointHoverBorderColor: 'rgba(78, 115, 223, 1)',
                fill: true,
                data: <?php echo json_encode(array_column($stats_pagos['pagos_por_dia'] ?? [], 'monto')); ?>
            }]
        };
        
        const pagosPorZonaData = {
            labels: <?php echo json_encode(array_column($stats_pagos['pagos_por_zona'] ?? [], 'zona')); ?>,
            datasets: [{
                backgroundColor: ['#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b'],
                hoverBackgroundColor: ['#2e59d9', '#17a673', '#2c9faf', '#dda20a', '#be2617'],
                data: <?php echo json_encode(array_column($stats_pagos['pagos_por_zona'] ?? [], 'monto')); ?>
            }]
        };
        
        // Configuración de Chart.js
        window.addEventListener('load', function() {
            // Gráfico de Pagos por Día
            const ctxPagosPorDia = document.getElementById('pagosPorDiaChart').getContext('2d');
            new Chart(ctxPagosPorDia, {
                type: 'line',
                data: pagosPorDiaData,
                options: {
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return '$' + value;
                                }
                            }
                        }
                    }
                }
            });
            
            // Gráfico de Pagos por Zona
            const ctxPagosPorZona = document.getElementById('pagosPorZonaChart').getContext('2d');
            new Chart(ctxPagosPorZona, {
                type: 'doughnut',
                data: pagosPorZonaData,
                options: {
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });
        });
    </script>
</body>
</html>

<?php
/**
 * Funciones auxiliares
 */

// Obtener color de progreso según porcentaje
function getProgressColor($percentage) {
    if ($percentage < 25) {
        return 'danger';
    } elseif ($percentage < 50) {
        return 'warning';
    } elseif ($percentage < 75) {
        return 'info';
    } else {
        return 'success';
    }
}

// Obtener color según estado
function getStatusColor($status) {
    switch ($status) {
        case 'pagado':
            return 'success';
        case 'pendiente':
            return 'warning';
        case 'atrasado':
            return 'danger';
        case 'condonado':
            return 'info';
        default:
            return 'secondary';
    }
}

// Obtener etiqueta según estado
function getStatusLabel($status) {
    switch ($status) {
        case 'pagado':
            return 'Pagado';
        case 'pendiente':
            return 'Pendiente';
        case 'atrasado':
            return 'Atrasado';
        case 'condonado':
            return 'Condonado';
        default:
            return ucfirst($status);
    }
}