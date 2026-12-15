
<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/AuthService.php';
require_once __DIR__ . '/../services/RegistrationService.php';

header('Cache-Control: no-store');

$authService = new AuthService($pdo);

$registrationService = new RegistrationService($pdo);

$courses = require __DIR__ . '/../config/courses.php';

// ==========================================
// TRANSLATIONS
// ==========================================

$registerTranslations = [

    'portal' => [
        'Student Registration',
        'Pendaftaran Pelajar'
    ],

    'title' => [
        'Create an account.',
        'Cipta akaun anda.'
    ],

    'description' => [
        'Join ' . APP_NAME . ' and explore your campus with ease.',
        'Sertai ' . APP_NAME . ' dan terokai kampus anda dengan mudah.'
    ],

    'hero_title' => [
        'Your campus journey starts here.',
        'Perjalanan kampus anda bermula di sini.'
    ],

    'hero_description' => [
        'Discover a smarter way to navigate FTMK with your own ' . APP_NAME . ' account.',
        'Terokai cara yang lebih pintar untuk menavigasi FTMK dengan akaun ' . APP_NAME . ' anda.'
    ],

    'feature_explore' => [
        'Explore your campus',
        'Terokai kampus anda'
    ],

    'feature_navigation' => [
        'Find facilities easily',
        'Cari fasiliti dengan mudah'
    ],

    'feature_account' => [
        'Personalized experience',
        'Pengalaman diperibadikan'
    ],

    'personal_information' => [
        'Personal Information',
        'Maklumat Peribadi'
    ],

    'account_information' => [
        'Account Information',
        'Maklumat Akaun'
    ],

    'fullname' => [
        'Full Name',
        'Nama Penuh'
    ],

    'fullname_placeholder' => [
        'Enter your full name',
        'Masukkan nama penuh anda'
    ],

    'matrix_no' => [
        'Matric Number',
        'Nombor Matrik'
    ],

    'matrix_hint' => [
        'B followed by 9 digits.',
        'B diikuti dengan 9 digit.'
    ],

    'email' => [
        'Student Email',
        'E-mel Pelajar'
    ],

    'email_placeholder' => [
        'Automatically generated',
        'Dijana secara automatik'
    ],

    'email_hint' => [
        'Generated based on your matric number.',
        'Dijana berdasarkan nombor matrik anda.'
    ],

    'course' => [
        'Course',
        'Program Pengajian'
    ],

    'select_course' => [
        'Select your course',
        'Pilih program pengajian anda'
    ],

    'username' => [
        'Username',
        'Nama Pengguna'
    ],

    'username_placeholder' => [
        'Choose a username',
        'Pilih nama pengguna'
    ],

    'username_hint' => [
        '3–100 letters, numbers, dots, underscores or hyphens.',
        '3–100 huruf, nombor, titik, garis bawah atau sempang.'
    ],

    'password' => [
        'Password',
        'Kata Laluan'
    ],

    'password_placeholder' => [
        'Create a password',
        'Cipta kata laluan'
    ],

    'password_hint' => [
        'Use a password between 12 and 72 bytes. A long passphrase is recommended.',
        'Gunakan kata laluan antara 12 hingga 72 bait. Frasa laluan yang panjang disarankan.'
    ],

    'confirm_password' => [
        'Confirm Password',
        'Sahkan Kata Laluan'
    ],

    'confirm_placeholder' => [
        'Re-enter your password',
        'Masukkan semula kata laluan'
    ],

    'create_account' => [
        'Create Account',
        'Cipta Akaun'
    ],

    'creating_account' => [
        'Creating account...',
        'Sedang mencipta akaun...'
    ],

    'already_account' => [
        'Already have an account?',
        'Sudah mempunyai akaun?'
    ],

    'sign_in' => [
        'Sign In',
        'Log Masuk'
    ],

    'back' => [
        'Back to homepage',
        'Kembali ke halaman utama'
    ],

    'show_password' => [
        'Show password',
        'Papar kata laluan'
    ],

    'hide_password' => [
        'Hide password',
        'Sembunyikan kata laluan'
    ],

    'registration_disabled' => [
        'Registration is currently unavailable. Please try again later.',
        'Pendaftaran tidak tersedia buat masa ini. Sila cuba lagi kemudian.'
    ],

    'registration_closed' => [
        'Registration unavailable.',
        'Pendaftaran tidak tersedia.'
    ],

    'invalid_input' => [
        'Invalid registration information.',
        'Maklumat pendaftaran tidak sah.'
    ],

    'invalid_fullname' => [
        'Please enter a valid full name.',
        'Sila masukkan nama penuh yang sah.'
    ],

    'invalid_matrix' => [
        'Matric number must contain B followed by 9 digits.',
        'Nombor matrik mesti mengandungi B diikuti 9 digit.'
    ],

    'invalid_email' => [
        'Unable to generate a valid student email.',
        'Tidak dapat menjana e-mel pelajar yang sah.'
    ],

    'invalid_course' => [
        'Please select a valid FTMK course.',
        'Sila pilih program pengajian FTMK yang sah.'
    ],

    'invalid_username' => [
        'Please enter a valid username.',
        'Sila masukkan nama pengguna yang sah.'
    ],

    'invalid_password' => [
        'Password must be between 12 and 72 bytes.',
        'Kata laluan mestilah antara 12 hingga 72 bait.'
    ],

    'password_mismatch' => [
        'Passwords do not match.',
        'Kata laluan tidak sepadan.'
    ],

    'password_match' => [
        'Passwords match.',
        'Kata laluan sepadan.'
    ],

    'duplicate_username' => [
        'This username is already registered.',
        'Nama pengguna ini telah didaftarkan.'
    ],

    'duplicate_matrix' => [
        'This matric number is already registered.',
        'Nombor matrik ini telah didaftarkan.'
    ],

    'duplicate_email' => [
        'This student email is already registered.',
        'E-mel pelajar ini telah didaftarkan.'
    ],

    'duplicate_account' => [
        'An account with these details already exists.',
        'Akaun dengan maklumat ini telah wujud.'
    ],

    'csrf_error' => [
        'Your security token has expired. Please refresh the page.',
        'Token keselamatan telah tamat. Sila muat semula halaman.'
    ],

    'server_error' => [
        'Unable to create your account. Please try again.',
        'Akaun tidak dapat dicipta. Sila cuba lagi.'
    ],

    'registration_success' => [
        'Account created successfully. Redirecting to sign in...',
        'Akaun berjaya dicipta. Mengalihkan ke halaman log masuk...'
    ],

    'already_signed_in' => [
        'Please sign out before creating another account.',
        'Sila log keluar sebelum mencipta akaun lain.'
    ],

    'too_many_attempts' => [
        'Too many registration attempts. Please try again later.',
        'Terlalu banyak percubaan pendaftaran. Sila cuba lagi kemudian.'
    ],

    'strength' => [
        'Password strength',
        'Kekuatan kata laluan'
    ],

    'weak' => [
        'Weak',
        'Lemah'
    ],

    'fair' => [
        'Fair',
        'Sederhana'
    ],

    'good' => [
        'Good',
        'Baik'
    ],

    'strong' => [
        'Strong',
        'Kuat'
    ]
];

function sr(string $key): string
{
    global $registerTranslations, $language;

    return $registerTranslations[$key][
        $language === 'ms' ? 1 : 0
    ] ?? $key;
}

function registrationJson(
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

        registrationJson([
            'success' => false,
            'message' => sr('already_signed_in')
        ], 409);
    }

    header('Location: ' . $baseUrl . 'index.php');

    exit;
}

// ==========================================
// REGISTRATION REQUEST
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!authVerifyCsrf($_POST['csrf_token'] ?? null)) {

        registrationJson([
            'success' => false,
            'message' => sr('csrf_error')
        ], 403);
    }

    try {

        if (!$registrationService->isEnabled()) {

            registrationJson([
                'success' => false,
                'message' => sr('registration_disabled')
            ], 403);
        }

        // Basic session-based registration throttling.
        $now = time();

        $attempts = $_SESSION['registration_attempts'] ?? [];

        if (!is_array($attempts)) {
            $attempts = [];
        }

        $attempts = array_values(
            array_filter(
                $attempts,
                static fn($timestamp) =>
                    is_int($timestamp)
                    && $timestamp > $now - 900
            )
        );

        if (count($attempts) >= 10) {

            header(
                'Retry-After: '
                . max(1, $attempts[0] + 900 - $now)
            );

            registrationJson([
                'success' => false,
                'message' => sr('too_many_attempts')
            ], 429);
        }

        $attempts[] = $now;

        $_SESSION['registration_attempts'] = $attempts;

        $result = $registrationService->register($_POST);

        if (!$result['success']) {

            $errors = array_map(
                'sr',
                $result['errors']
            );

            registrationJson([
                'success' => false,
                'message' => $errors[0],
                'errors' => $errors,
                'codes' => $result['errors']
            ], in_array(
                'registration_disabled',
                $result['errors'],
                true
            ) ? 403 : 422);
        }

        registrationJson([
            'success' => true,
            'message' => sr('registration_success'),
            'redirect' => $baseUrl
                . 'pages/login.php?reason=registered'
        ]);

    } catch (Throwable $exception) {

        error_log(
            'FCNFLS registration failed: '
            . $exception->getMessage()
        );

        registrationJson([
            'success' => false,
            'message' => sr('server_error')
        ], 500);
    }
}

$registrationEnabled = $registrationService->isEnabled();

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

    <title>
        <?= e(sr('portal')) ?> | <?= e(APP_NAME) ?>
    </title>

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
        href="<?= e($baseUrl . 'assets/css/student-register.css') ?>"
    >

    <script
        src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"
        defer
    ></script>

    <script
        src="<?= e($baseUrl . 'assets/js/student-register.js') ?>"
        defer
    ></script>

</head>

<body>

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

    <main class="student-login-main register-main">

        <div class="student-login-container register-container">

            <!-- LEFT PANEL -->

            <section class="student-hero register-hero">

                <div class="student-hero-pattern"></div>

                <div class="student-hero-content">

                    <div class="student-hero-icon">

                        <i data-lucide="graduation-cap"></i>

                    </div>

                    <span class="student-hero-eyebrow">
                        FTMK · UTEM
                    </span>

                    <h1>
                        <?= e(sr('hero_title')) ?>
                    </h1>

                    <p>
                        <?= e(sr('hero_description')) ?>
                    </p>

                    <div class="student-feature-list">

                        <?php foreach ([
                            ['map-pinned', 'feature_explore'],
                            ['navigation', 'feature_navigation'],
                            ['user-round', 'feature_account']
                        ] as $feature): ?>

                            <div class="student-feature">

                                <div class="student-feature-icon">

                                    <i data-lucide="<?= e($feature[0]) ?>"></i>

                                </div>

                                <span>
                                    <?= e(sr($feature[1])) ?>
                                </span>

                            </div>

                        <?php endforeach; ?>

                    </div>

                </div>

                <div class="student-hero-footer">
                    FTMK Campus Navigation and Facility Locator System
                </div>

            </section>

            <!-- REGISTRATION PANEL -->

            <section class="student-login-panel register-panel">

                <div class="student-form-wrapper register-form-wrapper">

                    <?php if (!$registrationEnabled): ?>

                        <div class="student-form-heading">

                            <div class="student-form-icon">

                                <i data-lucide="lock-keyhole"></i>

                            </div>

                            <span class="student-eyebrow">
                                <?= e(sr('portal')) ?>
                            </span>

                            <h2>
                                <?= e(sr('registration_closed')) ?>
                            </h2>

                            <p>
                                <?= e(sr('registration_disabled')) ?>
                            </p>

                        </div>

                        <a
                            href="<?= e($baseUrl . 'pages/login.php') ?>"
                            class="student-submit"
                        >

                            <?= e(sr('sign_in')) ?>

                            <i data-lucide="arrow-right"></i>

                        </a>

                    <?php else: ?>

                        <div class="student-form-heading">

                            <div class="student-form-icon">

                                <i data-lucide="user-round-plus"></i>

                            </div>

                            <span class="student-eyebrow">
                                <?= e(sr('portal')) ?>
                            </span>

                            <h2>
                                <?= e(sr('title')) ?>
                            </h2>

                            <p>
                                <?= e(sr('description')) ?>
                            </p>

                        </div>

                        <div
                            id="register-feedback"
                            class="student-feedback"
                            role="status"
                            tabindex="-1"
                            hidden
                        ></div>

                        <form
                            id="student-register-form"
                            method="POST"
                        >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= e(authCsrfToken()) ?>"
                            >

                            <!-- PERSONAL INFORMATION -->

                            <div class="register-section-heading">

                                <i data-lucide="contact-round"></i>

                                <h3>
                                    <?= e(sr('personal_information')) ?>
                                </h3>

                            </div>

                            <!-- FULL NAME -->

                            <div class="student-field">

                                <label for="fullname">
                                    <?= e(sr('fullname')) ?>
                                </label>

                                <div class="student-input-wrapper">

                                    <i
                                        data-lucide="user-round"
                                        class="student-input-icon"
                                    ></i>

                                    <input
                                        type="text"
                                        id="fullname"
                                        name="fullname"
                                        placeholder="<?= e(sr('fullname_placeholder')) ?>"
                                        autocomplete="name"
                                        maxlength="150"
                                        required
                                    >

                                </div>

                            </div>

                            <!-- MATRIC NUMBER -->

                            <div class="student-field">

                                <label for="matrix_no">
                                    <?= e(sr('matrix_no')) ?>
                                </label>

                                <div class="student-input-wrapper">

                                    <i
                                        data-lucide="id-card"
                                        class="student-input-icon"
                                    ></i>

                                    <input
                                        type="text"
                                        id="matrix_no"
                                        name="matrix_no"
                                        placeholder="B032XXXXXX"
                                        maxlength="10"
                                        pattern="B[0-9]{9}"
                                        autocomplete="off"
                                        autocapitalize="characters"
                                        spellcheck="false"
                                        aria-describedby="matrix-hint"
                                        required
                                    >

                                </div>

                                <small
                                    id="matrix-hint"
                                    class="register-hint"
                                >
                                    <?= e(sr('matrix_hint')) ?>
                                </small>

                            </div>

                            <!-- GENERATED EMAIL -->

                            <div class="student-field">

                                <label for="student_email">
                                    <?= e(sr('email')) ?>
                                </label>

                                <div class="student-input-wrapper register-readonly">

                                    <i
                                        data-lucide="mail"
                                        class="student-input-icon"
                                    ></i>

                                    <input
                                        type="email"
                                        id="student_email"
                                        placeholder="<?= e(sr('email_placeholder')) ?>"
                                        aria-describedby="email-hint"
                                        readonly
                                    >

                                    <i
                                        data-lucide="lock"
                                        class="register-readonly-icon"
                                    ></i>

                                </div>

                                <small
                                    id="email-hint"
                                    class="register-hint"
                                >
                                    <?= e(sr('email_hint')) ?>
                                </small>

                            </div>

                            <!-- COURSE -->

                            <div class="student-field">

                                <label for="course">
                                    <?= e(sr('course')) ?>
                                </label>

                                <div class="student-input-wrapper register-select-wrapper">

                                    <i
                                        data-lucide="graduation-cap"
                                        class="student-input-icon"
                                    ></i>

                                    <select
                                        id="course"
                                        name="course"
                                        required
                                    >

                                        <option value="" disabled selected>
                                            <?= e(sr('select_course')) ?>
                                        </option>

                                        <?php foreach ($courses as $code => $courseName): ?>

                                            <option value="<?= e($code) ?>">

                                                <?= e($code . ' — ' . $courseName) ?>

                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                    <i
                                        data-lucide="chevron-down"
                                        class="register-select-icon"
                                    ></i>

                                </div>

                            </div>

                            <!-- ACCOUNT INFORMATION -->

                            <div class="register-section-heading register-section-divider">

                                <i data-lucide="shield-check"></i>

                                <h3>
                                    <?= e(sr('account_information')) ?>
                                </h3>

                            </div>

                            <!-- USERNAME -->

                            <div class="student-field">

                                <label for="username">
                                    <?= e(sr('username')) ?>
                                </label>

                                <div class="student-input-wrapper">

                                    <i
                                        data-lucide="at-sign"
                                        class="student-input-icon"
                                    ></i>

                                    <input
                                        type="text"
                                        id="username"
                                        name="username"
                                        placeholder="<?= e(sr('username_placeholder')) ?>"
                                        autocomplete="username"
                                        minlength="3"
                                        maxlength="100"
                                        spellcheck="false"
                                        autocapitalize="none"
                                        aria-describedby="username-hint"
                                        required
                                    >

                                </div>

                                <small
                                    id="username-hint"
                                    class="register-hint"
                                >
                                    <?= e(sr('username_hint')) ?>
                                </small>

                            </div>

                            <!-- PASSWORD -->

                            <div class="student-field">

                                <label for="password">
                                    <?= e(sr('password')) ?>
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
                                        placeholder="<?= e(sr('password_placeholder')) ?>"
                                        autocomplete="new-password"
                                        aria-describedby="password-hint"
                                        required
                                    >

                                    <button
                                        type="button"
                                        class="student-password-toggle"
                                        data-password-toggle="password"
                                        aria-label="<?= e(sr('show_password')) ?>"
                                        aria-pressed="false"
                                    >

                                        <i data-lucide="eye"></i>

                                    </button>

                                </div>

                                <!-- PASSWORD STRENGTH -->

                                <div
                                    id="password-strength"
                                    class="register-strength"
                                    hidden
                                >

                                    <div class="register-strength-heading">

                                        <span>
                                            <?= e(sr('strength')) ?>
                                        </span>

                                        <strong
                                            id="password-strength-label"
                                            aria-live="polite"
                                        ></strong>

                                    </div>

                                    <div class="register-strength-bars">

                                        <span></span>
                                        <span></span>
                                        <span></span>
                                        <span></span>

                                    </div>

                                </div>

                                <small
                                    id="password-hint"
                                    class="register-hint"
                                >
                                    <?= e(sr('password_hint')) ?>
                                </small>

                            </div>

                            <!-- CONFIRM PASSWORD -->

                            <div class="student-field">

                                <label for="confirm_password">
                                    <?= e(sr('confirm_password')) ?>
                                </label>

                                <div class="student-input-wrapper">

                                    <i
                                        data-lucide="lock-keyhole"
                                        class="student-input-icon"
                                    ></i>

                                    <input
                                        type="password"
                                        id="confirm_password"
                                        name="confirm_password"
                                        placeholder="<?= e(sr('confirm_placeholder')) ?>"
                                        autocomplete="new-password"
                                        aria-describedby="password-match"
                                        required
                                    >

                                    <button
                                        type="button"
                                        class="student-password-toggle"
                                        data-password-toggle="confirm_password"
                                        aria-label="<?= e(sr('show_password')) ?>"
                                        aria-pressed="false"
                                    >

                                        <i data-lucide="eye"></i>

                                    </button>

                                </div>

                                <small
                                    id="password-match"
                                    class="register-hint"
                                    aria-live="polite"
                                    hidden
                                ></small>

                            </div>

                            <!-- SUBMIT -->

                            <button
                                type="submit"
                                id="register-submit"
                                class="student-submit"
                            >

                                <span id="register-submit-text">
                                    <?= e(sr('create_account')) ?>
                                </span>

                                <i
                                    data-lucide="arrow-right"
                                    id="register-submit-icon"
                                ></i>

                                <span
                                    id="register-spinner"
                                    class="student-spinner"
                                    hidden
                                ></span>

                            </button>

                        </form>

                        <div class="student-register-link">

                            <span>
                                <?= e(sr('already_account')) ?>
                            </span>

                            <a href="<?= e($baseUrl . 'pages/login.php') ?>">

                                <?= e(sr('sign_in')) ?>

                            </a>

                        </div>

                    <?php endif; ?>

                    <a
                        href="<?= e($baseUrl . 'index.php') ?>"
                        class="student-back-link"
                    >

                        <i data-lucide="arrow-left"></i>

                        <?= e(sr('back')) ?>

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

    <!-- JAVASCRIPT CONFIGURATION -->

    <script
        type="application/json"
        id="student-register-config"
    >
        <?= json_encode([
            'createAccount' => sr('create_account'),
            'creatingAccount' => sr('creating_account'),
            'showPassword' => sr('show_password'),
            'hidePassword' => sr('hide_password'),
            'passwordMatch' => sr('password_match'),
            'passwordMismatch' => sr('password_mismatch'),
            'invalidPassword' => sr('invalid_password'),
            'invalidMatrix' => sr('invalid_matrix'),
            'invalidUsername' => sr('invalid_username'),
            'serverError' => sr('server_error'),
            'weak' => sr('weak'),
            'fair' => sr('fair'),
            'good' => sr('good'),
            'strong' => sr('strong')
        ], JSON_HEX_TAG
            | JSON_HEX_AMP
            | JSON_HEX_APOS
            | JSON_HEX_QUOT) ?>
    </script>

</body>

</html>
