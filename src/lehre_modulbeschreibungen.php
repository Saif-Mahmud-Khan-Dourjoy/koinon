<?php

global $url_ftp, $url_lang, $db, $userdata;
const koinon_cms = true;

$access	= 2;
$rights = 0;
$module = 13;
require_once('includes/global.php');

$filename	=	'lehre_modulbeschreibungen';
$dir		=	'lehre_general';
$subdir     =   'lehre_modulbeschreibungen';
$file_url   =   'Lehrverwaltung/Modulbeschreibungen/';

$config['box_right'] = content(90);

# XML TUMONLINE URL
$grabURL = 'https://campus.tum.de/tumonlinej/ws/webservice_v1.0/rdm/modules/xml?token='.$config['tumonline_xml_token'].'&orgUnitID=44384&language=en';


# CONFIG VALUES
$modulniveau = [0 => vars('preselect_option'), 1 => 'Bachelor', 2 => 'Master', 3 => 'Bachelor/Master'];
$moduldauer = [0 => vars('preselect_option'), 1 => 'einsemestrig', 2 => 'zweisemestrig', 3 => 'mehrsemestrig'];
$haeufigkeit = [0 => vars('preselect_option'), 1 => vars('so_se'), 2 => vars('wi_se'), 3 => vars('so_wi_se'), 4 => vars('unique'), 5 => vars('irregular')];
$modulsprache = [0 => vars('preselect_option'), 1 => vars('german'), 2 => vars('english'), 3 => 'Deutsch/Englisch'];
$examrepeatfollowingsemester = [0 => vars('preselect_option'), 1 => vars('yes'), 2 => vars('no')];
$examrepeatendsemester = [0 => vars('preselect_option'), 1 => vars('yes'), 2 => vars('no')];


if (isset($request['get']['sync'])) {


}

if (isset($request['get']['add'])) {
    /* PREPARE FIELDS */
    $fields	= ['modulbezeichnung_de', 'modulbezeichnung_en', 'modulniveau', 'kuerzel', 'moduldauer', 'haeufigkeit', 'modulsprache', 'ects', 'examrepeatfollowingsemester', 'examrepeatendsemester', 'voraussetzung_de', 'lernergebnisse_de', 'inhalt_de', 'lehrmethoden_de', 'medienform', 'literatur'];
    foreach ($fields as $tmp_arr) {
        $request['post'][$tmp_arr] ??= '';
        $repair[$tmp_arr] = false;
    }



    require_once($url_ftp.'templates/top.php');
    echo content(89);

    $modadd = new Form();
    $modadd->initialize($url_lang.$file_url.'beantragen/', 'submit');

    echo '<h3>'.vars('gen_data').'</h3>';
    $modadd->input('modulbezeichnung_de', $request['post']['modulbezeichnung_de'], $repair['modulbezeichnung_de']);
    $modadd->input('modulbezeichnung_en', $request['post']['modulbezeichnung_en'], $repair['modulbezeichnung_en']);
    $modadd->input('kuerzel', $request['post']['kuerzel'], $repair['kuerzel']);
    $modadd->select('modulniveau', $modulniveau, $request['post']['modulniveau'], $repair['modulniveau']);
    $modadd->select('moduldauer', $moduldauer, $request['post']['moduldauer'], $repair['moduldauer']);
    $modadd->select('haeufigkeit', $haeufigkeit, $request['post']['haeufigkeit'], $repair['haeufigkeit']);
    $modadd->select('modulsprache', $modulsprache, $request['post']['modulsprache'], $repair['modulsprache']);

    echo '<h3>'.vars('workload').'</h3>';
    $modadd->input('ects', $request['post']['ects'], $repair['ects']);
    $modadd->input_fixed('gesamtstunden', 'xxxx');

    echo '<h3>'.vars('audit_service').'</h3>';
    $modadd->select('examrepeatfollowingsemester', $examrepeatfollowingsemester, $request['post']['examrepeatfollowingsemester'], $repair['examrepeatfollowingsemester']);
    $modadd->select('examrepeatendsemester', $examrepeatendsemester, $request['post']['examrepeatendsemester'], $repair['examrepeatendsemester']);

    echo '<h3>'.vars('description').'</h3>';
    $modadd->textarea('voraussetzung_de', $request['post']['voraussetzung_de'], $repair['voraussetzung_de']);
    $modadd->textarea('lernergebnisse_de', $request['post']['lernergebnisse_de'], $repair['lernergebnisse_de']);
    $modadd->textarea('inhalt_de', $request['post']['inhalt_de'], $repair['inhalt_de']);
    $modadd->textarea('lehrmethoden_de', $request['post']['lehrmethoden_de'], $repair['lehrmethoden_de']);
    $modadd->textarea('medienform', $request['post']['medienform'], $repair['medienform']);
    $modadd->textarea('literatur', $request['post']['literatur'], $repair['literatur']);


    $modadd->transact('Beantragen', $url_lang.$file_url);
    require_once($url_ftp.'templates/bottom.php');
}

if (!isset($request['get']['add']) and !isset($request['get']['sync'])) {

    $mod_req = $db->query("SELECT * FROM lehre__modulbeschreibungen WHERE lehrstuhl_id='".$userdata['org']."' AND active");
    require_once($url_ftp.'templates/top.php');
    echo content(89);

    echo '<p><a href="'.$url_lang.$file_url.'beantragen/" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('req_module').'</a></p>';

    echo '<table class="table table-striped">';
    echo '<thead>';
    echo '<tr>
		<th>'.vars('module_number').'</th>
		<th>'.vars('title').'</th>
		<th>'.vars('actions').'</th>';
    echo '</thead>';
    if ($mod_req->num_rows == 0) {
        echo '<tr><td colspan="3">'.vars('no_module').'</td></tr>';
    } else {
        while ($mod = $mod_req->fetch_assoc()) {
            echo '<tr><td>'.$mod['modulnr'].'</td><td>'.$mod['bezeichnung_de'].'</td>';
            echo '<td>-</td></tr>';
        }
    }

    echo '</table>';

    require_once($url_ftp.'templates/bottom.php');
}
