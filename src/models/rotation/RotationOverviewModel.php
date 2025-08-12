<?php

class RotationOverviewModel
{
    public function __construct(private readonly mysqli $db)
    {
    }

    public function getRotationOverviewData(): array
    {
        global $userdata, $time;

        $lists = [];
        $lsassign = [];
        $zut = [];
        $globzut = [];

        $lists_req = $this->db->execute_query("SELECT * FROM rotation__lists WHERE active ORDER BY text ASC");
        while ($list = $lists_req->fetch_assoc()) {
            $lists[$list['id']] = [
                'text' => $list['text'],
                'tag' => $list['tag'],
                'faktor' => $list['faktor'],
                'slots' => $list['amount']
            ];
        }

        $sql = "SELECT year, rotation_id, slot 
             FROM rotation__zuteilung 
             WHERE lehrstuhl_id=? 
             ORDER BY year ASC";

        $assigned_req = $this->db->execute_query(
            $sql,
            [$userdata['org']]
        );
        while ($assignment = $assigned_req->fetch_assoc()) {
            $lsassign[$assignment['rotation_id']][$assignment['slot']] = empty($lsassign[$assignment['rotation_id']][$assignment['slot']])
                ? $assignment['year']
                : $lsassign[$assignment['rotation_id']][$assignment['slot']].', '.$assignment['year'];
        }

        $zut_req_sql = "SELECT rotation_id 
             FROM rotation__assigned 
             WHERE lehrstuhl_id=?";

        $zut_req = $this->db->execute_query($zut_req_sql, [$userdata['org']]);
        while ($zuttmp = $zut_req->fetch_assoc()) {
            $zut[] = $zuttmp['rotation_id'];
        }

        $zut_max_db = $this->db->execute_query("SELECT MAX(year) as maxyear FROM rotation__zuteilung");
        $zut_max = $zut_max_db->fetch_assoc();

        $globzut_req = $this->db->execute_query(
            "SELECT l.name, z.rotation_id, z.slot, z.year 
             FROM rotation__zuteilung z 
             JOIN lehrstuhl l ON z.lehrstuhl_id=l.id 
             ORDER BY rotation_id ASC, year ASC"
        );
        while ($globtmp = $globzut_req->fetch_assoc()) {
            $globzut[$globtmp['rotation_id']][$globtmp['year']][$globtmp['slot']] = $globtmp['name'];
        }

        return [
            'lists' => $lists,
            'lsassign' => $lsassign,
            'zut' => $zut,
            'zut_max' => $zut_max['maxyear'],
            'globzut' => $globzut,
            'org_name' => $userdata['org_name'],
            'year_now' => date('Y', $time),
        ];
    }
}
