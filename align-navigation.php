<?php

// ==========================================
// FTMK WAYFINDER
// Centralized Navigation Integration
// ==========================================

if (PHP_SAPI !== 'cli') {

    http_response_code(404);

    exit;

}

$mapFile = __DIR__ . '/pages/map.php';

$helperFile = __DIR__
    . '/includes/facility-navigation.php';


// ==========================================
// PHP SYNTAX CHECK
// ==========================================

function wfLintPhp(string $path): void
{

    $output = [];

    $status = 1;

    exec(

        escapeshellarg(PHP_BINARY)

        . ' -l '

        . escapeshellarg($path)

        . ' 2>&1',

        $output,

        $status

    );

    if ($status !== 0) {

        throw new RuntimeException(

            implode(
                PHP_EOL,
                $output
            )

        );

    }

}


// ==========================================
// NAVIGATION DATABASE AUDIT
// ==========================================

function wfAuditNavigation(): void
{

    require_once __DIR__
        . '/config/database.php';

    require_once __DIR__
        . '/includes/facility-navigation.php';

    $statement = $pdo->query(

        'SELECT
            f.facility_id,
            f.facility_name,
            f.facility_name_ms,
            f.facility_type,
            f.block_code,
            f.map_room_number,
            fl.floor_no

         FROM facilities f

         INNER JOIN floors fl
            ON fl.floor_id = f.floor_id

         ORDER BY
            fl.floor_no ASC,
            f.facility_name ASC'

    );

    $facilities = $statement->fetchAll(
        PDO::FETCH_ASSOC
    );

    $total = count($facilities);

    $mapped = 0;

    $unmapped = 0;

    $usedNodes = [];

    echo PHP_EOL;

    echo '===================================='
        . PHP_EOL;

    echo 'FTMK WAYFINDER - NAVIGATION AUDIT'
        . PHP_EOL;

    echo '===================================='
        . PHP_EOL;

    foreach ($facilities as $facility) {

        $result =
            fcnflsResolveFacilityNavigation(
                $facility
            );

        if ($result['available']) {

            $mapped++;

            $usedNodes[
                $result['node_id']
            ][] = $facility;

            continue;

        }

        $unmapped++;

        echo PHP_EOL;

        echo '[UNMAPPED]' . PHP_EOL;

        echo 'Facility ID: '

            . $facility['facility_id']

            . PHP_EOL;

        echo 'Name: '

            . $facility['facility_name']

            . PHP_EOL;

        echo 'Level: '

            . $facility['floor_no']

            . PHP_EOL;

        echo 'Block: '

            . ($facility['block_code'] ?? '-')

            . PHP_EOL;

        echo 'Reason: '

            . $result['status']

            . PHP_EOL;

    }

    // ======================================
    // CHECK SHARED NODE ASSIGNMENTS
    // ======================================

    $sharedNodes = 0;

    foreach ($usedNodes as $nodeId => $rows) {

        if (count($rows) < 2) {

            continue;

        }

        $sharedNodes++;

        echo PHP_EOL;

        echo '[SHARED NODE] '

            . $nodeId

            . PHP_EOL;

        foreach ($rows as $row) {

            echo ' - ID '

                . $row['facility_id']

                . ': '

                . $row['facility_name']

                . PHP_EOL;

        }

    }

    // ======================================
    // FINAL AUDIT SUMMARY
    // ======================================

    $percentage = $total > 0

        ? round(
            ($mapped / $total) * 100,
            2
        )

        : 0;

    echo PHP_EOL;

    echo '===================================='
        . PHP_EOL;

    echo 'NAVIGATION MAPPING SUMMARY'
        . PHP_EOL;

    echo '===================================='
        . PHP_EOL;

    echo 'Total facilities: '

        . $total

        . PHP_EOL;

    echo 'Mapped facilities: '

        . $mapped

        . PHP_EOL;

    echo 'Unmapped facilities: '

        . $unmapped

        . PHP_EOL;

    echo 'Shared node assignments: '

        . $sharedNodes

        . PHP_EOL;

    echo 'Mapping coverage: '

        . $percentage

        . '%'

        . PHP_EOL;

    echo '===================================='
        . PHP_EOL;

    if (

        $total > 0

        && $unmapped === 0

        && $sharedNodes === 0

    ) {

        echo 'All facilities have unique mapping.'
            . PHP_EOL;

    } else {

        echo 'Review the results above.'
            . PHP_EOL;

    }

    echo PHP_EOL;

}


// ==========================================
// START INTEGRATION
// ==========================================

try {

    if (!is_file($helperFile)) {

        throw new RuntimeException(

            'facility-navigation.php not found.'

        );

    }

    wfLintPhp($helperFile);

    // Audit-only mode.

    if (

        in_array(
            '--audit',
            $argv,
            true
        )

    ) {

        wfAuditNavigation();

        exit;

    }

    if (!is_file($mapFile)) {

        throw new RuntimeException(

            'pages/map.php not found.'

        );

    }

    $map = file_get_contents($mapFile);

    if ($map === false) {

        throw new RuntimeException(

            'Unable to read pages/map.php.'

        );

    }

    $map = str_replace(

        "\r\n",

        "\n",

        $map

    );

    // ======================================
    // PREVENT DUPLICATE INTEGRATION
    // ======================================

    if (

        str_contains(
            $map,
            'fcnflsNavigationRows('
        )

        && str_contains(
            $map,
            'row.route_node_id'
        )

    ) {

        echo 'Navigation is already aligned.'
            . PHP_EOL;

        echo 'Run with --audit to validate mapping.'
            . PHP_EOL;

        exit;

    }

    // ======================================
    // LOAD CENTRAL NAVIGATION RESOLVER
    // ======================================

    $appRequire =

        "require_once __DIR__ . '/../config/app.php';";

    $navigationRequire =

        "require_once __DIR__ . '/../includes/facility-navigation.php';";

    if (

        !str_contains(
            $map,
            $navigationRequire
        )

    ) {

        if (

            substr_count(
                $map,
                $appRequire
            ) !== 1

        ) {

            throw new RuntimeException(

                'Unable to locate application configuration.'

            );

        }

        $map = str_replace(

            $appRequire,

            $appRequire

                . "\n"

                . $navigationRequire,

            $map

        );

    }

    // ======================================
    // UPDATE DATABASE SEARCH RESPONSE
    // ======================================

    // The database API will now return:
    //
    // route_available
    // route_node_id
    // route_status

    $apiPattern = <<<'REGEX'
~('rows'\s*=>\s*)\$statement->fetchAll\(\s*PDO::FETCH_ASSOC\s*\)~
REGEX;

    $apiCount = 0;

    $map = preg_replace_callback(

        $apiPattern,

        static function (
            array $match
        ): string {

            return $match[1]

                . "fcnflsNavigationRows(\n"

                . "                    \$statement->fetchAll(PDO::FETCH_ASSOC)\n"

                . "                )";

        },

        $map,

        -1,

        $apiCount

    );

    if (

        $map === null

        || $apiCount !== 1

    ) {

        throw new RuntimeException(

            'Navigation search response not found. Original map has not been changed.'

        );

    }

    // ======================================
    // REPLACE CLIENT-SIDE NODE RESOLUTION
    // ======================================

    // Use the server's verified routing node.
    // Do not perform a second name match.

    $newResolver = <<<'JS'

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

JS;

    $jsPattern = <<<'REGEX'
~function\s+facilityRouteNode\s*\(\s*row\s*\)\s*\{[\s\S]*?(?=function\s+facilityDescription\s*\(\s*row\s*\))~
REGEX;

    $jsCount = 0;

    $map = preg_replace_callback(

        $jsPattern,

        static function () use (
            $newResolver
        ): string {

            return $newResolver . "\n";

        },

        $map,

        -1,

        $jsCount

    );

    if (

        $map === null

        || $jsCount !== 1

    ) {

        throw new RuntimeException(

            'Original JavaScript resolver not found. Original map has not been changed.'

        );

    }

    // ======================================
    // PREPARE TEMPORARY MAP
    // ======================================

    $tempFile = tempnam(

        sys_get_temp_dir(),

        'wayfinder-align-map-'

    );

    if ($tempFile === false) {

        throw new RuntimeException(

            'Unable to create temporary file.'

        );

    }

    if (

        file_put_contents(
            $tempFile,
            $map,
            LOCK_EX
        ) !== strlen($map)

    ) {

        unlink($tempFile);

        throw new RuntimeException(

            'Unable to prepare updated map.'

        );

    }

    // ======================================
    // VALIDATE UPDATED PHP
    // ======================================

    try {

        wfLintPhp($tempFile);

    } catch (Throwable $exception) {

        unlink($tempFile);

        throw $exception;

    }

    // ======================================
    // BACKUP EXISTING MAP
    // ======================================

    $backupFile = tempnam(

        sys_get_temp_dir(),

        'wayfinder-map-backup-'

    );

    if (

        $backupFile === false

        || !copy($mapFile, $backupFile)

    ) {

        unlink($tempFile);

        throw new RuntimeException(

            'Unable to back up existing map.'

        );

    }

    // ======================================
    // INSTALL UPDATED MAP
    // ======================================

    if (

        file_put_contents(

            $mapFile,

            $map,

            LOCK_EX

        ) !== strlen($map)

    ) {

        $restored = copy(

            $backupFile,

            $mapFile

        );

        unlink($tempFile);

        throw new RuntimeException(

            $restored

                ? 'Installation failed. Original map restored.'

                : 'Installation failed. Restore from '
                    . $backupFile

        );

    }

    unlink($tempFile);

    // ======================================
    // SUCCESS
    // ======================================

    echo PHP_EOL;

    echo '===================================='
        . PHP_EOL;

    echo 'FTMK WAYFINDER'
        . PHP_EOL;

    echo 'NAVIGATION ALIGNMENT SUCCESSFUL'
        . PHP_EOL;

    echo '===================================='
        . PHP_EOL;

    echo 'Updated: pages/map.php'
        . PHP_EOL;

    echo 'Resolver: includes/facility-navigation.php'
        . PHP_EOL;

    echo 'Backup: ' . $backupFile
        . PHP_EOL;

    echo 'Existing routing engine preserved.'
        . PHP_EOL;

    echo 'Existing 3D map preserved.'
        . PHP_EOL;

    echo 'Database search aligned.'
        . PHP_EOL;

    echo '===================================='
        . PHP_EOL;

    echo PHP_EOL;

} catch (Throwable $exception) {

    fwrite(

        STDERR,

        PHP_EOL

        . 'Navigation alignment failed: '

        . $exception->getMessage()

        . PHP_EOL

    );

    exit(1);

}