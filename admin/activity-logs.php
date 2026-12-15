<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

// ==========================================
// TRANSLATIONS
// ==========================================

$logTranslations = [
    'title' => [
        'Activity Logs',
        'Log Aktiviti'
    ],
    'description' => [
        'Monitor and track administrative activities across the system.',
        'Pantau dan jejaki aktiviti pentadbiran dalam sistem.'
    ],
    'total_activities' => [
        'Total Activities',
        'Jumlah Aktiviti'
    ],
    'today_activities' => [
        "Today's Activities",
        'Aktiviti Hari Ini'
    ],
    'create_actions' => [
        'Create Actions',
        'Tindakan Cipta'
    ],
    'update_actions' => [
        'Update Actions',
        'Tindakan Kemas Kini'
    ],
    'filters' => [
        'Activity Filters',
        'Penapis Aktiviti'
    ],
    'search' => [
        'Search',
        'Carian'
    ],
    'search_placeholder' => [
        'Search descriptions or usernames...',
        'Cari penerangan atau nama pengguna...'
    ],
    'module' => [
        'Module',
        'Modul'
    ],
    'action' => [
        'Action',
        'Tindakan'
    ],
    'all_modules' => [
        'All Modules',
        'Semua Modul'
    ],
    'all_actions' => [
        'All Actions',
        'Semua Tindakan'
    ],
    'date_from' => [
        'Start Date',
        'Tarikh Mula'
    ],
    'date_to' => [
        'End Date',
        'Tarikh Akhir'
    ],
    'sort' => [
        'Sort By',
        'Susun Mengikut'
    ],
    'newest' => [
        'Newest First',
        'Terbaharu Dahulu'
    ],
    'oldest' => [
        'Oldest First',
        'Terlama Dahulu'
    ],
    'per_page' => [
        'Records Per Page',
        'Rekod Setiap Halaman'
    ],
    'apply' => [
        'Apply Filters',
        'Gunakan Penapis'
    ],
    'reset' => [
        'Reset',
        'Tetapkan Semula'
    ],
    'history' => [
        'Activity History',
        'Sejarah Aktiviti'
    ],
    'history_description' => [
        'A chronological record of administrative actions.',
        'Rekod kronologi tindakan pentadbiran.'
    ],
    'id' => [
        'Log ID',
        'ID Log'
    ],
    'administrator' => [
        'Administrator',
        'Pentadbir'
    ],
    'unassigned' => [
        'Unassigned Actor',
        'Pelaku Tidak Ditetapkan'
    ],
    'activity_description' => [
        'Description',
        'Penerangan'
    ],
    'date_time' => [
        'Date & Time',
        'Tarikh & Masa'
    ],
    'records' => [
        'Records',
        'Rekod'
    ],
    'showing' => [
        'Showing',
        'Memaparkan'
    ],
    'of' => [
        'of',
        'daripada'
    ],
    'previous' => [
        'Previous',
        'Sebelumnya'
    ],
    'next' => [
        'Next',
        'Seterusnya'
    ],
    'no_records' => [
        'No activities found.',
        'Tiada aktiviti dijumpai.'
    ],
    'no_records_description' => [
        'Try changing the filters or perform an administrative action.',
        'Cuba ubah penapis atau lakukan tindakan pentadbiran.'
    ],
    'audit_notice' => [
        'Activity logs are read-only to preserve the integrity of the audit trail.',
        'Log aktiviti hanya boleh dibaca bagi mengekalkan integriti jejak audit.'
    ],
    'live_data' => [
        'Live Data',
        'Data Sebenar'
    ],
    'loading' => [
        'Loading activities...',
        'Memuatkan aktiviti...'
    ],
    'load_error' => [
        'Unable to load activity logs.',
        'Log aktiviti tidak dapat dimuatkan.'
    ],
    'invalid_date' => [
        'Please select a valid date range.',
        'Sila pilih julat tarikh yang sah.'
    ],
    'refresh' => [
        'Refresh',
        'Muat Semula'
    ],
    'module_facilities' => [
        'Facilities',
        'Fasiliti'
    ],
    'module_users' => [
        'Users',
        'Pengguna'
    ],
    'module_reports' => [
        'Reports',
        'Laporan'
    ],
    'module_settings' => [
        'Settings',
        'Tetapan'
    ],
    'module_profile' => [
        'Profile',
        'Profil'
    ],
    'module_auth' => [
        'Authentication',
        'Pengesahan'
    ],
    'module_analytics' => [
        'Analytics',
        'Analitik'
    ],
    'action_create' => [
        'Create',
        'Cipta'
    ],
    'action_update' => [
        'Update',
        'Kemas Kini'
    ],
    'action_delete' => [
        'Delete',
        'Padam'
    ],
    'action_activate' => [
        'Activate',
        'Aktifkan'
    ],
    'action_deactivate' => [
        'Deactivate',
        'Nyahaktifkan'
    ],
    'action_login' => [
        'Login',
        'Log Masuk'
    ],
    'action_logout' => [
        'Logout',
        'Log Keluar'
    ],
    'action_export' => [
        'Export',
        'Eksport'
    ],
    'action_failed_login' => ['Failed Login', 'Log Masuk Gagal'],
    'action_download' => [
        'Download',
        'Muat Turun'
    ]
];

function al(string $key): string
{
    global $logTranslations, $language;

    return $logTranslations[$key][
        $language === 'ms' ? 1 : 0
    ] ?? $key;
}

$adminPageTitle = al('title');

// ==========================================
// HELPER FUNCTIONS
// ==========================================

function logInput(
    string $key,
    string $default = ''
): string {
    $value = $_GET[$key] ?? $default;

    return is_string($value)
        ? trim($value)
        : $default;
}

function logModuleName(string $module): string
{
    $key = 'module_' . strtolower($module);

    $translated = al($key);

    return $translated === $key
        ? ucwords(str_replace('_', ' ', $module))
        : $translated;
}

function logActionName(string $action): string
{
    $key = 'action_' . strtolower($action);

    $translated = al($key);

    return $translated === $key
        ? strtoupper($action)
        : $translated;
}

function logActionClass(string $action): string
{
    return match (strtoupper($action)) {

        'CREATE',
        'ACTIVATE',
        'LOGIN' => 'log-badge-green',

        'UPDATE',
        'EXPORT',
        'DOWNLOAD' => 'log-badge-blue',

        'DEACTIVATE',
        'LOGOUT' => 'log-badge-orange',

        'DELETE',
        'FAILED_LOGIN' => 'log-badge-red',

        default => 'log-badge-neutral'
    };
}

function logActionIcon(string $action): string
{
    return match (strtoupper($action)) {

        'CREATE' => 'plus-circle',
        'UPDATE' => 'pencil',
        'DELETE' => 'trash-2',
        'ACTIVATE' => 'check-circle',
        'DEACTIVATE' => 'ban',
        'LOGIN' => 'log-in',
        'LOGOUT' => 'log-out',
        'EXPORT',
        'DOWNLOAD' => 'download',

        default => 'activity'
    };
}

function logValidDate(string $date): bool
{
    if ($date === '') {
        return true;
    }

    $parsed = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $date
    );

    return $parsed !== false
        && $parsed->format('Y-m-d') === $date
        && $date >= '1000-01-01'
        && $date <= '9998-12-31';
}

function logUrl(array $overrides = []): string
{
    global $filters, $language;

    $parameters = array_merge(
        $filters,
        $overrides
    );

    $parameters['lang'] = $language;

    unset($parameters['ajax']);

    return adminUrl('activity-logs.php')
        . '?'
        . http_build_query($parameters);
}

// ==========================================
// DEFAULT FILTERS
// ==========================================

$filters = [
    'q' => substr(logInput('q'), 0, 200),
    'module' => logInput('module', 'all'),
    'action' => logInput('action', 'all'),
    'date_from' => logInput('date_from'),
    'date_to' => logInput('date_to'),
    'sort' => logInput('sort', 'newest'),
    'per_page' => logInput('per_page', '10'),
    'page' => logInput('page', '1')
];

$isAjax = logInput('ajax') === '1';

if (!in_array(
    $filters['sort'],
    ['newest', 'oldest'],
    true
)) {
    $filters['sort'] = 'newest';
}

if (!in_array(
    $filters['per_page'],
    ['10', '25', '50'],
    true
)) {
    $filters['per_page'] = '10';
}

$perPage = (int) $filters['per_page'];

$page = max(
    1,
    (int) $filters['page']
);

// ==========================================
// DEFAULT VARIABLES
// ==========================================

$error = null;

$modules = [];
$actions = [];
$logs = [];

$totalRecords = 0;
$totalPages = 1;

$fromRecord = 0;
$toRecord = 0;

$statistics = [
    'total' => 0,
    'today' => 0,
    'creates' => 0,
    'updates' => 0
];

// ==========================================
// LOAD ACTIVITY LOGS
// ==========================================

try {

    // ======================================
    // AVAILABLE MODULES
    // ======================================

    $modules = $pdo->query(
        "SELECT DISTINCT module
         FROM admin_activity_logs
         WHERE module IS NOT NULL
           AND module <> ''
         ORDER BY module ASC"
    )->fetchAll(PDO::FETCH_COLUMN);

    // ======================================
    // AVAILABLE ACTIONS
    // ======================================

    $actions = $pdo->query(
        "SELECT DISTINCT action
         FROM admin_activity_logs
         WHERE action IS NOT NULL
           AND action <> ''
         ORDER BY action ASC"
    )->fetchAll(PDO::FETCH_COLUMN);

    // ======================================
    // VALIDATE FILTERS
    // ======================================

    if (!in_array(
        $filters['module'],
        array_merge(['all'], $modules),
        true
    )) {
        $filters['module'] = 'all';
    }

    if (!in_array(
        $filters['action'],
        array_merge(['all'], $actions),
        true
    )) {
        $filters['action'] = 'all';
    }

    // ======================================
    // GLOBAL STATISTICS
    // ======================================

    $statistics = $pdo->query(
        "SELECT
            COUNT(*) AS total,

            COALESCE(SUM(
                CASE
                    WHEN created_at >= CURRENT_DATE()
                    AND created_at <
                        CURRENT_DATE() + INTERVAL 1 DAY
                    THEN 1
                    ELSE 0
                END
            ), 0) AS today,

            COALESCE(SUM(
                CASE
                    WHEN UPPER(action) = 'CREATE'
                    THEN 1
                    ELSE 0
                END
            ), 0) AS creates,

            COALESCE(SUM(
                CASE
                    WHEN UPPER(action) = 'UPDATE'
                    THEN 1
                    ELSE 0
                END
            ), 0) AS updates

         FROM admin_activity_logs"
    )->fetch(PDO::FETCH_ASSOC);

    // ======================================
    // DATE VALIDATION
    // ======================================

    if (
        !logValidDate($filters['date_from']) ||
        !logValidDate($filters['date_to']) ||
        (
            $filters['date_from'] !== '' &&
            $filters['date_to'] !== '' &&
            $filters['date_from'] > $filters['date_to']
        )
    ) {

        $error = 'invalid_date';
    }

    // ======================================
    // BUILD QUERY CONDITIONS
    // ======================================

    if ($error === null) {

        $conditions = [];
        $parameters = [];

        // SEARCH

        if ($filters['q'] !== '') {

            $conditions[] = "(
                l.description LIKE :search_description
                OR u.username LIKE :search_username
                OR l.module LIKE :search_module
                OR l.action LIKE :search_action
                OR CAST(l.log_id AS CHAR) = :search_id
            )";

            $keyword = '%' . $filters['q'] . '%';

            $parameters['search_description'] = $keyword;
            $parameters['search_username'] = $keyword;
            $parameters['search_module'] = $keyword;
            $parameters['search_action'] = $keyword;
            $parameters['search_id'] = $filters['q'];
        }

        // MODULE FILTER

        if ($filters['module'] !== 'all') {

            $conditions[] = 'l.module = :module';

            $parameters['module'] =
                $filters['module'];
        }

        // ACTION FILTER

        if ($filters['action'] !== 'all') {

            $conditions[] = 'l.action = :action';

            $parameters['action'] =
                $filters['action'];
        }

        // START DATE

        if ($filters['date_from'] !== '') {

            $conditions[] =
                'l.created_at >= :date_from';

            $parameters['date_from'] =
                $filters['date_from']
                . ' 00:00:00';
        }

        // END DATE

        if ($filters['date_to'] !== '') {

            $nextDay = new DateTimeImmutable(
                $filters['date_to']
            );

            $nextDay = $nextDay->modify('+1 day');

            $conditions[] =
                'l.created_at < :date_to';

            $parameters['date_to'] =
                $nextDay->format('Y-m-d')
                . ' 00:00:00';
        }

        $where = $conditions
            ? ' WHERE ' . implode(' AND ', $conditions)
            : '';

        $fromSql = "
            FROM admin_activity_logs l

            LEFT JOIN users u
                ON u.user_id = l.user_id

            {$where}
        ";

        // ==================================
        // COUNT MATCHING RECORDS
        // ==================================

        $countStatement = $pdo->prepare(
            "SELECT COUNT(*) {$fromSql}"
        );

        $countStatement->execute($parameters);

        $totalRecords = (int)
            $countStatement->fetchColumn();

        // ==================================
        // PAGINATION
        // ==================================

        $totalPages = max(
            1,
            (int) ceil($totalRecords / $perPage)
        );

        $page = min($page, $totalPages);

        $filters['page'] = (string) $page;

        $offset = ($page - 1) * $perPage;

        // ==================================
        // SORTING
        // ==================================

        $orderBy = $filters['sort'] === 'oldest'
            ? 'l.created_at ASC, l.log_id ASC'
            : 'l.created_at DESC, l.log_id DESC';

        // ==================================
        // FETCH ACTIVITY RECORDS
        // ==================================

        $sql = "
            SELECT
                l.log_id,
                l.user_id,
                l.action,
                l.module,
                l.description,
                l.created_at,
                u.username

            {$fromSql}

            ORDER BY {$orderBy}

            LIMIT {$perPage}

            OFFSET {$offset}
        ";

        $statement = $pdo->prepare($sql);

        $statement->execute($parameters);

        $logs = $statement->fetchAll(
            PDO::FETCH_ASSOC
        );

        $fromRecord = $totalRecords > 0
            ? $offset + 1
            : 0;

        $toRecord = min(
            $offset + count($logs),
            $totalRecords
        );
    }

} catch (Throwable $exception) {

    error_log(
        'Activity Logs Error: '
        . $exception->getMessage()
    );

    $error = 'load_error';

    $logs = [];
}

// ==========================================
// SUMMARY CARDS
// ==========================================

$summaryCards = [
    [
        'label' => al('total_activities'),
        'value' => $statistics['total'],
        'icon' => 'activity'
    ],
    [
        'label' => al('today_activities'),
        'value' => $statistics['today'],
        'icon' => 'calendar-days'
    ],
    [
        'label' => al('create_actions'),
        'value' => $statistics['creates'],
        'icon' => 'plus-circle'
    ],
    [
        'label' => al('update_actions'),
        'value' => $statistics['updates'],
        'icon' => 'pencil'
    ]
];

// ==========================================
// RENDER ACTIVITY RESULTS
// ==========================================

ob_start();

?>

<div id="activity-results-content">

    <!-- SUMMARY CARDS -->

    <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">

        <?php foreach ($summaryCards as $card): ?>

            <article class="admin-card">

                <div class="admin-stat-icon">

                    <i data-lucide="<?= e($card['icon']) ?>"></i>

                </div>

                <p class="admin-muted text-sm mt-4">

                    <?= e($card['label']) ?>

                </p>

                <h2 class="admin-stat-value">

                    <?= number_format((int) $card['value']) ?>

                </h2>

            </article>

        <?php endforeach; ?>

    </section>

    <!-- ERROR MESSAGE -->

    <?php if ($error !== null): ?>

        <div class="admin-alert error" role="alert">

            <?= e(al($error)) ?>

        </div>

    <?php endif; ?>

    <!-- ACTIVITY HISTORY -->

    <section class="admin-card">

        <div class="admin-card-header log-table-heading">

            <div>

                <h2 class="admin-card-title">

                    <?= e(al('history')) ?>

                </h2>

                <p class="admin-card-description mt-2">

                    <?= e(al('history_description')) ?>

                </p>

            </div>

            <div class="log-heading-actions">

                <span class="admin-category-tag">

                    <?= number_format($totalRecords) ?>

                    <?= e(al('records')) ?>

                </span>

                <a
                    href="<?= e(logUrl()) ?>"
                    data-log-ajax
                    class="admin-btn admin-btn-sm"
                    title="<?= e(al('refresh')) ?>"
                    aria-label="<?= e(al('refresh')) ?>"
                >

                    <i data-lucide="refresh-cw"></i>

                </a>

            </div>

        </div>

        <!-- ACTIVITY TABLE -->

        <div class="admin-table-wrapper mt-5">

            <table class="admin-table log-table">

                <thead>

                    <tr>

                        <th><?= e(al('id')) ?></th>

                        <th><?= e(al('administrator')) ?></th>

                        <th><?= e(al('action')) ?></th>

                        <th><?= e(al('module')) ?></th>

                        <th><?= e(al('activity_description')) ?></th>

                        <th><?= e(al('date_time')) ?></th>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($logs as $log): ?>

                        <?php

                        $username = $log['username']
                            ?: al('unassigned');

                        $dateTime = new DateTimeImmutable(
                            $log['created_at']
                        );

                        ?>

                        <tr>

                            <!-- LOG ID -->

                            <td>

                                <span class="log-id">

                                    #<?= (int) $log['log_id'] ?>

                                </span>

                            </td>

                            <!-- ADMINISTRATOR -->

                            <td>

                                <div class="log-actor">

                                    <span class="log-avatar">

                                        <i data-lucide="user-round"></i>

                                    </span>

                                    <div>

                                        <p class="log-actor-name">

                                            <?= e($username) ?>

                                        </p>

                                        <?php if ($log['user_id'] !== null): ?>

                                            <p class="admin-muted text-xs">

                                                ID: <?= (int) $log['user_id'] ?>

                                            </p>

                                        <?php endif; ?>

                                    </div>

                                </div>

                            </td>

                            <!-- ACTION -->

                            <td>

                                <span class="log-badge <?= e(
                                    logActionClass($log['action'])
                                ) ?>">

                                    <i data-lucide="<?= e(
                                        logActionIcon($log['action'])
                                    ) ?>"></i>

                                    <?= e(
                                        logActionName($log['action'])
                                    ) ?>

                                </span>

                            </td>

                            <!-- MODULE -->

                            <td>

                                <span class="admin-category-tag">

                                    <?= e(
                                        logModuleName($log['module'])
                                    ) ?>

                                </span>

                            </td>

                            <!-- DESCRIPTION -->

                            <td class="log-description">

                                <?= e(
                                    (string) ($log['description'] ?? '')
                                ) ?>

                            </td>

                            <!-- DATE AND TIME -->

                            <td class="log-date">

                                <p>

                                    <?= e($dateTime->format('d/m/Y')) ?>

                                </p>

                                <p class="admin-muted text-xs mt-1">

                                    <?= e($dateTime->format('h:i:s A')) ?>

                                </p>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (!$logs): ?>

                        <tr>

                            <td colspan="6">

                                <div class="admin-empty-state log-empty">

                                    <i data-lucide="history"></i>

                                    <strong>

                                        <?= e(
                                            $error !== null
                                                ? al($error)
                                                : al('no_records')
                                        ) ?>

                                    </strong>

                                    <?php if ($error === null): ?>

                                        <p class="admin-muted text-xs">

                                            <?= e(al('no_records_description')) ?>

                                        </p>

                                    <?php endif; ?>

                                </div>

                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <!-- PAGINATION -->

        <div class="admin-pagination">

            <p class="admin-muted text-xs">

                <?= e(al('showing')) ?>

                <?= number_format($fromRecord) ?>

                –

                <?= number_format($toRecord) ?>

                <?= e(al('of')) ?>

                <?= number_format($totalRecords) ?>

                <?= e(al('records')) ?>

            </p>

            <?php if ($totalPages > 1): ?>

                <div class="admin-page-links">

                    <!-- PREVIOUS -->

                    <?php if ($page > 1): ?>

                        <a
                            href="<?= e(logUrl([
                                'page' => $page - 1
                            ])) ?>"
                            data-log-ajax
                            class="admin-page-link"
                            aria-label="<?= e(al('previous')) ?>"
                        >

                            <i data-lucide="chevron-left"></i>

                        </a>

                    <?php endif; ?>

                    <!-- PAGE NUMBERS -->

                    <?php

                    $pageNumbers = array_unique(
                        array_merge(
                            [1],
                            range(
                                max(1, $page - 2),
                                min($totalPages, $page + 2)
                            ),
                            [$totalPages]
                        )
                    );

                    sort($pageNumbers);

                    $lastPageNumber = 0;

                    ?>

                    <?php foreach ($pageNumbers as $number): ?>

                        <?php if (
                            $lastPageNumber > 0 &&
                            $number - $lastPageNumber > 1
                        ): ?>

                            <span class="admin-muted px-2">

                                ...

                            </span>

                        <?php endif; ?>

                        <a
                            href="<?= e(logUrl([
                                'page' => $number
                            ])) ?>"
                            data-log-ajax
                            class="admin-page-link <?= $number === $page
                                ? 'active'
                                : '' ?>"
                            <?= $number === $page
                                ? 'aria-current="page"'
                                : '' ?>
                        >

                            <?= $number ?>

                        </a>

                        <?php $lastPageNumber = $number; ?>

                    <?php endforeach; ?>

                    <!-- NEXT -->

                    <?php if ($page < $totalPages): ?>

                        <a
                            href="<?= e(logUrl([
                                'page' => $page + 1
                            ])) ?>"
                            data-log-ajax
                            class="admin-page-link"
                            aria-label="<?= e(al('next')) ?>"
                        >

                            <i data-lucide="chevron-right"></i>

                        </a>

                    <?php endif; ?>

                </div>

            <?php endif; ?>

        </div>

    </section>

</div>

<?php

$resultsHtml = ob_get_clean();

// ==========================================
// AJAX RESPONSE
// ==========================================

if ($isAjax) {

    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');

    if ($error !== null) {

        http_response_code(
            $error === 'invalid_date' ? 422 : 500
        );

        echo json_encode([
            'success' => false,
            'message' => al($error)
        ], JSON_INVALID_UTF8_SUBSTITUTE);

        exit;
    }

    echo json_encode([
        'success' => true,
        'html' => $resultsHtml,
        'filters' => $filters
    ], JSON_INVALID_UTF8_SUBSTITUTE);

    exit;
}

// ==========================================
// PAGE HEADER
// ==========================================

require __DIR__ . '/includes/header.php';

?>

<style>

.log-filter-grid {
    display: grid;
    grid-template-columns:
        minmax(220px, 2fr)
        repeat(2, minmax(140px, 1fr));
    gap: 16px;
}

.log-secondary-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
    margin-top: 16px;
}

.log-filter-grid .admin-select,
.log-secondary-grid .admin-select {
    width: 100%;
}

.log-search-wrapper {
    position: relative;
}

.log-search-wrapper > svg,
.log-search-wrapper > i {
    position: absolute;
    top: 50%;
    left: 13px;
    transform: translateY(-50%);
    width: 17px;
    height: 17px;
    color: var(--admin-muted);
    pointer-events: none;
}

.log-search-wrapper .admin-input {
    padding-left: 40px;
}

.log-filter-actions {
    display: flex;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 24px;
}

.log-table-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
}

.log-heading-actions {
    display: flex;
    align-items: center;
    gap: 10px;
}

.log-table {
    min-width: 950px;
}

.log-id {
    color: var(--admin-muted);
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
}

.log-actor {
    display: flex;
    align-items: center;
    gap: 10px;
}

.log-avatar {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    background: var(--admin-hover);
    color: var(--admin-muted);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.log-avatar svg {
    width: 17px;
    height: 17px;
}

.log-actor-name {
    font-size: 12px;
    font-weight: 600;
    overflow-wrap: anywhere;
}

.log-description {
    min-width: 220px;
    max-width: 400px;
    line-height: 1.7;
    overflow-wrap: anywhere;
}

.log-date {
    white-space: nowrap;
    font-size: 12px;
}

.log-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 6px 10px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}

.log-badge svg {
    width: 13px;
    height: 13px;
}

.log-badge-green {
    background: #DCFCE7;
    color: #166534;
}

.log-badge-blue {
    background: #DBEAFE;
    color: #1D4ED8;
}

.log-badge-orange {
    background: #FFEDD5;
    color: #9A3412;
}

.log-badge-red {
    background: #FEE2E2;
    color: #B91C1C;
}

.log-badge-neutral {
    background: var(--admin-hover);
    color: var(--admin-muted);
}

html.dark .log-badge-green {
    background: #163525;
    color: #86EFAC;
}

html.dark .log-badge-blue {
    background: #172C49;
    color: #93C5FD;
}

html.dark .log-badge-orange {
    background: #402A17;
    color: #FDBA74;
}

html.dark .log-badge-red {
    background: #401D23;
    color: #FCA5A5;
}

.log-empty {
    min-height: 200px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    gap: 10px;
    text-align: center;
}

.log-empty > svg {
    width: 32px;
    height: 32px;
    color: var(--admin-muted);
}

#activity-results {
    transition: opacity .18s ease;
}

#activity-results.is-loading {
    opacity: .55;
    pointer-events: none;
}

#activity-error[hidden],
#activity-loading[hidden] {
    display: none !important;
}

.log-loading {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    color: var(--admin-muted);
    margin-right: auto;
}

.log-spinner {
    width: 16px;
    height: 16px;
    border: 2px solid var(--admin-border);
    border-top-color: #FAB61A;
    border-radius: 50%;
    animation: log-spin .7s linear infinite;
}

@keyframes log-spin {
    to {
        transform: rotate(360deg);
    }
}

@media (max-width: 1200px) {

    .log-filter-grid,
    .log-secondary-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

}

@media (max-width: 640px) {

    .log-filter-grid,
    .log-secondary-grid {
        grid-template-columns: 1fr;
    }

    .log-filter-actions .admin-btn {
        flex: 1;
    }

    .log-loading {
        width: 100%;
    }

}

@media (prefers-reduced-motion: reduce) {

    #activity-results {
        transition: none;
    }

    .log-spinner {
        animation: none;
    }

}

</style>

<!-- ======================================
     PAGE HEADING
======================================= -->

<section class="admin-dashboard-heading">

    <div>

        <p class="admin-eyebrow">

            <?= e(APP_NAME) ?> · <?= e(at('system')) ?>

        </p>

        <h1 class="admin-page-title">

            <?= e(al('title')) ?>

        </h1>

        <p class="admin-page-description">

            <?= e(al('description')) ?>

        </p>

    </div>

    <span class="analytics-source live">

        <i data-lucide="database"></i>

        <?= e(al('live_data')) ?>

    </span>

</section>

<!-- AUDIT NOTICE -->

<div class="admin-dev-notice">

    <i data-lucide="shield-check"></i>

    <?= e(al('audit_notice')) ?>

</div>

<!-- ======================================
     ACTIVITY FILTERS
======================================= -->

<section class="admin-card mb-6">

    <div class="admin-card-header">

        <div class="flex items-center gap-3">

            <i data-lucide="sliders-horizontal"></i>

            <h2 class="admin-card-title">

                <?= e(al('filters')) ?>

            </h2>

        </div>

    </div>

    <form
        method="GET"
        action="<?= e(adminUrl('activity-logs.php')) ?>"
        id="activity-filter-form"
        class="mt-5"
    >

        <input
            type="hidden"
            name="lang"
            value="<?= e($language) ?>"
        >

        <div class="log-filter-grid">

            <!-- SEARCH -->

            <div>

                <label
                    for="log-search"
                    class="admin-field-label"
                >

                    <?= e(al('search')) ?>

                </label>

                <div class="log-search-wrapper">

                    <i data-lucide="search"></i>

                    <input
                        type="search"
                        name="q"
                        id="log-search"
                        maxlength="200"
                        class="admin-input"
                        placeholder="<?= e(al('search_placeholder')) ?>"
                        value="<?= e($filters['q']) ?>"
                    >

                </div>

            </div>

            <!-- MODULE -->

            <div>

                <label
                    for="log-module"
                    class="admin-field-label"
                >

                    <?= e(al('module')) ?>

                </label>

                <select
                    name="module"
                    id="log-module"
                    class="admin-select"
                >

                    <option value="all">

                        <?= e(al('all_modules')) ?>

                    </option>

                    <?php foreach ($modules as $module): ?>

                        <option
                            value="<?= e($module) ?>"
                            <?= $filters['module'] === $module
                                ? 'selected'
                                : '' ?>
                        >

                            <?= e(logModuleName($module)) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <!-- ACTION -->

            <div>

                <label
                    for="log-action"
                    class="admin-field-label"
                >

                    <?= e(al('action')) ?>

                </label>

                <select
                    name="action"
                    id="log-action"
                    class="admin-select"
                >

                    <option value="all">

                        <?= e(al('all_actions')) ?>

                    </option>

                    <?php foreach ($actions as $action): ?>

                        <option
                            value="<?= e($action) ?>"
                            <?= $filters['action'] === $action
                                ? 'selected'
                                : '' ?>
                        >

                            <?= e(logActionName($action)) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

        </div>

        <div class="log-secondary-grid">

            <!-- START DATE -->

            <div>

                <label
                    for="log-date-from"
                    class="admin-field-label"
                >

                    <?= e(al('date_from')) ?>

                </label>

                <input
                    type="date"
                    name="date_from"
                    id="log-date-from"
                    class="admin-input"
                    value="<?= e($filters['date_from']) ?>"
                >

            </div>

            <!-- END DATE -->

            <div>

                <label
                    for="log-date-to"
                    class="admin-field-label"
                >

                    <?= e(al('date_to')) ?>

                </label>

                <input
                    type="date"
                    name="date_to"
                    id="log-date-to"
                    class="admin-input"
                    value="<?= e($filters['date_to']) ?>"
                >

            </div>

            <!-- SORT -->

            <div>

                <label
                    for="log-sort"
                    class="admin-field-label"
                >

                    <?= e(al('sort')) ?>

                </label>

                <select
                    name="sort"
                    id="log-sort"
                    class="admin-select"
                >

                    <option
                        value="newest"
                        <?= $filters['sort'] === 'newest'
                            ? 'selected'
                            : '' ?>
                    >

                        <?= e(al('newest')) ?>

                    </option>

                    <option
                        value="oldest"
                        <?= $filters['sort'] === 'oldest'
                            ? 'selected'
                            : '' ?>
                    >

                        <?= e(al('oldest')) ?>

                    </option>

                </select>

            </div>

            <!-- RECORDS PER PAGE -->

            <div>

                <label
                    for="log-per-page"
                    class="admin-field-label"
                >

                    <?= e(al('per_page')) ?>

                </label>

                <select
                    name="per_page"
                    id="log-per-page"
                    class="admin-select"
                >

                    <?php foreach ([10, 25, 50] as $limit): ?>

                        <option
                            value="<?= $limit ?>"
                            <?= $perPage === $limit
                                ? 'selected'
                                : '' ?>
                        >

                            <?= $limit ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

        </div>

        <!-- FILTER ACTIONS -->

        <div class="log-filter-actions">

            <span
                class="log-loading"
                id="activity-loading"
                role="status"
                hidden
            >

                <span class="log-spinner"></span>

                <?= e(al('loading')) ?>

            </span>

            <a
                href="<?= e(
                    adminUrl('activity-logs.php')
                    . '?lang='
                    . urlencode($language)
                ) ?>"
                id="activity-reset"
                class="admin-btn"
            >

                <i data-lucide="rotate-ccw"></i>

                <?= e(al('reset')) ?>

            </a>

            <button
                type="submit"
                id="activity-submit"
                class="admin-btn admin-btn-primary"
            >

                <i data-lucide="filter"></i>

                <?= e(al('apply')) ?>

            </button>

        </div>

    </form>

</section>

<!-- ======================================
     AJAX ERROR
======================================= -->

<div
    id="activity-error"
    class="admin-alert error mb-6"
    role="alert"
    hidden
></div>

<!-- ======================================
     ACTIVITY RESULTS
======================================= -->

<div
    id="activity-results"
    aria-busy="false"
>

    <?= $resultsHtml ?>

</div>

<!-- ======================================
     JAVASCRIPT
======================================= -->

<script>

document.addEventListener('DOMContentLoaded', () => {

    const form = document.getElementById(
        'activity-filter-form'
    );

    const results = document.getElementById(
        'activity-results'
    );

    const resetButton = document.getElementById(
        'activity-reset'
    );

    const submitButton = document.getElementById(
        'activity-submit'
    );

    const loadingIndicator = document.getElementById(
        'activity-loading'
    );

    const errorBox = document.getElementById(
        'activity-error'
    );

    const dateFrom = document.getElementById(
        'log-date-from'
    );

    const dateTo = document.getElementById(
        'log-date-to'
    );

    if (!form || !results) {
        return;
    }

    const translations = <?= json_encode([
        'loadError' => al('load_error'),
        'invalidDate' => al('invalid_date')
    ], JSON_HEX_TAG
        | JSON_HEX_AMP
        | JSON_HEX_APOS
        | JSON_HEX_QUOT
        | JSON_INVALID_UTF8_SUBSTITUTE) ?>;

    const defaults = {
        q: '',
        module: 'all',
        action: 'all',
        date_from: '',
        date_to: '',
        sort: 'newest',
        per_page: '10',
        page: '1'
    };

    let activeRequest = null;

    // ======================================
    // LUCIDE ICONS
    // ======================================

    function refreshIcons() {

        if (
            window.lucide &&
            typeof window.lucide.createIcons === 'function'
        ) {

            try {

                window.lucide.createIcons();

            } catch (error) {

                console.warn('Lucide error:', error);
            }
        }
    }

    // ======================================
    // ERROR HANDLING
    // ======================================

    function showError(message) {

        errorBox.textContent = message;

        errorBox.hidden = false;
    }

    function hideError() {

        errorBox.textContent = '';

        errorBox.hidden = true;
    }

    // ======================================
    // LOADING STATE
    // ======================================

    function setLoading(loading) {

        results.classList.toggle(
            'is-loading',
            loading
        );

        results.setAttribute(
            'aria-busy',
            loading ? 'true' : 'false'
        );

        loadingIndicator.hidden = !loading;

        submitButton.disabled = loading;
    }

    // ======================================
    // BUILD URL
    // ======================================

    function buildUrl(page = 1) {

        const url = new URL(
            window.location.pathname,
            window.location.origin
        );

        const parameters = new URLSearchParams(
            new FormData(form)
        );

        parameters.set(
            'page',
            String(page)
        );

        parameters.delete('ajax');

        url.search = parameters.toString();

        return url;
    }

    // ======================================
    // SYNCHRONIZE FILTERS
    // ======================================

    function syncFilters(filters) {

        Object.entries(filters).forEach(
            ([name, value]) => {

                const field = form.elements.namedItem(name);

                if (field) {

                    field.value = String(value);
                }

            }
        );

        updateDateLimits();
    }

    // ======================================
    // DATE LIMITS
    // ======================================

    function updateDateLimits() {

        dateTo.min = dateFrom.value || '';

        dateFrom.max = dateTo.value || '';
    }

    dateFrom.addEventListener(
        'change',
        updateDateLimits
    );

    dateTo.addEventListener(
        'change',
        updateDateLimits
    );

    // ======================================
    // LOAD ACTIVITIES
    // ======================================

    async function loadActivities(url) {

        if (activeRequest) {

            activeRequest.abort();
        }

        const controller = new AbortController();

        activeRequest = controller;

        const displayUrl = new URL(
            url,
            window.location.href
        );

        // Always use the current page path.

        displayUrl.pathname =
            window.location.pathname;

        displayUrl.searchParams.delete('ajax');

        const requestUrl = new URL(
            displayUrl.toString()
        );

        requestUrl.searchParams.set(
            'ajax',
            '1'
        );

        hideError();

        setLoading(true);

        try {

            const response = await fetch(
                requestUrl.toString(),
                {
                    method: 'GET',
                    credentials: 'same-origin',
                    cache: 'no-store',
                    signal: controller.signal,
                    headers: {
                        'Accept': 'application/json'
                    }
                }
            );

            const responseText = await response.text();

            let data;

            try {

                data = JSON.parse(responseText);

            } catch (error) {

                throw new Error(
                    translations.loadError
                    + ' (HTTP '
                    + response.status
                    + ')'
                );
            }

            if (!response.ok || data.success !== true) {

                throw new Error(
                    data.message
                    || translations.loadError
                );
            }

            if (typeof data.html !== 'string') {

                throw new Error(
                    translations.loadError
                );
            }

            if (activeRequest !== controller) {
                return;
            }

            // Update only the results section.

            results.innerHTML = data.html;

            // Synchronize validated filters.

            if (data.filters) {

                syncFilters(data.filters);

                Object.entries(data.filters).forEach(
                    ([name, value]) => {

                        displayUrl.searchParams.set(
                            name,
                            String(value)
                        );

                    }
                );
            }

            // Update URL without page reload.

            window.history.replaceState(
                window.history.state,
                '',
                displayUrl.toString()
            );

            refreshIcons();

        } catch (error) {

            if (
                error.name === 'AbortError' ||
                activeRequest !== controller
            ) {
                return;
            }

            console.error(
                'Activity Logs Error:',
                error
            );

            showError(
                error.message
                || translations.loadError
            );

        } finally {

            if (activeRequest === controller) {

                activeRequest = null;

                setLoading(false);
            }
        }
    }

    // ======================================
    // APPLY FILTERS
    // ======================================

    form.addEventListener('submit', event => {

        event.preventDefault();

        if (
            dateFrom.value &&
            dateTo.value &&
            dateFrom.value > dateTo.value
        ) {

            showError(
                translations.invalidDate
            );

            return;
        }

        loadActivities(
            buildUrl(1)
        );

    });

    // ======================================
    // RESET FILTERS
    // ======================================

    resetButton.addEventListener('click', event => {

        if (
            event.ctrlKey ||
            event.metaKey ||
            event.shiftKey ||
            event.altKey
        ) {
            return;
        }

        event.preventDefault();

        syncFilters(defaults);

        loadActivities(
            buildUrl(1)
        );

    });

    // ======================================
    // AJAX PAGINATION AND REFRESH
    // ======================================

    results.addEventListener('click', event => {

        const link = event.target.closest(
            'a[data-log-ajax]'
        );

        if (!link) {
            return;
        }

        if (
            event.ctrlKey ||
            event.metaKey ||
            event.shiftKey ||
            event.altKey
        ) {
            return;
        }

        event.preventDefault();

        loadActivities(link.href);

    });

    // ======================================
    // INITIALIZE
    // ======================================

    updateDateLimits();

    refreshIcons();

});

</script>

<?php require __DIR__ . '/includes/footer.php'; ?>