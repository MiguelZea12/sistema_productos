<?php
require_once __DIR__ . '/../models/Caja.php';
require_once __DIR__ . '/../models/Producto.php';

class CajaController {
    private $model;
    private $productoModel;
    
    public function __construct() {
        $this->model = new Caja();
        $this->productoModel = new Producto();
    }
    
    public function handleRequest() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }
        
        header('Content-Type: application/json');
        
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'create':
                echo json_encode($this->create());
                break;
            
            case 'add_product':
                echo json_encode($this->addProduct());
                break;
            
            case 'get_content':
                echo json_encode($this->getContent());
                break;
            
            case 'close':
                echo json_encode($this->close());
                break;
            
            case 'get_by_qr':
                echo json_encode($this->getByQR());
                break;
            
            default:
                echo json_encode([
                    'success' => false,
                    'message' => 'Acción no válida'
                ]);
        }
        
        exit;
    }
    
    private function create() {
        return $this->model->create();
    }
    
    private function addProduct() {
        $caja_id = intval($_POST['caja_id'] ?? 0);
        $producto_id = intval($_POST['producto_id'] ?? 0);
        $cantidad = intval($_POST['cantidad'] ?? 0);
        
        if (!$caja_id || !$producto_id || !$cantidad) {
            return [
                'success' => false,
                'message' => 'Datos incompletos'
            ];
        }
        
        if ($cantidad <= 0) {
            return [
                'success' => false,
                'message' => 'La cantidad debe ser mayor a 0'
            ];
        }
        
        return $this->model->agregarProducto($caja_id, $producto_id, $cantidad);
    }
    
    private function getContent() {
        $caja_id = intval($_POST['caja_id'] ?? 0);
        
        if (!$caja_id) {
            return [
                'success' => false,
                'message' => 'ID de caja inválido'
            ];
        }
        
        $productos = $this->model->getContenido($caja_id);
        
        return [
            'success' => true,
            'productos' => $productos
        ];
    }
    
    private function close() {
        $caja_id = intval($_POST['caja_id'] ?? 0);
        
        if (!$caja_id) {
            return [
                'success' => false,
                'message' => 'ID de caja inválido'
            ];
        }
        
        $result = $this->model->cerrar($caja_id);
        
        // Si se cerró correctamente, obtener el código de verificación
        if ($result['success']) {
            $caja = $this->model->getById($caja_id);
            if ($caja) {
                $result['codigo_verificacion'] = $caja['codigo_verificacion'];
            }
        }
        
        return $result;
    }
    
    private function getByQR() {
        $qr_code = trim($_POST['qr_code'] ?? '');
        
        if (empty($qr_code)) {
            return [
                'success' => false,
                'message' => 'Código QR requerido'
            ];
        }
        
        $caja = $this->model->getByQR($qr_code);
        
        if (!$caja) {
            return [
                'success' => false,
                'message' => 'Caja no encontrada'
            ];
        }
        
        $productos = $this->model->getContenido($caja['id']);
        
        return [
            'success' => true,
            'caja' => $caja,
            'productos' => $productos
        ];
    }
    
    public function index() {
        require __DIR__ . '/../views/empaquetado/index.php';
    }
    
    public function scanner() {
        require __DIR__ . '/../views/scanner/index.php';
    }
}
