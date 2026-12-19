<?php

declare(strict_types=1);

// ==========================================
// FTMK WAYFINDER
// Production Environment Configuration
// ==========================================

if (PHP_SAPI !== 'cli') {

    http_response_code(403);

    exit('CLI access only.');
}

$root = __DIR__;

$originals = [];

$updated = [];

$touched = [];

$backupDirectory = null;

$localConfigCreated = false;

$localConfigPath = null;


// ==========================================
// INSTALLER HELPERS
// ==========================================

function wfConfigRead(string $path): string
{
    if (!is_file($path)) {

        throw new RuntimeException(
            'Required file missing: ' . $path
        );
    }

    $content = file_get_contents($path);

    if ($content === false) {

        throw new RuntimeException(
            'Unable to read: ' . $path
        );
    }

    return $content;
}

function wfConfigNormalize(
    string $content
): string {

    return str_replace(
        ["\r\n", "\r"],
        "\n",
        $content
    );
}

function wfConfigWrite(
    string $path,
    string $content
): void {

    $bytes = file_put_contents(
        $path,
        $content,
        LOCK_EX
    );

    if (
        $bytes === false
        || $bytes !== strlen($content)
    ) {

        throw new RuntimeException(
            'Unable to write: ' . $path
        );
    }
}

function wfConfigLint(string $path): void
{
    $output = [];

    $status = 0;

    exec(

        escapeshellarg(PHP_BINARY)

        . ' -l '

        . escapeshellarg($path)

        . ' 2>&1',

        $output,

        $status

    );

    if ($status !== 0) {

        throw new RuntimeException(
            implode(PHP_EOL, $output)
        );
    }
}


// ==========================================
// ENVIRONMENT CONFIGURATION SOURCE
// ==========================================

$environmentSource = <<<'PHP'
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

PHP;


// ==========================================
// DATABASE CONFIGURATION SOURCE
// ==========================================

$databaseSource = <<<'PHP'
<?php

// ==========================================
// FTMK WAYFINDER
// Database Configuration
// ==========================================

require_once __DIR__
    . '/environment.php';

$databaseSettings = wayfinderConfig();

$dbHost = $databaseSettings['db_host'];

$dbPort = $databaseSettings['db_port'];

$dbName = $databaseSettings['db_name'];

$dbUsername = $databaseSettings['db_username'];

$dbPassword = $databaseSettings['db_password'];

try {

    $pdoOptions = [

        PDO::ATTR_ERRMODE =>
            PDO::ERRMODE_EXCEPTION,

        PDO::ATTR_DEFAULT_FETCH_MODE =>
            PDO::FETCH_ASSOC,

        PDO::ATTR_EMULATE_PREPARES =>
            false

    ];

    // Optional verified TLS connection
    // for remotely hosted databases.

    if (
        $databaseSettings['db_ssl_ca'] !== ''
    ) {

        $pdoOptions[
            PDO::MYSQL_ATTR_SSL_CA
        ] = $databaseSettings['db_ssl_ca'];

        $pdoOptions[
            PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT
        ] = true;
    }

    $pdo = new PDO(

        "mysql:host={$dbHost};"
        . "port={$dbPort};"
        . "dbname={$dbName};"
        . "charset=utf8mb4",

        $dbUsername,

        $dbPassword,

        $pdoOptions

    );

    // Standardize application timestamps.

    $pdo->exec(
        "SET SESSION time_zone = '+08:00'"
    );

    unset(
        $databaseSettings,
        $dbPassword,
        $pdoOptions
    );

} catch (PDOException $exception) {

    error_log(
        'Wayfinder database connection failed. '
        . 'Error code: '
        . $exception->getCode()
    );

    http_response_code(500);

    exit(
        'Database connection failed. '
        . 'Please try again later.'
    );
}

PHP;


// ==========================================
// MAIN INSTALLER
// ==========================================

echo PHP_EOL;

echo "=============================================="
    . PHP_EOL;

echo " FTMK WAYFINDER - PRODUCTION CONFIGURATION"
    . PHP_EOL;

echo "=============================================="
    . PHP_EOL;

echo PHP_EOL;

try {

    // ======================================
    // 1. VERIFY LOCAL XAMPP STRUCTURE
    // ======================================

    if (

        PHP_OS_FAMILY !== 'Windows'

        || strcasecmp(
            basename(dirname($root)),
            'dashboard'
        ) !== 0

        || strcasecmp(
            basename(dirname($root, 2)),
            'htdocs'
        ) !== 0

    ) {

        throw new RuntimeException(
            'This installer requires the current '
            . 'Windows XAMPP project structure.'
        );
    }

    $xamppRoot = dirname(
        $root,
        3
    );

    $localConfigPath =

        $xamppRoot

        . DIRECTORY_SEPARATOR

        . 'ftmk-wayfinder.local.php';

    $environmentPath =

        $root . '/config/environment.php';

    $appPath =

        $root . '/config/app.php';

    $sessionPath =

        $root . '/config/session.php';

    $databasePath =

        $root . '/config/database.php';

    if (
        file_exists($environmentPath)
        || file_exists($localConfigPath)
    ) {

        throw new RuntimeException(
            'Environment configuration already exists. '
            . 'Existing credentials will not be overwritten.'
        );
    }


    // ======================================
    // 2. READ ORIGINAL CONFIGURATION
    // ======================================

    foreach (

        [
            $appPath,
            $sessionPath,
            $databasePath
        ]

        as $path

    ) {

        $originals[$path] =
            wfConfigRead($path);
    }

    require $databasePath;

    if (

        !isset(
            $pdo,
            $dbHost,
            $dbPort,
            $dbName,
            $dbUsername,
            $dbPassword
        )

        || !$pdo instanceof PDO

    ) {

        throw new RuntimeException(
            'Unable to read existing database configuration.'
        );
    }

    $pdo->query(
        'SELECT 1'
    )->fetchColumn();

    echo "[OK] Existing database connection verified."
        . PHP_EOL;


    // ======================================
    // 3. PREPARE EXTERNAL LOCAL CONFIG
    // ======================================

    $localBaseUrl =

        '/dashboard/'

        . basename($root)

        . '/';

    $localSettings = [

        'environment' => 'local',

        'base_url' => $localBaseUrl,

        'db_host' => (string) $dbHost,

        'db_port' => (string) $dbPort,

        'db_name' => (string) $dbName,

        'db_username' => (string) $dbUsername,

        'db_password' => (string) $dbPassword,

        'db_ssl_ca' => ''

    ];

    $localConfigSource =

        "<?php\n\n"

        . "// FTMK Wayfinder - Private Local Configuration\n"

        . "// Keep this file outside the web root.\n\n"

        . "return "

        . var_export(
            $localSettings,
            true
        )

        . ";\n";

    $pdo = null;

    unset(
        $localSettings,
        $dbPassword
    );

    echo "[OK] External local configuration prepared."
        . PHP_EOL;


    // ======================================
    // 4. UPDATE CENTRAL APP BASE URL
    // ======================================

    $app = wfConfigNormalize(
        $originals[$appPath]
    );

    if (
        !str_contains(
            $app,
            '/session.php'
        )
    ) {

        throw new RuntimeException(
            'Unexpected application bootstrap structure.'
        );
    }

    $urlPattern =

        '~([\'"])/dashboard/'

        . '(?:FTMK-Wayfinder|FCNFLS)/\1~i';

    $app = preg_replace_callback(

        $urlPattern,

        static fn(array $match): string =>

            'WAYFINDER_BASE_URL',

        $app,

        -1,

        $appReplacements

    );

    if (

        $app === null

        || $appReplacements < 1

    ) {

        throw new RuntimeException(
            'Unable to locate application base URL.'
        );
    }

    $updated[$appPath] = $app;

    echo "[OK] Application URL configured dynamically."
        . PHP_EOL;

    echo "     Replaced URL references: "

        . $appReplacements

        . PHP_EOL;


    // ======================================
    // 5. UPDATE SESSION COOKIE PATH
    // ======================================

    $session = wfConfigNormalize(
        $originals[$sessionPath]
    );

    $session = preg_replace_callback(

        $urlPattern,

        static fn(array $match): string =>

            'WAYFINDER_BASE_URL',

        $session,

        -1,

        $sessionReplacements

    );

    if (

        $session === null

        || $sessionReplacements !== 1

    ) {

        throw new RuntimeException(
            'Unexpected session cookie path structure.'
        );
    }


    // ======================================
    // LOAD ENVIRONMENT BEFORE SESSION START
    // ======================================

    $session = preg_replace_callback(

        '~if\s*\(\s*session_status\(\)\s*'

        . '===\s*PHP_SESSION_NONE\s*\)\s*\{~',

        static function (
            array $match
        ): string {

            return

                "require_once __DIR__ . '/environment.php';"

                . "\n\n"

                . $match[0];
        },

        $session,

        -1,

        $bootstrapReplacements

    );

    if (

        $session === null

        || $bootstrapReplacements !== 1

    ) {

        throw new RuntimeException(
            'Unable to locate session initialization.'
        );
    }


    // ======================================
    // REQUIRE SECURE COOKIES IN PRODUCTION
    // ======================================

    $session = preg_replace_callback(

        '~([\'"])secure\1\s*=>\s*\$isHttps\b~',

        static function (
            array $match
        ): string {

            return

                "'secure' => "

                . "(\$isHttps || "

                . "WAYFINDER_ENV === 'production')";
        },

        $session,

        -1,

        $secureReplacements

    );

    if (

        $session === null

        || $secureReplacements !== 1

    ) {

        throw new RuntimeException(
            'Unable to locate secure cookie configuration.'
        );
    }

    $updated[$sessionPath] = $session;

    echo "[OK] Session cookie path aligned with base URL."
        . PHP_EOL;

    echo "[OK] Production HTTPS cookie requirement enabled."
        . PHP_EOL;


    // ======================================
    // 6. PREPARE REMAINING SOURCES
    // ======================================

    $updated[$environmentPath] =
        $environmentSource;

    $updated[$databasePath] =
        $databaseSource;


    // ======================================
    // 7. BACKUP ORIGINAL FILES
    // ======================================

    $backupDirectory =

        rtrim(
            sys_get_temp_dir(),
            DIRECTORY_SEPARATOR
        )

        . DIRECTORY_SEPARATOR

        . 'wayfinder-production-config-'

        . date('Ymd-His')

        . '-'

        . bin2hex(random_bytes(4));

    if (
        !mkdir(
            $backupDirectory,
            0700,
            true
        )
    ) {

        throw new RuntimeException(
            'Unable to create backup directory.'
        );
    }

    foreach (

        $originals as $path => $content

    ) {

        wfConfigWrite(

            $backupDirectory

                . '/original-'

                . basename($path),

            $content

        );
    }

    echo "[OK] Original configuration backed up."
        . PHP_EOL;


    // ======================================
    // 8. STAGE AND VALIDATE PHP FILES
    // ======================================

    foreach (

        $updated as $path => $content

    ) {

        $stage =

            $backupDirectory

            . '/updated-'

            . basename($path);

        wfConfigWrite(
            $stage,
            $content
        );

        wfConfigLint($stage);

        echo "[OK] PHP syntax validated: "

            . basename($path)

            . PHP_EOL;
    }


    // ======================================
    // 9. INSTALL PRIVATE CONFIGURATION
    // ======================================

    $handle = fopen(
        $localConfigPath,
        'x'
    );

    if ($handle === false) {

        throw new RuntimeException(
            'Unable to create private local configuration.'
        );
    }

    $localConfigCreated = true;

    $bytes = fwrite(
        $handle,
        $localConfigSource
    );

    fclose($handle);

    if (
        $bytes !== strlen(
            $localConfigSource
        )
    ) {

        throw new RuntimeException(
            'Unable to write private local configuration.'
        );
    }

    wfConfigLint($localConfigPath);

    unset($localConfigSource);

    echo "[OK] Local credentials stored outside htdocs."
        . PHP_EOL;


    // ======================================
    // 10. INSTALL UPDATED CONFIGURATION
    // ======================================

    foreach (

        $updated as $path => $content

    ) {

        $touched[] = $path;

        wfConfigWrite(
            $path,
            $content
        );

        if (
            file_get_contents($path) !== $content
        ) {

            throw new RuntimeException(
                'File verification failed: '
                . $path
            );
        }
    }


    // ======================================
    // 11. RUN INDEPENDENT SMOKE TEST
    // ======================================

    echo PHP_EOL;

    echo "Running configuration integration tests..."
        . PHP_EOL;

    $smokeSource = <<<'PHP'
<?php

require ROOT_PATH . '/config/app.php';

require ROOT_PATH . '/config/database.php';

$config = wayfinderConfig();

if (WAYFINDER_ENV !== 'local') {

    throw new RuntimeException(
        'Unexpected environment.'
    );
}

if (
    $baseUrl !== WAYFINDER_BASE_URL
) {

    throw new RuntimeException(
        'Base URL configuration mismatch.'
    );
}

echo "[PASS] Application environment: LOCAL"
    . PHP_EOL;

echo "[PASS] Application base URL: "
    . $baseUrl
    . PHP_EOL;

$cookie = session_get_cookie_params();

if (
    $cookie['path'] !== WAYFINDER_BASE_URL
) {

    throw new RuntimeException(
        'Session cookie path mismatch.'
    );
}

echo "[PASS] Session cookie path is aligned."
    . PHP_EOL;

if (!$cookie['httponly']) {

    throw new RuntimeException(
        'HttpOnly session protection is missing.'
    );
}

echo "[PASS] HttpOnly session protection enabled."
    . PHP_EOL;

echo "[PASS] Database connection successful."
    . PHP_EOL;

$facilities = (int) $pdo->query(

    'SELECT COUNT(*) FROM facilities'

)->fetchColumn();

echo "[PASS] Facilities available: "

    . $facilities

    . PHP_EOL;

$events = (int) $pdo->query(

    'SELECT COUNT(*) FROM wayfinder_activity_events'

)->fetchColumn();

echo "[PASS] Activity records available: "

    . $events

    . PHP_EOL;

$statement = $pdo->prepare(
    'SELECT setting_value
     FROM system_settings
     WHERE setting_key = :setting_key'
);

$statement->execute([
    'setting_key' => 'analytics_mode'
]);

if ($statement->fetchColumn() !== 'live') {

    throw new RuntimeException(
        'Live analytics configuration unavailable.'
    );
}

echo "[PASS] Live analytics remains active."
    . PHP_EOL;

if (session_status() === PHP_SESSION_ACTIVE) {

    session_write_close();
}

PHP;

    $smokeSource = str_replace(

        'ROOT_PATH',

        var_export($root, true),

        $smokeSource

    );

    $smokePath =

        $backupDirectory

        . '/configuration-smoke-test.php';

    wfConfigWrite(
        $smokePath,
        $smokeSource
    );

    wfConfigLint($smokePath);

    $output = [];

    $status = 0;

    exec(

        escapeshellarg(PHP_BINARY)

        . ' '

        . escapeshellarg($smokePath)

        . ' 2>&1',

        $output,

        $status

    );

    echo implode(
        PHP_EOL,
        $output
    ) . PHP_EOL;

    if ($status !== 0) {

        throw new RuntimeException(
            'Configuration integration test failed.'
        );
    }


    // ======================================
    // 12. SCAN REMAINING HARDCODED URLS
    // ======================================

    echo PHP_EOL;

    echo "Checking remaining hardcoded application URLs..."
        . PHP_EOL;

    $hardcodedReferences = [];

    $directories = [

        'admin',

        'api',

        'assets/js',

        'config',

        'includes',

        'pages',

        'services',

        'navigation-update'

    ];

    $sourceFiles = [

        $root . '/index.php',

        $root . '/indoor-navigation.php'

    ];

    foreach (
        $directories as $directory
    ) {

        $directoryPath =

            $root . '/' . $directory;

        if (!is_dir($directoryPath)) {

            continue;
        }

        $iterator = new RecursiveIteratorIterator(

            new RecursiveDirectoryIterator(

                $directoryPath,

                FilesystemIterator::SKIP_DOTS

            )

        );

        foreach ($iterator as $file) {

            if (

                !$file->isFile()

                || !in_array(

                    strtolower(
                        $file->getExtension()
                    ),

                    ['php', 'js', 'html'],

                    true

                )

            ) {

                continue;
            }

            if (

                preg_match(

                    '/backup|^install-|^activate-|'

                    . '^test-|-test\.|'

                    . '-validation\./i',

                    $file->getFilename()

                )

            ) {

                continue;
            }

            $sourceFiles[] =

                $file->getPathname();
        }
    }

    foreach (

        array_unique($sourceFiles)

        as $path

    ) {

        if (!is_file($path)) {

            continue;
        }

        $content = wfConfigNormalize(
            wfConfigRead($path)
        );

        foreach (

            explode("\n", $content)

            as $index => $line

        ) {

            if (

                preg_match(

                    '~\/dashboard\/'

                    . '(?:FTMK-Wayfinder|FCNFLS)'

                    . '(?:/|[\'"])~i',

                    $line

                )

            ) {

                $relative = ltrim(

                    str_replace(

                        '\\',

                        '/',

                        substr(
                            $path,
                            strlen($root)
                        )

                    ),

                    '/'

                );

                $hardcodedReferences[] =

                    $relative

                    . ':'

                    . ($index + 1);
            }
        }
    }

    if ($hardcodedReferences) {

        echo "[WARN] Remaining hardcoded URL references:"
            . PHP_EOL;

        foreach (

            $hardcodedReferences as $reference

        ) {

            echo "       - {$reference}"
                . PHP_EOL;
        }

        echo "Review these before deployment."
            . PHP_EOL;

    } else {

        echo "[PASS] No matching hardcoded URLs "

            . "detected in scanned application sources."

            . PHP_EOL;
    }


    // ======================================
    // SUCCESS SUMMARY
    // ======================================

    echo PHP_EOL;

    echo "=============================================="
        . PHP_EOL;

    echo " PRODUCTION CONFIGURATION INSTALLED"
        . PHP_EOL;

    echo "=============================================="
        . PHP_EOL;

    echo PHP_EOL;

    echo "Environment : LOCAL"
        . PHP_EOL;

    echo "Base URL    : {$localBaseUrl}"
        . PHP_EOL;

    echo PHP_EOL;

    echo "Private local configuration:"
        . PHP_EOL;

    echo $localConfigPath
        . PHP_EOL;

    echo PHP_EOL;

    echo "Original configuration backup:"
        . PHP_EOL;

    echo $backupDirectory
        . PHP_EOL;

    echo PHP_EOL;

    echo "Database records preserved."
        . PHP_EOL;

    echo "Live analytics remains active."
        . PHP_EOL;

    echo "Existing authentication logic preserved."
        . PHP_EOL;

    echo PHP_EOL;

    echo "Refresh the application and sign in again."
        . PHP_EOL;

} catch (Throwable $exception) {

    echo PHP_EOL;

    echo "[ERROR] "

        . $exception->getMessage()

        . PHP_EOL;

    $rollbackSuccessful = true;

    foreach (

        array_reverse($touched)

        as $path

    ) {

        try {

            if (
                isset($originals[$path])
            ) {

                wfConfigWrite(

                    $path,

                    $originals[$path]

                );

            } elseif (is_file($path)) {

                if (!unlink($path)) {

                    throw new RuntimeException(
                        'Unable to remove newly created file.'
                    );
                }
            }

        } catch (Throwable $rollbackError) {

            $rollbackSuccessful = false;

            echo "[ERROR] "

                . $rollbackError->getMessage()

                . PHP_EOL;
        }
    }

    if (

        $localConfigCreated

        && $localConfigPath !== null

        && is_file($localConfigPath)

    ) {

        if (!unlink($localConfigPath)) {

            $rollbackSuccessful = false;
        }
    }

    echo $rollbackSuccessful

        ? "[OK] Original configuration preserved or restored."

            . PHP_EOL

        : "[WARNING] Rollback incomplete. Check backup files."

            . PHP_EOL;

    if ($backupDirectory !== null) {

        echo "Backup directory: "

            . $backupDirectory

            . PHP_EOL;
    }

    exit(1);
}
