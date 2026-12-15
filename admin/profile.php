
<?php

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/services/ProfileService.php';

$service = new ProfileService($pdo);

$adminPageTitle = at('profile');

$profileTranslations = [

    'title' => [
        'My Profile',
        'Profil Saya'
    ],

    'description' => [
        'Manage your personal information and account security.',
        'Urus maklumat peribadi dan keselamatan akaun anda.'
    ],

    'personal_information' => [
        'Personal Information',
        'Maklumat Peribadi'
    ],

    'personal_description' => [
        'Update your administrator account details.',
        'Kemas kini butiran akaun pentadbir anda.'
    ],

    'fullname' => [
        'Full Name',
        'Nama Penuh'
    ],

    'username' => [
        'Username',
        'Nama Pengguna'
    ],

    'email' => [
        'Email Address',
        'Alamat E-mel'
    ],

    'profile_picture' => [
        'Profile Picture',
        'Gambar Profil'
    ],

    'picture_description' => [
        'Personalize your administrator profile.',
        'Peribadikan profil pentadbir anda.'
    ],

    'picture_hint' => [
        'JPG, PNG or WebP. Maximum 2 MB.',
        'JPG, PNG atau WebP. Maksimum 2 MB.'
    ],

    'choose_photo' => [
        'Choose Photo',
        'Pilih Gambar'
    ],

    'upload_photo' => [
        'Upload Photo',
        'Muat Naik Gambar'
    ],

    'remove_photo' => [
        'Remove Photo',
        'Buang Gambar'
    ],

    'cancel' => [
        'Cancel',
        'Batal'
    ],

    'security' => [
        'Account Security',
        'Keselamatan Akaun'
    ],

    'security_description' => [
        'Keep your account secure by managing your password.',
        'Pastikan akaun anda selamat dengan mengurus kata laluan.'
    ],

    'current_password' => [
        'Current Password',
        'Kata Laluan Semasa'
    ],

    'new_password' => [
        'New Password',
        'Kata Laluan Baharu'
    ],

    'confirm_password' => [
        'Confirm New Password',
        'Sahkan Kata Laluan Baharu'
    ],

    'password_hint' => [
        'Use at least 12 characters and no more than 72 bytes.',
        'Gunakan sekurang-kurangnya 12 aksara dan tidak melebihi 72 bait.'
    ],

    'update_password' => [
        'Update Password',
        'Kemas Kini Kata Laluan'
    ],

    'show_password' => [
        'Show password',
        'Papar kata laluan'
    ],

    'hide_password' => [
        'Hide password',
        'Sembunyikan kata laluan'
    ],

    'account_information' => [
        'Account Information',
        'Maklumat Akaun'
    ],

    'account_description' => [
        'View your account details and activity.',
        'Lihat butiran dan aktiviti akaun anda.'
    ],

    'role' => [
        'Account Role',
        'Peranan Akaun'
    ],

    'status' => [
        'Account Status',
        'Status Akaun'
    ],

    'active' => [
        'Active',
        'Aktif'
    ],

    'created_at' => [
        'Account Created',
        'Akaun Dicipta'
    ],

    'last_login' => [
        'Last Login',
        'Log Masuk Terakhir'
    ],

    'updated_at' => [
        'Last Updated',
        'Kemaskini Terakhir'
    ],

    'not_recorded' => [
        'Not recorded yet',
        'Belum direkodkan'
    ],

    'administrator_id' => [
        'Administrator ID',
        'ID Pentadbir'
    ],

    'save_changes' => [
        'Save Changes',
        'Simpan Perubahan'
    ],

    'discard_changes' => [
        'Discard Changes',
        'Buang Perubahan'
    ],

    'saving' => [
        'Please wait...',
        'Sila tunggu...'
    ],

    'saved' => [
        'Personal information updated successfully.',
        'Maklumat peribadi berjaya dikemas kini.'
    ],

    'password_updated' => [
        'Password updated successfully.',
        'Kata laluan berjaya dikemas kini.'
    ],

    'picture_updated' => [
        'Profile picture updated successfully.',
        'Gambar profil berjaya dikemas kini.'
    ],

    'picture_removed' => [
        'Profile picture removed successfully.',
        'Gambar profil berjaya dibuang.'
    ],

    'remove_confirm' => [
        'Remove your profile picture?',
        'Buang gambar profil anda?'
    ],

    'discard_confirm' => [
        'Discard unsaved changes?',
        'Buang perubahan yang belum disimpan?'
    ],

    'no_changes' => [
        'No changes were detected.',
        'Tiada perubahan dikesan.'
    ],

    'invalid_fullname' => [
        'Enter a valid full name.',
        'Masukkan nama penuh yang sah.'
    ],

    'invalid_username' => [
        'Username must contain 3–100 letters, numbers, dots, underscores or hyphens.',
        'Nama pengguna mesti mengandungi 3–100 huruf, nombor, titik, garis bawah atau sempang.'
    ],

    'invalid_email' => [
        'Enter a valid email address.',
        'Masukkan alamat e-mel yang sah.'
    ],

    'duplicate_username' => [
        'This username is already in use.',
        'Nama pengguna ini telah digunakan.'
    ],

    'duplicate_email' => [
        'This administrator email is already in use.',
        'E-mel pentadbir ini telah digunakan.'
    ],

    'incorrect_password' => [
        'Current password is incorrect.',
        'Kata laluan semasa tidak tepat.'
    ],

    'invalid_password' => [
        'New password does not meet the requirements.',
        'Kata laluan baharu tidak memenuhi syarat.'
    ],

    'password_mismatch' => [
        'New passwords do not match.',
        'Kata laluan baharu tidak sepadan.'
    ],

    'same_password' => [
        'New password must be different from the current password.',
        'Kata laluan baharu mesti berbeza daripada kata laluan semasa.'
    ],

    'invalid_upload' => [
        'Unable to upload the selected file.',
        'Fail yang dipilih gagal dimuat naik.'
    ],

    'invalid_image' => [
        'Select a valid JPG, PNG or WebP image with dimensions up to 4096 pixels.',
        'Pilih imej JPG, PNG atau WebP yang sah dengan dimensi maksimum 4096 piksel.'
    ],

    'image_too_large' => [
        'Image must not exceed 2 MB.',
        'Saiz gambar tidak boleh melebihi 2 MB.'
    ],

    'image_processing_unavailable' => [
        'Image processing is unavailable. Enable the PHP GD extension.',
        'Pemprosesan imej tidak tersedia. Aktifkan sambungan PHP GD.'
    ],

    'account_unavailable' => [
        'Administrator account unavailable.',
        'Akaun pentadbir tidak tersedia.'
    ],

    'invalid_action' => [
        'Invalid profile operation.',
        'Operasi profil tidak sah.'
    ],

    'save_failed' => [
        'Unable to complete the request. Please try again.',
        'Permintaan gagal diselesaikan. Sila cuba lagi.'
    ]
];

function pr(string $key): string
{
    global $profileTranslations, $language;

    return $profileTranslations[$key][
        $language === 'ms' ? 1 : 0
    ] ?? $key;
}

function profileJson(
    array $data,
    int $status = 200
): void {

    http_response_code($status);

    header(
        'Content-Type: application/json; charset=utf-8'
    );

    header('Cache-Control: no-store');

    echo json_encode(
        $data,
        JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

function profileDate(?string $date): string
{
    if (!$date) {
        return pr('not_recorded');
    }

    try {

        return (new DateTimeImmutable($date))
            ->format('d/m/Y, h:i A');

    } catch (Throwable $exception) {

        return pr('not_recorded');
    }
}

function profilePayload(array $admin): array
{
    return [
        'fullname' => $admin['fullname'],
        'username' => $admin['username'],
        'email' => $admin['email'],
        'initials' => adminInitials(
            $admin['fullname']
        ),
        'image_url' => adminProfileImageUrl($admin),
        'updated_at' => profileDate(
            max(
                $admin['updated_at'] ?? '',
                $admin['profile_updated_at'] ?? ''
            )
        )
    ];
}

// ==========================================
// CURRENT ADMINISTRATOR
// ==========================================

$profile = adminCurrentUser();

$userId = (int) $profile['user_id'];

// ==========================================
// AJAX OPERATIONS
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    adminVerifyCsrf();

    $action = $_POST['operation'] ?? '';

    try {

        switch ($action) {

            case 'update_information':

                $service->updateInformation(
                    $userId,
                    $_POST
                );

                $message = pr('saved');

                break;

            case 'change_password':

                $service->changePassword(
                    $userId,
                    $_POST
                );

                $_SESSION['auth']['session_version'] =
                    (int) $_SESSION['auth']['session_version'] + 1;

                session_regenerate_id(true);

                $message = pr('password_updated');

                break;

            case 'upload_picture':

                $file = $_FILES['profile_picture'] ?? [];

                if (!is_array($file)) {
                    throw new DomainException(
                        'invalid_upload'
                    );
                }

                $service->uploadPicture(
                    $userId,
                    $file
                );

                $message = pr('picture_updated');

                break;

            case 'remove_picture':

                $service->removePicture($userId);

                $message = pr('picture_removed');

                break;

            default:

                throw new DomainException(
                    'invalid_action'
                );
        }

        profileJson([
            'success' => true,
            'message' => $message,
            'profile' => profilePayload(
                adminCurrentUser()
            )
        ]);

    } catch (DomainException $exception) {

        profileJson([
            'success' => false,
            'message' => pr(
                $exception->getMessage()
            )
        ], 422);

    } catch (PDOException $exception) {

        error_log($exception->getMessage());

        $message = $exception->getCode() === '23000'
            ? pr('duplicate_username')
                . ' / '
                . pr('duplicate_email')
            : pr('save_failed');

        profileJson([
            'success' => false,
            'message' => $message
        ], 422);

    } catch (Throwable $exception) {

        error_log($exception->getMessage());

        profileJson([
            'success' => false,
            'message' => pr('save_failed')
        ], 500);
    }
}

$profileData = profilePayload($profile);

$csrfToken = adminCsrfToken();

require __DIR__ . '/includes/header.php';

?>

<style>

.profile-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 320px;
    align-items: start;
    gap: 24px;
}

.profile-main,
.profile-side {
    display: flex;
    flex-direction: column;
    gap: 24px;
    min-width: 0;
}

.profile-side {
    position: sticky;
    top: 100px;
}

.profile-overview {
    padding: 0;
    overflow: hidden;
}

.profile-cover {
    height: 110px;
    position: relative;
    overflow: hidden;
    background: #171717;
}

.profile-cover::before {
    content: "";
    position: absolute;
    width: 280px;
    height: 280px;
    right: -80px;
    top: -170px;
    border-radius: 50%;
    border: 45px solid #FAB61A;
    opacity: .9;
}

.profile-cover::after {
    content: attr(data-brand);
    position: absolute;
    right: 25px;
    bottom: 15px;
    font-size: 13px;
    font-weight: 700;
    letter-spacing: .2em;
    color: #FFFFFF;
}

.profile-overview-body {
    padding: 0 26px 26px;
}

.profile-avatar {
    width: 100px;
    height: 100px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: #FAB61A;
    color: #171717;
    font-size: 32px;
    font-weight: 700;
    overflow: hidden;
}

.profile-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: inherit;
}

.profile-avatar-large {
    position: relative;
    margin-top: -45px;
    border: 5px solid var(--admin-surface);
}

.profile-avatar-small {
    width: 76px;
    height: 76px;
    font-size: 24px;
}

.profile-name {
    margin-top: 16px;
    font-size: 21px;
    font-weight: 700;
    line-height: 1.4;
    color: var(--admin-text);
    overflow-wrap: anywhere;
}

.profile-username {
    margin-top: 5px;
    font-size: 14px;
    color: var(--admin-muted);
}

.profile-badges {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 14px;
}

.profile-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 11px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 600;
    background: var(--admin-accent-soft);
    color: var(--admin-text);
}

.profile-badge.active {
    background: #DCFCE7;
    color: #15803D;
}

.dark .profile-badge.active {
    background: rgba(34,197,94,.15);
    color: #86EFAC;
}

.profile-badge svg {
    width: 13px;
    height: 13px;
}

.profile-contact {
    display: flex;
    align-items: center;
    gap: 10px;
    padding-top: 18px;
    margin-top: 20px;
    border-top: 1px solid var(--admin-border);
    color: var(--admin-muted);
    font-size: 13px;
    overflow-wrap: anywhere;
}

.profile-contact svg {
    width: 17px;
    height: 17px;
    flex-shrink: 0;
}

.profile-section-header {
    display: flex;
    align-items: flex-start;
    gap: 14px;
    margin-bottom: 24px;
}

.profile-section-icon {
    width: 43px;
    height: 43px;
    border-radius: 12px;
    background: var(--admin-accent-soft);
    color: #A36B00;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.dark .profile-section-icon {
    color: #FAB61A;
}

.profile-section-icon svg {
    width: 21px;
    height: 21px;
}

.profile-section-title {
    font-size: 17px;
    font-weight: 650;
    color: var(--admin-text);
}

.profile-section-description {
    margin-top: 5px;
    font-size: 13px;
    line-height: 1.6;
    color: var(--admin-muted);
}

.profile-fields {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
}

.profile-full-width {
    grid-column: 1 / -1;
}

.profile-fields .admin-input {
    width: 100%;
}

.profile-actions {
    display: flex;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 10px;
    padding-top: 20px;
    margin-top: 24px;
    border-top: 1px solid var(--admin-border);
}

.profile-actions button:disabled {
    opacity: .5;
    cursor: not-allowed;
}

.profile-picture-row {
    display: flex;
    align-items: center;
    gap: 18px;
}

.profile-picture-title {
    font-size: 14px;
    font-weight: 600;
    color: var(--admin-text);
}

.profile-picture-hint {
    margin-top: 5px;
    font-size: 12px;
    line-height: 1.6;
    color: var(--admin-muted);
}

.profile-picture-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 20px;
}

.profile-danger-button {
    color: #DC2626;
}

.dark .profile-danger-button {
    color: #FCA5A5;
}

.profile-password-field {
    position: relative;
}

.profile-password-field .admin-input {
    padding-right: 48px;
}

.profile-password-toggle {
    position: absolute;
    top: 50%;
    right: 12px;
    transform: translateY(-50%);
    border: none;
    background: transparent;
    color: var(--admin-muted);
    cursor: pointer;
    padding: 5px;
}

.profile-password-toggle svg {
    width: 18px;
    height: 18px;
}

.profile-info-row {
    padding: 15px 0;
    border-bottom: 1px solid var(--admin-border);
}

.profile-info-row:last-child {
    border-bottom: 0;
    padding-bottom: 0;
}

.profile-info-label {
    font-size: 12px;
    color: var(--admin-muted);
}

.profile-info-value {
    margin-top: 6px;
    font-size: 13px;
    font-weight: 600;
    color: var(--admin-text);
    overflow-wrap: anywhere;
}

.profile-feedback {
    position: fixed;
    right: 24px;
    bottom: 24px;
    z-index: 1000;
    max-width: 420px;
    padding: 16px 18px;
    background: var(--admin-surface);
    color: var(--admin-text);
    border: 1px solid var(--admin-border);
    border-left: 4px solid #22C55E;
    border-radius: 12px;
    box-shadow: 0 8px 30px rgba(0,0,0,.12);
    font-size: 13px;
    line-height: 1.6;
}

.profile-feedback[data-type="error"] {
    border-left-color: #EF4444;
}

.profile-feedback-content {
    display: flex;
    align-items: flex-start;
    gap: 14px;
}

.profile-feedback-close {
    border: none;
    background: transparent;
    color: var(--admin-muted);
    cursor: pointer;
    margin-left: auto;
    font-size: 20px;
}

.profile-filename {
    font-size: 12px;
    color: var(--admin-muted);
    margin-top: 10px;
    overflow-wrap: anywhere;
}

.profile-loading {
    opacity: .65;
}

#profile-page [hidden],
#profile-feedback[hidden] {
    display: none !important;
}

@media (max-width: 1200px) {

    .profile-layout {
        grid-template-columns: minmax(0, 1fr);
    }

    .profile-side {
        position: static;
    }
}

@media (max-width: 640px) {

    .profile-fields {
        grid-template-columns: minmax(0, 1fr);
    }

    .profile-overview-body {
        padding: 0 18px 20px;
    }

    .profile-name {
        font-size: 18px;
    }

    .profile-actions .admin-btn {
        flex: 1;
        justify-content: center;
    }

    .profile-feedback {
        left: 12px;
        right: 12px;
        bottom: 12px;
        max-width: none;
    }

    .profile-picture-row {
        gap: 12px;
    }
}

</style>

<div id="profile-page">

    <!-- PAGE HEADING -->

    <section class="admin-dashboard-heading">

        <div>

            <p class="admin-eyebrow">
                <?= e(APP_NAME) ?> · <?= e(at('system')) ?>
            </p>

            <h1 class="admin-page-title">
                <?= e(pr('title')) ?>
            </h1>

            <p class="admin-page-description">
                <?= e(pr('description')) ?>
            </p>

        </div>

    </section>

    <div class="profile-layout">

        <div class="profile-main">

            <!-- PROFILE OVERVIEW -->

            <section class="admin-card profile-overview">

                <div class="profile-cover" data-brand="<?= e(APP_NAME) ?>"></div>

                <div class="profile-overview-body">

                    <div
                        class="profile-avatar profile-avatar-large"
                        data-profile-avatar
                    >

                        <?php if ($profileData['image_url']): ?>

                            <img
                                src="<?= e($profileData['image_url']) ?>"
                                alt=""
                            >

                        <?php else: ?>

                            <?= e($profileData['initials']) ?>

                        <?php endif; ?>

                    </div>

                    <h2
                        class="profile-name"
                        id="profile-display-name"
                    >
                        <?= e($profile['fullname']) ?>
                    </h2>

                    <p
                        class="profile-username"
                        id="profile-display-username"
                    >
                        @<?= e($profile['username']) ?>
                    </p>

                    <div class="profile-badges">

                        <span class="profile-badge">

                            <i data-lucide="shield-check"></i>

                            <?= e(at('administrator')) ?>

                        </span>

                        <span class="profile-badge active">

                            <i data-lucide="check-circle"></i>

                            <?= e(pr('active')) ?>

                        </span>

                    </div>

                    <div class="profile-contact">

                        <i data-lucide="mail"></i>

                        <span id="profile-display-email">
                            <?= e($profile['email']) ?>
                        </span>

                    </div>

                </div>

            </section>

            <!-- PERSONAL INFORMATION -->

            <section class="admin-card">

                <div class="profile-section-header">

                    <div class="profile-section-icon">
                        <i data-lucide="user-round"></i>
                    </div>

                    <div>

                        <h2 class="profile-section-title">
                            <?= e(pr('personal_information')) ?>
                        </h2>

                        <p class="profile-section-description">
                            <?= e(pr('personal_description')) ?>
                        </p>

                    </div>

                </div>

                <form
                    id="profile-information-form"
                    method="POST"
                    data-profile-form
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($csrfToken) ?>"
                    >

                    <input
                        type="hidden"
                        name="operation"
                        value="update_information"
                    >

                    <div class="profile-fields">

                        <div class="profile-full-width">

                            <label
                                class="admin-field-label"
                                for="profile-fullname"
                            >
                                <?= e(pr('fullname')) ?>
                            </label>

                            <input
                                type="text"
                                id="profile-fullname"
                                name="fullname"
                                class="admin-input"
                                maxlength="150"
                                autocomplete="name"
                                value="<?= e($profile['fullname']) ?>"
                                required
                            >

                        </div>

                        <div>

                            <label
                                class="admin-field-label"
                                for="profile-username"
                            >
                                <?= e(pr('username')) ?>
                            </label>

                            <input
                                type="text"
                                id="profile-username"
                                name="username"
                                class="admin-input"
                                minlength="3"
                                maxlength="100"
                                autocomplete="username"
                                value="<?= e($profile['username']) ?>"
                                required
                            >

                        </div>

                        <div>

                            <label
                                class="admin-field-label"
                                for="profile-email"
                            >
                                <?= e(pr('email')) ?>
                            </label>

                            <input
                                type="email"
                                id="profile-email"
                                name="email"
                                class="admin-input"
                                maxlength="191"
                                autocomplete="email"
                                value="<?= e($profile['email']) ?>"
                                required
                            >

                        </div>

                    </div>

                    <div class="profile-actions">

                        <button
                            type="button"
                            id="profile-discard"
                            class="admin-btn"
                            disabled
                        >

                            <i data-lucide="rotate-ccw"></i>

                            <?= e(pr('discard_changes')) ?>

                        </button>

                        <button
                            type="submit"
                            id="profile-save-information"
                            class="admin-btn admin-btn-primary"
                            disabled
                        >

                            <i data-lucide="save"></i>

                            <?= e(pr('save_changes')) ?>

                        </button>

                    </div>

                </form>

            </section>

            <!-- PROFILE PICTURE -->

            <section class="admin-card">

                <div class="profile-section-header">

                    <div class="profile-section-icon">
                        <i data-lucide="camera"></i>
                    </div>

                    <div>

                        <h2 class="profile-section-title">
                            <?= e(pr('profile_picture')) ?>
                        </h2>

                        <p class="profile-section-description">
                            <?= e(pr('picture_description')) ?>
                        </p>

                    </div>

                </div>

                <form
                    id="profile-picture-form"
                    method="POST"
                    enctype="multipart/form-data"
                    data-profile-form
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($csrfToken) ?>"
                    >

                    <input
                        type="hidden"
                        name="operation"
                        value="upload_picture"
                    >

                    <div class="profile-picture-row">

                        <div
                            id="profile-picture-preview"
                            class="profile-avatar profile-avatar-small"
                            data-profile-avatar
                        >

                            <?php if ($profileData['image_url']): ?>

                                <img
                                    src="<?= e($profileData['image_url']) ?>"
                                    alt=""
                                >

                            <?php else: ?>

                                <?= e($profileData['initials']) ?>

                            <?php endif; ?>

                        </div>

                        <div>

                            <p class="profile-picture-title">
                                <?= e(pr('profile_picture')) ?>
                            </p>

                            <p class="profile-picture-hint">
                                <?= e(pr('picture_hint')) ?>
                            </p>

                        </div>

                    </div>

                    <input
                        type="file"
                        name="profile_picture"
                        id="profile-picture-input"
                        accept="image/jpeg,image/png,image/webp"
                        hidden
                    >

                    <p
                        id="profile-picture-filename"
                        class="profile-filename"
                        hidden
                    ></p>

                    <div class="profile-picture-actions">

                        <button
                            type="button"
                            id="profile-choose-picture"
                            class="admin-btn"
                        >

                            <i data-lucide="image-plus"></i>

                            <?= e(pr('choose_photo')) ?>

                        </button>

                        <button
                            type="submit"
                            id="profile-upload-picture"
                            class="admin-btn admin-btn-primary"
                            hidden
                        >

                            <i data-lucide="upload"></i>

                            <?= e(pr('upload_photo')) ?>

                        </button>

                        <button
                            type="button"
                            id="profile-cancel-picture"
                            class="admin-btn"
                            hidden
                        >

                            <?= e(pr('cancel')) ?>

                        </button>

                        <button
                            type="button"
                            id="profile-remove-picture"
                            class="admin-btn profile-danger-button"
                            <?= $profileData['image_url']
                                ? '' : 'hidden' ?>
                        >

                            <i data-lucide="trash-2"></i>

                            <?= e(pr('remove_photo')) ?>

                        </button>

                    </div>

                </form>

            </section>

            <!-- ACCOUNT SECURITY -->

            <section class="admin-card">

                <div class="profile-section-header">

                    <div class="profile-section-icon">
                        <i data-lucide="shield-check"></i>
                    </div>

                    <div>

                        <h2 class="profile-section-title">
                            <?= e(pr('security')) ?>
                        </h2>

                        <p class="profile-section-description">
                            <?= e(pr('security_description')) ?>
                        </p>

                    </div>

                </div>

                <form
                    id="profile-password-form"
                    method="POST"
                    data-profile-form
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($csrfToken) ?>"
                    >

                    <input
                        type="hidden"
                        name="operation"
                        value="change_password"
                    >

                    <div class="profile-fields">

                        <?php foreach ([
                            'current_password',
                            'new_password',
                            'confirm_password'
                        ] as $field): ?>

                            <div class="profile-full-width">

                                <label
                                    class="admin-field-label"
                                    for="<?= e($field) ?>"
                                >
                                    <?= e(pr($field)) ?>
                                </label>

                                <div class="profile-password-field">

                                    <input
                                        type="password"
                                        id="<?= e($field) ?>"
                                        name="<?= e($field) ?>"
                                        class="admin-input"
                                        autocomplete="<?= $field
                                            === 'current_password'
                                            ? 'current-password'
                                            : 'new-password' ?>"
                                        <?= $field !== 'current_password'
                                            ? 'minlength="12"' : '' ?>
                                        required
                                    >

                                    <button
                                        type="button"
                                        class="profile-password-toggle"
                                        data-password-toggle="<?= e($field) ?>"
                                        aria-label="<?= e(pr('show_password')) ?>"
                                        aria-pressed="false"
                                    >
                                        <i data-lucide="eye"></i>
                                    </button>

                                </div>

                                <?php if ($field === 'new_password'): ?>

                                    <p class="admin-field-hint">
                                        <?= e(pr('password_hint')) ?>
                                    </p>

                                <?php endif; ?>

                            </div>

                        <?php endforeach; ?>

                    </div>

                    <div class="profile-actions">

                        <button
                            type="submit"
                            class="admin-btn admin-btn-primary"
                        >

                            <i data-lucide="lock-keyhole"></i>

                            <?= e(pr('update_password')) ?>

                        </button>

                    </div>

                </form>

            </section>

        </div>

        <!-- ACCOUNT INFORMATION SIDEBAR -->

        <aside class="profile-side">

            <section class="admin-card">

                <div class="profile-section-header">

                    <div class="profile-section-icon">
                        <i data-lucide="info"></i>
                    </div>

                    <div>

                        <h2 class="profile-section-title">
                            <?= e(pr('account_information')) ?>
                        </h2>

                        <p class="profile-section-description">
                            <?= e(pr('account_description')) ?>
                        </p>

                    </div>

                </div>

                <?php

                $accountInformation = [

                    [
                        'administrator_id',
                        'ADM-' . str_pad(
                            (string) $profile['admin_id'],
                            4,
                            '0',
                            STR_PAD_LEFT
                        )
                    ],

                    [
                        'role',
                        at('administrator')
                    ],

                    [
                        'status',
                        pr('active')
                    ],

                    [
                        'created_at',
                        profileDate($profile['created_at'])
                    ],

                    [
                        'last_login',
                        profileDate($profile['last_login_at'])
                    ]
                ];

                ?>

                <?php foreach (
                    $accountInformation as [$label, $value]
                ): ?>

                    <div class="profile-info-row">

                        <p class="profile-info-label">
                            <?= e(pr($label)) ?>
                        </p>

                        <p class="profile-info-value">
                            <?= e($value) ?>
                        </p>

                    </div>

                <?php endforeach; ?>

                <div class="profile-info-row">

                    <p class="profile-info-label">
                        <?= e(pr('updated_at')) ?>
                    </p>

                    <p
                        class="profile-info-value"
                        id="profile-last-updated"
                    >
                        <?= e($profileData['updated_at']) ?>
                    </p>

                </div>

            </section>

        </aside>

    </div>

</div>

<!-- FEEDBACK NOTIFICATION -->

<div
    id="profile-feedback"
    class="profile-feedback"
    role="status"
    aria-live="polite"
    hidden
>

    <div class="profile-feedback-content">

        <span id="profile-feedback-message"></span>

        <button
            type="button"
            id="profile-feedback-close"
            class="profile-feedback-close"
            aria-label="<?= e(pr('cancel')) ?>"
        >
            &times;
        </button>

    </div>

</div>

<!-- JAVASCRIPT CONFIGURATION -->

<script
    type="application/json"
    id="profile-config-data"
>
<?= json_encode([

    'profile' => $profileData,

    'csrfToken' => $csrfToken,

    'translations' => [

        'saving' => pr('saving'),
        'saveFailed' => pr('save_failed'),
        'removeConfirm' => pr('remove_confirm'),
        'discardConfirm' => pr('discard_confirm'),
        'invalidImage' => pr('invalid_image'),
        'imageTooLarge' => pr('image_too_large'),
        'passwordMismatch' => pr('password_mismatch'),
        'invalidPassword' => pr('invalid_password'),
        'showPassword' => pr('show_password'),
        'hidePassword' => pr('hide_password')
    ]

], JSON_HEX_TAG
    | JSON_HEX_AMP
    | JSON_HEX_APOS
    | JSON_HEX_QUOT
    | JSON_INVALID_UTF8_SUBSTITUTE) ?>
</script>

<script
    src="<?= e(adminAsset('js/admin/profile.js')) ?>"
    defer
></script>

<?php require __DIR__ . '/includes/footer.php'; ?>
