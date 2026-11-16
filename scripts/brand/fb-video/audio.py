"""
Soundtrack for the Facebook video: Bangla voiceover + sound effects + background music.

    python3 scripts/brand/fb-video/audio.py        →  build/audio.wav  (44.1 kHz stereo)

Music and effects are synthesised here (numpy only), so there is nothing to license.
The voiceover is optional: put your recorded lines in voice/vo1.wav … vo8.wav (script and
times in voiceover.md) and they are mixed in. Times below follow the timeline in index.html.
"""
import os, numpy as np, soundfile as sf

HERE = os.path.dirname(os.path.abspath(__file__))
SR, DUR = 44100, 29.5
N = int(SR * DUR)
rng = np.random.default_rng(7)
mix = {k: np.zeros((N, 2), np.float32) for k in ('music', 'fx', 'voice')}

CUTS = [3.5, 7, 11, 15, 18.5, 22, 25]                     # scene changes (wipes)
# Voiceover slots: (start, latest end). Record your own lines as voice/vo1.wav … vo8.wav
# (see voiceover.md); without them the video gets music and effects only.
VOICE = [(0.3, 3.2), (3.6, 6.9), (7.4, 10.8), (11.4, 14.8), (15.4, 18.3), (18.9, 21.8), (22.4, 25.0), (25.4, 29.0)]

def t_(d): return np.arange(int(SR * d)) / SR
def put(bus, x, at, gain=1.0, pan=0.0):
    i = int(at * SR)
    if i >= N: return
    x = x[: N - i] * gain
    mix[bus][i:i + len(x), 0] += x * min(1, 1 - pan)
    mix[bus][i:i + len(x), 1] += x * min(1, 1 + pan)
def band(x, lo, hi):                                       # FFT band-pass with soft edges
    f = np.fft.rfftfreq(len(x), 1 / SR); X = np.fft.rfft(x)
    m = 1 / (1 + (lo / np.maximum(f, 1)) ** 6) / (1 + (f / hi) ** 6)
    return np.fft.irfft(X * m, len(x)).astype(np.float32)
def noise(d): return rng.standard_normal(int(SR * d)).astype(np.float32)
def hz(n): return 440 * 2 ** ((n - 69) / 12)

# ── Instruments ───────────────────────────────────────────────────────────
def kick():
    t = t_(.32); f = 48 + 110 * np.exp(-t * 34)
    return np.sin(2 * np.pi * np.cumsum(f) / SR) * np.exp(-t * 11) + .25 * band(noise(.32), 2000, 6000) * np.exp(-t * 220)
def hat(d=.06): return band(noise(d), 7000, 15000) * np.exp(-t_(d) * 70)
def clap():
    t = t_(.22); e = sum(np.exp(-np.maximum(t - o, 0) * 55) * (t >= o) for o in (0, .011, .023))
    return band(noise(.22), 900, 3800) * e * .5
def bass(n, d=.22):
    t = t_(d); return np.tanh(2.2 * np.sin(2 * np.pi * hz(n) * t)) * np.minimum(1, t * 300) * np.exp(-t * 7)
def pluck(n, d=.5):
    t = t_(d); f = hz(n)
    return sum(np.sin(2 * np.pi * f * k * t) / k for k in (1, 2, 3, 4)) * np.exp(-t * 9) * np.minimum(1, t * 400) * .3
def bell(n, d=.9):
    t = t_(d); f = hz(n)
    return (np.sin(2 * np.pi * f * t + 1.6 * np.exp(-t * 6) * np.sin(2 * np.pi * f * 3.01 * t)) * np.exp(-t * 5)) * np.minimum(1, t * 500)
def pad(notes, d):
    t = t_(d); e = np.minimum(1, t / .6) * np.minimum(1, (d - t) / .6)
    return sum(np.sin(2 * np.pi * hz(n) * t * (1 + .002 * j)) for j, n in enumerate(notes)) * e / len(notes)

# ── Sound effects ─────────────────────────────────────────────────────────
def whoosh(d=.75):
    t = t_(d); e = np.sin(np.pi * t / d) ** 2; n = noise(d)
    lo, mid, hi = band(n, 250, 900), band(n, 900, 3000), band(n, 3000, 9000)
    p = t / d
    return (lo * (1 - p) ** 2 + mid * 2 * p * (1 - p) + hi * p ** 2) * e * 1.6
def pop(n=84):
    t = t_(.12); f = hz(n) * (1 + .5 * np.exp(-t * 60))
    return np.sin(2 * np.pi * np.cumsum(f) / SR) * np.exp(-t * 42)
def click(): return band(noise(.03), 2500, 9000) * np.exp(-t_(.03) * 160)
def tick(): return np.sin(2 * np.pi * 2400 * t_(.025)) * np.exp(-t_(.025) * 150)
def ding(n=91): return bell(n, 1.1) + .5 * bell(n + 7, 1.1)
def swish():
    d = .4; t = t_(d); return band(noise(d), 1800, 8000) * np.sin(np.pi * t / d) ** 3
def thump():
    t = t_(.25); return np.sin(2 * np.pi * (70 + 60 * np.exp(-t * 30)) * t) * np.exp(-t * 16)

# ── Music: 120 BPM, so every scene change lands on a beat ─────────────────
BEAT = .5
CHORDS = [(48, [60, 64, 67]), (43, [59, 62, 67]), (45, [60, 64, 69]), (41, [60, 65, 69])]   # C  G  Am  F
MELODY = [76, 79, 84, 79, 76, 79, 81, 79]

# Intro (0 – 3.5): a held question, ticking up to the drop
put('music', pad([57, 60, 64, 67], 3.6), 0, .16)
for i in range(7):
    put('music', hat(), i * BEAT, .10 + .03 * i)
    if i >= 4: put('music', hat(.03), i * BEAT + .25, .12)
for i, o in enumerate((3.0, 3.125, 3.25, 3.375)): put('music', clap(), o, .25 + .1 * i)
# Groove (3.5 – 28.5)
bar = 0; s = 3.5
while s < 28.4:
    root, chord = CHORDS[bar % 4]
    breakdown = 22 <= s < 25                                # the price scene breathes
    put('music', pad([n + 12 for n in chord], 2.1), s, .07)
    for b in range(4):
        at = s + b * BEAT
        if at >= 28.4: break
        if not breakdown or b == 0: put('music', kick(), at, .85)
        if b in (1, 3) and not breakdown: put('music', clap(), at, .55)
        put('music', hat(), at + .25, .22, .25)
        if not breakdown: put('music', hat(.03), at + .375, .10, -.3)
        put('music', bass(root), at + .25, .5)
        if b in (0, 2): put('music', bass(root), at, .32)
    for k, off in enumerate((0, .75, 1.25)):                # syncopated chord stabs
        for n in chord: put('music', pluck(n + 12), s + off, .16, (-.35, .35, 0)[k])
    if s >= 7:                                              # a light bell tune from scene 3 on
        for k in range(4):
            put('music', bell(MELODY[(bar * 4 + k) % 8], .7), s + k * BEAT + (.25 if k % 2 else 0), .05, .3 if k % 2 else -.3)
    s += 2; bar += 1
# Ending: one last chord that rings out
put('music', kick(), 28.5, .9)
for n in (48, 60, 64, 67, 72, 76): put('music', bell(n, 1.0), 28.5, .10)
for n in (60, 64, 67): put('music', pluck(n + 12, .9), 28.5, .2)

# ── Effects on the picture ────────────────────────────────────────────────
for c in CUTS: put('fx', whoosh(), c - .42, .32, 0)
for i, at in enumerate((.95, 1.3, 1.65, 2.0)): put('fx', pop(79 + 2 * i), at, .32, (-.4, .4, -.2, .4)[i])    # questions
put('fx', swish(), 2.5, .4)                                                                                   # strike-through
put('fx', pop(72), 3.82, .35); put('fx', swish(), 3.95, .3); put('fx', ding(88), 5.5, .2)                     # logo, "এক অ্যাপে!"
put('fx', pop(84), 8.5, .25, -.4); put('fx', pop(88), 9.5, .28, .4)                                           # queue cards
put('fx', pop(84), 12.3, .25, .4); put('fx', pop(86), 13.1, .25, -.4)
for at in (12.75, 13.75): put('fx', click(), at, .5, .3); put('fx', ding(93), at + .1, .16, .3)               # score taps
for i, at in enumerate((16.5, 16.7, 16.9)): put('fx', pop(81 + 3 * i), at, .25)                               # TV chips
for i in range(8): put('fx', pop(76 + (0, 2, 4, 7, 9, 12, 14, 16)[i]), 19.2 + .12 * i, .3, -.35 if i % 2 == 0 else .35)   # feature grid
for i in range(14): put('fx', tick(), 22.45 + .9 * (1 - (1 - i / 14) ** 2.2), .22)                            # price counts up
put('fx', ding(91), 23.35, .26)
for i, at in enumerate((23.1, 23.22, 23.34)): put('fx', pop(79 + 2 * i), at, .2)
put('fx', pop(79), 25.3, .28); put('fx', pop(72), 26.0, .4); put('fx', thump(), 26.0, .35)                    # order button
for at in (26.6, 27.35, 28.1): put('fx', thump(), at, .2)

# ── Voice ─────────────────────────────────────────────────────────────────
duck = np.ones(N, np.float32)
for i, (at, end) in enumerate(VOICE, 1):
    duck[int((at - .15) * SR):int((end + .1) * SR)] = .42                 # music steps back in every voice slot
    f = os.path.join(HERE, 'voice', f'vo{i}.wav')
    if not os.path.exists(f): print(f'voice/vo{i}.wav not found – slot {at}–{end}s left empty'); continue
    x, sr = sf.read(f, dtype='float32')
    if x.ndim > 1: x = x.mean(1)
    x = np.interp(np.arange(int(len(x) * SR / sr)) * sr / SR, np.arange(len(x)), x).astype(np.float32)
    idx = np.where(np.abs(x) > .02)[0]                                    # trim silence at both ends
    if len(idx): x = x[max(0, idx[0] - 800): idx[-1] + 4000]
    x *= .16 / (np.sqrt(np.mean(x[np.abs(x) > .02] ** 2)) + 1e-9)        # same loudness for every line
    put('voice', np.tanh(x * 1.4) / 1.4 * 1.5, at)
    if at + len(x) / SR > end: print(f'vo{i} is {len(x) / SR:.1f}s – longer than its slot ({end - at:.1f}s)')
k = int(.12 * SR); duck = np.convolve(duck, np.hanning(k) / np.hanning(k).sum(), 'same')

out = mix['music'] * duck[:, None] * .62 + mix['fx'] * (.6 + .4 * duck[:, None]) + mix['voice']
fade = np.minimum(1, (DUR - np.arange(N) / SR) / .35)[:, None]           # short tail
out = np.tanh(out * 1.15) * fade
out *= .89 / np.abs(out).max()
os.makedirs(os.path.join(HERE, 'build'), exist_ok=True)
sf.write(os.path.join(HERE, 'build', 'audio.wav'), out, SR, subtype='PCM_16')
for k_, v in mix.items(): print(f'{k_:6s} peak {np.abs(v).max():.2f}  rms {np.sqrt((v ** 2).mean()):.3f}')
print('written build/audio.wav', f'{DUR}s')
