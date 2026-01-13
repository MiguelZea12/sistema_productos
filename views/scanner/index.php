<?php
$pageTitle = 'Escanear QR';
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
    <link rel="stylesheet" href="../../css/main.css">
</head>
<body>
    <?php include __DIR__ . '/../components/sidebar.php'; ?>
    
    <div class="main-layout">
        <?php include __DIR__ . '/../components/topbar.php'; ?>
        
        <div class="content-wrapper">
            <div class="grid">
                <!-- Scanner -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-camera"></i>
                            Escanear Código QR
                        </h3>
                    </div>
                    <div class="card-body">
                        <p class="text-muted mb-3">
                            Usa la cámara de tu dispositivo para escanear el código QR de una caja
                        </p>
                        
                        <!-- Video para scanner -->
                        <div class="qr-scanner-container" style="display: none;">
                            <video id="qr-video" playsinline></video>
                            <div class="scanner-overlay">
                                <div class="scanner-frame"></div>
                            </div>
                        </div>
                        
                        <!-- Botones -->
                        <div class="flex gap-3 mt-3">
                            <button id="start-scanner" class="btn btn-primary">
                                <i class="fas fa-camera"></i>
                                Iniciar Escáner
                            </button>
                            <button id="stop-scanner" class="btn btn-danger" disabled>
                                <i class="fas fa-stop"></i>
                                Detener
                            </button>
                        </div>
                        
                        <!-- Separador -->
                        <div style="position: relative; text-align: center; margin: 2rem 0;">
                            <hr style="border: none; border-top: 1px solid var(--gray-200);">
                            <span style="position: absolute; top: -12px; left: 50%; transform: translateX(-50%); background: white; padding: 0 1rem; color: var(--gray-500);">
                                o ingresa manualmente
                            </span>
                        </div>
                        
                        <!-- Input manual -->
                        <div class="form-group">
                            <label class="form-label">Código QR</label>
                            <div class="input-group">
                                <input 
                                    type="text" 
                                    id="manual-qr-input" 
                                    class="form-control" 
                                    placeholder="Escribe o pega el código QR"
                                >
                                <button class="btn btn-primary" onclick="searchManualQR()">
                                    <i class="fas fa-search"></i>
                                    Buscar
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Resultado del escaneo -->
            <div id="scan-result" style="display: none;"></div>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
    <script src="../../js/app.js"></script>
    <script src="../../js/scanner.js"></script>
    <script>
        async function searchManualQR() {
            const input = document.getElementById('manual-qr-input');
            const qrCode = input.value.trim();
            
            if (!qrCode) {
                Toast.show('Ingresa un código QR', 'warning');
                return;
            }
            
            await handleQRScan(qrCode);
        }
        
        // Permitir búsqueda con Enter
        document.getElementById('manual-qr-input')?.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                searchManualQR();
            }
        });
    </script>
</body>
</html>
