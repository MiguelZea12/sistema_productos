<?php
session_start();
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/controllers/ProductoController.php';

// Requerir autenticación
requerirAuth();
verificarInactividad();

$controller = new ProductoController();

// Manejar peticiones AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller->handleRequest();
}

$pageTitle = 'Gestión de Productos';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/main.css">
</head>
<body>
    <?php include __DIR__ . '/views/components/sidebar.php'; ?>
    
    <div class="main-layout">
        <?php include __DIR__ . '/views/components/topbar.php'; ?>
        
        <div class="content-wrapper">
            <?php include __DIR__ . '/views/productos/index.php'; ?>
        </div>
    </div>

    <!-- Scripts -->
    <script src="js/app.js"></script>
    <script src="js/productos.js"></script>
</body>
</html>

