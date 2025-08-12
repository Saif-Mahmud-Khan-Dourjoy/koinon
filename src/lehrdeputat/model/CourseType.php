<?php

namespace koinon\lehrdeputat\model;

use koinon\models\common\CacheAll;
use Stringable;

class CourseType extends CacheAll implements Stringable
{
    public string $name;
    /**
     * @param int $id
     * @param string $name_de
     * @param string $name_en
     * @param string $shortname
     * @param string[] $tumonline_keys
     * @param string $definition
     * @param float $faktor
     * @param int $dauer_type
     */
    public function __construct(
        public int    $id,
        public string $name_de,
        public string $name_en,
        public string $shortname,
        public array  $tumonline_keys,
        public string $definition,
        public float  $faktor,
        public int    $dauer_type,
    ) {
        global $user_lang;
        if ($user_lang == 'de' || strlen($this->name_en) == 0) {
            $this->name = $this->name_de;
        } else {
            $this->name = $this->name_en;
        }
    }

    public static function fromId(int $id): ?CourseType
    {
        return CourseType::all()[$id] ?? null;
    }

    /**
     * @param string[] $tumonline_short Array of strings representing tumonline short codes.
     */
    public static function create(
        string $art,
        string $art_en,
        string $short,
        array  $tumonline_short,
        string $definition,
        float  $faktor,
        int    $dauer_type
    ): void {
        global $db;
        $db->execute_query("INSERT INTO lv_category
            (active, art, art_en, short, tumonline_short, definition, faktor, dauer_type)
            VALUES (1, ?, ?, ?, ?, ?, ?, ?)
        ", [$art, $art_en, $short, join(",", $tumonline_short), $definition, $faktor, $dauer_type]);
    }

    /** @return array<int, CourseType> */
    #[\Override]
    protected static function fetchAll(): array
    {
        global $db;
        $query_result = $db->query("SELECT * FROM lv_category WHERE active");
        $result = [];
        while ($row = $query_result->fetch_assoc()) {
            $course_type = new CourseType(
                $row['id'],
                $row['art'],
                $row['art_en'] ?? '',
                $row['short'],
                explode(",", (string) $row['tumonline_short']),
                $row['definition'],
                $row['faktor'],
                $row['dauer_type'],
            );
            $result[$course_type->id] = $course_type;
        }
        return $result;
    }

    /**
     * @param string[] $tumonline_short
     */
    public function update(
        string $art,
        string $art_en,
        string $short,
        array  $tumonline_short,
        string $definition,
        float  $faktor,
        int    $dauer_type
    ): void {
        global $db;
        $db->execute_query("UPDATE lv_category SET
        art=?, art_en=?,short=?,tumonline_short=?,definition=?,faktor=?,dauer_type=? WHERE id = ?", [
            $art,
            $art_en,
            $short,
            join(",", $tumonline_short),
            $definition,
            $faktor,
            $dauer_type,
            $this->id
        ]);
    }

    public function delete(): void
    {
        global $db;
        $db->execute_query("UPDATE lv_category SET active=0 WHERE id=?", [$this->id]);
    }

    #[\Override]
    public function __toString(): string
    {
        return $this->name . ' (' . $this->shortname . ')';
    }

    /**
     * @return array<int, string>
     * */
    public static function selection(): array
    {
        global $user_lang;
        $selection = [];
        foreach (CourseType::fetchAll() as $course) {
            $selection[$course->id] = $user_lang == 'de' ? $course->name_de : ($course->name_en === '' ? $course->name_de : $course->name_en);
        }
        return $selection;
    }
}
