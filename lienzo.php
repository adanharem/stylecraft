<?php
require_once 'config.php';
require_once 'includes/layout.php';

$bases_tienda = obtener_bases_tienda();
$mensajes = get_flash_messages();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title>StyleCraft | Nuestros Diseños</title>
    <?php render_favicon_links(); ?>
    <link rel="manifest" href="manifest.json">
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preload" href="static/models/tshirt.glb" as="fetch" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?= e(asset_url('static/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset_url('static/css/controls.css')) ?>">


    <!-- Mercado Pago SDK -->
    <script src="https://sdk.mercadopago.com/js/v2"></script>
    <script>window.MP_PUBLIC_KEY = '<?= e(MP_PUBLIC_KEY) ?>';</script>

</head>

<body>
    <!-- Luxury Preloader -->
    <div id="luxury-preloader">
        <div class="loader-logo">STYLECRAFT</div>
    </div>
    <?php render_flash_messages($mensajes); ?>
    <?php render_navigation('lienzo', true); ?>

    <div class="main-content">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 pb-3 border-bottom border-secondary gap-3">
            <div class="d-flex align-items-center">
                <div class="bg-warning text-dark rounded-circle p-3 me-3 shadow-sm d-flex align-items-center justify-content-center"
                    style="width: 52px; height: 52px;"><i class="fas fa-layer-group fs-4"></i></div>
                <div>
                    <h2 class="fw-bold mb-0 text-white">Catálogo Listo</h2>
                    <p class="text-white-50 mb-0 small">Elige un diseño de colección, selecciona color y talla, y ajusta su tamaño.</p>
                </div>
            </div>
            <button class="btn btn-warning px-4 py-2 rounded-pill shadow-sm fw-bold btn-animated d-none d-md-inline-flex align-items-center"
                data-bs-toggle="offcanvas" data-bs-target="#cartOff"><i class="fas fa-shopping-bag me-2"></i> Mi Carrito
                <span id="cart-badge" class="badge bg-dark text-warning rounded-pill ms-2 fs-6">0</span></button>
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="sticky-top editor-stage-sticky"
                    style="top: 20px; z-index: 100; display: flex; flex-direction: column; align-items: center; justify-content: center;">
                    <div style="width: 100%; max-width: 540px;">
                        <!-- Selector de modo 3D / 2D -->
                        <div class="stage-mode-switch d-flex justify-content-center gap-2 mb-2">
                            <button type="button" id="tab-mode-3d" class="btn btn-sm btn-warning text-dark fw-bold rounded-pill px-3"
                                onclick="setShirt3DViewMode('3d')">
                                <i class="fas fa-cube me-1"></i> Vista 3D 360°
                            </button>
                            <button type="button" id="tab-mode-2d" class="btn btn-sm btn-outline-light rounded-pill px-3"
                                onclick="setShirt3DViewMode('2d')">
                                <i class="fas fa-vector-square me-1"></i> Editor 2D
                            </button>
                        </div>

                        <div id="stage-wrapper" style="position: relative; width: 100%;">
                            <!-- Visor 3D Interactivo -->
                            <div id="viewer-3d-wrap" class="viewer-3d-wrap" style="display: none;">
                                <canvas id="shirt-3d-canvas"></canvas>
                                <div id="shirt-3d-loading" class="viewer-3d-loading">
                                    <div class="spinner-border spinner-border-sm text-warning" role="status"></div>
                                    <span>Cargando estudio 3D...</span>
                                </div>
                                <div class="viewer-3d-pills">
                                    <button type="button" id="btn-3d-rotar" class="btn btn-sm btn-warning text-dark fw-bold rounded-pill px-3"
                                        onclick="setShirt3DInteraction('rotate')" title="Rotar playera 360°">
                                        <i class="fas fa-sync-alt me-1"></i> Rotar
                                    </button>
                                    <button type="button" id="btn-3d-mover" class="btn btn-sm btn-dark text-white-50 border-secondary rounded-pill px-3"
                                        onclick="setShirt3DInteraction('move')" title="Arrastrar diseño directamente sobre la playera">
                                        <i class="fas fa-arrows-alt me-1"></i> Mover Diseño
                                    </button>
                                    <button type="button" id="btn-3d-autorotate" class="btn btn-sm btn-dark text-white border-secondary rounded-pill px-2"
                                        onclick="toggleShirt3DAutoRotate()" title="Auto-rotación 360°">
                                        <i class="fas fa-play-circle"></i>
                                    </button>
                                    <button type="button" id="btn-3d-snapshot" class="btn btn-sm btn-dark text-warning border-secondary rounded-pill px-2"
                                        onclick="capturarVista3D()" title="Descargar o compartir vista previa 3D">
                                        <i class="fas fa-camera"></i>
                                    </button>
                                </div>
                                <div class="viewer-3d-hint">
                                    <i class="fas fa-hand-pointer me-1 text-warning"></i> Arrastra para rotar · Rueda/pellizco para zoom
                                </div>
                            </div>

                            <div class="preview-area" id="lienzo" style="position: relative;">
                                <img id="preview-base" src="<?= e(asset_thumb($bases_tienda[0]['img_frente'])) ?>" class="base-img" alt="Vista previa playera">
                                <div id="lienzo-frente"
                                    style="position: absolute; top:0; left:0; width:100%; height:100%; z-index: 10; display: block; pointer-events: auto;">
                                    <div id="stickers-container-frente"
                                        style="width:100%; height:100%; pointer-events: auto;"></div>
                                </div>
                                <div id="lienzo-espalda"
                                    style="position: absolute; top:0; left:0; width:100%; height:100%; z-index: 10; display: none; pointer-events: auto;">
                                    <div id="stickers-container-espalda"
                                        style="width:100%; height:100%; pointer-events: auto;"></div>
                                </div>
                            </div> <!-- end preview-area -->
                        </div> <!-- end stage-wrapper -->

                        <!-- BARRA DE CONTROL INTUITIVA -->
                        <div class="mt-3 p-3 rounded-4 border border-secondary border-opacity-50" style="background: rgba(26, 29, 36, 0.9);">
                            <div class="d-flex justify-content-center gap-2 mb-3">
                                <button class="btn btn-warning fw-bold px-4 rounded-pill" id="btn-frente"
                                    onclick="cambiarVista('frente')"><i class="fas fa-tshirt me-1"></i> Frente</button>
                                <button class="btn btn-outline-warning fw-bold px-4 bg-dark text-warning border-warning rounded-pill"
                                    id="btn-espalda" onclick="cambiarVista('espalda')"><i class="fas fa-undo me-1"></i>
                                    Espalda</button>
                            </div>

                            <div id="medidas-manuales" class="d-flex flex-wrap justify-content-center align-items-center gap-2 mb-2">
                                <div class="input-group input-group-sm" style="width: 145px;">
                                    <span class="input-group-text bg-dark border-secondary text-warning fw-bold px-2"
                                        style="font-size: 0.7rem;">ANCHO (cm)</span>
                                    <input type="number" id="stamp-width-cm" min="3" max="45"
                                        class="form-control bg-dark text-white border-secondary text-center px-1"
                                        value="18" oninput="cambiarMedidaManual(this.value, 'width')">
                                </div>
                                <div class="input-group input-group-sm" style="width: 145px;">
                                    <span class="input-group-text bg-dark border-secondary text-warning fw-bold px-2"
                                        style="font-size: 0.7rem;">ALTO (cm)</span>
                                    <input type="number" id="stamp-height-cm" min="3" max="45"
                                        class="form-control bg-dark text-white border-secondary text-center px-1"
                                        value="19.4" oninput="cambiarMedidaManual(this.value, 'height')">
                                </div>
                            </div>

                            <div class="d-flex justify-content-center gap-2 mt-2">
                                <button type="button" class="btn btn-sm btn-outline-light rounded-pill px-3" onclick="centrarElementoActivo()">
                                    <i class="fas fa-crosshairs me-1 text-warning"></i> Centrar
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" onclick="limpiarLienzoActual()">
                                    <i class="fas fa-trash-alt me-1"></i> Quitar diseño
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <!-- 1. Elige tu Diseño -->
                <div class="controls-card mb-4 shadow">
                    <div class="section-title"><i class="fas fa-images me-2"></i> 1. Elige tu Diseño</div>
                    <p class="text-white-50 small mb-3">
                        <i class="fas fa-info-circle text-warning me-1"></i> Incluye 1 diseño estampado (frente o espalda). Arrástralo o usa las esquinas para ajustar.
                    </p>
                    <div class="row row-cols-2 row-cols-sm-3 row-cols-md-4 g-2">
                        <?php foreach ($ESTAMPADOS_CATALOGO as $idx => $stamp): ?>
                            <?php if (!empty($stamp['url'])): ?>
                                <?php $thumb_url = asset_thumb($stamp['url']); ?>
                                <div class="col">
                                    <div class="base-option stamp-option bg-white text-center p-2 h-100 d-flex flex-column justify-content-between"
                                        data-design-idx="<?= (int)$idx ?>"
                                        onclick="seleccionarDisenoCatalogo('<?= e($stamp['url']) ?>', '<?= e($stamp['nombre']) ?>', this, true, '<?= e($thumb_url) ?>')">
                                        <img src="<?= e($thumb_url) ?>" loading="lazy" decoding="async" class="w-100"
                                            style="height:68px; object-fit:contain; padding:4px;">
                                        <small class="text-dark d-block pt-1 fw-bold"
                                            style="font-size: 0.72rem; line-height: 1.15;"><?= e($stamp['nombre']) ?></small>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- 2. Modelo Base -->
                <div class="controls-card">
                    <div class="section-title d-flex justify-content-between align-items-center mb-3">
                        <span><i class="fas fa-tshirt me-2"></i> 2. Color de Playera</span>
                        <span class="text-warning fw-bold fs-5 bg-dark px-3 py-1 rounded-pill border border-warning border-opacity-50"
                            id="precio-display">$<?= number_format($bases_tienda[0]['precio'], 2) ?></span>
                    </div>
                    <div class="row row-cols-3 g-2">
                        <?php foreach ($bases_tienda as $key => $base): ?>
                            <?php
                                $base_frente_thumb  = asset_thumb($base['img_frente']);
                                $base_espalda_thumb = asset_thumb($base['img_espalda']);
                            ?>
                            <div class="col">
                                <div class="base-option <?= $key === 0 ? 'active' : '' ?> text-center p-2"
                                    onclick="cambiarBase(<?= (int)$base['id'] ?>, '<?= e($base_frente_thumb) ?>', '<?= e($base_espalda_thumb) ?>', '<?= e($base['nombre']) ?>', <?= (float)$base['precio'] ?>, this)">
                                    <img src="<?= e($base_frente_thumb) ?>" loading="lazy" decoding="async" class="w-100 bg-white rounded"
                                        style="height:66px; object-fit:contain; padding:4px;">
                                    <small class="d-block mt-1 fw-semibold text-white" style="font-size: 0.72rem;"><?= e($base['nombre']) ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- 3. Agregar Talla -->
                <div class="controls-card mt-4">
                    <div class="section-title d-flex justify-content-between align-items-center gap-2">
                        <span><i class="fas fa-ruler-horizontal me-1"></i> 3. Elige tu Talla</span>
                        <button class="btn btn-outline-warning btn-sm border-0 shadow-none p-0 text-nowrap" data-bs-toggle="modal"
                            data-bs-target="#sizeGuideModal" style="font-size: 0.78rem;">
                            <i class="fas fa-ruler me-1"></i> Guía de tallas
                        </button>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <?php
                        $tallas = ['CH', 'M', 'G', 'XL', '2XL'];
                        foreach ($tallas as $t):
                            ?>
                            <button type="button"
                                class="btn btn-outline-light btn-talla fw-bold <?= $t === 'M' ? 'active btn-warning text-dark' : '' ?>"
                                style="min-width: 60px;" onclick="seleccionarTalla('<?= $t ?>', this)"><?= $t ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <button class="btn btn-warning w-100 py-3 mt-4 fw-bold fs-5 shadow rounded-pill btn-animated"
                    onclick="agregarAlCarrito()"><i class="fas fa-shopping-cart me-2"></i> AGREGAR AL CARRITO</button>
            </div> <!-- end col-lg-6 (controls) -->
        </div> <!-- end row -->
    </div> <!-- end main-content -->

    <?php render_cart_and_modals(true); ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= e(asset_url('static/js/main.js')) ?>"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            initSelection('<?= e(asset_thumb($bases_tienda[0]['img_frente'])) ?>', '<?= e(asset_thumb($bases_tienda[0]['img_espalda'])) ?>');
            design.id_base = <?= (int)$bases_tienda[0]['id'] ?>;
            design.nombre_base = <?= json_encode($bases_tienda[0]['nombre']) ?>;
            design.precio_base = <?= (float)$bases_tienda[0]['precio'] ?>;
            design.precio_total = <?= (float)$bases_tienda[0]['precio'] ?>;
            <?php if (isset($_GET['design']) && ctype_digit((string)$_GET['design'])): ?>
                const preIdx = <?= (int)$_GET['design'] ?>;
                const preCard = document.querySelector(`.stamp-option[data-design-idx="${preIdx}"]`);
                if (preCard) preCard.click();
            <?php else: ?>
                if (typeof restaurarBorradorLocal === 'function') restaurarBorradorLocal();
            <?php endif; ?>
            <?php if (isset($_SESSION['cart']) && count($_SESSION['cart']) > 0): ?>
                actualizarCarritoHTML(<?= json_encode($_SESSION['cart'] ?? []) ?>);
                <?php if (isset($_GET['open_checkout']) && is_logged_in()): ?>
                    abrirCheckoutModal();
                <?php endif; ?>
            <?php endif; ?>
            setTimeout(() => { document.querySelectorAll('.flash-msg').forEach(el => el.style.display = 'none'); }, 5000);
        });
    </script>

    <!-- Magic Scripts and Particles -->
    <canvas id="magic-canvas"
        style="position:fixed;top:0;left:0;width:100%;height:100%;pointer-events:none;z-index:9999;"></canvas>
    <script src="<?= e(asset_url('static/js/magic.js')) ?>"></script>
    <script src="<?= e(asset_url('static/js/luxury.js')) ?>"></script>
    <script type="importmap">
    {
        "imports": {
            "three": "https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.module.js"
        }
    }
    </script>
    <script type="module" src="<?= e(asset_url('static/js/shirt3d.js')) ?>"></script>
</body>

</html>