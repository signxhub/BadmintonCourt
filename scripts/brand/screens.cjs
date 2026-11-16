/**
 * Captures the app screens used on the product site (public/brand/screens/*.jpg).
 *
 *   php artisan serve --port=8000      # a club with demo data and a live match
 *   CLUB=/demo MEMBER=01812000008 MEMBER_PIN=5831 ADMIN=01901234567 ADMIN_PIN=334455 node scripts/brand/screens.cjs
 *
 * Phone screens are 390 × 797 (iPhone width, area under the status bar – see
 * docs/BRAND.md), the TV screen is 1280 × 720.
 */
const { chromium, devices } = require('playwright');
const path = require('path');
const { captureHeight, SCREEN_W } = require('./phone-mockup.cjs');

const OUT = path.resolve(__dirname, '../../public/brand/screens');
const BASE = (process.env.APP_URL || 'http://localhost:8000') + (process.env.CLUB || '');

// Marketing shots never show the demo club's "nothing is saved" banner.
const clean = (p) => p.evaluate(() => document.getElementById('demo-banner')?.remove());

async function login(ctx, phone, pin) {
  const p = await ctx.newPage();
  await p.goto(BASE + '/login');
  await p.fill('#phone', phone);
  await p.keyboard.press('Enter');
  await p.waitForTimeout(700);
  await p.keyboard.type(pin);
  await p.waitForTimeout(1600);
  return p;
}

(async () => {
  require('fs').mkdirSync(OUT, { recursive: true });
  const b = await chromium.launch();
  // 2× is plenty for the site (phones show ~230 px wide); keeps the files small.
  const phone = { ...devices['iPhone 13'], deviceScaleFactor: 2, viewport: { width: SCREEN_W, height: captureHeight() } };

  const member = await login(await b.newContext(phone), process.env.MEMBER || '01811000008', process.env.MEMBER_PIN || '5831');
  await member.goto(BASE + '/home'); await member.waitForTimeout(1800); await clean(member);
  await member.screenshot({ path: OUT + '/home.jpg', type: 'jpeg', quality: 76 });

  const admin = await login(await b.newContext(phone), process.env.ADMIN || '01711000001', process.env.ADMIN_PIN || '482915');
  await admin.goto(BASE + '/admin/console'); await admin.waitForTimeout(1800); await clean(admin);
  await admin.evaluate(() => {
    const el = document.querySelector('[wire\\:key^="live-"]');
    const head = document.querySelector('header')?.getBoundingClientRect().height ?? 0;
    if (el) window.scrollTo(0, el.getBoundingClientRect().top + window.scrollY - head - 10);
  });
  await admin.waitForTimeout(600);
  await admin.screenshot({ path: OUT + '/console.jpg', type: 'jpeg', quality: 76 });

  const tv = await (await b.newContext({ viewport: { width: 1280, height: 720 }, deviceScaleFactor: 1 })).newPage();
  await tv.goto(BASE + '/tv'); await tv.waitForTimeout(2500);
  await tv.screenshot({ path: OUT + '/tv.jpg', type: 'jpeg', quality: 80 });

  await b.close();
  console.log('screens written to public/brand/screens');
})();
