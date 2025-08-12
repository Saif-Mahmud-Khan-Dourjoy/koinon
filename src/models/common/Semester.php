<?php

namespace koinon\models\common;

use DateTime;

class Semester extends CacheAll
{
    public string $key;

    public function __construct(
        public int       $id,
        public ?string   $title,
        public ?DateTime $start,
        public ?DateTime $end,
        public ?string   $tumonline_semester_type,
        public ?string   $tumonline_short,
        public ?int      $eva_id,
    ) {
        $this->key = '20' . $this->tumonline_short;
    }

    public static function fromId(int $semester): ?Semester
    {
        return static::all()[$semester] ?? null;
    }

    /**
     * @return Semester[]
     */
    #[\Override]
    protected static function fetchAll(): array
    {
        global $db;
        $query_result = $db->execute_query("SELECT * FROM semester WHERE active = ?", [1]);
        $result = [];
        while ($row = $query_result->fetch_assoc()) {
            $semester = new Semester(
                $row['semesterid'],
                $row['title'],
                db_date($row['startdate']),
                db_date($row['enddate']),
                $row['tumonline_semester'],
                $row['tumonline_short'],
                $row['eva_id'],
            );
            $result[$semester->id] = $semester;
        }
        return $result;
    }
}
