<?php
require_once 'config.php';
require_once 'includes/layout.php';

$bases_tienda = obtener_bases_tienda();
$disenos_destacados = [];
foreach ($ESTAMPADOS_CATALOGO as $idx => $item) {
    if (!empty($item['url'])) {
        $item['idx'] = $idx;
        $disenos_destacados[] = $item;
    }
}
$mensajes = get_flash_messages();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title>StyleCraft | Diseña tu Playera Personalizada</title>
    <?php render_favicon_links(); ?>
    <link rel="manifest" href="manifest.json">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?= e(asset_url('static/css/style.css')) ?>">
    <script src="https://sdk.mercadopago.com/js/v2"></script>
    <script>window.MP_PUBLIC_KEY = '<?= e(MP_PUBLIC_KEY) ?>';</script>
    <style>
        .hero-section {
            padding: 64px 0 56px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            background: radial-gradient(circle at 80% 20%, rgba(212, 175, 55, 0.12), transparent 50%),
                        linear-gradient(180deg, #171920 0%, #121212 100%);
        }
        .hero-pill-badge {
            white-space: normal;
            text-align: left;
            line-height: 1.35;
            max-width: 100%;
            letter-spacing: 0.6px;
            font-size: 0.78rem;
        }
        @media (max-width: 768px) {
            .hero-section {
                padding: 24px 0 36px;
            }
            .hero-section h1 {
                font-size: 1.95rem;
                line-height: 1.15;
            }
            .hero-section .lead {
                font-size: 0.98rem;
            }
            .hero-mockup-card {
                padding: 16px;
                border-radius: 18px;
            }
            .hero-pill-badge {
                font-size: 0.7rem;
            }
        }
        .hero-mockup-card {
            position: relative;
            background: #1a1d24;
            border: 1px solid rgba(212, 175, 55, 0.35);
            border-radius: 24px;
            padding: 24px;
            max-width: 400px;
            margin: 0 auto;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.55);
        }
        .hero-mockup-stage {
            position: relative;
            aspect-ratio: 11 / 10;
            background: #14161b;
            border-radius: 16px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .hero-mockup-stage img.shirt {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .hero-mockup-stage img.print {
            position: absolute;
            width: 42%;
            top: 26%;
            left: 29%;
            object-fit: contain;
            filter: drop-shadow(0 6px 14px rgba(0, 0, 0, 0.6));
        }
        .step-card, .value-card, .catalog-preview-card {
            background: rgba(26, 29, 36, 0.85);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 18px;
            padding: 26px;
            transition: transform 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
            height: 100%;
        }
        .step-card:hover, .value-card:hover, .catalog-preview-card:hover {
            transform: translateY(-4px);
            border-color: rgba(212, 175, 55, 0.5);
            box-shadow: 0 14px 30px rgba(0, 0, 0, 0.35);
        }
        .step-num {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--dorado);
            color: #111;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 14px;
            font-size: 1.05rem;
        }
        .value-icon {
            font-size: 2.2rem;
            color: var(--dorado);
            margin-bottom: 16px;
        }
        .text-gold {
            color: var(--dorado) !important;
        }
        .faq-item {
            background: rgba(26, 29, 36, 0.9);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 14px !important;
            overflow: hidden;
            margin-bottom: 12px;
        }
        .faq-item .accordion-button {
            background: transparent;
            color: #fff;
            font-weight: 600;
            box-shadow: none;
        }
        .faq-item .accordion-button:not(.collapsed) {
            color: var(--dorado);
            background: rgba(212, 175, 55, 0.06);
        }
        .faq-item .accordion-button::after {
            filter: invert(1);
        }
        .faq-item .accordion-body {
            color: #c7ccd6;
            font-size: 0.95rem;
        }
    </style>
</head>

<body>
    <div id="luxury-preloader">
        <div class="loader-logo">STYLECRAFT</div>
    </div>

    <?php render_flash_messages($mensajes); ?>
    <?php render_navigation('inicio', true); ?>

    <div class="main-content home-main" style="padding: 0;">
        <!-- HERO PRINCIPAL -->
        <section class="hero-section px-3 px-md-5">
            <div class="container-fluid">
                <div class="row align-items-center g-4 g-lg-5">
                    <div class="col-lg-7">
                        <span class="badge bg-warning text-dark mb-3 px-3 py-2 fw-bold rounded-pill hero-pill-badge">
                            <i class="fas fa-star me-1"></i> HECHO EN MÉXICO · DESDE $250 MXN
                        </span>
                        <h1 class="display-4 fw-bold mb-3 text-white">
                            Diseña tu playera única <span class="text-gold">en minutos.</span>
                        </h1>
                        <p class="lead text-white-50 mb-4" style="line-height: 1.75; max-width: 620px;">
                            Elige un diseño de nuestro catálogo listo o sube tu propia foto, agrega frases y acomoda cada detalle en tiempo real. Nosotros la estampamos con calidad DTF y la enviamos hasta tu puerta.
                        </p>

                        <div class="d-flex flex-wrap gap-3 mb-4">
                            <a href="mis_disenos.php" class="btn btn-warning px-4 py-3 fw-bold rounded-pill shadow fs-6">
                                <i class="fas fa-paint-brush me-2"></i> Diseñar desde Cero
                            </a>
                            <a href="lienzo.php" class="btn btn-outline-light px-4 py-3 fw-bold rounded-pill fs-6">
                                <i class="fas fa-images me-2 text-warning"></i> Ver Catálogo Listo
                            </a>
                        </div>

                        <div class="d-flex flex-wrap gap-4 text-white-50 small">
                            <span><i class="fas fa-check-circle text-warning me-1"></i> Tallas CH a 2XL</span>
                            <span><i class="fas fa-shield-alt text-warning me-1"></i> Pago seguro con Mercado Pago</span>
                            <span><i class="fas fa-truck text-warning me-1"></i> Entrega estimada 5 a 7 días</span>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="hero-mockup-card">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="badge bg-dark border border-warning text-warning">Vista previa real</span>
                                <span class="fw-bold text-warning fs-5">$250.00 MXN</span>
                            </div>
                            <div class="hero-mockup-stage">
                                <img src="<?= e(asset_thumb('static/img/negra_frente.jpg')) ?>" alt="Playera Negra StyleCraft" class="shirt">
                                <img src="<?= e(asset_thumb('static/img/Cristiano Ronaldo Oscuras.png')) ?>" alt="Estampado ejemplo" class="print">
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-3 small text-white-50">
                                <span><i class="fas fa-tshirt me-1 text-warning"></i> Algodón + Impresión DTF HD</span>
                                <a href="lienzo.php" class="text-warning fw-bold text-decoration-none">Personalizar <i class="fas fa-arrow-right ms-1"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- CÓMO FUNCIONA EN 3 PASOS -->
        <section class="container-fluid px-3 px-md-5 py-5 border-bottom border-secondary border-opacity-25">
            <div class="text-center mb-4">
                <span class="text-gold text-uppercase fw-bold small" style="letter-spacing: 2px;">Fácil y sin complicaciones</span>
                <h2 class="fw-bold text-white mt-1">¿Cómo funciona StyleCraft?</h2>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="step-card">
                        <div class="step-num">1</div>
                        <h5 class="fw-bold text-white mb-2">Elige tu playera y talla</h5>
                        <p class="text-white-50 mb-0">Selecciona entre 6 colores base (Negra, Blanca, Azul, Arena, Gris o Verde Olivo) y tu talla ideal de CH a 2XL.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="step-card">
                        <div class="step-num">2</div>
                        <h5 class="fw-bold text-white mb-2">Personaliza frente o espalda</h5>
                        <p class="text-white-50 mb-0">Escoge un diseño listo de nuestro catálogo o sube tu propia imagen, añade stickers y escribe tu frase favorita.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="step-card">
                        <div class="step-num">3</div>
                        <h5 class="fw-bold text-white mb-2">Paga seguro y rastrea tu envío</h5>
                        <p class="text-white-50 mb-0">Finaliza tu compra con Mercado Pago y sigue el avance en tiempo real desde <strong>Mis Pedidos</strong>.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- DISEÑOS DESTACADOS DEL CATÁLOGO -->
        <?php if (!empty($disenos_destacados)): ?>
        <section class="container-fluid px-3 px-md-5 py-5 border-bottom border-secondary border-opacity-25">
            <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
                <div>
                    <span class="text-gold text-uppercase fw-bold small" style="letter-spacing: 2px;">Catálogo listo</span>
                    <h2 class="fw-bold text-white mb-0">Diseños Populares</h2>
                </div>
                <a href="lienzo.php" class="btn btn-outline-warning btn-sm rounded-pill px-3 fw-bold">
                    Ver todos <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
            <div class="row row-cols-2 row-cols-md-4 g-3">
                <?php foreach (array_slice($disenos_destacados, 0, 8) as $diseno): ?>
                    <div class="col">
                        <a href="lienzo.php?design=<?= (int)$diseno['idx'] ?>" class="text-decoration-none">
                            <div class="catalog-preview-card p-3 text-center">
                                <div class="bg-white rounded-3 p-2 mb-3 d-flex align-items-center justify-content-center" style="height: 150px;">
                                    <img src="<?= e(asset_thumb($diseno['url'])) ?>" loading="lazy" decoding="async"
                                         alt="<?= e($diseno['nombre']) ?>" style="max-height: 130px; max-width: 100%; object-fit: contain;">
                                </div>
                                <h6 class="text-white fw-bold mb-1 small"><?= e($diseno['nombre']) ?></h6>
                                <span class="badge bg-warning text-dark fw-bold">$250.00 MXN</span>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- COLORES BASE DISPONIBLES -->
        <section class="container-fluid px-3 px-md-5 py-5 border-bottom border-secondary border-opacity-25">
            <div class="text-center mb-4">
                <span class="text-gold text-uppercase fw-bold small" style="letter-spacing: 2px;">Nuestras Prendas</span>
                <h2 class="fw-bold text-white mt-1">Colores Base Disponibles</h2>
            </div>
            <div class="row row-cols-2 row-cols-sm-3 row-cols-lg-6 g-3">
                <?php foreach ($bases_tienda as $base): ?>
                    <div class="col">
                        <a href="mis_disenos.php" class="text-decoration-none">
                            <div class="catalog-preview-card p-2 text-center">
                                <div class="bg-white rounded-3 p-2 mb-2" style="height: 110px; display:flex; align-items:center; justify-content:center;">
                                    <img src="<?= e(asset_thumb($base['img_frente'])) ?>" loading="lazy" decoding="async"
                                         alt="<?= e($base['nombre']) ?>" style="max-height: 95px; max-width: 100%; object-fit: contain;">
                                </div>
                                <div class="fw-bold text-white small"><?= e($base['nombre']) ?></div>
                                <small class="text-gold fw-bold">$<?= number_format((float)$base['precio'], 2) ?></small>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- HISTORIA Y VALORES -->
        <section class="container-fluid px-3 px-md-5 py-5 border-bottom border-secondary border-opacity-25">
            <div class="row align-items-center g-4 mb-4">
                <div class="col-lg-6">
                    <span class="text-gold text-uppercase fw-bold small" style="letter-spacing: 2px;">Sobre Nosotros</span>
                    <h2 class="fw-bold text-white mt-1 mb-3">100% Mexicana, hecha con dedicación</h2>
                    <p class="text-white-50" style="line-height: 1.8;">
                        En <strong>StyleCraft</strong> trabajamos todos los días desde el Estado de México con una idea sencilla: darte el poder de llevar puesto exactamente lo que imaginas. No somos una fábrica fría; detrás de cada pedido hay personas reales cuidando cada estampado para que recibas una prenda duradera y especial.
                    </p>
                </div>
                <div class="col-lg-6">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="value-card text-center p-3">
                                <i class="fas fa-fingerprint value-icon"></i>
                                <h6 class="fw-bold text-white mb-2">Autenticidad</h6>
                                <p class="text-white-50 small mb-0">Si lo puedes imaginar, nosotros lo plasmamos en tu prenda.</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="value-card text-center p-3">
                                <i class="fas fa-gem value-icon"></i>
                                <h6 class="fw-bold text-white mb-2">Calidad DTF</h6>
                                <p class="text-white-50 small mb-0">Colores vivos y gran resistencia lavada tras lavada.</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="value-card text-center p-3">
                                <i class="fas fa-handshake value-icon"></i>
                                <h6 class="fw-bold text-white mb-2">Trato Real</h6>
                                <p class="text-white-50 small mb-0">Atención directa y seguimiento claro en cada pedido.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- PREGUNTAS FRECUENTES -->
        <section class="container-fluid px-3 px-md-5 py-5">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="text-center mb-4">
                        <span class="text-gold text-uppercase fw-bold small" style="letter-spacing: 2px;">Resolvemos tus dudas</span>
                        <h2 class="fw-bold text-white mt-1">Preguntas Frecuentes</h2>
                    </div>
                    <div class="accordion" id="faqHome">
                        <div class="accordion-item faq-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                    ¿Cuál es la diferencia entre "Catálogo Listo" y "Diseña desde Cero"?
                                </button>
                            </h2>
                            <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqHome">
                                <div class="accordion-body">
                                    En <strong>Catálogo Listo</strong> eliges uno de nuestros diseños gráficos ya preparados, seleccionas el color y talla de tu playera, ajustas el tamaño y listo. En <strong>Diseña desde Cero</strong> puedes subir tus propias fotografías o logos, combinar stickers y escribir frases con más de 25 tipografías.
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item faq-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                    ¿Cuánto tarda en llegar mi pedido?
                                </button>
                            </h2>
                            <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqHome">
                                <div class="accordion-body">
                                    Cada playera se estampa especialmente para ti. El tiempo estimado total entre producción y envío es de <strong>5 a 7 días</strong>, y puedes ver en qué etapa va dentro de <strong>Mis Pedidos</strong>.
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item faq-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                    ¿Cómo debo lavar mi playera para cuidar el estampado?
                                </button>
                            </h2>
                            <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqHome">
                                <div class="accordion-body">
                                    Lávala al revés con agua fría y jabón suave. Evita usar cloro o secadora a alta temperatura y no planches directamente sobre el estampado.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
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
    </script>
</body>

</html>
