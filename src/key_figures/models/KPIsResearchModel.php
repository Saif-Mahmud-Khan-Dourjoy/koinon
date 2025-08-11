<?php

namespace koinon\key_figures\models;

use mysqli;
use mysqli_result;

class KPIsResearchModel
{
    public function __construct(
        private readonly mysqli $db
    ) {
    }

    /**
     * Fetches all departments with their IDs and short titles.
     *
     * @return array<int, string> An associative array where the key is the department ID and the value is the short title.
     */
    public function getDepartments(): array
    {
        $query = "SELECT id, title_short FROM department";
        $result = $this->db->execute_query($query);

        if (!($result instanceof mysqli_result)) {
            error_log("Query failed: " . $this->db->error);
            return [];
        }

        /** @var array<int, string> $departments */
        $departments = [];
        while ($row = $result->fetch_assoc()) {
            if (!isset($row['id'], $row['title_short'])) {
                continue;
            }
            $departments[(int)$row['id']] = (string)$row['title_short'];
        }

        $result->free_result();
        return $departments;
    }

    /**
     * Fetches active chairs with their details.
     *
     * @return array{
     *     chairs: array<int, array{
     *         chair: string,
     *         req: float,
     *         faid: int
     *     }>,
     *     chair_id: array<string, int>,
     *     kststelle: array<int, int>
     * }
     */
    public function getActiveChairs(): array
    {
        $query = "SELECT l.id, l.shortname, l.kostenstelle, l.lrz, l.weight_rotation, l.department 
                  FROM lehrstuhl l 
                  WHERE l.deputat_req AND l.active 
                  ORDER BY l.department, l.shortname";

        $result = $this->db->execute_query($query);

        if (!($result instanceof mysqli_result)) {
            error_log("Query failed: " . $this->db->error);
            return [
                'chairs' => [],
                'chair_id' => [],
                'kststelle' => []
            ];
        }

        /** @var array<int, array{chair: string, req: float, faid: int}> $chairs */
        $chairs = [];
        /** @var array<string, int> $chair_id */
        $chair_id = [];
        /** @var array<int, int> $kststelle */
        $kststelle = [];

        while ($row = $result->fetch_assoc()) {
            if (!isset($row['id'], $row['shortname'], $row['kostenstelle'], $row['lrz'], $row['weight_rotation'], $row['department'])) {
                continue;
            }

            $chairs[(int)$row['id']] = [
                'chair' => (string)$row['shortname'],
                'req' => (float)$row['weight_rotation'],
                'faid' => (int)$row['department']
            ];
            $chair_id[(string)$row['lrz']] = (int)$row['id'];
            $kststelle[(int)$row['kostenstelle']] = (int)$row['id'];
        }

        $result->free_result();

        return [
            'chairs' => $chairs,
            'chair_id' => $chair_id,
            'kststelle' => $kststelle
        ];
    }


    /**
     * Fetches all chairs with their details where kostenstelle > 0.
     *
     * @return array{
     *     chair_all: array<int, array{
     *         name: string,
     *         faid: int,
     *         kostenstelle: int,
     *         kennzahlen: int,
     *         kennzahlen_delegate: int
     *     }>,
     *     kststelleall: array<int, int>
     * }
     */
    public function getChairsWithKostenstelle(): array
    {
        $query = "SELECT l.id, l.shortname, l.kostenstelle, l.department, l.kennzahlen_req, l.kennzahlen_delegate 
                  FROM lehrstuhl l 
                  WHERE l.kostenstelle > 0 
                  ORDER BY l.department, l.shortname";

        $result = $this->db->execute_query($query);

        if (!($result instanceof mysqli_result)) {
            error_log("Query failed: " . $this->db->error);
            return [
                'chair_all' => [],
                'kststelleall' => []
            ];
        }

        /** @var array<int, array{name: string, faid: int, kostenstelle: int, kennzahlen: int, kennzahlen_delegate: int}> $lsall */
        $lsall = [];
        /** @var array<int, int> $kststelleall */
        $kststelleall = [];

        while ($row = $result->fetch_assoc()) {
            if (!isset($row['id'], $row['shortname'], $row['kostenstelle'], $row['department'], $row['kennzahlen_req'], $row['kennzahlen_delegate'])) {
                continue;
            }

            $lsall[(int)$row['id']] = [
                'name' => (string)$row['shortname'],
                'faid' => (int)$row['department'],
                'kostenstelle' => (int)$row['kostenstelle'],
                'kennzahlen' => (int)$row['kennzahlen_req'],
                'kennzahlen_delegate' => (int)$row['kennzahlen_delegate']
            ];

            $kststelleall[(int)$row['kostenstelle']] = (int)$row['id'];
        }

        $result->free_result();

        return [
            'chair_all' => $lsall,
            'kststelleall' => $kststelleall
        ];
    }

    /**
     * Fetches financial data for chairs based on the given start year.
     *
     * @param int $startYearEinnahmen The starting year for fetching data.
     * @return array{
     *     sum_drittmittel: array<int, array<int, float>>,
     *     sum_einnahmen: array<int, array<int, float>>
     * }
     */
    public function getFinancialData(int $startYearEinnahmen): array
    {
        $queryDrittmittel = "SELECT chair, year, 
            (einnahmen_land + einnahmen_bund + einnahmen_eu + 
            einnahmen_dfg_sonst + einnahmen_dfg_sfb + einnahmen_dfg_exini + 
            einnahmen_dfg_exstra + einnahmen_stiftung + einnahmen_stiftprof + 
            einnahmen_privat + einnahmen_privat_sonst) as mysum 
            FROM `kennzahlen__drittmittel` 
            WHERE year >= $startYearEinnahmen";

        $queryEinnahmen = "SELECT chair, year, 
            (betrieb + neben) as mysum 
            FROM `kennzahlen__einnahmen` 
            WHERE year >= $startYearEinnahmen";

        $resultDrittmittel = $this->db->execute_query($queryDrittmittel);
        $resultEinnahmen = $this->db->execute_query($queryEinnahmen);

        if (!($resultDrittmittel instanceof mysqli_result) || !($resultEinnahmen instanceof mysqli_result)) {
            error_log("Query failed: " . $this->db->error);
            return [
                'sum_drittmittel' => [],
                'sum_einnahmen' => []
            ];
        }

        /** @var array<int, array<int, float>> $sumDrittmittel */
        $sumDrittmittel = [];
        /** @var array<int, array<int, float>> $sumEinnahmen */
        $sumEinnahmen = [];

        while ($row = $resultDrittmittel->fetch_assoc()) {
            if (!isset($row['year'], $row['chair'], $row['mysum'])) {
                continue;
            }
            $sumDrittmittel[(int)$row['year']][(int)$row['chair']] = (float)$row['mysum'];
        }

        while ($row = $resultEinnahmen->fetch_assoc()) {
            if (!isset($row['year'], $row['chair'], $row['mysum'])) {
                continue;
            }
            $sumEinnahmen[(int)$row['year']][(int)$row['chair']] = (float)$row['mysum'];
        }

        $resultDrittmittel->free_result();
        $resultEinnahmen->free_result();

        return [
            'sum_drittmittel' => $sumDrittmittel,
            'sum_einnahmen' => $sumEinnahmen
        ];
    }

    /**
     * Inserts promotion data into the database.
     *
     * @param int $year The year for the promotion data.
     * @param array<int, int> $promoCounter An associative array where the key is the chair ID and the value is the promotion amount.
     * @return array{successCount: int, notImported: array<int, string>} Summary of the import process.
     */
    public function insertPromotionData(int $year, array $promoCounter): array
    {
        $stmt = $this->db->prepare("INSERT INTO kennzahlen__prom_habil (`chair`, `year`, `type`, `amount`) VALUES (?,?,?,?)");

        if (!$stmt) {
            error_log("Prepare failed: " . $this->db->error);
            return ['successCount' => 0, 'notImported' => []];
        }

        $chair = 0;
        $type = 1;
        $promo = 0;
        $successCount = 0;
        $notImported = [];

        if (!$stmt->bind_param("iiii", $chair, $year, $type, $promo)) {
            error_log("Binding parameters failed: " . $stmt->error);
            return ['successCount' => 0, 'notImported' => []];
        }

        foreach ($promoCounter as $id => $promodata) {
            $chair = $id;
            $promo = $promodata;

            if (!$stmt->execute()) {
                error_log("Execute failed for chair ID $chair: " . $stmt->error);
                $notImported[$chair] = "Failed to insert data";
            } else {
                $successCount++;
            }
        }

        $stmt->close();

        return [
            'successCount' => $successCount,
            'notImported' => $notImported
        ];
    }

    /**
     * Deletes promotion data for a specific year.
     *
     * @param int $year The year for which the data should be deleted.
     * @return bool True if the deletion was successful, false otherwise.
     */
    public function deletePromotionData(int $year): bool
    {
        $query = "DELETE FROM `kennzahlen__prom_habil` WHERE year = ?";
        $stmt = $this->db->prepare($query);

        if (!$stmt) {
            error_log("Prepare failed: " . $this->db->error);
            return false;
        }

        if (!$stmt->bind_param("i", $year)) {
            error_log("Binding parameters failed: " . $stmt->error);
            return false;
        }

        $success = $stmt->execute();
        if (!$success) {
            error_log("Execute failed: " . $stmt->error);
        }

        $stmt->close();
        return $success;
    }

    /**
     * Fetches promotion and habilitation data grouped by year.
     *
     * @return array<int, array{prom?: float, habil?: float}> An associative array with years as keys and promotion/habilitation data as values.
     */
    public function getPromotionAndHabilitationData(): array
    {
        $queryProm = "SELECT year, SUM(amount) as counted FROM `kennzahlen__prom_habil` WHERE type=1 GROUP BY year";
        $queryHabil = "SELECT year, SUM(amount) as counted FROM `kennzahlen__prom_habil` WHERE type=2 GROUP BY year";

        $resultProm = $this->db->execute_query($queryProm);
        $resultHabil = $this->db->execute_query($queryHabil);

        if (!($resultProm instanceof mysqli_result) || !($resultHabil instanceof mysqli_result)) {
            error_log("Query failed: " . $this->db->error);
            return [];
        }

        /** @var array<int, array{prom?: float, habil?: float}> $yearsList */
        $yearsList = [];

        while ($row = $resultProm->fetch_assoc()) {
            if (isset($row['year'], $row['counted'])) {
                $yearsList[(int)$row['year']]['prom'] = (float)$row['counted'];
            }
        }

        while ($row = $resultHabil->fetch_assoc()) {
            if (isset($row['year'], $row['counted'])) {
                $yearsList[(int)$row['year']]['habil'] = (float)$row['counted'];
            }
        }

        $resultProm->free_result();
        $resultHabil->free_result();

        return $yearsList;
    }

    /**
     * Inserts Drittmittel data into the database.
     *
     * @param int $year The year for the data.
     * @param array<int, array<int, mixed>> $rowData An array of data to insert.
     * @param array<int, int> $kststelleall Mapping of kostenstelle to chair ID.
     * @return array{successCount: int, notImported: array<int, string>} Summary of the import process.
     */
    public function insertDrittmittelData(int $year, array $rowData, array $kststelleall): array
    {
        $stmt = $this->db->prepare("INSERT INTO kennzahlen__drittmittel (`chair`, `year`, `einnahmen_land`, `einnahmen_bund`, `einnahmen_eu`, `einnahmen_dfg_sonst`, `einnahmen_dfg_sfb`, `einnahmen_dfg_exini`, `einnahmen_dfg_exstra`, `einnahmen_stiftung`, `einnahmen_stiftprof`, `einnahmen_privat`, `einnahmen_privat_sonst`)
                                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");

        if (!$stmt) {
            error_log("Prepare failed: " . $this->db->error);
            return ['successCount' => 0, 'notImported' => []];
        }

        $chair = 0;
        $einnahme_land = $einnahme_bund = $einnahme_eu = $einnahme_dfg_sonst = $einnahme_dfg_sfb = 0.0;
        $einnahme_dfg_exini = $einnahme_dfg_exstra = $einnahme_stiftung = $einnahme_stiftprof = 0.0;
        $einnahme_privat = $einnahme_privat_sonst = 0.0;

        if (!$stmt->bind_param("iiddddddddddd", $chair, $year, $einnahme_land, $einnahme_bund, $einnahme_eu, $einnahme_dfg_sonst, $einnahme_dfg_sfb, $einnahme_dfg_exini, $einnahme_dfg_exstra, $einnahme_stiftung, $einnahme_stiftprof, $einnahme_privat, $einnahme_privat_sonst)) {
            error_log("Binding parameters failed: " . $stmt->error);
            return ['successCount' => 0, 'notImported' => []];
        }

        $successCount = 0;
        $notImported = [];

        foreach ($rowData as $kenndata) {
            if (!isset($kststelleall[$kenndata[0]])) {
                if (strlen((string) $kenndata[0]) == 10) {
                    $notImported[$kenndata[0]] = $kenndata[1];
                }
                continue;
            }

            $chair = $kststelleall[$kenndata[0]];
            $einnahme_land = $kenndata[3] ?? 0.0;
            $einnahme_bund = $kenndata[4] ?? 0.0;
            $einnahme_eu = $kenndata[5] ?? 0.0;
            $einnahme_dfg_sonst = $kenndata[6] ?? 0.0;
            $einnahme_dfg_sfb = $kenndata[7] ?? 0.0;
            $einnahme_dfg_exini = $kenndata[8] ?? 0.0;
            $einnahme_dfg_exstra = $kenndata[9] ?? 0.0;
            $einnahme_stiftung = $kenndata[11] ?? 0.0;
            $einnahme_stiftprof = $kenndata[12] ?? 0.0;
            $einnahme_privat = $kenndata[13] ?? 0.0;
            $einnahme_privat_sonst = $kenndata[14] ?? 0.0;

            if (!$stmt->execute()) {
                error_log("Execute failed for chair ID $chair: " . $stmt->error);
                $notImported[$kenndata[0]] = "Failed to insert data";
            } else {
                $successCount++;
            }
        }

        $stmt->close();

        return [
            'successCount' => $successCount,
            'notImported' => $notImported
        ];
    }

    /**
     * Inserts Einnahmen data into the database.
     *
     * @param int $year The year for the data.
     * @param array<int, array<int, mixed>> $rowData2 An array of data to insert.
     * @param array<int, int> $kststelleall Mapping of kostenstelle to chair ID.
     * @return array{successCount: int, notImported: array<int, string>} Summary of the import process.
     */
    public function insertEinnahmenData(int $year, array $rowData2, array $kststelleall): array
    {
        $stmt = $this->db->prepare("INSERT INTO kennzahlen__einnahmen (`chair`, `year`, `betrieb`, `neben`) VALUES (?,?,?,?)");

        if (!$stmt) {
            error_log("Prepare failed: " . $this->db->error);
            return ['successCount' => 0, 'notImported' => []];
        }

        $chair = 0;
        $betrieb = $neben = 0.0;

        if (!$stmt->bind_param("iidd", $chair, $year, $betrieb, $neben)) {
            error_log("Binding parameters failed: " . $stmt->error);
            return ['successCount' => 0, 'notImported' => []];
        }

        $successCount = 0;
        $notImported = [];

        foreach ($rowData2 as $kenndata2) {
            if (!isset($kststelleall[$kenndata2[0]])) {
                if (strlen((string) $kenndata2[0]) == 10) {
                    $notImported[$kenndata2[0]] = $kenndata2[1];
                }
                continue;
            }

            $chair = $kststelleall[$kenndata2[0]];
            $betrieb = $kenndata2[3] ?? 0.0;
            $neben = $kenndata2[4] ?? 0.0;

            if (!$stmt->execute()) {
                error_log("Execute failed for chair ID $chair: " . $stmt->error);
                $notImported[$kenndata2[0]] = "Failed to insert data";
            } else {
                $successCount++;
            }
        }

        $stmt->close();

        return [
            'successCount' => $successCount,
            'notImported' => $notImported
        ];
    }

    /**
     * Deletes Drittmittel and Einnahmen data for a specific year.
     *
     * @param int $year The year for which the data should be deleted.
     * @return bool True if both deletions were successful, false otherwise.
     */
    public function deleteFinancialData(int $year): bool
    {
        $queryDrittmittel = "DELETE FROM `kennzahlen__drittmittel` WHERE year = ?";
        $queryEinnahmen = "DELETE FROM `kennzahlen__einnahmen` WHERE year = ?";

        $stmtDrittmittel = $this->db->prepare($queryDrittmittel);
        $stmtEinnahmen = $this->db->prepare($queryEinnahmen);

        if (!$stmtDrittmittel || !$stmtEinnahmen) {
            error_log("Prepare failed: " . $this->db->error);
            return false;
        }

        if (!$stmtDrittmittel->bind_param("i", $year) || !$stmtEinnahmen->bind_param("i", $year)) {
            error_log("Binding parameters failed: " . $this->db->error);
            return false;
        }

        $successDrittmittel = $stmtDrittmittel->execute();
        $successEinnahmen = $stmtEinnahmen->execute();

        $stmtDrittmittel->close();
        $stmtEinnahmen->close();

        return $successDrittmittel && $successEinnahmen;
    }

    /**
     * Fetches the count of Drittmittel records grouped by year.
     *
     * @return array<int, array{dritt: int}> An associative array with years as keys and counts as values.
     */
    public function getDrittmittelCountsByYear(): array
    {
        $query = "SELECT year, COUNT(*) as counted FROM `kennzahlen__drittmittel` GROUP BY year";
        $result = $this->db->execute_query($query);

        if (!($result instanceof mysqli_result)) {
            error_log("Query failed: " . $this->db->error);
            return [];
        }

        $yearsList = [];
        while ($row = $result->fetch_assoc()) {
            if (isset($row['year'], $row['counted'])) {
                $yearsList[(int)$row['year']]['dritt'] = (int)$row['counted'];
            }
        }

        $result->free_result();

        return $yearsList;
    }

    /**
     * Fetches the total sum of promotions grouped by chair for a given year range.
     *
     * @param int $startYear The starting year (inclusive).
     * @param int $endYear The ending year (exclusive).
     * @return array{promsum: array<int, float>, sumtot: float} An array containing the sums per chair and the total sum.
     */
    public function getPromotionSumsByChair(int $startYear, int $endYear): array
    {
        $query = "SELECT chair, SUM(amount) as totalsum 
                  FROM `kennzahlen__prom_habil` 
                  WHERE year >= ? AND year < ? 
                  GROUP BY chair";

        $stmt = $this->db->prepare($query);

        if (!$stmt) {
            error_log("Prepare failed: " . $this->db->error);
            return ['promsum' => [], 'sumtot' => 0.0];
        }

        if (!$stmt->bind_param("ii", $startYear, $endYear)) {
            error_log("Binding parameters failed: " . $stmt->error);
            return ['promsum' => [], 'sumtot' => 0.0];
        }

        if (!$stmt->execute()) {
            error_log("Execute failed: " . $stmt->error);
            return ['promsum' => [], 'sumtot' => 0.0];
        }

        $result = $stmt->get_result();
        $promsum = [];
        $sumtot = 0.0;
        if (!($result instanceof mysqli_result)) {
            error_log("Query failed: " . $this->db->error);
            return ['promsum' => [], 'sumtot' => 0];
        }

        while ($row = $result->fetch_assoc()) {
            $promsum[(int)$row['chair']] = (float)$row['totalsum'];
            $sumtot += (float)$row['totalsum'];
        }

        $stmt->close();

        return ['promsum' => $promsum, 'sumtot' => $sumtot];
    }

    /**
     * Fetches promotion and habilitation data grouped by chair, year, and type.
     *
     * @param int $startYear The starting year (inclusive).
     * @return array<int, array<int, array<int, float>>> A nested array with chair, year, and type as keys and amounts as values.
     */
    public function getPromotionHabilData(int $startYear): array
    {
        $query = "SELECT chair, year, type, amount FROM `kennzahlen__prom_habil` WHERE year >= ?";
        $stmt = $this->db->prepare($query);

        if (!$stmt) {
            error_log("Prepare failed: " . $this->db->error);
            return [];
        }

        if (!$stmt->bind_param("i", $startYear)) {
            error_log("Binding parameters failed: " . $stmt->error);
            return [];
        }

        if (!$stmt->execute()) {
            error_log("Execute failed: " . $stmt->error);
            return [];
        }

        $result = $stmt->get_result();
        $prom = [];
        if (!($result instanceof mysqli_result)) {
            error_log("Query failed: " . $this->db->error);
            return [];
        }

        while ($row = $result->fetch_assoc()) {
            $chair = (int)$row['chair'];
            $year = (int)$row['year'];
            $type = (int)$row['type'];
            $amount = (float)$row['amount'];

            $prom[$chair][$year][$type] = $amount;
        }

        $stmt->close();

        return $prom;
    }
}
