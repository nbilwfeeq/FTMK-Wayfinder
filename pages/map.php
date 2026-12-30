<?php
require_once __DIR__ . '/../includes/facility-aliases.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/facility-navigation.php';

if (($_GET['wf_search'] ?? null) === '1') {

    header('Content-Type: application/json; charset=utf-8');

    header('Cache-Control: no-store');

    require_once __DIR__ . '/../config/database.php';

    try {

        $sql = '
            SELECT
                f.facility_id,
                f.facility_name,
                f.facility_name_ms,
                f.facility_type,
                f.block_code,
                f.map_room_number,
                l.floor_no
            FROM facilities f
            INNER JOIN floors l
                ON l.floor_id = f.floor_id
            WHERE l.floor_no BETWEEN 1 AND 4
        ';

        if (isset($_GET['id'])) {

            $id = filter_input(
                INPUT_GET,
                'id',
                FILTER_VALIDATE_INT
            );

            if (!$id || $id < 1) {

                http_response_code(400);

                echo json_encode([
                    'rows' => []
                ]);

                exit;
            }

            $sql .= '
                AND f.facility_id = ?
                LIMIT 1
            ';

            $statement = $pdo->prepare($sql);

            $statement->execute([$id]);

        } else {

            $query = $_GET['q'] ?? '';

            if (!is_string($query)) {
                $query = '';
            }

            $query = mb_substr(
                trim($query),
                0,
                100
            );

            $keyword = '%' . $query . '%';
            $searchParams = array_fill(0, 9, $keyword);
            $aliasSql = '';
            $alias = wfResolveRoomAlias($query);
        if ($alias !== null) {
        if ($alias['mode'] === 'exact') {
            $aliasSql = ' OR f.facility_name = ? OR f.facility_name LIKE ?';
            $searchParams[] = $alias['value'];
            $searchParams[] = $alias['value'] . ' (%';
         } else {
            $aliasSql = ' OR f.facility_name LIKE ?';
            $searchParams[] = '%' . $alias['value'] . '%';
         }
    }

    $sql .= "
    AND (
        f.facility_name LIKE ?
        OR f.facility_name_ms LIKE ?
        OR f.facility_type LIKE ?
        OR CONCAT('Block ', f.block_code) LIKE ?
        OR CONCAT('Blok ', f.block_code) LIKE ?
        OR CONCAT('Level ', l.floor_no) LIKE ?
        OR CONCAT('Aras ', l.floor_no) LIKE ?
        OR CONCAT(
            f.block_code,
            f.map_room_number
        ) LIKE ?
        OR CAST(f.map_room_number AS CHAR) LIKE ?
        $aliasSql
    )
    ORDER BY
        f.facility_name ASC,
        l.floor_no ASC
    LIMIT 12
    ";
             $statement = $pdo->prepare($sql);
            $statement->execute($searchParams);
        }

        echo json_encode(
            [
                'rows' => fcnflsNavigationRows(
                    $statement->fetchAll(PDO::FETCH_ASSOC)
                )
            ],
            JSON_UNESCAPED_UNICODE
            | JSON_INVALID_UTF8_SUBSTITUTE
        );

    } catch (Throwable $exception) {

        error_log(
            'Wayfinder navigation search: '
            . $exception->getMessage()
        );

        http_response_code(500);

        echo json_encode([
            'rows' => [],
            'error' => 'Search unavailable.'
        ]);
    }

    exit;
}

// ==========================================
// LOAD ORIGINAL SVG MAP
// ==========================================

$svgFile = __DIR__
    . '/../assets/images/maps/floor-1.svg';

if (!is_file($svgFile)) {

    http_response_code(500);

    exit('Campus map file unavailable.');
}

$svgMarkup = file_get_contents($svgFile);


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

    <link
        rel="stylesheet"
        href="<?= e($baseUrl) ?>assets/css/interactive-map.css"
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

    

#wayfinder-engine{color-scheme:dark;--gold:#fab61a;--panel:#202124;--muted:#b8bbc2;--border:#393b40}#wayfinder-engine *{box-sizing:border-box}#wayfinder-engine{margin:0;background:#141517;color:#f5f5f5;font:15px/1.55 system-ui,Arial,sans-serif} #wayfinder-engine .container{max-width:1500px;margin:auto;padding:24px}#wayfinder-engine header{display:flex;align-items:center;gap:14px;margin-bottom:24px}#wayfinder-engine .brand{background:var(--gold);color:#151515;border-radius:12px;padding:12px;font-size:24px;font-weight:800}#wayfinder-engine h1,#wayfinder-engine h2,#wayfinder-engine p{margin:0}#wayfinder-engine h1{font-size:25px}#wayfinder-engine h2{font-size:17px}#wayfinder-engine p,#wayfinder-engine .muted{color:var(--muted)}#wayfinder-engine .steps{display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap}#wayfinder-engine .step{flex:1;min-width:110px;border-bottom:3px solid var(--border);padding:8px 0;color:var(--muted);font-size:13px}#wayfinder-engine .step.active{border-color:var(--gold);color:var(--gold)}#wayfinder-engine .layout{display:grid;grid-template-columns:minmax(290px,350px) minmax(0,1fr);gap:20px;align-items:start}#wayfinder-engine .sidebar{display:grid;gap:14px}#wayfinder-engine .card,#wayfinder-engine .navigation-map-section{background:var(--panel);border:1px solid var(--border);border-radius:16px;padding:20px;min-width:0}#wayfinder-engine .card h2{margin-bottom:10px}#wayfinder-engine .card p{font-size:13px;margin:8px 0}#wayfinder-engine label{display:block;font-size:13px;color:var(--muted)}#wayfinder-engine input,#wayfinder-engine select,#wayfinder-engine button{font:inherit}#wayfinder-engine input[type=file],#wayfinder-engine select{width:100%;padding:12px;border:1px solid #555;border-radius:9px;background:#17181b;color:#fff;margin:10px 0}#wayfinder-engine input[type=file]{border-style:dashed}#wayfinder-engine button{background:var(--gold);color:#141414;border:0;border-radius:9px;padding:12px 15px;font-weight:700;cursor:pointer;min-height:44px;width:100%}#wayfinder-engine button:disabled{opacity:.45;cursor:not-allowed}#wayfinder-engine button:focus-visible,#wayfinder-engine input:focus-visible,#wayfinder-engine select:focus-visible,#wayfinder-engine summary:focus-visible{outline:3px solid #fbd67a;outline-offset:3px}#wayfinder-engine .secondary{background:#303238;color:#fff;border:1px solid #50535a;width:auto;font-size:13px}#wayfinder-engine #preview{display:none;max-width:100%;max-height:130px;object-fit:contain;margin:10px auto;border-radius:8px}#wayfinder-engine progress{width:100%;height:8px;accent-color:var(--gold)}#wayfinder-engine #status{color:var(--gold)}#wayfinder-engine .location{border-left:3px solid #60a5fa;padding:8px 12px;background:#17181b;border-radius:6px;margin:12px 0;overflow-wrap:anywhere}#wayfinder-engine #roomName{display:block;font-size:16px}#wayfinder-engine #floorLevel{font-size:13px;color:var(--muted)}#wayfinder-engine .success{color:#4ade80!important}#wayfinder-engine details{font-size:12px;color:var(--muted)}#wayfinder-engine summary{cursor:pointer}#wayfinder-engine #recognizedText{white-space:pre-wrap;overflow-wrap:anywhere}#wayfinder-engine .result-row{display:flex;justify-content:space-between;gap:10px;padding:5px 0}#wayfinder-engine .map-header{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}#wayfinder-engine .map-header p{font-size:13px}#wayfinder-engine .map-actions{display:flex;gap:8px;flex-wrap:wrap}#wayfinder-engine #map-container{margin-top:18px;background:#f6f4ef;border-radius:12px;overflow:hidden;aspect-ratio:1140/665}#wayfinder-engine #map-container svg{display:block;width:100%;height:100%}#wayfinder-engine .map-legend{display:flex;gap:16px;flex-wrap:wrap;margin-top:14px;font-size:13px;color:var(--muted)}#wayfinder-engine .dot{display:inline-block;width:10px;height:10px;border-radius:50%;margin-right:6px}#wayfinder-engine .map-tip{margin-top:12px;font-size:13px}#wayfinder-engine #routeStatus{color:#fbd67a} @media(max-width:800px){#wayfinder-engine .container{padding:14px}#wayfinder-engine .layout{grid-template-columns:1fr}#wayfinder-engine .card,#wayfinder-engine .navigation-map-section{padding:15px}#wayfinder-engine h1{font-size:21px}#wayfinder-engine .steps{gap:8px}#wayfinder-engine .step{min-width:85px}#wayfinder-engine .map-actions{width:100%}}

#wayfinder-engine .route-reveal{ stroke-dasharray: 100 100; stroke-dashoffset: 100; animation: route-reveal 1.25s ease-out forwards; }
#wayfinder-engine .route-arrows{ opacity: 0; animation: route-arrows .25s 1.25s forwards; }
@keyframes route-reveal { to { stroke-dashoffset: 0; } }
@keyframes route-arrows { to { opacity: 1; } }
@media (prefers-reduced-motion: reduce) { #wayfinder-engine .route-reveal{ animation:none; stroke-dashoffset:0; } #wayfinder-engine .route-arrows{ animation:none; opacity:1; } }


#wayfinder-engine{--gold:#f4c44e;--panel:#202723;--border:#414b43;--muted:#c0c9c0}
#wayfinder-engine{background:#131b17}#wayfinder-engine header{border-bottom:1px solid var(--border);padding-bottom:20px}#wayfinder-engine .brand{border-radius:4px 18px 4px 18px;background:#f4c44e;color:#18241d}#wayfinder-engine header p{font-size:11px;letter-spacing:.15em;margin-top:4px}#wayfinder-engine .step{border:1px solid var(--border);border-radius:5px;padding:10px 12px}#wayfinder-engine .step.active{background:#f4c44e;color:#172019;border-color:#f4c44e}#wayfinder-engine .card,#wayfinder-engine .navigation-map-section{border-radius:6px 22px 6px 22px}#wayfinder-engine .location{border-left-color:#a6e5ce;background:#15221c}#wayfinder-engine button{border-radius:5px 14px 5px 14px}#wayfinder-engine .secondary{background:#29372e;border-color:#526256}#wayfinder-engine #map-container{border:2px solid #66766a;border-radius:5px 16px 5px 16px}#wayfinder-engine .map-legend{padding:12px;background:#17231c;border-radius:8px}#wayfinder-engine .route-key{display:inline-block;width:22px;height:8px;background:#f4c44e;border:1px solid #342b17;border-radius:4px;margin-right:6px}#wayfinder-engine .checkpoint-label{font:700 6px system-ui,sans-serif;fill:#172019;text-anchor:middle;dominant-baseline:central}#wayfinder-engine .map-tip{line-height:1.6}

#wayfinder-engine .beacon-ring{animation:beacon 2s ease-out infinite;transform-box:fill-box;transform-origin:center}#wayfinder-engine .checkpoint-hit{cursor:pointer;pointer-events:all}#wayfinder-engine .checkpoint-hit:focus-visible circle,#wayfinder-engine .checkpoint-hit.selected circle{stroke:#087f75;stroke-width:3}#wayfinder-engine .checkpoint-panel{margin-top:16px;border-top:1px solid var(--border);padding-top:14px}#wayfinder-engine .checkpoint-buttons{display:flex;flex-wrap:wrap;gap:8px;margin:10px 0}#wayfinder-engine .checkpoint-buttons button{width:auto;background:#29372e;color:white;border:1px solid #526256}#wayfinder-engine .checkpoint-buttons button[aria-pressed=true]{background:var(--gold);color:#172019}#wayfinder-engine .map-label{font:700 6px system-ui,sans-serif;fill:white;text-anchor:middle;paint-order:stroke;stroke-width:3;stroke-linejoin:round}@keyframes beacon{from{transform:scale(.7);opacity:.55}to{transform:scale(1.8);opacity:0}}@media(prefers-reduced-motion:reduce){#wayfinder-engine .beacon-ring{animation:none;opacity:.25}}

#wayfinder-engine [hidden]{display:none!important}#wayfinder-engine .mf-tabs{display:flex;gap:8px;margin-top:16px;flex-wrap:wrap}#wayfinder-engine .mf-tabs button{width:auto;background:#29372e;color:white;border:1px solid #526256}#wayfinder-engine .mf-tabs button[aria-pressed=true]{background:var(--gold);color:#172019}#wayfinder-engine #mf-controls{display:flex;flex-wrap:wrap;gap:12px;margin-top:12px;align-items:center}#wayfinder-engine #mf-controls label{flex:1;min-width:90px}#wayfinder-engine #mf-controls input{display:block;width:100%;accent-color:var(--gold)}#wayfinder-engine #mf-overview,#wayfinder-engine #mf-level2{margin-top:18px;background:#f6f4ef;border-radius:12px;overflow:hidden;border:2px solid #66766a}#wayfinder-engine .mf-stage{position:relative;aspect-ratio:1.15;--rotation:-12deg;--tilt:48deg;--zoom:1;--gap:34%;overflow:hidden;background:radial-gradient(ellipse at center,#fff,#e9e7df)}#wayfinder-engine .mf-floor{position:absolute;left:50%;width:86%;padding:0;background:transparent;border:0;min-height:0;transform:translate(-50%,-50%) scale(var(--zoom)) rotateX(var(--tilt)) rotateZ(var(--rotation));filter:drop-shadow(0 5px 0 #b5a48f) drop-shadow(0 12px 8px #0003);border-radius:0}#wayfinder-engine .mf-floor img{display:block;width:100%;height:auto}#wayfinder-engine .mf-upper{top:calc(50% - var(--gap)/2);z-index:2}#wayfinder-engine .mf-lower{top:calc(50% + var(--gap)/2);z-index:1}#wayfinder-engine .mf-label{position:absolute;left:3%;background:#20332b;color:white;padding:5px 10px;border-radius:6px;font-size:12px;z-index:3;pointer-events:none}#wayfinder-engine .mf-label-upper{top:calc(43% - var(--gap)/2)}#wayfinder-engine .mf-label-lower{top:calc(43% + var(--gap)/2)}#wayfinder-engine #mf-level2 img{display:block;width:100%}#wayfinder-engine #mf-level2 p{color:#37483d;padding:12px}#wayfinder-engine .mf-floor:focus-visible{outline:3px solid #b8860b}
#wayfinder-engine .map-zoom-tools{display:flex;align-items:center;gap:8px;margin-top:12px;flex-wrap:wrap}#wayfinder-engine .map-zoom-tools button{width:auto;min-width:44px}#wayfinder-engine .map-zoom-tools output{min-width:58px;text-align:center}#wayfinder-engine #map-container,#wayfinder-engine #mf-level2 .level2-canvas{touch-action:none;cursor:grab}#wayfinder-engine #mf-level2 .level2-canvas{aspect-ratio:1140/665;overflow:hidden}#wayfinder-engine #mf-level2 .level2-canvas svg{display:block;width:100%;height:100%}#wayfinder-engine .map-dragging{cursor:grabbing!important}



#wayfinder-engine #mf-level3,#wayfinder-engine #mf-level4{
    margin-top: 18px;
    background: #f6f4ef;
    border-radius: 12px;
    overflow: hidden;
    border: 2px solid #66766a;
}

#wayfinder-engine .level3-canvas,#wayfinder-engine .level4-canvas{
    aspect-ratio: 1140 / 665;
    overflow: hidden;
    touch-action: none;
    cursor: grab;
}

#wayfinder-engine .level3-canvas svg,#wayfinder-engine .level4-canvas svg{
    display: block;
    width: 100%;
    height: 100%;
}



#wayfinder-engine #mf-overview{ background: #151a17; border: 1px solid #414b43; padding: 18px; color: #f5f5f5; }
#wayfinder-engine .campus-heading{ display:flex; justify-content:space-between; align-items:center; color:#b8c2b9; font-size:12px; letter-spacing:.12em; }
#wayfinder-engine .campus-heading strong{ color:var(--gold); }
#wayfinder-engine .mf-stage{ aspect-ratio: 1.12; background:radial-gradient(ellipse at 50% 35%, #34352a 0%, #171c19 65%); --gap:16%; isolation:isolate; }
#wayfinder-engine .mf-stage::before{ content:""; position:absolute; left:18%; right:18%; bottom:5%; height:8%; border-radius:50%; background:#0008; filter:blur(12px); }
#wayfinder-engine .mf-floor{ top:calc(50% + (2.5 - var(--floor)) * var(--gap)); width:76%; z-index:var(--floor); opacity:.28; transition:opacity .3s, filter .3s, transform .3s; filter:drop-shadow(0 5px 0 #555b50); }
#wayfinder-engine .mf-floor.is-active{ opacity:1; filter:drop-shadow(0 0 2px #ffbd23) drop-shadow(0 5px 0 #9c7624) drop-shadow(0 0 12px #f4c44e55); }
#wayfinder-engine .mf-floor.has-route{ opacity:.85; }
#wayfinder-engine .mf-floor img,#wayfinder-engine .mf-floor svg{ display:block; width:100%; height:auto; pointer-events:none; }
#wayfinder-engine .mf-floor:not(.is-active):not(.has-route) img,#wayfinder-engine .mf-floor:not(.is-active):not(.has-route) svg{ filter:grayscale(1); }
#wayfinder-engine .campus-floor-label{ position:absolute; left:2%; top:calc(50% + (2.5 - var(--floor)) * var(--gap)); transform:translateY(-50%); color:#879087; font-weight:800; pointer-events:none; }
#wayfinder-engine .campus-floor-label.is-active{ color:var(--gold); }
#wayfinder-engine .campus-preview{ display:flex; align-items:center; justify-content:space-between; gap:12px; padding:14px; border:1px solid #414b43; border-radius:12px; background:#202723; }
#wayfinder-engine .campus-preview small{ display:block; color:#b8c2b9; letter-spacing:.1em; }
#wayfinder-engine .campus-preview strong{ font-size:20px; }
#wayfinder-engine .campus-preview button{ width:auto; }
#wayfinder-engine .campus-levels{ display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:8px; margin-top:12px; }
#wayfinder-engine .campus-levels button{ background:#252c27; color:#d0d6d0; border:1px solid #414b43; padding:10px 4px; }
#wayfinder-engine .campus-levels button[aria-pressed=true]{ background:var(--gold); color:#151a17; }
#wayfinder-engine .mf-floor .route-reveal{ animation:none; stroke-dasharray:none; stroke-dashoffset:0; filter:drop-shadow(0 0 3px #ffbd23); }
@media(max-width:600px) { #wayfinder-engine #mf-overview{ padding:10px; } #wayfinder-engine .campus-levels{ grid-template-columns:repeat(2,1fr); } #wayfinder-engine .campus-preview strong{ font-size:16px; } }
@media(prefers-reduced-motion:reduce) { #wayfinder-engine .mf-floor{ transition:none; } }



#wayfinder-engine .mf-transition-overlay{ position:absolute; inset:0; width:100%; height:100%; z-index:10; pointer-events:none; overflow:hidden; }
#wayfinder-engine .mf-transition-flow{ stroke-dasharray:7 7; animation:mf-flow .8s linear infinite; }
@keyframes mf-flow { to { stroke-dashoffset:-28; } }
#wayfinder-engine .mf-transition-label{ font:700 11px system-ui,sans-serif; fill:#fff1bf; paint-order:stroke; stroke:#171c19; stroke-width:4px; stroke-linejoin:round; }
#wayfinder-engine .mf-transition-caption{ font:600 10px system-ui,sans-serif; fill:#f4c44e; paint-order:stroke; stroke:#171c19; stroke-width:3px; }
@media(prefers-reduced-motion:reduce) { #wayfinder-engine .mf-transition-flow{ animation:none; } }


#wayfinder-engine .route-preferences{ margin: 12px 0; border: 0; padding: 0; }
#wayfinder-engine .route-preferences legend{ color: var(--muted); font-size: 13px; margin-bottom: 8px; }
#wayfinder-engine .route-preferences label{ display:flex; gap:9px; align-items:center; padding:10px; border:1px solid var(--border); border-radius:8px; margin-bottom:6px; cursor:pointer; }
#wayfinder-engine .route-preferences label:has(input:checked){ border-color:var(--gold); background:#f4c44e12; }
#wayfinder-engine .route-preferences input{ accent-color:var(--gold); }
#wayfinder-engine .route-preferences strong{ display:block; color:#fff; }
#wayfinder-engine #route-summary{ border-top:1px solid var(--border); margin-top:14px; padding-top:12px; }
#wayfinder-engine #route-summary ol{ padding-left:22px; font-size:13px; }
#wayfinder-engine #route-summary li{ margin:8px 0; }
#wayfinder-engine .walk-direction{ animation:walk-direction 1.2s ease-in-out infinite alternate; }
@keyframes walk-direction { from {opacity:.45} to {opacity:1} }
@media(prefers-reduced-motion:reduce) { #wayfinder-engine .walk-direction{animation:none;opacity:1} }

#wayfinder-engine{background:transparent}#wayfinder-engine .container{padding:12px;max-width:none}html:not(.dark) #wayfinder-engine{color-scheme:light;--panel:#fff;--border:#dedee2;--muted:#51545a}html:not(.dark) #wayfinder-engine{color:#171717}html:not(.dark) #wayfinder-engine .location,html:not(.dark) #wayfinder-engine .map-legend{background:#f5f5f7}html:not(.dark) #wayfinder-engine .route-preferences strong{color:#171717}html:not(.dark) #wayfinder-engine input[type=file],html:not(.dark) #wayfinder-engine select{background:#f5f5f7;color:#171717}html:not(.dark) #wayfinder-engine #status,html:not(.dark) #wayfinder-engine #routeStatus{color:#805600}html:not(.dark) #wayfinder-engine .success{color:#087444!important}html:not(.dark) #wayfinder-engine .step.active{color:#171717}html:not(.dark) #wayfinder-engine .campus-preview{color:#fff}html:not(.dark) #wayfinder-engine #mf-controls label{color:#51545a}


#wayfinder-engine .camera-picker{display:none}
@media(max-width:800px){
#wayfinder-engine .container{padding:8px}#wayfinder-engine .layout,#wayfinder-engine .sidebar{min-width:0;gap:12px}#wayfinder-engine .card,#wayfinder-engine .navigation-map-section{padding:12px;border-radius:14px}#wayfinder-engine .steps{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:5px}#wayfinder-engine .step{min-width:0;padding:8px 5px;font-size:11px;overflow-wrap:anywhere}#wayfinder-engine .mf-tabs{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:6px}#wayfinder-engine .mf-tabs button{width:100%;padding:8px 4px}#wayfinder-engine .mf-tabs button:first-child{grid-column:1/-1}#wayfinder-engine .map-actions button{flex:1}#wayfinder-engine .map-zoom-tools{gap:6px}#wayfinder-engine .map-zoom-tools .muted{flex-basis:100%}#wayfinder-engine .map-legend{gap:8px;font-size:12px}#wayfinder-engine .route-preferences label{min-height:48px}#wayfinder-engine select,#wayfinder-engine input[type=file]{font-size:16px;min-width:0;max-width:100%}#wayfinder-engine #mf-controls{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}#wayfinder-engine #mf-controls label{min-width:0}#wayfinder-engine #mf-controls button{grid-column:1/-1;width:100%}#wayfinder-engine .mf-stage{aspect-ratio:0.9}#wayfinder-engine .campus-heading{font-size:9px;gap:6px}#wayfinder-engine .campus-preview{padding:8px;flex-wrap:wrap}#wayfinder-engine .campus-preview button{flex:1}#wayfinder-engine .camera-picker{display:block;margin:8px 0}#wayfinder-engine .mf-transition-label{font-size:10px}#wayfinder-engine .mf-transition-caption{font-size:9px}#wayfinder-engine #map-container,#wayfinder-engine .level2-canvas,#wayfinder-engine .level3-canvas,#wayfinder-engine .level4-canvas{min-height:230px}#wayfinder-engine .checkpoint-buttons button{min-height:44px}
}


@media (max-width:800px) {
  #wayfinder-engine .layout{ grid-template-columns:minmax(0,1fr); }
  #wayfinder-engine .sidebar,#wayfinder-engine .navigation-map-section{ width:100%; min-width:0; max-width:100%; }
  #wayfinder-engine #map-container,#wayfinder-engine #mf-level2,#wayfinder-engine #mf-level3,#wayfinder-engine #mf-level4,#wayfinder-engine .level2-canvas,#wayfinder-engine .level3-canvas,#wayfinder-engine .level4-canvas{ width:100%; max-width:100%; min-width:0; }
  #wayfinder-engine #map-container,#wayfinder-engine .level2-canvas,#wayfinder-engine .level3-canvas,#wayfinder-engine .level4-canvas{
    aspect-ratio:auto; height:clamp(230px,65vw,420px); min-height:0;
  }
  #wayfinder-engine #map-container svg,#wayfinder-engine .level2-canvas svg,#wayfinder-engine .level3-canvas svg,#wayfinder-engine .level4-canvas svg{
    display:block; width:100%; max-width:100%; height:100%;
  }
}


/* ==========================================
   FTMK WAYFINDER - NATIVE CAMPUS MAP
   ========================================== */

#wayfinder-engine {

    --gold: #FAB61A;
    --panel: #FFFFFF;
    --border: #E5E5E7;
    --muted: #737373;

    --wf-text: #171717;
    --wf-surface: #F5F5F7;
    --wf-accent-text: #805600;

    background: transparent;
    color: var(--wf-text);

    font-family: "Inter", sans-serif;
    color-scheme: light;
}

html:not(.dark) #wayfinder-engine {

    --gold: #FAB61A;
    --panel: #FFFFFF;
    --border: #E5E5E7;
    --muted: #737373;
}

html.dark #wayfinder-engine {

    --panel: #242424;
    --border: #3A3A3A;
    --muted: #B3B3B3;

    --wf-text: #F5F5F5;
    --wf-surface: #171717;
    --wf-accent-text: #FAB61A;

    color-scheme: dark;
}

#wayfinder-engine .container {

    max-width: none;
    width: 100%;
    padding: 24px;

}

#wayfinder-engine .layout {

    grid-template-columns:
        minmax(290px, 350px)
        minmax(0, 1fr);

    gap: 24px;

}

#wayfinder-engine .card,
#wayfinder-engine .navigation-map-section {

    border-radius: 22px;
    border: 1px solid var(--border);
    background: var(--panel);

    box-shadow: 0 8px 24px
        rgba(0, 0, 0, .025);

}

#wayfinder-engine .step {

    background: var(--wf-surface);
    border: 1px solid var(--border);
    color: var(--muted);

    border-radius: 12px;
    padding: 12px;

    font-weight: 600;
    font-size: 12px;

}

#wayfinder-engine .step.active {

    background: #FAB61A;
    color: #111111;
    border-color: #FAB61A;

}

#wayfinder-engine .wf-card-heading {

    display: flex;
    align-items: flex-start;
    gap: 12px;

    margin-bottom: 20px;

}

#wayfinder-engine .wf-card-icon {

    width: 42px;
    height: 42px;

    display: grid;
    place-items: center;

    flex-shrink: 0;

    background: rgba(250, 182, 26, .15);
    color: var(--wf-accent-text);

    border-radius: 14px;

}

#wayfinder-engine .wf-card-icon svg {

    width: 20px;
    height: 20px;

}

#wayfinder-engine .wf-card-heading h2 {

    font-size: 16px;
    font-weight: 750;
    letter-spacing: -.035em;

    margin: 0;

}

#wayfinder-engine .wf-card-heading p {

    color: var(--muted);
    font-size: 12px;
    margin: 4px 0 0;

}

#wayfinder-engine .wf-search-box {

    display: flex;
    align-items: center;

    min-height: 48px;
    padding: 0 13px;
    gap: 10px;

    background: var(--wf-surface);
    border: 1px solid var(--border);

    border-radius: 12px;
    margin-top: 8px;

    transition: border-color .2s,
        box-shadow .2s;

}

#wayfinder-engine .wf-search-box:focus-within {

    border-color: #FAB61A;

    box-shadow:
        0 0 0 4px rgba(250, 182, 26, .14);

}

#wayfinder-engine .wf-search-box svg {

    width: 18px;
    height: 18px;
    color: var(--muted);
    flex-shrink: 0;

}

#wayfinder-engine .wf-search-box input {

    width: 100%;
    min-width: 0;

    background: transparent;
    border: 0;
    outline: none;
    box-shadow: none;

    color: var(--wf-text);
    font-size: 14px;

}

#wayfinder-engine .wf-search-box input::placeholder {

    color: var(--muted);

}

#wayfinder-engine .wf-suggestions {

    display: grid;
    gap: 5px;

    max-height: 290px;
    overflow-y: auto;

    padding: 6px;
    margin-top: 8px;

    background: var(--panel);
    border: 1px solid var(--border);

    border-radius: 12px;

}

#wayfinder-engine .wf-suggestion {

    display: flex;
    flex-direction: column;
    align-items: flex-start;

    text-align: left;

    background: transparent;
    color: var(--wf-text);

    border: 1px solid transparent;
    border-radius: 8px;

    padding: 11px;

}

#wayfinder-engine .wf-suggestion:hover:not(:disabled),
#wayfinder-engine .wf-suggestion:focus-visible {

    background: rgba(250, 182, 26, .10);
    border-color: #FAB61A;

}

#wayfinder-engine .wf-suggestion strong {

    font-size: 13px;
    line-height: 1.5;

}

#wayfinder-engine .wf-suggestion small {

    color: var(--muted);
    font-size: 11px;
    font-weight: 400;
    margin-top: 3px;

}

#wayfinder-engine .wf-divider {

    display: flex;
    align-items: center;

    gap: 8px;
    margin: 24px 0 14px;

}

#wayfinder-engine .wf-divider::before,
#wayfinder-engine .wf-divider::after {

    content: "";
    flex: 1;
    height: 1px;
    background: var(--border);

}

#wayfinder-engine .wf-divider span {

    color: var(--muted);
    font-size: 9px;
    letter-spacing: .075em;
    font-weight: 700;

}

#wayfinder-engine .wf-upload-zone {

    display: flex;
    flex-direction: column;
    align-items: center;

    gap: 8px;
    padding: 20px 12px;

    background: var(--wf-surface);

    border: 1px dashed var(--border);
    border-radius: 14px;

    cursor: pointer;

    margin: 12px 0 8px;

}

#wayfinder-engine .wf-upload-zone:hover {

    border-color: #FAB61A;

}

#wayfinder-engine .wf-upload-zone svg {

    width: 26px;
    height: 26px;
    color: var(--wf-accent-text);

}

#wayfinder-engine .wf-file-input {

    position: absolute;
    width: 1px !important;
    height: 1px !important;
    padding: 0 !important;
    overflow: hidden;
    clip-path: inset(50%);

}

#wayfinder-engine button {

    border-radius: 12px;

}

#wayfinder-engine #routeButton,
#wayfinder-engine #scanButton,
#wayfinder-engine #camera-picker {

    display: flex;
    justify-content: center;
    align-items: center;
    gap: 8px;

}

#wayfinder-engine #routeButton svg,
#wayfinder-engine #camera-picker svg {

    width: 17px;
    height: 17px;

}

#wayfinder-engine #camera-picker {

    width: 100%;
    margin-bottom: 10px;

}

#wayfinder-engine .secondary,
#wayfinder-engine .mf-tabs button,
#wayfinder-engine .checkpoint-buttons button {

    background: var(--wf-surface);
    color: var(--wf-text);

    border: 1px solid var(--border);
    border-radius: 10px;

}

#wayfinder-engine .mf-tabs button[aria-pressed=true],
#wayfinder-engine .checkpoint-buttons button[aria-pressed=true] {

    background: #FAB61A;
    color: #111111;
    border-color: #FAB61A;

}

#wayfinder-engine .location,
#wayfinder-engine .map-legend {

    background: var(--wf-surface);
    border-radius: 12px;

}

#wayfinder-engine .location {

    border-left: 3px solid #FAB61A;

}

#wayfinder-engine .route-preferences strong {

    color: var(--wf-text);

}

#wayfinder-engine .route-preferences label {

    border-radius: 12px;

}

#wayfinder-engine #status,
#wayfinder-engine #routeStatus {

    color: var(--wf-accent-text);

}

#wayfinder-engine #route-summary ol {

    list-style: decimal;

}

#wayfinder-engine #map-container,
#wayfinder-engine #mf-level2,
#wayfinder-engine #mf-level3,
#wayfinder-engine #mf-level4 {

    border: 1px solid var(--border);
    border-radius: 16px;

}

/* Original 3D map appearance is retained. */

#wayfinder-engine [hidden] {

    display: none !important;

}

@media (max-width: 1000px) {

    #wayfinder-engine .layout {

        grid-template-columns: minmax(0, 1fr);

    }

}

@media (max-width: 640px) {

    #wayfinder-engine .container {

        padding: 12px;

    }

    #wayfinder-engine .card,
    #wayfinder-engine .navigation-map-section {

        border-radius: 16px;
        padding: 15px;

    }

    #wayfinder-engine .wf-search-box input {

        font-size: 16px;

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

                <div id="wayfinder-engine"><div class="container">
    <!-- EXISTING NAVBAR -->

<?php //include __DIR__ . '/includes/navbar.php'; ?>


<nav class="steps">

    <div class="step" id="wf-destination-step">
        <?= e($isMalay
            ? '01. Destinasi'
            : '01. Destination') ?>
    </div>

    <div class="step" id="step2">
        <?= e($isMalay
            ? '02. Lokasi anda'
            : '02. Your location') ?>
    </div>

    <div class="step" id="step3">
        <?= e($isMalay
            ? '03. Laluan'
            : '03. Directions') ?>
    </div>

</nav>

<div class="layout">

    <aside class="sidebar">

        <!-- DESTINATION -->

        <section class="card wf-location-card">

            <div class="wf-card-heading">

                <div class="wf-card-icon">
                    <i data-lucide="map-pin"></i>
                </div>

                <div>

                    <h2>
                        <?= e($isMalay
                            ? 'Ke mana anda mahu pergi?'
                            : 'Where are you going?') ?>
                    </h2>

                    <p>
                        <?= e($isMalay
                            ? 'Cari destinasi anda.'
                            : 'Find your destination.') ?>
                    </p>

                </div>

            </div>

            <label for="wf-destination-search">
                <?= e($isMalay
                    ? 'Destinasi'
                    : 'Destination') ?>
            </label>

            <div class="wf-search-box">

                <i data-lucide="search"></i>

                <input
                    type="search"
                    id="wf-destination-search"
                    placeholder="<?= e($isMalay
                        ? 'Cari nama fasiliti...'
                        : 'Search facilities...') ?>"
                    autocomplete="off"
                >

            </div>

            <div
                id="wf-destination-results"
                class="wf-suggestions"
                aria-live="polite"
                hidden
            ></div>

            <select
                id="destinationSelect"
                hidden
                disabled
                tabindex="-1"
                aria-hidden="true"
            >
                <option value=""></option>
            </select>

        </section>

        <!-- STARTING LOCATION -->

        <section class="card wf-location-card">

            <div class="wf-card-heading">

                <div class="wf-card-icon">
                    <i data-lucide="locate-fixed"></i>
                </div>

                <div>

                    <h2>
                        <?= e($isMalay
                            ? 'Di manakah anda?'
                            : 'Where are you now?') ?>
                    </h2>

                    <p>
                        <?= e($isMalay
                            ? 'Pilih lokasi permulaan.'
                            : 'Choose your starting location.') ?>
                    </p>

                </div>

            </div>

            <label for="wf-start-search">
                <?= e($isMalay
                    ? 'Lokasi permulaan'
                    : 'Starting location') ?>
            </label>

            <div class="wf-search-box">

                <i data-lucide="search"></i>

                <input
                    type="search"
                    id="wf-start-search"
                    autocomplete="off"
                    placeholder="<?= e($isMalay
                        ? 'Cari lokasi anda...'
                        : 'Search your location...') ?>"
                >

            </div>

            <div
                id="wf-start-results"
                class="wf-suggestions"
                aria-live="polite"
                hidden
            ></div>

            <div class="wf-divider">

                <span>
                    <?= e($isMalay
                        ? 'ATAU IMBAS PAPAN TANDA'
                        : 'OR SCAN A ROOM SIGN') ?>
                </span>

            </div>

            <p>
                <?= e($isMalay
                    ? 'Muat naik gambar papan tanda berdekatan untuk mengenal pasti lokasi anda.'
                    : 'Upload a nearby room sign to identify your starting location.') ?>
            </p>

            <label
                class="wf-upload-zone"
                for="imageInput"
            >

                <i data-lucide="image-up"></i>

                <strong>
                    <?= e($isMalay
                        ? 'Muat naik gambar'
                        : 'Upload an image') ?>
                </strong>

            </label>

            <input
                type="file"
                id="imageInput"
                accept="image/*"
                class="wf-file-input"
                aria-label="<?= e($isMalay
                    ? 'Muat naik gambar'
                    : 'Upload an image') ?>"
            >

            <button
                type="button"
                class="secondary camera-picker"
                id="camera-picker"
                hidden
            >

                <i data-lucide="camera"></i>

                <?= e($isMalay
                    ? 'Ambil gambar'
                    : 'Take photo') ?>

            </button>

            <input
                type="file"
                id="camera-input"
                accept="image/*"
                capture="environment"
                hidden
            >

            <img
                id="preview"
                alt="<?= e(t('nav_7')) ?>"
            >

            <button
                type="button"
                id="scanButton"
                disabled
            >
                <?= e($isMalay
                    ? 'Kenal pasti lokasi'
                    : 'Identify my location') ?>
            </button>

            <p id="status" aria-live="polite">
                <?= e(t('nav_9')) ?>
            </p>

            <progress
                id="progressBar"
                value="0"
                max="100"
                aria-label="<?= e(t('nav_10')) ?>"
            ></progress>

            <div
                id="wf-ocr-results"
                class="wf-suggestions"
                aria-live="polite"
                hidden
            ></div>

            <div class="location">

                <span class="muted">
                    <?= e(t('nav_11')) ?>
                </span>

                <strong id="roomName">
                    <?= e(t('nav_12')) ?>
                </strong>

                <span id="floorLevel">--</span>

            </div>

            <p
                id="matchStatus"
                aria-live="polite"
            ></p>

        </section>

        <!-- ROUTE PREFERENCES -->

        <section class="card">

            <div class="wf-card-heading">

                <div class="wf-card-icon">
                    <i data-lucide="route"></i>
                </div>

                <div>

                    <h2>
                        <?= e($isMalay
                            ? 'Rancang perjalanan'
                            : 'Plan your route') ?>
                    </h2>

                    <p>
                        <?= e($isMalay
                            ? 'Pilih laluan yang sesuai.'
                            : 'Choose your preferred route.') ?>
                    </p>

                </div>

            </div>

            <fieldset class="route-preferences">

                <legend>
                    <?= e(t('nav_16')) ?>
                </legend>

                <label>

                    <input
                        type="radio"
                        name="route-preference"
                        value="shortest"
                        checked
                    >

                    <span>
                        <strong>
                            <?= e(t('nav_17')) ?>
                        </strong>
                        <?= e(t('nav_18')) ?>
                    </span>

                </label>

                <label>

                    <input
                        type="radio"
                        name="route-preference"
                        value="lift"
                    >

                    <span>
                        <strong>
                            <?= e(t('nav_19')) ?>
                        </strong>
                        <?= e(t('nav_20')) ?>
                    </span>

                </label>

                <label>

                    <input
                        type="radio"
                        name="route-preference"
                        value="stairs"
                    >

                    <span>
                        <strong>
                            <?= e(t('nav_21')) ?>
                        </strong>
                        <?= e(t('nav_22')) ?>
                    </span>

                </label>

            </fieldset>

            <button
                type="button"
                id="routeButton"
                disabled
            >

                <i data-lucide="navigation"></i>

                <?= e($isMalay
                    ? 'Dapatkan arah'
                    : 'Get Directions') ?>

            </button>

            <p
                id="routeStatus"
                aria-live="polite"
            ></p>

            <section
                id="route-summary"
                hidden
                aria-live="polite"
            ></section>

        </section>
<details class="card"><summary><?= e(t('nav_24')) ?></summary><p><?= e(t('nav_25')) ?></p><div id="recognizedText"><?= e(t('nav_26')) ?></div><div class="result-row"><?= e(t("nav_27")) ?> <strong id="nodeId">--</strong></div><div class="result-row">SVG X <strong id="coordinateX">--</strong></div><div class="result-row">SVG Y <strong id="coordinateY">--</strong></div></details>
</aside><section class="navigation-map-section"><div class="map-header"><div><h2><?= e(t('nav_28')) ?></h2><p id="viewer-caption"><?= e(t("level")) ?> 1 · <?= e(t("nav_indoor")) ?></p></div><div class="map-actions"><button class="secondary" id="reset-map-view" type="button"><?= e(t('nav_29')) ?></button><button class="secondary" id="clear-route" type="button"><?= e(t('nav_30')) ?></button></div></div>

<!--button level 1-4-->
<div class="mf-tabs" aria-label="<?= e(t('nav_32')) ?>">

    <button type="button" data-view="3d">
        <?= e(t("nav_31")) ?>
    </button>

    <button type="button" data-view="1" aria-pressed="true">
        <?= e(t("level")) ?> 1
    </button>

    <button type="button" data-view="2">
        <?= e(t("level")) ?> 2
    </button>

    <button type="button" data-view="3">
        <?= e(t("level")) ?> 3
    </button>

    <button type="button" data-view="4">
        <?= e(t("level")) ?> 4
    </button>

</div>
<div class="map-zoom-tools" id="map-zoom-tools"><button type="button" class="secondary" id="zoom-minus" aria-label="<?= e(t('nav_33')) ?>">−</button><output id="zoom-percent">100%</output><button type="button" class="secondary" id="zoom-plus" aria-label="<?= e(t('nav_34')) ?>">+</button><button type="button" class="secondary" id="zoom-fit"><?= e(t('nav_35')) ?></button><span class="muted"><?= e(t('nav_36')) ?></span></div><div id="mf-controls" hidden><label><?= e(t("nav_37")) ?> <input id="mf-rotation" type="range" min="-35" max="35" value="-12"></label><label><?= e(t("nav_38")) ?> <input id="mf-tilt" type="range" min="20" max="65" value="48"></label><label><?= e(t("nav_39")) ?> <input id="mf-zoom" type="range" min="60" max="110" value="85"></label><label><?= e(t("nav_40")) ?> <input id="mf-gap" type="range" min="10" max="20" value="16"></label><button type="button" id="mf-reset" class="secondary"><?= e(t('nav_41')) ?></button></div><div id="mf-overview" hidden>
    <div class="campus-heading"><strong>◇ <?= e(t("nav_42")) ?></strong><span>FTMK · 01–04</span></div>
    <div class="mf-stage">
        <?php for ($level = 1; $level <= 4; $level++): ?>
            <button class="mf-floor" type="button" data-preview-floor="<?= $level ?>"
                    style="--floor:<?= $level ?>" aria-label="Highlight <?= e(t("level")) ?> <?= $level ?>" aria-pressed="false">
                <img src="../assets/images/maps/floor-<?= $level ?>.svg" alt="<?= e(t("level")) ?> <?= $level ?> floor plan">
            </button>
            <span class="campus-floor-label" data-floor-label="<?= $level ?>" style="--floor:<?= $level ?>">0<?= $level ?></span>
        <?php endfor; ?>
        <svg id="mf-transition-overlay" class="mf-transition-overlay" aria-hidden="true"></svg>
    </div>
    <div class="campus-preview">
        <div><small id="campus-preview-caption"><?= e(t('nav_43')) ?></small><strong id="campus-preview-level"><?= e(t("level")) ?> 1</strong></div>
        <button type="button" id="campus-open-floor"><?= e(t('nav_45')) ?></button>
    </div>
    <div class="campus-levels" aria-label="<?= e(t('nav_46')) ?>">
        <?php for ($level = 1; $level <= 4; $level++): ?>
            <button type="button" data-preview-floor="<?= $level ?>" aria-pressed="false"><?= e(t('nav_73')) ?><?= $level ?></button>
        <?php endfor; ?>
    </div>
</div>
<div id="mf-level2" hidden><div class="level2-canvas"><svg viewBox="0 0 1140 665" aria-label="<?= e(sprintf(t("details_floor_plan_alt"), t("level") . " 2")) ?>"><image href="../assets/images/maps/floor-2.svg" width="1140" height="665"/></svg></div><p><?= e(t("nav_follow2")) ?></p></div>


<!-- LEVEL 3 FLOOR PLAN -->
<div id="mf-level3" hidden>
    <div class="level3-canvas">
        <svg viewBox="0 0 1140 665"
             aria-label="<?= e(sprintf(t("details_floor_plan_alt"), t("level") . " 3")) ?>">

            <image href="../assets/images/maps/floor-3.svg"
                   width="1140"
                   height="665"/>

        </svg>
    </div>
</div>

<!-- LEVEL 4 FLOOR PLAN -->
<div id="mf-level4" hidden>
    <div class="level4-canvas">
        <svg viewBox="0 0 1140 665"
             aria-label="<?= e(sprintf(t("details_floor_plan_alt"), t("level") . " 4")) ?>">

            <image href="../assets/images/maps/floor-4.svg"
                   width="1140"
                   height="665"/>

        </svg>
    </div>
</div>

<div id="map-container"><?= $svgMarkup ?></div><div class="map-legend"><span><i class="dot" style="background:#087f75;border:1px solid white"></i><?= e(t('nav_47')) ?></span><span><i class="dot" style="background:#a23b58"></i><?= e(t('nav_14')) ?></span><span><i class="route-key"></i><?= e(t('nav_48')) ?></span></div><p class="map-tip"><?= e(t('nav_49')) ?></p><section id="checkpoint-panel" class="checkpoint-panel" hidden><h2><?= e(t('nav_50')) ?></h2><p class="muted"><?= e(t('nav_51')) ?></p><div id="checkpoint-buttons" class="checkpoint-buttons"></div><p id="checkpoint-info" aria-live="polite"></p></section></section></div></div>
</div>
<script src="https://cdn.jsdelivr.net/npm/tesseract.js@6/dist/tesseract.min.js"></script>
<script src="<?= e($baseUrl) ?>assets/js/activity-analytics.js"></script>
<script src="../navigation-update/js/routing.js?v=5"></script>
<script>(() => {

const navMalay = <?= json_encode($language === "ms") ?>;
const navDict = <?= json_encode(["Identify location" => t("nav_0"), "Choose destination" => t("nav_1"), "Get directions" => t("nav_2"), "Navigation steps" => t("nav_3"), "1. Where are you?" => t("nav_4"), "Upload a clear photo of a nearby room sign." => t("nav_5"), "Room sign photo" => t("nav_6"), "Uploaded room sign" => t("nav_7"), "Locate from room sign" => t("nav_8"), "Choose a photo to begin." => t("nav_9"), "Recognition progress" => t("nav_10"), "Detected location" => t("nav_11"), "Not identified yet" => t("nav_12"), "2. Where are you going?" => t("nav_13"), "Destination" => t("nav_14"), "Choose a destination" => t("nav_15"), "Route preference" => t("nav_16"), "Recommended" => t("nav_17"), "Lowest route cost" => t("nav_18"), "Lift only" => t("nav_19"), "Avoid stairs between floors" => t("nav_20"), "Stairs only" => t("nav_21"), "Avoid lift transfers" => t("nav_22"), "Find my path" => t("nav_23"), "Technical details" => t("nav_24"), "Recognized text" => t("nav_25"), "No text recognized yet." => t("nav_26"), "Node ID" => t("nav_27"), "Explore the faculty" => t("nav_28"), "Overview" => t("nav_29"), "Clear route" => t("nav_30"), "3D overview" => t("nav_31"), "Map view" => t("nav_32"), "Zoom out" => t("nav_33"), "Zoom in" => t("nav_34"), "Fit map" => t("nav_35"), "Scroll or pinch to zoom · Drag to move" => t("nav_36"), "Rotation" => t("nav_37"), "Tilt" => t("nav_38"), "Zoom" => t("nav_39"), "Floor gap" => t("nav_40"), "Reset 3D" => t("nav_41"), "CAMPUS VISUALIZATION" => t("nav_42"), "FLOOR PREVIEW" => t("nav_43"), "NAVIGATION PREVIEW" => t("nav_44"), "Open 2D map" => t("nav_45"), "Explore levels" => t("nav_46"), "Starting location" => t("nav_47"), "Follow the gold trail" => t("nav_48"), "Identify your location, select a destination, then follow the highlighted route. Numbered checkpoints mark selected turns, not live progress. Your location is based on the scanned sign, not live tracking." => t("nav_49"), "Route checkpoints" => t("nav_50"), "Select a point to inspect it. This does not update your location." => t("nav_51"), "3D overview · Explore all floors" => t("nav_52"), "Image ready for recognition." => t("nav_53"), "Matching room found. Confirm that this is your location." => t("nav_54"), "Preparing to identify your location..." => t("nav_55"), "Identifying your location... " => t("nav_56"), "No text detected." => t("nav_57"), "Searching navigation data..." => t("nav_58"), "Location identified. Choose your destination next." => t("nav_59"), "Multiple matching rooms found. " => t("nav_60"), "Please upload a clearer sign." => t("nav_61"), "No matching room found." => t("nav_62"), "Try a clearer photo showing the full room name." => t("nav_63"), "Unable to identify your location. Please try again." => t("nav_64"), "No walking route is available to this destination." => t("nav_65"), "Route ready. Follow the gold path to your destination." => t("nav_66"), "YOU ARE HERE" => t("nav_67"), "DESTINATION" => t("nav_68"), "Route summary" => t("nav_69"), "Walking" => t("nav_70"), "Lift" => t("nav_71"), "Stairs" => t("nav_72"), "Level " => t("nav_73"), "-- Select Destination --" => t("nav_74")], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const tr = text => navDict[text] ?? text;
const displayConnector = name => navMalay ? String(name).replace(/\bStairs\b/gi,"Tangga").replace(/\bLift\b/gi,"Lif").replace(/\bLevel\b/gi,"Aras") : name;


const imageInput = document.getElementById("imageInput");
const scanButton = document.getElementById("scanButton");
const preview = document.getElementById("preview");
const status = document.getElementById("status");
const progressBar = document.getElementById("progressBar");

const cameraInput = document.getElementById("camera-input");
const cameraPicker = document.getElementById("camera-picker");
cameraPicker.addEventListener("click", () => cameraInput.click());
cameraInput.addEventListener("change", () => {
    if (!cameraInput.files.length || imageInput.disabled) return;
    const transfer = new DataTransfer();
    transfer.items.add(cameraInput.files[0]);
    imageInput.files = transfer.files;
    wfAnalyticsCameraTransfer = true;
imageInput.dispatchEvent(new Event("change"));
    cameraInput.value = "";
});
let previewURL = null;
let wfAnalyticsImageMethod = "image_upload";
let wfAnalyticsCameraTransfer = false;
let currentNode = null;
let savedNavigationData = null;
const destinationSelect = document.getElementById("destinationSelect");
const routeButton = document.getElementById("routeButton");
const routeStatus = document.getElementById("routeStatus");
const mapSvg = document.querySelector("#map-container svg");

//use to find SVG to draw router/location marker in certain level
function getFloorSvg(floor) {

    const floorNumber = Number(floor);

    const floorSelectors = {
        1: "#map-container svg",
        2: "#mf-level2 svg",
        3: "#mf-level3 svg",
        4: "#mf-level4 svg"
    };

    const selector = floorSelectors[floorNumber];

    return selector
        ? document.querySelector(selector)
        : null;
}

const originalViewBox = mapSvg ? Array.from([mapSvg.viewBox.baseVal.x, mapSvg.viewBox.baseVal.y, mapSvg.viewBox.baseVal.width, mapSvg.viewBox.baseVal.height]) : [0,0,1140,665];


function setMapView(view) {

    view = String(view);

    const floorContainers = {
        1: "map-container",
        2: "mf-level2",
        3: "mf-level3",
        4: "mf-level4"
    };

    // Show or hide floor maps
    Object.entries(floorContainers)
        .forEach(([floor, id]) => {

            document.getElementById(id).hidden =
                view !== floor;

        });

    // Show 3D overview
    document.getElementById("mf-overview").hidden =
        view !== "3d";

    // Show 3D controls
    document.getElementById("mf-controls").hidden =
        view !== "3d";

    // Show 2D zoom controls
    document.getElementById("map-zoom-tools").hidden =
        view === "3d";

    // Update selected floor button
    document.querySelectorAll(".mf-tabs button")
        .forEach(button => {

            button.setAttribute(
                "aria-pressed",
                String(button.dataset.view === view)
            );

        });

    if (view === "3d") {
        update3DRoute();
    } else {
        selectPreviewFloor(Number(view));
    }

    // Update viewer caption
    document.getElementById("viewer-caption").textContent =
        view === "3d"
            ? tr("3D overview · Explore all floors")
            : `${tr("Level ")}${view} · ${navMalay ? "Navigasi dalaman" : "Indoor navigation"}`;
}
// 3D overview controls and floor selection
let previewFloor = 1;
const stage = document.querySelector(".mf-stage");
const transitionOverlay = document.getElementById("mf-transition-overlay");
let activeTransitions = [];
let transitionFrame = 0;
let transitionUntil = 0;

// Project a graph coordinate through the same CSS transform as its floor.
function projectTransitionNode(node) {
    const floor = stage.querySelector(`.mf-floor[data-preview-floor="${node.floor}"]`);
    const svg = floor?.querySelector("svg");
    if (!svg || !floor.offsetWidth || !svg.clientWidth) return null;
    const v = svg.viewBox.baseVal;
    const scale = Math.min(svg.clientWidth / v.width, svg.clientHeight / v.height);
    const x = (Number(node.x) - v.x) * scale + (svg.clientWidth - v.width * scale) / 2;
    const y = (Number(node.y) - v.y) * scale + (svg.clientHeight - v.height * scale) / 2;
    const style = getComputedStyle(floor);
    const [ox, oy] = style.transformOrigin.split(" ").map(parseFloat);
    const matrix = new DOMMatrix(style.transform === "none" ? undefined : style.transform);
    const point = new DOMPoint(x - ox, y - oy).matrixTransform(matrix);
    return { x: floor.offsetLeft + ox + point.x, y: floor.offsetTop + oy + point.y };
}

function drawFloorTransitions() {
    transitionOverlay.replaceChildren();
    if (!activeTransitions.length || !stage.clientWidth || !stage.clientHeight) return;
    const w = stage.clientWidth, h = stage.clientHeight;
    transitionOverlay.setAttribute("viewBox", `0 0 ${w} ${h}`);
    activeTransitions.forEach(({from, to, type}, index) => {
        const a = projectTransitionNode(from), b = projectTransitionNode(to);
        if (!a || !b || ![a.x,a.y,b.x,b.y].every(Number.isFinite)) return;
        const group = svgElement("g", {});
        const line = {x1:a.x,y1:a.y,x2:b.x,y2:b.y, "stroke-linecap":"round"};
        group.append(svgElement("line", {...line, stroke:"#fab61a", "stroke-width":12, opacity:.18}));
        group.append(svgElement("line", {...line, stroke:"#382b14", "stroke-width":5}));
        group.append(svgElement("line", {...line, stroke:"#ffd15c", "stroke-width":3, class:"mf-transition-flow"}));
        for (const p of [a,b]) group.append(svgElement("circle", {cx:p.x,cy:p.y,r:4,fill:"#ffd15c",stroke:"#fff1bf","stroke-width":1}));
        const angle = Math.atan2(b.y-a.y,b.x-a.x)*180/Math.PI;
        const mx = (a.x+b.x)/2, my = (a.y+b.y)/2;
        group.append(svgElement("path", {d:"M -6 -5 L 1 0 L -6 5",transform:`translate(${mx} ${my}) rotate(${angle})`,fill:"none",stroke:"#fff1bf","stroke-width":2.5,"stroke-linecap":"round","stroke-linejoin":"round"}));
        const name = String(from.label || (type === "stairs" ? "Stairs" : "Lift")).replace(/\s*[-–—]?\s*level\s*\d+\s*$/i, "").trim();
        const right = mx < w * .60;
        const lx = Math.max(8, Math.min(w-8, mx + (right ? 13 : -13)));
        const ly = Math.max(15, Math.min(h-22, my-5));
        const label = svgElement("text", {x:lx,y:ly,class:"mf-transition-label","text-anchor":right?"start":"end"});
        label.textContent = `${index+1}. ${displayConnector(name)}`;
        const caption = svgElement("text", {x:lx,y:ly+13,class:"mf-transition-caption","text-anchor":right?"start":"end"});
        caption.textContent = navMalay ? `${to.floor > from.floor ? "Naik" : "Turun"} ke Aras ${to.floor}` : `${to.floor > from.floor ? "Up" : "Down"} to Level ${to.floor}`;
        group.append(label,caption);
        transitionOverlay.append(group);
    });
}

// Follow the floor transform throughout its CSS transition, then stop.
function refreshFloorTransitions() {
    transitionUntil = performance.now() + 380;
    if (transitionFrame) return;
    function tick(now) {
        transitionFrame = 0;
        drawFloorTransitions();
        if (activeTransitions.length && stage.clientWidth && now < transitionUntil) {
            transitionFrame = requestAnimationFrame(tick);
        }
    }
    transitionFrame = requestAnimationFrame(tick);
}
new ResizeObserver(refreshFloorTransitions).observe(stage);

const controls = [["rotation", "deg", -12], ["tilt", "deg", 48], ["zoom", "", 85], ["gap", "%", 16]];

function selectPreviewFloor(floor) {
    previewFloor = Number(floor);
    document.querySelectorAll("[data-preview-floor]").forEach(button => {
        const active = Number(button.dataset.previewFloor) === previewFloor;
        button.classList.toggle("is-active", active);
        button.setAttribute("aria-pressed", String(active));
    });
    document.querySelectorAll("[data-floor-label]").forEach(label => {
        label.classList.toggle("is-active", Number(label.dataset.floorLabel) === previewFloor);
    });
    document.getElementById("campus-preview-level").textContent = `${tr("Level ")}${previewFloor}`;
    document.getElementById("campus-preview-caption").textContent =
        getFloorSvg(previewFloor)?.querySelector("#navigation-route, .multi-route") ? tr("NAVIGATION PREVIEW") : tr("FLOOR PREVIEW");
}

document.querySelectorAll("[data-view]").forEach(button => {
    button.addEventListener("click", () => setMapView(button.dataset.view));
});
document.querySelectorAll("[data-preview-floor]").forEach(button => {
    button.addEventListener("click", () => selectPreviewFloor(button.dataset.previewFloor));
});
document.getElementById("campus-open-floor").addEventListener("click", () => {
    setMapView(String(previewFloor));
    document.getElementById("zoom-percent").value = Math.round(1140 / getFloorSvg(previewFloor).viewBox.baseVal.width * 100) + "%";
});
function update3D() {
    controls.forEach(([name, unit]) => {
        const value = Number(document.getElementById("mf-" + name).value);
        stage.style.setProperty("--" + name, (name === "zoom" ? value / 100 : value) + unit);
    });
    refreshFloorTransitions();
}
controls.forEach(([name]) => document.getElementById("mf-" + name).addEventListener("input", update3D));
document.getElementById("mf-reset").addEventListener("click", () => {
    controls.forEach(([name, unit, value]) => document.getElementById("mf-" + name).value = value);
    update3D();
});
update3D();
selectPreviewFloor(1);

const checkpointPanel = document.getElementById("checkpoint-panel");
const checkpointButtons = document.getElementById("checkpoint-buttons");
const checkpointInfo = document.getElementById("checkpoint-info");
function svgElement(tag, attrs) {
    const el = document.createElementNS("http://www.w3.org/2000/svg", tag);
    for (const [key,value] of Object.entries(attrs)) el.setAttribute(key,value);
    return el;
}
function selectCheckpoint(index, description) {
    checkpointButtons.querySelectorAll("button").forEach((button,i)=>button.setAttribute("aria-pressed", String(i===index)));
    mapSvg?.querySelectorAll(".checkpoint-hit").forEach(el=>el.classList.toggle("selected", Number(el.dataset.index)===index));
    checkpointInfo.textContent=description;
}
function addCheckpointButton(label, description) {
    const index=checkpointButtons.children.length;
    const button=document.createElement("button");
    button.type="button"; button.textContent=label; button.setAttribute("aria-pressed","false");
    button.addEventListener("click",()=>selectCheckpoint(index,description));
    checkpointButtons.appendChild(button);
    return index;
}

function clearRoute() {
    const summary = document.getElementById("route-summary");
    summary.hidden = true;
    summary.replaceChildren();
    activeTransitions = [];
    transitionOverlay.replaceChildren();

    checkpointPanel.hidden = true;
    checkpointButtons.replaceChildren();
    checkpointInfo.textContent = "";

    [1, 2, 3, 4].forEach(floor => {

        const svg = getFloorSvg(floor);

        if (!svg) return;

        svg.querySelectorAll("#navigation-route, .multi-route").forEach(el => el.remove());

        svg.querySelectorAll("#destination-marker, .multi-marker").forEach(el => el.remove());

    });

    update3DRoute();
    routeStatus.textContent = "";

    document.getElementById("step3")
        .classList.remove("active");

}


function resetLocationState() {

    resetStartingLocation(true);

}

document.getElementById("reset-map-view").addEventListener("click", () => {
    if (!document.getElementById("mf-overview").hidden) document.getElementById("mf-reset").click();
    else document.getElementById("zoom-fit").click();
});
document.getElementById("clear-route").addEventListener("click", clearRoute);

// Display uploaded image
imageInput.addEventListener("change", function () {

    wfAnalyticsImageMethod =

        wfAnalyticsCameraTransfer

            ? "camera"

            : "image_upload";

    wfAnalyticsCameraTransfer = false;


    const file = imageInput.files[0];

    if (previewURL) {
        URL.revokeObjectURL(previewURL);
        previewURL = null;
    }

    resetLocationState();
    clearLocation();
    if (!file) {
        status.textContent = tr("Choose a photo to begin.");
        preview.style.display = "none";
        scanButton.disabled = true;
        return;
    }

    previewURL = URL.createObjectURL(file);

    preview.src = previewURL;
    preview.style.display = "block";

    scanButton.disabled = false;
    status.textContent = tr("Image ready for recognition.");

    clearLocation();
});

// Normalize text before comparison
function normalizeText(text) {

    return String(text || "")
        .normalize("NFKC")
        .toLowerCase()
        .replace(/[^\p{L}\p{N}]+/gu, " ")
        .replace(/\s+/g, " ")
        .trim();
}

// Clear previous location result
function clearLocation() {

    [
        "roomName",
        "floorLevel",
        "nodeId",
        "coordinateX",
        "coordinateY"
    ].forEach(id => {
        document.getElementById(id).textContent = id === "roomName" ? tr("Not identified yet") : "--";
    });

    document.getElementById("matchStatus").textContent = "";
    document.getElementById("recognizedText").textContent =
        tr("No text recognized yet.");

    progressBar.value = 0;
}

// Retrieve saved navigation graph

async function loadNavigationData() {

    const floors = [1, 2, 3, 4];

    const floorGraphs = await Promise.all(

        floors.map(async floor => {

            const jsonPath =
                `../navigation-update/data/floor-${floor}-navigation.json`;

            const response = await fetch(jsonPath, {
                cache: "no-store"
            });

            if (!response.ok) {

                throw new Error(
                    `Unable to load ${tr("Level ")}${floor}: HTTP ${response.status}`
                );

            }

            const data = await response.json();

            if (
                !Array.isArray(data.nodes) ||
                !Array.isArray(data.edges) ||
                data.floor !== floor
            ) {

                throw new Error(
                    `Invalid navigation data for ${tr("Level ")}${floor}`
                );

            }

            console.log(`${tr("Level ")}${floor} loaded:`, data);

            return data;

        })

    );

    // Combine all floor graphs using routing.js
    const combinedGraph = combineFloorGraphs(floorGraphs);

    console.log("Combined navigation graph:", combinedGraph);

    return combinedGraph;

}


// Find matching room using saved node labels

function findMatchingNodes(text, navigationData) {

    const recognized = normalizeText(text);

    if (!recognized) return [];

    // Ignore spacing differences caused by OCR
    const compactRecognized = recognized.replace(/\s+/g, "");

    // Only match valid room entrances
    const candidates = navigationData.nodes.filter(node =>
        node.type === "door" &&
        normalizeText(node.label || "") !== ""
    );

    // 1. Exact text matching
    const exactMatches = candidates.filter(node =>
        normalizeText(node.label) === recognized
    );

    if (exactMatches.length > 0) {
        return exactMatches;
    }

    // 2. Match text without spaces
    const compactMatches = candidates.filter(node => {

        const compactLabel = normalizeText(node.label)
            .replace(/\s+/g, "");

        return compactLabel === compactRecognized;
    });

    if (compactMatches.length > 0) {
        return compactMatches;
    }

    // 3. Match room name within recognized text
    return candidates.filter(node => {

        const label = normalizeText(node.label);

        return (" " + recognized + " ")
            .includes(" " + label + " ");
    });
}


// Display matching node information
function displayLocation(node, floor) {

    document.getElementById("roomName")
        .textContent = node.label;

    document.getElementById("floorLevel")
        .textContent = tr("Level ") + floor;

    document.getElementById("nodeId")
        .textContent = node.id;

    document.getElementById("coordinateX")
        .textContent = node.x;

    document.getElementById("coordinateY")
        .textContent = node.y;

    const matchStatus =
        document.getElementById("matchStatus");

    matchStatus.textContent =
        tr("Matching room found. Confirm that this is your location.");

    matchStatus.className = "success";
}


scanButton.addEventListener(
    "click",
    async () => {

        const file = imageInput.files[0];

        if (!file) return;

        resetStartingLocation(true);

        clearLocation();

        let worker = null;
let wfAnalyticsOCROutcome = "error";

        scanButton.disabled = true;
        imageInput.disabled = true;
        cameraPicker.disabled = true;
        startField.input.disabled = true;

        status.textContent = wfText(
            "Preparing image recognition...",
            "Menyediakan pengecaman imej..."
        );

        try {

            const graph = await graphPromise;

            worker = await Tesseract.createWorker(
                "eng",
                1,
                {
                    logger: message => {

                        if (
                            message.status
                            === "recognizing text"
                        ) {

                            progressBar.value =
                                Math.round(
                                    message.progress * 100
                                );
                        }
                    }
                }
            );

            const result =
                await worker.recognize(file);

            const recognized =
                result.data.text || "";

            document.getElementById(
                "recognizedText"
            ).textContent = recognized;

            const matches =
                findMatchingNodes(
                    recognized,
                    graph
                );

        wfAnalyticsOCROutcome =

            matches.length === 0

                ? "not_found"

                : matches.length === 1

                    ? "matched"

                    : "ambiguous";


            ocrResults.replaceChildren();

            if (!matches.length) {

                status.textContent = wfText(
                    "No matching room found. Try another photo.",
                    "Lokasi tidak ditemui. Cuba gambar lain."
                );

            } else {

                status.textContent = wfText(
                    "Confirm your starting location below.",
                    "Sahkan lokasi permulaan anda."
                );

                matches.forEach(node => {

                    addSuggestion(
                        ocrResults,
                        node.label,
                        tr("Level ") + node.floor,
                        () => {

                            chooseStartingLocation(
                                node,
                                node.label
                            );

                            ocrResults.hidden = true;

                            status.textContent = wfText(
                                "Location confirmed.",
                                "Lokasi disahkan."
                            );

                        }
                    );

                });

                ocrResults.hidden = false;

            }

            progressBar.value = 100;

        } catch (error) {

            console.error(error);

            status.textContent = wfText(
                "Unable to identify location. Please try again.",
                "Lokasi gagal dikenal pasti. Cuba lagi."
            );

        } finally {

            

        window.WayfinderAnalytics?.track({

            event_type: "recognition",

            source: "campus_map",

            location_method:
                wfAnalyticsImageMethod,

            outcome:
                wfAnalyticsOCROutcome

        });
if (worker) {

                try {

                    await worker.terminate();

                } catch (error) {

                    console.error(error);

                }
            }

            scanButton.disabled =
                !imageInput.files.length;

            imageInput.disabled = false;
            cameraPicker.disabled = false;
            startField.input.disabled = false;

        }

    }
);

destinationSelect.addEventListener(
    "change",
    () => {

        clearRoute();

        updateRouteAvailability();

    }
);

function routePreference() {
    return document.querySelector('input[name="route-preference"]:checked')?.value || "shortest";
}
document.querySelectorAll('input[name="route-preference"]').forEach(input => {
    input.addEventListener("change", clearRoute);
});

// Generate route when Show Route button is clicked
routeButton.addEventListener("click", () => {

    // Check current location
    if (!currentNode || !savedNavigationData) {

        alert("Please recognize your current location first.");
        return;

    }

    // Retrieve selected destination
    const destinationId = destinationSelect.value;

    if (!destinationId) {

        alert("Please select a destination.");
        return;

    }

    clearRoute();
    const preference = routePreference();
    const route = findRoute(currentNode.id, destinationId, savedNavigationData, preference);

        window.WayfinderAnalytics?.track({

            event_type: "route",

            source: "campus_map",

            destination_node_id:
                destinationId,

            route_preference:
                preference,

            outcome:

                route.length > 0

                    ? "generated"

                    : "unavailable"

        });


    // Check whether a route exists
    if (route.length === 0) {

        routeStatus.textContent =
            preference === "shortest" ? tr("No walking route is available to this destination.") : navMalay ? `Tiada laluan ${preference === "lift" ? "lif sahaja" : "tangga sahaja"} tersedia. Cuba pilihan lain.` : `No ${preference === "lift" ? "lift-only" : "stairs-only"} route is available. Try another preference.`;

        return;

    }

    // Display generated route
    routeStatus.textContent =
        tr("Route ready. Follow the gold path to your destination.");
    document.getElementById("step3").classList.add("active");

    console.log("Current location:", currentNode.id);
    console.log("Destination:", destinationId);
    console.log("Generated route:", route);
    // Display navigation route on SVG
    const segments = splitRouteByFloor(
        route,
        savedNavigationData
    );

    console.log("Floor route segments:", segments);

    displayMultiFloorRoute(segments);
    if (matchMedia("(max-width:800px)").matches) {
        requestAnimationFrame(() => document.querySelector(".navigation-map-section").scrollIntoView({block:"start",behavior:"auto"}));
    }

});

// ==========================================
// AUTOMATIC ZOOM TO GENERATED ROUTE
// ==========================================

function autoZoomToRoute(route, navigationData) {

    const svg = document.querySelector("#map-container svg");

    if (!svg) return;

    // Retrieve all nodes involved in the route
    const routeNodes = route.map(id =>
        navigationData.nodes.find(node => node.id === id)
    ).filter(Boolean);

    if (routeNodes.length === 0) return;

    // Retrieve route coordinates
    const xCoordinates = routeNodes.map(node => node.x);
    const yCoordinates = routeNodes.map(node => node.y);

    // Add space around the route
    const padding = 60;

    const minX = Math.min(...xCoordinates) - padding;
    const minY = Math.min(...yCoordinates) - padding;

    const maxX = Math.max(...xCoordinates) + padding;
    const maxY = Math.max(...yCoordinates) + padding;

    // Calculate zoom area
    const width = maxX - minX;
    const height = maxY - minY;

    // Automatically focus on the route
    animateViewBox(svg, [
        minX,
        minY,
        width,
        height
    ]);

}
// ==========================================
// SMOOTH SVG ZOOM ANIMATION
// ==========================================

let zoomAnimationFrame = null;

function animateViewBox(svg, targetViewBox) {

    // Cancel previous zoom animation
    if (zoomAnimationFrame !== null) {
        cancelAnimationFrame(zoomAnimationFrame);
    }

    const current = svg.viewBox.baseVal;

    const startViewBox = [
        current.x,
        current.y,
        current.width,
        current.height
    ];

    const duration = 1000;
    const startTime = performance.now();

    function animate(currentTime) {

        const progress = Math.min(
            (currentTime - startTime) / duration,
            1
        );

        // Smooth acceleration and deceleration
        const ease = progress * progress *
            (3 - 2 * progress);

        const animatedViewBox = startViewBox.map(
            (value, index) =>
                value +
                (targetViewBox[index] - value) * ease
        );

        svg.setAttribute(
            "viewBox",
            animatedViewBox.join(" ")
        );

        if (progress < 1) {

            zoomAnimationFrame =
                requestAnimationFrame(animate);

        } else {

            zoomAnimationFrame = null;

        }

    }

    zoomAnimationFrame =
        requestAnimationFrame(animate);

}

function showUserLocation(node) {

    const svg = getFloorSvg(node.floor ?? 1);

    if (!svg) {
        console.error("SVG map not found.");
        return;
    }

    // Remove previous location marker
    const oldMarker = svg.querySelector("#user-location");

    if (oldMarker) {
        oldMarker.remove();
    }

    // Create new location marker
    const marker = document.createElementNS(
        "http://www.w3.org/2000/svg",
        "circle"
    );

    marker.setAttribute("id", "user-location");
    marker.setAttribute("cx", node.x);
    marker.setAttribute("cy", node.y);
    marker.setAttribute("r", "8");
    marker.setAttribute("fill", "#087F75");
    marker.setAttribute("stroke", "#FFFFFF");
    marker.setAttribute("stroke-width", "3");
    marker.setAttribute("pointer-events", "none");

    const locationGroup = document.createElementNS("http://www.w3.org/2000/svg", "g");
    locationGroup.setAttribute("id", "user-location");
    locationGroup.setAttribute("pointer-events", "none");
    marker.removeAttribute("id");
    const center = document.createElementNS("http://www.w3.org/2000/svg", "circle");
    for (const [k,v] of Object.entries({cx:node.x,cy:node.y,r:2.5,fill:"white"})) center.setAttribute(k,v);
    const ring=svgElement("circle",{cx:node.x,cy:node.y,r:12,fill:"#087F75",class:"beacon-ring"});
    const label=svgElement("text",{x:node.x,y:Number(node.y)-13,class:"map-label",stroke:"#087F75"});
    label.textContent=tr("YOU ARE HERE");
    locationGroup.append(ring,marker,center,label);
    svg.appendChild(locationGroup);
}

function populateDestinations(navigationData) {

    destinationSelect.replaceChildren(
        new Option("", "")
    );

    navigationData.nodes
        .filter(node =>
            node.type === "door"
            && node.label
        )
        .forEach(node => {

            destinationSelect.add(
                new Option(
                    node.label,
                    node.id
                )
            );

        });

    destinationSelect.disabled = false;

    updateRouteAvailability();

}

function update3DRoute() {

    const floors = [1, 2, 3, 4].map(floor => ({
        floor,
        selector: `.mf-floor[data-preview-floor="${floor}"]`
    }));

    floors.forEach(({ floor, selector }) => {

        const source = getFloorSvg(floor);
        const target = document.querySelector(selector);

        if (!source || !target) return;

        const clonedSvg = source.cloneNode(true);

        // Display the entire floor in 3D
        clonedSvg.setAttribute(
            "viewBox",
            floor === 1 ? originalViewBox.join(" ") : "0 0 1140 665"
        );

        clonedSvg.style.width = "100%";
        clonedSvg.style.height = "auto";
        clonedSvg.style.display = "block";
        clonedSvg.style.pointerEvents = "none";

        // Prevent duplicate SVG IDs
        const prefix = `overview-f${floor}-`;
        const ids = new Map();

        clonedSvg.querySelectorAll("[id]").forEach(el => {
            ids.set(el.id, prefix + el.id);
            el.id = prefix + el.id;
        });

        clonedSvg.querySelectorAll("*").forEach(el => {
            Array.from(el.attributes).forEach(attr => {
                let value = attr.value;

                ids.forEach((newId, oldId) => {
                    value = value.replaceAll(
                        `url(#${oldId})`,
                        `url(#${newId})`
                    );

                    if (value === `#${oldId}`) {
                        value = `#${newId}`;
                    }
                });

                if (value !== attr.value) {
                    el.setAttribute(attr.name, value);
                }
            });
        });

        clonedSvg.removeAttribute("id");
        target.classList.toggle("has-route", Boolean(source.querySelector("#navigation-route, .multi-route")));
        target.replaceChildren(clonedSvg);

    });
    selectPreviewFloor(previewFloor);
    refreshFloorTransitions();

}

function displayMultiFloorRoute(segments) {

    clearRoute();

    // Only show actual cross-floor edges traversed by Dijkstra, in route order.
    activeTransitions = segments.slice(0, -1).flatMap((segment, index) => {
        const from = segment.nodes.at(-1);
        const to = segments[index + 1].nodes[0];
        if (!from || !to) return [];
        const edge = savedNavigationData?.edges.find(e =>
            ["stairs", "lift"].includes(e.type) &&
            ((e.from === from.id && e.to === to.id) ||
             (e.from === to.id && e.to === from.id))
        );
        return edge ? [{from, to, type:edge.type}] : [];
    });

    segments.forEach((segment, index) => {

        const svg = getFloorSvg(segment.floor);

        if (!svg) return;

        const isLast = index === segments.length - 1;

        const points = segment.nodes.map(node =>
            `${node.x},${node.y}`
        ).join(" ");

        const group = svgElement("g", {
            class: "multi-route",
            "pointer-events": "none"
        });

        // Draw route outline and gold trail
        for (const [color, width] of [
            ["#342B17", 8],
            ["#F4C44E", 5]
        ]) {

            const line = svgElement("polyline", {
                points: points,
                fill: "none",
                stroke: color,
                "stroke-width": width,
                "stroke-linecap": "round",
                "stroke-linejoin": "round",
                pathLength: 100,
                class: "route-reveal"
            });

            group.appendChild(line);

        }

        // Direction chevrons follow each actual walking edge.
        for (let i = 1; i < segment.nodes.length; i++) {
            const a = segment.nodes[i - 1], b = segment.nodes[i];
            const dx = b.x - a.x, dy = b.y - a.y;
            const length = Math.hypot(dx, dy);
            if (length < 18) continue;
            const count = Math.max(1, Math.floor(length / 42));
            for (let j = 1; j <= count; j++) {
                const t = j / (count + 1);
                const arrow = svgElement("path", {
                    d: "M -4 -3 L 2 0 L -4 3", fill: "none", stroke: "#342B17",
                    "stroke-width": 2, "stroke-linecap": "round", "stroke-linejoin": "round",
                    class: "walk-direction",
                    transform: `translate(${Number(a.x)+dx*t} ${Number(a.y)+dy*t}) rotate(${Math.atan2(dy,dx)*180/Math.PI})`
                });
                arrow.style.animationDelay = `${-j * .15}s`;
                group.appendChild(arrow);
            }
        }
        if (segment.nodes.length === 1) {
            const point = segment.nodes[0];
            group.appendChild(svgElement("circle", {cx: point.x, cy: point.y, r: 6, fill: "#F4C44E"}));
        }
        svg.appendChild(group);

        // Last node on this floor
        const end = segment.nodes.at(-1);

        const marker = svgElement("g", {
            class: "multi-marker"
        });

        const color = isLast ? "#A23B58" : "#3575BF";
        const connector = end.type === "stairs" ? "STAIRS" : "LIFT";

        if (isLast) {
            const pin = svgElement("g", {transform:`translate(${end.x} ${end.y})`});
            pin.append(svgElement("path", {d:"M0 0 C-5 -7 -13 -14 -13 -23 A13 13 0 0 1 13 -23 C13 -14 5 -7 0 0Z", fill:color, stroke:"white", "stroke-width":2}), svgElement("circle", {cx:0,cy:-23,r:4,fill:"white"}));
            marker.appendChild(pin);
        } else marker.appendChild(svgElement("circle", {
            cx: end.x,
            cy: end.y,
            r: 8,
            fill: color,
            stroke: "white",
            "stroke-width": 2
        }));

        const label = svgElement("text", {
            x: end.x,
            y: end.y - (isLast ? 40 : 14),
            class: "map-label",
            stroke: color
        });

        label.textContent = isLast
            ? tr("DESTINATION")
            : navMalay ? `GUNA ${connector === "STAIRS" ? "TANGGA" : "LIF"} KE ARAS ${segments[index + 1].floor}` : `TAKE ${connector} TO LEVEL ${segments[index + 1].floor}`;

        marker.appendChild(label);

        svg.appendChild(marker);

    });

    // Show the user's actual starting location
    showUserLocation(currentNode);

    // Open the starting floor
    const involvedFloors = new Set(
        segments.map(segment => segment.floor)
    );

    if (involvedFloors.size > 1) {

        selectPreviewFloor(segments[0].floor);
        setMapView("3d");

    } else {

        setMapView(String(segments[0].floor));

    }

    // Describe every floor transition in route order.
    const instructions = segments.slice(0, -1).map((segment, index) => {
        const end = segment.nodes.at(-1);
        const nextFloor = segments[index + 1].floor;
        const direction = nextFloor > segment.floor ? "up" : "down";
        const name = end.label || (end.type === "stairs" ? "stairs" : "lift");
        return navMalay ? `Aras ${segment.floor}: ikuti laluan emas ke ${displayConnector(name)}, kemudian ${direction === "up" ? "naik" : "turun"} ke Aras ${nextFloor}.` : `Level ${segment.floor}: follow the gold path to ${name}, then go ${direction} to Level ${nextFloor}.`;
    });
    instructions.push(navMalay ? `Aras ${segments.at(-1).floor}: ikuti laluan emas ke destinasi anda.` : `Level ${segments.at(-1).floor}: follow the gold path to your destination.`);
    const merged = [];
    const key = n => String(n.label || n.type).replace(/\s*[-–—]?\s*level\s*\d+\s*$/i, "").trim();
    activeTransitions.forEach((t, i) => {
        const previous = merged.at(-1);
        const direction = Math.sign(t.to.floor - t.from.floor);
        if (previous && previous.type === t.type && previous.name.toLowerCase() === key(t.from).toLowerCase() && previous.endId === t.from.id && previous.direction === direction) {
            previous.to = t.to.floor;
            previous.endId = t.to.id;
        } else {
            merged.push({name:key(t.from), type:t.type, from:t.from.floor, to:t.to.floor, endId:t.to.id, direction});
        }
    });
    const concise = merged.map(t => navMalay ? `Aras ${t.from}: ikuti laluan emas ke ${displayConnector(t.name)}, kemudian ${t.direction > 0 ? "naik" : "turun"} ke Aras ${t.to}.` : `${tr("Level ")}${t.from}: follow the gold path to ${displayConnector(t.name)}, then go ${t.direction > 0 ? "up" : "down"} to ${tr("Level ")}${t.to}.`);
    concise.push(instructions.at(-1));
    routeStatus.textContent = concise.join(" ");
    const summary = document.getElementById("route-summary");
    const heading = document.createElement("h2");
    heading.textContent = tr("Route summary");
    const meta = document.createElement("p");
    const methods = [...new Set(activeTransitions.map(t => t.type === "lift" ? tr("Lift") : tr("Stairs")))];
    meta.textContent = `${methods.join(" + ") || tr("Walking")} · ${activeTransitions.length} ${navMalay ? "pertukaran aras" : "floor transfer(s)"}`;
    const list = document.createElement("ol");
    const start = segments[0].nodes[0], end = segments.at(-1).nodes.at(-1);
    for (const text of [`${navMalay ? "Mula" : "Start"}: ${start.label} — ${tr("Level ")}${start.floor}`, ...concise.slice(0,-1), `${tr("Destination")}: ${end.label} — ${tr("Level ")}${end.floor}`]) {
        const li = document.createElement("li"); li.textContent = text; list.appendChild(li);
    }
    summary.replaceChildren(heading, meta, list);
    summary.hidden = false;
    checkpointPanel.hidden = false;
    segments.forEach((segment, index) => {
        const description = instructions[index];
        const button = document.createElement("button");
        button.type = "button";
        button.textContent = `${index + 1}. ${tr("Level ")}${segment.floor}`;
        button.addEventListener("click", () => {
            setMapView(String(segment.floor));
            checkpointInfo.textContent = description;
        });
        checkpointButtons.appendChild(button);
    });
    checkpointInfo.textContent = instructions[0];

    document.getElementById("step3")
        .classList.add("active");

}

function drawRoute(route, navigationData) {

    const svg = document.querySelector("#map-container svg");

    if (!svg) {
        console.error("SVG map not found.");
        return;
    }

    // Remove previous navigation route
    svg.querySelectorAll("#navigation-route, .multi-route").forEach(el => el.remove());

    // Remove previous destination marker
    svg.querySelectorAll("#destination-marker, .multi-marker").forEach(el => el.remove());

    // Retrieve coordinates from JSON
    const routeNodes = route.map(id =>
        navigationData.nodes.find(node => node.id === id)
    );

    if (routeNodes.some(node => !node)) {
        console.error("Invalid route node.");
        return;
    }

    if (routeNodes.length === 0) return;

    const points = routeNodes.map(node =>
        `${node.x},${node.y}`
    ).join(" ");

    // Keep the original graph geometry; round the stroke, not the path.
    const ns = "http://www.w3.org/2000/svg";
    const group = document.createElementNS(ns, "g");
    group.setAttribute("id", "navigation-route");
    group.setAttribute("pointer-events", "none");
    for (const [color, width] of [["#342B17", 8], ["#F4C44E", 5]]) {
        const line = document.createElementNS(ns, "polyline");
        for (const [key, value] of Object.entries({
            points, fill: "none", stroke: color, "stroke-width": width,
            "stroke-linecap": "round", "stroke-linejoin": "round",
            pathLength: 100, class: "route-reveal"
        })) line.setAttribute(key, value);
        group.appendChild(line);
    }
    const arrows = document.createElementNS(ns, "g");
    arrows.setAttribute("class", "route-arrows");
    for (let i = 1; i < routeNodes.length; i++) {
        const a = routeNodes[i - 1], b = routeNodes[i];
        const dx = b.x - a.x, dy = b.y - a.y;
        const length = Math.hypot(dx, dy);
        if (length < 18) continue;
        const count = Math.max(1, Math.floor(length / 35));
        for (let j = 1; j <= count; j++) {
            const t = j / (count + 1);
            const arrow = document.createElementNS(ns, "path");
            arrow.setAttribute("d", "M -2 -1.5 L 1 0 L -2 1.5");
            arrow.setAttribute("transform", `translate(${Number(a.x) + dx*t} ${Number(a.y) + dy*t}) rotate(${Math.atan2(dy,dx)*180/Math.PI})`);
            arrow.setAttribute("fill", "none");
            arrow.setAttribute("stroke", "#342B17");
            arrow.setAttribute("stroke-width", "1.2");
            arrow.setAttribute("stroke-linecap", "round");
            arrow.setAttribute("stroke-linejoin", "round");
            arrows.appendChild(arrow);
        }
    }
    // Number only significant bends, with spacing to avoid crowded labels.
    checkpointButtons.replaceChildren();
    checkpointPanel.hidden=false;
    const startDescription="Starting point: "+routeNodes[0].label+" (last scanned location).";
    addCheckpointButton("Start",startDescription);
    let checkpoint = 0;
    let last = routeNodes[0];
    for (let i = 1; i < routeNodes.length - 1; i++) {
        const a = routeNodes[i-1], b = routeNodes[i], c = routeNodes[i+1];
        const ux=b.x-a.x, uy=b.y-a.y, vx=c.x-b.x, vy=c.y-b.y;
        const angle=Math.abs(Math.atan2(ux*vy-uy*vx, ux*vx+uy*vy));
        if (angle < Math.PI/5 || Math.hypot(b.x-last.x,b.y-last.y)<24 || Math.hypot(b.x-routeNodes.at(-1).x,b.y-routeNodes.at(-1).y)<24) continue;
        const badge=document.createElementNS(ns,"circle");
        for(const [k,v] of Object.entries({cx:b.x,cy:b.y,r:5.5,fill:"#F4C44E",stroke:"#342B17","stroke-width":1.3})) badge.setAttribute(k,v);
        const label=document.createElementNS(ns,"text");
        label.setAttribute("x",b.x); label.setAttribute("y",b.y);
        label.setAttribute("class","checkpoint-label"); label.textContent=++checkpoint;
        const description=(navMalay ? "Titik laluan " : "Checkpoint ")+checkpoint+": "+(b.label ? b.label+" — " : "")+(navMalay ? "ikuti laluan emas melalui selekoh ini." : "follow the gold trail through this turn.");
        const index=addCheckpointButton(String(checkpoint).padStart(2,"0"),description);
        const hit=svgElement("g",{class:"checkpoint-hit",tabindex:0,role:"button","aria-label":description});
        hit.dataset.index=index;
        hit.append(badge,label);
        hit.addEventListener("click",()=>selectCheckpoint(index,description));
        hit.addEventListener("keydown",event=>{if(event.key==="Enter"||event.key===" "){event.preventDefault();selectCheckpoint(index,description);}});
        arrows.append(hit); last=b;
    }
    group.appendChild(arrows);
    svg.appendChild(group);

    // Get destination node
    const destination = routeNodes[routeNodes.length - 1];

    const marker=svgElement("g",{id:"destination-marker",transform:`translate(${destination.x} ${destination.y})`,"pointer-events":"none"});
    marker.append(svgElement("path",{d:"M0 0 C-4 -6 -10 -10 -10 -17 A10 10 0 0 1 10 -17 C10 -10 4 -6 0 0Z",fill:"#A23B58",stroke:"white","stroke-width":1.5}));
    marker.append(svgElement("path",{d:"M-3 -12 V-23 H5 L2 -20 L5 -17 H-3",fill:"none",stroke:"white","stroke-width":1.4,"stroke-linejoin":"round"}));
    const endLabel=svgElement("text",{x:0,y:-31,class:"map-label",stroke:"#A23B58"});
    endLabel.textContent=tr("DESTINATION"); marker.append(endLabel);
    svg.appendChild(marker);
    addCheckpointButton("End","Destination: "+destination.label);
    selectCheckpoint(0,startDescription);

    // Display current location above route
    showUserLocation(routeNodes[0]);
}

// Manual 2D zoom and pan. Level 1 retains its original SVG and route overlays.
(() => {

const maps = [1, 2, 3, 4]
    .map(floor => getFloorSvg(floor))
    .filter(Boolean);

const bases = new Map(
        maps.map(svg => [
            svg,
            Array.from(
                svg.getAttribute('viewBox')
                    .trim()
                    .split(/[ ,]+/),
                Number
            )
        ])
    );

// update active floor
const active = () => {

    const activeButton = document.querySelector(
        '.mf-tabs button[aria-pressed="true"]'
    );

    const floor = Number(activeButton?.dataset.view);

    return getFloorSvg(floor) || mapSvg;
};

 const box = svg => {const v=svg.viewBox.baseVal;return [v.x,v.y,v.width,v.height];};
 const stop = () => {if(zoomAnimationFrame!==null){cancelAnimationFrame(zoomAnimationFrame);zoomAnimationFrame=null;}};
 const update = () => {const svg=active();if(svg)document.getElementById('zoom-percent').value=Math.round(bases.get(svg)[2]/box(svg)[2]*100)+'%';};
 const point = (svg,x,y) => new DOMPoint(x,y).matrixTransform(svg.getScreenCTM().inverse());
 const write = (svg,v) => {stop();svg.setAttribute('viewBox',v.join(' '));update();};
 function zoom(svg,factor,p){const v=box(svg), b=bases.get(svg);const w=Math.max(b[2]/8,Math.min(b[2],v[2]/factor));const r=w/v[2];write(svg,[p.x+(v[0]-p.x)*r,p.y+(v[1]-p.y)*r,w,v[3]*r]);}

 //tambah safety check untuk zoom
function centerZoom(factor) {

    const svg = active();

    if (!svg) return;

    const v = box(svg);

    zoom(svg, factor, {
        x: v[0] + v[2] / 2,
        y: v[1] + v[3] / 2
    });
}

 document.getElementById('zoom-plus').onclick=()=>centerZoom(1.25);
 document.getElementById('zoom-minus').onclick=()=>centerZoom(.8);
 document.getElementById('zoom-fit').onclick=()=>{const svg=active();write(svg,bases.get(svg));};
 maps.forEach(svg=>{
  new MutationObserver(update).observe(svg,{attributes:true,attributeFilter:['viewBox']});
  svg.addEventListener('wheel',e=>{e.preventDefault();zoom(svg,Math.exp(-e.deltaY*.002),point(svg,e.clientX,e.clientY));},{passive:false});
  const pointers=new Map();
  svg.addEventListener('pointerdown',e=>{if(e.button!==0||e.target.closest('.checkpoint-hit'))return;stop();pointers.set(e.pointerId,{x:e.clientX,y:e.clientY});svg.setPointerCapture(e.pointerId);svg.parentElement.classList.add('map-dragging');});
  svg.addEventListener('pointermove',e=>{if(!pointers.has(e.pointerId))return;const old=[...pointers.values()];pointers.set(e.pointerId,{x:e.clientX,y:e.clientY});const now=[...pointers.values()];if(now.length>2)return;const mid=a=>({x:a.reduce((s,p)=>s+p.x,0)/a.length,y:a.reduce((s,p)=>s+p.y,0)/a.length});const a=mid(old),b=mid(now);const pa=point(svg,a.x,a.y),pb=point(svg,b.x,b.y);const v=box(svg);write(svg,[v[0]+pa.x-pb.x,v[1]+pa.y-pb.y,v[2],v[3]]);if(now.length===2){const dist=a=>Math.hypot(a[0].x-a[1].x,a[0].y-a[1].y);if(dist(old)>0&&dist(now)>0)zoom(svg,dist(now)/dist(old),point(svg,b.x,b.y));}});
  const end=e=>{pointers.delete(e.pointerId);if(!pointers.size)svg.parentElement.classList.remove('map-dragging');};
  ['pointerup','pointercancel','lostpointercapture'].forEach(n=>svg.addEventListener(n,end));
 });
 document.querySelectorAll('[data-view]').forEach(b=>b.addEventListener('click',update));update();
})();


const wfText = (english, malay) =>
    navMalay ? malay : english;

const wfGet = id =>
    document.getElementById(id);

const destinationField = {

    input: wfGet("wf-destination-search"),

    results: wfGet(
        "wf-destination-results"
    ),

    revision: 0,

    timer: null,

    controller: null

};

const startField = {

    input: wfGet("wf-start-search"),

    results: wfGet("wf-start-results"),

    revision: 0,

    timer: null,

    controller: null

};

const ocrResults =
    wfGet("wf-ocr-results");

// ==========================================
// MOBILE CAMERA
// ==========================================

const mobileDevice =

    navigator.userAgentData?.mobile === true

    || /Android|iPhone|iPad|iPod/i.test(
        navigator.userAgent
    )

    || (
        navigator.platform === "MacIntel"
        && navigator.maxTouchPoints > 1
    );

cameraPicker.hidden = !mobileDevice;

// ==========================================
// SEARCH HELPERS
// ==========================================

function cancelSearch(field) {

    field.revision++;

    clearTimeout(field.timer);

    field.controller?.abort();

    field.controller = null;

    field.results.hidden = true;

    field.results.replaceChildren();

}

function showMessage(container, message) {

    const text = document.createElement("p");

    text.textContent = message;

    container.replaceChildren(text);

    container.hidden = false;

}

function addSuggestion(
    container,
    name,
    description,
    callback
) {

    const button = document.createElement(
        "button"
    );

    button.type = "button";

    button.className = "wf-suggestion";

    const title = document.createElement(
        "strong"
    );

    title.textContent = name;

    const subtitle = document.createElement(
        "small"
    );

    subtitle.textContent = description;

    button.append(title, subtitle);

    if (callback) {

        button.addEventListener(
            "click",
            callback
        );

    } else {

        button.disabled = true;

    }

    container.appendChild(button);

}

async function fetchFacilities(
    parameters,
    signal
) {

    const url = new URL(
        window.location.href
    );

    const lang = navMalay ? "ms" : "en";

    url.search = "";

    url.hash = "";

    url.searchParams.set("lang", lang);

    url.searchParams.set("wf_search", "1");

    Object.entries(parameters)
        .forEach(([key, value]) => {

            url.searchParams.set(
                key,
                String(value)
            );

        });

    const response = await fetch(
        url,
        {
            signal,

            credentials: "same-origin",

            cache: "no-store",

            headers: {
                Accept: "application/json"
            }
        }
    );

    if (!response.ok) {

        throw new Error(
            "Facility search failed."
        );

    }

    const data = await response.json();

    if (!Array.isArray(data.rows)) {

        throw new Error(
            "Invalid facility data."
        );

    }

    return data.rows;

}

// ==========================================
// MATCH DATABASE FACILITY TO ROUTING NODE
// ==========================================

function facilityName(row) {

    return navMalay

        ? row.facility_name_ms
            || row.facility_name

        : row.facility_name;

}


function facilityRouteNode(row) {

    if (

        !savedNavigationData

        || !row

        || row.route_available !== true

        || typeof row.route_node_id !== "string"

    ) {

        return null;

    }

    const matches =
        savedNavigationData.nodes.filter(

            node =>

                node.id === row.route_node_id

                && node.type === "door"

                && Number(node.floor)
                    === Number(row.floor_no)

        );

    if (matches.length !== 1) {

        console.warn(

            "Wayfinder routing node mismatch:",

            row.facility_id,

            row.route_node_id

        );

        return null;

    }

    return matches[0];

}

function facilityDescription(row) {

    const parts = [
        tr("Level ") + row.floor_no
    ];

    if (row.block_code) {

        parts.push(
            wfText("Block ", "Blok ")
            + row.block_code
        );

    }

    if (row.map_room_number !== null) {

        parts.push(
            wfText("Map no. ", "No. peta ")
            + row.map_room_number
        );

    }

    return parts.join(" · ");

}

// ==========================================
// ROUTE AVAILABILITY
// ==========================================

function updateRouteAvailability() {

    const destinationId =
        destinationSelect.value;

    const sameLocation =

        currentNode

        && currentNode.id === destinationId;

    routeButton.disabled =

        !savedNavigationData

        || !currentNode

        || !destinationId

        || sameLocation;

    wfGet("wf-destination-step")
        .classList.toggle(
            "active",
            Boolean(destinationId)
        );

    wfGet("step2")
        .classList.toggle(
            "active",
            Boolean(currentNode)
        );

    if (sameLocation) {

        routeStatus.textContent = wfText(
            "Starting location and destination are the same.",
            "Lokasi permulaan dan destinasi adalah sama."
        );

    }

}

function autoRoute() {

    updateRouteAvailability();

    if (!routeButton.disabled) {

        routeButton.click();

    }

}

// ==========================================
// SELECT DESTINATION
// ==========================================

function chooseDestination(node, name) {

    cancelSearch(destinationField);

    clearRoute();

    destinationField.input.value = name;

    destinationSelect.value = node.id;

    autoRoute();

}

// ==========================================
// CLEAR / SELECT STARTING LOCATION
// ==========================================

function resetStartingLocation(
    clearInput
) {

    cancelSearch(startField);

    currentNode = null;

    ocrResults.hidden = true;

    ocrResults.replaceChildren();

    if (clearInput) {

        startField.input.value = "";

    }

    [1, 2, 3, 4].forEach(floor => {

        getFloorSvg(floor)
            ?.querySelector("#user-location")
            ?.remove();

    });

    clearRoute();

    clearLocation();

    updateRouteAvailability();

}

function chooseStartingLocation(
    node,
    name
) {

    // Preserve OCR diagnostic information
    // when confirming the detected result.

    const recognized = wfGet(
        "recognizedText"
    ).textContent;

    resetStartingLocation(false);

    currentNode = node;

    startField.input.value = name;

    displayLocation(
        node,
        node.floor
    );

    wfGet("recognizedText")
        .textContent = recognized;

    wfGet("matchStatus")
        .textContent = wfText(
            "Starting location confirmed.",
            "Lokasi permulaan disahkan."
        );

    showUserLocation(node);

    setMapView(
        String(node.floor)
    );

    autoRoute();

}

// ==========================================
// LIVE DATABASE SUGGESTIONS
// ==========================================

function bindFacilitySearch(
    field,
    isDestination
) {

    const search = async () => {

        const revision = ++field.revision;

        field.controller?.abort();

        const controller =
            new AbortController();

        field.controller = controller;

        showMessage(
            field.results,
            wfText(
                "Searching facilities...",
                "Mencari fasiliti..."
            )
        );

        try {

            const [rows] =
                await Promise.all([

                    fetchFacilities(
                        {
                            q: field.input.value.trim()
                        },
                        controller.signal
                    ),

                    graphPromise

                ]);

            if (
                revision !== field.revision
            ) {
                return;
            }

            field.results.replaceChildren();

            if (!rows.length) {

                showMessage(
                    field.results,
                    wfText(
                        "No facilities found.",
                        "Tiada fasiliti ditemui."
                    )
                );

                return;
            }

            rows.forEach(row => {

                const node =
                    facilityRouteNode(row);

                const name =
                    facilityName(row);

                let description =
                    facilityDescription(row);

                if (!node) {

                    description += wfText(
                        " · Route unavailable",
                        " · Laluan belum tersedia"
                    );

                }

                addSuggestion(

                    field.results,

                    name,

                    description,

                    node

                        ? () => {

                            
        const analyticsKeyword =
            field.input.value.trim();

        window.WayfinderAnalytics?.track({

            event_type: "search",

            source: "campus_map",

            facility_id:
                Number(row.facility_id),

            search_type:

                analyticsKeyword

                    ? "keyword"

                    : "selection",

            search_keyword:
                analyticsKeyword

        });

if (isDestination) {

                                chooseDestination(
                                    node,
                                    name
                                );

                            } else {

                                chooseStartingLocation(
                                    node,
                                    name
                                );

                            }

                        }

                        : null

                );

            });

            field.results.hidden = false;

        } catch (error) {

            if (
                error.name === "AbortError"

                || revision !== field.revision
            ) {
                return;
            }

            console.error(error);

            showMessage(
                field.results,
                wfText(
                    "Unable to load facilities. Try again.",
                    "Tidak dapat memuatkan fasiliti. Cuba lagi."
                )
            );

        }

    };

    field.input.addEventListener(
        "input",
        () => {

            cancelSearch(field);

            if (isDestination) {

                destinationSelect.value = "";

                clearRoute();

                updateRouteAvailability();

            } else {

                resetStartingLocation(false);

            }

            field.timer = setTimeout(
                search,
                220
            );

        }
    );

    field.input.addEventListener(
        "focus",
        () => {

            const selected = isDestination

                ? destinationSelect.value

                : currentNode;

            if (!selected) {

                search();

            }

        }
    );

    field.input.addEventListener(
        "keydown",
        event => {

            if (event.key === "Escape") {

                cancelSearch(field);

            }

        }
    );

    document.addEventListener(
        "click",
        event => {

            if (

                event.target !== field.input

                && !field.results.contains(
                    event.target
                )

            ) {

                cancelSearch(field);

            }

        }
    );

}

// ==========================================
// LOAD NAVIGATION GRAPH ONCE
// ==========================================

const graphPromise =
    loadNavigationData()
        .then(data => {

            savedNavigationData = data;

            populateDestinations(data);

            return data;

        });

graphPromise.catch(error => {

    console.error(error);

    routeStatus.textContent = wfText(
        "Navigation data could not be loaded.",
        "Data navigasi tidak dapat dimuatkan."
    );

});

bindFacilitySearch(
    destinationField,
    true
);

bindFacilitySearch(
    startField,
    false
);

// ==========================================
// GET DIRECTIONS FROM FACILITY DETAILS
// ==========================================

async function initializeDestination() {

    const revision =
        destinationField.revision;

    const params =
        new URLSearchParams(
            window.location.search
        );

    const facilityId =
        params.get("facility");

    const destinationId =
        params.get("destination");

    try {

        const graph = await graphPromise;

        if (facilityId) {

            const rows =
                await fetchFacilities({
                    id: facilityId
                });

            if (

                revision
                !== destinationField.revision

                || destinationField.input.value

            ) {
                return;
            }

            const row = rows[0];

            if (row) {

                const node =
                    facilityRouteNode(row);

                if (node) {

                    chooseDestination(
                        node,
                        facilityName(row)
                    );

                } else {

                    destinationField.input.value =
                        facilityName(row);

                    showMessage(
                        destinationField.results,
                        wfText(
                            "This facility has not been linked to a routing node.",
                            "Fasiliti ini belum dipautkan kepada nod navigasi."
                        )
                    );

                }

            } else {

                showMessage(
                    destinationField.results,
                    wfText(
                        "Facility not found.",
                        "Fasiliti tidak ditemui."
                    )
                );

            }

            return;
        }

        if (

            destinationId

            && !destinationField.input.value

            && revision
                === destinationField.revision

        ) {

            const node = graph.nodes.find(
                item =>

                    item.id === destinationId

                    && item.type === "door"

            );

            if (node) {

                chooseDestination(
                    node,
                    node.label
                );

            }

        }

    } catch (error) {

        console.error(error);

        routeStatus.textContent = wfText(
            "Unable to load the requested destination.",
            "Destinasi tidak dapat dimuatkan."
        );

    }

}

// ==========================================
// INITIAL MAP VIEW
// ==========================================

const requestedFloor =
    new URLSearchParams(
        window.location.search
    ).get("floor");

setMapView(

    ["1", "2", "3", "4"].includes(
        requestedFloor
    )

        ? requestedFloor

        : "3d"

);

updateRouteAvailability();

initializeDestination();

})();</script>

            </section>

            <!-- Map Information -->

            <div class="wayfinder-map-source">

                <span>

                    <?= e($labels['source']) ?>

                </span>

                

            </div>

        </div>

    </main>

    <!-- Shared Footer -->

    <?php

    require __DIR__ . '/../includes/footer.php';

    ?>

    

</body>

</html>
