
<?php

require_once __DIR__ . '/../config/app.php';

// ==========================================
// AUTHENTICATION STATE
// ==========================================

$navbarUser = null;

if (authSession() !== null) {

    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/../services/AuthService.php';

    $navbarAuthService = new AuthService($pdo);

    $navbarUser = $navbarAuthService->currentUser();
}

$isStudentLoggedIn = $navbarUser
    && $navbarUser['role'] === 'student';

$isAdminLoggedIn = $navbarUser
    && $navbarUser['role'] === 'admin';

$navbarUsername = $navbarUser['username'] ?? '';

$navbarInitial = mb_strtoupper(
    mb_substr($navbarUsername ?: 'S', 0, 1)
);

// ==========================================
// STUDENT PROFILE DATA
// ==========================================

$navbarProfileImage = null;

if ($isStudentLoggedIn) {

    try {

        $navbarProfileStatement = $pdo->prepare(
            'SELECT
                fullname,
                CASE
                    WHEN profile_image_data IS NOT NULL
                    THEN 1
                    ELSE 0
                END AS has_profile_image
            FROM students
            WHERE user_id = :user_id
            LIMIT 1'
        );

        $navbarProfileStatement->execute([
            'user_id' => $navbarUser['user_id']
        ]);

        $navbarStudent = $navbarProfileStatement->fetch(
            PDO::FETCH_ASSOC
        );

        if ($navbarStudent) {

            $navbarNameParts = preg_split(
                '/\s+/u',
                trim($navbarStudent['fullname']),
                -1,
                PREG_SPLIT_NO_EMPTY
            );

            $navbarInitial = '';

            foreach (
                array_slice($navbarNameParts ?: [], 0, 2)
                as $navbarNamePart
            ) {

                $navbarInitial .= mb_strtoupper(
                    mb_substr($navbarNamePart, 0, 1)
                );
            }

            $navbarInitial = $navbarInitial ?: 'S';

            if ($navbarStudent['has_profile_image']) {

                $navbarProfileImage =
                    $baseUrl . 'pages/profile-image.php';
            }
        }

    } catch (PDOException $exception) {

        error_log(
            'FCNFLS navbar profile error: '
            . $exception->getMessage()
        );
    }
}

// ==========================================
// CURRENT PAGE
// ==========================================

$currentPage = basename(
    $_SERVER['SCRIPT_NAME'] ?? 'index.php'
);

$navbarProfileActive =
    $currentPage === 'profile.php';

$navbarTimetableActive =
    in_array($currentPage, ['timetable.php', 'timetable-upload.php'], true);

// ==========================================
// LANGUAGE URL
// ==========================================

if (!function_exists('fcnflsNavbarLanguageUrl')) {

    function fcnflsNavbarLanguageUrl(
        string $targetLanguage
    ): string {

        global $baseUrl;

        $requestUri = $_SERVER['REQUEST_URI']
            ?? $baseUrl . 'index.php';

        $path = parse_url(
            $requestUri,
            PHP_URL_PATH
        );

        $queryString = parse_url(
            $requestUri,
            PHP_URL_QUERY
        );

        $params = [];

        if (is_string($queryString)) {

            parse_str($queryString, $params);
        }

        $params['lang'] =
            $targetLanguage === 'ms'
                ? 'ms'
                : 'en';

        $safePath = is_string($path)
            && str_starts_with($path, $baseUrl)
            && !str_starts_with($path, '//')

                ? $path
                : $baseUrl . 'index.php';

        return $safePath
            . '?'
            . http_build_query($params);
    }
}

// ==========================================
// NAVIGATION LINKS
// ==========================================

$navLinks = [
    [
        'label' => t('home'),
        'url' => 'index.php',
        'icon' => 'house'
    ],
    [
        'label' => t('facilities'),
        'url' => 'pages/facilities.php',
        'icon' => 'building-2'
    ],
    [
        'label' => t('interactive_map'),
        'url' => 'pages/map.php',
        'icon' => 'map'
    ]
];

// ==========================================
// BILINGUAL LABELS
// ==========================================

$signInLabel = $language === 'ms'
    ? 'Log Masuk'
    : 'Sign In';

$signOutLabel = $language === 'ms'
    ? 'Log Keluar'
    : 'Sign Out';

$studentAccountLabel = $language === 'ms'
    ? 'Akaun Pelajar'
    : 'Student Account';

$navbarProfileLabel = $language === 'ms'
    ? 'Profil Saya'
    : 'My Profile';

$navbarTimetableLabel = $language === 'ms'
    ? 'Kelas Saya'
    : 'My Classes';

$adminConsoleLabel = $language === 'ms'
    ? 'Konsol Pentadbir'
    : 'Admin Console';

$logoutConfirmLabel = $language === 'ms'
    ? 'Adakah anda pasti mahu log keluar?'
    : 'Are you sure you want to sign out?';

$menuToggleLabel = $language === 'ms'
    ? 'Buka atau tutup menu navigasi'
    : 'Toggle navigation menu';

$mainNavLabel = $language === 'ms'
    ? 'Navigasi utama'
    : 'Main navigation';

$languageSwitchLabel = $language === 'ms'
    ? 'Pilih bahasa'
    : 'Choose language';

$languageLabel = $language === 'ms'
    ? 'Bahasa'
    : 'Language';

$appearanceLabel = $language === 'ms'
    ? 'Penampilan'
    : 'Appearance';

$lightModeLabel = $language === 'ms'
    ? 'Tukar ke mod cerah'
    : 'Switch to light mode';

$darkModeLabel = $language === 'ms'
    ? 'Tukar ke mod gelap'
    : 'Switch to dark mode';

$enUrl = fcnflsNavbarLanguageUrl('en');

$msUrl = fcnflsNavbarLanguageUrl('ms');

?>

<style>

    /* ==========================================
       ACCOUNT DROPDOWN
       ========================================== */

    .navbar-account {
        position: relative;
    }

    .navbar-account summary {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 5px 11px 5px 5px;
        border: 1px solid #E5E5E7;
        border-radius: 999px;
        background: #FFFFFF;
        color: #171717;
        cursor: pointer;
        list-style: none;

        transition:
            background-color .2s ease,
            border-color .2s ease,
            box-shadow .2s ease;
    }

    .navbar-account summary:hover {
        border-color: #FAB61A;
    }

    .navbar-account summary::-webkit-details-marker {
        display: none;
    }

    .navbar-account summary:focus-visible {
        outline: 2px solid #FAB61A;
        outline-offset: 3px;
    }

    .navbar-account[open] summary {
        border-color: #FAB61A;
        box-shadow: 0 0 0 3px rgba(250, 182, 26, .1);
    }

    .dark .navbar-account summary {
        background: #242424;
        border-color: #383838;
        color: #FFFFFF;
    }

    .dark .navbar-account summary:hover,
    .dark .navbar-account[open] summary {
        border-color: #FAB61A;
    }

    /* ==========================================
       ACCOUNT AVATAR
       ========================================== */

    .navbar-account-avatar {
        position: relative;

        display: inline-flex;
        align-items: center;
        justify-content: center;

        width: 32px;
        height: 32px;

        flex-shrink: 0;

        overflow: hidden;
        isolation: isolate;

        border-radius: 50%;

        background: #FAB61A;
        color: #171717;

        font-size: 12px;
        font-weight: 800;
    }

    .navbar-account-avatar img {
        position: absolute;
        inset: 0;

        display: block;

        width: 100%;
        height: 100%;

        object-fit: cover;
        object-position: center;

        border-radius: inherit;
    }

    .navbar-account-avatar [hidden] {
        display: none !important;
    }

    .navbar-account-avatar [data-profile-initials] {
        display: flex;
        align-items: center;
        justify-content: center;

        width: 100%;
        height: 100%;

        font-size: 11px;
        font-weight: 700;
        letter-spacing: -.3px;
    }

    /* ==========================================
       ACCOUNT NAME
       ========================================== */

    .navbar-account-name {
        max-width: 95px;

        overflow: hidden;
        white-space: nowrap;
        text-overflow: ellipsis;

        font-size: 12px;
        font-weight: 600;
    }

    .navbar-account-chevron {
        flex-shrink: 0;

        transition: transform .2s ease;
    }

    .navbar-account[open]
    .navbar-account-chevron {
        transform: rotate(180deg);
    }

    /* ==========================================
       ACCOUNT MENU
       ========================================== */

    .navbar-account-menu {
        position: absolute;

        top: calc(100% + 12px);
        right: 0;

        z-index: 60;

        width: 230px;
        padding: 8px;

        border: 1px solid #E5E5E7;
        border-radius: 16px;

        background: #FFFFFF;
        color: #171717;

        box-shadow: 0 12px 35px rgba(0, 0, 0, .10);
    }

    .navbar-account[open]
    .navbar-account-menu {
        animation: navbarAccountEnter .2s ease both;
    }

    .dark .navbar-account-menu {
        background: #1D1D1D;
        border-color: #383838;
        color: #FFFFFF;

        box-shadow: 0 12px 35px rgba(0, 0, 0, .25);
    }

    @keyframes navbarAccountEnter {

        from {
            opacity: 0;
            transform: translateY(-5px) scale(.98);
        }

        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    /* ==========================================
       ACCOUNT HEADING
       ========================================== */

    .navbar-account-heading {
        padding: 12px;
        margin-bottom: 5px;

        border-bottom: 1px solid #E5E5E7;
    }

    .dark .navbar-account-heading {
        border-color: #383838;
    }

    .navbar-account-heading strong {
        display: block;

        overflow-wrap: anywhere;

        font-size: 13px;
        font-weight: 700;
    }

    .navbar-account-heading span {
        display: block;

        margin-top: 4px;

        color: #737373;

        font-size: 11px;
    }

    .dark .navbar-account-heading span {
        color: #A3A3A3;
    }

    /* ==========================================
       MY PROFILE LINK
       ========================================== */

    .navbar-profile-link {
        display: flex;
        align-items: center;

        gap: 10px;

        width: 100%;
        min-height: 42px;

        padding: 11px 12px;
        margin-bottom: 4px;

        border-radius: 10px;

        color: #3A3B3C;

        font-size: 13px;
        font-weight: 500;
        text-decoration: none;

        transition:
            background-color .2s ease,
            color .2s ease;
    }

    .navbar-profile-link > svg {
        width: 17px;
        height: 17px;

        flex-shrink: 0;
    }

    .navbar-profile-link > span {
        flex: 1;
    }

    .navbar-profile-link:hover {
        background: #F5F5F7;
        color: #000000;
    }

    .navbar-profile-link.is-active {
        background: rgba(250, 182, 26, .15);
        color: #000000;

        font-weight: 600;
    }

    .navbar-profile-link.is-active > svg:first-child {
        color: #B68000;
    }

    .navbar-profile-link .navbar-profile-arrow {
        width: 14px;
        height: 14px;

        opacity: .4;

        transition:
            opacity .2s ease,
            transform .2s ease;
    }

    .navbar-profile-link:hover
    .navbar-profile-arrow {
        opacity: 1;

        transform: translateX(2px);
    }

    .navbar-profile-link:focus-visible {
        outline: 2px solid #FAB61A;
        outline-offset: 2px;
    }

    .dark .navbar-profile-link {
        color: #E5E5E5;
    }

    .dark .navbar-profile-link:hover {
        background: #303030;
        color: #FFFFFF;
    }

    .dark .navbar-profile-link.is-active {
        background: rgba(250, 182, 26, .12);
        color: #FAB61A;
    }

    .dark .navbar-profile-link.is-active > svg {
        color: #FAB61A;
    }

    /* ==========================================
       ACCOUNT MENU DIVIDER
       ========================================== */

    .navbar-account-divider {
        height: 1px;

        margin: 5px 8px;

        background: #E5E5E7;
    }

    .dark .navbar-account-divider {
        background: #383838;
    }

    /* ==========================================
       LOGOUT BUTTON
       ========================================== */

    .navbar-logout-button {
        display: flex;
        align-items: center;

        gap: 10px;

        width: 100%;

        padding: 12px;

        border: 0;
        border-radius: 10px;

        background: transparent;
        color: #DC2626;

        text-align: left;
        font-size: 13px;
        font-weight: 600;

        cursor: pointer;

        transition:
            background-color .2s ease,
            color .2s ease;
    }

    .navbar-logout-button:hover {
        background: #FEF2F2;
    }

    .navbar-logout-button:focus-visible {
        outline: 2px solid #DC2626;
        outline-offset: 2px;
    }

    .dark .navbar-logout-button {
        color: #FCA5A5;
    }

    .dark .navbar-logout-button:hover {
        background: rgba(239, 68, 68, .12);
    }

    /* ==========================================
       MOBILE ACCOUNT
       ========================================== */

    .navbar-mobile-account {
        padding: 14px;
        margin-bottom: 10px;

        border: 1px solid #E5E5E7;
        border-radius: 14px;
    }

    .dark .navbar-mobile-account {
        border-color: #383838;
    }

    .navbar-mobile-account-info {
        display: flex;
        align-items: center;

        gap: 12px;

        margin-bottom: 12px;
    }

    .navbar-mobile-account .navbar-account-avatar {
        width: 44px;
        height: 44px;
    }

    .navbar-mobile-account
    .navbar-account-avatar
    [data-profile-initials] {
        font-size: 14px;
    }

    .navbar-mobile-account .navbar-profile-link {
        min-height: 46px;

        padding: 12px;

        font-size: 14px;
    }

    .navbar-mobile-account
    .navbar-profile-link > svg {
        width: 19px;
        height: 19px;
    }

    .navbar-mobile-account
    .navbar-profile-link
    .navbar-profile-arrow {
        width: 15px;
        height: 15px;
    }

    .navbar-mobile-account
    .navbar-logout-button {
        min-height: 46px;

        font-size: 14px;
    }

    /* ==========================================
       RESPONSIVE NAVIGATION
       ========================================== */

    @media (min-width: 768px) and (max-width: 1023px) {

        .navbar-account-name {
            max-width: 65px;
        }

        .navbar-account summary {
            gap: 6px;

            padding-right: 8px;
        }

        .navbar-account-avatar {
            width: 30px;
            height: 30px;
        }
    }

    /* ==========================================
       REDUCED MOTION
       ========================================== */

    @media (prefers-reduced-motion: reduce) {

        .navbar-account summary,
        .navbar-account-menu,
        .navbar-account-chevron,
        .navbar-profile-link,
        .navbar-profile-arrow,
        .navbar-logout-button {
            animation: none !important;
            transition: none !important;
        }
    }

@media(max-width:767px){#site-header nav{padding-inline:12px;gap:8px}#site-header nav>a{gap:8px}#site-header nav>a>span{width:64px}#site-header nav>a>div{padding-left:8px}#site-header nav>a>div>span:first-child{font-size:14px;overflow-wrap:anywhere}#site-header nav>a>div>span:last-child{font-size:8px}#mobile-menu{overscroll-behavior:contain}}
@media(min-width:768px) and (max-width:1023px){#site-header nav{padding-inline:16px;gap:8px}#site-header nav>a>span{width:56px}#site-header nav>a{gap:6px}#site-header nav>a>div{padding-left:6px}#site-header nav>a>div>span:first-child{font-size:13px}#site-header nav>a>div>span:last-child{display:none}#site-header nav>div{gap:8px}}
</style>

<link
    rel="stylesheet"
    href="<?= e($baseUrl) ?>assets/css/public-layout.css"
>

<header
    id="site-header"
    class="fixed inset-x-0 top-0 z-50 border-b border-black/5 bg-white/85 backdrop-blur-xl transition-shadow duration-300"
>

    <nav
        class="mx-auto flex h-[76px] max-w-7xl items-center justify-between gap-3 px-5 sm:px-8 lg:px-12"
        aria-label="<?= e($mainNavLabel) ?>"
    >

        <!-- ======================================
             BRAND
             ====================================== -->

        <a
            href="<?= e($baseUrl) ?>index.php"
            class="flex min-w-0 items-center gap-3"
        >

            <span class="relative inline-flex h-10 w-[80px] shrink-0 items-center sm:h-11">

                <img
                    src="<?= e($baseUrl) ?>assets/images/branding/ftmk-original.png"
                    alt="FTMK Logo"
                    class="block h-full w-full object-contain dark:hidden"
                >

                <img
                    src="<?= e($baseUrl) ?>assets/images/branding/ftmk-white.png"
                    alt="FTMK Logo"
                    class="hidden h-full w-full object-contain dark:block"
                >

            </span>

            <div class="min-w-0 border-l border-gray-200 pl-3">

                <span class="block text-[16px] font-bold leading-tight tracking-tight text-ftmk-black">
                    <?= e(APP_NAME) ?>
                </span>

                <span class="block max-w-[155px] truncate text-[9px] font-medium tracking-[0.07em] text-ftmk-grey sm:max-w-none">
                    FTMK CAMPUS NAVIGATION
                </span>

            </div>

        </a>

        <!-- ======================================
             DESKTOP NAVIGATION
             ====================================== -->

        <div class="hidden items-center gap-6 md:flex lg:gap-9">

            <?php foreach ($navLinks as $link): ?>

                <?php

                $isActive =
                    basename($link['url']) === $currentPage;

                ?>

                <a
                    href="<?= e($baseUrl . $link['url']) ?>"

                    <?= $isActive
                        ? 'aria-current="page"'
                        : '' ?>

                    class="relative py-2 text-[13px] font-medium transition-colors duration-200
                    <?= $isActive
                        ? 'text-ftmk-black'
                        : 'text-ftmk-grey hover:text-ftmk-black' ?>"
                >

                    <?= e($link['label']) ?>

                    <?php if ($isActive): ?>

                        <span class="absolute inset-x-0 -bottom-1 h-[3px] rounded-full bg-ftmk-yellow"></span>

                    <?php endif; ?>

                </a>

            <?php endforeach; ?>

        </div>

        <!-- ======================================
             DESKTOP ACTIONS
             ====================================== -->

        <div class="hidden shrink-0 items-center gap-2 md:flex lg:gap-3">

            <!-- LANGUAGE SWITCH -->

            <div
                class="inline-flex shrink-0 items-center gap-1 rounded-full border border-black/10 bg-[#f5f5f7] p-1"
                role="group"
                aria-label="<?= e($languageSwitchLabel) ?>"
            >

                <a
                    href="<?= e($enUrl) ?>"
                    lang="en"
                    hreflang="en"
                    aria-label="Switch to English"

                    <?= $language === 'en'
                        ? 'aria-current="true"'
                        : '' ?>

                    class="inline-flex min-h-8 min-w-9 items-center justify-center rounded-full px-2 text-[11px] font-bold transition-all duration-200
                    <?= $language === 'en'
                        ? 'bg-ftmk-yellow text-ftmk-black shadow-sm'
                        : 'text-ftmk-grey hover:bg-white hover:text-ftmk-black' ?>"
                >

                    EN

                </a>

                <a
                    href="<?= e($msUrl) ?>"
                    lang="ms"
                    hreflang="ms"
                    aria-label="Tukar ke Bahasa Melayu"

                    <?= $language === 'ms'
                        ? 'aria-current="true"'
                        : '' ?>

                    class="inline-flex min-h-8 min-w-9 items-center justify-center rounded-full px-2 text-[11px] font-bold transition-all duration-200
                    <?= $language === 'ms'
                        ? 'bg-ftmk-yellow text-ftmk-black shadow-sm'
                        : 'text-ftmk-grey hover:bg-white hover:text-ftmk-black' ?>"
                >

                    BM

                </a>

            </div>

            <!-- THEME TOGGLE -->

            <button
                type="button"
                class="theme-toggle"

                data-theme-toggle

                data-light-label="<?= e($lightModeLabel) ?>"
                data-dark-label="<?= e($darkModeLabel) ?>"

                aria-pressed="false"
                aria-label="<?= e($appearanceLabel) ?>"
            >

                <i
                    data-lucide="moon"
                    class="theme-icon-moon h-4 w-4"
                    aria-hidden="true"
                ></i>

                <i
                    data-lucide="sun"
                    class="theme-icon-sun h-4 w-4"
                    aria-hidden="true"
                ></i>

            </button>

            <!-- ==================================
                 DESKTOP AUTHENTICATION
                 ================================== -->

            <?php if ($isStudentLoggedIn): ?>

                <details
                    class="navbar-account"
                    id="navbar-account-dropdown"
                >

                    <summary
                        aria-label="<?= e($studentAccountLabel) ?>"
                    >

                        <!-- STUDENT AVATAR -->

                        <span
                            class="navbar-account-avatar"
                            data-profile-avatar
                        >

                            <span
                                data-profile-initials

                                <?= $navbarProfileImage
                                    ? 'hidden'
                                    : '' ?>
                            >

                                <?= e($navbarInitial) ?>

                            </span>

                            <img
                                data-profile-image

                                <?php if ($navbarProfileImage): ?>

                                    src="<?= e($navbarProfileImage) ?>"

                                <?php else: ?>

                                    hidden

                                <?php endif; ?>

                                alt=""

                                onerror="this.hidden=true; this.previousElementSibling.hidden=false;"
                            >

                        </span>

                        <!-- USERNAME -->

                        <span
                            class="navbar-account-name"
                            data-navbar-username
                        >

                            <?= e($navbarUsername) ?>

                        </span>

                        <i
                            data-lucide="chevron-down"
                            class="navbar-account-chevron h-4 w-4"
                            aria-hidden="true"
                        ></i>

                    </summary>

                    <!-- ACCOUNT DROPDOWN -->

                    <div class="navbar-account-menu">

                        <div class="navbar-account-heading">

                            <strong data-navbar-username>

                                <?= e($navbarUsername) ?>

                            </strong>

                            <span>

                                <?= e($studentAccountLabel) ?>

                            </span>

                        </div>

                        <!-- MY PROFILE -->

                        <a
                            href="<?= e($baseUrl . 'pages/profile.php') ?>"

                            class="navbar-profile-link <?= $navbarProfileActive
                                ? 'is-active'
                                : '' ?>"

                            <?= $navbarProfileActive
                                ? 'aria-current="page"'
                                : '' ?>
                        >

                            <i
                                data-lucide="user-round"
                                class="h-4 w-4"
                                aria-hidden="true"
                            ></i>

                            <span>

                                <?= e($navbarProfileLabel) ?>

                            </span>

                            <i
                                data-lucide="chevron-right"
                                class="navbar-profile-arrow"
                                aria-hidden="true"
                            ></i>

                        </a>

                        <a
                            href="<?= e($baseUrl . 'pages/timetable.php') ?>"

                            class="navbar-profile-link <?= $navbarTimetableActive
                                ? 'is-active'
                                : '' ?>"

                            <?= $navbarTimetableActive
                                ? 'aria-current="page"'
                                : '' ?>
                        >

                            <i
                                data-lucide="calendar-clock"
                                class="h-4 w-4"
                                aria-hidden="true"
                            ></i>

                            <span>

                                <?= e($navbarTimetableLabel) ?>

                            </span>

                            <i
                                data-lucide="chevron-right"
                                class="navbar-profile-arrow"
                                aria-hidden="true"
                            ></i>

                        </a>

                        <div class="navbar-account-divider"></div>

                        <!-- SIGN OUT -->

                        <form
                            method="POST"
                            action="<?= e($baseUrl . 'pages/logout.php') ?>"

                            data-student-logout
                            data-confirm="<?= e($logoutConfirmLabel) ?>"
                        >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= e(authCsrfToken()) ?>"
                            >

                            <button
                                type="submit"
                                class="navbar-logout-button"
                            >

                                <i
                                    data-lucide="log-out"
                                    class="h-4 w-4"
                                    aria-hidden="true"
                                ></i>

                                <?= e($signOutLabel) ?>

                            </button>

                        </form>

                    </div>

                </details>

            <?php elseif ($isAdminLoggedIn): ?>

                <!-- ADMIN CONSOLE -->

                <a
                    href="<?= e($baseUrl . 'admin/index.php') ?>"
                    class="inline-flex items-center gap-2 rounded-full bg-ftmk-yellow px-4 py-2.5 text-[13px] font-semibold text-black"
                >

                    <i
                        data-lucide="shield-check"
                        class="h-4 w-4"
                        aria-hidden="true"
                    ></i>

                    <?= e($adminConsoleLabel) ?>

                </a>

            <?php else: ?>

                <!-- GUEST SIGN IN -->

                <a
                    href="<?= e($baseUrl . 'pages/login.php') ?>"
                    class="inline-flex items-center gap-2 rounded-full bg-ftmk-black px-4 py-2.5 text-[13px] font-semibold text-white transition-all duration-200 hover:bg-ftmk-yellow hover:text-ftmk-black lg:px-5"
                >

                    <?= e($signInLabel) ?>

                    <i
                        data-lucide="arrow-up-right"
                        class="h-4 w-4"
                        aria-hidden="true"
                    ></i>

                </a>

            <?php endif; ?>

        </div>

        <!-- ======================================
             MOBILE HAMBURGER
             ====================================== -->

        <button
            id="mobile-menu-button"
            type="button"

            aria-label="<?= e($menuToggleLabel) ?>"
            aria-controls="mobile-menu"
            aria-expanded="false"

            class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-ftmk-black transition hover:bg-ftmk-yellow/20 md:hidden"
        >

            <i
                data-lucide="menu"
                class="h-6 w-6"
                aria-hidden="true"
            ></i>

        </button>

    </nav>

    <!-- ==========================================
         MOBILE MENU
         ========================================== -->

    <div
        id="mobile-menu"
        class="hidden max-h-[calc(100dvh-76px)] overflow-y-auto border-t border-gray-100 bg-white/95 px-5 py-5 shadow-lg backdrop-blur-xl md:hidden"
    >

        <div class="mx-auto flex max-w-7xl flex-col gap-2">

            <!-- MOBILE NAVIGATION -->

            <?php foreach ($navLinks as $link): ?>

                <?php

                $isActive =
                    basename($link['url']) === $currentPage;

                ?>

                <a
                    href="<?= e($baseUrl . $link['url']) ?>"

                    <?= $isActive
                        ? 'aria-current="page"'
                        : '' ?>

                    class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium transition
                    <?= $isActive
                        ? 'bg-ftmk-yellow/15 text-ftmk-black'
                        : 'text-ftmk-grey hover:bg-gray-100 hover:text-ftmk-black' ?>"
                >

                    <i
                        data-lucide="<?= e($link['icon']) ?>"
                        class="h-5 w-5"
                        aria-hidden="true"
                    ></i>

                    <?= e($link['label']) ?>

                </a>

            <?php endforeach; ?>

            <!-- ==================================
                 MOBILE PREFERENCES
                 ================================== -->

            <div class="mt-3 space-y-5 border-t border-gray-100 pt-5">

                <!-- LANGUAGE -->

                <div class="flex items-center justify-between gap-3">

                    <div class="flex items-center gap-3">

                        <i
                            data-lucide="languages"
                            class="h-5 w-5 shrink-0 text-ftmk-grey"
                            aria-hidden="true"
                        ></i>

                        <span class="text-sm font-medium text-ftmk-black">

                            <?= e($languageLabel) ?>

                        </span>

                    </div>

                    <div
                        class="inline-flex shrink-0 items-center gap-1 rounded-full border border-black/10 bg-[#f5f5f7] p-1"
                        role="group"
                        aria-label="<?= e($languageSwitchLabel) ?>"
                    >

                        <a
                            href="<?= e($enUrl) ?>"
                            lang="en"
                            hreflang="en"
                            aria-label="Switch to English"

                            <?= $language === 'en'
                                ? 'aria-current="true"'
                                : '' ?>

                            class="inline-flex h-9 min-w-10 items-center justify-center rounded-full px-3 text-xs font-bold transition
                            <?= $language === 'en'
                                ? 'bg-ftmk-yellow text-ftmk-black shadow-sm'
                                : 'text-ftmk-grey hover:bg-white hover:text-ftmk-black' ?>"
                        >

                            EN

                        </a>

                        <a
                            href="<?= e($msUrl) ?>"
                            lang="ms"
                            hreflang="ms"
                            aria-label="Tukar ke Bahasa Melayu"

                            <?= $language === 'ms'
                                ? 'aria-current="true"'
                                : '' ?>

                            class="inline-flex h-9 min-w-10 items-center justify-center rounded-full px-3 text-xs font-bold transition
                            <?= $language === 'ms'
                                ? 'bg-ftmk-yellow text-ftmk-black shadow-sm'
                                : 'text-ftmk-grey hover:bg-white hover:text-ftmk-black' ?>"
                        >

                            BM

                        </a>

                    </div>

                </div>

                <!-- APPEARANCE -->

                <div class="flex items-center justify-between gap-3">

                    <div class="flex items-center gap-3">

                        <i
                            data-lucide="sun-moon"
                            class="h-5 w-5 shrink-0 text-ftmk-grey"
                            aria-hidden="true"
                        ></i>

                        <span class="text-sm font-medium text-ftmk-black">

                            <?= e($appearanceLabel) ?>

                        </span>

                    </div>

                    <button
                        type="button"
                        class="theme-toggle"

                        data-theme-toggle

                        data-light-label="<?= e($lightModeLabel) ?>"
                        data-dark-label="<?= e($darkModeLabel) ?>"

                        aria-pressed="false"
                        aria-label="<?= e($appearanceLabel) ?>"
                    >

                        <i
                            data-lucide="moon"
                            class="theme-icon-moon h-4 w-4"
                            aria-hidden="true"
                        ></i>

                        <i
                            data-lucide="sun"
                            class="theme-icon-sun h-4 w-4"
                            aria-hidden="true"
                        ></i>

                    </button>

                </div>

            </div>

            <!-- ==================================
                 MOBILE AUTHENTICATION
                 ================================== -->

            <div class="mt-4 border-t border-gray-100 pt-5">

                <?php if ($isStudentLoggedIn): ?>

                    <div class="navbar-mobile-account">

                        <div class="navbar-mobile-account-info">

                            <!-- MOBILE STUDENT AVATAR -->

                            <span
                                class="navbar-account-avatar"
                                data-profile-avatar
                            >

                                <span
                                    data-profile-initials

                                    <?= $navbarProfileImage
                                        ? 'hidden'
                                        : '' ?>
                                >

                                    <?= e($navbarInitial) ?>

                                </span>

                                <img
                                    data-profile-image

                                    <?php if ($navbarProfileImage): ?>

                                        src="<?= e($navbarProfileImage) ?>"

                                    <?php else: ?>

                                        hidden

                                    <?php endif; ?>

                                    alt=""

                                    onerror="this.hidden=true; this.previousElementSibling.hidden=false;"
                                >

                            </span>

                            <!-- MOBILE ACCOUNT DETAILS -->

                            <div class="min-w-0">

                                <strong
                                    class="block truncate text-sm text-ftmk-black"
                                    data-navbar-username
                                >

                                    <?= e($navbarUsername) ?>

                                </strong>

                                <span class="block text-xs text-ftmk-grey">

                                    <?= e($studentAccountLabel) ?>

                                </span>

                            </div>

                        </div>

                        <!-- MOBILE MY PROFILE -->

                        <a
                            href="<?= e($baseUrl . 'pages/profile.php') ?>"

                            class="navbar-profile-link <?= $navbarProfileActive
                                ? 'is-active'
                                : '' ?>"

                            <?= $navbarProfileActive
                                ? 'aria-current="page"'
                                : '' ?>
                        >

                            <i
                                data-lucide="user-round"
                                class="h-5 w-5"
                                aria-hidden="true"
                            ></i>

                            <span>

                                <?= e($navbarProfileLabel) ?>

                            </span>

                            <i
                                data-lucide="chevron-right"
                                class="navbar-profile-arrow"
                                aria-hidden="true"
                            ></i>

                        </a>

                        <a
                            href="<?= e($baseUrl . 'pages/timetable.php') ?>"

                            class="navbar-profile-link <?= $navbarTimetableActive
                                ? 'is-active'
                                : '' ?>"

                            <?= $navbarTimetableActive
                                ? 'aria-current="page"'
                                : '' ?>
                        >

                            <i
                                data-lucide="calendar-clock"
                                class="h-5 w-5"
                                aria-hidden="true"
                            ></i>

                            <span>

                                <?= e($navbarTimetableLabel) ?>

                            </span>

                            <i
                                data-lucide="chevron-right"
                                class="navbar-profile-arrow"
                                aria-hidden="true"
                            ></i>

                        </a>

                        <div class="navbar-account-divider"></div>

                        <!-- MOBILE SIGN OUT -->

                        <form
                            method="POST"
                            action="<?= e($baseUrl . 'pages/logout.php') ?>"

                            data-student-logout
                            data-confirm="<?= e($logoutConfirmLabel) ?>"
                        >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= e(authCsrfToken()) ?>"
                            >

                            <button
                                type="submit"
                                class="navbar-logout-button"
                            >

                                <i
                                    data-lucide="log-out"
                                    class="h-5 w-5"
                                    aria-hidden="true"
                                ></i>

                                <?= e($signOutLabel) ?>

                            </button>

                        </form>

                    </div>

                <?php elseif ($isAdminLoggedIn): ?>

                    <!-- MOBILE ADMIN CONSOLE -->

                    <a
                        href="<?= e($baseUrl . 'admin/index.php') ?>"
                        class="flex items-center justify-center gap-2 rounded-full bg-ftmk-yellow px-5 py-3 text-sm font-semibold text-black"
                    >

                        <i
                            data-lucide="shield-check"
                            class="h-5 w-5"
                            aria-hidden="true"
                        ></i>

                        <?= e($adminConsoleLabel) ?>

                    </a>

                <?php else: ?>

                    <!-- MOBILE GUEST SIGN IN -->

                    <a
                        href="<?= e($baseUrl . 'pages/login.php') ?>"
                        class="flex items-center justify-center gap-2 rounded-full bg-ftmk-black px-5 py-3 text-sm font-semibold text-white transition hover:bg-ftmk-yellow hover:text-ftmk-black"
                    >

                        <?= e($signInLabel) ?>

                        <i
                            data-lucide="arrow-up-right"
                            class="h-4 w-4"
                            aria-hidden="true"
                        ></i>

                    </a>

                <?php endif; ?>

            </div>

        </div>

    </div>

</header>

<script>

    document.addEventListener(
        "DOMContentLoaded",
        () => {

            // ==================================
            // ACCOUNT DROPDOWN
            // ==================================

            const accountDropdown =
                document.getElementById(
                    "navbar-account-dropdown"
                );

            // Close dropdown when clicking outside.

            document.addEventListener(
                "click",
                event => {

                    if (
                        accountDropdown
                        && !accountDropdown.contains(
                            event.target
                        )
                    ) {

                        accountDropdown.open = false;
                    }
                }
            );

            // Close dropdown with Escape.

            document.addEventListener(
                "keydown",
                event => {

                    if (
                        event.key === "Escape"
                        && accountDropdown?.open
                    ) {

                        accountDropdown.open = false;

                        accountDropdown
                            .querySelector("summary")
                            ?.focus();
                    }
                }
            );

            // Close desktop dropdown when
            // switching to mobile layout.

            window.matchMedia(
                "(min-width: 768px)"
            ).addEventListener(
                "change",
                event => {

                    if (
                        !event.matches
                        && accountDropdown
                    ) {

                        accountDropdown.open = false;
                    }
                }
            );

            // ==================================
            // STUDENT LOGOUT CONFIRMATION
            // ==================================

            document.querySelectorAll(
                "[data-student-logout]"
            ).forEach(form => {

                form.addEventListener(
                    "submit",
                    event => {

                        if (
                            !window.confirm(
                                form.dataset.confirm
                            )
                        ) {

                            event.preventDefault();
                        }
                    }
                );
            });

            // ==================================
            // LIVE USERNAME SYNCHRONISATION
            // ==================================

            const profileUsername =
                document.querySelector(
                    ".sp-page [data-profile-username]"
                );

            if (profileUsername) {

                const syncNavbarUsername = () => {

                    const username =
                        profileUsername.textContent
                            .trim()
                            .replace(/^@/, "");

                    if (!username) return;

                    document.querySelectorAll(
                        "[data-navbar-username]"
                    ).forEach(element => {

                        element.textContent = username;
                    });
                };

                const usernameObserver =
                    new MutationObserver(
                        syncNavbarUsername
                    );

                usernameObserver.observe(
                    profileUsername,
                    {
                        childList: true,
                        characterData: true,
                        subtree: true
                    }
                );

                syncNavbarUsername();
            }

        }
    );

</script>
