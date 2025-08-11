<?php

class StudienpreiseMgmtModel
{
    public string $url_lang;
    public string $file_url;
    public string $url_ftp;
    public function __construct(private readonly mysqli $db)
    {
        global $url_lang, $file_url, $url_ftp, $userdata;
        $this->url_ftp = $url_ftp;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
    }

    public function getLatestActiveRounds(): false|mysqli_result
    {
        $sql = "
            SELECT *
            FROM lehre__preise__rounds
            WHERE active
            ORDER BY timelimit DESC
        ";

        return $this->db->execute_query($sql);
    }

    public function getAllAwards(): false|mysqli_result
    {
        // Build the query
        $sql = "SELECT * FROM `lehre__preise__awards` ORDER BY title";

        // Execute the query
        return $this->db->execute_query($sql);
    }

    public function getAllActiveAbschlussTypes(): false|mysqli_result
    {
        // Build the query
        $sql = "SELECT * FROM `lehre__preise__abschluss` WHERE active";

        // Execute the query
        return $this->db->execute_query($sql);

    }

    public function getAwardById($id): false|mysqli_result
    {
        // Build the query
        $sql = "
            SELECT *
            FROM lehre__preise__awards
            WHERE id = ?
        ";

        // Execute the query
        return $this->db->execute_query($sql, [$id]);

    }

    public function markAwardAsDeleted($id): bool
    {
        // Build the query
        $sql = "
            UPDATE lehre__preise__awards
            SET deleted = 1
            WHERE id = ?
        ";

        // Execute the query
        $result = $this->db->execute_query($sql, [$id]);

        // Return true if the query was successful, false otherwise
        return (bool) $result;
    }

    public function updateAwardActiveState($id, int $awardState): bool
    {


        // Build the query
        $sql = "
            UPDATE lehre__preise__awards
            SET active = ?
            WHERE id = ?
        ";

        // Execute the query
        $result = $this->db->execute_query($sql, [$awardState, $id]);
        if (!$result) {

            $_SESSION['error'] = vars('database_error');
            redirect($this->url_lang . $this->file_url);
        }
        // Return true if the query was successful, false otherwise
        return (bool) $result;
    }

    public function updateAwardDetails(int $id, string $title, string $abschlussType, string $descriptionDe, string $descriptionEn): bool
    {
        // Prepare the update query
        $sql = "
            UPDATE lehre__preise__awards
            SET title = ?, 
                abschluss_type = ?, 
                description_de = ?, 
                description_en = ?
            WHERE id = ?
        ";

        // Prepare the statement
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            $_SESSION['error'] = vars('database_error');
            redirect($this->url_lang . $this->file_url);

        }

        // Bind parameters
        $stmt->bind_param('ssssi', $title, $abschlussType, $descriptionDe, $descriptionEn, $id);

        // Execute the query
        $success = $stmt->execute();

        // Close the statement
        $stmt->close();

        return $success;
    }

    public function insertAward(string $title, string $abschlussType, string $descriptionDe, string $descriptionEn): bool
    {
        // Prepare the SQL query
        $sql = "
            INSERT INTO lehre__preise__awards (title, abschluss_type, description_de, description_en)
            VALUES (?, ?, ?, ?)
        ";

        // Prepare the statement
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {

            $_SESSION['error'] = vars('database_error');
            redirect($this->url_lang . $this->file_url);
        }

        // Bind the parameters
        $stmt->bind_param('ssss', $title, $abschlussType, $descriptionDe, $descriptionEn);

        // Execute the statement
        $success = $stmt->execute();

        // Close the statement
        $stmt->close();

        return $success;
    }

    public function getAwardsWithNominations($roundId): false|mysqli_result
    {
        // Prepare the query
        $sql = "
            SELECT 
                a.id, 
                a.title, 
                a.active, 
                COUNT(n.id) AS nominations
            FROM lehre__preise__awards a
            LEFT JOIN lehre__preise__nominations n 
                ON n.award_id LIKE CONCAT('%',a.id,'%')
                AND n.round_id = ? 
                AND n.active
            WHERE !a.deleted
            GROUP BY a.id, a.title
            ORDER BY a.title
        ";


        $stmt = $this->db->prepare($sql);
        if (!$stmt) {

            $_SESSION['error'] = vars('database_error');
            redirect($this->url_lang . $this->file_url);
        }

        // Bind the parameter
        $stmt->bind_param('i', $roundId);

        // Execute the query
        $stmt->execute();

        // Fetch results
        return $stmt->get_result();

    }

    public function getNominationsByRoundAndAward($roundId, $awardId): false|mysqli_result
    {
        // Prepare the SQL query
        $sql = "
            SELECT * 
            FROM lehre__preise__nominations
            WHERE round_id = ?
              AND award_id LIKE CONCAT('%',?,'%') AND active
        ";

        // Prepare the statement
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            $_SESSION['error'] = vars('database_error');
            redirect($this->url_lang . $this->file_url);
        }

        // Bind parameters
        $stmt->bind_param('ii', $roundId, $awardId);

        // Execute the query
        $stmt->execute();

        // Fetch the results
        return $stmt->get_result();

    }

    public function getNomineeByRoundAwardAndId($roundId, $awardId, $nominationId): false|mysqli_result
    {
        // Prepare the SQL query
        $sql = "
            SELECT 
                n.*, 
                l.shortname 
            FROM lehre__preise__nominations n
            JOIN lehrstuhl l ON n.lehrstuhl_id = l.id
            WHERE 
                n.round_id = ?
                AND n.active
                AND n.award_id LIKE CONCAT('%',?,'%')
                AND n.id = ?
        ";

        // Prepare the statement
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            $_SESSION['error'] = vars('database_error');
            redirect($this->url_lang . $this->file_url);
        }

        // Bind parameters
        $stmt->bind_param('iii', $roundId, $awardId, $nominationId);

        // Execute the query
        $stmt->execute();

        // Fetch the result
        return $stmt->get_result();

    }

    public function getNominationsByRoundAndAwardExport($roundId, $awardId): false|mysqli_result
    {
        // Prepare the SQL query
        $sql = "
            SELECT 
                n.*, 
                l.shortname 
            FROM lehre__preise__nominations n
            JOIN lehrstuhl l ON n.lehrstuhl_id = l.id
            WHERE 
                n.round_id = ? 
                AND n.active
                AND n.award_id LIKE CONCAT('%',?,'%')
        ";

        // Prepare the statement
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            $_SESSION['error'] = vars('database_error');
            redirect($this->url_lang . $this->file_url);

        }

        // Bind parameters
        $stmt->bind_param('ii', $roundId, $awardId);

        // Execute the query
        $stmt->execute();

        // Fetch results
        return $stmt->get_result();

    }
}
