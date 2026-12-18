<?php

declare(strict_types=1);

// ==========================================
// FTMK WAYFINDER
// Phase 11.8 - System-wide Live Activation
// ==========================================

if (PHP_SAPI !== 'cli') {

    http_response_code(403);

    exit('CLI access only.');
}

echo PHP_EOL;
echo "==============================================" . PHP_EOL;
echo " FTMK WAYFINDER - LIVE ANALYTICS ACTIVATION" . PHP_EOL;
echo "==============================================" . PHP_EOL;
echo PHP_EOL;

$root = __DIR__;

$originals = [];

$updated = [];

$touched = [];

$backupDirectory = null;

$pdo = null;


// ==========================================
// HELPERS
// ==========================================

function wfNormalize(string $content): string
{
    return str_replace(
        ["\r\n", "\r"],
        "\n",
        $content
    );
}

function wfRead(string $path): string
{
    if (!is_file($path)) {

        throw new RuntimeException(
            'Required file missing: ' . $path
        );
    }

    $content = file_get_contents($path);

    if ($content === false) {

        throw new RuntimeException(
            'Cannot read: ' . $path
        );
    }

    return $content;
}

function wfWrite(
    string $path,
    string $content
): void {

    $bytes = file_put_contents(
        $path,
        $content,
        LOCK_EX
    );

    if (
        $bytes === false
        || $bytes !== strlen($content)
    ) {

        throw new RuntimeException(
            'Cannot write: ' . $path
        );
    }
}

function wfReplace(
    string $content,
    string $old,
    string $new,
    string $description,
    int $expected = 1
): string {

    $content = wfNormalize($content);

    $old = wfNormalize($old);

    $new = wfNormalize($new);

    $count = substr_count($content, $old);

    if ($count !== $expected) {

        throw new RuntimeException(
            $description
            . " (expected {$expected}, found {$count})"
        );
    }

    echo "[OK] {$description}" . PHP_EOL;

    return str_replace(
        $old,
        $new,
        $content
    );
}

function wfLint(string $path): void
{
    $output = [];

    $status = 0;

    exec(
        escapeshellarg(PHP_BINARY)
        . ' -l '
        . escapeshellarg($path)
        . ' 2>&1',
        $output,
        $status
    );

    if ($status !== 0) {

        throw new RuntimeException(
            implode(PHP_EOL, $output)
        );
    }
}

function wfAssert(
    bool $condition,
    string $description
): void {

    if (!$condition) {

        throw new RuntimeException(
            $description
        );
    }

    echo "[PASS] {$description}" . PHP_EOL;
}


// ==========================================
// MAIN ACTIVATION
// ==========================================

try {

    // ======================================
    // 1. VERIFY LIVE MODULES
    // ======================================

    echo "Checking live analytics modules..." . PHP_EOL;
    echo PHP_EOL;

    $requiredFiles = [

        'admin/index.php' =>
            'new LiveDashboardService(',

        'admin/analytics.php' =>
            'new LiveAnalyticsExplorer(',

        'admin/analytics-comparison.php' =>
            'new LiveAnalyticsComparison(',

        'admin/reports.php' =>
            'new LiveAnalyticsExplorer(',

        'admin/services/LiveDashboardService.php' =>
            'wayfinder_activity_events',

        'admin/services/LiveAnalyticsExplorer.php' =>
            'wayfinder_activity_events',

        'admin/services/LiveAnalyticsComparison.php' =>
            'LiveAnalyticsExplorer',

        'api/activity-event.php' =>
            'wayfinder_activity_events',

        'assets/js/admin/dashboard.js' =>
            'data.routeSummary.successful',

        'assets/js/activity-analytics.js' =>

            null

    ];

    foreach (
        $requiredFiles as $relative => $marker
    ) {

        $content = wfRead(
            $root . '/' . $relative
        );

        if (
            $marker !== null
            && !str_contains(
                $content,
                $marker
            )
        ) {

            throw new RuntimeException(
                'Live integration incomplete: '
                . $relative
            );
        }

        echo "[OK] {$relative}" . PHP_EOL;
    }


    // ======================================
    // 2. VERIFY ACTIVE DEMO DEPENDENCIES
    // ======================================

    echo PHP_EOL;
    echo "Checking for active demo dependencies..."
        . PHP_EOL;

    $scanDirectories = [

        'admin',
        'api',
        'pages',
        'includes',
        'services',
        'config'

    ];

    foreach ($scanDirectories as $directory) {

        $path = $root . '/' . $directory;

        if (!is_dir($path)) {
            continue;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(
                $path,
                FilesystemIterator::SKIP_DOTS
            )
        );

        foreach ($iterator as $file) {

            if (
                !$file->isFile()
                || strtolower(
                    $file->getExtension()
                ) !== 'php'
            ) {
                continue;
            }

            $filename = $file->getFilename();

            // Archived backup files are handled
            // during the production cleanup phase.

            if (
                preg_match(
                    '/backup/i',
                    $filename
                )
            ) {
                continue;
            }

            $content = wfRead(
                $file->getPathname()
            );

            if (
                str_contains(
                    $content,
                    'DemoDataProvider.php'
                )

                || preg_match(
                    '/\bnew\s+DemoDataProvider\s*\(/i',
                    $content
                )
            ) {

                throw new RuntimeException(
                    'Active demo dependency detected: '
                    . $file->getPathname()
                );
            }
        }
    }

    echo "[OK] No active DemoDataProvider dependencies."
        . PHP_EOL;


    // ======================================
    // 3. SYSTEM SETTINGS DEFAULT
    // ======================================

    $settingsServicePath =

        $root

        . '/admin/services/SettingsService.php';

    $originals[$settingsServicePath] =

        wfRead($settingsServicePath);

    $settingsService = wfReplace(

        $originals[$settingsServicePath],

        "'analytics_mode' => 'demo'",

        "'analytics_mode' => 'live'",

        'Set default analytics mode to live'

    );

    $updated[$settingsServicePath] =

        $settingsService;


    // ======================================
    // 4. SYSTEM SETTINGS INTERFACE
    // ======================================

    $settingsPath =

        $root . '/admin/settings.php';

    $originals[$settingsPath] =

        wfRead($settingsPath);

    $settings = wfNormalize(
        $originals[$settingsPath]
    );

    $translationPatches = [

        'Search Analytics Data Source' =>

            'Activity Analytics Data Source',

        'Sumber Data Analitik Carian' =>

            'Sumber Data Analitik Aktiviti',

        'Manage the source of analytics activity data.' =>

            'View the active analytics data source.',

        'Urus sumber data aktiviti analitik.' =>

            'Lihat sumber data analitik yang sedang digunakan.',

        'Search analytics remains in demo mode until the search module is integrated. Facility and student analytics continue using actual database records.' =>

            'Search, navigation, image recognition and engagement analytics are generated from actual recorded database activities. No simulated activity data is used.',

        'Analitik carian kekal dalam mod demonstrasi sehingga modul carian diintegrasikan. Analitik fasiliti dan pelajar terus menggunakan rekod pangkalan data sebenar.' =>

            'Analitik carian, navigasi, pengecaman imej dan penglibatan dijana daripada rekod aktiviti sebenar dalam pangkalan data. Tiada data aktiviti simulasi digunakan.'

    ];

    foreach (
        $translationPatches as $old => $new
    ) {

        $settings = wfReplace(

            $settings,

            $old,

            $new,

            'Update live settings translation'

        );
    }

    $settings = wfReplace(

        $settings,

        "'demo_hint'",

        "'live_hint'",

        'Rename analytics information message',

        2

    );

    $settings = wfReplace(

        $settings,

        <<<'OLD'
'analytics_mode' => [
OLD,

        <<<'NEW'
'analytics_locked' => [
        'Live database source - read only',
        'Sumber pangkalan data sebenar - baca sahaja'
    ],

    'analytics_mode' => [
NEW,

        'Add live analytics configuration label'

    );

    $settings = wfReplace(

        $settings,

        <<<'OLD'
<p class="settings-toggle-description">
                            <?= e(st('locked')) ?>
                        </p>
OLD,

        <<<'NEW'
<p class="settings-toggle-description">
                            <?= e(st('analytics_locked')) ?>
                        </p>
NEW,

        'Update analytics read-only description'

    );

    $settings = wfReplace(

        $settings,

        <<<'OLD'
$settings['analytics_mode'] === 'demo'
                                ? st('demo')
                                : $settings['analytics_mode']
OLD,

        <<<'NEW'
st($settings['analytics_mode'])
NEW,

        'Localize analytics source badge'

    );

    $updated[$settingsPath] = $settings;


    // ======================================
    // 5. REMOVE LEGACY SIMULATED SEARCHES
    // ======================================

    $legacyPath =

        $root

        . '/admin/services/AnalyticsExplorer.php';

    $originals[$legacyPath] = wfRead(
        $legacyPath
    );

    $legacy = wfNormalize(
        $originals[$legacyPath]
    );

    $startMarker =

        "    // ======================================\n"

        . "    // DETERMINISTIC DEMO DATA\n"

        . "    // ======================================";

    $endMarker =

        "    // ======================================\n"

        . "    // AGGREGATION & SORTING\n"

        . "    // ======================================";

    $start = strpos(
        $legacy,
        $startMarker
    );

    $end = strpos(
        $legacy,
        $endMarker
    );

    if (
        $start === false

        || $end === false

        || $end <= $start
    ) {

        throw new RuntimeException(
            'Unable to locate legacy demo generator.'
        );
    }

    $legacy =

        substr($legacy, 0, $start)

        . substr($legacy, $end);

    echo "[OK] Legacy simulated search generator removed."
        . PHP_EOL;

    // Preserve compatibility for older code
    // that directly calls AnalyticsExplorer.

    $legacy = wfReplace(

        $legacy,

        <<<'OLD'
public function analyze(array $filters): array
    {
OLD,

        <<<'NEW'
public function analyze(array $filters): array
    {
        // Legacy search requests are redirected
        // to the canonical live analytics service.

        if (($filters['dataset'] ?? '') === 'search') {

            require_once __DIR__
                . '/LiveAnalyticsExplorer.php';

            $liveExplorer = new LiveAnalyticsExplorer(
                $this->pdo
            );

            $input = [];

            foreach ($filters as $key => $value) {

                if (is_scalar($value)) {

                    $input[$key] = (string) $value;
                }
            }

            return $liveExplorer->analyze(
                $liveExplorer->normalize($input)
            );
        }

NEW,

        'Redirect legacy searches to live analytics'

    );

    $legacy = wfReplace(

        $legacy,

        <<<'OLD'
            'search' =>
                $this->searchRows($filters),

OLD,

        '',

        'Remove legacy search simulation pathway'

    );

    $legacy = wfReplace(

        $legacy,

        <<<'OLD'
'source' =>
                $filters['dataset'] === 'search'
                    ? 'demo'
                    : 'live',
OLD,

        "'source' => 'live',",

        'Remove legacy demo source label'

    );

    if (
        str_contains(
            $legacy,
            'function demoNumber'
        )

        || str_contains(
            $legacy,
            'function searchRows'
        )
    ) {

        throw new RuntimeException(
            'Legacy simulation code still exists.'
        );
    }

    $updated[$legacyPath] = $legacy;


    // ======================================
    // 6. VERIFY DATABASE CONNECTION
    // ======================================

    echo PHP_EOL;
    echo "Checking database..." . PHP_EOL;

    require $root . '/config/database.php';

    if (!$pdo instanceof PDO) {

        throw new RuntimeException(
            'PDO connection unavailable.'
        );
    }

    $pdo->exec(
        "SET SESSION time_zone = '+08:00'"
    );

    $pdo->query(
        'SELECT COUNT(*)
         FROM wayfinder_activity_events'
    )->fetchColumn();

    $pdo->query(
        'SELECT setting_key, setting_value
         FROM system_settings
         LIMIT 1'
    )->fetch(PDO::FETCH_ASSOC);

    echo "[OK] Database and required tables available."
        . PHP_EOL;


    // ======================================
    // 7. BACKUP ORIGINAL FILES
    // ======================================

    $backupDirectory =

        rtrim(
            sys_get_temp_dir(),
            DIRECTORY_SEPARATOR
        )

        . DIRECTORY_SEPARATOR

        . 'wayfinder-live-activation-'

        . date('Ymd-His')

        . '-'

        . bin2hex(random_bytes(4));

    if (!mkdir(
        $backupDirectory,
        0700,
        true
    )) {

        throw new RuntimeException(
            'Unable to create backup directory.'
        );
    }

    foreach (
        $originals as $path => $content
    ) {

        wfWrite(

            $backupDirectory

                . '/original-'

                . basename($path),

            $content

        );
    }

    echo "[OK] Original files backed up."
        . PHP_EOL;


    // ======================================
    // 8. VALIDATE ALL UPDATED PHP FILES
    // ======================================

    foreach (
        $updated as $path => $content
    ) {

        $stage =

            $backupDirectory

            . '/updated-'

            . basename($path);

        wfWrite(
            $stage,
            $content
        );

        wfLint($stage);

        echo "[OK] PHP syntax validated: "

            . basename($path)

            . PHP_EOL;
    }


    // ======================================
    // 9. INSTALL UPDATED SOURCE FILES
    // ======================================

    foreach (
        $updated as $path => $content
    ) {

        $touched[] = $path;

        wfWrite(
            $path,
            $content
        );

        if (
            file_get_contents($path) !== $content
        ) {

            throw new RuntimeException(
                'File verification failed: '
                . $path
            );
        }
    }


    // ======================================
    // 10. LIVE INTEGRATION TESTING
    // ======================================

    echo PHP_EOL;
    echo "Running live integration tests..."
        . PHP_EOL;
    echo PHP_EOL;

    require_once $root

        . '/admin/services/LiveDashboardService.php';

    require_once $root

        . '/admin/services/LiveAnalyticsExplorer.php';

    require_once $root

        . '/admin/services/LiveAnalyticsComparison.php';

    require_once $settingsServicePath;

    $pdo->exec(
        'SET TRANSACTION ISOLATION LEVEL REPEATABLE READ'
    );

    $pdo->beginTransaction();

    $timezone = new DateTimeZone(
        'Asia/Kuala_Lumpur'
    );

    $today = new DateTimeImmutable(
        'today',
        $timezone
    );

    $startDate = $today

        ->modify('-29 days')

        ->format('Y-m-d');

    $endDate = $today

        ->format('Y-m-d');

    $endExclusive = $today

        ->modify('+1 day')

        ->format('Y-m-d H:i:s');


    // ======================================
    // DATABASE REFERENCE COUNTS
    // ======================================

    $statement = $pdo->prepare(
        "
        SELECT

            event_type,

            COUNT(*) AS total

        FROM wayfinder_activity_events

        WHERE created_at >= :start_date

        AND created_at < :end_date

        GROUP BY event_type
        "
    );

    $statement->execute([

        'start_date' =>
            $startDate . ' 00:00:00',

        'end_date' =>
            $endExclusive

    ]);

    $counts = [

        'search' => 0,

        'route' => 0,

        'recognition' => 0

    ];

    foreach (
        $statement->fetchAll(PDO::FETCH_ASSOC)
        as $row
    ) {

        $counts[$row['event_type']] =

            (int) $row['total'];
    }


    // ======================================
    // TEST A: LIVE DASHBOARD
    // ======================================

    $dashboard = new LiveDashboardService(
        $pdo
    );

    $snapshot = $dashboard->getSnapshot(
        30,
        'en'
    );

    wfAssert(

        ($snapshot['source'] ?? '') === 'live',

        'Dashboard uses live database'

    );

    wfAssert(

        $snapshot['activity']['total_searches']

            === $counts['search'],

        'Dashboard search total matches database'

    );

    wfAssert(

        $snapshot['activity']['total_routes']

            === $counts['route'],

        'Dashboard route total matches database'

    );

    wfAssert(

        $snapshot['activity']['total_recognition']

            === $counts['recognition'],

        'Dashboard recognition total matches database'

    );

    wfAssert(

        array_sum(
            $snapshot['dailyTrend']['values']
        ) === $counts['search'],

        'Daily search chart totals are consistent'

    );

    wfAssert(

        array_sum(
            $snapshot['hourlyTrend']['values']
        ) === $counts['search'],

        'Hourly search chart totals are consistent'

    );


    // ======================================
    // TEST B: LIVE ANALYTICS EXPLORER
    // ======================================

    $explorer = new LiveAnalyticsExplorer(
        $pdo,
        'en'
    );

    $datasets = [

        'facilities' => 'floor',

        'students' => 'course',

        'registrations' => 'date',

        'search' => 'date',

        'route' => 'date',

        'recognition' => 'date',

        'engagement' => 'date'

    ];

    foreach (
        $datasets as $dataset => $group
    ) {

        $filters = $explorer->normalize([

            'dataset' => $dataset,

            'group' => $group,

            'start' => $startDate,

            'end' => $endDate,

            'limit' => '0',

            'sort' => 'label'

        ]);

        $result = $explorer->analyze(
            $filters
        );

        wfAssert(

            ($result['source'] ?? '') === 'live',

            "Live dataset: {$dataset}"

        );

        if (isset($counts[$dataset])) {

            wfAssert(

                (int) $result['total']

                    === $counts[$dataset],

                "{$dataset} total matches database"

            );
        }

        if ($dataset === 'engagement') {

            wfAssert(

                (int) $result['total']

                    === array_sum($counts),

                'Engagement total matches database'

            );
        }
    }


    // ======================================
    // TEST C: LIVE COMPARISON
    // ======================================

    $comparison = new LiveAnalyticsComparison(
        $pdo,
        'en'
    );

    $comparisonResult = $comparison->compare([

        'dataset' => 'search',

        'group' => 'date',

        'start' => $startDate,

        'end' => $endDate,

        'compare_mode' => 'previous',

        'limit' => '0',

        'sort' => 'label'

    ]);

    wfAssert(

        ($comparisonResult['source'] ?? '') === 'live',

        'Comparison uses live database'

    );

    wfAssert(

        (int) $comparisonResult['current_total']

            === $counts['search'],

        'Comparison total matches database'

    );


    // ======================================
    // TEST D: LEGACY SEARCH COMPATIBILITY
    // ======================================

    $legacyExplorer = new AnalyticsExplorer(
        $pdo
    );

    $legacyFilters = $legacyExplorer->normalize([

        'dataset' => 'search',

        'group' => 'date',

        'start' => $startDate,

        'end' => $endDate,

        'limit' => '0',

        'sort' => 'label'

    ]);

    $legacyResult = $legacyExplorer->analyze(
        $legacyFilters
    );

    wfAssert(

        ($legacyResult['source'] ?? '') === 'live',

        'Legacy search requests use live database'

    );

    wfAssert(

        (int) $legacyResult['total']

            === $counts['search'],

        'Legacy search total matches database'

    );


    // ======================================
    // 11. ACTIVATE DATABASE SETTING
    // ======================================

    echo PHP_EOL;

    echo "Activating live analytics setting..."
        . PHP_EOL;

    $statement = $pdo->prepare(
        "
        SELECT setting_value

        FROM system_settings

        WHERE setting_key = :setting_key

        FOR UPDATE
        "
    );

    $statement->execute([

        'setting_key' => 'analytics_mode'

    ]);

    $previousMode = $statement->fetchColumn();

    if ($previousMode === false) {

        $statement = $pdo->prepare(
            "
            INSERT INTO system_settings (

                setting_key,

                setting_value,

                updated_by

            ) VALUES (

                :setting_key,

                :setting_value,

                NULL

            )
            "
        );

        $statement->execute([

            'setting_key' => 'analytics_mode',

            'setting_value' => 'live'

        ]);

    } elseif ($previousMode !== 'live') {

        $statement = $pdo->prepare(
            "
            UPDATE system_settings

            SET

                setting_value = :setting_value,

                updated_by = NULL,

                updated_at = CURRENT_TIMESTAMP

            WHERE setting_key = :setting_key
            "
        );

        $statement->execute([

            'setting_value' => 'live',

            'setting_key' => 'analytics_mode'

        ]);
    }

    $settingsService = new SettingsService(
        $pdo
    );

    $currentSettings = $settingsService->getAll();

    wfAssert(

        $currentSettings['analytics_mode'] === 'live',

        'System Settings confirms live analytics'

    );

    $pdo->commit();


    // ======================================
    // FINAL SUMMARY
    // ======================================

    echo PHP_EOL;

    echo "=============================================="
        . PHP_EOL;

    echo " LIVE ANALYTICS ACTIVATION SUCCESSFUL"
        . PHP_EOL;

    echo "=============================================="
        . PHP_EOL;

    echo PHP_EOL;

    echo "Previous analytics mode : "

        . ($previousMode === false

            ? 'Not configured'

            : $previousMode)

        . PHP_EOL;

    echo "Current analytics mode  : LIVE"
        . PHP_EOL;

    echo PHP_EOL;

    echo "Recorded activities - Last 30 days"
        . PHP_EOL;

    echo "----------------------------------------------"
        . PHP_EOL;

    echo "Search events      : "

        . number_format($counts['search'])

        . PHP_EOL;

    echo "Route events       : "

        . number_format($counts['route'])

        . PHP_EOL;

    echo "Recognition events : "

        . number_format($counts['recognition'])

        . PHP_EOL;

    echo "Total activities   : "

        . number_format(array_sum($counts))

        . PHP_EOL;

    echo PHP_EOL;

    echo "All integration tests passed."
        . PHP_EOL;

    echo "Existing analytics records preserved."
        . PHP_EOL;

    echo "No database tables were deleted."
        . PHP_EOL;

    echo PHP_EOL;

    echo "Backup directory:"
        . PHP_EOL;

    echo $backupDirectory
        . PHP_EOL;

    echo PHP_EOL;

} catch (Throwable $exception) {

    if (
        $pdo instanceof PDO

        && $pdo->inTransaction()
    ) {

        $pdo->rollBack();
    }

    echo PHP_EOL;

    echo "[ERROR] "

        . $exception->getMessage()

        . PHP_EOL;

    $rollbackSuccessful = true;

    foreach (
        array_reverse($touched) as $path
    ) {

        try {

            wfWrite(
                $path,
                $originals[$path]
            );

        } catch (Throwable $rollbackError) {

            $rollbackSuccessful = false;

            echo "[ERROR] "

                . $rollbackError->getMessage()

                . PHP_EOL;
        }
    }

    if (!$touched) {

        echo "No project files changed."
            . PHP_EOL;

    } else {

        echo $rollbackSuccessful

            ? "[OK] Original project files restored."

                . PHP_EOL

            : "[WARNING] File rollback incomplete."

                . PHP_EOL;
    }

    if ($backupDirectory !== null) {

        echo "Backup directory: "

            . $backupDirectory

            . PHP_EOL;
    }

    exit(1);
}