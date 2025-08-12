<?php

namespace koinon\models\common\rights_mgmt;

use koinon\models\common\CacheAll;
use mysqli;
use mysqli_result;
use mysqli_stmt;

final class RightsCategory extends CacheAll
{
    public function __construct(
        public int     $id,
        public ?int    $sorted,
        public int     $active,
        public ?string $title
    ) {
    }

    /**
     * Create a RightsCategory instance from a database row.
     *
     * @param array{id: int, sorted: int|null, active: int, title: string|null} $row
     * @return RightsCategory
     */
    public static function fromRow(array $row): RightsCategory
    {
        return new RightsCategory(
            $row['id'],
            $row['sorted'],
            $row['active'],
            $row['title']
        );
    }

    /**
     * Load a RightsCategory by ID.
     *
     * @param int $id
     * @return RightsCategory|null
     */
    public static function loadById(int $id): ?RightsCategory
    {
        global $db;
        $stmt = $db->prepare('SELECT * FROM rights__categories WHERE active and id = ?');

        if (!$stmt instanceof mysqli_stmt) {
            return null;
        }

        $stmt->bind_param('i', $id);
        $stmt->execute();

        $result = $stmt->get_result();

        if (!$result instanceof mysqli_result) {
            return null;
        }

        /** @var array{id: int, sorted: int|null, active: int, title: string|null}|false $row */
        $row = $result->fetch_assoc();

        return is_array($row) ? self::fromRow($row) : null;
    }

    /**
     * Fetch all RightsCategory records.
     * @return list<RightsCategory>
     */
    #[\Override]
    public static function fetchAll(): array
    {
        global $db;
        $result = $db->execute_query('SELECT * FROM rights__categories WHERE active ORDER BY sorted ASC');

        if (!$result instanceof mysqli_result) {
            return [];
        }

        /** @var list<array{id: int, sorted: int|null, active: int, title: string|null}> $rows */
        $rows = $result->fetch_all(MYSQLI_ASSOC);

        return array_map(
            static fn (array $row): RightsCategory => self::fromRow($row),
            $rows
        );
    }

    /**
     * Deactivate a category by setting its active status to 0
     *
     * @param int $id
     * @return bool Success status of the operation
     */
    public static function deactive(int $id): bool
    {
        global $db;
        $stmt = $db->prepare('UPDATE rights__categories SET active = 0 WHERE id = ?');

        if (!$stmt instanceof mysqli_stmt) {
            return false;
        }

        $stmt->bind_param('i', $id);

        return $stmt->execute();
    }


    /**
     * Insert a new rights category
     *
     * @param array{title: string, sorted: int|null, active?: int} $data
     * @return bool
     */
    public static function insert(array $data): bool
    {
        global $db;
        $active = $data['active'] ?? 1;
        $stmt = $db->prepare('INSERT INTO rights__categories (title, sorted, active) VALUES (?, ?, ?)');

        if (!$stmt instanceof mysqli_stmt) {
            return false;
        }

        $stmt->bind_param('sii', $data['title'], $data['sorted'], $active);
        return $stmt->execute();
    }

    /**
     * Update an existing rights category
     *
     * @param array{id: int, title: string, sorted: int|null, active?: int} $data
     * @return bool
     */
    public static function update(array $data): bool
    {
        global $db;
        $active = $data['active'] ?? 1;
        $stmt = $db->prepare('UPDATE rights__categories SET title = ?, sorted = ?, active = ? WHERE id = ?');

        if (!$stmt instanceof mysqli_stmt) {
            return false;
        }

        $stmt->bind_param('siii', $data['title'], $data['sorted'], $active, $data['id']);
        return $stmt->execute();
    }

}
