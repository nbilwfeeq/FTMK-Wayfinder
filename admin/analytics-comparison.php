<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

require_once __DIR__
    . '/services/LiveAnalyticsComparison.php';

$service = new LiveAnalyticsComparison($pdo, $language);
$explorer = new LiveAnalyticsExplorer($pdo, $language);

$translations = [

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

    'course' => [
        'Course',
        'Program Pengajian'
    ],

    'all_courses' => [
        'All Courses',
        'Semua Program'
    ],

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

    'homepage' => [
        'Homepage',
        'Halaman Utama'
    ],

    'facilities' => [
        'Facilities',
        'Fasiliti'
    ],

    'campus_map' => [
        'Campus Map',
        'Peta Kampus'
    ],

    'guest' => [
        'Guest',
        'Tetamu'
    ],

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

    'generated' => [
        'Route Generated',
        'Laluan Dijana'
    ],

    'unavailable' => [
        'Route Unavailable',
        'Laluan Tidak Tersedia'
    ],

    'image_upload' => [
        'Image Upload',
        'Muat Naik Imej'
    ],

    'camera' => [
        'Camera Capture',
        'Tangkapan Kamera'
    ],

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

    'live_activity_notice' => [
        'Both periods use recorded system activities. Periods before activity tracking began may contain incomplete data.',
        'Kedua-dua tempoh menggunakan aktiviti sistem sebenar. Tempoh sebelum penjejakan aktiviti bermula mungkin mempunyai data yang tidak lengkap.'
    ],

    'live_route_notice' => [
        'Recorded route requests are compared. Generated routes do not confirm physical arrival. Earlier periods may contain incomplete data.',
        'Permintaan laluan yang direkodkan dibandingkan. Laluan dijana tidak mengesahkan ketibaan fizikal. Tempoh terdahulu mungkin mempunyai data tidak lengkap.'
    ],

    'live_recognition_notice' => [
        'Recorded recognition outcomes are compared. A unique location candidate does not confirm real-world recognition accuracy. Earlier periods may contain incomplete data.',
        'Hasil pengecaman yang direkodkan dibandingkan. Calon lokasi tunggal tidak mengesahkan ketepatan sebenar. Tempoh terdahulu mungkin mempunyai data tidak lengkap.'
    ],

    'live_engagement_notice' => [
        'Engagement compares recorded student and guest activities, not unique individuals. Earlier periods may contain incomplete data.',
        'Penglibatan membandingkan aktiviti pelajar dan tetamu, bukan individu unik. Tempoh terdahulu mungkin mempunyai data tidak lengkap.'
    ],


    'title' => [
        'Period Comparison',
        'Perbandingan Tempoh'
    ],

    'description' => [
        'Compare and evaluate changes across selected periods.',
        'Bandingkan dan nilai perubahan antara tempoh yang dipilih.'
    ],

    'back' => [
        'Back to Analytics',
        'Kembali ke Analitik'
    ],

    'configuration' => [
        'Comparison Configuration',
        'Konfigurasi Perbandingan'
    ],

    'dataset' => ['Dataset', 'Set Data'],

    'search' => [
        'Search Activity',
        'Aktiviti Carian'
    ],

    'registrations' => [
        'User Registration',
        'Pendaftaran Pengguna'
    ],

    'current' => [
        'Current Period',
        'Tempoh Semasa'
    ],

    'previous' => [
        'Comparison Period',
        'Tempoh Perbandingan'
    ],

    'compare_mode' => [
        'Comparison Mode',
        'Mod Perbandingan'
    ],

    'previous_mode' => [
        'Previous Period',
        'Tempoh Sebelumnya'
    ],

    'custom_mode' => [
        'Custom Period',
        'Tempoh Tersuai'
    ],

    'start' => ['Start Date', 'Tarikh Mula'],
    'end' => ['End Date', 'Tarikh Akhir'],
    'group' => ['Group By', 'Kumpul Mengikut'],

    'date' => ['Date', 'Tarikh'],
    'floor' => ['Floor', 'Aras'],
    'category' => ['Category', 'Kategori'],
    'facility' => ['Facility', 'Fasiliti'],
    'hour' => ['Hour', 'Jam'],
    'search_type' => ['Search Type', 'Jenis Carian'],
    'result' => ['Recorded Facility Link', 'Pautan Fasiliti Direkodkan'],
    'role' => ['Role', 'Peranan'],

    'all_floors' => ['All Floors', 'Semua Aras'],
    'all_categories' => [
        'All Categories', 'Semua Kategori'
    ],

    'all_facilities' => [
        'All Facilities', 'Semua Fasiliti'
    ],

    'generate' => [
        'Generate Comparison',
        'Jana Perbandingan'
    ],

    'reset' => ['Reset', 'Tetapkan Semula'],
    'growth' => ['Growth Rate', 'Kadar Perubahan'],

    'difference' => [
        'Absolute Change',
        'Perubahan Mutlak'
    ],

    'average' => [
        'Daily Average',
        'Purata Harian'
    ],

    'days' => ['Days', 'Hari'],
    'day' => ['Day', 'Hari'],

    'chart' => [
        'Comparative Analysis',
        'Analisis Perbandingan'
    ],

    'details' => [
        'Detailed Comparison',
        'Perbandingan Terperinci'
    ],

    'demo' => ['Demo Data', 'Data Simulasi'],
    'live' => ['Live Database', 'Data Sebenar'],

    'new' => ['New Activity', 'Aktiviti Baharu'],

    'export' => ['Export CSV', 'Eksport CSV'],

    'unequal_days' => [
        'The periods have different durations. Compare daily averages for a fairer assessment.',
        'Tempoh mempunyai bilangan hari berbeza. Bandingkan purata harian untuk penilaian lebih adil.'
    ],

    'zero_baseline' => [
        'Growth percentage is unavailable when the comparison value is zero.',
        'Peratus perubahan tidak tersedia apabila nilai perbandingan ialah sifar.'
    ],

    'date_alignment' => [
        'Daily records are aligned by relative day number within each period.',
        'Rekod harian dipadankan berdasarkan nombor hari relatif dalam setiap tempoh.'
    ],

    'demo_notice' => [
        'Search activity is simulated. No search logs are modified.',
        'Aktiviti carian disimulasikan. Tiada log carian diubah.'
    ],

    'registration_notice' => [
        'Registration data uses recorded account creation dates.',
        'Data pendaftaran menggunakan tarikh penciptaan akaun yang direkodkan.'
    ],

    'invalid_dataset' => [
        'This dataset does not support period comparison.',
        'Set data ini tidak menyokong perbandingan tempoh.'
    ],

    'invalid_comparison_date' => [
        'Please select both comparison dates.',
        'Sila pilih kedua-dua tarikh perbandingan.'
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

    'sort' => ['Sort By', 'Susun Mengikut'],
    'desc' => ['Highest First', 'Tertinggi Dahulu'],
    'asc' => ['Lowest First', 'Terendah Dahulu'],
    'label' => ['Label Order', 'Susunan Label'],
    'limit' => ['Display Limit', 'Had Paparan'],
    'all' => ['All Records', 'Semua Rekod'],

    'successful' => ['Successful', 'Berjaya'],
    'unsuccessful' => ['Unsuccessful', 'Tidak Berjaya'],
    'unmatched' => ['No Matched Facility', 'Tiada Fasiliti Sepadan'],
    'keyword' => ['Keyword', 'Kata Kunci'],
    'filter' => ['Filter', 'Penapis'],
    'student' => ['Student', 'Pelajar'],
    'admin' => ['Administrator', 'Pentadbir'],
    'unknown' => ['Unknown', 'Tidak Diketahui'],

    'no_records' => [
        'No records match the selected filters.',
        'Tiada rekod sepadan dengan penapis.'
    ]
];

function cx(string $key): string
{
    global $translations, $language;

    return $translations[$key][
        $language === 'ms' ? 1 : 0
    ] ?? $key;
}

function comparisonLabel(
    string $label,
    string $group
): string {

    if ($group === 'keyword') {

        if ($label === 'no_keyword') {
            return cx('no_keyword');
        }

        if (str_starts_with($label, 'keyword:')) {
            return substr($label, 8);
        }

        return $label;
    }

    if (
        $group === 'course'
        && $label === 'guest'
    ) {

        return cx('guest');
    }

    if (in_array(
        $label,
        ['unmatched', 'unknown', 'unlinked'],
        true
    )) {
        return cx($label);
    }

    return match ($group) {

        'date' => cx('day') . ' ' . $label,

        'floor' => at('level') . ' ' . $label,

        'category' => at('type_' . $label),

        'role',
        'result',
        'search_type',
        'source',
        'audience',
        'event_type',
        'route_preference',
        'location_method',
        'outcome' => cx($label),

        default => $label
    };
}

function comparisonGrowth(
    ?float $growth,
    ?int $current = null,
    ?int $previous = null
): string {

    if ($growth === null) {

        return $previous === 0 && $current > 0
            ? cx('new')
            : '—';
    }

    return ($growth > 0 ? '+' : '')
        . number_format($growth, 1)
        . '%';
}

function comparisonNumber(?int $value): string
{
    return $value === null
        ? '—'
        : number_format($value);
}

function comparisonClass(?float $value): string
{
    if ($value === null || $value == 0) {
        return 'neutral';
    }

    return $value > 0 ? 'positive' : 'negative';
}

// ==========================================
// PROCESS REQUEST
// ==========================================

$input = $_GET;

$input['dataset'] = $input['dataset'] ?? 'search';
$input['group'] = $input['group'] ?? 'floor';

$error = null;

try {

    $result = $service->compare($input);

} catch (InvalidArgumentException $exception) {

    $error = $exception->getMessage();

    $result = $service->compare([
        'dataset' => 'search',
        'group' => 'floor'
    ]);
}

$filters = $result['filters'];

$floors = $explorer->getFloors();
$facilities = $explorer->getFacilities();

$courses = require __DIR__
    . '/../config/courses.php';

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

$groups = [];

foreach (LiveAnalyticsComparison::DATASETS as $datasetKey) {

    $groups[$datasetKey] =
        LiveAnalyticsExplorer::DATASETS[$datasetKey];
}

$rows = array_map(
    static function (array $row) use ($filters): array {

        $row['label'] = comparisonLabel(
            $row['label'],
            $filters['group']
        );

        return $row;
    },
    $result['rows']
);

// ==========================================
// ADVANCED COMPARISON EXPORT
// ==========================================

$exportFormat = $_GET['export'] ?? '';

if ($exportFormat !== '') {

    if (
        !is_string($exportFormat) ||
        !in_array($exportFormat, ['csv', 'xlsx', 'pdf'], true) ||
        $error !== null
    ) {
        http_response_code(400);
        exit(($language === 'ms' ? 'Konfigurasi perbandingan tidak sah.' : 'Invalid comparison configuration.'));
    }

    require_once __DIR__
        . '/services/ReportExportService.php';

    // REPORT METADATA

    $metadata = [
        ($language === 'ms' ? 'Set Data' : 'Dataset') => cx($filters['dataset']),

        ($language === 'ms' ? 'Sumber Data' : 'Data Source') => $result['source'] === 'demo'
            ? ($language === 'ms' ? 'DEMO - Data Simulasi' : 'DEMO - Simulated Data')
            : ($language === 'ms' ? 'Pangkalan Data Sebenar' : 'Live Database'),

        ($language === 'ms' ? 'Tempoh Semasa' : 'Current Period') =>
            $result['current_start']
            . ($language === 'ms' ? ' hingga ' : ' to ')
            . $result['current_end'],

        ($language === 'ms' ? 'Tempoh Perbandingan' : 'Comparison Period') =>
            $result['previous_start']
            . ($language === 'ms' ? ' hingga ' : ' to ')
            . $result['previous_end'],

        ($language === 'ms' ? 'Kumpul Mengikut' : 'Group By') => cx($filters['group']),

        ($language === 'ms' ? 'Kumpulan Dipaparkan' : 'Displayed Groups') => count($rows)
    ];

    // TABLE HEADERS

    $headers = [
        ($language === 'ms' ? 'Kumpulan' : 'Group'),
        ($language === 'ms' ? 'Tarikh Semasa' : 'Current Date'),
        ($language === 'ms' ? 'Tarikh Perbandingan' : 'Comparison Date'),
        ($language === 'ms' ? 'Jumlah Semasa' : 'Current Total'),
        ($language === 'ms' ? 'Jumlah Perbandingan' : 'Comparison Total'),
        ($language === 'ms' ? 'Perbezaan' : 'Difference'),
        ($language === 'ms' ? 'Perubahan (%)' : 'Growth (%)')
    ];

    $exportRows = [];

    foreach ($rows as $row) {

        $exportRows[] = [
            (
                in_array(
                    $exportFormat,
                    ['csv', 'xlsx'],
                    true
                )
                &&
                preg_match(
                    '/^[\p{Z}\x00-\x20]*[=+\-@＝＋－＠]|^[\t\r\n]/u',
                    $row['label']
                ) === 1
            )
                ? "'" . $row['label']
                : $row['label'],

            $row['current_date'] ?? '',
            $row['previous_date'] ?? '',
            $row['current'],
            $row['previous'],
            $row['difference'],
            $row['growth'] === null
                ? ($language === 'ms' ? 'Tiada' : 'N/A')
                : round((float) $row['growth'], 2)
        ];
    }

    // INCLUDE REPORT CONTEXT IN CSV

    if ($exportFormat === 'csv') {

        $headers = array_merge(
            [
                ($language === 'ms' ? 'Set Data' : 'Dataset'),
                ($language === 'ms' ? 'Sumber' : 'Source'),
                ($language === 'ms' ? 'Mula Tempoh Semasa' : 'Current Start'),
                ($language === 'ms' ? 'Akhir Tempoh Semasa' : 'Current End'),
                ($language === 'ms' ? 'Mula Tempoh Perbandingan' : 'Comparison Start'),
                ($language === 'ms' ? 'Akhir Tempoh Perbandingan' : 'Comparison End')
            ],
            $headers
        );

        $exportRows = array_map(
            static function (array $row) use (
                $filters,
                $result
            ): array {

                return array_merge(
                    [
                        $filters['dataset'],
                        $result['source'],
                        $result['current_start'],
                        $result['current_end'],
                        $result['previous_start'],
                        $result['previous_end']
                    ],
                    $row
                );
            },
            $exportRows
        );
    }

    // FILE NAME

    $filename = 'ftmk-wayfinder-comparison-'
        . $filters['dataset']
        . '-'
        . date('Y-m-d');

    // DOWNLOAD REPORT

    ReportExportService::download(
        $exportFormat,
        $filename,
        ($language === 'ms' ? 'Laporan Perbandingan Tempoh ' . APP_NAME : APP_NAME . ' Period Comparison Report'),
        $metadata,
        $headers,
        $exportRows
    );
}

// ==========================================
// EXPORT URLS
// ==========================================

$exportParams = array_merge(
    $filters,
    [
        'compare_mode' => $result['mode'],
        'compare_start' => $result['previous_start'],
        'compare_end' => $result['previous_end'],
        'lang' => $language
    ]
);

// CSV

$exportUrl = adminUrl('analytics-comparison.php')
    . '?'
    . http_build_query(array_merge(
        $exportParams,
        ['export' => 'csv']
    ));

// EXCEL

$exportExcelUrl = adminUrl('analytics-comparison.php')
    . '?'
    . http_build_query(array_merge(
        $exportParams,
        ['export' => 'xlsx']
    ));

// PDF

$exportPdfUrl = adminUrl('analytics-comparison.php')
    . '?'
    . http_build_query(array_merge(
        $exportParams,
        ['export' => 'pdf']
    ));

$today = (new DateTimeImmutable(
    'today',
    new DateTimeZone('Asia/Kuala_Lumpur')
))->format('Y-m-d');

$adminPageTitle = cx('title');

require __DIR__ . '/includes/header.php';

?>

<!-- PAGE HEADING -->

<section class="admin-dashboard-heading">

    <div>

        <p class="admin-eyebrow">
            <?= e(APP_NAME) ?> · <?= e(at('insights')) ?>
        </p>

        <h1 class="admin-page-title">
            <?= e(cx('title')) ?>
        </h1>

        <p class="admin-page-description">
            <?= e(cx('description')) ?>
        </p>

    </div>

    <div class="flex flex-wrap gap-2">

        <a
            href="<?= e(adminUrl('analytics.php')) ?>"
            class="admin-btn"
        >
            <i data-lucide="arrow-left"></i>
            <?= e(cx('back')) ?>
        </a>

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

</section>

<?php if ($error !== null): ?>

    <div class="admin-alert error">
        <?= e(cx($error)) ?>
    </div>

<?php endif; ?>

<div class="admin-dev-notice">

    <i data-lucide="info"></i>

    <?= e(cx(
        match ($filters['dataset']) {

            'registrations' => 'registration_notice',

            'route' => 'live_route_notice',

            'recognition' => 'live_recognition_notice',

            'engagement' => 'live_engagement_notice',

            default => 'live_activity_notice'
        }
    )) ?>

</div>

<!-- COMPARISON CONFIGURATION -->

<section class="admin-card comparison-config">

    <div class="flex items-center gap-3 mb-6">

        <i data-lucide="sliders-horizontal"></i>

        <h2 class="admin-card-title">
            <?= e(cx('configuration')) ?>
        </h2>

    </div>

    <form
        method="GET"
        id="comparison-form"
        action="<?= e(
            adminUrl('analytics-comparison.php')
        ) ?>"
    >

        <input
            type="hidden"
            name="lang"
            value="<?= e($language) ?>"
        >

        <div class="comparison-filter-grid">

            <!-- DATASET -->

            <div>

                <label
                    class="admin-field-label"
                    for="comparison-dataset"
                >
                    <?= e(cx('dataset')) ?>
                </label>

                <select
                    name="dataset"
                    id="comparison-dataset"
                    class="admin-select w-full"
                >

                    <?php foreach (
                        $groups as $dataset => $options
                    ): ?>

                        <option
                            value="<?= e($dataset) ?>"
                            <?= $filters['dataset'] === $dataset
                                ? 'selected' : '' ?>
                        >
                            <?= e(cx($dataset)) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <!-- GROUP BY -->

            <div>

                <label
                    class="admin-field-label"
                    for="comparison-group"
                >
                    <?= e(cx('group')) ?>
                </label>

                <select
                    name="group"
                    id="comparison-group"
                    class="admin-select w-full"
                >

                    <?php foreach (
                        $groups[$filters['dataset']] as $group
                    ): ?>

                        <option
                            value="<?= e($group) ?>"
                            <?= $filters['group'] === $group
                                ? 'selected' : '' ?>
                        >
                            <?= e(cx($group)) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <!-- COMPARISON MODE -->

            <div>

                <label
                    class="admin-field-label"
                    for="comparison-mode"
                >
                    <?= e(cx('compare_mode')) ?>
                </label>

                <select
                    name="compare_mode"
                    id="comparison-mode"
                    class="admin-select w-full"
                >

                    <option
                        value="previous"
                        <?= $result['mode'] === 'previous'
                            ? 'selected' : '' ?>
                    >
                        <?= e(cx('previous_mode')) ?>
                    </option>

                    <option
                        value="custom"
                        <?= $result['mode'] === 'custom'
                            ? 'selected' : '' ?>
                    >
                        <?= e(cx('custom_mode')) ?>
                    </option>

                </select>

            </div>

        </div>

        <!-- DATE PERIODS -->

        <div class="comparison-period-grid mt-6">

            <div class="comparison-period-box">

                <div class="comparison-period-title">

                    <span class="comparison-dot current"></span>

                    <?= e(cx('current')) ?>

                </div>

                <div class="comparison-date-grid">

                    <?php foreach (
                        ['start', 'end'] as $key
                    ): ?>

                        <div>

                            <label
                                class="admin-field-label"
                                for="comparison-<?= e($key) ?>"
                            >
                                <?= e(cx($key)) ?>
                            </label>

                            <input
                                type="date"
                                name="<?= e($key) ?>"
                                id="comparison-<?= e($key) ?>"
                                class="admin-input w-full"
                                value="<?= e($filters[$key]) ?>"
                                max="<?= e($today) ?>"
                                required
                            >

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

            <div class="comparison-period-box">

                <div class="comparison-period-title">

                    <span class="comparison-dot previous"></span>

                    <?= e(cx('previous')) ?>

                </div>

                <div class="comparison-date-grid">

                    <?php foreach (
                        ['start', 'end'] as $key
                    ): ?>

                        <div>

                            <label
                                class="admin-field-label"
                                for="compare-<?= e($key) ?>"
                            >
                                <?= e(cx($key)) ?>
                            </label>

                            <input
                                type="date"
                                name="compare_<?= e($key) ?>"
                                id="compare-<?= e($key) ?>"
                                class="admin-input w-full"
                                value="<?= e(
                                    $result['previous_' . $key]
                                ) ?>"
                                max="<?= e($today) ?>"
                                required
                            >

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

        </div>

        <!-- FACILITY FILTERS -->

        <div
            class="comparison-filter-grid mt-6"
            id="comparison-facility-fields"
        >

            <div>

                <label
                    class="admin-field-label"
                    for="comparison-floor"
                >
                    <?= e(cx('floor')) ?>
                </label>

                <select
                    name="floor"
                    id="comparison-floor"
                    class="admin-select w-full"
                >

                    <option value="0">
                        <?= e(cx('all_floors')) ?>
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

            <div>

                <label
                    class="admin-field-label"
                    for="comparison-category"
                >
                    <?= e(cx('category')) ?>
                </label>

                <select
                    name="category"
                    id="comparison-category"
                    class="admin-select w-full"
                >

                    <option value="">
                        <?= e(cx('all_categories')) ?>
                    </option>

                    <?php foreach (
                        $categories as $category
                    ): ?>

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

            <div>

                <label
                    class="admin-field-label"
                    for="comparison-facility"
                >
                    <?= e(cx('facility')) ?>
                </label>

                <select
                    name="facility"
                    id="comparison-facility"
                    class="admin-select w-full"
                >

                    <option value="0">
                        <?= e(cx('all_facilities')) ?>
                    </option>

                    <?php foreach (
                        $facilities as $facility
                    ): ?>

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

            <div
                id="comparison-course-fields"
                <?= $filters['dataset'] !== 'engagement'
                    ? 'hidden' : '' ?>
            >

                <label
                    class="admin-field-label"
                    for="comparison-course"
                >
                    <?= e(cx('course')) ?>
                </label>

                <select
                    name="course"
                    id="comparison-course"
                    class="admin-select w-full"
                    <?= $filters['dataset'] !== 'engagement'
                        ? 'disabled' : '' ?>
                >

                    <option value="">
                        <?= e(cx('all_courses')) ?>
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

        </div>

        <!-- SORT AND LIMIT -->

        <div class="comparison-filter-grid mt-6">

            <div>

                <label
                    class="admin-field-label"
                    for="comparison-sort"
                >
                    <?= e(cx('sort')) ?>
                </label>

                <select
                    name="sort"
                    id="comparison-sort"
                    class="admin-select w-full"
                >

                    <?php foreach (
                        ['desc', 'asc', 'label'] as $sort
                    ): ?>

                        <option
                            value="<?= e($sort) ?>"
                            <?= $filters['sort'] === $sort
                                ? 'selected' : '' ?>
                        >
                            <?= e(cx($sort)) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div>

                <label
                    class="admin-field-label"
                    for="comparison-limit"
                >
                    <?= e(cx('limit')) ?>
                </label>

                <select
                    name="limit"
                    id="comparison-limit"
                    class="admin-select w-full"
                >

                    <?php foreach (
                        [5, 10, 20, 50, 0] as $limit
                    ): ?>

                        <option
                            value="<?= $limit ?>"
                            <?= $filters['limit'] === $limit
                                ? 'selected' : '' ?>
                        >
                            <?= $limit === 0
                                ? e(cx('all'))
                                : ($language === 'ms' ? 'Teratas ' : 'Top ') . $limit ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

        </div>

        <div class="flex flex-wrap justify-end gap-3 mt-6">

            <a
                href="<?= e(
                    adminUrl('analytics-comparison.php')
                    . '?lang='
                    . urlencode($language)
                ) ?>"
                class="admin-btn"
            >
                <i data-lucide="rotate-ccw"></i>
                <?= e(cx('reset')) ?>
            </a>

            <button
                type="submit"
                class="admin-btn admin-btn-primary"
            >
                <i data-lucide="git-compare-arrows"></i>
                <?= e(cx('generate')) ?>
            </button>

        </div>

    </form>

</section>

<!-- COMPARISON RESULTS -->

<?php if ($error === null): ?>

    <?php if (
        $result['current_days'] !== $result['previous_days']
    ): ?>

        <div class="admin-dev-notice mt-5">

            <i data-lucide="info"></i>

            <?= e(cx('unequal_days')) ?>

        </div>

    <?php endif; ?>

    <!-- KPI CARDS -->

    <section class="comparison-kpi-grid mt-6">

        <article class="admin-card">

            <div class="admin-stat-icon">

                <i data-lucide="calendar-days"></i>

            </div>

            <p class="admin-muted mt-4 text-sm">
                <?= e(cx('current')) ?>
            </p>

            <h2 class="admin-stat-value">
                <?= number_format($result['current_total']) ?>
            </h2>

            <p class="admin-muted text-xs mt-2">

                <?= e($result['current_start']) ?>
                —
                <?= e($result['current_end']) ?>

            </p>

            <p class="admin-muted text-xs mt-2">

                <?= e(cx('average')) ?>:

                <?= number_format(
                    $result['current_average'],
                    2
                ) ?>

            </p>

        </article>

        <article class="admin-card">

            <div class="admin-stat-icon">

                <i data-lucide="calendar-range"></i>

            </div>

            <p class="admin-muted mt-4 text-sm">
                <?= e(cx('previous')) ?>
            </p>

            <h2 class="admin-stat-value">
                <?= number_format($result['previous_total']) ?>
            </h2>

            <p class="admin-muted text-xs mt-2">

                <?= e($result['previous_start']) ?>
                —
                <?= e($result['previous_end']) ?>

            </p>

            <p class="admin-muted text-xs mt-2">

                <?= e(cx('average')) ?>:

                <?= number_format(
                    $result['previous_average'],
                    2
                ) ?>

            </p>

        </article>

        <article class="admin-card">

            <div class="admin-stat-icon">

                <i data-lucide="arrow-left-right"></i>

            </div>

            <p class="admin-muted mt-4 text-sm">
                <?= e(cx('difference')) ?>
            </p>

            <h2 class="admin-stat-value comparison-change <?= e(
                comparisonClass((float) $result['difference'])
            ) ?>">

                <?= $result['difference'] > 0 ? '+' : '' ?>

                <?= number_format($result['difference']) ?>

            </h2>

        </article>

        <article class="admin-card">

            <div class="admin-stat-icon">

                <i data-lucide="chart-no-axes-combined"></i>

            </div>

            <p class="admin-muted mt-4 text-sm">
                <?= e(cx('growth')) ?>
            </p>

            <h2 class="admin-stat-value comparison-change <?= e(
                comparisonClass($result['growth'])
            ) ?>">

                <?= e(comparisonGrowth(
                    $result['growth'],
                    $result['current_total'],
                    $result['previous_total']
                )) ?>

            </h2>

        </article>

    </section>

    <!-- COMPARISON CHART -->

    <section class="admin-card mt-6">

        <div class="admin-card-header">

            <div>

                <h2 class="admin-card-title">
                    <?= e(cx('chart')) ?>
                </h2>

                <p class="admin-card-description">

                    <?= e(cx($filters['dataset'])) ?>

                    ·

                    <?= e(cx($filters['group'])) ?>

                </p>

            </div>

            <span class="analytics-source <?= e(
                $result['source']
            ) ?>">

                <?= e(cx($result['source'])) ?>

            </span>

        </div>

        <?php if ($rows): ?>

            <div class="comparison-chart-container">

                <canvas
                    id="comparison-chart"
                    role="img"
                    aria-label="<?= e(cx('chart')) ?>"
                ></canvas>

            </div>

        <?php else: ?>

            <div class="admin-empty-state">
                <?= e(cx('no_records')) ?>
            </div>

        <?php endif; ?>

    </section>

    <!-- COMPARISON TABLE -->

    <section class="admin-card mt-6">

        <div class="admin-card-header">

            <h2 class="admin-card-title">
                <?= e(cx('details')) ?>
            </h2>

            <a
                href="<?= e($exportUrl) ?>"
                class="admin-btn admin-btn-sm"
            >
                <i data-lucide="download"></i>
                <?= e(cx('export')) ?>
            </a>

        </div>

        <div class="admin-table-wrapper mt-5">

            <table class="admin-table">

                <thead>

                    <tr>

                        <th>#</th>

                        <th>
                            <?= e(cx($filters['group'])) ?>
                        </th>

                        <th><?= e(cx('current')) ?></th>

                        <th><?= e(cx('previous')) ?></th>

                        <th><?= e(cx('difference')) ?></th>

                        <th><?= e(cx('growth')) ?></th>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach (
                        $rows as $index => $row
                    ): ?>

                        <tr>

                            <td><?= $index + 1 ?></td>

                            <td><?= e($row['label']) ?></td>

                            <td>

                                <?= e(comparisonNumber(
                                    $row['current']
                                )) ?>

                                <?php if ($row['current_date']): ?>

                                    <div class="admin-muted text-xs">

                                        <?= e($row['current_date']) ?>

                                    </div>

                                <?php endif; ?>

                            </td>

                            <td>

                                <?= e(comparisonNumber(
                                    $row['previous']
                                )) ?>

                                <?php if ($row['previous_date']): ?>

                                    <div class="admin-muted text-xs">

                                        <?= e($row['previous_date']) ?>

                                    </div>

                                <?php endif; ?>

                            </td>

                            <td>

                                <?= $row['difference'] > 0
                                    ? '+' : '' ?>

                                <?= e(comparisonNumber(
                                    $row['difference']
                                )) ?>

                            </td>

                            <td>

                                <span class="comparison-pill <?= e(
                                    comparisonClass($row['growth'])
                                ) ?>">

                                    <?= e(comparisonGrowth(
                                        $row['growth'],
                                        $row['current'],
                                        $row['previous']
                                    )) ?>

                                </span>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (!$rows): ?>

                        <tr>

                            <td colspan="6">

                                <div class="admin-empty-state">
                                    <?= e(cx('no_records')) ?>
                                </div>

                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <p class="admin-field-hint mt-4">
            <?= e(cx('zero_baseline')) ?>
        </p>

        <?php if ($filters['group'] === 'date'): ?>

            <p class="admin-field-hint mt-2">
                <?= e(cx('date_alignment')) ?>
            </p>

        <?php endif; ?>

    </section>

<?php endif; ?>

<!-- JAVASCRIPT CONFIGURATION -->

<?php

$groupOptions = [];

foreach ($groups as $dataset => $options) {

    $groupOptions[$dataset] = array_map(
        static fn(string $group): array => [
            'value' => $group,
            'label' => cx($group)
        ],
        $options
    );
}

$jsConfig = [
    'rows' => $error === null ? $rows : [],
    'group' => $filters['group'],
    'groupOptions' => $groupOptions,
    'currentLabel' => cx('current'),
    'previousLabel' => cx('previous'),
    'language' => $language
];

?>

<script
    type="application/json"
    id="comparison-config-data"
><?= json_encode(
    $jsConfig,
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
    src="<?= e(
        adminAsset('js/admin/analytics-comparison.js')
    ) ?>"
    defer
></script>

<?php require __DIR__ . '/includes/footer.php'; ?>