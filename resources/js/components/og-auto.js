// Draws a club's link-preview image (1200×630) with its own name and logo and
// uploads it. Runs in the browser because the canvas shapes Bangla text
// properly (the server's image library can't join conjuncts).
const W = 1200
const H = 630
const Y = '#FFD300'

function rr(ctx, x, y, w, h, r) {
    ctx.beginPath()
    ctx.moveTo(x + r, y)
    ctx.arcTo(x + w, y, x + w, y + h, r)
    ctx.arcTo(x + w, y + h, x, y + h, r)
    ctx.arcTo(x, y + h, x, y, r)
    ctx.arcTo(x, y, x + w, y, r)
    ctx.closePath()
}

function load(src) {
    return new Promise((resolve, reject) => {
        let img = new Image()
        img.width = 512
        img.height = 512
        img.onload = () => resolve(img)
        img.onerror = reject
        img.src = src
    })
}

// Biggest font (≤ max) at which the name fits in two lines of `width`.
function fitName(ctx, name, width, max, min) {
    for (let size = max; size >= min; size -= 2) {
        ctx.font = `700 ${size}px "Hind Siliguri"`
        if (ctx.measureText(name).width <= width) return { size, lines: [name] }
        let words = name.split(/\s+/)
        for (let i = words.length - 1; i > 0; i--) {
            let a = words.slice(0, i).join(' ')
            let b = words.slice(i).join(' ')
            if (ctx.measureText(a).width <= width && ctx.measureText(b).width <= width) return { size, lines: [a, b] }
        }
    }
    return { size: min, lines: [name] }
}

function glow(ctx, x, y, r, a) {
    let g = ctx.createRadialGradient(x, y, 0, x, y, r)
    g.addColorStop(0, `rgba(255,211,0,${a})`)
    g.addColorStop(1, 'rgba(255,211,0,0)')
    ctx.fillStyle = g
    ctx.fillRect(0, 0, W, H)
}

export async function drawClubOg({ name, tagline, logo, site, chips, live }) {
    await Promise.all(['700 80px "Hind Siliguri"', '600 24px "Hind Siliguri"', '500 20px "Hind Siliguri"']
        .map((f) => document.fonts.load(f, name + tagline)))
    let c = document.createElement('canvas')
    c.width = W
    c.height = H
    let ctx = c.getContext('2d')

    // Background: black, two soft yellow glows, a faint dot grid.
    ctx.fillStyle = '#050505'
    ctx.fillRect(0, 0, W, H)
    glow(ctx, 1080, 80, 520, 0.26)
    glow(ctx, -40, 640, 420, 0.16)
    ctx.fillStyle = 'rgba(255,255,255,.05)'
    for (let x = 18; x < W; x += 28) for (let y = 18; y < H; y += 28) ctx.fillRect(x, y, 2, 2)

    // Logo tile.
    let img = await load(logo)
    ctx.save()
    rr(ctx, 70, 82, 128, 128, 34)
    ctx.fillStyle = Y
    ctx.fill()
    ctx.clip()
    ctx.drawImage(img, 70, 82, 128, 128)
    ctx.restore()

    // Club name (up to two lines) and tagline.
    ctx.fillStyle = '#fff'
    ctx.textBaseline = 'alphabetic'
    let fit = fitName(ctx, name, 600, 84, 48)
    ctx.font = `700 ${fit.size}px "Hind Siliguri"`
    let y = 230 + fit.size
    fit.lines.forEach((line, i) => ctx.fillText(line, 70, y + i * fit.size * 1.12))
    y += (fit.lines.length - 1) * fit.size * 1.12 + 52
    ctx.font = '600 28px "Hind Siliguri"'
    ctx.fillStyle = Y
    ctx.fillText(tagline, 70, y)

    // Feature chips.
    ctx.font = '600 21px "Hind Siliguri"'
    let x = 70
    y += 38
    chips.forEach((t) => {
        let w = ctx.measureText(t).width + 36
        rr(ctx, x, y, w, 44, 22)
        ctx.fillStyle = 'rgba(255,211,0,.12)'
        ctx.fill()
        ctx.strokeStyle = 'rgba(255,211,0,.4)'
        ctx.lineWidth = 1.5
        ctx.stroke()
        ctx.fillStyle = Y
        ctx.fillText(t, x + 18, y + 29)
        x += w + 12
    })

    // Right: a live scoreboard card.
    let cx = 760
    let cy = 112
    let cw = 370
    ctx.save()
    ctx.shadowColor = 'rgba(0,0,0,.6)'
    ctx.shadowBlur = 50
    ctx.shadowOffsetY = 20
    rr(ctx, cx, cy, cw, 400, 36)
    ctx.fillStyle = '#141414'
    ctx.fill()
    ctx.restore()
    rr(ctx, cx, cy, cw, 400, 36)
    ctx.strokeStyle = 'rgba(255,255,255,.08)'
    ctx.stroke()
    ctx.fillStyle = '#22c55e'
    ctx.beginPath()
    ctx.arc(cx + 38, cy + 46, 7, 0, Math.PI * 2)
    ctx.fill()
    ctx.font = '600 22px "Hind Siliguri"'
    ctx.fillStyle = 'rgba(255,255,255,.75)'
    ctx.fillText(live.title, cx + 56, cy + 54)
    live.teams.forEach(([team, score], i) => {
        let ty = cy + 90 + i * 140
        let lead = i === 0
        rr(ctx, cx + 22, ty, cw - 44, 124, 26)
        ctx.fillStyle = lead ? Y : 'rgba(255,255,255,.07)'
        ctx.fill()
        ctx.fillStyle = lead ? '#000' : '#fff'
        ctx.font = '600 24px "Hind Siliguri"'
        ctx.fillText(team, cx + 50, ty + 72)
        ctx.font = '700 84px "Hind Siliguri"'
        ctx.textAlign = 'right'
        ctx.fillText(score, cx + cw - 50, ty + 98)
        ctx.textAlign = 'left'
    })
    ctx.font = '500 20px "Hind Siliguri"'
    ctx.fillStyle = 'rgba(255,255,255,.5)'
    ctx.fillText(live.serving, cx + 30, cy + 376)

    // Footer: the club's address and a yellow base line.
    ctx.font = '500 22px "Hind Siliguri"'
    ctx.fillStyle = 'rgba(255,255,255,.45)'
    ctx.fillText(site, 70, 572)
    ctx.fillStyle = Y
    ctx.fillRect(0, H - 10, W, 10)

    return new Promise((resolve) => c.toBlob(resolve, 'image/jpeg', 0.88))
}

// Alpine: <div x-data="ogAuto({...})"> – draws once, uploads, done.
export default (cfg) => ({
    async init() {
        try {
            let blob = await drawClubOg(cfg)
            let body = new FormData()
            body.append('image', blob, 'og.jpg')
            body.append('sig', cfg.sig)
            await fetch(cfg.upload, { method: 'POST', body, headers: { 'X-CSRF-TOKEN': cfg.csrf, Accept: 'application/json' }, credentials: 'same-origin' })
        } catch (e) {
            console.warn('og image', e)
        }
    },
})
