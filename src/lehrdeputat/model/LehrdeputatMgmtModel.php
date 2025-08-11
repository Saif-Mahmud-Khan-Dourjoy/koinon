<?php

namespace koinon\lehrdeputat\model;

use mysqli;
use mysqli_result;

readonly class LehrdeputatMgmtModel
{
    public function __construct(private mysqli $db)
    {
    }

    /**
     * Get all active rounds ordered by timelimit descending and id descending.
     *
     * @return false|mysqli_result
     */
    public function getActiveRounds(): false|mysqli_result
    {
        $sql = "
        SELECT *
        FROM lehrdeputat__round
        WHERE active = ?
        ORDER BY timelimit DESC, id DESC
    ";
        $result = $this->db->execute_query($sql, [1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }

    public function getSubmittedRoundNameForUser(int $roundId, int $userId): ?string
    {
        $sql = "
        SELECT r.name
        FROM lehrdeputat__round AS r
        INNER JOIN lehrdeputat__user AS u ON r.id = u.round_id
        WHERE r.active = ? 
          AND r.id = ? 
          AND u.user_id = ? 
          AND u.submitted = 1
        LIMIT 1
    ";

        $result = $this->db->execute_query($sql, [1, $roundId, $userId]);

        if ($result instanceof mysqli_result && ($row = $result->fetch_assoc())) {
            return is_string($row['name']) ? $row['name'] : null;
        }

        return null;
    }


    /**
     * Get all active rounds that have submissions, ordered by timelimit descending.
     *
     * @return false|mysqli_result
     */
    public function getSubmittedRounds(): false|mysqli_result
    {
        $sql = "
        SELECT
            r.id,
            r.name,
            r.sorted_name,
            r.timelimit
        FROM lehrdeputat__round AS r
        JOIN lehrdeputat__submitted AS s ON s.round_id = r.id
        WHERE r.active = ?
        ORDER BY r.timelimit DESC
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
    public function getLVCat(): false|mysqli_result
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
     * Get active lehrdeputat user by ID.
     *
     * @param int $id
     * @return false|mysqli_result
     */
    public function getLehrdeputatUserById(int $id): false|mysqli_result
    {
        $sql = "
        SELECT
            l.id,
            l.lehrstuhl_id,
            l.user_id,
            l.amtsbezeichnung_id,
            l.change_history,
            u.firstname,
            u.lastname,
            ll.name AS lehrstuhl,
            a.bezeichnung,
            l.lehrverpflichtung,
            l.round_id,
            l.submit_comment,
            l.approved,
            l.timestamp
        FROM lehrdeputat__user AS l
        JOIN user AS u ON l.user_id = u.id
        JOIN lehrstuhl AS ll ON l.lehrstuhl_id = ll.id
        LEFT JOIN lehrdeputat__amtsbezeichnung AS a ON l.amtsbezeichnung_id = a.id
        WHERE
            l.active = ?
            AND l.id = ?
        ORDER BY u.lastname
    ";

        $result = $this->db->execute_query($sql, [1, $id]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * @param int $userId
     * @return array<int, array<string, mixed>>
     */
    public function getRoundIdsByUserId(int $userId): array
    {
        $sql = "
        SELECT DISTINCT l.round_id
        FROM lehrdeputat__user AS l
        WHERE l.active = ?
          AND l.user_id = ?
        ORDER BY l.round_id
    ";

        $result = $this->db->execute_query($sql, [1, $userId]);

        if ($result instanceof mysqli_result) {
            return $result->fetch_all(MYSQLI_ASSOC);
        }

        return [];
    }

    public function getUserIdByID(int $id): ?int
    {
        $sql = "
        SELECT l.user_id
        FROM lehrdeputat__user AS l
        WHERE l.active = ?
          AND l.id = ?
    ";

        $result = $this->db->execute_query($sql, [1, $id]);

        if ($result instanceof mysqli_result && ($row = $result->fetch_assoc())) {
            return isset($row['user_id']) ? (int) $row['user_id'] : null;
        }

        return null;
    }



    /**
     * @param int $getRound
     * @param int $userID
     * @return mysqli_result|false
     */
    public function getUserLehrdeputatForRound(int $getRound, int $userID): false|mysqli_result
    {

        $sql = "
        SELECT
            l.id,
            l.lehrstuhl_id,
            l.user_id,
            l.amtsbezeichnung_id,
            l.change_history,
            u.firstname,
            u.lastname,
            ll.name AS lehrstuhl,
            a.bezeichnung,
            l.lehrverpflichtung,
            l.round_id,
            l.submit_comment,
            l.approved,
            l.timestamp
        FROM lehrdeputat__user AS l
        JOIN user AS u ON l.user_id = u.id
        JOIN lehrstuhl AS ll ON l.lehrstuhl_id = ll.id
        LEFT JOIN lehrdeputat__amtsbezeichnung AS a ON l.amtsbezeichnung_id = a.id
        WHERE
            l.active = ?
            AND l.user_id = ?
        And l.round_id = ?
        
        ORDER BY u.lastname
    ";

        $result = $this->db->execute_query($sql, [1, $userID, $getRound]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;

    }


    /**
     * Get active LV entries for given round, user, and lehrstuhl.
     *
     * @param int $round_id
     * @param int $user_id
     * @param int $lehrstuhl_id
     * @return false|mysqli_result
     */
    public function getLV(int $round_id, int $user_id, int $lehrstuhl_id): false|mysqli_result
    {
        $sql = "
        SELECT
            v.title,
            v.lvnr,
            v.id,
            v.type,
            v.interdisciplinary,
            v.sto_vorgesehen,
            v.sws,
            v.comments,
            v.block,
            v.teilnehmer,
            v.change_history,
            l.percentage
        FROM lehrdeputat__veranstaltungen AS v
        JOIN lehrdeputat__lv_user AS l ON v.id = l.lv_id
        WHERE
            v.active = ?
            AND l.active = ?
            AND v.round_id = ?
            AND l.user_id = ?
            AND v.lehrstuhl_id = ?
    ";

        $result = $this->db->execute_query($sql, [1, 1, $round_id, $user_id, $lehrstuhl_id]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Get active AB entries for given round, user, and lehrstuhl.
     *
     * @param int $round_id
     * @param int $user_id
     * @param int $lehrstuhl_id
     * @return false|mysqli_result
     */
    public function getAB(int $round_id, int $user_id, int $lehrstuhl_id): false|mysqli_result
    {
        $sql = "
        SELECT *
        FROM lehrdeputat__arbeiten AS a
        WHERE
            a.active = ?
            AND a.round_id = ?
            AND a.user_id = ?
            AND a.lehrstuhl_id = ?
    ";

        $result = $this->db->execute_query($sql, [1, $round_id, $user_id, $lehrstuhl_id]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Get sum of 'anrechenbar' faktor for active Arbeiten by round and user.
     *
     * @param int $round_id
     * @param int $user_id
     * @return false|mysqli_result
     */
    public function getSumAnrechenbar(int $round_id, int $user_id): false|mysqli_result
    {
        $sql = "
        SELECT SUM(c.faktor) AS anrechenbar
        FROM lehrdeputat__arbeiten AS a
        JOIN lehrdeputat__sa_category AS c ON a.sa_category = c.id
        WHERE
            a.active = ?
            AND a.round_id = ?
            AND a.user_id = ?
        GROUP BY a.user_id
    ";

        $result = $this->db->execute_query($sql, [1, $round_id, $user_id]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Get amtsbezeichnung (designation) by its ID.
     *
     * @param int $amtsbezeichnung_id
     * @return false|mysqli_result
     */
    public function getAmtsbezeichnungById(int $amtsbezeichnung_id): false|mysqli_result
    {
        $sql = "
        SELECT a.bezeichnung
        FROM lehrdeputat__amtsbezeichnung AS a
        WHERE a.id = ?
    ";

        $result = $this->db->execute_query($sql, [$amtsbezeichnung_id]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Get active LV users by LV ID.
     *
     * @param int $lv_id
     * @return false|mysqli_result
     */
    public function getLvUserByLvId(int $lv_id): false|mysqli_result
    {
        $sql = "
        SELECT
            u.firstname,
            u.lastname,
            l.percentage
        FROM lehrdeputat__lv_user AS l
        JOIN user AS u ON u.id = l.user_id
        WHERE
            l.lv_id = ?
            AND l.active = ?
    ";

        $result = $this->db->execute_query($sql, [$lv_id, 1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Get submitted deputat entries for a given round.
     *
     * @param int $round_id
     * @return false|mysqli_result
     */
    public function getSubmittedDeputatByRound(int $round_id): false|mysqli_result
    {
        $sql = "
        SELECT
            l.id,
            l.change_history,
            u.firstname,
            u.lastname,
            ll.shortname,
            l.lehrverpflichtung,
            l.submit_lv,
            l.submit_ab,
            l.approved,
            l.timestamp,
            u.id AS uid,
            ll.id AS lid
        FROM lehrdeputat__submitted AS s
        JOIN lehrdeputat__user AS l
            ON l.lehrstuhl_id = s.lehrstuhl_id
            AND l.active = ?
            AND s.round_id = ?
            AND l.round_id = s.round_id
        JOIN user AS u ON l.user_id = u.id
        JOIN lehrstuhl AS ll ON s.lehrstuhl_id = ll.id
        ORDER BY u.lastname
    ";

        $result = $this->db->execute_query($sql, [1, $round_id]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Get active Lehrveranstaltungen for a given round, user, and lehrstuhl.
     *
     * @param int $round_id
     * @param int $user_id
     * @param int $lehrstuhl_id
     * @return false|mysqli_result
     */
    public function getLehrveranstaltungenByDeputat(int $round_id, int $user_id, int $lehrstuhl_id): false|mysqli_result
    {
        $sql = "
        SELECT
            v.title,
            v.lvnr,
            v.id,
            v.type,
            v.interdisciplinary,
            v.sto_vorgesehen,
            v.sws,
            v.comments,
            v.block,
            v.teilnehmer,
            v.change_history,
            l.percentage
        FROM lehrdeputat__veranstaltungen AS v
        JOIN lehrdeputat__lv_user AS l ON v.id = l.lv_id
        WHERE
            v.active = ?
            AND l.active = ?
            AND v.round_id = ?
            AND l.user_id = ?
            AND v.lehrstuhl_id = ?
    ";

        $result = $this->db->execute_query($sql, [1, 1, $round_id, $user_id, $lehrstuhl_id]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Get the nearest 3 closed semesters (rounds) before current time.
     *
     * @return false|mysqli_result
     */
    public function getNearest3ClosedSemesters(): false|mysqli_result
    {
        $sql = "
        SELECT r.id
        FROM lehrdeputat__round AS r
        WHERE r.timelimit < ? AND r.active = ?
        ORDER BY r.id DESC
        LIMIT 3
    ";

        $currentTime = time();

        $result = $this->db->execute_query($sql, [$currentTime, 1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Get email differences by exactly 3 semester (round) IDs.
     *
     * @param int[] $round_ids Array of exactly 3 round IDs
     * @return false|mysqli_result
     */
    public function getEmailDifferencesBy3Semesters(array $round_ids): false|mysqli_result
    {
        if (count($round_ids) !== 3) {
            return false; // Ensure exactly 3 round IDs for safety
        }

        $placeholders = implode(',', array_fill(0, 3, '?'));

        $sql = "
        SELECT 
            l.id, l.user_id, u.firstname, u.lastname, u.username, 
            ll.shortname, ll.leitung_id, l.lehrverpflichtung, 
            l.submit_lv, l.submit_ab, s.round_id, l.approved, l.timestamp
        FROM lehrdeputat__submitted AS s
        JOIN lehrdeputat__user AS l 
            ON l.lehrstuhl_id = s.lehrstuhl_id
            AND l.active = ?
            AND s.round_id IN ($placeholders)
            AND l.round_id = s.round_id
        JOIN user AS u ON l.user_id = u.id
        JOIN lehrstuhl AS ll ON s.lehrstuhl_id = ll.id
    ";

        $params = array_merge([1], $round_ids);

        $result = $this->db->execute_query($sql, $params);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }

    /**
     * Get email address of the Dean.
     *
     * @return array{email: string, name?: string}|null
     */
    public function getDeanEmail(): ?array
    {
        return getSchoolContactEmail('Dean');
    }



    /**
     * Get email addresses for Lehrdeputate.
     *
     * @return array<string, string>|null
     */
    public function getLehrdeputatEmail(): ?array
    {
        return getSchoolContactEmail('Lehrdeputate');
    }


    public function getDeputatSummaryBySemesterRange(int $round_begin, int $round_end): false|mysqli_result
    {
        $sql = "
        SELECT 
            l.id, l.user_id, u.firstname, u.lastname, ll.shortname, 
            SUM(l.lehrverpflichtung) AS lehrverpflichtung, 
            SUM(l.submit_lv) AS submit_lv, 
            SUM(l.submit_ab) AS submit_ab, 
            l.approved, l.timestamp
        FROM 
            lehrdeputat__submitted AS s
        JOIN 
            lehrdeputat__user AS l 
            ON l.lehrstuhl_id = s.lehrstuhl_id 
            AND l.active = ?
            AND s.round_id BETWEEN ? AND ?
            AND l.round_id = s.round_id
        JOIN 
            user AS u ON l.user_id = u.id
        JOIN 
            lehrdeputat__round AS r ON s.round_id = r.id AND r.active = ?
        JOIN 
            lehrstuhl AS ll ON s.lehrstuhl_id = ll.id
        GROUP BY 
            l.id, l.user_id, u.firstname, u.lastname, ll.shortname, l.approved
        ORDER BY 
            u.lastname
    ";

        $result = $this->db->execute_query($sql, [1, $round_begin, $round_end, 1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Get deficit summary for users between two semesters, sorted by specified column.
     *
     * @param int $round_begin
     * @param int $round_end
     * @param string $sort
     * @return bool|mysqli_result
     */
    public function getDeficitSummaryBySemesterRange(int $round_begin, int $round_end, string $sort = 'lastname'): bool|mysqli_result
    {
        // Validate sort column
        $validSorts = [
            'name' => 'u.lastname',
            'chair' => 'll.shortname',
            'lehrverpflichtung' => 'l.lehrverpflichtung',
            'erbracht' => '(l.submit_lv + l.submit_ab)',
            'diff' => '(l.submit_lv + l.submit_ab - l.lehrverpflichtung)'
        ];

        $sortColumn = $validSorts[$sort] ?? 'u.lastname';

        $sql = "
        SELECT 
            l.id, l.user_id, u.firstname, u.lastname, ll.shortname, 
            s.round_id,
            l.lehrverpflichtung, 
            l.submit_lv, 
            l.submit_ab, 
            l.approved, 
            l.timestamp
        FROM 
            lehrdeputat__submitted AS s
        JOIN 
            lehrdeputat__user AS l 
            ON l.lehrstuhl_id = s.lehrstuhl_id 
            AND l.active = ? 
            AND s.round_id <= ? 
            AND s.round_id >= ? 
            AND l.round_id = s.round_id
        JOIN 
            user AS u ON l.user_id = u.id
        JOIN 
            lehrdeputat__round AS r ON s.round_id = r.id AND r.active = ?
        JOIN 
            lehrstuhl AS ll ON s.lehrstuhl_id = ll.id
        ORDER BY 
            $sortColumn , s.round_id DESC
    ";

        return $this->db->execute_query($sql, [1, $round_end, $round_begin, 1]);
    }


    /**
     * Get options for Lv-User selection.
     *
     * @return false|mysqli_result
     */
    public function getLvUserOptions(): false|mysqli_result
    {
        $sql = "
        SELECT 
            l.id, u.firstname, u.lastname, s.id AS sid, s.shortname
        FROM 
            lehrdeputat__lv_user AS l
        JOIN 
            user AS u ON l.user_id = u.id
        JOIN 
            lehrstuhl AS s ON u.org = s.lrz
        WHERE 
            l.active = ?
    ";

        $result = $this->db->execute_query($sql, [1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Get distinct LVNR values by round ID.
     *
     * @param int $round_id
     * @return bool|mysqli_result
     */
    public function getDistinctLvnrByRound(int $round_id): bool|mysqli_result
    {
        $sql = "
        SELECT DISTINCT lvnr 
        FROM lehrdeputat__veranstaltungen 
        WHERE active = ? 
          AND lvnr IS NOT NULL 
          AND round_id = ?
    ";

        return $this->db->execute_query($sql, [1, $round_id]);
    }


    public function getGroupedVeranstaltungenByRound(int $round_id): bool|mysqli_result
    {
        $sql = "
        SELECT 
            v.title, v.type, v.sws, v.id, v.lvnr
        FROM 
            lehrdeputat__veranstaltungen AS v
        WHERE 
            v.active = ?
            AND v.round_id = ?
        GROUP BY 
            v.lvnr, v.title, v.type, v.sws, v.id
        ORDER BY 
            v.type , v.title
    ";

        return $this->db->execute_query($sql, [1, $round_id]);
    }


    public function getSubmittedByRound(int $round_id): bool|mysqli_result
    {
        $sql = "
        SELECT * 
        FROM lehrdeputat__submitted 
        WHERE round_id = ?
    ";

        return $this->db->execute_query($sql, [$round_id]);
    }


    public function getDuplicateLvnrVeranstaltungen(int $round_id, ?string $selectedLvnrCondition = ''): bool|mysqli_result
    {
        $sql = "
        SELECT 
            v.id AS id,
            v.title,
            v.type,
            v.sws,
            v.lvnr,
            u.firstname,
            u.lastname,
            l.percentage,
            s.shortname
        FROM 
            lehrdeputat__veranstaltungen AS v
        JOIN 
            lehrdeputat__lv_user AS l ON v.id = l.lv_id
        JOIN 
            user AS u ON l.user_id = u.id
        JOIN 
            lehrstuhl AS s ON u.org = s.lrz
        WHERE 
            v.lvnr IN (
                SELECT v_sub.lvnr
                FROM lehrdeputat__veranstaltungen AS v_sub
                JOIN lehrdeputat__lv_user AS l_sub ON v_sub.id = l_sub.lv_id
                WHERE v_sub.active = ? AND v_sub.round_id = ? AND l_sub.active = ?
                GROUP BY v_sub.lvnr
                HAVING SUM(l_sub.percentage) > 1
            )
            AND v.lvnr != 0
            AND v.active = ?
            AND v.round_id = ?
            AND l.active = ?
            {$selectedLvnrCondition}
        GROUP BY 
            v.lvnr
        ORDER BY 
            v.type ASC, v.title ASC
    ";

        return $this->db->execute_query($sql, [1, $round_id, 1, 1, $round_id, 1]);
    }


    public function getLvUsersByVaId(int $va_id, string $personFilter = '', string $chairFilter = ''): bool|mysqli_result
    {
        $sql = "
        SELECT 
            l.id, u.firstname, u.lastname, l.percentage, s.shortname 
        FROM 
            lehrdeputat__lv_user AS l
        JOIN 
            user AS u ON l.user_id = u.id
        JOIN 
            lehrstuhl AS s ON u.org = s.lrz
        WHERE 
            l.lv_id = ? 
            AND l.active = ?
            $personFilter
            $chairFilter
    ";

        return $this->db->execute_query($sql, [$va_id, 1]);
    }


    public function getVeranstaltungenGroupedByRound(int $round_id): bool|mysqli_result
    {
        $sql = "
        SELECT 
            v.title, v.type, v.sws, v.id, v.lvnr 
        FROM 
            lehrdeputat__veranstaltungen AS v
        WHERE 
            v.active = ? 
            AND v.round_id = ?
        GROUP BY 
            v.title, v.type, v.sws, v.id, v.lvnr
        ORDER BY 
            v.type , v.title
    ";

        return $this->db->execute_query($sql, [1, $round_id]);
    }


    public function getLehrstuhlOptionsByRound(int $round_id): bool|mysqli_result
    {
        $sql = "
        SELECT 
            l.id, l.name, l.shortname 
        FROM 
            lehrstuhl AS l 
        JOIN 
            lehrdeputat__arbeiten AS a ON l.id = a.lehrstuhl_id
        WHERE 
            a.round_id = ?
    ";

        return $this->db->execute_query($sql, [$round_id]);
    }

    public function getSaCategoryOptionsByRound(int $round_id): bool|mysqli_result
    {
        $sql = "
        SELECT 
            s.id, s.art 
        FROM 
            lehrdeputat__sa_category AS s 
        JOIN 
            lehrdeputat__arbeiten AS a ON s.id = a.sa_category
        WHERE 
            a.round_id = ?
    ";

        return $this->db->execute_query($sql, [$round_id]);
    }

    public function getSupervisorOptionsByRound(int $round_id): bool|mysqli_result
    {
        $sql = "
        SELECT 
            u.id, u.firstname, u.lastname 
        FROM 
            user AS u 
        JOIN 
            lehrdeputat__arbeiten AS a ON u.id = a.user_id
        WHERE 
            a.round_id = ?
    ";

        return $this->db->execute_query($sql, [$round_id]);
    }

    public function getDistinctMatrikelByRound(
        int $round_id,
        string $chairFilter = '',
        string $categoryFilter = '',
        string $personFilter = ''
    ): bool|mysqli_result {
        $sql = "
        SELECT DISTINCT matrikel 
        FROM lehrdeputat__arbeiten 
        WHERE active = ?
          AND round_id = ?
          $chairFilter
          $categoryFilter
          $personFilter
    ";

        return $this->db->execute_query($sql, [1, $round_id]);
    }



    /**
     * @param int $round_id
     * @param int[] $matching_matrikels
     * @return bool|mysqli_result
     */
    public function getThesesWithSameMatrikelInRound(int $round_id, array $matching_matrikels): bool|mysqli_result
    {
        $in_placeholders = implode(',', array_fill(0, count($matching_matrikels), '?'));

        $sql = "
        SELECT * 
        FROM lehrdeputat__arbeiten 
        WHERE round_id = ?
          AND matrikel IN (
            SELECT matrikel 
            FROM lehrdeputat__arbeiten 
            WHERE active = ? AND round_id = ?
            GROUP BY matrikel HAVING COUNT(*) > 1
          )
          AND matrikel IN ($in_placeholders)
        ORDER BY firstname, lastname
    ";

        $params = array_merge([$round_id, 1, $round_id], $matching_matrikels);

        return $this->db->execute_query($sql, $params);
    }


    public function getSaCategoryArtById(int $sa_category_id): bool|mysqli_result
    {
        $sql = "SELECT art FROM lehrdeputat__sa_category WHERE id = ?";
        return $this->db->execute_query($sql, [$sa_category_id]);
    }


    public function getUserNameById(int $user_id): bool|mysqli_result
    {
        $sql = "SELECT firstname, lastname FROM user WHERE id = ?";
        return $this->db->execute_query($sql, [$user_id]);
    }

    public function getChairNameById(int $chair_id): bool|mysqli_result
    {
        $sql = "SELECT name FROM lehrstuhl WHERE id = ?";
        return $this->db->execute_query($sql, [$chair_id]);
    }


    public function getSubmittedChairAndRoundById(int $submitted_id): bool|mysqli_result
    {
        $sql = "
        SELECT s.lehrstuhl_id, s.round_id, l.name AS lst, r.name AS round 
        FROM lehrdeputat__submitted s 
        JOIN lehrstuhl l ON s.lehrstuhl_id = l.id 
        JOIN lehrdeputat__round r ON s.round_id = r.id 
        WHERE s.id = ?
    ";

        return $this->db->execute_query($sql, [$submitted_id]);
    }

    public function deleteSubmittedById(int $submitted_id): mysqli_result|bool
    {
        $sql = "DELETE FROM lehrdeputat__submitted WHERE id = ?";

        return $this->db->execute_query($sql, [$submitted_id]);
    }


    public function updateUserApprovalAndSubmission(int $lehrstuhl_id, int $round_id): bool
    {
        $sql = "
        UPDATE lehrdeputat__user 
        SET approved = 0, submitted = 0 
        WHERE lehrstuhl_id = ? AND round_id = ?
    ";

        $result = $this->db->execute_query($sql, [$lehrstuhl_id, $round_id]);
        return $result !== false;
    }


    public function getDeputatByChairAndRound(int $lehrstuhl_id, int $round_id): bool|mysqli_result
    {
        $sql = "
        SELECT l.id, u.firstname, u.lastname, l.lehrverpflichtung, l.submit_lv, l.submit_ab, l.approved, l.timestamp
        FROM lehrdeputat__user l
        JOIN user u ON l.user_id = u.id
        WHERE l.active = ?
          AND l.lehrstuhl_id = ?
          AND l.round_id = ?
        ORDER BY u.lastname
    ";

        return $this->db->execute_query($sql, [1, $lehrstuhl_id, $round_id]);
    }


    public function countActiveChairsWithDeputatRequirement(): bool|mysqli_result
    {
        $sql = "SELECT id FROM lehrstuhl WHERE active = ? AND deputat_req = ?";
        return $this->db->execute_query($sql, [1, 1]);
    }


    public function getChairSubmissionStatusByRound(int $round_id): bool|mysqli_result
    {
        $sql = "
        SELECT 
            l.id, l.active, l.deputat_req, l.lrz, l.shortname, l.name, 
            s.timestamp, 
            COUNT(u.id) AS sum, 
            SUM(u.approved) AS sum_approved, 
            s.id AS sid
        FROM lehrstuhl l
        LEFT JOIN lehrdeputat__submitted s 
            ON l.id = s.lehrstuhl_id AND s.round_id = ?
        LEFT JOIN lehrdeputat__user u 
            ON l.id = u.lehrstuhl_id AND u.round_id = ? AND u.active = ?
        GROUP BY l.id, l.active, l.deputat_req, l.lrz, l.shortname, l.name, s.timestamp, s.id
        ORDER BY l.lrz
    ";

        return $this->db->execute_query($sql, [$round_id, $round_id, 1]);
    }



    public function getActiveChairsWithDeputatRequirement(): bool|mysqli_result
    {
        $sql = "SELECT id, name FROM lehrstuhl WHERE deputat_req = ? AND active = ?";
        return $this->db->execute_query($sql, [1, 1]);
    }

    public function getActiveRoundsOrderedByTimelimit(): bool|mysqli_result
    {
        $sql = "SELECT id, name FROM lehrdeputat__round WHERE active = ? ORDER BY timelimit DESC";
        return $this->db->execute_query($sql, [1]);
    }


    public function insertThesisRecord(int $editor_id, int $timestamp): mysqli_result|bool
    {
        global $request;
        // $data = $data1['db'];
        $sql = "
        INSERT INTO lehrdeputat__arbeiten 
        (user_id, lehrstuhl_id, round_id, sa_category, firstname, lastname, matrikel, edit, timestamp) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ";

        return $this->db->execute_query($sql, [
            $request['db']['lehrverpflichteter'],
            $request['db']['chair'],
            $request['db']['round'],
            $request['db']['type'],
            $request['db']['firstname'],
            $request['db']['lastname'],
            $request['db']['matrikel'],
            $editor_id,
            $timestamp]);
    }

    public function checkUserExistsForRoundAndChair(int $round_id, int $chair_id): bool|mysqli_result
    {
        $sql = "
        SELECT u.id, u.firstname, u.lastname 
        FROM lehrdeputat__user AS l 
        JOIN user AS u ON l.user_id = u.id 
        WHERE l.active = ? AND l.round_id = ? AND l.lehrstuhl_id = ?
    ";

        return $this->db->execute_query($sql, [1, $round_id, $chair_id]);
    }


    /**
     * Get all active proposal rounds that are currently valid for the given time.
     *
     * @param int $time Timestamp or comparable value
     *
     * @return mysqli_result|false Result set of active rounds or false on failure
     */
    public function getActivePropRounds(int $time): mysqli_result|false
    {
        $sql = "
        SELECT * 
        FROM lehrdeputat__round 
        WHERE timestarting > ?
          AND timelimit > ? 
          AND active = ?
        ORDER BY timelimit
    ";

        $result = $this->db->execute_query($sql, [$time, $time, 1]);

        if ($result instanceof mysqli_result || $result === false) {
            return $result;
        }

        return false;
    }

}
