<?php

namespace koinon\core_infrastructure\models\import;

use koinon\models\common\CacheAll;
use Override;
use Stringable;

class ImportedAbschluss extends CacheAll implements Stringable
{
    public function __construct(
        public int    $id,
        public string $key,
        public string $name_de,
        public string $name_en
    ) {
    }

    /**
     * @return array<int, ImportedAbschluss>
     */
    #[Override]
    protected static function fetchAll(): array
    {
        global $db;
        $result = [];
        $query_result = $db->execute_query("SELECT * FROM source__intended_degrees", []);
        while ($row = $query_result->fetch_assoc()) {
            $imported_abschluss = ImportedAbschluss::fromRow($row);
            $result[$imported_abschluss->id] = $imported_abschluss;
        }
        return $result;
    }

    /**
     * @param array{
     *     id: int,
     *     key: string,
     *     name_de: string,
     *     name_en: string
     * } $row
     * @return ImportedAbschluss
     */
    private static function fromRow(array $row): ImportedAbschluss
    {
        return new ImportedAbschluss(
            $row['id'],
            $row['key'],
            $row['name_de'],
            $row['name_en']
        );
    }

    #[\Override]
    public function __toString(): string
    {
        return $this->name_de . ' (' . $this->key . ')';
    }
}
