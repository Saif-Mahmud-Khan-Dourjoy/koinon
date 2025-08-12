<?php

global $url_ftp, $url_lang, $db, $request;
const koinon_cms = true;

$access	= 4;
$rights = 12;
$module = 12;
require_once('includes/global.php');

/* Added table for id mapping: modules__questionnaire_answers */
$filename	=	'study_modul_aol_results';
$subdir		=	'study_modul_admin';
$dir		=	'study_modul';
$file_url   =   'Module-Management/AoL_results/';


use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

$level_of_degree = [1 => "B.Sc", 2 => "M.Sc"];

$questionnaire_yesno_arr = [1 => vars('yes'), 0 => vars('no')];

$fields = ['date_start', 'end_date', 'study_type'];
foreach ($fields as $tmp_arr) {
    $request['post'][$tmp_arr] ??= '';
    $repair[$tmp_arr] = false;
}

$study_req = $db->query("SELECT lms.*, s.short, s.name FROM modules__studiengang lms JOIN studiengang s ON lms.studiengang=s.id WHERE lms.active AND s.active AND lms.aol = '1' ORDER BY lms.studiengang ASC");
$study_type[0] = vars('preselect_option');
while ($study_tmp = $study_req->fetch_assoc()) {
    $study[$study_tmp['id']]['short'] = $study_tmp['short'];
    //$study_type[$study_tmp['id']] = $study_tmp['degreelevel'].' '.$study_tmp['short'];
    $study_type[$study_tmp['id']] = $level_of_degree[$study_tmp['degreelevel']].'-'.$study_tmp['short'];
}

if (!isset($request['get']['submit'])) {

    require_once($url_ftp . 'templates/top.php');

    echo vars('module_aol_start_page');

    $add_date = new Form();
    $add_date->initialize($url_lang . $file_url . '?submit', 'submit');
    echo '<h2>'.vars('timeframe_d').'</h2>';
    $add_date->input_date('date_start', $request['post']['date_start'], $repair['date_start']);
    $add_date->input_date('end_date', $request['post']['end_date'], $repair['end_date']);
    $add_date->select('study_type', $study_type, $request['post']['study_type'], $repair['study_type']);
    $add_date->transact(vars('submit'), $url_lang . $file_url);

    require_once($url_ftp . 'templates/bottom.php');
}

if (isset($request['get']['submit'])) {
    $error = 0;
    $error_append = '';
    if (empty($request['post']['date_start'])) {
        $error++;
        $error_append = vars('unfilled_form');
        $repair['date_start'] = true;
    }
    if (empty($request['post']['end_date'])) {
        $error++;
        $error_append = 'Input an End Date';
        $repair['end_date'] = true;
    }
    if (empty($request['post']['study_type']) || $request['post']['study_type'] == 0) {
        $error++;
        $error_append = 'Input a Study Type';
        $repair['study_type'] = true;
    }
    if ($error > 0) {
        $request['sess']['error'] = vars('enter_valid_data');
        redirect($url_lang.$file_url);
    } else {

        $date_start = valid_date($request['post']['date_start']);
        $date_end = valid_date($request['post']['end_date']);
        $date_start_db = $date_start->format('Y-m-d');
        $date_end_db = $date_end->format('Y-m-d');


        $objective_ids = $db->query("SELECT aol_questions FROM modules__studiengang WHERE id =".$request['post']['study_type'])->fetch_assoc();
        $objectives_req = $db->query("SELECT q.id, q.question FROM modules__questionnaire_questions q WHERE q.active = 1 AND q.id IN (".$objective_ids['aol_questions'].")");
        $stu_objective = [];
        while ($stu_objective_tmp = $objectives_req->fetch_assoc()) {
            $stu_objective[$stu_objective_tmp['id']] = $stu_objective_tmp['question'];
        }



        $lmm_ids = '';
        $lmm_ids_query = "SELECT lmm.id
                                        FROM
                                        modules__studiengang lms
                                        JOIN modules__studiengang_entries lmse ON lms.id = lmse.lms
                                        JOIN modules__module lmm ON lmse.id = lmm.studiengang_entry
                                        WHERE lms.id =".$request['db']['study_type']." AND lmm.active = 1 AND lmm.status = 4 AND lms.aol = 1 AND lmm.date_abgabe > '".$date_start_db."' AND lmm.date_abgabe< '".$date_end_db."'";

        $lmm_ids_query = $db->query($lmm_ids_query);

        while ($row = $lmm_ids_query->fetch_assoc()) {
            $lmm_ids .= ','.$row['id'];
        }
        $lmm_ids = ltrim($lmm_ids, ',');

        $lmm_ids_array = explode(',', $lmm_ids);
        if (count($lmm_ids_array) > 1) {
            $answers_req = $db->query("SELECT an.question_id, AVG(an.answer) as option_average, AVG(an.yesno) as yesno_average FROM `modules__questionnaire_answers` an WHERE an.module_id IN (" . $lmm_ids . ") GROUP BY an.question_id");
        } elseif (count($lmm_ids_array) == 1) {
            $answers_req = $db->query("SELECT an.question_id, AVG(an.answer) as option_average, AVG(an.yesno) as yesno_average FROM `modules__questionnaire_answers` an WHERE an.module_id = '" . $lmm_ids . "' GROUP BY an.question_id");
        }
        while ($answ_tmp = $answers_req->fetch_assoc()) {
            $answers[$answ_tmp['question_id']]['option_average'] = $answ_tmp['option_average'];
            $answers[$answ_tmp['question_id']]['yesno_average'] = $answ_tmp['yesno_average'];
        }
        if ($answers_req->num_rows == 0) {
            $_SESSION['error'] = vars('data_404');
            redirect($url_lang.$file_url);
        }

        if (isset($request['db']['export'])) {

            $exp_answers_req = $db->query("SELECT an.module_id, mm.date_abgabe, an.question_id, an.answer, an.yesno FROM `modules__questionnaire_answers` an JOIN `modules__module` mm ON an.module_id = mm.id where an.module_id IN (".$lmm_ids.")");

            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();

            $headers = ['Module ID', 'Date', 'Question', 'Answer', 'Yes/No'];
            $columns = ['A', 'B', 'C', 'D', 'E'];

            foreach ($headers as $index => $header) {
                $cellRef = $columns[$index] . '1';
                $sheet->setCellValue($cellRef, $header);
            }

            $row = 2; // Start from the second row because the first row is for headers

            $all_questions_q = $db->query("SELECT id, question FROM modules__questionnaire_questions WHERE active = '1'");
            $all_questions = [];
            while ($ques = $all_questions_q->fetch_assoc()) {
                $all_questions[$ques['id']] = $ques['question'];
            }

            while ($data = $exp_answers_req->fetch_assoc()) {
                $sheet->setCellValue('A'.$row, $data['module_id']);
                $sheet->setCellValue('B'.$row, format_date($data['date_abgabe']));
                $sheet->setCellValue('C'.$row, $all_questions[$data['question_id']]);
                $sheet->setCellValue('D'.$row, $data['answer']);
                $sheet->setCellValue('E'.$row, $data['yesno']);
                $row++;
            }

            $spreadsheet->setActiveSheetIndex(0);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="questionnaire_aol_modulmanagement_'.$study_type[$request['post']['study_type']].'.xlsx"');
            header('Cache-Control: max-age=0');
            $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
            $writer->save('php://output');
            exit;

        }

        if (!isset($request['get']['export'])) {
            require_once($url_ftp . 'templates/top.php');
            //echo content(146);

            echo vars('module_aol_start_page');

            echo '<h2>'.vars('corresp_objectives').'</h2>';
            echo '<table class="table table-striped">';

            // table header
            echo '<thead><tr><th>'.vars('objective').'</th><th>'.vars('options').' '.vars('average').'</th><th>'.vars('yes').' '.vars('no').' '.vars('average').'</th></tr></thead>';
            // table data
            foreach ($stu_objective as $key => $objective) {
                echo '<tr><td>' . $objective . '</td>';
                if (isset($answers[$key])) {
                    echo '<td>' . $answers[$key]['option_average'] . '</td>';
                } else {
                    echo '<td>-</td>';
                }
                if (isset($answers[$key])) {
                    echo '<td>' . $answers[$key]['yesno_average'] . '</td>';
                } else {
                    echo '<td>-</td>';
                }
                echo '</tr>';
            }
            echo '</table>';

            $export_form = new Form();
            $export_form->initialize($url_lang . $file_url . '?submit', 'export');
            $export_form->input_hidden('date_start', $request['db']['date_start']);
            $export_form->input_hidden('end_date', $request['db']['end_date']);
            $export_form->input_hidden('study_type', $request['db']['study_type']);
            $export_form->transact('Export');

            require_once($url_ftp . 'templates/bottom.php');
        }
    }
}
