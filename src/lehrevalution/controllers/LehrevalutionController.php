<?php

namespace koinon\lehrevalution\controllers;

use koinon\lehrevalution\models\LehrevalutionModel;
use koinon\lehrevalution\views\LehrevalutionView;
use PolyForm;
use DateTime;

class LehrevalutionController
{
    private int $getRound;
    /** @var array<int, string> */
    private array $round;
    /**
     * @var array<int, array{
     *     sorted_name: string,
     *     timelimit: int
     * }>
     */
    private array $evaRound = [];
    //    /**
    //     * @var array<int, array{
    //     *     id: int,
    //     *     name: string,
    //     *     short: string
    //     * }>
    //     */
    //    private $fetchStudiengangs;
    /**
     * @var array<int, string>
     */
    private $getVlTypeOptions;
    /**
     * @var array<string, string>
     */
    private $fetchTumoToEvaMapping;
    /**
     * @param string $orgId
     * @var (array{lrz: int, tumonline_orgid: string|null})
     */
    private $fetchChairDetailsByOrg;
    /**
     * @var array<int, array{
     *       id: int,
     *       name: string,
     *       sorted_name: string,
     *       timelimit: int,
     *       individual_times: bool,
     *       eva_start: DateTime,
     *       eva_end: DateTime,
     *   }>
     */
    private $fetchPropRoundResult;

    /**
     * @param array<string, mixed> $userdata
     * @param array<string, mixed> $request
     */
    public function __construct(private readonly LehrevalutionModel $model, private readonly LehrevalutionView $view, private readonly array $userdata, private readonly int $currentTime, array $request)
    {
        $this->loadData($request);
    }
    /**
     * @param array<string, mixed> $request
     */
    public function selectEvaluationRound($request): void
    {

        $roundData = $this->model->getEvaluationRounds();

        $round = $roundData['round'];
        $evaround = $roundData['evaround'];
        $round_max = $roundData['round_max'];

        // Determine the selected round
        $get_round = isset($request['get']['r']) ? (int)$request['get']['r'] : '';
        if (isset($round[$get_round])) {
            $selected_round = $get_round;
            $_SESSION['eva_roundselect'] = $selected_round;
        } elseif (isset($request['sess']['eva_roundselect'])) {
            $selected_round = $request['sess']['eva_roundselect'];
        } else {
            $selected_round = $round_max['id'];
        }
        $this->round = $round;
        $this->evaRound = $evaround;
        $this->getRound = $selected_round;

    }
    /**
     * @param array<string, mixed> $request
     */
    public function loadData(array $request): void
    {
        $result = $this->model->getVlTypeOptions();
        // Initialize the associative array with a default preselect option
        $vl_type_options = [-1 => vars('preselect_option')];

        $rawLang = $request['post']['language_h'] ?? $request['db']['language'] ?? 'de';
        $language = strtolower(trim((string)$rawLang)) === 'en' ? 'EN' : 'DE';

        foreach ($result as $row) {
            $label = ($language === 'EN' && !empty($row['art_en'])) ? $row['art_en'] : $row['name'];
            $vl_type_options[$row['eva_id']] = $label;
        }
        $this->getVlTypeOptions = $vl_type_options;
        $this->fetchTumoToEvaMapping = $this->model->getTumoToEvaMapping();
        $this->fetchChairDetailsByOrg = $this->model->getChairDetailsByOrg($this->userdata['org']);
        $this->fetchPropRoundResult = $this->model->getActiveEvaluationRounds($this->currentTime);
        //        $this->fetchStudiengangs = $this->model->getActiveStudiengangs();
        $this->selectEvaluationRound($request);
    }

    public function handleRequest(): void
    {
        global $request;
        if (isset($request['get']['del'])) {

            $this->delete();
        } elseif (isset($request['get']['edit_new'])) {
            $this->edit_new();
        } elseif (isset($request['get']['edit'])) {
            $this->edit();
        } else {
            $this->overview();
        }

    }

    public function delete(): void
    {
        global $file_url, $url_lang, $url_ftp, $request;
        if (isset($request['post']['deleted'])) {
            $this->model->delete($request['db']['del'], $this->userdata['org']);
            $this->view->deletSuccess($url_lang, $file_url);

        }
        if (!isset($request['post']['deleted'])) {
            $vl_type_options = $this->getVlTypeOptions;

            $eva_req = $this->model->getEvaReq($request['db']['del'], $this->userdata['org']);
            $this->view->delete($eva_req, $vl_type_options, $url_lang, $file_url, $url_ftp);

        }

    }

    public function edit_new(): void
    {
        global $url_ftp, $url_lang, $file_url, $request;
        if (count($this->fetchPropRoundResult) == 0) {
            $this->view->noEvalRound($url_ftp);
        } else {
            $urlImport = "https://campus.tum.de/tumonlinej/ws/webservice_v1.0/cdm/organization/courses/xml?token=" . TUMONLINE_WEBSERVICE_TOKEN . "&orgUnitID=" . $this->fetchChairDetailsByOrg['tumonline_orgid'] . "&teachingTerm=";
            $courselist = [];
            $xml = simplexml_load_file($urlImport . $request['db']['semester_type']);
            if ($xml === false) {
                // Handle the XML loading error
                echo 'Failed to load TUMOnline course data.';
                return;
            }
            $k = 0;
            foreach ($xml->orgUnit as $orgUnit) {
                foreach ($orgUnit->course as $course) {
                    if ((int)$course->courseCode > 0 and isset($course->contacts->person->personID)) {
                        $k++;
                        $i = (string)$course->courseCode;
                        $courselist[$i]['intid'] = $k;
                        $courselist[$i]['coursename'] = (string)$course->courseName->text;
                        $courselist[$i]['chair'] = (string)$orgUnit->orgUnitCode;
                        $courselist[$i]['chairname'] = (string)$orgUnit->orgUnitName->text;
                        $courselist[$i]['type_TO'] = (string)$course->teachingActivity->teachingActivityID;

                        $j = 0;
                        foreach ($course->contacts->person as $person) {
                            $courselist[$i]['person'][$j]['contact_title'] = (string)$person->title->text;
                            $courselist[$i]['person'][$j]['contact_given'] = (string)$person->name->given;
                            $courselist[$i]['person'][$j]['contact_family'] = (string)$person->name->family;
                            $courselist[$i]['person'][$j]['contactid'] = (string)$person->personID;
                            $j++;
                        }

                        $type[$i] = (string)$course->teachingActivity->teachingActivityID;
                        $courselist[$i]['type'] = $this->fetchTumoToEvaMapping[$type[$i]] ?? $type[$i];
                    }
                }
            }

            if (!isset($request['post']['submit'])) {
                $this->view->evalRound($url_ftp, $url_lang, $file_url, $request, $courselist, );

            }
        }


    }

    public function edit(): void
    {
        global $url_ftp, $url_lang, $file_url, $request;

        if (count($this->fetchPropRoundResult) == 0) {

            $this->view->noEvalRound($url_ftp);
        } else {
            /* PREPARE FIELDS */
            $fields = ['imported', 'type', 'studiengang', 'abschluss', 'veranstaltung', 'lehrveranstaltung_teilnehmer', 'vl_type', 'tumonlinelv', 'dozent_mail', 'dozent_titel', 'dozent2_mail', 'dozent2_titel', 'dozent3_mail', 'dozent3_titel', 'dozent4_mail', 'dozent4_titel', 'dozent5_mail', 'dozent5_titel', 'comment', 'evaluation_date', 'evaluation_time', 'fixed_places', 'fixed_places_number'];
            foreach ($fields as $tmp_arr) {
                $request['post'][$tmp_arr] ??= '';
                $repair[$tmp_arr] = false;
            }

            $eva_id = max((int)$request['db']['edit'], 0);
            $eva = [];

            if ($eva_id == 0) {
                if ($this->getRound > 0) {
                    foreach ($fields as $tmp_arr) {
                        $eva[$tmp_arr] = $request['post'][$tmp_arr] ?? '';
                    }
                    $eva['round_id'] = $this->getRound;
                }
            } else {

                $eva = $this->model->getEvaluationVeranstaltung($eva_id, $this->userdata['org']);

                if ($eva === null) {
                    $_SESSION['error'] = vars('not_found');
                    redirect($url_lang . $file_url);
                    return;
                }


                if (!isset($eva['round_id']) || !is_int($eva['round_id'])) {
                    $_SESSION['error'] = vars('not_found');
                    redirect($url_lang . $file_url);
                    return;
                }

                // Check if round exists and validate timelimit
                if (!isset($this->evaRound[$eva['round_id']])) {
                    $_SESSION['error'] = vars('not_found');
                    redirect($url_lang . $file_url);
                    return;
                }

                $timelimit = $this->evaRound[$eva['round_id']]['timelimit'];
                if ($timelimit < $this->currentTime) {
                    $_SESSION['error'] = vars('not_found');
                    redirect($url_lang . $file_url);
                    return;
                }
            }

            if (($this->getRound > 0 and $eva_id == 0) or $eva_id > 0) {
                if (!isset($this->fetchPropRoundResult[$eva['round_id']])) {

                    $this->view->noEvalRound($url_ftp);
                }
                $edit_form = new PolyForm();
                $edit_form->initialize($url_lang . $file_url . 'bearbeiten/' . $request['db']['edit'] . '/?r=' . $eva['round_id'], 'edited');

                //Validation Functions
                $veranstaltung_validation = fn ($value) => empty($value) ? vars('enter_valid_data') : 0;

                $vl_type_validation = fn ($value) => empty($value) || !array_key_exists($value, $this->getVlTypeOptions)
                    ? vars('invalid_option')
                    : 0;

                $dozent_validation = fn ($value) => empty($value)
                    ? vars('required')
                    : (get_tum_credentials($value) ? 0 : vars('enter_valid_email'));

                $dozent_optional_validation = fn ($value) => empty($value) || get_tum_credentials($value)
                    ? 0
                    : vars('enter_valid_email');

                $email_validation = function ($value) {
                    if (empty($value)) {
                        return vars('required');
                    }
                    if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                        return vars('error_invalid_email');
                    }
                    if (!get_tum_credentials($value)) {
                        return vars('error_email_not_found');
                    }
                    return 0;
                };
                $fixed_places_validation = function ($value) use ($request) {
                    if (!isset($request['post']['fixed_places'])) {
                        return 0;
                    }
                    if (empty($value)) {
                        return vars('fixed_places_validation_required');
                    }
                    $number = (int)$value;
                    if ($number < 1 || $number > 9999) {
                        return vars('fixed_places_validation_range');
                    }
                    return 0;
                };

                $round_id = $eva['round_id'];
                $start = $this->fetchPropRoundResult[$round_id]['eva_start']  ;
                $end = $this->fetchPropRoundResult[$round_id]['eva_end'] ;

                $date_time_validation = function ($value) use ($start, $end) {
                    $dt = valid_date($value);
                    if (!$dt) {
                        return vars('error_invalid_date');
                    }
                    if ($dt < $start || $dt > $end) {
                        return vars('error_eval_time');
                    }
                    return 0;
                };

                $formConfig = [
                    'veranstaltung_validation' => $veranstaltung_validation,
                    'vl_type_validation' => $vl_type_validation,
                    'dozent_validation' => $dozent_validation,
                    'dozent_optional_validation' => $dozent_optional_validation,
                    'email_validation' => $email_validation,
                    'date_time_validation' => $date_time_validation,
                    'fixed_places_validation' => $fixed_places_validation,
                ];

                $this->view->edit($edit_form, $formConfig, $this->getVlTypeOptions, $this->fetchPropRoundResult, $eva, $url_lang, $file_url, $request);

                if ($edit_form->isFilled()) {
                    $eval_time_selected = '';
                    if ($this->fetchPropRoundResult[$eva['round_id']]['individual_times']) {
                        $eval_time_selected_ts = valid_date_time($request['post']['evaluation_date'] . ' ' . $request['post']['evaluation_time']);
                        $eval_time_selected = $eval_time_selected_ts instanceof DateTime
                            ? "`evaluation_time` = '" . $eval_time_selected_ts->format('Y-m-d H:i') . "',"
                            : '';
                    }

                    $dozents = [];
                    for ($i = 1; $i <= 5; $i++) {
                        $field = ($i === 1) ? 'dozent_mail' : "dozent{$i}_mail";

                        $mail = $request['post'][$field] ?? '';
                        /**  @phpstan-var array{lastname: string|null,
                         * firstname: string|null,
                         * mail: string|null,
                         * id: int|null,
                         * title: string|null}
                         * $cred
                         */
                        $cred = !empty($mail) ? get_tum_credentials($mail) : [];

                        $dozents[$i] = [
                            'lastname' => $cred['lastname'] ?? '',
                            'firstname' => $cred['firstname'] ?? '',
                            'mail' => $cred['mail'] ?? $mail,
                            'id' => $cred['id'] ?? '',
                            'title' => $cred['title'] ?? '',
                        ];
                    }

                    $evaluation_data_confirmed = isset($request['post']['evaluation_data_confirmed']) &&
                    $request['post']['evaluation_data_confirmed'] === 'evaluation_data_control' ? 1 : 0;

                    $success = $this->model->saveEvaluationVeranstaltung(
                        $dozents,
                        $request,
                        $this->userdata,
                        $eva,
                        $eval_time_selected,
                        $this->currentTime,
                        $this->getRound,
                        $eva_id,
                        $evaluation_data_confirmed
                    );

                    $_SESSION[$success ? 'success' : 'error'] = $success
                        ? vars('suc_event_proc')
                        : vars('error_saving');

                    redirect($url_lang . $file_url);
                }
            } else {
                $this->view->applyEvalRound($this->fetchPropRoundResult, $url_ftp, $url_lang, $file_url);
            } # ROUND = 0 AND EVAID = 0
        }
    }

    public function overview(): void
    {
        global $url_ftp, $url_lang, $file_url;
        $veranstaltungen = $this->model->getActiveEvaluationVeranstaltungen($this->userdata['org'], $this->getRound);


        $this->view->overview($veranstaltungen, $this->currentTime, $this->getVlTypeOptions, $this->round, $this->evaRound, $this->getRound, $url_ftp, $url_lang, $file_url);


    }
}
