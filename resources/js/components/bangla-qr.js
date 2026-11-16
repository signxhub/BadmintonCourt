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
                // The reader is big: load it only when someone actually uploads a QR.
                const { default: jsQR } = await import('jsqr');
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

/**
 * Draws a QR for `text` (reactive) as a PNG the payer can keep:
 * - long-press the image on iPhone → "Add to Photos";
 * - the save button uses the share sheet where it can (iPhone/iPad, also the
 *   home-screen app, where downloads do nothing) → "Save Image" puts it in Photos;
 *   elsewhere (Android/desktop) it downloads the PNG, which shows up in the gallery.
 */
export function qrImage({ fileName = 'bangla-qr.png', caption = '', sub = '' } = {}) {
    return {
        svg: '',
        png: '',
        file: null,
        fileName,
        draw(text) {
            this.svg = '';
            this.png = '';
            this.file = null;
            if (!text) return;
            const qr = qrcode(0, 'M');
            qr.addData(text);
            qr.make();
            this.svg = qr.createSvgTag({ cellSize: 6, margin: 3, scalable: true });

            // A tidy card: white background, the QR, then the amount underneath.
            const n = qr.getModuleCount();
            const cell = Math.max(8, Math.floor(640 / n));
            const pad = 48;
            const size = n * cell + pad * 2;
            const footer = caption ? 150 : 0;
            const c = document.createElement('canvas');
            c.width = size;
            c.height = size + footer;
            const ctx = c.getContext('2d');
            ctx.fillStyle = '#fff';
            ctx.fillRect(0, 0, c.width, c.height);
            ctx.fillStyle = '#000';
            for (let r = 0; r < n; r++) for (let k = 0; k < n; k++) if (qr.isDark(r, k)) ctx.fillRect(pad + k * cell, pad + r * cell, cell, cell);
            if (caption) {
                ctx.textAlign = 'center';
                ctx.font = `700 64px "Hind Siliguri", system-ui, sans-serif`;
                ctx.fillText(caption, size / 2, size + 60);
                if (sub) {
                    ctx.fillStyle = '#555';
                    ctx.font = `500 30px "Hind Siliguri", system-ui, sans-serif`;
                    ctx.fillText(sub, size / 2, size + 110);
                }
            }
            this.png = c.toDataURL('image/png');
            // Prepared ahead so the tap can open the share sheet straight away (iOS needs the user gesture).
            c.toBlob((blob) => { if (blob) this.file = new File([blob], this.fileName, { type: 'image/png' }); }, 'image/png');
        },
        async save() {
            const files = this.file ? [this.file] : [];
            if (files.length && navigator.canShare?.({ files })) {
                try {
                    await navigator.share({ files });
                    return;
                } catch (e) {
                    if (e?.name === 'AbortError') return;
                }
            }
            const a = document.createElement('a');
            a.href = this.png;
            a.download = this.fileName;
            document.body.appendChild(a);
            a.click();
            a.remove();
        },
    };
}
