<?php

namespace models;

//Database logic
class ApplicationRoundModel
{
    public function __construct(private $db)
    {
    }

    public function getAllActiveSemesters()
    {
        $result = $this->db->execute_query("SELECT semesterid, title FROM semester WHERE active ORDER BY startdate DESC");
        $semesters = [];
        while ($row = $result->fetch_assoc()) {
            $semesters[$row['semesterid']] = $row['title'];
        }
        return $semesters;
    }

    public function getAllActiveRounds()
    {
        return $this->db->execute_query("SELECT name, sorted_name, timelimit, timestarting, id 
                                FROM modules__application_round 
                                WHERE active 
                                ORDER BY timelimit DESC");
    }

    public function getRoundById($id)
    {
        $result = $this->db->execute_query("SELECT * FROM modules__application_round 
                                   WHERE id=? AND active", [$id]);
        return $result->fetch_assoc();
    }

    public function getModuleCountForRound($roundId)
    {
        $sql = "SELECT COUNT(*) as amount 
               FROM modules__module 
               WHERE prop_round=? 
               AND active AND status>0";
        $result = $this->db->execute_query($sql, [$roundId]);
        return $result->fetch_assoc()['amount'];
    }

    public function createRound($name, $sortedName, $startTime, $endTime)
    {
        $sql = "INSERT INTO modules__application_round 
                                SET name=?,
                                    sorted_name=?,
                                    active=1,
                                    timelimit=?,
                                    timestarting =?";
        return $this->db->execute_query($sql, [$name,$sortedName,$endTime,$startTime]);
    }

    public function updateRound($id, $name, $sortedName, $startTime, $endTime)
    {
        $sql = "UPDATE modules__application_round 
                                SET name=?,
                                    sorted_name=?,
                                    timelimit=?,
                                    timestarting =?
                                WHERE id=?";
        return $this->db->execute_query($sql, [$name,$sortedName,$endTime,$startTime, $id]);
    }

    public function deleteRound($id)
    {
        $sql = "UPDATE modules__application_round 
                                SET active=0 
                                WHERE id=?";
        return $this->db->execute_query($sql, [$id]);
    }
}
