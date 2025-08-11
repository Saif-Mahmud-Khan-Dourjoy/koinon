<?php

namespace koinon\lehrdeputat\controller;

use koinon\lehrdeputat\model\LehrdeputatAntragsrundenModel;
use koinon\lehrdeputat\view\LehrdeputatAntragsrundenView;
use koinon\lehrdeputat\model\LehrdeputatApplicationRound;
use DateTime;
use mysqli_result;
use PolyForm;

class LehrdeputatAntragsrundenController
{
    public string $url_lang;
    public string $file_url;


    /** @var array<int, string> */
    public array $lv_cat_plain = [];

    /**
     * @var array<int, array{
     *     id: int,
     *     art: string,
     *     faktor: float,
     *     dauer_type: int
     * }>
     */
    public array $lv_category;

    /** @var string[] */
    public array $to_cats;

    /** @var array<string, int> */
    public array $lv_cat_to = [];

    /**
     * @var array<int, array{
     *     id: int,
     *     art: string,
     *     faktor: float,
     *     is_unique: int
     * }>
     */
    public array $ab_cat;

    /**
     * @var array<int, string>
     */
    public array $ab_cat_options;

    /**
     * @var array<int, array{
     *     title: string,
     *     tumonline_short: string,
     *     startdate: DateTime,
     *     enddate: DateTime,
     *     tumonline_s: string
     * }>
     */
    public array $mySemester;

    /**
     * @var string[]
     */
    public array $select_sem;



    public function __construct(
        private readonly LehrdeputatAntragsrundenModel $model,
        private readonly LehrdeputatAntragsrundenView $view,
    ) {
        global $url_lang, $file_url;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->loadData();
    }

    /**
     * @throws \DateMalformedStringException
     */
    public function loadData(): void
    {
        $req_lv_cat	= $this->model->getActiveLvCategories();
        $this->lv_cat_plain[0] = vars('preselect_option');
        $this->lv_category = [];
        if ($req_lv_cat instanceof mysqli_result) {

            while ($lv_cat_tmp = $req_lv_cat->fetch_assoc()) {
                if (is_array($lv_cat_tmp)) {
                    $this->lv_category[(int) $lv_cat_tmp['id']]['id'] = (int) $lv_cat_tmp['id'];
                    $this->lv_category[(int)$lv_cat_tmp['id']]['art'] = (string) $lv_cat_tmp['art'];
                    $this->lv_category[(int)$lv_cat_tmp['id']]['faktor'] = (float) $lv_cat_tmp['faktor'];
                    $this->lv_category[(int)$lv_cat_tmp['id']]['dauer_type'] = (int) $lv_cat_tmp['dauer_type'];
                    $this->lv_cat_plain[(int)$lv_cat_tmp['id']] = (string) $lv_cat_tmp['art'];
                    $this->to_cats = explode(',', (string)$lv_cat_tmp['tumonline_short']);
                    foreach ($this->to_cats as $tocat) {
                        $this->lv_cat_to[$tocat] = (int) $lv_cat_tmp['id'];
                    }
                }
            }
        }

        $req_ab_cat	= $this->model->getActiveSaCategories();
        $this->ab_cat_options[-1] = vars('preselect_option');
        if ($req_ab_cat instanceof mysqli_result) {
            while ($ab_cat_tmp = $req_ab_cat->fetch_assoc()) {
                $this->ab_cat[(int) $ab_cat_tmp['id']]['id'] = (int) $ab_cat_tmp['id'];
                $this->ab_cat[(int) $ab_cat_tmp['id']]['art'] = (string) $ab_cat_tmp['art'];
                $this->ab_cat[(int) $ab_cat_tmp['id']]['faktor'] = (float) $ab_cat_tmp['faktor'];
                $this->ab_cat[(int) $ab_cat_tmp['id']]['is_unique'] = (int) $ab_cat_tmp['is_unique'];
                $this->ab_cat_options[(int) $ab_cat_tmp['id']] = $ab_cat_tmp['art'] . ' (' . $ab_cat_tmp['faktor'] . ' SWS)';
            }
        }


        $req_sem = $this->model->getCurrentSemester();
        $this->mySemester = [];
        $this->select_sem[0] = vars('preselect_option');
        if ($req_sem instanceof mysqli_result) {
            while ($semtmp = $req_sem->fetch_assoc()) {
                if (is_array($semtmp)) {
                    $this->mySemester[(int) $semtmp['semesterid']]['title'] = (string) $semtmp['title'];
                    $this->mySemester[(int) $semtmp['semesterid']]['tumonline_short'] = (string) $semtmp['tumonline_short'];
                    $this->mySemester[(int) $semtmp['semesterid']]['startdate'] = new DateTime((string) $semtmp['startdate']);
                    $this->mySemester[(int) $semtmp['semesterid']]['enddate'] = new DateTime((string) $semtmp['enddate']);
                    $this->mySemester[(int) $semtmp['semesterid']]['tumonline_s'] = (string) $semtmp['tumonline_semester'];
                    # for selections
                    $this->select_sem[(int)  $semtmp['semesterid']] = (string) $semtmp['title'];
                }
            }
        }
    }

    /**
     * @param array{get: array<string, mixed>} $request
     */
    public function handleRequest(array $request): void
    {
        if (isset($request['get']['del'])) {
            $this->deleteOverview();
        }

        if (isset($request['get']['add'])) {
            $this->addOverview();
        }

        if (isset($request['get']['edit'])) {
            $this->editOverview();
        }

        if (!isset($request['get']['edit']) and !isset($request['get']['del']) and !isset($request['get']['add'])) {
            $this->overview();
        }
    }

    public function deleteOverview(): void
    {
        global $request;
        $roundId = $request['db']['del'];
        $this->model->getRoundById($roundId);
        $la_del = new PolyForm();
        $la_del = $this->view->renderDelete($la_del, $request);

        if ($la_del->isFilled()) {
            $this->model->deleteRound($roundId);
            $_SESSION['success'] = vars('prop_round_deleted');
            redirect($this->url_lang . $this->file_url);
        }
    }

    public function addOverview(): void
    {
        global $request;
        $text_field_validation = fn ($value) => (empty($value) || strlen((string)$value) > 255) ? vars('enter_valid_data') : 0;

        $date_end_validation = function ($value) {
            global $request;

            $valueTimestamp = strtotime((string) $value);
            $startTimestamp = strtotime((string) $request['post']['date_start_round']);

            //            if ($valueTimestamp === false || $startTimestamp === false) {
            //                return vars('enter_valid_data');
            //            }

            $valueDate = DateTime::createFromFormat('d.m.Y', date('d.m.Y', (int) $valueTimestamp));
            $startDate = DateTime::createFromFormat('d.m.Y', date('d.m.Y', (int) $startTimestamp));

            if (!$valueDate || !$startDate) {
                return vars('enter_valid_data'); // Invalid date format
            }
            return ($valueDate < $startDate) ? vars('enter_valid_data') : 0;
        };

        $date_validation = fn ($value) => (empty($value)) ? vars('enter_valid_data') : 0;

        $la_add = new PolyForm();
        $la_add = $this->view->renderAdd($la_add, $this->select_sem, $text_field_validation, $date_validation, $date_end_validation);
        if ($la_add->isFilled()) {
            $round_start	= explode('.', (string) $request['db']['date_start_round']);
            if (count($round_start) != 3) {
                $round_start_tmp = explode('-', (string) $request['db']['date_start_round']);
                $round_start[0] = $round_start_tmp[2];
                $round_start[1] = $round_start_tmp[1];
                $round_start[2] = $round_start_tmp[0];
            }
            $round_start_ts = mktime(0, 0, 1, (int) $round_start[1], (int) $round_start[0], (int) $round_start[2]);

            $round_limit	= explode('.', (string) $request['db']['date_end_round']);
            if (count($round_limit) != 3) {
                $round_limit_tmp = explode('-', (string) $request['db']['date_end_round']);
                $round_limit[0] = $round_limit_tmp[2];
                $round_limit[1] = $round_limit_tmp[1];
                $round_limit[2] = $round_limit_tmp[0];
            }
            $round_limit_ts = mktime(23, 59, 59, (int) $round_limit[1], (int) $round_limit[0], (int) $round_limit[2]);

            $request['db']['sort_name'] = preg_replace('/[^A-Za-z0-9\-]/', '', (string) $request['db']['sort_name']);



            $roundId = $this->model->createRound($request['db'], (int) $round_limit_ts, (int) $round_start_ts);

            $roundData = $this->model->getRoundById($roundId);
            if (is_array($roundData)) {
                $round = LehrdeputatApplicationRound::fromRow($roundData);
                assert($round != null);
                if ($round->shouldStart()) {
                    $round->start();
                }
            }

            $_SESSION['success'] = vars('prop_round_added');
            redirect($this->url_lang.$this->file_url);
        }

    }

    public function editOverview(): void
    {
        global $request;
        $roundId = $request['get']['edit'];
        $prop_round 	= $this->model->getActiveRoundById($roundId);

        if ($prop_round !== null) {
            $text_field_validation = fn ($value) => (empty($value) || strlen((string)$value) > 255) ? vars('enter_valid_data') : 0;

            $date_end_validation = function ($value) {
                global $request;

                $valueDate = DateTime::createFromFormat('d.m.Y', date('d.m.Y', (int) strtotime((string) $value)));
                $startDate = DateTime::createFromFormat('d.m.Y', date('d.m.Y', (int) strtotime((string) $request['post']['date_start_round'])));

                if (!$valueDate || !$startDate) {
                    return vars('enter_valid_data'); // Invalid date format
                }
                return ($valueDate < $startDate) ? vars('enter_valid_data') : 0;
            };

            $date_validation = fn ($value) => (empty($value)) ? vars('enter_valid_data') : 0;

            $date_start = date('d.m.Y', $prop_round['timestarting']);
            $date_end = date('d.m.Y', $prop_round['timelimit']);

            $ld_edit = new PolyForm();
            $ld_edit = $this->view->renderEdit(
                $ld_edit,
                $prop_round,
                $date_start,
                $this->select_sem,
                $text_field_validation,
                $date_validation,
                $date_end_validation,
                $date_end
            );

            if ($ld_edit->isFilled()) {
                $round_start	= explode('.', (string) $request['db']['date_start_round']);
                if (count($round_start) != 3) {
                    $round_start_tmp = explode('-', (string) $request['db']['date_start_round']);
                    $round_start[0] = $round_start_tmp[2];
                    $round_start[1] = $round_start_tmp[1];
                    $round_start[2] = $round_start_tmp[0];
                }
                $round_start_ts = mktime(0, 0, 1, (int) $round_start[1], (int) $round_start[0], (int) $round_start[2]);

                $round_limit	= explode('.', (string) $request['db']['date_end_round']);
                if (count($round_limit) != 3) {
                    $round_limit_tmp = explode('-', (string) $request['db']['date_end_round']);
                    $round_limit[0] = $round_limit_tmp[2];
                    $round_limit[1] = $round_limit_tmp[1];
                    $round_limit[2] = $round_limit_tmp[0];
                }
                $round_limit_ts = mktime(23, 59, 59, (int) $round_limit[1], (int) $round_limit[0], (int) $round_limit[2]);

                $request['db']['sort_name'] = preg_replace('/[^A-Za-z0-9\-]/', '', (string) $request['db']['sort_name']);

                $this->model->updateRound(
                    (int)$prop_round['id'],
                    $request['db'],
                    (int) $round_limit_ts,
                    (int) $round_start_ts
                );

                if ($round_start_ts > strtotime('tomorrow midnight') - 1) {
                    $_SESSION['success']	= vars('prop_round_edited');
                    redirect($this->url_lang.$this->file_url);
                }

                $_SESSION['success']	= vars('prop_round_edited');
                redirect($this->url_lang.$this->file_url);
            }
        } else {
            unset($request['get']['edit']);
            $_SESSION['error'] = vars("lehrdeputat_object_not_found");
        }
    }

    public function overview(): void
    {
        $prop_rounds_data = $this->model->getActiveRounds();
        $this->view->renderOverview($prop_rounds_data);

    }

}
