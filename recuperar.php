<?php
require_once 'config.php';

if (isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

$mensajes = get_flash_messages();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StyleCraft | Recuperar Contraseña</title>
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
        
        .login-overlay {
            position: relative;
            z-index: 10;
        }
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
            <div class="text-center mb-4">
                <i class="fas fa-unlock-alt fa-3x text-warning mb-3" style="filter: drop-shadow(0 0 10px rgba(212,175,55,0.5));"></i>
                <h3 class="fw-bold text-white">Recuperar Contraseña</h3>
                <p class="text-white-50">Ingresa el correo asociado a tu cuenta para recibir un enlace de restablecimiento.</p>
            </div>
            <form action="api/enviar_recuperacion.php" method="POST">
                <?= csrf_field() ?>
                <div class="login-input-group mb-4">
                    <input type="email" name="correo" placeholder="Correo Electrónico" required>
                    <i class="fas fa-envelope"></i>
                </div>
                <button type="submit" class="btn btn-warning w-100 py-3 fw-bold fs-5 rounded-pill shadow btn-animated">ENVIAR ENLACE <i class="fas fa-paper-plane ms-2"></i></button>
            </form>
            <div class="text-center mt-4">
                <a href="login.php" class="text-white-50 text-decoration-none hover-white"><i class="fas fa-arrow-left me-1"></i> Volver al inicio de sesión</a>
            </div>
        </div>
    </div>

    <script>
        setTimeout(() => { document.querySelectorAll('.flash-msg').forEach(el => el.style.display = 'none'); }, 5000);
    </script>
</body>
</html>
