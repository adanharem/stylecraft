<?php
/**
 * Callback de Mercado Pago tras pago aprobado.
 * Verifica el pago directamente contra la API oficial de Mercado Pago antes de registrar el pedido.
 */
require_once __DIR__ . '/procesar_pedido.php';

require_auth(false, '../login.php');

$payment_id = trim((string)($_GET['payment_id'] ?? ''));
$status_qs  = trim((string)($_GET['status'] ?? ''));

if ($payment_id === '' || !ctype_digit($payment_id) || $status_qs !== 'approved') {
    set_flash_message("error", "Pago no completado o inválido.");
    header("Location: ../mis_disenos.php");
    exit;
}

$cart = $_SESSION['cart'] ?? [];
$shipping = $_SESSION['pending_shipping'] ?? [];

// Si recargan la página de éxito y ya no hay carrito
if (empty($cart) || empty($shipping)) {
    header("Location: ../mis_pedidos.php");
    exit;
}

// Verificar estado REAL del pago directamente con la API de Mercado Pago
$mp_res = consultar_pago_mercadopago($payment_id);
if (!$mp_res['ok'] || !$mp_res['payment']) {
    error_log("MP verify failed ({$mp_res['http_code']}) for payment_id=$payment_id");
    set_flash_message("error", "No pudimos confirmar tu pago con Mercado Pago. Si se realizó el cargo, contáctanos con tu ID: $payment_id.");
    header("Location: ../mis_disenos.php");
    exit;
}

$mp_payment = $mp_res['payment'];
if (($mp_payment['status'] ?? '') !== 'approved') {
    set_flash_message("error", "El pago no figura como aprobado en Mercado Pago.");
    header("Location: ../mis_disenos.php");
    exit;
}

$expected_ref = $_SESSION['pending_mp_ref'] ?? '';
if ($expected_ref !== '') {
    $actual_ref = (string)($mp_payment['external_reference'] ?? '');
    if ($actual_ref === '' || !hash_equals($expected_ref, $actual_ref)) {
        error_log("MP external_reference mismatch for payment_id=$payment_id");
        set_flash_message("error", "Referencia de pago inválida.");
        header("Location: ../mis_disenos.php");
        exit;
    }
}

$expected_total = 0.0;
foreach ($cart as $item) {
    $expected_total += (float)($item['precio_total'] ?? 0);
}
$paid_amount = (float)($mp_payment['transaction_amount'] ?? 0);
if (($mp_payment['currency_id'] ?? '') !== 'MXN' || $paid_amount < ($expected_total - 0.01)) {
    error_log("MP amount/currency mismatch for payment_id=$payment_id: paid=$paid_amount expected=$expected_total");
    set_flash_message("error", "El monto pagado no coincide con el total del carrito.");
    header("Location: ../mis_disenos.php");
    exit;
}

// Procesar el pedido con la función centralizada
$resultado = procesar_pedido($payment_id, $cart, $shipping, 'Mercado Pago');

if ($resultado['success']) {
    if ($expected_ref !== '') {
        limpiar_checkout_pendiente($expected_ref);
    }
    unset($_SESSION['pending_shipping'], $_SESSION['pending_mp_ref'], $_SESSION['pending_mp_total']);
    set_flash_message("success", "¡Pago exitoso con Mercado Pago! Folio: #" . $resultado['pedido_id']);
} else {
    set_flash_message("danger", "Error procesando pedido: " . $resultado['message'] . " — ID Pago MP: $payment_id. Guarda este ID.");
}

header("Location: ../mis_pedidos.php");
exit;
?>
