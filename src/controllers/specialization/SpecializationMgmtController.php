<?php

namespace App\controllers\specialization;

global $url_ftp;
require_once($url_ftp.'core_infrastructure/models/ChairModel.php');

use App\models\specialization\SpecializationModel;
use App\views\specialization\SpecializationMgmtView;
use koinon\core_infrastructure\models\ChairModel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class SpecializationMgmtController
{
    private readonly ChairModel $chairModel;
    public function __construct(protected SpecializationMgmtView $view, protected SpecializationModel $model, protected $url_lang, protected $file_url)
    {
        $this->chairModel = new ChairModel($model->getDb());
    }
    public function handleRequest(): void
    {
        global $request;
        if (isset($request['get']['add'])) {
            $this->addRound();
            return;
        }
        if (isset($request['get']['del'])) {
            $this->delRound();
            return;
        }
        if (isset($request['get']['details'])) {
            $this->handleDetails();
            return;
        }
        if (isset($request['get']['edit'])) {
            $this->editRound();
            return;
        }
        if (isset($request['get']['config'])) {
            $this->handleConfig();
            return;
        }
        if (isset($request['db']['export'])) {
            $this->export(); // exit inside
        }
        //only if not returned before
        $this->mainView();
    }
    public function export(): void
    {
        global $request;
        $round_db = $this->model->getRoundById($request['db']['export']);
        if ($round_db->num_rows != 1) {
            redirect($this->url_lang.$this->file_url);
        } else {
            //$vertiefungs = $this->model->getVertiefungbi(false)['vertiefung_qs'];
            $vertiefungs = $this->model->getVertiefungbi(false);
            $i = 1;
            foreach (array_keys($vertiefungs) as $myvert) {
                $vertiefung_counted[$myvert] = $i;
                $i++;
            }
            $round = $round_db->fetch_assoc();
            $num_cells = 4 + count($vertiefungs);
            $exp_title = $round['name'];
            $alphabet   = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z', 'AA', 'AB', 'AC', 'AD', 'AE', 'AF', 'AG', 'AH', 'AI', 'AJ', 'AK', 'AL', 'AM', 'AN', 'AO', 'AP', 'AQ', 'AR', 'AS', 'AT', 'AU', 'AV', 'AW', 'AX', 'AY', 'AZ'];
            $final_cell = $alphabet[$num_cells];

            $spreadsheet = new Spreadsheet();
            $spreadsheet->getActiveSheet();
            $spreadsheet->getProperties()->setCreator("Alex Braun")
                ->setLastModifiedBy("ED Portal der TU München")
                ->setTitle("Vertiefung Master BI - ".$exp_title)
                ->setSubject("Vertiefung Master BI - ".$exp_title)
                ->setDescription("Exportierte Master BI Vertiefungsmeldungen aus dem ED-Portal.")
                ->setKeywords("vertiefung, bauingenieur, master, ed, ED portal, ".$exp_title)
                ->setCategory("Vertiefung");

            $spreadsheet->setActiveSheetIndex(0);
            $spreadsheet->getActiveSheet()->getStyle('A1:'.$final_cell.'1')->applyFromArray(
                ['fill' 	=> ['type'		=> Fill::FILL_SOLID, 'color'		=> ['argb' => 'EDEDED']], 'borders' => ['bottom'	=> ['borderStyle' => Border::BORDER_MEDIUM]]]
            );
            $spreadsheet->getActiveSheet()
                ->setCellValue('A1', 'Matrikelnummer')
                ->setCellValue('B1', 'Nachname')
                ->setCellValue('C1', 'Vorname')
                ->setCellValue('D1', 'Email')
                ->setCellValue('E1', 'Meldung am');
            $j = 5;
            foreach ($vertiefungs as $vt) {
                $spreadsheet->getActiveSheet()
                    ->setCellValue($alphabet[$j].'1', $vt);
                $j++;
            }
            $spreadsheet->getActiveSheet()->getStyle('A1:'.$final_cell.'1')->getFont()->setBold(true);
            $spreadsheet->getActiveSheet()->setTitle('Vertiefung BI - '.$round['sorted_name']);

            $spreadsheet->createSheet();
            $spreadsheet->setActiveSheetIndex(1);
            $final_cell = 'J';
            $spreadsheet->getActiveSheet()->getStyle('A1:'.$final_cell.'1')->applyFromArray(
                ['fill' 	=> ['type'		=> Fill::FILL_SOLID, 'color'		=> ['argb' => 'EDEDED']], 'borders' => ['bottom'	=> ['borderStyle' => Border::BORDER_MEDIUM]]]
            );
            $spreadsheet->getActiveSheet()
                ->setCellValue('A1', 'Matrikelnummer')
                ->setCellValue('B1', 'Bewerbernummer')
                ->setCellValue('C1', 'Nachname')
                ->setCellValue('D1', 'Vorname')
                ->setCellValue('E1', 'Email')
                ->setCellValue('F1', 'Meldung am')
                ->setCellValue('G1', 'Leitfach')
                ->setCellValue('H1', '2. Vertiefung')
                ->setCellValue('I1', '3. Vertiefung')
                ->setCellValue('J1', '4. Vertiefung');
            $spreadsheet->getActiveSheet()->getStyle('A1:'.$final_cell.'1')->getFont()->setBold(true);
            $spreadsheet->getActiveSheet()->setTitle('Übersicht - '.$round['sorted_name']);

            $k = 2;
            $meldungen = $this->model->getMeldungenByRoundId($round['id']);

            foreach ($meldungen as $student) {
                $spreadsheet->setActiveSheetIndex(0);
                $spreadsheet->getActiveSheet()
                    ->setCellValue('A' . $k, $student['matrikel'])
                    ->setCellValue('B' . $k, $student['lastname'])
                    ->setCellValue('C' . $k, $student['firstname'])
                    ->setCellValue('D' . $k, $student['email'])
                    ->setCellValue('E' . $k, date("d.m.Y", $student['timestamp']))
                    ->setCellValue($alphabet[$vertiefung_counted[$student['vertiefung_1']] + 4] . $k, 'Leitfach')
                    ->setCellValue($alphabet[$vertiefung_counted[$student['vertiefung_2']] + 4] . $k, 'x')
                    ->setCellValue($alphabet[$vertiefung_counted[$student['vertiefung_3']] + 4] . $k, 'x')
                    ->setCellValue($alphabet[$vertiefung_counted[$student['vertiefung_4']] + 4] . $k, 'x');
                $spreadsheet->setActiveSheetIndex(1);
                $spreadsheet->getActiveSheet()
                    ->setCellValue('A' . $k, $student['matrikel'])
                    ->setCellValue('B' . $k, $student['bewerbernummer'])
                    ->setCellValue('C' . $k, $student['lastname'])
                    ->setCellValue('D' . $k, $student['firstname'])
                    ->setCellValue('E' . $k, $student['email'])
                    ->setCellValue('F' . $k, date("d.m.Y", $student['timestamp']))
                    ->setCellValue('G' . $k, $vertiefungs[$vertiefung_counted[$student['vertiefung_1']]])
                    ->setCellValue('H' . $k, $vertiefungs[$vertiefung_counted[$student['vertiefung_2']]])
                    ->setCellValue('I' . $k, $vertiefungs[$vertiefung_counted[$student['vertiefung_3']]])
                    ->setCellValue('J' . $k, $vertiefungs[$vertiefung_counted[$student['vertiefung_4']]]);

                $k++;
            }
            foreach (range('A', $final_cell) as $columnID) {
                $spreadsheet->getActiveSheet()->getColumnDimension($columnID)
                    ->setAutoSize(true);
            }
            $spreadsheet->setActiveSheetIndex(0);
            foreach (range('A', 'E') as $columnID) {
                $spreadsheet->getActiveSheet()->getColumnDimension($columnID)
                    ->setAutoSize(true);
            }
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="meldung_vertiefungbi_'.$round['sorted_name'].'.xlsx"');
            header('Cache-Control: max-age=0');
            $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
            $writer->save('php://output');
            exit();

        }
    }
    public function handleConfig(): void
    {
        global $request;
        $ls = $this->chairModel->getActiveChairs(['id', 'shortname']);
        $specialization = $this->model->getVertiefungbi();
        $spec_no_querschnitt = $this->model->getVertiefungsNotQuerschnitt();
        $spec2ls = $this->model->getLst2Vert();
        if (isset($request['get']['vert-add']) || isset($request['get']['vert-edit'])) {
            $this->handleAddEditVertiefung();
            return;
        }

        if (isset($request['get']['conf-add'])) {
            if (isset($request['post']['submit'])) {
                foreach ($spec2ls as $relation) {
                    if ($relation['chair'] == $request['db']['chair'] or $relation['vert'] == $request['db']['specialization']) {
                        $_SESSION['error'] = vars('relation_exists');
                        redirect($this->url_lang.$this->file_url.'config/?conf-add');
                    }
                }
                if (isset($ls[$request['db']['chair']]) and isset($specialization[$request['db']['specialization']])) {
                    $this->model->addLs2vert($request['db']['chair'], $request['db']['specialization']) ? $_SESSION['success'] = vars('added') : $_SESSION['error'] = vars('db_error');
                    redirect($this->url_lang.$this->file_url.'config');
                } else {
                    $_SESSION['error'] = vars('enter_valid_data');
                    redirect($this->url_lang.$this->file_url.'config/?conf-add');
                }
            }
            if (!isset($request['post']['submit'])) {
                $ls_options = [];
                foreach ($ls as $l) {
                    $ls_options[$l['id']] = $l['shortname'];
                }
                $free_spec = $spec_no_querschnitt;
                foreach ($spec2ls as $relation) {
                    if (array_key_exists($relation['chair'], $ls_options)) {
                        unset($ls_options[$relation['chair']]);
                    }
                    if (array_key_exists($relation['vert'], $free_spec)) {
                        unset($free_spec[$relation['vert']]);
                    }
                }
                if ($free_spec == [] or $ls_options == []) {
                    $_SESSION['error'] = vars('no_chairs_or_specializations');
                    redirect($this->url_lang.$this->file_url.'config');
                }
                $this->view->renderAddConfigForm($ls_options, $free_spec);
            }
            return;
        }
        if (isset($request['get']['conf-del'])) {
            if (!isset($spec2ls[$request['db']['conf-del']])) {
                $_SESSION['error'] = vars('not_found');
                redirect($this->url_lang.$this->file_url.'config');
                unset($request['get']['conf-del']);
            }
            $this->model->deleteLs2vert($request['db']['conf-del']) ? $_SESSION['success'] = vars('deleted') : $_SESSION['error'] = vars('db_error');
            redirect($this->url_lang.$this->file_url.'config');
        }
        if (isset($request['get']['vert-del'])) {
            if (!isset($specialization[$request['db']['vert-del']])) {
                $_SESSION['error'] = vars('not_found');
                redirect($this->url_lang.$this->file_url.'config');
                unset($request['get']['vert-del']);
            }
            foreach ($spec2ls as $key => $value) {
                if ($value['vert'] == $request['db']['vert-del']) {
                    $_SESSION['error'] = vars('spec2chair_has_rel');
                    $_SESSION['info'] = vars('note_delete_relations');
                    redirect($this->url_lang.$this->file_url.'config');
                    unset($request['get']['vert-del']);
                }
            }
            $this->model->deleteVertiefung($request['db']['vert-del']) ? $_SESSION['success'] = vars('deleted') : $_SESSION['error'] = vars('db_error');
            redirect($this->url_lang.$this->file_url.'config');
        }
        $this->view->renderConfigView($specialization, $spec2ls, $ls);
    }
    private function handleAddEditVertiefung(): void
    {
        global $request;
        $is_edit_mode = isset($request['get']['vert-edit']) && (int)$request['get']['vert-edit'] > 0;
        $specialization_id = $is_edit_mode ? (int)$request['get']['vert-edit'] : 0;
        if ($is_edit_mode) {
            $specialization_data = $this->model->getVetiefungById($specialization_id);
            $existing_specialization = $specialization_data['vertiefung'] ?? '';
        } else {
            $existing_specialization = '';
        }
        $add_form = $this->view->renderAddSpecializationForm($is_edit_mode, $specialization_id, $existing_specialization);
        if ($add_form->isFilled()) {
            $specialization = $request['db']['specialization'] ?? '';
            if (strlen((string) $specialization) > 5) {
                if ($is_edit_mode) {
                    $this->model->editVertiefung($specialization, $specialization_id) ? $_SESSION['success'] = vars('updated') : $_SESSION['error'] = vars('db_error');
                } else {
                    $this->model->addVertiefung($specialization) ? $_SESSION['success'] = vars('added') : $_SESSION['error'] = vars('db_error');
                }
                redirect($this->url_lang . $this->file_url . 'config');
            } else {
                $_SESSION['error'] = vars('enter_valid_data');
                redirect($this->url_lang . $this->file_url . 'config/?' . ($is_edit_mode ? 'vert-edit=' . $specialization_id : 'vert-add'));
            }
        }
    }
    public function editRound(): void
    {
        global $request;
        $db_round = $this->model->getRoundById($request['get']['edit']);
        $check = $db_round->num_rows;
        if ($check != 1) {
            unset($request['get']['edit']);
            $_SESSION['error']	=	vars('obj404');
        }
        $round = $db_round->fetch_assoc();
        $form = $this->view->renderEditRoundForm($round);
        if ($form->isFilled()) {
            $round_limit_ts = $this->calcRoundLimit($request['db']['date_end_round']);
            $round_start_ts = $this->calcRoundStart($request['db']['date_start_round']);
            $success = $this->model->editRound($round['id'], $request['post']['semester'], $request['post']['sort_name'], $round_start_ts, $round_limit_ts);
            $success ? $_SESSION['success'] = vars('prop_round_edited') : $_SESSION['error'] = vars('db_error');
            redirect($this->url_lang.$this->file_url);
        }
    }
    public function handleDetails(): void
    {
        global $request;
        //$vertiefung = $this->model->getVertiefungbi()['vertiefung_qs'];
        $vertiefung = $this->model->getVertiefungbi();
        if (isset($request['get']['student'])) {
            $student = $this->model->getMeldungById($request['db']['student']);
            if (!$student) {
                unset($request['get']['student']);
                $request['sess']['error'] = vars('not_found');
            } else {
                if (isset($request['get']['edit_student'])) {
                    $form = $this->view->renderEditStudentForm($student, $vertiefung);
                    if ($form->isFilled()) {
                        $success = $this->model->updateMeldung(
                            $request['db']['student'],
                            $request['db']['bewerbernummer'],
                            $request['db']['lastname'],
                            $request['db']['firstname'],
                            $request['db']['matrikel'],
                            $request['db']['email'],
                            $request['db']['vertiefung_1'],
                            $request['db']['vertiefung_2'],
                            $request['db']['vertiefung_3'],
                            $request['db']['vertiefung_4']
                        );
                        $success ? $_SESSION['success'] = 'Meldung geändert.' : $_SESSION['error'] = vars('db_error');
                        redirect($this->url_lang.$this->file_url.'Details/'.$request['get']['details']);
                    }
                }
                if (isset($request['get']['del_student'])) {
                    if (!isset($request['post']['deleted'])) {
                        $this->view->renderDeleteStudentForm($student);
                    } else {
                        $success = $this->model->deleteMeldungById($request['db']['student']);
                        $success ? $_SESSION['success'] = 'Meldung gelöscht.' : $_SESSION['error'] = vars('db_error');
                        redirect($this->url_lang.$this->file_url.'Details/'.$request['get']['details']);
                    }
                }
            }
        }
        if (!isset($request['get']['student'])) {
            $meldungen = $this->model->getMeldungenByRoundId($request['db']['details']);
            $round = $this->model->getRoundById($request['db']['details'])->fetch_assoc();
            $this->view->renderStudentTable($meldungen, $round, $vertiefung);
        }
    }
    public function delRound(): void
    {
        global $request;
        if (isset($request['post']['deleted'])) {
            $success = $this->model->delRound($request['get']['del']);
            $success ? $_SESSION['success']	= vars('prop_round_deleted') : $_SESSION['error'] = vars('db_error');
            redirect($this->url_lang.$this->file_url);
        }
        if (!isset($request['post']['deleted'])) {
            $this->view->renderDelRoundForm();
        }
    }
    public function mainView(): void
    {
        $rounds = $this->model->getMgmtRounds();
        $this->view->render($rounds);
    }
    public function calcRoundLimit($date_end_round): false|int
    {
        $round_limit = explode('.', (string)$date_end_round);
        if (count($round_limit) != 3) {
            $round_limit_tmp = explode('-', (string)$date_end_round);
            $round_limit[0] = $round_limit_tmp[2];
            $round_limit[1] = $round_limit_tmp[1];
            $round_limit[2] = $round_limit_tmp[0];
        }
        return mktime(23, 59, 59, $round_limit[1], $round_limit[0], $round_limit[2]);
    }
    public function calcRoundStart($date_start_round): false|int
    {
        $round_start	= explode('.', (string) $date_start_round);
        if (count($round_start) != 3) {
            $round_start_tmp = explode('-', (string) $date_start_round);
            $round_start[0] = $round_start_tmp[2];
            $round_start[1] = $round_start_tmp[1];
            $round_start[2] = $round_start_tmp[0];
        }
        return mktime(00, 00, 01, $round_start[1], $round_start[0], $round_start[2]);
    }
    public function addRound(): void
    {
        global $request;
        $form = $this->view->renderAddRoundForm();
        if ($form->isFilled()) {
            $round_start_ts = $this->calcRoundStart($request['db']['date_start_round']);
            $round_limit_ts = $this->calcRoundLimit($request['db']['date_end_round']);
            $success = $this->model->addRound($request['db']['semester'], $request['db']['sort_name'], $round_limit_ts, $round_start_ts);
            $success ? $_SESSION['success']	= vars('prop_round_added') : $_SESSION['error'] = vars('db_error');
            redirect($this->url_lang.$this->file_url);
        }
    }

}
