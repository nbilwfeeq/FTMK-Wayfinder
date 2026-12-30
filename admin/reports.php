<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

// LIVE ACTIVITY REPORTS INTEGRATION

require_once __DIR__
    . '/services/LiveAnalyticsExplorer.php';

$liveExplorer = new LiveAnalyticsExplorer(
    $pdo,
    $language
);

// ==========================================
// TRANSLATIONS
// ==========================================

$reportTranslations = [

    'search_activity' => [
        'Search Activity Report',
        'Laporan Aktiviti Carian'
    ],

    'search_activity_description' => [
        'Recorded searches, facility selections and search sources.',
        'Carian, pemilihan fasiliti dan sumber carian yang direkodkan.'
    ],

    'navigation_activity' => [
        'Navigation Activity Report',
        'Laporan Aktiviti Navigasi'
    ],

    'navigation_activity_description' => [
        'Route requests, destination choices and navigation preferences.',
        'Permintaan laluan, pilihan destinasi dan pilihan navigasi.'
    ],

    'recognition_activity' => [
        'Image Recognition Report',
        'Laporan Pengecaman Imej'
    ],

    'recognition_activity_description' => [
        'Camera capture, image uploads and recorded recognition outcomes.',
        'Tangkapan kamera, muat naik imej dan hasil pengecaman.'
    ],

    'student_engagement' => [
        'Student Engagement Report',
        'Laporan Penglibatan Pelajar'
    ],

    'student_engagement_description' => [
        'Student and guest activities grouped by programme and usage patterns.',
        'Aktiviti pelajar dan tetamu mengikut program dan corak penggunaan.'
    ],

    'registration_activity' => [
        'User Registration Report',
        'Laporan Pendaftaran Pengguna'
    ],

    'registration_activity_description' => [
        'Account registrations grouped by date or user role.',
        'Pendaftaran akaun mengikut tarikh atau peranan pengguna.'
    ],

    'start' => [
        'Start Date',
        'Tarikh Mula'
    ],

    'end' => [
        'End Date',
        'Tarikh Akhir'
    ],

    'group' => [
        'Group By',
        'Kumpul Mengikut'
    ],

    'date' => ['Date', 'Tarikh'],

    'hour' => ['Hour', 'Jam'],

    'facility' => ['Facility', 'Fasiliti'],

    'all_facilities' => [
        'All Facilities',
        'Semua Fasiliti'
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

    'search_type' => [
        'Search Type',
        'Jenis Carian'
    ],

    'keyword' => ['Keyword', 'Kata Kunci'],

    'filter' => ['Filter', 'Penapis'],

    'selection' => [
        'Facility Selection',
        'Pemilihan Fasiliti'
    ],

    'result' => [
        'Recorded Facility Link',
        'Pautan Fasiliti Direkodkan'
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

    'unmatched' => [
        'No Matched Facility',
        'Tiada Fasiliti Sepadan'
    ],

    'no_keyword' => [
        'No Keyword Recorded',
        'Tiada Kata Kunci Direkodkan'
    ],

    'unknown' => [
        'Unknown',
        'Tidak Diketahui'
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

    'search' => [
        'Search',
        'Carian'
    ],

    'route' => [
        'Navigation',
        'Navigasi'
    ],

    'recognition' => [
        'Image Recognition',
        'Pengecaman Imej'
    ],

    'student' => ['Student', 'Pelajar'],

    'guest' => ['Guest', 'Tetamu'],

    'admin' => ['Administrator', 'Pentadbir'],

    'role' => ['Role', 'Peranan'],

    'route_preference' => [
        'Route Preference',
        'Pilihan Laluan'
    ],

    'shortest' => [
        'Shortest Route',
        'Laluan Terpendek'
    ],

    'lift' => ['Lift', 'Lif'],

    'stairs' => ['Stairs', 'Tangga'],

    'outcome' => ['Outcome', 'Hasil'],

    'generated' => [
        'Route Generated',
        'Laluan Dijana'
    ],

    'unavailable' => [
        'Route Unavailable',
        'Laluan Tidak Tersedia'
    ],

    'location_method' => [
        'Recognition Method',
        'Kaedah Pengecaman'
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

    'matching_events' => [
        'matching activities',
        'aktiviti sepadan'
    ],

    'matching_accounts' => [
        'matching accounts',
        'akaun sepadan'
    ],

    'total_activities' => [
        'Total Matching Activities',
        'Jumlah Aktiviti Sepadan'
    ],

    'total_accounts' => [
        'Total Matching Accounts',
        'Jumlah Akaun Sepadan'
    ],

    'report_scope_note' => [
        'Data Coverage',
        'Liputan Data'
    ],

    'activity_notice' => [
        'Reports count recorded activities, not unique people, verified recognition accuracy or confirmed arrivals. Periods before tracking began may contain incomplete data.',
        'Laporan mengira aktiviti yang direkodkan, bukan individu unik, ketepatan pengecaman yang disahkan atau ketibaan sebenar. Tempoh sebelum penjejakan mungkin mempunyai data tidak lengkap.'
    ],

    'registration_notice' => [
        'Registration reports use recorded account creation dates.',
        'Laporan pendaftaran menggunakan tarikh penciptaan akaun yang direkodkan.'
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

    'title' => [
        'Reports Management',
        'Pengurusan Laporan'
    ],
    'description' => [
        'Generate and export campus facility, student and live activity reports.',
        'Jana dan eksport laporan fasiliti kampus, pelajar dan aktiviti sebenar.'
    ],
    'centre' => [
        'Report Centre',
        'Pusat Laporan'
    ],
    'facility_report' => [
        'Facility Report',
        'Laporan Fasiliti'
    ],
    'facility_description' => [
        'Detailed inventory of campus facilities, locations and capacity.',
        'Inventori terperinci fasiliti kampus, lokasi dan kapasiti.'
    ],
    'student_report' => [
        'Student Report',
        'Laporan Pelajar'
    ],
    'student_description' => [
        'Registered students, academic programmes and account status.',
        'Pelajar berdaftar, program akademik dan status akaun.'
    ],
    'facility_distribution' => [
        'Facility Distribution Report',
        'Laporan Taburan Fasiliti'
    ],
    'facility_distribution_description' => [
        'Summary of facilities grouped by floor and category.',
        'Ringkasan fasiliti mengikut aras dan kategori.'
    ],
    'student_distribution' => [
        'Student Distribution Report',
        'Laporan Taburan Pelajar'
    ],
    'student_distribution_description' => [
        'Summary of registered students grouped by academic programme.',
        'Ringkasan pelajar berdaftar mengikut program akademik.'
    ],
    'configuration' => [
        'Report Configuration',
        'Konfigurasi Laporan'
    ],
    'report_type' => [
        'Report Type',
        'Jenis Laporan'
    ],
    'format' => [
        'Export Format',
        'Format Eksport'
    ],
    'floor' => ['Floor', 'Aras'],
    'category' => ['Category', 'Kategori'],
    'course' => ['Course', 'Program'],
    'status' => ['Account Status', 'Status Akaun'],
    'all_floors' => ['All Floors', 'Semua Aras'],
    'all_categories' => ['All Categories', 'Semua Kategori'],
    'all_courses' => ['All Courses', 'Semua Program'],
    'all_statuses' => ['All Statuses', 'Semua Status'],
    'active' => ['Active', 'Aktif'],
    'inactive' => ['Inactive', 'Tidak Aktif'],
    'generate' => ['Generate Report', 'Jana Laporan'],
    'preview' => ['Preview Report', 'Pratonton Laporan'],
    'reset' => ['Reset', 'Tetapkan Semula'],
    'report_preview' => ['Report Preview', 'Pratonton Laporan'],
    'total_facilities' => ['Total Facilities', 'Jumlah Fasiliti'],
    'total_students' => ['Total Students', 'Jumlah Pelajar'],
    'available_reports' => ['Available Reports', 'Laporan Tersedia'],
    'supported_formats' => ['Supported Formats', 'Format Disokong'],
    'live_data' => ['Live Data', 'Data Sebenar'],
    'database_source' => [
        'All reports use actual database records.',
        'Semua laporan menggunakan rekod pangkalan data sebenar.'
    ],
    'records' => ['Records', 'Rekod'],
    'preview_note' => [
        'Showing the first 10 records. The exported report includes all matching records.',
        'Memaparkan 10 rekod pertama. Laporan eksport merangkumi semua rekod sepadan.'
    ],
    'no_records' => [
        'No records match the selected configuration.',
        'Tiada rekod sepadan dengan konfigurasi yang dipilih.'
    ],
    'invalid_configuration' => [
        'Invalid report configuration.',
        'Konfigurasi laporan tidak sah.'
    ],
    'analytics_reports' => [
        'Analytics Reports',
        'Laporan Analitik'
    ],
    'analytics_description' => [
        'Explore live activity charts and generate detailed period comparison reports from the Analytics workspace.',
        'Terokai carta aktiviti sebenar dan jana laporan perbandingan tempoh melalui ruang kerja Analitik.'
    ],
    'open_analytics' => ['Open Analytics', 'Buka Analitik'],
    'id' => ['ID', 'ID'],
    'facility_name' => ['Facility Name', 'Nama Fasiliti'],
    'block' => ['Block', 'Blok'],
    'room' => ['Room No.', 'No. Bilik'],
    'capacity' => ['Capacity', 'Kapasiti'],
    'fullname' => ['Full Name', 'Nama Penuh'],
    'matrix_no' => ['Matric No.', 'No. Matrik'],
    'email' => ['Email', 'E-mel'],
    'username' => ['Username', 'Nama Pengguna'],
    'total' => ['Total', 'Jumlah'],
    'percentage' => ['Percentage (%)', 'Peratusan (%)'],
    'not_available' => ['N/A', 'Tiada'],
    'load_error' => [
        'Unable to load report data.',
        'Data laporan tidak dapat dimuatkan.'
    ],
    'report_too_large' => [
        'This report is too large. Please apply more specific filters.',
        'Laporan terlalu besar. Sila gunakan penapis yang lebih khusus.'
    ],
    'confidential' => [
        'Student reports contain confidential information. Handle exported files responsibly.',
        'Laporan pelajar mengandungi maklumat sulit. Kendalikan fail eksport secara bertanggungjawab.'
    ],
    'loading' => [
        'Loading report...',
        'Memuatkan laporan...'
    ],
    'preview_error' => [
        'Unable to preview report. Please try again.',
        'Pratonton laporan gagal dimuatkan. Sila cuba lagi.'
    ],
    'preview_updated' => [
        'Report preview updated.',
        'Pratonton laporan dikemas kini.'
    ]
];

function rp(string $key): string
{
    global $reportTranslations, $language;

    return $reportTranslations[$key][
        $language === 'ms' ? 1 : 0
    ] ?? $key;
}

$adminPageTitle = rp('title');

// ==========================================
// HELPER FUNCTIONS
// ==========================================

function reportInput(
    string $key,
    string $default = ''
): string {
    $value = $_GET[$key] ?? $default;

    return is_string($value)
        ? trim($value)
        : $default;
}

function reportCourseName(string $course): string
{
    global $courses;

    return $courses[$course] ?? $course;
}

function reportValue(mixed $value): string
{
    if ($value === null || $value === '') {
        return rp('not_available');
    }

    return (string) $value;
}

function reportActivityLabel(
    string $label,
    string $group
): string {

    if ($group === 'keyword') {

        if ($label === 'no_keyword') {
            return rp('no_keyword');
        }

        if (str_starts_with($label, 'keyword:')) {
            return substr($label, 8);
        }

        return $label;
    }

    if (in_array(
        $label,
        ['unlinked', 'unmatched', 'unknown'],
        true
    )) {

        return rp($label);
    }

    if ($group === 'floor') {

        return at('level') . ' ' . $label;
    }

    if ($group === 'category') {

        return at('type_' . $label);
    }

    if ($group === 'course') {

        return $label === 'guest'
            ? rp('guest')
            : reportCourseName($label);
    }

    if (in_array(
        $group,
        [
            'source',
            'audience',
            'event_type',
            'search_type',
            'result',
            'route_preference',
            'location_method',
            'outcome',
            'role'
        ],
        true
    )) {

        return rp($label);
    }

    return $label;
}

function reportUrl(array $params = []): string
{
    global $language;

    return adminUrl('reports.php')
        . '?'
        . http_build_query(
            array_merge(
                ['lang' => $language],
                $params
            )
        );
}

// ==========================================
// REPORT TYPES
// ==========================================

$reportTypes = [
    'facility_report' => [
        'icon' => 'building-2',
        'description' => 'facility_description',
        'scope' => 'facility'
    ],
    'student_report' => [
        'icon' => 'users-round',
        'description' => 'student_description',
        'scope' => 'student'
    ],
    'facility_distribution' => [
        'icon' => 'chart-column',
        'description' => 'facility_distribution_description',
        'scope' => 'facility'
    ],
    'student_distribution' => [
        'icon' => 'chart-pie',
        'description' => 'student_distribution_description',
        'scope' => 'student'
    ]
];

$reportTypes += [

    'search_activity' => [
        'icon' => 'search',
        'description' => 'search_activity_description',
        'scope' => 'activity'
    ],

    'navigation_activity' => [
        'icon' => 'route',
        'description' => 'navigation_activity_description',
        'scope' => 'activity'
    ],

    'recognition_activity' => [
        'icon' => 'scan-line',
        'description' => 'recognition_activity_description',
        'scope' => 'activity'
    ],

    'student_engagement' => [
        'icon' => 'activity',
        'description' => 'student_engagement_description',
        'scope' => 'engagement'
    ],

    'registration_activity' => [
        'icon' => 'user-plus',
        'description' => 'registration_activity_description',
        'scope' => 'registration'
    ]
];

$liveReportDatasets = [

    'search_activity' => 'search',

    'navigation_activity' => 'route',

    'recognition_activity' => 'recognition',

    'student_engagement' => 'engagement',

    'registration_activity' => 'registrations'
];

$reportGroups = [];

$reportGroupOptions = [];

foreach ($liveReportDatasets as $reportKey => $datasetKey) {

    $reportGroups[$reportKey] =
        LiveAnalyticsExplorer::DATASETS[$datasetKey];

    $reportGroupOptions[$reportKey] = array_map(

        static fn(string $group): array => [

            'value' => $group,

            'label' => rp($group)

        ],

        $reportGroups[$reportKey]
    );
}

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

$courses = require __DIR__ . '/../config/courses.php';

// ==========================================
// DEFAULT VARIABLES
// ==========================================

$error = null;

$floors = [];
$floorNames = [];

$totalFacilities = 0;
$totalStudents = 0;

$headers = [];
$rows = [];
$metadata = [];

$reportToday = new DateTimeImmutable(
    'today',
    new DateTimeZone('Asia/Kuala_Lumpur')
);

$reportDefaultStart = $reportToday
    ->modify('-29 days')
    ->format('Y-m-d');

$reportDefaultEnd = $reportToday->format('Y-m-d');

$availableFacilities = [];

$facilityNames = [];

$activityTotal = null;

$filters = [
    'report' => reportInput('report', 'facility_report'),
    'floor' => reportInput('floor', '0'),
    'category' => reportInput('category', 'all'),
    'course' => reportInput('course', 'all'),
    'status' => reportInput('status', 'all'),
    'start' => reportInput(
        'start',
        $reportDefaultStart
    ),

    'end' => reportInput(
        'end',
        $reportDefaultEnd
    ),

    'group' => reportInput('group', 'date'),

    'facility' => reportInput('facility', '0'),

    'format' => reportInput('format', 'pdf')
];

$action = reportInput('action', 'preview');

$isAjax = reportInput('ajax') === '1'
    && $action === 'preview';

$maximumRows = 5000;

// ==========================================
// LOAD DATABASE INFORMATION
// ==========================================

try {

    $floors = $pdo->query(
        'SELECT floor_id, floor_no
         FROM floors
         ORDER BY floor_no ASC'
    )->fetchAll(PDO::FETCH_ASSOC);

    foreach ($floors as $floor) {

        $floorNames[(int) $floor['floor_id']] =
            at('level') . ' ' . $floor['floor_no'];
    }

    $availableFacilities =
        $liveExplorer->getFacilities();

    foreach ($availableFacilities as $facility) {

        $name = $language === 'ms'

            ? (
                $facility['facility_name_ms']
                ?: $facility['facility_name']
            )

            : $facility['facility_name'];

        $facilityNames[
            (int) $facility['facility_id']
        ] = $name;
    }

    $totalFacilities = (int) $pdo->query(
        'SELECT COUNT(*) FROM facilities'
    )->fetchColumn();

    $totalStudents = (int) $pdo->query(
        "SELECT COUNT(*)
         FROM students s
         INNER JOIN users u
             ON u.user_id = s.user_id
         WHERE u.role = 'student'"
    )->fetchColumn();

} catch (Throwable $exception) {

    error_log($exception->getMessage());

    $error = 'load_error';
}

// ==========================================
// VALIDATE REPORT CONFIGURATION
// ==========================================

$validFloorIds = array_map(
    static fn(array $floor): string =>
        (string) $floor['floor_id'],
    $floors
);

if (
    !array_key_exists($filters['report'], $reportTypes) ||
    !in_array(
        $filters['floor'],
        array_merge(['0'], $validFloorIds),
        true
    ) ||
    !in_array(
        $filters['category'],
        array_merge(['all'], $categories),
        true
    ) ||
    !in_array(
        $filters['course'],
        array_merge(['all'], array_keys($courses)),
        true
    ) ||
    !in_array(
        $filters['status'],
        ['all', 'active', 'inactive'],
        true
    ) ||
    !in_array(
        $filters['format'],
        ['csv', 'xlsx', 'pdf'],
        true
    ) ||
    !in_array(
        $action,
        ['preview', 'download'],
        true
    )
) {
    $error = $error ?? 'invalid_configuration';
}

$reportScope = $reportTypes[
    $filters['report']
]['scope'] ?? 'facility';

$liveDataset =
    $liveReportDatasets[$filters['report']] ?? null;

if ($liveDataset !== null) {

    if (!in_array(
        $filters['group'],
        $reportGroups[$filters['report']],
        true
    )) {

        $error = $error ?? 'invalid_configuration';
    }

    if ($liveDataset !== 'registrations') {

        $validFacilityIds = array_map(
            'strval',
            array_keys($facilityNames)
        );

        if (!in_array(
            $filters['facility'],
            array_merge(['0'], $validFacilityIds),
            true
        )) {

            $error = $error ?? 'invalid_configuration';
        }
    }
}

// ==========================================
// GENERATE REPORT DATA
// ==========================================

if ($error === null) {

    try {

        $conditions = [];
        $parameters = [];

        // FACILITY FILTERS

        if ($reportScope === 'facility') {

            if ($filters['floor'] !== '0') {

                $conditions[] = 'f.floor_id = :floor';

                $parameters['floor'] =
                    (int) $filters['floor'];
            }

            if ($filters['category'] !== 'all') {

                $conditions[] =
                    'f.facility_type = :category';

                $parameters['category'] =
                    $filters['category'];
            }
        }

        // STUDENT FILTERS

        if ($reportScope === 'student') {

            $conditions[] = "u.role = 'student'";

            if ($filters['course'] !== 'all') {

                $conditions[] = 's.course = :course';

                $parameters['course'] =
                    $filters['course'];
            }

            if ($filters['status'] !== 'all') {

                $conditions[] = 'u.is_active = :status';

                $parameters['status'] =
                    $filters['status'] === 'active'
                        ? 1
                        : 0;
            }
        }

        $where = $conditions
            ? ' WHERE ' . implode(' AND ', $conditions)
            : '';

        // ==================================
        // REPORT 1: FACILITY REPORT
        // ==================================

        if ($liveDataset !== null) {

            // ==================================
            // LIVE ANALYTICS REPORTS
            // ==================================

            $useFacilityFilters =
                $liveDataset !== 'registrations';

            $analyticsInput = [

                'dataset' => $liveDataset,

                'group' => $filters['group'],

                'start' => $filters['start'],

                'end' => $filters['end'],

                'floor' => $useFacilityFilters
                    ? $filters['floor']
                    : '0',

                'category' =>
                    $useFacilityFilters
                    && $filters['category'] !== 'all'
                        ? $filters['category']
                        : '',

                'facility' => $useFacilityFilters
                    ? $filters['facility']
                    : '0',

                'course' =>
                    $liveDataset === 'engagement'
                    && $filters['course'] !== 'all'
                        ? $filters['course']
                        : '',

                'chart' => 'bar',

                'sort' => in_array(
                    $filters['group'],
                    ['date', 'hour'],
                    true
                ) ? 'label' : 'desc',

                // Export all matching groups.
                'limit' => '0'
            ];

            $analysisFilters =
                $liveExplorer->normalize(
                    $analyticsInput
                );

            $analysis = $liveExplorer->analyze(
                $analysisFilters
            );

            if ($analysis['source'] !== 'live') {

                throw new RuntimeException(
                    'Unexpected report data source.'
                );
            }

            $activityTotal = (int) $analysis['total'];

            $headers = [

                rp($analysisFilters['group']),

                rp('total'),

                rp('percentage')
            ];

            foreach ($analysis['rows'] as $record) {

                $rows[] = [

                    reportActivityLabel(
                        (string) $record['label'],
                        $analysisFilters['group']
                    ),

                    (int) $record['value'],

                    (float) $record['percentage']
                ];
            }
        }

        elseif ($filters['report'] === 'facility_report') {

            $sql = "
                SELECT
                    f.facility_id,
                    f.facility_name,
                    f.facility_name_ms,
                    f.facility_type,
                    fl.floor_no,
                    f.block_code,
                    f.map_room_number,
                    f.capacity
                FROM facilities f
                INNER JOIN floors fl
                    ON fl.floor_id = f.floor_id
                {$where}
                ORDER BY
                    fl.floor_no ASC,
                    f.block_code ASC,
                    f.map_room_number ASC,
                    f.facility_name ASC
                LIMIT 5001
            ";

            $statement = $pdo->prepare($sql);

            $statement->execute($parameters);

            $records = $statement->fetchAll(
                PDO::FETCH_ASSOC
            );

            $headers = [
                rp('id'),
                rp('facility_name'),
                rp('category'),
                rp('floor'),
                rp('block'),
                rp('room'),
                rp('capacity')
            ];

            foreach ($records as $record) {

                $facilityName =
                    $language === 'ms'
                        ? (
                            $record['facility_name_ms']
                            ?: $record['facility_name']
                        )
                        : $record['facility_name'];

                $rows[] = [
                    (int) $record['facility_id'],
                    $facilityName,
                    at('type_' . $record['facility_type']),
                    at('level') . ' ' . $record['floor_no'],
                    reportValue($record['block_code']),
                    reportValue($record['map_room_number']),
                    $record['capacity'] === null
                        ? rp('not_available')
                        : (int) $record['capacity']
                ];
            }
        }

        // ==================================
        // REPORT 2: STUDENT REPORT
        // ==================================

        elseif ($filters['report'] === 'student_report') {

            $sql = "
                SELECT
                    s.student_id,
                    s.fullname,
                    s.matrix_no,
                    s.email,
                    s.course,
                    u.is_active
                FROM students s
                INNER JOIN users u
                    ON u.user_id = s.user_id
                {$where}
                ORDER BY s.fullname ASC
                LIMIT 5001
            ";

            $statement = $pdo->prepare($sql);

            $statement->execute($parameters);

            $records = $statement->fetchAll(
                PDO::FETCH_ASSOC
            );

            $headers = [
                rp('id'),
                rp('fullname'),
                rp('matrix_no'),
                rp('email'),
                rp('course'),
                rp('status')
            ];

            foreach ($records as $record) {

                $rows[] = [
                    (int) $record['student_id'],
                    $record['fullname'],
                    $record['matrix_no'],
                    $record['email'],
                    $record['course'],
                    (int) $record['is_active'] === 1
                        ? rp('active')
                        : rp('inactive')
                ];
            }
        }

        // ==================================
        // REPORT 3: FACILITY DISTRIBUTION
        // ==================================

        elseif (
            $filters['report'] === 'facility_distribution'
        ) {

            $sql = "
                SELECT
                    fl.floor_no,
                    f.facility_type,
                    COUNT(*) AS total
                FROM facilities f
                INNER JOIN floors fl
                    ON fl.floor_id = f.floor_id
                {$where}
                GROUP BY
                    fl.floor_no,
                    f.facility_type
                ORDER BY
                    fl.floor_no ASC,
                    total DESC
            ";

            $statement = $pdo->prepare($sql);

            $statement->execute($parameters);

            $records = $statement->fetchAll(
                PDO::FETCH_ASSOC
            );

            $grandTotal = array_sum(
                array_column($records, 'total')
            );

            $headers = [
                rp('floor'),
                rp('category'),
                rp('total'),
                rp('percentage')
            ];

            foreach ($records as $record) {

                $total = (int) $record['total'];

                $percentage = $grandTotal > 0
                    ? round(($total / $grandTotal) * 100, 2)
                    : 0;

                $rows[] = [
                    at('level') . ' ' . $record['floor_no'],
                    at('type_' . $record['facility_type']),
                    $total,
                    $percentage
                ];
            }
        }

        // ==================================
        // REPORT 4: STUDENT DISTRIBUTION
        // ==================================

        elseif (
            $filters['report'] === 'student_distribution'
        ) {

            $sql = "
                SELECT
                    s.course,
                    COUNT(*) AS total
                FROM students s
                INNER JOIN users u
                    ON u.user_id = s.user_id
                {$where}
                GROUP BY s.course
                ORDER BY total DESC, s.course ASC
            ";

            $statement = $pdo->prepare($sql);

            $statement->execute($parameters);

            $records = $statement->fetchAll(
                PDO::FETCH_ASSOC
            );

            $grandTotal = array_sum(
                array_column($records, 'total')
            );

            $headers = [
                rp('course'),
                rp('total'),
                rp('percentage')
            ];

            foreach ($records as $record) {

                $total = (int) $record['total'];

                $percentage = $grandTotal > 0
                    ? round(($total / $grandTotal) * 100, 2)
                    : 0;

                $rows[] = [
                    $record['course']
                        . ' - '
                        . reportCourseName($record['course']),
                    $total,
                    $percentage
                ];
            }
        }

        // ==================================
        // REPORT SIZE VALIDATION
        // ==================================

        if (count($rows) > $maximumRows) {

            $error = 'report_too_large';

            $rows = [];
        }

        // ==================================
        // REPORT METADATA
        // ==================================

        $metadata = [
            rp('report_type') => rp($filters['report']),
            ($language === 'ms' ? 'Sumber Data' : 'Data Source') => ($language === 'ms' ? 'Pangkalan Data Sebenar' : 'Live Database'),
            rp('records') => count($rows)
        ];

        if ($liveDataset !== null) {

            $metadata[rp('start')] =
                $filters['start'];

            $metadata[rp('end')] =
                $filters['end'];

            $metadata[rp('group')] =
                rp($filters['group']);

            $metadata[
                rp(
                    $liveDataset === 'registrations'
                        ? 'total_accounts'
                        : 'total_activities'
                )
            ] = (string) ($activityTotal ?? 0);

            if ($liveDataset !== 'registrations') {

                $metadata[rp('floor')] =
                    $filters['floor'] === '0'
                        ? rp('all_floors')
                        : $floorNames[
                            (int) $filters['floor']
                        ];

                $metadata[rp('category')] =
                    $filters['category'] === 'all'
                        ? rp('all_categories')
                        : at(
                            'type_' . $filters['category']
                        );

                $metadata[rp('facility')] =
                    $filters['facility'] === '0'
                        ? rp('all_facilities')
                        : $facilityNames[
                            (int) $filters['facility']
                        ];
            }

            if ($liveDataset === 'engagement') {

                $metadata[rp('course')] =
                    $filters['course'] === 'all'
                        ? rp('all_courses')
                        : reportCourseName(
                            $filters['course']
                        );
            }

            $metadata[rp('report_scope_note')] = rp(
                $liveDataset === 'registrations'
                    ? 'registration_notice'
                    : 'activity_notice'
            );
        }

        if ($reportScope === 'facility') {

            $metadata[rp('floor')] =
                $filters['floor'] === '0'
                    ? rp('all_floors')
                    : $floorNames[(int) $filters['floor']];

            $metadata[rp('category')] =
                $filters['category'] === 'all'
                    ? rp('all_categories')
                    : at('type_' . $filters['category']);
        }

        if ($reportScope === 'student') {

            $metadata[rp('course')] =
                $filters['course'] === 'all'
                    ? rp('all_courses')
                    : reportCourseName($filters['course']);

            $metadata[rp('status')] =
                $filters['status'] === 'all'
                    ? rp('all_statuses')
                    : rp($filters['status']);

            $metadata[($language === 'ms' ? 'Klasifikasi' : 'Classification')] =
                ($language === 'ms' ? 'Sulit - Kegunaan Dalaman' : 'Confidential - Internal Use');
        }

    } catch (InvalidArgumentException $exception) {

        $error = in_array(

            $exception->getMessage(),

            [
                'invalid_date',
                'invalid_range',
                'future_date',
                'range_too_long'
            ],

            true

        ) ? $exception->getMessage()
          : 'invalid_configuration';

        $rows = [];

        $activityTotal = null;

    } catch (Throwable $exception) {

        error_log($exception->getMessage());

        $error = 'load_error';

        $rows = [];

        $activityTotal = null;
    }
}

// ==========================================
// AJAX RESPONSE
// ==========================================

$activitySummary =
    $activityTotal !== null && $error === null

        ? number_format($activityTotal)
            . ' '
            . rp(
                $liveDataset === 'registrations'
                    ? 'matching_accounts'
                    : 'matching_events'
            )

        : '';

if ($isAjax) {

    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');

    if ($error !== null) {

        http_response_code(
            $error === 'load_error' ? 500 : 422
        );

        echo json_encode([
            'success' => false,
            'message' => rp($error)
        ], JSON_INVALID_UTF8_SUBSTITUTE);

        exit;
    }

    echo json_encode([
        'success' => true,
        'report' => $filters['report'],
        'report_title' => rp($filters['report']),
        'scope' => $reportScope,
        'filters' => $filters,
        'headers' => $headers,
        'rows' => array_slice($rows, 0, 10),
        'total' => count($rows),
        'total_formatted' => number_format(count($rows)),

        'activity_summary' => $activitySummary,
        'total_facilities' => number_format($totalFacilities),
        'total_students' => number_format($totalStudents),
        'message' => rp('preview_updated')
    ], JSON_INVALID_UTF8_SUBSTITUTE);

    exit;
}

// ==========================================
// DOWNLOAD REPORT
// ==========================================

if ($action === 'download') {

    if ($error !== null) {

        http_response_code(400);

        exit(rp($error));
    }

    require_once __DIR__
        . '/services/ReportExportService.php';

    $today = new DateTimeImmutable(
        'now',
        new DateTimeZone('Asia/Kuala_Lumpur')
    );

    $filename = 'ftmk-wayfinder-'
        . str_replace('_', '-', $filters['report'])
        . '-'
        . $today->format('Y-m-d');

    // Protect user-controlled spreadsheet values
    // against formula interpretation.

    if (in_array(
        $filters['format'],
        ['csv', 'xlsx'],
        true
    )) {

        foreach ($rows as &$exportRow) {

            foreach ($exportRow as &$cell) {

                if (
                    is_string($cell)
                    &&
                    preg_match(
                        '/^[\p{Z}\x00-\x20]*[=+\-@＝＋－＠]|^[\t\r\n]/u',
                        $cell
                    ) === 1
                ) {

                    $cell = "'" . $cell;
                }
            }

            unset($cell);
        }

        unset($exportRow);
    }

    ReportExportService::download(
        $filters['format'],
        $filename,
        APP_NAME . ' ' . rp($filters['report']),
        $metadata,
        $headers,
        $rows
    );

    exit;
}

// ==========================================
// SUMMARY CARDS
// ==========================================

$summaryCards = [
    [
        'id' => 'report-total-types',
        'label' => rp('available_reports'),
        'value' => count($reportTypes),
        'icon' => 'files'
    ],
    [
        'id' => 'report-total-facilities',
        'label' => rp('total_facilities'),
        'value' => $totalFacilities,
        'icon' => 'building-2'
    ],
    [
        'id' => 'report-total-students',
        'label' => rp('total_students'),
        'value' => $totalStudents,
        'icon' => 'users-round'
    ],
    [
        'id' => 'report-total-formats',
        'label' => rp('supported_formats'),
        'value' => 3,
        'icon' => 'download'
    ]
];

require __DIR__ . '/includes/header.php';

?>

<!-- ======================================
     REPORT PAGE STYLES
======================================= -->

<style>

.report-centre-card {
    display: block;
    text-decoration: none;
    color: var(--admin-text);
    transition:
        border-color .2s ease,
        background-color .2s ease;
    cursor: pointer;
}

.report-centre-card:hover {
    border-color: #FAB61A;
}

.report-centre-card.is-selected {
    border-color: #FAB61A;
}

.report-card-indicator {
    width: 20px;
    height: 20px;
    color: var(--admin-muted);
}

.report-centre-card.is-selected .report-card-indicator {
    color: #FAB61A;
}

.report-filter-section[hidden],
#student-report-notice[hidden],
#report-error[hidden],
#report-preview-note[hidden],
#report-loading[hidden] {
    display: none !important;
}

.report-preview-panel {
    position: relative;
    min-height: 220px;
}

.report-preview-panel.is-loading {
    opacity: .55;
    pointer-events: none;
}

.report-preview-panel {
    transition: opacity .18s ease;
}

.report-loading {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    font-weight: 500;
    color: var(--admin-muted);
}

.report-spinner {
    width: 16px;
    height: 16px;
    border: 2px solid var(--admin-border);
    border-top-color: #FAB61A;
    border-radius: 50%;
    animation: report-spin .7s linear infinite;
}

@keyframes report-spin {
    to {
        transform: rotate(360deg);
    }
}

.report-action-button:disabled {
    opacity: .6;
    cursor: wait;
}

.report-action-row {
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-end;
    align-items: center;
    gap: 12px;
    margin-top: 24px;
}

.report-preview-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.report-preview-status {
    display: flex;
    align-items: center;
    gap: 12px;
}

@media (max-width: 640px) {

    .report-action-row {
        align-items: stretch;
    }

    .report-action-row .admin-btn {
        flex: 1;
    }

}

@media (prefers-reduced-motion: reduce) {

    .report-centre-card,
    .report-preview-panel {
        transition: none;
    }

}

</style>

<!-- ======================================
     PAGE HEADING
======================================= -->

<section class="admin-dashboard-heading">

    <div>

        <p class="admin-eyebrow">
            <?= e(APP_NAME) ?> · <?= e(at('insights')) ?>
        </p>

        <h1 class="admin-page-title">
            <?= e(rp('title')) ?>
        </h1>

        <p class="admin-page-description">
            <?= e(rp('description')) ?>
        </p>

    </div>

    <span class="analytics-source live">

        <i data-lucide="database"></i>

        <?= e(rp('live_data')) ?>

    </span>

</section>

<!-- DATABASE NOTICE -->

<div class="admin-dev-notice">

    <i data-lucide="info"></i>

    <?= e(rp('database_source')) ?>

</div>

<!-- ======================================
     SUMMARY CARDS
======================================= -->

<section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">

    <?php foreach ($summaryCards as $card): ?>

        <article class="admin-card">

            <div class="admin-stat-icon">

                <i data-lucide="<?= e($card['icon']) ?>"></i>

            </div>

            <p class="admin-muted text-sm mt-4">

                <?= e($card['label']) ?>

            </p>

            <h2
                class="admin-stat-value"
                id="<?= e($card['id']) ?>"
            >

                <?= number_format($card['value']) ?>

            </h2>

        </article>

    <?php endforeach; ?>

</section>

<!-- ======================================
     REPORT CENTRE
======================================= -->

<section class="mb-6">

    <h2 class="admin-card-title mb-4">

        <?= e(rp('centre')) ?>

    </h2>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

        <?php foreach ($reportTypes as $key => $report): ?>

            <a
                href="<?= e(reportUrl([
                    'report' => $key,
                    'format' => $filters['format']
                ])) ?>"
                data-report-card="<?= e($key) ?>"
                class="admin-card report-centre-card <?= $filters['report'] === $key ? 'is-selected' : '' ?>"
                <?= $filters['report'] === $key
                    ? 'aria-current="true"'
                    : '' ?>
            >

                <div class="flex items-center justify-between mb-4">

                    <div class="admin-stat-icon">

                        <i data-lucide="<?= e($report['icon']) ?>"></i>

                    </div>

                    <span class="report-card-indicator">

                        <i data-lucide="<?= $filters['report'] === $key
                            ? 'circle-check'
                            : 'arrow-up-right' ?>"></i>

                    </span>

                </div>

                <h3 class="font-semibold text-sm mb-2">

                    <?= e(rp($key)) ?>

                </h3>

                <p class="admin-muted text-xs leading-relaxed">

                    <?= e(rp($report['description'])) ?>

                </p>

            </a>

        <?php endforeach; ?>

    </div>

</section>

<!-- ======================================
     REPORT CONFIGURATION
======================================= -->

<section class="admin-card mb-6">

    <div class="admin-card-header">

        <div class="flex items-center gap-3">

            <i data-lucide="sliders-horizontal"></i>

            <h2 class="admin-card-title">

                <?= e(rp('configuration')) ?>

            </h2>

        </div>

    </div>

    <form
        method="GET"
        action="<?= e(adminUrl('reports.php')) ?>"
        id="report-form"
        class="mt-5"
    >

        <input
            type="hidden"
            name="lang"
            value="<?= e($language) ?>"
        >

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

            <!-- REPORT TYPE -->

            <div>

                <label
                    for="report-type"
                    class="admin-field-label"
                >

                    <?= e(rp('report_type')) ?>

                </label>

                <select
                    name="report"
                    id="report-type"
                    class="admin-select w-full"
                >

                    <?php foreach ($reportTypes as $key => $report): ?>

                        <option
                            value="<?= e($key) ?>"
                            data-scope="<?= e($report['scope']) ?>"
                            <?= $filters['report'] === $key
                                ? 'selected'
                                : '' ?>
                        >

                            <?= e(rp($key)) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <!-- EXPORT FORMAT -->

            <div>

                <label
                    for="report-format"
                    class="admin-field-label"
                >

                    <?= e(rp('format')) ?>

                </label>

                <select
                    name="format"
                    id="report-format"
                    class="admin-select w-full"
                >

                    <option
                        value="pdf"
                        <?= $filters['format'] === 'pdf'
                            ? 'selected' : '' ?>
                    >
                        <?= $language === 'ms' ? 'Dokumen PDF (.pdf)' : 'PDF Document (.pdf)' ?>
                    </option>

                    <option
                        value="xlsx"
                        <?= $filters['format'] === 'xlsx'
                            ? 'selected' : '' ?>
                    >
                        Microsoft Excel (.xlsx)
                    </option>

                    <option
                        value="csv"
                        <?= $filters['format'] === 'csv'
                            ? 'selected' : '' ?>
                    >
                        <?= $language === 'ms' ? 'Fail CSV (.csv)' : 'CSV File (.csv)' ?>
                    </option>

                </select>

            </div>

        </div>

        <!-- LIVE ACTIVITY REPORT FILTERS -->

        <div
            id="activity-report-filters"
            class="report-filter-section grid grid-cols-1 md:grid-cols-3 gap-4 mt-4"
            <?= $liveDataset === null ? 'hidden' : '' ?>
        >

            <div>

                <label
                    for="report-start"
                    class="admin-field-label"
                >
                    <?= e(rp('start')) ?>
                </label>

                <input
                    type="date"
                    name="start"
                    id="report-start"
                    class="admin-input w-full"
                    value="<?= e($filters['start']) ?>"
                    max="<?= e($reportDefaultEnd) ?>"
                    required
                >

            </div>

            <div>

                <label
                    for="report-end"
                    class="admin-field-label"
                >
                    <?= e(rp('end')) ?>
                </label>

                <input
                    type="date"
                    name="end"
                    id="report-end"
                    class="admin-input w-full"
                    value="<?= e($filters['end']) ?>"
                    max="<?= e($reportDefaultEnd) ?>"
                    required
                >

            </div>

            <div>

                <label
                    for="report-group"
                    class="admin-field-label"
                >
                    <?= e(rp('group')) ?>
                </label>

                <select
                    name="group"
                    id="report-group"
                    class="admin-select w-full"
                >

                    <?php foreach (
                        $reportGroups[$filters['report']] ?? []
                        as $group
                    ): ?>

                        <option
                            value="<?= e($group) ?>"
                            <?= $filters['group'] === $group
                                ? 'selected' : '' ?>
                        >

                            <?= e(rp($group)) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

        </div>

        <div
            id="activity-report-notice"
            class="report-filter-section admin-dev-notice mt-5"
            <?= in_array(
                $reportScope,
                ['activity', 'engagement'],
                true
            ) ? '' : 'hidden' ?>
        >

            <i data-lucide="info"></i>

            <?= e(rp('activity_notice')) ?>

        </div>

        <!-- FACILITY FILTERS -->

        <div
            id="facility-report-filters"
            class="report-filter-section grid grid-cols-1 md:grid-cols-2 gap-4 mt-4"
            <?= !in_array(
                $reportScope,
                ['facility', 'activity', 'engagement'],
                true
            ) ? 'hidden' : '' ?>
        >

            <div>

                <label
                    for="report-floor"
                    class="admin-field-label"
                >

                    <?= e(rp('floor')) ?>

                </label>

                <select
                    name="floor"
                    id="report-floor"
                    class="admin-select w-full"
                >

                    <option value="0">

                        <?= e(rp('all_floors')) ?>

                    </option>

                    <?php foreach ($floors as $floor): ?>

                        <option
                            value="<?= (int) $floor['floor_id'] ?>"
                            <?= $filters['floor'] === (string) $floor['floor_id']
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
                    for="report-category"
                    class="admin-field-label"
                >

                    <?= e(rp('category')) ?>

                </label>

                <select
                    name="category"
                    id="report-category"
                    class="admin-select w-full"
                >

                    <option value="all">

                        <?= e(rp('all_categories')) ?>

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

            <div
                id="report-facility-field"
                class="report-filter-section"
                <?= in_array(
                    $reportScope,
                    ['activity', 'engagement'],
                    true
                ) ? '' : 'hidden' ?>
            >

                <label
                    for="report-facility"
                    class="admin-field-label"
                >

                    <?= e(rp('facility')) ?>

                </label>

                <select
                    name="facility"
                    id="report-facility"
                    class="admin-select w-full"
                >

                    <option value="0">

                        <?= e(rp('all_facilities')) ?>

                    </option>

                    <?php foreach (
                        $availableFacilities as $facility
                    ): ?>

                        <option
                            value="<?= (int) $facility['facility_id'] ?>"
                            data-floor="<?= (int) $facility['floor_id'] ?>"
                            data-category="<?= e($facility['facility_type']) ?>"
                            <?= $filters['facility'] ===
                                (string) $facility['facility_id']
                                    ? 'selected' : '' ?>
                        >

                            <?= e(
                                $facilityNames[
                                    (int) $facility['facility_id']
                                ]
                            ) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

        </div>

        <!-- STUDENT FILTERS -->

        <div
            id="student-report-filters"
            class="report-filter-section grid grid-cols-1 md:grid-cols-2 gap-4 mt-4"
            <?= !in_array(
                $reportScope,
                ['student', 'engagement'],
                true
            ) ? 'hidden' : '' ?>
        >

            <div>

                <label
                    for="report-course"
                    class="admin-field-label"
                >

                    <?= e(rp('course')) ?>

                </label>

                <select
                    name="course"
                    id="report-course"
                    class="admin-select w-full"
                >

                    <option value="all">

                        <?= e(rp('all_courses')) ?>

                    </option>

                    <?php foreach ($courses as $code => $name): ?>

                        <option
                            value="<?= e($code) ?>"
                            <?= $filters['course'] === $code
                                ? 'selected' : '' ?>
                        >

                            <?= e($code . ' - ' . $name) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div
                id="report-status-field"
                class="report-filter-section"
                <?= $reportScope !== 'student'
                    ? 'hidden' : '' ?>
            >

                <label
                    for="report-status"
                    class="admin-field-label"
                >

                    <?= e(rp('status')) ?>

                </label>

                <select
                    name="status"
                    id="report-status"
                    class="admin-select w-full"
                >

                    <option value="all">

                        <?= e(rp('all_statuses')) ?>

                    </option>

                    <option
                        value="active"
                        <?= $filters['status'] === 'active'
                            ? 'selected' : '' ?>
                    >

                        <?= e(rp('active')) ?>

                    </option>

                    <option
                        value="inactive"
                        <?= $filters['status'] === 'inactive'
                            ? 'selected' : '' ?>
                    >

                        <?= e(rp('inactive')) ?>

                    </option>

                </select>

            </div>

        </div>

        <!-- CONFIDENTIALITY NOTICE -->

        <div
            id="student-report-notice"
            class="admin-dev-notice mt-5"
            <?= $reportScope !== 'student' ? 'hidden' : '' ?>
        >

            <i data-lucide="shield-alert"></i>

            <?= e(rp('confidential')) ?>

        </div>

        <!-- FORM ACTIONS -->

        <div class="report-action-row">

            <a
                href="<?= e(reportUrl()) ?>"
                id="report-reset"
                class="admin-btn"
            >

                <i data-lucide="rotate-ccw"></i>

                <?= e(rp('reset')) ?>

            </a>

            <button
                type="submit"
                name="action"
                value="preview"
                id="report-preview-button"
                class="admin-btn report-action-button"
            >

                <i data-lucide="eye"></i>

                <?= e(rp('preview')) ?>

            </button>

            <button
                type="submit"
                name="action"
                value="download"
                id="report-download-button"
                class="admin-btn admin-btn-primary report-action-button"
            >

                <i data-lucide="download"></i>

                <?= e(rp('generate')) ?>

            </button>

        </div>

    </form>

</section>

<!-- ======================================
     REPORT ERROR
======================================= -->

<div
    id="report-error"
    class="admin-alert error mb-6"
    role="alert"
    <?= $error === null ? 'hidden' : '' ?>
>

    <?= $error !== null ? e(rp($error)) : '' ?>

</div>

<!-- ======================================
     REPORT PREVIEW
======================================= -->

<section
    class="admin-card mb-6 report-preview-panel"
    id="report-preview-panel"
    aria-busy="false"
>

    <div class="admin-card-header report-preview-header">

        <div>

            <h2 class="admin-card-title">

                <?= e(rp('report_preview')) ?>

            </h2>

            <p
                class="admin-card-description"
                id="report-preview-title"
            >

                <?= e(rp($filters['report'])) ?>

            </p>

        </div>

        <div class="report-preview-status">

            <span
                class="report-loading"
                id="report-loading"
                role="status"
                hidden
            >

                <span class="report-spinner"></span>

                <?= e(rp('loading')) ?>

            </span>

            <span
                class="admin-category-tag"
                id="report-record-count"
                aria-live="polite"
            >

                <?= number_format(count($rows)) ?>
                <?= e(rp('records')) ?>

                <?php if ($activitySummary !== ''): ?>

                    · <?= e($activitySummary) ?>

                <?php endif; ?>

            </span>

        </div>

    </div>

    <div class="admin-table-wrapper mt-5">

        <table class="admin-table">

            <thead id="report-table-head">

                <tr>

                    <?php foreach ($headers as $header): ?>

                        <th>

                            <?= e($header) ?>

                        </th>

                    <?php endforeach; ?>

                </tr>

            </thead>

            <tbody id="report-table-body">

                <?php foreach (array_slice($rows, 0, 10) as $row): ?>

                    <tr>

                        <?php foreach ($row as $cell): ?>

                            <td>

                                <?= e((string) $cell) ?>

                            </td>

                        <?php endforeach; ?>

                    </tr>

                <?php endforeach; ?>

                <?php if (!$rows): ?>

                    <tr>

                        <td colspan="<?= max(1, count($headers)) ?>">

                            <div class="admin-empty-state">

                                <i data-lucide="file-search"></i>

                                <?= e(rp('no_records')) ?>

                            </div>

                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <p
        class="admin-field-hint mt-4"
        id="report-preview-note"
        <?= count($rows) <= 10 ? 'hidden' : '' ?>
    >

        <?= e(rp('preview_note')) ?>

    </p>

</section>

<!-- ======================================
     ANALYTICS REPORTS SHORTCUT
======================================= -->

<section class="admin-card">

    <div class="flex flex-wrap items-center justify-between gap-4">

        <div class="flex items-center gap-4">

            <div class="admin-stat-icon">

                <i data-lucide="chart-no-axes-combined"></i>

            </div>

            <div>

                <h2 class="admin-card-title">

                    <?= e(rp('analytics_reports')) ?>

                </h2>

                <p class="admin-card-description mt-2">

                    <?= e(rp('analytics_description')) ?>

                </p>

            </div>

        </div>

        <a
            href="<?= e(
                adminUrl('analytics.php')
                . '?lang='
                . urlencode($language)
            ) ?>"
            class="admin-btn"
        >

            <?= e(rp('open_analytics')) ?>

            <i data-lucide="arrow-right"></i>

        </a>

    </div>

</section>

<!-- ======================================
     REPORT JAVASCRIPT
======================================= -->

<script>

document.addEventListener('DOMContentLoaded', () => {

    // ==========================================
    // ELEMENTS
    // ==========================================

    const form = document.getElementById('report-form');

    const reportType = document.getElementById('report-type');

    const reportFormat = document.getElementById('report-format');

    const floor = document.getElementById('report-floor');

    const category = document.getElementById('report-category');

    const course = document.getElementById('report-course');

    const status = document.getElementById('report-status');

    const liveStart = document.getElementById(
        'report-start'
    );

    const liveEnd = document.getElementById(
        'report-end'
    );

    const liveGroup = document.getElementById(
        'report-group'
    );

    const liveFilters = document.getElementById(
        'activity-report-filters'
    );

    const activityNotice = document.getElementById(
        'activity-report-notice'
    );

    const facility = document.getElementById(
        'report-facility'
    );

    const facilityField = document.getElementById(
        'report-facility-field'
    );

    const statusField = document.getElementById(
        'report-status-field'
    );

    const facilityFilters = document.getElementById(
        'facility-report-filters'
    );

    const studentFilters = document.getElementById(
        'student-report-filters'
    );

    const studentNotice = document.getElementById(
        'student-report-notice'
    );

    const reportCards = document.querySelectorAll(
        '[data-report-card]'
    );

    const resetButton = document.getElementById(
        'report-reset'
    );

    const previewButton = document.getElementById(
        'report-preview-button'
    );

    const downloadButton = document.getElementById(
        'report-download-button'
    );

    const previewPanel = document.getElementById(
        'report-preview-panel'
    );

    const previewTitle = document.getElementById(
        'report-preview-title'
    );

    const recordCount = document.getElementById(
        'report-record-count'
    );

    const tableHead = document.getElementById(
        'report-table-head'
    );

    const tableBody = document.getElementById(
        'report-table-body'
    );

    const previewNote = document.getElementById(
        'report-preview-note'
    );

    const loadingIndicator = document.getElementById(
        'report-loading'
    );

    const errorBox = document.getElementById(
        'report-error'
    );

    const totalFacilities = document.getElementById(
        'report-total-facilities'
    );

    const totalStudents = document.getElementById(
        'report-total-students'
    );

    if (!form || !reportType) {
        return;
    }

    // ==========================================
    // TRANSLATIONS
    // ==========================================

    const translations = <?= json_encode([
        'records' => rp('records'),
        'noRecords' => rp('no_records'),
        'previewError' => rp('preview_error')
    ], JSON_HEX_TAG
        | JSON_HEX_AMP
        | JSON_HEX_APOS
        | JSON_HEX_QUOT
        | JSON_INVALID_UTF8_SUBSTITUTE) ?>;

    const liveGroupOptions = <?= json_encode(
        $reportGroupOptions,
        JSON_HEX_TAG
        | JSON_HEX_AMP
        | JSON_HEX_APOS
        | JSON_HEX_QUOT
        | JSON_INVALID_UTF8_SUBSTITUTE
    ) ?>;

    const liveDefaults = <?= json_encode([
        'start' => $reportDefaultStart,
        'end' => $reportDefaultEnd
    ], JSON_HEX_TAG
        | JSON_HEX_AMP
        | JSON_HEX_APOS
        | JSON_HEX_QUOT
        | JSON_INVALID_UTF8_SUBSTITUTE) ?>;

    let activeRequest = null;

    // ==========================================
    // LUCIDE ICONS
    // ==========================================

    function refreshIcons() {

        if (
            window.lucide &&
            typeof window.lucide.createIcons === 'function'
        ) {

            try {

                window.lucide.createIcons();

            } catch (error) {

                console.warn('Lucide icon error:', error);
            }
        }
    }

    // ==========================================
    // UPDATE REPORT FILTERS
    // ==========================================

    function toggleSection(section, visible) {

        if (!section) {
            return;
        }

        section.hidden = !visible;

        section.querySelectorAll(
            'input, select, textarea'
        ).forEach(element => {

            element.disabled = !visible;

        });
    }

    function updateFacilityOptions() {

        Array.from(facility.options).forEach(option => {

            if (option.value === '0') {
                return;
            }

            const floorMatches =
                floor.value === '0'
                || option.dataset.floor === floor.value;

            const categoryMatches =
                category.value === 'all'
                || option.dataset.category === category.value;

            const visible =
                floorMatches && categoryMatches;

            option.hidden = !visible;

            option.disabled = !visible;
        });

        if (facility.selectedOptions[0]?.disabled) {

            facility.value = '0';
        }
    }

    floor.addEventListener(
        'change',
        updateFacilityOptions
    );

    category.addEventListener(
        'change',
        updateFacilityOptions
    );

    function updateReportFilters() {

        const selectedOption =
            reportType.options[reportType.selectedIndex];

        const scope =
            selectedOption?.dataset.scope || 'facility';

        const isActivity = [
            'activity',
            'engagement'
        ].includes(scope);

        const isLive =
            isActivity || scope === 'registration';

        // Original facility filters are retained.

        toggleSection(
            facilityFilters,
            scope === 'facility' || isActivity
        );

        toggleSection(
            facilityField,
            isActivity
        );

        // Existing student filters are reused
        // for course-based engagement analysis.

        toggleSection(
            studentFilters,
            scope === 'student'
                || scope === 'engagement'
        );

        toggleSection(
            statusField,
            scope === 'student'
        );

        toggleSection(
            studentNotice,
            scope === 'student'
        );

        toggleSection(
            liveFilters,
            isLive
        );

        toggleSection(
            activityNotice,
            isActivity
        );

        // Rebuild grouping choices dynamically.

        const previousGroup = liveGroup.value;

        const options =
            liveGroupOptions[reportType.value] || [];

        liveGroup.replaceChildren();

        options.forEach(item => {

            liveGroup.add(
                new Option(item.label, item.value)
            );
        });

        if (options.some(
            item => item.value === previousGroup
        )) {

            liveGroup.value = previousGroup;
        }

        updateFacilityOptions();
    }

    // ==========================================
    // UPDATE REPORT CARDS
    // ==========================================

    function updateReportCards() {

        reportCards.forEach(card => {

            const selected =
                card.dataset.reportCard === reportType.value;

            card.classList.toggle(
                'is-selected',
                selected
            );

            if (selected) {

                card.setAttribute(
                    'aria-current',
                    'true'
                );

            } else {

                card.removeAttribute('aria-current');
            }

            const indicator = card.querySelector(
                '.report-card-indicator'
            );

            if (indicator) {

                const icon = document.createElement('i');

                icon.setAttribute(
                    'data-lucide',
                    selected
                        ? 'circle-check'
                        : 'arrow-up-right'
                );

                indicator.replaceChildren(icon);
            }

        });

        refreshIcons();
    }

    // ==========================================
    // LOADING STATE
    // ==========================================

    function setLoading(loading) {

        previewPanel.classList.toggle(
            'is-loading',
            loading
        );

        previewPanel.setAttribute(
            'aria-busy',
            loading ? 'true' : 'false'
        );

        loadingIndicator.hidden = !loading;

        previewButton.disabled = loading;

        downloadButton.disabled = loading;
    }

    // ==========================================
    // ERROR HANDLING
    // ==========================================

    function showError(message) {

        errorBox.textContent = message;

        errorBox.hidden = false;
    }

    function hideError() {

        errorBox.textContent = '';

        errorBox.hidden = true;
    }

    // ==========================================
    // CLEAR REPORT FILTERS
    // ==========================================

    function clearFilters() {

        floor.value = '0';

        category.value = 'all';

        course.value = 'all';

        status.value = 'all';

        facility.value = '0';

        liveStart.value = liveDefaults.start;

        liveEnd.value = liveDefaults.end;

        liveGroup.value = '';
    }

    // ==========================================
    // BUILD REQUEST URL
    // ==========================================

    function buildReportUrl(ajax = false) {

        // Use the actual current page path.
        // Avoid relying on the generated base URL.

        const url = new URL(
            window.location.pathname,
            window.location.origin
        );

        const formData = new FormData(form);

        const parameters = new URLSearchParams(formData);

        parameters.set('action', 'preview');

        if (ajax) {

            parameters.set('ajax', '1');

        } else {

            parameters.delete('ajax');
        }

        url.search = parameters.toString();

        return url;
    }

    // ==========================================
    // UPDATE PREVIEW TABLE
    // ==========================================

    function renderReport(data) {

        previewTitle.textContent = data.report_title;

        recordCount.textContent =
            data.total_formatted
            + ' '
            + translations.records
            + (
                data.activity_summary

                    ? ' · ' + data.activity_summary

                    : ''
            );

        totalFacilities.textContent =
            data.total_facilities;

        totalStudents.textContent =
            data.total_students;

        // TABLE HEADERS

        const headerRow = document.createElement('tr');

        data.headers.forEach(header => {

            const th = document.createElement('th');

            th.textContent = header;

            headerRow.appendChild(th);

        });

        tableHead.replaceChildren(headerRow);

        // TABLE ROWS

        const fragment = document.createDocumentFragment();

        if (data.rows.length > 0) {

            data.rows.forEach(row => {

                const tr = document.createElement('tr');

                row.forEach(value => {

                    const td = document.createElement('td');

                    td.textContent =
                        value === null
                            ? ''
                            : String(value);

                    tr.appendChild(td);

                });

                fragment.appendChild(tr);

            });

        } else {

            const tr = document.createElement('tr');

            const td = document.createElement('td');

            td.colSpan = Math.max(
                1,
                data.headers.length
            );

            const emptyState = document.createElement('div');

            emptyState.className = 'admin-empty-state';

            const icon = document.createElement('i');

            icon.setAttribute(
                'data-lucide',
                'file-search'
            );

            const message = document.createElement('span');

            message.textContent = translations.noRecords;

            emptyState.appendChild(icon);

            emptyState.appendChild(message);

            td.appendChild(emptyState);

            tr.appendChild(td);

            fragment.appendChild(tr);
        }

        tableBody.replaceChildren(fragment);

        previewNote.hidden = data.total <= 10;

        refreshIcons();
    }

    // ==========================================
    // LOAD REPORT USING AJAX
    // ==========================================

    async function loadReport() {

        // Cancel previous request if the user
        // changes report type before it completes.

        if (activeRequest) {

            activeRequest.abort();
        }

        const controller = new AbortController();

        activeRequest = controller;

        const requestUrl = buildReportUrl(true);

        const displayUrl = buildReportUrl(false);

        hideError();

        setLoading(true);

        try {

            const response = await fetch(
                requestUrl.toString(),
                {
                    method: 'GET',
                    credentials: 'same-origin',
                    cache: 'no-store',
                    signal: controller.signal,
                    headers: {
                        'Accept': 'application/json'
                    }
                }
            );

            const responseText = await response.text();

            let data;

            try {

                data = JSON.parse(responseText);

            } catch (parseError) {

                console.error(
                    'Invalid report response:',
                    responseText
                );

                throw new Error(
                    translations.previewError
                    + ' (HTTP '
                    + response.status
                    + ')'
                );
            }

            if (!response.ok || data.success !== true) {

                throw new Error(
                    data.message
                    || translations.previewError
                );
            }

            if (
                !Array.isArray(data.headers) ||
                !Array.isArray(data.rows)
            ) {

                throw new Error(
                    translations.previewError
                );
            }

            if (activeRequest !== controller) {
                return;
            }

            // Update only the report preview.
            // No page reload or HTML replacement.

            renderReport(data);

            // Update the URL without navigation.

            window.history.replaceState(
                window.history.state,
                '',
                displayUrl.toString()
            );

        } catch (error) {

            if (
                error.name === 'AbortError' ||
                activeRequest !== controller
            ) {
                return;
            }

            console.error(
                'Report Preview Error:',
                error
            );

            showError(
                error.message || translations.previewError
            );

        } finally {

            if (activeRequest === controller) {

                activeRequest = null;

                setLoading(false);
            }
        }
    }

    // ==========================================
    // REPORT CENTRE CARD CLICK
    // ==========================================

    reportCards.forEach(card => {

        card.addEventListener('click', event => {

            if (
                event.ctrlKey ||
                event.metaKey ||
                event.shiftKey ||
                event.altKey
            ) {
                return;
            }

            event.preventDefault();

            reportType.value = card.dataset.reportCard;

            clearFilters();

            updateReportFilters();

            updateReportCards();

            loadReport();

        });

    });

    // ==========================================
    // REPORT TYPE DROPDOWN
    // ==========================================

    reportType.addEventListener('change', () => {

        clearFilters();

        updateReportFilters();

        updateReportCards();

        loadReport();

    });

    // ==========================================
    // RESET BUTTON
    // ==========================================

    resetButton.addEventListener('click', event => {

        event.preventDefault();

        reportType.value = 'facility_report';

        reportFormat.value = 'pdf';

        clearFilters();

        updateReportFilters();

        updateReportCards();

        loadReport();

    });

    // ==========================================
    // FORM SUBMISSION
    // ==========================================

    form.addEventListener('submit', event => {

        const action =
            event.submitter?.value || 'preview';

        // DOWNLOAD REPORT

        if (action === 'download') {

            event.preventDefault();

            const downloadUrl = buildReportUrl(false);

            downloadUrl.searchParams.set(
                'action',
                'download'
            );

            // Normal attachment download.
            // The current report page remains open
            // when the server returns a valid attachment.

            window.location.assign(
                downloadUrl.toString()
            );

            return;
        }

        // PREVIEW REPORT

        event.preventDefault();

        loadReport();

    });

    // ==========================================
    // INITIALIZE
    // ==========================================

    updateReportFilters();

    updateReportCards();

});

</script>

<?php require __DIR__ . '/includes/footer.php'; ?>