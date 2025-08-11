<?php

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class StudienpreiseMgmtController
{
    public string $url_lang;
    public string $file_url;
    public string $url_ftp;
    public array $round_max;
    public array $round;
    public array $round_options;
    public array $preise;
    public array $abschluss_type_options;

    public int $get_round;





    public function __construct(private readonly StudienpreiseMgmtModel $model, private readonly StudienpreiseMgmtView $view, private readonly array $userdata, private readonly array $request)
    {
        global $url_lang, $file_url, $url_ftp;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->url_ftp = $url_ftp;


        $this->loadData($this->request);
    }





    public function loadData($request): void
    {

        /* SELECT ROUND */
        $round_req = $this->model->getLatestActiveRounds();
        $this->round_max['value'] = 0;
        $this->round_max['id'] = 0;
        $this->round = [];
        $this->round_options = [];

        while ($round_tmp = $round_req->fetch_assoc()) {
            $this->round[$round_tmp['id']]['name'] = $round_tmp['name'];
            $this->round_options[$round_tmp['id']] = $round_tmp['name'];
            $this->round[$round_tmp['id']]['sorted_name'] = $round_tmp['sorted_name'];
            if ($this->round_max['value'] < $round_tmp['timelimit']) {
                $this->round_max['value'] = $round_tmp['timelimit'];
                $this->round_max['id'] = $round_tmp['id'];
            }
        }

        $request['get']['r'] = isset($request['get']['r']) ? (int)$request['get']['r'] : '';
        if (isset($this->round[(int)$request['get']['r']])) {
            $this->get_round = (int)$request['db']['r'];
        } else {
            $this->get_round = $this->round_max['id'];
        }



        $preise_req = $this->model->getAllAwards();
        while ($mypreis = $preise_req->fetch_assoc()) {
            $this->preise[$mypreis['id']]['title'] = $mypreis['title'];
            $this->preise[$mypreis['id']]['description_de'] = $mypreis['description_de'];
            $this->preise[$mypreis['id']]['description_en'] = $mypreis['description_en'];
            $this->preise[$mypreis['id']]['abschluss_type'] = $mypreis['abschluss_type'];
        }


        $abschluss_type_req = $this->model->getAllActiveAbschlussTypes();
        $this->abschluss_type_options = [];
        while ($abschluss_type_arr = $abschluss_type_req->fetch_assoc()) {
            $this->abschluss_type_options[$abschluss_type_arr['id']] = $abschluss_type_arr['title'];
        }


    }


    public function handleRequest($request): void
    {
        if (isset($request['get']['preise'])) {
            $this->handlePreise($request);
        } elseif (isset($request['get']['export'])) {
            $this->handleAbschlussExport($request);
        } elseif (isset($request['get']['nominierungen'])) {
            $this->handleNominierungen($request);
        } else {
            $this->handleOverview($request);
        }




    }

    private function handlePreise($request): void
    {
        if (isset($request['get']['del'])) {
            $award_query = $this->model->getAwardById($request['db']['del']);
            if ($award_query->num_rows != 1) {
                $_SESSION['error'] = vars('not_found');
                redirect($this->url_lang . $this->file_url);
            } else {
                $award = $award_query->fetch_assoc();
                if (isset($request['post']['deleted'])) {
                    $delquery = $this->model->markAwardAsDeleted($request['db']['del']);
                    if ($delquery) {
                        $_SESSION['success'] = vars('award_deleted');
                        redirect($this->url_lang . $this->file_url);
                    } else {
                        $_SESSION['error'] = vars('database_error');
                        redirect($this->url_lang . $this->file_url);
                    }
                }
                if (!isset($request['post']['deleted'])) {
                    $this->view->deleteTemplate($award, $request);
                }
            }
        }
        if (isset($request['get']['act'])) {
            $award_query = $this->model->getAwardById($request['db']['act']);
            if ($award_query->num_rows != 1) {
                $_SESSION['error'] = vars('not_found');
                redirect($this->url_lang . $this->file_url);
            } else {
                $award = $award_query->fetch_assoc();
                if (isset($request['post']['activated'])) {
                    $award_state = $award['active'] == 1 ? 0 : 1;

                    $delquery = $this->model->updateAwardActiveState($request['db']['act'], $award_state);
                    if ($delquery) {
                        if ($award_state == 1) {
                            $_SESSION['success'] = vars('award_activated');
                        } else {
                            $_SESSION['success'] = vars('award_deactivated');
                        }
                    } else {
                        $_SESSION['error'] = vars('database_error');
                        redirect($this->url_lang . $this->file_url);
                    }

                    redirect($this->url_lang . $this->file_url);
                }
                if (!isset($request['post']['activated'])) {
                    $this->view->activedeactiveTemplate($award, $request);
                }
            }
        }
        if (isset($request['get']['edit'])) {
            if (isset($request['post']['edited'])) {
                if (empty($request['post']['abschluss_art']) or empty($request['post']['title']) or empty($request['post']['description_de']) or empty($request['post']['description_en'])) {
                    unset($request['post']['edited']);
                    $request['sess']['error'] = vars('correct_entries');
                } else {
                    $abschluss_string = '';
                    foreach ($request['post']['abschluss_art'] as $item) {
                        $abschluss_string = empty($abschluss_string) ? $item : $abschluss_string . ',' . $item;
                    }


                    $update_string = $this->model->updateAwardDetails($request['db']['edit'], $request['post']['title'], $abschluss_string, $request['post']['description_de'], $request['post']['description_en']);
                    if ($update_string) {
                        $_SESSION['success'] = vars('award_edited');
                        redirect($this->url_lang . $this->file_url);

                    } else {
                        $_SESSION['error'] = vars('database_error');
                        redirect($this->url_lang . $this->file_url);
                    }
                }
            }
            if (!isset($request['post']['edited'])) {
                $award_query = $this->model->getAwardById($request['db']['edit']);
                $award = $award_query->fetch_assoc();
                $config['tinyMCE'] = 1;
                $selected_abschluss = explode(',', (string)$award['abschluss_type']);
                $this->view->editTemplate($award, $this->abschluss_type_options, $selected_abschluss, $request);
            }
        }
        if (isset($request['get']['add'])) {
            global $config;

            $config['tinyMCE'] = 1;


            $award_form = $this->view->addTemplate($this->abschluss_type_options, $request);



            // Handle form submission if form is filled replacing isSet
            if ($award_form->isFilled()) {
                $title = $request['post']['title'];

                //Text Areas --> To remove HTML tags before saving to the database use --> strip_tags
                $description_de = strip_tags((string) $request['post']['description_de']);
                $description_en = strip_tags((string) $request['post']['description_en']);

                $abschluss_art = implode(',', (array)($request['post']['abschluss_art'] ?? []));


                $result = $this->model->insertAward($title, $abschluss_art, $description_de, $description_en);
                // Redirect or show success message after form submission
                if ($result) {
                    $_SESSION['success'] = vars('award_added_successfully');
                    redirect($this->url_lang . $this->file_url);
                } else {
                    $_SESSION['error'] = vars('database_error');
                    redirect($this->url_lang . $this->file_url);
                }
            }
        }
    }

    private function handleAbschlussExport($request): void
    {
        global $config;
        if (!isset($request['get']['r']) or !isset($request['get']['a'])) {
            redirect($this->url_lang . $this->file_url);
        } else {

            $nominations_req = $this->model->getNominationsByRoundAndAwardExport($request['get']['r'], $request['get']['a']);
            if ($nominations_req->num_rows == 0) {
                $_SESSION['error'] = vars('no_nominations');
                redirect($this->url_lang . $this->file_url);
            } else {
                $final_cell = 'Q';
                $spreadsheet = new Spreadsheet();
                $sheet = $spreadsheet->getActiveSheet();
                $spreadsheet->getProperties()->setCreator("Alex Braun")
                    ->setLastModifiedBy($config['title'] . " der TU München")
                    ->setTitle("Studienpreise " . $this->round[$request['get']['r']]['name'] . " - " . $this->preise[$request['db']['a']]['title'])
                    ->setSubject("Studienpreise " . $this->round[$request['get']['r']]['name'] . " - " . $this->preise[$request['db']['a']]['title'])
                    ->setDescription("Exportierte Studienpreise aus dem " . $config['title'])
                    ->setKeywords("studienpreise, " . $config['title'] . ", " . $this->round[$request['get']['r']]['name'])
                    ->setCategory("Studienpreise");

                $spreadsheet->setActiveSheetIndex(0);
                $spreadsheet->getActiveSheet()->getStyle('A1:' . $final_cell . '1')->applyFromArray(
                    ['fill' => ['type' => Fill::FILL_SOLID, 'color' => ['argb' => 'EDEDED']], 'borders' => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM]]]
                );
                $spreadsheet->getActiveSheet()
                    ->setCellValue('A1', 'Nachname')
                    ->setCellValue('B1', 'Vorname')
                    ->setCellValue('C1', 'Email')
                    ->setCellValue('D1', 'Telefon')
                    ->setCellValue('E1', 'Adresse')
                    ->setCellValue('F1', 'Titel der Arbeit')
                    ->setCellValue('G1', 'Abschlussarbeit')
                    ->setCellValue('H1', 'Art der Arbeit')
                    ->setCellValue('I1', 'Zusammenfassung')
                    ->setCellValue('J1', 'Note')
                    ->setCellValue('K1', 'Abgabedatum')
                    ->setCellValue('L1', 'Semester')
                    ->setCellValue('M1', 'Begründung der Auszeichnung')
                    ->setCellValue('N1', 'Lebenssituation')
                    ->setCellValue('O1', 'Nomininiert von')
                    ->setCellValue('P1', 'Lehrstuhl');

                $spreadsheet->getActiveSheet()->getStyle('A1:' . $final_cell . '1')->getFont()->setBold(true);
                $clean_title = clean_string($this->preise[$request['db']['a']]['title']);
                $spreadsheet->getActiveSheet()->setTitle(substr($clean_title, 0, 30));
                $i = 2;

                while ($nomination = $nominations_req->fetch_assoc()) {
                    $spreadsheet->getActiveSheet()
                        ->setCellValue('A' . $i, $nomination['lastname'])
                        ->setCellValue('B' . $i, $nomination['firstname'])
                        ->setCellValue('C' . $i, $nomination['email'])
                        ->setCellValue('D' . $i, $nomination['phone'])
                        ->setCellValue('E' . $i, $nomination['address'])
                        ->setCellValue('F' . $i, $nomination['thesis_title'])
                        ->setCellValue('G' . $i, 'Thesis')
                        ->setCellValue('H' . $i, $this->abschluss_type_options[$nomination['type']])
                        ->setCellValue('I' . $i, $nomination['file_thesis_summary'])
                        ->setCellValue('J' . $i, $nomination['grade'])
                        ->setCellValue('K' . $i, date('d.m.Y', strtotime((string)$nomination['abgabe'])))
                        ->setCellValue('L' . $i, $nomination['semester'])
                        ->setCellValue('M' . $i, $nomination['file_begruendung'])
                        ->setCellValue('N' . $i, $nomination['file_student_situation'])
                        ->setCellValue('O' . $i, $nomination['nominator'])
                        ->setCellValue('P' . $i, $nomination['shortname']);
                    $spreadsheet->getActiveSheet()->getCell('H' . $i)->getHyperlink()->setUrl($this->url_lang . 'Download/Studienpreis/Thesis/' . $nomination['id']);
                    $i++;
                }
                foreach (range('A', 'K') as $columnID) {
                    $spreadsheet->getActiveSheet()->getColumnDimension($columnID)
                        ->setAutoSize(true);
                }

                $spreadsheet->setActiveSheetIndex(0);
                header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                header('Content-Disposition: attachment;filename="studienpreise_' . $this->round[$request['get']['r']]['sorted_name'] . '_' . $request['get']['a'] . '.xlsx"');
                header('Cache-Control: max-age=0');
                $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
                $writer->save('php://output');
                exit();
            }
        }
    }

    private function handleNominierungen($request): void
    {
        if (!isset($request['get']['r']) or !isset($request['get']['a'])) {
            redirect($this->url_lang . $this->file_url);
        } else {

            $nominations_req = $this->model->getNominationsByRoundAndAward($request['get']['r'], $request['get']['a']);
            if ($nominations_req->num_rows == 0) {
                $_SESSION['error'] = vars('no_nominations');
                redirect($this->url_lang . $this->file_url);
            } else {
                if (isset($request['get']['u'])) {

                    $nominee_req = $this->model->getNomineeByRoundAwardAndId($request['get']['r'], $request['get']['a'], $request['get']['u']);
                    if ($nominee_req->num_rows != 1) {
                        $_SESSION['error'] = vars('no_nominations');
                        redirect($this->url_lang . $this->file_url);
                    } else {
                        $nominee = $nominee_req->fetch_assoc();
                        $this->view->nomineeStudentDetails($this->preise, $request, $this->round, $nominee, $this->abschluss_type_options);
                    }
                } else {
                    $this->view->nominations($this->preise, $request, $this->round, $nominations_req);
                }
            }
        }
    }

    private function handleOverview($request): void
    {
        $preise_req = $this->model->getAwardsWithNominations($this->get_round);
        $this->view->overview($this->get_round, $this->round_options, $preise_req);
    }
}
