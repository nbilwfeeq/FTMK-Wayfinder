<?php

declare(strict_types=1);

final class AnalyticsExplorer
{
    private PDO $pdo;

    public const DATASETS = [
        'facilities' => [
            'floor', 'category', 'block'
        ],
        'students' => [
            'course', 'status'
        ],
        'registrations' => [
            'date', 'role'
        ],
        'search' => [
            'date', 'floor', 'category',
            'facility', 'hour', 'search_type',
            'result'
        ]
    ];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ======================================
    // FILTER OPTIONS
    // ======================================

    public function getFloors(): array
    {
        return $this->pdo->query(
            "SELECT floor_id, floor_no
             FROM floors
             ORDER BY floor_no"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getFacilities(): array
    {
        return $this->pdo->query(
            "SELECT
                f.facility_id,
                f.facility_name,
                f.facility_name_ms,
                f.facility_type,
                f.floor_id,
                f.block_code,
                fl.floor_no
             FROM facilities f
             INNER JOIN floors fl
                ON f.floor_id = fl.floor_id
             ORDER BY f.facility_id"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    // ======================================
    // NORMALIZE FILTERS
    // ======================================

    public function normalize(array $input): array
    {
        $read = static function (
            string $key,
            string $default = ''
        ) use ($input): string {

            return isset($input[$key])
                && is_string($input[$key])
                ? trim($input[$key])
                : $default;
        };

        $timezone = new DateTimeZone(
            'Asia/Kuala_Lumpur'
        );

        $today = new DateTimeImmutable(
            'today',
            $timezone
        );

        $dataset = $read('dataset', 'search');

        if (!isset(self::DATASETS[$dataset])) {
            $dataset = 'search';
        }

        $group = $read(
            'group',
            self::DATASETS[$dataset][0]
        );

        if (!in_array(
            $group,
            self::DATASETS[$dataset],
            true
        )) {
            $group = self::DATASETS[$dataset][0];
        }

        $start = $read(
            'start',
            $today->modify('-29 days')->format('Y-m-d')
        );

        $end = $read(
            'end',
            $today->format('Y-m-d')
        );

        $parseDate = static function (
            string $value
        ) use ($timezone): DateTimeImmutable {

            $date = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $value,
                $timezone
            );

            if (
                !$date ||
                $date->format('Y-m-d') !== $value
            ) {
                throw new InvalidArgumentException(
                    'invalid_date'
                );
            }

            return $date;
        };

        $startDate = $parseDate($start);
        $endDate = $parseDate($end);

        if ($startDate > $endDate) {
            throw new InvalidArgumentException(
                'invalid_range'
            );
        }

        if ($endDate > $today) {
            throw new InvalidArgumentException(
                'future_date'
            );
        }

        if ($startDate->diff($endDate)->days > 365) {
            throw new InvalidArgumentException(
                'range_too_long'
            );
        }

        $chart = $read('chart', 'bar');

        if (!in_array(
            $chart,
            ['bar', 'line', 'doughnut'],
            true
        )) {
            $chart = 'bar';
        }

        $sort = $read('sort', 'desc');

        if (!in_array(
            $sort,
            ['asc', 'desc', 'label'],
            true
        )) {
            $sort = 'desc';
        }

        $limit = (int) $read('limit', '10');

        if (!in_array(
            $limit,
            [5, 10, 20, 50, 0],
            true
        )) {
            $limit = 10;
        }

        $floor = max(0, (int) $read('floor', '0'));

        $facility = max(
            0,
            (int) $read('facility', '0')
        );

        $category = $read('category');

        $categories = [
            'lecture', 'lab', 'research_lab',
            'studio', 'meeting', 'common_area',
            'recreation', 'toilet', 'surau', 'other'
        ];

        if (!in_array(
            $category,
            $categories,
            true
        )) {
            $category = '';
        }

        $course = strtoupper($read('course'));

        $courses = require __DIR__
            . '/../../config/courses.php';

        if (!isset($courses[$course])) {
            $course = '';
        }

        return [
            'dataset' => $dataset,
            'group' => $group,
            'start' => $start,
            'end' => $end,
            'chart' => $chart,
            'sort' => $sort,
            'limit' => $limit,
            'floor' => $floor,
            'facility' => $facility,
            'category' => $category,
            'course' => $course
        ];
    }

    // ======================================
    // LIVE FACILITY DATA
    // ======================================

    private function facilityRows(
        array $filters
    ): array {

        $rows = [];

        foreach ($this->getFacilities() as $facility) {

            if (!$this->matchesFacility(
                $facility,
                $filters
            )) {
                continue;
            }

            $label = match ($filters['group']) {

                'floor' =>
                    (string) $facility['floor_no'],

                'category' =>
                    $facility['facility_type'],

                'block' =>
                    $facility['block_code'] ?? 'unknown',

                default => 'unknown'
            };

            $rows[] = [
                'label' => $label,
                'value' => 1
            ];
        }

        return $rows;
    }

    // ======================================
    // LIVE STUDENT DATA
    // ======================================

    private function studentRows(
        array $filters
    ): array {

        $groupColumn = $filters['group'] === 'status'

            ? "CASE WHEN u.is_active = 1
                THEN 'active'
                ELSE 'inactive' END"

            : "s.course";

        $sql = "
            SELECT
                {$groupColumn} AS label,
                COUNT(*) AS value
            FROM students s
            INNER JOIN users u
                ON s.user_id = u.user_id
            WHERE u.role = 'student'
        ";

        $params = [];

        if ($filters['course'] !== '') {
            $sql .= ' AND s.course = ?';
            $params[] = $filters['course'];
        }

        $sql .= " GROUP BY {$groupColumn}";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ======================================
    // LIVE REGISTRATION DATA
    // ======================================

    private function registrationRows(
        array $filters
    ): array {

        $groupColumn = $filters['group'] === 'role'

            ? 'role'

            : 'DATE(created_at)';

        $stmt = $this->pdo->prepare(
            "SELECT
                {$groupColumn} AS label,
                COUNT(*) AS value
             FROM users
             WHERE created_at >= ?
             AND created_at < DATE_ADD(?, INTERVAL 1 DAY)
             GROUP BY {$groupColumn}"
        );

        $stmt->execute([
            $filters['start'],
            $filters['end']
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ======================================
    // FACILITY FILTER MATCHING
    // ======================================

    private function matchesFacility(
        array $facility,
        array $filters
    ): bool {

        if (
            $filters['floor'] > 0 &&
            (int) $facility['floor_id']
                !== $filters['floor']
        ) {
            return false;
        }

        if (
            $filters['facility'] > 0 &&
            (int) $facility['facility_id']
                !== $filters['facility']
        ) {
            return false;
        }

        if (
            $filters['category'] !== '' &&
            $facility['facility_type']
                !== $filters['category']
        ) {
            return false;
        }

        return true;
    }

    // ======================================
    // AGGREGATION & SORTING
    // ======================================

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

        $raw = match ($filters['dataset']) {

            'facilities' =>
                $this->facilityRows($filters),

            'students' =>
                $this->studentRows($filters),

            'registrations' =>
                $this->registrationRows($filters),


            default => []
        };

        $grouped = [];

        foreach ($raw as $row) {

            $label = (string) $row['label'];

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

                $comparison = $filters['sort'] === 'asc'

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
}