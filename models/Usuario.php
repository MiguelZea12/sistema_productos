<?php
require_once __DIR__ . '/../config/database.php';

class Usuario {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Verificar credenciales de usuario
     */
    public function login($usuario, $password) {
        try {
            $stmt = $this->db->prepare("
                SELECT id, usuario, nombre, password, rol, activo 
                FROM usuarios 
                WHERE usuario = ? AND activo = 1
            ");
            $stmt->execute([$usuario]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && password_verify($password, $user['password'])) {
                // Actualizar último acceso
                $this->actualizarUltimoAcceso($user['id']);
                
                // Remover password del array antes de retornar
                unset($user['password']);
                return $user;
            }
            
            return false;
        } catch (PDOException $e) {
            error_log("Error en login: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Crear nuevo usuario
     */
    public function crear($datos) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO usuarios (usuario, nombre, password, rol, activo) 
                VALUES (?, ?, ?, ?, 1)
            ");
            
            $passwordHash = password_hash($datos['password'], PASSWORD_DEFAULT);
            
            $stmt->execute([
                $datos['usuario'],
                $datos['nombre'],
                $passwordHash,
                $datos['rol'] ?? 'usuario'
            ]);
            
            return $this->db->lastInsertId();
        } catch (PDOException $e) {
            error_log("Error al crear usuario: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtener todos los usuarios
     */
    public function obtenerTodos() {
        try {
            $stmt = $this->db->query("
                SELECT id, usuario, nombre, rol, activo, ultimo_acceso, fecha_creacion 
                FROM usuarios 
                ORDER BY nombre
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error al obtener usuarios: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtener usuario por ID
     */
    public function obtenerPorId($id) {
        try {
            $stmt = $this->db->prepare("
                SELECT id, usuario, nombre, rol, activo, ultimo_acceso, fecha_creacion 
                FROM usuarios 
                WHERE id = ?
            ");
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error al obtener usuario: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Actualizar usuario
     */
    public function actualizar($id, $datos) {
        try {
            $campos = [];
            $valores = [];
            
            if (isset($datos['nombre'])) {
                $campos[] = "nombre = ?";
                $valores[] = $datos['nombre'];
            }
            
            if (isset($datos['usuario'])) {
                $campos[] = "usuario = ?";
                $valores[] = $datos['usuario'];
            }
            
            if (isset($datos['rol'])) {
                $campos[] = "rol = ?";
                $valores[] = $datos['rol'];
            }
            
            if (isset($datos['password']) && !empty($datos['password'])) {
                $campos[] = "password = ?";
                $valores[] = password_hash($datos['password'], PASSWORD_DEFAULT);
            }
            
            if (isset($datos['activo'])) {
                $campos[] = "activo = ?";
                $valores[] = $datos['activo'];
            }
            
            if (empty($campos)) {
                return false;
            }
            
            $valores[] = $id;
            
            $sql = "UPDATE usuarios SET " . implode(', ', $campos) . " WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            
            return $stmt->execute($valores);
        } catch (PDOException $e) {
            error_log("Error al actualizar usuario: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Actualizar último acceso
     */
    private function actualizarUltimoAcceso($id) {
        try {
            $stmt = $this->db->prepare("UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?");
            $stmt->execute([$id]);
        } catch (PDOException $e) {
            error_log("Error al actualizar último acceso: " . $e->getMessage());
        }
    }
    
    /**
     * Cambiar contraseña
     */
    public function cambiarPassword($id, $passwordActual, $passwordNueva) {
        try {
            // Verificar password actual
            $stmt = $this->db->prepare("SELECT password FROM usuarios WHERE id = ?");
            $stmt->execute([$id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user || !password_verify($passwordActual, $user['password'])) {
                return false;
            }
            
            // Actualizar password
            $stmt = $this->db->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
            $passwordHash = password_hash($passwordNueva, PASSWORD_DEFAULT);
            
            return $stmt->execute([$passwordHash, $id]);
        } catch (PDOException $e) {
            error_log("Error al cambiar password: " . $e->getMessage());
            return false;
        }
    }
}
