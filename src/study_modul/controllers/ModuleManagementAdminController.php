<?php

namespace koinon\study_modul\controllers;

use koinon\study_modul\views\ModuleView;
use koinon\study_modul\models\ModuleManagementAdminModel;
use koinon\study_modul\mails\StudymodulChairLeitungStatusChangeEmail;
use koinon\study_modul\mails\StudymodulUserStatusChange;
use mysqli_result;
use PolyForm;

class ModuleManagementAdminController
{
    public string $url_lang;
    public string $file_url;
    public string $url_ftp;
    /** @var array<int, string> */
    public array $credits_options;
    /** @var array<int, string> */
    public array $language_options;
    /** @var array<int, string> */
    public array $course_fields;
    /** @var array<int, string> */
    public array $cycle;
    /** @var array<int, string> */
    public array $type;
    /** @var array<int, string> */
    public array $semester_duration;
    /** @var array<int, string> */
    public array $sustainability_type;
    /** @var array<int, string> */
    public array $fields_4_course_instructor;
    /** @var array<int, string> */
    public array $level_of_degree;


    public function __construct(protected ModuleView $view, protected ModuleManagementAdminModel $model)
    {
        global $url_lang, $file_url, $url_ftp;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->url_ftp = $url_ftp;

        $this->loadData();
    }

    public function loadData(): void
    {
        $this->credits_options = [0 => '3', 1 => '6', 2 => '9', 3 => '12'];
        $this->language_options = [0 => vars('english'), 1 => vars('german')];
        $this->course_fields = [0 => 'lv_number', 1 => 'course_name', 2 => 'sws', 3 => 'cycle', 4 => 'type'];
        $this->cycle = [0 => 'WiSe', 1 => 'SoSe', 2 => 'WiSe/SoSe', 3 => vars('irregular')];
        $this->type = [0 => 'Vorlesung (VO)', 1 => 'Übung (UE)', 2 => 'Seminar (SE)', 3 => 'Proseminar (PS)', 4 => 'Hauptseminar (HS)', 5 => 'Praktikum (PR)', 6 => 'Tutorium (TT)', 7 => 'Exkursion (EX)', 8 => 'Forschungspraktikum (FO)', 9 => 'Kolloquium (KO)', 10 => 'Vorlesung mit integrierten Übung (VI)'];
        $this->semester_duration = [1 => '1 Semester', 2 => '2 Semesters', 3 => '3 Semesters'];
        $this->sustainability_type = [0 => vars('No SDG'), 1 => vars('With SDG')];
        $this->fields_4_course_instructor = ['tel', 'email'];
        $this->level_of_degree = [1 => "B.Sc", 2 => "M.Sc"];
    }

    /**
     * @param array<string, mixed> $request
    */
    public function handleRequest(array $request): void
    {
        global $userdata;
        if (isset($request['get']['settings'])) {
            $this->settingOverview($request);
        }

        if (isset($request['get']['reset'])) {
            $this->resetOverview($request);
        }

        if (isset($request['get']['forward'])) {
            $this->forwardOverview($request);
        }

        // view page for admins
        if (isset($request['get']['view'])) {
            $this->viewOverview($request);
        }

        // Delete a module
        if (isset($request['get']['delete'])) {
            $this->deleteOverview($request);
        }

        // Default page
        if (!isset($request['get']['delete']) && !isset($request['get']['reset']) && !isset($request['get']['settings']) && !isset($request['get']['view'])) {
            require_once($this->url_ftp . 'templates/top.php');
            $this->moduleOverview();
            require_once($this->url_ftp . 'templates/bottom.php');

        }

    }
    /** @param array<string, mixed> $request
     */
    public function settingOverview(array $request): void
    {
        if (isset($request['get']['del'])) {
            if ((int)$request['db']['del'] > 0) {
                $moduleId = (int)$request['get']['del'];
                $module = $this->model->getModuleStudiengangById($moduleId);

                if ($module) {
                    if (isset($request['db']['submit'])) {
                        $this->model->deleteModuleStudiengang($moduleId);
                        $_SESSION['success'] = vars('entry_deleted');
                        redirect($this->url_lang . $this->file_url . 'Einstellungen');
                    }
                    if (!isset($request['db']['submit'])) {
                        require_once($this->url_ftp . 'templates/top.php');
                        $this->view->renderDeleteModuleSetting($module, $this->level_of_degree);
                        require_once($this->url_ftp . 'templates/bottom.php');
                    }

                } else {
                    $_SESSION['error'] = vars('not_found');
                    redirect($this->url_lang . $this->file_url . 'Einstellungen');
                }
            }
        }

        // MM - New Program
        if (isset($request['get']['new_program'])) {

            $fields = ['studiengang', 'degreelevel', 'aol', 'specialisation', 'ansprechpartner', 'ansprechpartner_mail'];
            foreach ($fields as $tmp_arr) {
                $request['db'][$tmp_arr] ??= '';
            }
            $studiengang_req = $this->model->getActiveStudiengang();

            $studiengang = [];
            if ($studiengang_req instanceof mysqli_result) {
                while ($st_tmp = $studiengang_req->fetch_assoc()) {
                    $studiengang[$st_tmp['id']] = $st_tmp['name'] . '';
                }
            }

            $specialisations = [];
            $result = $this->model->getActiveSpecializations();
            if ($result instanceof mysqli_result) {
                while ($row = $result->fetch_array()) {
                    $specialisations[$row['id']] = $row['specialisation'];
                }
            }

            $aol_value = (int) $request['db']['aol'];

            $studiengang_validation = function ($value) {
                if (empty($value) or intval($value) < 1) {
                    return vars('error_studiengangsel');
                }
                return 0;
            };

            $ansprechpartner_mail_validation = function ($value) {
                if (empty($value) or strlen((string) $value) > 200) {
                    return vars('error_ansprechpartnermailsel');
                } elseif (!preg_match('/^[a-zA-Z0-9._-]+@(my)?tum\.de$/', (string) $value)) {
                    return vars('error_ansprechpartnermailsel');
                }
                return 0;
            };

            $degreelevel_validation = fn ($value) => !($value) ? vars('error_degreelevel') : 0;

            $specialisation_validation = fn ($value) => (empty($value)) ? vars('error_specialisation') : 0;

            $ansprechpartner_validation = function ($value) {
                if (empty($value) or strlen((string) $value) > 200) {
                    return vars('error_ansprechpartner');
                }
                return 0;
            };

            $add_ab = new PolyForm();
            /**
             * @var array<int, string> $studiengang
             */
            $add_ab = $this->view->renderNewModuleSetting(
                $add_ab,
                $studiengang,
                $specialisations,
                $this->level_of_degree,
                $studiengang_validation,
                $ansprechpartner_mail_validation,
                $degreelevel_validation,
                $specialisation_validation,
                $ansprechpartner_validation
            );

            if ($add_ab->isFilled()) {
                $inserttype = 'INSERT INTO';
                $where_statement1 = '';

                // Check for duplicates
                if ($this->model->isDuplicateStudiengang($request['db']['studiengang'], $request['db']['degreelevel'])) {
                    $_SESSION['error'] = vars('duplicate_record');
                    redirect($this->url_lang . $this->file_url . 'Einstellungen');
                }
                // Prepare specialisations
                $selected_specialisations = '';
                if ($request['db']['specialisation'] != '') {
                    $selected_specialisations = implode(',', $request['db']['specialisation']);
                } else {
                    $repair['specialisation'] = true;
                }

                // Prepare insert data
                $insert_data = [
                    'studiengang'         => (int)$request['db']['studiengang'],
                    'degreelevel'         => (int)$request['db']['degreelevel'],
                    'specialisation'      => (string)$selected_specialisations,
                    'aol'                 => (int)$aol_value,
                    'ansprechpartner'     => (string)$request['db']['ansprechpartner'],
                    'ansprechpartner_mail' => (string)$request['db']['ansprechpartner_mail'],
                ];

                //Insert
                $this->model->insertStudiengang($insert_data);
                $_SESSION['success'] = vars('success_entriesupd');

                redirect($this->url_lang . $this->file_url . 'Einstellungen');
            }
        }
        // end MM - New program

        // Polyform MM - Edit Module Settings
        if (isset($request['get']['edit'])) {
            $editId = (int)$request['db']['edit'];

            if ($editId > 0) {
                $program = $this->model->getModuleSettingById($editId);
                if ($program) {
                    if ((int)$request['db']['edit'] > 0) {
                        if (!isset($request['post']['submit'])) {
                            $request['db']['specialisation'] ??= $program['specialisation'];
                        } else {
                            $request['db']['specialisation'] ??= [];
                        }
                        $request['db']['aol'] ??= $program['aol'];
                        $request['db']['ansprechpartner'] ??= $program['ansprechpartner'];
                        $request['db']['ansprechpartner_mail'] ??= $program['ansprechpartner_mail'];
                    }
                    $inserttype = "";
                    $fields = ['studiengang', 'degreelevel', 'aol', 'specialisation', 'ansprechpartner', 'ansprechpartner_mail'];
                    foreach ($fields as $tmp_arr) {
                        $request['db'][$tmp_arr] ??= '';
                    }
                    $studiengang_req = $this->model->getActiveStudiengang();

                    $studiengang = [];
                    if ($studiengang_req instanceof mysqli_result) {
                        while ($st_tmp = $studiengang_req->fetch_assoc()) {
                            $studiengang[$st_tmp['id']] = $st_tmp['name'] . '';
                        }
                    }

                    $specialisations = [];
                    $result = $this->model->getActiveSpecializations();
                    if ($result instanceof mysqli_result) {
                        while ($row = $result->fetch_array()) {
                            $specialisations[$row['id']] = $row['specialisation'];
                        }
                    }


                    $aol_value = (int) $request['db']['aol'];

                    $selected_specialisations = '';
                    if (is_array($request['db']['specialisation'])) {
                        $selected_specialisations = $request['db']['specialisation'];
                    } else {
                        $selected_specialisations = explode(',', (string) $request['db']['specialisation']);
                    }

                    $specialisation_validation = function ($value) {
                        // var_dump($value);
                        if ((empty($value) and is_array($value))) {
                            return vars('error_specialisation');
                        }
                        return 0;
                    };

                    $ansprechpartner_validation = function ($value) {
                        if (empty($value) or strlen((string) $value) > 200) {
                            return vars('error_ansprechpartner');
                        }
                        return 0;
                    };

                    //email checking validation
                    $ansprechpartner_mail_validation = function ($value) {
                        if (empty($value) or strlen((string) $value) > 200) {
                            return vars('error_ansprechpartnermailsel');
                        } elseif (!preg_match('/^[a-zA-Z0-9._-]+@(my)?tum\.de$/', (string) $value)) {
                            return vars('error_ansprechpartnermailsel');
                        }
                        return 0;
                    };

                    $edit_conf = new PolyForm();

                    /**
                     * @var array{studiengang: string,degreelevel: string,ansprechpartner: string,ansprechpartner_mail: string} $program
                     * @var array<int, string> $studiengang
                     */
                    $edit_conf = $this->view->renderEditModuleSetting(
                        $edit_conf,
                        $editId,
                        $program,
                        $this->level_of_degree,
                        $studiengang,
                        $specialisations,
                        $selected_specialisations,
                        $specialisation_validation,
                        $aol_value,
                        $ansprechpartner_validation,
                        $ansprechpartner_mail_validation
                    );

                    if ($edit_conf->isFilled()) {
                        $selected_specialisations = implode(',', $request['db']['specialisation']);

                        // Optional: run duplicate check if you actually use it later
                        // Currently, this check runs but has no effect
                        $this->model->isDuplicateStudiengang(
                            $request['db']['studiengang'],
                            $request['db']['degreelevel']
                        );

                        $update_data = [
                            'specialisation'       => (int)$selected_specialisations,
                            'aol'                  => (int)$aol_value,
                            'ansprechpartner'      => (string)$request['db']['ansprechpartner'],
                            'ansprechpartner_mail' => (string)$request['db']['ansprechpartner_mail']
                        ];

                        $this->model->updateStudiengang((int)$request['db']['edit'], $update_data);

                        $_SESSION['success'] = vars('success_entriesupd');
                        redirect($this->url_lang . $this->file_url . 'Einstellungen');
                    }
                } else {
                    $_SESSION['error'] = vars('not_found');
                    redirect($this->url_lang . $this->file_url . 'Einstellungen');
                }

            }

        }
        // end MM - Edit Module Settings

        /* SPECIALISATION */
        if (isset($request['db']['mgmt'])) {
            if (isset($request['db']['editing'])) {
                $edit_id = (int)$request['db']['editing'];
                if ($edit_id > 0) {
                    $abschluss_req = $this->model->getActiveSpecializationByEditId($edit_id);
                    if ($abschluss_req instanceof mysqli_result && $abschluss_req->num_rows != 1) {
                        $_SESSION['error'] = vars('not_found');
                        redirect($this->url_lang . $this->file_url . 'Einstellungen/?mgmt');
                    }
                    if ($abschluss_req instanceof mysqli_result) {
                        $abschluss = $abschluss_req->fetch_assoc();
                        if (is_array($abschluss)) {
                            $request['db']['specialisation'] ??= $abschluss['specialisation'];
                            $request['db']['abbreviation'] ??= $abschluss['abbreviation'];
                        }
                    }
                }

                $fields = ['specialisation', 'abbreviation'];
                foreach ($fields as $tmp_arr) {
                    $request['db'][$tmp_arr] ??= '';
                }

                //validation for form fields
                $validateSpecialisation = fn ($value) => empty($value) || strlen((string)$value) > 200 ? vars('enter_valid_data') : 0;
                $validateAbbreviation = fn ($value) => empty($value) || strlen((string)$value) > 200 ? vars('enter_valid_data') : 0;

                $add_ab = new PolyForm();
                $this->view->renderNewSpecialisation(
                    $edit_id,
                    $add_ab,
                    $request,
                    $validateSpecialisation,
                    $validateAbbreviation,
                );

                if ($add_ab->isFilled()) {
                    $save_data = [
                        'specialisation' => $request['db']['specialisation'],
                        'abbreviation'   => $request['db']['abbreviation'],
                        'id'             => $edit_id,
                    ];

                    $success = $this->model->saveSpecialization($save_data);

                    if ($success) {
                        $_SESSION['success'] = vars('success_entriesupd');
                    }

                    redirect($this->url_lang . $this->file_url . 'Einstellungen/?mgmt');
                }
            }
            if (isset($request['db']['delete'])) {
                $specialisationId = $request['db']['delete'];
                $specialisation = $this->model->getActiveSpecializationById($specialisationId);

                if (!$specialisation) {
                    $_SESSION['error'] = vars('not_found');
                    redirect($this->url_lang . $this->file_url . 'Einstellungen/?mgmt');
                    return;
                }

                if (isset($request['db']['submit'])) {
                    $this->model->deActivateSpecialisation($specialisationId);
                    $_SESSION['success'] = vars('entry_deleted');
                    redirect($this->url_lang . $this->file_url . 'Einstellungen/?mgmt');
                }
                if (!isset($request['db']['submit'])) {
                    require_once($this->url_ftp . 'templates/top.php');
                    $this->view->renderDeleteSpecialisation($specialisation);
                    require_once($this->url_ftp . 'templates/bottom.php');
                }
            }
            if (!isset($request['db']['editing']) && !isset($request['db']['delete'])) {
                $getAllSpecialisation = $this->model->getAllModulesSpecialization();

                require_once($this->url_ftp . 'templates/top.php');
                $this->view->renderSpecialization($getAllSpecialisation);
                require_once($this->url_ftp . 'templates/bottom.php');

            }
        }

        /* main settings page */
        if (!isset($request['get']['edit']) and !isset($request['get']['del']) and !isset($request['db']['mgmt']) and !isset($request['get']['new_program'])) {
            $reqStudiengang = $this->model->getAllModulesSetting();

            // Collect all specialization IDs used
            $all_spec_ids = [];

            foreach ($reqStudiengang as $studiengang) {
                $specialisation_ids = explode(',', (string)$studiengang['specialisation']);
                foreach ($specialisation_ids as $specialisation_id) {
                    $all_spec_ids[] = (int)$specialisation_id;
                }
            }

            $all_spec_ids = array_unique(array_filter($all_spec_ids));

            // Get all abbreviations in one query
            $abbreviation_map = $this->model->getSpecialisationsByIds($all_spec_ids);

            require_once($this->url_ftp . 'templates/top.php');
            $this->view->renderModuleSettings($reqStudiengang, $this->level_of_degree, $abbreviation_map);
            require_once($this->url_ftp . 'templates/bottom.php');
        }
    }

    /**
     * @param array<string, mixed> $request
     * @throws \PHPMailer\PHPMailer\Exception
     */
    public function resetOverview(array $request): void
    {
        $moduleId = (int)$request['get']['reset'];
        $qs = $this->model->getActiveModuleById($moduleId);
        if (!$qs) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        }

        // Determine decrement value
        if (is_array($qs)) {
            $statusDecrement = ($qs['status'] == 1 || $qs['status'] == 3) ? -2 : -1;

            // update status
            $this->model->updateModule($moduleId, $statusDecrement);

            // send email to user
            $recipientUser = $this->model->getUserEmailById($qs['user_id']);
            if ($recipientUser) {
                $msgRecipient = $recipientUser['username'] . "@mytum.de";
                (new StudymodulUserStatusChange($msgRecipient, $qs))->send();
            }

        }
        $_SESSION['success'] = vars('success_module_reset');
        redirect($this->url_lang . $this->file_url);
    }

    /**
     * @param array<string, mixed> $request
     */
    public function forwardOverview(array $request): void
    {
        $qs = $this->model->getActiveModuleById($request['get']['forward']);
        if (!$qs) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        }

        if (is_array($qs)) {
            $statusIncrement = ($qs['status'] == 1 || $qs['status'] == -1) ? 2 : 1;
            $this->model->updateModule($request['get']['forward'], $statusIncrement);

            //Email to user
            $recipientUser = $this->model->getUserEmailById($qs['user_id']);
            if ($recipientUser) {
                $msgRecipient = $recipientUser['username'] . "@mytum.de";
                (new StudymodulUserStatusChange($msgRecipient, $qs))->send();
            }

            // Email to Chair Leitung
            $chair = $this->model->getChairById($qs['lehrstuhl_id']);
            if ($chair) {
                $get_incharge = $this->model->getInchargeById($chair['leitung_id']);
                if ($get_incharge) {
                    $msgRecipient = $get_incharge['username'] . '@mytum.de';
                    (new StudymodulChairLeitungStatusChangeEmail($msgRecipient, $qs))->send();

                }
            }

            $_SESSION['success'] = vars('module') . ' ' . vars('accepted');

            redirect($this->url_lang . $this->file_url);
        }
    }

    /**
     * @param array<string, mixed> $request
     */
    public function viewOverview(array $request): void
    {
        $id = $request['get']['view'];
        $module = $this->model->getModuleById($id);

        if (is_array($module)) {
            // --- 1. Process Courses ---
            $course_ids = array_filter(array_map('intval', explode(',', (string)$module['course_id'])));
            $get_courses = [];

            if (!empty($course_ids)) {
                $get_courses = $this->model->getCoursesByIds($course_ids);
            }

            // --- 2. Process Examinations ---
            $examination = [];
            $exam_ids = array_filter(array_map('intval', explode(',', (string)$module['pruefung_id'])));

            if (!empty($exam_ids)) {
                $examinations_data = $this->model->getExaminationsWithTypesAndProperties($exam_ids);

                foreach ($examinations_data as $exam) {
                    $propertyStrings = [];

                    foreach ($exam['properties'] as $prop) {
                        if ($prop['type'] == 1) {
                            $propertyStrings[] = vars($prop['name']);
                        } elseif ($prop['type'] == 2) {
                            $propertyStrings[] = vars($prop['name']) . ': ' . $exam['duration'] . ' Min';
                        }
                    }

                    $examination[] = [
                        'type' => $exam['exam_type_name'],
                        'properties' => implode(', ', $propertyStrings),
                    ];
                }
            }
        }

        require_once($this->url_ftp . 'templates/top.php');
        /**
         * @var array<string, mixed> $module
         * @var array<int, array<string, mixed>> $get_courses
         * @var array<int, array<string, mixed>> $examination
         */
        $this->view->renderViewModule(
            $module,
            $get_courses,
            $examination,
            $this->credits_options,
            $this->language_options,
            $this->course_fields,
            $this->cycle,
            $this->type,
            $this->semester_duration,
            $this->sustainability_type,
            $this->fields_4_course_instructor
        );
        require_once($this->url_ftp . 'templates/bottom.php');
    }

    /**
     * @param array<string, mixed> $request
     */
    public function deleteOverview(array $request): void
    {
        $module = $this->model->getActiveModuleById($request['db']['delete']);
        if (!$module) {
            $_SESSION['error'] = vars('not_found');
        } else {
            if (isset($request['post']['do'])) {
                $deleteModule = $this->model->deleteModule($request['db']['delete']);
                if ($deleteModule) {
                    $_SESSION['success'] = vars('success_objdel');
                    redirect($this->url_lang . $this->file_url);
                } else {
                    $_SESSION['error'] = vars('not_found');
                }
            } else {
                require_once($this->url_ftp . 'templates/top.php');
                $this->view->renderDeleteModule($module);
                require_once($this->url_ftp . 'templates/bottom.php');
            }
        }
    }

    public function moduleOverview(): void
    {
        global $request;

        /* FILTER PART */
        // Prepare array options of filter: type, status, program, semester, chair, modulnr

        /* 2. status */

        $status = [
            0 => vars('status'),
            1 => vars('moduleadmin_stat1'),
            -1 => vars('moduleadmin_stat-1'),
            3 => vars('moduleadmin_stat3'),
            4 => vars('moduleadmin_stat4')
        ];

        /* 3. program from the name in table `studiengang` */
        $studiengang_query = "SELECT s.id, s.name as program_name FROM `modules__studiengang` a JOIN studiengang s ON a.studiengang=s.id WHERE a.active";
        $studiengang_data = $this->model->getAllPrograms();
        $program[0] = vars('program');
        foreach ($studiengang_data as $row) {
            $program[$row['id']] = $row['program_name'];
        }

        /* 4. semester */
        $semester_query = "SELECT * FROM modules__application_round WHERE active ORDER BY timelimit";
        $semester_data    = $this->model->getActiveApplicationRounds();
        $sem[0] = vars('prop_round');
        foreach ($semester_data as $row) {
            $sem[$row['id']] = $row['name'];
        }

        /* 5. chair */
        $chair_query = "SELECT l.id, l.shortname FROM lehrstuhl l JOIN modules__module lm ON l.id=lm.lehrstuhl_id WHERE l.active ORDER BY l.deputat_req DESC, l.lrz";
        $chair_data = $this->model->getAllChairs();
        $chair[0] = vars('chair');
        foreach ($chair_data as $row) {
            $chair[$row['id']] = $row['shortname'];
        }

        /* 6. module number: not drop-down but search function */
        $modulenr_query = "SELECT id, modulnr FROM modules__module where active";
        $modulnr_data = $this->model->getAllModuleNumbers();
        $modulnr[0] = vars('module_number');
        foreach ($modulnr_data as $row) {
            $modulnr[$row['id']] = $row['modulnr'];
        }

        $status_options = [
            -2 => vars('not_submitted_yet'),
            -1 => vars('verified_prerequisite_not_met'),
            1 => vars('notified_waiting_verification'),
            3 => vars('verified_requirements_checked'),
            4 => vars('imported_tumonline')
        ];

        $level_of_degree = [1 => "B.Sc", 2 => "M.Sc"];


        // Map multiple selections to view status
        $view_sess_array = [
            "view_st", // status
            "view_sem", // semester
            "view_cha", // chair
            "view_mod", // module
        ];

        foreach ($view_sess_array as $item) {
            $request['sess'][$item] ??= 0;
        }

        // Store view status in session
        $filter_col_array = ["st" => $status, "sem" => $sem, "cha" => $chair, "mod" => $modulnr];
        foreach ($filter_col_array as $filter_key => $filter_val) {
            if (isset($request['get'][$filter_key]) and array_key_exists($request['get'][$filter_key], $filter_val)) {
                $_SESSION['view_' . $filter_key] = $request['sess']['view_' . $filter_key] = $request['get'][$filter_key];
            }
        }

        // Add query if filter is selected
        $selected_status = (isset($request['sess']['view_st']) and $request['sess']['view_st'] != 0)
            ? 'AND lm.status=' . $request['sess']['view_st'] : '';
        $selected_semester = (isset($request['sess']['view_sem']) and $request['sess']['view_sem'] != 0)
            ? 'AND lm.prop_round=' . $request['sess']['view_sem'] : '';
        $selected_chair = (isset($request['sess']['view_cha']) and $request['sess']['view_cha'] != 0)
            ? 'AND l.id=' . $request['sess']['view_cha'] : '';
        $selected_modulnr = (isset($request['sess']['view_mod']) and $request['sess']['view_mod'] != 0)
            ? 'AND lm.id=' . $request['sess']['view_mod'] : '';

        $modules = $this->model->getAllModules($selected_status, $selected_semester, $selected_chair, $selected_modulnr);

        $programs = "";

        if (is_array($modules)) {
            foreach ($modules as $module) {
                $studiengang_entry_ids = explode(',', (string)$module['studiengang_entry']);
                foreach ($studiengang_entry_ids as $studiengang_entry_id) {
                    $studiengang_entry = $this->model->getStudiengangEntryById($studiengang_entry_id);
                    if (is_array($studiengang_entry)) {
                        $lms = $this->model->getStudiengangById($studiengang_entry['lms']);
                        if (is_array($lms)) {
                            $program_name = $this->model->getProgramById($lms['studiengang']);
                            if (is_array($program_name)) {
                                $program = $level_of_degree[$lms['degreelevel']] . '-' . $program_name['name'];
                                $programs = $program . ',';
                            }
                        }
                    }
                }
            }
        }
        /**
         * @var array<int, array<string, mixed>> $modules
         */
        $this->view->render($modules, $status, $sem, $chair, $status_options, $programs);
    }

    /**
     * @throws \PHPMailer\PHPMailer\Exception
     */
    //    private function sendmail(string $msg, string $msgTitle, string $msgRecipient): void
    //    {
    //        $mail = new MyMailer($msg, $msgTitle, $msgRecipient);
    //        $mail->sendMyMail();
    //    }
}
