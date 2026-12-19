<?php

declare(strict_types=1);

require_once __DIR__ . '/LiveAnalyticsExplorer.php';

final class LiveAnalyticsComparison
{
    private LiveAnalyticsExplorer $explorer;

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

    // ==========================================
    // CALCULATE GROWTH RATE
    // ==========================================

    private function growth(
        int $current,
        int $previous
    ): ?float {

        if ($previous === 0) {
            return $current === 0 ? 0.0 : null;
        }

        return round(
            (($current - $previous) / $previous) * 100,
            2
        );
    }

    // ==========================================
    // PREPARE COMPARISON PERIOD
    // ==========================================

    public function compare(
        array $input
    ): array {

        $filters = $this->explorer->normalize($input);

        if (!in_array(
            $filters['dataset'],
            self::DATASETS,
            true
        )) {
            throw new InvalidArgumentException(
                'invalid_dataset'
            );
        }

        $mode = ($input['compare_mode'] ?? '')
            === 'custom'
                ? 'custom'
                : 'previous';

        $timezone = new DateTimeZone(
            'Asia/Kuala_Lumpur'
        );

        $currentStart = new DateTimeImmutable(
            $filters['start'],
            $timezone
        );

        $currentEnd = new DateTimeImmutable(
            $filters['end'],
            $timezone
        );

        $currentDays =
            $currentStart->diff($currentEnd)->days + 1;

        $previousFilters = $filters;

        if ($mode === 'previous') {

            $previousEnd = $currentStart
                ->modify('-1 day');

            $previousStart = $previousEnd->modify(
                '-' . ($currentDays - 1) . ' days'
            );

            $previousFilters['start'] =
                $previousStart->format('Y-m-d');

            $previousFilters['end'] =
                $previousEnd->format('Y-m-d');

        } else {

            if (
                empty($input['compare_start']) ||
                empty($input['compare_end']) ||
                !is_string($input['compare_start']) ||
                !is_string($input['compare_end'])
            ) {
                throw new InvalidArgumentException(
                    'invalid_comparison_date'
                );
            }

            $previousFilters['start'] =
                $input['compare_start'];

            $previousFilters['end'] =
                $input['compare_end'];
        }

        $previousFilters = $this->explorer->normalize(
            array_map(
                static fn($value): string =>
                    (string) $value,
                $previousFilters
            )
        );

        // Get all groups before applying Top N.

        $currentFilters = $filters;

        $currentFilters['limit'] = 0;
        $previousFilters['limit'] = 0;

        $current = $this->explorer->analyze(
            $currentFilters
        );

        $previous = $this->explorer->analyze(
            $previousFilters
        );

        // ==========================================
        // ALIGN GROUPS
        // ==========================================

        $currentMap = [];
        $previousMap = [];

        foreach ($current['rows'] as $row) {

            $currentMap[(string) $row['label']] =
                (int) $row['value'];
        }

        foreach ($previous['rows'] as $row) {

            $previousMap[(string) $row['label']] =
                (int) $row['value'];
        }

        $rows = [];

        // Align daily data by relative day number.

        if ($filters['group'] === 'date') {

            $previousStart = new DateTimeImmutable(
                $previousFilters['start'],
                $timezone
            );

            $previousEnd = new DateTimeImmutable(
                $previousFilters['end'],
                $timezone
            );

            $previousDays = $previousStart
                ->diff($previousEnd)->days + 1;

            $maxDays = max(
                $currentDays,
                $previousDays
            );

            for ($i = 0; $i < $maxDays; $i++) {

                $dateA = $i < $currentDays
                    ? $currentStart
                        ->modify("+{$i} days")
                        ->format('Y-m-d')
                    : null;

                $dateB = $i < $previousDays
                    ? $previousStart
                        ->modify("+{$i} days")
                        ->format('Y-m-d')
                    : null;

                $valueA = $dateA !== null
                    ? ($currentMap[$dateA] ?? 0)
                    : null;

                $valueB = $dateB !== null
                    ? ($previousMap[$dateB] ?? 0)
                    : null;

                $comparable =
                    $valueA !== null &&
                    $valueB !== null;

                $rows[] = [
                    'label' => (string) ($i + 1),
                    'current_date' => $dateA,
                    'previous_date' => $dateB,
                    'current' => $valueA,
                    'previous' => $valueB,
                    'difference' => $comparable
                        ? $valueA - $valueB
                        : null,
                    'growth' => $comparable
                        ? $this->growth($valueA, $valueB)
                        : null
                ];
            }

        } else {

            $labels = array_unique(
                array_merge(
                    array_keys($currentMap),
                    array_keys($previousMap)
                )
            );

            foreach ($labels as $label) {

                $valueA = $currentMap[$label] ?? 0;
                $valueB = $previousMap[$label] ?? 0;

                $rows[] = [
                    'label' => (string) $label,
                    'current_date' => null,
                    'previous_date' => null,
                    'current' => $valueA,
                    'previous' => $valueB,
                    'difference' => $valueA - $valueB,
                    'growth' => $this->growth(
                        $valueA,
                        $valueB
                    )
                ];
            }
        }

        // ==========================================
        // SORT RESULTS
        // ==========================================

        usort(
            $rows,
            static function (
                array $a,
                array $b
            ) use ($filters): int {

                if (
                    $filters['group'] === 'date' ||
                    $filters['sort'] === 'label'
                ) {
                    return strnatcasecmp(
                        $a['label'],
                        $b['label']
                    );
                }

                $valueA = $a['current'] ?? 0;
                $valueB = $b['current'] ?? 0;

                $comparison = $filters['sort'] === 'asc'
                    ? $valueA <=> $valueB
                    : $valueB <=> $valueA;

                return $comparison !== 0
                    ? $comparison
                    : strnatcasecmp(
                        $a['label'],
                        $b['label']
                    );
            }
        );

        $totalGroups = count($rows);

        if (
            $filters['limit'] > 0 &&
            $filters['group'] !== 'date'
        ) {
            $rows = array_slice(
                $rows,
                0,
                $filters['limit']
            );
        }

        $previousStart = new DateTimeImmutable(
            $previousFilters['start'],
            $timezone
        );

        $previousEnd = new DateTimeImmutable(
            $previousFilters['end'],
            $timezone
        );

        $previousDays = $previousStart
            ->diff($previousEnd)->days + 1;

        $currentTotal = (int) $current['total'];
        $previousTotal = (int) $previous['total'];

        return [

            'source' => $current['source'],

            'mode' => $mode,

            'filters' => $filters,

            'current_start' => $filters['start'],
            'current_end' => $filters['end'],

            'previous_start' =>
                $previousFilters['start'],

            'previous_end' =>
                $previousFilters['end'],

            'current_days' => $currentDays,
            'previous_days' => $previousDays,

            'current_total' => $currentTotal,
            'previous_total' => $previousTotal,

            'difference' =>
                $currentTotal - $previousTotal,

            'growth' => $this->growth(
                $currentTotal,
                $previousTotal
            ),

            'current_average' => round(
                $currentTotal / $currentDays,
                2
            ),

            'previous_average' => round(
                $previousTotal / $previousDays,
                2
            ),

            'total_groups' => $totalGroups,

            'displayed_groups' => count($rows),

            'rows' => $rows
        ];
    }
}
