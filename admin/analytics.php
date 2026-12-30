<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

require_once __DIR__
    . '/services/LiveAnalyticsExplorer.php';

$explorer = new LiveAnalyticsExplorer($pdo, $language);

$adminPageTitle = at('analytics');

$courses = require __DIR__
    . '/../config/courses.php';

// ==========================================
// TRANSLATIONS
// ==========================================

$analyticsTranslations = [

    'facility_directory_source' => [
        'Facilities',
        'Fasiliti'
    ],


    // Live analytics datasets

    'route' => [
        'Navigation Activity',
        'Aktiviti Navigasi'
    ],

    'recognition' => [
        'Image Recognition',
        'Pengecaman Imej'
    ],

    'engagement' => [
        'Student Engagement',
        'Penglibatan Pelajar'
    ],

    // Grouping options

    'source' => [
        'Activity Source',
        'Sumber Aktiviti'
    ],

    'audience' => [
        'User Type',
        'Jenis Pengguna'
    ],

    'event_type' => [
        'Activity Type',
        'Jenis Aktiviti'
    ],

    'route_preference' => [
        'Route Preference',
        'Pilihan Laluan'
    ],

    'location_method' => [
        'Recognition Method',
        'Kaedah Pengecaman'
    ],

    'outcome' => [
        'Outcome',
        'Hasil'
    ],

    // Activity sources

    'homepage' => [
        'Homepage',
        'Halaman Utama'
    ],

    'campus_map' => [
        'Campus Map',
        'Peta Kampus'
    ],

    // User types

    'guest' => [
        'Guest',
        'Tetamu'
    ],

    // Search labels

    'selection' => [
        'Facility Selection',
        'Pemilihan Fasiliti'
    ],

    'facility_linked' => [
        'Facility Linked',
        'Fasiliti Dipautkan'
    ],

    'no_facility_link' => [
        'No Facility Link Recorded',
        'Tiada Pautan Fasiliti Direkodkan'
    ],

    'unlinked' => [
        'No Linked Facility',
        'Tiada Fasiliti Dipautkan'
    ],

    'no_keyword' => [
        'No Keyword Recorded',
        'Tiada Kata Kunci Direkodkan'
    ],

    // Route preferences

    'shortest' => [
        'Shortest Route',
        'Laluan Terpendek'
    ],

    'lift' => [
        'Lift',
        'Lif'
    ],

    'stairs' => [
        'Stairs',
        'Tangga'
    ],

    // Route outcomes

    'generated' => [
        'Route Generated',
        'Laluan Dijana'
    ],

    'unavailable' => [
        'Route Unavailable',
        'Laluan Tidak Tersedia'
    ],

    // Recognition methods

    'image_upload' => [
        'Image Upload',
        'Muat Naik Imej'
    ],

    'camera' => [
        'Camera Capture',
        'Tangkapan Kamera'
    ],

    // Recognition outcomes

    'matched' => [
        'Unique Location Candidate',
        'Calon Lokasi Tunggal'
    ],

    'ambiguous' => [
        'Needs Confirmation',
        'Memerlukan Pengesahan'
    ],

    'not_found' => [
        'Location Not Found',
        'Lokasi Tidak Dijumpai'
    ],

    'error' => [
        'Processing Error',
        'Ralat Pemprosesan'
    ],

    // Live dataset notices

    'live_search_notice' => [
        'Search activity is retrieved from recorded system events. Searches without linked facilities are not necessarily unsuccessful.',
        'Aktiviti carian diperoleh daripada rekod sistem sebenar. Carian tanpa pautan fasiliti tidak semestinya gagal.'
    ],

    'live_route_notice' => [
        'Navigation analysis uses recorded route requests. A generated route does not confirm arrival at the destination.',
        'Analisis navigasi menggunakan permintaan laluan yang direkodkan. Laluan yang dijana tidak mengesahkan ketibaan di destinasi.'
    ],

    'live_recognition_notice' => [
        'Recognition analysis uses recorded image recognition outcomes. A unique match is not verification of real-world accuracy.',
        'Analisis pengecaman menggunakan hasil pengecaman imej yang direkodkan. Padanan tunggal bukan pengesahan ketepatan sebenar.'
    ],

    'live_engagement_notice' => [
        'Engagement measures recorded activities from students and guests, not unique individuals.',
        'Penglibatan mengukur aktiviti pelajar dan tetamu yang direkodkan, bukan jumlah individu unik.'
    ],

    'compare_demo' => [
        'Compare Periods (Demo)',
        'Bandingkan Tempoh (Demo)'
    ],

    'compare_periods' => [
        'Compare Periods',
        'Bandingkan Tempoh'
    ],


    'title' => [
        'Data Analytics',
        'Analitik Data'
    ],

    'description' => [
        'Explore, manipulate and visualise campus data.',
        'Teroka, manipulasi dan visualisasikan data kampus.'
    ],

    'configuration' => [
        'Analytics Configuration',
        'Konfigurasi Analitik'
    ],

    'dataset' => ['Dataset', 'Set Data'],

    'search' => [
        'Search Activity',
        'Aktiviti Carian'
    ],

    'facilities' => [
        'Facility Distribution',
        'Taburan Fasiliti'
    ],

    'students' => [
        'Student Distribution',
        'Taburan Pelajar'
    ],

    'registrations' => [
        'User Registration',
        'Pendaftaran Pengguna'
    ],

    'start' => ['Start Date', 'Tarikh Mula'],
    'end' => ['End Date', 'Tarikh Akhir'],
    'group' => ['Group By', 'Kumpul Mengikut'],
    'floor' => ['Floor', 'Aras'],
    'category' => ['Category', 'Kategori'],
    'block' => ['Block', 'Blok'],
    'facility' => ['Facility', 'Fasiliti'],
    'course' => ['Course', 'Program Pengajian'],
    'date' => ['Date', 'Tarikh'],
    'hour' => ['Hour', 'Jam'],
    'role' => ['Role', 'Peranan'],
    'status' => ['Account Status', 'Status Akaun'],
    'result' => ['Recorded Facility Link', 'Pautan Fasiliti Direkodkan'],

    'search_type' => [
        'Search Type',
        'Jenis Carian'
    ],

    'all_floors' => ['All Floors', 'Semua Aras'],

    'all_categories' => [
        'All Categories',
        'Semua Kategori'
    ],

    'all_facilities' => [
        'All Facilities',
        'Semua Fasiliti'
    ],

    'all_courses' => [
        'All Courses',
        'Semua Program'
    ],

    'chart' => ['Chart Type', 'Jenis Carta'],
    'bar' => ['Bar Chart', 'Carta Bar'],
    'line' => ['Line Chart', 'Carta Garisan'],
    'doughnut' => ['Doughnut Chart', 'Carta Donat'],

    'sort' => ['Sort By', 'Susun Mengikut'],
    'asc' => ['Lowest First', 'Terendah Dahulu'],
    'desc' => ['Highest First', 'Tertinggi Dahulu'],
    'label' => ['Label Order', 'Susunan Label'],
    'limit' => ['Display Limit', 'Had Paparan'],
    'all' => ['All Records', 'Semua Rekod'],

    'generate' => [
        'Generate Analysis',
        'Jana Analisis'
    ],

    'reset' => ['Reset', 'Tetapkan Semula'],

    'total' => [
        'Total Records',
        'Jumlah Rekod'
    ],

    'groups' => [
        'Data Groups',
        'Kumpulan Data'
    ],

    'displayed' => [
        'Displayed Records',
        'Rekod Dipaparkan'
    ],

    'visualization' => [
        'Data Visualization',
        'Visualisasi Data'
    ],

    'results' => [
        'Analysis Results',
        'Hasil Analisis'
    ],

    'value' => ['Total', 'Jumlah'],
    'percentage' => ['Percentage', 'Peratusan'],
    'export' => ['Export CSV', 'Eksport CSV'],

    'live' => ['Live Database', 'Data Sebenar'],
    'demo' => ['Demo Data', 'Data Simulasi'],

    'demo_notice' => [
        'Search records are simulated for development. No search logs are modified.',
        'Rekod carian disimulasikan untuk pembangunan. Tiada log carian diubah.'
    ],

    'snapshot_notice' => [
        'This dataset represents current database records. Date filters do not apply.',
        'Set data ini mewakili rekod pangkalan data semasa. Penapis tarikh tidak digunakan.'
    ],

    'registration_notice' => [
        'Registration analysis uses the recorded account creation date.',
        'Analisis pendaftaran menggunakan tarikh penciptaan akaun yang direkodkan.'
    ],

    'no_records' => [
        'No records match the selected configuration.',
        'Tiada rekod sepadan dengan konfigurasi dipilih.'
    ],

    'invalid_date' => [
        'Invalid date format.',
        'Format tarikh tidak sah.'
    ],

    'invalid_range' => [
        'Start date must not exceed end date.',
        'Tarikh mula tidak boleh melebihi tarikh akhir.'
    ],

    'future_date' => [
        'Future dates are not allowed.',
        'Tarikh masa hadapan tidak dibenarkan.'
    ],

    'range_too_long' => [
        'Select a date range of no more than 366 days.',
        'Pilih julat tarikh tidak melebihi 366 hari.'
    ],

    'successful' => ['Successful', 'Berjaya'],

    'unsuccessful' => [
        'Unsuccessful',
        'Tidak Berjaya'
    ],

    'unmatched' => [
        'No Matched Facility',
        'Tiada Fasiliti Sepadan'
    ],

    'keyword' => ['Keyword', 'Kata Kunci'],
    'filter' => ['Filter', 'Penapis'],
    'active' => ['Active', 'Aktif'],
    'inactive' => ['Inactive', 'Tidak Aktif'],
    'student' => ['Student', 'Pelajar'],
    'admin' => ['Administrator', 'Pentadbir'],
    'unknown' => ['Unknown', 'Tidak Diketahui'],

    'percentage_note' => [
        'Percentages are calculated against all matching records before applying the display limit.',
        'Peratusan dikira berdasarkan semua rekod sepadan sebelum had paparan digunakan.'
    ]
];

function ax(string $key): string
{
    global $analyticsTranslations, $language;

    return $analyticsTranslations[$key][
        $language === 'ms' ? 1 : 0
    ] ?? $key;
}

// ==========================================
// PROCESS REQUEST
// ==========================================

$error = null;

try {

    $filters = $explorer->normalize($_GET);

} catch (InvalidArgumentException $exception) {

    $error = $exception->getMessage();

    $filters = $explorer->normalize([]);
}

$result = $explorer->analyze($filters);

$floors = $explorer->getFloors();

$facilities = $explorer->getFacilities();

$categories = [
    'lecture',
    'lab',
    'research_lab',
    'studio',
    'meeting',
    'common_area',
    'recreation',
    'toilet',
    'surau',
    'other'
];

// ==========================================
// LOCALIZE RESULT LABELS
// ==========================================

function analyticsLabel(
    string $label,
    string $group
): string {

    if (
        $group === 'source'
        && $label === 'facilities'
    ) {

        return ax('facility_directory_source');
    }

    // Keyword values are separated from
    // system-generated labels.

    if ($group === 'keyword') {

        if ($label === 'no_keyword') {
            return ax('no_keyword');
        }

        if (str_starts_with($label, 'keyword:')) {
            return substr($label, 8);
        }

        return $label;
    }

    if (in_array(
        $label,
        ['unmatched', 'unknown', 'unlinked'],
        true
    )) {

        return ax($label);
    }

    if (
        $group === 'course'
        && $label === 'guest'
    ) {

        return ax('guest');
    }

    if ($group === 'floor') {
        return at('level') . ' ' . $label;
    }

    if ($group === 'category') {
        return at('type_' . $label);
    }

    if (in_array(
        $group,
        [
            'status',
            'role',
            'search_type',
            'result',
            'source',
            'audience',
            'event_type',
            'route_preference',
            'location_method',
            'outcome'
        ],
        true
    )) {
        return ax($label);
    }

    return $label;
}

function analyticsExportLabel(
    string $label,
    string $format
): string {

    if (!in_array(
        $format,
        ['csv', 'xlsx'],
        true
    )) {

        return $label;
    }

    // Search keywords are user-controlled data.
    // Prevent spreadsheet formula interpretation.

    if (preg_match(
        '/^[\p{Z}\x00-\x20]*[=+\-@＝＋－＠]|^[\t\r\n]/u',
        $label
    ) === 1) {

        return "'" . $label;
    }

    return $label;
}

$chartRows = array_map(

    static function (array $row) use ($filters): array {

        return [
            'label' => analyticsLabel(
                $row['label'],
                $filters['group']
            ),

            'value' => $row['value'],

            'percentage' => $row['percentage']
        ];
    },

    $result['rows']
);

// ==========================================
// ADVANCED EXPORT
// ==========================================

$exportFormat = $_GET['export'] ?? '';

if ($exportFormat !== '') {

    if (
        !is_string($exportFormat) ||
        !in_array($exportFormat, ['csv', 'xlsx', 'pdf'], true) ||
        $error !== null
    ) {
        http_response_code(400);
        exit(($language === 'ms' ? 'Konfigurasi analitik tidak sah.' : 'Invalid analytics configuration.'));
    }

    require_once __DIR__
        . '/services/ReportExportService.php';

    $metadata = [
        ($language === 'ms' ? 'Set Data' : 'Dataset') => ax($filters['dataset']),
        ($language === 'ms' ? 'Sumber Data' : 'Data Source') => $result['source'] === 'demo'
            ? ($language === 'ms' ? 'DEMO - Data Simulasi' : 'DEMO - Simulated Data')
            : ($language === 'ms' ? 'Pangkalan Data Sebenar' : 'Live Database'),
        ($language === 'ms' ? 'Kumpul Mengikut' : 'Group By') => ax($filters['group']),
        ($language === 'ms' ? 'Kumpulan Dipaparkan' : 'Displayed Groups') => count($chartRows)
    ];

    $headers = [
        ($language === 'ms' ? 'Set Data' : 'Dataset'),
        ($language === 'ms' ? 'Sumber' : 'Source'),
        ($language === 'ms' ? 'Kumpulan' : 'Group'),
        ($language === 'ms' ? 'Jumlah' : 'Total'),
        ($language === 'ms' ? 'Peratusan (%)' : 'Percentage (%)')
    ];

    $rows = [];

    foreach ($chartRows as $row) {

        $rows[] = [
            ax($filters['dataset']),
            $result['source'] === 'demo'
                ? 'DEMO'
                : 'LIVE',
            analyticsExportLabel(
                $row['label'],
                $exportFormat
            ),
            (int) $row['value'],
            (float) $row['percentage']
        ];
    }

    $filename = 'ftmk-wayfinder-analytics-'
        . $filters['dataset']
        . '-'
        . date('Y-m-d');

    ReportExportService::download(
        $exportFormat,
        $filename,
        ($language === 'ms' ? 'Laporan Analitik Data ' . APP_NAME : APP_NAME . ' Data Analytics Report'),
        $metadata,
        $headers,
        $rows
    );
}

// ==========================================
// EXPORT URLS
// ==========================================

$exportParams = array_merge(
    $filters,
    [
        'lang' => $language,
        'export' => 'csv'
    ]
);

$exportUrl = adminUrl('analytics.php')
    . '?' . http_build_query($exportParams);

$exportExcelUrl = adminUrl('analytics.php')
    . '?' . http_build_query(array_merge(
        $exportParams,
        ['export' => 'xlsx']
    ));

$exportPdfUrl = adminUrl('analytics.php')
    . '?' . http_build_query(array_merge(
        $exportParams,
        ['export' => 'pdf']
    ));

require __DIR__ . '/includes/header.php';

?>

<!-- ======================================
     PAGE HEADING
======================================= -->

<section class="admin-dashboard-heading">

    <div>

        <p class="admin-eyebrow">
            <?= e(APP_NAME) ?> · <?= e(at('insights')) ?>
        </p>

        <h1 class="admin-page-title">
            <?= e(ax('title')) ?>
        </h1>

        <p class="admin-page-description">
            <?= e(ax('description')) ?>
        </p>

    </div>

    <?php if ($error === null): ?>

    <details class="analytics-export-dropdown">

        <summary class="admin-btn admin-btn-primary">

            <i data-lucide="download"></i>

            <?= $language === 'ms'
                ? 'Eksport Data'
                : 'Export Data' ?>

            <i data-lucide="chevron-down"></i>

        </summary>

        <div class="analytics-export-menu">

            <!-- EXCEL EXPORT -->

            <a
                href="<?= e($exportExcelUrl) ?>"
                class="analytics-export-item"
            >

                <div class="analytics-export-icon excel">
                    <i data-lucide="file-spreadsheet"></i>
                </div>

                <div class="analytics-export-info">

                    <span>
                        <?= $language === 'ms'
                            ? 'Eksport Excel'
                            : 'Export Excel' ?>
                    </span>

                    <small>Microsoft Excel (.xlsx)</small>

                </div>

            </a>

            <!-- PDF EXPORT -->

            <a
                href="<?= e($exportPdfUrl) ?>"
                class="analytics-export-item"
            >

                <div class="analytics-export-icon pdf">
                    <i data-lucide="file-text"></i>
                </div>

                <div class="analytics-export-info">

                    <span>
                        <?= $language === 'ms'
                            ? 'Eksport PDF'
                            : 'Export PDF' ?>
                    </span>

                    <small><?= $language === 'ms' ? 'Dokumen PDF (.pdf)' : 'PDF Document (.pdf)' ?></small>

                </div>

            </a>

            <!-- CSV EXPORT -->

            <a
                href="<?= e($exportUrl) ?>"
                class="analytics-export-item"
            >

                <div class="analytics-export-icon csv">
                    <i data-lucide="file-text"></i>
                </div>

                <div class="analytics-export-info">

                    <span>
                        <?= $language === 'ms'
                            ? 'Eksport CSV'
                            : 'Export CSV' ?>
                    </span>

                    <small><?= $language === 'ms' ? 'Fail CSV (.csv)' : 'CSV File (.csv)' ?></small>

                </div>

            </a>

        </div>

    </details>

<?php endif; ?>

</section>

<?php if ($error !== null): ?>

    <div class="admin-alert error">
        <?= e(ax($error)) ?>
    </div>

<?php endif; ?>

<div class="admin-dev-notice">

    <i data-lucide="info"></i>

    <?= e(ax(match ($filters['dataset']) {

        'search' => 'live_search_notice',

        'route' => 'live_route_notice',

        'recognition' => 'live_recognition_notice',

        'engagement' => 'live_engagement_notice',

        'registrations' => 'registration_notice',

        default => 'snapshot_notice'

    })) ?>

</div>

<!-- ======================================
     ANALYTICS WORKSPACE
======================================= -->

<section class="analytics-workspace">

    <!-- CONFIGURATION PANEL -->

    <aside class="admin-card analytics-config">

        <div class="flex items-center gap-3 mb-6">

            <i
                data-lucide="sliders-horizontal"
                class="h-5 w-5"
            ></i>

            <h2 class="admin-card-title">
                <?= e(ax('configuration')) ?>
            </h2>

        </div>

        <form
            method="GET"
            id="analytics-form"
            action="<?= e(adminUrl('analytics.php')) ?>"
        >

            <input
                type="hidden"
                name="lang"
                value="<?= e($language) ?>"
            >

            <div class="analytics-field">

                <label
                    class="admin-field-label"
                    for="analytics-dataset"
                >
                    <?= e(ax('dataset')) ?>
                </label>

                <select
                    name="dataset"
                    id="analytics-dataset"
                    class="admin-select w-full"
                >

                    <?php foreach (
                        LiveAnalyticsExplorer::DATASETS
                        as $dataset => $groups
                    ): ?>

                        <option
                            value="<?= e($dataset) ?>"
                            <?= $filters['dataset'] === $dataset
                                ? 'selected' : '' ?>
                        >
                            <?= e(ax($dataset)) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <!-- DATE RANGE -->

            <div id="analytics-date-fields">

                <?php foreach (['start', 'end'] as $field): ?>

                    <div class="analytics-field">

                        <label
                            class="admin-field-label"
                            for="analytics-<?= e($field) ?>"
                        >
                            <?= e(ax($field)) ?>
                        </label>

                        <input
                            type="date"
                            name="<?= e($field) ?>"
                            id="analytics-<?= e($field) ?>"
                            class="admin-input"
                            value="<?= e($filters[$field]) ?>"
                            max="<?= e(
                                (new DateTimeImmutable(
                                    'today',
                                    new DateTimeZone(
                                        'Asia/Kuala_Lumpur'
                                    )
                                ))->format('Y-m-d')
                            ) ?>"
                        >

                    </div>

                <?php endforeach; ?>

            </div>

            <!-- GROUP BY -->

            <div class="analytics-field">

                <label
                    class="admin-field-label"
                    for="analytics-group"
                >
                    <?= e(ax('group')) ?>
                </label>

                <select
                    name="group"
                    id="analytics-group"
                    class="admin-select w-full"
                >

                    <?php foreach (
                        LiveAnalyticsExplorer::DATASETS[
                            $filters['dataset']
                        ] as $group
                    ): ?>

                        <option
                            value="<?= e($group) ?>"
                            <?= $filters['group'] === $group
                                ? 'selected' : '' ?>
                        >
                            <?= e(ax($group)) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <!-- FACILITY FILTERS -->

            <div id="analytics-facility-fields">

                <div class="analytics-field">

                    <label
                        class="admin-field-label"
                        for="analytics-floor"
                    >
                        <?= e(ax('floor')) ?>
                    </label>

                    <select
                        name="floor"
                        id="analytics-floor"
                        class="admin-select w-full"
                    >

                        <option value="0">
                            <?= e(ax('all_floors')) ?>
                        </option>

                        <?php foreach ($floors as $floor): ?>

                            <option
                                value="<?= (int) $floor['floor_id'] ?>"
                                <?= $filters['floor'] ===
                                    (int) $floor['floor_id']
                                    ? 'selected' : '' ?>
                            >
                                <?= e(at('level')) ?>
                                <?= (int) $floor['floor_no'] ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="analytics-field">

                    <label
                        class="admin-field-label"
                        for="analytics-category"
                    >
                        <?= e(ax('category')) ?>
                    </label>

                    <select
                        name="category"
                        id="analytics-category"
                        class="admin-select w-full"
                    >

                        <option value="">
                            <?= e(ax('all_categories')) ?>
                        </option>

                        <?php foreach ($categories as $category): ?>

                            <option
                                value="<?= e($category) ?>"
                                <?= $filters['category'] === $category
                                    ? 'selected' : '' ?>
                            >
                                <?= e(at('type_' . $category)) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="analytics-field">

                    <label
                        class="admin-field-label"
                        for="analytics-facility"
                    >
                        <?= e(ax('facility')) ?>
                    </label>

                    <select
                        name="facility"
                        id="analytics-facility"
                        class="admin-select w-full"
                    >

                        <option value="0">
                            <?= e(ax('all_facilities')) ?>
                        </option>

                        <?php foreach ($facilities as $facility): ?>

                            <option
                                value="<?= (int) $facility['facility_id'] ?>"
                                data-floor="<?= (int) $facility['floor_id'] ?>"
                                data-category="<?= e($facility['facility_type']) ?>"
                                <?= $filters['facility'] ===
                                    (int) $facility['facility_id']
                                    ? 'selected' : '' ?>
                            >
                                <?= e(
                                    $language === 'ms'

                                        ? (
                                            $facility['facility_name_ms']
                                            ?: $facility['facility_name']
                                        )

                                        : $facility['facility_name']
                                ) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

            </div>

            <!-- COURSE FILTER -->

            <div
                class="analytics-field"
                id="analytics-course-fields"
            >

                <label
                    class="admin-field-label"
                    for="analytics-course"
                >
                    <?= e(ax('course')) ?>
                </label>

                <select
                    name="course"
                    id="analytics-course"
                    class="admin-select w-full"
                >

                    <option value="">
                        <?= e(ax('all_courses')) ?>
                    </option>

                    <?php foreach ($courses as $code => $name): ?>

                        <option
                            value="<?= e($code) ?>"
                            <?= $filters['course'] === $code
                                ? 'selected' : '' ?>
                        >
                            <?= e($code) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <!-- CHART AND SORT -->

            <?php

            $selectFields = [

                'chart' => [
                    'bar', 'line', 'doughnut'
                ],

                'sort' => [
                    'desc', 'asc', 'label'
                ]
            ];

            ?>

            <?php foreach ($selectFields as $key => $options): ?>

                <div class="analytics-field">

                    <label
                        class="admin-field-label"
                        for="analytics-option-<?= e($key) ?>"
                    >
                        <?= e(ax($key)) ?>
                    </label>

                    <select
                        name="<?= e($key) ?>"
                        id="analytics-option-<?= e($key) ?>"
                        class="admin-select w-full"
                    >

                        <?php foreach ($options as $option): ?>

                            <option
                                value="<?= e($option) ?>"
                                <?= $filters[$key] === $option
                                    ? 'selected' : '' ?>
                            >
                                <?= e(ax($option)) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

            <?php endforeach; ?>

            <!-- DISPLAY LIMIT -->

            <div class="analytics-field">

                <label
                    class="admin-field-label"
                    for="analytics-limit"
                >
                    <?= e(ax('limit')) ?>
                </label>

                <select
                    name="limit"
                    id="analytics-limit"
                    class="admin-select w-full"
                >

                    <?php foreach ([5, 10, 20, 50, 0] as $limit): ?>

                        <option
                            value="<?= $limit ?>"
                            <?= $filters['limit'] === $limit
                                ? 'selected' : '' ?>
                        >
                            <?= $limit === 0
                                ? e(ax('all'))
                                : ($language === 'ms' ? 'Teratas ' : 'Top ') . $limit ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="flex flex-col gap-3 mt-6">

                <button
                    type="submit"
                    class="admin-btn admin-btn-primary w-full"
                >
                    <i data-lucide="chart-no-axes-combined"></i>

                    <?= e(ax('generate')) ?>
                </button>

                <a
                    href="<?= e(
                        adminUrl('analytics.php')
                        . '?lang='
                        . urlencode($language)
                    ) ?>"
                    class="admin-btn w-full"
                >
                    <i data-lucide="rotate-ccw"></i>

                    <?= e(ax('reset')) ?>
                </a>

            </div>

        </form>

    </aside>

    <!-- ==================================
         ANALYTICS RESULTS
    =================================== -->

    <div class="analytics-results">

        <!-- KPI CARDS -->

        <section class="analytics-kpi-grid">

            <?php

            $cards = [

                [
                    'total',
                    $result['total'],
                    'database'
                ],

                [
                    'groups',
                    $result['total_groups'],
                    'layers'
                ],

                [
                    'displayed',
                    $result['displayed_total'],
                    'list-filter'
                ]
            ];

            ?>

            <?php foreach ($cards as [$key, $value, $icon]): ?>

                <article class="admin-card">

                    <div class="admin-stat-icon">

                        <i data-lucide="<?= e($icon) ?>"></i>

                    </div>

                    <p class="admin-muted mt-4 text-sm">
                        <?= e(ax($key)) ?>
                    </p>

                    <h2 class="admin-stat-value">
                        <?= number_format($value) ?>
                    </h2>

                </article>

            <?php endforeach; ?>

        </section>

        <!-- CHART -->

        <section class="admin-card">

            <div class="admin-card-header">

                <div>

                    <h2 class="admin-card-title">
                        <?= e(ax($filters['dataset'])) ?>
                    </h2>

                    <p class="admin-card-description">

                        <?= e(ax('group')) ?>:

                        <?= e(ax($filters['group'])) ?>

                    </p>

                </div>

                <span class="analytics-source <?= e(
                    $result['source']
                ) ?>">

                    <?= e(ax($result['source'])) ?>

                </span>

            </div>

            <?php if ($chartRows): ?>

                <div class="analytics-chart-container">

                    <canvas
                        id="analytics-chart"
                        role="img"
                        aria-label="<?= e(
                            ax($filters['dataset'])
                        ) ?>"
                    ></canvas>

                </div>

            <?php else: ?>

                <div class="admin-empty-state">

                    <i data-lucide="chart-no-axes-column"></i>

                    <?= e(ax('no_records')) ?>

                </div>

            <?php endif; ?>

        </section>

        <!-- DATA TABLE -->

        <section class="admin-card">

            <div class="admin-card-header">

                <h2 class="admin-card-title">
                    <?= e(ax('results')) ?>
                </h2>

            <div class="flex flex-wrap items-center gap-3">

                <?php if (in_array(
                    $filters['dataset'],
                    [
                        'search',
                        'route',
                        'recognition',
                        'engagement',
                        'registrations'
                    ],
                    true
                )): ?>

                    <a
                        href="<?= e(
                            adminUrl('analytics-comparison.php')
                            . '?'
                            . http_build_query(array_merge(
                                $filters,
                                [
                                    'lang' => $language,
                                    'compare_mode' => 'previous'
                                ]
                            ))
                        ) ?>"
                        class="admin-btn admin-btn-primary"
                    >

                        <i data-lucide="git-compare-arrows"></i>

                        <?= e(ax('compare_periods')) ?>

                    </a>

                <?php endif; ?>

                <?php if ($error === null): ?>

                <details class="analytics-export-dropdown">

                    <summary class="admin-btn admin-btn-primary">

                        <i data-lucide="download"></i>

                        <?= $language === 'ms'
                            ? 'Eksport Data'
                            : 'Export Data' ?>

                        <i data-lucide="chevron-down"></i>

                    </summary>

                    <div class="analytics-export-menu">

                        <!-- EXCEL EXPORT -->

                        <a
                            href="<?= e($exportExcelUrl) ?>"
                            class="analytics-export-item"
                        >

                            <div class="analytics-export-icon excel">
                                <i data-lucide="file-spreadsheet"></i>
                            </div>

                            <div class="analytics-export-info">

                                <span>
                                    <?= $language === 'ms'
                                        ? 'Eksport Excel'
                                        : 'Export Excel' ?>
                                </span>

                                <small>Microsoft Excel (.xlsx)</small>

                            </div>

                        </a>

                        <!-- PDF EXPORT -->

                        <a
                            href="<?= e($exportPdfUrl) ?>"
                            class="analytics-export-item"
                        >

                            <div class="analytics-export-icon pdf">
                                <i data-lucide="file-text"></i>
                            </div>

                            <div class="analytics-export-info">

                                <span>
                                    <?= $language === 'ms'
                                        ? 'Eksport PDF'
                                        : 'Export PDF' ?>
                                </span>

                                <small><?= $language === 'ms' ? 'Dokumen PDF (.pdf)' : 'PDF Document (.pdf)' ?></small>

                            </div>

                        </a>

                        <!-- CSV EXPORT -->

                        <a
                            href="<?= e($exportUrl) ?>"
                            class="analytics-export-item"
                        >

                            <div class="analytics-export-icon csv">
                                <i data-lucide="file-text"></i>
                            </div>

                            <div class="analytics-export-info">

                                <span>
                                    <?= $language === 'ms'
                                        ? 'Eksport CSV'
                                        : 'Export CSV' ?>
                                </span>

                                <small><?= $language === 'ms' ? 'Fail CSV (.csv)' : 'CSV File (.csv)' ?></small>

                            </div>

                        </a>

                    </div>

                </details>

            <?php endif; ?>

            </div>

            </div>

            <div class="admin-table-wrapper mt-5">

                <table class="admin-table">

                    <thead>

                        <tr>
                            <th>#</th>

                            <th>
                                <?= e(ax($filters['group'])) ?>
                            </th>

                            <th>
                                <?= e(ax('value')) ?>
                            </th>

                            <th>
                                <?= e(ax('percentage')) ?>
                            </th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($chartRows as $index => $row): ?>

                            <tr>

                                <td><?= $index + 1 ?></td>

                                <td>
                                    <?= e($row['label']) ?>
                                </td>

                                <td>
                                    <?= number_format($row['value']) ?>
                                </td>

                                <td>

                                    <div class="analytics-percentage">

                                        <div class="admin-progress-track">

                                            <div
                                                class="admin-progress-value"
                                                style="width: <?= (float)
                                                    $row['percentage'] ?>%"
                                            ></div>

                                        </div>

                                        <span>

                                            <?= number_format(
                                                $row['percentage'],
                                                1
                                            ) ?>%

                                        </span>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        <?php if (!$chartRows): ?>

                            <tr>

                                <td colspan="4">

                                    <div class="admin-empty-state">

                                        <?= e(ax('no_records')) ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <p class="admin-field-hint mt-4">
                <?= e(ax('percentage_note')) ?>
            </p>

        </section>

    </div>

</section>

<!-- ======================================
     JAVASCRIPT CONFIGURATION
======================================= -->

<?php

$groupOptions = [];

foreach (
    LiveAnalyticsExplorer::DATASETS
    as $dataset => $groups
) {

    $groupOptions[$dataset] = [];

    foreach ($groups as $group) {

        $groupOptions[$dataset][] = [

            'value' => $group,

            'label' => ax($group)
        ];
    }
}

$javascriptConfig = [

    'rows' => $chartRows,

    'chartType' => $filters['chart'],

    'groupOptions' => $groupOptions,

    'valueLabel' => ax('value'),
    'chartError' => $language === 'ms'
        ? 'Carta gagal dimuatkan. Hasil analisis masih tersedia dalam jadual.'
        : 'Chart library could not be loaded. Analysis results remain available in the table.'
];

?>

<script
    type="application/json"
    id="analytics-config-data"
><?= json_encode(
    $javascriptConfig,
    JSON_HEX_TAG |
    JSON_HEX_AMP |
    JSON_HEX_APOS |
    JSON_HEX_QUOT |
    JSON_UNESCAPED_UNICODE |
    JSON_INVALID_UTF8_SUBSTITUTE
) ?></script>

<script
    src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"
    defer
></script>

<script
    src="<?= e(adminAsset('js/admin/analytics.js')) ?>"
    defer
></script>

<?php require __DIR__ . '/includes/footer.php'; ?>