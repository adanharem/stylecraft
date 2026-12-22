<?php
require_once '../config.php';
require_once '../mail.php';
require_admin(false, '../index.php');

$conexion = obtener_conexion();

$estados_disponibles = [
    'En Producción',
    'Enviado',
    'Entregado',
    'Cancelado',
];

// Actualizar estado de un pedido (POST + CSRF + notificación por correo)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_estado'])) {
    require_csrf(false, 'produccion.php');
    $pedido_id_upd = (int)($_POST['pedido_id'] ?? 0);
    $nuevo_estado  = trim((string)($_POST['estado_pedido'] ?? ''));
    $guia_envio    = substr(strip_tags(trim((string)($_POST['guia_envio'] ?? ''))), 0, 120);

    if ($pedido_id_upd > 0 && in_array($nuevo_estado, $estados_disponibles, true)) {
        $stmt_info = $conexion->prepare("
            SELECT p.estado_pedido, u.correo, u.nombre_completo
            FROM pedidos p JOIN usuarios u ON p.usuario_id = u.id
            WHERE p.id = ? LIMIT 1
        ");
        $stmt_info->bind_param("i", $pedido_id_upd);
        $stmt_info->execute();
        $info_row = $stmt_info->get_result()->fetch_assoc();
        $stmt_info->close();

        $stmt_upd = $conexion->prepare("UPDATE pedidos SET estado_pedido = ? WHERE id = ?");
        $stmt_upd->bind_param("si", $nuevo_estado, $pedido_id_upd);
        $stmt_upd->execute();
        $stmt_upd->close();

        $msg_res = "Pedido #$pedido_id_upd actualizado a \"$nuevo_estado\".";
        $estado_prev = $info_row['estado_pedido'] ?? '';
        $correo_cli  = trim((string)($info_row['correo'] ?? ''));
        $nombre_cli  = trim((string)($info_row['nombre_completo'] ?? 'Cliente'));

        if ($info_row && filter_var($correo_cli, FILTER_VALIDATE_EMAIL)
            && ($nuevo_estado !== $estado_prev || $guia_envio !== '')
            && in_array($nuevo_estado, ['Enviado', 'Entregado', 'Cancelado'], true)) {
            $enviado_ok = enviar_correo_estado_pedido($correo_cli, explode(' ', $nombre_cli)[0], $pedido_id_upd, $nuevo_estado, $guia_envio);
            $msg_res .= $enviado_ok ? " Cliente notificado por correo." : " (No se pudo enviar notificación por correo).";
        }

        set_flash_message('success', $msg_res);
    }
    $redir_filter = isset($_GET['estado']) && $_GET['estado'] !== '' ? '?estado=' . urlencode($_GET['estado']) : '';
    header("Location: produccion.php" . $redir_filter);
    exit;
}

$filtro_estado = trim((string)($_GET['estado'] ?? ''));
$ver_todos = (($_GET['ver'] ?? '') === 'todos');
$limit_sql = $ver_todos ? '' : ' LIMIT 30';

if ($filtro_estado !== '' && in_array($filtro_estado, $estados_disponibles, true)) {
    $stmt_ord = $conexion->prepare("
        SELECT p.id as pedido_id, u.nombre_completo as cliente, p.direccion_envio, p.ciudad, p.codigo_postal, p.telefono_contacto, p.estado_pedido, p.transaccion_paypal_id, p.fecha,
               d.base_id, d.precio_final, d.configuracion_lienzo, d.talla, d.stickers_usados, d.texto_cliente
        FROM pedidos p JOIN usuarios u ON p.usuario_id = u.id JOIN detalles_pedido d ON p.id = d.pedido_id
        WHERE p.estado_pedido = ?
        ORDER BY p.id DESC{$limit_sql}
    ");
    $stmt_ord->bind_param("s", $filtro_estado);
    $stmt_ord->execute();
    $result = $stmt_ord->get_result();
} else {
    $filtro_estado = '';
    $result = $conexion->query("
        SELECT p.id as pedido_id, u.nombre_completo as cliente, p.direccion_envio, p.ciudad, p.codigo_postal, p.telefono_contacto, p.estado_pedido, p.transaccion_paypal_id, p.fecha,
               d.base_id, d.precio_final, d.configuracion_lienzo, d.talla, d.stickers_usados, d.texto_cliente
        FROM pedidos p JOIN usuarios u ON p.usuario_id = u.id JOIN detalles_pedido d ON p.id = d.pedido_id ORDER BY p.id DESC{$limit_sql}
    ");
}

$ordenes = [];
$total_ganancias = 0;
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $row['configuracion_lienzo'] = json_decode($row['configuracion_lienzo'], true) ?: [];
        $base_info = null;
        foreach ($BASES as $b) {
            if ($b['id'] == $row['base_id']) {
                $base_info = $b;
                break;
            }
        }
        if ($base_info) {
            $row['modelo_base'] = $base_info['nombre'];
            $row['img_frente'] = '../' . $base_info['img_frente'];
            $row['img_espalda'] = '../' . $base_info['img_espalda'];
        }
        $total_ganancias += floatval($row['precio_final']);
        $ordenes[] = $row;
    }
}
if (isset($stmt_ord)) $stmt_ord->close();
$conexion->close();
$mensajes = get_flash_messages();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StyleCraft | Panel de Producción</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="../favicon.ico?v=1">
    <link rel="icon" type="image/png" sizes="32x32" href="../static/img/icon-32.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Abril+Fatface&family=Anton&family=Bangers&family=Bebas+Neue&family=Carter+One&family=Caveat&family=Cinzel&family=Comic+Neue&family=Creepster&family=Dancing+Script&family=Fredoka+One&family=Indie+Flower&family=Lato&family=Lobster&family=Monoton&family=Montserrat&family=Open+Sans&family=Orbitron&family=Oswald&family=Pacifico&family=Patua+One&family=Permanent+Marker&family=Playfair+Display&family=Poppins&family=Press+Start+2P&family=Raleway&family=Righteous&family=Roboto&family=Satisfy&family=Shadows+Into+Light&family=Special+Elite&display=swap"
        rel="stylesheet">

    <style>
        :root {
            --dorado: #d4af37;
            --negro: #121212;
            --oscuro-card: #1e1e1e;
        }

        body {
            background-color: var(--negro);
            color: #e6edf3;
            font-family: 'Inter', 'Segoe UI', system-ui, sans-serif;
            overflow-x: hidden;
        }

        .admin-card {
            background-color: var(--oscuro-card);
            border: 1px solid #333;
            border-radius: 18px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.6);
            margin-bottom: 32px;
        }

        .text-dorado {
            color: var(--dorado) !important;
        }

        .render-box {
            position: relative;
            width: 100%;
            max-width: 550px;
            aspect-ratio: 11 / 10;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 15px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #444;
        }

        .render-box img.base-img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .canvas-layer {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
        }

        .cloned-stamp {
            position: absolute;
            mix-blend-mode: multiply;
            pointer-events: none;
            transform-origin: top left;
        }

        .cloned-text,
        .cloned-text-dinamico {
            position: absolute;
            font-weight: bold;
            white-space: nowrap;
            transform-origin: top left;
        }

        .is-photo,
        .foto-propia {
            mix-blend-mode: normal !important;
        }

        .sticker-invertido {
            mix-blend-mode: screen !important;
            filter: invert(100%);
        }

        .finance-summary {
            background: linear-gradient(90deg, rgba(212, 175, 55, 0.1), rgba(0, 0, 0, 0));
            border-left: 4px solid var(--dorado);
            padding: 15px 25px;
            border-radius: 10px;
            margin-bottom: 30px;
        }

        .compact-specs {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 22px;
        }

        .spec-window {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--dorado);
            border-radius: 10px;
            padding: 8px 14px;
            flex: 1 1 140px;
            min-width: 0;
            word-break: break-word;
        }

        .spec-window label {
            color: var(--dorado);
            font-size: 0.65rem;
            text-transform: uppercase;
            font-weight: 800;
            display: block;
            margin-bottom: 2px;
        }

        .spec-window .value {
            font-size: 0.92rem;
            font-weight: bold;
            color: #fff;
        }

        .talla-window {
            background: var(--dorado);
            color: #000;
            flex: 0 0 78px;
            max-width: 84px;
            text-align: center;
        }

        .logistics-col {
            border-bottom: 1px solid #444;
            padding-bottom: 10px;
        }
        .logistics-col:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
        @media (min-width: 768px) {
            .logistics-col {
                border-bottom: none;
                border-right: 1px solid #444;
                padding-bottom: 0;
            }
            .logistics-col:last-child {
                border-right: none;
            }
        }

        .talla-window label {
            color: #000;
        }

        .talla-window .value {
            color: #000;
            font-size: 1.5rem;
        }

        /* PRINT STYLES - REFINAMIENTO INDIVIDUAL */
        @media print {
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            @page {
                size: portrait;
                margin: 0.2cm;
            }

            body {
                background: #fff !important;
            }

            header,
            nav,
            .d-flex.justify-content-between,
            .btn,
            button,
            form,
            select,
            .badge.bg-warning,
            .finance-summary {
                display: none !important;
            }

            body>*:not(.container-fluid) {
                display: none !important;
            }

            .container-fluid {
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
            }

            .row.g-5>div:not(.print-me-wrapper) {
                display: none !important;
            }

            .admin-card {
                background: #fff !important;
                color: #000 !important;
                border: none !important;
                box-shadow: none !important;
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
            }

            /* Forzando visibilidad extrema para los datos */
            h3,
            h4,
            h5,
            .fs-5,
            .small,
            p,
            span,
            code {
                color: #000 !important;
                font-weight: 900 !important;
                opacity: 1 !important;
            }

            .row.mb-3 h4.text-uppercase {
                font-size: 1.8rem !important;
                color: #000 !important;
            }

            .text-dorado {
                color: #000 !important;
                font-weight: 900 !important;
                border-bottom: 2px solid var(--dorado) !important;
            }

            .logistics-box {
                background: #fff !important;
                border: 3px solid var(--dorado) !important;
                color: #000 !important;
                display: flex !important;
                flex-direction: row !important;
                margin-bottom: 20px !important;
            }

            .logistics-box>div {
                flex: 1 !important;
                border-right: 2px solid #ddd !important;
                padding: 10px !important;
            }

            .logistics-box>div p,
            .logistics-box>div span,
            .logistics-box>div code {
                color: #000 !important;
                font-weight: 900 !important;
            }

            /* Agrandamos playeras para ocupar espacio blanco */
            .render-box {
                width: 420px !important;
                height: auto !important;
                aspect-ratio: 11 / 10 !important;
                margin: 15px auto !important;
                border: 2px solid #ddd !important;
                background: #f8f8f8 !important;
                position: relative !important;
                overflow: hidden !important;
            }

            .spec-window {
                background: #fff !important;
                border: 2px solid var(--dorado) !important;
                padding: 5px !important;
            }

            .spec-window .value {
                color: #000 !important;
                font-weight: 900 !important;
                font-size: 1rem !important;
            }

            .print-only {
                display: block !important;
                visibility: visible !important;
            }

            .row.g-4.pt-3 {
                display: flex !important;
                flex-wrap: nowrap !important;
            }

            .col-xl-6 {
                width: 50% !important;
                flex: 0 0 50% !important;
            }
        }

        .print-only {
            display: none;
        }
    </style>
</head>

<body>
    <div class="container-fluid py-3 py-md-4 px-3 px-md-5">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 border-bottom border-secondary pb-3 gap-3">
            <div>
                <h2 class="fw-bold text-dorado mb-0 fs-3">StyleCraft | Central de Producción</h2>
                <p class="text-white-50 mb-0 small">Gestión de calidad y acabados premium.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="inventario.php" class="btn btn-sm btn-warning fw-bold px-3"><i class="fas fa-boxes-stacked me-1"></i>
                    Inventario</a>
                <a href="finanzas.php" class="btn btn-sm btn-outline-warning fw-bold px-3"><i
                        class="fas fa-chart-line me-1"></i> Ganancias</a>
                <a href="../index.php" class="btn btn-sm btn-outline-light fw-bold px-3"><i class="fas fa-store me-1"></i>
                    Tienda</a>
            </div>
        </div>

        <div class="finance-summary d-flex flex-wrap justify-content-between align-items-center gap-3 p-3 p-md-4">
            <div class="d-flex flex-wrap align-items-center gap-3 gap-md-5">
                <div>
                    <small class="text-white-50 d-block text-uppercase fw-bold">Ventas Totales</small>
                    <h4 class="text-success fw-bold mb-0 text-uppercase">$<?= number_format($total_ganancias, 2) ?> MXN</h4>
                </div>
                <div>
                    <small class="text-white-50 d-block text-uppercase fw-bold">Pedidos Mostrados</small>
                    <h4 class="text-dorado fw-bold mb-0 text-uppercase"><?= count($ordenes) ?> Unidades</h4>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="produccion.php" class="btn btn-sm <?= $filtro_estado === '' && !$ver_todos ? 'btn-warning fw-bold' : 'btn-outline-secondary text-white' ?>">Recientes (30)</a>
                <?php foreach ($estados_disponibles as $est): ?>
                    <a href="produccion.php?estado=<?= urlencode($est) ?><?= $ver_todos ? '&ver=todos' : '' ?>"
                       class="btn btn-sm <?= $filtro_estado === $est ? 'btn-warning fw-bold' : 'btn-outline-secondary text-white' ?>">
                        <?= e($est) ?>
                    </a>
                <?php endforeach; ?>
                <?php if (!$ver_todos): ?>
                    <a href="produccion.php?<?= $filtro_estado !== '' ? 'estado=' . urlencode($filtro_estado) . '&' : '' ?>ver=todos"
                       class="btn btn-sm btn-outline-info">Ver todos</a>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($mensajes)): ?>
            <?php foreach ($mensajes as $m): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?= e($m['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <div class="row g-3 g-md-5">
            <?php if (empty($ordenes)): ?>
                <div class="col-12 text-center py-5 text-white-50">
                    <i class="fas fa-inbox fa-3x mb-3 opacity-25"></i>
                    <p class="mb-0">No hay pedidos con este filtro.</p>
                </div>
            <?php endif; ?>
            <?php foreach ($ordenes as $orden): ?>
                <div class="col-12 order-wrapper-<?= (int)$orden['pedido_id'] ?>">
                    <div class="admin-card p-3 p-md-4" id="card-<?= (int)$orden['pedido_id'] ?>">

                        <div class="text-center mb-3 print-only">
                            <img src="../static/img/Logo.png" style="width: 70px;">
                            <h5 class="fw-bold mt-1 text-uppercase" style="color: #000; letter-spacing: 2px;">Recibo de
                                Producción</h5>
                            <div style="border-top: 3px solid var(--dorado); margin: 5px 0;"></div>
                        </div>

                        <div class="row mb-3 align-items-center">
                            <div class="col-md-4">
                                <span class="badge bg-warning text-dark mb-1">Orden #<?= (int)$orden['pedido_id'] ?></span>
                                <h4 class="fw-bold text-white mb-0 text-uppercase">
                                    <?= htmlspecialchars($orden['cliente']) ?>
                                </h4>
                            </div>
                            <div class="col-md-4 mt-2 mt-md-0">
                                <div class="d-flex flex-wrap gap-3 gap-md-4">
                                    <div><small class="text-dorado d-block xsmall fw-bold">VALOR</small><span
                                            class="text-success fw-bold fs-6 fs-md-5">$<?= number_format((float)$orden['precio_final'], 2) ?></span>
                                    </div>
                                    <div><small class="text-dorado d-block xsmall fw-bold">FECHA</small><span
                                            class="text-white fs-6"><?= e($orden['fecha']) ?></span></div>
                                </div>
                            </div>
                            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                                <form action="produccion.php<?= $filtro_estado !== '' ? '?estado=' . urlencode($filtro_estado) : '' ?>" method="POST" class="d-flex flex-wrap gap-2 justify-content-md-end mb-2">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="actualizar_estado" value="1">
                                    <input type="hidden" name="pedido_id" value="<?= (int)$orden['pedido_id'] ?>">
                                    <select name="estado_pedido" class="form-select form-select-sm bg-dark text-warning border-warning flex-grow-1" style="min-width: 135px; max-width: 190px;">
                                        <?php foreach ($estados_disponibles as $est): ?>
                                            <option value="<?= e($est) ?>" <?= ($orden['estado_pedido'] === $est) ? 'selected' : '' ?>><?= e($est) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="text" name="guia_envio" maxlength="120"
                                        class="form-control form-control-sm bg-dark text-white border-secondary flex-grow-1"
                                        style="min-width: 140px; max-width: 210px;"
                                        placeholder="Guía / paquetería (opcional)">
                                    <button type="submit" class="btn btn-sm btn-outline-warning fw-bold px-3">Guardar</button>
                                </form>
                                <button class="btn btn-warning fw-bold w-100"
                                    onclick="imprimirTicket(<?= (int)$orden['pedido_id'] ?>)">IMPRIMIR RECIBO</button>
                            </div>
                        </div>

                        <div class="logistics-box mb-4 row mx-0 py-2 py-md-3 bg-dark border border-secondary rounded g-3">
                            <div class="col-md-4 logistics-col px-3">
                                <small class="text-dorado d-block mb-1 fw-bold text-uppercase">Destino de Envío</small>
                                <p class="mb-0 text-white fw-bold small"><?= htmlspecialchars($orden['direccion_envio']) ?>
                                </p>
                                <span class="text-white fw-bold small d-block">CIUDAD:
                                    <?= htmlspecialchars($orden['ciudad'] ?? '') ?> - CP:
                                    <?= htmlspecialchars($orden['codigo_postal'] ?? '') ?></span>
                            </div>
                            <div class="col-md-4 logistics-col px-3">
                                <small class="text-dorado d-block mb-1 fw-bold text-uppercase">Contacto Cliente</small>
                                <p class="mb-0 text-white fw-bold small">TELÉFONO:
                                    <?= htmlspecialchars($orden['telefono_contacto']) ?>
                                </p>
                                <p class="text-white-50 small fw-bold mb-0">REGISTRADO: <?= $orden['fecha'] ?></p>
                            </div>
                            <div class="col-md-4 logistics-col px-3">
                                <small class="text-dorado d-block mb-1 fw-bold text-uppercase">ID Transacción</small>
                                <code
                                    class="text-warning small d-block fw-bold text-break"><?= htmlspecialchars($orden['transaccion_paypal_id']) ?></code>
                                <span class="badge bg-success text-white xsmall mt-1">Transacción Verificada</span>
                            </div>
                        </div>

                        <div class="compact-specs">
                            <div class="spec-window talla-window">
                                <label>Talla</label>
                                <div class="value"><?= htmlspecialchars($orden['talla'] ?? 'N/A') ?></div>
                            </div>
                                <div class="spec-window">
                                    <label>Modelo Base</label>
                                    <div class="value"><?= e($orden['modelo_base'] ?? 'N/A') ?></div>
                                </div>
                                <div class="spec-window">
                                    <label>Estampados / Diseño</label>
                                    <div class="value"><?= htmlspecialchars($orden['stickers_usados'] ?: 'Diseño Original') ?>
                                    </div>
                                </div>
                                <div class="spec-window">
                                    <label>Texto Personalizado</label>
                                    <div class="value">"<?= htmlspecialchars($orden['texto_cliente'] ?: 'Sin texto') ?>"</div>
                                </div>
                            </div>

                            <div class="row g-4 pt-3 border-top border-secondary">
                                <div class="col-xl-6 text-center">
                                    <h6 class="text-dorado text-uppercase fw-bold mb-3 small">Plancha Frontal</h6>
                                    <div class="render-box" data-base-nombre="<?= e($orden['modelo_base'] ?? '') ?>"
                                        data-json='<?= e(json_encode($orden['configuracion_lienzo']['frente'] ?? [])) ?>'>
                                        <img src="<?= e($orden['img_frente'] ?? '') ?>" loading="lazy" class="base-img">
                                        <div id="layer-frente-<?= (int)$orden['pedido_id'] ?>" class="canvas-layer"></div>
                                    </div>
                                    <button class="btn btn-outline-warning btn-sm mt-3 px-4"
                                        onclick="exportarDTF('layer-frente-<?= (int)$orden['pedido_id'] ?>', 'F_<?= (int)$orden['pedido_id'] ?>')">Exportar
                                        PNG</button>
                                </div>
                                <div class="col-xl-6 text-center">
                                    <h6 class="text-dorado text-uppercase fw-bold mb-3 small">Plancha Trasera</h6>
                                    <div class="render-box" data-base-nombre="<?= e($orden['modelo_base'] ?? '') ?>"
                                        data-json='<?= e(json_encode($orden['configuracion_lienzo']['espalda'] ?? [])) ?>'>
                                        <img src="<?= e($orden['img_espalda'] ?? '') ?>" loading="lazy" class="base-img">
                                        <div id="layer-espalda-<?= (int)$orden['pedido_id'] ?>" class="canvas-layer"></div>
                                    </div>
                                    <button class="btn btn-outline-warning btn-sm mt-3 px-4"
                                        onclick="exportarDTF('layer-espalda-<?= (int)$orden['pedido_id'] ?>', 'E_<?= (int)$orden['pedido_id'] ?>')">Exportar
                                        PNG</button>
                                </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
        window.addEventListener('resize', () => {
            document.querySelectorAll('.render-box').forEach(box => {
                const cW = box.clientWidth;
                if (cW > 0) {
                    box.querySelectorAll('.cloned-text, .cloned-text-dinamico').forEach(txt => {
                        if (txt.dataset.ratio) {
                            const ratio = parseFloat(txt.dataset.ratio);
                            txt.style.fontSize = (cW * ratio) + "px";
                        }
                    });
                }
            });
        });

        function imprimirTicket(id) {
            const wrapper = document.querySelector('.order-wrapper-' + id);

            // AJUSTE CRÍTICO: Recalcular tamaño exacto de letra para coincidir con la hoja de impresión (420px de ancho)
            wrapper.querySelectorAll('.cloned-text, .cloned-text-dinamico').forEach(txt => {
                if (txt.dataset.ratio) {
                    const ratio = parseFloat(txt.dataset.ratio);
                    txt.style.fontSize = (420 * ratio) + "px";
                }
            });

            wrapper.classList.add('print-me-wrapper');
            document.body.classList.add('printing-single');
            window.print();

            setTimeout(() => {
                document.body.classList.remove('printing-single');
                wrapper.classList.remove('print-me-wrapper');

                // DEVOLVER EL TEXTO A SU ESCALA EN PANTALLA NORMAL
                wrapper.querySelectorAll('.render-box').forEach(box => {
                    const cW = box.clientWidth;
                    box.querySelectorAll('.cloned-text, .cloned-text-dinamico').forEach(txt => {
                        if (txt.dataset.ratio) {
                            const ratio = parseFloat(txt.dataset.ratio);
                            txt.style.fontSize = (cW * ratio) + "px";
                        }
                    });
                });
            }, 1000);
        }

        document.addEventListener('DOMContentLoaded', () => {
            const basesOscuras = ['Negra', 'Azul Intenso', 'Gris Lavado', 'Verde Olivo'];

            document.querySelectorAll('.render-box').forEach(box => {
                const rawJson = box.getAttribute('data-json');
                const nombreBase = box.getAttribute('data-base-nombre');
                const layer = box.querySelector('.canvas-layer');
                const isOscura = basesOscuras.includes(nombreBase);

                if (!rawJson || rawJson === '{}' || rawJson === '[]') return;

                try {
                    const metadata = JSON.parse(rawJson);

                    // ── RENDERIZAR STICKERS ──
                    if (metadata.elementos && Array.isArray(metadata.elementos)) {
                        metadata.elementos.forEach(item => {
                            const img = document.createElement('img');
                            img.crossOrigin = "anonymous";

                            // Ajustar URL para entorno admin
                            let finalUrl = item.url;
                            if (finalUrl.startsWith('static/')) finalUrl = '../' + finalUrl;
                            img.src = finalUrl;

                            img.className = 'cloned-stamp';

                            // Propiedades visuales 1:1 desde metadata
                            img.style.position = "absolute";
                            img.style.top = item.top;  // Ya trae el %
                            img.style.left = item.left; // Ya trae el %
                            img.style.width = item.width; // Ya trae el %

                            if (item.height) {
                                img.style.height = item.height;
                                img.style.objectFit = "fill";
                            } else {
                                img.style.height = "auto";
                            }

                            // Aplicar rotación EXACTA
                            let transformStr = "";
                            if (item.rotation) {
                                transformStr += ` rotate(${item.rotation}deg)`;
                            }
                            img.style.transform = transformStr.trim();
                            img.style.transformOrigin = "center center";

                            // Detección de fotos para evitar inversión
                            const esFoto = item.nombre.includes('[FOTO') ||
                                finalUrl.includes('uploads/') ||
                                finalUrl.match(/\.(jpg|jpeg|webp)$/i);

                            if (isOscura && !esFoto) {
                                img.classList.add('sticker-invertido');
                                img.style.mixBlendMode = "screen";
                            } else {
                                img.style.mixBlendMode = "normal"; // Fotos siempre colores reales
                            }

                            layer.appendChild(img);
                        });
                    }

                    // ── RENDERIZAR TEXTOS DINÁMICOS ──
                    if (metadata.textos_array && Array.isArray(metadata.textos_array)) {
                        metadata.textos_array.forEach(item_txt => {
                            if (!item_txt.contenido) return;
                            const txt = document.createElement('div');
                            txt.className = 'cloned-text-dinamico';
                            txt.innerText = item_txt.contenido;

                            txt.style.position = "absolute";
                            txt.style.top = item_txt.top;
                            txt.style.left = item_txt.left;
                            txt.style.color = item_txt.color || "#000000";
                            txt.style.fontFamily = item_txt.fontFamily || "Arial";
                            txt.style.textAlign = "center";
                            txt.style.whiteSpace = "nowrap";

                            const containerW = layer.clientWidth || 380;
                            if (item_txt.fontRatio) {
                                const ratio = parseFloat(item_txt.fontRatio) / 100;
                                txt.dataset.ratio = ratio;
                                txt.style.fontSize = (containerW * ratio) + "px";
                            } else {
                                txt.style.fontSize = "20px";
                            }

                            if (item_txt.rotation) {
                                txt.style.transform = `rotate(${item_txt.rotation}deg)`;
                                txt.style.transformOrigin = "center center";
                            }

                            if (item_txt.widthRatio) {
                                txt.style.width = item_txt.widthRatio + "%";
                                txt.style.whiteSpace = "normal";
                                txt.style.wordBreak = "break-word";
                            }

                            layer.appendChild(txt);
                        });
                    }

                    // ── RENDERIZAR TEXTO PRINCIPAL ──
                    if (metadata.texto && metadata.texto.contenido) {
                        const txt = document.createElement('div');
                        txt.className = 'cloned-text';
                        txt.innerText = metadata.texto.contenido;
                        txt.style.position = "absolute";
                        txt.style.top = metadata.texto.top;
                        txt.style.left = metadata.texto.left;
                        txt.style.color = metadata.texto.color || "#000000";
                        txt.style.fontFamily = metadata.texto.fontFamily || "'Impact', sans-serif";
                        txt.style.textAlign = "center";
                        txt.style.whiteSpace = "nowrap";
                        const containerW = layer.clientWidth || 380;
                        if (metadata.texto.fontRatio) {
                            const ratio = parseFloat(metadata.texto.fontRatio) / 100;
                            txt.dataset.ratio = ratio;
                            txt.style.fontSize = (containerW * ratio) + "px";
                        } else {
                            txt.style.fontSize = "20px";
                        }
                        if (metadata.texto.rotation) {
                            txt.style.transform = `rotate(${metadata.texto.rotation}deg)`;
                            txt.style.transformOrigin = "center center";
                        }
                        if (metadata.texto.widthRatio) {
                            txt.style.width = metadata.texto.widthRatio + "%";
                            txt.style.whiteSpace = "normal";
                            txt.style.wordBreak = "break-word";
                        }
                        layer.appendChild(txt);
                    }
                } catch (e) {
                    console.error('Error en reconstrucción de diseño:', e);
                }
            });
        });

        async function exportarDTF(layerId, nombre) {
            const layer = document.getElementById(layerId);
            // SCALE: 3 (Mejor resolución para DTF)
            const canvas = await html2canvas(layer, {
                backgroundColor: null,
                scale: 3,
                useCORS: true,
                logging: false,
                imageTimeout: 0
            });
            const link = document.createElement('a');
            link.download = nombre + '.png';
            link.href = canvas.toDataURL("image/png");
            link.click();
        }
    </script>
</body>

</html>