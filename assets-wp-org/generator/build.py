"""Build the animated banner and icon from rendered stills. Usage: build.py WORKDIR OUTDIR
WORKDIR holds drawn.png, built.png (1544x500) and ic/NNN.png (120 icon frames at 20 fps)."""
import sys, os, glob
import numpy as np
from PIL import Image, ImageDraw
W, O = sys.argv[1:3]
WALNUT, PAPER = (123, 95, 76), (251, 250, 248)

def ease(x): return x * x * x * (x * (6 * x - 15) + 10)

# slider x (1544 scale) and time: rest on the house, all built, all drawn, back to rest
REST = 985
TRACK = [(REST, REST, 2600), (REST, -46, 2400), (-46, -46, 2200), (-46, 1590, 3400), (1590, 1590, 1300), (1590, REST, 1500)]
STEP = 50

def frames():
    out = []
    for a, b, ms in TRACK:
        if a == b: out.append((a, ms)); continue
        n = ms // STEP
        out += [(a + (b - a) * ease(i / n), STEP) for i in range(1, n)]
    return out

def handle(k):
    s = 4; r = 27 * k; w = int(2 * r + 8) // 2 * 2 + 2; c = w * s / 2
    m = Image.new('RGBA', (w * s, w * s)); d = ImageDraw.Draw(m)
    d.ellipse([c - r * s, c - r * s, c + r * s, c + r * s], fill=WALNUT)
    for sg in (-1, 1):
        x = c + sg * 7 * k * s; q = 7 * k * s
        d.line([(x, c - q), (x + sg * q, c), (x, c + q)], fill=PAPER, width=round(2.6 * k * s), joint='curve')
    return m.resize((w, w), Image.LANCZOS)

def banner(width):
    k = width / 1544
    ims = [Image.open(f'{W}/{n}.png').convert('RGB') for n in ('drawn', 'built')]
    if k != 1: ims = [i.resize((width, round(500 * k)), Image.LANCZOS) for i in ims]
    w, h = ims[0].size
    both = Image.new('RGB', (w, 2 * h)); both.paste(ims[0], (0, 0)); both.paste(ims[1], (0, h))
    hd = handle(k); hw = hd.size[0]
    ImageDraw.Draw(both).rectangle([0, 0, 60 * k, 60 * k], fill=WALNUT)
    pal = both.quantize(255, method=Image.Quantize.MEDIANCUT, kmeans=2)
    drawn = np.asarray(ims[0].quantize(palette=pal, dither=0))
    built = np.asarray(ims[1].quantize(palette=pal, dither=Image.Dither.FLOYDSTEINBERG))
    rgb = [np.asarray(i) for i in ims]
    line = max(1, round(3 * k)); cols = np.arange(w)
    out, dur = [], []
    for x, ms in frames():
        x = round(x * k)
        f = np.where(cols[None] < x, drawn, built)
        x0, x1 = max(0, x - hw // 2), min(w, x + hw // 2)
        if x1 > x0:
            strip = np.where(cols[None, x0:x1, None] < x, rgb[0][:, x0:x1], rgb[1][:, x0:x1]).copy()
            a, b = max(x - line // 2, x0), min(x - line // 2 + line, x1)
            if b > a: strip[:, a - x0:b - x0] = WALNUT
            im = Image.fromarray(strip); im.paste(hd, (x - hw // 2 - x0, h // 2 - hw // 2), hd)
            new = np.asarray(im); q = np.asarray(im.quantize(palette=pal, dither=0))
            ch = (new != np.where(cols[None, x0:x1, None] < x, rgb[0][:, x0:x1], rgb[1][:, x0:x1])).any(2)
            f[:, x0:x1] = np.where(ch, q, f[:, x0:x1])
        p = Image.fromarray(f.astype('uint8'), 'P'); p.putpalette(pal.getpalette()); out.append(p); dur.append(ms)
    save(out, dur, f'{O}/banner-{w}x{h}')

def icon(size):
    fs = [Image.open(f).convert('RGB').resize((size, size), Image.LANCZOS) for f in sorted(glob.glob(f'{W}/ic/*.png'))]
    sheet = Image.new('RGB', (size * 12, size * 10))
    for i, f in enumerate(fs): sheet.paste(f, (i % 12 * size, i // 12 * size))
    pal = sheet.quantize(64, method=Image.Quantize.MEDIANCUT, kmeans=2)
    out, dur = [], []
    for f in fs:
        q = f.quantize(palette=pal, dither=0)
        if out and q.tobytes() == out[-1].tobytes(): dur[-1] += 50
        else: out.append(q); dur.append(50)
    save(out, dur, f'{O}/icon-{size}x{size}')

def save(out, dur, name):
    out[0].save(name + '.gif', save_all=True, append_images=out[1:], duration=dur, loop=0, disposal=1, optimize=False)
    out[0].save(name + '-still.png')
    print(os.path.basename(name), len(out), 'frames', sum(dur) / 1000, 's', os.path.getsize(name + '.gif') // 1024, 'KB')

for w in (1544, 772): banner(w)
for s in (256, 128): icon(s)
