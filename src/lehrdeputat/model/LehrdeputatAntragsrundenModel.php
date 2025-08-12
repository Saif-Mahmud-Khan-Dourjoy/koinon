<?php

namespace koinon\lehrdeputat\model;

use mysqli;
use mysqli_result;

readonly class LehrdeputatAntragsrundenModel
{
    public function __construct(private mysqli $db)
    {
    }

    public function getActiveLvCategories(): mysqli_result|bool
    {
        $query = "SELECT * FROM lv_category WHERE active = ?";
        return $this->db->execute_query($query, [1]);
    }

    public function getActiveSaCategories(): mysqli_result|bool
    {
        $query = "SELECT * FROM lehrdeputat__sa_category WHERE active = ?";
        return $this->db->execute_query($query, [1]);
    }

    public function getCurrentSemester(): mysqli_result|bool
    {
        $query = "SELECT * FROM semester WHERE active = ? ORDER BY startdate DESC";
        return $this->db->execute_query($query, [1]);
    }

    public function getActiveRounds(): mysqli_result|bool
    {
        $query = "SELECT name, timelimit, timestarting, id
              FROM lehrdeputat__round
              WHERE active = ?
              ORDER BY timelimit DESC, id DESC";

        return $this->db->execute_query($query, [1]);
    }


    /**
     * Returns a round by its ID.
     *
     * @param int $id The ID of the round
     * @return array{
     *     id: int,
     *     semesterid: int,
     *     name: string,
     *     sorted_name: string,
     *     timestarting: int,
     *     timelimit: int,
     *     started: bool
     * }|null
     */
    public function getRoundById(int $id): ?array
    {
        $result = $this->db->execute_query(
            "SELECT * FROM lehrdeputat__round WHERE id = ?",
            [$id]
        );

        if (!($result instanceof mysqli_result)) {
            return null;
        }

        $row = $result->fetch_assoc();

        if (!$row) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'semesterid' => (int) $row['semesterid'],
            'name' => (string) $row['name'],
            'sorted_name' => (string) $row['sorted_name'],
            'timestarting' => (int) $row['timestarting'],
            'timelimit' => (int) $row['timelimit'],
            'started' => (bool) $row['started'],
        ];
    }





    /**
     * Soft deletes a round by setting its active flag to 0.
     *
     * @param int $id The ID of the round to deactivate
     */
    public function deleteRound(int $id): void
    {
        $query = "UPDATE lehrdeputat__round SET active = ? WHERE id = ?";
        $this->db->execute_query($query, [0, $id]);
    }


    /**
     * Creates a new round entry.
     *
     * @param array{
     *     predefined_semester: int,
     *     semester: string,
     *     sort_name: string
     * } $data Associative array with semester details
     * @param int $timeLimit The limit timestamp
     * @param int $timeStarting The starting timestamp
     * @return int Inserted ID from the database
     */
    public function createRound(array $data, int $timeLimit, int $timeStarting): int
    {
        $query = "INSERT INTO lehrdeputat__round
              SET
                semesterid = ?,
                name = ?,
                sorted_name = ?,
                active = ?,
                timelimit = ?,
                timestarting = ?";

        $this->db->execute_query($query, [
            $data['predefined_semester'],
            $data['semester'],
            $data['sort_name'],
            1,
            $timeLimit,
            $timeStarting
        ]);

        return (int) $this->db->insert_id;
    }


    /**
     * @return array<string, mixed>|null
     */
    public function getActiveRoundById(int $id): array|null
    {
        $query = "SELECT * FROM lehrdeputat__round WHERE id = ? AND active = ?";
        $result = $this->db->execute_query($query, [$id, 1]);

        if ($result instanceof mysqli_result) {
            $row = $result->fetch_assoc();
            return is_array($row) ? $row : null;
        }

        return null;
    }

    /**
     * @param array{predefined_semester: int, semester: string, sort_name: string} $data
     */
    public function updateRound(int $roundId, array $data, int $timeLimit, int $timeStarting): void
    {
        $query = "UPDATE lehrdeputat__round
              SET
                  semesterid = ?,
                  name = ?,
                  sorted_name = ?,
                  timelimit = ?,
                  timestarting = ?
              WHERE id = ?";

        $this->db->execute_query($query, [
            $data['predefined_semester'], // int
            $data['semester'],           // string
            $data['sort_name'],          // string
            $timeLimit,                  // int
            $timeStarting,               // int
            $roundId                     // int
        ]);
    }


}
