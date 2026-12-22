<?php
require_once '../config.php';
header('Content-Type: application/json');

require_admin(true);
require_csrf(true);

$action = $_POST['action'] ?? '';
$conexion = obtener_conexion();

if ($action === 'delete') {
    $table = $_POST['table'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    
    if (in_array($table, ['inventario_bases', 'inventario_items'])) {
        $stmt = $conexion->prepare("DELETE FROM $table WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => $conexion->error]);
        }
        $stmt->close();
    }
    exit;
}

if ($action === 'add_base') {
    $nombre = strip_tags(trim((string)($_POST['nombre'] ?? '')));
    $precio = floatval($_POST['precio'] ?? 0);
    if ($nombre === '' || $precio <= 0) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Nombre y precio válido son requeridos']);
        exit;
    }

    // Subir imágenes
    $frente = subir_imagen($_FILES['img_frente'] ?? []);
    $espalda = subir_imagen($_FILES['img_espalda'] ?? []);

    if ($frente && $espalda) {
        $stmt = $conexion->prepare("INSERT INTO inventario_bases (nombre, precio, img_frente, img_espalda) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("sdss", $nombre, $precio, $frente, $espalda);
        $stmt->execute();
        $stmt->close();
        echo json_encode(['status' => 'success']);
    } else {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Error subiendo imágenes']);
    }
    $conexion->close();
    exit;
}

if ($action === 'add_item') {
    $nombre = strip_tags(trim((string)($_POST['nombre'] ?? '')));
    $cat = strip_tags(trim((string)($_POST['categoria'] ?? '')));
    $tipo = in_array($_POST['tipo_prenda'] ?? 'ambas', ['ambas', 'claras', 'oscuras'], true) ? $_POST['tipo_prenda'] : 'ambas';
    $precio = max(0.0, floatval($_POST['precio_extra'] ?? 0));

    if ($nombre === '') {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Nombre requerido']);
        exit;
    }

    $url = subir_imagen($_FILES['file'] ?? []);

    if ($url) {
        $stmt = $conexion->prepare("INSERT INTO inventario_items (nombre, url, categoria, precio_extra, tipo_prenda) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssdds", $nombre, $url, $cat, $precio, $tipo);
        $stmt->execute();
        $stmt->close();
        echo json_encode(['status' => 'success']);
    } else {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Error subiendo imagen']);
    }
    $conexion->close();
    exit;
}

function subir_imagen($file) {
    $val = validar_imagen_subida($file, 5 * 1024 * 1024, true);
    if (!$val['ok']) return null;
    $name = bin2hex(random_bytes(16)) . '.' . $val['ext'];
    $dest = '../static/uploads/' . $name;
    if (move_uploaded_file($file['tmp_name'], $dest)) {
        return 'static/uploads/' . $name;
    }
    return null;
}
?>
