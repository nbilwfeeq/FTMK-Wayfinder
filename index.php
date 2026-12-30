<?php

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/public-search-analytics.php';
require_once __DIR__ . '/includes/facility-aliases.php';

$wfPublicAnalyticsConfig =
    wfPublicSearchAnalyticsConfig($baseUrl);


$page = APP_NAME . ' | Your Campus, Reimagined.';

// ==========================================
// BILINGUAL CONTENT
// ==========================================

$landingTranslations = [

    'discover' => ['Discover', 'Kenali'],
    'explore' => ['Explore', 'Terokai'],
    'navigate' => ['Navigate', 'Navigasi'],
    'arrive' => ['Arrive', 'Tiba'],

    'hero_eyebrow' => [
        'Your journey starts here',
        'Perjalanan anda bermula di sini'
    ],

    'hero_first' => [
        'Your campus.',
        'Kampus anda.'
    ],

    'hero_second' => [
        'Your journey.',
        'Perjalanan anda.'
    ],

    'hero_third' => [
        'Reimagined.',
        'Diberi nafas baharu.'
    ],

    'hero_description' => [
        'One campus. Countless destinations. Discover a smarter way to experience FTMK.',
        'Satu kampus. Pelbagai destinasi. Alami cara yang lebih pintar untuk menerokai FTMK.'
    ],

    'begin' => [
        'Begin your journey',
        'Mulakan perjalanan'
    ],

    'explore_first' => [
        'Everything',
        'Segalanya'
    ],

    'explore_second' => [
        'within reach.',
        'dalam jangkauan.'
    ],

    'explore_description' => [
        'From lecture rooms to research laboratories, discover the spaces that make up your campus.',
        'Daripada bilik kuliah hingga makmal penyelidikan, terokai ruang yang terdapat di kampus anda.'
    ],

    'continue' => [
        'Continue journey',
        'Teruskan perjalanan'
    ],

    'navigate_first' => [
        'Never lose',
        'Jangan sesat'
    ],

    'navigate_second' => [
        'your way.',
        'lagi.'
    ],

    'navigate_description' => [
        'Explore intuitive campus maps, discover facility locations and navigate your surroundings with confidence.',
        'Terokai peta kampus, ketahui lokasi fasiliti dan navigasi persekitaran anda dengan yakin.'
    ],

    'almost_there' => [
        'Almost there',
        'Hampir tiba'
    ],

    'destination_reached' => [
        'Destination reached',
        'Destinasi dicapai'
    ],

    'arrive_title' => [
        "You've arrived.",
        'Anda telah tiba.'
    ],

    'arrive_description' => [
        'Your next campus adventure is just one search away. Where would you like to go?',
        'Pengembaraan kampus anda yang seterusnya bermula dengan satu carian. Ke manakah anda ingin pergi?'
    ],

    'find_destination' => [
        'Find your next destination',
        'Cari destinasi seterusnya'
    ],

    'scroll_explore' => [
        'Scroll to explore',
        'Tatal untuk meneroka'
    ],

    'completed' => [
        'Completed',
        'Selesai'
    ],

    'replay' => [
        'Replay journey',
        'Ulang perjalanan'
    ],

    'campus_levels' => [
        'Campus levels',
        'Aras kampus'
    ],

    'connected_campus' => [
        'Connected campus',
        'Kampus terhubung'
    ],

    'live_data' => [
        'Live campus data',
        'Data kampus semasa'
    ],

    'map_preview' => [
        'Campus navigation preview',
        'Pratonton navigasi kampus'
    ],

    'illustration' => [
        'Illustrative map',
        'Ilustrasi peta'
    ],

    'starting_point' => [
        'Starting point',
        'Titik permulaan'
    ],

    'destination' => [
        'Destination',
        'Destinasi'
    ],

    'suggestions' => [
        'Suggested facilities',
        'Cadangan fasiliti'
    ],

    'no_suggestions' => [
        'No matching suggestions. Try another keyword.',
        'Tiada cadangan sepadan. Cuba kata kunci lain.'
    ],

    'quick_search' => [
        'Jump to facility search',
        'Lompat ke carian fasiliti'
    ],

    'journey_progress' => [
        'Journey progress',
        'Kemajuan perjalanan'
    ],

    'facility_categories' => [
        'Facility categories',
        'Kategori fasiliti'
    ]
];

function lt(string $key): string
{
    global $landingTranslations, $language;

    return $landingTranslations[$key][
        $language === 'ms' ? 1 : 0
    ] ?? $key;
}

// ==========================================
// LIVE DATABASE STATISTICS
// ==========================================

$landingStats = [
    'total' => null,
    'floors' => null
];

$categoryCounts = [];
$facilitySuggestions = [];
$landingDataAvailable = false;

try {

    $landingStats['total'] = (int) $pdo
        ->query('SELECT COUNT(*) FROM facilities')
        ->fetchColumn();

    $landingStats['floors'] = (int) $pdo
        ->query('SELECT COUNT(*) FROM floors')
        ->fetchColumn();

    $categoryStatement = $pdo->query(
        'SELECT facility_type, COUNT(*) AS total
         FROM facilities
         GROUP BY facility_type'
    );

    foreach ($categoryStatement->fetchAll() as $row) {

        $categoryCounts[$row['facility_type']] =
            (int) $row['total'];
    }

    $suggestionStatement = $pdo->query(
        'SELECT
            f.facility_id,
            f.facility_name,
            f.facility_name_ms,
            f.facility_type,
            f.block_code,
            fl.floor_no
         FROM facilities AS f
         INNER JOIN floors AS fl
            ON f.floor_id = fl.floor_id
         ORDER BY f.facility_name ASC
         LIMIT 1000'
    );

    foreach ($suggestionStatement->fetchAll() as $row) {

        $facilitySuggestions[] = [

            'id' => (int) $row['facility_id'],

            'name' => $language === 'ms'
                ? ($row['facility_name_ms']
                    ?: $row['facility_name'])
                : $row['facility_name'],

            'nameEn' => $row['facility_name'],

            'nameMs' => $row['facility_name_ms'] ?? '',

            'type' => t(
                'type_' . $row['facility_type']
            ),

            'level' => t('level')
                . ' ' . $row['floor_no'],

            'block' => $row['block_code'] ?? '',

            'url' => $baseUrl
                . 'pages/facility-details.php?id='
                . (int) $row['facility_id']
        ];
    }

    $landingDataAvailable = true;

} catch (PDOException $exception) {

    error_log(
        'FCNFLS landing data: '
        . $exception->getMessage()
    );
}

// ==========================================
// FACILITY CATEGORIES
// ==========================================

$landingCategories = [

    [
        'type' => 'lecture',
        'icon' => 'graduation-cap',
        'class' => 'lecture'
    ],

    [
        'type' => 'lab',
        'icon' => 'monitor',
        'class' => 'laboratory'
    ],

    [
        'type' => 'research_lab',
        'icon' => 'microscope',
        'class' => 'research'
    ],

    [
        'type' => 'studio',
        'icon' => 'palette',
        'class' => 'studio'
    ],

    [
        'type' => 'meeting',
        'icon' => 'users-round',
        'class' => 'meeting'
    ],

    [
        'type' => 'common_area',
        'icon' => 'armchair',
        'class' => 'common'
    ]
];

$landingStages = [
    'discover',
    'explore',
    'navigate',
    'arrive'
];

?>

<!DOCTYPE html>
<html lang="<?= e($language) ?>">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="description"
        content="<?= e(t('home_meta_description')) ?>"
    >

    <title><?= e($page) ?></title>

    <!-- FCNFLS Favicon -->
    <link rel="icon" type="image/png"
        href="<?= e($baseUrl) ?>assets/images/branding/favicon.png">

    <link rel="apple-touch-icon"
        href="<?= e($baseUrl) ?>assets/images/branding/favicon.png">

    <!-- EXISTING GLOBAL CSS -->

    <link
        rel="stylesheet"
        href="<?= e($baseUrl) ?>assets/css/app.css"
    >

    <!-- LANDING PAGE CSS -->

    <link
        rel="stylesheet"
        href="<?= e($baseUrl) ?>assets/css/landing.css"
    >

    <!-- GOOGLE FONTS -->

    <link
        rel="preconnect"
        href="https://fonts.googleapis.com"
    >

    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <!-- LUCIDE ICONS -->

    <script
        src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"
        defer
    ></script>

    <!-- EXISTING GLOBAL JAVASCRIPT -->

    <script
        src="<?= e($baseUrl) ?>assets/js/app.js"
        defer
    ></script>

    <!-- LANDING JAVASCRIPT -->

    <script
        src="<?= e($baseUrl) ?>assets/js/landing.js"
        defer
    ></script>
    <script src="<?= e($baseUrl) ?>assets/js/landing-auth-gate.js" defer></script>


    <?php
    wfRenderPublicSearchAnalytics(
        $wfPublicAnalyticsConfig,
        $baseUrl
    );
    ?>

</head>

<body class="landing-page font-sans">

    <!-- EXISTING NAVBAR -->

    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <!-- TOP JOURNEY PROGRESS -->

    <div
        class="landing-top-progress"
        id="landing-top-progress"
        role="progressbar"
        aria-label="<?= e(lt('journey_progress')) ?>"
        aria-valuemin="0"
        aria-valuemax="100"
        aria-valuenow="0"
    >
        <div id="landing-top-fill"></div>
    </div>

    <!-- MAIN JOURNEY -->

    <main id="landing-journey">

        <!-- CONTINUOUS NAVIGATION LINE -->

        <div
            class="landing-rail"
            id="landing-rail"
            aria-hidden="true"
        >

            <div
                class="landing-rail-fill"
                id="landing-rail-fill"
            ></div>

            <div
                class="landing-traveler"
                id="landing-traveler"
            >
                <span></span>
            </div>

        </div>

        <!-- ================================== -->
        <!-- 01 - DISCOVER -->
        <!-- ================================== -->

        <section
            id="journey-discover"
            class="landing-scene landing-hero"
            data-stage="0"
        >

            <span class="landing-checkpoint"></span>

            <div class="landing-container landing-hero-grid">

                <!-- HERO CONTENT -->

                <div class="landing-hero-content">

                    <p class="landing-eyebrow landing-entrance">

                        01 — <?= e(lt('hero_eyebrow')) ?>

                    </p>

                    <h1 class="landing-hero-title landing-entrance">

                        <span><?= e(lt('hero_first')) ?></span>

                        <span><?= e(lt('hero_second')) ?></span>

                        <span class="landing-accent">
                            <?= e(lt('hero_third')) ?>
                        </span>

                    </h1>

                    <p class="landing-description landing-entrance">

                        <?= e(lt('hero_description')) ?>

                    </p>

                    <div class="landing-actions landing-entrance">

                        <a
                            href="#journey-explore"
                            class="landing-button landing-button-primary"
                        >

                            <?= e(lt('begin')) ?>

                            <i data-lucide="arrow-down"></i>

                        </a>

                    </div>

                </div>

                <!-- INTERACTIVE CAMPUS VISUAL -->

                <div
                    class="landing-campus-visual landing-entrance"
                    id="landing-campus-visual"
                >

                    <div class="landing-visual-header">

                        <span>
                            <span class="landing-live-dot"></span>
                            FTMK / UTEM
                        </span>

                        <i data-lucide="scan"></i>

                    </div>

                    <div
                        class="landing-campus-art"
                        id="landing-campus-art"
                    >

                        <svg
                            viewBox="0 0 480 420"
                            class="landing-campus-svg"
                            aria-hidden="true"
                        >

                            <defs>

                                <pattern
                                    id="campus-grid"
                                    width="25"
                                    height="25"
                                    patternUnits="userSpaceOnUse"
                                >
                                    <path
                                        d="M25 0H0V25"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-opacity=".07"
                                    />
                                </pattern>

                                <g id="campus-floor">

                                    <path
                                        class="campus-floor-side"
                                        d="M45 85 L240 0 L435 85
                                           L240 170 L45 85
                                           V98 L240 183 L435 98 V85"
                                    />

                                    <path
                                        class="campus-floor-top"
                                        d="M45 85 L240 0
                                           L435 85 L240 170 Z"
                                    />

                                    <?php for ($r = 0; $r < 3; $r++): ?>

                                        <?php for ($c = 0; $c < 3; $c++): ?>

                                            <path
                                                class="campus-room"
                                                d="M<?= 60 + $r * 60 + $c * 60 ?>
                                                   <?= 85 - $r * 26 + $c * 26 ?>
                                                   l54 -23 l54 23 l-54 23 Z"
                                            />

                                        <?php endfor; ?>

                                    <?php endfor; ?>

                                </g>

                            </defs>

                            <rect
                                width="480"
                                height="420"
                                fill="url(#campus-grid)"
                            />

                            <ellipse
                                cx="240"
                                cy="372"
                                rx="190"
                                ry="25"
                                class="campus-shadow"
                            />

                            <?php for ($level = 1; $level <= 4; $level++): ?>

                                <g
                                    class="campus-layer"
                                    style="--layer: <?= $level ?>;"
                                    transform="translate(0, <?= 22 + (4 - $level) * 65 ?>)"
                                >

                                    <use href="#campus-floor"/>

                                    <text
                                        x="10"
                                        y="90"
                                        class="campus-level-label"
                                    >
                                        0<?= $level ?>
                                    </text>

                                </g>

                            <?php endfor; ?>

                            <g transform="translate(0,22)">

                                <path
                                    d="M95 105 L165 135 L285 82 L350 110"
                                    class="campus-route-glow"
                                />

                                <path
                                    d="M95 105 L165 135 L285 82 L350 110"
                                    class="campus-route"
                                />

                                <circle
                                    cx="95"
                                    cy="105"
                                    r="13"
                                    class="campus-pulse"
                                />

                                <circle
                                    cx="95"
                                    cy="105"
                                    r="5"
                                    fill="#FAB61A"
                                />

                                <g class="campus-pin">

                                    <path
                                        d="M350 110
                                           C340 96 330 86 330 74
                                           A20 20 0 0 1 370 74
                                           C370 86 360 96 350 110Z"
                                        fill="#FAB61A"
                                    />

                                    <circle
                                        cx="350"
                                        cy="74"
                                        r="7"
                                        fill="#171717"
                                    />

                                </g>

                            </g>

                        </svg>

                    </div>

                    <div class="landing-visual-footer">

                        <span>
                            <i data-lucide="layers"></i>
                            <?= e(lt('map_preview')) ?>
                        </span>

                        <span><?= e(lt('illustration')) ?></span>

                    </div>

                </div>

            </div>

        </section>

        <!-- ================================== -->
        <!-- 02 - EXPLORE -->
        <!-- ================================== -->

        <section
            id="journey-explore"
            class="landing-scene"
            data-stage="1"
        >

            <span class="landing-checkpoint"></span>

            <div class="landing-container">

                <div class="landing-reveal">

                    <p class="landing-eyebrow">
                        02 — <?= e(lt('explore')) ?>
                    </p>

                    <h2 class="landing-section-title">

                        <?= e(lt('explore_first')) ?>

                        <br>

                        <span class="landing-accent">
                            <?= e(lt('explore_second')) ?>
                        </span>

                    </h2>

                    <p class="landing-description">
                        <?= e(lt('explore_description')) ?>
                    </p>

                </div>

                <!-- LIVE STATISTICS -->

                <div class="landing-stats landing-reveal">

                    <div class="landing-stat">

                        <i data-lucide="building-2"></i>

                        <strong
                            <?php if ($landingStats['total'] !== null): ?>
                                data-count="<?= $landingStats['total'] ?>"
                            <?php endif; ?>
                        >
                            <?= $landingStats['total'] ?? '—' ?>
                        </strong>

                        <span>
                            <?= e(t('directory_total_facilities')) ?>
                        </span>

                    </div>

                    <div class="landing-stat">

                        <i data-lucide="layers"></i>

                        <strong
                            <?php if ($landingStats['floors'] !== null): ?>
                                data-count="<?= $landingStats['floors'] ?>"
                            <?php endif; ?>
                        >
                            <?= $landingStats['floors'] ?? '—' ?>
                        </strong>

                        <span><?= e(lt('campus_levels')) ?></span>

                    </div>

                    <div class="landing-stat">

                        <i data-lucide="map-pinned"></i>

                        <strong data-count="1">01</strong>

                        <span><?= e(lt('connected_campus')) ?></span>

                    </div>

                </div>

                <?php if ($landingDataAvailable): ?>

                    <div class="landing-data-label">

                        <span class="landing-live-dot"></span>

                        <?= e(lt('live_data')) ?>

                    </div>

                <?php endif; ?>

                <!-- FACILITY BENTO GRID -->

                <div
                    class="landing-bento"
                    aria-label="<?= e(lt('facility_categories')) ?>"
                >

                    <?php foreach ($landingCategories as $index => $category): ?>

                        <a
                            href="<?= e(
                                $baseUrl
                                . 'pages/facilities.php?type='
                                . $category['type']
                            ) ?>"
                            class="landing-tile landing-reveal"
                            data-tilt-card
                            style="--delay: <?= $index * 70 ?>ms"
                        >

                            <div class="landing-tile-decoration"></div>

                            <div class="landing-tile-top">

                                <span class="landing-tile-icon">

                                    <i data-lucide="<?= e($category['icon']) ?>"></i>

                                </span>

                                <span class="landing-tile-arrow">

                                    <i data-lucide="arrow-up-right"></i>

                                </span>

                            </div>

                            <div class="landing-tile-bottom">

                                <span class="landing-tile-count">

                                    <?= $landingDataAvailable
                                        ? str_pad(
                                            (string) (
                                                $categoryCounts[
                                                    $category['type']
                                                ] ?? 0
                                            ),
                                            2,
                                            '0',
                                            STR_PAD_LEFT
                                        )
                                        : '—'
                                    ?>

                                </span>

                                <h3>

                                    <?= e(t(
                                        'type_' . $category['type']
                                    )) ?>

                                </h3>

                            </div>

                        </a>

                    <?php endforeach; ?>

                </div>

                <div class="landing-actions landing-reveal">

                    <a
                        href="#journey-navigate"
                        class="landing-button landing-button-primary"
                    >

                        <?= e(lt('continue')) ?>

                        <i data-lucide="arrow-down"></i>

                    </a>

                    <a
                        href="<?= e($baseUrl) ?>pages/facilities.php"
                        class="landing-text-link"
                    >

                        <?= e(t('explore_facilities')) ?>

                        <i data-lucide="arrow-up-right"></i>

                    </a>

                </div>

            </div>

        </section>

        <!-- ================================== -->
        <!-- 03 - NAVIGATE -->
        <!-- ================================== -->

        <section
            id="journey-navigate"
            class="landing-scene"
            data-stage="2"
        >

            <span class="landing-checkpoint"></span>

            <div class="landing-container">

                <div class="landing-reveal">

                    <p class="landing-eyebrow">
                        03 — <?= e(lt('navigate')) ?>
                    </p>

                    <h2 class="landing-section-title">

                        <?= e(lt('navigate_first')) ?>

                        <br>

                        <span class="landing-accent">
                            <?= e(lt('navigate_second')) ?>
                        </span>

                    </h2>

                    <p class="landing-description">

                        <?= e(lt('navigate_description')) ?>

                    </p>

                </div>

                <!-- ANIMATED MAP PREVIEW -->

                <div class="landing-map-panel landing-reveal">

                    <div class="landing-map-header">

                        <div>

                            <span class="landing-live-dot"></span>

                            <?= e(lt('map_preview')) ?>

                        </div>

                        <span><?= e(lt('illustration')) ?></span>

                    </div>

                    <div class="landing-map-canvas">

                        <svg
                            viewBox="0 0 800 340"
                            aria-hidden="true"
                        >

                            <defs>

                                <pattern
                                    id="landing-map-grid"
                                    width="24"
                                    height="24"
                                    patternUnits="userSpaceOnUse"
                                >

                                    <path
                                        d="M24 0H0V24"
                                        stroke="currentColor"
                                        stroke-opacity=".06"
                                        fill="none"
                                    />

                                </pattern>

                            </defs>

                            <rect
                                width="800"
                                height="340"
                                fill="url(#landing-map-grid)"
                            />

                            <g class="landing-map-rooms">

                                <rect x="45" y="30" width="150" height="105" rx="8"/>
                                <rect x="210" y="30" width="150" height="105" rx="8"/>
                                <rect x="375" y="30" width="150" height="105" rx="8"/>
                                <rect x="540" y="30" width="215" height="105" rx="8"/>

                                <rect x="45" y="220" width="150" height="90" rx="8"/>
                                <rect x="210" y="220" width="150" height="90" rx="8"/>
                                <rect x="375" y="220" width="150" height="90" rx="8"/>
                                <rect x="540" y="220" width="215" height="90" rx="8"/>

                            </g>

                            <rect
                                x="540"
                                y="30"
                                width="215"
                                height="105"
                                rx="8"
                                class="landing-map-target"
                            />

                            <path
                                d="M85 180 H300 V165 H650 V115"
                                class="landing-map-route-base"
                            />

                            <path
                                id="landing-map-route"
                                d="M85 180 H300 V165 H650 V115"
                                class="landing-map-route"
                            />

                            <circle
                                cx="85"
                                cy="180"
                                r="17"
                                class="campus-pulse"
                            />

                            <circle
                                cx="85"
                                cy="180"
                                r="7"
                                fill="#FAB61A"
                            />

                            <circle
                                id="landing-map-traveler"
                                cx="85"
                                cy="180"
                                r="6"
                                fill="#FAB61A"
                                stroke="#FFFFFF"
                                stroke-width="3"
                            />

                            <g class="landing-map-pin">

                                <path
                                    d="M650 115
                                       C640 101 630 91 630 79
                                       A20 20 0 0 1 670 79
                                       C670 91 660 101 650 115Z"
                                    fill="#FAB61A"
                                />

                                <circle
                                    cx="650"
                                    cy="79"
                                    r="7"
                                    fill="#171717"
                                />

                            </g>

                        </svg>

                    </div>

                    <div class="landing-map-footer">

                        <span>

                            <span class="landing-legend-dot"></span>

                            <?= e(lt('starting_point')) ?>

                        </span>

                        <span>

                            <i data-lucide="map-pin"></i>

                            <?= e(lt('destination')) ?>

                        </span>

                    </div>

                </div>

                <div class="landing-actions landing-reveal">

                    <a
                        href="#journey-arrive"
                        class="landing-button landing-button-primary"
                    >

                        <?= e(lt('almost_there')) ?>

                        <i data-lucide="arrow-down"></i>

                    </a>

                    <a
                        href="<?= e($baseUrl) ?>pages/map.php"
                        class="landing-button landing-button-secondary"
                    >

                        <i data-lucide="map"></i>

                        <?= e(t('home_view_map')) ?>

                        <i data-lucide="arrow-up-right"></i>

                    </a>

                </div>

            </div>

        </section>

        <!-- ================================== -->
        <!-- 04 - ARRIVE -->
        <!-- ================================== -->

        <section
            id="journey-arrive"
            class="landing-scene landing-arrive"
            data-stage="3"
        >

            <span class="landing-checkpoint">

                <i data-lucide="check"></i>

            </span>

            <div class="landing-container">

                <p class="landing-eyebrow landing-reveal">

                    04 — <?= e(lt('destination_reached')) ?>

                </p>

                <!-- ARRIVAL ANIMATION -->

                <div class="landing-arrival-symbol landing-reveal">

                    <span class="landing-arrival-ring"></span>

                    <span class="landing-arrival-ring"></span>

                    <span class="landing-arrival-ring"></span>

                    <div class="landing-arrival-core">

                        <svg viewBox="0 0 48 48" aria-hidden="true">

                            <path
                                d="M12 24 L21 33 L37 15"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="4"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />

                        </svg>

                    </div>

                </div>

                <h2 class="landing-arrive-title landing-reveal">

                    <?= e(lt('arrive_title')) ?>

                </h2>

                <p class="landing-description landing-reveal">

                    <?= e(lt('arrive_description')) ?>

                </p>

                <!-- SEARCH ONLY AT FINAL CHECKPOINT -->

                <div class="landing-search-panel landing-reveal">

                    <label
                        for="landing-search-input"
                        class="landing-search-label"
                    >

                        <?= e(lt('find_destination')) ?>

                    </label>

                    <form
                        id="landing-search-form"
                        action="<?= e($baseUrl) ?>pages/facilities.php"
                        method="GET"
                        role="search"
                    >

                        <div class="landing-search-field">

                            <i data-lucide="search"></i>

                            <input
                                id="landing-search-input"
                                type="search"
                                name="search"
                                maxlength="150"
                                autocomplete="off"
                                required
                                placeholder="<?= e(t('home_search_placeholder')) ?>"
                            >

                            <kbd class="landing-search-shortcut">
                                Ctrl K
                            </kbd>

                        </div>

                        <button
                            type="submit"
                            class="landing-button landing-button-primary"
                        >

                            <?= e(t('search')) ?>

                            <i data-lucide="arrow-right"></i>

                        </button>

                    </form>

                    <!-- LIVE FACILITY SUGGESTIONS -->

                    <div
                        id="landing-suggestions"
                        class="landing-suggestions"
                        hidden
                    >

                        <p class="landing-suggestions-title">

                            <?= e(lt('suggestions')) ?>

                        </p>

                        <div id="landing-suggestion-list"></div>

                    </div>

                    <div class="landing-search-links">

                        <a
                            href="<?= e($baseUrl) ?>pages/facilities.php"
                            class="landing-text-link"
                        >

                            <?= e(t('explore_facilities')) ?>

                            <i data-lucide="arrow-up-right"></i>

                        </a>

                    </div>

                </div>

                <div class="landing-actions landing-reveal">

                    <a
                        href="#journey-discover"
                        class="landing-text-link"
                    >

                        <i data-lucide="rotate-ccw"></i>

                        <?= e(lt('replay')) ?>

                    </a>

                </div>

            </div>

        </section>

    </main>

    <!-- FLOATING JOURNEY CHECKPOINTS -->

    <nav
        class="landing-journey-nav"
        id="landing-journey-nav"
        aria-label="<?= e(lt('journey_progress')) ?>"
    >

        <?php foreach ($landingStages as $index => $stage): ?>

            <a
                href="#journey-<?= e($stage) ?>"
                data-journey-link="<?= $index ?>"
                aria-label="<?= e(lt($stage)) ?>"
                title="<?= e(lt($stage)) ?>"
                <?= $index === 0 ? 'aria-current="step"' : '' ?>
            >

                <span class="landing-nav-label">

                    <?= e(lt($stage)) ?>

                </span>

                <span class="landing-nav-dot"></span>

            </a>

        <?php endforeach; ?>

    </nav>

    <!-- FIXED BOTTOM JOURNEY INDICATOR -->

    <div
        class="landing-bottom-bar"
        id="landing-bottom-bar"
    >

        <!-- Scroll status and journey progress -->

        <div class="landing-bottom-left">

            <span class="landing-live-dot"></span>

            <span id="landing-bottom-status">
                <?= e(lt('scroll_explore')) ?>
            </span>

            <div class="landing-bottom-right landing-bottom-progress">

                <span id="landing-current-chapter">
                    01 / <?= e(lt('discover')) ?>
                </span>

                <span class="landing-bottom-divider"></span>

                <span>

                    <strong id="landing-percentage">0%</strong>

                    <span class="landing-completed-label">
                        <?= e(lt('completed')) ?>
                    </span>

                </span>

            </div>

        </div>

        <!-- Centre arrow -->

        <button
            type="button"
            class="landing-bottom-next"
            id="landing-bottom-next"
            aria-label="<?= e(lt('continue')) ?>"
        >

            <i data-lucide="arrow-down"></i>

        </button>

    </div>

    <!-- EXISTING FOOTER -->

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <!-- LANDING CONFIGURATION -->

    <script type="application/json" id="landing-config">
        <?= json_encode(
            [
                'stages' => array_map(
                    'lt',
                    $landingStages
                ),

                'scrollExplore' => lt('scroll_explore'),
                'destinationReached' => lt('destination_reached'),
                'continueJourney' => lt('continue'),
                'replayJourney' => lt('replay'),
                'noSuggestions' => lt('no_suggestions'),
                'facilities' => $facilitySuggestions,
                'roomAliases' => wfRoomAliasSuggestionMap()
            ],
            JSON_HEX_TAG
            | JSON_HEX_AMP
            | JSON_HEX_APOS
            | JSON_HEX_QUOT
            | JSON_INVALID_UTF8_SUBSTITUTE
        ) ?>
    </script>

</body>

</html>
