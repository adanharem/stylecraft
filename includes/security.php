<?php
/**
 * Helpers centralizados de seguridad, entorno, CSRF, autenticación y validación de archivos.
 */

function load_env_file($path) {
    if (!is_file($path)) {
        return;
    }
    $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0) {
            continue;
        }
        $pos = strpos($line, '=');
        if ($pos === false) {
            continue;
        }
        $name = trim(substr($line, 0, $pos));
        $value = trim(substr($line, $pos + 1));
        if (strlen($value) >= 2 && (
            ($value[0] === '"' && $value[strlen($value) - 1] === '"') ||
            ($value[0] === "'" && $value[strlen($value) - 1] === "'")
        )) {
            $value = substr($value, 1, -1);
        }
        if ($name !== '' && !array_key_exists($name, $_ENV)) {
            $_ENV[$name] = $value;
            putenv("$name=$value");
        }
    }
}

function env_val($key, $default = '') {
    if (isset($_ENV[$key])) {
        return $_ENV[$key];
    }
    $val = getenv($key);
    return ($val !== false) ? $val : $default;
}

function send_security_headers() {
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

    $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    if ($is_https) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }

    $csp = implode('; ', [
        "default-src 'self'",
        "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://accounts.google.com https://sdk.mercadopago.com https://*.mercadopago.com https://*.mlstatic.com",
        "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com https://accounts.google.com",
        "font-src 'self' data: https://cdnjs.cloudflare.com https://fonts.gstatic.com",
        "img-src 'self' data: blob: https:",
        "connect-src 'self' https://cdn.jsdelivr.net https://api.mercadopago.com https://*.mercadopago.com https://*.mercadolibre.com https://accounts.google.com",
        "frame-src 'self' https://accounts.google.com https://*.mercadopago.com https://*.mercadopago.com.mx https://*.mercadolibre.com",
        "frame-ancestors 'self'",
        "object-src 'none'",
        "base-uri 'self'",
        "form-action 'self' https://accounts.google.com"
    ]);
    header("Content-Security-Policy: $csp");
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function asset_url($rel_path) {
    $clean = ltrim((string)$rel_path, '/');
    $full = __DIR__ . '/../' . $clean;
    $v = is_file($full) ? filemtime($full) : 1;
    return $clean . '?v=' . $v;
}

function asset_thumb($rel_path) {
    $clean = ltrim((string)$rel_path, '/');
    if (strpos($clean, 'static/img/') === 0 && strpos($clean, 'static/img/thumbs/') !== 0) {
        $stem = pathinfo($clean, PATHINFO_FILENAME);
        $thumb_rel = 'static/img/thumbs/' . $stem . '.webp';
        if (is_file(__DIR__ . '/../' . $thumb_rel)) {
            return $thumb_rel;
        }
    }
    return $clean;
}

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf_token($provided = null) {
    $session_token = $_SESSION['csrf_token'] ?? '';
    if ($session_token === '') {
        return false;
    }
    if ($provided === null) {
        $provided = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    }
    if (!is_string($provided) || $provided === '') {
        return false;
    }
    return hash_equals($session_token, $provided);
}

function require_csrf($is_json = false, $redirect_to = 'index.php') {
    if (verify_csrf_token()) {
        return;
    }
    if ($is_json) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'error' => 'Token de seguridad inválido. Recarga la página.', 'message' => 'Token de seguridad inválido. Recarga la página.']);
        exit;
    }
    if (function_exists('set_flash_message')) {
        set_flash_message('error', 'Tu sesión de seguridad expiró. Por favor intenta de nuevo.');
    }
    header('Location: ' . $redirect_to);
    exit;
}

function is_logged_in() {
    return isset($_SESSION['user']) && is_array($_SESSION['user']) && !empty($_SESSION['user']['id']);
}

function is_admin() {
    return is_logged_in()
        && isset($_SESSION['user']['rol'])
        && strtolower(trim((string)$_SESSION['user']['rol'])) === 'admin';
}

function require_auth($is_json = false, $redirect_to = 'login.php') {
    if (is_logged_in()) {
        return;
    }
    if ($is_json) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'error' => 'Debes iniciar sesión para continuar.', 'message' => 'No autorizado.']);
        exit;
    }
    header('Location: ' . $redirect_to);
    exit;
}

function require_admin($is_json = false, $redirect_to = '../index.php') {
    if (is_admin()) {
        return;
    }
    if ($is_json) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'error' => 'Acceso denegado.', 'message' => 'Acceso denegado.']);
        exit;
    }
    header('Location: ' . $redirect_to);
    exit;
}

function validar_password_segura($password) {
    return (bool)preg_match('/(?=.*[A-Z])(?=.*[!@#$&*_\-]).{8,}/', (string)$password);
}

/**
 * Valida una imagen subida verificando error, peso, MIME real (finfo) y dimensiones reales (getimagesize).
 * Devuelve ['ok' => true, 'ext' => string] o ['ok' => false, 'message' => string].
 */
function validar_imagen_subida($file, $max_bytes = 5242880, $allow_gif = false) {
    if (!is_array($file) || !isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'message' => 'Error al subir el archivo.'];
    }
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['ok' => false, 'message' => 'Archivo de subida inválido.'];
    }
    if (($file['size'] ?? 0) <= 0 || $file['size'] > $max_bytes) {
        $mb = round($max_bytes / (1024 * 1024), 1);
        return ['ok' => false, 'message' => "El archivo supera el límite permitido de {$mb} MB."];
    }

    $mime_map = [
        'image/png'  => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
    ];
    if ($allow_gif) {
        $mime_map['image/gif'] = 'gif';
    }

    $detected_mime = '';
    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detected_mime = (string)$finfo->file($file['tmp_name']);
    }

    $img_info = @getimagesize($file['tmp_name']);
    if ($img_info === false || empty($img_info['mime'])) {
        return ['ok' => false, 'message' => 'El archivo no es una imagen válida.'];
    }

    $mime = $detected_mime !== '' ? $detected_mime : $img_info['mime'];
    if (!isset($mime_map[$mime]) || $img_info['mime'] !== $mime) {
        return ['ok' => false, 'message' => 'Formato no permitido. Usa PNG, JPG o WEBP válido.'];
    }

    return ['ok' => true, 'ext' => $mime_map[$mime]];
}

/**
 * Calcula el precio autoritativo en el servidor para un artículo del carrito.
 */
function calcular_precio_articulo_servidor($base_id, $stickers_count, $bases_fallback = []) {
    $precio_base = null;
    $nombre_base = null;
    $img_frente = '';
    $img_espalda = '';

    try {
        $conn = obtener_conexion();
        $stmt = $conn->prepare("SELECT nombre, precio, img_frente, img_espalda FROM inventario_bases WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $base_id);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            $precio_base = (float)$row['precio'];
            $nombre_base = $row['nombre'];
            $img_frente = $row['img_frente'];
            $img_espalda = $row['img_espalda'];
        }
        $stmt->close();
        $conn->close();
    } catch (Exception $e) {
        // Fallback a $BASES si la consulta falla
    }

    if ($precio_base === null) {
        foreach ($bases_fallback as $b) {
            if ((int)$b['id'] === (int)$base_id) {
                $precio_base = (float)$b['precio'];
                $nombre_base = $b['nombre'];
                $img_frente = $b['img_frente'];
                $img_espalda = $b['img_espalda'];
                break;
            }
        }
    }

    if ($precio_base === null || $precio_base <= 0) {
        return null;
    }

    $extra_stickers = $stickers_count > 1 ? ($stickers_count - 1) * 20.0 : 0.0;
    return [
        'precio_base'  => $precio_base,
        'precio_total' => $precio_base + $extra_stickers,
        'nombre_base'  => $nombre_base,
        'img_frente'   => $img_frente,
        'img_espalda'  => $img_espalda,
    ];
}

function get_client_ip() {
    $candidates = [
        $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '',
        $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
    ];
    foreach ($candidates as $ip) {
        $ip = trim((string)$ip);
        if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }
    }
    return '127.0.0.1';
}

/**
 * Rate limiter con ventana deslizante y bloqueo de archivo para evitar fuerza bruta / spam.
 */
function rate_limit_check($bucket, $key, $max_attempts, $window_seconds, $consume = true) {
    $dir = __DIR__ . '/ratelimit';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $file = $dir . '/' . hash('sha256', $bucket . '|' . $key) . '.json';
    $now = time();
    $cutoff = $now - (int)$window_seconds;

    $fp = @fopen($file, 'c+');
    if (!$fp) {
        return ['allowed' => true, 'remaining' => $max_attempts, 'retry_after' => 0];
    }

    $allowed = true;
    $remaining = $max_attempts;
    $retry_after = 0;

    if (flock($fp, LOCK_EX)) {
        $raw = stream_get_contents($fp);
        $hits = json_decode($raw ?: '[]', true);
        if (!is_array($hits)) {
            $hits = [];
        }
        $hits = array_values(array_filter($hits, function ($ts) use ($cutoff) {
            return is_int($ts) && $ts > $cutoff;
        }));

        if (count($hits) >= $max_attempts) {
            $allowed = false;
            $remaining = 0;
            $oldest = min($hits);
            $retry_after = max(1, ($oldest + (int)$window_seconds) - $now);
        } else {
            if ($consume) {
                $hits[] = $now;
                ftruncate($fp, 0);
                rewind($fp);
                fwrite($fp, json_encode($hits));
                fflush($fp);
            }
            $remaining = max(0, $max_attempts - count($hits));
        }
        flock($fp, LOCK_UN);
    }
    fclose($fp);

    return ['allowed' => $allowed, 'remaining' => $remaining, 'retry_after' => $retry_after];
}

function rate_limit_reset($bucket, $key) {
    $file = __DIR__ . '/ratelimit/' . hash('sha256', $bucket . '|' . $key) . '.json';
    if (is_file($file)) {
        @unlink($file);
    }
}

function sanitizar_url_asset($url) {
    $url = trim((string)$url);
    if ($url === '' || strpos($url, '..') !== false || strpos($url, "\0") !== false) {
        return '';
    }
    if (strpos($url, 'static/img/') === 0 || strpos($url, 'static/uploads/') === 0) {
        return $url;
    }
    return '';
}

function sanitizar_css_pct_o_num($val, $fallback = '0%') {
    $val = trim((string)$val);
    if (preg_match('/^-?\d{1,4}(\.\d{1,4})?%$/', $val)) {
        return $val;
    }
    if (preg_match('/^-?\d{1,4}(\.\d{1,4})?(px)?$/', $val)) {
        return $val;
    }
    return $fallback;
}

function sanitizar_css_color($color, $fallback = '#ffffff') {
    $color = trim((string)$color);
    if (preg_match('/^#[0-9a-fA-F]{3,8}$/', $color)) {
        return $color;
    }
    if (preg_match('/^rgb\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*\)$/', $color)) {
        return $color;
    }
    return $fallback;
}

function sanitizar_lienzo_texto($txt) {
    if (!is_array($txt)) {
        return null;
    }
    $contenido = strip_tags(substr((string)($txt['contenido'] ?? ''), 0, 255));
    if (trim($contenido) === '') {
        return null;
    }
    $font = preg_replace('/[^a-zA-Z0-9\s,\'"\-]/', '', (string)($txt['fontFamily'] ?? 'Arial'));
    return [
        'contenido'   => $contenido,
        'color'       => sanitizar_css_color($txt['color'] ?? '#ffffff'),
        'fontFamily'  => $font !== '' ? substr($font, 0, 80) : 'Arial',
        'top'         => sanitizar_css_pct_o_num($txt['top'] ?? '20%'),
        'left'        => sanitizar_css_pct_o_num($txt['left'] ?? '40%'),
        'fontSize'    => sanitizar_css_pct_o_num($txt['fontSize'] ?? '30px', '30px'),
        'fontRatio'   => is_numeric($txt['fontRatio'] ?? null) ? (string)(float)$txt['fontRatio'] : null,
        'rotation'    => is_numeric($txt['rotation'] ?? null) ? round((float)$txt['rotation'], 2) : 0,
        'widthRatio'  => is_numeric($txt['widthRatio'] ?? null) ? (string)(float)$txt['widthRatio'] : null,
        'heightRatio' => is_numeric($txt['heightRatio'] ?? null) ? (string)(float)$txt['heightRatio'] : null,
    ];
}

function sanitizar_lienzo_lado($lado) {
    if (!is_array($lado)) {
        return ['texto' => null, 'textos_array' => [], 'elementos' => []];
    }
    $elementos = [];
    if (is_array($lado['elementos'] ?? null)) {
        foreach (array_slice($lado['elementos'], 0, 25) as $el) {
            if (!is_array($el)) continue;
            $url = sanitizar_url_asset($el['url'] ?? '');
            if ($url === '') continue;
            $elementos[] = [
                'id'       => preg_replace('/[^a-zA-Z0-9_\-]/', '', substr((string)($el['id'] ?? ''), 0, 64)),
                'nombre'   => strip_tags(substr((string)($el['nombre'] ?? 'Estampado'), 0, 120)),
                'url'      => $url,
                'top'      => sanitizar_css_pct_o_num($el['top'] ?? '30%'),
                'left'     => sanitizar_css_pct_o_num($el['left'] ?? '30%'),
                'width'    => sanitizar_css_pct_o_num($el['width'] ?? '35%'),
                'height'   => ($el['height'] ?? null) ? sanitizar_css_pct_o_num($el['height'], 'auto') : null,
                'rotation' => is_numeric($el['rotation'] ?? null) ? round((float)$el['rotation'], 2) : 0,
            ];
        }
    }

    $textos_array = [];
    if (is_array($lado['textos_array'] ?? null)) {
        foreach (array_slice($lado['textos_array'], 0, 15) as $t) {
            $clean_t = sanitizar_lienzo_texto($t);
            if ($clean_t !== null) {
                $textos_array[] = $clean_t;
            }
        }
    }

    return [
        'texto'        => sanitizar_lienzo_texto($lado['texto'] ?? null),
        'textos_array' => $textos_array,
        'elementos'    => $elementos,
    ];
}

function sanitizar_lienzo_metadata($raw) {
    if (!is_array($raw)) {
        return ['frente' => ['texto' => null, 'textos_array' => [], 'elementos' => []], 'espalda' => ['texto' => null, 'textos_array' => [], 'elementos' => []]];
    }
    return [
        'frente'  => sanitizar_lienzo_lado($raw['frente'] ?? []),
        'espalda' => sanitizar_lienzo_lado($raw['espalda'] ?? []),
    ];
}
