<?php
require_once '../config.php';
header('Content-Type: application/json');

require_admin(true);
require_csrf(true);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['design_file'])) {
    $file = $_FILES['design_file'];
    $val = validar_imagen_subida($file, 5 * 1024 * 1024, true);

    if (!$val['ok']) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => $val['message']]);
        exit;
    }

    // Guardar en static/img/ con nombre seguro basado en MIME real
    $safe_name = 'design_' . bin2hex(random_bytes(8)) . '.' . $val['ext'];
    $dest_path  = __DIR__ . '/../static/img/' . $safe_name;

    if (move_uploaded_file($file['tmp_name'], $dest_path)) {
        echo json_encode([
            'status' => 'success',
            'url'    => 'static/img/' . $safe_name,
            'nombre' => htmlspecialchars(pathinfo($file['name'], PATHINFO_FILENAME), ENT_QUOTES, 'UTF-8')
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'No se pudo guardar el archivo en el servidor.']);
    }
    exit;
}

http_response_code(400);
echo json_encode(['status' => 'error', 'message' => 'Petición inválida.']);
?>
