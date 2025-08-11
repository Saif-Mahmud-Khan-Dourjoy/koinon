<?php

namespace koinon\key_figures\Controllers;

use DateMalformedStringException;
use DateTime;
use koinon\key_figures\models\KPIsTeachingModel;
use koinon\key_figures\views\KPIsTeachingView;

class KPIsTeachingController
{
    private readonly string $url_lang;
    private readonly string $file_url;
    private readonly string $url_ftp;

    /**
     * @var array{value: DateTime|string|null, id: int|null}
     */
    private array $semester_max;
    /**
     * @var array<int, string>
     */
    private array $semester;
    /**
     * @var array<string, int>
     */
    private array $semester_tumonline;
    private string|int|null $get_round = null;
    private string $selected_view;

    /**
     * @var array<int|string, array{
     *          chair: float|int|string,
     *          req: string|int|float,
     *          fa: float|int|string,
     *          kostenstelle: float|int|string,
     *          faid: float|int|string
     *      }>
     */
    private array $chairs;

    /**
     * @var array<int|string, string>
     */
    private array $department;

    /**
     * @var array<int, int>
     */
    private array $chair_id;

    /**
     * @param array{
     *      db: array{update_semesterview?: mixed, v?: string},
     *      post: array{semester?: array<int|string, mixed>},
     *      sess: array{kap_roundselect?: string, kap_viewselect?: string},
     *      get: array{v?: string, v2?: string}
     *  } $request
     * @throws DateMalformedStringException
     */
    public function __construct(
        private readonly KPIsTeachingView  $view,
        private readonly KPIsTeachingModel $model,
        private readonly array $request
    ) {
        global $url_lang,$url_ftp,$file_url;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->url_ftp = $url_ftp;
        $this->loaddata($this->request);
    }

    /**
     * @param array{
     *     db: array{update_semesterview?: mixed, v?: string},
     *     post: array{semester?: array<int|string, mixed>},
     *     sess: array{kap_roundselect?: string, kap_viewselect?: string},
     *     get: array{v?: string, v2?: string}
     * } $request
     * @return void
     * @throws DateMalformedStringException
     */
    private function loaddata(array $request): void
    {

        $semesterData = $this->model->getCompletedActiveSemesters();

        $this->semester = $semesterData['semester'];
        $this->semester_tumonline = $semesterData['semester_tumonline'];
        $this->semester_max = $semesterData['semester_max'];

        if (empty($this->semester)) {
            $_SESSION['error'] = vars('no_active_semesters_found');
            return;
        }

        /* SELECT ROUND */

        if (isset($request['db']['update_semesterview']) and isset($request['post']['semester'])) {
            $this->get_round = '';
            foreach ((array)$request['post']['semester'] as $rid) {
                if (!empty($this->get_round)) {
                    $this->get_round .= ',';
                }
                $this->get_round .= $rid;
            }
            $_SESSION['kap_roundselect'] = $this->get_round;
            $request['sess']['kap_roundselect'] = $this->get_round;
        }
        $request['get']['v2'] ??= 'data';
        if (isset($request['sess']['kap_roundselect'])) {
            $this->get_round = (string)$request['sess']['kap_roundselect'];
        } else {
            $this->get_round  = $this->semester_max['id'];
        }


        $my_views = ["overview", "deputat", "pruefung", "ab"];
        $request['get']['v'] ??= '';
        if (in_array($request['get']['v'], $my_views)) {
            $this->selected_view  = isset($request['db']['v']) ? (string)$request['db']['v'] : 'overview';
            $_SESSION['kap_viewselect'] = $this->selected_view;
        } elseif (isset($request['sess']['kap_viewselect'])) {
            $this->selected_view = (string)$request['sess']['kap_viewselect'];
        } else {
            $this->selected_view  = "overview";
        }

        $chairData = $this->model->getActiveChairsWithDepartments();
        $this->chairs = $chairData['chairs'];
        $this->chair_id = $chairData['lsid'];
        $this->department = $chairData['fa'];

    }

    /**
     * @param array<string, array<string,string|int>> $request
     * @return void
     */
    public function handlerequest(array $request): void
    {
        if (isset($request['db']['import'])) {
            $this->import($request);
        }
        if (!isset($request['db']['import'])) {
            $this->overview($request);
        }
    }

    /**
     * @param array<string, array<string,string|int>> $request
     * @return void
     */
    private function overview(array $request): void
    {
        $overall_chart = '';
        $quot_sws_chart = '';
        $quot_pruef_chart = '';
        $quot_median_chart = '';
        $myPruefData = [];
        $sum_weighted_credits = 0;
        $department = [];
        $dep_total = null;
        $mykap = [];

        if ($this->selected_view == 'overview') {

            $teachingData = $this->model->getTeachingLoadData((string)$this->get_round);
            $mykap = $teachingData['chairs'];
            $department = $teachingData['departments'];


            $dep_total = $this->model->getTotalTeachingLoad((string)$this->get_round);



            $examData = $this->model->getAggregatedExamData((string)$this->get_round);
            if (!$examData) {
                $_SESSION['error'] = vars('no__examdata');
                redirect($this->url_lang);
                exit();
            }
            $myPruefData = $examData['myPruefData'];
            $sum_weighted_credits = $examData['sum_weighted_credits'];

            $col_fa = [2 => 'blue', 3 => 'orange', 4 => 'green', 5 => 'red', 6 => 'brown', 7 => 'yellow', 8 => 'violet', 9 => 'black'];




            foreach ($this->chairs as $lsid => $lsval) {
                if (isset($myPruefData[$lsid]) and isset($mykap[$lsid])) {
                    $dep_total['lehrverpflichtung'] ??= 0;
                    $dep_total['submitted_sws'] ??= 0;
                    $sws_meldung = $dep_total['lehrverpflichtung'] != 0 ? $mykap[$lsid]['lehrverpflichtung'] / $dep_total['lehrverpflichtung'] * 100 : 0;
                    $sws_tot = $dep_total['submitted_sws'] != 0 ? ($mykap[$lsid]['lv_isttot']) / $dep_total['submitted_sws'] * 100 : 0;
                    $quot_sws = $sws_tot != 0 ? $sws_meldung / $sws_tot : 0;
                    $pruef_perc = $sum_weighted_credits != 0 ? $myPruefData[$lsid]['weighted_credits'] / $sum_weighted_credits * 100 : 0;
                    $quot_pruef = $sws_tot != 0 ? $pruef_perc / $sws_tot : 0;
                    $median_quot = ($quot_sws + $quot_pruef) / 2;

                    $overall_chart .= "['".$lsval['chair']."', ".$quot_pruef.", ".$quot_sws.", ".$median_quot.", '".$mykap[$lsid]['fid']."', ".$median_quot."],";
                    $quot_sws_chart .= "['".$lsval['chair']."', ".$quot_sws.", '".$mykap[$lsid]['fid']."', ".$quot_sws."],";
                    $quot_pruef_chart .= "['".$lsval['chair']."', ".$quot_pruef.", '".$mykap[$lsid]['fid']."', ".$quot_pruef."],";
                    $quot_median_chart .= "['".$lsval['chair']."', ".$median_quot.", '".$mykap[$lsid]['fid']."', ".$median_quot."],";
                }
            }
            global $config;
            $config['js'] .= "<script>
        google.charts.load('current', {packages: ['corechart', 'bar']});
        google.charts.setOnLoadCallback(drawBasic);
        
        function drawBasic() {
            var dataoverall = google.visualization.arrayToDataTable([['Lehrstuhl', 'Prüffälle', 'SWS', 'Gemittelt', { role: 'style' }, { role: 'annotation' } ],".$overall_chart."]);
            var datapruef = google.visualization.arrayToDataTable([['Lehrstuhl', 'Prüffälle', { role: 'style' }, { role: 'annotation' } ],".$quot_pruef_chart."]);
            var datasws = google.visualization.arrayToDataTable([['Lehrstuhl', 'SWS', { role: 'style' }, { role: 'annotation' } ],".$quot_sws_chart."]);
            var datamedian = google.visualization.arrayToDataTable([['Lehrstuhl', 'Gemittelt', { role: 'style' }, { role: 'annotation' } ],".$quot_median_chart."]);
            
            var chart1 = new google.visualization.ColumnChart(document.getElementById('ls_details'));
            var options1 = {title: 'Prozentuale Verteilung der Lehrlast, Quotient SWS, Quotient Prüffälle / Deputat und Median',height: 500,legend: { position: 'none' },};
            chart1.draw(dataoverall, options1);
            
            var chart2 = new google.visualization.ColumnChart(document.getElementById('ls_pruef'));
            var options2 = {title: 'Prozentuale Verteilung der Lehrlast, Quotient Prüffälle / Deputat',height: 500,legend: { position: 'none' },};
            chart2.draw(datapruef, options2);
            
            var chart3 = new google.visualization.ColumnChart(document.getElementById('ls_sws'));
            var options3 = {title: 'Prozentuale Verteilung der Lehrlast, Quotient SWS',height: 500,legend: { position: 'none' },};
            chart3.draw(datasws, options3);
            
            var chart4 = new google.visualization.ColumnChart(document.getElementById('ls_median'));
            var options4 = {title: 'Prozentuale Verteilung der Lehrlast, Quotienten-Median',height: 500,legend: { position: 'none' },};
            chart4.draw(datamedian, options4);
        }
        </script>";
        }

        $this->view->renderNavigationMenu(
            $this->semester,
            explode(',', (string)$this->get_round),
            $this->selected_view,
            $this->url_lang,
            $this->file_url,
            $this->url_ftp,
            $request
        );




        if ($this->selected_view == 'overview') {
            $this->view->renderOverview(
                $request,
                $this->url_lang,
                $this->file_url,
                $this->chairs,
                $myPruefData,
                $mykap,
                $dep_total,
                $sum_weighted_credits
            );

        }

        if ($this->selected_view == 'deputat') {


            // MOST AWESOME SCRIPT FOR JOIN-UPDATE TO CALC OVERALL SUMS WITHOUT LUFV LIMITATIONS
            //        UPDATE `lehrdeputat__user` t JOIN
            //        (SELECT u.user_id as seluid, u.round_id as selrid, SUM(c.faktor) as sumfak FROM `lehrdeputat__user` u JOIN lehrdeputat__arbeiten a ON u.user_id=a.user_id AND u.round_id=a.round_id JOIN lehrdeputat__sa_category c ON a.sa_category=c.id WHERE a.active AND u.active GROUP BY u.id) as j ON t.user_id=j.seluid AND t.round_id=j.selrid
            //SET t.total_ab=j.sumfak

            $teachingLoad = $this->model->getChairTeachingLoad((string)$this->get_round);
            if ($teachingLoad !== null) {
                foreach ($teachingLoad as $chairId => $data) {
                    $mykap[$chairId]['lehrverpflichtung'] = $data['lehrverpflichtung'];
                    $mykap[$chairId]['submitted_lv'] = $data['submitted_lv'];
                    $mykap[$chairId]['submitted_ab'] = $data['submitted_ab'];
                    $mykap[$chairId]['total_ab'] = $data['total_ab'];
                    $mykap[$chairId]['lv_ist'] = $data['submitted_ab'] + $data['submitted_lv'];
                    $mykap[$chairId]['lv_isttot'] = $data['total_ab'] + $data['submitted_lv'];
                }
            }


            $this->view->renderTeachingLoadTable($this->chairs, $mykap);
        }

        if ($this->selected_view == 'pruefung') {

            $myPruefData = [];
            $sum_weighted_credits = 0;
            $detailed_exam_data = $this->model->getDetailedExamData((string)$this->get_round);
            if ($detailed_exam_data !== null) {
                $myPruefData = $detailed_exam_data['myPruefData'];
                $sum_weighted_credits = $detailed_exam_data['sum_weighted_credits'];
            }
            $assignedExamData = $this->model->getAssignedExamData((string)$this->get_round);
            if ($assignedExamData !== null) {
                foreach ($assignedExamData['myPruefData'] as $chairId => $data) {
                    // Add assigned exam data to the existing exam data
                    if (!isset($myPruefData[$chairId])) {
                        $myPruefData[$chairId] = $data;
                    } else {
                        $myPruefData[$chairId]['teilnehmer'] += $data['teilnehmer'];
                        $myPruefData[$chairId]['weighted_credits'] += $data['weighted_credits'];
                    }
                }
                $sum_weighted_credits += $assignedExamData['sum_weighted_credits'];
            }




            $this->view->renderExamView(
                $this->chairs,
                $myPruefData,
                $sum_weighted_credits,
                $this->department,
                $this->url_lang,
                $this->file_url
            );
        }



        if ($this->selected_view == 'ab') {
            $sacat = $this->model->getActiveWorkCategories();

            $req_ab = $this->model->getStudentWorkStats((string)$this->get_round, $this->chairs);
            $sacat = [...$sacat, ...$req_ab['categoryTotals']];

            $this->view->renderStudentWorkTable($sacat, $req_ab['workData']);
        }


        $this->view->botttomView($this->url_ftp, $request);
    }

    /**
     * @param array<string, array<string,string|int>> $request
     * @return void
     */
    private function import(array $request): void
    {
        global $config;
        {
            $fields = ['tumonline_csv', 'title'];
            foreach ($fields as $tmp_arr) {
                $request['post'][$tmp_arr] ??= '';
                $repair[$tmp_arr] = false;
            }

            if (isset($request['db']['submitted'])) {
                $error = 0;
                if (empty($request['post']['title'])) {
                    $error++;
                    $repair['title'] = true;
                }
                if (!empty($_FILES["tumonline_csv"]["name"])) {
                    if (!in_array($_FILES["tumonline_csv"]["type"], $config['mime_csv']) or ($_FILES["tumonline_csv"]["size"] > $config['max_filesize'])
                    ) {
                        $error++;
                        $repair['tumonline_csv'] = true;
                    }
                } else {
                    $error++;
                    $repair['tumonline_csv'] = true;
                }

                if ($error > 0) {
                    unset($request['db']['submitted']);
                    $request['sess']['error'] = vars('correct_entries');
                } else {
                    global $userdata;

                    $import = $this->model->importExamData((string)$request['db']['title'], $_FILES['tumonline_csv']['tmp_name'], $this->chair_id, $this->semester_tumonline, $userdata['id']);
                    $not_imported_chairs = $import['not_imported_chairs'];
                    $errors_import = $import['errors'];


                    $_SESSION['success'] = vars('uploaded');
                    if ($not_imported_chairs) {
                        $_SESSION['warning'] = ''.vars('not_imported').':<br>'.$not_imported_chairs;
                    }
                    if ($errors_import > 0) {
                        $_SESSION['success'] .= '<\ br>'.$errors_import.' '.vars('line_skip');
                    }
                    redirect($this->url_lang.$this->file_url.'Import');
                }
            }

            if (isset($request['db']['delete'])) {
                $import_set = $this->model->getImportById($request['db']['delete']);
                if (!($import_set)) {
                    $_SESSION['error'] = vars('not_found');
                    redirect($this->url_lang.$this->file_url.'Import');
                }


                if (isset($request['db']['confirmed'])) {

                    $this->model->deleteImportById($request['db']['delete']);
                    $_SESSION['success'] = vars('entry_deleted');
                    redirect($this->url_lang.$this->file_url.'Import');
                }
                if (!isset($request['db']['confirmed'])) {
                    $this->view->renderConfirmDeleteView($this->url_ftp, $this->url_lang, $this->file_url, $import_set);
                }
            }

            if (!isset($request['db']['submitted']) and !isset($request['db']['delete'])) {
                $importedExams = $this->model->getImportedExamsData();
                $this->view->renderImportView(
                    $importedExams,
                    $repair,
                    $request,
                    $this->url_lang,
                    $this->file_url,
                    $this->url_ftp
                );
            }
        }
    }

}
