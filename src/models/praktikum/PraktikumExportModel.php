<?php

class PraktikumExportModel
{
    public function __construct(private readonly mysqli $db)
    {
    }

    public function getInternshipData(string $statusCondition): mysqli_result|bool
    {
        $sql = "SELECT 
                p.*,
                s.name AS studiengang_name,
                w.title AS semester_name,
                IF(p.bereich = -1, p.other_bereich, f.field_name) AS bereich
             FROM internship p
             LEFT JOIN studiengang s ON p.studiengang = s.id 
             LEFT JOIN internship__fields f ON p.bereich = f.id 
             LEFT JOIN semester w ON p.semester = w.semesterid
             WHERE p.status $statusCondition";

        return $this->db->execute_query($sql);
    }
}
