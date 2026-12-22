<?php
require_once '../config.php';
header('Content-Type: application/json');

require_auth(true);
require_csrf(true);

$input = json_decode(file_get_contents('php://input'), true);
$shipping = $input['shipping'] ?? [];
$cart = $_SESSION['cart'] ?? [];

if (empty($cart)) {
    http_response_code(400);
    echo json_encode(['error' => 'Carrito vacío']);
    exit;
}

$direccion = strip_tags(trim((string)($shipping['direccion'] ?? '')));
$ciudad    = strip_tags(trim((string)($shipping['ciudad'] ?? '')));
$cp        = trim((string)($shipping['cp'] ?? ''));
$telefono  = trim((string)($shipping['telefono'] ?? ''));

if (mb_strlen($direccion) < 10 || mb_strlen($ciudad) < 3 || !preg_match('/^\d{5}$/', $cp) || !preg_match('/^\d{10}$/', $telefono)) {
    http_response_code(400);
    echo json_encode(['error' => 'Datos de envío incompletos o inválidos.']);
    exit;
}

$clean_shipping = [
    'direccion' => substr($direccion, 0, 255),
    'ciudad'    => substr($ciudad, 0, 120),
    'cp'        => $cp,
    'telefono'  => $telefono,
];

// Verificar que hayan puesto sus keys de MP reales en .env
if (empty(MP_ACCESS_TOKEN) || MP_ACCESS_TOKEN === 'TU_ACCESS_TOKEN_AQUI') {
    http_response_code(400);
    echo json_encode(['error' => 'Pasarela de pago no configurada en el servidor.']);
    exit;
}

$items = [];
$total_esperado = 0.0;
foreach ($cart as $item) {
    $pricing = calcular_precio_articulo_servidor(
        (int)($item['id_base'] ?? 0),
        is_array($item['stickers'] ?? null) ? count($item['stickers']) : 0,
        $BASES
    );
    $unit_price = $pricing ? $pricing['precio_total'] : (float)($item['precio_total'] ?? 0);
    $nombre_base = $pricing ? $pricing['nombre_base'] : ($item['nombre_base'] ?? 'Playera');
    if ($unit_price <= 0) {
       http_response_code(400);
       echo json_encode(['error' => 'Error de validación: Precio <= 0']);
       exit;
    }
    $total_esperado += $unit_price;
    $items[] = [
        "title" => $nombre_base . " (StyleCraft)",
        "quantity" => 1,
        "unit_price" => $unit_price,
        "currency_id" => "MXN"
    ];
}

$external_reference = 'SC_' . (int)$_SESSION['user']['id'] . '_' . bin2hex(random_bytes(8));

// Save shipping and verification state into session AND server-side pending snapshot for webhook
$_SESSION['pending_shipping'] = $clean_shipping;
$_SESSION['pending_mp_ref']   = $external_reference;
$_SESSION['pending_mp_total'] = $total_esperado;

$pending_dir = dirname(__DIR__) . '/includes/pending_checkouts';
if (!is_dir($pending_dir)) {
    @mkdir($pending_dir, 0755, true);
}
foreach (glob($pending_dir . '/SC_*.json') ?: [] as $old_file) {
    if (filemtime($old_file) < time() - 172800) {
        @unlink($old_file);
    }
}
@file_put_contents(
    $pending_dir . '/' . $external_reference . '.json',
    json_encode([
        'external_reference' => $external_reference,
        'total' => $total_esperado,
        'cart' => $cart,
        'shipping' => $clean_shipping,
        'user' => [
            'id'    => (int)$_SESSION['user']['id'],
            'email' => (string)$_SESSION['user']['email'],
            'name'  => (string)$_SESSION['user']['name'],
        ],
        'created_at' => time(),
    ]),
    LOCK_EX
);

// Generate full URL
$is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$protocol = $is_https ? 'https' : 'http';
$base_dir = rtrim(str_replace('\\', '/', dirname($_SERVER['PHP_SELF'], 2)), '/');
$base_url = $protocol . '://' . $_SERVER['HTTP_HOST'] . $base_dir;

$back_success = $base_url . "/api/mp_success.php";
$back_failure = $base_url . "/mis_disenos.php?status=fail"; // Fallback return

$preferenceData = [
    "items" => $items,
    "external_reference" => $external_reference,
    "payer" => [
        "name" => explode(' ', trim((string)$_SESSION['user']['name']))[0],
        "email" => $_SESSION['user']['email']
    ],
    "back_urls" => [
        "success" => $back_success,
        "failure" => $back_failure,
        "pending" => $back_failure
    ],
    "auto_return" => "approved"
];
if (strpos($_SERVER['HTTP_HOST'], 'localhost') === false) {
    $preferenceData["notification_url"] = $base_url . "/api/mp_webhook.php";
}

$ch = curl_init("https://api.mercadopago.com/checkout/preferences");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($preferenceData));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "Authorization: Bearer " . MP_ACCESS_TOKEN
]);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code == 200 || $http_code == 201) {
    $mpResp = json_decode($response, true);
    echo json_encode(["id" => $mpResp['id']]);
} else {
    error_log("Error creando preferencia MP ($http_code): " . $response);
    http_response_code(500);
    echo json_encode(["error" => "No se pudo iniciar el pago con Mercado Pago."]);
}
?>
