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
