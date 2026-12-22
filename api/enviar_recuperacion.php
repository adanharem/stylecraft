<?php
require_once '../config.php';
require_once '../mail.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    require_csrf(false, '../recuperar.php');
    $correo = trim($_POST['correo'] ?? '');

    if (empty($correo) || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        set_flash_message("error", "Por favor ingresa un correo válido.");
        header("Location: ../recuperar.php");
        exit;
    }

    $rl_ip = rate_limit_check('recup_ip', get_client_ip(), 5, 900, true);
    $rl_mail = rate_limit_check('recup_mail', strtolower($correo), 3, 900, true);
    if (!$rl_ip['allowed'] || !$rl_mail['allowed']) {
        set_flash_message("error", "Has solicitado demasiados enlaces recientemente. Espera unos minutos.");
        header("Location: ../recuperar.php");
        exit;
    }

    $conexion = obtener_conexion();
    
    
    $stmt = $conexion->prepare("SELECT id, nombre_completo FROM usuarios WHERE correo = ?");
    $stmt->bind_param("s", $correo);
    $stmt->execute();
    $result = $stmt->get_result();
    
    
    if ($result->num_rows > 0) {
        $usuario = $result->fetch_assoc();
        
        
        $token = bin2hex(random_bytes(32));
        $token_hash = hash('sha256', $token);
        
        
        // $expiracion = date('Y-m-d H:i:s', strtotime('+1 hour')); // Retirado por conflicto de Zonas Horarias
        
        
        $stmt_del = $conexion->prepare("DELETE FROM recuperacion_password WHERE correo = ?");
        $stmt_del->bind_param("s", $correo);
        $stmt_del->execute();
        $stmt_del->close();
        
        
        $stmt_ins = $conexion->prepare("INSERT INTO recuperacion_password (correo, token, expiracion) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))");
        $stmt_ins->bind_param("ss", $correo, $token_hash);
        
        if ($stmt_ins->execute()) {
            // Construir URL dinámica según el servidor actual (Localhost o Producción)
            $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
            $protocolo = $is_https ? "https" : "http";
            $host = $_SERVER['HTTP_HOST'];
            // Obtener el directorio base de la aplicación (subir un nivel desde /api/)
            $base_dir = rtrim(str_replace('\\', '/', dirname($_SERVER['PHP_SELF'], 2)), '/');
            
            $link_recuperacion = $protocolo . "://" . $host . $base_dir . "/restablecer.php?token=" . urlencode($token);

            $envio_ok = enviar_correo_recuperacion($correo, explode(' ', $usuario['nombre_completo'])[0], $link_recuperacion);
            
            if (!$envio_ok) {
                // VULNERABILIDAD PARCHEADA: Nunca imprimir el token o enlaces en caso de error.
                set_flash_message("error", "Error interno al enviar el correo. Por favor, intenta de nuevo más tarde o contacta a soporte.");
                $stmt_ins->close();
                $stmt->close();
                $conexion->close();
                header("Location: ../recuperar.php");
                exit;
            }
        }
        $stmt_ins->close();
    }
    
    $stmt->close();
    $conexion->close();

    set_flash_message("success", "Si el correo está registrado, enviamos un enlace de recuperación. Revisa tu bandeja de entrada o spam.");
    header("Location: ../recuperar.php");
    exit;
} else {
    header("Location: ../index.php");
    exit;
}
?>
