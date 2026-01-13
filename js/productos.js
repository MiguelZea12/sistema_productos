// ==================== GESTIÓN DE PRODUCTOS ====================

let currentProduct = null;

function showProductModal(product = null) {
    currentProduct = product;
    const isEdit = product !== null;
    
    const modal = new Modal({
        title: isEdit ? '<i class="fas fa-edit"></i> Editar Producto' : '<i class="fas fa-plus"></i> Nuevo Producto',
        body: `
            <form id="product-form">
                <div class="form-group">
                    <label class="form-label">
                        Código del Producto *
                    </label>
                    <input 
                        type="text" 
                        class="form-control" 
                        name="codigo" 
                        value="${isEdit ? product.codigo : ''}"
                        ${isEdit ? 'readonly' : 'required'}
                        placeholder="Ej: PROD001"
                        maxlength="70"
                    >
                    <small class="text-muted">Máximo 70 caracteres</small>
                </div>
                
                <div class="form-group">
                    <label class="form-label">
                        Nombre del Producto *
                    </label>
                    <input 
                        type="text" 
                        class="form-control" 
                        name="nombre" 
                        value="${isEdit ? product.nombre : ''}"
                        required
                        placeholder="Nombre descriptivo"
                        maxlength="150"
                    >
                    <small class="text-muted">Máximo 150 caracteres</small>
                </div>
                
                <div class="form-group">
                    <label class="form-label">
                        Descripción
                    </label>
                    <textarea 
                        class="form-control" 
                        name="descripcion" 
                        rows="3"
                        placeholder="Descripción detallada (opcional)"
                        maxlength="200"
                    >${isEdit ? product.descripcion : ''}</textarea>
                    <small class="text-muted">Máximo 200 caracteres</small>
                </div>
            </form>
        `,
        confirmText: isEdit ? '<i class="fas fa-save"></i> Actualizar' : '<i class="fas fa-plus"></i> Crear',
        onConfirm: () => saveProduct()
    });
}

async function saveProduct() {
    const form = document.getElementById('product-form');
    
    if (!FormValidator.validate(form)) {
        Toast.show('Por favor completa todos los campos requeridos', 'warning');
        return;
    }
    
    const formData = new FormData(form);
    const data = {
        action: currentProduct ? 'update' : 'create',
        codigo: formData.get('codigo'),
        nombre: formData.get('nombre'),
        descripcion: formData.get('descripcion'),
        cantidad: formData.get('cantidad')
    };
    
    if (currentProduct) {
        data.id = currentProduct.id;
    }
    
    const result = await API.post('productos.php', data);
    
    if (result.success) {
        Toast.show(result.message, 'success');
        setTimeout(() => location.reload(), 1000);
    } else {
        Toast.show(result.message, 'error');
    }
}

function editProduct(product) {
    showProductModal(product);
}

function deleteProduct(id) {
    const confirmModal = new Modal({
        title: '<i class="fas fa-exclamation-triangle"></i> Confirmar Eliminación',
        body: `
            <p>¿Estás seguro de que deseas eliminar este producto?</p>
            <p class="text-muted text-sm mt-2">
                <i class="fas fa-info-circle"></i> 
                Esta acción no se puede deshacer.
            </p>
        `,
        confirmText: '<i class="fas fa-trash"></i> Eliminar',
        onConfirm: async () => {
            const result = await API.post('productos.php', {
                action: 'delete',
                id: id
            });
            
            if (result.success) {
                Toast.show(result.message, 'success');
                setTimeout(() => location.reload(), 1000);
            } else {
                Toast.show(result.message, 'error');
            }
        }
    });
}

// ==================== BÚSQUEDA EN TIEMPO REAL ====================

document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.querySelector('input[type="search"]');
    
    if (searchInput) {
        searchInput.addEventListener('input', (e) => {
            const searchTerm = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('.table tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });
    }
});
