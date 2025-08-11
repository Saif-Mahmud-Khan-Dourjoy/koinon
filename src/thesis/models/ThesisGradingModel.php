<?php

class ThesisGradingModel
{
    public function __construct(private readonly mysqli $db)
    {
    }
    //only use for small queries
    /**
     * @param string $query The SQL query to execute
     * @return mysqli_result|bool Returns mysqli_result on success, false on failure
     */
    public function query($query)
    {
        return $this->db->query($query);
    }
    /**
     * @param int $thesisId The thesis ID to look up
     * @return array<string, mixed>|null Returns associative array with status data or null if not found
     * @return array<string, mixed>|false|null
     */
    public function getThesisStatus($thesisId): false|array|null
    {
        $stmt = $this->db->prepare("SELECT status FROM lehre__abschlussarbeiten WHERE active AND id = ?");
        if (!$stmt) {
            return null;
        }

        $stmt->bind_param("i", $thesisId);
        $stmt->execute();
        $result = $stmt->get_result();
        //return $result->num_rows === 1 ? $result->fetch_assoc() : null;
        return $result && $result->num_rows === 1 ? $result->fetch_assoc() : null;
    }

    /**
     * @param int $thesisId The thesis ID to update
     * @param bool $reset Whether to reset the thesis status and grades (default: false)
     * @return bool Returns true on successful update, false on failure
     */
    public function updateThesisStatus($thesisId, $reset = false): bool
    {
        if ($reset) {
            $query = "UPDATE lehre__abschlussarbeiten 
                      SET status = 2, grade = NULL, grade_tumonline = NULL, 
                          grade_presentation = NULL, grade_presentation_tumonline = NULL, 
                          grade_confirmed = 0 
                      WHERE active AND id = ?";
        } else {
            $query = "UPDATE lehre__abschlussarbeiten SET status = 3 WHERE active AND id = ?";
        }

        $stmt = $this->db->prepare($query);

        if ($stmt === false) {
            return false;
        }
        $stmt->bind_param("i", $thesisId);
        return $stmt->execute();
    }

    public function getStudyRequirements(): false|mysqli_result
    {
        $sql = "
            SELECT 
                a.id, 
                s.id AS studiengangid, 
                m.exchange_prog, 
                m.abschlussid AS ab_id, 
                m.ab_name, 
                s.tumonline_id, 
                s.name, 
                s.kennzahl, 
                a.type, 
                a.abschlussid, 
                a.type_duration, 
                a.duration_unit, 
                a.meldung, 
                a.questionnaire, 
                a.zulassung, 
                a.presentation_req, 
                a.graded_presentation, 
                a.ft_ranking, 
                a.ansprechpartner, 
                a.ansprechpartner_mail,
                a.questions
            FROM 
                lehre__abschlussarbeiten_studiengang a 
            JOIN 
                studiengang s ON a.studiengang = s.id 
            JOIN 
                abschluss_mgmt m ON m.abschlussid = a.abschlussid 
            WHERE 
                s.active AND a.active AND m.active 
            ORDER BY 
                a.studiengang, a.type
        ";

        $stmt = $this->db->prepare($sql);
        if ($stmt === false) {
            return false;
        }
        $stmt->execute();
        $result = $stmt->get_result();
        return $result;
    }

    /**
     * @param string $thesisId The thesis ID to look up
     * @param string $study_responsible_str Study responsible filter string (default: empty)
     * @return array<string, mixed>|null Returns associative array with thesis data or null if not found
     */
    public function getThesisGradingById(string $thesisId, $study_responsible_str = ''): ?array
    {
        $sql = "SELECT a.*, concat(sup.firstname, ' ', sup.lastname) AS betreuer_name 
                FROM lehre__abschlussarbeiten a
                LEFT JOIN user sup ON a.betreuer=sup.username
                WHERE a.id = ? AND a.active";

        if (!empty($study_responsible_str)) {
            $sql .= " AND s.studiengang IN ({$study_responsible_str})";
        }

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param('s', $thesisId);
        $stmt->execute();
        $result = $stmt->get_result();

        $row = $result && $result->num_rows === 1 ? $result->fetch_assoc() : null;
        return $row === false ? null : $row;
    }
    /**
     * @param int $abschlussTypeId The thesis type ID
     * @return array<string, mixed> Returns array with grade ID and grade data
     */

    public function fetchGradeList($abschlussTypeId): ?array
    {
        $abschlussTypeId = $abschlussTypeId == 1 ? '17' : '16';
        //$reqGrades = $this->db->query("SELECT * FROM grading_sys WHERE grading_scale_name='ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0' AND grade_comment_key='W' AND abschlussid = ".$abschlussTypeId);
        $sql = "SELECT * FROM grading_sys 
        WHERE grading_scale_name = 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0' 
        AND grade_comment_key = 'W' 
        AND abschlussid = ?";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param('i', $abschlussTypeId);
        $stmt->execute();
        $reqGrades = $stmt->get_result();

        if ($reqGrades === false) {
            return null;
        }

        $grade = $reqGrades->fetch_assoc();

        if (isset($grade['id']) && !is_null(grade($grade['id']))) {
            return [
                'id' => $grade['id'],
                'grade' => grade($grade['id']),
            ];
        } else {
            return null;
        }

    }

    /**
     * @param array<string, mixed> $thesisData The thesis data to update
     * @return bool Returns true on successful update, false on failure
     */
    public function updateNotSubmittedThesis(array $thesisData): bool
    {
        $sql = "UPDATE lehre__abschlussarbeiten SET
                title_de = '',
                title_en = '',
                grade_tumonline = ?,
                grade_presentation_tumonline = ?,
                status = 3,
                date_abgabe = NULL,
                date_vortrag = NULL,
                language = ?,
                handed_in = ?,
                change_history = CONCAT(change_history, ?)
                WHERE id = ?";

        $stmt = $this->db->prepare($sql);
        if ($stmt === false) {
            return false;
        }
        $stmt->bind_param(
            'sssiis',
            $thesisData['grade'],
            $thesisData['grade_presentation'],
            $thesisData['language'],
            $thesisData['handed_in'],
            $thesisData['change_history'],
            $thesisData['id']
        );

        return $stmt->execute();
    }

    //rueckgabe
    /**
     * @param string $thesisId The thesis ID to look up
     * @return array<string, mixed>|null Returns associative array with attest file data or null if not found
     */
    public function getAttestFile(string $thesisId): ?array
    {
        $sql = "SELECT verlaengerung_attest 
                FROM lehre__abschlussarbeiten 
                WHERE id = ? AND active AND status < 4";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param('s', $thesisId);
        $stmt->execute();
        $result = $stmt->get_result();

        //return $result->fetch_assoc();
        if ($result === false) {
            return null;
        }

        $row = $result->fetch_assoc();

        if ($row === false) {
            return null;
        }

        return $row;
    }

    public function updateStatus(int|string $thesisId, int $returnStatus, string $changeHistory): bool
    {
        $sql = "UPDATE lehre__abschlussarbeiten 
                SET status = ?, 
                    change_history = CONCAT(change_history, ?) 
                WHERE id = ?";

        $stmt = $this->db->prepare($sql);
        if ($stmt === false) {
            return false;
        }
        $stmt->bind_param('iss', $returnStatus, $changeHistory, $thesisId);
        return $stmt->execute();
    }
    public function updateThesisReturnStatus(string $thesisId, int $returnStatus, string $changeHistory): bool
    {
        $sql = "UPDATE lehre__abschlussarbeiten 
                SET return_topic_requested = ?, 
                    change_history = CONCAT(change_history, ?) 
                WHERE id = ?";
        $stmt = $this->db->prepare($sql);

        if ($stmt === false) {
            return false;
        }


        $stmt->bind_param('iss', $returnStatus, $changeHistory, $thesisId);
        return $stmt->execute();
    }


    /**
     * @param int $thesisId The thesis ID to look up
     * @return array<string, mixed>|null Returns associative array with thesis details or null if not found
     * @return array<string, mixed>|false|null
     */
    public function getThesisDetails($thesisId): false|array|null
    {
        $query = "SELECT a.id, a.status, a.sperrvermerk, a.additional_data_link, a.grade, a.grade_tumonline, 
                         a.grade_presentation, a.grade_presentation_tumonline, a.type, s.type as stype, 
                         s.abschlussid, s.presentation_req, s.graded_presentation, a.lastname, a.firstname, 
                         a.matrikel, a.title_de, a.title_en, a.language, l.name as lehrstuhl, a.title_temp, 
                         a.date_abgabe, a.verlaengerung_final, a.date_vortrag, a.date_beurteilung, a.date_beginn, 
                         a.date_end, a.unterbrechung, a.verlaengerung_begruendung, a.auslaendischer_pruefer, 
                         a.betreuer, a.betreuer_2, a.pruefer_1, a.pruefer_2, l.tumonline_orgid,
                         CONCAT(sup.firstname, ' ', sup.lastname) AS betreuer_name
                  FROM lehre__abschlussarbeiten a
                  LEFT JOIN user sup ON a.betreuer = sup.username
                  JOIN lehre__abschlussarbeiten_studiengang s ON a.type = s.id
                  JOIN lehrstuhl l ON a.lehrstuhl = l.id
                  WHERE a.id = ? AND a.active";

        $stmt = $this->db->prepare($query);

        if (!$stmt) {
            return null;
        }

        $stmt->bind_param("i", $thesisId);
        $stmt->execute();
        $result = $stmt->get_result();

        //return $result->num_rows === 1 ? $result->fetch_assoc() : null;
        return $result && $result->num_rows === 1 ? $result->fetch_assoc() : null;
    }


    /**
     * @param int $thesisId The thesis ID to update
     * @param int $status The new status value
     * @return bool Returns true on successful update, false on failure
     */
    public function updateThesisWithStatus($thesisId, $status): bool
    {
        $query = "UPDATE lehre__abschlussarbeiten SET status = ? WHERE active AND id = ?";
        $stmt = $this->db->prepare($query);
        if ($stmt === false) {
            return false;
        }
        $stmt->bind_param("ii", $status, $thesisId);
        return $stmt->execute();
    }

    /**
     * @param int $thesisId The thesis ID
     * @param int $userId The user ID performing the action
     * @param string $action The action being performed
     * @param string $ip The IP address of the user
     * @return bool Returns true on successful logging, false on failure
     */
    public function logAction($thesisId, $userId, $action, $ip): bool
    {
        $query = "INSERT INTO lehre__abschlussarbeiten_logs (thesis_id, user_id, action, ip) 
                  VALUES (?, ?, ?, ?)";
        $stmt = $this->db->prepare($query);
        if ($stmt === false) {
            return false;
        }
        $stmt->bind_param("iiss", $thesisId, $userId, $action, $ip);
        return $stmt->execute();
    }

    /**
     * @param int $thesisId The thesis ID to look up
     * @return array<string, mixed>|null Returns associative array with certificate data or null
     */
    public function getVerlaengerungAttest($thesisId): false|array|null
    {
        $query = "SELECT verlaengerung_attest 
              FROM lehre__abschlussarbeiten 
              WHERE id = ? AND active AND status < 4";

        $stmt = $this->db->prepare($query);

        if (!$stmt) {
            return null;
        }

        $stmt->bind_param("i", $thesisId);
        $stmt->execute();
        $result = $stmt->get_result();

        //return $result->fetch_assoc();
        if ($result === false) {
            return null;
        }

        $row = $result->fetch_assoc();
        return $row;
    }

    /**
     * @param int $thesisId The thesis ID to update
     * @return bool Returns true on successful update, false on failure
     */
    public function clearVerlaengerungAttest($thesisId): bool
    {
        $query = "UPDATE lehre__abschlussarbeiten 
              SET verlaengerung_attest = '' 
              WHERE active AND id = ?";

        $stmt = $this->db->prepare($query);
        if ($stmt === false) {
            return false;
        }
        $stmt->bind_param("i", $thesisId);
        return $stmt->execute();
    }


    /**
     * @return mysqli_result|null Returns result set of active chairs or null on failure
     */

    public function getActiveChairs(): ?mysqli_result
    {
        $query = "SELECT l.id, l.name 
                  FROM lehrstuhl l 
                  WHERE l.active 
                  ORDER BY l.deputat_req 
                  DESC, l.lrz";

        $stmt = $this->db->prepare($query);

        if ($stmt) {
            $stmt->execute();
            //return $stmt->get_result();
            $result = $stmt->get_result();

            if ($result === false) {
                return null;
            }

            return $result;
        }

        return null;
    }
    /**
     * @return array<int, string> Returns array of study programs indexed by ID
     */

    public function getActiveStudiengang(): array
    {
        $studiengang[0] = vars('all_studiengänge');

        //$studiengang_req = $this->db->query("SELECT id, name FROM studiengang WHERE active");
        $sql = "SELECT id, name FROM studiengang WHERE active = 1";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }
        $stmt->execute();
        $studiengang_req = $stmt->get_result();

        if ($studiengang_req instanceof mysqli_result) {
            while ($studiengangtmp = $studiengang_req->fetch_assoc()) {
                $studiengang[$studiengangtmp['id']] = $studiengangtmp['name'];
            }
        }

        return $studiengang;
    }


    /**
     * @param int $id The thesis ID to look up
     * @return mysqli_result|null Returns result set or null on failure
     */
    public function getAbschlussarbeitenById($id): ?mysqli_result
    {
        $query = "SELECT * FROM lehre__abschlussarbeiten WHERE id = ?";
        $stmt = $this->db->prepare($query);
        if ($stmt) {
            $stmt->bind_param("i", $id);
            //            if (!$stmt) {
            //                return null;
            //            }
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result === false) {
                $stmt->close();
                return null;
            }

            return $result;
        }
        return null;
    }

    /**
     * @param int $thesisId The thesis ID to look up
     * @return array<string, mixed>|false|null Returns detailed thesis data or null if not found
     */
    public function getDetailedAbschlussarbeitenById(int $thesisId): ?array
    {
        $query = "SELECT a.id, a.status, a.sperrvermerk, a.uploaded_file, a.verlaengerung_attest, 
                         a.grade, a.grade_tumonline, a.grade_presentation, a.grade_presentation_tumonline, 
                         a.type, s.type AS stype, a.lastname, a.firstname, a.matrikel, a.title_de, 
                         a.title_en, a.language, a.lehrstuhl , a.title_temp, a.date_abgabe, 
                         a.verlaengerung_final, a.date_vortrag, a.date_beurteilung, a.date_beginn, 
                         a.unterbrechung, a.verlaengerung_begruendung, a.betreuer, a.betreuer_2, 
                         a.pruefer_1, a.pruefer_2, a.additional_data_link, a.cooperative, a.company_name, 
                         a.company_type, a.comp_sup_name,a.comp_sup_mail,a.company_operate, a.external_uni,
                         a.ext_uni_name, a.ext_sup_name,a.ext_sup_mail, s.studiengang AS studiengangid, 
                         CONCAT(sup.firstname, ' ', sup.lastname) AS betreuer_name 
                  FROM lehre__abschlussarbeiten a 
                  LEFT JOIN user sup ON a.betreuer = sup.username 
                  JOIN lehre__abschlussarbeiten_studiengang s ON a.type = s.id  
                  WHERE a.id = ? AND a.active";

        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            return null;
        }
        try {
            $stmt->bind_param("i", $thesisId);
            //            if (!$stmt) {
            //                return null;
            //            }
            $stmt->execute();
            $result = $stmt->get_result();
            $stmt->close();

            //return $result->fetch_assoc();
            if ($result === false) {
                return null;
            }

            $row = $result->fetch_assoc();

            return $row;
        } catch (Exception $e) {
            error_log("Database Error: " . $e->getMessage());
            return null;
        }


    }

    /**
     * @param int $id The study program ID
     * @return mysqli_result|null Returns result set of examiners or null on failure
     */

    public function getExaminersByStudiengangId($id): ?mysqli_result
    {
        $query = "SELECT u.username, concat(u.firstname, ' ', u.lastname) 
                  AS fullname FROM user u 
                  JOIN lehre__pruefberechtigte p ON p.user_id=u.id 
                  WHERE p.studiengang_id = ?";

        $stmt = $this->db->prepare($query);

        if ($stmt) {
            $stmt->bind_param("i", $id);
            //            if (!$stmt) {
            //                return null;
            //            }
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result === false) {
                $stmt->close();
                return null;
            }

            return $result;
        }
        return null;
    }

    /**
     * @return array<int, string> Returns array of chairs indexed by ID
     */
    public function getActiveLehrstuhl(): array
    {
        $chairs[0] = "Please choose";
        //$chair_query	= $this->db->query("SELECT id, name FROM lehrstuhl WHERE active");
        $sql = "SELECT id, name FROM lehrstuhl WHERE active";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {

            return $chairs;
        }
        $stmt->execute();
        $chair_query = $stmt->get_result();

        if ($chair_query === false) {
            return $chairs;
        }

        while ($lst_tmp	= $chair_query->fetch_assoc()) {
            $chairs[$lst_tmp['id']] = htmlspecialchars_decode((string) $lst_tmp['name']);
        }



        return $chairs;
    }


    /**
     * @param string $username The username to look up
     * @return mysqli_result|null Returns result set with user name or null on failure
     */
    public function getUserFullNameByUsername($username): ?mysqli_result
    {
        $query = "SELECT CONCAT(lastname, ', ', firstname) AS name FROM user WHERE username = ?";
        $stmt = $this->db->prepare($query);

        if ($stmt) {
            $stmt->bind_param("s", $username);
            //            if (!$stmt) {
            //                return null;
            //            }
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result === false) {
                $stmt->close();
                return null;
            }
            return $result;
        }
        return null;
    }

    /**
     * @param string $userId The user ID to look up
     * @return mysqli_result|null Returns result set with user email or null on failure
     */
    public function getUserEmailByUserId($userId): ?mysqli_result
    {
        $query = "SELECT contact_mail AS email FROM user WHERE username = ?";
        $stmt = $this->db->prepare($query);

        if ($stmt) {
            $stmt->bind_param("s", $userId);

            $stmt->execute();
            $result = $stmt->get_result();
            $stmt->close();
            if ($result === false) {
                return null;
            }
        }
        return null;
    }

    /**
     * @param string $uploadedFile The uploaded file path
     * @param string $verlaengerungAttest The extension certificate file
     * @param array<string, mixed> $values Additional values to update
     * @param int $id The thesis ID to update
     * @return mysqli_stmt|null Returns prepared statement or null on failure
     */

    public function updateAbschlussarbeit(
        $uploadedFile,
        $verlaengerungAttest,
        $values,
        $id,
    ): ?mysqli_stmt {

        // Start building the SET clause
        $setParts = [];
        $params = [];
        $types = '';

        // Add uploaded_file and verlaengerung_attest to the SET clause
        $setParts[] = "uploaded_file = ?";
        $params[] = $uploadedFile;
        $types .= 's';

        $setParts[] = "verlaengerung_attest = ?";
        $params[] = $verlaengerungAttest;
        $types .= 's';

        // Add other fields from the $values array
        foreach ($values as $column => $value) {
            if ($column === 'change_history') {
                // Special handling for change_history: append to existing value
                $setParts[] = "change_history = CONCAT(IFNULL(change_history, ''), ?)";
            } else {
                $setParts[] = "$column = ?";
            }
            $params[] = $value;
            $types .= is_int($value) ? 'i' : 's'; // Determine the type (integer or string)
        }

        $query = "UPDATE lehre__abschlussarbeiten SET " . implode(', ', $setParts) . " WHERE id = ?";

        $params[] = $id;
        $types .= 'i'; // ID is an integer

        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            return null;
        }

        // Extract values from the $values array

        $stmt->bind_param($types, ...$params);


        return $stmt;
    }

    /**
     * @param array<string, mixed> $values The values to update
     * @param int $id The thesis ID to update
     * @return mysqli_stmt|null Returns prepared statement or null on failure
     */
    public function updateBetreuerDetails(
        $values,
        int $id,
    ): ?mysqli_stmt {

        // Start building the SET clause
        $setParts = [];
        $params = [];
        $types = '';

        foreach ($values as $column => $value) {
            if ($column === 'change_history') {
                // Special handling for change_history: append to existing value
                $setParts[] = "change_history = CONCAT(IFNULL(change_history, ''), ?)";
            } else {
                $setParts[] = "$column = ?";
            }
            $params[] = $value;
            $types .= is_int($value) ? 'i' : 's'; // Determine the type (integer or string)
        }

        $query = "UPDATE lehre__abschlussarbeiten SET " . implode(', ', $setParts) . " WHERE id = ?";

        $params[] = $id;
        $types .= 'i'; // ID is an integer

        $stmt = $this->db->prepare($query);

        if (!$stmt) {
            return null;
        }

        // Extract values from the $values array

        $stmt->bind_param($types, ...$params);


        return $stmt;

    }

    /**
     * @param int $thesisId The thesis ID to look up
     * @return mysqli_result|null Returns result set with thesis details or null on failure
     */
    public function getThesisDetailsById($thesisId)
    {
        $query = "SELECT a.*, concat(sup.firstname, ' ', sup.lastname) AS betreuer_name, l.shortname
                FROM lehre__abschlussarbeiten a
                LEFT JOIN user sup ON a.betreuer=sup.username
                JOIN lehrstuhl l ON l.id = a.lehrstuhl
                WHERE a.id = ?";

        $stmt = $this->db->prepare($query);

        if ($stmt) {
            $stmt->bind_param("i", $thesisId);
            $stmt->execute();
            $result = $stmt->get_result();
            $stmt->close();

            if ($result === false) {
                return null;
            } else {
                return $result; // management -> thesis overview -> details -> edit => if it doesn't return the result it would always give error
            }                   // this else condition is required - Bari - 09-07-25

        }
        return null;
    }

    /**
     * @param int $thesisId The thesis ID to look up
     * @return array<string, mixed>|null Returns thesis data or null if not found
     */
    public function getThesisById($thesisId): false|array|null // Delete (Temp)
    {
        $query = "SELECT a.*, concat(sup.firstname, ' ', sup.lastname) AS betreuer_name 
              FROM lehre__abschlussarbeiten a
              LEFT JOIN user sup ON a.betreuer = sup.username
              WHERE a.active AND a.id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param("i", $thesisId);
        if ($stmt === false) {
            return false;
        }
        $stmt->execute();
        $result = $stmt->get_result();
        //return $result->fetch_assoc();
        if ($result === false) {
            return null;
        }

        $row = $result->fetch_assoc();
        return $row;
    }

    /**
     * @param int $thesisId The thesis ID to delete
     * @param int $userId The user ID performing the deletion
     * @param string $changeStr The change history string
     * @return bool Returns true on successful deletion, false on failure
     */
    public function deleteThesis($thesisId, $userId, $changeStr): bool // Delete (Temp)
    {
        $query = "UPDATE lehre__abschlussarbeiten 
              SET active=0, change_history = CONCAT(change_history, ?), edited_by=?
              WHERE active AND id=?";
        $stmt = $this->db->prepare($query);
        if ($stmt === false) {
            return false;
        }
        $stmt->bind_param("sii", $changeStr, $userId, $thesisId);
        return $stmt->execute();
    }
    /**
     * @param int $thesisId The thesis ID
     * @param int $userId The user ID performing the deletion
     * @param string $userIp The IP address of the user
     * @return bool Returns true on successful logging, false on failure
     */
    public function logDeletion($thesisId, $userId, $userIp): bool // Delete (Temp)
    {
        $query = "INSERT INTO lehre__abschlussarbeiten_logs (thesis_id, user_id, action, ip) 
              VALUES (?, ?, 'delete', ?)";
        $stmt = $this->db->prepare($query);
        if ($stmt === false) {
            return false;
        }
        $stmt->bind_param("iis", $thesisId, $userId, $userIp);
        return $stmt->execute();
    }

    /**
     * @param int $thesisId The thesis ID to look up
     * @return array<string, mixed>|null Returns detailed thesis data or null if not found
     */
    public function getThesisDetailsByIdForView($thesisId): false|array|null // Details
    {
        $query = "SELECT s.central_upload AS c_up, s.type AS stype, a.*, 
                     l.name as lehrstuhl, 
                     concat(sup.firstname, ' ', sup.lastname) AS betreuer_name, 
                     concat(sup2.firstname, ' ', sup2.lastname) AS betreuer_2_name,
                     a.pruefer_1, a.pruefer_2
              FROM lehre__abschlussarbeiten a
              LEFT JOIN user sup ON a.betreuer = sup.username
              LEFT JOIN user sup2 ON a.betreuer_2 = sup2.username
              JOIN lehre__abschlussarbeiten_studiengang s ON a.type = s.id
              LEFT JOIN lehrstuhl l ON a.lehrstuhl = l.id 
              WHERE a.id = ? AND a.active";

        $stmt = $this->db->prepare($query);
        if ($stmt === false) {
            return false;
        }
        $stmt->bind_param("i", $thesisId);
        $stmt->execute();
        $result = $stmt->get_result();

        if (!$result || $result->num_rows === 0) {
            return null;
        }

        $data = $result->fetch_assoc();

        $data['examiner_1_name'] = getFullNameByUsername($data['pruefer_1']);
        $data['examiner_2_name'] = getFullNameByUsername($data['pruefer_2']);

        return $data;
    }


    /**
     * @param int $thesisId The thesis ID to look up logs for
     * @return array<int, array<string, mixed>> Returns array of log entries
     */
    public function getThesisLogs($thesisId): array // Detials
    {
        $query = "SELECT * FROM lehre__abschlussarbeiten_logs WHERE thesis_id = ?";
        $stmt = $this->db->prepare($query);
        if ($stmt === false) {
            return [];
        }
        $stmt->bind_param("i", $thesisId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result === false) {
            return [];
        }

        $logs = $result->fetch_all(MYSQLI_ASSOC);

        if ($logs === false) {
            return [];
        }
        return $logs;
    }

    /**
     * @param int $id The thesis ID to reset
     * @return bool Returns true on successful reset, false on failure
     */
    public function resetThesisToAdmissionReqCheck($id)
    {
        $query = "UPDATE lehre__abschlussarbeiten 
                  SET status = 1, grade_tumonline = 0, grade_presentation_tumonline = 0 
                  WHERE active AND id = ?";
        $stmt = $this->db->prepare($query);
        if ($stmt === false) {
            return false;
        }
        $stmt->bind_param("i", $id);

        return $stmt->execute();
    }

    /**
     * @param string $denialReason The reason for denial
     * @param int $id The thesis ID to deny
     * @return bool Returns true on successful denial, false on failure
     */
    public function denyThesis($denialReason, $id): bool
    {
        $query = "UPDATE lehre__abschlussarbeiten 
                  SET status = -1, denial_reason = ?
                  WHERE active AND id = ?";
        $stmt = $this->db->prepare($query);
        if ($stmt === false) {
            return false;
        }
        $stmt->bind_param("si", $denialReason, $id);

        return $stmt->execute();
    }

    /**
     * @param int $id The thesis ID to approve
     * @return bool Returns true on successful approval, false on failure
     */
    public function approveAdmissionReqCheck($id): bool
    {
        $query = "UPDATE lehre__abschlussarbeiten 
                  SET status = 2
                  WHERE active AND id = ?";
        $stmt = $this->db->prepare($query);
        if ($stmt === false) {

            return false;
        }
        $stmt->bind_param("i", $id);

        return $stmt->execute();
    }

    /**
     * @param string $study_responsible_str Study responsible filter string
     * @return mysqli_result|null Returns result set of sick extensions or null on failure
     */
    public function getSickVerlaengerung($study_responsible_str): false|mysqli_result|null
    {
        $query = "SELECT a.*" .
            " FROM lehre__abschlussarbeiten a" .
            " JOIN lehre__abschlussarbeiten_studiengang s ON a.type=s.id" .
            " WHERE a.active AND a.status<3 AND s.active AND a.verlaengerung_req AND a.verlaengerung_typ=1 AND (a.verlaengerung_final is NULL OR a.verlaengerung_req_date IS NOT NULL) AND s.studiengang IN (" . $study_responsible_str . ")" .
            " ORDER BY ABS(DATEDIFF(a.date_end, CURDATE())) ASC";

        $stmt = $this->db->prepare($query);

        if ($stmt) {
            $stmt->execute();
            $result = $stmt->get_result();
            $stmt->close();
            return $result;
        }

        return null;
    }

    /**
     * @param string $study_responsible_str Study responsible filter string
     * @return mysqli_result|null Returns result set of non-sick extensions or null on failure
     */
    public function getNonSickVerlaengerung($study_responsible_str): false|mysqli_result|null
    {
        $query = "SELECT a.*" .
            " FROM lehre__abschlussarbeiten a" .
            " JOIN lehre__abschlussarbeiten_studiengang s ON a.type=s.id" .
            " WHERE a.active AND a.status<3 AND s.active AND a.verlaengerung_req AND a.verlaengerung_typ=2 AND (a.verlaengerung_final is NULL OR a.verlaengerung_req_date IS NOT NULL) AND s.studiengang IN (" . $study_responsible_str . ")" .
            " ORDER BY ABS(DATEDIFF(a.date_end, CURDATE())) ASC";

        $stmt = $this->db->prepare($query);
        if ($stmt === false) {
            return false;
        }

        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
        return $result;


    }

    /**
     * @param string $study_responsible_str Study responsible filter string
     * @return mysqli_result|null Returns result set of return requests or null on failure
     */
    public function getThesisRequestReturn($study_responsible_str): false|mysqli_result|null
    {
        $query = "SELECT a.*" .
            " FROM lehre__abschlussarbeiten a" .
            " JOIN lehre__abschlussarbeiten_studiengang s ON a.type=s.id" .
            " WHERE a.active AND a.status <> -2 AND s.active AND a.return_topic_requested=1 AND s.studiengang IN (" . $study_responsible_str . ")" .
            " ORDER BY ABS(DATEDIFF(a.date_end, CURDATE())) ASC";

        $stmt = $this->db->prepare($query);

        if ($stmt) {
            $stmt->execute();
            $result = $stmt->get_result();
            $stmt->close();
            return $result;
        }

        return null;
    }

    /**
     * @param int $thesisId The thesis ID to check
     * @return mysqli_result|null Returns result set if extension exists or null on failure
     */
    public function getVerlaengerungIfNotEvaluated($thesisId): false|mysqli_result|null
    {
        $query = "SELECT a.*, CONCAT(sup.firstname, ' ', sup.lastname) AS betreuer_name
        FROM lehre__abschlussarbeiten a
        LEFT JOIN user sup ON a.betreuer = sup.username
        WHERE a.active AND a.status < 3 AND a.id = ?";

        $stmt = $this->db->prepare($query);

        if ($stmt) {
            $stmt->bind_param("i", $thesisId);
            $stmt->execute();
            $result = $stmt->get_result();
            $stmt->close();

            return $result;
        }

        return null;
    }

    /**
     * @param int $id The thesis ID
     * @param string $change_str The change history string
     * @param string $verlaengerung_begruendung The reasoning for rejection
     * @return bool Returns true on successful rejection, false on failure
     */
    public function rejectVerlaengerungReq($id, $change_str, $verlaengerung_begruendung): bool
    {
        $query = "UPDATE lehre__abschlussarbeiten 
                  SET verlaengerung_req = NULL, verlaengerung_req_date = NULL, verlaengerung_comment = NULL, verlaengerung_begruendung = ?, change_history = IF(change_history IS NULL, ?, CONCAT(change_history, ?))
                  WHERE active AND id = ?";


        $stmt = $this->db->prepare($query);
        if ($stmt === false) {
            return false;
        }

        $stmt->bind_param("sssi", $verlaengerung_begruendung, $change_str, $change_str, $id);



        return $stmt->execute();
    }

    /**
     * @param int $id The thesis ID
     * @param string $change_str The change history string
     * @param string $verlaengerung_begruendung The reasoning for approval
     * @param string $verlaengerung_final The final extension date
     * @return bool Returns true on successful approval, false on failure
     */
    public function approveVerlaengerungReq($id, $change_str, $verlaengerung_begruendung, $verlaengerung_final): bool
    {
        $query = "UPDATE lehre__abschlussarbeiten 
                  SET verlaengerung_req = 0, verlaengerung_req_date = NULL, verlaengerung_comment = NULL, verlaengerung_begruendung = ?, verlaengerung_final = ?, change_history = IF(change_history IS NULL, ?, CONCAT(change_history, ?))
                  WHERE active AND id = ?";

        $stmt = $this->db->prepare($query);
        if ($stmt === false) {
            return false;
        }

        $stmt->bind_param("ssssi", $verlaengerung_begruendung, $verlaengerung_final, $change_str, $change_str, $id);


        return $stmt->execute();
    }

    /**
     * @param int $thesisId The thesis ID to look up
     * @return array<string, mixed>|null Returns thesis details or null if not found
     * @return array<string, mixed>|false|null
     */
    public function getThesisDetailForZul($thesisId): false|array|null
    {
        $query = "SELECT *
                  FROM lehre__abschlussarbeiten
                  WHERE id = ? AND active";

        $stmt = $this->db->prepare($query);
        if ($stmt === false) {
            return false;
        }
        $stmt->bind_param("i", $thesisId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result === false) {
            return null;
        }

        //return $result->num_rows === 1 ? $result->fetch_assoc() : null;
        return $result->num_rows === 1 ? $result->fetch_assoc() : null;
    }

    /**
     * @return array<int, string> Returns array of chairs indexed by ID
     */
    public function getChairs(): array
    {
        $chairs[0] = vars('all_chairs');
        //$chair_query	= $this->db->query("SELECT id, name, lrz FROM lehrstuhl WHERE active ORDER BY deputat_req DESC, lrz");
        $sql = "SELECT id, name, lrz FROM lehrstuhl WHERE active ORDER BY deputat_req DESC, lrz";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }
        $stmt->execute();
        $chair_query = $stmt->get_result();
        while ($lst_tmp	= $chair_query->fetch_assoc()) {
            $chairs[$lst_tmp['id']] = htmlspecialchars_decode((string) $lst_tmp['name']);
        }

        return $chairs;
    }
    /**
     * @return array<string, string> Returns array of supervisors indexed by username
     */
    public function getSupervisors(): array
    {
        $betreuer[0] = vars('all_betreuers');
        //        $betreuer_req = $this->db->query("SELECT a.betreuer, CONCAT(sup.firstname, ' ', sup.lastname) AS betreuer_name
        //                                FROM lehre__abschlussarbeiten a
        //                                INNER JOIN user sup ON a.betreuer = sup.username
        //                                WHERE a.active
        //                                UNION
        //                                SELECT a.betreuer_2 AS betreuer, CONCAT(sup2.firstname, ' ', sup2.lastname) AS betreuer_name
        //                                FROM lehre__abschlussarbeiten a
        //                                INNER JOIN user sup2 ON a.betreuer_2 = sup2.username
        //                                WHERE a.active AND a.betreuer_2 IS NOT NULL ORDER BY betreuer_name");
        $sql = "SELECT a.betreuer, CONCAT(sup.firstname, ' ', sup.lastname) AS betreuer_name
        FROM lehre__abschlussarbeiten a
        INNER JOIN user sup ON a.betreuer = sup.username
        WHERE a.active
        UNION
        SELECT a.betreuer_2 AS betreuer, CONCAT(sup2.firstname, ' ', sup2.lastname) AS betreuer_name
        FROM lehre__abschlussarbeiten a
        INNER JOIN user sup2 ON a.betreuer_2 = sup2.username
        WHERE a.active AND a.betreuer_2 IS NOT NULL ORDER BY betreuer_name";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }
        $stmt->execute();
        $betreuer_req = $stmt->get_result();

        if ($betreuer_req instanceof mysqli_result) {
            while ($betreuertmp = $betreuer_req->fetch_assoc()) {
                $betreuer[$betreuertmp['betreuer']] = $betreuertmp['betreuer_name'];
            }
        }


        return $betreuer;

    }

    /**
     * @return array<string, string> Returns array of examiners indexed by username
     */
    public function getExaminers(): array
    {
        $pruefer[0] = vars('all_pruefers');
        //        $pruefer_1_req = $this->db->query("SELECT a.pruefer_1, CONCAT(sup.firstname, ' ', sup.lastname) AS pruefer_name
        //                                FROM lehre__abschlussarbeiten a
        //                                INNER JOIN user sup ON a.pruefer_1 = sup.username
        //                                WHERE a.active
        //                                UNION
        //                                SELECT a.pruefer_2 AS pruefer_1, CONCAT(sup2.firstname, ' ', sup2.lastname) AS pruefer_name
        //                                FROM lehre__abschlussarbeiten a
        //                                INNER JOIN user sup2 ON a.betreuer_2 = sup2.username
        //                                WHERE a.active AND a.pruefer_2 IS NOT NULL ORDER BY pruefer_name");
        $sql = "SELECT a.pruefer_1, CONCAT(sup.firstname, ' ', sup.lastname) AS pruefer_name
                FROM lehre__abschlussarbeiten a
                INNER JOIN user sup ON a.pruefer_1 = sup.username
                WHERE a.active
                UNION
                SELECT a.pruefer_2 AS pruefer_1, CONCAT(sup2.firstname, ' ', sup2.lastname) AS pruefer_name
                FROM lehre__abschlussarbeiten a
                INNER JOIN user sup2 ON a.betreuer_2 = sup2.username
                WHERE a.active AND a.pruefer_2 IS NOT NULL ORDER BY pruefer_name";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }
        $stmt->execute();
        $pruefer_1_req = $stmt->get_result();

        if ($pruefer_1_req instanceof mysqli_result) {
            while ($pruefertmp = $pruefer_1_req->fetch_assoc()) {
                $pruefer[$pruefertmp['pruefer_1']] = $pruefertmp['pruefer_name'];
            }
        }


        return $pruefer;
    }
    /**
     * @return array<string, string> Returns array of matriculation numbers
     */
    public function getMatrikels(): array
    {
        $matriculation[0] = vars('all_matrikels');
        //$req_matr = $this->db->query("SELECT DISTINCT matrikel FROM lehre__abschlussarbeiten WHERE active");
        $sql = "SELECT DISTINCT matrikel FROM lehre__abschlussarbeiten WHERE active";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            // Handle error - return empty array or throw exception
            return []; // or throw new Exception("Failed to prepare statement");
        }
        $stmt->execute();
        $req_matr = $stmt->get_result();

        if ($req_matr instanceof mysqli_result) {
            while ($matrtmp = $req_matr->fetch_assoc()) {
                $matriculation[$matrtmp['matrikel']] = $matrtmp['matrikel'];
            }
        }


        return $matriculation;
    }

    /**
     * @param string $date_today Current date for comparison
     * @return array<string, string> Returns array of semesters indexed by ID
     */
    public function getSemesters($date_today): array
    {
        $semesters = [];
        //$req_sem = $this->db->query("SELECT * FROM semester WHERE startdate<'" . $date_today . "' ORDER BY enddate DESC LIMIT 6");
        $sql = "SELECT * FROM semester WHERE startdate < ? ORDER BY enddate DESC LIMIT 6";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }
        $stmt->bind_param('s', $date_today);
        $stmt->execute();
        $req_sem = $stmt->get_result();

        if ($req_sem instanceof mysqli_result) {
            while ($semester = $req_sem->fetch_assoc()) {
                $semesters[$semester['semesterid']] = $semester['title'];
            }
        }


        return $semesters;
    }

    /**
     * @param array<int, string> $ab_type Thesis types
     * @param array<int, string> $study_type Study types
     * @param array<int, string> $ab_status Thesis statuses
     * @return void
     */

    public function initiateFilterVariableForOverview($ab_type, $study_type, $ab_status): void
    {
        global $request;

        $betreuer = $this->getSupervisors();
        $pruefer = $this->getExaminers();
        $matrikel = $this->getMatrikels();
        $chair = $this->getChairs();
        $view_sess_array = ["view_c", "view_t", "view_st", "view_status", 'view_m', 'view_b', 'view_p', 'view_extension'];
        foreach ($view_sess_array as $item) {
            $request['sess'][$item] ??= 0;
        }

        if (isset($request['get']['b']) and array_key_exists($request['get']['b'], $betreuer)) {
            $_SESSION['view_b'] = $request['sess']['view_b'] = $request['get']['b'];
        }

        if (isset($request['get']['p']) and array_key_exists($request['get']['p'], $pruefer)) {
            $_SESSION['view_p'] = $request['sess']['view_p'] = $request['get']['p'];
        }

        if (isset($request['get']['m']) and array_key_exists($request['get']['m'], $matrikel)) {
            $_SESSION['view_m'] = $request['sess']['view_m'] = $request['get']['m'];
        }

        if (isset($request['get']['c']) and array_key_exists($request['get']['c'], $chair)) {
            $_SESSION['view_c'] = $request['sess']['view_c'] = $request['get']['c'];
        }

        if (isset($request['get']['t']) and array_key_exists($request['get']['t'], $ab_type)) {
            $_SESSION['view_t'] = $request['sess']['view_t'] = $request['get']['t'];
        }

        if (isset($request['get']['st']) and array_key_exists($request['get']['st'], $study_type)) {
            $_SESSION['view_st'] = $request['sess']['view_st'] = $request['get']['st'];
        }

        if (isset($request['get']['status']) and array_key_exists($request['get']['status'], $ab_status)) {
            $_SESSION['view_status'] = $request['sess']['view_status'] = $request['get']['status'];
        } elseif (!isset($request['sess']['view_status']) or (isset($request['sess']['view_status']) and !array_key_exists($request['sess']['view_status'], $ab_status))) {
            $_SESSION['view_status'] = $request['sess']['view_status'] = 1;
        }
    }

    /**
     * Add a comment to the thesis logs
     * @param int $thesisId
     * @param string $comment
     * @param int $userId
     * @param string $ip
     * @return bool
     */
    public function addComment($thesisId, $comment, $userId, $ip): bool
    {
        $commentText = 'Comment: ' . trim($comment);
        $query = "INSERT INTO lehre__abschlussarbeiten_logs (thesis_id, user_id, action, action_de, ip, last_edit) VALUES (?, ?, ?, ?, ?, NOW())";
        $stmt = $this->db->prepare($query);
        if ($stmt === false) {
            return false;
        }
        $stmt->bind_param('iisss', $thesisId, $userId, $commentText, $commentText, $ip);
        return $stmt->execute();
    }

    /**
     * Fetches active degree types for a selection dropdown.
     *
     * @return array<int|string, string> An array formatted for a select dropdown.
     */
    public function fetchDegreeOptions(): array
    {
        $sql = "SELECT abschlussid, ab_name FROM abschluss_mgmt WHERE active = ?";
        $params = [1];
        $result = $this->db->execute_query($sql, $params);

        $options = [0 => vars('preselect_option')];
        if ($result instanceof mysqli_result) {
            while ($row = $result->fetch_assoc()) {
                $options[$row['abschlussid']] = (string) $row['ab_name'];
            }
        }
        return $options;
    }

    /**
     * Fetches all columns for a single thesis by its ID.
     *
     * @param int $thesisId The ID of the thesis.
     * @return array<string, mixed>|null The thesis data as an array, or null if not found.
     */
    public function fetchOldThesisValues(int $thesisId): ?array
    {
        // Assuming your model has an execute_query method that handles prepared statements
        $sql = "SELECT * FROM lehre__abschlussarbeiten WHERE id = ?";
        $result = $this->db->execute_query($sql, [$thesisId]);

        if ($result instanceof mysqli_result) {
            $row = $result->fetch_assoc();
            if ($row === false) {
                return null;
            }
            return $row;
        }
        return null;
    }

    /**
     * Fetches the ID of the most recent log entry.
     *
     * @return int|null The latest ID, or null if not found.
     */
    public function getLatestLogId(): ?int
    {
        $sql = "SELECT MAX(id) AS max_id FROM lehre__abschlussarbeiten_logs";
        $result = $this->db->execute_query($sql);
        if ($result instanceof mysqli_result) {
            $row = $result->fetch_assoc();

            if ($row) {
                return (int)$row['max_id'];
            }
        }
        return null;
    }

    /**
     * Updates the German and English action text for a specific log entry.
     *
     * @param int $logId The ID of the log to update.
     * @param string $statementDe The German action text.
     * @param string $statementEn The English action text.
     * @return bool True on success, false on failure.
     */
    public function updateLogStatements(int $logId, string $statementDe, string $statementEn): bool
    {
        $sql = "UPDATE lehre__abschlussarbeiten_logs SET action_de = ?, action = ? WHERE id = ?";
        $params = [$statementDe, $statementEn, $logId];

        return (bool)$this->db->execute_query($sql, $params);
    }

    /**
     * Gets a paginated and filtered list of theses.
     *
     * @param array<string, mixed> $filters Associative array of filters like ['supervisor' => 'username', 'chair' => 5].
     * @param string $studyResponsibleStr A string for the IN clause, e.g., '1,2,3'.
     * @param string $sortBy The database column name to sort by.
     * @param string $sortOrder The sort direction ('ASC' or 'DESC').
     * @param int $limit The number of records to return.
     * @param int $offset The starting offset for pagination.
     * @return list<array<string, mixed>> An array of thesis records.
     */
    public function getPaginatedTheses(array $filters, string $studyResponsibleStr, string $sortBy, string $sortOrder, int $limit, int $offset): array
    {
        $baseSql = "SELECT a.*, a.lastname as student_lastname, u_betreuer.lastname, u_pruefer_1.lastname, l.name
                FROM lehre__abschlussarbeiten a
                JOIN lehre__abschlussarbeiten_studiengang s ON a.type=s.id
                JOIN lehrstuhl l ON a.lehrstuhl = l.id
                JOIN user u_betreuer ON a.betreuer = u_betreuer.username
                JOIN user u_pruefer_1 ON a.pruefer_1 = u_pruefer_1.username";

        $whereClauses = ["a.active = ?", "s.active = ?"];
        $params = [1, 1];

        if (!empty($filters['supervisor'])) {
            $whereClauses[] = "(a.betreuer = ? OR a.betreuer_2 = ?)";
            array_push($params, $filters['supervisor'], $filters['supervisor']);
        }
        if (!empty($filters['examiner'])) {
            $whereClauses[] = "(a.pruefer_1 = ? OR a.pruefer_2 = ?)";
            array_push($params, $filters['examiner'], $filters['examiner']);
        }
        if (!empty($filters['matriculation'])) {
            $whereClauses[] = "a.matrikel = ?";
            $params[] = $filters['matriculation'];
        }
        if (!empty($filters['chair'])) {
            $whereClauses[] = "a.lehrstuhl = ?";
            $params[] = $filters['chair'];
        }
        if (!empty($filters['type'])) {
            $whereClauses[] = "s.type = ?";
            $params[] = $filters['type'];
        }
        if (!empty($filters['studytype'])) {
            $whereClauses[] = "s.studiengang = ?";
            $params[] = $filters['studytype'];
        }

        if (!empty($studyResponsibleStr) && $studyResponsibleStr !== "''") {
            $whereClauses[] = "s.studiengang IN (" . $studyResponsibleStr . ")";
        }

        $sql = $baseSql . " WHERE " . implode(" AND ", $whereClauses)
            . " ORDER BY $sortBy $sortOrder"
            . " LIMIT ? OFFSET ?";
        array_push($params, $limit, $offset);

        $result = $this->db->execute_query($sql, $params);
        if ($result instanceof mysqli_result) {
            return $result->fetch_all(MYSQLI_ASSOC);
        }
        // If the query failed or didn't produce a result set, return an empty array.
        return [];
    }

    /**
     * Gets the total count of theses based on a set of filters.
     *
     * @param array<string, mixed> $filters Associative array of filters like ['supervisor' => 'username', 'chair' => 5].
     * @param string $studyResponsibleStr A string for the IN clause, e.g., '1,2,3'.
     * @return int The total number of matching records.
     */
    public function getTotalThesesCount(array $filters, string $studyResponsibleStr): int
    {
        // Note: The JOINs are necessary here because the filters use these tables.
        $baseSql = "SELECT COUNT(*) as total
                FROM lehre__abschlussarbeiten a
                JOIN lehre__abschlussarbeiten_studiengang s ON a.type=s.id
                JOIN lehrstuhl l ON a.lehrstuhl = l.id
                JOIN user u_betreuer ON a.betreuer = u_betreuer.username
                JOIN user u_pruefer_1 ON a.pruefer_1 = u_pruefer_1.username";

        $whereClauses = ["a.active = ?", "s.active = ?"];
        $params = [1, 1];

        // This filtering logic is identical to the getPaginatedTheses() method.
        if (!empty($filters['supervisor'])) {
            $whereClauses[] = "(a.betreuer = ? OR a.betreuer_2 = ?)";
            array_push($params, $filters['supervisor'], $filters['supervisor']);
        }
        if (!empty($filters['examiner'])) {
            $whereClauses[] = "(a.pruefer_1 = ? OR a.pruefer_2 = ?)";
            array_push($params, $filters['examiner'], $filters['examiner']);
        }
        if (!empty($filters['matriculation'])) {
            $whereClauses[] = "a.matrikel = ?";
            $params[] = $filters['matriculation'];
        }
        if (!empty($filters['chair'])) {
            $whereClauses[] = "a.lehrstuhl = ?";
            $params[] = $filters['chair'];
        }
        if (!empty($filters['type'])) {
            $whereClauses[] = "s.type = ?";
            $params[] = $filters['type'];
        }
        if (!empty($filters['studytype'])) {
            $whereClauses[] = "s.studiengang = ?";
            $params[] = $filters['studytype'];
        }

        if (!empty($studyResponsibleStr) && $studyResponsibleStr !== "''") {
            $whereClauses[] = "s.studiengang IN (" . $studyResponsibleStr . ")";
        }

        $sql = $baseSql . " WHERE " . implode(" AND ", $whereClauses);

        $result = $this->db->execute_query($sql, $params);

        if ($result instanceof mysqli_result) {
            $row = $result->fetch_assoc();
            return $row ? (int)$row['total'] : 0;
        }

        return 0;
    }

    /**
     * Fetches active theses based on various filter criteria.
     *
     * @param string $add_req Additional requirements for status.
     * @param string $selected_supervisor Filter by supervisor.
     * @param string $selected_examinor Filter by examiner.
     * @param string $selected_matriculation Filter by matriculation number.
     * @param string $selected_chair Filter by chair.
     * @param string $selected_type Filter by thesis type.
     * @param string $selected_studytype Filter by study program.
     * @param string $study_responsible_str String for IN clause of responsible study programs.
     * @return array<int, array<string, mixed>> The fetched theses or an empty array on failure.
     */
    public function getActiveThesesFiltered(
        string $add_req,
        string $selected_supervisor,
        string $selected_examinor,
        string $selected_matriculation,
        string $selected_chair,
        string $selected_type,
        string $selected_studytype,
        string $study_responsible_str
    ): array {
        $sql = "SELECT a.id, a.matrikel, a.firstname, a.lastname, a.type, a.date_beginn,a.date_abgabe,a.date_end, a.betreuer,a.betreuer_2, a.lehrstuhl, a.verlaengerung_final, a.verlaengerung_req, a.return_topic_requested, a.pruefer_1, a.pruefer_2, a.grade_confirmed" .
            " FROM lehre__abschlussarbeiten a" .
            " JOIN lehre__abschlussarbeiten_studiengang s ON a.type=s.id" .
            " WHERE a.active = ? AND s.active = ? $add_req $selected_supervisor $selected_examinor $selected_matriculation $selected_chair $selected_type $selected_studytype AND s.studiengang IN (" . $study_responsible_str . ")" .
            " ORDER BY a.date_beginn DESC";

        $params = [1, 1];
        $result = $this->db->execute_query($sql, $params);

        // Safely fetch and return the data, or an empty array if the query fails.
        return ($result instanceof mysqli_result) ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }
}
