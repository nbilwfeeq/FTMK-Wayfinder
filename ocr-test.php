<?php

$svgFile = __DIR__ . '/assets/images/maps/floor-1.svg';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';

if (!is_file($svgFile)) {
    exit('SVG map file not found.');
}

$svgMarkup = file_get_contents($svgFile);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title><?= e(APP_NAME) ?> | NAVIGATE YOUR WAY</title>
    <!-- FCNFLS Favicon -->
    <link rel="icon" type="image/png" href="assets/images/branding/favicon.png">
    <link rel="apple-touch-icon" href="assets/images/branding/favicon.png">

    <script src="https://cdn.jsdelivr.net/npm/tesseract.js@6/dist/tesseract.min.js"></script>

    <style>
:root{color-scheme:dark;--gold:#fab61a;--panel:#202124;--muted:#b8bbc2;--border:#393b40}*{box-sizing:border-box}body{margin:0;background:#141517;color:#f5f5f5;font:15px/1.55 system-ui,Arial,sans-serif} .container{max-width:1500px;margin:auto;padding:24px}header{display:flex;align-items:center;gap:14px;margin-bottom:24px}.brand{background:var(--gold);color:#151515;border-radius:12px;padding:12px;font-size:24px;font-weight:800}h1,h2,p{margin:0}h1{font-size:25px}h2{font-size:17px}p,.muted{color:var(--muted)}.steps{display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap}.step{flex:1;min-width:110px;border-bottom:3px solid var(--border);padding:8px 0;color:var(--muted);font-size:13px}.step.active{border-color:var(--gold);color:var(--gold)}.layout{display:grid;grid-template-columns:minmax(290px,350px) minmax(0,1fr);gap:20px;align-items:start}.sidebar{display:grid;gap:14px}.card,.navigation-map-section{background:var(--panel);border:1px solid var(--border);border-radius:16px;padding:20px;min-width:0}.card h2{margin-bottom:10px}.card p{font-size:13px;margin:8px 0}label{display:block;font-size:13px;color:var(--muted)}input,select,button{font:inherit}input[type=file],select{width:100%;padding:12px;border:1px solid #555;border-radius:9px;background:#17181b;color:#fff;margin:10px 0}input[type=file]{border-style:dashed}button{background:var(--gold);color:#141414;border:0;border-radius:9px;padding:12px 15px;font-weight:700;cursor:pointer;min-height:44px;width:100%}button:disabled{opacity:.45;cursor:not-allowed}button:focus-visible,input:focus-visible,select:focus-visible,summary:focus-visible{outline:3px solid #fbd67a;outline-offset:3px}.secondary{background:#303238;color:#fff;border:1px solid #50535a;width:auto;font-size:13px}#preview{display:none;max-width:100%;max-height:130px;object-fit:contain;margin:10px auto;border-radius:8px}progress{width:100%;height:8px;accent-color:var(--gold)}#status{color:var(--gold)}.location{border-left:3px solid #60a5fa;padding:8px 12px;background:#17181b;border-radius:6px;margin:12px 0;overflow-wrap:anywhere}#roomName{display:block;font-size:16px}#floorLevel{font-size:13px;color:var(--muted)}.success{color:#4ade80!important}details{font-size:12px;color:var(--muted)}summary{cursor:pointer}#recognizedText{white-space:pre-wrap;overflow-wrap:anywhere}.result-row{display:flex;justify-content:space-between;gap:10px;padding:5px 0}.map-header{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}.map-header p{font-size:13px}.map-actions{display:flex;gap:8px;flex-wrap:wrap}#map-container{margin-top:18px;background:#f6f4ef;border-radius:12px;overflow:hidden;aspect-ratio:1140/665}#map-container svg{display:block;width:100%;height:100%}.map-legend{display:flex;gap:16px;flex-wrap:wrap;margin-top:14px;font-size:13px;color:var(--muted)}.dot{display:inline-block;width:10px;height:10px;border-radius:50%;margin-right:6px}.map-tip{margin-top:12px;font-size:13px}#routeStatus{color:#fbd67a} @media(max-width:800px){.container{padding:14px}.layout{grid-template-columns:1fr}.card,.navigation-map-section{padding:15px}h1{font-size:21px}.steps{gap:8px}.step{min-width:85px}.map-actions{width:100%}}

.route-reveal { stroke-dasharray: 100 100; stroke-dashoffset: 100; animation: route-reveal 1.25s ease-out forwards; }
.route-arrows { opacity: 0; animation: route-arrows .25s 1.25s forwards; }
@keyframes route-reveal { to { stroke-dashoffset: 0; } }
@keyframes route-arrows { to { opacity: 1; } }
@media (prefers-reduced-motion: reduce) { .route-reveal { animation:none; stroke-dashoffset:0; } .route-arrows { animation:none; opacity:1; } }


:root{--gold:#f4c44e;--panel:#202723;--border:#414b43;--muted:#c0c9c0}
body{background:#131b17}header{border-bottom:1px solid var(--border);padding-bottom:20px}.brand{border-radius:4px 18px 4px 18px;background:#f4c44e;color:#18241d}header p{font-size:11px;letter-spacing:.15em;margin-top:4px}.step{border:1px solid var(--border);border-radius:5px;padding:10px 12px}.step.active{background:#f4c44e;color:#172019;border-color:#f4c44e}.card,.navigation-map-section{border-radius:6px 22px 6px 22px}.location{border-left-color:#a6e5ce;background:#15221c}button{border-radius:5px 14px 5px 14px}.secondary{background:#29372e;border-color:#526256}#map-container{border:2px solid #66766a;border-radius:5px 16px 5px 16px}.map-legend{padding:12px;background:#17231c;border-radius:8px}.route-key{display:inline-block;width:22px;height:8px;background:#f4c44e;border:1px solid #342b17;border-radius:4px;margin-right:6px}.checkpoint-label{font:700 6px system-ui,sans-serif;fill:#172019;text-anchor:middle;dominant-baseline:central}.map-tip{line-height:1.6}

.beacon-ring{animation:beacon 2s ease-out infinite;transform-box:fill-box;transform-origin:center}.checkpoint-hit{cursor:pointer;pointer-events:all}.checkpoint-hit:focus-visible circle,.checkpoint-hit.selected circle{stroke:#087f75;stroke-width:3}.checkpoint-panel{margin-top:16px;border-top:1px solid var(--border);padding-top:14px}.checkpoint-buttons{display:flex;flex-wrap:wrap;gap:8px;margin:10px 0}.checkpoint-buttons button{width:auto;background:#29372e;color:white;border:1px solid #526256}.checkpoint-buttons button[aria-pressed=true]{background:var(--gold);color:#172019}.map-label{font:700 6px system-ui,sans-serif;fill:white;text-anchor:middle;paint-order:stroke;stroke-width:3;stroke-linejoin:round}@keyframes beacon{from{transform:scale(.7);opacity:.55}to{transform:scale(1.8);opacity:0}}@media(prefers-reduced-motion:reduce){.beacon-ring{animation:none;opacity:.25}}

[hidden]{display:none!important}.mf-tabs{display:flex;gap:8px;margin-top:16px;flex-wrap:wrap}.mf-tabs button{width:auto;background:#29372e;color:white;border:1px solid #526256}.mf-tabs button[aria-pressed=true]{background:var(--gold);color:#172019}#mf-controls{display:flex;flex-wrap:wrap;gap:12px;margin-top:12px;align-items:center}#mf-controls label{flex:1;min-width:90px}#mf-controls input{display:block;width:100%;accent-color:var(--gold)}#mf-overview,#mf-level2{margin-top:18px;background:#f6f4ef;border-radius:12px;overflow:hidden;border:2px solid #66766a}.mf-stage{position:relative;aspect-ratio:1.15;--rotation:-12deg;--tilt:48deg;--zoom:1;--gap:34%;overflow:hidden;background:radial-gradient(ellipse at center,#fff,#e9e7df)}.mf-floor{position:absolute;left:50%;width:86%;padding:0;background:transparent;border:0;min-height:0;transform:translate(-50%,-50%) scale(var(--zoom)) rotateX(var(--tilt)) rotateZ(var(--rotation));filter:drop-shadow(0 5px 0 #b5a48f) drop-shadow(0 12px 8px #0003);border-radius:0}.mf-floor img{display:block;width:100%;height:auto}.mf-upper{top:calc(50% - var(--gap)/2);z-index:2}.mf-lower{top:calc(50% + var(--gap)/2);z-index:1}.mf-label{position:absolute;left:3%;background:#20332b;color:white;padding:5px 10px;border-radius:6px;font-size:12px;z-index:3;pointer-events:none}.mf-label-upper{top:calc(43% - var(--gap)/2)}.mf-label-lower{top:calc(43% + var(--gap)/2)}#mf-level2 img{display:block;width:100%}#mf-level2 p{color:#37483d;padding:12px}.mf-floor:focus-visible{outline:3px solid #b8860b}
.map-zoom-tools{display:flex;align-items:center;gap:8px;margin-top:12px;flex-wrap:wrap}.map-zoom-tools button{width:auto;min-width:44px}.map-zoom-tools output{min-width:58px;text-align:center}#map-container,#mf-level2 .level2-canvas{touch-action:none;cursor:grab}#mf-level2 .level2-canvas{aspect-ratio:1140/665;overflow:hidden}#mf-level2 .level2-canvas svg{display:block;width:100%;height:100%}.map-dragging{cursor:grabbing!important}

/* Level 3 and Level 4 map containers */

#mf-level3,
#mf-level4 {
    margin-top: 18px;
    background: #f6f4ef;
    border-radius: 12px;
    overflow: hidden;
    border: 2px solid #66766a;
}

.level3-canvas,
.level4-canvas {
    aspect-ratio: 1140 / 665;
    overflow: hidden;
    touch-action: none;
    cursor: grab;
}

.level3-canvas svg,
.level4-canvas svg {
    display: block;
    width: 100%;
    height: 100%;
}


/* Four-floor campus overview */
#mf-overview { background: #151a17; border: 1px solid #414b43; padding: 18px; color: #f5f5f5; }
.campus-heading { display:flex; justify-content:space-between; align-items:center; color:#b8c2b9; font-size:12px; letter-spacing:.12em; }
.campus-heading strong { color:var(--gold); }
.mf-stage { aspect-ratio: 1.12; background:radial-gradient(ellipse at 50% 35%, #34352a 0%, #171c19 65%); --gap:16%; isolation:isolate; }
.mf-stage::before { content:""; position:absolute; left:18%; right:18%; bottom:5%; height:8%; border-radius:50%; background:#0008; filter:blur(12px); }
.mf-floor { top:calc(50% + (2.5 - var(--floor)) * var(--gap)); width:76%; z-index:var(--floor); opacity:.28; transition:opacity .3s, filter .3s, transform .3s; filter:drop-shadow(0 5px 0 #555b50); }
.mf-floor.is-active { opacity:1; filter:drop-shadow(0 0 2px #ffbd23) drop-shadow(0 5px 0 #9c7624) drop-shadow(0 0 12px #f4c44e55); }
.mf-floor.has-route { opacity:.85; }
.mf-floor img, .mf-floor svg { display:block; width:100%; height:auto; pointer-events:none; }
.mf-floor:not(.is-active):not(.has-route) img, .mf-floor:not(.is-active):not(.has-route) svg { filter:grayscale(1); }
.campus-floor-label { position:absolute; left:2%; top:calc(50% + (2.5 - var(--floor)) * var(--gap)); transform:translateY(-50%); color:#879087; font-weight:800; pointer-events:none; }
.campus-floor-label.is-active { color:var(--gold); }
.campus-preview { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:14px; border:1px solid #414b43; border-radius:12px; background:#202723; }
.campus-preview small { display:block; color:#b8c2b9; letter-spacing:.1em; }
.campus-preview strong { font-size:20px; }
.campus-preview button { width:auto; }
.campus-levels { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:8px; margin-top:12px; }
.campus-levels button { background:#252c27; color:#d0d6d0; border:1px solid #414b43; padding:10px 4px; }
.campus-levels button[aria-pressed=true] { background:var(--gold); color:#151a17; }
.mf-floor .route-reveal { animation:none; stroke-dasharray:none; stroke-dashoffset:0; filter:drop-shadow(0 0 3px #ffbd23); }
@media(max-width:600px) { #mf-overview { padding:10px; } .campus-levels { grid-template-columns:repeat(2,1fr); } .campus-preview strong { font-size:16px; } }
@media(prefers-reduced-motion:reduce) { .mf-floor { transition:none; } }


/* Cross-floor route overlay: screen-aligned labels and directional trail. */
.mf-transition-overlay { position:absolute; inset:0; width:100%; height:100%; z-index:10; pointer-events:none; overflow:hidden; }
.mf-transition-flow { stroke-dasharray:7 7; animation:mf-flow .8s linear infinite; }
@keyframes mf-flow { to { stroke-dashoffset:-28; } }
.mf-transition-label { font:700 11px system-ui,sans-serif; fill:#fff1bf; paint-order:stroke; stroke:#171c19; stroke-width:4px; stroke-linejoin:round; }
.mf-transition-caption { font:600 10px system-ui,sans-serif; fill:#f4c44e; paint-order:stroke; stroke:#171c19; stroke-width:3px; }
@media(prefers-reduced-motion:reduce) { .mf-transition-flow { animation:none; } }


.route-preferences { margin: 12px 0; border: 0; padding: 0; }
.route-preferences legend { color: var(--muted); font-size: 13px; margin-bottom: 8px; }
.route-preferences label { display:flex; gap:9px; align-items:center; padding:10px; border:1px solid var(--border); border-radius:8px; margin-bottom:6px; cursor:pointer; }
.route-preferences label:has(input:checked) { border-color:var(--gold); background:#f4c44e12; }
.route-preferences input { accent-color:var(--gold); }
.route-preferences strong { display:block; color:#fff; }
#route-summary { border-top:1px solid var(--border); margin-top:14px; padding-top:12px; }
#route-summary ol { padding-left:22px; font-size:13px; }
#route-summary li { margin:8px 0; }
.walk-direction { animation:walk-direction 1.2s ease-in-out infinite alternate; }
@keyframes walk-direction { from {opacity:.45} to {opacity:1} }
@media(prefers-reduced-motion:reduce) { .walk-direction {animation:none;opacity:1} }
</style></head><body><div class="container">
    <!-- EXISTING NAVBAR -->

<?php //include __DIR__ . '/includes/navbar.php'; ?>
<header><!--<img src="assets/images/branding/ftmk-white.png" alt="Description of the image" width="200" height="100"><!--<div class="brand" aria-hidden="true">W</div>--><div><h1><?= e(APP_NAME) ?></h1><p>MULTI-FLOOR NAVIGATION</p></div></header>
<nav class="steps" aria-label="Navigation steps"><div class="step active">01 · Identify location</div><div class="step" id="step2">02 · Choose destination</div><div class="step" id="step3">03 · Get directions</div></nav>
<main class="layout"><aside class="sidebar">
<section class="card"><h2>1. Where are you?</h2><p>Upload a clear photo of a nearby room sign.</p><label for="imageInput">Room sign photo</label><input type="file" id="imageInput" accept="image/*"><img id="preview" alt="Uploaded room sign"><button id="scanButton" disabled>Locate from room sign</button><p id="status" aria-live="polite">Choose a photo to begin.</p><progress id="progressBar" value="0" max="100" aria-label="Recognition progress"></progress><div class="location"><span class="muted">Detected location</span><strong id="roomName">Not identified yet</strong><span id="floorLevel">--</span></div><p id="matchStatus" aria-live="polite"></p></section>
<section class="card"><h2>2. Where are you going?</h2><label for="destinationSelect">Destination</label><select id="destinationSelect" disabled><option value="">Choose a destination</option></select><fieldset class="route-preferences"><legend>Route preference</legend>
<label><input type="radio" name="route-preference" value="shortest" checked><span><strong>Recommended</strong>Lowest route cost</span></label>
<label><input type="radio" name="route-preference" value="lift"><span><strong>Lift only</strong>Avoid stairs between floors</span></label>
<label><input type="radio" name="route-preference" value="stairs"><span><strong>Stairs only</strong>Avoid lift transfers</span></label>
</fieldset><button id="routeButton" disabled>Find my path</button><p id="routeStatus" aria-live="polite"></p><section id="route-summary" hidden aria-live="polite"></section></section>
<details class="card"><summary>Technical details</summary><p>Recognized text</p><div id="recognizedText">No text recognized yet.</div><div class="result-row">Node ID <strong id="nodeId">--</strong></div><div class="result-row">SVG X <strong id="coordinateX">--</strong></div><div class="result-row">SVG Y <strong id="coordinateY">--</strong></div></details>
</aside><section class="navigation-map-section"><div class="map-header"><div><h2>Explore the faculty</h2><p id="viewer-caption">Level 1 · Indoor navigation</p></div><div class="map-actions"><button class="secondary" id="reset-map-view" type="button">Overview</button><button class="secondary" id="clear-route" type="button">Clear route</button></div></div>

<!--button level 1-4-->
<div class="mf-tabs" aria-label="Map view">

    <button type="button" data-view="3d">
        3D overview
    </button>

    <button type="button" data-view="1" aria-pressed="true">
        Level 1
    </button>

    <button type="button" data-view="2">
        Level 2
    </button>

    <button type="button" data-view="3">
        Level 3
    </button>

    <button type="button" data-view="4">
        Level 4
    </button>

</div>
<div class="map-zoom-tools" id="map-zoom-tools"><button type="button" class="secondary" id="zoom-minus" aria-label="Zoom out">−</button><output id="zoom-percent">100%</output><button type="button" class="secondary" id="zoom-plus" aria-label="Zoom in">+</button><button type="button" class="secondary" id="zoom-fit">Fit map</button><span class="muted">Scroll or pinch to zoom · Drag to move</span></div><div id="mf-controls" hidden><label>Rotation <input id="mf-rotation" type="range" min="-35" max="35" value="-12"></label><label>Tilt <input id="mf-tilt" type="range" min="20" max="65" value="48"></label><label>Zoom <input id="mf-zoom" type="range" min="60" max="110" value="85"></label><label>Floor gap <input id="mf-gap" type="range" min="10" max="20" value="16"></label><button type="button" id="mf-reset" class="secondary">Reset 3D</button></div><div id="mf-overview" hidden>
    <div class="campus-heading"><strong>◇ CAMPUS VISUALIZATION</strong><span>FTMK · 01–04</span></div>
    <div class="mf-stage">
        <?php for ($level = 1; $level <= 4; $level++): ?>
            <button class="mf-floor" type="button" data-preview-floor="<?= $level ?>"
                    style="--floor:<?= $level ?>" aria-label="Highlight Level <?= $level ?>" aria-pressed="false">
                <img src="assets/images/maps/floor-<?= $level ?>.svg" alt="Level <?= $level ?> floor plan">
            </button>
            <span class="campus-floor-label" data-floor-label="<?= $level ?>" style="--floor:<?= $level ?>">0<?= $level ?></span>
        <?php endfor; ?>
        <svg id="mf-transition-overlay" class="mf-transition-overlay" aria-hidden="true"></svg>
    </div>
    <div class="campus-preview">
        <div><small id="campus-preview-caption">FLOOR PREVIEW</small><strong id="campus-preview-level">Level 1</strong></div>
        <button type="button" id="campus-open-floor">Open 2D map</button>
    </div>
    <div class="campus-levels" aria-label="Explore levels">
        <?php for ($level = 1; $level <= 4; $level++): ?>
            <button type="button" data-preview-floor="<?= $level ?>" aria-pressed="false">Level <?= $level ?></button>
        <?php endfor; ?>
    </div>
</div>
<div id="mf-level2" hidden><div class="level2-canvas"><svg viewBox="0 0 1140 665" aria-label="Level 2 floor plan"><image href="assets/images/maps/floor-2.svg" width="1140" height="665"/></svg></div><p>Follow the highlighted route on Level 2.</p></div>


<!-- LEVEL 3 FLOOR PLAN -->
<div id="mf-level3" hidden>
    <div class="level3-canvas">
        <svg viewBox="0 0 1140 665"
             aria-label="Level 3 floor plan">

            <image href="assets/images/maps/floor-3.svg"
                   width="1140"
                   height="665"/>

        </svg>
    </div>
</div>

<!-- LEVEL 4 FLOOR PLAN -->
<div id="mf-level4" hidden>
    <div class="level4-canvas">
        <svg viewBox="0 0 1140 665"
             aria-label="Level 4 floor plan">

            <image href="assets/images/maps/floor-4.svg"
                   width="1140"
                   height="665"/>

        </svg>
    </div>
</div>

<div id="map-container"><?= $svgMarkup ?></div><div class="map-legend"><span><i class="dot" style="background:#087f75;border:1px solid white"></i>Starting location</span><span><i class="dot" style="background:#a23b58"></i>Destination</span><span><i class="route-key"></i>Follow the gold trail</span></div><p class="map-tip">Identify your location, select a destination, then follow the highlighted route. Numbered checkpoints mark selected turns, not live progress. Your location is based on the scanned sign, not live tracking.</p><section id="checkpoint-panel" class="checkpoint-panel" hidden><h2>Route checkpoints</h2><p class="muted">Select a point to inspect it. This does not update your location.</p><div id="checkpoint-buttons" class="checkpoint-buttons"></div><p id="checkpoint-info" aria-live="polite"></p></section></section></main></div>
<script src="navigation-update/js/routing.js?v=5"></script>
<script>

const imageInput = document.getElementById("imageInput");
const scanButton = document.getElementById("scanButton");
const preview = document.getElementById("preview");
const status = document.getElementById("status");
const progressBar = document.getElementById("progressBar");

let previewURL = null;
let currentNode = null;
let savedNavigationData = null;
const destinationSelect = document.getElementById("destinationSelect");
const routeButton = document.getElementById("routeButton");
const routeStatus = document.getElementById("routeStatus");
const mapSvg = document.querySelector("#map-container svg");

//use to find SVG to draw router/location marker in certain level
function getFloorSvg(floor) {

    const floorNumber = Number(floor);

    const floorSelectors = {
        1: "#map-container svg",
        2: "#mf-level2 svg",
        3: "#mf-level3 svg",
        4: "#mf-level4 svg"
    };

    const selector = floorSelectors[floorNumber];

    return selector
        ? document.querySelector(selector)
        : null;
}

const originalViewBox = mapSvg ? Array.from([mapSvg.viewBox.baseVal.x, mapSvg.viewBox.baseVal.y, mapSvg.viewBox.baseVal.width, mapSvg.viewBox.baseVal.height]) : [0,0,1140,665];


function setMapView(view) {

    view = String(view);

    const floorContainers = {
        1: "map-container",
        2: "mf-level2",
        3: "mf-level3",
        4: "mf-level4"
    };

    // Show or hide floor maps
    Object.entries(floorContainers)
        .forEach(([floor, id]) => {

            document.getElementById(id).hidden =
                view !== floor;

        });

    // Show 3D overview
    document.getElementById("mf-overview").hidden =
        view !== "3d";

    // Show 3D controls
    document.getElementById("mf-controls").hidden =
        view !== "3d";

    // Show 2D zoom controls
    document.getElementById("map-zoom-tools").hidden =
        view === "3d";

    // Update selected floor button
    document.querySelectorAll(".mf-tabs button")
        .forEach(button => {

            button.setAttribute(
                "aria-pressed",
                String(button.dataset.view === view)
            );

        });

    if (view === "3d") {
        update3DRoute();
    } else {
        selectPreviewFloor(Number(view));
    }

    // Update viewer caption
    document.getElementById("viewer-caption").textContent =
        view === "3d"
            ? "3D overview · Explore all floors"
            : `Level ${view} · Indoor navigation`;
}
// 3D overview controls and floor selection
let previewFloor = 1;
const stage = document.querySelector(".mf-stage");
const transitionOverlay = document.getElementById("mf-transition-overlay");
let activeTransitions = [];
let transitionFrame = 0;
let transitionUntil = 0;

// Project a graph coordinate through the same CSS transform as its floor.
function projectTransitionNode(node) {
    const floor = stage.querySelector(`.mf-floor[data-preview-floor="${node.floor}"]`);
    const svg = floor?.querySelector("svg");
    if (!svg || !floor.offsetWidth || !svg.clientWidth) return null;
    const v = svg.viewBox.baseVal;
    const scale = Math.min(svg.clientWidth / v.width, svg.clientHeight / v.height);
    const x = (Number(node.x) - v.x) * scale + (svg.clientWidth - v.width * scale) / 2;
    const y = (Number(node.y) - v.y) * scale + (svg.clientHeight - v.height * scale) / 2;
    const style = getComputedStyle(floor);
    const [ox, oy] = style.transformOrigin.split(" ").map(parseFloat);
    const matrix = new DOMMatrix(style.transform === "none" ? undefined : style.transform);
    const point = new DOMPoint(x - ox, y - oy).matrixTransform(matrix);
    return { x: floor.offsetLeft + ox + point.x, y: floor.offsetTop + oy + point.y };
}

function drawFloorTransitions() {
    transitionOverlay.replaceChildren();
    if (!activeTransitions.length || !stage.clientWidth || !stage.clientHeight) return;
    const w = stage.clientWidth, h = stage.clientHeight;
    transitionOverlay.setAttribute("viewBox", `0 0 ${w} ${h}`);
    activeTransitions.forEach(({from, to, type}, index) => {
        const a = projectTransitionNode(from), b = projectTransitionNode(to);
        if (!a || !b || ![a.x,a.y,b.x,b.y].every(Number.isFinite)) return;
        const group = svgElement("g", {});
        const line = {x1:a.x,y1:a.y,x2:b.x,y2:b.y, "stroke-linecap":"round"};
        group.append(svgElement("line", {...line, stroke:"#fab61a", "stroke-width":12, opacity:.18}));
        group.append(svgElement("line", {...line, stroke:"#382b14", "stroke-width":5}));
        group.append(svgElement("line", {...line, stroke:"#ffd15c", "stroke-width":3, class:"mf-transition-flow"}));
        for (const p of [a,b]) group.append(svgElement("circle", {cx:p.x,cy:p.y,r:4,fill:"#ffd15c",stroke:"#fff1bf","stroke-width":1}));
        const angle = Math.atan2(b.y-a.y,b.x-a.x)*180/Math.PI;
        const mx = (a.x+b.x)/2, my = (a.y+b.y)/2;
        group.append(svgElement("path", {d:"M -6 -5 L 1 0 L -6 5",transform:`translate(${mx} ${my}) rotate(${angle})`,fill:"none",stroke:"#fff1bf","stroke-width":2.5,"stroke-linecap":"round","stroke-linejoin":"round"}));
        const name = String(from.label || (type === "stairs" ? "Stairs" : "Lift")).replace(/\s*[-–—]?\s*level\s*\d+\s*$/i, "").trim();
        const right = mx < w * .60;
        const lx = Math.max(8, Math.min(w-8, mx + (right ? 13 : -13)));
        const ly = Math.max(15, Math.min(h-22, my-5));
        const label = svgElement("text", {x:lx,y:ly,class:"mf-transition-label","text-anchor":right?"start":"end"});
        label.textContent = `${index+1}. ${name}`;
        const caption = svgElement("text", {x:lx,y:ly+13,class:"mf-transition-caption","text-anchor":right?"start":"end"});
        caption.textContent = `${to.floor > from.floor ? "Up" : "Down"} to Level ${to.floor}`;
        group.append(label,caption);
        transitionOverlay.append(group);
    });
}

// Follow the floor transform throughout its CSS transition, then stop.
function refreshFloorTransitions() {
    transitionUntil = performance.now() + 380;
    if (transitionFrame) return;
    function tick(now) {
        transitionFrame = 0;
        drawFloorTransitions();
        if (activeTransitions.length && stage.clientWidth && now < transitionUntil) {
            transitionFrame = requestAnimationFrame(tick);
        }
    }
    transitionFrame = requestAnimationFrame(tick);
}
new ResizeObserver(refreshFloorTransitions).observe(stage);

const controls = [["rotation", "deg", -12], ["tilt", "deg", 48], ["zoom", "", 85], ["gap", "%", 16]];

function selectPreviewFloor(floor) {
    previewFloor = Number(floor);
    document.querySelectorAll("[data-preview-floor]").forEach(button => {
        const active = Number(button.dataset.previewFloor) === previewFloor;
        button.classList.toggle("is-active", active);
        button.setAttribute("aria-pressed", String(active));
    });
    document.querySelectorAll("[data-floor-label]").forEach(label => {
        label.classList.toggle("is-active", Number(label.dataset.floorLabel) === previewFloor);
    });
    document.getElementById("campus-preview-level").textContent = `Level ${previewFloor}`;
    document.getElementById("campus-preview-caption").textContent =
        getFloorSvg(previewFloor)?.querySelector("#navigation-route, .multi-route") ? "NAVIGATION PREVIEW" : "FLOOR PREVIEW";
}

document.querySelectorAll("[data-view]").forEach(button => {
    button.addEventListener("click", () => setMapView(button.dataset.view));
});
document.querySelectorAll("[data-preview-floor]").forEach(button => {
    button.addEventListener("click", () => selectPreviewFloor(button.dataset.previewFloor));
});
document.getElementById("campus-open-floor").addEventListener("click", () => {
    setMapView(String(previewFloor));
    document.getElementById("zoom-percent").value = Math.round(1140 / getFloorSvg(previewFloor).viewBox.baseVal.width * 100) + "%";
});
function update3D() {
    controls.forEach(([name, unit]) => {
        const value = Number(document.getElementById("mf-" + name).value);
        stage.style.setProperty("--" + name, (name === "zoom" ? value / 100 : value) + unit);
    });
    refreshFloorTransitions();
}
controls.forEach(([name]) => document.getElementById("mf-" + name).addEventListener("input", update3D));
document.getElementById("mf-reset").addEventListener("click", () => {
    controls.forEach(([name, unit, value]) => document.getElementById("mf-" + name).value = value);
    update3D();
});
update3D();
selectPreviewFloor(1);

const checkpointPanel = document.getElementById("checkpoint-panel");
const checkpointButtons = document.getElementById("checkpoint-buttons");
const checkpointInfo = document.getElementById("checkpoint-info");
function svgElement(tag, attrs) {
    const el = document.createElementNS("http://www.w3.org/2000/svg", tag);
    for (const [key,value] of Object.entries(attrs)) el.setAttribute(key,value);
    return el;
}
function selectCheckpoint(index, description) {
    checkpointButtons.querySelectorAll("button").forEach((button,i)=>button.setAttribute("aria-pressed", String(i===index)));
    mapSvg?.querySelectorAll(".checkpoint-hit").forEach(el=>el.classList.toggle("selected", Number(el.dataset.index)===index));
    checkpointInfo.textContent=description;
}
function addCheckpointButton(label, description) {
    const index=checkpointButtons.children.length;
    const button=document.createElement("button");
    button.type="button"; button.textContent=label; button.setAttribute("aria-pressed","false");
    button.addEventListener("click",()=>selectCheckpoint(index,description));
    checkpointButtons.appendChild(button);
    return index;
}

function clearRoute() {
    const summary = document.getElementById("route-summary");
    summary.hidden = true;
    summary.replaceChildren();
    activeTransitions = [];
    transitionOverlay.replaceChildren();

    checkpointPanel.hidden = true;
    checkpointButtons.replaceChildren();
    checkpointInfo.textContent = "";

    [1, 2, 3, 4].forEach(floor => {

        const svg = getFloorSvg(floor);

        if (!svg) return;

        svg.querySelectorAll("#navigation-route, .multi-route").forEach(el => el.remove());

        svg.querySelectorAll("#destination-marker, .multi-marker").forEach(el => el.remove());

    });

    update3DRoute();
    routeStatus.textContent = "";

    document.getElementById("step3")
        .classList.remove("active");

}

function resetLocationState() {
    currentNode = null;
    savedNavigationData = null;
    destinationSelect.innerHTML = '<option value="">Choose a destination</option>';
    destinationSelect.disabled = true;
    routeButton.disabled = true;
    [1, 2, 3, 4].forEach(floor => getFloorSvg(floor)?.querySelector("#user-location")?.remove());
    document.getElementById("step2").classList.remove("active");
    clearRoute();
}
document.getElementById("reset-map-view").addEventListener("click", () => {
    if (!document.getElementById("mf-overview").hidden) document.getElementById("mf-reset").click();
    else document.getElementById("zoom-fit").click();
});
document.getElementById("clear-route").addEventListener("click", clearRoute);

// Display uploaded image
imageInput.addEventListener("change", function () {

    const file = imageInput.files[0];

    if (previewURL) {
        URL.revokeObjectURL(previewURL);
        previewURL = null;
    }

    resetLocationState();
    clearLocation();
    if (!file) {
        status.textContent = "Choose a photo to begin.";
        preview.style.display = "none";
        scanButton.disabled = true;
        return;
    }

    previewURL = URL.createObjectURL(file);

    preview.src = previewURL;
    preview.style.display = "block";

    scanButton.disabled = false;
    status.textContent = "Image ready for recognition.";

    clearLocation();
});

// Normalize text before comparison
function normalizeText(text) {

    return String(text || "")
        .normalize("NFKC")
        .toLowerCase()
        .replace(/[^\p{L}\p{N}]+/gu, " ")
        .replace(/\s+/g, " ")
        .trim();
}

// Clear previous location result
function clearLocation() {

    [
        "roomName",
        "floorLevel",
        "nodeId",
        "coordinateX",
        "coordinateY"
    ].forEach(id => {
        document.getElementById(id).textContent = id === "roomName" ? "Not identified yet" : "--";
    });

    document.getElementById("matchStatus").textContent = "";
    document.getElementById("recognizedText").textContent =
        "No text recognized yet.";

    progressBar.value = 0;
}

// Retrieve saved navigation graph

async function loadNavigationData() {

    const floors = [1, 2, 3, 4];

    const floorGraphs = await Promise.all(

        floors.map(async floor => {

            const jsonPath =
                `navigation-update/data/floor-${floor}-navigation.json`;

            const response = await fetch(jsonPath, {
                cache: "no-store"
            });

            if (!response.ok) {

                throw new Error(
                    `Unable to load Level ${floor}: HTTP ${response.status}`
                );

            }

            const data = await response.json();

            if (
                !Array.isArray(data.nodes) ||
                !Array.isArray(data.edges) ||
                data.floor !== floor
            ) {

                throw new Error(
                    `Invalid navigation data for Level ${floor}`
                );

            }

            console.log(`Level ${floor} loaded:`, data);

            return data;

        })

    );

    // Combine all floor graphs using routing.js
    const combinedGraph = combineFloorGraphs(floorGraphs);

    console.log("Combined navigation graph:", combinedGraph);

    return combinedGraph;

}


// Find matching room using saved node labels

function findMatchingNodes(text, navigationData) {

    const recognized = normalizeText(text);

    if (!recognized) return [];

    // Ignore spacing differences caused by OCR
    const compactRecognized = recognized.replace(/\s+/g, "");

    // Only match valid room entrances
    const candidates = navigationData.nodes.filter(node =>
        node.type === "door" &&
        normalizeText(node.label || "") !== ""
    );

    // 1. Exact text matching
    const exactMatches = candidates.filter(node =>
        normalizeText(node.label) === recognized
    );

    if (exactMatches.length > 0) {
        return exactMatches;
    }

    // 2. Match text without spaces
    const compactMatches = candidates.filter(node => {

        const compactLabel = normalizeText(node.label)
            .replace(/\s+/g, "");

        return compactLabel === compactRecognized;
    });

    if (compactMatches.length > 0) {
        return compactMatches;
    }

    // 3. Match room name within recognized text
    return candidates.filter(node => {

        const label = normalizeText(node.label);

        return (" " + recognized + " ")
            .includes(" " + label + " ");
    });
}


// Display matching node information
function displayLocation(node, floor) {

    document.getElementById("roomName")
        .textContent = node.label;

    document.getElementById("floorLevel")
        .textContent = "Level " + floor;

    document.getElementById("nodeId")
        .textContent = node.id;

    document.getElementById("coordinateX")
        .textContent = node.x;

    document.getElementById("coordinateY")
        .textContent = node.y;

    const matchStatus =
        document.getElementById("matchStatus");

    matchStatus.textContent =
        "Matching room found. Confirm that this is your location.";

    matchStatus.className = "success";
}

// Start OCR recognition
scanButton.addEventListener("click", async function () {
    resetLocationState();

    destinationSelect.innerHTML =
        '<option value="">-- Select Destination --</option>';

    routeButton.disabled = true;
    routeStatus.textContent = "";
    const file = imageInput.files[0];

    if (!file) {
        return;
    }

    let worker = null;

    clearLocation();

    scanButton.disabled = true;
    imageInput.disabled = true;

    status.textContent = "Preparing to identify your location...";

    try {

        // Load existing navigation JSON
        const navigationData = await loadNavigationData();

        // Initialize Tesseract OCR
        worker = await Tesseract.createWorker(
            "eng",
            1,
            {
                logger: message => {

                    if (message.status === "recognizing text") {

                        const percentage = Math.round(
                            message.progress * 100
                        );

                        progressBar.value = percentage;

                        status.textContent =
                            "Identifying your location... " +
                            percentage + "%";
                    }
                }
            }
        );

        // Recognize uploaded image
        const result = await worker.recognize(file);

        const recognizedText = result.data.text;

        document.getElementById("recognizedText")
            .textContent = recognizedText || "No text detected.";

        status.textContent = "Searching navigation data...";

        // Match recognized text with saved nodes
        const matches = findMatchingNodes(
            recognizedText,
            navigationData
        );
        

        if (matches.length === 1) {
            currentNode = matches[0];
            savedNavigationData = navigationData;

            displayLocation(
                currentNode,
                currentNode.floor
            );

        populateDestinations(navigationData);
        setMapView(String(currentNode.floor));
        showUserLocation(currentNode);

            status.textContent = "Location identified. Choose your destination next.";
            destinationSelect.disabled = false;
            document.getElementById("step2").classList.add("active");

        } else if (matches.length > 1) {

            status.textContent =
                "Multiple matching rooms found. " +
                "Please upload a clearer sign.";

            document.getElementById("matchStatus")
                .textContent = matches
                    .map(node => node.label)
                    .join(", ");

        } else {

            status.textContent =
                "No matching room found.";

            document.getElementById("matchStatus")
                .textContent =
                    "Try a clearer photo showing the full room name.";
        }

        progressBar.value = 100;

    } catch (error) {

        status.textContent = "Unable to identify your location. Please try again.";

        console.error(error);

    } finally {

        if (worker) {
            try {
                await worker.terminate();
            } catch (error) {
                console.error(error);
            }
        }

        scanButton.disabled = false;
        imageInput.disabled = false;
    }
});
//automatically enable Show Route button depending on wether the current location & destination have been selected
// Enable Show Route button when destination is selected
destinationSelect.addEventListener("change", () => {
    clearRoute();

    routeButton.disabled =
        !currentNode || !destinationSelect.value;

});


function routePreference() {
    return document.querySelector('input[name="route-preference"]:checked')?.value || "shortest";
}
document.querySelectorAll('input[name="route-preference"]').forEach(input => {
    input.addEventListener("change", clearRoute);
});

// Generate route when Show Route button is clicked
routeButton.addEventListener("click", () => {

    // Check current location
    if (!currentNode || !savedNavigationData) {

        alert("Please recognize your current location first.");
        return;

    }

    // Retrieve selected destination
    const destinationId = destinationSelect.value;

    if (!destinationId) {

        alert("Please select a destination.");
        return;

    }

    clearRoute();
    const preference = routePreference();
    const route = findRoute(currentNode.id, destinationId, savedNavigationData, preference);

    // Check whether a route exists
    if (route.length === 0) {

        routeStatus.textContent =
            preference === "shortest" ? "No walking route is available to this destination." : `No ${preference === "lift" ? "lift-only" : "stairs-only"} route is available. Try another preference.`;

        return;

    }

    // Display generated route
    routeStatus.textContent =
        "Route ready. Follow the gold path to your destination.";
    document.getElementById("step3").classList.add("active");

    console.log("Current location:", currentNode.id);
    console.log("Destination:", destinationId);
    console.log("Generated route:", route);
    // Display navigation route on SVG
    const segments = splitRouteByFloor(
        route,
        savedNavigationData
    );

    console.log("Floor route segments:", segments);

    displayMultiFloorRoute(segments);

});

// ==========================================
// AUTOMATIC ZOOM TO GENERATED ROUTE
// ==========================================

function autoZoomToRoute(route, navigationData) {

    const svg = document.querySelector("#map-container svg");

    if (!svg) return;

    // Retrieve all nodes involved in the route
    const routeNodes = route.map(id =>
        navigationData.nodes.find(node => node.id === id)
    ).filter(Boolean);

    if (routeNodes.length === 0) return;

    // Retrieve route coordinates
    const xCoordinates = routeNodes.map(node => node.x);
    const yCoordinates = routeNodes.map(node => node.y);

    // Add space around the route
    const padding = 60;

    const minX = Math.min(...xCoordinates) - padding;
    const minY = Math.min(...yCoordinates) - padding;

    const maxX = Math.max(...xCoordinates) + padding;
    const maxY = Math.max(...yCoordinates) + padding;

    // Calculate zoom area
    const width = maxX - minX;
    const height = maxY - minY;

    // Automatically focus on the route
    animateViewBox(svg, [
        minX,
        minY,
        width,
        height
    ]);

}
// ==========================================
// SMOOTH SVG ZOOM ANIMATION
// ==========================================

let zoomAnimationFrame = null;

function animateViewBox(svg, targetViewBox) {

    // Cancel previous zoom animation
    if (zoomAnimationFrame !== null) {
        cancelAnimationFrame(zoomAnimationFrame);
    }

    const current = svg.viewBox.baseVal;

    const startViewBox = [
        current.x,
        current.y,
        current.width,
        current.height
    ];

    const duration = 1000;
    const startTime = performance.now();

    function animate(currentTime) {

        const progress = Math.min(
            (currentTime - startTime) / duration,
            1
        );

        // Smooth acceleration and deceleration
        const ease = progress * progress *
            (3 - 2 * progress);

        const animatedViewBox = startViewBox.map(
            (value, index) =>
                value +
                (targetViewBox[index] - value) * ease
        );

        svg.setAttribute(
            "viewBox",
            animatedViewBox.join(" ")
        );

        if (progress < 1) {

            zoomAnimationFrame =
                requestAnimationFrame(animate);

        } else {

            zoomAnimationFrame = null;

        }

    }

    zoomAnimationFrame =
        requestAnimationFrame(animate);

}

function showUserLocation(node) {

    const svg = getFloorSvg(node.floor ?? 1);

    if (!svg) {
        console.error("SVG map not found.");
        return;
    }

    // Remove previous location marker
    const oldMarker = svg.querySelector("#user-location");

    if (oldMarker) {
        oldMarker.remove();
    }

    // Create new location marker
    const marker = document.createElementNS(
        "http://www.w3.org/2000/svg",
        "circle"
    );

    marker.setAttribute("id", "user-location");
    marker.setAttribute("cx", node.x);
    marker.setAttribute("cy", node.y);
    marker.setAttribute("r", "8");
    marker.setAttribute("fill", "#087F75");
    marker.setAttribute("stroke", "#FFFFFF");
    marker.setAttribute("stroke-width", "3");
    marker.setAttribute("pointer-events", "none");

    const locationGroup = document.createElementNS("http://www.w3.org/2000/svg", "g");
    locationGroup.setAttribute("id", "user-location");
    locationGroup.setAttribute("pointer-events", "none");
    marker.removeAttribute("id");
    const center = document.createElementNS("http://www.w3.org/2000/svg", "circle");
    for (const [k,v] of Object.entries({cx:node.x,cy:node.y,r:2.5,fill:"white"})) center.setAttribute(k,v);
    const ring=svgElement("circle",{cx:node.x,cy:node.y,r:12,fill:"#087F75",class:"beacon-ring"});
    const label=svgElement("text",{x:node.x,y:Number(node.y)-13,class:"map-label",stroke:"#087F75"});
    label.textContent="YOU ARE HERE";
    locationGroup.append(ring,marker,center,label);
    svg.appendChild(locationGroup);
}
function populateDestinations(navigationData) {

    destinationSelect.innerHTML =
        '<option value="">-- Select Destination --</option>';

    const rooms = navigationData.nodes.filter(node => node.type === "door" && node.label && node.id !== currentNode?.id);

    rooms.sort((a, b) =>
        a.label.localeCompare(b.label)
    );

    rooms.forEach(room => {

        const option = document.createElement("option");

        option.value = room.id;
        option.textContent = `${room.label} — Level ${room.floor}`;
        destinationSelect.appendChild(option);

    });

    routeButton.disabled = true;
}

function update3DRoute() {

    const floors = [1, 2, 3, 4].map(floor => ({
        floor,
        selector: `.mf-floor[data-preview-floor="${floor}"]`
    }));

    floors.forEach(({ floor, selector }) => {

        const source = getFloorSvg(floor);
        const target = document.querySelector(selector);

        if (!source || !target) return;

        const clonedSvg = source.cloneNode(true);

        // Display the entire floor in 3D
        clonedSvg.setAttribute(
            "viewBox",
            floor === 1 ? originalViewBox.join(" ") : "0 0 1140 665"
        );

        clonedSvg.style.width = "100%";
        clonedSvg.style.height = "auto";
        clonedSvg.style.display = "block";
        clonedSvg.style.pointerEvents = "none";

        // Prevent duplicate SVG IDs
        const prefix = `overview-f${floor}-`;
        const ids = new Map();

        clonedSvg.querySelectorAll("[id]").forEach(el => {
            ids.set(el.id, prefix + el.id);
            el.id = prefix + el.id;
        });

        clonedSvg.querySelectorAll("*").forEach(el => {
            Array.from(el.attributes).forEach(attr => {
                let value = attr.value;

                ids.forEach((newId, oldId) => {
                    value = value.replaceAll(
                        `url(#${oldId})`,
                        `url(#${newId})`
                    );

                    if (value === `#${oldId}`) {
                        value = `#${newId}`;
                    }
                });

                if (value !== attr.value) {
                    el.setAttribute(attr.name, value);
                }
            });
        });

        clonedSvg.removeAttribute("id");
        target.classList.toggle("has-route", Boolean(source.querySelector("#navigation-route, .multi-route")));
        target.replaceChildren(clonedSvg);

    });
    selectPreviewFloor(previewFloor);
    refreshFloorTransitions();

}

function displayMultiFloorRoute(segments) {

    clearRoute();

    // Only show actual cross-floor edges traversed by Dijkstra, in route order.
    activeTransitions = segments.slice(0, -1).flatMap((segment, index) => {
        const from = segment.nodes.at(-1);
        const to = segments[index + 1].nodes[0];
        if (!from || !to) return [];
        const edge = savedNavigationData?.edges.find(e =>
            ["stairs", "lift"].includes(e.type) &&
            ((e.from === from.id && e.to === to.id) ||
             (e.from === to.id && e.to === from.id))
        );
        return edge ? [{from, to, type:edge.type}] : [];
    });

    segments.forEach((segment, index) => {

        const svg = getFloorSvg(segment.floor);

        if (!svg) return;

        const isLast = index === segments.length - 1;

        const points = segment.nodes.map(node =>
            `${node.x},${node.y}`
        ).join(" ");

        const group = svgElement("g", {
            class: "multi-route",
            "pointer-events": "none"
        });

        // Draw route outline and gold trail
        for (const [color, width] of [
            ["#342B17", 8],
            ["#F4C44E", 5]
        ]) {

            const line = svgElement("polyline", {
                points: points,
                fill: "none",
                stroke: color,
                "stroke-width": width,
                "stroke-linecap": "round",
                "stroke-linejoin": "round",
                pathLength: 100,
                class: "route-reveal"
            });

            group.appendChild(line);

        }

        // Direction chevrons follow each actual walking edge.
        for (let i = 1; i < segment.nodes.length; i++) {
            const a = segment.nodes[i - 1], b = segment.nodes[i];
            const dx = b.x - a.x, dy = b.y - a.y;
            const length = Math.hypot(dx, dy);
            if (length < 18) continue;
            const count = Math.max(1, Math.floor(length / 42));
            for (let j = 1; j <= count; j++) {
                const t = j / (count + 1);
                const arrow = svgElement("path", {
                    d: "M -4 -3 L 2 0 L -4 3", fill: "none", stroke: "#342B17",
                    "stroke-width": 2, "stroke-linecap": "round", "stroke-linejoin": "round",
                    class: "walk-direction",
                    transform: `translate(${Number(a.x)+dx*t} ${Number(a.y)+dy*t}) rotate(${Math.atan2(dy,dx)*180/Math.PI})`
                });
                arrow.style.animationDelay = `${-j * .15}s`;
                group.appendChild(arrow);
            }
        }
        if (segment.nodes.length === 1) {
            const point = segment.nodes[0];
            group.appendChild(svgElement("circle", {cx: point.x, cy: point.y, r: 6, fill: "#F4C44E"}));
        }
        svg.appendChild(group);

        // Last node on this floor
        const end = segment.nodes.at(-1);

        const marker = svgElement("g", {
            class: "multi-marker"
        });

        const color = isLast ? "#A23B58" : "#3575BF";
        const connector = end.type === "stairs" ? "STAIRS" : "LIFT";

        if (isLast) {
            const pin = svgElement("g", {transform:`translate(${end.x} ${end.y})`});
            pin.append(svgElement("path", {d:"M0 0 C-5 -7 -13 -14 -13 -23 A13 13 0 0 1 13 -23 C13 -14 5 -7 0 0Z", fill:color, stroke:"white", "stroke-width":2}), svgElement("circle", {cx:0,cy:-23,r:4,fill:"white"}));
            marker.appendChild(pin);
        } else marker.appendChild(svgElement("circle", {
            cx: end.x,
            cy: end.y,
            r: 8,
            fill: color,
            stroke: "white",
            "stroke-width": 2
        }));

        const label = svgElement("text", {
            x: end.x,
            y: end.y - (isLast ? 40 : 14),
            class: "map-label",
            stroke: color
        });

        label.textContent = isLast
            ? "DESTINATION"
            : `TAKE ${connector} TO LEVEL ${segments[index + 1].floor}`;

        marker.appendChild(label);

        svg.appendChild(marker);

    });

    // Show the user's actual starting location
    showUserLocation(currentNode);

    // Open the starting floor
    const involvedFloors = new Set(
        segments.map(segment => segment.floor)
    );

    if (involvedFloors.size > 1) {

        selectPreviewFloor(segments[0].floor);
        setMapView("3d");

    } else {

        setMapView(String(segments[0].floor));

    }

    // Describe every floor transition in route order.
    const instructions = segments.slice(0, -1).map((segment, index) => {
        const end = segment.nodes.at(-1);
        const nextFloor = segments[index + 1].floor;
        const direction = nextFloor > segment.floor ? "up" : "down";
        const name = end.label || (end.type === "stairs" ? "stairs" : "lift");
        return `Level ${segment.floor}: follow the gold path to ${name}, then go ${direction} to Level ${nextFloor}.`;
    });
    instructions.push(`Level ${segments.at(-1).floor}: follow the gold path to your destination.`);
    const merged = [];
    const key = n => String(n.label || n.type).replace(/\s*[-–—]?\s*level\s*\d+\s*$/i, "").trim();
    activeTransitions.forEach((t, i) => {
        const previous = merged.at(-1);
        const direction = Math.sign(t.to.floor - t.from.floor);
        if (previous && previous.type === t.type && previous.name.toLowerCase() === key(t.from).toLowerCase() && previous.endId === t.from.id && previous.direction === direction) {
            previous.to = t.to.floor;
            previous.endId = t.to.id;
        } else {
            merged.push({name:key(t.from), type:t.type, from:t.from.floor, to:t.to.floor, endId:t.to.id, direction});
        }
    });
    const concise = merged.map(t => `Level ${t.from}: follow the gold path to ${t.name}, then go ${t.direction > 0 ? "up" : "down"} to Level ${t.to}.`);
    concise.push(instructions.at(-1));
    routeStatus.textContent = concise.join(" ");
    const summary = document.getElementById("route-summary");
    const heading = document.createElement("h2");
    heading.textContent = "Route summary";
    const meta = document.createElement("p");
    const methods = [...new Set(activeTransitions.map(t => t.type === "lift" ? "Lift" : "Stairs"))];
    meta.textContent = `${methods.join(" + ") || "Walking"} · ${activeTransitions.length} floor transfer(s)`;
    const list = document.createElement("ol");
    const start = segments[0].nodes[0], end = segments.at(-1).nodes.at(-1);
    for (const text of [`Start: ${start.label} — Level ${start.floor}`, ...concise.slice(0,-1), `Destination: ${end.label} — Level ${end.floor}`]) {
        const li = document.createElement("li"); li.textContent = text; list.appendChild(li);
    }
    summary.replaceChildren(heading, meta, list);
    summary.hidden = false;
    checkpointPanel.hidden = false;
    segments.forEach((segment, index) => {
        const description = instructions[index];
        const button = document.createElement("button");
        button.type = "button";
        button.textContent = `${index + 1}. Level ${segment.floor}`;
        button.addEventListener("click", () => {
            setMapView(String(segment.floor));
            checkpointInfo.textContent = description;
        });
        checkpointButtons.appendChild(button);
    });
    checkpointInfo.textContent = instructions[0];

    document.getElementById("step3")
        .classList.add("active");

}

function drawRoute(route, navigationData) {

    const svg = document.querySelector("#map-container svg");

    if (!svg) {
        console.error("SVG map not found.");
        return;
    }

    // Remove previous navigation route
    svg.querySelectorAll("#navigation-route, .multi-route").forEach(el => el.remove());

    // Remove previous destination marker
    svg.querySelectorAll("#destination-marker, .multi-marker").forEach(el => el.remove());

    // Retrieve coordinates from JSON
    const routeNodes = route.map(id =>
        navigationData.nodes.find(node => node.id === id)
    );

    if (routeNodes.some(node => !node)) {
        console.error("Invalid route node.");
        return;
    }

    if (routeNodes.length === 0) return;

    const points = routeNodes.map(node =>
        `${node.x},${node.y}`
    ).join(" ");

    // Keep the original graph geometry; round the stroke, not the path.
    const ns = "http://www.w3.org/2000/svg";
    const group = document.createElementNS(ns, "g");
    group.setAttribute("id", "navigation-route");
    group.setAttribute("pointer-events", "none");
    for (const [color, width] of [["#342B17", 8], ["#F4C44E", 5]]) {
        const line = document.createElementNS(ns, "polyline");
        for (const [key, value] of Object.entries({
            points, fill: "none", stroke: color, "stroke-width": width,
            "stroke-linecap": "round", "stroke-linejoin": "round",
            pathLength: 100, class: "route-reveal"
        })) line.setAttribute(key, value);
        group.appendChild(line);
    }
    const arrows = document.createElementNS(ns, "g");
    arrows.setAttribute("class", "route-arrows");
    for (let i = 1; i < routeNodes.length; i++) {
        const a = routeNodes[i - 1], b = routeNodes[i];
        const dx = b.x - a.x, dy = b.y - a.y;
        const length = Math.hypot(dx, dy);
        if (length < 18) continue;
        const count = Math.max(1, Math.floor(length / 35));
        for (let j = 1; j <= count; j++) {
            const t = j / (count + 1);
            const arrow = document.createElementNS(ns, "path");
            arrow.setAttribute("d", "M -2 -1.5 L 1 0 L -2 1.5");
            arrow.setAttribute("transform", `translate(${Number(a.x) + dx*t} ${Number(a.y) + dy*t}) rotate(${Math.atan2(dy,dx)*180/Math.PI})`);
            arrow.setAttribute("fill", "none");
            arrow.setAttribute("stroke", "#342B17");
            arrow.setAttribute("stroke-width", "1.2");
            arrow.setAttribute("stroke-linecap", "round");
            arrow.setAttribute("stroke-linejoin", "round");
            arrows.appendChild(arrow);
        }
    }
    // Number only significant bends, with spacing to avoid crowded labels.
    checkpointButtons.replaceChildren();
    checkpointPanel.hidden=false;
    const startDescription="Starting point: "+routeNodes[0].label+" (last scanned location).";
    addCheckpointButton("Start",startDescription);
    let checkpoint = 0;
    let last = routeNodes[0];
    for (let i = 1; i < routeNodes.length - 1; i++) {
        const a = routeNodes[i-1], b = routeNodes[i], c = routeNodes[i+1];
        const ux=b.x-a.x, uy=b.y-a.y, vx=c.x-b.x, vy=c.y-b.y;
        const angle=Math.abs(Math.atan2(ux*vy-uy*vx, ux*vx+uy*vy));
        if (angle < Math.PI/5 || Math.hypot(b.x-last.x,b.y-last.y)<24 || Math.hypot(b.x-routeNodes.at(-1).x,b.y-routeNodes.at(-1).y)<24) continue;
        const badge=document.createElementNS(ns,"circle");
        for(const [k,v] of Object.entries({cx:b.x,cy:b.y,r:5.5,fill:"#F4C44E",stroke:"#342B17","stroke-width":1.3})) badge.setAttribute(k,v);
        const label=document.createElementNS(ns,"text");
        label.setAttribute("x",b.x); label.setAttribute("y",b.y);
        label.setAttribute("class","checkpoint-label"); label.textContent=++checkpoint;
        const description="Checkpoint "+checkpoint+": "+(b.label ? b.label+" — " : "")+"follow the gold trail through this turn.";
        const index=addCheckpointButton(String(checkpoint).padStart(2,"0"),description);
        const hit=svgElement("g",{class:"checkpoint-hit",tabindex:0,role:"button","aria-label":description});
        hit.dataset.index=index;
        hit.append(badge,label);
        hit.addEventListener("click",()=>selectCheckpoint(index,description));
        hit.addEventListener("keydown",event=>{if(event.key==="Enter"||event.key===" "){event.preventDefault();selectCheckpoint(index,description);}});
        arrows.append(hit); last=b;
    }
    group.appendChild(arrows);
    svg.appendChild(group);

    // Get destination node
    const destination = routeNodes[routeNodes.length - 1];

    const marker=svgElement("g",{id:"destination-marker",transform:`translate(${destination.x} ${destination.y})`,"pointer-events":"none"});
    marker.append(svgElement("path",{d:"M0 0 C-4 -6 -10 -10 -10 -17 A10 10 0 0 1 10 -17 C10 -10 4 -6 0 0Z",fill:"#A23B58",stroke:"white","stroke-width":1.5}));
    marker.append(svgElement("path",{d:"M-3 -12 V-23 H5 L2 -20 L5 -17 H-3",fill:"none",stroke:"white","stroke-width":1.4,"stroke-linejoin":"round"}));
    const endLabel=svgElement("text",{x:0,y:-31,class:"map-label",stroke:"#A23B58"});
    endLabel.textContent="DESTINATION"; marker.append(endLabel);
    svg.appendChild(marker);
    addCheckpointButton("End","Destination: "+destination.label);
    selectCheckpoint(0,startDescription);

    // Display current location above route
    showUserLocation(routeNodes[0]);
}

// Manual 2D zoom and pan. Level 1 retains its original SVG and route overlays.
(() => {

const maps = [1, 2, 3, 4]
    .map(floor => getFloorSvg(floor))
    .filter(Boolean);

const bases = new Map(
        maps.map(svg => [
            svg,
            Array.from(
                svg.getAttribute('viewBox')
                    .trim()
                    .split(/[ ,]+/),
                Number
            )
        ])
    );

// update active floor
const active = () => {

    const activeButton = document.querySelector(
        '.mf-tabs button[aria-pressed="true"]'
    );

    const floor = Number(activeButton?.dataset.view);

    return getFloorSvg(floor) || mapSvg;
};

 const box = svg => {const v=svg.viewBox.baseVal;return [v.x,v.y,v.width,v.height];};
 const stop = () => {if(zoomAnimationFrame!==null){cancelAnimationFrame(zoomAnimationFrame);zoomAnimationFrame=null;}};
 const update = () => {const svg=active();if(svg)document.getElementById('zoom-percent').value=Math.round(bases.get(svg)[2]/box(svg)[2]*100)+'%';};
 const point = (svg,x,y) => new DOMPoint(x,y).matrixTransform(svg.getScreenCTM().inverse());
 const write = (svg,v) => {stop();svg.setAttribute('viewBox',v.join(' '));update();};
 function zoom(svg,factor,p){const v=box(svg), b=bases.get(svg);const w=Math.max(b[2]/8,Math.min(b[2],v[2]/factor));const r=w/v[2];write(svg,[p.x+(v[0]-p.x)*r,p.y+(v[1]-p.y)*r,w,v[3]*r]);}

 //tambah safety check untuk zoom
function centerZoom(factor) {

    const svg = active();

    if (!svg) return;

    const v = box(svg);

    zoom(svg, factor, {
        x: v[0] + v[2] / 2,
        y: v[1] + v[3] / 2
    });
}

 document.getElementById('zoom-plus').onclick=()=>centerZoom(1.25);
 document.getElementById('zoom-minus').onclick=()=>centerZoom(.8);
 document.getElementById('zoom-fit').onclick=()=>{const svg=active();write(svg,bases.get(svg));};
 maps.forEach(svg=>{
  new MutationObserver(update).observe(svg,{attributes:true,attributeFilter:['viewBox']});
  svg.addEventListener('wheel',e=>{e.preventDefault();zoom(svg,Math.exp(-e.deltaY*.002),point(svg,e.clientX,e.clientY));},{passive:false});
  const pointers=new Map();
  svg.addEventListener('pointerdown',e=>{if(e.button!==0||e.target.closest('.checkpoint-hit'))return;stop();pointers.set(e.pointerId,{x:e.clientX,y:e.clientY});svg.setPointerCapture(e.pointerId);svg.parentElement.classList.add('map-dragging');});
  svg.addEventListener('pointermove',e=>{if(!pointers.has(e.pointerId))return;const old=[...pointers.values()];pointers.set(e.pointerId,{x:e.clientX,y:e.clientY});const now=[...pointers.values()];if(now.length>2)return;const mid=a=>({x:a.reduce((s,p)=>s+p.x,0)/a.length,y:a.reduce((s,p)=>s+p.y,0)/a.length});const a=mid(old),b=mid(now);const pa=point(svg,a.x,a.y),pb=point(svg,b.x,b.y);const v=box(svg);write(svg,[v[0]+pa.x-pb.x,v[1]+pa.y-pb.y,v[2],v[3]]);if(now.length===2){const dist=a=>Math.hypot(a[0].x-a[1].x,a[0].y-a[1].y);if(dist(old)>0&&dist(now)>0)zoom(svg,dist(now)/dist(old),point(svg,b.x,b.y));}});
  const end=e=>{pointers.delete(e.pointerId);if(!pointers.size)svg.parentElement.classList.remove('map-dragging');};
  ['pointerup','pointercancel','lostpointercapture'].forEach(n=>svg.addEventListener(n,end));
 });
 document.querySelectorAll('[data-view]').forEach(b=>b.addEventListener('click',update));update();
})();
</script>
</body></html>
