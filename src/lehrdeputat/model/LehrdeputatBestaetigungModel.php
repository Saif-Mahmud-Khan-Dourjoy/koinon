<?php

namespace koinon\lehrdeputat\model;

use mysqli;
use mysqli_result;

readonly class LehrdeputatBestaetigungModel
{
    public function __construct(private mysqli $db)
    {

    }

    /**
     * @param int $currentTime
     * @return mysqli_result|false
     */
    public function getCurrentRounds(int $currentTime): mysqli_result|false
    {
        $sql = "
        SELECT *
          FROM lehrdeputat__round
         WHERE (timestarting IS NULL OR timestarting <= ?)
           AND timelimit > ?
           AND active = ?
         ORDER BY timelimit
    ";

        $result = $this->db->execute_query($sql, [$currentTime, $currentTime, 1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * @return mysqli_result|false
     */
    public function getLatestActiveRounds(): mysqli_result|false
    {
        $sql = "
        SELECT *
          FROM lehrdeputat__round
         WHERE active = ?
         ORDER BY timelimit DESC, id DESC
         LIMIT 6
    ";

        $result = $this->db->execute_query($sql, [1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * @return mysqli_result|false
     */
    public function getActiveLvCategoriesQuery(): mysqli_result|false
    {
        $sql = "SELECT * FROM lv_category WHERE active = ?";

        $result = $this->db->execute_query($sql, [1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;

    }


    /**
     * @return mysqli_result|false
     */
    public function getActiveSaCategoriesQuery(): mysqli_result|false
    {
        $sql = "SELECT * FROM lehrdeputat__sa_category WHERE active = ?";

        $result = $this->db->execute_query($sql, [1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;

    }


    /**
     * @param int $roundId
     * @param int $userId
     * @param int $submitId
     * @return mysqli_result|false
     */
    public function getUserRoundQuery(int $roundId, int $userId, int $submitId): mysqli_result|false
    {
        $sql = "
        SELECT l.round_id, u.id as user_id
        FROM lehrdeputat__user l
        JOIN user u ON l.user_id = u.id
        WHERE l.active = ?
          AND l.round_id = ?
          AND u.id = ?
          AND l.id = ?
    ";

        $result = $this->db->execute_query($sql, [1, $roundId, $userId, $submitId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;

    }


    public function approveUserSubmission(
        int    $userId,
        int    $roundId,
        int    $submitId,
        string $comment,
        int $timestamp
    ): mysqli_result|bool {
        $sql = "
            UPDATE lehrdeputat__user 
            SET approved = ?, 
                submit_comment = ?, 
                timestamp = ? 
            WHERE user_id = ? 
            AND round_id = ? 
            AND id = ? 
            AND active = ?
        ";

        $result = $this->db->execute_query($sql, [1, $comment, $timestamp, $userId, $roundId, $submitId, 1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }

    public function getUserSubmissionDetails(
        int $roundId,
        int $submitId,
        int $userId
    ): false|mysqli_result {
        $query = "
        SELECT 
            u.id as user_id, 
            l.id as lid, 
            u.firstname, 
            u.lastname, 
            a.bezeichnung, 
            l.lehrverpflichtung, 
            l.approved, 
            l.round_id, 
            l.submit_comment,
            l.timestamp, 
            l.lehrstuhl_id, 
            ls.name as lehrstuhl 
        FROM lehrdeputat__user as l 
        JOIN user as u ON l.user_id = u.id 
        JOIN lehrstuhl ls ON l.lehrstuhl_id = ls.id 
        LEFT JOIN lehrdeputat__amtsbezeichnung a ON l.amtsbezeichnung_id = a.id 
        WHERE l.active = ?
          AND l.round_id = ? 
          AND l.id = ? 
          AND u.id = ?
    ";


        $result = $this->db->execute_query($query, [1, $roundId, $submitId, $userId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    public function getSubmittedByRoundAndLehrstuhl(int $roundId, int $lehrstuhlId): false|mysqli_result
    {
        $query = "
        SELECT * 
        FROM lehrdeputat__submitted 
        WHERE round_id = ? 
          AND lehrstuhl_id = ?
    ";

        $result = $this->db->execute_query($query, [$roundId, $lehrstuhlId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    public function getActiveUserLehrveranstaltungen(int $lehrstuhlId, int $roundId, int $userId): mysqli_result|bool
    {
        $query = "
        SELECT 
            v.title, 
            v.id, 
            v.type, 
            v.interdisciplinary, 
            v.sto_vorgesehen, 
            v.sws, 
            v.block, 
            v.teilnehmer, 
            l.percentage 
        FROM lehrdeputat__veranstaltungen AS v 
        JOIN lehrdeputat__lv_user AS l ON v.id = l.lv_id 
        WHERE v.active = ?
          AND l.active = ?
          AND v.lehrstuhl_id = ?
          AND v.round_id = ?
          AND l.user_id = ?
    ";

        // Pass active=1 for both v.active and l.active
        $result = $this->db->execute_query($query, [1, 1, $lehrstuhlId, $roundId, $userId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;

    }


    public function getActiveUserArbeiten(int $lehrstuhlId, int $roundId, int $userId): mysqli_result|bool
    {
        $query = "
        SELECT * 
        FROM lehrdeputat__arbeiten as a 
        WHERE a.active = ? 
          AND a.lehrstuhl_id = ? 
          AND a.round_id = ? 
          AND a.user_id = ?
    ";

        return $this->db->execute_query($query, [1, $lehrstuhlId, $roundId, $userId]);
    }


    public function getAnrechenbarSum(int $roundId, int $userId, int $lehrstuhlId): mysqli_result|false
    {
        $query = "
        SELECT SUM(c.faktor) AS anrechenbar 
        FROM lehrdeputat__arbeiten AS a 
        JOIN lehrdeputat__sa_category AS c ON a.sa_category = c.id 
        WHERE a.active = ? 
          AND a.round_id = ? 
          AND a.user_id = ? 
          AND a.lehrstuhl_id = ? 
        GROUP BY a.user_id
    ";

        $result = $this->db->execute_query($query, [1, $roundId, $userId, $lehrstuhlId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Get active users for a given Lehrveranstaltung (lv) by lv ID.
     *
     * @param int $lvId
     * @return array<array<string, mixed>> List of active users with firstname, lastname, percentage
     */
    public function getActiveLvUsers(int $lvId): array
    {
        $query = "
        SELECT u.firstname, u.lastname, l.percentage
        FROM lehrdeputat__lv_user AS l
        JOIN user AS u ON u.id = l.user_id
        WHERE l.lv_id = ?
          AND l.active = 1
    ";

        $result = $this->db->execute_query($query, [$lvId]);

        if (!($result instanceof mysqli_result)) {
            return [];
        }

        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }

        return $rows;
    }



    /**
     * Get Lehrdeputat data for a given user.
     *
     * @param int $userId User ID
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getUserLehrdeputatData(int $userId): mysqli_result|false
    {
        $query = "
        SELECT 
            u.id AS user_id, 
            l.id AS lid, 
            u.firstname, 
            u.lastname, 
            l.lehrverpflichtung, 
            l.approved, 
            l.round_id, 
            l.submitted, 
            l.submit_lv, 
            l.submit_ab, 
            ls.name AS lehrstuhl
        FROM lehrdeputat__user AS l 
        JOIN user AS u ON l.user_id = u.id
        JOIN lehrstuhl AS ls ON l.lehrstuhl_id = ls.id
        WHERE l.active = ? AND u.id = ?
        ORDER BY l.round_id DESC
    ";

        $result = $this->db->execute_query($query, [1, $userId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Get user data for a specific Lehrstuhl and round.
     *
     * @param int $lehrstuhlId Lehrstuhl ID
     * @param int $roundId Round ID
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getLehrstuhlUserData(int $lehrstuhlId, int $roundId): mysqli_result|false
    {
        $query = "
        SELECT 
            u.id AS user_id, 
            l.id AS lid,
            u.firstname, 
            u.lastname, 
            l.lehrverpflichtung, 
            l.approved, 
            l.round_id, 
            l.submitted, 
            l.submit_lv, 
            l.submit_ab
        FROM lehrdeputat__user AS l 
        JOIN user AS u ON l.user_id = u.id
        WHERE l.active = ?
          AND l.lehrstuhl_id = ? 
          AND l.round_id = ?
        ORDER BY u.lastname
    ";

        $result = $this->db->execute_query($query, [1, $lehrstuhlId, $roundId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }



}
