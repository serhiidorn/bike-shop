import bpy,sys,math,json
import numpy as np
from mathutils import Vector,Matrix
import bpy
def load(f):
    bpy.ops.wm.read_factory_settings(use_empty=True)
    bpy.ops.import_scene.gltf(filepath=f)
    return [o for o in bpy.context.scene.objects if o.type=='MESH']
def bounds(ms):
    # Real vertices, not bound_box: a box of a rotated part is larger than the part and the object would hang in the air.
    dg=bpy.context.evaluated_depsgraph_get(); lo=np.full(3,1e9); hi=-lo
    for o in ms:
        e=o.evaluated_get(dg); me=e.to_mesh(); n=len(me.vertices)
        if n:
            v=np.empty(n*3,'f'); me.vertices.foreach_get('co',v); M=np.array(e.matrix_world); v=v.reshape(-1,3)@M[:3,:3].T+M[:3,3]
            lo=np.minimum(lo,v.min(0)); hi=np.maximum(hi,v.max(0))
        e.to_mesh_clear()
    return Vector(lo.tolist()),Vector(hi.tolist())
def xf(ms,M):
    roots={o for o in bpy.context.scene.objects if o.parent is None}
    for r in roots: r.matrix_world=M@r.matrix_world
    bpy.context.view_layer.update()
def norm(ms,flip=False,size=1.7):
    a,b=bounds(ms); d=b-a
    if d.y>d.x: xf(ms,Matrix.Rotation(math.pi/2,4,'Z'))
    if flip: xf(ms,Matrix.Rotation(math.pi,4,'Z'))
    a,b=bounds(ms); s=size/(b.x-a.x); xf(ms,Matrix.Scale(s,4))
    a,b=bounds(ms); xf(ms,Matrix.Translation((-(a.x+b.x)/2,-(a.y+b.y)/2,-a.z)))
    return bounds(ms)
def area(loc,tgt,size,power):
    l=bpy.data.lights.new('a','AREA'); l.size=size; l.energy=power
    o=bpy.data.objects.new('a',l); bpy.context.collection.objects.link(o); o.location=loc
    o.rotation_euler=(Vector(tgt)-Vector(loc)).to_track_quat('-Z','Y').to_euler()
def render(ms,out,res=(800,560),samples=32,az=0,el=4,lens=85,margin=1.12,floor=True,frame=None):
    sc=bpy.context.scene; sc.render.engine='CYCLES'; sc.cycles.samples=samples; sc.cycles.use_denoising=True
    sc.render.resolution_x,sc.render.resolution_y=res; sc.render.film_transparent=True
    sc.view_settings.view_transform='Standard'
    a,b=frame or bounds(ms); c=(a+b)/2
    w=bpy.data.worlds.new('w'); sc.world=w; w.use_nodes=True; w.node_tree.nodes['Background'].inputs[0].default_value=(1,1,1,1); w.node_tree.nodes['Background'].inputs[1].default_value=.34
    area((-1.5,-2.5,3),c,3,62); area((2.5,-1.5,1.5),c,2,16); area((0,2,2.6),c,3,38)
    if floor: bpy.ops.mesh.primitive_plane_add(size=20); bpy.context.object.is_shadow_catcher=True
    cam=bpy.data.cameras.new('c'); cam.lens=lens; co=bpy.data.objects.new('c',cam); bpy.context.collection.objects.link(co); sc.camera=co
    A=math.radians(az);E=math.radians(el); dirn=Vector((math.sin(A)*math.cos(E),-math.cos(A)*math.cos(E),math.sin(E)))
    fov=2*math.atan(18/lens); asp=res[0]/res[1]
    need=max(b.x-a.x,(b.z-a.z)*asp)*margin; dist=need/2/math.tan(fov/2)+(b.y-a.y)/2
    co.location=c+dirn*dist; co.rotation_euler=(-dirn).to_track_quat('-Z','Y').to_euler()
    sc.render.filepath=out; sc.render.image_settings.file_format='PNG'; sc.render.image_settings.color_mode='RGBA'
    bpy.ops.render.render(write_still=True)
if __name__=='__main__':
    for p in sys.argv[1:]:
        try:
            ms=load(f'models/{p}.glb'); a,b=norm(ms)
            info=[]
            for m in bpy.data.materials:
                n=sum(len(o.data.polygons) for o in ms if any(s.material==m for s in o.material_slots)); info.append((m.name,n))
            print('##',p,[round(x,2) for x in (b-a)],len(ms),info[:30])
            render(ms,f'./{p}.png')
        except Exception as e: print('## ERR',p,e)
