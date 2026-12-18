<?php

declare(strict_types=1);

// ==========================================
// FTMK WAYFINDER
// Phase 11.4 - Live Analytics Comparison
// ==========================================

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI access only.');
}

$root = __DIR__;

$paths = [
    'analytics' =>
        $root . '/admin/analytics.php',

    'comparison' =>
        $root . '/admin/analytics-comparison.php',

    'legacy_service' =>
        $root . '/admin/services/AnalyticsComparison.php',

    'live_explorer' =>
        $root . '/admin/services/LiveAnalyticsExplorer.php',

    'live_comparison' =>
        $root . '/admin/services/LiveAnalyticsComparison.php',

    'javascript' =>
        $root . '/assets/js/admin/analytics-comparison.js'
];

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

function wfRead(string $path): string
{
    if (!is_file($path)) {
        throw new RuntimeException(
            'File not found: ' . $path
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

function wfPatch(
    string $content,
    string $search,
    string $replacement,
    string $description,
    int $expected = 1
): string {

    // Normalize all strings, including multiline
    // anchors, to handle Windows CRLF correctly.

    $content = wfLines($content);
    $search = wfLines($search);
    $replacement = wfLines($replacement);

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

    echo '[PASS] PHP syntax: '
        . basename($path)
        . PHP_EOL;
}

// ==========================================
// START INSTALLER
// ==========================================

echo PHP_EOL;
echo "==========================================" . PHP_EOL;
echo "FTMK WAYFINDER - LIVE COMPARISON INSTALLER" . PHP_EOL;
echo "==========================================" . PHP_EOL;
echo PHP_EOL;

$originals = [];
$written = [];
$backupDir = null;

try {

    // ======================================
    // PREFLIGHT CHECK
    // ======================================

    if (file_exists($paths['live_comparison'])) {

        throw new RuntimeException(
            'LiveAnalyticsComparison.php already exists. '
            . 'Installation stopped to avoid overwriting it.'
        );
    }

    foreach ([
        'analytics',
        'comparison',
        'live_explorer',
        'javascript'
    ] as $key) {

        $originals[$paths[$key]] = wfRead(
            $paths[$key]
        );
    }

    $analytics = wfLines(
        $originals[$paths['analytics']]
    );

    $page = wfLines(
        $originals[$paths['comparison']]
    );

    $explorer = wfLines(
        $originals[$paths['live_explorer']]
    );

    $js = wfLines(
        $originals[$paths['javascript']]
    );

    $service = wfLines(
        wfRead($paths['legacy_service'])
    );

    if (
        !str_contains(
            $explorer,
            'final class LiveAnalyticsExplorer'
        )
        ||
        !str_contains(
            $analytics,
            'new LiveAnalyticsExplorer'
        )
    ) {

        throw new RuntimeException(
            'Phase 11.3 Live Analytics must be installed first.'
        );
    }

    // ======================================
    // CREATE LIVE COMPARISON SERVICE
    // ======================================

    // Reuse the existing comparison algorithm.
    // Keep the legacy service untouched.

    $service = wfPatch(
        $service,

        "'/AnalyticsExplorer.php'",

        "'/LiveAnalyticsExplorer.php'",

        'Comparison service dependency'
    );

    $service = wfPatch(
        $service,

        'final class AnalyticsComparison',

        'final class LiveAnalyticsComparison',

        'Live comparison class name'
    );

    $service = wfPatch(
        $service,

        'private AnalyticsExplorer $explorer;',

        'private LiveAnalyticsExplorer $explorer;',

        'Live explorer property'
    );

    $oldConstructor = <<<'OLD'
    public function __construct(PDO $pdo)
    {
        $this->explorer = new AnalyticsExplorer($pdo);
    }
OLD;

    $newConstructor = <<<'NEW'
    public const DATASETS = [
        'search',
        'route',
        'recognition',
        'engagement',
        'registrations'
    ];

    public function __construct(
        PDO $pdo,
        string $language = 'en'
    ) {

        $this->explorer = new LiveAnalyticsExplorer(
            $pdo,
            $language
        );
    }
NEW;

    $service = wfPatch(
        $service,
        $oldConstructor,
        $newConstructor,
        'Live comparison constructor'
    );

    $service = wfPatch(
        $service,

        "['search', 'registrations'],",

        'self::DATASETS,',

        'Supported comparison datasets'
    );

    // ======================================
    // FIX FILTER NORMALIZATION
    // ======================================

    // Original normalize() accepts string input.
    // Previously normalized numeric filters must
    // be converted back to strings before reuse.

    $oldNormalize = <<<'OLD'
        $previousFilters = $this->explorer->normalize(
            $previousFilters
        );
OLD;

    $newNormalize = <<<'NEW'
        $previousFilters = $this->explorer->normalize(
            array_map(
                static fn($value): string =>
                    (string) $value,
                $previousFilters
            )
        );
NEW;

    $service = wfPatch(
        $service,
        $oldNormalize,
        $newNormalize,
        'Preserve filters across comparison periods'
    );

    // ======================================
    // STABLE KEYWORD GROUPING
    // ======================================

    // Normalize keyword casing consistently
    // across both analytics and comparison.

    $oldKeyword = <<<'OLD'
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
OLD;

    $newKeyword = <<<'NEW'
            'keyword' =>
                "CAST(
                    CASE
                        WHEN NULLIF(
                            TRIM(e.search_keyword),
                            ''
                        ) IS NULL
                            THEN 'no_keyword'
                        ELSE CONCAT(
                            'keyword:',
                            LOWER(TRIM(e.search_keyword))
                        )
                    END AS BINARY
                 )",
NEW;

    $explorer = wfPatch(
        $explorer,
        $oldKeyword,
        $newKeyword,
        'Consistent keyword grouping'
    );

    // ======================================
    // CONNECT COMPARISON PAGE
    // ======================================

    $page = wfPatch(
        $page,

        "'/services/AnalyticsComparison.php'",

        "'/services/LiveAnalyticsComparison.php'",

        'Live comparison service import'
    );

    $page = wfPatch(
        $page,

        '$service = new AnalyticsComparison($pdo);',

        '$service = new LiveAnalyticsComparison($pdo, $language);',

        'Live comparison initialization'
    );

    $page = wfPatch(
        $page,

        '$explorer = new AnalyticsExplorer($pdo);',

        '$explorer = new LiveAnalyticsExplorer($pdo, $language);',

        'Live filter options'
    );

    // ======================================
    // DYNAMIC DATASET GROUPS
    // ======================================

    $oldGroups = <<<'OLD'
$groups = [
    'search' => [
        'date',
        'floor',
        'category',
        'facility',
        'hour',
        'search_type',
        'result'
    ],
    'registrations' => [
        'date',
        'role'
    ]
];
OLD;

    $newGroups = <<<'NEW'
$groups = [];

foreach (LiveAnalyticsComparison::DATASETS as $datasetKey) {

    $groups[$datasetKey] =
        LiveAnalyticsExplorer::DATASETS[$datasetKey];
}
NEW;

    $page = wfPatch(
        $page,
        $oldGroups,
        $newGroups,
        'Live comparison group options'
    );

    // ======================================
    // ADD COURSE CONFIGURATION
    // ======================================

    $courseConfig = <<<'PHP_CODE'
$facilities = $explorer->getFacilities();

$courses = require __DIR__
    . '/../config/courses.php';
PHP_CODE;

    $page = wfPatch(
        $page,

        '$facilities = $explorer->getFacilities();',

        $courseConfig,

        'Course configuration'
    );

    // ======================================
    // BILINGUAL TRANSLATIONS
    // ======================================

    $translations = <<<'TRANSLATIONS'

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

TRANSLATIONS;

    $page = wfPatch(
        $page,

        '$translations = [',

        '$translations = ['
            . PHP_EOL
            . $translations,

        'Live comparison translations'
    );

    $page = wfPatch(
        $page,

        "'result' => ['Search Result', 'Hasil Carian'],",

        "'result' => ['Recorded Facility Link', 'Pautan Fasiliti Direkodkan'],",

        'Search result label accuracy'
    );

    // ======================================
    // LOCALIZE COMPARISON DATA LABELS
    // ======================================

    $oldLabels = <<<'OLD'
    if (in_array(
        $label,
        ['unmatched', 'unknown'],
        true
    )) {
OLD;

    $newLabels = <<<'NEW'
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
NEW;

    $page = wfPatch(
        $page,
        $oldLabels,
        $newLabels,
        'Live comparison label handling'
    );

    $page = wfPatch(
        $page,

        "'role', 'result', 'search_type' => cx(\$label),",

        <<<'PHP_CODE'
'role',
        'result',
        'search_type',
        'source',
        'audience',
        'event_type',
        'route_preference',
        'location_method',
        'outcome' => cx($label),
PHP_CODE,

        'Translated comparison groups'
    );

    // ======================================
    // UPDATE DATA SOURCE NOTICE
    // ======================================

    $oldNotice = <<<'OLD'
        $result['source'] === 'demo'
            ? 'demo_notice'
            : 'registration_notice'
OLD;

    $newNotice = <<<'NEW'
        match ($filters['dataset']) {

            'registrations' => 'registration_notice',

            'route' => 'live_route_notice',

            'recognition' => 'live_recognition_notice',

            'engagement' => 'live_engagement_notice',

            default => 'live_activity_notice'
        }
NEW;

    $page = wfPatch(
        $page,
        $oldNotice,
        $newNotice,
        'Live source information notice'
    );

    // ======================================
    // COURSE FILTER INTERFACE
    // ======================================

    $oldCourseAnchor = <<<'OLD'
        </div>

        <!-- SORT AND LIMIT -->
OLD;

    $newCourseAnchor = <<<'NEW'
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
NEW;

    $page = wfPatch(
        $page,
        $oldCourseAnchor,
        $newCourseAnchor,
        'Student engagement course filter'
    );

    // ======================================
    // SAFE CSV AND EXCEL EXPORT
    // ======================================

    $oldExport = <<<'OLD'
            $row['label'],
            $row['current_date'] ?? '',
OLD;

    $newExport = <<<'NEW'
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
NEW;

    $page = wfPatch(
        $page,
        $oldExport,
        $newExport,
        'Spreadsheet export protection'
    );

    // ======================================
    // JAVASCRIPT FILTER UPDATE
    // ======================================

    $js = wfPatch(
        $js,

        'const isSearch = dataset.value === "search";',

        <<<'JS_CODE'
const isSearch = [
            "search",
            "route",
            "recognition",
            "engagement"
        ].includes(dataset.value);
JS_CODE,

        'Activity dataset facility filters'
    );

    $oldJsCourse = <<<'OLD'
        updateGroup();

    };
OLD;

    $newJsCourse = <<<'NEW'
        const courseFields = get("comparison-course-fields");

        const course = get("comparison-course");

        if (courseFields && course) {

            const showCourse =
                dataset.value === "engagement";

            courseFields.hidden = !showCourse;

            course.disabled = !showCourse;
        }

        updateGroup();

    };
NEW;

    $js = wfPatch(
        $js,
        $oldJsCourse,
        $newJsCourse,
        'Course filter visibility'
    );

    // ======================================
    // UPDATE MAIN DATA ANALYTICS PAGE
    // ======================================

    // Remove the temporary restriction added
    // during Phase 11.3.

    $oldComparisonLink = <<<'OLD'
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
OLD;

    $newComparisonLink = <<<'NEW'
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
NEW;

    $analytics = wfPatch(
        $analytics,
        $oldComparisonLink,
        $newComparisonLink,
        'Enable live comparison for all activity datasets'
    );

    // ======================================
    // REMOVE TEMPORARY DEMO BUTTON LABEL
    // ======================================

    $oldButtonLabel = <<<'OLD'
<?= e(ax(
                            $filters['dataset'] === 'search'
                                ? 'compare_demo'
                                : 'compare_periods'
                        )) ?>
OLD;

    $newButtonLabel = <<<'NEW'
<?= e(ax('compare_periods')) ?>
NEW;

    $analytics = wfPatch(
        $analytics,
        $oldButtonLabel,
        $newButtonLabel,
        'Live Compare Periods button'
    );

    // ======================================
    // ALIGN MAIN ANALYTICS LABELS
    // ======================================

    $analytics = wfPatch(
        $analytics,

        "'result' => ['Search Result', 'Hasil Carian'],",

        "'result' => ['Recorded Facility Link', 'Pautan Fasiliti Direkodkan'],",

        'Main analytics search result label'
    );

    $analytics = wfPatch(
        $analytics,

        '$analyticsTranslations = [',

        <<<'PHP_CODE'
$analyticsTranslations = [

    'facility_directory_source' => [
        'Facilities',
        'Fasiliti'
    ],

PHP_CODE,

        'Facility directory source translation'
    );

    $oldAnalyticsLabel = <<<'OLD'
function analyticsLabel(
    string $label,
    string $group
): string {
OLD;

    $newAnalyticsLabel = <<<'NEW'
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
NEW;

    $analytics = wfPatch(
        $analytics,
        $oldAnalyticsLabel,
        $newAnalyticsLabel,
        'Correct facility activity source label'
    );

    echo "[PASS] All source changes validated."
        . PHP_EOL;

    // ======================================
    // BACKUP ORIGINAL FILES
    // ======================================

    $backupDir = rtrim(
        sys_get_temp_dir(),
        DIRECTORY_SEPARATOR
    )
        . DIRECTORY_SEPARATOR
        . 'wayfinder-live-comparison-'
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

    foreach ($originals as $path => $content) {

        wfWrite(
            $backupDir . '/' . basename($path),
            $content
        );
    }

    echo "[PASS] Original source files backed up."
        . PHP_EOL;

    // ======================================
    // STAGE ALL UPDATES
    // ======================================

    $updates = [

        $paths['live_explorer'] =>
            $explorer,

        $paths['live_comparison'] =>
            $service . PHP_EOL,

        $paths['javascript'] =>
            $js,

        $paths['comparison'] =>
            $page,

        $paths['analytics'] =>
            $analytics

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

    // ======================================
    // JAVASCRIPT SYNTAX VALIDATION
    // ======================================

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
                $stageDir
                . '/analytics-comparison.js'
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
    // INSTALL VALIDATED FILES
    // ======================================

    foreach ($updates as $path => $content) {

        $written[] = $path;

        wfWrite(
            $path,
            $content
        );

        echo '[INSTALLED] '
            . basename($path)
            . PHP_EOL;
    }

    // ======================================
    // INSTALLATION COMPLETE
    // ======================================

    echo PHP_EOL;

    echo "=========================================="
        . PHP_EOL;

    echo "LIVE COMPARISON INSTALLATION COMPLETE"
        . PHP_EOL;

    echo "=========================================="
        . PHP_EOL;

    echo "Search Comparison       : LIVE" . PHP_EOL;
    echo "Navigation Comparison   : LIVE" . PHP_EOL;
    echo "Recognition Comparison  : LIVE" . PHP_EOL;
    echo "Engagement Comparison   : LIVE" . PHP_EOL;
    echo "Registration Comparison : LIVE" . PHP_EOL;

    echo PHP_EOL;

    echo "Previous period filters : FIXED" . PHP_EOL;
    echo "Course filter            : ENABLED" . PHP_EOL;
    echo "Live comparison links    : ENABLED" . PHP_EOL;
    echo "Windows line endings     : NORMALIZED" . PHP_EOL;
    echo "Existing design          : PRESERVED" . PHP_EOL;
    echo "Database records changed : NONE" . PHP_EOL;
    echo "Legacy services          : PRESERVED" . PHP_EOL;

    echo PHP_EOL;

    echo "Backup directory:"
        . PHP_EOL
        . $backupDir
        . PHP_EOL;

    echo PHP_EOL;

    echo "Open admin/analytics-comparison.php to test."
        . PHP_EOL;

} catch (Throwable $exception) {

    // ======================================
    // ROLLBACK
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
                        'Unable to remove newly created file.'
                    );
                }
            }

            echo '[RESTORED] '
                . basename($path)
                . PHP_EOL;

        } catch (Throwable $restoreException) {

            $restoreFailed = true;

            echo '[RESTORE FAILED] '
                . $path
                . PHP_EOL;
        }
    }

    echo PHP_EOL;

    echo '[ERROR] '
        . $exception->getMessage()
        . PHP_EOL;

    if ($backupDir !== null) {

        echo 'Backup directory: '
            . $backupDir
            . PHP_EOL;
    }

    if ($restoreFailed) {

        echo "Manual restoration from backup required."
            . PHP_EOL;
    }

    exit(1);
}