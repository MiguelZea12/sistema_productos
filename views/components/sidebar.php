<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <i class="fas fa-boxes"></i>
        </div>
        <div class="sidebar-title">Sistema QR</div>
    </div>
    
    <nav class="sidebar-nav">
        <a href="dashboard.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
            <i class="fas fa-chart-line"></i>
            <span>Resumen</span>
        </a>
        
        <div class="nav-divider"></div>
        
        <a href="productos.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'productos.php' ? 'active' : ''; ?>">
            <i class="fas fa-cubes"></i>
            <span>Productos</span>
        </a>
        
        <a href="index.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
            <i class="fas fa-box-open"></i>
            <span>Empaquetado</span>
        </a>
        
        <div class="nav-divider"></div>
        
        <a href="bodegas.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'bodegas.php' ? 'active' : ''; ?>">
            <i class="fas fa-warehouse"></i>
            <span>Bodegas</span>
        </a>
        
        <a href="inventario.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'inventario.php' ? 'active' : ''; ?>">
            <i class="fas fa-boxes"></i>
            <span>Inventario</span>
        </a>
        
        <a href="transferencias.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'transferencias.php' ? 'active' : ''; ?>">
            <i class="fas fa-exchange-alt"></i>
            <span>Transferencias</span>
        </a>
        
        <a href="egresos.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'egresos.php' ? 'active' : ''; ?>">
            <i class="fas fa-arrow-circle-down"></i>
            <span>Ventas/Egresos</span>
        </a>
        
        <div class="nav-divider"></div>
        
        <a href="kardex.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'kardex.php' ? 'active' : ''; ?>">
            <i class="fas fa-clipboard-list"></i>
            <span>Kardex</span>
        </a>
        
        <a href="reportes.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'reportes.php' ? 'active' : ''; ?>">
            <i class="fas fa-file-alt"></i>
            <span>Reportes</span>
        </a>
        
    </nav>
</div>
