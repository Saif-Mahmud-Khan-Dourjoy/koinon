<?php

namespace koinon\key_figures\Controllers;

use koinon\key_figures\models\KPIsResearchModel;
use koinon\key_figures\views\KPIsResearchView;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PolyForm;

class KPIsResearchController
{
    private readonly string $url_lang;
    private readonly string $file_url;
    private readonly string $url_ftp;
    private string $selected_view;
    /**
     * @var array<int, int>
     */
    private array $years_selectable;

    private int $selected_year;
    /**
     * @var array<int, array{chair: string, req: float, faid: int}>
     */
    private array $chairs;
    /**
     * @var array<int, string>
     */
    private array $department;



    /**
     * @var array<int, array{
     *          name: string,
     *          faid: int,
     *          kostenstelle: int,
     *          kennzahlen: int,
     *          kennzahlen_delegate: int
     *      }>
     */
    private array $chair_all;
    /**
     * @var array<int, int>
     */
    private array $kststelle_all;
    private int $count_backwards_einnahmen;
    private int $startyear_einnahmen;

    private int $startyear_prom;
    /**
     * @var array<int, array<int, float>>
     */
    private array $sum_drittmittel;
    /**
     * @var array<int, array<int, float>>
     */
    private array $sum_einnahmen;
    /**
     * @var array <int, float>
     */
    private array $total_drittmittel;
    /**
     * @var array <int, float>
     */
    private array $total_einnahmen;
    /**
     * @var array<int, float>
     */
    private array $calc_drittmittel;
    private float $overall_drittmittel;
    private int|float $overall_einnahmen;

    private int|float $overall_calc_drittmittel;



    /**
     * @param array<string, array<string,string|int>> $request
     */
    public function __construct(
        private readonly KPIsResearchView  $view,
        private readonly KPIsResearchModel $model,
        private readonly array $request
    ) {
        global $url_lang,$url_ftp,$file_url;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->url_ftp = $url_ftp;
        $this->loaddata($this->request);
    }

    /**
     * @param array<string, array<string,string|int>> $request
     * @return void
     */
    private function loaddata(array $request): void
    {
        $current_year = date("Y");
        $years_span = 4;
        $years_start = $current_year - $years_span;
        $this->years_selectable = [];
        for ($y = $years_start;$y <= $current_year;$y++) {
            $this->years_selectable[$y] = (int)$y;
        }


        if (isset($request['db']['update_yearview']) and isset($request['db']['year']) and in_array($request['db']['year'], $this->years_selectable)) {
            $_SESSION['kforschung_yearselect'] = $request['db']['year'];
            $request['sess']['kforschung_yearselect'] = $request['db']['year'];
        }
        $this->selected_year = isset($request['sess']['kforschung_yearselect']) ? (int)$request['sess']['kforschung_yearselect'] : (int)$current_year;

        $my_views = ["overview", "promohabil", "drittmittel", "einnahmen"];
        $request['get']['v'] ??= '';
        if (in_array($request['get']['v'], $my_views)) {
            $this->selected_view  = (string)$request['db']['v'];
            $_SESSION['kforschung_viewselect'] = $this->selected_view;
        } elseif (isset($request['sess']['kforschung_viewselect'])) {
            $this->selected_view = (string)$request['sess']['kforschung_viewselect'];
        } else {
            $this->selected_view  = "overview";
        }




        $chair_data = $this->model->getActiveChairs();
        $this->chairs = $chair_data['chairs'];

        $this->department = $this->model->getDepartments();



        $all_chair_data = $this->model->getChairsWithKostenstelle();
        $this->chair_all = $all_chair_data['chair_all'];
        $this->kststelle_all = $all_chair_data['kststelleall'];

        $count_backwards_prom = 5;
        $this->count_backwards_einnahmen = 3;
        $this->startyear_einnahmen = (int)$this->selected_year - (int)$this->count_backwards_einnahmen;
        $this->startyear_prom = $this->selected_year - $count_backwards_prom;


        $data = $this->model->getFinancialData($this->startyear_einnahmen);
        $this->sum_drittmittel = $data['sum_drittmittel'];
        $this->sum_einnahmen = $data['sum_einnahmen'];

        $this->total_drittmittel = [];
        $this->total_einnahmen = [];
        $total_gesamteinnahmen = [];
        $this->calc_drittmittel = [];
        $calc_einnahmen = [];
        $calc_gesamteinnahmen = [];



        for ($y = $this->startyear_einnahmen;$y < $this->selected_year;$y++) {
            foreach ($this->chair_all as $thisid => $thisls) {
                $this->sum_drittmittel[$y][$thisid] ??= 0;
                $this->sum_einnahmen[$y][$thisid] ??= 0;
                $total_gesamteinnahmen[$thisid] ??= 0;
                $this->total_drittmittel[$thisid] ??= 0;
                $this->total_einnahmen[$thisid] ??= 0;
                $this->total_drittmittel[$thisid] += $this->sum_drittmittel[$y][$thisid];
                $this->total_einnahmen[$thisid] += $this->sum_einnahmen[$y][$thisid];
                $total_gesamteinnahmen[$thisid] += $this->sum_drittmittel[$y][$thisid];
                $total_gesamteinnahmen[$thisid] += $this->sum_einnahmen[$y][$thisid];

                $calc_gesamteinnahmen[$thisid] ??= 0;
                $this->calc_drittmittel[$thisid] ??= 0;
                $calc_einnahmen[$thisid] ??= 0;
                if ($thisls['kennzahlen'] == 1) {
                    $this->calc_drittmittel[$thisid]     += $this->sum_drittmittel[$y][$thisid];
                    $calc_einnahmen[$thisid]       += $this->sum_einnahmen[$y][$thisid];
                    $calc_gesamteinnahmen[$thisid] += $this->sum_drittmittel[$y][$thisid];
                    $calc_gesamteinnahmen[$thisid] += $this->sum_einnahmen[$y][$thisid];
                }
                if ($thisls['kennzahlen_delegate'] > 0) {
                    $calc_gesamteinnahmen[$thisls['kennzahlen_delegate']] ??= 0;
                    $this->calc_drittmittel[$thisls['kennzahlen_delegate']] ??= 0;
                    $calc_einnahmen[$thisls['kennzahlen_delegate']] ??= 0;
                    $this->calc_drittmittel[$thisls['kennzahlen_delegate']]  += $this->sum_drittmittel[$y][$thisid];
                    $calc_einnahmen[$thisls['kennzahlen_delegate']]       += $this->sum_einnahmen[$y][$thisid];
                    $calc_gesamteinnahmen[$thisls['kennzahlen_delegate']] += $this->sum_drittmittel[$y][$thisid];
                    $calc_gesamteinnahmen[$thisls['kennzahlen_delegate']] += $this->sum_einnahmen[$y][$thisid];
                }
            }
        }
        $this->overall_drittmittel = array_sum($this->total_drittmittel);
        $this->overall_einnahmen = array_sum($this->total_einnahmen);
        $this->overall_calc_drittmittel = array_sum($this->calc_drittmittel);

    }

    /**
     * @param array<string, array<string,string|int>> $request
     * @return void
     */
    public function handleRequest(array $request): void
    {
        if (isset($request['db']['import-docgs'])) {
            $this->importDocgs($request);
        }
        if (isset($request['db']['import'])) {
            $this->import($request);
        }
        if (!isset($request['db']['import']) and !isset($request['db']['import-docgs'])) {
            $this->overview();
        }
    }

    /**
     * Imports DocGS data from an Excel file.
     *
     * @param array<string, array<string,string|int>> $request
     * @return void
     */
    private function importDocgs(array $request): void
    {
        global $config;
        $fields = ['docgs_excel', 'year'];
        foreach ($fields as $tmp_arr) {
            $request['post'][$tmp_arr] ??= '';
            $repair[$tmp_arr] = false;
        }

        if (isset($request['db']['submitted'])) {
            if (isset($_FILES['docgs_excel']['name']) and $_FILES['docgs_excel']['name'] != "") {
                $allowedExtensions = ["xls", "xlsx"];
                $ext = pathinfo((string) $_FILES['docgs_excel']['name'], PATHINFO_EXTENSION);
                if (in_array($ext, $allowedExtensions)) {
                    $file_size = $_FILES['docgs_excel']['size'] / 1024;
                    if ($file_size < 50) {
                        $file = $config['baseurl'] . "upload_tmp/" . time() . "_" . $request['db']['year'] . "." . $ext;
                        $isUploaded = copy($_FILES['docgs_excel']['tmp_name'], $file);
                        if ($isUploaded) {
                            $spreadsheet = IOFactory::load($file);

                            // import Data
                            $spreadsheet->setActiveSheetIndex(0);
                            $highestRow = $spreadsheet->getActiveSheet()->getHighestDataRow();
                            $highestColumn = $spreadsheet->getActiveSheet()->getHighestDataColumn();

                            $startrow = 2;
                            $rowData = $spreadsheet->getActiveSheet()->rangeToArray('A' . $startrow . ':' . $highestColumn . $highestRow, null, true, false);
                            $not_imported = [];
                            $counter = 0;
                            $promo_counter = [];
                            foreach ($rowData as $kenndata) {
                                if (!isset($this->kststelleall[$kenndata[34]])) {
                                    if (strlen((string) $kenndata[34]) == 10) {
                                        $not_imported[$kenndata[34]] = $kenndata[1];
                                    }
                                    continue;
                                }

                                $mychair = $this->kststelleall[$kenndata[34]];

                                if (!isset($promo_counter[$mychair])) {
                                    $promo_counter[$mychair] = 1;
                                } else {
                                    $promo_counter[$mychair]++;
                                }

                                $counter++;
                            }
                            $importDoc = $this->model->insertPromotionData((int)$request['db']['year'], $promo_counter);



                            $_SESSION['success'] = (string)$importDoc['successCount'].' Datensätze aus Tabelle 1 importiert.';


                            if (!empty($importDoc['notImported'])) {
                                $_SESSION['warning'] = ''.vars('row_not_imported').' <br >';
                                foreach ($importDoc['notImported'] as $kststelle => $ni) {
                                    $_SESSION['warning'] .= $kststelle . ' - ' . $ni . '<br >';
                                }
                            }

                            redirect($this->url_lang.$this->file_url.'Import-DocGS');
                        }
                    }
                }
            }
        }


        if (isset($request['db']['del'])) {


            $la_del = new PolyForm();
            $la_del = $this->view->deleteView($la_del, $request, $this->url_ftp, $this->url_ftp, $this->file_url);
            if ($la_del->isFilled()) {
                $this->model->deletePromotionData((int)$request['db']['del']);
                $_SESSION['success']	=	"Alle Promotions-Einträge des Jahres ".$request['db']['del']." gelöscht!";
                redirect($this->url_lang.$this->file_url.'Import-DocGS');
            }

        }

        if (!isset($request['db']['submitted']) and !isset($request['db']['del'])) {

            $yearslist = $this->model->getPromotionAndHabilitationData();
            $this->view->importDocView($this->url_ftp, $yearslist, $this->url_lang, $this->file_url, (string)$request['post']['year'], $repair);
        }
    }

    /**
     * Imports Drittmittel and Einnahmen data from an Excel file.
     *
     * @param array<string, array<string,string|int>> $request
     * @return void
     */
    private function import(array $request): void
    {
        global $config;
        $fields = ['za1_excel', 'year'];
        foreach ($fields as $tmp_arr) {
            $request['post'][$tmp_arr] ??= '';
            $repair[$tmp_arr] = false;
        }

        if (isset($request['db']['submitted'])) {
            if (isset($_FILES['za1_excel']['name']) and $_FILES['za1_excel']['name'] != "") {

                $allowedExtensions = ["xls", "xlsx"];
                $ext = pathinfo((string) $_FILES['za1_excel']['name'], PATHINFO_EXTENSION);
                if (in_array($ext, $allowedExtensions)) {
                    $file_size = $_FILES['za1_excel']['size'] / 1024;
                    if ($file_size < 100) {

                        //                        $file = $config['baseurl'] . "upload_tmp/" . time() . "_" . $request['db']['year'] . "." . $ext;
                        $file = $config['baseurl'] . "test/test_" . $request['db']['year'] . "." . $ext;
                        var_dump($_FILES);

                        $isUploaded = copy($_FILES['za1_excel']['tmp_name'], $file);
                        if ($isUploaded) {

                            $spreadsheet = IOFactory::load($file);

                            // import Drittmittel
                            $spreadsheet->setActiveSheetIndex(0);
                            $highestRow = $spreadsheet->getActiveSheet()->getHighestDataRow();
                            $highestColumn = $spreadsheet->getActiveSheet()->getHighestDataColumn();

                            $startrow = 6;
                            $rowData = $spreadsheet->getActiveSheet()->rangeToArray('A' . $startrow . ':' . $highestColumn . $highestRow, null, true, false);

                            $import = $this->model->insertDrittmittelData((int)$request['db']['year'], $rowData, $this->kststelle_all);

                            $_SESSION['success'] = $import['successCount'].' '.vars('row_from_table').' 1 '.vars('were_imported').'.';


                            if (!empty($import['notImported'])) {
                                $_SESSION['warning'] = ''.vars('row1_not_imported').' <br >';
                                foreach ($import['notImported'] as $kststelle => $ni) {
                                    $_SESSION['warning'] .= $kststelle . ' - ' . $ni . '<br >';
                                }
                            }



                            // import Einnahmen
                            $spreadsheet->setActiveSheetIndex(1);
                            $highestRow = $spreadsheet->getActiveSheet()->getHighestDataRow();
                            $highestColumn = $spreadsheet->getActiveSheet()->getHighestDataColumn();

                            $startrow = 6;
                            $rowData2 = $spreadsheet->getActiveSheet()->rangeToArray('A' . $startrow . ':' . $highestColumn . $highestRow, null, true, false);

                            $importEin = $this->model->insertEinnahmenData((int)$request['db']['year'], $rowData2, $this->kststelle_all);
                            $_SESSION['success'] .= '<br >' . $importEin['successCount'] .vars('row_from_table').' 2 '.vars('were_imported').'.';



                            if (!empty($importEin['notImported'])) {
                                $_SESSION['warning'] .= '<br >'.vars('row_from_table').' 2 '.vars('were_not_imported').': <br >';
                                foreach ($importEin['notImported'] as $kststelle => $ni) {
                                    $_SESSION['warning'] .= $kststelle . ' - ' . $ni . '<br >';
                                }
                            }

                            redirect($this->url_lang.$this->file_url.'Import');
                        }
                    }
                }
            }
        }


        if (isset($request['db']['del'])) {

            $la_del = new PolyForm();
            $la_del = $this->view->deleteView($la_del, $request, $this->url_ftp, $this->url_lang, $this->file_url, 'Import');
            if ($la_del->isFilled()) {
                $sucess = $this->model->deleteFinancialData((int)$request['db']['del']);
                if ($sucess) {
                    $_SESSION['success'] = "Alle Drittmittel- und Einnahmen-Einträge des Jahres ".$request['db']['del']." gelöscht!";
                } else {
                    $_SESSION['error'] = "Fehler beim Löschen der Einträge des Jahres ".$request['db']['del']."!";
                }
                redirect($this->url_lang.$this->file_url.'Import');
            }

        }

        if (!isset($request['db']['submitted']) and !isset($request['db']['del'])) {
            $yearslist = $this->model->getDrittmittelCountsByYear();
            $this->view->importView($this->url_ftp, $yearslist, $this->url_lang, $this->file_url, (string)$request['post']['year'], $repair);
        }
    }

    /**
     * Displays the overview of key figures related to research.
     *
     * @return void
     */
    private function overview(): void
    {

        $this->view->topOverview($this->url_ftp, $this->url_lang, $this->file_url, $this->selected_view, $this->years_selectable, $this->selected_year);


        if ($this->selected_view == 'promohabil') {

            $sum_data = $this->model->getPromotionSumsByChair($this->startyear_prom, $this->selected_year);
            $sumtot = $sum_data['sumtot'];
            $promsum = $sum_data['promsum'];
            $prom = $this->model->getPromotionHabilData($this->startyear_prom);
            $this->view->promView($this->url_lang, $this->file_url, $this->chairs, $promsum, $sumtot, $this->department, $this->startyear_prom, $this->selected_year, $prom);
        }


        if ($this->selected_view == 'drittmittel') {


            $this->view->third_party_fund($this->url_lang, $this->file_url, $this->startyear_einnahmen, $this->selected_year, $this->chair_all, $this->department, $this->sum_drittmittel, $this->total_drittmittel, $this->overall_drittmittel, $this->calc_drittmittel, $this->overall_calc_drittmittel, $this->count_backwards_einnahmen);
        }


        if ($this->selected_view == 'einnahmen') {

            $this->view->einnahmenView($this->url_lang, $this->file_url, $this->startyear_einnahmen, $this->selected_year, $this->chair_all, $this->department, $this->sum_einnahmen, $this->total_einnahmen, $this->overall_einnahmen, $this->count_backwards_einnahmen);
        }

        require_once($this->url_ftp . 'templates/bottom.php');
    }




}
