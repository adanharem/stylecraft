<?php
require_once 'config.php';
header("Location: index.php");
exit;
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StyleCraft | Sobre Nosotros</title>
    <link rel="icon" type="image/x-icon" href="favicon.ico?v=1">
    <link rel="icon" type="image/png" sizes="32x32" href="static/img/icon-32.png">
    <link rel="apple-touch-icon" href="static/img/icon-192.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="static/css/style.css?v=33">
    <style>
        body {
            background-color: var(--negro);
            min-height: 100vh;
        }

        .main-content {
            padding-bottom: 100px; /* Margen para el bottom nav en móviles */
        }

        .about-header {
            background: linear-gradient(135deg, rgba(22, 27, 34, 0.9), rgba(10, 10, 10, 0.9));
            border-bottom: 2px solid var(--dorado);
            padding: 80px 0;
            text-align: center;
            position: relative;
            overflow: hidden;
            border-radius: 0 0 30px 30px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.6);
            margin-bottom: 50px;
        }

        .about-header::before {
            content: '';
            position: absolute;
            top: 0; left: -50%; width: 200%; height: 100%;
            background: radial-gradient(circle, rgba(212, 175, 55, 0.08) 0%, transparent 60%);
            z-index: 0;
            will-change: transform, opacity;
            animation: pulse-glow 6s infinite alternate cubic-bezier(0.4, 0, 0.2, 1);
        }

        @keyframes pulse-glow {
            0% { transform: scale(1) translateZ(0); opacity: 0.5; }
            100% { transform: scale(1.1) translateZ(0); opacity: 0.8; }
        }

        .about-header-content {
            position: relative;
            z-index: 10;
        }

        .about-card {
            background: rgba(22, 27, 34, 0.6);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.4);
            padding: 40px 30px;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            transition: transform var(--transition-smooth), border-color 0.3s;
            will-change: transform;
        }

        .about-card:hover {
            transform: translateY(-10px);
            border-color: rgba(212, 175, 55, 0.4);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.6), inset 0 0 20px rgba(212, 175, 55, 0.05);
        }

        .about-icon {
            font-size: 3rem;
            color: var(--dorado);
            margin-bottom: 25px;
            background: rgba(212, 175, 55, 0.1);
            width: 90px;
            height: 90px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            border: 1px solid rgba(212, 175, 55, 0.2);
            filter: drop-shadow(0 0 10px rgba(212, 175, 55, 0.2));
        }
    </style>
</head>

<body>
    <div id="luxury-preloader">
        <div class="loader-logo" style="color: var(--dorado); -webkit-text-stroke: 1px var(--dorado);">STYLECRAFT</div>
    </div>

    <div class="sidebar border-end border-secondary">
        <div class="text-center mb-2 mt-1">
            <img src="static/img/Logo.png" alt="StyleCraft Logo" 
                style="width: 75px; height: 75px; border-radius: 10px; box-shadow: 0 0 15px rgba(212,175,55,0.3); border: 2px solid #D4AF37; background: #000;">
        </div>
        <div class="user-profile-badge">
            <i class="fas fa-user-circle"></i>
            <h5 class="fw-bold mb-1 text-white"><?= htmlspecialchars(explode(' ', $_SESSION['user']['name'])[0]) ?></h5>
            <p><i class="fas fa-circle text-success" style="font-size: 8px; vertical-align: middle;"></i> En línea</p>
        </div>
        <a href="sobre_nosotros.php" class="active"><i class="fas fa-users me-3 text-info"></i> Sobre Nosotros</a>
        <a href="perfil.php"><i class="fas fa-user-cog me-3 text-warning"></i> Mi Perfil</a>
        <a href="mis_pedidos.php"><i class="fas fa-box-open me-3 text-info"></i> Mis Pedidos</a>
        <a href="lienzo.php"><i class="fas fa-layer-group me-3 text-primary"></i> Lienzo Creativo</a>
        <a href="mis_disenos.php"><i class="fas fa-star me-3 text-warning"></i> Crea tu diseño</a>
        <?php if (isset($_SESSION['user']['rol']) && $_SESSION['user']['rol'] === 'admin'): ?>
            <a href="admin/produccion.php"><i class="fas fa-industry me-3 text-danger"></i> Producción</a>
        <?php endif; ?>
        <a href="soporte.php"><i class="fas fa-headset me-3 text-success"></i> Soporte</a>

        <div class="mt-4 mb-2 ps-4 text-white-50" style="font-size: 0.7rem; letter-spacing: 1px; text-transform: uppercase; font-weight: bold; opacity: 0.6;">Conócenos</div>
        <a href="https://www.instagram.com/stylecraft262026?utm_source=qr&igsh=MWZkOW1yeGxoZ2t2OQ==" target="_blank"><i class="fab fa-instagram me-3" style="color: #E1306C !important;"></i> Instagram</a>
        <a href="https://www.tiktok.com/@style_craft26?_r=1&_t=ZS-94lhCTZ7MvN" target="_blank"><i class="fab fa-tiktok me-3" style="color: #fff !important;"></i> TikTok</a>
        <a href="logout.php"><i class="fas fa-power-off me-3 text-danger"></i> Cerrar Sesión</a>
    </div>

    <div class="main-content">
        <div class="about-header reveal-hidden">
            <div class="about-header-content container">
                <div class="d-inline-block bg-dark rounded-circle p-4 mb-4 border border-secondary shadow-lg">
                    <i class="fas fa-gem fa-3x text-warning" style="filter: drop-shadow(0 0 15px rgba(212,175,55,0.6));"></i>
                </div>
                <h1 class="display-4 fw-bold text-white mb-3 text-uppercase" style="letter-spacing: 3px;">Descubre StyleCraft</h1>
                <p class="lead text-white-50 mx-auto fs-5" style="max-width: 750px;">Donde la creatividad se encuentra con la más alta tecnología textil. Diseñamos con pasión, imprimimos con perfección.</p>
            </div>
        </div>

        <div class="container px-lg-5">
            <div class="row mb-5 align-items-center reveal-hidden">
                <div class="col-lg-6 mb-4 mb-lg-0 pe-lg-5">
                    <h2 class="fw-bold text-warning mb-4"><i class="fas fa-paint-brush me-2"></i> Nuestra Historia</h2>
                    <p class="text-white-50 fs-5 lh-lg" style="text-align: justify;">
                        Nacido de la pasión por la moda urbana y la personalización, <strong class="text-white">StyleCraft</strong> se fundó con una visión clara: romper las barreras del diseño y permitir a creativos, marcas y visionarios portar su propia identidad. No somos solo una plataforma de impresión, somos tu estudio de creatividad.
                    </p>
                    <p class="text-white-50 fs-5 lh-lg" style="text-align: justify;">
                        Utilizamos técnicas de última generación como DTF (Direct to Film) y Sublimación Textil HD para garantizar que cada prenda no solo luzca increíble, sino que soporte el desgaste del tiempo.
                    </p>
                </div>
                <div class="col-lg-6">
                    <div class="p-5 bg-dark rounded-4 border border-secondary shadow-lg position-relative overflow-hidden">
                        <div class="position-absolute top-0 end-0 p-4 opacity-25">
                            <i class="fas fa-quote-right fa-6x text-warning"></i>
                        </div>
                        <h4 class="text-warning fw-bold mb-4 position-relative z-1">Filosofía StyleCraft</h4>
                        <p class="fs-4 fst-italic text-white position-relative z-1 mb-4" style="line-height: 1.6;">
                            "La ropa no es solo tela, es el lienzo donde gritas al mundo quién eres sin tener que pronunciar una sola palabra."
                        </p>
                        <hr class="border-secondary">
                        <div class="d-flex align-items-center mt-4">
                            <div class="bg-warning rounded-circle p-2 me-3 text-dark fw-bold d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; font-size: 1.2rem;">
                                SC
                            </div>
                            <div>
                                <strong class="text-white d-block fs-5">El Equipo Creativo</strong>
                                <small class="text-warning text-uppercase fw-bold" style="letter-spacing: 1px;">Fundadores</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-center mt-5 pt-4 reveal-hidden">
                <h2 class="fw-bold text-white mb-5 text-uppercase" style="letter-spacing: 2px;">Nuestros Pilares</h2>
            </div>
            
            <div class="row g-4 mb-5 pb-5">
                <div class="col-md-4 reveal-hidden" style="transition-delay: 0.1s;">
                    <div class="about-card">
                        <div class="about-icon"><i class="fas fa-crown"></i></div>
                        <h4 class="fw-bold text-white mb-3">Calidad Premium</h4>
                        <p class="text-white-50">Seleccionamos las mejores telas y consumibles de impresión. Colores vibrantes y texturas suaves que destacan a primera vista.</p>
                    </div>
                </div>
                <div class="col-md-4 reveal-hidden" style="transition-delay: 0.2s;">
                    <div class="about-card">
                        <div class="about-icon"><i class="fas fa-bolt"></i></div>
                        <h4 class="fw-bold text-white mb-3">Velocidad y Precisión</h4>
                        <p class="text-white-50">Sabemos que quieres estrenar rápido. Nuestro flujo de producción garantiza entregas ágiles sin comprometer un solo píxel.</p>
                    </div>
                </div>
                <div class="col-md-4 reveal-hidden" style="transition-delay: 0.3s;">
                    <div class="about-card">
                        <div class="about-icon"><i class="fas fa-leaf"></i></div>
                        <h4 class="fw-bold text-white mb-3">Innovación Continua</h4>
                        <p class="text-white-50">Siempre a la vanguardia. Incorporamos herramientas avanzadas para potenciar y simplificar tu proceso de diseño gráfico.</p>
                    </div>
                </div>
            </div>
            
            <div class="text-center mb-5 pb-4 reveal-hidden">
                <h4 class="text-white mb-4">¿Listo para crear algo único?</h4>
                <a href="lienzo.php" class="btn btn-warning py-3 px-5 rounded-pill shadow-lg fw-bold fs-5 btn-animated">
                    <i class="fas fa-magic me-2"></i> IR AL LIENZO CREATIVO
                </a>
            </div>
        </div>
    </div>

    <nav class="bottom-nav-mobile">
        <ul>
            <li><a href="perfil.php"><i class="fas fa-user"></i>Perfil</a></li>
            <li><a href="lienzo.php"><i class="fas fa-layer-group"></i>Diseñar</a></li>
            <li><a href="mis_pedidos.php"><i class="fas fa-box-open"></i>Pedidos</a></li>
            <li><a href="sobre_nosotros.php" class="active"><i class="fas fa-users"></i>Nosotros</a></li>
        </ul>
    </nav>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="static/js/luxury.js?v=8"></script>
</body>
</html>