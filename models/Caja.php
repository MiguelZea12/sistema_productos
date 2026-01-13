<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';

class Caja {
    private $conn;
    
    public function __construct() {
        $this->conn = Database::getInstance();
    }
    
    public function create($bodega_id = 1) {
        // Generar número de caja con formato: CAJA-YYYYMMDDXXXXXXXX
        $fecha = date('Ymd');
        $secuencial = $this->getNextSecuencial($fecha);
        $numero_caja = PREFIJO_CAJA . $fecha . str_pad($secuencial, LONGITUD_SECUENCIAL_CAJA, '0', STR_PAD_LEFT);
        $qr_code = $numero_caja;
        $codigo_verificacion = CODIGO_VERIFICACION_CAJAS;
        
        $stmt = $this->conn->prepare("
            INSERT INTO cajas (bodega_id, numero_caja, qr_code, codigo_verificacion) 
            VALUES (?, ?, ?, ?)
        ");
        
        if ($stmt->execute([$bodega_id, $numero_caja, $qr_code, $codigo_verificacion])) {
            return [
                'success' => true,
                'caja_id' => $this->conn->lastInsertId(),
                'numero_caja' => $numero_caja,
                'qr_code' => $qr_code,
                'codigo_verificacion' => $codigo_verificacion
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Error al crear la caja'
        ];
    }
    
    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM cajas WHERE id = ?");
        $stmt->execute([$id]);
        
        return $stmt->fetch();
    }
    
    public function getByQR($qr_code) {
        $stmt = $this->conn->prepare("SELECT * FROM cajas WHERE qr_code = ?");
        $stmt->execute([$qr_code]);
        
        return $stmt->fetch();
    }
    
    public function agregarProducto($caja_id, $producto_id, $cantidad) {
        // Obtener bodega_id de la caja
        $bodega_id = 1; // default
        $caja = $this->getById($caja_id);
        if ($caja && isset($caja['bodega_id'])) {
            $bodega_id = $caja['bodega_id'];
        }
        
        // Agregar producto a la caja sin validar stock
        $stmt = $this->conn->prepare("
            INSERT INTO caja_productos (caja_id, producto_id, cantidad, bodega_id) 
            VALUES (?, ?, ?, ?)
        ");
        
        if ($stmt->execute([$caja_id, $producto_id, $cantidad, $bodega_id])) {
            return [
                'success' => true,
                'message' => 'Producto agregado a la caja'
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Error al agregar producto'
        ];
    }
    
    public function getContenido($caja_id) {
        $stmt = $this->conn->prepare("
            SELECT 
                p.id,
                p.codigo,
                p.nombre,
                p.descripcion,
                cp.cantidad
            FROM caja_productos cp
            JOIN productos p ON cp.producto_id = p.id
            WHERE cp.caja_id = ?
            ORDER BY cp.fecha_agregado DESC
        ");
        $stmt->execute([$caja_id]);
        
        return $stmt->fetchAll();
    }
    
    public function cerrar($caja_id) {
        $stmt = $this->conn->prepare("
            UPDATE cajas 
            SET estado = 'cerrada', fecha_cierre = NOW()
            WHERE id = ?
        ");
        
        if ($stmt->execute([$caja_id])) {
            return [
                'success' => true,
                'message' => 'Caja cerrada exitosamente'
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Error al cerrar la caja'
        ];
    }
    
    public function getAll($limit = 50) {
        $stmt = $this->conn->prepare("
            SELECT * FROM cajas 
            ORDER BY fecha_creacion DESC 
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        
        return $stmt->fetchAll();
    }
    
    private function getNextSecuencial($fecha) {
        // Obtener el secuencial de la tabla de configuración
        $stmt = $this->conn->prepare("
            SELECT valor FROM configuracion WHERE clave = 'secuencia_caja_actual'
        ");
        $stmt->execute();
        $config = $stmt->fetch();
        
        $secuencial = $config ? intval($config['valor']) + 1 : 1;
        
        // Actualizar la configuración
        $stmt = $this->conn->prepare("
            UPDATE configuracion SET valor = ? WHERE clave = 'secuencia_caja_actual'
        ");
        $stmt->execute([$secuencial]);
        
        return $secuencial;
    }
}
