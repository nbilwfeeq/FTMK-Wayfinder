
<?php

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/services/SettingsService.php';

$service = new SettingsService($pdo);

$adminPageTitle = at('settings');

// ==========================================
// TRANSLATIONS
// ==========================================

$stTranslations = [

    'title' => [
        'System Settings',
        'Tetapan Sistem'
    ],

    'description' => [
        'Manage system preferences, registration and operational configuration.',
        'Urus keutamaan sistem, pendaftaran dan konfigurasi operasi.'
    ],

    'general' => [
        'General Settings',
        'Tetapan Umum'
    ],

    'general_description' => [
        'Manage the identity and basic configuration of ' . APP_NAME . '.',
        'Urus identiti dan konfigurasi asas ' . APP_NAME . '.'
    ],

    'system_name' => [
        'System Name',
        'Nama Sistem'
    ],

    'system_acronym' => [
        'System Acronym',
        'Akronim Sistem'
    ],

    'timezone' => [
        'Timezone',
        'Zon Waktu'
    ],

    'appearance' => [
        'Appearance & Localization',
        'Penampilan & Penyetempatan'
    ],

    'appearance_description' => [
        'Configure default language and appearance preferences.',
        'Konfigurasi bahasa dan penampilan lalai.'
    ],

    'default_language' => [
        'Default Language',
        'Bahasa Lalai'
    ],

    'default_theme' => [
        'Default Theme',
        'Tema Lalai'
    ],

    'english' => [
        'English',
        'Bahasa Inggeris'
    ],

    'malay' => [
        'Bahasa Melayu',
        'Bahasa Melayu'
    ],

    'light' => [
        'Light Mode',
        'Mod Cerah'
    ],

    'dark' => [
        'Dark Mode',
        'Mod Gelap'
    ],

    'system' => [
        'Follow Device Settings',
        'Ikut Tetapan Peranti'
    ],

    'appearance_hint' => [
        'Existing personal preferences will take priority when integrated.',
        'Keutamaan peribadi sedia ada akan diutamakan selepas integrasi.'
    ],

    'registration' => [
        'Registration Settings',
        'Tetapan Pendaftaran'
    ],

    'registration_description' => [
        'Configure student account registration.',
        'Konfigurasi pendaftaran akaun pelajar.'
    ],

    'allow_registration' => [
        'Allow Student Registration',
        'Benarkan Pendaftaran Pelajar'
    ],

    'allow_registration_hint' => [
        'Allow new students to register for a ' . APP_NAME . ' account.',
        'Benarkan pelajar baharu mendaftar akaun ' . APP_NAME . '.'
    ],

    'registration_pending' => [
        'Registration control will be enforced during authentication integration.',
        'Kawalan pendaftaran akan dikuatkuasakan semasa integrasi pengesahan.'
    ],

    'analytics' => [
        'Analytics Configuration',
        'Konfigurasi Analitik'
    ],

    'analytics_description' => [
        'View the active analytics data source.',
        'Lihat sumber data analitik yang sedang digunakan.'
    ],

    'analytics_locked' => [
        'Live database source - read only',
        'Sumber pangkalan data sebenar - baca sahaja'
    ],

    'analytics_mode' => [
        'Activity Analytics Data Source',
        'Sumber Data Analitik Aktiviti'
    ],

    'demo' => [
        'Demo Data',
        'Data Demonstrasi'
    ],

    'live' => [
        'Live Data',
        'Data Langsung'
    ],

    'live_hint' => [
        'Search, navigation, image recognition and engagement analytics are generated from actual recorded database activities. No simulated activity data is used.',
        'Analitik carian, navigasi, pengecaman imej dan penglibatan dijana daripada rekod aktiviti sebenar dalam pangkalan data. Tiada data aktiviti simulasi digunakan.'
    ],

    'maintenance' => [
        'Maintenance Mode',
        'Mod Penyelenggaraan'
    ],

    'maintenance_description' => [
        'Configure temporary system maintenance.',
        'Konfigurasi penyelenggaraan sistem sementara.'
    ],

    'maintenance_mode' => [
        'Enable Maintenance Mode',
        'Aktifkan Mod Penyelenggaraan'
    ],

    'maintenance_hint' => [
        'When integrated, maintenance mode will temporarily restrict public access while preserving administrator access.',
        'Selepas integrasi, mod penyelenggaraan akan menyekat akses awam sementara dan mengekalkan akses pentadbir.'
    ],

    'integration_pending' => [
        'Integration Pending',
        'Integrasi Belum Selesai'
    ],

    'configuration_notice' => [
        'Settings are saved to the database. Public website enforcement will be completed during the integration phase.',
        'Tetapan disimpan dalam pangkalan data. Penguatkuasaan pada laman web awam akan diselesaikan semasa fasa integrasi.'
    ],

    'save' => [
        'Save Settings',
        'Simpan Tetapan'
    ],

    'saving' => [
        'Saving settings...',
        'Menyimpan tetapan...'
    ],

    'discard' => [
        'Discard Changes',
        'Buang Perubahan'
    ],

    'discard_confirm' => [
        'Discard all unsaved changes?',
        'Buang semua perubahan yang belum disimpan?'
    ],

    'unsaved' => [
        'You have unsaved changes.',
        'Anda mempunyai perubahan yang belum disimpan.'
    ],

    'all_saved' => [
        'All changes saved',
        'Semua perubahan disimpan'
    ],

    'saved' => [
        'System settings updated successfully.',
        'Tetapan sistem berjaya dikemas kini.'
    ],

    'no_changes' => [
        'No changes were detected.',
        'Tiada perubahan dikesan.'
    ],

    'save_failed' => [
        'Unable to save system settings. Please try again.',
        'Tetapan sistem gagal disimpan. Sila cuba lagi.'
    ],

    'load_failed' => [
        'Unable to load system settings.',
        'Tetapan sistem gagal dimuatkan.'
    ],

    'invalid_settings' => [
        'Invalid configuration values.',
        'Nilai konfigurasi tidak sah.'
    ],

    'invalid_name' => [
        'System name is required and must not exceed 150 characters.',
        'Nama sistem diperlukan dan tidak boleh melebihi 150 aksara.'
    ],

    'invalid_acronym' => [
        'Acronym must contain 2–20 uppercase letters, numbers or hyphens.',
        'Akronim mesti mengandungi 2–20 huruf besar, nombor atau sempang.'
    ],

    'invalid_language' => [
        'Invalid default language.',
        'Bahasa lalai tidak sah.'
    ],

    'invalid_theme' => [
        'Invalid default theme.',
        'Tema lalai tidak sah.'
    ],

    'last_updated' => [
        'Last Updated',
        'Kemaskini Terakhir'
    ],

    'not_available' => [
        'Not available',
        'Tidak tersedia'
    ],

    'enabled' => [
        'Enabled',
        'Diaktifkan'
    ],

    'disabled' => [
        'Disabled',
        'Dinyahaktifkan'
    ],

    'locked' => [
        'Locked during development',
        'Dikunci sepanjang pembangunan'
    ]
];

function st(string $key): string
{
    global $stTranslations, $language;

    return $stTranslations[$key][
        $language === 'ms' ? 1 : 0
    ] ?? $key;
}

// ==========================================
// JSON RESPONSE
// ==========================================

function settingsJson(
    array $data,
    int $status = 200
): void {

    http_response_code($status);

    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');

    echo json_encode(
        $data,
        JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

// ==========================================
// HANDLE SAVE REQUEST
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    adminVerifyCsrf();

    $validation = $service->validate($_POST);

    if ($validation['errors']) {

        settingsJson([
            'success' => false,
            'message' => implode(
                ' ',
                array_map('st', $validation['errors'])
            )
        ], 422);
    }

    try {

        $adminUser = adminCurrentUser();

        $userId = isset($adminUser['user_id'])
            ? (int) $adminUser['user_id']
            : null;

        $changes = $service->update(
            $validation['data'],
            $userId
        );

        settingsJson([
            'success' => true,

            'message' => st(
                $changes ? 'saved' : 'no_changes'
            ),

            'settings' => $service->getAll(),

            'last_updated' =>
                $service->getLastUpdated(),

            'changes' => count($changes)
        ]);

    } catch (Throwable $exception) {

        error_log($exception->getMessage());

        settingsJson([
            'success' => false,
            'message' => st('save_failed')
        ], 500);
    }
}

// ==========================================
// LOAD SETTINGS
// ==========================================

$loadError = false;

try {

    $settings = $service->getAll();

    $lastUpdated = $service->getLastUpdated();

} catch (Throwable $exception) {

    error_log($exception->getMessage());

    $settings = SettingsService::DEFAULTS;

    $lastUpdated = null;

    $loadError = true;
}

require __DIR__ . '/includes/header.php';

?>

<style>

.settings-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 260px;
    gap: 24px;
    align-items: start;
}

.settings-sections {
    display: flex;
    flex-direction: column;
    gap: 24px;
    min-width: 0;
}

.settings-section {
    scroll-margin-top: 100px;
}

.settings-section-header {
    display: flex;
    align-items: flex-start;
    gap: 15px;
    margin-bottom: 24px;
}

.settings-section-icon {
    width: 44px;
    height: 44px;
    flex-shrink: 0;
    border-radius: 13px;
    background: var(--admin-accent-soft);
    color: #B47A00;
    display: flex;
    align-items: center;
    justify-content: center;
}

.dark .settings-section-icon {
    color: #FAB61A;
}

.settings-section-icon svg {
    width: 21px;
    height: 21px;
}

.settings-section-title {
    font-size: 17px;
    font-weight: 650;
    color: var(--admin-text);
}

.settings-section-description {
    font-size: 13px;
    line-height: 1.65;
    color: var(--admin-muted);
    margin-top: 4px;
}

.settings-field-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 22px;
}

.settings-full-width {
    grid-column: 1 / -1;
}

.settings-field-grid .admin-input,
.settings-field-grid .admin-select {
    width: 100%;
}

.settings-toggle-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
    padding: 18px 0;
}

.settings-toggle-title {
    font-size: 14px;
    font-weight: 600;
    color: var(--admin-text);
}

.settings-toggle-description {
    margin-top: 5px;
    font-size: 13px;
    line-height: 1.65;
    color: var(--admin-muted);
    max-width: 560px;
}

.settings-switch {
    position: relative;
    display: inline-flex;
    width: 48px;
    height: 28px;
    flex-shrink: 0;
    cursor: pointer;
}

.settings-switch input {
    position: absolute;
    inset: 0;
    opacity: 0;
    cursor: pointer;
    width: 100%;
    height: 100%;
    z-index: 1;
}

.settings-switch-track {
    position: absolute;
    inset: 0;
    background: #B8B8BD;
    border-radius: 999px;
    transition: background .2s ease;
}

.dark .settings-switch-track {
    background: #494949;
}

.settings-switch-track::after {
    content: "";
    position: absolute;
    width: 22px;
    height: 22px;
    left: 3px;
    top: 3px;
    background: #FFFFFF;
    border-radius: 50%;
    box-shadow: 0 1px 4px rgba(0,0,0,.18);
    transition: transform .2s ease;
}

.settings-switch input:checked + .settings-switch-track {
    background: #FAB61A;
}

.settings-switch input:checked + .settings-switch-track::after {
    transform: translateX(20px);
}

.settings-switch input:focus-visible + .settings-switch-track {
    outline: 3px solid rgba(250,182,26,.4);
    outline-offset: 4px;
}

.settings-notice {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    background: var(--admin-hover);
    border: 1px solid var(--admin-border);
    padding: 14px;
    border-radius: 12px;
    color: var(--admin-muted);
    font-size: 12px;
    line-height: 1.7;
    margin-top: 16px;
}

.settings-notice svg {
    width: 17px;
    height: 17px;
    flex-shrink: 0;
    margin-top: 2px;
}

.settings-sidebar {
    position: sticky;
    top: 100px;
    display: flex;
    flex-direction: column;
    gap: 18px;
}

.settings-nav {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.settings-nav a {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 11px 12px;
    border-radius: 9px;
    color: var(--admin-muted);
    font-size: 13px;
    text-decoration: none;
    transition: background .15s ease;
}

.settings-nav a:hover,
.settings-nav a.active {
    background: var(--admin-accent-soft);
    color: var(--admin-text);
}

.settings-nav a.active {
    font-weight: 600;
}

.settings-nav svg {
    width: 17px;
    height: 17px;
    flex-shrink: 0;
}

.settings-save-card {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.settings-save-card .admin-btn {
    width: 100%;
    justify-content: center;
}

.settings-save-status {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    color: var(--admin-muted);
}

.settings-save-status[data-dirty="true"] {
    color: #B47A00;
}

.dark .settings-save-status[data-dirty="true"] {
    color: #FAB61A;
}

.settings-save-status svg {
    width: 15px;
    height: 15px;
}

.settings-pending-label {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    border-radius: 999px;
    padding: 5px 10px;
    font-size: 11px;
    font-weight: 600;
    color: var(--admin-muted);
    background: var(--admin-hover);
    border: 1px solid var(--admin-border);
    margin-top: 10px;
}

.settings-locked-field {
    opacity: .75;
    cursor: not-allowed;
}

.settings-source {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 16px;
    border: 1px solid var(--admin-border);
    border-radius: 12px;
}

.settings-source-badge {
    padding: 6px 11px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 600;
    background: var(--admin-accent-soft);
    color: var(--admin-text);
    white-space: nowrap;
}

.settings-feedback[hidden] {
    display: none !important;
}

.settings-feedback {
    position: fixed;
    bottom: 24px;
    right: 24px;
    z-index: 1000;
    max-width: 420px;
    padding: 16px 20px;
    background: var(--admin-surface);
    border: 1px solid var(--admin-border);
    border-left: 4px solid #22C55E;
    color: var(--admin-text);
    border-radius: 12px;
    box-shadow: 0 8px 30px rgba(0,0,0,.12);
    font-size: 13px;
    line-height: 1.6;
}

.settings-feedback[data-type="error"] {
    border-left-color: #EF4444;
}

.settings-feedback-inner {
    display: flex;
    align-items: flex-start;
    gap: 12px;
}

.settings-feedback button {
    border: 0;
    background: transparent;
    color: inherit;
    cursor: pointer;
    font-size: 20px;
    margin-left: auto;
}

.settings-saving-icon {
    animation: settings-spin .8s linear infinite;
}

@keyframes settings-spin {
    to {
        transform: rotate(360deg);
    }
}

@media (max-width: 1100px) {
    .settings-layout {
        grid-template-columns: minmax(0, 1fr);
    }

    .settings-sidebar {
        position: static;
    }

    .settings-navigation-card {
        display: none;
    }
}

@media (max-width: 640px) {
    .settings-field-grid {
        grid-template-columns: minmax(0, 1fr);
    }

    .settings-feedback {
        right: 12px;
        left: 12px;
        bottom: 12px;
        max-width: none;
    }

    .settings-toggle-row {
        gap: 16px;
    }

    .settings-section-header {
        gap: 12px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .settings-switch-track,
    .settings-switch-track::after {
        transition: none;
    }

    .settings-saving-icon {
        animation: none;
    }
}

</style>

<!-- ==========================================
     PAGE HEADING
=========================================== -->

<section class="admin-dashboard-heading">

    <div>

        <p class="admin-eyebrow">
            <?= e(APP_NAME) ?> · <?= e(at('system')) ?>
        </p>

        <h1 class="admin-page-title">
            <?= e(st('title')) ?>
        </h1>

        <p class="admin-page-description">
            <?= e(st('description')) ?>
        </p>

    </div>

</section>

<div class="admin-dev-notice">

    <i data-lucide="info"></i>

    <?= e(st('configuration_notice')) ?>

</div>

<?php if ($loadError): ?>

    <div class="admin-alert error">

        <?= e(st('load_failed')) ?>

    </div>

<?php endif; ?>

<!-- ==========================================
     SETTINGS FORM
=========================================== -->

<form
    id="system-settings-form"
    method="POST"
    action="<?= e(adminUrl('settings.php')
        . '?lang=' . urlencode($language)) ?>"
>

    <input
        type="hidden"
        name="csrf_token"
        value="<?= e(adminCsrfToken()) ?>"
    >

    <div class="settings-layout">

        <div class="settings-sections">

            <!-- ==================================
                 GENERAL SETTINGS
            =================================== -->

            <section
                id="general-settings"
                class="admin-card settings-section"
            >

                <div class="settings-section-header">

                    <div class="settings-section-icon">
                        <i data-lucide="globe"></i>
                    </div>

                    <div>

                        <h2 class="settings-section-title">
                            <?= e(st('general')) ?>
                        </h2>

                        <p class="settings-section-description">
                            <?= e(st('general_description')) ?>
                        </p>

                    </div>

                </div>

                <div class="settings-field-grid">

                    <div class="settings-full-width">

                        <label
                            class="admin-field-label"
                            for="system_name"
                        >
                            <?= e(st('system_name')) ?>
                        </label>

                        <input
                            type="text"
                            id="system_name"
                            name="system_name"
                            class="admin-input"
                            maxlength="150"
                            value="<?= e($settings['system_name']) ?>"
                            required
                        >

                    </div>

                    <div>

                        <label
                            class="admin-field-label"
                            for="system_acronym"
                        >
                            <?= e(st('system_acronym')) ?>
                        </label>

                        <input
                            type="text"
                            id="system_acronym"
                            name="system_acronym"
                            class="admin-input uppercase"
                            maxlength="20"
                            minlength="2"
                            value="<?= e($settings['system_acronym']) ?>"
                            required
                        >

                    </div>

                    <div>

                        <label
                            class="admin-field-label"
                            for="timezone"
                        >
                            <?= e(st('timezone')) ?>
                        </label>

                        <input
                            type="text"
                            id="timezone"
                            class="admin-input settings-locked-field"
                            value="<?= e($settings['timezone']) ?>"
                            readonly
                        >

                        <p class="admin-field-hint">
                            <?= e(st('locked')) ?>
                        </p>

                    </div>

                </div>

            </section>

            <!-- ==================================
                 APPEARANCE & LOCALIZATION
            =================================== -->

            <section
                id="appearance-settings"
                class="admin-card settings-section"
            >

                <div class="settings-section-header">

                    <div class="settings-section-icon">
                        <i data-lucide="palette"></i>
                    </div>

                    <div>

                        <h2 class="settings-section-title">
                            <?= e(st('appearance')) ?>
                        </h2>

                        <p class="settings-section-description">
                            <?= e(st('appearance_description')) ?>
                        </p>

                    </div>

                </div>

                <div class="settings-field-grid">

                    <div>

                        <label
                            class="admin-field-label"
                            for="default_language"
                        >
                            <?= e(st('default_language')) ?>
                        </label>

                        <select
                            id="default_language"
                            name="default_language"
                            class="admin-select"
                        >

                            <?php foreach ([
                                'en' => 'english',
                                'ms' => 'malay'
                            ] as $value => $label): ?>

                                <option
                                    value="<?= e($value) ?>"
                                    <?= $settings['default_language']
                                        === $value ? 'selected' : '' ?>
                                >
                                    <?= e(st($label)) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div>

                        <label
                            class="admin-field-label"
                            for="default_theme"
                        >
                            <?= e(st('default_theme')) ?>
                        </label>

                        <select
                            id="default_theme"
                            name="default_theme"
                            class="admin-select"
                        >

                            <?php foreach ([
                                'light',
                                'dark',
                                'system'
                            ] as $theme): ?>

                                <option
                                    value="<?= e($theme) ?>"
                                    <?= $settings['default_theme']
                                        === $theme ? 'selected' : '' ?>
                                >
                                    <?= e(st($theme)) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                </div>

                <div class="settings-notice">

                    <i data-lucide="info"></i>

                    <span>
                        <?= e(st('appearance_hint')) ?>
                    </span>

                </div>

            </section>

            <!-- ==================================
                 REGISTRATION SETTINGS
            =================================== -->

            <section
                id="registration-settings"
                class="admin-card settings-section"
            >

                <div class="settings-section-header">

                    <div class="settings-section-icon">
                        <i data-lucide="users-round"></i>
                    </div>

                    <div>

                        <h2 class="settings-section-title">
                            <?= e(st('registration')) ?>
                        </h2>

                        <p class="settings-section-description">
                            <?= e(st('registration_description')) ?>
                        </p>

                    </div>

                </div>

                <div class="settings-toggle-row">

                    <div>

                        <label
                            for="allow_registration"
                            class="settings-toggle-title"
                        >
                            <?= e(st('allow_registration')) ?>
                        </label>

                        <p class="settings-toggle-description">
                            <?= e(st('allow_registration_hint')) ?>
                        </p>

                        <span class="settings-pending-label">
                            <?= e(st('integration_pending')) ?>
                        </span>

                    </div>

                    <label class="settings-switch">

                        <input
                            type="checkbox"
                            id="allow_registration"
                            name="allow_registration"
                            value="1"
                            role="switch"
                            <?= $settings['allow_registration']
                                === '1' ? 'checked' : '' ?>
                        >

                        <span class="settings-switch-track"></span>

                    </label>

                </div>

                <div class="settings-notice">

                    <i data-lucide="info"></i>

                    <span>
                        <?= e(st('registration_pending')) ?>
                    </span>

                </div>

            </section>

            <!-- ==================================
                 ANALYTICS CONFIGURATION
            =================================== -->

            <section
                id="analytics-settings"
                class="admin-card settings-section"
            >

                <div class="settings-section-header">

                    <div class="settings-section-icon">
                        <i data-lucide="chart-no-axes-combined"></i>
                    </div>

                    <div>

                        <h2 class="settings-section-title">
                            <?= e(st('analytics')) ?>
                        </h2>

                        <p class="settings-section-description">
                            <?= e(st('analytics_description')) ?>
                        </p>

                    </div>

                </div>

                <div class="settings-source">

                    <div>

                        <p class="settings-toggle-title">
                            <?= e(st('analytics_mode')) ?>
                        </p>

                        <p class="settings-toggle-description">
                            <?= e(st('analytics_locked')) ?>
                        </p>

                    </div>

                    <span class="settings-source-badge">

                        <?= e(
                            st($settings['analytics_mode'])
                        ) ?>

                    </span>

                </div>

                <div class="settings-notice">

                    <i data-lucide="database"></i>

                    <span>
                        <?= e(st('live_hint')) ?>
                    </span>

                </div>

            </section>

            <!-- ==================================
                 MAINTENANCE MODE
            =================================== -->

            <section
                id="maintenance-settings"
                class="admin-card settings-section"
            >

                <div class="settings-section-header">

                    <div class="settings-section-icon">
                        <i data-lucide="wrench"></i>
                    </div>

                    <div>

                        <h2 class="settings-section-title">
                            <?= e(st('maintenance')) ?>
                        </h2>

                        <p class="settings-section-description">
                            <?= e(st('maintenance_description')) ?>
                        </p>

                    </div>

                </div>

                <div class="settings-toggle-row">

                    <div>

                        <label
                            for="maintenance_mode"
                            class="settings-toggle-title"
                        >
                            <?= e(st('maintenance_mode')) ?>
                        </label>

                        <p class="settings-toggle-description">
                            <?= e(st('maintenance_hint')) ?>
                        </p>

                        <span class="settings-pending-label">
                            <?= e(st('integration_pending')) ?>
                        </span>

                    </div>

                    <label class="settings-switch">

                        <input
                            type="checkbox"
                            id="maintenance_mode"
                            name="maintenance_mode"
                            value="1"
                            role="switch"
                            <?= $settings['maintenance_mode']
                                === '1' ? 'checked' : '' ?>
                        >

                        <span class="settings-switch-track"></span>

                    </label>

                </div>

            </section>

        </div>

        <!-- ======================================
             SETTINGS SIDEBAR
        ======================================= -->

        <aside class="settings-sidebar">

            <section class="admin-card settings-navigation-card">

                <p class="admin-eyebrow mb-4">
                    <?= e(st('title')) ?>
                </p>

                <nav class="settings-nav">

                    <?php

                    $navigation = [
                        [
                            'general-settings',
                            'general',
                            'globe'
                        ],
                        [
                            'appearance-settings',
                            'appearance',
                            'palette'
                        ],
                        [
                            'registration-settings',
                            'registration',
                            'users-round'
                        ],
                        [
                            'analytics-settings',
                            'analytics',
                            'chart-no-axes-combined'
                        ],
                        [
                            'maintenance-settings',
                            'maintenance',
                            'wrench'
                        ]
                    ];

                    ?>

                    <?php foreach (
                        $navigation as [$id, $label, $icon]
                    ): ?>

                        <a
                            href="#<?= e($id) ?>"
                            data-settings-nav
                            class="<?= $id === 'general-settings'
                                ? 'active' : '' ?>"
                        >

                            <i data-lucide="<?= e($icon) ?>"></i>

                            <?= e(st($label)) ?>

                        </a>

                    <?php endforeach; ?>

                </nav>

            </section>

            <!-- SAVE ACTIONS -->

            <section class="admin-card settings-save-card">

                <div
                    id="settings-save-status"
                    class="settings-save-status"
                    data-dirty="false"
                    aria-live="polite"
                >

                    <i data-lucide="check-circle-2"></i>

                    <span id="settings-status-text">

                        <?= e(st('all_saved')) ?>

                    </span>

                </div>

                <button
                    type="submit"
                    id="settings-save-button"
                    class="admin-btn admin-btn-primary"
                    disabled
                >

                    <i data-lucide="save"></i>

                    <span id="settings-save-label">
                        <?= e(st('save')) ?>
                    </span>

                </button>

                <button
                    type="button"
                    id="settings-discard-button"
                    class="admin-btn"
                    disabled
                >

                    <i data-lucide="rotate-ccw"></i>

                    <?= e(st('discard')) ?>

                </button>

                <div class="border-t border-black/10 pt-4 dark:border-white/10">

                    <p class="admin-muted text-xs">

                        <?= e(st('last_updated')) ?>

                    </p>

                    <p
                        id="settings-last-updated"
                        class="mt-2 text-xs font-medium"
                    >

                        <?= e(
                            $lastUpdated
                            ?? st('not_available')
                        ) ?>

                    </p>

                </div>

            </section>

        </aside>

    </div>

</form>

<!-- ==========================================
     FEEDBACK NOTIFICATION
=========================================== -->

<div
    id="settings-feedback"
    class="settings-feedback"
    role="status"
    aria-live="polite"
    hidden
>

    <div class="settings-feedback-inner">

        <span id="settings-feedback-message"></span>

        <button
            type="button"
            id="settings-feedback-close"
            aria-label="Close"
        >
            &times;
        </button>

    </div>

</div>

<!-- ==========================================
     JAVASCRIPT CONFIGURATION
=========================================== -->

<script
    type="application/json"
    id="settings-config-data"
>
<?= json_encode([
    'loadError' => $loadError,

    'settings' => $settings,

    'translations' => [
        'save' => st('save'),
        'saving' => st('saving'),
        'saved' => st('saved'),
        'allSaved' => st('all_saved'),
        'unsaved' => st('unsaved'),
        'discardConfirm' => st('discard_confirm'),
        'saveFailed' => st('save_failed'),
        'notAvailable' => st('not_available')
    ]
], JSON_HEX_TAG
    | JSON_HEX_AMP
    | JSON_HEX_APOS
    | JSON_HEX_QUOT
    | JSON_INVALID_UTF8_SUBSTITUTE) ?>
</script>

<script
    src="<?= e(adminAsset('js/admin/settings.js')) ?>"
    defer
></script>

<?php require __DIR__ . '/includes/footer.php'; ?>
