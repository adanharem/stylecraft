-- Esquema de StyleCraft (MySQL 8 / MariaDB 10.4+).
-- Crea antes la base e importa este archivo desde phpMyAdmin o con:
--   mysql -u usuario -p stylecraft < database/schema.sql

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS usuarios (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nombre_completo VARCHAR(150) NOT NULL,
  usuario VARCHAR(80) NOT NULL,
  correo VARCHAR(190) NOT NULL,
  password VARCHAR(255) NOT NULL,
  rol VARCHAR(20) NOT NULL DEFAULT 'cliente',
  UNIQUE KEY uq_usuarios_usuario (usuario),
  UNIQUE KEY uq_usuarios_correo (correo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS recuperacion_password (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  correo VARCHAR(190) NOT NULL,
  token CHAR(64) NOT NULL COMMENT 'SHA-256 del token enviado por correo',
  expiracion DATETIME NOT NULL,
  KEY idx_recuperacion_correo (correo),
  UNIQUE KEY uq_recuperacion_token (token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventario_bases (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  precio DECIMAL(10,2) NOT NULL DEFAULT 250.00,
  img_frente VARCHAR(255) NOT NULL DEFAULT '',
  img_espalda VARCHAR(255) NOT NULL DEFAULT '',
  stock INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventario_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  url VARCHAR(255) NOT NULL,
  categoria VARCHAR(80) DEFAULT NULL,
  precio_extra DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  tipo_prenda ENUM('ambas','claras','oscuras') NOT NULL DEFAULT 'ambas',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pedidos (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  total DECIMAL(10,2) NOT NULL,
  direccion_envio VARCHAR(255) NOT NULL,
  ciudad VARCHAR(120) NOT NULL,
  codigo_postal CHAR(5) NOT NULL,
  telefono_contacto VARCHAR(15) NOT NULL,
  estado_pedido VARCHAR(30) NOT NULL DEFAULT 'En Producción',
  transaccion_paypal_id VARCHAR(64) NOT NULL COMMENT 'ID del pago en Mercado Pago',
  fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pedidos_transaccion (transaccion_paypal_id),
  KEY idx_pedidos_fecha (fecha),
  CONSTRAINT fk_pedidos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS detalles_pedido (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  pedido_id INT UNSIGNED NOT NULL,
  base_id INT UNSIGNED NOT NULL,
  texto_cliente VARCHAR(255) DEFAULT NULL,
  stickers_usados TEXT,
  configuracion_lienzo LONGTEXT COMMENT 'JSON con la posición de cada elemento',
  precio_final DECIMAL(10,2) NOT NULL,
  talla VARCHAR(10) NOT NULL DEFAULT 'M',
  KEY idx_detalles_base (base_id),
  CONSTRAINT fk_detalles_pedido FOREIGN KEY (pedido_id) REFERENCES pedidos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Playeras base: los id coinciden con $BASES en config.php.
INSERT IGNORE INTO inventario_bases (id, nombre, precio, img_frente, img_espalda, stock) VALUES
  (1, 'Negra',        250.00, 'static/img/negra_frente.jpg',  'static/img/negra_espalda.jpg',  25),
  (2, 'Blanca',       250.00, 'static/img/Blanca_frente.jpg', 'static/img/Blanca_espalda.jpg', 25),
  (3, 'Azul Intenso', 250.00, 'static/img/Azul_frente.jpg',   'static/img/Azul_espalda.jpg',   25),
  (4, 'Arena',        250.00, 'static/img/Arena_frente.jpg',  'static/img/Arena_espalda.jpg',  25),
  (5, 'Gris Lavado',  250.00, 'static/img/Gris_frente.jpg',   'static/img/Gris_espalda.jpg',   25),
  (6, 'Verde Olivo',  250.00, 'static/img/Verde_frente.jpg',  'static/img/Verde_espalda.jpg',  25);
