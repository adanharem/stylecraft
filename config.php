<?php
require_once __DIR__ . '/includes/security.php';
$external_env = dirname(__DIR__) . '/.env';
load_env_file(is_file($external_env) ? $external_env : __DIR__ . '/.env');
send_security_headers();

// HARDENING DE SESIÓN: Evita inyecciones de JavaScript intentando robar la sesión.
if (session_status() === PHP_SESSION_NONE) {
    $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 86400, // 24 horas
        'path' => '/',
        'domain' => '',
        'secure' => $is_https, // True si el servidor tiene SSL activado
        'httponly' => true, // Previene acceso a la cookie desde JS (Anti-XSS)
        'samesite' => 'Lax' // Previene ataques CSRF en navegadores modernos
    ]);
    session_start();
}

date_default_timezone_set('America/Mexico_City');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$dbhost = env_val('DB_HOST', 'localhost');
$dbuser = env_val('DB_USER', '');
$dbpass = env_val('DB_PASS', '');
$dbname = env_val('DB_NAME', '');

define('MP_ACCESS_TOKEN', env_val('MP_ACCESS_TOKEN', ''));
define('MP_PUBLIC_KEY', env_val('MP_PUBLIC_KEY', ''));
define('MP_WEBHOOK_SECRET', env_val('MP_WEBHOOK_SECRET', ''));
define('GOOGLE_CLIENT_ID', env_val('GOOGLE_CLIENT_ID', ''));
define('SMTP_HOST', env_val('SMTP_HOST', 'smtp.gmail.com'));
define('SMTP_PORT', (int)env_val('SMTP_PORT', '587'));
define('SMTP_USER', env_val('SMTP_USER', ''));
define('SMTP_PASS', env_val('SMTP_PASS', ''));
define('SUPPORT_EMAIL', env_val('SUPPORT_EMAIL', 'soporte@stylecraft.website'));

function obtener_conexion() {
    global $dbhost, $dbuser, $dbpass, $dbname;
    try {
        $conn = new mysqli($dbhost, $dbuser, $dbpass, $dbname);
        $conn->set_charset("utf8mb4");
        return $conn;
    } catch (mysqli_sql_exception $e) {
        error_log("Error crítico de conexión a la Base de Datos: " . $e->getMessage());
        die("Error interno de conexión con el servidor. Intenta más tarde.");
    }
}

define('UPLOAD_DIR', __DIR__ . '/static/uploads/');
if (!file_exists(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

// ── PLAYERAS BASE (Hardcodeadas — la tabla inventario_bases NO tiene imágenes) ─
// La tabla inventario_bases solo gestiona stock (id, nombre, stock).
// Las rutas de imagen viven aquí y NUNCA se sobreescriben desde la BD.
$BASES = [
    ["id" => 1, "nombre" => "Negra",              "precio" => 250.00, "img_frente" => "static/img/negra_frente.jpg",   "img_espalda" => "static/img/negra_espalda.jpg"],
    ["id" => 2, "nombre" => "Blanca",             "precio" => 250.00, "img_frente" => "static/img/Blanca_frente.jpg",  "img_espalda" => "static/img/Blanca_espalda.jpg"],
    ["id" => 3, "nombre" => "Azul Intenso",       "precio" => 250.00, "img_frente" => "static/img/Azul_frente.jpg",   "img_espalda" => "static/img/Azul_espalda.jpg"],
    ["id" => 4, "nombre" => "Arena",              "precio" => 250.00, "img_frente" => "static/img/Arena_frente.jpg",  "img_espalda" => "static/img/Arena_espalda.jpg"],
    ["id" => 5, "nombre" => "Gris Lavado",        "precio" => 250.00, "img_frente" => "static/img/Gris_frente.jpg",   "img_espalda" => "static/img/Gris_espalda.jpg"],
    ["id" => 6, "nombre" => "Verde Olivo",        "precio" => 250.00, "img_frente" => "static/img/Verde_frente.jpg",  "img_espalda" => "static/img/Verde_espalda.jpg"],
    ["id" => 7, "nombre" => "Producto de Prueba", "precio" =>  10.00, "img_frente" => "static/img/negra_frente.jpg",  "img_espalda" => "static/img/negra_espalda.jpg"],
];

// ── STICKERS para "Crea tu diseño" (mis_disenos.php) ─────────────────────────
$ESTAMPADOS = [
    ["nombre" => "Sin Estampado", "url" => ""],
    ["nombre" => "Spotify",       "url" => "static/img/Spotify.png"],
    ["nombre" => "Corazón",       "url" => "static/img/Corazón.png"],
    ["nombre" => "Cráneo",        "url" => "static/img/Cráneo.png"],
    ["nombre" => "Cabra",         "url" => "static/img/Cabra.png"],
    ["nombre" => "Flama",         "url" => "static/img/Flama.png"],
    ["nombre" => "Flor",          "url" => "static/img/Flor.png"],
];

// ── DISEÑOS CATÁLOGO para "Nuestros Diseños" (lienzo.php) ────────────────────
$ESTAMPADOS_CATALOGO = [
    ["nombre" => "Sin Estampado",              "url" => ""],
    ["nombre" => "Cristiano Ronaldo (Claras)", "url" => "static/img/Cristiano Ronaldo Claras.png"],
    ["nombre" => "Cristiano Ronaldo (Oscuras)","url" => "static/img/Cristiano Ronaldo Oscuras.png"],
    ["nombre" => "Leo Messi (Claras)",         "url" => "static/img/Leo Messi Claras.png"],
    ["nombre" => "Leo Messi (Oscuras)",        "url" => "static/img/Leo Messi Oscuras.png"],
    ["nombre" => "Lamine Yamal (Claras)",      "url" => "static/img/Lamine Yamal Claras.png"],
    ["nombre" => "Lamine Yamal (Oscuras)",     "url" => "static/img/Lamine Yamal Oscuras.png"],
    ["nombre" => "Hades66 (Claras)",           "url" => "static/img/Hades66 Claras.png"],
    ["nombre" => "Hades66 (Oscuras)",          "url" => "static/img/Hades66 Oscuras.png"],
];

// ── CARGA DINÁMICA DESDE inventario_items ────────────────────────────────────
// Solo AGREGA items nuevos creados en el panel admin (nunca reemplaza los de arriba).
// Estructura real de inventario_items: id, nombre, url, categoria, precio_extra,
//   tipo_prenda ('ambas' | 'claras' | 'oscuras'), created_at
//
// Lógica de clasificación:
//   tipo_prenda = 'ambas'              → ESTAMPADOS  (sticker, aparece en mis_disenos)
//   tipo_prenda = 'claras' o 'oscuras' → ESTAMPADOS_CATALOGO  (aparece en lienzo)
function cargar_items_adicionales() {
    global $ESTAMPADOS, $ESTAMPADOS_CATALOGO;
    try {
        $conn = obtener_conexion();
        $check = $conn->query("SHOW TABLES LIKE 'inventario_items'");
        if ($check && $check->num_rows > 0) {
            $res = $conn->query("SELECT id, nombre, url, tipo_prenda FROM inventario_items ORDER BY id ASC");
            while ($item = $res->fetch_assoc()) {
                $entry = ["id" => $item['id'], "nombre" => $item['nombre'], "url" => $item['url']];
                if ($item['tipo_prenda'] === 'ambas') {
                    // Evitar duplicados por URL
                    $existe = false;
                    foreach ($ESTAMPADOS as $s) {
                        if ($s['url'] === $item['url']) { $existe = true; break; }
                    }
                    if (!$existe) $ESTAMPADOS[] = $entry;
                } else {
                    $existe = false;
                    foreach ($ESTAMPADOS_CATALOGO as $c) {
                        if ($c['url'] === $item['url']) { $existe = true; break; }
                    }
                    if (!$existe) $ESTAMPADOS_CATALOGO[] = $entry;
                }
            }
        }
        $conn->close();
    } catch (Exception $e) {
        // Fallo silencioso — los arrays hardcodeados permanecen intactos
    }
}
function cargar_bases_inventario() {
    global $BASES;
    try {
        $conn = obtener_conexion();
        $check = $conn->query("SHOW TABLES LIKE 'inventario_bases'");
        if ($check && $check->num_rows > 0) {
            $cols = [];
            $col_res = $conn->query("SHOW COLUMNS FROM inventario_bases");
            while ($c = $col_res->fetch_assoc()) {
                $cols[] = $c['Field'];
            }
            $has_precio = in_array('precio', $cols, true);
            $has_imgs   = in_array('img_frente', $cols, true) && in_array('img_espalda', $cols, true);
            $has_stock  = in_array('stock', $cols, true);

            $res = $conn->query("SELECT * FROM inventario_bases ORDER BY id ASC");
            $db_rows = [];
            while ($r = $res->fetch_assoc()) {
                $db_rows[(int)$r['id']] = $r;
            }

            foreach ($BASES as &$base) {
                $bid = (int)$base['id'];
                if (isset($db_rows[$bid])) {
                    if ($has_stock && isset($db_rows[$bid]['stock'])) {
                        $base['stock'] = (int)$db_rows[$bid]['stock'];
                    }
                    if ($has_precio && isset($db_rows[$bid]['precio']) && (float)$db_rows[$bid]['precio'] > 0) {
                        $base['precio'] = (float)$db_rows[$bid]['precio'];
                    }
                }
            }
            unset($base);

            // Agregar nuevas bases creadas desde el panel admin si traen imágenes válidas
            if ($has_imgs) {
                $known_ids = array_column($BASES, 'id');
                foreach ($db_rows as $bid => $r) {
                    if (!in_array($bid, $known_ids, true) && !empty($r['img_frente']) && !empty($r['img_espalda'])) {
                        $BASES[] = [
                            "id"          => $bid,
                            "nombre"      => $r['nombre'],
                            "precio"      => $has_precio ? (float)$r['precio'] : 250.00,
                            "img_frente"  => $r['img_frente'],
                            "img_espalda" => $r['img_espalda'],
                            "stock"       => $has_stock ? (int)$r['stock'] : 0,
                        ];
                    }
                }
            }
        }
        $conn->close();
    } catch (Exception $e) {
        // Fallo silencioso — las bases predeterminadas permanecen activas
    }
}
cargar_bases_inventario();
cargar_items_adicionales();

/**
 * Devuelve las playeras visibles en la tienda (oculta "Producto de Prueba" ID 7 a clientes).
 */
function obtener_bases_tienda() {
    global $BASES;
    if (is_admin()) {
        return $BASES;
    }
    return array_values(array_filter($BASES, function ($b) {
        return (int)$b['id'] !== 7;
    }));
}




function set_flash_message($category, $message) {
    if (!isset($_SESSION['flash'])) {
        $_SESSION['flash'] = [];
    }
    $_SESSION['flash'][] = ['category' => $category, 'message' => $message];
}

function get_flash_messages() {
    if (isset($_SESSION['flash'])) {
        $messages = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $messages;
    }
    return [];
}