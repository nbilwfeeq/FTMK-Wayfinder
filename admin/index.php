<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

require_once __DIR__
    . '/services/LiveDashboardService.php';

$adminPageTitle = at('dashboard');

// ==========================================
// DASHBOARD TRANSLATIONS
// ==========================================

$dashboardTranslations = [

    'en' => [

        'search_activity' => 'Search Activity',
        'search_activity_desc' =>
            'Daily search activity within the selected period.',

        'success_rate' => 'Route Generation Success Rate',
        'successful' => 'Generated',
        'failed' => 'Unavailable',

        'top_facilities' => 'Most Searched Facilities',
        'top_facilities_desc' =>
            'Top five facilities based on recorded searches linked to facilities.',

        'peak_hours' => 'Peak Search Hours',
        'peak_hours_desc' =>
            'Search activity by hour of the day.',

        'demo_data' => 'Demo Data',
        'live_data' => 'Live Database',

        'last_7_days' => 'Last 7 Days',
        'last_30_days' => 'Last 30 Days',
        'last_90_days' => 'Last 90 Days',

        'searches' => 'Searches',
        'facility' => 'Facility',
        'rank' => 'Rank',

        'recent_activity' => 'Recent Admin Activity',
        'no_activity' => 'No administrative activity recorded.',
        'no_data' => 'No records available.',

        'action' => 'Action',
        'module' => 'Module',
        'date' => 'Date & Time',

        'keyword_search' => 'Keyword Searches',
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

        'live_notice' =>
            'This dashboard uses live database records. Activity statistics reflect the selected period, while facility and user totals are current database totals. Only recorded Wayfinder activities are included.',

        'chart_error' =>
            'Chart.js could not be loaded.',

        'activity_unavailable' =>
            'Activity logs are unavailable.',

        'apply' => 'Apply'

    ],

    'ms' => [

        'search_activity' => 'Aktiviti Carian',
        'search_activity_desc' =>
            'Aktiviti carian harian dalam tempoh yang dipilih.',

        'success_rate' => 'Kadar Kejayaan Penjanaan Laluan',
        'successful' => 'Dijana',
        'failed' => 'Tidak Tersedia',

        'top_facilities' => 'Fasiliti Paling Dicari',
        'top_facilities_desc' =>
            'Lima fasiliti teratas berdasarkan rekod carian yang dikaitkan dengan fasiliti.',

        'peak_hours' => 'Waktu Puncak Carian',
        'peak_hours_desc' =>
            'Aktiviti carian mengikut jam.',

        'demo_data' => 'Data Demonstrasi',
        'live_data' => 'Pangkalan Data Sebenar',

        'last_7_days' => '7 Hari Terakhir',
        'last_30_days' => '30 Hari Terakhir',
        'last_90_days' => '90 Hari Terakhir',

        'searches' => 'Carian',
        'facility' => 'Fasiliti',
        'rank' => 'Kedudukan',

        'recent_activity' => 'Aktiviti Pentadbir Terkini',
        'no_activity' => 'Tiada aktiviti pentadbiran direkodkan.',
        'no_data' => 'Tiada rekod tersedia.',

        'action' => 'Tindakan',
        'module' => 'Modul',
        'date' => 'Tarikh & Masa',

        'keyword_search' => 'Carian Kata Kunci',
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

        'live_notice' =>
            'Papan pemuka ini menggunakan rekod pangkalan data sebenar. Statistik aktiviti mengikut tempoh pilihan, manakala jumlah fasiliti dan pengguna menunjukkan jumlah semasa. Hanya aktiviti Wayfinder yang direkodkan diambil kira.',

        'chart_error' =>
            'Chart.js tidak dapat dimuatkan.',

        'activity_unavailable' =>
            'Log aktiviti tidak tersedia.',

        'apply' => 'Terapkan'

    ]

];

function dt(string $key): string
{
    global $dashboardTranslations, $language;

    return $dashboardTranslations[$language][$key]
        ?? $dashboardTranslations['en'][$key]
        ?? $key;
}

// Translate known audit labels for display only; preserve unknown stored values.
function dashboardAuditLabel(string $value): string
{
    global $language;
    if ($language !== 'ms') return $value;
    $labels = [
        'create' => 'Tambah', 'created' => 'Ditambah',
        'update' => 'Kemas kini', 'updated' => 'Dikemas kini',
        'edit' => 'Sunting', 'delete' => 'Padam',
        'login' => 'Log masuk', 'logout' => 'Log keluar',
        'activate' => 'Aktifkan', 'deactivate' => 'Nyahaktifkan',
        'facility' => 'Fasiliti', 'facilities' => 'Fasiliti',
        'user' => 'Pengguna', 'users' => 'Pengguna',
        'profile' => 'Profil', 'settings' => 'Tetapan',
        'navigation' => 'Navigasi', 'dashboard' => 'Papan Pemuka',
        'reports' => 'Laporan', 'analytics' => 'Analitik Data',
    ];
    return $labels[strtolower(trim($value))] ?? $value;
}

// ==========================================
// DATE RANGE FILTER
// ==========================================

$period = filter_input(
    INPUT_GET,
    'period',
    FILTER_VALIDATE_INT
);

if (!in_array($period, [7, 30, 90], true)) {
    $period = 30;
}

// ==========================================
// REAL DATABASE STATISTICS
// ==========================================

$totalFacilities = (int) $pdo->query(
    "SELECT COUNT(*) FROM facilities"
)->fetchColumn();

$totalFloors = (int) $pdo->query(
    "SELECT COUNT(*) FROM floors"
)->fetchColumn();

$totalUsers = (int) $pdo->query(
    "SELECT COUNT(*) FROM users"
)->fetchColumn();

// ==========================================
// FACILITY DISTRIBUTION
// ==========================================

$floorDistribution = $pdo->query(
    "
    SELECT
        fl.floor_id,
        fl.floor_no,
        COUNT(f.facility_id) AS total

    FROM floors fl

    LEFT JOIN facilities f
        ON fl.floor_id = f.floor_id

    GROUP BY
        fl.floor_id,
        fl.floor_no

    ORDER BY fl.floor_no ASC
    "
)->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// FACILITY CATEGORIES
// ==========================================

$facilityCategories = $pdo->query(
    "
    SELECT
        facility_type,
        COUNT(*) AS total

    FROM facilities

    GROUP BY facility_type

    ORDER BY total DESC, facility_type ASC
    "
)->fetchAll(PDO::FETCH_ASSOC);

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

// ==========================================
// RECENT ADMIN ACTIVITY
// ==========================================

$recentActivities = [];

$activityUnavailable = false;

try {

    $recentActivities = $pdo->query(
        "
        SELECT
            action,
            module,
            description,
            created_at

        FROM admin_activity_logs

        ORDER BY created_at DESC, log_id DESC

        LIMIT 5
        "
    )->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $exception) {

    $activityUnavailable = true;

    error_log($exception->getMessage());
}

// ==========================================
// STATISTIC CARDS
// ==========================================

$statistics = [

    [
        'label' => at('total_facilities'),
        'value' => number_format($totalFacilities),
        'icon' => 'building-2',
        'source' => 'live'
    ],

    [
        'label' => at('total_floors'),
        'value' => number_format($totalFloors),
        'icon' => 'layers',
        'source' => 'live'
    ],

    [
        'label' => at('total_users'),
        'value' => number_format($totalUsers),
        'icon' => 'users-round',
        'source' => 'live'
    ],

    [
        'label' => dt('recorded_searches'),
        'value' => number_format($activity['total_searches']),
        'icon' => 'search',
        'source' => 'live'
    ]

];

// ==========================================
// JAVASCRIPT CHART DATA
// ==========================================

$dashboardData = [

    'routeSummary' => $routeSummary,

    'dailyTrend' => $dailyTrend,

    'hourlyTrend' => $hourlyTrend,

    'floorDistribution' => [

        'labels' => array_map(

            static fn(array $floor): string =>

                at('level') . ' ' .
                $floor['floor_no'],

            $floorDistribution
        ),

        'values' => array_map(

            static fn(array $floor): int =>

                (int) $floor['total'],

            $floorDistribution
        )

    ],

    'facilityCategories' => [

        'labels' => array_map(

            static fn(array $category): string =>

                at(
                    'type_' .
                    $category['facility_type']
                ),

            $facilityCategories
        ),

        'values' => array_map(

            static fn(array $category): int =>

                (int) $category['total'],

            $facilityCategories
        )

    ],

    'labels' => [

        'searches' => dt('searches'),

        'facilities' => at('facilities'),

        'successful' => dt('successful'),

        'failed' => dt('failed'),

        'chartError' => dt('chart_error')

    ]

];

require __DIR__ . '/includes/header.php';

?>

<!-- ======================================
     DASHBOARD HEADING
======================================= -->

<section class="admin-dashboard-heading">

    <div>

        <p class="admin-eyebrow">

            <?= e(APP_NAME) ?> · <?= e(at('workspace')) ?>

        </p>

        <h1 class="admin-page-title">

            <?= e(at('dashboard_title')) ?>

        </h1>

        <p class="admin-page-description">

            <?= e(at('dashboard_description')) ?>

        </p>

    </div>

    <form
        method="GET"
        action="<?= e(adminUrl('index.php')) ?>"
        class="admin-dashboard-filter"
    >

        <input
            type="hidden"
            name="lang"
            value="<?= e($language) ?>"
        >

        <i data-lucide="calendar-days"></i>

        <select
            id="dashboard-period"
            name="period"
            class="admin-select"
            aria-label="<?= e(dt('date')) ?>"
        >

            <?php foreach ([7, 30, 90] as $days): ?>

                <option
                    value="<?= $days ?>"
                    <?= $period === $days
                        ? 'selected'
                        : '' ?>
                >

                    <?= e(dt(
                        'last_' . $days . '_days'
                    )) ?>

                </option>

            <?php endforeach; ?>

        </select>

        <noscript>

            <button
                type="submit"
                class="admin-select"
            >
                <?= e(dt('apply')) ?>
            </button>

        </noscript>

    </form>

</section>

<!-- Live data notice -->

<div class="admin-dev-notice">

    <i data-lucide="database"></i>

    <span>

        <?= e(dt('live_notice')) ?>

    </span>

</div>

<!-- ======================================
     KPI CARDS
======================================= -->

<section
    class="admin-dashboard-kpis grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4"
>

    <?php foreach ($statistics as $stat): ?>

        <article class="admin-card">

            <div
                class="flex items-center justify-between gap-2"
            >

                <div class="admin-stat-icon">

                    <i data-lucide="<?=
                        e($stat['icon'])
                    ?>"></i>

                </div>

                <span class="admin-data-badge <?=
                    e($stat['source'])
                ?>">

                    <?= e(dt(
                        $stat['source'] . '_data'
                    )) ?>

                </span>

            </div>

            <p class="admin-muted mt-4 text-sm">

                <?= e($stat['label']) ?>

            </p>

            <h2 class="admin-stat-value">

                <?= e($stat['value']) ?>

            </h2>

        </article>

    <?php endforeach; ?>

</section>

<!-- ======================================
     SEARCH ACTIVITY & ROUTE SUCCESS RATE
======================================= -->

<section
    class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3"
>

    <article class="admin-card xl:col-span-2">

        <div class="admin-card-header">

            <div>

                <h2 class="admin-card-title">

                    <?= e(dt('search_activity')) ?>

                </h2>

                <p class="admin-card-description">

                    <?= e(dt(
                        'search_activity_desc'
                    )) ?>

                </p>

            </div>

            <span class="admin-data-badge live">

                <?= e(dt('live_data')) ?>

            </span>

        </div>

        <div class="admin-chart-container">

            <canvas
                id="searchActivityChart"
                role="img"
                aria-label="<?= e(dt('search_activity')) ?>"
            ></canvas>

        </div>

    </article>

    <article class="admin-card">

        <div class="admin-card-header">

            <h2 class="admin-card-title">

                <?= e(dt('success_rate')) ?>

            </h2>

            <span class="admin-data-badge live">

                <?= e(dt('live_data')) ?>

            </span>

        </div>

        <div class="admin-doughnut-wrapper">

            <canvas
                id="searchSuccessChart"
                role="img"
                aria-label="<?= e(dt('success_rate')) ?>"
            ></canvas>

            <div class="admin-doughnut-center">

                <strong>

                    <?= $routeSummary['success_rate'] === null
                        ? '—'
                        : number_format(
                            $routeSummary['success_rate'],
                            1
                        ) . '%'
                    ?>

                </strong>

                <span>

                    <?= e(dt(
                        $routeSummary['success_rate'] === null
                            ? 'no_route_data'
                            : 'successful'
                    )) ?>

                </span>

            </div>

        </div>

        <div class="admin-chart-legend">

            <div class="admin-legend-item">

                <span
                    class="admin-legend-dot success"
                ></span>

                <?= e(dt('successful')) ?>

                <strong>

                    <?= number_format(
                        $routeSummary['successful']
                    ) ?>

                </strong>

            </div>

            <div class="admin-legend-item">

                <span
                    class="admin-legend-dot failed"
                ></span>

                <?= e(dt('failed')) ?>

                <strong>

                    <?= number_format(
                        $routeSummary['failed']
                    ) ?>

                </strong>

            </div>

        </div>

    </article>

</section>

<!-- ======================================
     TOP FACILITIES & PEAK HOURS
======================================= -->

<section
    class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-2"
>

    <article class="admin-card">

        <div class="admin-card-header">

            <div>

                <h2 class="admin-card-title">

                    <?= e(dt('top_facilities')) ?>

                </h2>

                <p class="admin-card-description">

                    <?= e(dt(
                        'top_facilities_desc'
                    )) ?>

                </p>

            </div>

            <span class="admin-data-badge live">

                <?= e(dt('live_data')) ?>

            </span>

        </div>

        <?php if (empty($topFacilities)): ?>

            <div class="admin-empty-state">

                <?= e(dt('no_data')) ?>

            </div>

        <?php else: ?>

            <div class="space-y-5">

                <?php

                $highest = max(
                    1,
                    $topFacilities[0]['total']
                );

                ?>

                <?php foreach (
                    $topFacilities as $index => $facility
                ): ?>

                    <div>

                        <div
                            class="mb-2 flex items-center gap-3"
                        >

                            <span class="admin-rank">

                                <?= $index + 1 ?>

                            </span>

                            <span
                                class="flex-1 text-sm font-medium"
                            >

                                <?= e($facility['name']) ?>

                            </span>

                            <strong class="text-sm">

                                <?= number_format(
                                    $facility['total']
                                ) ?>

                            </strong>

                        </div>

                        <div class="admin-progress-track">

                            <div
                                class="admin-progress-value"
                                style="width: <?=
                                    number_format(
                                        $facility['total']
                                        / $highest * 100,
                                        2,
                                        '.',
                                        ''
                                    )
                                ?>%"
                            ></div>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </article>

    <article class="admin-card">

        <div class="admin-card-header">

            <div>

                <h2 class="admin-card-title">

                    <?= e(dt('peak_hours')) ?>

                </h2>

                <p class="admin-card-description">

                    <?= e(dt('peak_hours_desc')) ?>

                </p>

            </div>

            <span class="admin-data-badge live">

                <?= e(dt('live_data')) ?>

            </span>

        </div>

        <div class="admin-chart-container">

            <canvas
                id="peakHoursChart"
                role="img"
                aria-label="<?= e(dt('peak_hours')) ?>"
            ></canvas>

        </div>

    </article>

</section>

<!-- ======================================
     REAL FACILITY ANALYTICS
======================================= -->

<section
    class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-2"
>

    <article class="admin-card">

        <div class="admin-card-header">

            <h2 class="admin-card-title">

                <?= e(at('facility_distribution')) ?>

            </h2>

            <span class="admin-data-badge live">

                <?= e(dt('live_data')) ?>

            </span>

        </div>

        <div class="admin-chart-container">

            <canvas
                id="facilityDistributionChart"
                role="img"
                aria-label="<?= e(at('facility_distribution')) ?>"
            ></canvas>

        </div>

    </article>

    <article class="admin-card">

        <div class="admin-card-header">

            <h2 class="admin-card-title">

                <?= e(at('facility_categories')) ?>

            </h2>

            <span class="admin-data-badge live">

                <?= e(dt('live_data')) ?>

            </span>

        </div>

        <div class="admin-chart-container">

            <canvas
                id="facilityCategoriesChart"
                role="img"
                aria-label="<?= e(at('facility_categories')) ?>"
            ></canvas>

        </div>

    </article>

</section>

<!-- ======================================
     SEARCH METHODS
======================================= -->

<section
    class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3"
>

    <?php

    $methodCards = [

        [
            'label' => dt('keyword_search'),
            'icon' => 'search',
            'value' => $searchMethods['keyword']
        ],

        [
            'label' => dt('filter_search'),
            'icon' => 'list-filter',
            'value' => $searchMethods['filter']
        ],

        [
            'label' => dt('selection_search'),
            'icon' => 'mouse-pointer-click',
            'value' => $searchMethods['selection']
        ]

    ];

    ?>

    <?php foreach ($methodCards as $method): ?>

        <article class="admin-card">

            <div
                class="flex items-center justify-between gap-3"
            >

                <div class="admin-stat-icon">

                    <i data-lucide="<?=
                        e($method['icon'])
                    ?>"></i>

                </div>

                <span class="admin-data-badge live">

                    <?= e(dt('live_data')) ?>

                </span>

            </div>

            <p class="admin-muted mt-4 text-sm">

                <?= e($method['label']) ?>

            </p>

            <h2 class="admin-stat-value">

                <?= number_format($method['value']) ?>

            </h2>

        </article>

    <?php endforeach; ?>

</section>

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

<!-- ======================================
     RECENT ADMIN ACTIVITY
======================================= -->

<section class="mt-6">

    <article class="admin-card">

        <div class="admin-card-header">

            <h2 class="admin-card-title">

                <?= e(dt('recent_activity')) ?>

            </h2>

            <span class="admin-data-badge live">

                <?= e(dt('live_data')) ?>

            </span>

        </div>

        <?php if ($activityUnavailable): ?>

            <div class="admin-empty-state">

                <i data-lucide="alert-circle"></i>

                <?= e(dt('activity_unavailable')) ?>

            </div>

        <?php elseif (empty($recentActivities)): ?>

            <div class="admin-empty-state">

                <i data-lucide="history"></i>

                <?= e(dt('no_activity')) ?>

            </div>

        <?php else: ?>

            <div class="admin-table-wrapper">

                <table class="admin-table">

                    <thead>

                        <tr>

                            <th><?= e(dt('action')) ?></th>

                            <th><?= e(dt('module')) ?></th>

                            <th><?= e(dt('date')) ?></th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach (
                            $recentActivities as $activity
                        ): ?>

                            <tr>

                                <td>

                                    <?= e(dashboardAuditLabel((string) $activity['action'])) ?>

                                </td>

                                <td>

                                    <?= e(dashboardAuditLabel((string) $activity['module'])) ?>

                                </td>

                                <td>

                                    <?= e($activity['created_at']) ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </article>

</section>

<!-- ======================================
     CHART.JS INTEGRATION
======================================= -->

<script
    src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"
    defer
></script>

<script>

    window.FCNFLS_DASHBOARD = <?= json_encode(

        $dashboardData,

        JSON_HEX_TAG
        | JSON_HEX_AMP
        | JSON_HEX_APOS
        | JSON_HEX_QUOT
        | JSON_INVALID_UTF8_SUBSTITUTE
        | JSON_THROW_ON_ERROR

    ) ?>;

</script>

<script
    src="<?= e(adminAsset('js/admin/dashboard.js')) ?>"
    defer
></script>

<?php require __DIR__ . '/includes/footer.php'; ?>