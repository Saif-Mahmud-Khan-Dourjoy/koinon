<?php

namespace koinon\lehrevalution\models;

use Exception;
use mysqli;
use DateTime;
use mysqli_result;

class LehrevalutionAntragsrundenModel
{
    public function __construct(private readonly mysqli $db)
    {
    }

    /**
     * Retrieves all active semesters from the database.
     *
     * @return array{
     *     semesters: array<int, array{
     *         title: string,
     *         tumonline_short: string,
     *         startdate: DateTime,
     *         enddate: DateTime,
     *         tumonline_s: string,
     *         eva_id: int|null
     *     }>,
     *     selectSem: array<int, string>
     * }
     *
     * @throws Exception if the database query fails.
     */
    public function getActiveSemesters(): array
    {
        $query = "SELECT * FROM semester WHERE active ORDER BY startdate DESC";
        $result = $this->db->execute_query($query);

        if (!$result) {
            throw new Exception("Database query failed: " . (string) $this->db->error);
        }

        /** @var array<int, array{title: string, tumonline_short: string, startdate: DateTime, enddate: DateTime, tumonline_s: string, eva_id: int|null}> $semesters */
        $semesters = [];

        /** @var array<int, string> $selectSem */
        $selectSem = [0 => (string) vars('preselect_option')];

        if ($result instanceof mysqli_result) {
            while ($row = $result->fetch_assoc()) {
                $semesterId = (int) $row['semesterid'];

                $semesters[$semesterId] = [
                    'title' => (string) $row['title'],
                    'tumonline_short' => (string) $row['tumonline_short'],
                    'startdate' => new DateTime((string) $row['startdate']),
                    'enddate' => new DateTime((string) $row['enddate']),
                    'tumonline_s' => (string) $row['tumonline_semester'],
                    'eva_id' => isset($row['eva_id']) ? (int) $row['eva_id'] : null,
                ];

                $selectSem[$semesterId] = (string) $row['title'];
            }
        }

        return ['semesters' => $semesters, 'selectSem' => $selectSem];
    }


    public function deactivateRound(int $roundId): bool
    {
        $query = "UPDATE evaluation__round SET active = 0 WHERE id = ?";
        $stmt = $this->db->prepare($query);

        if (!$stmt) {
            throw new Exception("Failed to prepare query: " . $this->db->error);
        }

        $stmt->bind_param('i', $roundId);
        $result = $stmt->execute();
        $stmt->close();

        return $result;
    }

    /**
     * @return array<string, mixed>|null
     * @throws Exception
     */
    public function getRoundById(int $roundId): ?array
    {
        $query = "SELECT * FROM evaluation__round WHERE id = ?";
        $stmt = $this->db->prepare($query);

        if (!$stmt) {
            throw new Exception("Failed to prepare query: " . $this->db->error);
        }

        $stmt->bind_param('i', $roundId);
        $stmt->execute();

        $result = $stmt->get_result();
        if ($result === false) {
            $stmt->close();
            throw new Exception("Failed to get result: " . $this->db->error);
        }

        $round = $result->fetch_assoc();
        $stmt->close();

        /** @var array<string, mixed>|null $round */
        return $round ?: null;
    }


    /**
     * Adds a new evaluation round.
     *
     * @param array{
     *     date_end_round: string,
     *     date_start_round: string,
     *     eva_timeframe_start: string,
     *     eva_timeframe_end: string,
     *     predefined_semester: int|string,
     *     semester: string,
     *     sort_name: string,
     *     individual_times: int|string
     * } $data Input data for the evaluation round.
     *
     * @return bool True on successful insertion, false otherwise.
     *
     * @throws Exception If date parsing fails.
     */
    public function addEvaluationRound(array $data): bool
    {
        global $db;

        // Parse date_end_round
        $round_limit = explode('.', (string)$data['date_end_round']);
        if (count($round_limit) != 3) {
            $round_limit_tmp = explode('-', (string)$data['date_end_round']);
            $round_limit = [$round_limit_tmp[2], $round_limit_tmp[1], $round_limit_tmp[0]];
        }
        $round_limit_ts = mktime(23, 59, 59, (int) $round_limit[1], (int) $round_limit[0], (int) $round_limit[2]);

        // Parse date_start_round
        $round_start = explode('.', (string)$data['date_start_round']);
        if (count($round_start) != 3) {
            $round_start_tmp = explode('-', (string)$data['date_start_round']);
            $round_start = [$round_start_tmp[2], $round_start_tmp[1], $round_start_tmp[0]];
        }
        $round_start_ts = mktime(0, 0, 1, (int) $round_start[1], (int) $round_start[0], (int) $round_start[2]);

        // Format the timeframe
        $timeframe_start_DT = valid_date($data['eva_timeframe_start']);

        if (!$timeframe_start_DT instanceof \DateTime) {
            throw new \Exception('Invalid eva_timeframe_start date format');
        }

        $ts_start = $timeframe_start_DT->format('Y-m-d');
        $timeframe_end_DT = valid_date($data['eva_timeframe_end']);

        if (!$timeframe_end_DT instanceof \DateTime) {
            throw new \Exception('Invalid eva_timeframe_end date format');
        }
        $ts_end = $timeframe_end_DT->format('Y-m-d');

        // Sanitize sorted_name
        $data['sort_name'] = preg_replace('/[^A-Za-z0-9\-]/', '', (string)$data['sort_name']);

        // Insert into database
        $query = "INSERT INTO evaluation__round
                  SET
                      semesterid='" . $db->real_escape_string($data['predefined_semester']) . "',
                      name='" . $db->real_escape_string($data['semester']) . "',
                      sorted_name='" . $db->real_escape_string($data['sort_name']) . "',
                      active=1,
                      timelimit='" . $db->real_escape_string($round_limit_ts) . "',
                      timestarting='" . $db->real_escape_string($round_start_ts) . "',
                      timeframe_start='" . $db->real_escape_string($ts_start) . "',
                      timeframe_end='" . $db->real_escape_string($ts_end) . "',
                      individual_times='" . $db->real_escape_string($data['individual_times']) . "'";

        return $db->execute_query($query);
    }

    /**
     * Retrieves an active evaluation round by its ID.
     *
     * @param int $id The round ID.
     * @return array<string, mixed>|null Associative array of the round data or null if not found.
     */
    public function getActiveRoundById(int $id): ?array
    {
        global $db;

        $escapedId = $db->real_escape_string((string) $id);
        $query = "SELECT * FROM evaluation__round WHERE id='" . $escapedId . "' AND active";

        $result = $db->execute_query($query);

        if ($result instanceof mysqli_result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if ($row !== false && $row !== null) {
                return $row;
            }
        }

        return null;
    }


    /**
     * Updates an evaluation round with the given data.
     *
     * @param int $roundId The ID of the evaluation round to update.
     * @param array{
     *     predefined_semester: int|null,
     *     semester: string|null,
     *     sort_name: string|null,
     *     timelimit: int|null,
     *     timestarting: int|null,
     *     timeframe_start: string|null,
     *     timeframe_end: string|null,
     *     individual_times: int|null
     * } $data Associative array with evaluation round data.
     *
     * @return bool Returns true on success.
     *
     * @throws Exception If preparing or executing the statement fails.
     */
    public function updateEvaluationRound(int $roundId, array $data): bool
    {

        $query = "UPDATE evaluation__round
                  SET
                      semesterid = ?,
                      name = ?,
                      sorted_name = ?,
                      timelimit = ?,
                      timestarting = ?,
                      timeframe_start = ?,
                      timeframe_end = ?,
                      individual_times = ?
                  WHERE id = ?";

        $stmt = $this->db->prepare($query);

        if (!$stmt) {
            throw new Exception("Failed to prepare statement: " . $this->db->error);
        }

        $stmt->bind_param(
            "ssssssssi",
            $data['predefined_semester'],
            $data['semester'],
            $data['sort_name'],
            $data['timelimit'],
            $data['timestarting'],
            $data['timeframe_start'],
            $data['timeframe_end'],
            $data['individual_times'],
            $roundId
        );

        if (!$stmt->execute()) {
            throw new Exception("Failed to execute query: " . $stmt->error);
        }

        $stmt->close();
        return true;
    }


    /**
     * Retrieves all active evaluation rounds ordered by timelimit descending.
     *
     * @return array<int, array{
     *     name: string|null,
     *     timestarting: int|null,
     *     timelimit: int|null,
     *     id: int
     * }>
     *
     * @throws Exception If the query fails.
     */
    public function getAllEvaluationRounds(): array
    {
        $query = "SELECT name, timestarting, timelimit, id
              FROM evaluation__round
              WHERE active = 1
              ORDER BY timelimit DESC";

        $result = $this->db->execute_query($query);

        if (!$result || !($result instanceof mysqli_result)) {
            throw new Exception("Failed to fetch evaluation rounds: " . $this->db->error);
        }

        $rounds = [];

        while ($row = $result->fetch_assoc()) {
            $rounds[] = [
                'name' => isset($row['name']) ? (string)$row['name'] : null,
                'timestarting' => isset($row['timestarting']) ? (int)$row['timestarting'] : null,
                'timelimit' => isset($row['timelimit']) ? (int)$row['timelimit'] : null,
                'id' => (int)$row['id'],
            ];
        }

        return $rounds;
    }


    public function getEventCountByRoundId(int $roundId): int
    {
        $query = "SELECT COUNT(*) as amount 
              FROM evaluation__veranstaltung 
              WHERE round_id = ? AND active";

        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            throw new Exception("Failed to prepare statement: " . $this->db->error);
        }

        $stmt->bind_param("i", $roundId);
        $stmt->execute();
        $result = $stmt->get_result();

        if (!$result) {
            $stmt->close();
            return 0; // No result means 0 count
        }

        $data = $result->fetch_assoc();

        $stmt->close();

        return isset($data['amount']) ? (int)$data['amount'] : 0;
    }

}
