<?php

declare(strict_types=1);

// ==========================================
// FTMK WAYFINDER
// Phase 11.6 - Live Reports Centre
// ==========================================

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI access only.');
}

$root = __DIR__;

$path = $root . '/admin/reports.php';

$servicePath =
    $root . '/admin/services/LiveAnalyticsExplorer.php';

// ==========================================
// INSTALLER HELPERS
// ==========================================

function wfLines(string $content): string
{
    return str_replace(
        ["\r\n", "\r"],
        "\n",
        $content
    );
}

function wfPatch(
    string $content,
    string $search,
    string $replacement,
    string $description
): string {

    $content = wfLines($content);
    $search = wfLines($search);
    $replacement = wfLines($replacement);

    $count = substr_count($content, $search);

    if ($count !== 1) {

        throw new RuntimeException(
            'Unexpected source structure: '
            . $description
            . ' (expected 1, found '
            . $count
            . ').'
        );
    }

    return str_replace(
        $search,
        $replacement,
        $content
    );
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

    if ($bytes !== strlen($content)) {

        throw new RuntimeException(
            'Unable to write complete file: ' . $path
        );
    }
}

echo PHP_EOL;
echo "==========================================" . PHP_EOL;
echo "FTMK WAYFINDER - LIVE REPORTS INSTALLER" . PHP_EOL;
echo "==========================================" . PHP_EOL;
echo PHP_EOL;

$original = null;
$backupDir = null;
$modified = false;

try {

    // ======================================
    // PREFLIGHT
    // ======================================

    if (!is_file($path)) {

        throw new RuntimeException(
            'admin/reports.php not found.'
        );
    }

    if (!is_file($servicePath)) {

        throw new RuntimeException(
            'Phase 11.3 Live Analytics must be installed first.'
        );
    }

    $original = file_get_contents($path);

    if ($original === false) {

        throw new RuntimeException(
            'Unable to read reports.php.'
        );
    }

    $page = wfLines($original);

    if (str_contains(
        $page,
        'LIVE ACTIVITY REPORTS INTEGRATION'
    )) {

        throw new RuntimeException(
            'Live Reports Centre is already installed.'
        );
    }

    // ======================================
    // CONNECT LIVE ANALYTICS SERVICE
    // ======================================

    $page = wfPatch(
        $page,

        "require_once __DIR__ . '/includes/init.php';",

        <<<'PHP_CODE'
require_once __DIR__ . '/includes/init.php';

// LIVE ACTIVITY REPORTS INTEGRATION

require_once __DIR__
    . '/services/LiveAnalyticsExplorer.php';

$liveExplorer = new LiveAnalyticsExplorer(
    $pdo,
    $language
);
PHP_CODE,

        'Live analytics service connection'
    );

    // ======================================
    // BILINGUAL TRANSLATIONS
    // ======================================

    $translations = <<<'PHP_CODE'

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

PHP_CODE;

    $page = wfPatch(
        $page,

        '$reportTranslations = [',

        '$reportTranslations = ['
            . PHP_EOL
            . $translations,

        'Live report translations'
    );

    // ======================================
    // UPDATE PAGE DESCRIPTION
    // ======================================

    $page = wfPatch(
        $page,

        'Generate and export official campus facility and student reports.',

        'Generate and export campus facility, student and live activity reports.',

        'English report description'
    );

    $page = wfPatch(
        $page,

        'Jana dan eksport laporan rasmi fasiliti kampus dan pelajar.',

        'Jana dan eksport laporan fasiliti kampus, pelajar dan aktiviti sebenar.',

        'Malay report description'
    );

    // ======================================
    // REPORT LABEL HELPER
    // ======================================

    $labelHelper = <<<'PHP_CODE'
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
PHP_CODE;

    $page = wfPatch(
        $page,

        'function reportUrl(array $params = []): string',

        $labelHelper,

        'Live report label localization'
    );

    // ======================================
    // ADD FIVE NEW REPORT TYPES
    // ======================================

    $reportDefinitions = <<<'PHP_CODE'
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
PHP_CODE;

    $page = wfPatch(
        $page,

        '$categories = [',

        $reportDefinitions,

        'Live report centre cards'
    );

    // ======================================
    // ADD DEFAULT DATE AND FILTER VALUES
    // ======================================

    $newDefaults = <<<'PHP_CODE'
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
PHP_CODE;

    $page = wfPatch(
        $page,

        '$filters = [',

        $newDefaults,

        'Live report default values'
    );

    $oldFormat = <<<'OLD'
    'format' => reportInput('format', 'pdf')
OLD;

    $newFilters = <<<'NEW'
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
NEW;

    $page = wfPatch(
        $page,
        $oldFormat,
        $newFilters,
        'Live report input parameters'
    );

    // ======================================
    // LOAD FACILITY FILTER OPTIONS
    // ======================================

    $oldFacilityCount = <<<'OLD'
    $totalFacilities = (int) $pdo->query(
OLD;

    $newFacilityCount = <<<'NEW'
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
NEW;

    $page = wfPatch(
        $page,
        $oldFacilityCount,
        $newFacilityCount,
        'Facility selector database records'
    );

    // ======================================
    // VALIDATE LIVE REPORT CONFIGURATION
    // ======================================

    $oldScope = <<<'OLD'
$reportScope = $reportTypes[
    $filters['report']
]['scope'] ?? 'facility';
OLD;

    $newScope = <<<'NEW'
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
NEW;

    $page = wfPatch(
        $page,
        $oldScope,
        $newScope,
        'Live report validation'
    );

    // ======================================
    // GENERATE LIVE REPORT DATA
    // ======================================

    $oldReportBranch = <<<'OLD'
        if ($filters['report'] === 'facility_report') {
OLD;

    $newReportBranch = <<<'NEW'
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
NEW;

    $page = wfPatch(
        $page,
        $oldReportBranch,
        $newReportBranch,
        'Live activity report generation'
    );

    // ======================================
    // ADD LIVE REPORT EXPORT METADATA
    // ======================================

    $oldMetadata = <<<'OLD'
        if ($reportScope === 'facility') {

            $metadata[rp('floor')]
OLD;

    $newMetadata = <<<'NEW'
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

            $metadata[rp('floor')]
NEW;

    $page = wfPatch(
        $page,
        $oldMetadata,
        $newMetadata,
        'Live report export metadata'
    );

    // ======================================
    // HANDLE INVALID DATE RANGES
    // ======================================

    $oldCatch = <<<'OLD'
    } catch (Throwable $exception) {

        error_log($exception->getMessage());

        $error = 'load_error';

        $rows = [];
    }
OLD;

    $newCatch = <<<'NEW'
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
NEW;

    $page = wfPatch(
        $page,
        $oldCatch,
        $newCatch,
        'Live report date error handling'
    );

    // ======================================
    // REPORT ACTIVITY SUMMARY
    // ======================================

    $page = wfPatch(
        $page,

        'if ($isAjax) {',

        <<<'PHP_CODE'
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
PHP_CODE,

        'Activity count summary'
    );

    // ======================================
    // EXTEND EXISTING AJAX RESPONSE
    // ======================================

    $page = wfPatch(
        $page,

        "'total_formatted' => number_format(count(\$rows)),",

        <<<'PHP_CODE'
'total_formatted' => number_format(count($rows)),

        'activity_summary' => $activitySummary,
PHP_CODE,

        'AJAX activity summary'
    );

    // ======================================
    // PROTECT SPREADSHEET EXPORTS
    // ======================================

    $page = wfPatch(
        $page,

        '    ReportExportService::download(',

        <<<'PHP_CODE'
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
PHP_CODE,

        'CSV and Excel export protection'
    );

    // ======================================
    // DATE AND GROUP FILTER INTERFACE
    // ======================================

    $liveFields = <<<'HTML_CODE'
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
HTML_CODE;

    $page = wfPatch(
        $page,

        '        <!-- FACILITY FILTERS -->',

        $liveFields,

        'Live date range and group selection'
    );

    // ======================================
    // ENABLE FLOOR AND CATEGORY FILTERS
    // ======================================

    $page = wfPatch(
        $page,

        "<?= \$reportScope !== 'facility' ? 'hidden' : '' ?>",

        <<<'PHP_CODE'
<?= !in_array(
                $reportScope,
                ['facility', 'activity', 'engagement'],
                true
            ) ? 'hidden' : '' ?>
PHP_CODE,

        'Facility filter visibility'
    );

    // ======================================
    // ADD OPTIONAL FACILITY SELECTOR
    // ======================================

    $oldFacilityEnd = <<<'OLD'
        </div>

        <!-- STUDENT FILTERS -->
OLD;

    $newFacilityEnd = <<<'NEW'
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
NEW;

    $page = wfPatch(
        $page,
        $oldFacilityEnd,
        $newFacilityEnd,
        'Activity report facility selector'
    );

    // ======================================
    // REUSE COURSE FILTER FOR ENGAGEMENT
    // ======================================

    $oldStudentScope = <<<'OLD'
            id="student-report-filters"
            class="report-filter-section grid grid-cols-1 md:grid-cols-2 gap-4 mt-4"
            <?= $reportScope !== 'student' ? 'hidden' : '' ?>
OLD;

    $newStudentScope = <<<'NEW'
            id="student-report-filters"
            class="report-filter-section grid grid-cols-1 md:grid-cols-2 gap-4 mt-4"
            <?= !in_array(
                $reportScope,
                ['student', 'engagement'],
                true
            ) ? 'hidden' : '' ?>
NEW;

    $page = wfPatch(
        $page,
        $oldStudentScope,
        $newStudentScope,
        'Engagement course filters'
    );

    // Account status only applies to the
    // original Student Report types.

    $oldStatusField = <<<'OLD'
            <div>

                <label
                    for="report-status"
OLD;

    $newStatusField = <<<'NEW'
            <div
                id="report-status-field"
                class="report-filter-section"
                <?= $reportScope !== 'student'
                    ? 'hidden' : '' ?>
            >

                <label
                    for="report-status"
NEW;

    $page = wfPatch(
        $page,
        $oldStatusField,
        $newStatusField,
        'Account status filter scope'
    );

    // ======================================
    // SHOW GROUP COUNT AND ACTIVITY COUNT
    // ======================================

    $oldRecordCount = <<<'OLD'
                <?= number_format(count($rows)) ?>
                <?= e(rp('records')) ?>
OLD;

    $newRecordCount = <<<'NEW'
                <?= number_format(count($rows)) ?>
                <?= e(rp('records')) ?>

                <?php if ($activitySummary !== ''): ?>

                    · <?= e($activitySummary) ?>

                <?php endif; ?>
NEW;

    $page = wfPatch(
        $page,
        $oldRecordCount,
        $newRecordCount,
        'Live report preview totals'
    );

    // ======================================
    // UPDATE ANALYTICS SHORTCUT DESCRIPTION
    // ======================================

    $page = wfPatch(
        $page,

        'Generate search analytics and period comparison reports directly from the Analytics workspace.',

        'Explore live activity charts and generate detailed period comparison reports from the Analytics workspace.',

        'English analytics shortcut'
    );

    $page = wfPatch(
        $page,

        'Jana laporan analitik carian dan perbandingan tempoh melalui ruang kerja Analitik.',

        'Terokai carta aktiviti sebenar dan jana laporan perbandingan tempoh melalui ruang kerja Analitik.',

        'Malay analytics shortcut'
    );

    // ======================================
    // JAVASCRIPT ELEMENTS
    // ======================================

    $page = wfPatch(
        $page,

        "    const status = document.getElementById('report-status');",

        <<<'JS_CODE'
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
JS_CODE,

        'Live report JavaScript elements'
    );

    // ======================================
    // JAVASCRIPT GROUP OPTIONS AND DEFAULTS
    // ======================================

    $page = wfPatch(
        $page,

        '    let activeRequest = null;',

        <<<'JS_CODE'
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
JS_CODE,

        'Live report JavaScript configuration'
    );

    // ======================================
    // DYNAMIC REPORT FILTERS
    // ======================================

    $oldUpdateFilters = <<<'OLD'
    function updateReportFilters() {

        const selectedOption =
            reportType.options[reportType.selectedIndex];

        const scope =
            selectedOption?.dataset.scope || 'facility';

        toggleSection(
            facilityFilters,
            scope === 'facility'
        );

        toggleSection(
            studentFilters,
            scope === 'student'
        );

        toggleSection(
            studentNotice,
            scope === 'student'
        );
    }
OLD;

    $newUpdateFilters = <<<'NEW'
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
NEW;

    $page = wfPatch(
        $page,
        $oldUpdateFilters,
        $newUpdateFilters,
        'Dynamic report configuration filters'
    );

    // ======================================
    // RESET ALL REPORT FILTERS
    // ======================================

    $oldReset = <<<'OLD'
    function clearFilters() {

        floor.value = '0';

        category.value = 'all';

        course.value = 'all';

        status.value = 'all';
    }
OLD;

    $newReset = <<<'NEW'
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
NEW;

    $page = wfPatch(
        $page,
        $oldReset,
        $newReset,
        'Complete report filter reset'
    );

    // ======================================
    // DISPLAY LIVE ACTIVITY COUNT IN AJAX
    // ======================================

    $oldAjaxCount = <<<'OLD'
        recordCount.textContent =
            data.total_formatted
            + ' '
            + translations.records;
OLD;

    $newAjaxCount = <<<'NEW'
        recordCount.textContent =
            data.total_formatted
            + ' '
            + translations.records
            + (
                data.activity_summary

                    ? ' · ' + data.activity_summary

                    : ''
            );
NEW;

    $page = wfPatch(
        $page,
        $oldAjaxCount,
        $newAjaxCount,
        'AJAX report totals display'
    );

    echo "[PASS] All source modifications validated."
        . PHP_EOL;

    // ======================================
    // BACKUP ORIGINAL REPORTS PAGE
    // ======================================

    $backupDir = rtrim(
        sys_get_temp_dir(),
        DIRECTORY_SEPARATOR
    )
        . DIRECTORY_SEPARATOR
        . 'wayfinder-live-reports-'
        . date('Ymd-His')
        . '-'
        . bin2hex(random_bytes(4));

    if (!mkdir($backupDir, 0700, true)) {

        throw new RuntimeException(
            'Unable to create backup directory.'
        );
    }

    wfWrite(
        $backupDir . '/reports-original.php',
        $original
    );

    echo "[PASS] Original reports page backed up."
        . PHP_EOL;

    // ======================================
    // VALIDATE PHP SYNTAX BEFORE INSTALLING
    // ======================================

    $stagedPath =
        $backupDir . '/reports-updated.php';

    wfWrite(
        $stagedPath,
        $page
    );

    $output = [];

    exec(

        escapeshellarg(PHP_BINARY)
        . ' -l '
        . escapeshellarg($stagedPath)
        . ' 2>&1',

        $output,

        $status
    );

    if ($status !== 0) {

        throw new RuntimeException(
            "PHP syntax validation failed:\n"
            . implode("\n", $output)
        );
    }

    echo "[PASS] PHP syntax validated."
        . PHP_EOL;

    // ======================================
    // INSTALL UPDATED PAGE
    // ======================================

    $modified = true;

    wfWrite(
        $path,
        $page
    );

    echo "[INSTALLED] admin/reports.php"
        . PHP_EOL;

    // ======================================
    // INSTALLATION COMPLETE
    // ======================================

    echo PHP_EOL;

    echo "=========================================="
        . PHP_EOL;

    echo "LIVE REPORTS INSTALLATION COMPLETE"
        . PHP_EOL;

    echo "=========================================="
        . PHP_EOL;

    echo "Facility Report              : LIVE" . PHP_EOL;
    echo "Student Report               : LIVE" . PHP_EOL;
    echo "Facility Distribution Report : LIVE" . PHP_EOL;
    echo "Student Distribution Report  : LIVE" . PHP_EOL;
    echo "Search Activity Report       : LIVE" . PHP_EOL;
    echo "Navigation Activity Report   : LIVE" . PHP_EOL;
    echo "Image Recognition Report     : LIVE" . PHP_EOL;
    echo "Student Engagement Report    : LIVE" . PHP_EOL;
    echo "User Registration Report     : LIVE" . PHP_EOL;

    echo PHP_EOL;

    echo "Total available reports : 9" . PHP_EOL;
    echo "Export formats          : PDF, Excel, CSV" . PHP_EOL;
    echo "AJAX preview            : PRESERVED" . PHP_EOL;
    echo "Existing design         : PRESERVED" . PHP_EOL;
    echo "Windows line endings    : NORMALIZED" . PHP_EOL;
    echo "Database records changed: NONE" . PHP_EOL;

    echo PHP_EOL;

    echo "Backup directory:"
        . PHP_EOL
        . $backupDir
        . PHP_EOL;

    echo PHP_EOL;

    echo "Open admin/reports.php to test."
        . PHP_EOL;

} catch (Throwable $exception) {

    echo PHP_EOL;

    echo "[ERROR] "
        . $exception->getMessage()
        . PHP_EOL;

    if ($modified && is_string($original)) {

        try {

            wfWrite(
                $path,
                $original
            );

            echo "[RESTORED] Original reports.php"
                . PHP_EOL;

        } catch (Throwable $restoreException) {

            echo "[RESTORE FAILED] "
                . "Restore the original file from backup."
                . PHP_EOL;
        }

    } else {

        echo "No project files changed."
            . PHP_EOL;
    }

    if ($backupDir !== null) {

        echo "Backup directory: "
            . $backupDir
            . PHP_EOL;
    }

    exit(1);
}