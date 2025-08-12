<?php

namespace koinon\key_figures\Controllers;

use koinon\key_figures\models\KPIsChairModel;
use koinon\key_figures\views\KPIsChairView;

class KPIsChairController
{
    /** @var array<string, scalar|null>  */
    protected array $ls_info;

    /**
     * @param KPIsChairModel $model
     * @param KPIsChairView $view
     * @param string $url_ftp
     * @param string $url_lang
     * @param string $file_url
     * @param array<string|int , string|null|int> $userdata
     * @param array<string, array<string,string|int>> $request
     */
    public function __construct(
        protected KPIsChairModel $model,
        protected KPIsChairView $view,
        protected string $url_ftp,
        protected string $url_lang,
        protected string $file_url,
        protected array $userdata,
        protected array $request
    ) {
        $this->ls_info = $this->model->get_ls_info($this->userdata);
    }

    private function ls_admin(): bool
    {
        return $this->userdata['id'] == $this->ls_info['leitung_id'] or $this->userdata['id'] == $this->ls_info['manager'];
    }

    /**
     * @param array<array<string, scalar|null>> $data
     * @return array<string|int, scalar|null>
     */
    private function semesterid_to_title(array $data): array
    {
        return array_column($data, 'title', 'semesterid');
    }

    /**
     * @param array<array<string, scalar|null>> $data
     * @return int
     */
    private function max_startdate_id(array $data): int
    {
        $startdates = array_column($data, 'startdate', 'semesterid');

        if ($startdates === []) {
            return 0;
        }

        $latestSemesterId = array_search(max($startdates), $startdates);

        return $latestSemesterId !== false ? (int) $latestSemesterId : 0;

    }

    /**
     * @param array<array<string, scalar|null>> $round_req
     * @param array<string|int, scalar|null> $round
     * @return int
     */
    private function get_round(array $round_req, array $round): int
    {
        $this->request['get']['r'] = isset($this->request['get']['r']) ? (int)$this->request['get']['r'] : '';
        if (isset($round[(int)$this->request['get']['r']])) {
            $get_round = (int)$this->request['get']['r'];
            $_SESSION['semester_selected'] = $get_round;
        } elseif (isset($this->request['sess']['semester_selected'])) {
            $get_round = $this->request['sess']['semester_selected'];
        } else {
            $get_round = $this->max_startdate_id($round_req);
        }
        return (int)$get_round;
    }

    private function get_view(): string
    {
        $view_array = ['overview', 'teaching', 'finance'];
        if (isset($this->request['get']['v']) and in_array($this->request['get']['v'], $view_array)) {
            $view  = $this->request['get']['v'];
            $_SESSION['view_selected'] = $view;
        } elseif (isset($this->request['sess']['view_selected'])) {
            $view = $this->request['sess']['view_selected'];
        } else {
            $view  = 'overview';
        }
        return (string)$view;
    }

    /**
     * @param array<array<string, scalar|null>> $data
     * @param array<string|int, string> $fields
     * @param int|float $years_start
     * @param int|float $current_year
     * @return array<array<string, scalar>>
     */
    private function load_fields(array $data, array $fields, int|float $years_start, int|float $current_year): array
    {
        $res = []; // to store finance data for each year

        foreach ($fields as $type) { // for each year an array for each type of different data
            for ($y = $years_start; $y <= $current_year; $y++) {
                $res[$y][$type] = 0; // setting the value to 0 for each type in each year
            }
            foreach ($data as $d) {
                if (isset($d['year'])) {
                    $res[$d['year']][$type] = $d[$type] ?? 0; //for each type of data, storing the value form db, if not set using 0
                }
            }
        }
        return $res;
    }

    public function index(): void
    {
        global $userdata, $url_ftp; // needed for top.php
        require_once($url_ftp . 'templates/top.php');
        $current_year = date("Y");
        $years_span = 3;
        $years_start = $current_year - $years_span;

        $round_req  = $this->model->get_round_req();
        $round = $this->semesterid_to_title($round_req);
        $get_round = $this->get_round($round_req, $round);
        $view = $this->get_view();

        $pruef_req = $this->model->get_pruef_req($this->userdata, $get_round);
        $drittmittel_req = $this->model->get_drittmittel_req($this->userdata, (int)$current_year, $years_span); //fetching and storing finance data from db
        $einnahmen_req = $this->model->get_einnahmen_req($this->userdata, (int)$current_year, $years_span); //fetching and storing earnings data from db

        $dm_array = ['einnahmen_land', 'einnahmen_bund', 'einnahmen_eu', 'einnahmen_dfg_sonst', 'einnahmen_dfg_sfb', 'einnahmen_dfg_exini', 'einnahmen_dfg_exstra', 'einnahmen_stiftung', 'einnahmen_stiftprof', 'einnahmen_privat', 'einnahmen_privat_sonst'];
        $en_array = ['betrieb', 'neben'];

        $dm = $this->load_fields($drittmittel_req, $dm_array, $years_start, (int)$current_year); // to store finance data for each year
        $en = $this->load_fields($einnahmen_req, $en_array, $years_start, (int)$current_year); // to store earnings data for each year and types

        $calc = $this->model->get_calc_numbers($this->ls_info); // get calculation numbers from db

        $args = [
            'ls_admin' => $this->ls_admin(),
            'url_lang' => $this->url_lang,
            'file_url' => $this->file_url,
            'userdata' => $this->userdata,
            'ls_info' => $this->ls_info,
            'url_ftp' => $this->url_ftp,
            'get_round' => $get_round,
            'round' => $round,
            'pruef_req' => $pruef_req,
            'years_start' => (int)$years_start,
            'current_year' => (int)$current_year,
            'dm_array' => $dm_array,
            'dm' => $dm,
            'en_array' => $en_array,
            'en' => $en,
            'calc' => $calc,
        ];

        $this->view->render($view, $args);
    }

}
