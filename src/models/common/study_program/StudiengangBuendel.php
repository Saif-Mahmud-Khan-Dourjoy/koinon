<?php

namespace koinon\models\common\study_program;

use koinon\models\common\CacheAll;

class StudiengangBuendel extends CacheAll
{
    public function __construct(
        public int $id,
        public string $title,
        public int $tumonline_id,
        public string $org_id,
        public ?int $school_id,
        public int $active,
    ) {
    }

    /**
     * @return array<int, self>
     */
    #[\Override]
    protected static function fetchAll(): array
    {
        global $db;
        $result = [];
        $query_result = $db->execute_query("SELECT * FROM studiengang_buendel WHERE active");
        while ($row = $query_result->fetch_assoc()) {
            $buendel = self::fromStudiengangBuendelRow($row);
            if ($buendel !== null) {
                $result[$buendel->id] = $buendel;
            }
        }

        return $result;
    }
    /**
     * Creates a StudiengangBuendel from the raw database row
     *
     * @param array<string, string|int|float|null> $row
     * @return self|null
     */
    public static function fromStudiengangBuendelRow(array $row): ?self
    {
        if (!isset($row['id'])) {
            return null;
        }

        // Add validation for required fields
        $requiredFields = ['id', 'title', 'tumonline_id', 'org_id', 'active'];
        foreach ($requiredFields as $field) {
            if (!array_key_exists($field, $row)) {
                return null;
            }
        }

        return new self(
            id: (int)$row['id'],
            title: (string)($row['title'] ?? ''),
            tumonline_id: (int)($row['tumonline_id'] ?? 0),
            org_id: (string)($row['org_id'] ?? ''),
            school_id: $row['school_id'] !== null ? (int)$row['school_id'] : null,
            active: (int)($row['active'] ?? 0)
        );
    }


    /**
     * @return array<int, self>
     */
    public static function fetchAllOrderedByOrg(): array
    {
        global $db;
        $result = [];
        $query_result = $db->execute_query("SELECT * FROM studiengang_buendel WHERE active ORDER BY org_id ASC");

        while ($row = $query_result->fetch_assoc()) {
            $studiengang = self::fromStudiengangBuendelRow($row);
            if ($studiengang !== null) {
                $result[$studiengang->id] = $studiengang;
            }
        }

        return $result;
    }

    /**
     * @return array<int, string>
     */
    public static function selections(): array
    {
        $result = [];
        foreach (self::all() as $studiengang) {
            $result[$studiengang->id] = $studiengang->title;
        }
        return $result;
    }
}
