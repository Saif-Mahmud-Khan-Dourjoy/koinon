<?php

namespace koinon\core_infrastructure\models;

use mysqli;
use mysqli_result;

readonly class AccountModel
{
    private string $url_lang;
    /**
     * @param array{id: int|string, username: string, contact_name?: string, contact_mail?: string} $userdata
     */
    public function __construct(private mysqli $db, private array $userdata)
    {
        global $url_lang;
        $this->url_lang = $url_lang;
    }


    public function updateEmailPreference(int $userId, string $instantEmail): bool
    {

        /** @noinspection SqlNoDataSourceInspection */
        $checkStmt = $this->db->prepare("SELECT id FROM user WHERE id = ?");
        if (!$checkStmt) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }
        $checkStmt->bind_param("i", $userId);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        if (!($result instanceof mysqli_result)) {
            return false;
        }
        if ($result->num_rows === 0) {
            return false;
        }

        /** @noinspection SqlNoDataSourceInspection */
        $updateStmt = $this->db->prepare("UPDATE user SET instant_email = ? WHERE id = ?");
        if (!$updateStmt) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }
        $updateStmt->bind_param("si", $instantEmail, $userId);
        $updateStmt->execute();


        return ($updateStmt->affected_rows > 0 || $updateStmt->error === "");
    }

    public function checkOrganizationAccess(int $orgId): bool
    {

        $org_check_req = "SELECT * FROM user__org 
                           WHERE active 
                           AND user_id='" . $this->userdata['id'] . "' 
                           AND org=?";

        $org_check_result = $this->db->execute_query($org_check_req, [$orgId]);
        if (!($org_check_result instanceof mysqli_result)) {
            return false;
        }
        return ($org_check_result->num_rows == 1);
    }


    public function updateLastUsedOrganization(int $time, int $orgId): void
    {

        $this->db->execute_query("UPDATE user__org 
                         SET last_used_ts=? 
                         WHERE active 
                         AND last_used 
                         AND user_id=?", [$time, $this->userdata['id']]);


        $this->db->execute_query("UPDATE user__org 
                         SET last_used=0 
                         WHERE active 
                         AND user_id=?", [$this->userdata['id']]);


        $this->db->execute_query("UPDATE user__org 
                         SET last_used=1 
                         WHERE active 
                         AND user_id=? 
                         AND org=?", [$this->userdata['id'], $orgId]);
    }

    /**
     * @return array<string, string|null>
     */

    public function getUserData(): array
    {
        return [
            'username' => $this->userdata['username'],
            'contact_name' => $this->userdata['contact_name'] ?? '',
            'contact_mail' => $this->userdata['contact_mail'] ?? ''
        ];
    }


    public function getEmailPreference(): int
    {
        $sql = "SELECT instant_email 
                FROM user 
                WHERE username = ?";
        $result = $this->db->execute_query($sql, [$this->userdata['username']]);
        if (!($result instanceof mysqli_result)) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }
        return (int)$result->fetch_column();
    }

    /**
     * @return array<string, mixed>
     */

    public function getUserOrganizations(): array
    {

        $org_req = "SELECT l.id, l.name, u.last_used, u.main, s.name as school_name
                   FROM user__org u
                   JOIN lehrstuhl l ON u.org=l.id
                   JOIN department d ON l.department=d.id
                   JOIN school_mgmt s ON d.school_id=s.id
                   WHERE u.active AND l.active AND u.user_id=?";

        $org_result = $this->db->execute_query($org_req, [$this->userdata['id']]);

        if (!($org_result instanceof mysqli_result)) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }
        if ($org_result->num_rows == 0) {
            $org_req = "SELECT l.id, l.name, u.last_used, u.main, '' as school_name 
                       FROM user__org u 
                       JOIN lehrstuhl l ON u.org=l.id 
                       WHERE u.active AND l.active AND u.user_id=?";

            $org_result = $this->db->execute_query($org_req, [$this->userdata['id']]);
        }
        if (!($org_result instanceof mysqli_result)) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }

        $organizations = [];
        $lastUsedId = 0;

        while ($org = $org_result->fetch_assoc()) {
            $school_name = $org['school_name'] ?: 'Default';

            if (!isset($organizations[$school_name])) {
                $organizations[$school_name] = [];
            }

            $organizations[$school_name][] = [
                'id' => $org['id'],
                'name' => $org['name'],
                'last_used' => $org['last_used']
            ];

            if ($org['last_used'] == 1) {
                $lastUsedId = $org['id'];
            }
        }

        return [
            $organizations,
            $lastUsedId,
            $org_result->num_rows
        ];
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

    public function getLehrstuhlInfoById(int $lehrstuhl_id): array
    {
        $sql = "
        SELECT 
            u.id, 
            u.username, 
            u.lastname, 
            u.firstname, 
            l.kostenstelle, 
            l.web, 
            l.id as chair_id
        FROM 
            lehrstuhl AS l 
        JOIN 
            user AS u ON l.leitung_id = u.id 
        WHERE 
            l.id = ?
    ";

        $result = $this->db->execute_query($sql, [$lehrstuhl_id]);

        if (!($result instanceof mysqli_result)) {
            return [];
        }
        return $result->fetch_assoc() ?: [];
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

    public function updateChairData(array $data): bool
    {
        $fields = [];
        $params = [];

        if (isset($data['leitung_id'])) {
            $fields[] = 'leitung_id = ?';
            $params[] = (int)$data['leitung_id'];
        }
        if (isset($data['web'])) {
            $fields[] = 'web = ?';
            $params[] = $data['web'];
        }
        if (isset($data['kostenstelle'])) {
            $fields[] = 'kostenstelle = ?';
            $params[] = $data['kostenstelle'];
        }

        if (empty($fields) || !isset($data['id'])) {
            return false;
        }

        $params[] = (int)$data['id'];

        $sql = "UPDATE lehrstuhl SET " . implode(', ', $fields) . " WHERE id = ?";

        $result = $this->db->execute_query($sql, $params);

        return $result;
    }

}
