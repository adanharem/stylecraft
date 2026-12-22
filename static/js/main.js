
const isProMode = window.location.pathname.includes("mis_disenos");

function getCsrfToken() {
  return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function obtenerRotacion(el) {
  if (!el) return 0;
  const inline = el.style.transform;
  if (inline) {
    const match = inline.match(/rotate\(([^)]+)deg\)/);
    if (match) return parseFloat(match[1]);
  }
  const st = window.getComputedStyle(el);
  const tr = st.getPropertyValue('transform');
  if (!tr || tr === 'none') return 0;
  const values = tr.split('(')[1].split(')')[0].split(',');
  const a = parseFloat(values[0]);
  const b = parseFloat(values[1]);
  return Math.round(Math.atan2(b, a) * (180 / Math.PI));
}

let design = {
  id_base: 1,
  nombre_base: "Lisa Oscura",
  img_frente: "",
  img_espalda: "",
  precio_base: isProMode ? 250 : (window.initialBasePrice || 250),
  precio_total: isProMode ? 250 : (window.initialBasePrice || 250),
  tiene_texto_frente: false,
  text_frente: "TU TEXTO",
  color_texto_frente: "#ffffff",
  fuente_texto_frente: "'Patua One', cursive",
  text_outline_color_frente: "#000000",
  text_outline_width_frente: "0",
  text_curve_frente: 0,
  text_invert_curve_frente: false,
  tiene_texto_espalda: false,
  text_espalda: "TU TEXTO",
  color_texto_espalda: "#ffffff",
  fuente_texto_espalda: "'Patua One', cursive",
  text_outline_color_espalda: "#000000",
  text_outline_width_espalda: "0",
  text_curve_espalda: 0,
  text_invert_curve_espalda: false,
  talla: "M",
  stickers: [],
};

let stickerCounter = 0;
let activeStickerId = null;
let vistaActual = "frente";
let esBaseOscura = true;

window.design = design;
window.vistaActual = vistaActual;
window.esBaseOscura = esBaseOscura;

let isRestoringDraft = false;
let draftSaveTimer = null;
const DRAFT_STORAGE_KEY = "sc_draft_" + (isProMode ? "pro" : "catalog");

function serializeDraftSide(vista) {
  const container = document.getElementById(`stickers-container-${vista}`);
  const items = [];
  if (container) {
    Array.from(container.children).forEach((el) => {
      if (el.classList.contains("sticker-wrapper")) {
        const reg = design.stickers.find((s) => s.id === el.id);
        const im = el.querySelector("img");
        if (reg) {
          items.push({
            type: "catalog",
            url: reg.url,
            previewSrc: im ? im.getAttribute("src") : reg.url,
            nombre: reg.nombre,
            top: el.style.top,
            left: el.style.left,
            width: el.style.width,
            height: el.style.height,
            transform: el.style.transform,
          });
        }
      } else if (el.classList.contains("overlay-stamp")) {
        const reg = design.stickers.find((s) => s.id === el.id);
        if (reg) {
          items.push({
            type: "stamp",
            isUpload: el.classList.contains("foto-propia"),
            url: reg.url,
            previewSrc: el.getAttribute("src") || reg.url,
            nombre: reg.nombre,
            top: el.style.top,
            left: el.style.left,
            width: el.style.width,
            height: el.style.height,
            transform: el.style.transform,
          });
        }
      } else if (el.classList.contains("custom-dinamico")) {
        items.push({
          type: "dynText",
          contenido: el.textContent,
          color: el.style.color,
          fontFamily: el.style.fontFamily,
          fontSize: el.style.fontSize,
          top: el.style.top,
          left: el.style.left,
          width: el.style.width,
          height: el.style.height,
          transform: el.style.transform,
        });
      }
    });
  }

  const natTextEl = document.getElementById(`preview-text-${vista}`);
  const natText = natTextEl
    ? {
        top: natTextEl.style.top,
        left: natTextEl.style.left,
        fontSize: natTextEl.style.fontSize,
        width: natTextEl.style.width,
        height: natTextEl.style.height,
        transform: natTextEl.style.transform,
      }
    : null;

  return { items, natText };
}

function guardarBorradorLocal() {
  if (isRestoringDraft) return;
  if (!document.getElementById("lienzo")) return;
  try {
    const payload = {
      ts: Date.now(),
      id_base: design.id_base,
      talla: design.talla,
      vistaActual: vistaActual,
      tiene_texto_frente: !!design.tiene_texto_frente,
      text_frente: design.text_frente,
      color_texto_frente: design.color_texto_frente,
      fuente_texto_frente: design.fuente_texto_frente,
      tiene_texto_espalda: !!design.tiene_texto_espalda,
      text_espalda: design.text_espalda,
      color_texto_espalda: design.color_texto_espalda,
      fuente_texto_espalda: design.fuente_texto_espalda,
      frente: serializeDraftSide("frente"),
      espalda: serializeDraftSide("espalda"),
    };
    localStorage.setItem(DRAFT_STORAGE_KEY, JSON.stringify(payload));
  } catch (e) {
    // localStorage deshabilitado o sin cuota
  }
}

function scheduleDraftSave() {
  if (isRestoringDraft) return;
  clearTimeout(draftSaveTimer);
  draftSaveTimer = setTimeout(guardarBorradorLocal, 180);
}

function limpiarBorradorLocal() {
  clearTimeout(draftSaveTimer);
  try {
    localStorage.removeItem(DRAFT_STORAGE_KEY);
  } catch (e) {}
}
window.limpiarBorradorLocal = limpiarBorradorLocal;

function restaurarBorradorLocal() {
  if (!document.getElementById("lienzo")) return false;
  let draft = null;
  try {
    const raw = localStorage.getItem(DRAFT_STORAGE_KEY);
    if (!raw) return false;
    draft = JSON.parse(raw);
  } catch (e) {
    return false;
  }
  if (!draft || !draft.ts || Date.now() - draft.ts > 7 * 86400 * 1000) {
    limpiarBorradorLocal();
    return false;
  }

  const hasContent =
    (draft.frente && draft.frente.items && draft.frente.items.length > 0) ||
    (draft.espalda && draft.espalda.items && draft.espalda.items.length > 0) ||
    draft.tiene_texto_frente ||
    draft.tiene_texto_espalda;
  if (!hasContent && !draft.id_base && !draft.talla) return false;

  isRestoringDraft = true;
  clearTimeout(draftSaveTimer);

  try {
    // 1. Restaurar base seleccionada
    if (draft.id_base) {
      const baseBtn = Array.from(document.querySelectorAll(".base-option:not(.stamp-option)")).find((el) => {
        const oc = el.getAttribute("onclick") || "";
        return oc.includes(`cambiarBase(${draft.id_base},`) || oc.includes(`cambiarBase(${draft.id_base} `);
      });
      if (baseBtn) baseBtn.click();
    }

    // 2. Restaurar talla
    if (draft.talla) {
      const tallaBtn = Array.from(document.querySelectorAll(".btn-talla")).find(
        (b) => b.textContent.trim() === String(draft.talla).trim()
      );
      if (tallaBtn) seleccionarTalla(draft.talla, tallaBtn);
    }

    // 3. Limpiar elementos previos antes de reconstruir
    ["frente", "espalda"].forEach((s) => {
      const c = document.getElementById(`stickers-container-${s}`);
      if (c) c.innerHTML = "";
    });
    design.stickers = [];
    stickerCounter = 0;

    // 4. Restaurar textos nativos frente / espalda
    ["frente", "espalda"].forEach((lado) => {
      const hasT = !!draft[`tiene_texto_${lado}`];
      design[`tiene_texto_${lado}`] = hasT;
      design[`text_${lado}`] = draft[`text_${lado}`] || "TU TEXTO";
      design[`color_texto_${lado}`] = draft[`color_texto_${lado}`] || "#ffffff";
      design[`fuente_texto_${lado}`] = draft[`fuente_texto_${lado}`] || "'Patua One', cursive";

      const el = document.getElementById(`preview-text-${lado}`);
      if (el) {
        el.textContent = design[`text_${lado}`];
        el.style.color = design[`color_texto_${lado}`];
        el.style.fontFamily = design[`fuente_texto_${lado}`];
        el.style.display = hasT ? "block" : "none";
        const nt = draft[lado]?.natText;
        if (nt) {
          if (nt.top) el.style.top = nt.top;
          if (nt.left) el.style.left = nt.left;
          if (nt.fontSize) el.style.fontSize = nt.fontSize;
          if (nt.width) el.style.width = nt.width;
          if (nt.height) el.style.height = nt.height;
          if (nt.transform) el.style.transform = nt.transform;
        }
      }
    });

    // 5. Restaurar stickers, diseños de catálogo, fotos subidas y textos dinámicos
    ["frente", "espalda"].forEach((lado) => {
      const sideItems = draft[lado]?.items || [];
      vistaActual = lado;
      window.vistaActual = lado;
      sideItems.forEach((item) => {
        if (item.type === "catalog" && item.url) {
          const cleanName = String(item.nombre || "Diseño").replace(/\s*\((Frente|Espalda)\)$/i, "");
          const matchingCard = Array.from(document.querySelectorAll(".stamp-option")).find((c) =>
            (c.getAttribute("onclick") || "").includes(item.url)
          );
          seleccionarDisenoCatalogo(item.url, cleanName, matchingCard || null, false, item.previewSrc || item.url);
          const created = document.getElementById(`sticker-cat-${stickerCounter}`);
          if (created) {
            if (item.top) created.style.top = item.top;
            if (item.left) created.style.left = item.left;
            if (item.width) created.style.width = item.width;
            if (item.height) created.style.height = item.height;
            if (item.transform) created.style.transform = item.transform;
          }
        } else if (item.type === "stamp" && item.url) {
          if (item.isUpload) {
            stickerCounter++;
            const id = "foto-cliente-" + stickerCounter;
            const img = document.createElement("img");
            img.src = item.previewSrc || item.url;
            img.className = "overlay-stamp foto-propia";
            img.id = id;
            img.style.top = item.top || "35%";
            img.style.left = item.left || "35%";
            img.style.width = item.width || "180px";
            if (item.height) img.style.height = item.height;
            if (item.transform) img.style.transform = item.transform;
            img.draggable = false;
            img.style.borderRadius = "10px";
            document.getElementById(`stickers-container-${lado}`)?.appendChild(img);
            hacerArrastrable(img);
            design.stickers.push({ id, url: item.url, nombre: item.nombre || `[FOTO PROPIA] (${lado})` });
            img.addEventListener("mousedown", () => activarSticker(id));
            img.addEventListener("touchstart", () => activarSticker(id));
            img.addEventListener("dblclick", () => removerSticker(id));
          } else {
            const cleanName = String(item.nombre || "Sticker").replace(/\s*\((frente|espalda)\)$/i, "");
            agregarStickerDirecto(item.url, cleanName, item.previewSrc || item.url);
            const created = document.getElementById(`sticker-${stickerCounter}`);
            if (created) {
              if (item.top) created.style.top = item.top;
              if (item.left) created.style.left = item.left;
              if (item.width) created.style.width = item.width;
              if (item.height) created.style.height = item.height;
              if (item.transform) created.style.transform = item.transform;
            }
          }
        } else if (item.type === "dynText") {
          crearTextoNuevo();
          const created = document.getElementById(`preview-text-dinamico-${stickerCounter}`);
          if (created) {
            created.textContent = item.contenido || "NUEVO TEXTO";
            if (item.color) created.style.color = item.color;
            if (item.fontFamily) created.style.fontFamily = item.fontFamily;
            if (item.fontSize) created.style.fontSize = item.fontSize;
            if (item.top) created.style.top = item.top;
            if (item.left) created.style.left = item.left;
            if (item.width) created.style.width = item.width;
            if (item.height) created.style.height = item.height;
            if (item.transform) created.style.transform = item.transform;
          }
        }
      });
    });

    cambiarVista(draft.vistaActual === "espalda" ? "espalda" : "frente");
    calcularPrecio();
  } finally {
    isRestoringDraft = false;
  }

  if (typeof window.scheduleShirt3DSync === "function") {
    window.scheduleShirt3DSync();
  }
  return true;
}
window.restaurarBorradorLocal = restaurarBorradorLocal;

function notify3DSync() {
  if (typeof window.scheduleShirt3DSync === "function") {
    window.scheduleShirt3DSync();
  }
  scheduleDraftSave();
}
window.notify3DSync = notify3DSync;

document.addEventListener("DOMContentLoaded", () => {
  hacerArrastrable(document.getElementById("preview-text-frente"));
  hacerArrastrable(document.getElementById("preview-text-espalda"));
});

function initSelection(imgFrente, imgEspalda) {
  design.img_frente = imgFrente;
  design.img_espalda = imgEspalda;
  notify3DSync();
}

function actualizarColorStickers() {
  document.querySelectorAll(".overlay-stamp").forEach((st) => {
    const esFoto = st.classList.contains("foto-propia");
    const esCatalogoFoto = st.src.includes("Cristiano") || st.src.includes("Messi") || st.src.includes("Yamal") || st.src.includes("Hades66") || st.src.includes("design_") || st.src.includes("uploads/");

    if (!esFoto && !esCatalogoFoto) {
      if (esBaseOscura) {
        st.classList.add("sticker-invertido");
        st.style.mixBlendMode = "screen";
      } else {
        st.classList.remove("sticker-invertido");
        st.style.mixBlendMode = "multiply";
      }
    } else {
      st.classList.remove("sticker-invertido");
      st.style.mixBlendMode = esBaseOscura ? "normal" : "multiply";
    }
  });
}

function cambiarBase(id, imgFrente, imgEspalda, nombre, precio, el) {
  design.id_base = id;
  design.img_frente = imgFrente;
  design.img_espalda = imgEspalda;
  design.nombre_base = nombre;
  design.precio_base = precio;

  const esOscuraPorId = [1, 3, 5, 6, 12, 14, 16, 20, 22].includes(parseInt(id));
  const urlLower = imgFrente.toLowerCase();
  const esOscuraPorNombre = urlLower.includes('negra') || urlLower.includes('oscura') || urlLower.includes('marino');

  esBaseOscura = esOscuraPorId || esOscuraPorNombre;
  window.esBaseOscura = esBaseOscura;
  actualizarColorStickers();

  const imgEl = document.getElementById("preview-base");
  imgEl.style.opacity = 0;
  setTimeout(() => {
    imgEl.src = vistaActual === "frente" ? imgFrente : imgEspalda;
    imgEl.style.opacity = 1;
  }, 200);

  document
    .querySelectorAll(".base-option:not(.stamp-option)")
    .forEach((d) => d.classList.remove("active"));
  el.classList.add("active");
  calcularPrecio();
  notify3DSync();
}

function cambiarVista(vista) {
  vistaActual = vista;
  window.vistaActual = vista;
  if (typeof window.focusShirt3DSide === "function") {
    window.focusShirt3DSide(vista);
  }
  scheduleDraftSave();
  const imgEl = document.getElementById("preview-base") || document.getElementById(`design-img-${vista}`);

  if (imgEl) {
    imgEl.style.opacity = 0;
    setTimeout(() => {
      imgEl.src = vista === "frente" ? design.img_frente : design.img_espalda;
      imgEl.style.opacity = 1;
    }, 200);
  }

  // Soporte para ambos tipos de IDs (lienzo vs view)
  const vf = document.getElementById("lienzo-frente") || document.getElementById("view-frente");
  const ve = document.getElementById("lienzo-espalda") || document.getElementById("view-espalda");

  if (vf) vf.style.display = (vista === "frente") ? "block" : "none";
  if (ve) ve.style.display = (vista === "espalda") ? "block" : "none";

  const isChecked = design[`tiene_texto_${vista}`];

  const toggleEl = document.getElementById("toggle-texto");
  if (toggleEl) toggleEl.checked = isChecked;

  const inputEl = document.getElementById("input-text");
  if (inputEl) inputEl.value = design[`text_${vista}`] || "TU TEXTO";

  const colorEl = document.getElementById("input-color");
  if (colorEl) colorEl.value = design[`color_texto_${vista}`] || "#ffffff";

  const fontEl = document.getElementById("input-font");
  if (fontEl) fontEl.value = design[`fuente_texto_${vista}`] || "Arial";

  const controles = document.getElementById("controles-texto");
  if (controles) {
    controles.style.opacity = isChecked ? "1" : "0.3";
    controles.style.pointerEvents = isChecked ? "auto" : "none";
  }

  const btnFrente = document.getElementById("btn-frente");
  const btnEspalda = document.getElementById("btn-espalda");

  if (btnFrente && btnEspalda) {
    btnFrente.className =
      vista === "frente"
        ? "btn btn-warning fw-bold px-4 rounded-pill"
        : "btn btn-outline-warning fw-bold px-4 bg-dark text-warning border-warning rounded-pill";
    btnEspalda.className =
      vista === "espalda"
        ? "btn btn-warning fw-bold px-4 rounded-pill"
        : "btn btn-outline-warning fw-bold px-4 bg-dark text-warning border-warning rounded-pill";
  }

  // DESELECCIONAR TEXTO ACTIVO DE LA VISTA ANTERIOR PARA EVITAR CRUCES
  document.querySelectorAll(".custom-text-preview").forEach((el) => el.style.border = "none");
  activeTextId = null;
  if (isChecked) {
      seleccionarTexto(`preview-text-${vista}`);
  }
}

let activeTextId = null;

function toggleTexto() {
  const isChecked = document.getElementById("toggle-texto").checked;
  design[`tiene_texto_${vistaActual}`] = isChecked;
  const textElement = document.getElementById(`preview-text-${vistaActual}`);
  const controles = document.getElementById("controles-texto");

  if (isChecked) {
    textElement.style.display = "block";
    controles.style.opacity = "1";
    controles.style.pointerEvents = "auto";
    
    // Al activar el toggle, se elige el texto original como activo
    seleccionarTexto(`preview-text-${vistaActual}`);
  } else {
    textElement.style.display = "none";
    controles.style.opacity = "0.3";
    controles.style.pointerEvents = "none";
  }
  notify3DSync();
}

function crearTextoNuevo() {
  const container = document.getElementById(`stickers-container-${vistaActual}`);
  stickerCounter++;
  const newId = `preview-text-dinamico-${stickerCounter}`;

  const txtDiv = document.createElement("div");
  txtDiv.id = newId;
  txtDiv.className = "custom-text-preview custom-dinamico";
  txtDiv.innerText = "NUEVO TEXTO";
  txtDiv.style.top = "50%";
  txtDiv.style.left = "50%";
  txtDiv.style.fontSize = "30px";
  txtDiv.style.color = "#ffffff";
  txtDiv.style.fontFamily = "Arial";
  txtDiv.style.position = "absolute";
  txtDiv.style.whiteSpace = "nowrap";

  container.appendChild(txtDiv);
  hacerArrastrable(txtDiv);

  txtDiv.addEventListener("mousedown", () => seleccionarTexto(newId));
  txtDiv.addEventListener("touchstart", () => seleccionarTexto(newId));
  txtDiv.addEventListener("dblclick", () => {
      txtDiv.remove();
      if (activeTextId === newId) activeTextId = null;
      notify3DSync();
  });

  notify3DSync();

  // Marcar el toggle de Texto como encendido si estaba apagado
  const toggleEl = document.getElementById("toggle-texto");
  if (toggleEl && !toggleEl.checked) {
      toggleEl.checked = true;
      toggleTexto();
      setTimeout(() => seleccionarTexto(newId), 50);
  } else {
      seleccionarTexto(newId);
  }
}

function seleccionarTexto(id) {
  // Desmarcar todos los textos y stickers para enfocar este texto
  document.querySelectorAll(".custom-text-preview").forEach((el) => {
      el.style.border = "none";
  });
  document.querySelectorAll(".overlay-stamp").forEach((el) => {
      el.classList.remove("active-stamp", "border", "border-warning");
  });
  activeStickerId = null;
  window.activeStickerId = null;

  const activo = document.getElementById(id);
  if (activo) {
      activo.style.border = "2px dashed #d4af37";
      activeTextId = id;

      // Sincronizar controles laterales a los datos de este texto actual
      const txtControl = document.getElementById("input-text");
      const fontControl = document.getElementById("input-font");
      const sizeControl = document.getElementById("slider-text-size");

      // Color es tricky (rgb a hex), simplificado:
      if (txtControl) txtControl.value = activo.textContent;
      
      let fontName = activo.style.fontFamily.replace(/['"]/g, '');
      if (fontControl) {
          const match = Array.from(fontControl.options).find(opt => opt.text.includes(fontName) || opt.value.includes(fontName));
          if (match) fontControl.value = match.value;
      }
      
      if (sizeControl) {
         sizeControl.value = parseInt(activo.style.fontSize) || 30;
      }
      actualizarMedidasTexto();
  }
}

function actualizarTexto() {
  if (!activeTextId) activeTextId = `preview-text-${vistaActual}`;
  const el = document.getElementById(activeTextId);
  if (!el) return;

  const txt = document.getElementById("input-text").value;
  const col = document.getElementById("input-color").value;
  const fontEl = document.getElementById("input-font");
  const font = fontEl ? fontEl.value : 'Arial';

  el.textContent = txt || "TU TEXTO";
  el.style.color = col;
  el.style.fontFamily = font;

  // Solo guardamos en design_ si es el texto nativo
  if (activeTextId === `preview-text-${vistaActual}`) {
      design[`text_${vistaActual}`] = txt;
      design[`color_texto_${vistaActual}`] = col;
      design[`fuente_texto_${vistaActual}`] = font;
  }

  actualizarMedidasTexto();
  notify3DSync();
}

function cambiarTamanoTexto(valor) {
  if (!activeTextId) activeTextId = `preview-text-${vistaActual}`;
  const el = document.getElementById(activeTextId);
  if (!el) return;

  const isUnlocked = document.getElementById('text-unlock-aspect')?.checked;
  if (!isUnlocked) {
    el.style.fontSize = valor + "px";
  }
  actualizarMedidasTexto();
  notify3DSync();
}

function actualizarEstadoTexto() {
  const isUnlocked = document.getElementById('text-unlock-aspect').checked;
  const slider = document.getElementById('slider-text-size');
  if (slider) {
    slider.disabled = isUnlocked;
    slider.style.opacity = isUnlocked ? "0.3" : "1";
  }
}

function rotarTexto(valor) {
  if (!activeTextId) activeTextId = `preview-text-${vistaActual}`;
  const el = document.getElementById(activeTextId);
  if (!el) return;
  el.style.transform = `rotate(${valor}deg)`;
  notify3DSync();
}

function actualizarMedidasTexto() {
  if (!activeTextId) return;
  const el = document.getElementById(activeTextId);
  if (!el) return;

  const wCm = (el.offsetWidth / 10).toFixed(1);
  const hCm = (el.offsetHeight / 10).toFixed(1);

  const inputW = document.getElementById('text-width-cm');
  const inputH = document.getElementById('text-height-cm');
  if (inputW) inputW.value = wCm;
  if (inputH) inputH.value = hCm;
}

function sincronizarTextoDesdeInputs() {
  if (!activeTextId) activeTextId = `preview-text-${vistaActual}`;
  const el = document.getElementById(activeTextId);
  if (!el) return;

  const w = document.getElementById('text-width-cm').value * 10;
  const h = document.getElementById('text-height-cm').value * 10;
  const isUnlocked = document.getElementById('text-unlock-aspect').checked;

  if (isUnlocked) {
    el.style.width = w + "px";
    el.style.height = h + "px";
    el.style.display = "flex";
    el.style.alignItems = "center";
    el.style.justifyContent = "center";
  } else {
    el.style.fontSize = (w / 3.3) + "px";
    el.style.width = "auto";
    el.style.height = "auto";
  }
  notify3DSync();
}

async function cargarImagenPropia(event) {
  if (!isProMode) return;

  const file = event.target.files[0];
  if (!file) return;

  const inputElement = event.target;
  inputElement.disabled = true;

  try {
    const formData = new FormData();
    formData.append("file", file);

    const response = await fetch("api/upload_image.php", {
      method: "POST",
      headers: { "X-CSRF-Token": getCsrfToken() },
      body: formData,
    });

    const data = await response.json();

    if (response.ok && data.status === "success") {
      const serverUrl = data.url;

      stickerCounter++;
      const id = "foto-cliente-" + stickerCounter;

      const img = document.createElement("img");
      img.src = serverUrl;
      img.className = "overlay-stamp active-stamp foto-propia";
      img.id = id;
      img.style.top = "35%";
      img.style.left = "35%";
      img.style.width = "180px";
      img.draggable = false;
      img.style.borderRadius = "10px";

      document
        .getElementById(`stickers-container-${vistaActual}`)
        .appendChild(img);

      hacerArrastrable(img);
      activarSticker(id);

      design.stickers.push({
        id: id,
        url: serverUrl,
        nombre: `[FOTO PROPIA] (${vistaActual})`,
      });

      img.addEventListener("mousedown", () => activarSticker(id));
      img.addEventListener("touchstart", () => activarSticker(id));
      img.addEventListener("dblclick", () => removerSticker(id));

      calcularPrecio();
      notify3DSync();
    } else {
      alert("Error al subir imagen: " + (data.message || "Fallo desconocido."));
    }
  } catch (error) {
    console.error("Error en la subida:", error);
    alert("Fallo de red al intentar subir la imagen.");
  } finally {
    inputElement.disabled = false;
    inputElement.value = "";
  }
}

// Estado global único de interacción para wrappers del catálogo (sin fugas de listeners)
let catalogInteraction = { mode: null, wrapper: null, startX: 0, startY: 0, startLeft: 0, startTop: 0, startW: 0, startH: 0, startRot: 0, initialAngle: 0 };

function cambiarMedidaManual(val, tipo) {
  const id = window.activeStickerId || activeStickerId;
  if (!id) return;
  const wrapper = document.getElementById(id);
  if (!wrapper) return;
  const pxValue = Math.max(30, (parseFloat(val) || 3) * 10);
  if (tipo === 'width') {
    wrapper.style.width = pxValue + "px";
  } else {
    wrapper.style.height = pxValue + "px";
  }
  notify3DSync();
}

document.addEventListener('pointermove', (e) => {
  const st = catalogInteraction;
  if (!st.mode || !st.wrapper) return;
  const cx = e.clientX;
  const cy = e.clientY;
  const wrp = st.wrapper;

  if (st.mode === 'drag') {
    wrp.style.left = (st.startLeft + (cx - st.startX)) + "px";
    wrp.style.top = (st.startTop + (cy - st.startY)) + "px";
  } else if (st.mode === 'resize') {
    const nw = st.startW + (cx - st.startX);
    const nh = st.startH + (cy - st.startY);
    if (nw > 30) {
      wrp.style.width = nw + "px";
      const inW = document.getElementById('stamp-width-cm');
      if (inW) inW.value = (nw / 10).toFixed(1);
    }
    if (nh > 30) {
      wrp.style.height = nh + "px";
      const inH = document.getElementById('stamp-height-cm');
      if (inH) inH.value = (nh / 10).toFixed(1);
    }
    const slider = document.getElementById('slider-stamp');
    if (slider && nw > 30) slider.value = nw;
  } else if (st.mode === 'rotate') {
    const rect = wrp.getBoundingClientRect();
    const centerX = rect.left + rect.width / 2;
    const centerY = rect.top + rect.height / 2;
    const currentAngle = Math.atan2(cy - centerY, cx - centerX);
    const angleDeg = (currentAngle - st.initialAngle) * (180 / Math.PI);
    wrp.style.transform = `rotate(${st.startRot + angleDeg}deg)`;
  }
});

document.addEventListener('pointerup', () => {
  if (catalogInteraction.mode) {
    notify3DSync();
  }
  catalogInteraction.mode = null;
  catalogInteraction.wrapper = null;
});
document.addEventListener('pointercancel', () => {
  if (catalogInteraction.mode) {
    notify3DSync();
  }
  catalogInteraction.mode = null;
  catalogInteraction.wrapper = null;
});

function seleccionarDisenoCatalogo(url, nombre, el, limpiarLienzo = true, previewUrl = null) {
  // Resaltar opción activa
  document.querySelectorAll(".stamp-option").forEach(st => st.classList.remove("active"));
  if (el) el.classList.add("active");

  if (limpiarLienzo) {
    // Limpiar estampados previos en ambos lados
    document.getElementById(`stickers-container-frente`).innerHTML = "";
    document.getElementById(`stickers-container-espalda`).innerHTML = "";
    design.stickers = [];
    stickerCounter = 0;
    activeStickerId = null;
    window.activeStickerId = null;

    if (!isProMode) {
      design.tiene_texto_frente = false;
      design.tiene_texto_espalda = false;
      const tf = document.getElementById("preview-text-frente");
      const te = document.getElementById("preview-text-espalda");
      if (tf) tf.style.display = "none";
      if (te) te.style.display = "none";
    }
  }

  if (!url) {
    calcularPrecio();
    notify3DSync();
    return;
  }

  const contenedorDestino = `stickers-container-${vistaActual}`;
  stickerCounter++;
  const id = "sticker-cat-" + stickerCounter;

  // CREAR CONTENEDOR DE CONTROL (CUADRANTE)
  const wrapper = document.createElement("div");
  wrapper.id = id;
  wrapper.className = "sticker-wrapper active";
  wrapper.style.position = "absolute";
  wrapper.style.top = "50%";
  wrapper.style.left = "50%";
  wrapper.style.transform = "translate(-50%, -50%)";
  wrapper.style.width = "180px";
  wrapper.style.height = "194px";
  wrapper.style.touchAction = "none";

  const img = document.createElement("img");
  img.src = previewUrl || url;
  img.id = id + "-img";
  img.className = "overlay-stamp w-100 h-100";
  img.style.display = "block";
  img.style.pointerEvents = "none";
  img.style.objectFit = "contain";
  img.draggable = false;

  // COLOR SEGÚN BASE
  const esCatFoto = url.includes("Cristiano") || url.includes("Messi") || url.includes("Yamal") || url.includes("Hades66") || url.includes("design_") || url.includes("uploads/") || /\.(jpg|jpeg|webp)$/i.test(url);
  if (esBaseOscura && !esCatFoto) {
    img.classList.add("sticker-invertido");
    img.style.mixBlendMode = "screen";
  } else {
    img.classList.remove("sticker-invertido");
    img.style.mixBlendMode = esBaseOscura ? "normal" : "multiply";
  }

  // BOTÓN CERRAR (X)
  const btnDel = document.createElement("div");
  btnDel.className = "stk-handle handle-del";
  btnDel.innerHTML = "×";
  btnDel.title = "Eliminar diseño";
  btnDel.onclick = (e) => {
    e.stopPropagation();
    wrapper.remove();
    design.stickers = design.stickers.filter(s => s.id !== id);
    document.querySelectorAll(".stamp-option").forEach(st => st.classList.remove("active"));

    if (design.stickers.length > 0) {
      const ultimo = design.stickers[design.stickers.length - 1];
      if (typeof activarSticker === 'function') activarSticker(ultimo.id);
    } else {
      activeStickerId = null;
      window.activeStickerId = null;
    }
    calcularPrecio();
    notify3DSync();
  };

  // BOTÓN ESCALAR (↔)
  const btnScale = document.createElement("div");
  btnScale.className = "stk-handle handle-scale";
  btnScale.innerHTML = "↔";
  btnScale.title = "Redimensionar";

  // BOTÓN ROTAR (↻)
  const btnRotate = document.createElement("div");
  btnRotate.className = "stk-handle handle-rotate";
  btnRotate.innerHTML = "↻";
  btnRotate.title = "Rotar";

  wrapper.appendChild(img);
  wrapper.appendChild(btnDel);
  wrapper.appendChild(btnScale);
  wrapper.appendChild(btnRotate);

  document.getElementById(contenedorDestino).appendChild(wrapper);

  const ladoStr = vistaActual === 'frente' ? 'Frente' : 'Espalda';
  design.stickers.push({ id: id, url: url, nombre: `${nombre} (${ladoStr})` });

  activeStickerId = id;
  window.activeStickerId = id;

  const inW = document.getElementById('stamp-width-cm');
  const inH = document.getElementById('stamp-height-cm');
  if (inW) inW.value = "18.0";
  if (inH) inH.value = "19.4";

  wrapper.addEventListener("pointerdown", (e) => {
    if (e.target === btnDel) return;
    activeStickerId = id;
    window.activeStickerId = id;

    // Convertir posición centrada translate(-50%,-50%) a coordenadas explícitas sin salto
    if (wrapper.style.transform && wrapper.style.transform.includes("translate")) {
      const currentLeft = wrapper.offsetLeft - wrapper.offsetWidth / 2;
      const currentTop = wrapper.offsetTop - wrapper.offsetHeight / 2;
      wrapper.style.left = currentLeft + "px";
      wrapper.style.top = currentTop + "px";
      wrapper.style.transform = "none";
    }

    if (e.target === btnScale) {
      e.preventDefault();
      catalogInteraction = {
        mode: 'resize', wrapper, startX: e.clientX, startY: e.clientY,
        startW: wrapper.offsetWidth, startH: wrapper.offsetHeight
      };
    } else if (e.target === btnRotate) {
      e.preventDefault();
      const rect = wrapper.getBoundingClientRect();
      const centerX = rect.left + rect.width / 2;
      const centerY = rect.top + rect.height / 2;
      catalogInteraction = {
        mode: 'rotate', wrapper,
        initialAngle: Math.atan2(e.clientY - centerY, e.clientX - centerX),
        startRot: obtenerRotacion(wrapper)
      };
    } else {
      e.preventDefault();
      catalogInteraction = {
        mode: 'drag', wrapper,
        startX: e.clientX, startY: e.clientY,
        startLeft: wrapper.offsetLeft, startTop: wrapper.offsetTop
      };
    }
  });

  calcularPrecio();
  notify3DSync();
}

// Variables Globales para Checkout
let checkoutModalInstancia = null;
let mpInstanciaGlobal = null;

/**
 * Abre el modal de checkout (Mercado Pago / Envio)
 */
function abrirCheckoutModal() {
  const montoTotal = parseFloat(document.getElementById('cart-total').innerText);
  if (montoTotal <= 0) return;

  // Ocultar Offcanvas del carrito si existe
  const offcanvasEl = document.getElementById('cartOff');
  if (offcanvasEl) {
    try {
      let instance = bootstrap.Offcanvas.getInstance(offcanvasEl);
      if (!instance) instance = new bootstrap.Offcanvas(offcanvasEl);
      instance.hide();
    } catch (e) {
      console.log("Error ocultando offcanvas:", e);
    }
  }

  // Preparar Modal
  const formEnvio = document.getElementById('shipping-form');
  const walletContainer = document.getElementById('wallet_container');
  if (formEnvio) formEnvio.style.display = 'block';
  if (walletContainer) {
    walletContainer.style.display = 'none';
    walletContainer.innerHTML = '';
  }

  const modalEl = document.getElementById('checkoutModal');
  if (modalEl) {
    checkoutModalInstancia = new bootstrap.Modal(modalEl);
    checkoutModalInstancia.show();
  }
}

/**
 * Sanitiza un string eliminando caracteres peligrosos.
 */
function sanitizarInput(str) {
  return str.replace(/[<>"']/g, '').trim();
}

/**
 * Valida un campo individual y muestra su error si existe.
 */
function validarCampoIndividual(id) {
  const input = document.getElementById(id);
  const errorDiv = document.getElementById('error-' + id.replace('envio-', ''));
  if (!input || !errorDiv) return false;

  let valor = sanitizarInput(input.value);
  input.value = valor; // Reflejar sanitización

  let error = "";
  let esValido = true;

  switch (id) {
    case 'envio-direccion':
      if (valor.length < 10) error = "La dirección debe tener al menos 10 caracteres.";
      else if (!/[a-zA-Z]/.test(valor) || !/\d/.test(valor)) {
        error = "Debe incluir letras y números (ej: Calle 123).";
      }
      break;
    case 'envio-ciudad':
      if (valor.length < 3) error = "El nombre de la ciudad es muy corto.";
      else if (!/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$/.test(valor)) error = "Solo se permiten letras en este campo.";
      break;
    case 'envio-cp':
      if (!/^\d{5}$/.test(valor)) error = "El CP debe ser de exactamente 5 números.";
      break;
    case 'envio-telefono':
      if (!/^\d{10}$/.test(valor)) error = "El teléfono debe ser de exactamente 10 números.";
      break;
  }

  if (error) {
    errorDiv.innerText = error;
    errorDiv.style.display = 'block';
    input.classList.add('border-danger');
    input.classList.remove('border-success');
    esValido = false;
  } else {
    errorDiv.style.display = 'none';
    input.classList.remove('border-danger');
    if (valor.length > 0) input.classList.add('border-success');
    esValido = true;
  }

  // Controlar botón de pago
  actualizarEstadoBotonPago();
  return esValido;
}

function actualizarEstadoBotonPago() {
  const d = document.getElementById('envio-direccion').value.length >= 10;
  const c = document.getElementById('envio-ciudad').value.length >= 3;
  const cp = /^\d{5}$/.test(document.getElementById('envio-cp').value);
  const t = /^\d{10}$/.test(document.getElementById('envio-telefono').value);

  const btn = document.getElementById('btn-continuar-pago');
  if (btn) btn.disabled = !(d && c && cp && t);
}

// Agregar listeners de validación al cargar el DOM
document.addEventListener('DOMContentLoaded', () => {
  ['envio-direccion', 'envio-ciudad', 'envio-cp', 'envio-telefono'].forEach(id => {
    const el = document.getElementById(id);
    if (el) {
      el.addEventListener('input', () => validarCampoIndividual(id));
      el.addEventListener('blur', () => validarCampoIndividual(id));
    }
  });
});

/**
 * Valida el formulario de envio y crea la preferencia de MP
 */
function validarEnvio() {
  const dir = document.getElementById('envio-direccion').value;
  const ciudad = document.getElementById('envio-ciudad').value;
  const cp = document.getElementById('envio-cp').value;
  const tel = document.getElementById('envio-telefono').value;

  // Validación final de seguridad
  if (!validarCampoIndividual('envio-direccion') ||
    !validarCampoIndividual('envio-ciudad') ||
    !validarCampoIndividual('envio-cp') ||
    !validarCampoIndividual('envio-telefono')) {
    return;
  }

  const formEnvio = document.getElementById('shipping-form');
  const walletBox = document.getElementById('wallet_container');

  if (formEnvio) formEnvio.style.display = 'none';
  if (walletBox) {
    walletBox.innerHTML = '<div class="spinner-border text-dorado mt-3" role="status"></div><p class="mt-2 text-white-50 small">Conectando con Mercado Pago...</p>';
    walletBox.style.display = 'block';
  }

  const shippingData = { direccion: sanitizarInput(dir), ciudad: sanitizarInput(ciudad), cp: cp, telefono: tel };

  fetch('api/mp_create_preference.php', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-Token': getCsrfToken()
    },
    body: JSON.stringify({ shipping: shippingData })
  })
    .then(async res => {
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        throw new Error(data.error || data.message || "Error al procesar la solicitud.");
      }
      return data;
    })
    .then(data => {
      if (data.id) {
        if (walletBox) walletBox.innerHTML = '';
        const pk = window.MP_PUBLIC_KEY;
        if (!pk) {
          if (walletBox) walletBox.innerHTML = '<div class="alert alert-danger">Error: Llave pública no configurada.</div>';
          return;
        }
        if (!mpInstanciaGlobal) {
          mpInstanciaGlobal = new MercadoPago(pk, { locale: 'es-MX' });
        }
        const bricksBuilder = mpInstanciaGlobal.bricks();
        bricksBuilder.create("wallet", "wallet_container", {
          initialization: { preferenceId: data.id },
          customization: { texts: { valueProp: 'security_safety' } },
        });
      } else {
        throw new Error(data.error || "No ID");
      }
    })
    .catch(err => {
      console.error(err);
      alert(err.message || "Error de conexión. Intenta de nuevo.");
      if (formEnvio) formEnvio.style.display = 'block';
      if (walletBox) walletBox.style.display = 'none';
    });
}

function agregarSticker() {
  const select = document.getElementById("select-estampado");
  if (!select) return;
  const url = select.value;
  const opt = select.options[select.selectedIndex];
  const nombre = opt ? opt.dataset.nombre : "";
  const previewUrl = opt ? (opt.dataset.thumb || url) : url;
  agregarStickerDirecto(url, nombre, previewUrl);
}

function agregarStickerDirecto(url, nombre, previewUrl) {
  if (!url) return;

  stickerCounter++;
  const id = "sticker-" + stickerCounter;
  const img = document.createElement("img");
  img.src = previewUrl || url;

  img.className = "overlay-stamp";
  // Los diseños subidos por el admin (design_) NO se invierten: muestran sus colores originales.
  // Los stickers simples (Spotify, Flor, etc.) sí se invierten en bases oscuras.
  // BLEND MODE: diseños complejos, fotos de atletas y uploads no se invierten.
  const elNombreMin = url.toLowerCase();
  const esDisenoProp = elNombreMin.includes("design_") || elNombreMin.includes("uploads/")
    || elNombreMin.includes("pepis") || elNombreMin.includes("cristiano")
    || elNombreMin.includes("messi") || elNombreMin.includes("yamal")
    || elNombreMin.match(/\.(jpg|jpeg|webp)$/);

  if (esBaseOscura && !esDisenoProp) {
    img.classList.add("sticker-invertido");
    img.style.mixBlendMode = "screen";
  } else if (esDisenoProp) {
    img.style.mixBlendMode = esBaseOscura ? "normal" : "multiply";
  }

  img.id = id;
  img.style.top = "40%";
  img.style.left = "40%";
  img.style.width = isProMode ? "100px" : "120px";
  img.draggable = false;

  document.getElementById(`stickers-container-${vistaActual}`).appendChild(img);
  hacerArrastrable(img);

  design.stickers.push({
    id: id,
    url: url,
    nombre: `${nombre} (${vistaActual})`,
  });

  activarSticker(id);
  img.addEventListener("mousedown", () => activarSticker(id));
  img.addEventListener("touchstart", () => activarSticker(id));
  img.addEventListener("dblclick", () => removerSticker(id));

  calcularPrecio();
  notify3DSync();
}

function rotarSticker(valor) {
  if (!activeStickerId) return;
  const el = document.getElementById(activeStickerId);
  if (el) {
    el.style.transform = `rotate(${valor}deg)`;
    notify3DSync();
  }
}

function sincronizarStampDesdeInputs() {
  if (!activeStickerId) return;
  const el = document.getElementById(activeStickerId);
  const w = document.getElementById('stamp-width-cm').value * 10;
  const h = document.getElementById('stamp-height-cm').value * 10;
  const isUnlocked = document.getElementById('stamp-unlock-aspect').checked;

  el.style.width = w + "px";
  if (isUnlocked) {
    el.style.height = h + "px";
  } else {
    el.style.height = "auto";
  }
  notify3DSync();
}


function actualizarEstadoStamp() {
  const isUnlocked = document.getElementById('stamp-unlock-aspect').checked;
  const slider = document.getElementById('slider-stamp');
  if (slider) {
    slider.disabled = isUnlocked;
    slider.style.opacity = isUnlocked ? "0.3" : "1";
  }
}

function actualizarMedidasSticker() {
  if (!activeStickerId) return;
  const el = document.getElementById(activeStickerId);

  const wCm = (el.offsetWidth / 10).toFixed(1);
  const hCm = (el.offsetHeight / 10).toFixed(1);

  const inputW = document.getElementById('stamp-width-cm');
  const inputH = document.getElementById('stamp-height-cm');
  if (inputW) inputW.value = wCm;
  if (inputH) inputH.value = hCm;
}

function removerSticker(id) {
  const el = document.getElementById(id);
  if (el) el.remove();
  design.stickers = design.stickers.filter((s) => s.id !== id);
  if (activeStickerId === id) activeStickerId = null;
  if (window.activeStickerId === id) window.activeStickerId = null;
  calcularPrecio();
  notify3DSync();
}

function centrarElementoActivo() {
  const stickerEl = (window.activeStickerId || activeStickerId)
    ? document.getElementById(window.activeStickerId || activeStickerId)
    : null;
  const target = stickerEl || (activeTextId ? document.getElementById(activeTextId) : null);
  if (!target || !target.parentElement) return;

  const parent = target.parentElement;
  if (target.style.transform && target.style.transform.includes("translate")) {
    target.style.transform = "none";
  }
  const newLeft = Math.max(0, (parent.clientWidth - target.offsetWidth) / 2);
  const newTop = Math.max(0, (parent.clientHeight - target.offsetHeight) / 2);
  target.style.left = ((newLeft / (parent.clientWidth || 1)) * 100).toFixed(2) + "%";
  target.style.top = ((newTop / (parent.clientHeight || 1)) * 100).toFixed(2) + "%";
  notify3DSync();
}

function eliminarElementoActivo() {
  const sid = window.activeStickerId || activeStickerId;
  if (sid && document.getElementById(sid)) {
    removerSticker(sid);
    document.querySelectorAll(".stamp-option").forEach(st => st.classList.remove("active"));
    return;
  }
  if (activeTextId) {
    const txt = document.getElementById(activeTextId);
    if (txt) {
      if (activeTextId === `preview-text-${vistaActual}`) {
        const toggleEl = document.getElementById("toggle-texto");
        if (toggleEl) {
          toggleEl.checked = false;
          toggleTexto();
        }
      } else {
        txt.remove();
      }
    }
    activeTextId = null;
    notify3DSync();
  }
}

function limpiarLienzoActual() {
  const container = document.getElementById(`stickers-container-${vistaActual}`);
  if (container) {
    const idsToRemove = Array.from(container.children).map(ch => ch.id).filter(Boolean);
    container.innerHTML = "";
    design.stickers = design.stickers.filter(s => !idsToRemove.includes(s.id));
  }
  const toggleEl = document.getElementById("toggle-texto");
  if (toggleEl && toggleEl.checked) {
    toggleEl.checked = false;
    toggleTexto();
  }
  document.querySelectorAll(".stamp-option").forEach(st => st.classList.remove("active"));
  activeStickerId = null;
  window.activeStickerId = null;
  activeTextId = null;
  calcularPrecio();
  notify3DSync();
}

function activarSticker(id) {
  activeStickerId = id;
  window.activeStickerId = id;
  activeTextId = null;
  document.querySelectorAll(".custom-text-preview").forEach((el) => el.style.border = "none");
  document
    .querySelectorAll(".overlay-stamp")
    .forEach((el) => el.classList.remove("active-stamp", "border", "border-warning"));
  const activo = document.getElementById(id);
  if (activo) {
    activo.classList.add("active-stamp", "border", "border-warning");

    // Sincronizar controles con el sticker seleccionado
    const wCm = (activo.offsetWidth / 10).toFixed(1);
    const hCm = (activo.offsetHeight / 10).toFixed(1);

    const inW = document.getElementById('stamp-width-cm');
    const inH = document.getElementById('stamp-height-cm');
    const slider = document.getElementById("slider-stamp");

    if (inW) inW.value = wCm;
    if (inH) inH.value = hCm;
    if (slider) slider.value = activo.offsetWidth;

    // Obtener rotación actual si la tiene
    const style = window.getComputedStyle(activo);
    const transform = style.getPropertyValue('transform');
    // (Opcional) Extraer ángulo del transform matrix si es necesario
  }
}

function cambiarTamanoSticker(valor) {
  if (activeStickerId) {
    const el = document.getElementById(activeStickerId);
    if (!el) return;

    if (el.classList.contains("sticker-wrapper") || el.id.startsWith("sticker-cat-")) {
      el.style.width = valor + "px";
      el.style.height = "auto";
    } else {
      const isUnlocked = document.getElementById('stamp-unlock-aspect')?.checked;
      if (!isUnlocked) {
        el.style.width = valor + "px";
        el.style.height = "auto";
      }
    }
    actualizarMedidasSticker();
    notify3DSync();
  }
}

function calcularPrecio() {
  let costoStickers =
    design.stickers.length > 1 ? (design.stickers.length - 1) * 20 : 0;
  design.precio_total = design.precio_base + costoStickers;
  document.getElementById("precio-display").innerText =
    "$" + design.precio_total.toFixed(2);
}

function seleccionarTalla(tallaVal, el) {
  design.talla = tallaVal;
  document.querySelectorAll('.btn-talla').forEach(btn => btn.classList.remove('active', 'btn-warning', 'text-dark'));
  el.classList.add('active', 'btn-warning', 'text-dark');
  scheduleDraftSave();
}

function hacerArrastrable(elmnt) {
  if (!elmnt) return;

  let isDragging = false;
  let startX = 0, startY = 0;
  let initialTop = 0, initialLeft = 0;

  // Evitar rebote de scroll y selección de texto en móviles
  elmnt.style.touchAction = "none";
  elmnt.style.userSelect = "none";
  elmnt.style.cursor = "grab";

  elmnt.addEventListener('pointerdown', (e) => {
    // Solo clic izquierdo o toque
    if (e.button !== 0 && e.pointerType === 'mouse') return;

    isDragging = true;
    elmnt.setPointerCapture(e.pointerId);

    startX = e.clientX;
    startY = e.clientY;

    initialTop = elmnt.offsetTop;
    initialLeft = elmnt.offsetLeft;

    elmnt.style.cursor = "grabbing";

    const sid = elmnt.id;
    if (sid && sid.includes('sticker')) {
      if (typeof activarSticker === 'function') activarSticker(sid);
    } else if (sid && sid.includes('preview-text')) {
      if (typeof seleccionarTexto === 'function') seleccionarTexto(sid);
    }
  });

  elmnt.addEventListener('pointermove', (e) => {
    if (!isDragging) return;

    const dx = e.clientX - startX;
    const dy = e.clientY - startY;

    const newTopPx = initialTop + dy;
    const newLeftPx = initialLeft + dx;

    const container = elmnt.parentElement;
    if (container && container.clientWidth > 0 && container.clientHeight > 0) {
      const containerW = container.clientWidth;
      const containerH = container.clientHeight;

      const topPct = (newTopPx / containerH) * 100;
      const leftPct = (newLeftPx / containerW) * 100;

      elmnt.style.top = topPct.toFixed(4) + "%";
      elmnt.style.left = leftPct.toFixed(4) + "%";
    }
  });

  const stopDrag = (e) => {
    const wasDragging = isDragging;
    isDragging = false;
    if (elmnt.hasPointerCapture(e.pointerId)) {
      elmnt.releasePointerCapture(e.pointerId);
    }
    elmnt.style.cursor = "grab";
    if (wasDragging) notify3DSync();
  };

  elmnt.addEventListener('pointerup', stopDrag);
  elmnt.addEventListener('pointercancel', stopDrag);
}

function extraerMetadataLienzo(vista) {
  let metadata = { texto: null, elementos: [] };

  const container = document.getElementById(`stickers-container-${vista}`);
  if (!container) return metadata;

  let hiddenAncestor = null;
  let originalDisplay = '';
  // Si contenedor está oculto, revelarlo temporalmente para que getBoundingClientRect funcione
  if (container.offsetWidth === 0) {
    let p = container;
    while (p && p !== document.body) {
      if (window.getComputedStyle(p).display === 'none') {
        hiddenAncestor = p;
        originalDisplay = p.style.display;
        p.style.display = 'block';
        p.style.visibility = 'hidden';
        break;
      }
      p = p.parentElement;
    }
  }

  let cW = container.clientWidth || 300;
  let cH = container.clientHeight || 300;
  if (cW === 0) cW = Math.min(window.innerWidth - 40, 550);
  if (cH === 0) cH = cW * (10 / 11);

  /**
   * Calcula posición REAL del elemento usando offsetTop/offsetLeft.
   * Si el elemento está centrado con translate(-50%, -50%), ajusta las coordenadas
   * al borde superior izquierdo real para que producción lo reconstruya exactamente igual.
   */
  function obtenerPosicionReal(el) {
    let top = el.offsetTop;
    let left = el.offsetLeft;
    const width = el.offsetWidth;
    const height = el.offsetHeight;
    if (el.style.transform && el.style.transform.includes('translate(-50%')) {
      top -= height / 2;
      left -= width / 2;
    }
    return { top, left, width, height };
  }

  if (design[`tiene_texto_${vista}`]) {
    const textEl = document.getElementById(`preview-text-${vista}`);
    if (textEl) {
      const pos = obtenerPosicionReal(textEl);
      const rotation = obtenerRotacion(textEl);

      const topPct = ((pos.top / cH) * 100).toFixed(4) + "%";
      const leftPct = ((pos.left / cW) * 100).toFixed(4) + "%";
      const currentFontSize = parseFloat(textEl.style.fontSize) || 30;
      const fontRatio = ((currentFontSize / cW) * 100).toFixed(4);

      const widthRatio = pos.width > 0 ? ((pos.width / cW) * 100).toFixed(4) : null;
      const heightRatio = pos.height > 0 ? ((pos.height / cH) * 100).toFixed(4) : null;
      const hasFixedDims = textEl.style.width && textEl.style.width !== 'auto';

      metadata.texto = {
        contenido: design[`text_${vista}`],
        color: design[`color_texto_${vista}`],
        fontFamily: design[`fuente_texto_${vista}`] || textEl.style.fontFamily || 'Impact',
        top: topPct, left: leftPct, fontSize: textEl.style.fontSize, fontRatio: fontRatio,
        rotation: rotation, widthRatio: hasFixedDims ? widthRatio : null, heightRatio: hasFixedDims ? heightRatio : null,
      };
    }
  }

  // RECOPILAR TEXTOS SECUNDARIOS DINÁMICOS
  metadata.textos_array = [];
  const dynamicTexts = container.querySelectorAll('.custom-dinamico');
  dynamicTexts.forEach((textEl) => {
    const pos = obtenerPosicionReal(textEl);
    const rotation = obtenerRotacion(textEl);
    const topPct = ((pos.top / cH) * 100).toFixed(4) + "%";
    const leftPct = ((pos.left / cW) * 100).toFixed(4) + "%";
    const currentFontSize = parseFloat(textEl.style.fontSize) || 30;
    const fontRatio = ((currentFontSize / cW) * 100).toFixed(4);
    const widthRatio = pos.width > 0 ? ((pos.width / cW) * 100).toFixed(4) : null;
    const hasFixedDims = textEl.style.width && textEl.style.width !== 'auto';

    metadata.textos_array.push({
      contenido: textEl.textContent,
      color: textEl.style.color,
      fontFamily: textEl.style.fontFamily,
      top: topPct, left: leftPct, fontSize: textEl.style.fontSize, fontRatio: fontRatio,
      rotation: rotation, widthRatio: hasFixedDims ? widthRatio : null,
    });
  });

  const items = container.querySelectorAll(".overlay-stamp, .sticker-wrapper");

  items.forEach((item) => {
    if (item.classList.contains("sticker-wrapper") || item.classList.contains("overlay-stamp")) {
      const registroSticker = design.stickers.find((s) => s.id === item.id);
      if (registroSticker) {
        const pos = obtenerPosicionReal(item);
        const rotation = obtenerRotacion(item);

        const topPct = ((pos.top / cH) * 100).toFixed(4) + "%";
        const leftPct = ((pos.left / cW) * 100).toFixed(4) + "%";
        const widthPct = ((pos.width / cW) * 100).toFixed(4) + "%";

        // Guardar height solo si aspecto está desbloqueado (no es auto)
        const hasExplicitHeight = item.style.height && item.style.height !== 'auto';
        const heightPct = hasExplicitHeight ? ((pos.height / cH) * 100).toFixed(4) + "%" : null;

        metadata.elementos.push({
          id: item.id,
          nombre: registroSticker.nombre,
          url: registroSticker.url,
          top: topPct,
          left: leftPct,
          width: widthPct,
          height: heightPct,
          rotation: rotation,
        });
      }
    }
  });

  if (hiddenAncestor) {
    hiddenAncestor.style.display = originalDisplay;
    hiddenAncestor.style.visibility = '';
  }

  return metadata;
}
window.extraerMetadataLienzo = extraerMetadataLienzo;
window.cambiarVista = cambiarVista;

function agregarAlCarrito() {
  let envio = JSON.parse(JSON.stringify(design));

  envio.lienzo_metadata = {
    frente: extraerMetadataLienzo("frente"),
    espalda: extraerMetadataLienzo("espalda"),
  };

  let ttF = [];
  let ttE = [];

  if (envio.lienzo_metadata.frente.texto && envio.lienzo_metadata.frente.texto.contenido && envio.lienzo_metadata.frente.texto.contenido.trim() !== "") 
      ttF.push(envio.lienzo_metadata.frente.texto.contenido);
  if (envio.lienzo_metadata.frente.textos_array) {
      envio.lienzo_metadata.frente.textos_array.forEach(t => {
          if (t.contenido && t.contenido.trim() !== "") ttF.push(t.contenido);
      });
  }

  if (envio.lienzo_metadata.espalda.texto && envio.lienzo_metadata.espalda.texto.contenido && envio.lienzo_metadata.espalda.texto.contenido.trim() !== "") 
      ttE.push(envio.lienzo_metadata.espalda.texto.contenido);
  if (envio.lienzo_metadata.espalda.textos_array) {
      envio.lienzo_metadata.espalda.textos_array.forEach(t => {
          if (t.contenido && t.contenido.trim() !== "") ttE.push(t.contenido);
      });
  }

  envio.texto = "";
  if (ttF.length > 0) envio.texto += `[Frente: ${ttF.join(" / ")}] `;
  if (ttE.length > 0) envio.texto += `[Espalda: ${ttE.join(" / ")}]`;
  
  envio.tiene_texto = ttF.length > 0 || ttE.length > 0;

  if (isProMode && design.stickers.length === 0 && !envio.tiene_texto) {
    if (!confirm("Tu playera aún no tiene estampados ni texto. ¿Deseas agregarla lisa al carrito?")) {
      return;
    }
  }

  fetch("api/add_custom_item.php", {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
      "X-CSRF-Token": getCsrfToken()
    },
    body: JSON.stringify(envio),
  })
    .then((r) => r.json())
    .then((data) => {
      if (data && data.status === "success") {
        limpiarBorradorLocal();
        actualizarCarritoHTML(data.cart);
        new bootstrap.Offcanvas(document.getElementById("cartOff")).show();
      } else {
        alert(data?.message || "No se pudo agregar al carrito.");
      }
    });
}


function eliminarDelCarrito(index) {
  fetch("api/remove_cart_item.php", {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
      "X-CSRF-Token": getCsrfToken()
    },
    body: JSON.stringify({ index: index }),
  })
    .then((response) => response.json())
    .then((data) => {
      if (data.status === "success") {
        actualizarCarritoHTML(data.cart);
      } else {
        alert("Error al eliminar el producto del carrito.");
      }
    })
    .catch((error) => console.error("Error crítico de red:", error));
}


function actualizarCarritoHTML(cart) {
  const container = document.getElementById("cart-container");
  const totalDisplay = document.getElementById("cart-total");
  const badge = document.getElementById("cart-badge");

  if (!container) return;

  container.innerHTML = "";
  let total = 0;

  if (cart.length === 0) {
    container.innerHTML =
      '<div class="text-center text-muted mt-5"><i class="fas fa-shopping-basket fa-3x mb-3"></i><p>Tu carrito está vacío</p></div>';
    if (totalDisplay) totalDisplay.innerText = "0";
    if (badge) badge.innerText = "0";
    document.querySelectorAll(".cart-badge-sync").forEach(el => el.textContent = "0");

    const btnPagar = document.getElementById("btn-procesar-pago");
    if (btnPagar) btnPagar.style.display = "none";
    return;
  }

  const btnPagar = document.getElementById("btn-procesar-pago");
  if (btnPagar) btnPagar.style.display = "block";

  cart.forEach((item, index) => {
    total += item.precio_total;

    let resumenStickers = item.stickers.length > 0
      ? item.stickers.map((s) => s.nombre.replace(/&quot;/g, '"')).join(", ")
      : "Sin estampados";

    const divWrapper = document.createElement("div");
    divWrapper.className = "d-flex align-items-center mb-3 border-bottom border-secondary pb-3 position-relative";

    if (item.img_frente) {
      const divImg = document.createElement("div");
      divImg.className = "me-3 rounded bg-white p-1";
      divImg.style.width = "60px";
      divImg.style.height = "60px";

      const imgThumb = document.createElement("img");
      imgThumb.src = item.img_frente;
      imgThumb.className = "w-100 h-100";
      imgThumb.style.objectFit = "contain";
      divImg.appendChild(imgThumb);
      divWrapper.appendChild(divImg);
    }

    const divInfo = document.createElement("div");
    divInfo.className = "flex-grow-1 pe-3";

    const title = document.createElement("strong");
    title.className = "text-warning fs-5 d-block";
    title.textContent = item.nombre_base;

    const badgeTalla = document.createElement("span");
    badgeTalla.className = "badge bg-warning text-dark ms-0 mt-1 small";
    badgeTalla.textContent = "Talla: " + (item.talla || "M");

    const designSmall = document.createElement("small");
    designSmall.className = "text-white-50 d-block mt-1";
    designSmall.innerHTML = '<i class="fas fa-palette me-1 text-warning opacity-75"></i> ';

    const designSpan = document.createElement("span");
    designSpan.className = "text-white opacity-75";
    designSpan.textContent = resumenStickers;
    designSmall.appendChild(designSpan);

    divInfo.appendChild(title);
    divInfo.appendChild(badgeTalla);
    divInfo.appendChild(designSmall);

    if (item.tiene_texto && item.texto) {
        const textSmall = document.createElement("small");
        textSmall.className = "text-white-50 d-block mt-1";
        textSmall.innerHTML = '<i class="fas fa-font me-1 text-warning opacity-75"></i> ';
        const textSpan = document.createElement("span");
        textSpan.className = "text-white opacity-75";
        textSpan.textContent = `Texto: ${item.texto}`;
        textSmall.appendChild(textSpan);
        divInfo.appendChild(textSmall);
    }

    const divAction = document.createElement("div");
    divAction.className = "text-end d-flex flex-column justify-content-center align-items-end";

    const divPrice = document.createElement("div");
    divPrice.className = "fw-bold fs-5 text-white mb-2";
    divPrice.textContent = `$${item.precio_total}`;

    const btnRemove = document.createElement("button");
    btnRemove.className = "btn btn-sm btn-outline-danger border-0";
    btnRemove.innerHTML = '<i class="fas fa-trash-alt"></i>';
    btnRemove.onclick = () => eliminarDelCarrito(index);

    divAction.appendChild(divPrice);
    divAction.appendChild(btnRemove);

    divWrapper.appendChild(divInfo);
    divWrapper.appendChild(divAction);

    container.appendChild(divWrapper);
  });

  if (totalDisplay) totalDisplay.innerText = total.toFixed(2);
  if (badge) badge.innerText = cart.length;
  document.querySelectorAll(".cart-badge-sync").forEach(el => el.textContent = String(cart.length));
}

document.addEventListener("DOMContentLoaded", () => {
  let dsGlobalDragging = false;
  let dsStartX = 0, dsStartY = 0;
  let dsStartLeft = 0, dsStartTop = 0;
  let draggedElement = null;

  ['stickers-container-frente', 'stickers-container-espalda'].forEach(id => {
    const container = document.getElementById(id);
    if (!container) return;

    container.addEventListener('pointerdown', (e) => {
      // Start drag on empty space to move the active sticker
      if (e.target.closest('.overlay-stamp') || e.target.closest('.sticker-wrapper') || e.target.closest('.custom-text-preview')) {
        return;
      }

      let activeElementId = window.activeStickerId;
      if (!activeElementId) return;

      const el = document.getElementById(activeElementId);
      if (!el) return;

      const parentRect = el.parentElement.getBoundingClientRect();
      const elWidth = el.offsetWidth || 100;
      const elHeight = el.offsetHeight || 100;

      let cx = e.clientX;
      let cy = e.clientY;

      // "Teleport" fix - Removes transform if present
      if (el.style.transform && el.style.transform.includes("translate")) {
        el.style.transform = "none";
      }

      el.style.left = (cx - parentRect.left - elWidth / 2) + "px";
      el.style.top = (cy - parentRect.top - elHeight / 2) + "px";

      dsGlobalDragging = true;
      draggedElement = el;
      dsStartX = cx;
      dsStartY = cy;
      dsStartLeft = parseFloat(el.style.left) || 0;
      dsStartTop = parseFloat(el.style.top) || 0;

      if (el.parentElement) el.parentElement.style.touchAction = "none";
    });
  });

  window.addEventListener('pointermove', (e) => {
    if (!dsGlobalDragging || !draggedElement) return;
    const dx = e.clientX - dsStartX;
    const dy = e.clientY - dsStartY;
    draggedElement.style.left = (dsStartLeft + dx) + "px";
    draggedElement.style.top = (dsStartTop + dy) + "px";
  });

  window.addEventListener('pointerup', () => {
    const wasDragging = dsGlobalDragging;
    dsGlobalDragging = false;
    if (draggedElement && draggedElement.parentElement) {
      draggedElement.parentElement.style.touchAction = "";
    }
    draggedElement = null;
    if (wasDragging) notify3DSync();
  });
});
