<?php

declare(strict_types=1);

// ==========================================
// FCNFLS - Admin Initialization
// ==========================================

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/auth.php';

adminRequireAccess();

// Application paths
$adminBaseUrl = $baseUrl . 'admin/';
$adminAssetsUrl = $baseUrl . 'assets/';

// Current admin page
$currentAdminPage = basename(
    $_SERVER['SCRIPT_NAME'] ?? 'index.php',
    '.php'
);

// Admin translation dictionary
$adminTranslations = [

    'en' => [
        'admin_console' => 'Admin Console',
        'workspace' => 'Workspace',
        'management' => 'Management',
        'insights' => 'Insights',
        'system' => 'System',

        'dashboard' => 'Dashboard',
        'facilities' => 'Facilities',
        'users' => 'Users',
        'analytics' => 'Data Analytics',
        'reports' => 'Reports',
        'activity_logs' => 'Activity Logs',
        'settings' => 'Settings',
        'profile' => 'My Profile',
        'road' => 'Add/Edit Route',

        'view_website' => 'View Website',
        'administrator' => 'Administrator',

        'dashboard_title' => 'Dashboard Overview',
        'dashboard_description' =>
            'Monitor and manage your campus navigation system.',

        'total_facilities' => 'Total Facilities',
        'total_floors' => 'Total Floors',
        'total_users' => 'Total Users',
        'total_searches' => 'Total Searches',

        'actual_records' => 'Database records',
        'pending_analytics' => 'Pending analytics',

        'facility_distribution' => 'Facility Distribution',
        'facility_categories' => 'Facility Categories',
        'system_information' => 'System Information',

        'database' => 'Database',
        'connected' => 'Connected',
        'environment' => 'Environment',
        'development' => 'Development',
        'analytics_mode' => 'Analytics Mode',
        'demo_mode' => 'Demo Mode',
        'version' => 'Version',
        'level' => 'Level',

        'development_notice' =>
            'Local development mode. Authentication is not yet integrated.',

        'coming_soon' => 'Module under development.',
        'footer_text' => APP_NAME . ' Administration System',
        'toggle_theme' => 'Toggle colour theme',
        'toggle_sidebar' => 'Toggle sidebar',

        'type_lecture' => 'Lecture Rooms',
        'type_lab' => 'Laboratories',
        'type_research_lab' => 'Research Laboratories',
        'type_studio' => 'Studios',
        'type_meeting' => 'Meeting Rooms',
        'type_common_area' => 'Common Areas',
        'type_recreation' => 'Recreation',
        'type_toilet' => 'Toilets',
        'type_surau' => 'Prayer Rooms',
        'type_other' => 'Others',
    ],

    'ms' => [
        'admin_console' => 'Konsol Pentadbir',
        'workspace' => 'Ruang Kerja',
        'management' => 'Pengurusan',
        'insights' => 'Analisis',
        'system' => 'Sistem',

        'dashboard' => 'Papan Pemuka',
        'facilities' => 'Fasiliti',
        'users' => 'Pengguna',
        'analytics' => 'Analitik Data',
        'reports' => 'Laporan',
        'activity_logs' => 'Log Aktiviti',
        'settings' => 'Tetapan',
        'profile' => 'Profil Saya',
        'road' => 'Tambah/Edit Laluan',

        'view_website' => 'Lihat Laman Web',
        'administrator' => 'Pentadbir',

        'dashboard_title' => 'Gambaran Keseluruhan',
        'dashboard_description' =>
            'Pantau dan urus sistem navigasi kampus anda.',

        'total_facilities' => 'Jumlah Fasiliti',
        'total_floors' => 'Jumlah Aras',
        'total_users' => 'Jumlah Pengguna',
        'total_searches' => 'Jumlah Carian',

        'actual_records' => 'Rekod pangkalan data',
        'pending_analytics' => 'Analitik belum tersedia',

        'facility_distribution' => 'Taburan Fasiliti',
        'facility_categories' => 'Kategori Fasiliti',
        'system_information' => 'Maklumat Sistem',

        'database' => 'Pangkalan Data',
        'connected' => 'Disambungkan',
        'environment' => 'Persekitaran',
        'development' => 'Pembangunan',
        'analytics_mode' => 'Mod Analitik',
        'demo_mode' => 'Mod Demonstrasi',
        'version' => 'Versi',
        'level' => 'Aras',

        'development_notice' =>
            'Mod pembangunan tempatan. Pengesahan pengguna belum diintegrasikan.',

        'coming_soon' => 'Modul sedang dibangunkan.',
        'footer_text' => 'Sistem Pentadbiran ' . APP_NAME,
        'toggle_theme' => 'Tukar tema warna',
        'toggle_sidebar' => 'Tukar paparan menu',

        'type_lecture' => 'Bilik Kuliah',
        'type_lab' => 'Makmal',
        'type_research_lab' => 'Makmal Penyelidikan',
        'type_studio' => 'Studio',
        'type_meeting' => 'Bilik Mesyuarat',
        'type_common_area' => 'Ruang Umum',
        'type_recreation' => 'Rekreasi',
        'type_toilet' => 'Tandas',
        'type_surau' => 'Surau',
        'type_other' => 'Lain-lain',
    ],

];

// Admin translation helper
function at(string $key): string
{
    global $adminTranslations, $language;

    return $adminTranslations[$language][$key]
        ?? $adminTranslations['en'][$key]
        ?? $key;
}

// Admin URL helper
function adminUrl(string $path = ''): string
{
    global $adminBaseUrl;

    return $adminBaseUrl . ltrim($path, '/');
}

// Admin asset URL helper
function adminAsset(string $path): string
{
    global $adminAssetsUrl;

    return $adminAssetsUrl . ltrim($path, '/');
}

// Active page helper
function adminIsActive(string $page): bool
{
    global $currentAdminPage;

    return $currentAdminPage === basename($page);
}