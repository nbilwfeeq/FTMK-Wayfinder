(() => {
    const viewport = document.getElementById('map-viewport');
    if (!viewport) return;
    const content = document.getElementById('map-content');
    const image = document.getElementById('map-floor-image');
    let scale = 1, x = 0, y = 0, drag = null;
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
    viewport.addEventListener('pointerdown',e=>{if(e.button!==0||drag)return;drag={id:e.pointerId,x:e.clientX,y:e.clientY};viewport.setPointerCapture(e.pointerId);viewport.classList.add('is-dragging');});
    viewport.addEventListener('pointermove',e=>{if(drag?.id!==e.pointerId)return;x+=e.clientX-drag.x;y+=e.clientY-drag.y;drag.x=e.clientX;drag.y=e.clientY;render();});
    for(const event of ['pointerup','pointercancel','lostpointercapture']) viewport.addEventListener(event,e=>{if(drag?.id===e.pointerId){drag=null;viewport.classList.remove('is-dragging');}});
    function error(){const el=document.getElementById('map-error');el.classList.remove('hidden');el.style.display='flex';}
    image.addEventListener('error',error);if(image.complete&&!image.naturalWidth)error();
    window.addEventListener('resize',render);render();
})();
