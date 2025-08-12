<?php

namespace koinon\lehrauftraege\controllers;

use DateMalformedStringException;
use koinon\lehrauftraege\models\LehrauftraegeModel;
use koinon\lehrauftraege\views\LehrauftraegeAntragsrundenView;

class LehrauftraegeAntragsrundenController
{
    /** @var array<int, string> */
    protected array $select_sem;
    /** @var array<int, array<string, mixed>> */
    protected array $semesters;
    /** @var array<int|string, string> */
    private array $schools;

    /**
     * @param LehrauftraegeAntragsrundenView $view
     * @param LehrauftraegeModel $model
     * @param array{
     *     get?: array<string, mixed>,
     *     db?: array<string, mixed>
     * } $request
     * @param string $url_lang
     * @param string $file_url
     * @param array<string|int , string|null|int> $userdata
     * @param int $user_type
     * @throws DateMalformedStringException
     */
    public function __construct(protected LehrauftraegeAntragsrundenView $view, protected LehrauftraegeModel $model, protected array $request, protected string $url_lang, protected string $file_url, public array $userdata, public int $user_type)
    {
        $sem_data = $this->model->getActiveSemesters();
        if (!$sem_data) {
            $_SESSION['error'] = vars('no_active_semesters_found');
            redirect($this->url_lang . $this->file_url);
            exit();
        }
        $this->semesters = $sem_data['semesters'];
        $this->select_sem = $sem_data['select_options'];
        $this->schools = $this->fetchSchools();
    }

    /**
     * @param array{
     *     get?: array<string, mixed>,
     *     db?: array<string, mixed>
     * } $request
     */
    public function index(array $request): void
    {

        if (isset($request['get']['add'])) {
            $this->add($request);
        } elseif (isset($request['get']['edit'])) {
            $this->edit($request);
        } elseif (isset($request['get']['del'])) {
            $this->delete($request);
        } else {
            $this->main($request);
        }
    }  //done

    /**
     * @param array{
     *     get?: array<string, mixed>,
     *     db?: array<string, mixed>
     * } $request
     */

    public function add(array $request): void
    {
        if (empty($_SESSION['view_school']) || $_SESSION['view_school'] == 0 || !array_key_exists($_SESSION['view_school'], $this->schools)) {
            $_SESSION['error'] = vars('select_school_before_adding');
            redirect($this->url_lang . $this->file_url);
            exit();
        }

        $form = $this->view->add($this->select_sem);

        if ($form->isFilled()) {
            if (!isset($request['db'])) {
                $_SESSION['error'] = vars('form_error');
                redirect($this->url_lang . $this->file_url);
                exit();
            }
            $round_start = explode('.', (string)$request['db']['date_start_round']);
            if (count($round_start) != 3) {
                $round_start_tmp = explode('-', (string)$request['db']['date_start_round']);
                $round_start[0] = $round_start_tmp[0];
                $round_start[1] = $round_start_tmp[1];
                $round_start[2] = $round_start_tmp[2];
            }
            $round_start_mysql = $round_start[2] . '-' . $round_start[1] . '-' . $round_start[0];

            $round_limit = explode('.', (string)$request['db']['date_end_round']);
            if (count($round_limit) != 3) {
                $round_limit_tmp = explode('-', (string)$request['db']['date_end_round']);
                $round_limit[0] = $round_limit_tmp[0];
                $round_limit[1] = $round_limit_tmp[1];
                $round_limit[2] = $round_limit_tmp[2];
            }
            $round_limit_mysql = $round_limit[2] . '-' . $round_limit[1] . '-' . $round_limit[0];

            $request['db']['sort_name'] = preg_replace('/[^A-Za-z0-9\-]/', '', (string)$request['db']['sort_name']);

            $data = [
                'semester_id' => (int)$request['db']['predefined_semester'],
                'name' => (string)$request['db']['semester'],
                'sort_name' => (string)$request['db']['sort_name'],
                'timelimit' => (string)$round_limit_mysql,
                'timestarting' => $round_start_mysql,
                'school_id' => (int)$_SESSION['view_school']

            ];

            if (!isset($this->schools[$data['school_id']])) {
                $_SESSION['error'] = vars('select_school_before_adding');
                redirect($this->url_lang . $this->file_url);
            }

            $this->model->addPropRound($data);
            $_SESSION['success'] = vars('prop_round_added');
            redirect($this->url_lang . $this->file_url);
        }
    } //done

    /**
     * @param array{
     *     get?: array<string, mixed>,
     *     db?: array<string, mixed>
     * } $request
     */
    public function edit(array $request): void
    {
        if (!isset($request['get'], $request['db'])) {
            $_SESSION['error'] = vars('form_error');
            redirect($this->url_lang . $this->file_url);
            exit();
        }
        $prop_round = $this->model->getPropRound($request['get']['edit']);
        $current_school_id = $_SESSION['view_school'] ?? 0;
        if (!$prop_round || $prop_round['school_id'] != $current_school_id) {
            unset($this->request['get']['edit']);
            $_SESSION['error'] = vars('lehrdeputat_object_not_found');
            redirect($this->url_lang . $this->file_url);
        }

        if ($prop_round) {
            $form = $this->view->edit($prop_round, $this->select_sem);

            if ($form->isFilled()) {
                $round_start = explode('.', (string)$request['db']['date_start_round']);
                if (count($round_start) != 3) {
                    $round_start_tmp = explode('-', (string)$request['db']['date_start_round']);
                    $round_start[0] = $round_start_tmp[0];
                    $round_start[1] = $round_start_tmp[1];
                    $round_start[2] = $round_start_tmp[2];
                }
                $round_start_mysql = $round_start[2] . '-' . $round_start[1] . '-' . $round_start[0];

                $round_limit = explode('.', (string)$request['db']['date_end_round']);
                if (count($round_limit) != 3) {
                    $round_limit_tmp = explode('-', (string)$request['db']['date_end_round']);
                    $round_limit[0] = $round_limit_tmp[0];
                    $round_limit[1] = $round_limit_tmp[1];
                    $round_limit[2] = $round_limit_tmp[2];
                }
                $round_limit_mysql = $round_limit[2] . '-' . $round_limit[1] . '-' . $round_limit[0];

                $request['db']['sort_name'] = preg_replace('/[^A-Za-z0-9\-]/', '', (string)$request['db']['sort_name']);

                $data = [
                    'semester_id' => (int)$request['db']['predefined_semester'],
                    'name' => (string)$request['db']['semester'],
                    'sort_name' => (string)$request['db']['sort_name'],
                    'timelimit' => (string)$round_limit_mysql,
                    'timestarting' => (string)$round_start_mysql,
                    'school_id' => (int)$_SESSION['view_school']
                ];

                $this->model->updatePropRound((int)$prop_round['id'], $data);
                $_SESSION['success'] = vars('prop_round_edited');
                redirect($this->url_lang . $this->file_url);
            }

        } else {
            unset($this->request['get']['edit']);
            $_SESSION['error'] = vars('lehrdeputat_object_not_found');
        }
    } //done

    /**
     * @param array{
     *     get?: array<string, mixed>,
     *     db?: array<string, mixed>
     * } $request
     */
    public function delete(array $request): void
    {
        if (!isset($request['get'], $request['db'])) {
            $_SESSION['error'] = vars('form_error');
            redirect($this->url_lang . $this->file_url);
            exit();
        }
        $del_id = $request['get']['del'] ?? $request['db']['del'] ?? null;
        if (!$del_id) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        }

        $prop_round = $this->model->getPropRound($del_id);
        if (!$prop_round) {
            $_SESSION['error'] = vars('database_error');
            redirect($this->url_lang . $this->file_url);
            exit();
        }
        $current_school_id = $_SESSION['view_school'] ?? 0;
        if ($prop_round['school_id'] != $current_school_id) {
            $_SESSION['error'] = vars('lehrdeputat_object_not_found');
            redirect($this->url_lang . $this->file_url);
        }


        $connected_la = $this->model->getProposalCount($del_id);
        if ($connected_la) {
            $_SESSION['error'] = vars('round_has_la');
            redirect($this->url_lang . $this->file_url);
            exit();
        }
        $form = $this->view->delete($request, $prop_round);

        if ($form->isFilled()) {
            $this->model->deletePropRound($request['get']['del']);
            $_SESSION['success'] = vars('prop_round_deleted');
            redirect($this->url_lang . $this->file_url);
        }
    } //done

    /**
     * @param array{
     *     get?: array<string, mixed>,
     *     db?: array<string, mixed>
     * } $request
     */
    public function main(array $request): void
    {
        if (!isset($request['get']['add']) && !isset($request['get']['edit']) && !isset($request['get']['del'])) {

            if ($this->user_type == 4.5 || $this->user_type == 5 || $this->user_type == 6) {
                $this->model->initiateFilterVariable($this->schools);
                $selectedRound = $_SESSION['view_school'] ?? array_key_first($this->schools);

                // if result 0 or not set, default to the first key in $this->schools
                if ($selectedRound !== 0 && array_key_exists($selectedRound, $this->schools)) {
                    $school_id = $selectedRound;
                } else {
                    $school_id = array_key_first($this->schools);
                }
            } else {
                // for non admin , first assigned school
                $school_id = array_key_first($this->schools);
            }

            $prop_rounds = $this->model->getAllPropRounds((int)$school_id);

            $count = [];
            foreach ($prop_rounds as $round) {
                $count[(int)$round['id']] = (int)$this->model->getProposalCount((int)$round['id']);
            }
            $show_filter = count($this->schools) > 1;

            $this->view->main($prop_rounds, $count, $this->schools, $this->user_type, $this->schools[$school_id], $show_filter);
        }

    } //done

    /**
     * @return array<int, string>
     */
    private function fetchSchools(): array
    {
        $schools = [];

        // for admin type 5 and 4.5 fetching all allowed schools.
        if ((float)$this->user_type == 5 || (float)$this->user_type === 4.5) {
            return $this->model->getSchoolHasRight((int)$this->userdata['id']);


        }

        // for koinon admin all schools
        if ($this->user_type == 6) {
            $schools = $this->model->getAllSchools();

            return $schools;
        }

        // non-admin gets exactly one own school
        return $this->model->getSchoolHasRight((int)$this->userdata['id']);


    }

}
