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
    <title>StyleCraft | Crea tu diseño</title>
    <?php render_favicon_links(); ?>
    <link rel="manifest" href="manifest.json">
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preload" href="static/models/tshirt.glb" as="fetch" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?= e(asset_url('static/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset_url('static/css/controls.css')) ?>">


    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Abril+Fatface&family=Anton&family=Bangers&family=Bebas+Neue&family=Carter+One&family=Caveat&family=Cinzel&family=Comic+Neue&family=Creepster&family=Dancing+Script&family=Fredoka+One&family=Indie+Flower&family=Lato&family=Lobster&family=Monoton&family=Montserrat&family=Open+Sans&family=Orbitron&family=Oswald&family=Pacifico&family=Patua+One&family=Permanent+Marker&family=Playfair+Display&family=Poppins&family=Press+Start+2P&family=Raleway&family=Righteous&family=Roboto&family=Satisfy&family=Shadows+Into+Light&family=Special+Elite&display=swap"
        rel="stylesheet">

    <!-- Mercado Pago SDK -->
    <script src="https://sdk.mercadopago.com/js/v2"></script>
    <script>window.MP_PUBLIC_KEY = '<?= e(MP_PUBLIC_KEY) ?>';</script>
    <style>
        .controls-card .form-control,
        .controls-card .form-select {
            background-color: #20242c;
            border-color: rgba(255, 255, 255, 0.14);
            color: #ffffff;
        }
        .controls-card .form-control:focus,
        .controls-card .form-select:focus {
            background-color: #262b35;
            color: #ffffff;
            border-color: var(--dorado);
            box-shadow: 0 0 0 2px rgba(212, 175, 55, 0.2);
        }
        .controls-card .form-control::placeholder {
            color: #9ba3b0;
            opacity: 1;
        }
    </style>
</head>

<body>
    <!-- Luxury Preloader -->
    <div id="luxury-preloader">
        <div class="loader-logo">STYLECRAFT</div>
    </div>
    <?php render_flash_messages($mensajes); ?>
    <?php render_navigation('mis_disenos', true); ?>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4 border-bottom border-secondary pb-3"
            style="animation: slideUpFade 0.4s ease-out;">
            <div>
                <h3 class="fw-bold text-warning"><i class="fas fa-crown me-2"></i> Crea tu diseño</h3>
                <p class="text-white-50">Sube tus propias fotografías o logos. Precio base exclusivo: $250 MXN.</p>
            </div>
            <button class="btn btn-warning px-4 py-2 fw-bold shadow btn-animated rounded-pill d-none d-md-inline-flex align-items-center"
                data-bs-toggle="offcanvas" data-bs-target="#cartOff">
                <i class="fas fa-shopping-bag me-2"></i> Ver Carrito <span id="cart-badge"
                    class="badge bg-dark rounded-pill ms-2">0</span>
            </button>
        </div>

        <div class="row g-4 flex-column-reverse flex-lg-row">
            <div class="col-lg-6">
                <div class="controls-card">
                    <div class="section-title text-warning"><i class="fas fa-upload me-2"></i> 1. Sube tu Diseño</div>
                    <?php if (!isset($_SESSION['user'])): ?>
                        <p class="text-warning mb-3 fw-bold"
                            style="font-size: 0.85rem; background: rgba(255,193,7,0.1); padding: 10px; border-radius: 8px; border: 1px dashed var(--dorado);">
                            <i class="fas fa-exclamation-triangle me-2"></i> No podrás subir una imagen hasta haber iniciado
                            sesión.
                        </p>
                    <?php endif; ?>
                    <label class="upload-zone d-block w-100">
                        <input type="file" accept="image/png, image/jpeg, image/webp"
                            onchange="cargarImagenPropia(event)">
                        <i class="fas fa-cloud-upload-alt fa-3x text-warning mb-2"></i>
                        <h5 class="fw-bold mb-1">Haz clic aquí para subir tu imagen</h5>
                        <small class="text-white-50">PNG sin fondo, JPG o WEBP · Máximo 5 MB</small>
                    </label>
                </div>

                <div class="controls-card">
                    <div class="section-title d-flex justify-content-between">
                        <span><i class="fas fa-tshirt me-2"></i> 2. Modelo Base</span>
                        <span class="text-warning fw-bold fs-5 bg-dark px-3 rounded-pill"
                            id="precio-display">$250.00</span>
                    </div>
                    <div class="row row-cols-3 g-2 mb-4">
                        <?php foreach ($bases_tienda as $key => $base): ?>
                            <?php
                                $base_frente_thumb  = asset_thumb($base['img_frente']);
                                $base_espalda_thumb = asset_thumb($base['img_espalda']);
                            ?>
                            <div class="col">
                                <div class="base-option <?= $key === 0 ? 'active' : '' ?> text-center p-2"
                                    onclick="cambiarBase(<?= (int)$base['id'] ?>, '<?= e($base_frente_thumb) ?>', '<?= e($base_espalda_thumb) ?>', '<?= e($base['nombre']) ?>', <?= (float)$base['precio'] ?>, this)">
                                    <img src="<?= e($base_frente_thumb) ?>" loading="lazy" decoding="async" class="w-100"
                                        style="height:70px; object-fit:contain; padding:5px; background: white; border-radius: 5px;">
                                    <div style="font-size: 0.75rem; color: #f8f9fa; margin-top: 8px; line-height: 1.1;">
                                        <?= e($base['nombre']) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <label class="text-white-50 mb-2 d-block"><i class="fas fa-plus-circle text-warning me-1"></i> Stickers decorativos
                        <span class="badge bg-warning text-dark ms-1">1ro Gratis · +$20 c/u extra</span></label>
                    <select class="d-none" id="select-estampado">
                        <?php foreach ($ESTAMPADOS as $stamp): ?>
                            <?php if (!empty($stamp['url'])): ?>
                                <option value="<?= e($stamp['url']) ?>"
                                    data-thumb="<?= e(asset_thumb($stamp['url'])) ?>"
                                    data-nombre="<?= e($stamp['nombre']) ?>">
                                    <?= e($stamp['nombre']) ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                    <div class="row row-cols-3 row-cols-sm-4 g-2 mb-3">
                        <?php foreach ($ESTAMPADOS as $stamp): ?>
                            <?php if (!empty($stamp['url'])): ?>
                                <?php $stk_thumb = asset_thumb($stamp['url']); ?>
                                <div class="col">
                                    <div class="sticker-pick-card"
                                         onclick="agregarStickerDirecto('<?= e($stamp['url']) ?>', '<?= e($stamp['nombre']) ?>', '<?= e($stk_thumb) ?>')">
                                        <img src="<?= e($stk_thumb) ?>" loading="lazy" decoding="async" alt="<?= e($stamp['nombre']) ?>">
                                        <span>+ <?= e($stamp['nombre']) ?></span>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>

                    <div class="p-3 rounded-3 mb-3 border border-secondary border-opacity-50" style="background: rgba(0,0,0,0.35);">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <span class="small text-white-50"><i class="fas fa-hand-pointer text-warning me-1"></i> Toca un diseño o sticker para ajustarlo:</span>
                            <div class="d-flex gap-1">
                                <button type="button" class="btn btn-sm btn-outline-light" onclick="centrarElementoActivo()" title="Centrar elemento">
                                    <i class="fas fa-crosshairs me-1 text-warning"></i> Centrar
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="eliminarElementoActivo()" title="Eliminar elemento seleccionado">
                                    <i class="fas fa-trash me-1"></i> Quitar
                                </button>
                            </div>
                        </div>

                        <div class="row g-2 mt-1 align-items-end">
                            <div class="col-4">
                                <label class="text-white-50 small mb-1">Ancho (cm)</label>
                                <input type="number" id="stamp-width-cm"
                                    class="form-control form-control-sm bg-dark text-white border-secondary" value="15"
                                    oninput="sincronizarStampDesdeInputs()">
                            </div>
                            <div class="col-4">
                                <label class="text-white-50 small mb-1">Alto (cm)</label>
                                <input type="number" id="stamp-height-cm"
                                    class="form-control form-control-sm bg-dark text-white border-secondary" value="15"
                                    oninput="sincronizarStampDesdeInputs()">
                            </div>
                            <div class="col-4">
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" id="stamp-unlock-aspect" onchange="actualizarEstadoStamp()">
                                    <label class="form-check-label text-white-50" for="stamp-unlock-aspect" style="font-size: 0.72rem;">Estirar libre</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3">
                        <label class="text-white-50 small mb-2"><i class="fas fa-expand-arrows-alt me-1"></i> Tamaño del diseño seleccionado</label>
                        <input type="range" id="slider-stamp" class="form-range" min="30" max="450" value="150"
                            oninput="cambiarTamanoSticker(this.value)">
                    </div>

                    <div class="mt-2">
                        <label class="text-white-50 small mb-2"><i class="fas fa-redo me-1"></i> Rotar imagen</label>
                        <input type="range" id="slider-rotate-stamp" class="form-range" min="0" max="360" value="0"
                            oninput="rotarSticker(this.value)">
                    </div>
                </div>

                <div class="controls-card mb-4">
                    <div
                        class="d-flex justify-content-between align-items-center mb-3 border-bottom border-secondary pb-2">
                        <div class="section-title mb-0 border-0 pb-0"><i class="fas fa-font me-2"></i> 3. Texto</div>
                        <div class="form-check form-switch fs-4"><input
                                class="form-check-input bg-warning border-warning" style="cursor: pointer;"
                                type="checkbox" id="toggle-texto" onchange="toggleTexto()"></div>
                    </div>
                    <div id="controles-texto" style="opacity: 0.3; pointer-events: none; transition: 0.3s;">
                        <div class="input-group mb-3 shadow-sm rounded overflow-hidden">
                            <input type="text" id="input-text" class="form-control border-secondary border-end-0"
                                placeholder="Escribe tu frase..." oninput="actualizarTexto()">
                            <input type="color" id="input-color"
                                class="form-control form-control-color border-secondary border-start-0 p-1"
                                style="width: 50px;" value="#ffffff" title="Color del texto"
                                oninput="actualizarTexto()">
                        </div>
                        <div class="mb-3">
                            <select id="input-font" class="form-select border-secondary shadow-sm"
                                style="font-family: inherit;" onchange="actualizarTexto()">
                                <option value="Arial" style="font-family: Arial;">Arial (Clásica)</option>
                                <option value="'Roboto', sans-serif" style="font-family: 'Roboto', sans-serif;">Roboto
                                </option>
                                <option value="'Open Sans', sans-serif" style="font-family: 'Open Sans', sans-serif;">
                                    Open Sans</option>
                                <option value="'Montserrat', sans-serif" style="font-family: 'Montserrat', sans-serif;">
                                    Montserrat</option>
                                <option value="'Lato', sans-serif" style="font-family: 'Lato', sans-serif;">Lato
                                </option>
                                <option value="'Poppins', sans-serif" style="font-family: 'Poppins', sans-serif;">
                                    Poppins</option>
                                <option value="'Oswald', sans-serif" style="font-family: 'Oswald', sans-serif;">Oswald
                                </option>
                                <option value="'Raleway', sans-serif" style="font-family: 'Raleway', sans-serif;">
                                    Raleway</option>
                                <option value="'Playfair Display', serif"
                                    style="font-family: 'Playfair Display', serif;">Playfair Display</option>
                                <option value="'Anton', sans-serif" style="font-family: 'Anton', sans-serif;">Anton
                                    (Gruesa)</option>
                                <option value="'Bebas Neue', sans-serif" style="font-family: 'Bebas Neue', sans-serif;">
                                    Bebas Neue</option>
                                <option value="'Dancing Script', cursive"
                                    style="font-family: 'Dancing Script', cursive;">Dancing (Elegante)</option>
                                <option value="'Pacifico', cursive" style="font-family: 'Pacifico', cursive;">Pacifico
                                    (Redondeada)</option>
                                <option value="'Permanent Marker', cursive"
                                    style="font-family: 'Permanent Marker', cursive;">Permanent Marker</option>
                                <option value="'Lobster', cursive" style="font-family: 'Lobster', cursive;">Lobster
                                </option>
                                <option value="'Righteous', cursive" style="font-family: 'Righteous', cursive;">
                                    Righteous</option>
                                <option value="'Caveat', cursive" style="font-family: 'Caveat', cursive;">Caveat
                                    (Escritura mano)</option>
                                <option value="'Bangers', cursive" style="font-family: 'Bangers', cursive;">Bangers
                                    (Cómic)</option>
                                <option value="'Indie Flower', cursive" style="font-family: 'Indie Flower', cursive;">
                                    Indie Flower</option>
                                <option value="'Creepster', cursive" style="font-family: 'Creepster', cursive;">
                                    Creepster (Terror)</option>
                                <option value="'Press Start 2P', cursive"
                                    style="font-family: 'Press Start 2P', cursive;">Press Start 2P (Retro 8 bits)
                                </option>
                                <option value="'Cinzel', serif" style="font-family: 'Cinzel', serif;">Cinzel (Película
                                    Epica)</option>
                                <option value="'Abril Fatface', cursive" style="font-family: 'Abril Fatface', cursive;">
                                    Abril Fatface</option>
                                <option value="'Comic Neue', cursive" style="font-family: 'Comic Neue', cursive;">Comic
                                    Neue</option>
                                <option value="'Orbitron', sans-serif" style="font-family: 'Orbitron', sans-serif;">
                                    Orbitron (Futurista)</option>
                                <option value="'Satisfy', cursive" style="font-family: 'Satisfy', cursive;">Satisfy
                                </option>
                            </select>
                        </div>

                        <div class="row g-2 mb-3 align-items-end">
                            <div class="col-4">
                                <label class="text-white-50 small mb-1">Ancho (cm)</label>
                                <input type="number" id="text-width-cm"
                                    class="form-control form-control-sm bg-dark text-white border-secondary" value="10"
                                    oninput="sincronizarTextoDesdeInputs()">
                            </div>
                            <div class="col-4">
                                <label class="text-white-50 small mb-1">Largo (cm)</label>
                                <input type="number" id="text-height-cm"
                                    class="form-control form-control-sm bg-dark text-white border-secondary" value="4"
                                    oninput="sincronizarTextoDesdeInputs()">
                            </div>
                            <div class="col-4 text-center">
                                <label class="text-white-50 small mb-1 d-block">Libre</label>
                                <input type="checkbox" id="text-unlock-aspect" onchange="actualizarEstadoTexto()">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="text-white-50 small mb-1 d-block"><i class="fas fa-text-height me-1"></i>
                                Tamaño de Letra</label>
                            <input type="range" class="form-range" id="slider-text-size" min="15" max="150" value="30"
                                oninput="cambiarTamanoTexto(this.value)">
                        </div>

                        <div class="mb-3">
                            <label class="text-white-50 small mb-1 d-block"><i class="fas fa-sync me-1"></i> Girar
                                Texto</label>
                            <input type="range" class="form-range" id="slider-rotate-text" min="0" max="360" value="0"
                                oninput="rotarTexto(this.value)">
                        </div>

                        <hr class="border-secondary mt-4 mb-3">
                        <button class="btn btn-outline-warning w-100 fw-bold shadow-sm" onclick="crearTextoNuevo()">
                            <i class="fas fa-plus-circle me-1"></i> Colocar Nuevo Texto Libre
                        </button>
                    </div>
                </div>

                <!-- 4. Agregar Talla -->
                <div class="controls-card mb-4">
                    <div class="section-title text-warning small fw-bold mb-3 d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-ruler-horizontal me-2"></i> 4. ELIGE TU TALLA</span>
                        <button class="btn btn-outline-warning btn-sm border-0 shadow-none p-0" data-bs-toggle="modal"
                            data-bs-target="#sizeGuideModal" style="font-size: 0.75rem;">
                            <i class="fas fa-ruler me-1"></i> Guía de tallas
                        </button>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mt-2">
                        <?php
                        $tallas = ['CH', 'M', 'G', 'XL', '2XL'];
                        foreach ($tallas as $t):
                            ?>
                            <button type="button"
                                class="btn btn-outline-light btn-talla fw-bold <?= $t === 'M' ? 'active btn-warning text-dark' : '' ?>"
                                style="min-width: 65px;"
                                onclick="seleccionarTalla('<?= $t ?>', this)"><?= $t ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <button class="btn btn-warning w-100 py-3 fw-bold fs-5 shadow rounded-pill btn-animated"
                    onclick="agregarAlCarrito()">
                    <i class="fas fa-shopping-cart me-2"></i> AGREGAR AL CARRITO
                </button>
            </div>

            <div class="col-lg-6">
                <!-- Wrapper estático para que la playera siga bajando con el scroll -->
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

                            <div class="preview-area border border-secondary" id="lienzo" style="position: relative;">
                                <div class="position-absolute top-0 start-0 m-3 badge bg-dark text-warning shadow-sm border border-warning"
                                    style="z-index: 50;">
                                    <i class="fas fa-crown me-1"></i> Modo Avanzado
                                </div>

                                <img id="preview-base" src="<?= e(asset_thumb($bases_tienda[0]['img_frente'])) ?>" class="base-img">

                                <div id="lienzo-frente"
                                    style="position: absolute; top:0; left:0; width:100%; height:100%; pointer-events:none; display: block;">
                                    <div id="preview-text-frente" class="overlay-text"
                                        style="top: 20%; left: 40%; display: none;">TU TEXTO</div>
                                    <div id="stickers-container-frente" style="width:100%; height:100%; pointer-events:auto;"></div>
                                </div>

                                <div id="lienzo-espalda"
                                    style="position: absolute; top:0; left:0; width:100%; height:100%; pointer-events:none; display: none;">
                                    <div id="preview-text-espalda" class="overlay-text"
                                        style="top: 20%; left: 40%; display: none;">TU TEXTO</div>
                                    <div id="stickers-container-espalda" style="width:100%; height:100%; pointer-events:auto;"></div>
                                </div>
                            </div> <!-- Cierre del preview-area -->

                            <!-- Magic Inspire Button (disponible tanto en Vista 3D como en Editor 2D) -->
                            <button id="btn-magic" class="btn-magic" style="bottom: 42px; right: 14px; z-index: 25;" onclick="triggerMagic()"
                                title="Inspiración Mágica IA"><i class="fas fa-magic"></i></button>
                        </div> <!-- Cierre stage-wrapper -->

                        <div class="d-flex justify-content-center mt-3 gap-2 flex-wrap w-100">
                            <button class="btn btn-warning fw-bold px-4 rounded-pill" id="btn-frente"
                                onclick="cambiarVista('frente')"><i class="fas fa-tshirt me-2"></i> Frente</button>
                            <button class="btn btn-outline-warning fw-bold px-4 bg-dark text-warning border-warning rounded-pill"
                                id="btn-espalda" onclick="cambiarVista('espalda')"><i class="fas fa-undo me-2"></i>
                                Espalda</button>
                            <button type="button" class="btn btn-outline-danger rounded-pill px-3" onclick="limpiarLienzoActual()" title="Vaciar este lado">
                                <i class="fas fa-eraser me-1"></i> Vaciar lado
                            </button>
                        </div>
                    </div> <!-- Cierre del max-width: 55vh -->
                </div> <!-- Cierre del sticky wrapper -->
            </div> <!-- Cierre col-lg-6 -->
        </div>
    </div>

    <?php render_cart_and_modals(true); ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= e(asset_url('static/js/main.js')) ?>"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            initSelection('<?= e(asset_thumb($bases_tienda[0]['img_frente'])) ?>', '<?= e(asset_thumb($bases_tienda[0]['img_espalda'])) ?>');

            design.id_base = <?= (int)$bases_tienda[0]['id'] ?>;
            design.precio_base = <?= (float)$bases_tienda[0]['precio'] ?>;
            design.precio_total = <?= (float)$bases_tienda[0]['precio'] ?>;
            design.nombre_base = <?= json_encode($bases_tienda[0]['nombre']) ?>;

            if (typeof restaurarBorradorLocal === 'function') restaurarBorradorLocal();

            <?php if (isset($_SESSION['cart']) && count($_SESSION['cart']) > 0): ?>
                actualizarCarritoHTML(<?= json_encode($_SESSION['cart']) ?>);
                <?php if (isset($_GET['open_checkout']) && is_logged_in()): ?>
                    abrirCheckoutModal();
                <?php endif; ?>
            <?php endif; ?>

            setTimeout(() => { document.querySelectorAll('.flash-msg').forEach(el => el.style.display = 'none'); }, 5000);
        });
    </script>

    <!-- Magic Scripts, Color Thief and UI -->
    <canvas id="magic-canvas"
        style="position:fixed;top:0;left:0;width:100%;height:100%;pointer-events:none;z-index:9999;"></canvas>
    <script src="<?= e(asset_url('static/js/color-thief.js')) ?>"></script>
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