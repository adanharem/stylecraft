<?php
require_once '../config.php';
header('Content-Type: application/json');

require_auth(true);
require_csrf(true);

$rl_up = rate_limit_check('upload_img', (string)$_SESSION['user']['id'] . '|' . get_client_ip(), 20, 600, true);
if (!$rl_up['allowed']) {
    http_response_code(429);
    echo json_encode(['status' => 'error', 'message' => 'Has subido muchas imágenes seguidas. Espera unos minutos.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $val = validar_imagen_subida($_FILES['file'], 5 * 1024 * 1024, false);

    if (!$val['ok']) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => $val['message']]);
        exit;
    }

    $unique_filename = 'custom_' . bin2hex(random_bytes(16)) . '.' . $val['ext'];
    $dest_path = UPLOAD_DIR . $unique_filename;

    if (move_uploaded_file($_FILES['file']['tmp_name'], $dest_path)) {
        echo json_encode([
            'status' => 'success',
            'url' => 'static/uploads/' . $unique_filename
        ]);
        exit;
    }
}

http_response_code(400);
echo json_encode(['status' => 'error', 'message' => 'No se pudo procesar la imagen subida.']);
?>
