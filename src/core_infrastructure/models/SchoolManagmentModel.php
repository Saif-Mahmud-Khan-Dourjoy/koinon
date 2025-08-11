<?php

namespace koinon\core_infrastructure\models;

use koinon\models\common\user\School;
use mysqli;
use mysqli_result;

readonly class SchoolManagmentModel
{
    public function __construct(private mysqli $db)
    {
    }
    /**
     * Checks if a school can be safely deleted.
     *
     * Validates that the given school ID has no active departments or study bundles,
     * and that the school exists and is active.
     *
     * @param int $school_id The ID of the school to check.
     * @return bool Returns true if the school can be deleted, false otherwise.
     */
    public function canDeleteSchool(int $school_id): bool
    {
        // Check if school exists and is active
        $school_req = $this->db->execute_query("SELECT 1 FROM school_mgmt WHERE active AND id = ?", [$school_id]);
        if (!($school_req instanceof mysqli_result) || $school_req->num_rows !== 1) {
            return false;
        }

        // Check for related active departments
        $department_count_req = $this->db->execute_query("SELECT 1 FROM department WHERE school_id = ? AND active", [$school_id]);
        if (!($department_count_req instanceof mysqli_result) || $department_count_req->num_rows > 0) {
            return false;
        }

        // Check for related active study bundles
        $buendel_count_req = $this->db->execute_query("SELECT 1 FROM studiengang_buendel WHERE school_id = ? AND active", [$school_id]);
        if (!($buendel_count_req instanceof mysqli_result) || $buendel_count_req->num_rows > 0) {
            return false;
        }

        return true;
    }

    /**
     * Retrieves a single active school by its ID.
     *
     * @param int $school_id The ID of the school to fetch.
     * @return School|null Returns an associative array of the school row if found, or null if not found.
     */
    public function getSchoolById(int $school_id): ?School
    {
        return School::byId($school_id);


    }
    /**
     * Deactivates a school by setting `active = 0` for the given school ID.
     *
     * @param int $school_id The ID of the school to deactivate.
     * @return bool True on successful update, false on failure.
     */
    public function deactivateSchoolById(int $school_id): bool
    {

        $sql = "UPDATE school_mgmt SET active = 0 WHERE id = '$school_id'";
        $result = $this->db->query($sql);

        return $result === true;
    }



    /**
     * Creates or updates a School based on inputs.
     *
     * @param int|null $editId If null or 0, a new record will be inserted.
     * @param string $name
     * @param string $abbreviation
     * @param int $org_num
     * @param string $org_id
     * @param string $email
     * @return School|null
     */
    public function saveSchool(
        ?int $editId,
        string $name,
        string $abbreviation,
        int $org_num,
        string $org_id,
        string $email
    ): ?School {

        if ($editId && $editId > 0) {
            $school = School::byId($editId);
            if (!$school) {
                return null;
            }
            return $school->update($name, $abbreviation, $org_num, $org_id, $email) ? $school : null;
        }

        return School::new($name, $abbreviation, $org_num, $org_id, $email);
    }

    /**
     * @return array<School>
     */
    public function allSchool(): array
    {
        return School::all();
    }

}
