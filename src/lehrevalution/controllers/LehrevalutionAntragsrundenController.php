<?php

namespace koinon\lehrevalution\controllers;

use koinon\lehrevalution\models\LehrevalutionAntragsrundenModel;
use koinon\lehrevalution\views\LehrevalutionAntragsrundenView;
use DateTime;
use Exception;

use function PHPUnit\Framework\throwException;

class LehrevalutionAntragsrundenController
{
    public string $url_lang;
    public string $file_url;
    public string $url_ftp;

    /** @var array<int, string> */
    public array $yes_no;

    /** @var array<int, array{
     * title: string,
     * tumonline_short: string,
     * startdate: DateTime,
     * enddate: DateTime,
     * tumonline_s: string,
     * eva_id: int|null
     * }>
     */
    public array $mysemester;

    /** @var array<int, string> */
    public array $selectSem;

    /**
     * @param array<string, mixed> $userdata
     */
    public function __construct(private readonly LehrevalutionAntragsrundenModel $model, private readonly LehrevalutionAntragsrundenView $view, private readonly array $userdata)
    {
        global $url_lang, $file_url, $url_ftp;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->url_ftp = $url_ftp;
        $this->yes_no = [0 => vars('no'), 1 => vars('yes')];

        $this->loadData();
    }

    public function loadData(): void
    {
        $data = [];
        $data = $this->model->getActiveSemesters();
        $this->mysemester = $data['semesters'];
        $this->selectSem = $data['selectSem'];

    }

    /**
     *
     * @param array<string, array<string, mixed>> $request An associative array containing request data
     * @return void
     */
    public function handleRequest(array $request): void
    {
        if (isset($request['get']['del'])) {

            $this->delete();
        } elseif (isset($request['get']['edit'])) {
            $this->edit();
        } elseif (isset($request['get']['add'])) {
            $this->add();
        } else {
            $this->overview();
        }

    }



    public function delete(): void
    {
        global $request;
        $roundId = (int)$request['db']['del'];
        $prop_round = $this->model->getRoundById($roundId);

        if (!$prop_round) {
            $_SESSION['error'] = vars('round_not_found');
            redirect($this->url_lang.$this->file_url);
            return;
        }
        $form = $this->view->deleteConfirmation($this->url_lang.$this->file_url.'del/'.$request['get']['del']);

        if ($form->isFilled()) {
            $this->model->deactivateRound($roundId);
            $_SESSION['success'] = vars('prop_round_deleted');
            redirect($this->url_lang.$this->file_url);
        }

    }




    public function edit(): void
    {
        global $request;
        $prop_round = [];

        try {
            $prop_round = $this->model->getActiveRoundById((int)$request['get']['edit']);


        } catch (Exception $e) {
            error_log("Error getting round: " . $e->getMessage());
            $_SESSION['error'] = vars('unexpected_error');
            redirect($this->url_lang . $this->file_url);
        }

        if ($prop_round) {


            $text_field_validation = fn ($value) => (empty($value) || strlen((string)$value) > 255) ? vars('enter_valid_data') : 0;

            $date_end_validation = function ($value) {
                global $request;

                $valueDate = DateTime::createFromFormat('d.m.Y', date('d.m.Y', strtotime($value)));
                $startDate = DateTime::createFromFormat('d.m.Y', date('d.m.Y', strtotime((string) $request['post']['date_start_round'])));



                if (!$valueDate || !$startDate) {
                    return vars('enter_valid_data'); // Invalid date format
                }
                return ($valueDate < $startDate) ? vars('enter_valid_data') : 0;
            };

            $date_validation = function ($value) {
                global $request;
                return (empty($value)) ? vars('enter_valid_data') : 0;
            };

            $prop_limit = date('d.m.Y', $prop_round['timelimit']);
            $prop_starting = date('d.m.Y', $prop_round['timestarting']);
            $date_tf_start = date('d.m.Y', strtotime((string) $prop_round['timeframe_start']));
            $date_tf_end = date('d.m.Y', strtotime((string) $prop_round['timeframe_end']));

            /** @var array{
             *      id: int,
             *      name: string,
             *      semesterid: int,
             *      sorted_name: string,
             *      individual_times: int
             *  } $prop_round
             */
            $eva_edit = $this->view->editRoundForm($prop_round, $this->selectSem, $date_tf_start, $date_tf_end, $prop_starting, $prop_limit, $this->yes_no, $text_field_validation, $date_end_validation, $date_validation);


            if ($eva_edit->isFilled()) {
                $round_start = explode('.', (string)$request['db']['date_start_round']);
                if (count($round_start) != 3) {
                    $round_start_tmp = explode('-', (string)$request['db']['date_start_round']);
                    $round_start[0] = $round_start_tmp[2];
                    $round_start[1] = $round_start_tmp[1];
                    $round_start[2] = $round_start_tmp[0];
                }
                $round_start_ts = mktime(00, 00, 01, (int)$round_start[1], (int) $round_start[0], (int) $round_start[2]);

                $round_limit = explode('.', (string)$request['db']['date_end_round']);
                if (count($round_limit) != 3) {
                    $round_limit_tmp = explode('-', (string)$request['db']['date_end_round']);
                    $round_limit[0] = $round_limit_tmp[2];
                    $round_limit[1] = $round_limit_tmp[1];
                    $round_limit[2] = $round_limit_tmp[0];
                }
                $round_limit_ts = mktime(23, 59, 59, (int) $round_limit[1], (int) $round_limit[0], (int) $round_limit[2]);

                $request['db']['sort_name'] = preg_replace('/[^A-Za-z0-9\-]/', '', (string)$request['db']['sort_name']);

                # DATE FORMATTING
                $timeframe_start_DT = valid_date($request['db']['eva_timeframe_start']);
                assert($timeframe_start_DT instanceof DateTime);
                $ts_start = $timeframe_start_DT->format('Y-m-d');

                $timeframe_end_DT = valid_date($request['db']['eva_timeframe_end']);
                assert($timeframe_end_DT instanceof DateTime);
                $ts_end = $timeframe_end_DT->format('Y-m-d');



                $data = [
                    'predefined_semester' => is_numeric($request['db']['predefined_semester']) ? (int)$request['db']['predefined_semester'] : null,
                    'semester' => isset($request['db']['semester']) ? (string)$request['db']['semester'] : null,
                    'sort_name' => preg_replace('/[^A-Za-z0-9\-]/', '', (string)$request['db']['sort_name']),
                    'timelimit' => is_int($round_limit_ts) ? $round_limit_ts : null,
                    'timestarting' => is_int($round_start_ts) ? $round_start_ts : null,
                    'timeframe_start' => $ts_start,
                    'timeframe_end' => $ts_end,
                    'individual_times' => is_numeric($request['db']['individual_times']) ? (int)$request['db']['individual_times'] : null,
                ];



                // Update round
                $this->model->updateEvaluationRound($prop_round['id'], $data);

                $_SESSION['success'] = vars('prop_round_edited');
                redirect($this->url_lang . $this->file_url);
            }
        } else {
            unset($request['get']['edit']);
            $_SESSION['error'] = vars('data_404');
        }
    }

    public function add(): void
    {
        global $request;

        $text_field_validation = fn ($value) => (empty($value) || strlen((string)$value) > 255) ? vars('enter_valid_data') : 0;

        $date_end_validation = function ($value) {
            global $request;
            $start_date = strtotime((string) $request['post']['date_start_round']);
            if ($start_date === false) {
                throw new Exception('Start date is not valid');
            }
            $valueDate = DateTime::createFromFormat('d.m.Y', date('d.m.Y', strtotime($value)));
            $startDate = DateTime::createFromFormat('d.m.Y', date('d.m.Y', $start_date));
            ;

            if (!$valueDate || !$startDate) {
                return vars('enter_valid_data'); // Invalid date format
            }
            return ($valueDate < $startDate) ? vars('enter_valid_data') : 0;
        };

        $date_validation = fn ($value) => (empty($value)) ? vars('enter_valid_data') : 0;


        $eva_add = $this->view->add($text_field_validation, $date_validation, $date_end_validation, $this->selectSem, $this->yes_no);

        if ($eva_add->isFilled()) {
            $data = [
                'predefined_semester' => $request['db']['predefined_semester'],
                'semester' => $request['db']['semester'],
                'sort_name' => $request['db']['sort_name'],
                'date_end_round' => $request['db']['date_end_round'],
                'date_start_round' => $request['db']['date_start_round'],
                'eva_timeframe_start' => $request['db']['eva_timeframe_start'],
                'eva_timeframe_end' => $request['db']['eva_timeframe_end'],
                'individual_times' => $request['db']['individual_times'] ?? null,
            ];


            if ($this->model->addEvaluationRound($data)) {
                $_SESSION['success'] = vars('prop_round_added');
                redirect($this->url_lang . $this->file_url);
            } else {
                throw new Exception(vars('db_error'));
            }

        }
    }

    public function overview(): void
    {
        $prop_rounds_data = $this->model->getAllEvaluationRounds();
        $userdata = $this->userdata;
        require_once($this->url_ftp . 'templates/top.php');
        //        require_once('templates/top.php');
        $this->view->overviewTop();


        foreach ($prop_rounds_data as $prop_rounds) {
            $count = $this->model->getEventCountByRoundId($prop_rounds['id']);

            $this->view->overview($prop_rounds, $count);
        }

        $this->view->overviewBottom();

    }

}
