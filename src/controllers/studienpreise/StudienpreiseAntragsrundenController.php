<?php

class StudienpreiseAntragsrundenController
{
    public string $url_lang;
    public string $file_url;
    public string $url_ftp;


    public function __construct(private readonly StudienpreiseAntragsrundenModel $model, private readonly StudienpreiseAntragsrundenView $view, private readonly array $request)
    {
        global $url_lang, $file_url, $url_ftp;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->url_ftp = $url_ftp;


        $this->loadData($this->request);
    }


    public function loadData($request): void
    {

    }


    public function handleRequest($request): void
    {
        if (isset($request['get']['del'])) {
            $this->del($request);
        } elseif (isset($request['get']['add'])) {
            $this->add($request);
        } elseif (isset($request['get']['edit'])) {
            $this->edit($request);
        } else {
            $this->overview();
        }


    }

    private function del($request): void
    {
        if (isset($request['post']['deleted'])) {
            if ($this->model->deactivateRound($request['db']['del'])) {
                $_SESSION['success']	=	vars('prop_round_deleted');
                redirect($this->url_lang.$this->file_url);
            } else {
                $_SESSION['error'] = vars('database_error');
                redirect($this->url_lang . $this->file_url);
            }
        }
        if (!isset($request['post']['deleted'])) {
            $this->view->renderDelete($request);

        }

    }

    private function add($request): void
    {
        $text_field_validation = fn ($value) => (empty($value) || strlen((string)$value) > 255) ? vars('enter_valid_data') : 0;

        $date_end_validation = function ($value) {
            global $request;

            $valueDate = DateTime::createFromFormat('d.m.Y', date('d.m.Y', strtotime((string) $value)));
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

        $la_add = $this->view->addForm($text_field_validation, $date_end_validation, $date_validation);


        if ($la_add->isFilled()) {
            $round_limit	= explode('.', (string) $request['db']['date_end_round']);
            if (count($round_limit) != 3) {
                $round_limit_tmp = explode('-', (string) $request['db']['date_end_round']);
                $round_limit[0] = $round_limit_tmp[2];
                $round_limit[1] = $round_limit_tmp[1];
                $round_limit[2] = $round_limit_tmp[0];
            }
            $round_limit_ts = mktime(23, 59, 59, $round_limit[1], $round_limit[0], $round_limit[2]);

            $round_start	= explode('.', (string) $request['db']['date_start_round']);
            if (count($round_start) != 3) {
                $round_start_tmp = explode('-', (string) $request['db']['date_start_round']);
                $round_start[0] = $round_start_tmp[2];
                $round_start[1] = $round_start_tmp[1];
                $round_start[2] = $round_start_tmp[0];
            }
            $round_start_ts = mktime(00, 00, 01, $round_start[1], $round_start[0], $round_start[2]);


            $result = $this->model->insertRound($request['db']['semester'], $request['db']['sort_name'], 1, $round_limit_ts, $round_start_ts);
            if ($result) {
                $_SESSION['success'] = vars('prop_round_added');
                redirect($this->url_lang . $this->file_url);
            } else {
                $_SESSION['error'] = vars('database_error');
                redirect($this->url_lang . $this->file_url);
            }
        }
    }

    private function edit($request): void
    {
        $prop_data	= $this->model->getActiveRoundById($request['get']['edit']);
        $check			= $prop_data->num_rows;
        if ($check == 1) {
            $prop_round = $prop_data->fetch_assoc();
            $text_field_validation = fn ($value) => (empty($value) || strlen((string)$value) > 255) ? vars('enter_valid_data') : 0;

            $date_end_validation = function ($value) {
                global $request;

                $valueDate = DateTime::createFromFormat('d.m.Y', date('d.m.Y', strtotime((string) $value)));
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
            $ld_edit = $this->view->editForm($text_field_validation, $date_end_validation, $date_validation, $prop_round, $prop_limit, $prop_starting);

            if ($ld_edit->isFilled()) {
                $round_limit	= explode('.', (string) $request['db']['date_end_round']);
                if (count($round_limit) != 3) {
                    $round_limit_tmp = explode('-', (string) $request['db']['date_end_round']);
                    $round_limit[0] = $round_limit_tmp[2];
                    $round_limit[1] = $round_limit_tmp[1];
                    $round_limit[2] = $round_limit_tmp[0];
                }
                $round_limit_ts = mktime(23, 59, 59, $round_limit[1], $round_limit[0], $round_limit[2]);

                $round_start	= explode('.', (string) $request['db']['date_start_round']);
                if (count($round_start) != 3) {
                    $round_start_tmp = explode('-', (string) $request['db']['date_start_round']);
                    $round_start[0] = $round_start_tmp[2];
                    $round_start[1] = $round_start_tmp[1];
                    $round_start[2] = $round_start_tmp[0];
                }
                $round_start_ts = mktime(00, 00, 01, $round_start[1], $round_start[0], $round_start[2]);


                $result = $this->model->updateRoundDetails($prop_round['id'], $request['post']['semester'], $request['post']['sort_name'], $round_start_ts, $round_limit_ts);

                if ($result) {
                    $_SESSION['success'] = vars('prop_round_edited');
                    redirect($this->url_lang . $this->file_url);
                } else {
                    $_SESSION['error'] = vars('database_error');
                    redirect($this->url_lang . $this->file_url);
                }
            }

        } else {
            unset($request['get']['edit']);
            $_SESSION['error']	=	vars('obj404');
        }
    }

    private function overview(): void
    {
        $prop_rounds_data	=	$this->model->getActiveRounds();

        $this->view->renderOverview($prop_rounds_data);
    }

}
