function getDominantColor(imageElement, callback) {
    // Si la imagen no está cargada, esperar
    if (!imageElement.complete) {
        imageElement.onload = () => getDominantColor(imageElement, callback);
        return;
    }

    try {
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d', { willReadFrequently: true });

        // Reducir tamaño masivo para rendimiento
        const width = canvas.width = 50;
        const height = canvas.height = 50;

        ctx.drawImage(imageElement, 0, 0, width, height);

        const imageData = ctx.getImageData(0, 0, width, height);
        const data = imageData.data;

        let r = 0, g = 0, b = 0, count = 0;

        // Saltar pixeles para rendimiento (leer de 4 en 4)
        for (let i = 0; i < data.length; i += 16) {
            // Solo contar pixeles semi-opacos
            if (data[i + 3] > 120) {
                r += data[i];
                g += data[i + 1];
                b += data[i + 2];
                count++;
            }
        }

        if (count > 0) {
            r = Math.floor(r / count);
            g = Math.floor(g / count);
            b = Math.floor(b / count);
            const hexColor = "#" + ((1 << 24) + (r << 16) + (g << 8) + b).toString(16).slice(1);
            callback(hexColor);
        } else {
            callback('#d4af37'); // Default dorado si la foto es muy transparente
        }
    } catch (e) {
        console.warn("Smart Aura bloqueado por CORS o Error de Carga", e);
        callback('#d4af37');
    }
}
