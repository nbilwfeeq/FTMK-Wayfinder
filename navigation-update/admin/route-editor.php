<?php

require_once dirname(__DIR__, 2) . '/admin/includes/init.php';
if (session_status() === PHP_SESSION_NONE) session_start();
$floor = filter_var($_GET['floor'] ?? '1', FILTER_VALIDATE_INT);
if (!in_array($floor, [1, 2, 3, 4], true)) {
    http_response_code(400);
    exit('Invalid floor.');
}

// Before public deployment, enforce your existing administrator authentication here.
$_SESSION['navigation_token'] ??= bin2hex(random_bytes(32));
/* FCNFLS - Level 1 Navigation Graph Editor */
$svgFile = dirname(__DIR__, 2) 
    . '/assets/images/maps/floor-' 
    . $floor 
    . '.svg';
if (!is_file($svgFile)) {
    http_response_code(500);
    exit('Level ' . $floor . ' SVG not found.');
}
$svgMarkup = file_get_contents($svgFile);
if (preg_match(
    '~<\s*(script|foreignObject)\b|\bon\w+\s*=~i',
    $svgMarkup
)) {
    http_response_code(500);
    exit('Unsupported SVG content.');
}
$adminPageTitle = at('road');
require dirname(__DIR__, 2) . '/admin/includes/header.php';
?>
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
.route-editor-main {
    max-width: 1500px;
    margin: auto;
    padding: 22px;
}
h1 {
    margin: 0 0 8px;
    font-size: 24px;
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
.layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 310px;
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
/* IMPORTANT:
   Disable interaction ONLY on original floor plan.
   Do not disable navigation overlay objects.
*/
#map-content > svg:not(#graph-overlay) {
    pointer-events: none;
}
#map-content > svg:not(#graph-overlay) * {
    pointer-events: none !important;
}
/* Interactive navigation overlay */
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
#graph-overlay .edge-hit {
    pointer-events: stroke !important;
    cursor: pointer !important;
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
    margin: 12px 0 5px;
    color: #bbb;
    font-size: 13px;
}
.panel input,
.panel select {
    width: 100%;
}
.panel button {
    width: 100%;
    margin-top: 10px;
}
.status {
    color: #FAB61A;
    font-size: 13px;
}
.small {
    font-size: 12px;
}
#selection-info {
    color: #eee;
    overflow-wrap: anywhere;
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

:root{color-scheme:dark;--gold:#f4c44e;--panel:#202b25;--muted:#b8c8bb;--border:#39483e}
body{background:#131b17;color:#f5f5ef;font-family:system-ui,Arial,sans-serif}.route-editor-main{max-width:1600px;padding:24px}h1{font-size:28px}p{color:var(--muted)}.eyebrow{font-size:11px;letter-spacing:.16em;color:var(--gold);font-weight:700}.studio-header{display:flex;justify-content:space-between;align-items:center;gap:20px;flex-wrap:wrap;margin-bottom:22px}.studio-header p{margin:5px 0}.floor-tag{border:1px solid var(--border);padding:10px 16px;border-radius:8px;font-size:13px}.layout{grid-template-columns:minmax(0,1fr) 320px;gap:18px}.workspace,.panel{background:var(--panel);border:1px solid var(--border);border-radius:16px;padding:16px;min-width:0}.toolbar{margin:0;gap:6px}.tool-group{display:flex;flex-wrap:wrap;gap:6px}.tool-group button{flex:1;white-space:nowrap}.tool-caption{font-size:11px;color:var(--muted);letter-spacing:.1em;margin:0 0 8px;text-transform:uppercase}.toolbar button,button,select,input{background:#29382f;border-color:#46594b;border-radius:8px}button:hover{background:#3a4d40}button.active,#save-graph{background:var(--gold);color:#172019;border-color:var(--gold);font-weight:700}button:disabled{opacity:.45;cursor:not-allowed}button:focus-visible,input:focus-visible,select:focus-visible,summary:focus-visible{outline:2px solid var(--gold);outline-offset:3px}.guide{margin:14px 0;padding:12px 14px;border-left:3px solid var(--gold);background:#17231c;border-radius:0 8px 8px 0}.guide strong{display:block;color:var(--gold);font-size:13px}.guide p{margin:5px 0;font-size:13px;color:#f5f5ef}.map-bar{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin:12px 0}.map-bar h2{font-size:16px;margin:0}.zoom-tools{display:flex;gap:6px;align-items:center}.zoom-tools button{padding:7px 12px}#viewport{height:clamp(400px,65vh,780px);min-height:0;cursor:default;border-radius:10px}.legend{display:flex;flex-wrap:wrap;gap:14px;margin-top:12px;font-size:12px;color:var(--muted)}.legend i{display:inline-block;width:10px;height:10px;border-radius:50%;margin-right:5px}.panel h2{font-size:18px}.panel h3{font-size:14px;margin:0 0 8px}.panel label{color:var(--muted)}.panel input,.panel select{min-width:0}.panel hr{border-color:var(--border)}#selection-info{background:#17231c;padding:12px;border-radius:8px;line-height:1.6}.status{color:var(--gold)}#counts{margin:0;font-size:12px;color:var(--muted)}details{margin-top:12px}summary{cursor:pointer;color:var(--muted);font-size:13px}.danger-tool{color:#ffb7bf}.small{line-height:1.6}.save-note{font-size:12px;color:var(--muted)}@media(max-width:900px){.route-editor-main{padding:12px}.layout{grid-template-columns:1fr}#viewport{height:55vh;min-height:300px}.studio-header{margin-bottom:12px}}@media(prefers-reduced-motion:reduce){*{scroll-behavior:auto!important}}

#graph-overlay .node:hover .node-halo,#graph-overlay .node:focus-visible .node-halo{stroke:#594000;stroke-width:2;opacity:1} #graph-overlay .node:focus-visible{outline:none}
.node-label{pointer-events:none}.node-tools{display:flex;gap:12px;align-items:center;flex-wrap:wrap;margin:10px 0;color:#c3d0c5;font-size:13px}.node-tools select{padding:6px}.node-tools input{max-width:240px}.node-tools button{padding:7px 12px}
#node-tooltip{position:fixed;z-index:1000;pointer-events:none;background:#131b17;color:#fff;border:1px solid #526858;border-radius:10px;padding:10px 14px;max-width:min(290px,calc(100vw - 16px));box-shadow:0 5px 20px #0004;overflow-wrap:anywhere;font-size:13px}#node-tooltip[hidden]{display:none}#node-tooltip strong{display:block;color:#f4c44e;margin-bottom:4px}#node-tooltip span{color:#c1d0c5;font-size:12px}

:root{color-scheme:light;--gold:#ffb719;--panel:#fff;--muted:#68717d;--border:#e1e1e5;--ink:#15171a}
body{background:#f3f3f5;color:var(--ink);font-family:Arial,system-ui,sans-serif;font-size:14px}
.admin-bar{background:white;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;padding:20px 3%;gap:12px;min-height:76px}.breadcrumbs{display:flex;align-items:center;gap:14px;color:var(--muted)}.breadcrumbs strong{color:var(--ink)}.admin-brand{font-size:12px;font-weight:700;color:#986000;letter-spacing:.08em}
.route-editor-main{max-width:none;padding:32px 2.85%}.studio-header{margin-bottom:28px}.studio-header h1{font-size:36px;letter-spacing:-1.3px;margin:12px 0}.eyebrow{color:#986000;letter-spacing:.15em}.floor-tag{background:white;color:var(--ink);border-radius:12px}.layout{grid-template-columns:minmax(0,1fr) 320px;gap:16px}.workspace,.panel{background:white;border:1px solid var(--border);border-radius:20px;padding:24px;box-shadow:none}.summary-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin-bottom:24px}.summary-card{background:white;border:1px solid var(--border);border-radius:20px;padding:24px}.summary-icon{width:44px;height:44px;border-radius:14px;background:#fff0cc;color:#986000;display:grid;place-items:center;margin-bottom:18px}.summary-icon svg{width:23px;height:23px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}.summary-card p{margin:0 0 8px}.summary-card strong{font-size:34px;line-height:1.2;color:var(--ink)}
button,select,input,.toolbar button{background:white;color:var(--ink);border:1px solid var(--border);border-radius:11px;padding:12px;font-size:13px}button:hover{background:#f5f5f7}button.active,#save-graph{background:var(--gold);border-color:var(--gold);color:#171717;font-weight:600}button.active:hover,#save-graph:hover{background:#efa900}.danger-tool{color:#b42318}.guide{background:#fff8e7;border-left-color:var(--gold);margin:18px 0}.guide strong,.status{color:#875600}.guide p{color:#51432c}.tool-caption{color:var(--muted);font-weight:600}.map-bar{margin:18px 0 12px}.map-bar h2{font-size:17px}#viewport{border:1px solid var(--border);border-radius:12px;background:#f6f4ef}.node-tools{color:var(--muted)}.node-tools input{flex:1;min-width:120px}.legend{color:var(--muted)}.legend span[style]{color:#986000!important}.panel h2{font-size:21px;margin-top:8px}.panel label{color:#505762}.panel h3{color:var(--ink)}#selection-info{background:#f5f5f7;color:var(--ink);border:1px solid var(--border)}.panel hr{border-color:var(--border)}#node-tooltip{background:#fff;color:var(--ink);border-color:var(--border);box-shadow:0 6px 24px #0002}#node-tooltip strong{color:#875600}#node-tooltip span{color:var(--muted)}.save-note,summary{color:var(--muted)}
@media(max-width:1000px){.layout{grid-template-columns:1fr}.workspace,.panel{padding:16px}}@media(max-width:600px){.route-editor-main{padding:20px 12px}.studio-header h1{font-size:28px}.summary-grid{gap:8px}.summary-card{padding:12px;border-radius:12px}.summary-card strong{font-size:25px}.summary-card p{font-size:12px}.summary-icon{width:34px;height:34px;margin-bottom:10px}.admin-bar{padding:16px 12px}.admin-brand{font-size:10px}.tool-group button{white-space:normal}}

</style>

<!--<header class="admin-bar"><nav class="breadcrumbs" aria-label="Breadcrumb"><span>Admin</span><span aria-hidden="true">›</span><strong>Routes</strong></nav><span class="admin-brand"><?= e(APP_NAME . ($language === 'ms' ? ' · PENGURUSAN' : ' · MANAGEMENT')) ?></span></header>-->
<div class="route-editor-main">
<header class="studio-header"><div><div class="eyebrow"><?= e(APP_NAME . ($language === 'ms' ? ' · PENGURUSAN' : ' · MANAGEMENT')) ?></div><h1><?= e($language === 'ms' ? 'Pengurusan Laluan' : 'Route Management') ?></h1><p><?= e($language === 'ms' ? 'Urus titik navigasi, sambungan dan laluan berjalan dalam bangunan.' : 'Manage navigation points, connections and indoor walking routes.') ?></p></div><div class="floor-tag"><?= e($language === 'ms' ? 'ARAS' : 'LEVEL') ?> <?= sprintf("%02d", $floor) ?> · <?= e($language === 'ms' ? 'Graf navigasi' : 'Navigation graph') ?></div></header>
 <section class="summary-grid" aria-label="<?= e($language === 'ms' ? 'Ringkasan navigasi' : 'Navigation summary') ?>"><div class="summary-card"><div class="summary-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="6" cy="18" r="3"/><circle cx="18" cy="6" r="3"/><path d="M8 16 16 8"/></svg></div><p><?= e($language === 'ms' ? 'Titik Navigasi' : 'Navigation Points') ?></p><strong id="summary-nodes">0</strong></div><div class="summary-card"><div class="summary-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 17 10 11 15 15 21 5"/><circle cx="4" cy="17" r="2"/><circle cx="21" cy="5" r="2"/></svg></div><p><?= e($language === 'ms' ? 'Jumlah Sambungan' : 'Total Connections') ?></p><strong id="summary-edges">0</strong></div><div class="summary-card"><div class="summary-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 10 5-10 5L2 8zM2 12l10 5 10-5M2 16l10 5 10-5"/></svg></div><p><?= e($language === 'ms' ? 'Aras Semasa' : 'Current Floor') ?></p><strong id="summary-floor"><?= sprintf("%02d", $floor) ?></strong></div></section>
<div class="layout">
<section class="workspace" aria-label="<?= e($language === 'ms' ? 'Ruang penyuntingan peta' : 'Map editing workspace') ?>">

<!--floor selection-->
<div class="map-bar">
    <label for="floor-select"><?= e($language === 'ms' ? 'Pilih aras' : 'Select floor') ?></label>

    <select id="floor-select">
        <option value="1" <?= $floor === 1 ? 'selected' : '' ?>>
            <?= e($language === 'ms' ? 'Aras 1' : 'Level 1') ?>
        </option>

        <option value="2" <?= $floor === 2 ? 'selected' : '' ?>>
            <?= e($language === 'ms' ? 'Aras 2' : 'Level 2') ?>
        </option>

        <option value="3" <?= $floor === 3 ? 'selected' : '' ?>>
            <?= e($language === 'ms' ? 'Aras 3' : 'Level 3') ?>
        </option>

        <option value="4" <?= $floor === 4 ? 'selected' : '' ?>>
            <?= e($language === 'ms' ? 'Aras 4' : 'Level 4') ?>
        </option>
    </select>
</div>

<p class="tool-caption"><?= e($language === 'ms' ? 'Alat penyuntingan' : 'Editing tools') ?></p>
<div class="tool-group toolbar">
<button id="mode-select" class="active"><?= e($language === 'ms' ? '1 · Pilih / Edit' : '1 · Select / Edit') ?></button>
<button id="mode-add"><?= e($language === 'ms' ? '2 · Tambah titik' : '2 · Add point') ?></button>
<button id="mode-connect"><?= e($language === 'ms' ? '3 · Sambung titik' : '3 · Connect points') ?></button>
<button id="mode-route"><?= e($language === 'ms' ? '4 · Uji laluan' : '4 · Test route') ?></button>
<button id="mode-delete" class="danger-tool"><?= e($language === 'ms' ? 'Padam' : 'Delete') ?></button>
</div>
<div class="guide"><strong id="mode-guide"><?= e($language === 'ms' ? 'Pilih / Edit' : 'Select / Edit') ?></strong><p id="status" class="status" role="status" aria-live="polite"><?= e($language === 'ms' ? 'Memuatkan graf navigasi…' : 'Loading navigation graph…') ?></p></div>
<div class="map-bar"><div><h2><?= e($language === 'ms' ? 'Pelan aras' : 'Floor plan') ?></h2><p id="counts"><?= e($language === 'ms' ? '0 titik · 0 sambungan' : '0 nodes · 0 edges') ?></p></div><div class="zoom-tools"><button id="zoom-out" aria-label="<?= e($language === 'ms' ? 'Zum keluar' : 'Zoom out') ?>">−</button><strong id="zoom-label">100%</strong><button id="zoom-in" aria-label="<?= e($language === 'ms' ? 'Zum masuk' : 'Zoom in') ?>">+</button><button id="zoom-reset"><?= e($language === 'ms' ? 'Gambaran keseluruhan' : 'Overview') ?></button></div></div>
<div id="viewport"><div id="map-content"><?= $svgMarkup ?><svg id="graph-overlay"></svg></div></div>
<div class="node-tools"><label for="label-mode"><?= e($language === 'ms' ? 'Label peta' : 'Map labels') ?></label><select id="label-mode"><option value="selected"><?= e($language === 'ms' ? 'Petua alat sahaja' : 'Tooltip only') ?></option><option value="ids"><?= e($language === 'ms' ? 'Nombor titik' : 'Point numbers') ?></option><option value="names"><?= e($language === 'ms' ? 'Nama bilik' : 'Room names') ?></option></select><label for="point-search"><?= e($language === 'ms' ? 'Cari titik' : 'Find point') ?></label><input id="point-search" placeholder="<?= e($language === 'ms' ? 'Nama bilik atau ID titik' : 'Room name or point ID') ?>" type="search"><button id="find-point" type="button"><?= e($language === 'ms' ? 'Cari' : 'Find') ?></button></div><div class="legend"><span><i style="background:#ffb719;box-shadow:0 0 0 3px #ffb71944"></i><?= e($language === 'ms' ? 'Koridor / persimpangan' : 'Corridor / junction') ?></span><span style="color:#ffb719">&#9679; Room pin</span><span><?= e($language === 'ms' ? 'Penanda tangga: ikon tangga' : 'Stair pin: steps icon') ?></span><span><?= e($language === 'ms' ? 'Penanda lif: ikon lif' : 'Lift pin: lift icon') ?></span><span style="color:#ffb719">&#9477; Dashed connection / test route</span></div>
<p class="small"><?= e($language === 'ms' ? 'Tatal untuk zum. Gunakan Pilih / Edit untuk mengalih titik. Sambungkan hanya titik yang dihubungkan oleh koridor yang boleh dilalui.' : 'Scroll to zoom. Use Select / Edit to move a point. Connect only points joined by a walkable corridor.') ?></p>
</section>
<aside class="panel"><div class="eyebrow"><?= e($language === 'ms' ? 'PEMERIKSA TITIK' : 'POINT INSPECTOR') ?></div><h2><?= e($language === 'ms' ? 'Ciri-ciri titik' : 'Point properties') ?></h2><p class="small" id="inspector-help"><?= e($language === 'ms' ? 'Pilih titik sedia ada untuk menyunting cirinya.' : 'Select an existing point to edit its properties.') ?></p>
<label for="node-type"><?= e($language === 'ms' ? 'Jenis titik' : 'Point type') ?></label><select id="node-type"><option value="corridor"><?= e($language === 'ms' ? 'Koridor / Persimpangan' : 'Corridor / Junction') ?></option><option value="door"><?= e($language === 'ms' ? 'Pintu Masuk Bilik' : 'Room Entrance') ?></option><option value="stairs"><?= e($language === 'ms' ? 'Pintu Masuk Tangga' : 'Stairs Entrance') ?></option><option value="lift"><?= e($language === 'ms' ? 'Pintu Masuk Lif' : 'Lift Entrance') ?></option></select>
<label for="node-name"><?= e($language === 'ms' ? 'Nama titik' : 'Point name') ?></label><input id="node-name" placeholder="<?= e($language === 'ms' ? 'cth. Makmal Multimedia' : 'e.g. Makmal Multimedia') ?>">
<label for="facility-id"><?= e($language === 'ms' ? 'ID SVG terpaut (pilihan)' : 'Linked SVG ID (optional)') ?></label><select id="facility-id"><option value=""><?= e($language === 'ms' ? 'Tiada' : 'None') ?></option></select>
<h3 style="margin-top:18px"><?= e($language === 'ms' ? 'Titik dipilih' : 'Selected point') ?></h3><p id="selection-info" class="small"><?= e($language === 'ms' ? 'Tiada titik dipilih.' : 'No node selected.') ?></p><button id="update-node" disabled><?= e($language === 'ms' ? 'Kemas kini titik dipilih' : 'Update selected point') ?></button>
<hr><h3><?= e($language === 'ms' ? 'Simpan kerja anda' : 'Save your work') ?></h3><button id="save-graph" disabled><?= e($language === 'ms' ? 'Simpan graf navigasi' : 'Save navigation graph') ?></button><p class="save-note"><?= e($language === 'ms' ? 'Simpan perubahan supaya tersedia dalam sistem navigasi.' : 'Save changes to make them available to the navigation system.') ?></p>
<details><summary><?= e($language === 'ms' ? 'Import / eksport sandaran' : 'Import / export backup') ?></summary><button id="export-json"><?= e($language === 'ms' ? 'Eksport JSON' : 'Export JSON') ?></button><button id="import-json"><?= e($language === 'ms' ? 'Import JSON' : 'Import JSON') ?></button><input type="file" id="file-input" accept=".json,application/json"></details>
</aside></div>
</div>
<div id="node-tooltip" role="tooltip" hidden><strong></strong><span></span></div>
<script>
(() => {
    "use strict";
    const isBM = <?= json_encode($language === 'ms') ?>;
    const dictionary = {[<?= json_encode(APP_NAME . " · MANAGEMENT", JSON_HEX_TAG) ?>]: <?= json_encode(APP_NAME . " · PENGURUSAN", JSON_HEX_TAG) ?>, "Route Management": "Pengurusan Laluan", "Manage navigation points, connections and indoor walking routes.": "Urus titik navigasi, sambungan dan laluan berjalan dalam bangunan.", "Navigation graph": "Graf navigasi", "Navigation Points": "Titik Navigasi", "Total Connections": "Jumlah Sambungan", "Current Floor": "Aras Semasa", "Select floor": "Pilih aras", "Editing tools": "Alat penyuntingan", "1 · Select / Edit": "1 · Pilih / Edit", "2 · Add point": "2 · Tambah titik", "3 · Connect points": "3 · Sambung titik", "4 · Test route": "4 · Uji laluan", "Delete": "Padam", "Select / Edit": "Pilih / Edit", "Loading navigation graph…": "Memuatkan graf navigasi…", "Floor plan": "Pelan aras", "0 nodes · 0 edges": "0 titik · 0 sambungan", "Overview": "Gambaran keseluruhan", "Map labels": "Label peta", "Tooltip only": "Petua alat sahaja", "Point numbers": "Nombor titik", "Room names": "Nama bilik", "Find point": "Cari titik", "Find": "Cari", "Corridor / junction": "Koridor / persimpangan", "Room pin": "Penanda bilik", "Stair pin: steps icon": "Penanda tangga: ikon tangga", "Lift pin: lift icon": "Penanda lif: ikon lif", "Dashed connection / test route": "Sambungan putus-putus / laluan ujian", "Scroll to zoom. Use Select / Edit to move a point. Connect only points joined by a walkable corridor.": "Tatal untuk zum. Gunakan Pilih / Edit untuk mengalih titik. Sambungkan hanya titik yang dihubungkan oleh koridor yang boleh dilalui.", "POINT INSPECTOR": "PEMERIKSA TITIK", "Point properties": "Ciri-ciri titik", "Select an existing point to edit its properties.": "Pilih titik sedia ada untuk menyunting cirinya.", "Point type": "Jenis titik", "Corridor / Junction": "Koridor / Persimpangan", "Room Entrance": "Pintu Masuk Bilik", "Stairs Entrance": "Pintu Masuk Tangga", "Lift Entrance": "Pintu Masuk Lif", "Point name": "Nama titik", "Linked SVG ID (optional)": "ID SVG terpaut (pilihan)", "None": "Tiada", "Selected point": "Titik dipilih", "No node selected.": "Tiada titik dipilih.", "Update selected point": "Kemas kini titik dipilih", "Save your work": "Simpan kerja anda", "Save navigation graph": "Simpan graf navigasi", "Save changes to make them available to the navigation system.": "Simpan perubahan supaya tersedia dalam sistem navigasi.", "Import / export backup": "Import / eksport sandaran", "Export JSON": "Eksport JSON", "Import JSON": "Import JSON", "Room name or point ID": "Nama bilik atau ID titik", "e.g. Makmal Multimedia": "cth. Makmal Multimedia", "Zoom out": "Zum keluar", "Zoom in": "Zum masuk", "Navigation summary": "Ringkasan navigasi", "Map editing workspace": "Ruang penyuntingan peta", "Level 1": "Aras 1", "Level 2": "Aras 2", "Level 3": "Aras 3", "Level 4": "Aras 4", "SVG requires a valid viewBox with positive width and height.": "SVG memerlukan viewBox yang sah.", "Add a point": "Tambah titik", "Connect two points": "Sambung dua titik", "Delete a point or connection": "Padam titik atau sambungan", "Test a walking route": "Uji laluan berjalan", "Choose a type and name, then click a walkable position on the map.": "Pilih jenis dan nama, kemudian klik lokasi yang boleh dilalui pada peta.", "Select an existing point to inspect or edit its properties.": "Pilih titik sedia ada untuk memeriksa atau menyunting cirinya.", "Ready to add a point.": "Sedia untuk menambah titik.", "Choose point properties, then click the map where the point belongs.": "Pilih ciri titik, kemudian klik lokasi titik pada peta.", "Step 1 of 2: select the first point on the map.": "Langkah 1 daripada 2: pilih titik pertama pada peta.", "Click or drag a node to edit it.": "Klik atau seret titik untuk menyuntingnya.", "Click a node or connection to delete.": "Klik titik atau sambungan untuk memadamnya.", "Step 1 of 2: select the starting point.": "Langkah 1 daripada 2: pilih titik permulaan.", "Unnamed point": "Titik tanpa nama", "Please select a node first.": "Sila pilih titik dahulu.", "Selected node not found.": "Titik dipilih tidak ditemui.", "Choose two different nodes.": "Pilih dua titik berbeza.", "Connection already exists.": "Sambungan sudah wujud.", "Delete this point and all its connections?": "Padam titik ini dan semua sambungannya?", "No connected route found.": "Tiada laluan bersambung ditemui.", "Enter a room name or point ID.": "Masukkan nama bilik atau ID titik.", "Several points match. Enter a more specific name or point ID.": "Beberapa titik sepadan. Masukkan nama atau ID yang lebih khusus.", "No matching point found.": "Tiada titik sepadan ditemui.", "Selected ": "Dipilih ", "Delete this connection?": "Padam sambungan ini?", "Click inside the SVG map area.": "Klik dalam kawasan peta SVG.", "Navigation JSON exported.": "JSON navigasi dieksport.", "Invalid navigation JSON.": "JSON navigasi tidak sah.", "Navigation JSON does not match SVG viewBox.": "JSON navigasi tidak sepadan dengan viewBox SVG.", "Invalid navigation nodes.": "Titik navigasi tidak sah.", "Invalid navigation connections.": "Sambungan navigasi tidak sah.", "Navigation graph loaded.": "Graf navigasi dimuatkan.", "Leave this floor without saving changes?": "Tinggalkan aras ini tanpa menyimpan perubahan?", "Load failed": "Gagal memuatkan", "No saved graph yet. Add nodes and save.": "Tiada graf tersimpan. Tambah titik dan simpan.", "Load failed: ": "Gagal memuatkan: ", ". Reload before saving.": ". Muat semula sebelum menyimpan.", "Save this graph to the server?": "Simpan graf ini ke pelayan?", "Save failed: ": "Gagal menyimpan: ", "Save failed": "Gagal menyimpan", "Replace the current workspace with this backup? Save afterward to publish it.": "Gantikan ruang kerja dengan sandaran ini? Simpan selepas itu untuk menerbitkannya."};
    const tr = text => isBM ? (dictionary[text] || text) : text;
    const FLOOR = <?= json_encode($floor) ?>;
    const SVG_NS = "http://www.w3.org/2000/svg";
    const viewport = document.getElementById("viewport");
    const content = document.getElementById("map-content");
    const svg = content.querySelector(
        "svg:not(#graph-overlay)"
    );
    const overlay = document.getElementById("graph-overlay");
    const status = document.getElementById("status");
    const counts = document.getElementById("counts");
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
    // 1. SVG VIEWBOX
    // ==========================================
    const vb = svg.viewBox.baseVal;
    if (!vb.width || !vb.height) {
        status.textContent = tr("SVG requires a valid viewBox with positive width and height.");
        return;
    }
    const bounds = {
        x: vb.x,
        y: vb.y,
        width: vb.width,
        height: vb.height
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
    // ==========================================
    // 2. GRAPH DATA
    // ==========================================
    let nodes = [];
    let edges = [];
    let nextId = 1;
    let mode = "select";
    let selectedId = null;
    let pendingId = null;
    let routeStartId = null;
    let routePath = [];
    let scale = 1;
    let offsetX = 0;
    let offsetY = 0;
    // ==========================================
    // 3. HELPERS
    // ==========================================
    function clamp(value, min, max) {
        return Math.min(max, Math.max(min, value));
    }
    function nodeById(id) {
        return nodes.find(node => node.id === id);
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
    function resetRoute() {
        routePath = [];
        routeStartId = null;
    }
    // ==========================================
    // 4. FACILITY OPTIONS
    // ==========================================
    function populateFacilities() {
        const ids = [...svg.querySelectorAll("[id]")]
            .map(element => element.id)
            .filter(id =>
                /^(?:(room|unavailable|restroom|stairs|lift)-\d+|f[234][_-].+)$/i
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
    // 5. MODES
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
        document.getElementById("mode-guide").textContent = ({add:tr("Add a point"),connect:tr("Connect two points"),select:tr("Select / Edit"),delete:tr("Delete a point or connection"),route:tr("Test a walking route")})[mode];
        document.getElementById("inspector-help").textContent = mode === "add" ? tr("Choose a type and name, then click a walkable position on the map.") : tr("Select an existing point to inspect or edit its properties.");
        viewport.style.cursor = mode === "add" ? "crosshair" : "default";
        if (mode === "add") { selectedId = null; nameInput.value = ""; facilityInput.value = ""; selectionInfo.textContent = tr("Ready to add a point."); }

        pendingId = null;
        routeStartId = null;
        Object.entries(modeButtons).forEach(
            ([key, button]) => {
                button.setAttribute("aria-pressed", String(key === mode));
                button.classList.toggle(
                    "active",
                    key === mode
                );
            }
        );
        const messages = {
            add: tr("Choose point properties, then click the map where the point belongs."),
            connect: tr("Step 1 of 2: select the first point on the map."),
            select: tr("Click or drag a node to edit it."),
            delete: tr("Click a node or connection to delete."),
            route: tr("Step 1 of 2: select the starting point.")
        };
        status.textContent = messages[mode];
        draw();
    }
    Object.entries(modeButtons).forEach(
        ([key, button]) => {
            button.addEventListener("click", () => {
                setMode(key);
            });
        }
    );
    // ==========================================
    // 6. ADD NODE
    // ==========================================
    function addNode(point) {
        const node = {
            id: `n${nextId++}`,
            x: point.x,
            y: point.y,
            type: typeInput.value,
            label: nameInput.value.trim(),
            svg_id: facilityInput.value || null
        };
        nodes.push(node);
        resetRoute();
        selectNode(node.id);
        status.textContent = (isBM ? `Titik ${node.label || node.id} ditambah. Pilih ciri titik seterusnya atau sambungkan titik.` : `Added ${node.label || node.id}. Choose properties for the next point, or connect points.`);
        nameInput.value = "";
        facilityInput.value = "";
        draw();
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
        selectionInfo.textContent =
            `${node.label || tr("Unnamed point")} | ID: ${node.id} | ` +
            `X: ${node.x} | ` +
            `Y: ${node.y} | ` +
            `Type: ${node.type}` +
            (node.svg_id
                ? ` | Linked: ${node.svg_id}`
                : "");
        draw();
    }
    document.getElementById("update-node")
    .addEventListener("click", (event) => {

        event.preventDefault();

        console.log("Update button clicked");
        console.log("Selected ID:", selectedId);

        // Check selected node
        if (!selectedId) {
            alert(tr("Please select a node first."));
            return;
        }

        const node = nodeById(selectedId);

        if (!node) {
            alert(tr("Selected node not found."));
            return;
        }

        // Get updated values
        const newLabel = nameInput.value.trim();
        const newType = typeInput.value;
        const newSvgId = facilityInput.value || null;

        console.log("New label:", newLabel);

        // Update existing node
        node.label = newLabel;
        node.type = newType;
        node.svg_id = newSvgId;

        // Reset previous route
        resetRoute();

        // Refresh map and selected information
        selectNode(node.id);

        console.log("Updated node:", node);

        status.textContent =
            (isBM ? `${node.id} dikemas kini. Sila simpan graf.` : `Updated ${node.id}. Please save the graph.`);

        //alert("Node successfully updated!");
        document.getElementById("save-graph").click();

    });
    // ==========================================
    // 8. CONNECT NODES
    // ==========================================
    function connectNodes(a, b) {
        if (a === b) {
            status.textContent =
                tr("Choose two different nodes.");
            return;
        }
        if (edgeExists(a, b)) {
            status.textContent =
                tr("Connection already exists.");
            return;
        }
        edges.push({
            from: a,
            to: b
        });
        resetRoute();
        status.textContent =
            (isBM ? `Sambungan ditambah: ${a} ↔ ${b}. Pilih titik pertama lain atau simpan kerja.` : `Connection added: ${a} ↔ ${b}. Select another first point or save your work.`);
        draw();
    }
    // ==========================================
    // 9. DELETE NODE OR EDGE
    // ==========================================
    function deleteNode(id) {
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
                tr("No node selected.");
        }
        pendingId = null;
        resetRoute();
        status.textContent =
            (isBM ? `${id} dipadam` : `Deleted ${id}`);
        draw();
    }
    function deleteEdge(edge) {
        edges = edges.filter(item =>
            item !== edge
        );
        resetRoute();
        status.textContent =
            (isBM ? `Sambungan ${edge.from} - ${edge.to} dipadam` : `Deleted connection ${edge.from} - ${edge.to}`);
        draw();
    }
    // ==========================================
    // 10. DIJKSTRA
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
    // ==========================================
    // 11. NODE CLICK ACTION
    // ==========================================
    function handleNodeClick(id) {
        
        if (mode === "delete") {
            if (confirm(tr("Delete this point and all its connections?"))) deleteNode(id);
            return;
        }
        if (mode === "connect") {
            if (!pendingId) {
                pendingId = id;
                status.textContent =
                    (isBM ? `Langkah 2 daripada 2: ${nodeById(id)?.label || id} dipilih. Klik titik sambungan seterusnya.` : `Step 2 of 2: ${nodeById(id)?.label || id} selected. Click the next connected point.`);
            } else {
                connectNodes(pendingId, id);
                pendingId = null;
            }
            draw();
            return;
        }
        if (mode === "route") {
            if (!routeStartId) {
                routeStartId = id;
                routePath = [];
                status.textContent =
                    (isBM ? `Langkah 2 daripada 2: ${nodeById(id)?.label || id} dipilih. Klik destinasi.` : `Step 2 of 2: ${nodeById(id)?.label || id} selected. Click the destination.`);
            } else {
                const start = routeStartId;
                routePath = shortestPath(
                    start,
                    id
                );
                status.textContent = routePath.length
                    ? (isBM ? `Laluan melalui ${routePath.length} titik ditemui. Ikuti garisan emas untuk menyemak laluan.` : `Route found through ${routePath.length} points. Follow the gold line to verify the path.`)
                    : tr("No connected route found.");
                routeStartId = null;
            }
            draw();
            return;
        }
        selectNode(id);
    }
    // ==========================================
    // 12. DRAW GRAPH
    // ==========================================
    const labelMode = document.getElementById("label-mode");
    labelMode.addEventListener("change", draw);
    function findPoint() {
        const query = document.getElementById("point-search").value.trim().toLowerCase();
        if (!query) { status.textContent = tr("Enter a room name or point ID."); return; }
        const exact = nodes.filter(n => n.id.toLowerCase() === query || n.label.toLowerCase() === query);
        const matches = exact.length ? exact : nodes.filter(n => n.label.toLowerCase().includes(query));
        if (matches.length !== 1) { status.textContent = matches.length ? tr("Several points match. Enter a more specific name or point ID.") : tr("No matching point found."); return; }
        setMode("select"); selectNode(matches[0].id);
        const matrix = overlay.getScreenCTM();
        if (matrix) { const pt = overlay.createSVGPoint(); pt.x=matches[0].x; pt.y=matches[0].y; const screen=pt.matrixTransform(matrix); const box=viewport.getBoundingClientRect(); offsetX += box.left + box.width/2-screen.x; offsetY += box.top + box.height/2-screen.y; renderView(); }
        status.textContent = tr("Selected ") + (matches[0].label || matches[0].id);
    }
    document.getElementById("find-point").addEventListener("click", findPoint);
    document.getElementById("point-search").addEventListener("keydown", e => { if(e.key === "Enter") findPoint(); });
    const nodeTooltip = document.getElementById("node-tooltip");
    function hideTooltip() { nodeTooltip.hidden = true; }
    function showTooltip(node, circle) {
        const names = {corridor:tr("Corridor / Junction"),door:tr("Room Entrance"),stairs:tr("Stairs Entrance"),lift:tr("Lift Entrance")};
        nodeTooltip.querySelector("strong").textContent = node.label || tr("Unnamed point");
        nodeTooltip.querySelector("span").textContent = node.id + " · " + (names[node.type] || node.type);
        nodeTooltip.hidden = false;
        const rect = circle.getBoundingClientRect();
        const w = nodeTooltip.offsetWidth, h = nodeTooltip.offsetHeight;
        nodeTooltip.style.left = Math.max(8, Math.min(window.innerWidth-w-8, rect.left+rect.width/2-w/2)) + "px";
        nodeTooltip.style.top = Math.max(8, Math.min(window.innerHeight-h-8, rect.top-h-10 >= 8 ? rect.top-h-10 : rect.bottom+10)) + "px";
    }
    window.addEventListener("scroll", hideTooltip, true);
    window.addEventListener("resize", hideTooltip);
    document.addEventListener("keydown", e => { if(e.key === "Escape") hideTooltip(); });
    function draw() {
        hideTooltip();
        document.getElementById("update-node").disabled = !selectedId || mode !== "select";
        overlay.replaceChildren();
        const highlightedEdges = new Set();
        for (
            let i = 0;
            i < routePath.length - 1;
            i++
        ) {
            highlightedEdges.add(
                [routePath[i], routePath[i + 1]]
                    .sort()
                    .join("|")
            );
        }
        // DRAW CONNECTIONS
        edges.forEach(edge => {
            const a = nodeById(edge.from);
            const b = nodeById(edge.to);
            if (!a || !b) return;
            const edgeKey = [
                edge.from,
                edge.to
            ].sort().join("|");
            const isRoute =
                highlightedEdges.has(edgeKey);
            const glow = createSvg("line", {x1:a.x,y1:a.y,x2:b.x,y2:b.y,stroke:"#ffb719","stroke-width":isRoute?10:7,opacity:isRoute?.32:.18,"stroke-linecap":"round","data-edge-from":edge.from,"data-edge-to":edge.to,"pointer-events":"none"});
            overlay.append(glow);
            const line = createSvg("line", {
                x1: a.x,
                y1: a.y,
                x2: b.x,
                y2: b.y,
                stroke: isRoute
                    ? "#F4C44E"
                    : "#b77b00",
                "stroke-width": isRoute ? 4 : 2.5,
                "stroke-dasharray": isRoute ? "9 5" : "6 4",
                "stroke-linecap": "round",
                opacity: 0.95,
                "data-edge-from": edge.from, "data-edge-to": edge.to,
                "pointer-events": "none"
            });
            overlay.append(line);
            // Invisible wider line for deleting edges.
            if (mode === "delete") {
                const hit = createSvg("line", {
                    x1: a.x,
                    y1: a.y,
                    x2: b.x,
                    y2: b.y,
                    stroke: "transparent",
                    "stroke-width": 14,
                    class: "edge-hit"
                });
                hit.addEventListener("click", event => {
                    event.stopPropagation();
                    if (confirm(tr("Delete this connection?"))) deleteEdge(edge);
                });
                overlay.append(hit);
            }
        });
        // DRAW NODES
        nodes.forEach(node => {
            const active = node.id === selectedId || node.id === pendingId || node.id === routeStartId;
            const circle = createSvg("g", {
                transform: `translate(${node.x} ${node.y})`,
                class: "node", tabindex: 0, role: "button", "aria-label": `${node.label || node.id}, ${node.type}`
            });
            const halo = createSvg("circle", {r:active?12:10,fill:"#ffb719","fill-opacity":.22,stroke:active?"#594000":"none","stroke-width":2,class:"node-halo"});
            circle.append(halo);
            if (node.type === "corridor") {
                circle.append(createSvg("circle", {r:5,fill:"#ffb719",stroke:"#946300","stroke-width":1}));
            } else {
                circle.append(createSvg("path", {d:"M0 0 C-4 -6 -9 -11 -9 -17 A9 9 0 1 1 9 -17 C9 -11 4 -6 0 0Z",fill:"#ffb719",stroke:"#946300","stroke-width":1}));
                if(node.type === "stairs") circle.append(createSvg("path", {d:"M-5 -13 H-1 V-17 H3 V-21 H6",fill:"none",stroke:"#24231e","stroke-width":1.8}));
                else if(node.type === "lift") {
                    circle.append(createSvg("rect", {x:-5,y:-23,width:10,height:12,rx:1,fill:"none",stroke:"#24231e","stroke-width":1.4}));
                    circle.append(createSvg("path", {d:"M-2 -13 V-21 M-4 -19 L-2 -21 L0 -19 M2 -21 V-13 M0 -15 L2 -13 L4 -15",fill:"none",stroke:"#24231e","stroke-width":1}));
                } else circle.append(createSvg("circle", {cy:-17,r:3.5,fill:"#24231e"}));
            }
            circle.append(createSvg("circle", {r:12,fill:"transparent"}));
            circle.dataset.pointId = node.id;
            circle.addEventListener("pointerenter", () => showTooltip(node, circle));
            circle.addEventListener("pointerleave", hideTooltip);
            circle.addEventListener("focus", () => showTooltip(node, circle));
            circle.addEventListener("blur", hideTooltip);
            circle.addEventListener("pointerdown", hideTooltip);
            circle.addEventListener("keydown", event => { if (event.key === "Enter" || event.key === " ") { event.preventDefault(); handleNodeClick(node.id); } });
            // Node click
            circle.addEventListener("click", event => {
                event.stopPropagation();
                handleNodeClick(node.id);
                const fresh = [...overlay.querySelectorAll(".node")].find(el => el.dataset.pointId === node.id);
                if (fresh && mode !== "delete") showTooltip(node, fresh);
            });
            // Drag node in Select/Edit mode
            circle.addEventListener("pointerdown", event => {
                if (mode !== "select") return;
                event.stopPropagation();
                event.preventDefault();
                const startX = event.clientX;
                const startY = event.clientY;
                let moved = false;
                circle.setPointerCapture(event.pointerId);
                function move(moveEvent) {
                    const point = toSvgPoint(
                        moveEvent.clientX,
                        moveEvent.clientY
                    );
                    if (!insideMap(point)) return;
                    if (
                        Math.hypot(
                            moveEvent.clientX - startX,
                            moveEvent.clientY - startY
                        ) > 3
                    ) {
                        moved = true;
                    }
                    if (!moved) return;
                    node.x = point.x;
                    node.y = point.y;
                    resetRoute();
                    // Update existing visual elements
                    // without rebuilding the dragged circle.
                    circle.setAttribute("transform", `translate(${node.x} ${node.y})`);
                    overlay.querySelectorAll(
                        "[data-node-label]"
                    ).forEach(label => {
                        if (
                            label.getAttribute(
                                "data-node-label"
                            ) === node.id
                        ) {
                            label.setAttribute(
                                "x",
                                node.x + 13
                            );
                            label.setAttribute(
                                "y",
                                node.y - 12
                            );
                        }
                    });
                    // Update connected line positions.
                    overlay.querySelectorAll(
                        "[data-edge-from]"
                    ).forEach(line => {
                        const from = line.getAttribute(
                            "data-edge-from"
                        );
                        const to = line.getAttribute(
                            "data-edge-to"
                        );
                        const a = nodeById(from);
                        const b = nodeById(to);
                        if (!a || !b) return;
                        line.setAttribute("x1", a.x);
                        line.setAttribute("y1", a.y);
                        line.setAttribute("x2", b.x);
                        line.setAttribute("y2", b.y);
                    });
                }
                function finish() {
                    circle.removeEventListener(
                        "pointermove",
                        move
                    );
                    circle.removeEventListener(
                        "pointerup",
                        finish
                    );
                    circle.removeEventListener(
                        "pointercancel",
                        finish
                    );
                    if (moved) {
                        // Prevent the click generated after drag
                        // from selecting a different object.
                        circle.addEventListener(
                            "click",
                            e => {
                                e.stopImmediatePropagation();
                            },
                            { once: true, capture: true }
                        );
                    }
                    selectNode(node.id);
                    if (!moved) { const fresh = [...overlay.querySelectorAll(".node")].find(el => el.dataset.pointId === node.id); if (fresh) showTooltip(node, fresh); }
                    status.textContent = moved
                        ? (isBM ? `${node.id} dialihkan` : `Moved ${node.id}`)
                        : (isBM ? `${node.id} dipilih` : `Selected ${node.id}`);
                }
                circle.addEventListener(
                    "pointermove",
                    move
                );
                circle.addEventListener(
                    "pointerup",
                    finish
                );
                circle.addEventListener(
                    "pointercancel",
                    finish
                );
            });
            overlay.append(circle);
            const label = createSvg("text", {
                x: node.x + 13,
                y: node.y - 12,
                fill: "#111",
                stroke: "#fff",
                "stroke-width": 2.5,
                "paint-order": "stroke",
                "font-size": 10,
                "font-weight": "bold",
                "pointer-events": "none",
                "data-node-label": node.id
            });
            label.textContent = labelMode.value === "ids" ? node.id : (node.label || node.id);
            if (labelMode.value !== "selected") overlay.append(label);
        });
        // Attach edge IDs for live dragging.
        overlay.querySelectorAll("line").forEach(line => {
            if (line.hasAttribute("data-edge-from")) return;
            const x1 = Number(line.getAttribute("x1"));
            const y1 = Number(line.getAttribute("y1"));
            const x2 = Number(line.getAttribute("x2"));
            const y2 = Number(line.getAttribute("y2"));
            const edge = edges.find(item => {
                const a = nodeById(item.from);
                const b = nodeById(item.to);
                return a && b &&
                    a.x === x1 && a.y === y1 &&
                    b.x === x2 && b.y === y2;
            });
            if (edge) {
                line.setAttribute(
                    "data-edge-from",
                    edge.from
                );
                line.setAttribute(
                    "data-edge-to",
                    edge.to
                );
            }
        });
        counts.textContent =
            (isBM ? `${nodes.length} titik · ${edges.length} sambungan` : `${nodes.length} nodes · ${edges.length} edges`);
        document.getElementById("summary-nodes").textContent = nodes.length;
        document.getElementById("summary-edges").textContent = edges.length;
    }
    // ==========================================
    // 13. ADD NODE BY CLICKING MAP
    // ==========================================
    viewport.addEventListener("click", event => {
        if (mode !== "add") return;
        if (
            event.target.closest?.(
                ".node, .edge-hit"
            )
        ) {
            return;
        }
        const point = toSvgPoint(
            event.clientX,
            event.clientY
        );
        if (!insideMap(point)) { status.textContent = tr("Click inside the SVG map area."); return; }
        addNode(point);
    });
    // ==========================================
    // 14. ZOOM
    // ==========================================
    function renderView() {
        hideTooltip();
        offsetX = clamp(
            offsetX,
            viewport.clientWidth * (1 - scale),
            0
        );
        offsetY = clamp(
            offsetY,
            viewport.clientHeight * (1 - scale),
            0
        );
        content.style.transform =
            `translate(${offsetX}px, ${offsetY}px) scale(${scale})`;
        document.getElementById(
            "zoom-label"
        ).textContent =
            Math.round(scale * 100) + "%";
    }
    function zoom(factor, x, y) {
        const newScale = clamp(
            scale * factor,
            1,
            6
        );
        const ratio = newScale / scale;
        offsetX = x - (x - offsetX) * ratio;
        offsetY = y - (y - offsetY) * ratio;
        scale = newScale;
        renderView();
    }
    document.getElementById("zoom-in").onclick = () => {
        zoom(
            1.25,
            viewport.clientWidth / 2,
            viewport.clientHeight / 2
        );
    };
    document.getElementById("zoom-out").onclick = () => {
        zoom(
            0.8,
            viewport.clientWidth / 2,
            viewport.clientHeight / 2
        );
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
    // 15. EXPORT JSON
    // ==========================================
    document.getElementById("export-json")
        .addEventListener("click", () => {
            const graph = {
                version: 1,
                floor: FLOOR,
                coordinate_system: "svg-viewbox",
                viewBox: [
                    bounds.x,
                    bounds.y,
                    bounds.width,
                    bounds.height
                ],
                nodes,
                edges
            };
            const blob = new Blob(
                [JSON.stringify(graph, null, 2)],
                { type: "application/json" }
            );
            const url = URL.createObjectURL(blob);
            const link = document.createElement("a");
            link.href = url;
            link.download =
                `fcnfls-floor-${FLOOR}-navigation.json`;
            document.body.append(link);
            link.click();
            link.remove();
            setTimeout(() => {
                URL.revokeObjectURL(url);
            }, 1000);
            status.textContent =
                tr("Navigation JSON exported.");
        });
    // ==========================================
    // 16. IMPORT JSON
    // ==========================================
    function applyGraph(imported) {
            if (
                imported.floor !== FLOOR ||
                !Array.isArray(imported.nodes) ||
                !Array.isArray(imported.edges) ||
                !Array.isArray(imported.viewBox) ||
                imported.viewBox.length !== 4
            ) {
                throw new Error(tr("Invalid navigation JSON."));
            }
            const expectedViewBox = [
                bounds.x,
                bounds.y,
                bounds.width,
                bounds.height
            ];
            if (imported.viewBox.some((value, index) =>
                !Number.isFinite(Number(value)) ||
                Math.abs(
                    Number(value) - expectedViewBox[index]
                ) > 0.01
            )) {
                throw new Error(
                    tr("Navigation JSON does not match SVG viewBox.")
                );
            }
            const allowedTypes = new Set([
                "corridor",
                "door",
                "stairs",
                "lift"
            ]);
            const importedNodes = imported.nodes.map(node => ({
                id: String(node.id),
                x: Number(node.x),
                y: Number(node.y),
                type: String(node.type),
                label: String(node.label || ""),
                svg_id: node.svg_id || null
            }));
            const ids = new Set(
                importedNodes.map(node => node.id)
            );
            if (
                ids.size !== importedNodes.length ||
                importedNodes.some(node =>
                    !/^n\d+$/.test(node.id) ||
                    !Number.isFinite(node.x) ||
                    !Number.isFinite(node.y) ||
                    !insideMap(node) ||
                    !allowedTypes.has(node.type) ||
                    (
                        node.svg_id &&
                        !facilityInput.querySelector(
                            `option[value="${CSS.escape(node.svg_id)}"]`
                        )
                    )
                )
            ) {
                throw new Error(
                    tr("Invalid navigation nodes.")
                );
            }
            const importedEdges = imported.edges.map(edge => ({
                from: String(edge.from),
                to: String(edge.to)
            }));
            if (importedEdges.some(edge =>
                !ids.has(edge.from) ||
                !ids.has(edge.to) ||
                edge.from === edge.to
            )) {
                throw new Error(
                    tr("Invalid navigation connections.")
                );
            }
            nodes = importedNodes;
            edges = importedEdges;
            nextId = Math.max(
                0,
                ...nodes.map(node =>
                    Number(node.id.slice(1))
                )
            ) + 1;
            selectedId = null;
            pendingId = null;
            resetRoute();
            selectionInfo.textContent =
                tr("No node selected.");
            status.textContent =
                tr("Navigation graph loaded.");
            draw();
    }
    const saveButton = document.getElementById("save-graph");
    const floorSelect = document.getElementById("floor-select");
    let savedSnapshot = null;
    let saving = false;
    function hasChanges() {
        return savedSnapshot !== null && JSON.stringify(graphData()) !== savedSnapshot;
    }
    floorSelect.addEventListener("change", () => {
        if (saving || (hasChanges() && !confirm(tr("Leave this floor without saving changes?")))) {
            floorSelect.value = String(FLOOR);
            return;
        }
        const url = new URL(window.location.href);
        url.searchParams.set("floor", floorSelect.value);
        savedSnapshot = null;
        window.location.href = url.href;
    });
    window.addEventListener("beforeunload", event => {
        if (hasChanges() || saving) { event.preventDefault(); event.returnValue = ""; }
    });
    const endpoint = "../api/save-navigation.php?floor=<?= $floor ?>";    
    function graphData() {
        return {version: 1, floor: FLOOR, coordinate_system: "svg-viewbox",
            viewBox: [bounds.x, bounds.y, bounds.width, bounds.height], nodes, edges};
    }
    async function loadSavedGraph() {
        try {
            const response = await fetch(endpoint, {cache: "no-store"});
            const result = await response.json();
            if (!response.ok) throw new Error(result.error || tr("Load failed"));
            if (result.graph) applyGraph(result.graph);
            else status.textContent = tr("No saved graph yet. Add nodes and save.");
            savedSnapshot = JSON.stringify(graphData());
            saveButton.disabled = false;
        } catch (error) {
            status.textContent = tr("Load failed: ") + error.message + tr(". Reload before saving.");
        }
    }
    saveButton.addEventListener("click", async () => {
        console.log("Data being saved:", graphData());
        if (!confirm(tr("Save this graph to the server?"))) return;
        saveButton.disabled = true;
        saving = true;
        floorSelect.disabled = true;
        const payload = JSON.stringify(graphData());
        try {
            const response = await fetch(endpoint, {method: "POST", headers: {"Content-Type": "application/json", "X-Navigation-Token": <?= json_encode($_SESSION['navigation_token']) ?>}, body: payload});
            const result = await response.json();
        if (!response.ok) {
            alert(tr("Save failed: ") + (result.error || response.status));
            throw new Error(result.error || tr("Save failed"));
        }            savedSnapshot = payload;
            status.textContent = (isBM ? `Graf navigasi Aras ${FLOOR} disimpan ke pelayan.` : `Level ${FLOOR} navigation graph saved to server.`);
        } catch (error) { status.textContent = tr("Save failed: ") + error.message; }
        finally { saving = false; floorSelect.disabled = false; saveButton.disabled = false; }
    });
    const fileInput =
        document.getElementById("file-input");
    document.getElementById("import-json")
        .addEventListener("click", () => {
            fileInput.click();
        });
    fileInput.addEventListener("change", async () => {
        const file = fileInput.files[0];
        if (!file) return;
        try {
            const imported = JSON.parse(
                await file.text()
            );
            if (confirm(tr("Replace the current workspace with this backup? Save afterward to publish it."))) applyGraph(imported);
        } catch (error) {
            status.textContent =
                (isBM ? `Gagal mengimport: ${error.message}` : `Import failed: ${error.message}`);
        }
        fileInput.value = "";
    });
    // ==========================================
    // 18. INITIALIZE
    // ==========================================
    setMode("select");
    renderView();
    draw();
    viewport.style.pointerEvents = "none";
    loadSavedGraph().finally(() => { viewport.style.pointerEvents = ""; });
    console.log(
        "FCNFLS Navigation Editor initialized."
    );
})();
</script>
<?php require dirname(__DIR__, 2) . '/admin/includes/footer.php'; ?>
