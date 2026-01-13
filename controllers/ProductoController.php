<?php
require_once __DIR__ . '/../models/Producto.php';

class ProductoController {
    private $model;
    
    public function __construct() {
        $this->model = new Producto();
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
            
            case 'update':
                echo json_encode($this->update());
                break;
            
            case 'delete':
                echo json_encode($this->delete());
                break;
            
            case 'get_by_codigo':
                echo json_encode($this->getByCodigo());
                break;
            
            case 'buscar_productos':
                echo json_encode($this->buscarProductos());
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
        $data = [
            'codigo' => trim($_POST['codigo'] ?? ''),
            'nombre' => trim($_POST['nombre'] ?? ''),
            'descripcion' => trim($_POST['descripcion'] ?? '')
        ];
        
        // Validaciones
        if (empty($data['codigo']) || empty($data['nombre'])) {
            return [
                'success' => false,
                'message' => 'Código y nombre son obligatorios'
            ];
        }
        
        // Validar longitudes
        if (strlen($data['codigo']) > 70) {
            return [
                'success' => false,
                'message' => 'El código no puede exceder 70 caracteres'
            ];
        }
        
        if (strlen($data['nombre']) > 150) {
            return [
                'success' => false,
                'message' => 'El nombre no puede exceder 150 caracteres'
            ];
        }
        
        if (strlen($data['descripcion']) > 200) {
            return [
                'success' => false,
                'message' => 'La descripción no puede exceder 200 caracteres'
            ];
        }
        
        return $this->model->create($data);
    }
    
    private function update() {
        $id = intval($_POST['id'] ?? 0);
        
        if (!$id) {
            return [
                'success' => false,
                'message' => 'ID inválido'
            ];
        }
        
        $data = [
            'nombre' => trim($_POST['nombre'] ?? ''),
            'descripcion' => trim($_POST['descripcion'] ?? '')
        ];
        
        if (empty($data['nombre'])) {
            return [
                'success' => false,
                'message' => 'El nombre es obligatorio'
            ];
        }
        
        // Validar longitudes
        if (strlen($data['nombre']) > 150) {
            return [
                'success' => false,
                'message' => 'El nombre no puede exceder 150 caracteres'
            ];
        }
        
        if (strlen($data['descripcion']) > 200) {
            return [
                'success' => false,
                'message' => 'La descripción no puede exceder 200 caracteres'
            ];
        }
        
        return $this->model->update($id, $data);
    }
    
    private function delete() {
        $id = intval($_POST['id'] ?? 0);
        
        if (!$id) {
            return [
                'success' => false,
                'message' => 'ID inválido'
            ];
        }
        
        return $this->model->delete($id);
    }
    
    private function getByCodigo() {
        $codigo = trim($_POST['codigo'] ?? '');
        
        if (empty($codigo)) {
            return [
                'success' => false,
                'message' => 'Código requerido'
            ];
        }
        
        $producto = $this->model->getByCodigo($codigo);
        
        if ($producto) {
            return [
                'success' => true,
                'producto' => $producto
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Producto no encontrado'
        ];
    }
    
    private function buscarProductos() {
        $termino = trim($_POST['termino'] ?? '');
        
        if (empty($termino)) {
            return [
                'success' => false,
                'message' => 'Término de búsqueda requerido'
            ];
        }
        
        // Limitar longitud del término
        if (strlen($termino) > 100) {
            return [
                'success' => false,
                'message' => 'Término de búsqueda demasiado largo'
            ];
        }
        
        $productos = $this->model->buscar($termino);
        
        return [
            'success' => true,
            'productos' => $productos
        ];
    }
    
    public function index() {
        $productos = $this->model->getAll();
        require __DIR__ . '/../views/productos/index.php';
    }
}
