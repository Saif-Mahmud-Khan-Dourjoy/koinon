<?php

namespace koinon\core_infrastructure\models;

use koinon\models\common\study_program\Studiengang;
use mysqli;

readonly class ExaminersModel
{
    public function __construct(private mysqli $db)
    {
    }

    /**
     * @param array<int|string, int|string|null> $userdata
     * @return array<int, Studiengang>|null
     */
    public function getStudyPrograms(array $userdata): ?array
    {
        if ($userdata['user_type'] >= 4 && $userdata['user_type'] < 5) {
            $query = "
                    SELECT id, name
                    FROM studiengang
                    WHERE active
                      AND FIND_IN_SET(id, (
                          SELECT study_responsible
                          FROM user__admin
                          WHERE user_id = ?
                      )) > 0
            ";
            $stmt = $this->db->prepare($query);
            if (!$stmt) {
                return null;
            }
            $stmt->bind_param("i", $userdata['id']);
            $stmt->execute();
            $result = $stmt->get_result();
            if (!$result) {
                return null;
            }
            return array_map(fn ($row) => new Studiengang(
                $row['id'],
                $row['name'],
                '', // short
                null, // pruefberechtigte
                null, // last_sync
                0, // kennzahl
                0, // tumonline_id
                null, // organization
                0, // buendel
                0 // degree
            ), $result->fetch_all(MYSQLI_ASSOC));
        } else {

            return Studiengang::all();
        }
    }

    /**
     * @return array<array<string, string|int>>
     */
    public function getExaminers(int $user_id, float $user_type, string $filter_studyprogram = '', string $filter_studyprogram_admin = ''): array
    {
        global $db;

        if ($user_type >= 4 && $user_type < 5) {

            $query_examiners_admin = "
            SELECT u.lastname, u.firstname, s.name AS studiengang, s.id AS sid
            FROM user u
            JOIN user__admin ua ON ua.user_id = ?
            JOIN lehre__pruefberechtigte p ON p.user_id = u.id
            JOIN studiengang s ON p.studiengang_id = s.id
            WHERE FIND_IN_SET(s.id, ua.study_responsible) > 0 $filter_studyprogram_admin
            ORDER BY s.kennzahl ASC, u.lastname ASC
        ";

            $stmt = $db->prepare($query_examiners_admin);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        } else {
            $query_examiners = "
            SELECT u.lastname, u.firstname, s.name AS studiengang, s.id AS sid
            FROM user u
            JOIN lehre__pruefberechtigte p ON p.user_id = u.id
            JOIN studiengang s ON p.studiengang_id = s.id
            $filter_studyprogram
            ORDER BY s.kennzahl ASC, u.lastname ASC
        ";

            return $db->execute_query($query_examiners)->fetch_all(MYSQLI_ASSOC);
        }
    }

}
