<?php

global $userdata, $db, $url_ftp, $url_lang, $request;
const koinon_cms = true;

$access	= 4;
$rights = 13;
$module = 13;
require_once('includes/global.php');

$filename	=	'thesis_config';
$dir		=	'thesis';
$subdir     =   'thesis_management';
$file_url   =   'Theses/Config/';


require_once 'thesis/models/ThesisConfigModel.php';
require_once 'thesis/controllers/ThesisConfigController.php';
require_once 'thesis/views/ThesisConfigView.php';

$controller = new ThesisConfigController($url_lang, $file_url, $db);
$controller->handleRequest($request, $url_ftp);
/*
$ab_type = [0 => vars('preselect_option'), 1 => "Bachelor's Thesis", 2 => "Master's Thesis", 3 => "Studienarbeit"];
$yesno = [0 => vars('no'), 1 => vars('yes')];
$yesno_options = [1 => vars('yes'), 2 => vars('no')];

$study_responsible_str = $userdata['study_responsible_str'];
if ($study_responsible_str == '') {
    $study_responsible_str = "''";
}

$abschlussid_req = $db->query("SELECT * FROM abschluss_mgmt WHERE active");
$abschlussid_sel[0] = vars('preselect_option');
while ($abschlussid_tmp = $abschlussid_req->fetch_assoc()) {
    $abschlussid_sel[$abschlussid_tmp['abschlussid']] = $abschlussid_tmp['ab_name'];
}
*/
/*
$study_req = $db->query("SELECT a.id, s.id as studiengangid, m.exchange_prog, m.abschlussid as ab_id, m.ab_name, s.name, s.kennzahl, a.type, a.abschlussid, a.type_duration, a.duration_unit, a.meldung, a.questionnaire, a.zulassung, a.presentation_req, a.graded_presentation, a.ft_ranking, a.ansprechpartner, a.ansprechpartner_mail FROM lehre__abschlussarbeiten_studiengang a JOIN studiengang s ON a.studiengang=s.id JOIN abschluss_mgmt m ON m.abschlussid=a.abschlussid WHERE s.active AND a.active AND m.active ORDER BY a.studiengang, a.type");
$study_type_select[0] = vars('preselect_option');
while ($study_tmp = $study_req->fetch_assoc()) {
    if ($study_tmp['exchange_prog'] == 1) {
        $addon_erasmus = ' ('. $study_tmp['ab_name']. ')';
    } else {
        $addon_erasmus = '';
    }
    $study_type_select[$study_tmp['id']] = $ab_type[$study_tmp['type']].$addon_erasmus.' '.$study_tmp['name'];
    if (in_array($study_tmp['studiengangid'], $userdata['study_responsible'])) {
        $study_type[$study_tmp['studiengangid']] = $study_tmp['name'];
    }
    $study_type_by_id[$study_tmp['id']] = $study_tmp['name'];
    $study_type_contact[$study_tmp['id']] = $study_tmp['ansprechpartner'];
    $ab_type_def[$study_tmp['id']] = $ab_type[$study_tmp['type']].$addon_erasmus;
    $ab_type_duration[$study_tmp['id']] = $study_tmp['type_duration'];
    $ab_duration_unit[$study_tmp['id']] = $study_tmp['duration_unit'];
    $meldung_required[$study_tmp['id']] = $study_tmp['meldung'] == 1;
    $zulassung_required[$study_tmp['id']] = $study_tmp['zulassung'] == 1;
    $graded_presentation[$study_tmp['id']] = $study_tmp['graded_presentation'] == 1;
    $presentation_req[$study_tmp['id']] = $study_tmp['presentation_req'] == 1;
    $questionnaire_required[$study_tmp['id']] = $study_tmp['questionnaire'] == 1;
    $ansprechpartner_mail[$study_tmp['id']] = $study_tmp['ansprechpartner_mail'];
    $ab_tumonline_ref[$study_tmp['kennzahl']][$study_tmp['abschlussid']][] = $study_tmp['id'];
    $study_to_type[$study_tmp['studiengangid']][$study_tmp['type']] = true;
}
*/
/*
$deputat_req = $db->query("SELECT id, art, faktor FROM lehrdeputat__sa_category WHERE active");
$deputat_link = [];
while ($deptmp = $deputat_req->fetch_assoc()) {
    $deputat_link[$deptmp['id']] = $deptmp['art'] . ' (' . $deptmp['faktor'] . ' SWS)';
}
*/

/*
if (isset($request['get']['del'])) {
    if ((int)$request['db']['del'] > 0) {
        $studiengang_req = $db->query("SELECT s.name as studiengang, s.kennzahl, s.short, a.type_duration, a.zulassung, a.meldung, a.questionnaire, a.presentation_req, a.graded_presentation, a.ansprechpartner, a.anschrift, a.ansprechpartner_mail FROM `lehre__abschlussarbeiten_studiengang` a JOIN studiengang s ON a.studiengang=s.id WHERE a.active AND a.id='" . $request['db']['del'] . "'");
        if ($studiengang_req->num_rows != 1) {
            $_SESSION['error'] = vars('not_found');
            redirect($url_lang . $file_url);
        }
    }

    $studiengang = $studiengang_req->fetch_assoc();

    $del_conf = new PolyForm();
    echo '<h1>' . vars('thesis_settings') . '</h1>';
    echo '<h2>' . vars('delete') . '</h2>';

    $del_conf->initialize($url_lang . $file_url . '?del=' . $request['db']['del']);
    $del_conf->input_fixed(vars('studiengang'), $studiengang['studiengang']);
    $del_conf->input_fixed(vars('kennzahl_tumonline'), $studiengang['kennzahl']);
    $del_conf->input_fixed(vars('ansprechpartner'), $studiengang['ansprechpartner']);
    $del_conf->transact(vars('delete'), $url_lang . $file_url);
    if ($del_conf->isFilled()) {
        $db->query("UPDATE lehre__abschlussarbeiten_studiengang SET active=0 WHERE id='" . $request['db']['del'] . "'");
        $_SESSION['success'] = vars('entry_deleted');
        redirect($url_lang . $file_url);
    }

}
*/
/*
if (isset($request['get']['edit'])) {
    $fields = ['studiengang', 'abschlussid', 'duration_unit', 'type', 'type_duration', 'type_deputat', 'location', 'mandatory_expose', 'central_upload', 'zulassung', 'meldung', 'questionnaire', 'presentation_req', 'graded_presentation', 'ft_ranking', 'sperrvermerk', 'ansprechpartner', 'anschrift', 'ansprechpartner_mail', 'extension_mail', 'double_title', 'two_examiners', 'initial_language', 'sdg_question'];
    foreach ($fields as $tmp_arr) {
        $request['db'][$tmp_arr] ??= '';
        $repair[$tmp_arr] = false;
    }

    $studiengang_req = $db->query("SELECT * FROM studiengang WHERE active ORDER BY kennzahl");
    $studiengang[0] = vars('preselect_option');
    while ($st_tmp = $studiengang_req->fetch_assoc()) {
        $studiengang[$st_tmp['id']] = $st_tmp['name'] . ' (' . $st_tmp['kennzahl'] . ')';
    }


    if ((int)$request['db']['edit'] > 0) {
        $thesis_req = $db->query("SELECT a.duration_unit, a.type, a.type_duration, a.type_deputat,a.location, a.mandatory_expose, a.zulassung, a.meldung, a.questionnaire, a.presentation_req, a.graded_presentation, a.ft_ranking, a.double_title, a.central_upload, a.sperrvermerk, a.two_examiners, a.initial_language, a.ansprechpartner, a.anschrift, a.ansprechpartner_mail, a.extension_mail, a.studiengang, a.abschlussid, a.sdg_question, m.ab_name, m.abschlussid FROM `lehre__abschlussarbeiten_studiengang` a JOIN abschluss_mgmt m ON m.abschlussid=a.abschlussid WHERE a.active AND m.active AND a.id='" . $request['db']['edit'] . "'");
        if ($thesis_req->num_rows != 1) {
            $_SESSION['error'] = vars('not_found');
            redirect($url_lang . $file_url);
        }
        $thesis = $thesis_req->fetch_assoc();
    }
    $select_type_duration = [0 => vars('preselect_option'), "month" => vars('month'), "week" => vars('week')];
    $select_yesno = [1 => vars('yes'), 0 => vars('no')];
    $select_three = [2 => vars('only_one_examiner'), 1 => vars('two_examiners'), 0 => vars('one_mandatory_examiner')];
    $duration_units = ['week', 'month'];
    $location_options = ['BY' => 'Bayern', 'BW' => 'Baden-Württemberg'];


    if (isset($request['db']['submit'])) {
        $error = 0;
        $error_append = '';
        if (!isset($request['db']['sdg_question']) || !in_array($request['db']['sdg_question'], [0, 1])) {
            $error++;
            $error_append .= vars('sdg_question');
        }
        if (empty($request['db']['studiengang']) or intval($request['db']['studiengang']) < 1) {
            $error++;
            $error_append = vars('error_studiengangsel');
            $repair['studiengang'] = true;
        }
        if (empty($request['db']['type']) or intval($request['db']['type']) < 1) {
            $error++;
            $error_append = vars('error_studiengangsel');
            $repair['type'] = true;
        }
        if (empty($request['db']['type_duration']) or intval($request['db']['type_duration']) < 1) {
            $error++;
            $error_append = vars('error_durationsel');
            $repair['type_duration'] = true;
        }
        if (empty($request['db']['duration_unit']) or !in_array($request['db']['duration_unit'], $duration_units)) {
            $error++;
            $error_append = vars('error_durationunitsel');
            $repair['duration_unit'] = true;
        }
        if (empty($request['db']['ansprechpartner']) or strlen((string) $request['db']['ansprechpartner']) > 200) {
            $error++;
            $error_append = vars('error_ansprechpartnersel');
            $repair['ansprechpartner'] = true;
        }
        if (empty($request['db']['ansprechpartner_mail']) or strlen((string) $request['db']['ansprechpartner_mail']) > 200) {
            $error++;
            $error_append = vars('extension_mail');
            $repair['ansprechpartner_mail'] = true;
        }
        if (empty($request['db']['extension_mail']) or strlen((string) $request['db']['extension_mail']) > 200) {
            $error++;
            $error_append = ' ' . vars('extension_mail');
            $repair['extension_mail'] = true;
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
            $request['db']['anschrift'] = nl2br((string) $request['db']['anschrift']);

            $myquery = $inserttype . " lehre__abschlussarbeiten_studiengang SET
                                                    studiengang='" . $request['db']['studiengang'] . "',
                                                    abschlussid='" . $request['db']['abschlussid'] . "',
                                                    type='" . $request['db']['type'] . "',
                                                    type_duration='" . $request['db']['type_duration'] . "',
                                                    duration_unit='" . $request['db']['duration_unit'] . "',
                                                    type_deputat='" . $request['db']['type_deputat'] . "',
                                                    location='" . $request['db']['location'] . "',
                                                    mandatory_expose='" . $request['db']['mandatory_expose'] . "',
                                                    zulassung='" . $request['db']['zulassung'] . "',
                                                    meldung='" . $request['db']['meldung'] . "',
                                                    central_upload='" . $request['db']['central_upload'] . "',
                                                    questionnaire='" . $request['db']['questionnaire'] . "',
                                                    presentation_req='" . $request['db']['presentation_req'] . "',
                                                    graded_presentation='" . $request['db']['graded_presentation'] . "',
                                                    ft_ranking='" . $request['db']['ft_ranking'] . "',
                                                    double_title='" . $request['db']['double_title'] . "',
                                                    sperrvermerk='" . $request['db']['sperrvermerk'] . "',
                                                    initial_language='" . $request['db']['initial_language'] . "',
                                                    two_examiners='" . $request['db']['two_examiners'] . "',
                                                    ansprechpartner='" . $request['db']['ansprechpartner'] . "',
                                                    anschrift='" . $request['db']['anschrift'] . "',
                                                    extension_mail='" . $request['db']['extension_mail'] . "',
                                                    ansprechpartner_mail='" . $request['db']['ansprechpartner_mail'] . "',
                                                    sdg_question='" . $request['db']['sdg_question'] . "'
                                                    " . $where_statement1;
            #add ft_ranking to the database mandatory_expose
            $db->query($myquery);
            $_SESSION['success'] = vars('success_entriesupd');
            redirect($url_lang . $file_url);
        }
    }
    if (!isset($request['db']['submit'])) {
        if ((int)$request['db']['edit'] > 0) {
            $request['db']['studiengang'] = $thesis['studiengang'];
            $request['db']['abschlussid'] = $thesis['abschlussid'];
            $request['db']['type'] = $thesis['type'];
            $request['db']['type_duration'] = $thesis['type_duration'];
            $request['db']['duration_unit'] = $thesis['duration_unit'];
            $request['db']['type_deputat'] = $thesis['type_deputat'];
            $request['db']['location'] = $thesis['location'] ?? 'BY';
            $request['db']['central_upload'] = $thesis['central_upload'];
            $request['db']['zulassung'] = $thesis['zulassung'];
            $request['db']['meldung'] = $thesis['meldung'];
            $request['db']['questionnaire'] = $thesis['questionnaire'];
            $request['db']['presentation_req'] = $thesis['presentation_req'];
            $request['db']['graded_presentation'] = $thesis['graded_presentation'];
            $request['db']['ft_ranking'] = $thesis['ft_ranking'];
            $request['db']['double_title'] = $thesis['double_title'];
            $request['db']['sperrvermerk'] = $thesis['sperrvermerk'];
            $request['db']['initial_language'] = $thesis['initial_language'];
            $request['db']['two_examiners'] = $thesis['two_examiners'];
            $request['db']['ansprechpartner'] = $thesis['ansprechpartner'];
            $request['db']['anschrift'] =  preg_replace('#<br\s*/
/*?>#i', "\n", (string) $thesis['anschrift']);
            $request['db']['ansprechpartner_mail'] = $thesis['ansprechpartner_mail'];
            $request['db']['extension_mail'] = $thesis['extension_mail'] ?? '';
            $request['db']['mandatory_expose'] = $thesis['mandatory_expose'] ?? '0';
            $request['db']['sdg_question'] = $thesis['sdg_question'] ?? -1;
        }

        require_once($url_ftp . 'templates/top.php');


        $edit_conf = new PolyForm();
        echo '<h1>' . vars('thesis_settings') . '</h1>';
        $edit_conf->initialize($url_lang . $file_url . '?edit=' . $request['db']['edit'], 'submit');


        // Select Fields

        $edit_conf->add(
            (new Select('studiengang', $studiengang))
                ->setDefaultValue($request['db']['studiengang'])
                ->setRequired(true)
                ->setValidation(function ($value) {
                    if ($value == 0) {
                        return vars('enter_valid_data');
                    }
                    return 0;
                })
        );

        $edit_conf->add(
            (new Select('abschlussid', $abschlussid_sel))
                ->setDefaultValue($request['db']['abschlussid'])
                ->setRequired(true)
                ->setValidation(function ($value) {
                    if ($value == 0) {
                        return vars('enter_valid_data');
                    }
                    return 0;
                })
        );

        $edit_conf->add(
            (new Select('type', $ab_type))
                ->setDefaultValue($request['db']['type'])
                ->setRequired(true)
                ->setValidation(function ($value) {
                    if ($value < 1) {
                        return vars('enter_valid_data');
                    }
                    return 0;
                })
        );

        $edit_conf->add(
            (new Select('type_deputat', $deputat_link))
                ->setDefaultValue($request['db']['type_deputat'])
                ->setRequired(true)
        );

        $edit_conf->add(
            (new Select('duration_unit', $select_type_duration))
                ->setDefaultValue($request['db']['duration_unit'])
                ->setRequired(true)
                ->setValidation(function ($value) {
                    if ($value == 0) {
                        return vars('enter_valid_data');
                    }
                    return 0;
                })
        );


        // Input Fields
        $edit_conf->add(
            (new FormField('type_duration'))
                ->setDefaultValue($request['db']['type_duration'])
                ->setValidation(function ($value) {
                    if ($value == 0 or !is_numeric($value)) {
                        return vars('enter_valid_data');
                    }
                    return 0;
                })
        );

        $edit_conf->add(
            (new Select('location', $location_options))
                ->setDefaultValue($request['db']['location'])
        );

        $edit_conf->add(
            (new FormField('ansprechpartner'))
                ->setDefaultValue($request['db']['ansprechpartner'])
            //->setValidation($repair['ansprechpartner'])
        );

        $edit_conf->add(
            (new FormField('ansprechpartner_mail'))
                ->setDefaultValue($request['db']['ansprechpartner_mail'])
            //->setValidation($repair['ansprechpartner_mail'])
        );

        $edit_conf->add(
            (new FormField('extension_mail'))
                ->setDefaultValue($request['db']['extension_mail'])
            //->setValidation($repair['ansprechpartner_mail'])
        );

        // Textarea Field
        $edit_conf->add(
            (new FormField('anschrift'))
                ->setDefaultValue($request['db']['anschrift'])
            //->setValidation($repair['anschrift'])
        );

        // Radio Fields

        $edit_conf->add(
            (new Radio('mandatory_expose', $select_yesno))
                ->setDefaultValue($request['db']['mandatory_expose'])
        );

        $edit_conf->add(
            (new Radio('zulassung', $select_yesno))
                ->setDefaultValue($request['db']['zulassung'])
        );

        $edit_conf->add(
            (new Radio('meldung', $select_yesno))
                ->setDefaultValue($request['db']['meldung'])
        );

        $edit_conf->add(
            (new Radio('central_upload', $select_yesno))
                ->setDefaultValue($request['db']['central_upload'])
        );

        $edit_conf->add(
            (new Radio('questionnaire', $select_yesno))
                ->setDefaultValue($request['db']['questionnaire'])
        );

        $edit_conf->add(
            (new Radio('presentation_req', $select_yesno))
                ->setDefaultValue($request['db']['presentation_req'])
        );

        $edit_conf->add(
            (new Radio('graded_presentation', $select_yesno))
                ->setDefaultValue($request['db']['graded_presentation'])
        );

        $edit_conf->add(
            (new Radio('ft_ranking', $select_yesno))
                ->setDefaultValue($request['db']['ft_ranking'])
        );

        $edit_conf->add(
            (new Radio('double_title', $select_yesno))
                ->setDefaultValue($request['db']['double_title'])
        );

        $edit_conf->add(
            (new Radio('sperrvermerk', $select_yesno))
                ->setDefaultValue($request['db']['sperrvermerk'])
        );

        $edit_conf->add(
            (new Radio('initial_language', $select_yesno))
                ->setDefaultValue($request['db']['initial_language'])
        );

        $edit_conf->add(
            (new Radio('two_examiners', $select_three))
                ->setDefaultValue($request['db']['two_examiners'])
        );

        $edit_conf->add(
            (new Radio('sdg_question', $select_yesno))
                ->setDefaultValue($request['db']['sdg_question'])
                ->setRequired(true)
                ->setValidation(function ($value) {
                    if (!in_array($value, [0, 1])) {
                        return vars('enter_valid_data');
                    }
                    return 0;
                })
        ); // #751 Database: new table about SDG and some changes/new questions

        // Transact
        $edit_conf->transact(vars('save'), $url_lang . $file_url);

        require_once($url_ftp . 'templates/bottom.php');
    }
}
*/
//if (isset($request['db']['mgmt'])) {
/*
if (isset($request['db']['editing'])) {
    $abschluss_id_validation = function ($value) {
        if (!filter_var($value, FILTER_VALIDATE_INT) || intval($value) < 1) {
            return vars('total_cost_note');
        }
        return 0;
    };
    $abschluss_name_validation = function ($value) {
        if (strlen((string) $value) > 255) {
            return vars('form_error_append_5');
        }
        return 0;
    };

    $add_abschluss = new PolyForm();
    echo '<h1>' . vars('abschlussid') . '</h1></br>';
    $add_abschluss->initialize($url_lang . $file_url . '?mgmt&editing=' . $request['db']['editing']);

    $isEditing = ((int)$request['db']['editing'] > 0);
    if ($isEditing) {
        $abschluss_req = $db->query("SELECT * FROM abschluss_mgmt WHERE active AND id='" . $request['db']['editing'] . "'");

        if ($abschluss_req->num_rows != 1) {
            $_SESSION['error'] = vars('not_found');
            redirect($url_lang . $file_url . '?mgmt');
        }
        $abschluss = $abschluss_req->fetch_assoc();
    }

    $add_abschluss->add((new InputValidation('abschluss_id'))->setDefaultValue($isEditing ? $abschluss['abschlussid'] : '')->setRequired(true)->setValidation($abschluss_id_validation));
    $add_abschluss->add((new InputValidation('ab_name'))->setDefaultValue($isEditing ? $abschluss['ab_name'] : '')->setRequired(true)->setValidation($abschluss_name_validation));
    $add_abschluss->add((new Radio('exchange_prog', $yesno))->setDefaultValue($isEditing ? $abschluss['exchange_prog'] : '')->setRequired(true));
    $add_abschluss->transact(vars('save'), $url_lang . $file_url . '?mgmt');

    if ($add_abschluss->isFilled()) {
        if ($isEditing) {
            $myquery = "UPDATE abschluss_mgmt SET abschlussid='" . $db->real_escape_string($request['db']['abschluss_id']) . "', ab_name='" . $db->real_escape_string($request['db']['ab_name']) . "', exchange_prog='" . $request['db']['exchange_prog'] . "' WHERE id='" . $request['db']['editing'] . "'";
        } else {
            $myquery = "INSERT INTO abschluss_mgmt SET abschlussid='" . $db->real_escape_string($request['post']['abschluss_id']) . "', ab_name='" . $db->real_escape_string($request['post']['ab_name']) . "', exchange_prog='" . $request['post']['exchange_prog'] . "'";
        }
        $db->query($myquery);
        $_SESSION['success'] = vars('success_entriesupd');
        redirect($url_lang . $file_url . '?mgmt');
    }
}
*/
/*
if (isset($request['db']['delete'])) {
    $abschluss_req = $db->query("SELECT * FROM abschluss_mgmt WHERE active AND id='" . $request['db']['delete'] . "'");
    if ($abschluss_req->num_rows != 1) {
        $_SESSION['error'] = vars('not_found');
        redirect($url_lang . $file_url . '?mgmt');
    }

    $abschluss = $abschluss_req->fetch_assoc();

    $del_conf = new PolyForm();
    echo '<h1>'.vars('degree_settings').'</h1>';//vars('degree_settings')

    echo '<h2>' . vars('delete') . '</h2>';

    $del_conf->initialize($url_lang . $file_url . '?mgmt&delete=' . $request['db']['delete']);
    $del_conf->input_fixed(vars('abschluss'), $abschluss['ab_name']);
    $del_conf->input_fixed(vars('abschlussid'), $abschluss['abschlussid']);
    $del_conf->input_fixed(vars('exchange_prog'), $abschluss['exchange_prog']);
    $del_conf->transact(vars('delete'), $url_lang . $file_url);

    if ($del_conf->isFilled()) {
        $db->query("UPDATE abschluss_mgmt SET active=0 WHERE id='" . $request['db']['delete'] . "'");
        $_SESSION['success'] = vars('entry_deleted');
        redirect($url_lang . $file_url . '?mgmt');
    }
}
*/
/*if (!isset($request['db']['editing']) and !isset($request['db']['delete'])) {

    require_once($url_ftp . 'templates/top.php');
    echo '<h1>' . vars('abschlussid') . '</h1>';

    echo content(717);

    echo '<p><a href="' . $url_lang . $file_url . '?mgmt&editing" class="btn btn-primary"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('add_abschluss') . '</a></p>';
    $abschluss_req = $db->query("SELECT * FROM abschluss_mgmt WHERE active");
    echo '<table class="table table-standard">';
    echo '<thead><tr><th>' . vars('abschlussid') . '</th><th>' . vars('actions') . '</th></tr></thead>';
    while ($abschluss = $abschluss_req->fetch_assoc()) {
        echo '<tr>';
        echo '<td>' . $abschluss['ab_name'] . '</td>';
        echo '<td><a href="' . $url_lang . $file_url . '?mgmt&editing=' . $abschluss['id'] . '" class="btn btn-primary"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit') . '</a> ';
        echo '<a href="' . $url_lang . $file_url . '?mgmt&delete=' . $abschluss['id'] . '" class="btn btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . '</a></td>';
        echo '</tr>';
    }
    echo '</table>';

    echo '<p><a href="' . $url_lang . $file_url . '" class="btn btn-secondary">' . vars('back') . '</a></p>';

    require_once($url_ftp . 'templates/bottom.php');
}*/
//}


/*if (!isset($request['get']['edit']) and !isset($request['get']['del']) and !isset($request['db']['mgmt'])) {

    $studiengang_req = $db->query("SELECT a.id, s.short, s.kennzahl, a.abschlussid,a.type, a.type_duration, a.duration_unit, a.ansprechpartner, a.ansprechpartner_mail FROM `lehre__abschlussarbeiten_studiengang` a JOIN studiengang s ON a.studiengang=s.id WHERE a.active ORDER BY s.kennzahl, a.abschlussid, a.type");

    require_once($url_ftp . 'templates/top.php');

    echo content(94);

    echo '<div><a href="' . $url_lang . $file_url . '?mgmt" class="btn btn-primary"><span class="glyphicon glyphicon-cog" aria-hidden="true"></span> ' . vars('abschluss_mgmt') . '</a> <a href="' . $url_lang . 'Administration/Studiengang" class="btn btn-primary"><span class="glyphicon glyphicon-education" aria-hidden="true"></span> ' . vars('studiengang') . '</a></div>';

    echo '<h3>' . vars('thesis_settings') . '</h3>';

    echo '<div><a href="' . $url_lang . $file_url . '?edit" class="btn btn-primary"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('create_new') . '</a></div>';
    echo '<br>';
    echo '<table class="table table-standard">';
    echo '<thead><tr><th>' . vars('study_type') . '</th><th>' . vars('art') . '</th><th>' . vars('dauer') . '</th><th>' . vars('ansprechpartner') . '</th><th>' . vars('actions') . '</th></tr></thead>';
    while ($studiengang = $studiengang_req->fetch_assoc()) {
        echo '<tr>';
        echo '<td>' . $studiengang['short'] . ' (' . $studiengang['kennzahl'] . ')</td>';
        echo '<td>' . $ab_type[$studiengang['type']] . ' (' . $studiengang['abschlussid'] . ')</td>';
        echo '<td>' . $studiengang['type_duration'] . ' ' . vars($studiengang['duration_unit']) . ' </td>';
        echo '<td>' . $studiengang['ansprechpartner_mail'] . '</td>';
        echo '<td><a href="' . $url_lang . $file_url . '?edit=' . $studiengang['id'] . '" class="btn btn-primary"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit') . '</a> <a href="' . $url_lang . $file_url . '?del=' . $studiengang['id'] . '" class="btn btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . '</a></td>';
        echo '</tr>';
    }
    echo '</table>';

    require_once($url_ftp . 'templates/bottom.php');
}*/
