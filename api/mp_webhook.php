<?php
/**
 * Webhook oficial de Mercado Pago para garantizar registro de pedidos
 * incluso si el cliente cierra la pestaña antes de volver a mp_success.php.
 */
require_once __DIR__ . '/procesar_pedido.php';
header('Content-Type: application/json');

$raw_body = file_get_contents('php://input');
$payload  = json_decode($raw_body ?: '{}', true);

$topic = $_GET['topic'] ?? ($_GET['type'] ?? ($payload['type'] ?? ''));
$data_id = $_GET['data_id']
    ?? ($_GET['id'] ?? ($payload['data']['id'] ?? ''));

if ($topic !== 'payment' || !ctype_digit((string)$data_id)) {
    http_response_code(200);
    echo json_encode(['status' => 'ignored']);
    exit;
}

// Si MP_WEBHOOK_SECRET está configurado en .env, verificar firma HMAC x-signature
if (defined('MP_WEBHOOK_SECRET') && MP_WEBHOOK_SECRET !== '') {
    $sig_header = $_SERVER['HTTP_X_SIGNATURE'] ?? '';
    $req_id     = $_SERVER['HTTP_X_REQUEST_ID'] ?? '';
    $parts = [];
    foreach (explode(',', $sig_header) as $kv) {
        $kvp = explode('=', trim($kv), 2);
        if (count($kvp) === 2) {
            $parts[$kvp[0]] = $kvp[1];
        }
    }
    $ts = $parts['ts'] ?? '';
    $v1 = $parts['v1'] ?? '';
    if ($ts === '' || $v1 === '') {
        http_response_code(401);
        echo json_encode(['status' => 'invalid_signature']);
        exit;
    }
    $manifest = "id:{$data_id};request-id:{$req_id};ts:{$ts};";
    $expected_hmac = hash_hmac('sha256', $manifest, MP_WEBHOOK_SECRET);
    if (!hash_equals($expected_hmac, $v1)) {
        http_response_code(401);
        echo json_encode(['status' => 'signature_mismatch']);
        exit;
    }
}

// Consultar el pago real directamente contra Mercado Pago
$mp_res = consultar_pago_mercadopago($data_id);
if (!$mp_res['ok'] || !$mp_res['payment']) {
    http_response_code(502);
    echo json_encode(['status' => 'mp_lookup_failed']);
    exit;
}

$mp_payment = $mp_res['payment'];
if (($mp_payment['status'] ?? '') !== 'approved' || ($mp_payment['currency_id'] ?? '') !== 'MXN') {
    http_response_code(200);
    echo json_encode(['status' => 'not_approved']);
    exit;
}

$ext_ref = (string)($mp_payment['external_reference'] ?? '');
$pending_file = ruta_checkout_pendiente($ext_ref);
if (!$pending_file || !is_file($pending_file)) {
    // Ya fue procesado por mp_success.php o expiró
    http_response_code(200);
    echo json_encode(['status' => 'no_pending_snapshot']);
    exit;
}

$pending = json_decode((string)file_get_contents($pending_file), true);
if (!is_array($pending) || empty($pending['cart']) || empty($pending['shipping']) || empty($pending['user']['id'])) {
    http_response_code(200);
    echo json_encode(['status' => 'invalid_snapshot']);
    exit;
}

$paid_amount = (float)($mp_payment['transaction_amount'] ?? 0);
if ($paid_amount < ((float)$pending['total'] - 0.01)) {
    error_log("MP Webhook amount mismatch for payment=$data_id");
    http_response_code(400);
    echo json_encode(['status' => 'amount_mismatch']);
    exit;
}

$resultado = procesar_pedido(
    (string)$data_id,
    $pending['cart'],
    $pending['shipping'],
    'Mercado Pago Webhook',
    $pending['user']
);

if ($resultado['success']) {
    limpiar_checkout_pendiente($ext_ref);
    http_response_code(200);
    echo json_encode(['status' => 'processed', 'pedido_id' => $resultado['pedido_id']]);
} else {
    error_log("MP Webhook order error for payment=$data_id: " . $resultado['message']);
    http_response_code(500);
    echo json_encode(['status' => 'error']);
}
