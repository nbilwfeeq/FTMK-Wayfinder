<?php

// ==========================================
// FTMK WAYFINDER
// Live Analytics Collector Installation
// ==========================================

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$mapPath = __DIR__ . '/pages/map.php';

$apiPath = __DIR__
    . '/api/activity-event.php';

$jsPath = __DIR__
    . '/assets/js/activity-analytics.js';

$backup = null;

$apiCreated = false;
$jsCreated = false;
$mapTouched = false;


// ==========================================
// DATABASE SCHEMA
// ==========================================

$sql = <<<'SQL'

CREATE TABLE IF NOT EXISTS wayfinder_activity_events (

    event_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    event_key CHAR(32)
        CHARACTER SET ascii
        COLLATE ascii_bin
        NOT NULL,

    student_id INT UNSIGNED DEFAULT NULL,

    facility_id INT UNSIGNED DEFAULT NULL,

    event_type ENUM(
        'search',
        'route',
        'recognition'
    ) NOT NULL,

    source ENUM(
        'homepage',
        'facilities',
        'campus_map'
    ) NOT NULL,

    search_type ENUM(
        'keyword',
        'filter',
        'selection'
    ) DEFAULT NULL,

    search_keyword VARCHAR(150) DEFAULT NULL,

    route_preference ENUM(
        'shortest',
        'lift',
        'stairs'
    ) DEFAULT NULL,

    location_method ENUM(
        'image_upload',
        'camera'
    ) DEFAULT NULL,

    outcome ENUM(
        'generated',
        'unavailable',
        'matched',
        'ambiguous',
        'not_found',
        'error'
    ) DEFAULT NULL,

    created_at TIMESTAMP
        NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (event_id),

    UNIQUE KEY uq_wf_event_key (
        event_key
    ),

    KEY idx_wf_event_date (
        event_type,
        created_at
    ),

    KEY idx_wf_event_facility (
        facility_id,
        event_type,
        created_at
    ),

    KEY idx_wf_event_student (
        student_id,
        created_at
    ),

    KEY idx_wf_event_source (
        source,
        created_at
    ),

    CONSTRAINT fk_wf_event_student

        FOREIGN KEY (student_id)

        REFERENCES students (student_id)

        ON DELETE CASCADE

        ON UPDATE CASCADE,

    CONSTRAINT fk_wf_event_facility

        FOREIGN KEY (facility_id)

        REFERENCES facilities (facility_id)

        ON DELETE SET NULL

        ON UPDATE CASCADE

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

SQL;


// ==========================================
// ANALYTICS EVENT API
// ==========================================

$apiSource = <<<'PHP'
<?php

// ==========================================
// FTMK WAYFINDER
// Live Activity Analytics API
// ==========================================

require_once __DIR__ . '/../config/app.php';

require_once __DIR__ . '/../config/database.php';

require_once __DIR__
    . '/../includes/facility-navigation.php';

header('Cache-Control: no-store');

header(
    'Content-Type: application/json; charset=utf-8'
);


// ==========================================
// RESPONSE HELPER
// ==========================================

function wfActivityResponse(
    int $status,
    ?array $data = null
): void {

    http_response_code($status);

    if ($data !== null) {

        echo json_encode(
            $data,
            JSON_INVALID_UTF8_SUBSTITUTE
        );

    }

    exit;
}


// ==========================================
// IDENTIFY AUTHENTICATED USER
// ==========================================

function wfActivityActor(PDO $pdo): array
{

    // Guest visitor.

    if (!isset($_SESSION['auth'])) {

        return [

            'enabled' => true,

            'student_id' => null

        ];

    }

    // Use existing authentication service.

    require_once __DIR__
        . '/../services/AuthService.php';

    $service = new AuthService($pdo);

    $user = $service->currentUser();

    // Ignore invalid sessions and
    // administrator activity.

    if (

        !$user

        || ($user['role'] ?? '') !== 'student'

    ) {

        return [

            'enabled' => false,

            'student_id' => null

        ];

    }

    $statement = $pdo->prepare(
        'SELECT student_id
         FROM students
         WHERE user_id = ?
         LIMIT 1'
    );

    $statement->execute([

        $user['user_id']

    ]);

    $studentId =
        $statement->fetchColumn();

    return [

        'enabled' => $studentId !== false,

        'student_id' => $studentId !== false

            ? (int) $studentId

            : null

    ];

}


// ==========================================
// RESOLVE DESTINATION NODE TO FACILITY
// ==========================================

function wfActivityDestination(
    PDO $pdo,
    string $nodeId
): ?int {

    if (!preg_match(

        '/^F([1-4])_(n[0-9]+)$/D',

        $nodeId,

        $matches

    )) {

        throw new InvalidArgumentException(
            'Invalid routing node.'
        );

    }

    $floor = (int) $matches[1];

    $localNodeId = $matches[2];

    $graph =
        fcnflsLoadNavigationGraph($floor);

    if (!$graph) {

        throw new InvalidArgumentException(
            'Navigation graph unavailable.'
        );

    }

    $matchingNodes = array_filter(

        $graph['nodes'],

        static function (
            array $node
        ) use ($localNodeId): bool {

            return

                ($node['id'] ?? null)
                    === $localNodeId

                && ($node['type'] ?? '')
                    === 'door';

        }

    );

    if (count($matchingNodes) !== 1) {

        throw new InvalidArgumentException(
            'Unknown destination node.'
        );

    }

    $statement = $pdo->prepare(
        'SELECT
            f.facility_id,
            f.facility_name,
            f.facility_name_ms,
            fl.floor_no

         FROM facilities f

         INNER JOIN floors fl
            ON fl.floor_id = f.floor_id

         WHERE fl.floor_no = ?'
    );

    $statement->execute([$floor]);

    $matchedFacilities = [];

    foreach ($statement->fetchAll() as $row) {

        if (

            fcnflsFacilityRouteId($row)
                === $nodeId

        ) {

            $matchedFacilities[] =
                (int) $row['facility_id'];

        }

    }

    return count($matchedFacilities) === 1

        ? $matchedFacilities[0]

        : null;

}


// ==========================================
// REQUEST VALIDATION
// ==========================================

try {

    $method =
        $_SERVER['REQUEST_METHOD'] ?? 'GET';

    $fetchSite =
        $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '';

    if (

        $fetchSite !== ''

        && !in_array(

            $fetchSite,

            ['same-origin', 'none'],

            true

        )

    ) {

        wfActivityResponse(403);

    }

    $actor =
        wfActivityActor($pdo);


    // ======================================
    // ISSUE COLLECTOR TOKEN
    // ======================================

    if (

        $method === 'GET'

        && ($_GET['token'] ?? '') === '1'

    ) {

        if (!$actor['enabled']) {

            wfActivityResponse(200, [

                'enabled' => false

            ]);

        }

        if (

            empty(
                $_SESSION['wf_analytics_csrf']
            )

        ) {

            $_SESSION['wf_analytics_csrf'] =
                bin2hex(random_bytes(32));

        }

        wfActivityResponse(200, [

            'enabled' => true,

            'token' =>
                $_SESSION['wf_analytics_csrf']

        ]);

    }

    if ($method !== 'POST') {

        header('Allow: GET, POST');

        wfActivityResponse(405);

    }

    // Ignore administrator activity.

    if (!$actor['enabled']) {

        wfActivityResponse(204);

    }


    // ======================================
    // CSRF VALIDATION
    // ======================================

    $sessionToken =
        $_SESSION['wf_analytics_csrf'] ?? '';

    $requestToken =
        $_SERVER['HTTP_X_WAYFINDER_CSRF'] ?? '';

    if (

        !is_string($sessionToken)

        || $sessionToken === ''

        || !hash_equals(
            $sessionToken,
            $requestToken
        )

    ) {

        wfActivityResponse(403);

    }


    // ======================================
    // RATE LIMIT
    // ======================================

    $now = time();

    $rate =
        $_SESSION['wf_analytics_rate']
        ?? [
            'started' => $now,
            'count' => 0
        ];

    if (

        $now - (int) $rate['started'] >= 60

    ) {

        $rate = [

            'started' => $now,

            'count' => 0

        ];

    }

    if ((int) $rate['count'] >= 120) {

        wfActivityResponse(429);

    }

    $rate['count']++;

    $_SESSION['wf_analytics_rate'] = $rate;

    session_write_close();


    // ======================================
    // JSON PAYLOAD VALIDATION
    // ======================================

    $contentType =
        $_SERVER['CONTENT_TYPE'] ?? '';

    if (!str_starts_with(

        strtolower($contentType),

        'application/json'

    )) {

        wfActivityResponse(415);

    }

    $raw = file_get_contents(
        'php://input',
        false,
        null,
        0,
        8193
    );

    if (

        $raw === false

        || strlen($raw) > 8192

    ) {

        wfActivityResponse(413);

    }

    $input = json_decode(
        $raw,
        true,
        32,
        JSON_THROW_ON_ERROR
    );

    if (!is_array($input)) {

        wfActivityResponse(400);

    }

    $eventKey =
        $input['event_key'] ?? '';

    $eventType =
        $input['event_type'] ?? '';

    $source =
        $input['source'] ?? '';

    if (

        !is_string($eventKey)

        || !preg_match(
            '/^[a-f0-9]{32}$/D',
            $eventKey
        )

        || !in_array(

            $eventType,

            [
                'search',
                'route',
                'recognition'
            ],

            true

        )

        || !in_array(

            $source,

            [
                'homepage',
                'facilities',
                'campus_map'
            ],

            true

        )

    ) {

        wfActivityResponse(422);

    }


    // ======================================
    // INITIALIZE EVENT VALUES
    // ======================================

    $facilityId = null;

    $searchType = null;

    $searchKeyword = null;

    $routePreference = null;

    $locationMethod = null;

    $outcome = null;


    // ======================================
    // SEARCH EVENT
    // ======================================

    if ($eventType === 'search') {

        $searchType =
            $input['search_type'] ?? '';

        if (!in_array(

            $searchType,

            [
                'keyword',
                'filter',
                'selection'
            ],

            true

        )) {

            wfActivityResponse(422);

        }

        $keyword =
            $input['search_keyword'] ?? '';

        if (!is_string($keyword)) {

            wfActivityResponse(422);

        }

        $keyword = mb_substr(

            trim($keyword),

            0,

            150

        );

        $searchKeyword =
            $keyword !== ''

                ? $keyword

                : null;

        if (isset($input['facility_id'])) {

            if (

                !is_int($input['facility_id'])

                || $input['facility_id'] < 1

            ) {

                wfActivityResponse(422);

            }

            $statement = $pdo->prepare(
                'SELECT facility_id
                 FROM facilities
                 WHERE facility_id = ?
                 LIMIT 1'
            );

            $statement->execute([

                $input['facility_id']

            ]);

            $found =
                $statement->fetchColumn();

            if ($found === false) {

                wfActivityResponse(422);

            }

            $facilityId = (int) $found;

        }

        if (

            $searchType === 'keyword'

            && $searchKeyword === null

        ) {

            wfActivityResponse(422);

        }

        if (

            $searchType === 'selection'

            && $facilityId === null

        ) {

            wfActivityResponse(422);

        }

    }


    // ======================================
    // ROUTING EVENT
    // ======================================

    if ($eventType === 'route') {

        if ($source !== 'campus_map') {

            wfActivityResponse(422);

        }

        $routePreference =
            $input['route_preference'] ?? '';

        $outcome =
            $input['outcome'] ?? '';

        $destination =
            $input['destination_node_id']
            ?? '';

        if (

            !in_array(

                $routePreference,

                [
                    'shortest',
                    'lift',
                    'stairs'
                ],

                true

            )

            || !in_array(

                $outcome,

                [
                    'generated',
                    'unavailable'
                ],

                true

            )

            || !is_string($destination)

        ) {

            wfActivityResponse(422);

        }

        $facilityId =
            wfActivityDestination(

                $pdo,

                $destination

            );

    }


    // ======================================
    // IMAGE RECOGNITION EVENT
    // ======================================

    if ($eventType === 'recognition') {

        if ($source !== 'campus_map') {

            wfActivityResponse(422);

        }

        $locationMethod =
            $input['location_method'] ?? '';

        $outcome =
            $input['outcome'] ?? '';

        if (

            !in_array(

                $locationMethod,

                [
                    'image_upload',
                    'camera'
                ],

                true

            )

            || !in_array(

                $outcome,

                [
                    'matched',
                    'ambiguous',
                    'not_found',
                    'error'
                ],

                true

            )

        ) {

            wfActivityResponse(422);

        }

    }


    // ======================================
    // SAVE ACTUAL ACTIVITY EVENT
    // ======================================

    $statement = $pdo->prepare(
        'INSERT INTO wayfinder_activity_events (

            event_key,
            student_id,
            facility_id,
            event_type,
            source,
            search_type,
            search_keyword,
            route_preference,
            location_method,
            outcome

        ) VALUES (

            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?

        )

        ON DUPLICATE KEY UPDATE
            event_key = VALUES(event_key)'
    );

    $statement->execute([

        $eventKey,

        $actor['student_id'],

        $facilityId,

        $eventType,

        $source,

        $searchType,

        $searchKeyword,

        $routePreference,

        $locationMethod,

        $outcome

    ]);

    wfActivityResponse(204);

} catch (

    InvalidArgumentException
    | JsonException $exception

) {

    wfActivityResponse(422, [

        'success' => false

    ]);

} catch (Throwable $exception) {

    error_log(

        'Wayfinder analytics collector: '

        . $exception->getMessage()

    );

    wfActivityResponse(500, [

        'success' => false

    ]);

}
PHP;


// ==========================================
// CLIENT-SIDE ANALYTICS COLLECTOR
// ==========================================

$jsSource = <<<'JS'

(() => {

    "use strict";

    if (window.WayfinderAnalytics) return;

    const script =
        document.currentScript;

    if (!script?.src) return;

    const endpoint = new URL(

        "../../api/activity-event.php",

        script.src

    );

    let tokenPromise = null;


    // ======================================
    // FETCH SESSION TOKEN
    // ======================================

    function getToken() {

        if (tokenPromise) {

            return tokenPromise;

        }

        tokenPromise = (async () => {

            const url = new URL(endpoint);

            url.searchParams.set(
                "token",
                "1"
            );

            const response = await fetch(

                url,

                {

                    credentials: "same-origin",

                    cache: "no-store",

                    headers: {

                        Accept: "application/json"

                    }

                }

            );

            if (!response.ok) {

                throw new Error(
                    "Analytics session unavailable."
                );

            }

            return response.json();

        })().catch(() => {

            tokenPromise = null;

            return null;

        });

        return tokenPromise;

    }


    // ======================================
    // GENERATE UNIQUE EVENT KEY
    // ======================================

    function createEventKey() {

        const bytes = new Uint8Array(16);

        crypto.getRandomValues(bytes);

        return Array.from(

            bytes,

            byte => byte

                .toString(16)

                .padStart(2, "0")

        ).join("");

    }


    // ======================================
    // TRACK USER ACTIVITY
    // ======================================

    async function track(data) {

        try {

            const session =
                await getToken();

            if (

                !session?.enabled

                || !session.token

            ) {

                return false;

            }

            const payload = {

                ...data,

                event_key: createEventKey()

            };

            const response = await fetch(

                endpoint,

                {

                    method: "POST",

                    credentials: "same-origin",

                    cache: "no-store",

                    keepalive: true,

                    headers: {

                        "Content-Type":
                            "application/json",

                        "X-Wayfinder-CSRF":
                            session.token

                    },

                    body: JSON.stringify(
                        payload
                    )

                }

            );

            if (response.status === 403) {

                tokenPromise = null;

            }

            return response.ok;

        } catch (error) {

            // Analytics must never interrupt
            // the actual navigation process.

            return false;

        }

    }

    window.WayfinderAnalytics =
        Object.freeze({

            track

        });

    // Prepare session token in advance.

    getToken();

})();

JS;


// ==========================================
// INSTALLATION HELPERS
// ==========================================

function wfReplaceOnce(
    string $source,
    string $search,
    string $replacement
): string {

    if (substr_count($source, $search) !== 1) {

        throw new RuntimeException(

            'Unexpected map structure: '

            . substr($search, 0, 100)

        );

    }

    return str_replace(

        $search,

        $replacement,

        $source

    );

}

function wfInsertPattern(
    string $source,
    string $pattern,
    string $addition,
    bool $before = false
): string {

    $count = 0;

    $result = preg_replace_callback(

        $pattern,

        static function (
            array $match
        ) use (
            $addition,
            $before
        ): string {

            return $before

                ? $addition
                    . "\n"
                    . $match[0]

                : $match[0]
                    . "\n"
                    . $addition;

        },

        $source,

        -1,

        $count

    );

    if ($result === null || $count !== 1) {

        throw new RuntimeException(

            'Analytics integration point not found: '

            . $pattern

        );

    }

    return $result;

}

function wfWrite(
    string $path,
    string $content
): void {

    if (

        file_put_contents(

            $path,

            $content,

            LOCK_EX

        ) !== strlen($content)

    ) {

        throw new RuntimeException(

            'Unable to write: '

            . $path

        );

    }

}

function wfLintSource(
    string $source
): void {

    $temp = tempnam(
        sys_get_temp_dir(),
        'wayfinder-lint-'
    );

    if ($temp === false) {

        throw new RuntimeException(
            'Unable to create lint file.'
        );

    }

    try {

        wfWrite($temp, $source);

        $output = [];

        $status = 1;

        exec(

            escapeshellarg(PHP_BINARY)

            . ' -l '

            . escapeshellarg($temp)

            . ' 2>&1',

            $output,

            $status

        );

        if ($status !== 0) {

            throw new RuntimeException(

                implode(
                    PHP_EOL,
                    $output
                )

            );

        }

    } finally {

        unlink($temp);

    }

}


// ==========================================
// START INSTALLATION
// ==========================================

try {

    if (!is_file($mapPath)) {

        throw new RuntimeException(
            'pages/map.php not found.'
        );

    }

    $map = file_get_contents($mapPath);

    if ($map === false) {

        throw new RuntimeException(
            'Unable to read map.php.'
        );

    }

    $map = str_replace(
        "\r\n",
        "\n",
        $map
    );

    if (

        str_contains(
            $map,
            'assets/js/activity-analytics.js'
        )

        && is_file($apiPath)

        && is_file($jsPath)

    ) {

        echo 'Analytics collector already installed.'
            . PHP_EOL;

        exit;

    }

    if (

        file_exists($apiPath)

        || file_exists($jsPath)

    ) {

        throw new RuntimeException(
            'Analytics files already exist. Installation stopped to prevent overwriting.'
        );

    }


    // ======================================
    // LOAD ANALYTICS JAVASCRIPT
    // ======================================

    $routingScript =
        '<script src="../navigation-update/js/routing.js?v=5"></script>';

    $analyticsScript =
        '<script src="<?= e($baseUrl) ?>assets/js/activity-analytics.js"></script>';

    $map = wfReplaceOnce(

        $map,

        $routingScript,

        $analyticsScript

            . "\n"

            . $routingScript

    );


    // ======================================
    // TRACK ROUTE GENERATION
    // ======================================

    $routeHook = <<<'JS'

        window.WayfinderAnalytics?.track({

            event_type: "route",

            source: "campus_map",

            destination_node_id:
                destinationId,

            route_preference:
                preference,

            outcome:

                route.length > 0

                    ? "generated"

                    : "unavailable"

        });

JS;

    $map = wfInsertPattern(

        $map,

        '~const\s+route\s*=\s*findRoute\(\s*currentNode\.id,\s*destinationId,\s*savedNavigationData,\s*preference\s*\);~',

        $routeHook

    );


    // ======================================
    // TRACK FACILITY SEARCH SELECTION
    // ======================================

    $searchHook = <<<'JS'

        const analyticsKeyword =
            field.input.value.trim();

        window.WayfinderAnalytics?.track({

            event_type: "search",

            source: "campus_map",

            facility_id:
                Number(row.facility_id),

            search_type:

                analyticsKeyword

                    ? "keyword"

                    : "selection",

            search_keyword:
                analyticsKeyword

        });

JS;

    $map = wfInsertPattern(

        $map,

        '~if\s*\(\s*isDestination\s*\)\s*\{\s*(?=chooseDestination\s*\()~',

        $searchHook,

        true

    );


    // ======================================
    // TRACK CAMERA VS IMAGE UPLOAD
    // ======================================

    $map = wfReplaceOnce(

        $map,

        'let previewURL = null;',

        "let previewURL = null;\n"

        . 'let wfAnalyticsImageMethod = "image_upload";'

        . "\n"

        . 'let wfAnalyticsCameraTransfer = false;'

    );

    $map = wfReplaceOnce(

        $map,

        'imageInput.dispatchEvent(new Event("change"));',

        "wfAnalyticsCameraTransfer = true;\n"

        . 'imageInput.dispatchEvent(new Event("change"));'

    );

    $imageHook = <<<'JS'

    wfAnalyticsImageMethod =

        wfAnalyticsCameraTransfer

            ? "camera"

            : "image_upload";

    wfAnalyticsCameraTransfer = false;

JS;

    $map = wfInsertPattern(

        $map,

        '~imageInput\.addEventListener\("change",\s*function\s*\(\s*\)\s*\{~',

        $imageHook

    );


    // ======================================
    // TRACK OCR OUTCOME
    // ======================================

    $map = wfReplaceOnce(

        $map,

        'let worker = null;',

        "let worker = null;\n"

        . 'let wfAnalyticsOCROutcome = "error";'

    );

    $ocrOutcomeHook = <<<'JS'

        wfAnalyticsOCROutcome =

            matches.length === 0

                ? "not_found"

                : matches.length === 1

                    ? "matched"

                    : "ambiguous";

JS;

    $map = wfInsertPattern(

        $map,

        '~const\s+matches\s*=\s*findMatchingNodes\(\s*recognized,\s*graph\s*\);~',

        $ocrOutcomeHook

    );

    $ocrLogHook = <<<'JS'

        window.WayfinderAnalytics?.track({

            event_type: "recognition",

            source: "campus_map",

            location_method:
                wfAnalyticsImageMethod,

            outcome:
                wfAnalyticsOCROutcome

        });

JS;

    $map = wfInsertPattern(

        $map,

        '~\}\s*finally\s*\{\s*(?=if\s*\(\s*worker\s*\))~',

        $ocrLogHook

    );


    // ======================================
    // VALIDATE BEFORE INSTALLATION
    // ======================================

    wfLintSource($map);

    wfLintSource($apiSource);

    if (!is_dir(dirname($jsPath))) {

        throw new RuntimeException(
            'assets/js folder not found.'
        );

    }

    if (!is_dir(dirname($apiPath))) {

        if (!mkdir(

            dirname($apiPath),

            0755,

            true

        )) {

            throw new RuntimeException(
                'Unable to create API folder.'
            );

        }

    }


    // ======================================
    // BACKUP ORIGINAL MAP
    // ======================================

    $backup = tempnam(

        sys_get_temp_dir(),

        'wayfinder-analytics-backup-'

    );

    if (

        $backup === false

        || !copy($mapPath, $backup)

    ) {

        throw new RuntimeException(
            'Unable to back up map.php.'
        );

    }


    // ======================================
    // CREATE ANALYTICS TABLE
    // ======================================

    require_once __DIR__
        . '/config/database.php';

    $pdo->exec($sql);


    // ======================================
    // INSTALL COLLECTOR FILES
    // ======================================

    $apiCreated = true;

    wfWrite(
        $apiPath,
        $apiSource
    );

    $jsCreated = true;

    wfWrite(
        $jsPath,
        $jsSource
    );

    $mapTouched = true;

    wfWrite(
        $mapPath,
        $map
    );


    // ======================================
    // SUCCESS
    // ======================================

    echo PHP_EOL;

    echo '===================================='
        . PHP_EOL;

    echo 'FTMK WAYFINDER LIVE ANALYTICS'
        . PHP_EOL;

    echo 'INSTALLATION SUCCESSFUL'
        . PHP_EOL;

    echo '===================================='
        . PHP_EOL;

    echo '[OK] Database activity table'
        . PHP_EOL;

    echo '[OK] Analytics event API'
        . PHP_EOL;

    echo '[OK] JavaScript collector'
        . PHP_EOL;

    echo '[OK] Campus map search tracking'
        . PHP_EOL;

    echo '[OK] Routing activity tracking'
        . PHP_EOL;

    echo '[OK] Image recognition tracking'
        . PHP_EOL;

    echo '[OK] Existing navigation preserved'
        . PHP_EOL;

    echo '===================================='
        . PHP_EOL;

    echo 'Backup: ' . $backup
        . PHP_EOL;

    echo PHP_EOL;

    echo 'Analytics mode has not been changed.'
        . PHP_EOL;

    echo 'Collector is now ready for verification.'
        . PHP_EOL;

} catch (Throwable $exception) {

    if ($mapTouched && $backup) {

        if (!copy($backup, $mapPath)) {

            fwrite(

                STDERR,

                'Restore original map from: '

                . $backup

                . PHP_EOL

            );

        }

    }

    if ($apiCreated && is_file($apiPath)) {

        unlink($apiPath);

    }

    if ($jsCreated && is_file($jsPath)) {

        unlink($jsPath);

    }

    fwrite(

        STDERR,

        PHP_EOL

        . 'Installation failed: '

        . $exception->getMessage()

        . PHP_EOL

    );

    exit(1);

}