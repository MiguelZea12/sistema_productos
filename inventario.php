<?php
session_start();
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/database.php';

// Requerir autenticación
requerirAuth();
verificarInactividad();

$pageTitle = 'Inventario por Bodega';
$db = Database::getInstance();

// Obtener todas las bodegas para el filtro
$stmtBodegas = $db->query("SELECT * FROM bodegas WHERE estado = 'activo' ORDER BY nombre");
$bodegas = $stmtBodegas->fetchAll(PDO::FETCH_ASSOC);

// Filtro de bodega
$bodegaFiltro = isset($_GET['bodega']) ? intval($_GET['bodega']) : 0;

// Obtener inventario
if ($bodegaFiltro > 0) {
    $stmt = $db->prepare("SELECT * FROM inventario_por_bodega WHERE bodega_id = ? ORDER BY producto_nombre");
    $stmt->execute([$bodegaFiltro]);
} else {
    $stmt = $db->query("SELECT * FROM inventario_por_bodega ORDER BY bodega_nombre, producto_nombre");
}
$inventario = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calcular totales
$totales = [
    'productos_diferentes' => 0,
    'stock_total' => 0,
    'cajas_total' => 0
];

$productosUnicos = [];
foreach ($inventario as $item) {
    $totales['stock_total'] += $item['stock_total'];
    $productosUnicos[$item['producto_id']] = true;
}
$totales['productos_diferentes'] = count($productosUnicos);

// Calcular cajas únicas (cajas que tienen productos con stock > 0)
if ($bodegaFiltro > 0) {
    $stmtCajas = $db->prepare("
        SELECT COUNT(DISTINCT cp.caja_id) as total 
        FROM caja_productos cp
        LEFT JOIN (
            SELECT caja_id, producto_id, SUM(cantidad) as total_ingresos
            FROM caja_ingresos
            GROUP BY caja_id, producto_id
        ) ci ON cp.caja_id = ci.caja_id AND cp.producto_id = ci.producto_id
        LEFT JOIN (
            SELECT caja_id, producto_id, SUM(cantidad) as total_egresos
            FROM caja_egresos
            GROUP BY caja_id, producto_id
        ) ce ON cp.caja_id = ce.caja_id AND cp.producto_id = ce.producto_id
        WHERE cp.bodega_id = ?
        AND (cp.cantidad + COALESCE(ci.total_ingresos, 0) - COALESCE(ce.total_egresos, 0)) > 0
    ");
    $stmtCajas->execute([$bodegaFiltro]);
} else {
    $stmtCajas = $db->query("
        SELECT COUNT(DISTINCT cp.caja_id) as total 
        FROM caja_productos cp
        LEFT JOIN (
            SELECT caja_id, producto_id, SUM(cantidad) as total_ingresos
            FROM caja_ingresos
            GROUP BY caja_id, producto_id
        ) ci ON cp.caja_id = ci.caja_id AND cp.producto_id = ci.producto_id
        LEFT JOIN (
            SELECT caja_id, producto_id, SUM(cantidad) as total_egresos
            FROM caja_egresos
            GROUP BY caja_id, producto_id
        ) ce ON cp.caja_id = ce.caja_id AND cp.producto_id = ce.producto_id
        WHERE (cp.cantidad + COALESCE(ci.total_ingresos, 0) - COALESCE(ce.total_egresos, 0)) > 0
    ");
}
$resultCajas = $stmtCajas->fetch(PDO::FETCH_ASSOC);
$totales['cajas_total'] = $resultCajas['total'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="css/base.css">
    <link rel="stylesheet" href="css/layout.css">
    <link rel="stylesheet" href="css/components.css">
    <link rel="stylesheet" href="css/tables.css">
    <link rel="stylesheet" href="css/forms.css">
    <link rel="stylesheet" href="css/modals.css">
    <link rel="stylesheet" href="css/alerts.css">
    <link rel="stylesheet" href="css/utilities.css">
</head>
<body>
    <?php include __DIR__ . '/views/components/sidebar.php'; ?>
    
    <div class="main-layout">
        <?php include __DIR__ . '/views/components/topbar.php'; ?>
        
        <div class="content-wrapper">
            <div class="page-header" style="margin-bottom: 2rem;">
                <div>
                    <h1><i class="fas fa-boxes"></i> <?php echo $pageTitle; ?></h1>
                    <p class="text-muted">Visualiza el stock de productos distribuido en las bodegas</p>
                </div>
            </div>

            <!-- Tarjetas de estadísticas -->
            <div class="grid grid-cols-3 gap-4" style="margin-bottom: 2rem;">
                <div class="card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                    <div class="card-body">
                        <div style="display: flex; align-items: center; gap: 1rem;">
                            <i class="fas fa-cube fa-3x" style="opacity: 0.8;"></i>
                            <div>
                                <div style="font-size: 0.9rem; opacity: 0.9;">Productos Diferentes</div>
                                <div style="font-size: 2.5rem; font-weight: 700;">
                                    <?php echo $totales['productos_diferentes']; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white;">
                    <div class="card-body">
                        <div style="display: flex; align-items: center; gap: 1rem;">
                            <i class="fas fa-layer-group fa-3x" style="opacity: 0.8;"></i>
                            <div>
                                <div style="font-size: 0.9rem; opacity: 0.9;">Stock Total</div>
                                <div style="font-size: 2.5rem; font-weight: 700;">
                                    <?php echo number_format($totales['stock_total']); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white;">
                    <div class="card-body">
                        <div style="display: flex; align-items: center; gap: 1rem;">
                            <i class="fas fa-box fa-3x" style="opacity: 0.8;"></i>
                            <div>
                                <div style="font-size: 0.9rem; opacity: 0.9;">Cajas Totales</div>
                                <div style="font-size: 2.5rem; font-weight: 700;">
                                    <?php echo $totales['cajas_total']; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filtros y búsqueda -->
            <div class="card" style="margin-bottom: 2rem;">
                <div class="card-body">
                    <form method="GET" action="inventario.php" style="display: flex; gap: 1rem; align-items: end;">
                        <div class="form-group" style="flex: 1; margin: 0;">
                            <label class="form-label">
                                <i class="fas fa-warehouse"></i> Filtrar por Bodega
                            </label>
                            <select name="bodega" class="form-control" onchange="this.form.submit()">
                                <option value="0">🌐 Todas las Bodegas</option>
                                <?php foreach ($bodegas as $b): ?>
                                    <option value="<?php echo $b['id']; ?>" <?php echo $bodegaFiltro == $b['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($b['nombre']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group" style="flex: 1; margin: 0;">
                            <label class="form-label">
                                <i class="fas fa-search"></i> Buscar Producto
                            </label>
                            <input type="text" id="buscar" class="form-control" placeholder="Buscar por nombre o código..." onkeyup="filtrarTabla()">
                        </div>
                        
                        <?php if ($bodegaFiltro > 0): ?>
                            <button type="button" onclick="window.location.href='inventario.php'" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Limpiar Filtro
                            </button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <!-- Tabla de inventario -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-list"></i> Inventario Detallado</h3>
                    <button onclick="exportarInventario()" class="btn btn-success">
                        <i class="fas fa-file-excel"></i> Exportar
                    </button>
                </div>
                <div class="card-body">
                    <?php if (empty($inventario)): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            No hay productos en inventario<?php echo $bodegaFiltro > 0 ? ' para esta bodega' : ''; ?>.
                        </div>
                    <?php else: ?>
                        <div class="table-container">
                            <table class="table" id="tabla-inventario">
                                <thead>
                                    <tr>
                                        <th>Bodega</th>
                                        <th>Código</th>
                                        <th>Producto</th>
                                        <th class="text-center">Stock Total</th>
                                        <th class="text-center">N° Cajas</th>
                                        <th class="text-center">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $bodegaActual = '';
                                    foreach ($inventario as $item): 
                                        $cambiBodega = ($item['bodega_nombre'] !== $bodegaActual);
                                        $bodegaActual = $item['bodega_nombre'];
                                    ?>
                                        <tr <?php echo $cambiBodega ? 'style="border-top: 3px solid var(--primary);"' : ''; ?>>
                                            <td>
                                                <?php if ($cambiBodega): ?>
                                                    <strong style="color: var(--primary);">
                                                        <i class="fas fa-warehouse"></i>
                                                        <?php echo htmlspecialchars($item['bodega_nombre']); ?>
                                                    </strong>
                                                <?php endif; ?>
                                            </td>
                                            <td><code><?php echo htmlspecialchars($item['producto_codigo']); ?></code></td>
                                            <td><strong><?php echo htmlspecialchars($item['producto_nombre']); ?></strong></td>
                                            <td class="text-center">
                                                <span class="badge badge-info" style="font-size: 1rem; padding: 0.5rem 1rem;">
                                                    <?php echo number_format($item['stock_total']); ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge badge-secondary">
                                                    <?php echo $item['num_cajas']; ?> <?php echo $item['num_cajas'] == 1 ? 'caja' : 'cajas'; ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <button onclick="verDetalle(<?php echo $item['bodega_id']; ?>, <?php echo $item['producto_id']; ?>)" 
                                                        class="btn btn-sm btn-primary"
                                                        title="Ver detalle por cajas">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Paginación -->
                        <div id="paginacion-inventario"></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="js/app.js"></script>
    <script>
        let allRowsInventario = [];
        let currentPageInventario = 1;
        const itemsPerPageInventario = 15;

        function filtrarTabla() {
            const input = document.getElementById('buscar');
            const filtro = input.value.toUpperCase();
            const tabla = document.getElementById('tabla-inventario');
            const tbody = tabla.querySelector('tbody');
            
            if (!allRowsInventario.length) {
                allRowsInventario = Array.from(tbody.querySelectorAll('tr'));
            }

            const filasFiltradas = allRowsInventario.filter(fila => {
                const codigo = fila.cells[1].textContent || fila.cells[1].innerText;
                const producto = fila.cells[2].textContent || fila.cells[2].innerText;
                return codigo.toUpperCase().indexOf(filtro) > -1 || producto.toUpperCase().indexOf(filtro) > -1;
            });

            // Resetear página al filtrar
            currentPageInventario = 1;
            renderTableInventario(filasFiltradas);
        }

        function renderTableInventario(rows = null) {
            const tabla = document.getElementById('tabla-inventario');
            if (!tabla) return;

            const tbody = tabla.querySelector('tbody');
            
            if (!rows) {
                if (!allRowsInventario.length) {
                    allRowsInventario = Array.from(tbody.querySelectorAll('tr'));
                }
                rows = allRowsInventario;
            }
            
            const totalRows = rows.length;
            const totalPages = Math.ceil(totalRows / itemsPerPageInventario);
            
            // Ocultar todas las filas
            allRowsInventario.forEach(row => row.style.display = 'none');
            
            // Mostrar solo las filas de la página actual
            const startIndex = (currentPageInventario - 1) * itemsPerPageInventario;
            const endIndex = startIndex + itemsPerPageInventario;
            rows.slice(startIndex, endIndex).forEach(row => row.style.display = '');
            
            // Renderizar controles de paginación
            renderPaginacionInventario(totalPages);
        }

        function renderPaginacionInventario(totalPages) {
            const container = document.getElementById('paginacion-inventario');
            if (!container || totalPages <= 1) {
                container.innerHTML = '';
                return;
            }
            
            let html = '<div style="display: flex; justify-content: center; align-items: center; gap: 0.5rem; margin-top: 1.5rem; flex-wrap: wrap;">';
            
            // Botón anterior
            if (currentPageInventario > 1) {
                html += `<button onclick="cambiarPaginaInventario(${currentPageInventario - 1})" class="btn btn-sm btn-secondary">
                    <i class="fas fa-chevron-left"></i> Anterior
                </button>`;
            }
            
            // Páginas
            const maxButtons = 5;
            let startPage = Math.max(1, currentPageInventario - Math.floor(maxButtons / 2));
            let endPage = Math.min(totalPages, startPage + maxButtons - 1);
            
            if (endPage - startPage < maxButtons - 1) {
                startPage = Math.max(1, endPage - maxButtons + 1);
            }
            
            if (startPage > 1) {
                html += `<button onclick="cambiarPaginaInventario(1)" class="btn btn-sm btn-secondary">1</button>`;
                if (startPage > 2) {
                    html += `<span class="text-muted">...</span>`;
                }
            }
            
            for (let i = startPage; i <= endPage; i++) {
                const isActive = i === currentPageInventario;
                html += `<button onclick="cambiarPaginaInventario(${i})" 
                         class="btn btn-sm ${isActive ? 'btn-primary' : 'btn-secondary'}"
                         ${isActive ? 'disabled' : ''}>
                    ${i}
                </button>`;
            }
            
            if (endPage < totalPages) {
                if (endPage < totalPages - 1) {
                    html += `<span class="text-muted">...</span>`;
                }
                html += `<button onclick="cambiarPaginaInventario(${totalPages})" class="btn btn-sm btn-secondary">${totalPages}</button>`;
            }
            
            // Botón siguiente
            if (currentPageInventario < totalPages) {
                html += `<button onclick="cambiarPaginaInventario(${currentPageInventario + 1})" class="btn btn-sm btn-secondary">
                    Siguiente <i class="fas fa-chevron-right"></i>
                </button>`;
            }
            
            html += '</div>';
            container.innerHTML = html;
        }

        window.cambiarPaginaInventario = function(page) {
            currentPageInventario = page;
            
            const input = document.getElementById('buscar');
            const filtro = input.value.toUpperCase();
            
            if (filtro) {
                filtrarTabla();
            } else {
                renderTableInventario();
            }
            
            // Scroll to top of table
            document.getElementById('tabla-inventario').scrollIntoView({ behavior: 'smooth', block: 'start' });
        };

        // Inicializar paginación al cargar
        document.addEventListener('DOMContentLoaded', function() {
            renderTableInventario();
        });

        async function verDetalle(bodegaId, productoId) {
            const result = await API.post('ajax.php', {
                action: 'obtener_detalle_inventario',
                bodega_id: bodegaId,
                producto_id: productoId
            });

            if (!result.success) {
                Toast.show('❌ Error al obtener detalle', 'error');
                return;
            }

            let modalBody = `
                <div style="margin-bottom: 1.5rem;">
                    <h4 style="margin: 0 0 0.5rem 0; color: var(--primary);">
                        <i class="fas fa-cube"></i> ${result.producto.nombre}
                    </h4>
                    <div class="text-muted">
                        <strong>Código:</strong> ${result.producto.codigo} | 
                        <strong>Bodega:</strong> ${result.bodega.nombre}
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Caja</th>
                                <th class="text-center">Cantidad</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
            `;

            result.cajas.forEach(caja => {
                modalBody += `
                    <tr>
                        <td><code>${caja.numero_caja}</code></td>
                        <td class="text-center">
                            <span class="badge badge-info" style="font-size: 1rem; padding: 0.5rem 1rem;">
                                ${caja.cantidad}
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-${caja.estado === 'cerrada' ? 'success' : 'warning'}">
                                ${caja.estado === 'cerrada' ? 'Cerrada' : 'Abierta'}
                            </span>
                        </td>
                    </tr>
                `;
            });

            modalBody += `
                        </tbody>
                        <tfoot>
                            <tr style="font-weight: bold; background: var(--gray-100);">
                                <td>TOTAL</td>
                                <td class="text-center">
                                    <span class="badge badge-primary" style="font-size: 1.1rem; padding: 0.6rem 1.2rem;">
                                        ${result.total}
                                    </span>
                                </td>
                                <td>${result.cajas.length} ${result.cajas.length === 1 ? 'caja' : 'cajas'}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            `;

            new Modal({
                title: '<i class="fas fa-boxes"></i> Detalle por Cajas',
                body: modalBody,
                size: 'large',
                confirmText: 'Cerrar',
                showCancel: false
            });
        }

        function exportarInventario() {
            Toast.show('📊 Exportando inventario...', 'info');
            window.location.href = 'ajax.php?action=exportar_inventario&bodega=' + (<?php echo $bodegaFiltro; ?>);
        }
    </script>
</body>
</html>
