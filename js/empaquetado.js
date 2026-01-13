let cajaActual = null;
let productoActual = null;
let currentPageCajas = 1;
let totalPagesCajas = 1;
let allCajas = [];
let cajasFiltradas = [];
const itemsPerPageCajas = 10;
let debounceTimer = null;
let sugerenciasProductos = [];

// ==================== AUTOCOMPLETADO CON DEBOUNCE ====================

function setupAutocomplete() {
    const input = document.getElementById('codigo-producto');
    const sugerenciasDiv = document.getElementById('sugerencias-productos');
    
    // Evento input con debounce
    input.addEventListener('input', function(e) {
        const valor = e.target.value.trim();
        
        // Limpiar timer anterior
        clearTimeout(debounceTimer);
        
        if (valor.length < 2) {
            ocultarSugerencias();
            return;
        }
        
        // Mostrar loading
        mostrarLoadingSugerencias();
        
        // Esperar 300ms antes de buscar
        debounceTimer = setTimeout(() => {
            buscarSugerencias(valor);
        }, 300);
    });
    
    // Enter para buscar
    input.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            ocultarSugerencias();
            buscarProducto();
        }
    });
    
    // Cerrar sugerencias al hacer clic fuera
    document.addEventListener('click', function(e) {
        if (!input.contains(e.target) && !sugerenciasDiv.contains(e.target)) {
            ocultarSugerencias();
        }
    });
}

async function buscarSugerencias(termino) {
    const result = await API.post('ajax.php', {
        action: 'buscar_productos',
        termino: termino
    });
    
    if (result.success && result.productos) {
        sugerenciasProductos = result.productos;
        mostrarSugerencias(result.productos, termino);
    } else {
        mostrarSugerenciasVacias();
    }
}

function mostrarLoadingSugerencias() {
    const sugerenciasDiv = document.getElementById('sugerencias-productos');
    sugerenciasDiv.innerHTML = `
        <div class="suggestion-loading">
            <i class="fas fa-spinner fa-spin"></i> Buscando...
        </div>
    `;
    sugerenciasDiv.style.display = 'block';
}

function mostrarSugerencias(productos, termino) {
    const sugerenciasDiv = document.getElementById('sugerencias-productos');
    
    if (productos.length === 0) {
        mostrarSugerenciasVacias();
        return;
    }
    
    const html = productos.map(p => {
        // Resaltar término de búsqueda
        const nombreHTML = resaltarTexto(p.nombre, termino);
        const codigoHTML = resaltarTexto(p.codigo, termino);
        const descripcionHTML = p.descripcion ? resaltarTexto(p.descripcion.substring(0, 60), termino) : '';
        
        return `
            <div class="suggestion-item" onclick="seleccionarSugerencia(${p.id})">
                <div class="suggestion-item-title">${nombreHTML}</div>
                <div class="suggestion-item-subtitle">
                    <strong>Código:</strong> ${codigoHTML}${descripcionHTML ? ' • ' + descripcionHTML : ''}
                </div>
            </div>
        `;
    }).join('');
    
    sugerenciasDiv.innerHTML = html;
    sugerenciasDiv.style.display = 'block';
}

function mostrarSugerenciasVacias() {
    const sugerenciasDiv = document.getElementById('sugerencias-productos');
    sugerenciasDiv.innerHTML = `
        <div class="suggestion-empty">
            <i class="fas fa-inbox"></i>
            No se encontraron productos
        </div>
    `;
    sugerenciasDiv.style.display = 'block';
}

function resaltarTexto(texto, termino) {
    if (!texto || !termino) return texto || '';
    
    const regex = new RegExp(`(${termino})`, 'gi');
    return texto.replace(regex, '<span class="suggestion-highlight">$1</span>');
}

function seleccionarSugerencia(productoId) {
    const producto = sugerenciasProductos.find(p => p.id === productoId);
    if (producto) {
        productoActual = producto;
        document.getElementById('producto-nombre').innerHTML = `<i class="fas fa-box"></i> ${producto.nombre}`;
        document.getElementById('producto-codigo').textContent = producto.codigo;
        document.getElementById('producto-descripcion').textContent = producto.descripcion || 'Sin descripción';
        document.getElementById('cantidad-empacar').value = 1;
        document.getElementById('producto-encontrado').style.display = 'block';
        document.getElementById('codigo-producto').value = '';
        ocultarSugerencias();
    }
}

function ocultarSugerencias() {
    document.getElementById('sugerencias-productos').style.display = 'none';
}

// ==================== FUNCIONES ORIGINALES ====================

async function crearCaja() {
    // Obtener bodegas disponibles
    const bodegasResult = await API.post('ajax.php', {
        action: 'obtener_bodegas'
    });
    
    if (!bodegasResult.success || !bodegasResult.bodegas) {
        Toast.show('Error al obtener bodegas', 'error');
        return;
    }
    
    let bodegasHtml = '';
    bodegasResult.bodegas.forEach(b => {
        bodegasHtml += `<option value="${b.id}">${b.nombre}</option>`;
    });
    
    const modalBody = `
        <div class="form-group">
            <label class="form-label">Seleccionar Bodega</label>
            <select id="bodega-caja" class="form-control">
                ${bodegasHtml}
            </select>
        </div>
        <p class="text-muted text-sm">
            <i class="fas fa-info-circle"></i>
            La caja será creada en la bodega seleccionada
        </p>
    `;
    
    new Modal({
        title: '<i class="fas fa-box"></i> Crear Nueva Caja',
        body: modalBody,
        confirmText: '<i class="fas fa-check"></i> Crear Caja',
        onConfirm: async () => {
            const bodegaId = document.getElementById('bodega-caja').value;
            
            // Obtener datos de la caja desde el servidor
            const result = await API.post('ajax.php', {
                action: 'generar_codigo_caja',
                bodega_id: bodegaId
            });
            
            if (!result.success) {
                Toast.show('Error al generar código de caja', 'error');
                return;
            }
            
            cajaActual = {
                numero_caja: result.numero_caja,
                qr_code: result.qr_code,
                codigo_verificacion: result.codigo_verificacion,
                bodega_id: bodegaId,
                productos: []
            };
            
            document.getElementById('sin-caja').style.display = 'none';
            document.getElementById('con-caja').style.display = 'block';
            document.getElementById('seccion-cajas-guardadas').style.display = 'none';
            document.getElementById('numero-caja').textContent = result.numero_caja;
            Toast.show('Caja preparada - Agrega productos y luego guárdala', 'info');
            actualizarContenidoCaja();
        }
    });
}

async function buscarProducto() {
    const codigo = document.getElementById('codigo-producto').value.trim();
    
    if (!codigo) {
        Toast.show('Ingresa un código de producto', 'warning');
        return;
    }

    const result = await API.post('ajax.php', {
        action: 'get_by_codigo',
        codigo: codigo
    });
    
    if (result.success) {
        productoActual = result.producto;
        document.getElementById('producto-nombre').innerHTML = `<i class="fas fa-box"></i> ${result.producto.nombre}`;
        document.getElementById('producto-codigo').textContent = result.producto.codigo;
        document.getElementById('producto-descripcion').textContent = result.producto.descripcion || 'Sin descripción';
        document.getElementById('cantidad-empacar').value = 1;
        document.getElementById('producto-encontrado').style.display = 'block';
        document.getElementById('codigo-producto').value = '';
    } else {
        Toast.show('Producto no encontrado', 'error');
        document.getElementById('producto-encontrado').style.display = 'none';
    }
}

async function agregarACaja() {
    const cantidad = parseInt(document.getElementById('cantidad-empacar').value);
    
    if (!cantidad || cantidad < 1) {
        Toast.show('Ingresa una cantidad válida', 'warning');
        return;
    }

    // Agregar producto al array local
    if (!cajaActual.productos) {
        cajaActual.productos = [];
    }
    
    // Verificar si el producto ya existe en la caja
    const existente = cajaActual.productos.find(p => p.id === productoActual.id);
    if (existente) {
        existente.cantidad += cantidad;
    } else {
        cajaActual.productos.push({
            id: productoActual.id,
            codigo: productoActual.codigo,
            nombre: productoActual.nombre,
            descripcion: productoActual.descripcion,
            cantidad: cantidad
        });
    }
    
    Toast.show('Producto agregado a la caja', 'success');
    document.getElementById('producto-encontrado').style.display = 'none';
    document.getElementById('cantidad-empacar').value = 1;
    actualizarContenidoCaja();
    actualizarBotonGuardar();
}

async function actualizarContenidoCaja() {
    const lista = document.getElementById('lista-productos');
    
    if (!cajaActual || !cajaActual.productos || cajaActual.productos.length === 0) {
        lista.innerHTML = `
            <p class="text-muted text-center">
                <i class="fas fa-inbox" style="font-size: 2rem; opacity: 0.3; display: block; margin: 1rem 0;"></i>
                No hay productos en esta caja
            </p>
        `;
    } else {
        lista.innerHTML = `
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Nombre</th>
                            <th>Cantidad</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${cajaActual.productos.map(p => `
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
    }
    
    // Actualizar estado del botón guardar después de actualizar contenido
    actualizarBotonGuardar();
}

function actualizarBotonGuardar() {
    const table = document.querySelector('#lista-productos table');
    const btnGuardar = document.querySelector('button[onclick="guardarCaja()"]');
    
    if (btnGuardar) {
        if (table && table.querySelector('tbody tr')) {
            btnGuardar.disabled = false;
            btnGuardar.style.opacity = '1';
            btnGuardar.style.cursor = 'pointer';
        } else {
            btnGuardar.disabled = true;
            btnGuardar.style.opacity = '0.5';
            btnGuardar.style.cursor = 'not-allowed';
        }
    }
}

async function guardarCaja() {
    if (!cajaActual) {
        Toast.show('No hay caja activa', 'error');
        return;
    }
    
    // Verificar que haya productos
    if (!cajaActual.productos || cajaActual.productos.length === 0) {
        Toast.show('No puedes guardar una caja vacía. Agrega al menos un producto', 'warning');
        return;
    }
    
    // Ahora sí crear la caja en la BD con todos sus productos
    const result = await API.post('ajax.php', {
        action: 'crear_y_cerrar_caja',
        numero_caja: cajaActual.numero_caja,
        qr_code: cajaActual.qr_code,
        codigo_verificacion: cajaActual.codigo_verificacion,
        bodega_id: cajaActual.bodega_id || 1,
        productos: JSON.stringify(cajaActual.productos)
    });
    
    if (result.success) {
        const codigoVerificacion = cajaActual.codigo_verificacion;
        
        // Mostrar modal con código de verificación
        const modalBody = `
            <div style="text-align: center; padding: 1rem;">
                <i class="fas fa-check-circle" style="font-size: 4rem; color: var(--success); margin-bottom: 1rem;"></i>
                <h3 style="margin-bottom: 1rem;">¡Caja Guardada Exitosamente!</h3>
                
                <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px; margin: 1.5rem 0;">
                    <p style="margin-bottom: 0.5rem; color: #666;">Código de Verificación</p>
                    <p style="font-size: 2rem; font-weight: bold; font-family: 'Courier New', monospace; margin: 0; color: var(--primary); word-break: break-all;">
                        ${codigoVerificacion}
                    </p>
                    <button onclick="copyToClipboard('${codigoVerificacion}')" class="btn btn-sm btn-secondary" style="margin-top: 1rem;">
                        <i class="fas fa-copy"></i>
                        Copiar Código
                    </button>
                </div>
                
                <p class="text-muted text-sm">
                    <i class="fas fa-info-circle"></i>
                    Guarda este código para verificar la caja
                </p>
                
                <div style="display: flex; gap: 0.5rem; margin-top: 1rem;">
                    <button onclick="generarEtiquetaGuardada('${cajaActual.numero_caja}', '${cajaActual.qr_code}', ${result.caja_id}); limpiarCaja();" class="btn btn-success btn-lg" style="flex: 1;">
                        <i class="fas fa-print"></i>
                        Generar Etiqueta
                    </button>
                    <button onclick="limpiarCaja();" class="btn btn-secondary btn-lg" style="flex: 1;">
                        <i class="fas fa-times"></i>
                        Cerrar
                    </button>
                </div>
            </div>
        `;
        
        const modalOverlay = document.createElement('div');
        modalOverlay.className = 'modal-overlay';
        modalOverlay.innerHTML = `
            <div class="modal">
                <div class="modal-header">
                    <h3 class="modal-title">Caja Guardada</h3>
                    <button class="btn btn-icon btn-secondary" onclick="limpiarCaja()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="modal-body">
                    ${modalBody}
                </div>
            </div>
        `;
        document.body.appendChild(modalOverlay);
    } else {
        Toast.show(result.message || 'Error al guardar la caja', 'error');
    }
}

function generarEtiquetaGuardada(numero, qr, cajaId) {
    window.open(
        `etiqueta.php?caja_id=${cajaId}&numero=${numero}&qr=${qr}`,
        '_blank'
    );
}

function limpiarCaja() {
    // Limpiar variables
    cajaActual = null;
    productoActual = null;
    
    // Cerrar modal si existe
    const modal = document.querySelector('.modal-overlay');
    if (modal) {
        modal.remove();
    }
    
    // Limpiar campos
    document.getElementById('codigo-producto').value = '';
    document.getElementById('producto-encontrado').style.display = 'none';
    document.getElementById('cantidad-empacar').value = 1;
    
    // Limpiar contenido de la caja
    document.getElementById('lista-productos').innerHTML = `
        <p class="text-muted text-center">
            <i class="fas fa-inbox" style="font-size: 2rem; opacity: 0.3; display: block; margin: 1rem 0;"></i>
            No hay productos en esta caja
        </p>
    `;
    
    // Mostrar estado inicial
    document.getElementById('sin-caja').style.display = 'block';
    document.getElementById('con-caja').style.display = 'none';
    document.getElementById('seccion-cajas-guardadas').style.display = 'block';
    
    // Recargar cajas guardadas
    cargarCajasGuardadas();
    
    Toast.show('Listo para crear una nueva caja', 'success');
}

function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        Toast.show('Código copiado al portapapeles', 'success');
    }).catch(() => {
        // Fallback para navegadores antiguos
        const textarea = document.createElement('textarea');
        textarea.value = text;
        document.body.appendChild(textarea);
        textarea.select();
        document.execCommand('copy');
        document.body.removeChild(textarea);
        Toast.show('Código copiado', 'success');
    });
}

async function cargarCajasGuardadas() {
    const result = await API.post('ajax.php', {
        action: 'get_all_cajas'
    });
    
    if (result.success && result.cajas) {
        allCajas = result.cajas;
        filtrarCajas();
    } else {
        document.getElementById('cajas-guardadas').innerHTML = '<p class="text-muted text-center">No hay cajas guardadas</p>';
    }
}

function filtrarCajas() {
    const searchTerm = document.getElementById('search-cajas').value.toLowerCase();
    const estadoFilter = document.getElementById('filter-estado').value;
    
    cajasFiltradas = allCajas.filter(caja => {
        const matchSearch = caja.numero_caja.toLowerCase().includes(searchTerm);
        const matchEstado = !estadoFilter || caja.estado === estadoFilter;
        return matchSearch && matchEstado;
    });
    
    currentPageCajas = 1;
    totalPagesCajas = Math.ceil(cajasFiltradas.length / itemsPerPageCajas);
    mostrarCajas();
}

function mostrarCajas() {
    const container = document.getElementById('cajas-guardadas');
    const startIndex = (currentPageCajas - 1) * itemsPerPageCajas;
    const endIndex = startIndex + itemsPerPageCajas;
    const cajasPage = cajasFiltradas.slice(startIndex, endIndex);
    
    if (cajasPage.length > 0) {
        container.innerHTML = `
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Número</th>
                            <th>Estado</th>
                            <th>Fecha Creación</th>
                            <th>Fecha Cierre</th>
                            <th>Productos</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${cajasPage.map(caja => `
                            <tr>
                                <td><strong>${caja.numero_caja}</strong></td>
                                <td>
                                    <span class="badge ${caja.estado === 'cerrada' ? 'badge-success' : 'badge-warning'}">
                                        ${caja.estado === 'cerrada' ? '<i class="fas fa-check"></i>' : '<i class="fas fa-box-open"></i>'}
                                        ${caja.estado.charAt(0).toUpperCase() + caja.estado.slice(1)}
                                    </span>
                                </td>
                                <td>${new Date(caja.fecha_creacion).toLocaleString('es-ES')}</td>
                                <td>${caja.fecha_cierre ? new Date(caja.fecha_cierre).toLocaleString('es-ES') : '-'}</td>
                                <td><span class="badge badge-info"><i class="fas fa-box"></i> ${caja.total_productos}</span></td>
                                <td>
                                    ${caja.estado === 'cerrada' ? `
                                        <button onclick="window.open('etiqueta.php?caja_id=${caja.id}&numero=${caja.numero_caja}&qr=${caja.qr_code}', '_blank')" class="btn btn-sm btn-success" title="Reimprimir etiqueta">
                                            <i class="fas fa-print"></i>
                                        </button>
                                    ` : ''}
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        `;
    } else {
        container.innerHTML = '<p class="text-muted text-center">No se encontraron cajas</p>';
    }
    
    // Actualizar paginación
    const paginationDiv = document.getElementById('pagination-cajas');
    const displayStart = startIndex + 1;
    const displayEnd = Math.min(endIndex, cajasFiltradas.length);
    
    if (totalPagesCajas > 1) {
        let paginationHTML = `
            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #e5e7eb;">
                <div class="text-muted text-sm">
                    Mostrando ${displayStart} - ${displayEnd} de ${cajasFiltradas.length} registros
                </div>
                <div style="display: flex; gap: 0.5rem;">
        `;
        
        // Botón anterior
        if (currentPageCajas > 1) {
            paginationHTML += `
                <button onclick="cambiarPaginaCajas(-1)" class="btn btn-secondary btn-sm">
                    <i class="fas fa-chevron-left"></i> Anterior
                </button>
            `;
        }
        
        // Números de página
        const rango = 2;
        const inicio = Math.max(1, currentPageCajas - rango);
        const fin = Math.min(totalPagesCajas, currentPageCajas + rango);
        
        if (inicio > 1) {
            paginationHTML += `<button onclick="currentPageCajas = 1; mostrarCajas();" class="btn btn-secondary btn-sm">1</button>`;
            if (inicio > 2) paginationHTML += '<span style="padding: 0.5rem;">...</span>';
        }
        
        for (let i = inicio; i <= fin; i++) {
            const activeClass = i === currentPageCajas ? 'btn-primary' : 'btn-secondary';
            paginationHTML += `<button onclick="currentPageCajas = ${i}; mostrarCajas();" class="btn ${activeClass} btn-sm">${i}</button>`;
        }
        
        if (fin < totalPagesCajas) {
            if (fin < totalPagesCajas - 1) paginationHTML += '<span style="padding: 0.5rem;">...</span>';
            paginationHTML += `<button onclick="currentPageCajas = ${totalPagesCajas}; mostrarCajas();" class="btn btn-secondary btn-sm">${totalPagesCajas}</button>`;
        }
        
        // Botón siguiente
        if (currentPageCajas < totalPagesCajas) {
            paginationHTML += `
                <button onclick="cambiarPaginaCajas(1)" class="btn btn-secondary btn-sm">
                    Siguiente <i class="fas fa-chevron-right"></i>
                </button>
            `;
        }
        
        paginationHTML += `
                </div>
            </div>
        `;
        
        paginationDiv.innerHTML = paginationHTML;
        paginationDiv.style.display = 'block';
    } else {
        paginationDiv.style.display = 'none';
    }
}

function cambiarPaginaCajas(direction) {
    const newPage = currentPageCajas + direction;
    if (newPage >= 1 && newPage <= totalPagesCajas) {
        currentPageCajas = newPage;
        mostrarCajas();
    }
}

// Event listeners
document.addEventListener('DOMContentLoaded', function() {
    // Inicializar autocompletado
    setupAutocomplete();
    
    // Cargar cajas al iniciar
    cargarCajasGuardadas();
});
