<?php
require_once __DIR__ . '/../includes/facility-aliases.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/public-search-analytics.php';

$wfPublicAnalyticsConfig =
    wfPublicSearchAnalyticsConfig($baseUrl);

/*
 * Student Search History is rendered only for an authenticated student.
 * The API independently verifies the session on every request.
 */
$wfStudentHistoryEnabled = false;
$wfStudentHistoryToken = '';

if (isset($_SESSION['auth']) && ($_SESSION['auth']['role'] ?? '') === 'student') {
    require_once __DIR__ . '/../services/AuthService.php';
    $wfHistoryAuth = new AuthService($pdo);
    $wfHistoryUser = $wfHistoryAuth->currentUser();

    if ($wfHistoryUser && ($wfHistoryUser['role'] ?? '') === 'student') {
        $wfHistoryStudent = $pdo->prepare(
            'SELECT student_id FROM students WHERE user_id = ? LIMIT 1'
        );
        $wfHistoryStudent->execute([(int) $wfHistoryUser['user_id']]);

        if ($wfHistoryStudent->fetchColumn() !== false) {
            $wfStudentHistoryEnabled = true;
            $wfStudentHistoryToken = $_SESSION['wf_analytics_csrf'] ?? '';

            if (!is_string($wfStudentHistoryToken) || !preg_match('/^[a-f0-9]{64}$/D', $wfStudentHistoryToken)) {
                $wfStudentHistoryToken = bin2hex(random_bytes(32));
                $_SESSION['wf_analytics_csrf'] = $wfStudentHistoryToken;
            }
        }
    }
}


$page = APP_NAME . ' | ' . t('facilities');

// Read and validate URL filters
$search = trim(is_string($_GET['search'] ?? null) ? $_GET['search'] : '');
$search = mb_substr($search, 0, 150);

$type = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
$floor = is_string($_GET['floor'] ?? null) ? $_GET['floor'] : '';

$allowedTypes = ['lecture', 'lab', 'research_lab', 'studio', 'meeting', 'common_area', 'recreation', 'toilet', 'surau', 'other'];

if (!in_array($type, $allowedTypes, true)) {
    $type = '';
}

// Load available floors
$floorStatement = $pdo->query(
    'SELECT floor_id, floor_no
     FROM floors
     ORDER BY floor_no ASC'
);

$floors = $floorStatement->fetchAll();

$allowedFloors = array_map(
    'strval',
    array_column($floors, 'floor_id')
);

if (!in_array($floor, $allowedFloors, true)) {
    $floor = '';
}

// Build WHERE clauses
$where = [];
$params = [];

if ($search !== '') {
    $alias = wfResolveRoomAlias($search);
    $extra = '';
    if ($alias !== null) {
        if ($alias['mode'] === 'exact') {
            $extra = ' OR f.facility_name = :alias_exact OR f.facility_name LIKE :alias_prefix';
            $params[':alias_exact'] = $alias['value'];
            $params[':alias_prefix'] = $alias['value'] . ' (%';
        } else {
            $extra = ' OR f.facility_name LIKE :alias_like';
            $params[':alias_like'] = '%' . $alias['value'] . '%';
        }
    }

    $where[] = "(
        f.facility_name LIKE :search_name
        OR f.facility_name_ms LIKE :search_name_ms
        OR f.location_description LIKE :search_location
        OR f.location_description_ms LIKE :search_location_ms
        OR f.block_code LIKE :search_block
        $extra
    )";
    $params[':search_name'] = '%' . $search . '%';
    $params[':search_name_ms'] = '%' . $search . '%';
    $params[':search_location'] = '%' . $search . '%';
    $params[':search_location_ms'] = '%' . $search . '%';
    $params[':search_block'] = '%' . $search . '%';
}

if ($type !== '') {
    $where[] = 'f.facility_type = :type';
    $params[':type'] = $type;
}

if ($floor !== '') {
    $where[] = 'f.floor_id = :floor';
    $params[':floor'] = (int) $floor;
}

$whereSql = $where
    ? 'WHERE ' . implode(' AND ', $where)
    : '';

// Count filtered results
$countSql = "
    SELECT COUNT(*)
    FROM facilities AS f
    $whereSql
";

$countStatement = $pdo->prepare($countSql);
$countStatement->execute($params);

$totalFacilities = (int) $countStatement->fetchColumn();

// Pagination
$perPage = 9;
$totalPages = max(1, (int) ceil($totalFacilities / $perPage));

$pageNumber = filter_input(
    INPUT_GET,
    'page',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
) ?: 1;

$pageNumber = min($pageNumber, $totalPages);
$offset = ($pageNumber - 1) * $perPage;

// Retrieve matching facilities
$sql = "
    SELECT
        f.facility_id,
        f.facility_name,
        f.facility_name_ms,
        f.facility_type,
        f.capacity,
        f.location_description,
        f.location_description_ms,
        f.block_code,
        fl.floor_no
    FROM facilities AS f
    INNER JOIN floors AS fl
        ON f.floor_id = fl.floor_id
    $whereSql
    ORDER BY f.facility_name ASC
    LIMIT :limit OFFSET :offset
";

$statement = $pdo->prepare($sql);

foreach ($params as $key => $value) {
    $statement->bindValue(
        $key,
        $value,
        is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
    );
}

$statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
$statement->bindValue(':offset', $offset, PDO::PARAM_INT);

$statement->execute();

$facilities = $statement->fetchAll();

// Summary statistics
$stats = $pdo->query(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN facility_type = 'lecture' THEN 1 ELSE 0 END) AS lectures,
        SUM(CASE WHEN facility_type = 'lab' THEN 1 ELSE 0 END) AS labs
     FROM facilities"
)->fetch();

// Preserve filters in pagination links
function pageUrl($number, $search, $type, $floor)
{
    $query = array_filter(
        [
            'search' => $search,
            'type' => $type,
            'floor' => $floor,
            'page' => $number
        ],
        static fn($value) => $value !== ''
    );

    return 'facilities.php?' . http_build_query($query);
}

?>

<!DOCTYPE html>
<html lang="<?php echo e($language); ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="<?php echo e(t('directory_meta_description')); ?>">

    <title><?php echo e($page); ?></title>

    <!-- Application Favicon -->
    <link rel="icon" type="image/png"
        href="<?= e($baseUrl) ?>assets/images/branding/favicon.png">

    <link rel="apple-touch-icon"
        href="<?= e($baseUrl) ?>assets/images/branding/favicon.png">

    <link rel="stylesheet"
          href="<?php echo $baseUrl; ?>assets/css/app.css">

    <link rel="stylesheet"
        href="<?= e($baseUrl) ?>assets/css/facilities.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <script
        src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"
        defer>
    </script>

    <script
        src="<?php echo $baseUrl; ?>assets/js/app.js"
        defer>
    </script>


    <?php
    wfRenderPublicSearchAnalytics(
        $wfPublicAnalyticsConfig,
        $baseUrl
    );
    ?>
    <?php if ($wfStudentHistoryEnabled): ?>
        <script type="application/json" id="wf-student-search-history-config"><?=
            json_encode([
                'endpoint' => $baseUrl . 'api/student-search-history.php',
                'token' => $wfStudentHistoryToken,
                'language' => $language
            ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE)
        ?></script>
        <script src="<?= e($baseUrl) ?>assets/js/student-search-history.js" defer></script>
    <?php endif; ?>

</head>

<body class="wf-directory overflow-x-hidden bg-[#f5f5f7] font-sans text-ftmk-black">

    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <main id="main-content" class="min-h-screen pt-32 pb-24">

        <div class="mx-auto max-w-7xl px-5 sm:px-8 lg:px-12">

            <!-- Page Header -->
            <div class="mb-12 flex flex-col justify-between gap-6 sm:flex-row sm:items-end">

                <div class="max-w-2xl">

                    <p class="mb-4 text-xs font-bold tracking-[0.18em] text-[#A36B00] uppercase">
                        <?php echo e(t('directory_eyebrow')); ?>
                    </p>

                    <h1 class="text-4xl font-semibold tracking-[-0.05em] sm:text-6xl">
                        <?php echo e(t('directory_heading')); ?>
                    </h1>

                    <p class="mt-5 text-base leading-8 text-ftmk-grey">
                        <?php echo e(t('directory_intro')); ?>
                    </p>

                </div>

                <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-ftmk-yellow/20">
                    <i data-lucide="building-2" class="h-8 w-8"></i>
                </div>

            </div>

            <!-- Summary Statistics -->
            <div class="wf-directory-stats mb-8 grid grid-cols-3 gap-3 sm:gap-5">

                <?php
                $statCards = [
                    ['label' => t('directory_total_facilities'), 'value' => $stats['total'] ?? 0],
                    ['label' => t('directory_lecture_rooms'), 'value' => $stats['lectures'] ?? 0],
                    ['label' => t('directory_laboratories'), 'value' => $stats['labs'] ?? 0]
                ];
                ?>

                <?php foreach ($statCards as $index => $stat): ?>

                    <div class="rounded-2xl border border-black/5 bg-white p-4 sm:p-6">

                        <p class="text-[11px] font-medium text-ftmk-grey sm:text-sm">
                            <?php echo e($stat['label']); ?>
                        </p>

                        <p class="mt-3 text-2xl font-semibold tracking-tight sm:text-4xl">
                            <?php echo (int) $stat['value']; ?>
                        </p>

                        <div class="mt-4 h-1 w-10 rounded-full bg-ftmk-yellow"></div>

                    </div>

                <?php endforeach; ?>

            </div>

            <!-- Search and Filters -->
            <div class="wf-directory-filters mb-10 rounded-[26px] border border-black/5 bg-white p-5 shadow-sm sm:p-7">

                <form action="facilities.php" method="GET">

                    <div class="grid gap-4 lg:grid-cols-12">

                        <!-- Search -->
                        <div class="lg:col-span-6">

                            <label for="facility-search"
                                   class="mb-2 block text-xs font-semibold text-ftmk-grey">
                                <?php echo e(t('search_facilities')); ?>
                            </label>

                            <div id="facility-search-box" class="flex items-center gap-3 rounded-xl border border-gray-200 px-4 focus-within:border-ftmk-yellow">

                                <i data-lucide="search"
                                   class="h-5 w-5 shrink-0 text-gray-400"></i>

                                <input
                                    id="facility-search"
                                    type="search"
                                    name="search"
                                    value="<?php echo e($search); ?>"
                                    placeholder="<?php echo e(t('directory_search_placeholder')); ?>"
                                    class="w-full min-w-0 bg-transparent py-3.5 text-sm outline-none"
                                >

                            </div>

                        </div>

                        <!-- Facility Type -->
                        <div class="lg:col-span-3">

                            <label for="facility-type"
                                   class="mb-2 block text-xs font-semibold text-ftmk-grey">
                                <?php echo e(t('facility_type')); ?>
                            </label>

                            <select
                                id="facility-type"
                                name="type"
                                class="w-full rounded-xl border border-gray-200 bg-white px-4 py-3.5 text-sm outline-none focus:border-ftmk-yellow"
                            >

                                <option value=""><?php echo e(t('all_types')); ?></option>

                                <?php foreach ($allowedTypes as $availableType): ?>
                                    <option
                                        value="<?php echo e($availableType); ?>"
                                        <?php echo $type === $availableType ? 'selected' : ''; ?>
                                    >
                                        <?php echo e(t('type_' . $availableType)); ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>

                        </div>

                        <!-- Floor -->
                        <div class="lg:col-span-3">

                            <label for="facility-floor"
                                   class="mb-2 block text-xs font-semibold text-ftmk-grey">
                                <?php echo e(t('floor')); ?>
                            </label>

                            <select
                                id="facility-floor"
                                name="floor"
                                class="w-full rounded-xl border border-gray-200 bg-white px-4 py-3.5 text-sm outline-none focus:border-ftmk-yellow"
                            >

                                <option value=""><?php echo e(t('all_floors')); ?></option>

                                <?php foreach ($floors as $floorItem): ?>

                                    <option
                                        value="<?php echo (int) $floorItem['floor_id']; ?>"
                                        <?php echo $floor === (string) $floorItem['floor_id'] ? 'selected' : ''; ?>
                                    >

                                        <?php echo e(
                                            t('level') . ' ' . $floorItem['floor_no']
                                        ); ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                    </div>

                    <div class="mt-5 flex flex-wrap items-center gap-3">

                        <button
                            type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-full bg-ftmk-yellow px-6 py-3 text-sm font-semibold text-ftmk-black transition hover:bg-primary-hover"
                        >

                            <i data-lucide="search" class="h-4 w-4"></i>

                            <?php echo e(t('search_facilities')); ?>

                        </button>

                        <a
                            href="facilities.php"
                            class="inline-flex items-center gap-2 rounded-full border border-gray-200 px-5 py-3 text-sm font-medium text-ftmk-grey transition hover:bg-gray-100"
                        >

                            <i data-lucide="rotate-ccw" class="h-4 w-4"></i>

                            <?php echo e(t('directory_reset_filters')); ?>

                        </a>

                    </div>

                </form>

            </div>

            <!-- Results Header -->
            <div class="mb-6 flex flex-wrap items-center justify-between gap-4">

                <div>

                    <h2 class="text-xl font-semibold tracking-tight sm:text-2xl">
                        <?php echo e(t('directory_available')); ?>
                    </h2>

                    <p class="mt-1 text-sm text-ftmk-grey">
                        <?php echo e(sprintf(
                            t($totalFacilities === 1 ? 'directory_found_one' : 'directory_found_many'),
                            $totalFacilities
                        )); ?>
                    </p>

                </div>

                <span class="rounded-full border border-black/10 bg-white px-4 py-2 text-xs font-medium text-ftmk-grey">
                    <?php echo e(sprintf(t('directory_page_of'), $pageNumber, $totalPages)); ?>
                </span>

            </div>

            <!-- Facility Cards -->
            <?php if (empty($facilities)): ?>

                <div class="rounded-[28px] border border-black/5 bg-white px-6 py-20 text-center">

                    <div class="mx-auto mb-6 flex h-16 w-16 items-center justify-center rounded-2xl bg-[#f5f5f7]">
                        <i data-lucide="search-x" class="h-8 w-8 text-ftmk-grey"></i>
                    </div>

                    <h3 class="text-2xl font-semibold">
                        <?php echo e(t('no_facilities')); ?>
                    </h3>

                    <p class="mx-auto mt-3 max-w-md text-sm leading-7 text-ftmk-grey">
                        <?php echo e(t('directory_no_results_description')); ?>
                    </p>

                    <a
                        href="facilities.php"
                        class="mt-7 inline-flex rounded-full bg-ftmk-yellow px-6 py-3 text-sm font-semibold text-ftmk-black"
                    >
                        <?php echo e(t('clear_filters')); ?>
                    </a>

                </div>

            <?php else: ?>

                <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">

                    <?php foreach ($facilities as $facility): ?>

                        <?php
                        $facilityType = $facility['facility_type'];
                        $typeLabel = t('type_' . $facilityType);
                        $icon = match ($facilityType) {
                            'lecture' => 'graduation-cap',
                            'lab', 'research_lab' => 'monitor',
                            'studio' => 'palette',
                            'meeting' => 'users-round',
                            'common_area' => 'armchair',
                            'recreation' => 'gamepad-2',
                            'toilet' => 'toilet',
                            'surau' => 'moon-star',
                            default => 'building-2',
                        };

                        $facilityName = $language === 'ms'
                            ? ($facility['facility_name_ms'] ?: $facility['facility_name'])
                            : $facility['facility_name'];

                        $locationDescription = $language === 'ms'
                            ? ($facility['location_description_ms'] ?: $facility['location_description'])
                            : $facility['location_description'];

                        $floorLabel = t('level') . ' ' . $facility['floor_no'];
                        $capacityLabel = $facility['capacity'] === null
                            ? t('not_available')
                            : (int) $facility['capacity'] . ' ' . t('seats');
                        ?>

                        
                        <article
                            class="wf-facility-card group relative flex flex-col rounded-[26px] border border-black/5 bg-white p-7 transition-all duration-300 hover:-translate-y-1 hover:border-ftmk-yellow hover:shadow-[0_18px_45px_rgba(0,0,0,0.07)] focus-within:ring-2 focus-within:ring-ftmk-yellow"
                        >


                            <div class="mb-9 flex items-start justify-between">

                                <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-[#FFF4D6]">

                                    <i
                                        data-lucide="<?php echo e($icon); ?>"
                                        class="h-7 w-7"
                                    ></i>

                                </div>

                                <span class="facility-type-pill rounded-full bg-[#f5f5f7] px-3 py-1.5 text-[11px] font-semibold text-ftmk-grey">
                                    <?php echo e($typeLabel); ?>
                                </span>

                            </div>

                            <h3 class="text-xl font-semibold tracking-tight">
                                <?php echo e($facilityName); ?>
                            </h3>

                            <p class="mt-3 line-clamp-2 min-h-[48px] text-sm leading-6 text-ftmk-grey">
                                <?php echo e(
                                    $locationDescription
                                    ?: t('directory_location_fallback')
                                ); ?>
                            </p>

                            <div class="mt-7 flex flex-wrap gap-3">

                                <span class="inline-flex items-center gap-1.5 text-xs text-ftmk-grey">

                                    <i data-lucide="layers-2" class="h-4 w-4"></i>

                                    <?php echo e($floorLabel); ?>

                                </span>

                                <span class="inline-flex items-center gap-1.5 text-xs text-ftmk-grey">

                                    <i data-lucide="users" class="h-4 w-4"></i>

                                    <?php echo e($capacityLabel); ?>

                                </span>

                            </div>

                            
                            <div class="mt-auto pt-7">

                                <div class="border-t border-gray-100 pt-5">

                                    <a
                                        href="<?php echo $baseUrl; ?>pages/facility-details.php?id=<?php echo (int) $facility['facility_id']; ?>"
                                        class="after:absolute after:inset-0 after:content-[''] inline-flex items-center gap-2 text-sm font-semibold text-ftmk-black transition group-hover:text-[#A36B00] focus:outline-none"
                                        aria-label="<?php echo e(sprintf(t('directory_view_details_for'), $facilityName)); ?>"
                                    >

                                        <?php echo e(t('view_details')); ?>

                                        <i
                                            data-lucide="arrow-up-right"
                                            class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1 group-hover:-translate-y-1"
                                        ></i>

                                    </a>

                                </div>

                            </div>


                        </article>

                    <?php endforeach; ?>

                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>

                    <nav class="mt-12 flex flex-wrap items-center justify-center gap-2"
                         aria-label="<?php echo e(t('directory_pagination')); ?>">

                        <?php if ($pageNumber > 1): ?>

                            <a
                                href="<?php echo e(pageUrl($pageNumber - 1, $search, $type, $floor)); ?>"
                                class="rounded-xl border border-gray-200 bg-white px-4 py-3 text-sm font-medium hover:bg-gray-100"
                            >
                                <?php echo e(t('directory_previous')); ?>
                            </a>

                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                            <a
                                href="<?php echo e(pageUrl($i, $search, $type, $floor)); ?>"
                                aria-label="<?php echo e(sprintf(t('directory_go_to_page'), $i)); ?>"
                                <?php echo $i === $pageNumber ? 'aria-current="page"' : ''; ?>
                                class="flex h-11 w-11 items-center justify-center rounded-xl text-sm font-semibold transition
                                    <?php echo $i === $pageNumber
                                        ? 'bg-ftmk-yellow text-ftmk-black'
                                        : 'border border-gray-200 bg-white hover:bg-gray-100'; ?>"
                            >

                                <?php echo $i; ?>

                            </a>

                        <?php endfor; ?>

                        <?php if ($pageNumber < $totalPages): ?>

                            <a
                                href="<?php echo e(pageUrl($pageNumber + 1, $search, $type, $floor)); ?>"
                                class="rounded-xl border border-gray-200 bg-white px-4 py-3 text-sm font-medium hover:bg-gray-100"
                            >
                                <?php echo e(t('directory_next')); ?>
                            </a>

                        <?php endif; ?>

                    </nav>

                <?php endif; ?>

            <?php endif; ?>

        </div>

    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

</body>
</html>
