
<?php
require_once __DIR__ . '/../config/app.php';

$baseUrl = '/dashboard/FTMK-wayfinder/';

$floorInput = filter_input(INPUT_GET, 'floor', FILTER_VALIDATE_INT);
$selectedFloor = in_array($floorInput, [1, 2, 3, 4], true)
    ? $floorInput
    : 1;

$facilityInput = filter_input(INPUT_GET, 'facility', FILTER_VALIDATE_INT);
$facilityId = ($facilityInput !== false && $facilityInput !== null && $facilityInput > 0)
    ? $facilityInput
    : null;

$navigationMode = ($_GET['mode'] ?? '') === 'navigation';
$destination = isset($_GET['destination']) && is_string($_GET['destination']) && preg_match('/^F[1-4]_n[0-9]+$/D', $_GET['destination']) ? $_GET['destination'] : '';
$isMalay = $language === 'ms';

$labels = [
    'title' => $isMalay ? 'Peta Interaktif FTMK' : 'FTMK Interactive Map',
    'subtitle' => $isMalay
        ? 'Terokai pelan lantai rasmi FTMK dan cari lokasi kemudahan mengikut aras.'
        : 'Explore the official FTMK floor plans and discover facilities by level.',
    'selectFloor' => $isMalay ? 'Pilih Aras' : 'Select Floor',
    'floor' => $isMalay ? 'Aras' : 'Level',
    'floorPlan' => $isMalay ? 'Pelan Lantai Rasmi' : 'Official Floor Plan',
    'zoomIn' => $isMalay ? 'Zum Masuk' : 'Zoom In',
    'zoomOut' => $isMalay ? 'Zum Keluar' : 'Zoom Out',
    'resetView' => $isMalay ? 'Set Semula Paparan' : 'Reset View',
    'instructions' => $isMalay
        ? 'Seret peta untuk bergerak. Cubit dengan dua jari atau gunakan butang zum atau roda tetikus untuk melihat dengan lebih dekat.'
        : 'Drag the map to move around. Pinch with two fingers or use the zoom buttons or mouse wheel for a closer look.',
    'navigation' => $isMalay ? 'Navigasi Dalaman' : 'Indoor Navigation',
    'navigationInfo' => $isMalay
        ? 'Gunakan Navigasi dalaman untuk mengimbas papan tanda bilik dan mencari laluan.'
        : 'Use Indoor navigation to scan a room sign and find a route.',
    'browse' => $isMalay ? 'Lihat Kemudahan' : 'Browse Facilities',
    'mapNotFound' => $isMalay
        ? 'Imej pelan lantai tidak dapat dimuatkan. Sila semak fail dalam folder maps.'
        : 'The floor plan image could not be loaded. Please check the maps folder.',
    'source' => $isMalay
        ? 'Sumber: Unit Teknikal dan Makmal FTMK, Semester I 2026/2027 (V.1)'
        : 'Source: FTMK Technical and Laboratory Unit, Semester I 2026/2027 (V.1)',
];

function fcnflsMapFloorUrl(int $floor, ?int $facilityId): string
{
    global $baseUrl;

    $params = ['floor' => $floor];

    // A facility selection belongs to its original floor.
    // Changing floors clears the pending facility selection.
    if ($facilityId !== null && $floor === $GLOBALS['selectedFloor']) {
        $params['facility'] = $facilityId;
    }

    return $baseUrl . 'pages/map.php?' . http_build_query($params);
}

$mapImage = $baseUrl . 'assets/images/maps/floor-' . $selectedFloor . '.png';
?>
<!DOCTYPE html>
<html lang="<?php echo e($language); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo e($labels['title']); ?> | <?= e(APP_NAME) ?></title>

    <!-- Application Favicon -->
    <link rel="icon" type="image/png"
        href="<?= e($baseUrl) ?>assets/images/branding/favicon.png">

    <link rel="apple-touch-icon"
        href="<?= e($baseUrl) ?>assets/images/branding/favicon.png">

    <meta name="description" content="<?php echo e($labels['subtitle']); ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="<?php echo e($baseUrl); ?>assets/css/app.css"
    >

    <style>
        /* Scoped styles for the interactive map viewer. */
        #map-viewport {
            position: relative;
            width: 100%;
            height: clamp(420px, 62vw, 650px);
            overflow: hidden;
            background: #111111;
            cursor: grab;
            touch-action: none;
            user-select: none;
            overscroll-behavior: contain;
        }

        #map-viewport.is-dragging {
            cursor: grabbing;
        }

        #map-content {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            transform-origin: 0 0;
            will-change: transform;
        }

        #map-floor-image {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
            pointer-events: none;
            -webkit-user-drag: none;
        }

        .map-control-button {
            display: inline-flex;
            width: 42px;
            height: 42px;
            align-items: center;
            justify-content: center;
            border: 1px solid #454545;
            border-radius: 12px;
            background: #303030;
            color: #FFFFFF;
            cursor: pointer;
            transition: background-color 180ms ease;
        }

        .map-control-button:hover {
            background: #454545;
        }

        .map-control-button:focus-visible {
            outline: 2px solid #FAB61A;
            outline-offset: 3px;
        }

        .map-control-button:disabled {
            opacity: 0.4;
            cursor: not-allowed;
        }

        @media (max-width: 640px) {
            #map-viewport {
                height: clamp(260px, 85vw, 440px);
            }

            .map-control-button {
                width: 44px;
                height: 44px;
            }
        }
    @media(max-width:640px){.map-page-section{padding-left:12px;padding-right:12px}#indoor-frame{border-radius:12px!important}.map-mode-links>a{flex:1;text-align:center;min-width:0}.map-mode-links{gap:8px}}
    </style>
</head>

<body class="min-h-screen bg-[#F5F5F7] font-sans text-ftmk-black dark:bg-[#141414] dark:text-white">

<?php include __DIR__ . '/../includes/navbar.php'; ?>

<main class="min-h-screen pt-[76px]">

    <!-- Page Heading -->
    <section class="mx-auto max-w-7xl px-5 pb-8 pt-12 sm:px-8 lg:px-12 lg:pt-16">

        <div class="mb-5 inline-flex items-center gap-2 rounded-full bg-ftmk-yellow/15 px-4 py-2 text-xs font-semibold text-[#A36B00] dark:text-ftmk-yellow">
            <i data-lucide="map-pinned" class="h-4 w-4"></i>
            <?= e(APP_NAME) ?>
        </div>

        <h1 class="text-3xl font-bold tracking-tight sm:text-4xl lg:text-5xl">
            <?php echo e($labels['title']); ?>
        </h1>

        <p class="mt-4 max-w-2xl text-sm leading-7 text-ftmk-grey dark:text-[#B8B8B8] sm:text-base">
            <?php echo e($labels['subtitle']); ?>
        </p>

    </section>

    <section class="mx-auto max-w-7xl px-5 pb-8 sm:px-8 lg:px-12">
        <div class="map-mode-links flex flex-wrap gap-3" aria-label="Map mode">
            <?php foreach (['plans' => ($isMalay ? 'Pelan lantai' : 'Explore floor plans'), 'navigation' => ($isMalay ? 'Navigasi dalaman' : 'Indoor navigation')] as $mode => $label): ?>
                <a class="rounded-xl border px-4 py-3 text-sm font-semibold <?= ($navigationMode === ($mode === 'navigation')) ? 'bg-ftmk-yellow text-ftmk-black' : 'bg-white' ?>" href="<?= e($baseUrl . 'pages/map.php?' . http_build_query(['mode'=>$mode,'floor'=>$selectedFloor,'facility'=>$facilityId,'destination'=>$destination])) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php if ($navigationMode): ?>
        <section class="map-page-section mx-auto max-w-7xl px-5 pb-20 sm:px-8 lg:px-12">
            <iframe id="indoor-frame" title="Indoor navigation" src="<?= e($baseUrl . 'indoor-navigation.php?' . http_build_query(['destination'=>$destination,'floor'=>$selectedFloor,'lang'=>$language])) ?>" style="width:100%;min-height:650px;border:0;border-radius:18px;display:block" ></iframe>
        </section>
        <script>
        window.addEventListener('message', event => {
            const frame = document.getElementById('indoor-frame');
            if (event.origin !== location.origin || event.source !== frame.contentWindow || event.data?.type !== 'fcnfls-height') return;
            const height = Number(event.data.height);
            if (Number.isFinite(height)) frame.style.height = Math.max(650, Math.min(12000, height + 8)) + 'px';
        });
        </script>
    <?php else: ?>
    <!-- Main Map Layout -->
    <section class="map-page-section mx-auto max-w-7xl px-5 pb-20 sm:px-8 lg:px-12">

        <div class="grid gap-6 lg:grid-cols-[270px_minmax(0,1fr)]">

            <!-- Left Sidebar -->
            <aside class="space-y-5">

                <!-- Floor Selector -->
                <div class="rounded-[24px] border border-black/5 bg-white p-6 shadow-sm dark:border-[#414141] dark:bg-[#242424]">

                    <div class="mb-5 flex items-center gap-3">

                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-ftmk-yellow/20 text-[#A36B00] dark:text-ftmk-yellow">
                            <i data-lucide="layers-3" class="h-5 w-5"></i>
                        </div>

                        <h2 class="text-base font-bold">
                            <?php echo e($labels['selectFloor']); ?>
                        </h2>

                    </div>

                    <div class="grid grid-cols-2 gap-3 lg:grid-cols-1">

                        <?php for ($floor = 1; $floor <= 4; $floor++): ?>

                            <?php $isSelected = $floor === $selectedFloor; ?>

                            <a
                                href="<?php echo e(fcnflsMapFloorUrl($floor, $facilityId)); ?>"
                                <?php echo $isSelected ? 'aria-current="page"' : ''; ?>
                                class="flex items-center justify-between rounded-xl border px-4 py-3.5 text-sm font-semibold transition
                                <?php echo $isSelected
                                    ? 'border-ftmk-yellow bg-ftmk-yellow text-[#111111]'
                                    : 'border-gray-200 bg-[#F5F5F7] text-ftmk-grey hover:border-ftmk-yellow dark:border-[#414141] dark:bg-[#303030] dark:text-white'; ?>"
                            >

                                <span>
                                    <?php echo e($labels['floor']); ?>
                                    <?php echo $floor; ?>
                                </span>

                                <?php if ($isSelected): ?>
                                    <i data-lucide="check" class="h-4 w-4"></i>
                                <?php else: ?>
                                    <i data-lucide="arrow-up-right" class="h-4 w-4"></i>
                                <?php endif; ?>

                            </a>

                        <?php endfor; ?>

                    </div>

                </div>

                <!-- Navigation Status -->
                <div class="rounded-[24px] border border-black/5 bg-white p-6 shadow-sm dark:border-[#414141] dark:bg-[#242424]">

                    <div class="mb-4 flex h-11 w-11 items-center justify-center rounded-xl bg-ftmk-yellow/20 text-[#A36B00] dark:text-ftmk-yellow">
                        <i data-lucide="route" class="h-5 w-5"></i>
                    </div>

                    <h2 class="text-base font-bold">
                        <?php echo e($labels['navigation']); ?>
                    </h2>

                    <p class="mt-3 text-sm leading-7 text-ftmk-grey dark:text-[#B8B8B8]">
                        <?php echo e($labels['navigationInfo']); ?>
                    </p>

                    <a
                        href="<?php echo e($baseUrl); ?>pages/facilities.php"
                        class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-ftmk-black hover:text-[#A36B00] dark:text-ftmk-yellow"
                    >
                        <?php echo e($labels['browse']); ?>
                        <i data-lucide="arrow-up-right" class="h-4 w-4"></i>
                    </a>

                </div>

            </aside>

            <!-- Map Viewer -->
            <div class="min-w-0 overflow-hidden rounded-[28px] border border-black/5 bg-white shadow-sm dark:border-[#414141] dark:bg-[#242424]">

                <!-- Toolbar -->
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-gray-200 px-5 py-5 dark:border-[#414141] sm:px-7">

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#A36B00] dark:text-ftmk-yellow">
                            <?php echo e($labels['floorPlan']); ?>
                        </p>

                        <h2 class="mt-1 text-xl font-bold">
                            <?php echo e($labels['floor']); ?>
                            <?php echo $selectedFloor; ?>
                        </h2>
                    </div>

                    <div class="flex items-center gap-2">

                        <button
                            id="map-zoom-out"
                            type="button"
                            class="map-control-button"
                            title="<?php echo e($labels['zoomOut']); ?>"
                            aria-label="<?php echo e($labels['zoomOut']); ?>"
                        >
                            <i data-lucide="minus" class="h-5 w-5"></i>
                        </button>

                        <span
                            id="map-zoom-label"
                            class="min-w-[52px] text-center text-xs font-semibold tabular-nums text-ftmk-grey dark:text-[#D0D0D0]"
                            aria-live="polite"
                        >
                            100%
                        </span>

                        <button
                            id="map-zoom-in"
                            type="button"
                            class="map-control-button"
                            title="<?php echo e($labels['zoomIn']); ?>"
                            aria-label="<?php echo e($labels['zoomIn']); ?>"
                        >
                            <i data-lucide="plus" class="h-5 w-5"></i>
                        </button>

                        <button
                            id="map-reset"
                            type="button"
                            class="map-control-button"
                            title="<?php echo e($labels['resetView']); ?>"
                            aria-label="<?php echo e($labels['resetView']); ?>"
                        >
                            <i data-lucide="maximize" class="h-5 w-5"></i>
                        </button>

                    </div>

                </div>

                <!-- Interactive Floor Plan -->
                <div
                    id="map-viewport"
                    aria-label="<?php echo e($labels['floorPlan'] . ' - ' . $labels['floor'] . ' ' . $selectedFloor); ?>"
                >

                    <div id="map-content">

                        <img
                            id="map-floor-image"
                            src="<?php echo e($mapImage); ?>"
                            alt="<?php echo e($labels['floorPlan'] . ' - ' . $labels['floor'] . ' ' . $selectedFloor); ?>"
                            draggable="false"
                        >


                    </div>

                    <!-- Image Loading Error -->
                    <div
                        id="map-error"
                        class="absolute inset-0 hidden flex-col items-center justify-center bg-[#181818] px-6 text-center text-sm text-white"
                        role="alert"
                    >
                        <i data-lucide="image-off" class="mb-4 h-10 w-10 text-ftmk-yellow"></i>

                        <p>
                            <?php echo e($labels['mapNotFound']); ?>
                        </p>
                    </div>

                </div>

                <!-- Viewer Instructions -->
                <div class="border-t border-gray-200 px-5 py-5 dark:border-[#414141] sm:px-7">

                    <div class="flex items-start gap-3">

                        <i data-lucide="mouse-pointer-2" class="mt-0.5 h-4 w-4 shrink-0 text-[#A36B00] dark:text-ftmk-yellow"></i>

                        <p class="text-xs leading-6 text-ftmk-grey dark:text-[#B8B8B8]">
                            <?php echo e($labels['instructions']); ?>
                        </p>

                    </div>

                    <p class="mt-3 text-[11px] leading-5 text-ftmk-grey dark:text-[#999999]">
                        <?php echo e($labels['source']); ?>
                    </p>

                </div>

            </div>

        </div>

    </section>
    <?php endif; ?>

</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script src="<?php echo e($baseUrl); ?>assets/js/app.js"></script>
<script src="<?php echo e($baseUrl); ?>assets/js/map.js?v=4a"></script>

</body>
</html>
