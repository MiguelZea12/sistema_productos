<?php
session_start();
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/config.php';

// Requerir autenticación
requerirAuth();
verificarInactividad();

$numero = $_GET['numero'] ?? '';
$qr = $_GET['qr'] ?? '';
$cajaId = $_GET['caja_id'] ?? 0;

if (empty($numero) || empty($qr)) {
    die('Parámetros inválidos');
}

// Si se proporciona caja_id, obtener información adicional
$productos = [];
$totalItems = 0;
if ($cajaId > 0) {
    require_once __DIR__ . '/config/database.php';
    $db = Database::getInstance();
    
    $stmt = $db->prepare("
        SELECT 
            p.nombre,
            cp.cantidad
        FROM caja_productos cp
        INNER JOIN productos p ON cp.producto_id = p.id
        WHERE cp.caja_id = ?
    ");
    $stmt->execute([$cajaId]);
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($productos as $p) {
        $totalItems += $p['cantidad'];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Etiqueta - <?php echo htmlspecialchars($numero); ?></title>
    
    <!-- QR Code Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Courier New', monospace;
            background: #f5f5f5;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        
        .ticket-container {
            width: 58mm;
            background: white;
            padding: 10mm;
            border: 1px dashed #999;
        }
        
        .ticket-header {
            text-align: center;
            border-bottom: 2px dashed #000;
            padding-bottom: 5mm;
            margin-bottom: 5mm;
        }
        
        .ticket-header h1 {
            font-size: 16pt;
            margin-bottom: 2mm;
            font-weight: bold;
        }
        
        .ticket-header .numero {
            font-size: 10pt;
            font-weight: bold;
            word-break: break-all;
        }
        
        .ticket-header p {
            font-size: 8pt;
            color: #666;
            margin-top: 2mm;
        }
        
        .qr-section {
            text-align: center;
            margin: 5mm 0;
        }
        
        #qrcode {
            display: inline-block;
            padding: 3mm;
            border: 1px solid #000;
        }
        
        .info-section {
            font-size: 9pt;
            margin: 5mm 0;
        }
        
        .info-row {
            margin: 2mm 0;
            display: flex;
            justify-content: space-between;
        }
        
        .info-label {
            font-weight: bold;
        }
        
        .ticket-footer {
            text-align: center;
            border-top: 2px dashed #000;
            padding-top: 5mm;
            margin-top: 5mm;
            font-size: 8pt;
            color: #666;
        }
        
        .print-button {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 12px 24px;
            background: #4F46E5;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            box-shadow: 0 2px 8px rgba(79, 70, 229, 0.3);
        }
        
        .print-button:hover {
            background: #4338CA;
        }
        
        @media print {
            html, body {
                background: white;
                padding: 0;
                margin: 0;
                display: block;
                width: 58mm;
                height: auto;
            }
            
            .ticket-container {
                border: none;
                width: 58mm;
                padding: 5mm;
                margin: 0;
            }
            
            .print-button {
                display: none;
            }
            
            @page {
                size: 58mm auto;
                margin: 0mm;
            }
        }
    </style>
</head>
<body>
    <button class="print-button" onclick="window.print()">Imprimir</button>
    
    <div class="ticket-container">
        <div class="ticket-header">
            <h1>CAJA</h1>
            <div class="numero"><?php echo htmlspecialchars($numero); ?></div>
            <p>Sistema de Control de Inventario</p>
        </div>
        
        <div class="qr-section">
            <div id="qrcode"></div>
        </div>
        
        <div class="info-section">
            <div class="info-row">
                <span class="info-label">Fecha:</span>
                <span><?php echo date('d/m/Y H:i'); ?></span>
            </div>
        </div>
        
        <div class="ticket-footer">
            Escanea el código QR para verificar
        </div>
    </div>
    
    <script>
        // Generar QR Code
        const qrUrl = '<?php echo SITE_URL; ?>/scanner.php?qr=<?php echo htmlspecialchars($qr); ?>';
        
        const qrcode = new QRCode(document.getElementById('qrcode'), {
            text: qrUrl,
            width: 100,
            height: 100,
            colorDark: '#000000',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.H
        });
    </script>
</body>
</html>
