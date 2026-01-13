<?php
/**
 * Helpers para el manejo de vistas y utilidades
 */

/**
 * Renderizar una vista con un layout
 */
function renderView($viewPath, $data = [], $layout = 'main') {
    // Extraer datos como variables
    extract($data);
    
    // Capturar el contenido de la vista
    ob_start();
    $viewFile = __DIR__ . '/../views/' . $viewPath . '.php';
    if (file_exists($viewFile)) {
        include $viewFile;
    } else {
        echo "<div class='alert alert-danger'>Vista no encontrada: {$viewPath}</div>";
    }
    $content = ob_get_clean();
    
    // Renderizar con layout
    if ($layout) {
        $layoutFile = __DIR__ . '/../views/layouts/' . $layout . '.php';
        if (file_exists($layoutFile)) {
            include $layoutFile;
        } else {
            echo $content;
        }
    } else {
        echo $content;
    }
}

/**
 * Redirigir a una URL
 */
function redirect($url, $statusCode = 302) {
    header('Location: ' . $url, true, $statusCode);
    exit;
}

/**
 * Formatear fecha
 */
function formatearFecha($fecha, $formato = 'd/m/Y H:i') {
    if (!$fecha) return '-';
    return date($formato, strtotime($fecha));
}

/**
 * Formatear número
 */
function formatearNumero($numero, $decimales = 0) {
    return number_format($numero, $decimales, ',', '.');
}

/**
 * Formatear moneda
 */
function formatearMoneda($monto, $decimales = 2) {
    return '$' . number_format($monto, $decimales, ',', '.');
}

/**
 * Escapar HTML
 */
function e($texto) {
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Obtener URL base
 */
function url($path = '') {
    $baseUrl = rtrim(SITE_URL ?? '', '/');
    $path = ltrim($path, '/');
    return $baseUrl . '/' . $path;
}

/**
 * Obtener URL del asset
 */
function asset($path) {
    return url($path);
}

/**
 * Verificar si la ruta actual coincide
 */
function isCurrentPage($path) {
    $currentPath = $_SERVER['REQUEST_URI'];
    $scriptName = basename($_SERVER['SCRIPT_NAME']);
    return strpos($currentPath, $path) !== false || $scriptName === $path;
}

/**
 * Mostrar mensaje flash
 */
function flash($key, $value = null) {
    if ($value === null) {
        // Obtener y eliminar
        $value = $_SESSION['flash_' . $key] ?? null;
        unset($_SESSION['flash_' . $key]);
        return $value;
    }
    
    // Establecer
    $_SESSION['flash_' . $key] = $value;
}

/**
 * Generar token CSRF
 */
function csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verificar token CSRF
 */
function csrf_verify($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Campo oculto de CSRF
 */
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}
