
<?php

require_once __DIR__ . '/../config/app.php';

// ==========================================
// FTMK WAYFINDER - INDOOR NAVIGATION
// ==========================================

$isMalay = $language === 'ms';

// ==========================================
// VALIDATE NAVIGATION PARAMETERS
// ==========================================

$floorInput = filter_input(
    INPUT_GET,
    'floor',
    FILTER_VALIDATE_INT
);

$selectedFloor = in_array(
    $floorInput,
    [1, 2, 3, 4],
    true
) ? $floorInput : 1;

$facilityInput = filter_input(
    INPUT_GET,
    'facility',
    FILTER_VALIDATE_INT
);

$facilityId = is_int($facilityInput)
    && $facilityInput > 0
        ? $facilityInput
        : null;

$destination = '';

if (
    isset($_GET['destination'])
    && is_string($_GET['destination'])
    && preg_match(
        '/^F[1-4]_n[0-9]+$/D',
        $_GET['destination']
    )
) {
    $destination = $_GET['destination'];
}

// ==========================================
// BILINGUAL CONTENT
// ==========================================

$labels = [

    'eyebrow' => $isMalay
        ? 'NAVIGASI KAMPUS'
        : 'CAMPUS NAVIGATION',

    'title' => $isMalay
        ? 'Cari laluan anda.'
        : 'Find your way.',

    'description' => $isMalay
        ? 'Terokai FTMK, cari kemudahan dan navigasi ke destinasi anda dengan mudah.'
        : 'Explore FTMK, discover facilities and navigate to your destination with ease.',

    'browse' => $isMalay
        ? 'Lihat Fasiliti'
        : 'Browse Facilities',

    'navigation' => $isMalay
        ? 'Navigasi Dalaman'
        : 'Indoor Navigation',

    'interactive' => $isMalay
        ? 'Peta Kampus Interaktif'
        : 'Interactive Campus Map',

    'loading' => $isMalay
        ? 'Memuatkan peta kampus...'
        : 'Loading campus map...',

    'source' => $isMalay
        ? 'Sumber: Unit Teknikal dan Makmal FTMK'
        : 'Source: FTMK Technical and Laboratory Unit',

    'open' => $isMalay
        ? 'Buka Navigasi'
        : 'Open Navigation'

];

// ==========================================
// NAVIGATION ENGINE URL
// ==========================================

$navigationParams = [
    'floor' => $selectedFloor,
    'lang' => $language,
    'embed' => '1'
];

if ($facilityId !== null) {

    $navigationParams['facility'] = $facilityId;
}

if ($destination !== '') {

    $navigationParams['destination'] = $destination;
}

$navigationUrl = $baseUrl
    . 'indoor-navigation.php?'
    . http_build_query($navigationParams);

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
        content="<?= e($labels['description']) ?>"
    >

    <title>
        <?= e($labels['navigation']) ?>
        | <?= e(APP_NAME) ?>
    </title>

    <!-- Application Favicon -->

    <link
        rel="icon"
        type="image/png"
        href="<?= e($baseUrl) ?>assets/images/branding/favicon.png"
    >

    <link
        rel="apple-touch-icon"
        href="<?= e($baseUrl) ?>assets/images/branding/favicon.png"
    >

    <!-- Inter Font -->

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

    <!-- Application Stylesheet -->

    <link
        rel="stylesheet"
        href="<?= e($baseUrl) ?>assets/css/app.css"
    >

    <!-- Initialize Theme -->

    <script>

        try {

            const savedTheme =
                localStorage.getItem("fcnfls-theme");

            document.documentElement.classList.toggle(
                "dark",
                savedTheme === "dark"
            );

        } catch (error) {}

    </script>

    <style>

        /* ======================================
           NAVIGATION PAGE THEME
           ====================================== */

        .wayfinder-map-page {

            --map-background: #F5F5F7;
            --map-surface: #FFFFFF;
            --map-text: #171717;
            --map-muted: #737373;
            --map-border: #E5E5E7;
            --map-accent: #FAB61A;

            background: var(--map-background);
            color: var(--map-text);

            min-height: 100vh;

            font-family: "Inter", sans-serif;

        }

        html.dark .wayfinder-map-page {

            --map-background: #141414;
            --map-surface: #242424;
            --map-text: #F5F5F5;
            --map-muted: #A3A3A3;
            --map-border: #383838;

        }

        .wayfinder-map-main {

            min-height: 100vh;

            padding-top: 76px;

        }

        .wayfinder-map-container {

            width: 100%;
            max-width: 1600px;

            margin-inline: auto;

            padding-inline: 40px;

        }

        /* ======================================
           PAGE HEADING
           ====================================== */

        .wayfinder-map-heading {

            display: flex;

            align-items: flex-end;
            justify-content: space-between;

            gap: 24px;

            padding-top: 54px;
            padding-bottom: 32px;

        }

        .wayfinder-map-eyebrow {

            display: flex;

            align-items: center;

            gap: 9px;

            margin-bottom: 18px;

            color: #946500;

            font-size: 11px;
            font-weight: 800;

            letter-spacing: .15em;

        }

        html.dark .wayfinder-map-eyebrow {

            color: #FAB61A;

        }

        .wayfinder-map-eyebrow::before {

            content: "";

            width: 8px;
            height: 8px;

            border-radius: 50%;

            background: #FAB61A;

            box-shadow:
                0 0 0 5px rgba(250,182,26,.12);

        }

        .wayfinder-map-heading h1 {

            margin: 0;

            font-size: clamp(36px, 4vw, 58px);

            font-weight: 700;

            line-height: 1.1;

            letter-spacing: -.055em;

        }

        .wayfinder-map-heading p {

            max-width: 620px;

            margin-top: 15px;

            color: var(--map-muted);

            font-size: 15px;

            line-height: 1.8;

        }

        /* ======================================
           BROWSE FACILITIES BUTTON
           ====================================== */

        .wayfinder-map-browse {

            display: inline-flex;

            align-items: center;
            justify-content: center;

            gap: 10px;

            min-height: 46px;

            padding: 12px 18px;

            flex-shrink: 0;

            background: var(--map-surface);

            color: var(--map-text);

            border: 1px solid var(--map-border);

            border-radius: 12px;

            font-size: 13px;
            font-weight: 600;

            text-decoration: none;

            transition:
                border-color .2s ease,
                transform .2s ease;

        }

        .wayfinder-map-browse:hover {

            border-color: #FAB61A;

            transform: translateY(-2px);

        }

        .wayfinder-map-browse svg {

            width: 17px;
            height: 17px;

        }

        /* ======================================
           NAVIGATION WORKSPACE
           ====================================== */

        .wayfinder-map-workspace {

            position: relative;

            min-width: 0;

            background: var(--map-surface);

            border: 1px solid var(--map-border);

            border-radius: 24px;

            overflow: hidden;

            box-shadow:
                0 12px 40px rgba(0,0,0,.04);

        }

        html.dark .wayfinder-map-workspace {

            box-shadow:
                0 12px 40px rgba(0,0,0,.15);

        }

        .wayfinder-map-toolbar {

            display: flex;

            align-items: center;
            justify-content: space-between;

            gap: 16px;

            padding: 18px 22px;

            border-bottom:
                1px solid var(--map-border);

        }

        .wayfinder-map-toolbar-brand {

            display: flex;

            align-items: center;

            gap: 12px;

        }

        .wayfinder-map-toolbar-icon {

            display: flex;

            align-items: center;
            justify-content: center;

            width: 40px;
            height: 40px;

            flex-shrink: 0;

            border-radius: 12px;

            background: rgba(250,182,26,.15);

            color: #946500;

        }

        html.dark .wayfinder-map-toolbar-icon {

            color: #FAB61A;

        }

        .wayfinder-map-toolbar-icon svg {

            width: 21px;
            height: 21px;

        }

        .wayfinder-map-toolbar strong {

            display: block;

            font-size: 14px;

            font-weight: 700;

        }

        .wayfinder-map-toolbar small {

            display: block;

            margin-top: 3px;

            color: var(--map-muted);

            font-size: 11px;

        }

        .wayfinder-map-live {

            display: inline-flex;

            align-items: center;

            gap: 7px;

            color: var(--map-muted);

            font-size: 11px;

            font-weight: 600;

        }

        .wayfinder-map-live::before {

            content: "";

            width: 7px;
            height: 7px;

            border-radius: 50%;

            background: #FAB61A;

        }

        /* ======================================
           NAVIGATION FRAME
           ====================================== */

        #indoor-frame {

            display: block;

            width: 100%;

            min-height: 650px;

            height: 850px;

            border: 0;

            background: #141414;

        }

        /* ======================================
           LOADING STATE
           ====================================== */

        .wayfinder-map-loading {

            position: absolute;

            inset: 77px 0 0;

            z-index: 5;

            display: flex;

            flex-direction: column;

            align-items: center;
            justify-content: center;

            gap: 16px;

            background: var(--map-surface);

            transition: opacity .25s ease;

        }

        .wayfinder-map-loading[hidden] {

            display: none !important;

        }

        .wayfinder-map-spinner {

            width: 34px;
            height: 34px;

            border: 3px solid var(--map-border);

            border-top-color: #FAB61A;

            border-radius: 50%;

            animation:
                wayfinderSpin .8s linear infinite;

        }

        .wayfinder-map-loading span {

            color: var(--map-muted);

            font-size: 13px;

        }

        @keyframes wayfinderSpin {

            to {
                transform: rotate(360deg);
            }

        }

        /* ======================================
           MAP SOURCE
           ====================================== */

        .wayfinder-map-source {

            display: flex;

            align-items: center;
            justify-content: space-between;

            flex-wrap: wrap;

            gap: 10px;

            padding-top: 18px;
            padding-bottom: 56px;

            color: var(--map-muted);

            font-size: 11px;

        }

        .wayfinder-map-source a {

            color: inherit;

            text-decoration: underline;

        }

        /* ======================================
           RESPONSIVE LAYOUT
           ====================================== */

        @media (max-width: 1024px) {

            .wayfinder-map-container {

                padding-inline: 24px;

            }

        }

        @media (max-width: 640px) {

            .wayfinder-map-container {

                padding-inline: 12px;

            }

            .wayfinder-map-heading {

                flex-direction: column;

                align-items: flex-start;

                padding-top: 32px;
                padding-bottom: 24px;

                gap: 18px;

            }

            .wayfinder-map-heading h1 {

                font-size: 38px;

            }

            .wayfinder-map-heading p {

                font-size: 13px;

            }

            .wayfinder-map-browse {

                min-height: 42px;

                padding: 10px 14px;

                font-size: 12px;

            }

            .wayfinder-map-workspace {

                border-radius: 16px;

            }

            .wayfinder-map-toolbar {

                padding: 14px;

            }

            .wayfinder-map-live {

                display: none;

            }

            #indoor-frame {

                min-height: 650px;

            }

        }

        @media (prefers-reduced-motion: reduce) {

            .wayfinder-map-spinner {

                animation: none;

            }

            .wayfinder-map-browse,

            .wayfinder-map-loading {

                transition: none;

            }

        }

    </style>

    <!-- Lucide Icons -->

    <script
        src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"
        defer
    ></script>

    <!-- Application JavaScript -->

    <script
        src="<?= e($baseUrl) ?>assets/js/app.js"
        defer
    ></script>

</head>

<body class="wayfinder-map-page">

    <!-- Shared Navbar -->

    <?php

    require __DIR__ . '/../includes/navbar.php';

    ?>

    <main class="wayfinder-map-main">

        <div class="wayfinder-map-container">

            <!-- ==============================
                 PAGE HEADING
                 ============================== -->

            <section class="wayfinder-map-heading">

                <div>

                    <div class="wayfinder-map-eyebrow">

                        <?= e($labels['eyebrow']) ?>

                    </div>

                    <h1>

                        <?= e($labels['title']) ?>

                    </h1>

                    <p>

                        <?= e($labels['description']) ?>

                    </p>

                </div>

                <a
                    href="<?= e($baseUrl) ?>pages/facilities.php"
                    class="wayfinder-map-browse"
                >

                    <i data-lucide="building-2"></i>

                    <?= e($labels['browse']) ?>

                    <i data-lucide="arrow-up-right"></i>

                </a>

            </section>

            <!-- ==============================
                 NAVIGATION WORKSPACE
                 ============================== -->

            <section class="wayfinder-map-workspace">

                <div class="wayfinder-map-toolbar">

                    <div class="wayfinder-map-toolbar-brand">

                        <div class="wayfinder-map-toolbar-icon">

                            <i data-lucide="map-pinned"></i>

                        </div>

                        <div>

                            <strong>

                                <?= e($labels['navigation']) ?>

                            </strong>

                            <small>

                                <?= e($labels['interactive']) ?>

                            </small>

                        </div>

                    </div>

                    <span class="wayfinder-map-live">

                        FTMK / UTeM

                    </span>

                </div>

                <!-- Loading Overlay -->

                <div
                    id="wayfinder-map-loading"
                    class="wayfinder-map-loading"
                    role="status"
                >

                    <div
                        class="wayfinder-map-spinner"
                        aria-hidden="true"
                    ></div>

                    <span>

                        <?= e($labels['loading']) ?>

                    </span>

                </div>

                <!-- Existing Navigation Engine -->

                <iframe
                    id="indoor-frame"

                    title="<?= e($labels['navigation']) ?>"

                    src="<?= e($navigationUrl) ?>"

                    allow="camera 'self'; fullscreen 'self'"

                    allowfullscreen
                ></iframe>

            </section>

            <!-- Map Information -->

            <div class="wayfinder-map-source">

                <span>

                    <?= e($labels['source']) ?>

                </span>

                <a href="<?= e($navigationUrl) ?>">

                    <?= e($labels['open']) ?>

                </a>

            </div>

        </div>

    </main>

    <!-- Shared Footer -->

    <?php

    require __DIR__ . '/../includes/footer.php';

    ?>

    <script>

        (() => {

            "use strict";

            const frame = document.getElementById(
                "indoor-frame"
            );

            const loading = document.getElementById(
                "wayfinder-map-loading"
            );

            if (!frame) return;

            // ==================================
            // LOADING STATE
            // ==================================

            const hideLoading = () => {

                if (loading) {

                    loading.hidden = true;

                }

            };

            // ==================================
            // THEME SYNCHRONIZATION
            // ==================================

            const syncTheme = () => {

                const dark =
                    document.documentElement
                        .classList.contains("dark");

                try {

                    frame.contentWindow.postMessage(
                        {
                            type: "wayfinder-theme",

                            theme: dark
                                ? "dark"
                                : "light"
                        },
                        window.location.origin
                    );

                } catch (error) {

                    console.warn(
                        "Navigation theme sync unavailable."
                    );

                }

            };

            // ==================================
            // FRAME HEIGHT SYNCHRONIZATION
            // ==================================

            let frameObserver = null;

            const observeFrame = () => {

                try {

                    frameObserver?.disconnect();

                    const frameDocument =
                        frame.contentDocument;

                    if (!frameDocument?.body) {

                        return;

                    }

                    const resize = () => {

                        const height = Math.max(

                            frameDocument.body.scrollHeight,

                            frameDocument.body.offsetHeight

                        );

                        frame.style.height =

                            Math.max(
                                650,
                                Math.min(12000, height + 8)
                            ) + "px";

                    };

                    resize();

                    if ("ResizeObserver" in window) {

                        frameObserver =
                            new ResizeObserver(resize);

                        frameObserver.observe(
                            frameDocument.body
                        );

                    }

                } catch (error) {

                    console.warn(
                        "Navigation resize unavailable."
                    );

                }

            };

            // ==================================
            // FRAME READY
            // ==================================

            frame.addEventListener("load", () => {

                hideLoading();

                observeFrame();

                syncTheme();

            });

            // ==================================
            // EXISTING ENGINE MESSAGES
            // ==================================

            window.addEventListener(
                "message",
                event => {

                    if (
                        event.origin
                            !== window.location.origin

                        || event.source
                            !== frame.contentWindow
                    ) {

                        return;

                    }

                    if (
                        event.data?.type
                            === "fcnfls-height"
                    ) {

                        const height = Number(
                            event.data.height
                        );

                        if (Number.isFinite(height)) {

                            frame.style.height =

                                Math.max(
                                    650,
                                    Math.min(
                                        12000,
                                        height + 8
                                    )
                                ) + "px";

                        }

                    }

                }
            );

            // ==================================
            // WATCH APPLICATION THEME
            // ==================================

            const themeObserver =
                new MutationObserver(syncTheme);

            themeObserver.observe(

                document.documentElement,

                {
                    attributes: true,
                    attributeFilter: ["class"]
                }

            );

            // Handle an already loaded frame.

            try {

                if (
                    frame.contentDocument?.readyState
                        === "complete"

                    && frame.contentWindow.location.href
                        !== "about:blank"
                ) {

                    hideLoading();

                    observeFrame();

                    syncTheme();

                }

            } catch (error) {}

        })();

    </script>

</body>

</html>
