<?php

// ==========================================
// FTMK WAYFINDER
// Centralized Facility Navigation Resolver
// ==========================================


// ==========================================
// NORMALIZE FACILITY NAMES
// ==========================================

function fcnflsNormalizeNavigationLabel(
    $value
): string {

    if (!is_string($value)) {
        return '';
    }

    $value = mb_strtolower(
        trim($value),
        'UTF-8'
    );

    return preg_replace(
        '/[^\p{L}\p{N}]+/u',
        '',
        $value
    ) ?? '';
}


// ==========================================
// LOAD FLOOR NAVIGATION GRAPH
// ==========================================

function fcnflsLoadNavigationGraph(
    int $floor
): ?array {

    // Cache graph within the current request.
    // Avoid repeatedly reading the same JSON files.

    static $cache = [];

    if ($floor < 1 || $floor > 4) {
        return null;
    }

    if (array_key_exists($floor, $cache)) {

        return $cache[$floor];

    }

    $path = __DIR__
        . '/../navigation-update/data/'
        . 'floor-'
        . $floor
        . '-navigation.json';

    if (!is_readable($path)) {

        $cache[$floor] = null;

        return null;

    }

    $content = @file_get_contents($path);

    if ($content === false) {

        $cache[$floor] = null;

        return null;

    }

    try {

        $graph = json_decode(
            $content,
            true,
            512,
            JSON_THROW_ON_ERROR
        );

    } catch (JsonException $exception) {

        error_log(
            'Wayfinder navigation JSON error, floor '
            . $floor
            . ': '
            . $exception->getMessage()
        );

        $cache[$floor] = null;

        return null;

    }

    if (

        !is_array($graph)

        || ($graph['floor'] ?? null) !== $floor

        || !is_array($graph['nodes'] ?? null)

        || !is_array($graph['edges'] ?? null)

    ) {

        $cache[$floor] = null;

        return null;

    }

    $cache[$floor] = $graph;

    return $graph;

}


// ==========================================
// VERIFIED FACILITY ALIASES
// ==========================================

function fcnflsFacilityNavigationAliases(): array
{

    return [

        // ==================================
        // LEVEL 1
        // ==================================

        1 => [

            // Software Engineering Lab 1
            14 => [
                'MAKMAL KEJURUTERAAN 1'
            ],

            // Software Engineering Lab 2
            15 => [
                'MAKMAL KEJURUTERAAN 2'
            ],

            // Software Engineering Lab 3
            16 => [
                'MAKMAL KEJURUTERAAN 3'
            ],

        ],

        // ==================================
        // LEVEL 4
        // ==================================

        4 => [

            // Main Meeting Room
            69 => [
                'Bilik Mensyuarat Utama'
            ],

        ],

    ];

}


// ==========================================
// NAVIGATION RESOLUTION RESULT
// ==========================================

function fcnflsNavigationResult(
    string $status,
    ?array $node = null,
    ?string $nodeId = null
): array {

    return [

        'status' => $status,

        'available' =>
            $status === 'mapped'
            && $node !== null
            && $nodeId !== null,

        'node' => $node,

        'node_id' => $nodeId

    ];

}


// ==========================================
// RESOLVE FACILITY TO ROUTING NODE
// ==========================================

function fcnflsResolveFacilityNavigation(
    array $facility
): array {

    $floor = (int) (
        $facility['floor_no'] ?? 0
    );

    $facilityId = (int) (
        $facility['facility_id'] ?? 0
    );

    // ======================================
    // VALIDATE FLOOR
    // ======================================

    if ($floor < 1 || $floor > 4) {

        return fcnflsNavigationResult(
            'invalid_floor'
        );

    }

    // ======================================
    // LOAD ROUTING GRAPH
    // ======================================

    $graph = fcnflsLoadNavigationGraph(
        $floor
    );

    if ($graph === null) {

        return fcnflsNavigationResult(
            'graph_unavailable'
        );

    }

    // ======================================
    // BUILD ACCEPTED FACILITY NAMES
    // ======================================

    $names = [

        $facility['facility_name'] ?? '',

        $facility['facility_name_ms'] ?? ''

    ];

    $aliases =
        fcnflsFacilityNavigationAliases();

    $facilityAliases =
        $aliases[$floor][$facilityId] ?? [];

    foreach ($facilityAliases as $alias) {

        $names[] = $alias;

    }

    $normalizedNames = [];

    foreach ($names as $name) {

        $normalized =
            fcnflsNormalizeNavigationLabel(
                $name
            );

        if ($normalized !== '') {

            $normalizedNames[] = $normalized;

        }

    }

    $normalizedNames = array_values(
        array_unique($normalizedNames)
    );

    if (!$normalizedNames) {

        return fcnflsNavigationResult(
            'missing_label'
        );

    }

    // ======================================
    // FIND MATCHING DOOR NODES
    // ======================================

    $matches = [];

    foreach ($graph['nodes'] as $node) {

        if (!is_array($node)) {
            continue;
        }

        if (($node['type'] ?? '') !== 'door') {
            continue;
        }

        $normalizedLabel =
            fcnflsNormalizeNavigationLabel(
                $node['label'] ?? ''
            );

        if ($normalizedLabel === '') {
            continue;
        }

        if (

            in_array(
                $normalizedLabel,
                $normalizedNames,
                true
            )

        ) {

            $matches[] = $node;

        }

    }

    // No matching room.

    if (!$matches) {

        return fcnflsNavigationResult(
            'unmatched'
        );

    }

    // Never select an ambiguous room.

    if (count($matches) !== 1) {

        return fcnflsNavigationResult(
            'ambiguous'
        );

    }

    $node = $matches[0];

    // ======================================
    // VALIDATE NODE ID
    // ======================================

    $localNodeId = $node['id'] ?? null;

    if (

        !is_string($localNodeId)

        || !preg_match(
            '/^n[0-9]+$/D',
            $localNodeId
        )

    ) {

        return fcnflsNavigationResult(
            'invalid_node_id'
        );

    }

    // ======================================
    // VALIDATE COORDINATES
    // ======================================

    if (

        !is_numeric($node['x'] ?? null)

        || !is_numeric($node['y'] ?? null)

        || !is_finite((float) $node['x'])

        || !is_finite((float) $node['y'])

    ) {

        return fcnflsNavigationResult(
            'invalid_coordinates'
        );

    }

    // ======================================
    // CHECK DUPLICATE NODE IDs
    // ======================================

    $nodeOccurrences = 0;

    foreach ($graph['nodes'] as $graphNode) {

        if (

            is_array($graphNode)

            && ($graphNode['id'] ?? null)
                === $localNodeId

        ) {

            $nodeOccurrences++;

        }

    }

    if ($nodeOccurrences !== 1) {

        return fcnflsNavigationResult(
            'duplicate_node_id'
        );

    }

    // ======================================
    // GENERATE MULTI-FLOOR NODE ID
    // ======================================

    // Local node: n12
    // Combined graph node: F1_n12

    $combinedNodeId =

        'F'
        . $floor
        . '_'
        . $localNodeId;

    return fcnflsNavigationResult(

        'mapped',

        $node,

        $combinedNodeId

    );

}


// ==========================================
// EXISTING FACILITY DETAILS COMPATIBILITY
// ==========================================

// Maintain the original function used by
// facility-details.php.

function fcnflsFacilityNode(
    array $facility
): ?array {

    $result =
        fcnflsResolveFacilityNavigation(
            $facility
        );

    return $result['available']

        ? $result['node']

        : null;

}


// ==========================================
// GET COMBINED ROUTING NODE ID
// ==========================================

function fcnflsFacilityRouteId(
    array $facility
): ?string {

    $result =
        fcnflsResolveFacilityNavigation(
            $facility
        );

    return $result['available']

        ? $result['node_id']

        : null;

}


// ==========================================
// ENRICH FACILITY SEARCH RESULTS
// ==========================================

function fcnflsNavigationRows(
    array $facilities
): array {

    $results = [];

    foreach ($facilities as $facility) {

        $navigation =
            fcnflsResolveFacilityNavigation(
                $facility
            );

        $facility['route_available'] =
            $navigation['available'];

        $facility['route_node_id'] =
            $navigation['node_id'];

        $facility['route_status'] =
            $navigation['status'];

        $results[] = $facility;

    }

    return $results;

}