"""All product photos of the shop. Run: python queue.py [name ...]; finished files are skipped."""
import sys, os, time
wanted = sys.argv[1:]; sys.argv = ['x', 'none']
from studio import *
OUT = os.path.abspath('out'); BIKE = dict(res=(1600, 1120), samples=24, el=3, margin=1.08)

def tint(ms, c, only=None):
    """Multiplies the model's own texture by a colour: seams and folds stay."""
    for m in {s.material for o in ms for s in o.material_slots if s.material}:
        if only and m.name not in only: continue
        nt = m.node_tree; b = next((n for n in nt.nodes if n.type == 'BSDF_PRINCIPLED'), None)
        if not b: continue
        i = b.inputs['Base Color']; mix = nt.nodes.new('ShaderNodeMix'); mix.data_type = 'RGBA'; mix.blend_type = 'MULTIPLY'; mix.inputs[0].default_value = 1
        if i.is_linked: nt.links.new(i.links[0].from_socket, mix.inputs[6])
        else: mix.inputs[6].default_value = i.default_value
        mix.inputs[7].default_value = (*lin(c), 1); nt.links.new(mix.outputs[2], i)

def acc(f, mats=None, tints=None, only=None, turn=0, drop=None, size=1.0, lay=None):
    ms = load(f'models/{f}.glb'); bpy.context.view_layer.update()
    if drop: crop(ms, lambda o: not drop(o))
    if lay: xf(ms, Matrix.Rotation(math.radians(lay), 4, 'X'))
    if turn: xf(ms, Matrix.Rotation(math.radians(turn), 4, 'Z'))
    lo, hi = bounds(ms); xf(ms, Matrix.Scale(size / max(hi - lo), 4)); lo, hi = bounds(ms)
    xf(ms, Matrix.Translation((-(lo.x + hi.x) / 2, -(lo.y + hi.y) / 2, -lo.z)))
    for o in ms:
        for s in o.material_slots:
            spec = (mats or {}).get(s.material.name if s.material else '', (mats or {}).get('*'))
            if spec and s.material and not s.material.name.startswith('k#'): s.material = mk(spec)
    if tints: tint(ms, tints, only)
    return ms

def part(pick, **kw):
    """A part of the flagship bike as its own product."""
    ms = flag('#8e1b2e', **kw); crop(ms, pick); lo, hi = bounds(ms); xf(ms, Matrix.Scale(1 / max(hi - lo), 4)); lo, hi = bounds(ms)
    xf(ms, Matrix.Translation((-(lo.x + hi.x) / 2, -(lo.y + hi.y) / 2, -lo.z))); return ms
def zone(x0, x1, z0, z1):
    def f(o):
        lo, hi = bounds([o]); c = (lo + hi) / 2; return x0 < c.x < x1 and z0 < c.z < z1
    return f
def overlay(is_top, **kw):
    ms = flag('#8e1b2e', **kw); frame = bounds(ms)
    for o in ms: o.is_holdout = not is_top(o)
    return ms, frame
nm = lambda *n: (lambda o: o.name.split('_')[0] in n)
SADDLE = lambda o: (lambda b: b[0].z > .86 and b[0].x < -.1 and b[1].x < 0)(bounds([o])); TYRE = nm('Circle.059', 'Circle.060'); RACK = nm('Plane.055', 'Plane.056')
fab = lambda c: mat(c, .85); A = dict(az=35, el=14, margin=1.28, samples=20, res=(1400, 980))
CH, CR, ST, SA, BK, WH = '#8e1b2e', '#e6dcc4', '#2f4d73', '#8a9c86', '#22262b', '#f1efe9'

def flagship(c):
    ms = flag(c); frame = bounds(ms)
    for o in list(ms):
        if RACK(o): hidden(o); ms.remove(o)
    return ms, frame
S = {}
for n, c in dict(cherry=CH, cream=CR, steel=ST, sage=SA).items(): S[f'flag-{n}'] = (lambda c=c: flagship(c), BIKE)
LAY = dict(BIKE, floor=False)
S['layer-saddle-brown'] = (lambda: overlay(SADDLE, saddle='#7a4a2b'), LAY); S['layer-saddle-honey'] = (lambda: overlay(SADDLE, saddle='#c08a4a'), LAY)
S['layer-tyres-cream'] = (lambda: overlay(TYRE, tire='#e4d8bd'), LAY); S['layer-tyres-brown'] = (lambda: overlay(TYRE, tire='#7b4f33'), LAY); S['layer-rack'] = (lambda: overlay(RACK), LAY)
for n, c in dict(cream='#d9d4c8', black=BK, cherry=CH).items(): S[f'mtb-{n}'] = (lambda c=c: mtb(c), BIKE)
for n, c in dict(black=BK, sage=SA).items(): S[f'classic-{n}'] = (lambda c=c: classic(c), BIKE)
for n, c in dict(steel='#2b5d74', rose='#e2b5b0', cream=CR).items(): S[f'lady-{n}'] = (lambda c=c: lady(c), BIKE)
for n, c in dict(honey='#e0a51f', steel=ST).items(): S[f'kids-{n}'] = (lambda c=c: kids(c), BIKE)
def basket(c):
    # The scene also holds a hill with flowers: they are cubes, the bike is not.
    scenery = lambda o: o.name.startswith('pCube') and any(x.material and x.material.name in ('phong1', 'lambert2', 'lambert3', 'lambert7') for x in o.material_slots)
    return byname('d9c4d3', {'phong4': paint(c), 'phong8': paint(c), 'lambert9': paint(c), 'lambert5': RUB('#e7dcc6')}, keep=lambda o: not scenery(o), flip=True)
for n, c in dict(sage=SA, white=WH).items(): S[f'retro-{n}'] = (lambda c=c: basket(c), BIKE)
def bmx(c): return byname('9d2902', {'Frame': paint(c), 'Tire_Side': RUB(), 'Tire_Tread': RUB(), 'Seat': RUB(), 'Handles': RUB(), 'Chain': BLK()})
for n, c in dict(honey='#e0a51f', black=BK).items(): S[f'bmx-{n}'] = (lambda c=c: bmx(c), BIKE)
for n, c in dict(sage='#5f8a86', cherry=CH).items(): S[f'family-{n}'] = (lambda c=c: byname('692d4d', {'Material.001': paint(c), 'Material.009': paint(c)}), BIKE)
for n, c in dict(white=WH, black=BK, cherry=CH).items(): S[f'helmet-{n}'] = (lambda c=c: acc('fa69fe', {'*': paint(c)}), A)
for n, c in dict(cream=CR, sage=SA, steel=ST).items(): S[f'helmet-city-{n}'] = (lambda c=c: acc('660183', tints=c), A)
for n, c in dict(cherry=CH, steel=ST, cream=CR).items(): S[f'jersey-{n}'] = (lambda c=c: acc('a92dcb', {'*': fab(c)}), dict(A, az=15))
for n, c in dict(white=WH, black=BK, rose='#e2b5b0').items(): S[f'tee-{n}'] = (lambda c=c: acc('43e18f', {'*': fab(c)}, turn=180), dict(A, az=15))
for n, c in dict(black='#8a8d92', sand='#d8c39a').items(): S[f'gloves-{n}'] = (lambda c=c: acc('79a390', tints=c), A)
for n, c in dict(black=BK, steel=ST, cherry=CH).items(): S[f'bottle-{n}'] = (lambda c=c: acc('d0380c', {'blue_plastic': mat(c, .35), 'black_plastic': BLK(), 'grey_rubber': RUB('#55585d')}, drop=lambda o: any(s.material and s.material.name == 'Material.001' for s in o.material_slots)), dict(A, az=20, margin=1.2))
S['lock-code'] = (lambda: acc('f65376', turn=-90), A); S['lock-brass'] = (lambda: acc('0d26d3'), A)
for n, c in dict(black=BK, cherry=CH).items(): S[f'lock-u-{n}'] = (lambda c=c: acc('434f54', {'*': mat(c, .4)}), A)
for n, c in dict(brown='#6f4428', black=BK).items(): S[f'bag-{n}'] = (lambda c=c: acc('39969b', {'SatchelDecimated': LEA(c), 'Belt': LEA(c), 'Cords': LEA(c), 'Locks': ALU(), 'Pins': ALU()}, turn=-90), A)
S['pouch-steel'] = (lambda: acc('5e0b0e', turn=-90), A); S['pouch-honey'] = (lambda: acc('5e0b0e', {'*': LEA('#d39a2a')}, turn=-90), A)
for n, c in dict(sage=SA, black=BK, cherry=CH).items(): S[f'backpack-{n}'] = (lambda c=c: acc('82c13f', {'material': fab(c), 'material_1': fab(c), 'material_2': BLK()}), A)
S['wheel'] = (lambda: acc('165727', {'metal': ALU(), 'plastic': BLK(), 'rubber': RUB()}, turn=90), A); S['chain'] = (lambda: acc('1e15bc', {'*': mat('#8d9094', .3, 1.)}), dict(A, el=40, margin=1.15))
for n, c in dict(black='#1d1c1b', brown='#7a4a2b', honey='#c08a4a').items(): S[f'saddle-{n}'] = (lambda c=c: part(SADDLE, saddle=c), dict(A, margin=1.4))
S['pedal'] = (lambda: part(lambda o: o.name.startswith('rpedal.003')), dict(A, margin=1.4)); S['rack'] = (lambda: part(RACK), A)
S['glasses'] = (lambda: acc('0feb59', drop=lambda o: any(x.material and x.material.name in ('Material_38', 'Material_75', 'Material_77') for x in o.material_slots)), A)  # without the brand name on the arms

if __name__ == '__main__':
    for n in wanted or S:
        f = f'{OUT}/{n}.png'
        if os.path.exists(f) and not wanted: continue
        t = time.time()
        try:
            got = S[n][0](); ms, frame = got if isinstance(got, tuple) else (got, None)
            render(ms, f, frame=frame, **S[n][1]); print('## ok', n, round(time.time() - t), flush=True)
        except Exception:
            import traceback; print('## ERR', n, traceback.format_exc(), flush=True)
