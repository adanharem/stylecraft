// ==========================================
// STYLECRAFT UI ENGINE
// Preloader ágil, SW PWA y sonido mágico opcional
// ==========================================

document.addEventListener("DOMContentLoaded", () => {
    initPreloader();
    initMagicAudioOnly();
    if ('serviceWorker' in navigator && !window.location.pathname.includes('/admin/')) {
        navigator.serviceWorker.register('sw.js').catch(() => {});
    }
});

// --- 1. Preloader ágil (solo en la primera entrada de la sesión) ---
function initPreloader() {
    const preloader = document.getElementById('luxury-preloader');
    if (!preloader) return;

    if (sessionStorage.getItem('sc_visited')) {
        preloader.remove();
        return;
    }
    sessionStorage.setItem('sc_visited', '1');

    setTimeout(() => {
        preloader.style.opacity = '0';
        setTimeout(() => {
            if (preloader.parentNode) preloader.remove();
        }, 250);
    }, 200);
}

// --- 2. Audio sutil solo para el botón de Inspiración Mágica ---
let audioCtx;
function initAudioCtx() {
    if (!audioCtx) {
        audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    }
    if (audioCtx.state === 'suspended') {
        audioCtx.resume();
    }
}

function playChimeSound() {
    try {
        initAudioCtx();
        const osc = audioCtx.createOscillator();
        const gainNode = audioCtx.createGain();
        osc.connect(gainNode);
        gainNode.connect(audioCtx.destination);
        osc.type = 'triangle';
        osc.frequency.setValueAtTime(800, audioCtx.currentTime);
        osc.frequency.setValueAtTime(1200, audioCtx.currentTime + 0.1);
        osc.frequency.exponentialRampToValueAtTime(400, audioCtx.currentTime + 0.45);
        gainNode.gain.setValueAtTime(0, audioCtx.currentTime);
        gainNode.gain.linearRampToValueAtTime(0.04, audioCtx.currentTime + 0.05);
        gainNode.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.6);
        osc.start(audioCtx.currentTime);
        osc.stop(audioCtx.currentTime + 0.6);
    } catch (e) {
        // Audio bloqueado por navegador
    }
}

function initMagicAudioOnly() {
    document.body.addEventListener('click', (e) => {
        if (e.target.closest('.btn-magic')) {
            playChimeSound();
        }
    });
}
