// ==================== PAGINACIÓN DE TABLAS KARDEX ====================

let currentPageMovimientos = 1;
let currentPageCajas = 1;
let currentPageProductos = 1;
const itemsPerPage = 10;

// ==================== PAGINACIÓN DE MOVIMIENTOS ====================

function paginarMovimientos() {
    const tbody = document.querySelector('#tabla-movimientos');
    if (!tbody) return;
    
    const rows = Array.from(tbody.querySelectorAll('tr'));
    const totalItems = rows.length;
    const totalPages = Math.ceil(totalItems / itemsPerPage);
    
    // Ocultar todas las filas
    rows.forEach((row, index) => {
        const startIndex = (currentPageMovimientos - 1) * itemsPerPage;
        const endIndex = startIndex + itemsPerPage;
        
        if (index >= startIndex && index < endIndex) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
    
    // Actualizar paginación
    renderPaginacion('paginacion-movimientos', currentPageMovimientos, totalPages, totalItems, 'Movimientos');
}

// ==================== PAGINACIÓN DE SALDO POR CAJA ====================

function paginarCajas() {
    const tbody = document.querySelector('#tabla-cajas');
    if (!tbody) return;
    
    const rows = Array.from(tbody.querySelectorAll('tr'));
    const totalItems = rows.length;
    const totalPages = Math.ceil(totalItems / itemsPerPage);
    
    // Ocultar todas las filas
    rows.forEach((row, index) => {
        const startIndex = (currentPageCajas - 1) * itemsPerPage;
        const endIndex = startIndex + itemsPerPage;
        
        if (index >= startIndex && index < endIndex) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
    
    // Actualizar paginación
    renderPaginacion('paginacion-cajas', currentPageCajas, totalPages, totalItems, 'Cajas');
}

// ==================== PAGINACIÓN DE KARDEX POR PRODUCTO ====================

function paginarProductos() {
    const tbody = document.querySelector('#tabla-productos');
    if (!tbody) return;
    
    const rows = Array.from(tbody.querySelectorAll('tr'));
    const totalItems = rows.length;
    const totalPages = Math.ceil(totalItems / itemsPerPage);
    
    // Ocultar todas las filas
    rows.forEach((row, index) => {
        const startIndex = (currentPageProductos - 1) * itemsPerPage;
        const endIndex = startIndex + itemsPerPage;
        
        if (index >= startIndex && index < endIndex) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
    
    // Actualizar paginación
    renderPaginacion('paginacion-productos', currentPageProductos, totalPages, totalItems, 'Productos');
}

// ==================== RENDER PAGINACIÓN ====================

function renderPaginacion(containerId, currentPage, totalPages, totalItems, tipo) {
    const container = document.getElementById(containerId);
    if (!container) return;
    
    if (totalPages <= 1) {
        container.style.display = 'none';
        return;
    }
    
    const startIndex = (currentPage - 1) * itemsPerPage + 1;
    const endIndex = Math.min(currentPage * itemsPerPage, totalItems);
    
    let html = `
        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #e5e7eb; flex-wrap: wrap; gap: 1rem;">
            <div class="text-muted text-sm">
                Mostrando ${startIndex} - ${endIndex} de ${totalItems} registros
            </div>
            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
    `;
    
    // Botón anterior
    if (currentPage > 1) {
        html += `
            <button onclick="cambiarPagina('${tipo}', -1)" class="btn btn-secondary btn-sm">
                <i class="fas fa-chevron-left"></i> Anterior
            </button>
        `;
    }
    
    // Números de página
    const rango = 2;
    const inicio = Math.max(1, currentPage - rango);
    const fin = Math.min(totalPages, currentPage + rango);
    
    if (inicio > 1) {
        html += `<button onclick="irAPagina('${tipo}', 1)" class="btn btn-secondary btn-sm">1</button>`;
        if (inicio > 2) html += '<span style="padding: 0.5rem;">...</span>';
    }
    
    for (let i = inicio; i <= fin; i++) {
        const activeClass = i === currentPage ? 'btn-primary' : 'btn-secondary';
        html += `<button onclick="irAPagina('${tipo}', ${i})" class="btn ${activeClass} btn-sm">${i}</button>`;
    }
    
    if (fin < totalPages) {
        if (fin < totalPages - 1) html += '<span style="padding: 0.5rem;">...</span>';
        html += `<button onclick="irAPagina('${tipo}', ${totalPages})" class="btn btn-secondary btn-sm">${totalPages}</button>`;
    }
    
    // Botón siguiente
    if (currentPage < totalPages) {
        html += `
            <button onclick="cambiarPagina('${tipo}', 1)" class="btn btn-secondary btn-sm">
                Siguiente <i class="fas fa-chevron-right"></i>
            </button>
        `;
    }
    
    html += `
            </div>
        </div>
    `;
    
    container.innerHTML = html;
    container.style.display = 'block';
}

// ==================== FUNCIONES DE NAVEGACIÓN ====================

function cambiarPagina(tipo, direction) {
    if (tipo === 'Movimientos') {
        const tbody = document.querySelector('#tabla-movimientos');
        const totalPages = Math.ceil(tbody.querySelectorAll('tr').length / itemsPerPage);
        const newPage = currentPageMovimientos + direction;
        if (newPage >= 1 && newPage <= totalPages) {
            currentPageMovimientos = newPage;
            paginarMovimientos();
            scrollToTop();
        }
    } else if (tipo === 'Cajas') {
        const tbody = document.querySelector('#tabla-cajas');
        const totalPages = Math.ceil(tbody.querySelectorAll('tr').length / itemsPerPage);
        const newPage = currentPageCajas + direction;
        if (newPage >= 1 && newPage <= totalPages) {
            currentPageCajas = newPage;
            paginarCajas();
            scrollToTop();
        }
    } else if (tipo === 'Productos') {
        const tbody = document.querySelector('#tabla-productos');
        const totalPages = Math.ceil(tbody.querySelectorAll('tr').length / itemsPerPage);
        const newPage = currentPageProductos + direction;
        if (newPage >= 1 && newPage <= totalPages) {
            currentPageProductos = newPage;
            paginarProductos();
            scrollToTop();
        }
    }
}

function irAPagina(tipo, page) {
    if (tipo === 'Movimientos') {
        currentPageMovimientos = page;
        paginarMovimientos();
        scrollToTop();
    } else if (tipo === 'Cajas') {
        currentPageCajas = page;
        paginarCajas();
        scrollToTop();
    } else if (tipo === 'Productos') {
        currentPageProductos = page;
        paginarProductos();
        scrollToTop();
    }
}

function scrollToTop() {
    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
}

// ==================== EXPORTAR EXCEL ====================

function exportarExcel() {
    const table = document.getElementById('tabla-movimientos');
    if (!table) {
        Toast.show('No hay datos para exportar', 'warning');
        return;
    }
    
    const rows = [];
    
    // Headers
    const headers = ['Fecha y Hora', 'Tipo', 'Caja', 'Producto', 'Código', 'Cantidad', 'Motivo'];
    rows.push(headers.join('\t'));
    
    // Data - todas las filas, no solo las visibles
    const tbody = document.getElementById('tabla-movimientos');
    if (!tbody) return;
    
    const trs = tbody.querySelectorAll('tr');
    
    trs.forEach(tr => {
        const tds = tr.querySelectorAll('td');
        if (tds.length === 0) return;
        
        const fecha = tds[0].textContent.trim();
        const tipo = tds[1].textContent.trim().replace(/\s+/g, ' ');
        const caja = tds[2].textContent.trim();
        
        // Extraer nombre y código del producto
        const productoCell = tds[3];
        const productoNombre = productoCell.querySelector('strong') ? productoCell.querySelector('strong').textContent.trim() : '';
        const productoCodigo = productoCell.querySelector('.text-muted') ? productoCell.querySelector('.text-muted').textContent.trim() : '';
        
        const cantidad = tds[4].textContent.trim();
        const motivo = tds[5].textContent.trim();
        
        rows.push([fecha, tipo, caja, productoNombre, productoCodigo, cantidad, motivo].join('\t'));
    });
    
    const csvContent = rows.join('\n');
    const blob = new Blob([csvContent], { type: 'text/tab-separated-values;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    
    link.setAttribute('href', url);
    link.setAttribute('download', 'kardex_movimientos_' + new Date().toISOString().split('T')[0] + '.xls');
    link.style.visibility = 'hidden';
    
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    
    if (typeof Toast !== 'undefined') {
        Toast.show('Exportado exitosamente', 'success');
    } else {
        alert('Exportado exitosamente');
    }
}

// ==================== INICIALIZACIÓN ====================

document.addEventListener('DOMContentLoaded', function() {
    console.log('Kardex.js cargado');
    
    // Detectar qué tabla está visible y aplicar paginación
    const tablaMovimientos = document.getElementById('tabla-movimientos');
    const tablaCajas = document.getElementById('tabla-cajas');
    const tablaProductos = document.getElementById('tabla-productos');
    
    console.log('Tabla Movimientos encontrada:', tablaMovimientos ? 'SÍ' : 'NO');
    console.log('Tabla Cajas encontrada:', tablaCajas ? 'SÍ' : 'NO');
    console.log('Tabla Productos encontrada:', tablaProductos ? 'SÍ' : 'NO');
    
    if (tablaMovimientos) {
        console.log('Aplicando paginación a movimientos...');
        paginarMovimientos();
    }
    
    if (tablaCajas) {
        console.log('Aplicando paginación a cajas...');
        paginarCajas();
    }
    
    if (tablaProductos) {
        console.log('Aplicando paginación a productos...');
        paginarProductos();
    }
});
