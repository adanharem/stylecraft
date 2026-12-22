<?php
require_once 'config.php';
require_once 'includes/layout.php';

// Autocompletar con los datos del usuario logueado si existe
$nombre_usuario = $_SESSION['user']['name'] ?? '';
$correo_usuario = $_SESSION['user']['email'] ?? ''; 
$is_readonly = isset($_SESSION['user']) ? 'readonly' : '';
$mensajes = get_flash_messages();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title>StyleCraft | Soporte Técnico</title>
    <?php render_favicon_links(); ?>
    <link rel="manifest" href="manifest.json">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?= e(asset_url('static/css/style.css')) ?>">
    <script src="https://sdk.mercadopago.com/js/v2"></script>
    <script>window.MP_PUBLIC_KEY = '<?= e(MP_PUBLIC_KEY) ?>';</script>
    <style>
        body {
            background-color: #121212;
            color: #f4f4f4;
            background-image: radial-gradient(#222 1px, transparent 1px);
            background-size: 24px 24px;
        }
        .support-card {
            background: rgba(30, 30, 30, 0.6);
            backdrop-filter: blur(10px);
            border: 1px solid #333;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.3);
            max-width: 600px;
            margin: 0 auto;
        }
        .support-icon {
            font-size: 4rem;
            color: #ff4444; /* Color rojo/alerta para soporte */
            margin-bottom: 20px;
            filter: drop-shadow(0 0 15px rgba(255, 68, 68, 0.3));
        }
        .form-control, .form-select {
            background-color: #2a2a2a;
            border: 1px solid #444;
            color: white !important;
            padding: 12px;
        }
        .form-control::placeholder, .form-select::placeholder {
            color: #aaaaaa !important;
            opacity: 1;
        }
        .form-select:invalid {
            color: #aaaaaa !important;
        }
        .form-select option {
            background-color: #2a2a2a;
            color: white;
        }
        .form-control:focus, .form-select:focus {
            background-color: #333;
            color: white !important;
            border-color: #ff4444;
            box-shadow: 0 0 10px rgba(255, 68, 68, 0.2);
        }
        .form-label {
            color: #aaa;
            font-weight: 500;
        }
        .btn-support {
            background-color: #ff4444;
            color: white;
            border: none;
            transition: all 0.3s ease;
        }
        .btn-support:hover {
            background-color: #ff2222;
            box-shadow: 0 10px 20px rgba(255, 68, 68, 0.4);
        }
    </style>
</head>
<body>
    <!-- Luxury Preloader -->
    <div id="luxury-preloader">
        <div class="loader-logo">STYLECRAFT</div>
    </div>
    <?php render_flash_messages($mensajes); ?>
    <?php render_navigation('soporte', true); ?>

    <div class="main-content">
        <div class="container py-4">
            <div class="row g-4 align-items-start justify-content-center">
                <div class="col-lg-5">
                    <div class="support-card h-100" style="padding: 30px; max-width: 100%;">
                        <h4 class="fw-bold text-warning mb-3"><i class="fas fa-book-open me-2"></i> Guía Rápida y Cuidados</h4>
                        <div class="mb-3 pb-3 border-bottom border-secondary border-opacity-50">
                            <h6 class="fw-bold text-white mb-1"><i class="fas fa-clock text-warning me-2"></i> Tiempos de Entrega</h6>
                            <p class="text-white-50 small mb-0">Tu pedido entra a producción en cuanto se confirma tu pago y llega en un estimado de <strong>5 a 7 días</strong>.</p>
                        </div>
                        <div class="mb-3 pb-3 border-bottom border-secondary border-opacity-50">
                            <h6 class="fw-bold text-white mb-1"><i class="fas fa-tshirt text-warning me-2"></i> Cuidado del Estampado (DTF)</h6>
                            <p class="text-white-50 small mb-0">Lavar al revés con agua fría, no usar cloro, evitar secadora caliente y nunca planchar directamente sobre el diseño.</p>
                        </div>
                        <div class="mb-3 pb-3 border-bottom border-secondary border-opacity-50">
                            <h6 class="fw-bold text-white mb-1"><i class="fas fa-image text-warning me-2"></i> Imágenes Recomendadas</h6>
                            <p class="text-white-50 small mb-0">Para mejores resultados al crear tu diseño, usa imágenes nítidas en formato PNG (sin fondo), JPG o WEBP de hasta 5 MB.</p>
                        </div>
                        <div>
                            <h6 class="fw-bold text-white mb-1"><i class="fas fa-envelope text-warning me-2"></i> Contacto Directo</h6>
                            <p class="text-white-50 small mb-1">Correo: <a href="mailto:soporte@stylecraft.website" class="fw-bold text-warning text-decoration-none">soporte@stylecraft.website</a></p>
                            <p class="text-white-50 small mb-0">Horario: Lunes a Viernes, 9:00 AM - 6:00 PM</p>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="support-card" style="animation: slideUpFade 0.5s ease-out forwards; max-width: 100%;">
                        <div class="text-center">
                            <i class="fas fa-life-ring support-icon"></i>
                            <h2 class="fw-bold text-white mb-2">Centro de Soporte</h2>
                            <p class="text-white-50 mb-4">¿Tienes algún problema con tu pedido o necesitas ayuda? Envíanos un mensaje y te responderemos lo más pronto posible.</p>
                        </div>

                        <?php if (!is_logged_in()): ?>
                            <div class="alert alert-warning border-warning bg-dark text-warning small mb-4">
                                <i class="fas fa-info-circle me-2"></i>
                                Para enviar un ticket desde aquí necesitas iniciar sesión.
                                <a href="login.php?redirect=soporte.php" class="fw-bold text-white text-decoration-underline ms-1">Iniciar sesión</a>, o escríbenos directo a <a href="mailto:soporte@stylecraft.website" class="text-warning fw-bold">soporte@stylecraft.website</a>.
                            </div>
                        <?php endif; ?>

                        <form action="api/enviar_soporte.php" method="POST">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label class="form-label"><i class="fas fa-user me-2"></i>Tu Nombre</label>
                                <input type="text" name="nombre" class="form-control rounded-3" value="<?= htmlspecialchars($nombre_usuario) ?>" required <?= $is_readonly ?>>
                            </div>

                            <div class="mb-3">
                                <label class="form-label"><i class="fas fa-envelope me-2"></i>Correo Electrónico de Contacto</label>
                                <input type="email" name="correo" class="form-control rounded-3" value="<?= htmlspecialchars($correo_usuario) ?>" required <?= $is_readonly ?>>
                            </div>

                            <div class="mb-3">
                                <label class="form-label"><i class="fas fa-tag me-2"></i>Asunto</label>
                                <select name="asunto" class="form-control form-select rounded-3" required>
                                    <option value="">Selecciona el motivo...</option>
                                    <option value="Problema con mi pedido">Problema con mi pedido</option>
                                    <option value="Duda sobre envíos">Duda sobre envíos</option>
                                    <option value="Falla en la plataforma">Falla en la plataforma</option>
                                    <option value="Sugerencia o Comentario">Sugerencia o Comentario</option>
                                    <option value="Otro">Otro</option>
                                </select>
                            </div>

                            <div class="mb-4">
                                <label class="form-label"><i class="fas fa-comment-dots me-2"></i>Mensaje</label>
                                <textarea name="mensaje" class="form-control rounded-3" rows="5" placeholder="Describe tu problema con el mayor detalle posible..." required style="resize: none;"></textarea>
                            </div>

                            <button type="submit" class="btn btn-support w-100 py-3 fw-bold fs-5 rounded-pill shadow" <?= !is_logged_in() ? 'disabled' : '' ?>>
                                <i class="fas fa-paper-plane me-2"></i> ENVIAR MENSAJE
                            </button>
                        </form>
                    </div>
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
        setTimeout(() => { document.querySelectorAll('.flash-msg').forEach(el => el.style.display = 'none'); }, 5000);
    </script>
</body>
</html>
