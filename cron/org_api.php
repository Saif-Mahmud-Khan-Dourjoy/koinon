<?php /** @noinspection PhpUnhandledExceptionInspection */
/**
 * SHORT DOCUMENTATION
 *
 * View full documentation here: https://public.api.campusonline.community/public/app/openapi/org
 *
 * This API has 5 GET endpoints:
 * /external-organisations
 * /selected-organisation-uids
 * /organisations/{uid}
 * /organisations
 * /person-organisations
 * Of which we now mostly use the last 2
 *
 * Only university has parent_num equal 0
 * To filter specific type of organisation it is best to use type_uid and not type_name
 * Only active organisations have path, all inactive organisations have valid_to set
 **/
global $db;

require_once("cron-utils.php");

/**
 * Looks in path for the highest ancestor after the University in path and returns it if it's a school.
 * Changes all identifiers of the school_num to schools' org_num, if not school related, school field is changed to 0.
 * @param array $orgs The organization record to check.
 * @throws Exception
 */
function get_schools(array &$orgs): void
{
    global $db;
    foreach ($orgs as $key => $value) {
        if (!empty($value['path_en']) && str_contains((string)$value['path_en'], "/Schools/")) {
            $school_name = explode("/", (string)$value['path_en'])[2]; // TUM/Schools/school_name/...

            $stmt = $db->prepare("SELECT * FROM source__orgs WHERE name_en = ?");
            $stmt->bind_param("s", $school_name);
            $stmt->execute();
            $school = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            $orgs[$key]['school_num'] = $school['org_num'] ?: 0;
        } else {
            if($value['org_num']===49101){ // this Dean of Studies is an exception
                $orgs[$key]['school_num']=48777;
            } else {
                unset($orgs[$key]); // some active "Ehemalige Fakultäten" are being filtered out here
            }
        }
    }
    $orgs = array_values($orgs); // reindexing
}

/**
 * Inserts new active organisations to db and updates existing actives to inactive if needed
 * @param array $orgs what to insert
 * @param string $mode 'str' or 'gov', depending on which table updates, source__orgs or source__school_governance
 */
function insert_orgs(array $orgs, string $mode): void
{
    global $db;

    try {
        if (!empty($orgs['active'])) {
            // load all actives
            $placeholders_active = [];
            $params_active = [];
            $update_set = [];
            foreach ($orgs['active'] as $org) {
                $placeholders_active[] = "(" . implode(", ", array_fill(0, count($orgs['active'][0]), "?")) . ")";
                $params_active = array_merge($params_active, array_values($org));
            }
            foreach ($orgs['active'][0] as $key => $value) {
                $update_set[] = "$key = VALUES($key)";
            }
            $query_active = "
                INSERT INTO " .
                match ($mode) {
                    'str' => "source__orgs (org_num, org_id, parent_num, name_de, name_en, type_name_de, type_name_en, type_uid, path_de, path_en, valid_from, valid_to, active)",
                    'gov' => "source__school_governance (org_num, org_id, parent_num, school_num, name_de, name_en, type_name_de, type_name_en, type_uid, path_de, path_en, valid_from, valid_to, active)"
                } . "
                VALUES " . implode(", ", $placeholders_active) . "
                ON DUPLICATE KEY UPDATE " . implode(", ", $update_set) . ";
            ";

            $stmt = $db->prepare($query_active);
            $stmt->execute($params_active);
            $stmt->close();
        }
        if (!empty($orgs['inactive'])) {
            // update some loaded to inactive(but don't load new inactives)
            $columns_to_update = array_keys($orgs['inactive'][0]);
            $columns_to_update = array_filter($columns_to_update, fn($col) => $col !== 'org_num'); // don't update org_num

            $temp_columns_def = [];
            foreach ($columns_to_update as $column) {
                $temp_columns_def[] = match ($column) {
                    'org_id' => "$column VARCHAR(7)",
                    'parent_num', 'school_num', 'type_uid' => "$column INT UNSIGNED",
                    'valid_from', 'valid_to' => "$column DATE",
                    'active' => "$column TINYINT(1)",
                    default => "$column VARCHAR(255)",
                };
            }
            $create_temp_table = "
                CREATE TEMPORARY TABLE temp_inactive (
                    org_num INT PRIMARY KEY,
                    " . implode(", ", $temp_columns_def) . "
                );
            ";
            $db->query($create_temp_table);
            $placeholders_inactive = [];
            $params_inactive = [];
            foreach ($orgs['inactive'] as $org) {
                $placeholders_inactive[] = "(" . implode(", ", array_fill(0, count($orgs['inactive'][0]), "?")) . ")";
                $params_inactive = array_merge($params_inactive, array_values($org));
            }
            $query_inactive = "
                INSERT INTO temp_inactive " .
                match ($mode) {
                    'str' => "(org_num, org_id, parent_num, name_de, name_en, type_name_de, type_name_en, type_uid, path_de, path_en, valid_from, valid_to, active)",
                    'gov' => "(org_num, org_id, parent_num, school_num, name_de, name_en, type_name_de, type_name_en, type_uid, path_de, path_en, valid_from, valid_to, active)"
                } . "
                VALUES " . implode(", ", $placeholders_inactive) . ";
            ";
            $stmt = $db->prepare($query_inactive);
            $stmt->execute($params_inactive);
            $stmt->close();

            $table = match ($mode) {
                'str' => "source__orgs",
                'gov' => "source__school_governance"
            };
            $set_clauses = [];
            foreach ($columns_to_update as $column) {
                $set_clauses[] = "$table.$column = temp_inactive.$column";
            }
            $update_query = "
                UPDATE $table
                JOIN temp_inactive ON $table.org_num = temp_inactive.org_num
                SET " . implode(", ", $set_clauses) . "
                WHERE $table.active = 1
            ";
            $db->query($update_query);
            $db->query("DROP TEMPORARY TABLE IF EXISTS temp_inactive");
        }
        $db->commit();
    } catch (Exception $e) {
        $db->rollback();
        echo "Error: " . $e->getMessage() . "\n";
    }
}

$db->query("TRUNCATE TABLE source__organisation_persons");

// Populate source__orgs and source__school_governance
$structures = ['active' => [], 'inactive' => []];
$governances = ['active' => [], 'inactive' => []];
$url = "co-brm-core/org/api/organisations?limit=1000";
foreach (tumApiFollowCursor($url) as $org) {
    echo 'Fetching: ' . json_encode($org) . "\n";
    $org_num = isset($org['uid']) ? (int)$org['uid'] : null;
    if (empty($org_num)) {
        cronWarn("Invalid org_num (uid) for org: " . json_encode($org));
        continue;
    }
    $org_id = $org['code'] ?? null;
    if (empty($org_id)) {
        echo "NULL org_id for org: " . json_encode($org) . "\n";
    }
    $parent_num = $org['parentUid'] ?? 0;
    $name_de = $org['name']['value']['de'] ?? null;
    $name_en = $org['name']['value']['en'] ?? null;
    $type_name_de = $org['type']['name']['value']['de'] ?? null;
    $type_name_en = $org['type']['name']['value']['en'] ?? null;
    $type_uid = $org['type']['uid'] ?? null;
    $path_de = $org['path']['value']['de'] ?? null;
    $path_en = $org['path']['value']['en'] ?? null;
    $valid_from = $org['validFrom'] ?? null;
    $valid_to = $org['validTo'] ?? null;
    $active = ($valid_to === null) ? 1 : 0;
    if (in_array($type_uid, ['672','28567', '28580', '28575', '28596', '28726', '28717', '30245', '29941', '29942', '29943', '30001', '30305', '30306', '29105', '28759'])
        || $org_num === 48777) { // 48777 is an exception for Straubing
        // selecting only active structural organisations of desired types
        /*
        We want these types:
        "Academic department", "Dean's Office", "School Administration,
        "Chair", "Associate Professorship", "Institute",
        "Integrative Research Institute", "Integrative Research Institutes",
        "Academic Program Administration", "Degree Program", "Academic Program", "TUM School", "Department", "University"
        */
        $structures[$active ? 'active' : 'inactive'][] = [
            'org_num' => $org_num,
            'org_id' => $org_id,
            'parent_num' => $parent_num,
            'name_de' => $name_de,
            'name_en' => $name_en,
            'type_name_de' => $type_name_de,
            'type_name_en' => $type_name_en,
            'type_uid' => $type_uid,
            'path_de' => $path_de,
            'path_en' => $path_en,
            'valid_from' => $valid_from,
            'valid_to' => $valid_to,
            'active' => $active
        ];
    } elseif (
        in_array($type_uid, ['28572', '28573', '28574']) &&
        $path_en &&
        (
            str_contains((string) $path_en, "/Schools/")
            || $org_num===49101 // 49101 is an exception for Straubing
        )
    ) {
        // only school "Dean", "Vice Dean" or "Dean of Studies"
        $governances[$active ? 'active' : 'inactive'][] = [
            'org_num' => $org_num,
            'org_id' => $org_id,
            'parent_num' => $parent_num,
            'school_num' => 0, // placeholder, updated in get_schools for active orgs
            'name_de' => $name_de,
            'name_en' => $name_en,
            'type_name_de' => $type_name_de,
            'type_name_en' => $type_name_en,
            'type_uid' => $type_uid,
            'path_de' => $path_de,
            'path_en' => $path_en,
            'valid_from' => $valid_from,
            'valid_to' => $valid_to,
            'active' => $active
        ];
    }
    if ($active) {
        // Populate source__organisation_persons
        $placeholders_relations = [];
        $params_relations = [];
        $url2 = "co-brm-core/org/api/person-organisations?limit=1000&organisation_uid=" . urlencode((string)$org['uid']);
        foreach (tumApiFollowCursor($url2) as $relation) {
            $personID = $relation['personUid'] ?? null;
            $orgUnitID = $relation['organisationUid'] ?? null;
            if (empty($personID) || empty($orgUnitID)) {
                cronWarn("Invalid personUid or organisationUid for relation: " . json_encode($relation));
                continue;
            }

            $placeholders_relations[] = "(?, ?)";
            $params_relations = array_merge($params_relations, [$personID, $orgUnitID]);
        }
        if (!empty($placeholders_relations)) {
            $query = "
        INSERT IGNORE INTO source__organisation_persons (personID, orgUnitID)
        VALUES " . implode(", ", $placeholders_relations);
            $stmt = $db->prepare($query);
            $stmt->execute($params_relations);
            $stmt->close();
        }
    }
}

insert_orgs($structures, 'str');
get_schools($governances['active']);
insert_orgs($governances, 'gov');
