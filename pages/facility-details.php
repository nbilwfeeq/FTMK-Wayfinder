
<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

$page = APP_NAME . ' | ' . t('facility_details');

// Validate facility ID
$facilityId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$facility = null;

if ($facilityId !== false && $facilityId !== null) {

    $statement = $pdo->prepare(
        'SELECT
            f.facility_id,
            f.facility_name,
            f.facility_name_ms,
            f.block_code,
            f.map_room_number,
            f.facility_type,
            f.capacity,
            f.location_description,
            f.location_description_ms,
            f.created_at,
            f.updated_at,
            fl.floor_id,
            fl.floor_no,
            fl.description AS floor_description,
            fl.map_image_url
         FROM facilities AS f
         INNER JOIN floors AS fl
            ON f.floor_id = fl.floor_id
         WHERE f.facility_id = :facility_id
         LIMIT 1'
    );

    $statement->execute([
        ':facility_id' => $facilityId
    ]);

    $facility = $statement->fetch() ?: null;
}

if ($facility === null) {
    http_response_code(404);
}

$hasSvg = false;
$floorSvg = '';
$node = null;
$floorNo = 0;
$navigationUrl = $baseUrl . 'pages/map.php?mode=navigation';
$facilityName = '';
$locationDescription = '';
$typeLabel = '';
$typeIcon = 'building-2';
$floorLabel = '';
$capacityLabel = t('not_available');

if ($facility !== null) {
    $facilityName = $language === 'ms'
        ? ($facility['facility_name_ms'] ?: $facility['facility_name'])
        : $facility['facility_name'];

    $locationDescription = $language === 'ms'
        ? ($facility['location_description_ms'] ?: $facility['location_description'])
        : $facility['location_description'];

    $locationDescription = $locationDescription ?: t('details_location_unavailable');

    $facilityType = $facility['facility_type'];
    $typeLabel = t('type_' . $facilityType);

    $typeIcons = [
        'lecture' => 'graduation-cap',
        'lab' => 'monitor',
        'research_lab' => 'microscope',
        'studio' => 'palette',
        'meeting' => 'users',
        'common_area' => 'building-2',
        'recreation' => 'activity',
        'toilet' => 'toilet',
        'surau' => 'moon-star',
        'other' => 'building-2',
    ];
    $typeIcon = $typeIcons[$facilityType] ?? 'building-2';

    $floorLabel = t('level') . ' ' . (int) $facility['floor_no'];

    if ($facility['capacity'] !== null) {
        $capacityLabel = (int) $facility['capacity'] . ' ' . t('seats');
    }

    $page = APP_NAME . ' | ' . $facilityName;
    require_once __DIR__ . '/../includes/facility-navigation.php';
    $floorNo = (int) $facility['floor_no'];
    $floorSvg = 'assets/images/maps/floor-' . $floorNo . '.svg';
    $hasSvg = in_array($floorNo, [1,2,3,4], true) && is_file(__DIR__ . '/../' . $floorSvg);
    $node = fcnflsFacilityNode($facility);
    $navigationUrl = $baseUrl . 'pages/map.php?' . http_build_query(['mode'=>'navigation','floor'=>$floorNo,'facility'=>$facilityId,'destination'=>$node ? 'F'.$floorNo.'_'.$node['id'] : '']);
}

?>

<!DOCTYPE html>
<html lang="<?php echo e($language); ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="<?php echo e(t('details_meta_description')); ?>">

    <title><?php echo e($page); ?></title>

    <!-- Application Favicon -->
    <link rel="icon" type="image/png"
        href="<?= e($baseUrl) ?>assets/images/branding/favicon.png">

    <link rel="apple-touch-icon"
        href="<?= e($baseUrl) ?>assets/images/branding/favicon.png">

    <link rel="stylesheet"
          href="<?php echo $baseUrl; ?>assets/css/app.css">

    <link rel="stylesheet"
          href="<?= e($baseUrl) ?>assets/css/facility-details.css">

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

    <script
        src="<?= e($baseUrl) ?>assets/js/facility-details.js"
        defer>
    </script>

</head>

<body class="wf-details overflow-x-hidden bg-[#f5f5f7] font-sans text-ftmk-black">

    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <main id="main-content" class="min-h-screen pt-32 pb-24">

        <div class="mx-auto max-w-6xl px-5 sm:px-8 lg:px-12">

            <!-- Back Navigation -->
            <a
                href="<?php echo $baseUrl; ?>pages/facilities.php"
                class="mb-10 inline-flex items-center gap-2 text-sm font-medium text-ftmk-grey transition hover:text-ftmk-black"
            >

                <i data-lucide="arrow-left" class="h-4 w-4"></i>

                <?php echo e(t('back_to_facilities')); ?>

            </a>

            <?php if ($facility === null): ?>

                <!-- Facility Not Found -->
                <section class="rounded-[30px] border border-black/5 bg-white px-6 py-20 text-center shadow-sm">

                    <div class="mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-3xl bg-[#FFF4D6]">

                        <i
                            data-lucide="search-x"
                            class="h-10 w-10 text-ftmk-black"
                        ></i>

                    </div>

                    <p class="mb-3 text-xs font-bold tracking-[0.18em] text-[#A36B00] uppercase">
                        Error 404
                    </p>

                    <h1 class="text-3xl font-semibold tracking-tight sm:text-5xl">
                        <?php echo e(t('facility_not_found')); ?>
                    </h1>

                    <p class="mx-auto mt-5 max-w-md text-sm leading-7 text-ftmk-grey">
                        <?php echo e(t('details_not_found_description')); ?>
                    </p>

                    <a
                        href="<?php echo $baseUrl; ?>pages/facilities.php"
                        class="mt-8 inline-flex items-center gap-2 rounded-full bg-ftmk-yellow px-7 py-3.5 text-sm font-semibold text-ftmk-black transition hover:bg-primary-hover"
                    >

                        <i data-lucide="arrow-left" class="h-4 w-4"></i>

                        <?php echo e(t('explore_facilities')); ?>

                    </a>

                </section>

            <?php else: ?>

                <!-- Page Heading -->
                <div class="mb-10">

                    <div class="mb-5 flex flex-wrap items-center gap-3">

                        <span class="inline-flex items-center gap-2 rounded-full border border-ftmk-yellow/30 bg-[#FFF4D6] px-4 py-2 text-xs font-semibold text-[#8A5C00]">

                            <i
                                data-lucide="<?php echo e($typeIcon); ?>"
                                class="h-4 w-4"
                            ></i>

                            <?php echo e($typeLabel); ?>

                        </span>

                        <span class="text-xs text-ftmk-grey">
                            <?php echo e(t('details_facility_number')); ?> #<?php echo (int) $facility['facility_id']; ?>
                        </span>

                    </div>

                    <h1 class="max-w-4xl text-4xl font-semibold tracking-[-0.05em] sm:text-6xl">

                        <?php echo e($facilityName); ?>

                    </h1>

                    <p class="mt-5 max-w-2xl text-base leading-8 text-ftmk-grey">

                        <?php echo e(t('details_intro')); ?>

                    </p>

                </div>

                <a class="wf-mobile-directions" href="<?= e($navigationUrl) ?>">
                    <i data-lucide="navigation" aria-hidden="true"></i>
                    <?= e($language === 'ms' ? 'Dapatkan arah' : 'Get directions') ?>
                </a>

                <!-- Details Layout -->
                <div class="wf-detail-layout grid items-start gap-6 lg:grid-cols-12">

                    <!-- Main Details -->
                    <div class="space-y-6 lg:col-span-8">

                        <!-- Overview -->
                        <section class="rounded-[28px] border border-black/5 bg-white p-6 shadow-sm sm:p-9">

                            <div class="mb-8 flex items-center justify-between">

                                <div>
                                    <p class="mb-2 text-xs font-bold tracking-[0.15em] text-[#A36B00] uppercase">
                                        <?php echo e(t('facility_information')); ?>
                                    </p>

                                    <h2 class="text-2xl font-semibold tracking-tight">
                                        <?php echo e(t('details_overview')); ?>
                                    </h2>
                                </div>

                                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-[#FFF4D6]">
                                    <i
                                        data-lucide="<?php echo e($typeIcon); ?>"
                                        class="h-6 w-6"
                                    ></i>
                                </div>

                            </div>

                            <div class="wf-detail-facts grid gap-4 sm:grid-cols-2">

                                <!-- <?php echo e(t('facility_type')); ?> -->
                                <div class="rounded-2xl bg-[#f5f5f7] p-5">

                                    <i data-lucide="building-2" class="mb-5 h-6 w-6 text-[#A36B00]"></i>

                                    <p class="text-xs font-medium text-ftmk-grey">
                                        <?php echo e(t('facility_type')); ?>
                                    </p>

                                    <p class="mt-2 text-lg font-semibold">
                                        <?php echo e($typeLabel); ?>
                                    </p>

                                </div>

                                <!-- <?php echo e(t('capacity')); ?> -->
                                <div class="rounded-2xl bg-[#f5f5f7] p-5">

                                    <i data-lucide="users" class="mb-5 h-6 w-6 text-[#A36B00]"></i>

                                    <p class="text-xs font-medium text-ftmk-grey">
                                        <?php echo e(t('details_max_capacity')); ?>
                                    </p>

                                    <p class="mt-2 text-lg font-semibold">
                                        <?php echo e($capacityLabel); ?>
                                    </p>

                                </div>

                                <!-- <?php echo e(t('floor')); ?> -->
                                <div class="rounded-2xl bg-[#f5f5f7] p-5">

                                    <i data-lucide="layers-2" class="mb-5 h-6 w-6 text-[#A36B00]"></i>

                                    <p class="text-xs font-medium text-ftmk-grey">
                                        <?php echo e(t('details_located_on')); ?>
                                    </p>

                                    <p class="mt-2 text-lg font-semibold">
                                        <?php echo e($floorLabel); ?>
                                    </p>

                                </div>

                                <!-- Facility ID -->
                                <div class="rounded-2xl bg-[#f5f5f7] p-5">

                                    <i data-lucide="hash" class="mb-5 h-6 w-6 text-[#A36B00]"></i>

                                    <p class="text-xs font-medium text-ftmk-grey">
                                        <?php echo e(t('details_facility_id')); ?>
                                    </p>

                                    <p class="mt-2 text-lg font-semibold">
                                        #<?php echo (int) $facility['facility_id']; ?>
                                    </p>

                                </div>

                            </div>

                        </section>

                        <!-- Location Description -->
                        <section class="rounded-[28px] border border-black/5 bg-white p-6 shadow-sm sm:p-9">

                            <div class="mb-6 flex items-center gap-3">

                                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#FFF4D6]">
                                    <i data-lucide="map-pin" class="h-5 w-5"></i>
                                </div>

                                <h2 class="text-xl font-semibold">
                                    <?php echo e(t('details_location_heading')); ?>
                                </h2>

                            </div>

                            <p class="text-sm leading-8 text-ftmk-grey">
                                <?php echo e($locationDescription); ?>
                            </p>

                        </section>

                        <!-- Floor Plan Information -->
                        <section class="rounded-[28px] border border-black/5 bg-white p-6 shadow-sm sm:p-9">

                            <div class="mb-6 flex items-center gap-3">

                                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#FFF4D6]">
                                    <i data-lucide="map" class="h-5 w-5"></i>
                                </div>

                                <h2 class="text-xl font-semibold">
                                    <?php echo e(t('details_floor_plan')); ?>
                                </h2>

                            </div>

                            <?php if ($hasSvg): ?>
                                <div class="overflow-hidden rounded-2xl border border-gray-100 bg-[#f5f5f7]">
                                    <svg viewBox="0 0 1140 665" style="width:100%;height:auto" role="img" aria-label="<?= e($floorLabel) ?>">
                                        <image href="<?= e($baseUrl . $floorSvg) ?>" width="1140" height="665" />
                                        <?php if ($node && is_numeric($node['x'] ?? null) && is_numeric($node['y'] ?? null)): ?>
                                            <circle cx="<?= (float)$node['x'] ?>" cy="<?= (float)$node['y'] ?>" r="13" fill="#a23b58" stroke="white" stroke-width="4" />
                                        <?php endif; ?>
                                    </svg>
                                </div>
                                <p class="mt-4 text-xs text-ftmk-grey"><?= e($floorLabel) ?> · <?= e($node && is_numeric($node['x'] ?? null) && is_numeric($node['y'] ?? null) ? ($language === 'ms' ? 'Penanda pintu masuk' : 'Room entrance marker') : ($language === 'ms' ? 'Pelan aras' : 'Floor overview')) ?></p>
                            <?php elseif (!empty($facility['map_image_url'])): ?>

                                <div class="overflow-hidden rounded-2xl border border-gray-100 bg-[#f5f5f7]">

                                    <img
                                        src="<?php echo e($baseUrl . ltrim($facility['map_image_url'], '/')); ?>"
                                        alt="<?php echo e(sprintf(t('details_floor_plan_alt'), $floorLabel)); ?>"
                                        class="h-auto w-full object-contain"
                                        loading="lazy"
                                    >

                                </div>

                                <p class="mt-4 text-xs text-ftmk-grey">
                                    <?php echo e(sprintf(t('details_floor_plan_for'), $floorLabel)); ?>
                                </p>

                            <?php else: ?>

                                <div class="flex min-h-[230px] flex-col items-center justify-center rounded-2xl border border-dashed border-gray-200 bg-[#f5f5f7] px-5 text-center">

                                    <i data-lucide="map" class="mb-4 h-10 w-10 text-gray-400"></i>

                                    <p class="text-sm font-semibold">
                                        <?php echo e(t('details_floor_plan_soon')); ?>
                                    </p>

                                    <p class="mt-2 max-w-sm text-xs leading-6 text-ftmk-grey">
                                        <?php echo e(t('details_floor_plan_missing')); ?>
                                    </p>

                                </div>

                            <?php endif; ?>

                        </section>

                    </div>

                    <!-- Sidebar -->
                    <aside class="space-y-6 lg:col-span-4">

                        <!-- Navigation Card -->
                        <section class="wf-directions-card rounded-[28px] bg-[#FFF4D6] p-6 sm:p-8">

                            <div class="mb-7 flex h-14 w-14 items-center justify-center rounded-2xl bg-white">

                                <i data-lucide="navigation" class="h-7 w-7"></i>

                            </div>

                            <h2 class="text-2xl font-semibold tracking-tight">
                                <?php echo e(t('details_ready')); ?>
                            </h2>

                            <p class="mt-4 text-sm leading-7 text-ftmk-grey">
                                <?php echo e(t('details_navigation_description')); ?>
                            </p>

                            <a
                                href="<?= e($navigationUrl) ?>"
                                class="mt-7 inline-flex w-full items-center justify-center gap-2 rounded-full bg-ftmk-black px-5 py-3.5 text-sm font-semibold text-white transition hover:bg-ftmk-yellow hover:text-ftmk-black"
                            >

                                <i data-lucide="map-pinned" class="h-4 w-4"></i>

                                <?= e($language === 'ms' ? 'Dapatkan arah' : 'Get directions') ?>

                            </a>
                            <a class="mt-4 block text-sm font-semibold" href="<?= e($baseUrl . 'pages/map.php?floor=' . $floorNo) ?>"><?= e(t('details_view_campus_map')) ?></a>
                            <?php if (!$node): ?><p class="mt-3 text-xs"><?= e($language === 'ms' ? 'Pilih destinasi secara manual.' : 'Select your destination manually.') ?></p><?php endif; ?>
                        </section>

                        <!-- Quick Facts -->
                        <section class="rounded-[28px] border border-black/5 bg-white p-6 sm:p-8">

                            <h2 class="mb-6 text-lg font-semibold">
                                <?php echo e(t('details_quick_facts')); ?>
                            </h2>

                            <div class="space-y-5">

                                <div class="flex items-center justify-between gap-4">

                                    <span class="text-sm text-ftmk-grey">
                                        <?php echo e(t('details_category')); ?>
                                    </span>

                                    <span class="text-right text-sm font-semibold">
                                        <?php echo e($typeLabel); ?>
                                    </span>

                                </div>

                                <div class="border-t border-gray-100"></div>

                                <div class="flex items-center justify-between gap-4">

                                    <span class="text-sm text-ftmk-grey">
                                        <?php echo e(t('floor')); ?>
                                    </span>

                                    <span class="text-right text-sm font-semibold">
                                        <?php echo e($floorLabel); ?>
                                    </span>

                                </div>

                                <div class="border-t border-gray-100"></div>

                                <div class="flex items-center justify-between gap-4">

                                    <span class="text-sm text-ftmk-grey">
                                        <?php echo e(t('capacity')); ?>
                                    </span>

                                    <span class="text-right text-sm font-semibold">
                                        <?php echo e($capacityLabel); ?>
                                    </span>

                                </div>

                            </div>

                        </section>

                    </aside>

                </div>

            <?php endif; ?>

        </div>

    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

</body>
</html>
