<?php

namespace koinon\lehrdeputat\model;

use mysqli;
use mysqli_result;

readonly class LehrdeputatExportModel
{
    public function __construct(private mysqli $db)
    {
    }

    /**
     * Get the latest 6 active evaluation rounds ordered by timelimit descending.
     *
     * @return false|mysqli_result
     */
    public function getEvaluationRounds(): false|mysqli_result
    {
        $sql = "
        SELECT
            r.id,
            r.name,
            r.sorted_name,
            r.timelimit
        FROM lehrdeputat__round AS r
        WHERE r.active = ?
        ORDER BY r.timelimit DESC, r.id DESC
        LIMIT 6
    ";

        $result = $this->db->execute_query($sql, [1]);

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
        $sql = "
        SELECT *
        FROM lv_category
        WHERE active = ?
    ";

        $result = $this->db->execute_query($sql, [1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Get all active AB categories.
     *
     * @return false|mysqli_result
     */
    public function getABCategory(): false|mysqli_result
    {
        $sql = "
        SELECT *
        FROM lehrdeputat__sa_category
        WHERE active = ?
    ";

        $result = $this->db->execute_query($sql, [1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Get active lehrdeputat entries for given round(s).
     *
     * @param string $round_select
     * @return false|mysqli_result
     */
    public function getLehrdeputat(string $round_select): false|mysqli_result
    {
        $sql = "
        SELECT
            l.id,
            ll.id AS lid,
            l.round_id,
            l.submit_comment,
            u.id AS userid,
            u.firstname,
            u.lastname,
            ll.shortname,
            l.amtsbezeichnung_id,
            a.bezeichnung,
            l.lehrverpflichtung,
            l.submit_lv,
            l.submit_ab,
            d.title_short
        FROM lehrdeputat__user AS l
        JOIN user AS u ON l.user_id = u.id
        JOIN lehrstuhl AS ll ON l.lehrstuhl_id = ll.id
        JOIN department AS d ON ll.department = d.id
        LEFT JOIN lehrdeputat__amtsbezeichnung AS a ON l.amtsbezeichnung_id = a.id
        WHERE
            l.active = ?
            AND FIND_IN_SET(l.round_id, ?) > 0
            AND l.submitted = ?
        ORDER BY ll.lrz
    ";

        $result = $this->db->execute_query($sql, [1, $round_select, 1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Get all active Amtsbezeichnung IDs.
     *
     * @return false|mysqli_result
     */
    public function getAmtsbezeichnung(): false|mysqli_result
    {
        $sql = "
        SELECT id
        FROM lehrdeputat__amtsbezeichnung
        WHERE active = ?
    ";

        $result = $this->db->execute_query($sql, [1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;

    }



}
