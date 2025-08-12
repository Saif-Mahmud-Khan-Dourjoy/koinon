<?php

namespace koinon\lehrdeputat\controller;

use Exception;
use koinon\lehrdeputat\model\LehrdeputatImportModel;
use koinon\lehrdeputat\view\LehrdeputatImportView;
use koinon\lehrdeputat\importservices\MatchingProcessorService;
use koinon\lehrdeputat\importservices\SwsExcelImporterService;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class LehrdeputatImportController
{
    /** @var string */
    public string $url_lang;

    /** @var string */
    public string $file_url;

    /** @var string */
    public string $url_ftp;

    /** @var array<string, mixed> */
    public array $userdata;

    /** @var mixed */
    public mixed $time;

    /** @var array<int, string> */
    public array $future_round = [];

    /** @var int */
    public int $get_round;



    /**
     * Constructor
     *
     * @param LehrdeputatImportModel $model
     * @param LehrdeputatImportView $view
     * @param array<string, array<string, mixed>> $request
     */
    public function __construct(
        private readonly LehrdeputatImportModel $model,
        private readonly LehrdeputatImportView  $view,
        private array $request
    ) {
        global $url_lang, $userdata, $file_url, $url_ftp, $time;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->url_ftp = $url_ftp;
        $this->userdata = $userdata;
        $this->time = $time;

        $this->loadData($this->request);
    }

    /**
     * Load necessary data for controller operations.
     *
     * @param array<string, array<string, mixed>> $request
     */
    public function loadData(array &$request): void
    {
        $prop_round_result = $this->model->getActivePropRounds($this->time);
        if ($prop_round_result instanceof \mysqli_result) {
            while ($round_tmp  = $prop_round_result->fetch_assoc()) {
                $this->future_round[(int) $round_tmp['id']]  = (string) $round_tmp['name'];
            }
        }

        // First check if a round was passed in GET parameters and is valid
        if (isset($request['get']['r']) && isset($this->future_round[(int)$request['get']['r']])) {
            $this->get_round = (int)$request['get']['r'];
            $_SESSION['deputat_roundselect'] = $this->get_round;
        }// Then check if we have a valid round in session
        elseif (isset($request['sess']['deputat_roundselect']) && isset($this->future_round[(int)$request['sess']['deputat_roundselect']])) {
            $this->get_round = (int)$request['sess']['deputat_roundselect'];
        }
        // Finally default to the first available round
        else {
            if (!empty($this->future_round)) {
                $this->get_round = array_key_first($this->future_round);
                $_SESSION['deputat_roundselect'] = $this->get_round;
            } else {
                $this->get_round = 0;
            }
        }
    }

    /**
     * Handle request by routing to appropriate method.
     *
     * @param array<string, array<string, mixed>> $request
     * @throws Exception
     */
    public function handleRequest(array $request): void
    {
        if (isset($request['get']['preprocess'])) {
            $this->handlePreprocess();
        }if (isset($request['get']['validated_import'])) {
            $this->handleImport();
        }
        if (!isset($request['get']['preprocess']) && !isset($request['get']['validated_import'])
        ) {
            $this->view->renderImportPage($this->future_round, $this->get_round);
        }
    }


    public function handlePreprocess(): void
    {
        try {
            if (empty($_FILES['raw_file'])) {
                throw new Exception(vars('no_file_uploaded'));
            }

            $file = $_FILES['raw_file'];
            $processor = new MatchingProcessorService($this->model);
            $result = $processor->processRawFile($file['tmp_name']);

            if ($result === false) {
                throw new Exception(vars('missing_columns'));
            }


            if (empty($result['unmatched'])) {
                $this->handleMatchedDownload($result);
                $_SESSION['success'] = vars('all_entries_correct');
                redirect($this->url_lang . $this->file_url);
            }
            $this->downloadWithErrorHighlighting($result);
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            redirect($this->url_lang . $this->file_url);
        }
    }

    /**
     * @param array<string, array<int, array<string, mixed>>> $result
     */
    private function downloadWithErrorHighlighting(array $result): void
    {
        try {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();

            // Get original headers
            $originalHeaders = array_keys($result['unmatched'][0]['original_data'] ?? $result['matched'][0]['original_data']);

            // Determine positions of Status and Error columns if they exist
            $statusPos = array_search('Status', $originalHeaders);
            $errorPos = array_search('Error (if any)', $originalHeaders);

            // Prepare final headers - always include Status and Error at the end
            $headers = $originalHeaders;
            if ($statusPos === false) {
                $headers[] = 'Status';
            }
            if ($errorPos === false) {
                $headers[] = 'Error (if any)';
            }

            $sheet->fromArray($headers);

            $borderStyle = ['borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF000000'],],],];

            $rowNum = 2;

            // Process unmatched rows
            foreach ($result['unmatched'] as $row) {
                $data = array_values($row['original_data']);

                // If Status column exists in original data, update it, otherwise add it
                if ($statusPos !== false) {
                    $data[$statusPos] = 'Unmatched';
                } else {
                    $data[] = 'Unmatched';
                }

                // If Error column exists in original data, update it, otherwise add it
                if ($errorPos !== false) {
                    $data[$errorPos] = $row['error'];
                } else {
                    $data[] = $row['error'];
                }

                $sheet->fromArray($data, null, 'A' . $rowNum);

                // Apply red background
                $lastCol = Coordinate::stringFromColumnIndex(count($headers));
                $sheet->getStyle('A' . $rowNum . ':' . $lastCol . $rowNum)
                    ->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB('FFFFC7CE');

                $sheet->getStyle('A' . $rowNum . ':' . $lastCol . $rowNum)->applyFromArray($borderStyle);

                $rowNum++;
            }

            // Process matched rows
            foreach ($result['matched'] as $row) {
                $data = array_values($row['original_data']);

                // If Status column exists in original data, update it, otherwise add it
                if ($statusPos !== false) {
                    $data[$statusPos] = 'Matched';
                } else {
                    $data[] = 'Matched';
                }

                // If Error column exists in original data, clear it, otherwise add empty
                if ($errorPos !== false) {
                    $data[$errorPos] = '';
                } else {
                    $data[] = '';
                }

                $sheet->fromArray($data, null, 'A' . $rowNum);
                $lastCol = Coordinate::stringFromColumnIndex(count($headers));
                $sheet->getStyle("A{$rowNum}:{$lastCol}{$rowNum}")->applyFromArray($borderStyle);

                $rowNum++;
            }

            // Apply borders to header row
            $lastCol = Coordinate::stringFromColumnIndex(count($headers));
            $sheet->getStyle("A1:{$lastCol}1")->applyFromArray($borderStyle);

            // Auto-size columns
            $colCount = count($headers);
            for ($i = 1; $i <= $colCount; $i++) {
                $col = Coordinate::stringFromColumnIndex($i);
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            // Freeze header row
            $sheet->freezePane('A2');

            // Output file
            $filename = 'unmatched_' . $_FILES['raw_file']['name'];
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="' . $filename . '"');
            header('Cache-Control: max-age=0');

            $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
            $writer->save('php://output');
            exit;

        } catch (Exception $e) {
            $_SESSION['error'] = vars('error_generating_file') . ': ' . $e->getMessage();
            redirect($this->url_lang . $this->file_url);
        }
    }


    /**
     * @param array<string, array<int, array<string, mixed>>> $result
     */
    private function handleMatchedDownload(array $result): void
    {
        try {
            // Create new Spreadsheet object
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();

            // Set headers
            $headers = ['person_id', 'chair_id', 'role_id', 'sws'];
            $sheet->fromArray($headers);

            $sheet->getStyle('A1:D1')->getFont()->setBold(true);

            // Start from row 2 (after headers)
            $rowNumber = 2;
            foreach ($result['matched'] as $data) {
                $rowData = [
                    $data['person_id'],
                    $data['chair_id'],
                    $data['role_code'],
                    $data['sws']
                ];
                $sheet->fromArray($rowData, null, 'A' . $rowNumber);
                $rowNumber++;
            }

            // Auto-size columns for better visibility
            foreach (range('A', 'D') as $column) {
                $sheet->getColumnDimension($column)->setAutoSize(true);
            }

            // Freeze header row
            $sheet->freezePane('A2');

            // Output the file
            $filename = 'matched_' . $_FILES['raw_file']['name'];
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="' . $filename . '"');
            header('Cache-Control: max-age=0');

            $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
            $writer->save('php://output');
            exit;


        } catch (Exception $e) {
            $_SESSION['error'] = vars('error_generating_file') . ': ' . $e->getMessage();
            redirect($this->url_lang . $this->file_url);
        }
    }


    public function handleImport(): void
    {
        if (empty($_FILES['raw_file'])) {
            throw new Exception(vars('no_file_uploaded'));
        }

        $file = $_FILES['raw_file'];
        $round = $this->get_round;
        if (empty($round)) {
            $_SESSION['error'] = vars('no_round');
            redirect($this->url_lang . $this->file_url);
        }
        $filePath = $file['tmp_name'];

        try {
            $importer = new SwsExcelImporterService($this->model);
            $result = $importer->importValidatedFile($filePath, $round);

            if ($result['import'] === false) {
                throw new Exception($result['error']);
            } else {
                $_SESSION['success'] = vars('all_entries_imported') . '<br>' .
                    vars('total_imported_row') . $result['data']['totalImport'] . '<br>' .
                    vars('newly_added') . $result['data']['newlyAdded'] . '<br>' .
                    vars('updated_row') . $result['data']['updatedRow'] . '<br>' .
                    vars('skiped_row') . $result['data']['skip'];
            }

        } catch (Exception $e) {
            $_SESSION['error'] = vars('import_failed') . $e->getMessage();
        }
        redirect($this->url_lang . $this->file_url);
    }
}
