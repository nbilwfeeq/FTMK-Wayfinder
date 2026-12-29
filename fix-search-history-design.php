<?php
/**
 * FTMK Wayfinder — Search History visual polish patch
 * Run from the project root: php fix-search-history-design.php
 */
declare(strict_types=1);

$root = __DIR__;
$cssFile = $root . '/assets/css/facilities.css';
$jsFile = $root . '/assets/js/student-search-history.js';
$stamp = date('Ymd-His');

if (!is_file($cssFile) || !is_file($jsFile)) {
    fwrite(STDERR, "[ERROR] Search History files not found. Run the main installer first.\n");
    exit(1);
}

$css = file_get_contents($cssFile);
$js = file_get_contents($jsFile);
if ($css === false || $js === false) {
    fwrite(STDERR, "[ERROR] Cannot read the existing Search History files.\n");
    exit(1);
}

$marker = '/* FTMK STUDENT SEARCH HISTORY — added by installer */';
$position = strpos($css, $marker);
if ($position === false) {
    fwrite(STDERR, "[ERROR] Search History CSS marker not found. No files changed.\n");
    exit(1);
}

$backupCss = $cssFile . '.bak-design-' . $stamp;
$backupJs = $jsFile . '.bak-design-' . $stamp;
if (!copy($cssFile, $backupCss) || !copy($jsFile, $backupJs)) {
    fwrite(STDERR, "[ERROR] Could not create backups. No files changed.\n");
    exit(1);
}

$polishedCss = <<<'CSS'
/* FTMK STUDENT SEARCH HISTORY — polished dropdown */
.wf-directory #main-content .wf-search-history-container {
    position: relative;
    min-width: 0;
}

.wf-directory #main-content .wf-search-history-anchor {
    position: relative;
}

.wf-directory #main-content .wf-search-history-panel {
    position: absolute;
    z-index: 60;
    top: 100%;
    left: 0;
    right: 0;
    margin-top: 10px;
    overflow: hidden;
    border: 1px solid var(--directory-border);
    border-radius: 18px;
    background: var(--directory-surface);
    color: var(--directory-text);
    box-shadow: 0 18px 48px rgba(0, 0, 0, .20);
    transform-origin: top center;
    animation: wfSearchHistoryEnter 160ms ease-out;
}

.wf-directory #main-content .wf-search-history-panel[hidden] {
    display: none;
}

@keyframes wfSearchHistoryEnter {
    from { opacity: 0; transform: translateY(-5px) scale(.99); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}

.wf-search-history-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 15px 17px 12px;
    border-bottom: 1px solid var(--directory-border);
}

.wf-search-history-heading > span {
    color: var(--directory-text);
    font-size: 11px;
    font-weight: 750;
    letter-spacing: .09em;
    text-transform: uppercase;
}

.wf-search-history-clear {
    flex: 0 0 auto;
    padding: 5px 9px;
    border: 1px solid transparent;
    border-radius: 999px;
    background: transparent;
    color: var(--directory-accent-text);
    font: inherit;
    font-size: 11px;
    font-weight: 650;
    cursor: pointer;
    transition: background-color 160ms ease, border-color 160ms ease;
}

.wf-search-history-clear:hover,
.wf-search-history-clear:focus-visible {
    border-color: var(--directory-border);
    background: var(--directory-soft);
    outline: none;
}

.wf-search-history-clear:disabled {
    opacity: .5;
    cursor: wait;
}

.wf-search-history-list {
    max-height: 280px;
    overflow-y: auto;
    padding: 6px;
}

.wf-search-history-item {
    display: grid;
    grid-template-columns: 34px minmax(0, 1fr) auto;
    align-items: center;
    gap: 11px;
    width: 100%;
    padding: 10px 11px;
    border: 0;
    border-radius: 12px;
    background: transparent;
    color: var(--directory-text);
    text-align: left;
    cursor: pointer;
    transition: background-color 160ms ease, transform 160ms ease;
}

.wf-search-history-item:hover,
.wf-search-history-item:focus-visible {
    background: var(--directory-soft);
    outline: none;
}

.wf-search-history-item:active {
    transform: scale(.995);
}

.wf-search-history-icon {
    display: flex;
    width: 34px;
    height: 34px;
    align-items: center;
    justify-content: center;
    border: 1px solid rgba(250, 182, 26, .22);
    border-radius: 11px;
    background: rgba(250, 182, 26, .12);
    color: var(--directory-accent-text);
    font-size: 16px;
}

.wf-search-history-term {
    min-width: 0;
    overflow: hidden;
    color: var(--directory-text);
    font-size: 13px;
    font-weight: 600;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.wf-search-history-date {
    color: var(--directory-muted);
    font-size: 10px;
    white-space: nowrap;
}

.wf-search-history-empty {
    padding: 20px 16px 22px;
    color: var(--directory-muted);
    font-size: 12px;
    text-align: center;
}

@media (max-width: 520px) {
    .wf-search-history-heading {
        padding: 13px 14px 10px;
    }

    .wf-search-history-item {
        grid-template-columns: 32px minmax(0, 1fr);
        gap: 9px;
        padding: 9px;
    }

    .wf-search-history-date {
        display: none;
    }
}

CSS;

$newCss = substr($css, 0, $position) . $polishedCss;

$needle = 'wrapper.classList.add("wf-search-history-anchor");';
$replacement = $needle . "\n    if (wrapper.parentElement) wrapper.parentElement.classList.add(\"wf-search-history-container\");";
if (strpos($js, $needle) === false) {
    fwrite(STDERR, "[ERROR] Expected JavaScript insertion point not found. CSS backup created; no files changed.\n");
    exit(1);
}
$newJs = str_replace($needle, $replacement, $js);

if (file_put_contents($cssFile, $newCss) === false ||
    file_put_contents($jsFile, $newJs) === false) {
    fwrite(STDERR, "[ERROR] Could not write updated files. Restore from the .bak-design backup files.\n");
    exit(1);
}

echo "[OK] Search History dropdown styling updated.\n";
echo "[BACKUP] " . basename($backupCss) . "\n";
echo "[BACKUP] " . basename($backupJs) . "\n";
echo "[NEXT] Hard refresh the browser with Ctrl + F5.\n";
