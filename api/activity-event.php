<?php

// ==========================================
// FTMK WAYFINDER
// Live Activity Analytics API
// ==========================================

require_once __DIR__ . '/../config/app.php';

require_once __DIR__ . '/../config/database.php';

require_once __DIR__
    . '/../includes/facility-navigation.php';

header('Cache-Control: no-store');

header(
    'Content-Type: application/json; charset=utf-8'
);


// ==========================================
// RESPONSE HELPER
// ==========================================

function wfActivityResponse(
    int $status,
    ?array $data = null
): void {

    http_response_code($status);

    if ($data !== null) {

        echo json_encode(
            $data,
            JSON_INVALID_UTF8_SUBSTITUTE
        );

    }

    exit;
}


// ==========================================
// IDENTIFY AUTHENTICATED USER
// ==========================================

function wfActivityActor(PDO $pdo): array
{

    // Guest visitor.

    if (!isset($_SESSION['auth'])) {

        return [

            'enabled' => true,

            'student_id' => null

        ];

    }

    // Use existing authentication service.

    require_once __DIR__
        . '/../services/AuthService.php';

    $service = new AuthService($pdo);

    $user = $service->currentUser();

    // Ignore invalid sessions and
    // administrator activity.

    if (

        !$user

        || ($user['role'] ?? '') !== 'student'

    ) {

        return [

            'enabled' => false,

            'student_id' => null

        ];

    }

    $statement = $pdo->prepare(
        'SELECT student_id
         FROM students
         WHERE user_id = ?
         LIMIT 1'
    );

    $statement->execute([

        $user['user_id']

    ]);

    $studentId =
        $statement->fetchColumn();

    return [

        'enabled' => $studentId !== false,

        'student_id' => $studentId !== false

            ? (int) $studentId

            : null

    ];

}


// ==========================================
// RESOLVE DESTINATION NODE TO FACILITY
// ==========================================

function wfActivityDestination(
    PDO $pdo,
    string $nodeId
): ?int {

    if (!preg_match(

        '/^F([1-4])_(n[0-9]+)$/D',

        $nodeId,

        $matches

    )) {

        throw new InvalidArgumentException(
            'Invalid routing node.'
        );

    }

    $floor = (int) $matches[1];

    $localNodeId = $matches[2];

    $graph =
        fcnflsLoadNavigationGraph($floor);

    if (!$graph) {

        throw new InvalidArgumentException(
            'Navigation graph unavailable.'
        );

    }

    $matchingNodes = array_filter(

        $graph['nodes'],

        static function (
            array $node
        ) use ($localNodeId): bool {

            return

                ($node['id'] ?? null)
                    === $localNodeId

                && ($node['type'] ?? '')
                    === 'door';

        }

    );

    if (count($matchingNodes) !== 1) {

        throw new InvalidArgumentException(
            'Unknown destination node.'
        );

    }

    $statement = $pdo->prepare(
        'SELECT
            f.facility_id,
            f.facility_name,
            f.facility_name_ms,
            fl.floor_no

         FROM facilities f

         INNER JOIN floors fl
            ON fl.floor_id = f.floor_id

         WHERE fl.floor_no = ?'
    );

    $statement->execute([$floor]);

    $matchedFacilities = [];

    foreach ($statement->fetchAll() as $row) {

        if (

            fcnflsFacilityRouteId($row)
                === $nodeId

        ) {

            $matchedFacilities[] =
                (int) $row['facility_id'];

        }

    }

    return count($matchedFacilities) === 1

        ? $matchedFacilities[0]

        : null;

}


// ==========================================
// REQUEST VALIDATION
// ==========================================

try {

    $method =
        $_SERVER['REQUEST_METHOD'] ?? 'GET';

    $fetchSite =
        $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '';

    if (

        $fetchSite !== ''

        && !in_array(

            $fetchSite,

            ['same-origin', 'none'],

            true

        )

    ) {

        wfActivityResponse(403);

    }

    $actor =
        wfActivityActor($pdo);


    // ======================================
    // ISSUE COLLECTOR TOKEN
    // ======================================

    if (

        $method === 'GET'

        && ($_GET['token'] ?? '') === '1'

    ) {

        if (!$actor['enabled']) {

            wfActivityResponse(200, [

                'enabled' => false

            ]);

        }

        if (

            empty(
                $_SESSION['wf_analytics_csrf']
            )

        ) {

            $_SESSION['wf_analytics_csrf'] =
                bin2hex(random_bytes(32));

        }

        wfActivityResponse(200, [

            'enabled' => true,

            'token' =>
                $_SESSION['wf_analytics_csrf']

        ]);

    }

    if ($method !== 'POST') {

        header('Allow: GET, POST');

        wfActivityResponse(405);

    }

    // Ignore administrator activity.

    if (!$actor['enabled']) {

        wfActivityResponse(204);

    }


    // ======================================
    // CSRF VALIDATION
    // ======================================

    $sessionToken =
        $_SESSION['wf_analytics_csrf'] ?? '';

    $requestToken =
        $_SERVER['HTTP_X_WAYFINDER_CSRF'] ?? '';

    if (

        !is_string($sessionToken)

        || $sessionToken === ''

        || !hash_equals(
            $sessionToken,
            $requestToken
        )

    ) {

        wfActivityResponse(403);

    }


    // ======================================
    // RATE LIMIT
    // ======================================

    $now = time();

    $rate =
        $_SESSION['wf_analytics_rate']
        ?? [
            'started' => $now,
            'count' => 0
        ];

    if (

        $now - (int) $rate['started'] >= 60

    ) {

        $rate = [

            'started' => $now,

            'count' => 0

        ];

    }

    if ((int) $rate['count'] >= 120) {

        wfActivityResponse(429);

    }

    $rate['count']++;

    $_SESSION['wf_analytics_rate'] = $rate;

    session_write_close();


    // ======================================
    // JSON PAYLOAD VALIDATION
    // ======================================

    $contentType =
        $_SERVER['CONTENT_TYPE'] ?? '';

    if (!str_starts_with(

        strtolower($contentType),

        'application/json'

    )) {

        wfActivityResponse(415);

    }

    $raw = file_get_contents(
        'php://input',
        false,
        null,
        0,
        8193
    );

    if (

        $raw === false

        || strlen($raw) > 8192

    ) {

        wfActivityResponse(413);

    }

    $input = json_decode(
        $raw,
        true,
        32,
        JSON_THROW_ON_ERROR
    );

    if (!is_array($input)) {

        wfActivityResponse(400);

    }

    $eventKey =
        $input['event_key'] ?? '';

    $eventType =
        $input['event_type'] ?? '';

    $source =
        $input['source'] ?? '';

    if (

        !is_string($eventKey)

        || !preg_match(
            '/^[a-f0-9]{32}$/D',
            $eventKey
        )

        || !in_array(

            $eventType,

            [
                'search',
                'route',
                'recognition'
            ],

            true

        )

        || !in_array(

            $source,

            [
                'homepage',
                'facilities',
                'campus_map'
            ],

            true

        )

    ) {

        wfActivityResponse(422);

    }


    // ======================================
    // INITIALIZE EVENT VALUES
    // ======================================

    $facilityId = null;

    $searchType = null;

    $searchKeyword = null;

    $routePreference = null;

    $locationMethod = null;

    $outcome = null;


    // ======================================
    // SEARCH EVENT
    // ======================================

    if ($eventType === 'search') {

        $searchType =
            $input['search_type'] ?? '';

        if (!in_array(

            $searchType,

            [
                'keyword',
                'filter',
                'selection'
            ],

            true

        )) {

            wfActivityResponse(422);

        }

        $keyword =
            $input['search_keyword'] ?? '';

        if (!is_string($keyword)) {

            wfActivityResponse(422);

        }

        $keyword = mb_substr(

            trim($keyword),

            0,

            150

        );

        $searchKeyword =
            $keyword !== ''

                ? $keyword

                : null;

        if (isset($input['facility_id'])) {

            if (

                !is_int($input['facility_id'])

                || $input['facility_id'] < 1

            ) {

                wfActivityResponse(422);

            }

            $statement = $pdo->prepare(
                'SELECT facility_id
                 FROM facilities
                 WHERE facility_id = ?
                 LIMIT 1'
            );

            $statement->execute([

                $input['facility_id']

            ]);

            $found =
                $statement->fetchColumn();

            if ($found === false) {

                wfActivityResponse(422);

            }

            $facilityId = (int) $found;

        }

        if (

            $searchType === 'keyword'

            && $searchKeyword === null

        ) {

            wfActivityResponse(422);

        }

        if (

            $searchType === 'selection'

            && $facilityId === null

        ) {

            wfActivityResponse(422);

        }

    }


    // ======================================
    // ROUTING EVENT
    // ======================================

    if ($eventType === 'route') {

        if ($source !== 'campus_map') {

            wfActivityResponse(422);

        }

        $routePreference =
            $input['route_preference'] ?? '';

        $outcome =
            $input['outcome'] ?? '';

        $destination =
            $input['destination_node_id']
            ?? '';

        if (

            !in_array(

                $routePreference,

                [
                    'shortest',
                    'lift',
                    'stairs'
                ],

                true

            )

            || !in_array(

                $outcome,

                [
                    'generated',
                    'unavailable'
                ],

                true

            )

            || !is_string($destination)

        ) {

            wfActivityResponse(422);

        }

        $facilityId =
            wfActivityDestination(

                $pdo,

                $destination

            );

    }


    // ======================================
    // IMAGE RECOGNITION EVENT
    // ======================================

    if ($eventType === 'recognition') {

        if ($source !== 'campus_map') {

            wfActivityResponse(422);

        }

        $locationMethod =
            $input['location_method'] ?? '';

        $outcome =
            $input['outcome'] ?? '';

        if (

            !in_array(

                $locationMethod,

                [
                    'image_upload',
                    'camera'
                ],

                true

            )

            || !in_array(

                $outcome,

                [
                    'matched',
                    'ambiguous',
                    'not_found',
                    'error'
                ],

                true

            )

        ) {

            wfActivityResponse(422);

        }

    }


    // ======================================
    // SAVE ACTUAL ACTIVITY EVENT
    // ======================================

    $statement = $pdo->prepare(
        'INSERT INTO wayfinder_activity_events (

            event_key,
            student_id,
            facility_id,
            event_type,
            source,
            search_type,
            search_keyword,
            route_preference,
            location_method,
            outcome

        ) VALUES (

            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?

        )

        ON DUPLICATE KEY UPDATE
            event_key = VALUES(event_key)'
    );

    $statement->execute([

        $eventKey,

        $actor['student_id'],

        $facilityId,

        $eventType,

        $source,

        $searchType,

        $searchKeyword,

        $routePreference,

        $locationMethod,

        $outcome

    ]);

    wfActivityResponse(204);

} catch (

    InvalidArgumentException
    | JsonException $exception

) {

    wfActivityResponse(422, [

        'success' => false

    ]);

} catch (Throwable $exception) {

    error_log(

        'Wayfinder analytics collector: '

        . $exception->getMessage()

    );

    wfActivityResponse(500, [

        'success' => false

    ]);

}