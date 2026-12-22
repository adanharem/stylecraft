<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

require_once __DIR__ . '/phpmailer/src/Exception.php';
require_once __DIR__ . '/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/phpmailer/src/SMTP.php';

function crear_mailer_smtp($from_name = 'StyleCraft') {
    $mail = new PHPMailer(true);
    $mail->SMTPDebug  = 0;
    $mail->isSMTP();
    $mail->Host       = defined('SMTP_HOST') ? SMTP_HOST : 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = defined('SMTP_USER') ? SMTP_USER : '';
    $mail->Password   = defined('SMTP_PASS') ? SMTP_PASS : '';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = defined('SMTP_PORT') ? SMTP_PORT : 587;
    $mail->CharSet    = 'UTF-8';
    $mail->setFrom($mail->Username, $from_name);
    return $mail;
}

function mail_esc($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function enviar_correo_confirmacion($destinatario, $nombre_cliente, $pedido_id, $total, $ciudad, $cart = []) {
    $total_formateado = number_format((float)$total, 2);
    $pedido_id_safe = (int)$pedido_id;
    $nombre_safe = mail_esc($nombre_cliente);
    $ciudad_safe = mail_esc($ciudad);
    $subject = "¡Tu pedido #$pedido_id_safe en StyleCraft ha sido confirmado!";
    $items_html = "";
    
    foreach ($cart as $item) {
        $img_frente = mail_esc("https://stylecraft.website/" . ltrim((string)$item['img_frente'], '/'));
        // Algunas bases pueden no tener espalda en versiones viejas del carrito
        $img_espalda = isset($item['img_espalda'])
            ? mail_esc("https://stylecraft.website/" . ltrim((string)$item['img_espalda'], '/'))
            : $img_frente;
        
        $nombre = mail_esc($item['nombre_base']);
        $talla = mail_esc($item['talla'] ?? 'M');
        $precio = number_format((float)$item['precio_total'], 2);
        $texto = !empty($item['tiene_texto']) ? mail_esc($item['texto']) : "No incluye";
        
        $stickers_list = is_array($item['stickers'] ?? null) ? $item['stickers'] : [];
        $stickers_names = count($stickers_list) > 0 ? mail_esc(implode(", ", array_column($stickers_list, 'nombre'))) : "Sin estampados";
        $stickers_imgs = "";
        
        if (count($stickers_list) > 0) {
            foreach ($stickers_list as $stk) {
                $raw_url = (string)($stk['url'] ?? '');
                $stk_url = mail_esc((strpos($raw_url, 'http') === 0) ? $raw_url : "https://stylecraft.website/" . ltrim($raw_url, '/'));
                $stk_title = mail_esc($stk['nombre'] ?? '');
                $stickers_imgs .= '<img src="' . $stk_url . '" style="width: 35px; height: 35px; object-fit: contain; margin-right: 5px; background: #fff; border-radius: 4px; border: 1px solid #444;" title="' . $stk_title . '">';
            }
        }

        $items_html .= <<<HTML
        <div style="display: flex; padding: 15px 0; border-bottom: 1px solid #333;">
            <div style="display: flex; flex-direction: column; gap: 8px; margin-right: 15px;">
                <div style="display: flex; gap: 5px;">
                    <div style="width: 55px; height: 55px; background: #000; border-radius: 8px; overflow: hidden; border: 1px solid #444;">
                        <img src="$img_frente" style="width: 100%; height: 100%; object-fit: contain;" alt="Frente">
                    </div>
                    <div style="width: 55px; height: 55px; background: #000; border-radius: 8px; overflow: hidden; border: 1px solid #444;">
                        <img src="$img_espalda" style="width: 100%; height: 100%; object-fit: contain;" alt="Espalda">
                    </div>
                </div>
                <!-- Miniaturas de los diseños abajo de las playeras -->
                <div style="display: flex; flex-wrap: wrap;">
                    $stickers_imgs
                </div>
            </div>
            <div style="flex: 1;">
                <p style="margin: 0; color: #fff; font-weight: bold; font-size: 15px;">$nombre</p>
                <p style="margin: 3px 0; color: #d4af37; font-size: 13px; font-weight: bold;">TALLA: $talla</p>
                <p style="margin: 3px 0; color: #888; font-size: 11px;">Diseño: <span style="color: #bbb;">$stickers_names</span></p>
                <p style="margin: 3px 0; color: #888; font-size: 11px;">Texto: <span style="color: #bbb;">$texto</span></p>
            </div>
            <div style="text-align: right;">
                <p style="margin: 0; color: #d4af37; font-weight: bold; font-size: 16px;">$$precio</p>
            </div>
        </div>
HTML;
    }

    $html_content = <<<HTML
    <html>
    <body style="font-family: 'Inter', system-ui, Arial, sans-serif; color: #eee; background-color: #0c0c0c; padding: 0; margin: 0;">
        <div style="max-width: 600px; margin: 40px auto; background-color: #121212; border: 1px solid #222; border-radius: 12px; overflow: hidden; box-shadow: 0 40px 100px rgba(0,0,0,0.8);">
            <!-- Header -->
            <div style="padding: 40px 30px; text-align: center; background: linear-gradient(180deg, #1a1a1a 0%, #121212 100%); border-bottom: 1px solid #222;">
                <img src="https://stylecraft.website/static/img/Logo.png" style="width: 80px; height: 80px; border-radius: 15px; border: 1px solid #d4af37; background: #000; padding: 5px;">
                <h1 style="color: #ffffff; letter-spacing: 5px; margin-top: 20px; margin-bottom: 5px; font-size: 24px; font-weight: 800;">STYLECRAFT</h1>
                <p style="color: #d4af37; font-size: 11px; text-transform: uppercase; letter-spacing: 3px; font-weight: bold;">Confirmation Receipt</p>
            </div>
            
            <!-- Welcome -->
            <div style="padding: 30px;">
                <h2 style="color: #fff; font-size: 20px; border-left: 3px solid #d4af37; padding-left: 15px;">¡Hola, $nombre_safe!</h2>
                <p style="color: #888; line-height: 1.6; font-size: 14px;">Hemos recibido de manera exitosa la confirmación de tu pago. Tu pedido ya está en manos de nuestro equipo de diseño y producción para que luzca perfecto.</p>
                
                <!-- Quick Info Row -->
                <div style="display: flex; gap: 10px; margin: 25px 0;">
                    <div style="flex: 1; min-height:60px; background: #1a1a1a; padding: 12px; border-radius: 8px; border: 1px solid #222; text-align: center;">
                        <p style="margin: 0; font-size: 10px; color: #d4af37; font-weight: bold; text-transform: uppercase;">Folio de Orden</p>
                        <p style="margin: 5px 0 0 0; color: #fff; font-weight: bold; font-size: 15px;">#$pedido_id_safe</p>
                    </div>
                    <div style="flex: 1; min-height:60px; background: #1a1a1a; padding: 12px; border-radius: 8px; border: 1px solid #222; text-align: center;">
                        <p style="margin: 0; font-size: 10px; color: #d4af37; font-weight: bold; text-transform: uppercase;">Estado</p>
                        <p style="margin: 5px 0 0 0; color: #fff; font-weight: bold; font-size: 15px;">Producción</p>
                    </div>
                    <div style="flex: 1; min-height:60px; background: #1a1a1a; padding: 12px; border-radius: 8px; border: 1px solid #222; text-align: center;">
                        <p style="margin: 0; font-size: 10px; color: #d4af37; font-weight: bold; text-transform: uppercase;">Destino</p>
                        <p style="margin: 5px 0 0 0; color: #fff; font-weight: bold; font-size: 15px; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;">$ciudad_safe</p>
                    </div>
                </div>

                <!-- Product List Header -->
                <h3 style="color: #fff; font-size: 14px; text-transform: uppercase; letter-spacing: 1px; margin-top: 40px; border-bottom: 1px solid #333; padding-bottom: 10px;">Artículos del Pedido</h3>
                
                $items_html
                
                <!-- Total Section -->
                <div style="margin-top: 25px; padding: 20px; background: rgba(212, 175, 55, 0.05); border-radius: 12px; border: 1px dashed rgba(212, 175, 55, 0.3);">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="color: #888; font-size: 14px; font-weight: bold;">TOTAL PAGADO</span>
                        <span style="color: #d4af37; font-size: 22px; font-weight: 800;">\$$total_formateado MXN</span>
                    </div>
                </div>

                <!-- Track Button -->
                <div style="text-align: center; margin-top: 40px;">
                    <a href="https://stylecraft.website/mis_pedidos.php" style="background-color: #d4af37; color: #121212; padding: 15px 40px; text-decoration: none; border-radius: 50px; font-weight: bold; font-size: 14px; display: inline-block;">RASTREAR MI PEDIDO</a>
                </div>

                <p style="font-size: 11px; color: #555; text-align: center; margin-top: 40px;">Recibirás otro correo cuando tu paquete sea despachado.<br>Este es un correo automático, por favor no respondas.</p>
            </div>
            
            <!-- Footer -->
            <div style="padding: 20px; background: #0c0c0c; border-top: 1px solid #222; text-align: center;">
                <p style="color: #444; font-size: 10px; margin: 0; letter-spacing: 2px;">STYLECRAFT PLATFORM © 2026</p>
            </div>
        </div>
    </body>
    </html>
HTML;

    try {
        $mail = crear_mailer_smtp('StyleCraft');
        $mail->addAddress($destinatario, $nombre_cliente);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html_content;
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Error al enviar correo: {$e->getMessage()}");
        return false;
    }
}

function enviar_correo_recuperacion($destinatario, $nombre_cliente, $link) {
    $subject = "Restablece tu contraseña - StyleCraft";
    $nombre_safe = mail_esc($nombre_cliente);
    $link_safe = mail_esc($link);

    $html_content = <<<HTML
    <html>
    <body style="font-family: 'Inter', 'Segoe UI', Arial, sans-serif; color: #f4f4f4; background-color: #121212; padding: 20px;">
        <div style="max-width: 600px; margin: 0 auto; background-color: #1a1a1a; padding: 30px; border-radius: 12px; border: 1px solid #333; border-top: 5px solid #d4af37; box-shadow: 0 10px 30px rgba(0,0,0,0.5);">
            <div style="text-align: center; margin-bottom: 30px;">
                <h2 style="color: #ffffff; margin-bottom: 5px; font-weight: 800; letter-spacing: 2px;">STYLE<span style="color: #d4af37;">CRAFT</span></h2>
                <p style="color: #d4af37; font-size: 12px; margin-top: 0; text-transform: uppercase; letter-spacing: 1px;">Recuperación de Acceso</p>
            </div>
            <hr style="border: none; border-top: 1px solid #333; margin: 20px 0;">
            <h3 style="color: #ffffff; text-align: center;">Hola, $nombre_safe</h3>
            <p style="color: #ccc; line-height: 1.6; text-align: center;">Recibimos una solicitud para restablecer tu contraseña. Si no fuiste tú, ignora este mensaje.</p>
            <p style="color: #ccc; line-height: 1.6; text-align: center;">Para cambiar tu contraseña, haz clic en el siguiente botón. El enlace expirará en 1 hora.</p>
            
            <div style="text-align: center; margin: 40px 0;">
                <a href="$link_safe" style="background-color: #d4af37; color: #121212; padding: 15px 35px; text-decoration: none; border-radius: 50px; font-weight: bold; font-size: 16px; display: inline-block;">Restablecer Contraseña</a>
            </div>
            
            <div style="background-color: #0a0a0a; padding: 15px; border-radius: 8px; border: 1px solid #333; text-align: center;">
                <p style="font-size: 13px; color: #888; margin-bottom: 5px;">Si el botón no funciona, copia y pega este enlace:</p>
                <p style="font-size: 11px; color: #d4af37; word-break: break-all; margin: 0;">$link_safe</p>
            </div>
            
            <div style="margin-top: 40px; font-size: 11px; color: #555; text-align: center; font-weight: bold;">ESTE ES UN CORREO AUTOMÁTICO, NO RESPONDAS.</div>
        </div>
    </body>
    </html>
HTML;

    try {
        $mail = crear_mailer_smtp('StyleCraft');
        $mail->addAddress($destinatario, $nombre_cliente);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html_content;
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Error al enviar correo de recuperación (PHPMailer): {$e->getMessage()}");
        return false;
    }
}

function enviar_correo_soporte($nombre, $correo, $asunto, $mensaje) {
    $support_email = defined('SUPPORT_EMAIL') ? SUPPORT_EMAIL : 'soporte@stylecraft.website';
    $exito_admin = false;
    $asunto_limpio = str_replace(["\r", "\n"], ' ', (string)$asunto);

    try {
        $mail = crear_mailer_smtp('Soporte Web');
        // Para evitar bloqueos estrictos de SPAM, no usamos addReplyTo con un correo externo
        $mail->addAddress($support_email, 'Admin');

        $mail->isHTML(false); // TEXTO PLANO ESTRICTO
        $mail->Subject = "NUEVO TICKET: $asunto_limpio";
        
        $cuerpo_plano = "Tienes un nuevo mensaje de soporte desde la plataforma.\n\n";
        $cuerpo_plano .= "DATOS DEL CLIENTE:\n";
        $cuerpo_plano .= "Nombre: $nombre\n";
        $cuerpo_plano .= "Correo: $correo\n\n";
        $cuerpo_plano .= "MENSAJE DEL CLIENTE:\n";
        $cuerpo_plano .= "$mensaje\n\n";
        $cuerpo_plano .= "--------------------------------------------------\n";
        $cuerpo_plano .= "Para responder, copia y pega el correo del cliente en un mensaje nuevo.";

        $mail->Body = $cuerpo_plano;
        $mail->send();
        $exito_admin = true;
    } catch (Exception $e) {
        error_log("Error al enviar correo de soporte a Admin (PHPMailer): {$e->getMessage()}");
    }

    // 2) ENVIAR CORREO DE AUTO-RESPUESTA AL CLIENTE
    $nombre_safe = mail_esc($nombre);
    $asunto_safe = mail_esc($asunto_limpio);
    $subject_cliente = "Hemos recibido tu mensaje - StyleCraft Soporte";
    $html_cliente = <<<HTML
    <html>
    <body style="font-family: 'Inter', 'Segoe UI', Arial, sans-serif; color: #f4f4f4; background-color: #121212; padding: 20px;">
        <div style="max-width: 600px; margin: 0 auto; background-color: #1a1a1a; padding: 30px; border-radius: 12px; border: 1px solid #333; border-top: 5px solid #d4af37; box-shadow: 0 10px 30px rgba(0,0,0,0.5);">
            <div style="text-align: center; margin-bottom: 30px;">
                <h2 style="color: #ffffff; margin-bottom: 5px; font-weight: 800; letter-spacing: 2px;">STYLE<span style="color: #d4af37;">CRAFT</span></h2>
                <p style="color: #d4af37; font-size: 12px; margin-top: 0; text-transform: uppercase; letter-spacing: 1px;">Soporte Técnico</p>
            </div>
            <hr style="border: none; border-top: 1px solid #333; margin: 20px 0;">
            <h3 style="color: #ffffff;">Hola <strong>$nombre_safe</strong>,</h3>
            <p style="color: #ccc; line-height: 1.6;">Hemos recibido tu mensaje correctamente y nuestro equipo ya está manos a la obra.</p>
            <div style="background-color: #0a0a0a; padding: 20px; border-radius: 8px; margin: 25px 0; border-left: 3px solid #d4af37; border-right: 1px solid #333; border-top: 1px solid #333; border-bottom: 1px solid #333;">
                <p style="margin: 0; color: #888; font-size: 13px; text-transform: uppercase;">Asunto Registrado:</p>
                <p style="margin: 5px 0 0 0; color: #fff; font-weight: bold; font-size: 16px;">$asunto_safe</p>
            </div>
            <p style="color: #ccc; line-height: 1.6;">Revisaremos tu caso a detalle y te contactaremos por este medio lo antes posible. Apreciamos tu paciencia.</p>
            <p style="margin-top: 30px; color: #d4af37; font-weight: bold;">Atentamente,<br>El equipo de StyleCraft</p>
            <div style="margin-top: 40px; font-size: 11px; color: #555; text-align: center; font-weight: bold;">ESTE ES UN CORREO AUTOMÁTICO, NO RESPONDAS.</div>
        </div>
    </body>
    </html>
HTML;

    try {
        $mailCliente = crear_mailer_smtp('StyleCraft Soporte');
        $mailCliente->addReplyTo($support_email, 'StyleCraft Soporte');
        $mailCliente->addAddress($correo, $nombre);
        $mailCliente->isHTML(true);
        $mailCliente->Subject = $subject_cliente;
        $mailCliente->Body    = $html_cliente;
        $mailCliente->AltBody = strip_tags(str_replace(['<br>', '</p>'], "\n", $html_cliente));
        $mailCliente->send();
    } catch (Exception $e) {
        error_log("Error al enviar auto-respuesta al cliente (PHPMailer): {$e->getMessage()}");
    }

    return $exito_admin;
}

function enviar_correo_estado_pedido($destinatario, $nombre_cliente, $pedido_id, $nuevo_estado, $guia_envio = '') {
    $pedido_id_safe = (int)$pedido_id;
    $nombre_safe = mail_esc($nombre_cliente);
    $estado_safe = mail_esc($nuevo_estado);
    $guia_limpia = trim((string)$guia_envio);
    $guia_safe = mail_esc($guia_limpia);

    $titulo = "Actualización de tu pedido #$pedido_id_safe";
    $color_badge = "#d4af37";
    $mensaje_estado = "El estado de tu pedido cambió a <strong>$estado_safe</strong>.";

    if (stripos($nuevo_estado, 'Enviado') !== false) {
        $titulo = "¡Tu pedido #$pedido_id_safe va en camino!";
        $color_badge = "#2ecc71";
        $mensaje_estado = "Buenas noticias: tu playera personalizada ya salió de producción y fue enviada. Puedes revisar el avance desde <strong>Mis Pedidos</strong>.";
    } elseif (stripos($nuevo_estado, 'Entregado') !== false) {
        $titulo = "¡Tu pedido #$pedido_id_safe fue entregado!";
        $color_badge = "#2ea043";
        $mensaje_estado = "Tu paquete figura como <strong>Entregado</strong>. ¡Gracias por vestir tu propio estilo con StyleCraft!";
    } elseif (stripos($nuevo_estado, 'Cancelado') !== false) {
        $titulo = "Actualización sobre tu pedido #$pedido_id_safe";
        $color_badge = "#f85149";
        $mensaje_estado = "Tu pedido fue marcado como <strong>Cancelado</strong>. Si tienes dudas o requieres asistencia, contáctanos desde la sección de Soporte.";
    }

    $guia_html = '';
    if ($guia_limpia !== '') {
        $guia_html = <<<HTML
        <div style="background-color: #0a0a0a; padding: 16px; border-radius: 10px; margin: 20px 0; border-left: 3px solid #d4af37; border: 1px solid #333;">
            <p style="margin: 0; color: #d4af37; font-size: 11px; text-transform: uppercase; font-weight: bold; letter-spacing: 1px;">Guía / Referencia de Envío</p>
            <p style="margin: 6px 0 0 0; color: #ffffff; font-weight: bold; font-size: 16px; word-break: break-all;">$guia_safe</p>
        </div>
HTML;
    }

    $html_content = <<<HTML
    <html>
    <body style="font-family: 'Inter', 'Segoe UI', Arial, sans-serif; color: #f4f4f4; background-color: #0c0c0c; padding: 20px; margin: 0;">
        <div style="max-width: 600px; margin: 20px auto; background-color: #121212; border-radius: 12px; border: 1px solid #2a2a2a; overflow: hidden; box-shadow: 0 20px 50px rgba(0,0,0,0.6);">
            <div style="padding: 32px 24px; text-align: center; background: linear-gradient(180deg, #1a1a1a 0%, #121212 100%); border-bottom: 1px solid #222;">
                <img src="https://stylecraft.website/static/img/Logo.png" style="width: 68px; height: 68px; border-radius: 14px; border: 1px solid #d4af37; background: #000; padding: 4px;">
                <h1 style="color: #ffffff; letter-spacing: 4px; margin: 14px 0 4px; font-size: 22px; font-weight: 800;">STYLECRAFT</h1>
                <span style="display: inline-block; margin-top: 8px; padding: 5px 14px; border-radius: 50px; background: rgba(212,175,55,0.12); border: 1px solid $color_badge; color: $color_badge; font-size: 12px; font-weight: bold; text-transform: uppercase;">$estado_safe</span>
            </div>
            <div style="padding: 28px;">
                <h2 style="color: #fff; font-size: 20px; margin-top: 0;">Hola, $nombre_safe</h2>
                <p style="color: #ccc; line-height: 1.6; font-size: 14px;">$mensaje_estado</p>
                $guia_html
                <div style="text-align: center; margin: 32px 0 12px;">
                    <a href="https://stylecraft.website/mis_pedidos.php" style="background-color: #d4af37; color: #121212; padding: 14px 34px; text-decoration: none; border-radius: 50px; font-weight: bold; font-size: 14px; display: inline-block;">VER MI PEDIDO</a>
                </div>
                <p style="font-size: 11px; color: #666; text-align: center; margin-top: 28px;">Pedido #$pedido_id_safe · Este es un correo automático de StyleCraft.</p>
            </div>
        </div>
    </body>
    </html>
HTML;

    try {
        $mail = crear_mailer_smtp('StyleCraft Envíos');
        $mail->addAddress($destinatario, $nombre_cliente);
        $mail->isHTML(true);
        $mail->Subject = $titulo;
        $mail->Body    = $html_content;
        $mail->AltBody = strip_tags(str_replace(['<br>', '</p>'], "\n", $html_content));
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Error enviando correo de estado pedido #$pedido_id_safe: {$e->getMessage()}");
        return false;
    }
}