<?php

namespace koinon\lehrdeputat\importservices;

use koinon\lehrdeputat\model\LehrdeputatImportModel;
use PhpOffice\PhpSpreadsheet\IOFactory;

readonly class SwsExcelImporterService
{
    public function __construct(
        private LehrdeputatImportModel $model
    ) {
    }

    /**
     * @return array{import: false, error: string}|array{import: true, data: array{totalImport: int, updatedRow: int, newlyAdded: int, skip: int}}
     */
    public function importValidatedFile(
        string $filePath,
        int $round
    ): array {
        global $userdata, $time;
        if (!file_exists($filePath) || !is_readable($filePath)) {
            return [
                'import' => false,
                'error' => vars('file_not_found_or_unreadable')
            ];
        }

        $spreadsheet = IOFactory::load($filePath);
        $worksheet = $spreadsheet->getActiveSheet();
        $rows = $worksheet->toArray();

        if (count($rows) < 2) {
            return [
                'import' => false,
                'error' => vars('empty_file')
            ];
        }

        $headers = array_shift($rows);
        $cleanHeaders = array_map('trim', $headers);
        $validate_header = $this->validateHeaders($cleanHeaders);
        if ($validate_header === false) {
            return [
                'import' => false,
                'error' => vars('invalid_header')
            ];
        }

        $validRows = [];

        foreach ($rows as $row) {
            $data = array_combine($cleanHeaders, $row);

            if (empty(array_filter($data))) {
                return [
                    'import' => false,
                    'error' => vars('missing_data')
                ];
            }

            if (!$this->validateData($data)) {
                return [
                    'import' => false,
                    'error' => vars('missing_data')
                ];
            }
            $validRows[] = $row;
        }

        // Only proceed with import if all rows are valid
        $successfulImports = 0;
        $updateRows = 0;
        $newRowImport = 0;
        $skip = 0;

        foreach ($validRows as $row) {
            [$userId, $chairId, $roleId, $sws] = array_values($row);
            $chairId = (int)trim((string)$chairId);
            $userId = (int) trim((string)$userId);
            $roleId = (int) trim((string)$roleId);
            $sws = (float) str_replace(',', '.', trim((string)$sws));

            $isValid = (!empty($chairId) && !empty($userId) && $this->model->chairExists($chairId));
            if (!$isValid) {
                $row['Error'] = 'Invalid row data or reference not found';
                return [
                'import' => false,
                    'error' => vars('missing_data')
                ];
            }

            $createdBy = $userdata['id'];
            if ($this->model->entryExistsSkip($round, $userId, $chairId, $sws, $roleId)) {
                $skip++;
            } elseif ($this->model->entryExists($round, $userId, $chairId)) {
                $this->model->updateTeachingLoad($round, $userId, $chairId, $roleId, $sws, $createdBy, $time);
                $updateRows++;
            } else {
                $this->model->insertTeachingLoad($round, $userId, $chairId, $roleId, $sws, $createdBy, $time);
                $newRowImport++;
            }
            $successfulImports++;
        }
        return [
            'import' => true,
            'data' => [
                'totalImport' => $successfulImports,
                'updatedRow' => $updateRows,
                'newlyAdded' => $newRowImport,
                'skip' => $skip]
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public function validateData(array $data): bool
    {

        if (!isset($data['person_id'])) {
            return false;

        }
        $personIdStr = str_replace(' ', '', $data['person_id']);
        if ($personIdStr === '' || !ctype_digit($personIdStr) || (int)$personIdStr <= 0) {
            return false;

        }

        if (!isset($data['chair_id'])) {
            return false;

        }
        $chairIdStr = str_replace(' ', '', $data['chair_id']);
        if ($chairIdStr === '' || !ctype_digit($chairIdStr) || (int)$chairIdStr <= 0) {
            return false;
        }


        if (!isset($data['role_id'])) {
            return false;
        }
        $roleIdStr = str_replace(' ', '', $data['role_id']);
        if ($roleIdStr === '' || !ctype_digit($roleIdStr) || (int)$roleIdStr <= 0) {
            return false;
        }


        if (!isset($data['sws'])) {
            return false;
        }
        $sws = trim((string)$data['sws']);
        $sws = $sws === '' ? '0' : $sws;
        $sws = str_replace(',', '.', $sws);

        if (!is_numeric($sws) || ((float)$sws) < 0) {
            return false;
        }


        return true;
    }

    /**
     * @param array<int, string> $cleanHeaders
     */
    private function validateHeaders(array $cleanHeaders): bool
    {
        $required = ['person_id', 'chair_id', 'role_id', 'sws'];
        $missing = array_diff($required, $cleanHeaders);

        if (!empty($missing)) {
            $_SESSION['error'] = vars('missing_columns');
            return false;
        }
        return true;
    }

}
