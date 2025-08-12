<?php

namespace koinon\lehrdeputat\model;

use mysqli;
use mysqli_result;

readonly class LehrdeputatArbeitenModel
{
    public function __construct(private mysqli $db)
    {
    }

    /**
     * Returns up to 6 active rounds where the current time fits within their timeframe.
     *
     * @param int $time Current Unix timestamp.
     * @return mysqli_result|false Query result or false on failure.
     */
    public function getPropRounds(int $time): mysqli_result|false
    {
        $sql = "
        SELECT *
          FROM lehrdeputat__round
         WHERE (timestarting IS NULL OR timestarting <= ?)
           AND timelimit > ?
           AND active = ?
         ORDER BY timelimit
         LIMIT 6
    ";
        $result = $this->db->execute_query($sql, [$time, $time, 1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Returns the latest 6 active rounds ordered by time limit and ID.
     *
     * @return mysqli_result|false Query result or false on failure.
     */
    public function getLatestRounds(): mysqli_result|false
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
     * Returns all active SA categories.
     *
     * @return mysqli_result|false Query result or false on failure.
     */
    public function getActiveSaCategories(): mysqli_result|false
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
     * Returns an active "Arbeiten" entry with its SA category by ID and Lehrstuhl ID.
     *
     * @param int|string $delId The ID of the "Arbeiten" entry
     * @param int|string $orgId The Lehrstuhl ID
     * @return array{
     *     firstname: string,
     *     lastname: string,
     *     art: string
     * }|null
     */
    public function getArbeitenWithCategoryById(mixed $delId, mixed $orgId): ?array
    {
        $sql = "
        SELECT
            a.firstname,
            a.lastname,
            c.art
        FROM lehrdeputat__arbeiten AS a
        JOIN lehrdeputat__sa_category AS c ON a.sa_category = c.id
        WHERE
            a.id = ?
            AND a.active = 1
            AND a.lehrstuhl_id = ?
    ";

        $result = $this->db->execute_query($sql, [$delId, $orgId]);

        if (!($result instanceof \mysqli_result)) {
            return null;
        }

        $row = $result->fetch_assoc();

        if (!$row) {
            return null;
        }

        return [
            'firstname' => (string) $row['firstname'],
            'lastname' => (string) $row['lastname'],
            'art' => (string) $row['art'],
        ];
    }



    /**
     * Deactivates an "Arbeiten" entry by ID and Lehrstuhl ID.
     *
     * @param int|string $delId The ID of the "Arbeiten" entry
     * @param int|string $orgId The Lehrstuhl ID
     * @return bool True if the update was successful, false otherwise
     */
    public function deactivateArbeitenById(mixed $delId, mixed $orgId): bool
    {
        $sql = "
        UPDATE lehrdeputat__arbeiten
           SET active = 0
         WHERE id = ?
           AND lehrstuhl_id = ?
    ";

        return (bool) $this->db->execute_query($sql, [$delId, $orgId]);

    }


    /**
     * Retrieves an active "Arbeiten" entry by its ID and Lehrstuhl ID.
     *
     * @param int $editId The ID of the "Arbeiten" entry
     * @param int $orgId The Lehrstuhl ID
     * @return false|mysqli_result Result set or false on failure
     */
    public function getArbeitenForEditById(int $editId, int $orgId): false|mysqli_result
    {
        $sql = "
        SELECT *
          FROM lehrdeputat__arbeiten
         WHERE id = ?
           AND active = ?
           AND lehrstuhl_id = ?
    ";

        $result = $this->db->execute_query($sql, [$editId, 1, $orgId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }
        return $result;
    }



    /**
     * Retrieves active users assigned to a specific round and Lehrstuhl.
     *
     * @param int $roundId The ID of the round
     * @param int $orgId   The Lehrstuhl ID
     * @return false|mysqli_result Result set or false on failure
     */
    public function getActiveUsersByRound(int $roundId, int $orgId): false|mysqli_result
    {
        $sql = "
        SELECT
            u.id,
            l.lehrverpflichtung,
            u.firstname,
            u.lastname
        FROM lehrdeputat__user AS l
        JOIN `user` AS u ON l.user_id = u.id
        WHERE
            l.active = 1
          AND l.round_id = ?
          AND l.lehrstuhl_id = ?
    ";

        $result = $this->db->execute_query($sql, [$roundId, $orgId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }
        return $result;

    }


    /**
     * @param int $editId
     * @param int $saCategory
     * @return false|mysqli_result
     */
    public function findDuplicateArbeitenByMatrikelAndCategory(int $editId, int $saCategory): false|mysqli_result
    {
        $sql = "
        SELECT id
          FROM lehrdeputat__arbeiten
         WHERE matrikel = (
                   SELECT matrikel
                     FROM lehrdeputat__arbeiten
                    WHERE id = ?
               )
           AND sa_category = ?
           AND active = ?
           AND id != ?
    ";

        $result = $this->db->execute_query($sql, [$editId, $saCategory, 1, $editId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }
        return $result;
    }


    /**
     * Updates metadata for a specific 'Arbeiten' (work item).
     *
     * @param int    $editId     The ID of the work item to update
     * @param int    $saCategory The new SA category ID
     * @param int    $editorId   The ID of the user editing the item
     * @param int $timestamp  The timestamp of the update
     * @param int $orgId      The organization (Lehrstuhl) ID
     * @return bool              True on success, false on failure
     */
    public function updateArbeitenMetadata(
        int $editId,
        int $saCategory,
        int $editorId,
        int $timestamp,
        int $orgId
    ): bool {
        $sql = "
        UPDATE lehrdeputat__arbeiten
           SET
               sa_category = ?,
               edit        = ?,
               timestamp   = ?
           WHERE id        = ?
           AND lehrstuhl_id  = ?
    ";

        $result = $this->db->execute_query($sql, [
            $saCategory,
            $editorId,
            $timestamp,
            $editId,
            $orgId,
        ]);
        return $result === true;
    }


    /**
     * Returns active users in a round, ordered by their last name.
     *
     * @param int    $roundId The ID of the round
     * @param string $orgId   The organization (Lehrstuhl) ID
     * @return false|mysqli_result The result set or false on failure
     */
    public function getActiveUsersByRoundOrdered(int $roundId, string $orgId): false|mysqli_result
    {
        $sql = "
        SELECT
            u.id,
            l.lehrverpflichtung,
            u.firstname,
            u.lastname
        FROM lehrdeputat__user AS l
        JOIN `user` AS u ON l.user_id = u.id
        WHERE
            l.active        = ?
          AND l.round_id     = ?
          AND l.lehrstuhl_id = ?
        ORDER BY u.lastname
    ";
        $result = $this->db->execute_query($sql, [1, $roundId, $orgId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }
        return $result;
    }


    /**
     * Returns a user by their username.
     *
     * @param string $username The username to search for.
     * @return false|mysqli_result Result set or false on failure.
     */
    public function getUserByUsername(string $username): false|mysqli_result
    {
        $sql = "
        SELECT
            id,
            firstname,
            lastname,
            matrikel
        FROM `user`
        WHERE username = ?
    ";

        $result = $this->db->execute_query($sql, [$username]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }
        return $result;

    }


    /**
     * Inserts or updates a user in the database based on the username.
     *
     * @param string $username     The user's unique username.
     * @param string $firstname    The user's first name.
     * @param string $lastname     The user's last name.
     * @param string $matrikel     The user's matriculation number.
     * @param string $contactMail  The user's contact email.
     */
    public function upsertUser(
        string $username,
        string $firstname,
        string $lastname,
        string $matrikel,
        string $contactMail
    ): mysqli_result|bool {
        $sql = "
        INSERT INTO `user` (
            username,
            firstname,
            lastname,
            matrikel,
            contact_mail
        ) VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            firstname     = VALUES(firstname),
            lastname      = VALUES(lastname),
            matrikel      = VALUES(matrikel),
            contact_mail  = VALUES(contact_mail)
    ";

        return $this->db->execute_query($sql, [
            $username,
            $firstname,
            $lastname,
            $matrikel,
            $contactMail
        ]);
    }


    /**
     * Fetches a user by their matriculation number.
     *
     * @param int $matrikel The user's matriculation number.
     * @return false|mysqli_result The result set or false on failure.
     */
    public function getUserByMatrikel(int $matrikel): false|mysqli_result
    {
        $sql = "
        SELECT
            id,
            firstname,
            lastname,
            matrikel
        FROM `user`
        WHERE matrikel = ?
    ";

        $result = $this->db->execute_query($sql, [$matrikel]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Fetches active Arbeiten by Matrikel number and category.
     *
     * @param int $matrikel The user's matriculation number.
     * @param int $category The SA category ID.
     * @return false|mysqli_result Result set on success, or false on failure.
     */
    public function getArbeitenByMatrikelAndCategory(int $matrikel, int $category): false|mysqli_result
    {
        $sql = "
        SELECT *
          FROM lehrdeputat__arbeiten
         WHERE matrikel    = ?
           AND sa_category = ?
           AND active      = ?
    ";

        $result = $this->db->execute_query($sql, [$matrikel, $category, 1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * @param array<int, array{
     *     org: string,
     *     round: int,
     *     user: int,
     *     category: int,
     *     firstname: string,
     *     lastname: string,
     *     matrikel: string,
     *     editor: int,
     *     timestamp: int
     * }> $rows
     *
     * @return bool
     */
    public function insertArbeitenBatch(array $rows): bool
    {
        if (count($rows) === 0) {
            return true;
        }

        $sql = "
        INSERT INTO lehrdeputat__arbeiten (
            lehrstuhl_id,
            round_id,
            user_id,
            sa_category,
            firstname,
            lastname,
            matrikel,
            edit,
            timestamp
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ";

        foreach ($rows as $row) {
            $success = $this->db->execute_query($sql, [
                $row['org'],
                $row['round'],
                $row['user'],
                $row['category'],
                $row['firstname'],
                $row['lastname'],
                $row['matrikel'],
                $row['editor'],
                $row['timestamp'],
            ]);

            if (!$success) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param int $roundId
     * @param int $orgId
     * @return false|mysqli_result
     */
    public function getSubmissionsByRoundAndOrg(int $roundId, int $orgId): false|mysqli_result
    {
        $sql = "
        SELECT *
          FROM lehrdeputat__submitted
         WHERE round_id      = ?
           AND lehrstuhl_id  = ?
    ";

        $result = $this->db->execute_query($sql, [$roundId, $orgId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * @param string $orgId
     * @param int $roundId
     * @return false|mysqli_result
     */
    public function getArbeitenWithUsersByOrgAndRound(string $orgId, int $roundId): false|mysqli_result
    {
        $sql = "
        SELECT
            a.id,
            a.firstname,
            a.lastname,
            a.matrikel,
            a.sa_category,
            u.firstname AS ufirstname,
            u.lastname  AS ulastname,
            a.user_id
        FROM lehrdeputat__arbeiten AS a
        JOIN `user`               AS u ON a.user_id = u.id
        WHERE
            a.active          = ?
          AND a.lehrstuhl_id  = ?
          AND a.round_id      = ?
        ORDER BY
            a.sa_category,
            a.lastname
    ";

        $result = $this->db->execute_query($sql, [1, $orgId, $roundId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * @param int $roundId
     * @return false|mysqli_result
     */
    public function getRespectiveSemesterByRound(int $roundId): false|mysqli_result
    {
        $sql = "
        SELECT s.*
          FROM semester AS s
          JOIN lehrdeputat__round AS lr
            ON lr.semesterid = s.semesterid
         WHERE lr.id = ?
    ";

        $result = $this->db->execute_query($sql, [$roundId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;

    }


    /**
     * @param string $orgId
     * @param string $semesterStartDate
     * @param string $semesterEndDate
     * @return false|mysqli_result
     */
    public function getUnlinkedTheses(string $orgId, string $semesterStartDate, string $semesterEndDate): false|mysqli_result
    {
        $sql = "
        SELECT
            la.id                  AS thesis_id,
            la.status,
            la.date_beurteilung,
            la.betreuer,
            u1.id                  AS betreuer_uid,
            la.betreuer_2,
            u2.id                  AS betreuer2_uid,
            la.firstname,
            la.lastname,
            la.pruefer_1,
            la.pruefer_2,
            la.matrikel,
            s.type_deputat
        FROM lehre__abschlussarbeiten AS la
        JOIN lehre__abschlussarbeiten_studiengang AS s
          ON la.type = s.id
        JOIN `user` AS u1
          ON la.betreuer = u1.username
        LEFT JOIN `user` AS u2
          ON la.betreuer_2 = u2.username
        LEFT JOIN lehrdeputat__arbeiten AS lb
          ON lb.thesis_id = la.id
        WHERE
            la.date_abgabe >= ?
          AND la.date_abgabe <= ?
          AND la.status    = ?
          AND la.lehrstuhl = ?
          AND lb.thesis_id IS NULL
    ";

        $status = 4;

        $result = $this->db->execute_query($sql, [$semesterStartDate, $semesterEndDate, $status, $orgId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * @param array<int, array<string, mixed>> $rows
     * @return bool
     */
    public function importThesesBatch(array $rows): bool
    {
        if (empty($rows)) {
            return true;
        }

        // Build "(?,?,?,?,?,?,?,?,?,?)" placeholder for each row
        $placeholders = array_fill(0, count($rows), '(?,?,?,?,?,?,?,?,?,?)');
        $sql = "
        INSERT IGNORE INTO lehrdeputat__arbeiten
          (lehrstuhl_id, round_id, user_id, thesis_id,
           sa_category, firstname, lastname, matrikel,
           edit, timestamp)
        VALUES " . implode(',', $placeholders);

        // Flatten parameters
        $params = [];
        foreach ($rows as $r) {
            $params[] = $r['org'];
            $params[] = $r['round'];
            $params[] = $r['user'];
            $params[] = $r['thesis_id'];
            $params[] = $r['category'];
            $params[] = $r['firstname'];
            $params[] = $r['lastname'];
            $params[] = $r['matrikel'];
            $params[] = $r['editor'];
            $params[] = $r['timestamp'];
        }

        // Pass all params to execute_query; mysqli internally manages types in this method
        $result = $this->db->execute_query($sql, $params);
        return $result === true;
    }
}
