# StyleCraft

![PHP 8](https://img.shields.io/badge/PHP-8-777BB4)
![MySQL](https://img.shields.io/badge/MySQL-InnoDB-4479A1)
![Three.js](https://img.shields.io/badge/Three.js-0.160-black)
![Mercado Pago](https://img.shields.io/badge/Mercado%20Pago-Bricks-00B1EA)

Tienda en línea de playeras personalizadas. El cliente diseña su playera en un
editor 2D, la ve al instante sobre un modelo 3D que puede girar 360°, paga con
Mercado Pago y sigue su pedido. El negocio administra producción, inventario y
finanzas desde su propio panel.

**Demo en vivo:** [stylecraft.website](https://stylecraft.website/)

![Editor con vista 3D](docs/capturas/editor3d.png)

## Funciones principales

- **Editor 2D y 3D sincronizados:** imágenes, stickers y textos se proyectan
  sobre un modelo `.glb` con `DecalGeometry`; el diseño también se puede mover
  directamente sobre la playera con raycasting.
- **Pagos con Mercado Pago:** antes de crear el pedido, el servidor consulta el
  pago en la API oficial y compara estado, moneda, monto y referencia.
- **Webhook:** registra el pedido aunque el cliente cierre la pestaña. Valida la
  firma HMAC SHA-256 cuando `MP_WEBHOOK_SECRET` está configurado.
- **Panel de administración:** pedidos por estado, inventario, gráficas de
  ingresos, corte de caja en `.xls` y exportación de cada diseño para impresión
  DTF.
- **Cuentas:** registro, acceso con Google, recuperación de contraseña y avisos
  por correo.
- **PWA:** se puede instalar y guarda en caché los archivos estáticos.

## Capturas

| Editor 2D | Carrito |
|---|---|
| ![Editor 2D](docs/capturas/editor2d.png) | ![Carrito](docs/capturas/carrito.png) |

| Finanzas | Producción |
|---|---|
| ![Panel de finanzas](docs/capturas/finanzas.png) | ![Panel de producción](docs/capturas/produccion.png) |

| Inventario | En el celular |
|---|---|
| ![Panel de inventario](docs/capturas/inventario.png) | <img src="docs/capturas/movil.png" alt="Editor en el celular" width="260"> |

Los datos que aparecen en las capturas son ficticios.

## Decisiones técnicas

| Problema | Solución | Dónde |
|---|---|---|
| El navegador podría alterar el precio | El servidor lo recalcula y descarta el que recibe | `includes/security.php` |
| Un mismo pago puede llegar dos veces (retorno y webhook) | El ID del pago identifica al pedido: el segundo aviso no crea otro ni descuenta stock | `api/procesar_pedido.php` |
| Dos personas compran la última playera | `UPDATE ... WHERE stock > 0` dentro de una transacción; si falta una prenda, se revierte todo el pedido | `api/procesar_pedido.php` |
| Archivos disfrazados de imagen | Se valida el tipo MIME real y se guardan con nombre aleatorio | `includes/security.php` |
| Fuerza bruta y spam | Límite de intentos por IP con ventana deslizante | `includes/security.php` |
| Fórmulas maliciosas en el Excel exportado | Se neutralizan las celdas que empiezan con `=`, `+`, `-` o `@` | `admin/exportar_corte.php` |

Además: tokens CSRF, consultas preparadas, Content Security Policy, cookies de
sesión `HttpOnly` y `SameSite`, y tokens de recuperación guardados como hash.

## Estructura

```
├── index.php, lienzo.php, mis_disenos.php …   Páginas de la tienda
├── admin/        Producción, inventario y finanzas
├── api/          Carrito, pagos, webhook, acceso con Google y correos
├── includes/     Seguridad y diseño común
├── static/       CSS, JavaScript, imágenes y modelo 3D
├── database/     Esquema de la base de datos
└── phpmailer/    Biblioteca PHPMailer 6.10
```

## Ejecutar en local

Necesitas PHP 8 (con `mysqli`, `curl`, `fileinfo` y `mbstring`) y MySQL o
MariaDB. XAMPP incluye todo.

1. Crea la base de datos e importa el esquema:

   ```bash
   mysql -u root -e "CREATE DATABASE stylecraft CHARACTER SET utf8mb4"
   mysql -u root stylecraft < database/schema.sql
   ```

2. Copia `.env.example` como `.env` y escribe los datos de tu base. Mercado
   Pago, Google y SMTP solo hacen falta para probar pagos, acceso con Google y
   correos.

3. Inicia el servidor y abre <http://localhost:8000>:

   ```bash
   php -S localhost:8000
   ```

4. Para entrar al panel (`/admin/produccion.php`), regístrate en la tienda y
   cambia el rol de tu cuenta:

   ```sql
   UPDATE usuarios SET rol = 'admin' WHERE correo = 'tu_correo@ejemplo.com';
   ```

> Las artes del catálogo «Nuestros Diseños» no se incluyen porque contienen
> fotografías de terceros, así que esa sección aparece sin imágenes. El editor
> funciona completo con los stickers incluidos.

## Autor

**Adán Harem Zenea Olguín** · [Portafolio](https://adanharem.github.io/) ·
[GitHub](https://github.com/adanharem)
