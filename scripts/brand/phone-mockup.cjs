/**
 * ChapDe phone mockup – the house style for every app mockup (OG image,
 * social posts, store listings). See docs/BRAND.md → "Phone mockups".
 *
 *   phone(screenshotPath, { style, width })  → HTML string
 *
 * The frame: rounded black bezel, a Dynamic Island in the middle of a white
 * status bar with the time on the left and signal + battery on the right,
 * and the app screenshot starting *below* the status bar (never under it).
 */
const fs = require('fs');

const b64 = (f) => fs.readFileSync(f).toString('base64');

// Screen proportions of an iPhone 13–16 (390×844 pt). The status bar is 47 pt.
const SCREEN_W = 390;
const SCREEN_H = 844;
const STATUS_H = 47;

/** Height in CSS px to capture the app at (390 wide) so it fills the area under the status bar. */
const captureHeight = () => SCREEN_H - STATUS_H;

const signal = `<svg viewBox="0 0 18 12" width="17" height="11"><rect x="0" y="8" width="3" height="4" rx="1"/><rect x="5" y="5.5" width="3" height="6.5" rx="1"/><rect x="10" y="3" width="3" height="9" rx="1"/><rect x="15" y="0" width="3" height="12" rx="1"/></svg>`;
const wifi = `<svg viewBox="0 0 16 12" width="15" height="11"><path d="M8 11.5 5.6 9a3.4 3.4 0 0 1 4.8 0z"/><path d="M3.4 6.8a6.6 6.6 0 0 1 9.2 0l-1.5 1.5a4.4 4.4 0 0 0-6.2 0z"/><path d="M1.2 4.6a9.7 9.7 0 0 1 13.6 0l-1.5 1.5a7.6 7.6 0 0 0-10.6 0z" /></svg>`;
const battery = `<svg viewBox="0 0 27 13" width="25" height="12"><rect x=".5" y=".5" width="22" height="12" rx="3.5" fill="none" stroke="currentColor" stroke-opacity=".4"/><rect x="2" y="2" width="16" height="9" rx="2"/><path d="M24 4.5v4c.8-.3 1.5-1 1.5-2s-.7-1.7-1.5-2z" fill-opacity=".45"/></svg>`;

/**
 * @param {string} shot   PNG captured at 390 × captureHeight() (device scale 2 or 3)
 * @param {object} o      { style: extra CSS for positioning, width: outer width in px, time: '9:41' }
 */
function phone(shot, o = {}) {
  const width = o.width ?? 270;
  const bezel = Math.round(width * 0.037);
  const inner = width - bezel * 2;
  const k = inner / SCREEN_W;                       // points → px
  const innerH = Math.round(SCREEN_H * k);
  const status = Math.round(STATUS_H * k);
  const island = { w: Math.round(124 * k), h: Math.round(36 * k), top: Math.round(11 * k) };
  const font = Math.max(9, Math.round(15 * k));
  return `
  <div style="position:absolute;${o.style ?? ''};width:${width}px;height:${innerH + bezel * 2}px;border-radius:${Math.round(width * 0.165)}px;
              background:#121212;padding:${bezel}px;box-sizing:border-box;
              box-shadow:0 30px 70px -18px rgba(0,0,0,.95),0 0 0 2px #2c2c2c,0 0 50px -12px rgba(255,211,0,.45)">
    <div style="position:relative;width:${inner}px;height:${innerH}px;border-radius:${Math.round(width * 0.13)}px;overflow:hidden;background:#fff">
      <div style="height:${status}px;display:flex;align-items:center;justify-content:space-between;padding:0 ${Math.round(26 * k)}px 0 ${Math.round(32 * k)}px;
                  color:#000;fill:#000;font:600 ${font}px -apple-system,'SF Pro Text','Helvetica Neue',sans-serif;letter-spacing:-.2px">
        <span>${o.time ?? '9:41'}</span>
        <span style="display:flex;align-items:center;gap:${Math.round(5 * k)}px;transform:scale(${(k * 1.05).toFixed(2)});transform-origin:right center">${signal}${wifi}${battery}</span>
      </div>
      <div style="position:absolute;top:${island.top}px;left:50%;transform:translateX(-50%);width:${island.w}px;height:${island.h}px;border-radius:999px;background:#000"></div>
      <img src="data:image/png;base64,${b64(shot)}" style="display:block;width:${inner}px;height:${innerH - status}px;object-fit:cover;object-position:top">
    </div>
  </div>`;
}

module.exports = { phone, captureHeight, SCREEN_W };
