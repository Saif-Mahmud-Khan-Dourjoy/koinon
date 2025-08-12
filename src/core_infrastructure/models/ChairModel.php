<?php

namespace koinon\core_infrastructure\models;

use mysqli;
use mysqli_result;

readonly class ChairModel
{
    private ?string $url_lang;
    public function __construct(private mysqli $db)
    {
        global $url_lang;
        $this->url_lang = $url_lang;
    }

    //$columns - array of string columns or null (-> '*')
    /**
     * Get all active chairs with specified columns.
     *
     * @param array<int, string>|null $columns Array of column names to select, or null for all columns.
     * @return array<int|string, array<string, float|int|string|null>>|bool Returns an associative array of chairs or false on failure.
     */
    public function getActiveChairs(array $columns = null): array|bool
    {
        if ($columns) {
            if (!in_array('id', $columns)) {
                $columns[] = 'id';
            }
            $columns = implode(', ', $columns);
        } else {
            $columns = " * ";
        }
        $res = $this->db->execute_query("SELECT $columns FROM lehrstuhl WHERE active ORDER BY shortname");
        if (!$res) {
            return false;
        }
        $chairs = [];
        if (!($res instanceof mysqli_result)) {
            return false;
        }
        while ($row = $res->fetch_assoc()) {
            $chairs[$row['id']] = $row;
        }
        return $chairs;
    }

    /**
     * @param int $org
     * @return array<string, float|int|string|null>|null
     */
    public function getChair(int $org): ?array
    {
        $query = "SELECT l.*, u.firstname, u.lastname FROM lehrstuhl l LEFT JOIN user u ON l.leitung_id=u.id WHERE l.id=?";
        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }
        $stmt->bind_param("i", $org);
        $stmt->execute();
        $result = $stmt->get_result();
        if (!($result instanceof mysqli_result)) {
            return null;
        }
        $data = $result->fetch_assoc();
        return is_array($data) ? $data : null;
    }

    /**
     * @param int $managerId
     * @return array<string, float|int|string|null>|null
     */
    public function getManager(int $managerId): ?array
    {
        $query = "SELECT firstname, lastname FROM user WHERE id=?";
        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }
        $stmt->bind_param("i", $managerId);
        $stmt->execute();
        $result = $stmt->get_result();
        if (!($result instanceof mysqli_result)) {
            return null;
        }
        $data = $result->fetch_assoc();
        return is_array($data) ? $data : null;
    }

    /**
     * @param int $departmentId
     * @return array<string, float|int|string|null>|null
     */
    public function getDepartment(int $departmentId): ?array
    {
        $query = "SELECT title FROM department WHERE id=? AND active";
        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }
        $stmt->bind_param("i", $departmentId);
        $stmt->execute();
        $result = $stmt->get_result();
        if (!($result instanceof mysqli_result)) {
            return null;
        }
        $data = $result->fetch_assoc();
        return is_array($data) ? $data : null;
    }

    /**
     * @param int $chairId
     * @return list<array<string, float|int|string|null>>|null
     */
    public function getUserAccess(int $chairId): ?array
    {
        $timeOneYearAgo = time() - 1 * 365 * 24 * 3600;

        $query = "SELECT u.id, u.username, u.firstname, u.lastname, u.contact_name, u.last_active
                  FROM user u 
                  JOIN lehrstuhl l ON l.lrz=u.org OR l.lrz=u.org2 
                  LEFT JOIN user__admin a ON a.user_id=u.id AND a.active
                  LEFT JOIN user__org o ON o.user_id=u.id AND o.active
                  WHERE (l.id=? OR a.opt_org=? OR o.org=?) AND (u.user_type>1 OR a.user_type>1) AND u.last_active>? 
                  GROUP BY u.id, u.last_active
                  ORDER BY u.last_active DESC";
        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }
        $stmt->bind_param("iiii", $chairId, $chairId, $chairId, $timeOneYearAgo);
        $stmt->execute();
        $result = $stmt->get_result();
        if (!($result instanceof mysqli_result)) {
            return null;
        }
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * @param int $org
     * @return list<array<string, float|int|string|null>>|null
     */
    public function getExaminers(int $org): ?array
    {
        $query = "SELECT u.lastname, u.firstname, GROUP_CONCAT(s.name) as studyprograms 
                  FROM user u 
                  JOIN lehre__pruefberechtigte p ON p.user_id=u.id 
                  JOIN lehrstuhl l ON l.lrz=u.org 
                  JOIN studiengang s ON p.studiengang_id=s.id 
                  WHERE l.id=? 
                  GROUP BY u.id 
                  ORDER BY u.lastname ASC";
        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }
        $stmt->bind_param("i", $org);
        $stmt->execute();

        $result = $stmt->get_result();
        if (!($result instanceof mysqli_result)) {
            return null;
        }
        $data = $result->fetch_all(MYSQLI_ASSOC);
        if (!$data) {
            return null;
        }
        foreach ($data as &$row) {
            $row['studyprograms'] = $row['studyprograms'] ? explode(',', (string)$row['studyprograms']) : [];
        }
        return $data;
    }
}
