<?php
require_once 'config.php';
require_once 'utils.php';

if (isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

$mensajes = get_flash_messages();


$token_valido = false;
$correo_asociado = "";

if (isset($_GET['token'])) {
    $token = $_GET['token'];
    $token_hash = hash('sha256', (string)$token);
    $conexion = obtener_conexion();
    
    $stmt = $conexion->prepare("SELECT correo FROM recuperacion_password WHERE token = ? AND expiracion > NOW()");
    $stmt->bind_param("s", $token_hash);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $token_valido = true;
        $row = $result->fetch_assoc();
        $correo_asociado = $row['correo'];
    }
    
    $stmt->close();
    $conexion->close();
}


if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['token'], $_POST['password'], $_POST['password_confirm'])) {
    $token_post = $_POST['token'];
    require_csrf(false, 'restablecer.php?token=' . urlencode($token_post));

    $rl_rst = rate_limit_check('reset_pw', get_client_ip(), 8, 900, true);
    if (!$rl_rst['allowed']) {
        set_flash_message("error", "Demasiados intentos. Espera unos minutos.");
        header("Location: restablecer.php?token=" . urlencode($token_post));
        exit;
    }

    $pass1 = $_POST['password'];
    $pass2 = $_POST['password_confirm'];
    
    if ($pass1 !== $pass2) {
        set_flash_message("error", "Las contraseñas no coinciden.");
        header("Location: restablecer.php?token=" . urlencode($token_post));
        exit;
    }

    if (!validar_password_segura($pass1)) {
        set_flash_message("error", "La contraseña debe tener al menos 8 caracteres, una mayúscula y un carácter especial (!@#$&*_-).");
        header("Location: restablecer.php?token=" . urlencode($token_post));
        exit;
    }
    
    $token_post_hash = hash('sha256', (string)$token_post);
    $conexion = obtener_conexion();
    $stmt = $conexion->prepare("SELECT correo FROM recuperacion_password WHERE token = ? AND expiracion > NOW()");
    $stmt->bind_param("s", $token_post_hash);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $correo = $row['correo'];
        
        
        $hashed_password = generar_password_hash($pass1);
        
        
        $stmt_upd = $conexion->prepare("UPDATE usuarios SET password = ? WHERE correo = ?");
        $stmt_upd->bind_param("ss", $hashed_password, $correo);
        
        if ($stmt_upd->execute()) {
            
            $stmt_del = $conexion->prepare("DELETE FROM recuperacion_password WHERE correo = ?");
            $stmt_del->bind_param("s", $correo);
            $stmt_del->execute();
            $stmt_del->close();
            
            set_flash_message("success", "Tu contraseña ha sido restablecida exitosamente. Ya puedes iniciar sesión.");
            header("Location: login.php");
            exit;
        } else {
            set_flash_message("error", "Ocurrió un error al actualizar la contraseña.");
        }
        $stmt_upd->close();
    } else {
        set_flash_message("error", "El enlace es inválido o ha expirado.");
    }
    $stmt->close();
    $conexion->close();
    header("Location: restablecer.php?token=" . urlencode($token_post));
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StyleCraft | Restablecer Contraseña</title>
    <link rel="icon" type="image/x-icon" href="favicon.ico?v=1">
    <link rel="icon" type="image/png" sizes="32x32" href="static/img/icon-32.png">
    <link rel="apple-touch-icon" href="static/img/icon-192.png">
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
            min-height: 100vh;
        }
        .login-overlay { position: relative; z-index: 10; }
    </style>
</head>

<body>

    <?php if (!empty($mensajes)): ?>
        <?php foreach ($mensajes as $msg): ?>
            <div class="flash-msg flash-<?= htmlspecialchars($msg['category']) ?> text-white shadow">
                <i class="fas fa-info-circle me-2"></i> <?= htmlspecialchars($msg['message']) ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <div class="login-overlay w-100 d-flex justify-content-center">
        <div class="login-card" style="max-width: 450px; width: 100%;">
            
            <?php if ($token_valido): ?>
                <div class="text-center mb-4">
                    <i class="fas fa-shield-alt fa-3x text-warning mb-3" style="filter: drop-shadow(0 0 10px rgba(212,175,55,0.5));"></i>
                    <h3 class="fw-bold text-white">Nueva Contraseña</h3>
                    <p class="text-white-50">Crea una contraseña segura para la cuenta <br><strong class="text-light"><?= htmlspecialchars($correo_asociado) ?></strong></p>
                </div>
                
                <form action="restablecer.php" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                    
                    <div class="login-input-group mb-3">
                        <input type="password" name="password" placeholder="Nueva Contraseña" 
                            pattern="(?=.*[A-Z])(?=.*[!@#$&*_-]).{8,}"
                            title="Debe tener al menos 8 caracteres, una letra Mayúscula y un carácter especial (!@#$&*_-)" required>
                        <i class="fas fa-lock"></i>
                    </div>
                    
                    <div class="login-input-group mb-4">
                        <input type="password" name="password_confirm" placeholder="Confirmar Contraseña" required>
                        <i class="fas fa-check-double"></i>
                    </div>
                    
                    <small class="text-light d-block mb-3 fw-bold" style="font-size: 0.75rem;">*Mínimo 8 caracteres, 1 Mayúscula, 1 carácter especial (!@#$&*_-).</small>
                    
                    <button type="submit" class="btn btn-warning w-100 py-3 fw-bold fs-5 rounded-pill shadow btn-animated">ACTUALIZAR CONTRASEÑA <i class="fas fa-save ms-2"></i></button>
                </form>
            <?php else: ?>
                <div class="text-center">
                    <i class="fas fa-times-circle fa-4x text-danger mb-4"></i>
                    <h4 class="text-white fw-bold mb-3">Enlace Inválido o Expirado</h4>
                    <p class="text-white-50 mb-4">El enlace que intentas utilizar ya no es válido. Puede que haya expirado (después de 1 hora) o ya haya sido utilizado.</p>
                    <a href="recuperar.php" class="btn btn-outline-warning w-100 py-2">Solicitar Nuevo Enlace</a>
                    <a href="login.php" class="d-block mt-3 text-white-50 text-decoration-none hover-white">Volver al inicio</a>
                </div>
            <?php endif; ?>
            
        </div>
    </div>

    <script>
        setTimeout(() => { document.querySelectorAll('.flash-msg').forEach(el => el.style.display = 'none'); }, 5000);
    </script>
</body>
</html>
