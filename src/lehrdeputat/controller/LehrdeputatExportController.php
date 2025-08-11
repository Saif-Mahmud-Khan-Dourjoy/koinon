<?php

namespace koinon\lehrdeputat\controller;

use koinon\lehrdeputat\model\LehrdeputatExportModel;
use koinon\lehrdeputat\view\LehrdeputatExportView;
use mysqli_result;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class LehrdeputatExportController
{
    public string $url_lang;
    public string $file_url;
    public string $url_ftp;

    /** @var array{id: int, value: int} */
    public array $round_max;

    /** @var array<int, string> */
    public array $round_forms;

    /** @var array<int, array{name: string, sorted_name: string}> */
    public array $round;

    public int $get_round;

    /** @var array<int, string> */
    public array $yesno;

    /** @var array<int, array{id: int, art: string, short: string, faktor: float}> */
    public array $lv_category;

    /** @var array<int, array{id: int, art: string, faktor: float}> */
    public array $ab_cat;

    /**
     * @param array<string, mixed> $request
     */
    public function __construct(
        private readonly LehrdeputatExportModel $model,
        private readonly LehrdeputatExportView $view,
        private readonly array $request
    ) {
        global $url_lang, $file_url, $url_ftp;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->url_ftp = $url_ftp;
        $this->loadData($this->request);
    }


    /**
     * @param array<string, mixed> $request
     */
    public function loadData(array $request): void
    {

        /* SELECT ROUND */
        $round_req = $this->model->getEvaluationRounds();
        $this->round_max['value'] = 0;
        $this->round_max['id']    = 0;
        $this->round_forms = [];
        if ($round_req instanceof mysqli_result) {
            while ($round_tmp  = $round_req->fetch_assoc()) {
                $this->round[(int) $round_tmp['id']]['name']  = (string) $round_tmp['name'];
                $this->round[(int) $round_tmp['id']]['sorted_name'] = (string) $round_tmp['sorted_name'];
                $this->round_forms[(int) $round_tmp['id']] = (string) $round_tmp['name'];
                if ($this->round_max['value'] < $round_tmp['timelimit']) {
                    $this->round_max['value']  = (int) $round_tmp['timelimit'];
                    $this->round_max['id']     = (int) $round_tmp['id'];
                }
            }
        }


        $request['get']['r']	= isset($request['get']['r']) ? (int)$request['get']['r'] : '';
        if (isset($this->round[(int)$request['get']['r']])) {
            $this->get_round  = (int)$request['db']['r'];
            $_SESSION['deputat_roundselect'] = $this->get_round;
        } elseif (isset($request['sess']['deputat_roundselect'])) {
            $this->get_round = $request['sess']['deputat_roundselect'];
        } else {
            $this->get_round  = $this->round_max['id'];
        }


        $this->yesno = ['nein', 'ja'];

        # Lehrveranstaltungen
        $req_lv_cat = $this->model->getLVCategory();
        if ($req_lv_cat instanceof mysqli_result) {
            while ($lv_cat_tmp	= $req_lv_cat->fetch_assoc()) {
                $this->lv_category[(int) $lv_cat_tmp['id']]['id']		= (int) $lv_cat_tmp['id'];
                $this->lv_category[(int) $lv_cat_tmp['id']]['art']	    = (string) $lv_cat_tmp['art'];
                $this->lv_category[(int) $lv_cat_tmp['id']]['short']	= (string) $lv_cat_tmp['short'];
                $this->lv_category[(int) $lv_cat_tmp['id']]['faktor']	= (float) $lv_cat_tmp['faktor'];
            }
        }


        $req_ab_cat = $this->model->getABCategory();
        if ($req_ab_cat instanceof mysqli_result) {
            while ($ab_cat_tmp = $req_ab_cat->fetch_assoc()) {
                $this->ab_cat[(int) $ab_cat_tmp['id']]['id']	    = (int) $ab_cat_tmp['id'];
                $this->ab_cat[(int) $ab_cat_tmp['id']]['art']	    = (string) $ab_cat_tmp['art'];
                $this->ab_cat[(int) $ab_cat_tmp['id']]['faktor']	= (float) $ab_cat_tmp['faktor'];
            }
        }

    }

    /**
     * @param array<string, mixed> $request
     */
    public function handleRequest(array $request): void
    {
        if (isset($request['post']['export'])) {
            $this->export();
        }

        $this->overview();


    }

    private function overview(): void
    {
        $this->view->overview($this->round_forms);
    }

    private function export(): void
    {

        global $request;
        $round_select = '';
        $exp_title = '';
        $num_cells = 2;
        if (!isset($request['post']['round_id'])) {
            unset($request['post']['export']);
            $request['sess']['error'] = vars('enter_valid_data');
        } else {
            foreach ($request['post']['round_id'] as $rid) {
                if (!empty($round_select)) {
                    $round_select .= ', ';
                    $exp_title .= '-';
                }
                $round_select .= $rid;
                $exp_title .= $this->round[$rid]['sorted_name'];
                $num_cells = $num_cells + 6;
            }


            $deputat_req = $this->model->getLehrdeputat($round_select);
            $deputat_ex = [];
            $akkum_list = [];


            $amtsbezeichnung_req = $this->model->getAmtsbezeichnung();
            if ($amtsbezeichnung_req instanceof mysqli_result) {
                while ($i = $amtsbezeichnung_req->fetch_assoc()) {
                    $akkum_list['verpflichtung'][$i['id']] = 0;
                    $akkum_list['erbracht'][$i['id']] = 0;
                    $akkum_list['diff_pos'][$i['id']] = 0;
                    $akkum_list['diff_neg'][$i['id']] = 0;
                }
            }

            if ($deputat_req instanceof mysqli_result) {
                while ($deputat = $deputat_req->fetch_assoc()) {
                    $deputat['submit_ab'] ??= 0;
                    $deputat['submit_lv'] ??= 0;
                    $erbracht = (float) $deputat['submit_lv'] + (float) $deputat['submit_ab'];
                    $diff = $erbracht - (float) $deputat['lehrverpflichtung'];

                    if (!empty($akkum_list)) {
                        $akkum_list['verpflichtung'][(int) $deputat['amtsbezeichnung_id']] += (float) $deputat['lehrverpflichtung'];
                        $akkum_list['erbracht'][$deputat['amtsbezeichnung_id']] += $erbracht;
                        $akkum_list['diff_pos'][$deputat['amtsbezeichnung_id']] = ($diff > 0) ? $akkum_list['diff_pos'][$deputat['amtsbezeichnung_id']] += $diff : $diff;
                        $akkum_list['diff_neg'][$deputat['amtsbezeichnung_id']] = ($diff < 0) ? $akkum_list['diff_neg'][$deputat['amtsbezeichnung_id']] += $diff : $diff;

                    }

                    $deputat_ex[$deputat['lid']]['name'] = $deputat['shortname'];
                    $deputat_ex[$deputat['lid']]['user'][$deputat['userid']]['firstname'] = $deputat['firstname'];
                    $deputat_ex[$deputat['lid']]['user'][$deputat['userid']]['lastname'] = $deputat['lastname'];
                    $deputat_ex[$deputat['lid']]['user'][$deputat['userid']]['department'] = $deputat['title_short'];
                    $deputat_ex[$deputat['lid']]['user'][$deputat['userid']]['amtsbezeichnung_id'] = $deputat['amtsbezeichnung_id'];
                    $deputat_ex[$deputat['lid']]['user'][$deputat['userid']]['bezeichnung'] = $deputat['bezeichnung'];
                    $deputat_ex[$deputat['lid']]['user'][$deputat['userid']]['round'][$deputat['round_id']]['verpflichtung'] = $deputat['lehrverpflichtung'];
                    $deputat_ex[$deputat['lid']]['user'][$deputat['userid']]['round'][$deputat['round_id']]['erbracht'] = round($erbracht, 2);
                    $deputat_ex[$deputat['lid']]['user'][$deputat['userid']]['round'][$deputat['round_id']]['erbracht_abschlussarbeiten'] = round((int) $deputat['submit_ab'], 2);
                    $deputat_ex[$deputat['lid']]['user'][$deputat['userid']]['round'][$deputat['round_id']]['erbracht_kurse'] = round((int) $deputat['submit_lv'], 2);
                    $deputat_ex[$deputat['lid']]['user'][$deputat['userid']]['round'][$deputat['round_id']]['diff'] = round($diff, 2);
                    $deputat_ex[$deputat['lid']]['user'][$deputat['userid']]['round'][$deputat['round_id']]['comment'] = $deputat['submit_comment'];

                }
            }



            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $spreadsheet->getProperties()->setCreator("Alex Braun")
                ->setLastModifiedBy("ED Portal der TU München")
                ->setTitle("Lehrdeputate - ".$exp_title)
                ->setSubject("Lehrdeputate - ".$exp_title)
                ->setDescription("Exportierte Lehrdeputate aus dem ED-Portal.")
                ->setKeywords("lehrdeputat, ed, ED portal, ".$exp_title)
                ->setCategory("lehrdeputat");

            $spreadsheet->setActiveSheetIndex(0);



            $rangeList = $this->generateColumnRange('A', 'ZZ');
            $alphabet   = $rangeList;
            $num_cells = min($num_cells + 3, count($alphabet) - 1);
            $final_cell = $alphabet[$num_cells];
            $spreadsheet->getActiveSheet()->getStyle('A1:'.$final_cell.'1')->applyFromArray(
                ['fill' 	=> ['type'		=> Fill::FILL_SOLID, 'color'		=> ['argb' => 'EDEDED']], 'borders' => ['bottom'	=> ['borderStyle' => Border::BORDER_MEDIUM]]]
            );
            $spreadsheet->getActiveSheet()
                ->setCellValue('A1', 'Lehrstuhl')
                ->setCellValue('B1', 'Department')
                ->setCellValue('C1', 'Vorname')
                ->setCellValue('D1', 'Nachname')
                ->setCellValue('E1', 'Amtsbezeichnung');
            $act_cell = 5;
            foreach ($request['post']['round_id'] as $rid) {
                if ($act_cell + 3 >= count($alphabet)) {
                    // If the next set of cells would exceed the alphabet array, break out of the loop
                    break;
                }
                //            var_dump($act_cell);
                $act_cell1 = $act_cell;
                $act_cell2 = $act_cell1 + 1;
                $act_cell3 = $act_cell2 + 1;
                $act_cell4 = $act_cell3 + 1;
                $act_cell5 = $act_cell4 + 1;
                $act_cell6  = $act_cell5 + 1;
                $act_cell = $act_cell + 6;
                $spreadsheet->getActiveSheet()
                    ->setCellValue($alphabet[$act_cell1].'1', $this->round[$rid]['name'])
                    ->setCellValue($alphabet[$act_cell1].'2', 'Verpflichtung')
                    ->setCellValue($alphabet[$act_cell2].'2', 'Erbracht. Abschlussarbeiten')
                    ->setCellValue($alphabet[$act_cell3].'2', 'Erbracht. Kurse')
                    ->setCellValue($alphabet[$act_cell4].'2', 'Erbracht')
                    ->setCellValue($alphabet[$act_cell5].'2', 'Differenz')
                    ->setCellValue($alphabet[$act_cell6].'2', 'Kommentar');
            }

            $spreadsheet->getActiveSheet()->getStyle('A1:'.$final_cell.'1')->getFont()->setBold(true);
            $spreadsheet->getActiveSheet()->setTitle('Lehrdeputate Übersicht');

            $i = 3;
            foreach ($deputat_ex as $dep) {
                $sum = 0;
                foreach ($dep['user'] as $user) {
                    //            below is important to decode the department name as single decode wasnt able produce output in spreeadsheet
                    $dep_name = html_entity_decode((string) $dep['name'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    $spreadsheet->getActiveSheet()
                        ->setCellValue('A'.$i, htmlspecialchars_decode((string) $dep_name))
                        ->setCellValue('B'.$i, htmlspecialchars_decode((string) $user['department']))
                        ->setCellValue('C'.$i, $user['firstname'])
                        ->setCellValue('D'.$i, $user['lastname'])
                        ->setCellValue('E'.$i, $user['bezeichnung']);

                    $act_cell = 5;
                    foreach ($request['post']['round_id'] as $rid) {
                        if ($act_cell + 3 >= count($alphabet)) {
                            // If the next set of cells would exceed the alphabet array, break out of the loop
                            break;
                        }
                        $act_cell1 = $act_cell;
                        $act_cell2 = $act_cell1 + 1;
                        $act_cell3 = $act_cell2 + 1;
                        $act_cell4 = $act_cell3 + 1;
                        $act_cell5 = $act_cell4 + 1;
                        $act_cell6  = $act_cell5 + 1;
                        $act_cell = $act_cell + 6;

                        $user['round'][$rid]['verpflichtung'] ??= '';
                        $user['round'][$rid]['erbracht_abschlussarbeiten'] ??= '';
                        $user['round'][$rid]['erbracht_kurse'] ??= '';
                        $user['round'][$rid]['erbracht'] ??= '';
                        $user['round'][$rid]['diff'] ??= '';
                        $user['round'][$rid]['comment'] ??= '';

                        $spreadsheet->getActiveSheet()
                            ->setCellValue($alphabet[$act_cell1].$i, $user['round'][$rid]['verpflichtung'])
                            ->setCellValue($alphabet[$act_cell2].$i, $user['round'][$rid]['erbracht_abschlussarbeiten'])
                            ->setCellValue($alphabet[$act_cell3].$i, $user['round'][$rid]['erbracht_kurse'])
                            ->setCellValue($alphabet[$act_cell4].$i, $user['round'][$rid]['erbracht'])
                            ->setCellValue($alphabet[$act_cell5].$i, $user['round'][$rid]['diff'])
                            ->setCellValue($alphabet[$act_cell6].$i, $user['round'][$rid]['comment']);
                    }
                    $i++;
                }
            }



            # EXPORT FOR HR1
            $sheet_iterator = 1;
            foreach ($request['post']['round_id'] as $rid) {
                $spreadsheet->createSheet();
                $spreadsheet->setActiveSheetIndex($sheet_iterator);
                $sheet_iterator++;

                // Ensure the title does not exceed 31 characters
                $sheetTitle = 'Lehrdeputate ' . $this->round[$rid]['sorted_name'];
                $sheetTitle = $this->trimSheetTitle($sheetTitle);

                $spreadsheet->getActiveSheet()->setTitle($sheetTitle);
                if (!(empty($akkum_list))) {
                    $spreadsheet->getActiveSheet()
                        ->setCellValue('A1', 'Berichtspflicht gemäß § 8 Lehrverpflichtungsverordung (LUFV) für das ' . $this->round[$rid]['name'])
                        ->setCellValue('A2', 'Gewährte Lehrverpflichtungsermäßigungen gemäß § 7 LUFV')
                        ->setCellValue('A3', 'Universität:')
                        ->setCellValue('A4', 'School:')
                        ->setCellValue('A5', 'Semester:')
                        ->setCellValue('A10', 'Personalkategorie')
                        ->setCellValue('A11', '1')
                        ->setCellValue('A12', 'Professoren')
                        ->setCellValue('A13', 'Lehrprofessuren')
                        ->setCellValue('A14', 'Juniorprofessuren')
                        ->setCellValue('A15', 'Akademische Oberräte im Beamtenverhältnis auf Zeit')
                        ->setCellValue('A16', 'Akademische Räte im Beamtenverhältnis auf Zeit')
                        ->setCellValue('A17', 'Wissenschaftliche Mitarbeiter im Beamtenverhältnis')
                        ->setCellValue('A18', 'Lehrkräfte für besondere Aufgaben')
                        ->setCellValue('A19', 'Angestellte')
                        ->setCellValue('B12', $akkum_list['verpflichtung'][1])
                        ->setCellValue('B13', 'N/A')
                        ->setCellValue('B14', 'N/A')
                        ->setCellValue('B15', $akkum_list['verpflichtung'][2])
                        ->setCellValue('B16', $akkum_list['verpflichtung'][3])
                        ->setCellValue('B17', $akkum_list['verpflichtung'][4])
                        ->setCellValue('B18', $akkum_list['verpflichtung'][5])
                        ->setCellValue('B19', $akkum_list['verpflichtung'][6]);
                    $spreadsheet->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
                }

            }

            $spreadsheet->setActiveSheetIndex(0);
            //         setting width of colums as per data
            foreach ($this->generateColumnRange('A', $final_cell) as $columnID) {
                $spreadsheet->getActiveSheet()->getColumnDimension($columnID)->setAutoSize(true);
            }
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="lehrdeputate_'.$exp_title.'.xlsx"');
            header('Cache-Control: max-age=0');
            $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
            $writer->save('php://output');
            exit();
        }
    }

    /**
     * @param string $start
     * @param string $end
     * @return array<int, string>
     */
    private function generateColumnRange(string $start, string $end): array
    {
        $columns = [];
        $startLength = strlen((string) $start);
        $endLength = strlen((string) $end);

        // Generate single-letter columns if the start is a single letter
        if ($startLength === 1) {
            for ($i = ord($start); $i <= ord('Z'); $i++) {
                $columns[] = chr($i);
                if (chr($i) === $end) {
                    return $columns;
                }
            }
            $start = 'A';
        }

        // Generate double-letter columns
        for ($i = ord($start[0]); $i <= ord($end[0]); $i++) {
            for ($j = ord($startLength === 2 ? $start[1] : 'A'); $j <= ord('Z'); $j++) {
                $columns[] = chr($i) . chr($j);
                if (chr($i) . chr($j) === $end) {
                    return $columns;
                }
            }
        }
        return $columns;
    }

    /**
     * Trims the sheet title to a maximum of 31 characters.
     *
     * @param string $title The title to trim.
     * @return string
     */
    public function trimSheetTitle(string $title): string
    {
        return substr((string) $title, 0, 31);
    }
}
