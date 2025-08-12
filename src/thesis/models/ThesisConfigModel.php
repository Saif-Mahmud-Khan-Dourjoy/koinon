<?php

readonly class ThesisConfigModel
{
    /**
     * @param mysqli_ext $db
     */
    public function __construct(private mysqli_ext $db)
    {
        //error_log('DB class  ' . get_class($this->db));
    }

    /**
     * Fetches active degrees for use in a select/dropdown menu.
     * It returns array An associative array mapping 'abschlussid' to 'ab_name'.
     * @return array<int, string>
     */
    public function getActiveDegreesForSelect(): array
    {
        // Define the SQL query, selecting only the columns you need.
        $sql = "SELECT abschlussid, ab_name FROM abschluss_mgmt WHERE active = ?";
        $result = $this->db->execute_query($sql, [1]);

        if (!($result instanceof mysqli_result)) { // Check if the query was successful.
            return [];
        }
        $selectionOptions = [0 => vars('preselect_option')]; // Initialize the array with a default "Please select" option.

        $degrees = $result->fetch_all(MYSQLI_ASSOC); // Fetch all results into an associative array.

        // This sets 'ab_name' as the value and 'abschlussid' as the key.
        $selectionOptions += array_column($degrees, 'ab_name', 'abschlussid');

        return $selectionOptions;
    }

    /**
     * Fetches active teaching load categories for selection.
     * This returns an associative array mapping category 'id' to a formatted string.
     *
     * @return array<int, string>
     */
    public function getActiveCategorySelection(): array
    {
        $sql = "SELECT id, art, faktor FROM lehrdeputat__sa_category WHERE active = ?";
        $result = $this->db->execute_query($sql, [1]);

        if (!($result instanceof mysqli_result)) {
            return []; // Return an empty array on failure.
        }

        $categoryOptions = [];
        $categories = $result->fetch_all(MYSQLI_ASSOC);

        // Loop through the results to build the custom string for each option.
        foreach ($categories as $category) {
            $categoryOptions[$category['id']] = $category['art'] . ' (' . $category['faktor'] . ' SWS)';
        }
        return $categoryOptions;
    }

    /**
     * Fetches active degree programs/course of study for a selection menu, sorted by their identifier.
     * This returns an associative array mapping the program 'id' to a 'name (kennzahl/identifier)' string.
     *
     * @return array<int, string>
     */
    public function getSortedDegreeProgramsForSelect(): array
    {
        $sql = "SELECT id, name, kennzahl FROM studiengang WHERE active = ? ORDER BY kennzahl";
        $result = $this->db->execute_query($sql, [1]);

        if (!($result instanceof mysqli_result)) {
            return []; // Return an empty array on failure.
        }

        $programOptions = [0 => vars('preselect_option')];
        $programs = $result->fetch_all(MYSQLI_ASSOC);

        foreach ($programs as $program) {
            $programOptions[$program['id']] = $program['name'] . ' (' . $program['kennzahl'] . ')';
        }

        return $programOptions;
    }

    /**
     * Finds the specific rules and configuration for a single thesis type by its unique ID.
     * This returns the configuration data as an associative array, or an error string if not found.
     *
     * @param array{db: array{edit: string}} $request The request data containing the ID.
     * @return array<string, mixed>|string
     */
    public function getThesisData(array $request): array|string
    {
        $thesisRulesId = $request['db']['edit'];

        // This long query is fine since it selects specific columns.
        $sql = "SELECT
                a.duration_unit, a.type, a.type_duration, a.type_deputat, a.location,
                a.mandatory_expose, a.zulassung, a.meldung, a.questionnaire, a.presentation_req,
                a.graded_presentation, a.ft_ranking, a.double_title, a.central_upload, a.sperrvermerk,
                a.two_examiners, a.initial_language, a.ansprechpartner, a.anschrift,
                a.ansprechpartner_mail, a.extension_mail, a.studiengang, a.abschlussid,
                a.sdg_question, m.ab_name, m.abschlussid
            FROM lehre__abschlussarbeiten_studiengang a
            JOIN abschluss_mgmt m ON a.abschlussid = m.abschlussid
            WHERE a.id = ? AND a.active = ? AND m.active = ?";

        $result = $this->db->execute_query($sql, [$thesisRulesId, 1, 1]);

        if (!($result instanceof mysqli_result)) {
            return 'error';
        }
        // fetch_assoc() returns the row as an array, or null if no row is found.
        $thesisRules = $result->fetch_assoc();

        if ($thesisRules === null || $thesisRules === false) {
            return 'error';
        }
        return $thesisRules;
    }

    /**
     * Inserts or updates a record in a secure way using mysqli and positional placeholders.
     *
     * @param array{
     *   db: array{
     *     studiengang: string,
     *     abschlussid: string,
     *     type: string,
     *     type_duration: string,
     *     duration_unit: string,
     *     type_deputat: string,
     *     location: string,
     *     mandatory_expose: string,
     *     zulassung: string,
     *     meldung: string,
     *     central_upload: string,
     *     questionnaire: string,
     *     presentation_req: string,
     *     graded_presentation: string,
     *     ft_ranking: string,
     *     double_title: string,
     *     sperrvermerk: string,
     *     initial_language: string,
     *     two_examiners: string,
     *     ansprechpartner: string,
     *     anschrift: string,
     *     extension_mail: string,
     *     ansprechpartner_mail: string,
     *     sdg_question: string,
     *     id?: int
     *   }
     * } $request
     * @param string $inserttype
     * @param string $where_statement
     * @return void
     */
    public function queryEdit(array $request, string $inserttype, string $where_statement): void
    {
        // Formating the 'anschrift' field by converting newline characters (\n) into HTML line breaks (<br />).
        $request['db']['anschrift'] = nl2br((string) $request['db']['anschrift']);

        // Defining a list of all database column names that will be part of the query.
        $fields = [
            'studiengang', 'abschlussid', 'type', 'type_duration', 'duration_unit',
            'type_deputat', 'location', 'mandatory_expose', 'zulassung', 'meldung',
            'central_upload', 'questionnaire', 'presentation_req', 'graded_presentation',
            'ft_ranking', 'double_title', 'sperrvermerk', 'initial_language', 'two_examiners',
            'ansprechpartner', 'anschrift', 'extension_mail', 'ansprechpartner_mail', 'sdg_question'
        ];

        // Dynamically creating the 'SET' part of the SQL query, e.g., "studiengang = ?, abschlussid = ?, ...".
        $placeholders = implode(' = ?, ', $fields) . ' = ?';
        // Assembles the initial SQL query string, combining the action (INSERT/UPDATE), table name, and the generated placeholders.
        $sql = "$inserttype lehre__abschlussarbeiten_studiengang SET $placeholders";
        // Initializing an empty array to hold the values that will be bound to the '?' placeholders.
        $params = [];

        // Looping through each field name defined in the $fields array.
        foreach ($fields as $field) {
            $params[] = $request['db'][$field]; // Adding the corresponding value from the input request to the $params array.
        }

        // Checking if the operation is an UPDATE and if an ID is provided in the request.
        if ($inserttype === 'UPDATE' && isset($request['db']['id'])) {
            $sql .= " $where_statement"; // Appending the WHERE clause (e.g., " WHERE id = ?") to the SQL string.
            $params[] = (int)$request['db']['id']; // Adds the integer value of the ID to the end of the parameters array.
        }
        // Sending the complete SQL structure to the database server to be prepared for execution.
        $stmt = $this->db->prepare($sql);

        // Checks if the database failed to prepare the statement (e.g., due to a syntax error).
        if (!$stmt) {
            throw new RuntimeException("Failed to prepare statement: " . $this->db->error);
        }

        // Creates a string of type-hints for mysqli
        // First, create a string of 's' characters, one for each field in the $fields array.
        // Then, if it's an UPDATE, add an 'i' at the end for the integer 'id' in the WHERE clause.
        $types = str_repeat('s', count($fields)) . ($inserttype === 'UPDATE' ? 'i' : '');
        // The bind_param() function securely links the values from the $params array to the '?' placeholders.
        // The first argument is the string of data types (e.g., 'ssssi').
        // The '...' (splat operator) unpacks the $params array, passing each value as a separate argument
        $stmt->bind_param($types, ...$params);

        // Executes the prepared query on the database.
        if (!$stmt->execute()) {
            throw new RuntimeException("Statement execution failed: " . $stmt->error);
        }

        // Closes the prepared statement to free up resources on the database server.
        $stmt->close();
    }

    /**
     * Performs operations related to deactivating a thesis configuration.
     * This function has dual behavior based on the $query_number parameter.
     * Case 1: Fetches record details for a deletion confirmation screen.
     * Case 2: Performs the "soft delete" by setting the record's 'active' flag to 0.
     *
     * @param array{db: array{del: string}} $request
     * @param int $query_number
     * @return array<string, mixed>|string|bool|int
     */
    public function queryDelete(array $request, int $query_number): mysqli_result|int|bool|array|string|null
    {
        $idToDelete = $request['db']['del'];
        // This block handles fetching the data for confirmation.
        if ($query_number == 1) {
            $sql = "SELECT s.name as studiengang, s.kennzahl, s.short, a.*
                FROM lehre__abschlussarbeiten_studiengang a
                JOIN studiengang s ON a.studiengang = s.id
                WHERE a.active = ? AND a.id = ?";

            $result = $this->db->execute_query($sql, [1, $idToDelete]);

            if (!($result instanceof mysqli_result)) {
                return 'error';
            }

            $data = $result->fetch_assoc();

            return $data ?? 'error';
        }
        // This block handles the "soft delete" (deactivation).
        if ($query_number == 2) {
            $sql = "UPDATE lehre__abschlussarbeiten_studiengang SET active = 0 WHERE id = ?";
            return $this->db->execute_query($sql, [$idToDelete]);
        }
        return 0;
    }

    /**
     *  Fetches an overview of all active thesis configurations, joined with their degree program.
     *  The results are sorted for display.
     *
     * @return array<int, array<string, mixed>>
     */
    public function queryOverview(): array
    {
        $sql = "SELECT 
                a.id, s.short, s.kennzahl, a.abschlussid, 
                a.type, a.type_duration, a.duration_unit, 
                a.ansprechpartner, a.ansprechpartner_mail 
            FROM 
                lehre__abschlussarbeiten_studiengang a
            JOIN 
                studiengang s ON a.studiengang = s.id 
            WHERE 
                a.active = ? 
            ORDER BY 
                s.kennzahl, a.abschlussid, a.type";

        $result = $this->db->execute_query($sql, [1]);

        if (!($result instanceof mysqli_result)) {
            return [];
        }

        return $result->fetch_all(MYSQLI_ASSOC);
    }
}
