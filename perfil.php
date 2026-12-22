<?php
// 1. INICIALIZACIÓN
require_once 'config.php';
require_once 'utils.php';
require_once 'includes/layout.php';

if (!is_logged_in()) {
    header("Location: index.php");
    exit;
}

$conexion = obtener_conexion();
$usuario_id = (int)$_SESSION['user']['id'];

// 2. PROCESAMIENTO DE FORMULARIOS (POST)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    require_csrf(false, 'perfil.php');
    
    // --- ACTUALIZAR PERFIL ---
    if ($_POST['action'] === 'update_profile') {
        // Sanitización estricta (Prevención XSS)
        $nombre = strip_tags(trim($_POST['nombre'] ?? ''));
        $username = strip_tags(trim($_POST['usuario'] ?? ''));
        $correo = filter_var(trim($_POST['correo'] ?? ''), FILTER_SANITIZE_EMAIL);

        if (!empty($nombre) && !empty($username) && !empty($correo)) {
            if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                set_flash_message("error", "El formato del correo electrónico no es válido.");
            } else {
                $stmt_update = $conexion->prepare("UPDATE usuarios SET nombre_completo = ?, usuario = ?, correo = ? WHERE id = ?");
                $stmt_update->bind_param("sssi", $nombre, $username, $correo, $usuario_id);
                
                try {
                    $stmt_update->execute();
                    // Actualizamos la sesión en vivo
                    $_SESSION['user']['name'] = $nombre;
                    $_SESSION['user']['username'] = $username;
                    $_SESSION['user']['email'] = $correo;
                    set_flash_message("success", "Datos personales actualizados correctamente.");
                } catch (mysqli_sql_exception $e) {
                    // 1062: el correo o el usuario ya existe (índice único)
                    if ($e->getCode() === 1062) {
                        set_flash_message("error", "El correo o el nombre de usuario ya están registrados por otra persona.");
                    } else {
                        error_log("Error al actualizar perfil: " . $e->getMessage());
                        set_flash_message("error", "Error interno al actualizar el perfil.");
                    }
                }
                $stmt_update->close();
            }
        } else {
            set_flash_message("error", "Todos los campos de perfil son obligatorios.");
        }
    }
    
    // --- CAMBIAR CONTRASEÑA ---
    elseif ($_POST['action'] === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (!empty($current_password) && !empty($new_password) && !empty($confirm_password)) {
            if ($new_password === $confirm_password) {
                
                // VALIDACIÓN BACKEND (NUNCA confiar en el pattern del HTML)
                if (!preg_match('/(?=.*[A-Z])(?=.*[!@#$&*_\-]).{8,}/', $new_password)) {
                    set_flash_message("error", "La contraseña debe tener al menos 8 caracteres, una mayúscula y un carácter especial.");
                } else {
                    // Verificar contraseña actual
                    $stmt_pass = $conexion->prepare("SELECT password FROM usuarios WHERE id = ?");
                    $stmt_pass->bind_param("i", $usuario_id);
                    $stmt_pass->execute();
                    $res_pass = $stmt_pass->get_result();
                    $row_pass = $res_pass->fetch_assoc();
                    $stmt_pass->close();

                    if ($row_pass && verificar_password($current_password, $row_pass['password'])) {
                        // Evitar que reciclen la misma contraseña
                        if (verificar_password($new_password, $row_pass['password'])) {
                            set_flash_message("warning", "La nueva contraseña no puede ser igual a la actual.");
                        } else {
                            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                            $stmt_update_pass = $conexion->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
                            $stmt_update_pass->bind_param("si", $hashed_password, $usuario_id);
                            
                            if ($stmt_update_pass->execute()) {
                                set_flash_message("success", "Bóveda de seguridad actualizada. Contraseña cambiada.");
                            } else {
                                set_flash_message("error", "Error al encriptar la nueva contraseña.");
                            }
                            $stmt_update_pass->close();
                        }
                    } else {
                        set_flash_message("error", "La contraseña actual es incorrecta. Acceso denegado.");
                    }
                }
            } else {
                set_flash_message("error", "Las confirmación de la nueva contraseña no coincide.");
            }
        } else {
             set_flash_message("error", "Todos los campos de seguridad son obligatorios.");
        }
    }
    
    // Evitar reenvío de formularios al recargar
    header("Location: perfil.php");
    exit;
}

// 3. OBTENER DATOS ACTUALIZADOS PARA LA VISTA
$stmt = $conexion->prepare("SELECT nombre_completo, usuario, correo FROM usuarios WHERE id = ?");
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$resultado = $stmt->get_result();
$usuario = $resultado->fetch_assoc();
$stmt->close();
$conexion->close();

$mensajes = get_flash_messages();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title>StyleCraft | Mi Perfil</title>
    <?php render_favicon_links(); ?>
    <link rel="manifest" href="manifest.json">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?= e(asset_url('static/css/style.css')) ?>">
    <script src="https://sdk.mercadopago.com/js/v2"></script>
    <script>window.MP_PUBLIC_KEY = '<?= e(MP_PUBLIC_KEY) ?>';</script>
    <style>
        body {
            background-color: var(--negro);
            min-height: 100vh;
        }
        .main-content {
            padding-bottom: 100px;
        }

        .profile-card {
            background: rgba(22, 27, 34, 0.6);
            backdrop-filter: blur(15px);
            border: 1px solid var(--glass-border);
            border-radius: 16px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.4);
            padding: 35px;
            transition: transform var(--transition-smooth);
        }

        .profile-card:hover {
            transform: translateY(-3px);
            border-color: rgba(212, 175, 55, 0.3);
        }

        .form-control {
            background-color: rgba(0, 0, 0, 0.4);
            border-color: #30363d;
            color: white;
            padding: 14px 18px;
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            background-color: rgba(0, 0, 0, 0.6);
            color: white;
            border-color: var(--dorado);
            box-shadow: 0 0 15px rgba(212, 175, 55, 0.15);
        }

        .form-label {
            color: #8b949e;
            font-weight: 600;
            font-size: 0.85rem;
            margin-bottom: 8px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .profile-header-icon {
            font-size: 5rem;
            color: var(--dorado);
            filter: drop-shadow(0 0 15px rgba(212, 175, 55, 0.4));
            margin-bottom: 15px;
        }
    </style>
</head>

<body>
    <div id="luxury-preloader">
        <div class="loader-logo" style="color: var(--dorado); -webkit-text-stroke: 1px var(--dorado);">STYLECRAFT</div>
    </div>

    <?php render_flash_messages($mensajes); ?>
    <?php render_navigation('perfil', true); ?>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-5 border-bottom border-secondary pb-3 reveal-hidden">
            <div>
                <h2 class="fw-bold text-white"><i class="fas fa-user-edit text-warning me-2"></i> Mi Perfil</h2>
                <p class="text-white-50 mb-0">Gestiona tu información personal y bóveda de seguridad.</p>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="profile-card h-100 reveal-hidden" style="transition-delay: 0.1s;">
                    <div class="text-center">
                        <i class="fas fa-user-circle profile-header-icon"></i>
                        <h4 class="fw-bold text-white mb-4">Datos Personales</h4>
                    </div>
                    <form action="perfil.php" method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_profile">
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-id-card me-2"></i>Nombre Completo</label>
                            <input type="text" class="form-control" name="nombre" value="<?= htmlspecialchars($usuario['nombre_completo']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-user-tag me-2"></i>Nombre de Usuario</label>
                            <input type="text" class="form-control" name="usuario" value="<?= htmlspecialchars($usuario['usuario']) ?>" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label"><i class="fas fa-envelope me-2"></i>Correo Electrónico</label>
                            <input type="email" class="form-control" name="correo" value="<?= htmlspecialchars($usuario['correo']) ?>" required>
                        </div>
                        <button type="submit" class="btn btn-warning w-100 py-3 fw-bold rounded-pill shadow btn-animated">
                            GUARDAR CAMBIOS <i class="fas fa-save ms-2"></i>
                        </button>
                    </form>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="profile-card h-100 reveal-hidden" style="transition-delay: 0.2s;">
                    <div class="text-center">
                        <i class="fas fa-shield-alt profile-header-icon" style="color: #6ea8fe; filter: drop-shadow(0 0 15px rgba(110, 168, 254, 0.4));"></i>
                        <h4 class="fw-bold text-white mb-4">Seguridad de Acceso</h4>
                    </div>
                    <form action="perfil.php" method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="change_password">
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-key me-2"></i>Contraseña Actual</label>
                            <input type="password" class="form-control" name="current_password" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-lock me-2"></i>Nueva Contraseña</label>
                            <input type="password" class="form-control" name="new_password" required pattern="(?=.*[A-Z])(?=.*[!@#$&*_\-]).{8,}" title="Debe tener al menos 8 caracteres, una letra Mayúscula y un carácter especial (!@#$&*_-)">
                        </div>
                        <div class="mb-4">
                            <label class="form-label"><i class="fas fa-check-circle me-2"></i>Confirmar Nueva Contraseña</label>
                            <input type="password" class="form-control" name="confirm_password" required>
                        </div>
                        <button type="submit" class="btn btn-outline-info border-secondary w-100 py-3 fw-bold rounded-pill shadow hover-glow">
                            ACTUALIZAR BÓVEDA <i class="fas fa-lock ms-2"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php render_cart_and_modals(false); ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= e(asset_url('static/js/main.js')) ?>"></script>
    <script src="<?= e(asset_url('static/js/luxury.js')) ?>"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            <?php if (isset($_SESSION['cart']) && count($_SESSION['cart']) > 0): ?>
                actualizarCarritoHTML(<?= json_encode($_SESSION['cart']) ?>);
            <?php endif; ?>
        });
    </script>
</body>
</html>