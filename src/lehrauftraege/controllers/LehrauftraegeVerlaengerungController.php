<?php

namespace koinon\lehrauftraege\controllers;

use koinon\lehrauftraege\models\LehrauftraegeModel;
use koinon\lehrauftraege\views\LehrauftraegeVerlaengerungView;
use PHPMailer\PHPMailer\Exception;

class LehrauftraegeVerlaengerungController
{
    /** @var array<int, string> */
    private readonly array $vl_type_options;
    //    /** @var array<int, string> */
    //    private readonly array $vl_art_options;
    //    /** @var array<int, string> */
    //    private readonly array $besoldet_options;
    //    /** @var array<int, string> */
    //    private readonly array $genehmigt_options;
    //    /** @var array<int, string> */
    //    private readonly array $anrede_options;
    //     /** @var array<int, string> */
    //    private readonly array $bscmsc_options;
    //     /** @var array<int, string> */
    //    private readonly array $yesno_options;
    //     /** @var array<int|string, string> */
    //    private readonly array $semester_options;

    /** @var array<int, array<string, string|int|null>> */
    private array $prop_round = [];
    //    /** @var array<int, string> */
    //    private array $studiengang_options = [];
    //    private readonly \mysqli_result $prop_round_result;

    /**
     * @param LehrauftraegeModel $model
     * @param LehrauftraegeVerlaengerungView $view
     * @param string $file_url
     * @param string $url_lang
     * @param string $ip
     * @param int $time
     * @param string $url_ftp
     * @param array<string|int , string|null|int> $userdata
     */
    public function __construct(
        private readonly LehrauftraegeModel             $model,
        private readonly LehrauftraegeVerlaengerungView $view,
        private readonly string                         $file_url,
        private readonly string                         $url_lang,
        private readonly string                         $ip,
        private readonly int                            $time,
        private readonly string                         $url_ftp,
        private readonly array                          $userdata,
    ) {

        // PROP-Rounds
        $this->prop_round = $this->model->getActivePropRounds($this->time);
        //        while ($round = $this->prop_round_result->fetch_assoc()) {
        //            $this->prop_round[(int)$round['id']] = [
        //                'id' => (int)$round['id'],
        //                'name' => (string)$round['application_round_name'],
        //                'sorted_name' => (string)$round['abbreviation'],
        //                'timelimit' => (string)$round['deadline_application_round']
        //            ];
        //        }

        // Studiengang
        //        $studiengang_list = $this->model->getStudiengangOptions();
        //        $this->studiengang_options[-1] = vars('preselect_option');
        //        foreach ($studiengang_list as $studiengang) {
        //            $this->studiengang_options[$studiengang['id']] = $studiengang['name'];
        //        }


        $this->vl_type_options = [-1 => vars('preselect_option'), 1 => vars('lecture'), 2 => vars('Exercise'), 3 => 'Seminar', 4 => vars('tutorial'), 5 => vars('practical'), 6 => vars('Project')];
        //        $this->vl_art_options		= [-1 => vars('preselect_option'), 1 => vars('compulsory'), 2 => vars('elective_comp'), 3 => vars('elective'), 4 => vars('others')];
        //        $this->besoldet_options	= [-1 => vars('preselect_option'), 2 => vars('unpaid'), 1 => vars('paid')];
        //        $this->genehmigt_options	= [-1 => vars('No'), 0 => vars('pending2'), 1 => vars('Yes')];
        //        $this->anrede_options = [-1 => vars('preselect_option'), 0 => vars('gender_not_defined'), 1 => vars('gender_male'), 2 => vars('gender_female')];
        //        $this->bscmsc_options = [-1 => vars('preselect_option'), 1 => 'B.Sc.', 2 => 'M.Sc.'];
        //        $this->yesno_options = [-1 => vars('preselect_option'), 1 => vars('Yes'), 2 => vars('No')];
        //        $this->semester_options = [-1 => vars('preselect_option'), 'ws' => 'WS', 'ss' => 'SS', 'wsss' => vars('both')];
    }


    /**
     * @param array<string, array<string,string|int|array<int, string>>> $request
     * @return void
     * @throws Exception
     */
    public function index(array $request): void
    {
        if (isset($request['get']['del'])) {
            $this->delete($request);
        } elseif (isset($request['get']['renew'])) {
            $this->renew($request, $this->prop_round);
        } else {
            $this->main($request);
        }
    }

    /**
     * @param array<string, array<string,string|int|array<int, string>>> $request
     * @return void
     */
    public function delete(array $request): void
    {
        $id = (int)$request['db']['del'];
        $eva = $this->model->getVerlaengerungById($id, (int)$this->userdata['org']);

        if (!$eva) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
            exit();
        }

        $form = $this->view->delete($request, $eva, $this->vl_type_options);

        if ($form->isFilled()) {
            $this->model->deleteVerlaengerungById($id);
            $_SESSION['success'] = vars('ta_ext_del');
            redirect($this->url_lang . $this->file_url);
        }
    }

    /**
     * @param array<string, array<string,string|int|array<int, string>>> $request
     * @param array<int, array<string, string|int|null>> $prop_round
     * @return void
     * @throws Exception
     */
    public function renew(array $request, array $prop_round): void
    {
        global  $config;
        $no_round = false;
        $round = isset($request['get']['r']) ? (int)$request['get']['r'] : 0;

        if (count($prop_round) < 1) {
            $no_round = true;
        } else {
            if ($round > 0) {
                if (!isset($prop_round[$round])) {
                    unset($request['get']['r']);
                    $round = 0;
                } else {
                    $fields = ['lst_select', 'veranstaltung', 'dozent_mail'];
                    foreach ($fields as $tmp_arr) {
                        $request['post'][$tmp_arr] ??= '';
                        $repair[$tmp_arr] = false;
                    }

                    $dozenten = $this->model->getDozentenForExtension((int)$this->userdata['org'], $round);

                    if (count($dozenten) < 1) {
                        $_SESSION['error'] = vars('no_ta_renewal');
                        redirect($this->url_lang . $this->file_url);
                    }

                    $la_av = [];
                    foreach ($dozenten as $la) {
                        $la_av[$la['id']] = $la;
                        $repair['personalbogen_'.$la['id']] = false;
                        $repair['additionaldata_'.$la['id']] = false;
                        $repair['finanzierung_'.$la['id']] = false;
                        $repair['dozent_mail_'.$la['id']] = false;
                    }

                    $form = $this->view->renew($prop_round, $round, $la_av);

                    if ($form->isFilled()) {
                        if (!isset($request['post']['veranstaltung'])
                            or !is_array($request['post']['veranstaltung'])
                            or empty($request['post']['veranstaltung'])) {
                            $_SESSION['error'] = vars('correct_entries_no_la_selected');
                            redirect($this->url_lang . $this->file_url . 'verlaengern/' . $round);
                        }
                        $extend_lehrauftrag = [];
                        foreach ((array)$request['post']['veranstaltung'] as $la_id) {
                            $extend_lehrauftrag[$la_id]['teilnehmer'] = $request['post']['teilnehmer_' . $la_id];
                            $extend_lehrauftrag[$la_id]['prueffaelle'] = $request['post']['prueffaelle_' . $la_id];
                            $extend_lehrauftrag[$la_id]['lv_number'] = $request['post']['lv_number_' . $la_id] ?? '';
                            $extend_lehrauftrag[$la_id]['mail'] = $request['post']['mail_' . $la_id];
                            $extend_lehrauftrag[$la_id]['finanzierung'] = $request['post']['finanzierung_' . $la_id] ?? 0;
                            $extend_lehrauftrag[$la_id]['besoldet'] = $request['post']['besoldet_' . $la_id];
                        }

                        foreach ($extend_lehrauftrag as $key => $val) {
                            $lehrauftrag_dir = $config['lehrauftrag_dir'] . $key . '/' . $round . '/';
                            if (!file_exists($lehrauftrag_dir)) {
                                mkdir($lehrauftrag_dir, 0777, true);
                            }

                            $file_personalbogen = '';
                            $file_verguetung = '';
                            if (!empty($_FILES["additionaldata_".$key]['name'])) {
                                $file_verguetung = $this->time . '_weitereDaten.pdf';
                                move_uploaded_file($_FILES["additionaldata_".$key]["tmp_name"], $lehrauftrag_dir . $file_verguetung);
                            }
                            $teilnehmer = is_string($val['teilnehmer']) ? $val['teilnehmer'] : '';
                            $prueffaelle = is_string($val['prueffaelle']) ? $val['prueffaelle'] : '';
                            $this->model->insertVerlaengerung((int)$round, (int)$key, $teilnehmer, $prueffaelle, (string)$file_personalbogen, $file_verguetung, (int)$this->userdata['id'], $this->time, (string)$this->userdata['username'], $this->ip);

                            $change_str_renew = ";renewed by " . $this->userdata['username'] . " on " . $this->time . " from " . $this->ip;
                            $lv_number = is_string($val['lv_number']) ? $val['lv_number'] : '';
                            $finanzierung = is_string($val['finanzierung']) ? $val['finanzierung'] : '';
                            $mail = is_string($val['mail']) ? $val['mail'] : '';
                            ;
                            $this->model->updateDozentAfterExtension((int)$key, $lv_number, $finanzierung, $mail, (int)$this->userdata['id'], $change_str_renew);

                            $contact = $this->model->getLehrauftragContact();
                            $la = $la_av[$key] ?? [];
                            $msg = require($this->url_ftp . 'content/lehrauftrag_renewal_user.php');//content/lehrauftrag_renewal_user.php
                            $msg_title = 'Lehrauftrag #' . $key . ' Verlängerung beantragt';
                            $msg_recipient_user = $this->userdata['username'] . '@mytum.de';

                            $mail = new \MyMailer($msg, $msg_title, $msg_recipient_user);
                            $mail->sendMyMail();

                            if ($contact) {
                                $msg = require($this->url_ftp.'content/lehrauftrag_renewal_school_office.php');
                                $msg_title = 'Verlängerte Lehrauftrag der' . $config['school'] . '-LA-' . $key;
                                $msg_recipient = $contact;
                                $mail = new \MyMailer($msg, $msg_title, $msg_recipient);
                                $mail->sendMyMail();
                            } else {
                                $_SESSION['error'] = vars('contact_mail_not_exist') . "'Lehraufträge'";
                            }
                        }

                        $_SESSION['success'] = vars('la_success_session');
                        redirect($this->url_lang . $this->file_url);
                    }
                }
            }
        }

        if ($round == 0) {
            require_once($this->url_ftp.'templates/top.php');
            echo content(45);
            echo '<h2>' . vars('extend_ta') . '</h2>';

            if ($no_round) {
                echo ''.vars('no_ta_renewed').'';
            } else {
                echo '<p>' . vars('select_la_round') . '</p>';
                echo '<div class="list-group">';
                foreach ($prop_round as $prop) {
                    echo '<a class="list-group-item" href="' . $this->url_lang . $this->file_url . 'verlaengern/' . $prop['id'] . '">';
                    echo '<h4 class="list-group-item-heading">' . $prop['name'] . '</h4>';
                    echo '<p class="list-group-item-text">' . vars('frist') . ': ' . date('d.m.Y H:i', (int)$prop['timelimit']) . ' ' . vars('time') . '</p>';
                    echo '</a>';
                }
                echo '</div>';
            }
            require_once($this->url_ftp . 'templates/bottom.php');
        }
    }

    /**
     * @param array<string, array<string,string|int|array<int, string>>> $request
     * @return void
     */
    public function main(array $request): void
    {
        if (!isset($request['get']['add']) and !isset($request['get']['del']) and !isset($request['get']['edit']) and !isset($request['get']['renew'])) {

            $round_raw = $this->model->getActiveRounds();
            $round = [];
            $round_max = ['value' => 0, 'id' => 0];
            $evaround = [];

            foreach ($round_raw as $round_tmp) {
                $round[$round_tmp['id']] = $round_tmp['application_round_name'];
                $evaround[$round_tmp['id']]['sorted_name'] = $round_tmp['abbreviation'];

                if ($round_max['value'] < $round_tmp['deadline_application_round']) {
                    $round_max['value'] = $round_tmp['deadline_application_round'];
                    $round_max['id'] = $round_tmp['id'];
                }
            }

            $r = '';
            if (isset($_SERVER['REQUEST_URI']) && preg_match('/[?&]r=(\d+)/', (string)$_SERVER['REQUEST_URI'], $matches)) {
                $r = $matches[1];
                $request['db']['r'] = $r;
            }
            $request['get']['r'] = isset($request['get']['r']) ? (int)$request['get']['r'] : $r;
            $get_round = isset($round[(int)$request['get']['r']]) ? (int)$request['db']['r'] : $round_max['id'];

            $verlaengerungen = $this->model->getVerlaengerungByRound((int)$this->userdata['org'], (int)$get_round);

            require_once($this->url_ftp . 'templates/top.php');
            $this->view->main($round, (int)$get_round, $verlaengerungen, $this->vl_type_options);
            require_once($this->url_ftp . 'templates/bottom.php');
        }
    }


}
