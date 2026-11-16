/**
 * Renders the Facebook marketing video (4:5, 1080 × 1350, 30 fps) from index.html.
 *
 *   python3 scripts/brand/fb-video/audio.py            # effects + music (+ your voice, see voiceover.md) → build/audio.wav
 *   node scripts/brand/fb-video/render.cjs             # frames + audio → marketing/chapde-fb-4x5.mp4
 *   node scripts/brand/fb-video/render.cjs --still 5.8 # one frame (seconds) → build/still-5.8.png
 *
 * Needs playwright and ffmpeg. Icons come from the Lucide set the app already ships
 * (composer's blade-lucide-icons); set LUCIDE_DIR to any folder of Lucide SVGs otherwise.
 * Everything is inlined into the page, so nothing is fetched while rendering.
 */
const { chromium } = require('playwright');
const { spawn } = require('child_process');
const fs = require('fs');
const path = require('path');
const { phone } = require('../phone-mockup.cjs');

const ROOT = path.resolve(__dirname, '../../..');
const BUILD = path.join(__dirname, 'build');
const OUT = path.join(ROOT, 'marketing/chapde-fb-4x5.mp4');
const FPS = 30, W = 1080, H = 1350;

const lucideDir = [process.env.LUCIDE_DIR, path.join(ROOT, 'vendor/mallardduck/blade-lucide-icons/resources/svg/icons'), path.join(ROOT, 'node_modules/lucide-static/icons')]
  .find((d) => d && fs.existsSync(d));
const mime = { '.svg': 'image/svg+xml', '.jpg': 'image/jpeg', '.png': 'image/png' };
const dataUri = (file, type) => `data:${type};base64,${fs.readFileSync(file).toString('base64')}`;

// Shuttle icon and the logo paths are the app's own Blade components.
const blade = (f) => fs.readFileSync(path.join(ROOT, 'resources/views/components', f), 'utf8');
const shuttle = () => `<svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${blade('icon/shuttle.blade.php').match(/<path[\s\S]*\/>/)[0]}</svg>`;
const logo = () => `<svg viewBox="134.96 -232.64 336.2 100.58">${blade('logo-animated.blade.php').match(/<g class="cl-word">[\s\S]*<\/g>\s*(?=<\/svg>)/)[0]}</svg>`;

function icon(name) {
  if (name === 'shuttle') return shuttle();
  if (!lucideDir) throw new Error('Lucide icons not found – run composer install or set LUCIDE_DIR');
  const svg = fs.readFileSync(path.join(lucideDir, name + '.svg'), 'utf8');
  return `<svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${svg.replace(/<!--[\s\S]*?-->/g, '').replace(/<\/?svg[^>]*>/g, '')}</svg>`;
}

function build() {
  return fs.readFileSync(path.join(__dirname, 'index.html'), 'utf8')
    .replace(/\{\{font:([\w-]+)\}\}/g, (_, f) => dataUri(path.join(ROOT, 'resources/fonts', f + '.ttf'), 'font/ttf'))
    .replace(/\{\{img:([^}]+)\}\}/g, (_, f) => dataUri(path.join(ROOT, f), mime[path.extname(f)]))
    .replace(/\{\{i:([\w-]+)\}\}/g, (_, n) => icon(n))
    .replace(/\{\{phone:(\w+):(\d+)\}\}/g, (_, s, w) => phone(path.join(ROOT, `public/brand/screens/${s}.jpg`), { width: +w, style: 'left:0;top:0' }))
    .replace('{{logo}}', logo());
}

(async () => {
  fs.mkdirSync(BUILD, { recursive: true });
  fs.mkdirSync(path.dirname(OUT), { recursive: true });
  const browser = await chromium.launch();
  const page = await browser.newPage({ viewport: { width: W, height: H }, deviceScaleFactor: 1 });
  await page.setContent(build(), { waitUntil: 'load' });
  await page.evaluate(() => document.fonts.ready);
  const duration = await page.evaluate(() => window.DURATION);

  const still = process.argv.indexOf('--still');
  if (still > -1) {
    for (const t of process.argv.slice(still + 1)) {
      await page.evaluate((ms) => window.seek(ms), +t * 1000);
      await page.screenshot({ path: path.join(BUILD, `still-${t}.png`) });
    }
    await browser.close();
    return;
  }

  const audio = path.join(BUILD, 'audio.wav');
  const hasAudio = fs.existsSync(audio);
  if (!hasAudio) console.warn('build/audio.wav not found – rendering a silent video (run audio.py first)');
  const ff = spawn('ffmpeg', ['-y', '-loglevel', 'error', '-f', 'image2pipe', '-framerate', String(FPS), '-c:v', 'png', '-i', '-',
    ...(hasAudio ? ['-i', audio, '-c:a', 'aac', '-b:a', '192k', '-ar', '48000'] : []),
    '-c:v', 'libx264', '-preset', 'slow', '-crf', '17', '-pix_fmt', 'yuv420p', '-r', String(FPS),
    '-t', String(duration), '-movflags', '+faststart', OUT], { stdio: ['pipe', 'inherit', 'inherit'] });
  const done = new Promise((ok, fail) => ff.on('close', (c) => (c === 0 ? ok() : fail(new Error('ffmpeg exit ' + c)))));

  const frames = Math.round(duration * FPS);
  for (let f = 0; f < frames; f++) {
    await page.evaluate((ms) => window.seek(ms), (f * 1000) / FPS);
    const png = await page.screenshot({ type: 'png' });
    if (!ff.stdin.write(png)) await new Promise((r) => ff.stdin.once('drain', r));
    if (f % 90 === 0) console.log(`frame ${f}/${frames}`);
  }
  ff.stdin.end();
  await done;
  await browser.close();
  console.log('written', path.relative(ROOT, OUT));
})();
