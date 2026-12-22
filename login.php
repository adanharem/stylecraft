<?php
require_once 'config.php';
require_once 'utils.php';

if (isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

// Guardar redirección local segura (ej. volver al checkout tras iniciar sesión)
$allowed_redirects = [
    'lienzo.php', 'lienzo.php?open_checkout=1',
    'mis_disenos.php', 'mis_disenos.php?open_checkout=1',
    'index.php', 'mis_pedidos.php', 'perfil.php', 'soporte.php'
];
if (isset($_GET['redirect']) && in_array($_GET['redirect'], $allowed_redirects, true)) {
    $_SESSION['redirect_after_login'] = $_GET['redirect'];
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    require_csrf(false, 'login.php');
    $client_ip = get_client_ip();
    $conexion = obtener_conexion();
    
    if (isset($_POST['email']) && !isset($_POST['nombre'])) {
        $correo = trim($_POST['email']);
        $password = $_POST['password'] ?? '';
        $rl_key = $client_ip . '|' . strtolower($correo);
        $rl = rate_limit_check('login', $rl_key, 8, 900, false);
        if (!$rl['allowed']) {
            $mins = max(1, (int)ceil($rl['retry_after'] / 60));
            set_flash_message("error", "Demasiados intentos fallidos. Espera {$mins} min e intenta de nuevo.");
            $conexion->close();
            header("Location: login.php");
            exit;
        }
        
        $stmt = $conexion->prepare("SELECT * FROM usuarios WHERE correo = ?");
        $stmt->bind_param("s", $correo);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $usuario = $result->fetch_assoc();
            
            if (verificar_password($password, $usuario["password"])) {
                rate_limit_reset('login', $rl_key);
                session_regenerate_id(true);
                $rol_seguro = !empty(trim((string)$usuario["rol"])) ? strtolower(trim((string)$usuario["rol"])) : "cliente";
                $_SESSION["user"] = [
                    "id" => $usuario["id"],
                    "name" => $usuario["nombre_completo"],
                    "username" => $usuario["usuario"],
                    "email" => $correo,
                    "rol" => $rol_seguro,
                ];
                $stmt->close();
                $conexion->close();
                $dest = $_SESSION['redirect_after_login'] ?? 'index.php';
                unset($_SESSION['redirect_after_login']);
                header("Location: " . $dest);
                exit;
            } else {
                rate_limit_check('login', $rl_key, 8, 900, true);
                set_flash_message("error", "Correo o contraseña incorrectos.");
            }
        } else {
            rate_limit_check('login', $rl_key, 8, 900, true);
            set_flash_message("error", "Correo o contraseña incorrectos.");
        }
        $stmt->close();
        
    } elseif (isset($_POST['nombre'])) {
        $rl_reg = rate_limit_check('register', $client_ip, 6, 1800, true);
        if (!$rl_reg['allowed']) {
            set_flash_message("error", "Has alcanzado el límite temporal de registros. Intenta más tarde.");
            $conexion->close();
            header("Location: login.php");
            exit;
        }
        
        $nombre = strip_tags(trim($_POST['nombre'] ?? ''));
        $usuario = strip_tags(trim($_POST['usuario'] ?? ''));
        $correo = filter_var(trim($_POST['correo'] ?? ''), FILTER_VALIDATE_EMAIL);
        $password = $_POST['password'] ?? '';
        
        if (!empty($nombre) && !empty($usuario) && $correo && !empty($password)) {
            if (!validar_password_segura($password)) {
                set_flash_message("error", "La contraseña debe tener al menos 8 caracteres, una mayúscula y un carácter especial (!@#$&*_-).");
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                $stmt = $conexion->prepare("INSERT INTO usuarios (nombre_completo, usuario, correo, password) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $nombre, $usuario, $correo, $hashed_password);
                
                try {
                    $stmt->execute();
                    set_flash_message("success", "¡Registro exitoso! Ya puedes iniciar sesión.");
                } catch (mysqli_sql_exception $e) {
                    // 1062: el correo o el usuario ya existe (índice único)
                    if ($e->getCode() === 1062) {
                        set_flash_message("error", "El correo o usuario ya están en uso.");
                    } else {
                        error_log("Error al registrar usuario: " . $e->getMessage());
                        set_flash_message("error", "Ocurrió un error al registrar.");
                    }
                }
                $stmt->close();
            }
        } else {
            set_flash_message("error", "Por favor completa todos los campos con un correo válido.");
        }
    }
    
    $conexion->close();
    header("Location: login.php");
    exit;
}

$mensajes = get_flash_messages();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StyleCraft | Iniciar Sesión</title>
    <link rel="icon" type="image/x-icon" href="favicon.ico?v=1">
    <link rel="icon" type="image/png" sizes="32x32" href="static/img/icon-32.png">
    <link rel="apple-touch-icon" href="static/img/icon-192.png">
    <meta name="theme-color" content="#121212">
    <link rel="manifest" href="manifest.json">
    <script src="https://accounts.google.com/gsi/client" async defer></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?= e(asset_url('static/css/style.css')) ?>">
    <style>
        body {
            background-color: #121212;
            color: #f4f4f4;
            background-image: radial-gradient(#222 1px, transparent 1px);
            background-size: 24px 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100dvh;
            margin: 0;
            padding: 16px;
            overflow-y: auto;
        }
        /* Make login overlay take normal static position since we center it via body flex */
        .login-overlay {
            position: relative;
            background: transparent;
            z-index: 10;
        }
    </style>
</head>
<body>
    <!-- Luxury Preloader -->
    <div id="luxury-preloader">
        <div class="loader-logo">STYLECRAFT</div>
    </div>

    <?php if (!empty($mensajes)): ?>
        <?php foreach ($mensajes as $msg): ?>
            <div class="flash-msg flash-<?= htmlspecialchars($msg['category']) ?> text-white shadow">
                <i class="fas fa-info-circle me-2"></i> <?= htmlspecialchars($msg['message']) ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <div class="login-overlay">
        <div class="login-card" id="card-login">
            <div class="text-center mb-3">
                <img src="static/img/logo-ui.webp" alt="StyleCraft Logo" 
                    style="width: 100px; height: 100px; border-radius: 18px; margin-bottom: 10px; 
                    box-shadow: 0 0 20px rgba(212,175,55,0.5); border: 2px solid #D4AF37; background: #000;">
                <p class="text-light">Acceso exclusivo al Studio</p>
            </div>
            <form action="login.php" method="POST">
                <?= csrf_field() ?>
                <div class="login-input-group">
                    <input type="email" name="email" class="text-white" placeholder="Correo Electrónico" required>
                    <i class="fas fa-envelope text-white-50"></i>
                </div>
                <div class="login-input-group">
                    <input type="password" name="password" class="text-white" placeholder="Contraseña" required>
                    <i class="fas fa-lock text-white-50"></i>
                </div>
                <button class="btn btn-warning w-100 py-3 fw-bold fs-5 mt-2 rounded-3 shadow">INGRESAR <i
                        class="fas fa-arrow-right ms-2"></i></button>
            </form>
            
            <div class="text-center mt-4 mb-3">
                <span class="text-white-50" style="font-size: 0.9rem;">— O entra rápido con —</span>
            </div>

            <!-- Google Identity Services Button -->
            <div class="d-flex justify-content-center mb-3">
                <div id="g_id_onload"
                     data-client_id="<?= e(GOOGLE_CLIENT_ID) ?>"
                     data-context="use"
                     data-ux_mode="popup"
                     data-login_uri="api/google_login.php"
                     data-itp_support="true">
                </div>
                <!-- theme filled_black or outline -->
                <div class="g_id_signin"
                     data-type="standard"
                     data-shape="pill"
                     data-theme="filled_black"
                     data-text="continue_with"
                     data-size="large"
                     data-logo_alignment="left">
                </div>
            </div>
            <div class="text-center mt-3">
                <a href="recuperar.php" class="text-light text-decoration-none" style="font-size: 0.95rem;">¿Olvidaste tu contraseña?</a>
            </div>
            <div class="text-center mt-4">
                <span class="text-light">¿No tienes cuenta?</span> <a href="#" onclick="toggleForms()"
                    class="text-warning fw-bold text-decoration-none border-bottom border-warning">Regístrate aquí</a>
            </div>
            <div class="text-center mt-4">
                <a href="index.php" class="text-white-50 text-decoration-none"><i class="fas fa-arrow-left me-2"></i>Volver al inicio</a>
            </div>
        </div>

        <div class="login-card" id="card-register" style="display: none;">
            <div class="text-center mb-3">
                <h3 class="fw-bold text-warning"><i class="fas fa-user-plus me-2"></i> ÚNETE</h3>
            </div>
            <form action="login.php" method="POST">
                <?= csrf_field() ?>
                <div class="login-input-group" style="margin-bottom: 15px;">
                    <input type="text" name="nombre" class="text-white" placeholder="Nombre Completo" required><i class="fas fa-user text-white-50"></i>
                </div>
                <div class="login-input-group" style="margin-bottom: 15px;">
                    <input type="text" name="usuario" class="text-white" placeholder="Nombre de Usuario" required><i class="fas fa-id-badge text-white-50"></i>
                </div>
                <div class="login-input-group" style="margin-bottom: 15px;">
                    <input type="email" name="correo" class="text-white" placeholder="Correo Electrónico" required><i class="fas fa-envelope text-white-50"></i>
                </div>
                <div class="login-input-group" style="margin-bottom: 15px;">
                    <input type="password" name="password" class="text-white" placeholder="Contraseña"
                        pattern="(?=.*[A-Z])(?=.*[!@#$&*_-]).{8,}"
                        title="Debe tener al menos 8 caracteres, una letra Mayúscula y un carácter especial (!@#$&*_-)" required>
                    <i class="fas fa-lock text-white-50"></i>
                </div>
                <small class="text-light d-block mb-3" style="font-size: 0.8rem;">*Mínimo 8 caracteres, 1 Mayúscula,
                    1 carácter especial (!@#$&*).</small>
                <button class="btn btn-outline-warning w-100 py-2 fw-bold fs-5 rounded-3">CREAR CUENTA</button>
            </form>
            
            <div class="text-center mt-3 mb-3">
                <span class="text-white-50" style="font-size: 0.9rem;">— O regístrate rápido con —</span>
            </div>

            <!-- Google Identity Services Button -->
            <div class="d-flex justify-content-center mb-3">
                <div class="g_id_signin"
                     data-type="standard"
                     data-shape="pill"
                     data-theme="filled_black"
                     data-text="signup_with"
                     data-size="large"
                     data-logo_alignment="left">
                </div>
            </div>
            <div class="text-center mt-3"><span class="text-light">¿Ya tienes cuenta?</span> <a href="#"
                    onclick="toggleForms()" class="text-warning fw-bold text-decoration-none border-bottom border-warning">Volver a
                    Login</a></div>
        </div>
    </div>

    <!-- Magic Scripts and Particles -->
    <canvas id="magic-canvas" style="position:fixed;top:0;left:0;width:100%;height:100%;pointer-events:none;z-index:9999;"></canvas>
    <script src="<?= e(asset_url('static/js/magic.js')) ?>"></script>
    <script src="<?= e(asset_url('static/js/luxury.js')) ?>"></script>
    <script>
        function toggleForms() {
            const login = document.getElementById('card-login'); const register = document.getElementById('card-register');
            if (login.style.display === 'none') { login.style.display = 'block'; register.style.display = 'none'; }
            else { login.style.display = 'none'; register.style.display = 'block'; }
        }
        setTimeout(() => { document.querySelectorAll('.flash-msg').forEach(el => el.style.display = 'none'); }, 5000);
    </script>
</body>
</html>
