<?php

declare(strict_types=1);

// ==========================================
// FTMK WAYFINDER
// Production Readiness & Security Audit
// ==========================================

if (PHP_SAPI !== 'cli') {

    http_response_code(403);

    exit('CLI access only.');
}

$root = __DIR__;

$mode = $argv[1] ?? '--audit';

$passed = 0;

$warnings = 0;

$failed = 0;


// ==========================================
// APACHE PROTECTION CONFIGURATION
// ==========================================

$protection = <<<'APACHE'
# ==========================================
# FTMK WAYFINDER
# Managed Apache Security Protection
# ==========================================

Options -Indexes

RewriteEngine On

# Protect hidden files and repository metadata.
# Keep ACME certificate validation accessible.

RewriteRule "(^|/)\.(?!well-known(?:/|$))" - [F,L,NC]

# Block direct access to server-side directories.

RewriteRule ^(?:config|database|includes|services|lang|admin/(?:includes|services)|vendor-backup)(?:/|$) - [F,L,NC]

# Protect sensitive files, backups and development tools.

<FilesMatch "(?i)(?:^install-.*\.php$|^activate-.*\.php$|^production-audit\.php$|^align-navigation\.php$|^create-admin.*\.php$|^test-.*\.php$|^validate-.*\.php$|.*-test\.php$|.*-validation\.php$|.*[-_]backup(?:[._-].*)?$|\.(?:sql|bak|old|orig|log|ini|env|sqlite|sqlite3|swp)$|^composer\.(?:json|lock)$|^package(?:-lock)?\.json$|^github-sync-test\.txt$)">

    Require all denied

</FilesMatch>

# Additional browser security headers.

<IfModule mod_headers.c>

    Header always set X-Content-Type-Options "nosniff"

    Header always set X-Frame-Options "SAMEORIGIN"

    Header always set Referrer-Policy "strict-origin-when-cross-origin"

</IfModule>

APACHE;

$protection = str_replace(
    ["\r\n", "\r"],
    "\n",
    $protection
) . PHP_EOL;

$htaccessPath = $root . '/.htaccess';


// ==========================================
// AUDIT HELPERS
// ==========================================

function auditPass(string $message): void
{
    global $passed;

    $passed++;

    echo "[PASS] {$message}" . PHP_EOL;
}

function auditWarning(string $message): void
{
    global $warnings;

    $warnings++;

    echo "[WARN] {$message}" . PHP_EOL;
}

function auditFail(string $message): void
{
    global $failed;

    $failed++;

    echo "[FAIL] {$message}" . PHP_EOL;
}

function auditSection(string $title): void
{
    echo PHP_EOL;

    echo "----------------------------------------------"
        . PHP_EOL;

    echo $title . PHP_EOL;

    echo "----------------------------------------------"
        . PHP_EOL;
}

function auditRead(string $path): string
{
    if (!is_file($path)) {

        return '';
    }

    $content = file_get_contents($path);

    return $content === false
        ? ''
        : $content;
}

function auditNormalize(string $value): string
{
    return trim(
        str_replace(
            ["\r\n", "\r"],
            "\n",
            $value
        )
    );
}

function auditExists(
    string $root,
    string $relative
): void {

    if (is_file($root . '/' . $relative)) {

        auditPass($relative);

    } else {

        auditFail(
            'Missing required file: '
            . $relative
        );
    }
}

function auditPhpSyntax(string $path): bool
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

    return $status === 0;
}


// ==========================================
// DEVELOPMENT FILE DETECTION
// ==========================================

function auditIsDevelopmentFile(
    string $filename
): bool {

    return preg_match(

        '/backup|^install-|^activate-|^test-|^validate-|'
        . '-test\.php$|-validation\.php$|'
        . '^create-admin|^align-navigation\.php$|'
        . '^production-audit\.php$/i',

        $filename

    ) === 1;
}


// ==========================================
// HEADER
// ==========================================

echo PHP_EOL;

echo "=============================================="
    . PHP_EOL;

echo " FTMK WAYFINDER - PRODUCTION SECURITY AUDIT"
    . PHP_EOL;

echo "=============================================="
    . PHP_EOL;

echo PHP_EOL;

echo "Project: {$root}" . PHP_EOL;

echo "Mode: {$mode}" . PHP_EOL;


// ==========================================
// ROLLBACK MANAGED APACHE PROTECTION
// ==========================================

if ($mode === '--undo-protection') {

    if (!is_file($htaccessPath)) {

        echo "No .htaccess file found."
            . PHP_EOL;

        exit(0);
    }

    $existing = auditRead(
        $htaccessPath
    );

    if (
        auditNormalize($existing)

        !== auditNormalize($protection)
    ) {

        echo "[ERROR] Existing .htaccess contains "
            . "custom configuration."
            . PHP_EOL;

        echo "No files were changed."
            . PHP_EOL;

        exit(1);
    }

    if (!unlink($htaccessPath)) {

        echo "[ERROR] Unable to remove protection."
            . PHP_EOL;

        exit(1);
    }

    echo "[OK] Managed Apache protection removed."
        . PHP_EOL;

    exit(0);
}

if (!in_array(
    $mode,
    ['--audit', '--protect'],
    true
)) {

    echo "Available commands:" . PHP_EOL;

    echo "  --audit" . PHP_EOL;

    echo "  --protect" . PHP_EOL;

    echo "  --undo-protection" . PHP_EOL;

    exit(1);
}


// ==========================================
// 1. PHP ENVIRONMENT
// ==========================================

auditSection('01. PHP ENVIRONMENT');

if (version_compare(
    PHP_VERSION,
    '8.0.0',
    '>='
)) {

    auditPass(
        'PHP version: ' . PHP_VERSION
    );

} else {

    auditFail(
        'PHP 8.0 or newer is required.'
    );
}

$requiredExtensions = [

    'pdo_mysql',

    'mbstring',

    'fileinfo',

    'openssl',

    'json'

];

foreach (
    $requiredExtensions as $extension
) {

    if (extension_loaded($extension)) {

        auditPass(
            "PHP extension: {$extension}"
        );

    } else {

        auditFail(
            "Missing PHP extension: {$extension}"
        );
    }
}

$recommendedExtensions = [

    'gd',

    'curl',

    'zip',

    'dom',

    'xml'

];

foreach (
    $recommendedExtensions as $extension
) {

    if (extension_loaded($extension)) {

        auditPass(
            "PHP extension: {$extension}"
        );

    } else {

        auditWarning(
            "Verify dependency requirements: {$extension}"
        );
    }
}

auditExists(
    $root,
    'vendor/autoload.php'
);


// ==========================================
// 2. CORE APPLICATION FILES
// ==========================================

auditSection('02. CORE APPLICATION FILES');

$requiredFiles = [

    'index.php',

    'config/app.php',

    'config/session.php',

    'config/database.php',

    'pages/login.php',

    'pages/register.php',

    'pages/facilities.php',

    'pages/map.php',

    'services/AuthService.php',

    'admin/index.php',

    'admin/includes/init.php',

    'admin/includes/auth.php',

    'admin/analytics.php',

    'admin/analytics-comparison.php',

    'admin/reports.php',

    'admin/settings.php',

    'admin/services/LiveDashboardService.php',

    'admin/services/LiveAnalyticsExplorer.php',

    'admin/services/LiveAnalyticsComparison.php',

    'api/activity-event.php',

    'assets/js/activity-analytics.js',

    'assets/css/app.css',

    'assets/css/admin.css'

];

foreach ($requiredFiles as $file) {

    auditExists(
        $root,
        $file
    );
}


// ==========================================
// 3. DATABASE CONFIGURATION
// ==========================================

auditSection('03. DATABASE CONFIGURATION');

$databaseConfig = auditRead(
    $root . '/config/database.php'
);

if (
    preg_match(

        '/\$dbUsername\s*=\s*([\'"])root\1/i',

        $databaseConfig

    )
) {

    auditWarning(

        'Database uses root account. '

        . 'Acceptable for local development only; '

        . 'replace before production.'

    );

} else {

    auditPass(
        'No literal root username detected.'
    );
}

if (
    preg_match(

        '/\$dbPassword\s*=\s*([\'"])\1\s*;/',

        $databaseConfig

    )
) {

    auditWarning(

        'Empty database password detected. '

        . 'Production requires separate credentials.'

    );
}

if (
    preg_match(

        '/\$dbPassword\s*=\s*[\'"]/',

        $databaseConfig

    )
) {

    auditWarning(

        'Database password configuration is '

        . 'stored directly in source code.'

    );
}


// ==========================================
// 4. APPLICATION URL
// ==========================================

auditSection('04. APPLICATION URL');

$appConfig = auditRead(
    $root . '/config/app.php'
);

$sessionConfig = auditRead(
    $root . '/config/session.php'
);

if (
    str_contains(
        strtolower($appConfig),
        '/dashboard/ftmk-wayfinder/'
    )
) {

    auditWarning(

        'Local application base URL is hardcoded. '

        . 'Configure production base URL before deployment.'

    );
}

if (
    str_contains(
        strtolower($sessionConfig),
        '/dashboard/ftmk-wayfinder/'
    )
) {

    auditWarning(

        'Session cookie path uses local project directory. '

        . 'Align with production base URL.'

    );
}


// ==========================================
// 5. SESSION & AUTHENTICATION CHECKS
// ==========================================

auditSection('05. SESSION & AUTHENTICATION');

$sessionChecks = [

    'session.use_strict_mode' =>
        'Strict session mode configuration',

    'session.use_only_cookies' =>
        'Cookie-based session configuration',

    'session_regenerate_id' =>
        'Session regeneration implementation',

    'httponly' =>
        'HttpOnly cookie configuration',

    'samesite' =>
        'SameSite cookie configuration',

    'secure' =>
        'Secure cookie configuration',

    'FCNFLS_SESSION_TIMEOUT' =>
        'Session inactivity timeout',

    'FCNFLS_SESSION_MAX_AGE' =>
        'Maximum session duration',

    'hash_equals' =>
        'Constant-time CSRF token comparison'

];

foreach (

    $sessionChecks as $marker => $description

) {

    if (
        str_contains(
            $sessionConfig,
            $marker
        )
    ) {

        auditPass(
            "{$description} detected"
        );

    } else {

        auditWarning(
            "Review: {$description}"
        );
    }
}

$adminInit = auditRead(
    $root . '/admin/includes/init.php'
);

$adminAuth = auditRead(
    $root . '/admin/includes/auth.php'
);

if (
    str_contains(
        $adminInit,
        'adminRequireAccess()'
    )
) {

    auditPass(
        'Admin bootstrap access guard detected.'
    );

} else {

    auditFail(
        'Admin bootstrap access guard needs review.'
    );
}

if (
    str_contains(
        $adminAuth,
        'session_version'
    )
) {

    auditPass(
        'Admin session version validation detected.'
    );

} else {

    auditWarning(
        'Review administrator session version validation.'
    );
}

$authService = auditRead(
    $root . '/services/AuthService.php'
);

foreach (
    ['password_hash', 'password_verify'] as $function
) {

    if (
        str_contains(
            $authService,
            $function
        )
    ) {

        auditPass(

            "Authentication uses {$function}."

        );

    } else {

        auditWarning(

            "Check {$function} implementation location."

        );
    }
}

echo "[INFO] Authentication checks above are static "
    . "source checks, not penetration tests."
    . PHP_EOL;


// ==========================================
// 6. DATABASE DUMP AUDIT
// ==========================================

auditSection('06. DATABASE DUMP & PRIVACY');

$dumpPath =

    $root . '/database/fcnfls_db.sql';

if (is_file($dumpPath)) {

    auditWarning(

        'Database export exists inside the project: '

        . 'database/fcnfls_db.sql'

    );

    $sensitiveTables = [];

    $handle = fopen(
        $dumpPath,
        'rb'
    );

    if ($handle !== false) {

        while (
            ($line = fgets($handle, 16384)) !== false
        ) {

            if (
                preg_match(

                    '/\bINSERT\s+INTO\s+`?'

                    . '(users|students|admin_profiles|'

                    . 'auth_login_attempts|search_logs|'

                    . 'wayfinder_activity_events)'

                    . '`?(?=\s|\()/i',

                    $line,

                    $matches

                )
            ) {

                $sensitiveTables[

                    strtolower($matches[1])

                ] = true;
            }
        }

        fclose($handle);
    }

    if ($sensitiveTables) {

        auditFail(

            'Database dump contains inserts for '

            . 'account or activity tables.'

        );

        foreach (
            array_keys($sensitiveTables)
            as $table
        ) {

            echo "       - {$table}"
                . PHP_EOL;
        }

        echo "       Review data before any public upload."
            . PHP_EOL;

    } else {

        echo "[INFO] No matching sensitive INSERT "
            . "statements detected by this limited scan."
            . PHP_EOL;

        echo "[INFO] Manual SQL dump review is still required."
            . PHP_EOL;
    }

} else {

    auditPass(
        'No fcnfls_db.sql dump in database directory.'
    );
}


// ==========================================
// 7. DEVELOPMENT & BACKUP FILES
// ==========================================

auditSection('07. DEVELOPMENT & BACKUP FILES');

$developmentFiles = [];

$phpFiles = [];

$directories = [

    'admin',

    'api',

    'pages',

    'config',

    'includes',

    'services',

    'database',

    'lang'

];

foreach (
    glob($root . '/*.php') ?: []
    as $path
) {

    $filename = basename($path);

    if (
        auditIsDevelopmentFile(
            $filename
        )
    ) {

        $developmentFiles[] = $filename;

    } else {

        $phpFiles[] = $path;
    }
}

foreach ($directories as $directory) {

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

            || strtolower(
                $file->getExtension()
            ) !== 'php'

        ) {

            continue;
        }

        $filename = $file->getFilename();

        $path = $file->getPathname();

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

        if (
            auditIsDevelopmentFile(
                $filename
            )
        ) {

            $developmentFiles[] = $relative;

        } else {

            $phpFiles[] = $path;
        }
    }
}

if ($developmentFiles) {

    auditWarning(

        count($developmentFiles)

        . ' development or backup PHP files detected.'

    );

    sort($developmentFiles);

    foreach (
        $developmentFiles as $file
    ) {

        echo "       - {$file}"
            . PHP_EOL;
    }

} else {

    auditPass(
        'No development PHP files detected.'
    );
}

foreach (

    ['node_modules', 'vendor-backup', '.git']

    as $directory

) {

    if (
        is_dir(
            $root . '/' . $directory
        )
    ) {

        auditWarning(

            "Directory requires deployment review: "

            . $directory

        );
    }
}

if (
    !is_file($root . '/.gitignore')
) {

    auditWarning(

        'No root .gitignore file detected.'

    );
}


// ==========================================
// 8. PHP SYNTAX VALIDATION
// ==========================================

auditSection('08. PHP SYNTAX VALIDATION');

$lintPassed = 0;

foreach (
    array_unique($phpFiles)
    as $path
) {

    if (
        auditPhpSyntax($path)
    ) {

        $lintPassed++;

    } else {

        auditFail(

            'PHP syntax error: '

            . $path

        );
    }
}

auditPass(

    "{$lintPassed} application PHP files "

    . "passed syntax validation."

);


// ==========================================
// 9. LIVE DATABASE AUDIT
// ==========================================

auditSection('09. LIVE DATABASE INTEGRATION');

try {

    require $root . '/config/database.php';

    if (!isset($pdo) || !$pdo instanceof PDO) {

        throw new RuntimeException(
            'PDO connection unavailable.'
        );
    }

    auditPass(
        'Database connection successful.'
    );

    $tables = [

        'facilities',

        'floors',

        'users',

        'students',

        'admin_profiles',

        'admin_activity_logs',

        'system_settings',

        'wayfinder_activity_events'

    ];

    foreach (
        $tables as $table
    ) {

        try {

            $total = (int) $pdo->query(

                "SELECT COUNT(*) FROM `{$table}`"

            )->fetchColumn();

            auditPass(

                "{$table}: "

                . number_format($total)

                . ' records'

            );

        } catch (PDOException $exception) {

            auditFail(

                "Cannot query required table: {$table}"

            );
        }
    }

    $statement = $pdo->prepare(

        'SELECT setting_value

         FROM system_settings

         WHERE setting_key = :setting_key

         LIMIT 1'

    );

    $statement->execute([

        'setting_key' => 'analytics_mode'

    ]);

    $analyticsMode = $statement->fetchColumn();

    if ($analyticsMode === 'live') {

        auditPass(
            'System-wide live analytics activated.'
        );

    } else {

        auditFail(

            'Analytics mode is not live.'

        );
    }

    $activities = $pdo->query(

        'SELECT event_type, COUNT(*) AS total

         FROM wayfinder_activity_events

         GROUP BY event_type'

    )->fetchAll(PDO::FETCH_ASSOC);

    echo PHP_EOL;

    echo "Recorded activity totals:" . PHP_EOL;

    foreach (
        $activities as $activity
    ) {

        echo "  "

            . $activity['event_type']

            . ': '

            . number_format(
                (int) $activity['total']
            )

            . PHP_EOL;
    }

} catch (Throwable $exception) {

    auditFail(

        'Live database audit could not complete.'

    );

    error_log(
        $exception->getMessage()
    );
}


// ==========================================
// 10. APACHE PROTECTION
// ==========================================

auditSection('10. APACHE FILE PROTECTION');

if (is_file($htaccessPath)) {

    $existing = auditRead(
        $htaccessPath
    );

    if (

        auditNormalize($existing)

        === auditNormalize($protection)

    ) {

        auditPass(

            'Managed Apache security configuration exists.'

        );

    } else {

        auditWarning(

            'Custom .htaccess already exists. '

            . 'It will not be overwritten.'

        );
    }

} elseif ($mode === '--protect') {

    $handle = fopen(
        $htaccessPath,
        'x'
    );

    if ($handle === false) {

        auditFail(

            'Unable to create .htaccess.'

        );

    } else {

        $bytes = fwrite(
            $handle,
            $protection
        );

        fclose($handle);

        if (
            $bytes === strlen($protection)
        ) {

            auditPass(

                'Managed Apache security '

                . 'configuration installed.'

            );

        } else {

            unlink($htaccessPath);

            auditFail(

                'Incomplete configuration write; '

                . 'installation rolled back.'

            );
        }
    }

} else {

    auditWarning(

        'Managed Apache protection not installed. '

        . 'Run with --protect to install.'

    );
}

echo "[INFO] Browser HTTP verification is required."
    . PHP_EOL;


// ==========================================
// 11. FINAL SUMMARY
// ==========================================

auditSection('11. AUDIT SUMMARY');

echo PHP_EOL;

echo "Passed checks : {$passed}"
    . PHP_EOL;

echo "Warnings      : {$warnings}"
    . PHP_EOL;

echo "Failed checks : {$failed}"
    . PHP_EOL;

echo PHP_EOL;

if ($failed > 0) {

    echo "STATUS: ISSUES REQUIRE REVIEW"
        . PHP_EOL;

} elseif ($warnings > 0) {

    echo "STATUS: PRODUCTION REVIEW REQUIRED"
        . PHP_EOL;

} else {

    echo "STATUS: STATIC AUDIT PASSED"
        . PHP_EOL;
}

echo PHP_EOL;

echo "No database records were modified."
    . PHP_EOL;

echo "No application source files were deleted."
    . PHP_EOL;

echo "HTTP access checks and deployment testing "
    . "are still required."
    . PHP_EOL;

echo PHP_EOL;

echo "=============================================="
    . PHP_EOL;

exit($failed > 0 ? 1 : 0);