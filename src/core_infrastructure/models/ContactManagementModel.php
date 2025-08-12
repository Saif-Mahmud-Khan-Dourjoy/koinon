<?php

namespace koinon\core_infrastructure\models;

use mysqli;
use mysqli_result;

readonly class ContactManagementModel
{
    private string $url_lang;

    public function __construct(private mysqli $db)
    {
        global $url_lang;
        $this->url_lang = $url_lang;
    }


    /**
     * @param int $user_id
     * @return array<int, string>|false
     */
    public function getSchoolHasRight(int $user_id): array|false
    {
        /** @var array<int, string> $schools */
        $schools = [];

        // fetching only assigned school for koinon admin
        $user_result = $this->db->execute_query("SELECT org FROM user WHERE id = ?", [$user_id]);

        if ($user_result instanceof mysqli_result  && $user_row = $user_result->fetch_assoc()) {
            // fetching only schools assigned to the user's org
            $result = $this->db->execute_query("SELECT id, name FROM school_mgmt WHERE active AND org_id = ?", [$user_row['org']]);
        } else {
            // If no org is found, fallback to an empty list
            return false;
        }
        if (!($result instanceof mysqli_result)) {
            return false;
        }
        while ($row = $result->fetch_assoc()) {
            $schools[(int)$row['id']] = (string)$row['name'];
        }
        return $schools;
    }
    /**
     * @return array<int, string>|false
     */
    public function getAllSchool(): array|false
    {
        $schools = [];
        $result = $this->db->execute_query("SELECT id, name FROM school_mgmt WHERE active");
        if ($result instanceof mysqli_result) {
            if ($result->num_rows === 0) {
                return false; // No active schools found
            }
            while ($row = $result->fetch_assoc()) {
                $schools[(int)$row['id']] = (string)$row['name'];
            }

        } else {
            return false;
        }

        return $schools;
    }

    /**
     * @return array<int, string>
     */
    public function getPositions(): array
    {
        $positions = [];
        $result = $this->db->execute_query("SELECT id, name FROM staff_role");
        if ($result instanceof mysqli_result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $positions[(int)$row['id']] = (string)$row['name'];
            }
        }
        return $positions;
    }

    /**
     * @param string $selected_school
     * @return array<int, array<string, string|int>>|false
     */
    public function getContacts(string $selected_school): array|false
    {
        $school_contacts = [];
        $result = $this->db->execute_query("SELECT c.email, c.school_id, c.staff_role_id
                                            FROM config__school_staff_role_contact as c 
                                            JOIN school_mgmt as s ON c.school_id = s.id 
                                            JOIN staff_role as r on c.staff_role_id = r.id
                                            " . $selected_school);

        if ($result instanceof mysqli_result) {
            if ($result->num_rows === 0) {
                return false;
            }
            while ($row = $result->fetch_assoc()) {
                /**
                 * @var array<string, string|int> $row
                 */
                $school_contacts[(int)$row['staff_role_id']] = $row;
            }

        } else {
            return false;
        }

        return $school_contacts;
    }
    /**
         * Initiates the filter variable for school selection.
         *
         * @param array<int, string> $schools
         * @return void
         */
    public function initiateFilterVariable(array $schools): void
    {
        global $request;

        $view_sess_array = [
            "view_school",
        ];
        foreach ($view_sess_array as $item) {
            $request['sess'][$item] ??= 0;
        }

        $filter_col_array = ["school" => $schools];

        foreach ($filter_col_array as $filter_key => $filter_val) {
            if (isset($request['get'][$filter_key]) && array_key_exists($request['get'][$filter_key], $filter_val)) {
                $_SESSION['view_' . $filter_key] = $request['sess']['view_' . $filter_key] = $request['get'][$filter_key];
            } elseif (isset($request['get'][$filter_key]) && $request['get'][$filter_key] == '0') {
                $_SESSION['view_' . $filter_key] = $request['sess']['view_' . $filter_key] = 0;
            }
        }
    }
    /**
         * Edits the contact email for a specific position and school.
         *
         * @param string $email
         * @param int $position_id
         * @param int $school_id
         * @return bool
         */
    public function editContact(string $email, int $position_id, int $school_id): bool
    {
        $query = "UPDATE config__school_staff_role_contact SET email=? WHERE staff_role_id= ? AND school_id= ? ";
        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }
        $stmt->bind_param("sii", $email, $position_id, $school_id);
        $stmt->execute();
        return $stmt->execute();
    }

    /**
     * Adds a new contact email for a specific position and school.
     *
     * @param int $position_id
     * @param int $school_id
     * @param string $email
     * @return bool
     */
    public function addContact(int $position_id, int $school_id, string $email): bool
    {
        $query = "INSERT INTO config__school_staff_role_contact (email, staff_role_id, school_id)
                  VALUES (?, ?, ?)";
        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }
        $stmt->bind_param("sii", $email, $position_id, $school_id);
        return $stmt->execute();
    }
    /**
         * Retrieves the contact email for a specific position and school.
         *
         * @param int $position_id
         * @param int $school_id
         * @return array<string, float|int|string|null>|false
         */
    public function getContactEmail(int $position_id, int $school_id): array|false
    {
        $query = "SELECT email FROM config__school_staff_role_contact WHERE staff_role_id = ? AND school_id = ?";
        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }
        $stmt->bind_param("ii", $position_id, $school_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if (!($result instanceof mysqli_result)) {
            return false;
        }
        $data = $result->fetch_assoc();
        return is_array($data) ? $data : false;
    }

}
