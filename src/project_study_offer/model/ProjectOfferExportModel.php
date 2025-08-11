<?php

namespace koinon\project_study_offer\model;

use DateTime;
use mysqli;
use mysqli_result;
use PHPMailer\PHPMailer\Exception;

class ProjectOfferExportModel
{
    public function __construct(private readonly mysqli $db)
    {
    }

    public function getSemesterDetails($semester)
    {
        $sql = "SELECT startdate, enddate FROM semester WHERE active AND tumonline_short = ?";
        $query = $this->db->execute_query($sql, [$semester]);
        return $query->fetch_assoc();
    }

    public function getPastSemesterProjectsOffers($semesterData)
    {
        $sql = "
        SELECT COUNT(*) AS aplic_count, project_offer_id, title 
        FROM lehre__projects_offer_students a 
        INNER JOIN lehre__projects_offer b ON a.project_offer_id = b.id
        WHERE a.active AND b.active 
        AND b.date_created >= ?
        AND b.valid_until <= ?
        GROUP BY project_offer_id, title
    ";
        $query = $this->db->execute_query($sql, [$semesterData['startdate'], $semesterData['enddate']]);
        return $query->fetch_all(MYSQLI_ASSOC);
    }

    public function getSelectedStudentsCount($thesisOfferId)
    {
        $sql = "
        SELECT COUNT(*) AS accepted 
        FROM lehre__projects_offer_students 
        WHERE active = 1 AND status = 3 AND project_offer_id = ?
    ";
        $query = $this->db->execute_query($sql, [$thesisOfferId]);
        return $query->fetch_assoc()['accepted'];
    }

    public function getCurrentSemesterProjectsOffers($languageColumn)
    {
        $query = $this->db->execute_query("
        SELECT o.id, o.title, o.date_created AS start_date, o.valid_until AS end_date, 
               o.username AS supervisor, 
               GROUP_CONCAT(s.$languageColumn ORDER BY s.id ASC SEPARATOR ', ') AS sdg_names
        FROM lehre__projects_offer o
        LEFT JOIN source__sdg s ON FIND_IN_SET(s.id, o.sdg_id)
        WHERE o.active = 1
        GROUP BY o.id
    ");
        return $query->fetch_all(MYSQLI_ASSOC);
    }

    public function getApplicationCount($thesisOfferId)
    {
        $sql = "
        SELECT COUNT(*) AS applic 
        FROM lehre__projects_offer_students 
        WHERE active AND project_offer_id = $thesisOfferId
    ";
        $query = $this->db->execute_query($sql, [$thesisOfferId]);
        return $query->fetch_assoc()['applic'];
    }

    public function getClosedOffers()
    {
        $query = $this->db->execute_query("
        SELECT a.name, a.vorname, a.matrikel, b.title, b.username AS supervisor 
        FROM lehre__projects_offer b
        LEFT JOIN lehre__projects_offer_students a ON a.project_offer_id = b.id 
        WHERE a.active = 1 AND b.active = 1 AND b.status = 1 AND a.status = 3
    ");
        return $query->fetch_all(MYSQLI_ASSOC);
    }

    public function getAvailableSemesters()
    {
        $query = $this->db->execute_query("
        SELECT * FROM semester 
        WHERE startdate < '" . date("Y-m-d") . "' 
        ORDER BY enddate DESC 
        LIMIT 6
    ");

        $semesters = [];
        while ($row = $query->fetch_assoc()) {
            $semesters[$row['tumonline_short']] = $row['title'];
        }
        return $semesters;
    }
}
