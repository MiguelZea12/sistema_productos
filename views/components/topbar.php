<div class="topbar">
    <div class="topbar-left">
        <button class="menu-toggle" id="toggle-sidebar">
            <i class="fas fa-bars"></i>
        </button>
        <h1><?php echo $pageTitle ?? 'Sistema de Gestión'; ?></h1>
    </div>
    
    <div class="topbar-right">
        <div class="text-muted text-sm">
            <i class="far fa-calendar-alt"></i>
            <?php echo date('d/m/Y'); ?>
        </div>
        
        <?php if (isset($_SESSION['nombre'])): ?>
        <div class="user-info">
            <i class="fas fa-user-circle"></i>
            <span class="user-name"><?php echo htmlspecialchars($_SESSION['nombre']); ?></span>
            <?php if (isset($_SESSION['rol'])): ?>
            <span class="user-role badge badge-primary"><?php echo ucfirst(htmlspecialchars($_SESSION['rol'])); ?></span>
            <?php endif; ?>
        </div>
        
        <a href="logout.php" class="btn-logout" title="Cerrar Sesión">
            <i class="fas fa-sign-out-alt"></i>
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Overlay para cerrar sidebar en móvil -->
<div class="sidebar-overlay" id="sidebar-overlay"></div>

<script>
// Toggle sidebar en móvil
if (typeof window.sidebarInitialized === 'undefined') {
    window.sidebarInitialized = true;
    
    document.addEventListener('DOMContentLoaded', function() {
        const toggleBtn = document.getElementById('toggle-sidebar');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        
        if (toggleBtn && sidebar && overlay) {
            // Abrir/cerrar sidebar
            toggleBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                const isOpen = sidebar.classList.toggle('open');
                overlay.classList.toggle('active');
                console.log('Sidebar toggled:', isOpen);
            });
            
            // Cerrar sidebar al hacer click en overlay
            overlay.addEventListener('click', function() {
                sidebar.classList.remove('open');
                overlay.classList.remove('active');
            });
            
            // Cerrar sidebar al hacer click fuera en móvil
            document.addEventListener('click', function(e) {
                if (window.innerWidth <= 768 && 
                    sidebar.classList.contains('open') &&
                    !sidebar.contains(e.target) && 
                    !toggleBtn.contains(e.target)) {
                    sidebar.classList.remove('open');
                    overlay.classList.remove('active');
                }
            });
        }
    });
}
</script>
