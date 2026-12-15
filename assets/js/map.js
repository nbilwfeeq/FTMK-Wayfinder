(() => {
    const viewport = document.getElementById('map-viewport');
    if (!viewport) return;
    const content = document.getElementById('map-content');
    const image = document.getElementById('map-floor-image');
    let scale = 1, x = 0, y = 0, pointers = new Map();
    function render() {
        x = Math.min(0, Math.max(viewport.clientWidth * (1-scale), x));
        y = Math.min(0, Math.max(viewport.clientHeight * (1-scale), y));
        content.style.transform = `translate(${x}px,${y}px) scale(${scale})`;
        document.getElementById('map-zoom-label').textContent = Math.round(scale*100)+'%';
    }
    function zoom(factor, cx=viewport.clientWidth/2, cy=viewport.clientHeight/2) {
        const next = Math.max(1, Math.min(5, scale*factor));
        x = cx-(cx-x)*next/scale; y = cy-(cy-y)*next/scale; scale=next; render();
    }
    document.getElementById('map-zoom-in').onclick=()=>zoom(1.25);
    document.getElementById('map-zoom-out').onclick=()=>zoom(.8);
    document.getElementById('map-reset').onclick=()=>{scale=1;x=y=0;render();};
    viewport.addEventListener('wheel',e=>{e.preventDefault();const r=viewport.getBoundingClientRect();zoom(e.deltaY<0?1.12:1/1.12,e.clientX-r.left,e.clientY-r.top);},{passive:false});
    const midpoint = pts => ({x:pts.reduce((n,p)=>n+p.x,0)/pts.length,y:pts.reduce((n,p)=>n+p.y,0)/pts.length});
    const distance = pts => Math.hypot(pts[0].x-pts[1].x,pts[0].y-pts[1].y);
    viewport.addEventListener('pointerdown',e=>{
        if(e.button!==0 || pointers.size>=2)return;
        pointers.set(e.pointerId,{x:e.clientX,y:e.clientY});
        viewport.setPointerCapture(e.pointerId);viewport.classList.add('is-dragging');
    });
    viewport.addEventListener('pointermove',e=>{
        if(!pointers.has(e.pointerId))return;
        const old=[...pointers.values()];pointers.set(e.pointerId,{x:e.clientX,y:e.clientY});
        const now=[...pointers.values()], a=midpoint(old), b=midpoint(now);
        x+=b.x-a.x;y+=b.y-a.y;
        if(now.length===2 && distance(old)>0){const r=viewport.getBoundingClientRect();zoom(distance(now)/distance(old),b.x-r.left,b.y-r.top);}else render();
    });
    for(const event of ['pointerup','pointercancel','lostpointercapture']) viewport.addEventListener(event,e=>{pointers.delete(e.pointerId);if(!pointers.size)viewport.classList.remove('is-dragging');});
    function error(){const el=document.getElementById('map-error');el.classList.remove('hidden');el.style.display='flex';}
    image.addEventListener('error',error);if(image.complete&&!image.naturalWidth)error();
    window.addEventListener('resize',render);render();
})();
