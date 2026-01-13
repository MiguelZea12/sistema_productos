<?php
// Cargar configuración para tener acceso a SITE_URL
require_once __DIR__ . '/config.php';

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Verificar si el usuario está autenticado
 */
function estaAutenticado() {
    return isset($_SESSION['usuario_id']) && !empty($_SESSION['usuario_id']);
}

/**
 * Obtener datos del usuario actual
 */
function obtenerUsuarioActual() {
    if (!estaAutenticado()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['usuario_id'] ?? null,
        'usuario' => $_SESSION['usuario'] ?? null,
        'nombre' => $_SESSION['nombre'] ?? null,
        'rol' => $_SESSION['rol'] ?? null
    ];
}

/**
 * Requerir autenticación - redirige al login si no está autenticado
 */
function requerirAuth() {
    if (!estaAutenticado()) {
        $loginUrl = rtrim(SITE_URL, '/') . '/login.php';
        header('Location: ' . $loginUrl);
        exit;
    }
}

/**
 * Verificar si el usuario tiene un rol específico
 */
function tieneRol($rol) {
    return estaAutenticado() && isset($_SESSION['rol']) && $_SESSION['rol'] === $rol;
}

/**
 * Verificar si el usuario es administrador
 */
function esAdmin() {
    return tieneRol('admin');
}

/**
 * Iniciar sesión de usuario
 */
function iniciarSesion($usuario) {
    $_SESSION['usuario_id'] = $usuario['id'];
    $_SESSION['usuario'] = $usuario['usuario'];
    $_SESSION['nombre'] = $usuario['nombre'];
    $_SESSION['rol'] = $usuario['rol'];
    $_SESSION['login_time'] = time();
    
    // Regenerar ID de sesión por seguridad
    session_regenerate_id(true);
}

/**
 * Cerrar sesión
 */
function cerrarSesion() {
    // Limpiar todas las variables de sesión
    $_SESSION = [];
    
    // Destruir la cookie de sesión si existe
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Destruir la sesión
    session_destroy();
}

/**
 * Verificar tiempo de inactividad (30 minutos)
 */
function verificarInactividad() {
    $tiempoInactividad = 1800; // 30 minutos
    
    if (isset($_SESSION['ultima_actividad'])) {
        $tiempoTranscurrido = time() - $_SESSION['ultima_actividad'];
        
        if ($tiempoTranscurrido > $tiempoInactividad) {
            cerrarSesion();
            $loginUrl = rtrim(SITE_URL, '/') . '/login.php?mensaje=sesion_expirada';
            header('Location: ' . $loginUrl);
            exit;
        }
    }
    
    $_SESSION['ultima_actividad'] = time();
}
