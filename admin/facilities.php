<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/services/FacilityService.php';

$service = new FacilityService($pdo);
$adminPageTitle = at('facilities');

// ==========================================
// TRANSLATIONS
// ==========================================

$fmTranslations = [
    'method_not_allowed' => ['Method not allowed.', 'Kaedah permintaan tidak dibenarkan.'],
    'title' => ['Facility Management', 'Pengurusan Fasiliti'],
    'description' => [
        'Manage and maintain campus facility information.',
        'Urus dan selenggara maklumat fasiliti kampus.'
    ],
    'add' => ['Add Facility', 'Tambah Fasiliti'],
    'edit' => ['Edit Facility', 'Sunting Fasiliti'],
    'view' => ['View Details', 'Lihat Butiran'],
    'back' => ['Back to Facilities', 'Kembali ke Fasiliti'],
    'save' => ['Save Changes', 'Simpan Perubahan'],
    'cancel' => ['Cancel', 'Batal'],
    'search' => ['Search facilities...', 'Cari fasiliti...'],
    'all_floors' => ['All Floors', 'Semua Aras'],
    'all_types' => ['All Categories', 'Semua Kategori'],
    'all_blocks' => ['All Blocks', 'Semua Blok'],
    'apply' => ['Apply Filters', 'Terapkan Penapis'],
    'reset' => ['Reset', 'Tetapkan Semula'],
    'matching' => ['Matching Records', 'Rekod Sepadan'],
    'id' => ['Facility ID', 'ID Fasiliti'],
    'name' => ['Facility Name', 'Nama Fasiliti'],
    'name_en' => ['Facility Name (EN)', 'Nama Fasiliti (EN)'],
    'name_ms' => ['Facility Name (BM)', 'Nama Fasiliti (BM)'],
    'category' => ['Category', 'Kategori'],
    'floor' => ['Floor', 'Aras'],
    'block' => ['Block', 'Blok'],
    'room' => ['Map Room Number', 'Nombor Bilik Peta'],
    'capacity' => ['Capacity', 'Kapasiti'],
    'actions' => ['Actions', 'Tindakan'],
    'location_en' => [
        'Location Description (EN)',
        'Penerangan Lokasi (EN)'
    ],
    'location_ms' => [
        'Location Description (BM)',
        'Penerangan Lokasi (BM)'
    ],
    'created_at' => ['Created At', 'Tarikh Dicipta'],
    'updated_at' => ['Last Updated', 'Kemaskini Terakhir'],
    'not_available' => ['Not available', 'Tidak tersedia'],
    'no_records' => ['No facilities found.', 'Tiada fasiliti dijumpai.'],
    'not_found' => ['Facility not found.', 'Fasiliti tidak dijumpai.'],
    'select' => ['Please select', 'Sila pilih'],
    'rows' => ['Rows per page', 'Rekod setiap halaman'],
    'sort' => ['Sort by', 'Susun mengikut'],
    'id_asc' => ['ID: Ascending', 'ID: Menaik'],
    'id_desc' => ['ID: Descending', 'ID: Menurun'],
    'name_asc' => ['Name: A–Z (EN)', 'Nama: A–Z (EN)'],
    'name_desc' => ['Name: Z–A (EN)', 'Nama: Z–A (EN)'],
    'floor_asc' => ['Floor: Ascending', 'Aras: Menaik'],
    'updated_desc' => ['Recently Updated', 'Kemaskini Terkini'],
    'showing' => [
        'Showing %d–%d of %d records',
        'Memaparkan %d–%d daripada %d rekod'
    ],
    'created' => [
        'Facility created successfully.',
        'Fasiliti berjaya ditambah.'
    ],
    'updated' => [
        'Facility updated successfully.',
        'Fasiliti berjaya dikemaskini.'
    ],
    'save_failed' => [
        'Unable to save facility. Check the server error log.',
        'Fasiliti gagal disimpan. Semak log ralat pelayan.'
    ],
    'map_locked' => [
        'Floor, block and room number are protected during navigation development.',
        'Aras, blok dan nombor bilik dilindungi sepanjang pembangunan navigasi.'
    ],
    'map_pending' => [
        'New facilities require separate SVG and navigation mapping before directions are available.',
        'Fasiliti baharu memerlukan pemetaan SVG dan navigasi sebelum arah perjalanan tersedia.'
    ],
    'delete_locked' => [
        'Permanent deletion is disabled until navigation dependencies are verified.',
        'Pemadaman kekal dinyahaktifkan sehingga kebergantungan navigasi disahkan.'
    ],
    'invalid_name' => [
        'English name is required and must not exceed 150 characters.',
        'Nama Inggeris diperlukan dan tidak boleh melebihi 150 aksara.'
    ],
    'invalid_name_ms' => [
        'Malay name must not exceed 150 characters.',
        'Nama Melayu tidak boleh melebihi 150 aksara.'
    ],
    'invalid_type' => [
        'Invalid facility category.',
        'Kategori fasiliti tidak sah.'
    ],
    'invalid_floor' => ['Invalid floor.', 'Aras tidak sah.'],
    'invalid_block' => ['Invalid block.', 'Blok tidak sah.'],
    'invalid_room' => [
        'Invalid map room number.',
        'Nombor bilik peta tidak sah.'
    ],
    'invalid_capacity' => [
        'Invalid capacity.',
        'Kapasiti tidak sah.'
    ],
    'duplicate_room' => [
        'This floor, block and room combination already exists.',
        'Gabungan aras, blok dan bilik ini telah wujud.'
    ],
    'invalid_description' => [
        'Location description is too long.',
        'Penerangan lokasi terlalu panjang.'
    ],
    'loading' => [
        'Loading facilities...',
        'Memuatkan fasiliti...'
    ],
    'load_error' => [
        'Unable to load facilities. Please try again.',
        'Gagal memuatkan fasiliti. Sila cuba lagi.'
    ],
    'previous' => ['Previous page', 'Halaman sebelumnya'],
    'next' => ['Next page', 'Halaman seterusnya']
];

function fm(string $key): string
{
    global $fmTranslations, $language;

    return $fmTranslations[$key][
        $language === 'ms' ? 1 : 0
    ] ?? $key;
}

// ==========================================
// URL HELPERS
// ==========================================

function facilityUrl(array $params = []): string
{
    global $language;

    $params['lang'] = $language;

    unset($params['ajax']);

    return adminUrl('facilities.php')
        . '?' . http_build_query($params);
}

function fmRedirect(array $params = []): void
{
    header('Location: ' . facilityUrl($params));
    exit;
}

function fmQuery(
    string $key,
    string $default = ''
): string {
    return isset($_GET[$key])
        && is_string($_GET[$key])
        ? $_GET[$key]
        : $default;
}

// ==========================================
// REQUEST HANDLING
// ==========================================

$action = fmQuery('action', 'list');

if (!in_array(
    $action,
    ['list', 'create', 'edit', 'view'],
    true
)) {
    $action = 'list';
}

$isListAjax =
    $_SERVER['REQUEST_METHOD'] === 'GET'
    && $action === 'list'
    && fmQuery('ajax') === '1';

$id = max(0, (int) fmQuery('id', '0'));

$floors = $service->getFloors();

$errors = [];
$facility = null;

if (in_array($action, ['view', 'edit'], true)) {

    $facility = $service->find($id);

    if ($facility === null) {

        http_response_code(404);

        exit(e(fm('not_found')));
    }
}

// ==========================================
// DEFAULT FORM VALUES
// ==========================================

$form = $facility ?? [
    'facility_name' => '',
    'facility_name_ms' => '',
    'facility_type' => '',
    'floor_id' => '',
    'block_code' => '',
    'map_room_number' => '',
    'capacity' => '',
    'location_description' => '',
    'location_description_ms' => ''
];

// ==========================================
// HANDLE CREATE & UPDATE
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    adminVerifyCsrf();

    if (!in_array($action, ['create', 'edit'], true)) {

        http_response_code(405);

        exit(e(fm('method_not_allowed')));
    }

    $result = $service->validate(
        $_POST,
        $action === 'edit' ? $facility : null
    );

    $errors = $result['errors'];

    foreach ($form as $key => $value) {

        if (
            isset($_POST[$key])
            && is_string($_POST[$key])
        ) {

            $form[$key] = $_POST[$key];
        }
    }

    // Keep protected location fields unchanged.

    if ($action === 'edit') {

        foreach ([
            'floor_id',
            'block_code',
            'map_room_number'
        ] as $key) {

            $form[$key] = $facility[$key];
        }
    }

    if (empty($errors)) {

        try {

            $adminUser = adminCurrentUser();

            $userId = isset($adminUser['user_id'])
                ? (int) $adminUser['user_id']
                : null;

            if ($action === 'create') {

                $newId = $service->create(
                    $result['data'],
                    $userId
                );

                $_SESSION['facility_flash'] = 'created';

                fmRedirect([
                    'action' => 'view',
                    'id' => $newId
                ]);

            } else {

                $service->update(
                    $id,
                    $result['data'],
                    $userId
                );

                $_SESSION['facility_flash'] = 'updated';

                fmRedirect([
                    'action' => 'view',
                    'id' => $id
                ]);
            }

        } catch (Throwable $exception) {

            error_log($exception->getMessage());

            $errors[] = 'save_failed';
        }
    }
}

// ==========================================
// FILTERS & PAGINATION
// ==========================================

$filters = [
    'q' => fmQuery('q'),
    'floor' => fmQuery('floor'),
    'type' => fmQuery('type'),
    'block' => fmQuery('block'),
    'sort' => fmQuery('sort', 'id_asc'),
    'per_page' => fmQuery('per_page', '10'),
    'page' => fmQuery('page', '1')
];

$result = $service->paginate($filters);

$totalFacilities = $service->countAll();

$flash = null;

if (!$isListAjax) {

    $flash = $_SESSION['facility_flash'] ?? null;

    unset($_SESSION['facility_flash']);

    require __DIR__ . '/includes/header.php';
}

// ==========================================
// FULL PAGE HEADING
// ==========================================

if (!$isListAjax):

?>

<style>

#facility-list-content {
    transition: opacity .18s ease;
}

#facility-list-content.is-loading {
    opacity: .6;
    pointer-events: none;
}

.facility-loading {
    display: flex;
    align-items: center;
    gap: 8px;
    color: var(--admin-muted);
    font-size: 12px;
    margin-top: 16px;
}

.facility-loading[hidden],
#facility-ajax-error[hidden] {
    display: none !important;
}

.facility-spinner {
    width: 16px;
    height: 16px;
    border: 2px solid var(--admin-border);
    border-top-color: #FAB61A;
    border-radius: 50%;
    animation: facility-spin .7s linear infinite;
}

@keyframes facility-spin {
    to {
        transform: rotate(360deg);
    }
}

@media (prefers-reduced-motion: reduce) {

    #facility-list-content {
        transition: none;
    }

    .facility-spinner {
        animation: none;
    }
}

</style>

<section class="admin-dashboard-heading">

    <div>

        <p class="admin-eyebrow">
            <?= e(APP_NAME) ?> · <?= e(at('management')) ?>
        </p>

        <h1 class="admin-page-title">

            <?= e(fm(
                $action === 'list'
                    ? 'title'
                    : ($action === 'create' ? 'add' : $action)
            )) ?>

        </h1>

        <p class="admin-page-description">
            <?= e(fm('description')) ?>
        </p>

    </div>

    <?php if ($action === 'list'): ?>

        <a
            href="<?= e(facilityUrl([
                'action' => 'create'
            ])) ?>"
            class="admin-btn admin-btn-primary"
        >
            <i data-lucide="plus"></i>

            <?= e(fm('add')) ?>
        </a>

    <?php else: ?>

        <a
            href="<?= e(facilityUrl()) ?>"
            class="admin-btn"
        >
            <i data-lucide="arrow-left"></i>

            <?= e(fm('back')) ?>
        </a>

    <?php endif; ?>

</section>

<?php if (is_string($flash)): ?>

    <div class="admin-alert success">
        <?= e(fm($flash)) ?>
    </div>

<?php endif; ?>

<?php if (!empty($errors)): ?>

    <div class="admin-alert error">

        <?php foreach ($errors as $error): ?>

            <p><?= e(fm($error)) ?></p>

        <?php endforeach; ?>

    </div>

<?php endif; ?>

<?php endif; ?>

<?php

// ==========================================
// FACILITY LIST AJAX BUFFER
// ==========================================

if ($isListAjax) {
    ob_start();
}

?>

<?php if ($action === 'list'): ?>

<div
    id="facility-list-content"
    aria-busy="false"
>

    <!-- ======================================
         STATISTIC CARDS
    ======================================= -->

    <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">

        <?php

        $cards = [
            [
                at('total_facilities'),
                $totalFacilities,
                'building-2'
            ],
            [
                at('total_floors'),
                count($floors),
                'layers'
            ],
            [
                fm('matching'),
                $result['total'],
                'list-filter'
            ]
        ];

        ?>

        <?php foreach ($cards as $card): ?>

            <article class="admin-card">

                <div class="admin-stat-icon">

                    <i data-lucide="<?= e($card[2]) ?>"></i>

                </div>

                <p class="admin-muted mt-4 text-sm">

                    <?= e($card[0]) ?>

                </p>

                <h2 class="admin-stat-value">

                    <?= number_format($card[1]) ?>

                </h2>

            </article>

        <?php endforeach; ?>

    </section>

    <!-- ======================================
         FILTERS
    ======================================= -->

    <section class="admin-card mt-6">

        <form
            method="GET"
            action="<?= e(adminUrl('facilities.php')) ?>"
            id="facility-filter-form"
        >

            <input
                type="hidden"
                name="lang"
                value="<?= e($language) ?>"
            >

            <div class="admin-filter-grid">

                <!-- SEARCH -->

                <input
                    type="search"
                    name="q"
                    class="admin-input"
                    value="<?= e($filters['q']) ?>"
                    placeholder="<?= e(fm('search')) ?>"
                    aria-label="<?= e(fm('search')) ?>"
                >

                <!-- FLOOR -->

                <select
                    name="floor"
                    class="admin-select"
                    aria-label="<?= e(fm('floor')) ?>"
                >

                    <option value="">
                        <?= e(fm('all_floors')) ?>
                    </option>

                    <?php foreach ($floors as $floor): ?>

                        <option
                            value="<?= (int) $floor['floor_id'] ?>"
                            <?= (string) $floor['floor_id']
                                === $filters['floor']
                                ? 'selected' : '' ?>
                        >

                            <?= e(at('level')) ?>

                            <?= (int) $floor['floor_no'] ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <!-- CATEGORY -->

                <select
                    name="type"
                    class="admin-select"
                    aria-label="<?= e(fm('category')) ?>"
                >

                    <option value="">
                        <?= e(fm('all_types')) ?>
                    </option>

                    <?php foreach (FacilityService::TYPES as $type): ?>

                        <option
                            value="<?= e($type) ?>"
                            <?= $filters['type'] === $type
                                ? 'selected' : '' ?>
                        >

                            <?= e(at('type_' . $type)) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <!-- BLOCK -->

                <select
                    name="block"
                    class="admin-select"
                    aria-label="<?= e(fm('block')) ?>"
                >

                    <option value="">
                        <?= e(fm('all_blocks')) ?>
                    </option>

                    <?php foreach (FacilityService::BLOCKS as $block): ?>

                        <option
                            value="<?= e($block) ?>"
                            <?= $filters['block'] === $block
                                ? 'selected' : '' ?>
                        >

                            <?= e(fm('block')) ?>

                            <?= e($block) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="admin-filter-actions">

                <div class="flex flex-wrap items-center gap-3">

                    <!-- SORTING -->

                    <select
                        name="sort"
                        class="admin-select"
                        aria-label="<?= e(fm('sort')) ?>"
                    >

                        <?php foreach ([
                            'id_asc',
                            'id_desc',
                            'name_asc',
                            'name_desc',
                            'floor_asc',
                            'updated_desc'
                        ] as $sort): ?>

                            <option
                                value="<?= e($sort) ?>"
                                <?= $filters['sort'] === $sort
                                    ? 'selected' : '' ?>
                            >

                                <?= e(fm($sort)) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                    <!-- ROWS PER PAGE -->

                    <select
                        name="per_page"
                        class="admin-select"
                        aria-label="<?= e(fm('rows')) ?>"
                    >

                        <?php foreach ([10, 25, 50] as $size): ?>

                            <option
                                value="<?= $size ?>"
                                <?= (int) $result['per_page'] === $size
                                    ? 'selected' : '' ?>
                            >

                                <?= $size ?>

                                · <?= e(fm('rows')) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- FILTER ACTIONS -->

                <div class="flex flex-wrap gap-2">

                    <a
                        href="<?= e(facilityUrl()) ?>"
                        class="admin-btn"
                        data-facility-ajax
                    >

                        <i data-lucide="rotate-ccw"></i>

                        <?= e(fm('reset')) ?>

                    </a>

                    <button
                        type="submit"
                        class="admin-btn admin-btn-primary"
                    >

                        <i data-lucide="list-filter"></i>

                        <?= e(fm('apply')) ?>

                    </button>

                </div>

            </div>

        </form>

        <!-- LOADING INDICATOR -->

        <div
            class="facility-loading"
            role="status"
            hidden
        >

            <span class="facility-spinner"></span>

            <?= e(fm('loading')) ?>

        </div>

        <!-- AJAX ERROR -->

        <div
            id="facility-ajax-error"
            class="admin-alert error mt-4"
            role="alert"
            hidden
        ></div>

        <!-- ======================================
             FACILITY TABLE
        ======================================= -->

        <div class="admin-table-wrapper mt-6">

            <table class="admin-table">

                <thead>

                    <tr>

                        <?php foreach ([
                            'id',
                            'name',
                            'category',
                            'floor',
                            'block',
                            'room',
                            'capacity',
                            'actions'
                        ] as $column): ?>

                            <th><?= e(fm($column)) ?></th>

                        <?php endforeach; ?>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($result['records'] as $row): ?>

                        <?php

                        $displayName = $language === 'ms'
                            ? (
                                $row['facility_name_ms']
                                ?: $row['facility_name']
                            )
                            : $row['facility_name'];

                        ?>

                        <tr>

                            <!-- FACILITY ID -->

                            <td>

                                #<?= (int) $row['facility_id'] ?>

                            </td>

                            <!-- FACILITY NAME -->

                            <td>

                                <div class="admin-facility-name">

                                    <?= e($displayName) ?>

                                </div>

                                <div class="admin-facility-subtitle">

                                    <?= e(
                                        $language === 'ms'
                                            ? $row['facility_name']
                                            : ($row['facility_name_ms'] ?? '')
                                    ) ?>

                                </div>

                            </td>

                            <!-- CATEGORY -->

                            <td>

                                <span class="admin-category-tag">

                                    <?= e(at(
                                        'type_' . $row['facility_type']
                                    )) ?>

                                </span>

                            </td>

                            <!-- FLOOR -->

                            <td>

                                <?= (int) $row['floor_no'] ?>

                            </td>

                            <!-- BLOCK -->

                            <td>

                                <?= e($row['block_code'] ?? '—') ?>

                            </td>

                            <!-- ROOM -->

                            <td>

                                <?= e((string) (
                                    $row['map_room_number'] ?? '—'
                                )) ?>

                            </td>

                            <!-- CAPACITY -->

                            <td>

                                <?= e((string) (
                                    $row['capacity'] ?? '—'
                                )) ?>

                            </td>

                            <!-- ACTIONS -->

                            <td>

                                <div class="admin-table-actions">

                                    <a
                                        class="admin-btn admin-btn-sm"
                                        href="<?= e(facilityUrl([
                                            'action' => 'view',
                                            'id' => $row['facility_id']
                                        ])) ?>"
                                        title="<?= e(fm('view')) ?>"
                                        aria-label="<?= e(fm('view')) ?>"
                                    >

                                        <i data-lucide="eye"></i>

                                    </a>

                                    <a
                                        class="admin-btn admin-btn-sm"
                                        href="<?= e(facilityUrl([
                                            'action' => 'edit',
                                            'id' => $row['facility_id']
                                        ])) ?>"
                                        title="<?= e(fm('edit')) ?>"
                                        aria-label="<?= e(fm('edit')) ?>"
                                    >

                                        <i data-lucide="pencil"></i>

                                    </a>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($result['records'])): ?>

                        <tr>

                            <td colspan="8">

                                <div class="admin-empty-state">

                                    <i data-lucide="search-x"></i>

                                    <?= e(fm('no_records')) ?>

                                </div>

                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <!-- ======================================
             PAGINATION
        ======================================= -->

        <div class="admin-pagination">

            <p class="admin-muted text-xs">

                <?= e(sprintf(
                    fm('showing'),
                    $result['from'],
                    $result['to'],
                    $result['total']
                )) ?>

            </p>

            <div class="admin-page-links">

                <?php if ($result['page'] > 1): ?>

                    <a
                        class="admin-page-link"
                        href="<?= e(facilityUrl(array_merge(
                            $filters,
                            ['page' => $result['page'] - 1]
                        ))) ?>"
                        aria-label="<?= e(fm('previous')) ?>"
                        data-facility-ajax
                    >

                        &lsaquo;

                    </a>

                <?php endif; ?>

                <?php for (
                    $page = 1;
                    $page <= $result['total_pages'];
                    $page++
                ): ?>

                    <a
                        class="admin-page-link <?= $page ===
                            (int) $result['page'] ? 'active' : '' ?>"
                        href="<?= e(facilityUrl(array_merge(
                            $filters,
                            ['page' => $page]
                        ))) ?>"
                        <?= $page === (int) $result['page']
                            ? 'aria-current="page"' : '' ?>
                        data-facility-ajax
                    >

                        <?= $page ?>

                    </a>

                <?php endfor; ?>

                <?php if (
                    $result['page'] < $result['total_pages']
                ): ?>

                    <a
                        class="admin-page-link"
                        href="<?= e(facilityUrl(array_merge(
                            $filters,
                            ['page' => $result['page'] + 1]
                        ))) ?>"
                        aria-label="<?= e(fm('next')) ?>"
                        data-facility-ajax
                    >

                        &rsaquo;

                    </a>

                <?php endif; ?>

            </div>

        </div>

    </section>

</div>

<?php elseif (
    $action === 'create' || $action === 'edit'
): ?>

<!-- ======================================
     CREATE / EDIT FORM
======================================= -->

<div class="admin-dev-notice">

    <i data-lucide="map-pinned"></i>

    <?= e(fm(
        $action === 'edit'
            ? 'map_locked'
            : 'map_pending'
    )) ?>

</div>

<section class="admin-card">

    <form
        method="POST"
        action="<?= e(facilityUrl([
            'action' => $action,
            'id' => $id
        ])) ?>"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= e(adminCsrfToken()) ?>"
        >

        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">

            <!-- BILINGUAL NAMES -->

            <?php foreach ([
                'facility_name' => 'name_en',
                'facility_name_ms' => 'name_ms'
            ] as $key => $label): ?>

                <div>

                    <label
                        class="admin-field-label"
                        for="<?= e($key) ?>"
                    >

                        <?= e(fm($label)) ?>

                        <?= $key === 'facility_name' ? '*' : '' ?>

                    </label>

                    <input
                        type="text"
                        id="<?= e($key) ?>"
                        name="<?= e($key) ?>"
                        class="admin-input"
                        maxlength="150"
                        value="<?= e((string) (
                            $form[$key] ?? ''
                        )) ?>"
                        <?= $key === 'facility_name'
                            ? 'required' : '' ?>
                    >

                </div>

            <?php endforeach; ?>

            <!-- CATEGORY -->

            <div>

                <label
                    class="admin-field-label"
                    for="facility_type"
                >

                    <?= e(fm('category')) ?> *

                </label>

                <select
                    id="facility_type"
                    name="facility_type"
                    class="admin-select w-full"
                    required
                >

                    <option value="">

                        <?= e(fm('select')) ?>

                    </option>

                    <?php foreach (FacilityService::TYPES as $type): ?>

                        <option
                            value="<?= e($type) ?>"
                            <?= $form['facility_type'] === $type
                                ? 'selected' : '' ?>
                        >

                            <?= e(at('type_' . $type)) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <!-- CAPACITY -->

            <div>

                <label
                    class="admin-field-label"
                    for="capacity"
                >

                    <?= e(fm('capacity')) ?>

                </label>

                <input
                    type="number"
                    id="capacity"
                    name="capacity"
                    min="0"
                    max="100000"
                    class="admin-input"
                    value="<?= e((string) (
                        $form['capacity'] ?? ''
                    )) ?>"
                >

            </div>

            <!-- FLOOR -->

            <div>

                <label
                    class="admin-field-label"
                    for="floor_id"
                >

                    <?= e(fm('floor')) ?> *

                </label>

                <select
                    id="floor_id"
                    name="floor_id"
                    class="admin-select w-full"
                    required
                    <?= $action === 'edit' ? 'disabled' : '' ?>
                >

                    <option value="">

                        <?= e(fm('select')) ?>

                    </option>

                    <?php foreach ($floors as $floor): ?>

                        <option
                            value="<?= (int) $floor['floor_id'] ?>"
                            <?= (string) $form['floor_id']
                                === (string) $floor['floor_id']
                                ? 'selected' : '' ?>
                        >

                            <?= e(at('level')) ?>

                            <?= (int) $floor['floor_no'] ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <!-- BLOCK -->

            <div>

                <label
                    class="admin-field-label"
                    for="block_code"
                >

                    <?= e(fm('block')) ?> *

                </label>

                <select
                    id="block_code"
                    name="block_code"
                    class="admin-select w-full"
                    required
                    <?= $action === 'edit' ? 'disabled' : '' ?>
                >

                    <option value="">

                        <?= e(fm('select')) ?>

                    </option>

                    <?php foreach (FacilityService::BLOCKS as $block): ?>

                        <option
                            value="<?= e($block) ?>"
                            <?= $form['block_code'] === $block
                                ? 'selected' : '' ?>
                        >

                            <?= e(fm('block')) ?>

                            <?= e($block) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <!-- ROOM NUMBER -->

            <div>

                <label
                    class="admin-field-label"
                    for="map_room_number"
                >

                    <?= e(fm('room')) ?> *

                </label>

                <input
                    type="number"
                    id="map_room_number"
                    name="map_room_number"
                    class="admin-input"
                    min="1"
                    max="999999"
                    required
                    value="<?= e((string) (
                        $form['map_room_number'] ?? ''
                    )) ?>"
                    <?= $action === 'edit' ? 'disabled' : '' ?>
                >

            </div>

        </div>

        <!-- BILINGUAL DESCRIPTIONS -->

        <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2">

            <?php foreach ([
                'location_description' => 'location_en',
                'location_description_ms' => 'location_ms'
            ] as $key => $label): ?>

                <div>

                    <label
                        class="admin-field-label"
                        for="<?= e($key) ?>"
                    >

                        <?= e(fm($label)) ?>

                    </label>

                    <textarea
                        id="<?= e($key) ?>"
                        name="<?= e($key) ?>"
                        class="admin-textarea"
                        maxlength="2000"
                    ><?= e((string) (
                        $form[$key] ?? ''
                    )) ?></textarea>

                </div>

            <?php endforeach; ?>

        </div>

        <!-- FORM ACTIONS -->

        <div class="mt-8 flex flex-wrap justify-end gap-3">

            <a
                href="<?= e(facilityUrl()) ?>"
                class="admin-btn"
            >

                <?= e(fm('cancel')) ?>

            </a>

            <button
                type="submit"
                class="admin-btn admin-btn-primary"
            >

                <i data-lucide="save"></i>

                <?= e(fm('save')) ?>

            </button>

        </div>

    </form>

</section>

<?php elseif ($action === 'view'): ?>

<!-- ======================================
     FACILITY DETAILS
======================================= -->

<section class="admin-card">

    <div class="admin-card-header">

        <div>

            <div class="admin-stat-icon mb-4">

                <i data-lucide="building-2"></i>

            </div>

            <h2 class="admin-page-title">

                <?= e(
                    $language === 'ms'
                        ? (
                            $facility['facility_name_ms']
                            ?: $facility['facility_name']
                        )
                        : $facility['facility_name']
                ) ?>

            </h2>

            <p class="admin-card-description">

                <?= e(fm('id')) ?>

                #<?= (int) $facility['facility_id'] ?>

            </p>

        </div>

        <a
            class="admin-btn admin-btn-primary"
            href="<?= e(facilityUrl([
                'action' => 'edit',
                'id' => $id
            ])) ?>"
        >

            <i data-lucide="pencil"></i>

            <?= e(fm('edit')) ?>

        </a>

    </div>

    <div class="admin-detail-grid mt-8">

        <?php

        $details = [
            'name_en' => $facility['facility_name'],
            'name_ms' => $facility['facility_name_ms'],

            'category' => at(
                'type_' . $facility['facility_type']
            ),

            'floor' => $facility['floor_no'],
            'block' => $facility['block_code'],
            'room' => $facility['map_room_number'],
            'capacity' => $facility['capacity'],

            'location_en' =>
                $facility['location_description'],

            'location_ms' =>
                $facility['location_description_ms'],

            'created_at' => $facility['created_at'],
            'updated_at' => $facility['updated_at']
        ];

        ?>

        <?php foreach ($details as $label => $value): ?>

            <div>

                <p class="admin-detail-label">

                    <?= e(fm($label)) ?>

                </p>

                <p class="admin-detail-value">

                    <?= e(
                        $value === null || $value === ''
                            ? fm('not_available')
                            : (string) $value
                    ) ?>

                </p>

            </div>

        <?php endforeach; ?>

    </div>

</section>

<div class="admin-dev-notice mt-6">

    <i data-lucide="shield-check"></i>

    <?= e(fm('delete_locked')) ?>

</div>

<?php endif; ?>

<?php

// ==========================================
// AJAX RESPONSE
// ==========================================

if ($isListAjax) {

    $html = ob_get_clean();

    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');

    echo json_encode([
        'success' => true,
        'html' => $html
    ], JSON_INVALID_UTF8_SUBSTITUTE);

    exit;
}

?>

<?php if ($action === 'list'): ?>

<!-- ======================================
     FACILITY AJAX JAVASCRIPT
======================================= -->

<script>

document.addEventListener('DOMContentLoaded', () => {

    let activeRequest = null;

    const translations = <?= json_encode([
        'loadError' => fm('load_error')
    ], JSON_HEX_TAG
        | JSON_HEX_AMP
        | JSON_HEX_APOS
        | JSON_HEX_QUOT
        | JSON_INVALID_UTF8_SUBSTITUTE) ?>;

    // ======================================
    // GET CURRENT CONTENT
    // ======================================

    function getContent() {

        return document.getElementById(
            'facility-list-content'
        );
    }

    // ======================================
    // REFRESH LUCIDE ICONS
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
    // LOADING STATE
    // ======================================

    function setLoading(loading) {

        const content = getContent();

        if (!content) {
            return;
        }

        content.classList.toggle(
            'is-loading',
            loading
        );

        content.setAttribute(
            'aria-busy',
            loading ? 'true' : 'false'
        );

        const indicator = content.querySelector(
            '.facility-loading'
        );

        const submitButton = content.querySelector(
            '#facility-filter-form button[type="submit"]'
        );

        if (indicator) {

            indicator.hidden = !loading;
        }

        if (submitButton) {

            submitButton.disabled = loading;
        }
    }

    // ======================================
    // ERROR HANDLING
    // ======================================

    function showError(message) {

        const errorBox = document.getElementById(
            'facility-ajax-error'
        );

        if (!errorBox) {
            return;
        }

        errorBox.textContent = message;

        errorBox.hidden = false;
    }

    function hideError() {

        const errorBox = document.getElementById(
            'facility-ajax-error'
        );

        if (!errorBox) {
            return;
        }

        errorBox.textContent = '';

        errorBox.hidden = true;
    }

    // ======================================
    // LOAD FACILITIES WITHOUT PAGE RELOAD
    // ======================================

    async function loadFacilities(
        url,
        updateHistory = true
    ) {

        const currentContent = getContent();

        if (!currentContent) {
            return;
        }

        // Cancel any previous unfinished request.

        if (activeRequest) {

            activeRequest.abort();
        }

        const controller = new AbortController();

        activeRequest = controller;

        // Normal URL displayed in the browser.

        const displayUrl = new URL(
            url,
            window.location.href
        );

        displayUrl.pathname =
            window.location.pathname;

        displayUrl.searchParams.delete('ajax');

        // AJAX request URL.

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

            if (
                !response.ok ||
                data.success !== true ||
                typeof data.html !== 'string'
            ) {

                throw new Error(
                    translations.loadError
                );
            }

            if (activeRequest !== controller) {
                return;
            }

            // Parse the returned HTML.

            const parser = new DOMParser();

            const parsedDocument = parser.parseFromString(
                data.html,
                'text/html'
            );

            const newContent = parsedDocument.getElementById(
                'facility-list-content'
            );

            if (!newContent) {

                throw new Error(
                    translations.loadError
                );
            }

            // Save the current page scroll position.

            const scrollX = window.scrollX;

            const scrollY = window.scrollY;

            // Save horizontal table scroll position.

            const oldTable = currentContent.querySelector(
                '.admin-table-wrapper'
            );

            const tableScrollX = oldTable
                ? oldTable.scrollLeft
                : 0;

            // Replace only the facility listing section.

            currentContent.replaceWith(newContent);

            // Update browser URL without reloading.

            if (updateHistory) {

                window.history.pushState(
                    null,
                    '',
                    displayUrl.toString()
                );
            }

            // Restore Lucide icons.

            refreshIcons();

            // Restore horizontal table scroll.

            const newTable = newContent.querySelector(
                '.admin-table-wrapper'
            );

            if (newTable) {

                newTable.scrollLeft = tableScrollX;
            }

            // Restore the page scroll position.

            window.scrollTo({
                left: scrollX,
                top: scrollY,
                behavior: 'instant'
            });

        } catch (error) {

            if (
                error.name === 'AbortError' ||
                activeRequest !== controller
            ) {
                return;
            }

            console.error(
                'Facility AJAX Error:',
                error
            );

            if (!updateHistory) {

                window.location.reload();

                return;
            }

            showError(
                translations.loadError
            );

        } finally {

            if (activeRequest === controller) {

                activeRequest = null;

                setLoading(false);
            }
        }
    }

    // ======================================
    // APPLY FILTERS & SEARCH
    // ======================================

    document.addEventListener('submit', event => {

        const form = event.target;

        if (form.id !== 'facility-filter-form') {
            return;
        }

        event.preventDefault();

        const url = new URL(
            form.action,
            window.location.href
        );

        const parameters = new URLSearchParams(
            new FormData(form)
        );

        // Reset pagination when applying new filters.

        parameters.set(
            'page',
            '1'
        );

        parameters.delete('ajax');

        url.search = parameters.toString();

        loadFacilities(url);

    });

    // ======================================
    // RESET FILTERS & PAGINATION
    // ======================================

    document.addEventListener('click', event => {

        const link = event.target.closest(
            '#facility-list-content a[data-facility-ajax]'
        );

        if (!link) {
            return;
        }

        // Preserve normal new-tab browser behavior.

        if (
            event.button !== 0 ||
            event.ctrlKey ||
            event.metaKey ||
            event.shiftKey ||
            event.altKey
        ) {
            return;
        }

        event.preventDefault();

        loadFacilities(link.href);

    });

    // ======================================
    // BROWSER BACK & FORWARD
    // ======================================

    window.addEventListener('popstate', () => {

        loadFacilities(
            window.location.href,
            false
        );

    });

    // ======================================
    // INITIALIZE
    // ======================================

    refreshIcons();

});

</script>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>