/**
 * StyleCraft 3D Interactive Studio Engine (Three.js + GLTFLoader + DecalGeometry)
 * Sincroniza en tiempo real los diseños 2D (stickers, fotos, textos y colores)
 * sobre el modelo 3D .glb sin alterar la exportación plana DTF para producción.
 */
import * as THREE from 'three';
import { OrbitControls } from 'https://cdn.jsdelivr.net/npm/three@0.160.0/examples/jsm/controls/OrbitControls.js';
import { GLTFLoader } from 'https://cdn.jsdelivr.net/npm/three@0.160.0/examples/jsm/loaders/GLTFLoader.js';
import { DecalGeometry } from 'https://cdn.jsdelivr.net/npm/three@0.160.0/examples/jsm/geometries/DecalGeometry.js';

const MODEL_URL = 'static/models/tshirt.glb';

// Área imprimible calibrada al bounding box de tshirt.glb (Y: -0.35..0.26, X: -0.27..0.27, Z: -0.125..0.144)
const PRINT_ZONE = {
    centerY: -0.015,
    width: 0.34,
    height: 0.37,
    depth: 0.28,
    frontZ: 0.135,
    backZ: -0.125
};

const BASE_COLOR_MAP = {
    1: '#1a1b20', // Negra
    2: '#e6e8ec', // Blanca (evita sobreexposición y mantiene relieve de tela)
    3: '#1d4496', // Azul Intenso
    4: '#d8cbb8', // Arena
    5: '#5d636d', // Gris Lavado
    6: '#4a5438', // Verde Olivo
    7: '#1a1b20'
};

const DARK_BASE_IDS = [1, 3, 5, 6, 7];

let scene, camera, renderer, controls;
let shirtMesh = null;
let shirtMaterial = null;
let frontDecalMesh = null;
let backDecalMesh = null;
let frontCanvas, frontCtx, frontTexture;
let backCanvas, backCtx, backTexture;
let isInitialized = false;
let is3DActive = true;
let autoRotate = false;
let interactionMode = 'rotate'; // 'rotate' | 'move'
let isDraggingDesign3D = false;
let cameraTargetPos = null;
let syncTimer = null;
let syncSeq = 0;
const imageCache = new Map();
const raycaster = new THREE.Raycaster();
const pointerNDC = new THREE.Vector2();

function supportsWebGL() {
    try {
        const c = document.createElement('canvas');
        return !!(window.WebGLRenderingContext && (c.getContext('webgl') || c.getContext('experimental-webgl')));
    } catch (e) {
        return false;
    }
}

function getBaseHex() {
    const id = (typeof window.design !== 'undefined' && window.design) ? parseInt(window.design.id_base, 10) : 1;
    if (BASE_COLOR_MAP[id]) return BASE_COLOR_MAP[id];
    const name = (window.design?.nombre_base || '').toLowerCase();
    if (name.includes('blanca')) return '#f2f3f5';
    if (name.includes('arena')) return '#d8cbb8';
    if (name.includes('azul')) return '#1d4496';
    if (name.includes('gris')) return '#5d636d';
    if (name.includes('verde')) return '#4a5438';
    return '#1a1b20';
}

function isDarkBase() {
    const id = (typeof window.design !== 'undefined' && window.design) ? parseInt(window.design.id_base, 10) : 1;
    if (typeof window.esBaseOscura === 'boolean') return window.esBaseOscura;
    return DARK_BASE_IDS.includes(id);
}

function loadImageCached(src) {
    if (!src) return Promise.resolve(null);
    if (imageCache.has(src)) return imageCache.get(src);
    const p = new Promise((resolve) => {
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = () => resolve(img);
        img.onerror = () => {
            imageCache.delete(src);
            resolve(null);
        };
        img.src = src;
    });
    imageCache.set(src, p);
    return p;
}

/**
 * Convierte stickers de tinta negra sobre fondo blanco a tinta transparente
 * (blanca en playeras oscuras, negra en playeras claras) para que el 3D luzca limpio.
 */
function prepareStickerCanvas(img, url, darkShirt) {
    const off = document.createElement('canvas');
    off.width = img.naturalWidth || img.width || 512;
    off.height = img.naturalHeight || img.height || 512;
    const octx = off.getContext('2d', { willReadFrequently: true });
    octx.drawImage(img, 0, 0, off.width, off.height);

    const low = (url || '').toLowerCase();
    const isPhotoOrCatalog = low.includes('cristiano') || low.includes('messi') || low.includes('yamal')
        || low.includes('hades66') || low.includes('design_') || low.includes('uploads/')
        || /\.(jpg|jpeg|webp)$/i.test(low);

    if (isPhotoOrCatalog) {
        return off;
    }

    // Sticker monocromático: quitar fondo blanco y adaptar tinta según prenda
    try {
        const imgData = octx.getImageData(0, 0, off.width, off.height);
        const d = imgData.data;
        for (let i = 0; i < d.length; i += 4) {
            const r = d[i], g = d[i + 1], b = d[i + 2], a = d[i + 3];
            if (a === 0) continue;
            const lum = 0.299 * r + 0.587 * g + 0.114 * b;
            // Fondo blanco -> transparente; trazos oscuros -> opacos
            const inkAlpha = Math.max(0, Math.min(255, Math.round((242 - lum) * 1.45)));
            d[i + 3] = Math.round((inkAlpha * a) / 255);
            if (darkShirt) {
                d[i] = 255 - r;
                d[i + 1] = 255 - g;
                d[i + 2] = 255 - b;
            }
        }
        octx.putImageData(imgData, 0, 0);
    } catch (e) {
        // Si fallara getImageData por seguridad, devolver tal cual
    }
    return off;
}

function parsePct(str, fallback = 0) {
    if (str === null || str === undefined) return fallback;
    const n = parseFloat(String(str).replace('%', ''));
    return Number.isFinite(n) ? n : fallback;
}

async function paintSideCanvas(vista, ctx, canvas, mySeq) {
    const W = canvas.width;
    const H = canvas.height;

    if (typeof window.extraerMetadataLienzo !== 'function') {
        ctx.clearRect(0, 0, W, H);
        return false;
    }
    const meta = window.extraerMetadataLienzo(vista);
    if (!meta) {
        ctx.clearRect(0, 0, W, H);
        return false;
    }

    const dark = isDarkBase();
    const elementos = Array.isArray(meta.elementos) ? meta.elementos : [];

    // Precargar todas las imágenes antes de limpiar o dibujar para evitar carreras asíncronas
    const loadedItems = await Promise.all(
        elementos.map(async (el) => {
            const domImg = document.getElementById(el.id)?.tagName === 'IMG'
                ? document.getElementById(el.id)
                : document.getElementById(el.id + '-img');
            const srcToLoad = (domImg && domImg.src) ? domImg.src : el.url;
            const img = await loadImageCached(srcToLoad);
            return { el, img };
        })
    );

    if (mySeq !== syncSeq) return null;

    ctx.clearRect(0, 0, W, H);
    let hasContent = false;

    // 1. Pintar stickers / fotos / diseños del catálogo
    for (const { el, img } of loadedItems) {
        if (!img) continue;

        const leftPct = parsePct(el.left, 25);
        const topPct  = parsePct(el.top, 25);
        const wPct    = parsePct(el.width, 35);
        const drawW   = (wPct / 100) * W;
        const aspect  = (img.naturalHeight || img.height || 1) / (img.naturalWidth || img.width || 1);
        const drawH   = el.height ? (parsePct(el.height, wPct) / 100) * H : drawW * aspect;
        const x = (leftPct / 100) * W;
        const y = (topPct / 100) * H;
        const rot = (parseFloat(el.rotation) || 0) * (Math.PI / 180);

        const processed = prepareStickerCanvas(img, el.url, dark);
        ctx.save();
        ctx.translate(x + drawW / 2, y + drawH / 2);
        if (rot) ctx.rotate(rot);
        ctx.drawImage(processed, -drawW / 2, -drawH / 2, drawW, drawH);
        ctx.restore();
        hasContent = true;
    }

    // Helper para textos
    const drawTextItem = (t) => {
        if (!t || !t.contenido || !t.contenido.trim()) return;
        const leftPct = parsePct(t.left, 40);
        const topPct  = parsePct(t.top, 20);
        const fontRatio = parseFloat(t.fontRatio) || 6;
        const fontSizePx = Math.max(18, (fontRatio / 100) * W);
        const x = (leftPct / 100) * W;
        const y = (topPct / 100) * H;
        const rot = (parseFloat(t.rotation) || 0) * (Math.PI / 180);

        ctx.save();
        ctx.font = `700 ${fontSizePx}px ${t.fontFamily || 'Arial'}`;
        ctx.fillStyle = t.color || '#ffffff';
        ctx.textBaseline = 'top';
        ctx.shadowColor = 'rgba(0,0,0,0.35)';
        ctx.shadowBlur = 4;

        const metrics = ctx.measureText(t.contenido);
        const tw = metrics.width;
        const th = fontSizePx * 1.15;

        ctx.translate(x + tw / 2, y + th / 2);
        if (rot) ctx.rotate(rot);
        ctx.fillText(t.contenido, -tw / 2, -th / 2);
        ctx.restore();
        hasContent = true;
    };

    if (meta.texto) drawTextItem(meta.texto);
    if (Array.isArray(meta.textos_array)) {
        meta.textos_array.forEach(drawTextItem);
    }

    return hasContent;
}

function rebuildDecal(side, hasContent) {
    if (!shirtMesh) return;
    const isFront = side === 'front';
    const currentMesh = isFront ? frontDecalMesh : backDecalMesh;
    if (currentMesh) {
        scene.remove(currentMesh);
        currentMesh.geometry.dispose();
        currentMesh.material.dispose();
        if (isFront) frontDecalMesh = null;
        else backDecalMesh = null;
    }

    if (!hasContent) return;

    const position = new THREE.Vector3(0, PRINT_ZONE.centerY, isFront ? PRINT_ZONE.frontZ : PRINT_ZONE.backZ);
    const orientation = new THREE.Euler(0, isFront ? 0 : Math.PI, 0);
    const size = new THREE.Vector3(PRINT_ZONE.width, PRINT_ZONE.height, PRINT_ZONE.depth);

    const decalGeo = new DecalGeometry(shirtMesh, position, orientation, size);
    const decalMat = new THREE.MeshStandardMaterial({
        map: isFront ? frontTexture : backTexture,
        transparent: true,
        depthTest: true,
        depthWrite: false,
        polygonOffset: true,
        polygonOffsetFactor: -4,
        roughness: 0.68,
        metalness: 0.02
    });

    const mesh = new THREE.Mesh(decalGeo, decalMat);
    mesh.renderOrder = 2;
    scene.add(mesh);
    if (isFront) frontDecalMesh = mesh;
    else backDecalMesh = mesh;
}

async function syncTexturesNow() {
    if (!isInitialized || !shirtMesh) return;
    const mySeq = ++syncSeq;

    if (shirtMaterial) {
        shirtMaterial.color.set(getBaseHex());
    }

    const [hasFront, hasBack] = await Promise.all([
        paintSideCanvas('frente', frontCtx, frontCanvas, mySeq),
        paintSideCanvas('espalda', backCtx, backCanvas, mySeq)
    ]);

    if (mySeq !== syncSeq || hasFront === null || hasBack === null) return;

    frontTexture.needsUpdate = true;
    backTexture.needsUpdate = true;

    if (hasFront && !frontDecalMesh) rebuildDecal('front', true);
    else if (!hasFront && frontDecalMesh) rebuildDecal('front', false);

    if (hasBack && !backDecalMesh) rebuildDecal('back', true);
    else if (!hasBack && backDecalMesh) rebuildDecal('back', false);
}

window.scheduleShirt3DSync = function () {
    if (!isInitialized) return;
    clearTimeout(syncTimer);
    syncTimer = setTimeout(() => {
        syncTexturesNow();
    }, 35);
};

window.focusShirt3DSide = function (vista) {
    if (!isInitialized || !camera) return;
    cameraTargetPos = vista === 'espalda'
        ? new THREE.Vector3(0, -0.02, -1.14)
        : new THREE.Vector3(0, -0.02, 1.14);
    autoRotate = false;
    const btnAuto = document.getElementById('btn-3d-autorotate');
    if (btnAuto) btnAuto.classList.remove('active', 'btn-warning', 'text-dark');
};

window.setShirt3DViewMode = function (mode, allowPending = false) {
    const wrap3D = document.getElementById('viewer-3d-wrap');
    const wrap2D = document.getElementById('lienzo');
    const btn3D = document.getElementById('tab-mode-3d');
    const btn2D = document.getElementById('tab-mode-2d');
    if (!wrap3D || !wrap2D) return;

    if (mode === '3d' && (isInitialized || allowPending)) {
        is3DActive = isInitialized;
        wrap3D.style.display = 'block';
        wrap2D.classList.add('viewer-2d-hidden');
        wrap2D.style.position = 'absolute';
        if (btn3D) { btn3D.className = 'btn btn-sm btn-warning text-dark fw-bold rounded-pill px-3'; }
        if (btn2D) { btn2D.className = 'btn btn-sm btn-outline-light rounded-pill px-3'; }
        onResize3D();
        if (isInitialized) window.scheduleShirt3DSync();
    } else {
        is3DActive = false;
        wrap3D.style.display = 'none';
        wrap2D.classList.remove('viewer-2d-hidden');
        wrap2D.style.position = 'relative';
        if (btn2D) { btn2D.className = 'btn btn-sm btn-warning text-dark fw-bold rounded-pill px-3'; }
        if (btn3D) { btn3D.className = 'btn btn-sm btn-outline-light rounded-pill px-3'; }
    }
};

window.setShirt3DInteraction = function (mode) {
    interactionMode = mode === 'move' ? 'move' : 'rotate';
    if (controls) {
        controls.enabled = (interactionMode === 'rotate');
    }
    const bRot = document.getElementById('btn-3d-rotar');
    const bMov = document.getElementById('btn-3d-mover');
    const canvasEl = document.getElementById('shirt-3d-canvas');
    const hintEl = document.querySelector('.viewer-3d-hint');
    if (bRot && bMov) {
        bRot.className = interactionMode === 'rotate'
            ? 'btn btn-sm btn-warning text-dark fw-bold rounded-pill px-3'
            : 'btn btn-sm btn-dark text-white-50 border-secondary rounded-pill px-3';
        bMov.className = interactionMode === 'move'
            ? 'btn btn-sm btn-warning text-dark fw-bold rounded-pill px-3'
            : 'btn btn-sm btn-dark text-white-50 border-secondary rounded-pill px-3';
    }
    if (canvasEl) {
        canvasEl.style.cursor = interactionMode === 'move' ? 'crosshair' : 'grab';
    }
    if (hintEl) {
        hintEl.innerHTML = interactionMode === 'move'
            ? '<i class="fas fa-arrows-alt me-1 text-warning"></i> Toca o arrastra sobre la playera para mover el diseño'
            : '<i class="fas fa-hand-pointer me-1 text-warning"></i> Arrastra para rotar · Rueda/pellizco para zoom';
    }
};

window.toggleShirt3DAutoRotate = function () {
    autoRotate = !autoRotate;
    const btnAuto = document.getElementById('btn-3d-autorotate');
    if (btnAuto) {
        btnAuto.classList.toggle('btn-warning', autoRotate);
        btnAuto.classList.toggle('text-dark', autoRotate);
        btnAuto.classList.toggle('btn-dark', !autoRotate);
        btnAuto.classList.toggle('text-white', !autoRotate);
    }
};

window.capturarVista3D = async function () {
    if (!isInitialized || !renderer || !scene || !camera) return;
    const btn = document.getElementById('btn-3d-snapshot');
    const srcCanvas = renderer.domElement;
    if (!srcCanvas) return;

    renderer.render(scene, camera);

    const out = document.createElement('canvas');
    out.width = srcCanvas.width || 900;
    out.height = srcCanvas.height || 820;
    const ctx = out.getContext('2d');

    const grad = ctx.createRadialGradient(
        out.width * 0.5, out.height * 0.42, out.width * 0.05,
        out.width * 0.5, out.height * 0.5, out.width * 0.72
    );
    grad.addColorStop(0, '#2a261c');
    grad.addColorStop(0.55, '#191c22');
    grad.addColorStop(1, '#0b0d11');
    ctx.fillStyle = grad;
    ctx.fillRect(0, 0, out.width, out.height);

    ctx.drawImage(srcCanvas, 0, 0, out.width, out.height);

    ctx.fillStyle = 'rgba(212, 175, 55, 0.85)';
    ctx.font = `700 ${Math.max(16, Math.round(out.width * 0.024))}px Inter, Arial, sans-serif`;
    ctx.textAlign = 'right';
    ctx.fillText('STYLECRAFT · STUDIO 3D', out.width - 22, out.height - 18);

    const blob = await new Promise((resolve) => out.toBlob(resolve, 'image/png'));
    if (!blob) return;

    const filename = 'StyleCraft_Vista3D.png';
    let shared = false;
    if (typeof navigator.share === 'function' && typeof File === 'function') {
        try {
            const file = new File([blob], filename, { type: 'image/png' });
            if (!navigator.canShare || navigator.canShare({ files: [file] })) {
                await navigator.share({
                    files: [file],
                    title: 'Mi diseño en StyleCraft',
                    text: 'Mira cómo luce mi playera personalizada en 3D'
                });
                shared = true;
            }
        } catch (err) {
            if (err && err.name === 'AbortError') return;
        }
    }

    if (!shared) {
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(() => URL.revokeObjectURL(url), 4000);
    }

    if (btn) {
        const prevHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check text-success"></i>';
        setTimeout(() => { btn.innerHTML = prevHtml; }, 1400);
    }
};

function handle3DDesignDrag(clientX, clientY) {
    if (!shirtMesh || !renderer || !camera) return;
    const rect = renderer.domElement.getBoundingClientRect();
    pointerNDC.x = ((clientX - rect.left) / rect.width) * 2 - 1;
    pointerNDC.y = -((clientY - rect.top) / rect.height) * 2 + 1;

    raycaster.setFromCamera(pointerNDC, camera);
    const hits = raycaster.intersectObject(shirtMesh, false);
    if (!hits || hits.length === 0) return;

    const pt = hits[0].point;
    const isFrontSide = pt.z >= 0;
    const targetSide = isFrontSide ? 'frente' : 'espalda';

    if (window.vistaActual && window.vistaActual !== targetSide && typeof window.cambiarVista === 'function') {
        window.cambiarVista(targetSide);
    }

    // Mapear punto 3D (x, y) al porcentaje (left%, top%) dentro de PRINT_ZONE
    const uNorm = isFrontSide
        ? (pt.x + PRINT_ZONE.width / 2) / PRINT_ZONE.width
        : (-pt.x + PRINT_ZONE.width / 2) / PRINT_ZONE.width;
    const vNorm = 1 - ((pt.y - (PRINT_ZONE.centerY - PRINT_ZONE.height / 2)) / PRINT_ZONE.height);

    const sid = window.activeStickerId;
    let targetEl = sid ? document.getElementById(sid) : null;
    if (!targetEl) {
        const cont = document.getElementById(`stickers-container-${targetSide}`);
        targetEl = cont?.querySelector('.sticker-wrapper, .overlay-stamp, .custom-dinamico');
        if (!targetEl) {
            const natTxt = document.getElementById(`preview-text-${targetSide}`);
            if (natTxt && natTxt.style.display !== 'none') targetEl = natTxt;
        }
    }
    if (!targetEl || !targetEl.parentElement) return;

    const parent = targetEl.parentElement;
    const cW = parent.clientWidth || 300;
    const cH = parent.clientHeight || 300;
    if (targetEl.style.transform && targetEl.style.transform.includes('translate')) {
        targetEl.style.transform = 'none';
    }
    const elW = targetEl.offsetWidth || 80;
    const elH = targetEl.offsetHeight || 80;

    const leftPct = Math.max(-10, Math.min(95, (uNorm * 100) - ((elW / 2 / cW) * 100)));
    const topPct  = Math.max(-10, Math.min(95, (vNorm * 100) - ((elH / 2 / cH) * 100)));

    targetEl.style.left = leftPct.toFixed(2) + '%';
    targetEl.style.top  = topPct.toFixed(2) + '%';
    if (typeof window.notify3DSync === 'function') {
        window.notify3DSync();
    } else {
        window.scheduleShirt3DSync();
    }
}

function onResize3D() {
    const container = document.getElementById('viewer-3d-wrap');
    if (!container || !renderer || !camera) return;
    const w = container.clientWidth || 450;
    const h = container.clientHeight || 410;
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
    renderer.setSize(w, h);
}

function initShirt3D() {
    const container = document.getElementById('viewer-3d-wrap');
    const canvasEl = document.getElementById('shirt-3d-canvas');
    const loaderBadge = document.getElementById('shirt-3d-loading');
    if (!container || !canvasEl || !supportsWebGL()) {
        window.setShirt3DViewMode('2d');
        const tab3d = document.getElementById('tab-mode-3d');
        if (tab3d) tab3d.style.display = 'none';
        return;
    }

    frontCanvas = document.createElement('canvas');
    frontCanvas.width = 1024;
    frontCanvas.height = 1024;
    frontCtx = frontCanvas.getContext('2d');
    frontTexture = new THREE.CanvasTexture(frontCanvas);
    frontTexture.colorSpace = THREE.SRGBColorSpace;
    frontTexture.anisotropy = 8;

    backCanvas = document.createElement('canvas');
    backCanvas.width = 1024;
    backCanvas.height = 1024;
    backCtx = backCanvas.getContext('2d');
    backTexture = new THREE.CanvasTexture(backCanvas);
    backTexture.colorSpace = THREE.SRGBColorSpace;
    backTexture.anisotropy = 8;

    scene = new THREE.Scene();

    const w = container.clientWidth || 450;
    const h = container.clientHeight || 410;
    camera = new THREE.PerspectiveCamera(34, w / h, 0.1, 100);
    camera.position.set(0, -0.02, 1.14);

    renderer = new THREE.WebGLRenderer({ canvas: canvasEl, antialias: true, alpha: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.setSize(w, h);
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.02;

    // Iluminación de estudio Dark Luxury
    scene.add(new THREE.AmbientLight(0xffffff, 0.68));

    const keyLight = new THREE.DirectionalLight(0xfff5e4, 1.25);
    keyLight.position.set(1.6, 2.2, 2.5);
    scene.add(keyLight);

    const fillLight = new THREE.DirectionalLight(0xd8e4ff, 0.55);
    fillLight.position.set(-2.0, 0.8, 1.5);
    scene.add(fillLight);

    const rimLight = new THREE.DirectionalLight(0xffd777, 0.72);
    rimLight.position.set(0, 1.8, -2.5);
    scene.add(rimLight);

    // Sombra sutil debajo de la playera
    const shadowGeo = new THREE.CircleGeometry(0.28, 32);
    const shadowMat = new THREE.MeshBasicMaterial({ color: 0x000000, transparent: true, opacity: 0.35 });
    const shadowDisc = new THREE.Mesh(shadowGeo, shadowMat);
    shadowDisc.rotation.x = -Math.PI / 2;
    shadowDisc.position.y = -0.37;
    scene.add(shadowDisc);

    controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.dampingFactor = 0.07;
    controls.enablePan = false;
    controls.minDistance = 0.68;
    controls.maxDistance = 1.70;
    controls.target.set(0, -0.04, 0);

    controls.addEventListener('start', () => {
        cameraTargetPos = null;
        if (autoRotate) {
            autoRotate = false;
            const btnAuto = document.getElementById('btn-3d-autorotate');
            if (btnAuto) btnAuto.classList.remove('btn-warning', 'text-dark');
        }
    });

    // Eventos para modo "Mover Diseño" directo sobre la playera 3D
    canvasEl.addEventListener('pointerdown', (e) => {
        if (interactionMode !== 'move') return;
        isDraggingDesign3D = true;
        handle3DDesignDrag(e.clientX, e.clientY);
    });
    window.addEventListener('pointermove', (e) => {
        if (!isDraggingDesign3D || interactionMode !== 'move') return;
        handle3DDesignDrag(e.clientX, e.clientY);
    });
    window.addEventListener('pointerup', () => {
        isDraggingDesign3D = false;
    });

    window.addEventListener('resize', onResize3D);

    window.setShirt3DViewMode('3d', true);
    const loader = new GLTFLoader();
    loader.load(
        MODEL_URL,
        (gltf) => {
            const root = gltf.scene;
            root.traverse((child) => {
                if (child.isMesh) {
                    shirtMesh = child;
                    shirtMaterial = child.material;
                    shirtMaterial.roughness = 0.85;
                    shirtMaterial.metalness = 0.0;
                    if (shirtMaterial.normalScale) {
                        shirtMaterial.normalScale.set(1.25, 1.25);
                    }
                    shirtMaterial.color.set(getBaseHex());
                }
            });
            scene.add(root);
            isInitialized = true;
            if (loaderBadge) loaderBadge.style.display = 'none';
            window.setShirt3DViewMode('3d');
            syncTexturesNow();
        },
        undefined,
        (err) => {
            console.warn('Error cargando modelo 3D, usando modo 2D:', err);
            if (loaderBadge) loaderBadge.style.display = 'none';
            window.setShirt3DViewMode('2d');
        }
    );

    function animate() {
        requestAnimationFrame(animate);
        if (!is3DActive) return;

        if (cameraTargetPos) {
            camera.position.lerp(cameraTargetPos, 0.1);
            if (camera.position.distanceTo(cameraTargetPos) < 0.01) {
                cameraTargetPos = null;
            }
        }
        if (autoRotate && controls) {
            controls.autoRotate = true;
            controls.autoRotateSpeed = 2.0;
        } else if (controls) {
            controls.autoRotate = false;
        }
        controls.update();
        renderer.render(scene, camera);
    }
    animate();
}

document.addEventListener('DOMContentLoaded', initShirt3D);
