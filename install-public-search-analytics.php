<?php

// ==========================================
// FTMK WAYFINDER
// Public Search Analytics Installation
// ==========================================

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = __DIR__;

$indexPath = $root . '/index.php';

$facilitiesPath = $root . '/pages/facilities.php';

$helperPath = $root
    . '/includes/public-search-analytics.php';

$jsPath = $root
    . '/assets/js/public-search-analytics.js';

$apiPath = $root
    . '/api/activity-event.php';

$backups = [];

$touched = [];

$created = [];


// ==========================================
// PUBLIC ANALYTICS PHP HELPER
// ==========================================

$helperSource = <<<'PHP'
<?php

// ==========================================
// FTMK WAYFINDER
// Public Search Analytics Configuration
// ==========================================

function wfPublicSearchAnalyticsConfig(
    string $baseUrl
): array {

    if (session_status() !== PHP_SESSION_ACTIVE) {

        return [
            'enabled' => false
        ];

    }

    // Prevent shared caching of session tokens.

    if (!headers_sent()) {

        header(
            'Cache-Control: private, no-store'
        );

    }

    // Reuse the existing analytics API token.

    $token =
        $_SESSION['wf_analytics_csrf'] ?? null;

    if (

        !is_string($token)

        || !preg_match(
            '/^[a-f0-9]{64}$/D',
            $token
        )

    ) {

        $token = bin2hex(
            random_bytes(32)
        );

        $_SESSION['wf_analytics_csrf'] =
            $token;

    }

    $base = rtrim($baseUrl, '/') . '/';

    return [

        'enabled' => true,

        'token' => $token,

        'endpoint' =>
            $base . 'api/activity-event.php',

        'detailsUrl' =>
            $base . 'pages/facility-details.php',

        'directoryUrl' =>
            $base . 'pages/facilities.php'

    ];

}


// ==========================================
// RENDER PUBLIC ANALYTICS SCRIPTS
// ==========================================

function wfRenderPublicSearchAnalytics(

    array $config,

    string $baseUrl

): void {

    $json = json_encode(

        $config,

        JSON_HEX_TAG

        | JSON_HEX_AMP

        | JSON_HEX_APOS

        | JSON_HEX_QUOT

        | JSON_INVALID_UTF8_SUBSTITUTE

    );

    if ($json === false) {

        return;

    }

    $scriptUrl = htmlspecialchars(

        rtrim($baseUrl, '/')

            . '/assets/js/public-search-analytics.js',

        ENT_QUOTES | ENT_SUBSTITUTE,

        'UTF-8'

    );

    echo "\n";

    echo '<script type="application/json" '
        . 'id="wf-public-analytics-config">';

    echo $json;

    echo '</script>';

    echo "\n";

    echo '<script src="'
        . $scriptUrl
        . '" defer></script>';

    echo "\n";

}
PHP;


// ==========================================
// PUBLIC SEARCH JAVASCRIPT
// ==========================================

$jsSource = <<<'JS'

/**
 * FTMK Wayfinder
 * Public Search Analytics
 *
 * Tracks deliberate search, filter and
 * facility selection actions.
 *
 * Does not modify navigation behavior,
 * search results or existing animations.
 */

(() => {

    "use strict";

    const get = id =>
        document.getElementById(id);

    const configElement = get(
        "wf-public-analytics-config"
    );

    if (!configElement) return;

    let config;

    try {

        config = JSON.parse(
            configElement.textContent
        );

    } catch (_) {

        return;

    }

    if (!config.enabled || !config.token) {
        return;
    }

    let endpoint;
    let detailsPath;
    let directoryPath;

    try {

        endpoint = new URL(
            config.endpoint,
            location.href
        );

        if (
            endpoint.origin !== location.origin
        ) {
            return;
        }

        detailsPath = new URL(

            config.detailsUrl,

            location.href

        ).pathname;

        directoryPath = new URL(

            config.directoryUrl,

            location.href

        ).pathname;

    } catch (_) {

        return;

    }


    // ======================================
    // NORMALIZE SEARCH KEYWORD
    // ======================================

    const keyword = value =>

        Array.from(

            String(value ?? "").trim()

        )

            .slice(0, 150)

            .join("");


    // ======================================
    // RECORD ANALYTICS EVENT
    // ======================================

    function track(payload) {

        try {

            const bytes = crypto.getRandomValues(

                new Uint8Array(16)

            );

            const eventKey = Array.from(

                bytes,

                byte => byte

                    .toString(16)

                    .padStart(2, "0")

            ).join("");

            fetch(

                endpoint,

                {

                    method: "POST",

                    credentials: "same-origin",

                    cache: "no-store",

                    // Allow the request to continue
                    // when the user navigates away.

                    keepalive: true,

                    headers: {

                        "Content-Type":
                            "application/json",

                        "X-Wayfinder-CSRF":
                            config.token

                    },

                    body: JSON.stringify({

                        ...payload,

                        event_type: "search",

                        event_key: eventKey

                    })

                }

            ).catch(() => {});

        } catch (_) {

            // Analytics must never interrupt
            // normal website functionality.

        }

    }


    // ======================================
    // TRACK DELIBERATE LINK ACTIONS
    // ======================================

    function linkAction(

        scope,

        selector,

        callback

    ) {

        if (!scope) return;

        const handler = event => {

            if (event.defaultPrevented) {
                return;
            }

            // Normal click, keyboard activation
            // and middle-click on an actual link.

            if (

                (

                    event.type === "click"

                    && event.button !== 0

                )

                || (

                    event.type === "auxclick"

                    && event.button !== 1

                )

            ) {

                return;

            }

            const target = event.target;

            const link =

                target instanceof Element

                    ? target.closest(selector)

                    : null;

            if (

                !link

                || !scope.contains(link)

            ) {

                return;

            }

            try {

                const url = new URL(

                    link.href,

                    location.href

                );

                if (

                    url.origin === location.origin

                ) {

                    callback(url);

                }

            } catch (_) {}

        };

        scope.addEventListener(
            "click",
            handler
        );

        scope.addEventListener(
            "auxclick",
            handler
        );

    }


    // ======================================
    // TRACK FACILITY SELECTION
    // ======================================

    function selectedFacility(

        url,

        source,

        searchKeyword

    ) {

        if (url.pathname !== detailsPath) {

            return;

        }

        const rawId =
            url.searchParams.get("id") ?? "";

        if (!/^[0-9]+$/.test(rawId)) {

            return;

        }

        const facilityId = Number(rawId);

        if (

            !Number.isSafeInteger(facilityId)

            || facilityId < 1

        ) {

            return;

        }

        track({

            source,

            search_type: "selection",

            search_keyword:
                keyword(searchKeyword),

            facility_id:
                facilityId

        });

    }


    // ======================================
    // INITIALIZE TRACKING
    // ======================================

    function initialize() {

        // ==================================
        // 1. HOMEPAGE SEARCH
        // ==================================

        const landingForm = get(
            "landing-search-form"
        );

        const landingInput = get(
            "landing-search-input"
        );

        if (landingForm && landingInput) {

            landingForm.addEventListener(

                "submit",

                event => {

                    if (event.defaultPrevented) {

                        return;

                    }

                    const query = keyword(
                        landingInput.value
                    );

                    if (!query) return;

                    track({

                        source: "homepage",

                        search_type: "keyword",

                        search_keyword: query

                    });

                }

            );


            // ==============================
            // 2. HOMEPAGE LIVE SUGGESTIONS
            // ==============================

            linkAction(

                get("landing-suggestion-list"),

                "a.landing-suggestion",

                url => selectedFacility(

                    url,

                    "homepage",

                    landingInput.value

                )

            );

        }


        // ==================================
        // 3. HOMEPAGE CATEGORY CARDS
        // ==================================

        linkAction(

            document.querySelector(
                "#landing-journey .landing-bento"
            ),

            "a.landing-tile",

            url => {

                if (

                    url.pathname !== directoryPath

                ) {

                    return;

                }

                if (

                    !url.searchParams.get("type")

                    && !url.searchParams.get("floor")

                ) {

                    return;

                }

                track({

                    source: "homepage",

                    search_type: "filter",

                    search_keyword: ""

                });

            }

        );


        // ==================================
        // 4. FACILITY DIRECTORY SEARCH
        // ==================================

        const directoryInput = get(
            "facility-search"
        );

        const directoryForm =
            directoryInput?.form;

        if (directoryForm) {

            directoryForm.addEventListener(

                "submit",

                event => {

                    if (event.defaultPrevented) {

                        return;

                    }

                    const query = keyword(
                        directoryInput.value
                    );

                    const type =

                        get("facility-type")
                            ?.value || "";

                    const floor =

                        get("facility-floor")
                            ?.value || "";

                    const hasFilters =
                        Boolean(type || floor);

                    // Empty search without any
                    // filter does not create an event.

                    if (

                        !query

                        && !hasFilters

                    ) {

                        return;

                    }

                    track({

                        source: "facilities",

                        // Keyword and filter combined
                        // count as a single submission.

                        search_type:

                            hasFilters

                                ? "filter"

                                : "keyword",

                        search_keyword:
                            query

                    });

                }

            );

        }


        // ==================================
        // 5. FACILITY DIRECTORY SELECTION
        // ==================================

        if (directoryInput) {

            // Use the actual applied URL search,
            // not an unsubmitted input value.

            const appliedQuery =
                new URLSearchParams(
                    location.search
                ).get("search") || "";

            linkAction(

                get("main-content"),

                ".wf-facility-card a[href]",

                url => selectedFacility(

                    url,

                    "facilities",

                    appliedQuery

                )

            );

        }

    }


    // ======================================
    // DOM INITIALIZATION
    // ======================================

    if (document.readyState === "complete") {

        initialize();

    } else {

        document.addEventListener(

            "DOMContentLoaded",

            initialize,

            {
                once: true
            }

        );

    }

})();

JS;


// ==========================================
// INSTALLATION HELPERS
// ==========================================

function wfPublicReplaceOnce(

    string $source,

    string $search,

    string $replacement

): string {

    if (substr_count($source, $search) !== 1) {

        throw new RuntimeException(

            'Unexpected page structure: '

            . substr($search, 0, 100)

        );

    }

    return str_replace(

        $search,

        $replacement,

        $source

    );

}


function wfPublicWrite(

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


function wfPublicLint(

    string $source

): void {

    $temp = tempnam(

        sys_get_temp_dir(),

        'wayfinder-public-lint-'

    );

    if ($temp === false) {

        throw new RuntimeException(

            'Unable to create temporary file.'

        );

    }

    try {

        wfPublicWrite(
            $temp,
            $source
        );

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

                implode(PHP_EOL, $output)

            );

        }

    } finally {

        unlink($temp);

    }

}


// ==========================================
// INTEGRATE ANALYTICS INTO EXISTING PAGE
// ==========================================

function wfPublicIntegratePage(

    string $source,

    bool $isRootPage

): string {

    $source = str_replace(

        "\r\n",

        "\n",

        $source

    );

    // Remove accidental leading whitespace
    // before the opening PHP tag.

    $source = preg_replace(

        '~\A(?:\xEF\xBB\xBF)?[ \t\r\n]*(?=<\?php)~',

        '',

        $source

    ) ?? $source;


    // ======================================
    // LOAD SERVER-SIDE CONFIGURATION
    // ======================================

    $databaseRequire = $isRootPage

        ? "require_once __DIR__ . '/config/database.php';"

        : "require_once __DIR__ . '/../config/database.php';";

    $analyticsRequire = $isRootPage

        ? "require_once __DIR__ . '/includes/public-search-analytics.php';"

        : "require_once __DIR__ . '/../includes/public-search-analytics.php';";

    $configuration = <<<'PHP'

$wfPublicAnalyticsConfig =
    wfPublicSearchAnalyticsConfig($baseUrl);

PHP;

    $source = wfPublicReplaceOnce(

        $source,

        $databaseRequire,

        $databaseRequire

            . "\n"

            . $analyticsRequire

            . "\n"

            . $configuration

    );


    // ======================================
    // LOAD TRACKER INSIDE EXISTING HEAD
    // ======================================

    $renderAnalytics = <<<'HTML'

    <?php
    wfRenderPublicSearchAnalytics(
        $wfPublicAnalyticsConfig,
        $baseUrl
    );
    ?>

</head>
HTML;

    $source = wfPublicReplaceOnce(

        $source,

        '</head>',

        $renderAnalytics

    );

    return $source;

}


// ==========================================
// START INSTALLATION
// ==========================================

try {

    // ======================================
    // VALIDATE PROJECT FILES
    // ======================================

    foreach (

        [
            $indexPath,
            $facilitiesPath,
            $apiPath
        ]

        as $requiredFile

    ) {

        if (!is_file($requiredFile)) {

            throw new RuntimeException(

                'Required file not found: '

                . $requiredFile

            );

        }

    }

    $index = file_get_contents(
        $indexPath
    );

    $facilities = file_get_contents(
        $facilitiesPath
    );

    if (

        $index === false

        || $facilities === false

    ) {

        throw new RuntimeException(

            'Unable to read existing pages.'

        );

    }


    // ======================================
    // PREVENT DUPLICATE INSTALLATION
    // ======================================

    $indexInstalled = str_contains(

        $index,

        'wfRenderPublicSearchAnalytics('

    );

    $facilitiesInstalled = str_contains(

        $facilities,

        'wfRenderPublicSearchAnalytics('

    );

    if (

        $indexInstalled

        && $facilitiesInstalled

        && is_file($helperPath)

        && is_file($jsPath)

    ) {

        echo 'Public search analytics already installed.'

            . PHP_EOL;

        exit;

    }

    if (

        $indexInstalled

        || $facilitiesInstalled

        || file_exists($helperPath)

        || file_exists($jsPath)

    ) {

        throw new RuntimeException(

            'Existing or partial analytics installation detected. No files overwritten.'

        );

    }


    // ======================================
    // PREPARE UPDATED PAGES
    // ======================================

    $newIndex = wfPublicIntegratePage(

        $index,

        true

    );

    $newFacilities = wfPublicIntegratePage(

        $facilities,

        false

    );


    // ======================================
    // VALIDATE PHP SYNTAX
    // ======================================

    wfPublicLint($helperSource);

    wfPublicLint($newIndex);

    wfPublicLint($newFacilities);


    // ======================================
    // BACKUP ORIGINAL FILES
    // ======================================

    foreach (

        [
            $indexPath,
            $facilitiesPath
        ]

        as $path

    ) {

        $backup = tempnam(

            sys_get_temp_dir(),

            'wayfinder-public-backup-'

        );

        if (

            $backup === false

            || !copy($path, $backup)

        ) {

            throw new RuntimeException(

                'Unable to back up: '

                . $path

            );

        }

        $backups[$path] = $backup;

    }


    // ======================================
    // CREATE NEW TRACKING FILES
    // ======================================

    $newFiles = [

        $helperPath => $helperSource,

        $jsPath => $jsSource

    ];

    foreach (

        $newFiles as $path => $content

    ) {

        $created[] = $path;

        wfPublicWrite(

            $path,

            $content

        );

    }


    // ======================================
    // UPDATE EXISTING PAGES
    // ======================================

    $updatedPages = [

        $indexPath => $newIndex,

        $facilitiesPath => $newFacilities

    ];

    foreach (

        $updatedPages as $path => $content

    ) {

        $touched[] = $path;

        wfPublicWrite(

            $path,

            $content

        );

    }


    // ======================================
    // SUCCESS OUTPUT
    // ======================================

    echo PHP_EOL;

    echo '===================================='
        . PHP_EOL;

    echo 'FTMK WAYFINDER PUBLIC ANALYTICS'
        . PHP_EOL;

    echo 'INSTALLATION SUCCESSFUL'
        . PHP_EOL;

    echo '===================================='
        . PHP_EOL;

    echo '[OK] Homepage keyword search'
        . PHP_EOL;

    echo '[OK] Homepage live suggestions'
        . PHP_EOL;

    echo '[OK] Homepage category selection'
        . PHP_EOL;

    echo '[OK] Facility directory search'
        . PHP_EOL;

    echo '[OK] Facility directory filters'
        . PHP_EOL;

    echo '[OK] Facility card selection'
        . PHP_EOL;

    echo '[OK] Existing analytics API reused'
        . PHP_EOL;

    echo '[OK] Existing website design preserved'
        . PHP_EOL;

    echo '===================================='
        . PHP_EOL;

    echo PHP_EOL;

    foreach (

        $backups as $path => $backup

    ) {

        echo basename($path)

            . ' backup: '

            . $backup

            . PHP_EOL;

    }

    echo PHP_EOL;

    echo 'No database schema changes required.'
        . PHP_EOL;

    echo 'Campus map analytics remain unchanged.'
        . PHP_EOL;

} catch (Throwable $exception) {

    // Restore existing pages if an
    // installation error occurred.

    foreach ($touched as $path) {

        if (isset($backups[$path])) {

            if (!copy(
                $backups[$path],
                $path
            )) {

                fwrite(

                    STDERR,

                    'Restore manually from: '

                    . $backups[$path]

                    . PHP_EOL

                );

            }

        }

    }

    // Remove only files created
    // during this installation.

    foreach ($created as $path) {

        if (is_file($path)) {

            unlink($path);

        }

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