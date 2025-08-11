<?php

namespace App\models\studienpreise;

use DateTime;
use Exception;

class StudienPreiseModel
{
    public function __construct(private $db)
    {
    }

    public function getAwards(): array
    {
        $query = "SELECT * FROM `lehre__preise__awards` WHERE active AND NOT deleted ORDER BY title";
        $result = $this->db->execute_query($query);
        $awards = [];
        $awardsSelect = [];

        while ($row = $result->fetch_assoc()) {
            $awards[$row['id']] = [
                'title' => $row['title'],
                'description_de' => $row['description_de'],
                'description_en' => $row['description_en'],
                'abschluss_type' => $row['abschluss_type'],
            ];
            $awardsSelect[$row['id']] = $row['title'];
        }

        return ['awards' => $awards, 'awardsSelect' => $awardsSelect];
    }

    public function getPropRounds($time): array
    {
        $query = "SELECT * FROM lehre__preise__rounds 
                    WHERE (timestarting IS NULL OR timestarting <= ?) 
                    AND timelimit > ? AND active 
                    ORDER BY timelimit
                ";
        $result = $this->db->execute_query($query, [$time, $time]);
        $propRounds = [];

        while ($row = $result->fetch_assoc()) {
            $propRounds[$row['id']] = [
                'id' => $row['id'],
                'name' => $row['name'],
                'sorted_name' => $row['sorted_name'],
                'timelimit' => $row['timelimit'],
            ];
        }

        return $propRounds;
    }

    public function getLatestRounds(): array
    {
        $query = "SELECT * FROM lehre__preise__rounds WHERE active ORDER BY timelimit DESC";
        $result = $this->db->execute_query($query);
        $rounds = [];
        $roundMax = ['value' => 0, 'id' => 0];

        while ($row = $result->fetch_assoc()) {
            $rounds[$row['id']] = $row['name'];
            if ($roundMax['value'] < $row['timelimit']) {
                $roundMax['value'] = $row['timelimit'];
                $roundMax['id'] = $row['id'];
            }
        }

        return ['rounds' => $rounds, 'roundMax' => $roundMax];
    }

    public function getAbschlussTypes(): array
    {
        $query = "SELECT * FROM `lehre__preise__abschluss` WHERE active";
        $result = $this->db->execute_query($query);
        $abschlussTypes = [];

        while ($row = $result->fetch_assoc()) {
            $abschlussTypes[$row['id']] = $row['title'];
        }

        return $abschlussTypes;
    }

    public function query($query)
    {
        return $this->db->query($query);
    }

    public function saveNomination($round, $editId = null): bool
    {
        global $request, $config, $userdata;
        try {
            // File upload handling
            $file_thesis = null;
            if (isset($_FILES['thesis']) && $_FILES['thesis']['error'] === UPLOAD_ERR_OK) {
                $file_thesis_tmp = $_FILES['thesis']['tmp_name'];
                $file_thesis_name = time() . '_thesis.pdf';
                $file_dir = $config['studienpreise_dir'] . $round . '/';

                if (!file_exists($file_dir)) {
                    mkdir($file_dir, 0777, true);
                }

                if (move_uploaded_file($file_thesis_tmp, $file_dir . $file_thesis_name)) {
                    $file_thesis = $file_thesis_name;
                }
            }

            // Form data
            $nachname = $request['post']['nachname'];
            $vorname = $request['post']['vorname'];
            $email = $request['post']['email'];
            $phone = $request['post']['phone'];
            $address = $request['post']['address'];
            $title_thesis = $request['post']['title_thesis'];
            $abschluss_art = $request['post']['abschluss_art'];
            $thesis_summary = $request['post']['thesis_summary'];
            $grade = $request['post']['grade'];
            $abgabe = $request['post']['abgabe'];
            $semester = $request['post']['semester'];
            $begruendung = $request['post']['begruendung'];
            $student_situation = $request['post']['student_situation'];
            $nominator = $request['post']['nominator'];

            $awards_select = '/'.implode('/', $request['post']['awards_select']).'/';

            // Formatting dates
            $submitter_id = $userdata['id'];
            $lehrstuhl_id = $userdata['org'];
            $now_formatted = (new DateTime())->format('Y-m-d H:i:s');
            $abgabe_formatted = DateTime::createFromFormat('d.m.Y', $abgabe)->format('Y-m-d');

            if ($editId) {
                // Update existing record
                $query = "UPDATE lehre__preise__nominations SET 
                        award_id = ?, lastname = ?, firstname = ?, email = ?, phone = ?, 
                        address = ?, thesis_title = ?, type = ?, semester = ?, abgabe = ?, 
                        grade = ?, file_thesis_summary = ?, file_begruendung = ?, 
                        file_student_situation = ?, nominator = ?, submitter_id = ?, 
                        nominated_on = ? WHERE lehrstuhl_id = ? AND id = ?";
                $stmt = $this->db->prepare($query);
                $stmt->bind_param(
                    'ssssssssssssssssssi',
                    $awards_select,
                    $nachname,
                    $vorname,
                    $email,
                    $phone,
                    $address,
                    $title_thesis,
                    $abschluss_art,
                    $semester,
                    $abgabe_formatted,
                    $grade,
                    $thesis_summary,
                    $begruendung,
                    $student_situation,
                    $nominator,
                    $submitter_id,
                    $now_formatted,
                    $lehrstuhl_id,
                    $editId
                );
            } else {
                // Insert new record
                $query = "INSERT INTO lehre__preise__nominations 
                      (round_id, award_id, lastname, firstname, email, phone, address, thesis_title, 
                      type, semester, abgabe, grade, lehrstuhl_id, file_thesis, file_thesis_summary, 
                      file_begruendung, file_student_situation, nominator, submitter_id, nominated_on) 
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $this->db->prepare($query);
                $stmt->bind_param(
                    'isssssssiississsssis',
                    $round,
                    $awards_select,
                    $nachname,
                    $vorname,
                    $email,
                    $phone,
                    $address,
                    $title_thesis,
                    $abschluss_art,
                    $semester,
                    $abgabe_formatted,
                    $grade,
                    $lehrstuhl_id,
                    $file_thesis,
                    $thesis_summary,
                    $begruendung,
                    $student_situation,
                    $nominator,
                    $submitter_id,
                    $now_formatted
                );
            }

            // Execute query
            if (!$stmt->execute()) {
                throw new Exception("Database Error: " . $stmt->error);
            }

            return true;
        } catch (Exception) {
            return false;
        }
    }

}
