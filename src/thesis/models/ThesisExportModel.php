<?php

namespace App\thesis\models;

use mysqli_ext;
use mysqli_result;
use RuntimeException;

class ThesisExportModel
{
    /**
     * @param mysqli_ext $db
     */
    public function __construct(protected mysqli_ext $db)
    {
    }


    /**
     *  Fetches all active chairs from the database.
     *  This method retrieves the ID and name for every chair marked as active.
     *
     * @return mysqli_result|bool
     */
    public function isActive(): mysqli_result|bool
    {
        $sql = "SELECT id, name FROM lehrstuhl WHERE active = ?";
        return $this->db->execute_query($sql, [1]);
    }

    /**
     * Fetches a unique list of all thesis supervisors.
     *
     * This method queries the database to get a consolidated list of primary and
     * secondary supervisors assigned to active theses. The list is combined using UNION
     * to ensure uniqueness, and the result is sorted alphabetically by the supervisor's name.
     *
     * @return mysqli_result|bool The result object containing supervisor usernames and full names, or false on failure.
     */
    public function supervisors(): mysqli_result|bool
    {
        // This SQL query uses UNION to combine two separate selections into a single result set.
        // Part 1: Selects the primary supervisor ('betreuer') and their full name.
        // Part 2: Selects the secondary supervisor ('betreuer_2') and their full name.
        // It joins with the 'user' table to retrieve names and filters for active theses.
        $sql = "SELECT a.betreuer, CONCAT(sup.firstname, ' ', sup.lastname) AS betreuer_name
            FROM lehre__abschlussarbeiten a
            INNER JOIN user sup ON a.betreuer = sup.username
            WHERE a.active = ?
            UNION
            SELECT a.betreuer_2 AS betreuer, CONCAT(sup2.firstname, ' ', sup2.lastname) AS betreuer_name
            FROM lehre__abschlussarbeiten a
            INNER JOIN user sup2 ON a.betreuer_2 = sup2.username
            WHERE a.active = ? AND a.betreuer_2 IS NOT NULL
            ORDER BY betreuer_name";

        return $this->db->execute_query($sql, [1, 1]);
    }

    /**
     * Fetches a unique list of all thesis examiners.
     *
     * This method queries the database to get a consolidated list of primary (pruefer_1)
     * and secondary (pruefer_2) examiners assigned to active theses. The list is
     * combined to ensure uniqueness and sorted by the examiner's name.
     *
     * @return mysqli_result|bool The result object containing examiner usernames and full names, or false on failure.
     */
    public function examiners(): mysqli_result|bool
    {
        /*
        return $this->db->query("SELECT a.pruefer_1, CONCAT(sup.firstname, ' ', sup.lastname) AS pruefer_name
                                FROM lehre__abschlussarbeiten a
                                INNER JOIN user sup ON a.pruefer_1 = sup.username
                                WHERE a.active
                                UNION
                                SELECT a.pruefer_2 AS pruefer_1, CONCAT(sup2.firstname, ' ', sup2.lastname) AS pruefer_name
                                FROM lehre__abschlussarbeiten a
                                INNER JOIN user sup2 ON a.betreuer_2 = sup2.username
                                WHERE a.active AND a.pruefer_2 IS NOT NULL ORDER BY pruefer_name");
        */

        // This SQL query uses UNION to get a unique list of all examiners.
        // Part 1: Selects the primary examiner (pruefer_1).
        // Part 2: Selects the secondary examiner (pruefer_2).
        $sql = "SELECT a.pruefer_1, CONCAT(sup.firstname, ' ', sup.lastname) AS pruefer_name
            FROM lehre__abschlussarbeiten a
            INNER JOIN user sup ON a.pruefer_1 = sup.username
            WHERE a.active = ?
            UNION
            SELECT a.pruefer_2 AS pruefer_1, CONCAT(sup2.firstname, ' ', sup2.lastname) AS pruefer_name
            FROM lehre__abschlussarbeiten a
            INNER JOIN user sup2 ON a.pruefer_2 = sup2.username
            WHERE a.active = ? AND a.pruefer_2 IS NOT NULL
            ORDER BY pruefer_name";

        return $this->db->execute_query($sql, [1, 1]);
    }

    /**
     * Fetches all active courses of study available for theses.
     *
     * This method joins the linking table 'lehre__abschlussarbeiten_studiengang'
     * with the 'studiengang' table. It retrieves a detailed list of all courses of study
     * (degree programs) that are currently marked as active for thesis work.
     *
     * @return mysqli_result|bool The result object with details of active courses, or false on failure.
     */
    public function isActive_studengang(): mysqli_result|bool
    {
        $sql = "SELECT a.id, s.id AS study_id, s.name AS studiengang, a.type, s.kennzahl, s.short
            FROM lehre__abschlussarbeiten_studiengang a
            JOIN studiengang s ON a.studiengang = s.id
            WHERE a.active = ?";
        return $this->db->execute_query($sql, [1]);
    }

    /**
     * Fetches all active chairs with their short names.
     *
     * This method queries the 'lehrstuhl' table to retrieve the ID, full name,
     * and short name for every academic chair that is currently marked as active.
     *
     * @return mysqli_result|bool The result object containing the active chairs' data, or false on failure.
     */
    public function last_req(): mysqli_result|bool
    {
        $sql = "SELECT l.id, l.name, l.shortname FROM lehrstuhl l WHERE l.active = ?";
        return $this->db->execute_query($sql, [1]);
    }

    /**
     * Fetches all grades for a specific grading scale.
     *
     * This method queries the 'grading_sys' table to retrieve all grade entries
     * that belong to the 'ADPO/APSO' grading scale, which is used for academic performance assessments.
     *
     * @return mysqli_result|bool The result object containing the grade data, or false on failure.
     */
    public function req_Grade(): mysqli_result|bool
    {
        $scaleName = 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0';
        $sql = "SELECT * FROM grading_sys WHERE grading_scale_name = ?";
        return $this->db->execute_query($sql, [$scaleName]);
    }

    /**
     *  Securely fetches filtered thesis data for exporting.
     *
     *  This function builds a dynamic and secure SQL query to fetch thesis data
     *  based on a set of optional filters.
     *
     * @param string $chair_filtr
     * @param string $filter
     * @param string $selected_betreuer
     * @param string $selected_studytype
     * @param string $selected_chair
     * @param string $selected_pruefer
     * @param string $selected_status
     * @param string $selected_type
     * @return mysqli_result|bool
     */
    public function excel_data(
        string $chair_filtr,
        string $filter,
        string $selected_betreuer,
        string $selected_studytype,
        string $selected_chair,
        string $selected_pruefer,
        string $selected_status,
        string $selected_type
    ): mysqli_result|bool {
        global $userdata, $db;

        $params = [];
        $types = '';

        $query = "
        SELECT a.*, 
               l.shortname AS lsname, 
               CONCAT(u.lastname, ', ', u.firstname) AS supervisor, 
               CONCAT(up.lastname, ', ', up.firstname) AS pruefer_1, 
               s.studiengang, 
               s.type AS s_type
        FROM lehre__abschlussarbeiten a
        JOIN lehre__abschlussarbeiten_studiengang s ON a.type = s.id AND s.active = ?
        JOIN lehrstuhl l ON a.lehrstuhl = l.id AND l.active = ? $chair_filtr
        JOIN user u ON a.betreuer = u.username
        JOIN user up ON a.pruefer_1 = up.username
        WHERE a.active = ?
    ";

        // Bind active flags for s, l, a
        $params[] = 1;
        $types .= 'i'; // s.active
        $params[] = 1;
        $types .= 'i'; // l.active
        $params[] = 1;
        $types .= 'i'; // a.active

        // Studiengang IN (...)
        if (!empty($userdata['study_responsible'])) {
            $in_placeholders = implode(',', array_fill(0, count($userdata['study_responsible']), '?'));
            $query .= " AND s.studiengang IN ($in_placeholders)";
            foreach ($userdata['study_responsible'] as $val) {
                $params[] = $val;
                $types .= 's';
            }
        }

        // Optional filters
        if ($selected_betreuer !== '') {
            $query .= " AND a.betreuer = ?";
            $params[] = $selected_betreuer;
            $types .= 's';
        }

        if ($selected_studytype !== '') {
            $query .= " AND s.type = ?";
            $params[] = $selected_studytype;
            $types .= 's';
        }

        if ($selected_chair !== '') {
            $query .= " AND a.lehrstuhl = ?";
            $params[] = $selected_chair;
            $types .= 's';
        }

        if ($selected_pruefer !== '') {
            $query .= " AND a.pruefer_1 = ?";
            $params[] = $selected_pruefer;
            $types .= 's';
        }

        if ($selected_status !== '') {
            $query .= " AND a.status = ?";
            $params[] = $selected_status;
            $types .= 's';
        }

        if ($selected_type !== '') {
            $query .= " AND a.type = ?";
            $params[] = $selected_type;
            $types .= 's';
        }

        // Append optional validated SQL snippet
        $query .= ' ' . $filter;

        // Prepare and bind
        $stmt = $db->prepare($query);
        if (!$stmt) {
            throw new RuntimeException("Prepare failed: " . $db->error);
        }

        $stmt->bind_param($types, ...$params);

        $stmt->execute();
        return $stmt->get_result();
    }
}
