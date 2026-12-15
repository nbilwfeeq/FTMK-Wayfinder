
<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/AuthService.php';

require_once __DIR__
    . '/../admin/services/SettingsService.php';

$settingsService = new SettingsService($pdo);

$systemSettings = $settingsService->getAll();

$registrationEnabled =
    $systemSettings['allow_registration'] === '1'
    && $systemSettings['maintenance_mode'] === '0';

header('Cache-Control: no-store');

$authService = new AuthService($pdo);

$loginTranslations = [
    'portal' => ['User Portal', 'Portal Pengguna'],
    'welcome' => ['Welcome back.', 'Selamat kembali.'],
    'description' => [
        'Sign in to your ' . APP_NAME . ' account.',
        'Log masuk ke akaun ' . APP_NAME . ' anda.'
    ],
    'hero_title' => [
        'Your campus. Within reach.',
        'Kampus anda. Dalam genggaman.'
    ],
    'hero_description' => [
        'Explore facilities and navigate FTMK with confidence.',
        'Terokai fasiliti dan navigasi FTMK dengan yakin.'
    ],
    'discover' => [
        'Discover campus facilities',
        'Terokai fasiliti kampus'
    ],
    'map' => [
        'Interactive campus map',
        'Peta kampus interaktif'
    ],
    'navigation' => [
        'Find your way around FTMK',
        'Cari laluan anda di FTMK'
    ],
    'username' => ['Username', 'Nama Pengguna'],
    'username_placeholder' => [
        'Enter your username',
        'Masukkan nama pengguna'
    ],
    'password' => ['Password', 'Kata Laluan'],
    'password_placeholder' => [
        'Enter your password',
        'Masukkan kata laluan'
    ],
    'sign_in' => ['Sign In', 'Log Masuk'],
    'signing_in' => [
        'Signing in...',
        'Sedang log masuk...'
    ],
    'show_password' => [
        'Show password',
        'Papar kata laluan'
    ],
    'hide_password' => [
        'Hide password',
        'Sembunyikan kata laluan'
    ],
    'no_account' => [
        "Don't have an account?",
        'Belum mempunyai akaun?'
    ],
    'register' => ['Register', 'Daftar'],
    'back' => [
        'Back to homepage',
        'Kembali ke halaman utama'
    ],
    'invalid_credentials' => [
        'Invalid credentials or account unavailable.',
        'Maklumat log masuk tidak sah atau akaun tidak tersedia.'
    ],
    'too_many_attempts' => [
        'Too many failed attempts. Please try again later.',
        'Terlalu banyak percubaan gagal. Sila cuba lagi kemudian.'
    ],
    'csrf_error' => [
        'Your security token has expired. Refresh the page and try again.',
        'Token keselamatan telah tamat. Muat semula halaman dan cuba lagi.'
    ],
    'server_error' => [
        'Unable to sign in. Please try again.',
        'Log masuk gagal. Sila cuba lagi.'
    ],
    'login_success' => [
        'Signed in successfully. Redirecting...',
        'Berjaya log masuk. Mengalihkan halaman...'
    ],
    'logged_out' => [
        'You have been signed out successfully.',
        'Anda telah berjaya log keluar.'
    ],
    'session_expired' => [
        'Your session has expired. Please sign in again.',
        'Sesi anda telah tamat. Sila log masuk semula.'
    ],
    'admin_session' => [
        'Please sign out of your administrator account first.',
        'Sila log keluar daripada akaun pentadbir terlebih dahulu.'
    ],
    'admin_console' => [
        'Return to Admin Console',
        'Kembali ke Konsol Pentadbir'
    ],
    'login_required' => [
        'Please sign in to continue.',
        'Sila log masuk untuk meneruskan.'
    ],
    'registered' => [
    'Account created successfully. You may now sign in.',
    'Akaun berjaya dicipta. Anda kini boleh log masuk.'
    ],
    'registration_unavailable' => [
        'Student registration is currently unavailable.',
        'Pendaftaran pelajar tidak tersedia buat masa ini.'
    ]
];

function sl(string $key): string
{
    global $loginTranslations, $language;

    return $loginTranslations[$key][
        $language === 'ms' ? 1 : 0
    ] ?? $key;
}

function studentLoginJson(
    array $data,
    int $status = 200
): void {

    http_response_code($status);

    header('Content-Type: application/json; charset=utf-8');

    echo json_encode(
        $data,
        JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

// ==========================================
// CURRENT SESSION
// ==========================================

$currentUser = $authService->currentUser();

if ($currentUser) {

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        studentLoginJson([
            'success' => false,
            'message' => $language === 'ms'
                ? 'Anda telah log masuk. Sila muat semula halaman.'
                : 'You are already signed in. Please refresh the page.'
        ], 409);
    }

    header('Location: ' . $baseUrl . 'index.php');

    exit;
}

// ==========================================
// LOGIN REQUEST
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!authVerifyCsrf($_POST['csrf_token'] ?? null)) {

        studentLoginJson([
            'success' => false,
            'message' => sl('csrf_error')
        ], 403);
    }

    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (
        !is_string($username)
        || !is_string($password)
    ) {
        studentLoginJson([
            'success' => false,
            'message' => sl('invalid_credentials')
        ], 422);
    }

    try {

        $result = $authService->login(
            $username,
            $password,
            'any'
        );

        if (!$result['success']) {

            $locked = $result['code']
                === 'too_many_attempts';

            if ($locked) {
                header(
                    'Retry-After: '
                    . (int) $result['retry_after']
                );
            }

            studentLoginJson([
                'success' => false,
                'message' => sl($result['code']),
                'retry_after' =>
                    $result['retry_after'] ?? 0
            ], $locked ? 429 : 401);
        }

        studentLoginJson([
            'success' => true,
            'message' => sl('login_success'),
            'redirect' => $baseUrl . 'index.php'
        ]);

    } catch (Throwable $exception) {

        error_log(
            'FCNFLS student login failed: '
            . $exception->getMessage()
        );

        studentLoginJson([
            'success' => false,
            'message' => sl('server_error')
        ], 500);
    }
}

// ==========================================
// PAGE NOTIFICATION
// ==========================================

$reason = $_GET['reason'] ?? '';

$allowedReasons = [
    'logged_out',
    'session_expired',
    'login_required',
    'registered'
];

$notice = is_string($reason)
    && in_array($reason, $allowedReasons, true)
        ? sl($reason)
        : '';

?>

<!DOCTYPE html>
<html lang="<?= e($language) ?>">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <meta name="robots" content="noindex, nofollow">

    <title><?= e(sl('sign_in')) ?> | <?= e(APP_NAME) ?></title>

    <!-- Application Favicon -->
    <link rel="icon" type="image/png"
        href="<?= e($baseUrl) ?>assets/images/branding/favicon.png">

    <link rel="apple-touch-icon"
        href="<?= e($baseUrl) ?>assets/images/branding/favicon.png">

    <script>
        try {
            const savedTheme =
                localStorage.getItem('theme');

            const prefersDark = window.matchMedia(
                '(prefers-color-scheme: dark)'
            ).matches;

            document.documentElement.classList.toggle(
                'dark',
                savedTheme
                    ? savedTheme === 'dark'
                    : prefersDark
            );
        } catch (error) {}
    </script>

    <link
        rel="preconnect"
        href="https://fonts.googleapis.com"
    >

    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <link
    rel="stylesheet"
    href="<?= e($baseUrl . 'assets/css/student-login.css') ?>"
    >

    <link
        rel="stylesheet"
        href="<?= e($baseUrl . 'assets/css/campus-gateway.css') ?>"
    >

    <script
        src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"
        defer
    ></script>

    <script
        src="<?= e($baseUrl . 'assets/js/student-login.js') ?>"
        defer
    ></script>

</head>

<body class="campus-gateway">

    <!-- HEADER -->

    <header class="student-login-header">

        <a
            href="<?= e($baseUrl . 'index.php') ?>"
            class="student-brand"
        >

            <img
                src="<?= e($baseUrl . 'assets/images/branding/ftmk-original.png') ?>"
                class="student-logo logo-light"
                alt="FTMK"
            >

            <img
                src="<?= e($baseUrl . 'assets/images/branding/ftmk-white.png') ?>"
                class="student-logo logo-dark"
                alt="FTMK"
            >

            <div class="student-brand-text">

                <strong><?= e(APP_NAME) ?></strong>

                <span>FTMK CAMPUS NAVIGATION</span>

            </div>

        </a>

        <div class="student-header-actions">

            <div class="student-language">

                <a
                    href="<?= e(languageUrl('en')) ?>"
                    class="<?= $language === 'en'
                        ? 'active' : '' ?>"
                >
                    EN
                </a>

                <a
                    href="<?= e(languageUrl('ms')) ?>"
                    class="<?= $language === 'ms'
                        ? 'active' : '' ?>"
                >
                    BM
                </a>

            </div>

            <button
                type="button"
                id="student-theme-toggle"
                class="student-icon-button"
                aria-label="<?= $language === 'ms'
                    ? 'Tukar tema' : 'Toggle theme' ?>"
            >

                <i
                    data-lucide="moon"
                    class="theme-light"
                ></i>

                <i
                    data-lucide="sun"
                    class="theme-dark"
                ></i>

            </button>

        </div>

    </header>

    <!-- MAIN CONTENT -->

    <main class="student-login-main">

        <div class="student-login-container">

            <!-- LEFT PANEL - INTERACTIVE CAMPUS GATEWAY -->

            <section
                class="student-hero gateway-hero"
                id="gateway-hero"
                data-state="idle"
            >

                <div class="gateway-grid"></div>
                <div class="gateway-glow"></div>
                <div class="gateway-orbit gateway-orbit-one"></div>
                <div class="gateway-orbit gateway-orbit-two"></div>

                <!-- HERO HEADING -->

                <div class="gateway-heading">

                    <div class="gateway-status">

                        <span class="gateway-status-dot"></span>

                        <?= $language === 'ms'
                            ? 'KAMPUS DIGITAL ANDA'
                            : 'YOUR DIGITAL CAMPUS' ?>

                    </div>

                    <h1>
                        <?= $language === 'ms'
                            ? 'Navigasi pintar.'
                            : 'Navigate smarter.' ?>

                        <span>
                            <?= $language === 'ms'
                                ? 'Terokai lebih.'
                                : 'Discover more.' ?>
                        </span>
                    </h1>

                    <p>
                        <?= e(sl('hero_description')) ?>
                    </p>

                </div>

                <!-- INTERACTIVE CAMPUS MAP -->

                <div class="gateway-map-stage" id="gateway-map-stage">

                    <div class="gateway-map-caption">

                        <i data-lucide="layers-3"></i>

                        <span>
                            <?= $language === 'ms'
                                ? 'VISUALISASI KAMPUS'
                                : 'CAMPUS VISUALIZATION' ?>
                        </span>

                    </div>

                    <div class="gateway-map" id="gateway-map">

                        <svg
                            viewBox="0 0 500 380"
                            xmlns="http://www.w3.org/2000/svg"
                            aria-hidden="true"
                        >

                            <defs>

                                <linearGradient
                                    id="gateway-floor-gradient"
                                    x1="0%"
                                    y1="0%"
                                    x2="100%"
                                    y2="100%"
                                >
                                    <stop offset="0%" stop-color="#414141"/>
                                    <stop offset="100%" stop-color="#202020"/>
                                </linearGradient>

                                <filter
                                    id="gateway-route-glow"
                                    x="-100%"
                                    y="-100%"
                                    width="300%"
                                    height="300%"
                                >
                                    <feGaussianBlur stdDeviation="5"/>
                                </filter>

                                <!-- REUSABLE FLOOR DESIGN -->

                                <g id="gateway-floor-plan">

                                    <!-- FLOOR THICKNESS -->

                                    <path
                                        d="M55 100 L250 190 L445 100
                                        L445 112 L250 202 L55 112 Z"
                                        fill="#151515"
                                        stroke="#555"
                                        stroke-width="1"
                                    />

                                    <!-- FLOOR SURFACE -->

                                    <path
                                        d="M55 100 L250 10
                                        L445 100 L250 190 Z"
                                        fill="url(#gateway-floor-gradient)"
                                        stroke="#707070"
                                        stroke-width="1.2"
                                    />

                                    <!-- ROOMS -->

                                    <g
                                        fill="#303030"
                                        stroke="#747474"
                                        stroke-width="1"
                                    >

                                        <path d="M70 100 L120 77 L168 99 L118 122 Z"/>

                                        <path d="M126 74 L176 51 L224 73 L174 96 Z"/>

                                        <path d="M182 48 L232 25 L280 47 L230 70 Z"/>

                                        <path d="M138 131 L188 108 L236 130 L186 153 Z"/>

                                        <path d="M194 105 L244 82 L292 104 L242 127 Z"/>

                                        <path d="M250 79 L300 56 L348 78 L298 101 Z"/>

                                        <path d="M206 162 L256 139 L304 161 L254 184 Z"/>

                                        <path d="M262 136 L312 113 L360 135 L310 158 Z"/>

                                        <path d="M318 110 L368 87 L416 109 L366 132 Z"/>

                                    </g>

                                    <!-- CENTRAL CORRIDOR -->

                                    <path
                                        d="M125 125 L250 67 L374 124"
                                        fill="none"
                                        stroke="#929292"
                                        stroke-width="1"
                                        stroke-dasharray="3 5"
                                        opacity=".6"
                                    />

                                </g>

                            </defs>

                            <!-- BASE SHADOW -->

                            <ellipse
                                cx="250"
                                cy="343"
                                rx="190"
                                ry="24"
                                fill="#000"
                                opacity=".35"
                            />

                            <!-- FOUR INTERACTIVE FLOORS -->

                            <?php for ($level = 1; $level <= 4; $level++): ?>

                                <g
                                    class="gateway-floor <?= $level === 4
                                        ? 'is-active' : '' ?>"
                                    data-map-floor="<?= $level ?>"
                                    transform="translate(0, <?= 150 - (($level - 1) * 46) ?>)"
                                >

                                    <use href="#gateway-floor-plan"/>

                                    <path
                                        class="gateway-floor-outline"
                                        d="M55 100 L250 10
                                        L445 100 L250 190 Z"
                                        fill="none"
                                        stroke="#FAB61A"
                                        stroke-width="2"
                                    />

                                    <text
                                        x="27"
                                        y="105"
                                        class="gateway-floor-number"
                                    >
                                        <?= str_pad(
                                            (string) $level,
                                            2,
                                            '0',
                                            STR_PAD_LEFT
                                        ) ?>
                                    </text>

                                </g>

                            <?php endfor; ?>

                            <!-- ANIMATED NAVIGATION ROUTE -->

                            <g
                                id="gateway-route-group"
                                transform="translate(0, 12)"
                            >

                                <!-- DESTINATION ROOM -->

                                <path
                                    d="M262 136 L312 113
                                    L360 135 L310 158 Z"
                                    fill="#FAB61A"
                                    fill-opacity=".22"
                                    stroke="#FAB61A"
                                    stroke-width="1.5"
                                />

                                <!-- ROUTE GLOW -->

                                <path
                                    d="M95 115 L150 140
                                    L270 85 L330 113 L312 135"
                                    fill="none"
                                    stroke="#FAB61A"
                                    stroke-width="10"
                                    opacity=".5"
                                    filter="url(#gateway-route-glow)"
                                />

                                <!-- ROUTE LINE -->

                                <path
                                    id="gateway-route-line"
                                    class="gateway-route-line"
                                    d="M95 115 L150 140
                                    L270 85 L330 113 L312 135"
                                    fill="none"
                                    stroke="#FAB61A"
                                    stroke-width="3"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />

                                <!-- STARTING POINT -->

                                <circle
                                    class="gateway-start-ring"
                                    cx="95"
                                    cy="115"
                                    r="10"
                                    fill="none"
                                    stroke="#FAB61A"
                                    stroke-width="1.5"
                                />

                                <circle
                                    cx="95"
                                    cy="115"
                                    r="5"
                                    fill="#FAB61A"
                                    stroke="#171717"
                                    stroke-width="2"
                                />

                                <!-- FLOATING DESTINATION PIN -->

                                <g transform="translate(312, 135)">

                                    <g class="gateway-location-pin">

                                        <ellipse
                                            cx="0"
                                            cy="2"
                                            rx="13"
                                            ry="5"
                                            fill="#FAB61A"
                                            opacity=".25"
                                        />

                                        <path
                                            d="M0 0
                                            C-5 -10 -18 -19 -18 -31
                                            A18 18 0 0 1 18 -31
                                            C18 -19 5 -10 0 0Z"
                                            fill="#FAB61A"
                                        />

                                        <circle
                                            cx="0"
                                            cy="-31"
                                            r="7"
                                            fill="#171717"
                                        />

                                        <circle
                                            cx="0"
                                            cy="-31"
                                            r="3"
                                            fill="#FAB61A"
                                        />

                                    </g>

                                </g>

                            </g>

                        </svg>

                    </div>

                    <!-- FLOATING INFORMATION CARD -->

                    <div class="gateway-location-card">

                        <div class="gateway-location-icon">
                            <i data-lucide="map-pin"></i>
                        </div>

                        <div>

                            <small>
                                <?= $language === 'ms'
                                    ? 'PRATONTON NAVIGASI'
                                    : 'NAVIGATION PREVIEW' ?>
                            </small>

                            <strong id="gateway-location-text">
                                <?= $language === 'ms'
                                    ? 'Aras 4'
                                    : 'Level 4' ?>
                            </strong>

                        </div>

                        <i
                            data-lucide="navigation"
                            class="gateway-location-arrow"
                        ></i>

                    </div>

                </div>

                <!-- FLOOR SELECTOR -->

                <div class="gateway-controls">

                    <div class="gateway-controls-heading">

                        <span>
                            <?= $language === 'ms'
                                ? 'Terokai aras'
                                : 'Explore levels' ?>
                        </span>

                        <small>01 — 04</small>

                    </div>

                    <div
                        class="gateway-floor-selector"
                        id="gateway-floor-selector"
                        data-level-label="<?= $language === 'ms'
                            ? 'Aras'
                            : 'Level' ?>"
                    >

                        <?php for ($level = 1; $level <= 4; $level++): ?>

                            <button
                                type="button"
                                class="gateway-floor-button <?= $level === 4
                                    ? 'is-active' : '' ?>"
                                data-level="<?= $level ?>"
                                aria-pressed="<?= $level === 4
                                    ? 'true' : 'false' ?>"
                            >

                                <i data-lucide="layers"></i>

                                <span>
                                    <?= $language === 'ms'
                                        ? 'Aras'
                                        : 'Level' ?>
                                    <?= $level ?>
                                </span>

                            </button>

                        <?php endfor; ?>

                    </div>

                </div>

                <!-- HERO FOOTER -->

                <div class="gateway-hero-footer">

                    <div>
                        <i data-lucide="map-pinned"></i>
                        <span>FTMK · UTEM</span>
                    </div>

                    <button
                        type="button"
                        class="gateway-motion-button"
                        id="gateway-motion-toggle"
                        aria-pressed="false"
                        data-pause-label="<?= $language === 'ms'
                            ? 'Jeda animasi'
                            : 'Pause animation' ?>"
                        data-play-label="<?= $language === 'ms'
                            ? 'Mainkan animasi'
                            : 'Play animation' ?>"
                        aria-label="<?= $language === 'ms'
                            ? 'Jeda animasi'
                            : 'Pause animation' ?>"
                    >
                        <i data-lucide="pause"></i>
                    </button>

                </div>

            </section>

            <!-- RIGHT PANEL -->

            <section class="student-login-panel">

                <div class="student-form-wrapper">

                    <div class="student-form-heading">

                        <div class="student-form-icon" id="gateway-form-icon">
                            <i data-lucide="fingerprint"></i>
                        </div>

                        <span class="student-eyebrow">
                            <?= e(sl('portal')) ?>
                        </span>

                        <h2>
                            <?= e(sl('welcome')) ?>
                        </h2>

                        <p>
                            <?= e(sl('description')) ?>
                        </p>

                    </div>

                    <div
                        id="student-login-feedback"
                        class="student-feedback"
                        role="status"
                        <?= $notice === '' ? 'hidden' : '' ?>
                    >
                        <?= e($notice) ?>
                    </div>

                        <form
                            id="student-login-form"
                            method="POST"
                        >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= e(authCsrfToken()) ?>"
                            >

                            <!-- USERNAME -->

                            <div class="student-field">

                                <label for="username">
                                    <?= e(sl('username')) ?>
                                </label>

                                <div class="student-input-wrapper">

                                    <i
                                        data-lucide="user-round"
                                        class="student-input-icon"
                                    ></i>

                                    <input
                                        type="text"
                                        id="username"
                                        name="username"
                                        placeholder="<?= e(sl('username_placeholder')) ?>"
                                        autocomplete="username"
                                        maxlength="100"
                                        required
                                    >

                                </div>

                            </div>

                            <!-- PASSWORD -->

                            <div class="student-field">

                                <label for="password">
                                    <?= e(sl('password')) ?>
                                </label>

                                <div class="student-input-wrapper">

                                    <i
                                        data-lucide="lock-keyhole"
                                        class="student-input-icon"
                                    ></i>

                                    <input
                                        type="password"
                                        id="password"
                                        name="password"
                                        placeholder="<?= e(sl('password_placeholder')) ?>"
                                        autocomplete="current-password"
                                        required
                                    >

                                    <button
                                        type="button"
                                        id="student-password-toggle"
                                        class="student-password-toggle"
                                        aria-label="<?= e(sl('show_password')) ?>"
                                        aria-pressed="false"
                                    >
                                        <i data-lucide="eye"></i>
                                    </button>

                                </div>

                            </div>

                            <!-- SUBMIT -->

                            <button
                                type="submit"
                                id="student-login-submit"
                                class="student-submit"
                            >

                                <span id="student-submit-text">
                                    <?= e(sl('sign_in')) ?>
                                </span>

                                <i
                                    data-lucide="arrow-right"
                                    id="student-submit-icon"
                                ></i>

                                <span
                                    id="student-login-spinner"
                                    class="student-spinner"
                                    hidden
                                ></span>

                            </button>

                        </form>

                        <div class="gateway-security">

                            <i data-lucide="shield-check"></i>

                            <span>
                                <?= $language === 'ms'
                                    ? 'Log masuk dengan akaun ' . APP_NAME . ' anda'
                                    : 'Sign in with your ' . APP_NAME . ' account' ?>
                            </span>

                        </div>

                        <div class="student-register-link">

                            <?php if ($registrationEnabled): ?>

                                <span>
                                    <?= e(sl('no_account')) ?>
                                </span>

                                <a href="<?= e($baseUrl . 'pages/register.php') ?>">

                                    <?= e(sl('register')) ?>

                                </a>

                            <?php else: ?>

                                <span>
                                    <?= e(sl('registration_unavailable')) ?>
                                </span>

                            <?php endif; ?>

                        </div>

                    <a
                        href="<?= e($baseUrl . 'index.php') ?>"
                        class="student-back-link"
                    >

                        <i data-lucide="arrow-left"></i>

                        <?= e(sl('back')) ?>

                    </a>

                </div>

            </section>

        </div>

    </main>

    <!-- FOOTER -->

    <footer class="student-login-footer">

        <p>
            &copy; <?= date('Y') ?> <?= e(APP_NAME) ?>.
            Universiti Teknikal Malaysia Melaka.
        </p>

    </footer>

    <script
        type="application/json"
        id="student-login-config"
    >
    <?= json_encode([
        'signIn' => sl('sign_in'),
        'signingIn' => sl('signing_in'),
        'showPassword' => sl('show_password'),
        'hidePassword' => sl('hide_password'),
        'serverError' => sl('server_error')
    ], JSON_HEX_TAG
        | JSON_HEX_AMP
        | JSON_HEX_APOS
        | JSON_HEX_QUOT) ?>
    </script>

</body>

</html>
