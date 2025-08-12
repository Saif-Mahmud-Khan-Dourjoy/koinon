<?php

namespace koinon\lehrdeputat\controller;

use koinon\lehrdeputat\model\LehrdeputatExportLSModel;
use koinon\lehrdeputat\view\LehrdeputatExportLSView;
use mysqli_result;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Controller for exporting Lehrdeputate (teaching loads) in PDF/XLSX.
 */
class LehrdeputatExportLSController
{
    /** @var string */
    public string $url_lang;

    /** @var string */
    public string $file_url;

    /** @var string */
    public string $url_ftp;

    /**
     * @var array<int|string, string> format: [0=>'Select...', 'xlsx'=>'Excel', 'pdf'=>'Drucken (PDF)']
     */
    public array $type_options;

    /** @var array<int, string> indexed yes/no options */
    public array $yesno;

    /** @var array<int, string> Data structure for round forms (fetched from DB) */
    public mixed $round_forms;

    /** @var array<int, string> [round_id => round_name] */
    public array $round;

    /** @var array<int, string> [round_id => short_name] */
    public array $round_short;

    /** @var array<int, array{id: int, art: string, short: string, faktor: float}> */
    public array $lv_category;

    /**
     * @var array<int, array{id: int, art: string, faktor: float }>
     */
    public array $ab_cat;

    /** @var array<string, mixed> User session data */
    public array $userdata;

    /** @var array<string, mixed> App configuration values */
    public array $config;

    /**
     * Constructor.
     *
     * @param LehrdeputatExportLSModel $model
     * @param LehrdeputatExportLSView  $view
     */
    public function __construct(private readonly LehrdeputatExportLSModel $model, private readonly LehrdeputatExportLSView $view)
    {
        global $url_lang,$config, $userdata, $file_url,$url_ftp;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->url_ftp = $url_ftp;
        $this->userdata = $userdata;
        $this->config = $config;
        $this->loadData();
    }

    /** Load dropdowns and categories from model */
    public function loadData(): void
    {
        $this->type_options = [
            //0 => vars('preselect_option'),
            'xlsx' => 'Excel',
            'pdf' => vars('drucken') . ' (PDF)'
        ];
        $this->yesno = ['nein', 'ja'];


        $round_req = $this->model->getEvaluationRounds();
        $this->round_forms = [0 => vars('preselect_option')];
        if ($round_req instanceof \mysqli_result) {
            while ($round_tmp  = $round_req->fetch_assoc()) {
                $this->round[(int) $round_tmp['id']]        = (string) $round_tmp['name'];
                $this->round_short[(int) $round_tmp['id']]  = (string) $round_tmp['sorted_name'];
                $this->round_forms[(int) $round_tmp['id']]  = (string) $round_tmp['name'];
            }
        }





        $req_lv_cat = $this->model->getLVCategory();
        if ($req_lv_cat instanceof \mysqli_result) {
            while ($lv_cat_tmp	= $req_lv_cat->fetch_assoc()) {
                $this->lv_category[(int) $lv_cat_tmp['id']]['id']		= (int) $lv_cat_tmp['id'];
                $this->lv_category[(int) $lv_cat_tmp['id']]['art']	    = (string) $lv_cat_tmp['art'];
                $this->lv_category[(int) $lv_cat_tmp['id']]['short']	= (string) $lv_cat_tmp['short'];
                $this->lv_category[(int) $lv_cat_tmp['id']]['faktor']	= (float) $lv_cat_tmp['faktor'];
            }
        }


        $req_ab_cat = $this->model->getSACategory();
        if ($req_ab_cat instanceof mysqli_result) {
            while ($ab_cat_tmp = $req_ab_cat->fetch_assoc()) {
                $this->ab_cat[(int) $ab_cat_tmp['id']]['id']	 = (int) $ab_cat_tmp['id'];
                $this->ab_cat[(int) $ab_cat_tmp['id']]['art']	 = (string) $ab_cat_tmp['art'];
                $this->ab_cat[(int) $ab_cat_tmp['id']]['faktor'] = (float) $ab_cat_tmp['faktor'];
            }
        }




    }


    /**
     * Handles incoming request.
     *
     * @param array<string, mixed> $request
     */
    public function handleRequest(array $request): void
    {
        if (isset($request['post']['export'])) {
            $this->export($request);
        }
        if (!isset($request['post']['export'])) {
            $this->overview();
        }

    }

    private function overview(): void
    {
        $this->view->overview($this->round_forms, $this->type_options);

    }

    /**
     * Processes export logic (PDF or XLSX).
     *
     * @param array<string, mixed> $request
     */
    private function export(array $request): void
    {

        if (!isset($request['post']['round_select']) or !isset($this->round[$request['post']['round_select']])) {
            unset($request['post']['export']);

            $_SESSION['error'] = vars('select_vertiefung_semester');
            redirect($this->url_lang . $this->file_url);
        } else {

            $req_usr = $this->model->getUser($this->userdata['org'], $request['db']['round_select']);

            $req_usr_lv = $this->model->getUserLV($this->userdata['org'], $request['db']['round_select']);
            if ($req_usr_lv instanceof mysqli_result &&  $req_usr_lv->num_rows == 0) {
                $_SESSION['error'] = vars('lehre_export_error');
                redirect($this->url_lang . $this->file_url);
            }

            // Check the export type (PDF or XLSX)
            if ($request['post']['type'] == 'pdf') {

                $this->view->renderTeachingLoadHeader($request['post']['round_select'], $this->round);

                if ($req_usr instanceof mysqli_result) {
                    while ($usr = $req_usr->fetch_assoc()) {
                        $this->view->renderPdfUserHeader(
                            $request['post']['round_select'],
                            $this->round,
                            $usr,
                        );

                        $sum_lv = 0.0;
                        $req_lv = $this->model->getActiveLectures((int) $this->userdata['org'], (int) $usr['round_id'], (int) $usr['user_id']);

                        if ($req_lv instanceof mysqli_result) {
                            while ($deputat_va = $req_lv->fetch_assoc()) {

                                $lv_depusr = $this->model->getUserLVID((int) $deputat_va['id']);
                                /**
                                 * @var array{title: string, type: string, interdisciplinary: int, sto_vorgesehen: int,
                                 *   comments?: string, sws: float, block: int, teilnehmer: int, percentage: float} $deputat_va
                                 * @var mysqli_result $lv_depusr
                                 */
                                $sum_lv = $this->view->renderTeachingEventRow($deputat_va, $lv_depusr, $this->lv_category, $this->yesno, $sum_lv);
                            }
                            $this->view->renderTeachingLoadSummary($sum_lv);
                        }


                        // Handle theses and final section
                        $req_ab = $this->model->getUserAb((int) $this->userdata['org'], (int) $usr['round_id'], (int) $usr['user_id']);

                        $calc_ab = $this->model->getCalculatedAnrechenbar((int)  $this->userdata['org'], (int) $usr['round_id'], (int) $usr['user_id']);

                        $calc_ab_anrechenbar = 0.0;
                        if ($calc_ab instanceof \mysqli_result) {
                            $row = $calc_ab->fetch_assoc();
                            if (is_array($row)) {
                                $calc_ab_anrechenbar = $row['anrechenbar'] ?? 0;
                                # max. 2 SWS auf Abschlussarbeiten anrechenbar
                                if ($calc_ab_anrechenbar > 2) {
                                    $calc_ab_anrechenbar = 2;
                                }
                            }
                        }

                        // Assuming this is inside a method of your class
                        /**
                         * @var mysqli_result $req_ab
                         * @var float $calc_ab_anrechenbar
                         */
                        $this->view->renderThesesSummary(
                            $req_ab,
                            $calc_ab_anrechenbar,
                            $sum_lv,
                            $usr,
                            $this->ab_cat
                        );

                    }
                }


                $this->view->renderPrintBackButtons();

            } elseif ($request['post']['type'] == 'xlsx') {
                // Handle XLSX export
                $spreadsheet = new Spreadsheet();
                $count_user = 0;
                if ($req_usr instanceof mysqli_result) {
                    while ($usr = $req_usr->fetch_assoc()) {
                        // Create a new sheet for each user
                        if ($count_user > 0) {
                            $spreadsheet->createSheet();
                        }
                        $spreadsheet->setActiveSheetIndex($count_user);
                        $spreadsheet->getActiveSheet()->setTitle('Lehrdeputate ' . $usr['lastname']);
                        $count_user++;

                        $spreadsheet->getActiveSheet()
                            ->setCellValue('A2', 'An den')
                            ->setCellValue('A3', $this->config['school_name'])
                            ->setCellValue('A4', 'der Technischen Universität München')
                            ->setCellValue('D1', $this->round[$request['post']['round_select']])
                            ->setCellValue('D2', $usr['firstname'] . ' ' . $usr['lastname'])
                            ->setCellValue('D3', $usr['bezeichnung'])
                            ->setCellValue('D4', 'Lehrverpflichtung: ' . $usr['lehrverpflichtung'] . ' SWS')
                            ->setCellValue('A6', 'Veranstaltungen')
                            ->setCellValue('A7', "1. Veranstaltung\n2. Art der Veranstaltung\n3. interdisziplinär\n4. nach StPl vorg. Veranstaltung")
                            ->setCellValue('B7', 'SWS')
                            ->setCellValue('C7', 'Block')
                            ->setCellValue('D7', 'Lehrende')
                            ->setCellValue('E7', 'Teilnehmer')
                            ->setCellValue('F7', 'Faktor')
                            ->setCellValue('G7', 'LUVF')
                            ->setCellValue('H7', 'Bemerkung');
                        $spreadsheet->getActiveSheet()->getStyle('A7')->getAlignment()->setWrapText(true);

                        // Continue with event processing for the XLSX

                        $req_lv = $this->model->getActiveLectures((int) $this->userdata['org'], (int) $usr['round_id'], (int) $usr['user_id']);

                        $n = 8;
                        $sum_lv = 0;
                        if ($req_lv instanceof mysqli_result) {
                            while ($deputat_va = $req_lv->fetch_assoc()) {
                                $lv_depusr = $this->model->getUserLVID((int)  $deputat_va['id']);
                                $calc_sws = $this->lv_category[(float) $deputat_va['type']]['faktor'] * (float) $deputat_va['percentage'] * (float) $deputat_va['sws'];
                                $doz_string = "";
                                if ($lv_depusr instanceof mysqli_result) {
                                    while ($depusr = $lv_depusr->fetch_assoc()) {
                                        $perc = (float) $depusr['percentage'] * 100;
                                        if (!empty($doz_string)) {
                                            $doz_string .= "\n";
                                        }
                                        $doz_string .= $depusr['firstname'] . ' ' . $depusr['lastname'] . ' (' . $perc . "%)";
                                    }
                                }


                                $spreadsheet->getActiveSheet()
                                    ->setCellValue('A' . $n, "1. " . $deputat_va['title'] . "\n2. " . $this->lv_category[$deputat_va['type']]['art'] . "\n3. " . $this->yesno[$deputat_va['interdisciplinary']] . "\n4." . $this->yesno[$deputat_va['sto_vorgesehen']])
                                    ->setCellValue('B' . $n, $deputat_va['sws'])
                                    ->setCellValue('C' . $n, $this->yesno[$deputat_va['block']])
                                    ->setCellValue('D' . $n, $doz_string)
                                    ->setCellValue('E' . $n, $deputat_va['teilnehmer'])
                                    ->setCellValue('F' . $n, $this->lv_category[$deputat_va['type']]['faktor'])
                                    ->setCellValue('G' . $n, number_format($calc_sws, 2))
                                    ->setCellValue('H' . $n, $deputat_va['comments']);
                                $spreadsheet->getActiveSheet()->getStyle('A' . $n)->getAlignment()->setWrapText(true);
                                $spreadsheet->getActiveSheet()->getStyle('D' . $n)->getAlignment()->setWrapText(true);

                                $sum_lv = $sum_lv + $calc_sws;
                                $n++;
                            }

                        }

                        // Add total for events
                        $spreadsheet->getActiveSheet()
                            ->setCellValue('A' . $n, 'SUMME')
                            ->setCellValue('G' . $n, number_format($sum_lv, 2));

                        // Handle theses and add them to the sheet

                        $req_ab = $this->model->getUserAb((int) $this->userdata['org'], (int) $usr['round_id'], (int) $usr['user_id']);

                        $calc_ab = $this->model->getCalculatedAnrechenbar((int) $this->userdata['org'], (int) $usr['round_id'], (int) $usr['user_id']);

                        $calc_ab_anrechenbar = 0.0;
                        if ($calc_ab instanceof \mysqli_result) {
                            $row = $calc_ab->fetch_assoc();
                            if (is_array($row)) {
                                $calc_ab_anrechenbar = $row['anrechenbar'] ?? 0;
                                # max. 2 SWS auf Abschlussarbeiten anrechenbar
                                if ($calc_ab_anrechenbar > 2) {
                                    $calc_ab_anrechenbar = 2;
                                }
                            }
                        }

                        $n += 2;
                        $spreadsheet->getActiveSheet()->setCellValue('A' . $n, 'Abschlussarbeiten');
                        $n++;

                        $spreadsheet->getActiveSheet()
                            ->setCellValue('A' . $n, 'Student')
                            ->setCellValue('B' . $n, 'SWS');
                        $n++;
                        if ($req_ab instanceof mysqli_result) {
                            while ($deputat_ab = $req_ab->fetch_assoc()) {
                                $spreadsheet->getActiveSheet()
                                    ->setCellValue('A' . $n, $deputat_ab['firstname'] . ' ' . $deputat_ab['lastname'] . ' (' . $deputat_ab['matrikel'] . '), ' . $this->ab_cat[$deputat_ab['sa_category']]['art'])
                                    ->setCellValue('B' . $n, $this->ab_cat[$deputat_ab['sa_category']]['faktor']);

                                $n++;
                            }
                        }


                        // Total SWS and deviation
                        $total = (float) $calc_ab_anrechenbar + $sum_lv;
                        $diff = $total - (float) $usr['lehrverpflichtung'];

                        $spreadsheet->getActiveSheet()
                            ->setCellValue('A' . $n, 'SUMME')
                            ->setCellValue('B' . $n, number_format((float) $calc_ab_anrechenbar, 2));
                        $n += 2;

                        $spreadsheet->getActiveSheet()
                            ->setCellValue('A' . $n, 'Summe der Lehrveranstaltungsstunden')
                            ->setCellValue('B' . $n, number_format($total, 2));
                        $n++;
                        $spreadsheet->getActiveSheet()
                            ->setCellValue('A' . $n, 'Abweichung von der festgesetzten Verpflichtung')
                            ->setCellValue('B' . $n, number_format($diff, 2));
                        $n++;
                        $spreadsheet->getActiveSheet()
                            ->setCellValue('A' . $n, 'Begründung für eine Abweichung von der festgesetzten Lehrverpflichtung')
                            ->setCellValue('D' . $n, $usr['submit_comment']);

                        // Mark submission status
                        $n += 2;
                        $submitstring = ($usr['submitted'] == 1) ? vars('tl_submitted') : vars('tl_not_submitted');
                        $spreadsheet->getActiveSheet()->setCellValue('A' . $n, $submitstring);

                        $n++;
                        $confirmstring = ($usr['approved'] == 1) ? vars('tl_digitally_confirmed') : vars('tl_not_confirmed');
                        $spreadsheet->getActiveSheet()->setCellValue('A' . $n, $confirmstring);

                        foreach (range('A', 'H') as $columnID) {
                            $spreadsheet->getActiveSheet()->getColumnDimension($columnID)->setAutoSize(true);
                        }
                    }

                }

                // Set the first sheet as active and download the XLSX
                $spreadsheet->setActiveSheetIndex(0);
                header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                header('Content-Disposition: attachment;filename="Lehrdeputate.xlsx"');
                header('Cache-Control: max-age=0');
                $writer = new Xlsx($spreadsheet);
                $writer->save('php://output');

            } else {
                unset($request['post']['export']);
                $request['sess']['error'] = 'Bitte Export-Art auswählen!';
            }
        }

    }
}
