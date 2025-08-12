<?php

namespace koinon\lehrevalution\models;

use mysqli;
use DateTime;
use mysqli_result;
use DateTimeInterface;

class LehrevaluationListModel
{
    public function __construct(private readonly mysqli $db)
    {
    }

    /**
     * @param \DateTimeInterface $currentTime
     * @return array<int, array<string, float|int|string|null>>
     */
    public function getActiveEvaluations(\DateTimeInterface $currentTime): array
    {
        $query = "SELECT a.id, a.official_id, a.active, a.round_id , c.name as eval_round, c.individual_times, c.timelimit, a.veranstaltung, a.type, 
                     b.name as lehrstuhl_name, a.dozent_titel, a.dozent_vorname, a.dozent_name, a.dozent2_name, 
                     a.evaluation_time, u.username, u.firstname, u.lastname, a.timestamp,a.fixed_places_enabled, a.fixed_places_number, a.evaluation_data_confirmed
              FROM `evaluation__veranstaltung` a
              JOIN `lehrstuhl` b ON a.lehrstuhl_id = b.id
              JOIN `evaluation__round` c ON a.round_id = c.id
              LEFT JOIN `user` u ON a.edit = u.id
              WHERE (c.timestarting IS NULL OR c.timestarting <= ?) 
              AND c.timelimit > ?
              AND a.active";


        $stmt = $this->db->prepare($query) ?: throw new \RuntimeException("Prepare failed");


        $timestamp = $currentTime->getTimestamp();
        $stmt->bind_param("ii", $timestamp, $timestamp);
        $stmt->execute();
        $result = $stmt->get_result() ?: throw new \RuntimeException("failed to get result");

        $prop_round_result = [];
        while ($row = $result->fetch_assoc()) {
            $prop_round_result[] = $row;
        }

        $stmt->close();
        return $prop_round_result;
    }

    /**
     * @param DateTimeInterface $currentTime
     * @return array<int, array<string, float|int|string|null>>
     */

    public function getAllEvaluations(DateTimeInterface $currentTime): array
    {
        $query = "SELECT a.id, a.official_id, a.active, c.name as eval_round, c.timelimit, a.veranstaltung, a.type, b.name as lehrstuhl_name, a.dozent_titel, a.dozent_vorname, a.dozent_name, a.dozent2_name, a.evaluation_time, u.username,u.firstname,u.lastname, a.timestamp, a.fixed_places_enabled, a.fixed_places_number, a.evaluation_data_confirmed
        FROM `evaluation__veranstaltung` a
        JOIN `lehrstuhl` b ON a.lehrstuhl_id = b.id
        JOIN `evaluation__round` c ON a.round_id = c.id
        LEFT JOIN `user` u ON a.edit = u.id
        WHERE (c.timestarting IS NULL OR c.timestarting <= ?)
        AND c.timelimit > ?";


        $stmt = $this->db->prepare($query) ?: throw new \RuntimeException("Prepare failed");


        $timestamp = $currentTime->getTimestamp();
        $stmt->bind_param("ii", $timestamp, $timestamp);
        $stmt->execute();
        $result = $stmt->get_result() ?: throw new \RuntimeException("failed to get result");

        $prop_round_result = [];
        while ($row = $result->fetch_assoc()) {

            $prop_round_result[] = $row;
        }

        $stmt->close();
        return $prop_round_result;
    }

    /**
     * @return array<int, array{name: string, eva_id: int , art_en:string}>
     */
    public function getVorlesungTypes(): array
    {
        $query = "SELECT name, eva_id,art_en FROM vorlesung_type WHERE active";
        $result = $this->db->execute_query($query) ?: throw new \RuntimeException("failed to get result");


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
     * @param DateTimeInterface $time
     * @return array<int, array{
     *     id: int,
     *     name: string|null,
     *     sorted_name: string|null,
     *     timelimit: int|null,
     *     individual_times: bool,
     *     eva_start: DateTime|null,
     *     eva_end: DateTime|null
     * }>
     * @throws \RuntimeException
     */
    public function getActiveEvaluationRounds(DateTimeInterface $time): array
    {
        $query = "SELECT * FROM evaluation__round 
          WHERE (timestarting IS NULL OR timestarting <= ?) 
          AND timelimit > ? 
          AND active 
          ORDER BY timelimit ASC";

        $stmt = $this->db->prepare($query) ?: throw new \RuntimeException("failed to prepare");

        $timestamp1 = $time->getTimestamp();
        $timestamp2 = $timestamp1;

        $stmt->bind_param('ii', $timestamp1, $timestamp2);
        $stmt->execute();

        $result = $stmt->get_result() ?: throw new \RuntimeException("failed to get result");

        $propRounds = [];
        while ($row = $result->fetch_assoc()) {
            $propRounds[(int)$row['id']] = [
                'id' => (int)$row['id'],
                'name' => $row['name'] !== null ? (string)$row['name'] : null,
                'sorted_name' => $row['sorted_name'] !== null ? (string)$row['sorted_name'] : null,
                'timelimit' => $row['timelimit'] !== null ? (int)$row['timelimit'] : null,
                'individual_times' => (bool)$row['individual_times'],
                'eva_start' => $row['timeframe_start'] !== null ? new DateTime((string)$row['timeframe_start']) : null,
                'eva_end' => $row['timeframe_end'] !== null ? new DateTime((string)$row['timeframe_end']) : null,
            ];
        }

        $stmt->close();
        return $propRounds;
    }


    /**
     * @return array<int|string, array<int|string, array<string, float|int|string|null>|float|int|string|null>>
     */
    public function evaluationRounds()
    {
        $query = "SELECT * FROM evaluation__round WHERE active ORDER BY timelimit DESC";
        $stmt = $this->db->prepare($query) ?: throw new \RuntimeException("failed to prepare");
        $stmt->execute();
        $result = $stmt->get_result() ?: throw new \RuntimeException("failed to get result");

        $round = [];
        $evaround = [];
        $round_max = ['value' => 0, 'id' => 0];

        while ($row = $result->fetch_assoc()) {
            $round[$row['id']] = $row['name'];
            $evaround[$row['id']] = [
                'sorted_name' => $row['sorted_name'],
                'timelimit' => $row['timelimit']
            ];
            if ($round_max['value'] < $row['timelimit']) {
                $round_max['value'] = $row['timelimit'];
                $round_max['id'] = $row['id'];
            }
        }

        return [
            'round' => $round,
            'evaround' => $evaround,
            'round_max' => $round_max
        ];
    }

    /**
     * @param  int $evaluationId
     * @return array<string, float|string|int|null>|null
     */
    public function getEvaluationById(int $evaluationId): ?array
    {
        $query = "
        SELECT a.*, r.name AS eval_round
        FROM evaluation__veranstaltung AS a
        JOIN evaluation__round AS r ON a.round_id = r.id
        WHERE a.active AND a.id = ?
    ";

        $stmt = $this->db->prepare($query) ?: throw new \RuntimeException("failed to prepare");
        $stmt->bind_param('i', $evaluationId);
        $stmt->execute();
        $result = $stmt->get_result() ?: throw new \RuntimeException("failed to get result");

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            return $row ?: null; // Convert false to null
        }

        return null; // Return null if no evaluation is found
    }

    public function deleteEvaluation(int $evaluationId): bool
    {
        $query = "
        UPDATE evaluation__veranstaltung
        SET active = 0
        WHERE id = ?
    ";

        $stmt = $this->db->prepare($query) ?: throw new \RuntimeException("failed to prepare");
        $stmt->bind_param('i', $evaluationId);
        return $stmt->execute();
    }

    /**
     * @param string $internal_unique
     * @param array<string, bool|DateTime|float|int|string|null> $data
     * @param array<string , string> $dozentDetails
     * @param int $userId
     * @param int $evaluationId
     * @param int $orgId
     * @param string $evalTimeSelected
     * @param DateTime $time
     * @return bool
     * @throws \DateMalformedStringException
     */
    public function updateEvaluation(string $internal_unique, array $data, array $dozentDetails, int $userId, int $evaluationId, int $orgId, string $evalTimeSelected, DateTime $time, ?int $evaluationDataConfirmed): bool
    {
        global $db;
        $fixedPlacesEnabled = !empty($data['fixed_places']) ? 1 : null;
        $fixedPlacesNumber  = null;
        if ($fixedPlacesEnabled === 1
            && isset($data['fixed_places_number'])
            && is_numeric($data['fixed_places_number'])
        ) {
            $fixedPlacesNumber = (int)$data['fixed_places_number'];
        }
        $query = "UPDATE evaluation__veranstaltung
    SET
        `internal_unique` = ?,
        `veranstaltung` = ?,
        `type` = ?,
        `tumonlinelv` = ?,
        `dozent_titel` = ?,
        `dozent_name` = ?,
        `dozent_vorname` = ?,
        `dozent_mail` = ?,
        `dozent2_titel` = ?,
        `dozent2_name` = ?,
        `dozent2_vorname` = ?,
        `dozent2_mail` = ?,
        `dozent2_tumid` = ?,
        `dozent3_titel` = ?,
        `dozent3_name` = ?,
        `dozent3_vorname` = ?,
        `dozent3_mail` = ?,
        `dozent3_tumid` = ?,
        `dozent4_titel` = ?,
        `dozent4_name` = ?,
        `dozent4_vorname` = ?,
        `dozent4_mail` = ?,
        `dozent4_tumid` = ?,
        `dozent5_titel` = ?,
        `dozent5_name` = ?,
        `dozent5_vorname` = ?,
        `dozent5_mail` = ?,
        `dozent5_tumid` = ?,
        `comment` = ?,
        `fixed_places_enabled`= ?,
        `fixed_places_number`= ?,
        `evaluation_data_confirmed` = ?";

        // Dynamically append `$evalTimeSelected` if required
        $params = [
            $internal_unique,
            $data['veranstaltung'],
            $data['vl_type'],
            $data['tumonlinelv'],
            $dozentDetails['title'],
            $dozentDetails['lastname'],
            $dozentDetails['firstname'],
            $dozentDetails['mail'],
            $dozentDetails['title2'],
            $dozentDetails['lastname2'],
            $dozentDetails['firstname2'],
            $dozentDetails['mail2'],
            $dozentDetails['tumid2'],
            $dozentDetails['title3'],
            $dozentDetails['lastname3'],
            $dozentDetails['firstname3'],
            $dozentDetails['mail3'],
            $dozentDetails['tumid3'],
            $dozentDetails['title4'],
            $dozentDetails['lastname4'],
            $dozentDetails['firstname4'],
            $dozentDetails['mail4'],
            $dozentDetails['tumid4'],
            $dozentDetails['title5'],
            $dozentDetails['lastname5'],
            $dozentDetails['firstname5'],
            $dozentDetails['mail5'],
            $dozentDetails['tumid5'],
            $data['comment'],
            $fixedPlacesEnabled,
            $fixedPlacesNumber,
            $evaluationDataConfirmed,
        ];

        // If `$evalTimeSelected` exists, append it to the query and parameters
        if ($evaluationId && !empty($evalTimeSelected)) {
            $evalTimeSelected = new DateTime($evalTimeSelected);
            $query .= ", `evaluation_time` = ?";
            $params[] = $evalTimeSelected->format('Y/m/d H:i:s');
        }

        // Final query part
        $query .= ", `edit` = ?, `timestamp` = ? WHERE `id` = ? AND `lehrstuhl_id` = ?";

        // Add remaining parameters
        $params[] = $userId;
        $params[] = $time->getTimestamp();
        $params[] = $evaluationId;
        $params[] = $orgId;

        // Execute the query
        return $db->execute_query($query, $params);
    }

}
