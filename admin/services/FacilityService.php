<?php

declare(strict_types=1);

final class FacilityService
{
    private PDO $pdo;

    public const TYPES = [
        'lecture',
        'lab',
        'research_lab',
        'studio',
        'meeting',
        'common_area',
        'recreation',
        'toilet',
        'surau',
        'other'
    ];

    public const BLOCKS = [
        'A', 'B', 'C', 'D', 'E'
    ];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;

        $this->pdo->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );
    }

    // ======================================
    // GET FLOORS
    // ======================================

    public function getFloors(): array
    {
        return $this->pdo->query(
            "SELECT floor_id, floor_no
             FROM floors
             ORDER BY floor_no ASC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    // ======================================
    // TOTAL FACILITIES
    // ======================================

    public function countAll(): int
    {
        return (int) $this->pdo->query(
            "SELECT COUNT(*) FROM facilities"
        )->fetchColumn();
    }

    // ======================================
    // GET SINGLE FACILITY
    // ======================================

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT f.*, fl.floor_no
             FROM facilities f
             INNER JOIN floors fl
                ON f.floor_id = fl.floor_id
             WHERE f.facility_id = ?"
        );

        $stmt->execute([$id]);

        $facility = $stmt->fetch(PDO::FETCH_ASSOC);

        return $facility ?: null;
    }

    // ======================================
    // SEARCH, FILTER, SORT & PAGINATION
    // ======================================

    public function paginate(array $filters): array
    {
        $where = [];
        $params = [];

        $search = trim(
            (string) ($filters['q'] ?? '')
        );

        if ($search !== '') {

            $where[] = "(
                f.facility_name LIKE ?
                OR f.facility_name_ms LIKE ?
                OR f.block_code LIKE ?
                OR CAST(f.map_room_number AS CHAR) LIKE ?
                OR CAST(f.facility_id AS CHAR) = ?
            )";

            $keyword = '%' . $search . '%';

            array_push(
                $params,
                $keyword,
                $keyword,
                $keyword,
                $keyword,
                $search
            );
        }

        $floor = (int) ($filters['floor'] ?? 0);

        if ($floor > 0) {
            $where[] = 'f.floor_id = ?';
            $params[] = $floor;
        }

        $type = $filters['type'] ?? '';

        if (in_array($type, self::TYPES, true)) {
            $where[] = 'f.facility_type = ?';
            $params[] = $type;
        }

        $block = $filters['block'] ?? '';

        if (in_array($block, self::BLOCKS, true)) {
            $where[] = 'f.block_code = ?';
            $params[] = $block;
        }

        $whereSql = empty($where)

            ? ''

            : ' WHERE ' . implode(' AND ', $where);

        $sortOptions = [
            'id_asc' => 'f.facility_id ASC',
            'id_desc' => 'f.facility_id DESC',
            'name_asc' => 'f.facility_name ASC',
            'name_desc' => 'f.facility_name DESC',
            'floor_asc' =>
                'fl.floor_no ASC, f.block_code ASC,
                 f.map_room_number ASC',
            'updated_desc' => 'f.updated_at DESC'
        ];

        $sort = $sortOptions[
            $filters['sort'] ?? 'id_asc'
        ] ?? $sortOptions['id_asc'];

        $perPage = (int) (
            $filters['per_page'] ?? 10
        );

        if (!in_array($perPage, [10, 25, 50], true)) {
            $perPage = 10;
        }

        $countStmt = $this->pdo->prepare(
            "SELECT COUNT(*)
             FROM facilities f
             INNER JOIN floors fl
                ON f.floor_id = fl.floor_id"
             . $whereSql
        );

        $countStmt->execute($params);

        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(
            1,
            (int) ceil($total / $perPage)
        );

        $page = max(
            1,
            min(
                $totalPages,
                (int) ($filters['page'] ?? 1)
            )
        );

        $offset = ($page - 1) * $perPage;

        $sql = "
            SELECT
                f.*,
                fl.floor_no
            FROM facilities f
            INNER JOIN floors fl
                ON f.floor_id = fl.floor_id
            {$whereSql}
            ORDER BY {$sort}, f.facility_id ASC
            LIMIT {$perPage}
            OFFSET {$offset}
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute($params);

        return [
            'records' =>
                $stmt->fetchAll(PDO::FETCH_ASSOC),

            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,

            'from' => $total > 0
                ? $offset + 1
                : 0,

            'to' => min(
                $offset + $perPage,
                $total
            )
        ];
    }

    // ======================================
    // VALIDATION
    // ======================================

    public function validate(
        array $input,
        ?array $existing = null
    ): array {

        $text = static function (
            string $key
        ) use ($input): string {

            return isset($input[$key])
                && is_string($input[$key])

                ? trim($input[$key])
                : '';
        };

        $name = $text('facility_name');

        $nameMs = $text('facility_name_ms');

        $type = $text('facility_type');

        $capacityRaw = $text('capacity');

        $location = $text('location_description');

        $locationMs = $text(
            'location_description_ms'
        );

        $errors = [];

        if (
            $name === '' ||
            mb_strlen($name) > 150
        ) {
            $errors[] = 'invalid_name';
        }

        if (mb_strlen($nameMs) > 150) {
            $errors[] = 'invalid_name_ms';
        }

        if (!in_array($type, self::TYPES, true)) {
            $errors[] = 'invalid_type';
        }

        $capacity = null;

        if ($capacityRaw !== '') {

            $capacity = filter_var(
                $capacityRaw,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 0,
                        'max_range' => 100000
                    ]
                ]
            );

            if ($capacity === false) {
                $errors[] = 'invalid_capacity';
            }
        }

        // Existing map coordinates are protected.
        if ($existing !== null) {

            $floorId = (int) $existing['floor_id'];

            $block = $existing['block_code'];

            $roomNumber =
                $existing['map_room_number'];

        } else {

            $floorId = (int) $text('floor_id');

            $block = strtoupper(
                $text('block_code')
            );

            $roomNumber = filter_var(
                $text('map_room_number'),
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1,
                        'max_range' => 999999
                    ]
                ]
            );

            $floorIds = array_map(
                static fn(array $floor): int =>
                    (int) $floor['floor_id'],

                $this->getFloors()
            );

            if (!in_array($floorId, $floorIds, true)) {
                $errors[] = 'invalid_floor';
            }

            if (!in_array($block, self::BLOCKS, true)) {
                $errors[] = 'invalid_block';
            }

            if ($roomNumber === false) {
                $errors[] = 'invalid_room';
            }

            if (empty($errors)) {

                $stmt = $this->pdo->prepare(
                    "SELECT COUNT(*)
                     FROM facilities
                     WHERE floor_id = ?
                     AND block_code = ?
                     AND map_room_number = ?"
                );

                $stmt->execute([
                    $floorId,
                    $block,
                    $roomNumber
                ]);

                if ((int) $stmt->fetchColumn() > 0) {
                    $errors[] = 'duplicate_room';
                }
            }
        }

        if (
            mb_strlen($location) > 2000 ||
            mb_strlen($locationMs) > 2000
        ) {
            $errors[] = 'invalid_description';
        }

        return [

            'errors' => $errors,

            'data' => [

                'floor_id' => $floorId,

                'block_code' => $block,

                'map_room_number' => $roomNumber,

                'facility_name' => $name,

                'facility_name_ms' =>
                    $nameMs !== '' ? $nameMs : null,

                'facility_type' => $type,

                'capacity' => $capacity,

                'location_description' =>
                    $location !== '' ? $location : null,

                'location_description_ms' =>
                    $locationMs !== '' ? $locationMs : null
            ]
        ];
    }

    // ======================================
    // ACTIVITY LOGGING
    // ======================================

    private function log(
        string $action,
        string $description,
        ?int $userId
    ): void {

        $stmt = $this->pdo->prepare(
            "INSERT INTO admin_activity_logs
                (user_id, action, module, description)
             VALUES (?, ?, ?, ?)"
        );

        $stmt->execute([
            $userId,
            $action,
            'facilities',
            $description
        ]);
    }

    // ======================================
    // CREATE FACILITY
    // ======================================

    public function create(
        array $data,
        ?int $userId = null
    ): int {

        $this->pdo->beginTransaction();

        try {

            $stmt = $this->pdo->prepare(
                "INSERT INTO facilities (
                    floor_id,
                    block_code,
                    map_room_number,
                    facility_name,
                    facility_name_ms,
                    facility_type,
                    capacity,
                    location_description,
                    location_description_ms
                ) VALUES (
                    :floor_id,
                    :block_code,
                    :map_room_number,
                    :facility_name,
                    :facility_name_ms,
                    :facility_type,
                    :capacity,
                    :location_description,
                    :location_description_ms
                )"
            );

            $stmt->execute($data);

            $id = (int) $this->pdo->lastInsertId();

            $this->log(
                'CREATE',
                'Created facility #' . $id .
                ': ' . $data['facility_name'],
                $userId
            );

            $this->pdo->commit();

            return $id;

        } catch (Throwable $exception) {

            $this->pdo->rollBack();

            throw $exception;
        }
    }

    // ======================================
    // UPDATE FACILITY
    // ======================================

    public function update(
        int $id,
        array $data,
        ?int $userId = null
    ): void {

        $this->pdo->beginTransaction();

        try {

            $stmt = $this->pdo->prepare(
                "UPDATE facilities SET
                    facility_name = ?,
                    facility_name_ms = ?,
                    facility_type = ?,
                    capacity = ?,
                    location_description = ?,
                    location_description_ms = ?
                 WHERE facility_id = ?"
            );

            $stmt->execute([

                $data['facility_name'],

                $data['facility_name_ms'],

                $data['facility_type'],

                $data['capacity'],

                $data['location_description'],

                $data['location_description_ms'],

                $id
            ]);

            $this->log(
                'UPDATE',
                'Updated facility #' . $id .
                ': ' . $data['facility_name'],
                $userId
            );

            $this->pdo->commit();

        } catch (Throwable $exception) {

            $this->pdo->rollBack();

            throw $exception;
        }
    }
}