<?php

namespace koinon\models\common\rights_mgmt;

use koinon\models\common\CacheAll;
use mysqli;
use mysqli_result;
use mysqli_stmt;

final class RightsOverview extends CacheAll
{
    public function __construct(
        public int     $id,
        public ?int    $active,
        public ?int    $category,
        public ?int    $central_teaching,
        public ?int    $comment_required,
        public ?string $title,
        public ?string $description,
        public ?string $internal_note,
        public ?int    $max_duration,
        public ?string $contact_mail
    ) {
    }

    /**
     * Create a RightsOverview instance from a database row.
     *
     * @param array{id: int, active: int|null, category: int|null, central_teaching: int|null, comment_required: int|null, title: string|null, description: string|null, internal_note: string|null, max_duration: int|null, contact_mail: string|null} $row
     * @return RightsOverview
     */
    public static function fromRow(array $row): RightsOverview
    {
        return new RightsOverview(
            $row['id'],
            $row['active'],
            $row['category'],
            $row['central_teaching'],
            $row['comment_required'],
            $row['title'],
            $row['description'],
            $row['internal_note'],
            $row['max_duration'],
            $row['contact_mail']
        );
    }

    /**
     * Load a RightsOverview by ID.
     *
     * @param int $id
     * @return RightsOverview|null
     */
    public static function loadById(int $id): ?RightsOverview
    {
        global $db;
        $stmt = $db->prepare('SELECT * FROM rights__overview WHERE active AND id = ?');

        if (!$stmt instanceof mysqli_stmt) {
            return null;
        }

        $stmt->bind_param('i', $id);
        $stmt->execute();

        $result = $stmt->get_result();

        if (!$result instanceof mysqli_result) {
            return null;
        }

        /** @var array{id: int, active: int|null, category: int|null, central_teaching: int|null, comment_required: int|null, title: string|null, description: string|null, internal_note: string|null, max_duration: int|null, contact_mail: string|null}|false $row */

        $row = $result->fetch_assoc();

        return is_array($row) ? self::fromRow($row) : null;
    }

    /**
     * Fetch all RightsOverview records.
     * @return list<RightsOverview>
     */
    #[\Override]
    public static function fetchAll(): array
    {
        global $db;
        $result = $db->execute_query('SELECT * FROM rights__overview WHERE active ORDER BY title ASC');

        if (!$result instanceof mysqli_result) {
            return [];
        }

        /** @var list<array{id: int, active: int|null, category: int|null, central_teaching: int|null, comment_required: int|null, title: string|null, description: string|null, internal_note: string|null, max_duration: int|null, contact_mail: string|null}> $rows */

        $rows = $result->fetch_all(MYSQLI_ASSOC);

        return array_map(
            static fn (array $row): RightsOverview => self::fromRow($row),
            $rows
        );
    }

    /**
     * Fetch all RightsOverview records.
     * @return list<RightsOverview>
     */
    public static function withOutCentralTeaching(): array
    {
        global $db;
        $result = $db->execute_query('SELECT * FROM rights__overview WHERE active  AND !central_teaching ORDER BY id ASC');

        if (!$result instanceof mysqli_result) {
            return [];
        }

        /** @var list<array{id: int, active: int|null, category: int|null, central_teaching: int|null, comment_required: int|null, title: string|null, description: string|null, internal_note: string|null, max_duration: int|null, contact_mail: string|null}> $rows */

        $rows = $result->fetch_all(MYSQLI_ASSOC);

        return array_map(
            static fn (array $row): RightsOverview => self::fromRow($row),
            $rows
        );
    }

    /**
     * Deactivate a role by setting its active status to 0
     *
     * @param int $id
     * @return bool Success status of the operation
     */
    public static function deactiveRole(int $id): bool
    {
        global $db;
        $stmt = $db->prepare('UPDATE rights__overview SET active = 0 WHERE id = ?');

        if (!$stmt instanceof mysqli_stmt) {
            return false;
        }

        $stmt->bind_param('i', $id);

        return $stmt->execute();
    }

    /**
     * Deactivate a role by setting its active status to 0
     *
     * @param int $del
     * @return bool Success status of the operation
     */
    public static function deactiveRoleByCat(int $del): bool
    {
        global $db;
        $stmt = $db->prepare('UPDATE rights__overview SET active = 0 WHERE category = ?');

        if (!$stmt instanceof mysqli_stmt) {
            return false;
        }

        $stmt->bind_param('i', $del);

        return $stmt->execute();
    }

    /**
     * Add a new rights overview record
     *
     * @param array{title: string, category: int, central_teaching: int, comment_required: int, description: string, internal_note: string, max_duration: int, contact_mail: string} $data
     * @return bool Success status of the operation
     */
    public static function insert(array $data): bool
    {
        global $db;

        $stmt = $db->prepare('INSERT INTO rights__overview (title, category, central_teaching, comment_required, 
            description, internal_note, max_duration, contact_mail, active) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)');

        if (!$stmt instanceof mysqli_stmt) {
            return false;
        }

        return $stmt->bind_param(
            'siiissis',
            $data['title'],
            $data['category'],
            $data['central_teaching'],
            $data['comment_required'],
            $data['description'],
            $data['internal_note'],
            $data['max_duration'],
            $data['contact_mail']
        )
            && $stmt->execute();
    }

    /**
     * Update an existing rights overview record
     *
     * @param array{id: int, title: string, category: int, central_teaching: int, comment_required: int, description: string, internal_note: string, max_duration: int, contact_mail: string} $data
     * @return bool Success status of the operation
     */
    public static function update(array $data): bool
    {
        global $db;

        $stmt = $db->prepare('UPDATE rights__overview SET title = ?, category = ?, central_teaching = ?, 
            comment_required = ?, description = ?, internal_note = ?, max_duration = ?, contact_mail = ? 
            WHERE id = ?');

        if (!$stmt instanceof mysqli_stmt) {
            return false;
        }

        return $stmt->bind_param(
            'siiissisi',
            $data['title'],
            $data['category'],
            $data['central_teaching'],
            $data['comment_required'],
            $data['description'],
            $data['internal_note'],
            $data['max_duration'],
            $data['contact_mail'],
            $data['id']
        )
            && $stmt->execute();
    }

}
