<?php

declare(strict_types=1);

// ==========================================
// FTMK WAYFINDER
// Central Environment Configuration
// ==========================================

function wayfinderConfig(): array
{
    static $config = null;

    if ($config !== null) {

        return $config;
    }

    $projectRoot = dirname(__DIR__);

    $external = [];

    $environment = getenv('WAYFINDER_ENV');

    $configFile = getenv(
        'WAYFINDER_CONFIG_FILE'
    );

    // ======================================
    // DISCOVER LOCAL XAMPP CONFIGURATION
    // ======================================

    if (
        ($configFile === false || $configFile === '')

        && PHP_OS_FAMILY === 'Windows'

        && (
            $environment === false
            || $environment === ''
            || strtolower($environment) === 'local'
        )

        && strcasecmp(
            basename(dirname($projectRoot)),
            'dashboard'
        ) === 0

        && strcasecmp(
            basename(dirname($projectRoot, 2)),
            'htdocs'
        ) === 0
    ) {

        $candidate =

            dirname($projectRoot, 3)

            . DIRECTORY_SEPARATOR

            . 'ftmk-wayfinder.local.php';

        if (is_file($candidate)) {

            $configFile = $candidate;
        }
    }

    // ======================================
    // LOAD EXTERNAL CONFIGURATION
    // ======================================

    if (
        is_string($configFile)
        && $configFile !== ''
    ) {

        $resolved = realpath(
            $configFile
        );

        if (
            $resolved === false
            || !is_file($resolved)
            || !is_readable($resolved)
        ) {

            throw new RuntimeException(
                'External configuration is unavailable.'
            );
        }

        $normalizePath = static function (
            string $path
        ): string {

            $path = rtrim(
                str_replace('\\', '/', $path),
                '/'
            );

            return PHP_OS_FAMILY === 'Windows'

                ? strtolower($path)

                : $path;
        };

        $privatePath = $normalizePath(
            $resolved
        );

        $protectedRoots = [
            $projectRoot
        ];

        $documentRoot =
            $_SERVER['DOCUMENT_ROOT'] ?? '';

        if ($documentRoot !== '') {

            $resolvedDocumentRoot =
                realpath($documentRoot);

            if (
                $resolvedDocumentRoot !== false
            ) {

                $protectedRoots[] =
                    $resolvedDocumentRoot;
            }
        }

        foreach (
            $protectedRoots as $protectedRoot
        ) {

            $protectedRoot = $normalizePath(
                $protectedRoot
            );

            if (

                $privatePath === $protectedRoot

                || str_starts_with(
                    $privatePath,
                    $protectedRoot . '/'
                )

            ) {

                throw new RuntimeException(
                    'External configuration must be '
                    . 'stored outside the web root.'
                );
            }
        }

        $loaded = (

            static function (
                string $path
            ) {

                return require $path;

            }

        )($resolved);

        if (!is_array($loaded)) {

            throw new RuntimeException(
                'Invalid external configuration.'
            );
        }

        $external = $loaded;
    }

    // ======================================
    // ENVIRONMENT VARIABLE RESOLVER
    // ======================================

    $read = static function (

        string $key,

        string $variable,

        string $default = ''

    ) use ($external): string {

        $value = getenv($variable);

        if ($value !== false) {

            return $value;
        }

        if (

            array_key_exists(
                $key,
                $external
            )

            && is_scalar($external[$key])

        ) {

            return (string) $external[$key];
        }

        return $default;
    };

    $mode = strtolower(
        trim(
            $read(
                'environment',
                'WAYFINDER_ENV'
            )
        )
    );

    if (!in_array(
        $mode,
        ['local', 'production'],
        true
    )) {

        throw new RuntimeException(
            'Application environment is not configured.'
        );
    }

    // ======================================
    // BASE URL
    // ======================================

    $baseUrl = trim(
        $read(
            'base_url',
            'WAYFINDER_BASE_URL'
        )
    );

    if (
        $baseUrl === ''

        || !str_starts_with(
            $baseUrl,
            '/'
        )

        || str_starts_with(
            $baseUrl,
            '//'
        )
    ) {

        throw new RuntimeException(
            'Invalid application base URL.'
        );
    }

    $baseUrl = rtrim(
        $baseUrl,
        '/'
    ) . '/';

    if (
        !preg_match(
            '~^/(?:[A-Za-z0-9_-]+/)*$~D',
            $baseUrl
        )
    ) {

        throw new RuntimeException(
            'Base URL must be an absolute path.'
        );
    }

    // ======================================
    // DATABASE CONFIGURATION
    // ======================================

    $dbHost = trim(
        $read(
            'db_host',
            'WAYFINDER_DB_HOST'
        )
    );

    $dbPort = filter_var(

        $read(
            'db_port',
            'WAYFINDER_DB_PORT',
            '3306'
        ),

        FILTER_VALIDATE_INT,

        [
            'options' => [
                'min_range' => 1,
                'max_range' => 65535
            ]
        ]

    );

    $dbName = trim(
        $read(
            'db_name',
            'WAYFINDER_DB_NAME'
        )
    );

    $dbUsername = trim(
        $read(
            'db_username',
            'WAYFINDER_DB_USERNAME'
        )
    );

    $dbPassword = $read(
        'db_password',
        'WAYFINDER_DB_PASSWORD'
    );

    $dbSslCa = trim(
        $read(
            'db_ssl_ca',
            'WAYFINDER_DB_SSL_CA'
        )
    );

    if (

        !preg_match(
            '/^[A-Za-z0-9_.:-]+$/D',
            $dbHost
        )

        || $dbPort === false

        || !preg_match(
            '/^[A-Za-z0-9_]+$/D',
            $dbName
        )

        || $dbUsername === ''

    ) {

        throw new RuntimeException(
            'Database configuration is incomplete.'
        );
    }

    // Production must not fall back to
    // development database credentials.

    if (

        $mode === 'production'

        && (

            strtolower($dbUsername) === 'root'

            || $dbPassword === ''

        )

    ) {

        throw new RuntimeException(
            'Production requires separate '
            . 'database credentials.'
        );
    }

    if (

        $dbSslCa !== ''

        && !is_readable($dbSslCa)

    ) {

        throw new RuntimeException(
            'Database TLS certificate is unavailable.'
        );
    }

    $config = [

        'environment' => $mode,

        'base_url' => $baseUrl,

        'timezone' => 'Asia/Kuala_Lumpur',

        'db_host' => $dbHost,

        'db_port' => $dbPort,

        'db_name' => $dbName,

        'db_username' => $dbUsername,

        'db_password' => $dbPassword,

        'db_ssl_ca' => $dbSslCa

    ];

    return $config;
}


// ==========================================
// INITIALIZE ENVIRONMENT
// ==========================================

try {

    $wayfinderConfiguration =
        wayfinderConfig();

    define(
        'WAYFINDER_ENV',
        $wayfinderConfiguration['environment']
    );

    define(
        'WAYFINDER_BASE_URL',
        $wayfinderConfiguration['base_url']
    );

    date_default_timezone_set(
        $wayfinderConfiguration['timezone']
    );

    if (WAYFINDER_ENV === 'production') {

        ini_set(
            'display_errors',
            '0'
        );

        ini_set(
            'log_errors',
            '1'
        );
    }

    unset($wayfinderConfiguration);

} catch (Throwable $exception) {

    error_log(
        'Wayfinder configuration initialization failed: '
        . $exception->getMessage()
    );

    if (PHP_SAPI === 'cli') {

        fwrite(
            STDERR,
            "Wayfinder configuration unavailable."
            . PHP_EOL
        );

        exit(1);
    }

    http_response_code(500);

    exit(
        'Application configuration unavailable.'
    );
}
