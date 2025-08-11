<?php

namespace koinon\core_infrastructure\models\import;

use koinon\models\common\CacheAll;
use koinon\models\common\Language;
use Stringable;

class ImportedCourseType extends CacheAll implements Stringable
{
    public function __construct(
        public string $key,
        public string $name_de,
        public string $name_en,
        public ?string $parent_key,
        public string $short_name_de,
        public string $short_name_en,
    ) {
    }

    public static function fromKey(string $key): ?ImportedCourseType
    {
        return static::all()[$key] ?? null;
    }


    /**
     * @return array<string, ImportedCourseType>
     */
    #[\Override]
    protected static function fetchAll(): array
    {
        global $db;
        $query_result = $db->execute_query("SELECT * FROM source__course_types WHERE active", []);
        $result = [];
        while ($row = $query_result->fetch_assoc()) {
            $imported_course_type = new ImportedCourseType(
                $row['course_type_key'],
                $row['course_type_name_de'],
                $row['course_type_name_en'],
                $row['parent_key'],
                $row['short_name_de'],
                $row['short_name_en'],
            );
            $result[$imported_course_type->key] = $imported_course_type;
        }
        return $result;
    }

    #[\Override]
    public function __toString(): string
    {
        global $user_lang;
        $lang = Language::from_string($user_lang);
        if ($lang == null) {
            // absolute fall back
            $lang = Language::German;
        }
        return match ($lang) {
            Language::German => $this->name_de,
            Language::English => $this->name_en,
        } . ' (' . $this->key . ')';
    }
}
