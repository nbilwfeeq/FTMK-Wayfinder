<?php

// ==========================================
// FCNFLS - Secure Session Configuration
// ==========================================

require_once __DIR__ . '/environment.php';

if (session_status() === PHP_SESSION_NONE) {

    $isHttps = !empty($_SERVER['HTTPS'])
        && strtolower($_SERVER['HTTPS']) !== 'off';

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');

    session_name('FCNFLS_SESSION');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => WAYFINDER_BASE_URL,
        'domain' => '',
        'secure' => ($isHttps || WAYFINDER_ENV === 'production'),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

// ==========================================
// Authentication Session Limits
// ==========================================

const FCNFLS_SESSION_TIMEOUT = 1800;
const FCNFLS_SESSION_MAX_AGE = 28800;

// ==========================================
// Authentication CSRF Token
// ==========================================

function authCsrfToken(): string
{
    if (empty($_SESSION['auth_csrf_token'])) {

        $_SESSION['auth_csrf_token'] =
            bin2hex(random_bytes(32));
    }

    return $_SESSION['auth_csrf_token'];
}

function authVerifyCsrf($token): bool
{
    return is_string($token)
        && isset($_SESSION['auth_csrf_token'])
        && hash_equals(
            $_SESSION['auth_csrf_token'],
            $token
        );
}

// ==========================================
// Clear Authentication
// ==========================================

function authClearSession(): void
{
    unset(
        $_SESSION['auth'],
        $_SESSION['auth_csrf_token'],
        $_SESSION['admin_csrf_token']
    );

    session_regenerate_id(true);
}

// ==========================================
// Create Authenticated Session
// ==========================================

function authCreateSession(array $user): void
{
    authClearSession();

    $_SESSION['auth'] = [

        'user_id' => (int) $user['user_id'],

        'role' => $user['role'],

        'session_version' =>
            (int) $user['session_version'],

        'login_at' => time(),

        'last_activity' => time()
    ];
}

// ==========================================
// Validate Authenticated Session
// ==========================================

function authSession(): ?array
{
    $auth = $_SESSION['auth'] ?? null;

    if (!is_array($auth)) {
        return null;
    }

    $now = time();

    $lastActivity = (int) (
        $auth['last_activity'] ?? 0
    );

    $loginAt = (int) (
        $auth['login_at'] ?? 0
    );

    if (
        empty($auth['user_id'])
        || $now - $lastActivity >= FCNFLS_SESSION_TIMEOUT
        || $now - $loginAt >= FCNFLS_SESSION_MAX_AGE
    ) {

        authClearSession();

        return null;
    }

    return $auth;
}

function authTouchSession(): void
{
    if (isset($_SESSION['auth'])) {

        $_SESSION['auth']['last_activity'] = time();
    }
}