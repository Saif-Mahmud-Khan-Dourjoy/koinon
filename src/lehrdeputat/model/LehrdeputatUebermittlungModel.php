<?php

namespace koinon\lehrdeputat\model;

use mysqli;
use mysqli_result;

readonly class LehrdeputatUebermittlungModel
{
    public function __construct(private mysqli $db)
    {
    }

    /**
     * Retrieves all active rounds based on the provided time.
     *
     * @param int $time Current Unix timestamp.
     *
     * @return mysqli_result|false Result set on success, false on failure.
     */
    public function getActiveRoundsByTime(int $time): mysqli_result|false
    {
        $query = "
        SELECT * 
        FROM lehrdeputat__round 
        WHERE (timestarting IS NULL OR timestarting <= ?) 
        AND timelimit > ? 
        AND active = ?
        ORDER BY timelimit
    ";

        $result = $this->db->execute_query($query, [$time, $time, 1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Retrieves the 6 most recent active rounds ordered by timelimit and ID.
     *
     * @return mysqli_result|false Result set on success, false on failure.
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

        $result =  $this->db->execute_query($sql, [1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Retrieves all active Lehrveranstaltung categories.
     *
     * @return mysqli_result|false Result set on success, false on failure.
     */
    public function getActiveLvCategories(): mysqli_result|false
    {
        $sql = "SELECT * FROM lv_category WHERE active = ?";

        $result =  $this->db->execute_query($sql, [1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Retrieves all active Studienarbeiten (SA) categories.
     *
     * @return mysqli_result|false Result set on success, false on failure.
     */
    public function getActiveSaCategories(): mysqli_result|false
    {
        $sql = "SELECT * FROM lehrdeputat__sa_category WHERE active = ?";

        $result =  $this->db->execute_query($sql, [1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Retrieves all users for a specific Lehrstuhl and round with a given active status.
     *
     * @param int $lehrstuhlId The ID of the Lehrstuhl.
     * @param int $roundId The ID of the round.
     * @return mysqli_result|false Result set on success, false on failure.
     */
    public function getActiveUsersByLehrstuhlAndRound(int $lehrstuhlId, int $roundId): mysqli_result|false
    {
        $sql = "
        SELECT 
            l.id, 
            l.user_id, 
            u.firstname, 
            u.lastname, 
            u.username, 
            a.bezeichnung, 
            l.lehrverpflichtung, 
            l.round_id, 
            l.submit_comment, 
            l.timestamp 
        FROM lehrdeputat__user AS l 
        JOIN user AS u ON l.user_id = u.id 
        LEFT JOIN lehrdeputat__amtsbezeichnung a ON l.amtsbezeichnung_id = a.id 
        WHERE l.active = ? 
        AND l.lehrstuhl_id = ? 
        AND l.round_id = ? 
        ORDER BY u.lastname
    ";

        $result = $this->db->execute_query($sql, [1, $lehrstuhlId, $roundId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }

    /**
     * Retrieves active Lehrveranstaltungen for a given Lehrstuhl, round, and user.
     *
     * @param int $lehrstuhlId Lehrstuhl ID
     * @param int $roundId Round ID
     * @param int $userId User ID
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getActiveUserLehrveranstaltungen(int $lehrstuhlId, int $roundId, int $userId): mysqli_result|false
    {
        $sql = "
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

        $result = $this->db->execute_query($sql, [1, 1, $lehrstuhlId, $roundId, $userId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Retrieves the sum of 'factor' for active Arbeiten for a given round, user, and Lehrstuhl.
     *
     * @param int $roundId Round ID
     * @param int $userId User ID
     * @param int $lehrstuhlId Lehrstuhl ID
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getAnrechenbarSum(int $roundId, int $userId, int $lehrstuhlId): mysqli_result|false
    {
        $sql = "
        SELECT SUM(c.faktor) AS anrechenbar
        FROM lehrdeputat__arbeiten AS a
        JOIN lehrdeputat__sa_category AS c ON a.sa_category = c.id
        WHERE a.active = ?
          AND a.round_id = ?
          AND a.user_id = ?
          AND a.lehrstuhl_id = ?
        GROUP BY a.user_id
    ";

        $result = $this->db->execute_query($sql, [1, $roundId, $userId, $lehrstuhlId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Updates the user submission status and related fields for a given user, round, and Lehrstuhl.
     *
     * @param int $userId User ID
     * @param int $roundId Round ID
     * @param int $lehrstuhlId Lehrstuhl ID
     * @param string $comment Submission comment
     * @param int $submittedBy ID of the submitter
     * @param float $submitLv Submit LV value
     * @param float $submitAb Submit AB value
     * @param float $totalAb Total AB value
     * @return bool True on success, false on failure
     */
    public function updateUserSubmission(
        int $userId,
        int $roundId,
        int $lehrstuhlId,
        string $comment,
        int $submittedBy,
        float $submitLv,
        float $submitAb,
        float $totalAb
    ): bool {
        $sql = "
        UPDATE lehrdeputat__user
        SET
            submitted = 1,
            submit_comment = ?,
            submitted_by = ?,
            submit_lv = ?,
            submit_ab = ?,
            total_ab = ?
        WHERE
            user_id = ?
            AND round_id = ?
            AND lehrstuhl_id = ?
    ";

        $result = $this->db->execute_query($sql, [
            $comment,
            $submittedBy,
            $submitLv,
            $submitAb,
            $totalAb,
            $userId,
            $roundId,
            $lehrstuhlId,
        ]);

        return $result === true;
    }


    /**
     * Checks if a submission exists for a given Lehrstuhl and round.
     *
     * @param int $lehrstuhlId Lehrstuhl ID
     * @param int $roundId Round ID
     * @return int Number of matching submissions (0 if none)
     */
    public function checkLehrstuhlSubmissionExists(int $lehrstuhlId, int $roundId): int
    {
        $sql = "
        SELECT id
        FROM lehrdeputat__submitted
        WHERE lehrstuhl_id = ?
          AND round_id = ?
    ";

        $result = $this->db->execute_query($sql, [$lehrstuhlId, $roundId]);

        return ($result instanceof mysqli_result) ? (int) $result->num_rows : 0;
    }




    /**
     * Inserts a new submission record for a given Lehrstuhl and round.
     *
     * @param int $lehrstuhlId Lehrstuhl ID
     * @param int $roundId Round ID
     * @param int $submittedBy User ID who submitted
     * @param int $timestamp Submission timestamp (UNIX time)
     * @return bool True on success, false on failure
     */
    public function createLehrstuhlSubmission(int $lehrstuhlId, int $roundId, int $submittedBy, int $timestamp): bool
    {
        $sql = "
        INSERT INTO lehrdeputat__submitted
        SET
            lehrstuhl_id = ?,
            round_id = ?,
            submitted_by = ?,
            timestamp = ?
    ";

        $result = $this->db->execute_query($sql, [
            $lehrstuhlId,
            $roundId,
            $submittedBy,
            $timestamp,
        ]);

        return $result === true;

    }


    /**
     * Retrieves submission details (submitter's firstname, lastname, and timestamp)
     * for a given round and Lehrstuhl.
     *
     * @param int $roundId Round ID
     * @param int $lehrstuhlId Lehrstuhl ID
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getSubmissionDetails(int $roundId, int $lehrstuhlId): mysqli_result|false
    {
        $sql = "
        SELECT 
            u.firstname,
            u.lastname,
            s.timestamp
        FROM lehrdeputat__submitted AS s
        JOIN user AS u ON s.submitted_by = u.id
        WHERE s.round_id = ?
          AND s.lehrstuhl_id = ?
    ";

        $result = $this->db->execute_query($sql, [$roundId, $lehrstuhlId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Retrieves active Lehrveranstaltungen for a given Lehrstuhl, round, and user.
     *
     * @param int $lehrstuhlId Lehrstuhl ID
     * @param int $roundId Round ID
     * @param int $userId User ID
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getActiveUserLehrveranstaltungenSecure(int $lehrstuhlId, int $roundId, int $userId): mysqli_result|false
    {
        $sql = "
        SELECT 
            v.title, 
            v.id, 
            v.type, 
            v.interdisciplinary, 
            v.sto_vorgesehen, 
            v.sws, 
            v.block, 
            v.teilnehmer, 
            l.percentage, 
            v.comments 
        FROM lehrdeputat__veranstaltungen AS v
        JOIN lehrdeputat__lv_user AS l ON v.id = l.lv_id
        WHERE v.active = ?
          AND l.active = ?
          AND v.lehrstuhl_id = ?
          AND v.round_id = ?
          AND l.user_id = ?
    ";

        $result = $this->db->execute_query($sql, [1, 1, $lehrstuhlId, $roundId, $userId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Retrieves active Arbeiten for a given Lehrstuhl, round, and user.
     *
     * @param int $lehrstuhlId Lehrstuhl ID
     * @param int $roundId Round ID
     * @param int $userId User ID
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getActiveUserArbeiten(int $lehrstuhlId, int $roundId, int $userId): mysqli_result|false
    {
        $sql = "
        SELECT *
        FROM lehrdeputat__arbeiten AS a
        WHERE a.active = ?
          AND a.lehrstuhl_id = ?
          AND a.round_id = ?
          AND a.user_id = ?
    ";

        $result = $this->db->execute_query($sql, [1, $lehrstuhlId, $roundId, $userId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Calculates the sum of 'factor' for active Arbeiten for a given round, user, and Lehrstuhl.
     *
     * @param int $roundId Round ID
     * @param int $userId User ID
     * @param int $lehrstuhlId Lehrstuhl ID
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function calculateAnrechenbarSum(int $roundId, int $userId, int $lehrstuhlId): mysqli_result|false
    {
        $sql = "
        SELECT SUM(c.faktor) AS anrechenbar
        FROM lehrdeputat__arbeiten AS a
        JOIN lehrdeputat__sa_category AS c ON a.sa_category = c.id
        WHERE a.active = ?
          AND a.round_id = ?
          AND a.user_id = ?
          AND a.lehrstuhl_id = ?
        GROUP BY a.user_id
    ";

        $result = $this->db->execute_query($sql, [1, $roundId, $userId, $lehrstuhlId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Retrieves active users for a given Lehrveranstaltung (lv).
     *
     * @param int $lvId Lehrveranstaltung ID
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getActiveLvUsers(int $lvId): mysqli_result|false
    {
        $sql = "
        SELECT 
            u.firstname,
            u.lastname,
            l.percentage
        FROM lehrdeputat__lv_user AS l
        JOIN user AS u ON u.id = l.user_id
        WHERE l.lv_id = ?
          AND l.active = ?
    ";

        $result = $this->db->execute_query($sql, [$lvId, 1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Retrieves active users for a given round and Lehrstuhl.
     *
     * @param int $roundId Round ID
     * @param int $lehrstuhlId Lehrstuhl ID
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getActiveRoundUsers(int $roundId, int $lehrstuhlId): mysqli_result|false
    {
        $sql = "
        SELECT 
            u.id, 
            l.id AS lid, 
            u.firstname, 
            u.lastname, 
            l.lehrverpflichtung 
        FROM lehrdeputat__user AS l 
        JOIN user AS u ON l.user_id = u.id 
        WHERE l.active = ?
          AND l.round_id = ?
          AND l.lehrstuhl_id = ?
        ORDER BY u.lastname
    ";

        $result = $this->db->execute_query($sql, [1, $roundId, $lehrstuhlId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Counts the number of submissions for a given round and Lehrstuhl.
     *
     * @param int $roundId Round ID
     * @param int $lehrstuhlId Lehrstuhl ID
     * @return int Number of submissions (0 if no results or error)
     */
    public function countLehrstuhlSubmissions(int $roundId, int $lehrstuhlId): int
    {
        $sql = "
        SELECT *
        FROM lehrdeputat__submitted
        WHERE round_id = ?
          AND lehrstuhl_id = ?
    ";

        $result = $this->db->execute_query($sql, [$roundId, $lehrstuhlId]);

        if ($result instanceof mysqli_result) {
            return (int) $result->num_rows;
        }

        return 0;
    }



    /**
     * Retrieves active Veranstaltungen IDs for a given round and Lehrstuhl.
     *
     * @param int $roundId Round ID
     * @param int $lehrstuhlId Lehrstuhl ID
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getActiveVeranstaltungen(int $roundId, int $lehrstuhlId): mysqli_result|false
    {
        $sql = "
        SELECT id
        FROM lehrdeputat__veranstaltungen
        WHERE round_id = ?
          AND lehrstuhl_id = ?
          AND active = ?
    ";

        $result =  $this->db->execute_query($sql, [$roundId, $lehrstuhlId, 1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;

    }


    /**
     * Calculates the sum of percentages for active users of a given Lehrveranstaltung.
     *
     * @param int $lvId Lehrveranstaltung ID
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getLvPercentageSum(int $lvId): mysqli_result|false
    {
        $sql = "
        SELECT SUM(percentage) AS checksum
        FROM lehrdeputat__lv_user
        WHERE active = ?
          AND lv_id = ?
    ";

        $result = $this->db->execute_query($sql, [1, $lvId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Retrieves active Lehrveranstaltungen for a specific user, Lehrstuhl, and round.
     *
     * @param int $lehrstuhlId Lehrstuhl ID
     * @param int $roundId Round ID
     * @param int $userId User ID
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getUserLehrveranstaltungen(int $lehrstuhlId, int $roundId, int $userId): mysqli_result|false
    {
        $sql = "
        SELECT 
            v.id, 
            v.sws, 
            v.type, 
            v.interdisciplinary, 
            v.sto_vorgesehen, 
            v.block, 
            l.percentage 
        FROM lehrdeputat__veranstaltungen AS v 
        JOIN lehrdeputat__lv_user AS l ON v.id = l.lv_id 
        WHERE v.active = ? 
          AND l.active = ? 
          AND v.lehrstuhl_id = ? 
          AND v.round_id = ? 
          AND l.user_id = ?
    ";

        $result = $this->db->execute_query($sql, [1, 1, $lehrstuhlId, $roundId, $userId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Retrieves active Lehrveranstaltungen with details for a specific user, Lehrstuhl, and round.
     *
     * @param int $lehrstuhlId Lehrstuhl ID
     * @param int $roundId Round ID
     * @param int $userId User ID
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getUserLehrveranstaltungenSecure(int $lehrstuhlId, int $roundId, int $userId): mysqli_result|false
    {
        $sql = "
        SELECT 
            v.id, 
            v.title, 
            v.type, 
            v.interdisciplinary, 
            v.sws, 
            v.block, 
            v.sto_vorgesehen, 
            v.teilnehmer, 
            v.comments 
        FROM lehrdeputat__veranstaltungen AS v 
        JOIN lehrdeputat__lv_user AS l ON v.id = l.lv_id 
        WHERE v.active = ? 
          AND l.active = ? 
          AND v.lehrstuhl_id = ? 
          AND v.round_id = ? 
          AND l.user_id = ?
    ";

        $result = $this->db->execute_query($sql, [1, 1, $lehrstuhlId, $roundId, $userId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }



}
