/**
 * Builds public/brand/og.jpg (1200×630) – the link-preview image.
 *
 *   php artisan serve --port=8000      # with demo data (DemoSeeder) and a live match
 *   node scripts/brand/og-image.cjs
 *
 * Left: the full logo (shuttle mark + wordmark), the headline and small
 * feature chips with Lucide icons. Right: two phone mockups of the real app
 * (member home + court console) in the house mockup style (phone-mockup.cjs).
 */
const { chromium, devices } = require('playwright');
const fs = require('fs');
const path = require('path');
const { phone, captureHeight, SCREEN_W } = require('./phone-mockup.cjs');

const R = path.resolve(__dirname, '../..') + '/';
const BASE = process.env.APP_URL || 'http://localhost:8000';
// OG_SITE="<name>" builds an image with the plain icon + that name (public/brand/og-site.jpg) instead of the ChapDe lockup.
const SITE = process.env.OG_SITE || '';
const OUT_FILE = SITE ? 'public/brand/og-site.jpg' : 'public/brand/og.jpg';
const CLUB = process.env.CLUB || '';
const TMP = fs.mkdtempSync(path.join(require('os').tmpdir(), 'chapde-og-'));
const b64 = (f) => fs.readFileSync(f).toString('base64');
const icon = (n, size = 18) => fs.readFileSync(R + 'vendor/mallardduck/blade-lucide-icons/resources/svg/icons/' + n + '.svg', 'utf8')
  .replace('<svg', `<svg width="${size}" height="${size}" style="flex-shrink:0"`);

async function shot(browser, phoneNo, pin, url, file, prep) {
  const ctx = await browser.newContext({ ...devices['iPhone 13'], viewport: { width: SCREEN_W, height: captureHeight() } });
  const p = await ctx.newPage();
  await p.goto(BASE + CLUB + '/login');
  await p.fill('#phone', phoneNo);
  await p.keyboard.press('Enter');
  await p.waitForTimeout(700);
  await p.keyboard.type(pin);
  await p.waitForTimeout(1500);
  await p.goto(BASE + CLUB + url);
  await p.waitForTimeout(1800);
  await p.evaluate(() => document.getElementById('demo-banner')?.remove()); // never in marketing shots
  if (prep) await prep(p);
  await p.screenshot({ path: path.join(TMP, file) });
  await ctx.close();
  return path.join(TMP, file);
}

(async () => {
  const browser = await chromium.launch();
  const home = await shot(browser, process.env.OG_MEMBER || '01811000008', process.env.OG_MEMBER_PIN || '5831', '/home', 'home.png');
  const console_ = await shot(browser, process.env.OG_ADMIN || '01711000001', process.env.OG_ADMIN_PIN || '482915', '/admin/console', 'console.png', async (p) => {
    // Start the frame at the live scoring card.
    await p.evaluate(() => {
      const el = document.querySelector('[wire\\:key^="live-"]');
      const head = document.querySelector('header')?.getBoundingClientRect().height ?? 0; // sticky app bar
      if (el) window.scrollTo(0, el.getBoundingClientRect().top + window.scrollY - head - 10);
    });
    await p.waitForTimeout(600);
  });

  const features = [
    ['list-ordered', 'অটো কিউ ও ম্যাচ'], ['tv', 'লাইভ স্কোর ও টিভি মোড'], ['target', 'সার্ভিস ট্র্যাকিং'],
    ['wallet', 'ওয়ালেট ও বাংলা QR'], ['trophy', 'রেটিং ও টুর্নামেন্ট'], ['chart-column', 'হিসাব ও রিপোর্ট'],
  ];
  const page = await browser.newPage({ viewport: { width: 1200, height: 630 } });
  await page.setContent(`<html><head><style>
    @font-face { font-family: H; src: url(data:font/ttf;base64,${b64(R + 'resources/fonts/HindSiliguri-Bold.ttf')}); font-weight: 700; }
    @font-face { font-family: H; src: url(data:font/ttf;base64,${b64(R + 'resources/fonts/HindSiliguri-SemiBold.ttf')}); font-weight: 600; }
    body { margin: 0; width: 1200px; height: 630px; background: #000; color: #fff; font-family: H; overflow: hidden; position: relative; }
    .glow { position: absolute; border-radius: 9999px; background: #FFD300; filter: blur(120px); }
  </style></head><body>
    <div class="glow" style="width:560px;height:560px;left:-260px;top:-300px;opacity:.24"></div>
    <div class="glow" style="width:620px;height:620px;right:-120px;top:20px;opacity:.28"></div>
    <div style="position:absolute;left:64px;top:0;bottom:10px;width:580px;display:flex;flex-direction:column;justify-content:center">
      ${SITE
        ? `<div style="display:flex;align-items:center;gap:18px"><img src="data:image/svg+xml;base64,${b64(R + 'public/brand/icon.svg')}" style="height:84px;border-radius:22px"><div><div style="font-size:52px;font-weight:700;line-height:1">${SITE}</div><div style="font-size:17px;font-weight:600;letter-spacing:.2em;color:rgba(255,255,255,.55);margin-top:8px">BADMINTON COURT MANAGER</div></div></div>`
        : `<img src="data:image/svg+xml;base64,${b64(R + 'public/brand/logo-on-dark.svg')}" style="height:86px;align-self:flex-start">`}
      <div style="font-size:40px;font-weight:700;margin-top:26px;line-height:1.25">এলাকার ব্যাডমিন্টন কোর্ট<br>এখন ম্যানেজ হবে <span style="color:#FFD300">এক অ্যাপে!</span></div>
      <div style="display:grid;grid-template-columns:repeat(2,max-content);gap:9px 10px;margin-top:26px">
        ${features.map(([i, t]) => `<span style="display:inline-flex;align-items:center;gap:7px;font-size:17px;font-weight:600;padding:5px 13px 5px 10px;border-radius:999px;background:rgba(255,211,0,.13);color:#FFD300;border:1.5px solid rgba(255,211,0,.38)">${icon(i, 17)}${t}</span>`).join('')}
      </div>
    </div>
    ${phone(home, { style: 'left:668px;top:52px;transform:rotate(-4deg)', width: 266 })}
    ${phone(console_, { style: 'left:912px;top:26px;transform:rotate(4deg)', width: 266 })}
    <div style="position:absolute;left:0;right:0;bottom:0;height:10px;background:#FFD300"></div>
  </body></html>`);
  await page.waitForTimeout(500);
  await page.screenshot({ path: R + OUT_FILE, type: 'jpeg', quality: 86 });
  await browser.close();
  fs.rmSync(TMP, { recursive: true, force: true });
  console.log(OUT_FILE + ' written');
})();
