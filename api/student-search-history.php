<?php
/**
 * FTMK Wayfinder — private student search history API.
 * The student identity is always resolved from the authenticated server session.
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/AuthService.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

function wfHistoryReply(int $status, array $data = []): never
{
    http_response_code($status);
    echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

try {
    if (($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') !== '' &&
        !in_array($_SERVER['HTTP_SEC_FETCH_SITE'], ['same-origin', 'none'], true)) {
        wfHistoryReply(403, ['success' => false]);
    }

    $auth = new AuthService($pdo);
    $user = $auth->currentUser();

    if (!$user || ($user['role'] ?? '') !== 'student') {
        wfHistoryReply(401, ['success' => false, 'message' => 'Student login required.']);
    }

    $studentQuery = $pdo->prepare(
        'SELECT student_id FROM students WHERE user_id = ? LIMIT 1'
    );
    $studentQuery->execute([(int) $user['user_id']]);
    $studentId = $studentQuery->fetchColumn();

    if ($studentId === false) {
        wfHistoryReply(403, ['success' => false]);
    }
    $studentId = (int) $studentId;

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method !== 'GET') {
        $sessionToken = $_SESSION['wf_analytics_csrf'] ?? '';
        $requestToken = $_SERVER['HTTP_X_WAYFINDER_CSRF'] ?? '';

        if (!is_string($sessionToken) || $sessionToken === '' ||
            !is_string($requestToken) || !hash_equals($sessionToken, $requestToken)) {
            wfHistoryReply(403, ['success' => false, 'message' => 'Invalid request token.']);
        }
    }

    if ($method === 'GET') {
        $query = $pdo->prepare(
            'SELECT search_id, search_term, searched_at
             FROM wayfinder_student_search_history
             WHERE student_id = ?
             ORDER BY searched_at DESC, search_id DESC
             LIMIT 12'
        );
        $query->execute([$studentId]);
        wfHistoryReply(200, ['success' => true, 'items' => $query->fetchAll(PDO::FETCH_ASSOC)]);
    }

    if ($method === 'POST') {
        $raw = file_get_contents('php://input', false, null, 0, 4097);
        if ($raw === false || strlen($raw) > 4096) {
            wfHistoryReply(413, ['success' => false]);
        }
        $input = json_decode($raw, true);
        if (!is_array($input) || !is_string($input['search_term'] ?? null)) {
            wfHistoryReply(422, ['success' => false]);
        }

        $term = trim($input['search_term']);
        if ($term === '' || mb_strlen($term) > 150) {
            wfHistoryReply(422, ['success' => false]);
        }

        $insert = $pdo->prepare(
            'INSERT INTO wayfinder_student_search_history (student_id, search_term)
             VALUES (?, ?)'
        );
        $insert->execute([$studentId, $term]);

        // Keep the latest 30 records per student.
        $trim = $pdo->prepare(
            'DELETE FROM wayfinder_student_search_history
             WHERE student_id = ?
               AND search_id NOT IN (
                   SELECT search_id FROM (
                       SELECT search_id
                       FROM wayfinder_student_search_history
                       WHERE student_id = ?
                       ORDER BY searched_at DESC, search_id DESC
                       LIMIT 30
                   ) AS latest_records
               )'
        );
        $trim->execute([$studentId, $studentId]);

        wfHistoryReply(201, ['success' => true]);
    }

    if ($method === 'DELETE') {
        $delete = $pdo->prepare(
            'DELETE FROM wayfinder_student_search_history WHERE student_id = ?'
        );
        $delete->execute([$studentId]);
        wfHistoryReply(200, ['success' => true]);
    }

    header('Allow: GET, POST, DELETE');
    wfHistoryReply(405, ['success' => false]);
} catch (Throwable $exception) {
    error_log('FTMK Wayfinder student search history: ' . $exception->getMessage());
    wfHistoryReply(500, ['success' => false]);
}