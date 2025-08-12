<?php

namespace koinon\models\portal;

use DateTime;

class ImportedOrganization
{
    public function __construct(
        public int                   $uid,
        public string                $id,
        public ?ImportedOrganization $parent,
        public string                $name_de,
        public string                $name_en,
        public OrganizationType      $type,
        public string                $path_de,
        public string                $path_en,
        public ?DateTime             $valid_from,
        public ?DateTime             $valid_to,
    ) {

    }

    /**
     * @param literal-string $query
     * @param mixed[] $params
     * @return ImportedOrganization[]
     */
    public static function fromQuery(string $query, array $params = []): array
    {
        global $db;
        $query_result = $db->execute_query("SELECT * FROM source__orgs WHERE org_id!='' AND " . $query, $params);
        /** @var array<int, mixed[]> $data */
        $data = [];
        /** @var array<int, mixed[]> $all_data */
        $all_data = [];

        $orgs_to_fetch = [];

        while ($row = $query_result->fetch_assoc()) {
            $data[(int)$row['org_num']] = $row;
            $all_data[(int)$row['org_num']] = $row;
            $orgs_to_fetch[] = $row['parent_num'];
        }
        do {
            $query_result = $db->execute_query("SELECT * FROM source__orgs WHERE org_num IN (?)", [join(",", $orgs_to_fetch)]);
            $orgs_to_fetch = [];
            while ($row = $query_result->fetch_assoc()) {
                $all_data[(int)$row['org_num']] = $row;
                $orgs_to_fetch[] = $row['parent_num'];
            }
            $orgs_to_fetch = array_filter(array_unique($orgs_to_fetch), fn ($num) => $num > 0);
        } while (count($orgs_to_fetch) != 0);
        return array_map(fn ($row) => self::fromData($row, $all_data), $data);
    }

    /**
     * @param mixed[] $row
     * @param array<int, mixed[]> $all_data
     * @return ImportedOrganization
     */
    private static function fromData(array $row, array $all_data): ImportedOrganization
    {
        if ($row['parent_num'] != 0) {
            $parent = ImportedOrganization::fromData($all_data[$row['parent_num']], $all_data);
        } else {
            $parent = null;
        }
        $type = new OrganizationType($row['type_uid'], $row['type_name_de'], $row['type_name_en']);
        return new ImportedOrganization(
            $row['org_num'],
            $row['org_id'] ?? '',
            $parent,
            $row['name_de'],
            $row['name_en'],
            $type,
            $row['path_de'],
            $row['path_en'],
            db_date($row['valid_from']),
            db_date($row['valid_to']),
        );
    }
}
