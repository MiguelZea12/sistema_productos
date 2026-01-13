<?php
session_start();
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/controllers/ProductoController.php';
require_once __DIR__ . '/controllers/CajaController.php';

// Requerir autenticación para AJAX
requerirAuth();
verificarInactividad();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

$action = $_POST['action'] ?? '';

// Determinar qué controlador usar
if ($action === 'generar_codigo_caja') {
    // Generar código de caja con el nuevo formato (solo genera el código, no crea la caja)
    require_once __DIR__ . '/config/database.php';
    require_once __DIR__ . '/config/constants.php';
    
    $db = Database::getInstance();
    
    // Generar número de caja con formato: CAJA-YYYYMMDDXXXXXXXX
    $fecha = date('Ymd');
    $prefijo = PREFIJO_CAJA . $fecha;
    
    // Obtener el secuencial de la tabla de configuración
    $stmt = $db->prepare("
        SELECT valor FROM configuracion WHERE clave = 'secuencia_caja_actual'
    ");
    $stmt->execute();
    $config = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $secuencial = $config ? intval($config['valor']) + 1 : 1;
    
    // Actualizar la configuración
    $stmt = $db->prepare("
        UPDATE configuracion SET valor = ? WHERE clave = 'secuencia_caja_actual'
    ");
    $stmt->execute([$secuencial]);
    
    $numero_caja = PREFIJO_CAJA . $fecha . str_pad($secuencial, LONGITUD_SECUENCIAL_CAJA, '0', STR_PAD_LEFT);
    $qr_code = $numero_caja;
    $codigo_verificacion = CODIGO_VERIFICACION_CAJAS;
    
    echo json_encode([
        'success' => true,
        'numero_caja' => $numero_caja,
        'qr_code' => $qr_code,
        'codigo_verificacion' => $codigo_verificacion
    ]);
} elseif (in_array($action, ['create', 'update', 'delete', 'get_by_codigo', 'buscar_productos'])) {
    // Acciones de productos
    $controller = new ProductoController();
    $controller->handleRequest();
} elseif ($action === 'get_caja_details') {
    // Detalles de caja para historial
    require_once __DIR__ . '/config/database.php';
    
    $cajaId = $_POST['caja_id'] ?? 0;
    $db = Database::getInstance();
    
    // Obtener información de la caja
    $stmt = $db->prepare("SELECT * FROM cajas WHERE id = ?");
    $stmt->execute([$cajaId]);
    $caja = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$caja) {
        echo json_encode(['success' => false, 'message' => 'Caja no encontrada']);
        exit;
    }
    
    // Obtener productos de la caja
    $stmt = $db->prepare("
        SELECT 
            p.codigo,
            p.nombre,
            cp.cantidad
        FROM caja_productos cp
        INNER JOIN productos p ON cp.producto_id = p.id
        WHERE cp.caja_id = ?
    ");
    $stmt->execute([$cajaId]);
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'caja' => $caja,
        'productos' => $productos
    ]);
} elseif ($action === 'get_detalles_verificacion') {
    // Obtener detalles completos de verificación de una caja
    require_once __DIR__ . '/config/database.php';
    
    $cajaId = $_POST['caja_id'] ?? 0;
    $db = Database::getInstance();
    
    // Obtener información de la caja
    $stmt = $db->prepare("SELECT * FROM cajas WHERE id = ?");
    $stmt->execute([$cajaId]);
    $caja = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$caja) {
        echo json_encode(['success' => false, 'message' => 'Caja no encontrada']);
        exit;
    }
    
    // Obtener productos de la caja
    $stmt = $db->prepare("
        SELECT 
            p.id,
            p.codigo,
            p.nombre,
            cp.cantidad
        FROM caja_productos cp
        INNER JOIN productos p ON cp.producto_id = p.id
        WHERE cp.caja_id = ?
        ORDER BY p.nombre
    ");
    $stmt->execute([$cajaId]);
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener discrepancias si las hay
    $discrepancias = [];
    if ($caja['tiene_discrepancias']) {
        $stmt = $db->prepare("
            SELECT 
                vd.*,
                p.codigo as producto_codigo,
                p.nombre as producto_nombre
            FROM verificacion_discrepancias vd
            INNER JOIN productos p ON vd.producto_id = p.id
            WHERE vd.caja_id = ?
            ORDER BY vd.fecha_reporte DESC
        ");
        $stmt->execute([$cajaId]);
        $discrepancias = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    echo json_encode([
        'success' => true,
        'caja' => $caja,
        'productos' => $productos,
        'discrepancias' => $discrepancias
    ]);
} elseif ($action === 'get_cajas_hoy') {
    // Obtener cajas guardadas hoy
    require_once __DIR__ . '/config/database.php';
    
    $db = Database::getInstance();
    
    $stmt = $db->prepare("
        SELECT 
            c.id,
            c.numero_caja,
            c.qr_code,
            c.fecha_cierre,
            COUNT(cp.producto_id) as total_productos
        FROM cajas c
        LEFT JOIN caja_productos cp ON c.id = cp.caja_id
        WHERE c.estado = 'cerrada' 
        AND DATE(c.fecha_cierre) = CURDATE()
        GROUP BY c.id
        ORDER BY c.fecha_cierre DESC
    ");
    $stmt->execute();
    $cajas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'cajas' => $cajas
    ]);
} elseif ($action === 'get_all_cajas') {
    // Obtener todas las cajas
    require_once __DIR__ . '/config/database.php';
    
    $db = Database::getInstance();
    
    $stmt = $db->prepare("
        SELECT 
            c.id,
            c.numero_caja,
            c.qr_code,
            c.estado,
            c.fecha_creacion,
            c.fecha_cierre,
            COUNT(cp.producto_id) as total_productos
        FROM cajas c
        LEFT JOIN caja_productos cp ON c.id = cp.caja_id
        GROUP BY c.id
        ORDER BY c.fecha_creacion DESC
    ");
    $stmt->execute();
    $cajas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'cajas' => $cajas
    ]);
} elseif ($action === 'crear_y_cerrar_caja') {
    // Crear caja con productos y cerrarla directamente
    require_once __DIR__ . '/config/database.php';
    require_once __DIR__ . '/config/constants.php';
    
    $numero_caja = trim($_POST['numero_caja'] ?? '');
    $qr_code = trim($_POST['qr_code'] ?? '');
    $codigo_verificacion = trim($_POST['codigo_verificacion'] ?? '');
    $bodega_id = isset($_POST['bodega_id']) ? intval($_POST['bodega_id']) : 1;
    $productos = json_decode($_POST['productos'] ?? '[]', true);
    
    if (empty($numero_caja) || empty($productos)) {
        echo json_encode([
            'success' => false,
            'message' => 'Datos incompletos'
        ]);
        exit;
    }
    
    $db = Database::getInstance();
    
    try {
        $db->beginTransaction();
        
        // Crear la caja ya cerrada con bodega_id
        $stmt = $db->prepare("
            INSERT INTO cajas (numero_caja, qr_code, codigo_verificacion, bodega_id, estado, fecha_cierre) 
            VALUES (?, ?, ?, ?, 'cerrada', NOW())
        ");
        $stmt->execute([$numero_caja, $qr_code, $codigo_verificacion, $bodega_id]);
        $caja_id = $db->lastInsertId();
        
        // Agregar todos los productos con bodega_id
        $stmt = $db->prepare("
            INSERT INTO caja_productos (caja_id, producto_id, cantidad, bodega_id) 
            VALUES (?, ?, ?, ?)
        ");
        
        foreach ($productos as $producto) {
            $stmt->execute([$caja_id, $producto['id'], $producto['cantidad'], $bodega_id]);
        }
        
        $db->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Caja guardada exitosamente',
            'caja_id' => $caja_id,
            'codigo_verificacion' => $codigo_verificacion
        ]);
    } catch (Exception $e) {
        $db->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'Error al guardar la caja: ' . $e->getMessage()
        ]);
    }
} elseif ($action === 'verificar_caja_completa') {
    // Verificar caja con registro de discrepancias
    require_once __DIR__ . '/config/database.php';
    
    $cajaId = intval($_POST['caja_id'] ?? 0);
    $discrepancias = json_decode($_POST['discrepancias'] ?? '[]', true);
    
    if (!$cajaId) {
        echo json_encode([
            'success' => false,
            'message' => 'ID de caja inválido'
        ]);
        exit;
    }
    
    $db = Database::getInstance();
    
    try {
        $db->beginTransaction();
        
        // Actualizar estado de la caja
        $tieneDiscrepancias = count($discrepancias) > 0 ? 1 : 0;
        $stmt = $db->prepare("
            UPDATE cajas 
            SET estado = 'abierta', 
                verificada = 1, 
                fecha_verificacion = NOW(),
                tiene_discrepancias = ?
            WHERE id = ?
        ");
        $stmt->execute([$tieneDiscrepancias, $cajaId]);
        
        // Registrar discrepancias si las hay
        if ($tieneDiscrepancias) {
            $stmt = $db->prepare("
                INSERT INTO verificacion_discrepancias 
                (caja_id, producto_id, cantidad_esperada, cantidad_reportada) 
                VALUES (?, ?, ?, ?)
            ");
            
            foreach ($discrepancias as $disc) {
                $stmt->execute([
                    $cajaId,
                    $disc['producto_id'],
                    $disc['cantidad_esperada'],
                    $disc['cantidad_reportada']
                ]);
            }
        }
        
        $db->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Caja verificada exitosamente',
            'discrepancias' => count($discrepancias)
        ]);
    } catch (Exception $e) {
        $db->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'Error al verificar: ' . $e->getMessage()
        ]);
    }
} elseif ($action === 'verificar_caja') {
    // Cambiar estado de caja a abierta (método antiguo - mantener por compatibilidad)
    require_once __DIR__ . '/config/database.php';
    
    $cajaId = intval($_POST['caja_id'] ?? 0);
    
    if (!$cajaId) {
        echo json_encode([
            'success' => false,
            'message' => 'ID de caja inválido'
        ]);
        exit;
    }
    
    $db = Database::getInstance();
    
    $stmt = $db->prepare("UPDATE cajas SET estado = 'abierta' WHERE id = ?");
    
    if ($stmt->execute([$cajaId])) {
        echo json_encode([
            'success' => true,
            'message' => 'Caja verificada y abierta exitosamente'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Error al actualizar el estado de la caja'
        ]);
    }
} elseif ($action === 'registrar_egreso_caja') {
    // Registrar egreso de productos de una caja
    require_once __DIR__ . '/config/database.php';
    
    $cajaId = intval($_POST['caja_id'] ?? 0);
    $motivo = trim($_POST['motivo'] ?? '');
    $comentario = trim($_POST['comentario'] ?? '');
    $egresos = json_decode($_POST['egresos'] ?? '[]', true);
    
    if (!$cajaId || empty($egresos)) {
        echo json_encode([
            'success' => false,
            'message' => 'Datos incompletos'
        ]);
        exit;
    }
    
    $db = Database::getInstance();
    
    try {
        $db->beginTransaction();
        
        // Obtener bodega_id de la caja
        $stmt = $db->prepare("SELECT bodega_id FROM cajas WHERE id = ?");
        $stmt->execute([$cajaId]);
        $caja = $stmt->fetch(PDO::FETCH_ASSOC);
        $bodega_id = $caja['bodega_id'] ?? 1;
        
        foreach ($egresos as $egreso) {
            $productoId = intval($egreso['producto_id']);
            $cantidad = intval($egreso['cantidad']);
            
            if ($cantidad <= 0) {
                continue;
            }
            
            // Verificar que hay suficiente cantidad
            $stmt = $db->prepare("
                SELECT cantidad FROM caja_productos 
                WHERE caja_id = ? AND producto_id = ?
            ");
            $stmt->execute([$cajaId, $productoId]);
            $actual = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$actual || $actual['cantidad'] < $cantidad) {
                throw new Exception('Cantidad insuficiente para el producto ID: ' . $productoId);
            }
            
            // Registrar el egreso con bodega_id
            $stmt = $db->prepare("
                INSERT INTO caja_egresos (caja_id, producto_id, cantidad, motivo, comentario, bodega_id)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$cajaId, $productoId, $cantidad, $motivo, $comentario, $bodega_id]);
            
            // Actualizar la cantidad en caja_productos
            $nuevaCantidad = $actual['cantidad'] - $cantidad;
            
            if ($nuevaCantidad > 0) {
                $stmt = $db->prepare("
                    UPDATE caja_productos 
                    SET cantidad = ? 
                    WHERE caja_id = ? AND producto_id = ?
                ");
                $stmt->execute([$nuevaCantidad, $cajaId, $productoId]);
            } else {
                // Si la cantidad llega a 0, eliminar el registro
                $stmt = $db->prepare("
                    DELETE FROM caja_productos 
                    WHERE caja_id = ? AND producto_id = ?
                ");
                $stmt->execute([$cajaId, $productoId]);
            }
        }
        
        $db->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Egreso registrado exitosamente'
        ]);
    } catch (Exception $e) {
        $db->rollBack();
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
} elseif ($action === 'registrar_egreso_bodega') {
    // Registrar egreso de productos directamente desde bodega (sin seleccionar caja específica)
    require_once __DIR__ . '/config/database.php';
    
    $bodegaId = intval($_POST['bodega_id'] ?? 0);
    $motivo = trim($_POST['motivo'] ?? '');
    $comentario = trim($_POST['comentario'] ?? '');
    $egresos = json_decode($_POST['egresos'] ?? '[]', true);
    
    if (!$bodegaId || empty($egresos)) {
        echo json_encode([
            'success' => false,
            'message' => 'Datos incompletos'
        ]);
        exit;
    }
    
    $db = Database::getInstance();
    
    try {
        $db->beginTransaction();
        
        foreach ($egresos as $egreso) {
            $productoId = intval($egreso['producto_id']);
            $cantidad = intval($egreso['cantidad']);
            $cajaId = intval($egreso['caja_id'] ?? 0);
            
            if ($cantidad <= 0) {
                continue;
            }
            
            // Si viene con caja_id específica, usarla
            if ($cajaId > 0) {
                // Verificar stock REAL en esa caja específica (empaquetado + ingresos - egresos)
                $stmt = $db->prepare("
                    SELECT 
                        COALESCE(cp.cantidad, 0) + COALESCE(ingresos.total, 0) - COALESCE(egresos.total, 0) AS cantidad
                    FROM caja_productos cp
                    LEFT JOIN (
                        SELECT caja_id, producto_id, SUM(cantidad) as total
                        FROM caja_ingresos
                        GROUP BY caja_id, producto_id
                    ) ingresos ON cp.caja_id = ingresos.caja_id AND cp.producto_id = ingresos.producto_id
                    LEFT JOIN (
                        SELECT caja_id, producto_id, SUM(cantidad) as total
                        FROM caja_egresos
                        GROUP BY caja_id, producto_id
                    ) egresos ON cp.caja_id = egresos.caja_id AND cp.producto_id = egresos.producto_id
                    WHERE cp.caja_id = ? AND cp.producto_id = ? AND cp.bodega_id = ?
                ");
                $stmt->execute([$cajaId, $productoId, $bodegaId]);
                $actual = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$actual || $actual['cantidad'] < $cantidad) {
                    throw new Exception('Cantidad insuficiente para el producto ID: ' . $productoId);
                }
                
                // Registrar egreso
                $stmt = $db->prepare("
                    INSERT INTO caja_egresos (caja_id, producto_id, cantidad, motivo, comentario, bodega_id)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$cajaId, $productoId, $cantidad, $motivo, $comentario, $bodegaId]);
            } else {
                // Si no viene caja_id, tomar de cualquier caja disponible en la bodega (FIFO)
                $cantidadRestante = $cantidad;
                
                $stmt = $db->prepare("
                    SELECT 
                        cp.caja_id,
                        COALESCE(cp.cantidad, 0) + COALESCE(ingresos.total, 0) - COALESCE(egresos.total, 0) AS cantidad
                    FROM caja_productos cp
                    LEFT JOIN (
                        SELECT caja_id, producto_id, SUM(cantidad) as total
                        FROM caja_ingresos
                        GROUP BY caja_id, producto_id
                    ) ingresos ON cp.caja_id = ingresos.caja_id AND cp.producto_id = ingresos.producto_id
                    LEFT JOIN (
                        SELECT caja_id, producto_id, SUM(cantidad) as total
                        FROM caja_egresos
                        GROUP BY caja_id, producto_id
                    ) egresos ON cp.caja_id = egresos.caja_id AND cp.producto_id = egresos.producto_id
                    WHERE cp.producto_id = ? AND cp.bodega_id = ?
                    HAVING cantidad > 0
                    ORDER BY cp.caja_id ASC
                ");
                $stmt->execute([$productoId, $bodegaId]);
                $cajas = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                foreach ($cajas as $caja) {
                    if ($cantidadRestante <= 0) break;
                    
                    $cantidadATomar = min($cantidadRestante, $caja['cantidad']);
                    
                    // Registrar egreso
                    $stmt = $db->prepare("
                        INSERT INTO caja_egresos (caja_id, producto_id, cantidad, motivo, comentario, bodega_id)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$caja['caja_id'], $productoId, $cantidadATomar, $motivo, $comentario, $bodegaId]);
                    
                    // Actualizar cantidad
                    $nuevaCantidad = $caja['cantidad'] - $cantidadATomar;
                    
                    if ($nuevaCantidad > 0) {
                        $stmt = $db->prepare("
                            UPDATE caja_productos 
                            SET cantidad = ? 
                            WHERE caja_id = ? AND producto_id = ? AND bodega_id = ?
                        ");
                        $stmt->execute([$nuevaCantidad, $caja['caja_id'], $productoId, $bodegaId]);
                    } else {
                        $stmt = $db->prepare("
                            DELETE FROM caja_productos 
                            WHERE caja_id = ? AND producto_id = ? AND bodega_id = ?
                        ");
                        $stmt->execute([$caja['caja_id'], $productoId, $bodegaId]);
                    }
                    
                    $cantidadRestante -= $cantidadATomar;
                }
                
                if ($cantidadRestante > 0) {
                    throw new Exception('Cantidad insuficiente para el producto ID: ' . $productoId);
                }
            }
        }
        
        $db->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Egreso registrado exitosamente'
        ]);
    } catch (Exception $e) {
        $db->rollBack();
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
} elseif ($action === 'obtener_productos_caja') {
    // Obtener productos de una caja para egreso
    require_once __DIR__ . '/config/database.php';
    
    $cajaId = intval($_POST['caja_id'] ?? 0);
    $bodegaId = intval($_POST['bodega_id'] ?? 0);
    
    if (!$cajaId) {
        echo json_encode([
            'success' => false,
            'message' => 'ID de caja inválido'
        ]);
        exit;
    }
    
    $db = Database::getInstance();
    
    try {
        // Filtrar productos por bodega_id si se proporciona
        // Calcular stock real: cantidad empaquetada + ingresos - egresos
        $sql = "
            SELECT 
                p.id,
                p.codigo,
                p.nombre,
                COALESCE(cp.cantidad, 0) + 
                COALESCE(ci.total_ingresos, 0) - 
                COALESCE(ce.total_egresos, 0) as cantidad
            FROM caja_productos cp
            INNER JOIN productos p ON cp.producto_id = p.id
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
            WHERE cp.caja_id = ?";
        
        $params = [$cajaId];
        
        if ($bodegaId > 0) {
            $sql .= " AND cp.bodega_id = ?";
            $params[] = $bodegaId;
        }
        
        $sql .= " HAVING cantidad > 0 ORDER BY p.nombre";
        
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'productos' => $productos
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
} elseif ($action === 'obtener_inventario_bodega') {
    // Obtener inventario de una bodega usando la vista
    require_once __DIR__ . '/config/database.php';
    
    $bodegaId = intval($_POST['bodega_id'] ?? 0);
    
    if (!$bodegaId) {
        echo json_encode([
            'success' => false,
            'message' => 'ID de bodega inválido'
        ]);
        exit;
    }
    
    $db = Database::getInstance();
    
    try {
        $stmt = $db->prepare("SELECT * FROM inventario_por_bodega WHERE bodega_id = ? ORDER BY producto_nombre");
        $stmt->execute([$bodegaId]);
        $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'productos' => $productos
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
} elseif ($action === 'obtener_detalle_inventario') {
    // Obtener detalle de un producto en una bodega específica (por cajas)
    require_once __DIR__ . '/config/database.php';
    
    $bodegaId = intval($_POST['bodega_id'] ?? 0);
    $productoId = intval($_POST['producto_id'] ?? 0);
    
    if (!$bodegaId || !$productoId) {
        echo json_encode([
            'success' => false,
            'message' => 'Datos incompletos'
        ]);
        exit;
    }
    
    $db = Database::getInstance();
    
    try {
        // Obtener info de bodega
        $stmt = $db->prepare("SELECT * FROM bodegas WHERE id = ?");
        $stmt->execute([$bodegaId]);
        $bodega = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Obtener info de producto
        $stmt = $db->prepare("SELECT * FROM productos WHERE id = ?");
        $stmt->execute([$productoId]);
        $producto = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Obtener detalle por cajas
        $stmt = $db->prepare("
            SELECT 
                c.numero_caja,
                c.estado,
                cp.cantidad
            FROM caja_productos cp
            INNER JOIN cajas c ON cp.caja_id = c.id
            WHERE cp.bodega_id = ? AND cp.producto_id = ? AND cp.cantidad > 0
            ORDER BY c.numero_caja
        ");
        $stmt->execute([$bodegaId, $productoId]);
        $cajas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $total = array_sum(array_column($cajas, 'cantidad'));
        
        echo json_encode([
            'success' => true,
            'bodega' => $bodega,
            'producto' => $producto,
            'cajas' => $cajas,
            'total' => $total
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
} elseif ($action === 'obtener_productos_bodega') {
    // Obtener TODOS los productos disponibles en una bodega (agrupados por producto)
    require_once __DIR__ . '/config/database.php';
    
    $bodegaId = intval($_POST['bodega_id'] ?? 0);
    
    if (!$bodegaId) {
        echo json_encode([
            'success' => false,
            'message' => 'ID de bodega inválido'
        ]);
        exit;
    }
    
    $db = Database::getInstance();
    
    try {
        // Agrupar productos por producto_id y calcular stock real
        // Stock = cantidad empaquetada + ingresos - egresos
        $stmt = $db->prepare("
            SELECT 
                p.id,
                p.codigo,
                p.nombre,
                SUM(
                    COALESCE(cp.cantidad, 0) + 
                    COALESCE(ci.total_ingresos, 0) - 
                    COALESCE(ce.total_egresos, 0)
                ) as cantidad_total,
                GROUP_CONCAT(DISTINCT c.numero_caja SEPARATOR ', ') as caja_numero,
                MIN(cp.caja_id) as caja_id
            FROM caja_productos cp
            INNER JOIN productos p ON cp.producto_id = p.id
            INNER JOIN cajas c ON cp.caja_id = c.id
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
            GROUP BY p.id, p.codigo, p.nombre
            HAVING cantidad_total > 0
            ORDER BY p.nombre
        ");
        $stmt->execute([$bodegaId]);
        $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'productos' => $productos
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
} elseif ($action === 'obtener_egreso') {
    // Obtener datos de un egreso específico
    require_once __DIR__ . '/config/database.php';
    
    $egresoId = intval($_POST['egreso_id'] ?? 0);
    
    if (!$egresoId) {
        echo json_encode(['success' => false, 'message' => 'ID inválido']);
        exit;
    }
    
    $db = Database::getInstance();
    
    try {
        $stmt = $db->prepare("
            SELECT 
                ce.*,
                p.nombre as producto_nombre,
                c.numero_caja
            FROM caja_egresos ce
            INNER JOIN productos p ON ce.producto_id = p.id
            INNER JOIN cajas c ON ce.caja_id = c.id
            WHERE ce.id = ?
        ");
        $stmt->execute([$egresoId]);
        $egreso = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$egreso) {
            echo json_encode(['success' => false, 'message' => 'Egreso no encontrado']);
            exit;
        }
        
        echo json_encode([
            'success' => true,
            'egreso' => $egreso
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} elseif ($action === 'actualizar_egreso') {
    // Actualizar un egreso
    require_once __DIR__ . '/config/database.php';
    
    $egresoId = intval($_POST['egreso_id'] ?? 0);
    $cantidad = intval($_POST['cantidad'] ?? 0);
    $motivo = trim($_POST['motivo'] ?? '');
    $comentario = trim($_POST['comentario'] ?? '');
    
    if (!$egresoId || $cantidad <= 0) {
        echo json_encode(['success' => false, 'message' => 'Datos inválidos']);
        exit;
    }
    
    $db = Database::getInstance();
    
    try {
        $db->beginTransaction();
        
        // Obtener datos actuales del egreso
        $stmt = $db->prepare("SELECT * FROM caja_egresos WHERE id = ?");
        $stmt->execute([$egresoId]);
        $egresoActual = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$egresoActual) {
            throw new Exception('Egreso no encontrado');
        }
        
        $diferencia = $cantidad - $egresoActual['cantidad'];
        
        // Actualizar caja_productos
        if ($diferencia != 0) {
            // Si la diferencia es positiva, restamos más productos
            // Si es negativa, devolvemos productos
            $stmt = $db->prepare("
                UPDATE caja_productos 
                SET cantidad = cantidad - ? 
                WHERE caja_id = ? AND producto_id = ?
            ");
            $stmt->execute([$diferencia, $egresoActual['caja_id'], $egresoActual['producto_id']]);
        }
        
        // Actualizar el egreso
        $stmt = $db->prepare("
            UPDATE caja_egresos 
            SET cantidad = ?, motivo = ?, comentario = ?
            WHERE id = ?
        ");
        $stmt->execute([$cantidad, $motivo, $comentario, $egresoId]);
        
        $db->commit();
        
        echo json_encode(['success' => true, 'message' => 'Egreso actualizado']);
    } catch (Exception $e) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} elseif ($action === 'eliminar_egreso') {
    // Eliminar un egreso y restaurar cantidades
    require_once __DIR__ . '/config/database.php';
    
    $egresoId = intval($_POST['egreso_id'] ?? 0);
    
    if (!$egresoId) {
        echo json_encode(['success' => false, 'message' => 'ID inválido']);
        exit;
    }
    
    $db = Database::getInstance();
    
    try {
        $db->beginTransaction();
        
        // Obtener datos del egreso
        $stmt = $db->prepare("SELECT * FROM caja_egresos WHERE id = ?");
        $stmt->execute([$egresoId]);
        $egreso = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$egreso) {
            throw new Exception('Egreso no encontrado');
        }
        
        // Restaurar cantidad en caja_productos
        $stmt = $db->prepare("
            UPDATE caja_productos 
            SET cantidad = cantidad + ? 
            WHERE caja_id = ? AND producto_id = ?
        ");
        $stmt->execute([$egreso['cantidad'], $egreso['caja_id'], $egreso['producto_id']]);
        
        // Eliminar el egreso
        $stmt = $db->prepare("DELETE FROM caja_egresos WHERE id = ?");
        $stmt->execute([$egresoId]);
        
        $db->commit();
        
        echo json_encode(['success' => true, 'message' => 'Egreso eliminado']);
    } catch (Exception $e) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} elseif ($action === 'obtener_bodegas') {
    // Obtener lista de bodegas activas
    require_once __DIR__ . '/config/database.php';
    
    $db = Database::getInstance();
    
    try {
        $stmt = $db->query("SELECT * FROM bodegas WHERE estado = 'activo' ORDER BY nombre");
        $bodegas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'bodegas' => $bodegas]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} elseif ($action === 'crear_bodega') {
    // Crear nueva bodega
    require_once __DIR__ . '/config/database.php';
    
    $nombre = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    
    if (empty($nombre)) {
        echo json_encode(['success' => false, 'message' => 'El nombre es obligatorio']);
        exit;
    }
    
    $db = Database::getInstance();
    
    try {
        $stmt = $db->prepare("INSERT INTO bodegas (nombre, descripcion) VALUES (?, ?)");
        $stmt->execute([$nombre, $descripcion]);
        
        echo json_encode(['success' => true, 'bodega_id' => $db->lastInsertId()]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} elseif ($action === 'obtener_cajas_para_transferencia') {
    // Obtener cajas cerradas con sus bodegas que tengan stock real > 0
    require_once __DIR__ . '/config/database.php';
    
    $db = Database::getInstance();
    
    try {
        $stmt = $db->query("
            SELECT DISTINCT
                c.id,
                c.numero_caja,
                c.bodega_id,
                b.nombre as bodega_nombre
            FROM cajas c
            INNER JOIN bodegas b ON c.bodega_id = b.id
            INNER JOIN caja_productos cp ON c.id = cp.caja_id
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
            WHERE c.estado = 'cerrada'
            AND (cp.cantidad + COALESCE(ci.total_ingresos, 0) - COALESCE(ce.total_egresos, 0)) > 0
            ORDER BY c.fecha_creacion DESC
            LIMIT 100
        ");
        $cajas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'cajas' => $cajas]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} elseif ($action === 'transferir_caja') {
    // Transferir caja completa a otra bodega
    require_once __DIR__ . '/config/database.php';
    
    $cajaId = intval($_POST['caja_id'] ?? 0);
    $bodegaDestinoId = intval($_POST['bodega_destino_id'] ?? 0);
    $motivo = trim($_POST['motivo'] ?? '');
    $comentario = trim($_POST['comentario'] ?? '');
    
    if (!$cajaId || !$bodegaDestinoId) {
        echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
        exit;
    }
    
    $db = Database::getInstance();
    
    try {
        $db->beginTransaction();
        
        // Obtener bodega origen de la caja
        $stmt = $db->prepare("SELECT bodega_id FROM cajas WHERE id = ?");
        $stmt->execute([$cajaId]);
        $caja = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$caja) {
            throw new Exception('Caja no encontrada');
        }
        
        $bodegaOrigenId = $caja['bodega_id'];
        
        if ($bodegaOrigenId == $bodegaDestinoId) {
            throw new Exception('La caja ya está en esa bodega');
        }
        
        // Verificar que la caja tenga productos
        $stmt = $db->prepare("SELECT COUNT(*) as total, SUM(cantidad) as total_cantidad FROM caja_productos WHERE caja_id = ? AND cantidad > 0");
        $stmt->execute([$cajaId]);
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$resultado['total'] || $resultado['total_cantidad'] == 0) {
            throw new Exception('No se puede transferir una caja vacía');
        }
        
        // Actualizar bodega de la caja para reflejar su ubicación física actual
        $stmt = $db->prepare("UPDATE cajas SET bodega_id = ? WHERE id = ?");
        $stmt->execute([$bodegaDestinoId, $cajaId]);
        
        // Actualizar bodega en caja_productos para reflejar ubicación actual
        $stmt = $db->prepare("UPDATE caja_productos SET bodega_id = ? WHERE caja_id = ?");
        $stmt->execute([$bodegaDestinoId, $cajaId]);
        
        // Registrar transferencias para cada producto
        $stmt = $db->prepare("SELECT producto_id, cantidad FROM caja_productos WHERE caja_id = ?");
        $stmt->execute([$cajaId]);
        $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $stmtTransfer = $db->prepare("
            INSERT INTO transferencias_bodega 
            (caja_id, producto_id, cantidad, bodega_origen_id, bodega_destino_id, motivo, comentario)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmtEgreso = $db->prepare("
            INSERT INTO caja_egresos 
            (caja_id, producto_id, cantidad, motivo, comentario, bodega_id)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $stmtIngreso = $db->prepare("
            INSERT INTO caja_ingresos 
            (caja_id, producto_id, cantidad, motivo, comentario, bodega_id)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        foreach ($productos as $prod) {
            // Registrar transferencia
            $stmtTransfer->execute([
                $cajaId,
                $prod['producto_id'],
                $prod['cantidad'],
                $bodegaOrigenId,
                $bodegaDestinoId,
                $motivo,
                $comentario
            ]);
            
            // Registrar egreso en bodega origen
            $stmtEgreso->execute([
                $cajaId,
                $prod['producto_id'],
                $prod['cantidad'],
                'TRANSFERENCIA SALIDA: ' . $motivo,
                $comentario,
                $bodegaOrigenId
            ]);
            
            // Registrar INGRESO en bodega destino (misma caja, nueva ubicación)
            $stmtIngreso->execute([
                $cajaId,
                $prod['producto_id'],
                $prod['cantidad'],
                'TRANSFERENCIA ENTRADA: ' . $motivo,
                $comentario,
                $bodegaDestinoId
            ]);
        }
        
        $db->commit();
        
        echo json_encode(['success' => true, 'message' => 'Transferencia realizada']);
    } catch (Exception $e) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} elseif ($action === 'transferir_productos') {
    // Transferir productos individuales entre bodegas
    require_once __DIR__ . '/config/database.php';
    
    $cajaOrigenId = intval($_POST['caja_origen_id'] ?? 0);
    $bodegaDestinoId = intval($_POST['bodega_destino_id'] ?? 0);
    $productos = json_decode($_POST['productos'] ?? '[]', true);
    $motivo = trim($_POST['motivo'] ?? '');
    $comentario = trim($_POST['comentario'] ?? '');
    
    if (!$cajaOrigenId || !$bodegaDestinoId || empty($productos)) {
        echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
        exit;
    }
    
    $db = Database::getInstance();
    
    try {
        $db->beginTransaction();
        
        // Obtener bodega origen de la caja
        $stmt = $db->prepare("SELECT bodega_id FROM cajas WHERE id = ?");
        $stmt->execute([$cajaOrigenId]);
        $caja = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$caja) {
            throw new Exception('Caja no encontrada');
        }
        
        $bodegaOrigenId = $caja['bodega_id'];
        
        if ($bodegaOrigenId == $bodegaDestinoId) {
            throw new Exception('La bodega origen y destino son la misma');
        }
        
        foreach ($productos as $prod) {
            $productoId = intval($prod['producto_id']);
            $cantidad = intval($prod['cantidad']);
            
            if ($cantidad <= 0) {
                continue;
            }
            
            // Verificar stock disponible en caja origen
            // Calcular stock actual: cantidad empaquetada + ingresos - egresos
            $stmt = $db->prepare("
                SELECT 
                    COALESCE(cp.cantidad, 0) as empaquetado,
                    COALESCE(SUM(ci.cantidad), 0) as ingresos,
                    COALESCE(SUM(ce.cantidad), 0) as egresos
                FROM caja_productos cp
                LEFT JOIN caja_ingresos ci ON ci.caja_id = cp.caja_id AND ci.producto_id = cp.producto_id
                LEFT JOIN caja_egresos ce ON ce.caja_id = cp.caja_id AND ce.producto_id = cp.producto_id
                WHERE cp.caja_id = ? AND cp.producto_id = ?
                GROUP BY cp.cantidad
            ");
            $stmt->execute([$cajaOrigenId, $productoId]);
            $stockData = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$stockData) {
                throw new Exception('Producto no encontrado en la caja');
            }
            
            $stockActual = $stockData['empaquetado'] + $stockData['ingresos'] - $stockData['egresos'];
            
            if ($stockActual < $cantidad) {
                throw new Exception('Stock insuficiente para producto ID: ' . $productoId . '. Disponible: ' . $stockActual);
            }
            
            // NO modificar caja_productos, ese es el registro histórico del empaquetado original
            // El stock se gestiona mediante caja_ingresos y caja_egresos
            
            // Registrar transferencia
            $stmt = $db->prepare("
                INSERT INTO transferencias_bodega 
                (caja_id, producto_id, cantidad, bodega_origen_id, bodega_destino_id, motivo, comentario)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $cajaOrigenId,
                $productoId,
                $cantidad,
                $bodegaOrigenId,
                $bodegaDestinoId,
                $motivo,
                $comentario
            ]);
            
            // Registrar como egreso en bodega origen
            $stmt = $db->prepare("
                INSERT INTO caja_egresos 
                (caja_id, producto_id, cantidad, motivo, comentario, bodega_id)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $cajaOrigenId,
                $productoId,
                $cantidad,
                'TRANSFERENCIA SALIDA: ' . $motivo,
                $comentario,
                $bodegaOrigenId
            ]);
            
            // IMPORTANTE: Agregar productos a una caja en la bodega destino
            // Buscar o crear una caja "receptora" en la bodega destino
            $stmt = $db->prepare("
                SELECT id FROM cajas 
                WHERE bodega_id = ? AND estado = 'abierta' 
                ORDER BY fecha_creacion DESC 
                LIMIT 1
            ");
            $stmt->execute([$bodegaDestinoId]);
            $cajaDestino = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Si no hay caja abierta, crear una nueva caja receptora
            if (!$cajaDestino) {
                require_once __DIR__ . '/config/constants.php';
                $fecha = date('Ymd');
                
                // Obtener secuencial
                $stmt = $db->prepare("SELECT valor FROM configuracion WHERE clave = 'secuencia_caja_actual'");
                $stmt->execute();
                $config = $stmt->fetch(PDO::FETCH_ASSOC);
                $secuencial = $config ? intval($config['valor']) + 1 : 1;
                
                $stmt = $db->prepare("UPDATE configuracion SET valor = ? WHERE clave = 'secuencia_caja_actual'");
                $stmt->execute([$secuencial]);
                
                $numero_caja = PREFIJO_CAJA . $fecha . str_pad($secuencial, LONGITUD_SECUENCIAL_CAJA, '0', STR_PAD_LEFT);
                $qr_code = $numero_caja;
                $codigo_verificacion = CODIGO_VERIFICACION_CAJAS;
                
                $stmt = $db->prepare("
                    INSERT INTO cajas (bodega_id, numero_caja, qr_code, codigo_verificacion, estado) 
                    VALUES (?, ?, ?, ?, 'abierta')
                ");
                $stmt->execute([$bodegaDestinoId, $numero_caja, $qr_code, $codigo_verificacion]);
                $cajaDestinoId = $db->lastInsertId();
            } else {
                $cajaDestinoId = $cajaDestino['id'];
            }
            
            // Agregar o actualizar producto en la caja destino
            $stmt = $db->prepare("
                SELECT cantidad FROM caja_productos 
                WHERE caja_id = ? AND producto_id = ?
            ");
            $stmt->execute([$cajaDestinoId, $productoId]);
            $existente = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$existente) {
                // Si no existe en caja_productos, crear con cantidad 0 (porque llegará como ingreso)
                $stmt = $db->prepare("
                    INSERT INTO caja_productos (caja_id, producto_id, cantidad, bodega_id) 
                    VALUES (?, ?, 0, ?)
                ");
                $stmt->execute([$cajaDestinoId, $productoId, $bodegaDestinoId]);
            }
            // NO modificamos la cantidad en caja_productos, solo registramos el ingreso
            
            // Registrar INGRESO en bodega destino
            $stmt = $db->prepare("
                INSERT INTO caja_ingresos 
                (caja_id, producto_id, cantidad, motivo, comentario, bodega_id)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $cajaDestinoId,
                $productoId,
                $cantidad,
                'TRANSFERENCIA ENTRADA: ' . $motivo,
                $comentario,
                $bodegaDestinoId
            ]);
        }
        
        $db->commit();
        
        echo json_encode(['success' => true, 'message' => 'Productos transferidos exitosamente']);
    } catch (Exception $e) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    // Acciones de cajas
    $controller = new CajaController();
    $controller->handleRequest();
}
