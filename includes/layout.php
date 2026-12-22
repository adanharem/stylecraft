<?php
/**
 * Componentes modulares de navegación, mensajes flash, carrito y modales.
 * Evita duplicar sidebars, menús móviles y modales entre páginas.
 */

function render_favicon_links($prefix = '') {
    $p = $prefix !== '' ? rtrim($prefix, '/') . '/' : '';
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
    echo '    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
    echo '    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">' . "\n";
    echo '    <link rel="icon" type="image/x-icon" href="' . e($p . 'favicon.ico') . '?v=1">' . "\n";
    echo '    <link rel="icon" type="image/png" sizes="32x32" href="' . e($p . 'static/img/icon-32.png') . '">' . "\n";
    echo '    <link rel="icon" type="image/png" sizes="192x192" href="' . e($p . 'static/img/icon-192.png') . '">' . "\n";
    echo '    <link rel="apple-touch-icon" href="' . e($p . 'static/img/icon-192.png') . '">' . "\n";
    echo '    <meta name="theme-color" content="#121212">';
}

function render_flash_messages($mensajes = null) {
    if ($mensajes === null) {
        $mensajes = get_flash_messages();
    }
    if (empty($mensajes)) {
        return;
    }
    echo '<div style="position: fixed; top: 20px; right: 20px; z-index: 100000; max-width: 90vw;">';
    foreach ($mensajes as $msg) {
        $cat = $msg['category'] ?? 'info';
        $bg = '#0f1c13';
        $border = '#2ea043';
        $icon = 'fa-check-circle';
        if ($cat === 'error' || $cat === 'danger') {
            $bg = '#220f12';
            $border = '#f85149';
            $icon = 'fa-exclamation-triangle';
        } elseif ($cat === 'warning') {
            $bg = '#221c0b';
            $border = '#d4af37';
            $icon = 'fa-exclamation-circle';
        }
        echo '<div class="flash-msg shadow-lg rounded-3 mb-2 text-light p-3" style="position: static; transform: none; background: ' . $bg . '; border-left: 4px solid ' . $border . '; width: auto; max-width: 420px; text-align: left;">';
        echo '<i class="fas ' . $icon . ' me-2"></i> ' . e($msg['message'] ?? '');
        echo '</div>';
    }
    echo '</div>';
}

function render_navigation($active_page = 'inicio', $show_cart_fab = true) {
    $logged = is_logged_in();
    $admin  = is_admin();
    $first_name = $logged ? explode(' ', trim((string)$_SESSION['user']['name']))[0] : '';
    $cart_count = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? count($_SESSION['cart']) : 0;

    $nav_items = [
        ['id' => 'inicio',      'href' => 'index.php',       'icon' => 'fas fa-home text-info',            'label' => 'Inicio'],
        ['id' => 'lienzo',      'href' => 'lienzo.php',      'icon' => 'fas fa-layer-group text-primary',  'label' => 'Catálogo Listo'],
        ['id' => 'mis_disenos', 'href' => 'mis_disenos.php', 'icon' => 'fas fa-wand-magic-sparkles text-warning', 'label' => 'Diseña desde Cero'],
    ];
    if ($logged) {
        $nav_items[] = ['id' => 'mis_pedidos', 'href' => 'mis_pedidos.php', 'icon' => 'fas fa-box-open', 'icon_style' => 'color: #a29bfe !important;', 'label' => 'Mis Pedidos'];
        $nav_items[] = ['id' => 'perfil',      'href' => 'perfil.php',      'icon' => 'fas fa-user-cog text-warning', 'label' => 'Mi Perfil'];
    }
    if ($admin) {
        $nav_items[] = ['id' => 'produccion', 'href' => 'admin/produccion.php', 'icon' => 'fas fa-industry text-danger', 'label' => 'Producción'];
    }
    $nav_items[] = ['id' => 'soporte', 'href' => 'soporte.php', 'icon' => 'fas fa-headset text-success', 'label' => 'Ayuda y Soporte'];
    ?>
    <!-- Barra superior móvil unificada -->
    <div class="mobile-topbar d-md-none d-flex align-items-center justify-content-between px-3 position-fixed top-0 start-0 w-100"
         style="z-index: 2000; height: 58px; border-bottom: 1px solid rgba(212,175,55,0.45); background-color: rgba(10,10,12,0.96) !important; backdrop-filter: blur(10px); box-shadow: 0 5px 20px rgba(0,0,0,0.75);">
        <div class="d-flex align-items-center min-w-0">
            <button type="button" class="btn-mobile-menu me-2" data-bs-toggle="offcanvas" data-bs-target="#mobileMenuOff"
                    aria-label="Abrir menú"
                    style="position: static !important; background: transparent !important; color: white !important; box-shadow: none !important; font-size: 1.3rem; width: 38px; height: 38px; flex-shrink: 0;">
                <i class="fas fa-bars"></i>
            </button>
            <a href="index.php" class="d-flex align-items-center text-decoration-none min-w-0">
                <img src="static/img/logo-ui.webp" alt="Logo StyleCraft" style="height: 34px; width: 34px; object-fit: cover; border-radius: 8px; border: 1px solid var(--dorado); flex-shrink: 0;">
                <span class="ms-2 fw-bold text-truncate" style="color: #FFD700; letter-spacing: 1.5px; font-size: 0.96rem;">STYLECRAFT</span>
            </a>
        </div>
        <?php if ($show_cart_fab): ?>
            <button type="button" class="btn-mobile-cart btn btn-warning rounded-pill fw-bold"
                    data-bs-toggle="offcanvas" data-bs-target="#cartOff" aria-label="Ver carrito"
                    style="height: 36px; min-height: 36px !important; padding: 0 12px !important; display: inline-flex; align-items: center; gap: 6px; font-size: 0.85rem !important; white-space: nowrap; flex-shrink: 0;">
                <i class="fas fa-shopping-bag"></i>
                <span class="cart-badge-sync"><?= $cart_count ?></span>
            </button>
        <?php endif; ?>
    </div>

    <!-- Sidebar Escritorio -->
    <aside class="sidebar border-end border-secondary">
        <div class="text-center mb-2 mt-1">
            <a href="index.php">
                <img src="static/img/logo-ui.webp" alt="StyleCraft Logo"
                     style="width: 75px; height: 75px; border-radius: 10px; box-shadow: 0 0 15px rgba(212,175,55,0.3); border: 2px solid #D4AF37; background: #000;">
            </a>
        </div>

        <?php if ($logged): ?>
            <div class="user-profile-badge">
                <i class="fas fa-user-circle"></i>
                <h5 class="fw-bold mb-1 text-white"><?= e($first_name) ?></h5>
                <p><i class="fas fa-circle text-success" style="font-size: 8px; vertical-align: middle;"></i> En línea</p>
            </div>
        <?php else: ?>
            <div class="user-profile-badge" style="background: rgba(40,40,40,0.5);">
                <i class="fas fa-user text-warning"></i>
                <h5 class="fw-bold mb-1 text-white">Invitado</h5>
                <p class="text-white-50" style="font-size: 0.75rem;">Navegación libre</p>
            </div>
        <?php endif; ?>

        <?php foreach ($nav_items as $item): ?>
            <a href="<?= e($item['href']) ?>" class="<?= $active_page === $item['id'] ? 'active' : '' ?>">
                <i class="<?= e($item['icon']) ?> me-3" <?= isset($item['icon_style']) ? 'style="' . e($item['icon_style']) . '"' : '' ?>></i>
                <?= e($item['label']) ?>
            </a>
        <?php endforeach; ?>

        <?php if ($show_cart_fab && !in_array($active_page, ['lienzo', 'mis_disenos'], true) && $cart_count > 0): ?>
            <a href="#" data-bs-toggle="offcanvas" data-bs-target="#cartOff" class="text-warning">
                <i class="fas fa-shopping-bag me-3"></i> Mi Carrito
                <span class="badge bg-warning text-dark rounded-pill ms-1 cart-badge-sync"><?= $cart_count ?></span>
            </a>
        <?php endif; ?>

        <div class="mt-4 mb-2 ps-4 text-white-50" style="font-size: 0.7rem; letter-spacing: 1px; text-transform: uppercase; font-weight: bold; opacity: 0.6;">Conócenos</div>
        <a href="https://www.instagram.com/stylecraft262026?utm_source=qr&igsh=MWZkOW1yeGxoZ2t2OQ==" target="_blank" rel="noopener noreferrer">
            <i class="fab fa-instagram me-3" style="color: #E1306C !important;"></i> Instagram
        </a>
        <a href="https://www.tiktok.com/@style_craft26?_r=1&_t=ZS-94lhCTZ7MvN" target="_blank" rel="noopener noreferrer">
            <i class="fab fa-tiktok me-3" style="color: #fff !important;"></i> TikTok
        </a>

        <?php if ($logged): ?>
            <a href="logout.php" class="mt-auto text-danger pb-4" style="border-top: 1px solid rgba(255,255,255,0.05); margin-top: auto;">
                <i class="fas fa-power-off me-3"></i> Cerrar Sesión
            </a>
        <?php else: ?>
            <a href="login.php" class="mt-auto text-warning pb-4" style="border-top: 1px solid rgba(255,255,255,0.05); margin-top: auto;">
                <i class="fas fa-sign-in-alt me-3"></i> Iniciar Sesión
            </a>
        <?php endif; ?>
    </aside>

    <!-- Offcanvas Menú Móvil -->
    <div class="offcanvas offcanvas-start bg-dark text-white shadow-lg" id="mobileMenuOff" style="width: 280px; z-index: 2150;">
        <div class="offcanvas-header border-bottom border-secondary">
            <div class="d-flex align-items-center">
                <img src="static/img/logo-ui.webp" alt="Logo" style="height: 35px; border-radius: 5px; margin-right: 10px; border: 1px solid var(--dorado);">
                <h5 class="offcanvas-title fw-bold text-warning mb-0">STYLECRAFT</h5>
            </div>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
        </div>
        <div class="offcanvas-body p-0">
            <div class="sidebar-mobile-view">
                <?php if ($logged): ?>
                    <div class="user-profile-badge">
                        <i class="fas fa-user-circle"></i>
                        <h5 class="fw-bold mb-1 text-white"><?= e($first_name) ?></h5>
                        <p><i class="fas fa-circle text-success" style="font-size: 8px; vertical-align: middle;"></i> En línea</p>
                    </div>
                <?php else: ?>
                    <div class="user-profile-badge" style="background: rgba(40,40,40,0.5);">
                        <i class="fas fa-user text-warning"></i>
                        <h5 class="fw-bold mb-1 text-white">Invitado</h5>
                        <p class="text-white-50" style="font-size: 0.75rem;">Navegación libre</p>
                    </div>
                <?php endif; ?>

                <div class="list-group list-group-flush">
                    <?php foreach ($nav_items as $item): ?>
                        <a href="<?= e($item['href']) ?>"
                           class="list-group-item list-group-item-action bg-transparent border-0 py-3 <?= $active_page === $item['id'] ? 'text-warning active' : 'text-white' ?>">
                            <i class="<?= e($item['icon']) ?> me-3" <?= isset($item['icon_style']) ? 'style="' . e($item['icon_style']) . '"' : '' ?>></i>
                            <?= e($item['label']) ?>
                        </a>
                    <?php endforeach; ?>

                    <div class="mt-3 mb-1 ps-3 text-white-50" style="font-size: 0.7rem; letter-spacing: 1px; text-transform: uppercase; font-weight: bold; opacity: 0.6;">Conócenos</div>
                    <a href="https://www.instagram.com/stylecraft262026?utm_source=qr&igsh=MWZkOW1yeGxoZ2t2OQ==" target="_blank" rel="noopener noreferrer"
                       class="list-group-item list-group-item-action bg-transparent text-white border-0 py-3">
                        <i class="fab fa-instagram me-3" style="color: #E1306C !important;"></i> Instagram
                    </a>
                    <a href="https://www.tiktok.com/@style_craft26?_r=1&_t=ZS-94lhCTZ7MvN" target="_blank" rel="noopener noreferrer"
                       class="list-group-item list-group-item-action bg-transparent text-white border-0 py-3">
                        <i class="fab fa-tiktok me-3" style="color: #fff !important;"></i> TikTok
                    </a>

                    <?php if ($logged): ?>
                        <a href="logout.php" class="list-group-item list-group-item-action bg-transparent text-danger mt-3 border-top border-secondary py-3">
                            <i class="fas fa-power-off me-3"></i> Cerrar Sesión
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="list-group-item list-group-item-action bg-transparent text-warning mt-3 border-top border-secondary py-3">
                            <i class="fas fa-sign-in-alt me-3"></i> Iniciar Sesión
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Barra inferior móvil -->
    <nav class="bottom-nav-mobile">
        <ul>
            <li><a href="index.php" class="<?= $active_page === 'inicio' ? 'active' : '' ?>"><i class="fas fa-home"></i>Inicio</a></li>
            <li><a href="lienzo.php" class="<?= $active_page === 'lienzo' ? 'active' : '' ?>"><i class="fas fa-layer-group"></i>Catálogo</a></li>
            <li><a href="mis_disenos.php" class="<?= $active_page === 'mis_disenos' ? 'active' : '' ?>"><i class="fas fa-star"></i>Diseñar</a></li>
            <?php if ($logged): ?>
                <li><a href="mis_pedidos.php" class="<?= $active_page === 'mis_pedidos' ? 'active' : '' ?>"><i class="fas fa-box-open"></i>Pedidos</a></li>
            <?php else: ?>
                <li><a href="soporte.php" class="<?= $active_page === 'soporte' ? 'active' : '' ?>"><i class="fas fa-headset"></i>Soporte</a></li>
            <?php endif; ?>
        </ul>
    </nav>
    <?php
}

function render_cart_and_modals($include_size_guide = false) {
    $logged = is_logged_in();
    $current_page = basename($_SERVER['PHP_SELF'] ?? 'lienzo.php');
    if (!in_array($current_page, ['lienzo.php', 'mis_disenos.php', 'index.php', 'mis_pedidos.php', 'perfil.php', 'soporte.php'], true)) {
        $current_page = 'lienzo.php';
    }
    ?>
    <!-- Offcanvas del Carrito -->
    <div class="offcanvas offcanvas-end bg-dark text-white shadow-lg" id="cartOff">
        <div class="offcanvas-header border-bottom border-secondary">
            <h5 class="offcanvas-title fw-bold text-warning"><i class="fas fa-shopping-cart me-2"></i> Tu Pedido</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column">
            <div id="cart-container" class="flex-grow-1"></div>
            <div class="mt-4 pt-3 border-top border-secondary">
                <div class="d-flex justify-content-between fs-4 fw-bold text-white mb-3">
                    <span>Total:</span>
                    <span class="text-warning">$<span id="cart-total">0</span> MXN</span>
                </div>
                <button id="btn-procesar-pago" class="btn btn-warning w-100 py-3 fw-bold rounded-pill shadow" onclick="abrirCheckoutModal()">
                    PROCEDER AL PAGO <i class="fas fa-credit-card ms-2"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Modal de Envío y Pago -->
    <div class="modal fade" id="checkoutModal" data-bs-backdrop="static" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content bg-dark text-white border-secondary">
                <div class="modal-header border-bottom border-secondary">
                    <h5 class="modal-title fw-bold text-warning"><i class="fas fa-truck-fast me-2"></i> Datos de Envío y Pago</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <?php if (!$logged): ?>
                        <div id="guest-checkout-notice" class="text-center py-3">
                            <i class="fas fa-user-lock fa-3x text-warning mb-3"></i>
                            <h5 class="fw-bold text-white mb-2">Inicia sesión para finalizar tu compra</h5>
                            <p class="text-white-50 small mb-4">
                                Para proteger tu pedido, enviarte tu comprobante y permitirte rastrear el envío en tiempo real, necesitas una cuenta.
                                <strong class="text-warning d-block mt-1">Tu carrito se conservará guardado.</strong>
                            </p>
                            <a href="login.php?redirect=<?= urlencode($current_page . '?open_checkout=1') ?>"
                               class="btn btn-warning w-100 py-2 fw-bold rounded-pill shadow">
                                <i class="fas fa-sign-in-alt me-2"></i> Iniciar Sesión o Crear Cuenta
                            </a>
                        </div>
                    <?php else: ?>
                        <div id="shipping-form">
                            <div class="mb-3">
                                <label class="form-label text-white-50 small">Dirección Completa (Calle y Número)</label>
                                <input type="text" id="envio-direccion" class="form-control bg-secondary text-white border-0" placeholder="Ej. Av. Central 123" required>
                                <div id="error-direccion" class="text-danger small mt-1 fw-bold" style="display:none; font-size: 0.75rem;"></div>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-8">
                                    <label class="form-label text-white-50 small">Ciudad / Municipio</label>
                                    <input type="text" id="envio-ciudad" class="form-control bg-secondary text-white border-0" placeholder="Ej. Ecatepec" required>
                                    <div id="error-ciudad" class="text-danger small mt-1 fw-bold" style="display:none; font-size: 0.75rem;"></div>
                                </div>
                                <div class="col-4">
                                    <label class="form-label text-white-50 small">Código Postal</label>
                                    <input type="text" id="envio-cp" class="form-control bg-secondary text-white border-0" placeholder="55000" maxlength="5" required>
                                    <div id="error-cp" class="text-danger small mt-1 fw-bold" style="display:none; font-size: 0.75rem;"></div>
                                </div>
                            </div>
                            <div class="mb-4">
                                <label class="form-label text-white-50 small">Teléfono de Contacto</label>
                                <input type="tel" id="envio-telefono" class="form-control bg-secondary text-white border-0" placeholder="10 dígitos" maxlength="10" required>
                                <div id="error-telefono" class="text-danger small mt-1 fw-bold" style="display:none; font-size: 0.75rem;"></div>
                            </div>
                            <button id="btn-continuar-pago" class="btn btn-warning w-100 fw-bold shadow" onclick="validarEnvio()">
                                Continuar al Pago <i class="fas fa-arrow-right ms-2"></i>
                            </button>
                        </div>
                        <div id="wallet_container" class="mt-3 text-center" style="display: none;"></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if ($include_size_guide): ?>
    <!-- Modal Guía de Tallas -->
    <div class="modal fade" id="sizeGuideModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content bg-dark text-white border-secondary shadow-lg">
                <div class="modal-header border-bottom border-secondary p-4">
                    <h5 class="modal-title fw-bold text-warning"><i class="fas fa-ruler me-2"></i> Guía de Tallas y Medidas</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4 text-center">
                    <p class="text-white-50 small mb-4">Medidas en centímetros aproximadas (Ancho x Largo) para tu referencia.</p>
                    <div class="table-responsive rounded border border-secondary border-opacity-25 shadow">
                        <table class="table table-dark table-hover mb-0 text-center align-middle">
                            <thead style="background: rgba(212, 175, 55, 0.15);">
                                <tr>
                                    <th class="py-3 border-secondary text-warning fw-bold">TALLA</th>
                                    <th class="py-3 border-secondary text-white fw-bold">ANCHO (cm)</th>
                                    <th class="py-3 border-secondary text-white fw-bold">LARGO (cm)</th>
                                </tr>
                            </thead>
                            <tbody class="text-white-50">
                                <tr><td class="py-3 border-secondary text-white fw-bold">CH (S)</td><td>45</td><td>68</td></tr>
                                <tr><td class="py-3 border-secondary text-white fw-bold">M</td><td>50</td><td>70</td></tr>
                                <tr><td class="py-3 border-secondary text-white fw-bold">G (L)</td><td>55</td><td>73</td></tr>
                                <tr><td class="py-3 border-secondary text-white fw-bold">XL</td><td>60</td><td>76</td></tr>
                                <tr><td class="py-3 border-secondary text-white fw-bold">2XL</td><td>65</td><td>79</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <script>
        window.IS_LOGGED_IN = <?= $logged ? 'true' : 'false' ?>;
    </script>
    <?php
}
