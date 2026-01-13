<?php
// Cargar variables de entorno desde .env
function loadEnv($path) {
    if (!file_exists($path)) {
        throw new Exception(".env file not found at: $path");
    }
    
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // Ignorar comentarios
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        
        // Parsear línea
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            
            // Remover comillas si existen
            $value = trim($value, '"\'');
            
            // Definir constante si no existe
            if (!defined($key)) {
                define($key, $value);
            }
            
            // También agregar a $_ENV
            $_ENV[$key] = $value;
            putenv("$key=$value");
        }
    }
}

// Cargar .env desde la raíz del proyecto
$envPath = __DIR__ . '/../.env';
loadEnv($envPath);

// Configuración de la base de datos (ahora desde .env)
if (!defined('DB_HOST')) define('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost');
if (!defined('DB_USER')) define('DB_USER', $_ENV['DB_USER'] ?? 'root');
if (!defined('DB_PASS')) define('DB_PASS', $_ENV['DB_PASS'] ?? '');
if (!defined('DB_NAME')) define('DB_NAME', $_ENV['DB_NAME'] ?? 'sistema_productos');

// Configuración de la aplicación (desde .env)
if (!defined('SITE_URL')) define('SITE_URL', $_ENV['SITE_URL'] ?? 'http://localhost/sistema_productos');
if (!defined('SITE_NAME')) define('SITE_NAME', $_ENV['SITE_NAME'] ?? 'Sistema de Gestión de Productos');

// Zona horaria (desde .env)
date_default_timezone_set($_ENV['TIMEZONE'] ?? 'America/Guayaquil');

// Entorno de aplicación
if (!defined('APP_ENV')) define('APP_ENV', $_ENV['APP_ENV'] ?? 'development');

// Iniciar sesión
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
