# Sistema de Gestión de Productos

Sistema completo de gestión de productos, inventario, bodegas y empaquetado.

## 🔐 Sistema de Login

El sistema ahora incluye autenticación completa:

### Credenciales por defecto

**Administrador:**
- Usuario: `admin`
- Contraseña: `admin123`

**Usuario regular:**
- Usuario: `usuario`
- Contraseña: `usuario123`

### Instalación

1. Ejecutar el script SQL para crear la tabla de usuarios:
```bash
mysql -u root -p sistema_productos < crear_usuarios.sql
```

2. Acceder al sistema:
```
http://localhost/sistema_productos/login.php
```

## 📁 Estructura de Archivos

```
sistema_productos/
│
├── config/                  # Configuraciones
│   ├── auth.php            # Funciones de autenticación
│   ├── config.php          # Configuración general
│   ├── database.php        # Conexión a BD
│   ├── constants.php       # Constantes
│   └── helpers.php         # Funciones auxiliares
│
├── controllers/            # Controladores
│   ├── CajaController.php
│   └── ProductoController.php
│
├── models/                 # Modelos
│   ├── Caja.php
│   ├── Producto.php
│   └── Usuario.php
│
├── views/                  # Vistas
│   ├── layouts/           # Layouts compartidos
│   │   └── main.php       # Layout principal
│   ├── components/        # Componentes reutilizables
│   │   ├── sidebar.php
│   │   └── topbar.php
│   ├── empaquetado/
│   │   └── index.php
│   ├── productos/
│   │   └── index.php
│   ├── scanner/
│   │   └── index.php
│   ├── bodegas/
│   ├── inventario/
│   ├── egresos/
│   ├── transferencias/
│   ├── reportes/
│   ├── historial/
│   └── kardex/
│
├── css/                    # Estilos CSS
├── js/                     # JavaScript
├── assets/                 # Recursos estáticos
│
├── login.php              # Página de login
├── logout.php             # Cerrar sesión
├── index.php              # Dashboard (Empaquetado)
├── productos.php          # Gestión de productos
├── bodegas.php            # Gestión de bodegas
├── inventario.php         # Inventario
├── egresos.php            # Egresos
├── transferencias.php     # Transferencias
├── reportes.php           # Reportes
├── historial.php          # Historial
├── kardex.php             # Kardex
├── scanner.php            # Scanner
├── etiqueta.php           # Etiquetas
└── ajax.php               # Peticiones AJAX
```

## 🔒 Seguridad

### Protección de Rutas

Todos los archivos principales están protegidos con autenticación:

```php
<?php
session_start();
require_once __DIR__ . '/config/auth.php';

// Requerir autenticación
requerirAuth();
verificarInactividad();
```

### Funciones de Autenticación

**`estaAutenticado()`** - Verifica si el usuario está autenticado

**`requerirAuth()`** - Redirige al login si no está autenticado

**`obtenerUsuarioActual()`** - Obtiene los datos del usuario actual

**`esAdmin()`** - Verifica si el usuario es administrador

**`tieneRol($rol)`** - Verifica si el usuario tiene un rol específico

**`iniciarSesion($usuario)`** - Inicia sesión para un usuario

**`cerrarSesion()`** - Cierra la sesión actual

**`verificarInactividad()`** - Verifica timeout de sesión (30 minutos)

## 🎨 Uso del Sistema de Vistas

### Renderizar una vista con layout:

```php
<?php
require_once __DIR__ . '/config/helpers.php';

renderView('productos/index', [
    'pageTitle' => 'Productos',
    'productos' => $productos,
    'extraJS' => ['js/productos.js']
]);
```

### Funciones Helper Disponibles:

- `e($texto)` - Escapar HTML
- `url($path)` - Generar URL
- `asset($path)` - URL de recursos
- `formatearFecha($fecha)` - Formatear fechas
- `formatearNumero($numero)` - Formatear números
- `formatearMoneda($monto)` - Formatear moneda
- `flash($key, $value)` - Mensajes flash
- `csrf_token()` - Token CSRF
- `csrf_field()` - Campo oculto CSRF

## 🚀 Características

- ✅ Sistema de login completo
- ✅ Gestión de sesiones
- ✅ Protección de rutas
- ✅ Control de acceso por roles
- ✅ Timeout de inactividad
- ✅ Estructura MVC organizada
- ✅ Helpers y utilidades
- ✅ Layout compartido
- ✅ Componentes reutilizables

## 📝 Notas de Migración

### Archivos Reorganizados:

Los archivos de vistas se han separado de la lógica:

**ANTES:**
```
productos.php (lógica + vista mezcladas)
```

**AHORA:**
```
productos.php (solo lógica/controlador)
views/productos/index.php (solo vista)
```

### Actualizar Referencias:

Si tienes enlaces o includes, actualiza las rutas:

```php
// Antes
include 'productos.php';

// Ahora
include __DIR__ . '/views/productos/index.php';
```

## 🔧 Configuración

### Variables de Entorno (.env)

```env
DB_HOST=localhost
DB_USER=root
DB_PASS=
DB_NAME=sistema_productos
SITE_URL=http://localhost/sistema_productos
SITE_NAME=Sistema de Gestión de Productos
TIMEZONE=America/Guayaquil
```

## 📱 Responsive

El sistema es completamente responsive y funciona en:
- Desktop
- Tablet
- Móvil

## 🛠️ Tecnologías

- PHP 7.4+
- MySQL 5.7+
- JavaScript (Vanilla)
- CSS3 (Variables CSS, Grid, Flexbox)
- Font Awesome 6
- Google Fonts (Inter)

## 📄 Licencia

Uso interno - Todos los derechos reservados © 2026
