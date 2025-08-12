<?php

namespace koinon\thesis_offer\model;

use DateTime;
use mysqli;
use mysqli_result;
use PHPMailer\PHPMailer\Exception;

class ThesisOfferExportModel
{
    public function __construct(protected mysqli $db)
    {
    }

    /**
     * @param string $semester
     * @return array<string, string>|null
     */
    public function getSemesterDetails(string $semester): ?array
    {
        $sql = "SELECT startdate, enddate FROM semester WHERE active AND tumonline_short = ?";
        $query = $this->db->execute_query($sql, [$semester]);

        if (!($query instanceof \mysqli_result)) {
            return null;
        }

        /** @var array<string, string>|false $result */
        $result = $query->fetch_assoc();

        return $result === false ? null : $result;
    }

    /**
     * @param array<string, string>|null $semesterData
     * @return array<int, array{aplic_count: int, thesis_offer_id: int, title: string}>
     */
    public function getPastSemesterThesisOffers(?array $semesterData): array
    {
        $sql = "
        SELECT COUNT(*) AS aplic_count, thesis_offer_id, title 
        FROM lehre__abschlussarbeiten_offer_students a 
        INNER JOIN lehre__abschlussarbeiten_offer b ON a.thesis_offer_id = b.id
        WHERE a.active AND b.active 
        AND b.date_created >= ?
        AND b.valid_until <= ?
        GROUP BY thesis_offer_id, title
    ";

        if ($semesterData === null) {
            return []; // or throw an exception if that makes sense
        }

        $query = $this->db->execute_query($sql, [$semesterData['startdate'], $semesterData['enddate']]);

        if (!($query instanceof \mysqli_result)) {
            return [];
        }

        /** @var array<int, array{aplic_count: int, thesis_offer_id: int, title: string}> $results */
        $results = $query->fetch_all(MYSQLI_ASSOC);

        return $results;
    }

    /**
     * @param int $thesisOfferId
     * @return int
     */
    public function getSelectedStudentsCount(int $thesisOfferId): int
    {
        $sql = "
        SELECT COUNT(*) AS accepted 
        FROM lehre__abschlussarbeiten_offer_students 
        WHERE active = 1 AND status = 3 AND thesis_offer_id = ?
    ";

        $query = $this->db->execute_query($sql, [$thesisOfferId]);

        if (!($query instanceof \mysqli_result)) {
            return 0;
        }

        $row = $query->fetch_assoc();

        if ($row === false || !isset($row['accepted'])) {
            return 0;
        }

        return (int) $row['accepted'];
    }

    /**
     * @param string $languageColumn
     * @return array<int, array{
     *     id: int,
     *     title: string,
     *     start_date: string,
     *     end_date: string,
     *     supervisor: string,
     *     sdg_names: string|null
     * }>
     */
    public function getCurrentSemesterThesisOffers(string $languageColumn): array
    {
        $query = $this->db->execute_query("
        SELECT o.id, o.title, o.date_created AS start_date, o.valid_until AS end_date, 
               o.username AS supervisor, 
               GROUP_CONCAT(s.$languageColumn ORDER BY s.id ASC SEPARATOR ', ') AS sdg_names
        FROM lehre__abschlussarbeiten_offer o
        LEFT JOIN source__sdg s ON FIND_IN_SET(s.id, o.sdg_id)
        WHERE o.active = 1
        GROUP BY o.id
    ");

        if (!($query instanceof \mysqli_result)) {
            return [];
        }

        $results = $query->fetch_all(MYSQLI_ASSOC);

        // Optional: assert types explicitly
        /** @var array<int, array{
         *     id: int,
         *     title: string,
         *     start_date: string,
         *     end_date: string,
         *     supervisor: string,
         *     sdg_names: string|null
         * }> */
        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'title' => (string) $row['title'],
            'start_date' => (string) $row['start_date'],
            'end_date' => (string) $row['end_date'],
            'supervisor' => (string) $row['supervisor'],
            'sdg_names' => isset($row['sdg_names']) ? (string) $row['sdg_names'] : null,
        ], $results);
    }


    /**
     * @param int $thesisOfferId
     * @return int
     */
    public function getApplicationCount(int $thesisOfferId): int
    {
        $sql = "
        SELECT COUNT(*) AS applic 
        FROM lehre__abschlussarbeiten_offer_students 
        WHERE active AND thesis_offer_id = ?
    ";

        $query = $this->db->execute_query($sql, [$thesisOfferId]);

        if (!($query instanceof \mysqli_result)) {
            return 0;
        }

        $row = $query->fetch_assoc();

        return isset($row['applic']) ? (int) $row['applic'] : 0;
    }

    /**
     * @return array<int, array{
     *     name: string|null,
     *     vorname: string|null,
     *     matrikel: string|null,
     *     title: string,
     *     supervisor: string
     * }>
     */
    public function getClosedOffers(): array
    {
        $query = $this->db->execute_query("
        SELECT a.name, a.vorname, a.matrikel, b.title, b.username AS supervisor 
        FROM lehre__abschlussarbeiten_offer b
        LEFT JOIN lehre__abschlussarbeiten_offer_students a ON a.thesis_offer_id = b.id 
        WHERE a.active = 1 AND b.active = 1 AND b.status = 1 AND a.status = 3
    ");

        if (!($query instanceof \mysqli_result)) {
            return [];
        }

        $result = $query->fetch_all(MYSQLI_ASSOC);

        // Manually cast/shape each result row to ensure type safety
        return array_map(
            static fn (array $row): array => [
                'name'       => isset($row['name']) ? (string) $row['name'] : null,
                'vorname'    => isset($row['vorname']) ? (string) $row['vorname'] : null,
                'matrikel'   => isset($row['matrikel']) ? (string) $row['matrikel'] : null,
                'title'      => (string) $row['title'],
                'supervisor' => (string) $row['supervisor'],
            ],
            $result
        );
    }

    /**
     * @return array<string, string>
     */
    public function getAvailableSemesters(): array
    {
        $query = $this->db->execute_query("
        SELECT * FROM semester 
        WHERE startdate < '" . date("Y-m-d") . "' 
        ORDER BY enddate DESC 
        LIMIT 6
    ");

        if (!($query instanceof \mysqli_result)) {
            return [];
        }

        $semesters = [];
        while ($row = $query->fetch_assoc()) {
            if (isset($row['tumonline_short'], $row['title'])) {
                $semesters[(string)$row['tumonline_short']] = (string)$row['title'];
            }
        }

        return $semesters;
    }

}
