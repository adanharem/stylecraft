<?php
require_once '../config.php';
require_once '../mail.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    require_csrf(false, '../soporte.php');
    // Validar que el usuario tenga sesión
    if (!is_logged_in()) {
        set_flash_message("error", "Debes iniciar sesión para enviar un mensaje de soporte.");
        header("Location: ../index.php");
        exit;
    }

    $rl_sup = rate_limit_check('soporte', (string)$_SESSION['user']['id'] . '|' . get_client_ip(), 5, 900, true);
    if (!$rl_sup['allowed']) {
        set_flash_message("error", "Has enviado varios tickets seguidos. Espera unos minutos antes de enviar otro.");
        header("Location: ../soporte.php");
        exit;
    }

    $nombre = strip_tags(trim($_POST['nombre'] ?? ''));
    $correo = filter_var(trim($_POST['correo'] ?? ''), FILTER_VALIDATE_EMAIL);
    $asunto = strip_tags(trim($_POST['asunto'] ?? ''));
    $mensaje = strip_tags(trim($_POST['mensaje'] ?? ''));

    // Validar campos vacíos
    if (empty($nombre) || !$correo || empty($asunto) || empty($mensaje)) {
        set_flash_message("error", "Todos los campos son obligatorios y el correo debe ser válido.");
        header("Location: ../soporte.php");
        exit;
    }

    // Intentar enviar el correo
    $enviado = enviar_correo_soporte($nombre, $correo, $asunto, $mensaje);

    if ($enviado) {
        set_flash_message("success", "Ticket enviado exitosamente. Muchas gracias, pronto te daremos respuesta.");
    } else {
        set_flash_message("error", "Ocurrió un error al intentar enviar tu mensaje. Por favor intenta de nuevo más tarde o escribe directamente a soporte@stylecraft.website");
    }

    header("Location: ../soporte.php");
    exit;
} else {
    // Si intentan acceder al archivo directamente por GET
    header("Location: ../soporte.php");
    exit;
}
