<?php

namespace koinon\lehrevalution\controllers;

use koinon\lehrevalution\models\LehrevalutionMgmtModel;
use koinon\lehrevalution\views\LehrevalutionMgmtView;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use mysqli_result;

require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../../cron/cron-utils.php';

class LehrevalutionMgmtController
{
    public string $url_lang;
    public string $file_url;
    /** @var array<string, string> */
    public array $sem_array;
    /** @var array<int|string, float|int|string|null> */
    public array $dep_array;
    /** @var array<int|string, array<string, mixed>> */
    public array $department;
    /** @var array<int|string, array<int|string, mixed>[]> */
    public array $chair_array;
    public bool $start_export;
    public bool $start_export_participants;
    public bool $start_import_check;
    public bool $start_import;
    /** @var array<int|string, array<string, mixed>> */
    public array $round;
    /** @var array<int|string, array<string, float|int|string|null>> */
    public array $allRound;
    /** @var array<int|string, float|int|string|null> */
    public array $round_sel = [];
    /** @var array<int|string, float|int|string|null> */
    public array $round_sel_all = [];
    /** @var array<int|string, mixed> */
    public array $round_sel_id;
    /** @var array<string, int|string> */
    public array $lehrstuhl;
    /** @var array<int, array<string, mixed>> */
    public array $courselist;

    /**@param array<string, mixed> $request */
    /** @param array<string, array<string, mixed>> $userdata */
    public function __construct(private readonly LehrevalutionMgmtModel $model, private readonly LehrevalutionMgmtView $view, private readonly array $userdata)
    {
        global $url_lang, $file_url;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->loadData();
    }

    public function loadData(): void
    {
        global $request;
        $this->sem_array = ['s' => 'Sommersemester', 'w' => 'Wintersemester'];
        $dep_req = $this->model->getActiveDepartments();
        $this->dep_array = ["all" => vars('All')];
        if ($dep_req instanceof \mysqli_result) {
            while ($dep_tmp = $dep_req->fetch_assoc()) {
                $this->dep_array[$dep_tmp['id']] = $dep_tmp['title'];
                $this->department[$dep_tmp['tumonline']]['title'] = $dep_tmp['title'];
                $this->department[$dep_tmp['tumonline']]['id'] = $dep_tmp['id'];
            }
        }
        $chair_req = $this->model->getActiveChairs();
        $this->chair_array = [];
        if ($chair_req instanceof \mysqli_result) {
            while ($chair_tmp = $chair_req->fetch_assoc()) {


                $department = $chair_tmp['department'];
                if (!isset($this->chair_array[$department])) {
                    $this->chair_array[$department] = [];
                }
                $chair_tmp['name'] = htmlspecialchars_decode((string)$chair_tmp['name']);
                $this->chair_array[$department][] = $chair_tmp;
            }
        }


        $this->start_export = (isset($request['post']['init_export']) and ($request['post']['init_export'] == true));
        $this->start_import = (isset($request['post']['import']) and ($request['post']['import'] == true));
        $this->start_import_check = (isset($request['post']['import_check']) and $request['post']['import_check'] == true);
        $this->start_export_participants = (isset($request['post']['init_export_participants']) && ($request['post']['init_export_participants'] == true));

        $round_req = $this->model->getActiveEvaluationRounds();
        if ($round_req && $round_req->num_rows > 0) {
            while ($round_tmp = $round_req->fetch_assoc()) {
                $this->round[$round_tmp['id']]['name'] = $round_tmp['name'];
                $this->round[$round_tmp['id']]['short'] = $round_tmp['sorted_name'];
                $this->round[$round_tmp['id']]['eval_start'] = $round_tmp['timeframe_start'];
                $this->round[$round_tmp['id']]['semesterid'] = $round_tmp['semesterid'];
                $this->round_sel[0] = vars('choose_sem');
                $this->round_sel[$round_tmp['id']] = $round_tmp['name'];
                $this->round_sel_id[$round_tmp['id']] = $round_tmp['semesterid'];
            }
        } else {

            $this->round_sel[0] = vars('choose_sem');
            $this->round[0] = vars('choose_sem');

        }
        $round_req = $this->model->getActiveEvaluationRounds(all: true);

        if ($round_req instanceof \mysqli_result) {
            while ($round_tmp = $round_req->fetch_assoc()) {
                $this->allRound[$round_tmp['id']]['sorted_name'] = $round_tmp['sorted_name'];
                $this->allRound[$round_tmp['id']]['name'] = $round_tmp['name'];

                $this->round_sel_all[$round_tmp['id']] = $round_tmp['name'];
            }
        }
        $result = $this->model->getActiveChairs();
        if ($result instanceof \mysqli_result) {
            while ($record = $result->fetch_array()) {
                $this->lehrstuhl[$record['lrz']] = $record['id'];
            }
        }

    }
    /**
     * @param array<string, mixed> $request
     * @param array<string, mixed> $config
 */
    public function handleRequest(array $request, array $config): void
    {
        if ($this->start_import) {
            $this->importData();
        } elseif ($this->start_import_check) {
            $this->importData();
        } elseif ($this->start_export) {
            $this->exportData($request, $config);
        } elseif ($this->start_export_participants) {
            $this->exportFixplatzParticipants($request);
        } else {
            $this->overview();
        }

    }

    public function importData(): void
    {
        global $request;
        if (!isset($this->round[$request['db']['round']]['name'])) {
            $this->start_export = false;
            $_SESSION['error'] = vars('enter_valid_data');
            redirect($this->url_lang . $this->file_url);
        }

        $step = $request['db']['import_step'] ?? 1;
        if (!$this->start_import_check && (!isset($request['db']['semester_type']) and !isset($request['db']['percentage_import']) and ($request['db']['percentage_import'] < 1 or $request['db']['percentage_import'] > 100))) {
            $_SESSION['error'] = vars('enter_valid_data');
            redirect($this->url_lang . $this->file_url);
        }
        $orgNummers = $this->model->getTumonlineOrgIds($request['db']['department']);
        if ($this->start_import_check) {
            $orgNummers = $this->model->getTumonlineOrgIds('all');
        }


        if (empty($orgNummers)) {
            $_SESSION['error'] = vars('error_no_chair_found') . $this->dep_array[$request['db']['department']];
            redirect($this->url_lang . $this->file_url);
        }
        $tumonline_orgids = array_column($orgNummers, 'tumonline_orgid');
        $orgNummersFinal = implode(',', $tumonline_orgids);

        if (isset($request['db']['chair']) == 'all' && $request['db']['chair'] !== 'all') {
            if ($request['db']['chair'] == 'null') {
                $_SESSION['error'] = vars('orgid_not_found');
                redirect($this->url_lang . $this->file_url);
            } else {
                $orgNummersFinal = $request['db']['chair'];
            }
        }


        if ($this->start_import_check) {
            $allData = $this->model->getCourseDataTeachingAssignment($this->round[$request['post']['round']]['semesterid'], $request['post']['round']);
        } else {
            $allData = $this->model->getCourseData($this->round[$request['post']['round']]['semesterid'], $orgNummersFinal, $request['post']['round']);
        }
        $k = count($allData);

        // import to database
        if ($step == 2) {
            $gen_id = $this->model->getMaxOfficialId($request['db']['round']) ?? 0;

            $stmt = $this->model->insertVeranstaltungen($request, $this->round, $allData, $this->userdata, $gen_id);
            $counted_import = $stmt - $gen_id;
            $_SESSION['success'] = vars('es_wurden') . ' <strong>' . $counted_import . '</strong>' . ' ' . vars('verant_import');
            redirect($this->url_lang . $this->file_url);
        }

        // select random events
        if ($step == 1) {
            $per = $request['db']['percentage_import'] ?? 100;
            $amount = $k * $per / 100;
            $amount = round($amount);
            $chosen = [];
            for ($j = 0; $j < $amount; $j++) {
                while (in_array($key = mt_rand(1, $k), $chosen)) ;
                $chosen[] = $key;
            }
            sort($chosen);

            $lvs = [];
            $preselected_lv = [];

            if (empty($allData)) {
                $_SESSION['error'] = vars('error_veranstaltungen_gefund');
                redirect($this->url_lang . $this->file_url);
            }
            foreach ($allData as $id => $vl) {
                $lvs[$id] = $vl['lehrstuhl_name'] . ': ' . $vl['veranstaltung'] . ', ' . $vl['type_to'] . ' (' . $vl['dozent1_titel'] . ' ' . $vl['dozent1_name'] . ')';
                if (in_array($id, $chosen)) {
                    $preselected_lv[] = $id;
                }
            }
            $this->view->showStartImport($request, $this->round, $k, $amount, $lvs, $preselected_lv);
        }
    }

    /**
     * @param array<string, mixed> $request
     * @param array<string, mixed> $config
     */
    public function exportData($request, $config): void
    {

        if (!isset($this->allRound[$request['db']['round']]['name'])) {
            $this->start_export = false;
            $_SESSION['error'] = vars('enter_valid_data');
            redirect($this->url_lang . $this->file_url);
        } else {

            $data_req = $this->model->getVeranstaltungData($request['db']['round'], $request['db']['department']);
            $eva = [];
            if ($data_req instanceof \mysqli_result) {
                while ($prop_tmp = $data_req->fetch_assoc()) {
                    if (strlen((string)$prop_tmp['official_id']) == 1) {
                        $prop_tmp['official_id'] = '00' . $prop_tmp['official_id'];
                    }
                    if (strlen((string)$prop_tmp['official_id']) == 2) {
                        $prop_tmp['official_id'] = '0' . $prop_tmp['official_id'];
                    }


                    $eva[$prop_tmp['id']]['official_id'] = 'ED-EV-' . $this->allRound[$request['db']['round']]['sorted_name'] . '-' . $prop_tmp['official_id'];
                    $eva[$prop_tmp['id']]['official_id_short'] = $prop_tmp['official_id'];
                    $eva[$prop_tmp['id']]['tumonlinelv'] = $prop_tmp['tumonlinelv'];
                    $eva[$prop_tmp['id']]['veranstaltung'] = $prop_tmp['veranstaltung'];
                    $eva[$prop_tmp['id']]['evasys_type'] = $prop_tmp['type'];
                    $eva[$prop_tmp['id']]['vl_type'] = $prop_tmp['type_to'];
                    $eva[$prop_tmp['id']]['titel'] = $prop_tmp['dozent_titel'];
                    $eva[$prop_tmp['id']]['vorname'] = $prop_tmp['dozent_vorname'];
                    $eva[$prop_tmp['id']]['nachname'] = $prop_tmp['dozent_name'];
                    $eva[$prop_tmp['id']]['email'] = $prop_tmp['dozent_mail'];
                    $eva[$prop_tmp['id']]['chair'] = $prop_tmp['chair'];
                    $eva[$prop_tmp['id']]['comment'] = $prop_tmp['comment'];
                    $eva[$prop_tmp['id']]['evaluation_time'] = $prop_tmp['evaluation_time'];
                    $eva[$prop_tmp['id']]['addlecturertumid'] = $prop_tmp['dozent2_tumid'];
                    if (!empty($prop_tmp['dozent3_tumid'])) {
                        $eva[$prop_tmp['id']]['addlecturertumid'] .= '|' . $prop_tmp['dozent3_tumid'];
                    }
                    if (!empty($prop_tmp['dozent4_tumid'])) {
                        $eva[$prop_tmp['id']]['addlecturertumid'] .= '|' . $prop_tmp['dozent4_tumid'];
                    }
                    if (!empty($prop_tmp['dozent5_tumid'])) {
                        $eva[$prop_tmp['id']]['addlecturertumid'] .= '|' . $prop_tmp['dozent5_tumid'];
                    }

                    $eva[$prop_tmp['id']]['addlecturer'] = (!empty($prop_tmp['dozent2_tumid'])) ? $prop_tmp['dozent2_titel'] . ' ' . $prop_tmp['dozent2_vorname'] . ' ' . $prop_tmp['dozent2_name'] : '';
                    if (!empty($prop_tmp['dozent3_tumid'])) {
                        $eva[$prop_tmp['id']]['addlecturer'] .= ', ' . $prop_tmp['dozent3_titel'] . ' ' . $prop_tmp['dozent3_vorname'] . ' ' . $prop_tmp['dozent3_name'];
                    }
                    if (!empty($prop_tmp['dozent4_tumid'])) {
                        $eva[$prop_tmp['id']]['addlecturer'] .= ', ' . $prop_tmp['dozent4_titel'] . ' ' . $prop_tmp['dozent4_vorname'] . ' ' . $prop_tmp['dozent4_name'];
                    }
                    if (!empty($prop_tmp['dozent5_tumid'])) {
                        $eva[$prop_tmp['id']]['addlecturer'] .= ', ' . $prop_tmp['dozent5_titel'] . ' ' . $prop_tmp['dozent5_vorname'] . ' ' . $prop_tmp['dozent5_name'];
                    }
                    $eva[$prop_tmp['id']]['fixed_places_enabled'] = $prop_tmp['fixed_places_enabled'];
                    $eva[$prop_tmp['id']]['fixed_places_number'] = $prop_tmp['fixed_places_number'];
                    $eva[$prop_tmp['id']]['evaluation_data_confirmed'] = $prop_tmp['evaluation_data_confirmed'];
                }
            }

            if ($request['post']['file_type'] == 'xlsx') {
                $spreadsheet = new Spreadsheet();
                $sheet = $spreadsheet->getActiveSheet();
                $spreadsheet->getProperties()->setCreator("Alex Braun")
                    ->setLastModifiedBy($config['title'] . " der TU München")
                    ->setTitle("Lehrevaluation " . $this->allRound[$request['post']['round']]['name'])
                    ->setSubject("Lehrevaluation " . $this->allRound[$request['post']['round']]['name'])
                    ->setDescription("Exportierte Lehrevaluationen aus dem " . $config['title'])
                    ->setKeywords("eva, evaluation, " . $this->allRound[$request['post']['round']]['name'])
                    ->setCategory("EV");

                $spreadsheet->setActiveSheetIndex(0);

                $spreadsheet->getActiveSheet()
                    ->setCellValue('A1', "USERTYPE")
                    ->setCellValue('B1', "USER_EXTERNAL_ID")
                    ->setCellValue('C1', "TITLE")
                    ->setCellValue('D1', "PROFESSIONAL_TITLE")
                    ->setCellValue('E1', "FIRSTNAME")
                    ->setCellValue('F1', "SURNAME")
                    ->setCellValue('G1', "EMAIL")
                    ->setCellValue('H1', "COURSE_CODE")
                    ->setCellValue('I1', "COURSE_NAME")
                    ->setCellValue('J1', "COURSE_TYPE")
                    ->setCellValue('K1', "SECONDARY_INSTRUCTOR_EXTERNAL_IDS")
                    ->setCellValue('L1', "INFO_PERSONEN_NAMEN")
                    ->setCellValue('M1', "PROGRAM_OF_STUDIES")
                    ->setCellValue('N1', "INFO_TUMONLINE_ART")
                    ->setCellValue('O1', "INFO_STG")
                    ->setCellValue('P1', "FIXED_PLACES")
                    ->setCellValue('Q1', "NUMBER_OF_FIXED_PLACES")
                    ->setCellValue('R1', "INFO_TEILNEHMER")
                    ->setCellValue('S1', "DATA_REVIEW");

                $i = 2;

                foreach ($eva as $key => $data) {
                    $spreadsheet->getActiveSheet()
                        ->setCellValue('A' . $i, 'Dozent')
                        ->setCellValue('B' . $i, get_tum_id($data['email']))
                        ->setCellValue('C' . $i, '')
                        ->setCellValue('D' . $i, $data['titel'])
                        ->setCellValue('E' . $i, $data['vorname'])
                        ->setCellValue('F' . $i, $data['nachname'])
                        ->setCellValue('G' . $i, $data['email'])
                        ->setCellValue('H' . $i, $data['tumonlinelv'])
                        ->setCellValue('I' . $i, $data['veranstaltung'])
                        ->setCellValue('J' . $i, $data['evasys_type'])
                        ->setCellValue('K' . $i, $data['addlecturertumid'])
                        ->setCellValue('L' . $i, $data['addlecturer'])
                        ->setCellValue('M' . $i, $data['chair'])
                        ->setCellValue('N' . $i, $data['vl_type'])
                        ->setCellValue('O' . $i, $data['comment'])
                        ->setCellValue('P' . $i, $data['fixed_places_enabled'] ?? 0)
                        ->setCellValue('Q' . $i, $data['fixed_places_number'])
                        ->setCellValue('R' . $i, $data['evaluation_time'])
                        ->setCellValue('S' . $i, $data['evaluation_data_confirmed'] ?? 0);


                    $spreadsheet->getActiveSheet()->getCell('H' . $i)
                        ->setValueExplicit(
                            $data['tumonlinelv'],
                            \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING
                        );
                    $i++;
                }

                $spreadsheet->setActiveSheetIndex(0);
                foreach (range('A', 'J') as $columnID) {
                    $spreadsheet->getActiveSheet()->getColumnDimension($columnID)
                        ->setAutoSize(true);
                }
                header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                header('Content-Disposition: attachment;filename="lehrevaluation_' . $this->allRound[$request['db']['round']]['sorted_name'] . '.xlsx"');
                header('Cache-Control: max-age=0');
                $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
                $writer->save('php://output');
                exit();
            }

            if ($request['post']['file_type'] == 'csv') {

                /* output data */
                $tmp_array = [];
                $tmp_array[] = ['USERTYPE', "USER_EXTERNAL_ID", "TITLE", "PROFESSIONAL_TITLE", "FIRSTNAME", "SURNAME", "EMAIL", "COURSE_CODE", "COURSE_NAME", "COURSE_TYPE", "SECONDARY_INSTRUCTOR_EXTERNAL_IDS", "INFO_PERSONEN_NAMEN", "PROGRAM_OF_STUDIES", "INFO_TUMONLINE_ART", "INFO_STG", "INFO_TEILNEHMER"];
                foreach ($eva as $key => $data) {
                    $tmp_array[] = ['Dozent', get_tum_id($data['email']), '', $data['titel'], $data['vorname'], $data['nachname'], $data['email'], $data['tumonlinelv'], $data['veranstaltung'], $data['evasys_type'], $data['addlecturertumid'], $data['addlecturer'], $data['chair'], $data['vl_type'], $data['comment']];
                }

                header("Content-type: text/csv");
                header("Content-Disposition: attachment; filename=" . $this->allRound[$request['db']['round']]['sorted_name'] . "_evaluation.csv");
                header("Pragma: no-cache");
                header("Expires: 0");
                header("Content-Transfer-Encoding: UTF-8");
                $new_export = fopen("php://output", 'w');
                if ($new_export !== false) {
                    foreach ($tmp_array as $data) {
                        fputcsv($new_export, array_map('utf8_decode', $data), ';');
                    }
                    fclose($new_export);
                }
            }
        }
    }

    /**
     * @param array<string, mixed> $request
     */
    public function exportFixplatzParticipants(array $request): void
    {

        $roundId = $request['post']['round'] ?? $request['db']['round'] ?? null;
        if (empty($roundId)) {
            $_SESSION['error'] = 'Please select a semester round to export registrations.'; // or render a selection form here
            redirect($this->url_lang . $this->file_url);
            return;
        }
        $roundId    = (int)$request['post']['round'];
        $department = ($request['post']['department'] ?? $request['db']['department'] ?? 'all');
        if ($department !== 'all') {
            $department = (string)(int)$department;
        }


        $courseResult = $this->model->getVeranstaltungDataCourseUid($roundId, $department);

        $courseRows = [];
        if ($courseResult instanceof \mysqli_result) {
            while ($row = $courseResult->fetch_assoc()) {
                $courseRows[] = $row;
            }
        }

        if (empty($courseRows)) {
            $_SESSION['error'] = 'No courses found for the selected semester.';
            redirect($this->url_lang . $this->file_url);
        }

        // Making CSV
        set_time_limit(60);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="teilnehmer_'.date('Y-m-d').'.csv"');
        echo "\xEF\xBB\xBF"; // BOM

        $out       = fopen('php://output', 'w');
        assert($out !== false, 'Failed to open output stream');
        fputcsv($out, ['LV-Nummer','E-Mail-Adresse'], ';');
        $ldapCache = [];


        foreach ($courseRows as $row) {
            $courseUidraw   = $row['course_uid'];
            if ($courseUidraw === null || $courseUidraw === '') {
                continue;
            }
            $courseUid = (string)$courseUidraw;

            $tumonlinelv = $row['tumonlinelv'];
            try {
                $regs = tumApiQuery(
                    "co-tm-core/course/api/registrations?course_uid=".urlencode($courseUid),
                )['items'] ?? [];
            } catch (\Exception) {
                $_SESSION['error'] = 'Could not load registrations for course ' . htmlspecialchars($courseUid);
                redirect($this->url_lang . $this->file_url);
                return;
            }

            foreach ($regs as $r) {
                $pu = $r['personUid'] ?? null;
                if (!$pu) {
                    continue;
                }

                try {
                    $info = tumApiQuery(
                        "co-sm-core/study/api/student-persons/{$pu}"
                    ) ?? null;
                } catch (\Exception) {
                    $_SESSION['error'] = 'Could not load student data for person UID ' . htmlspecialchars((string)$pu);
                    redirect($this->url_lang . $this->file_url);
                    return;
                }
                if (empty($info['matriculationNumber'])) {
                    continue;
                }

                $mat = (string)$info['matriculationNumber'];
                $matFixed = preg_replace('/^0/', '', $mat);

                // LDAP lookup (cached) using normalized key
                if (!isset($ldapCache[$matFixed])) {
                    $ldapCache[$matFixed] = get_data_by_matriculation($matFixed) ?: [];
                }

                $mail = $ldapCache[$matFixed]['mail'] ?? '';

                if (!$mail) {
                    continue;
                }

                fputcsv($out, [$tumonlinelv, $mail], ';');
            }
        }

        fclose($out);
        exit;
    }




    public function overview(): void
    {
        $round_sel = [];
        $round_sel[0] = vars('choose_sem');
        $round_req = $this->model->getImportableEvaluationRounds();
        if ($round_req instanceof \mysqli_result) {
            while ($round_tmp = $round_req->fetch_assoc()) {
                $round_sel[$round_tmp['id']] = $round_tmp['name'];
            }
        }
        $this->view->overview($round_sel, $this->sem_array, $this->dep_array, $this->chair_array, $this->round_sel_all);
    }
}
