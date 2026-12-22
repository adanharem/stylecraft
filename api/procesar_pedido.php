<?php
/**
 * Función centralizada para procesar pedidos.
 * Usada por mp_success.php (y cualquier pasarela futura).
 * Elimina código duplicado y garantiza consistencia.
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../mail.php';

/**
 * Estados de pedido estandarizados.
 * Usados en todo el sistema (checkout, tracking, producción).
 */
define('ESTADO_EN_PRODUCCION', 'En Producción');
define('ESTADO_ENVIADO', 'Enviado');
define('ESTADO_ENTREGADO', 'Entregado');
define('ESTADO_CANCELADO', 'Cancelado');

/**
 * Consulta un pago directamente en la API oficial de Mercado Pago.
 */
function consultar_pago_mercadopago($payment_id) {
    if ($payment_id === '' || !ctype_digit((string)$payment_id)) {
        return ['ok' => false, 'http_code' => 400, 'payment' => null];
    }
    $ch = curl_init("https://api.mercadopago.com/v1/payments/" . urlencode((string)$payment_id));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer " . MP_ACCESS_TOKEN,
        "Content-Type: application/json"
    ]);
    $raw = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http !== 200 || !$raw) {
        return ['ok' => false, 'http_code' => $http, 'payment' => null];
    }
    $decoded = json_decode($raw, true);
    return ['ok' => is_array($decoded), 'http_code' => $http, 'payment' => is_array($decoded) ? $decoded : null];
}

function ruta_checkout_pendiente($external_reference) {
    if (!preg_match('/^SC_\d+_[a-f0-9]{16}$/', (string)$external_reference)) {
        return null;
    }
    return dirname(__DIR__) . '/includes/pending_checkouts/' . $external_reference . '.json';
}

function limpiar_checkout_pendiente($external_reference) {
    $path = ruta_checkout_pendiente($external_reference);
    if ($path && is_file($path)) {
        @unlink($path);
    }
}

/**
 * Procesa un pedido completo: inserta en BD, descuenta stock, envía correo.
 *
 * @param string     $payment_id    ID de la transacción del proveedor de pago
 * @param array      $cart          Carrito de compras
 * @param array      $shipping      Datos de envío ['direccion', 'ciudad', 'cp', 'telefono']
 * @param string     $metodo_pago   Identificador del método (ej: 'Mercado Pago')
 * @param array|null $user_override Datos de usuario cuando se llama desde webhook sin sesión
 * @return array ['success' => bool, 'pedido_id' => int|null, 'message' => string]
 */
function procesar_pedido($payment_id, $cart, $shipping, $metodo_pago = 'Mercado Pago', $user_override = null) {
    if (empty($cart) || empty($shipping) || empty($payment_id)) {
        return ['success' => false, 'pedido_id' => null, 'message' => 'Faltan datos de envío, carrito vacío o sin ID de transacción.'];
    }

    $user_data = is_array($user_override) ? $user_override : ($_SESSION['user'] ?? null);
    if (!is_array($user_data) || empty($user_data['id'])) {
        return ['success' => false, 'pedido_id' => null, 'message' => 'Usuario no autenticado.'];
    }

    $conexion = obtener_conexion();
    $conexion->begin_transaction();

    try {
        // Idempotencia: evitar pedidos duplicados si el callback se recarga o repite el payment_id
        $stmt_dup = $conexion->prepare("SELECT id FROM pedidos WHERE transaccion_paypal_id = ? LIMIT 1");
        $stmt_dup->bind_param("s", $payment_id);
        $stmt_dup->execute();
        $res_dup = $stmt_dup->get_result();
        if ($existing = $res_dup->fetch_assoc()) {
            $stmt_dup->close();
            $conexion->rollback();
            if (!is_array($user_override)) {
                unset($_SESSION['cart']);
            }
            return ['success' => true, 'pedido_id' => (int)$existing['id'], 'message' => "¡Pago recibido! Folio: #" . (int)$existing['id']];
        }
        $stmt_dup->close();

        $usuario_id = (int)$user_data['id'];
        $correo_cliente = (string)$user_data['email'];
        $nombre_cliente = (string)$user_data['name'];

        // Calcular total del pedido
        $total_pedido = 0;
        foreach ($cart as $item) {
            $precio = floatval($item['precio_total']);
            if ($precio <= 0) {
                throw new Exception("Error de validación: Precio de artículo inválido.");
            }
            $total_pedido += $precio;
        }

        if ($total_pedido <= 0) {
            throw new Exception("Error de validación: Total del pedido inválido.");
        }

        // Insertar pedido principal
        $estado = ESTADO_EN_PRODUCCION;
        $stmt = $conexion->prepare(
            "INSERT INTO pedidos (usuario_id, total, direccion_envio, ciudad, codigo_postal, telefono_contacto, estado_pedido, transaccion_paypal_id) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("idssssss", $usuario_id, $total_pedido, $shipping['direccion'], $shipping['ciudad'], $shipping['cp'], $shipping['telefono'], $estado, $payment_id);
        $stmt->execute();
        $pedido_id = $conexion->insert_id;
        $stmt->close();

        // Insertar detalles por cada artículo
        foreach ($cart as $item) {
            $base_id = $item['id_base'];
            $talla   = $item['talla'] ?? 'N/A';
            $texto   = $item['tiene_texto'] ? substr($item['texto'], 0, 255) : "Sin texto";

            $stickers = "Sin estampados";
            if (!empty($item['stickers'])) {
                $nombres = [];
                foreach ($item['stickers'] as $s) {
                    $nombres[] = $s['nombre'];
                }
                $stickers = implode(", ", $nombres);
            }

            $config_lienzo = json_encode($item['lienzo_metadata'] ?? []);

            // Descontar stock
            $stmt_stock = $conexion->prepare("UPDATE inventario_bases SET stock = stock - 1 WHERE id = ? AND stock > 0");
            $stmt_stock->bind_param("i", $base_id);
            $stmt_stock->execute();

            if ($stmt_stock->affected_rows == 0) {
                throw new Exception('Sin stock de "' . ($item['nombre_base'] ?? 'Base #' . $base_id) . '".');
            }
            $stmt_stock->close();

            // Insertar detalle
            $stmt_det = $conexion->prepare(
                "INSERT INTO detalles_pedido (pedido_id, base_id, texto_cliente, stickers_usados, configuracion_lienzo, precio_final, talla) 
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt_det->bind_param("iisssds", $pedido_id, $base_id, $texto, $stickers, $config_lienzo, $item['precio_total'], $talla);
            $stmt_det->execute();
            $stmt_det->close();
        }

        $conexion->commit();

        // Limpiar carrito solo si hay sesión web activa
        if (!is_array($user_override)) {
            unset($_SESSION['cart']);
        }

        // Enviar correo (no bloqueante conceptualmente; si falla, el pedido ya se guardó)
        try {
            enviar_correo_confirmacion(
                $correo_cliente,
                explode(' ', $nombre_cliente)[0],
                $pedido_id,
                $total_pedido,
                $shipping['ciudad'],
                $cart
            );
        } catch (Exception $mailErr) {
            error_log("Error enviando correo para pedido #$pedido_id: " . $mailErr->getMessage());
        }

        return ['success' => true, 'pedido_id' => $pedido_id, 'message' => "¡Pago recibido! Folio: #$pedido_id"];

    } catch (Exception $e) {
        if ($conexion) {
            $conexion->rollback();
        }
        return ['success' => false, 'pedido_id' => null, 'message' => $e->getMessage()];
    } finally {
        if ($conexion) {
            $conexion->close();
        }
    }
}
?>
