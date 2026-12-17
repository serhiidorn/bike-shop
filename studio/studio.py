import sys; sys.argv,a=['x'],sys.argv[1:]
from shot import *
def lin(h): 
    c=[int(h[i:i+2],16)/255 for i in (1,3,5)]; return tuple(x/12.92 if x<=.04045 else ((x+.055)/1.055)**2.4 for x in c)
_c={}
_load=load
def load(f): _c.clear(); return _load(f)
def mat(h,r=.35,m=0.,coat=0.): return (h,r,m,coat)
def mk(k):
    h,r,m,coat=k
    if k in _c: return _c[k]
    M=bpy.data.materials.new('k'+h); M.use_nodes=True; b=M.node_tree.nodes['Principled BSDF']
    b.inputs['Base Color'].default_value=(*lin(h),1); b.inputs['Roughness'].default_value=r; b.inputs['Metallic'].default_value=m; b.inputs['Coat Weight'].default_value=coat; b.inputs['Coat Roughness'].default_value=.08
    _c[k]=M; return M
paint=lambda h:mat(h,.32,0,1.); RUB=lambda h='#17181a':mat(h,.75); ALU=lambda:mat('#c9cbcd',.28,1.); BLK=lambda:mat('#1b1c1e',.4,.3); LEA=lambda h:mat(h,.5); SPK=lambda:mat('#d5d7d9',.25,1.)
def setall(o,M):
    for s in o.material_slots: s.link='OBJECT'; s.material=mk(M)
def crop(ms,keep):
    for o in list(ms):
        if not keep(o): o.hide_render=True; ms.remove(o)
    return ms
def hidden(o): o.hide_render=True
def flag(c,saddle='#1d1c1b',tire='#17181a',rack=True):
    ms=load('models/2de69f.glb'); norm(ms)
    for o in list(ms):
        n=o.name.split('_')[0]; lo,hi=bounds([o]); 
        if n in('Cylinder.066','Cylinder.067','Cylinder.068','NurbsPath.032') or n=='Plane.043': setall(o,paint(c))
        elif n in('Plane.055','Cylinder.072','Cylinder.073','Cylinder.083') and n=='Plane.055' or n=='Plane.056': 
            setall(o,BLK()); 
            if not rack: hidden(o); ms.remove(o)
        elif n in('Circle.059','Circle.060'): setall(o,RUB(tire))
        elif n in('Circle.043','Circle.058'): setall(o,mat('#26272a',.35,.6))
        elif n.startswith('Line0'): setall(o,SPK())
        elif n in('Plane.039','Cylinder.059','Cylinder.063') or (lo.z>.86 and lo.x<-.1): setall(o,LEA(saddle))
        elif n in('Circle.055','Circle.044','Circle.046','Circle.048','Circle.049','Circle.045','Circle.050') or 'Screw' in o.name or 'Hex' in o.name: setall(o,mat('#8d9094',.3,1.))
        elif n in('Circle.056','Circle.057','Cylinder.065','Cylinder.062','pedals.001'): setall(o,ALU())
        else: setall(o,BLK())
    return ms
def byname(f,mp,keep=None,flip=False,byobj=None,default=None):
    ms=load(f'models/{f}.glb'); bpy.context.view_layer.update()
    if keep: crop(ms,keep)
    norm(ms,flip)
    for o in ms:
        for s in o.material_slots:
            if s.material and s.material.name in mp: s.material=mk(mp[s.material.name])
            elif default and s.material and not s.material.name.startswith('k#'): s.material=default
    return ms
def mtb(c): 
    ms=byname('498702',dict(base=paint(c),type=paint(c),aiStandardSurface10=BLK(),dark_metal=BLK(),black_resin=RUB(),orange_resin=RUB('#b98a5c'),yellow_reisin=BLK(),Plastic=BLK(),grips=RUB(),lambert1=BLK(),dark_blue_metal=mat('#6f7276',.35,1.),metal=ALU())); return ms
def lady(c): return byname('ee74fc',{'Material.001':paint(c),'Material.002':LEA('#8a5a35'),'Material.003':ALU(),'Material.004':RUB()})
def retro(c):
    mp={'phong4':paint(c),'phong8':paint(c),'lambert9':paint(c),'lambert5':RUB('#e7dcc6')}
    return byname('d9c4d3',mp,keep=lambda o:not any(s.material and s.material.name in('lambert7','phong1','phong2') for s in o.material_slots),flip=True)
def classic(c): return byname('16bfab',{'Paint_Matte_Black_3':paint(c),'Paint_Matte_Orange_2':RUB('#c8a27a'),'Paint_Matte_Grey_1':ALU(),'Paint_Matte_White_1':ALU(),'Paint_Matte_Black_7':BLK()})
def kids(c):
    def k(o): lo,hi=bounds([o]); return True
    ms=load('models/e624f9.glb'); a,b=bounds(ms); ax=0 if b.x-a.x>b.y-a.y else 1
    tires=sorted((o for o in ms),key=lambda o:-len(o.data.polygons))
    import itertools
    L=b[ax]-a[ax]
    def part(o): lo,hi=bounds([o]); return ((lo[ax]+hi[ax])/2-a[ax])/L
    ps=[(part(o),o) for o in ms]; left=[o for p,o in ps if p<.5]; right=[o for p,o in ps if p>=.5]
    keep=left if len(left)>len(right) else right
    for o in list(ms):
        if o not in keep: o.hide_render=True; ms.remove(o)
    norm(ms,size=1.25)
    for o in ms:
        for s in o.material_slots:
            n=s.material.name if s.material else ''
            if n in('material','material_0'): s.material=mk(paint(c))
    print('## kids',{s.material.name for o in ms for s in o.material_slots if s.material})
    return ms
def fixie(c): return byname('3bde1a',{})
J={'flag-cherry':lambda:flag('#8e1b2e','#7a4a2b','#17181a'),'flag-cream':lambda:flag('#e6dcc4','#7a4a2b'),'flag-steel':lambda:flag('#2f4d73','#1d1c1b'),'flag-sage':lambda:flag('#8a9c86','#7a4a2b'),
'mtb':lambda:mtb('#d9d4c8'),'lady':lambda:lady('#2b5d74'),'retro':lambda:retro('#e2b5b0'),'classic':lambda:classic('#22262b'),'kids':lambda:kids('#e0a51f'),'fixie':lambda:fixie('')}
q=a[0]=='q'; names=[] if a[0]=='none' else a[1:] or list(J)
for n in names:
    try:
        ms=J[n](); render(ms,f'out/{"q_" if q else ""}{n}.png',res=(700,490) if q else (1600,1120),samples=12 if q else 28,el=3,margin=1.08); print('## ok',n)
    except Exception as e: import traceback; print('## ERR',n,traceback.format_exc())
