<?php

namespace koinon\lehrevalution\models;

use mysqli;
use mysqli_result;
use DateTime;
use mysqli_stmt;

class LehrevalutionMgmtModel
{
    public function __construct(private readonly mysqli $db)
    {
    }
    /** * @return false|mysqli_result */
    public function getActiveDepartments(): false|mysqli_result
    {

        $query = "SELECT id, title, tumonline FROM department WHERE active = ? AND internal";
        $result =  $this->db->execute_query($query, [1]);
        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;




    }

    public function getActiveChairs(): false|mysqli_result
    {
        // Query to select active chairs
        $query = "SELECT id, department, lrz,name, tumonline_orgid as orgid FROM lehrstuhl WHERE active";
        $result = $this->db->execute_query($query);

        // Execute the query
        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;
    }

    public function getImportableEvaluationRounds(): false|mysqli_result
    {
        // Query to select active evaluation rounds
        $result =  $this->db->query("SELECT * FROM evaluation__round
        WHERE active
        AND DATE(FROM_UNIXTIME(IFNULL(timestarting, 0) + 604800))
        AND DATE(FROM_UNIXTIME(timelimit)) > CURDATE()");

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result;

    }

    /**
     * @param int $limit
     * @param bool $all
     * @return false|mysqli_result
     */
    public function getActiveEvaluationRounds($limit = 6, $all = false): false|mysqli_result
    {
        // Query to select active evaluation rounds
        $query = "SELECT * FROM evaluation__round WHERE active ";
        if (!$all) {
            $query .= " AND DATE(FROM_UNIXTIME(IFNULL(timestarting, 0))) <= CURDATE() AND DATE(FROM_UNIXTIME(timelimit)) > CURDATE() ";
        }

        $query .= "ORDER BY timelimit DESC LIMIT ? ";
        // Prepare the statement to avoid SQL injection


        $stmt = $this->db->prepare($query);
        if (!$stmt instanceof mysqli_stmt) {
            error_log("Failed to prepare statement: " . $this->db->error);
            return false;
        }
        // Bind the limit parameter to the query
        $stmt->bind_param("i", $limit);

        $stmt->execute();

        // Fetch the results
        $result = $stmt->get_result();

        $stmt->close();

        return $result;
    }
    /**
     * @return array<int, array{tumonline_orgid: string}>
     */
    public function getTumonlineOrgIds(string $department = 'all'): array
    {
        // Build the base query
        $chairSql = "SELECT tumonline_orgid FROM lehrstuhl";

        // Add WHERE clause if department is specified and is not 'all'
        if ($department !== 'all') {
            $chairSql .= " WHERE department = '" . $this->db->real_escape_string($department) . "'";
        }

        // Execute the query
        $result = $this->db->execute_query($chairSql);
        if (!$result instanceof mysqli_result) {

            return [];
        }
        // Fetch rows as an associative array
        $allData = $result->fetch_all(MYSQLI_ASSOC);

        // Filter out rows where 'tumonline_orgid' is null
        return array_filter($allData, fn ($item) => !is_null($item['tumonline_orgid']));
    }

    /**
     * @param string $semesterType
     * @param string $orgNumbersFinal
     * @param string $round_id
     * @return mixed[]
     */
    public function getCourseData(string $semesterType, string $orgNumbersFinal, string $round_id): array
    {
        $orgs = explode(',', $orgNumbersFinal);

        $query = // language=SQL
            "SELECT
        lehrstuhl.name as lehrstuhl_name,
        CONCAT(evaluation__round.id, '_', course_data.uniq, '_', evaluation__toeva.evasys) as internal_unique,
        course_data.course_uid as tumonlinelv,
        course_data.title as veranstaltung,
        evaluation__toeva.evasys as type,
        evaluation__toeva.tumonline as type_to,
        lehrstuhl.id as lehrstuhl_id,
        course_data.standard_group as standard_group,
        evaluation__round.timeframe_start as evaluation_time
        FROM (
            SELECT
                source__course_group.course_uid as course_uid,
                CONCAT(source__course_group.course_uid, '_', source__course_group.uid) as uniq,
                CONCAT(source__course_lehrveranstaltungen.title_de, ' - ', source__course_group.name_de) as title,
                source__course_lehrveranstaltungen.organisation_uid as organisation_uid,
                source__course_lehrveranstaltungen.semester_key as semester_key,
                source__course_lehrveranstaltungen.course_type_key as course_type_key,
                source__course_group.standard_group as standard_group
            FROM source__course_group
            JOIN source__course_lehrveranstaltungen
            ON source__course_lehrveranstaltungen.course_uid=source__course_group.course_uid
            UNION
            SELECT
                source__course_lehrveranstaltungen.course_uid as course_uid,
                source__course_lehrveranstaltungen.course_uid as uniq,
                source__course_lehrveranstaltungen.title_de as title,
                source__course_lehrveranstaltungen.organisation_uid as organisation_uid,
                source__course_lehrveranstaltungen.semester_key as semester_key,
                source__course_lehrveranstaltungen.course_type_key as course_type_key,
                1 as standard_group
            FROM source__course_lehrveranstaltungen
            WHERE NOT EXISTS (SELECT 1 FROM source__course_group WHERE source__course_group.course_uid = source__course_lehrveranstaltungen.course_uid)
        ) as course_data
        JOIN lehrstuhl
            ON lehrstuhl.tumonline_orgid=course_data.organisation_uid
        JOIN department
            ON department.id=lehrstuhl.department
        JOIN semester
            ON UPPER(CONCAT('20', semester.tumonline_short) COLLATE utf8mb4_unicode_ci)=course_data.semester_key
        JOIN evaluation__toeva
            ON (evaluation__toeva.tumonline COLLATE utf8mb4_unicode_ci)=course_data.course_type_key
        LEFT JOIN evaluation__round
            ON evaluation__round.semesterid=semester.semesterid
        LEFT JOIN evaluation__veranstaltung
            ON evaluation__veranstaltung.round_id=evaluation__round.id
                AND evaluation__veranstaltung.tumonlinelv=course_data.course_uid
                AND evaluation__veranstaltung.active
        WHERE
                semester.semesterid = ?
            AND evaluation__round.active
            AND evaluation__round.id = ?
            AND evaluation__veranstaltung.id IS NULL
            AND course_data.organisation_uid IN (" . query_parameters($orgs) . ")
        ";
        $course_results = $this->db->execute_query($query, [$semesterType, $round_id, ...$orgs]);

        // mapping course id to the key of the standard group's course (to use if group_uid is null)
        $standard_group = [];
        // mapping course id and group id to the course
        $course_group = [];
        $courses = [];
        $course_uids = [];
        if ($course_results instanceof mysqli_result) {
            while ($row = $course_results->fetch_assoc()) {
                $row['persons'] = [];
                $courses[] = $row;
                /** @var string $internalUnique */
                $internalUnique = is_string($row['internal_unique']) ? $row['internal_unique'] : '';
                $parts = explode('_', $internalUnique);

                if (!array_search($row['tumonlinelv'], $course_uids)) {
                    $course_uids[] = $row['tumonlinelv'];
                }

                if ($row['standard_group']) {
                    /** @var array{tumonlinelv: string} $row */
                    $standard_group[$row['tumonlinelv']] = count($courses) - 1;
                }
                if (count($parts) == 4) {
                    $course_group[$parts[1]][$parts[2]] = count($courses) - 1;
                } else {
                    $course_group[$parts[1]][null] = count($courses) - 1;
                }
            }
        }

        /** @var list<string> $course_uids */
        $person_query = // language SQL
            "   SELECT 
            *
            FROM source__course_lectureship_data
            JOIN source__persons
            ON source__course_lectureship_data.person_uid=(source__persons.personID COLLATE utf8mb4_unicode_ci)
            WHERE 
            (source__course_lectureship_data.group_uid IS NULL OR
            EXISTS (SELECT 1 FROM source__course_group WHERE source__course_lectureship_data.group_uid=source__course_group.uid))
            AND source__course_lectureship_data.course_uid IN (" . query_parameters($course_uids) . ")";
        $person_result = $this->db->execute_query($person_query, [...$course_uids]);
        if ($person_result instanceof mysqli_result) {
            while ($row = $person_result->fetch_assoc()) {
                if ($row['group_uid']) {
                    $courses[$course_group[$row['course_uid']][$row['group_uid']]]['persons'][] = $row;
                } elseif (isset($standard_group[$row['course_uid']])) {
                    $courses[$standard_group[$row['course_uid']]]['persons'][] = $row;
                } else {
                    foreach ($course_group[$row['course_uid']] as $group) {
                        $courses[$group]['persons'][] = $row;
                    }
                }
            }
        }
        $result = [];
        foreach ($courses as $course) {
            for ($i = 0; $i < 5; $i++) {
                $person = $course['persons'][$i] ?? [];
                $course['dozent' . ($i + 1) . '_personid'] = $person['personID'] ?? null;
                $course['dozent' . ($i + 1) . '_titel'] = $person['title'] ?? null;
                $course['dozent' . ($i + 1) . '_vorname'] = $person['name_given'] ?? null;
                $course['dozent' . ($i + 1) . '_name'] = $person['name_family'] ?? null;
                $course['dozent' . ($i + 1) . '_tumid'] = $person['tumID'] ?? null;
            }
            $result[] = $course;
        }
        return $result;
    }

    public function getMaxOfficialId(string $round): ?int
    {
        // Build the query, escaping the round value to prevent SQL injection
        $sql = "
            SELECT MAX(official_id) AS max
            FROM evaluation__veranstaltung
            WHERE round_id = ?
        ";

        $result = $this->db->execute_query($sql, [$round]);
        if ($result instanceof \mysqli_result) {
            $row = $result->fetch_assoc();
            $result->free();

            // If the query found a row and 'max' is not null, cast to int
            if ($row && $row['max'] !== null) {
                return (int)$row['max'];
            }
        }

        // Return null if no record was found or if something went wrong
        return null;
    }

    /**
     * @param mixed[] $request
     * @param mixed[] $round
     * @param mixed[][] $courselist
     * @param mixed[] $userdata
     * @param int $official_id
     * @return int
     */
    public function insertVeranstaltungen(array $request, array $round, array $courselist, array $userdata, int $official_id): int
    {
        if (empty($request['db']['import_lv'])) {
            return 0;
        }
        // Prepare the statement (IGNORE duplicates if they already exist)
        $stmt = $this->db->prepare("
            INSERT IGNORE INTO evaluation__veranstaltung(
                internal_unique,
                round_id,
                official_id,
                tumonlinelv,
                imported,
                veranstaltung,
                type,
                type_to,
                lehrstuhl_id,
                dozent_to,
                dozent_titel,
                dozent_vorname,
                dozent_name,
                dozent_mail,
                dozent2_titel,
                dozent2_vorname,
                dozent2_name,
                dozent2_mail,
                dozent2_tumid,
                dozent3_titel,
                dozent3_vorname,
                dozent3_name,
                dozent3_mail,
                dozent3_tumid,
                dozent4_titel,
                dozent4_vorname,
                dozent4_name,
                dozent4_mail,
                dozent4_tumid,
                dozent5_titel,
                dozent5_vorname,
                dozent5_name,
                dozent5_mail,
                dozent5_tumid,
                evaluation_time,
                edit,
                TIMESTAMP
            ) VALUES (
                ?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?
            );");

        if (!$stmt) {
            // Handle prepare error
            echo "Prepare failed: (" . $this->db->errno . ") " . $this->db->error;
            return 0;
        }

        // Set default values for bind_param
        $internal_unique = '';
        $roundid = $request['db']['round'];
        $officialid = $official_id;
        $tumonlinelv = '';
        $imported = 1;
        $veranstaltung = '';
        $typestmt = 0;
        $typeto = '';
        $lehrstuhlid = 0;
        $dozent_to = '';
        // Up to 5 possible dozent placeholders
        $dozenttitel1 = $dozentvorname1 = $dozentnachname1 = $dozentmail1 = '';
        $dozenttitel2 = $dozentvorname2 = $dozentnachname2 = $dozentmail2 = $dozenttumid2 = '';
        $dozenttitel3 = $dozentvorname3 = $dozentnachname3 = $dozentmail3 = $dozenttumid3 = '';
        $dozenttitel4 = $dozentvorname4 = $dozentnachname4 = $dozentmail4 = $dozenttumid4 = '';
        $dozenttitel5 = $dozentvorname5 = $dozentnachname5 = $dozentmail5 = $dozenttumid5 = '';
        $eval_time = $round[$roundid]['eval_start'] ?? 0;
        $edit = $userdata['id'];
        $timestamp = time();

        // Bind parameters: match the placeholders (?) in the INSERT statement.
        // The string "siisisisissssssssssssssssssssssssssii" must match the data types
        // for each field (s = string, i = integer). Adjust as needed.
        $bindSuccess = $stmt->bind_param(
            "siisisisissssssssssssssssssssssssssii",
            $internal_unique,
            $roundid,
            $officialid,
            $tumonlinelv,
            $imported,
            $veranstaltung,
            $typestmt,
            $typeto,
            $lehrstuhlid,
            $dozent_to,
            $dozenttitel1,
            $dozentvorname1,
            $dozentnachname1,
            $dozentmail1,
            $dozenttitel2,
            $dozentvorname2,
            $dozentnachname2,
            $dozentmail2,
            $dozenttumid2,
            $dozenttitel3,
            $dozentvorname3,
            $dozentnachname3,
            $dozentmail3,
            $dozenttumid3,
            $dozenttitel4,
            $dozentvorname4,
            $dozentnachname4,
            $dozentmail4,
            $dozenttumid4,
            $dozenttitel5,
            $dozentvorname5,
            $dozentnachname5,
            $dozentmail5,
            $dozenttumid5,
            $eval_time,
            $edit,
            $timestamp
        );

        if (!$bindSuccess) {
            echo "Binding parameters failed: (" . $stmt->errno . ") " . $stmt->error;
            $stmt->close();
            return 0;
        }

        // Loop through each LV (course) we want to import
        foreach ($request['db']['import_lv'] as $key) {
            // Increment official ID for each new record
            $officialid++;

            // Fill in current course data from $courselist
            $course = $courselist[$key];


            $internal_unique = $course['internal_unique'];
            $tumonlinelv = $course['tumonlinelv'];
            $veranstaltung = $course['veranstaltung'];
            $typestmt = $courselist[$key]['type'];
            $typeto = $courselist[$key]['type_to'];
            $lehrstuhlid = $courselist[$key]['lehrstuhl_id'];

            $dozent_to = $courselist[$key]['dozent1_personid'];

            // We can have up to 5 dozenten
            for ($i = 1; $i <= 5; $i++) {
                ${"dozenttitel{$i}"} = $courselist[$key]["dozent{$i}_titel"] ?? '';
                ${"dozentnachname{$i}"} = $courselist[$key]["dozent{$i}_name"] ?? '';
                ${"dozentvorname{$i}"} = $courselist[$key]["dozent{$i}_vorname"] ?? '';
                ${"dozentmail{$i}"} = $courselist[$key]["dozzent{$i}_mail"] ?? '';
                if ($i > 1) {
                    ${"dozenttumid{$i}"} = $courselist[$key]["dozent{$i}_titel"] ?? '';
                }
            }
            // Execute the statement
            if (!$stmt->execute()) {
                echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;

                $stmt->close();
                return 0;
            }
        }

        // Close the statement
        $stmt->close();
        return $officialid;
    }

    /**
     * @return string[]
     */
    public function getOrgNummers(): array
    {
        $chairSql = "SELECT tumonline_orgid FROM lehrstuhl";


        // Execute the query
        $result = $this->db->execute_query($chairSql);

        // Fetch rows as an associative array
        if ($result instanceof mysqli_result) {
            $rows = $result->fetch_all(MYSQLI_ASSOC);
        } else {
            $rows = []; // or handle the error appropriately
        }
        // Filter out any rows that have a null tumonline_orgid
        $filtered = array_filter($rows, fn ($item) => $item['tumonline_orgid'] !== null);

        // Extract just the 'tumonline_orgid' values into a simple array
        return array_column($filtered, 'tumonline_orgid');
    }

    /**
     * @return list<float|int|string|null>
     */
    public function getRoundIdsBySemester(string $semesterId): array
    {
        // Build the query
        $sql = "
            SELECT id
            FROM lehrauftrag__round
            WHERE semester_id = ?
        ";

        // Execute and handle errors as needed
        $result = $this->db->execute_query($sql, [$semesterId]);
        if (!$result) {
            // Optional: Log or throw an exception
            return [];
        }

        // Collect all IDs in an array
        $lehrauftrag_round_ids = [];
        if ($result instanceof \mysqli_result) {
            while ($row = $result->fetch_assoc()) {
                $lehrauftrag_round_ids[] = $row['id'];
            }


            // Free the result and return
            $result->free();
        }
        return $lehrauftrag_round_ids;
    }

    /**
     * @return array<int,string>
     */
    public function getTumonlineLVNotInVeranstaltung(
        string $lehrauftragRoundIdsList,
        string $excludeRoundId
    ): array {
        // Prepare an array to store all tumonlinelv results
        $dbTumonlinelvArray = [];
        // 1) Query lehrauftrag__dozenten joined with evaluation__veranstaltung
        //    using a LEFT JOIN, ensuring we exclude rows where ev.round_id
        //    is either NULL or not equal to $excludeRoundId.
        $sqlDozenten = "
            SELECT ld.tumonlinelv
            FROM lehrauftrag__dozenten ld
            LEFT JOIN evaluation__veranstaltung ev
                ON ld.tumonlinelv = ev.tumonlinelv
            WHERE ld.round_id IN ($lehrauftragRoundIdsList)
                AND (ev.round_id IS NULL OR ev.round_id != ?)
        ";


        if ($result = $this->db->execute_query($sqlDozenten, [$excludeRoundId])) {
            if ($result instanceof mysqli_result) {
                while ($row = $result->fetch_assoc()) {
                    $dbTumonlinelvArray[] = (string) $row['tumonlinelv'];
                }
                $result->free();
            }
        }

        // 2) Query lehrauftrag__dozenten + lehrauftrag__verlaengerung joined with evaluation__veranstaltung
        //    We still exclude rows with ev.round_id == $excludeRoundId.
        $sqlVerlaengerung = "
            SELECT ld.tumonlinelv
            FROM lehrauftrag__dozenten ld
            JOIN lehrauftrag__verlaengerung lv
                ON ld.id = lv.dozent_id
            LEFT JOIN evaluation__veranstaltung ev
                ON ld.tumonlinelv = ev.tumonlinelv
            WHERE lv.round_id IN ($lehrauftragRoundIdsList)
                AND (ev.round_id IS NULL OR ev.round_id != ?)
        ";

        if ($result = $this->db->execute_query($sqlVerlaengerung, [$excludeRoundId])) {
            if ($result instanceof mysqli_result) {
                while ($row = $result->fetch_assoc()) {
                    $dbTumonlinelvArray[] = (string)$row['tumonlinelv'];
                }
                $result->free();
            }
        }
        // Return the combined array of tumonlinelv values
        // (They may include duplicates if the same tumonlinelv appears in both queries.)
        return $dbTumonlinelvArray;
    }

    /**
     * @param int $roundId
     * @param string $department
     * @return false|mysqli_result
     */
    public function getVeranstaltungData(int $roundId, string $department = 'all'): false|mysqli_result
    {

        // Build the SQL query
        $sql = "
            SELECT v.*, l.shortname AS chair
            FROM evaluation__veranstaltung v
            JOIN lehrstuhl l ON v.lehrstuhl_id = l.id
            WHERE v.round_id = ?
              AND v.active
              AND l.active
        ";

        // Prepare parameters
        $params = [$roundId];

        // Add department filter if needed
        if ($department !== 'all') {
            $sql .= " AND l.department = ?";
            $params[] = $department;
        }

        // Execute the query
        $result = $this->db->execute_query($sql, $params);
        return $result instanceof \mysqli_result ? $result : false;


    }

    /**
     * @param int $roundId
     * @param string $department
     * @return false|mysqli_result
     */
    public function getVeranstaltungDataCourseUid(int $roundId, string $department = 'all'): false|mysqli_result
    {
        // Base SQL
        $sql = "
        SELECT ev.tumonlinelv, sc.course_uid
        FROM evaluation__veranstaltung ev
        JOIN evaluation__round er ON ev.round_id = er.id
        JOIN lehrstuhl l ON ev.lehrstuhl_id = l.id
        LEFT JOIN source__course_lehrveranstaltungen sc 
          ON ev.tumonlinelv COLLATE utf8mb4_unicode_ci = sc.course_code
        WHERE ev.round_id = ?
          AND ev.active = 1
    ";

        $params = [$roundId];

        // Conditionally add department
        if ($department !== 'all') {
            $sql .= " AND l.department = ?";
            $params[] = $department;
        }

        // Execute the query
        $result = $this->db->execute_query($sql, $params);
        return $result instanceof \mysqli_result ? $result : false;
    }


    /**
     * @param string $semesterType
     * @param string $round_id
     * @return mixed[][]
     */
    public function getCourseDataTeachingAssignment(string $semesterType, string $round_id): array
    {
        $query = // language=SQL
            "SELECT
        lehrstuhl.name as lehrstuhl_name,
        CONCAT(evaluation__round.id, '_', course_data.uniq, '_', evaluation__toeva.evasys) as internal_unique,
        course_data.course_uid as tumonlinelv,
        course_data.title as veranstaltung,
        evaluation__toeva.evasys as type,
        evaluation__toeva.tumonline as type_to,
        lehrstuhl.id as lehrstuhl_id,
        course_data.standard_group as standard_group,
        evaluation__round.timeframe_start as evaluation_time
        FROM (
            SELECT
                source__course_group.course_uid as course_uid,
                CONCAT(source__course_group.course_uid, '_', source__course_group.uid) as uniq,
                CONCAT(source__course_lehrveranstaltungen.title_de, ' - ', source__course_group.name_de) as title,
                source__course_lehrveranstaltungen.organisation_uid as organisation_uid,
                source__course_lehrveranstaltungen.semester_key as semester_key,
                source__course_lehrveranstaltungen.course_type_key as course_type_key,
                source__course_group.standard_group as standard_group
            FROM source__course_group
            JOIN source__course_lehrveranstaltungen
            ON source__course_lehrveranstaltungen.course_uid=source__course_group.course_uid
            UNION
            SELECT
                source__course_lehrveranstaltungen.course_uid as course_uid,
                source__course_lehrveranstaltungen.course_uid as uniq,
                source__course_lehrveranstaltungen.title_de as title,
                source__course_lehrveranstaltungen.organisation_uid as organisation_uid,
                source__course_lehrveranstaltungen.semester_key as semester_key,
                source__course_lehrveranstaltungen.course_type_key as course_type_key,
                1 as standard_group
            FROM source__course_lehrveranstaltungen
            WHERE NOT EXISTS (SELECT 1 FROM source__course_group WHERE source__course_group.course_uid = source__course_lehrveranstaltungen.course_uid)
        ) as course_data
        JOIN lehrstuhl
            ON lehrstuhl.tumonline_orgid=course_data.organisation_uid
        JOIN department
            ON department.id=lehrstuhl.department
        JOIN semester
            ON UPPER(CONCAT('20', semester.tumonline_short) COLLATE utf8mb4_unicode_ci)=course_data.semester_key
        JOIN evaluation__toeva
            ON (evaluation__toeva.tumonline COLLATE utf8mb4_unicode_ci)=course_data.course_type_key
        LEFT JOIN evaluation__round
            ON evaluation__round.semesterid=semester.semesterid
        LEFT JOIN evaluation__veranstaltung
            ON evaluation__veranstaltung.round_id=evaluation__round.id
                AND evaluation__veranstaltung.tumonlinelv=course_data.course_uid
                AND evaluation__veranstaltung.active
        JOIN lehrauftrag__round lr 
            ON lr.semester_id = semester.semesterid  
        JOIN lehrauftrag__dozenten ld
            ON ld.tumonlinelv = course_data.course_uid
            AND ld.round_id = lr.id 
        WHERE
                semester.semesterid = ?
            AND evaluation__round.active
            AND evaluation__round.id = ?
            AND evaluation__veranstaltung.id IS NULL
            AND lr.active
            AND ld.active
        ";
        $course_results = $this->db->execute_query($query, [$semesterType, $round_id]);

        // mapping course id to the key of the standard group's course (to use if group_uid is null)
        $standard_group = [];
        // mapping course id and group id to the course
        $course_group = [];
        $courses = [];
        $course_uids = [];
        if ($course_results instanceof \mysqli_result) {
            while ($row = $course_results->fetch_assoc()) {
                $row['persons'] = [];
                $courses[] = $row;
                /** @var string $internalUnique */
                $internalUnique = is_string($row['internal_unique']) ? $row['internal_unique'] : '';
                $parts = explode('_', $internalUnique);

                if (!array_search($row['tumonlinelv'], $course_uids)) {
                    $course_uids[] = $row['tumonlinelv'];
                }
                if ($row['standard_group']) {
                    /** @var array{tumonlinelv: string} $row */
                    $standard_group[$row['tumonlinelv']] = count($courses) - 1;
                }
                if (count($parts) == 4) {
                    $course_group[$parts[1]][$parts[2]] = count($courses) - 1;
                } else {
                    $course_group[$parts[1]][null] = count($courses) - 1;
                }
            }
        }

        if (count($course_uids) == 0) {
            return [];
        }
        /** @var array<string> $course_uids */
        $person_query = // language SQL
            "   SELECT 
            *
            FROM source__course_lectureship_data
            JOIN source__persons
            ON source__course_lectureship_data.person_uid=(source__persons.personID COLLATE utf8mb4_unicode_ci)
            WHERE 
            (source__course_lectureship_data.group_uid IS NULL OR
            EXISTS (SELECT 1 FROM source__course_group WHERE source__course_lectureship_data.group_uid=source__course_group.uid))
            AND source__course_lectureship_data.course_uid IN (" . query_parameters($course_uids) . ")";
        $person_result = $this->db->execute_query($person_query, [...$course_uids]);
        if ($person_result instanceof \mysqli_result) {
            while ($row = $person_result->fetch_assoc()) {
                if ($row['group_uid']) {
                    $courses[$course_group[$row['course_uid']][$row['group_uid']]]['persons'][] = $row;
                } elseif (isset($standard_group[$row['course_uid']])) {
                    $courses[$standard_group[$row['course_uid']]]['persons'][] = $row;
                } else {
                    foreach ($course_group[$row['course_uid']] as $group) {
                        $courses[$group]['persons'][] = $row;
                    }
                }
            }
        }

        $result = [];
        foreach ($courses as $course) {
            for ($i = 0; $i < 5; $i++) {
                $person = $course['persons'][$i] ?? [];
                $course['dozent' . ($i + 1) . '_personid'] = $person['personID'] ?? null;
                $course['dozent' . ($i + 1) . '_titel'] = $person['title'] ?? null;
                $course['dozent' . ($i + 1) . '_vorname'] = $person['name_given'] ?? null;
                $course['dozent' . ($i + 1) . '_name'] = $person['name_family'] ?? null;
                $course['dozent' . ($i + 1) . '_tumid'] = $person['tumID'] ?? null;
            }
            $result[] = $course;
        }
        return $result;
    }
}
