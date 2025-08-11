<?php

namespace App\controllers\studienpreise;

use App\models\studienpreise\StudienPreiseModel;
use App\views\studienpreise\StudienPreiseView;
use DateTime;
use PolyForm;

class StudienPreiseController
{
    public function __construct(protected StudienPreiseView $view, protected StudienPreiseModel $model, protected $url_lang, protected $file_url)
    {
    }

    public function handleRequest($request): void
    {
        global $url_ftp, $userdata;
        $awardsData = $this->model->getAwards();
        $propRounds = $this->model->getPropRounds(time());
        $latestRounds = $this->model->getLatestRounds();
        $abschlussTypes = $this->model->getAbschlussTypes();

        $preise = $awardsData['awards'];
        $preise_select = $awardsData['awardsSelect'];
        $prop_round = $propRounds;
        $round = $latestRounds['rounds'];
        $round_max = $latestRounds['roundMax'];
        $abschluss_type_options = $abschlussTypes;

        $request['get']['r'] = isset($request['get']['r']) ? (int)$request['get']['r'] : '';
        if (isset($round[(int)$request['get']['r']])) {
            $get_round = (int)$request['db']['r'];
        } else {
            $get_round = $round_max['id'];
        }

        if (isset($request['get']['delete'])) {
            $edit_lp = $this->model->query("SELECT * FROM lehre__preise__nominations WHERE lehrstuhl_id='" . $userdata['org'] . "' AND active AND id='" . $request['db']['delete'] . "'");
            if ($edit_lp->num_rows != 1) {
                $_SESSION['error'] = vars('not_found');
                redirect($this->url_lang . $this->file_url);
            } else {
                $this_lp = $edit_lp->fetch_assoc();
                if (!isset($prop_round[$this_lp['round_id']])) {
                    $_SESSION['error'] = vars('no_semester');
                    redirect($this->url_lang . $this->file_url);
                }

                if (isset($request['post']['deleted'])) {
                    $this->model->query("UPDATE lehre__preise__nominations SET active=0 WHERE lehrstuhl_id='" . $userdata['org'] . "' AND id='" . $request['get']['delete'] . "'");
                    $_SESSION['success'] = vars('nomination_deleted');
                    redirect($this->url_lang . $this->file_url);
                }
                if (!isset($request['post']['deleted'])) {
                    require_once($url_ftp . 'templates/top.php');
                    $this->view->renderDelete($this->url_lang, $this->file_url, $this_lp);
                    require_once($url_ftp . 'templates/bottom.php');
                }
            }
        }

        if (isset($request['get']['edit'])) {
            $edit_lp = $this->model->query("SELECT * FROM lehre__preise__nominations WHERE lehrstuhl_id='" . $userdata['org'] . "' AND active AND id='" . $request['db']['edit'] . "'");
            if ($edit_lp->num_rows != 1) {
                $_SESSION['error'] = vars('not_found');
                redirect($this->url_lang . $this->file_url);
            } else {
                $this_lp = $edit_lp->fetch_assoc();
                if (!isset($prop_round[$this_lp['round_id']])) {
                    $_SESSION['error'] = vars('no_semester');
                    redirect($this->url_lang . $this->file_url);
                }
                $awards_selected = explode('/', (string)$this_lp['award_id']);
                $date_abgabe = new DateTime($this_lp['abgabe']);

                $preis_nominierung = new PolyForm();
                $organisation_name = $userdata['org_name'];
                $preis_nominierung = $this->view->renderEdit($this->url_lang, $this->file_url, $prop_round, $this_lp, $preis_nominierung, $awards_selected, $preise_select, $abschluss_type_options, $preise, $date_abgabe, $organisation_name);

                if ($preis_nominierung->isFilled()) {
                    # DATE FORMATTING
                    $result = $this->model->saveNomination($this_lp['round_id'], $request['db']['edit']);

                    if ($result) {
                        $priceList = [];
                        foreach ($request['post']['awards_select'] as $value) {
                            $priceList[] = $preise[$value]['title'];
                        }
                        $priceList = implode(', ', $priceList);
                        $_SESSION['success'] = $request['post']['nachname'] . ', ' . $request['post']['vorname'] . ' wurde für den ' . $priceList . ' im ' . $prop_round[$this_lp['round_id']]['name'] . ' erfolgreich nominiert.';
                    } else {
                        $_SESSION['error'] = vars('nomination_error');
                    }
                    redirect($this->url_lang . $this->file_url);
                }
            }
        }

        if (isset($request['get']['nominierung'])) {
            if (empty($prop_round)) {
                $_SESSION['error'] = vars('no_semester');
                redirect($this->url_lang . $this->file_url);
            } else {
                $round = isset($request['get']['r']) ? (int)$request['get']['r'] : 0;
                # when only one round is open, select it for more convenience
                if ($round == 0 and count($prop_round) == 1) {
                    $round = key($prop_round);
                }

                if ($round > 0) {
                    if (!isset($prop_round[$round])) {
                        unset($request['get']['r']);
                        $round = 0;
                    } else {
                        $fields = ['nachname', 'vorname', 'email', 'address', 'phone', 'title_thesis', 'abschluss_art', 'awards_select', 'grade', 'abgabe', 'semester', 'nominator', 'cv', 'thesis', 'thesis_summary', 'begruendung', 'student_situation'];
                        foreach ($fields as $tmp_arr) {
                            $request['post'][$tmp_arr] ??= '';
                            $repair[$tmp_arr] = false;
                        }

                        $organisation_name = $userdata['org_name'];

                        $nomination_form = new PolyForm();
                        $nomination_form = $this->view->renderNomination($this->url_lang, $this->file_url, $prop_round, $round, $nomination_form, $preise_select, $abschluss_type_options, $organisation_name, $request, $preise);

                        // Handle form submission
                        if ($nomination_form->isFilled()) {

                            $success = $this->model->saveNomination($round);

                            if ($success) {
                                $_SESSION['success'] = vars('nomination_success');
                            } else {
                                $_SESSION['error'] = vars('nomination_error');
                            }
                            redirect($this->url_lang . $this->file_url);
                        }
                    }
                }
                if ($round == 0) {
                    require_once($url_ftp . 'templates/top.php');

                    $this->view->renderNoRoundForNomination($this->url_lang, $this->file_url, $prop_round);

                    require_once($url_ftp . 'templates/bottom.php');
                }    # ENDIF STEP == 0
            }
        }

        if (!isset($request['get']['nominierung']) && !isset($request['get']['edit']) && !isset($request['get']['delete'])) {
            $nominierung_query = "SELECT n.id, n.firstname, n.lastname, n.nominator, GROUP_CONCAT(a.title) as title FROM lehre__preise__nominations n JOIN lehre__preise__awards a ON n.award_id LIKE concat('%/',a.id,'/%') WHERE n.lehrstuhl_id='" . $userdata['org'] . "' AND n.round_id='" . $get_round . "' AND n.active GROUP BY n.id";
            $nominierungen = $this->model->query($nominierung_query);

            require_once($url_ftp . 'templates/top.php');
            $this->view->render($this->url_lang, $this->file_url, $nominierungen, $preise, $round, $get_round);
            require_once($url_ftp . 'templates/bottom.php');
        }
    }
}
