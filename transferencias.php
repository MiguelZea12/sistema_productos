<?php
session_start();
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/database.php';

// Requerir autenticación
requerirAuth();
verificarInactividad();

$pageTitle = 'Transferencias entre Bodegas';
$db = Database::getInstance();

// Obtener todas las bodegas
$stmtBodegas = $db->query("SELECT * FROM bodegas WHERE estado = 'activo' ORDER BY nombre");
$bodegas = $stmtBodegas->fetchAll(PDO::FETCH_ASSOC);

// Obtener historial de transferencias con paginación
$pagina = isset($_GET['pagina']) ? intval($_GET['pagina']) : 1;
$registrosPorPagina = 20;
$offset = ($pagina - 1) * $registrosPorPagina;

// Filtros
$bodegaOrigenFiltro = isset($_GET['bodega_origen']) ? intval($_GET['bodega_origen']) : 0;
$bodegaDestinoFiltro = isset($_GET['bodega_destino']) ? intval($_GET['bodega_destino']) : 0;

$whereClauses = [];
$params = [];

if ($bodegaOrigenFiltro > 0) {
    $whereClauses[] = "t.bodega_origen_id = ?";
    $params[] = $bodegaOrigenFiltro;
}

if ($bodegaDestinoFiltro > 0) {
    $whereClauses[] = "t.bodega_destino_id = ?";
    $params[] = $bodegaDestinoFiltro;
}

$whereSQL = !empty($whereClauses) ? 'WHERE ' . implode(' AND ', $whereClauses) : '';

// Contar total
$sqlCount = "
    SELECT COUNT(DISTINCT t.caja_id, DATE(t.fecha_transferencia)) as total
    FROM transferencias_bodega t
    $whereSQL
";
$stmtCount = $db->prepare($sqlCount);
$stmtCount->execute($params);
$totalRegistros = $stmtCount->fetch(PDO::FETCH_ASSOC)['total'];
$totalPaginas = ceil($totalRegistros / $registrosPorPagina);

// Obtener transferencias
$sql = "
    SELECT 
        t.fecha_transferencia,
        t.caja_id,
        c.numero_caja,
        b1.nombre as bodega_origen_nombre,
        b2.nombre as bodega_destino_nombre,
        t.motivo,
        COUNT(DISTINCT t.producto_id) as total_productos,
        SUM(t.cantidad) as total_items
    FROM transferencias_bodega t
    INNER JOIN cajas c ON t.caja_id = c.id
    LEFT JOIN bodegas b1 ON t.bodega_origen_id = b1.id
    LEFT JOIN bodegas b2 ON t.bodega_destino_id = b2.id
    $whereSQL
    GROUP BY t.caja_id, DATE(t.fecha_transferencia), c.numero_caja, b1.nombre, b2.nombre, t.motivo
    ORDER BY t.fecha_transferencia DESC
    LIMIT $registrosPorPagina OFFSET $offset
";
$stmtTransferencias = $db->prepare($sql);
$stmtTransferencias->execute($params);
$transferencias = $stmtTransferencias->fetchAll(PDO::FETCH_ASSOC);

// Estadísticas generales
$stmtStats = $db->query("
    SELECT 
        COUNT(DISTINCT caja_id) as total_cajas_transferidas,
        COUNT(DISTINCT producto_id) as total_productos_transferidos,
        SUM(cantidad) as total_items_transferidos
    FROM transferencias_bodega
");
$stats = $stmtStats->fetch(PDO::FETCH_ASSOC);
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
                    <h1><i class="fas fa-exchange-alt"></i> <?php echo $pageTitle; ?></h1>
                    <p class="text-muted">Transfiere productos o cajas completas entre bodegas</p>
                </div>
                <div style="display: flex; gap: 0.5rem;">
                    <button onclick="mostrarModalTransferenciaCaja()" class="btn btn-warning">
                        <i class="fas fa-box"></i> Transferir Caja
                    </button>
                    <button onclick="mostrarModalTransferenciaProductos()" class="btn btn-info">
                        <i class="fas fa-cube"></i> Transferir Productos
                    </button>
                </div>
            </div>

            <!-- Estadísticas -->
            <div class="grid grid-cols-3 gap-4" style="margin-bottom: 2rem;">
                <div class="card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                    <div class="card-body">
                        <div style="display: flex; align-items: center; gap: 1rem;">
                            <i class="fas fa-box fa-3x" style="opacity: 0.8;"></i>
                            <div>
                                <div style="font-size: 0.9rem; opacity: 0.9;">Cajas Transferidas</div>
                                <div style="font-size: 2.5rem; font-weight: 700;">
                                    <?php echo number_format($stats['total_cajas_transferidas']); ?>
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
                                <div style="font-size: 0.9rem; opacity: 0.9;">Productos Movidos</div>
                                <div style="font-size: 2.5rem; font-weight: 700;">
                                    <?php echo number_format($stats['total_productos_transferidos']); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white;">
                    <div class="card-body">
                        <div style="display: flex; align-items: center; gap: 1rem;">
                            <i class="fas fa-layer-group fa-3x" style="opacity: 0.8;"></i>
                            <div>
                                <div style="font-size: 0.9rem; opacity: 0.9;">Items Totales</div>
                                <div style="font-size: 2.5rem; font-weight: 700;">
                                    <?php echo number_format($stats['total_items_transferidos']); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filtros -->
            <div class="card" style="margin-bottom: 2rem;">
                <div class="card-body">
                    <form method="GET" action="transferencias.php" style="display: flex; gap: 1rem; align-items: end;">
                        <div class="form-group" style="flex: 1; margin: 0;">
                            <label class="form-label">
                                <i class="fas fa-warehouse"></i> Bodega Origen
                            </label>
                            <select name="bodega_origen" class="form-control">
                                <option value="0">Todas</option>
                                <?php foreach ($bodegas as $b): ?>
                                    <option value="<?php echo $b['id']; ?>" <?php echo $bodegaOrigenFiltro == $b['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($b['nombre']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group" style="flex: 1; margin: 0;">
                            <label class="form-label">
                                <i class="fas fa-warehouse"></i> Bodega Destino
                            </label>
                            <select name="bodega_destino" class="form-control">
                                <option value="0">Todas</option>
                                <?php foreach ($bodegas as $b): ?>
                                    <option value="<?php echo $b['id']; ?>" <?php echo $bodegaDestinoFiltro == $b['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($b['nombre']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Filtrar
                        </button>
                        
                        <?php if ($bodegaOrigenFiltro > 0 || $bodegaDestinoFiltro > 0): ?>
                            <button type="button" onclick="window.location.href='transferencias.php'" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Limpiar
                            </button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <!-- Historial de Transferencias -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-history"></i> Historial de Transferencias</h3>
                </div>
                <div class="card-body">
                    <?php if (empty($transferencias)): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            No hay transferencias registradas<?php echo ($bodegaOrigenFiltro > 0 || $bodegaDestinoFiltro > 0) ? ' con los filtros seleccionados' : ''; ?>.
                        </div>
                    <?php else: ?>
                        <div class="table-container">
                            <table class="table" id="tabla-transferencias">
                                <thead>
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Caja</th>
                                        <th>Origen</th>
                                        <th>Destino</th>
                                        <th>Motivo</th>
                                        <th class="text-center">Productos</th>
                                        <th class="text-center">Items</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($transferencias as $t): ?>
                                        <tr>
                                            <td><?php echo date('d/m/Y H:i', strtotime($t['fecha_transferencia'])); ?></td>
                                            <td><code><?php echo htmlspecialchars($t['numero_caja']); ?></code></td>
                                            <td>
                                                <span class="badge badge-primary">
                                                    <i class="fas fa-warehouse"></i>
                                                    <?php echo htmlspecialchars($t['bodega_origen_nombre']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge badge-success">
                                                    <i class="fas fa-warehouse"></i>
                                                    <?php echo htmlspecialchars($t['bodega_destino_nombre']); ?>
                                                </span>
                                            </td>
                                            <td class="text-muted"><?php echo htmlspecialchars($t['motivo'] ?: '-'); ?></td>
                                            <td class="text-center">
                                                <span class="badge badge-info">
                                                    <?php echo $t['total_productos']; ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <strong><?php echo number_format($t['total_items']); ?></strong>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Paginación -->
                        <?php if ($totalPaginas > 1): ?>
                            <div style="display: flex; justify-content: center; align-items: center; gap: 0.5rem; margin-top: 1.5rem;">
                                <?php if ($pagina > 1): ?>
                                    <a href="?pagina=<?php echo $pagina - 1; ?>&bodega_origen=<?php echo $bodegaOrigenFiltro; ?>&bodega_destino=<?php echo $bodegaDestinoFiltro; ?>" 
                                       class="btn btn-sm btn-secondary">
                                        <i class="fas fa-chevron-left"></i> Anterior
                                    </a>
                                <?php endif; ?>

                                <span class="text-muted">
                                    Página <?php echo $pagina; ?> de <?php echo $totalPaginas; ?>
                                </span>

                                <?php if ($pagina < $totalPaginas): ?>
                                    <a href="?pagina=<?php echo $pagina + 1; ?>&bodega_origen=<?php echo $bodegaOrigenFiltro; ?>&bodega_destino=<?php echo $bodegaDestinoFiltro; ?>" 
                                       class="btn btn-sm btn-secondary">
                                        Siguiente <i class="fas fa-chevron-right"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="js/app.js"></script>
    <script>
        const bodegas = <?php echo json_encode($bodegas); ?>;
        
        // =============== TRANSFERIR CAJA COMPLETA ===============
        let cajasDisponibles = [];
        let bodegaOrigenSeleccionada = null;

        async function mostrarModalTransferenciaCaja() {
            const result = await API.post('ajax.php', {
                action: 'obtener_cajas_para_transferencia'
            });
            
            if (!result.success || !result.cajas || result.cajas.length === 0) {
                Toast.show('⚠️ No hay cajas disponibles para transferir', 'warning');
                return;
            }
            
            cajasDisponibles = result.cajas;
            
            let modalBody = `
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-warehouse"></i> Bodega Origen
                    </label>
                    <select id="bodega-origen-transfer" class="form-control" onchange="cargarCajasBodegaOrigen(this.value)">
                        <option value="">-- Seleccionar Bodega Origen --</option>
            `;
            
            bodegas.forEach(b => {
                modalBody += `<option value="${b.id}">${b.nombre}</option>`;
            });
            
            modalBody += `
                    </select>
                </div>
                
                <div class="form-group" id="caja-container" style="display: none;">
                    <label class="form-label">
                        <i class="fas fa-box"></i> Seleccionar Caja
                    </label>
                    <select id="caja-transfer" class="form-control" onchange="actualizarBodegasDestino()" style="max-height: 200px;">
                        <option value="">-- Primero selecciona bodega origen --</option>
                    </select>
                </div>
                
                <div class="form-group" id="bodega-destino-container" style="display: none;">
                    <label class="form-label">
                        <i class="fas fa-warehouse"></i> Bodega Destino
                    </label>
                    <select id="bodega-destino" class="form-control">
                        <option value="">-- Seleccionar Bodega Destino --</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-tag"></i> Motivo
                    </label>
                    <input type="text" id="motivo-transfer" class="form-control" placeholder="Ej: Reorganización">
                </div>
                
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-comment"></i> Comentario
                    </label>
                    <textarea id="comentario-transfer" class="form-control" rows="2"></textarea>
                </div>
            `;
            
            new Modal({
                title: '<i class="fas fa-box"></i> Transferir Caja Completa',
                body: modalBody,
                confirmText: '<i class="fas fa-exchange-alt"></i> Transferir',
                confirmClass: 'btn-warning',
                onConfirm: async () => {
                    await ejecutarTransferenciaCaja();
                }
            });
        }

        window.cargarCajasBodegaOrigen = function(bodegaId) {
            const cajaContainer = document.getElementById('caja-container');
            const bodegaDestinoContainer = document.getElementById('bodega-destino-container');
            const selectCaja = document.getElementById('caja-transfer');
            
            bodegaOrigenSeleccionada = bodegaId ? parseInt(bodegaId) : null;
            
            if (!bodegaId) {
                cajaContainer.style.display = 'none';
                bodegaDestinoContainer.style.display = 'none';
                selectCaja.innerHTML = '<option value="">-- Primero selecciona bodega origen --</option>';
                return;
            }
            
            // Filtrar cajas de la bodega origen
            const cajasFiltradas = cajasDisponibles.filter(c => c.bodega_id == bodegaId);
            
            if (cajasFiltradas.length === 0) {
                cajaContainer.style.display = 'block';
                selectCaja.innerHTML = '<option value="">-- No hay cajas en esta bodega --</option>';
                selectCaja.disabled = true;
                bodegaDestinoContainer.style.display = 'none';
                return;
            }
            
            cajaContainer.style.display = 'block';
            selectCaja.disabled = false;
            selectCaja.innerHTML = '<option value="">-- Seleccionar Caja --</option>';
            
            cajasFiltradas.forEach(caja => {
                selectCaja.innerHTML += `<option value="${caja.id}">${caja.numero_caja}</option>`;
            });
        };

        window.actualizarBodegasDestino = function() {
            const cajaId = document.getElementById('caja-transfer').value;
            const bodegaDestinoContainer = document.getElementById('bodega-destino-container');
            const selectBodegaDestino = document.getElementById('bodega-destino');
            
            if (!cajaId) {
                bodegaDestinoContainer.style.display = 'none';
                return;
            }
            
            // Mostrar bodegas destino (todas menos la origen)
            bodegaDestinoContainer.style.display = 'block';
            selectBodegaDestino.innerHTML = '<option value="">-- Seleccionar Bodega Destino --</option>';
            
            bodegas.forEach(b => {
                if (b.id != bodegaOrigenSeleccionada) {
                    selectBodegaDestino.innerHTML += `<option value="${b.id}">${b.nombre}</option>`;
                }
            });
        };

        async function ejecutarTransferenciaCaja() {
            const cajaId = document.getElementById('caja-transfer').value;
            const bodegaDestino = document.getElementById('bodega-destino').value;
            const motivo = document.getElementById('motivo-transfer').value.trim();
            const comentario = document.getElementById('comentario-transfer').value.trim();

            if (!bodegaOrigenSeleccionada) {
                Toast.show('⚠️ Selecciona la bodega origen', 'warning');
                throw new Error('Datos incompletos');
            }

            if (!cajaId || !bodegaDestino) {
                Toast.show('⚠️ Selecciona la caja y la bodega destino', 'warning');
                throw new Error('Datos incompletos');
            }

            const result = await API.post('ajax.php', {
                action: 'transferir_caja',
                caja_id: cajaId,
                bodega_destino_id: bodegaDestino,
                motivo: motivo,
                comentario: comentario
            });

            if (result.success) {
                Toast.show('✅ Caja transferida exitosamente', 'success');
                setTimeout(() => {
                    location.reload();
                }, 1500);
            } else {
                Toast.show('❌ Error: ' + (result.message || 'Error desconocido'), 'error');
                throw new Error(result.message);
            }
        }

        // =============== TRANSFERIR PRODUCTOS INDIVIDUALES ===============
        let bodegaOrigenProductos = null;

        async function mostrarModalTransferenciaProductos() {
            const result = await API.post('ajax.php', {
                action: 'obtener_cajas_para_transferencia'
            });
            
            if (!result.success || !result.cajas || result.cajas.length === 0) {
                Toast.show('⚠️ No hay cajas disponibles', 'warning');
                return;
            }
            
            cajasDisponibles = result.cajas;
            
            let modalBody = `
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-warehouse"></i> Bodega Origen
                    </label>
                    <select id="bodega-origen-productos" class="form-control" onchange="cargarCajasOrigenProductos(this.value)">
                        <option value="">-- Seleccionar Bodega Origen --</option>
            `;
            
            bodegas.forEach(b => {
                modalBody += `<option value="${b.id}">${b.nombre}</option>`;
            });
            
            modalBody += `
                    </select>
                </div>
                
                <div class="form-group" id="caja-origen-container" style="display: none;">
                    <label class="form-label">
                        <i class="fas fa-box"></i> Caja Origen
                    </label>
                    <select id="caja-origen-productos-select" class="form-control" onchange="cargarProductosParaTransferir(this.value)" style="max-height: 200px;">
                        <option value="">-- Primero selecciona bodega --</option>
                    </select>
                </div>
                
                <div id="productos-transfer-container"></div>
                
                <div class="form-group" id="bodega-destino-productos-container" style="display: none;">
                    <label class="form-label">
                        <i class="fas fa-warehouse"></i> Bodega Destino
                    </label>
                    <select id="bodega-destino-productos" class="form-control">
                        <option value="">-- Seleccionar Bodega Destino --</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-tag"></i> Motivo
                    </label>
                    <input type="text" id="motivo-transfer-prod" class="form-control" placeholder="Ej: Reabastecimiento">
                </div>
                
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-comment"></i> Comentario
                    </label>
                    <textarea id="comentario-transfer-prod" class="form-control" rows="2"></textarea>
                </div>
            `;
            
            new Modal({
                title: '<i class="fas fa-cube"></i> Transferir Productos',
                body: modalBody,
                size: 'large',
                confirmText: '<i class="fas fa-exchange-alt"></i> Transferir',
                confirmClass: 'btn-info',
                onConfirm: async () => {
                    await ejecutarTransferenciaProductos();
                }
            });
        }

        let productosDisponibles = [];

        window.cargarCajasOrigenProductos = function(bodegaId) {
            const cajaContainer = document.getElementById('caja-origen-container');
            const selectCaja = document.getElementById('caja-origen-productos-select');
            const productosContainer = document.getElementById('productos-transfer-container');
            const bodegaDestinoContainer = document.getElementById('bodega-destino-productos-container');
            
            bodegaOrigenProductos = bodegaId ? parseInt(bodegaId) : null;
            productosContainer.innerHTML = '';
            bodegaDestinoContainer.style.display = 'none';
            
            if (!bodegaId) {
                cajaContainer.style.display = 'none';
                selectCaja.innerHTML = '<option value="">-- Primero selecciona bodega --</option>';
                return;
            }
            
            const cajasFiltradas = cajasDisponibles.filter(c => c.bodega_id == bodegaId);
            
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
        };

        window.cargarProductosParaTransferir = async function(cajaId) {
            const container = document.getElementById('productos-transfer-container');
            const bodegaDestinoContainer = document.getElementById('bodega-destino-productos-container');
            const selectBodegaDestino = document.getElementById('bodega-destino-productos');
            
            if (!cajaId) {
                container.innerHTML = '';
                productosDisponibles = [];
                bodegaDestinoContainer.style.display = 'none';
                return;
            }

            const result = await API.post('ajax.php', {
                action: 'obtener_productos_caja',
                caja_id: cajaId
            });

            if (result.success && result.productos && result.productos.length > 0) {
                productosDisponibles = result.productos;
                
                let html = `
                    <h4 style="margin: 1.5rem 0 1rem;">Productos en la Caja</h4>
                    <div style="max-height: 300px; overflow-y: auto; border: 1px solid var(--gray-300); border-radius: 8px; padding: 0.5rem;">
                `;
                
                result.productos.forEach((p, index) => {
                    html += `
                        <div style="padding: 0.75rem; background: var(--gray-50); border-radius: 6px; margin-bottom: 0.5rem;">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <div>
                                    <strong>${p.nombre}</strong>
                                    <div class="text-muted text-sm">Stock: ${p.cantidad}</div>
                                </div>
                                <input type="number" 
                                       id="cant-prod-${index}" 
                                       class="form-control" 
                                       value="0" 
                                       min="0" 
                                       max="${p.cantidad}"
                                       style="width: 100px;"
                                       placeholder="Cantidad">
                            </div>
                        </div>
                    `;
                });
                
                html += '</div>';
                container.innerHTML = html;
                
                // Mostrar bodega destino (solo las que no sean la origen)
                bodegaDestinoContainer.style.display = 'block';
                selectBodegaDestino.innerHTML = '<option value="">-- Seleccionar Bodega Destino --</option>';
                
                bodegas.forEach(b => {
                    if (b.id != bodegaOrigenProductos) {
                        selectBodegaDestino.innerHTML += `<option value="${b.id}">${b.nombre}</option>`;
                    }
                });
            } else {
                container.innerHTML = `<div class="alert alert-warning" style="margin-top: 1rem;">Esta caja no tiene productos</div>`;
                productosDisponibles = [];
                bodegaDestinoContainer.style.display = 'none';
            }
        };

        async function ejecutarTransferenciaProductos() {
            const cajaOrigenId = document.getElementById('caja-origen-productos-select').value;
            const bodegaDestinoId = document.getElementById('bodega-destino-productos').value;
            const motivo = document.getElementById('motivo-transfer-prod').value.trim();
            const comentario = document.getElementById('comentario-transfer-prod').value.trim();

            if (!bodegaOrigenProductos) {
                Toast.show('⚠️ Selecciona la bodega origen', 'warning');
                throw new Error('Datos incompletos');
            }

            if (!cajaOrigenId || !bodegaDestinoId) {
                Toast.show('⚠️ Selecciona la caja origen y bodega destino', 'warning');
                throw new Error('Datos incompletos');
            }

            const productos = [];
            productosDisponibles.forEach((p, index) => {
                const cantidad = parseInt(document.getElementById(`cant-prod-${index}`).value || 0);
                if (cantidad > 0) {
                    productos.push({
                        producto_id: p.id,
                        cantidad: cantidad
                    });
                }
            });

            if (productos.length === 0) {
                Toast.show('⚠️ Debes seleccionar al menos un producto con cantidad', 'warning');
                throw new Error('Sin productos');
            }

            const result = await API.post('ajax.php', {
                action: 'transferir_productos',
                caja_origen_id: cajaOrigenId,
                bodega_destino_id: bodegaDestinoId,
                productos: JSON.stringify(productos),
                motivo: motivo,
                comentario: comentario
            });

            if (result.success) {
                Toast.show('✅ Productos transferidos exitosamente', 'success');
                setTimeout(() => {
                    location.reload();
                }, 1500);
            } else {
                Toast.show('❌ Error: ' + (result.message || 'Error desconocido'), 'error');
                throw new Error(result.message);
            }
        }
    </script>
</body>
</html>
