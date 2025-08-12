<?php

namespace koinon\core_infrastructure\models;

use mysqli;
use mysqli_result;

readonly class LehrstuehleModel
{
    public function __construct(private mysqli $db)
    {
    }

    /**
    * @param int|null $limit
    * @param int|null $offset
    */
    public function getActiveLehrstuhlList(?int $limit = null, ?int $offset = null): bool|mysqli_result
    {
        $sql = "
    SELECT 
        l.id, 
        l.lrz, 
        l.web, 
           l.name, 
        CONCAT(u.lastname, ', ', u.firstname) AS leitung, 
        u.username AS username, 
        d.title AS department,
        l.tumonline_orgid
    FROM 
        lehrstuhl l
    LEFT JOIN 
        user u ON l.leitung_id = u.id
    LEFT JOIN 
        department d ON l.department = d.id
    WHERE 
        l.active
    ORDER BY 
        l.lrz
    ";

        $params = [];
        if ($limit !== null) {
            $sql .= " LIMIT ? OFFSET ?";
            $params[] = (int)$limit;
            $params[] = (int)($offset ?? 0);
        }

        return $this->db->execute_query($sql, $params);
    }

    /**
     * @param int $department_id
     * @return bool|array<string, mixed>|null
     */

    public function getDepartmentById(int $department_id): bool|array|null
    {
        $sql = "SELECT * FROM department WHERE id = ?";

        $stmt = $this->db->prepare($sql);
        if ($stmt !== false) {
            $stmt->bind_param("i", $department_id);
            $stmt->execute();

            $result = $stmt->get_result();
            if ($result !== false) {
                return $result->fetch_assoc();
            }
        }
        return false;
    }


    public function countActiveChairsByDepartmentId(int $department_id): int|false
    {
        $sql = "SELECT * FROM lehrstuhl WHERE department = ? AND active";

        $stmt = $this->db->prepare($sql);
        if ($stmt !== false) {
            $stmt->bind_param("i", $department_id);
            $stmt->execute();

            $result = $stmt->get_result();
            if ($result !== false) {
                $row =  $result->num_rows;
                return (int)$row;
            }
        }
        return false;
    }

    /**
     * @return int Number of active chairs
     */
    public function countActiveChairs(): int
    {
        $sql = "SELECT COUNT(*) AS total FROM lehrstuhl WHERE active = 1";

        $result = $this->db->execute_query($sql);
        $row = $result->fetch_assoc();

        return (int)($row['total'] ?? 0);
    }



    public function deactivateDepartmentById(int $department_id): bool
    {
        $sql = "UPDATE department SET active = 0 WHERE id = ?";

        $stmt = $this->db->prepare($sql);
        if ($stmt !== false) {
            $stmt->bind_param("i", $department_id);

            return $stmt->execute();
        }
        return false;
    }

    public function getActiveDepartmentById(int $department_id): false|mysqli_result
    {
        $sql = "SELECT * FROM department WHERE id = ? AND active";

        $stmt = $this->db->prepare($sql);
        if ($stmt !== false) {
            $stmt->bind_param("i", $department_id);
            $stmt->execute();
            return $stmt->get_result();
        }
        return false;
    }


    public function getAllActiveSchools(): bool|mysqli_result
    {
        $sql = "SELECT id, name FROM school_mgmt WHERE active = 1";

        return $this->db->execute_query($sql);
    }

    /**
     * @param array{
     *   db: array{
     *     title: string,
     *     title_short: string,
     *     tumonline_orgid: string,
     *     internal?: array<int, int|string>,
     *     org_id: int,
     *     school_id: int,
     *     edit_dep?: int
     *   }
     * } $request
     */
    public function saveDepartment(array $request): void
    {
        $is_update = isset($request['db']['edit_dep']) && (int)$request['db']['edit_dep'] > 0;
        $db = $request['db'];

        // Ensure checkbox value is set (if not selected, set to 0)
        $internal = isset($db['internal'][0]) ? (int)$db['internal'][0] : 0;

        if ($is_update) {
            $sql = "
            UPDATE department SET
                title = ?,
                title_short = ?,
                tumonline = ?,
                internal = ?,
                org_id = ?,
                school_id = ?
            WHERE id = ?
        ";

            $stmt = $this->db->prepare($sql);
            if ($stmt !== false) {
                $edit_dep = $db['edit_dep'] ?? 0;

                $stmt->bind_param(
                    "sssisii",
                    $db['title'],
                    $db['title_short'],
                    $db['tumonline_orgid'],
                    $internal,
                    $db['org_id'],
                    $db['school_id'],
                    $edit_dep
                );
            }
        } else {
            $sql = "
            INSERT INTO department (
                title,
                title_short,
                tumonline,
                internal,
                org_id,
                school_id
            ) VALUES (?, ?, ?, ?, ?, ?)
        ";

            $stmt = $this->db->prepare($sql);
            if ($stmt !== false) {
                $stmt->bind_param(
                    "sssisi",
                    $db['title'],
                    $db['title_short'],
                    $db['tumonline_orgid'],
                    $internal,
                    $db['org_id'],
                    $db['school_id']
                );
            }
        }
        if ($stmt !== false) {
            $stmt->execute();
            $stmt->close();
        }
    }

    /**
    * @param int|null $limit
    * @param int|null $offset
    * @return mysqli_result
    */
    public function getAllActiveDepartments(?int $limit = null, ?int $offset = null): mysqli_result|bool
    {
        $sql = "SELECT * FROM department WHERE active";

        $params = [];
        if ($limit !== null) {
            $sql .= " LIMIT ? OFFSET ?";
            $params[] = (int)$limit;
            $params[] = (int)($offset ?? 0);
        }

        return $this->db->execute_query($sql, $params);
    }

    public function countAllActiveDepartments(): int
    {
        $sql = "SELECT COUNT(*) AS total FROM department WHERE active";

        $result = $this->db->execute_query($sql);

        if (!$result) {
            return 0;
        }

        $row = $result->fetch_assoc();
        return (int)($row['total'] ?? 0);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getLehrstuhlById(int $id): ?array
    {
        $sql = "SELECT * FROM lehrstuhl WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        if ($stmt === false) {
            return null;
        }

        $stmt->bind_param("i", $id);
        $stmt->execute();

        $result = $stmt->get_result();
        if ($result === false || $result->num_rows === 0) {
            return null;
        }

        $row = $result->fetch_assoc();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getUserOrgById(int $userId): ?array
    {
        $sql = "SELECT org FROM user WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        if ($stmt === false) {
            return null;
        }
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result === false || $result->num_rows === 0) {
            return null;
        }

        $row = $result->fetch_assoc();
        return is_array($row) ? $row : null;
    }


    public function deactivateLehrstuhl(int $lehrstuhlId, string $comment): bool
    {
        $sql = "UPDATE lehrstuhl SET active = 0, lrz = NULL, comment = ? WHERE id = ?";
        $stmt = $this->db->prepare($sql);

        if ($stmt !== false) {
            $stmt->bind_param("si", $comment, $lehrstuhlId);
            $stmt->execute();
            $stmt->close();
        }
        return false;
    }

    public function getActiveLehrstuhlById(int $id): false|mysqli_result
    {
        $sql = "SELECT * FROM lehrstuhl WHERE id = ? AND active";
        $stmt = $this->db->prepare($sql);
        if ($stmt === false) {
            return false;
        }

        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result();
    }

    public function getRotationIdByLehrstuhlId(int $lehrstuhl_id): false|mysqli_result
    {
        $sql = "SELECT rotation_id FROM rotation__assigned WHERE lehrstuhl_id = ?";
        $stmt = $this->db->prepare($sql);

        if ($stmt === false) {
            return false;
        }

        $stmt->bind_param("i", $lehrstuhl_id);
        $stmt->execute();
        return $stmt->get_result();
    }

    public function getUserById(int $user_id): false|mysqli_result
    {
        $sql = "SELECT id, username, lastname, firstname FROM user WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        if ($stmt === false) {
            return false;
        }
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        return $stmt->get_result();
    }

    public function getLehrstuhlByWeb(string $web): false|mysqli_result
    {
        $sql = "SELECT id, name FROM lehrstuhl WHERE web = ?";
        $stmt = $this->db->prepare($sql);
        if ($stmt === false) {
            return false;
        }
        $stmt->bind_param("s", $web);
        $stmt->execute();
        return $stmt->get_result();
    }

    public function getActiveLehrstuhlWithKennzahlenReq(): mysqli_result|bool
    {
        $sql = "SELECT id, name FROM lehrstuhl WHERE active AND kennzahlen_req";
        return $this->db->execute_query($sql);
    }

    public function getActiveRotationLists(): mysqli_result|bool
    {
        $sql = "SELECT * FROM rotation__lists WHERE active";
        return $this->db->execute_query($sql);
    }

    public function commit(): void
    {
        $this->db->commit();
    }

    public function beginTransaction(): void
    {
        $this->db->begin_transaction();
    }

    public function rollback(): void
    {
        $this->db->rollback();
    }

    public function getInsertId(): int
    {
        return (int) $this->db->insert_id;
    }

    public function checkLrzExists(string $lrz): ?int
    {
        $sql = "SELECT id FROM lehrstuhl WHERE lrz = ?";
        $stmt = $this->db->prepare($sql);

        if ($stmt === false) {
            return null;
        }

        $stmt->bind_param("s", $lrz);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result !== false ? $result->fetch_assoc() : null;

        return isset($data['id']) ? (int) $data['id'] : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function saveLehrstuhl(array $data, bool $isUpdate, ?int $editId = null): bool
    {
        if (empty($data)) {
            return false;
        }

        if ($isUpdate && $editId === null) {
            return false; // You must provide editId for update
        }

        $columns = array_keys($data);
        $placeholders = array_map(fn ($col) => "$col = ?", $columns);
        $sql = $isUpdate
            ? "UPDATE lehrstuhl SET " . implode(', ', $placeholders) . " WHERE id = ?"
            : "INSERT INTO lehrstuhl SET " . implode(', ', $placeholders);

        $values = array_values($data);
        if ($isUpdate) {
            $values[] = $editId; // Add ID to end for WHERE clause
        }

        $stmt = $this->db->prepare($sql);
        if ($stmt === false) {
            return false; // Preparation failed
        }

        return $stmt->execute($values);
    }

    public function deleteRotationAssigned(int $lehrstuhlId): void
    {
        $sql = "DELETE FROM rotation__assigned WHERE lehrstuhl_id = ?";
        $stmt = $this->db->prepare($sql);
        if ($stmt !== false) {
            $stmt->bind_param("i", $lehrstuhlId);
            $stmt->execute();
        }
    }

    /**
     * @param int $lehrstuhlId
     * @param int[] $rotationIds
     */
    public function insertRotationAssigned(int $lehrstuhlId, array $rotationIds): void
    {
        if (empty($rotationIds)) {
            return;
        }

        // Create placeholders and parameter types
        $placeholders = [];
        $types = str_repeat('ii', count($rotationIds)); // 'ii' for each pair (lehrstuhl_id, rotation_id)
        $params = [];

        foreach ($rotationIds as $rid) {
            $placeholders[] = "(?, ?)";
            $params[] = $lehrstuhlId;
            $params[] = $rid;
        }

        $sql = "INSERT INTO rotation__assigned (lehrstuhl_id, rotation_id) VALUES " .
            implode(", ", $placeholders);

        $this->db->execute_query($sql, $params);

        while ($this->db->next_result()) {
            if (!$this->db->more_results()) {
                break;
            }
        }

    }

    /**
     * @param int $view
    * @param int|null $limit
    * @param int|null $offset
    */
    public function getActiveLehrstuhlByDepartment(int $view, ?int $limit = null, ?int $offset = null): false|mysqli_result
    {
        $sql = "SELECT l.id,l.lrz,l.name,CONCAT(u.lastname,', ',u.firstname) as leitung FROM lehrstuhl l LEFT JOIN user u ON l.leitung_id=u.id WHERE l.active AND l.department= ? ORDER BY l.lrz ";

        $params = [$view];
        $types = "i";

        if ($limit !== null) {
            $sql .= " LIMIT ? OFFSET ?";
            $params[] = (int)$limit;
            $params[] = (int)($offset ?? 0);
            $types .= "ii";
        }
        $stmt = $this->db->prepare($sql);
        if ($stmt === false) {
            return false;
        }
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        return $stmt->get_result();
    }

    /**
 * @param int $view
 * @return int
 */
    public function countActiveLehrstuhlTotalByDepartment(int $view): int
    {
        $sql = "SELECT COUNT(*) AS total FROM lehrstuhl WHERE active = 1 AND department = ?";
        $result = $this->db->execute_query($sql, [$view]);

        if (!$result) {
            return 0;
        }

        $row = $result->fetch_assoc();
        return (int)($row['total'] ?? 0);
    }
}
