<?php

// ==========================================
// FCNFLS - Application Configuration
// ==========================================

require_once __DIR__ . '/session.php';

// Base URL for the project.
$baseUrl = '/dashboard/FTMK-wayfinder/';

// Public-facing system name. Keep technical paths unchanged.
define('APP_NAME', 'FTMK Wayfinder');

// Supported languages.
$supportedLanguages = ['en', 'ms'];

// ==========================================
// Handle language switching
// ==========================================

if (
    isset($_GET['lang'])
    && is_string($_GET['lang'])
) {

    $requestedLanguage = $_GET['lang'];

    if (
        in_array(
            $requestedLanguage,
            $supportedLanguages,
            true
        )
    ) {

        $_SESSION['language'] = $requestedLanguage;
    }
}

// ==========================================
// Generate language switch URLs
// ==========================================

if (!function_exists('languageUrl')) {

    function languageUrl(string $newLanguage): string
    {
        $supported = ['en', 'ms'];

        if (
            !in_array(
                $newLanguage,
                $supported,
                true
            )
        ) {

            $newLanguage = 'en';
        }

        $requestUri = $_SERVER['REQUEST_URI']
            ?? '/dashboard/FTMK-wayfinder/';

        $path = parse_url(
            $requestUri,
            PHP_URL_PATH
        );

        $query = parse_url(
            $requestUri,
            PHP_URL_QUERY
        );

        if (
            !is_string($path)
            || $path === ''
            || !str_starts_with($path, '/')
            || str_starts_with($path, '//')
        ) {

            $path = '/dashboard/FTMK-wayfinder/';
        }

        $params = [];

        if (is_string($query)) {

            parse_str($query, $params);
        }

        $params['lang'] = $newLanguage;

        return $path
            . '?'
            . http_build_query($params);
    }
}

// ==========================================
// Application Language
// ==========================================

$language = $_SESSION['language'] ?? 'en';

if (
    !in_array(
        $language,
        $supportedLanguages,
        true
    )
) {

    $language = 'en';
}

// ==========================================
// Load Translation Dictionary
// ==========================================

$translations = require __DIR__
    . '/../lang/'
    . $language
    . '.php';

// ==========================================
// Translation Helper
// ==========================================

if (!function_exists('t')) {

    function t(string $key): string
    {
        global $translations;

        return $translations[$key] ?? $key;
    }
}

// ==========================================
// HTML Escaping Helper
// ==========================================

if (!function_exists('e')) {

    function e(?string $value): string
    {
        return htmlspecialchars(
            $value ?? '',
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
    }
}