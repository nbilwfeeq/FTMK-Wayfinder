<?php

declare(strict_types=1);

// ==========================================
// FTMK WAYFINDER
// Phase 11.3 - Live Analytics Integration
// ==========================================

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI access only.');
}

$root = __DIR__;

$pagePath = $root . '/admin/analytics.php';

$servicePath =
    $root . '/admin/services/AnalyticsExplorer.php';

$liveServicePath =
    $root . '/admin/services/LiveAnalyticsExplorer.php';

$jsPath =
    $root . '/assets/js/admin/analytics.js';

// ==========================================
// INSTALLER HELPERS
// ==========================================

function wfRead(string $path): string
{
    if (!is_file($path) || !is_readable($path)) {
        throw new RuntimeException(
            'File not found or unreadable: ' . $path
        );
    }

    $content = file_get_contents($path);

    if ($content === false) {
        throw new RuntimeException(
            'Unable to read: ' . $path
        );
    }

    return $content;
}

function wfNormalizeLines(string $content): string
{
    return str_replace(
        ["\r\n", "\r"],
        "\n",
        $content
    );
}

function wfReplace(
    string $content,
    string $search,
    string $replacement,
    string $description,
    int $expected = 1
): string {

    $count = substr_count($content, $search);

    if ($count !== $expected) {

        throw new RuntimeException(
            'Unexpected source structure: '
            . $description
            . ' (expected '
            . $expected
            . ', found '
            . $count
            . '). No project files changed.'
        );
    }

    return str_replace(
        $search,
        $replacement,
        $content
    );
}

function wfReplaceJs(
    string $content,
    string $pattern,
    string $expression,
    string $description
): string {

    $result = preg_replace_callback(
        $pattern,
        static function (array $matches) use (
            $expression
        ): string {

            return $matches[1] . $expression;

        },
        $content,
        -1,
        $count
    );

    if ($result === null || $count !== 1) {

        throw new RuntimeException(
            'JavaScript structure does not match: '
            . $description
            . '. No project files changed.'
        );
    }

    return $result;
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

function wfLint(string $path): void
{
    $output = [];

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
            "PHP syntax validation failed:\n"
            . implode("\n", $output)
        );
    }

    echo "[PASS] PHP syntax: "
        . basename($path)
        . PHP_EOL;
}

// ==========================================
// LIVE ANALYTICS SERVICE
// ==========================================

$liveService = <<<'PHP_CODE'
<?php

declare(strict_types=1);

require_once __DIR__ . '/AnalyticsExplorer.php';

// ==========================================
// FTMK WAYFINDER - LIVE ANALYTICS EXPLORER
// ==========================================

final class LiveAnalyticsExplorer
{
    private PDO $pdo;

    private AnalyticsExplorer $legacy;

    private string $language;

    public const DATASETS = [

        'facilities' => [
            'floor',
            'category',
            'block'
        ],

        'students' => [
            'course',
            'status'
        ],

        'registrations' => [
            'date',
            'role'
        ],

        'search' => [
            'date',
            'floor',
            'category',
            'facility',
            'hour',
            'search_type',
            'result',
            'keyword',
            'source',
            'audience'
        ],

        'route' => [
            'date',
            'facility',
            'floor',
            'category',
            'hour',
            'route_preference',
            'outcome',
            'source',
            'audience'
        ],

        'recognition' => [
            'date',
            'hour',
            'location_method',
            'outcome',
            'facility',
            'floor',
            'category',
            'source',
            'audience'
        ],

        'engagement' => [
            'date',
            'hour',
            'audience',
            'course',
            'event_type',
            'source',
            'facility',
            'floor',
            'category'
        ]

    ];

    private const ACTIVITY_DATASETS = [
        'search',
        'route',
        'recognition',
        'engagement'
    ];

    public function __construct(
        PDO $pdo,
        string $language = 'en'
    ) {

        $this->pdo = $pdo;

        $this->legacy = new AnalyticsExplorer($pdo);

        $this->language =
            $language === 'ms' ? 'ms' : 'en';
    }

    // ======================================
    // EXISTING FILTER OPTIONS
    // ======================================

    public function getFloors(): array
    {
        return $this->legacy->getFloors();
    }

    public function getFacilities(): array
    {
        return $this->legacy->getFacilities();
    }

    // ======================================
    // NORMALIZE FILTERS
    // ======================================

    public function normalize(array $input): array
    {
        $dataset = isset($input['dataset'])
            && is_string($input['dataset'])
                ? trim($input['dataset'])
                : 'search';

        if (!isset(self::DATASETS[$dataset])) {
            $dataset = 'search';
        }

        $group = isset($input['group'])
            && is_string($input['group'])
                ? trim($input['group'])
                : self::DATASETS[$dataset][0];

        if (!in_array(
            $group,
            self::DATASETS[$dataset],
            true
        )) {

            $group = self::DATASETS[$dataset][0];
        }

        // Reuse existing date, chart, limit,
        // floor, category and course validation.

        $baseInput = $input;

        if (in_array(
            $dataset,
            self::ACTIVITY_DATASETS,
            true
        )) {

            $baseInput['dataset'] = 'search';

            $baseInput['group'] = 'date';

        } else {

            $baseInput['dataset'] = $dataset;

            $baseInput['group'] = $group;
        }

        $filters = $this->legacy->normalize(
            $baseInput
        );

        $filters['dataset'] = $dataset;

        $filters['group'] = $group;

        return $filters;
    }

    // ======================================
    // GROUPING EXPRESSIONS
    // ======================================

    private function groupExpression(
        string $group
    ): string {

        $facilityName = $this->language === 'ms'

            ? "COALESCE(
                    NULLIF(f.facility_name_ms, ''),
                    f.facility_name
               )"

            : 'f.facility_name';

        return match ($group) {

            'date' =>
                'DATE(e.created_at)',

            'hour' =>
                "DATE_FORMAT(e.created_at, '%H:00')",

            'floor' =>
                "COALESCE(
                    CAST(fl.floor_no AS CHAR),
                    'unlinked'
                )",

            'category' =>
                "COALESCE(
                    f.facility_type,
                    'unlinked'
                )",

            'facility' =>
                "CASE
                    WHEN f.facility_id IS NULL
                        THEN 'unlinked'
                    ELSE CONCAT(
                        {$facilityName},
                        ' (#',
                        f.facility_id,
                        ')'
                    )
                 END",

            'source' =>
                "COALESCE(e.source, 'unknown')",

            'search_type' =>
                "COALESCE(
                    e.search_type,
                    'unknown'
                )",

            // A missing facility link does not
            // mean that the user's search failed.

            'result' =>
                "CASE
                    WHEN f.facility_id IS NOT NULL
                        THEN 'facility_linked'
                    ELSE 'no_facility_link'
                 END",

            'keyword' =>
                "CASE
                    WHEN NULLIF(
                        TRIM(e.search_keyword),
                        ''
                    ) IS NULL
                        THEN 'no_keyword'
                    ELSE CONCAT(
                        'keyword:',
                        TRIM(e.search_keyword)
                    )
                 END",

            'route_preference' =>
                "COALESCE(
                    e.route_preference,
                    'unknown'
                )",

            'location_method' =>
                "COALESCE(
                    e.location_method,
                    'unknown'
                )",

            'outcome' =>
                "COALESCE(
                    e.outcome,
                    'unknown'
                )",

            'event_type' =>
                'e.event_type',

            'audience' =>
                "CASE
                    WHEN e.student_id IS NULL
                        THEN 'guest'
                    ELSE 'student'
                 END",

            'course' =>
                "CASE
                    WHEN e.student_id IS NULL
                        THEN 'guest'
                    ELSE COALESCE(
                        NULLIF(s.course, ''),
                        'unknown'
                    )
                 END",

            default => throw new InvalidArgumentException(
                'Invalid activity grouping.'
            )

        };
    }

    // ======================================
    // LIVE ACTIVITY QUERY
    // ======================================

    private function activityRows(
        array $filters
    ): array {

        // Database TIMESTAMP values are displayed
        // and grouped using Malaysia local time.

        $this->pdo->exec(
            "SET SESSION time_zone = '+08:00'"
        );

        $group = $this->groupExpression(
            $filters['group']
        );

        $sql = "

            SELECT

                {$group} AS label,

                COUNT(*) AS value

            FROM wayfinder_activity_events e

            LEFT JOIN facilities f

                ON e.facility_id = f.facility_id

            LEFT JOIN floors fl

                ON f.floor_id = fl.floor_id

            LEFT JOIN students s

                ON e.student_id = s.student_id

            WHERE e.created_at >= ?

                AND e.created_at
                    < DATE_ADD(?, INTERVAL 1 DAY)

        ";

        $params = [

            $filters['start'],

            $filters['end']

        ];

        // Engagement includes all activity types.
        // Other datasets contain one event type.

        if ($filters['dataset'] !== 'engagement') {

            $sql .= ' AND e.event_type = ?';

            $params[] = $filters['dataset'];
        }

        // ==================================
        // FACILITY FILTERS
        // ==================================

        if ($filters['floor'] > 0) {

            $sql .= ' AND f.floor_id = ?';

            $params[] = $filters['floor'];
        }

        if ($filters['facility'] > 0) {

            $sql .= ' AND f.facility_id = ?';

            $params[] = $filters['facility'];
        }

        if ($filters['category'] !== '') {

            $sql .= ' AND f.facility_type = ?';

            $params[] = $filters['category'];
        }

        // ==================================
        // STUDENT ENGAGEMENT FILTERS
        // ==================================

        if (
            $filters['dataset'] === 'engagement'
            && $filters['course'] !== ''
        ) {

            $sql .= ' AND s.course = ?';

            $params[] = $filters['course'];
        }

        $sql .= ' GROUP BY label';

        $statement = $this->pdo->prepare($sql);

        $statement->execute($params);

        return $statement->fetchAll(
            PDO::FETCH_ASSOC
        );
    }

    // ======================================
    // AGGREGATION
    // ======================================

    private function aggregate(
        array $raw,
        array $filters
    ): array {

        $grouped = [];

        foreach ($raw as $row) {

            $label = (string) ($row['label'] ?? '');

            if ($label === '') {
                $label = 'unknown';
            }

            if (!isset($grouped[$label])) {
                $grouped[$label] = 0;
            }

            $grouped[$label] += (int) $row['value'];
        }

        $rows = [];

        foreach ($grouped as $label => $value) {

            $rows[] = [

                'label' => (string) $label,

                'value' => $value

            ];
        }

        $total = array_sum(
            array_column($rows, 'value')
        );

        $totalGroups = count($rows);

        // Preserve existing sorting behaviour.

        usort(

            $rows,

            static function (
                array $a,
                array $b
            ) use ($filters): int {

                if ($filters['sort'] === 'label') {

                    return strnatcasecmp(
                        $a['label'],
                        $b['label']
                    );
                }

                $comparison =
                    $filters['sort'] === 'asc'

                        ? $a['value'] <=> $b['value']

                        : $b['value'] <=> $a['value'];

                return $comparison !== 0

                    ? $comparison

                    : strnatcasecmp(
                        $a['label'],
                        $b['label']
                    );
            }
        );

        if ($filters['limit'] > 0) {

            $rows = array_slice(
                $rows,
                0,
                $filters['limit']
            );
        }

        foreach ($rows as &$row) {

            $row['percentage'] = $total > 0

                ? round(
                    $row['value'] / $total * 100,
                    2
                )

                : 0;
        }

        unset($row);

        // Same output contract as AnalyticsExplorer.

        return [

            'source' => 'live',

            'total' => $total,

            'displayed_total' => array_sum(
                array_column($rows, 'value')
            ),

            'total_groups' => $totalGroups,

            'displayed_groups' => count($rows),

            'rows' => $rows

        ];
    }

    // ======================================
    // MAIN ANALYSIS
    // ======================================

    public function analyze(array $filters): array
    {
        // Existing database-backed datasets
        // remain unchanged.

        if (!in_array(
            $filters['dataset'],
            self::ACTIVITY_DATASETS,
            true
        )) {

            return $this->legacy->analyze(
                $filters
            );
        }

        // No simulated fallback data.

        $rows = $this->activityRows($filters);

        return $this->aggregate(
            $rows,
            $filters
        );
    }
}
PHP_CODE;

// ==========================================
// START INSTALLATION
// ==========================================

echo PHP_EOL;
echo "==========================================" . PHP_EOL;
echo "FTMK WAYFINDER - LIVE ANALYTICS INSTALLER" . PHP_EOL;
echo "==========================================" . PHP_EOL;
echo PHP_EOL;

$backupDir = null;

$originals = [];

$written = [];

try {

    // ======================================
    // PREFLIGHT
    // ======================================

    $originals[$pagePath] = wfRead($pagePath);

    $originals[$jsPath] = wfRead($jsPath);

    $legacy = wfRead($servicePath);

    if (
        !str_contains(
            $legacy,
            'final class AnalyticsExplorer'
        )
        ||
        !str_contains(
            $legacy,
            'function normalize('
        )
        ||
        !str_contains(
            $legacy,
            'function analyze('
        )
    ) {

        throw new RuntimeException(
            'Existing AnalyticsExplorer is incompatible.'
        );
    }

    if (file_exists($liveServicePath)) {

        throw new RuntimeException(
            'LiveAnalyticsExplorer.php already exists. '
            . 'Installation stopped to avoid overwriting it.'
        );
    }

    $page = wfNormalizeLines(
        $originals[$pagePath]
    );

    $js = wfNormalizeLines(
        $originals[$jsPath]
    );

    // ======================================
    // CONNECT LIVE SERVICE
    // ======================================

    $page = wfReplace(

        $page,

        "'/services/AnalyticsExplorer.php'",

        "'/services/LiveAnalyticsExplorer.php'",

        'Analytics service import'
    );

    $page = wfReplace(

        $page,

        '$explorer = new AnalyticsExplorer($pdo);',

        '$explorer = new LiveAnalyticsExplorer($pdo, $language);',

        'Analytics service initialization'
    );

    $page = wfReplace(

        $page,

        'AnalyticsExplorer::DATASETS',

        'LiveAnalyticsExplorer::DATASETS',

        'Dataset options',

        3
    );

    // ======================================
    // ADD BILINGUAL TRANSLATIONS
    // ======================================

    $translations = <<<'TRANSLATIONS'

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

TRANSLATIONS;

    $page = wfReplace(

        $page,

        '$analyticsTranslations = [',

        '$analyticsTranslations = ['
            . PHP_EOL
            . $translations,

        'Analytics translations'
    );

    // ======================================
    // REPLACE HARDCODED DEMO NOTICE
    // ======================================

    $page = wfReplace(

        $page,

        "'search' => 'demo_notice',",

        <<<'NOTICE'
'search' => 'live_search_notice',

        'route' => 'live_route_notice',

        'recognition' => 'live_recognition_notice',

        'engagement' => 'live_engagement_notice',
NOTICE,

        'Dataset information notice'
    );

    // ======================================
    // LOCALIZE NEW CHART LABELS
    // ======================================

    $oldLabel = <<<'OLD_LABEL'
    if ($label === 'unmatched' ||
        $label === 'unknown') {
        return ax($label);
    }
OLD_LABEL;

    $newLabel = <<<'NEW_LABEL'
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
NEW_LABEL;

    $page = wfReplace(

        $page,

        $oldLabel,

        $newLabel,

        'Live result labels'
    );

    $page = wfReplace(

        $page,

        "['status', 'role', 'search_type', 'result']",

        <<<'LABEL_GROUPS'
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
        ]
LABEL_GROUPS,

        'Translated grouping labels'
    );

    // ======================================
    // SAFE SPREADSHEET EXPORT LABELS
    // ======================================

    $exportHelper = <<<'EXPORT_HELPER'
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

EXPORT_HELPER;

    $page = wfReplace(

        $page,

        '$chartRows = array_map(',

        $exportHelper
            . PHP_EOL
            . '$chartRows = array_map(',

        'Export safety helper'
    );

    $oldExportRow = <<<'OLD_EXPORT'
            $row['label'],
            (int) $row['value'],
OLD_EXPORT;

    $newExportRow = <<<'NEW_EXPORT'
            analyticsExportLabel(
                $row['label'],
                $exportFormat
            ),
            (int) $row['value'],
NEW_EXPORT;

    $page = wfReplace(

        $page,

        $oldExportRow,

        $newExportRow,

        'Export label handling'
    );

    // ======================================
    // COMPARISON COMPATIBILITY
    // ======================================

    // Existing comparison functionality remains.
    // Clearly identify the legacy demo comparison
    // until Phase 11.4 is installed.

    $oldComparison = <<<'OLD_COMPARE'
<?php if (in_array(
                    $filters['dataset'],
                    ['search', 'registrations'],
                    true
                )): ?>
OLD_COMPARE;

    $newComparison = <<<'NEW_COMPARE'
<?php if (
                    $filters['dataset'] === 'registrations'
                    ||
                    (
                        $filters['dataset'] === 'search'
                        &&
                        in_array(
                            $filters['group'],
                            AnalyticsExplorer::DATASETS['search'],
                            true
                        )
                    )
                ): ?>
NEW_COMPARE;

    $page = wfReplace(

        $page,

        $oldComparison,

        $newComparison,

        'Comparison compatibility'
    );

    $oldCompareLabel = <<<'OLD_COMPARE_LABEL'
<?= $language === 'ms'
                            ? 'Bandingkan Tempoh'
                            : 'Compare Periods' ?>
OLD_COMPARE_LABEL;

    $newCompareLabel = <<<'NEW_COMPARE_LABEL'
<?= e(ax(
                            $filters['dataset'] === 'search'
                                ? 'compare_demo'
                                : 'compare_periods'
                        )) ?>
NEW_COMPARE_LABEL;

    $page = wfReplace(

        $page,

        $oldCompareLabel,

        $newCompareLabel,

        'Comparison source label'
    );

    // ======================================
    // JAVASCRIPT DATASET FILTER VISIBILITY
    // ======================================

    // Preserve existing chart configuration,
    // event handlers and scroll behaviour.
    // Only expand dataset eligibility.

    $datePattern =
        '~(\btoggleFields\s*\(\s*dateFields\s*,\s*)'
        . '\[\s*["\']search["\']\s*,'
        . '\s*["\']registrations["\']\s*\]'
        . '\s*\.includes\(\s*selected\s*\)~';

    $js = wfReplaceJs(

        $js,

        $datePattern,

        '["search", "registrations", "route", '
            . '"recognition", "engagement"]'
            . '.includes(selected)',

        'Date filter visibility'
    );

    $facilityPattern =
        '~(\btoggleFields\s*\(\s*facilityFields\s*,\s*)'
        . '\[\s*["\']search["\']\s*,'
        . '\s*["\']facilities["\']\s*\]'
        . '\s*\.includes\(\s*selected\s*\)~';

    $js = wfReplaceJs(

        $js,

        $facilityPattern,

        '["search", "facilities", "route", '
            . '"recognition", "engagement"]'
            . '.includes(selected)',

        'Facility filter visibility'
    );

    $coursePattern =
        '~(\btoggleFields\s*\(\s*courseFields\s*,\s*)'
        . 'selected\s*===\s*["\']students["\']~';

    $js = wfReplaceJs(

        $js,

        $coursePattern,

        '["students", "engagement"].includes(selected)',

        'Course filter visibility'
    );

    echo "[PASS] All source modifications validated."
        . PHP_EOL;

    // ======================================
    // BACKUP ORIGINAL SOURCE FILES
    // ======================================

    $backupDir = rtrim(
        sys_get_temp_dir(),
        DIRECTORY_SEPARATOR
    )
        . DIRECTORY_SEPARATOR
        . 'wayfinder-live-analytics-'
        . date('Ymd-His')
        . '-'
        . bin2hex(random_bytes(4));

    if (!mkdir($backupDir, 0700, true)) {

        throw new RuntimeException(
            'Unable to create backup directory.'
        );
    }

    $stageDir =
        $backupDir . DIRECTORY_SEPARATOR . 'stage';

    if (!mkdir($stageDir, 0700, true)) {

        throw new RuntimeException(
            'Unable to create staging directory.'
        );
    }

    wfWrite(
        $backupDir . '/analytics.php',
        $originals[$pagePath]
    );

    wfWrite(
        $backupDir . '/analytics.js',
        $originals[$jsPath]
    );

    echo "[PASS] Original files backed up."
        . PHP_EOL;

    // ======================================
    // STAGE & VALIDATE UPDATED FILES
    // ======================================

    $updates = [

        $pagePath => $page,

        $jsPath => $js,

        $liveServicePath => $liveService . PHP_EOL

    ];

    foreach ($updates as $path => $content) {

        $stagedPath =
            $stageDir . '/' . basename($path);

        wfWrite(
            $stagedPath,
            $content
        );

        if (str_ends_with($path, '.php')) {

            wfLint($stagedPath);
        }
    }

    // JavaScript syntax validation when Node.js
    // is available on the local computer.

    $nodeOutput = [];

    exec(
        'node --version 2>&1',
        $nodeOutput,
        $nodeStatus
    );

    if ($nodeStatus === 0) {

        $nodeOutput = [];

        exec(

            'node --check '
            . escapeshellarg(
                $stageDir . '/analytics.js'
            )
            . ' 2>&1',

            $nodeOutput,

            $nodeStatus
        );

        if ($nodeStatus !== 0) {

            throw new RuntimeException(
                "JavaScript syntax validation failed:\n"
                . implode("\n", $nodeOutput)
            );
        }

        echo "[PASS] JavaScript syntax validated."
            . PHP_EOL;

    } else {

        echo "[NOTE] Node.js unavailable. "
            . "JavaScript syntax check skipped."
            . PHP_EOL;
    }

    // ======================================
    // INSTALL CHANGES
    // ======================================

    // Install service first, then JavaScript,
    // followed by the page that uses them.

    $installOrder = [

        $liveServicePath,

        $jsPath,

        $pagePath

    ];

    foreach ($installOrder as $path) {

        $written[] = $path;

        wfWrite(
            $path,
            $updates[$path]
        );

        echo "[INSTALLED] "
            . basename($path)
            . PHP_EOL;
    }

    // ======================================
    // INSTALLATION SUMMARY
    // ======================================

    echo PHP_EOL;

    echo "=========================================="
        . PHP_EOL;

    echo "LIVE ANALYTICS INSTALLATION COMPLETE"
        . PHP_EOL;

    echo "=========================================="
        . PHP_EOL;

    echo "Search Activity       : LIVE" . PHP_EOL;
    echo "Navigation Activity   : LIVE" . PHP_EOL;
    echo "Image Recognition     : LIVE" . PHP_EOL;
    echo "Student Engagement    : LIVE" . PHP_EOL;
    echo "Facility Distribution : LIVE" . PHP_EOL;
    echo "Student Distribution  : LIVE" . PHP_EOL;
    echo "User Registration     : LIVE" . PHP_EOL;

    echo PHP_EOL;

    echo "Database records modified: NONE"
        . PHP_EOL;

    echo "Legacy analytics service: PRESERVED"
        . PHP_EOL;

    echo "Existing CSS design: PRESERVED"
        . PHP_EOL;

    echo "Comparison and reports: Separate upgrade"
        . PHP_EOL;

    echo PHP_EOL;

    echo "Backup directory:"
        . PHP_EOL
        . $backupDir
        . PHP_EOL;

    echo PHP_EOL;

    echo "Open admin/analytics.php to test."
        . PHP_EOL;

} catch (Throwable $exception) {

    // ======================================
    // RESTORE FILES ON INSTALLATION FAILURE
    // ======================================

    $restoreFailed = false;

    foreach (array_reverse($written) as $path) {

        try {

            if (isset($originals[$path])) {

                wfWrite(
                    $path,
                    $originals[$path]
                );

            } elseif (is_file($path)) {

                if (!unlink($path)) {

                    throw new RuntimeException(
                        'Unable to remove new file.'
                    );
                }
            }

            echo "[RESTORED] "
                . basename($path)
                . PHP_EOL;

        } catch (Throwable $restoreException) {

            $restoreFailed = true;

            echo "[RESTORE FAILED] "
                . $path
                . PHP_EOL;
        }
    }

    echo PHP_EOL;

    echo "[ERROR] "
        . $exception->getMessage()
        . PHP_EOL;

    if ($backupDir !== null) {

        echo "Backup directory: "
            . $backupDir
            . PHP_EOL;
    }

    if ($restoreFailed) {

        echo "Manual restoration from backup required."
            . PHP_EOL;
    }

    exit(1);
}