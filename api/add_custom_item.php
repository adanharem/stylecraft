<?php
require_once '../config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Método no permitido']);
    exit;
}

require_csrf(true);

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || !isset($data['id_base'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Datos incompletos o inválidos']);
    exit;
}

$base_id = (int)$data['id_base'];
$stickers_in = is_array($data['stickers'] ?? null) ? $data['stickers'] : [];
if (count($stickers_in) > 25) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Demasiados stickers en una sola prenda']);
    exit;
}

$clean_stickers = [];
foreach ($stickers_in as $stk) {
    if (!is_array($stk)) continue;
    $url = trim((string)($stk['url'] ?? ''));
    if ($url === '' || strpos($url, '..') !== false) continue;
    if (strpos($url, 'static/img/') !== 0 && strpos($url, 'static/uploads/') !== 0) {
        continue;
    }
    $clean_stickers[] = [
        'id'     => strip_tags(substr((string)($stk['id'] ?? ''), 0, 64)),
        'url'    => $url,
        'nombre' => strip_tags(substr((string)($stk['nombre'] ?? 'Estampado'), 0, 120)),
    ];
}

// Recalcular precio autoritativo en el servidor (nunca confiar en el cliente)
$pricing = calcular_precio_articulo_servidor($base_id, count($clean_stickers), $BASES);
if ($pricing === null) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Modelo base inválido']);
    exit;
}

$tallas_validas = ['CH', 'M', 'G', 'XL', '2XL'];
$talla = in_array($data['talla'] ?? 'M', $tallas_validas, true) ? $data['talla'] : 'M';

$texto = strip_tags(substr(trim((string)($data['texto'] ?? '')), 0, 255));
$tiene_texto = !empty($data['tiene_texto']) && $texto !== '';

$item = [
    'id_base'         => $base_id,
    'nombre_base'     => $pricing['nombre_base'],
    'img_frente'      => $pricing['img_frente'],
    'img_espalda'     => $pricing['img_espalda'],
    'precio_base'     => $pricing['precio_base'],
    'precio_total'    => $pricing['precio_total'],
    'talla'           => $talla,
    'stickers'        => $clean_stickers,
    'tiene_texto'     => $tiene_texto,
    'texto'           => $texto,
    'lienzo_metadata' => sanitizar_lienzo_metadata($data['lienzo_metadata'] ?? []),
];

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
$_SESSION['cart'][] = $item;

echo json_encode(['status' => 'success', 'cart' => $_SESSION['cart']]);
?>
