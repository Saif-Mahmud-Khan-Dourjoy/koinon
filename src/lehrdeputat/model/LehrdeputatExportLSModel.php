<?php

namespace koinon\lehrdeputat\model;

use mysqli;
use mysqli_result;

readonly class LehrdeputatExportLSModel
{
    public function __construct(private mysqli $db)
    {
    }

    public function getEvaluationRounds(): false|mysqli_result
    {
        $query = "
        SELECT r.id, r.name, r.sorted_name, r.timelimit
        FROM lehrdeputat__round r
        WHERE r.active = ?
        ORDER BY r.timelimit DESC, r.id DESC
        LIMIT 6
    ";

        $result = $this->db->execute_query($query, [1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;

    }


    /**
     * Get all active LV categories.
     *
     * @return false|mysqli_result
     */
    public function getLVCategory(): false|mysqli_result
    {
        $query = "SELECT * FROM lv_category WHERE active = ?";

        $result = $this->db->execute_query($query, [1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }

    /**
     *
     * @return false|mysqli_result
     */
    public function getSACategory(): false|mysqli_result
    {
        $query = "SELECT * FROM lehrdeputat__sa_category WHERE active = ?";

        $result = $this->db->execute_query($query, [1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }

    /**
     * Get active users for a given org (lehrstuhl) and round.
     *
     * @param int|string $orgId
     * @param int $roundId
     * @return false|mysqli_result
     */
    public function getUser(int|string $orgId, int $roundId): false|mysqli_result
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
            l.timestamp,
            l.submitted,
            l.approved
        FROM lehrdeputat__user AS l
        JOIN `user` AS u ON l.user_id = u.id
        LEFT JOIN lehrdeputat__amtsbezeichnung AS a ON l.amtsbezeichnung_id = a.id
        WHERE
            l.active = ?
            AND l.lehrstuhl_id = ?
            AND l.round_id = ?
        ORDER BY u.lastname
    ";

        $result = $this->db->execute_query($sql, [1, $orgId, $roundId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Get active user LV data for given org (lehrstuhl) and round.
     *
     * @param int $orgId
     * @param int $roundId
     * @return false|mysqli_result
     */
    public function getUserLV(int $orgId, int $roundId): false|mysqli_result
    {
        $query = "
        SELECT l.id
        FROM lehrdeputat__user AS l
        JOIN user AS u ON l.user_id = u.id
        JOIN lehrdeputat__lv_user AS lv_user ON l.user_id = lv_user.user_id
        JOIN lehrdeputat__veranstaltungen AS v ON lv_user.lv_id = v.id
            AND v.round_id = l.round_id
            AND v.lehrstuhl_id = l.lehrstuhl_id
        WHERE l.active = ?
            AND v.active = ?
            AND lv_user.active = ?
            AND l.lehrstuhl_id = ?
            AND l.round_id = ?
    ";

        $result = $this->db->execute_query($query, [1, 1, 1, $orgId, $roundId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Get active lectures for a given lehrstuhl (org), round, and user.
     *
     * @param int $orgId
     * @param int $roundId
     * @param int $userId
     * @return false|mysqli_result
     */
    public function getActiveLectures(int $orgId, int $roundId, int $userId): false|mysqli_result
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
            l.percentage,
            v.comments
        FROM lehrdeputat__veranstaltungen AS v
        JOIN lehrdeputat__lv_user AS l ON v.id = l.lv_id
        WHERE
            v.active = ?
            AND l.active = ?
            AND v.lehrstuhl_id = ?
            AND v.round_id = ?
            AND l.user_id = ?
    ";

        $result = $this->db->execute_query($query, [1, 1, $orgId, $roundId, $userId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;

    }


    /**
     * Get users for a given lecture ID with their percentage.
     *
     * @param int $lectureId
     * @return false|mysqli_result
     */
    public function getUserLVID(int $lectureId): false|mysqli_result
    {
        $query = "
        SELECT
            u.firstname,
            u.lastname,
            l.percentage
        FROM lehrdeputat__lv_user AS l
        JOIN `user` AS u ON u.id = l.user_id
        WHERE
            l.lv_id = ?
            AND l.active = ?
    ";
        $result = $this->db->execute_query($query, [$lectureId, 1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Get active Arbeiten (works) for a given Lehrstuhl, round, and user.
     *
     * @param int $orgId
     * @param int $roundId
     * @param int $userId
     * @return false|mysqli_result
     */
    public function getUserAb(int $orgId, int $roundId, int $userId): false|mysqli_result
    {
        $query = "
        SELECT *
        FROM lehrdeputat__arbeiten AS a
        WHERE
            a.active = ?
            AND a.lehrstuhl_id = ?
            AND a.round_id = ?
            AND a.user_id = ?
    ";

        $result = $this->db->execute_query($query, [1, $orgId, $roundId, $userId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;

    }

    /**
     * Get the sum of 'anrechenbar' factor for a user in a specific Lehrstuhl and round.
     *
     * @param int $orgId Lehrstuhl ID
     * @param int $roundId Round ID
     * @param int $userId User ID
     * @return false|mysqli_result
     */
    public function getCalculatedAnrechenbar(int $orgId, int $roundId, int $userId): false|mysqli_result
    {
        $query = "
        SELECT
            SUM(c.faktor) AS anrechenbar
        FROM lehrdeputat__arbeiten AS a
        JOIN lehrdeputat__sa_category AS c ON a.sa_category = c.id
        WHERE
            a.active = ?
            AND a.lehrstuhl_id = ?
            AND a.round_id = ?
            AND a.user_id = ?
        GROUP BY a.user_id
    ";

        $result = $this->db->execute_query($query, [1, $orgId, $roundId, $userId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }

}
