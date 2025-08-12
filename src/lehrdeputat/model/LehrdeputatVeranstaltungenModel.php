<?php

namespace koinon\lehrdeputat\model;

use mysqli;
use mysqli_result;

readonly class LehrdeputatVeranstaltungenModel
{
    public function __construct(private mysqli $db)
    {
    }


    /**
     * Checks requirements for a specific Veranstaltung based on given user data.
     *
     * @param int $userID Associative array containing 'org' key for lehrstuhl_id
     * @param int $veranstaltungId Veranstaltung ID to check
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function checkVeranstaltungRequirements(int $userID, int $veranstaltungId): mysqli_result|false
    {
        $sql = "
        SELECT v.title, v.sws 
        FROM lehrdeputat__veranstaltungen AS v 
        WHERE v.id = ? 
          AND v.active = ? 
          AND v.lehrstuhl_id = ?
    ";

        $result = $this->db->execute_query($sql, [$userID, 1, $veranstaltungId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;

    }


    /**
     * Retrieves active Lehrveranstaltungen user entries for a given lv_id.
     *
     * @param int $lvId Lehrveranstaltungen ID
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getLvUserRequirements(int $lvId): mysqli_result|false
    {
        $sql = "
        SELECT * 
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
     * Deactivates a Veranstaltung and its associated lv_user entries.
     *
     * @param int $veranstaltungId Veranstaltung ID to deactivate
     * @param int $lehrstuhlId Lehrstuhl ID for validation
     * @return void
     */
    public function deactivateVeranstaltungAndLvUser(int $veranstaltungId, int $lehrstuhlId): void
    {
        $sql1 = "UPDATE lehrdeputat__veranstaltungen SET active = 0 WHERE id = ? AND lehrstuhl_id = ?";
        $this->db->execute_query($sql1, [$veranstaltungId, $lehrstuhlId]);

        $sql2 = "UPDATE lehrdeputat__lv_user SET active = 0 WHERE lv_id = ?";
        $this->db->execute_query($sql2, [$veranstaltungId]);
    }


    /**
     * Fetches a specific active Veranstaltung for editing based on its ID and Lehrstuhl ID.
     *
     * @param int $veranstaltungId The ID of the Veranstaltung to edit
     * @param int $lehrstuhlId The ID of the Lehrstuhl (from user data)
     * @return false|mysqli_result Result set containing the Veranstaltung data
     */
    public function getVeranstaltungForEdit(int $veranstaltungId, int $lehrstuhlId): false|mysqli_result
    {
        $sql = "
        SELECT * 
        FROM lehrdeputat__veranstaltungen AS v 
        WHERE v.id = ? 
          AND v.active = ? 
          AND v.lehrstuhl_id = ?
    ";

        $result = $this->db->execute_query($sql, [$veranstaltungId, 1, $lehrstuhlId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Fetches the dauer_type for a given Veranstaltung type (category).
     *
     * @param int $deputat_va Associative int containing 'type' key (category ID)
     * @return mysqli_result|false Result set containing the dauer_type
     */
    public function getExcursionDauerType(int $deputat_va): mysqli_result|false
    {
        $sql = "
        SELECT dauer_type 
        FROM lv_category 
        WHERE id = ? 
          AND active = ?
    ";

        $result = $this->db->execute_query($sql, [$deputat_va, 1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Retrieves all active Lehrveranstaltung categories.
     *
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getActiveLvCategory(): mysqli_result|false
    {
        $sql = "SELECT * FROM lv_category WHERE active = ?";

        $result = $this->db->execute_query($sql, [1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Retrieves the excursion duration type for a given Lehrveranstaltung category ID.
     *
     * @param int $lvCategoryId Lehrveranstaltung category ID
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getExcursionDauerTypeByCategory(int $lvCategoryId): mysqli_result|false
    {
        $sql = "SELECT dauer_type FROM lv_category WHERE id = ? AND active = ?";

        $result = $this->db->execute_query($sql, [$lvCategoryId, 1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }

    /**
     * Updates Lehrveranstaltung data and maintains change history.
     *
     * @param array<string, mixed> $userdata User data containing 'id' and 'org'
     * @param int $time Timestamp of the update
     * @param array<string, array<string, mixed>> $request Structured request data
     * @return bool True on success, false on failure
     */
    public function updateLehrveranstaltungData(array $userdata, int $time, array $request): bool
    {
        $lehrveranstaltung = $request['db']['lehrveranstaltung'];
        $lv_number = $request['db']['lv_number'];
        $lv_category = $request['db']['lv_category'];
        $blockveranstaltung = $request['db']['blockveranstaltung'];
        $lv_dauer = $request['db']['lv_dauer'];
        $interdisziplinaer = $request['db']['interdisziplinaer'];
        $sto_vorgesehen = $request['db']['sto_vorgesehen'];
        $lehrveranstaltung_teilnehmer = $request['db']['lehrveranstaltung_teilnehmer'];
        $comments = $request['db']['comments'];
        $edit_id_str = $request['db']['edit'];

        // Get old data for change history tracking
        $old_event_query = "SELECT * FROM lehrdeputat__veranstaltungen WHERE id = ?";
        $result = $this->db->execute_query($old_event_query, [$edit_id_str]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        $old_event_data = $result->fetch_assoc();
        if ($old_event_data === null) {
            return false;
        }

        $changeHistoryRaw = $old_event_data['change_history'] ?? '';
        $parsed_history = [];
        if (is_string($changeHistoryRaw) && $changeHistoryRaw !== '') {
            parse_str($changeHistoryRaw, $parsed_history);
        }

        if ($old_event_data['change_history']) {

            $parsed_old_title = $parsed_history['title'] ?? 'newly added';
            $parsed_old_lvnr = $parsed_history['lvnr'] ?? 'newly added';
            $parsed_old_type = $parsed_history['type'] ?? 'newly added';
            $parsed_old_block = $parsed_history['block'] ?? 'newly added';
            $parsed_old_sws = $parsed_history['sws'] ?? 'newly added';
            $parsed_old_interdisciplinary = $parsed_history['interdisciplinary'] ?? 'newly added';
            $parsed_old_sto_vorgesehen = $parsed_history['sto_vorgesehen'] ?? 'newly added';
            $parsed_old_teilnehmer = $parsed_history['teilnehmer'] ?? 'newly added';
            $parsed_old_comments = $parsed_history['comments'] ?? 'newly added';

            // If field hasn't changed, keep the old history value
            // If field has changed, store the current database value as history
            $change_history_title = ($lehrveranstaltung == $old_event_data['title'])
                ? $parsed_old_title
                : $old_event_data['title'];

            $change_history_lvnr = ($lv_number == $old_event_data['lvnr'])
                ? $parsed_old_lvnr
                : $old_event_data['lvnr'];

            $change_history_type = ($lv_category == (int) $old_event_data['type'])
                ? $parsed_old_type
                : $old_event_data['type'];

            $change_history_block = ($blockveranstaltung == (int) $old_event_data['block'])
                ? $parsed_old_block
                : ($old_event_data['block'] ?? 'newly added');

            $change_history_sws = ($lv_dauer == (float) $old_event_data['sws'])
                ? $parsed_old_sws
                : $old_event_data['sws'];

            $change_history_interdisciplinary = ($interdisziplinaer == (int) $old_event_data['interdisciplinary'])
                ? $parsed_old_interdisciplinary
                : ($old_event_data['interdisciplinary'] ?? 'newly added');

            $change_history_sto_vorgesehen = ($sto_vorgesehen == (int) $old_event_data['sto_vorgesehen'])
                ? $parsed_old_sto_vorgesehen
                : ($old_event_data['sto_vorgesehen'] ?? 'newly added');

            $change_history_teilnehmer = ($lehrveranstaltung_teilnehmer == (int) $old_event_data['teilnehmer'])
                ? $parsed_old_teilnehmer
                : ($old_event_data['teilnehmer'] ?? 'newly added');

            $change_history_comments = ($comments == $old_event_data['comments'])
                ? $parsed_old_comments
                : ($old_event_data['comments'] ?? 'newly added');

        } else {
            // No existing change history — this applies to legacy data where events were copied and the change history field was left null.
            // In such cases, we must first initialize the newly added field.
            // Only store previous values if there are actual changes to the fields.
            $change_history_title = ($lehrveranstaltung == $old_event_data['title'])
                ? 'newly added'
                : ($old_event_data['title'] ?? 'newly added');

            $change_history_lvnr = ($lv_number == $old_event_data['lvnr'])
                ? 'newly added'
                : ($old_event_data['lvnr'] ?? 'newly added');

            $change_history_type = ($lv_category == (int) $old_event_data['type'])
                ? 'newly added'
                : ($old_event_data['type'] ?? 'newly added');

            $change_history_block = ($blockveranstaltung == (int) $old_event_data['block'])
                ? 'newly added'
                : ($old_event_data['block'] ?? 'newly added');

            $change_history_sws = ($lv_dauer == (float) $old_event_data['sws'])
                ? 'newly added'
                : ($old_event_data['sws'] ?? 'newly added');

            $change_history_interdisciplinary = ($interdisziplinaer == (int) $old_event_data['interdisciplinary'])
                ? 'newly added'
                : ($old_event_data['interdisciplinary'] ?? 'newly added');

            $change_history_sto_vorgesehen = ($sto_vorgesehen == (int) $old_event_data['sto_vorgesehen'])
                ? 'newly added'
                : ($old_event_data['sto_vorgesehen'] ?? 'newly added');

            $change_history_teilnehmer = ($lehrveranstaltung_teilnehmer == (int) $old_event_data['teilnehmer'])
                ? 'newly added'
                : ($old_event_data['teilnehmer'] ?? 'newly added');

            $change_history_comments = ($comments == $old_event_data['comments'])
                ? 'newly added'
                : ($old_event_data['comments'] ?? 'newly added');
        }

        /**
         * @var string $change_history_title
         * @var string $change_history_lvnr
         * @var string $change_history_type
         * @var string $change_history_block
         * @var string $change_history_sws
         * @var string $change_history_interdisciplinary
         * @var string $change_history_sto_vorgesehen
         * @var string $change_history_teilnehmer
         * @var string $change_history_comments
         */
        // URL encoding for safety
        $new_change_history = 'title=' . urlencode($change_history_title) .
            '&lvnr=' . urlencode($change_history_lvnr) .
            '&type=' . urlencode($change_history_type) .
            '&block=' . urlencode($change_history_block) .
            '&sws=' . urlencode($change_history_sws) .
            '&interdisciplinary=' . urlencode($change_history_interdisciplinary) .
            '&sto_vorgesehen=' . urlencode($change_history_sto_vorgesehen) .
            '&teilnehmer=' . urlencode($change_history_teilnehmer) .
            '&comments=' . urlencode($change_history_comments);

        $sql = "
        UPDATE lehrdeputat__veranstaltungen SET
            change_history = ?,
            title = ?, 
            lvnr = ?, 
            type = ?, 
            block = ?, 
            sws = ?, 
            interdisciplinary = ?, 
            sto_vorgesehen = ?, 
            teilnehmer = ?, 
            comments = ?, 
            edit = ?, 
            timestamp = ?
        WHERE id = ? AND lehrstuhl_id = ?
    ";

        $params = [
            $new_change_history,
            $lehrveranstaltung,
            $lv_number,
            $lv_category,
            $blockveranstaltung,
            $lv_dauer,
            $interdisziplinaer,
            $sto_vorgesehen,
            $lehrveranstaltung_teilnehmer,
            $comments,
            $userdata['id'],
            $time,
            $edit_id_str,
            $userdata['org']
        ];

        $result = $this->db->execute_query($sql, $params);
        return $result !== false;
    }


    /**
     * Retrieves the duration type (dauer_type) for a given Lehrveranstaltung category ID.
     *
     * @param int $categoryId Lehrveranstaltung category ID
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getDauerTypeByCategory(int $categoryId): mysqli_result|false
    {
        $sql = "SELECT dauer_type FROM lv_category WHERE id = ? AND active = ?";

        $result = $this->db->execute_query($sql, [$categoryId, 1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Retrieves the sum of percentages for a given Lehrveranstaltung ID.
     *
     * @param int $lvId Lehrveranstaltung (LV) ID
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getSumOfPercentageByLvId(int $lvId): mysqli_result|false
    {
        $sql = "SELECT SUM(percentage) AS sum FROM lehrdeputat__lv_user WHERE active = ? AND lv_id = ?";

        $result = $this->db->execute_query($sql, [1, $lvId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Inserts a new record into lehrdeputat__lv_user linking a user to a Lehrveranstaltung with a given percentage.
     *
     * @param int $userId ID of the user being assigned
     * @param int $lvId ID of the Lehrveranstaltung
     * @param int|float $percentage Assigned percentage
     * @param int $editID ID of the user making the edit
     * @return bool True on success, false on failure
     */
    public function insertLvUser(int $userId, int $lvId, int|float $percentage, int $editID): bool
    {
        $sql = "
        INSERT INTO lehrdeputat__lv_user (`user_id`, `lv_id`, `percentage`, `edit`) 
        VALUES (?, ?, ?, ?)
    ";

        $result = $this->db->execute_query($sql, [$userId, $lvId, $percentage, $editID]);

        return $result === true;
    }



    /**
     * Checks if the Lehrstuhl has submitted data for a given round.
     *
     * @param int $lehrstuhlId Lehrstuhl ID
     * @param int $roundId Round ID to check submission status for
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function checkSubmitStatus(int $lehrstuhlId, int $roundId): mysqli_result|false
    {
        $sql = "SELECT * FROM lehrdeputat__submitted WHERE round_id = ? AND lehrstuhl_id = ?";
        $result = $this->db->execute_query($sql, [$roundId, $lehrstuhlId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Retrieves data for a specific Lehrveranstaltung assigned to a Lehrstuhl in a given round.
     *
     * @param int $roundId Round ID
     * @param int $lehrstuhlId Lehrstuhl ID (e.g., from user org)
     * @param int $lvId Lehrveranstaltung ID
     *
     * @return array{
     *     title: string,
     *     type: string,
     *     sws: float|int,
     *     id: int
     * }|null The Lehrveranstaltung data, or null if not found or on error
     */
    public function getDeputatVaData(int $roundId, int $lehrstuhlId, int $lvId): ?array
    {
        $sql = "
        SELECT v.title, v.type, v.sws, v.id 
        FROM lehrdeputat__veranstaltungen AS v 
        WHERE v.active = 1 
          AND v.lehrstuhl_id = ? 
          AND v.round_id = ? 
          AND v.id = ?
        ORDER BY v.type, v.title
    ";

        $result = $this->db->execute_query($sql, [$lehrstuhlId, $roundId, $lvId]);

        // Ensure $result is mysqli_result before calling fetch_assoc()
        if ($result instanceof mysqli_result) {
            /** @var array{
             *     title: string,
             *     type: string,
             *     sws: float|int,
             *     id: int
             * }|null $row
             */
            $row = $result->fetch_assoc();
            return $row;
        }

        return null;
    }



    /**
     * Retrieves all active users assigned to a specific Lehrveranstaltung.
     *
     * @param int $lvId Lehrveranstaltung ID
     * @return array<array{id: int, firstname: string, lastname: string, percentage: float|int}>|null
     */
    public function getLvUserData(int $lvId): ?array
    {
        $sql = "
        SELECT l.id, u.firstname, u.lastname, l.percentage 
        FROM lehrdeputat__lv_user AS l
        JOIN user AS u ON l.user_id = u.id 
        WHERE l.lv_id = ? AND l.active = ?
    ";

        $result = $this->db->execute_query($sql, [$lvId, 1]);
        if ($result instanceof mysqli_result) {
            /** @var array<array{id: int, firstname: string, lastname: string, percentage: float|int}> $rows */
            $rows = $result->fetch_all(MYSQLI_ASSOC);
            return $rows;
        }

        return null;
    }


    /**
     * Retrieves the total percentage assigned for a specific Lehrveranstaltung.
     *
     * @param int $lvId Lehrveranstaltung ID
     * @return array{total: float|null}|null Associative array with total percentage or null if not found
     */
    public function getTotalPercentage(int $lvId): ?array
    {
        $sql = "SELECT SUM(percentage) AS total FROM lehrdeputat__lv_user WHERE active = 1 AND lv_id = ?";
        $result = $this->db->execute_query($sql, [$lvId]);

        if ($result instanceof mysqli_result) {
            $row = $result->fetch_assoc();

            if ($row !== null) {
                /** @var array{total: float|null} $row */
                return $row;
            }
        }

        return null;
    }


    /**
     * Retrieves active deputat users for a given round and Lehrstuhl.
     *
     * @param int $deputatRound The deputat round ID
     * @param int $lehrstuhlId Lehrstuhl ID (from $userdata['org'])
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getActiveDeputatUsers(int $deputatRound, int $lehrstuhlId): mysqli_result|false
    {
        $sql = "
        SELECT u.id, l.id AS lvid, l.lehrverpflichtung, u.firstname, u.lastname
        FROM lehrdeputat__user AS l
        JOIN user AS u ON l.user_id = u.id
        WHERE l.active = ?
          AND l.round_id = ?
          AND l.lehrstuhl_id = ?
        ORDER BY u.lastname
    ";

        $result = $this->db->execute_query($sql, [1, $deputatRound, $lehrstuhlId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Calculates the sum of percentages for active lv_user entries for a given Lehrveranstaltung.
     *
     * @param int $lvId Lehrveranstaltung ID
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getLvUserChecksum(int $lvId): mysqli_result|false
    {
        $sql = "SELECT SUM(percentage) AS sum FROM lehrdeputat__lv_user WHERE active = 1 AND lv_id = ?";

        $result = $this->db->execute_query($sql, [$lvId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Retrieves active lehrdeputat__lv_user records for a given user ID and Lehrveranstaltung ID.
     *
     * @param int $userId User ID
     * @param int $lvId Lehrveranstaltung ID
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getLvUserByUserId(int $userId, int $lvId): mysqli_result|false
    {
        $sql = "SELECT * FROM lehrdeputat__lv_user WHERE user_id = ? AND active = ? AND lv_id = ?";

        $result = $this->db->execute_query($sql, [$userId, 1 , $lvId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Retrieves user details (id, firstname, lastname) for a given lehrdeputat__lv_user record ID.
     *
     * @param int $lvUserId ID of the lehrdeputat__lv_user record
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getLvUserDetails(int $lvUserId): mysqli_result|false
    {
        $sql = "
        SELECT u.id, u.firstname, u.lastname 
        FROM lehrdeputat__lv_user AS l
        JOIN user AS u ON l.user_id = u.id
        WHERE l.active = ? AND l.id = ?
    ";
        $result = $this->db->execute_query($sql, [1, $lvUserId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }

    /**
     * Gets the sum of percentages for all active lv_user entries of a given Lehrveranstaltung excluding a specific lv_user record.
     *
     * @param int $lvId Lehrveranstaltung ID
     * @param int $excludeId lv_user record ID to exclude from sum
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getChecksumForLvUser(int $lvId, int $excludeId): mysqli_result|false
    {
        $sql = "SELECT SUM(percentage) AS sum FROM lehrdeputat__lv_user WHERE active = 1 AND lv_id = ? AND id != ?";

        $result = $this->db->execute_query($sql, [$lvId, $excludeId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }



    /**
     * Updates the percentage and editor user ID for a specific lv_user record.
     *
     * @param int $ldId ID of the lv_user record to update
     * @param int|float $percentage New percentage value
     * @param int $editUserId ID of the user making the edit
     * @return bool True on success, false on failure
     */
    public function updateLvUserPercentage(int $ldId, int|float $percentage, int $editUserId): bool
    {
        $sql = "UPDATE lehrdeputat__lv_user SET percentage = ?, edit = ? WHERE id = ?";
        $result = $this->db->execute_query($sql, [$percentage, $editUserId, $ldId]);

        return $result === true;
    }


    /**
     * Checks if there is a submission record for the given Lehrstuhl and round.
     *
     * @param int $lehrstuhlId Lehrstuhl ID
     * @param int $roundId Round ID
     * @return int Number of submission records found (0 if none)
     */
    public function checkSubmission(int $lehrstuhlId, int $roundId): int
    {
        $sql = "SELECT * FROM lehrdeputat__submitted WHERE round_id = ? AND lehrstuhl_id = ?";
        $result = $this->db->execute_query($sql, [$roundId, $lehrstuhlId]);

        if (!($result instanceof mysqli_result)) {
            return 0;
        }

        return (int) $result->num_rows;
    }


    /**
     * Retrieves a specific Lehrveranstaltung data for a Lehrstuhl and round.
     *
     * @param int $lehrstuhlId Lehrstuhl ID
     * @param int $roundId Round ID
     * @param int $lvId Lehrveranstaltung ID
     * @return array{title: string, type: int, sws: float, id: int}|null Associative array or null if not found
     */
    public function getDeputatVa(int $lehrstuhlId, int $roundId, int $lvId): ?array
    {
        $sql = "
        SELECT v.title, v.type, v.sws, v.id 
        FROM lehrdeputat__veranstaltungen AS v
        WHERE v.active = ? 
          AND v.lehrstuhl_id = ? 
          AND v.round_id = ? 
          AND v.id = ? 
        ORDER BY v.type, v.title
    ";

        $result = $this->db->execute_query($sql, [1, $lehrstuhlId, $roundId, $lvId]);

        if (!($result instanceof mysqli_result)) {
            return null;
        }

        $row = $result->fetch_assoc();

        if (!is_array($row)) {
            return null;
        }

        return [
            'title' => (string) $row['title'],
            'type'  => (int) $row['type'],
            'sws'   => (float) $row['sws'],
            'id'    => (int) $row['id'],
        ];
    }




    /**
     * Checks if there is a matching deputat record for given Lehrstuhl ID and deputat ID.
     *
     * @param int $lehrstuhlId Lehrstuhl ID
     * @param int $depId Deputat ID
     * @return int Number of matching records found (0 if none)
     */
    public function checkDeputatRecord(int $lehrstuhlId, int $depId): int
    {
        $sql = "SELECT * FROM lehrdeputat__veranstaltungen AS v 
            JOIN lehrdeputat__lv_user AS l ON l.lv_id = v.id 
            WHERE v.active = 1 AND v.lehrstuhl_id = ? AND l.id = ?";

        $result = $this->db->execute_query($sql, [$lehrstuhlId, $depId]);
        if ($result instanceof mysqli_result) {
            /** @var int $numRows */
            $numRows = $result->num_rows;
            return $numRows;
        }

        return 0;
    }



    /**
     * Deactivates an LV user by setting active = 0 for the given LV user ID.
     *
     * @param int $depId The ID of the LV user to deactivate
     * @return bool True on success, false on failure
     */
    public function deactivateLvUser(int $depId): bool
    {
        $sql = "UPDATE lehrdeputat__lv_user SET active = 0 WHERE id = ?";
        return $this->db->execute_query($sql, [$depId]) !== false;
    }



    /**
     * Retrieves the latest 6 active rounds, ordered by timelimit and ID descending.
     *
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getActiveRounds(): mysqli_result|false
    {
        $sql = "SELECT * 
            FROM lehrdeputat__round 
            WHERE active = ?
            ORDER BY timelimit DESC, id DESC 
            LIMIT 6";

        $result = $this->db->execute_query($sql, [1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;


    }



    /**
     * Retrieves up to 6 active rounds that have started but not yet ended based on a given timestamp.
     *
     * @param int $time Unix timestamp to filter the rounds
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getActiveRoundsByTime(int $time): mysqli_result|false
    {
        $sql = "
        SELECT * 
        FROM lehrdeputat__round 
        WHERE (timestarting IS NULL OR timestarting <= ?) 
          AND timelimit > ? 
          AND active = ? 
        ORDER BY timelimit DESC 
        LIMIT 6
    ";

        $result = $this->db->execute_query($sql, [$time, $time, 1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Retrieves the latest 6 active rounds ordered by timelimit descending.
     *
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getAllActiveRounds(): mysqli_result|false
    {
        $sql = "SELECT * FROM lehrdeputat__round WHERE active = ? ORDER BY timelimit DESC LIMIT 6";

        $result = $this->db->execute_query($sql, [1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    public function getSubmissionCountByRoundAndLehrstuhl(int $roundId, int $lehrstuhlId): int
    {
        $sql = "SELECT * FROM lehrdeputat__submitted WHERE round_id = ? AND lehrstuhl_id = ?";
        $result = $this->db->execute_query($sql, [$roundId, $lehrstuhlId]);

        if ($result instanceof mysqli_result) {
            /** @var int $numRows */
            $numRows = $result->num_rows;
            return $numRows;
        }

        return 0;
    }



    /**
     * Retrieves user details including lehrverpflichtung for a given round and lehrstuhl.
     *
     * @param int $roundId Round ID
     * @param int $lehrstuhlID Lehrstuhl ID
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getUserDetails(int $roundId, int $lehrstuhlID): mysqli_result|false
    {
        $sql = "
        SELECT 
            u.id, 
            l.lehrverpflichtung, 
            u.firstname, 
            u.lastname 
        FROM lehrdeputat__user AS l 
        JOIN user AS u ON l.user_id = u.id 
        WHERE l.active = ? 
          AND l.round_id = ? 
          AND l.lehrstuhl_id = ?
    ";

        $result = $this->db->execute_query($sql, [1, $roundId, $lehrstuhlID]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Retrieves event details including category art for a given round and lehrstuhl.
     *
     * @param int $roundId Round ID
     * @param int $lehrstuhlId Lehrstuhl ID
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getEventDetails(int $roundId, int $lehrstuhlId): mysqli_result|false
    {
        $sql = "
        SELECT 
            l.id, 
            l.type, 
            l.title, 
            l.interdisciplinary, 
            l.sto_vorgesehen, 
            l.sws, 
            l.block, 
            l.teilnehmer, 
            l.comments, 
            c.art 
        FROM lehrdeputat__veranstaltungen AS l 
        JOIN lv_category AS c ON l.type = c.id 
        WHERE l.active = ? 
          AND l.round_id = ? 
          AND l.lehrstuhl_id = ?
    ";

        $result = $this->db->execute_query($sql, [1, $roundId, $lehrstuhlId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Retrieves event details for the round specified by the global copy_from request parameter and given lehrstuhl.
     *
     * @param int $copyFromRoundId Round ID to copy from (usually $request['db']['copy_from'])
     * @param int $lehrstuhlId Lehrstuhl ID
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getEventDetailsByCopyFrom(int $copyFromRoundId, int $lehrstuhlId): mysqli_result|false
    {
        $sql = "
        SELECT 
            l.id, 
            l.type, 
            l.title, 
            l.interdisciplinary, 
            l.sto_vorgesehen, 
            l.sws, 
            l.block, 
            l.teilnehmer, 
            l.comments, 
            c.art 
        FROM lehrdeputat__veranstaltungen AS l 
        JOIN lv_category AS c ON l.type = c.id 
        WHERE l.active = ? 
          AND l.round_id = ? 
          AND l.lehrstuhl_id = ?
    ";

        $result = $this->db->execute_query($sql, [1, $copyFromRoundId, $lehrstuhlId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }



    /**
     * Retrieves details of a specific Veranstaltung (event) by copyId for given lehrstuhl and round (copy_from).
     *
     * @param int $copyId Veranstaltung ID to copy
     * @param int $roundId Round ID to copy from (usually $request['db']['copy_from'])
     * @param int $lehrstuhlId Lehrstuhl ID
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getCopyLvDetails(int $copyId, int $roundId, int $lehrstuhlId): mysqli_result|false
    {
        $sql = "
        SELECT * 
        FROM lehrdeputat__veranstaltungen 
        WHERE id = ? 
          AND active = ? 
          AND lehrstuhl_id = ? 
          AND round_id = ?
    ";

        $result = $this->db->execute_query($sql, [$copyId, 1, $lehrstuhlId, $roundId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Inserts a new Veranstaltung copied from an existing one with updated metadata.
     *
     * @param array{
     *     lehrstuhl_id: int,
     *     lvnr: string,
     *     type: int,
     *     title: string,
     *     interdisciplinary: int,
     *     sto_vorgesehen: int,
     *     sws: float,
     *     block: int,
     *     teilnehmer: int,
     *     comments: string
     * } $copyLvs Source Veranstaltung data to copy
     * @param int $copyId ID of the Veranstaltung being copied
     * @param int $roundId Round ID to copy to
     * @param int $editorUserId User ID who performs the edit
     * @param int $timestamp Unix timestamp of insertion
     * @return bool True on success, false on failure
     */
    public function insertEventFromCopy(array $copyLvs, int $copyId, int $roundId, int $editorUserId, int $timestamp): bool
    {
        $sql = "
        INSERT INTO lehrdeputat__veranstaltungen SET
            lehrstuhl_id = ?,
            lvnr = ?,
            round_id = ?,
            type = ?,
            title = ?,
            interdisciplinary = ?,
            sto_vorgesehen = ?,
            sws = ?,
            block = ?,
            teilnehmer = ?,
            comments = ?,
            edit = ?,
            timestamp = ?,
            change_history = ?
    ";

        $changeHistory = "Copy from " . $copyId;

        return (bool) $this->db->execute_query($sql, [
            $copyLvs['lehrstuhl_id'],
            $copyLvs['lvnr'],
            $roundId,
            $copyLvs['type'],
            $copyLvs['title'],
            $copyLvs['interdisciplinary'],
            $copyLvs['sto_vorgesehen'],
            $copyLvs['sws'],
            $copyLvs['block'],
            $copyLvs['teilnehmer'],
            $copyLvs['comments'],
            $editorUserId,
            $timestamp,
            $changeHistory,
        ]);
    }

    /**
     * Retrieves checklist of users with their lehrverpflichtung for a given Lehrstuhl and round.
     *
     * @param int $lehrstuhlId Lehrstuhl ID
     * @param int $round Round ID
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getUserCheckList(int $lehrstuhlId, int $round): mysqli_result|false
    {
        $sql = "
        SELECT 
            u.id, 
            l.lehrverpflichtung, 
            u.firstname, 
            u.lastname 
        FROM lehrdeputat__user AS l 
        JOIN user AS u ON l.user_id = u.id 
        WHERE l.active = ? 
          AND l.round_id = ? 
          AND l.lehrstuhl_id = ?
    ";

        $result = $this->db->execute_query($sql, [1, $round, $lehrstuhlId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }



    /**
     * Retrieves the duration type (dauer_type) of a given LV category.
     *
     * @param int $categoryId
     * @return array<string, mixed> associative array of the row or empty array if not found
     */
    public function getExcursionType(int $categoryId): array
    {
        $sql = "
        SELECT * 
        FROM lv_category 
        WHERE id = ? 
          AND active = ?
    ";

        $result = $this->db->execute_query($sql, [$categoryId, 1]);

        if ($result instanceof \mysqli_result) {
            if ($row = $result->fetch_assoc()) {
                return $row;
            }
        }

        return []; // return empty array if not found
    }




    /**
     * Inserts a new Lehrveranstaltung record into the database.
     *
     * @param array<string, mixed> $userdata User data array containing 'id' and 'org'
     * @param int $round Round ID
     * @param int $time Timestamp of insertion
     * @param array<string, array<string, mixed>> $request Request data containing the Veranstaltung details
     * @return bool True on success, false on failure
     */
    public function insertNewVeranstaltung(array $userdata, int $round, int $time, array $request): bool
    {
        $sql = "
        INSERT INTO lehrdeputat__veranstaltungen (
            lvnr, lehrstuhl_id, round_id, type, title, interdisciplinary,
            sto_vorgesehen, sws, block, teilnehmer, comments, edit, timestamp, change_history
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ";

        $params = [
            $request['db']['lv_number'],
            $userdata['org'],
            $round,
            $request['db']['lv_category'],
            $request['db']['lehrveranstaltung'],
            $request['db']['interdisziplinaer'],
            $request['db']['sto_vorgesehen'],
            $request['db']['lv_dauer'],
            $request['db']['blockveranstaltung'],
            $request['db']['lehrveranstaltung_teilnehmer'],
            $request['db']['comments'],
            $userdata['id'],
            $time,
            'title=newly added&lvnr=newly added&type=newly added&block=newly added&sws=newly added&interdisciplinary=newly added&sto_vorgesehen=newly added&teilnehmer=newly added&comments=newly added'
        ];

        return (bool) $this->db->execute_query($sql, $params);
    }



    /**
     * Counts the number of submitted entries for a given round and lehrstuhl.
     *
     * @param int $roundId Round ID
     * @param int $lehrstuhlId Lehrstuhl ID
     * @return int Number of submitted entries
     */
    public function countSubmittedByRoundAndLehrstuhl(int $roundId, int $lehrstuhlId): int
    {
        $sql = "
        SELECT * 
        FROM lehrdeputat__submitted 
        WHERE round_id = ? 
          AND lehrstuhl_id = ?
    ";

        $result = $this->db->execute_query($sql, [$roundId, $lehrstuhlId]);

        if ($result instanceof mysqli_result) {
            /** @var int $numRows */
            $numRows = $result->num_rows;
            return $numRows;
        }

        return 0;
    }



    /**
     * Retrieves filtered Lehrveranstaltungen for given lehrstuhl and round, with optional filters.
     *
     * @param int $orgId Lehrstuhl ID
     * @param int $roundId Round ID
     * @param string $filter_cat Optional SQL snippet filter for category (e.g. "AND v.type = 3")
     * @param string $filter_missing_info Optional SQL snippet filter (e.g. "AND v.title IS NOT NULL")
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getFilteredVeranstaltungen(
        int $orgId,
        int $roundId,
        string $filter_cat = '',
        string $filter_missing_info = ''
    ): mysqli_result|false {
        $sql = "
        SELECT 
            v.title, v.type, v.sws, v.id, v.interdisciplinary, 
            v.sto_vorgesehen, v.block, v.teilnehmer
        FROM lehrdeputat__veranstaltungen AS v
        WHERE v.active = ?
          AND v.lehrstuhl_id = ?
          AND v.round_id = ?
          $filter_cat
          $filter_missing_info
        ORDER BY v.type, v.title
    ";

        $result = $this->db->execute_query($sql, [1, $orgId, $roundId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Counts submitted entries for a given round and lehrstuhl.
     *
     * @param int $roundId Round ID
     * @param int $lehrstuhlId Lehrstuhl ID
     * @return int Number of submitted entries
     */
    public function getSubmitEntriesByRound(int $roundId, int $lehrstuhlId): int
    {
        $sql = "SELECT * FROM lehrdeputat__submitted WHERE round_id = ? AND lehrstuhl_id = ?";
        $result = $this->db->execute_query($sql, [$roundId, $lehrstuhlId]);

        if ($result instanceof mysqli_result) {
            /** @var int $numRows */
            $numRows = $result->num_rows;
            return $numRows;
        }

        return 0;
    }



    /**
     * Retrieves active LV users by Lehrveranstaltung ID.
     *
     * @param int $vaId Lehrveranstaltung ID
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getLvUserByVa(int $vaId): mysqli_result|false
    {
        $sql = "
        SELECT l.id, u.firstname, u.lastname, l.percentage 
        FROM lehrdeputat__lv_user AS l
        JOIN user AS u ON l.user_id = u.id
        WHERE l.lv_id = ? AND l.active = ?
    ";

        $result = $this->db->execute_query($sql, [$vaId, 1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


}
