<?php

namespace koinon\study_modul\models;

use mysqli_result;

class ModuleManagementAdminModel
{
    public function __construct(protected \mysqli_ext $db)
    {
    }

    // Module Administration part

    /**
     * @param int $id
     * @return array<string, mixed>|null
    */
    public function getActiveModuleById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM modules__module WHERE active AND id = ?");

        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows === 1) {
            $row = $result->fetch_assoc();
            return $row !== false ? $row : null;
        }

        return null;
    }

    /**
     * @param int $id
     * @return array<string, mixed>|null
     */
    public function getModuleById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM modules__module WHERE id = ?");

        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result) {
            $row = $result->fetch_assoc();
            return $row !== false ? $row : null;
        }

        return null;
    }


    /**
     * @param string $selected_status
     * @param string $selected_semester
     * @param string $selected_chair
     * @param string $selected_modulnr
     * @return array<int, array<string, mixed>>|null
     */
    public function getAllModules(string $selected_status, string $selected_semester, string $selected_chair, string $selected_modulnr): ?array
    {

        $query = "SELECT lm.*,
                        l.shortname,
                        s.name
                        FROM modules__module lm
                        JOIN lehrstuhl l ON lm.lehrstuhl_id=l.id
                        LEFT JOIN modules__studiengang ls ON  lm.studiengang_entry=ls.id
                        LEFT JOIN studiengang s ON ls.studiengang=s.id
                        WHERE lm.active and lm.status>-2 AND l.active $selected_status  $selected_semester $selected_chair $selected_modulnr
                        ORDER BY lm.date_abgabe DESC";

        $stmt = $this->db->prepare($query);

        if (!$stmt) {
            return null;
        }

        $stmt->execute();
        $result = $stmt->get_result();

        if (!$result) {
            return null;
        }

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * @param int $id
     * @param int $statusChange
     * @return bool
     */
    public function updateModule(int $id, int $statusChange): bool
    {
        $stmt = $this->db->prepare("UPDATE modules__module SET status = status + ? WHERE active AND id = ?");

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param('ii', $statusChange, $id);
        return $stmt->execute();
    }

    /**
     * @param int|string $userId
     * @return array<string, mixed>|null
     */
    public function getUserEmailById(int|string $userId): ?array
    {
        $stmt = $this->db->prepare("SELECT username FROM user WHERE id = ?");

        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        return $row ?: null;
    }

    /**
     * @param int|string $chairId
     * @return array<string, mixed>|null
     */
    public function getChairById(int|string $chairId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM `lehrstuhl` WHERE id = ?");
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param('i', $chairId);
        $stmt->execute();
        $result = $stmt->get_result();

        return $result ? $result->fetch_assoc() ?: null : null;
    }

    /**
     * @param int|string $id
     * @return array<string, mixed>|null
     */
    public function getInchargeById(int|string $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM `user` WHERE id = ?");

        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();

        return $result ? $result->fetch_assoc() ?: null : null;
    }

    /**
     * @param int $id
     * @return bool
    */
    public function deleteModule(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE modules__module SET active=0 WHERE active AND id = ?");

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param('i', $id);
        return $stmt->execute();
    }

    //Module administration End

    //Setting Part
    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAllModulesSetting(): array
    {
        $query = "SELECT a.id,s.short,s.kennzahl, a.specialisation,a.studiengang,a.degreelevel,a.aol,a.ansprechpartner, a.ansprechpartner_mail FROM `modules__studiengang` a JOIN studiengang s ON a.studiengang=s.id WHERE a.active ORDER BY a.studiengang, a.degreelevel";
        $stmt = $this->db->prepare($query);

        if (!$stmt) {
            return [];
        }

        $stmt->execute();
        $result = $stmt->get_result();

        if (!$result) {
            return [];
        }

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * @param int|string $id
     * @return array<string, mixed>|null
     */
    public function getModuleStudiengangById(int|string $id): ?array
    {
        $stmt = $this->db->prepare("SELECT s.name as studiengang,a.degreelevel,a.aol,a.specialisation,a.ansprechpartner, a.ansprechpartner_mail FROM `modules__studiengang` a JOIN studiengang s ON a.studiengang=s.id WHERE a.active AND a.id = ?");

        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();

        if (!$result) {
            return null;
        }

        return $result->fetch_assoc() ?: null;
    }

    /**
     * @param int $id
     * @return bool
    */
    public function deleteModuleStudiengang(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE modules__studiengang SET active=0 WHERE id = ?");

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param('i', $id);
        return $stmt->execute();
    }

    /**
     * @param int $id
     * @return array<string, mixed>|null
     */
    public function getModuleSettingById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT a.specialisation,a.degreelevel,a.aol, a.ansprechpartner, a.ansprechpartner_mail, a.studiengang FROM `modules__studiengang` a  WHERE a.active AND a.id = ?");

        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('i', $id);
        $stmt->execute();

        $result = $stmt->get_result();
        if (!$result) {
            return null;
        }

        return $result->fetch_assoc() ?: null;
    }

    // END Setting Part

    //Specialization part
    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAllModulesSpecialization(): array
    {
        $stmt = $this->db->prepare("SELECT s.* FROM modules__specialization_mgmt s WHERE s.active GROUP BY s.id");

        if (!$stmt) {
            return [];
        }

        $stmt->execute();
        $result = $stmt->get_result();

        if (!$result) {
            return [];
        }

        return $result->fetch_all(MYSQLI_ASSOC);
    }


    /**
     * @param int $id
     * @return array<string, mixed>|null
     */
    public function getActiveSpecializationById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT s.* FROM modules__specialization_mgmt s WHERE s.active='1' AND s.id = ?");

        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();

        if (!$result) {
            return null;
        }

        return $result->fetch_assoc() ?: null;
    }

    /**
     * @param int $id
     * @return bool
    */
    public function deActivateSpecialisation(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE modules__specialization_mgmt SET active = 0 WHERE id = ?");
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    public function getActiveStudiengang(): mysqli_result|bool
    {
        return $this->db->execute_query("SELECT * FROM studiengang WHERE active = '1'");
    }

    public function getActiveSpecializations(): mysqli_result|bool
    {
        return $this->db->execute_query("SELECT id, specialisation, abbreviation FROM modules__specialization_mgmt WHERE `ACTIVE` = 1");
    }

    public function isDuplicateStudiengang(string $studiengang, string $degreelevel): bool
    {
        $query = "SELECT * FROM modules__studiengang WHERE studiengang = ? AND degreelevel = ? AND active = 1";
        $result = $this->db->execute_query($query, [$studiengang, $degreelevel]);

        // Check if $result is an instance of mysqli_result before accessing num_rows
        if ($result instanceof \mysqli_result) {
            return $result->num_rows > 0;
        }

        return false;
    }

    /**
     * @param array{
     *     studiengang: int,
     *     degreelevel: int,
     *     specialisation: string,
     *     aol: int,
     *     ansprechpartner: string,
     *     ansprechpartner_mail: string
     * } $data
     * @return bool
     */
    public function insertStudiengang(array $data): bool
    {
        $query = "INSERT INTO modules__studiengang SET 
        studiengang = ?, 
        degreelevel = ?, 
        specialisation = ?, 
        aol = ?, 
        ansprechpartner = ?, 
        ansprechpartner_mail = ?";

        $result = $this->db->execute_query($query, [
           $data['studiengang'],
           $data['degreelevel'],
           $data['specialisation'],
           $data['aol'],
           $data['ansprechpartner'],
           $data['ansprechpartner_mail']
        ]);

        return $result === true;
    }

    /**
     * @param int $id
     * @param array{
     *     specialisation: int,
     *     aol: int,
     *     ansprechpartner: string,
     *     ansprechpartner_mail: string
     * } $data
     * @return bool
     */
    public function updateStudiengang(int $id, array $data): bool
    {
        $query = "UPDATE modules__studiengang SET 
        specialisation = ?, 
        aol = ?, 
        ansprechpartner = ?, 
        ansprechpartner_mail = ? 
        WHERE id = ?";

        $result =  $this->db->execute_query($query, [
            $data['specialisation'],
            $data['aol'],
            $data['ansprechpartner'],
            $data['ansprechpartner_mail'],
            $id
        ]);

        return $result === true;
    }

    /**
     * @param int $id
     * @return bool|mysqli_result
     */
    public function getActiveSpecializationByEditId(int $id): bool|mysqli_result
    {
        $query = "SELECT * FROM modules__specialization_mgmt WHERE active = 1 AND id = ?";
        return $this->db->execute_query($query, [$id]);
    }

    /**
     * @param array{
     *     specialisation: string,
     *     abbreviation: string,
     *     id?: int
     * } $data
     * @return bool|mysqli_result
     */
    public function saveSpecialization(array $data): bool|mysqli_result
    {
        if (!empty($data['id'])) {
            // UPDATE
            $query = "UPDATE modules__specialization_mgmt SET 
                    specialisation = ?, 
                    abbreviation = ? 
                  WHERE id = ?";
            return $this->db->execute_query($query, [
                $data['specialisation'],
                $data['abbreviation'],
                (int)$data['id']
            ]);
        } else {
            // INSERT
            $query = "INSERT INTO modules__specialization_mgmt 
                    (specialisation, abbreviation) 
                  VALUES (?, ?)";
            return $this->db->execute_query($query, [
                $data['specialisation'],
                $data['abbreviation']
            ]);
        }
    }

    /**
     * @param array<int> $ids
     * @return array<int, string>
     */
    public function getSpecialisationsByIds(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $query = "SELECT id, abbreviation FROM modules__specialization_mgmt WHERE id IN ($placeholders)";

        $result = $this->db->execute_query($query, array_values($ids));

        if (!$result instanceof \mysqli_result) {
            return [];
        }

        $abbrevs = [];

        while ($row = $result->fetch_assoc()) {
            $id = (int) $row['id'];
            $abbreviation = (string) $row['abbreviation'];
            $abbrevs[$id] = $abbreviation;
        }

        return $abbrevs;
    }

    /**
     * @param array<int> $ids
     * @return array<int, array<string, mixed>>
     */
    public function getCoursesByIds(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->execute_query("SELECT * FROM modules__courses WHERE id IN ($placeholders)", $ids);

        if (!$stmt instanceof \mysqli_result) {
            return [];
        }

        $courses = [];
        while ($row = $stmt->fetch_assoc()) {
            $courses[] = $row;
        }
        return $courses;
    }

    /**
     * @param array<int> $examIds
     * @return array<int, array<string, mixed>>
     */
    public function getExaminationsWithTypesAndProperties(array $examIds): array
    {

        if (empty($examIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($examIds), '?'));
        $stmt = $this->db->execute_query("SELECT * FROM modules__pruefung WHERE id IN ($placeholders)", $examIds);

        if (!$stmt instanceof \mysqli_result) {
            return [];
        }

        $exams = [];

        while ($exam = $stmt->fetch_assoc()) {
            $exam_type_id = (int)$exam['exam_type'];
            $type_stmt = $this->db->execute_query("SELECT * FROM modules__exam_type WHERE id = ?", [$exam_type_id]);
            $type_row = null;

            if ($type_stmt instanceof \mysqli_result) {
                $type_row = $type_stmt->fetch_assoc();
            }

            $exam['exam_type_name'] = $type_row['name'] ?? '-';

            $property_ids = array_filter(array_map('intval', explode(',', (string)$exam['property_ids'])));
            $properties = [];

            if (!empty($property_ids)) {
                $prop_placeholders = implode(',', array_fill(0, count($property_ids), '?'));
                $prop_stmt = $this->db->execute_query("SELECT * FROM modules__exam_properties WHERE id IN ($prop_placeholders)", $property_ids);

                if ($prop_stmt instanceof \mysqli_result) {
                    while ($prop = $prop_stmt->fetch_assoc()) {
                        $properties[] = $prop;
                    }
                }
            }

            $exam['properties'] = $properties;
            $exams[] = $exam;
        }

        return $exams;
    }

    /**
     * @return array<int, array{id: int, program_name: string}>
     */
    public function getAllPrograms(): array
    {
        $query = "SELECT s.id, s.name as program_name 
              FROM `modules__studiengang` a 
              JOIN studiengang s ON a.studiengang=s.id 
              WHERE a.active";
        $result = $this->db->execute_query($query);

        if (!$result instanceof \mysqli_result) {
            return [];
        }

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getActiveApplicationRounds(): array
    {
        $query = "SELECT * FROM modules__application_round WHERE active ORDER BY timelimit";
        $result = $this->db->execute_query($query);
        if (!$result instanceof \mysqli_result) {
            return [];
        }
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Retrieves all active chairs that have associated modules
     *
     * @return array<int, array{
     *     id: int,
     *     shortname: string
     * }> Numeric-indexed array of chair entries with ID and shortname
     */
    public function getAllChairs(): array
    {
        $query = "SELECT l.id, l.shortname 
              FROM lehrstuhl l 
              JOIN modules__module lm ON l.id=lm.lehrstuhl_id 
              WHERE l.active 
              ORDER BY l.deputat_req DESC, l.lrz";
        $result = $this->db->execute_query($query);
        if (!$result instanceof \mysqli_result) {
            return [];
        }
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Retrieves all active module numbers and their IDs
     *
     * @return array<int, array{id: int, modulnr: string}> Array of module entries with ID and module number
     */
    public function getAllModuleNumbers(): array
    {
        $query = "SELECT id, modulnr FROM modules__module where active";
        $result = $this->db->execute_query($query);
        if (!$result instanceof \mysqli_result) {
            return [];
        }
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Retrieves a study program entry by its ID
     *
     * @param int|string $id The ID of the study program entry
     * @return array<string, mixed>|null Associative array containing the study program entry data
     */
    public function getStudiengangEntryById(int|string $id): ?array
    {
        $query = "SELECT * FROM modules__studiengang_entries WHERE id = ?";
        $result = $this->db->execute_query($query, [$id]);
        if (!$result instanceof \mysqli_result) {
            return null;
        }
        return $result->fetch_assoc() ?: null;
    }
    /**
     * Retrieves a study program by its ID
     *
     * @param int|string $id The ID of the study program
     * @return array<string, mixed>|null Associative array containing the study program data
     */
    public function getStudiengangById(int|string $id): ?array
    {
        $query = "SELECT * FROM modules__studiengang WHERE id = ?";
        $result = $this->db->execute_query($query, [$id]);
        if (!$result instanceof \mysqli_result) {
            return null;
        }
        return $result->fetch_assoc() ?: null;
    }
    /**
     * @param int|string $id The program ID
     * @return array<string, mixed>|null Returns an associative array of program data
     */
    public function getProgramById(int|string $id): ?array
    {
        $query = "SELECT * FROM studiengang WHERE id = ?";
        $result = $this->db->execute_query($query, [$id]);
        if (!$result instanceof \mysqli_result) {
            return null;
        }
        return $result->fetch_assoc() ?: null;
    }

    //    public function query($query): mysqli_result|bool
    //    {
    //        return $this->db->query($query);
    //    }

}
