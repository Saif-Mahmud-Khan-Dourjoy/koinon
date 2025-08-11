<?php

use App\thesis\models\ThesisExportModel;
//use JetBrains\PhpStorm\NoReturn;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class ThesisExportController
{
    /** @var array<string, array<string, string>> */
    private array $excel_fields;
    /** @var array<int, string> */
    private array $ab_status;
    /** @var array<int, string> */
    private array $userstudies;
    /** @var array<int, string> */
    private array $yesno_options;
    public function __construct(protected ThesisExportView $view, protected ThesisExportModel $model, protected String $url_lang, protected String $file_url)
    {
        $this->yesno_options = [1 => vars('yes'), 0 => vars('no')];
    }

    public function handleRequest(string $export_type = null): void
    {

        global $request, $userrights,$date_today, $url_ftp, $userdata, $ab_type, $select_studies, $gradeList, $ab_lang, $yesno_options_return_topic;

        $ab_lang = [0 => vars('both'), 1 => vars('german'), 2 => vars('english')];
        $this->ab_status = [-6 => vars('alle_abschlussarbeiten'), -4 => vars('thesis_uploaded_grade'), -3 => vars('not_confirmed_thesis'), -2 => vars('thesis_returned'), -1 => vars('zulassung_nicht'), 0 => vars('gemeldet_confstu'), 1 => vars('gemeldet_varaussetzung'), 2 => vars('zulassungsvoraussetzungen_gep'), 3 => vars('bewertet'), 4 => vars('online_eintragen')];
        $yesno_options_return_topic = [2 => vars('yes').' + '.vars('approved'),1 => vars('yes'), 0 => vars('no')];
        $ab_type = [0 => vars('all_arten'), 1 => "Bachelor's Thesis", 2 => "Master's Thesis", 3 => "Studienarbeit"];
        //$chair_req = $db->query("SELECT id, name FROM lehrstuhl WHERE active");
        $chair_req = $this->model->isActive();
        //nulls used afterward in UNION to query all las
        $betreuer_req = $this->model->supervisors();

        $pruefer_1_req = $this->model->examiners();

        $chair[0] = vars('all_chairs');
        if ($chair_req instanceof mysqli_result) {
            while ($chairtmp = $chair_req->fetch_assoc()) {
                $chair[$chairtmp['id']] = htmlspecialchars_decode((string) $chairtmp['name']);
            }
        }

        $betreuer[0] = vars('all_betreuers');
        if ($betreuer_req instanceof mysqli_result) {
            while ($betreuertmp = $betreuer_req->fetch_assoc()) {
                $betreuer[$betreuertmp['betreuer']] = $betreuertmp['betreuer_name'];
            }
        }
        $pruefer[0] = vars('all_pruefers');
        if ($pruefer_1_req instanceof mysqli_result) {
            while ($pruefertmp = $pruefer_1_req->fetch_assoc()) {
                $pruefer[$pruefertmp['pruefer_1']] = $pruefertmp['pruefer_name'];
            }
        }
        $this->excel_fields = [
            vars('student_data') => [
                'study_type_name' => 'Studiengang Name',
                'study_type_string' => 'Study type',
                'student_mtk' => 'Matrikel',
                'student_firstname' => 'Student Firstname',
                'student_lastname' => 'Student Lastname',
                'student_email' => 'Student email'
            ],
            vars('supervising_chair') => [
                'lehrstuhl' => vars('lehrstuhl'),
                'supervisor' => vars('supervisor'), // betreuer
                'betreuer_2' => 'second betreuer',
                'pruefer_1' => vars('examiner'),
                'pruefer_2' => ' second pruefer'
            ],
            vars('thesis_data_important') => [
                'date_begin' => vars('begin'),
                'date_submission' => vars('abgabe'),
                'assessment_date' => 'Date beurteilung',
                'end_date' => 'Original Deadline',
                'date_vortrag' => 'Date vortrag',
                'vlg_req_final_new_date' => 'verlaengerung new final date',
            ],
            vars('status') => [
                'is_grade_confirmed' => 'grade confirmation',
                'status_string' => vars('thesis') .' '. vars('status'),
                'handed_in' => 'Handed in',
                'archived' => 'archived'
            ],
            vars('thesis_comp_coop') => [
                'auslaendischer_pruefer' => 'auslaendischer pruefer',
                'is_company_cooperating' => 'Company cooperation',
                'company_name' => vars('comp_name'),
                'company_operate' => 'company operate',
                'company_type' => vars('comp_type'),
                'comp_sup_name' => 'comp sup name',
                'comp_sup_mail' => 'comp sup mail',
                'external_uni' => 'external uni cooperation',
                'ext_sup_name' => 'ext sup name',
                'ext_uni_name' => 'ext uni name',
                'ext_sup_mail' => 'ext sup mail'
            ],
            // --- AoL Annotation --- 1156
            // This section defines the exportable fields related to AoL.
            // It allows administrators to include the status of the questionnaire in their data exports.
            // Future enhancements could involve exporting the actual answers to the questionnaire questions.
            vars('thesis_regist_data') => [
                'student_approved' => vars('student_approved'),
                'questionnaire_filled' => 'Questionnaire filled',
                'non_disclosure' => vars('sperrvermerk'),
                'grad_ceremony' => 'Graduation ceremony',
                'job_data_collection' => 'Job data collection',
                'ft_ranking' => 'FT ranking',
            ],
            vars('thesis_grade') => [
                'grade' => 'grade',
                'grade_presentation' => 'grade presentation',
            ],
            vars('thesis_data') => [
                'title_en' => 'English Title ',
                'title_de' => 'German title',
                'main_language' => vars('language'),
                'thesis_version' => 'Thesis version',
                'end_date' => 'Original Deadline',
                'is_return_requested' => 'return of thesis',
                'return_justification' => 'return justification',
                'unterbrechung' => 'unterbrechung',
                'exposeconfirmation' => 'Expose',
            ]
        ];
        $start_export	= isset($request['post']['init_export']);

        if (in_array(21, $userrights) and $export_type != 'chair_export') { // if user has extension rights => add block
            $this->excel_fields[vars('thesis_extension')] = [
                'vlg_req_weeks' => 'verlaengerung weeks',
                'vlg_req_type' => 'verlaengerung type',
                'vlg_req_reason' => 'verlaengerung reason',
                'vlg_req_final_new_date' => 'verlaengerung new final date',
                'vlg_req_comm' => 'verlaengerung comment',
            ];
        }

        //$studiengang_req = $db->query("SELECT a.id, s.id as study_id, s.name as studiengang, a.type, s.kennzahl, s.short FROM `lehre__abschlussarbeiten_studiengang` a JOIN studiengang s ON a.studiengang=s.id WHERE a.active");
        $studiengang_req = $this->model->isActive_studengang();
        $select_studies[0] = vars('all');
        $this->userstudies[0] = vars('all');
        if ($studiengang_req instanceof mysqli_result) {
            while ($st_tmp = $studiengang_req->fetch_assoc()) {
                $id = (int)$st_tmp['id'];
                $select_studies[$id] = '('.$st_tmp['kennzahl'].') '.$st_tmp['studiengang'] . ' ' .$ab_type[$st_tmp['type']];
                if (in_array($st_tmp['study_id'], $userdata['study_responsible'])) {
                    $this->userstudies[$id] = '('.$st_tmp['kennzahl'].') '.$st_tmp['studiengang'] . ' ' .$ab_type[$st_tmp['type']];
                }
            }
        }
        //prepare data
        //$lst_req	= $db->query("SELECT l.id, l.name, l.shortname FROM lehrstuhl l WHERE l.active ");
        $lst_req = $this->model->last_req();
        if ($lst_req instanceof mysqli_result) {
            while ($lst_tmp = $lst_req->fetch_assoc()) {
                $lst[$lst_tmp['id']] = $lst_tmp['name'];
                $lst_short[$lst_tmp['id']]    = $lst_tmp['shortname'];
            }
        }

        $reqGrades = $this->model->req_Grade();
        if ($reqGrades instanceof mysqli_result) {
            while ($grade = $reqGrades->fetch_assoc()) {
                $gradeList[$grade['id']] = grade($grade['id']);
            }
        }

        $view_sess_array = ["betreuer", "studiengang_id", "lehrstuhl", "pruefer", 'degree_type'];
        foreach ($view_sess_array as $item) {
            $request['sess'][$item] ??= 0;
        }
        $selected_type = $selected_betreuer = $selected_studytype = $selected_chair = $selected_pruefer = $selected_status = "";
        $status_query = [
            0 => ' AND a.student_approved=0 AND a.status=1',
            1 => ' AND a.student_approved AND a.status=1',
            2 => ' AND a.student_approved AND a.status=2 AND IFNULL(a.thesis_version,0) = 0', //  AND (a.grade>0 OR a.grade_tumonline>0)';
            3 => ' AND a.student_approved AND a.status=3',
            4 => ' AND a.student_approved AND a.status=4',
            -1 => ' AND a.status=-1',
            -2 => ' AND a.status=-2',
            -3 => ' AND a.status<3 AND (a.grade>0 OR a.grade_tumonline>0) AND
        (CASE
          WHEN a.pruefer_1 IS NOT NULL AND a.pruefer_2 IS NOT NULL THEN a.grade_confirmed <> 2
          WHEN a.pruefer_1 IS NOT NULL THEN a.grade_confirmed <> 1
          ELSE FALSE
        END)',
            -4 => ' AND a.status<3 AND (a.grade IS NULL OR a.grade = 0) AND (a.grade_tumonline IS NULL OR a.grade_tumonline = 0) AND thesis_version=1',
            -6 => ''
        ];
        if (isset($request['get']['action']) and $request['get']['action'] != 1) { // dont trigger on excel export because session variables can be stored from document table filters
            if (isset($request['get']['degree_type']) and array_key_exists($request['get']['degree_type'], $ab_type)) {
                $_SESSION['degree_type'] = $request['sess']['degree_type'] = $request['get']['degree_type'];
            }
            $selected_type = (isset($request['sess']['degree_type']) and $request['sess']['degree_type'] != 0) ? 'AND s.type=' . $request['sess']['degree_type'] : '';

            if (isset($request['get']['betreuer']) and array_key_exists($request['get']['betreuer'], $betreuer)) {
                $_SESSION['betreuer'] = $request['sess']['betreuer'] = $request['get']['betreuer'];
            }
            $selected_betreuer = (isset($request['sess']['betreuer']) and $request['sess']['betreuer'] != 0) ? "AND (a.betreuer = '" . $request['sess']['betreuer'] . "' OR a.betreuer_2='" . $request['sess']['betreuer'] . "')" : '';

            if (isset($request['get']['studiengang_id']) and array_key_exists($request['get']['studiengang_id'], $this->userstudies)) {
                $_SESSION['studiengang_id'] = $request['sess']['studiengang_id'] = $request['get']['studiengang_id'];
            }
            $selected_studytype = (isset($request['sess']['studiengang_id']) and $request['sess']['studiengang_id'] != 0) ? 'AND s.id=' . $request['sess']['studiengang_id'] : '';
            if (isset($request['get']['lehrstuhl']) and array_key_exists($request['get']['lehrstuhl'], $chair)) {
                $_SESSION['lehrstuhl'] = $request['sess']['lehrstuhl'] = $request['get']['lehrstuhl'];
            }
            $selected_chair = (isset($request['sess']['lehrstuhl']) and $request['sess']['lehrstuhl'] != 0) ? 'AND a.lehrstuhl=' . $request['sess']['lehrstuhl'] : '';

            if (isset($request['get']['pruefer']) and array_key_exists($request['get']['pruefer'], $pruefer)) {
                $_SESSION['pruefer'] = $request['sess']['pruefer'] = $request['get']['pruefer'];
            }
            $selected_pruefer = (isset($request['sess']['pruefer']) and $request['sess']['pruefer'] != 0) ? "AND (a.pruefer_1= '" . $request['sess']['pruefer'] . "' OR a.pruefer_2='" . $request['sess']['pruefer'] . "')" : '';
            if (isset($request['get']['status']) and array_key_exists($request['get']['status'], $this->ab_status)) {
                $_SESSION['status'] = $request['sess']['status'] = $request['get']['status'];
            }

            $selected_status = (isset($request['sess']['status']) and $request['sess']['status'] != -6) ? $status_query[$request['sess']['status']] : '';
        }
        $chair_filtr = $export_type == 'chair_export' ? " AND l.id = '". $userdata['org']."'" : "";
        $thesis_query = "SELECT a.*, l.shortname as lsname, CONCAT(u.lastname,', ',u.firstname) as supervisor, CONCAT(up.lastname,', ',up.firstname) as pruefer_1, s.studiengang, s.type as s_type
                                FROM lehre__abschlussarbeiten a
                                JOIN lehre__abschlussarbeiten_studiengang s ON a.type=s.id and s.active 
                                JOIN lehrstuhl l 
                                    ON a.lehrstuhl=l.id AND l.active $chair_filtr
                                JOIN user u 
                                    ON a.betreuer=u.username
                                JOIN user up 
                                    ON a.pruefer_1=up.username
                                WHERE a.active AND s.studiengang IN (".implode(', ', $userdata['study_responsible']).")
                                 $selected_betreuer $selected_studytype $selected_chair $selected_pruefer $selected_status $selected_type";
        if ($start_export) {
            $export_fields = [];
            if ((string) $request['post']['export_fields'] != "") {
                $export_fields = explode(',', (string) $request['post']['export_fields']);
            } elseif (empty($_POST['export_fields'])) {
                //$_SESSION['error'] = vars('no_fields_selected');
                redirect($this->url_lang.$this->file_url.'?action=1');
            }
            $date_start = valid_date($request['post']['date_start']);
            $date_beurteilung = valid_date($request['post']['end_date']);
            if ((!$date_start and strlen((string) $request['post']['date_start']) > 0) or (!$date_beurteilung and strlen((string) $request['post']['end_date']) > 0)) {
                $_SESSION['error'] = vars('correct_entries');
                redirect($this->url_lang.$this->file_url .'?action=1');
            }
            if ($date_start) {
                $date_start = $date_start->format('Y-m-d');
            }
            if ($date_beurteilung) {
                $date_beurteilung = $date_beurteilung->format('Y-m-d');
            }
            $studies = $request['db']['study_type'] ?? false;
            $exp_title = "";
            if ($studies) {
                $exp_title = $studies . '_';
            }
            if ($date_start) {
                $exp_title .= $date_start;
            }
            if ($date_beurteilung) {
                $exp_title .=  ' until ' . $date_beurteilung;
            }
            /* $spreadsheet = new Spreadsheet();
             $spreadsheet->getProperties()->setCreator($config['title'])
                 ->setLastModifiedBy($config['title'])
                 ->setTitle("Thesis data " . $exp_title)
                 ->setSubject("Thesis data ")
                 ->setDescription("Export von Abschlussarbeiten von  " . $config['title'])
                 ->setKeywords("thesis")
                 ->setCategory("Thesis");
             $spreadsheet->setActiveSheetIndex(0);

             $column = 'A';
             $spreadsheet->getActiveSheet()
                 ->setCellValue('A1', '#');
             $excel_fields_one_dimension = [];
             foreach ($this->excel_fields as $fields) {
                 $excel_fields_one_dimension = array_merge($excel_fields_one_dimension, $fields);
             }
             foreach ($export_fields as $field) { // set headers
                 $spreadsheet->getActiveSheet()->setCellValue(++$column . '1', $excel_fields_one_dimension[$field]);
             }
             $spreadsheet->getActiveSheet()->getStyle('A1:' . $column . '1')->applyFromArray(
                 ['fill' => [
                     'fillType' => Fill::FILL_SOLID,
                     'color' => ['argb' => 'EDEDED'],
                 ],
                     'borders' => [
                         'bottom' => ['borderStyle' => Border::BORDER_MEDIUM]
                     ],
                 ]
             );
             $spreadsheet->getActiveSheet()->getStyle('A1:' . $column . '1')->getFont()->setBold(true);*/

            // $done_rows = 0;
            // $chunk = 10000;
            $filter = $status_query[$request['post']['status']];
            $filter .= $request['post']['study_type'] != 0 ? ' AND s.id = "'.$request['post']['study_type'] .'"' : '';
            $filter .= $request['post']['date_start'] != "" ? ' AND a.date_beginn >="'. $date_start .'" AND a.date_beginn <= "'.$date_today .'"' : '';
            $filter .= $request['post']['end_date'] != "" ? ' AND a.date_beurteilung <="'. $date_beurteilung .'"' : '';
            $excel_data = $this->model->excel_data($chair_filtr, $filter, $selected_betreuer, $selected_studytype, $selected_chair, $selected_pruefer, $selected_status, $selected_type);

            if (!($excel_data instanceof mysqli_result)) {
                $_SESSION['error'] = vars('error');
                redirect($this->url_lang . $this->file_url . '?action=1');
                return;
            }

            $columns = ['id' => 'ID','status_string' => 'Status'];
            $excel_fields_one_dimension = [];
            foreach ($this->excel_fields as $fields) {
                $excel_fields_one_dimension = array_merge($excel_fields_one_dimension, $fields);
            }
            foreach ($export_fields as $field) { // set headers
                //$columns[$field] = $excel_fields_one_dimension[$field];
                if (array_key_exists($field, $excel_fields_one_dimension)) {
                    $columns[$field] = $excel_fields_one_dimension[$field];
                }
            }

            if ($excel_data->num_rows <= 1000) {
                $this->export_excel(filename: $exp_title, export_fields:  $export_fields, data:$excel_data);
            } else {
                export_csv(filename: 'Registered theses '. $exp_title, columns:  $columns, data:$excel_data, mapper: $this->transform_thesis(...));
            }
            /* $excel_data = $this->model->excel_data($chair_filtr, $filter, $chunk, $offset, $selected_betreuer, $selected_studytype, $selected_chair, $selected_pruefer, $selected_status, $selected_type);
            do {
             //   $offset = $done_rows;
                $excel_data = $this->model->excel_data($chair_filtr, $filter, $chunk, $offset, $selected_betreuer, $selected_studytype, $selected_chair, $selected_pruefer, $selected_status, $selected_type);
                while ($thesis = $excel_data->fetch_assoc()) {
                    $row = $this->transform_thesis($thesis);
                    $spreadsheet->getActiveSheet()
                        ->setCellValue('A' . $i, $row['id']);
                    $column = 'A';
                    foreach ($export_fields as $field) {
                        if (isset($row[$field])) {
                            $spreadsheet->getActiveSheet()->setCellValue(
                                ++$column . $i,
                                htmlspecialchars_decode((string)$row[$field])
                            );
                            $spreadsheet->getActiveSheet()->getStyle($column . $i)->getAlignment()->setWrapText(true); // wrap vertically cell with few lines
                            $spreadsheet->getActiveSheet()->getStyle($column . $i)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER); //vertical
                            $spreadsheet->getActiveSheet()->getColumnDimension($column)->setAutoSize(true); //horizontal style
                        }
                    }
                    $i++;
                }
                $done_rows += $excel_data->num_rows;
            } while ($excel_data->num_rows == $chunk);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="theses_registered.xlsx"');
            header('Expires: 0');
            $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
            $writer->save('php://output');
            exit();*/
        }
        $this->addJSconfig();
        require_once($url_ftp . 'templates/top.php');
        if ($export_type == 'chair_export') {
            $this->chairMenu();
        } else {
            $this->schoolOfficeMenu($ab_type, $chair, $betreuer, $pruefer, $thesis_query, $ab_lang);
        }
        require_once($url_ftp. 'templates/bottom.php');
    }
    public function addJSconfig(): void
    {
        global $config, $url;
        $config['js'] = '<link href="' . $url . 'css/select2.min.css" rel="stylesheet" />
							<link href="' . $url . 'css/select2-bootstrap.css" rel="stylesheet" />
							<script src="' . $url . 'js/select2.min.js"></script>
							<script src="'.$url.'js/jquery.tablesorter.min.js"></script>
							<script>
									 function toggler(checkboxes){
                                    let anyChecked = checkboxes.is(":checked")
                                    checkboxes.prop("checked", !anyChecked);
                                    updateHiddenInput();
                                    changeClass($("input[type=checkbox]:checked").length);
                             }
							 $(document).ready(function() {
								    $(".select_searchable").select2();
                                    updateHiddenInput();
                                    $("#toggle-fields").click((e) => {
                                        e.preventDefault();
                                        toggler($("#fields-container input[type=checkbox]"));
                                    })
								});
                                 function updateHiddenInput(){
                                    let selectedValues = $("input[name=\'fields[]\']:checked").map(function(){
                                        const groupname = $(this).data("group");
								        const group = $("#fields-container input[data-group=\'" + groupname + "\']");
                                        $(group.get(0)).prop("checked", true);
                                        return this.value;
                                        }).get();
                                     $("input[name=\'export_fields\']").val([...new Set(selectedValues)].join(","));
                                    changeClass(selectedValues.length)
                                }
                                 function changeClass(anyChecked){
                                   let $span =  $("#check-icon");
                                   if(anyChecked > 0){
                                        $span.removeClass("glyphicon-unchecked").addClass("glyphicon-check");
                                        document.getElementById("transact_submit").disabled = false;
                                   } else{
                                        $span.removeClass("glyphicon-check").addClass("glyphicon-unchecked");
                                        document.getElementById("transact_submit").disabled = true;
                                   }
                                }

                                $("input[name=\'fields[]\'").change(function(){updateHiddenInput();});
							</script>
                            </script>';

    }
    public function chairMenu(): void
    {
        global $url_lang;
        $export_students = $this->view->render_excel_field($this->url_lang, $this->file_url, $this->ab_status, $this->userstudies);
        $this->view->render_excel_columns2($this->excel_fields);
        $export_students->transact(vars('download'), $url_lang . 'Theses', vars('back'));

    }

    /**
     * @param array<int, string> $ab_type
     * @param array<int, string> $chair
     * @param array<int, string> $betreuer
     * @param array<int, string> $pruefer
     * @param array<int, string> $ab_lang
     */
    public function schoolOfficeMenu(
        array $ab_type,
        array $chair,
        array $betreuer,
        array $pruefer,
        string $thesis_query,
        array $ab_lang
    ): void {
        global $request, $config, $userrights;
        if (isset($request['get']['action'])) {
            if ($request['get']['action'] == 1) {
                $_SESSION['status'] = -6; // set to default because session value can be stored previously from document export table when filtering by status
                $export_students = $this->view->render_excel_field($this->url_lang, $this->file_url, $this->ab_status, $this->userstudies);
                $this->view->render_excel_columns2($this->excel_fields);
                $export_students->transact(vars('download'), $this->url_lang . $this->file_url, action_button_id:"transact_submit");
            } elseif ($request['get']['action'] == 2) { //documents view
                $this->view->renderExportAction2($this->ab_status, $this->userstudies, $ab_type, $chair, $betreuer, $pruefer);
                $map_column_index_to_db = [1 => "a.title_temp", 2 => "a.status", 3 => "l.shortname", 4 => "supervisor", 5 => "pruefer_1"];
                $sorting_query = addSQLSortingToTable($map_column_index_to_db, $thesis_query, [0, 6]);
                $table_data = addPaginationToTable(20, $sorting_query, $this->url_lang, $this->file_url, 'action=2');

                $theses = [];
                if ($table_data) {
                    while ($prop_tmp = $table_data->fetch_assoc()) {
                        $thesis = $this->transform_thesis($prop_tmp);
                        $theses[(int)$prop_tmp['id']] = $thesis;
                    }
                }

                $this->view->renderThesisTableRows($theses, $ab_lang, $this->url_lang, $userrights, $this->file_url);
            } else {
                $_SESSION['error'] = vars('lack_rights');
                $config['js'] .= '<script>window.location.href="' . $this->url_lang . $this->file_url . '"</script>';
            }
        }

        //first menu
        if (!isset($request['get']['action'])) {
            $this->view->renderExportButtons($this->url_lang, $this->file_url);
        }

    }

    /**
     * @param array<string, mixed> $prop_tmp
     * @return array<string, mixed>
     */
    public function transform_thesis(array $prop_tmp): array
    {
        global  $ab_type, $select_studies, $gradeList, $ab_lang, $yesno_options_return_topic;
        $is_grade_confirmed = vars($prop_tmp['pruefer_2'] ? ($prop_tmp['grade_confirmed'] == 2 ? 'yes' : 'no') : ($prop_tmp['grade_confirmed'] == 1 ? 'yes' : 'no'));
        return [
            'id' => $prop_tmp['id'],
            'status' => $prop_tmp['status'],
            'status_string' => $this->ab_status[$prop_tmp['status']],
            'student_approved' => $this->yesno_options[$prop_tmp['student_approved']],
            'non_disclosure' => $this->yesno_options[$prop_tmp['sperrvermerk']],
            // --- AoL Annotation --- 1156
            // This line transforms the boolean/integer value of 'questionnaire_filled' from the database
            // into a human-readable "yes" or "no" string for the export file.
            // This is part of the data presentation layer for AoL information.
            'questionnaire_filled' => $this->yesno_options[$prop_tmp['questionnaire_filled']],
            'ft_ranking' => $this->yesno_options[$prop_tmp['ft_ranking']],
            'grad_ceremony' => $this->yesno_options[$prop_tmp['absolventenfeier']],
            'job_data_collection' => $this->yesno_options[$prop_tmp['einstieg_beruf']],
            'lehrstuhl' => $prop_tmp['lsname'],
            'lehrstuhl_id' => $prop_tmp['lehrstuhl'],
            'supervisor' => $prop_tmp['supervisor'],
            'student_mtk' => $prop_tmp['matrikel'],
            'student_firstname' => $prop_tmp['firstname'],
            'student_lastname' => $prop_tmp['lastname'],
            'student_email' => $prop_tmp['student_mail'],
            'study_type_string' => $ab_type[$prop_tmp['s_type']],
            'study_type' => $prop_tmp['s_type'],
            'ab_studiengang_id' => $prop_tmp['type'],
            'study_type_name' => $select_studies[$prop_tmp['type']],
            'studiengang_id' => $prop_tmp['studiengang'],
            'title_en' => $prop_tmp['title_en'] ?: htmlspecialchars_decode((string) $prop_tmp['title_temp']),
            'title_de' => $prop_tmp['title_de'] ?: htmlspecialchars_decode((string) $prop_tmp['title_temp_de']),
            'main_language' => $ab_lang[$prop_tmp['language']],
            'grade' => (isset($prop_tmp['grade']) && (float)$prop_tmp['grade'] !== 0.0) ? $prop_tmp['grade'] : ($gradeList[$prop_tmp['grade_tumonline']] ?? 'N/A'),
            //'grade_presentation' => (isset($prop_tmp['grade_presentation']) && (float)$prop_tmp['grade_presentation'] !== 0.0) ? $prop_tmp['grade_presentation'] : (isset($gradeList[$prop_tmp['grade_presentation_tumonline']]) ?? 'N/A'),
            'grade_presentation' => (
                isset($prop_tmp['grade_presentation']) && (float)$prop_tmp['grade_presentation'] !== 0.0
            )
                ? $prop_tmp['grade_presentation']
                : ($prop_tmp['grade_presentation_tumonline'] !== null && isset($gradeList[$prop_tmp['grade_presentation_tumonline']])
                    ? $gradeList[$prop_tmp['grade_presentation_tumonline']]
                    : 'N/A'),
            'upload_date' => date('Y/m/d', $prop_tmp['last_upload']),
            'thesis_version' => $prop_tmp['thesis_version'],
            'betreuer_2' => !empty($prop_tmp['betreuer_2']) ? getFullNameByUsername($prop_tmp['betreuer_2']) : 'N/A',
            'betreuer' => getFullNameByUsername($prop_tmp['betreuer']),
            'pruefer_1' => getFullNameByUsername($prop_tmp['pruefer_1']),
            'pruefer_2' => !empty($prop_tmp['pruefer_2']) ? getFullNameByUsername($prop_tmp['pruefer_2']) : 'N/A',
            'is_grade_confirmed' => $is_grade_confirmed,
            'date_begin' => $prop_tmp['date_beginn'],
            'end_date' => $prop_tmp['date_end'],
            'date_submission' => $prop_tmp['date_abgabe'] ?? 'N/A',
            'date_vortrag' => $prop_tmp['date_vortrag'] ?? 'N/A',
            'handed_in' => $prop_tmp['handed_in'] == 2 ? vars('yes') : vars('no'),
            'is_return_requested' => $yesno_options_return_topic[$prop_tmp['return_topic_requested']],
            'return_justification' => !empty($prop_tmp['return_justification']) ? htmlspecialchars_decode((string)$prop_tmp['return_justification']) : 'N/A',
            'unterbrechung' => !empty($prop_tmp['unterbrechung']) ? $prop_tmp['unterbrechung'] : 'N/A',
            'vlg_req_weeks' => $prop_tmp['verlaengerung_req'] ?? 'N/A',
            'vlg_req_type' => $prop_tmp['verlaengerung_typ'] == 1 ? vars('illnes') : vars('other'),
            'vlg_req_reason' => $prop_tmp['verlaengerung_begruendung'] == null ? 'N/A' : str_replace(";", "\r", $prop_tmp['verlaengerung_begruendung']),
            'vlg_req_comm' => $prop_tmp['verlaengerung_comment'] ?? 'N/A',
            'vlg_req_final_new_date' => $prop_tmp['verlaengerung_final'] ?? vars('not_yet_approved'),
            'assessment_date' => $prop_tmp['date_beurteilung'] ?? vars('not_yet_done'),
            'auslaendischer_pruefer' => $prop_tmp['auslaendischer_pruefer'] ?? 'N/A',
            'is_company_cooperating' => $this->yesno_options[$prop_tmp['cooperative']],
            'company_name' => !empty($prop_tmp['company_name']) ? $prop_tmp['company_name'] : 'N/A',
            'company_operate' => !empty($prop_tmp['company_operate']) ? $prop_tmp['company_operate'] : 'N/A',
            'company_type' => !empty($prop_tmp['company_type']) ? $prop_tmp['company_type'] : 'N/A',
            'comp_sup_name' => !empty($prop_tmp['comp_sup_name']) ? $prop_tmp['comp_sup_name'] : 'N/A',
            'comp_sup_mail' => !empty($prop_tmp['comp_sup_mail']) ? $prop_tmp['comp_sup_mail'] : 'N/A',
            'archived' => $this->yesno_options[$prop_tmp['archived']],
            'external_uni' => $this->yesno_options[$prop_tmp['external_uni']] ?? 'N/A',
            'ext_uni_name' => !empty($prop_tmp['ext_uni_name']) ? $prop_tmp['ext_uni_name'] : 'N/A',
            'ext_sup_name' => !empty($prop_tmp['ext_sup_name']) ? $prop_tmp['ext_sup_name'] : 'N/A',
            'ext_sup_mail' => !empty($prop_tmp['ext_sup_mail']) ? $prop_tmp['ext_sup_mail'] : 'N/A',
            'uploaded_file' => $prop_tmp['uploaded_file'] ?? null,
            'verlaengerung_attest' => $prop_tmp['verlaengerung_attest'] ?? null,
            'exposeconfirmation' => $prop_tmp['exposeconfirmation'] != null ? $this->yesno_options[$prop_tmp['exposeconfirmation']] : 'N/A',
        ];
    }

    /**
     * @param array<int, string> $export_fields
     * @noreturn
     */
    public function export_excel(string $filename, array $export_fields, mysqli_result $data): void
    {
        global $config;
        $i = 2;
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()->setCreator($config['title'])
            ->setLastModifiedBy($config['title'])
            ->setTitle("Thesis data " . $filename)
            ->setSubject("Thesis data ")
            ->setDescription("Export von Abschlussarbeiten von  " . $config['title'])
            ->setKeywords("thesis")
            ->setCategory("Thesis");
        $spreadsheet->setActiveSheetIndex(0);

        $column = 'A';
        $spreadsheet->getActiveSheet()
            ->setCellValue('A1', '#');
        $excel_fields_one_dimension = [];
        foreach ($this->excel_fields as $fields) {
            $excel_fields_one_dimension = array_merge($excel_fields_one_dimension, $fields);
        }
        foreach ($export_fields as $field) { // set headers
            $spreadsheet->getActiveSheet()->setCellValue(++$column . '1', $excel_fields_one_dimension[$field]);
        }
        $spreadsheet->getActiveSheet()->getStyle('A1:' . $column . '1')->applyFromArray(
            ['fill' => [
                'fillType' => Fill::FILL_SOLID,
                'color' => ['argb' => 'EDEDED'],
            ],
                'borders' => [
                    'bottom' => ['borderStyle' => Border::BORDER_MEDIUM]
                ],
            ]
        );
        $spreadsheet->getActiveSheet()->getStyle('A1:' . $column . '1')->getFont()->setBold(true);
        while ($thesis = $data->fetch_assoc()) {
            $row = $this->transform_thesis($thesis);
            $spreadsheet->getActiveSheet()
                ->setCellValue('A' . $i, $row['id']);
            $column = 'A';
            foreach ($export_fields as $field) {
                if (isset($row[$field])) {
                    $spreadsheet->getActiveSheet()->setCellValue(
                        ++$column . $i,
                        htmlspecialchars_decode((string)$row[$field])
                    );
                    $spreadsheet->getActiveSheet()->getStyle($column . $i)->getAlignment()->setWrapText(true); // wrap vertically cell with few lines
                    $spreadsheet->getActiveSheet()->getStyle($column . $i)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER); //vertical
                    $spreadsheet->getActiveSheet()->getColumnDimension($column)->setAutoSize(true); //horizontal style
                }
            }
            $i++;
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="theses_registered.xlsx"');
        header('Expires: 0');
        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save('php://output');
        exit();
    }
}
