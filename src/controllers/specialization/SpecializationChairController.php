<?php

namespace App\controllers\specialization;

use App\models\specialization\SpecializationModel;
use App\views\specialization\SpecializationChairView;

class SpecializationChairController
{
    private $currentRounds;
    private $vertiefungs;
    public function __construct(protected SpecializationChairView $view, protected SpecializationModel $model, protected $url_lang, protected $file_url)
    {
        $this->currentRounds = $this->model->getCurrentRounds();
        $this->vertiefungs = $this->model->getVertiefungbi();
        $this->vertiefungs = [-1 => vars('preselect_option')] + $this->vertiefungs;
        //  $this->vertiefungs['vertiefung'] = [-1 => vars('preselect_option')] + $this->vertiefungs['vertiefung'];
        // $this->vertiefungs['vertiefung_qs'] = [-1 => vars('preselect_option')] + $this->vertiefungs['vertiefung_qs'];
        $this->view->setCurrounds($this->currentRounds);
        // $this->view->setVertiefung($this->vertiefungs['vertiefung']);
        $this->view->setVertiefung($this->vertiefungs);
        //$this->view->setVertiefungQs($this->vertiefungs['vertiefung_qs']);
    }
    public function handleRequest(): void
    {
        global $url_ftp, $userdata, $request, $user_type;
        if (!isset($request['get']['meldung'])) {
            require_once($url_ftp.'templates/top.php');
            $this->chairView();
            require_once($url_ftp.'templates/bottom.php');
        }
        if (isset($request['get']['meldung'])) {
            if (isset($request['get']['show'])) {
                $res = $this->model->getMeldungByHash($request['db']['show']);
                if ($res->num_rows != 1) {
                    redirect($this->url_lang . $this->file_url);
                } else {
                    $meldungdata = $res->fetch_assoc();
                    require_once($url_ftp.'templates/top.php');
                    $this->view->renderMeldungShow($meldungdata);
                    require_once($url_ftp.'templates/bottom.php');
                }
            }
            if (!isset($request['get']['show'])) {
                $this->meldungForm();
            }
        }

    }
    private function meldungForm(): void
    {
        global $url_ftp, $request, $user_type, $userdata;
        if (count($this->currentRounds) == 0) {
            $_SESSION['error'] = vars('no_semester');
            redirect($this->url_lang . $this->file_url);
        } else {
            $round = isset($request['get']['r']) ? (int)$request['get']['r'] : 0;
            if ($round > 0) {
                $form = $this->view->renderMeldungForm($round);
                if ($form->isFilled()) {
                    # CHECK FOR ID
                    $check_for_id_req = $this->model->getMeldungByBewerberNummerAndRoundId($round, $request['db']['bewerbernummer']);
                    if ($check_for_id_req->num_rows > 0) {//$id exists already
                        $_SESSION['error'] = vars('correct_entries');
                        $chosen_data = $check_for_id_req->fetch_assoc();
                        $_SESSION['error'] = '' . vars('reported_spec') . '<br /> ' . vars('contact_lead') . '<br />';
                        $_SESSION['info'] = '' . vars('chosen_spec') . ':<br />';
                        $_SESSION['info'] .= '' . vars('vertiefung_1') . ': ' . $this->vertiefungs['vertiefung'][$chosen_data['vertiefung_1']] . '<br />';
                        $_SESSION['info'] .= '2. ' . vars('indent') . ': ' . $this->vertiefungs['vertiefung'][$chosen_data['vertiefung_2']] . '<br />';
                        $_SESSION['info'] .= '3. ' . vars('indent') . ': ' . $this->vertiefungs['vertiefung'][$chosen_data['vertiefung_3']] . '<br />';
                        $_SESSION['info'] .= '4. Vertiefung: ' . $this->vertiefungs['vertiefung_qs'][$chosen_data['vertiefung_4']];
                        unset($request['post']['submitted']);
                        redirect($this->url_lang . $this->file_url . 'Meldung/'.$round);
                    }
                    $request['sess']['info'] = vars('check_data_and_submit');
                    $confirmform = $this->view->renderConfirmMeldung($round);
                    if ($confirmform->isFilled()) {
                        if ($user_type > 0) {
                            $firstname = $userdata['firstname'];
                            $lastname = $userdata['lastname'];
                            $email = $userdata['contact_mail'];
                        } else {
                            $firstname = $request['post']['vorname'];
                            $lastname = $request['post']['nachname'];
                            $email = $request['post']['email'];
                        }
                        if ($user_type > 0 and !empty($userdata['matrikel'])) {
                            $matrikel = $userdata['matrikel'];
                        } else {
                            $matrikel = $request['post']['matrikel'];
                        }
                        $myhash = $this->model->insertMeldung($round, $matrikel, $request['post']['bewerbernummer'], $email, $lastname, $firstname, $request['post']['vertiefung_1'], $request['post']['vertiefung_2'], $request['post']['vertiefung_3'], $request['post']['vertiefung_4']);
                        if (!$myhash) {
                            unset($request['post']['checked']);
                            $request['sess']['error'] = vars('db_error');
                        }
                        $_SESSION['success'] = 'Vertiefungsfächer erfolgreich gemeldet.';
                        redirect($this->url_lang . $this->file_url . 'Meldung/erfolgreich/' . $myhash);
                    }
                }
            }
        }
        if ($round == 0 && $user_type < 2) {
            require_once($url_ftp.'templates/top.php');
            $this->view->renderCurrentRounds();
            require_once($url_ftp.'templates/bottom.php');
        }
    }
    private function chairView(): void
    {
        global $request, $user_type;
        if ($user_type < 2) {
            echo content(73);
            echo '<a href="' . $this->url_lang . $this->file_url . 'Meldung" role="button" class="btn btn-primary">' . vars('report_spec') . '</a>';
        }
        if ($user_type > 1) {
            $rounds = $this->model->getRounds();
            $request['get']['r'] = isset($request['get']['r']) ? (int)$request['get']['r'] : '';
            if (isset($rounds['round'][(int)$request['get']['r']])) {
                $get_round = (int)$request['db']['r'];
                $_SESSION['vertiefung_roundselect'] = $get_round;
            } elseif (isset($_SESSION['vertiefung_roundselect'])) {
                $get_round = $_SESSION['vertiefung_roundselect'];
            } else {
                $get_round = $rounds['round_max']['id'];
            }
            $verts = $this->model->getVerts();
            $request['get']['v'] = isset($request['get']['v']) ? (int)$request['get']['v'] : '';
            if (isset($verts['vert'][(int)$request['get']['v']])) {
                $get_vert = (int)$request['db']['v'];
                $_SESSION['vertiefung_vertselect'] = $get_vert;
            } elseif (isset($_SESSION['vertiefung_vertselect'])) {
                $get_vert = $_SESSION['vertiefung_vertselect'];
            } else {
                $get_vert = $verts['vert_max']['id'];
            }
            $studs = $this->model->getStuds($get_round, $get_vert);
            $this->view->setRounds($rounds['round']);
            $this->view->setVertiefung($verts['vert']);
            $this->view->setStuds($studs);
            $this->view->render($get_round, $get_vert);
        }
    }
}
