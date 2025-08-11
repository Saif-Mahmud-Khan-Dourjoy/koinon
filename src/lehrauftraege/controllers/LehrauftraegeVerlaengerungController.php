<?php

namespace koinon\lehrauftraege\controllers;

use koinon\lehrauftraege\models\LehrauftraegeModel;
use koinon\lehrauftraege\views\LehrauftraegeVerlaengerungView;
use PHPMailer\PHPMailer\Exception;

class LehrauftraegeVerlaengerungController
{
    /** @var array<int, string> */
    private readonly array $vl_type_options;

    /**
     * Active rounds indexed by round id
     * @var array<int, array{id:int, name:string, sorted_name:string, timelimit:int}>
     */
    private array $prop_round = [];

    

    private readonly \mysqli_result $prop_round_result;

    /**
     * @param array<string, mixed>               $config
     * @param array{org:int, id:int, username:string} $userdata
     */
    public function __construct(
        private readonly LehrauftraegeModel $model,
        private readonly LehrauftraegeVerlaengerungView $view,
        private readonly string $file_url,
        private readonly string $url_lang,
        private readonly string $ip,
        private readonly int $time,
        private readonly array $config,
        private readonly string $url_ftp,
        private array $userdata,
    ) {
        // PROP-Rounds
        $this->prop_round_result = $this->model->getActivePropRounds($this->time);

        while ($round = $this->prop_round_result->fetch_assoc()) {
            $this->prop_round[(int)$round['id']] = [
                'id'         => (int)$round['id'],
                'name'       => (string)$round['name'],
                'sorted_name' => (string)$round['sorted_name'],
                'timelimit'  => (int)$round['timelimit'],
            ];
        }

        

        // Only the option set we actually use in this controller
        $this->vl_type_options = [
            -1 => (string)vars('preselect_option'),
            1  => (string)vars('lecture'),
            2  => (string)vars('Exercise'),
            3  => 'Seminar',
            4  => (string)vars('tutorial'),
            5  => (string)vars('practical'),
            6  => (string)vars('Project'),
        ];
    }

    /**
     * @param array{
     *   get?: array<string, mixed>,
     *   post?: array<string, mixed>,
     *   db?: array<string, mixed>,
     *   sess?: array<string, mixed>
     * } $request
     * @throws Exception
     */
    public function index(array $request): void
    {
        if (isset($request['get']['del'])) {
            $this->delete($request);
        } elseif (isset($request['get']['renew'])) {
            $this->renew($request, $this->prop_round_result, $this->prop_round);
        } else {
            $this->main($request);
        }
    }

    /**
     * @param array{
     *   get?: array<string, mixed>,
     *   post?: array<string, mixed>,
     *   db?: array<string, mixed>,
     *   sess?: array<string, mixed>
     * } $request
     */
    public function delete(array $request): void
    {
        $id = (int)($request['db']['del'] ?? 0);
        $eva = $this->model->getVerlaengerungById($id, (int)$this->userdata['org']);

        if (!$eva) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        }

        $form = $this->view->delete($request, $eva, $this->vl_type_options);

        if ($form->isFilled()) {
            $this->model->deleteVerlaengerungById($id);
            $_SESSION['success'] = vars('ta_ext_del');
            redirect($this->url_lang . $this->file_url);
        }
    }

    /**
     * @param array{
     *   get?: array<string, mixed>,
     *   post?: array<string, mixed>,
     *   db?: array<string, mixed>,
     *   sess?: array<string, mixed>
     * } $request
     * @param array<int, array{id:int, name:string, sorted_name:string, timelimit:int}> $prop_round
     * @throws Exception
     */
    public function renew(array $request, \mysqli_result $prop_round_result, array $prop_round): void
    {
        $no_round = false;
        $round = isset($request['get']['r']) ? (int)$request['get']['r'] : 0;

        if ($prop_round_result->num_rows === 0) {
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
                    /** @var array<string,bool> $repair */
                    $repair = [];
                    foreach ($dozenten as $la) {
                        $la_av[(int)$la['id']] = $la;
                        $repair['personalbogen_' . $la['id']] = false;
                        $repair['additionaldata_' . $la['id']] = false;
                        $repair['finanzierung_' . $la['id']] = false;
                        $repair['dozent_mail_' . $la['id']] = false;
                    }

                    $form = $this->view->renew($prop_round, $round, $la_av);

                    if ($form->isFilled()) {
                        if (
                            !isset($request['post']['veranstaltung'])
                            || empty($request['post']['veranstaltung'])
                            || !is_array($request['post']['veranstaltung'])
                        ) {
                            $_SESSION['error'] = vars('correct_entries_no_la_selected');
                            redirect($this->url_lang . $this->file_url . 'verlaengern/' . $round);
                        }

                        /** @var array<int, array{
                         *   teilnehmer: mixed,
                         *   prueffaelle: mixed,
                         *   lv_number: string,
                         *   mail: mixed,
                         *   finanzierung: int,
                         *   besoldet: mixed
                         * }> $extend_lehrauftrag
                         */
                        $extend_lehrauftrag = [];

                        foreach ($request['post']['veranstaltung'] as $la_id) {
                            $la_id = (int)$la_id;
                            $extend_lehrauftrag[$la_id]['teilnehmer']  = $request['post']['teilnehmer_' . $la_id] ?? null;
                            $extend_lehrauftrag[$la_id]['prueffaelle'] = $request['post']['prueffaelle_' . $la_id] ?? null;
                            $extend_lehrauftrag[$la_id]['lv_number']   = (string)($request['post']['lv_number_' . $la_id] ?? '');
                            $extend_lehrauftrag[$la_id]['mail']        = $request['post']['mail_' . $la_id] ?? null;
                            $extend_lehrauftrag[$la_id]['finanzierung'] = (int)($request['post']['finanzierung_' . $la_id] ?? 0);
                            $extend_lehrauftrag[$la_id]['besoldet']    = $request['post']['besoldet_' . $la_id] ?? null;
                        }

                        foreach ($extend_lehrauftrag as $key => $val) {
                            $lehrauftrag_dir = rtrim($this->config['lehrauftrag_dir'], '/') . '/' . $key . '/' . $round . '/';
                            if (!is_dir($lehrauftrag_dir)) {
                                mkdir($lehrauftrag_dir, 0777, true);
                            }

                            $file_personalbogen = '';
                            $file_verguetung = '';
                            if (!empty($_FILES["additionaldata_" . $key]['name'] ?? '')) {
                                $file_verguetung = $this->time . '_weitereDaten.pdf';
                                move_uploaded_file($_FILES["additionaldata_" . $key]["tmp_name"], $lehrauftrag_dir . $file_verguetung);
                            }

                            $this->model->insertVerlaengerung(
                                $round,
                                (int)$key,
                                (string)$val['teilnehmer'],
                                (string)$val['prueffaelle'],
                                $file_personalbogen,
                                $file_verguetung,
                                (int)$this->userdata['id'],
                                $this->time,
                                (string)$this->userdata['username'],
                                $this->ip
                            );

                            $change_str_renew = ";renewed by " . $this->userdata['username'] . " on " . $this->time . " from " . $this->ip;
                            $this->model->updateDozentAfterExtension(
                                (int)$key,
                                (string)$val['lv_number'],
                                (string)$val['finanzierung'],
                                (string)$val['mail'],
                                (int)$this->userdata['id'],
                                $change_str_renew
                            );

                            $contact = $this->model->getLehrauftragContact();
                            $msg = require($this->url_ftp . 'content/lehrauftrag_renewal_user.php'); //content/lehrauftrag_renewal_user.php
                            $msg_title = 'Lehrauftrag #' . $key . ' Verlängerung beantragt';
                            $msg_recipient_user = $this->userdata['username'] . '@mytum.de';

                            $mail = new \MyMailer($msg, $msg_title, $msg_recipient_user);
                            $mail->sendMyMail();

                            if ($contact) {
                                $msg = require($this->url_ftp . 'content/lehrauftrag_renewal_school_office.php');
                                $msg_title = 'Verlängerte Lehrauftrag der ' . $this->config['school'] . '-LA-' . $key;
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

        if ($round === 0) {
            require_once($this->url_ftp . 'templates/top.php');
            if (function_exists('content')) {
                echo content(45);
            }
            echo '<h2>' . vars('extend_ta') . '</h2>';

            if ($no_round) {
                echo vars('no_ta_renewed');
            } else {
                echo '<p>' . vars('select_la_round') . '</p>';
                echo '<div class="list-group">';
                foreach ($prop_round as $prop) {
                    echo '<a class="list-group-item" href="' . $this->url_lang . $this->file_url . 'verlaengern/' . $prop['id'] . '">';
                    echo '<h4 class="list-group-item-heading">' . $prop['name'] . '</h4>';
                    echo '<p class="list-group-item-text">' . vars('frist') . ': ' . date('d.m.Y H:i', $prop['timelimit']) . ' ' . vars('time') . '</p>';
                    echo '</a>';
                }
                echo '</div>';
            }
            require_once($this->url_ftp . 'templates/bottom.php');
        }
    }

    /**
     * @param array{
     *   get?: array<string, mixed>,
     *   post?: array<string, mixed>,
     *   db?: array<string, mixed>,
     *   sess?: array<string, mixed>
     * } $request
     */
    public function main(array $request): void
    {
        if (!isset($request['get']['add']) && !isset($request['get']['del']) && !isset($request['get']['edit']) && !isset($request['get']['renew'])) {

            $round_raw = $this->model->getActiveRounds();
            /** @var array<int, string> $round */
            $round = [];
            /** @var array{value:int, id:int} $round_max */
            $round_max = ['value' => 0, 'id' => 0];
            /** @var array<int, array{sorted_name:string}> $evaround */
            $evaround = [];

            foreach ($round_raw as $round_tmp) {
                $rid = (int)$round_tmp['id'];
                $round[$rid] = (string)$round_tmp['application_round_name'];
                $evaround[$rid]['sorted_name'] = (string)$round_tmp['abbreviation'];

                if ($round_max['value'] < (int)$round_tmp['deadline_application_round']) {
                    $round_max['value'] = (int)$round_tmp['deadline_application_round'];
                    $round_max['id'] = $rid;
                }
            }

            $r = '';
            if (isset($_SERVER['REQUEST_URI']) && preg_match('/[?&]r=(\d+)/', (string)$_SERVER['REQUEST_URI'], $matches)) {
                $r = $matches[1];
                $request['db']['r'] = $r;
            }
            $request['get']['r'] = isset($request['get']['r']) ? (int)$request['get']['r'] : (int)$r;
            $get_round = isset($round[(int)$request['get']['r']]) ? (int)($request['db']['r'] ?? 0) : $round_max['id'];

            $verlaengerungen = $this->model->getVerlaengerungByRound((int)$this->userdata['org'], $get_round);

            require_once($this->url_ftp . 'templates/top.php');
            $this->view->main($round, $get_round, $evaround, $verlaengerungen, $this->vl_type_options);
            require_once($this->url_ftp . 'templates/bottom.php');
        }
    }
}