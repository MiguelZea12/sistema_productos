<?php
session_start();
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/database.php';

// NO requerir autenticación para el scanner (acceso público por QR)
// requerirAuth();
// verificarInactividad();

// Verificar si hay un código QR en la URL
$qrCode = $_GET['qr'] ?? '';
$cajaInfo = null;
$productos = [];

if (!empty($qrCode)) {
    $db = Database::getInstance();
    
    // Obtener información de la caja
    $stmt = $db->prepare("SELECT * FROM cajas WHERE qr_code = ?");
    $stmt->execute([$qrCode]);
    $cajaInfo = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($cajaInfo) {
        // Obtener productos de la caja con stock real (empaquetado + ingresos - egresos)
        $stmt = $db->prepare("
            SELECT 
                p.id,
                p.codigo,
                p.nombre,
                p.descripcion,
                COALESCE(cp.cantidad, 0) + COALESCE(ingresos.total, 0) - COALESCE(egresos.total, 0) AS cantidad
            FROM caja_productos cp
            INNER JOIN productos p ON cp.producto_id = p.id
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
            WHERE cp.caja_id = ?
            HAVING cantidad > 0
        ");
        $stmt->execute([$cajaInfo['id']]);
        $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

$pageTitle = 'Verificar Caja';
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
    
    <style>
        .verification-container {
            max-width: 800px;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        
        .info-card {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 1.5rem;
        }
        
        .success-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: #10b981;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 600;
            margin-bottom: 1rem;
        }
        
        .error-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: #ef4444;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 600;
            margin-bottom: 1rem;
        }
        
        @media print {
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <?php if (empty($qrCode)): ?>
        <!-- Vista normal del sistema con sidebar -->
        <?php include __DIR__ . '/views/components/sidebar.php'; ?>
        
        <div class="main-layout">
            <?php include __DIR__ . '/views/components/topbar.php'; ?>
            
            <div class="content-wrapper">
                <div class="card text-center">
                    <div style="padding: 3rem;">
                        <i class="fas fa-qrcode" style="font-size: 4rem; color: var(--gray-300); margin-bottom: 1.5rem;"></i>
                        <h2 style="margin-bottom: 1rem;">Escanear QR</h2>
                        <p class="text-muted mb-4">Los usuarios pueden escanear el código QR de las cajas para ver su contenido</p>
                        <p class="text-muted text-sm">
                            <i class="fas fa-info-circle"></i>
                            Esta página se activa automáticamente cuando alguien escanea un QR
                        </p>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- Vista pública sin sidebar para cuando se escanea un QR -->
        <div class="verification-container">
            <?php if ($cajaInfo): ?>
                <div class="info-card">
                    <div class="success-badge">
                        <i class="fas fa-check-circle"></i>
                        Caja Verificada
                    </div>
                    
                    <h1 style="font-size: 2rem; margin: 1rem 0;">
                        <i class="fas fa-box"></i>
                        Caja <?php echo htmlspecialchars($cajaInfo['numero_caja']); ?>
                    </h1>
                    
                    <div class="grid grid-cols-2 gap-3 mb-4" style="margin-top: 1.5rem;">
                        <div>
                            <p class="text-muted text-sm">Estado</p>
                            <p>
                                <span class="badge <?php echo $cajaInfo['estado'] == 'cerrada' ? 'badge-success' : 'badge-warning'; ?>">
                                    <?php echo ucfirst($cajaInfo['estado']); ?>
                                </span>
                            </p>
                        </div>
                        <div>
                            <p class="text-muted text-sm">Fecha de Creación</p>
                            <p><?php echo date('d/m/Y H:i', strtotime($cajaInfo['fecha_creacion'])); ?></p>
                        </div>
                        <?php if ($cajaInfo['fecha_cierre']): ?>
                            <div>
                                <p class="text-muted text-sm">Fecha de Cierre</p>
                                <p><?php echo date('d/m/Y H:i', strtotime($cajaInfo['fecha_cierre'])); ?></p>
                            </div>
                        <?php endif; ?>
                        <div>
                            <p class="text-muted text-sm">Total de Productos</p>
                            <p><strong><?php echo count($productos); ?></strong></p>
                        </div>
                    </div>
                </div>
                
                <div class="info-card">
                    <h3 style="margin-bottom: 1rem;">
                        <i class="fas fa-cubes"></i>
                        Contenido de la Caja
                    </h3>
                    
                    <?php if (empty($productos)): ?>
                        <p class="text-muted">Esta caja está vacía</p>
                    <?php else: ?>
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Código</th>
                                        <th>Producto</th>
                                        <th style="text-align: center;">Cantidad</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($productos as $p): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($p['codigo']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($p['nombre']); ?></td>
                                            <td style="text-align: center;">
                                                <span class="badge badge-info">
                                                     <?php echo $p['cantidad']; ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="text-center no-print" style="display: flex; gap: 0.75rem; justify-content: center; align-items: center; flex-wrap: wrap;">
                    <?php if ($cajaInfo['verificada']): ?>
                        <div style="background: #10b981; color: white; padding: 0.75rem 1.25rem; border-radius: 8px; display: flex; align-items: center; gap: 0.5rem; font-size: 0.95rem;">
                            <i class="fas fa-check-circle"></i>
                            <div style="text-align: left;">
                                <strong>Caja ya verificada</strong>
                                <?php if ($cajaInfo['fecha_verificacion']): ?>
                                    <div style="font-size: 0.8rem; opacity: 0.9; margin-top: 0.25rem;">
                                        <?php echo date('d/m/Y H:i', strtotime($cajaInfo['fecha_verificacion'])); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <button onclick="showVerifyModal()" class="btn btn-success">
                            <i class="fas fa-check-double"></i>
                            Verificar
                        </button>
                    <?php endif; ?>
                    <button onclick="showEgresoModal()" class="btn btn-warning">
                        <i class="fas fa-minus-circle"></i>
                        Registrar Egreso
                    </button>
                    <button onclick="window.print()" class="btn btn-primary">
                        <i class="fas fa-print"></i>
                        Imprimir
                    </button>
                </div>
            <?php else: ?>
                <div class="info-card">
                    <div class="error-badge">
                        <i class="fas fa-times-circle"></i>
                        Código QR No Válido
                    </div>
                    
                    <h1 style="font-size: 2rem; margin: 1rem 0;">
                        <i class="fas fa-exclamation-triangle"></i>
                        Caja No Encontrada
                    </h1>
                    
                    <p class="text-muted">El código QR escaneado no corresponde a ninguna caja registrada en el sistema.</p>
                </div>
            <?php endif; ?>
            
            <div class="text-center no-print" style="margin-top: 2rem;">
                <p class="text-muted text-sm">
                    <i class="fas fa-shield-alt"></i>
                    Sistema de Control de Inventario - <?php echo date('Y'); ?>
                </p>
            </div>
        </div>
    <?php endif; ?>
    
    <script src="js/app.js"></script>
    <script>
        const productos = <?php echo json_encode($productos); ?>;
        
        function showVerifyModal() {
            let modalBody = `
                <div style="margin-bottom: 1.5rem;">
                    <label class="form-label">Código de Verificación</label>
                    <input type="text" id="codigo-verificacion" class="form-control" placeholder="Ingrese el código">
                </div>
                
                <h4 style="margin: 1.5rem 0 1rem;">Verificar Cantidades</h4>
                <p class="text-muted text-sm" style="margin-bottom: 1rem;">Ingresa la cantidad real encontrada en cada producto:</p>
                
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
                            <span class="badge badge-info">Esperado: ${p.cantidad}</span>
                        </div>
                        <div style="display: flex; gap: 0.5rem; align-items: center;">
                            <label style="margin: 0; min-width: 100px;">Cantidad real:</label>
                            <input type="number" id="cantidad-${index}" class="form-control" value="${p.cantidad}" min="0" style="max-width: 100px;" inputmode="numeric" pattern="[0-9]*">
                        </div>
                    </div>
                `;
            });
            
            modalBody += `</div>`;
            
            const modal = new Modal({
                title: '<i class="fas fa-check-double"></i> Verificar Caja',
                body: modalBody,
                confirmText: '<i class="fas fa-check"></i> Verificar',
                onConfirm: () => {
                    verificarCaja();
                }
            });
            
            // El código de verificación ahora permite texto
        }
        
        async function verificarCaja() {
            const codigo = document.getElementById('codigo-verificacion').value.trim();
            const codigoEsperado = '<?php echo $cajaInfo['codigo_verificacion'] ?? ''; ?>';
            
            // Validar que se haya ingresado un código
            if (!codigo) {
                Toast.show('❌ Debes ingresar el código de verificación', 'warning');
                return;
            }
            
            // Verificar código
            if (codigo !== codigoEsperado) {
                Toast.show('❌ Código de verificación incorrecto', 'error');
                return;
            }
            
            // Recopilar cantidades y detectar discrepancias
            const discrepancias = [];
            let todasCorrectas = true;
            
            productos.forEach((p, index) => {
                const cantidadReal = parseInt(document.getElementById(`cantidad-${index}`).value);
                if (cantidadReal !== parseInt(p.cantidad)) {
                    todasCorrectas = false;
                    discrepancias.push({
                        producto_id: p.id,
                        producto_nombre: p.nombre,
                        cantidad_esperada: parseInt(p.cantidad),
                        cantidad_reportada: cantidadReal
                    });
                }
            });
            
            // Enviar verificación con discrepancias
            const result = await API.post('ajax.php', {
                action: 'verificar_caja_completa',
                caja_id: <?php echo $cajaInfo['id'] ?? 0; ?>,
                discrepancias: JSON.stringify(discrepancias)
            });
            
            if (result.success) {
                if (todasCorrectas) {
                    Toast.show('✅ Caja verificada exitosamente - Todas las cantidades son correctas', 'success');
                } else {
                    Toast.show('⚠️ Caja verificada - Se encontraron ' + discrepancias.length + ' discrepancia(s)', 'warning');
                }
                setTimeout(() => {
                    location.reload();
                }, 2000);
            } else {
                Toast.show('❌ Error al verificar la caja: ' + (result.message || 'Error desconocido'), 'error');
            }
        }
        
        function showEgresoModal() {
            let modalBody = `
                <div style="margin-bottom: 1.5rem;">
                    <p class="text-muted text-sm" style="margin-bottom: 1rem;">
                        <i class="fas fa-info-circle"></i>
                        Selecciona los productos y la cantidad que deseas dar de baja de esta caja.
                    </p>
                </div>
                
                <div style="margin-bottom: 1rem;">
                    <label class="form-label">Motivo del Egreso</label>
                    <select id="motivo-egreso" class="form-control">
                        <option value="Venta">Venta</option>
                        <option value="Devolución">Devolución</option>
                        <option value="Merma">Merma</option>
                        <option value="Daño">Daño</option>
                        <option value="Otro">Otro</option>
                    </select>
                </div>
                
                <div style="margin-bottom: 1rem;">
                    <label class="form-label">Comentario (opcional)</label>
                    <textarea id="comentario-egreso" class="form-control" rows="3" placeholder="Agrega un comentario sobre este egreso..."></textarea>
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
                            <input type="number" id="egreso-${index}" class="form-control" value="0" min="0" max="${p.cantidad}" style="max-width: 100px;">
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
                onConfirm: () => {
                    registrarEgreso();
                }
            });
        }
        
        async function registrarEgreso() {
            const motivo = document.getElementById('motivo-egreso').value.trim();
            const comentario = document.getElementById('comentario-egreso').value.trim();
            const egresos = [];
            
            productos.forEach((p, index) => {
                const cantidad = parseInt(document.getElementById(`egreso-${index}`).value);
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
                caja_id: <?php echo $cajaInfo['id'] ?? 0; ?>,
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
