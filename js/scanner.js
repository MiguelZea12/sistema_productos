// ==================== QR SCANNER CON CÁMARA ====================

class QRScanner {
    constructor(videoElement, onScan) {
        this.video = videoElement;
        this.onScan = onScan;
        this.stream = null;
        this.isScanning = false;
        this.canvas = document.createElement('canvas');
        this.context = this.canvas.getContext('2d');
    }
    
    async start() {
        try {
            // Solicitar acceso a la cámara
            this.stream = await navigator.mediaDevices.getUserMedia({
                video: { 
                    facingMode: 'environment', // Cámara trasera en móviles
                    width: { ideal: 1280 },
                    height: { ideal: 720 }
                }
            });
            
            this.video.srcObject = this.stream;
            this.video.setAttribute('playsinline', true);
            this.video.play();
            
            this.isScanning = true;
            this.scan();
            
            return true;
        } catch (error) {
            console.error('Error al acceder a la cámara:', error);
            Toast.show('No se pudo acceder a la cámara. Verifica los permisos.', 'error');
            return false;
        }
    }
    
    stop() {
        this.isScanning = false;
        
        if (this.stream) {
            this.stream.getTracks().forEach(track => track.stop());
            this.stream = null;
        }
        
        if (this.video.srcObject) {
            this.video.srcObject = null;
        }
    }
    
    async scan() {
        if (!this.isScanning) return;
        
        if (this.video.readyState === this.video.HAVE_ENOUGH_DATA) {
            this.canvas.height = this.video.videoHeight;
            this.canvas.width = this.video.videoWidth;
            
            this.context.drawImage(
                this.video, 
                0, 0, 
                this.canvas.width, 
                this.canvas.height
            );
            
            const imageData = this.context.getImageData(
                0, 0, 
                this.canvas.width, 
                this.canvas.height
            );
            
            // Usar jsQR para detectar códigos QR
            const code = jsQR(imageData.data, imageData.width, imageData.height, {
                inversionAttempts: "dontInvert",
            });
            
            if (code) {
                this.onScan(code.data);
                return; // Detener escaneo después de detectar
            }
        }
        
        requestAnimationFrame(() => this.scan());
    }
}

// ==================== INICIALIZACIÓN ====================

let scanner = null;

function initScanner() {
    const videoElement = document.getElementById('qr-video');
    const startBtn = document.getElementById('start-scanner');
    const stopBtn = document.getElementById('stop-scanner');
    const manualInput = document.getElementById('manual-qr-input');
    
    if (!videoElement) return;
    
    startBtn?.addEventListener('click', async () => {
        if (!scanner) {
            scanner = new QRScanner(videoElement, (data) => {
                handleQRScan(data);
                scanner.stop();
                startBtn.disabled = false;
                stopBtn.disabled = true;
                videoElement.style.display = 'none';
            });
        }
        
        const success = await scanner.start();
        
        if (success) {
            startBtn.disabled = true;
            stopBtn.disabled = false;
            videoElement.style.display = 'block';
            manualInput.value = '';
        }
    });
    
    stopBtn?.addEventListener('click', () => {
        if (scanner) {
            scanner.stop();
            startBtn.disabled = false;
            stopBtn.disabled = true;
            videoElement.style.display = 'none';
        }
    });
}

async function handleQRScan(qrData) {
    Toast.show('QR detectado: ' + qrData, 'success');
    
    // Buscar la caja por el código QR
    const result = await API.post('ajax.php', {
        action: 'get_by_qr',
        qr_code: qrData
    });
    
    if (result.success) {
        displayCajaInfo(result.caja, result.productos);
    } else {
        Toast.show(result.message, 'error');
    }
}

function displayCajaInfo(caja, productos) {
    const resultDiv = document.getElementById('scan-result');
    if (!resultDiv) return;
    
    let estadoBadge = caja.estado === 'abierta' 
        ? '<span class="badge badge-success"><i class="fas fa-box-open"></i> Abierta</span>'
        : '<span class="badge badge-secondary"><i class="fas fa-box"></i> Cerrada</span>';
    
    let productosHTML = '';
    if (productos.length > 0) {
        productosHTML = `
            <div class="table-container mt-3">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Nombre</th>
                            <th>Cantidad</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${productos.map(p => `
                            <tr>
                                <td><strong>${p.codigo}</strong></td>
                                <td>${p.nombre}</td>
                                <td>${p.cantidad}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        `;
    } else {
        productosHTML = '<p class="text-muted mt-3">Esta caja no tiene productos</p>';
    }
    
    resultDiv.innerHTML = `
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-box"></i>
                    Información de la Caja
                </h3>
            </div>
            <div class="card-body">
                <div class="grid grid-cols-2 gap-3 mb-4">
                    <div>
                        <p class="text-muted text-sm">Número de Caja</p>
                        <p class="text-lg"><strong>${caja.numero_caja}</strong></p>
                    </div>
                    <div>
                        <p class="text-muted text-sm">Estado</p>
                        <p>${estadoBadge}</p>
                    </div>
                    <div>
                        <p class="text-muted text-sm">Fecha de Creación</p>
                        <p>${new Date(caja.fecha_creacion).toLocaleString('es-ES')}</p>
                    </div>
                    <div>
                        <p class="text-muted text-sm">Total de Productos</p>
                        <p class="text-lg"><strong>${productos.length}</strong></p>
                    </div>
                </div>
                
                <h4 class="mt-4 mb-2"><i class="fas fa-cubes"></i> Contenido</h4>
                ${productosHTML}
            </div>
        </div>
    `;
    
    resultDiv.style.display = 'block';
}

// Inicializar cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', initScanner);
