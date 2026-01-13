<?php
session_start();
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/database.php';

// Requerir autenticación
requerirAuth();
verificarInactividad();

$pageTitle = 'Historial';

// Obtener historial de cajas cerradas
$db = Database::getInstance();
$stmt = $db->prepare("
    SELECT 
        c.id,
        c.numero_caja,
        c.qr_code,
        c.fecha_creacion,
        c.fecha_cierre,
        COUNT(cp.producto_id) as total_productos,
        SUM(cp.cantidad) as total_items
    FROM cajas c
    LEFT JOIN caja_productos cp ON c.id = cp.caja_id
    WHERE c.estado = 'cerrada'
    GROUP BY c.id
    ORDER BY c.fecha_cierre DESC
");
$stmt->execute();
$cajas = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
            <!-- Header -->
            <div class="card" style="background: linear-gradient(135deg, var(--primary) 0%, var(--primary-hover) 100%); color: white; border: none; margin-bottom: 2rem;">
                <div class="flex justify-between items-center">
                    <div>
                        <h1 style="margin: 0; font-size: 2rem;">
                            <i class="fas fa-history"></i>
                            Historial de Cajas
                        </h1>
                        <p style="margin: 0.5rem 0 0; opacity: 0.9;">Registro de cajas cerradas</p>
                    </div>
                    <div style="text-align: right;">
                        <div style="font-size: 2.5rem; font-weight: 700;"><?php echo count($cajas); ?></div>
                        <p style="margin: 0; opacity: 0.9;">Cajas cerradas</p>
                    </div>
                </div>
            </div>

            <!-- Filtros -->
            <div class="card mb-3">
                <div class="flex gap-3 items-center">
                    <div class="input-group" style="flex: 1;">
                        <i class="fas fa-search" style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--gray-400);"></i>
                        <input 
                            type="text" 
                            id="search" 
                            class="form-control" 
                            placeholder="Buscar por número de caja..."
                            style="padding-left: 2.5rem;"
                            onkeyup="filtrarTabla()"
                        >
                    </div>
                </div>
            </div>

            <!-- Tabla -->
            <div class="card">
                <div class="card-body">
                    <?php if (empty($cajas)): ?>
                        <div class="text-center" style="padding: 3rem;">
                            <i class="fas fa-inbox" style="font-size: 4rem; color: var(--gray-300); margin-bottom: 1rem;"></i>
                            <p class="text-muted">No hay cajas cerradas aún</p>
                        </div>
                    <?php else: ?>
                        <div class="table-container">
                            <table class="table" id="tabla-historial">
                                <thead>
                                    <tr>
                                        <th>Número</th>
                                        <th>Fecha Creación</th>
                                        <th>Fecha Cierre</th>
                                        <th>Productos</th>
                                        <th>Items</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($cajas as $caja): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($caja['numero_caja']); ?></strong>
                                            </td>
                                            <td>
                                                <i class="fas fa-calendar"></i>
                                                <?php echo date('d/m/Y H:i', strtotime($caja['fecha_creacion'])); ?>
                                            </td>
                                            <td>
                                                <i class="fas fa-check-circle" style="color: var(--success);"></i>
                                                <?php echo date('d/m/Y H:i', strtotime($caja['fecha_cierre'])); ?>
                                            </td>
                                            <td>
                                                <span class="badge badge-info">
                                                    <i class="fas fa-box"></i>
                                                    <?php echo $caja['total_productos']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge badge-success">
                                                    <i class="fas fa-cubes"></i>
                                                    <?php echo $caja['total_items']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <button 
                                                    onclick="verDetalles(<?php echo $caja['id']; ?>)"
                                                    class="btn btn-sm btn-primary"
                                                    title="Ver detalles"
                                                >
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button 
                                                    onclick="imprimirEtiqueta('<?php echo htmlspecialchars($caja['numero_caja']); ?>', '<?php echo htmlspecialchars($caja['qr_code']); ?>')"
                                                    class="btn btn-sm btn-success"
                                                    title="Reimprimir etiqueta"
                                                >
                                                    <i class="fas fa-print"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Detalles -->
    <div id="modal-detalles" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">
                    <i class="fas fa-box"></i>
                    Detalles de la Caja
                </h3>
                <button class="btn-close" onclick="cerrarModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body" id="contenido-modal">
                <!-- Se carga dinámicamente -->
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="js/app.js"></script>
    <script>
        function filtrarTabla() {
            const input = document.getElementById('search');
            const filter = input.value.toUpperCase();
            const table = document.getElementById('tabla-historial');
            const tr = table.getElementsByTagName('tr');

            for (let i = 1; i < tr.length; i++) {
                const td = tr[i].getElementsByTagName('td')[0];
                if (td) {
                    const txtValue = td.textContent || td.innerText;
                    if (txtValue.toUpperCase().indexOf(filter) > -1) {
                        tr[i].style.display = '';
                    } else {
                        tr[i].style.display = 'none';
                    }
                }
            }
        }

        async function verDetalles(cajaId) {
            const result = await API.post('ajax.php', {
                action: 'get_caja_details',
                caja_id: cajaId
            });

            if (result.success) {
                const caja = result.caja;
                const productos = result.productos;

                let html = `
                    <div class="grid grid-cols-2 gap-3 mb-4">
                        <div>
                            <p class="text-muted text-sm">Número de Caja</p>
                            <p class="text-lg"><strong>${caja.numero_caja}</strong></p>
                        </div>
                        <div>
                            <p class="text-muted text-sm">Estado</p>
                            <p><span class="badge badge-success">Cerrada</span></p>
                        </div>
                        <div>
                            <p class="text-muted text-sm">Fecha Creación</p>
                            <p>${new Date(caja.fecha_creacion).toLocaleString('es-ES')}</p>
                        </div>
                        <div>
                            <p class="text-muted text-sm">Fecha Cierre</p>
                            <p>${new Date(caja.fecha_cierre).toLocaleString('es-ES')}</p>
                        </div>
                    </div>

                    <h4 style="margin: 1.5rem 0 1rem;">
                        <i class="fas fa-cubes"></i>
                        Productos en esta caja
                    </h4>

                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Código</th>
                                    <th>Producto</th>
                                    <th>Cantidad</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${productos.map(p => `
                                    <tr>
                                        <td><strong>${p.codigo}</strong></td>
                                        <td>${p.nombre}</td>
                                        <td><span class="badge badge-info"><i class="fas fa-box"></i> ${p.cantidad}</span></td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                `;

                document.getElementById('contenido-modal').innerHTML = html;
                document.getElementById('modal-detalles').classList.add('show');
            } else {
                Toast.show('Error al cargar detalles', 'error');
            }
        }

        function cerrarModal() {
            document.getElementById('modal-detalles').classList.remove('show');
        }

        function imprimirEtiqueta(numero, qr) {
            window.open(`etiqueta.php?numero=${numero}&qr=${qr}`, '_blank');
        }

        // Cerrar modal al hacer clic fuera
        document.getElementById('modal-detalles').addEventListener('click', (e) => {
            if (e.target.id === 'modal-detalles') {
                cerrarModal();
            }
        });
    </script>
</body>
</html>
