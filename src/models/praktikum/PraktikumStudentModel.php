<?php

class PraktikumStudentModel
{
    public function __construct(private readonly mysqli $db)
    {
    }

    public function getInternshipDetails($matrikel, $detailsId): false|array|null
    {
        $sql = "SELECT * FROM internship WHERE active AND matrikelnummer=? AND id=?";

        $query = $this->db->execute_query($sql, [$matrikel, $detailsId]);

        return $query->num_rows == 1 ? $query->fetch_assoc() : null;
    }

    public function getInternshipById(int $id, int $matrikel): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM internship WHERE active = 1 AND matrikelnummer = ? AND id = ?");
        $stmt->bind_param("ii", $matrikel, $id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc() ?: null;
    }

    public function deleteInternshipById(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE internship SET active = 0 WHERE id = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    public function updateInternshipStatus(int $id, int $status): bool
    {
        $stmt = $this->db->prepare("UPDATE internship SET status = ? WHERE id = ?");
        $stmt->bind_param("ii", $status, $id);
        return $stmt->execute();
    }

    public function getPrograms(): array
    {
        global $db;
        $studiengang_req = $db->execute_query("SELECT * FROM studiengang WHERE active = 1");
        $program[0] = vars('preselect_option');
        while ($studiengang_tmp = $studiengang_req->fetch_assoc()) {
            $program[$studiengang_tmp['id']] = $studiengang_tmp['name'];
        }
        return $program;
    }

    public function getSemester(): array
    {
        global $db;
        $semester_req = $db->execute_query(" SELECT * FROM semester  WHERE active=1");
        $semester[0] = vars('preselect_option');
        while ($st = $semester_req->fetch_assoc()) {
            $semester[$st['semesterid']] = $st['title'];
        }
        return $semester;
    }

    public function getFields(): array
    {
        global $db;
        $fieldReq = $db->execute_query("SELECT * FROM internship__fields WHERE active = 1");
        while ($fieldQuery = $fieldReq->fetch_assoc()) {
            $fields[$fieldQuery['id']] = $fieldQuery['field_name'];
        }
        $fields[-1] = vars('other_bereich'); // Unique ID for 'Other' option

        return $fields;
    }

    public function getSeminarOptions(): array
    {
        return [
            1 => vars('begleitend'),
            2 => vars('kompakt')
        ];
    }

    public function insertOrUpdateInternship($type, $fields, $where = ''): int|string
    {
        // Prepare parameters and placeholders
        $params = [];

        if ($type === 'INSERT INTO') {
            // INSERT logic
            $fieldList = implode(', ', array_keys($fields));
            $placeholders = implode(', ', array_fill(0, count($fields), '?'));
            $sql = "$type internship ($fieldList) VALUES ($placeholders)";
            $params = array_values($fields);
        } else {
            // UPDATE logic
            $updateParts = [];
            foreach ($fields as $key => $value) {
                $updateParts[] = "$key = ?";
                $params[] = $value;
            }
            $updateList = implode(', ', $updateParts);
            $sql = "$type internship SET $updateList";
            $sql .= " $where";
        }


        $this->db->execute_query($sql, $params);

        return $type === 'INSERT INTO' ? $this->db->insert_id : $this->db->affected_rows;
    }

    public function fetchConfigEmail(string $position): ?string
    {
        $result = getSchoolContactEmail($position);
        return $result['email'] ?? null;
    }

    public function getInternshipForEmail(int $id): ?array
    {
        $query = "SELECT id, vorname, name, startdatum, enddatum, taetigkeiten, token FROM internship WHERE id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_assoc();
        $stmt->close();
        return $data;
    }

    public function getInternshipMain($show): bool|mysqli_result
    {
        global $db, $userdata;

        // Prepare query with parameter
        $statusCondition = $show === 'ongoing' ? "status != 5" : "status = 5";
        $sql = "SELECT * FROM internship WHERE matrikelnummer = ? AND active = 1 AND $statusCondition";


        return $db->execute_query($sql, [$userdata['matrikel']]);
    }

    // fetching student studies based on matriculation
    public function fetchStudiesByKennzahl($kennzahl): array
    {
        $kennzahlen = is_array($kennzahl) ? $kennzahl : [$kennzahl];

        // Create placeholders and prepare parameters
        $placeholders = implode(',', array_fill(0, count($kennzahlen), '?'));
        $sql = "SELECT * FROM studiengang WHERE kennzahl IN ($placeholders)";

        $query = $this->db->execute_query($sql, [$kennzahlen]);
        $studies = [vars('preselect_option')];
        while ($row = $query->fetch_assoc()) {
            $studies[$row['short']] = $row['name'];
        }
        return $studies;
    }

    // fetching internship fields based on 'short' from selected study course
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

    public function getStudiengangIdByShort(string $short): ?int
    {
        $short = $this->db->real_escape_string($short);
        $query = "SELECT id FROM studiengang WHERE short = ? LIMIT 1";
        $result = $this->db->execute_query($query, [$short]);

        if ($row = $result->fetch_assoc()) {
            return (int) $row['id'];
        }

        return null;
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
