<?php

namespace koinon\lehrevalution\models;

use mysqli;
use DateTime;
use mysqli_result;

class LehrevalutionModel
{
    public function __construct(private readonly mysqli $db)
    {
    }

    public function delete(int $id, int $org): void
    {
        $query = "UPDATE evaluation__veranstaltung SET active=0 WHERE id=? AND lehrstuhl_id=?";
        $this->db->execute_query($query, [$id, $org]);
    }

    /**
     * @return array<string,int|string|float|null>|null
     */
    public function getEvaReq(int $id, int $org): ?array
    {
        $query = "SELECT * FROM evaluation__veranstaltung WHERE id=? AND active AND lehrstuhl_id=?";
        $result = $this->db->execute_query($query, [$id, $org]);
        if (!($result instanceof mysqli_result)) {
            return null;
        }

        $eval_req = $result->fetch_assoc();
        if ($eval_req === false) {
            return null;
        }

        return $eval_req;
    }

    /**
     * @return array<int, array{name: string, eva_id: int , art_en:string}>
     */
    public function getVlTypeOptions(): array
    {
        $query = "SELECT name, eva_id,art_en FROM vorlesung_type WHERE active";
        $result = $this->db->execute_query($query);
        if (!($result instanceof mysqli_result)) {
            return [];
        }

        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $vl_type_options = [];
        foreach ($rows as $row) {
            $vl_type_options[] = [
                'name' => (string)$row['name'],
                'eva_id' => (int)$row['eva_id'],
                'art_en' => (string)$row['art_en'],
            ];
        }

        return $vl_type_options;
    }

    /**
     * @return array<string, string>
     */
    public function getTumoToEvaMapping(): array
    {
        $query = "SELECT tumonline, evasys FROM evaluation__toeva";
        $result = $this->db->execute_query($query);
        if (!$result instanceof mysqli_result) {
            return [];
        }
        $rows = $result->fetch_all(MYSQLI_ASSOC);

        // Process the result to create the tumo_to_eva mapping
        $tumo_to_eva = [];
        foreach ($rows as $row) {
            $tumo_to_eva[(string)$row['tumonline']] = (string)$row['evasys'];
        }

        return $tumo_to_eva;
    }

    /**
     * @param string $orgId
     * @return (array{lrz: int, tumonline_orgid: string|null})
     */
    public function getChairDetailsByOrg($orgId)
    {
        $query = "SELECT lrz, tumonline_orgid FROM lehrstuhl WHERE active AND id = ?";
        $result = $this->db->execute_query($query, [$orgId]);
        if (!($result instanceof mysqli_result)) {
            return [
                'lrz' => 0,
                'tumonline_orgid' => null,
            ];
        }
        $chair_org = $result->fetch_assoc();
        if ($chair_org === false) {
            return [
                'lrz' => 0,
                'tumonline_orgid' => null,
            ];
        }
        return [
            'lrz' => isset($chair_org['lrz']) ? (int) $chair_org['lrz'] : 0,
            'tumonline_orgid' => isset($chair_org['tumonline_orgid']) ? (string) $chair_org['tumonline_orgid'] : null,
        ];
    }
    /**
     * @param int $currentTime Unix timestamp
     * @return array<int, array{
     *       id: int,
     *       name: string,
     *       sorted_name: string,
     *       timelimit: int,
     *       individual_times: bool,
     *       eva_start: DateTime,
     *       eva_end: DateTime,
     *   }>
     */

    public function getActiveEvaluationRounds(int $currentTime): array
    {
        $query = "
        SELECT * 
        FROM evaluation__round 
        WHERE (timestarting IS NULL OR timestarting <= ?) 
        AND timelimit > ? 
        AND active 
        ORDER BY timelimit ASC";
        $result = $this->db->execute_query($query, [$currentTime, $currentTime]);
        $prop_round = [];
        if (!$result instanceof mysqli_result) {
            return $prop_round;
        }

        while ($row = $result->fetch_assoc()) {
            /**
             * @phpstan-var array{
             *       id: int,
             *       name: string,
             *       sorted_name: string,
             *       timelimit: int,
             *       individual_times: bool,
             *       timeframe_start: string,
             *       timeframe_end: string,
             *   } $row
             */

            $prop_round[$row['id']] = [
                'id' => $row['id'],
                'name' => $row['name'],
                'sorted_name' => $row['sorted_name'],
                'timelimit' => $row['timelimit'],
                'individual_times' => boolval($row['individual_times']),
                'eva_start' => new DateTime($row['timeframe_start']),
                'eva_end' => new DateTime($row['timeframe_end']),
            ];
        }

        return $prop_round;
    }
    /**
     *
     * @return array{
     *     round: array<int, string>,
     *     evaround: array<int, array{
     *         sorted_name: string,
     *         timelimit: int
     *     }>,
     *     round_max: array{
     *         value: int,
     *         id: int
     *     }
     * }
     */

    public function getEvaluationRounds(): array
    {
        $query = "SELECT * FROM evaluation__round WHERE active ORDER BY timelimit DESC";
        $result = $this->db->execute_query($query);
        if (!$result instanceof \mysqli_result) {
            return [
                'round' => [],
                'evaround' => [],
                'round_max' => ['value' => 0, 'id' => 0],
            ];
        }
        /** @var array<int, string>  */
        $round = [];
        /** @var array<int, array{sorted_name: string, timelimit: int}> */
        $evaround = [];
        /** @var array{value: int, id: int} */
        $round_max = ['value' => 0, 'id' => 0];

        while ($row = $result->fetch_assoc()) {
            $id = (int) $row['id'];
            $name = (string) $row['name'];
            $sortedName = (string) $row['sorted_name'];
            $timelimit = (int) $row['timelimit'];

            $round[$id] = $name;
            $evaround[$id] = [
                'sorted_name' => $sortedName,
                'timelimit' => $timelimit
            ];
            if ($round_max['value'] < $timelimit) {
                $round_max['value'] = $timelimit;
                $round_max['id'] = $id;
            }
        }

        return [
            'round' => $round,
            'evaround' => $evaround,
            'round_max' => $round_max
        ];
    }
    //    /**
    //     * @return array<int, array{
    //     *     id: int,
    //     *     name: string,
    //     *     short: string
    //     * }>
    //     */
    //    public function getActiveStudiengangs(): array
    //    {
    //        $query = "SELECT * FROM studiengang WHERE active";
    //        $result = $this->db->execute_query($query);
    //        /** @var array<int, array{id: int, name: string, short: string}>  */
    //        $studiengang = [];
    //       if (!$result instanceof mysqli_result) {
    //           return $studiengang;
    //       }
    //        while ($row = $result->fetch_assoc()) {
    //            $id = (int) $row['id'];
    //            $name = (string) $row['name'];
    //            $short = (string) $row['short'];
    //
    //            $studiengang[$id] = [
    //                'id' => $id,
    //                'name' => $name,
    //                'short' => $short
    //            ];
    //        }
    //
    //        return $studiengang;
    //    }
    /**
     * @return array<string, float|int|string|null>|false|null
     */
    public function getEvaluationVeranstaltung(int $eva_id, int $org_id): false|array|null
    {
        $query = "SELECT * FROM evaluation__veranstaltung WHERE id = ? AND active AND lehrstuhl_id = ?";
        $result = $this->db->execute_query($query, [$eva_id, $org_id]);
        if (!$result instanceof mysqli_result) {
            return false;
        }

        if ($result->num_rows !== 1) {
            return null;
        }

        return $result->fetch_assoc();
    }

    /**
     * @param non-empty-array<int<1,5>, array{
     *     lastname: string,
     *     firstname: string,
     *     mail: string,
     *     title: string,
     *     id: int|string
     * }> $dozents
     * @param array<string, mixed> $request
     * @param array<string, mixed> $userdata
     * @param array<string, mixed> $eva
     * @param string $eval_time_selected
     */
    public function saveEvaluationVeranstaltung(array $dozents, array $request, array $userdata, array $eva, $eval_time_selected, int $time, int $roundId, int $evaId, int $evaluation_data_confirmed): bool
    {
        $db = $this->db;

        // Prepare dozent fields
        $dozentFields = [];
        for ($i = 1; $i <= 5; $i++) {
            $dozentFields["dozent{$i}_lastname"] = $dozents[$i]['lastname'] ?? '';
            $dozentFields["dozent{$i}_firstname"] = $dozents[$i]['firstname'] ?? '';
            $dozentFields["dozent{$i}_mail"] = $dozents[$i]['mail'] ?? '';
            $dozentFields["dozent{$i}_tumid"] = $dozents[$i]['id'] ?? '';
            $dozentFields["dozent{$i}_title"] = $dozents[$i]['title'] ?? '';
        }
        $fixedPlacesEnabled = isset($request['post']['fixed_places']) &&
        $request['post']['fixed_places'] ? 1 : null;
        $fixedPlacesNumber = null;
        if ($fixedPlacesEnabled === 1 && !empty($request['post']['fixed_places_number'])) {
            $fixedPlacesNumber = (int)$request['post']['fixed_places_number'];
        }

        // Determine insert or update
        $params = [];
        $addNewFields = '';
        $whereClause = '';
        $insertUpdate = '';
        if ($evaId == 0) {
            $newId = 1;
            // Generate a new official ID
            $genIdQuery = $db->execute_query("SELECT MAX(official_id) as max FROM evaluation__veranstaltung WHERE round_id=?", [$roundId]);

            if ($genIdQuery instanceof \mysqli_result) {
                $genId = $genIdQuery->fetch_assoc();
                if ($genId !== null && isset($genId['max'])) {
                    $newId = ((int) $genId['max']) + 1;
                }
            }

            $insertUpdate = 'INSERT INTO';
            $addNewFields = ", `round_id`='$roundId',
                          `official_id`='$newId',
                          `lehrstuhl_id`='{$userdata['org']}'";
        } else {
            $insertUpdate = 'UPDATE';
            $whereClause = "WHERE `id`='{$request['get']['edit']}' AND `lehrstuhl_id`='{$userdata['org']}'";
        }

        // Internal unique field
        $internalUnique = "{$eva['round_id']}_{$request['post']['tumonlinelv']}_{$request['post']['vl_type']}";

        // Prepare the SQL query
        $query = $insertUpdate . " evaluation__veranstaltung SET
        `internal_unique`=?,
        `veranstaltung`=?,
        `type`=?,
        `tumonlinelv`=?,
        `dozent_titel`=?,
        `dozent_name`=?,
        `dozent_vorname`=?,
        `dozent_mail`=?,
        `dozent2_titel`=?,
        `dozent2_name`=?,
        `dozent2_vorname`=?,
        `dozent2_mail`=?,
        `dozent2_tumid`=?,
        `dozent3_titel`=?,
        `dozent3_name`=?,
        `dozent3_vorname`=?,
        `dozent3_mail`=?,
        `dozent3_tumid`=?,
        `dozent4_titel`=?,
        `dozent4_name`=?,
        `dozent4_vorname`=?,
        `dozent4_mail`=?,
        `dozent4_tumid`=?,
        `dozent5_titel`=?,
        `dozent5_name`=?,
        `dozent5_vorname`=?,
        `dozent5_mail`=?,
        `dozent5_tumid`=?,
        `comment`=?,
        `fixed_places_enabled`=?,
        `fixed_places_number`=?,
        {$eval_time_selected}
        `edit`=?,
        `timestamp`=?,
        `evaluation_data_confirmed`=?
        $addNewFields $whereClause";

        // Add all parameters in order
        array_push(
            $params,
            $internalUnique,
            $request['post']['veranstaltung'],
            $request['post']['vl_type'],
            $request['post']['tumonlinelv'],
            $dozents[1]['title'] ?? '',
            $dozents[1]['lastname'] ?? '',
            $dozents[1]['firstname'] ?? '',
            $dozents[1]['mail'] ?? '',
            $dozents[2]['title'] ?? '',
            $dozents[2]['lastname'] ?? '',
            $dozents[2]['firstname'] ?? '',
            $dozents[2]['mail'] ?? '',
            $dozents[2]['id'] ?? '',
            $dozents[3]['title'] ?? '',
            $dozents[3]['lastname'] ?? '',
            $dozents[3]['firstname'] ?? '',
            $dozents[3]['mail'] ?? '',
            $dozents[3]['id'] ?? '',
            $dozents[4]['title'] ?? '',
            $dozents[4]['lastname'] ?? '',
            $dozents[4]['firstname'] ?? '',
            $dozents[4]['mail'] ?? '',
            $dozents[4]['id'] ?? '',
            $dozents[5]['title'] ?? '',
            $dozents[5]['lastname'] ?? '',
            $dozents[5]['firstname'] ?? '',
            $dozents[5]['mail'] ?? '',
            $dozents[5]['id'] ?? '',
            $request['post']['comment'],
            $fixedPlacesEnabled,
            $fixedPlacesNumber,
            $userdata['id'],
            $time,
            $evaluation_data_confirmed,
        );

        // Execute the query
        $db->execute_query($query, $params);

        return $db->affected_rows > 0;
    }
    /**
     * @return list<array<int, string>>
     */
    public function getActiveEvaluationVeranstaltungen(int $lehrstuhlId, int $roundId): array
    {
        $query = "SELECT * FROM evaluation__veranstaltung WHERE active AND lehrstuhl_id = ? AND round_id = ?";
        $result = $this->db->execute_query($query, [$lehrstuhlId, $roundId]);

        if (!($result instanceof mysqli_result)) {
            return [];
        }
        return $result->fetch_all(MYSQLI_ASSOC);
    }
}
