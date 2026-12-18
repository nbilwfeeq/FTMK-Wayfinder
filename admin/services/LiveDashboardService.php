<?php

declare(strict_types=1);

// ==========================================
// FTMK WAYFINDER
// Live Dashboard Analytics Service
// ==========================================

final class LiveDashboardService
{
    private PDO $pdo;

    private DateTimeZone $timezone;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;

        $this->timezone = new DateTimeZone(
            'Asia/Kuala_Lumpur'
        );

        // Interpret TIMESTAMP values in Malaysian time.

        $this->pdo->exec(
            "SET SESSION time_zone = '+08:00'"
        );
    }

    // ======================================
    // EXECUTE PREPARED QUERY
    // ======================================

    private function query(
        string $sql,
        array $params = []
    ): array {

        $statement = $this->pdo->prepare($sql);

        $statement->execute($params);

        return $statement->fetchAll(
            PDO::FETCH_ASSOC
        );
    }

    // ======================================
    // DATE RANGE
    // ======================================

    private function getDateRange(
        int $period
    ): array {

        if (!in_array(
            $period,
            [7, 30, 90],
            true
        )) {
            $period = 30;
        }

        $today = new DateTimeImmutable(
            'today',
            $this->timezone
        );

        $start = $today->modify(
            '-' . ($period - 1) . ' days'
        );

        $end = $today->modify('+1 day');

        return [

            'period' => $period,

            'today' => $today,

            'start_date' => $start,

            'start' => $start->format(
                'Y-m-d H:i:s'
            ),

            'end' => $end->format(
                'Y-m-d H:i:s'
            )

        ];
    }

    // ======================================
    // LIVE ACTIVITY SUMMARY
    // ======================================

    private function getActivitySummary(
        array $params
    ): array {

        $rows = $this->query(
            "
            SELECT

                COUNT(*) AS total_events,

                SUM(
                    CASE
                        WHEN event_type = 'search'
                        THEN 1
                        ELSE 0
                    END
                ) AS total_searches,

                SUM(
                    CASE
                        WHEN event_type = 'route'
                        THEN 1
                        ELSE 0
                    END
                ) AS total_routes,

                SUM(
                    CASE
                        WHEN event_type = 'route'
                        AND outcome = 'generated'
                        THEN 1
                        ELSE 0
                    END
                ) AS routes_generated,

                SUM(
                    CASE
                        WHEN event_type = 'route'
                        AND outcome = 'unavailable'
                        THEN 1
                        ELSE 0
                    END
                ) AS routes_unavailable,

                SUM(
                    CASE
                        WHEN event_type = 'recognition'
                        THEN 1
                        ELSE 0
                    END
                ) AS total_recognition,

                SUM(
                    CASE
                        WHEN event_type = 'recognition'
                        AND outcome = 'matched'
                        THEN 1
                        ELSE 0
                    END
                ) AS recognition_matched,

                SUM(
                    CASE
                        WHEN event_type = 'recognition'
                        AND outcome = 'ambiguous'
                        THEN 1
                        ELSE 0
                    END
                ) AS recognition_ambiguous,

                SUM(
                    CASE
                        WHEN event_type = 'recognition'
                        AND outcome = 'not_found'
                        THEN 1
                        ELSE 0
                    END
                ) AS recognition_not_found,

                SUM(
                    CASE
                        WHEN event_type = 'recognition'
                        AND outcome = 'error'
                        THEN 1
                        ELSE 0
                    END
                ) AS recognition_errors,

                COUNT(
                    DISTINCT student_id
                ) AS active_students,

                SUM(
                    CASE
                        WHEN student_id IS NULL
                        THEN 1
                        ELSE 0
                    END
                ) AS guest_events,

                SUM(
                    CASE
                        WHEN student_id IS NOT NULL
                        THEN 1
                        ELSE 0
                    END
                ) AS student_events

            FROM wayfinder_activity_events

            WHERE created_at >= :start_date

            AND created_at < :end_date
            ",
            $params
        );

        $row = $rows[0] ?? [];

        $keys = [

            'total_events',
            'total_searches',
            'total_routes',
            'routes_generated',
            'routes_unavailable',
            'total_recognition',
            'recognition_matched',
            'recognition_ambiguous',
            'recognition_not_found',
            'recognition_errors',
            'active_students',
            'guest_events',
            'student_events'

        ];

        $summary = [];

        foreach ($keys as $key) {

            $summary[$key] = (int) (
                $row[$key] ?? 0
            );
        }

        return $summary;
    }

    // ======================================
    // ROUTE GENERATION SUCCESS RATE
    // ======================================

    private function getRouteSummary(
        array $activity
    ): array {

        $generated =
            $activity['routes_generated'];

        $unavailable =
            $activity['routes_unavailable'];

        $total = $generated + $unavailable;

        return [

            'total' => $total,

            'successful' => $generated,

            'failed' => $unavailable,

            'success_rate' => $total > 0

                ? round(
                    ($generated / $total) * 100,
                    1
                )

                : null

        ];
    }

    // ======================================
    // DAILY SEARCH TREND
    // ======================================

    private function getDailyTrend(
        array $range,
        array $params
    ): array {

        $grouped = [];

        $date = $range['start_date'];

        for (
            $i = 0;
            $i < $range['period'];
            $i++
        ) {

            $grouped[
                $date->format('Y-m-d')
            ] = 0;

            $date = $date->modify('+1 day');
        }

        $rows = $this->query(
            "
            SELECT

                DATE(created_at) AS search_date,

                COUNT(*) AS total

            FROM wayfinder_activity_events

            WHERE event_type = 'search'

            AND created_at >= :start_date

            AND created_at < :end_date

            GROUP BY DATE(created_at)

            ORDER BY search_date ASC
            ",
            $params
        );

        foreach ($rows as $row) {

            $key = (string) $row['search_date'];

            if (array_key_exists($key, $grouped)) {

                $grouped[$key] =
                    (int) $row['total'];
            }
        }

        return [

            'labels' => array_keys($grouped),

            'values' => array_values($grouped)

        ];
    }

    // ======================================
    // PEAK SEARCH HOURS
    // ======================================

    private function getHourlyTrend(
        array $params
    ): array {

        $hours = array_fill(0, 24, 0);

        $rows = $this->query(
            "
            SELECT

                HOUR(created_at) AS search_hour,

                COUNT(*) AS total

            FROM wayfinder_activity_events

            WHERE event_type = 'search'

            AND created_at >= :start_date

            AND created_at < :end_date

            GROUP BY HOUR(created_at)

            ORDER BY search_hour ASC
            ",
            $params
        );

        foreach ($rows as $row) {

            $hour = (int) $row['search_hour'];

            if (isset($hours[$hour])) {

                $hours[$hour] =
                    (int) $row['total'];
            }
        }

        $labels = [];

        for ($hour = 0; $hour < 24; $hour++) {

            $labels[] = sprintf(
                '%02d:00',
                $hour
            );
        }

        return [

            'labels' => $labels,

            'values' => array_values($hours)

        ];
    }

    // ======================================
    // MOST SEARCHED FACILITIES
    // ======================================

    private function getTopFacilities(
        array $params,
        string $language
    ): array {

        $rows = $this->query(
            "
            SELECT

                f.facility_id,

                f.facility_name,

                f.facility_name_ms,

                COUNT(*) AS total

            FROM wayfinder_activity_events e

            INNER JOIN facilities f

                ON e.facility_id = f.facility_id

            WHERE e.event_type = 'search'

            AND e.created_at >= :start_date

            AND e.created_at < :end_date

            GROUP BY

                f.facility_id,

                f.facility_name,

                f.facility_name_ms

            ORDER BY

                total DESC,

                f.facility_id ASC

            LIMIT 5
            ",
            $params
        );

        $result = [];

        foreach ($rows as $row) {

            $englishName = trim(
                (string) $row['facility_name']
            );

            $malayName = trim(
                (string) (
                    $row['facility_name_ms'] ?? ''
                )
            );

            $name = $language === 'ms'
                && $malayName !== ''

                    ? $malayName

                    : $englishName;

            $result[] = [

                'facility_id' =>
                    (int) $row['facility_id'],

                'name' => $name,

                'total' =>
                    (int) $row['total']

            ];
        }

        return $result;
    }

    // ======================================
    // SEARCH METHODS
    // ======================================

    private function getSearchMethods(
        array $params
    ): array {

        $methods = [

            'keyword' => 0,

            'filter' => 0,

            'selection' => 0

        ];

        $rows = $this->query(
            "
            SELECT

                search_type,

                COUNT(*) AS total

            FROM wayfinder_activity_events

            WHERE event_type = 'search'

            AND created_at >= :start_date

            AND created_at < :end_date

            GROUP BY search_type
            ",
            $params
        );

        foreach ($rows as $row) {

            $type = $row['search_type'];

            if (
                is_string($type)
                && array_key_exists(
                    $type,
                    $methods
                )
            ) {

                $methods[$type] =
                    (int) $row['total'];
            }
        }

        return $methods;
    }

    // ======================================
    // COMPLETE DASHBOARD SNAPSHOT
    // ======================================

    public function getSnapshot(
        int $period = 30,
        string $language = 'en'
    ): array {

        $range = $this->getDateRange(
            $period
        );

        $params = [

            'start_date' => $range['start'],

            'end_date' => $range['end']

        ];

        $activity = $this->getActivitySummary(
            $params
        );

        return [

            'source' => 'live',

            'period' => $range['period'],

            'activity' => $activity,

            'routeSummary' =>
                $this->getRouteSummary(
                    $activity
                ),

            'dailyTrend' =>
                $this->getDailyTrend(
                    $range,
                    $params
                ),

            'hourlyTrend' =>
                $this->getHourlyTrend(
                    $params
                ),

            'topFacilities' =>
                $this->getTopFacilities(
                    $params,
                    $language
                ),

            'searchMethods' =>
                $this->getSearchMethods(
                    $params
                )

        ];
    }
}
