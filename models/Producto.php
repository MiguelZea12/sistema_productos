<?php
require_once __DIR__ . '/../config/database.php';

class Producto {
    private $conn;
    
    public function __construct() {
        $this->conn = Database::getInstance();
    }
    
    public function getAll() {
        $stmt = $this->conn->query("
            SELECT * FROM productos 
            ORDER BY fecha_registro DESC
        ");
        
        return $stmt->fetchAll();
    }
    
    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM productos WHERE id = ?");
        $stmt->execute([$id]);
        
        return $stmt->fetch();
    }
    
    public function getByCodigo($codigo) {
        $stmt = $this->conn->prepare("SELECT * FROM productos WHERE codigo = ?");
        $stmt->execute([$codigo]);
        
        return $stmt->fetch();
    }
    
    public function buscar($termino) {
        // Buscar por código o nombre (LIKE en ambos campos)
        $stmt = $this->conn->prepare("
            SELECT * FROM productos 
            WHERE codigo LIKE ? OR nombre LIKE ?
            ORDER BY 
                CASE 
                    WHEN codigo = ? THEN 1
                    WHEN nombre = ? THEN 2
                    WHEN codigo LIKE ? THEN 3
                    WHEN nombre LIKE ? THEN 4
                    ELSE 5
                END,
                nombre ASC
            LIMIT 10
        ");
        
        $searchTerm = "%{$termino}%";
        $exactTerm = $termino;
        $startTerm = "{$termino}%";
        
        $stmt->execute([
            $searchTerm,  // codigo LIKE
            $searchTerm,  // nombre LIKE
            $exactTerm,   // codigo exacto (prioridad 1)
            $exactTerm,   // nombre exacto (prioridad 2)
            $startTerm,   // codigo empieza con (prioridad 3)
            $startTerm    // nombre empieza con (prioridad 4)
        ]);
        
        return $stmt->fetchAll();
    }
    
    public function create($data) {
        // Validar que el código no exista
        if ($this->getByCodigo($data['codigo'])) {
            return [
                'success' => false,
                'message' => 'El código ya existe'
            ];
        }
        
        $stmt = $this->conn->prepare("
            INSERT INTO productos (codigo, nombre, descripcion) 
            VALUES (?, ?, ?)
        ");
        
        if ($stmt->execute([
            $data['codigo'],
            $data['nombre'],
            $data['descripcion']
        ])) {
            return [
                'success' => true,
                'message' => 'Producto creado exitosamente',
                'id' => $this->conn->lastInsertId()
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Error al crear el producto'
        ];
    }
    
    public function update($id, $data) {
        $stmt = $this->conn->prepare("
            UPDATE productos 
            SET nombre = ?, descripcion = ? 
            WHERE id = ?
        ");
        
        if ($stmt->execute([
            $data['nombre'],
            $data['descripcion'],
            $id
        ])) {
            return [
                'success' => true,
                'message' => 'Producto actualizado exitosamente'
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Error al actualizar el producto'
        ];
    }
    
    public function delete($id) {
        // Verificar si el producto está en alguna caja
        $stmt = $this->conn->prepare("
            SELECT COUNT(*) as count 
            FROM caja_productos 
            WHERE producto_id = ?
        ");
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        
        if ($result['count'] > 0) {
            return [
                'success' => false,
                'message' => 'No se puede eliminar: el producto está en cajas'
            ];
        }
        
        $stmt = $this->conn->prepare("DELETE FROM productos WHERE id = ?");
        
        if ($stmt->execute([$id])) {
            return [
                'success' => true,
                'message' => 'Producto eliminado exitosamente'
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Error al eliminar el producto'
        ];
    }
    
    public function updateStock($id, $cantidad, $operacion = 'restar') {
        $producto = $this->getById($id);
        
        if (!$producto) {
            return [
                'success' => false,
                'message' => 'Producto no encontrado'
            ];
        }
        
        $nuevaCantidad = $operacion === 'restar' 
            ? $producto['cantidad'] - $cantidad 
            : $producto['cantidad'] + $cantidad;
        
        if ($nuevaCantidad < 0) {
            return [
                'success' => false,
                'message' => 'Stock insuficiente'
            ];
        }
        
        $stmt = $this->conn->prepare("UPDATE productos SET cantidad = ? WHERE id = ?");
        
        if ($stmt->execute([$nuevaCantidad, $id])) {
            return [
                'success' => true,
                'message' => 'Stock actualizado'
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Error al actualizar stock'
        ];
    }
}
