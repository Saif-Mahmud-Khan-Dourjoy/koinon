<?php

namespace koinon\core_infrastructure\models;

use koinon\models\common\study_program\Studiengang;
use koinon\models\common\study_program\StudiengangBuendel;
use koinon\models\common\user\Organization;
use mysqli;
use mysqli_result;

readonly class StudyprogramsModel
{
    public function __construct(private mysqli $db)
    {
    }

    /**
     * @return array<int, array<string, int|string|null>>
     */
    public function getActiveSchools(): array
    {
        $query = "SELECT id, name FROM school_mgmt WHERE active = 1";
        $result = $this->db->execute_query($query);

        if ($result instanceof mysqli_result && $result->num_rows > 0) {
            return $result->fetch_all(MYSQLI_ASSOC);
        }

        return [];
    }

    /**
     * @param string|int|null $id
     * @return StudiengangBuendel|null
     */
    public function getBuendeslById(string|int|null $id): ?StudiengangBuendel
    {
        $stmt = $this->db->prepare("SELECT id, title, tumonline_id, org_id, school_id, active 
            FROM studiengang_buendel WHERE id = ?");

        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('s', $id);
        $stmt->execute();
        $result = $stmt->get_result();

        if (!($result instanceof mysqli_result)) {
            $stmt->close();
            return null;
        }

        $row = $result->fetch_assoc();
        $stmt->close();

        if (!$row) {
            return null;
        }

        return StudiengangBuendel::fromStudiengangBuendelRow($row);
    }


    public function getAssignedProgramsCount(int|string|null $buendelId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS cnt FROM studiengang WHERE buendel = ? AND active = 1"
        );

        if (!$stmt) {
            return 0;
        }

        $stmt->bind_param('s', $buendelId);
        $stmt->execute();
        $result = $stmt->get_result();

        if (!($result instanceof mysqli_result)) {
            $stmt->close();
            return 0;
        }

        $row = $result->fetch_assoc();
        $stmt->close();

        return isset($row['cnt']) ? (int)$row['cnt'] : 0;
    }

    public function deactivateBuendel(int|string|null $buendelId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE studiengang_buendel SET active = 0 WHERE id = ?"
        );
        if (!$stmt) {
            return false;
        }

        $stmt->bind_param('i', $buendelId);
        $success = $stmt->execute();
        $stmt->close();

        return $success;
    }

    /**
     * Creates or updates a Studiengang bundle
     *
     * @param array{
     *     edit_buendel?: string|int,
     *     title: string,
     *     org_num: string|int,
     *     org_id: string,
     *     school_id: string|int|null
     * } $data
     * @return bool Returns true on success, false on failure
     */
    public function saveStudiengangBuendel(array $data): bool
    {
        if (!empty($data['edit_buendel']) && (int)$data['edit_buendel'] > 0) {
            // Update existing bundle
            $stmt = $this->db->prepare(
                "UPDATE studiengang_buendel 
                 SET title = ?, 
                     tumonline_id = ?, 
                     org_id = ?, 
                     school_id = ?
                 WHERE id = ?"
            );

            if (!$stmt) {
                return false;
            }

            $id = (int)$data['edit_buendel'];
            $stmt->bind_param(
                'sissi',
                $data['title'],
                $data['org_num'],
                $data['org_id'],
                $data['school_id'],
                $id
            );
        } else {
            // Insert new bundle
            $stmt = $this->db->prepare(
                "INSERT INTO studiengang_buendel 
                 (title, tumonline_id, org_id, school_id) 
                 VALUES (?, ?, ?, ?)"
            );

            if (!$stmt) {
                return false;
            }

            $stmt->bind_param(
                'siss',
                $data['title'],
                $data['org_num'],
                $data['org_id'],
                $data['school_id']
            );
        }

        $success = $stmt->execute();
        $stmt->close();

        return $success;
    }

    public function getProgramlById(string|int|null $id): ?Studiengang
    {
        $stmt = $this->db->prepare("SELECT *
            FROM studiengang WHERE id = ?");

        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('s', $id);
        $stmt->execute();
        $result = $stmt->get_result();

        if (!($result instanceof mysqli_result)) {
            $stmt->close();
            return null;
        }

        $row = $result->fetch_assoc();
        $stmt->close();

        if (!$row) {
            return null;
        }
        return new Studiengang(
            id: (int)$row['id'],
            name: (string)$row['name'],
            short: (string)$row['short'],
            pruefberechtigte: (string)$row['pruefberechtigte'],
            last_sync: isset($row['last_sync']) ? db_date((string)$row['last_sync']) : null,
            kennzahl: (int)$row['kennzahl'],
            tumonline_id: (int)$row['tumonline_id'],
            organization: new Organization((string)$row['org_id']),
            buendel: (int)$row['buendel'],
            degree: (int)$row['degree']
        );



    }

    public function deactivateProgram(int|string|null $buendelId, string $name, string $short): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE studiengang SET active = 0, name = ?, short = ? WHERE id = ?"
        );
        if (!$stmt) {
            return false;
        }

        $var1 = $name . $buendelId;
        $var2 = $short . $buendelId;
        $stmt->bind_param('ssi', $var1, $var2, $buendelId);
        $success = $stmt->execute();
        $stmt->close();

        return $success;
    }


    /**
     * @param int|null $limit
     * @param int|null $offset
     * @return array<int, StudiengangBuendel>
     */
    public function getAllBuendels(?int $limit = null, ?int $offset = null): array
    {
        // return StudiengangBuendel::fetchAllOrderedByOrgWithLimit();

        $params = [];
        $sql = "SELECT * FROM studiengang_buendel WHERE active = 1 ORDER BY org_id ASC";

        if ($limit !== null) {
            $sql .= " LIMIT ? OFFSET ?";
            $params[] = (int)$limit;
            $params[] = (int)($offset ?? 0);
        }

        $query_result = $this->db->execute_query($sql, $params);

        $result = [];
        while ($row = $query_result->fetch_assoc()) {
            $studiengang = StudiengangBuendel::fromStudiengangBuendelRow($row);
            if ($studiengang !== null) {
                $result[$studiengang->id] = $studiengang;
            }
        }

        return $result;
    }


    /**
     * @return int
     */
    public function countActiveStudiengangBuendel(): int
    {
        $sql = "SELECT COUNT(*) AS total FROM studiengang_buendel WHERE active = 1";
        $result = $this->db->execute_query($sql);

        if (!$result) {
            return 0;
        }

        $row = $result->fetch_assoc();
        return (int)($row['total'] ?? 0);
    }


    /**
     * @return array<int, string>
     */
    public function getOrgSeletionsBuendel(): array
    {
        return StudiengangBuendel::selections();
    }

    public function getOrgIDById(int $id): string
    {
        return (string)Studiengang::getOrgIDById($id);
    }


    /**
     * Updates or creates a study program and manages related lehrstuhl entries
     *
     * @param array{
     *     edit_program?: int,
     *     name: string,
     *     short: string,
     *     pruefberechtigte: string,
     *     kennzahl: string|int,
     *     org_id: string,
     *     org_num: string|int,
     *     buendel: string|int,
     *     degree: string|int
     * } $data
     * @return bool Returns true on success, false on failure
     * comment: add entry to studiengang and lehrstual if not exist,
     * edit studiengang if no change in orgid, change lehrstul if orgid change,
     * if orgid still has other connection in studiengang then crerat new entry in lehrstul,
     * if the same lehrstul with the same orgid exist insert ignore is used
     */
    public function saveStudiengang(array $data): bool
    {
        $isUpdate = !empty($data['edit_program']) && (int)$data['edit_program'] > 0;

        if ($isUpdate) {
            $old_org_id = $this->getOrgIDById((int)$data['edit_program']);
            if ($old_org_id && $old_org_id !== $data['org_id']) {
                $this->updateLehrstuhl($data['org_id'], $data['org_num'], $data['name'], $old_org_id);
            }
            $stmt = $this->db->prepare(
                "UPDATE studiengang SET 
                name = ?, 
                short = ?,
                pruefberechtigte = ?,
                kennzahl = ?,
                org_id = ?,
                tumonline_id = ?,
                buendel = ?,
                degree = ?
            WHERE id = ?"
            );

            if (!$stmt) {
                return false;
            }

            $id = (int)$data['edit_program'];
            $stmt->bind_param(
                'sssissssi',
                $data['name'],
                $data['short'],
                $data['pruefberechtigte'],
                $data['kennzahl'],
                $data['org_id'],
                $data['org_num'],
                $data['buendel'],
                $data['degree'],
                $id
            );
        } else {
            $this->createLehrstuhl($data['org_id'], $data['org_num'], $data['name']);

            $stmt = $this->db->prepare(
                "INSERT  INTO studiengang 
            (name, short, pruefberechtigte, kennzahl, org_id, tumonline_id, buendel, degree) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );

            if (!$stmt) {
                return false;
            }

            $stmt->bind_param(
                'sssisiss',
                $data['name'],
                $data['short'],
                $data['pruefberechtigte'],
                $data['kennzahl'],
                $data['org_id'],
                $data['org_num'],
                $data['buendel'],
                $data['degree']
            );
        }

        $success = $stmt->execute();
        $stmt->close();

        if (!$success) {
            return false;
        }



        return true;
    }


    /**
     * Update existing lehrstuhl entry
     */
    private function updateLehrstuhl(string $newOrgId, string|int $orgNum, string $name, string $oldOrgId): void
    {
        $isMorethanOneStudiengang = $this->numberOfStudiengang($oldOrgId);
        if ($isMorethanOneStudiengang == 1) {
            $stmt = $this->db->prepare(
                'UPDATE lehrstuhl SET
                        active = 0,
                        lrz = ?,
                        tumonline_orgid = ?,
                        name = ?,
                        shortname = "Student"
                        WHERE lrz = ?'
            );

            if ($stmt) {
                $fakeName = "Fake Lehrstuhl für " . $name;
                $stmt->bind_param('siss', $newOrgId, $orgNum, $fakeName, $oldOrgId);
                $stmt->execute();
                $stmt->close();
            }
        } else {


            $this->createLehrstuhl($newOrgId, $orgNum, $name);
        }

    }

    /**
     * Create new lehrstuhl entry
     */
    private function createLehrstuhl(string $orgId, string|int $orgNum, string $name): void
    {

        // Get or create department
        $departmentId = $this->getOrCreateDepartment();
        if (!$departmentId) {
            return;
        }

        $stmt = $this->db->prepare(
            'INSERT IGNORE INTO lehrstuhl 
        (active, lrz, tumonline_orgid, department, name, shortname) 
        VALUES(0, ?, ?, ?, ?, "Student")'
        );

        if ($stmt) {
            $fakeName = "Fake Lehrstuhl für " . $name;
            $stmt->bind_param('ssis', $orgId, $orgNum, $departmentId, $fakeName);
            $stmt->execute();
            $stmt->close();
        }
    }

    /**
     * Get existing department ID or create new one
     */
    private function getOrCreateDepartment(): ?int
    {
        $stmt = $this->db->prepare('SELECT id FROM department WHERE title = "Study programs"');
        if (!$stmt) {
            return null;
        }

        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();

        if ($result === false) {
            return null;
        }

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if ($row === false || !isset($row['id'])) {
                return null;
            }
            return (int)$row['id'];
        }

        $stmt = $this->db->prepare('INSERT INTO department (active, title, title_short) VALUES(0, "Study programs", "SP")');
        if (!$stmt) {
            return null;
        }

        $stmt->execute();
        $departmentId = (int)$this->db->insert_id;
        $stmt->close();

        return $departmentId;
    }


    /**
     * Get all active study programs with their examiner count
     * @param int|null $limit
     * @param int|null $offset
     * @return array<int, array<string, mixed>> Array of study programs with examiner counts
     */
    public function getAllActiveStudyPrograms(?int $limit = null, ?int $offset = null): array
    {
        $params = [];
        $query = "SELECT s.*, COUNT(p.user_id) as pruefberechtigte_count 
              FROM studiengang s 
              LEFT JOIN lehre__pruefberechtigte p ON s.id=p.studiengang_id 
              WHERE s.active 
              GROUP BY s.id, s.name, s.kennzahl, s.active 
              ORDER BY s.kennzahl ASC";

        if ($limit !== null) {
            $query .= " LIMIT ? OFFSET ?";
            $params[] = (int)$limit;
            $params[] = (int)($offset ?? 0);
        }
        $result = $this->db->execute_query($query, $params);

        if (!($result instanceof mysqli_result)) {
            return [];
        }

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function countAllActiveStudyPrograms(): int
    {
        $sql = "SELECT COUNT(*) AS total FROM studiengang WHERE active = 1";
        $countResult = $this->db->execute_query($sql);
        $row = $countResult?->fetch_assoc();
        $total = (int)($row['total'] ?? 0);

        return $total;
    }

    private function numberOfStudiengang(string $oldOrgId): int
    {
        return Studiengang::getCountStudyProgramByOrgID($oldOrgId);
    }


    public function findNameorShort(string $name, string $colum, int $id): bool
    {
        return Studiengang::findNameorShort($name, $id, $colum);
    }
}
