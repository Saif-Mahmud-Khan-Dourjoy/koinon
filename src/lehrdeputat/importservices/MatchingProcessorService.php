<?php

namespace koinon\lehrdeputat\importservices;

use Exception;
use koinon\lehrdeputat\model\LehrdeputatImportModel;
use PhpOffice\PhpSpreadsheet\IOFactory;

readonly class MatchingProcessorService
{
    public function __construct(private LehrdeputatImportModel $model)
    {
    }

    /**
     * @return array{matched: array<int, array<string, mixed>>, unmatched: array<int, array{line: int, original_data: array<string, mixed>, error: string}>, total: int, matched_count: int, unmatched_count: int, missing_column: mixed}|false
     * @throws Exception
     */
    public function processRawFile(string $filePath): array|false
    {
        try {
            if (!file_exists($filePath) || !is_readable($filePath)) {
                throw new Exception(vars('file_not_found_or_unreadable'));
            }

            $spreadsheet = IOFactory::load($filePath);
            $worksheet = $spreadsheet->getActiveSheet();
            $rows = $worksheet->toArray();

            if (count($rows) < 2) {
                throw new Exception(vars('empty_file'));
            }

            $headers = array_shift($rows);
            $validate_header =  $this->validateHeaders($headers);

            if ($validate_header === false) {
                return false;
            }

            $matched = [];
            $unmatched = [];

            foreach ($rows as $rowIndex => $row) {
                $lineNumber = $rowIndex + 2;
                try {
                    $data = array_combine($headers, $row);

                    // Skip empty rows
                    if (empty(array_filter($data))) {
                        continue;
                    }

                    // Process the row
                    $result = $this->processRow($data, $lineNumber);

                    if ($result['matched']) {
                        $matched[] = $result['data'];
                    } else {
                        $unmatched[] = [
                            'line' => $lineNumber,
                            'original_data' => $data,
                            'error' => $result['error']
                        ];
                    }
                } catch (Exception $e) {
                    $unmatched[] = [
                        'line' => $lineNumber,
                        'original_data' => $row,
                        'error' => $e->getMessage()
                    ];
                    continue;
                }
            }
            return [
                'matched' => $matched,
                'unmatched' => $unmatched,
                'total' => count($rows),
                'matched_count' => count($matched),
                'unmatched_count' => count($unmatched),
                'missing_column' => $validate_header
            ];
        } catch (Exception $e) {
            throw new Exception(vars('file_processing_error') . ': ' . $e->getMessage());
        }
    }

    /**
     * @param array<string,mixed> $data
     * @return array{matched: true, data: array{person_id: int, chair_id: int, role_code: int, sws: mixed, original_data: array<string, mixed>, line: int}}|array{matched: false, error: string}
     */
    private function processRow(array $data, int $lineNumber): array
    {
        try {
            if (empty($data['Vorname']) || !is_string($data['Vorname'])) {
                throw new Exception(vars('invalid_first_name'));
            }

            if (empty($data['Nachname']) || !is_string($data['Nachname'])) {
                throw new Exception(vars('invalid_last_name'));
            }

            if (empty($data['Mitarbeitergruppe'])) {
                throw new Exception(vars('empty_Bezeichnung'));
            }

            $role_id = $this->model->getRoleId($data);
            if ($role_id == null) {
                throw new Exception(vars('Bezeichnung_not_found'));
            }

            //sws = Relevanter Wert
            $swsError = $this->validateSws($data['Relevanter Wert']);
            if ($swsError !== null) {
                throw new Exception($swsError);
            }

            $personId = $this->model->findByName($data['Vorname'], $data['Nachname']);

            if (!$personId) {
                throw new Exception(vars('person_not_found'));
            }

            $chairId = $this->model->getLehrstuhlId($data['Bezeichnung']);

            if (!$chairId) {
                throw new Exception(sprintf(vars('chair_not_found_for_org')));
            }

            // Prepare matched data
            //sws = Relevanter Wert
            return [
                'matched' => true,
                'data' => [
                    'person_id' => $personId,
                    'chair_id' => $chairId,
                    'role_code' => $role_id,
                    'sws' => $data['Relevanter Wert'] ?? 0,
                    'original_data' => $data,
                    'line' => $lineNumber
                ]
            ];
        } catch (Exception $e) {
            return [
                'matched' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * @param array<int, string> $headers
     * @return false|null Returns false if validation fails, null if validation passes
     */
    private function validateHeaders(array $headers): ?false
    {
        $required = ['Vorname', 'Nachname', 'Relevanter Wert', 'MitarbKreisbez.', 'Mitarbeitergruppe', 'MitarbGruppenbez.', 'Tarifgruppe'];
        $missing = array_diff($required, $headers);

        if (!empty($missing)) {
            $_SESSION['error'] = vars('missing_columns');
            return false;
        }
        return null;
    }

    //sws = Relevanter Wert
    /**
     * @return string|null Returns error message string if invalid, null if valid
     */
    private function validateSws(mixed $sws): ?string
    {
        // Consider empty values as invalid
        if (!isset($sws) || $sws === '') {
            return vars('empty_sws'); // Add this message to your vars() function
        }

        if (!is_numeric($sws)) {
            return vars('non_numeric_sws');
        }

        if ($sws < 0) {
            return vars('negative_sws');
        }

        // Valid cases: zero, positive integer, positive float
        return null;
    }


}
