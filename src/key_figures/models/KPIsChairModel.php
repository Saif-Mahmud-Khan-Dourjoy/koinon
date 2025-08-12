<?php

namespace koinon\key_figures\models;

use mysqli;
use mysqli_result;

class KPIsChairModel
{
    public function __construct(
        protected mysqli $db
    ) {

    }

    /**
     * @param array<string|int , string|null|int> $userdata
     * @return array<string, scalar|null>
     */
    public function get_ls_info(array $userdata): array
    {
        $sql = "SELECT name, central_teaching, leitung_id, manager, kostenstelle FROM lehrstuhl WHERE id=?";
        $stmt = $this->db->execute_query($sql, [$userdata['org']]);
        if (!$stmt instanceof mysqli_result) {
            return [];
        }

        $result = $stmt->fetch_assoc();

        return $result ?: [];
    }

    /**
     * @return array<array<string, scalar|null>>
     */
    public function get_round_req(): array
    {
        $sql = "SELECT * FROM semester WHERE active AND enddate < CURRENT_DATE ORDER BY startdate DESC, semesterid DESC LIMIT 7";
        $stmt = $this->db->execute_query($sql);
        if (!$stmt instanceof mysqli_result) {
            return [];
        }

        $result = $stmt->fetch_all(MYSQLI_ASSOC);

        return $result ?: [];
    }

    /**
     * @param array<string|int , string|null|int> $userdata
     * @param int $get_round
     * @return list<array<string, scalar|null>>
     */
    public function get_pruef_req(array $userdata, int $get_round): array
    {
        $sql = "SELECT prueftitel, pruefcredits,sum(anzteilnehmerbewertet) as anzteilnehmerbewertet FROM `lehre__pruefungen` WHERE lehrstuhl=? AND semester=? GROUP BY prueftitel,pruefcredits ORDER By prueftitel;";
        $stmt = $this->db->execute_query($sql, [$userdata['org'], $get_round]);
        if (!$stmt instanceof mysqli_result) {
            return [];
        }

        $result = $stmt->fetch_all(MYSQLI_ASSOC);

        return $result ?: [];
    }

    /**
     * @param array<string|int , string|null|int> $userdata
     * @param int $current_year
     * @param int $years_start
     * @return list<array<string, scalar|null>>
     */
    public function get_drittmittel_req(array $userdata, int $current_year, int $years_start): array
    {
        $sql = "SELECT * FROM `kennzahlen__drittmittel` WHERE year<? AND year>=? AND chair=? ORDER BY year DESC";
        $stmt =  $this->db->execute_query($sql, [$current_year, $years_start, $userdata['org']]);
        if (!$stmt instanceof mysqli_result) {
            return [];
        }

        $result = $stmt->fetch_all();

        return $result ?: [];
    }

    /**
     * @param array<string|int , string|null|int> $userdata
     * @param int $current_year
     * @param int $years_start
     * @return list<array<string, scalar|null>>
     */
    public function get_einnahmen_req(array $userdata, int $current_year, int $years_start): array
    {
        $sql = "SELECT * FROM `kennzahlen__einnahmen` WHERE year<? AND year>=? AND chair=? ORDER BY year DESC";
        $stmt =  $this->db->execute_query($sql, [$current_year, $years_start, $userdata['org']]);
        if (!$stmt instanceof mysqli_result) {
            return [];
        }

        $result = $stmt->fetch_all();

        return $result ?: [];
    }

    /**
     * @param array<string, scalar|null> $ls_info
     * @return array<string, scalar|null>|null
     */
    public function get_calc_numbers(array $ls_info): ?array
    {
        // Use prepared statement with parameter binding
        $kostenstelle = !empty($ls_info['kostenstelle']) ? $ls_info['kostenstelle'] : '0';
        $sql = "SELECT * FROM `kennzahlen__calculation` WHERE Kostenstelle = ?";

        $stmt = $this->db->execute_query($sql, [$kostenstelle]);
        if (!$stmt instanceof mysqli_result) {
            return null;
        }
        $calc = $stmt->fetch_assoc();
        if (is_array($calc)) {
            foreach ($calc as $item => $value) {
                if ($item != "kostenstelle") {
                    $calc[$item] = number_format((float)$value, 3, ',', '.');
                }
            }
        } else { // for the debug
            $calc = [
                'Kostenstelle' => 0,
                'WM_dauerhaft' => 0.0,
                'WM_befristet' => 0.0,
                'WM_Summe' => 0.0,
                'WM_sonstige' => 0.0,
                'PF_WS19SS20' => 0.0,
                'PF_WS20SS21' => 0.0,
                'PF_WS21SS22' => 0.0,
                'PF_Mittelwert' => 0.0,
                'LUFV_WS19SS20' => 0.0,
                'LUFV_WS20SS21' => 0.0,
                'LUFV_WS21SS22' => 0.0,
                'LUFV_Mittelwert' => 0.0,
                'DM_2019' => 0.0,
                'DM_2020' => 0.0,
                'DM_2021' => 0.0,
                'DM_Mittelwert' => 0.0,
                'EE_2019' => 0.0,
                'EE_2020' => 0.0,
                'EE_2021' => 0.0,
                'EE_Mittelwert' => 0.0,
                'Stellen' => 0.0,
                'Vergl_IST' => 0.0
            ];//
        }
        return $calc;
    }
}
