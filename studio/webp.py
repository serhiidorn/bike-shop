"""PNG из студии -> WebP для сайта: тень плавно сходит на нет у краёв кадра."""
import sys, glob, os
from PIL import Image, ImageChops
src, dst = sys.argv[1:3]
def ramp(n, a, b): return [max(0, min(255, round(255 * (i - a) / (b - a)))) for i in range(n)]
for f in sorted(glob.glob(src + '/*.png')):
    n = os.path.basename(f)
    if n.startswith('q_'): continue
    im = Image.open(f).convert('RGBA'); w, h = im.size
    bike = n.startswith(('flag', 'layer', 'mtb', 'classic', 'lady', 'kids', 'bmx', 'family', 'retro'))
    col = Image.new('L', (1, h)); col.putdata(ramp(h, h * .985, h * .86) if bike else ramp(h, h, h * .94))
    r = ramp(w, 0, w * (.034 if bike else .11)); row = Image.new('L', (w, 1)); row.putdata([min(a, b) for a, b in zip(r, r[::-1])])
    if n.startswith('flag-'):  # two bolts of the removed rack hang in the air
        im.paste((0, 0, 0, 0), (int(w * .84), int(h * .29), int(w * .9), int(h * .355)))
    m = ImageChops.multiply(col.resize((w, h)), row.resize((w, h)))
    im.putalpha(ImageChops.multiply(im.getchannel('A'), m))
    im.save(f'{dst}/{n[:-4]}.webp', quality=86, method=3)
