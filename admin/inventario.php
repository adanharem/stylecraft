<?php
require_once '../config.php';
require_admin(false, '../index.php');

$conexion = obtener_conexion();

// PROCESAR ACCIONES POST CON CSRF
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf(false, 'inventario.php');

    if (isset($_POST['delete_base'])) {
        $id = (int)$_POST['delete_base'];
        $stmt = $conexion->prepare("DELETE FROM inventario_bases WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        header("Location: inventario.php?msg=" . urlencode("Base eliminada"));
        exit;
    }

    if (isset($_POST['delete_item'])) {
        $id = (int)$_POST['delete_item'];
        $stmt = $conexion->prepare("DELETE FROM inventario_items WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        header("Location: inventario.php?msg=" . urlencode("Diseño eliminado"));
        exit;
    }

    // PROCESAR ACTUALIZAR STOCK
    if (isset($_POST['update_stock'])) {
        $id = (int)($_POST['base_id'] ?? 0);
        $stock = max(0, (int)($_POST['stock'] ?? 0));
        $stmt = $conexion->prepare("UPDATE inventario_bases SET stock = ? WHERE id = ?");
        $stmt->bind_param("ii", $stock, $id);
        $stmt->execute();
        $stmt->close();
        header("Location: inventario.php?msg=" . urlencode("Stock actualizado"));
        exit;
    }

    // PROCESAR AGREGAR BASE
    if (isset($_POST['add_base'])) {
        $nombre = trim($_POST['nombre'] ?? '');
        $precio = (float)($_POST['precio'] ?? 0);
        $img_frente = trim($_POST['img_frente'] ?? '');
        $img_espalda = trim($_POST['img_espalda'] ?? '');
        $stock = (int)($_POST['stock'] ?? 0);

        $cols = [];
        $col_res = $conexion->query("SHOW COLUMNS FROM inventario_bases");
        while ($c = $col_res->fetch_assoc()) $cols[] = $c['Field'];

        if (in_array('precio', $cols, true) && in_array('img_frente', $cols, true) && in_array('img_espalda', $cols, true)) {
            $stmt = $conexion->prepare("INSERT INTO inventario_bases (nombre, precio, img_frente, img_espalda, stock) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sdssi", $nombre, $precio, $img_frente, $img_espalda, $stock);
        } else {
            $stmt = $conexion->prepare("INSERT INTO inventario_bases (nombre, stock) VALUES (?, ?)");
            $stmt->bind_param("si", $nombre, $stock);
        }
        $stmt->execute();
        $stmt->close();
        header("Location: inventario.php?msg=" . urlencode("Base agregada correctamente"));
        exit;
    }

    // PROCESAR AGREGAR ITEM (Sticker/Catalogo)
    if (isset($_POST['add_item'])) {
        $nombre = trim($_POST['nombre'] ?? '');
        $url = trim($_POST['url'] ?? '');
        $tipo_prenda = in_array($_POST['tipo_prenda'] ?? '', ['ambas', 'claras', 'oscuras'], true) ? $_POST['tipo_prenda'] : 'ambas';

        $stmt = $conexion->prepare("INSERT INTO inventario_items (nombre, url, tipo_prenda) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $nombre, $url, $tipo_prenda);
        $stmt->execute();
        $stmt->close();
        header("Location: inventario.php?msg=" . urlencode("Diseño agregado al catálogo"));
        exit;
    }
}

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StyleCraft | Gestión de Inventario</title>
    <link rel="icon" type="image/x-icon" href="../favicon.ico?v=1">
    <link rel="icon" type="image/png" sizes="32x32" href="../static/img/icon-32.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { --dorado: #d4af37; --negro: #121212; --oscuro-card: #1e1e1e; }
        body { background-color: #0d1117; color: #c9d1d9; font-family: 'Segoe UI', system-ui, sans-serif; }
        .sidebar-catalog { background-color: #161b22; border-right: 1px solid #30363d; min-height: 100vh; padding: 30px 20px; }
        @media (max-width: 767.98px) {
            .sidebar-catalog { min-height: auto; border-right: none; border-bottom: 1px solid #30363d; padding: 20px 16px; }
        }
        .product-card { background-color: #ffffff; border-radius: 12px; overflow: hidden; color: #333; border: 1px solid #ddd; position: relative; }
        .product-img-container { width: 100%; aspect-ratio: 1 / 1; padding: 20px; display: flex; align-items: center; justify-content: center; background: #f8f9fa; }
        .product-img-container img { max-width: 100%; max-height: 100%; object-fit: contain; }
        .btn-delete { position: absolute; top: 10px; right: 10px; z-index: 10; border-radius: 50%; width: 30px; height: 30px; padding: 0; display: flex; align-items: center; justify-content: center; }
        .section-header { border-bottom: 2px solid var(--dorado); display: inline-block; padding-bottom: 5px; margin-bottom: 25px; color: #fff; }
        .modal-content { background-color: var(--oscuro-card); color: #fff; border: 1px solid #333; }
        .form-control { background-color: #0d1117; border-color: #30363d; color: #fff; }
        .form-control:focus { background-color: #0d1117; color: #fff; border-color: var(--dorado); box-shadow: none; }
    </style>
</head>

<body>
    <div class="container-fluid p-0">
        <div class="row g-0">
            <div class="col-md-2">
                <div class="sidebar-catalog">
                    <div class="mb-5 text-center">
                        <img src="../static/img/logo-ui.webp" alt="Logo" style="width: 80px;">
                        <h5 class="mt-3 fw-bold text-dorado">PANEL CONTROL</h5>
                    </div>
                    <button class="btn btn-warning w-100 mb-3 fw-bold" data-bs-toggle="modal" data-bs-target="#modalBase"> Nueva Base</button>
                    <button class="btn btn-outline-warning w-100 mb-5 fw-bold" data-bs-toggle="modal" data-bs-target="#modalItem"> Nuevo Diseño</button>
                    
                    <a href="produccion.php" class="text-white-50 text-decoration-none d-block mb-3"><i class="fas fa-arrow-left me-2"></i> Panel Producción</a>
                    <a href="../index.php" class="text-white-50 text-decoration-none d-block"><i class="fas fa-home me-2"></i> Ir al Sitio</a>
                </div>
            </div>

            <div class="col-md-10 p-3 p-md-5">
                <?php if(isset($_GET['msg'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?= htmlspecialchars($_GET['msg']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div id="bases" class="mb-5">
                    <h4 class="section-header">Gestión de Playeras (Bases)</h4>
                    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">
                        <?php foreach ($BASES as $base): ?>
                        <div class="col">
                            <div class="product-card shadow-sm h-100">
                                <form action="inventario.php" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar esta base?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="delete_base" value="<?= (int)$base['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-delete"><i class="fas fa-trash"></i></button>
                                </form>
                                <div class="product-img-container">
                                    <img src="../<?= e(asset_thumb($base['img_frente'])) ?>" loading="lazy" alt="<?= e($base['nombre']) ?>">
                                </div>
                                <div class="p-3 text-center bg-white border-top">
                                    <h6 class="fw-bold m-0"><?= e($base['nombre']) ?></h6>
                                    <small class="text-muted d-block mb-2">ID: <?= (int)$base['id'] ?></small>
                                    <span class="badge bg-success">$<?= number_format((float)$base['precio'], 2) ?></span>
                                    <?php if (isset($base['stock'])): ?>
                                    <span class="badge bg-dark">Stock: <?= (int)$base['stock'] ?></span>
                                    <?php endif; ?>
                                    <form action="inventario.php" method="POST" class="d-flex gap-1 justify-content-center align-items-center mt-2">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="update_stock" value="1">
                                        <input type="hidden" name="base_id" value="<?= (int)$base['id'] ?>">
                                        <input type="number" name="stock" min="0" value="<?= (int)($base['stock'] ?? 0) ?>"
                                               class="form-control form-control-sm text-center" style="width: 75px; background: #f8f9fa; color: #111; border-color: #ccc;">
                                        <button type="submit" class="btn btn-sm btn-outline-dark fw-bold" title="Actualizar stock">Guardar</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div id="items" class="mb-5">
                    <h4 class="section-header">Diseños y Stickers</h4>
                    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-4 row-cols-lg-5 g-4">
                        <?php 
                        // Unificar para visualización en el panel
                        $todos_items = array_merge(
                            array_map(function($i){ $i['cat_label'] = 'Sticker'; return $i; }, array_slice($ESTAMPADOS, 1)),
                            array_map(function($i){ $i['cat_label'] = 'Premium'; return $i; }, array_slice($ESTAMPADOS_CATALOGO, 1))
                        );
                        foreach ($todos_items as $item): 
                        ?>
                        <div class="col">
                            <div class="product-card shadow-sm h-100">
                                <?php if(isset($item['id'])): ?>
                                <form action="inventario.php" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar este diseño?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="delete_item" value="<?= (int)$item['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-delete"><i class="fas fa-trash"></i></button>
                                </form>
                                <?php endif; ?>
                                <div class="product-img-container" style="background: #eee;">
                                    <img src="../<?= e(asset_thumb($item['url'])) ?>" loading="lazy" alt="<?= e($item['nombre']) ?>">
                                </div>
                                <div class="p-2 text-center bg-white border-top">
                                    <small class="fw-bold d-block"><?= e($item['nombre']) ?></small>
                                    <span class="badge <?= $item['cat_label'] == 'Premium' ? 'bg-warning text-dark' : 'bg-primary' ?> mt-1" style="font-size: 0.6rem;"><?= e($item['cat_label']) ?></span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL NUEVA BASE -->
    <div class="modal fade" id="modalBase" tabindex="-1">
        <div class="modal-dialog">
            <form action="inventario.php" method="POST" class="modal-content">
                <?= csrf_field() ?>
                <div class="modal-header border-secondary">
                    <h5 class="modal-title text-dorado">Registrar Nueva Playera</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="add_base" value="1">
                    <div class="mb-3"><label>Nombre del Modelo</label><input type="text" name="nombre" class="form-control" placeholder="Ej. Oversize Negra" required></div>
                    <div class="mb-3"><label>Precio Base (MXN)</label><input type="number" step="0.01" name="precio" class="form-control" value="250" required></div>
                    <div class="mb-3"><label>Ruta Imagen Frente</label><input type="text" name="img_frente" class="form-control" placeholder="static/img/..." required></div>
                    <div class="mb-3"><label>Ruta Imagen Espalda</label><input type="text" name="img_espalda" class="form-control" placeholder="static/img/..." required></div>
                    <div class="mb-3"><label>Stock Inicial</label><input type="number" name="stock" class="form-control" value="100" required></div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="submit" class="btn btn-warning w-100 fw-bold">GUARDAR EN SISTEMA</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL NUEVO ITEM -->
    <div class="modal fade" id="modalItem" tabindex="-1">
        <div class="modal-dialog">
            <form action="inventario.php" method="POST" class="modal-content" id="formItem">
                <?= csrf_field() ?>
                <div class="modal-header border-secondary">
                    <h5 class="modal-title text-dorado"><i class="fas fa-plus-circle me-2"></i>Agregar Nuevo Diseño</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="add_item" value="1">

                    <div class="mb-3">
                        <label class="fw-bold mb-1">Nombre del Diseño</label>
                        <input type="text" name="nombre" id="item-nombre" class="form-control" placeholder="Ej. Logo Spotify" required>
                    </div>

                    <!-- ZONA DE SUBIDA DE IMAGEN -->
                    <div class="mb-2">
                        <label class="fw-bold mb-1">Imagen del Diseño</label>

                        <!-- Botón para subir desde la laptop -->
                        <label for="item-file-input" id="upload-zone-label"
                            style="display:block; border: 2px dashed #d4af37; border-radius:10px; padding:20px; text-align:center; cursor:pointer; background:rgba(212,175,55,0.05); transition:0.2s;"
                            onmouseenter="this.style.background='rgba(212,175,55,0.12)'"
                            onmouseleave="this.style.background='rgba(212,175,55,0.05)'">
                            <i class="fas fa-cloud-upload-alt fa-2x text-warning mb-2 d-block"></i>
                            <span id="upload-label-text" class="text-white-50 small">Haz clic aquí para subir una imagen desde tu laptop</span>
                            <input type="file" id="item-file-input" accept="image/png,image/jpeg,image/webp,image/gif" style="display:none">
                        </label>

                        <!-- Preview de la imagen subida -->
                        <div id="img-preview-box" style="display:none; margin-top:10px; text-align:center;">
                            <img id="img-preview" src="" alt="Preview" style="max-width:100%; max-height:150px; border-radius:8px; border:1px solid #444;">
                        </div>

                        <!-- Estado de la subida -->
                        <div id="upload-status" class="mt-2" style="display:none;"></div>
                    </div>

                    <!-- URL (se llena automáticamente al subir, o puedes escribir manual) -->
                    <div class="mb-3">
                        <label class="text-white-50 small mb-1">Ruta del archivo <small class="text-warning">(se llena al subir, o escribe manual)</small></label>
                        <input type="text" name="url" id="item-url" class="form-control" placeholder="static/img/..." required>
                    </div>

                    <div class="mb-3">
                        <label class="fw-bold mb-1">Sección donde aparecerá</label>
                        <select name="tipo_prenda" class="form-control" required>
                            <option value="ambas">⭐ Sticker en "Crea tu Diseño" (mis_disenos)</option>
                            <option value="claras">🏆 Diseño Premium en "Nuestros Diseños" (lienzo)</option>
                        </select>
                        <small class="text-white-50 d-block mt-1">Elige dónde quieres que aparezca este diseño en tu página.</small>
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="submit" id="btn-cargar" class="btn btn-outline-warning w-100 fw-bold">
                        <i class="fas fa-rocket me-2"></i>CARGAR AL CATÁLOGO
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // ── Lógica de subida de imagen en el modal ──────────────────────────
        const fileInput   = document.getElementById('item-file-input');
        const urlField    = document.getElementById('item-url');
        const nombreField = document.getElementById('item-nombre');
        const statusBox   = document.getElementById('upload-status');
        const previewBox  = document.getElementById('img-preview-box');
        const previewImg  = document.getElementById('img-preview');
        const labelText   = document.getElementById('upload-label-text');
        const btnCargar   = document.getElementById('btn-cargar');

        fileInput.addEventListener('change', async function () {
            const file = this.files[0];
            if (!file) return;

            // Mostrar preview local inmediato
            const localUrl = URL.createObjectURL(file);
            previewImg.src = localUrl;
            previewBox.style.display = 'block';

            // Estado: subiendo…
            statusBox.style.display = 'block';
            statusBox.innerHTML = '<div class="alert alert-info py-2 px-3 mb-0"><i class="fas fa-spinner fa-spin me-2"></i>Subiendo imagen al servidor…</div>';
            btnCargar.disabled = true;
            labelText.textContent = file.name;

            // Subir al servidor
            const formData = new FormData();
            formData.append('design_file', file);

            try {
                const resp = await fetch('upload_design.php', {
                    method: 'POST',
                    headers: { 'X-CSRF-Token': <?= json_encode(csrf_token()) ?> },
                    body: formData
                });
                const data = await resp.json();

                if (data.status === 'success') {
                    urlField.value = data.url;
                    // Auto-llenar nombre si está vacío
                    if (!nombreField.value) nombreField.value = data.nombre;
                    statusBox.innerHTML = '<div class="alert alert-success py-2 px-3 mb-0"><i class="fas fa-check-circle me-2"></i>Imagen subida correctamente ✓</div>';
                } else {
                    statusBox.innerHTML = '<div class="alert alert-danger py-2 px-3 mb-0"><i class="fas fa-times-circle me-2"></i>' + (data.message || 'Error al subir') + '</div>';
                    previewBox.style.display = 'none';
                }
            } catch (e) {
                statusBox.innerHTML = '<div class="alert alert-danger py-2 px-3 mb-0"><i class="fas fa-times-circle me-2"></i>Error de conexión con el servidor.</div>';
            } finally {
                btnCargar.disabled = false;
            }
        });

        // Resetear modal al cerrar
        document.getElementById('modalItem').addEventListener('hidden.bs.modal', function () {
            document.getElementById('formItem').reset();
            urlField.value = '';
            previewBox.style.display = 'none';
            statusBox.style.display = 'none';
            labelText.textContent = 'Haz clic aquí para subir una imagen desde tu laptop';
            btnCargar.disabled = false;
        });
    </script>
</body>
</html>

