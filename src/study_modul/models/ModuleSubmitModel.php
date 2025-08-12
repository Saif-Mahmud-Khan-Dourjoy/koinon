<?php

readonly class ModuleSubmitModel
{
    /**
     * @param mysqli $db
     * @param array<string, mixed> $userdata
    */
    public function __construct(private mysqli $db, private array $userdata)
    {

    }

    public function getNextModuleId(): int
    {
        $gen_id_query = $this->db->execute_query("SELECT MAX(id) as max FROM modules__module", []);

        if (!$gen_id_query instanceof \mysqli_result) {
            return 1;
        }

        $row = $gen_id_query->fetch_assoc();
        $max = isset($row['max']) ? (int)$row['max'] : 0;

        return $max + 1;
    }

    /**
     * @param int|string $orgId
     * @return array{
     *   name: string,
     *   department_title: string,
     *   incharge_firstname: string,
     *   incharge_lastname: string
     * }
    */
    public function getChairInfo(int|string $orgId): array
    {
        $query_chair_req = $this->db->execute_query("SELECT l.name, d.title, u.firstname, u.lastname 
            FROM `lehrstuhl` AS l 
            LEFT JOIN `department` AS d ON l.department = d.id 
            LEFT JOIN `user` AS u ON l.leitung_id = u.id
            WHERE l.`id` = ?", [$orgId]);

        $result = [
            'name' => '',
            'department_title' => '',
            'incharge_firstname' => '',
            'incharge_lastname' => ''
        ];

        if ($query_chair_req instanceof \mysqli_result && $query_chair_req->num_rows === 1) {
            $query_chair = $query_chair_req->fetch_assoc();
            if ($query_chair !== null) {
                $result['name'] = (string)($query_chair['name'] ?? '');
                $result['department_title'] = (string)($query_chair['name'] ?? '');
                $result['incharge_firstname'] = (string)($query_chair['name'] ?? '');
                $result['incharge_lastname'] = (string)($query_chair['name'] ?? '');
            }
        }

        return $result;
    }

    public function courseID(int|string $id): bool|mysqli_result
    {
        return $this->db->execute_query("SELECT * FROM modules__module WHERE `id` = ?", [$id]);
    }

    /**
    * @param array<int, string> $course_ids_a
    * @param int $x
    * @return bool|mysqli_result
    */
    public function getCourse(array $course_ids_a, int $x): mysqli_result|bool
    {
        return $this->db->execute_query("SELECT * FROM modules__courses WHERE `id` = ?", [$course_ids_a[$x]]);
    }

    /**
    * @param int $studiengang_entry_id
    * @return array{aol_questions: string}|false
    */
    public function getQuestionID(int $studiengang_entry_id): array|bool
    {
        $result =  $this->db->execute_query("
            SELECT s.aol_questions
            FROM modules__studiengang s
            INNER JOIN modules__studiengang_entries e ON s.id = e.lms
            WHERE e.id = ?", [$studiengang_entry_id]);

        if (!$result instanceof \mysqli_result) {
            return false;
        }

        $row = $result->fetch_assoc();
        if (!is_array($row) || !isset($row['aol_questions'])) {
            return false;
        }

        return ['aol_questions' => (string) $row['aol_questions']];
    }

    /**
    * @param int|string $id
    * @return bool|mysqli_result
    */
    public function updateQueFilled(int|string $id): mysqli_result|bool
    {
        return $this->db->execute_query("UPDATE `modules__module` SET ".
            "`questionnaire_filled` = '"."0"."'"."Where `id` = ?", [$id]);
    }

    /**
    * @param string $q_ids_imploded
    * @return bool|mysqli_result
    */ #TODO
    public function getQuestion(string $q_ids_imploded): mysqli_result|bool
    {

        $qIdArray = array_map('trim', explode(',', $q_ids_imploded));
        $placeholders = implode(',', array_fill(0, count($qIdArray), '?'));

        $sql = "
            SELECT t.id, t.question
            FROM modules__questionnaire_questions t
            WHERE t.active
            AND t.id IN ($placeholders)
            ORDER BY t.id
        ";

        return $this->db->execute_query($sql, $qIdArray);
    }

    /**
    * @param int|string $id
    * @return bool|mysqli_result
    */
    public function updateQuestion(int|string $id): mysqli_result|bool
    {
        return $this->db->execute_query("UPDATE `modules__module` SET ".
             "`questionnaire_filled` = '"."1"."'"."Where `id` = ?", [$id]);
    }

    /**
    * @param int|string $module_id
    * @return false|mysqli_result
    */
    public function getAnswer(int|string $module_id): false|mysqli_result
    {
        $result = $this->db->execute_query("SELECT * FROM `modules__questionnaire_answers` WHERE module_id=?", [$module_id]);
        return $result instanceof \mysqli_result ? $result : false;
    }

    /**
    * @param int|string $id
    * @return false|mysqli_result
    */
    public function delAnswer(int|string $id): false|mysqli_result
    {
        $result =   $this->db->execute_query("DELETE FROM modules__questionnaire_answers WHERE module_id=?", [$id]);
        return $result instanceof \mysqli_result ? $result : false;
    }

    /**
    * @param string $insertstring
    */
    public function insertAnswer(string $insertstring): void
    {
        $this->db->execute_query("INSERT INTO modules__questionnaire_answers (module_id, question_id, answer, yesno) VALUES " . $insertstring);

    }

    public function updateFirstQuestion(string|int $id): void
    {
        $this->db->execute_query("UPDATE modules__module SET questionnaire_filled=1, page = 'general_edit' WHERE id=?", [$id]);

    }
    /**
    * @param string $q_ids_imploded
    * @return false|mysqli_result
    */
    public function activeQuestions(string $q_ids_imploded): false|mysqli_result
    {
        $qIdArray = array_map('trim', explode(',', $q_ids_imploded));
        $placeholders = implode(',', array_fill(0, count($qIdArray), '?'));

        $sql = "
            SELECT t.id, t.question
            FROM modules__questionnaire_questions t
            WHERE t.active
            AND t.id IN ($placeholders)
            ORDER BY t.id
        ";
        $result = $this->db->execute_query($sql, $qIdArray);

        return $result instanceof \mysqli_result ? $result : false;
    }

    /**
    * @param array<string, string> $course_contents
    * @param array<int, string> $course_fields
    * @param int $x
    * @param array<int, int> $course_id
    * @return bool|mysqli_result
    */
    public function courseDetail(array $course_contents, array $course_fields, int $x, array $course_id): mysqli_result|bool
    {
        $course_query = "UPDATE modules__courses SET 
                lv_number = ?,
                course_name = ?,
                sws = ?,
                type = ?,
                cycle = ?
                WHERE id = ?";

        $params = [
            $course_contents[$course_fields[0].'_'.$x],
            $course_contents[$course_fields[1].'_'.$x],
            $course_contents[$course_fields[2].'_'.$x],
            $course_contents[$course_fields[3].'_'.$x],
            $course_contents[$course_fields[4].'_'.$x],
            $course_id[$x]
        ];

        return $this->db->execute_query($course_query, $params);
    }

    public function genrateID(): bool|mysqli_result
    {
        return $this->db->execute_query("SELECT MAX(id) as max FROM modules__courses", []);
    }

    /**
    * @param int $id_course
    * @param array<string, string> $course_contents
    * @param array<int, string> $course_fields
    * @param int $x
    * @return bool|mysqli_result
    */
    public function insertCourse(int $id_course, array $course_contents, array $course_fields, int $x): mysqli_result|bool
    {
        $lv_number   = $course_contents[$course_fields[0].'_'.$x];
        $course_name = $course_contents[$course_fields[1].'_'.$x];
        $sws         = $course_contents[$course_fields[2].'_'.$x];
        $type        = $course_contents[$course_fields[3].'_'.$x];
        $cycle       = $course_contents[$course_fields[4].'_'.$x];

        $course_query = "
            INSERT INTO modules__courses 
            (id, active, lv_number, course_name, sws, type, cycle)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ";

        $params = [
            $id_course,
            0,
            $lv_number,
            $course_name,
            $sws,
            $type,
            $cycle
        ];

        return $this->db->execute_query($course_query, $params);
    }

    /**
     * @param string $course_ids
     * @param int $course_count
     * @param string $page
     * @param int $id
     * @return bool|mysqli_result
     */
    public function updateCourse(string $course_ids, int $course_count, string $page, int $id): mysqli_result|bool
    {
        $editquery = "
            UPDATE modules__module SET 
                course_id = ?, 
                course_count = ?, 
                page = ?
            WHERE id = ?
        ";

        $params = [
            $course_ids,
            $course_count,
            $page,
            $id
        ];

        return $this->db->execute_query($editquery, $params);

    }
    /**
     * @param string $course_ids
     * @param int $course_count
     * @param int $id
     * @return bool|mysqli_result
     */
    public function editCourse(string $course_ids, int $course_count, int $id): mysqli_result|bool
    {
        $editquery = "
            UPDATE modules__module SET 
                course_id = ?, 
                course_count = ?
            WHERE id = ?
        ";

        $params = [
            $course_ids,
            $course_count,
            $id
        ];

        return $this->db->execute_query($editquery, $params);
    }

    /**
     * @param int $course_id_del
     * @return bool|mysqli_result
     */
    public function updateCourseID(int $course_id_del): mysqli_result|bool
    {
        $delquery_course = "UPDATE `modules__courses` SET ".
            "`active` = 0 WHERE `id` = ?";
        return $this->db->execute_query($delquery_course, [$course_id_del]);
    }


    /**
     * @return array<int, string>
     */
    public function getActiveRounds(): array
    {
        $time = time();
        $query = "SELECT * FROM modules__application_round 
              WHERE (timestarting IS NULL OR timestarting <= ?) 
              AND timelimit > ? AND active 
              ORDER BY timelimit ";

        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            return [];
        }
        $stmt->bind_param("ii", $time, $time);
        if (!$stmt->execute()) {
            $stmt->close();
            return [];
        }

        $result = $stmt->get_result();
        if (!$result instanceof \mysqli_result) {
            $stmt->close();
            return [];
        }

        $active_round_names = [];
        while ($prop_round_tmp = $result->fetch_assoc()) {
            if (!isset($prop_round_tmp['id'], $prop_round_tmp['sorted_name'])) {
                continue;
            }
            $id = (int) $prop_round_tmp['id'];
            $name = (string) $prop_round_tmp['sorted_name'];
            $active_round_names[$id] = $name;
        }

        $stmt->close();
        return $active_round_names;
    }


    /**
     * @param int|string $id
     * @return array<string, float|int|string|null>|null Returns an associative array of module data or null if not found
     */
    public function getModuleByID(int|string $id): ?array
    {
        $get_query_query = $this->db->execute_query("SELECT * FROM modules__module WHERE `id` = ?", [$id]);

        if (!$get_query_query instanceof \mysqli_result) {
            return null;
        }

        if ($get_query_query->num_rows !== 1) {
            return null;
        }

        $row = $get_query_query->fetch_assoc();
        return $row ?: null;
    }

    /**
    * @param array<string, mixed> $moduleData
    * @return bool|mysqli_result
    */
    public function createNewModule(array $moduleData): mysqli_result|bool
    {
        $this->db->execute_query(
            "INSERT INTO `modules__module` (`id`, `user_id`, `lehrstuhl_id`, `page`) VALUES (?, ?, ?, ?)",
            [
                $moduleData['id'],
                $this->userdata['id'],
                $this->userdata['org'],
                $moduleData['page']
            ]
        );

        $this->db->execute_query(
            "INSERT INTO modules__sdg_entries (`id`) VALUES (?)",
            [$moduleData['id']]
        );

        return $this->updateModule($moduleData);
    }

    /**
    * @param array<string, mixed> $moduleData
    * @return bool|mysqli_result
    */
    public function updateModule(array $moduleData): mysqli_result|bool
    {
        return $this->db->execute_query(
            "UPDATE `modules__module` 
                    SET 
                        `module_name_en` = ?,
                        `module_name_de` = ?,
                        `module_nr` = ?,
                        `in_charge` = ?,
                        `prop_round` = ?,
                        `credits` = ?,
                        `sprache` = ?,
                        `page` = ?
                    WHERE `id` = ?",
            [
                        $moduleData['module_name_en'],
                        $moduleData['module_name_de'],
                        $moduleData['module_nr'],
                        $moduleData['in_charge'],
                        $moduleData['prop_round'],
                        $moduleData['credits'],
                        $moduleData['course_lang'],
                        $moduleData['page'],
                        $moduleData['id'],
                    ]
        );
    }

    /**
    * @return array<int, string>
    */
    public function getActiveSDGSettings(): array
    {
        $query = $this->db->execute_query("SELECT * from modules__sdg_mgmt WHERE active_modul = 1 AND active = 1", []);
        $sdgSettings = [];

        if (!$query instanceof \mysqli_result) {
            return [];
        }

        while ($sdgSetting = $query->fetch_assoc()) {
            $sdgSettings[$sdgSetting['id']] = vars('sdg_' . $sdgSetting['id']);
        }

        return $sdgSettings;
    }

    /**
    * @param int $id
    * @param string $sdgEntries
    * @param int $sdgPercent
    * @return bool|mysqli_result
    */
    public function updateModuleSDG(int $id, string $sdgEntries, int $sdgPercent): mysqli_result|bool
    {
        $query = "UPDATE `modules__module` 
            SET `sdg_entries` = ?, 
                `sdg_percent` = ? 
            WHERE `id` = ?";

        return $this->db->execute_query($query, [$sdgEntries, $sdgPercent, $id]);
    }



    /**
    * @param int|string $examId
    * @return bool|mysqli_result
    */
    public function getExamData(int|string $examId): mysqli_result|bool
    {
        return $this->db->execute_query("SELECT * FROM `modules__pruefung` WHERE id = ?", [$examId]);
    }

    /**
     * @param int|string $examType
     * @return null|array<string, mixed>
     */
    public function getExamType(int|string $examType): ?array
    {
        if (!$examType) {
            return null;
        }
        $result =  $this->db->execute_query("SELECT * FROM modules__exam_type where active and `id` = ?", [$examType]);

        if (!$result instanceof \mysqli_result) {
            return null;
        }
        $row = $result->fetch_assoc();
        return $row ?: null;
    }

    /**
    * @param string $examIds
    * @param int $id
    * @return bool|mysqli_result
    */
    public function updateExamsByIds(string $examIds, int $id): mysqli_result|bool
    {
        $updateQuery = "UPDATE `modules__module` SET 
                       `pruefung_id` = ?
                       WHERE `modules__module`.`id` =?";

        return $this->db->execute_query($updateQuery, [$examIds, $id]);
    }

    /**
    * @param int|string $examId
    * @return bool|mysqli_result
    */
    public function deleteExamById(int|string $examId): mysqli_result|bool
    {
        $updateQuery = "UPDATE `modules__pruefung` SET 
                       `active` = 0 WHERE `id` = ?";

        return $this->db->execute_query($updateQuery, [$examId]);

    }

    /**
     * @return array<string, float|int|string|null>|null
     */
    public function getExamTypeById(int $examType): ?array
    {
        if (!$examType) {
            return null;
        }
        $result =  $this->db->execute_query("SELECT * FROM modules__exam_type where `id` = ?", [$examType]);
        if (!$result instanceof \mysqli_result) {
            return null;
        }
        $row = $result->fetch_assoc();
        return $row ?: null;
    }

    /**
    * @param array<string, mixed> $examrequest
    * @return array<int, array{name: string, type: int, duration: string|int}>
    */
    public function getExamProperties(array $examrequest): array
    {
        $properties = [];

        if (!empty($examrequest['property_ids'])) {
            $duration = $examrequest['duration'] ?? '';
            if (!is_int($duration) && !is_string($duration)) {
                $duration = (string)$duration;
            }

            foreach (explode(',', (string)$examrequest['property_ids']) as $property_id) {
                $propertyResult = $this->db->execute_query("SELECT * FROM `modules__exam_properties` WHERE active and `id` = ?", [$property_id]);
                if (!$propertyResult instanceof \mysqli_result) {
                    continue;
                }

                $property = $propertyResult->fetch_assoc();
                if ($property
                    && isset($property['name'], $property['type'])
                    && is_string($property['name'])
                    && is_int($property['type'])) {
                    $properties[] = [
                        'name' => $property['name'],
                        'type' => $property['type'],
                        'duration' => $duration
                    ];
                }
            }
        }
        return $properties;
    }

    /**
    * @param array<string, mixed> $examrequest
    * @return array<int, array{name: string, type: string, duration: string|int}>
    */
    //    public function getExamPropertiesByIds($examrequest)
    //    {
    //        $properties = [];
    //
    //        if ($examrequest['property_ids']) {
    //            foreach (explode(',', (string) $examrequest['property_ids']) as $property_id) {
    //                $property = $this->db->execute_query("SELECT * FROM `modules__exam_properties` WHERE  `id` = ?", [$property_id])->fetch_assoc();
    //                if ($property) {
    //                    $properties[] = [
    //                        'name' => $property['name'],
    //                        'type' => $property['type'],
    //                        'duration' => $examrequest['duration']
    //                    ];
    //                }
    //            }
    //        }
    //        return $properties;
    //    }

    /**
     * @param int|string $id
     * @return null|array<string, mixed>
     */
    public function getExamPropertiesById(int|string $id): ?array
    {
        $propertyResult = $this->db->execute_query("SELECT * FROM `modules__exam_properties` WHERE  `id` = ?", [$id]);
        if (!$propertyResult instanceof \mysqli_result) {
            return null;
        }
        $property = $propertyResult->fetch_assoc();
        if ($property) {
            return $property;
        }
        return null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAllActiveExams(): array
    {
        $query = $this->db->execute_query("SELECT * FROM modules__exam_type where `active` = '1'", []);
        $result = [];

        if (!$query instanceof \mysqli_result) {
            return [];
        }

        while ($row = $query->fetch_assoc()) {
            $result[] = $row;
        }
        return $result;
    }

    /** @return array{max: int} */
    public function getExamMaxId(): array
    {
        $query = $this->db->execute_query("SELECT MAX(id) as max FROM modules__pruefung", []);

        if (!$query instanceof \mysqli_result) {
            return ['max' => 0]; // or throw exception if preferred
        }

        $row = $query->fetch_assoc();
        $max = isset($row['max']) ? (int) $row['max'] : 0;

        return ['max' => $max];
    }

    /**
    * @param int $exam_id
    * @param int $format
    * @return bool|mysqli_result
    */
    public function addExamData(int $exam_id, int $format): mysqli_result|bool
    {
        $insertQuery = "INSERT INTO `modules__pruefung` (`id`, `active`, `exam_type`, `property_ids`, `duration`) 
                VALUES (?, 1, ?, '', '')";
        $params = [$exam_id, $format];
        return $this->db->execute_query($insertQuery, $params);
    }

    /**
    * @param string $duration
    * @param int $exam_id
    */
    public function updateExamDuration(string $duration, int $exam_id): void
    {
        $stmt = $this->db->prepare("UPDATE `modules__pruefung` SET `duration` = ? WHERE `id` = ?");
        if ($stmt === false) {
            return;
        }
        $stmt->bind_param("si", $duration, $exam_id);
        $stmt->execute();
        $stmt->close();
    }


    /**
    * @param string $property_id
    * @param int $exam_id
    * @return bool|mysqli_result
    */
    public function updateExamPropertyIds(string $property_id, int $exam_id): mysqli_result|bool
    {
        return $this->db->execute_query("UPDATE `modules__pruefung` SET
             `property_ids` = ? WHERE `id`=?", [$property_id, $exam_id]);
    }

    /**
    * @param string $pruefung_ids
    * @param string $page
    * @param int $module_id
    * @return bool|mysqli_result
    */
    public function updateExamIds(string $pruefung_ids, string $page, int $module_id): mysqli_result|bool
    {
        $sql = "UPDATE `modules__module` SET 
            `pruefung_id` = ?, 
            `page` = ? 
        WHERE `modules__module`.`id` = ?";

        $params = [
            ltrim((string) $pruefung_ids, ','),
            $page,
            $module_id
        ];

        return $this->db->execute_query($sql, $params);
    }


    /**
     * @param int|string $id
     * @return null|array<string, mixed>
     */
    public function getCourseById(int|string $id): ?array
    {
        $query =  $this->db->execute_query("SELECT * FROM modules__courses WHERE `id` = ?", [$id]);

        if (!$query instanceof \mysqli_result) {
            return null;
        }

        $row =  $query->fetch_assoc();

        if ($row === false) {
            return null;
        }

        return $row;
    }


    /**
     * @return array<int, array<string, mixed>>
    */
    public function getOngoingModuleOverview(): array
    {
        $query = $this->db->execute_query("SELECT * FROM modules__module
            WHERE lehrstuhl_id=? AND active = 1 AND (status = -2 || status=-1 || status=1 || status=2 || status=3)", [$this->userdata['org']]);

        $result = [];

        if (!$query instanceof \mysqli_result) {
            return $result;
        }

        while ($row = $query->fetch_assoc()) {
            $result[] = $row;
        }
        return $result;
    }

    /**
     * @return array<int, array<string, mixed>>
    */
    public function getOngoingModuleOverviewOwn(): array
    {
        $result = [];

        $sql = "SELECT * FROM modules__module 
        WHERE lehrstuhl_id = ? 
          AND active = '1' 
          AND (status = -2 OR status = -1 OR status = 1 OR status = 2 OR status = 3) 
          AND user_id = ?";

        $params = [
            $this->userdata['org'],
            $this->userdata['id']
        ];

        $query = $this->db->execute_query($sql, $params);

        if (!$query instanceof \mysqli_result) {
            return $result;
        }

        while ($row = $query->fetch_assoc()) {
            $result[] = $row;
        }

        return $result;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getCompletedModuleOverview(): array
    {
        $result = [];

        $query = $this->db->execute_query(
            "SELECT * FROM modules__module WHERE lehrstuhl_id= ? AND active =1 AND status=4",
            [$this->userdata['org']]
        );

        if (!$query instanceof \mysqli_result) {
            return $result;
        }

        while ($row = $query->fetch_assoc()) {
            $result[] = $row;
        }
        return $result;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getCompletedModuleOverviewOwn(): array
    {
        $result = [];
        $query = $this->db->execute_query(
            "SELECT * FROM modules__module WHERE lehrstuhl_id= ? AND active =1 AND status=4 AND user_id = ?",
            [$this->userdata['org'], $this->userdata['id']]
        );

        if (!$query instanceof \mysqli_result) {
            return $result;
        }

        while ($row = $query->fetch_assoc()) {
            $result[] = $row;
        }
        return $result;
    }

    /**
     * @return array<int|string, mixed>
    */
    public function getAllRounds(): array
    {
        $all_round_names = [];

        $get_all_round_result = $this->db->execute_query("
                                            SELECT *
                                            FROM modules__application_round
                                            WHERE active", []);

        if (!$get_all_round_result instanceof \mysqli_result) {
            return $all_round_names; // return an empty array on query failure
        }

        while ($prop_round_tmp = $get_all_round_result->fetch_assoc()) {
            if (isset($prop_round_tmp['id'], $prop_round_tmp['sorted_name'])) {
                $all_round_names[$prop_round_tmp['id']] = $prop_round_tmp['sorted_name'];
            }
        }

        return $all_round_names;
    }



    /**
    * @param array<string, mixed> $fields
    * @param int $id
    * @return bool|mysqli_result
    */
    public function organizationalDataInsert(array $fields, int $id): mysqli_result|bool
    {
        $dauer = $fields['module_duration'];
        $gesamtstunden = $fields['total_hours'];
        $praesenzstunden = $fields['contact_hours'];
        $eigenstudiumsstunden = $fields['self_study_hours'];
        $tel = $fields['tel'];
        $email = $fields['email'];
        $page = 'module_content';

        $sql = "UPDATE `modules__module` SET 
            `dauer` = ?, 
            `gesamtstunden` = ?, 
            `praesenzstunden` = ?, 
            `eigenstudiumsstunden` = ?, 
            `tel` = ?, 
            `email` = ?, 
            `page` = ? 
        WHERE `modules__module`.`id` = ?";

        $params = [
            $dauer,
            $gesamtstunden,
            $praesenzstunden,
            $eigenstudiumsstunden,
            $tel,
            $email,
            $page,
            $id
        ];

        return $this->db->execute_query($sql, $params);
    }


    /**
    * @param int $id
    * @param array<string, string> $data
    * @return bool|mysqli_result
    */
    public function moduleContentInsert(int $id, array $data): mysqli_result|bool
    {
        $sql = "UPDATE `modules__module` SET 
            `zielgruppe` = ?, 
            `voraussetzung` = ?, 
            `bewerbungsprozess` = ?, 
            `inhalt` = ?, 
            `lehr_lern_methode` = ?, 
            `wissenskompetenz` = ?, 
            `zeitplan` = ?, 
            `medien` = ?, 
            `literatur` = ?, 
            `nachhaltigkeit` = ?, 
            `page` = ?
            WHERE `modules__module`.`id` = ?";

        $params = [
            $data['target_audience'],
            $data['prerequisites'],
            $data['application_process'],
            $data['course_info'],
            $data['teaching_learning_methods'],
            $data['knowledge_skills'],
            $data['preliminary_schedule'],
            $data['media'],
            $data['reading_material'],
            $data['sustainability'],
            'questionnaire_aol',
            $id
        ];

        return $this->db->execute_query($sql, $params);
    }


    /**
    * @param int $id
    * @param string $sustainability
    * @return bool|mysqli_result
    */
    public function updateSdgStatus(int $id, string $sustainability): mysqli_result|bool
    {
        $active = ($sustainability == '0' ? '0' : '1');

        $sql = "UPDATE `modules__sdg_entries` SET 
                `active` = ? 
                WHERE `id` = ?";

        $params = [
            $active,
            $id
        ];

        return $this->db->execute_query($sql, $params);
    }

    /**
    * @param int $id
    * @return bool|mysqli_result
    */
    public function deleteModule(int $id): mysqli_result|bool
    {
        $editquery = "UPDATE `modules__module` SET active =0 WHERE id =?";
        return $this->db->execute_query($editquery, [$id]);
    }

    /**
     * @param string $studiengang_entry
     * @return array<int, array{name: string, degree_level: int, specializations: string[]}>
    */
    public function getStudiengangEntryDataStudiengangOverview($studiengang_entry): array
    {
        $entries = [];

        //        if (trim($studiengang_entry) === '') {
        //            return $entries;
        //        }

        foreach (explode(',', (string) $studiengang_entry) as $entry_id) {
            $entry_id = (int) $entry_id;

            $entryResult = $this->db->execute_query("SELECT * from modules__studiengang_entries WHERE `id` = ?", [$entry_id]);
            if (!$entryResult instanceof \mysqli_result) {
                continue;
            }

            $entry = $entryResult->fetch_assoc();
            if (!$entry || !isset($entry['lms'], $entry['specialisation'])) {
                continue;
            }

            $lmsResult = $this->db->execute_query("Select * from `modules__studiengang` where id = ?", [$entry['lms']]);
            if (!$lmsResult instanceof \mysqli_result) {
                continue;
            }

            $lms = $lmsResult->fetch_assoc();
            if (!$lms || !isset($lms['studiengang'], $lms['degreelevel'])) {
                continue;
            }

            $nameResult = $this->db->execute_query("select * from `studiengang` where `id` = ?", [$lms['studiengang']]);
            if (!$nameResult instanceof \mysqli_result) {
                continue;
            }

            $nameRow = $nameResult->fetch_assoc();
            if (!$nameRow || !isset($nameRow['name'])) {
                continue;
            }

            $specializations = [];
            foreach (explode(',', (string) $entry['specialisation']) as $spec_id) {
                $specResult = $this->db->execute_query("SELECT * FROM `modules__specialization_mgmt` where `active` = 1 and `id` = ?", [$spec_id]);
                if (!$specResult instanceof \mysqli_result) {
                    continue;
                }
                $spec = $specResult->fetch_assoc();
                if ($spec && isset($spec['specialisation'])) {
                    $specializations[] = (string) $spec['specialisation'];
                }
            }

            $entries[] = [
                'name' => (string) $nameRow['name'],
                'degree_level' => (int) $lms['degreelevel'],
                'specializations' => $specializations
            ];
        }

        return $entries;
    }


    /**
     * @param int $degreeLevel
     * @return array<int, array<string, mixed>>
    */
    public function getLmsByDegreeLevel(int $degreeLevel): array
    {
        $query = "SELECT sg.name, sg.short, lms.* FROM `studiengang` sg INNER JOIN `modules__studiengang` lms ON sg.id = lms.studiengang WHERE lms.active = 1 and lms.degreelevel = ?";

        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            return [];
        }
        $stmt->bind_param('i', $degreeLevel);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            return $result->fetch_all(MYSQLI_ASSOC);
        }
        return [];
    }


    /**
     * @param int $degreeLevel
     * @return array<int, array<string, mixed>>
    */
    public function getStudiengangByDegreeLevel(int $degreeLevel): array
    {
        $query = "SELECT sg.name, sg.short, lms.* FROM `studiengang` sg INNER JOIN `modules__studiengang` lms ON sg.id = lms.studiengang WHERE lms.active = 1 and lms.degreelevel = ?";

        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            return [];
        }
        $stmt->bind_param('i', $degreeLevel);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            return $result->fetch_all(MYSQLI_ASSOC);
        }
        return [];
    }

    /**
    * @param string $old_lms_entry_ids_clean
    * @return bool|mysqli_result
    */
    public function updateStudiengangEntries(string $old_lms_entry_ids_clean): mysqli_result|bool
    {
        $idArray = explode(',', $old_lms_entry_ids_clean);
        $placeholders = implode(',', array_fill(0, count($idArray), '?'));

        $sql = "UPDATE `modules__studiengang_entries`
                SET `active` = '0'
                WHERE `id` IN ($placeholders)";

        return $this->db->execute_query($sql, $idArray);
    }

    /** @return null|int*/
    public function getMaxModulesStudiengang(): ?int
    {
        $query = "SELECT MAX(id) as max FROM modules__studiengang_entries";
        $result = $this->db->execute_query($query, []);

        if ($result instanceof \mysqli_result) {
            $row = $result->fetch_assoc();
            return isset($row['max']) ? (int) $row['max'] : null;
        }
        return null;
    }

    public function addModlesStudiengangEntry(int $id, string $lms, string $specialisation, int $active = 1): bool
    {
        $query = "INSERT INTO modules__studiengang_entries (id, lms, specialisation, active) VALUES (?, ?, ?, ?)";

        //prepare the statement
        $stmt = $this->db->prepare($query);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("issi", $id, $lms, $specialisation, $active);

        return $stmt->execute();
    }

    public function updateStudiengangEntry(int $moduleId, string $studiengangEntry): bool
    {
        $query = "UPDATE `modules__module` SET `studiengang_entry` = ? WHERE `id` = ?";

        $stmt = $this->db->prepare($query);
        if ($stmt) {
            $stmt->bind_param("si", $studiengangEntry, $moduleId);
            $result = $stmt->execute();
            $stmt->close();
            return $result;
        }
        return false;
    }

    /**
     * @param int    $studiengang
     * @return null|array<string, mixed>
     */
    public function getStudiengangDetailsById(int $studiengang): ?array
    {
        $query = "SELECT sg.name, sg.short, lms.* FROM `studiengang` sg INNER JOIN `modules__studiengang` lms ON sg.id = lms.studiengang 
                                WHERE lms.active = 1 and lms.specialisation IS NOT NULL and lms.id = ?";

        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param("i", $studiengang);
        $stmt->execute();
        // Fetch the result
        $result = $stmt->get_result();
        if ($result) {
            $data = $result->fetch_assoc();
            return $data !== false ? $data : null;
        }

        return null;
    }

    /**
     * @param int    $studiengangId
     * @return null|array<string, mixed>
     */
    public function getSpecialization(int $studiengangId): ?array
    {
        $query = "Select specialisation from modules__studiengang where `id` = ?";

        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param("i", $studiengangId);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $data = $result->fetch_assoc();
            return $data !== false ? $data : null;
        }
        return null;
    }

    /**
     * @param int|string $specializationId
     * @return null|array<string, mixed>
     */
    public function getSpecializationDetailsById(int|string $specializationId): ?array
    {
        $query = "SELECT * from `modules__specialization_mgmt` where id = ?" ;
        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            return null;
        }

        $stmt->bind_param("i", $specializationId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result) {
            $data = $result->fetch_assoc();
            return $data ?: null;
        }
        return null;
    }

    public function updateModuleAfterSubmit(int $id, string $page = 'general_edit'): bool
    {
        $currentDate = date('Y-m-d');
        $result =  $this->db->execute_query(
            "UPDATE `modules__module` SET `status` = '1', `date_abgabe` = ?, `page` = ? WHERE `id` = ?",
            [$currentDate, $page, $id]
        );

        return $result !== false;
    }

    /**
     * @param int $userId
     * @return string|null
     */
    public function getUsernameByUserId(int $userId): ?string
    {
        $query = $this->db->execute_query("SELECT `username` FROM `user` WHERE `id` = ?", [$userId]);
        if (!$query instanceof \mysqli_result) {
            return null;
        }
        $row = $query->fetch_assoc();
        return isset($row['username']) ? (string) $row['username'] : null;
    }

    /**
     * @return array<string, mixed>|null Returns an associative array where keys are column names and values are database values
     */
    public function getExamById(int $id): ?array
    {
        $result =  $this->db->execute_query("SELECT * FROM modules__pruefung WHERE id = ?", [$id]);
        if (!$result instanceof \mysqli_result) {
            return null;
        }
        $row = $result->fetch_assoc();
        return $row === false ? null : $row;
    }

    /**
     * @param string|array<int|string> $exam_ids Comma-separated string or array of exam IDs
     * @return array<int, array{
     *      exam_type: int,
     *      type: array<string, mixed>,
     *      properties: array<int, mixed>
     *  }>
     */
    public function getExamsWithDetails(string|array $exam_ids): array
    {
        if (empty($exam_ids)) {
            return [];
        }

        $examIdsArray = is_array($exam_ids) ? $exam_ids : explode(',', (string) $exam_ids);
        $examIdsArray = array_filter($examIdsArray); // Remove empty values
        $examIdsArray = array_map('intval', $examIdsArray); // Ensure all IDs are ints

        if (empty($examIdsArray)) {
            return [];
        }

        $exams = [];
        foreach ($examIdsArray as $exam_id) {
            $examData = $this->getExamById($exam_id);
            if (!$examData || !isset($examData['exam_type']) || !is_int($examData['exam_type'])) {
                continue;
            }

            $type = $this->getExamTypeById($examData['exam_type']);
            if (!is_array($type)) {
                continue; // Skip if not array (i.e. false/null)
            }

            // Cast $properties to array<int, mixed> if necessary
            $properties = $this->getExamProperties($examData);

            $exams[] = [
                'exam_type' => $examData['exam_type'],
                'type' => $type,
                'properties' => $properties,
            ];
        }

        return $exams;
    }

    public function dbError(): string
    {
        return $this->db->error;
    }

    /**
     * Checks if none of the given entry IDs are linked to AOL entries (aol <> 0).
     *
     * @param int[] $entryIds
     * @return bool
     */
    public function hasNoAolEntries(array $entryIds): bool
    {
        if (empty($entryIds)) {
            return false;
        }

        // Generate placeholders
        $placeholders = implode(',', array_fill(0, count($entryIds), '?'));

        $query = "SELECT COUNT(*) as count
              FROM modules__studiengang sg
              INNER JOIN modules__studiengang_entries sge ON sg.id = sge.lms
              WHERE sge.id IN ($placeholders) AND sg.aol <> 0";

        // Convert to list of scalar values for execute_query
        $types = str_repeat('i', count($entryIds));

        // Safe and concise execution using execute_query
        $stmt = $this->db->execute_query($query, $entryIds);

        if (!$stmt instanceof mysqli_result) {
            return false;
        }

        $row = $stmt->fetch_assoc();
        return isset($row['count']) && (int)$row['count'] === 0;
    }


}
