<?php
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['credential'])) {
    
    $csrf_token_cookie = $_COOKIE['g_csrf_token'] ?? '';
    $csrf_token_body = $_POST['g_csrf_token'] ?? '';
    
    if (!$csrf_token_cookie || !$csrf_token_body || $csrf_token_cookie !== $csrf_token_body) {
        set_flash_message("error", "Error de seguridad: Origen no verificado.");
        header("Location: ../login.php");
        exit;
    }
    
    $jwt = $_POST['credential'];
    
    // Verificamos el token sin necesidad de librerías de Composer apelando al servidor remoto de Google
    $url = "https://oauth2.googleapis.com/tokeninfo?id_token=" . urlencode($jwt);
    
    $context = stream_context_create([
        "http" => [
            "ignore_errors" => true,
            "timeout" => 8
        ]
    ]);
    
    $response = file_get_contents($url, false, $context);
    
    if ($response === false) {
        set_flash_message("error", "No se pudo conectar con los servidores de Google.");
        header("Location: ../login.php");
        exit;
    }
    
    $data = json_decode($response, true);
    
    if (isset($data['error'])) {
        set_flash_message("error", "El token de Google es inválido o expiró.");
        header("Location: ../login.php");
        exit;
    }
    
    // Validar Client ID (aud) para evitar aceptar tokens de otras apps de Google
    if (GOOGLE_CLIENT_ID !== '' && ($data['aud'] ?? '') !== GOOGLE_CLIENT_ID) {
        set_flash_message("error", "El token no es válido para esta aplicación.");
        header("Location: ../login.php");
        exit;
    }
    
    $email = $data['email'] ?? '';
    $nombre = $data['name'] ?? 'Usuario';
    $email_verified = $data['email_verified'] ?? false;
    
    if ($email_verified !== "true" && $email_verified !== true) {
        set_flash_message("error", "El correo en esta cuenta de Google no está verificado.");
        header("Location: ../login.php");
        exit;
    }
    
    $conexion = obtener_conexion();
    
    $stmt = $conexion->prepare("SELECT * FROM usuarios WHERE correo = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Usuario existe, iniciar sesión
        $usuario = $result->fetch_assoc();
        session_regenerate_id(true);
        $rol_seguro = !empty(trim((string)$usuario["rol"])) ? strtolower(trim((string)$usuario["rol"])) : "cliente";
        
        $_SESSION["user"] = [
            "id" => $usuario["id"],
            "name" => $usuario["nombre_completo"],
            "username" => $usuario["usuario"],
            "email" => $email,
            "rol" => $rol_seguro,
        ];
        
        set_flash_message("success", "¡Hola de nuevo, " . htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') . "!");
        
    } else {
        // Usuario NO existe, crear cuenta automáticamente
        // Generar nombre de usuario temporal usando la primera parte del email
        $usuario_slug = explode('@', $email)[0];
        // Verificar si el slug ya existe, si sí, añadir números
        $check_usr = $conexion->prepare("SELECT id FROM usuarios WHERE usuario = ?");
        $check_usr->bind_param("s", $usuario_slug);
        $check_usr->execute();
        $res_usr = $check_usr->get_result();
        if ($res_usr->num_rows > 0) {
            $usuario_slug = $usuario_slug . random_int(100, 9999);
        }
        $check_usr->close();
        
        // Generar una contraseña ultra-segura al azar
        $bytes = random_bytes(24);
        $random_password = base64_encode($bytes);
        $hashed_password = password_hash($random_password, PASSWORD_DEFAULT);
        
        $insert_stmt = $conexion->prepare("INSERT INTO usuarios (nombre_completo, usuario, correo, password) VALUES (?, ?, ?, ?)");
        $insert_stmt->bind_param("ssss", $nombre, $usuario_slug, $email, $hashed_password);
        
        if ($insert_stmt->execute()) {
            $nuevo_id = $insert_stmt->insert_id;
            session_regenerate_id(true);
            $_SESSION["user"] = [
                "id" => $nuevo_id,
                "name" => $nombre,
                "username" => $usuario_slug,
                "email" => $email,
                "rol" => "cliente",
            ];
            set_flash_message("success", "¡Cuenta creada exitosamente con Google!");
        } else {
            set_flash_message("error", "Error al crear la cuenta en la plataforma.");
            header("Location: ../login.php");
            exit;
        }
        $insert_stmt->close();
    }
    
    $stmt->close();
    $conexion->close();
    
    $dest = $_SESSION['redirect_after_login'] ?? 'index.php';
    unset($_SESSION['redirect_after_login']);
    header("Location: ../" . ltrim($dest, '/'));
    exit;
    
} else {
    // Si acceden directamente al archivo
    header("Location: ../login.php");
    exit;
}
