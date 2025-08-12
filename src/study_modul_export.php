<?php

global $request, $url, $userdata, $db, $url_lang, $date_today, $url_ftp, $config, $time, $ip, $userrights, $userright_cat;
const koinon_cms = true;

$access	= 2;
$rights = 12;
$module = 12;
require_once('includes/global.php');

$filename	=	'study_modul_export';
$dir		=	'study_modul';
$subdir		=	'study_modul_admin';
$file_url   =   'Module-Management/export';

require_once 'study_modul/models/ModuleExportModel.php';
require_once 'study_modul/controllers/ModuleExportController.php';
require_once 'study_modul/views/ModuleExportView.php';

$controller = new ModuleExportController($db, $url_lang);
$controller->handleRequest($request, $userdata);

//
//global $url, $userdata, $db, $url_lang, $date_today, $url_ftp, $config, $time, $ip, $userrights, $userright_cat;
//const koinon_cms = true;
//
//$access	= 4;
//$rights = 12;
//require_once('includes/global.php');
//
//$filename	=	'study_modul_export';
//$dir		=	'study_modul'; // Menu: Module Management -> Administration
//$subdir		=	'study_modul_admin';
//$file_url   =   'Module-Management/study_modul_admin/export';
//
//
//use PhpOffice\PhpSpreadsheet\Spreadsheet;
//use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
//use PhpOffice\PhpSpreadsheet\IOFactory;
//use PhpOffice\PhpSpreadsheet\Style\Border;
//use PhpOffice\PhpSpreadsheet\Style\Fill;
//
//// Initialization
//$status_options = [-2 => vars('not_submitted_yet'), 1 => vars('notified_waiting_verification'), -1 => vars('verified_prerequisite_not_met'), 3 => vars('verified_requirements_checked'), 4 => vars('imported_tumonline')];
//$sdg_no_yes_options = [vars('No'),vars('Yes')];
//$semester_duration = [1 => '1 Semester', 2 => '2 Semesters', 3 => '3 Semesters'];
//$course_fields = [0 => 'lv_number', 1 => 'course_name', 2 => 'sws', 3 => 'cycle', 4 => 'type'];
//$semester_type = ['w' => 'Wintersemester', 's' => 'Summersemester', 'ws' => 'Wintersemester/Summersemester', 'irr' => 'Irregular'];
//$retake_type = [0 => vars('next_semester'), 1 => vars('end_of_semester')];
//$credits_options = [0 => '3', 1 => '6', 2 => '9', 3 => '12'];
//$language_options = [0 => vars('english'), 1 => vars('german')];
//$level_of_degree = [1 => "B.Sc", 2 => "M.Sc"];
//$cycle = [0 => 'WiSe', 1 => 'SoSe', 2 => 'WiSe/SoSe', 3 => vars('irregular')];
//$type = [0 => vars('vorlesung').'(VO)', 1 => vars('Exercise').'(UE)', 2 => 'Seminar (SE)', 3 => 'Proseminar (PS)', 4 => vars('hauptseminar').'(HS)', 5 => vars('practical').'(PR)', 6 => vars('tutorial').'(TT)', 7 => vars('excursion').'(EX)', 8 => vars('research_practical').'(FO)', 9 => vars('colloquium').'(KO)', 10 => vars('lecture_exercise').'(VI)'];
//$examination_form = [] ;
//$sustainability_type = [0 => vars('No SDG'), 1 => vars('With SDG')];
//$studiengang_list = [];    //Will be filled in the forms where data is called from the database
//$specialization_list = [];  //Will be filled in the forms where data is called from the database
//$fields_1 = ['modulnr', 'bezeichnung_en'];
//$fields_4_workload = ['total_hours', 'contact_hours', 'self_study_hours'];
//$fields_4_course_instructor = ['tel', 'email'];
//$fields_5_application_procedure = ['target_audience', 'prerequisites', 'application_process'];
//$fields_5_course_content = ['course_info', 'teaching_learning_methods'];
//$fields_5_intended_learning = ['knowledge_skills', 'preliminary_schedule', 'media', 'reading_material'];
//$status_options = [-2 => vars('not_submitted_yet'), 1 => vars('notified_waiting_verification'), -1 => vars('verified_prerequisite_not_met'), 3 => vars('verified_requirements_checked'), 4 => vars('imported_tumonline')];
//$questionnaire_options_arr = [vars('questionnaire_option0'), vars('questionnaire_option1'), vars('questionnaire_option2'), vars('questionnaire_option3'), vars('questionnaire_option4')];
//$questionnaire_yesno_arr = [1 => vars('yes'), 0 => vars('no')];
//$no_yes_options = [0 => vars('no'), 1 => vars('yes')];
//$questionnaire_descriptions_arr = [vars('questionnaire_option_description'), vars('questionnaire_yesno_description')];
//$module_type = [1 => vars('internal_module'), 2 => vars('export_module_other_schools'), 3 => vars('open_to_all_schools')];
//$sdg_percent_options = [1 => '0-20%', 2 => '21-40%', 3 => '41-60%', 4 => '61-80%', 5 => '81-100%'];
//// Get rounds
//$round_query = "SELECT * FROM modules__application_round WHERE active ORDER BY timelimit";
//$round_req  = $db->query($round_query);
//$round_forms = [0 => vars('preselect_option')];
//while ($round_tmp  = $round_req->fetch_assoc()) {
//    $round[$round_tmp['id']]  = $round_tmp['name'];
//    //$round_short[$round_tmp['id']]  = $round_tmp['sorted_name'];
//    $round_forms[$round_tmp['id']] = $round_tmp['sorted_name'];
//}
//// GET CHAIRS
//$chair_query = "SELECT * FROM lehrstuhl WHERE active";
//$chair_req = $db->query($chair_query);
//$chair_forms = [0 => vars('preselect_option')];
//while ($chair_tmp = $chair_req->fetch_assoc()) {
//    $chair_forms[$chair_tmp['id']] = $chair_tmp['shortname'].' | '.$chair_tmp['name'];
//}
//// CHECKBOX FIELDS:
//$fields = ['module_name_en' => vars('module_name_en'), 'module_name_de' => vars('module_name_de'), 'status' => vars('status'), 'prop_round' => vars('prop_round'),'studiengang_details' => vars('studiengang_details'),  'date_abgabe' => vars('date_abgabe'), 'in_charge' => vars('in_charge'), 'dauer' => vars('dauer'), 'sprache' => vars('sprache'), 'credits' => vars('credits'), 'gesamtstunden' => vars('total_hours'), 'praesenzstunden' => vars('contact_hours'), 'eigenstudiumsstunden' => vars('self_study_hours'), 'exam_details' => vars('exam_details'), 'tel' => vars('tel'), 'email' => vars('email'), 'zielgruppe' => vars('target_audience'), 'voraussetzung' => vars('prerequisites'), 'bewerbungsprozess' => vars('application_process'), 'inhalt' => vars('course_info'), 'lehr_lern_methode' => vars('teaching_learning_methods'), 'wissenskompetenz' => vars('knowledge_skills'), 'zeitplan' => vars('preliminary_schedule'), 'medien' => vars('media'), 'literatur' => vars('reading_material'), 'nachhaltigkeit' => vars('sustainability')];
//
//if (isset($request['post']['export'])) {
//    $error = 0;
//    $error_msg = '';
//    if (!isset($request['post']['round_select']) or !isset($round[$request['post']['round_select']])) {
//        $error++;
//        $error_msg = vars('fill_correctly');
//    }
//    if (!isset($request['post']['export_columns']) or $request['post']['export_columns'] == '' or empty($request['post']['export_columns'])) {
//        $error++;
//        $error_msg = vars('fill_correctly');
//    }
//    if (!isset($request['post']['lehrstuhl']) or $request['post']['lehrstuhl'] == 0) {
//        $error++;
//        $error_msg = vars('fill_correctly');
//    }
//    if ($error > 0) {
//        $_SESSION['error'] = $error_msg;
//        redirect($url_lang.$file_url);
//    } else {
//
//        $export_columns = $request['post']['export_columns'];
//
//        $query = "SELECT * FROM modules__module WHERE prop_round = '".$request['post']['round_select']."'"." AND lehrstuhl_id='" . $request['post']['lehrstuhl'] . "'";
//        $module_req = $db->query($query);
//
//        // Check if the query was successful
//        if ($module_req->num_rows > 0) {
//            $module = [];
//            // START: Fetch each row and store in an array
//            while ($prop_tmp = $module_req->fetch_assoc()) {
//                $module[$prop_tmp['id']] = [
//                    'id' => $prop_tmp['id'],
//                    'status' => isset($prop_tmp['status']) && isset($status_options[$prop_tmp['status']])
//                        ? $status_options[$prop_tmp['status']]
//                        : 'Unknown', // Default value for status
//                    'active' => $prop_tmp['active'],
//                    'prop_round' => isset($prop_tmp['prop_round']) && isset($round_forms[$prop_tmp['prop_round']])
//                        ? $round_forms[$prop_tmp['prop_round']]
//                        : 'N/A', // Default value for prop_round
//                    'module_nr' => $prop_tmp['module_nr'],
//                    'module_name_en' => $prop_tmp['module_name_en'],
//                    'module_name_de' => $prop_tmp['module_name_de'],
//                    'questionnaire_filled' => isset($prop_tmp['questionnaire_filled']) && isset($no_yes_options[$prop_tmp['questionnaire_filled']])
//                        ? $no_yes_options[$prop_tmp['questionnaire_filled']]
//                        : 'No',
//                    'date_abgabe' => $prop_tmp['date_abgabe'],
//                    'type' => $prop_tmp['type'],
//                    'neu_alte' => $prop_tmp['neu_alte'],
//                    'studiengang_entry' => $prop_tmp['studiengang_entry'],
//                    'specialization' => $prop_tmp['specialization'],
//                    'user_id' => $prop_tmp['user_id'],
//                    'lehrstuhl_id' => $prop_tmp['lehrstuhl_id'],
//                    'department_id' => $prop_tmp['department_id'],
//                    'in_charge' => $prop_tmp['in_charge'],
//                    'pruefung_id' => $prop_tmp['pruefung_id'],
//                    'course_id' => $prop_tmp['course_id'],
//                    'modulnr' => $prop_tmp['modulnr'],
//                    'bezeichnung_de' => $prop_tmp['bezeichnung_de'],
//                    'bezeichnung_en' => $prop_tmp['bezeichnung_en'],
//                    'niveau' => $prop_tmp['niveau'],
//                    'dauer' => isset($prop_tmp['dauer']) && isset($semester_duration[$prop_tmp['dauer']])
//                        ? $semester_duration[$prop_tmp['dauer']]
//                        : 'Unknown', // Default for dauer
//                    'haeufigkeit' => $prop_tmp['haeufigkeit'],
//                    'sprache' => isset($prop_tmp['sprache']) && isset($language_options[$prop_tmp['sprache']])
//                        ? $language_options[$prop_tmp['sprache']]
//                        : 'Undefined', // Default for sprache
//                    'credits' => isset($prop_tmp['credits']) && isset($credits_options[$prop_tmp['credits']])
//                        ? $credits_options[$prop_tmp['credits']]
//                        : 0,
//                    'sws' => $prop_tmp['sws'],
//                    'cycle' => $prop_tmp['cycle'],
//                    'questionnaire_set' => $prop_tmp['questionnaire_set'],
//                    'gesamtstunden' => $prop_tmp['gesamtstunden'],
//                    'praesenzstunden' => $prop_tmp['praesenzstunden'],
//                    'eigenstudiumsstunden' => $prop_tmp['eigenstudiumsstunden'],
//                    'room' => $prop_tmp['room'],
//                    'tel' => $prop_tmp['tel'],
//                    'email' => $prop_tmp['email'],
//                    'zielgruppe' => $prop_tmp['zielgruppe'],
//                    'voraussetzung' => $prop_tmp['voraussetzung'],
//                    'bewerbungsprozess' => $prop_tmp['bewerbungsprozess'],
//                    'inhalt' => $prop_tmp['inhalt'],
//                    'lehr_lern_methode' => $prop_tmp['lehr_lern_methode'],
//                    'wissenskompetenz' => $prop_tmp['wissenskompetenz'],
//                    'zeitplan' => $prop_tmp['zeitplan'],
//                    'medien' => $prop_tmp['medien'],
//                    'literatur' => $prop_tmp['literatur'],
//                    'nachhaltigkeit' => isset($prop_tmp['nachhaltigkeit']) && isset($no_yes_options[$prop_tmp['nachhaltigkeit']])
//                        ? $no_yes_options[$prop_tmp['nachhaltigkeit']]
//                        : 'No',
//                    'sdg_percent' => $prop_tmp['sdg_percent'],
//                    'sdg_entries' => $prop_tmp['sdg_entries'],
//                    'page' => $prop_tmp['page'],
//                    'course_count' => $prop_tmp['course_count'],
//                ];
//                //
//                // START: GET Exam INFO
//                //
//                if (in_array('exam_details', $export_columns)) {
//                    $pruefung_id = $module[$prop_tmp['id']]['pruefung_id'];
//                    if (strlen((string) $pruefung_id) > 0) {
//                        $pruefung_id_a = explode(',', (string) $pruefung_id);
//                        $exam_count = 1;
//                        foreach ($pruefung_id_a as $exam_id) {
//                            $exam_string = '';
//                            $examquery = "SELECT * FROM `modules__pruefung` WHERE id = '" . $exam_id . "'";
//                            $examrequest = $db->query($examquery)->fetch_assoc();
//
//                            if ($exam_id != '') {
//                                $get_exam_type = $db->query("SELECT * FROM modules__exam_type WHERE `id` = " . $examrequest['exam_type'])->fetch_assoc();
//                            }
//
//                            #$exam_string .= $exam_count.')';
//                            $exam_string .= vars($get_exam_type['name']);
//
//                            $exam_properties_varchar = $examrequest['property_ids'];
//                            if ($exam_properties_varchar == '' || $exam_properties_varchar == 0) {
//
//                            } else {
//                                $exam_properties_id_list = explode(',', (string) $exam_properties_varchar);
//                                $exam_property_string = '';
//                                foreach ($exam_properties_id_list as $exam_property_id) {
//                                    $exam_property = $db->query("SELECT * FROM `modules__exam_properties` WHERE `id` = " . $exam_property_id)->fetch_assoc();
//                                    if ($exam_property['type'] == 1) {
//                                        $exam_property_string .= vars($exam_property['name']) . ', ';
//                                    } elseif ($exam_property['type'] == 2) {
//                                        $exam_property_string .= vars($exam_property['name']) . ': ' . $examrequest['duration'] . ' Min';
//                                    }
//                                }
//                                $exam_string .= ': '.rtrim($exam_property_string, ' ,');
//                                $exam_string .= '.   ';
//                                $module[$prop_tmp['id']]['exam_details'.$exam_count] = $exam_string;
//                                $export_columns[] = 'exam_details'.$exam_count;
//                                $exam_count++;
//                            }
//                        }
//                    }
//                }
//
//                //
//                // END: GET Exam INFO
//                //
//                /*
//                 * START: GET STUDIENGANG INFO:
//                 */
//                if (in_array('studiengang_details', $export_columns)) {
//                    $studiengang_entry = $module[$prop_tmp['id']]['studiengang_entry'];
//                    $entry_ids = explode(',', (string) $studiengang_entry);
//                    $studiengang_count = 1;
//                    foreach ($entry_ids as $entry_id) {
//                        $query = "
//                                SELECT
//                                    ms.degreelevel,
//                                    s.name
//                                FROM
//                                    modules__studiengang_entries mse
//                                JOIN
//                                    modules__studiengang ms ON mse.lms = ms.id
//                                JOIN
//                                    studiengang s ON ms.studiengang = s.id
//                                WHERE
//                                    mse.id = ?
//                            ";
//
//                        $stmt = $db->prepare($query);
//                        $stmt->bind_param("i", $entry_id);
//                        $stmt->execute();
//                        $result = $stmt->get_result();
//
//                        if ($row = $result->fetch_assoc()) {
//                            $export_columns[] = 'studiengang_details'.$studiengang_count;
//                            $module[$prop_tmp['id']]['studiengang_details'.$studiengang_count] = $level_of_degree[$row['degreelevel']] . ' ' . $row['name'];
//                        }
//                        $stmt->close();
//                        $studiengang_count++;
//                    }
//                }
//                /*
//                 * END: GET STUDIENGANG INFO:
//                 */
//            } // START: Fetch each row and store in an array
//
//            /*
//             * START: Spreadsheet creation.
//             */
//            $spreadsheet = new Spreadsheet();
//            $sheet = $spreadsheet->getActiveSheet();
//            $spreadsheet->getProperties()->setCreator($config['title'])
//                ->setLastModifiedBy($config['title'])
//                ->setTitle("Module Data")
//                ->setSubject("Module Data")
//                ->setDescription("Export von Module von  " . $config['title'])
//                ->setKeywords("module")
//                ->setCategory("Module");
//            $spreadsheet->setActiveSheetIndex(0);
//
//            $column = 'A';
//            $spreadsheet->getActiveSheet()
//                ->setCellValue('A1', '#');
//            foreach ($export_columns as $field) { // set headers
//                if ($field != 'exam_details' and $field != 'studiengang_details') {
//                    if (isset($fields[$field])) {
//                        $spreadsheet->getActiveSheet()->setCellValue(++$column . '1', $fields[$field]);
//                    } else {
//                        $spreadsheet->getActiveSheet()->setCellValue(++$column . '1', vars($field));
//                    }
//                }
//            }
//            $spreadsheet->getActiveSheet()->getStyle('A1:' . $column . '1')->applyFromArray(
//                ['fill' => [
//                    'fillType' => Fill::FILL_SOLID,
//                    'color' => ['argb' => 'EDEDED'],
//                ],
//                    'borders' => [
//                        'bottom' => ['borderStyle' => Border::BORDER_MEDIUM]
//                    ],
//                ]
//            );
//            $spreadsheet->getActiveSheet()->getStyle('A1:' . $column . '1')->getFont()->setBold(true);
//            $i = 2;
//            $excel_data = $module;
//            foreach ($excel_data as $key => $data) {
//
//                $spreadsheet->getActiveSheet()
//                    ->setCellValue('A' . $i, $key);
//                $column = 'A';
//                foreach ($export_columns as $field) {
//                    if ($field != 'exam_details' and $field != 'studiengang_details') {
//                        if (isset($data[$field])) {
//                            $spreadsheet->getActiveSheet()->setCellValue(
//                                ++$column . $i,
//                                htmlspecialchars_decode((string) $data[$field])
//                            );
//                        } else {
//                            $spreadsheet->getActiveSheet()->setCellValue(
//                                ++$column . $i,
//                                ''
//                            );
//                        }
//                    }
//                }
//                $i++;
//
//            }
//            foreach ($spreadsheet->getWorksheetIterator() as $worksheet) {
//                $spreadsheet->setActiveSheetIndex($spreadsheet->getIndex($worksheet));
//                $sheet = $spreadsheet->getActiveSheet();
//                $cellIterator = $sheet->getRowIterator()->current()->getCellIterator();
//                $cellIterator->setIterateOnlyExistingCells(true);
//                foreach ($cellIterator as $cell) {
//                    $sheet->getColumnDimension($cell->getColumn())->setAutoSize(true);
//                }
//            }
//            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
//            header('Content-Disposition: attachment;filename="modules_registered.xlsx"');
//            header('Cache-Control: max-age=0');
//            $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
//            $writer->save('php://output');
//            exit();
//        } else {
//            unset($request['post']['export']);
//            $_SESSION['error'] = vars('data_404');
//        }
//
//    }
//
//}
//
//if (!isset($request['post']['export'])) {
//    require_once($url_ftp.'templates/top.php');
//
//    echo '<h1>'.vars('module').'</h1>';
//    echo '<h3>'.vars('export').'</h3>';
//
//    echo '
//    <style>
//    .checkbox-container {
//        display: grid;
//        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
//        gap: 10px;
//        max-width: 100%;
//    }
//    .checkbox-item {
//        display: flex;
//        align-items: center;
//    }
//    .checkbox-item input[type="checkbox"] {
//        margin-right: 5px;
//    }
//    </style>
//    ';
//
//    $module_ls_export = new Form();
//    $module_ls_export->initialize('', 'export');
//    $module_ls_export->select('round_select', $round_forms);
//    $module_ls_export->select('lehrstuhl', $chair_forms);
//    echo '<h3>' . vars('pls_select').' '.vars('columns'). '</h3>';
//    echo '<button class="btn btn-primary my-3 w-auto" type="default" id="toggleAll">
//                        <span id="check-icon" class="glyphicon glyphicon-unchecked" aria-hidden="true"></span> Toggle
//              </button>';
//
//    echo '<div class="checkbox-container">';
//
//    foreach ($fields as $key => $value) {
//        echo '<div class="checkbox-item">';
//        echo '<input type="checkbox" name="export_columns[]" value="' . htmlspecialchars($key) . '" id="' . htmlspecialchars($key) . '">';
//        echo '<label for="' . htmlspecialchars($key) . '">' . htmlspecialchars((string) $value) . '</label>';
//        echo '</div>';
//    }
//
//    echo '</div>';
//    echo '<p></p>';
//    //$module_ls_export->transact('Export');
//    $module_ls_export->transact(
//        vars(''),                  // Action
//        $url_lang . $file_url,           // Abort URL
//        null,                            // Abort pre-language key
//        null,                            // Button alt text
//        null,                            // Button alt vars
//        null,                            // Custom button URL
//        null,                            // Custom button vars
//        null,       // Custom transact button class
//        "glyphicon glyphicon-save-file"       // Custom transact button glyphicon (right-pointing triangle)
//    );
//
//
//
//    echo '
//    <script>
//    document.addEventListener("DOMContentLoaded", function() {
//        var toggleButton = document.getElementById("toggleAll");
//        toggleButton.addEventListener("click", function(event) {
//            // Prevent the default action (form submission)
//            event.preventDefault();
//
//            var checkboxes = document.getElementsByName("export_columns[]");
//            var allChecked = checkboxes.length > 0 && checkboxes[0].checked;
//            for (var i = 0; i < checkboxes.length; i++) {
//                checkboxes[i].checked = !allChecked;
//            }
//        });
//    });
//    </script>
//    ';
//
//    require_once($url_ftp.'templates/bottom.php');
//}
////
