<?php

// ==========================================
// FTMK WAYFINDER
// Image Recognition Validation
// ==========================================

// Local development only.

if (!in_array(
    $_SERVER['REMOTE_ADDR'] ?? '',
    [
        '127.0.0.1',
        '::1',
        '::ffff:127.0.0.1'
    ],
    true
)) {
    http_response_code(403);
    exit('Local development access only.');
}

header('Cache-Control: no-store');

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__
    . '/includes/facility-navigation.php';


// ==========================================
// EXTRACT EXISTING RECOGNITION FUNCTIONS
// ==========================================

function extractRecognitionFunction(
    string $source,
    string $start,
    string $end
): string {

    $position = strpos(
        $source,
        $start
    );

    if ($position === false) {
        throw new RuntimeException(
            'Recognition function not found: '
            . $start
        );
    }

    $finish = strpos(
        $source,
        $end,
        $position + strlen($start)
    );

    if ($finish === false) {
        throw new RuntimeException(
            'Recognition function ending not found.'
        );
    }

    $function = trim(
        substr(
            $source,
            $position,
            $finish - $position
        )
    );

    if (
        stripos($function, '</script') !== false
        || str_contains($function, '<?')
    ) {
        throw new RuntimeException(
            'Invalid recognition function source.'
        );
    }

    return $function;
}

try {

    $mapSource = file_get_contents(
        __DIR__ . '/pages/map.php'
    );

    if ($mapSource === false) {
        throw new RuntimeException(
            'Unable to read pages/map.php.'
        );
    }

    $normalizeFunction =
        extractRecognitionFunction(

            $mapSource,

            'function normalizeText(text) {',

            '// Clear previous location result'

        );

    $matchingFunction =
        extractRecognitionFunction(

            $mapSource,

            'function findMatchingNodes(text, navigationData) {',

            '// Display matching node information'

        );

} catch (Throwable $exception) {

    http_response_code(500);

    exit(
        htmlspecialchars(
            $exception->getMessage(),
            ENT_QUOTES,
            'UTF-8'
        )
    );

}


// ==========================================
// LOAD FACILITIES
// ==========================================

$statement = $pdo->query(
    'SELECT
        f.facility_id,
        f.facility_name,
        f.facility_name_ms,
        f.block_code,
        f.map_room_number,
        fl.floor_no

     FROM facilities f

     INNER JOIN floors fl
        ON fl.floor_id = f.floor_id

     ORDER BY
        fl.floor_no,
        f.facility_name'
);

$facilities = fcnflsNavigationRows(
    $statement->fetchAll(PDO::FETCH_ASSOC)
);

$testFacilities = [];

foreach ($facilities as $facility) {

    $testFacilities[] = [

        'id' => (int) $facility['facility_id'],

        'name' => $facility['facility_name'],

        'nameMs' => $facility['facility_name_ms'],

        'floor' => (int) $facility['floor_no'],

        'block' => $facility['block_code'],

        'nodeId' => $facility['route_node_id'],

        'mapped' => $facility['route_available']

    ];

}

$routingVersion = @filemtime(
    __DIR__ . '/navigation-update/js/routing.js'
) ?: 1;

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <title>
        Recognition Validation | FTMK Wayfinder
    </title>

    <style>

        :root {

            color-scheme: dark;

            --background: #141414;
            --surface: #202020;
            --border: #363636;
            --text: #F5F5F5;
            --muted: #A3A3A3;
            --yellow: #FAB61A;
            --green: #4ADE80;
            --red: #F87171;

        }

        * {
            box-sizing: border-box;
        }

        body {

            margin: 0;
            background: var(--background);
            color: var(--text);

            font-family:
                Inter,
                system-ui,
                sans-serif;

            font-size: 14px;
            line-height: 1.6;

        }

        main {

            width: min(1150px, 100%);
            margin: auto;
            padding: 48px 24px;

        }

        h1 {

            font-size: clamp(30px, 5vw, 48px);

            letter-spacing: -.055em;

            margin: 10px 0;
            line-height: 1.15;

        }

        h2 {

            font-size: 18px;
            margin: 0 0 12px;

        }

        p {
            color: var(--muted);
        }

        .brand {

            color: var(--yellow);
            font-weight: 800;
            letter-spacing: .12em;
            font-size: 12px;

        }

        .grid {

            display: grid;

            grid-template-columns:
                repeat(4, minmax(0, 1fr));

            gap: 16px;
            margin: 28px 0;

        }

        .card {

            background: var(--surface);

            border: 1px solid var(--border);

            border-radius: 20px;

            padding: 24px;
            min-width: 0;

        }

        .panel {
            margin-bottom: 20px;
        }

        .metric-label {

            color: var(--muted);
            font-size: 12px;

        }

        .metric-value {

            display: block;
            font-size: 32px;
            font-weight: 800;
            margin-top: 6px;

        }

        .success {
            color: var(--green);
        }

        .warning {
            color: var(--yellow);
        }

        .danger {
            color: var(--red);
        }

        button {

            border: 0;
            border-radius: 12px;

            background: var(--yellow);
            color: #141414;

            padding: 13px 20px;

            font-weight: 700;

            cursor: pointer;

        }

        button.secondary {

            background: #303030;
            color: var(--text);

            border: 1px solid var(--border);

        }

        button:disabled {

            opacity: .4;
            cursor: not-allowed;

        }

        .toolbar {

            display: flex;
            flex-wrap: wrap;
            gap: 10px;

        }

        label {

            display: block;
            font-size: 13px;
            color: var(--muted);
            margin: 16px 0 7px;

        }

        select,
        input[type="file"] {

            width: 100%;

            background: #171717;
            color: var(--text);

            padding: 13px;

            border: 1px solid var(--border);
            border-radius: 12px;

            font: inherit;

        }

        #photo-preview {

            display: block;

            width: 100%;
            max-width: 650px;
            max-height: 280px;

            object-fit: contain;

            background: #171717;

            border-radius: 14px;

            margin: 16px 0;

        }

        [hidden] {
            display: none !important;
        }

        progress {

            width: 100%;
            height: 14px;

            accent-color: var(--yellow);

        }

        .progress-row {

            display: flex;
            justify-content: space-between;

            gap: 12px;
            margin: 20px 0 8px;

        }

        .table-scroll {
            overflow-x: auto;
        }

        table {

            width: 100%;
            border-collapse: collapse;
            white-space: nowrap;

        }

        th,
        td {

            padding: 14px 10px;

            text-align: left;

            border-bottom:
                1px solid var(--border);

        }

        th {

            color: var(--muted);
            font-size: 12px;

        }

        pre {

            white-space: pre-wrap;
            overflow-wrap: anywhere;

            padding: 18px;

            background: #171717;

            border: 1px solid var(--border);
            border-radius: 12px;

            font-size: 12px;

            max-height: 550px;
            overflow-y: auto;

        }

        @media (max-width: 800px) {

            .grid {

                grid-template-columns:
                    repeat(2, minmax(0, 1fr));

            }

        }

        @media (max-width: 480px) {

            main {
                padding: 24px 14px;
            }

            .card {
                padding: 16px;
            }

            .metric-value {
                font-size: 25px;
            }

        }

    </style>

</head>

<body>

<main>

    <div class="brand">
        FTMK WAYFINDER
    </div>

    <h1>Recognition Validation</h1>

    <p>
        Validate room-sign recognition,
        location matching and OCR accuracy.
    </p>

    <!-- ==================================
         LIVE STATISTICS
         ================================== -->

    <div class="grid">

        <div class="card">

            <span class="metric-label">
                Total Facilities
            </span>

            <strong class="metric-value">
                <?= count($testFacilities) ?>
            </strong>

        </div>

        <div class="card">

            <span class="metric-label">
                Passed
            </span>

            <strong
                id="passed"
                class="metric-value success"
            >
                0
            </strong>

        </div>

        <div class="card">

            <span class="metric-label">
                Needs Confirmation
            </span>

            <strong
                id="review"
                class="metric-value warning"
            >
                0
            </strong>

        </div>

        <div class="card">

            <span class="metric-label">
                Failed
            </span>

            <strong
                id="failed"
                class="metric-value danger"
            >
                0
            </strong>

        </div>

    </div>


    <!-- ==================================
         AUTOMATED TESTS
         ================================== -->

    <section class="card panel">

        <h2>Automated Recognition Tests</h2>

        <p>
            Test exact names, formatting differences,
            negative cases and generated room signs.
        </p>

        <div class="toolbar">

            <button
                id="run-text"
                type="button"
                disabled
            >
                Run Text Tests
            </button>

            <button
                id="run-synthetic"
                type="button"
                disabled
            >
                Run Simulated OCR
            </button>

            <button
                id="stop-test"
                type="button"
                class="secondary"
                disabled
            >
                Stop Test
            </button>

        </div>

        <div class="progress-row">

            <span id="status">
                Loading navigation data...
            </span>

            <strong id="progress-label">
                0 / 0
            </strong>

        </div>

        <progress
            id="progress"
            value="0"
            max="1"
        ></progress>

        <p id="current-test"></p>

    </section>


    <!-- ==================================
         REAL PHOTO VALIDATION
         ================================== -->

    <section class="card panel">

        <h2>Real Image Recognition</h2>

        <p>
            Select the actual facility and upload
            a photograph of its room sign.
        </p>

        <label for="expected-location">
            Expected Location
        </label>

        <select id="expected-location">

            <option value="">
                Choose actual facility
            </option>

        </select>

        <label for="photo-input">
            Upload Room Sign
        </label>

        <input
            type="file"
            id="photo-input"
            accept="image/*"
        >

        <img
            id="photo-preview"
            alt="Selected room sign"
            hidden
        >

        <button
            id="run-photo"
            type="button"
            disabled
        >
            Test Image Recognition
        </button>

    </section>


    <!-- ==================================
         RESULT SUMMARY
         ================================== -->

    <section class="card panel">

        <h2>Recognition Results</h2>

        <div class="table-scroll">

            <table>

                <thead>

                    <tr>

                        <th>Test Type</th>
                        <th>Tested</th>
                        <th>Passed</th>
                        <th>Review</th>
                        <th>Failed</th>

                    </tr>

                </thead>

                <tbody id="results"></tbody>

            </table>

        </div>

    </section>


    <!-- ==================================
         VALIDATION REPORT
         ================================== -->

    <section class="card panel">

        <h2>Validation Report</h2>

        <div class="toolbar">

            <button
                type="button"
                id="export-report"
                class="secondary"
                disabled
            >
                Export Report
            </button>

            <button
                type="button"
                id="clear-report"
                class="secondary"
                disabled
            >
                Clear Results
            </button>

        </div>

        <pre id="report">Waiting for tests...</pre>

    </section>

</main>


<script
    type="application/json"
    id="facility-data"
>
<?= json_encode(
    $testFacilities,
    JSON_HEX_TAG
    | JSON_HEX_AMP
    | JSON_HEX_APOS
    | JSON_HEX_QUOT
    | JSON_INVALID_UTF8_SUBSTITUTE
) ?>
</script>

<script src="https://cdn.jsdelivr.net/npm/tesseract.js@6/dist/tesseract.min.js"></script>

<script src="navigation-update/js/routing.js?v=<?= $routingVersion ?>"></script>


<script>

(() => {

    "use strict";

    // ======================================
    // USE ACTUAL MAP RECOGNITION FUNCTIONS
    // ======================================

    <?= $normalizeFunction ?>

    <?= $matchingFunction ?>


    // ======================================
    // INITIALIZATION
    // ======================================

    const get = id =>
        document.getElementById(id);

    const facilities = JSON.parse(
        get("facility-data").textContent
    );

    let graph = null;

    let nodes = new Map();

    let records = [];

    let busy = false;

    let stopped = false;

    let previewURL = null;

    const testLabels = {

        text: "Text Matching",

        synthetic: "Simulated OCR",

        photo: "Real Image OCR"

    };

    const delay = () =>
        new Promise(resolve =>
            setTimeout(resolve, 0)
        );


    // ======================================
    // LOAD COMBINED GRAPH
    // ======================================

    async function initialize() {

        try {

            if (
                typeof combineFloorGraphs
                    !== "function"
            ) {

                throw new Error(
                    "Routing engine unavailable."
                );

            }

            const floorGraphs =
                await Promise.all(

                    [1, 2, 3, 4].map(
                        async floor => {

                            const response = await fetch(

                                `navigation-update/data/floor-${floor}-navigation.json`,

                                {
                                    cache: "no-store"
                                }

                            );

                            if (!response.ok) {

                                throw new Error(
                                    `Unable to load Level ${floor}.`
                                );

                            }

                            const data =
                                await response.json();

                            if (

                                data.floor !== floor

                                || !Array.isArray(data.nodes)

                                || !Array.isArray(data.edges)

                            ) {

                                throw new Error(
                                    `Invalid graph for Level ${floor}.`
                                );

                            }

                            return data;

                        }
                    )

                );

            graph = combineFloorGraphs(
                floorGraphs
            );

            nodes = new Map(

                graph.nodes.map(
                    node => [
                        node.id,
                        node
                    ]
                )

            );

            for (const facility of facilities) {

                const node = nodes.get(
                    facility.nodeId
                );

                if (

                    !facility.mapped

                    || !node

                    || node.type !== "door"

                    || Number(node.floor)
                        !== facility.floor

                ) {

                    throw new Error(
                        `Invalid facility mapping: ${facility.name}`
                    );

                }

                const option = new Option(

                    `${facility.name} — Level ${facility.floor}`,

                    String(facility.id)

                );

                get("expected-location")
                    .add(option);

            }

            get("status").textContent =
                "Ready to begin.";

            updateControls();

        } catch (error) {

            graph = null;

            get("status").textContent =
                error.message;

            get("status").className = "danger";

        }

        renderResults();

    }


    // ======================================
    // UPDATE BUTTON STATES
    // ======================================

    function updateControls() {

        get("run-text").disabled =
            busy || !graph;

        get("run-synthetic").disabled =
            busy || !graph;

        get("run-photo").disabled =

            busy

            || !graph

            || !get("expected-location").value

            || !get("photo-input").files.length;

        get("stop-test").disabled =
            !busy;

        get("photo-input").disabled =
            busy;

        get("expected-location").disabled =
            busy;

        get("export-report").disabled =
            busy || !records.length;

        get("clear-report").disabled =
            busy || !records.length;

    }


    // ======================================
    // CLASSIFY RECOGNITION RESULT
    // ======================================

    function evaluateRecognition(

        source,

        expected,

        recognizedText,

        confidence = null,

        caseName = ""

    ) {

        const matches =
            findMatchingNodes(
                recognizedText,
                graph
            );

        const expectedId =
            expected?.nodeId ?? null;

        const matchingIds =
            matches.map(node => node.id);

        let status;

        let reason;

        // Negative test: no location expected.

        if (expectedId === null) {

            status = matches.length === 0

                ? "passed"

                : "failed";

            reason = matches.length === 0

                ? "Unrelated text correctly rejected."

                : "False positive: unrelated text matched a location.";

        } else if (

            matches.length === 1

            && matchingIds.includes(expectedId)

        ) {

            status = "passed";

            reason =
                "Correct location uniquely identified.";

        } else if (

            matches.length > 1

            && matchingIds.includes(expectedId)

        ) {

            status = "review";

            reason =
                "Correct location included, but user confirmation is required.";

        } else if (!matches.length) {

            status = "failed";

            reason =
                "No matching location found.";

        } else {

            status = "failed";

            reason =
                "Incorrect location candidates returned.";

        }

        const record = {

            source,

            caseName,

            expected:
                expected?.name
                || "No location expected",

            expectedNodeId:
                expectedId,

            expectedFloor:
                expected?.floor ?? null,

            recognizedText,

            confidence:
                Number.isFinite(confidence)
                    ? confidence
                    : null,

            matches:
                matches.map(node => ({

                    id: node.id,

                    label: node.label,

                    floor: node.floor

                })),

            status,

            reason

        };

        records.push(record);

        return record;

    }


    // ======================================
    // UPDATE PROGRESS
    // ======================================

    function updateProgress(
        completed,
        total,
        message = ""
    ) {

        const progress =
            get("progress");

        progress.max =
            Math.max(1, total);

        progress.value =
            completed;

        get("progress-label").textContent =

            `${completed} / ${total}`;

        get("current-test").textContent =
            message;

    }


    // ======================================
    // TEST OPERATION WRAPPER
    // ======================================

    async function runOperation(
        title,
        operation
    ) {

        if (busy || !graph) return;

        busy = true;

        stopped = false;

        get("status").className = "";

        get("status").textContent =
            title;

        updateControls();

        try {

            const completed =
                await operation();

            if (stopped || completed === false) {

                get("status").textContent =
                    "Test stopped. Partial results retained.";

                get("status").className =
                    "warning";

            } else {

                get("status").textContent =
                    "Test completed.";

                get("status").className =
                    "success";

            }

        } catch (error) {

            console.error(error);

            get("status").textContent =
                `Test error: ${error.message}`;

            get("status").className =
                "danger";

        } finally {

            busy = false;

            renderResults();

            updateControls();

        }

    }


    // ======================================
    // AUTOMATED TEXT MATCHING
    // ======================================

    async function runTextTests() {

        records = records.filter(
            record => record.source !== "text"
        );

        const cases = [];

        for (const facility of facilities) {

            const label =
                nodes.get(facility.nodeId).label;

            // Exact sign label.

            cases.push({

                expected: facility,

                text: label,

                name: "Exact label"

            });

            // Ignore uppercase/lowercase and
            // extra whitespace.

            cases.push({

                expected: facility,

                text:

                    "   "

                    + label
                        .toUpperCase()
                        .replace(/\s+/g, "   ")

                    + "   ",

                name: "Case and spacing variation"

            });

            // OCR sometimes removes spacing.

            cases.push({

                expected: facility,

                text: label.replace(/\s+/g, ""),

                name: "Compact label"

            });

            // Extra words from a room sign.

            cases.push({

                expected: facility,

                text: `FTMK\n${label}\nUTeM`,

                name: "Additional sign text"

            });

        }

        // Negative control: empty OCR result.

        cases.push({

            expected: null,

            text: "",

            name: "Empty recognition"

        });

        // Negative control: unrelated text.

        cases.push({

            expected: null,

            text: "ZXQTESTNOTLOCATION987654",

            name: "Unrelated text"

        });

        updateProgress(
            0,
            cases.length
        );

        for (let i = 0; i < cases.length; i++) {

            if (stopped) return false;

            const test = cases[i];

            evaluateRecognition(

                "text",

                test.expected,

                test.text,

                null,

                test.name

            );

            if (

                i % 10 === 0

                || i === cases.length - 1

            ) {

                updateProgress(

                    i + 1,

                    cases.length,

                    test.expected?.name
                        || test.name

                );

                renderResults(false);

                await delay();

            }

        }

        return true;

    }


    // ======================================
    // CREATE GENERATED ROOM SIGN
    // ======================================

    async function generateSignImage(
        label
    ) {

        const canvas =
            document.createElement("canvas");

        canvas.width = 1400;

        canvas.height = 300;

        const context =
            canvas.getContext("2d");

        if (!context) {

            throw new Error(
                "Canvas unavailable."
            );

        }

        // Controlled black-and-white
        // simulated room sign.

        context.fillStyle = "#FFFFFF";

        context.fillRect(
            0,
            0,
            canvas.width,
            canvas.height
        );

        context.fillStyle = "#000000";

        context.textAlign = "center";

        context.textBaseline = "middle";

        let fontSize = 76;

        do {

            context.font =
                `bold ${fontSize}px Arial`;

            if (
                context.measureText(label).width
                <= 1260
            ) {

                break;

            }

            fontSize--;

        } while (fontSize > 24);

        context.fillText(

            label,

            canvas.width / 2,

            canvas.height / 2,

            1260

        );

        const blob = await new Promise(
            resolve =>
                canvas.toBlob(
                    resolve,
                    "image/png"
                )
        );

        if (!blob) {

            throw new Error(
                "Unable to generate simulated image."
            );

        }

        return new File(

            [blob],

            "simulated-room-sign.png",

            {
                type: "image/png"
            }

        );

    }


    // ======================================
    // INITIALIZE OCR WORKER
    // ======================================

    async function createOCRWorker() {

        if (
            typeof Tesseract === "undefined"
        ) {

            throw new Error(
                "Tesseract.js could not be loaded."
            );

        }

        return Tesseract.createWorker(

            "eng",

            1,

            {

                logger: message => {

                    if (
                        message.status
                        === "recognizing text"
                    ) {

                        get("status").textContent =

                            "Recognizing image... "

                            + Math.round(
                                message.progress * 100
                            )

                            + "%";

                    }

                }

            }

        );

    }


    // ======================================
    // SIMULATED OCR TEST
    // ======================================

    async function runSyntheticTests() {

        records = records.filter(

            record =>
                record.source !== "synthetic"

        );

        const total =
            facilities.length;

        updateProgress(
            0,
            total,
            "Preparing OCR worker..."
        );

        let worker = null;

        try {

            // Reuse one worker instead of
            // loading OCR resources 70 times.

            worker =
                await createOCRWorker();

            let completed = 0;

            for (const facility of facilities) {

                if (stopped) return false;

                const node =
                    nodes.get(
                        facility.nodeId
                    );

                get("current-test").textContent =

                    `Testing ${facility.name}`

                    + ` — Level ${facility.floor}`;

                const image =
                    await generateSignImage(
                        node.label
                    );

                const result =
                    await worker.recognize(image);

                evaluateRecognition(

                    "synthetic",

                    facility,

                    result.data.text || "",

                    result.data.confidence,

                    "Generated room sign"

                );

                completed++;

                updateProgress(

                    completed,

                    total,

                    facility.name

                );

                renderResults(false);

                await delay();

            }

            return true;

        } finally {

            if (worker) {

                await worker.terminate();

            }

        }

    }


    // ======================================
    // REAL IMAGE OCR
    // ======================================

    async function runPhotoTest() {

        const file =
            get("photo-input").files[0];

        const facility =
            facilities.find(

                item =>

                    String(item.id)

                    === get("expected-location").value

            );

        if (!file || !facility) {

            throw new Error(
                "Select an expected location and image."
            );

        }

        if (
            file.size > 15 * 1024 * 1024
        ) {

            throw new Error(
                "Please select an image below 15 MB."
            );

        }

        updateProgress(

            0,

            1,

            `Testing ${facility.name}`

        );

        let worker = null;

        try {

            worker =
                await createOCRWorker();

            const result =
                await worker.recognize(file);

            evaluateRecognition(

                "photo",

                facility,

                result.data.text || "",

                result.data.confidence,

                "Actual uploaded room sign"

            );

            updateProgress(

                1,

                1,

                `Completed: ${facility.name}`

            );

            return true;

        } finally {

            if (worker) {

                await worker.terminate();

            }

        }

    }


    // ======================================
    // BUILD TEST SUMMARY
    // ======================================

    function buildSummary() {

        const summary = {};

        for (const type of Object.keys(testLabels)) {

            const group =
                records.filter(
                    record =>
                        record.source === type
                );

            summary[type] = {

                tested: group.length,

                passed: group.filter(
                    item =>
                        item.status === "passed"
                ).length,

                review: group.filter(
                    item =>
                        item.status === "review"
                ).length,

                failed: group.filter(
                    item =>
                        item.status === "failed"
                ).length

            };

        }

        return summary;

    }


    // ======================================
    // RENDER TEST RESULTS
    // ======================================

    function renderResults(
        includeReport = true
    ) {

        const summary =
            buildSummary();

        const tbody = get("results");

        tbody.replaceChildren();

        let passed = 0;

        let review = 0;

        let failed = 0;

        for (

            const [type, data]

            of Object.entries(summary)

        ) {

            passed += data.passed;

            review += data.review;

            failed += data.failed;

            const row =
                document.createElement("tr");

            const cells = [

                testLabels[type],

                data.tested,

                data.passed,

                data.review,

                data.failed

            ];

            cells.forEach(
                (value, index) => {

                    const cell =
                        document.createElement("td");

                    cell.textContent = value;

                    if (index === 2) {

                        cell.className =
                            "success";

                    }

                    if (index === 3) {

                        cell.className =
                            "warning";

                    }

                    if (index === 4) {

                        cell.className =
                            "danger";

                    }

                    row.appendChild(cell);

                }
            );

            tbody.appendChild(row);

        }

        get("passed").textContent =
            passed;

        get("review").textContent =
            review;

        get("failed").textContent =
            failed;

        if (!includeReport) return;

        let output =

            "====================================\n"

            + "FTMK WAYFINDER - OCR VALIDATION\n"

            + "====================================\n\n"

            + `Facilities: ${facilities.length}\n`

            + `Total tests: ${records.length}\n`

            + `Passed: ${passed}\n`

            + `Needs confirmation: ${review}\n`

            + `Failed: ${failed}\n\n`;

        for (

            const [type, data]

            of Object.entries(summary)

        ) {

            output +=

                `${testLabels[type].toUpperCase()}\n`

                + `Tested: ${data.tested}\n`

                + `Passed: ${data.passed}\n`

                + `Review: ${data.review}\n`

                + `Failed: ${data.failed}\n\n`;

        }

        const diagnostics = records.filter(

            record =>

                record.status !== "passed"

                || record.source === "photo"

        );

        output +=
            "====================================\n";

        output +=
            "DIAGNOSTIC RESULTS\n";

        output +=
            "====================================\n\n";

        if (!diagnostics.length) {

            output +=
                "No diagnostic issues recorded.\n";

        }

        diagnostics
            .slice(0, 40)
            .forEach(record => {

                output +=

                    `[${record.status.toUpperCase()}]\n`

                    + `Test: ${testLabels[record.source]}\n`

                    + `Case: ${record.caseName}\n`

                    + `Expected: ${record.expected}\n`

                    + `Recognized: ${record.recognizedText || "(empty)"}\n`

                    + `Confidence: ${record.confidence ?? "N/A"}\n`

                    + `Reason: ${record.reason}\n`;

                if (record.matches.length) {

                    output += "Candidates:\n";

                    record.matches.forEach(node => {

                        output +=

                            ` - ${node.label}`

                            + ` (Level ${node.floor})\n`;

                    });

                }

                output += "\n";

            });

        if (diagnostics.length > 40) {

            output +=

                "Additional results are available in the exported report.\n";

        }

        get("report").textContent =
            output;

    }


    // ======================================
    // IMAGE PREVIEW
    // ======================================

    get("photo-input").addEventListener(

        "change",

        () => {

            const file =
                get("photo-input").files[0];

            const preview =
                get("photo-preview");

            if (previewURL) {

                URL.revokeObjectURL(
                    previewURL
                );

                previewURL = null;

            }

            preview.hidden = true;

            preview.removeAttribute("src");

            if (file) {

                previewURL =
                    URL.createObjectURL(file);

                preview.src = previewURL;

                preview.hidden = false;

            }

            updateControls();

        }

    );

    get("expected-location")
        .addEventListener(
            "change",
            updateControls
        );


    // ======================================
    // TEST BUTTONS
    // ======================================

    get("run-text").addEventListener(

        "click",

        () => runOperation(

            "Running text validation...",

            runTextTests

        )

    );

    get("run-synthetic").addEventListener(

        "click",

        () => runOperation(

            "Preparing simulated OCR...",

            runSyntheticTests

        )

    );

    get("run-photo").addEventListener(

        "click",

        () => runOperation(

            "Recognizing uploaded image...",

            runPhotoTest

        )

    );

    get("stop-test").addEventListener(

        "click",

        () => {

            stopped = true;

            get("status").textContent =
                "Stopping after current test...";

        }

    );


    // ======================================
    // CLEAR TEST RESULTS
    // ======================================

    get("clear-report").addEventListener(

        "click",

        () => {

            records = [];

            updateProgress(
                0,
                1,
                ""
            );

            get("status").textContent =
                "Ready to begin.";

            get("status").className = "";

            renderResults();

            updateControls();

        }

    );


    // ======================================
    // EXPORT JSON REPORT
    // ======================================

    get("export-report").addEventListener(

        "click",

        () => {

            const report = {

                generatedAt:
                    new Date().toISOString(),

                totalFacilities:
                    facilities.length,

                summary:
                    buildSummary(),

                results:
                    records

            };

            const blob = new Blob(

                [

                    JSON.stringify(
                        report,
                        null,
                        2
                    )

                ],

                {
                    type: "application/json"
                }

            );

            const url =
                URL.createObjectURL(blob);

            const link =
                document.createElement("a");

            link.href = url;

            link.download =
                "wayfinder-recognition-report.json";

            document.body.appendChild(link);

            link.click();

            link.remove();

            setTimeout(

                () => URL.revokeObjectURL(url),

                1000

            );

        }

    );


    // ======================================
    // START DIAGNOSTIC PAGE
    // ======================================

    initialize();

})();

</script>

</body>

</html>