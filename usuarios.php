<?php
session_start();
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/Usuario.php';

// Requerir autenticación y rol de administrador
requerirAuth();
verificarInactividad();

if (!esAdmin()) {
    header('Location: index.php');
    exit;
}

$pageTitle = 'Gestión de Usuarios';
$usuarioModel = new Usuario();

// Manejar acciones
$mensaje = '';
$tipoMensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    
    switch ($accion) {
        case 'crear':
            $datos = [
                'usuario' => $_POST['usuario'] ?? '',
                'nombre' => $_POST['nombre'] ?? '',
                'password' => $_POST['password'] ?? '',
                'rol' => $_POST['rol'] ?? 'usuario'
            ];
            
            if ($usuarioModel->crear($datos)) {
                $mensaje = 'Usuario creado correctamente';
                $tipoMensaje = 'success';
            } else {
                $mensaje = 'Error al crear usuario';
                $tipoMensaje = 'error';
            }
            break;
            
        case 'actualizar':
            $id = intval($_POST['id']);
            $datos = [
                'nombre' => $_POST['nombre'] ?? '',
                'usuario' => $_POST['usuario'] ?? '',
                'rol' => $_POST['rol'] ?? 'usuario',
                'activo' => isset($_POST['activo']) ? 1 : 0
            ];
            
            if (!empty($_POST['password'])) {
                $datos['password'] = $_POST['password'];
            }
            
            if ($usuarioModel->actualizar($id, $datos)) {
                $mensaje = 'Usuario actualizado correctamente';
                $tipoMensaje = 'success';
            } else {
                $mensaje = 'Error al actualizar usuario';
                $tipoMensaje = 'error';
            }
            break;
    }
}

// Obtener todos los usuarios
$usuarios = $usuarioModel->obtenerTodos();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="css/base.css">
    <link rel="stylesheet" href="css/layout.css">
    <link rel="stylesheet" href="css/components.css">
    <link rel="stylesheet" href="css/tables.css">
    <link rel="stylesheet" href="css/forms.css">
    <link rel="stylesheet" href="css/modals.css">
    <link rel="stylesheet" href="css/alerts.css">
    <link rel="stylesheet" href="css/utilities.css">
</head>
<body>
    <?php include __DIR__ . '/views/components/sidebar.php'; ?>
    
    <div class="main-layout">
        <?php include __DIR__ . '/views/components/topbar.php'; ?>
        
        <div class="content-wrapper">
            <div class="page-header">
                <div>
                    <h1><i class="fas fa-users"></i> <?php echo $pageTitle; ?></h1>
                    <p class="text-muted">Administra los usuarios del sistema</p>
                </div>
                <button onclick="mostrarModalNuevoUsuario()" class="btn btn-primary">
                    <i class="fas fa-user-plus"></i> Nuevo Usuario
                </button>
            </div>

            <?php if ($mensaje): ?>
                <div class="alert alert-<?php echo $tipoMensaje; ?>" style="margin-bottom: 1.5rem;">
                    <?php echo htmlspecialchars($mensaje); ?>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <h3>Usuarios Registrados</h3>
                </div>
                <div class="card-body" style="padding: 0;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Usuario</th>
                                <th>Nombre</th>
                                <th>Rol</th>
                                <th>Estado</th>
                                <th>Último Acceso</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($usuarios as $usuario): ?>
                                <tr>
                                    <td><?php echo $usuario['id']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($usuario['usuario']); ?></strong>
                                    </td>
                                    <td><?php echo htmlspecialchars($usuario['nombre']); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $usuario['rol'] === 'admin' ? 'primary' : 'secondary'; ?>">
                                            <?php echo ucfirst($usuario['rol']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo $usuario['activo'] ? 'success' : 'danger'; ?>">
                                            <?php echo $usuario['activo'] ? 'Activo' : 'Inactivo'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php 
                                        if ($usuario['ultimo_acceso']) {
                                            echo date('d/m/Y H:i', strtotime($usuario['ultimo_acceso']));
                                        } else {
                                            echo '<span class="text-muted">Nunca</span>';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <button onclick="editarUsuario(<?php echo htmlspecialchars(json_encode($usuario)); ?>)" 
                                                class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Nuevo Usuario -->
    <div id="modalNuevoUsuario" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Nuevo Usuario</h3>
                <button class="close-modal" onclick="cerrarModal('modalNuevoUsuario')">&times;</button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="accion" value="crear">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Usuario *</label>
                        <input type="text" name="usuario" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Nombre Completo *</label>
                        <input type="text" name="nombre" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Contraseña *</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Rol *</label>
                        <select name="rol" class="form-control" required>
                            <option value="usuario">Usuario</option>
                            <option value="admin">Administrador</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" onclick="cerrarModal('modalNuevoUsuario')" class="btn btn-outline-secondary">
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Crear Usuario
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Editar Usuario -->
    <div id="modalEditarUsuario" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Editar Usuario</h3>
                <button class="close-modal" onclick="cerrarModal('modalEditarUsuario')">&times;</button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="accion" value="actualizar">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Usuario *</label>
                        <input type="text" name="usuario" id="edit_usuario" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Nombre Completo *</label>
                        <input type="text" name="nombre" id="edit_nombre" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Nueva Contraseña (dejar vacío para no cambiar)</label>
                        <input type="password" name="password" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Rol *</label>
                        <select name="rol" id="edit_rol" class="form-control" required>
                            <option value="usuario">Usuario</option>
                            <option value="admin">Administrador</option>
                        </select>
                    </div>
                    
                    <div class="form-check">
                        <input type="checkbox" name="activo" id="edit_activo" value="1" class="form-check-input">
                        <label for="edit_activo" class="form-check-label">Usuario Activo</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" onclick="cerrarModal('modalEditarUsuario')" class="btn btn-outline-secondary">
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Guardar Cambios
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="js/app.js"></script>
    <script>
        function mostrarModalNuevoUsuario() {
            document.getElementById('modalNuevoUsuario').classList.add('active');
        }

        function editarUsuario(usuario) {
            document.getElementById('edit_id').value = usuario.id;
            document.getElementById('edit_usuario').value = usuario.usuario;
            document.getElementById('edit_nombre').value = usuario.nombre;
            document.getElementById('edit_rol').value = usuario.rol;
            document.getElementById('edit_activo').checked = usuario.activo == 1;
            
            document.getElementById('modalEditarUsuario').classList.add('active');
        }

        function cerrarModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        // Cerrar modal al hacer click fuera
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('active');
            }
        }
    </script>
</body>
</html>
