<?php
/**
 * Página de reportes para la app móvil
 * Sistema de Gestión de Créditos y Cobros
 */

// Iniciar sesión
session_start();

// Verificar si el usuario está autenticado
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] !== 'cobrador') {
    header('Location: ../login.php');
    exit;
}

// Incluir controladores
require_once '../app/controllers/PagoController.php';
require_once '../app/controllers/ClienteController.php';

// Instanciar controladores
$pago_controller = new PagoController();
$cliente_controller = new ClienteController();

// Obtener cobrador actual
$cobrador_id = $_SESSION['usuario_id'];
$cobrador_nombre = $_SESSION['usuario_nombre'];

// Establecer periodo de reporte (por defecto: última semana)
$fecha_fin = date('Y-m-d');
$fecha_inicio = date('Y-m-d', strtotime('-7 days'));

// Cambiar período si se solicita
if (isset($_GET['periodo'])) {
    switch ($_GET['periodo']) {
        case 'hoy':
            $fecha_inicio = $fecha_fin;
            break;
        case 'semana':
            $fecha_inicio = date('Y-m-d', strtotime('-7 days'));
            break;
        case 'mes':
            $fecha_inicio = date('Y-m-d', strtotime('-30 days'));
            break;
        case 'personalizado':
            if (isset($_GET['fecha_inicio']) && isset($_GET['fecha_fin'])) {
                $fecha_inicio = $_GET['fecha_inicio'];
                $fecha_fin = $_GET['fecha_fin'];
            }
            break;
    }
}

// Obtener estadísticas
$estadisticas = $pago_controller->obtenerEstadisticas($fecha_inicio, $fecha_fin, $cobrador_id);

// Obtener últimos pagos
$ultimos_pagos = $pago_controller->obtenerUltimosPagos($cobrador_id, 10);

// Título de la página
$titulo_pagina = "Reportes y Estadísticas";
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
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <!-- Cabecera -->
    <header class="bg-primary text-white py-3">
        <div class="container">
            <h1 class="h4 mb-0"><?php echo $titulo_pagina; ?></h1>
        </div>
    </header>
    
    <!-- Selector de período -->
    <div class="bg-light py-2 sticky-top border-bottom">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <span class="small text-muted">Período: <?php echo date('d/m/Y', strtotime($fecha_inicio)); ?> - <?php echo date('d/m/Y', strtotime($fecha_fin)); ?></span>
                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalPeriodo">
                    <i class="fas fa-calendar-alt me-1"></i> Cambiar
                </button>
            </div>
        </div>
    </div>
    
    <!-- Contenido principal -->
    <div class="container my-4">
        <!-- Métricas principales -->
        <div class="row g-3 mb-4">
            <div class="col-6">
                <div class="card shadow-sm h-100">
                    <div class="card-body text-center">
                        <div class="d-flex align-items-center justify-content-center mb-2">
                            <div class="rounded-circle bg-primary bg-opacity-10 p-3">
                                <i class="fas fa-money-bill-wave text-primary fs-4"></i>
                            </div>
                        </div>
                        <h3 class="h2 mb-0"><?php echo number_format($estadisticas['total_pagos'] ?? 0); ?></h3>
                        <p class="text-muted small">Pagos cobrados</p>
                    </div>
                </div>
            </div>
            <div class="col-6">
                <div class="card shadow-sm h-100">
                    <div class="card-body text-center">
                        <div class="d-flex align-items-center justify-content-center mb-2">
                            <div class="rounded-circle bg-success bg-opacity-10 p-3">
                                <i class="fas fa-dollar-sign text-success fs-4"></i>
                            </div>
                        </div>
                        <h3 class="h2 mb-0">$<?php echo number_format($estadisticas['monto_total'] ?? 0, 2); ?></h3>
                        <p class="text-muted small">Monto recaudado</p>
                    </div>
                </div>
            </div>
            <div class="col-6">
                <div class="card shadow-sm h-100">
                    <div class="card-body text-center">
                        <div class="d-flex align-items-center justify-content-center mb-2">
                            <div class="rounded-circle bg-warning bg-opacity-10 p-3">
                                <i class="fas fa-chart-line text-warning fs-4"></i>
                            </div>
                        </div>
                        <h3 class="h2 mb-0">$<?php echo number_format(($estadisticas['monto_total'] ?? 0) / max(1, $estadisticas['dias_periodo'] ?? 1), 2); ?></h3>
                        <p class="text-muted small">Promedio diario</p>
                    </div>
                </div>
            </div>
            <div class="col-6">
                <div class="card shadow-sm h-100">
                    <div class="card-body text-center">
                        <div class="d-flex align-items-center justify-content-center mb-2">
                            <div class="rounded-circle bg-danger bg-opacity-10 p-3">
                                <i class="fas fa-exclamation-circle text-danger fs-4"></i>
                            </div>
                        </div>
                        <h3 class="h2 mb-0"><?php echo number_format($estadisticas['pagos_atrasados'] ?? 0); ?></h3>
                        <p class="text-muted small">Pagos atrasados</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Gráfico de desempeño -->
        <div class="card shadow-sm mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="h5 mb-0">Desempeño diario</h2>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="toggleChartType">
                    <label class="form-check-label small" for="toggleChartType">Mostrar montos</label>
                </div>
            </div>
            <div class="card-body">
                <canvas id="graficoDesempeno" height="200"></canvas>
            </div>
        </div>
        
        <!-- Distribución por método de pago -->
        <div class="card shadow-sm mb-4">
            <div class="card-header">
                <h2 class="h5 mb-0">Métodos de pago</h2>
            </div>
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-8">
                        <canvas id="graficoMetodosPago" height="150"></canvas>
                    </div>
                    <div class="col-4">
                        <div class="small mb-2">
                            <span class="badge bg-primary me-1">&nbsp;</span>
                            Efectivo
                        </div>
                        <div class="small mb-2">
                            <span class="badge bg-success me-1">&nbsp;</span>
                            Transferencia
                        </div>
                        <div class="small">
                            <span class="badge bg-warning me-1">&nbsp;</span>
                            Otro
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Últimos pagos -->
        <div class="card shadow-sm mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="h5 mb-0">Últimos pagos</h2>
                <a href="../admin/reportes/pagos.php?cobrador_id=<?php echo $cobrador_id; ?>" class="btn btn-sm btn-outline-primary">Ver todos</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Cliente</th>
                                <th>Fecha</th>
                                <th class="text-end">Monto</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ultimos_pagos)): ?>
                            <tr>
                                <td colspan="3" class="text-center py-3">No hay pagos registrados en este período</td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($ultimos_pagos as $pago): ?>
                                <tr>
                                    <td>
                                        <?php echo $pago['cliente_nombre'] . ' ' . $pago['cliente_apellido']; ?>
                                    </td>
                                    <td>
                                        <small><?php echo date('d/m/Y', strtotime($pago['fecha_pago'])); ?></small>
                                    </td>
                                    <td class="text-end">
                                        $<?php echo number_format($pago['monto_pagado'], 2); ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Descargar reportes -->
        <div class="d-grid gap-2 mb-4">
            <button class="btn btn-outline-primary" id="btnDescargar">
                <i class="fas fa-download me-2"></i> Exportar reporte
            </button>
        </div>
    </div>
    
    <!-- Modal de selección de período -->
    <div class="modal fade" id="modalPeriodo" tabindex="-1" aria-labelledby="modalPeriodoLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalPeriodoLabel">Seleccionar Período</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <form id="formPeriodo" action="" method="GET">
                        <div class="mb-3">
                            <label class="form-label">Período predefinido</label>
                            <div class="d-flex gap-2">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="periodo" id="periodoHoy" value="hoy">
                                    <label class="form-check-label" for="periodoHoy">Hoy</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="periodo" id="periodoSemana" value="semana" checked>
                                    <label class="form-check-label" for="periodoSemana">Última semana</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="periodo" id="periodoMes" value="mes">
                                    <label class="form-check-label" for="periodoMes">Último mes</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="periodo" id="periodoPersonalizado" value="personalizado">
                                <label class="form-check-label" for="periodoPersonalizado">Personalizado</label>
                            </div>
                        </div>
                        
                        <div id="fechasPersonalizadas" class="mb-3 d-none">
                            <div class="row g-2">
                                <div class="col-6">
                                    <label for="fechaInicio" class="form-label">Fecha inicial</label>
                                    <input type="date" class="form-control" id="fechaInicio" name="fecha_inicio" value="<?php echo $fecha_inicio; ?>">
                                </div>
                                <div class="col-6">
                                    <label for="fechaFin" class="form-label">Fecha final</label>
                                    <input type="date" class="form-control" id="fechaFin" name="fecha_fin" value="<?php echo $fecha_fin; ?>">
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="btnAplicarPeriodo">Aplicar</button>
                </div>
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
                <a class="nav-link active text-center" href="reportes.php">
                    <i class="fas fa-chart-bar d-block"></i>
                    Reportes
                </a>
                <a class="nav-link text-center" href="perfil.php">
                    <i class="fas fa-user d-block"></i>
                    Perfil
                </a>
            </div>
        </div>
    </nav>
    
    <!-- JavaScript de Bootstrap -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- JavaScript personalizado -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Gráfico de desempeño diario
            const ctxDesempeno = document.getElementById('graficoDesempeno').getContext('2d');
            let datosDesempeno = <?php echo json_encode($estadisticas['pagos_diarios'] ?? []); ?>;
            let datosMontoDiario = <?php echo json_encode($estadisticas['montos_diarios'] ?? []); ?>;
            
            const graficoDesempeno = new Chart(ctxDesempeno, {
                type: 'bar',
                data: {
                    labels: Object.keys(datosDesempeno),
                    datasets: [{
                        label: 'Cantidad de pagos',
                        data: Object.values(datosDesempeno),
                        backgroundColor: 'rgba(13, 110, 253, 0.7)',
                        borderColor: 'rgba(13, 110, 253, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });
            
            // Toggle entre cantidad de pagos y montos
            document.getElementById('toggleChartType').addEventListener('change', function() {
                const showAmounts = this.checked;
                
                graficoDesempeno.data.datasets[0].label = showAmounts ? 'Monto cobrado ($)' : 'Cantidad de pagos';
                graficoDesempeno.data.datasets[0].data = showAmounts ? Object.values(datosMontoDiario) : Object.values(datosDesempeno);
                
                graficoDesempeno.options.scales.y.ticks.stepSize = showAmounts ? null : 1;
                
                graficoDesempeno.update();
            });
            
            // Gráfico de métodos de pago
            const ctxMetodos = document.getElementById('graficoMetodosPago').getContext('2d');
            let datosMetodos = <?php echo json_encode($estadisticas['metodos_pago'] ?? ['efectivo' => 0, 'transferencia' => 0, 'otro' => 0]); ?>;
            
            const graficoMetodos = new Chart(ctxMetodos, {
                type: 'doughnut',
                data: {
                    labels: ['Efectivo', 'Transferencia', 'Otro'],
                    datasets: [{
                        data: [
                            datosMetodos.efectivo || 0,
                            datosMetodos.transferencia || 0,
                            datosMetodos.otro || 0
                        ],
                        backgroundColor: [
                            'rgba(13, 110, 253, 0.7)',
                            'rgba(25, 135, 84, 0.7)',
                            'rgba(255, 193, 7, 0.7)'
                        ],
                        borderColor: [
                            'rgba(13, 110, 253, 1)',
                            'rgba(25, 135, 84, 1)',
                            'rgba(255, 193, 7, 1)'
                        ],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });
            
            // Mostrar/ocultar fechas personalizadas
            document.querySelectorAll('input[name="periodo"]').forEach(function(radio) {
                radio.addEventListener('change', function() {
                    const fechasPersonalizadas = document.getElementById('fechasPersonalizadas');
                    if (this.value === 'personalizado') {
                        fechasPersonalizadas.classList.remove('d-none');
                    } else {
                        fechasPersonalizadas.classList.add('d-none');
                    }
                });
            });
            
            // Botón aplicar período
            document.getElementById('btnAplicarPeriodo').addEventListener('click', function() {
                document.getElementById('formPeriodo').submit();
            });
            
            // Botón descargar reporte
            document.getElementById('btnDescargar').addEventListener('click', function() {
                alert('Función de exportar reporte en desarrollo');
                // Aquí iría la lógica para generar y descargar el reporte en PDF o Excel
            });
        });
    </script>
</body>
</html>