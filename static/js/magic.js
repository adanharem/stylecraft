// ==========================================
// STYLECRAFT MAGIC ENGINE - 3D TILT & AI FX
// ==========================================

document.addEventListener("DOMContentLoaded", () => {
    init3DTilt();
    initMagicCanvas();
});

// --- 1. 3D Parallax Tilt ---
function init3DTilt() {
    if (window.innerWidth <= 768) return; // Deshabilitar paralaje 3D en móviles (Ahorra recursos y bloqueos)
    const lienzos = document.querySelectorAll('.preview-area');

    lienzos.forEach(lienzo => {
        // Create glare element
        const glare = document.createElement('div');
        glare.className = 'glare-effect';
        lienzo.appendChild(glare);

        lienzo.addEventListener('mousemove', (e) => {
            const rect = lienzo.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;

            const centerX = rect.width / 2;
            const centerY = rect.height / 2;

            const rotateX = ((y - centerY) / centerY) * -8; // Max 8 deg
            const rotateY = ((x - centerX) / centerX) * 8;

            lienzo.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) scale3d(1.02, 1.02, 1.02)`;

            // Glare positioning
            glare.style.transform = `translate(${x}px, ${y}px)`;
            glare.style.opacity = '0.6';
        });

        lienzo.addEventListener('mouseleave', () => {
            lienzo.style.transform = `perspective(1000px) rotateX(0deg) rotateY(0deg) scale3d(1, 1, 1)`;
            glare.style.opacity = '0';
        });
    });
}

// --- 2. Magic AI Inspiration ---
const neonColors = ['#ff00ff', '#00ffff', '#39ff14', '#fdf000', '#ff003c'];
const magicPhrases = [
    "CYBER VIBES", "NEON DRIFT", "STAY GOLDEN",
    "FUTURE READY", "HAKUNA MATATA", "URBAN LEGEND",
    "ZERO GRAVITY", "NIGHT CITY"
];

function triggerMagic() {
    // 1. Particle Explosion
    fireworks();

    // 2. Play Sound (Optional, omitted for web compatibility without interaction)

    // 3. UI Glow Effect
    const btn = document.getElementById('btn-magic');
    if (btn) btn.classList.add('magic-active');
    setTimeout(() => { if (btn) btn.classList.remove('magic-active') }, 1000);

    const lienzoWrapper = document.getElementById('lienzo');
    lienzoWrapper.classList.add('neon-pulse');
    setTimeout(() => lienzoWrapper.classList.remove('neon-pulse'), 1500);

    // 4. Generate Random Cool Design

    // Toggle Text ON
    const toggle = document.getElementById('toggle-texto');
    if (toggle && !toggle.checked) {
        toggle.checked = true;
        if (typeof toggleTexto === 'function') toggleTexto();
    }

    // Set Random Text
    const phrase = magicPhrases[Math.floor(Math.random() * magicPhrases.length)];
    const color = neonColors[Math.floor(Math.random() * neonColors.length)];

    document.getElementById('input-text').value = phrase;
    document.getElementById('input-color').value = color;
    if (typeof actualizarTexto === 'function') actualizarTexto();

    // Animate the text element
    const textEl = document.getElementById(`preview-text-${vistaActual}`);
    if (textEl) {
        textEl.style.transform = 'scale(1.5) rotate(-5deg)';
        textEl.style.textShadow = `0 0 10px ${color}, 0 0 20px ${color}`;
        setTimeout(() => {
            textEl.style.transform = 'scale(1) rotate(0deg)';
            if (typeof window.notify3DSync === 'function') window.notify3DSync();
        }, 500);
    }

    // Try to pick a random base if bases exist
    if (typeof cambiarBase === 'function') {
        const basesNodes = document.querySelectorAll('.base-option');
        if (basesNodes.length > 0) {
            const randomBase = basesNodes[Math.floor(Math.random() * basesNodes.length)];
            randomBase.click();
        }
    }

    // Try to pick a random sticker
    if (typeof agregarSticker === 'function') {
        const selectStickers = document.getElementById('select-estampado');
        if (selectStickers && selectStickers.options.length > 0) {
            // Option 0 is usually the hint or first sticker. Pick a random > 0 if possible
            let randIdx = Math.floor(Math.random() * selectStickers.options.length);
            selectStickers.selectedIndex = randIdx;
            agregarSticker();
        }
    }
}

// --- 3. Particle Engine ---
let canvas, ctx;
let particles = [];
let particlesAnimRunning = false;

function initMagicCanvas() {
    if (window.innerWidth <= 768) return; // Deshabilitar canvas mágico de partículas en móviles
    canvas = document.getElementById('magic-canvas');
    if (!canvas) return;
    ctx = canvas.getContext('2d');
    resizeCanvas();
    window.addEventListener('resize', resizeCanvas);
}

function resizeCanvas() {
    if (!canvas) return;
    canvas.width = window.innerWidth;
    canvas.height = window.innerHeight;
}

class Particle {
    constructor(x, y) {
        this.x = x;
        this.y = y;
        this.size = Math.random() * 5 + 2;
        this.speedX = Math.random() * 8 - 4;
        this.speedY = Math.random() * -8 - 2;
        this.gravity = 0.2;
        this.color = neonColors[Math.floor(Math.random() * neonColors.length)];
        this.life = 1.0;
        this.decay = Math.random() * 0.02 + 0.01;
    }
    update() {
        this.speedY += this.gravity;
        this.x += this.speedX;
        this.y += this.speedY;
        this.life -= this.decay;
    }
    draw() {
        ctx.save();
        ctx.globalAlpha = this.life;
        ctx.fillStyle = this.color;
        ctx.shadowBlur = 10;
        ctx.shadowColor = this.color;
        ctx.beginPath();
        ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
        ctx.fill();
        ctx.restore();
    }
}

function fireworks() {
    if (!canvas) return;
    const centerX = window.innerWidth / 2;
    const centerY = window.innerHeight / 2;
    for (let i = 0; i < 80; i++) {
        particles.push(new Particle(
            centerX + (Math.random() * 200 - 100),
            centerY + (Math.random() * 200 - 100)
        ));
    }
    if (!particlesAnimRunning) {
        particlesAnimRunning = true;
        requestAnimationFrame(animateParticles);
    }
}

function animateParticles() {
    if (!ctx) {
        particlesAnimRunning = false;
        return;
    }
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    for (let i = 0; i < particles.length; i++) {
        particles[i].update();
        particles[i].draw();
        if (particles[i].life <= 0) {
            particles.splice(i, 1);
            i--;
        }
    }
    if (particles.length > 0) {
        requestAnimationFrame(animateParticles);
    } else {
        particlesAnimRunning = false;
    }
}
