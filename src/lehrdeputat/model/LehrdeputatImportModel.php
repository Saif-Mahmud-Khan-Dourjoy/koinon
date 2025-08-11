<?php

namespace koinon\lehrdeputat\model;

use mysqli;
use mysqli_result;

readonly class LehrdeputatImportModel
{
    public function __construct(private mysqli $db)
    {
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


    /**
     * Retrieves the ID of a Lehrstuhl (chair) based on chair name.
     *
     * This method fetches the Lehrstuhl ID using the chair name.
     * If exact match fails, it uses fuzzy matching with word parts.
     *
     * @param string $chairName The name of the chair (Lehrstuhl).
     *
     * @return int|null The Lehrstuhl ID if found, or null if not found.
     */
    public function getLehrstuhlId(string $chairName): ?int
    {
        // Clean the chair name and set flags
        $is_chair_for = 0;
        $is_professor_for = 0;

        // Step 1: Check for prefixes and set flags, then remove them
        if (preg_match('/^L\.f\.\s*/', $chairName)) {
            $is_chair_for = 1;
            $cleanName = preg_replace('/^L\.f\.\s*/', '', $chairName);
        } elseif (preg_match('/^Prof\.f\.\s*/', $chairName)) {
            $is_professor_for = 1;
            $cleanName = preg_replace('/^Prof\.f\.\s*/', '', $chairName);
        } else {
            $cleanName = $chairName;
        }

        // Step 2: Remove suffixes in parentheses like "(DSS)" or anything else
        $cleanName = preg_replace('/\s*\([^)]*\)$/', '', (string) $cleanName);

        // Step 3: Trim any remaining whitespace
        $cleanName = trim((string) $cleanName);

        // Step 2: Try LIKE match to get all possible matches
        $sql = "
        SELECT id, name
        FROM lehrstuhl
        WHERE active = ? AND name LIKE ?
    ";
        $result = $this->db->execute_query($sql, [1, '%' . $cleanName . '%']);

        if ($result !== null) {
            // Fetch all matching rows
            $matches = [];

            if ($result instanceof mysqli_result) {
                while (($row = $result->fetch_assoc()) !== null) {
                    $matches[] = $row;
                }
            }

            // If we have matches, apply the logic based on flags
            if (!empty($matches)) {
                // If only one match, return it
                if (count($matches) === 1) {
                    $id = $matches[0]['id'] ?? null;
                    return is_numeric($id) ? (int) $id : null;
                }

                // Multiple matches - check flags
                if ($is_chair_for === 1) {
                    // Look for "Lehrstuhl" in the name first
                    foreach ($matches as $match) {
                        if (is_array($match) && isset($match['name'], $match['id']) && is_string($match['name']) &&
                            is_numeric($match['id']) && stripos($match['name'], 'Lehrstuhl') !== false
                        ) {
                            return (int) $match['id'];
                        }
                    }
                } elseif ($is_professor_for === 1) {
                    // Look for "Professur" in the name first
                    foreach ($matches as $match) {
                        if (
                            is_array($match) && isset($match['name'], $match['id']) && is_string($match['name']) &&
                            is_numeric($match['id']) && stripos($match['name'], 'Professur') !== false
                        ) {
                            return (int) $match['id'];
                        }
                    }
                    // If no "Professur" found, look for "Professor" or "Prof"
                    foreach ($matches as $match) {
                        if (
                            is_array($match) && isset($match['name'], $match['id']) &&
                            is_string($match['name']) && is_numeric($match['id']) &&
                            (
                                stripos($match['name'], 'Professor') !== false ||
                                stripos($match['name'], 'Prof') !== false
                            )
                        ) {
                            return (int) $match['id'];
                        }
                    }
                }

                // If no specific match found based on flags, return the first match
                return null;
            }
        }

        // Step 3: If LIKE match failed, try fuzzy matching
        // Split the cleaned name by dots and other separators
        $array = preg_split('/[.\-\/\s]+/', $cleanName, -1, PREG_SPLIT_NO_EMPTY);

        if (empty($array)) {
            return null;
        }

        $params = [1]; // active parameter
        $query = "SELECT id, name FROM lehrstuhl WHERE active = ?";

        // Add LIKE conditions for each word part
        for ($i = 0; $i < count($array); $i++) {
            if (strlen(trim($array[$i])) >= 2) { // Only use parts with at least 2 characters
                $query .= " AND REPLACE(REPLACE(REPLACE(name, ' ', ''), '.', ''), '/', '') LIKE ?";
                $params[] = '%' . str_replace([' ', '.', '/'], '', $array[$i]) . '%';
            }
        }

        $result = $this->db->execute_query($query, $params);
        // Handle result based on number of matches
        if ($result === false) {
            return null;
        }

        // Fetch all results from fuzzy matching
        $fuzzyMatches = [];
        if ($result instanceof mysqli_result) {
            while ($row = $result->fetch_assoc()) {
                if ($row !== null) {
                    $fuzzyMatches[] = $row;
                }
            }
        }

        if (!empty($fuzzyMatches)) {
            if (count($fuzzyMatches) === 1) {
                return (int) $fuzzyMatches[0]['id'];
            } else {
                // Multiple matches found, try to refine with type-specific keywords
                if ($is_professor_for === 1) {
                    // Prioritize Professur over others
                    foreach ($fuzzyMatches as $match) {
                        if (is_array($match) && isset($match['name'], $match['id']) && is_string($match['name']) &&
                            is_numeric($match['id']) && stripos($match['name'], 'Professur') !== false
                        ) {
                            return (int) $match['id'];
                        }
                    }

                    // Fallback to general Professor search
                    foreach ($fuzzyMatches as $match) {
                        if (is_array($match) && isset($match['name'], $match['id']) && is_string($match['name']) && is_numeric($match['id']) &&
                            (stripos($match['name'], 'Prof') !== false)
                        ) {
                            return (int) $match['id'];
                        }
                    }
                }

                if ($is_chair_for === 1) {
                    // Prioritize Lehrstuhl
                    foreach ($fuzzyMatches as $match) {
                        if (is_array($match) && isset($match['name'], $match['id']) && is_string($match['name']) &&
                            is_numeric($match['id']) && stripos($match['name'], 'Lehrstuhl') !== false
                        ) {
                            return (int) $match['id'];
                        }
                    }
                }

                // If still multiple results, return the first one
                return (int) $fuzzyMatches[0]['id'];
            }
        }
        return null;
    }


    /**
     * Finds a user ID by their first and last name.
     *
     * Performs a case-insensitive search for a user based on their first and last name.
     * Names are trimmed of whitespace and compared using lowercase matching to handle
     * variations in capitalization. Returns the first matching user ID found.
     *
     * @param string $firstName The user's first name to search for
     * @param string $lastName The user's last name to search for
     *
     * @return int|null The user ID if found, null if no matching user exists or query failed
     *
     */
    public function findByName(string $firstName, string $lastName): ?int
    {
        $result = $this->db->execute_query(
            "SELECT id 
         FROM user 
         WHERE LOWER(firstname) = LOWER(?) 
           AND LOWER(lastname) = LOWER(?)
         LIMIT 1",
            [trim($firstName), trim($lastName)]
        );

        if (!$result instanceof mysqli_result) {
            return null;
        }

        $row = $result->fetch_row();

        if ($row === null) {
            return null;
        }

        return (int)$row[0];
    }



    /**
     * Checks if a chair (Lehrstuhl) exists in the database.
     *
     * This method validates whether a given chair ID corresponds to an existing
     * chair record before attempting to create/update teaching load entries
     *
     * @param int $chairId The ID of the chair (Lehrstuhl) to validate
     *
     * @return bool True if the chair exists, false if not found or query failed
     *
     */
    public function chairExists(int $chairId): bool
    {
        $sql = "SELECT id FROM lehrstuhl WHERE id = ?";
        $result = $this->db->execute_query($sql, [$chairId]);
        return $result instanceof mysqli_result && $result->num_rows > 0;
    }


    /**
     * Checks if an identical active teaching load entry already exists to determine if update can be skipped.
     *
     * This method verifies whether a user already has an active teaching load record
     * with exactly the same teaching obligation (SWS) and role designation in the specified
     * round and chair. Used to optimize imports by skipping redundant updates when all
     * values remain unchanged.
     *
     * @param int $round The round ID for the teaching load period
     * @param int $userId The ID of the user to check for existing entries
     * @param int $chairId The ID of the chair (Lehrstuhl)
     * @param float $sws The teaching obligation in semester weekly hours (Semesterwochenstunden)
     * @param int $roleId The ID of the role designation (Amtsbezeichnung)
     *
     * @return bool True if an identical active entry exists (skip entry), false if entry differs or doesn't exist
     *
     */
    public function entryExistsSkip(int $round, int $userId, int $chairId, float $sws, int  $roleId): bool
    {
        $sql = "SELECT id FROM lehrdeputat__user WHERE round_id = ? AND user_id = ? AND lehrstuhl_id = ? AND lehrverpflichtung = ? AND amtsbezeichnung_id = ? AND active = 1";
        $result = $this->db->execute_query($sql, [$round, $userId, $chairId, $sws, $roleId]);
        return $result instanceof mysqli_result && $result->num_rows > 0;
    }


    /**
     * Checks if an active teaching load entry exists for a specific user, round, and chair combination.
     *
     * This method verifies whether a user already has an active teaching load record
     * in the specified round and chair before attempting to create or update entries.
     * Only active records (active = 1) are considered.
     *
     * @param int $round The round ID for the teaching load period
     * @param int $userId The ID of the user to check for existing entries
     * @param int $chairId The ID of the chair (Lehrstuhl)
     *
     * @return bool True if an active entry exists, false if no entry found or query failed
     *
     */
    public function entryExists(int $round, int $userId, int $chairId): bool
    {
        $sql = "SELECT id FROM lehrdeputat__user WHERE round_id = ? AND user_id = ? AND lehrstuhl_id = ? AND active = 1";
        $result = $this->db->execute_query($sql, [$round, $userId, $chairId]);
        return $result instanceof mysqli_result && $result->num_rows > 0;
    }


    /**
     * Inserts a new teaching load record for a user in a specific round and chair.
     *
     * Creates a new teaching obligation entry with role designation, teaching hours (SWS),
     * and initializes the change history to track future modifications. All fields are
     * marked as "newly added" in the initial change history.
     *
     * @param int $round The round ID for the teaching load period
     * @param int $userId The ID of the user for whom the teaching load is being created
     * @param int $chairId The ID of the chair (Lehrstuhl)
     * @param int $roleId The ID of the role designation (Amtsbezeichnung)
     * @param float $sws The teaching obligation in semester weekly hours (Semesterwochenstunden)
     * @param int $createdBy The ID of the user creating this teaching load record
     * @param int $time Unix timestamp of when this record is being created
     *
     * @return bool True if the insertion was successful, false if the insert operation failed
     *
     */
    public function insertTeachingLoad(int $round, int $userId, int $chairId, int $roleId, float $sws, int $createdBy, int $time): bool
    {
        $sql = "INSERT INTO lehrdeputat__user SET round_id = ?, user_id = ?, lehrstuhl_id = ?, amtsbezeichnung_id = ?, lehrverpflichtung = ?, edit = ?, change_history = ?, submit_comment = ?,  timestamp = ?";
        $changeHistory = 'amtsbezeichnung_id=newly added&lehrverpflichtung=newly added&submit_comment=newly added';
        $submitComment = '';
        return $this->db->execute_query($sql, [$round, $userId, $chairId, $roleId, $sws, $createdBy, $changeHistory, $submitComment,  $time]) !== false;
    }


    /**
     * Updates the teaching load for a specific user in a given round and chair.
     *
     * This method updates user teaching obligations including role designation,
     * teaching hours (SWS), and maintains a change history for tracking modifications.
     * It preserves historical changes when the same values are being set again,
     * or records the previous values as history when changes are made.
     *
     * @param int $round The round ID for the teaching load for particular application round
     * @param int $userId The ID of the user whose teaching obligor is being updated
     * @param int $chairId The ID of the chair for particular teaching obligor (Lehrstuhl)
     * @param int $roleId The ID of the role designation (Amtsbezeichnung)
     * @param float $sws The teaching obligation in semester weekly hours (Semesterwochenstunden)
     * @param int $createdBy The ID of the user making this update
     * @param int $time Unix timestamp of when this update is being made
     *
     * @return bool True if the update was successful, false if user not found or update failed
     *
     */
    public function updateTeachingLoad(int $round, int $userId, int $chairId, int $roleId, float $sws, int $createdBy, int $time): bool
    {
        $old_user_query = "SELECT * FROM lehrdeputat__user WHERE user_id = ? and lehrstuhl_id = ? and round_id = ?";
        $queryResult = $this->db->execute_query($old_user_query, [$userId, $chairId, $round]);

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
        $comment = '';


        if (!empty($old_user_data['change_history']) && is_string($old_user_data['change_history'])) {
            $parsed_history = [];
            parse_str($old_user_data['change_history'], $parsed_history);

            $change_history_amtsbezeichnung_id = ($roleId === $old_user_data['amtsbezeichnung_id'])
                ? ($parsed_history['amtsbezeichnung_id'] ?? 'newly added')
                : ($old_user_data['amtsbezeichnung_id'] ?? 'newly added');


            $change_history_lehrverpflichtung = ($sws === (float)$old_user_data['lehrverpflichtung'])
                ? ($parsed_history['lehrverpflichtung'] ?? 'newly added')
                : ($old_user_data['lehrverpflichtung'] ?? 'newly added');

            $change_history_comment = ($comment === $old_user_data['submit_comment'])
                ? ($parsed_history['submit_comment'] ?? 'newly added')
                : ($old_user_data['submit_comment'] ?? 'newly added');

        } else {
            if ($roleId !== $old_user_data['amtsbezeichnung_id']) {
                $change_history_amtsbezeichnung_id = $old_user_data['amtsbezeichnung_id'] ?? 'newly added';
            }

            if ($sws !== $old_user_data['lehrverpflichtung']) {
                $change_history_lehrverpflichtung = $old_user_data['lehrverpflichtung'] ?? 'newly added';
            }

            if ($comment !== $old_user_data['submit_comment']) {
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
            '&submit_comment=' . $change_history_comment;


        $sql = "UPDATE lehrdeputat__user SET amtsbezeichnung_id = ?, lehrverpflichtung = ?, edit = ?, timestamp = ?, change_history = ? WHERE round_id = ? AND user_id = ? AND lehrstuhl_id = ?";
        return $this->db->execute_query($sql, [$roleId, $sws, $createdBy, $time, $new_change_history,  $round, $userId, $chairId]) !== false;
    }

    /**
     *  Determines the role ID based on employee group and tariff information.
     *  Maps employee group codes and tariff levels to specific role designations
     *  and retrieves the corresponding ID from the database.
     *
     * @param array<string, mixed> $data
     * @return int|null The role ID if found, null if no matching role or data is invalid
     */
    public function getRoleId(array $data): ?int
    {
        if (!isset($data['Mitarbeitergruppe'])) {
            return null;
        }

        $gruppe = $data['Mitarbeitergruppe'];
        $tarif = $data['Tarifgruppe'] ?? null;

        $role = null;

        if ($gruppe === 'P' || $gruppe === '6') {
            $role = 'Professor/in';
        } elseif ($gruppe === 'W') {
            $role = 'Angestellte/r';
        } elseif ($gruppe === 'A') {
            if ($tarif == 'A14' || $tarif == 'A15') {
                $role = 'Akademische/r Oberrätin/Oberrat auf Zeit';
            } elseif ($tarif === 'A13') {
                $role = 'Akademische/r Rätin/Rat auf Zeit';
            }
        } elseif ($gruppe === '3') {
            $role = 'Wissenschaftliche Mitarbeiter im Beamtenverhältnis (unbefristet)';
        }

        if (!$role) {
            return null;
        }
        $sql = "SELECT id FROM lehrdeputat__amtsbezeichnung WHERE active = ? AND bezeichnung = ?";
        $result = $this->db->execute_query($sql, [1, $role]);

        if ($result instanceof \mysqli_result) {
            $row = $result->fetch_assoc();
            if ($row && isset($row['id'])) {
                return (int) $row['id'];
            }
        }
        return null;
    }
}
