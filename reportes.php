<?php
session_start();
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/database.php';

// Requerir autenticación
requerirAuth();
verificarInactividad();

$db = Database::getInstance();

// Paginación
$porPagina = 10;
$paginaActual = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$offset = ($paginaActual - 1) * $porPagina;

// Obtener bodegas
$bodegas = $db->query("SELECT * FROM bodegas WHERE estado = 'activo' ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);

// Obtener filtros
$filtroFecha = $_GET['fecha'] ?? '';
$filtroCaja = $_GET['caja'] ?? '';
$filtroBodega = $_GET['bodega'] ?? '';
$soloConDiscrepancias = isset($_GET['solo_discrepancias']) ? true : false;

// Construir query base para contar
$countQuery = "
    SELECT COUNT(DISTINCT c.id) as total
    FROM cajas c
    LEFT JOIN caja_productos cp ON c.id = cp.caja_id
    LEFT JOIN verificacion_discrepancias vd ON c.id = vd.caja_id
    WHERE 1=1
";

$params = [];

if ($filtroFecha) {
    $countQuery .= " AND DATE(c.fecha_verificacion) = ?";
    $params[] = $filtroFecha;
}

if ($filtroCaja) {
    $countQuery .= " AND c.numero_caja LIKE ?";
    $params[] = "%$filtroCaja%";
}

if ($filtroBodega) {
    $countQuery .= " AND c.bodega_id = ?";
    $params[] = $filtroBodega;
}

if ($soloConDiscrepancias) {
    $countQuery .= " AND c.tiene_discrepancias = TRUE";
}

$stmt = $db->prepare($countQuery);
$stmt->execute($params);
$totalRegistros = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
$totalPaginas = ceil($totalRegistros / $porPagina);

// Construir query base para datos
$query = "
    SELECT 
        c.id,
        c.numero_caja,
        c.fecha_creacion,
        c.fecha_verificacion,
        c.verificada,
        c.tiene_discrepancias,
        b.nombre as bodega_nombre,
        COUNT(DISTINCT cp.producto_id) as total_productos,
        COALESCE(SUM(cp.cantidad), 0) as total_items,
        COUNT(vd.id) as num_discrepancias
    FROM cajas c
    LEFT JOIN bodegas b ON c.bodega_id = b.id
    LEFT JOIN caja_productos cp ON c.id = cp.caja_id
    LEFT JOIN verificacion_discrepancias vd ON c.id = vd.caja_id
    WHERE 1=1
";

$params2 = [];

if ($filtroFecha) {
    $query .= " AND DATE(c.fecha_verificacion) = ?";
    $params2[] = $filtroFecha;
}

if ($filtroCaja) {
    $query .= " AND c.numero_caja LIKE ?";
    $params2[] = "%$filtroCaja%";
}

if ($filtroBodega) {
    $query .= " AND c.bodega_id = ?";
    $params2[] = $filtroBodega;
}

if ($soloConDiscrepancias) {
    $query .= " AND c.tiene_discrepancias = TRUE";
}

$query .= " GROUP BY c.id ORDER BY c.fecha_verificacion DESC, c.id DESC LIMIT ? OFFSET ?";
$params2[] = $porPagina;
$params2[] = $offset;

$stmt = $db->prepare($query);
$stmt->execute($params2);
$cajas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Estadísticas generales
$statsQuery = "
    SELECT 
        COUNT(*) as total_cajas_verificadas,
        SUM(tiene_discrepancias) as cajas_con_discrepancias,
        COUNT(DISTINCT vd.caja_id) as cajas_afectadas,
        SUM(vd.cantidad_esperada - vd.cantidad_reportada) as total_diferencias
    FROM cajas c
    LEFT JOIN verificacion_discrepancias vd ON c.id = vd.caja_id
    WHERE c.verificada = TRUE
";
$pageTitle = 'Reportes de Verificación';
$stats = $db->query($statsQuery)->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes de Verificación - Sistema de Productos</title>
    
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
        <div class="page-header">
            <h1><i class="fas fa-chart-line"></i> Reportes de Verificación</h1>
            <p class="text-muted">Historial de verificaciones y discrepancias</p>
        </div>
        
        <!-- Estadísticas -->
        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; margin-bottom: 2rem;">
            <div style="background: white; border-radius: 12px; padding: 2rem; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                <div style="width: 64px; height: 64px; background: #6366f1; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; color: white; font-size: 1.75rem;">
                    <i class="fas fa-box-check"></i>
                </div>
                <p style="font-size: 2.5rem; font-weight: 700; margin: 0.5rem 0; color: #111827;"><?php echo $stats['total_cajas_verificadas']; ?></p>
                <p style="color: #6b7280; font-size: 0.875rem; margin: 0;">Total Verificadas</p>
            </div>
            
            <div style="background: white; border-radius: 12px; padding: 2rem; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                <div style="width: 64px; height: 64px; background: #f59e0b; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; color: white; font-size: 1.75rem;">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <p style="font-size: 2.5rem; font-weight: 700; margin: 0.5rem 0; color: #111827;"><?php echo $stats['cajas_con_discrepancias']; ?></p>
                <p style="color: #6b7280; font-size: 0.875rem; margin: 0;">Con Discrepancias</p>
            </div>
            
            <div style="background: white; border-radius: 12px; padding: 2rem; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                <div style="width: 64px; height: 64px; background: #22c55e; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; color: white; font-size: 1.75rem;">
                    <i class="fas fa-check-circle"></i>
                </div>
                <p style="font-size: 2.5rem; font-weight: 700; margin: 0.5rem 0; color: #111827;"><?php echo $stats['total_cajas_verificadas'] - $stats['cajas_con_discrepancias']; ?></p>
                <p style="color: #6b7280; font-size: 0.875rem; margin: 0;">Sin Problemas</p>
            </div>
            
            <div style="background: white; border-radius: 12px; padding: 2rem; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                <div style="width: 64px; height: 64px; background: #ef4444; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; color: white; font-size: 1.75rem;">
                    <i class="fas fa-minus-circle"></i>
                </div>
                <p style="font-size: 2.5rem; font-weight: 700; margin: 0.5rem 0; color: #111827;"><?php echo abs($stats['total_diferencias'] ?? 0); ?></p>
                <p style="color: #6b7280; font-size: 0.875rem; margin: 0;">Diferencia Total</p>
            </div>
        </div>
        
        <!-- Filtros -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-filter"></i> Filtros
            </div>
            <div class="card-body">
                <form method="GET" action="reportes.php">
                    <div class="grid grid-cols-4 gap-3">
                        <div>
                            <label class="form-label">Fecha de Verificación</label>
                            <input type="date" name="fecha" class="form-control" value="<?php echo htmlspecialchars($filtroFecha); ?>">
                        </div>
                        <div>
                            <label class="form-label">Número de Caja</label>
                            <input type="text" name="caja" class="form-control" placeholder="Buscar caja..." value="<?php echo htmlspecialchars($filtroCaja); ?>">
                        </div>
                        <div>
                            <label class="form-label">Bodega</label>
                            <select name="bodega" class="form-control">
                                <option value="">Todas las bodegas</option>
                                <?php foreach ($bodegas as $bodega): ?>
                                    <option value="<?php echo $bodega['id']; ?>" <?php echo $filtroBodega == $bodega['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($bodega['nombre']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                            <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                                <input type="checkbox" name="solo_discrepancias" <?php echo $soloConDiscrepancias ? 'checked' : ''; ?>>
                                Solo con discrepancias
                            </label>
                            <div style="display: flex; gap: 0.5rem;">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search"></i> Buscar
                                </button>
                                <a href="reportes.php" class="btn btn-secondary">
                                    <i class="fas fa-redo"></i>
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Tabla de Cajas -->
        <div class="card">
            <div class="card-header">
                <i class="fas fa-list"></i> Historial de Verificaciones
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Número de Caja</th>
                                <th>Bodega</th>
                                <th>Fecha Creación</th>
                                <th>Fecha Verificación</th>
                                <th>Productos</th>
                                <th>Total Items</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($cajas)): ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted">
                                        No se encontraron cajas verificadas
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($cajas as $caja): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($caja['numero_caja']); ?></strong></td>
                                        <td><span class="badge badge-info"><?php echo htmlspecialchars($caja['bodega_nombre'] ?? 'Sin bodega'); ?></span></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($caja['fecha_creacion'])); ?></td>
                                        <td>
                                            <?php if ($caja['fecha_verificacion']): ?>
                                                <?php echo date('d/m/Y H:i', strtotime($caja['fecha_verificacion'])); ?>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $caja['total_productos']; ?></td>
                                        <td><?php echo $caja['total_items']; ?></td>
                                        <td>
                                            <?php if ($caja['tiene_discrepancias']): ?>
                                                <span class="badge badge-warning">
                                                    <i class="fas fa-exclamation-triangle"></i>
                                                    <?php echo $caja['num_discrepancias']; ?> Discrepancia(s)
                                                </span>
                                            <?php else: ?>
                                                <span class="badge badge-success">
                                                    <i class="fas fa-check-circle"></i> Correcto
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button onclick="verDetalles(<?php echo $caja['id']; ?>)" class="btn btn-sm btn-primary">
                                                <i class="fas fa-eye"></i> Ver
                                            </button>
                                            <button onclick="abrirModalEgreso(<?php echo $caja['id']; ?>, '<?php echo htmlspecialchars($caja['numero_caja']); ?>')" class="btn btn-sm btn-warning">
                                                <i class="fas fa-minus-circle"></i> Egreso
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Paginación -->
                <?php if ($totalPaginas > 1): ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #e5e7eb;">
                        <div class="text-muted text-sm">
                            Mostrando <?php echo min($offset + 1, $totalRegistros); ?> - <?php echo min($offset + $porPagina, $totalRegistros); ?> de <?php echo $totalRegistros; ?> registros
                        </div>
                        <div style="display: flex; gap: 0.5rem;">
                            <?php if ($paginaActual > 1): ?>
                                <a href="?pagina=<?php echo $paginaActual - 1; ?><?php echo $filtroFecha ? '&fecha=' . urlencode($filtroFecha) : ''; ?><?php echo $filtroCaja ? '&caja=' . urlencode($filtroCaja) : ''; ?><?php echo $soloConDiscrepancias ? '&solo_discrepancias=1' : ''; ?>" class="btn btn-secondary btn-sm">
                                    <i class="fas fa-chevron-left"></i> Anterior
                                </a>
                            <?php endif; ?>
                            
                            <?php
                            // Mostrar páginas
                            $rango = 2;
                            $inicio = max(1, $paginaActual - $rango);
                            $fin = min($totalPaginas, $paginaActual + $rango);
                            
                            if ($inicio > 1) {
                                echo '<a href="?pagina=1' . ($filtroFecha ? '&fecha=' . urlencode($filtroFecha) : '') . ($filtroCaja ? '&caja=' . urlencode($filtroCaja) : '') . ($soloConDiscrepancias ? '&solo_discrepancias=1' : '') . '" class="btn btn-secondary btn-sm">1</a>';
                                if ($inicio > 2) echo '<span style="padding: 0.5rem;">...</span>';
                            }
                            
                            for ($i = $inicio; $i <= $fin; $i++) {
                                $activeClass = $i == $paginaActual ? 'btn-primary' : 'btn-secondary';
                                echo '<a href="?pagina=' . $i . ($filtroFecha ? '&fecha=' . urlencode($filtroFecha) : '') . ($filtroCaja ? '&caja=' . urlencode($filtroCaja) : '') . ($soloConDiscrepancias ? '&solo_discrepancias=1' : '') . '" class="btn ' . $activeClass . ' btn-sm">' . $i . '</a>';
                            }
                            
                            if ($fin < $totalPaginas) {
                                if ($fin < $totalPaginas - 1) echo '<span style="padding: 0.5rem;">...</span>';
                                echo '<a href="?pagina=' . $totalPaginas . ($filtroFecha ? '&fecha=' . urlencode($filtroFecha) : '') . ($filtroCaja ? '&caja=' . urlencode($filtroCaja) : '') . ($soloConDiscrepancias ? '&solo_discrepancias=1' : '') . '" class="btn btn-secondary btn-sm">' . $totalPaginas . '</a>';
                            }
                            ?>
                            
                            <?php if ($paginaActual < $totalPaginas): ?>
                                <a href="?pagina=<?php echo $paginaActual + 1; ?><?php echo $filtroFecha ? '&fecha=' . urlencode($filtroFecha) : ''; ?><?php echo $filtroCaja ? '&caja=' . urlencode($filtroCaja) : ''; ?><?php echo $soloConDiscrepancias ? '&solo_discrepancias=1' : ''; ?>" class="btn btn-secondary btn-sm">
                                    Siguiente <i class="fas fa-chevron-right"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        </div>
    </div>
    
    <script src="js/app.js"></script>
    <script>
        async function verDetalles(cajaId) {
            try {
                const response = await fetch('ajax.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=get_detalles_verificacion&caja_id=${cajaId}`
                });
                
                const result = await response.json();
                
                if (result.success) {
                    mostrarModalDetalles(result.caja, result.productos, result.discrepancias);
                } else {
                    Toast.show('❌ Error al cargar detalles', 'error');
                }
            } catch (error) {
                Toast.show('❌ Error de conexión', 'error');
            }
        }
        
        function mostrarModalDetalles(caja, productos, discrepancias) {
            let body = `
                <div style="margin-bottom: 1.5rem;">
                    <h4>Información de la Caja</h4>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <p class="text-muted text-sm">Número de Caja</p>
                            <p><strong>${caja.numero_caja}</strong></p>
                        </div>
                        <div>
                            <p class="text-muted text-sm">Estado</p>
                            <p><span class="badge ${caja.estado === 'cerrada' ? 'badge-success' : 'badge-warning'}">${caja.estado}</span></p>
                        </div>
                        <div>
                            <p class="text-muted text-sm">Fecha Verificación</p>
                            <p>${caja.fecha_verificacion ? new Date(caja.fecha_verificacion).toLocaleString('es-ES') : '-'}</p>
                        </div>
                        <div>
                            <p class="text-muted text-sm">Discrepancias</p>
                            <p><span class="badge ${caja.tiene_discrepancias ? 'badge-warning' : 'badge-success'}">${caja.tiene_discrepancias ? 'Sí' : 'No'}</span></p>
                        </div>
                    </div>
                </div>
            `;
            
            if (discrepancias && discrepancias.length > 0) {
                body += `
                    <div style="margin-bottom: 1.5rem;">
                        <h4 style="color: #f59e0b;"><i class="fas fa-exclamation-triangle"></i> Discrepancias Encontradas</h4>
                        <div style="max-height: 300px; overflow-y: auto;">
                `;
                
                discrepancias.forEach(d => {
                    const diferencia = d.cantidad_reportada - d.cantidad_esperada;
                    const diferenciaTexto = diferencia > 0 ? `+${diferencia}` : diferencia;
                    body += `
                        <div style="padding: 1rem; background: #fff3cd; border-left: 4px solid #f59e0b; border-radius: 4px; margin-bottom: 0.75rem;">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <div>
                                    <strong>${d.producto_nombre}</strong>
                                    <p class="text-muted text-sm" style="margin: 0;">${d.producto_codigo}</p>
                                </div>
                                <span class="badge badge-warning">${diferenciaTexto}</span>
                            </div>
                            <div style="margin-top: 0.5rem; display: flex; gap: 1rem; font-size: 0.875rem;">
                                <span>Esperado: <strong>${d.cantidad_esperada}</strong></span>
                                <span>Reportado: <strong>${d.cantidad_reportada}</strong></span>
                            </div>
                        </div>
                    `;
                });
                
                body += `</div></div>`;
            }
            
            body += `
                <div>
                    <h4>Productos en la Caja</h4>
                    <div style="max-height: 300px; overflow-y: auto;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Código</th>
                                    <th>Producto</th>
                                    <th>Cantidad</th>
                                </tr>
                            </thead>
                            <tbody>
            `;
            
            productos.forEach(p => {
                body += `
                    <tr>
                        <td><strong>${p.codigo}</strong></td>
                        <td>${p.nombre}</td>
                        <td><span class="badge badge-info">${p.cantidad}</span></td>
                    </tr>
                `;
            });
            
            body += `
                            </tbody>
                        </table>
                    </div>
                </div>
            `;
            
            new Modal({
                title: `<i class="fas fa-box"></i> Detalles de Verificación - ${caja.numero_caja}`,
                body: body,
                size: 'large',
                showCancel: false,
                confirmText: '<i class="fas fa-times"></i> Cerrar'
            });
        }
        
        async function abrirModalEgreso(cajaId, numeroCaja) {
            // Obtener productos de la caja
            const result = await API.post('ajax.php', {
                action: 'obtener_productos_caja',
                caja_id: cajaId
            });
            
            if (!result.success || !result.productos || result.productos.length === 0) {
                Toast.show('⚠️ Esta caja no tiene productos disponibles para egreso', 'warning');
                return;
            }
            
            const productos = result.productos;
            
            let modalBody = `
                <div style="margin-bottom: 1.5rem;">
                    <p class="text-muted text-sm" style="margin-bottom: 1rem;">
                        <i class="fas fa-info-circle"></i>
                        Registrar egreso para la caja: <strong>${numeroCaja}</strong>
                    </p>
                </div>
                
                <div style="margin-bottom: 1rem;">
                    <label class="form-label">Motivo del Egreso</label>
                    <select id="motivo-egreso-report" class="form-control">
                        <option value="Venta">Venta</option>
                        <option value="Devolución">Devolución</option>
                        <option value="Merma">Merma</option>
                        <option value="Daño">Daño</option>
                        <option value="Otro">Otro</option>
                    </select>
                </div>
                
                <div style="margin-bottom: 1rem;">
                    <label class="form-label">Comentario (opcional)</label>
                    <textarea id="comentario-egreso-report" class="form-control" rows="3" placeholder="Agrega un comentario sobre este egreso..."></textarea>
                </div>
                
                <h4 style="margin: 1.5rem 0 1rem;">Productos a dar de baja</h4>
                
                <div style="max-height: 400px; overflow-y: auto;">
            `;
            
            productos.forEach((p, index) => {
                modalBody += `
                    <div style="padding: 1rem; background: var(--gray-50); border-radius: 8px; margin-bottom: 0.75rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                            <div>
                                <strong>${p.nombre}</strong>
                                <p class="text-muted text-sm" style="margin: 0;">${p.codigo}</p>
                            </div>
                            <span class="badge badge-info">Disponible: ${p.cantidad}</span>
                        </div>
                        <div style="display: flex; gap: 0.5rem; align-items: center;">
                            <label style="margin: 0; min-width: 120px;">Cantidad a egresar:</label>
                            <input type="number" id="egreso-report-${index}" class="form-control" value="0" min="0" max="${p.cantidad}" style="max-width: 100px;">
                        </div>
                    </div>
                `;
            });
            
            modalBody += `</div>`;
            
            const modal = new Modal({
                title: '<i class="fas fa-minus-circle"></i> Registrar Egreso',
                body: modalBody,
                confirmText: '<i class="fas fa-check"></i> Confirmar Egreso',
                confirmClass: 'btn-warning',
                onConfirm: async () => {
                    await registrarEgresoReporte(cajaId, productos);
                }
            });
        }
        
        async function registrarEgresoReporte(cajaId, productos) {
            const motivo = document.getElementById('motivo-egreso-report').value.trim();
            const comentario = document.getElementById('comentario-egreso-report').value.trim();
            const egresos = [];
            
            productos.forEach((p, index) => {
                const cantidad = parseInt(document.getElementById(`egreso-report-${index}`).value);
                if (cantidad > 0) {
                    if (cantidad > p.cantidad) {
                        Toast.show(`❌ La cantidad de "${p.nombre}" no puede ser mayor a ${p.cantidad}`, 'error');
                        throw new Error('Cantidad inválida');
                    }
                    egresos.push({
                        producto_id: p.id,
                        producto_nombre: p.nombre,
                        cantidad: cantidad
                    });
                }
            });
            
            if (egresos.length === 0) {
                Toast.show('⚠️ Debes ingresar al menos una cantidad a egresar', 'warning');
                return;
            }
            
            const result = await API.post('ajax.php', {
                action: 'registrar_egreso_caja',
                caja_id: cajaId,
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
                Toast.show('❌ Error al registrar el egreso: ' + (result.message || 'Error desconocido'), 'error');
            }
        }
    </script>
</body>
</html>
