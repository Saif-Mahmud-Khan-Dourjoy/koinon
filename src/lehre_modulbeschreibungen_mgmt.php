<?php

global $url, $db, $url_lang, $url_ftp, $date_today;
const koinon_cms = true;


$access	= 4;
$rights = 13;
$module = 13;
require_once('includes/global.php');

$filename	=	'lehre_modulbeschreibungen_mgmt';
$dir		=	'lehre_general';
$subdir     =   'lehre_modulbeschreibungen';
$file_url   =   'Modulbeschreibungen/Verwaltung/';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

$js_datalist = '    <link href="'.$url.'css/select2.min.css" rel="stylesheet" />
                    <link href="'.$url.'css/select2-bootstrap.css" rel="stylesheet" />
                    <script src="'.$url.'js/select2.min.js"></script>
                    <script> $(document).ready(function() {
                        $("#chair").select2();
                        theme: "bootstrap4"
                    });
                                </script>';

$ab_type = [0 => vars('preselect_option'), 1 => vars("New Module"), 2 => vars("Change Module")];       # type
$ab_lang = [0 => vars('preselect_option'), 1 => vars('german'), 2 => vars('english'), 3 => 'Deutsch/Englisch'];
$ab_status = [0 => vars('preselect_option'), 1 => vars('notified_waiting for verification'), 2 => vars('verified_prerequisite_not_meet'), 3 => vars('verified_waiting_import'), 4 => vars('Imported_TUM_online')];
$duration_units = ['week', 'month'];
$yesno = [0 => vars('no'), 1 => vars('yes')];
$yesno_options = [1 => 'Ja', 2 => 'Nein'];
$bscmsc_opt = [0 => vars('preselect_option'), 1 => "B.Sc", 2 => "M.Sc."];
$yesno_opt = [1 => 'Ja', 2 => 'Nein'];
$course_of_studies = [-1 => vars('preselect_option'), 1 => 'B.Sc. Informatik', 2 => 'M.Sc. Informatik'];

$modul_number = [0 => vars('preselect_option'), 1 => 'Module_1', 2 => 'Module_2', 3 => 'Module_3', 4 => 'Module_4'];
$semester = [0 => vars('preselect_option'), 1 => 'Sem_1', 2 => 'Sem_2', 3 => 'Sem_3', 4 => 'Sem_4'];

# If $userdata['study_responsible_str'] is an empty string, we use '' instead so that `IN ('')` stays valid SQL (`IN ()` would be invalid).
# If it is not empty, we do not want quotes (because `IN ('1,2,3')` gets interpreted as though 1,2,3 was some kind of float)
/*$study_responsible_str_mod = $userdata['study_responsible_str_mod'];
if($study_responsible_str_mod == '')
    $study_responsible_str_mod = "''";*/

/*$moduleid_req = $db->query("SELECT * FROM modul_mgmt WHERE active");
$moduleid_sel[0] = vars('preselect_option');
while ($moduleid_tmp = $moduleid_req->fetch_assoc()){
    $moduleid_sel[$moduleid_tmp['moduleid']] = $moduleid_tmp['modul_name'];
}*/

# seems that there are not study_req and study_type for module administration

/*SETTINGS PART*/

if (isset($request['get']['settings'])) {

    $deputat_req = $db->query("SELECT id, art, faktor FROM lehrdeputat__sa_category WHERE active");
    $deputat_link = [];
    while ($deptmp = $deputat_req->fetch_assoc()) {
        $deputat_link[$deptmp['id']] = $deptmp['art'].' ('.$deptmp['faktor'].' SWS)';
    }

    if (isset($request['get']['del'])) {
        if ((int)$request['db']['del'] > 0) {
            $studiengang_req = $db->query("SELECT s.name as studiengang, s.kennzahl, s.short, a.type_duration, a.zulassung, a.meldung, a.questionnaire, a.graded_presentation, a.ansprechpartner, a.anschrift, a.ansprechpartner_mail FROM `lehre__abschlussarbeiten_studiengang` a JOIN studiengang s ON a.studiengang=s.id WHERE a.active AND a.id='".$request['db']['del']."'");
            if ($studiengang_req->num_rows != 1) {
                $_SESSION['error'] = vars('not_found');
                redirect($url_lang.$file_url.'Einstellungen');
            }
        }

        $studiengang = $studiengang_req->fetch_assoc();

        if (isset($request['db']['submit'])) {
            $db->query("UPDATE lehre__abschlussarbeiten_studiengang SET active=0 WHERE id='".$request['db']['del']."'");
            $_SESSION['success'] = vars('entry_deleted');
            redirect($url_lang.$file_url.'Einstellungen');
        }
        if (!isset($request['db']['submit'])) {
            require_once($url_ftp . 'templates/top.php');

            echo '<h1>'.vars('New Program - Settings').'</h1>';

            echo '<h2>'.vars('delete').'</h2>';

            $del_conf = new Form();
            $del_conf->initialize($url_lang.$file_url.'Einstellungen/?del='.$request['db']['del'], 'submit');
            $del_conf->input_fixed(vars('studiengang'), $studiengang['studiengang']);
            $del_conf->input_fixed(vars('Specialisation'), $yesno_opt['Specialisation']);
            $del_conf->input_fixed(vars('AoL'), $yesno_opt['AoL']);
            $del_conf->input_fixed(vars('ansprechpartner'), $studiengang['ansprechpartner']);
            $del_conf->transact(vars('delete'), $url_lang.$file_url.'Einstellungen');

            require_once($url_ftp . 'templates/bottom.php');
        }
    }


    if (isset($request['get']['edit'])) {
        $fields = ['studiengang', 'Specialisation', 'AoL', 'ansprechpartner', 'ansprechpartner_mail'];
        foreach ($fields as $tmp_arr) {
            $request['db'][$tmp_arr] ??= '';
            $repair[$tmp_arr] = false;
        }

        $studiengang_req = $db->query("SELECT * FROM studiengang WHERE active ORDER BY kennzahl ASC");
        $studiengang[0] = vars('preselect_option');
        while ($st_tmp = $studiengang_req->fetch_assoc()) {
            $studiengang[$st_tmp['id']] = $st_tmp['name']. ' ('.$st_tmp['kennzahl'].')';
        }


        if ((int)$request['db']['edit'] > 0) {
            $thesis_req = $db->query("SELECT a.duration_unit, a.type, a.type_duration, a.type_deputat, a.zulassung, a.meldung, a.questionnaire, a.graded_presentation, a.ft_ranking, a.central_upload, a.ansprechpartner, a.anschrift, a.ansprechpartner_mail, a.studiengang, a.abschlussid, m.ab_name, m.abschlussid FROM `lehre__abschlussarbeiten_studiengang` a JOIN abschluss_mgmt m ON m.abschlussid=a.abschlussid WHERE a.active AND m.active AND a.id='" . $request['db']['edit'] . "'");
            if ($thesis_req->num_rows != 1) {
                $_SESSION['error'] = vars('not_found');
                redirect($url_lang . $file_url . 'Einstellungen');
            }
            $thesis = $thesis_req->fetch_assoc();
        }

        $select_yesno = [1 => "yes", 0 => "no"];



        if (isset($request['db']['submit'])) {
            $error = 0;
            $error_append = '';
            if (empty($request['db']['studiengang']) || intval($request['db']['studiengang']) < 1) {
                $error++;
                $error_append = vars('error_studiengangsel');
                $repair['studiengang'] = true;
            }
            if (empty($request['db']['Specialisation']) || intval($request['db']['Specialisation']) < 1) {
                $error++;
                $error_append = vars('error_specialisation');
                $repair['specialisation'] = true;
            }
            if (empty($request['db']['AoL']) || !in_array($request['db']['AoL'], $duration_units)) {
                $error++;
                $error_append = vars('error_AoL');
                $repair['AoL'] = true;
            }
            if (empty($request['db']['ansprechpartner']) || strlen((string) $request['db']['ansprechpartner']) > 200) {
                $error++;
                $error_append = vars('error_ansprechpartnersel');
                $repair['ansprechpartner'] = true;
            }
            if (empty($request['db']['ansprechpartner_mail']) || strlen((string) $request['db']['ansprechpartner_mail']) > 200) {
                $error++;
                $error_append = vars('error_ansprechpartnermailsel');
                $repair['ansprechpartner_mail'] = true;
            }
            if ($error > 0) {
                unset($request['db']['submit']);
                $request['sess']['error'] = vars('enter_valid_data');
                $request['sess']['error'] .= $error_append;
            } else {
                if ((int)$request['db']['edit'] > 0) {
                    $inserttype = 'UPDATE';
                    $where_statement1 =  " WHERE id='" . $request['db']['edit'] . "'";
                } else {
                    $inserttype = 'INSERT INTO';
                    $where_statement1 = '';
                }
                //$request['db']['anschrift'] = nl2br($request['db']['anschrift']);

                $myquery = $inserttype." lehre__abschlussarbeiten_studiengang SET
studiengang='" . $request['db']['studiengang'] . "',
Specialisation='" . $request['db']['Specialisation'] . "',
AoL='" . $request['db']['AoL'] . "',
ansprechpartner='" . $request['db']['ansprechpartner'] . "',
ansprechpartner_mail='" . $request['db']['ansprechpartner_mail'] . "'
".$where_statement1;
                #add ft_ranking to the database
                $db->query($myquery);
                $_SESSION['success'] = vars('success_entriesupd');
                redirect($url_lang.$file_url.'Einstellungen');
            }
        }
        if (!isset($request['db']['submit'])) {
            if ((int)$request['db']['edit'] > 0) {
                $request['db']['studiengang'] = $thesis['studiengang'];
                $request['db']['Specialisation'] = $thesis['Specialisation'];
                $request['db']['AoL'] = $thesis['AoL'];
                $request['db']['ansprechpartner'] = $thesis['ansprechpartner'];
                $request['db']['ansprechpartner_mail'] = $thesis['ansprechpartner_mail'];
            }

            require_once($url_ftp . 'templates/top.php');

            echo '<h1>'.vars('Module Settings - New Program').'</h1>';

            $edit_conf = new Form();
            $edit_conf->initialize($url_lang.$file_url.'Einstellungen/?edit='.$request['db']['edit'], 'submit');
            $edit_conf->select('studiengang', $studiengang, $request['db']['studiengang'], $repair['studiengang']);
            $edit_conf->select('Degree Level', $ab_type);
            $edit_conf->radio('Specialisation', $select_yesno);
            $edit_conf->radio('AoL', $select_yesno);
            $edit_conf->input('ansprechpartner', $request['db']['ansprechpartner'], $repair['ansprechpartner']);
            $edit_conf->input('ansprechpartner_mail', $request['db']['ansprechpartner_mail'], $repair['ansprechpartner_mail']);
            $edit_conf->transact(vars('submit'), $url_lang.$file_url.'Einstellungen');

            require_once($url_ftp . 'templates/bottom.php');
        }
    }

    if (isset($request['db']['mgmt'])) {
        $abschluss_req = $db->query("SELECT * FROM abschluss_mgmt WHERE active");

        if (isset($request['db']['editing'])) {
            if ((int)$request['db']['editing'] > 0) {
                $abschluss_req = $db->query("SELECT * FROM abschluss_mgmt WHERE active AND id='".$request['db']['editing']."'");
                if ($abschluss_req->num_rows != 1) {
                    $_SESSION['error'] = vars('not_found');
                    redirect($url_lang.$file_url.'Einstellungen/mgmt');
                }
                $abschluss = $abschluss_req->fetch_assoc();

            }
            $fields = ['Name of Specialisation', 'Abbreviation', 'Degree Level', 'Programs'];
            foreach ($fields as $tmp_arr) {
                $request['db'][$tmp_arr] ??= '';
                $repair[$tmp_arr] = false;
            }
            if (isset($request['db']['submit'])) {
                $error = 0;
                $error_append = '';
                if (empty($request['db']['Name of Specialisation']) || intval($request['db']['Name']) < 1) {
                    $error++;
                    $error_append = vars('error');
                    $repair['Name'] = true;
                }
                if (empty($request['db']['Abbreviation']) || strlen((string) $request['db']['Abbreviation']) > 200) {
                    $error++;
                    $error_append = vars('error');
                    $repair['Abbreviation'] = true;
                }
                if ($request['post']['Degree level'] < 1 || !array_key_exists($request['db']['Degree Level'], $bscmsc_opt)) {
                    $error++;
                    $error_append = vars('error');
                    $repair['Degree Level'] = true;
                }

                if ($error > 0) {
                    unset($request['db']['submit']);
                    $request['sess']['error'] = vars('enter_valid_data');
                    $request['sess']['error'] .= $error_append;
                } else {
                    if ((int)$request['db']['editing'] > 0) {
                        $inserttype = 'UPDATE';
                        $where_statement1 = " WHERE id='" . $request['db']['editing'] . "'";
                    } else {
                        $inserttype = 'INSERT INTO';
                        $where_statement1 = '';
                    }
                    $myquery = $inserttype . " abschluss_mgmt SET abschlussid='" . $request['db']['abschlussid'] . "', ab_name='" . $request['db']['ab_name'] . "', exchange_prog='" . $request['db']['exchange_prog'] . "'" . $where_statement1;
                    $db->query($myquery);
                    $_SESSION['success'] = vars('success_entriesupd');
                    redirect($url_lang.$file_url.'Einstellungen/?mgmt');
                }
            }
            if (!isset($request['db']['submit'])) {
                if ((int)$request['db']['editing'] > 0) {
                    $request['db']['Name of Specialisation'] = $abschluss['Name of Specialisation'];
                    $request['db']['Abbreviation'] = $abschluss['Abbreviation'];
                    $request['db']['Degree level'] = $abschluss['Degree Level'];
                    $request['db']['Programs'] = $abschluss['Programs'];
                }

                require_once($url_ftp . 'templates/top.php');

                echo '<h1>Module Settings - New Specialisation</h1>';

                $add_ab = new Form();
                $add_ab->initialize($url_lang.$file_url.'Einstellungen/?mgmt&editing='.$request['db']['editing'], 'submit');
                $add_ab->input('Name of Specialisation', $repair['Name of Specialisation']);
                $add_ab->input('Abbreviation', $repair['Abbreviation']);
                $add_ab->select('Degree Level ', $bscmsc_opt);
                $add_ab->select('Studiengang ', $course_of_studies);

                $add_ab->transact(vars('submit'), $url_lang.$file_url.'Einstellungen/?mgmt');

                require_once($url_ftp . 'templates/bottom.php');
            }
        }
        if (isset($request['db']['delete'])) {
            $abschluss_req = $db->query("SELECT * FROM abschluss_mgmt WHERE active AND id='".$request['db']['delete']."'");
            if ($abschluss_req->num_rows != 1) {
                $_SESSION['error'] = vars('not_found');
                redirect($url_lang.$file_url.'Einstellungen/mgmt');
            }

            $abschluss = $abschluss_req->fetch_assoc();

            if (isset($request['db']['submit'])) {
                $db->query("UPDATE abschluss_mgmt SET active=0 WHERE id='".$request['db']['delete']."'");
                $_SESSION['success'] = vars('entry_deleted');
                redirect($url_lang.$file_url.'Einstellungen/?mgmt');
            }
            if (!isset($request['db']['submit'])) {
                require_once($url_ftp . 'templates/top.php');

                echo '<h1>Specialisation Settings</h1>';

                echo '<h2>'.vars('delete').'</h2>';

                $del_conf = new Form();
                $del_conf->initialize($url_lang.$file_url.'Einstellungen/?mgmt&delete='.$request['db']['delete'], 'submit');
                $del_conf->input_fixed(vars('Name_special'), $abschluss['ab_name']);
                $del_conf->input_fixed(vars('Abbreviation'), $abschluss['abschlussid']);
                $del_conf->input_fixed(vars('Programs'), $abschluss['exchange_prog']);
                $del_conf->transact(vars('delete'), $url_lang.$file_url.'Einstellungen');

                require_once($url_ftp . 'templates/bottom.php');
            }
        }
        if (!isset($request['db']['editing']) and !isset($request['db']['delete'])) {

            require_once($url_ftp . 'templates/top.php');

            echo '<div class="row">';
            echo '<div class="col-md-12">';
            echo '<p><a href="' . $url_lang . $file_url . 'Einstellungen/?mgmt&editing" class="btn btn-primary pull-right"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('Add Specialisation').'</a></p>';


            echo '<h1>'.vars('Module Settings - Specialisation').'</h1>';

            echo '<table class="table table-standard">';
            echo '<thead><tr><th>'.vars('Name_special').'</th><th>'.vars('Abbreviation').'</th><th>'.vars('Programs').'</th><th>'.vars('actions').'</th></tr></thead>';
            while ($abschluss = $abschluss_req->fetch_assoc()) {
                echo '<tr>';
                echo '<td>' . $abschluss['ab_name'] .'</td>';
                echo '<td class="pull-right"><a href="' . $url_lang . $file_url . 'Einstellungen/?mgmt&editing=' . $abschluss['id'] . '" class="btn btn-primary"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> '.vars('edit').'</a> <a href="' . $url_lang . $file_url . 'Einstellungen/?mgmt&delete=' . $abschluss['id'] . '" class="btn btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> '.vars('delete').'</a></td>';

                echo '</tr>';
            }
            echo '</table>';

            echo '<p><a href="' . $url_lang . $file_url . 'Einstellungen" class="btn btn-primary">'.vars('back').'</a></p>';

            echo '</div>';
            echo '<div class="col-md-6">';
            echo '</div>';
            echo '</div>';

            require_once($url_ftp . 'templates/bottom.php');

        }
    }

    if (!isset($request['get']['edit']) and !isset($request['get']['del']) and !isset($request['db']['mgmt'])) {

        $studiengang_req = $db->query("SELECT a.id, s.short, s.kennzahl, a.abschlussid, a.type_duration, a.duration_unit, a.zulassung, a.meldung, a.central_upload, a.questionnaire, a.graded_presentation,a.ft_ranking , a.ansprechpartner, a.ansprechpartner_mail FROM `lehre__abschlussarbeiten_studiengang` a JOIN studiengang s ON a.studiengang=s.id WHERE a.active ORDER BY s.kennzahl ASC, a.abschlussid ASC, a.type ASC");

        require_once($url_ftp . 'templates/top.php');

        echo '<h1>'.vars('Module Settings').'</h1>';

        echo '<div><a href="' . $url_lang . $file_url . 'Einstellungen/?edit" class="btn btn-primary"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('New Program').'</a>
    <a href="' . $url_lang . $file_url . 'Einstellungen/?mgmt" class="btn btn-primary"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('Specialisation').'</a></div>';
        echo'<br>';
        echo '<table class="table table-standard">';
        echo '<thead><tr><th>'.vars('Program').'</th><th>'.vars('Specialisation').'</th><th>'.vars('AoL').'</th><th>'.vars('ansprechpartner').'</th><th>'.vars('actions').'</th></tr></thead>';
        while ($studiengang = $studiengang_req->fetch_assoc()) {
            echo '<tr>';
            echo '<td>' . $studiengang['short'] . ' ('.$studiengang['kennzahl'].')</td>';
            //echo '<td>' . $ab_type_def[$studiengang['id']] . ' ('.$studiengang['abschlussid'].')</td>';
            echo '<td>' . $studiengang['type_duration'] . ' ' . vars($studiengang['duration_unit']) . ' </td>';
            echo '<td>' . $studiengang['ansprechpartner_mail'] . '</td>';
            echo '<td class="pull-right"><a href="' . $url_lang . $file_url . 'Einstellungen/?edit=' . $studiengang['id'] . '" class="btn btn-primary"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> '.vars('edit').'</a> <a href="' . $url_lang . $file_url . 'Einstellungen/?del=' . $studiengang['id'] . '" class="btn btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> '.vars('delete').'</a></td>';
            echo '</tr>';
        }
        echo '</table>';

        echo '<p><a href="' . $url_lang . $file_url . '" class="btn btn-primary">'.vars('back').'</a></p>';

        require_once($url_ftp . 'templates/bottom.php');
    }
}


/*END SETTINGS PART*/

/*EXPORT PART*/

if (isset($request['get']['export'])) {

}

/*END EXPORT*/


/* FILTERS MODIFICATIONS */
if (!isset($request['get']['settings'])) {
    $chair_req = $db->query("SELECT l.id, l.name FROM lehrstuhl l WHERE l.active ORDER BY l.deputat_req DESC, l.lrz ASC");
    $chair[0] = vars('all_chairs');
    $study_type[0] = vars('all_studiengänge');

    $view_sess_array = ["view_c", "view_t", "view_st", "view_status", "view_sem", "view_modnum"];
    foreach ($view_sess_array as $item) {
        $request['sess'][$item] ??= 0;
    }

    while ($chairtmp = $chair_req->fetch_assoc()) {
        $chair[$chairtmp['id']] = $chairtmp['name'];
    }
    if (isset($request['get']['c']) and array_key_exists($request['get']['c'], $chair)) {
        $_SESSION['view_c'] = $request['sess']['view_c'] = $request['db']['c'];
    }
    $selected_chair = (isset($request['sess']['view_c']) and $request['sess']['view_c'] != 0) ? 'AND a.lehrstuhl='.$request['sess']['view_c'] : '';

    if (isset($request['get']['t']) and array_key_exists($request['get']['t'], $ab_type)) {
        $_SESSION['view_t'] = $request['sess']['view_t'] = $request['db']['t'];
    }
    $selected_type = (isset($request['sess']['view_t']) and $request['sess']['view_t'] != 0) ? 'AND s.type='.$request['sess']['view_t'] : '';

    if (isset($request['get']['st']) and array_key_exists($request['get']['st'], $study_type)) {
        $_SESSION['view_st'] = $request['sess']['view_st'] = $request['db']['st'];
    }
    $selected_studytype = (isset($request['sess']['view_st']) and $request['sess']['view_st'] != 0) ? 'AND s.studiengang='.$request['sess']['view_st'] : '';

    if (isset($request['get']['sm']) and array_key_exists($request['get']['sm'], $semester)) {
        $_SESSION['view_sem'] = $request['sess']['view_sm'] = $request['db']['sm'];
    }
    $selected_type = (isset($request['sess']['view_sem']) and $request['sess']['view_sem'] != 0) ? 'AND s.sem='.$request['sess']['view_sem'] : '';

    if (isset($request['get']['mn']) and array_key_exists($request['get']['mn'], $modul_number)) {
        $_SESSION['view_modnum'] = $request['sess']['view_modnum'] = $request['db']['mn'];
    }
    $selected_type = (isset($request['sess']['view_modnum']) and $request['sess']['view_modnum'] != 0) ? 'AND s.modnum='.$request['sess']['view_modnum'] : '';

    if (isset($request['get']['status']) and array_key_exists($request['get']['status'], $ab_status)) {
        $_SESSION['view_status'] = $request['sess']['view_status'] = $request['db']['status'];
    } elseif (!isset($request['sess']['view_status']) || (isset($request['sess']['view_status']) and !array_key_exists($request['sess']['view_status'], $ab_status))) {
        $_SESSION['view_status'] = $request['sess']['view_status'] = 1;
    }


    $req_sem = $db->query("SELECT * FROM semester WHERE startdate<'".$date_today."' ORDER BY enddate DESC LIMIT 6");
    while ($semtmp = $req_sem->fetch_assoc()) {
        $sem[$semtmp['semesterid']] = $semtmp['title'];
    }
    $selected_sem = (isset($request['get']['s']) and array_key_exists($request['get']['s'], $sem)) ? $request['get']['s'] : max(array_keys($sem));

    $config['js'] = '<link href="'.$url.'/css/select2.min.css" rel="stylesheet" />
                    <script src="'.$url.'js/select2.min.js"></script>
                    <link href="'.$url.'css/select2.css" rel="stylesheet">
                    <link href="'.$url.'css/select2-bootstrap.css" rel="stylesheet">
                    <script> $(document).ready(function() {
                        $("#chair").select2();
                        theme: "bootstrap"
                    });
                   </script>';

    require_once($url_ftp.'templates/top.php');
    echo content(93);

    echo '<p class="pull-right">';
    echo '<a href="'.$url_lang.$file_url.'Einstellungen" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('export').'</a></p>';
    echo '<a href="'.$url_lang.$file_url.'Einstellungen" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-cog" aria-hidden="true"></span> '.vars('settings').'</a></p>';
    echo '<p style="clear:both;"></p>';

    # FILTERING
    echo '<div class="panel panel-default">';
    echo '<div class="panel-heading">Filter</div>';
    echo '<div class="panel-body">';
    echo '<form class="form-horizontal" method="get">';
    echo '<div class="form-group">';

    function printSelect($options, $id, $urlparam, $size, $allowAll = null, $add_classes = '')
    {
        global $request;

        echo '<div class="col-sm-'.$size.'">';
        echo '<select id="'.$id.'" name="'.$id.'" class="form-select input-sm'.$add_classes.'" onchange="window.location.href=\'?'.$urlparam.'=\' + this.options[this.selectedIndex].value">';
        if ($allowAll) {
            echo '<option value="0">'.$allowAll.'</option>';
        }
        foreach ($options as $key => $title) {
            if (!$allowAll || $key != 0) {
                echo '<option value="'.$key.'"';
                if ($key == $request['sess']['view_'.$urlparam]) {
                    echo ' selected';
                }
                echo '>'.$title.'</option>';
            }
        }
        echo '</select>';
        echo '</div>';
    }

    printSelect($ab_status, 'status', 'status', 3);                                     # status
    printSelect($study_type, 'study', 'st', 3, vars('all_studiengänge'));           # study program
    printSelect($ab_type, 'type', 't', 2, vars('all_arten'));                       # type
    printSelect($chair, 'chair', 'c', 4, null, ' select_searchable');  # chair
    printSelect($semester, 'semester', 'c', 4);                                         # semester
    printSelect($modul_number, 'module_num', 'c', 4);                                   # module number

    echo '</div>';
    echo '</form>';
    echo '</div>';
    echo '</div>';

    $view_status = $request['sess']['view_status'];

    if ($view_status == 0) {
        echo '<h2>'. vars('notf_waitverf') . '</h2>';
        #$add_req = 'AND a.student_approved=0 AND a.status=1';
    } elseif ($view_status == 1) {
        echo '<h2>'. vars('verf_pre_notmeet') . '</h2>';
        #$add_req = 'AND a.student_approved AND a.status=1';
    } elseif ($view_status == 2) {
        echo '<h2>'. vars('verf_waitTUMon') . '</h2>';
        #$add_req = 'AND a.student_approved AND a.status=2';
    } elseif ($view_status == 3) {
        echo '<h2>'. vars('imported_TUMon') . '</h2>';
    }

    if ($view_status == 3 or $view_status == 4) {
        echo '<div class="row">';
        echo '<form class="form-horizontal" method="get">';
        echo '<div class="form-group">';
        echo '<label for="filter" class="col-sm-4 control-label" style="margin-left: 10px;">'.vars('choose_sem').'</label>';
        echo '<div class="col-sm-4">';
        echo '<select id="semester" name="semester" class="form-select input-sm" onchange="window.location.href=\'?s=\' + this.options[this.selectedIndex].value">';
        foreach ($sem as $key => $title) {
            echo '<option value="' . $key . '"';
            if ($key == $selected_sem) {
                echo ' selected';
            }
            echo '>' . $title . '</option>';
        }
        echo '</select>';
        echo '</div>';
        echo '</div>';
        echo '</form>';
        echo '</div>';
    }

    echo '<table class="table table-striped">';

    # add this patch of code?, check lehre_abschlungsarbeiten_mgmt



    echo '</table>';

    require_once($url_ftp.'templates/bottom.php');


}
