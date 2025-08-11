<?php

namespace koinon\models\common\user;

use koinon\models\common\CacheAll;
use Override;

class Department extends CacheAll
{
    public function __construct(
        public int     $id,
        public bool    $internal,
        public int     $org_num,
        public string  $title,
        public string  $title_short,
        public ?string  $org_id,
        public ?School $school,
    ) {
    }

    public static function fromId(int $id): self
    {
        return self::all()[$id];
    }

    /**
     * @param array{
     *     id: int,
     *     internal: bool,
     *     tumonline: int,
     *     title: string,
     *     title_short: string,
     *     org_id: string,
     *     school_id: int
     * } $row
     * @return Department
     */
    public static function fromRow(array $row): Department
    {
        return new Department(
            $row['id'],
            $row['internal'],
            $row['tumonline'],
            $row['title'],
            $row['title_short'],
            $row['org_id'],
            School::byId($row['school_id'])
        );
    }

    public static function new(
        bool   $internal,
        int    $org_num,
        string $title,
        string $title_short,
        string $org_id,
        School $school,
    ): void {
        global $db;
        $db->execute_query("INSERT INTO department
            (active, internal, tumonline, title, title_short, org_id, school_id)
            VALUES (1, ?,?,?,?,?,?)", [
            $internal,
            $org_num,
            $title,
            $title_short,
            $org_id,
            $school->id,
        ]);
    }

    /**
     * @var Chair[]|null
     */
    private ?array $chairs = null;

    /**
     * @return Chair[]
     */
    public function chairs(): array
    {
        if ($this->chairs != null) {
            return $this->chairs;
        }
        global $db;

        $query_result = $db->execute_query("SELECT * FROM lehrstuhl WHERE department=? AND active", [$this->id]);
        $this->chairs = [];
        while ($row = $query_result->fetch_assoc()) {
            $chair = Chair::fromRow($row);
            $this->chairs[$chair->id] = $chair;
        }
        return $this->chairs;
    }

    /**
     * @return Department[]
     */
    #[Override] protected static function fetchAll(): array
    {
        global $db;
        $query_result = $db->execute_query("SELECT * FROM department WHERE active");
        $result = [];
        while ($row = $query_result->fetch_assoc()) {
            $department = Department::fromRow($row);
            $result[$department->id] = $department;
        }
        return $result;
    }
}
