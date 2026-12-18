<?php

declare(strict_types=1);

// ==========================================
// FTMK WAYFINDER
// Phase 11.7 - Live Admin Dashboard
// ==========================================

if (PHP_SAPI !== 'cli') {

    http_response_code(403);

    exit('This installer can only be executed from CLI.');
}

echo PHP_EOL;
echo "==============================================" . PHP_EOL;
echo " FTMK WAYFINDER - LIVE DASHBOARD INSTALLER" . PHP_EOL;
echo "==============================================" . PHP_EOL;
echo PHP_EOL;


// ==========================================
// INSTALLER HELPERS
// ==========================================

function wfDashboardNormalize(string $content): string
{
    return str_replace(
        ["\r\n", "\r"],
        "\n",
        $content
    );
}

function wfDashboardPatch(
    string $content,
    string $search,
    string $replacement,
    string $description,
    int $expected = 1
): string {

    $content = wfDashboardNormalize($content);

    $search = wfDashboardNormalize($search);

    $replacement = wfDashboardNormalize($replacement);

    $count = substr_count($content, $search);

    if ($count !== $expected) {

        throw new RuntimeException(
            "Unexpected source structure: "
            . $description
            . " (expected {$expected}, found {$count})."
        );
    }

    $content = str_replace(
        $search,
        $replacement,
        $content
    );

    echo "[OK] {$description}" . PHP_EOL;

    return $content;
}

function wfDashboardRead(string $path): string
{
    if (!is_file($path) || !is_readable($path)) {

        throw new RuntimeException(
            "Unable to read file: {$path}"
        );
    }

    $content = file_get_contents($path);

    if ($content === false) {

        throw new RuntimeException(
            "Unable to read source: {$path}"
        );
    }

    return $content;
}

function wfDashboardWrite(
    string $path,
    string $content
): void {

    $written = file_put_contents(
        $path,
        $content,
        LOCK_EX
    );

    if ($written === false || $written !== strlen($content)) {

        throw new RuntimeException(
            "Unable to write file: {$path}"
        );
    }
}

function wfDashboardLint(string $path): void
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


// ==========================================
// PROJECT PATHS
// ==========================================

$root = __DIR__;

$dashboardPath = $root . '/admin/index.php';

$javascriptPath =
    $root . '/assets/js/admin/dashboard.js';

$servicePath =
    $root . '/admin/services/LiveDashboardService.php';

$backupDirectory = null;

$originalFiles = [];

$touchedFiles = [];


// ==========================================
// LIVE DASHBOARD SERVICE
// ==========================================

$serviceSource = <<<'PHP'
<?php

declare(strict_types=1);

// ==========================================
// FTMK WAYFINDER
// Live Dashboard Analytics Service
// ==========================================

final class LiveDashboardService
{
    private PDO $pdo;

    private DateTimeZone $timezone;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;

        $this->timezone = new DateTimeZone(
            'Asia/Kuala_Lumpur'
        );

        // Interpret TIMESTAMP values in Malaysian time.

        $this->pdo->exec(
            "SET SESSION time_zone = '+08:00'"
        );
    }

    // ======================================
    // EXECUTE PREPARED QUERY
    // ======================================

    private function query(
        string $sql,
        array $params = []
    ): array {

        $statement = $this->pdo->prepare($sql);

        $statement->execute($params);

        return $statement->fetchAll(
            PDO::FETCH_ASSOC
        );
    }

    // ======================================
    // DATE RANGE
    // ======================================

    private function getDateRange(
        int $period
    ): array {

        if (!in_array(
            $period,
            [7, 30, 90],
            true
        )) {
            $period = 30;
        }

        $today = new DateTimeImmutable(
            'today',
            $this->timezone
        );

        $start = $today->modify(
            '-' . ($period - 1) . ' days'
        );

        $end = $today->modify('+1 day');

        return [

            'period' => $period,

            'today' => $today,

            'start_date' => $start,

            'start' => $start->format(
                'Y-m-d H:i:s'
            ),

            'end' => $end->format(
                'Y-m-d H:i:s'
            )

        ];
    }

    // ======================================
    // LIVE ACTIVITY SUMMARY
    // ======================================

    private function getActivitySummary(
        array $params
    ): array {

        $rows = $this->query(
            "
            SELECT

                COUNT(*) AS total_events,

                SUM(
                    CASE
                        WHEN event_type = 'search'
                        THEN 1
                        ELSE 0
                    END
                ) AS total_searches,

                SUM(
                    CASE
                        WHEN event_type = 'route'
                        THEN 1
                        ELSE 0
                    END
                ) AS total_routes,

                SUM(
                    CASE
                        WHEN event_type = 'route'
                        AND outcome = 'generated'
                        THEN 1
                        ELSE 0
                    END
                ) AS routes_generated,

                SUM(
                    CASE
                        WHEN event_type = 'route'
                        AND outcome = 'unavailable'
                        THEN 1
                        ELSE 0
                    END
                ) AS routes_unavailable,

                SUM(
                    CASE
                        WHEN event_type = 'recognition'
                        THEN 1
                        ELSE 0
                    END
                ) AS total_recognition,

                SUM(
                    CASE
                        WHEN event_type = 'recognition'
                        AND outcome = 'matched'
                        THEN 1
                        ELSE 0
                    END
                ) AS recognition_matched,

                SUM(
                    CASE
                        WHEN event_type = 'recognition'
                        AND outcome = 'ambiguous'
                        THEN 1
                        ELSE 0
                    END
                ) AS recognition_ambiguous,

                SUM(
                    CASE
                        WHEN event_type = 'recognition'
                        AND outcome = 'not_found'
                        THEN 1
                        ELSE 0
                    END
                ) AS recognition_not_found,

                SUM(
                    CASE
                        WHEN event_type = 'recognition'
                        AND outcome = 'error'
                        THEN 1
                        ELSE 0
                    END
                ) AS recognition_errors,

                COUNT(
                    DISTINCT student_id
                ) AS active_students,

                SUM(
                    CASE
                        WHEN student_id IS NULL
                        THEN 1
                        ELSE 0
                    END
                ) AS guest_events,

                SUM(
                    CASE
                        WHEN student_id IS NOT NULL
                        THEN 1
                        ELSE 0
                    END
                ) AS student_events

            FROM wayfinder_activity_events

            WHERE created_at >= :start_date

            AND created_at < :end_date
            ",
            $params
        );

        $row = $rows[0] ?? [];

        $keys = [

            'total_events',
            'total_searches',
            'total_routes',
            'routes_generated',
            'routes_unavailable',
            'total_recognition',
            'recognition_matched',
            'recognition_ambiguous',
            'recognition_not_found',
            'recognition_errors',
            'active_students',
            'guest_events',
            'student_events'

        ];

        $summary = [];

        foreach ($keys as $key) {

            $summary[$key] = (int) (
                $row[$key] ?? 0
            );
        }

        return $summary;
    }

    // ======================================
    // ROUTE GENERATION SUCCESS RATE
    // ======================================

    private function getRouteSummary(
        array $activity
    ): array {

        $generated =
            $activity['routes_generated'];

        $unavailable =
            $activity['routes_unavailable'];

        $total = $generated + $unavailable;

        return [

            'total' => $total,

            'successful' => $generated,

            'failed' => $unavailable,

            'success_rate' => $total > 0

                ? round(
                    ($generated / $total) * 100,
                    1
                )

                : null

        ];
    }

    // ======================================
    // DAILY SEARCH TREND
    // ======================================

    private function getDailyTrend(
        array $range,
        array $params
    ): array {

        $grouped = [];

        $date = $range['start_date'];

        for (
            $i = 0;
            $i < $range['period'];
            $i++
        ) {

            $grouped[
                $date->format('Y-m-d')
            ] = 0;

            $date = $date->modify('+1 day');
        }

        $rows = $this->query(
            "
            SELECT

                DATE(created_at) AS search_date,

                COUNT(*) AS total

            FROM wayfinder_activity_events

            WHERE event_type = 'search'

            AND created_at >= :start_date

            AND created_at < :end_date

            GROUP BY DATE(created_at)

            ORDER BY search_date ASC
            ",
            $params
        );

        foreach ($rows as $row) {

            $key = (string) $row['search_date'];

            if (array_key_exists($key, $grouped)) {

                $grouped[$key] =
                    (int) $row['total'];
            }
        }

        return [

            'labels' => array_keys($grouped),

            'values' => array_values($grouped)

        ];
    }

    // ======================================
    // PEAK SEARCH HOURS
    // ======================================

    private function getHourlyTrend(
        array $params
    ): array {

        $hours = array_fill(0, 24, 0);

        $rows = $this->query(
            "
            SELECT

                HOUR(created_at) AS search_hour,

                COUNT(*) AS total

            FROM wayfinder_activity_events

            WHERE event_type = 'search'

            AND created_at >= :start_date

            AND created_at < :end_date

            GROUP BY HOUR(created_at)

            ORDER BY search_hour ASC
            ",
            $params
        );

        foreach ($rows as $row) {

            $hour = (int) $row['search_hour'];

            if (isset($hours[$hour])) {

                $hours[$hour] =
                    (int) $row['total'];
            }
        }

        $labels = [];

        for ($hour = 0; $hour < 24; $hour++) {

            $labels[] = sprintf(
                '%02d:00',
                $hour
            );
        }

        return [

            'labels' => $labels,

            'values' => array_values($hours)

        ];
    }

    // ======================================
    // MOST SEARCHED FACILITIES
    // ======================================

    private function getTopFacilities(
        array $params,
        string $language
    ): array {

        $rows = $this->query(
            "
            SELECT

                f.facility_id,

                f.facility_name,

                f.facility_name_ms,

                COUNT(*) AS total

            FROM wayfinder_activity_events e

            INNER JOIN facilities f

                ON e.facility_id = f.facility_id

            WHERE e.event_type = 'search'

            AND e.created_at >= :start_date

            AND e.created_at < :end_date

            GROUP BY

                f.facility_id,

                f.facility_name,

                f.facility_name_ms

            ORDER BY

                total DESC,

                f.facility_id ASC

            LIMIT 5
            ",
            $params
        );

        $result = [];

        foreach ($rows as $row) {

            $englishName = trim(
                (string) $row['facility_name']
            );

            $malayName = trim(
                (string) (
                    $row['facility_name_ms'] ?? ''
                )
            );

            $name = $language === 'ms'
                && $malayName !== ''

                    ? $malayName

                    : $englishName;

            $result[] = [

                'facility_id' =>
                    (int) $row['facility_id'],

                'name' => $name,

                'total' =>
                    (int) $row['total']

            ];
        }

        return $result;
    }

    // ======================================
    // SEARCH METHODS
    // ======================================

    private function getSearchMethods(
        array $params
    ): array {

        $methods = [

            'keyword' => 0,

            'filter' => 0,

            'selection' => 0

        ];

        $rows = $this->query(
            "
            SELECT

                search_type,

                COUNT(*) AS total

            FROM wayfinder_activity_events

            WHERE event_type = 'search'

            AND created_at >= :start_date

            AND created_at < :end_date

            GROUP BY search_type
            ",
            $params
        );

        foreach ($rows as $row) {

            $type = $row['search_type'];

            if (
                is_string($type)
                && array_key_exists(
                    $type,
                    $methods
                )
            ) {

                $methods[$type] =
                    (int) $row['total'];
            }
        }

        return $methods;
    }

    // ======================================
    // COMPLETE DASHBOARD SNAPSHOT
    // ======================================

    public function getSnapshot(
        int $period = 30,
        string $language = 'en'
    ): array {

        $range = $this->getDateRange(
            $period
        );

        $params = [

            'start_date' => $range['start'],

            'end_date' => $range['end']

        ];

        $activity = $this->getActivitySummary(
            $params
        );

        return [

            'source' => 'live',

            'period' => $range['period'],

            'activity' => $activity,

            'routeSummary' =>
                $this->getRouteSummary(
                    $activity
                ),

            'dailyTrend' =>
                $this->getDailyTrend(
                    $range,
                    $params
                ),

            'hourlyTrend' =>
                $this->getHourlyTrend(
                    $params
                ),

            'topFacilities' =>
                $this->getTopFacilities(
                    $params,
                    $language
                ),

            'searchMethods' =>
                $this->getSearchMethods(
                    $params
                )

        ];
    }
}

PHP;


// ==========================================
// INSTALLATION
// ==========================================

try {

    if (file_exists($servicePath)) {

        throw new RuntimeException(
            'LiveDashboardService.php already exists. '
            . 'The installer will not overwrite it.'
        );
    }

    $originalFiles[$dashboardPath] =
        wfDashboardRead($dashboardPath);

    $originalFiles[$javascriptPath] =
        wfDashboardRead($javascriptPath);

    $dashboard = wfDashboardNormalize(
        $originalFiles[$dashboardPath]
    );

    $javascript = wfDashboardNormalize(
        $originalFiles[$javascriptPath]
    );


    // ======================================
    // 1. REPLACE DASHBOARD DEPENDENCIES
    // ======================================

    $dashboard = wfDashboardPatch(
        $dashboard,

        <<<'OLD'
require_once __DIR__
    . '/services/DemoDataProvider.php';

require_once __DIR__
    . '/services/AnalyticsService.php';
OLD,

        <<<'NEW'
require_once __DIR__
    . '/services/LiveDashboardService.php';
NEW,

        'Replace demo analytics dependencies'
    );


    // ======================================
    // 2. ENGLISH TRANSLATIONS
    // ======================================

    $englishPatches = [

        'Search Success Rate' =>
            'Route Generation Success Rate',

        "'successful' => 'Successful'" =>
            "'successful' => 'Generated'",

        "'failed' => 'Unsuccessful'" =>
            "'failed' => 'Unavailable'",

        'Top five facilities based on simulated searches.' =>
            'Top five facilities based on recorded searches linked to facilities.',

        'Search statistics are simulated for development purposes. Facility and user statistics are retrieved from the database.' =>
            'This dashboard uses live database records. Activity statistics reflect the selected period, while facility and user totals are current database totals. Only recorded Wayfinder activities are included.'

    ];

    foreach ($englishPatches as $old => $new) {

        $dashboard = wfDashboardPatch(
            $dashboard,
            $old,
            $new,
            'Update English dashboard translation'
        );
    }

    $dashboard = wfDashboardPatch(
        $dashboard,

        "'filter_search' => 'Filter Searches',",

        <<<'NEW'
'filter_search' => 'Filter Searches',
        'selection_search' => 'Facility Selections',
        'recorded_searches' => 'Recorded Searches',
        'no_route_data' => 'No route data',
        'navigation_usage' => 'Navigation & Engagement',
        'navigation_usage_desc' =>
            'Recorded navigation and recognition activity within the selected period.',
        'route_requests' => 'Route Requests',
        'recognition_attempts' => 'Image Recognition Attempts',
        'active_students' => 'Active Students',
        'guest_events' => 'Guest Activities',
        'route_requests_desc' => 'Recorded route generation requests',
        'recognition_attempts_desc' => 'Recorded recognition attempts',
        'active_students_desc' => 'Distinct students with recorded activity',
        'guest_events_desc' => 'Events without a linked student account',
        'dashboard_unavailable' =>
            'Live dashboard data is temporarily unavailable.',
NEW,

        'Add English live activity translations'
    );


    // ======================================
    // 3. MALAY TRANSLATIONS
    // ======================================

    $malayPatches = [

        'Kadar Kejayaan Carian' =>
            'Kadar Kejayaan Penjanaan Laluan',

        "'successful' => 'Berjaya'" =>
            "'successful' => 'Dijana'",

        "'failed' => 'Tidak Berjaya'" =>
            "'failed' => 'Tidak Tersedia'",

        'Lima fasiliti teratas berdasarkan simulasi carian.' =>
            'Lima fasiliti teratas berdasarkan rekod carian yang dikaitkan dengan fasiliti.',

        'Statistik carian disimulasikan untuk tujuan pembangunan. Statistik fasiliti dan pengguna diperoleh daripada pangkalan data.' =>
            'Papan pemuka ini menggunakan rekod pangkalan data sebenar. Statistik aktiviti mengikut tempoh pilihan, manakala jumlah fasiliti dan pengguna menunjukkan jumlah semasa. Hanya aktiviti Wayfinder yang direkodkan diambil kira.'

    ];

    foreach ($malayPatches as $old => $new) {

        $dashboard = wfDashboardPatch(
            $dashboard,
            $old,
            $new,
            'Update Malay dashboard translation'
        );
    }

    $dashboard = wfDashboardPatch(
        $dashboard,

        "'filter_search' => 'Carian Penapis',",

        <<<'NEW'
'filter_search' => 'Carian Penapis',
        'selection_search' => 'Pemilihan Fasiliti',
        'recorded_searches' => 'Carian Direkodkan',
        'no_route_data' => 'Tiada data laluan',
        'navigation_usage' => 'Navigasi & Penglibatan',
        'navigation_usage_desc' =>
            'Aktiviti navigasi dan pengecaman yang direkodkan dalam tempoh pilihan.',
        'route_requests' => 'Permintaan Laluan',
        'recognition_attempts' => 'Percubaan Pengecaman Imej',
        'active_students' => 'Pelajar Aktif',
        'guest_events' => 'Aktiviti Tetamu',
        'route_requests_desc' => 'Permintaan penjanaan laluan yang direkodkan',
        'recognition_attempts_desc' => 'Percubaan pengecaman yang direkodkan',
        'active_students_desc' => 'Bilangan pelajar unik dengan rekod aktiviti',
        'guest_events_desc' => 'Aktiviti tanpa akaun pelajar yang dipautkan',
        'dashboard_unavailable' =>
            'Data papan pemuka tidak tersedia buat sementara waktu.',
NEW,

        'Add Malay live activity translations'
    );


    // ======================================
    // 4. REPLACE DEMO ANALYTICS PROCESSING
    // ======================================

    $startMarker = <<<'MARKER'
// ==========================================
// DEMO SEARCH ANALYTICS
// ==========================================
MARKER;

    $endMarker = <<<'MARKER'
// ==========================================
// RECENT ADMIN ACTIVITY
// ==========================================
MARKER;

    $start = strpos(
        $dashboard,
        $startMarker
    );

    $end = strpos(
        $dashboard,
        $endMarker
    );

    if (
        $start === false
        || $end === false
        || $end <= $start
    ) {

        throw new RuntimeException(
            'Unable to locate dashboard analytics processing.'
        );
    }

    $oldAnalytics = substr(
        $dashboard,
        $start,
        $end - $start
    );

    $newAnalytics = <<<'NEW'
// ==========================================
// LIVE DASHBOARD ANALYTICS
// ==========================================

try {

    $analytics = new LiveDashboardService(
        $pdo
    );

    $liveDashboard = $analytics->getSnapshot(
        $period,
        $language
    );

} catch (PDOException $exception) {

    error_log(
        'Wayfinder live dashboard failed: '
        . $exception->getMessage()
    );

    http_response_code(500);

    exit(
        e(dt('dashboard_unavailable'))
    );
}

$activity = $liveDashboard['activity'];

$routeSummary = $liveDashboard['routeSummary'];

$dailyTrend = $liveDashboard['dailyTrend'];

$hourlyTrend = $liveDashboard['hourlyTrend'];

$topFacilities = $liveDashboard['topFacilities'];

$searchMethods = $liveDashboard['searchMethods'];


NEW;

    $dashboard = wfDashboardPatch(
        $dashboard,
        $oldAnalytics,
        $newAnalytics,
        'Connect dashboard to live activity database'
    );


    // ======================================
    // 5. UPDATE KPI CARDS
    // ======================================

    $dashboard = wfDashboardPatch(
        $dashboard,

        "'label' => at('total_searches')",

        "'label' => dt('recorded_searches')",

        'Update search KPI label'
    );

    $dashboard = wfDashboardPatch(
        $dashboard,

        "number_format(\$summary['total'])",

        "number_format(\$activity['total_searches'])",

        'Connect search KPI to live records'
    );

    $dashboard = wfDashboardPatch(
        $dashboard,

        "'source' => 'demo'",

        "'source' => 'live'",

        'Set live KPI data source'
    );


    // ======================================
    // 6. UPDATE ALL DEMO BADGES
    // ======================================

    $dashboard = wfDashboardPatch(
        $dashboard,

        'class="admin-data-badge demo"',

        'class="admin-data-badge live"',

        'Convert dashboard badges to live data',

        5
    );

    $dashboard = wfDashboardPatch(
        $dashboard,

        "dt('demo_data')",

        "dt('live_data')",

        'Replace demo data labels',

        5
    );

    $dashboard = wfDashboardPatch(
        $dashboard,

        "'demo_notice'",

        "'live_notice'",

        'Update live database notice',

        3
    );

    $dashboard = wfDashboardPatch(
        $dashboard,

        '<!-- Demo data notice -->',

        '<!-- Live data notice -->',

        'Update dashboard notice comment'
    );


    // ======================================
    // 7. ROUTE SUCCESS RATE
    // ======================================

    $dashboard = wfDashboardPatch(
        $dashboard,

        "'summary' => \$summary,",

        "'routeSummary' => \$routeSummary,",

        'Update chart data structure'
    );

    $dashboard = wfDashboardPatch(
        $dashboard,

        <<<'OLD'
<?= number_format(
                        $summary['success_rate'],
                        1
                    ) ?>%
OLD,

        <<<'NEW'
<?= $routeSummary['success_rate'] === null
                        ? '—'
                        : number_format(
                            $routeSummary['success_rate'],
                            1
                        ) . '%'
                    ?>
NEW,

        'Handle route success rate and empty data'
    );

    $dashboard = wfDashboardPatch(
        $dashboard,

        <<<'OLD'
<span>

                    <?= e(dt('successful')) ?>

                </span>
OLD,

        <<<'NEW'
<span>

                    <?= e(dt(
                        $routeSummary['success_rate'] === null
                            ? 'no_route_data'
                            : 'successful'
                    )) ?>

                </span>
NEW,

        'Display no-data state for route chart'
    );

    $dashboard = wfDashboardPatch(
        $dashboard,

        '$summary[\'successful\']',

        '$routeSummary[\'successful\']',

        'Connect generated route count'
    );

    $dashboard = wfDashboardPatch(
        $dashboard,

        '$summary[\'failed\']',

        '$routeSummary[\'failed\']',

        'Connect unavailable route count'
    );

    $dashboard = wfDashboardPatch(
        $dashboard,

        'SEARCH ACTIVITY & SUCCESS RATE',

        'SEARCH ACTIVITY & ROUTE SUCCESS RATE',

        'Update dashboard section description'
    );


    // ======================================
    // 8. ADD FACILITY SELECTION CARD
    // ======================================

    $dashboard = wfDashboardPatch(
        $dashboard,

        'class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2"',

        'class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3"',

        'Update search method card layout'
    );

    $dashboard = wfDashboardPatch(
        $dashboard,

        <<<'OLD'
'value' => $searchMethods['filter']
        ]
OLD,

        <<<'NEW'
'value' => $searchMethods['filter']
        ],

        [
            'label' => dt('selection_search'),
            'icon' => 'mouse-pointer-click',
            'value' => $searchMethods['selection']
        ]
NEW,

        'Add facility selection statistics'
    );


    // ======================================
    // 9. NAVIGATION & ENGAGEMENT SECTION
    // ======================================

    $activitySection = <<<'HTML'
<!-- ======================================
     NAVIGATION & ENGAGEMENT
======================================= -->

<section class="mt-6">

    <article class="admin-card">

        <div class="admin-card-header">

            <div>

                <h2 class="admin-card-title">

                    <?= e(dt('navigation_usage')) ?>

                </h2>

                <p class="admin-card-description">

                    <?= e(dt('navigation_usage_desc')) ?>

                </p>

            </div>

            <span class="admin-data-badge live">

                <?= e(dt('live_data')) ?>

            </span>

        </div>

        <?php

        $navigationCards = [

            [
                'label' => dt('route_requests'),

                'description' =>
                    dt('route_requests_desc'),

                'icon' => 'route',

                'value' =>
                    $activity['total_routes']
            ],

            [
                'label' => dt('recognition_attempts'),

                'description' =>
                    dt('recognition_attempts_desc'),

                'icon' => 'scan-line',

                'value' =>
                    $activity['total_recognition']
            ],

            [
                'label' => dt('active_students'),

                'description' =>
                    dt('active_students_desc'),

                'icon' => 'graduation-cap',

                'value' =>
                    $activity['active_students']
            ],

            [
                'label' => dt('guest_events'),

                'description' =>
                    dt('guest_events_desc'),

                'icon' => 'user-round',

                'value' =>
                    $activity['guest_events']
            ]

        ];

        ?>

        <div
            class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4"
        >

            <?php foreach (
                $navigationCards as $item
            ): ?>

                <div class="admin-card">

                    <div class="admin-stat-icon">

                        <i data-lucide="<?=
                            e($item['icon'])
                        ?>"></i>

                    </div>

                    <p class="admin-muted mt-4 text-sm">

                        <?= e($item['label']) ?>

                    </p>

                    <h3 class="admin-stat-value">

                        <?= number_format(
                            $item['value']
                        ) ?>

                    </h3>

                    <p class="admin-muted mt-2 text-xs">

                        <?= e($item['description']) ?>

                    </p>

                </div>

            <?php endforeach; ?>

        </div>

    </article>

</section>


HTML;

    $recentActivityMarker = <<<'HTML'
<!-- ======================================
     RECENT ADMIN ACTIVITY
======================================= -->
HTML;

    $dashboard = wfDashboardPatch(
        $dashboard,

        $recentActivityMarker,

        $activitySection . $recentActivityMarker,

        'Add live navigation and engagement cards'
    );


    // ======================================
    // 10. UPDATE DASHBOARD JAVASCRIPT
    // ======================================

    $javascript = wfDashboardPatch(
        $javascript,

        'data.summary.successful',

        'data.routeSummary.successful',

        'Connect route chart generated data'
    );

    $javascript = wfDashboardPatch(
        $javascript,

        'data.summary.failed',

        'data.routeSummary.failed',

        'Connect route chart unavailable data'
    );

    $javascript = wfDashboardPatch(
        $javascript,

        'FCNFLS - Advanced Dashboard Charts',

        'FTMK Wayfinder - Live Dashboard Charts',

        'Update dashboard JavaScript branding'
    );

    $javascript = wfDashboardPatch(
        $javascript,

        '2. SEARCH SUCCESS RATE',

        '2. ROUTE GENERATION SUCCESS RATE',

        'Update route chart documentation'
    );


    // ======================================
    // 11. KEEP DATE FILTER WORKING
    // EVEN WHEN CHART.JS IS UNAVAILABLE
    // ======================================

    $periodFilterBlock = <<<'JS'
    // Automatically apply date filter
    const periodFilter = document.getElementById(
        "dashboard-period"
    );

    periodFilter?.addEventListener("change", () => {

        periodFilter.form?.requestSubmit();

    });
JS;

    $javascript = wfDashboardPatch(
        $javascript,

        $periodFilterBlock,

        '',

        'Relocate dashboard date filter'
    );

    $javascript = wfDashboardPatch(
        $javascript,

        '    if (!data) return;',

        '    if (!data) return;'
        . "\n\n"
        . $periodFilterBlock,

        'Initialize date filter independently of charts'
    );


    // ======================================
    // 12. FINAL SOURCE VERIFICATION
    // ======================================

    if (
        str_contains(
            $dashboard,
            'new DemoDataProvider'
        )

        || str_contains(
            $dashboard,
            'admin-data-badge demo'
        )

        || str_contains(
            $dashboard,
            '$summary['
        )
    ) {

        throw new RuntimeException(
            'Legacy dashboard analytics detected.'
        );
    }


    // ======================================
    // 13. CREATE EXTERNAL BACKUP
    // ======================================

    $backupDirectory =

        rtrim(
            sys_get_temp_dir(),
            DIRECTORY_SEPARATOR
        )

        . DIRECTORY_SEPARATOR

        . 'wayfinder-dashboard-'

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

    wfDashboardWrite(
        $backupDirectory . '/admin-index.php',

        $originalFiles[$dashboardPath]
    );

    wfDashboardWrite(
        $backupDirectory . '/dashboard.js',

        $originalFiles[$javascriptPath]
    );

    echo PHP_EOL;
    echo "[OK] Original files backed up." . PHP_EOL;


    // ======================================
    // 14. STAGE UPDATED FILES
    // ======================================

    $stagedDashboard =
        $backupDirectory . '/updated-dashboard.php';

    $stagedService =
        $backupDirectory . '/LiveDashboardService.php';

    $stagedJavascript =
        $backupDirectory . '/updated-dashboard.js';

    wfDashboardWrite(
        $stagedDashboard,
        $dashboard
    );

    wfDashboardWrite(
        $stagedService,
        $serviceSource
    );

    wfDashboardWrite(
        $stagedJavascript,
        $javascript
    );


    // ======================================
    // 15. PHP SYNTAX VALIDATION
    // ======================================

    wfDashboardLint($stagedDashboard);

    echo "[OK] Dashboard PHP syntax validated."
        . PHP_EOL;

    wfDashboardLint($stagedService);

    echo "[OK] Dashboard service PHP syntax validated."
        . PHP_EOL;


    // ======================================
    // 16. INSTALL ALL UPDATED FILES
    // ======================================

    $updatedFiles = [

        $servicePath => $serviceSource,

        $dashboardPath => $dashboard,

        $javascriptPath => $javascript

    ];

    foreach (
        $updatedFiles as $path => $content
    ) {

        $touchedFiles[] = $path;

        wfDashboardWrite(
            $path,
            $content
        );

        if (file_get_contents($path) !== $content) {

            throw new RuntimeException(
                'Installed file verification failed: '
                . $path
            );
        }
    }


    // ======================================
    // SUCCESS
    // ======================================

    echo PHP_EOL;
    echo "==============================================" . PHP_EOL;
    echo " INSTALLATION SUCCESSFUL" . PHP_EOL;
    echo "==============================================" . PHP_EOL;

    echo PHP_EOL;

    echo "[NEW] admin/services/LiveDashboardService.php"
        . PHP_EOL;

    echo "[UPDATED] admin/index.php"
        . PHP_EOL;

    echo "[UPDATED] assets/js/admin/dashboard.js"
        . PHP_EOL;

    echo PHP_EOL;

    echo "Backup location:" . PHP_EOL;

    echo $backupDirectory . PHP_EOL;

    echo PHP_EOL;

    echo "Dashboard analytics source: LIVE DATABASE"
        . PHP_EOL;

    echo "Original dashboard design preserved."
        . PHP_EOL;

    echo "No database structure changes were made."
        . PHP_EOL;

    echo PHP_EOL;

    echo "Open the Admin Dashboard and refresh."
        . PHP_EOL;

    echo PHP_EOL;

} catch (Throwable $exception) {

    echo PHP_EOL;

    echo "[ERROR] "
        . $exception->getMessage()
        . PHP_EOL;

    if ($touchedFiles) {

        echo "[INFO] Rolling back changes..."
            . PHP_EOL;

        $rollbackSuccessful = true;

        foreach (
            array_reverse($touchedFiles)
            as $path
        ) {

            try {

                if (
                    array_key_exists(
                        $path,
                        $originalFiles
                    )
                ) {

                    wfDashboardWrite(
                        $path,
                        $originalFiles[$path]
                    );

                } elseif (file_exists($path)) {

                    if (!unlink($path)) {

                        throw new RuntimeException(
                            'Unable to remove: '
                            . $path
                        );
                    }
                }

            } catch (Throwable $rollbackError) {

                $rollbackSuccessful = false;

                echo "[ERROR] "
                    . $rollbackError->getMessage()
                    . PHP_EOL;
            }
        }

        echo $rollbackSuccessful

            ? "[OK] Original project files restored."
                . PHP_EOL

            : "[WARNING] Rollback incomplete. "
                . "Check the backup directory."
                . PHP_EOL;

    } else {

        echo "No project files changed."
            . PHP_EOL;
    }

    if ($backupDirectory !== null) {

        echo "Backup directory: "
            . $backupDirectory
            . PHP_EOL;
    }

    exit(1);
}