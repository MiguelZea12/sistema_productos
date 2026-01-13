<?php
session_start();
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/database.php';

// Requerir autenticación
requerirAuth();
verificarInactividad();

$pageTitle = 'Resumen';
$db = Database::getInstance();

// Total de productos en inventario
$stmtStock = $db->query("
    SELECT COALESCE(SUM(stock_total), 0) as total_stock,
           COUNT(DISTINCT producto_id) as total_productos
    FROM inventario_por_bodega
");
$stockData = $stmtStock->fetch(PDO::FETCH_ASSOC);

// Total de cajas cerradas
$stmtCajas = $db->query("SELECT COUNT(*) as total FROM cajas WHERE estado = 'cerrada'");
$cajasData = $stmtCajas->fetch(PDO::FETCH_ASSOC);

// Total de bodegas activas
$stmtBodegas = $db->query("SELECT COUNT(*) as total FROM bodegas WHERE estado = 'activo'");
$bodegasData = $stmtBodegas->fetch(PDO::FETCH_ASSOC);

// Producto más vendido
$stmtMasVendido = $db->query("
    SELECT 
        p.codigo,
        p.nombre,
        SUM(ce.cantidad) as total_vendido
    FROM caja_egresos ce
    INNER JOIN productos p ON ce.producto_id = p.id
    WHERE ce.motivo = 'Venta'
    GROUP BY p.id, p.codigo, p.nombre
    ORDER BY total_vendido DESC
    LIMIT 1
");
$masVendido = $stmtMasVendido->fetch(PDO::FETCH_ASSOC);

// Ventas totales (últimos 30 días)
$stmtVentas = $db->query("
    SELECT 
        COUNT(*) as total_ventas,
        SUM(cantidad) as total_items
    FROM caja_egresos
    WHERE motivo = 'Venta'
    AND DATE(fecha_egreso) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
");
$ventasData = $stmtVentas->fetch(PDO::FETCH_ASSOC);

// Ventas por producto (para gráfico de pastel)
$stmtVentasPorProducto = $db->query("
    SELECT 
        p.nombre,
        p.codigo,
        SUM(ce.cantidad) as total_vendido
    FROM caja_egresos ce
    INNER JOIN productos p ON ce.producto_id = p.id
    WHERE ce.motivo = 'Venta'
    GROUP BY p.id, p.nombre, p.codigo
    ORDER BY total_vendido DESC
");
$ventasPorProducto = $stmtVentasPorProducto->fetchAll(PDO::FETCH_ASSOC);

// Movimientos recientes (últimos 10)
$stmtMovimientos = $db->query("
    SELECT 
        'INGRESO' as tipo,
        c.numero_caja,
        p.nombre as producto_nombre,
        cp.cantidad,
        c.fecha_cierre as fecha,
        'Empaquetado' as motivo
    FROM caja_productos cp
    INNER JOIN cajas c ON cp.caja_id = c.id
    INNER JOIN productos p ON cp.producto_id = p.id
    WHERE c.estado = 'cerrada'
    
    UNION ALL
    
    SELECT 
        'EGRESO' as tipo,
        c.numero_caja,
        p.nombre as producto_nombre,
        ce.cantidad,
        ce.fecha_egreso as fecha,
        ce.motivo
    FROM caja_egresos ce
    INNER JOIN cajas c ON ce.caja_id = c.id
    INNER JOIN productos p ON ce.producto_id = p.id
    
    ORDER BY fecha DESC
    LIMIT 10
");
$movimientos = $stmtMovimientos->fetchAll(PDO::FETCH_ASSOC);

// Inventario por bodega
$stmtInventarioBodega = $db->query("
    SELECT 
        bodega_nombre,
        COUNT(DISTINCT producto_id) as total_productos,
        SUM(stock_total) as total_items
    FROM inventario_por_bodega
    GROUP BY bodega_id, bodega_nombre
    ORDER BY bodega_nombre
");
$inventarioBodegas = $stmtInventarioBodega->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="css/main.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <?php include __DIR__ . '/views/components/sidebar.php'; ?>
    
    <div class="main-layout">
        <?php include __DIR__ . '/views/components/topbar.php'; ?>
        
        <div class="content-wrapper">
            <div class="content">
                <div class="page-header">
                    <h1><i class="fas fa-chart-line"></i> Resumen del Sistema</h1>
                    <p class="text-muted">Vista general de inventario y operaciones</p>
                </div>

                <!-- Tarjetas de estadísticas principales -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
                    <!-- Stock Total -->
                    <div class="card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                        <div class="card-body">
                            <div style="display: flex; align-items: center; justify-content: space-between;">
                                <div>
                                    <p style="margin: 0; opacity: 0.9; font-size: 0.875rem;">Stock Total</p>
                                    <h2 style="margin: 0.5rem 0 0; font-size: 2.5rem;"><?php echo number_format($stockData['total_stock']); ?></h2>
                                    <p style="margin: 0.25rem 0 0; opacity: 0.8; font-size: 0.875rem;">
                                        <?php echo $stockData['total_productos']; ?> productos diferentes
                                    </p>
                                </div>
                                <i class="fas fa-boxes" style="font-size: 3rem; opacity: 0.3;"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Cajas Totales -->
                    <div class="card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white;">
                        <div class="card-body">
                            <div style="display: flex; align-items: center; justify-content: space-between;">
                                <div>
                                    <p style="margin: 0; opacity: 0.9; font-size: 0.875rem;">Cajas Cerradas</p>
                                    <h2 style="margin: 0.5rem 0 0; font-size: 2.5rem;"><?php echo number_format($cajasData['total']); ?></h2>
                                    <p style="margin: 0.25rem 0 0; opacity: 0.8; font-size: 0.875rem;">En el sistema</p>
                                </div>
                                <i class="fas fa-box" style="font-size: 3rem; opacity: 0.3;"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Bodegas -->
                    <div class="card" style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); color: white;">
                        <div class="card-body">
                            <div style="display: flex; align-items: center; justify-content: space-between;">
                                <div>
                                    <p style="margin: 0; opacity: 0.9; font-size: 0.875rem;">Bodegas Activas</p>
                                    <h2 style="margin: 0.5rem 0 0; font-size: 2.5rem;"><?php echo number_format($bodegasData['total']); ?></h2>
                                    <p style="margin: 0.25rem 0 0; opacity: 0.8; font-size: 0.875rem;">Ubicaciones</p>
                                </div>
                                <i class="fas fa-warehouse" style="font-size: 3rem; opacity: 0.3;"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Ventas (30 días) -->
                    <div class="card" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white;">
                        <div class="card-body">
                            <div style="display: flex; align-items: center; justify-content: space-between;">
                                <div>
                                    <p style="margin: 0; opacity: 0.9; font-size: 0.875rem;">Ventas (30 días)</p>
                                    <h2 style="margin: 0.5rem 0 0; font-size: 2.5rem;"><?php echo number_format($ventasData['total_items'] ?? 0); ?></h2>
                                    <p style="margin: 0.25rem 0 0; opacity: 0.8; font-size: 0.875rem;">
                                        <?php echo number_format($ventasData['total_ventas'] ?? 0); ?> transacciones
                                    </p>
                                </div>
                                <i class="fas fa-shopping-cart" style="font-size: 3rem; opacity: 0.3;"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Producto Más Vendido -->
                <?php if ($masVendido): ?>
                <div class="card" style="margin-bottom: 2rem; background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); color: white;">
                    <div class="card-header" style="border-bottom: 1px solid rgba(255,255,255,0.2);">
                        <h3 style="margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                            <i class="fas fa-trophy"></i> Producto Más Vendido
                        </h3>
                    </div>
                    <div class="card-body">
                        <div style="display: flex; align-items: center; justify-content: space-between;">
                            <div>
                                <h2 style="margin: 0; font-size: 2rem;"><?php echo htmlspecialchars($masVendido['nombre']); ?></h2>
                                <p style="margin: 0.5rem 0 0; opacity: 0.9; font-size: 1.1rem;">
                                    Código: <?php echo htmlspecialchars($masVendido['codigo']); ?>
                                </p>
                            </div>
                            <div style="text-align: center;">
                                <div style="font-size: 3rem; font-weight: 700;"><?php echo number_format($masVendido['total_vendido']); ?></div>
                                <div style="opacity: 0.9;">unidades vendidas</div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <div class="grid grid-cols-2 gap-4" style="margin-bottom: 2rem;">
                    <!-- Gráfico de Ventas por Producto -->
                    <div class="card">
                        <div class="card-header">
                            <h3 style="margin: 0;"><i class="fas fa-chart-pie"></i> Ventas por Producto</h3>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($ventasPorProducto)): ?>
                                <canvas id="ventasChart" style="max-height: 350px;"></canvas>
                            <?php else: ?>
                                <p class="text-muted text-center" style="padding: 3rem;">No hay ventas registradas</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Inventario por Bodega -->
                    <div class="card">
                        <div class="card-header">
                            <h3 style="margin: 0;"><i class="fas fa-warehouse"></i> Inventario por Bodega</h3>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($inventarioBodegas)): ?>
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Bodega</th>
                                            <th>Productos</th>
                                            <th>Stock Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($inventarioBodegas as $inv): ?>
                                            <tr>
                                                <td><i class="fas fa-warehouse text-primary"></i> <?php echo htmlspecialchars($inv['bodega_nombre']); ?></td>
                                                <td><?php echo number_format($inv['total_productos']); ?></td>
                                                <td><strong><?php echo number_format($inv['total_items']); ?></strong></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <p class="text-muted text-center">No hay inventario disponible</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4" style="margin-bottom: 2rem;">
                    <!-- Movimientos Recientes -->
                    <div class="card">
                        <div class="card-header">
                            <h3 style="margin: 0;"><i class="fas fa-history"></i> Movimientos Recientes</h3>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($movimientos)): ?>
                                <div style="max-height: 400px; overflow-y: auto;">
                                    <?php foreach ($movimientos as $mov): ?>
                                        <div style="padding: 0.75rem; margin-bottom: 0.5rem; background: var(--gray-50); border-radius: 8px; border-left: 4px solid <?php echo $mov['tipo'] === 'INGRESO' ? 'var(--success)' : 'var(--warning)'; ?>;">
                                            <div style="display: flex; justify-content: space-between; align-items: start;">
                                                <div>
                                                    <div style="font-weight: 600; margin-bottom: 0.25rem;">
                                                        <?php if ($mov['tipo'] === 'INGRESO'): ?>
                                                            <span class="badge badge-success"><i class="fas fa-arrow-down"></i> INGRESO</span>
                                                        <?php else: ?>
                                                            <span class="badge badge-warning"><i class="fas fa-arrow-up"></i> EGRESO</span>
                                                        <?php endif; ?>
                                                        <?php echo htmlspecialchars($mov['producto_nombre']); ?>
                                                    </div>
                                                    <div class="text-muted text-sm">
                                                        <?php echo htmlspecialchars($mov['numero_caja']); ?> • <?php echo htmlspecialchars($mov['motivo']); ?>
                                                    </div>
                                                </div>
                                                <div style="text-align: right;">
                                                    <div style="font-weight: 700; font-size: 1.1rem;"><?php echo number_format($mov['cantidad']); ?></div>
                                                    <div class="text-muted text-sm"><?php echo date('d/m/Y H:i', strtotime($mov['fecha'])); ?></div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-muted text-center">No hay movimientos recientes</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Accesos Rápidos -->
                <div class="card">
                    <div class="card-header">
                        <h3 style="margin: 0;"><i class="fas fa-rocket"></i> Accesos Rápidos</h3>
                    </div>
                    <div class="card-body">
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                            <a href="views/empaquetado/" class="btn btn-primary" style="text-decoration: none; padding: 1.5rem;">
                                <i class="fas fa-box-open"></i> Empaquetado
                            </a>
                            <a href="egresos.php" class="btn btn-warning" style="text-decoration: none; padding: 1.5rem;">
                                <i class="fas fa-minus-circle"></i> Registrar Egreso
                            </a>
                            <a href="transferencias.php" class="btn btn-info" style="text-decoration: none; padding: 1.5rem;">
                                <i class="fas fa-exchange-alt"></i> Transferencias
                            </a>
                            <a href="inventario.php" class="btn btn-secondary" style="text-decoration: none; padding: 1.5rem;">
                                <i class="fas fa-boxes"></i> Ver Inventario
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if (!empty($ventasPorProducto)): ?>
    <script>
        // Datos para el gráfico de pastel
        const ventasData = {
            labels: [
                <?php foreach ($ventasPorProducto as $venta): ?>
                    '<?php echo addslashes($venta['nombre']); ?>',
                <?php endforeach; ?>
            ],
            datasets: [{
                label: 'Unidades Vendidas',
                data: [
                    <?php foreach ($ventasPorProducto as $venta): ?>
                        <?php echo $venta['total_vendido']; ?>,
                    <?php endforeach; ?>
                ],
                backgroundColor: [
                    'rgba(163, 135, 247, 0.8)',  // Morado pastel
                    'rgba(255, 138, 188, 0.8)',  // Rosa pastel
                    'rgba(138, 201, 255, 0.8)',  // Azul pastel
                    'rgba(165, 234, 188, 0.8)',  // Verde pastel
                    'rgba(255, 207, 138, 0.8)',  // Naranja pastel
                    'rgba(255, 182, 193, 0.8)',  // Rosa claro
                    'rgba(176, 224, 230, 0.8)',  // Celeste
                    'rgba(221, 160, 221, 0.8)',  // Violeta pastel
                ],
                borderColor: [
                    'rgba(163, 135, 247, 1)',
                    'rgba(255, 138, 188, 1)',
                    'rgba(138, 201, 255, 1)',
                    'rgba(165, 234, 188, 1)',
                    'rgba(255, 207, 138, 1)',
                    'rgba(255, 182, 193, 1)',
                    'rgba(176, 224, 230, 1)',
                    'rgba(221, 160, 221, 1)',
                ],
                borderWidth: 2
            }]
        };

        // Configuración del gráfico
        const config = {
            type: 'pie',
            data: ventasData,
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 15,
                            font: {
                                size: 13,
                                family: 'Inter'
                            },
                            color: '#4a4a4a'
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                label += context.parsed + ' unidades';
                                
                                // Calcular porcentaje
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((context.parsed / total) * 100).toFixed(1);
                                label += ' (' + percentage + '%)';
                                
                                return label;
                            }
                        }
                    }
                }
            }
        };

        // Crear el gráfico
        const ventasChart = new Chart(
            document.getElementById('ventasChart'),
            config
        );
    </script>
    <?php endif; ?>
</body>
</html>
