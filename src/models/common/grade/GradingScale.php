<?php

namespace koinon\models\common\grade;

use koinon\models\common\CacheAll;
use Override;

class GradingScale extends CacheAll
{
    public function __construct(
        public string $key,
        public string $name,
    ) {
    }

    /**
     * @return array<string, string>
     */
    public static function selections(): array
    {
        $result = [];
        foreach (self::fetchAll() as $grading_scale) {
            $result[$grading_scale->key] = $grading_scale->name;
        }
        return $result;
    }


    /**
     * @return GradingScale[]
     */
    #[Override]
    protected static function fetchAll(): array
    {
        global $db;
        $query_result = $db->execute_query("SELECT grading_scale_key, grading_scale_name
            FROM grading_sys GROUP BY grading_scale_key");
        $result = [];
        while ($row = $query_result->fetch_assoc()) {
            $grading_scale = new GradingScale(
                $row['grading_scale_key'],
                $row['grading_scale_name'],
            );
            $result[$grading_scale->key] = $grading_scale;
        }
        return $result;
    }
}
