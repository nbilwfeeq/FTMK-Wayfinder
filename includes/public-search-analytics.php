<?php

// ==========================================
// FTMK WAYFINDER
// Public Search Analytics Configuration
// ==========================================

function wfPublicSearchAnalyticsConfig(
    string $baseUrl
): array {

    if (session_status() !== PHP_SESSION_ACTIVE) {

        return [
            'enabled' => false
        ];

    }

    // Prevent shared caching of session tokens.

    if (!headers_sent()) {

        header(
            'Cache-Control: private, no-store'
        );

    }

    // Reuse the existing analytics API token.

    $token =
        $_SESSION['wf_analytics_csrf'] ?? null;

    if (

        !is_string($token)

        || !preg_match(
            '/^[a-f0-9]{64}$/D',
            $token
        )

    ) {

        $token = bin2hex(
            random_bytes(32)
        );

        $_SESSION['wf_analytics_csrf'] =
            $token;

    }

    $base = rtrim($baseUrl, '/') . '/';

    return [

        'enabled' => true,

        'token' => $token,

        'endpoint' =>
            $base . 'api/activity-event.php',

        'detailsUrl' =>
            $base . 'pages/facility-details.php',

        'directoryUrl' =>
            $base . 'pages/facilities.php'

    ];

}


// ==========================================
// RENDER PUBLIC ANALYTICS SCRIPTS
// ==========================================

function wfRenderPublicSearchAnalytics(

    array $config,

    string $baseUrl

): void {

    $json = json_encode(

        $config,

        JSON_HEX_TAG

        | JSON_HEX_AMP

        | JSON_HEX_APOS

        | JSON_HEX_QUOT

        | JSON_INVALID_UTF8_SUBSTITUTE

    );

    if ($json === false) {

        return;

    }

    $scriptUrl = htmlspecialchars(

        rtrim($baseUrl, '/')

            . '/assets/js/public-search-analytics.js',

        ENT_QUOTES | ENT_SUBSTITUTE,

        'UTF-8'

    );

    echo "\n";

    echo '<script type="application/json" '
        . 'id="wf-public-analytics-config">';

    echo $json;

    echo '</script>';

    echo "\n";

    echo '<script src="'
        . $scriptUrl
        . '" defer></script>';

    echo "\n";

}