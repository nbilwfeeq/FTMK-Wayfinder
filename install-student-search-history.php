<?php
/**
 * FTMK Wayfinder — Student Search History installer
 *
 * Run from the project root:
 *   php install-student-search-history.php
 *
 * The installer creates backups before changing existing files.
 */

declare(strict_types=1);

$root = __DIR__;
$stamp = date('Ymd-His');

function failInstall(string $message): never
{
    fwrite(STDERR, "[ERROR] {$message}\n");
    exit(1);
}

function readProjectFile(string $root, string $relative): string
{
    $path = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    if (!is_file($path)) {
        failInstall("Required file not found: {$relative}");
    }
    $content = file_get_contents($path);
    if ($content === false) {
        failInstall("Cannot read: {$relative}");
    }
    return $content;
}

function writeProjectFile(string $root, string $relative, string $content, string $stamp, bool $backup = false): void
{
    $path = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    $dir = dirname($path);
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        failInstall("Cannot create directory for {$relative}");
    }
    if ($backup && is_file($path)) {
        $backupPath = $path . '.bak-' . $stamp;
        if (!copy($path, $backupPath)) {
            failInstall("Could not create backup for {$relative}");
        }
        echo "[BACKUP] {$relative} -> " . basename($backupPath) . "\n";
    }
    if (file_put_contents($path, $content) === false) {
        failInstall("Cannot write: {$relative}");
    }
}

function replaceOnce(string $content, string $needle, string $replacement, string $file): string
{
    $count = substr_count($content, $needle);
    if ($count !== 1) {
        failInstall("Expected exactly one insertion point in {$file}; found {$count}. No existing project file was changed.");
    }
    return str_replace($needle, $replacement, $content);
}

$facilitiesPath = $root . '/pages/facilities.php';
$facilities = readProjectFile($root, 'pages/facilities.php');

$phpConfigPattern = '/\\$wfPublicAnalyticsConfig\\s*=\\s*wfPublicSearchAnalyticsConfig\\s*\\(\\s*\\$baseUrl\\s*\\)\\s*;/';
$phpConfigInsert = <<<'PHP'

/*
 * Student Search History is rendered only for an authenticated student.
 * The API independently verifies the session on every request.
 */
$wfStudentHistoryEnabled = false;
$wfStudentHistoryToken = '';

if (isset($_SESSION['auth']) && ($_SESSION['auth']['role'] ?? '') === 'student') {
    require_once __DIR__ . '/../services/AuthService.php';
    $wfHistoryAuth = new AuthService($pdo);
    $wfHistoryUser = $wfHistoryAuth->currentUser();

    if ($wfHistoryUser && ($wfHistoryUser['role'] ?? '') === 'student') {
        $wfHistoryStudent = $pdo->prepare(
            'SELECT student_id FROM students WHERE user_id = ? LIMIT 1'
        );
        $wfHistoryStudent->execute([(int) $wfHistoryUser['user_id']]);

        if ($wfHistoryStudent->fetchColumn() !== false) {
            $wfStudentHistoryEnabled = true;
            $wfStudentHistoryToken = $_SESSION['wf_analytics_csrf'] ?? '';

            if (!is_string($wfStudentHistoryToken) || !preg_match('/^[a-f0-9]{64}$/D', $wfStudentHistoryToken)) {
                $wfStudentHistoryToken = bin2hex(random_bytes(32));
                $_SESSION['wf_analytics_csrf'] = $wfStudentHistoryToken;
            }
        }
    }
}
PHP;

if (preg_match($phpConfigPattern, $facilities, $configMatch, PREG_OFFSET_CAPTURE) !== 1) {
    failInstall('Could not locate the public search analytics configuration in pages/facilities.php. No existing project file was changed.');
}
$configFull = $configMatch[0][0];
$facilities = substr_replace(
    $facilities,
    $configFull . "\n" . $phpConfigInsert,
    $configMatch[0][1],
    strlen($configFull)
);

$renderPattern = '/wfRenderPublicSearchAnalytics\s*\(\s*\$wfPublicAnalyticsConfig\s*,\s*\$baseUrl\s*\)\s*;\s*\?>/';
$renderInsert = <<<'PHP'
wfRenderPublicSearchAnalytics(
        $wfPublicAnalyticsConfig,
        $baseUrl
    );
    ?>
    <?php if ($wfStudentHistoryEnabled): ?>
        <script type="application/json" id="wf-student-search-history-config"><?=
            json_encode([
                'endpoint' => $baseUrl . 'api/student-search-history.php',
                'token' => $wfStudentHistoryToken,
                'language' => $language
            ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE)
        ?></script>
        <script src="<?= e($baseUrl) ?>assets/js/student-search-history.js" defer></script>
    <?php endif; ?>
PHP;

if (preg_match($renderPattern, $facilities, $renderMatch, PREG_OFFSET_CAPTURE) !== 1) {
    failInstall('Could not locate the public search analytics render call in pages/facilities.php. No existing project file was changed.');
}
$renderFull = $renderMatch[0][0];
$facilities = substr_replace(
    $facilities,
    $renderInsert,
    $renderMatch[0][1],
    strlen($renderFull)
);

writeProjectFile($root, 'pages/facilities.php', $facilities, $stamp, true);

$api = <<<'PHP'
<?php
/**
 * FTMK Wayfinder — private student search history API.
 * The student identity is always resolved from the authenticated server session.
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/AuthService.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

function wfHistoryReply(int $status, array $data = []): never
{
    http_response_code($status);
    echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

try {
    if (($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') !== '' &&
        !in_array($_SERVER['HTTP_SEC_FETCH_SITE'], ['same-origin', 'none'], true)) {
        wfHistoryReply(403, ['success' => false]);
    }

    $auth = new AuthService($pdo);
    $user = $auth->currentUser();

    if (!$user || ($user['role'] ?? '') !== 'student') {
        wfHistoryReply(401, ['success' => false, 'message' => 'Student login required.']);
    }

    $studentQuery = $pdo->prepare(
        'SELECT student_id FROM students WHERE user_id = ? LIMIT 1'
    );
    $studentQuery->execute([(int) $user['user_id']]);
    $studentId = $studentQuery->fetchColumn();

    if ($studentId === false) {
        wfHistoryReply(403, ['success' => false]);
    }
    $studentId = (int) $studentId;

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method !== 'GET') {
        $sessionToken = $_SESSION['wf_analytics_csrf'] ?? '';
        $requestToken = $_SERVER['HTTP_X_WAYFINDER_CSRF'] ?? '';

        if (!is_string($sessionToken) || $sessionToken === '' ||
            !is_string($requestToken) || !hash_equals($sessionToken, $requestToken)) {
            wfHistoryReply(403, ['success' => false, 'message' => 'Invalid request token.']);
        }
    }

    if ($method === 'GET') {
        $query = $pdo->prepare(
            'SELECT search_id, search_term, searched_at
             FROM wayfinder_student_search_history
             WHERE student_id = ?
             ORDER BY searched_at DESC, search_id DESC
             LIMIT 12'
        );
        $query->execute([$studentId]);
        wfHistoryReply(200, ['success' => true, 'items' => $query->fetchAll(PDO::FETCH_ASSOC)]);
    }

    if ($method === 'POST') {
        $raw = file_get_contents('php://input', false, null, 0, 4097);
        if ($raw === false || strlen($raw) > 4096) {
            wfHistoryReply(413, ['success' => false]);
        }
        $input = json_decode($raw, true);
        if (!is_array($input) || !is_string($input['search_term'] ?? null)) {
            wfHistoryReply(422, ['success' => false]);
        }

        $term = trim($input['search_term']);
        if ($term === '' || mb_strlen($term) > 150) {
            wfHistoryReply(422, ['success' => false]);
        }

        $insert = $pdo->prepare(
            'INSERT INTO wayfinder_student_search_history (student_id, search_term)
             VALUES (?, ?)'
        );
        $insert->execute([$studentId, $term]);

        // Keep the latest 30 records per student.
        $trim = $pdo->prepare(
            'DELETE FROM wayfinder_student_search_history
             WHERE student_id = ?
               AND search_id NOT IN (
                   SELECT search_id FROM (
                       SELECT search_id
                       FROM wayfinder_student_search_history
                       WHERE student_id = ?
                       ORDER BY searched_at DESC, search_id DESC
                       LIMIT 30
                   ) AS latest_records
               )'
        );
        $trim->execute([$studentId, $studentId]);

        wfHistoryReply(201, ['success' => true]);
    }

    if ($method === 'DELETE') {
        $delete = $pdo->prepare(
            'DELETE FROM wayfinder_student_search_history WHERE student_id = ?'
        );
        $delete->execute([$studentId]);
        wfHistoryReply(200, ['success' => true]);
    }

    header('Allow: GET, POST, DELETE');
    wfHistoryReply(405, ['success' => false]);
} catch (Throwable $exception) {
    error_log('FTMK Wayfinder student search history: ' . $exception->getMessage());
    wfHistoryReply(500, ['success' => false]);
}
PHP;

writeProjectFile($root, 'api/student-search-history.php', $api, $stamp, true);

$js = <<<'JS'
/**
 * FTMK Wayfinder — Student Search History
 * Adds a small history dropdown to the existing facility search field.
 * No existing search, navigation, or animation behavior is replaced.
 */
(() => {
    "use strict";

    const configNode = document.getElementById("wf-student-search-history-config");
    const input = document.getElementById("facility-search");
    if (!configNode || !input || !input.form) return;

    let config;
    try {
        config = JSON.parse(configNode.textContent);
    } catch (_) {
        return;
    }
    if (!config.endpoint || !config.token) return;

    const wrapper = document.getElementById("facility-search-box");
    if (!wrapper) return;

    wrapper.classList.add("wf-search-history-anchor");

    const panel = document.createElement("div");
    panel.className = "wf-search-history-panel";
    panel.hidden = true;
    panel.setAttribute("role", "region");
    panel.setAttribute("aria-label", config.language === "ms" ? "Carian terdahulu" : "Recent searches");

    const heading = document.createElement("div");
    heading.className = "wf-search-history-heading";

    const title = document.createElement("span");
    title.textContent = config.language === "ms" ? "Carian terdahulu" : "Recent searches";

    const clear = document.createElement("button");
    clear.type = "button";
    clear.className = "wf-search-history-clear";
    clear.textContent = config.language === "ms" ? "Padam semua" : "Clear all";

    heading.append(title, clear);

    const list = document.createElement("div");
    list.className = "wf-search-history-list";

    const empty = document.createElement("p");
    empty.className = "wf-search-history-empty";
    empty.textContent = config.language === "ms" ? "Tiada rekod carian lagi." : "No search history yet.";

    panel.append(heading, list, empty);
    wrapper.insertAdjacentElement("afterend", panel);

    let loaded = false;
    let loading = false;

    const api = async (method, body) => {
        const response = await fetch(config.endpoint, {
            method,
            credentials: "same-origin",
            cache: "no-store",
            keepalive: method !== "GET",
            headers: {
                "Content-Type": "application/json",
                "X-Wayfinder-CSRF": config.token
            },
            ...(body ? { body: JSON.stringify(body) } : {})
        });

        if (response.status === 401) return null;
        if (!response.ok) throw new Error("Search history request failed");
        return response.status === 204 ? {} : response.json();
    };

    const close = () => {
        panel.hidden = true;
        input.setAttribute("aria-expanded", "false");
    };

    const open = async () => {
        panel.hidden = false;
        input.setAttribute("aria-expanded", "true");
        if (!loaded && !loading) await load();
    };

    const render = items => {
        list.replaceChildren();
        empty.hidden = items.length > 0;

        items.forEach(item => {
            const button = document.createElement("button");
            button.type = "button";
            button.className = "wf-search-history-item";

            const searchIcon = document.createElement("span");
            searchIcon.className = "wf-search-history-icon";
            searchIcon.setAttribute("aria-hidden", "true");
            searchIcon.textContent = "↗";

            const term = document.createElement("span");
            term.className = "wf-search-history-term";
            term.textContent = item.search_term;

            const date = document.createElement("time");
            date.className = "wf-search-history-date";
            date.textContent = item.searched_at
                ? new Date(String(item.searched_at).replace(" ", "T")).toLocaleString(
                    config.language === "ms" ? "ms-MY" : "en-MY",
                    { dateStyle: "medium", timeStyle: "short" }
                )
                : "";

            button.append(searchIcon, term, date);
            button.addEventListener("click", () => {
                input.value = item.search_term;
                close();
                input.form.requestSubmit();
            });
            list.append(button);
        });
    };

    const load = async () => {
        loading = true;
        try {
            const result = await api("GET");
            if (result && result.success) {
                render(Array.isArray(result.items) ? result.items : []);
                loaded = true;
            }
        } catch (_) {
            // History is optional; never interrupt normal search.
        } finally {
            loading = false;
        }
    };

    input.addEventListener("focus", open);
    input.addEventListener("click", open);
    input.setAttribute("aria-haspopup", "true");
    input.setAttribute("aria-expanded", "false");

    input.form.addEventListener("submit", () => {
        const term = input.value.trim().slice(0, 150);
        if (!term) return;
        // keepalive allows the record request to finish during navigation.
        api("POST", { search_term: term }).catch(() => {});
    });

    clear.addEventListener("click", async () => {
        clear.disabled = true;
        try {
            const result = await api("DELETE");
            if (result && result.success) {
                render([]);
                loaded = true;
            }
        } catch (_) {
            // Keep the dropdown usable if the request fails.
        } finally {
            clear.disabled = false;
        }
    });

    document.addEventListener("pointerdown", event => {
        if (!wrapper.contains(event.target) && !panel.contains(event.target)) close();
    });

    document.addEventListener("keydown", event => {
        if (event.key === "Escape") close();
    });
})();
JS;

writeProjectFile($root, 'assets/js/student-search-history.js', $js, $stamp, true);

$cssPath = $root . '/assets/css/facilities.css';
$css = readProjectFile($root, 'assets/css/facilities.css');
$cssMarker = '/* FTMK STUDENT SEARCH HISTORY — added by installer */';
if (!str_contains($css, $cssMarker)) {
    $css .= "\n\n" . $cssMarker . <<<'CSS'

.wf-directory #main-content .wf-search-history-anchor {
    position: relative;
}

.wf-directory #main-content .wf-search-history-panel {
    position: relative;
    z-index: 30;
    margin-top: 8px;
    overflow: hidden;
    border: 1px solid var(--directory-border);
    border-radius: 16px;
    background: var(--directory-surface);
    color: var(--directory-text);
    box-shadow: 0 14px 36px var(--directory-shadow);
}

.wf-directory #main-content .wf-search-history-panel[hidden] {
    display: none;
}

.wf-search-history-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 16px 8px;
    color: var(--directory-muted);
    font-size: 11px;
    font-weight: 700;
    letter-spacing: .06em;
    text-transform: uppercase;
}

.wf-search-history-clear {
    border: 0;
    background: transparent;
    color: var(--directory-accent-text);
    font: inherit;
    font-size: 11px;
    cursor: pointer;
    text-transform: none;
    letter-spacing: 0;
}

.wf-search-history-clear:disabled {
    opacity: .5;
    cursor: wait;
}

.wf-search-history-item {
    display: flex;
    width: 100%;
    align-items: center;
    gap: 10px;
    padding: 11px 16px;
    border: 0;
    border-top: 1px solid var(--directory-border);
    background: transparent;
    color: var(--directory-text);
    text-align: left;
    cursor: pointer;
    transition: background-color 180ms ease;
}

.wf-search-history-item:hover,
.wf-search-history-item:focus-visible {
    background: var(--directory-soft);
    outline: none;
}

.wf-search-history-icon {
    flex: 0 0 auto;
    color: var(--directory-accent-text);
    font-size: 16px;
}

.wf-search-history-term {
    min-width: 0;
    flex: 1;
    overflow: hidden;
    font-size: 13px;
    font-weight: 500;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.wf-search-history-date {
    flex: 0 0 auto;
    color: var(--directory-muted);
    font-size: 10px;
    white-space: nowrap;
}

.wf-search-history-empty {
    padding: 12px 16px 16px;
    color: var(--directory-muted);
    font-size: 12px;
}

@media (max-width: 520px) {
    .wf-search-history-date {
        display: none;
    }
}
CSS;
    writeProjectFile($root, 'assets/css/facilities.css', $css, $stamp, true);
}

$sql = <<<'SQL'
-- FTMK Wayfinder: per-student search history
CREATE TABLE IF NOT EXISTS wayfinder_student_search_history (
    search_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id INT(10) UNSIGNED NOT NULL,
    search_term VARCHAR(150) NOT NULL,
    searched_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (search_id),
    KEY idx_student_search_recent (student_id, searched_at, search_id),
    CONSTRAINT fk_wayfinder_student_search_student
        FOREIGN KEY (student_id)
        REFERENCES students (student_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL;

writeProjectFile($root, 'database/migrations/20261229_student_search_history.sql', $sql . "\n", $stamp, false);

// Apply the migration automatically using the project's existing DB config.
require_once $root . '/config/database.php';
$pdo->exec($sql);

echo "\n[OK] Student Search History files installed and database table created.\n";
echo "[CHECK] Open pages/facilities.php while signed in with a student account.\n";
echo "[NOTE] Existing design files were backed up with suffix .bak-{$stamp}.\n";
