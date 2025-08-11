<?php

class RotationAssignModel
{
    public function __construct(private readonly mysqli $db)
    {
    }

    public function getActiveLists(): array
    {
        $lists_query = "SELECT * FROM rotation__lists WHERE active ORDER BY faktor ASC";
        $lists_req = $this->db->execute_query($lists_query);
        $lists = [];
        while ($lists_tmp = $lists_req->fetch_assoc()) {
            $lists[$lists_tmp['id']]['text'] = $lists_tmp['text'];
            $lists[$lists_tmp['id']]['faktor'] = $lists_tmp['faktor'];
            $lists[$lists_tmp['id']]['tag'] = $lists_tmp['tag'];
            $lists[$lists_tmp['id']]['amount'] = $lists_tmp['amount'];
        }
        return $lists;
    }

    public function getNextAssignableYear(): int
    {
        global $time;
        $zut_qry = "SELECT MAX(year) as maxyear FROM rotation__zuteilung";
        $zut_max_db = $this->db->execute_query($zut_qry);
        $newyear = date('Y', $time);
        if ($zut_max_db->num_rows == 1) {
            $zut_max = $zut_max_db->fetch_assoc();
            $newyear = $zut_max['maxyear'];
        }
        return $newyear + 1;
    }

    public function getChairsWithWeights(): array
    {
        $chair_req = $this->db->execute_query("SELECT id, shortname, weight_rotation FROM lehrstuhl WHERE active");
        $lst = [];
        $weight_rotation = [];

        while ($chairs = $chair_req->fetch_assoc()) {
            $lst[$chairs['id']] = $chairs['shortname'];
            $weight_rotation[$chairs['id']] = $chairs['weight_rotation'];
        }

        return ['lst' => $lst, 'weight_rotation' => $weight_rotation];
    }

    public function getAssignedChairs(): array
    {
        $zut_req = $this->db->execute_query("SELECT * FROM rotation__assigned");
        $zutrot = [];
        $zutls = [];

        while ($zut = $zut_req->fetch_assoc()) {
            $zutls[$zut['lehrstuhl_id']][] = $zut['rotation_id'];
            $zutrot[$zut['rotation_id']][] = $zut['lehrstuhl_id'];
        }

        return ['zutrot' => $zutrot, 'zutls' => $zutls];
    }

    public function getPreviousAssignments(): array
    {
        $recalc_qry = $this->db->execute_query("SELECT MAX(year) as maxyear, rotation_id, lehrstuhl_id, slot FROM `rotation__zuteilung` GROUP BY lehrstuhl_id, rotation_id");
        $list_assignment = [];
        while ($recalc = $recalc_qry->fetch_assoc()) {
            $list_assignment[$recalc['maxyear']][$recalc['rotation_id']][$recalc['slot']] = $recalc['lehrstuhl_id'];
        }
        return $list_assignment;
    }

    public function storeAssignments(string $addqry): void
    {
        if (!empty($addqry)) {
            $this->db->multi_query($addqry);
        }
    }

    public function getYearsForView(int $rotation_id)
    {
        $sql = "SELECT year FROM rotation__zuteilung WHERE rotation_id=? GROUP BY year ORDER BY year ASC";
        return $this->db->execute_query($sql, [$rotation_id]);
    }

    public function getZuteilungForYear(int $rotation_id, int $year)
    {
        $query = "
            SELECT l.shortname, z.slot
            FROM rotation__zuteilung z
            JOIN lehrstuhl l ON z.lehrstuhl_id = l.id
            WHERE z.rotation_id = '$rotation_id' AND z.year = '$year'
            ORDER BY z.slot ASC
        ";
        return $this->db->execute_query($query);
    }

    public function getRangeForRotation(int $rotation_id)
    {
        $sql = "SELECT MIN(year) as minyear, MAX(year) as maxyear FROM rotation__zuteilung WHERE rotation_id = ?";
        return $this->db->execute_query($sql, [$rotation_id]);
    }

    public function calculateAssignments($lists, $newyear, $endyear, $limit_notinrow, $notzugeteilt_penalty, $assignment_bonus): array
    {
        $lst = [];
        $weight_rotation = [];
        $selected_chair = [];
        $assigned_points = [];

        $chair_req = $this->db->execute_query("SELECT id, shortname, weight_rotation FROM lehrstuhl WHERE active");
        while ($chairs = $chair_req->fetch_assoc()) {
            $lst[$chairs['id']] = $chairs['shortname'];
            $weight_rotation[$chairs['id']] = $chairs['weight_rotation'];
        }

        $zut_req = $this->db->execute_query("SELECT * FROM rotation__assigned");
        $zutrot = [];
        $zutls = [];
        while ($zut = $zut_req->fetch_assoc()) {
            $zutls[$zut['lehrstuhl_id']][] = $zut['rotation_id'];
            $zutrot[$zut['rotation_id']][] = $zut['lehrstuhl_id'];
        }

        $recalc_qry = $this->db->execute_query("SELECT MAX(year) as maxyear, rotation_id, lehrstuhl_id, slot FROM rotation__zuteilung GROUP BY lehrstuhl_id, rotation_id");
        $list_assignment = [];
        while ($recalc = $recalc_qry->fetch_assoc()) {
            $list_assignment[$recalc['maxyear']][$recalc['rotation_id']][$recalc['slot']] = $recalc['lehrstuhl_id'];
        }

        $ls_penalty = [];
        $tmp_recalc = [];
        $it_max = 0;

        for ($current_year = $newyear; $current_year <= $endyear; $current_year++) {
            foreach ($lists as $listkey => $list) {
                for ($n = 1; $n <= $list['amount']; $n++) {
                    if (isset($zutrot[$listkey])) {
                        foreach ($zutrot[$listkey] as $assigned_ls) {
                            $ls_penalty[$current_year][$assigned_ls] ??= 0;

                            if (isset($tmp_recalc[$assigned_ls][$listkey][$n]) && $tmp_recalc[$assigned_ls][$listkey][$n] != 0) {
                                $ls_penalty[$current_year][$assigned_ls] += $current_year - $tmp_recalc[$assigned_ls][$listkey][$n] - $list['faktor'] + $weight_rotation[$assigned_ls];
                            } else {
                                $check_qry = "SELECT MAX(year) AS maxyear FROM rotation__zuteilung WHERE rotation_id=? AND lehrstuhl_id=? AND slot='$n'";
                                $check = $this->db->execute_query($check_qry, [$listkey, $assigned_ls])->fetch_assoc();
                                if ($check['maxyear'] == null) {
                                    $ls_penalty[$current_year][$assigned_ls] += $notzugeteilt_penalty;
                                } else {
                                    $ls_penalty[$current_year][$assigned_ls] += $current_year - $check['maxyear'] - $list['faktor'] + $weight_rotation[$assigned_ls];
                                }
                            }
                        }
                    }
                }
            }

            foreach ($lst as $lsid => $ls) {
                if (isset($zutls[$lsid])) {
                    $lsassign = count($zutls[$lsid]);
                    if (!isset($ls_penalty[$current_year][$lsid])) {
                        $ls_penalty[$current_year][$lsid] = 0;
                    }
                    $ls_penalty[$current_year][$lsid] -= ($lsassign * $assignment_bonus);
                }
            }

            foreach ($lists as $listkey => $list) {
                for ($n = 1; $n <= $list['amount']; $n++) {
                    $myassign = [];
                    if (!empty($zutrot[$listkey])) {
                        foreach ($zutrot[$listkey] as $assigned_ls) {
                            $myassign[$assigned_ls] = $ls_penalty[$current_year][$assigned_ls] ?? 0;
                        }
                    }

                    arsort($myassign);
                    $keys = array_keys($myassign);

                    $selected = false;
                    $j = 1;
                    $k = 0;
                    while (!$selected) {
                        if ($j < $limit_notinrow) {
                            if (isset($list_assignment[$current_year - $j][$listkey][$n]) &&
                                $list_assignment[$current_year - $j][$listkey][$n] == $keys[$k]) {
                                $k++;
                                $j = 1;
                            } else {
                                $j++;
                            }
                        } else {
                            $selected = true;
                            if ($k > $it_max) {
                                $it_max = $k;
                            }
                        }
                    }

                    $list_assignment[$current_year][$listkey][$n] = $keys[$k];
                    $tmp_recalc[$keys[$k]][$listkey][$n] = $current_year;
                    if (!isset($selected_chair[$keys[$k]][$listkey])) {
                        $selected_chair[$keys[$k]][$listkey] = 0;
                    }
                    $selected_chair[$keys[$k]][$listkey]++;
                    $assigned_points[$current_year][$listkey][$n][$keys[$k]] = $ls_penalty[$current_year][$keys[$k]];
                    $ls_penalty[$current_year][$keys[$k]] = -1000;
                }
            }
        }

        $it_max++;

        return [
            'lst' => $lst,
            'weight_rotation' => $weight_rotation,
            'zutrot' => $zutrot,
            'zutls' => $zutls,
            'list_assignment' => $list_assignment,
            'assigned_points' => $assigned_points,
            'selected_chair' => $selected_chair,
            'it_max' => $it_max
        ];
    }

}
