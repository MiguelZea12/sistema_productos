<?php
require_once __DIR__ . '/../../models/Producto.php';

$productos = (new Producto())->getAll();
?>

<!-- Header con botón -->
            <div class="flex justify-between items-center mb-4">
                <div>
                    <h2 class="text-xl" style="font-size: 1.5rem; font-weight: 700;">Productos</h2>
                    <p class="text-muted">Gestiona el inventario de productos</p>
                </div>
                <button class="btn btn-primary" onclick="showProductModal()">
                    <i class="fas fa-plus"></i>
                    Nuevo Producto
                </button>
            </div>
            
            <!-- Filtros de búsqueda -->
            <div class="card mb-3">
                <div class="flex gap-3 items-center">
                    <div class="input-group" style="flex: 1;">
                        <i class="fas fa-search" style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--gray-400); z-index: 1;"></i>
                        <input 
                            type="search" 
                            id="search-productos" 
                            class="form-control" 
                            placeholder="Buscar por código o nombre..."
                            style="padding-left: 2.5rem;"
                        >
                    </div>
                </div>
            </div>
            
            <!-- Tabla de productos -->
            <div class="card">
                <div class="table-container">
                    <table class="table" id="tabla-productos">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Nombre</th>
                                <th>Descripción</th>
                                <th>Fecha</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($productos)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted">
                                        <i class="fas fa-inbox" style="font-size: 3rem; opacity: 0.3; display: block; margin: 2rem 0;"></i>
                                        No hay productos registrados
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($productos as $p): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($p['codigo']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($p['nombre']); ?></td>
                                        <td><?php echo htmlspecialchars($p['descripcion']); ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($p['fecha_registro'])); ?></td>
                                        <td class="text-center">
                                            <button class="btn btn-sm btn-primary" onclick='editProduct(<?php echo json_encode($p); ?>)'>
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger" onclick="deleteProduct(<?php echo $p['id']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Paginación Productos -->
                <div id="pagination-productos" class="flex justify-between items-center" style="padding: 1rem; border-top: 1px solid var(--gray-200); display: none;">
                    <button id="prev-productos" class="btn btn-secondary btn-sm">
                        <i class="fas fa-chevron-left"></i> Anterior
                    </button>
                    <span id="page-info-productos" class="text-muted"></span>
                    <button id="next-productos" class="btn btn-secondary btn-sm">
                        Siguiente <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal de producto -->
    <div id="product-modal" style="display: none;"></div>

    <script>
        // Paginación de productos
        let allProductRows = [];
        let currentPageProduct = 1;
        const itemsPerPageProduct = 10;
        
        document.addEventListener('DOMContentLoaded', () => {
            const table = document.getElementById('tabla-productos');
            if (table) {
                const tbody = table.querySelector('tbody');
                allProductRows = Array.from(tbody.querySelectorAll('tr')).filter(row => row.cells.length > 1);
                
                if (allProductRows.length > itemsPerPageProduct) {
                    document.getElementById('pagination-productos').style.display = 'flex';
                    showProductPage(1);
                }
            }
            
            // Búsqueda en tiempo real
            const searchInput = document.getElementById('search-productos');
            if (searchInput) {
                searchInput.addEventListener('input', filterProducts);
            }
            
            // Eventos de paginación
            document.getElementById('prev-productos')?.addEventListener('click', () => {
                if (currentPageProduct > 1) {
                    showProductPage(currentPageProduct - 1);
                }
            });
            
            document.getElementById('next-productos')?.addEventListener('click', () => {
                const totalPages = Math.ceil(allProductRows.length / itemsPerPageProduct);
                if (currentPageProduct < totalPages) {
                    showProductPage(currentPageProduct + 1);
                }
            });
        });
        
        function showProductPage(page) {
            currentPageProduct = page;
            const start = (page - 1) * itemsPerPageProduct;
            const end = start + itemsPerPageProduct;
            const totalPages = Math.ceil(allProductRows.length / itemsPerPageProduct);
            
            allProductRows.forEach((row, index) => {
                row.style.display = (index >= start && index < end) ? '' : 'none';
            });
            
            document.getElementById('page-info-productos').textContent = `Página ${page} de ${totalPages}`;
            document.getElementById('prev-productos').disabled = page === 1;
            document.getElementById('next-productos').disabled = page === totalPages;
        }
        
        function filterProducts() {
            const searchTerm = document.getElementById('search-productos').value.toLowerCase();
            const paginationDiv = document.getElementById('pagination-productos');
            
            if (searchTerm) {
                allProductRows.forEach(row => {
                    const codigo = row.cells[0].textContent.toLowerCase();
                    const nombre = row.cells[1].textContent.toLowerCase();
                    row.style.display = (codigo.includes(searchTerm) || nombre.includes(searchTerm)) ? '' : 'none';
                });
                paginationDiv.style.display = 'none';
            } else {
                if (allProductRows.length > itemsPerPageProduct) {
                    paginationDiv.style.display = 'flex';
                    showProductPage(currentPageProduct);
                } else {
                    allProductRows.forEach(row => row.style.display = '');
                }
            }
        }
    </script>