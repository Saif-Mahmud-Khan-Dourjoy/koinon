<?php

namespace koinon\lehrdeputat\model;

use mysqli;
use mysqli_result;

readonly class LehrdeputatPersonenModel
{
    public function __construct(private mysqli $db)
    {
    }

    /**
     * Check if the Lehrstuhl has deputat requirements and is active for the given org ID.
     *
     * @param int $orgId
     * @return bool
     */
    public function checkLehrstuhlRequirements(int $orgId): bool
    {
        $sql = "
        SELECT * 
        FROM lehrstuhl 
        WHERE deputat_req = ? 
          AND active = ? 
          AND id = ?
    ";

        $result = $this->db->execute_query($sql, [1, 1, $orgId]);

        return $result instanceof mysqli_result && $result->num_rows === 1;
    }




    /**
     * Get user and position info for deletion confirmation from Lehrdeputat.
     *
     * @param int $orgId
     * @return mysqli_result|false
     */
    public function deletequery(int $orgId): mysqli_result|false
    {
        global $request;

        $sql = "
        SELECT
            a.bezeichnung,
            u.firstname,
            u.lastname,
            u.id,
            l.round_id
        FROM lehrdeputat__user AS l
        JOIN user AS u ON l.user_id = u.id
        LEFT JOIN lehrdeputat__amtsbezeichnung a ON l.amtsbezeichnung_id = a.id
        WHERE
            l.id = ?
            AND l.active = ?
            AND l.lehrstuhl_id = ?
    ";

        $result = $this->db->execute_query($sql, [
            $request['db']['del'],
            1,
            $orgId
        ]);
        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }



    /**
     * Check how many active Lehrveranstaltungen are available for given round, user, and lehrstuhl.
     *
     * @param int $roundId
     * @param int $lvId
     * @param int $ordId
     * @return int
     */
    public function checkVeranstaltungenAvailable(int $roundId, int $lvId, int $ordId): int
    {
        $sql = "
        SELECT 1
        FROM lehrdeputat__veranstaltungen AS v
        JOIN lehrdeputat__lv_user AS l ON v.id = l.lv_id
        WHERE 
            v.round_id = ?
            AND l.user_id = ?
            AND v.active = ?
            AND l.active = ?
            AND v.lehrstuhl_id = ?
    ";

        /** @var mysqli_result|false $result */
        $result = $this->db->execute_query($sql, [
            $roundId,
            $lvId,
            1,
            1,
            $ordId
        ]);

        return $result instanceof mysqli_result ? (int) $result->num_rows : 0;
    }


    /**
     * Check how many active Arbeiten are available for given round, user, and lehrstuhl.
     *
     * @param int $roundId
     * @param int $lvId
     * @param int $ordId
     * @return int
     */
    public function checkArbeitenAvailable(int $roundId, int $lvId, int $ordId): int
    {
        $sql = "
        SELECT * FROM lehrdeputat__arbeiten
        WHERE 
            round_id = ? 
            AND user_id = ? 
            AND active = ? 
            AND lehrstuhl_id = ?
    ";

        /** @var mysqli_result|false $result */
        $result = $this->db->execute_query($sql, [
            $roundId,
            $lvId,
            1,
            $ordId
        ]);

        return $result instanceof mysqli_result ? (int) $result->num_rows : 0;
    }


    /**
     * Deactivate a user by setting active=0 for given user ID and lehrstuhl.
     *
     * @param int $orgId
     * @return mysqli_result|bool
     */
    public function deactivateUser(int $orgId): mysqli_result|bool
    {
        global $request;

        $sql = "
        UPDATE lehrdeputat__user
        SET active = ?
        WHERE id = ?
          AND lehrstuhl_id = ?
    ";

        return $this->db->execute_query($sql, [
            0,
            $request['db']['del'],
            $orgId
        ]);
    }


    /**
     * Get the 6 most recent active rounds ordered by timelimit and id descending.
     *
     * @return mysqli_result|false
     */
    public function getRecentActiveRounds(): mysqli_result|false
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
     * Get data required to edit a Lehrdeputat user entry.
     *
     * @param int $orgId
     * @return mysqli_result|false
     */
    public function getEditData(int $orgId): mysqli_result|false
    {
        global $request;

        $sql = "
        SELECT 
            l.amtsbezeichnung_id, 
            l.lehrverpflichtung, 
            l.submit_comment, 
            u.firstname, 
            u.lastname, 
            l.round_id, 
            l.lehrstuhl_id 
        FROM lehrdeputat__user AS l 
        JOIN user AS u ON l.user_id = u.id 
        WHERE 
            l.id = ?
            AND l.active = ?
            AND l.lehrstuhl_id = ?
    ";

        $result = $this->db->execute_query($sql, [
            $request['db']['edit'],
            1,
            $orgId
        ]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Check if a submission exists for the given round and lehrstuhl.
     *
     * @param int $roundId
     * @param int $lehrstuhlId
     * @return int
     */
    public function checkSubmissionExists(int $roundId, int $lehrstuhlId): int
    {
        $sql = "
        SELECT *
        FROM lehrdeputat__submitted
        WHERE round_id = ?
          AND lehrstuhl_id = ?
    ";

        /** @var mysqli_result|false $result */
        $result = $this->db->execute_query($sql, [
            $roundId,
            $lehrstuhlId
        ]);

        return $result instanceof mysqli_result ? (int) $result->num_rows : 0;
    }


    /**
     * Update a Lehrdeputat user with new data and maintain change history.
     *
     * @param array<string, array<string, mixed>> $request
     * @param array<string, mixed> $userdata
     * @param float $lehr
     * @param int $time
     * @return bool
     */
    public function updateLehrdeputatUser(array $request, array $userdata, float $lehr, int $time): bool
    {
        $old_user_query = "SELECT * FROM lehrdeputat__user WHERE id = ?";
        $queryResult = $this->db->execute_query($old_user_query, [$request['db']['edit']]);

        if (!$queryResult instanceof mysqli_result) {
            return false;
        }

        $old_user_data = $queryResult->fetch_assoc();

        if (!is_array($old_user_data)) {
            return false;
        }

        $change_history_amtsbezeichnung_id = 'newly added';
        $change_history_lehrverpflichtung = 'newly added';
        $change_history_comment = 'newly added';

        if (!empty($old_user_data['change_history']) && is_string($old_user_data['change_history'])) {
            $parsed_history = [];
            parse_str($old_user_data['change_history'], $parsed_history);

            $change_history_amtsbezeichnung_id = ((int) $request['db']['dienstbezeichnung'] === (int) $old_user_data['amtsbezeichnung_id'])
                ? ($parsed_history['amtsbezeichnung_id'] ?? 'newly added')
                : ($old_user_data['amtsbezeichnung_id'] ?? 'newly added');


            $change_history_lehrverpflichtung = ($lehr === (float) $old_user_data['lehrverpflichtung'])
                ? ($parsed_history['lehrverpflichtung'] ?? 'newly added')
                : ($old_user_data['lehrverpflichtung'] ?? 'newly added');

            $change_history_comment = ($request['db']['submit_comment'] === $old_user_data['submit_comment'])
                ? ($parsed_history['submit_comment'] ?? 'newly added')
                : ($old_user_data['submit_comment'] ?? 'newly added');

        } else {
            if ((int) $request['db']['dienstbezeichnung'] !== (int) $old_user_data['amtsbezeichnung_id']) {
                $change_history_amtsbezeichnung_id = $old_user_data['amtsbezeichnung_id'] ?? 'newly added';
            }

            if ($lehr !== (float) $old_user_data['lehrverpflichtung']) {
                $change_history_lehrverpflichtung = $old_user_data['lehrverpflichtung'] ?? 'newly added';
            }

            if ($request['db']['submit_comment'] !== $old_user_data['submit_comment']) {
                $change_history_comment = $old_user_data['submit_comment'] ?? 'newly added';
            }
        }

        /**
         * @var string $change_history_amtsbezeichnung_id
         * @var string $change_history_lehrverpflichtung
         * @var string $change_history_comment
         */
        $new_change_history = 'amtsbezeichnung_id=' . urlencode($change_history_amtsbezeichnung_id) .
            '&lehrverpflichtung=' . urlencode($change_history_lehrverpflichtung) .
            '&submit_comment=' . urlencode($change_history_comment);

        $sql = "
        UPDATE lehrdeputat__user SET
            change_history = ?,
            amtsbezeichnung_id = ?,
            lehrverpflichtung = ?,
            submit_comment = ?,
            edit = ?,
            timestamp = ?
        WHERE id = ? AND lehrstuhl_id = ?
    ";

        $params = [
            $new_change_history,
            $request['db']['dienstbezeichnung'],
            $lehr,
            $request['db']['submit_comment'],
            $userdata['id'],
            $time,
            $request['db']['edit'],
            $userdata['org'],
        ];

        return $this->db->execute_query($sql, $params) !== false;
    }


    /**
     * @param int $depuserid User ID in the deputat system
     * @param int $round Round ID
     * @param int $orgId User data with 'org' key (lehrstuhl_id)
     *
     * @return bool True if exactly one matching user record is found, false otherwise
     */
    public function checkUserExistence(int $depuserid, int $round, int $orgId): bool
    {
        $sql = "
        SELECT id
        FROM lehrdeputat__user
        WHERE 
            user_id = ? 
            AND lehrstuhl_id = ? 
            AND round_id = ? 
            AND active = ?
    ";

        $result = $this->db->execute_query($sql, [
            $depuserid,
            $orgId,
            $round,
            1
        ]);

        if ($result instanceof mysqli_result) {
            return $result->num_rows === 1;
        }

        return false;
    }


    /**
     * Inserts a new record into lehrdeputat__user table.
     *
     * @param int|string $round       Round ID
     * @param int|string $depuserid   User ID in deputat system
     * @param array<string, array<string, mixed>> $request  Request data containing deputat fields
     * @param array<string, mixed> $userdata User data with keys 'org' and 'id'
     * @param int $time        Timestamp or datetime string
     *
     * @return bool True on success, false on failure
     */
    public function insertLehrdeputatUser(
        int|string $round,
        int|string $depuserid,
        array $request,
        array $userdata,
        int $time
    ): bool {
        $sql = "
        INSERT INTO lehrdeputat__user SET
            round_id = ?,
            lehrstuhl_id = ?,
            user_id = ?,
            amtsbezeichnung_id = ?,
            lehrverpflichtung = ?,
            submit_comment = ?,
            edit = ?,
            timestamp = ?,
            change_history = ?
    ";

        $changeHistory = 'amtsbezeichnung_id=newly added&lehrverpflichtung=newly added&submit_comment=newly added';

        $params = [
            $round,
            $userdata['org'],
            $depuserid,
            $request['db']['dienstbezeichnung'],
            $request['db']['lehrverpflichtung'],
            $request['db']['submit_comment'],
            $userdata['id'],
            $time,
            $changeHistory
        ];

        $result = $this->db->execute_query($sql, $params);

        return $result !== false;
    }



    /**
     * Checks if there are any submissions for a given round and lehrstuhl.
     *
     * @param int $propId      containing 'id' of the round
     * @param int $orgId containing 'org' (lehrstuhl_id)
     *
     * @return bool True if submissions exist, false otherwise
     */
    public function isRoundSubmitted(int $propId, int $orgId): bool
    {
        $sql = "
        SELECT * 
        FROM lehrdeputat__submitted 
        WHERE 
            round_id = ? 
            AND lehrstuhl_id = ?
    ";

        $result = $this->db->execute_query($sql, [
            $propId,
            $orgId
        ]);

        if ($result instanceof mysqli_result) {
            return $result->num_rows > 0;
        }

        return false;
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
        WHERE (timestarting IS NULL OR timestarting <= ?) 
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


    /**
     * Retrieves all active amtsbezeichnungen.
     *
     * @return mysqli_result|false Result set on success, false on failure.
     */
    public function getActiveAmtsbezeichnungen(): mysqli_result|false
    {
        $sql = "SELECT * FROM lehrdeputat__amtsbezeichnung WHERE active = ?";

        $result = $this->db->execute_query($sql, [1]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }



    /**
     * Retrieves the 5 most recent active rounds submitted for the given lehrstuhl.
     *
     * @param int $orgId User data containing 'org' (lehrstuhl_id)
     *
     * @return mysqli_result|false Result set on success, false on failure.
     */
    public function getRecentSubmittedRounds(int $orgId): mysqli_result|false
    {
        $sql = "
        SELECT r.id, r.name 
        FROM lehrdeputat__round r 
        LEFT JOIN lehrdeputat__submitted s ON r.id = s.round_id 
        WHERE r.active = ? AND s.lehrstuhl_id = ?
        ORDER BY r.timelimit DESC 
        LIMIT 5
    ";

        $result = $this->db->execute_query($sql, [1, $orgId]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }


    /**
     * Checks if a round has NOT been submitted for the given lehrstuhl.
     *
     * @param int $propId  containing 'id' of the round
     * @param int $orgId containing 'org' (lehrstuhl_id)
     *
     * @return bool True if no submissions exist, false otherwise
     */
    public function isRoundNotSubmitted(int $propId, int $orgId): bool
    {
        $sql = "
        SELECT * 
        FROM lehrdeputat__submitted 
        WHERE round_id = ? AND lehrstuhl_id = ?
    ";

        $result = $this->db->execute_query($sql, [
            $propId,
            $orgId
        ]);

        if ($result instanceof mysqli_result) {
            return $result->num_rows === 0;
        }

        return false;
    }



    /**
     * Retrieves users from a specified round and lehrstuhl, optionally using a provided round ID.
     *
     * @param int $orgId User data containing 'org' (lehrstuhl_id)
     * @param int|null           $value    Optional round ID to override global request value
     *
     * @return mysqli_result|false Result set on success, false on failure
     */
    public function getCopySourceUsers(int $orgId, int $value = null): mysqli_result|false
    {
        global $request;
        $roundId = $value ?? $request['db']['copy_from'];

        $sql = "
        SELECT 
            l.id, 
            u.id AS userid, 
            u.firstname, 
            u.lastname, 
            l.lehrverpflichtung 
        FROM lehrdeputat__user l 
        JOIN user u ON l.user_id = u.id 
        WHERE 
            active = ? AND 
            round_id = ? AND 
            lehrstuhl_id = ?
    ";

        $result = $this->db->execute_query($sql, [1, $roundId, $orgId]);

        if ($result === true) {
            return false;
        }

        return $result;
    }


    /**
     * Copies a lehrdeputat user from one round to another if not already present.
     *
     * @param int                  $copyid  ID of the user record to copy
     * @param array<string, mixed> $userdata User data with 'org' and 'id'
     * @param int                  $time    Timestamp for insertion
     *
     * @return bool Returns true if the amtsbezeichnung_id is 0, false otherwise
     */
    public function copyUserIfNotExists(int $copyid, array $userdata, int $time): bool
    {
        global $request;

        $sqlFetch = "
        SELECT * FROM lehrdeputat__user 
        WHERE id = ? AND active = ? AND lehrstuhl_id = ? AND round_id = ?
    ";
        $check_ld_usr_result = $this->db->execute_query($sqlFetch, [
            $copyid,
            1,
            $userdata['org'],
            $request['db']['copy_from']
        ]);

        // Check that result is mysqli_result before fetch_assoc()
        if (!($check_ld_usr_result instanceof mysqli_result)) {
            return false;
        }

        $check_ld_usr = $check_ld_usr_result->fetch_assoc();
        if (!$check_ld_usr) {
            return false;
        }

        $sqlCheckExist = "
        SELECT * FROM lehrdeputat__user 
        WHERE user_id = ? AND active = ? AND lehrstuhl_id = ? AND round_id = ?
    ";
        $alreadyExistsResult = $this->db->execute_query($sqlCheckExist, [
            $check_ld_usr['user_id'],
            1,
            $userdata['org'],
            $request['db']['copy_to']
        ]);

        // Check result type before accessing num_rows
        $alreadyExists = false;
        if ($alreadyExistsResult instanceof mysqli_result) {
            $alreadyExists = $alreadyExistsResult->num_rows > 0;
        }

        if (!$alreadyExists && $check_ld_usr['amtsbezeichnung_id'] > 0) {
            $sqlInsert = "
            INSERT INTO lehrdeputat__user SET 
                user_id = ?,
                lehrstuhl_id = ?,
                round_id = ?,
                amtsbezeichnung_id = ?,
                lehrverpflichtung = ?,
                edit = ?,
                timestamp = ?,
                change_history = ''
        ";
            $this->db->execute_query($sqlInsert, [
                $check_ld_usr['user_id'],
                $userdata['org'],
                $request['db']['copy_to'],
                $check_ld_usr['amtsbezeichnung_id'],
                $check_ld_usr['lehrverpflichtung'],
                $userdata['id'],
                $time,
            ]);
        }

        return $check_ld_usr['amtsbezeichnung_id'] == 0;
    }



    /**
     * Gets the count of submissions for a given round and lehrstuhl.
     *
     * @param int               $roundId Round ID
     * @param int $orgId  User data containing 'org' (lehrstuhl_id)
     *
     * @return int|string Number of submissions or error string (depends on mysqli)
     */
    public function getSubmissionCount(int $roundId, int $orgId): int|string
    {
        $sql = "SELECT * FROM lehrdeputat__submitted WHERE round_id = ? AND lehrstuhl_id = ?";
        $result = $this->db->execute_query($sql, [$roundId, $orgId]);

        if ($result instanceof mysqli_result) {
            return $result->num_rows;
        }

        return 0;
    }



    /**
     * Retrieves active lehrdeputat users for a given lehrstuhl and round.
     *
     * @param int $orgId User data containing 'org' (lehrstuhl_id)
     * @param int $get_round Round ID
     *
     * @return mysqli_result|false Result set on success, false on failure.
     */
    public function getLehrdeputatUsers(int $orgId, int $get_round): mysqli_result|false
    {
        $sql = "
        SELECT 
            l.id, 
            l.user_id, 
            a.bezeichnung, 
            l.lehrverpflichtung, 
            u.firstname, 
            u.lastname 
        FROM lehrdeputat__user l 
        JOIN user u ON l.user_id = u.id 
        LEFT JOIN lehrdeputat__amtsbezeichnung a ON l.amtsbezeichnung_id = a.id 
        WHERE 
            l.active = ? AND 
            l.lehrstuhl_id = ? AND 
            l.round_id = ?
        ORDER BY u.lastname
    ";

        $result = $this->db->execute_query($sql, [1, $orgId, $get_round]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }

}
