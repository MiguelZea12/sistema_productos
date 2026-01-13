<!-- Estado: Sin caja -->
<div id="sin-caja">
    <div class="card text-center">
        <div style="padding: 3rem;">
            <i class="fas fa-box-open" style="font-size: 4rem; color: var(--gray-300); margin-bottom: 1.5rem;"></i>
            <h2 style="margin-bottom: 1rem;">No hay caja activa</h2>
            <p class="text-muted mb-4">Crea una nueva caja para comenzar a empaquetar productos</p>
            <button onclick="crearCaja()" class="btn btn-primary btn-lg">
                <i class="fas fa-plus"></i>
                Crear Nueva Caja
            </button>
        </div>
    </div>
</div>

<!-- Estado: Con caja activa -->
<div id="con-caja" style="display: none;">
    <!-- Info de la caja -->
    <div class="card card-caja-activa" style="background: linear-gradient(135deg, var(--primary) 0%, var(--primary-hover) 100%); color: white; border: none;">
        <div class="flex justify-between items-center flex-wrap-mobile gap-3">
            <div class="caja-info">
                <p class="text-sm" style="opacity: 0.9;">Caja Activa</p>
                <h2 id="numero-caja" class="caja-numero"></h2>
            </div>
            <div class="flex gap-2">
                <button onclick="guardarCaja()" class="btn btn-success btn-guardar-caja">
                    <i class="fas fa-save"></i>
                    <span class="btn-text">Guardar Caja</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Buscar producto -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-search"></i>
                Buscar Producto
            </h3>
        </div>
        <div class="card-body">
            <div style="position: relative;">
                <div class="search-input-wrapper">
                    <i class="fas fa-search search-icon"></i>
                    <input 
                        type="text" 
                        id="codigo-producto" 
                        class="form-control search-input" 
                        placeholder="Busca por código o nombre del producto..."
                        autofocus
                        autocomplete="off"
                    >
                </div>
                
                <!-- Lista de sugerencias -->
                <div id="sugerencias-productos" class="autocomplete-suggestions" style="display: none;">
                    <!-- Las sugerencias se generarán dinámicamente -->
                </div>
            </div>
        </div>
    </div>

    <!-- Producto encontrado -->
    <div id="producto-encontrado" style="display: none;">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title" id="producto-nombre"></h3>
            </div>
            <div class="card-body">
                <div class="grid grid-cols-2 gap-3 mb-4 producto-info-grid">
                    <div>
                        <p class="text-muted text-sm">Código</p>
                        <p id="producto-codigo" class="producto-dato"></p>
                    </div>
                    <div>
                        <p class="text-muted text-sm">Descripción</p>
                        <p id="producto-descripcion" class="producto-dato"></p>
                    </div>
                </div>
                <div class="flex gap-2 producto-agregar-wrapper">
                    <div style="flex: 1;">
                        <label class="form-label">Cantidad a empacar</label>
                        <input type="number" id="cantidad-empacar" class="form-control" value="1" min="1">
                    </div>
                    <div class="btn-agregar-container">
                        <button onclick="agregarACaja()" class="btn btn-success btn-agregar">
                            <i class="fas fa-plus"></i>
                            <span class="btn-text">Agregar a Caja</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Contenido de la caja -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-list"></i>
                Contenido de la Caja
            </h3>
        </div>
        <div class="card-body">
            <div id="lista-productos">
                <p class="text-muted text-center">
                    <i class="fas fa-inbox" style="font-size: 2rem; opacity: 0.3; display: block; margin: 1rem 0;"></i>
                    No hay productos en esta caja
                </p>
            </div>
        </div>
    </div>
</div>

<!-- Cajas Guardadas -->
<div id="seccion-cajas-guardadas">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-history"></i>
                Cajas Guardadas
            </h3>
        </div>
        <div class="card-body">
            <!-- Filtros -->
            <div class="grid grid-cols-2 gap-3 mb-4 filtros-cajas">
                <input 
                    type="text" 
                    id="search-cajas" 
                    class="form-control" 
                    placeholder="Buscar por número de caja..."
                    onkeyup="filtrarCajas()"
                >
                <select id="filter-estado" class="form-control" onchange="filtrarCajas()">
                    <option value="">Todos los estados</option>
                    <option value="abierta">Abierta</option>
                    <option value="cerrada">Cerrada</option>
                </select>
            </div>
            
            <div id="cajas-guardadas">
                <p class="text-muted text-center">Cargando...</p>
            </div>
            
            <!-- Paginación (generada por JS) -->
            <div id="pagination-cajas" style="display: none;"></div>
        </div>
    </div>
</div>
