<?php

global $db, $time, $url_lang, $userdata, $url_ftp, $ip, $url, $js_optional_section;
const koinon_cms = true;

$access	=	2;
$rights = 0;
$module = 4;
require_once('includes/global.php');

$filename	=	'lehrauftraege_genehmigung';
$subdir    =	'la_genehmigung';
$dir		=	'lst_extla';

$file_url	= 'Lehrauftraege/Genehmigung/';
$config['box_right'] = content(67);

/* PREPARE DATA */

# PROP-Rounds
$round_options = [-1 => vars('preselect_option')];
$prop_round_result = $db->query("
    SELECT * FROM lehrauftrag__round WHERE (timestarting IS NULL OR timestarting <= $time) 
    AND timelimit > $time 
    AND active 
    ORDER BY timelimit ASC
");

while ($prop_round_tmp = $prop_round_result->fetch_assoc()) {
    $prop_round[$prop_round_tmp['id']]['id']	= $prop_round_tmp['id'];
    $prop_round[$prop_round_tmp['id']]['name']	= $prop_round_tmp['name'];
    $prop_round[$prop_round_tmp['id']]['sorted_name']	= $prop_round_tmp['sorted_name'];
    $prop_round[$prop_round_tmp['id']]['timelimit']	= $prop_round_tmp['timelimit'];
    $round_options[$prop_round_tmp['id']] = $prop_round_tmp['name'];
}

# define options
$req_studiengang	= $db->query("SELECT id, name FROM studiengang WHERE active");
$studiengang[-1] = vars('preselect_option');
while ($stud_tmp	= $req_studiengang->fetch_assoc()) {
    $studiengang[$stud_tmp['id']] = $stud_tmp['name'];
}
$req_department = $db->query("SELECT * FROM department WHERE active AND (internal OR title='School')");
$department[-1] = vars('all');
while ($dep_tmp = $req_department->fetch_assoc()) {
    $department[$dep_tmp['id']] = $dep_tmp['title'];
}
$check =	$db->query("SELECT * FROM lehrauftrag__config");
/* initialize global variable
 * if the value is set in the database, it will be overwritten
 * 0 => mandatory,
 * 1 => optional,
 * 2 => not requested
*/
global $modul,$rem_justification,$justification_compulsory,$publication_list;
while ($check_tmp = $check->fetch_assoc()) {
    if ($check_tmp['config'] == 'bestaetigung_genehmigung_required') {
        $bestaetigung =  $check_tmp['value'];
    }
    if ($check_tmp['config'] == 'modul_upload_required') {
        $modul  =  $check_tmp['value'];
    }
    if ($check_tmp['config'] == 'rem_justification_required') {
        $rem_justification  =  $check_tmp['value'];
    }
    if ($check_tmp['config'] == 'justification_compulsory_required') {
        $justification_compulsory  =  $check_tmp['value'];
    }
    if ($check_tmp['config'] == 'publication_list_required') {
        $publication_list  =  $check_tmp['value'];
    }
}
$vl_type_options = [-1 => vars('preselect_option'), 1 => vars('vorlesung'), 2 => vars('Exercise'), 3 => 'Seminar', 4 => vars('tutorial'), 5 => vars('practical')];
$vl_art_options		= [-1 => vars('preselect_option'), 1 => vars('compulsory'), 2 => vars('elective_comp'), 3 => vars('elective'), 4 => vars('others')];
$besoldet_options	= [-1 => vars('preselect_option'), 1 => vars('paid'), 2 => vars('unpaid')];
$genehmigt_options	= [-1 => vars('No'), 0 => vars('pending2'), 1 => vars('Yes')];
$anrede_options = [-1 => vars('preselect_option'), 0 => vars('gender_not_defined'), 1 => vars('gender_male'), 2 => vars('gender_female')];
$bscmsc_options = [-1 => vars('preselect_option'), 1 => 'B.Sc.', 2 => 'M.Sc.'];
$yesno_options = [-1 => vars('preselect_option'), 1 => vars('yes'), 2 => vars('no')];
$semester_options = [-1 => vars('preselect_option'), 'ws' => 'WS', 'ss' => 'SS', 'wsss' => vars('both')];


if (isset($request['get']['del'])) {
    $check =	$db->query("SELECT * FROM lehrauftrag__dozenten WHERE id='".$request['db']['del']."' AND active  AND lehrstuhl_id='".$userdata['org']."'");
    $la_edit_data	= $check->fetch_assoc();
    if ($check->num_rows != 1) {
        $_SESSION['error'] = vars('database_error');
        redirect($url_lang.$file_url);
    } elseif ($la_edit_data['genehmigt']) {
        $_SESSION['error'] = vars('complete_delete_not_allow');
        redirect($url_lang.$file_url);
    } elseif ($la_edit_data['completed'] || $la_edit_data['sc_approved'] || $la_edit_data['formal_approved']) {
        $_SESSION['error'] = vars('processing_delete_not_allow');
        redirect($url_lang.$file_url);
    }
    $del_gen = new PolyForm();
    require_once(__DIR__ . '/templates/top.php');
    echo content(63);
    $del_gen->initialize($url_lang . $file_url . 'loeschen/' . $request['db']['del'], 'deleted');
    echo '<h2>' . vars('del_assignment') . '</h2>';
    echo '<p>' . vars('should_assignment') . ' <strong>' . $la_edit_data['veranstaltung'] . ' (' . $vl_type_options[$la_edit_data['type']] . ' - ' . $la_edit_data['dozent_titel'] . ' ' . $la_edit_data['dozent_vorname'] . ' ' . $la_edit_data['dozent_name'] . ')</strong> ' . vars('confirm_delete') . '</p>';
    $del_gen->transact(vars('delete'), $url_lang . $file_url);
    require_once(__DIR__ . '/templates/bottom.php');
    if ($del_gen->isFilled()) {
        $db->query("UPDATE lehrauftrag__dozenten SET active=0 WHERE id='" . $request['db']['del'] . "'");

        $_SESSION['success'] = vars('Lehrauftrag_geloscht');
        redirect($url_lang . $file_url);
    } # ENTRY FOUND
}

if (isset($request['get']['del_vlg'])) {
    $check = $db->query("SELECT v.*, d.*, v.genehmigt as vlg_genehmigt FROM lehrauftrag__verlaengerung v
                                JOIN lehrauftrag__dozenten d ON v.dozent_id=d.id
                                WHERE v.id='".$request['db']['del_vlg']."'
                                AND v.active AND d.active AND d.lehrstuhl_id='".$userdata['org']."'");
    $la_edit_data	= $check->fetch_assoc();
    if ($check->num_rows != 1) {
        $_SESSION['error'] = vars('database_error');
        redirect($url_lang.$file_url);
    } elseif ($la_edit_data['vlg_genehmigt']) {
        $_SESSION['error'] = vars('complete_delete_not_allow');
        redirect($url_lang.$file_url);
    }
    $del_gen = new PolyForm();
    require_once(__DIR__ . '/templates/top.php');
    echo content(63);
    $del_gen->initialize($url_lang . $file_url . 'loeschen_vlg/' . $request['db']['del_vlg'], 'deleted');
    echo '<h2>' . vars('del_assignment') . '</h2>';
    echo '<p>' . vars('should_assignment') . ' <strong>' . $la_edit_data['veranstaltung'] . ' (' . $vl_type_options[$la_edit_data['type']] . ' - ' . $la_edit_data['dozent_titel'] . ' ' . $la_edit_data['dozent_vorname'] . ' ' . $la_edit_data['dozent_name'] . ')</strong> ' . vars('confirm_delete') . '</p>';
    $del_gen->transact(vars('delete'), $url_lang . $file_url);
    require_once(__DIR__ . '/templates/bottom.php');
    if ($del_gen->isFilled()) {
        $db->query("UPDATE lehrauftrag__verlaengerung SET active=0 WHERE id='" . $request['db']['del_vlg'] . "'");
        $_SESSION['success'] = vars('Lehrauftrag_geloscht');
        redirect($url_lang . $file_url);
    } # ENTRY FOUND
}

//### EDIT LA ###
//if (isset($request['get']['edit'])) {
//    $la_req =	$db->query("SELECT * FROM lehrauftrag__dozenten WHERE id='".$request['db']['edit']."' AND active AND !genehmigt AND lehrstuhl_id='".$userdata['org']."'");
//    $all_files = ['file_general_justification', 'file_module_description', 'file_remuneration_justification', 'file_pflichtfach', 'file_cv', 'file_publication_list', 'file_certificate'];
//
//    if ($la_req->num_rows != 1) {
//        $_SESSION['error'] = vars('err_no_suitable_entry');
//        redirect($url_lang.$file_url);
//    }
//
//    $la_edit_data = $la_req->fetch_assoc();
//
//    $active_tab =  'veranstaltung';
//    $config['js'] .= '<script> $(document).ready(function() {
//          function toggleFields() {
//            var hasTumExp = $("#tum_lehrerfahrung").val();
//            if (hasTumExp === "1") {
//                $("#additional_fields").show();
//            } else if (hasTumExp === "2") {
//                $("#additional_fields").show();
//            } else {
//                $("#additional_fields").hide();
//            }
//        }
//        toggleFields();
//        $("#tum_lehrerfahrung").change(function() {
//            toggleFields();
//        });
//            });
//    </script>';
//
//    $la_edit = new PolyForm();
//    echo content(63);
//    echo '<h2>'.vars('edit_assignment').'</h2>';
//
//    echo '<br>';
//    echo '<ul class="nav nav-tabs" role="tablist">';
//    echo '<li class="nav-item">';
//    echo '<a class="nav-link';
//    if ($active_tab == 'veranstaltung') {
//        echo ' active';
//    }
//    echo '" href="#veranstaltung" aria-controls="veranstaltung" role="tab" data-bs-toggle="tab">'.vars('daten_lehrveranstaltung').'</a>';
//    echo '</li>';
//
//    echo '<li class="nav-item">';
//    echo '<a class="nav-link';
//    if ($active_tab == 'dozent') {
//        echo ' active';
//    }
//    echo '" href="#dozent" aria-controls="dozent" role="tab" data-bs-toggle="tab">'.vars('daten_dozent').'</a>';
//    echo '</li>';
//
//    echo '<li class="nav-item">';
//    echo '<a class="nav-link';
//    if ($active_tab == 'anlagen') {
//        echo ' active';
//    }
//    echo '" href="#anlagen" aria-controls="anlagen" role="tab" data-bs-toggle="tab">'.vars('attachments').'</a>';
//    echo '</li>';
//    echo '</ul>';
//
//    echo '<p></p>';
//    $la_edit->initialize($url_lang . $file_url . 'bearbeiten/' . $request['db']['edit'], 'edited', 'post', 'multipart/form-data');
//
//    echo '<div class="tab-content">';
//    echo '<div role="tabpanel" class="jumbotron tab-pane';
//    if ($active_tab == 'veranstaltung') {
//        echo ' active';
//    }
//    echo '" id="veranstaltung">';
//    echo '<h3>'.vars('daten_lehrveranstaltung').'</h3>';
//    $application_round_validation = function ($value) use ($round_options) {
//        if ($value < 1 || !array_key_exists($value, $round_options)) {
//            return 1;
//        }
//        return 0;
//    };
//    $la_edit->add(
//        (new Select('application_round', $round_options))
//            ->setDefaultValue($la_edit_data['round_id'])
//            ->setTitle(vars('prop_round'))
//            ->setMandatory(true)
//            ->setValidation($application_round_validation)
//    );
//
//    $studiengangValidation = function ($value) use ($studiengang) {
//        if ($value < 1 or !array_key_exists($value, $studiengang)) {
//            return 1;
//        }
//        return 0;
//    };
//    $la_edit->add(
//        (new Select('studiengang', $studiengang))
//            ->setDefaultValue($la_edit_data['studiengang_id'])
//            ->setValidation($studiengangValidation)
//    );
//
//    $abschulsValidation = function ($value) use ($bscmsc_options) {
//        if ($value < 1 or !array_key_exists($value, $bscmsc_options)) {
//            return 1;
//        }
//        return 0;
//    };
//    $la_edit->add(
//        (new Select('abschluss', $bscmsc_options))
//            ->setDefaultValue($la_edit_data['bsc_msc'])
//            ->setValidation($abschulsValidation)
//    );
//
//    $la_edit->add(
//        (new FormField('lehrveranstaltung'))
//            ->setDefaultValue($la_edit_data['veranstaltung'])
//    );
//
//    $module_number_validation = function ($value) {
//        if (strlen((string) $value) > 255) {
//            return 1;
//        }
//        return 0;
//    };
//    $la_edit->add(
//        (new FormField('module_number'))
//            ->setRequired(false)
//            ->setDefaultValue($la_edit_data['modul_nr'])
//            ->setValidation($module_number_validation)
//    );
//
//    $lv_number_validation = function ($value) {
//        if (strlen((string) $value) > 255) {
//            return 1;
//        }
//        return 0;
//    };
//    $la_edit->add(
//        (new FormField('lv_number'))
//            ->setRequired(false)
//            ->setDefaultValue($la_edit_data['tumonlinelv'])
//            ->setValidation($lv_number_validation)
//    );
//
//    $lv_type_validation = function ($value) use ($vl_type_options) {
//        if ($value < 1 || !array_key_exists($value, $vl_type_options)) {
//            return 1;
//        }
//        return 0;
//    };
//    $la_edit->add(
//        (new Select('lv_type', $vl_type_options))
//            ->setDefaultValue($la_edit_data['type'])
//            ->setValidation($lv_type_validation)
//    );
//
//    $lv_art_validation = function ($value) use ($vl_art_options) {
//        if ($value < 1 || !array_key_exists($value, $vl_art_options)) {
//            return 1;
//        }
//        return 0;
//    };
//    $la_edit->add(
//        (new Select('lv_art', $vl_art_options))
//            ->setDefaultValue($la_edit_data['art'])
//            ->setValidation($lv_art_validation)
//    );
//
//    $besoldet_validation = function ($value) use ($besoldet_options) {
//        if ($value < 1 || !array_key_exists($value, $besoldet_options)) {
//            return 1;
//        }
//        return 0;
//    };
//
//    $config['js'] .= $js_optional_section;
//
//
//    $la_edit->optional_section('lv_besoldung', [(new TextArea('finanzierung'))
//                ->setDefaultValue($la_edit_data['finanzierung'] ?? '')
//                ->setHelpText(vars('finanzierung_help'))], $besoldet_options, $la_edit_data['besoldet'], '1', true, $besoldet_validation, false);
//
//    $la_edit->add(
//        (new FormField('lv_dauer'))
//            ->setDefaultValue($la_edit_data['dauer_h'])
//            ->setInputAddon('SWS')
//    );
//
//    $fachsemester_validation = function ($value) {
//        if ($value === '') {
//            return 0;
//        } elseif (filter_var($value, FILTER_VALIDATE_INT) !== false) {
//            return 0;
//        } else {
//            return 1;
//        }
//    };
//    $la_edit->add(
//        (new FormField('fachsemester'))
//            ->setRequired(false)
//            ->setDefaultValue($la_edit_data['fachsemester'] ?? '')
//            ->setValidation($fachsemester_validation)
//    );
//
//    $semester_validation = function ($value) use ($semester_options) {
//        if ($value == -1 || !array_key_exists($value, $semester_options)) {
//            return 1;
//        }
//        return 0;
//    };
//    $la_edit->add(
//        (new Select('semester', $semester_options))
//            ->setDefaultValue($la_edit_data['semester'])
//            ->setValidation($semester_validation)
//    );
//
//    $block_validation = function ($value) use ($yesno_options) {
//        if ($value < 1 || !array_key_exists($value, $yesno_options)) {
//            return 1;
//        }
//        return 0;
//    };
//    $la_edit->add(
//        (new Select('block', $yesno_options))
//            ->setDefaultValue($la_edit_data['block'])
//            ->setValidation($block_validation)
//    );
//
//    $la_edit->add(
//        (new FormField('credits'))
//            ->setDefaultValue($la_edit_data['credits'])
//            ->setInputAddon('ECTS')
//    );
//
//    echo '</div>';
//
//    echo '<div role="tabpanel" class="jumbotron tab-pane';
//    if ($active_tab == 'dozent') {
//        echo ' active';
//    }
//    echo '" id="dozent">';
//    echo '<h3>'.vars('daten_dozent').'</h3>';
//
//    $tum_lehrerfahrung_validation = function ($value) use ($yesno_options, &$active_tab) {
//        if ($value < 1 or !array_key_exists($value, $yesno_options)) {
//            $active_tab = 'dozent';
//            return 1;
//        }
//        return 0;
//    };
//    $lehrerfahrung_validation = function ($value) use ($yesno_options, &$active_tab) {
//        if ($_POST['tum_lehrerfahrung'] == "2" and ($value < 1 or !array_key_exists($value, $yesno_options))) {
//            return 1;
//        }
//        return 0;
//    };
//    $requiredValidation = function ($value) use (&$active_tab) {
//        if ($_POST['tum_lehrerfahrung'] == "2" and empty($value)) {
//            return 1;
//        }
//        return 0;
//    };
//
//
//    $la_edit->optional_section('tum_lehrerfahrung', [
//            (new FormField('titel'))
//                ->setDefaultValue($la_edit_data['dozent_titel'] ?? '')
//                ->setValidation($requiredValidation)
//                ->setRequired()
//                ->setMandatory(),
//            (new FormField('nachname'))
//                ->setDefaultValue($la_edit_data['dozent_name'] ?? '')
//                ->setValidation($requiredValidation)
//                ->setMandatory(),
//            (new FormField('vorname'))
//                ->setDefaultValue($la_edit_data['dozent_vorname'] ?? '')
//                ->setMandatory(),
//            (new Select('lehrerfahrung', $yesno_options))
//                ->setDefaultValue($la_edit_data['lehrerfahrung'] ?? '1')
//                ->setHelpText(vars('lehrerfahrung_small'))
//                ->setValidation($lehrerfahrung_validation)
//                ->setMandatory()
//    ], $yesno_options, $la_edit_data['tum_lehrerfahrung'] ?? '-1', "2", true, $tum_lehrerfahrung_validation, false, true, vars('tum_lehrerfahrung_small'));
//
//    echo '<div id="additional_fields">';
//
//    $email_validation = function ($value) {
//        if (($value == '' or !valid_email($value))) {
//
//            return 1;
//
//        } elseif (!get_tum_credentials($value) and $_POST['tum_lehrerfahrung'] == "1") {
//
//            return $_SESSION['error'] = 'Not valid TUM email';
//
//        }
//
//        return 0;
//    };
//
//    $la_edit->add(
//        (new FormField('email'))
//            ->setDefaultValue($la_edit_data['dozent_mail'] ?? '')
//            ->setValidation($email_validation)
//            ->setMandatory()
//    );
//    $anrede_validation = function ($value) use ($anrede_options, &$active_tab) {
//        if ($value < 0 || !array_key_exists($value, $anrede_options)) {
//            $active_tab = 'dozent';
//
//            return 1;
//        }
//        return 0;
//    };
//    $la_edit->add(
//        (new Select('anrede', $anrede_options))
//            ->setDefaultValue($la_edit_data['dozent_anrede'])
//            ->setValidation($anrede_validation)
//            ->setMandatory()
//    );
//
//    echo '</div>';
//
//
//    $lehrdeputate_erf_validation = function ($value) use ($yesno_options, &$active_tab) {
//        if ($value < 1 || !array_key_exists($value, $yesno_options)) {
//            $active_tab = 'dozent';
//
//            return 1;
//        }
//        return 0;
//    };
//    $la_edit->add(
//        (new Select('lehrdeputate_erf', $yesno_options))
//            ->setDefaultValue($la_edit_data['lehrdeputate_erf'] ?? '')
//            ->setHelpText(vars('lehrdeputate_erf_small'))
//            ->setValidation($lehrdeputate_erf_validation)
//            ->setMandatory()
//    );
//
//    $la_edit->add(
//        (new FormField('weitere_la'))
//            ->setRequired(false)
//            ->setDefaultValue($la_edit_data['weitere_la'])
//            ->setInputAddon('SWS')
//            ->setHelpText(vars('weitere_la_small'))
//    );
//
//    echo '</div>';
//
//    echo '<div role="tabpanel" class="jumbotron tab-pane';
//    if ($active_tab == 'anlagen') {
//        echo ' active';
//    }
//    echo '" id="anlagen">';
//    echo '<h3>'.vars('attachments').'</h3>';
//
//    # Anlagen
//    // uncomment once legal requirements are clear ( tum experience ) remove below block mark with start to end
//    //            if(
//    //                $la_edit_data['tum_lehrerfahrung'] != 1
//    //            ) {
//    //                # Begründung allgemein
//    //                $filehelpttext = '';
//    //                if (!empty($la_edit_data['file_general_justification'])) {
//    //                    $filehelpttext = 'Aktuelle Datei: <a href="' . $url_lang . 'Download/LA/' . $la_edit_data['file_general_justification'] . '"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>';
//    //                }
//    //                $la_edit->file('file_general_justification', $filehelpttext, $repair['file_general_justification']);
//    //                # Modulbeschreibung
//    //                $filehelpttext = '';
//    //                if (!empty($la_edit_data['file_module_description'])) {
//    //                    $filehelpttext = 'Aktuelle Datei: <a href="' . $url_lang . 'Download/LA/' . $la_edit_data['file_module_description'] . '"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>';
//    //                }
//    //                $la_edit->file('file_module_description', $filehelpttext, $repair['file_module_description']);
//    //
//    //
//    //            } elseif ($modul == 1) {
//    //                # Modulbeschreibung
//    //                $filehelpttext = '';
//    //                if (!empty($la_edit_data['file_module_description'])) {
//    //                    $filehelpttext = 'Aktuelle Datei: <a href="' . $url_lang . 'Download/LA/' . $la_edit_data['file_module_description'] . '"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>';
//    //                }
//    //                $la_edit->file('file_module_description', $filehelpttext, $repair['file_module_description']);
//    //
//    //            }
//    //start
//
//
//    # Anlagen
//
//    // Render file inputs
//    foreach ($all_files as $individual_file) {
//        $fileInput = new PdfFileInput($individual_file, 60, false);
//
//        // Set help text if the file exists
//        if (!empty($la_edit_data[$individual_file])) {
//            $fileHelpText = 'Aktuelle Datei: <a href="' . $url_lang . 'Download/LA/' . $la_edit_data[$individual_file] . '"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>';
//            $fileInput->setHelpText($fileHelpText)->setUploaded()->setRequired(false)->setMandatory(false);
//        }
//
//        // Apply specific logic for individual files
//        if ($individual_file == 'file_module_description' && isset($modul)) {
//            if ($modul == 0) {
//                $la_edit->add(!empty($la_edit_data[$individual_file]) ? $fileInput : $fileInput->setMandatory());
//                if ($fileInput->validate() && !empty($request['sess']['error']) && $request['sess']['error'] == vars('enter_valid_data')) {
//                    $active_tab = 'anlagen'; // Set active tab to highlight validation error
//                }
//            } elseif ($modul == 1) {
//                $la_edit->add($fileInput->setRequired(false));
//            }
//        } elseif ($individual_file == 'file_remuneration_justification' && isset($la_edit_data['besoldet'])) {
//            if ($la_edit_data['besoldet'] == 1) {
//                if ($rem_justification == 0) {
//                    $la_edit->add(!empty($la_edit_data[$individual_file]) ? $fileInput : $fileInput->setMandatory());
//                    if ($fileInput->validate() && !empty($request['sess']['error']) && $request['sess']['error'] == vars('enter_valid_data')) {
//                        $active_tab = 'anlagen';
//                    }
//                } elseif ($rem_justification == 1) {
//                    $la_edit->add($fileInput->setRequired(false));
//                }
//            }
//        } elseif ($individual_file == 'file_pflichtfach' && isset($la_edit_data['art'])) {
//            if ($la_edit_data['art'] == 1) {
//                if ($justification_compulsory == 0) {
//                    $la_edit->add(!empty($la_edit_data[$individual_file]) ? $fileInput : $fileInput->setMandatory());
//                    if ($fileInput->validate() && !empty($request['sess']['error']) && $request['sess']['error'] == vars('enter_valid_data')) {
//                        $active_tab = 'anlagen';
//                    }
//                } elseif ($justification_compulsory == 1) {
//                    $la_edit->add($fileInput->setRequired(false));
//                }
//            }
//        } elseif ($individual_file == 'file_publication_list' && isset($publication_list)) {
//            if ($publication_list == 0) {
//                $la_edit->add(!empty($la_edit_data[$individual_file]) ? $fileInput : $fileInput->setMandatory());
//                if ($fileInput->validate() && !empty($request['sess']['error']) && $request['sess']['error'] == vars('enter_valid_data')) {
//                    $active_tab = 'anlagen';
//                }
//            } elseif ($publication_list == 1) {
//                $la_edit->add($fileInput->setRequired(false));
//            }
//        } else {
//            // Default case for all other files
//            if ($fileInput->validate() && !empty($request['sess']['error']) && $request['sess']['error'] == vars('enter_valid_data')) {
//                $active_tab = 'anlagen'; // Set active tab to highlight validation error
//            }
//            $la_edit->add(!empty($la_edit_data[$individual_file]) ? $fileInput : $fileInput->setMandatory());
//        }
//    }
//
//    # Personalbogen
//    $la_edit->add((new PdfFileInput('file_personalbogen'))
//        ->setHelpText(!empty($la['file_personalbogen'])
//            ? 'Aktuelle Datei: <a href="'.$url_lang.'Download/LA/'.$la['file_personalbogen'].'"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>'
//            : '')
//        ->setMandatory(false)
//        ->setRequired(false));
//
//    # Verfassungstreue
//    $la_edit->add((new PdfFileInput('file_verfassung'))
//        ->setHelpText(!empty($la['file_verfassung'])
//            ? 'Aktuelle Datei: <a href="'.$url_lang.'Download/LA/'.$la['file_verfassung'].'"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>'
//            : '')
//        ->setMandatory(false)
//        ->setRequired(false));
//
//    # Scientology
//    $la_edit->add((new PdfFileInput('file_scientology'))
//        ->setHelpText(!empty($la['file_scientology'])
//            ? 'Aktuelle Datei: <a href="'.$url_lang.'Download/LA/'.$la['file_scientology'].'"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>'
//            : '')
//        ->setMandatory(false)
//        ->setRequired(false));
//
//    echo '</div>';
//    echo '</div>';
//
//
//    if (isset($_POST['tum_lehrerfahrung']) and $_POST['tum_lehrerfahrung'] == '1' and $request['post']['email'] == '') {
//        $active_tab = 'dozent';
//    } elseif (isset($_POST['tum_lehrerfahrung']) and $_POST['tum_lehrerfahrung'] == '2'  and ($request['post']['titel'] == '' or $request['post']['nachname'] == '' or $request['post']['vorname'] == '')) {
//        $active_tab = 'dozent';
//    }
//
//    $config['js'] .= '<script>
//                        document.addEventListener("DOMContentLoaded", function () {
//                            const activeTab = "' . htmlspecialchars($active_tab, ENT_QUOTES, 'UTF-8') . '";
//                            const targetTab = document.querySelector(`a[href="#${activeTab}"]`);
//                            if (targetTab) {
//                                targetTab.click(); // Activate the tab with errors
//                            }
//                        });
//                    </script>';
//
//    if ($bestaetigung) {
//        $la_edit->add((new Checkbox('completed', [1 => vars('completed_hint')])));
//    }
//
//    $la_edit->transact(vars('save'), $url_lang . $file_url);
//
//    if ($la_edit->isFilled()) {
//
//        $fachsemester = $request['post']['fachsemester'];
//        $completed = 0;
//        if ($bestaetigung) {
//            if (isset($request['post']['completed']) and isset($request['post']['completed'][0])) {
//                $completed = 1;
//            }
//        } else {
//            $completed = 1;
//        }
//
//
//        if ($request['post']['fachsemester'] === '') {
//            $fachsemester = 0;
//        } elseif (filter_var($request['post']['fachsemester'], FILTER_VALIDATE_INT) !== false) {
//            $fachsemester = (int)$request['post']['fachsemester'];
//        }
//
//        if (empty($request['post']['weitere_la'])) {
//            $request['post']['weitere_la'] = 0;
//        }
//
//        $lehrauftrag_dir = $config['lehrauftrag_dir'] . $la_edit_data['id'] . '/';
//
//        if (!file_exists($lehrauftrag_dir)) {
//            mkdir($lehrauftrag_dir, 0777, true);
//        }
//
//        $all_files = array_merge($all_files, ['file_scientology', 'file_verfassung', 'file_personalbogen']);
//
//        $myfiles = [];
//        foreach ($all_files as $individual_file) {
//            // Check if a valid file exists in the session (validated before submission)
//            $sessionFilePath = $_SESSION['uploaded_files'][$individual_file]['path'] ?? null;
//            $originalFileName = $_SESSION['uploaded_files'][$individual_file]['original_name'] ?? null;
//
//            if ($sessionFilePath && file_exists($sessionFilePath)) {
//                $fileExtension = strtolower(pathinfo((string) $originalFileName, PATHINFO_EXTENSION));
//                $newFileName = $time . '_' . gen_code(30) . '.' . $fileExtension;
//
//                // Ensure unique file name in the target directory
//                while (file_exists($lehrauftrag_dir . $newFileName)) {
//                    $newFileName = $time . '_' . gen_code(30) . '.' . $fileExtension;
//                }
//
//                // Move the file from the session directory to the target directory
//                if (rename($sessionFilePath, $lehrauftrag_dir . $newFileName)) {
//                    $myfiles[$individual_file] = $newFileName;
//
//                    // Clean up the session entry after moving
//                    unset($_SESSION['uploaded_files'][$individual_file]);
//                } else {
//                    // Handle failure to move the file
//                    $myfiles[$individual_file] = null;
//                }
//            } else {
//                // No file uploaded or found in session; use existing data
//                $myfiles[$individual_file] = $la_edit_data[$individual_file] ?? null;
//            }
//        }
//
//
//        if (isset($request['post']['tum_lehrerfahrung']) and $request['post']['tum_lehrerfahrung'] == '1') {
//            //fetch data if email is tum
//            $lecturerdata = get_tum_credentials($request['post']['email']);
//            if ($lecturerdata) {
//                $request['db']['titel'] = $lecturerdata['title'];
//                $request['db']['nachname'] = $lecturerdata['lastname'];
//                $request['db']['vorname'] = $lecturerdata['firstname'];
//                $request['db']['lehrerfahrung'] = 1;
//                $request['db']['tum_lehrerfahrung'] = 1;
//            }
//        }
//        $old_data = $db->query("SELECT * FROM lehrauftrag__dozenten WHERE id='" . $request['db']['edit'] . "'")->fetch_assoc();
//        $changes = [];
//        $changes_de = [];
//        $fields_updated = [];
//        $fields_updated_de = [];
//        $fields_to_compare = [// post -> db
//            'application_round' => 'round_id',
//            'module_number' => 'modul_nr',
//            'lv_number' => 'tumonlinelv',
//            'fachsemester' => 'fachsemester',
//            'semester' => 'semester',
//            'studiengang' => 'studiengang_id',
//            'abschluss' => 'bsc_msc',
//            'finanzierung' => 'finanzierung',
//            'lehrveranstaltung' => 'veranstaltung',
//            'lv_type' => 'type',
//            'lv_art' => 'art',
//            'lv_dauer' => 'dauer_h',
//            'lv_besoldung' => 'besoldet',
//            'block' => 'block',
//            'credits' => 'credits',
//            'lehrerfahrung' => 'lehrerfahrung',
//            'tum_lehrerfahrung' => 'tum_lehrerfahrung',
//            'lehrdeputate_erf' => 'lehrdeputate_erf',
//            'weitere_la' => 'weitere_la',
//            'anrede' => 'dozent_anrede',
//            'titel' => 'dozent_titel',
//            'nachname' => 'dozent_name',
//            'vorname' => 'dozent_vorname',
//            'email' => 'dozent_mail',
//            'lehrstuhl' => 'lehrstuhl_id'
//        ];
//
//        foreach ($fields_to_compare as $post_field => $db_field) {
//            $old_value = !empty($old_data[$db_field]) ? $old_data[$db_field] : 'empty';
//            $new_value = !empty($request['db'][$post_field]) ? $request['db'][$post_field] : 'empty';
//            if ($old_value != $new_value) {
//                $fields_updated[] = "$post_field | Old: $old_value | New: $new_value";
//                $fields_updated_de[] = "$post_field | Alt: $old_value | Neu: $new_value";
//            }
//        }
//        if (count($fields_updated) > 0) {
//            $changes[] = "Updates were made for the fields: " . implode("; ", $fields_updated);
//            $changes_de[] = "Aktualisierungen wurden für die Felder vorgenommen: " . implode("; ", $fields_updated_de);
//        }
//
//        if (count($changes) > 0) {
//            $action_log = implode("; ", $changes);
//            $action_log_de = implode("; ", $changes_de);
//            $username = $userdata['username'];
//            $timestamp = time();
//            $db->query("INSERT INTO lehrauftrag__dozenten_logs (la_id, action,action_de, username, timestamp, ip) VALUES ('" . $request['db']['edit'] . "', '$action_log', '$action_log_de', '$username', '$timestamp', '$ip')");
//        }
//        $db->query("UPDATE lehrauftrag__dozenten SET
//                round_id='" . $request['db']['application_round'] . "',
//                veranstaltung='" . $request['db']['lehrveranstaltung'] . "',
//                type='" . $request['db']['lv_type'] . "',
//                modul_nr='" . $request['db']['module_number'] . "',
//                tumonlinelv='" . $request['db']['lv_number'] . "',
//                block='" . $request['db']['block'] . "',
//                studiengang_id='" . $request['db']['studiengang'] . "',
//                bsc_msc='" . $request['db']['abschluss'] . "',
//                art='" . $request['db']['lv_art'] . "',
//                besoldet='" . $request['db']['lv_besoldung'] . "',
//                finanzierung='" . ($request['db']['finanzierung'] ??  null) . "',
//                fachsemester='" . $fachsemester . "',
//                semester='" . $request['db']['semester'] . "',
//                dauer_h='".(float)str_replace(",", ".", $request['db']['lv_dauer'])."',
//                dozent_anrede='" . $request['db']['anrede'] . "',
//                dozent_titel='" . $request['db']['titel'] . "',
//                dozent_name='" . $request['db']['nachname'] . "',
//                dozent_vorname='" . $request['db']['vorname'] . "',
//                dozent_mail='" . $request['db']['email'] . "',
//                edit='" . $userdata['id'] . "',
//                TIMESTAMP='" . $time . "',
//                file_general_justification='" . $myfiles['file_general_justification'] . "',
//                file_module_description='" . $myfiles['file_module_description'] . "',
//                file_remuneration_justification='" . $myfiles['file_remuneration_justification'] . "',
//                file_pflichtfach='" . $myfiles['file_pflichtfach'] . "',
//                file_cv='" . $myfiles['file_cv'] . "',
//                file_publication_list='" . $myfiles['file_publication_list'] . "',
//                file_certificate='" . $myfiles['file_certificate'] . "',
//                file_scientology='" . $myfiles['file_scientology'] . "',
//                file_verfassung='" . $myfiles['file_verfassung'] . "',
//                file_personalbogen='" . $myfiles['file_personalbogen'] . "',
//                credits='" . $request['db']['credits'] . "',
//                lehrerfahrung='" . $request['db']['lehrerfahrung'] . "',
//                tum_lehrerfahrung='" . $request['db']['tum_lehrerfahrung'] . "',
//                lehrdeputate_erf='" . $request['db']['lehrdeputate_erf'] . "',
//                weitere_la='".(float)str_replace(",", ".", $request['db']['weitere_la'])."',
//                completed='" . $completed . "'
//            WHERE
//                id='" . $la_edit_data['id'] . "' AND
//                lehrstuhl_id='" . $userdata['org'] . "'");
//
//
//        if ($completed == 1) {
//            //fetching current max id from db and increment it for the next email id
//            $result = $db->query("SELECT MAX(id) as max_id FROM lehrauftrag__dozenten");
//            $row = $result->fetch_assoc();
//            $max_id = $row['max_id'];
//
//            $new_id = $max_id;
//
//            $new_id = str_pad((string) $max_id, 3, '0', STR_PAD_LEFT); //new id has leading zeros and is always 3 digits long
//            $id = $config['school'].'-LA-' . $new_id;
//
//            $contactmgmt_q = $db->query("SELECT email FROM config__contact WHERE position = 'Lehraufträge'");
//            $contactmgmt = $contactmgmt_q->fetch_assoc();
//            #MESSAGE TO ADMINISTRATION
//            $msg = require __DIR__ . '/content/lehrauftrag_neu_verwaltung.php';
//            $msg_title = 'Neuer Lehrauftrag #' . $id;
//            $mail = new MyMailer($msg, $msg_title, $contactmgmt['email']);
//            $mailSuccess = $mail->sendMyMail();
//            if ($request['db']['tum_lehrerfahrung'] == 1) {
//                #MESSAGE TO USER(who teach in last 2 semster)
//                $msg_user = require __DIR__ . '/content/lehrauftrag_neu_old_user.php';
//                $msg_title_user = 'Neuer Lehrauftrag #' . $id;
//                $msg_recipient_user = $userdata['username'].'@mytum.de';
//                $mailSuccess_user = MyMailer::simpleSendMail($msg_user, $msg_title_user, $msg_recipient_user);
//            } else {
//                #MESSAGE TO USER
//                $msg_user = require __DIR__ . '/content/lehrauftrag_neu_user.php';
//                $msg_title_user = 'Neuer Lehrauftrag #' . $id;
//                $msg_recipient_user = $userdata['username'].'@mytum.de';
//                $mailSuccess_user = MyMailer::simpleSendMail($msg_user, $msg_title_user, $msg_recipient_user);
//            }
//            if ((!$mailSuccess) or (!$mailSuccess_user)) {
//                $_SESSION['error'] = MyMailer::$errorqueue;
//            } else {
//                $_SESSION['success'] = (isset($_SESSION['success']) ? $_SESSION['success'] . ' ' : '') . vars('mail_sent');
//            }
//        }
//        $_SESSION['success'] = (isset($_SESSION['success']) ? $_SESSION['success'] . ' ' : '') . vars('la_success_session');
//        redirect($url_lang . $file_url);
//    }
//
//} # END EDIT

//### ADD LA ###
//if (isset($request['get']['add'])) {
//
//    /* PREPARE FIELDS */
//    $fields	= ['application_round', 'module_number', 'fachsemester', 'lv_number', 'semester', 'studiengang', 'abschluss', 'lehrveranstaltung', 'lehrveranstaltung_teilnehmer', 'lv_type', 'lv_art', 'dauer_h', 'lv_dauer', 'lv_besoldung', 'titel', 'anrede', 'nachname', 'vorname', 'email', 'block', 'credits', 'lehrerfahrung', 'tum_lehrerfahrung', 'lehrdeputate_erf', 'weitere_la', 'bestaetigung'];
//    foreach ($fields as $tmp_arr) {
//        $request['post'][$tmp_arr] ??= '';
//    }
//
//    $la_add = new PolyForm();
//    echo content(64);
//    echo '<h2>'.vars('req_assignment').'</h2>';
//    $la_add->initialize($url_lang.$file_url.'neu', 'apply', 'post');
//
//    echo '<h3>'.vars('daten_lehrveranstaltung').'</h3>';
//    $application_round_validation = function ($value) use ($round_options) {
//        if ($value < 1 || !array_key_exists($value, $round_options)) {
//            return 1;
//        }
//        return 0;
//    };
//    $la_add->add((new Select('application_round', $round_options))->setDefaultValue($request['post']['application_round'])->setTitle(vars('prop_round'))->setMandatory(true)->setValidation($application_round_validation));
//
//    $studiengangValidation = function ($value) use ($studiengang) {
//        if ($value < 1 or !array_key_exists($value, $studiengang)) {
//            return 1;
//        }
//        return 0;
//    };
//    $la_add->add((new Select('studiengang', $studiengang))->setDefaultValue($request['post']['studiengang'])->setValidation($studiengangValidation)->setMandatory());
//
//    $abschulsValidation = function ($value) use ($bscmsc_options) {
//        if ($value < 1 or !array_key_exists($value, $bscmsc_options)) {
//            return 1;
//        }
//        return 0;
//    };
//    $la_add->add((new Select('abschluss', $bscmsc_options))->setDefaultValue($request['post']['abschluss'])->setValidation($abschulsValidation)->setMandatory());
//
//    $la_add->add((new FormField('lehrveranstaltung'))->setDefaultValue($request['post']['lehrveranstaltung'])->setHelpText(vars('lehrveranstaltung_help'))->setMandatory());
//
//    $module_number_validation = function ($value) {
//        if (strlen((string) $value) > 255) {
//            return 1;
//        }
//        return 0;
//    };
//    $la_add->add((new FormField('module_number'))->setRequired(false)->setDefaultValue($request['post']['module_number'])->setValidation($module_number_validation)->setHelpText(vars('opt_anbgabe')));
//
//    $lv_number_validation = function ($value) {
//        if (strlen((string) $value) > 255) {
//            return 1;
//        }
//        return 0;
//    };
//    $la_add->add((new FormField('lv_number'))->setRequired(false)->setDefaultValue($request['post']['lv_number'])->setValidation($lv_number_validation)->setHelpText(vars('lv_optional')));
//
//    $lv_type_validation = function ($value) use ($vl_type_options) {
//        if ($value < 1 || !array_key_exists($value, $vl_type_options)) {
//            return 1;
//        }
//        return 0;
//    };
//    $la_add->add((new Select('lv_type', $vl_type_options))->setDefaultValue($request['post']['lv_type'])->setValidation($lv_type_validation)->setMandatory());
//
//    $lv_art_validation = function ($value) use ($vl_art_options) {
//        if ($value < 1 || !array_key_exists($value, $vl_art_options)) {
//            return 1;
//        }
//        return 0;
//    };
//    $la_add->add((new Select('lv_art', $vl_art_options))->setDefaultValue($request['post']['lv_art'])->setValidation($lv_art_validation)->setMandatory());
//
//    $besoldet_validation = function ($value) use ($besoldet_options) {
//        if ($value < 1 || !array_key_exists($value, $besoldet_options)) {
//            return 1;
//        }
//        return 0;
//    };
//    $config['js'] .= $js_optional_section;
//
//
//    $la_add->optional_section('lv_besoldung', [(new TextArea('finanzierung'))
//        ->setHelpText(vars('finanzierung_help'))], $besoldet_options, null, '1', true, $besoldet_validation, false, true);
//
//    $la_add->add((new FormField('lv_dauer'))->setDefaultValue($request['post']['lv_dauer'])->setInputAddon('SWS')->setMandatory());
//
//    $fachsemester_validation = function ($value) {
//        if ($value === '') {
//            return 0;
//        } elseif (filter_var($value, FILTER_VALIDATE_INT) !== false) {
//            return 0;
//        } else {
//            return 1;
//        }
//    };
//    $la_add->add((new FormField('fachsemester'))->setRequired(false)->setDefaultValue($request['post']['fachsemester'])->setValidation($fachsemester_validation));
//
//    $semester_validation = function ($value) use ($semester_options) {
//        if ($value == -1 || !array_key_exists($value, $semester_options)) {
//            return 1;
//        }
//        return 0;
//    };
//    $la_add->add((new Select('semester', $semester_options))->setDefaultValue($request['post']['semester'])->setValidation($semester_validation)->setMandatory());
//
//    $block_validation = function ($value) use ($yesno_options) {
//        if ($value < 1 || !array_key_exists($value, $yesno_options)) {
//            return 1;
//        }
//        return 0;
//    };
//    $la_add->add((new Select('block', $yesno_options))->setDefaultValue($request['post']['block'])->setValidation($block_validation)->setMandatory());
//
//    $la_add->add((new FormField('credits'))->setDefaultValue($request['post']['credits'])->setInputAddon('ECTS')->setMandatory());
//    echo '<b>'.vars('la_info_request').'</b></br></br>';
//    $la_add->transact(vars('la_initial_application'), $url_lang.$file_url);
//
//    if ($la_add->isFilled()) {
//
//        $fachsemester = 0;
//
//        if (filter_var($request['post']['fachsemester'], FILTER_VALIDATE_INT) !== false) {
//            $fachsemester = (int) $request['post']['fachsemester'];
//        } elseif ($request['post']['fachsemester'] === '') {
//            $fachsemester = 0;
//        }
//
//        $change_str_add = "created by " . $userdata['username'] . " on " . $time . " from " . $ip;
//        $db->query("INSERT INTO lehrauftrag__dozenten
//                        SET
//                            round_id = '".$request['db']['application_round']."',
//                            block='".$request['db']['block']."',
//                            veranstaltung='".$request['db']['lehrveranstaltung']."',
//                            modul_nr='".$request['db']['module_number']."',
//                            tumonlinelv='".$request['db']['lv_number']."',
//                            type='".$request['db']['lv_type']."',
//                            lehrstuhl_id='".$userdata['org']."',
//                            studiengang_id='".$request['db']['studiengang']."',
//                            bsc_msc='".$request['db']['abschluss']."',
//                            art='".$request['db']['lv_art']."',
//                            fachsemester='".$fachsemester."',
//                            semester='".$request['db']['semester']."',
//                            besoldet='".$request['db']['lv_besoldung']."',
//                            finanzierung='".($request['db']['lv_besoldung'] ?? '')."',
//                            dauer_h='".(float)str_replace(",", ".", $request['db']['lv_dauer'])."',
//                            edit='".$userdata['id']."',
//                            timestamp='".$time."',
//                            credits='".$request['db']['credits']."',
//                            agreement='".($bestaetigung == 1 ? '1' : '0')."',
//                            change_history=CONCAT(IFNULL(change_history, ''), '".$change_str_add."')
//                            ");
//        $set_id_query = $db->query("SELECT id FROM lehrauftrag__dozenten WHERE edit='".$userdata['id']."' AND timestamp='".$time."'");
//        $set_id = $set_id_query->fetch_assoc();
//        $new_id = $set_id['id'];
//        if (strlen((string) $set_id['id']) == 1) {
//            $new_id = '00'.$new_id;
//        }
//        if (strlen((string) $set_id['id']) == 2) {
//            $new_id = '0'.$new_id;
//        }
//        $id = $config['school'].'-LA-'.$new_id;
//
//        $_SESSION['success'] = vars('antrag_1').$id.vars('antrag_2');
//        redirect($url_lang.$file_url.'bearbeiten/'.$new_id.'?view=dozent');
//
//    }
//} # END ADD

//### VIEW DETAILS ###
//if (isset($request['get']['show_details'])) {
//    $la_req = $db->query("SELECT d.id, d.genehmigt,d.fachsemester,d.credits, d.modul_nr, d.tumonlinelv, d.semester, d.block, d.weitere_la, d.lehrerfahrung,d.lehrdeputate_erf, d.dozent_anrede, d.dozent_titel, d.dozent_name, d.dozent_vorname, d.dozent_mail, d.veranstaltung, d.file_general_justification, d.file_remuneration_justification, d.file_pflichtfach, d.file_cv, d.file_publication_list, d.file_certificate, r.name as round, l.name as lehrstuhl, s.name as studiengang, d.bsc_msc, d.art, d.dauer_h, d.besoldet, u.firstname as firstname_la, u.lastname as lastname_la, u.contact_mail as email_la, d.finanzierung, v.name as lv_type
//			FROM lehrauftrag__dozenten as d
//			JOIN lehrstuhl as l ON d.lehrstuhl_id=l.id
//			LEFT JOIN lehrauftrag__round as r on d.round_id=r.id
//			JOIN studiengang as s ON d.studiengang_id=s.id
//			JOIN user as u ON d.edit=u.id
//			JOIN vorlesung_type as v ON d.type=v.id
//            WHERE d.active AND d.id='".$request['db']['show_details']."' AND d.lehrstuhl_id='".$userdata['org']."'");
//
//    if ($la_req->num_rows == 1) {
//        $la = $la_req->fetch_assoc();
//        $la_id = $la['id'];
//        if (strlen((string) $la['id']) == 1) {
//            $la['id'] = '00'.$la['id'];
//        }
//        if (strlen((string) $la['id']) == 2) {
//            $la['id'] = '0'.$la['id'];
//        }
//        $id = $config['school'].'-LA-'.$la['id'];
//        $yesno_options[0] = 'n/a';
//
//        require_once($url_ftp.'templates/top.php');
//        echo content(56);
//        echo '<h2>'.$id.'</h2>';
//        echo '<h3>'.vars('veranstaltung').'</h3>
//		<table class="table table-striped">
//		<tr><td><strong>'.vars('chair').'</strong></td><td colspan="2">'.htmlspecialchars_decode((string) $la['lehrstuhl']).'</td></tr>
//        <tr><td><strong>'.vars('prop_round').'</strong></td><td colspan="2">'.$la['round'].'</td></tr>
//        <tr><td><strong>'.vars('studiengang').'</strong></td><td>'.$la['studiengang'].'</td><td>'.$bscmsc_options[$la['bsc_msc']].'</td></tr>
//        <tr><td><strong>'.vars('lehrveranstaltung').'</strong></td><td colspan="2">'.$la['veranstaltung'].'</td></tr>
//        <tr><td><strong>'.vars('module_number').'</strong></td><td colspan="2">'.$la['modul_nr'].'</td></tr>
//        <tr><td><strong>'.vars('lv_number').'</strong></td><td colspan="2">'.$la['tumonlinelv'].'</td></tr>
//		<tr><td><strong>'.vars('vl_type').'</strong></td><td colspan="2">'.$la['lv_type'].'</td></tr>
//		<tr><td><strong>'.vars('lv_art').'</strong></td><td colspan="2">'.$vl_art_options[$la['art']].'</td></tr>
//		<tr><td><strong>'.vars('lv_besoldung').'</strong></td><td colspan="2">'.$besoldet_options[$la['besoldet']].'</td></tr>
//		<tr><td><strong>'.vars('finanzierung').'</strong></td><td colspan="2">'.($la['finanzierung'] ?: "n/a").'</td></tr>
//		<tr><td><strong>'.vars('lv_dauer').'</strong></td><td colspan="2">'.$la['dauer_h'].' SWS</td></tr>
//		<tr><td><strong>'.vars('fachsemester').'</strong></td><td colspan="2">'.$la['fachsemester'].'</td></tr>
//		<tr><td><strong>'.vars('semester').'</strong></td><td colspan="2">'.$semester_options[$la['semester']].'</td></tr>
//		<tr><td><strong>'.vars('blockveranstaltung').'</strong></td><td colspan="2">'.$yesno_options[$la['block']].'</td></tr>
//		<tr><td><strong>'.vars('credits').'</strong></td><td colspan="2">'.$la['credits'].' ECTS</td></tr>
//		<tr><td><strong>'.vars('genehmigt').'</strong></td><td colspan="2">'.$genehmigt_options[$la['genehmigt']].'</td></tr>
//		<tr><td><strong>'.vars('antragsteller').'</strong></td><td colspan="2">'.$la['firstname_la'].' '.$la['lastname_la'].'<br>'.$la['email_la'].'</td></tr>
//		</table>
//		<h3>'.vars('dozent').'</h3>
//		<table class="table table-striped">
//		<tr><td><strong>'.vars('anrede').'</strong></td><td colspan="2">'.$anrede_options[$la['dozent_anrede']].'</td></tr>
//		<tr><td><strong>'.vars('title').'</strong></td><td colspan="2">'.$la['dozent_titel'].'</td></tr>
//		<tr><td><strong>'.vars('nachname').'</strong></td><td colspan="2">'.$la['dozent_name'].'</td></tr>
//		<tr><td><strong>'.vars('vorname').'</strong></td><td colspan="2">'.$la['dozent_vorname'].'</td></tr>
//		<tr><td><strong>'.vars('email').'</strong></td><td colspan="2">'.$la['dozent_mail'].'</td></tr>
//		<tr><td><strong>'.vars('lehrerfahrung').'</strong></td><td colspan="2">'.$yesno_options[$la['lehrerfahrung'] != '' ? $la['lehrerfahrung'] : -1].'</td></tr>
//		<tr><td><strong>'.vars('lehrdeputate_erf').'</strong></td><td colspan="2">'.$yesno_options[$la['lehrdeputate_erf'] != '' ? $la['lehrdeputate_erf'] : -1].'</td></tr>
//		<tr><td><strong>'.vars('weitere_la').'</strong></td><td colspan="2">'.$la['weitere_la'].'</td></tr>
//		</table>';
//        /*echo '<h3>Verantwortlich</h3>';
//        echo '<table class="table table-striped">
//        <tr><td><strong>'.vars('name').'</strong></td><td>'.$la['firstname'].' '.$la['lastname'].'</td></tr>';
//        echo '<tr><td><strong>'.vars('email').'</strong></td><td>'.$la['contact_mail'].'</td></tr>';
//        echo '</table>';*/
//
//        echo '<h3>'.vars('attachments').'</h3>
//		<table class="table table-striped">';
//        echo '<tr><td><strong>'.vars('file_general_justification').'</strong></td><td>';
//        if (!empty($la['file_general_justification'])) {
//            echo '<a href="'.$url_lang.'Download/LA/'.$la['file_general_justification'].'"><img src="'.$url.'assets/img/pdf.png" alt="Download" /> Download</a>';
//        }
//        echo '</td></tr>';
//        echo '<tr><td><strong>'.vars('file_remuneration_justification_optional').'</strong></td><td>';
//        if (!empty($la['file_remuneration_justification']) and $la['besoldet'] == 1) {
//            echo '<a href="'.$url_lang.'Download/LA/'.$la['file_remuneration_justification'].'"><img src="'.$url.'assets/img/pdf.png" alt="Download" /> Download</a>';
//        }
//        echo '</td></tr>';
//        echo '<tr><td><strong>'.vars('file_pflichtfach').'</strong></td><td>';
//        if (!empty($la['file_pflichtfach']) and $la['art'] == 1) {
//            echo '<a href="'.$url_lang.'Download/LA/'.$la['file_pflichtfach'].'"><img src="'.$url.'assets/img/pdf.png" alt="Download" /> Download</a>';
//        }
//        echo '</td></tr>';
//        echo '<tr><td><strong>'.vars('file_cv').'</strong></td><td>';
//        if (!empty($la['file_cv'])) {
//            echo '<a href="'.$url_lang.'Download/LA/'.$la['file_cv'].'"><img src="'.$url.'assets/img/pdf.png" alt="Download" /> Download</a>';
//        }
//        echo '</td></tr>';
//        echo '<tr><td><strong>'.vars('publication_list').'</strong></td><td>';
//        if (!empty($la['file_publication_list'])) {
//            echo '<a href="'.$url_lang.'Download/LA/'.$la['file_publication_list'].'"><img src="'.$url.'assets/img/pdf.png" alt="Download" /> Download</a>';
//        }
//        echo '</td></tr>';
//        echo '<tr><td><strong>'.vars('certificate').'</strong></td><td>';
//        if (!empty($la['file_certificate'])) {
//            echo '<a href="'.$url_lang.'Download/LA/'.$la['file_certificate'].'"><img src="'.$url.'assets/img/pdf.png" alt="Download" /> Download</a>';
//        }
//        echo '</td></tr>';
//        echo '</table>';
//
//        echo '<p><a href="'.$url_lang.$file_url.'" role="button" class="btn btn-secondary">'.vars('back').'</a></p>';
//
//        require_once($url_ftp.'templates/bottom.php');
//    } else {
//        unset($request['get']['show_details']);
//        $request['sess']['error'] = vars('not_found');
//    }
//}

//if (isset($request['get']['show_details_vlg'])) {
//    $ver_req = $db->query("SELECT ver.id as vid, d.id as did, d.genehmigt,d.fachsemester,d.credits, d.modul_nr, d.tumonlinelv, d.semester, d.block, d.weitere_la, d.lehrerfahrung,d.lehrdeputate_erf, d.dozent_anrede, d.dozent_titel, d.dozent_name, d.dozent_vorname, d.dozent_mail, d.veranstaltung, d.file_general_justification, d.file_remuneration_justification, d.file_pflichtfach, d.file_cv, d.file_publication_list, d.file_certificate, ver.file_personalbogen, ver.file_additionaldata, ver.teilnehmer as participants, ver.prueffaelle as exam_participants, r.name as round, l.name as lehrstuhl, s.name as studiengang, d.bsc_msc, d.art, d.dauer_h, d.besoldet, u.firstname as firstname_vlg, u.lastname as lastname_vlg, u.contact_mail as email_vlg, u2.firstname as firstname_la, u2.lastname as lastname_la, u2.contact_mail as email_la, d.finanzierung, v.name as lv_type
//			FROM lehrauftrag__dozenten as d
//			JOIN lehrauftrag__verlaengerung as ver ON ver.dozent_id=d.id
//			JOIN lehrstuhl as l ON d.lehrstuhl_id=l.id
//			LEFT JOIN lehrauftrag__round as r on ver.round_id=r.id
//			JOIN studiengang as s ON d.studiengang_id=s.id
//			JOIN user as u ON ver.edit=u.id
//			JOIN user as u2 ON d.edit=u2.id
//			JOIN vorlesung_type as v ON d.type=v.id
//            WHERE ver.active AND ver.id='".$request['db']['show_details_vlg']."' AND d.lehrstuhl_id='".$userdata['org']."'");
//
//    if ($ver_req->num_rows == 1) {
//        $ver = $ver_req->fetch_assoc();
//        $ver_id = $ver['vid'];
//        if (strlen((string) $ver['vid']) == 1) {
//            $ver['vid'] = '00'.$ver['vid'];
//        }
//        if (strlen((string) $ver['vid']) == 2) {
//            $ver['vid'] = '0'.$ver['vid'];
//        }
//        $doz_id = $ver['did'];
//        if (strlen((string) $ver['did']) == 1) {
//            $ver['did'] = '00'.$ver['did'];
//        }
//        if (strlen((string) $ver['did']) == 2) {
//            $ver['did'] = '0'.$ver['did'];
//        }
//        $id = $config['school'].'-VLG-'.$ver['vid'];
//        $did = $config['school'].'-LA-'.$ver['did'];
//        $yesno_options[0] = 'n/a';
//
//        require_once($url_ftp.'templates/top.php');
//        echo content(56);
//        echo '<h2>'.$id.'</h2>';
//        echo '<h5>'.vars('vlg_connected_to').'<a href='.$url_lang.$file_url.'Ansicht/'.$ver['did'].'>'.$did.'</a></h5>';
//        echo '<h3>'.vars('veranstaltung').'</h3>
//		<table class="table table-striped">
//		<tr><td><strong>'.vars('chair').'</strong></td><td colspan="2">'.htmlspecialchars_decode((string) $ver['lehrstuhl']).'</td></tr>
//        <tr><td><strong>'.vars('prop_round').'</strong></td><td colspan="2">'.$ver['round'].'</td></tr>
//        <tr><td><strong>'.vars('studiengang').'</strong></td><td>'.$ver['studiengang'].'</td><td>'.$bscmsc_options[$ver['bsc_msc']].'</td></tr>
//        <tr><td><strong>'.vars('lehrveranstaltung').'</strong></td><td colspan="2">'.$ver['veranstaltung'].'</td></tr>
//        <tr><td><strong>'.vars('module_number').'</strong></td><td colspan="2">'.$ver['modul_nr'].'</td></tr>
//        <tr><td><strong>'.vars('lv_number').'</strong></td><td colspan="2">'.$ver['tumonlinelv'].'</td></tr>
//		<tr><td><strong>'.vars('vl_type').'</strong></td><td colspan="2">'.$ver['lv_type'].'</td></tr>
//		<tr><td><strong>'.vars('lv_art').'</strong></td><td colspan="2">'.$vl_art_options[$ver['art']].'</td></tr>
//		<tr><td><strong>'.vars('lv_besoldung').'</strong></td><td colspan="2">'.$besoldet_options[$ver['besoldet']].'</td></tr>
//		<tr><td><strong>'.vars('finanzierung').'</strong></td><td colspan="2">'.($ver['finanzierung'] ?: "n/a").'</td></tr>
//		<tr><td><strong>'.vars('lv_dauer').'</strong></td><td colspan="2">'.$ver['dauer_h'].' SWS</td></tr>
//		<tr><td><strong>'.vars('fachsemester').'</strong></td><td colspan="2">'.$ver['fachsemester'].'</td></tr>
//		<tr><td><strong>'.vars('semester').'</strong></td><td colspan="2">'.$semester_options[$ver['semester']].'</td></tr>
//		<tr><td><strong>'.vars('blockveranstaltung').'</strong></td><td colspan="2">'.$yesno_options[$ver['block']].'</td></tr>
//		<tr><td><strong>'.vars('credits').'</strong></td><td colspan="2">'.$ver['credits'].' ECTS</td></tr>
//		<tr><td><strong>'.vars('genehmigt').'</strong></td><td colspan="2">'.$genehmigt_options[$ver['genehmigt']].'</td></tr>
//		<tr><td><strong>'.vars('antragsteller_la').'</strong></td><td colspan="2">'.$ver['firstname_la'].' '.$ver['lastname_la'].'<br>'.$ver['email_la'].'</td></tr>
//		<tr><td><strong>'.vars('antragsteller_vlg').'</strong></td><td colspan="2">'.$ver['firstname_vlg'].' '.$ver['lastname_vlg'].'<br>'.$ver['email_vlg'].'</td></tr>
//		<tr><td><strong>'.vars('participants').'</strong></td><td colspan="2">'.$ver['participants'].'</td></tr>
//		<tr><td><strong>'.vars('exam_participants').'</strong></td><td colspan="2">'.$ver['exam_participants'].'</td></tr>
//		</table>
//		<h3>'.vars('dozent').'</h3>
//		<table class="table table-striped">
//		<tr><td><strong>'.vars('anrede').'</strong></td><td colspan="2">'.$anrede_options[$ver['dozent_anrede']].'</td></tr>
//		<tr><td><strong>'.vars('title').'</strong></td><td colspan="2">'.$ver['dozent_titel'].'</td></tr>
//		<tr><td><strong>'.vars('nachname').'</strong></td><td colspan="2">'.$ver['dozent_name'].'</td></tr>
//		<tr><td><strong>'.vars('vorname').'</strong></td><td colspan="2">'.$ver['dozent_vorname'].'</td></tr>
//		<tr><td><strong>'.vars('email').'</strong></td><td colspan="2">'.$ver['dozent_mail'].'</td></tr>
//		<tr><td><strong>'.vars('lehrerfahrung').'</strong></td><td colspan="2">'.$yesno_options[$ver['lehrerfahrung']].'</td></tr>
//		<tr><td><strong>'.vars('lehrdeputate_erf').'</strong></td><td colspan="2">'.$yesno_options[$ver['lehrdeputate_erf']].'</td></tr>
//		<tr><td><strong>'.vars('weitere_la').'</strong></td><td colspan="2">'.$ver['weitere_la'].'</td></tr>
//		</table>';
//
//        echo '<h3>'.vars('attachments').'</h3>
//		<table class="table table-striped">';
//        echo '<tr><td><strong>'.vars('file_general_justification').'</strong></td><td>';
//        if (!empty($ver['file_general_justification'])) {
//            echo '<a href="'.$url_lang.'Download/LA/'.$ver['file_general_justification'].'"><img src="'.$url.'assets/img/pdf.png" alt="Download" /> Download</a>';
//        }
//        echo '</td></tr>';
//        echo '<tr><td><strong>'.vars('file_remuneration_justification_optional').'</strong></td><td>';
//        if (!empty($ver['file_remuneration_justification']) and $ver['besoldet'] == 1) {
//            echo '<a href="'.$url_lang.'Download/LA/'.$ver['file_remuneration_justification'].'"><img src="'.$url.'assets/img/pdf.png" alt="Download" /> Download</a>';
//        }
//        echo '</td></tr>';
//        echo '<tr><td><strong>'.vars('file_pflichtfach').'</strong></td><td>';
//        if (!empty($ver['file_pflichtfach']) and $ver['art'] == 1) {
//            echo '<a href="'.$url_lang.'Download/LA/'.$ver['file_pflichtfach'].'"><img src="'.$url.'assets/img/pdf.png" alt="Download" /> Download</a>';
//        }
//        echo '</td></tr>';
//        echo '<tr><td><strong>'.vars('file_cv').'</strong></td><td>';
//        if (!empty($ver['file_cv'])) {
//            echo '<a href="'.$url_lang.'Download/LA/'.$ver['file_cv'].'"><img src="'.$url.'assets/img/pdf.png" alt="Download" /> Download</a>';
//        }
//        echo '</td></tr>';
//        echo '<tr><td><strong>'.vars('publication_list').'</strong></td><td>';
//        if (!empty($ver['file_publication_list'])) {
//            echo '<a href="'.$url_lang.'Download/LA/'.$ver['file_publication_list'].'"><img src="'.$url.'assets/img/pdf.png" alt="Download" /> Download</a>';
//        }
//        echo '</td></tr>';
//        echo '<tr><td><strong>'.vars('certificate').'</strong></td><td>';
//        if (!empty($ver['file_certificate'])) {
//            echo '<a href="'.$url_lang.'Download/LA/'.$ver['file_certificate'].'"><img src="'.$url.'assets/img/pdf.png" alt="Download" /> Download</a>';
//        }
//        echo '</td></tr>';
//        echo '<tr><td><strong>'.vars('personalbogen').'</strong></td><td>';
//        if (!empty($ver['file_personalbogen'])) {
//            echo '<a href="'.$url_lang.'Download/LA-renewal/'.$ver['file_personalbogen'].'"><img src="'.$url.'assets/img/pdf.png" alt="Download" /> Download</a>';
//        }
//        echo '</td></tr>';
//        echo '<tr><td><strong>'.vars('additional_data').'</strong></td><td>';
//        if (!empty($ver['file_additionaldata'])) {
//            echo '<a href="'.$url_lang.'Download/LA-renewal/'.$ver['file_additionaldata'].'"><img src="'.$url.'assets/img/pdf.png" alt="Download" /> Download</a>';
//        }
//        echo '</td></tr>';
//        echo '</table>';
//
//        echo '<p><a href="'.$url_lang.$file_url.'" role="button" class="btn btn-secondary">'.vars('back').'</a></p>';
//
//        require_once($url_ftp.'templates/bottom.php');
//    } else {
//        unset($request['get']['show_details_vlg']);
//        $request['sess']['error'] = vars('not_found');
//    }
//}

//### GENEHMIGUNG MAIN ###
//if (!isset($request['get']['edit']) and !isset($request['get']['del']) and !isset($request['get']['add']) and !isset($request['get']['show_details']) and !isset($request['get']['show_details_vlg'])) {
//    $req_approved	= $db->query("SELECT d.id as did, d.*,r.* FROM lehrauftrag__dozenten d
//                                        LEFT JOIN lehrauftrag__round as r ON d.round_id = r.id
//                                        WHERE d.active AND d.lehrstuhl_id='".$userdata['org']."' AND d.genehmigt=1 ORDER BY timestamp ASC");
//    $req_pending = $db->query("SELECT d.id as did, d.*, r.*
//                           FROM lehrauftrag__dozenten d
//                           LEFT JOIN lehrauftrag__round as r ON d.round_id = r.id
//                           WHERE d.active AND d.lehrstuhl_id = '".$userdata['org']."' AND d.genehmigt = 0
//                           ORDER BY d.timestamp ASC");
//
//    $req_denied		= $db->query("SELECT d.id as did, d.*,r.* FROM lehrauftrag__dozenten d
//                                        LEFT JOIN lehrauftrag__round as r ON d.round_id = r.id
//                                        WHERE d.active AND d.lehrstuhl_id='".$userdata['org']."' AND d.genehmigt=-1 ORDER BY timestamp ASC");
//    $req_pending_vlg	= $db->query("SELECT d.id as did, d.*,r.*,v.formal_approved as formal_vlg, v.round_id, v.sc_approved as sc_vlg, v.id as vlg_id
//                                        FROM lehrauftrag__dozenten d
//                                        JOIN lehrauftrag__verlaengerung as v ON d.id=v.dozent_id
//                                        LEFT JOIN lehrauftrag__round as r ON v.round_id = r.id
//                                        WHERE d.active AND v.active
//                                        AND v.round_id = (SELECT MAX(v2.round_id) FROM lehrauftrag__verlaengerung as v2 WHERE v2.dozent_id = d.id) AND d.lehrstuhl_id='".$userdata['org']."'
//                                        AND d.genehmigt=1 AND v.genehmigt=0 ORDER BY v.timestamp ASC");
//    $req_denied_vlg	= $db->query("SELECT d.id as did, d.*,r.*,v.formal_approved as formal_vlg, v.sc_approved as sc_vlg, v.id as vlg_id
//                                        FROM lehrauftrag__dozenten d
//                                        JOIN lehrauftrag__verlaengerung as v ON d.id=v.dozent_id
//                                        LEFT JOIN lehrauftrag__round as r ON d.round_id = r.id
//                                        WHERE d.active AND v.active
//                                        AND d.lehrstuhl_id='".$userdata['org']."'
//                                        AND d.genehmigt=1 AND v.genehmigt=-1 ORDER BY v.timestamp ASC");
//
//
//    require_once($url_ftp.'templates/top.php');
//
//    echo content(56);
//
//    #Only show button for new request when there is an open renewal round
//    if (!($prop_round_result->num_rows == 0)) {
//        echo '<p><a href="'.$url_lang.$file_url.'neu/" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('new_assignment').'</a></p>';
//    } else {
//        echo '<h3>'.vars('no_LA_request').'</h3>';
//    }
//
//    if ($req_pending->num_rows != 0) {
//
//        echo '<h2>'.vars('pend_assignment').'</h2>';
//        echo '<table class="table table-striped"><thead>';
//        echo '<tr><th>ID</th><th>'.vars('dozent').'</th><th>'.vars('veranstaltung').'</th><th>Status</th><th>'.vars('prop_round').'</th><th>'.vars('action').'</th></tr></thead>';
//        echo '<tbody>';
//        $i	= 2;
//        while ($la_edit_data	= $req_pending->fetch_assoc()) {
//            echo '<tr>';
//            echo '<td>BV-LA-'.$la_edit_data['did'].'</td>';
//            echo '<td>'.$la_edit_data['dozent_titel'].' '.$la_edit_data['dozent_vorname'].' '.$la_edit_data['dozent_name'].'</td>';
//            echo '<td>'.$la_edit_data['veranstaltung'].'</td>';
//            echo '<td>';
//            if ($la_edit_data['completed'] == 1 && $la_edit_data['formal_approved'] == 1 && $la_edit_data['sc_approved'] == 1) {
//                echo vars('sc_approve');
//            } elseif ($la_edit_data['completed'] == 1 && $la_edit_data['formal_approved'] == 1) {
//                echo vars('formal_approve');
//            } elseif ($la_edit_data['completed'] == 1) {
//                echo vars('upcoming');
//            } else {
//                echo '<a href="'.$url_lang.$file_url.'bearbeiten/'.$la_edit_data['did'].'" class="btn btn-primary" role="button"><i class="glyphicon glyphicon-edit" aria-hidden="true"></i> '.vars('edit').'</a>';
//            }
//            echo '</td>';
//            echo '<td>' . ($la_edit_data['name'] == '' ? 'None' : $la_edit_data['name']) . '</td>';
//            echo '<td><div class="btn-group">';
//            if (!$la_edit_data['formal_approved'] && !$la_edit_data['sc_approved'] && !$la_edit_data['genehmigt'] && !$la_edit_data['completed']) {
//                echo '<a href="'.$url_lang.$file_url.'loeschen/'.$la_edit_data['did'].'" class="btn btn-danger table-btn" role="button"><i class="glyphicon glyphicon-trash" aria-hidden="true"></i> '.vars('delete').'</a>';
//            }
//            //echo '<a href="'.$url_lang.$file_url.'Ansicht/'.$la_edit_data['did'].'" class="btn btn-info table-btn" role="button"><i class="glyphicon glyphicon-list-alt" aria-hidden="true"></i> '.vars('details').'</a>';
//            echo '<a href="'.$url_lang.$file_url.'Ansicht/'.$la_edit_data['did'].'" class="btn btn-info table-btn" role="button"><i class="glyphicon glyphicon-info-sign" aria-hidden="true"></i> '.vars('details').'</a>';
//
//            echo '</td></div>';
//            echo '</tr>';
//        }
//        echo '</tbody></table>';
//    }
//
//    if ($req_pending_vlg->num_rows != 0) {
//
//        echo '<h2>'.vars('pend_assignment_renew').'</h2>';
//        echo '<table class="table table-striped"><thead>';
//        echo '<tr><th>ID</th><th>'.vars('dozent').'</th><th>'.vars('veranstaltung').'</th><th>Status</th><th>'.vars('prop_round').'</th><th>'.vars('action').'</th></tr></thead>';
//        echo '<tbody>';
//        $i	= 2;
//        while ($la_edit_data	= $req_pending_vlg->fetch_assoc()) {
//            echo '<tr>';
//            echo '<td>VLG-'.$la_edit_data['vlg_id'].'</td>';
//            echo '<td>'.$la_edit_data['dozent_titel'].' '.$la_edit_data['dozent_vorname'].' '.$la_edit_data['dozent_name'].'</td>';
//            echo '<td>'.$la_edit_data['veranstaltung'].'</td>';
//            echo '<td>';
//
//            if ($la_edit_data['formal_vlg'] == 1 && $la_edit_data['sc_vlg'] == 1) {
//                echo vars('renewed_sc');
//            } elseif ($la_edit_data['formal_vlg'] == 1) {
//                echo vars('renewed_formal');
//            } elseif ($la_edit_data['formal_vlg'] == 0 && $la_edit_data['sc_vlg'] == 0) {
//                echo vars('renewed_upcoming');
//            } else {
//                echo '<a href="'.$url_lang.$file_url.'bearbeiten/'.$la_edit_data['did'].'" class="btn btn-primary" role="button"><i class="glyphicon glyphicon-edit" aria-hidden="true"></i> '.vars('edit').'</a>';
//            }
//            echo '</td>';
//            echo '<td>' . ($la_edit_data['name'] == '' ? 'None' : $la_edit_data['name']) . '</td>';
//            echo '<td><div class="btn-group">';
//            if ($la_edit_data['formal_vlg'] == 0 and $la_edit_data['sc_vlg'] == 0) {
//                echo '<a href="'.$url_lang.$file_url.'loeschen_vlg/'.$la_edit_data['vlg_id'].'" class="btn btn-danger table-btn" role="button"><i class="glyphicon glyphicon-trash" aria-hidden="true"></i> '.vars('delete').'</a>';
//            }
//            echo '<a href="'.$url_lang.$file_url.'Ansicht_vlg/'.$la_edit_data['vlg_id'].'" class="btn btn-info table-btn" role="button"><i class="glyphicon glyphicon-info-sign" aria-hidden="true"></i> '.vars('details').'</a>';
//
//            echo '</td></div>';
//            echo '</tr>';
//        }
//        echo '</tbody></table>';
//    }
//
//    if ($req_approved->num_rows != 0) {
//
//        echo '<h2>'.vars('app_assignment').'</h2>';
//
//        echo '<div style="margin-bottom: 20px; display: flex; align-items: center; justify-content: flex-start;">';
//        echo '<div style="margin-top: 20px;margin-right: 10px;"><cite>'.vars('la_renewal_button_txt').'</cite></div>';
//        echo '<a href="'.$url_lang.'Lehrauftraege/Verlaengerung/" class="btn btn-primary table-btn" role="button" style="margin-top: 20px;"><i class="glyphicon glyphicon-expand" aria-hidden="true"></i> '.vars('renew').'</a>';
//        echo '</div>';
//        echo '<table class="table table-striped"><thead>';
//        echo '<tr><th>ID</th><th>'.vars('dozent').'</th><th>'.vars('veranstaltung').'</th><th>'.vars('dauer').'</th><th>'.vars('prop_round').'</th><th>Details</th></tr></thead>';
//        echo '<tbody>';
//        $i	= 2;
//        while ($la_edit_data	= $req_approved->fetch_assoc()) {
//            echo '<tr>';
//            echo '<td><div>BV-LA-'.$la_edit_data['did'].'</div><div class="text-danger">'.(!$la_edit_data['extention_active'] ? vars('no_longer_extentable') : '').'</div></td>';
//            echo '<td>'.$la_edit_data['dozent_titel'].' '.$la_edit_data['dozent_vorname'].' '.$la_edit_data['dozent_name'].'</td>';
//            echo '<td>'.$la_edit_data['veranstaltung'].'</td>';
//            echo '<td>'.$la_edit_data['dauer_h'].' SWS</td>';
//            echo '<td>' . ($la_edit_data['name'] == '' ? 'None' : $la_edit_data['name']) . '</td>';
//            echo '<td><a href="'.$url_lang.$file_url.'Ansicht/'.$la_edit_data['did'].'" class="btn btn-info" role="button"><i class="glyphicon glyphicon-info-sign" aria-hidden="true"></i> '.vars('details').'</a></td>';
//            echo '</tr>';
//        }
//        echo '</tbody></table>';
//    }
//
//    if ($req_denied->num_rows != 0) {
//        echo '<h2>'.vars('rej_assignment').'</h2>';
//        echo '<table class="table table-striped"><thead>';
//        echo '<tr><th>ID</th><th>'.vars('dozent').'</th><th>'.vars('veranstaltung').'</th><th>'.vars('dauer').'</th><th>'.vars('prop_round').'</th></tr></thead>';
//        echo '<tbody>';
//        $i	= 2;
//        while ($la_edit_data	= $req_denied->fetch_assoc()) {
//            echo '<tr>';
//            echo '<td>BV-LA-'.$la_edit_data['did'].'</td>';
//            echo '<td>'.$la_edit_data['dozent_titel'].' '.$la_edit_data['dozent_vorname'].' '.$la_edit_data['dozent_name'].'</td>';
//            echo '<td>'.$la_edit_data['veranstaltung'].'</td>';
//            echo '<td>'.$la_edit_data['dauer_h'].' SWS</td>';
//            echo '<td>' . ($la_edit_data['name'] == '' ? 'None' : $la_edit_data['name']) . '</td>';
//            echo '</tr>';
//        }
//        echo '</tbody></table>';
//    }
//
//    if ($req_denied_vlg->num_rows != 0) {
//        echo '<h2>'.vars('rej_assignment_renew').'</h2>';
//        echo '<table class="table table-striped"><thead>';
//        echo '<tr><th>ID</th><th>'.vars('dozent').'</th><th>'.vars('veranstaltung').'</th><th>'.vars('dauer').'</th><th>'.vars('prop_round').'</th></tr></thead>';
//        echo '<tbody>';
//        $i	= 2;
//        while ($la_edit_data	= $req_denied_vlg->fetch_assoc()) {
//            echo '<tr>';
//            echo '<td>VLG-'.$la_edit_data['vlg_id'].'</td>';
//            echo '<td>'.$la_edit_data['dozent_titel'].' '.$la_edit_data['dozent_vorname'].' '.$la_edit_data['dozent_name'].'</td>';
//            echo '<td>'.$la_edit_data['veranstaltung'].'</td>';
//            echo '<td>'.$la_edit_data['dauer_h'].' SWS</td>';
//            echo '<td>' . ($la_edit_data['name'] == '' ? 'None' : $la_edit_data['name']) . '</td>';
//
//            echo '</tr>';
//        }
//        echo '</tbody></table>';
//    }
//
//
//
//    if ($req_pending->num_rows == 0 and $req_denied->num_rows == 0 and $req_approved->num_rows == 0 and $req_pending_vlg->num_rows == 0 and $req_denied_vlg->num_rows != 0) {
//        echo '<p>'.vars('no_assignment').'</p>';
//    }
//
//    require_once($url_ftp.'templates/bottom.php');
//}
