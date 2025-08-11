<?php

namespace App\models\specialization;

use http\Params;
use mysqli_result;

class SpecializationModel
{
    public function __construct(private $db)
    {
    }
    public function getDb()
    {
        return $this->db;
    }
    public function updateMeldung($meldungId, $bewerbernummer, $lastname, $firstname, $matrikel, $email, $vertiefung_1, $vertiefung_2, $vertiefung_3, $vertiefung_4): bool
    {
        $update_qry = "UPDATE lehre__vertiefungbi__meldung SET
                                      bewerbernummer=?,
                                      lastname=?,
                                      firstname=?,
                                      matrikel=?,
                                      email=?,
                                      vertiefung_1=?,
                                      vertiefung_2=?,
                                      vertiefung_3=?,
                                      vertiefung_4=?
                                  WHERE id=?";

        $params = [
            $bewerbernummer,
            $lastname,
            $firstname,
            $matrikel,
            $email,
            $vertiefung_1,
            $vertiefung_2,
            $vertiefung_3,
            $vertiefung_4,
            $meldungId
        ];

        return $this->db->execute_query($update_qry, $params);
    }
    public function getMeldungById($id): array|null
    {
        $sql = "SELECT * FROM lehre__vertiefungbi__meldung WHERE id=?";
        return $this->db->execute_query($sql, [$id])->fetch_assoc();
    }
    public function deleteMeldungById($id): bool
    {
        $sql = "UPDATE lehre__vertiefungbi__meldung SET active=0 WHERE id=?";
        return $this->db->execute_query($sql, [$id]);
    }
    public function getRoundById($id): mysqli_result|bool
    {
        $sql = "SELECT * FROM lehre__vertiefungbi__rounds WHERE id=? AND active";
        return $this->db->execute_query($sql, [$id]);
    }
    public function getMeldungenByRoundId($round_id): array
    {
        $sql = "SELECT * FROM lehre__vertiefungbi__meldung WHERE round_id=? AND active ORDER BY lastname";
        $res = $this->db->execute_query($sql, [$round_id]);
        $meldungen = [];
        while ($meldung = $res->fetch_assoc()) {
            $meldungen[$meldung['id']]['id'] = $meldung['id'];
            $meldungen[$meldung['id']]['bewerbernummer'] = $meldung['bewerbernummer'];
            $meldungen[$meldung['id']]['matrikel'] = $meldung['matrikel'];
            $meldungen[$meldung['id']]['email'] = $meldung['email'];
            $meldungen[$meldung['id']]['timestamp'] = $meldung['timestamp'];
            $meldungen[$meldung['id']]['lastname'] = $meldung['lastname'];
            $meldungen[$meldung['id']]['firstname'] = $meldung['firstname'];
            $meldungen[$meldung['id']]['vertiefung_1'] = $meldung['vertiefung_1'];
            $meldungen[$meldung['id']]['vertiefung_2'] = $meldung['vertiefung_2'];
            $meldungen[$meldung['id']]['vertiefung_3'] = $meldung['vertiefung_3'];
            $meldungen[$meldung['id']]['vertiefung_4'] = $meldung['vertiefung_4'];
        }
        return $meldungen;
    }
    public function delRound($id): mysqli_result|bool
    {
        return $this->doStmt(
            "UPDATE lehre__vertiefungbi__rounds SET active=0 WHERE id=?",
            function ($stmt) use ($id) { $stmt->bind_param('i', $id);}
        );
    }
    public function addRound($semester, $sort_name, $timelimit, $timestart): mysqli_result|bool
    {
        return $this->doStmt(
            "INSERT INTO lehre__vertiefungbi__rounds
			SET
				name=?,
				sorted_name=?,
				active=1,
				timelimit=?,
				timestarting=?",
            function ($stmt) use ($semester, $sort_name, $timelimit, $timestart) {
                $stmt->bind_param('ssii', $semester, $sort_name, $timelimit, $timestart);
            }
        );
    }
    public function editRound($id, $semester, $sort_name, $timestart, $timelimit): mysqli_result|bool
    {

        return $this->doStmt(
            "UPDATE lehre__vertiefungbi__rounds
				SET
				name=?,
				sorted_name=?,
				timelimit=?,
				timestarting=?
				WHERE id =?",
            function ($stmt) use ($semester, $sort_name, $timelimit, $timestart, $id) {
                $stmt->bind_param('ssiii', $semester, $sort_name, $timelimit, $timestart, $id);
            }
        );
    }
    public function getVetiefungById($id): array|bool
    {
        $sql = "SELECT vertiefung FROM lehre__vertiefungbi__auswahl WHERE active AND id = ?";
        $result = $this->db->execute_query($sql, [$id]);
        return $result->num_rows == 1 ? $result->fetch_assoc() : false;
    }
    public function addVertiefung($vertiefung): bool
    {
        return $this->doStmt(
            "INSERT INTO lehre__vertiefungbi__auswahl SET vertiefung=?",
            function ($stmt) use ($vertiefung) {$stmt->bind_param('s', $vertiefung);}
        );
    }
    public function editVertiefung($vertiefung, $id): bool
    {
        return $this->doStmt("UPDATE lehre__vertiefungbi__auswahl SET vertiefung=? WHERE id=?", function ($stmt) use ($vertiefung, $id) { $stmt->bind_param('si', $vertiefung, $id);});
    }
    public function addLs2vert($lsid, $vertid): bool
    {
        return $this->doStmt(
            "INSERT INTO lehre__vertiefungbi__ls2vert SET lsid=?, vertid=?",
            function ($stmt) use ($lsid, $vertid) { $stmt->bind_param('ii', $lsid, $vertid); }
        );
    }
    public function deleteLs2vert($id)
    {
        $sql = "UPDATE lehre__vertiefungbi__ls2vert SET active = 0 WHERE id = ?";
        return $this->db->execute_query($sql, [$id]);
    }
    public function deleteVertiefung($id)
    {
        $sql = "UPDATE lehre__vertiefungbi__auswahl SET active = 0 WHERE id = ?";
        return $this->db->execute_query($sql, [$id]);
    }
    private function doStmt($query, callable $binder): bool
    {
        $stmt = $this->db->prepare($query);
        $binder($stmt);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }
    public function getVertiefungbi(bool $active = true): array
    {
        $vertiefungen_query = "SELECT * FROM `lehre__vertiefungbi__auswahl` ";
        if ($active) {
            $vertiefungen_query .= ' WHERE active ';
        }
        $vertiefungen_query .= ' ORDER BY querschnitt, vertiefung';
        $vertiefungen_req = $this->db->execute_query($vertiefungen_query);
        $vertiefung = [];
        // $vertiefung_qs = [];
        while ($myvert = $vertiefungen_req->fetch_assoc()) {
            //  if ($myvert['querschnitt'] != 1) {
            $vertiefung[$myvert['id']] = $myvert['vertiefung'];
            //  }
            //   $vertiefung_qs[$myvert['id']] = $myvert['vertiefung'];
        }
        return $vertiefung;
        // return ['vertiefung' => $vertiefung, 'vertiefung_qs' => $vertiefung_qs];
    }
    public function getMeldungByBewerberNummerAndRoundId($round_id, $bew_num)
    {
        $sql = "SELECT * FROM lehre__vertiefungbi__meldung WHERE bewerbernummer=? AND round_id=?";
        return $this->db->execute_query($sql, [$bew_num, $round_id]);
    }
    public function getMeldungByHash($hash)
    {
        $sql = "SELECT * FROM lehre__vertiefungbi__meldung WHERE submithash=?";
        return $this->db->execute_query($sql, [$hash]);
    }
    public function insertMeldung($round, $matrikel, $bewnum, $email, $lastname, $firstname, $vert1, $vert2, $vert3, $vert4): string|null
    {
        global $time;
        $myhash = gen_code(30);
        $statement = $this->db->prepare("INSERT INTO lehre__vertiefungbi__meldung(round_id,matrikel,bewerbernummer,email,lastname,firstname,vertiefung_1,vertiefung_2,vertiefung_3,vertiefung_4,timestamp,submithash) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)");
        $statement->bind_param('iissssiiiiis', $round, $matrikel, $bewnum, $email, $lastname, $firstname, $vert1, $vert2, $vert3, $vert4, $time, $myhash);
        return $statement->execute() ? $myhash : null;
    }
    public function getCurrentRounds(): array
    {
        global $time;
        $prop_round_result = $this->db->execute_query("SELECT * FROM lehre__vertiefungbi__rounds WHERE (timestarting IS NULL OR timestarting <= $time) AND timelimit > $time AND active ORDER BY timelimit");
        $prop_round = [];
        while ($prop_round_tmp = $prop_round_result->fetch_assoc()) {
            $prop_round[$prop_round_tmp['id']]['id'] = $prop_round_tmp['id'];
            $prop_round[$prop_round_tmp['id']]['name'] = $prop_round_tmp['name'];
            $prop_round[$prop_round_tmp['id']]['sorted_name'] = $prop_round_tmp['sorted_name'];
            $prop_round[$prop_round_tmp['id']]['timelimit'] = $prop_round_tmp['timelimit'];
        }
        return $prop_round;
    }
    public function getMgmtRounds(): array
    {
        $res = $this->db->execute_query("SELECT r.id, r.name, r.timestarting, r.timelimit, SUM(m.active) as meldungen FROM lehre__vertiefungbi__rounds r LEFT JOIN lehre__vertiefungbi__meldung m ON r.id=m.round_id WHERE r.active GROUP BY r.id ");
        $mgmtrounds = [];
        while ($round = $res->fetch_assoc()) {
            $mgmtrounds[$round['id']]['name'] = $round['name'];
            $mgmtrounds[$round['id']]['timestarting'] = $round['timestarting'];
            $mgmtrounds[$round['id']]['timelimit'] = $round['timelimit'];
            $mgmtrounds[$round['id']]['id'] = $round['id'];
            $mgmtrounds[$round['id']]['meldungen'] = $round['meldungen'];
        }
        return $mgmtrounds;
    }
    public function getRounds(): array
    {
        $prop_round_limited_req = $this->db->execute_query("SELECT * FROM lehre__vertiefungbi__rounds WHERE active ORDER BY timelimit DESC LIMIT 4");
        $round_max['value'] = 0;
        $round_max['id'] = 0;
        $round = [];
        while ($round_tmp = $prop_round_limited_req->fetch_assoc()) {
            $round[$round_tmp['id']] = $round_tmp['name'];
            if ($round_max['value'] < $round_tmp['timelimit']) {
                $round_max['value'] = $round_tmp['timelimit'];
                $round_max['id'] = $round_tmp['id'];
            }
        }
        return ['round' => $round, 'round_max' => $round_max];
    }
    public function getVertiefungsNotQuerschnitt(): array
    {
        $qs_qry = $this->db->execute_query("SELECT * FROM `lehre__vertiefungbi__auswahl` WHERE active AND !querschnitt ORDER BY vertiefung");
        $specialization = [];
        while ($qs_tmp = $qs_qry->fetch_assoc()) {
            $specialization[$qs_tmp['id']] = $qs_tmp['vertiefung'];
        }
        return $specialization;
    }
    public function getLst2Vert(): array
    {
        $qs2ls_qry = $this->db->execute_query("SELECT * FROM `lehre__vertiefungbi__ls2vert` WHERE active");
        $spec2ls = [];
        while ($qs2ls_tmp = $qs2ls_qry->fetch_assoc()) {
            $spec2ls[$qs2ls_tmp['id']]['chair'] = $qs2ls_tmp['lsid'];
            $spec2ls[$qs2ls_tmp['id']]['vert'] = $qs2ls_tmp['vertid'];
        }
        return $spec2ls;
    }

    public function getVerts(): array
    {
        global $userdata;
        $vertqry = "SELECT v.id, v.vertiefung FROM lehre__vertiefungbi__auswahl as v JOIN lehre__vertiefungbi__ls2vert as l ON l.vertid=v.id WHERE l.active AND v.active AND l.lsid=?";
        $vertiefung_get = $this->db->execute_query($vertqry, [$userdata['id']]);
        $vert = [];
        $vert_max['value'] = 0;
        $vert_max['id'] = 0;
        while ($vert_tmp = $vertiefung_get->fetch_assoc()) {
            $vert[$vert_tmp['id']] = $vert_tmp['vertiefung'];
            if ($vert_max['value'] < $vert_tmp['id']) {
                $vert_max['value'] = $vert_tmp['id'];
                $vert_max['id'] = $vert_tmp['id'];
            }
        }
        return ['vert' => $vert, 'vert_max' => $vert_max];
    }

    public function getStuds(string|int $get_round, string|int $get_vert): array
    {
        $studqry = "SELECT id, lastname, firstname, email, vertiefung_1 
                    FROM lehre__vertiefungbi__meldung 
                    WHERE active AND round_id=?
                    AND (vertiefung_1=? OR vertiefung_2=? OR vertiefung_3=? OR vertiefung_4=?) 
                    ORDER BY lastname";
        $params = [$get_round, $get_vert, $get_vert, $get_vert, $get_vert];
        $stud_v_req = $this->db->execute_query($studqry, $params);
        $studs = [];
        while ($studs_t = $stud_v_req->fetch_assoc()) {
            $leitfach = $studs_t['vertiefung_1'] == $get_vert ? 'x' : '';
            $studs[$studs_t['id']]['leitfach'] = $leitfach;
            $studs[$studs_t['id']]['lastname'] = $studs_t['lastname'];
            $studs[$studs_t['id']]['firstname'] = $studs_t['firstname'];
            $studs[$studs_t['id']]['email'] = $studs_t['email'];
        }
        return $studs;
    }
}
