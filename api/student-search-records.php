<?php

/**
 * FTMK Wayfinder — authenticated student search records.
 * Reads the existing activity stream; no duplicate search table is created.
 */

require_once __DIR__ . '/../includes/student-auth.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');

function studentSearchRecordsReply(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    studentSearchRecordsReply(405, [
        'success' => false,
        'message' => 'Method not allowed.'
    ]);
}

try {
    // studentCurrentUser() enforces a valid, active student session.
    $student = studentCurrentUser();
    $studentId = (int) $student['student_id'];

    $page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
    $page = max(1, (int) ($page ?: 1));

    $perPage = 10;
    $offset = ($page - 1) * $perPage;

    $keyword = $_GET['q'] ?? '';
    if (!is_string($keyword)) {
        $keyword = '';
    }
    $keyword = trim(mb_substr($keyword, 0, 100));

    $source = $_GET['source'] ?? '';
    if (!is_string($source) || !in_array($source, ['', 'homepage', 'facilities', 'campus_map'], true)) {
        $source = '';
    }

    $where = [
        'e.student_id = :student_id',
        "e.event_type = 'search'"
    ];

    $params = [
        'student_id' => $studentId
    ];

    if ($keyword !== '') {
        $where[] = '(e.search_keyword LIKE :keyword_search OR f.facility_name LIKE :facility_search OR f.facility_name_ms LIKE :facility_search_ms)';
        $needle = '%' . $keyword . '%';
        $params['keyword_search'] = $needle;
        $params['facility_search'] = $needle;
        $params['facility_search_ms'] = $needle;
    }

    if ($source !== '') {
        $where[] = 'e.source = :source';
        $params['source'] = $source;
    }

    $whereSql = implode(' AND ', $where);

    $count = $pdo->prepare(
        'SELECT COUNT(*)
         FROM wayfinder_activity_events e
         LEFT JOIN facilities f ON f.facility_id = e.facility_id
         WHERE ' . $whereSql
    );
    $count->execute($params);
    $total = (int) $count->fetchColumn();

    $pages = max(1, (int) ceil($total / $perPage));
    $page = min($page, $pages);
    $offset = ($page - 1) * $perPage;

    $statement = $pdo->prepare(
        'SELECT
            e.event_id,
            e.source,
            e.search_type,
            e.search_keyword,
            e.outcome,
            e.created_at,
            f.facility_name,
            f.facility_name_ms
         FROM wayfinder_activity_events e
         LEFT JOIN facilities f ON f.facility_id = e.facility_id
         WHERE ' . $whereSql . '
         ORDER BY e.created_at DESC, e.event_id DESC
         LIMIT :limit OFFSET :offset'
    );

    foreach ($params as $name => $value) {
        $statement->bindValue(':' . $name, $value, PDO::PARAM_STR);
    }
    $statement->bindValue(':student_id', $studentId, PDO::PARAM_INT);
    $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
    $statement->execute();

    studentSearchRecordsReply(200, [
        'success' => true,
        'records' => $statement->fetchAll(PDO::FETCH_ASSOC),
        'pagination' => [
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'pages' => $pages
        ]
    ]);
} catch (Throwable $exception) {
    error_log('FTMK Wayfinder student search records: ' . $exception->getMessage());
    studentSearchRecordsReply(500, [
        'success' => false,
        'message' => 'Unable to load search records.'
    ]);
}
