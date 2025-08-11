<?php

readonly class ModuleExportModel
{
    public function __construct(private mysqli_ext $db)
    {
    }


    /**
     * @return array<int, string>
     */
    public function getActiveRounds(): array
    {
        $round_query = "SELECT * FROM modules__application_round WHERE active ORDER BY timelimit";
        $round_req  = $this->db->execute_query($round_query, []);
        $round_forms = [0 => vars('preselect_option')];
        if ($round_req instanceof \mysqli_result) {
            while ($round_tmp = $round_req->fetch_assoc()) {
                $round[$round_tmp['id']] = $round_tmp['name'];
                $round_forms[$round_tmp['id']] = $round_tmp['sorted_name'];
            }
        }
        return $round_forms;
    }


    /**
     * @return array<int, string>
    */
    public function getActiveChairs(): array
    {
        $chair_query = "SELECT * FROM lehrstuhl WHERE active";
        $chair_req = $this->db->execute_query($chair_query, []);
        $chair_forms = [0 => vars('preselect_option')];
        if ($chair_req instanceof \mysqli_result) {
            while ($chair_tmp = $chair_req->fetch_assoc()) {
                $chair_forms[$chair_tmp['id']] = $chair_tmp['shortname'] . ' | ' . $chair_tmp['name'];
            }
        }
        return $chair_forms;
    }

    /**
     * @param array<string, mixed> &$module
     * @param string|null $pruefung_id
     * @param array<int, string> &$export_columns
     */
    private function processExamDetails(&$module, $pruefung_id, &$export_columns): void
    {
        if (strlen((string) $pruefung_id) > 0) {
            $pruefung_id_a = explode(',', (string) $pruefung_id);
            $exam_count = 1;

            foreach ($pruefung_id_a as $exam_id) {
                if ($exam_id == '') {
                    continue;
                }

                $exam_string = '';

                // Fetch exam request
                $exam_result = $this->db->execute_query("SELECT * FROM `modules__pruefung` WHERE id = ?", [$exam_id]);
                if (!($exam_result instanceof \mysqli_result)) {
                    continue;
                }

                $examrequest = $exam_result->fetch_assoc();
                if (!is_array($examrequest) || !isset($examrequest['exam_type'], $examrequest['property_ids'])) {
                    continue;
                }


                // Fetch exam type
                $exam_type_result = $this->db->execute_query("SELECT * FROM modules__exam_type WHERE id = ?", [$examrequest['exam_type']]);
                if (!($exam_type_result instanceof \mysqli_result)) {
                    continue;
                }

                $get_exam_type = $exam_type_result->fetch_assoc();
                if (!is_array($get_exam_type) || !isset($get_exam_type['name'])) {
                    continue;
                }

                $exam_string .= vars($get_exam_type['name']);

                $exam_properties_varchar = $examrequest['property_ids'];
                if ($exam_properties_varchar != '' && $exam_properties_varchar != 0) {
                    $exam_properties_id_list = explode(',', (string) $exam_properties_varchar);
                    $exam_property_string = '';

                    foreach ($exam_properties_id_list as $exam_property_id) {
                        $property_result = $this->db->execute_query("SELECT * FROM `modules__exam_properties` WHERE `id` = ?", [$exam_property_id]);
                        if (!($property_result instanceof \mysqli_result)) {
                            continue;
                        }

                        $exam_property = $property_result->fetch_assoc();
                        if (!is_array($exam_property) || !isset($exam_property['type'], $exam_property['name'])) {
                            continue;
                        }
                        if ($exam_property['type'] == 1) {
                            $exam_property_string .= vars($exam_property['name']) . ', ';
                        } elseif ($exam_property['type'] == 2) {
                            $exam_property_string .= vars($exam_property['name']) . ': ' . $examrequest['duration'] . ' Min';
                        }
                    }

                    $exam_string .= ': ' . rtrim($exam_property_string, ' ,');
                    $exam_string .= '.   ';
                    $module['exam_details'.$exam_count] = $exam_string;
                    $export_columns[] = 'exam_details'.$exam_count;
                    $exam_count++;
                }
            }
        }
    }

    /**
     * @param array<string, mixed> &$module
     * @param string|null $studiengang_entry
     * @param array<int, string> &$export_columns
     */
    private function processStudiengangDetails(array &$module, ?string $studiengang_entry, array &$export_columns): void
    {
        $level_of_degree = [1 => "B.Sc", 2 => "M.Sc"];
        $entry_ids = explode(',', (string) $studiengang_entry);
        $studiengang_count = 1;

        foreach ($entry_ids as $entry_id) {
            $query = "
                SELECT
                    ms.degreelevel,
                    s.name
                FROM
                    modules__studiengang_entries mse
                JOIN
                    modules__studiengang ms ON mse.lms = ms.id
                JOIN
                    studiengang s ON ms.studiengang = s.id
                WHERE
                    mse.id = ?
            ";

            $stmt = $this->db->prepare($query);

            if ($stmt instanceof \mysqli_stmt) {
                $stmt->bind_param("i", $entry_id);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result instanceof \mysqli_result) {
                    if ($row = $result->fetch_assoc()) {
                        if (isset($level_of_degree[$row['degreelevel']])) {
                            $export_columns[] = 'studiengang_details' . $studiengang_count;
                            $module['studiengang_details' . $studiengang_count] =
                                $level_of_degree[$row['degreelevel']] . ' ' . $row['name'];
                        }
                    }
                }

                $stmt->close();
            }

            $studiengang_count++;
        }
    }

    /**
     * @param int $round
     * @param int $orgId
     * @param array<int, string> $export_columns
     * @return bool|array<int, array<string, mixed>>
     */
    public function getModulesByRound(int $round, int $orgId, array $export_columns): bool|array
    {
        $query = "SELECT * FROM modules__module WHERE prop_round = ? AND lehrstuhl_id = ?";
        $result = $this->db->execute_query($query, [$round, $orgId]);

        if (!$result instanceof \mysqli_result || $result->num_rows === 0) {
            return false;
        }

        $modules = [];
        while ($prop_tmp = $result->fetch_assoc()) {
            $modules[$prop_tmp['id']] = $this->mapModuleData($prop_tmp);

            // Safely cast to string or null for correct type
            $pruefung_id = isset($prop_tmp['pruefung_id']) ? (string) $prop_tmp['pruefung_id'] : null;
            $studiengang_entry = isset($prop_tmp['studiengang_entry']) ? (string) $prop_tmp['studiengang_entry'] : null;

            // Process exam details if requested
            if (in_array('exam_details', $export_columns, true)) {
                $this->processExamDetails($modules[$prop_tmp['id']], $pruefung_id, $export_columns);
            }

            // Process studiengang details if requested
            if (in_array('studiengang_details', $export_columns, true)) {
                $this->processStudiengangDetails($modules[$prop_tmp['id']], $studiengang_entry, $export_columns);
            }
        }
        return $modules;
    }

    // private function processModuleData($result)
    // {
    //     $modules = [];
    //     while ($row = $result->fetch_assoc()) {
    //         $modules[$row['id']] = $this->mapModuleData($row);
    //     }
    //     return $modules;
    // }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function mapModuleData(array $row): array
    {
        global $status_options, $round_forms, $no_yes_options, $semester_duration, $language_options, $credits_options;

        $status_options = [-2 => vars('not_submitted_yet'), 1 => vars('notified_waiting_verification'), -1 => vars('verified_prerequisite_not_met'), 3 => vars('verified_requirements_checked'), 4 => vars('imported_tumonline')];
        $semester_duration = [1 => '1 Semester', 2 => '2 Semesters', 3 => '3 Semesters'];
        $credits_options = [0 => '3', 1 => '6', 2 => '9', 3 => '12'];
        $language_options = [0 => vars('english'), 1 => vars('german')];
        $status_options = [-2 => vars('not_submitted_yet'), 1 => vars('notified_waiting_verification'), -1 => vars('verified_prerequisite_not_met'), 3 => vars('verified_requirements_checked'), 4 => vars('imported_tumonline')];
        $no_yes_options = [0 => vars('no'), 1 => vars('yes')];

        return [
            'id' => $row['id'],
            'status' => $status_options[$row['status']] ?? 'Unknown',
            'active' => $row['active'],
            'prop_round' => $round_forms[$row['prop_round']] ?? 'N/A',
            'module_nr' => $row['module_nr'],
            'module_name_en' => $row['module_name_en'],
            'module_name_de' => $row['module_name_de'],
            'questionnaire_filled' => isset($row['questionnaire_filled']) && isset($no_yes_options[$row['questionnaire_filled']])
                ? $no_yes_options[$row['questionnaire_filled']]
                : 'No',
            'date_abgabe' => $row['date_abgabe'],
            'type' => $row['type'],
            'neu_alte' => $row['neu_alte'],
            'studiengang_entry' => $row['studiengang_entry'],
            'specialization' => $row['specialization'],
            'user_id' => $row['user_id'],
            'lehrstuhl_id' => $row['lehrstuhl_id'],
            'department_id' => $row['department_id'],
            'in_charge' => $row['in_charge'],
            'pruefung_id' => $row['pruefung_id'],
            'course_id' => $row['course_id'],
            'modulnr' => $row['modulnr'],
            'bezeichnung_de' => $row['bezeichnung_de'],
            'bezeichnung_en' => $row['bezeichnung_en'],
            'niveau' => $row['niveau'],
            'dauer' => isset($row['dauer']) && isset($semester_duration[$row['dauer']])
                ? $semester_duration[$row['dauer']]
                : 'Unknown', // Default for dauer
            'haeufigkeit' => $row['haeufigkeit'],
            'sprache' => isset($row['sprache']) && isset($language_options[$row['sprache']])
                ? $language_options[$row['sprache']]
                : 'Undefined',
            'credits' => isset($row['credits']) && isset($credits_options[$row['credits']])
                ? $credits_options[$row['credits']]
                : 0,
            'sws' => $row['sws'],
            'cycle' => $row['cycle'],
            'questionnaire_set' => $row['questionnaire_set'],
            'gesamtstunden' => $row['gesamtstunden'],
            'praesenzstunden' => $row['praesenzstunden'],
            'eigenstudiumsstunden' => $row['eigenstudiumsstunden'],
            'room' => $row['room'],
            'tel' => $row['tel'],
            'email' => $row['email'],
            'zielgruppe' => $row['zielgruppe'],
            'voraussetzung' => $row['voraussetzung'],
            'bewerbungsprozess' => $row['bewerbungsprozess'],
            'inhalt' => $row['inhalt'],
            'lehr_lern_methode' => $row['lehr_lern_methode'],
            'wissenskompetenz' => $row['wissenskompetenz'],
            'zeitplan' => $row['zeitplan'],
            'medien' => $row['medien'],
            'literatur' => $row['literatur'],
            'nachhaltigkeit' => isset($row['nachhaltigkeit']) && isset($no_yes_options[$row['nachhaltigkeit']])
                ? $no_yes_options[$row['nachhaltigkeit']]
                : 'No',
            'sdg_percent' => $row['sdg_percent'],
            'sdg_entries' => $row['sdg_entries'],
            'page' => $row['page'],
            'course_count' => $row['course_count'],
        ];
    }
}
