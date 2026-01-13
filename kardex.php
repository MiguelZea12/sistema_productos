<?php
session_start();
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/database.php';

// Requerir autenticación
requerirAuth();
verificarInactividad();

$pageTitle = 'Kardex - Movimientos de Inventario';
$db = Database::getInstance();

// Determinar la vista activa (movimientos o productos)
$vistaActiva = $_GET['vista'] ?? 'movimientos';

// Filtros
$fechaInicio = $_GET['fecha_inicio'] ?? date('Y-m-d', strtotime('-30 days'));
$fechaFin = $_GET['fecha_fin'] ?? date('Y-m-d');
$tipoMovimiento = $_GET['tipo'] ?? 'todos';
$productoFiltro = $_GET['producto'] ?? '';
$cajaFiltro = $_GET['caja'] ?? '';
$bodegaFiltro = $_GET['bodega'] ?? '';

// Obtener lista de productos y bodegas para los filtros
$stmtProductos = $db->prepare("SELECT id, codigo, nombre FROM productos ORDER BY nombre");
$stmtProductos->execute();
$productos = $stmtProductos->fetchAll(PDO::FETCH_ASSOC);

$stmtBodegas = $db->query("SELECT * FROM bodegas WHERE estado = 'activo' ORDER BY nombre");
$bodegas = $stmtBodegas->fetchAll(PDO::FETCH_ASSOC);

// Construir query principal con UNION para combinar ingresos y egresos
$whereConditions = [];
$params = [];

// Construir WHERE para fechas
$whereFecha = "DATE(c.fecha_cierre) BETWEEN ? AND ?";
$params[] = $fechaInicio;
$params[] = $fechaFin;

// Filtro de producto
$whereProducto = "";
if (!empty($productoFiltro)) {
    $whereProducto = "AND producto_id = ?";
    $productoParams = $productoFiltro;
}

// Filtro de caja
$whereCaja = "";
if (!empty($cajaFiltro)) {
    $whereCaja = "AND numero_caja LIKE ?";
    $cajaParams = "%{$cajaFiltro}%";
}

// Filtro de bodega
$whereBodega = "";
if (!empty($bodegaFiltro)) {
    $whereBodega = "AND c.bodega_id = ?";
    $bodegaParams = $bodegaFiltro;
}

// Query para INGRESOS (cuando se cierra/verifica una caja)
$queryIngresos = "
    SELECT 
        'INGRESO' as tipo,
        c.numero_caja,
        COALESCE(
            (SELECT b_origen.nombre 
             FROM transferencias_bodega tb
             INNER JOIN bodegas b_origen ON tb.bodega_origen_id = b_origen.id
             WHERE tb.caja_id = c.id 
             ORDER BY tb.fecha_transferencia ASC 
             LIMIT 1),
            b.nombre
        ) as bodega_nombre,
        p.codigo as producto_codigo,
        p.nombre as producto_nombre,
        cp.cantidad,
        c.fecha_cierre as fecha,
        'Empaquetado' as motivo,
        NULL as comentario,
        NULL as egreso_id,
        c.id as caja_id,
        p.id as producto_id
    FROM caja_productos cp
    INNER JOIN cajas c ON cp.caja_id = c.id
    LEFT JOIN bodegas b ON c.bodega_id = b.id
    INNER JOIN productos p ON cp.producto_id = p.id
    WHERE {$whereFecha}
";

if (!empty($productoFiltro)) {
    $queryIngresos .= " {$whereProducto}";
}
if (!empty($cajaFiltro)) {
    $queryIngresos .= " {$whereCaja}";
}
if (!empty($bodegaFiltro)) {
    $queryIngresos .= " {$whereBodega}";
}

// Query para EGRESOS
$queryEgresos = "
    SELECT 
        'EGRESO' as tipo,
        c.numero_caja,
        b.nombre as bodega_nombre,
        p.codigo as producto_codigo,
        p.nombre as producto_nombre,
        ce.cantidad,
        ce.fecha_egreso as fecha,
        COALESCE(ce.motivo, 'Sin motivo') as motivo,
        ce.comentario,
        ce.id as egreso_id,
        c.id as caja_id,
        p.id as producto_id
    FROM caja_egresos ce
    INNER JOIN cajas c ON ce.caja_id = c.id
    LEFT JOIN bodegas b ON c.bodega_id = b.id
    INNER JOIN productos p ON ce.producto_id = p.id
    WHERE DATE(ce.fecha_egreso) BETWEEN ? AND ?
";

if (!empty($productoFiltro)) {
    $queryEgresos .= " {$whereProducto}";
}
if (!empty($cajaFiltro)) {
    $queryEgresos .= " {$whereCaja}";
}
if (!empty($bodegaFiltro)) {
    $queryEgresos .= " {$whereBodega}";
}

// Query para INGRESOS POR TRANSFERENCIA (cuando se reciben productos de otra bodega)
$queryIngresosTransferencia = "
    SELECT 
        'INGRESO' as tipo,
        c.numero_caja,
        b.nombre as bodega_nombre,
        p.codigo as producto_codigo,
        p.nombre as producto_nombre,
        ci.cantidad,
        ci.fecha_ingreso as fecha,
        ci.motivo,
        ci.comentario,
        NULL as egreso_id,
        c.id as caja_id,
        p.id as producto_id
    FROM caja_ingresos ci
    INNER JOIN cajas c ON ci.caja_id = c.id
    LEFT JOIN bodegas b ON ci.bodega_id = b.id
    INNER JOIN productos p ON ci.producto_id = p.id
    WHERE DATE(ci.fecha_ingreso) BETWEEN ? AND ?
";

if (!empty($productoFiltro)) {
    $queryIngresosTransferencia .= " {$whereProducto}";
}
if (!empty($cajaFiltro)) {
    $queryIngresosTransferencia .= " {$whereCaja}";
}
if (!empty($bodegaFiltro)) {
    $queryIngresosTransferencia .= " AND ci.bodega_id = ?";
}

// Combinar queries según filtro de tipo
$finalQuery = "";
if ($tipoMovimiento === 'ingreso') {
    // Incluir tanto ingresos por cierre de caja como ingresos por transferencia
    $finalQuery = "({$queryIngresos}) UNION ALL ({$queryIngresosTransferencia})";
    $finalParams = $params;
    if (!empty($productoFiltro)) $finalParams[] = $productoParams;
    if (!empty($cajaFiltro)) $finalParams[] = $cajaParams;
    if (!empty($bodegaFiltro)) $finalParams[] = $bodegaParams;
    
    // Parámetros para ingresos por transferencia
    $finalParams[] = $fechaInicio;
    $finalParams[] = $fechaFin;
    if (!empty($productoFiltro)) $finalParams[] = $productoParams;
    if (!empty($cajaFiltro)) $finalParams[] = $cajaParams;
    if (!empty($bodegaFiltro)) $finalParams[] = $bodegaParams;
} elseif ($tipoMovimiento === 'egreso') {
    $finalQuery = $queryEgresos;
    $finalParams = $params;
    if (!empty($productoFiltro)) $finalParams[] = $productoParams;
    if (!empty($cajaFiltro)) $finalParams[] = $cajaParams;
    if (!empty($bodegaFiltro)) $finalParams[] = $bodegaParams;
} else {
    // Todos los movimientos: ingresos por cierre + ingresos por transferencia + egresos
    $finalQuery = "({$queryIngresos}) UNION ALL ({$queryIngresosTransferencia}) UNION ALL ({$queryEgresos})";
    $finalParams = $params;
    if (!empty($productoFiltro)) {
        $finalParams[] = $productoParams;
    }
    if (!empty($cajaFiltro)) {
        $finalParams[] = $cajaParams;
    }
    if (!empty($bodegaFiltro)) {
        $finalParams[] = $bodegaParams;
    }
    
    // Para ingresos por transferencia
    $finalParams[] = $fechaInicio;
    $finalParams[] = $fechaFin;
    if (!empty($productoFiltro)) {
        $finalParams[] = $productoParams;
    }
    if (!empty($cajaFiltro)) {
        $finalParams[] = $cajaParams;
    }
    if (!empty($bodegaFiltro)) {
        $finalParams[] = $bodegaParams;
    }
    
    // Para egresos
    $finalParams[] = $fechaInicio;
    $finalParams[] = $fechaFin;
    if (!empty($productoFiltro)) {
        $finalParams[] = $productoParams;
    }
    if (!empty($cajaFiltro)) {
        $finalParams[] = $cajaParams;
    }
    if (!empty($bodegaFiltro)) {
        $finalParams[] = $bodegaParams;
    }
}

$finalQuery .= " ORDER BY fecha DESC";

$stmt = $db->prepare($finalQuery);
$stmt->execute($finalParams);
$movimientos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calcular totales de movimientos
$totalIngresos = 0;
$totalEgresos = 0;
foreach ($movimientos as $mov) {
    if ($mov['tipo'] === 'INGRESO') {
        $totalIngresos += $mov['cantidad'];
    } else {
        $totalEgresos += $mov['cantidad'];
    }
}

// El saldo es simplemente: Total Ingresos - Total Egresos
$stockTotal = $totalIngresos - $totalEgresos;

// Consulta para saldo por caja
$querySaldoCaja = "
    SELECT 
        c.id,
        c.numero_caja,
        c.fecha_cierre,
        SUM(cp.cantidad) as saldo_actual,
        COUNT(DISTINCT cp.producto_id) as total_productos
    FROM cajas c
    LEFT JOIN caja_productos cp ON c.id = cp.caja_id
    WHERE c.estado = 'cerrada'
    AND DATE(c.fecha_cierre) BETWEEN ? AND ?
";

if (!empty($cajaFiltro)) {
    $querySaldoCaja .= " AND c.numero_caja LIKE ?";
}

$querySaldoCaja .= " GROUP BY c.id ORDER BY c.fecha_cierre DESC";

$stmtCajas = $db->prepare($querySaldoCaja);
$paramsCajas = [$fechaInicio, $fechaFin];
if (!empty($cajaFiltro)) {
    $paramsCajas[] = "%{$cajaFiltro}%";
}
$stmtCajas->execute($paramsCajas);
$saldosPorCaja = $stmtCajas->fetchAll(PDO::FETCH_ASSOC);

// Consulta para kardex por producto
$queryPorProducto = "
    SELECT 
        p.id,
        p.codigo,
        p.nombre,
        COALESCE(SUM(CASE WHEN tipo = 'INGRESO' THEN cantidad ELSE 0 END), 0) as total_ingresos,
        COALESCE(SUM(CASE WHEN tipo = 'EGRESO' THEN cantidad ELSE 0 END), 0) as total_egresos,
        COALESCE(SUM(CASE WHEN tipo = 'INGRESO' THEN cantidad ELSE -cantidad END), 0) as saldo
    FROM productos p
    LEFT JOIN (
        SELECT producto_id, 'INGRESO' as tipo, SUM(cantidad) as cantidad
        FROM caja_productos cp
        INNER JOIN cajas c ON cp.caja_id = c.id
        WHERE DATE(c.fecha_cierre) BETWEEN ? AND ?
        GROUP BY producto_id
        
        UNION ALL
        
        SELECT producto_id, 'EGRESO' as tipo, SUM(cantidad) as cantidad
        FROM caja_egresos
        WHERE DATE(fecha_egreso) BETWEEN ? AND ?
        GROUP BY producto_id
    ) movs ON p.id = movs.producto_id
";

if (!empty($productoFiltro)) {
    $queryPorProducto .= " WHERE p.id = ?";
}

$queryPorProducto .= " GROUP BY p.id, p.codigo, p.nombre HAVING (total_ingresos > 0 OR total_egresos > 0) ORDER BY p.nombre";

$stmtProductos = $db->prepare($queryPorProducto);
$paramsProductos = [$fechaInicio, $fechaFin, $fechaInicio, $fechaFin];
if (!empty($productoFiltro)) {
    $paramsProductos[] = $productoFiltro;
}
$stmtProductos->execute($paramsProductos);
$kardexPorProducto = $stmtProductos->fetchAll(PDO::FETCH_ASSOC);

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
            <div class="content">
                <div class="page-header">
                    <h1><i class="fas fa-clipboard-list"></i> Kardex - Movimientos de Inventario</h1>
                    <p class="text-muted">Control de ingresos y egresos de productos en cajas</p>
                </div>

                <!-- Tabs de navegación -->
                <div class="tabs-container">
                    <div class="tabs-nav">
                        <a href="?vista=movimientos<?php echo !empty($fechaInicio) ? "&fecha_inicio={$fechaInicio}" : ''; ?><?php echo !empty($fechaFin) ? "&fecha_fin={$fechaFin}" : ''; ?>" 
                           class="tab-link <?php echo $vistaActiva === 'movimientos' ? 'active' : ''; ?>">
                            <i class="fas fa-list"></i> Movimientos
                        </a>
                        <a href="?vista=cajas<?php echo !empty($fechaInicio) ? "&fecha_inicio={$fechaInicio}" : ''; ?><?php echo !empty($fechaFin) ? "&fecha_fin={$fechaFin}" : ''; ?>" 
                           class="tab-link <?php echo $vistaActiva === 'cajas' ? 'active' : ''; ?>">
                            <i class="fas fa-box"></i> Saldo por Caja
                        </a>
                        <a href="?vista=productos<?php echo !empty($fechaInicio) ? "&fecha_inicio={$fechaInicio}" : ''; ?><?php echo !empty($fechaFin) ? "&fecha_fin={$fechaFin}" : ''; ?>" 
                           class="tab-link <?php echo $vistaActiva === 'productos' ? 'active' : ''; ?>">
                            <i class="fas fa-cubes"></i> Por Producto
                        </a>
                    </div>
                </div>

                <!-- Filtros -->
                <div class="card" style="margin-bottom: 2rem;">
                    <div class="card-body">
                        <form method="GET" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                            <div class="form-group">
                                <label class="form-label">Fecha Inicio</label>
                                <input type="date" name="fecha_inicio" class="form-control" value="<?php echo $fechaInicio; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Fecha Fin</label>
                                <input type="date" name="fecha_fin" class="form-control" value="<?php echo $fechaFin; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Tipo de Movimiento</label>
                                <select name="tipo" class="form-control">
                                    <option value="todos" <?php echo $tipoMovimiento === 'todos' ? 'selected' : ''; ?>>Todos</option>
                                    <option value="ingreso" <?php echo $tipoMovimiento === 'ingreso' ? 'selected' : ''; ?>>Ingresos</option>
                                    <option value="egreso" <?php echo $tipoMovimiento === 'egreso' ? 'selected' : ''; ?>>Egresos</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Producto</label>
                                <select name="producto" class="form-control">
                                    <option value="">Todos los productos</option>
                                    <?php foreach ($productos as $p): ?>
                                        <option value="<?php echo $p['id']; ?>" <?php echo $productoFiltro == $p['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($p['codigo'] . ' - ' . $p['nombre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Número de Caja</label>
                                <input type="text" name="caja" class="form-control" placeholder="Ej: CAJA-20251208" value="<?php echo htmlspecialchars($cajaFiltro); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Bodega</label>
                                <select name="bodega" class="form-control">
                                    <option value="">Todas las bodegas</option>
                                    <?php foreach ($bodegas as $bodega): ?>
                                        <option value="<?php echo $bodega['id']; ?>" <?php echo $bodegaFiltro == $bodega['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($bodega['nombre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group" style="display: flex; align-items: flex-end; gap: 0.5rem;">
                                <button type="submit" class="btn btn-primary" style="flex: 1;">
                                    <i class="fas fa-search"></i> Filtrar
                                </button>
                                <a href="kardex.php" class="btn btn-secondary">
                                    <i class="fas fa-redo"></i>
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Resumen -->
                <?php if ($vistaActiva === 'movimientos'): ?>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
                    <div class="card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                        <div class="card-body">
                            <div style="display: flex; align-items: center; justify-content: space-between;">
                                <div>
                                    <p style="margin: 0; opacity: 0.9; font-size: 0.875rem;">Total Movimientos</p>
                                    <h2 style="margin: 0.5rem 0 0; font-size: 2rem;"><?php echo number_format(count($movimientos)); ?></h2>
                                </div>
                                <i class="fas fa-exchange-alt" style="font-size: 2.5rem; opacity: 0.3;"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white;">
                        <div class="card-body">
                            <div style="display: flex; align-items: center; justify-content: space-between;">
                                <div>
                                    <p style="margin: 0; opacity: 0.9; font-size: 0.875rem;">Total Ingresos</p>
                                    <h2 style="margin: 0.5rem 0 0; font-size: 2rem;"><?php echo number_format($totalIngresos); ?></h2>
                                </div>
                                <i class="fas fa-arrow-down" style="font-size: 2.5rem; opacity: 0.3;"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white;">
                        <div class="card-body">
                            <div style="display: flex; align-items: center; justify-content: space-between;">
                                <div>
                                    <p style="margin: 0; opacity: 0.9; font-size: 0.875rem;">Total Egresos</p>
                                    <h2 style="margin: 0.5rem 0 0; font-size: 2rem;"><?php echo number_format($totalEgresos); ?></h2>
                                </div>
                                <i class="fas fa-arrow-up" style="font-size: 2.5rem; opacity: 0.3;"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card" style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); color: white;">
                        <div class="card-body">
                            <div style="display: flex; align-items: center; justify-content: space-between;">
                                <div>
                                    <p style="margin: 0; opacity: 0.9; font-size: 0.875rem;">Saldo</p>
                                    <h2 style="margin: 0.5rem 0 0; font-size: 2rem;"><?php echo number_format($stockTotal); ?></h2>
                                </div>
                                <i class="fas fa-balance-scale" style="font-size: 2.5rem; opacity: 0.3;"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Tabla de movimientos -->
                <?php if ($vistaActiva === 'movimientos'): ?>
                <div class="card">
                    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                        <h3><i class="fas fa-list"></i> Movimientos</h3>
                        <button onclick="exportarExcel()" class="btn btn-success btn-sm">
                            <i class="fas fa-file-excel"></i> Exportar
                        </button>
                    </div>
                    <div class="card-body">
                        <?php if (empty($movimientos)): ?>
                            <p class="text-muted text-center" style="padding: 3rem;">
                                <i class="fas fa-inbox" style="font-size: 3rem; display: block; margin-bottom: 1rem; opacity: 0.3;"></i>
                                No se encontraron movimientos en el rango de fechas seleccionado
                            </p>
                        <?php else: ?>
                            <div class="table-container">
                                <table class="table" id="tabla-kardex">
                                    <thead>
                                        <tr>
                                            <th>Fecha y Hora</th>
                                            <th>Tipo</th>
                                            <th>Caja</th>
                                            <th>Bodega</th>
                                            <th>Producto</th>
                                            <th>Cantidad</th>
                                            <th>Motivo/Detalle</th>
                                            <th>Comentario</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tabla-movimientos">
                                        <?php foreach ($movimientos as $mov): ?>
                                            <tr>
                                                <td><?php echo date('d/m/Y H:i', strtotime($mov['fecha'])); ?></td>
                                                <td>
                                                    <?php if ($mov['tipo'] === 'INGRESO'): ?>
                                                        <span class="badge badge-success">
                                                            <i class="fas fa-arrow-down"></i> INGRESO
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge badge-warning">
                                                            <i class="fas fa-arrow-up"></i> EGRESO
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($mov['numero_caja']); ?></strong>
                                                </td>
                                                <td>
                                                    <span class="badge badge-info"><?php echo htmlspecialchars($mov['bodega_nombre'] ?? 'Sin bodega'); ?></span>
                                                </td>
                                                <td>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($mov['producto_nombre']); ?></strong>
                                                        <div class="text-muted text-sm"><?php echo htmlspecialchars($mov['producto_codigo']); ?></div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge badge-info" style="font-size: 1rem;">
                                                        <?php echo number_format($mov['cantidad']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo htmlspecialchars($mov['motivo']); ?></td>
                                                <td>
                                                    <?php if (!empty($mov['comentario'])): ?>
                                                        <span class="text-muted text-sm"><?php echo htmlspecialchars($mov['comentario']); ?></span>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($mov['tipo'] === 'EGRESO'): ?>
                                                        <button onclick="editarEgreso(<?php echo $mov['egreso_id']; ?>)" class="btn btn-sm btn-primary" title="Editar">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button onclick="eliminarEgreso(<?php echo $mov['egreso_id']; ?>)" class="btn btn-sm btn-danger" title="Eliminar">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <!-- Paginación -->
                            <div id="paginacion-movimientos"></div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Tabla de saldo por caja -->
                <?php if ($vistaActiva === 'cajas'): ?>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-box"></i> Saldo por Caja</h3>
                    </div>
                    <div class="card-body">
                        <?php if (empty($saldosPorCaja)): ?>
                            <p class="text-muted text-center" style="padding: 3rem;">
                                <i class="fas fa-inbox" style="font-size: 3rem; display: block; margin-bottom: 1rem; opacity: 0.3;"></i>
                                No se encontraron cajas en el rango de fechas seleccionado
                            </p>
                        <?php else: ?>
                            <div class="table-container">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Fecha Cierre</th>
                                            <th>Número de Caja</th>
                                            <th>Productos Diferentes</th>
                                            <th>Saldo Actual</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tabla-cajas">
                                        <?php foreach ($saldosPorCaja as $caja): ?>
                                            <tr>
                                                <td><?php echo date('d/m/Y H:i', strtotime($caja['fecha_cierre'])); ?></td>
                                                <td><strong><?php echo htmlspecialchars($caja['numero_caja']); ?></strong></td>
                                                <td><span class="badge badge-info"><?php echo $caja['total_productos']; ?> productos</span></td>
                                                <td>
                                                    <span class="badge badge-success" style="font-size: 1rem;">
                                                        <?php echo number_format($caja['saldo_actual']); ?> unidades
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <!-- Paginación -->
                            <div id="paginacion-cajas"></div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Tabla por producto -->
                <?php if ($vistaActiva === 'productos'): ?>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-cubes"></i> Kardex por Producto</h3>
                    </div>
                    <div class="card-body">
                        <?php if (empty($kardexPorProducto)): ?>
                            <p class="text-muted text-center" style="padding: 3rem;">
                                <i class="fas fa-inbox" style="font-size: 3rem; display: block; margin-bottom: 1rem; opacity: 0.3;"></i>
                                No se encontraron movimientos de productos en el rango de fechas seleccionado
                            </p>
                        <?php else: ?>
                            <div class="table-container">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Código</th>
                                            <th>Producto</th>
                                            <th>Total Ingresos</th>
                                            <th>Total Egresos</th>
                                            <th>Saldo</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tabla-productos">
                                        <?php foreach ($kardexPorProducto as $prod): ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($prod['codigo']); ?></strong></td>
                                                <td><?php echo htmlspecialchars($prod['nombre']); ?></td>
                                                <td>
                                                    <span class="badge badge-success">
                                                        <i class="fas fa-arrow-down"></i> <?php echo number_format($prod['total_ingresos']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge badge-warning">
                                                        <i class="fas fa-arrow-up"></i> <?php echo number_format($prod['total_egresos']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge <?php echo $prod['saldo'] > 0 ? 'badge-info' : 'badge-secondary'; ?>" style="font-size: 1rem;">
                                                        <?php echo number_format($prod['saldo']); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <!-- Paginación -->
                            <div id="paginacion-productos"></div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="js/app.js"></script>
    <script>
        async function editarEgreso(egresoId) {
            // Obtener datos del egreso
            const result = await API.post('ajax.php', {
                action: 'obtener_egreso',
                egreso_id: egresoId
            });
            
            if (!result.success || !result.egreso) {
                Toast.show('❌ Error al obtener datos del egreso', 'error');
                return;
            }
            
            const egreso = result.egreso;
            
            const modalBody = `
                <div style="margin-bottom: 1rem;">
                    <label class="form-label">Cantidad</label>
                    <input type="number" id="edit-cantidad" class="form-control" value="${egreso.cantidad}" min="1">
                </div>
                
                <div style="margin-bottom: 1rem;">
                    <label class="form-label">Motivo del Egreso</label>
                    <select id="edit-motivo" class="form-control">
                        <option value="Venta" ${egreso.motivo === 'Venta' ? 'selected' : ''}>Venta</option>
                        <option value="Devolución" ${egreso.motivo === 'Devolución' ? 'selected' : ''}>Devolución</option>
                        <option value="Merma" ${egreso.motivo === 'Merma' ? 'selected' : ''}>Merma</option>
                        <option value="Daño" ${egreso.motivo === 'Daño' ? 'selected' : ''}>Daño</option>
                        <option value="Otro" ${egreso.motivo === 'Otro' ? 'selected' : ''}>Otro</option>
                    </select>
                </div>
                
                <div style="margin-bottom: 1rem;">
                    <label class="form-label">Comentario</label>
                    <textarea id="edit-comentario" class="form-control" rows="3">${egreso.comentario || ''}</textarea>
                </div>
                
                <div style="padding: 1rem; background: var(--gray-50); border-radius: 8px;">
                    <strong>Producto:</strong> ${egreso.producto_nombre}<br>
                    <strong>Caja:</strong> ${egreso.numero_caja}<br>
                    <strong>Fecha:</strong> ${new Date(egreso.fecha_egreso).toLocaleString('es-EC')}
                </div>
            `;
            
            new Modal({
                title: '<i class="fas fa-edit"></i> Editar Egreso',
                body: modalBody,
                confirmText: '<i class="fas fa-save"></i> Guardar Cambios',
                confirmClass: 'btn-primary',
                onConfirm: async () => {
                    const cantidad = parseInt(document.getElementById('edit-cantidad').value);
                    const motivo = document.getElementById('edit-motivo').value;
                    const comentario = document.getElementById('edit-comentario').value;
                    
                    if (cantidad <= 0) {
                        Toast.show('⚠️ La cantidad debe ser mayor a 0', 'warning');
                        return;
                    }
                    
                    const updateResult = await API.post('ajax.php', {
                        action: 'actualizar_egreso',
                        egreso_id: egresoId,
                        cantidad: cantidad,
                        motivo: motivo,
                        comentario: comentario
                    });
                    
                    if (updateResult.success) {
                        Toast.show('✅ Egreso actualizado exitosamente', 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        Toast.show('❌ Error al actualizar: ' + (updateResult.message || 'Error desconocido'), 'error');
                    }
                }
            });
        }
        
        async function eliminarEgreso(egresoId) {
            new Modal({
                title: '<i class="fas fa-exclamation-triangle"></i> Confirmar Eliminación',
                body: `
                    <div style="text-align: center; padding: 2rem;">
                        <div style="font-size: 4rem; color: #ef4444; margin-bottom: 1rem;">
                            <i class="fas fa-exclamation-circle"></i>
                        </div>
                        <h3 style="margin-bottom: 1rem;">¿Estás seguro?</h3>
                        <p class="text-muted">Esta acción no se puede deshacer. El egreso será eliminado permanentemente y las cantidades serán restauradas en la caja.</p>
                    </div>
                `,
                confirmText: '<i class="fas fa-trash"></i> Sí, Eliminar',
                confirmClass: 'btn-danger',
                cancelText: '<i class="fas fa-times"></i> Cancelar',
                onConfirm: async () => {
                    const result = await API.post('ajax.php', {
                        action: 'eliminar_egreso',
                        egreso_id: egresoId
                    });
                    
                    if (result.success) {
                        Toast.show('✅ Egreso eliminado exitosamente', 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        Toast.show('❌ Error al eliminar: ' + (result.message || 'Error desconocido'), 'error');
                    }
                }
            });
        }
    </script>
    <script src="js/kardex.js"></script>
</body>
</html>
