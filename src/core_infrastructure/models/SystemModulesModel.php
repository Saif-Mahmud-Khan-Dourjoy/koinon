<?php

namespace koinon\core_infrastructure\models;

use mysqli;
use mysqli_result;

readonly class SystemModulesModel
{
    public function __construct(private mysqli $db, private int $userId)
    {
    }

    /**
     * @param array<string, array<string,string|int|null>> $request
     * @return bool
     */
    public function getActiveFromSchoolMenu(array $request): bool
    {
        $sql = "SELECT active FROM config__school_menu WHERE id = ?";
        $menu_req = $this->db->execute_query($sql, [$request['db']['change']]);
        if (!($menu_req instanceof mysqli_result)) {
            return false;
        }
        if ($menu_req->num_rows != 1) {
            return false;
        }
        $myModule = $menu_req->fetch_assoc();
        if (!is_array($myModule) || !array_key_exists('active', $myModule)) {
            return false;
        }

        $new_state = ($myModule['active'] == 1) ? 0 : 1;
        $this->db->execute_query("UPDATE config__school_menu SET active = $new_state WHERE id = ?", [$request['db']['change']]);
        return true;

    }

    /**
     * Get schools based on user type.
     *
     * @param int $user_type
     * @return mysqli_result|false
     */
    public function getSchools(int $user_type): mysqli_result|false
    {
        if ($user_type == 5) {
            $koinon_admin_school_exist = $this->db->execute_query("SELECT id FROM user__school WHERE active AND user_id = ?", [$this->userId]);
            if ($koinon_admin_school_exist instanceof mysqli_result && $koinon_admin_school_exist->num_rows == 0) {
                $sql = "SELECT s.id, s.name
                  FROM school_mgmt as s
                  JOIN department as d on d.school_id = s.id
                  JOIN lehrstuhl as l on l.department = d.id
                  JOIN user__org as uo ON uo.org = l.id
                WHERE uo.active and uo.last_used AND uo.user_id = ?";
                $result = $this->db->execute_query($sql, [$this->userId]);
            } else {
                $result = $this->db->execute_query("SELECT school_mgmt.id, school_mgmt.name 
                                                    FROM school_mgmt JOIN user__school as us on school_id = school_mgmt.id 
                                                    WHERE school_mgmt.active AND us.active AND us.user_id = ?", [$this->userId]);
            }
        } else {
            $result = $this->db->execute_query("SELECT id, name FROM school_mgmt WHERE active = 1");
        }
        if (!($result instanceof mysqli_result)) {
            return false;
        }
        return $result;
    }
    /**
     * Get school menu items based on selected schools.
     *
     * @param string $selectedSchool
     * @return mysqli_result|false
     */
    public function getFromSelectedSchools(string $selectedSchool): mysqli_result|false
    {
        $result =  $this->db->execute_query("SELECT cs.*, cm.module 
                            FROM config__school_menu as cs 
                            JOIN school_mgmt as s ON cs.school_id = s.id 
                            JOIN config__menu as cm on cs.menu_id = cm.id
                            WHERE s.active" . $selectedSchool . " ORDER BY cs.school_id");

        if (!($result instanceof mysqli_result)) {
            return false;
        }
        return $result;
    }
}
