<?php

namespace koinon\lehrauftraege\controllers;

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
     * @param array<string,mixed> $userdata
     * @param int|float $user_type
     */
    public function __construct(protected LehrauftraegeAntragsrundenView $view, protected LehrauftraegeModel $model, protected array $request, protected string $url_lang, protected string $file_url, public array $userdata, public int|float $user_type)
    {
        $sem_data = $this->model->getActiveSemesters();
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

        $request['get'] ??= [];
        $request['db']  ??= [];
        if (empty($_SESSION['view_school']) || $_SESSION['view_school'] == 0 || !array_key_exists($_SESSION['view_school'], $this->schools)) {
            $_SESSION['error'] = vars('select_school_before_adding');
            redirect($this->url_lang . $this->file_url);
        }

        $form = $this->view->add($this->select_sem);

        if ($form->isFilled()) {
            $round_start = explode('.', (string) $request['db']['date_start_round']);
            if (count($round_start) != 3) {
                $round_start_tmp = explode('-', (string) $request['db']['date_start_round']);
                $round_start[0] = $round_start_tmp[0];
                $round_start[1] = $round_start_tmp[1];
                $round_start[2] = $round_start_tmp[2];
            }
            $round_start_mysql = $round_start[2] . '-' . $round_start[1] . '-' . $round_start[0];

            $round_limit = explode('.', (string) $request['db']['date_end_round']);
            if (count($round_limit) != 3) {
                $round_limit_tmp = explode('-', (string) $request['db']['date_end_round']);
                $round_limit[0] = $round_limit_tmp[0];
                $round_limit[1] = $round_limit_tmp[1];
                $round_limit[2] = $round_limit_tmp[2];
            }
            $round_limit_mysql = $round_limit[2] . '-' . $round_limit[1] . '-' . $round_limit[0];

            $request['db']['sort_name'] = preg_replace('/[^A-Za-z0-9\-]/', '', (string) $request['db']['sort_name']);

            $data = [
                'semester_id' => $request['db']['predefined_semester'],
                'name' => $request['db']['semester'],
                'sort_name' => $request['db']['sort_name'],
                'timelimit' => $round_limit_mysql,
                'timestarting' => $round_start_mysql,
                'school_id' => $_SESSION['view_school']

            ];

            if (!isset($this->schools[$data['school_id']])) {
                $_SESSION['error'] = vars('select_school_before_adding');
                redirect($this->url_lang . $this->file_url);
            }

            $this->model->addPropRound($data);
            $_SESSION['success']    = vars('prop_round_added');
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

        $request['get'] ??= [];
        $request['db']  ??= [];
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
                $round_start = explode('.', (string) $request['db']['date_start_round']);
                if (count($round_start) != 3) {
                    $round_start_tmp = explode('-', (string) $request['db']['date_start_round']);
                    $round_start[0] = $round_start_tmp[0];
                    $round_start[1] = $round_start_tmp[1];
                    $round_start[2] = $round_start_tmp[2];
                }
                $round_start_mysql = $round_start[2] . '-' . $round_start[1] . '-' . $round_start[0];

                $round_limit = explode('.', (string) $request['db']['date_end_round']);
                if (count($round_limit) != 3) {
                    $round_limit_tmp = explode('-', (string) $request['db']['date_end_round']);
                    $round_limit[0] = $round_limit_tmp[0];
                    $round_limit[1] = $round_limit_tmp[1];
                    $round_limit[2] = $round_limit_tmp[2];
                }
                $round_limit_mysql = $round_limit[2] . '-' . $round_limit[1] . '-' . $round_limit[0];

                $request['db']['sort_name'] = preg_replace('/[^A-Za-z0-9\-]/', '', (string) $request['db']['sort_name']);

                $data = [
                    'semester_id' => $request['db']['predefined_semester'],
                    'name' => $request['db']['semester'],
                    'sort_name' => $request['db']['sort_name'],
                    'timelimit' => $round_limit_mysql,
                    'timestarting' => $round_start_mysql
                ];

                $this->model->updatePropRound($prop_round['id'], $data);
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

        $request['get'] ??= [];
        $request['db']  ??= [];
        $del_id = $request['get']['del'] ?? $request['db']['del'] ?? null;
        if (!$del_id) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        }

        $prop_round = $this->model->getPropRound($del_id);

        $current_school_id = $_SESSION['view_school'] ?? 0;
        if ($prop_round['school_id'] != $current_school_id) {
            $_SESSION['error'] = vars('lehrdeputat_object_not_found');
            redirect($this->url_lang . $this->file_url);
        }

        if (!$prop_round) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        }
        $connected_la = $this->model->getProposalCount($del_id);
        if ($connected_la) {
            $_SESSION['error'] = vars('round_has_la');
            redirect($this->url_lang . $this->file_url);
        }
        $form = $this->view->delete(['get' => $request['get']], $prop_round);

        if ($form->isFilled()) {
            $this->model->deletePropRound($del_id);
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

        $request['get'] ??= [];
        $request['db']  ??= [];
        if (!isset($request['get']['add']) && !isset($request['get']['edit']) && !isset($request['get']['del'])) {

            if (in_array($this->user_type, [4.5, 5, 6], true)) {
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

            $prop_rounds = $this->model->getAllPropRounds($school_id);

            $count = [];
            foreach ($prop_rounds as $round) {
                $count[$round['id']] = $this->model->getProposalCount($round['id']);
            }
            $show_filter = count($this->schools) > 1;
            $this->view->main($prop_rounds, $count, $this->schools, $this->user_type, $this->schools[$school_id], $show_filter);
        }
    } //done

    /**
     * @return array<int|string, string>
     */
    private function fetchSchools(): array
    {
        $schools = [];

        $addRow = static function (array $row) use (&$schools): void {
            if (!isset($row['id']) || !isset($row['name'])) {
                return;
            }
            $key = is_numeric($row['id']) ? (int) $row['id'] : (string) $row['id']; // int|string
            $name = (string) $row['name']; // force string
            $schools[$key] = $name;
        };

        if (in_array($this->user_type, [5, 4.5], true)) {
            $result = $this->model->getSchoolHasRight($this->userdata['id']);
            if ($result instanceof \mysqli_result) {
                while ($row = $result->fetch_assoc()) {
                    $addRow($row);
                }
            }
            return $schools;
        }

        if ($this->user_type === 6) {
            $result = $this->model->getAllSchools();
            if ($result instanceof \mysqli_result) {
                while ($row = $result->fetch_assoc()) {
                    $addRow($row);
                }
            }
            return $schools;
        }

        $result = $this->model->getSchoolHasRight($this->userdata['id']);
        if ($result instanceof \mysqli_result) {
            if ($row = $result->fetch_assoc()) {
                $addRow($row);
            }
        }
        return $schools;
    }
}