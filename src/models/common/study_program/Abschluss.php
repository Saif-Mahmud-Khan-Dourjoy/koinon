<?php

namespace koinon\models\common\study_program;

use koinon\models\common\CacheAll;
use Override;
use Stringable;

class Abschluss extends CacheAll implements Stringable
{
    public function __construct(
        public readonly int $id,
        public int          $abschlussid,
        public string       $name,
        public bool         $exchange_prog,
    ) {
    }

    /**
     * @return array<int, string>
     */
    public static function selections(): array
    {
        $result = [];
        foreach (self::all() as $studiengang) {
            $result[$studiengang->abschlussid] = $studiengang->name . ' (' . $studiengang->abschlussid . ')';
        }
        return $result;
    }

    public static function from_id(int $abschluss): ?Abschluss
    {
        return Abschluss::all()[$abschluss] ?? null;
    }

    public static function create(int $abschlussid, string $name, string $exchange_prog): void
    {
        global $db;
        $db->execute_query("INSERT INTO abschluss_mgmt  (abschlussid, ab_name, exchange_prog) VALUES(?, ?, ?)", [
            $abschlussid,
            $name,
            $exchange_prog,
        ]);
    }

    /**
     * @return Abschluss[]
     */
    #[Override]
    protected static function fetchAll(): array
    {
        global $db;
        $result = [];
        $query_result = $db->execute_query("SELECT * FROM abschluss_mgmt WHERE active = ?", [1]);
        while ($row = $query_result->fetch_assoc()) {
            $abschluss = new Abschluss(
                $row['id'],
                $row['abschlussid'],
                $row['ab_name'],
                $row['exchange_prog'],
            );
            $result[$abschluss->id] = $abschluss;
        }
        return $result;
    }

    public function delete(): void
    {
        global $db;
        $db->execute_query("UPDATE abschluss_mgmt SET active=0 WHERE abschlussid=?", [$this->abschlussid]);
    }

    public function update(int $abschlussid, string $name, string $exchange_prog): void
    {
        global $db;
        $db->execute_query("UPDATE abschluss_mgmt SET abschlussid=?, ab_name=?, exchange_prog=? WHERE id=?", [
            $abschlussid,
            $name,
            $exchange_prog,
            $this->id
        ]);
    }

    #[\Override]
    public function __toString(): string
    {
        return $this->name . ' (' . $this->abschlussid . ')';
    }

    public static function getRelatedStudiengang(int $degree_id): int
    {
        global $db;

        $query_result = $db->execute_query(
            "SELECT COUNT(*) AS cnt FROM studiengang WHERE degree = ?",
            [$degree_id]
        );

        if ($row = $query_result->fetch_assoc()) {
            return (int)$row['cnt'];
        }

        return 0;
    }
}
