<?php

namespace koinon\lehrauftraege\controllers;

use koinon\lehrauftraege\enums\LaSemester;
use koinon\lehrauftraege\enums\LaStatus;
use koinon\lehrauftraege\enums\LaVlTypes;
use koinon\lehrauftraege\mails\LehrauftraegeNewVerwaltungMail;
use koinon\lehrauftraege\models\Dozent;
use koinon\lehrdeputat\model\CourseType;
use koinon\models\common\user\School;
use koinon\lehrauftraege\models\Lehrauftraege;
use koinon\lehrauftraege\models\LehrauftraegeModel;
use koinon\lehrauftraege\models\LehrauftraegeRound;
use koinon\lehrauftraege\LehrauftraegeService;
use koinon\lehrauftraege\views\common\LehrauftraegeFormView;
use koinon\lehrauftraege\views\LehrauftraegeGenehmigungView;
use MyMailer;
use PolyForm;

class LehrauftraegeGenehmigungController
{
    private readonly LehrauftraegeRound $LaRoundModel;
    /**
     * @var array<int|string> $prop_round
     */
    private readonly array $prop_round;
    //    /**
    //     * @var array<int|string> $department
    //     */

    //    private array $department;
    //    /**
    //     * @var array<int|string> $confs
    //     */
    //    private readonly array $confs;
    /**
     * @var array<int|string> $vl_type_options
     */
    private readonly array $vl_type_options;
    /**
     * @var array<int|string> $vl_art_options
     */
    private readonly array $vl_art_options;
    /**
     * @var array<int|string> $besoldet_options
     */
    private readonly array $besoldet_options;
    /**
     * @var array<int|string> $renumeration_options
     */
    private readonly array $renumeration_options;
    /**
     * @var array<int|string> $funding_organization_options
     */
    private readonly array $funding_organization_options;
    /**
     * @var array<int|string> $genehmigt_options
     */
    private readonly array $genehmigt_options;
    /**
     * @var array<int|string> $anrede_options
     */
    private readonly array $anrede_options;

    /**
     * @var array<int|string> $bscmsc_options
     */
    private readonly array $bscmsc_options;

    /**
     * @var array<int|string> $yesno_options
     */
    private readonly array $yesno_options;
    /**
     * @var array<int|string> $semester_options
     */
    private readonly array $semester_options;

    //    /**
    //     * @var array<int|string> $round_options
    //     */
    //    private readonly array $round_options;
    /**
     * @var array<int|string> $gender_options
     */
    private readonly array $gender_options;
    private readonly LehrauftraegeService $service;

    /**
     * @param array{post: array<string, string|int>, get?: array<string, string|int>} $request
     * @param array{user_id: int, roles: array<string|int, string>, org: string} $userdata
     */
    /** @phpstan-ignore-next-line */
    public function __construct(
        private readonly LehrauftraegeModel           $model,
        private readonly LehrauftraegeGenehmigungView $view,
        private array                                 $userdata,
        private readonly int                          $time,
        private array                                 $request,
        private readonly string                       $ip,
        private readonly string                       $url_lang,
        private readonly string                       $file_url,
        private readonly string                       $la_dir,
        private readonly string                       $school_short,
        private readonly string                       $js_optional_section,

        //        private readonly string $user_title,
        //        private readonly string                       $url,
        //        private readonly string $url_ftp,
    ) {
        $this->LaRoundModel = new LehrauftraegeRound($this->model->getDb());
        $this->prop_round = $this->LaRoundModel->getLaRoundsByTime($this->time);

        # define options


        //        $this->department = $this->model->getActiveDepartments();
        //        $this->department[-1] = vars('all');

        /* initialize global variable
        * if the value is set in the database, it will be overwritten
        * 0 => mandatory,
        * 1 => optional,
        * 2 => not requested
       */
        //vars
        $this->vl_type_options = LaVlTypes::selections();
        $this->vl_art_options = [-1 => vars('preselect_option'), 1 => vars('compulsory'), 2 => vars('elective_comp'), 3 => vars('elective'), 4 => vars('others')];
        $this->besoldet_options = [-1 => vars('preselect_option'), 1 => vars('paid'), 2 => vars('unpaid')];
        $this->renumeration_options = [-1 => vars('preselect_option'), 1 => vars('yes'), 2 => vars('no')];
        $this->funding_organization_options = [0 => vars('preselect_option'), 1 => vars('chair'), 2 => vars('school'), 3 => vars('tum_field')];
        $this->genehmigt_options = [-1 => vars('No'), 0 => vars('pending2'), 1 => vars('Yes')];
        $this->anrede_options = [null => "", -1 => vars('preselect_option'), 0 => vars('gender_not_defined'), 1 => vars('gender_male'), 2 => vars('gender_female')];
        $this->bscmsc_options = [-1 => vars('preselect_option'), 1 => 'B.Sc.', 2 => 'M.Sc.'];
        $this->yesno_options = [-1 => vars('preselect_option'), 1 => vars('yes'), 2 => vars('no')];
        $this->gender_options = [-1 => vars('preselect_option'), 0 => vars('prefer_not_to_say'), 1 => vars('diverse'), 2 => vars('male'), 3 => vars('female')];
        $this->semester_options = LaSemester::selections();
        $this->service = new LehrauftraegeService($this->model->getDb(), $la_dir);
    }

    public function handleRequest(string $action = 'default', int $id = -1): void
    {
        switch ($action) {
            case 'genehmigung':
                $this->genehmigung();
                break;
            case 'genehmigung_neu':
                $this->addLaRouting();
                break;
            case 'genehmigung_bearbeiten':
                $this->edit($id);
                break;
            case 'genehmigung_loeschen':
                $this->delete($id, 'genehmigung_loeschen');
                break;
            case 'genehmigung_loeschen_vlg':
                $this->delete($id, 'genehmigung_loeschen_vlg');
                break;
            case 'genehmigung_ansicht':
                $this->details($id);
                break;
            case 'genehmigung_ansicht_vlg':
                $this->details_vlg($id);
                break;
            case 'genehmigung_check_dozent_email':
                $this->check_dozent_email();
                break;
            default:
                break;
        }
    }


    private function delete(int $id, string $action): void
    {
        if ($action === 'genehmigung_loeschen') {
            $this->handleDelete(
                $this->model->getLa($id, (int)$this->userdata['org']),
                'genehmigt',
                'loeschen',
                true,
                'lehrauftrag__dozenten'
            );
        } else {
            $this->handleDelete(
                $this->model->getRenewalLaByIdAndChair($id, (int)$this->userdata['org']),
                'vlg_genehmigt',
                'loeschen_vlg',
                false,
                'lehrauftrag__verlaengerung'
            );
        }
    }

    /**
     * @param array<string, mixed>|false $la
     */
    private function handleDelete(array|false $la, string $approvalKey, string $action_str, bool $checkProcessing, string $table): void
    {
        if (!$la) {
            $_SESSION['error'] = vars('database_error');
            redirect($this->url_lang . $this->file_url);
        }
        if (is_array($la) && isset($la[$approvalKey]) && $la[$approvalKey]) {
            $_SESSION['error'] = vars('complete_delete_not_allow');
            redirect($this->url_lang . $this->file_url);
        }
        if ($checkProcessing && is_array($la) && ($la['completed'] || $la['sc_approved'] || $la['formal_approved'])) {
            $_SESSION['error'] = vars('processing_delete_not_allow');
            redirect($this->url_lang . $this->file_url);
        }
        /** @var array<string, mixed> $la */
        $form = $this->view->deleteLaForm($la, $action_str);
        if ($form->isFilled()) {
            $this->model->deleteLa($la['id'], $table);
            $_SESSION['success'] = vars('Lehrauftrag_geloscht');
            redirect($this->url_lang . $this->file_url);
        }
    }

    private function genehmigung(): void
    {
        $approved_la = $this->model->getApprovedLAs($this->userdata['org']);
        $pending_la = $this->model->getPendingLAs($this->userdata['org']);
        $denied_la = $this->model->getDeniedLAs($this->userdata['org']);
        $approved_vlg = $this->model->getApprovedVLGs($this->userdata['org']);
        $pending_vlg = $this->model->getPendingVLGs($this->userdata['org']);
        $denied_vlg = $this->model->getDeniedVLGs($this->userdata['org']);
        $this->view->genehmigung($approved_la, $pending_la, $denied_la, $approved_vlg, $pending_vlg, $denied_vlg, $this->prop_round);
    }

    /**
     * Process and validate external lecturer data from request
     *
     * @param array{post: array<string, mixed>} $request Request data
     * @return array<string, mixed> Processed lecturer data
     */
    private function processExternalLecturerData(array $request): array
    {
        $post = $request['post'];
        $expected_fields = [
            'gender',
            'titel',
            'first_name',
            'family_name',
            'date_of_birth',
            'private_email',
            'tum_email',
            'tum_affiliation',
            'tum_status',
            'tum_experience',
            'teaching_experience',
            'teaching_load',
            'additional_sws',
            'titel_course'

        ];
        foreach ($expected_fields as $field) {
            $post[$field] ??= '';
        }

        $date_of_birth = null;
        if (!empty($post['date_of_birth'])) {
            $d = \DateTime::createFromFormat('d.m.Y', $post['date_of_birth']);
            if ($d !== false) {
                $date_of_birth = $d->format('Y-m-d');
            } else {
                $d = \DateTime::createFromFormat('Y-m-d', $post['date_of_birth']);
                if ($d !== false) {
                    $date_of_birth = $d->format('Y-m-d');
                }
            }
        }

        $data = [
            'gender' => $post['gender'],
            'titel' => $post['titel'],
            'first_name' => $post['first_name'],
            'family_name' => $post['family_name'],
            'date_of_birth' => $date_of_birth,
            'private_email' => $post['private_email'],
            'tum_email' => str_replace("@mytum.de", '', $post['tum_email']),
            'tum_affiliation' => $post['tum_affiliation'],
            'tum_status' => $post['tum_status'],
            'tum_experience' => $post['tum_experience'],
            'lehrerfahrung' => $post['teaching_experience'],
            'teaching_load' => $post['teaching_load'],
            'additional_sws' => $post['additional_sws'],
            'titel_course' => $post['titel_course'],
        ];
        return $data;
    }

    private function addLaRouting(): void
    {
        if (!isset($this->request['db']['step'])) {
            $_SESSION['error'] = vars('error');
            redirect($this->url_lang . $this->file_url);
        }
        $edit_la_id = (isset($this->request['db']['id']) and !empty($this->request['db']['id'])) ? (int)$this->request['db']['id'] : null;
        if (!$edit_la_id && $this->request['db']['step'] != 'course') { // only course step can have no id while creating la
            redirect($this->url_lang . 'error/403');
        }
        $la = $edit_la_id ? Lehrauftraege::byId($edit_la_id) : null;

        //$fields	= ['application_round', 'module_number','approvalReason', 'fachsemester', 'sdg', 'lv_number', 'semester', 'studiengangs', 'abschluss', 'lehrveranstaltung', 'lehrveranstaltung_teilnehmer', 'course_format', 'course_type', 'dauer_h', 'lv_dauer', 'lv_besoldung', 'lv_funding_organization_options', 'lv_initiative', 'lv_kostenstelle', 'lv_fonds', 'lv_hourly_rate', 'lv_nonstandard_rate_reason' ,'titel', 'anrede', 'nachname', 'vorname', 'email', 'block', 'credits', 'lehrerfahrung', 'tum_lehrerfahrung', 'lehrdeputate_erf', 'weitere_la', 'bestaetigung'];
        $fields = ['lv_besoldung', 'lv_funding_organization_options', 'lv_initiative', 'lv_kostenstelle', 'lv_fonds', 'lv_hourly_rate', 'lv_nonstandard_rate_reason', 'titel', 'anrede', 'nachname', 'vorname', 'email', 'credits', 'lehrerfahrung', 'tum_lehrerfahrung', 'lehrdeputate_erf', 'bestaetigung'];
        foreach ($fields as $tmp_arr) {
            $this->request['post'][$tmp_arr] ??= '';
        }


        $lehrauftraege_forms = new LehrauftraegeFormView(
            $this->view->getUrl(),
            $this->view->getUrlLang(),
            $this->view->getFileUrl(),
        );
        $userSchool = School::byChairId($this->userdata['org']);
        if (!$userSchool) {
            $_SESSION['error'] = vars('db_error');
            redirect($this->url_lang . $this->file_url);
        }
        /** @var School $userSchool */
        $confs = $this->model->getConfig($userSchool->id);
        switch ($this->request['db']['step']) {
            case 'course':
                $confs_course = array_column($confs, 'value', 'config');
                $round_options = $this->model->getRoundOptions($this->time, $userSchool->id);
                $studiengangOutUserSchool = $this->model->getActiveStudiengangExceptOneSchoolId($userSchool->id);
                $studiengangByUserSchool = $this->model->getActiveStudiengangBySchoolId($userSchool->id);
                $courseTypes = [-1 => vars('preselect_option')] + CourseType::selection();
                $courseFormats = [-1 => vars('preselect_option'), 1 => vars('compulsory'), 2 => vars('elective_comp'), 3 => vars('elective'), 4 => vars('others')];

                if ($confs_course['no_study_program'] == 1) {
                    $studiengangOutUserSchool = [-1 => vars('no_study_program')] + $studiengangOutUserSchool;
                    $studiengangByUserSchool = [-1 => vars('no_study_program')] + $studiengangByUserSchool;
                }
                $sdgs = $this->model->getSDGs();
                $approvalReasons = [-1 => vars('preselect_option'), 1 => vars('approvalReasonNoStaff'), 2 => vars('approvalReasonNeedExpert')];

                $form = $lehrauftraege_forms->renderLaCreationCourse(
                    form: new PolyForm(),
                    request: $this->request,
                    round_options: $round_options,
                    studiengangOutUserSchool: $studiengangOutUserSchool,
                    studiengangByUserSchool: $studiengangByUserSchool,
                    courseTypes: $courseTypes,
                    courseFormats: $courseFormats,
                    yesno_options: $this->yesno_options,
                    sdgs: $sdgs,
                    approvalReasons: $approvalReasons,
                    configs: $confs_course,
                    la: $la
                );

                if ($form->isFilled()) {
                    /** @var array{username: string, org: string, id: int} $userData */
                    $userData = $this->userdata;
                    if ($edit_la_id) {
                        $result = $this->model->editCourseLa($this->request['db'], $userData, $this->time, $this->ip, $edit_la_id);
                        $id = $edit_la_id;
                        $result ? $_SESSION['success'] = vars('success') : $_SESSION['error'] = vars('db_error');
                    } else {
                        $id = $this->model->addCourseLa($this->request['db'], $userData, $this->time, $this->ip);
                        $new_id = str_pad((string)$id, 3, '0', STR_PAD_LEFT);
                        $_SESSION['new_id'] = $id;
                        $new_id = $this->school_short . '-LA-' . $new_id;
                        $_SESSION['success'] = vars('antrag_1') . $new_id; //.vars('antrag_2');
                    }
                    redirect($this->url_lang . $this->file_url . 'Neu/Finance/' . $id);
                }
                break;
            case 'finance':
                if (!$la) {
                    $_SESSION['error'] = vars('error');
                    redirect($this->url_lang . $this->file_url);
                    return;
                }
                /** @var Lehrauftraege $la */
                $confs_course = array_column($confs, 'value', 'config');
                $round_id = $la->round_id;
                $semester_data = $this->model->getPropRound($round_id);
                $predefined_semester_data = $semester_data['predefined_semester'];
                $semester_data = $this->model->getSemesterDetailsFinanceLA($predefined_semester_data);
                $tumonline_semester_abbrev = $semester_data['tumonline_semester'] === 's' ? 14 : 17;

                $form = $lehrauftraege_forms->renderFinanceForm(
                    form: new PolyForm(),
                    renumeration_options: $this->renumeration_options,
                    funding_organization_options: $this->funding_organization_options,
                    js_optional_section: $this->js_optional_section,
                    request: $this->request,
                    tumonline_semester_abbrev: $tumonline_semester_abbrev,
                    configs: $confs_course,
                    la: $la
                );
                if ($form->isFilled()) {
                    $this->model->addFinanceLA($this->request, $la->id, $this->userdata['org'], $this->userdata['id']);
                    $new_id = $this->school_short . '-LA-' . $la->id;
                    $_SESSION['success'] = vars('finance_1') . $new_id . vars('finance_2');
                    redirect($this->url_lang . $this->file_url . 'Neu/Lecturer/' . $la->id);
                }
                break;
            case 'lecturer':
                if (!$la) {
                    $_SESSION['error'] = vars('error');
                    redirect($this->url_lang . $this->file_url);
                    return;
                }
                /** @var Lehrauftraege $la */
                $course_id = $la->id;
                if (!$course_id) {
                    $_SESSION['error'] = vars('error');
                    redirect($this->url_lang . $this->file_url);
                }
                $semester_data = $this->model->getPropRound($la->round_id);
                $predefined_semester_data = $semester_data['predefined_semester'];

                $dozent_arr = ($la->dozent_id ?? null) ? $this->model->getDozentById($la->dozent_id) : null;
                $getlecturerTeachingContent = $this->model->getCurrentLecturerTeachingContext($la->dozent_id, $predefined_semester_data);
                $form_dozent = null;
                $form_dozent = (object)[];
                if ($dozent_arr) {
                    $form_dozent = (object)[
                        'tum_affiliation' => $dozent_arr['tum_affiliation'] ?? 2, // tinyint 1/2
                        'tum_email' => $dozent_arr['tum_username'] ? $dozent_arr['tum_username'] . '@mytum.de' : '',
                        'tum_status' => $dozent_arr['tum_previously'] ?? '',
                        'tum_experience' => $dozent_arr['tum_lehrerfahrung'] ?? '',
                        'private_email' => $dozent_arr['private_email'] ?? '',
                        'titel' => $dozent_arr['dozent_titel'] ?? '',
                        'first_name' => $dozent_arr['dozent_personal_name'] ?? '',
                        'family_name' => $dozent_arr['dozent_family_name'] ?? '',
                        'date_of_birth' => $dozent_arr['dozent_birth_date'] ?? '',
                        'teaching_experience' => $dozent_arr['lehrerfahrung'] ?? '',
                        'gender' => $dozent_arr['dozent_gender'] ?? '',
                        'teaching_load' => $dozent_arr['lehrdeputate_erf'] ?? '',
                        'additional_sws' => $getlecturerTeachingContent['sws_additional_bavaria'] ?? '',
                        'titel_course' => $dozent_arr['titel_course'] ?? '',
                        'current_citizenships' => $this->model->getCurrentCitizenships($la->dozent_id),
                    ];
                }
                $gender_options = array_combine(
                    array_map('strval', array_keys($this->gender_options)),
                    $this->gender_options
                );
                $form = $lehrauftraege_forms->renderExLecturerForm(
                    form: new PolyForm(),
                    request: $this->request,
                    yesno_options: $this->yesno_options,
                    gender_options: $gender_options,
                    la: $la,
                    dozent: $form_dozent,
                    country_options: array_column(
                        $this->model->getCountries(basename($this->url_lang)),
                        'name',
                        'ccn3'
                    )
                );

                if ($form->isFilled()) {
                    $current_citizenships = $this->request['post']['current_citizenships'] ?? [];
                    if (!isset($this->request['post']['date_of_birth']) || $this->request['post']['date_of_birth'] === '') {
                        $this->request['post']['date_of_birth'] = null;
                    }

                    $lecturerData = $this->processExternalLecturerData($this->request);
                    $dozent_id = $la->dozent_id ?? null;
                    $tumusername = preg_replace('/@.*/', '', (string)$this->request['post']['tum_email']);
                    $checkDozentUsernameAndRoundId = $this->model->checkDozentByTUMUsernameAndRoundID((string)$tumusername, $la->round_id);
                    if ($checkDozentUsernameAndRoundId) {
                        // UPDATE
                        $result = $this->model->updateExternalLecturer($lecturerData, $course_id, $checkDozentUsernameAndRoundId['dozent_id'], $predefined_semester_data);
                        $this->model->saveCurrentCitizenships($checkDozentUsernameAndRoundId['dozent_id'], $current_citizenships);
                        $formatted_id = $this->school_short . '-EL-' . str_pad((string)$dozent_id, 3, '0', STR_PAD_LEFT);
                        if ($result) {
                            $_SESSION['success'] = vars('external_lecturer_updated_1') . $formatted_id . vars('external_lecturer_updated_2');
                        } else {
                            $_SESSION['error'] = vars('db_error');
                        }
                    } else {
                        $dozent_id = $this->model->addExternalLecturer($lecturerData, $course_id, $predefined_semester_data);
                        $this->model->saveCurrentCitizenships((int)$dozent_id, $current_citizenships);

                        $formatted_id = $this->school_short . '-EL-' . str_pad((string)$dozent_id, 3, '0', STR_PAD_LEFT);
                        $_SESSION['success'] = vars('external_lecturer_added_1') . $formatted_id . vars('external_lecturer_added_2');
                    }
                    redirect($this->url_lang . $this->file_url . 'Neu/Documents/' . $la->id);
                }
                break;
            case 'documents':
                // if switch between forms clear files from session
                if (empty($_POST) && isset($_SESSION['uploaded_files'])) {
                    unset($_SESSION['uploaded_files']);
                }
                $all_files = $this->model->getFilesConfig();
                /** @var Lehrauftraege $la */
                $dozent = Dozent::byId($la->dozent_id);

                $form = $lehrauftraege_forms->renderLaDocs(new PolyForm(), $la, array_column($confs, 'value', 'config'), all_files: $all_files, dozent: $dozent);
                if ($form->isFilled()) {
                    $newfiles = [];
                    $service = new LehrauftraegeService($this->model->getDb(), $this->la_dir);
                    foreach ($all_files as $individual_file) {
                        if ($lehrauftraege_forms->shouldSkipFileBasedOnTumStatus($individual_file['type'], $dozent)) {
                            continue;
                        }
                        $sessionFilePath = $_SESSION['uploaded_files'][$individual_file['type']]['path'] ?? null;
                        if ($sessionFilePath && file_exists($sessionFilePath)) {
                            $result = $service->uploadFileToFolder(
                                $la->dozent_id,
                                $la->round_id,
                                $la->id,
                                $individual_file,
                                $sessionFilePath
                            );
                            if ($result) {
                                $newfiles[] = $individual_file['id'];
                                unset($_SESSION['uploaded_files'][$individual_file['type']]);
                            } else {
                                $_SESSION['error'] .= vars('error_uploading_file') . ' ' . $individual_file['type'] . '</br>';
                            }
                        }
                    }

                    $result = $service->updateFilesForLaDb($la->id, array_values($la->files), $newfiles);
                    if (!$result) {
                        $_SESSION['error'] = vars('db_error');
                        redirect($this->url_lang . $this->file_url);
                    }
                    $result = $this->model->updateLaStatus($la->id, LaStatus::FIRST_SUBMISSION);
                    if (!$result) {
                        $_SESSION['error'] = vars('db_error');
                        redirect($this->url_lang . $this->file_url);
                    }
                    $new_id = str_pad((string)$la->id, 3, '0', STR_PAD_LEFT); //new id has leading zeros and is always 3 digits long
                    $formatted_id = $this->school_short . '-LA-' . $new_id;

                    #MESSAGE TO ADMINISTRATION
                    (new LehrauftraegeNewVerwaltungMail($dozent, $la->id, $formatted_id, $this->model->getLAContactEmail()))->send();

                    //TODO: do with lukas email approach
                    /*      $msg = require_once $this->url_ftp.'content/lehrauftrag_neu_verwaltung.php';
                          $msg_title = 'Neuer Lehrauftrag #' . $formatted_id;
                          $mailSuccess = $mail->sendMyMail();
                    $mail = new MyMailer($msg, $msg_title, $this->model->getLAContactEmail());

                          if ($this->request['db']['tum_lehrerfahrung'] == 1) {
                              #MESSAGE TO USER(who teach in last 2 semster)
                              $msg_user = require_once __DIR__.'/../../content/lehrauftrag_neu_old_user.php';
                              $msg_title_user = 'Neuer Lehrauftrag #' . $formatted_id;
                              $msg_recipient_user = $this->userdata['username'].'@mytum.de';
                              $mailSuccess_user = MyMailer::simpleSendMail($msg_user, $msg_title_user, $msg_recipient_user);
                          } else {
                              #MESSAGE TO USER
                              $msg_user = require_once __DIR__.'/../../content/lehrauftrag_neu_user.php';
                              $msg_title_user = 'Neuer Lehrauftrag #' . $formatted_id;
                              $msg_recipient_user = $this->userdata['username'].'@mytum.de';
                              $mailSuccess_user = MyMailer::simpleSendMail($msg_user, $msg_title_user, $msg_recipient_user);
                          }
                          if ((!$mailSuccess) or (!$mailSuccess_user)) {
                              $_SESSION['error'] = MyMailer::$errorqueue;
                          } else {
                              $_SESSION['success'] = (isset($_SESSION['success']) ? $_SESSION['success'] . ' ' : '') . vars('mail_sent');
                          }*/
                    $_SESSION['success'] = (isset($_SESSION['success']) ? $_SESSION['success'] . ' ' : '') . vars('la_success_session');
                    redirect($this->url_lang . $this->file_url);
                }
                break;
        }
    }

    public function edit(int $id): void
    {
        $la_edit_data = $this->model->getLAsNotGenehmigt($id, $this->userdata['org']);
        if (!$la_edit_data) {
            $_SESSION['error'] = vars('err_no_suitable_entry');
            redirect($this->url_lang . $this->file_url);
        }
        $all_files = $this->model->getFilesConfig();
        if ($la_edit_data['files']) {
            $la_edit_data['files'] = explode(',', (string)$la_edit_data['files']);
        } else {
            $la_edit_data['files'] = [];
        }
        // if switch between forms clear files from session
        if (empty($_POST) && isset($_SESSION['uploaded_files'])) {
            unset($_SESSION['uploaded_files']);
        }
        $userSchool = School::byChairId($this->userdata['org']);
        if (!$userSchool) {
            $_SESSION['error'] = vars('db_error');
            redirect($this->url_lang . $this->file_url);
        }
        assert($userSchool instanceof School);
        $round_options = $this->model->getRoundOptions($this->time, $userSchool->id);
        $confs = $this->model->getConfig($userSchool->id);
        $studiengang = $this->model->getActiveStudiengang();
        $form = $this->view->edit_form(
            new PolyForm(),
            $id,
            $this->request,
            $all_files,
            $round_options,
            $la_edit_data,
            $studiengang,
            $this->bscmsc_options,
            $this->vl_type_options,
            $this->vl_art_options,
            $this->besoldet_options,
            $this->renumeration_options,
            $this->funding_organization_options,
            $this->js_optional_section,
            $this->semester_options,
            $this->yesno_options,
            $this->anrede_options,
            (string)$confs['bestaetigung_genehmigung_required'],
            (string)$confs['rem_justification_required'],
            (string)$confs['justification_compulsory_required'],
            (string)$confs['modul_upload_required'],
            (string)$confs['publication_list_required']
        );
        if ($form->isFilled()) {
            $fachsemester = $this->request['post']['fachsemester'];
            $completed = 0;
            if ($confs['bestaetigung_genehmigung_required']) {
                if (isset($this->request['post']['completed']) and isset($this->request['post']['completed'][0])) {
                    $completed = 1;
                }
            } else {
                $completed = 1;
            }
            if ($this->request['post']['fachsemester'] === '') {
                $fachsemester = 0;
            } elseif (filter_var($this->request['post']['fachsemester'], FILTER_VALIDATE_INT) !== false) {
                $fachsemester = (int)$this->request['post']['fachsemester'];
            }

            if (empty($this->request['post']['weitere_la'])) {
                $this->request['post']['weitere_la'] = 0;
            }


            if (isset($this->request['post']['tum_lehrerfahrung']) and $this->request['post']['tum_lehrerfahrung'] == '1') {
                //fetch data if email is tum
                if (function_exists('get_tum_credentials')) {
                    $lecturerdata = get_tum_credentials($this->request['post']['email']);
                    if ($lecturerdata) {
                        $this->request['db']['titel'] = $lecturerdata['title'];
                        $this->request['db']['nachname'] = $lecturerdata['lastname'];
                        $this->request['db']['vorname'] = $lecturerdata['firstname'];
                        $this->request['db']['lehrerfahrung'] = 1;
                        $this->request['db']['tum_lehrerfahrung'] = 1;
                    }
                } else {
                    $lecturerdata = null; // or handle error
                }
            }
            $old_data = $this->model->getLA2($id);
            $changes = [];
            $changes_de = [];
            $fields_updated = [];
            $fields_updated_de = [];
            $fields_to_compare = [ // post -> db
                'application_round' => 'round_id',
                'module_number' => 'modul_nr',
                'lv_number' => 'tumonlinelv',
                'fachsemester' => 'fachsemester',
                'semester' => 'semester',
                'studiengang' => 'studiengang_id',
                'abschluss' => 'bsc_msc',
                'finanzierung' => 'finanzierung',
                'lehrveranstaltung' => 'veranstaltung',
                'lv_type' => 'type',
                'lv_art' => 'art',
                'lv_dauer' => 'dauer_h',
                'lv_besoldung' => 'besoldet',
                'block' => 'block',
                'credits' => 'credits',
                'lehrerfahrung' => 'lehrerfahrung',
                'tum_lehrerfahrung' => 'tum_lehrerfahrung',
                'lehrdeputate_erf' => 'lehrdeputate_erf',
                'weitere_la' => 'weitere_la',
                'anrede' => 'dozent_anrede',
                'titel' => 'dozent_titel',
                'nachname' => 'dozent_name',
                'vorname' => 'dozent_vorname',
                'email' => 'dozent_mail'
            ];

            foreach ($fields_to_compare as $post_field => $db_field) {
                $old_value = !empty($old_data[$db_field]) ? $old_data[$db_field] : 'empty';
                $new_value = !empty($this->request['db'][$post_field]) ? $this->request['db'][$post_field] : 'empty';
                if ($old_value != $new_value) {
                    $fields_updated[] = "$post_field | Old: $old_value | New: $new_value";
                    $fields_updated_de[] = "$post_field | Alt: $old_value | Neu: $new_value";
                }
            }
            if (count($fields_updated) > 0) {
                $changes[] = "Updates were made for the fields: " . implode("; ", $fields_updated);
                $changes_de[] = "Aktualisierungen wurden für die Felder vorgenommen: " . implode("; ", $fields_updated_de);
            }

            if (count($changes) > 0) {
                $action_log = implode("; ", $changes);
                $action_log_de = implode("; ", $changes_de);
                $username = $this->userdata['username'];
                $timestamp = time();
                $this->model->addLALog($id, $action_log, $action_log_de, $username, (string)$timestamp, $this->ip);
            }
            $dozent_id = $this->model->updateLA($id, $this->userdata['org'], $this->request, $fachsemester, $this->userdata['id']);

            $newfiles = [];
            foreach ($all_files as $individual_file) {
                $sessionFilePath = $_SESSION['uploaded_files'][$individual_file['type']]['path'] ?? null;

                if ($sessionFilePath && file_exists($sessionFilePath)) {
                    $result = $this->service->uploadFileToFolder(
                        $dozent_id,
                        $la_edit_data['round_id'],
                        $la_edit_data['id'],
                        $individual_file,
                        $sessionFilePath
                    );
                    if ($result) {
                        $newfiles[] = $individual_file['id'];
                        unset($_SESSION['uploaded_files'][$individual_file['type']]);
                    } else {
                        $_SESSION['error'] .= vars('error_uploading_file') . ' ' . $individual_file['type'] . '</br>';
                    }
                }
            }
            $this->service->updateFilesForLaDb($la_edit_data['id'], $la_edit_data['files'], $newfiles);


            if ($completed == 1) {
                //fetching current max id from db and increment it for the next email id
                $max_id = $this->model->getMaxIdLA();
                $new_id = $max_id;
                $new_id = str_pad((string)$max_id, 3, '0', STR_PAD_LEFT); //new id has leading zeros and is always 3 digits long
                $formatted_id = $this->school_short . '-LA-' . $new_id;

                #MESSAGE TO ADMINISTRATION
                $msg = require_once __DIR__ . '/../../content/lehrauftrag_neu_verwaltung.php';
                $msg_title = 'Neuer Lehrauftrag #' . $formatted_id;
                $mail = new MyMailer($msg, $msg_title, $this->model->getLAContactEmail());
                $mailSuccess = $mail->sendMyMail();
                if ($this->request['db']['tum_lehrerfahrung'] == 1) {
                    #MESSAGE TO USER(who teach in last 2 semster)
                    $msg_user = require_once __DIR__ . '/../../content/lehrauftrag_neu_old_user.php';
                    $msg_title_user = 'Neuer Lehrauftrag #' . $formatted_id;
                    $msg_recipient_user = $this->userdata['username'] . '@mytum.de';
                    $mailSuccess_user = MyMailer::simpleSendMail($msg_user, $msg_title_user, $msg_recipient_user);
                } else {
                    #MESSAGE TO USER
                    $msg_user = require_once __DIR__ . '/../../content/lehrauftrag_neu_user.php';
                    $msg_title_user = 'Neuer Lehrauftrag #' . $formatted_id;
                    $msg_recipient_user = $this->userdata['username'] . '@mytum.de';
                    $mailSuccess_user = MyMailer::simpleSendMail($msg_user, $msg_title_user, $msg_recipient_user);
                }
                if ((!$mailSuccess) or (!$mailSuccess_user)) {
                    $_SESSION['error'] = MyMailer::$errorqueue;
                } else {
                    $_SESSION['success'] = (isset($_SESSION['success']) ? $_SESSION['success'] . ' ' : '') . vars('mail_sent');
                }
            }
            $_SESSION['success'] = (isset($_SESSION['success']) ? $_SESSION['success'] . ' ' : '') . vars('la_success_session');
            redirect($this->url_lang . $this->file_url);
        }
    }

    private function details(int $id): void
    {
        if ($la = $this->model->getLaByChair($id, $this->userdata['org'])) {
            $all_files = $this->model->getFilesConfig();
            $this->view->details($la, $this->yesno_options + [0 => 'n/a'], $this->school_short, $this->bscmsc_options, $this->vl_art_options, $this->besoldet_options, $this->semester_options, $this->genehmigt_options, $this->anrede_options, $this->funding_organization_options, $all_files);
        } else {
            unset($_GET['show_details']);
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        }
    }

    private function details_vlg(int $id): void
    {
        if ($ver = $this->model->getVlgByChair($id, $this->userdata['org'])) {
            $this->view->details_vlg($ver, $this->yesno_options + [0 => 'n/a'], $this->school_short, $this->bscmsc_options, $this->vl_art_options, $this->besoldet_options, $this->semester_options, $this->genehmigt_options, $this->anrede_options);
        } else {
            unset($_GET['show_details_vlg']);
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        }
    }

    private function check_dozent_email(): void
    {
        $round_id = $this->request['post']['roundId'];
        $fetch_dozent_email = !empty($this->request['post']['fetch_dozent_email']) ?
            $this->request['post']['fetch_dozent_email'] : $this->request['post']['data_dozent'];
        $fetch_dozent_email = preg_replace('/@.*/', '', (string)$fetch_dozent_email);
        $fetch = $this->model->checkDozentByTUMUsernameAndRoundID((string)$fetch_dozent_email, $round_id);
        if ($fetch) {
            $totalSWS = 0;
            $semester_data = $this->model->getPropRound($round_id);
            $predefined_semester_data = $semester_data['predefined_semester'];
            $la_data = $this->model->checkDozentEmailforAdditionalSWS($fetch['dozent_id'], $predefined_semester_data);
            if ($la_data) {
                $getAllLAhavingTUMUsername = $this->model->getAllLAhavingTUMUsername($fetch['dozent_id']);
                if (is_array($getAllLAhavingTUMUsername)) {
                    foreach ($getAllLAhavingTUMUsername as $entry) {
                        // Ensure 'sws' key exists and is numeric
                        if (isset($entry['sws']) && is_numeric($entry['sws'])) {
                            $totalSWS += (int)$entry['sws'];
                        }
                    }
                }
                $result = [
                    'sws_additional_bavaria' => $la_data['sws_additional_bavaria'] ?? '',
                    'totalSWS' => $totalSWS
                ];
                echo json_encode($result);
            }
        }
    }
}