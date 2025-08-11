<?php

namespace koinon\key_figures\models;

use DateMalformedStringException;
use DateTime;
use mysqli;
use mysqli_result;

class KPIsTeachingModel
{
    private readonly ?string $url_lang;
    public function __construct(
        protected mysqli $db
    ) {
        global $url_lang;
        $this->url_lang = $url_lang;
    }

    /**
     * Get active semesters that have ended, ordered by start date and semester ID
     * Limited to last 7 semesters
     *
     * @return array{
     *     semester: array<int, string>,
     *     semester_tumonline: array<string, int>,
     *     semester_max: array{value: DateTime|string|null, id: int|null}
     * }
     * @throws DateMalformedStringException
     */
    public function getCompletedActiveSemesters(): array
    {
        $query = "SELECT * FROM semester 
                 WHERE active 
                 AND enddate < CURRENT_DATE 
                 ORDER BY startdate DESC, semesterid DESC 
                 LIMIT 7";

        $result = $this->db->execute_query($query);

        if (!($result instanceof mysqli_result)) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }

        /** @var array<int, string> $semester */
        $semester = [];
        /** @var array<string, int> $semester_tumonline */
        $semester_tumonline = [];
        /** @var array{value: DateTime|string|null, id: int|null} $semester_max */
        $semester_max = ['value' => null, 'id' => null];


        while (($semester_tmp = $result->fetch_assoc()) !== null) {
            if (
                !isset($semester_tmp['semesterid'])
                || !isset($semester_tmp['title'])
                || !isset($semester_tmp['tumonline_short'])
                || !isset($semester_tmp['startdate'])
            ) {
                continue;
            }

            $semesterId = (int) $semester_tmp['semesterid'];
            $startDate = new DateTime((string) $semester_tmp['startdate']);

            $semester_ma = isset($semester_max['value']) && $semester_max['value'] instanceof DateTime
                ? $semester_max['value']
                : null;

            $semester[$semesterId] = (string) $semester_tmp['title'];
            $semester_tumonline[(string) $semester_tmp['tumonline_short']] = $semesterId;

            if ($semester_ma === null || $semester_ma < $startDate) {
                $semester_max['value'] = $startDate;
                $semester_max['id'] = $semesterId;
            }
        }

        $result->free_result();

        return [
            'semester' => $semester,
            'semester_tumonline' => $semester_tumonline,
            'semester_max' => $semester_max
        ];
    }



    /**
     * Get active chairs with their departments
     *
     * @return array{
     *     chairs: array<int|string, array{
     *         chair: string|float|int,
     *         req: string|int|float,
     *         fa: string|float|int,
     *         kostenstelle: string|int|float,
     *         faid: string|int|float
     *     }>,
     *     lsid: array<int, int>,
     *     fa: array<int|string, string>
     * }
     */

    public function getActiveChairsWithDepartments(): array
    {
        $query = "SELECT l.id, l.kostenstelle, l.shortname, l.tumonline_orgid, l.weight_rotation, l.department, f.title_short 
              FROM lehrstuhl l 
              JOIN department f ON l.department=f.id 
              WHERE l.deputat_req AND l.active 
              ORDER BY l.department ASC, l.shortname ASC";

        $result = $this->db->execute_query($query);

        if (!($result instanceof mysqli_result)) {
            $_SESSION['error'] = vars('database_error');
            error_log("Query failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }

        /** @var array<int, array{chair: string, req: string|int|float, fa: string, kostenstelle: string|int, faid: string|int}> $chairs */
        $chairs = [];
        /** @var array<int, int> $lsid */
        $lsid = [];
        /** @var array<string|int, string> $fa */
        $fa = [];

        while (($row = $result->fetch_assoc()) !== null) {
            if (!isset($row['id'], $row['shortname'], $row['tumonline_orgid'], $row['weight_rotation'],
                $row['department'], $row['title_short'], $row['kostenstelle'])) {
                continue;
            }

            $chairs[$row['id']] = [
                'chair' => $row['shortname'],
                'req' => $row['weight_rotation'],
                'fa' => $row['title_short'],
                'kostenstelle' => $row['kostenstelle'],
                'faid' => $row['department']
            ];

            $lsid[(int)$row['tumonline_orgid']] = (int)$row['id'];
            $fa[(int)$row['department']] = (string)$row['title_short'];
        }

        $result->free_result();

        return [
            'chairs' => $chairs,
            'lsid' => $lsid,
            'fa' => $fa
        ];
    }



    /**
     * Get teaching load data for chairs
     *
     * @param string $semesterIds Comma-separated list of semester IDs
     * @return array{
     *     chairs: array<int, array{
     *         department: float|int|string,
     *         fid: int,
     *         lehrverpflichtung: float,
     *         submitted_lv: float,
     *         submitted_ab: float,
     *         total_ab: float,
     *         lv_ist: float,
     *         lv_isttot: float
     *     }>,
     *     departments: array<int, float|int|string>
     * }
     */
    public function getTeachingLoadData(string $semesterIds): array
    {
        $query = "SELECT 
        lehrstuhl_id,
        f.id as fid,
        f.title_short as department,
        SUM(lehrverpflichtung) as lehrverpflichtung,
        SUM(submit_lv) as submitted_lv,
        SUM(submit_ab) as submitted_ab,
        SUM(total_ab) as total_ab
    FROM lehrdeputat__user u 
    JOIN lehrdeputat__round r ON u.round_id=r.id 
    JOIN lehrstuhl l ON u.lehrstuhl_id=l.id 
    JOIN department f ON l.department=f.id 
    WHERE r.semesterid IN (?) 
    AND u.active 
    AND u.submitted 
    AND l.active 
    AND l.deputat_req 
    GROUP BY u.lehrstuhl_id";

        $result = $this->db->execute_query($query, [$semesterIds]);

        if (!($result instanceof mysqli_result)) {
            $_SESSION['error'] = vars('database_error');
            error_log("Query failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }

        /** @var array<int, array{
         *     department: float|int|string,
         *     fid: int,
         *     lehrverpflichtung: float,
         *     submitted_lv: float,
         *     submitted_ab: float,
         *     total_ab: float,
         *     lv_ist: float,
         *     lv_isttot: float
         * }> $chairs
         */
        $chairs = [];
        /** @var array<int, float|int|string> $departments */
        $departments = [];

        while (($row = $result->fetch_assoc()) !== null) {
            if (!isset($row['lehrstuhl_id'], $row['fid'], $row['department'],
                $row['lehrverpflichtung'], $row['submitted_lv'],
                $row['submitted_ab'], $row['total_ab'])) {
                continue;
            }

            $chairId = (int)$row['lehrstuhl_id'];
            $fid = (int)$row['fid'];

            $submittedLv = (float)$row['submitted_lv'];
            $submittedAb = (float)$row['submitted_ab'];
            $totalAb = (float)$row['total_ab'];

            $chairs[$chairId] = [
                'department' => $row['department'],
                'fid' => $fid,
                'lehrverpflichtung' => (float)$row['lehrverpflichtung'],
                'submitted_lv' => $submittedLv,
                'submitted_ab' => $submittedAb,
                'total_ab' => $totalAb,
                'lv_ist' => $submittedAb + $submittedLv,
                'lv_isttot' => $totalAb + $submittedLv
            ];

            $departments[$fid] = $row['department'];
        }

        $result->free_result();

        return [
            'chairs' => $chairs,
            'departments' => $departments
        ];
    }

    /**
     * Get total teaching load data for active and submitted users in specified semesters
     *

     * @param string $semesterIds Comma-separated list of semester IDs
     * @return array{lehrverpflichtung: float, submitted_sws: float}|null Returns teaching load totals or null on failure
     */
    public function getTotalTeachingLoad(string $semesterIds): ?array
    {
        $query = "SELECT 
        SUM(lehrverpflichtung) as lehrverpflichtung, 
        (SUM(submit_lv) + SUM(total_ab)) as submitted_sws 
    FROM lehrdeputat__user u 
    JOIN lehrdeputat__round r ON u.round_id = r.id 
    WHERE r.semesterid IN (?) 
    AND u.active 
    AND u.submitted";

        $result = $this->db->execute_query($query, [$semesterIds]);

        if (!($result instanceof mysqli_result)) {
            return null;
        }

        $row = $result->fetch_assoc();
        if (!$row) {
            return null;
        }

        return [
            'lehrverpflichtung' => (float)$row['lehrverpflichtung'],
            'submitted_sws' => (float)$row['submitted_sws']
        ];
    }


    /**
     * Get aggregated exam data for specified semesters
     *
     * @param string $semesterIds Comma-separated list of semester IDs
     * @return array{
     *     myPruefData: array<string, array{
     *         teilnehmer: int,
     *         weighted_credits: float
     *     }>,
     *     sum_weighted_credits: float
     * }|null Returns aggregated exam data or null on failure
     */
    public function getAggregatedExamData(string $semesterIds): ?array
    {
        $query = "SELECT 
        lehrstuhl,
        anzteilnehmerbewertet,
        pruefcredits 
    FROM lehre__pruefungen 
    WHERE semester IN (?) 
    ORDER BY lehrstuhl ASC";

        $result = $this->db->execute_query($query, [$semesterIds]);

        if (!($result instanceof mysqli_result)) {
            return null;
        }

        /** @var array<string, array{teilnehmer: int, weighted_credits: float}> $myPruefData */
        $myPruefData = [];
        $sum_weighted_credits = 0.0;

        while ($row = $result->fetch_assoc()) {
            if (!isset($row['lehrstuhl'], $row['anzteilnehmerbewertet'], $row['pruefcredits'])) {
                continue;
            }

            $lehrstuhl = (string)$row['lehrstuhl'];
            $teilnehmer = (int)$row['anzteilnehmerbewertet'];
            $weightedCredits = $teilnehmer * (float)$row['pruefcredits'];

            if (!isset($myPruefData[$lehrstuhl])) {
                $myPruefData[$lehrstuhl] = [
                    'teilnehmer' => 0,
                    'weighted_credits' => 0.0
                ];
            }

            $myPruefData[$lehrstuhl]['teilnehmer'] += $teilnehmer;
            $myPruefData[$lehrstuhl]['weighted_credits'] += $weightedCredits;
            $sum_weighted_credits += $weightedCredits;
        }

        $result->free_result();

        return [
            'myPruefData' => $myPruefData,
            'sum_weighted_credits' => $sum_weighted_credits
        ];
    }

    /**
     * Gets teaching load data for each chair for specified semesters
     *
     * @param string $semesterIds Comma-separated list of semester IDs
     * @return array<int, array{
     *     lehrverpflichtung: float,
     *     submitted_lv: float,
     *     submitted_ab: float,
     *     total_ab: float
     * }>|null Returns teaching load data by chair ID or null on failure
     */
    public function getChairTeachingLoad(string $semesterIds): ?array
    {
        $query = "SELECT 
        lehrstuhl_id,
        SUM(lehrverpflichtung) as lehrverpflichtung,
        SUM(submit_lv) as submitted_lv,
        SUM(submit_ab) as submitted_ab,
        SUM(total_ab) as total_ab
    FROM lehrdeputat__user u 
    JOIN lehrdeputat__round r ON u.round_id = r.id 
    LEFT JOIN lehrstuhl l ON u.lehrstuhl_id = l.id 
    WHERE r.semesterid IN (?) 
        AND u.active 
        AND u.submitted 
        AND l.active 
        AND l.deputat_req 
        AND l.kennzahlen_req 
    GROUP BY u.lehrstuhl_id";

        $result = $this->db->execute_query($query, [$semesterIds]);

        if (!($result instanceof mysqli_result)) {
            error_log("Query failed: " . $this->db->error);
            return null;
        }

        /** @var array<int, array{
         *     lehrverpflichtung: float,
         *     submitted_lv: float,
         *     submitted_ab: float,
         *     total_ab: float
         * }> $teachingLoad
         */
        $teachingLoad = [];

        while ($row = $result->fetch_assoc()) {
            if (!isset($row['lehrstuhl_id'], $row['lehrverpflichtung'],
                $row['submitted_lv'], $row['submitted_ab'], $row['total_ab'])) {
                continue;
            }

            $chairId = (int)$row['lehrstuhl_id'];
            $teachingLoad[$chairId] = [
                'lehrverpflichtung' => (float)$row['lehrverpflichtung'],
                'submitted_lv' => (float)$row['submitted_lv'],
                'submitted_ab' => (float)$row['submitted_ab'],
                'total_ab' => (float)$row['total_ab']
            ];
        }

        $result->free_result();

        return $teachingLoad;
    }

    /**
     * Gets active student work categories
     *
     * @return array<int, array{txt: string, count: int}> Array of categories with their text and count
     */
    public function getActiveWorkCategories(): array
    {
        $sql = "SELECT id, art_short as art FROM lehrdeputat__sa_category WHERE active";
        $categories = [];

        $result = $this->db->query($sql);
        if (!($result instanceof mysqli_result)) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }
        while ($row = $result->fetch_assoc()) {
            $categories[(int)$row['id']] = [
                'txt' => (string)$row['art'],
                'count' => 0
            ];
        }

        return $categories;
    }


    /**
     * Gets student work statistics by chair and category
     * @param array<int|string, array{chair: float|int|string, req: float|int|string, fa: float|int|string, kostenstelle: float|int|string, faid: float|int|string}> $chairs
     * @param string $semesterIds Comma-separated list of semester IDs
     * @return array{
     *     workData: array<int|string, array{
     *         chair: string,
     *         fa: string,
     *         categories: array<int, int>
     *     }>,
     *     categoryTotals: array<int, int>
     * }
     */
    public function getStudentWorkStats(string $semesterIds, array $chairs): array
    {
        $sql = "SELECT a.lehrstuhl_id, l.department, a.sa_category, 
            COUNT(DISTINCT a.matrikel) as countab 
            FROM lehrdeputat__arbeiten a 
            JOIN lehrdeputat__submitted s ON a.round_id=s.round_id 
            JOIN lehrdeputat__round r ON s.round_id=r.id 
            JOIN lehrstuhl l ON a.lehrstuhl_id=l.id 
            WHERE r.semesterid IN (?) AND a.active 
            AND l.active AND l.deputat_req AND l.kennzahlen_req 
            GROUP BY a.lehrstuhl_id, a.sa_category 
            ORDER BY l.department ASC";

        $result = $this->db->execute_query($sql, [$semesterIds]);
        if (!($result instanceof mysqli_result)) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }
        $workData = [];
        $categoryTotals = [];

        while ($row = $result->fetch_assoc()) {
            $chairId = $row['lehrstuhl_id'];

            // Initialize chair data if not exists
            if (!isset($workData[$chairId])) {
                $workData[$chairId] = [
                    'chair' => (string)$chairs[$chairId]['chair'],
                    'fa' => (string)$chairs[$chairId]['fa']
                ];
            }

            // Add category count for this chair
            $workData[$chairId]['categories'][(int)$row['sa_category']] = (int)$row['countab'];

            // Update category total
            $categoryTotals[$row['sa_category']] =
                ($categoryTotals[$row['sa_category']] ?? 0) + $row['countab'];
        }

        return [
            'workData' => $workData,
            'categoryTotals' => $categoryTotals
        ];
    }

    /**
     * Gets detailed exam data with adjustment factors for specified semesters
     *
     * @param string $semesterIds Comma-separated list of semester IDs
     * @return array{
     *     myPruefData: array<string, array{
     *         teilnehmer: float,
     *         weighted_credits: float
     *     }>,
     *     sum_weighted_credits: float
     * }|null Returns detailed exam data or null on failure
     */
    public function getDetailedExamData(string $semesterIds): ?array
    {
        $query = "SELECT p.lehrstuhl, p.anzteilnehmerbewertet, p.pruefcredits, a.faktor 
             FROM lehre__pruefungen p 
             LEFT JOIN lehre__pruefungen_anrechnung a ON (
                 p.pruefnr = a.pruefung 
                 AND p.lehrstuhl = a.lehrstuhl 
                 AND p.semester = a.semesterid
             ) 
             WHERE p.semester IN (?) 
             ORDER BY p.lehrstuhl ASC";

        $result = $this->db->execute_query($query, [$semesterIds]);

        if (!($result instanceof mysqli_result)) {
            error_log("Query failed: " . $this->db->error);
            return null;
        }

        /** @var array<string, array{teilnehmer: float, weighted_credits: float}> $myPruefData */
        $myPruefData = [];
        $sum_weighted_credits = 0.0;

        while ($row = $result->fetch_assoc()) {
            if (!isset($row['lehrstuhl'], $row['anzteilnehmerbewertet'], $row['pruefcredits'])) {
                continue;
            }

            $chairId = (string)$row['lehrstuhl'];
            $factor = isset($row['faktor']) ? (float)$row['faktor'] : 1.0;
            $participants = (float)$row['anzteilnehmerbewertet'] * $factor;
            $weightedCredits = $participants * (float)$row['pruefcredits'];

            if (!isset($myPruefData[$chairId])) {
                $myPruefData[$chairId] = [
                    'teilnehmer' => 0.0,
                    'weighted_credits' => 0.0
                ];
            }

            $myPruefData[$chairId]['teilnehmer'] += $participants;
            $myPruefData[$chairId]['weighted_credits'] += $weightedCredits;
            $sum_weighted_credits += $weightedCredits;
        }

        $result->free_result();

        return [
            'myPruefData' => $myPruefData,
            'sum_weighted_credits' => $sum_weighted_credits
        ];
    }

    /**
     * Gets exam data assigned to chairs other than the original chair
     *
     * @param string $semesterIds Comma-separated list of semester IDs
     * @return array{
     *     myPruefData: array<string, array{
     *         teilnehmer: float,
     *         weighted_credits: float
     *     }>,
     *     sum_weighted_credits: float
     * }|null Returns assigned exam data or null on failure
     */
    public function getAssignedExamData(string $semesterIds): ?array
    {
        $query = "SELECT a.lehrstuhl, p.anzteilnehmerbewertet, p.pruefcredits, a.faktor 
             FROM lehre__pruefungen p 
             JOIN lehre__pruefungen_anrechnung a ON (
                 p.pruefnr = a.pruefung 
                 AND p.lehrstuhl <> a.lehrstuhl 
                 AND p.semester = a.semesterid
             ) 
             WHERE p.semester IN (?) 
             ORDER BY p.lehrstuhl ASC";

        $result = $this->db->execute_query($query, [$semesterIds]);

        if (!($result instanceof mysqli_result)) {
            error_log("Query failed: " . $this->db->error);
            return null;
        }

        /** @var array<string, array{teilnehmer: float, weighted_credits: float}> $myPruefData */
        $myPruefData = [];
        $sum_weighted_credits = 0.0;

        while ($row = $result->fetch_assoc()) {
            if (!isset($row['lehrstuhl'], $row['anzteilnehmerbewertet'], $row['pruefcredits'], $row['faktor'])) {
                continue;
            }

            $chairId = (string)$row['lehrstuhl'];
            $participants = (float)$row['anzteilnehmerbewertet'] * (float)$row['faktor'];
            $weightedCredits = $participants * (float)$row['pruefcredits'];

            if (!isset($myPruefData[$chairId])) {
                $myPruefData[$chairId] = [
                    'teilnehmer' => 0.0,
                    'weighted_credits' => 0.0
                ];
            }

            $myPruefData[$chairId]['teilnehmer'] += $participants;
            $myPruefData[$chairId]['weighted_credits'] += $weightedCredits;
            $sum_weighted_credits += $weightedCredits;
        }

        $result->free_result();

        return [
            'myPruefData' => $myPruefData,
            'sum_weighted_credits' => $sum_weighted_credits
        ];
    }

    /**
     * Gets imported exam records with their corresponding semesters
     *
     * @return array<array{
     *     id: int,
     *     title: string,
     *     timestamp: string|float|int,
     *     semester: string
     * }>
     */
    public function getImportedExamsData(): array
    {
        $query = "SELECT i.id, i.title, i.timestamp, 
              GROUP_CONCAT(DISTINCT s.tumonline_short) as semester 
              FROM `lehre__pruefungen` p 
              JOIN semester s ON p.semester=s.semesterid 
              JOIN lehre__pruefungen_import i ON p.import=i.id 
              GROUP BY i.id";

        $result = $this->db->query($query);

        if (!($result instanceof mysqli_result)) {
            $_SESSION['error'] = vars('database_error');
            error_log("Query failed: " . $this->db->error);
            return [];
        }

        $importedData = [];
        while ($row = $result->fetch_assoc()) {
            if (!isset($row['id'], $row['title'], $row['timestamp'], $row['semester'])) {
                continue;
            }

            $importedData[] = [
                'id' => (int)$row['id'],
                'title' => (string)$row['title'],
                'timestamp' => $row['timestamp'],
                'semester' => (string)$row['semester']
            ];
        }

        $result->free_result();

        return $importedData;
    }

    /**
     * Imports exam data from a CSV file into the database.
     *
     * @param string $title The title of the import.
     * @param string $filePath The path to the CSV file.
     * @param array<int, int> $lsid Mapping of chair identifiers to their database IDs.
     * @param array<string, int> $roundTumonline Mapping of semester identifiers to their database IDs.
     * @param int $userId The ID of the user performing the import.
     * @return array{errors: int, not_imported_chairs: string} Summary of the import process.
     */
    public function importExamData(
        string $title,
        string $filePath,
        array $lsid,
        array $roundTumonline,
        int $userId
    ): array {
        $errorsImport = 0;
        $notImportedChairs = '';

        // Insert import metadata
        $this->db->execute_query("INSERT INTO lehre__pruefungen_import (title, edited) VALUES ('" . $this->db->real_escape_string($title) . "', '" . $userId . "')");
        $stmtImport = $this->db->insert_id;

        // Prepare statement for exam data insertion
        $stmt = $this->db->prepare(
            "INSERT INTO lehre__pruefungen (lehrstuhl, pruefnr, modulnr, prueftitel, semester, modulcredits, pruefcredits, anzteilnehmerges, anzteilnehmerbewertet, import)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );

        if (!$stmt) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }

        $stmtlst = 0;
        $stmtpruefnr = '';
        $stmtmodulnr = '';
        $stmtprueftitel = '';
        $stmtsemester = 0;
        $stmtmodulcredits = '';
        $stmtpruefcredits = '';
        $stmtanzteilnehmerges = 0;
        $stmtanzteilnehmerbewertet = 0;

        if (!$stmt->bind_param(
            "isssissiii",
            $stmtlst,
            $stmtpruefnr,
            $stmtmodulnr,
            $stmtprueftitel,
            $stmtsemester,
            $stmtmodulcredits,
            $stmtpruefcredits,
            $stmtanzteilnehmerges,
            $stmtanzteilnehmerbewertet,
            $stmtImport
        )) {
            $_SESSION['error'] = vars('database_error');
            error_log("Binding failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }

        // Process CSV file
        if (($handle = fopen($filePath, "r")) !== false) {
            // Skip the header row
            fgetcsv($handle, 0, ",");
            $row = 0;
            while (($data = fgetcsv($handle, null, ",")) !== false) {

                $num = count($data);
                if ($num != 10) {
                    $errorsImport++;
                    continue;
                }
                $row++;

                if ($row < 2 || $data[6] < 1) {
                    continue;
                }

                // Add credits
                if (substr((string)$data[5], -2, 1) == "T") {
                    $data[7] = (float)$data[6] / (float)substr((string)$data[5], -1, 1);
                } else {
                    $data[7] = $data[6];
                }

                // Decimal separator
                $data[6] = str_replace(",", ".", $data[6]);

                // Skip chairs without DB entry
                if (!isset($lsid[$data[0]])) {
                    $notImportedChairs .= '<br />' . $data[0] . '-' . $data[3];
                    continue;
                }

                $stmtlst = $lsid[$data[0]];
                $stmtpruefnr = $data[2];
                $stmtmodulnr = $data[5];
                $stmtprueftitel = $data[3];
                $stmtsemester = $roundTumonline[$data[4]];
                $stmtmodulcredits = $data[6];
                $stmtpruefcredits = $data[7];
                $stmtanzteilnehmerges = $data[8];
                $stmtanzteilnehmerbewertet = $data[9];

                if (!$stmt->execute()) {
                    $errorsImport++;
                }
            }
            fclose($handle);
        }

        $stmt->close();

        return [
            'errors' => $errorsImport,
            'not_imported_chairs' => $notImportedChairs
        ];
    }

    /**
     * Fetches a record from the lehre__pruefungen_import table by ID.
     *
     * @param int $id The ID of the record to fetch.
     * @return array<string, string|float|int|null>|null The fetched record as an associative array, or null if not found.
     */
    public function getImportById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM lehre__pruefungen_import WHERE id = ?");
        if (!$stmt) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }

        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if (!($result instanceof mysqli_result)) {
            $_SESSION['error'] = vars('database_error');
            error_log("Query failed: " . $this->db->error);
            return [];
        }
        $record = $result->fetch_assoc();
        $stmt->close();

        return $record ?: null;
    }

    /**
     * Deletes exam records and their corresponding import record by import ID.
     *
     * @param int $importId The ID of the import to delete.
     * @return void
     * @throws \RuntimeException If the query fails.
     */
    public function deleteImportById(int $importId): void
    {
        $stmt1 = $this->db->prepare("DELETE FROM lehre__pruefungen WHERE import = ?");
        if (!$stmt1) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }
        $stmt1->bind_param("i", $importId);
        if (!$stmt1->execute()) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }
        $stmt1->close();

        $stmt2 = $this->db->prepare("DELETE FROM lehre__pruefungen_import WHERE id = ?");
        if (!$stmt2) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }
        $stmt2->bind_param("i", $importId);
        if (!$stmt2->execute()) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }
        $stmt2->close();
    }
}
