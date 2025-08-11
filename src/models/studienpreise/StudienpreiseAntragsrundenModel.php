<?php

class StudienpreiseAntragsrundenModel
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
    public function getActiveRounds(): false|mysqli_result
    {
        // Prepare the query
        $sql = "
            SELECT name, timestarting, timelimit, id
            FROM lehre__preise__rounds
            WHERE active = 1
            ORDER BY timelimit DESC
        ";

        // Prepare the statement
        $result = $this->db->execute_query($sql);
        if (!$result) {

            $_SESSION['error'] = vars('database_error');
            redirect($this->url_lang . $this->file_url);

        }

        // Fetch results
        return $result;

    }
    public function deactivateRound($id): bool
    {
        // Prepare the query
        $sql = "
            UPDATE lehre__preise__rounds
            SET active = 0
            WHERE id = ?
        ";

        // Prepare the statement
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {

            $_SESSION['error'] = vars('database_error');
            redirect($this->url_lang . $this->file_url);
            return false;
        }

        // Bind the parameter
        $stmt->bind_param('i', $id);

        // Execute the query
        $success = $stmt->execute();

        // Close the statement
        $stmt->close();

        return $success;
    }
    public function insertRound(string $name, string $sortedName, int $active, int $timelimit, int $timestarting): bool
    {
        // Prepare the SQL query
        $sql = "
            INSERT INTO lehre__preise__rounds (name, sorted_name, active, timelimit, timestarting)
            VALUES (?, ?, ?, ?, ?)
        ";

        // Prepare the statement
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            // Optionally handle or log the error
            return false;
        }

        // Bind parameters
        $stmt->bind_param('ssiii', $name, $sortedName, $active, $timelimit, $timestarting);

        // Execute the query
        $success = $stmt->execute();

        // Close the statement
        $stmt->close();

        return $success;
    }

    public function getActiveRoundById($id): false|mysqli_result
    {
        // Prepare the SQL query
        $sql = "
            SELECT *
            FROM lehre__preise__rounds
            WHERE id = ? AND active = 1
        ";

        // Prepare the statement
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {

            $_SESSION['error'] = vars('database_error');
            redirect($this->url_lang . $this->file_url);
        }

        // Bind the parameter
        $stmt->bind_param('i', $id);

        // Execute the query
        $stmt->execute();

        // Fetch the result
        return $stmt->get_result();

    }
    public function updateRoundDetails(int $id, string $name, string $sortedName, int $timestarting, int $timelimit): bool
    {
        // Prepare the SQL query
        $sql = "
            UPDATE lehre__preise__rounds
            SET 
                name = ?, 
                sorted_name = ?, 
                timestarting = ?, 
                timelimit = ?
            WHERE id = ?
        ";

        // Prepare the statement
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            $_SESSION['error'] = vars('database_error');
            redirect($this->url_lang . $this->file_url);
        }

        // Bind the parameters
        $stmt->bind_param('ssiii', $name, $sortedName, $timestarting, $timelimit, $id);

        // Execute the query
        $success = $stmt->execute();

        // Close the statement
        $stmt->close();

        return $success;
    }
}
