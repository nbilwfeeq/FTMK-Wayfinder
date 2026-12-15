<?php
/**
 * FCNFLS - Level 1 Navigation Graph Editor
 * 2 Route Detection Methods:
 *   1. Manual Insert
 *   2. OCR Room Recognition - Tesseract.js (http://localhost/dashboard/FTMK-wayfinder/ocr-test.php)
 * Saves connected nodes & edges directly to /data/floow-1-navigation.json.
 */

$baseDir = dirname(__DIR__);
$svgFile = $baseDir . '/assets/images/maps/floor-1.svg';
$dataDir = $baseDir . '/data';
$jsonFile = $dataDir . '/floow-1-navigation.json';

// Save graph & connected nodes to /data/floow-1-navigation.json
if ($_SERVER['REQUEST_METHOD'] === 'POST' || (isset($_GET['action']) && $_GET['action'] === 'save_json')) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/json; charset=utf-8');

    $rawInput = file_get_contents('php://input');
    $payload = json_decode($rawInput, true);

    if (!is_array($payload) || !isset($payload['nodes'], $payload['edges'])) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Invalid JSON payload.']);
        exit;
    }

    if (!is_dir($dataDir) && !mkdir($dataDir, 0775, true) && !is_dir($dataDir)) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Cannot create /data folder. Check folder permissions.']);
        exit;
    }

    $graphData = [
        'version' => 1,
        'floor' => 1,
        'coordinate_system' => 'svg-viewbox',
        'viewBox' => $payload['viewBox'] ?? [0, 0, 1000, 1000],
        'updated_at' => date('c'),
        'last_route' => $payload['last_route'] ?? null,
        'nodes' => array_values($payload['nodes']),
        'edges' => array_values($payload['edges']),
    ];

    $encoded = json_encode($graphData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    $written = file_put_contents($jsonFile, $encoded, LOCK_EX);

    if ($written === false) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Failed writing to ' . $jsonFile]);
        exit;
    }

    echo json_encode([
        'ok' => true,
        'path' => '/data/floow-1-navigation.json',
        'bytes' => $written,
        'nodes_count' => count($graphData['nodes']),
        'edges_count' => count($graphData['edges']),
    ]);
    exit;
}

// Load existing /data/floow-1-navigation.json
if (isset($_GET['action']) && $_GET['action'] === 'load_json') {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/json; charset=utf-8');
    if (is_file($jsonFile)) {
        echo file_get_contents($jsonFile);
    } else {
        echo json_encode(['ok' => true, 'exists' => false, 'nodes' => [], 'edges' => []]);
    }
    exit;
}

if (!is_file($svgFile)) {
    http_response_code(500);
    exit('Level 1 SVG not found.');
}

$svgMarkup = file_get_contents($svgFile);

if (preg_match(
    '~<\s*(script|foreignObject)\b|\bon\w+\s*=~i',
    $svgMarkup
)) {
    http_response_code(500);
    exit('Unsupported SVG content.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>FCNFLS | Navigation Route Editor</title>

<<<<<<< HEAD
<!-- FCNFLS Favicon -->
    <link rel="icon" type="image/png"
        href="<?= e($baseUrl) ?>assets/images/branding/favicon.png">

    <link rel="apple-touch-icon"
        href="<?= e($baseUrl) ?>assets/images/branding/favicon.png">
=======
<script src="https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js"></script>
>>>>>>> f05862aae845c213fe194eddfb08d7be5902e852

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: #141414;
    color: #f5f5f5;
    font-family: Arial, sans-serif;
}

main {
    max-width: 1550px;
    margin: auto;
    padding: 22px;
}

h1 {
    margin: 0 0 8px;
    font-size: 24px;
}

h3 {
    margin: 0 0 10px;
    font-size: 16px;
    color: #FAB61A;
}

p {
    color: #bbb;
    line-height: 1.5;
}

.toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    margin: 16px 0;
}

button, select, input {
    padding: 10px;
    background: #292929;
    color: white;
    border: 1px solid #555;
    border-radius: 8px;
    font: inherit;
}

input[type="checkbox"] {
    width: auto;
    padding: 0;
    margin-right: 6px;
}

button {
    cursor: pointer;
}

button:hover {
    background: #444;
}

button.active {
    background: #FAB61A;
    color: #111;
    border-color: #FAB61A;
}

button.danger {
    border-color: #E63946;
    color: #ff8a93;
}

button.danger:hover {
    background: #E63946;
    color: #fff;
}

.layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 350px;
    gap: 16px;
}

#viewport {
    position: relative;
    height: min(75vh, 780px);
    min-height: 450px;
    overflow: hidden;
    border-radius: 14px;
    background: #F6F4EF;
    cursor: crosshair;
    touch-action: none;
    user-select: none;
}

#map-content {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    transform-origin: 0 0;
}

#map-content > svg {
    display: block;
    width: 100%;
    height: 100%;
}

#map-content > svg:not(#graph-overlay) {
    pointer-events: none;
}

#map-content > svg:not(#graph-overlay) * {
    pointer-events: none !important;
}

#graph-overlay {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    overflow: visible;
    pointer-events: none;
}

#graph-overlay .node {
    pointer-events: all !important;
    cursor: pointer !important;
}

#graph-overlay .edge-hit,
#graph-overlay .route-hit {
    pointer-events: stroke !important;
    cursor: pointer !important;
}

@keyframes routeFlowDash {
    to {
        stroke-dashoffset: -36;
    }
}

.route-flow-line {
    animation: routeFlowDash 1.1s linear infinite;
}

@keyframes pulseNode {
    0%, 100% {
        opacity: 0.9;
    }
    50% {
        opacity: 0.35;
    }
}

.pulse-ring {
    animation: pulseNode 1.4s ease-in-out infinite;
}

.panel {
    padding: 20px;
    border: 1px solid #444;
    border-radius: 14px;
    background: #222;
    align-self: start;
}

.panel h2 {
    margin: 0 0 12px;
    font-size: 20px;
}

.panel label {
    display: block;
    margin: 10px 0 5px;
    color: #bbb;
    font-size: 13px;
}

.panel .inline-check {
    display: flex;
    align-items: center;
    margin-top: 10px;
    color: #eee;
    font-size: 13px;
    cursor: pointer;
}

.panel input[type="text"],
.panel input[type="number"],
.panel select {
    width: 100%;
}

.panel button {
    width: 100%;
    margin-top: 8px;
}

.sub-box {
    margin-top: 12px;
    padding: 12px;
    border-radius: 10px;
    background: #191919;
    border: 1px solid #383838;
}

.row-2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
}

.status {
    color: #FAB61A;
    font-size: 13px;
}

.small {
    font-size: 12px;
}

.link-btn {
    display: inline-block;
    margin-top: 8px;
    color: #60A5FA;
    font-size: 12px;
    text-decoration: none;
}

.link-btn:hover {
    text-decoration: underline;
}

#selection-info,
#ocr-output {
    color: #eee;
    overflow-wrap: anywhere;
    .panel input[type="text"],
.panel input[type="number"],
.panel input[type="file"],
.panel select {
    width: 100%;
    max-width: 100%;
    box-sizing: border-box;
    overflow: hidden;
    text-overflow: ellipsis;
}

.panel input[type="file"]::file-selector-button {
    background: #3a3a3a;
    color: #fff;
    border: 1px solid #555;
    border-radius: 5px;
    padding: 4px 10px;
    margin-right: 8px;
    cursor: pointer;
    font: inherit;
    font-size: 13px;
}

.panel input[type="file"]::file-selector-button:hover {
    background: #4a4a4a;
}

}

hr {
    border: 0;
    border-top: 1px solid #444;
    margin: 18px 0;
}

#file-input {
    display: none;
}

@media (max-width: 900px) {
    .layout {
        grid-template-columns: 1fr;
    }

    #viewport {
        height: 60vh;
    }
}
</style>
</head>

<body>
<main>

<h1>FCNFLS · Level 1 Route Editor</h1>

<p>
    Point-to-point navigation restricted to <code>#F5E9DC</code> floor area &amp; avoiding buildings,
    auto-saving connected nodes to <code>/data/floow-1-navigation.json</code>.
</p>

<div class="toolbar">

    <button id="mode-add" class="active">
        + Add Node
    </button>

    <button id="mode-connect">
        Connect
    </button>

    <button id="mode-select">
        Select / Edit
    </button>

    <button id="mode-delete">
        Delete
    </button>

    <button id="mode-route">
        Test Route
    </button>

    <button id="btn-clear-route" class="danger">
        Clear Route
    </button>

    <button id="toggle-show-hidden" class="active">
        Show Hidden Nodes
    </button>

    <button id="zoom-out">−</button>

    <strong id="zoom-label">100%</strong>

    <button id="zoom-in">+</button>

    <button id="zoom-reset">
        Reset View
    </button>

</div>

<div class="layout">

    <div id="viewport">

        <div id="map-content">

            <?= $svgMarkup ?>

            <svg id="graph-overlay"></svg>

        </div>

    </div>

    <aside class="panel">

        <h2>Route Detection (2 Methods)</h2>

        <!-- 1. Manual Insert -->
        <div class="sub-box">
            <h3>1. Manual Insert</h3>

            <label for="manual-start">Start Node</label>
            <select id="manual-start">
                <option value="">-- Select Start Node --</option>
            </select>

            <label for="manual-end">Destination Node</label>
            <select id="manual-end">
                <option value="">-- Select Destination Node --</option>
            </select>

            <button id="btn-manual-route">Find &amp; Animate Route</button>
            <button id="btn-panel-clear-route" class="danger">Delete / Clear Active Route</button>
        </div>

        <!-- 2. OCR Room Recognition (Tesseract.js) -->
        <div class="sub-box">
            <h3>2. OCR Room Recognition (Tesseract.js)</h3>

            <label for="ocr-target">Set Detected Room As</label>
            <select id="ocr-target">
                <option value="auto">Auto (Node 1 → Node 2)</option>
                <option value="start">Start Node (Node 1)</option>
                <option value="end">Destination Node (Node 2)</option>
            </select>

            <label for="ocr-image">Upload Room / Door Image</label>
            <input type="file" id="ocr-image" accept="image/*">

            <button id="btn-run-ocr">Scan Room &amp; Find Route</button>

            <p id="ocr-output" class="small" style="margin-top:8px;">
                OCR status: Waiting for image...
            </p>

            <a
                class="link-btn"
                href="http://localhost/dashboard/FTMK-wayfinder/ocr-test.php"
                target="_blank"
                rel="noopener"
            >
                Open OCR Test Page (ocr-test.php) ↗
            </a>
        </div>

        <hr>

        <h2>Navigation Graph</h2>

        <p id="status" class="status">
            Ready.
        </p>

        <p id="counts" class="small">
            0 nodes · 0 edges
        </p>

        <p id="json-save-info" class="small">
            JSON Target: /data/floow-1-navigation.json
        </p>

        <label for="node-type">
            Node Type
        </label>

        <select id="node-type">
            <option value="corridor">Corridor / Junction</option>
            <option value="door">Room Entrance</option>
            <option value="stairs">Stairs Entrance</option>
            <option value="lift">Lift Entrance</option>
        </select>

        <label for="node-name">
            Node Label
        </label>

        <input
            type="text"
            id="node-name"
            placeholder="Example: Block A Junction / Room 101"
        >

        <label for="facility-id">
            Linked SVG ID
        </label>

        <select id="facility-id">
            <option value="">None</option>
        </select>

        <hr>

        <h2>Selected Node</h2>

        <p id="selection-info" class="small">
            No node selected.
        </p>

        <label class="inline-check">
            <input type="checkbox" id="selected-node-invisible">
            Invisible Waypoint Node
        </label>

        <button id="update-node">
            Update Selected Node
        </button>

        <button id="btn-delete-selected" class="danger">
            Delete Selected Node
        </button>

        <hr>

        <div class="row-2">
            <button id="export-json">
                Download JSON
            </button>

            <button id="import-json">
                Import JSON
            </button>
        </div>

        <input
            type="file"
            id="file-input"
            accept=".json,application/json"
        >

        <hr>

        <h2>Floor &amp; Obstacle Rules</h2>

        <div class="sub-box">
            <label class="inline-check">
                <input type="checkbox" id="restrict-floor-color" checked>
                Stay only on #F5E9DC floor (no white background)
            </label>

            <label class="inline-check">
                <input type="checkbox" id="avoid-obstacles" checked>
                Route around buildings &amp; rooms
            </label>

            <label class="inline-check">
                <input type="checkbox" id="block-obstacle-edges" checked>
                Prevent connecting across buildings / white space
            </label>

            <label for="obstacle-clearance">
                Edge / Wall Margin (SVG units)
            </label>
            <input type="number" id="obstacle-clearance" value="9" min="0" max="25" step="1">

            <label class="inline-check">
                <input type="checkbox" id="auto-connect-nearby" checked>
                Auto-connect clear nearby nodes on Add
            </label>

            <label for="auto-connect-radius">
                Nearby Radius (SVG units)
            </label>
            <input type="number" id="auto-connect-radius" value="75" min="10" max="500" step="5">

            <label class="inline-check">
                <input type="checkbox" id="new-node-invisible">
                Create as Invisible Waypoint Node
            </label>
        </div>

    </aside>

</div>

</main>

<script>
(() => {
    "use strict";

    const SVG_NS = "http://www.w3.org/2000/svg";
    const BASE_PAGE_URL = window.location.href.split("?")[0];

    const viewport = document.getElementById("viewport");
    const content = document.getElementById("map-content");

    const svg = content.querySelector(
        "svg:not(#graph-overlay)"
    );

    const overlay = document.getElementById("graph-overlay");

    const status = document.getElementById("status");
    const counts = document.getElementById("counts");
    const jsonSaveInfo = document.getElementById("json-save-info");

    const restrictFloorColorCheckbox = document.getElementById("restrict-floor-color");
    const avoidObstaclesCheckbox = document.getElementById("avoid-obstacles");
    const blockObstacleEdgesCheckbox = document.getElementById("block-obstacle-edges");
    const obstacleClearanceInput = document.getElementById("obstacle-clearance");
    const autoConnectCheckbox = document.getElementById("auto-connect-nearby");
    const autoConnectRadiusInput = document.getElementById("auto-connect-radius");
    const newNodeInvisibleCheckbox = document.getElementById("new-node-invisible");
    const selectedNodeInvisibleCheckbox = document.getElementById("selected-node-invisible");
    const toggleShowHiddenBtn = document.getElementById("toggle-show-hidden");

    const manualStartSelect = document.getElementById("manual-start");
    const manualEndSelect = document.getElementById("manual-end");

    const ocrTargetSelect = document.getElementById("ocr-target");
    const ocrImageInput = document.getElementById("ocr-image");
    const ocrOutput = document.getElementById("ocr-output");

    const selectionInfo =
        document.getElementById("selection-info");

    const typeInput =
        document.getElementById("node-type");

    const nameInput =
        document.getElementById("node-name");

    const facilityInput =
        document.getElementById("facility-id");

    if (!svg || !overlay) {
        console.error("FCNFLS: SVG elements missing.");
        return;
    }

    // ==========================================
    // 1. SVG VIEWBOX, #F5E9DC FLOOR MASK & OBSTACLE MASK
    // ==========================================

    const vb = svg.viewBox.baseVal;

    const bounds = {
        x: vb.x || 0,
        y: vb.y || 0,
        width: vb.width || 1000,
        height: vb.height || 1000
    };

    overlay.setAttribute(
        "viewBox",
        `${bounds.x} ${bounds.y} ${bounds.width} ${bounds.height}`
    );

    overlay.setAttribute(
        "preserveAspectRatio",
        svg.getAttribute("preserveAspectRatio") ||
        "xMidYMid meet"
    );

    const MASK_SCALE = 0.5;
    const maskW = Math.max(100, Math.round(bounds.width * MASK_SCALE));
    const maskH = Math.max(100, Math.round(bounds.height * MASK_SCALE));

    const obsCanvas = document.createElement("canvas");
    const obsCtx = obsCanvas.getContext("2d", { willReadFrequently: true });
    obsCanvas.width = maskW;
    obsCanvas.height = maskH;

    const floorCanvas = document.createElement("canvas");
    const floorCtx = floorCanvas.getContext("2d", { willReadFrequently: true });
    floorCanvas.width = maskW;
    floorCanvas.height = maskH;

    let hasFloorShapes = false;

    function isTargetFloorColor(el) {
        const fill = (el.getAttribute("fill") || "").trim().toLowerCase();
        const style = (el.getAttribute("style") || "").toLowerCase();
        if (fill === "#f5e9dc" || fill === "rgb(245, 233, 220)") return true;
        if (/fill\s*:\s*#f5e9dc\b/.test(style) || /fill\s*:\s*rgb\(\s*245\s*,\s*233\s*,\s*220\s*\)/.test(style)) {
            return true;
        }
        return false;
    }

    function drawShapeOnContext(ctx, el, clearance) {
        const tag = el.tagName.toLowerCase();
        if (tag === "rect") {
            const x = Number(el.getAttribute("x") || 0);
            const y = Number(el.getAttribute("y") || 0);
            const w = Number(el.getAttribute("width") || 0);
            const h = Number(el.getAttribute("height") || 0);
            ctx.fillRect(x - clearance, y - clearance, w + clearance * 2, h + clearance * 2);
        } else if (tag === "circle") {
            const cx = Number(el.getAttribute("cx") || 0);
            const cy = Number(el.getAttribute("cy") || 0);
            const r = Number(el.getAttribute("r") || 0);
            ctx.beginPath();
            ctx.arc(cx, cy, r + clearance, 0, Math.PI * 2);
            ctx.fill();
        } else if (tag === "polygon") {
            const ptsAttr = (el.getAttribute("points") || "").trim();
            const nums = ptsAttr.split(/[\s,]+/).map(Number).filter(Number.isFinite);
            if (nums.length >= 6) {
                ctx.beginPath();
                ctx.moveTo(nums[0], nums[1]);
                for (let i = 2; i < nums.length - 1; i += 2) {
                    ctx.lineTo(nums[i], nums[i + 1]);
                }
                ctx.closePath();
                ctx.fill();
                if (clearance > 0) ctx.stroke();
            }
        } else if (tag === "path" && typeof Path2D !== "undefined") {
            const d = el.getAttribute("d");
            if (d) {
                const p2d = new Path2D(d);
                ctx.fill(p2d);
                if (clearance > 0) ctx.stroke(p2d);
            }
        }
    }

    function rebuildMasks() {
        if (!obsCtx || !floorCtx) return;
        obsCtx.clearRect(0, 0, obsCanvas.width, obsCanvas.height);
        floorCtx.clearRect(0, 0, floorCanvas.width, floorCanvas.height);
        hasFloorShapes = false;

        const clearance = Math.max(0, Number(obstacleClearanceInput.value) || 0);
        const shapes = svg.querySelectorAll("rect, polygon, path, circle, ellipse");

        floorCtx.save();
        floorCtx.scale(MASK_SCALE, MASK_SCALE);
        floorCtx.translate(-bounds.x, -bounds.y);
        floorCtx.fillStyle = "#00FF00";
        floorCtx.strokeStyle = "#00FF00";
        floorCtx.lineJoin = "round";

        shapes.forEach(el => {
            if (!isTargetFloorColor(el)) return;
            hasFloorShapes = true;
            drawShapeOnContext(floorCtx, el, 0);
        });

        if (clearance > 0 && hasFloorShapes) {
            floorCtx.globalCompositeOperation = "destination-out";
            floorCtx.lineWidth = clearance * 2;
            shapes.forEach(el => {
                if (!isTargetFloorColor(el)) return;
                const tag = el.tagName.toLowerCase();
                if (tag === "polygon") {
                    const ptsAttr = (el.getAttribute("points") || "").trim();
                    const nums = ptsAttr.split(/[\s,]+/).map(Number).filter(Number.isFinite);
                    if (nums.length >= 6) {
                        floorCtx.beginPath();
                        floorCtx.moveTo(nums[0], nums[1]);
                        for (let i = 2; i < nums.length - 1; i += 2) {
                            floorCtx.lineTo(nums[i], nums[i + 1]);
                        }
                        floorCtx.closePath();
                        floorCtx.stroke();
                    }
                } else if (tag === "path" && typeof Path2D !== "undefined") {
                    const d = el.getAttribute("d");
                    if (d) floorCtx.stroke(new Path2D(d));
                } else if (tag === "rect") {
                    const x = Number(el.getAttribute("x") || 0);
                    const y = Number(el.getAttribute("y") || 0);
                    const w = Number(el.getAttribute("width") || 0);
                    const h = Number(el.getAttribute("height") || 0);
                    floorCtx.strokeRect(x, y, w, h);
                }
            });
            floorCtx.globalCompositeOperation = "source-over";
        }
        floorCtx.restore();

        obsCtx.save();
        obsCtx.scale(MASK_SCALE, MASK_SCALE);
        obsCtx.translate(-bounds.x, -bounds.y);
        obsCtx.fillStyle = "#FF0000";
        obsCtx.strokeStyle = "#FF0000";
        obsCtx.lineWidth = Math.max(1, clearance * 2);
        obsCtx.lineJoin = "round";

        shapes.forEach(el => {
            if (isTargetFloorColor(el)) return;
            if (typeof el.getBBox !== "function") return;
            let bbox;
            try {
                bbox = el.getBBox();
            } catch (_) {
                return;
            }
            if (!bbox || bbox.width <= 3 || bbox.height <= 3) return;
            if (bbox.width >= bounds.width * 0.92 && bbox.height >= bounds.height * 0.92) {
                return;
            }

            const id = (el.getAttribute("id") || "").toLowerCase();
            const fill = (el.getAttribute("fill") || "").toLowerCase();
            const style = (el.getAttribute("style") || "").toLowerCase();

            if (fill === "#ffffff" || fill === "#fff" || fill === "#f6f4ef") return;

            const isObstacleShape =
                /^(room|unavailable|block|building)/.test(id) ||
                (fill && fill !== "none" && fill !== "transparent") ||
                style.includes("fill:");

            if (!isObstacleShape) return;
            drawShapeOnContext(obsCtx, el, clearance);
        });

        obsCtx.restore();
    }

    rebuildMasks();
    obstacleClearanceInput.addEventListener("change", () => {
        rebuildMasks();
        if (routePath.length >= 2) {
            animatedRouteSegments = buildAnimatedSegmentsFromNodeIds(routePath);
            drawGraphLayer();
            drawAnimationLayer();
        }
    });

    function pointBlockedByObstacle(pt) {
        if (!avoidObstaclesCheckbox.checked || !obsCtx) return false;
        const px = Math.floor((pt.x - bounds.x) * MASK_SCALE);
        const py = Math.floor((pt.y - bounds.y) * MASK_SCALE);
        if (px < 0 || py < 0 || px >= obsCanvas.width || py >= obsCanvas.height) {
            return true;
        }
        return obsCtx.getImageData(px, py, 1, 1).data[3] > 20;
    }

    function pointOutsideFloorColor(pt) {
        if (!restrictFloorColorCheckbox.checked || !hasFloorShapes || !floorCtx) return false;
        const px = Math.floor((pt.x - bounds.x) * MASK_SCALE);
        const py = Math.floor((pt.y - bounds.y) * MASK_SCALE);
        if (px < 0 || py < 0 || px >= floorCanvas.width || py >= floorCanvas.height) {
            return true;
        }
        return floorCtx.getImageData(px, py, 1, 1).data[3] <= 20;
    }

    function pointInvalidForRoute(pt) {
        return pointBlockedByObstacle(pt) || pointOutsideFloorColor(pt);
    }

    function segmentInvalid(a, b, endMargin = 6) {
        const totalDist = Math.hypot(b.x - a.x, b.y - a.y);
        if (totalDist <= 1) return false;

        const steps = Math.max(4, Math.ceil(totalDist / 2));
        for (let i = 0; i <= steps; i++) {
            const t = i / steps;
            const distFromStart = t * totalDist;
            const distFromEnd = (1 - t) * totalDist;
            if (distFromStart < endMargin || distFromEnd < endMargin) {
                continue;
            }
            const pt = {
                x: a.x + (b.x - a.x) * t,
                y: a.y + (b.y - a.y) * t
            };
            if (pointInvalidForRoute(pt)) {
                return true;
            }
        }
        return false;
    }

    function findObstacleAvoidancePoints(startPt, endPt) {
        if (!segmentInvalid(startPt, endPt, 2)) {
            return [startPt, endPt];
        }

        const cols = 72;
        const rows = 72;
        const cellW = bounds.width / cols;
        const cellH = bounds.height / rows;

        const toCell = pt => ({
            c: clamp(Math.floor((pt.x - bounds.x) / cellW), 0, cols - 1),
            r: clamp(Math.floor((pt.y - bounds.y) / cellH), 0, rows - 1)
        });

        const toWorld = (c, r) => ({
            x: Number((bounds.x + (c + 0.5) * cellW).toFixed(2)),
            y: Number((bounds.y + (r + 0.5) * cellH).toFixed(2))
        });

        const blocked = Array.from({ length: rows }, (_, r) =>
            Array.from({ length: cols }, (__, c) => pointInvalidForRoute(toWorld(c, r)))
        );

        const s = toCell(startPt);
        const g = toCell(endPt);

        blocked[s.r][s.c] = false;
        blocked[g.r][g.c] = false;

        const key = (c, r) => `${c},${r}`;
        const open = new Set([key(s.c, s.r)]);
        const cameFrom = new Map();
        const gScore = new Map([[key(s.c, s.r), 0]]);
        const h = (c, r) => Math.hypot(g.c - c, g.r - r);
        const fScore = new Map([[key(s.c, s.r), h(s.c, s.r)]]);

        const dirs = [
            [1, 0], [-1, 0], [0, 1], [0, -1],
            [1, 1], [1, -1], [-1, 1], [-1, -1]
        ];

        while (open.size > 0) {
            let currentKey = null;
            let bestF = Infinity;
            for (const k of open) {
                const f = fScore.get(k) ?? Infinity;
                if (f < bestF) {
                    bestF = f;
                    currentKey = k;
                }
            }

            if (!currentKey) break;
            const [cc, cr] = currentKey.split(",").map(Number);

            if (cc === g.c && cr === g.r) {
                const rawPts = [endPt];
                let curr = currentKey;
                while (cameFrom.has(curr)) {
                    const [pc, pr] = cameFrom.get(curr).split(",").map(Number);
                    rawPts.unshift(toWorld(pc, pr));
                    curr = cameFrom.get(curr);
                }
                rawPts[0] = startPt;

                const smoothed = [rawPts[0]];
                let i = 0;
                while (i < rawPts.length - 1) {
                    let farthest = i + 1;
                    for (let j = rawPts.length - 1; j > i + 1; j--) {
                        if (!segmentInvalid(rawPts[i], rawPts[j], 2)) {
                            farthest = j;
                            break;
                        }
                    }
                    smoothed.push(rawPts[farthest]);
                    i = farthest;
                }
                return smoothed;
            }

            open.delete(currentKey);

            for (const [dc, dr] of dirs) {
                const nc = cc + dc;
                const nr = cr + dr;
                if (nc < 0 || nc >= cols || nr < 0 || nr >= rows) continue;
                if (blocked[nr][nc]) continue;
                if (dc !== 0 && dr !== 0 && (blocked[cr][nc] || blocked[nr][cc])) continue;

                const nKey = key(nc, nr);
                const stepCost = Math.hypot(dc, dr);
                const tentativeG = (gScore.get(currentKey) ?? Infinity) + stepCost;

                if (tentativeG < (gScore.get(nKey) ?? Infinity)) {
                    cameFrom.set(nKey, currentKey);
                    gScore.set(nKey, tentativeG);
                    fScore.set(nKey, tentativeG + h(nc, nr));
                    open.add(nKey);
                }
            }
        }

        return [startPt, endPt];
    }

    // ==========================================
    // 2. GRAPH DATA & SEPARATE SVG LAYERS
    // ==========================================

    let nodes = [];
    let edges = [];

    let nextId = 1;

    let mode = "add";
    let showHiddenNodes = true;

    let selectedId = null;
    let pendingId = null;
    let routeStartId = null;

    let routePath = [];
    let animatedRouteSegments = [];
    let animFrameId = null;
    let animProgress = 0;

    let scale = 1;
    let offsetX = 0;
    let offsetY = 0;

    const staticLayer = createSvg("g", { id: "layer-static" });
    const animLayer = createSvg("g", { id: "layer-anim", "pointer-events": "none" });
    overlay.append(staticLayer, animLayer);

    // ==========================================
    // 3. HELPERS
    // ==========================================

    function clamp(value, min, max) {
        return Math.min(max, Math.max(min, value));
    }

    function nodeById(id) {
        return nodes.find(node => node.id === id);
    }

    function nodeDisplayName(node) {
        const tag = node.hidden ? " [Invisible]" : "";
        return (node.label ? `${node.label} (${node.id})` : node.id) + tag;
    }

    function distance(a, b) {
        return Math.hypot(
            a.x - b.x,
            a.y - b.y
        );
    }

    function insideMap(point) {
        return point &&
            point.x >= bounds.x &&
            point.x <= bounds.x + bounds.width &&
            point.y >= bounds.y &&
            point.y <= bounds.y + bounds.height;
    }

    function toSvgPoint(clientX, clientY) {
        const matrix = overlay.getScreenCTM();

        if (!matrix) return null;

        const point = overlay.createSVGPoint();

        point.x = clientX;
        point.y = clientY;

        const result = point.matrixTransform(
            matrix.inverse()
        );

        return {
            x: Number(result.x.toFixed(2)),
            y: Number(result.y.toFixed(2))
        };
    }

    function createSvg(tag, attributes) {
        const element = document.createElementNS(
            SVG_NS,
            tag
        );

        Object.entries(attributes).forEach(
            ([key, value]) => {
                element.setAttribute(key, value);
            }
        );

        return element;
    }

    function edgeExists(a, b) {
        return edges.some(edge =>
            (edge.from === a && edge.to === b) ||
            (edge.from === b && edge.to === a)
        );
    }

    function stopRouteAnimation() {
        if (animFrameId !== null) {
            cancelAnimationFrame(animFrameId);
            animFrameId = null;
        }
    }

    function clearActiveRoute(updateMsg = true) {
        stopRouteAnimation();
        routePath = [];
        animatedRouteSegments = [];
        animProgress = 0;
        routeStartId = null;
        animLayer.replaceChildren();
        drawGraphLayer();
        if (updateMsg) {
            status.textContent = "Active route cleared.";
        }
    }

    function refreshNodeSelectors() {
        const prevStart = manualStartSelect.value;
        const prevEnd = manualEndSelect.value;

        manualStartSelect.innerHTML = `<option value="">-- Select Start Node --</option>`;
        manualEndSelect.innerHTML = `<option value="">-- Select Destination Node --</option>`;

        nodes.forEach(node => {
            const label = nodeDisplayName(node);

            const opt1 = document.createElement("option");
            opt1.value = node.id;
            opt1.textContent = label;
            manualStartSelect.append(opt1);

            const opt2 = document.createElement("option");
            opt2.value = node.id;
            opt2.textContent = label;
            manualEndSelect.append(opt2);
        });

        if (nodeById(prevStart)) manualStartSelect.value = prevStart;
        if (nodeById(prevEnd)) manualEndSelect.value = prevEnd;
    }

    // ==========================================
    // 3B. SAVE / LOAD /data/floow-1-navigation.json
    // ==========================================

    async function saveGraphToServerJson(reasonText = "", lastRouteInfo = null) {
        try {
            const response = await fetch(`${BASE_PAGE_URL}?action=save_json`, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify({
                    viewBox: [
                        bounds.x,
                        bounds.y,
                        bounds.width,
                        bounds.height
                    ],
                    last_route: lastRouteInfo,
                    nodes,
                    edges
                })
            });

            const data = await response.json();

            if (!response.ok || !data.ok) {
                throw new Error(data.error || "Save failed");
            }

            const timeStr = new Date().toLocaleTimeString();
            jsonSaveInfo.textContent =
                `Saved to ${data.path} (${data.nodes_count}N, ${data.edges_count}E) at ${timeStr}`;

            if (reasonText) {
                status.textContent = `${reasonText} · Saved to /data/floow-1-navigation.json`;
            }
        } catch (err) {
            jsonSaveInfo.textContent = `JSON save error: ${err.message}`;
            status.textContent = `JSON save error: ${err.message}`;
        }
    }

    async function loadGraphFromServerJson() {
        try {
            const res = await fetch(`${BASE_PAGE_URL}?action=load_json`);
            const data = await res.json();

            if (!Array.isArray(data.nodes) || !Array.isArray(data.edges)) {
                return;
            }

            nodes = data.nodes.map(n => ({
                id: String(n.id),
                x: Number(n.x),
                y: Number(n.y),
                type: String(n.type || "corridor"),
                label: String(n.label || ""),
                svg_id: n.svg_id || null,
                hidden: Boolean(n.hidden)
            }));

            edges = data.edges.map(e => ({
                from: String(e.from),
                to: String(e.to)
            }));

            nextId = Math.max(
                0,
                ...nodes.map(n => Number(String(n.id).replace(/\D/g, "")) || 0)
            ) + 1;

            refreshNodeSelectors();
            drawGraphLayer();

            jsonSaveInfo.textContent =
                `Loaded /data/floow-1-navigation.json (${nodes.length} nodes, ${edges.length} edges)`;
        } catch (_) {
            // File may not exist yet
        }
    }

    // ==========================================
    // 4. FACILITY OPTIONS
    // ==========================================

    function populateFacilities() {
        const ids = [...svg.querySelectorAll("[id]")]
            .map(element => element.id)
            .filter(id =>
                /^(room|unavailable|restroom|stairs|lift)-\d+$/
                    .test(id)
            );

        const unique = [...new Set(ids)].sort(
            (a, b) => a.localeCompare(
                b,
                undefined,
                { numeric: true }
            )
        );

        unique.forEach(id => {
            const option = document.createElement("option");

            option.value = id;
            option.textContent = id;

            facilityInput.append(option);
        });
    }

    populateFacilities();

    // ==========================================
    // 5. MODES & CLEAR ROUTE BUTTONS
    // ==========================================

    const modeButtons = {
        add: document.getElementById("mode-add"),
        connect: document.getElementById("mode-connect"),
        select: document.getElementById("mode-select"),
        delete: document.getElementById("mode-delete"),
        route: document.getElementById("mode-route")
    };

    function setMode(newMode) {
        mode = newMode;

        pendingId = null;
        routeStartId = null;

        Object.entries(modeButtons).forEach(
            ([key, button]) => {
                button.classList.toggle(
                    "active",
                    key === mode
                );
            }
        );

        const messages = {
            add: "Click map to add node.",
            connect: "Click 2 nodes to connect them (saves to /data/floow-1-navigation.json).",
            select: "Click or drag a node to edit it.",
            delete: "Click any node, connection, or active route to delete it.",
            route: "Click start node, then destination node."
        };

        status.textContent = messages[mode];

        drawGraphLayer();
    }

    Object.entries(modeButtons).forEach(
        ([key, button]) => {
            button.addEventListener("click", () => {
                setMode(key);
            });
        }
    );

    document.getElementById("btn-clear-route").addEventListener("click", () => {
        clearActiveRoute(true);
    });

    document.getElementById("btn-panel-clear-route").addEventListener("click", () => {
        clearActiveRoute(true);
    });

    toggleShowHiddenBtn.addEventListener("click", () => {
        showHiddenNodes = !showHiddenNodes;
        toggleShowHiddenBtn.classList.toggle("active", showHiddenNodes);
        toggleShowHiddenBtn.textContent = showHiddenNodes
            ? "Show Hidden Nodes"
            : "Hide Hidden Nodes";
        drawGraphLayer();
    });

    // ==========================================
    // 6. ADD NODE + AUTO-CONNECT CLEAR NEARBY NODES
    // ==========================================

    async function addNode(point) {
        const node = {
            id: `n${nextId++}`,
            x: point.x,
            y: point.y,
            type: typeInput.value,
            label: nameInput.value.trim(),
            svg_id: facilityInput.value || null,
            hidden: Boolean(newNodeInvisibleCheckbox.checked)
        };

        const otherNodes = nodes.slice();
        nodes.push(node);

        let connectedTargets = [];

        if (autoConnectCheckbox.checked && otherNodes.length > 0) {
            const radius = Math.max(10, Number(autoConnectRadiusInput.value) || 75);

            const nearby = otherNodes
                .map(other => ({
                    other,
                    dist: distance(node, other)
                }))
                .filter(item => item.dist <= radius)
                .filter(item =>
                    !blockObstacleEdgesCheckbox.checked ||
                    !segmentInvalid(node, item.other)
                )
                .sort((a, b) => a.dist - b.dist);

            nearby.slice(0, 2).forEach(item => {
                if (!edgeExists(node.id, item.other.id)) {
                    edges.push({
                        from: node.id,
                        to: item.other.id
                    });
                    connectedTargets.push(item.other.id);
                }
            });
        }

        clearActiveRoute(false);
        refreshNodeSelectors();
        selectNode(node.id);

        if (connectedTargets.length > 0) {
            await saveGraphToServerJson(
                `Added ${node.id} & connected to ${connectedTargets.join(", ")}`
            );
        } else {
            status.textContent = `Added ${node.id} (connect 2 nodes to save to JSON)`;
            drawGraphLayer();
        }
    }

    // ==========================================
    // 7. SELECT AND EDIT NODE
    // ==========================================

    function selectNode(id) {
        const node = nodeById(id);

        if (!node) return;

        selectedId = id;

        typeInput.value = node.type;
        nameInput.value = node.label || "";
        facilityInput.value = node.svg_id || "";
        selectedNodeInvisibleCheckbox.checked = Boolean(node.hidden);

        selectionInfo.textContent =
            `ID: ${node.id} | ` +
            `X: ${node.x} | ` +
            `Y: ${node.y} | ` +
            `Type: ${node.type}` +
            (node.hidden ? " | Invisible: Yes" : "") +
            (node.svg_id
                ? ` | Linked: ${node.svg_id}`
                : "");

        drawGraphLayer();
    }

    document.getElementById("update-node")
        .addEventListener("click", async () => {

            if (!selectedId) {
                status.textContent =
                    "Select a node first.";
                return;
            }

            const node = nodeById(selectedId);

            if (!node) return;

            node.type = typeInput.value;
            node.label = nameInput.value.trim();
            node.svg_id = facilityInput.value || null;
            node.hidden = Boolean(selectedNodeInvisibleCheckbox.checked);

            clearActiveRoute(false);
            refreshNodeSelectors();
            selectNode(node.id);

            await saveGraphToServerJson(`Updated ${node.id}`);
        });

    document.getElementById("btn-delete-selected")
        .addEventListener("click", async () => {
            if (!selectedId) {
                status.textContent = "Select a node first to delete it.";
                return;
            }
            await deleteNode(selectedId);
        });

    // ==========================================
    // 8. CONNECT 2 NODES -> SAVE TO JSON
    // ==========================================

    async function connectNodes(a, b, forceAllow = false) {
        if (a === b) {
            status.textContent = "Choose two different nodes.";
            return false;
        }

        if (edgeExists(a, b)) {
            status.textContent = "Connection already exists.";
            await saveGraphToServerJson(`Nodes ${a} & ${b} already connected`);
            return true;
        }

        const nodeA = nodeById(a);
        const nodeB = nodeById(b);

        if (
            !forceAllow &&
            blockObstacleEdgesCheckbox.checked &&
            nodeA && nodeB &&
            segmentInvalid(nodeA, nodeB)
        ) {
            status.textContent =
                `Blocked direct connection ${a} ↔ ${b}: crosses building or white background.`;
            return false;
        }

        edges.push({
            from: a,
            to: b
        });

        clearActiveRoute(false);
        drawGraphLayer();

        await saveGraphToServerJson(`Connected ${a} → ${b}`);
        return true;
    }

    // ==========================================
    // 9. DELETE NODE OR EDGE
    // ==========================================

    async function deleteNode(id) {
        nodes = nodes.filter(node =>
            node.id !== id
        );

        edges = edges.filter(edge =>
            edge.from !== id &&
            edge.to !== id
        );

        if (selectedId === id) {
            selectedId = null;
            selectionInfo.textContent =
                "No node selected.";
        }

        pendingId = null;
        clearActiveRoute(false);
        refreshNodeSelectors();
        drawGraphLayer();

        await saveGraphToServerJson(`Deleted ${id}`);
    }

    async function deleteEdge(edge) {
        edges = edges.filter(item =>
            item !== edge
        );

        clearActiveRoute(false);
        drawGraphLayer();

        await saveGraphToServerJson(`Deleted connection ${edge.from} - ${edge.to}`);
    }

    // ==========================================
    // 10. DIJKSTRA + #F5E9DC ROUTE + ANIMATION
    // ==========================================

    function shortestPath(start, end) {
        const distances = new Map();
        const previous = new Map();
        const unvisited = new Set();

        nodes.forEach(node => {
            distances.set(node.id, Infinity);
            unvisited.add(node.id);
        });

        distances.set(start, 0);

        while (unvisited.size > 0) {
            let current = null;
            let best = Infinity;

            for (const id of unvisited) {
                if (distances.get(id) < best) {
                    best = distances.get(id);
                    current = id;
                }
            }

            if (current === null) break;
            if (current === end) break;

            unvisited.delete(current);

            const currentNode = nodeById(current);

            edges.forEach(edge => {
                let neighbor = null;

                if (edge.from === current) {
                    neighbor = edge.to;
                } else if (edge.to === current) {
                    neighbor = edge.from;
                }

                if (
                    !neighbor ||
                    !unvisited.has(neighbor)
                ) {
                    return;
                }

                const neighborNode = nodeById(neighbor);

                if (!currentNode || !neighborNode) return;

                if (
                    blockObstacleEdgesCheckbox.checked &&
                    segmentInvalid(currentNode, neighborNode)
                ) {
                    return;
                }

                const newDistance =
                    distances.get(current) +
                    distance(currentNode, neighborNode);

                if (
                    newDistance <
                    distances.get(neighbor)
                ) {
                    distances.set(
                        neighbor,
                        newDistance
                    );

                    previous.set(
                        neighbor,
                        current
                    );
                }
            });
        }

        if (
            !Number.isFinite(distances.get(end))
        ) {
            return [];
        }

        const path = [];
        let current = end;

        while (current !== undefined) {
            path.unshift(current);
            current = previous.get(current);
        }

        return path[0] === start ? path : [];
    }

    function buildAnimatedSegmentsFromNodeIds(nodeIds) {
        const segs = [];
        for (let i = 0; i < nodeIds.length - 1; i++) {
            const a = nodeById(nodeIds[i]);
            const b = nodeById(nodeIds[i + 1]);
            if (!a || !b) continue;

            const pts = findObstacleAvoidancePoints(
                { x: a.x, y: a.y },
                { x: b.x, y: b.y }
            );
            segs.push({
                fromId: a.id,
                toId: b.id,
                points: pts
            });
        }
        return segs;
    }

    function getPointAlongAnimatedRoute(progress) {
        const allPts = [];
        animatedRouteSegments.forEach((seg, sIdx) => {
            seg.points.forEach((pt, pIdx) => {
                if (sIdx > 0 && pIdx === 0) return;
                allPts.push(pt);
            });
        });

        if (allPts.length < 2) return null;

        const lengths = [];
        let totalLen = 0;
        for (let i = 0; i < allPts.length - 1; i++) {
            const d = Math.hypot(
                allPts[i + 1].x - allPts[i].x,
                allPts[i + 1].y - allPts[i].y
            );
            lengths.push(d);
            totalLen += d;
        }

        if (totalLen === 0) return { x: allPts[0].x, y: allPts[0].y, angle: 0 };

        let targetDist = progress * totalLen;
        for (let i = 0; i < lengths.length; i++) {
            if (targetDist <= lengths[i] || i === lengths.length - 1) {
                const t = lengths[i] > 0 ? clamp(targetDist / lengths[i], 0, 1) : 0;
                const x = allPts[i].x + (allPts[i + 1].x - allPts[i].x) * t;
                const y = allPts[i].y + (allPts[i + 1].y - allPts[i].y) * t;
                const angle = Math.atan2(
                    allPts[i + 1].y - allPts[i].y,
                    allPts[i + 1].x - allPts[i].x
                ) * (180 / Math.PI);
                return { x, y, angle };
            }
            targetDist -= lengths[i];
        }

        return { x: allPts[allPts.length - 1].x, y: allPts[allPts.length - 1].y, angle: 0 };
    }

    function startRouteLoopAnimation() {
        stopRouteAnimation();
        if (!animatedRouteSegments.length) return;

        let lastTime = performance.now();
        animProgress = 0;

        function tick(now) {
            const dt = (now - lastTime) / 1000;
            lastTime = now;
            animProgress = (animProgress + dt * 0.3) % 1;
            drawAnimationLayer();
            animFrameId = requestAnimationFrame(tick);
        }

        animFrameId = requestAnimationFrame(tick);
    }

    async function applyRoute(startId, endId) {
        if (!startId || !endId) {
            status.textContent = "Please choose both Start and Destination nodes.";
            return;
        }

        if (startId === endId) {
            status.textContent = "Start and Destination nodes must be different.";
            return;
        }

        manualStartSelect.value = startId;
        manualEndSelect.value = endId;

        let path = shortestPath(startId, endId);

        if (!path.length) {
            const nodeA = nodeById(startId);
            const nodeB = nodeById(endId);
            const blockedDirect = nodeA && nodeB && segmentInvalid(nodeA, nodeB);

            if (!blockedDirect) {
                if (!edgeExists(startId, endId)) {
                    edges.push({ from: startId, to: endId });
                }
                path = shortestPath(startId, endId);
            } else if (avoidObstaclesCheckbox.checked || restrictFloorColorCheckbox.checked) {
                path = [startId, endId];
            }
        }

        if (!path.length) {
            clearActiveRoute(false);
            status.textContent = `No valid #F5E9DC route from ${startId} to ${endId}.`;
            return;
        }

        routePath = path;
        animatedRouteSegments = buildAnimatedSegmentsFromNodeIds(routePath);

        drawGraphLayer();
        drawAnimationLayer();
        startRouteLoopAnimation();

        const readable = routePath
            .map(id => nodeDisplayName(nodeById(id) || { id }))
            .join(" → ");

        await saveGraphToServerJson(
            `Route: ${readable}`,
            {
                from: startId,
                to: endId,
                path: routePath,
                waypoints: animatedRouteSegments
            }
        );
    }

    // Method 1: Manual Insert -> Find & Animate Route
    document.getElementById("btn-manual-route").addEventListener("click", async () => {
        await applyRoute(manualStartSelect.value, manualEndSelect.value);
    });

    // Method 2: OCR Room Recognition (Tesseract.js)
    function matchNodeFromOcrText(rawText) {
        const clean = rawText.toLowerCase().replace(/\s+/g, " ").trim();
        if (!clean) return null;

        let found = nodes.find(n =>
            n.label && clean.includes(n.label.toLowerCase().trim())
        );
        if (found) return found;

        found = nodes.find(n =>
            n.svg_id && clean.includes(n.svg_id.toLowerCase().trim())
        );
        if (found) return found;

        const idMatch = clean.match(/\bn\d+\b/i);
        if (idMatch) {
            found = nodeById(idMatch[0].toLowerCase());
            if (found) return found;
        }

        const tokens = clean.split(/[^a-z0-9-]+/).filter(t => t.length >= 2);
        return nodes.find(n => {
            const hay = `${n.label || ""} ${n.svg_id || ""}`.toLowerCase();
            return tokens.some(tok => hay.includes(tok));
        }) || null;
    }

    document.getElementById("btn-run-ocr").addEventListener("click", async () => {
        const file = ocrImageInput.files && ocrImageInput.files[0];
        if (!file) {
            ocrOutput.textContent = "Please select an image first.";
            return;
        }

        if (typeof Tesseract === "undefined") {
            ocrOutput.textContent = "Tesseract.js not loaded.";
            return;
        }

        try {
            ocrOutput.textContent = "Running Tesseract OCR...";
            const { data } = await Tesseract.recognize(file, "eng");
            const detectedText = (data && data.text ? data.text : "").trim();

            const matchedNode = matchNodeFromOcrText(detectedText);
            if (!matchedNode) {
                ocrOutput.textContent =
                    `OCR Text: "${detectedText || "(empty)"}" — No matching node found.`;
                return;
            }

            let targetRole = ocrTargetSelect.value;
            if (targetRole === "auto") {
                if (!manualStartSelect.value) {
                    targetRole = "start";
                } else {
                    targetRole = "end";
                }
            }

            if (targetRole === "start") {
                manualStartSelect.value = matchedNode.id;
            } else {
                manualEndSelect.value = matchedNode.id;
            }

            ocrOutput.textContent =
                `OCR: "${detectedText}" → ${nodeDisplayName(matchedNode)} (${targetRole.toUpperCase()})`;

            if (manualStartSelect.value && manualEndSelect.value) {
                await applyRoute(manualStartSelect.value, manualEndSelect.value);
            } else {
                drawGraphLayer();
            }
        } catch (err) {
            ocrOutput.textContent = `OCR error: ${err.message}`;
        }
    });

    // ==========================================
    // 11. NODE CLICK ACTION
    // ==========================================

    function handleNodeClick(id) {
        if (mode === "delete") {
            deleteNode(id);
            return;
        }

        if (mode === "connect") {
            if (!pendingId) {
                pendingId = id;
                status.textContent = `First node: ${id}. Select second node to connect.`;
                drawGraphLayer();
            } else {
                const first = pendingId;
                pendingId = null;
                connectNodes(first, id, false);
            }
            return;
        }

        if (mode === "route") {
            if (!routeStartId) {
                clearActiveRoute(false);
                routeStartId = id;
                manualStartSelect.value = id;
                status.textContent = `Start: ${id}. Select destination node.`;
                drawGraphLayer();
            } else {
                const start = routeStartId;
                routeStartId = null;
                applyRoute(start, id);
            }
            return;
        }

        selectNode(id);
    }

    // ==========================================
    // 12. DRAW STATIC GRAPH LAYER & ANIMATION LAYER SEPARATELY
    // ==========================================

    function isNodeVisuallyHidden(node) {
        if (!node.hidden) return false;
        if (showHiddenNodes) return false;
        if (node.id === selectedId || node.id === pendingId || routePath.includes(node.id)) {
            return false;
        }
        return true;
    }

    function drawGraphLayer() {
        staticLayer.replaceChildren();

        edges.forEach(edge => {
            const a = nodeById(edge.from);
            const b = nodeById(edge.to);
            if (!a || !b) return;

            const edgeHidden = !showHiddenNodes && (a.hidden || b.hidden);

            const line = createSvg("line", {
                x1: a.x,
                y1: a.y,
                x2: b.x,
                y2: b.y,
                stroke: "#2474D2",
                "stroke-width": 2.5,
                "stroke-linecap": "round",
                opacity: edgeHidden ? 0 : (animatedRouteSegments.length ? 0.35 : 0.9),
                "pointer-events": "none"
            });
            staticLayer.append(line);

            if (mode === "delete" && !edgeHidden) {
                const hit = createSvg("line", {
                    x1: a.x,
                    y1: a.y,
                    x2: b.x,
                    y2: b.y,
                    stroke: "transparent",
                    "stroke-width": 16,
                    class: "edge-hit"
                });
                hit.addEventListener("click", event => {
                    event.stopPropagation();
                    deleteEdge(edge);
                });
                staticLayer.append(hit);
            }
        });

        if (animatedRouteSegments.length > 0) {
            animatedRouteSegments.forEach(seg => {
                if (seg.points.length < 2) return;
                const dAttr = seg.points
                    .map((p, idx) => `${idx === 0 ? "M" : "L"} ${p.x} ${p.y}`)
                    .join(" ");

                staticLayer.append(createSvg("path", {
                    d: dAttr,
                    fill: "none",
                    stroke: "#E63946",
                    "stroke-width": 4.5,
                    "stroke-linecap": "round",
                    "stroke-linejoin": "round",
                    opacity: 0.9,
                    "pointer-events": "none"
                }));

                staticLayer.append(createSvg("path", {
                    d: dAttr,
                    fill: "none",
                    stroke: "#FAB61A",
                    "stroke-width": 3,
                    "stroke-linecap": "round",
                    "stroke-linejoin": "round",
                    "stroke-dasharray": "8 10",
                    class: "route-flow-line",
                    "pointer-events": "none"
                }));

                if (mode === "delete") {
                    const routeHit = createSvg("path", {
                        d: dAttr,
                        fill: "none",
                        stroke: "transparent",
                        "stroke-width": 18,
                        class: "route-hit"
                    });
                    routeHit.addEventListener("click", event => {
                        event.stopPropagation();
                        clearActiveRoute(true);
                    });
                    staticLayer.append(routeHit);
                }
            });
        }

        nodes.forEach(node => {
            if (isNodeVisuallyHidden(node)) return;

            const colors = {
                corridor: "#2474D2",
                door: "#20A66A",
                stairs: "#8B5CF6",
                lift: "#E89A25"
            };

            const isStart = routePath.length > 0 && node.id === routePath[0];
            const isEnd = routePath.length > 1 && node.id === routePath[routePath.length - 1];

            const active =
                node.id === selectedId ||
                node.id === pendingId ||
                node.id === routeStartId ||
                routePath.includes(node.id);

            const circle = createSvg("circle", {
                cx: node.x,
                cy: node.y,
                r: isStart || isEnd ? 8 : (active ? 7 : 5.5),
                fill: isStart ? "#16A34A" : (isEnd ? "#E63946" : (colors[node.type] || "#2474D2")),
                "fill-opacity": node.hidden ? 0.35 : 1,
                stroke: active ? "#111" : "#fff",
                "stroke-dasharray": node.hidden ? "2 2" : "none",
                "stroke-width": active ? 2.5 : 1.5,
                class: "node"
            });

            circle.addEventListener("click", event => {
                event.stopPropagation();
                handleNodeClick(node.id);
            });

            circle.addEventListener("pointerdown", event => {
                if (mode !== "select") return;

                event.stopPropagation();
                event.preventDefault();

                const startX = event.clientX;
                const startY = event.clientY;
                let moved = false;

                circle.setPointerCapture(event.pointerId);

                function move(moveEvent) {
                    const point = toSvgPoint(moveEvent.clientX, moveEvent.clientY);
                    if (!insideMap(point)) return;

                    if (Math.hypot(moveEvent.clientX - startX, moveEvent.clientY - startY) > 3) {
                        moved = true;
                    }
                    if (!moved) return;

                    node.x = point.x;
                    node.y = point.y;

                    clearActiveRoute(false);

                    circle.setAttribute("cx", node.x);
                    circle.setAttribute("cy", node.y);

                    staticLayer.querySelectorAll("[data-node-label]").forEach(label => {
                        if (label.getAttribute("data-node-label") === node.id) {
                            label.setAttribute("x", node.x + 8);
                            label.setAttribute("y", node.y - 8);
                        }
                    });
                }

                async function finish() {
                    circle.removeEventListener("pointermove", move);
                    circle.removeEventListener("pointerup", finish);
                    circle.removeEventListener("pointercancel", finish);

                    if (moved) {
                        circle.addEventListener(
                            "click",
                            e => e.stopImmediatePropagation(),
                            { once: true, capture: true }
                        );
                        drawGraphLayer();
                        await saveGraphToServerJson(`Moved ${node.id}`);
                    } else {
                        status.textContent = `Selected ${node.id}`;
                    }

                    selectNode(node.id);
                }

                circle.addEventListener("pointermove", move);
                circle.addEventListener("pointerup", finish);
                circle.addEventListener("pointercancel", finish);
            });

            staticLayer.append(circle);

            const tag = isStart ? " [START]" : (isEnd ? " [END]" : (node.hidden ? " [H]" : ""));
            const label = createSvg("text", {
                x: node.x + 8,
                y: node.y - 8,
                fill: "#111",
                stroke: "#fff",
                "stroke-width": 2.5,
                "paint-order": "stroke",
                "font-size": 10,
                "font-weight": "bold",
                opacity: node.hidden ? 0.65 : 1,
                "pointer-events": "none",
                "data-node-label": node.id
            });

            label.textContent = (node.label || node.id) + tag;
            staticLayer.append(label);
        });

        const hiddenCount = nodes.filter(n => n.hidden).length;
        counts.textContent =
            `${nodes.length} nodes (${hiddenCount} invisible) · ${edges.length} edges`;
    }

    function drawAnimationLayer() {
        animLayer.replaceChildren();
        if (!animatedRouteSegments.length) return;

        const pointer = getPointAlongAnimatedRoute(animProgress);
        if (!pointer) return;

        const arrowGroup = createSvg("g", {
            transform: `translate(${pointer.x}, ${pointer.y}) rotate(${pointer.angle})`,
            "pointer-events": "none"
        });

        arrowGroup.append(createSvg("circle", {
            cx: 0,
            cy: 0,
            r: 8,
            fill: "#FAB61A",
            opacity: 0.35,
            class: "pulse-ring"
        }));

        arrowGroup.append(createSvg("polygon", {
            points: "8,0 -5,-5 -2.5,0 -5,5",
            fill: "#111",
            stroke: "#FAB61A",
            "stroke-width": 1.5
        }));

        animLayer.append(arrowGroup);
    }

    // ==========================================
    // 13. ADD NODE BY CLICKING MAP
    // ==========================================

    viewport.addEventListener("click", async event => {
        if (mode !== "add") return;
        if (event.target.closest?.(".node, .edge-hit, .route-hit")) return;

        const point = toSvgPoint(event.clientX, event.clientY);
        if (!insideMap(point)) return;

        await addNode(point);
    });

    // ==========================================
    // 14. ZOOM
    // ==========================================

    function renderView() {
        offsetX = clamp(offsetX, viewport.clientWidth * (1 - scale), 0);
        offsetY = clamp(offsetY, viewport.clientHeight * (1 - scale), 0);

        content.style.transform =
            `translate(${offsetX}px, ${offsetY}px) scale(${scale})`;

        document.getElementById("zoom-label").textContent =
            Math.round(scale * 100) + "%";
    }

    function zoom(factor, x, y) {
        const newScale = clamp(scale * factor, 1, 6);
        const ratio = newScale / scale;

        offsetX = x - (x - offsetX) * ratio;
        offsetY = y - (y - offsetY) * ratio;

        scale = newScale;
        renderView();
    }

    document.getElementById("zoom-in").onclick = () => {
        zoom(1.25, viewport.clientWidth / 2, viewport.clientHeight / 2);
    };

    document.getElementById("zoom-out").onclick = () => {
        zoom(0.8, viewport.clientWidth / 2, viewport.clientHeight / 2);
    };

    document.getElementById("zoom-reset").onclick = () => {
        scale = 1;
        offsetX = 0;
        offsetY = 0;
        renderView();
    };

    viewport.addEventListener("wheel", event => {
        event.preventDefault();
        const box = viewport.getBoundingClientRect();
        zoom(
            event.deltaY < 0 ? 1.12 : 1 / 1.12,
            event.clientX - box.left,
            event.clientY - box.top
        );
    }, { passive: false });

    // ==========================================
    // 15 & 16. DOWNLOAD / IMPORT JSON
    // ==========================================

    document.getElementById("export-json").addEventListener("click", () => {
        const graph = {
            version: 1,
            floor: 1,
            coordinate_system: "svg-viewbox",
            viewBox: [bounds.x, bounds.y, bounds.width, bounds.height],
            nodes,
            edges
        };

        const blob = new Blob([JSON.stringify(graph, null, 2)], { type: "application/json" });
        const url = URL.createObjectURL(blob);
        const link = document.createElement("a");
        link.href = url;
        link.download = "floow-1-navigation.json";
        document.body.append(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(url), 1000);
        status.textContent = "Navigation JSON downloaded.";
    });

    const fileInput = document.getElementById("file-input");
    document.getElementById("import-json").addEventListener("click", () => fileInput.click());

    fileInput.addEventListener("change", async () => {
        const file = fileInput.files[0];
        if (!file) return;

        try {
            const imported = JSON.parse(await file.text());
            if (!Array.isArray(imported.nodes) || !Array.isArray(imported.edges)) {
                throw new Error("Invalid navigation JSON.");
            }

            nodes = imported.nodes.map(node => ({
                id: String(node.id),
                x: Number(node.x),
                y: Number(node.y),
                type: String(node.type || "corridor"),
                label: String(node.label || ""),
                svg_id: node.svg_id || null,
                hidden: Boolean(node.hidden)
            }));

            edges = imported.edges.map(edge => ({
                from: String(edge.from),
                to: String(edge.to)
            }));

            nextId = Math.max(
                0,
                ...nodes.map(node => Number(String(node.id).replace(/\D/g, "")) || 0)
            ) + 1;

            selectedId = null;
            pendingId = null;
            clearActiveRoute(false);
            refreshNodeSelectors();
            drawGraphLayer();
            await saveGraphToServerJson("Navigation JSON imported");
        } catch (error) {
            status.textContent = `Import failed: ${error.message}`;
        }

        fileInput.value = "";
    });

    // ==========================================
    // 17. INITIALIZE
    // ==========================================

    setMode("add");
    renderView();
    drawGraphLayer();
    loadGraphFromServerJson();

})();
</script>

</body>
</html>