<?php

require_once __DIR__ . '/../includes/student-auth.php';
require_once __DIR__ . '/../services/StudentProfileService.php';

$student = studentCurrentUser();

$service = new StudentProfileService($pdo);

$courses = require __DIR__ . '/../config/courses.php';

$isMalay = $language === 'ms';

// ==========================================
// PROFILE TRANSLATIONS
// ==========================================

$profileTranslations = [

    'page_title' => [
        'My Profile',
        'Profil Saya'
    ],

    'account' => [
        'My Account',
        'Akaun Saya'
    ],

    'identity' => [
        'Your Campus Identity',
        'Identiti Kampus Anda'
    ],

    'hero_title' => [
        'Make it yours.',
        'Jadikan milik anda.'
    ],

    'hero_description' => [
        'One campus. One identity. Your experience.',
        'Satu kampus. Satu identiti. Pengalaman anda.'
    ],

    'active_student' => [
        'Active student',
        'Pelajar aktif'
    ],

    'student_identity' => [
        'Student Identity',
        'Identiti Pelajar'
    ],

    'overview' => [
        'Overview',
        'Gambaran Keseluruhan'
    ],

    'personal_information' => [
        'Personal information',
        'Maklumat peribadi'
    ],

    'personal_description' => [
        'Manage how your identity appears across ' . APP_NAME . '.',
        'Urus cara identiti anda dipaparkan dalam ' . APP_NAME . '.'
    ],

    'academic_information' => [
        'Academic information',
        'Maklumat akademik'
    ],

    'academic_description' => [
        'Your official student information.',
        'Maklumat rasmi pelajar anda.'
    ],

    'security' => [
        'Account security',
        'Keselamatan akaun'
    ],

    'security_description' => [
        'Keep your account protected with a strong password.',
        'Lindungi akaun anda dengan kata laluan yang kukuh.'
    ],

    'preferences' => [
        'Preferences',
        'Keutamaan'
    ],

    'preferences_description' => [
        'Personalise your ' . APP_NAME . ' experience.',
        'Peribadikan pengalaman ' . APP_NAME . ' anda.'
    ],

    'profile_picture' => [
        'Profile picture',
        'Gambar profil'
    ],

    'picture_description' => [
        'JPG, PNG or WEBP. Maximum 2 MB.',
        'JPG, PNG atau WEBP. Maksimum 2 MB.'
    ],

    'choose_picture' => [
        'Choose picture',
        'Pilih gambar'
    ],

    'upload_picture' => [
        'Upload picture',
        'Muat naik gambar'
    ],

    'remove_picture' => [
        'Remove picture',
        'Buang gambar'
    ],

    'remove_confirmation' => [
        'Remove your current profile picture?',
        'Buang gambar profil semasa anda?'
    ],

    'fullname' => [
        'Full name',
        'Nama penuh'
    ],

    'username' => [
        'Username',
        'Nama pengguna'
    ],

    'matric_number' => [
        'Matric number',
        'Nombor matrik'
    ],

    'student_email' => [
        'Student email',
        'E-mel pelajar'
    ],

    'programme' => [
        'Programme',
        'Program pengajian'
    ],

    'faculty' => [
        'Faculty',
        'Fakulti'
    ],

    'faculty_name' => [
        'Faculty of Information and Communication Technology',
        'Fakulti Teknologi Maklumat dan Komunikasi'
    ],

    'university' => [
        'University',
        'Universiti'
    ],

    'readonly_notice' => [
        'Contact an administrator to update your academic information.',
        'Hubungi pentadbir untuk mengemas kini maklumat akademik anda.'
    ],

    'save_changes' => [
        'Save changes',
        'Simpan perubahan'
    ],

    'discard_changes' => [
        'Discard changes',
        'Buang perubahan'
    ],

    'cancel' => [
        'Cancel',
        'Batal'
    ],

    'current_password' => [
        'Current password',
        'Kata laluan semasa'
    ],

    'new_password' => [
        'New password',
        'Kata laluan baharu'
    ],

    'confirm_password' => [
        'Confirm new password',
        'Sahkan kata laluan baharu'
    ],

    'password_requirement' => [
        'Use a password between 12 and 72 bytes.',
        'Gunakan kata laluan antara 12 hingga 72 bait.'
    ],

    'change_password' => [
        'Change password',
        'Tukar kata laluan'
    ],

    'session_notice' => [
        'Changing your password will sign you out of other sessions.',
        'Menukar kata laluan akan menamatkan sesi anda yang lain.'
    ],

    'show_password' => [
        'Show password',
        'Papar kata laluan'
    ],

    'hide_password' => [
        'Hide password',
        'Sembunyikan kata laluan'
    ],

    'language' => [
        'Language',
        'Bahasa'
    ],

    'appearance' => [
        'Appearance',
        'Penampilan'
    ],

    'light_mode' => [
        'Light mode',
        'Mod cerah'
    ],

    'dark_mode' => [
        'Dark mode',
        'Mod gelap'
    ],

    'preference_notice' => [
        'Appearance preferences are saved on this browser.',
        'Keutamaan penampilan disimpan dalam pelayar ini.'
    ],


    'search_records' => [
        'Search records',
        'Rekod carian'
    ],

    'search_records_description' => [
        'A personal record of the facilities and places you have searched for.',
        'Rekod peribadi fasiliti dan lokasi yang pernah anda cari.'
    ],

    'search_records_empty' => [
        'No search records yet.',
        'Belum ada rekod carian.'
    ],

    'search_records_empty_hint' => [
        'Your searches will appear here when you explore FTMK Wayfinder.',
        'Carian anda akan dipaparkan di sini apabila anda meneroka FTMK Wayfinder.'
    ],

    'search_records_keyword' => [
        'Search keyword',
        'Kata kunci carian'
    ],

    'search_records_source' => [
        'Search location',
        'Lokasi carian'
    ],

    'all_sources' => [
        'All locations',
        'Semua lokasi'
    ],

    'source_homepage' => [
        'Homepage',
        'Laman utama'
    ],

    'source_facilities' => [
        'Facilities',
        'Direktori fasiliti'
    ],

    'source_campus_map' => [
        'Campus map',
        'Peta kampus'
    ],

    'search_records_filter' => [
        'Filter',
        'Tapis'
    ],

    'search_records_clear' => [
        'Reset',
        'Set semula'
    ],

    'search_records_loading' => [
        'Loading your search records...',
        'Memuatkan rekod carian anda...'
    ],

    'search_records_error' => [
        'Unable to load search records. Please try again.',
        'Rekod carian tidak dapat dimuatkan. Sila cuba lagi.'
    ],

    'search_records_total' => [
        'search records',
        'rekod carian'
    ],

    'search_records_previous' => [
        'Previous',
        'Sebelumnya'
    ],

    'search_records_next' => [
        'Next',
        'Seterusnya'
    ],

    'search_records_type_keyword' => [
        'Keyword',
        'Kata kunci'
    ],

    'search_records_type_filter' => [
        'Filter',
        'Penapis'
    ],

    'search_records_type_selection' => [
        'Selection',
        'Pilihan'
    ],

    'account_information' => [
        'Account information',
        'Maklumat akaun'
    ],

    'member_since' => [
        'Member since',
        'Ahli sejak'
    ],

    'last_login' => [
        'Last sign in',
        'Log masuk terakhir'
    ],

    'account_status' => [
        'Account status',
        'Status akaun'
    ],

    'active' => [
        'Active',
        'Aktif'
    ],

    'not_recorded' => [
        'Not recorded',
        'Tiada rekod'
    ],

    'information_updated' => [
        'Your personal information has been updated.',
        'Maklumat peribadi anda telah dikemas kini.'
    ],

    'password_updated' => [
        'Your password has been changed successfully.',
        'Kata laluan anda berjaya ditukar.'
    ],

    'picture_updated' => [
        'Your profile picture has been updated.',
        'Gambar profil anda telah dikemas kini.'
    ],

    'picture_removed' => [
        'Your profile picture has been removed.',
        'Gambar profil anda telah dibuang.'
    ],

    'invalid_fullname' => [
        'Please enter a valid full name.',
        'Sila masukkan nama penuh yang sah.'
    ],

    'invalid_username' => [
        'Username must contain 3–100 letters, numbers, dots, underscores or hyphens.',
        'Nama pengguna mesti mengandungi 3–100 huruf, nombor, titik, garis bawah atau sempang.'
    ],

    'username_exists' => [
        'This username is already in use.',
        'Nama pengguna ini telah digunakan.'
    ],

    'no_changes' => [
        'No changes were detected.',
        'Tiada perubahan dikesan.'
    ],

    'invalid_current_password' => [
        'Please enter a valid current password.',
        'Sila masukkan kata laluan semasa yang sah.'
    ],

    'invalid_new_password' => [
        'Your new password must contain between 12 and 72 bytes.',
        'Kata laluan baharu mesti mengandungi antara 12 hingga 72 bait.'
    ],

    'incorrect_password' => [
        'Your current password is incorrect.',
        'Kata laluan semasa anda tidak tepat.'
    ],

    'password_mismatch' => [
        'The new passwords do not match.',
        'Kata laluan baharu tidak sepadan.'
    ],

    'same_password' => [
        'Choose a password different from your current password.',
        'Pilih kata laluan yang berbeza daripada kata laluan semasa.'
    ],

    'too_many_attempts' => [
        'Too many password attempts. Please try again in 15 minutes.',
        'Terlalu banyak percubaan kata laluan. Sila cuba lagi dalam 15 minit.'
    ],

    'upload_failed' => [
        'The image could not be uploaded.',
        'Gambar tidak dapat dimuat naik.'
    ],

    'invalid_upload' => [
        'Invalid file upload.',
        'Muat naik fail tidak sah.'
    ],

    'image_too_large' => [
        'Your image must not exceed 2 MB.',
        'Saiz gambar tidak boleh melebihi 2 MB.'
    ],

    'invalid_image_type' => [
        'Only JPG, PNG and WEBP images are supported.',
        'Hanya gambar JPG, PNG dan WEBP disokong.'
    ],

    'invalid_image' => [
        'The selected image is invalid.',
        'Gambar yang dipilih tidak sah.'
    ],

    'invalid_image_dimensions' => [
        'Image dimensions must not exceed 4096 × 4096 pixels.',
        'Dimensi gambar tidak boleh melebihi 4096 × 4096 piksel.'
    ],

    'image_processing_unavailable' => [
        'Image processing is currently unavailable.',
        'Pemprosesan gambar tidak tersedia buat masa ini.'
    ],

    'image_processing_failed' => [
        'The image could not be processed.',
        'Gambar tidak dapat diproses.'
    ],

    'no_profile_picture' => [
        'There is no profile picture to remove.',
        'Tiada gambar profil untuk dibuang.'
    ],

    'account_unavailable' => [
        'Your account is currently unavailable.',
        'Akaun anda tidak tersedia buat masa ini.'
    ],

    'csrf_error' => [
        'Your request has expired. Please refresh the page.',
        'Permintaan anda telah tamat tempoh. Sila muat semula halaman.'
    ],

    'invalid_operation' => [
        'Invalid operation.',
        'Operasi tidak sah.'
    ],

    'server_error' => [
        'Something went wrong. Please try again.',
        'Sesuatu telah berlaku. Sila cuba lagi.'
    ],

    'saving' => [
        'Saving...',
        'Menyimpan...'
    ],

    'uploading' => [
        'Uploading...',
        'Memuat naik...'
    ],

    'unsaved_changes' => [
        'You have unsaved changes.',
        'Anda mempunyai perubahan yang belum disimpan.'
    ]
];

// ==========================================
// TRANSLATION HELPER
// ==========================================

function sp(string $key): string
{
    global $profileTranslations, $isMalay;

    return $profileTranslations[$key][$isMalay ? 1 : 0]
        ?? $key;
}

// ==========================================
// JSON RESPONSE
// ==========================================

function studentProfileJson(
    array $data,
    int $status = 200
): void {

    http_response_code($status);

    header(
        'Content-Type: application/json; charset=UTF-8'
    );

    header('Cache-Control: no-store');

    echo json_encode(
        $data,
        JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

// ==========================================
// DATE FORMATTER
// ==========================================

function studentProfileDate(?string $date): string
{
    if (!$date) {
        return sp('not_recorded');
    }

    $timestamp = strtotime($date);

    if ($timestamp === false) {
        return sp('not_recorded');
    }

    return date('d/m/Y, h:i A', $timestamp);
}

// ==========================================
// PROFILE RESPONSE DATA
// ==========================================

function studentProfilePayload(array $student): array
{
    $imageUrl = studentProfileImageUrl($student);

    if ($imageUrl !== null) {

        $imageUrl .= '?v=' . rawurlencode(
            bin2hex(random_bytes(8))
        );
    }

    return [

        'fullname' => $student['fullname'],

        'username' => $student['username'],

        'initials' => studentInitials(
            $student['fullname']
        ),

        'image_url' => $imageUrl,

        'has_profile_image' =>
            $student['has_profile_image'],

        'csrf_token' => authCsrfToken()
    ];
}

// ==========================================
// HANDLE AJAX PROFILE REQUESTS
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !authVerifyCsrf(
            $_POST['csrf_token'] ?? null
        )
    ) {

        studentProfileJson([
            'success' => false,
            'message' => sp('csrf_error')
        ], 403);
    }

    $operation = $_POST['operation'] ?? '';

    if (!is_string($operation)) {

        studentProfileJson([
            'success' => false,
            'message' => sp('invalid_operation')
        ], 400);
    }

    $userId = (int) $student['user_id'];

    $passwordAttemptKey =
        'student_password_attempts_' . $userId;

    try {

        switch ($operation) {

            // ==================================
            // UPDATE PERSONAL INFORMATION
            // ==================================

            case 'update_information':

                $service->updateInformation(
                    $userId,
                    $_POST
                );

                $message = sp(
                    'information_updated'
                );

                break;

            // ==================================
            // CHANGE PASSWORD
            // ==================================

            case 'change_password':

                $attempts = $_SESSION[
                    $passwordAttemptKey
                ] ?? [
                    'count' => 0,
                    'started_at' => time(),
                    'locked_until' => 0
                ];

                if (
                    (int) $attempts['locked_until']
                    > time()
                ) {

                    $retryAfter =
                        (int) $attempts['locked_until']
                        - time();

                    header(
                        'Retry-After: ' . $retryAfter
                    );

                    studentProfileJson([
                        'success' => false,
                        'message' => sp(
                            'too_many_attempts'
                        ),
                        'retry_after' => $retryAfter
                    ], 429);
                }

                if (
                    time() - (int) $attempts['started_at']
                    >= 900
                ) {

                    $attempts = [
                        'count' => 0,
                        'started_at' => time(),
                        'locked_until' => 0
                    ];
                }

                try {

                    $newSessionVersion =
                        $service->changePassword(
                            $userId,
                            $_POST
                        );

                } catch (DomainException $exception) {

                    if (
                        $exception->getMessage()
                        === 'incorrect_password'
                    ) {

                        $attempts['count']++;

                        if ($attempts['count'] >= 5) {

                            $attempts['locked_until'] =
                                time() + 900;
                        }

                        $_SESSION[$passwordAttemptKey] =
                            $attempts;

                        if (
                            $attempts['locked_until']
                            > time()
                        ) {

                            header('Retry-After: 900');

                            studentProfileJson([
                                'success' => false,
                                'message' => sp(
                                    'too_many_attempts'
                                ),
                                'retry_after' => 900
                            ], 429);
                        }
                    }

                    throw $exception;
                }

                unset(
                    $_SESSION[$passwordAttemptKey]
                );

                // Preserve current authenticated session.

                $_SESSION['auth']['session_version'] =
                    $newSessionVersion;

                session_regenerate_id(true);

                // Rotate CSRF token after password change.

                unset(
                    $_SESSION['auth_csrf_token'],
                    $_SESSION['admin_csrf_token']
                );

                $message = sp('password_updated');

                break;

            // ==================================
            // UPLOAD PROFILE PICTURE
            // ==================================

            case 'upload_picture':

                $file = $_FILES['profile_picture']
                    ?? [];

                if (!is_array($file)) {

                    throw new DomainException(
                        'invalid_upload'
                    );
                }

                $service->uploadPicture(
                    $userId,
                    $file
                );

                $message = sp('picture_updated');

                break;

            // ==================================
            // REMOVE PROFILE PICTURE
            // ==================================

            case 'remove_picture':

                $service->removePicture(
                    $userId
                );

                $message = sp('picture_removed');

                break;

            default:

                studentProfileJson([
                    'success' => false,
                    'message' => sp(
                        'invalid_operation'
                    )
                ], 400);
        }

        $updatedStudent = studentCurrentUser();

        studentProfileJson([
            'success' => true,
            'message' => $message,
            'profile' => studentProfilePayload(
                $updatedStudent
            )
        ]);

    } catch (DomainException $exception) {

        $errorKey = $exception->getMessage();

        if (
            !array_key_exists(
                $errorKey,
                $profileTranslations
            )
        ) {

            $errorKey = 'server_error';
        }

        studentProfileJson([
            'success' => false,
            'message' => sp($errorKey)
        ], 422);

    } catch (Throwable $exception) {

        error_log(
            'FCNFLS student profile error: '
            . $exception->getMessage()
        );

        studentProfileJson([
            'success' => false,
            'message' => sp('server_error')
        ], 500);
    }
}

// ==========================================
// PAGE DATA
// ==========================================

$page = APP_NAME . ' | ' . sp('page_title');

$csrfToken = authCsrfToken();

$profileImage = studentProfileImageUrl(
    $student
);

$initials = studentInitials(
    $student['fullname']
);

$programme = $courses[$student['course']]
    ?? $student['course'];

$profileConfig = [

    'saving' => sp('saving'),

    'uploading' => sp('uploading'),

    'serverError' => sp('server_error'),

    'showPassword' => sp('show_password'),

    'hidePassword' => sp('hide_password'),

    'passwordMismatch' => sp(
        'password_mismatch'
    ),

    'invalidNewPassword' => sp(
        'invalid_new_password'
    ),

    'imageTooLarge' => sp(
        'image_too_large'
    ),

    'invalidImageType' => sp(
        'invalid_image_type'
    ),

    'removeConfirmation' => sp(
        'remove_confirmation'
    ),

    'unsavedChanges' => sp(
        'unsaved_changes'
    ),

    'loginUrl' =>
        $baseUrl . 'pages/login.php',

    'profile' => studentProfilePayload(
        $student
    )
];

?>

<!DOCTYPE html>
<html lang="<?= e($language) ?>">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="robots"
          content="noindex, nofollow">

    <title><?= e($page) ?></title>

    <!-- FCNFLS Favicon -->

    <link rel="icon"
          type="image/png"
          href="<?= e($baseUrl) ?>assets/images/branding/favicon.png">

    <!-- Inter Font -->

    <link rel="preconnect"
          href="https://fonts.googleapis.com">

    <link rel="preconnect"
          href="https://fonts.gstatic.com"
          crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
          rel="stylesheet">

    <!-- Main Theme -->

    <script src="<?= e($baseUrl) ?>assets/js/app.js"></script>

    <!-- Main Stylesheet -->

    <link rel="stylesheet"
          href="<?= e($baseUrl) ?>assets/css/app.css">

    <!-- Student Profile Stylesheet -->

    <link rel="stylesheet"
          href="<?= e($baseUrl) ?>assets/css/student-profile.css">

    <link rel="stylesheet"
          href="<?= e($baseUrl) ?>assets/css/student-search-records.css">

    <!-- Lucide Icons -->

    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"
            defer></script>

    <!-- Student Profile JavaScript -->

    <script src="<?= e($baseUrl) ?>assets/js/student-profile.js"
            defer></script>

    <!-- Student Search Records -->

    <script src="<?= e($baseUrl) ?>assets/js/student-search-records.js"
            defer></script>

</head>

<body class="font-sans antialiased">

    <!-- SHARED NAVBAR -->

    <?php require __DIR__ . '/../includes/navbar.php'; ?>

    <main class="sp-page" id="student-profile">

        <div class="sp-container">

            <!-- ==================================
                 BREADCRUMB
                 ================================== -->

            <nav class="sp-breadcrumb"
                 aria-label="Breadcrumb">

                <a href="<?= e($baseUrl) ?>index.php">

                    <i data-lucide="house"></i>

                    <?= e(t('home')) ?>

                </a>

                <i data-lucide="chevron-right"></i>

                <span>

                    <?= e(sp('account')) ?>

                </span>

                <i data-lucide="chevron-right"></i>

                <span aria-current="page">

                    <?= e(sp('page_title')) ?>

                </span>

            </nav>

            <!-- ==================================
                 PAGE INTRODUCTION
                 ================================== -->

            <section class="sp-intro">

                <div class="sp-eyebrow">

                    <span class="sp-live-dot"></span>

                    <?= e(sp('identity')) ?>

                </div>

                <h1>

                    <?= e(sp('hero_title')) ?>

                </h1>

                <p>

                    <?= e(sp('hero_description')) ?>

                </p>

            </section>

            <!-- ==================================
                 STUDENT IDENTITY CARD
                 ================================== -->

            <section class="sp-identity-card"
                     id="profile-overview">

                <!-- Animated Cover -->

                <div class="sp-cover"
                     aria-hidden="true">

                    <div class="sp-cover-grid"></div>

                    <div class="sp-cover-glow"></div>

                    <div class="sp-cover-label">

                        <i data-lucide="map-pinned"></i>

                        <span><?= e(APP_NAME) ?></span>

                        <span class="sp-cover-divider"></span>

                        <span>

                            <?= e(sp('student_identity')) ?>

                        </span>

                    </div>

                    <svg class="sp-cover-route"
                         viewBox="0 0 1200 260"
                         preserveAspectRatio="xMidYMid slice">

                        <path
                            class="sp-route-background"
                            d="M-50 190 H170 V65 H390 V190 H650 V85 H890 V190 H1250"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                        />

                        <path
                            class="sp-route-animated"
                            d="M-50 190 H170 V65 H390 V190 H650 V85 H890 V190 H1250"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="3"
                            stroke-linecap="round"
                        />

                        <g class="sp-route-nodes">

                            <circle cx="170" cy="190" r="6"/>

                            <circle cx="170" cy="65" r="6"/>

                            <circle cx="390" cy="65" r="6"/>

                            <circle cx="390" cy="190" r="6"/>

                            <circle cx="650" cy="190" r="6"/>

                            <circle cx="650" cy="85" r="6"/>

                            <circle cx="890" cy="85" r="6"/>

                        </g>

                    </svg>

                    <div class="sp-radar">

                        <div class="sp-radar-ring"></div>

                        <div class="sp-radar-ring"></div>

                        <div class="sp-radar-ring"></div>

                        <div class="sp-radar-sweep"></div>

                        <i data-lucide="navigation"></i>

                    </div>

                    <div class="sp-cover-location">

                        <i data-lucide="map-pin"></i>

                        FTMK · UTeM

                    </div>

                </div>

                <!-- Student Identity Content -->

                <div class="sp-identity-body">

                    <div class="sp-identity-main">

                        <div class="sp-avatar-wrapper">

                            <div class="sp-avatar"
                                 data-profile-avatar>

                                <span data-profile-initials
                                      <?= $profileImage ? 'hidden' : '' ?>>

                                    <?= e($initials) ?>

                                </span>

                                <img
                                    data-profile-image

                                    <?php if ($profileImage): ?>

                                        src="<?= e($profileImage) ?>"

                                    <?php else: ?>

                                        hidden

                                    <?php endif; ?>

                                    alt="<?= e(sp('profile_picture')) ?>"
                                >

                            </div>

                            <a href="#profile-picture"
                               class="sp-avatar-edit"
                               aria-label="<?= e(sp('profile_picture')) ?>">

                                <i data-lucide="camera"></i>

                            </a>

                        </div>

                        <div class="sp-identity-details">

                            <div class="sp-identity-name-row">

                                <h2 data-profile-fullname>

                                    <?= e($student['fullname']) ?>

                                </h2>

                                <i data-lucide="badge-check"
                                   class="sp-identity-badge"
                                   aria-hidden="true"></i>

                            </div>

                            <p data-profile-username>

                                @<?= e($student['username']) ?>

                            </p>

                            <div class="sp-identity-tags">

                                <span class="sp-status-tag">

                                    <span></span>

                                    <?= e(sp('active_student')) ?>

                                </span>

                                <span class="sp-course-tag">

                                    <i data-lucide="graduation-cap"></i>

                                    <?= e($student['course']) ?>

                                </span>

                            </div>

                        </div>

                    </div>

                    <div class="sp-identity-meta">

                        <div class="sp-meta-item">

                            <span>

                                <?= e(sp('matric_number')) ?>

                            </span>

                            <strong>

                                <?= e($student['matrix_no']) ?>

                            </strong>

                        </div>

                        <div class="sp-meta-item">

                            <span>

                                <?= e(sp('faculty')) ?>

                            </span>

                            <strong>FTMK</strong>

                        </div>

                        <div class="sp-meta-item">

                            <span>

                                <?= e(sp('university')) ?>

                            </span>

                            <strong>UTeM</strong>

                        </div>

                    </div>

                </div>

            </section>

            <!-- ==================================
                 PROFILE WORKSPACE
                 ================================== -->

            <div class="sp-workspace">

                <!-- SIDEBAR -->

                <aside class="sp-sidebar">

                    <div class="sp-sidebar-inner">

                        <div class="sp-sidebar-title">

                            <?= e(sp('account')) ?>

                        </div>

                        <nav class="sp-section-nav"
                             aria-label="<?= e(sp('account')) ?>">

                            <a href="#profile-overview"
                               class="sp-nav-link is-active"
                               data-profile-nav>

                                <i data-lucide="layout-dashboard"></i>

                                <span>

                                    <?= e(sp('overview')) ?>

                                </span>

                                <i data-lucide="chevron-right"
                                   class="sp-nav-arrow"></i>

                            </a>

                            <a href="#personal-information"
                               class="sp-nav-link"
                               data-profile-nav>

                                <i data-lucide="user-round"></i>

                                <span>

                                    <?= e(sp('personal_information')) ?>

                                </span>

                                <i data-lucide="chevron-right"
                                   class="sp-nav-arrow"></i>

                            </a>

                            <a href="#profile-picture"
                               class="sp-nav-link"
                               data-profile-nav>

                                <i data-lucide="image"></i>

                                <span>

                                    <?= e(sp('profile_picture')) ?>

                                </span>

                                <i data-lucide="chevron-right"
                                   class="sp-nav-arrow"></i>

                            </a>

                            <a href="#academic-information"
                               class="sp-nav-link"
                               data-profile-nav>

                                <i data-lucide="graduation-cap"></i>

                                <span>

                                    <?= e(sp('academic_information')) ?>

                                </span>

                                <i data-lucide="chevron-right"
                                   class="sp-nav-arrow"></i>

                            </a>

                            <a href="#search-records"
                               class="sp-nav-link"
                               data-profile-nav>

                                <i data-lucide="history"></i>

                                <span>

                                    <?= e(sp('search_records')) ?>

                                </span>

                                <i data-lucide="chevron-right"
                                   class="sp-nav-arrow"></i>

                            </a>

                            <a href="#account-security"
                               class="sp-nav-link"
                               data-profile-nav>

                                <i data-lucide="shield-check"></i>

                                <span>

                                    <?= e(sp('security')) ?>

                                </span>

                                <i data-lucide="chevron-right"
                                   class="sp-nav-arrow"></i>

                            </a>

                            <a href="#profile-preferences"
                               class="sp-nav-link"
                               data-profile-nav>

                                <i data-lucide="settings-2"></i>

                                <span>

                                    <?= e(sp('preferences')) ?>

                                </span>

                                <i data-lucide="chevron-right"
                                   class="sp-nav-arrow"></i>

                            </a>

                        </nav>

                        <!-- Account Summary -->

                        <div class="sp-account-summary">

                            <div class="sp-summary-icon">

                                <i data-lucide="fingerprint"></i>

                            </div>

                            <h3>

                                <?= e(sp('account_information')) ?>

                            </h3>

                            <dl>

                                <div>

                                    <dt>

                                        <?= e(sp('member_since')) ?>

                                    </dt>

                                    <dd>

                                        <?= e(studentProfileDate(
                                            $student['created_at']
                                        )) ?>

                                    </dd>

                                </div>

                                <div>

                                    <dt>

                                        <?= e(sp('last_login')) ?>

                                    </dt>

                                    <dd>

                                        <?= e(studentProfileDate(
                                            $student['last_login_at']
                                        )) ?>

                                    </dd>

                                </div>

                                <div>

                                    <dt>

                                        <?= e(sp('account_status')) ?>

                                    </dt>

                                    <dd class="sp-active-text">

                                        <?= e(sp('active')) ?>

                                    </dd>

                                </div>

                            </dl>

                        </div>

                    </div>

                </aside>

                <!-- MAIN PROFILE CONTENT -->

                <div class="sp-content">

                    <!-- ==========================
                         PERSONAL INFORMATION
                         ========================== -->

                    <section class="sp-panel"
                             id="personal-information">

                        <div class="sp-panel-heading">

                            <div class="sp-panel-icon">

                                <i data-lucide="user-round"></i>

                            </div>

                            <div>

                                <h2>

                                    <?= e(sp('personal_information')) ?>

                                </h2>

                                <p>

                                    <?= e(sp('personal_description')) ?>

                                </p>

                            </div>

                            <span class="sp-panel-number">

                                01

                            </span>

                        </div>

                        <form method="POST"
                              id="sp-information-form"
                              class="sp-form">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= e($csrfToken) ?>">

                            <input type="hidden"
                                   name="operation"
                                   value="update_information">

                            <div class="sp-fields">

                                <div class="sp-field">

                                    <label for="sp-fullname">

                                        <?= e(sp('fullname')) ?>

                                    </label>

                                    <div class="sp-input-wrapper">

                                        <i data-lucide="user-round"></i>

                                        <input
                                            type="text"
                                            id="sp-fullname"
                                            name="fullname"
                                            value="<?= e($student['fullname']) ?>"
                                            maxlength="150"
                                            autocomplete="name"
                                            required
                                        >

                                    </div>

                                </div>

                                <div class="sp-field">

                                    <label for="sp-username">

                                        <?= e(sp('username')) ?>

                                    </label>

                                    <div class="sp-input-wrapper">

                                        <i data-lucide="at-sign"></i>

                                        <input
                                            type="text"
                                            id="sp-username"
                                            name="username"
                                            value="<?= e($student['username']) ?>"
                                            minlength="3"
                                            maxlength="100"
                                            pattern="[a-zA-Z0-9._\-]{3,100}"
                                            autocomplete="username"
                                            required
                                        >

                                    </div>

                                </div>

                            </div>

                            <div class="sp-form-actions">

                                <button type="button"
                                        class="sp-button sp-button-secondary"
                                        id="sp-discard-information"
                                        disabled>

                                    <?= e(sp('discard_changes')) ?>

                                </button>

                                <button type="submit"
                                        class="sp-button sp-button-primary"
                                        id="sp-save-information"
                                        disabled>

                                    <i data-lucide="check"></i>

                                    <span>

                                        <?= e(sp('save_changes')) ?>

                                    </span>

                                </button>

                            </div>

                        </form>

                    </section>

                    <!-- ==========================
                         PROFILE PICTURE
                         ========================== -->

                    <section class="sp-panel"
                             id="profile-picture">

                        <div class="sp-panel-heading">

                            <div class="sp-panel-icon">

                                <i data-lucide="image"></i>

                            </div>

                            <div>

                                <h2>

                                    <?= e(sp('profile_picture')) ?>

                                </h2>

                                <p>

                                    <?= e(sp('picture_description')) ?>

                                </p>

                            </div>

                            <span class="sp-panel-number">

                                02

                            </span>

                        </div>

                        <form method="POST"
                              enctype="multipart/form-data"
                              id="sp-picture-form"
                              class="sp-form">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= e($csrfToken) ?>">

                            <input type="hidden"
                                   name="operation"
                                   value="upload_picture">

                            <div class="sp-picture-editor">

                                <div class="sp-picture-preview"
                                     data-profile-avatar>

                                    <span data-profile-initials
                                          <?= $profileImage ? 'hidden' : '' ?>>

                                        <?= e($initials) ?>

                                    </span>

                                    <img
                                        id="sp-picture-preview"
                                        data-profile-image

                                        <?php if ($profileImage): ?>

                                            src="<?= e($profileImage) ?>"

                                        <?php else: ?>

                                            hidden

                                        <?php endif; ?>

                                        alt="<?= e(sp('profile_picture')) ?>"
                                    >

                                </div>

                                <div class="sp-picture-controls">

                                    <input
                                        type="file"
                                        id="sp-picture-input"
                                        name="profile_picture"
                                        accept="image/jpeg,image/png,image/webp"
                                        hidden
                                    >

                                    <button
                                        type="button"
                                        class="sp-button sp-button-secondary"
                                        id="sp-choose-picture">

                                        <i data-lucide="upload"></i>

                                        <?= e(sp('choose_picture')) ?>

                                    </button>

                                    <p id="sp-picture-filename"
                                       class="sp-picture-filename"
                                       aria-live="polite">

                                        <?= e(sp('picture_description')) ?>

                                    </p>

                                </div>

                            </div>

                            <div class="sp-form-actions">

                                <button
                                    type="button"
                                    id="sp-cancel-picture"
                                    class="sp-button sp-button-secondary"
                                    hidden>

                                    <?= e(sp('cancel')) ?>

                                </button>

                                <button
                                    type="submit"
                                    id="sp-upload-picture"
                                    class="sp-button sp-button-primary"
                                    disabled>

                                    <i data-lucide="upload-cloud"></i>

                                    <span>

                                        <?= e(sp('upload_picture')) ?>

                                    </span>

                                </button>

                            </div>

                        </form>

                        <!-- Remove Picture Form -->

                        <form method="POST"
                              id="sp-remove-picture-form"
                              <?= $profileImage ? '' : 'hidden' ?>>

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= e($csrfToken) ?>">

                            <input type="hidden"
                                   name="operation"
                                   value="remove_picture">

                            <button type="submit"
                                    class="sp-button sp-button-danger">

                                <i data-lucide="trash-2"></i>

                                <?= e(sp('remove_picture')) ?>

                            </button>

                        </form>

                    </section>

                    <!-- ==========================
                         ACADEMIC INFORMATION
                         ========================== -->

                    <section class="sp-panel"
                             id="academic-information">

                        <div class="sp-panel-heading">

                            <div class="sp-panel-icon">

                                <i data-lucide="graduation-cap"></i>

                            </div>

                            <div>

                                <h2>

                                    <?= e(sp('academic_information')) ?>

                                </h2>

                                <p>

                                    <?= e(sp('academic_description')) ?>

                                </p>

                            </div>

                            <span class="sp-panel-number">

                                03

                            </span>

                        </div>

                        <div class="sp-academic-grid">

                            <div class="sp-academic-item">

                                <i data-lucide="contact"></i>

                                <div>

                                    <span>

                                        <?= e(sp('matric_number')) ?>

                                    </span>

                                    <strong>

                                        <?= e($student['matrix_no']) ?>

                                    </strong>

                                </div>

                                <i data-lucide="lock"
                                   class="sp-readonly-icon"></i>

                            </div>

                            <div class="sp-academic-item">

                                <i data-lucide="mail"></i>

                                <div>

                                    <span>

                                        <?= e(sp('student_email')) ?>

                                    </span>

                                    <strong>

                                        <?= e($student['email']) ?>

                                    </strong>

                                </div>

                                <i data-lucide="lock"
                                   class="sp-readonly-icon"></i>

                            </div>

                            <div class="sp-academic-item sp-academic-wide">

                                <i data-lucide="book-open"></i>

                                <div>

                                    <span>

                                        <?= e(sp('programme')) ?>

                                    </span>

                                    <strong>

                                        <?= e($programme) ?>

                                    </strong>

                                </div>

                                <i data-lucide="lock"
                                   class="sp-readonly-icon"></i>

                            </div>

                            <div class="sp-academic-item sp-academic-wide">

                                <i data-lucide="building-2"></i>

                                <div>

                                    <span>

                                        <?= e(sp('faculty')) ?>

                                    </span>

                                    <strong>

                                        <?= e(sp('faculty_name')) ?>

                                    </strong>

                                </div>

                            </div>

                        </div>

                        <div class="sp-notice">

                            <i data-lucide="info"></i>

                            <p>

                                <?= e(sp('readonly_notice')) ?>

                            </p>

                        </div>

                    </section>

                    <!-- ==========================
                         SEARCH RECORDS
                         ========================== -->

                    <section class="sp-panel"
                             id="search-records"
                             data-search-records
                             data-endpoint="<?= e($baseUrl) ?>api/student-search-records.php">

                        <div class="sp-panel-heading">

                            <div class="sp-panel-icon">

                                <i data-lucide="history"></i>

                            </div>

                            <div>

                                <h2><?= e(sp('search_records')) ?></h2>

                                <p><?= e(sp('search_records_description')) ?></p>

                            </div>

                            <span class="sp-panel-number">04</span>

                        </div>

                        <div class="sp-record-toolbar">

                            <label class="sp-record-search">
                                <i data-lucide="search"></i>
                                <input type="search"
                                       data-record-keyword
                                       maxlength="100"
                                       placeholder="<?= e(sp('search_records_keyword')) ?>"
                                       aria-label="<?= e(sp('search_records_keyword')) ?>">
                            </label>

                            <label class="sp-record-source">
                                <span><?= e(sp('search_records_source')) ?></span>
                                <select data-record-source
                                        aria-label="<?= e(sp('search_records_source')) ?>">
                                    <option value=""><?= e(sp('all_sources')) ?></option>
                                    <option value="homepage"><?= e(sp('source_homepage')) ?></option>
                                    <option value="facilities"><?= e(sp('source_facilities')) ?></option>
                                    <option value="campus_map"><?= e(sp('source_campus_map')) ?></option>
                                </select>
                            </label>

                            <button type="button"
                                    class="sp-button sp-button-secondary"
                                    data-record-filter>
                                <i data-lucide="filter"></i>
                                <span><?= e(sp('search_records_filter')) ?></span>
                            </button>

                            <button type="button"
                                    class="sp-button sp-button-secondary"
                                    data-record-reset>
                                <i data-lucide="rotate-ccw"></i>
                                <span><?= e(sp('search_records_clear')) ?></span>
                            </button>

                        </div>

                        <div class="sp-record-summary"
                             data-record-summary
                             aria-live="polite"></div>

                        <div class="sp-record-state"
                             data-record-state
                             role="status"
                             aria-live="polite">
                            <?= e(sp('search_records_loading')) ?>
                        </div>

                        <div class="sp-record-list"
                             data-record-list></div>

                        <div class="sp-record-pagination"
                             data-record-pagination
                             hidden>

                            <button type="button"
                                    class="sp-button sp-button-secondary"
                                    data-record-previous
                                    disabled>
                                <i data-lucide="chevron-left"></i>
                                <span><?= e(sp('search_records_previous')) ?></span>
                            </button>

                            <span data-record-page></span>

                            <button type="button"
                                    class="sp-button sp-button-secondary"
                                    data-record-next
                                    disabled>
                                <span><?= e(sp('search_records_next')) ?></span>
                                <i data-lucide="chevron-right"></i>
                            </button>

                        </div>

                    </section>

                    <!-- ==========================
                         ACCOUNT SECURITY
                         ========================== -->

                    <section class="sp-panel"
                             id="account-security">

                        <div class="sp-panel-heading">

                            <div class="sp-panel-icon">

                                <i data-lucide="shield-check"></i>

                            </div>

                            <div>

                                <h2>

                                    <?= e(sp('security')) ?>

                                </h2>

                                <p>

                                    <?= e(sp('security_description')) ?>

                                </p>

                            </div>

                            <span class="sp-panel-number">

                                05

                            </span>

                        </div>

                        <form method="POST"
                              id="sp-password-form"
                              class="sp-form">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= e($csrfToken) ?>">

                            <input type="hidden"
                                   name="operation"
                                   value="change_password">

                            <div class="sp-fields">

                                <?php

                                $passwordFields = [

                                    [
                                        'name' => 'current_password',
                                        'label' => 'current_password',
                                        'autocomplete' => 'current-password'
                                    ],

                                    [
                                        'name' => 'new_password',
                                        'label' => 'new_password',
                                        'autocomplete' => 'new-password'
                                    ],

                                    [
                                        'name' => 'confirm_password',
                                        'label' => 'confirm_password',
                                        'autocomplete' => 'new-password'
                                    ]
                                ];

                                foreach ($passwordFields as $field):

                                    $fieldId = 'sp-' . str_replace(
                                        '_',
                                        '-',
                                        $field['name']
                                    );

                                ?>

                                    <div class="sp-field">

                                        <label for="<?= e($fieldId) ?>">

                                            <?= e(sp($field['label'])) ?>

                                        </label>

                                        <div class="sp-input-wrapper">

                                            <i data-lucide="lock-keyhole"></i>

                                            <input
                                                type="password"
                                                id="<?= e($fieldId) ?>"
                                                name="<?= e($field['name']) ?>"
                                                autocomplete="<?= e($field['autocomplete']) ?>"
                                                maxlength="72"

                                                <?php if (
                                                    $field['name']
                                                    !== 'current_password'
                                                ): ?>

                                                    minlength="12"

                                                <?php endif; ?>

                                                required
                                            >

                                            <button
                                                type="button"
                                                class="sp-password-toggle"
                                                data-password-toggle="<?= e($fieldId) ?>"
                                                aria-label="<?= e(sp('show_password')) ?>"
                                                aria-pressed="false">

                                                <i data-lucide="eye"></i>

                                            </button>

                                        </div>

                                        <?php if (
                                            $field['name']
                                            === 'new_password'
                                        ): ?>

                                            <small>

                                                <?= e(sp('password_requirement')) ?>

                                            </small>

                                            <div class="sp-password-meter"
                                                 id="sp-password-meter"
                                                 aria-hidden="true">

                                                <span></span>

                                                <span></span>

                                                <span></span>

                                                <span></span>

                                            </div>

                                        <?php endif; ?>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                            <div class="sp-notice">

                                <i data-lucide="shield-alert"></i>

                                <p>

                                    <?= e(sp('session_notice')) ?>

                                </p>

                            </div>

                            <div class="sp-form-actions">

                                <button
                                    type="submit"
                                    id="sp-change-password"
                                    class="sp-button sp-button-primary">

                                    <i data-lucide="key-round"></i>

                                    <span>

                                        <?= e(sp('change_password')) ?>

                                    </span>

                                </button>

                            </div>

                        </form>

                    </section>

                    <!-- ==========================
                         PREFERENCES
                         ========================== -->

                    <section class="sp-panel"
                             id="profile-preferences">

                        <div class="sp-panel-heading">

                            <div class="sp-panel-icon">

                                <i data-lucide="settings-2"></i>

                            </div>

                            <div>

                                <h2>

                                    <?= e(sp('preferences')) ?>

                                </h2>

                                <p>

                                    <?= e(sp('preferences_description')) ?>

                                </p>

                            </div>

                            <span class="sp-panel-number">

                                06

                            </span>

                        </div>

                        <!-- Language Preference -->

                        <div class="sp-preference-row">

                            <div class="sp-preference-label">

                                <i data-lucide="languages"></i>

                                <span>

                                    <?= e(sp('language')) ?>

                                </span>

                            </div>

                            <div class="sp-language-options">

                                <a
                                    href="<?= e(languageUrl('en')) ?>"
                                    class="sp-language-option <?= $language === 'en' ? 'is-active' : '' ?>"
                                    <?= $language === 'en' ? 'aria-current="true"' : '' ?>>

                                    English

                                </a>

                                <a
                                    href="<?= e(languageUrl('ms')) ?>"
                                    class="sp-language-option <?= $language === 'ms' ? 'is-active' : '' ?>"
                                    <?= $language === 'ms' ? 'aria-current="true"' : '' ?>>

                                    Bahasa Melayu

                                </a>

                            </div>

                        </div>

                        <!-- Appearance Preference -->

                        <div class="sp-preference-row sp-appearance-row">

                            <div class="sp-preference-label">

                                <i data-lucide="palette"></i>

                                <span>

                                    <?= e(sp('appearance')) ?>

                                </span>

                            </div>

                            <div class="sp-theme-options">

                                <button
                                    type="button"
                                    class="sp-theme-option"
                                    data-profile-theme="light"
                                    aria-pressed="false">

                                    <div class="sp-theme-preview sp-theme-light">

                                        <div class="sp-preview-header"></div>

                                        <div class="sp-preview-content">

                                            <div class="sp-preview-sidebar"></div>

                                            <div class="sp-preview-main">

                                                <span></span>

                                                <span></span>

                                                <span></span>

                                            </div>

                                        </div>

                                    </div>

                                    <div class="sp-theme-caption">

                                        <i data-lucide="sun"></i>

                                        <?= e(sp('light_mode')) ?>

                                        <i data-lucide="check-circle-2"
                                           class="sp-theme-check"></i>

                                    </div>

                                </button>

                                <button
                                    type="button"
                                    class="sp-theme-option"
                                    data-profile-theme="dark"
                                    aria-pressed="false">

                                    <div class="sp-theme-preview sp-theme-dark">

                                        <div class="sp-preview-header"></div>

                                        <div class="sp-preview-content">

                                            <div class="sp-preview-sidebar"></div>

                                            <div class="sp-preview-main">

                                                <span></span>

                                                <span></span>

                                                <span></span>

                                            </div>

                                        </div>

                                    </div>

                                    <div class="sp-theme-caption">

                                        <i data-lucide="moon"></i>

                                        <?= e(sp('dark_mode')) ?>

                                        <i data-lucide="check-circle-2"
                                           class="sp-theme-check"></i>

                                    </div>

                                </button>

                            </div>

                        </div>

                        <p class="sp-preference-notice">

                            <?= e(sp('preference_notice')) ?>

                        </p>

                    </section>

                    <!-- Profile End Mark -->

                    <div class="sp-end-mark">

                        <i data-lucide="map-pinned"></i>

                        <span>

                            <?= e(APP_NAME) ?> · Your Campus, Reimagined.

                        </span>

                    </div>

                </div>

            </div>

        </div>

        <!-- ======================================
             FLOATING FEEDBACK NOTIFICATION
             ====================================== -->

        <div class="sp-toast"
             id="sp-toast"
             role="status"
             aria-live="polite"
             hidden>

            <div class="sp-toast-icon"
                 id="sp-toast-icon">

                <i data-lucide="check-circle-2"></i>

            </div>

            <p id="sp-toast-message"></p>

            <button
                type="button"
                id="sp-toast-close"
                aria-label="<?= e(sp('cancel')) ?>">

                <i data-lucide="x"></i>

            </button>

        </div>

    </main>

    <!-- SHARED FOOTER -->

    <?php require __DIR__ . '/../includes/footer.php'; ?>

    <!-- ==========================================
         JAVASCRIPT CONFIGURATION
         ========================================== -->

    <script type="application/json"
            id="sp-config">

        <?= json_encode(
            $profileConfig,
            JSON_HEX_TAG
            | JSON_HEX_AMP
            | JSON_HEX_APOS
            | JSON_HEX_QUOT
            | JSON_INVALID_UTF8_SUBSTITUTE
        ) ?>

    </script>

</body>

</html>