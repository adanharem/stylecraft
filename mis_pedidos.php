<?php
require_once 'config.php';
require_once 'includes/layout.php';

if (!is_logged_in()) {
    set_flash_message("warning", "Inicia sesión para ver tus pedidos.");
    header("Location: login.php");
    exit;
}

$conexion = obtener_conexion();
$usuario_id = $_SESSION['user']['id'];

// Obtener pedidos del usuario (ordenados por ID descendente para traer los más nuevos primero)
$query_pedidos = "SELECT p.* FROM pedidos p WHERE p.usuario_id = ? ORDER BY p.id DESC";
$stmt = $conexion->prepare($query_pedidos);
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$res_pedidos = $stmt->get_result();

$pedidos = [];
while ($row = $res_pedidos->fetch_assoc()) {
    $pedidos[] = $row;
}
$stmt->close();

// Para cada pedido, obtener sus detalles
foreach ($pedidos as &$pedido) {
    $q_detalles = "SELECT d.*, b.nombre AS nombre_base 
                   FROM detalles_pedido d 
                   LEFT JOIN inventario_bases b ON d.base_id = b.id 
                   WHERE d.pedido_id = ?";
    $stmt_d = $conexion->prepare($q_detalles);
    $stmt_d->bind_param("i", $pedido['id']);
    $stmt_d->execute();
    $res_detalles = $stmt_d->get_result();
    
    $detalles = [];
    while ($d = $res_detalles->fetch_assoc()) {
        $d['img_frente'] = 'static/img/negra_frente.jpg';
        foreach ($BASES as $bcfg) {
            if ($bcfg['id'] == $d['base_id']) {
                $d['img_frente'] = $bcfg['img_frente'];
                break;
            }
        }
        $detalles[] = $d;
    }
    $pedido['detalles'] = $detalles;
    $stmt_d->close();
}

$conexion->close();
$mensajes = get_flash_messages();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title>StyleCraft | Mis Pedidos</title>
    <?php render_favicon_links(); ?>
    <link rel="manifest" href="manifest.json">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?= e(asset_url('static/css/style.css')) ?>">
    <script src="https://sdk.mercadopago.com/js/v2"></script>
    <script>window.MP_PUBLIC_KEY = '<?= e(MP_PUBLIC_KEY) ?>';</script>
    <style>
        body {
            background-color: #121212;
            color: #f4f4f4;
            background-image: radial-gradient(#222 1px, transparent 1px);
            background-size: 24px 24px;
        }
        .order-card {
            background: rgba(30, 30, 30, 0.6);
            backdrop-filter: blur(10px);
            border: 1px solid #333;
            border-radius: 15px;
            margin-bottom: 25px;
            overflow: hidden;
            transition: transform 0.3s ease;
        }
        .order-card:hover {
            border-color: var(--dorado);
            box-shadow: 0 10px 20px rgba(212, 175, 55, 0.1);
        }
        .order-header {
            background: rgba(0,0,0,0.3);
            border-bottom: 1px solid #333;
            padding: 15px 18px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: space-between;
            align-items: center;
        }
        .order-body {
            padding: 16px 18px;
        }
        .item-detail {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-start;
            gap: 12px 15px;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px dashed #444;
        }
        .item-detail:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }
        .item-img {
            width: 80px;
            height: 80px;
            object-fit: contain;
            background: rgba(255,255,255,0.05);
            border-radius: 10px;
            padding: 5px;
            flex-shrink: 0;
        }
        .status-badge {
            font-size: 0.78rem;
            padding: 4px 12px;
            border-radius: 20px;
            font-weight: bold;
            letter-spacing: 0.4px;
            display: inline-block;
            white-space: nowrap;
        }
        .status-pagado { background: rgba(212, 175, 55, 0.2); border: 1px solid var(--dorado); color: var(--dorado); }
        .status-enviado { background: rgba(40, 167, 69, 0.2); border: 1px solid #28a745; color: #28a745; }
        .status-cancelado { background: rgba(220, 53, 69, 0.2); border: 1px solid #dc3545; color: #dc3545; }
        .tracking-section { background: rgba(0,0,0,0.2); border: 1px solid rgba(212,175,55,0.1); border-radius: 12px; margin: 20px 0; padding: 16px; }
        .tracking-stepper { display: flex; justify-content: space-between; position: relative; margin: 24px 0 10px; }
        .tracking-stepper::before { content: ''; position: absolute; top: 15px; left: 0; width: 100%; height: 2px; background: rgba(255,255,255,0.1); z-index: 1; }
        .step { position: relative; z-index: 2; text-align: center; width: 25%; }
        .step-icon { width: 30px; height: 30px; background: #222; border: 2px solid #444; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 8px; color: #fff; font-size: 11px; }
        .step.active .step-icon { background: #d4af37; border-color: #d4af37; color: #000; box-shadow: 0 0 15px #d4af37; }
        .step.completed .step-icon { background: #2ecc71; border-color: #2ecc71; }
        .step-label { font-size: 10px; text-transform: uppercase; font-weight: 700; color: #9aa0aa; line-height: 1.2; }
        @media (max-width: 576px) {
            .order-header-meta { width: 100%; display: flex; align-items: center; justify-content: space-between; text-align: left !important; padding-top: 6px; border-top: 1px solid rgba(255,255,255,0.06); }
            .item-img { width: 64px; height: 64px; }
            .item-price-col { width: 100%; text-align: left !important; padding-left: 76px; }
        }
        .step.active .step-label { color: #d4af37; }
        .btn-track { background: #d4af37; color: #000; border: none; font-weight: 800; border-radius: 8px; padding: 10px 20px; transition: 0.3s; font-size: 12px; }
        .btn-track:hover { background: #e6c44a; transform: translateY(-1px); box-shadow: 0 4px 15px rgba(212,175,55,0.4); }

        /* Overlay de detalle de envío */
        .tracking-overlay { position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(0,0,0,0.85); backdrop-filter: blur(8px); z-index: 9999; display: flex; align-items: center; justify-content: center; animation: fadeInOverlay 0.3s ease; }
        @keyframes fadeInOverlay { from { opacity: 0; } to { opacity: 1; } }
        .tracking-popup { background: #1a1a1a; border: 1px solid #333; border-top: 4px solid #d4af37; border-radius: 16px; max-width: 480px; width: 90%; padding: 30px; box-shadow: 0 30px 80px rgba(0,0,0,0.8); animation: slideUpPopup 0.35s ease; }
        @keyframes slideUpPopup { from { transform: translateY(40px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        .popup-row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid rgba(255,255,255,0.06); }
        .popup-row:last-child { border-bottom: none; }
        .popup-label { color: #d4af37; font-size: 10px; text-transform: uppercase; font-weight: 800; letter-spacing: 1px; }
        .popup-value { color: #fff; font-weight: 700; font-size: 14px; text-align: right; max-width: 65%; word-break: break-word; }
        .popup-close { background: #d4af37; color: #000; border: none; font-weight: 800; border-radius: 50px; padding: 12px 35px; cursor: pointer; transition: 0.3s; font-size: 13px; }
        .popup-close:hover { background: #e6c44a; transform: scale(1.03); }
    </style>
</head>

<body>
    <!-- Luxury Preloader -->
    <div id="luxury-preloader">
        <div class="loader-logo">STYLECRAFT</div>
    </div>
    
    <?php render_flash_messages($mensajes); ?>
    <?php render_navigation('mis_pedidos', true); ?>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom border-light">
            <div class="d-flex align-items-center">
                <div class="bg-warning text-dark rounded-circle p-3 me-3 shadow-sm d-flex align-items-center justify-content-center" style="width: 55px; height: 55px;"><i class="fas fa-box-open fs-4"></i></div>
                <div>
                    <h2 class="fw-bold mb-0 text-white">Mis Pedidos</h2>
                    <p class="text-white-50 mb-0">Rastrea e inspecciona el historial de tus compras</p>
                </div>
            </div>
        </div>

        <div class="container-fluid px-0">
            <?php if (empty($pedidos)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-box-open fa-4x text-white-50 mb-4" style="opacity: 0.3;"></i>
                    <h4 class="text-white-50">Aún no tienes ningún pedido</h4>
                    <p class="text-muted">¡Anímate a crear tu primer diseño exclusivo!</p>
                    <a href="mis_disenos.php" class="btn btn-warning fw-bold rounded-pill px-4 mt-3">Comenzar a Diseñar</a>
                </div>
            <?php else: ?>
                <div class="row">
                    <div class="col-lg-10 col-xl-8">
                        <?php foreach ($pedidos as $pedido): ?>
                            <?php
                            $estado = $pedido['estado_pedido'];
                            $badge_class = 'status-pagado'; // Default
                            if (stripos($estado, 'enviado') !== false || stripos($estado, 'completado') !== false) $badge_class = 'status-enviado';
                            if (stripos($estado, 'cancelado') !== false) $badge_class = 'status-cancelado';
                            ?>
                            <div class="order-card">
                                <div class="order-header">
                                    <div class="min-w-0">
                                        <h5 class="mb-1 text-white fw-bold">Pedido #SC-<?= str_pad($pedido['id'], 5, '0', STR_PAD_LEFT) ?></h5>
                                        <small class="text-white-50 d-block text-break"><i class="fas fa-receipt me-1"></i> ID Transacción: <?= htmlspecialchars($pedido['transaccion_paypal_id']) ?></small>
                                    </div>
                                    <div class="text-end order-header-meta">
                                        <div class="status-badge <?= $badge_class ?> mb-sm-1">
                                            <?= htmlspecialchars($estado) ?>
                                        </div>
                                        <h5 class="text-warning fw-bold mb-0">$<?= number_format($pedido['total'], 2) ?> MXN</h5>
                                    </div>
                                </div>
                                <div class="order-body">
                                    <h6 class="text-white-50 mb-3 border-bottom border-secondary pb-2"><i class="fas fa-tshirt me-2"></i> Artículos del Pedido</h6>
                                    
                                    <?php foreach ($pedido['detalles'] as $item): ?>
                                    <div class="item-detail">
                                        <img src="<?= e(asset_thumb($item['img_frente'] ?? 'static/img/negra_frente.jpg')) ?>" loading="lazy" alt="Prenda" class="item-img shadow-sm">
                                        <div class="flex-grow-1 min-w-0">
                                            <h6 class="text-white fw-bold mb-1"><?= htmlspecialchars($item['nombre_base'] ?? 'Prenda') ?> <span class="badge bg-warning text-dark ms-1">Talla: <?= htmlspecialchars($item['talla'] ?? 'M') ?></span></h6>
                                            <p class="mb-1 small text-white-50">
                                                <strong class="text-light">Estampado:</strong> 
                                                <span class="text-warning fw-bold"><?= htmlspecialchars($item['stickers_usados'] ?: 'Diseño Base') ?></span>
                                            </p>
                                            <p class="mb-0 small text-white-50">
                                                <strong class="text-light">Frase:</strong> "<?= htmlspecialchars($item['texto_cliente'] ?: 'No incluye texto') ?>"
                                            </p>
                                        </div>
                                        <div class="text-end align-self-center item-price-col">
                                            <span class="fw-bold text-light">$<?= number_format($item['precio_final'], 2) ?> MXN</span>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                    
                                    <div class="tracking-section mt-3 p-3 rounded bg-black">
                                        <h6 class="text-dorado small fw-bold text-uppercase mb-3"><i class="fas fa-map-marker-alt me-2"></i> Seguimiento en tiempo real</h6>
                                        <?php
                                            // Calcular el nivel de progreso basado en el estado real
                                            $nivel = 1; // Por defecto: Pagado
                                            if (stripos($estado, 'Producción') !== false || stripos($estado, 'Preparando') !== false || stripos($estado, 'Pagado') !== false) {
                                                $nivel = 2; // En producción / Preparando
                                            }
                                            if (stripos($estado, 'Enviado') !== false) {
                                                $nivel = 3;
                                            }
                                            if (stripos($estado, 'Entregado') !== false || stripos($estado, 'Completado') !== false) {
                                                $nivel = 4;
                                            }
                                        ?>
                                        <div class="tracking-stepper">
                                            <div class="step completed">
                                                <div class="step-icon"><i class="fas fa-check"></i></div>
                                                <div class="step-label">Pagado</div>
                                            </div>
                                            <div class="step <?= $nivel == 2 ? 'active' : ($nivel > 2 ? 'completed' : '') ?>">
                                                <div class="step-icon"><i class="fas fa-industry"></i></div>
                                                <div class="step-label">En Producción</div>
                                            </div>
                                            <div class="step <?= $nivel == 3 ? 'active' : ($nivel > 3 ? 'completed' : '') ?>">
                                                <div class="step-icon"><i class="fas fa-truck"></i></div>
                                                <div class="step-label">Enviado</div>
                                            </div>
                                            <div class="step <?= $nivel == 4 ? 'active' : '' ?>">
                                                <div class="step-icon"><i class="fas fa-home"></i></div>
                                                <div class="step-label">Entregado</div>
                                            </div>
                                        </div>
                                        <?php 
                                            // Calcular fecha estimada usando la fecha real del pedido
                                            $fecha_base = !empty($pedido['fecha']) ? strtotime($pedido['fecha']) : time();
                                            $llegada_min = date('d \d\e M', strtotime('+5 days', $fecha_base));
                                            $llegada_max = date('d \d\e M', strtotime('+7 days', $fecha_base));
                                            $meses = ['Jan'=>'Ene', 'Feb'=>'Feb', 'Mar'=>'Mar', 'Apr'=>'Abr', 'May'=>'May', 'Jun'=>'Jun', 'Jul'=>'Jul', 'Aug'=>'Ago', 'Sep'=>'Sep', 'Oct'=>'Oct', 'Nov'=>'Nov', 'Dec'=>'Dic'];
                                            $llegada_min = strtr($llegada_min, $meses);
                                            $llegada_max = strtr($llegada_max, $meses);
                                            $fecha_pedido_fmt = date('d/m/Y \a \l\a\s H:i', $fecha_base);
                                        ?>
                                        <div class="mt-3 text-center w-100" style="border-bottom: 1px dashed rgba(255,255,255,0.1); padding-bottom: 10px; margin-bottom: 15px;">
                                            <p class="small text-white-50 mb-0">
                                                <i class="fas fa-calendar-alt" style="color: var(--dorado);"></i> Llega entre el <span class="fw-bold text-white"><?= $llegada_min ?></span> y el <span class="fw-bold text-white"><?= $llegada_max ?></span>
                                            </p>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <p class="small text-white-50 mb-0">Estado actual: <span class="text-white fw-bold"><?= htmlspecialchars($estado) ?></span></p>
                                            <button class="btn-track" onclick="mostrarDetalleEnvio(this)" 
                                                data-folio="SC-<?= str_pad($pedido['id'], 5, '0', STR_PAD_LEFT) ?>"
                                                data-estado="<?= htmlspecialchars($estado) ?>"
                                                data-fecha="<?= $fecha_pedido_fmt ?>"
                                                data-llegada="Entre el <?= $llegada_min ?> y el <?= $llegada_max ?>"
                                                data-direccion="<?= htmlspecialchars($pedido['direccion_envio']) ?>, <?= htmlspecialchars($pedido['ciudad']) ?>. CP: <?= htmlspecialchars($pedido['codigo_postal']) ?>"
                                                data-telefono="<?= htmlspecialchars($pedido['telefono_contacto']) ?>"
                                                data-transaccion="<?= htmlspecialchars($pedido['transaccion_paypal_id']) ?>">
                                                <i class="fas fa-search me-1"></i>VER DETALLE
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-4 pt-3 border-top border-secondary">
                                        <h6 class="text-white-50 mb-2"><i class="fas fa-truck me-2"></i> Información de Entrega</h6>
                                        <p class="mb-0 small text-light"><strong>Dirección:</strong> <?= htmlspecialchars($pedido['direccion_envio']) ?>, <?= htmlspecialchars($pedido['ciudad']) ?>. CP: <?= htmlspecialchars($pedido['codigo_postal']) ?></p>
                                        <p class="mb-0 small text-light"><strong>Contacto:</strong> <?= htmlspecialchars($pedido['telefono_contacto']) ?></p>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php render_cart_and_modals(false); ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= e(asset_url('static/js/main.js')) ?>"></script>
    <script src="<?= e(asset_url('static/js/luxury.js')) ?>"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            <?php if (isset($_SESSION['cart']) && count($_SESSION['cart']) > 0): ?>
                actualizarCarritoHTML(<?= json_encode($_SESSION['cart']) ?>);
            <?php endif; ?>
        });
        setTimeout(() => { document.querySelectorAll('.flash-msg').forEach(el => el.style.display = 'none'); }, 5000);

        function mostrarDetalleEnvio(btn) {
            // Eliminar overlay previo si existe
            const prev = document.querySelector('.tracking-overlay');
            if (prev) prev.remove();

            const folio = btn.dataset.folio;
            const estado = btn.dataset.estado;
            const fecha = btn.dataset.fecha;
            const llegada = btn.dataset.llegada;
            const direccion = btn.dataset.direccion;
            const telefono = btn.dataset.telefono;
            const transaccion = btn.dataset.transaccion;

            function escHtml(str) {
                const div = document.createElement('div');
                div.textContent = str ?? '';
                return div.innerHTML;
            }

            const overlay = document.createElement('div');
            overlay.className = 'tracking-overlay';
            overlay.innerHTML = `
                <div class="tracking-popup">
                    <div style="text-align: center; margin-bottom: 20px;">
                        <i class="fas fa-box-open" style="font-size: 28px; color: #d4af37;"></i>
                        <h5 style="color: #fff; font-weight: 800; margin: 10px 0 5px; letter-spacing: 1px;">Pedido #${escHtml(folio)}</h5>
                        <span style="background: rgba(212,175,55,0.15); border: 1px solid #d4af37; color: #d4af37; padding: 4px 16px; border-radius: 20px; font-size: 11px; font-weight: 800;">${escHtml(estado)}</span>
                    </div>
                    <div class="popup-row"><div><div class="popup-label">Fecha del Pedido</div></div><div class="popup-value">${escHtml(fecha)}</div></div>
                    <div class="popup-row"><div><div class="popup-label">Entrega Estimada</div></div><div class="popup-value">${escHtml(llegada)}</div></div>
                    <div class="popup-row"><div><div class="popup-label">Dirección de Envío</div></div><div class="popup-value">${escHtml(direccion)}</div></div>
                    <div class="popup-row"><div><div class="popup-label">Teléfono de Contacto</div></div><div class="popup-value">${escHtml(telefono)}</div></div>
                    <div class="popup-row"><div><div class="popup-label">ID Transacción</div></div><div class="popup-value" style="font-size: 11px; color: #d4af37;">${escHtml(transaccion)}</div></div>
                    <div style="text-align: center; margin-top: 25px;">
                        <button class="popup-close" onclick="this.closest('.tracking-overlay').remove()"><i class="fas fa-times me-2"></i>CERRAR</button>
                    </div>
                </div>
            `;
            // Cerrar al hacer click fuera del popup
            overlay.addEventListener('click', (e) => {
                if (e.target === overlay) overlay.remove();
            });
            document.body.appendChild(overlay);
        }
    </script>
</body>
</html>
