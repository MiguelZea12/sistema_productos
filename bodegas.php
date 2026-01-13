<?php
session_start();
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/database.php';

// Requerir autenticación
requerirAuth();
verificarInactividad();

$pageTitle = 'Gestión de Bodegas';
$db = Database::getInstance();

// Obtener todas las bodegas
$stmt = $db->query("SELECT * FROM bodegas ORDER BY nombre");
$bodegas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Estadísticas por bodega
$stats = [];
foreach ($bodegas as $bodega) {
    // Usar la vista inventario_por_bodega que ya calcula el stock correctamente
    $stmt = $db->prepare("
        SELECT 
            COUNT(DISTINCT producto_id) as total_productos,
            COALESCE(SUM(stock_total), 0) as total_items,
            COALESCE(SUM(num_cajas), 0) as total_cajas
        FROM inventario_por_bodega
        WHERE bodega_id = ?
    ");
    $stmt->execute([$bodega['id']]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $stats[$bodega['id']] = [
        'total_cajas' => $result['total_cajas'],
        'total_productos' => $result['total_productos'],
        'total_items' => $result['total_items']
    ];
}

// Obtener historial de transferencias (últimas 20 cajas transferidas)
$stmtTransferencias = $db->query("
    SELECT 
        t.fecha_transferencia,
        t.caja_id,
        c.numero_caja,
        b1.nombre as bodega_origen_nombre,
        b2.nombre as bodega_destino_nombre,
        COUNT(DISTINCT t.producto_id) as total_productos,
        SUM(t.cantidad) as total_items
    FROM transferencias_bodega t
    INNER JOIN cajas c ON t.caja_id = c.id
    LEFT JOIN bodegas b1 ON t.bodega_origen_id = b1.id
    LEFT JOIN bodegas b2 ON t.bodega_destino_id = b2.id
    GROUP BY t.caja_id, t.fecha_transferencia, c.numero_caja, b1.nombre, b2.nombre
    ORDER BY t.fecha_transferencia DESC
    LIMIT 20
");
$transferencias = $stmtTransferencias->fetchAll(PDO::FETCH_ASSOC);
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
                    <h1><i class="fas fa-warehouse"></i> <?php echo $pageTitle; ?></h1>
                    <p class="text-muted">Gestión de bodegas y transferencias entre ubicaciones</p>
                </div>
                <button onclick="mostrarModalNuevaBodega()" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Nueva Bodega
                </button>
            </div>

            <!-- Cards de Bodegas -->
            <div class="grid grid-cols-2 gap-4" style="margin-bottom: 2rem;">
                <?php foreach ($bodegas as $bodega): ?>
                    <div class="card">
                        <div class="card-header">
                            <div>
                                <h3 style="margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                                    <i class="fas fa-warehouse"></i>
                                    <?php echo htmlspecialchars($bodega['nombre']); ?>
                                </h3>
                                <p class="text-muted text-sm" style="margin: 0.25rem 0 0 0;">
                                    <?php echo htmlspecialchars($bodega['descripcion'] ?: 'Sin descripción'); ?>
                                </p>
                            </div>
                            <span class="badge <?php echo $bodega['estado'] === 'activo' ? 'badge-success' : 'badge-secondary'; ?>">
                                <?php echo ucfirst($bodega['estado']); ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; margin-bottom: 1rem;">
                                <div style="text-align: center; padding: 1rem; background: var(--gray-50); border-radius: 8px;">
                                    <div style="font-size: 2rem; font-weight: 700; color: var(--primary);">
                                        <?php echo $stats[$bodega['id']]['total_cajas']; ?>
                                    </div>
                                    <div class="text-muted text-sm">Cajas</div>
                                </div>
                                <div style="text-align: center; padding: 1rem; background: var(--gray-50); border-radius: 8px;">
                                    <div style="font-size: 2rem; font-weight: 700; color: var(--success);">
                                        <?php echo $stats[$bodega['id']]['total_productos']; ?>
                                    </div>
                                    <div class="text-muted text-sm">Productos</div>
                                </div>
                                <div style="text-align: center; padding: 1rem; background: var(--gray-50); border-radius: 8px;">
                                    <div style="font-size: 2rem; font-weight: 700; color: var(--info);">
                                        <?php echo number_format($stats[$bodega['id']]['total_items']); ?>
                                    </div>
                                    <div class="text-muted text-sm">Items Total</div>
                                </div>
                            </div>
                            <div style="display: flex; gap: 0.5rem;">
                                <button onclick="verDetalleBodega(<?php echo $bodega['id']; ?>)" class="btn btn-sm btn-primary" style="flex: 1;">
                                    <i class="fas fa-eye"></i> Ver Contenido
                                </button>
                                <button onclick="editarBodega(<?php echo $bodega['id']; ?>)" class="btn btn-sm btn-secondary">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <?php if ($bodega['id'] > 2): // No eliminar las 2 primeras ?>
                                    <button onclick="eliminarBodega(<?php echo $bodega['id']; ?>)" class="btn btn-sm btn-danger">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Acceso rápido a módulos relacionados -->
            <div class="grid grid-cols-2 gap-4">
                <a href="transferencias.php" class="card" style="text-decoration: none; transition: transform 0.2s; cursor: pointer;" onmouseover="this.style.transform='translateY(-4px)'" onmouseout="this.style.transform='translateY(0)'">
                    <div class="card-body" style="text-align: center; padding: 2rem;">
                        <i class="fas fa-exchange-alt fa-3x" style="color: var(--warning); margin-bottom: 1rem;"></i>
                        <h3 style="margin: 0 0 0.5rem 0; color: var(--text-primary);">Transferencias</h3>
                        <p class="text-muted" style="margin: 0;">Mover productos o cajas entre bodegas</p>
                    </div>
                </a>
                
                <a href="inventario.php" class="card" style="text-decoration: none; transition: transform 0.2s; cursor: pointer;" onmouseover="this.style.transform='translateY(-4px)'" onmouseout="this.style.transform='translateY(0)'">
                    <div class="card-body" style="text-align: center; padding: 2rem;">
                        <i class="fas fa-boxes fa-3x" style="color: var(--info); margin-bottom: 1rem;"></i>
                        <h3 style="margin: 0 0 0.5rem 0; color: var(--text-primary);">Inventario</h3>
                        <p class="text-muted" style="margin: 0;">Ver stock de productos por bodega</p>
                    </div>
                </a>
            </div>
        </div>
    </div>

    <script src="js/app.js"></script>
    <script>
        async function mostrarModalNuevaBodega() {
            const modalBody = `
                <div class="form-group">
                    <label class="form-label">Nombre de la Bodega</label>
                    <input type="text" id="nombre-bodega" class="form-control" placeholder="Ej: Bodega Norte">
                </div>
                <div class="form-group">
                    <label class="form-label">Descripción</label>
                    <textarea id="descripcion-bodega" class="form-control" rows="3" placeholder="Descripción opcional"></textarea>
                </div>
            `;
            
            new Modal({
                title: '<i class="fas fa-warehouse"></i> Nueva Bodega',
                body: modalBody,
                confirmText: '<i class="fas fa-save"></i> Crear Bodega',
                onConfirm: async () => {
                    const nombre = document.getElementById('nombre-bodega').value.trim();
                    const descripcion = document.getElementById('descripcion-bodega').value.trim();
                    
                    if (!nombre) {
                        Toast.show('⚠️ El nombre es obligatorio', 'warning');
                        return;
                    }
                    
                    const result = await API.post('ajax.php', {
                        action: 'crear_bodega',
                        nombre: nombre,
                        descripcion: descripcion
                    });
                    
                    if (result.success) {
                        Toast.show('✅ Bodega creada exitosamente', 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        Toast.show('❌ Error: ' + (result.message || 'Error desconocido'), 'error');
                    }
                }
            });
        }
        
        async function verDetalleBodega(bodegaId) {
            const result = await API.post('ajax.php', {
                action: 'obtener_inventario_bodega',
                bodega_id: bodegaId
            });
            
            if (!result.success) {
                Toast.show('❌ Error al obtener inventario', 'error');
                return;
            }
            
            const bodega = <?php echo json_encode(array_column($bodegas, null, 'id')); ?>[bodegaId];
            
            let modalBody = `
                <div style="margin-bottom: 1.5rem;">
                    <h4 style="margin: 0; color: var(--primary);">
                        <i class="fas fa-warehouse"></i> ${bodega.nombre}
                    </h4>
                    <p class="text-muted" style="margin: 0.5rem 0 0 0;">${bodega.descripcion || 'Sin descripción'}</p>
                </div>
            `;
            
            if (result.productos && result.productos.length > 0) {
                modalBody += `
                    <div style="margin-bottom: 1rem;">
                        <strong>Total de productos diferentes: ${result.productos.length}</strong>
                    </div>
                    <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Código</th>
                                    <th>Producto</th>
                                    <th class="text-center">Stock Total</th>
                                    <th class="text-center">N° Cajas</th>
                                </tr>
                            </thead>
                            <tbody>
                `;
                
                result.productos.forEach(p => {
                    modalBody += `
                        <tr>
                            <td><code>${p.producto_codigo}</code></td>
                            <td><strong>${p.producto_nombre}</strong></td>
                            <td class="text-center">
                                <span class="badge badge-info" style="font-size: 1rem; padding: 0.5rem 1rem;">
                                    ${p.stock_total}
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="badge badge-secondary">
                                    ${p.num_cajas} ${p.num_cajas == 1 ? 'caja' : 'cajas'}
                                </span>
                            </td>
                        </tr>
                    `;
                });
                
                modalBody += `
                            </tbody>
                        </table>
                    </div>
                `;
            } else {
                modalBody += `
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        Esta bodega no tiene productos en stock actualmente.
                    </div>
                `;
            }
            
            modalBody += `
                <div style="margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid var(--gray-300);">
                    <button onclick="window.location.href='kardex.php?bodega=${bodegaId}'" class="btn btn-primary">
                        <i class="fas fa-list"></i> Ver Kardex Completo
                    </button>
                </div>
            `;
            
            new Modal({
                title: '<i class="fas fa-boxes"></i> Inventario de Bodega',
                body: modalBody,
                size: 'large',
                confirmText: 'Cerrar',
                showCancel: false
            });
        }
    </script>
</body>
</html>
