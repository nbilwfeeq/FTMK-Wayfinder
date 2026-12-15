
<?php
/**
 * FCNFLS — Level 1 Map Integration
 * Uses standardized SVG IDs and MySQL facilities.
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

$root = dirname(__DIR__);
$svgFile = $root . '/assets/images/maps/floor-1.svg';

if (!is_file($svgFile)) {
    http_response_code(500);
    exit('Level 1 SVG file not found.');
}

$svgMarkup = file_get_contents($svgFile);

if (preg_match(
    '~<\s*(script|foreignObject)\b|\bon\w+\s*=~i',
    $svgMarkup
)) {
    http_response_code(500);
    exit('SVG contains unsupported executable content.');
}

$facilities = [];
$dbError = null;

try {
    $stmt = $pdo->prepare("
        SELECT
            f.facility_id,
            f.facility_name,
            f.facility_name_ms,
            f.block_code,
            f.map_room_number,
            f.facility_type,
            f.capacity,
            fl.floor_no
        FROM facilities f
        INNER JOIN floors fl
            ON f.floor_id = fl.floor_id
        WHERE fl.floor_no = ?
          AND f.facility_id BETWEEN ? AND ?
        ORDER BY f.facility_id
    ");

    $stmt->execute([1, 5, 27]);

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $facilities[(string)$row['facility_id']] = $row;
    }

} catch (Throwable $e) {
    $dbError = 'Unable to load facility records from MySQL.';
}

function level1Json($value) {
    return json_encode(
        $value,
        JSON_UNESCAPED_UNICODE |
        JSON_HEX_TAG |
        JSON_HEX_AMP |
        JSON_HEX_APOS |
        JSON_HEX_QUOT |
        JSON_INVALID_UTF8_SUBSTITUTE
    );
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title><?= e(APP_NAME) ?> | Level 1 Interactive Map</title>

    <!-- FCNFLS Favicon -->
    <link rel="icon" type="image/png"
        href="<?= e($baseUrl) ?>assets/images/branding/favicon.png">

    <link rel="apple-touch-icon"
        href="<?= e($baseUrl) ?>assets/images/branding/favicon.png">

    <style>
        :root {
            font-family: Inter, Arial, sans-serif;
            color: #f5f5f5;
            background: #141414;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
        }

        .wrap {
            max-width: 1450px;
            margin: auto;
            padding: 24px;
        }

        h1 {
            margin: 0 0 8px;
            font-size: 24px;
        }

        p {
            color: #bcbcbc;
            line-height: 1.6;
        }

        .toolbar {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            margin: 18px 0;
        }

        button {
            background: #292929;
            color: #fff;
            border: 1px solid #555;
            border-radius: 10px;
            padding: 11px 16px;
            cursor: pointer;
        }

        button:hover {
            background: #444;
        }

        button:focus-visible {
            outline: 2px solid #FAB61A;
        }

        .layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 320px;
            gap: 18px;
        }

        #map-viewport {
            position: relative;
            height: min(72vh, 760px);
            min-height: 420px;
            overflow: hidden;
            background: #F6F4EF;
            border: 1px solid #444;
            border-radius: 16px;
            cursor: default;
            touch-action: none;
        }

        #map-content {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            transform-origin: 0 0;
        }

        #map-content svg {
            display: block;
            width: 100%;
            height: 100%;
        }

        /* Interactive room objects */

        #map-content svg [id^="room-"],
        #map-content svg [id^="unavailable-"] {
            cursor: pointer !important;
            pointer-events: visibleFill;
        }

        /* Interactive amenities */

        #map-content svg g[id^="restroom-"],
        #map-content svg g[id^="lift-"],
        #map-content svg g[id^="stairs-"],
        #map-content svg g[id^="restroom-"] *,
        #map-content svg g[id^="lift-"] *,
        #map-content svg g[id^="stairs-"] * {
            cursor: pointer !important;
        }

        /* Selected room */

        #map-content svg .selected-room {
            fill: #FAB61A !important;
            stroke: #111 !important;
            stroke-width: 2px !important;
        }

        /* Selected amenity */

        #map-content svg .selected-amenity {
            stroke: #FAB61A !important;
            stroke-width: 3px !important;
        }

        .details {
            background: #222;
            border: 1px solid #444;
            border-radius: 16px;
            padding: 22px;
            align-self: start;
            min-height: 260px;
        }

        .details h2 {
            margin: 0 0 12px;
            font-size: 22px;
        }

        .pill {
            display: inline-block;
            background: #383838;
            border-radius: 20px;
            padding: 6px 12px;
            font-size: 12px;
            margin-bottom: 14px;
        }

        .meta {
            display: grid;
            grid-template-columns: 100px 1fr;
            gap: 10px;
            font-size: 14px;
        }

        .meta dt {
            color: #aaa;
        }

        .meta dd {
            margin: 0;
            overflow-wrap: anywhere;
        }

        .status {
            color: #FAB61A;
            font-size: 13px;
        }

        .warning {
            color: #FFCE75;
        }

        @media (max-width: 860px) {
            .layout {
                grid-template-columns: 1fr;
            }

            #map-viewport {
                height: 60vh;
            }
        }
    </style>
</head>

<body>

<main class="wrap">

    <h1><?= e(APP_NAME) ?> · Level 1 Interactive Map</h1>

    <p>
        Select a room or facility on the map to view
        its information.
    </p>

    <div class="toolbar">

        <button type="button" id="zoom-out">
            −
        </button>

        <strong id="zoom-label">100%</strong>

        <button type="button" id="zoom-in">
            +
        </button>

        <button type="button" id="reset-map">
            Reset
        </button>

        <span id="map-status" class="status">
            Loading map...
        </span>

    </div>

    <div class="layout">

        <div id="map-viewport">

            <div id="map-content">
                <?= $svgMarkup ?>
            </div>

        </div>

        <aside class="details" aria-live="polite">

            <span class="pill">
                Level 1 / Aras 1
            </span>

            <h2 id="detail-title">
                Select a room
            </h2>

            <p id="detail-description">
                Click any room to view its details.
            </p>

            <dl class="meta" id="detail-meta"></dl>

        </aside>

    </div>

    <p>
        Facility selection and MySQL integration test.
        Route navigation will be implemented next.
    </p>

    <?php if ($dbError): ?>
        <p class="warning">
            <?= htmlspecialchars(
                $dbError,
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </p>
    <?php endif; ?>

</main>

<script>
    window.FCNFLS_LEVEL1 = <?= level1Json([
        'facilities' => $facilities,
        'dbError' => $dbError
    ]) ?>;
</script>

<script src="../assets/js/map-level1.js?v=10"></script>

</body>
</html>
