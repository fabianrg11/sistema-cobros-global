<?php
/**
 * Sidebar para el panel administrativo
 * Sistema de Gestión de Créditos y Cobros
 */

// Obtener ruta actual
$ruta_actual = basename($_SERVER['PHP_SELF']);
?>

<!-- Sidebar -->
<div class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse">
    <div class="position-sticky pt-3">
        <div class="p-3 mb-3 border-bottom">
            <a href="index.php" class="d-flex align-items-center text-decoration-none">
                <span class="fs-5 fw-semibold text-primary">Sistema de Cobros</span>
            </a>
            <div class="small text-muted">Panel de Administración</div>
        </div>
        
        <!-- Barra de búsqueda rápida -->
        <div class="px-3 mb-3">
            <form action="busqueda.php" method="GET">
                <div class="input-group input-group-sm">
                    <input type="text" class="form-control" name="q" placeholder="Buscar..." aria-label="Buscar" id="sidebar-search">
                    <button class="btn btn-primary" type="submit">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </form>
            <small class="text-muted">Ctrl+K para buscar</small>
        </div>

        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?php echo ($ruta_actual == 'index.php') ? 'active' : ''; ?>" href="index.php">
                    <i class="fas fa-tachometer-alt me-2"></i>
                    Dashboard
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo ($ruta_actual == 'clientes.php') ? 'active' : ''; ?>" href="clientes.php">
                    <i class="fas fa-users me-2"></i>
                    Clientes
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo ($ruta_actual == 'creditos.php') ? 'active' : ''; ?>" href="creditos.php">
                    <i class="fas fa-money-bill-wave me-2"></i>
                    Créditos
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo ($ruta_actual == 'cobradores.php') ? 'active' : ''; ?>" href="cobradores.php">
                    <i class="fas fa-user-tie me-2"></i>
                    Cobradores
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo ($ruta_actual == 'pagos.php') ? 'active' : ''; ?>" href="pagos.php">
                    <i class="fas fa-cash-register me-2"></i>
                    Pagos
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo ($ruta_actual == 'rutas.php') ? 'active' : ''; ?>" href="rutas.php">
                    <i class="fas fa-route me-2"></i>
                    Rutas
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo ($ruta_actual == 'reportes.php') ? 'active' : ''; ?>" href="reportes.php">
                    <i class="fas fa-chart-bar me-2"></i>
                    Reportes
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link <?php echo ($ruta_actual == 'busqueda.php') ? 'active' : ''; ?>" href="busqueda.php">
                    <i class="fas fa-search me-2"></i>
                    Buscador Marketing
                </a>
            </li>
        </ul>
        
        <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
            <span>Configuración</span>
        </h6>
        
        <ul class="nav flex-column mb-2">
            <li class="nav-item">
                <a class="nav-link <?php echo ($ruta_actual == 'usuarios.php') ? 'active' : ''; ?>" href="usuarios.php">
                    <i class="fas fa-user-cog me-2"></i>
                    Usuarios
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo ($ruta_actual == 'configuracion.php') ? 'active' : ''; ?>" href="configuracion.php">
                    <i class="fas fa-cogs me-2"></i>
                    Sistema
                </a>
            </li>
        </ul>
        
        <hr>
        
        <div class="px-3">
            <div class="d-flex align-items-center mb-3">
                <span class="me-2 bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                    <i class="fas fa-user"></i>
                </span>
                <div>
                    <div class="fw-bold"><?php echo isset($_SESSION['usuario_nombre']) ? $_SESSION['usuario_nombre'] : 'Administrador'; ?></div>
                    <div class="text-muted small"><?php echo isset($_SESSION['usuario_rol']) ? ucfirst($_SESSION['usuario_rol']) : 'Admin'; ?></div>
                </div>
            </div>
            
            <div class="d-grid gap-2">
                <a href="../logout.php" class="btn btn-sm btn-outline-danger">
                    <i class="fas fa-sign-out-alt me-1"></i> Cerrar Sesión
                </a>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                var searchInput = document.getElementById('sidebar-search');
                if (searchInput) {
                    searchInput.focus();
                    searchInput.select();
                }
            }
        });
    </script>
</div>
</nav>