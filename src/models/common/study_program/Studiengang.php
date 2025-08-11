<?php

namespace koinon\models\common\study_program;

use DateTime;
use koinon\models\common\CacheAll;
use koinon\models\common\user\Organization;
use Override;

class Studiengang extends CacheAll
{
    public function __construct(
        public readonly int  $id,
        public string        $name,
        public string        $short,
        public ?string       $pruefberechtigte,
        public ?DateTime     $last_sync,
        public int           $kennzahl,
        public int           $tumonline_id,
        public ?Organization $organization,
        public int           $buendel,
        public ?int           $degree
    ) {
    }

    /**
     * @return array<int, string>
     */
    public static function selections(): array
    {
        $result = [];
        foreach (self::all() as $studiengang) {
            $result[$studiengang->id] = $studiengang->name;
        }
        return $result;
    }

    public static function findNameorShort(string $name, int $id, string $colum = 'name'): bool
    {
        foreach (self::all() as $studiengang) {
            if ($colum === 'name' && $studiengang->name == $name  && $studiengang->id !== $id) {
                return true;
            }
            if ($colum !== 'name' && ($studiengang->short == $name) !== false && $studiengang->id !== $id) {
                return true;
            }
        }
        return false;

    }

    /**
     * @return CacheAll[]
     */
    #[Override]
    protected static function fetchAll(): array
    {
        global $db;
        $result = [];
        $query_result = $db->execute_query("SELECT * FROM studiengang WHERE active = ?", [1]);
        while ($row = $query_result->fetch_assoc()) {
            $last_sync = isset($row['last_sync']) ? db_date($row['last_sync']) : null;
            if (!$last_sync) {
                $last_sync = null;
            }
            $studiengang = new Studiengang(
                $row['id'],
                $row['name'],
                $row['short'],
                $row['pruefberechtigte'],
                $last_sync,
                $row['kennzahl'],
                $row['tumonline_id'],
                new Organization($row['org_id']),
                $row['buendel'],
                $row['degree']
            );
            $result[$studiengang->id] = $studiengang;
        }
        return $result;
    }

    public static function getOrgIDById(int $id): string
    {
        global $db;
        $query = 'SELECT org_id FROM studiengang WHERE id=?';
        $result_qry = $db->execute_query($query, [$id]);
        $result = $result_qry->fetch_assoc();
        return (string)$result['org_id'];
    }

    /**
     * @param string $id
     * @return int
     */
    public static function getCountStudyProgramByOrgID(string $id): int
    {
        global $db;
        $query = 'SELECT count(*) as count FROM studiengang WHERE org_id=?';
        $result_qry = $db->execute_query($query, [$id]);
        $result = $result_qry->fetch_assoc();
        return (int)$result['count'];

    }
}
