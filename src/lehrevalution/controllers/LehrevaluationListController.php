<?php

namespace koinon\lehrevalution\controllers;

use koinon\lehrevalution\models\LehrevaluationListModel;
use koinon\lehrevalution\views\LehrevaluationListView;
use DateTime;
use DateTimeInterface;

class LehrevaluationListController
{
    public string $url_lang;
    public string $file_url;
    public string $url_ftp;
    /**
     * @var DateTimeInterface
     */
    public $time;

    public ?string $show = null;

    /**
     * @var array<int, array<string, float|int|string|null>>
     */
    private array $req_ab;

    /**
     * @var array<int,mixed>
     */
    private array $vl_type_options;

    /**
     * @var array<int|string, array<string, bool|DateTime|float|int|string|null>>
     */
    private array $prop_round;


    /**
     * @param LehrevaluationListModel $model
     * @param LehrevaluationListView $view
     * @param array<string,string|string[]> $userdata
     * @param array<string, array<string,string|scalar|null>> $request
     * @throws \DateMalformedStringException
     */
    public function __construct(private readonly LehrevaluationListModel $model, private readonly LehrevaluationListView $view, private readonly array $userdata, private readonly array $request)
    {
        global $url_lang, $file_url, $time, $url_ftp;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->url_ftp = $url_ftp;
        if (!$time instanceof \DateTimeInterface) {
            $time = new \DateTime();  // fallback to current time
        }

        $this->time = $time;


        $this->loadData($this->request);
    }

    /**
     * @param array<string, array<string,string|scalar|null>> $request
     * @return void
     */
    public function evaluationRound(array $request): void
    {

        $roundData = $this->model->evaluationRounds();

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


    }

    /**
     * @param array<string, array<string,string|scalar|null>> $request
     * @return void
     */
    public function loadTab(array $request): void
    {
        //Implementation of 2 tabs 'Current List' and 'Edits

        $show_options = ["current", "backend"];
        $this->show = (isset($request['sess']['show']) and in_array($request['sess']['show'], $show_options, true)) ? $request['sess']['show'] : 'current';
        if (isset($request['get']['show']) and in_array($request['get']['show'], $show_options, true)) {
            $this->show = $request['get']['show'];
            $_SESSION['show'] = $request['get']['show'];
        }
    }

    /**
     * @param array<string, array<string,string|scalar|null>> $request
     * @return void
     * @throws \DateMalformedStringException
     */
    public function loadData(array $request): void
    {
        $this->req_ab = $this->model->getActiveEvaluations($this->time);
        $result = $this->model->getVorlesungTypes();
        $vl_type_options = [-1 => vars('preselect_option')];

        $rawLang = $request['post']['language_h'] ?? $request['db']['language'] ?? 'de';
        $language = strtolower(trim((string)$rawLang)) === 'en' ? 'EN' : 'DE';

        foreach ($result as $row) {
            $label = ($language === 'EN' && !empty($row['art_en'])) ? $row['art_en'] : $row['name'];
            $vl_type_options[$row['eva_id']] = $label;
        }
        $this->vl_type_options = $vl_type_options;

        $this->prop_round = $this->model->getActiveEvaluationRounds($this->time);

        $this->evaluationRound($this->request);
        $this->loadTab($request);


    }

    /**
     * @param array<string, array<string,string|scalar|null>> $request
     * @return void
     * @throws \DateMalformedStringException
     */
    public function handleRequest(array $request): void
    {


        if (isset($request['get']['del'])) {

            $this->delete($request);
        } elseif (isset($request['get']['edit'])) {
            $this->edit($request);
        } else {
            $this->overview($request);
        }


    }

    /**
     * @param array<string, array<string,string|scalar|null>> $request
     * @return void
     * @throws \DateMalformedStringException
     */
    public function overview(array $request): void
    {
        if (isset($request['get']['show']) && is_string($request['get']['show'])) {
            $this->show = $request['get']['show'];
        } elseif (isset($_SESSION['show']) && is_string($_SESSION['show'])) {
            $this->show = $_SESSION['show'];
        } else {
            $this->show = 'current';
        }


        $checkbox_array = [0 => vars('course_id'), 1 => vars('course_name'), 2 => vars('prop_round'), 3 => vars('main_lecturer'), 4 => vars('add_lecturer'), 5 => vars('evaluation_date'), 6 => vars('status'), 7 => vars('edited_by'), 8 => vars('edited_time'),9 => vars('fixed_places'), 10 => vars('fixed_places_number'), 11 => vars('evaluation_data'), 12 => vars('lehrstuhl')];

        $database_array = [0 => 'official_id', 1 => 'veranstaltung', 2 => 'eval_round', 3 => 'hauptdozent', 4 => 'dozent2_name', 5 => 'evaluation_time', 6 => 'active', 7 => 'firstname', 8 => 'timestamp', 9 => 'lehrstuhl_name'];

        $this->view->overviewTop($this->show, $checkbox_array);

        if ($this->show == "current") {
            $this->req_ab = $this->model->getActiveEvaluations($this->time);

            if (isset($request['post']['filter_apply']) and $request['post']['filter_apply'] == 'true' and isset($request['db']['Filters'])) {
                $this->view->filterCurrentOverview($request, $this->req_ab, $checkbox_array, $database_array);
            } else {

                $this->view->currentOverview($this->req_ab, $checkbox_array);
            }

            require_once($this->url_ftp . 'templates/bottom.php');
        }


        // Default view of Edits tab
        if ($this->show == "backend") {

            $req_ab = $this->model->getAllEvaluations($this->time);
            //sort

            if (isset($request['post']['filter_apply']) and $request['post']['filter_apply'] == 'true' and isset($request['db']['Filters'])) {
                $this->view->filterBackendOverview($request, $req_ab, $checkbox_array, $database_array);
            }  // if filters not set
            else {
                // table header
                $this->view->backendOverview($req_ab, $checkbox_array);
            }

            require_once($this->url_ftp . 'templates/bottom.php');
        }
    }

    /**
     * @param array<string, array<string, mixed|null>> $request
     * @return void
     * @throws \DateMalformedStringException
     */
    public function edit(array $request): void
    {
        $evaluationId = filter_var($request['get']['edit'] ?? null, FILTER_VALIDATE_INT);
        if (!$evaluationId) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
            return;
        }
        $eva = $this->model->getEvaluationById($evaluationId);

        if (($eva === null) || (count($eva) == 0)) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        } else {


            $fields = ['imported', 'type', 'studiengang', 'abschluss', 'veranstaltung', 'lehrveranstaltung_teilnehmer', 'vl_type', 'tumonlinelv', 'dozent_mail', 'dozent_titel', 'dozent2_mail', 'dozent2_titel', 'dozent3_mail', 'dozent3_titel', 'dozent4_mail', 'dozent4_titel', 'dozent5_mail', 'dozent5_titel', 'comment', 'evaluation_date', 'evaluation_time', 'checkbox_value','evaluation_data_confirmed', 'fixed_places', 'fixed_places_number'];
            foreach ($fields as $tmp_arr) {
                $request['post'][$tmp_arr] ??= '';
                $repair[$tmp_arr] = false;
            }
            $veranstaltung_validation = fn ($v) => (empty($v) || mb_strlen((string)$v) > 200)
                ? vars('error_veranstaltung')
                : 0;

            $vl_type_validation = fn ($v) => (empty($v) || !isset($this->vl_type_options[$v]))
                ? vars('error_vl_type')
                : 0;

            $dozent_validation = fn ($v) => (empty($v) || !get_tum_credentials($v))
                ? vars('enter_valid_email')
                : 0;

            $dozent_optional_validation = fn ($v) => (empty($v) || get_tum_credentials($v))
                ? 0
                : vars('enter_valid_email');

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

            $date_time_validation = function ($v) use ($eva) {
                $ts = valid_date_time($v);
                if (!$ts) {
                    return vars('error_invalid_date');
                }
                $roundId = (int)$eva['round_id'];
                $start = $this->prop_round[$roundId]['eva_start'];
                $end = $this->prop_round[$roundId]['eva_end'];
                return ($ts < $start || $ts > $end)
                    ? vars('error_eval_time')
                    : 0;
            };

            $formConfig = [
                'veranstaltung_validation' => $veranstaltung_validation,
                'vl_type_validation' => $vl_type_validation,
                'dozent_validation' => $dozent_validation,
                'dozent_optional_validation' => $dozent_optional_validation,
                'date_time_validation' => $date_time_validation,
                'fixed_places_validation' => $fixed_places_validation,
            ];
            if (isset($request['db']['submit'])) {
                $error = 0;
                $error_append = '';

                if (empty($request['db']['veranstaltung']) or strlen((string)$request['db']['veranstaltung']) > 200) {
                    $error++;
                    $error_append = vars('error_veranstaltung');
                    $repair['veranstaltung'] = true;
                }
                if (empty($request['post']['tumonlinelv'])) {
                    $request['db']['tumonlinelv'] = $eva['tumonlinelv'];
                } elseif (strlen((string)$request['db']['tumonlinelv']) > 20) {
                    $error_append = vars('error_tumonlinelv');
                    $repair['tumonlinelv'] = true;
                }
                if ($request['post']['vl_type'] < 1 or !isset($this->vl_type_options[$request['post']['vl_type']])) {
                    $error++;
                    $error_append = vars('error_vl_type');
                    $repair['vl_type'] = true;
                }
                $dozent = get_tum_credentials($request['post']['dozent_mail']);
                if (empty($request['post']['dozent_mail']) or !$dozent) {
                    $error++;
                    $repair['dozent_mail'] = true;

                }

                if (!empty($request['post']['dozent2_mail'] || $request['post']['dozent2_mail'] !== '')) {
                    $dozent2 = get_tum_credentials($request['post']['dozent2_mail']);
                    if (!$dozent2) {
                        $error++;
                        $repair['dozent2_mail'] = true;
                    }
                }

                if (!empty($request['post']['dozent3_mail'])) {
                    $dozent3 = get_tum_credentials($request['post']['dozent3_mail']);
                    if (!$dozent3) {
                        $error++;
                        $repair['dozent3_mail'] = true;
                    }
                }
                if (!empty($request['post']['dozent4_mail'])) {
                    $dozent4 = get_tum_credentials($request['post']['dozent4_mail']);
                    if (!$dozent4) {
                        $error++;
                        $repair['dozent4_mail'] = true;
                    }
                }
                if (!empty($request['post']['dozent5_mail'])) {
                    $dozent5 = get_tum_credentials($request['post']['dozent5_mail']);
                    if (!$dozent5) {
                        $error++;
                        $repair['dozent5_mail'] = true;
                    }
                }
                $comment = $request['post']['comment'] ?? '';
                if (!empty($comment)) {
                    $repair['comment'] = $comment;
                } else {
                    $error++;
                }

                $checkboxvalue = isset($request['post']['evaluation_data_confirmed']) && $request['post']['evaluation_data_confirmed'] === 'evaluation_data_control' ? 1 : null;
                if ($checkboxvalue === 1) {
                    $repair['evaluation_data_confirmed'] = true;
                } else {
                    $error++;
                }


                $eval_time_selected = '';
                $roundIdRaw = $eva['round_id'] ?? null;
                $roundId = is_int($roundIdRaw) || is_string($roundIdRaw) ? (int)$roundIdRaw : 0;

                if (!empty($this->prop_round[$roundId]['individual_times'])) {
                    $eval_time_selected_ts = valid_date_time($request['post']['evaluation_date'] . ' ' . $request['post']['evaluation_time']);
                    if (!$eval_time_selected_ts) {
                        $error++;
                        $repair['evaluation_date'] = true;
                        $repair['evaluation_time'] = true;
                    } else {
                        if ($eval_time_selected_ts instanceof DateTimeInterface) {
                            $eval_time_selected = $eval_time_selected_ts->format('Y/m/d H:i:s');

                            $roundIdRaw = $eva['round_id'] ?? null;
                            $roundId = is_int($roundIdRaw) || is_string($roundIdRaw) ? (int)$roundIdRaw : 0;
                            if (!empty($this->prop_round[$roundId])) {
                                $eva_start = $this->prop_round[$roundId]['eva_start'];
                                $eva_end = $this->prop_round[$roundId]['eva_end'];
                                // might need to convert datetime
                                $evalDateTime = $eval_time_selected_ts;
                                $evaStart = $eva_start instanceof DateTime ? $eva_start : new DateTime("@$eva_start");
                                $evaEnd = $eva_end instanceof DateTime ? $eva_end : new DateTime("@$eva_end");

                                if ($evalDateTime < $evaStart || $evalDateTime > $evaEnd) {
                                    $error++;
                                    $repair['evaluation_date'] = true;
                                }
                            }
                        }
                    }
                }

                if ($error > 0) {
                    unset($request['db']['submit']);
                    $request['sess']['error'] = vars('enter_valid_data');
                    $request['sess']['error'] .= ' ' . $error_append;
                } else {


                    $internal_unique = sprintf(
                        '%s_%s_%s',
                        is_scalar($eva['round_id']) ? (string)$eva['round_id'] : '',
                        is_scalar($request['db']['tumonlinelv'] ?? null) ? (string)$request['db']['tumonlinelv'] : '',
                        is_scalar($request['db']['vl_type'] ?? null) ? (string)$request['db']['vl_type'] : ''
                    );

                    assert($dozent != null);
                    assert($dozent != false);
                    $dozentDetails = [
                        'title' => $dozent['title'] ?? '',
                        'lastname' => $dozent['lastname'],
                        'firstname' => $dozent['firstname'],
                        'mail' => $dozent['mail'],
                        'title2' => $dozent2['title'] ?? '',
                        'lastname2' => $dozent2['lastname'] ?? '',
                        'firstname2' => $dozent2['firstname'] ?? '',
                        'mail2' => $dozent2['mail'] ?? '',
                        'tumid2' => $dozent2['id'] ?? '',
                        'title3' => $dozent3['title'] ?? '',
                        'lastname3' => $dozent3['lastname'] ?? '',
                        'firstname3' => $dozent3['firstname'] ?? '',
                        'mail3' => $dozent3['mail'] ?? '',
                        'tumid3' => $dozent3['id'] ?? '',
                        'title4' => $dozent4['title'] ?? '',
                        'lastname4' => $dozent4['lastname'] ?? '',
                        'firstname4' => $dozent4['firstname'] ?? '',
                        'mail4' => $dozent4['mail'] ?? '',
                        'tumid4' => $dozent4['id'] ?? '',
                        'title5' => $dozent5['title'] ?? '',
                        'lastname5' => $dozent5['lastname'] ?? '',
                        'firstname5' => $dozent5['firstname'] ?? '',
                        'mail5' => $dozent5['mail'] ?? '',
                        'tumid5' => $dozent5['id'] ?? ''
                    ];

                    /** @var array{db: array<string, bool|DateTime|float|int|string|null>} $request */
                    $editId = is_numeric($request['db']['edit']) ? (int)$request['db']['edit'] : 0;
                    $timestamp = $this->time instanceof \DateTime ? $this->time : new \DateTime($this->time->format('Y-m-d H:i:s'));

                    $result = $this->model->updateEvaluation($internal_unique, $request['db'], $dozentDetails, (int)$this->userdata['id'], $editId, (int)$this->userdata['org'], $eval_time_selected, $timestamp, $checkboxvalue);
                    if ($result) {
                        $_SESSION['success'] = vars('success_entriesupd');
                        redirect($this->url_lang . $this->file_url);
                    } else {
                        $_SESSION['error'] = vars('database_error');
                        redirect($this->url_lang . $this->file_url);
                    }
                }
            }
            if (!isset($request['db']['submit'])) {
                $date_eval = '';
                if (isset($eva['evaluation_time'])) {
                    $date_eval = new DateTime((string)$eva['evaluation_time']);
                } else {
                    $date_eval = new DateTime('0000-00-00 00:00:00');
                }
                $this->view->editForm($request, $repair, $this->prop_round, $this->vl_type_options, $eva, $date_eval, $formConfig);
                return;
            }
        }
    }

    /**
     * @param array<string, array<string,string|scalar|null>> $request
     * @return void
     */
    public function delete(array $request): void
    {
        $evl = [];
        if ((int)$request['db']['del'] > 0) {
            $evl = $this->model->getEvaluationById((int)$request['db']['del']);
            if ($evl === null) {
                $_SESSION['error'] = vars('not_found');
                redirect($this->url_lang . $this->file_url);
                return;
            }
        }
        if (isset($request['db']['submit'])) {
            $deleted = $this->model->deleteEvaluation((int)$request['db']['del']);
            if ($deleted) {
                $_SESSION['success'] = vars('entry_deleted');
                redirect($this->url_lang . $this->file_url);
            } else {
                $_SESSION['error'] = vars('database_error');
                redirect($this->url_lang . $this->file_url);
            }
        }
        if (!isset($request['db']['submit'])) {

            $this->view->deleteConfirmation($evl, $this->url_lang . $this->file_url . '?del=' . $request['db']['del']);

        }
    }
}
