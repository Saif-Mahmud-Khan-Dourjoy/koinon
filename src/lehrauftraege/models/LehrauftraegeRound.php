<?php

namespace koinon\lehrauftraege\models;

use mysqli_ext;

class LehrauftraegeRound
{
    public function __construct(private readonly mysqli_ext $db)
    {

    }
    /**
     * @return array<int, array{rounds: string, rounds_sorted: string}>
     */
    public function getRoundsActive(): array
    {
        return $this->getRounds("SELECT * FROM lehrauftrag__round WHERE active ORDER BY timelimit DESC");
    }

    public function getRoundsForNewLA(): array
    {
        // $round for New LA.
        $round_data_la = $this->getRounds("SELECT DISTINCT r.* FROM lehrauftrag__round AS r JOIN lehrauftrag__dozenten AS d ON r.id=d.round_id WHERE r.active AND d.active ORDER BY timelimit DESC");
        $round_la = $round_data_la['rounds'];
        return $round_la;
    }
    public function getRoundsForAllLA(): array
    {
        // $round for All LA.
        $round_data_all = $this->getRounds("SELECT DISTINCT r.*
                                                    FROM lehrauftrag__round AS r
                                                    LEFT JOIN lehrauftrag__dozenten AS d ON r.id = d.round_id AND d.active
                                                    LEFT JOIN lehrauftrag__verlaengerung AS v ON v.round_id = r.id AND v.active
                                                    WHERE r.active
                                                    ORDER BY r.timelimit DESC;");
        $round_all = $round_data_all['rounds'];
        return $round_all;
    }
    /**
     * @return array<int, array{rounds: string, rounds_sorted: string}>
     */
    private function getRounds($query): array
    {
        $result = $this->db->query($query);
        $rounds = [0 => vars('all')];
        $rounds_sorted = [0 => vars('all')];

        while ($row = $result->fetch_assoc()) {
            $rounds[$row['id']] = $row['name'];
            $rounds_sorted[$row['id']] = $row['sorted_name'];
        }

        return [
            'rounds' => $rounds,
            'rounds_sorted' => $rounds_sorted
        ];
    }
    public function getLaRoundsByTime(int $time): array
    {
        $today_date = date('Y-m-d', $time);
        $prop_round_result = $this->db->query("
            SELECT * FROM lehrauftraege__application__round__new WHERE (start_date_application_round IS NOT NULL OR start_date_application_round <= $today_date) 
            AND deadline_application_round > $today_date 
            AND active = '1'
            ORDER BY deadline_application_round ASC
        ");
        $prop_round = [];
        while ($prop_round_tmp = $prop_round_result->fetch_assoc()) {
            $prop_round[$prop_round_tmp['id']]['id']	= $prop_round_tmp['id'];
            $prop_round[$prop_round_tmp['id']]['name']	= $prop_round_tmp['application_round_name'];
            $prop_round[$prop_round_tmp['id']]['sorted_name']	= $prop_round_tmp['abbreviation'];
            $prop_round[$prop_round_tmp['id']]['timelimit']	= $prop_round_tmp['deadline_application_round'];
            $round_options[$prop_round_tmp['id']] = $prop_round_tmp['application_round_name'];
        }
        return $prop_round;
    }
}
