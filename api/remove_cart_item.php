<?php
require_once '../config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error']);
    exit;
}

require_csrf(true);

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (isset($data['index']) && (is_int($data['index']) || ctype_digit((string)$data['index']))) {
    $index = (int)$data['index'];
    if (isset($_SESSION['cart'][$index])) {
        array_splice($_SESSION['cart'], $index, 1);
        echo json_encode(['status' => 'success', 'cart' => $_SESSION['cart']]);
        exit;
    }
}

http_response_code(400);
echo json_encode(['status' => 'error']);
?>
