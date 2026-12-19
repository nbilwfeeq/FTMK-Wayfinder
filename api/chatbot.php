<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function wfChatResponse(int $status, array $body): void
{
    http_response_code($status);
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

$lang = ($language ?? 'en') === 'ms' ? 'ms' : 'en';
$error = $lang === 'ms' ? 'Chat tidak tersedia buat sementara waktu.' : 'The assistant is temporarily unavailable.';

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        wfChatResponse(405, ['success' => false, 'message' => $error]);
    }
    $site = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '';
    if ($site !== '' && !in_array($site, ['same-origin', 'none'], true)) {
        wfChatResponse(403, ['success' => false, 'message' => $error]);
    }
    $token = $_SESSION['wf_chat_csrf'] ?? '';
    $sent = $_SERVER['HTTP_X_WAYFINDER_CHAT_CSRF'] ?? '';
    if (!is_string($token) || $token === '' || !is_string($sent) || !hash_equals($token, $sent)) {
        wfChatResponse(403, ['success' => false, 'message' => $lang === 'ms'
            ? 'Sila muat semula halaman.' : 'Please refresh this page.']);
    }
    if (!str_starts_with(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) {
        wfChatResponse(415, ['success' => false, 'message' => $error]);
    }
    $raw = file_get_contents('php://input', false, null, 0, 4097);
    if ($raw === false || strlen($raw) > 4096) {
        wfChatResponse(413, ['success' => false, 'message' => $error]);
    }
    $input = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
    if (!is_array($input)) {
        wfChatResponse(400, ['success' => false, 'message' => $error]);
    }

    $now = time();
    $rate = $_SESSION['wf_chat_rate'] ?? ['start' => $now, 'count' => 0];
    if ($now - (int) $rate['start'] >= 60) $rate = ['start' => $now, 'count' => 0];
    if ((int) $rate['count'] >= 24) {
        header('Retry-After: 60');
        wfChatResponse(429, ['success' => false, 'message' => $lang === 'ms'
            ? 'Terlalu banyak mesej. Cuba lagi sebentar.' : 'Too many messages. Please try again shortly.']);
    }
    $rate['count']++;
    $_SESSION['wf_chat_rate'] = $rate;

    if (($input['reset'] ?? false) === true) {
        unset($_SESSION['wf_chat_context']);
        wfChatResponse(200, ['success' => true]);
    }

    $message = $input['message'] ?? null;
    if (!is_string($message) || trim($message) === '' || mb_strlen($message, 'UTF-8') > 250) {
        wfChatResponse(422, ['success' => false, 'message' => $lang === 'ms'
            ? 'Masukkan soalan sehingga 250 aksara.' : 'Enter a question of up to 250 characters.']);
    }

    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/../services/WayfinderChatbot.php';

    $context = $_SESSION['wf_chat_context'] ?? [];
    $assistant = new WayfinderChatbot($pdo, $baseUrl);
    $answer = $assistant->answer(trim($message), $lang, $context);
    $_SESSION['wf_chat_context'] = $context;

    wfChatResponse(200, ['success' => true] + $answer);
} catch (JsonException $exception) {
    wfChatResponse(400, ['success' => false, 'message' => $error]);
} catch (Throwable $exception) {
    error_log('FTMK Wayfinder chatbot: ' . $exception->getMessage());
    wfChatResponse(500, ['success' => false, 'message' => $error]);
}
