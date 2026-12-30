<?php
/**
 * FTMK Wayfinder - Timetable UI Redesign Installer
 * Run from the project root: php install-timetable-redesign.php
 *
 * This installer changes presentation only:
 * - Adds a timetable upload modal (the original upload page runs inside it).
 * - Adds responsive timetable styling and dark/light theme support.
 * - Keeps the original PHP validation, database queries, OCR and timetable JS intact.
 */

declare(strict_types=1);

$root = __DIR__;
$files = [
    'timetable' => $root . '/pages/timetable.php',
    'upload'    => $root . '/pages/timetable-upload.php',
    'css'       => $root . '/assets/css/timetable.css',
];

foreach ($files as $label => $path) {
    if (!is_file($path)) {
        fwrite(STDERR, "ERROR: Missing {$path}\nRun this installer from the FTMK-Wayfinder project root.\n");
        exit(1);
    }
}

$stamp = date('Ymd-His');
$backup = $root . '/.timetable-redesign-backup-' . $stamp;
if (!mkdir($backup, 0775, true) && !is_dir($backup)) {
    fwrite(STDERR, "ERROR: Could not create backup directory.\n");
    exit(1);
}

foreach ($files as $label => $path) {
    if (!copy($path, $backup . '/' . basename($path))) {
        fwrite(STDERR, "ERROR: Could not back up {$path}; no changes made.\n");
        exit(1);
    }
}

$timetable = file_get_contents($files['timetable']);
$upload = file_get_contents($files['upload']);
$css = file_get_contents($files['css']);

if ($timetable === false || $upload === false || $css === false) {
    fwrite(STDERR, "ERROR: Could not read one or more source files.\n");
    exit(1);
}

$oldUploadLink = <<<'HTML'
<p><a class="tt-button" href="<?= e($baseUrl) ?>pages/timetable-upload.php"><?= e($L('Upload timetable (PDF / Image)', 'Muat naik jadual (PDF / Gambar)')) ?></a></p>
HTML;

$newUploadButton = <<<'HTML'
<div class="tt-toolbar">
        <p class="tt-toolbar-copy"><?= e($L('Keep your weekly classes organised.', 'Susun jadual kelas mingguan anda.')) ?></p>
        <button type="button" class="tt-button tt-upload-trigger" id="tt-open-upload"
                data-upload-url="<?= e($baseUrl) ?>pages/timetable-upload.php?embed=1&amp;lang=<?= e($language) ?>">
            <span aria-hidden="true">↑</span>
            <?= e($L('Upload timetable', 'Muat naik jadual')) ?>
        </button>
    </div>
HTML;

if (strpos($timetable, 'id="tt-open-upload"') === false) {
    if (strpos($timetable, $oldUploadLink) === false) {
        fwrite(STDERR, "ERROR: Could not find the original upload link in timetable.php.\nNo source files were changed. Backup: {$backup}\n");
        exit(1);
    }
    $timetable = str_replace($oldUploadLink, $newUploadButton, $timetable);
}

$modalMarkup = <<<'HTML'
<div class="tt-modal" id="tt-upload-modal" aria-hidden="true" role="dialog"
     aria-modal="true" aria-labelledby="tt-upload-modal-title">
    <div class="tt-modal-backdrop" data-tt-close></div>
    <section class="tt-modal-panel">
        <header class="tt-modal-header">
            <div>
                <p class="tt-modal-eyebrow"><?= e($L('SMART IMPORT', 'IMPORT PINTAR')) ?></p>
                <h2 id="tt-upload-modal-title"><?= e($L('Upload your timetable', 'Muat naik jadual anda')) ?></h2>
                <p><?= e($L('Upload a PDF or a clear timetable screenshot.', 'Muat naik PDF atau screenshot jadual yang jelas.')) ?></p>
            </div>
            <button type="button" class="tt-modal-close" aria-label="<?= e($L('Close', 'Tutup')) ?>" data-tt-close>&times;</button>
        </header>
        <iframe id="tt-upload-frame" title="<?= e($L('Timetable upload', 'Muat naik jadual')) ?>" loading="lazy"></iframe>
    </section>
</div>
HTML;

if (strpos($timetable, 'id="tt-upload-modal"') === false) {
    $timetable = str_replace('</main>', $modalMarkup . "\n</main>", $timetable);
}

$scriptTag = '<script src="<?= e($baseUrl) ?>assets/js/timetable-modal.js" defer></script>';
if (strpos($timetable, 'timetable-modal.js') === false) {
    $timetable = str_replace('</body>', "    {$scriptTag}\n</body>", $timetable);
}

$upload = str_replace(
    "<?php include __DIR__ . '/../includes/navbar.php'; ?>",
    "<?php if (empty(\$isTimetableEmbedded)): include __DIR__ . '/../includes/navbar.php'; endif; ?>",
    $upload
);
$upload = str_replace(
    "<?php include __DIR__ . '/../includes/footer.php'; ?>",
    "<?php if (empty(\$isTimetableEmbedded)): include __DIR__ . '/../includes/footer.php'; endif; ?>",
    $upload
);

if (strpos($upload, '$isTimetableEmbedded =') === false) {
    $anchor = "\$studentId = \$student['student_id'];";
    $upload = str_replace(
        $anchor,
        $anchor . "\n\$isTimetableEmbedded = isset(\$_GET['embed']) && \$_GET['embed'] === '1';",
        $upload
    );
}
$upload = str_replace(
    '<body class="bg-[#f5f5f7] font-sans text-ftmk-black">',
    '<body class="bg-[#f5f5f7] font-sans text-ftmk-black<?= $isTimetableEmbedded ? \' tt-embedded\' : \'\' ?>">',
    $upload
);

$cssAddon = <<<'CSS'

/* ==========================================================
   FTMK WAYFINDER - TIMETABLE REDESIGN
   Scoped to timetable pages; uses the existing app theme state.
   ========================================================== */
.tt-page {
    width: min(100% - 40px, 1080px);
    max-width: 1080px;
    padding: 7.25rem 0 5rem;
    color: var(--tt-text, #f4f4f5);
}
.tt-page > h1 {
    color: var(--tt-text, #f4f4f5);
    font-size: clamp(2rem, 4vw, 2.8rem);
    line-height: 1.08;
    letter-spacing: -.045em;
    margin: 0 0 1.35rem;
}
.tt-card {
    --tt-card-bg: #fff;
    background: var(--tt-card-bg);
    color: #202124;
    border: 1px solid rgba(128,128,128,.16);
    border-radius: 20px;
    padding: clamp(1.1rem, 2.5vw, 1.65rem);
    margin-bottom: 1.1rem;
    box-shadow: 0 12px 34px rgba(0,0,0,.08);
    transition: transform .22s ease, box-shadow .22s ease, border-color .22s ease;
}
.tt-card:hover { box-shadow: 0 16px 42px rgba(0,0,0,.12); }
.tt-card h2 { font-size: 1.22rem; font-weight: 800; letter-spacing: -.025em; }
.tt-next {
    border: 1px solid rgba(250,182,26,.75);
    background: linear-gradient(135deg, #fff9e9 0%, #fff 65%);
    box-shadow: 0 12px 34px rgba(250,182,26,.13);
    position: relative;
    overflow: hidden;
}
.tt-next::before {
    content: "";
    position: absolute;
    inset: 0 auto 0 0;
    width: 5px;
    background: #fab61a;
}
.tt-label { color: #956000; font-size: .72rem; letter-spacing: .1em; }
.tt-next h2 { color: #171717; font-size: clamp(1.35rem, 3vw, 1.8rem); }
.tt-next p { color: #4b4b4b; }
.tt-card h3 { background: rgba(250,182,26,.16); color: #805000; }
.tt-form { gap: 1rem; }
.tt-form label { color: #52525b; font-size: .78rem; font-weight: 700; }
.tt-form input, .tt-form select {
    min-height: 46px;
    border-radius: 12px;
    border: 1px solid #dedee3;
    background: #fafafa;
    color: #202124;
    padding: .65rem .85rem;
}
.tt-form input:focus, .tt-form select:focus {
    border-color: #fab61a;
    box-shadow: 0 0 0 4px rgba(250,182,26,.17);
}
.tt-button {
    min-height: 44px;
    padding: .72rem 1.25rem;
    border-radius: 999px;
    background: #fab61a;
    color: #191919;
    box-shadow: 0 7px 18px rgba(250,182,26,.22);
    font-weight: 800;
    transition: transform .2s ease, box-shadow .2s ease, background .2s ease;
}
.tt-button:hover { background: #ffc43d; transform: translateY(-2px); box-shadow: 0 10px 24px rgba(250,182,26,.3); }
.tt-toolbar {
    display:flex; align-items:center; justify-content:space-between;
    gap:1rem; margin: 0 0 1rem; padding:.15rem 0;
}
.tt-toolbar-copy { color: rgba(255,255,255,.68); font-size:.92rem; margin:0; }
.tt-row {
    padding: 1rem .8rem;
    border-bottom: 1px solid rgba(128,128,128,.17);
    border-radius: 12px;
    gap: 1rem;
}
.tt-row:hover { background: rgba(250,182,26,.08); }
.tt-row strong { color: inherit; }
.tt-row a { background: rgba(250,182,26,.15); color: inherit; }
.tt-row a:hover { background: rgba(250,182,26,.28); }
.tt-row button { border-radius:999px; }
.tt-alert { border-radius:14px; }

/* Dark theme follows app.js: html.dark / data-theme="dark". */
html.dark .tt-page { --tt-text:#f5f5f5; color:#f5f5f5; }
html.dark .tt-page > h1 { color:#f5f5f5; }
html.dark .tt-card {
    --tt-card-bg:#202124;
    background:#202124; color:#f2f2f2;
    border-color:rgba(255,255,255,.09);
    box-shadow:0 14px 36px rgba(0,0,0,.22);
}
html.dark .tt-card h2, html.dark .tt-row strong { color:#f5f5f5; }
html.dark .tt-card h2 small { background:#343438; color:#d4d4d8; }
html.dark .tt-card h3 { background:rgba(250,182,26,.15); color:#ffd36a; }
html.dark .tt-form label { color:#d4d4d8; }
html.dark .tt-form input, html.dark .tt-form select {
    background:#292a2e; border-color:#45464c; color:#f5f5f5;
}
html.dark .tt-form input::placeholder { color:#999ba3; }
html.dark .tt-row { border-color:rgba(255,255,255,.1); }
html.dark .tt-row:hover { background:rgba(255,255,255,.045); }
html.dark .tt-row span, html.dark .tt-hint { color:#a1a1aa; }
html.dark .tt-row a { background:#343438; color:#f4f4f5; }
html.dark .tt-row a:hover { background:#45464c; }
html.dark .tt-button-secondary { background:#303136; color:#f5f5f5; border-color:#4b4c52; }
html.dark .tt-toolbar-copy { color:rgba(255,255,255,.62); }
html.dark .tt-next { background:linear-gradient(135deg,#302a1c 0%,#222 72%); border-color:rgba(250,182,26,.55); }
html.dark .tt-next h2, html.dark .tt-next p { color:#f5f1e8; }
html.dark .tt-next .tt-label { color:#ffd36a; }

/* Upload modal */
.tt-modal[aria-hidden="true"] { display:none; }
.tt-modal { position:fixed; inset:0; z-index:9999; display:grid; place-items:center; padding:1rem; }
.tt-modal-backdrop { position:absolute; inset:0; background:rgba(5,5,7,.76); backdrop-filter:blur(8px); }
.tt-modal-panel {
    position:relative; z-index:1; width:min(960px,100%); height:min(850px,92vh);
    display:flex; flex-direction:column; overflow:hidden; border-radius:22px;
    background:#f7f7f8; border:1px solid rgba(255,255,255,.18);
    box-shadow:0 28px 90px rgba(0,0,0,.45);
}
.tt-modal-header {
    display:flex; align-items:flex-start; justify-content:space-between; gap:1rem;
    padding:1.15rem 1.35rem; background:#fff; border-bottom:1px solid #e8e8eb;
}
.tt-modal-header h2 { margin:.1rem 0 .25rem; color:#171717; font-size:1.25rem; font-weight:800; }
.tt-modal-header p { margin:0; color:#71717a; font-size:.83rem; }
.tt-modal-eyebrow { color:#a36b00!important; font-size:.65rem!important; font-weight:900; letter-spacing:.14em; }
.tt-modal-close {
    flex:0 0 38px; width:38px; height:38px; border:0; border-radius:50%;
    background:#f1f1f2; color:#222; font-size:1.6rem; line-height:1; cursor:pointer;
}
#tt-upload-frame { width:100%; height:100%; flex:1; border:0; background:#f7f7f8; }
html.dark .tt-modal-panel { background:#171719; }
html.dark .tt-modal-header { background:#202124; border-color:#393a40; }
html.dark .tt-modal-header h2 { color:#f5f5f5; }
html.dark .tt-modal-header p { color:#a1a1aa; }
html.dark .tt-modal-close { background:#343438; color:#f5f5f5; }

/* Embedded upload page inside the modal */
body.tt-embedded { min-height:100vh; background:#f7f7f8!important; }
body.tt-embedded .tt-page { width:100%; max-width:none; padding:1.15rem 1.25rem 2rem; }
body.tt-embedded .tt-page > h1 { display:none; }
body.tt-embedded .tt-card { box-shadow:none; border-radius:16px; }
body.tt-embedded .tt-form { grid-template-columns:1fr; }
body.tt-embedded .tt-page > p:last-child { display:none; }
html.dark body.tt-embedded { background:#171719!important; }
html.dark body.tt-embedded .tt-card { background:#202124; }
@media (max-width:650px) {
    .tt-page { width:min(100% - 28px,1080px); padding-top:6.5rem; }
    .tt-toolbar { align-items:flex-start; flex-direction:column; }
    .tt-toolbar .tt-button { width:100%; }
    .tt-modal { padding:.45rem; }
    .tt-modal-panel { height:96vh; border-radius:16px; }
    .tt-modal-header { padding:.9rem; }
    .tt-row { align-items:flex-start; flex-direction:column; }
    .tt-row .tt-actions { width:100%; }
}
CSS;

if (strpos($css, 'FTMK WAYFINDER - TIMETABLE REDESIGN') === false) {
    $css .= $cssAddon;
}

$modalJs = <<<'JS'
(() => {
    "use strict";
    const openButton = document.getElementById("tt-open-upload");
    const modal = document.getElementById("tt-upload-modal");
    const frame = document.getElementById("tt-upload-frame");
    if (!openButton || !modal || !frame) return;

    let previousFocus = null;
    const open = () => {
        previousFocus = document.activeElement;
        if (!frame.src) frame.src = openButton.dataset.uploadUrl;
        modal.setAttribute("aria-hidden", "false");
        document.body.classList.add("tt-modal-open");
        modal.querySelector(".tt-modal-close")?.focus();
    };
    const close = () => {
        modal.setAttribute("aria-hidden", "true");
        document.body.classList.remove("tt-modal-open");
        previousFocus?.focus();
    };

    openButton.addEventListener("click", open);
    modal.querySelectorAll("[data-tt-close]").forEach((el) => el.addEventListener("click", close));
    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && modal.getAttribute("aria-hidden") === "false") close();
    });

    // The upload page redirects to timetable.php after a successful save.
    // Detect that navigation and close the modal, then refresh the dashboard.
    frame.addEventListener("load", () => {
        try {
            const current = frame.contentWindow.location.href;
            if (current.includes("timetable.php?done=saved")) {
                close();
                window.location.href = current;
            }
        } catch (_) {
            // Cross-origin navigation is not expected; leave the frame untouched.
        }
    });
})();
JS;

$changes = [
    $files['timetable'] => $timetable,
    $files['upload'] => $upload,
    $files['css'] => $css,
    $root . '/assets/js/timetable-modal.js' => $modalJs,
];

foreach ($changes as $path => $contents) {
    if (file_put_contents($path, $contents, LOCK_EX) === false) {
        fwrite(STDERR, "ERROR: Could not write {$path}. Restore the originals from {$backup}.\n");
        exit(1);
    }
}

echo "SUCCESS: FTMK Wayfinder timetable redesign installed.\n";
echo "Backup created at: {$backup}\n";
echo "Next: refresh the page with Ctrl + F5.\n";
echo "No database schema or timetable processing logic was intentionally changed.\n";
