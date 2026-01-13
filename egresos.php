<?php
session_start();
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/database.php';

// Requerir autenticación
requerirAuth();
verificarInactividad();

$pageTitle = 'Gestión de Egresos';
$db = Database::getInstance();

// Obtener todas las bodegas
$stmtBodegas = $db->query("SELECT * FROM bodegas WHERE estado = 'activo' ORDER BY nombre");
$bodegas = $stmtBodegas->fetchAll(PDO::FETCH_ASSOC);

// Estadísticas de egresos
$stmtStats = $db->query("
    SELECT 
        COUNT(DISTINCT id) as total_egresos,
        COUNT(DISTINCT producto_id) as total_productos,
        SUM(cantidad) as total_items
    FROM caja_egresos
    WHERE DATE(fecha_egreso) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
");
$stats = $stmtStats->fetch(PDO::FETCH_ASSOC);

// Egresos por motivo (últimos 30 días)
$stmtMotivos = $db->query("
    SELECT 
        motivo,
        COUNT(*) as cantidad,
        SUM(cantidad) as items
    FROM caja_egresos
    WHERE DATE(fecha_egreso) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY motivo
    ORDER BY items DESC
    LIMIT 5
");
$egresosPorMotivo = $stmtMotivos->fetchAll(PDO::FETCH_ASSOC);

// Últimos egresos
$stmtUltimos = $db->query("
    SELECT 
        ce.fecha_egreso,
        ce.motivo,
        ce.comentario,
        ce.cantidad,
        p.nombre as producto_nombre,
        p.codigo as producto_codigo,
        c.numero_caja,
        b.nombre as bodega_nombre
    FROM caja_egresos ce
    INNER JOIN productos p ON ce.producto_id = p.id
    INNER JOIN cajas c ON ce.caja_id = c.id
    LEFT JOIN bodegas b ON ce.bodega_id = b.id
    ORDER BY ce.fecha_egreso DESC
    LIMIT 10
");
$ultimosEgresos = $stmtUltimos->fetchAll(PDO::FETCH_ASSOC);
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
                    <h1><i class="fas fa-arrow-circle-down"></i> <?php echo $pageTitle; ?></h1>
                    <p class="text-muted">Registra egresos (salidas) de productos por bodega</p>
                </div>
                <button onclick="mostrarModalNuevoEgreso()" class="btn btn-warning">
                    <i class="fas fa-minus-circle"></i> Nuevo Egreso
                </button>
            </div>

            <!-- Estadísticas -->
            <div class="grid grid-cols-3 gap-4" style="margin-bottom: 2rem;">
                <div class="card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                    <div class="card-body">
                        <div style="display: flex; align-items: center; gap: 1rem;">
                            <i class="fas fa-file-export fa-3x" style="opacity: 0.8;"></i>
                            <div>
                                <div style="font-size: 0.9rem; opacity: 0.9;">Egresos (30 días)</div>
                                <div style="font-size: 2.5rem; font-weight: 700;">
                                    <?php echo number_format($stats['total_egresos']); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white;">
                    <div class="card-body">
                        <div style="display: flex; align-items: center; gap: 1rem;">
                            <i class="fas fa-cubes fa-3x" style="opacity: 0.8;"></i>
                            <div>
                                <div style="font-size: 0.9rem; opacity: 0.9;">Productos</div>
                                <div style="font-size: 2.5rem; font-weight: 700;">
                                    <?php echo number_format($stats['total_productos']); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); color: white;">
                    <div class="card-body">
                        <div style="display: flex; align-items: center; gap: 1rem;">
                            <i class="fas fa-layer-group fa-3x" style="opacity: 0.8;"></i>
                            <div>
                                <div style="font-size: 0.9rem; opacity: 0.9;">Items Totales</div>
                                <div style="font-size: 2.5rem; font-weight: 700;">
                                    <?php echo number_format($stats['total_items']); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4" style="margin-bottom: 2rem;">
                <!-- Egresos por motivo -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-chart-pie"></i> Egresos por Motivo (30 días)</h3>
                    </div>
                    <div class="card-body">
                        <?php if (empty($egresosPorMotivo)): ?>
                            <div class="text-muted text-center" style="padding: 2rem;">
                                <i class="fas fa-inbox" style="font-size: 3rem; opacity: 0.3; margin-bottom: 1rem;"></i>
                                <p>No hay egresos registrados</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($egresosPorMotivo as $motivo): ?>
                                <div style="margin-bottom: 1rem;">
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.25rem;">
                                        <strong><?php echo htmlspecialchars($motivo['motivo']); ?></strong>
                                        <span class="badge badge-warning"><?php echo number_format($motivo['items']); ?> items</span>
                                    </div>
                                    <div style="background: var(--gray-200); height: 8px; border-radius: 4px; overflow: hidden;">
                                        <?php 
                                        $maxItems = $egresosPorMotivo[0]['items'];
                                        $percentage = ($motivo['items'] / $maxItems) * 100;
                                        ?>
                                        <div style="background: var(--warning); height: 100%; width: <?php echo $percentage; ?>%; transition: width 0.3s;"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Instrucciones -->
                <div class="card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                    <div class="card-body">
                        <h3 style="margin: 0 0 1rem 0; color: white;"><i class="fas fa-info-circle"></i> ¿Cómo registrar un egreso?</h3>
                        <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                            <div style="display: flex; align-items: start; gap: 0.75rem;">
                                <div style="width: 32px; height: 32px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-weight: bold;">1</div>
                                <div>
                                    <strong>Selecciona la bodega</strong>
                                    <div style="opacity: 0.9; font-size: 0.9rem;">De donde saldrán los productos</div>
                                </div>
                            </div>
                            <div style="display: flex; align-items: start; gap: 0.75rem;">
                                <div style="width: 32px; height: 32px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-weight: bold;">2</div>
                                <div>
                                    <strong>Elige el tipo</strong>
                                    <div style="opacity: 0.9; font-size: 0.9rem;">Por caja o por productos individuales</div>
                                </div>
                            </div>
                            <div style="display: flex; align-items: start; gap: 0.75rem;">
                                <div style="width: 32px; height: 32px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-weight: bold;">3</div>
                                <div>
                                    <strong>Define cantidades y motivo</strong>
                                    <div style="opacity: 0.9; font-size: 0.9rem;">Venta, daño, merma, devolución, etc.</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Últimos egresos -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-history"></i> Últimos Egresos Registrados</h3>
                </div>
                <div class="card-body">
                    <?php if (empty($ultimosEgresos)): ?>
                        <div class="text-muted text-center" style="padding: 3rem;">
                            <i class="fas fa-inbox" style="font-size: 4rem; opacity: 0.3; margin-bottom: 1rem;"></i>
                            <h4>No hay egresos registrados</h4>
                            <p>Haz clic en "Nuevo Egreso" para comenzar</p>
                        </div>
                    <?php else: ?>
                        <div class="table-container">
                            <table class="table" id="tabla-egresos">
                                <thead>
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Producto</th>
                                        <th>Caja</th>
                                        <th>Bodega</th>
                                        <th>Motivo</th>
                                        <th class="text-center">Cantidad</th>
                                        <th>Comentario</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($ultimosEgresos as $egreso): ?>
                                        <tr>
                                            <td><?php echo date('d/m/Y H:i', strtotime($egreso['fecha_egreso'])); ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($egreso['producto_nombre']); ?></strong>
                                                <div class="text-muted text-sm">
                                                    <code><?php echo htmlspecialchars($egreso['producto_codigo']); ?></code>
                                                </div>
                                            </td>
                                            <td><code><?php echo htmlspecialchars($egreso['numero_caja']); ?></code></td>
                                            <td>
                                                <span class="badge badge-info">
                                                    <i class="fas fa-warehouse"></i>
                                                    <?php echo htmlspecialchars($egreso['bodega_nombre']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge badge-warning">
                                                    <?php echo htmlspecialchars($egreso['motivo']); ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <strong style="font-size: 1.1rem; color: var(--danger);">
                                                    <?php echo number_format($egreso['cantidad']); ?>
                                                </strong>
                                            </td>
                                            <td class="text-muted">
                                                <?php echo htmlspecialchars($egreso['comentario'] ?: '-'); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Paginación -->
                        <div id="paginacion-egresos"></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="js/app.js"></script>
    <script>
        const bodegas = <?php echo json_encode($bodegas); ?>;
        let productosDisponibles = [];
        let cajaSeleccionada = null;
        let bodegaSeleccionada = null;

        async function mostrarModalNuevoEgreso() {
            let modalBody = `
                <div class="form-group">
                    <label class="form-label" style="font-size: 1.1rem; font-weight: 600; color: var(--primary);">
                        <i class="fas fa-warehouse"></i> Seleccionar Bodega
                    </label>
                    <select id="bodega-egreso" class="form-control" onchange="cambiarBodega(this.value)">
                        <option value="">-- Seleccionar Bodega --</option>
            `;
            
            bodegas.forEach(b => {
                modalBody += `<option value="${b.id}">${b.nombre}</option>`;
            });
            
            modalBody += `
                    </select>
                </div>
                
                <div id="tipo-egreso-container" style="display: none;">
                    <div class="form-group">
                        <label class="form-label" style="font-size: 1.1rem; font-weight: 600; color: var(--primary);">
                            <i class="fas fa-list-ul"></i> ¿Qué deseas egresar?
                        </label>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-top: 0.5rem;">
                            <button type="button" onclick="seleccionarTipoEgreso('caja')" 
                                    class="btn btn-outline-primary" 
                                    style="padding: 1.5rem; font-size: 1rem; display: flex; flex-direction: column; align-items: center; gap: 0.5rem;">
                                <i class="fas fa-box fa-2x"></i>
                                <span style="font-weight: 600;">Por Caja</span>
                                <span style="font-size: 0.85rem; opacity: 0.8;">Egresar toda una caja</span>
                            </button>
                            <button type="button" onclick="seleccionarTipoEgreso('productos')" 
                                    class="btn btn-outline-success" 
                                    style="padding: 1.5rem; font-size: 1rem; display: flex; flex-direction: column; align-items: center; gap: 0.5rem;">
                                <i class="fas fa-boxes fa-2x"></i>
                                <span style="font-weight: 600;">Por Productos</span>
                                <span style="font-size: 0.85rem; opacity: 0.8;">Seleccionar productos individuales</span>
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="form-group" id="caja-container" style="display: none;">
                    <label class="form-label">
                        <i class="fas fa-box"></i> Seleccionar Caja
                    </label>
                    <select id="caja-egreso" class="form-control" onchange="cargarProductosCaja(this.value)">
                        <option value="">-- Seleccionar Caja --</option>
                    </select>
                </div>
                
                <div id="productos-container"></div>
            `;
            
            new Modal({
                title: '<i class="fas fa-minus-circle"></i> Registrar Nuevo Egreso',
                body: modalBody,
                size: 'large',
                confirmText: '<i class="fas fa-check"></i> Registrar Egreso',
                confirmClass: 'btn-warning',
                onConfirm: async () => {
                    await registrarEgreso();
                }
            });
        }

        window.cambiarBodega = function(bodegaId) {
            const tipoEgresoContainer = document.getElementById('tipo-egreso-container');
            const cajaContainer = document.getElementById('caja-container');
            const productosContainer = document.getElementById('productos-container');
            
            bodegaSeleccionada = bodegaId || null;
            productosContainer.innerHTML = '';
            productosDisponibles = [];
            cajaSeleccionada = null;
            
            if (bodegaId) {
                tipoEgresoContainer.style.display = 'block';
            } else {
                tipoEgresoContainer.style.display = 'none';
            }
            
            cajaContainer.style.display = 'none';
        };

        window.seleccionarTipoEgreso = function(tipo) {
            if (tipo === 'caja') {
                cargarCajasBodega(bodegaSeleccionada);
            } else if (tipo === 'productos') {
                cargarProductosDirectosBodega(bodegaSeleccionada);
            }
        };

        window.cargarCajasBodega = async function(bodegaId) {
            const selectCaja = document.getElementById('caja-egreso');
            const cajaContainer = document.getElementById('caja-container');
            const productosContainer = document.getElementById('productos-container');
            
            productosContainer.innerHTML = '';
            productosDisponibles = [];
            cajaSeleccionada = null;
            
            if (!bodegaId) {
                cajaContainer.style.display = 'none';
                selectCaja.innerHTML = '<option value="">-- Primero selecciona una bodega --</option>';
                return;
            }
            
            // Obtener cajas de la bodega
            const result = await API.post('ajax.php', {
                action: 'obtener_cajas_para_transferencia'
            });
            
            if (result.success && result.cajas) {
                const cajasFiltradas = result.cajas.filter(c => c.bodega_id == bodegaId);
                
                if (cajasFiltradas.length === 0) {
                    cajaContainer.style.display = 'block';
                    selectCaja.innerHTML = '<option value="">-- No hay cajas en esta bodega --</option>';
                    selectCaja.disabled = true;
                    return;
                }
                
                cajaContainer.style.display = 'block';
                selectCaja.disabled = false;
                selectCaja.innerHTML = '<option value="">-- Seleccionar Caja --</option>';
                cajasFiltradas.forEach(caja => {
                    selectCaja.innerHTML += `<option value="${caja.id}">${caja.numero_caja}</option>`;
                });
            }
        };

        window.cargarProductosCaja = async function(cajaId) {
            const container = document.getElementById('productos-container');
            
            if (!cajaId) {
                container.innerHTML = '';
                productosDisponibles = [];
                cajaSeleccionada = null;
                return;
            }
            
            cajaSeleccionada = cajaId;
            
            const result = await API.post('ajax.php', {
                action: 'obtener_productos_caja',
                caja_id: cajaId,
                bodega_id: bodegaSeleccionada
            });
            
            console.log('Productos recibidos:', result);
            
            if (result.success && result.productos && result.productos.length > 0) {
                productosDisponibles = result.productos;
                
                let html = `
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-tag"></i> Motivo del Egreso
                        </label>
                        <select id="motivo-egreso" class="form-control">
                            <option value="Venta">Venta</option>
                            <option value="Devolución">Devolución</option>
                            <option value="Merma">Merma</option>
                            <option value="Daño">Daño</option>
                            <option value="Transferencia">Transferencia</option>
                            <option value="Otro">Otro</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-comment"></i> Comentario (opcional)
                        </label>
                        <textarea id="comentario-egreso" class="form-control" rows="2" placeholder="Agrega detalles adicionales..."></textarea>
                    </div>
                    
                    <h4 style="margin: 1.5rem 0 1rem; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-boxes"></i>
                        Productos Disponibles en esta Caja
                    </h4>
                    
                    <div style="max-height: 400px; overflow-y: auto; border: 1px solid var(--gray-300); border-radius: 8px; padding: 0.5rem;">
                `;
                
                result.productos.forEach((p, index) => {
                    html += `
                        <div style="padding: 1rem; background: var(--gray-50); border-radius: 8px; margin-bottom: 0.75rem;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                                <div>
                                    <strong style="font-size: 1.1rem;">${p.nombre}</strong>
                                    <div class="text-muted text-sm">Código: ${p.codigo}</div>
                                </div>
                                <span class="badge badge-info" style="font-size: 1rem; padding: 0.5rem 1rem;">
                                    Stock: ${p.cantidad}
                                </span>
                            </div>
                            <div style="display: flex; gap: 0.5rem; align-items: center;">
                                <label style="margin: 0; min-width: 140px; font-weight: 600;">
                                    <i class="fas fa-arrow-down"></i> Cantidad a egresar:
                                </label>
                                <input type="number" 
                                       id="cantidad-${index}" 
                                       class="form-control" 
                                       value="0" 
                                       min="0" 
                                       max="${p.cantidad}"
                                       placeholder="0"
                                       style="max-width: 120px; font-size: 1.1rem; font-weight: bold;">
                                <button onclick="establecerCantidad(${index}, ${p.cantidad})" 
                                        class="btn btn-sm btn-secondary"
                                        title="Seleccionar todo el stock">
                                    <i class="fas fa-check-double"></i> Todo
                                </button>
                            </div>
                        </div>
                    `;
                });
                
                html += '</div>';
                container.innerHTML = html;
            } else {
                container.innerHTML = `
                    <div class="alert alert-warning" style="margin-top: 1rem;">
                        <i class="fas fa-exclamation-triangle"></i>
                        Esta caja no tiene productos disponibles
                    </div>
                `;
                productosDisponibles = [];
            }
        };

        window.cargarProductosDirectosBodega = async function(bodegaId) {
            const container = document.getElementById('productos-container');
            const cajaContainer = document.getElementById('caja-container');
            
            cajaContainer.style.display = 'none';
            cajaSeleccionada = null;
            
            if (!bodegaId) {
                container.innerHTML = '';
                return;
            }
            
            // Obtener TODOS los productos disponibles en la bodega (sin importar caja)
            const result = await API.post('ajax.php', {
                action: 'obtener_productos_bodega',
                bodega_id: bodegaId
            });
            
            console.log('Productos en bodega:', result);
            
            if (result.success && result.productos && result.productos.length > 0) {
                productosDisponibles = result.productos;
                
                let html = `
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-tag"></i> Motivo del Egreso
                        </label>
                        <select id="motivo-egreso" class="form-control">
                            <option value="Venta">Venta</option>
                            <option value="Devolución">Devolución</option>
                            <option value="Merma">Merma</option>
                            <option value="Daño">Daño</option>
                            <option value="Transferencia">Transferencia</option>
                            <option value="Otro">Otro</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-comment"></i> Comentario (opcional)
                        </label>
                        <textarea id="comentario-egreso" class="form-control" rows="2" placeholder="Agrega detalles adicionales..."></textarea>
                    </div>
                    
                    <h4 style="margin: 1.5rem 0 1rem; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-boxes"></i>
                        Productos Disponibles en esta Bodega
                    </h4>
                    
                    <div style="max-height: 400px; overflow-y: auto; border: 1px solid var(--gray-300); border-radius: 8px; padding: 0.5rem;">
                `;
                
                result.productos.forEach((p, index) => {
                    html += `
                        <div style="padding: 1rem; background: var(--gray-50); border-radius: 8px; margin-bottom: 0.75rem;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                                <div>
                                    <strong style="font-size: 1.1rem;">${p.nombre}</strong>
                                    <div class="text-muted text-sm">Código: ${p.codigo}</div>
                                    ${p.caja_numero ? `<div class="text-muted text-sm"><i class="fas fa-box"></i> ${p.caja_numero}</div>` : ''}
                                </div>
                                <span class="badge badge-info" style="font-size: 1rem; padding: 0.5rem 1rem;">
                                    Stock: ${p.cantidad_total}
                                </span>
                            </div>
                            <div style="display: flex; gap: 0.5rem; align-items: center;">
                                <label style="margin: 0; min-width: 140px; font-weight: 600;">
                                    <i class="fas fa-arrow-down"></i> Cantidad a egresar:
                                </label>
                                <input type="number" 
                                       id="cantidad-${index}" 
                                       class="form-control" 
                                       value="0" 
                                       min="0" 
                                       max="${p.cantidad_total}"
                                       placeholder="0"
                                       style="max-width: 120px; font-size: 1.1rem; font-weight: bold;"
                                       data-caja-id="${p.caja_id}">
                                <button onclick="establecerCantidad(${index}, ${p.cantidad_total})" 
                                        class="btn btn-sm btn-secondary"
                                        title="Seleccionar todo el stock">
                                    <i class="fas fa-check-double"></i> Todo
                                </button>
                            </div>
                        </div>
                    `;
                });
                
                html += '</div>';
                container.innerHTML = html;
            } else {
                container.innerHTML = `
                    <div class="alert alert-warning" style="margin-top: 1rem;">
                        <i class="fas fa-exclamation-triangle"></i>
                        No hay productos disponibles en esta bodega
                    </div>
                `;
                productosDisponibles = [];
            }
        };

        window.establecerCantidad = function(index, cantidad) {
            document.getElementById(`cantidad-${index}`).value = cantidad;
        };

        async function registrarEgreso() {
            const motivo = document.getElementById('motivo-egreso').value.trim();
            const comentario = document.getElementById('comentario-egreso').value.trim();
            
            if (!motivo) {
                Toast.show('⚠️ Debes seleccionar un motivo', 'warning');
                return;
            }
            
            const egresos = [];
            
            productosDisponibles.forEach((p, index) => {
                const inputCantidad = document.getElementById(`cantidad-${index}`);
                const cantidad = parseInt(inputCantidad.value || 0);
                const maxCantidad = cajaSeleccionada ? p.cantidad : p.cantidad_total;
                
                if (cantidad > 0) {
                    if (cantidad > maxCantidad) {
                        Toast.show(`❌ La cantidad de "${p.nombre}" no puede ser mayor a ${maxCantidad}`, 'error');
                        throw new Error('Cantidad inválida');
                    }
                    
                    const egreso = {
                        producto_id: p.id,
                        producto_nombre: p.nombre,
                        cantidad: cantidad
                    };
                    
                    // Si estamos en modo sin caja, necesitamos la caja_id del producto
                    if (!cajaSeleccionada && inputCantidad.dataset.cajaId) {
                        egreso.caja_id = inputCantidad.dataset.cajaId;
                    }
                    
                    egresos.push(egreso);
                }
            });
            
            if (egresos.length === 0) {
                Toast.show('⚠️ Debes ingresar al menos un producto con cantidad', 'warning');
                return;
            }
            
            // Si hay caja seleccionada, usar el método antiguo
            if (cajaSeleccionada) {
                const result = await API.post('ajax.php', {
                    action: 'registrar_egreso_caja',
                    caja_id: cajaSeleccionada,
                    motivo: motivo,
                    comentario: comentario,
                    egresos: JSON.stringify(egresos)
                });
                
                if (result.success) {
                    Toast.show('✅ Egreso registrado exitosamente', 'success');
                    setTimeout(() => {
                        location.reload();
                    }, 1500);
                } else {
                    Toast.show('❌ Error: ' + (result.message || 'Error desconocido'), 'error');
                }
            } else {
                // Modo sin caja: registrar egresos por bodega
                const result = await API.post('ajax.php', {
                    action: 'registrar_egreso_bodega',
                    bodega_id: bodegaSeleccionada,
                    motivo: motivo,
                    comentario: comentario,
                    egresos: JSON.stringify(egresos)
                });
                
                if (result.success) {
                    Toast.show('✅ Egreso registrado exitosamente', 'success');
                    setTimeout(() => {
                        location.reload();
                    }, 1500);
                } else {
                    Toast.show('❌ Error: ' + (result.message || 'Error desconocido'), 'error');
                }
            }
        }

        // =============== PAGINACIÓN TABLA EGRESOS ===============
        let currentPageEgresos = 1;
        const itemsPerPageEgresos = 10;

        function renderTableEgresos() {
            const tabla = document.getElementById('tabla-egresos');
            if (!tabla) return;

            const tbody = tabla.querySelector('tbody');
            const allRows = Array.from(tbody.querySelectorAll('tr'));
            
            const totalRows = allRows.length;
            const totalPages = Math.ceil(totalRows / itemsPerPageEgresos);
            
            // Ocultar todas las filas
            allRows.forEach(row => row.style.display = 'none');
            
            // Mostrar solo las filas de la página actual
            const startIndex = (currentPageEgresos - 1) * itemsPerPageEgresos;
            const endIndex = startIndex + itemsPerPageEgresos;
            allRows.slice(startIndex, endIndex).forEach(row => row.style.display = '');
            
            // Renderizar controles de paginación
            renderPaginacionEgresos(totalPages);
        }

        function renderPaginacionEgresos(totalPages) {
            const container = document.getElementById('paginacion-egresos');
            if (!container || totalPages <= 1) {
                container.innerHTML = '';
                return;
            }
            
            let html = '<div style="display: flex; justify-content: center; align-items: center; gap: 0.5rem; margin-top: 1.5rem; flex-wrap: wrap;">';
            
            // Botón anterior
            if (currentPageEgresos > 1) {
                html += `<button onclick="cambiarPaginaEgresos(${currentPageEgresos - 1})" class="btn btn-sm btn-secondary">
                    <i class="fas fa-chevron-left"></i> Anterior
                </button>`;
            }
            
            // Páginas
            const maxButtons = 5;
            let startPage = Math.max(1, currentPageEgresos - Math.floor(maxButtons / 2));
            let endPage = Math.min(totalPages, startPage + maxButtons - 1);
            
            if (endPage - startPage < maxButtons - 1) {
                startPage = Math.max(1, endPage - maxButtons + 1);
            }
            
            if (startPage > 1) {
                html += `<button onclick="cambiarPaginaEgresos(1)" class="btn btn-sm btn-secondary">1</button>`;
                if (startPage > 2) {
                    html += `<span class="text-muted">...</span>`;
                }
            }
            
            for (let i = startPage; i <= endPage; i++) {
                const isActive = i === currentPageEgresos;
                html += `<button onclick="cambiarPaginaEgresos(${i})" 
                         class="btn btn-sm ${isActive ? 'btn-primary' : 'btn-secondary'}"
                         ${isActive ? 'disabled' : ''}>
                    ${i}
                </button>`;
            }
            
            if (endPage < totalPages) {
                if (endPage < totalPages - 1) {
                    html += `<span class="text-muted">...</span>`;
                }
                html += `<button onclick="cambiarPaginaEgresos(${totalPages})" class="btn btn-sm btn-secondary">${totalPages}</button>`;
            }
            
            // Botón siguiente
            if (currentPageEgresos < totalPages) {
                html += `<button onclick="cambiarPaginaEgresos(${currentPageEgresos + 1})" class="btn btn-sm btn-secondary">
                    Siguiente <i class="fas fa-chevron-right"></i>
                </button>`;
            }
            
            html += '</div>';
            container.innerHTML = html;
        }

        window.cambiarPaginaEgresos = function(page) {
            currentPageEgresos = page;
            renderTableEgresos();
            // Scroll to top of table
            document.getElementById('tabla-egresos').scrollIntoView({ behavior: 'smooth', block: 'start' });
        };

        // Inicializar paginación al cargar
        document.addEventListener('DOMContentLoaded', function() {
            renderTableEgresos();
        });
    </script>
</body>
</html>
