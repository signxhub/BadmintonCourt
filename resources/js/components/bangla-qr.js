import jsQR from 'jsqr';
import qrcode from 'qrcode-generator';

/** Reads the QR text out of an uploaded image entirely in the browser. */
export function qrReader({ method = 'saveBanglaQr', errorText = '' } = {}) {
    return {
        busy: false,
        error: '',
        async read(e) {
            const file = e.target.files?.[0];
            if (!file) return;
            this.busy = true;
            this.error = '';
            try {
                const bitmap = await createImageBitmap(file);
                // Try the full image, then a downscaled copy (huge photos can hide the code).
                let text = null;
                for (const max of [0, 1200, 800]) {
                    const scale = max && Math.max(bitmap.width, bitmap.height) > max ? max / Math.max(bitmap.width, bitmap.height) : 1;
                    if (max && scale === 1) continue;
                    const c = document.createElement('canvas');
                    c.width = Math.round(bitmap.width * scale);
                    c.height = Math.round(bitmap.height * scale);
                    const ctx = c.getContext('2d', { willReadFrequently: true });
                    ctx.fillStyle = '#fff';
                    ctx.fillRect(0, 0, c.width, c.height);
                    ctx.drawImage(bitmap, 0, 0, c.width, c.height);
                    const found = jsQR(ctx.getImageData(0, 0, c.width, c.height).data, c.width, c.height);
                    if (found?.data) { text = found.data; break; }
                }
                if (!text) throw new Error();
                await this.$wire[method](text);
            } catch {
                this.error = errorText;
            } finally {
                this.busy = false;
                e.target.value = '';
            }
        },
    };
}

/** Draws a QR for `text` (reactive) and offers it as a downloadable image. */
export function qrImage({ fileName = 'bangla-qr.gif' } = {}) {
    return {
        svg: '',
        href: '',
        fileName,
        draw(text) {
            if (!text) { this.svg = ''; this.href = ''; return; }
            const qr = qrcode(0, 'M');
            qr.addData(text);
            qr.make();
            this.svg = qr.createSvgTag({ cellSize: 6, margin: 3, scalable: true });
            this.href = qr.createDataURL(8, 16);
        },
    };
}
