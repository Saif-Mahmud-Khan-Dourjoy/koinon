<?php

class PraktikumModel
{
    public function __construct(private readonly mysqli $db)
    {
    }

    // Fetch a single internship by ID
    public function getInternshipById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM internship WHERE active = 1 AND id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getInternshipForEmail(int $id): ?array
    {
        $query = "SELECT id, vorname, name, startdatum, enddatum, begruendung, taetigkeiten, token, tum_email FROM internship WHERE id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_assoc();
        $stmt->close();
        return $data;
    }

    public function insertOrUpdateInternship($type, $fields, $where = ''): int|string
    {
        $field_list = implode(', ', array_keys($fields));
        $value_list = "'" . implode("', '", array_map($this->db->real_escape_string(...), $fields)) . "'";
        $update_list = implode(', ', array_map(fn ($key, $value) => "$key='" . $this->db->real_escape_string($value) . "'", array_keys($fields), $fields));

        $query = $type === 'INSERT INTO'
            ? "$type internship ($field_list) VALUES ($value_list)"
            : "$type internship SET $update_list $where";

        $this->db->execute_query($query);

        return $type === 'INSERT INTO' ? $this->db->insert_id : $this->db->affected_rows;
    }

    public function fetchConfigEmail(string $position): ?string
    {
        $result = getSchoolContactEmail($position);
        return $result['email'] ?? null;
    }

    // Soft delete an internship by ID
    public function deleteInternship(int $id): bool
    {
        $query = "UPDATE internship SET active = 0 WHERE id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    // Fetch semesters
    public function getSemesters(): array
    {
        global $db;

        $query = " SELECT * FROM semester WHERE active=1";

        $semester_req = $db->execute_query($query);

        $semester[0] = vars('preselect_option');
        while ($st = $semester_req->fetch_assoc()) {
            $semester[$st['semesterid']] = $st['title'];
        }
        return $semester;
    }

    // Fetch programs
    public function getPrograms(): array
    {
        global $db;
        $studiengang_req = $db->execute_query("SELECT * FROM studiengang WHERE active = 1");
        $program[0] = vars('program');
        while ($studiengang_tmp = $studiengang_req->fetch_assoc()) {
            $program[$studiengang_tmp['id']] = $studiengang_tmp['name'];
        }
        return $program;
    }

    // Fetch internship fields
    public function getInternshipFields(): array
    {
        global $db;
        $field_req = $db->execute_query("SELECT * FROM internship__fields WHERE active = 1");
        $field = [0 => vars('all_fields')];
        while ($field_query = $field_req->fetch_assoc()) {
            $field[$field_query['id']] = $field_query['field_name'];
        }
        $field[-1] = vars('other_bereich');
        return $field;
    }
    // Fetch internship fields based on 'short' from selected study course
    public function getInternshipFieldsByShort(string $short, string $lang = 'de'): array
    {
        global $db;

        $fieldColumn = ($lang === 'en') ? 'field_name_en' : 'field_name';

        $stmt = $db->prepare("SELECT id, $fieldColumn AS field_name FROM internship__fields WHERE active = 1 AND `short` = ?");
        $stmt->bind_param("s", $short);
        $stmt->execute();
        $result = $stmt->get_result();

        $fields = [0 => vars('all_fields')];

        while ($row = $result->fetch_assoc()) {
            $fields[$row['id']] = $row['field_name'] ?: ''; // Show empty if missing
        }

        $fields[-1] = vars('other_bereich');
        return $fields;
    }

    // Fetch student studies based on matriculation
    public function fetchStudiesByKennzahl($kennzahl): array
    {
        // Convert single value to array if needed
        $kennzahlen = is_array($kennzahl) ? $kennzahl : [$kennzahl];

        // Create placeholders and prepare parameters
        $placeholders = implode(',', array_fill(0, count($kennzahlen), '?'));
        $sql = "SELECT * FROM studiengang WHERE kennzahl IN ($placeholders)";

        $query = $this->db->execute_query($sql, $kennzahlen);
        $studies = [vars('preselect_option')];
        while ($row = $query->fetch_assoc()) {
            $studies[$row['short']] = $row['name'];
        }
        return $studies;
    }

    public function getStudiengangIdByShort(string $short): ?int
    {
        global $db;

        $query = "SELECT id FROM studiengang WHERE short = ? LIMIT 1";
        $result = $db->execute_query($query, [$short]);

        if ($row = $result->fetch_assoc()) {
            return (int) $row['id'];
        }

        return null;
    }

    // Fetch seminar options
    public function getSeminarOptions(): array
    {
        return [
            1 => vars('begleitend'),
            2 => vars('kompakt')
        ];
    }

    // Fetch "Other Field ID"
    public function getOtherFieldId(): int
    {
        return -1; // Static unique ID for "Other"
    }

    public function getStudentByMatriculation(string $matriculation): ?array
    {
        $result = get_data_by_matriculation_with_study_check($matriculation);

        return $result !== false ? $result : null;
    }

    public function updateInternshipStatus(int $id, array $data): void
    {
        $fields = [];
        foreach ($data as $key => $value) {
            $fields[] = $key . "='" . $this->db->real_escape_string($value) . "'";
        }

        $fieldsString = implode(", ", $fields);
        $query = "UPDATE internship SET $fieldsString WHERE active = 1 AND id = ?";
        $this->db->execute_query($query, [$id]);

    }
    public function storeUploadedFile(int $id, string $fileName): bool
    {
        $query = "UPDATE internship SET approval_file = ? 
              WHERE id = ? AND active = 1";
        $this->db->execute_query($query, [$fileName, $id]);

        return $this->db->affected_rows > 0;
    }
    public function storeCompletedFile(int $id, string $fileName): bool
    {
        $query = "UPDATE internship SET certificate_file = ? 
              WHERE id = ? AND active = 1";
        $this->db->execute_query($query, [$fileName, $id]);

        return $this->db->affected_rows > 0;
    }

    public function getInternships($filters, $show, $matrikel = ''): mysqli_result|bool
    {
        global $db;
        $whereStatement = $filters['type'] . $filters['status'] . $filters['program'] . $filters['semester'];
        if ($show == 'ongoing') {
            $query = "SELECT * FROM internship WHERE active=1 AND status != 5 " . $whereStatement;
        } else {
            $baseQuery = "SELECT * FROM internship WHERE active=1 AND status = 5 " . $whereStatement;

            // Filter by matrikelnummer
            if (!empty($matrikel)) {
                $conditionalQuery = " AND matrikelnummer = '$matrikel'";
            } else {
                $conditionalQuery = "";
            }

            // combining base query with conditions
            $query = $baseQuery . $conditionalQuery;
        }

        return $db->execute_query($query);
    }

    public function getStudiengangById(int $id): ?array
    {
        global $db;
        $id = $db->real_escape_string((string)$id);
        $query = "SELECT * FROM studiengang WHERE id = ? LIMIT 1";
        $result = $db->execute_query($query, [$id]);

        if ($result && $result->num_rows > 0) {
            return $result->fetch_assoc();
        }

        return null;
    }
    public function getTotalInternshipWeeksByMatrikel(string $matrikel): int
    {
        global $db;
        $stmt = $db->prepare("SELECT SUM(woche) as total_weeks FROM internship WHERE matrikelnummer = ? AND active");
        $stmt->bind_param("s", $matrikel);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();

        return (int)($result['total_weeks'] ?? 0);
    }

}
