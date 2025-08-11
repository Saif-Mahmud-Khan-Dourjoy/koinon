<?php

//
//global $db, $url_ftp, $config, $url_lang, $userdata, $time, $url,$request;
//
//const koinon_cms = true;
//
//$access	=	2;
//$rights = 3;
//require_once('includes/global.php');
//
//$dir		=	'lst_deputat';
//$subdir		=	'mgmt_deputat';
//$file_url	=	'Lehrdeputate/Verwaltung/';
//
//use App\view\lehrdeputat\LehrdeputatMgmtView;
//use App\model\lehrdeputat\LehrdeputatMgmtModel;
//use App\controller\lehrdeputat\LehrdeputatMgmtController;
//
//require_once('lehrdeputat/view/LehrdeputatMgmtView.php');
//require_once('lehrdeputat/model/LehrdeputatMgmtModel.php');
//require_once('lehrdeputat/controller/LehrdeputatMgmtController.php');
//
//
//$model = new LehrdeputatMgmtModel($db);
//$view = new LehrdeputatMgmtView();
//$controller = new LehrdeputatMgmtController($model, $view, $request);
//
//$controller->handleRequest($request);


//$config['js'] .= '<script>
//                $(document).ready(function(){
//                  $("[data-toggle=tooltip]").tooltip();
//                });
//                </script>';
//
//$config['js'] .= '<link href="'.$url.'/css/select2.min.css" rel="stylesheet" />
//                    <script src="'.$url.'js/select2.min.js"></script>
//                    <link href="'.$url.'css/select2.css" rel="stylesheet">
//                    <link href="'.$url.'css/select2-bootstrap.css" rel="stylesheet">
//                    <script> $(document).ready(function() {
//                        $(".select_searchable").select2();
//                        theme: "bootstrap"
//                    });
//                   </script>';
//
//function color_text($color_condition, $uncolored_text, $hover_text = null): string
//{
//    if ($color_condition) {
//        if ($hover_text  == "newly added") {
//            // orange text
//            return '<span style="color:#FF7F50;text-align:center;">' . $uncolored_text . '</span>';
//        } elseif ($hover_text) {
//            // red text with hover text
//            return '<a href="#" data-toggle="tooltip" title="' . $hover_text . '"><span style="color:#FF0000;text-align:center;">' . $uncolored_text . '</span></a>';
//        }
//        // red text
//        return '<span style="color:#FF0000;text-align:center;">' . $uncolored_text . '</span>';
//    }
//    // text unchanged
//    return $uncolored_text;
//}
//
///* SELECT ROUND in teaching obligors */
//$round_req  = $db->query("SELECT * FROM lehrdeputat__round WHERE active ORDER BY timelimit DESC, id DESC");
//$round_max['value'] = 0;
//$round_max['id']    = 0;
//
//while ($round_tmp  = $round_req->fetch_assoc()) {
//    $round[$round_tmp['id']]  = $round_tmp['name'];
//    if ($round_max['value'] < $round_tmp['timelimit']) {
//        $round_max['value']  = $round_tmp['timelimit'];
//        $round_max['id']     = $round_tmp['id'];
//    }
//}
//
//$request['get']['r'] = isset($request['get']['r']) ? (int)$request['get']['r'] : '';
//if (isset($round[(int)$request['get']['r']])) {
//    $get_round  = (int)$request['db']['r'];
//    $_SESSION['deputat_roundselect'] = $get_round;
//} elseif (isset($request['sess']['deputat_roundselect'])) {
//    $get_round = $request['sess']['deputat_roundselect'];
//} else {
//    $get_round  = $round_max['id'];
//}
//
///* SELECT SEMESTERS in deficit check */
//$round_semester_query = "SELECT r.id, r.name, r.sorted_name, r.timelimit FROM lehrdeputat__round r JOIN lehrdeputat__submitted s ON s.round_id=r.id WHERE r.active ORDER BY r.timelimit DESC";
//$round_semester_req  = $db->query($round_semester_query);
//$round_max['value'] = 0;
//$round_max['id']    = 0;
//$round_semester = [];
//$round_forms = [];
//while ($round_tmp  = $round_semester_req->fetch_assoc()) {
//    $round_semester[$round_tmp['id']]['name']  = $round_tmp['name'];
//    $round_semester[$round_tmp['id']]['sorted_name'] = $round_tmp['sorted_name'];
//    $round_forms[$round_tmp['id']] = $round_tmp['name'];
//}
//
//// deficit semester begin
//$request['get']['begin'] = isset($request['get']['begin']) ? strval($request['get']['begin']) : '';
//if (!empty($request['get']['begin'])) {
//    $get_semester_round_begin  = strval($request['db']['begin']);
//    $_SESSION['deputat_semesters_selected_begin'] = $get_semester_round_begin;
//} elseif (isset($request['sess']['deputat_semesters_selected_begin'])) {
//    $get_semester_round_begin = $request['sess']['deputat_semesters_selected_begin'];
//} else {
//    $get_semester_round_begin  = $round_max['id'];
//}
//
//// deficit semester end
//$request['get']['end'] = isset($request['get']['end']) ? strval($request['get']['end']) : '';
//if (!empty($request['get']['end'])) {
//    $get_semester_round_end  = strval($request['db']['end']);
//    $_SESSION['deputat_semesters_selected_end'] = $get_semester_round_end;
//} elseif (isset($request['sess']['deputat_semesters_selected_end'])) {
//    $get_semester_round_end = $request['sess']['deputat_semesters_selected_end'];
//} else {
//    $get_semester_round_end  = $round_max['id'];
//}
//
//
//$yesno = ['nein', 'ja'];
//
//# Lehrveranstaltungen
//$req_lv_cat	= $db->query("SELECT * FROM lehrdeputat__lv_category WHERE active");
//while ($lv_cat_tmp	= $req_lv_cat->fetch_assoc()) {
//    $lv_category[$lv_cat_tmp['id']]['id']		= $lv_cat_tmp['id'];
//    $lv_category[$lv_cat_tmp['id']]['art']	= $lv_cat_tmp['art'];
//    $lv_category[$lv_cat_tmp['id']]['short']	= $lv_cat_tmp['short'];
//    $lv_category[$lv_cat_tmp['id']]['faktor']	= $lv_cat_tmp['faktor'];
//}
//$req_ab_cat	= $db->query("SELECT * FROM lehrdeputat__sa_category WHERE active");
//while ($ab_cat_tmp = $req_ab_cat->fetch_assoc()) {
//    $ab_cat[$ab_cat_tmp['id']]['id']	= $ab_cat_tmp['id'];
//    $ab_cat[$ab_cat_tmp['id']]['art']	= $ab_cat_tmp['art'];
//    $ab_cat[$ab_cat_tmp['id']]['faktor']	= $ab_cat_tmp['faktor'];
//
//    $ab_cat_options[$ab_cat_tmp['id']] = $ab_cat_tmp['art'].' ('.$ab_cat_tmp['faktor'].' SWS)';
//}
//
//
//if (isset($request['get']['user'])) {
//    isset($request['get']['from_deficit']) ? $filename = 'deputat_mgmt_deficit' : $filename = 'deputat_mgmt_user';
//    if (isset($request['get']['id'])) {
//        $req_usr = $db->query("SELECT l.id, l.lehrstuhl_id, l.user_id, l.amtsbezeichnung_id, l.change_history, u.firstname, u.lastname, ll.name as lehrstuhl, a.bezeichnung, l.lehrverpflichtung, l.round_id, l.submit_comment, l.approved, l.timestamp FROM lehrdeputat__user as l JOIN user as u ON l.user_id=u.id JOIN lehrstuhl ll ON l.lehrstuhl_id=ll.id LEFT JOIN lehrdeputat__amtsbezeichnung a ON l.amtsbezeichnung_id = a.id WHERE l.active AND l.id='".$request['db']['id']."' ORDER BY u.lastname ASC");
//        while ($usr = $req_usr->fetch_assoc()) {
//            $req_lv	= $db->query("SELECT v.title, v.lvnr, v.id, v.type, v.interdisciplinary, v.sto_vorgesehen, v.sws, v.comments, v.block, v.teilnehmer, v.change_history, l.percentage FROM lehrdeputat__veranstaltungen as v JOIN lehrdeputat__lv_user as l ON v.id=l.lv_id WHERE v.active AND l.active AND v.round_id='".$usr['round_id']."' AND l.user_id='".$usr['user_id']."' AND v.lehrstuhl_id='".$usr['lehrstuhl_id']."'");
//            $req_ab	= $db->query("SELECT * FROM lehrdeputat__arbeiten as a WHERE a.active AND a.round_id='".$usr['round_id']."' AND a.user_id='".$usr['user_id']."' AND a.lehrstuhl_id='".$usr['lehrstuhl_id']."'");
//
//            $calc_ab_query = $db->query("SELECT SUM(c.faktor) as anrechenbar FROM lehrdeputat__arbeiten AS a JOIN lehrdeputat__sa_category AS c ON a.sa_category=c.id WHERE a.active AND a.round_id='".$usr['round_id']."' AND a.user_id='".$usr['user_id']."' GROUP BY a.user_id");
//            $calc_ab = $calc_ab_query->fetch_assoc();
//            $calc_ab['anrechenbar'] ??= 0;
//
//            // parse the change_history fields of obligors to get changes of columns
//            if (is_null($usr['change_history'])) {
//                $parsed_users_change_history = '';
//            } else {
//                parse_str((string) $usr['change_history'], $parsed_users_change_history);
//            }
//
//            # max. 2 SWS auf Abschlussarbeiten anrechenbar
//            if ($calc_ab['anrechenbar'] > 2) {
//                $calc_ab['anrechenbar'] = 2;
//            }
//
//            require_once($url_ftp.'templates/top.php');
//
//            echo content(205);
//
//            /* --- lehrstuhl --- */
//            echo '<h2>'.htmlspecialchars_decode((string) $usr['lehrstuhl']).'</h2>';
//            echo '<p>Semester: <strong>'.$round[$usr['round_id']].'</strong></p>';
//            echo '<table><tr><td style="width: 350px;">'.vars('to_the').'<br />'.vars('dean_of').' '.$config['school_name'].'<br />'.vars('theTUM').'</td>';
//
//            // 1. name
//            echo '<td><strong>'.$usr['firstname'].' '.$usr['lastname'].'</strong><br />';
//            if ($usr['approved']) {
//                echo '<strong>'.vars('dep_confirmed').'</strong><br />';
//            }
//
//            // 2. category
//            if (!empty($parsed_users_change_history['amtsbezeichnung_id'])) {
//                echo color_text(
//                    $usr['amtsbezeichnung_id'] != $parsed_users_change_history['amtsbezeichnung_id'],
//                    $usr['bezeichnung'],
//                    ($db->query("SELECT a.bezeichnung FROM lehrdeputat__amtsbezeichnung a WHERE '" . $parsed_users_change_history['amtsbezeichnung_id'] . "'= a.id")->fetch_assoc())['bezeichnung'] ?? $parsed_users_change_history['amtsbezeichnung_id']
//                ) . '<br />';
//            } else {
//                echo $usr['bezeichnung']. '<br />';
//            }
//
//            // 3. teaching load
//            echo vars('lehrverpflichtung').': ';
//            if (!empty($parsed_users_change_history['lehrverpflichtung'])) {
//                echo color_text(
//                    $usr['lehrverpflichtung'] != $parsed_users_change_history['lehrverpflichtung'],
//                    $usr['lehrverpflichtung'],
//                    $parsed_users_change_history['lehrverpflichtung']
//                );
//            } else {
//                echo $usr['lehrverpflichtung'];
//            }
//            echo ' SWS</td></tr></table>';
//
//            /* --- events --- */
//            echo '<h2>'.vars('events').'</h2>';
//
//            echo '<table class="table table-striped table-bordered">';
//            echo '<thead>';
//            echo '<tr><th style="width: 250px;">1. '.vars('veranstaltung').'<br />2. '.vars('lv_number').'<br />3. '.vars('art').' d. '.vars('veranstaltung').'<br />4. '.vars('interdisciplinary').'<br />5. '.vars('prev_event').'<br />6. '.vars('comment').'</th>';
//            echo '<th>SWS</th><th>Block</th><th style="width: 130px;">'.vars('lehrende').'</th><th>'.vars('pariticpant').'</th><th>'.vars('faktor').'</th><th>LUVF</th></tr>';
//            echo '</thead>';
//            $sum_lv = 0;
//            echo '<tbody>';
//            $events_editable_9_fields_array = ["title", "lvnr", "type", "interdisciplinary", "sto_vorgesehen", "comments", "sws", "block", "teilnehmer"];
//            while ($deputat_va = $req_lv->fetch_assoc()) {
//                $lv_depusr = $db->query("SELECT u.firstname, u.lastname, l.percentage FROM lehrdeputat__lv_user as l JOIN user as u ON u.id=l.user_id WHERE l.lv_id='".$deputat_va['id']."' AND l.active");
//                if (is_null($deputat_va['change_history'])) {
//                    $parsed_events_change_history = '';
//                } else {
//                    parse_str((string) $deputat_va['change_history'], $parsed_events_change_history);
//                }
//                echo '<tr><td>';
//                foreach ($events_editable_9_fields_array as $editable_field) {
//                    $text_to_display = '';
//                    if ($editable_field == 'title') {
//                        $text_to_display = '<strong>'.$deputat_va[$editable_field].'</strong><br/>';
//                    } elseif ($editable_field == 'lvnr') {
//                        echo '2. ';
//                        $text_to_display = $deputat_va['lvnr'].'<br/>';
//                    } elseif ($editable_field == 'type') {
//                        echo '3. ';
//                        $text_to_display = $lv_category[$deputat_va['type']]['art'];
//                    } elseif ($editable_field == 'interdisciplinary') {
//                        echo ' | 4. ';
//                        $text_to_display = !is_null($deputat_va['interdisciplinary']) ? $yesno[$deputat_va['interdisciplinary']] : '';
//                    } elseif ($editable_field == 'sto_vorgesehen') {
//                        echo ' | 5. ';
//                        $text_to_display = !is_null($deputat_va['sto_vorgesehen']) ? $yesno[$deputat_va['sto_vorgesehen']] : '';
//                    } elseif ($editable_field == 'comments' && !empty($deputat_va['comments'])) {
//                        echo '<br/>6. ';
//                        $text_to_display = $deputat_va['comments'] . '</td>';
//                    } elseif ($editable_field == 'sws') {
//                        echo '<td style="text-align: center;">';
//                        $text_to_display =  $deputat_va['sws'] . '</td>';
//                    } elseif ($editable_field == 'block') {
//                        echo '<td style="text-align: center;">';
//                        $text_to_display =  !is_null($deputat_va['block']) ? $yesno[$deputat_va['block']] : '' . '</td>';
//                    } elseif ($editable_field == 'teilnehmer') {
//                        echo '<td style="text-align: center;">';
//                        while ($depusr = $lv_depusr->fetch_assoc()) {
//                            $perc = $depusr['percentage'] * 100;
//                            echo $depusr['firstname'].' '.$depusr['lastname'].' ('.$perc.'%)<br />';
//                        }
//                        echo '</td>';
//                        echo '<td style="text-align: center;">';
//                        $text_to_display =  $deputat_va['teilnehmer'] . '</td>';
//                    }
//
//
//                    if (!empty($parsed_events_change_history[$editable_field])) {
//                        if ($editable_field == 'type') {
//                            echo color_text(
//                                $deputat_va[$editable_field] != $parsed_events_change_history[$editable_field],
//                                $text_to_display,
//                                $parsed_events_change_history[$editable_field] === 'newly added'
//                                ? 'newly added'
//                                : $lv_category[is_numeric($parsed_events_change_history[$editable_field])
//                                    ? $parsed_events_change_history[$editable_field]
//                                    : $deputat_va[$editable_field]]['art']
//                            );
//                        } else {
//                            echo color_text(
//                                $deputat_va[$editable_field] != $parsed_events_change_history[$editable_field],
//                                $text_to_display,
//                                $parsed_events_change_history[$editable_field]
//                            );
//                        }
//                    } else {
//                        echo $text_to_display;
//                    }
//                }
//                echo '<td style="text-align: center;">'.$lv_category[$deputat_va['type']]['faktor'].'</td>';
//                $calc_sws = $lv_category[$deputat_va['type']]['faktor'] * $deputat_va['percentage'] * $deputat_va['sws'];
//                echo '<td style="text-align: center;">'.$calc_sws.'</td>';
//                echo '</tr>';
//
//                $sum_lv = $sum_lv + $calc_sws;
//            }
//            echo '<tr style="font-weight: bold;"><td colspan="6">'.vars('sum_caps').'</td><td style="text-align: center;">'.round($sum_lv, 2).'</td></tr>';
//            echo '</tbody>';
//            echo '</table>';
//
//            /* --- theses --- */
//            echo '<h2>'.vars('theses').'</h2>';
//
//            echo '<table class="table table-striped table-bordered" style="width:580px;">';
//            echo '<thead>';
//            echo '<tr><td style="width: 180px;"><b>Student</b></td><td><b>'.vars('art').'</b></td><td><b>'.vars('faktor').'</b></td></tr>';
//            echo '</thead>';
//            $sum_ab = 0;
//            echo '<tbody>';
//            while ($deputat_ab	= $req_ab->fetch_assoc()) {
//                echo '<tr>';
//                echo '<td>'.$deputat_ab['firstname'].' '.$deputat_ab['lastname'].' ('.$deputat_ab['matrikel'].')</td>';
//                echo '<td>'.$ab_cat[$deputat_ab['sa_category']]['art'].'</td>';
//                echo '<td style="text-align: center;">'.$ab_cat[$deputat_ab['sa_category']]['faktor'].'</td>';
//                echo '</tr>';
//
//                $sum_ab = $sum_ab + $ab_cat[$deputat_ab['sa_category']]['faktor'];
//            }
//            echo '<tr style="font-weight: bold;"><td colspan="2">'.vars('sum_caps').'</td><td style="text-align: center;">'.round($calc_ab['anrechenbar'], 2).'</td></tr>';
//            echo '</tbody>';
//            echo '</table>';
//
//            $total = $calc_ab['anrechenbar'] + $sum_lv;
//            $diff = $total - $usr['lehrverpflichtung'];
//            $diff = round($diff, 2);
//            echo '<p><strong>'.vars('target_caps').': '.$usr['lehrverpflichtung'].' | '.vars('is_caps').': '.$total.' | '.vars('diff_caps').': '.$diff.'</strong></p>';
//            echo '<br><br>';
//            echo '<table class="table table-striped table-bordered">';
//            echo '<thead><tr><th>'.vars('deviation_justification').'</th></tr></thead>';
//            echo '<tbody><tr><td>';
//            if (!empty($parsed_users_change_history['submit_comment'])) {
//                echo color_text(
//                    $usr['submit_comment'] != $parsed_users_change_history['submit_comment'],
//                    nl2br((string) $usr['submit_comment']),
//                    nl2br($parsed_users_change_history['submit_comment'])
//                );
//            } else {
//                echo $usr['submit_comment'] ? nl2br((string) $usr['submit_comment']) : '';
//            }
//            echo '</td></tr></tbody>';
//            echo '</table>';
//        }
//
//        require_once($url_ftp.'templates/bottom.php');
//    }
//
//    if (!isset($request['get']['id'])) {
//        $deputat_query = "SELECT l.id, l.change_history, u.firstname, u.lastname, ll.shortname, l.lehrverpflichtung, l.submit_lv, l.submit_ab, l.approved, l.timestamp, u.id AS uid, ll.id AS lid
//                            FROM lehrdeputat__submitted s
//                            JOIN lehrdeputat__user l ON l.lehrstuhl_id=s.lehrstuhl_id AND l.active AND s.round_id='".$get_round."' AND l.round_id=s.round_id
//                            JOIN user u ON l.user_id=u.id
//                            JOIN lehrstuhl ll ON s.lehrstuhl_id=ll.id
//                            ORDER BY u.lastname ASC";
//
//        $deputat_req = $db->query($deputat_query);
//        $deputate = [];
//
//        $events_editable_9_fields_array = ["title", "lvnr", "type", "interdisciplinary", "sto_vorgesehen", "comments", "sws", "block", "teilnehmer"];
//
//        while ($deputat_tmp = $deputat_req->fetch_assoc()) {
//            $erbracht = $deputat_tmp['submit_lv'] + $deputat_tmp['submit_ab'];
//            $deputate[$deputat_tmp['id']]['erbracht'] = round($erbracht, 2);
//            $diff = $deputate[$deputat_tmp['id']]['erbracht'] - $deputat_tmp['lehrverpflichtung'];
//            $deputate[$deputat_tmp['id']]['diff'] = round($diff, 2);
//            $deputate[$deputat_tmp['id']]['lehrverpflichtung'] = $deputat_tmp['lehrverpflichtung'];
//            $deputate[$deputat_tmp['id']]['change_history'] = $deputat_tmp['change_history'];
//            $deputate[$deputat_tmp['id']]['name'] = $deputat_tmp['lastname'].', '.$deputat_tmp['firstname'];
//            $deputate[$deputat_tmp['id']]['approved'] = $deputat_tmp['approved'];
//            $deputate[$deputat_tmp['id']]['chair'] = $deputat_tmp['shortname'];
//            $deputate[$deputat_tmp['id']]['timestamp'] = $deputat_tmp['timestamp'];
//            $deputate[$deputat_tmp['id']]['id'] = $deputat_tmp['id'];
//            $deputate[$deputat_tmp['id']]['uid'] = $deputat_tmp['uid'];
//            $deputate[$deputat_tmp['id']]['lid'] = $deputat_tmp['lid'];
//        }
//        $sortables = ['name', 'chair', 'lehrverpflichtung', 'approved', 'erbracht', 'diff'];
//        if (isset($request['get']['sort']) and in_array($request['get']['sort'], $sortables)) {
//            foreach ($deputate as $mydep) {
//                $mysortable[] = $mydep[$request['get']['sort']];
//            }
//            if (!empty($mysortable)) {
//                array_multisort($mysortable, SORT_ASC, $deputate);
//            }
//        }
//
//
//        require_once($url_ftp.'templates/top.php');
//        echo content(205);
//        /* SWITCH ANTRAGSRUNDE */
//        $round_select = new Form();
//        $round_select->switch_round($round, $get_round);
//        echo '<p><a href="'.$url_lang.$file_url.'Deficit/" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('deficit_check').'</a></p>';
//
//        echo '<br>';
//
//        echo '<table class="table table-striped table-bordered table-hover">';
//        echo '<thead>';
//        echo '<tr>';
//        echo '<th><a href="?sort=name">Name';
//        if ((isset($request['get']['sort']) and $request['get']['sort'] == 'name') or !isset($request['get']['sort'])) {
//            echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
//        } echo '</a></th>';
//        echo '<th><a href="?sort=chair">'.vars('chair');
//        if (isset($request['get']['sort']) and $request['get']['sort'] == 'chair') {
//            echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
//        } echo '</a></th>';
//        echo '<th><a href="?sort=lehrverpflichtung">'.vars('commitment');
//        if (isset($request['get']['sort']) and $request['get']['sort'] == 'lehrverpflichtung') {
//            echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
//        } echo '</a></th>';
//        echo '<th><a href="?sort=erbracht">'.vars('provided');
//        if (isset($request['get']['sort']) and $request['get']['sort'] == 'erbracht') {
//            echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
//        } echo '</a></th>';
//        echo '<th><a href="?sort=diff">'.vars('difference');
//        if (isset($request['get']['sort']) and $request['get']['sort'] == 'diff') {
//            echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
//        } echo '</a></th>';
//        echo '<th><a href="?sort=approved">'.vars('personally_confirmed');
//        if (isset($request['get']['sort']) and $request['get']['sort'] == 'approved') {
//            echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
//        } echo '</a></th>';
//        echo '</tr>';
//        echo '</thead>';
//        echo '<tbody>';
//
//        // teaching obligor's list
//        foreach ($deputate as $deputat) {
//            $course_unchanged = true;
//
//            $req_lv	= $db->query("SELECT v.title, v.lvnr, v.id, v.type, v.interdisciplinary, v.sto_vorgesehen, v.sws, v.comments, v.block, v.teilnehmer, v.change_history, l.percentage FROM lehrdeputat__veranstaltungen as v JOIN lehrdeputat__lv_user as l ON v.id=l.lv_id WHERE v.active AND l.active AND v.round_id='".$get_round."' AND l.user_id='".$deputat['uid']."' AND v.lehrstuhl_id='".$deputat['lid']."'");
//
//            // Check if every course unchanged
//            while ($lv = $req_lv->fetch_assoc()) {
//                if (!(is_null($lv['change_history']) || $lv['change_history'] === '' || str_starts_with((string) $lv['change_history'], 'Copy from'))) {
//
//                    parse_str((string) $lv['change_history'], $parsed_event_change_history);
//
//                    foreach ($events_editable_9_fields_array as $field) {
//                        if (isset($parsed_event_change_history[$field]) && $parsed_event_change_history[$field] !== $lv[$field] && $parsed_event_change_history[$field] != "newly added") {
//                            $course_unchanged = false;
//                        }
//                    }
//                }
//            }
//
//            echo '<tr>';
//            echo '<td><a href="'.$url_lang.$file_url.'Verpflichtete/'.$deputat['id'].'">';
//            // entry text is in orange when it is entirely new; in red if anything being modified; in black if nothing changed
//            if (is_null($deputat['change_history']) && $course_unchanged) {
//                echo color_text($deputat['change_history'], $deputat['name'], null);
//            } else {
//                echo color_text(
//                    !empty($deputat['change_history']) || !$course_unchanged,
//                    $deputat['name'],
//                    substr_count((string) $deputat['change_history'], 'newly added') == 3 ? 'newly added' : null
//                );
//            }
//            echo '</a></td>';
//            echo '<td>'.htmlspecialchars_decode((string) $deputat['chair']).'</td>';
//            echo '<td>'.$deputat['lehrverpflichtung'].' SWS</td>';
//            echo '<td>'.$deputat['erbracht'].' SWS</td>';
//            echo '<td>'.$deputat['diff'].' SWS</td>';
//            echo '<td>';
//            if ($deputat['approved'] == 1) {
//                echo date('d.m.Y', $deputat['timestamp']);
//            } else {
//                echo 'Nein';
//            }
//            echo '</td>';
//            echo '</tr>';
//        }
//
//        echo '</tbody>';
//        echo '</table>';
//
//        require_once($url_ftp.'templates/bottom.php');
//    }
//}
//
//if (isset($request['get']['deficit'])) {
//    $filename = 'deputat_mgmt_deficit';
//
//    // send emails if click on Send Deficit Email button
//    if (isset($request['get']['send'])) {
//        // check the nearest closed semester
//        $nearest_3_closed_semester_query = "SELECT r.id
//            FROM lehrdeputat__round r
//            WHERE r.timelimit < ".time()." AND r.active
//            ORDER BY r.id DESC
//            LIMIT 3";
//        $nearest_3_closed_round_req = $db->query($nearest_3_closed_semester_query);
//        $nearest_3_closed_round = [];
//        while ($row = $nearest_3_closed_round_req->fetch_assoc()) {
//            $nearest_3_closed_round[] = $row['id'];
//        }
//        $nearest_3_closed_round_sql = implode(',', $nearest_3_closed_round);
//
//        // sum up the differences of previous three closed semesters
//        $email_differences_by_3_semesters_query = "SELECT l.id, l.user_id, u.firstname, u.lastname, u.username, ll.shortname, ll.leitung_id, l.lehrverpflichtung, l.submit_lv, l.submit_ab, s.round_id, l.approved, l.timestamp
//            FROM lehrdeputat__submitted s
//            JOIN lehrdeputat__user l ON l.lehrstuhl_id=s.lehrstuhl_id AND l.active AND s.round_id IN ($nearest_3_closed_round_sql) AND l.round_id=s.round_id
//            JOIN user u ON l.user_id=u.id
//            JOIN lehrstuhl ll ON s.lehrstuhl_id=ll.id";
//
//
//        $email_differences_by_3_semesters_req = $db->query($email_differences_by_3_semesters_query);
//        $deficit_emails = [];
//        while ($email_differences_by_3_semesters_tmp = $email_differences_by_3_semesters_req->fetch_assoc()) {
//            $email_erbracht = $email_differences_by_3_semesters_tmp['submit_lv'] + $email_differences_by_3_semesters_tmp['submit_ab'];
//            $deficit_emails[$email_differences_by_3_semesters_tmp['user_id']]['erbracht'][] = ['round_id' => $email_differences_by_3_semesters_tmp['round_id'], 'erbracht' => round($email_erbracht, 2)];
//            $email_diff = round($email_erbracht, 2) - $email_differences_by_3_semesters_tmp['lehrverpflichtung'];
//            $deficit_emails[$email_differences_by_3_semesters_tmp['user_id']]['diff'][] = ['round_id' => $email_differences_by_3_semesters_tmp['round_id'], 'diff' => round($email_diff, 2)];
//            $deficit_emails[$email_differences_by_3_semesters_tmp['user_id']]['name'] = $email_differences_by_3_semesters_tmp['lastname'].', '.$email_differences_by_3_semesters_tmp['firstname'];
//            $deficit_emails[$email_differences_by_3_semesters_tmp['user_id']]['username'] = $email_differences_by_3_semesters_tmp['username'];
//        }
//        $dean_username = '';
//        $dean_email_req = $db->query("SELECT email FROM config__contact WHERE position = 'Dean'")->fetch_assoc();
//        $lehrdeputat_email_req = $db->query("SELECT email FROM config__contact WHERE position = 'Lehrdeputate'")->fetch_assoc();
//        if ($dean_email_req) {
//            $dean_username = $dean_email_req['email'];
//        } elseif ($lehrdeputat_email_req) {
//            $dean_username = $lehrdeputat_email_req['email'];
//        } else {
//            $dean_username = null;//$config['deputat_infomail'];
//        }
//        // send to each teaching obligor
//        $is_all_sent = true;
//
//        $msg_to_dean = 'Dear Dean of ' . $config['school_name'] . ',<br/>' . content(209) . '<br/>';
//        foreach ($deficit_emails as $deficit_email) {
//            // send an email only if overall diff of 3 semester is negative
//            $deficit_3_semester_sum = array_sum(array_column($deficit_email['diff'], 'diff'));
//            if ($deficit_3_semester_sum >= 0) {
//                continue;
//            }
//
//            $msg_recipient = $deficit_email['username'] . '@tum.de';
//            $msg_title = strip_tags(content(206));
//
//            $msg_to_teaching_obligor = 'Dear ' . $deficit_email['name'] . ',<br/>' . content(207) . '<br/>';
//
//            $msg = '<h2>' . $deficit_email['name']. '\'s deficit results: </h2><p/>';
//
//            foreach ($deficit_email['diff'] as $roundAndDiff) {
//                $msg .= $round_forms[$roundAndDiff['round_id']] . ': ' . $roundAndDiff['diff'] . ' SWS<br/>';
//            }
//            $msg .= '<br/> The sum of '. $deficit_email['name'] . '\'s deficit from ' . $round[$nearest_3_closed_round[count($nearest_3_closed_round) - 1]] . ' to ' . $round[$nearest_3_closed_round[0]] . ' is ' . $deficit_3_semester_sum . ' SWS<p/>';
//            $msg_to_teaching_obligor .= $msg;
//            $mailSuccess = MyMailer::simpleSendMail($msg_to_teaching_obligor, $msg_title, $msg_recipient);
//
//            if (!$mailSuccess) {
//                $is_all_sent = false;
//                unset($request['get']['send']);
//            }
//
//            $msg_to_dean .= $msg;
//        }
//
//        // send an overview of deficit to dean
//        if ($dean_username) {
//            $msg_recipient = $dean_username;
//            $msg_title = strip_tags(content(208));
//            $mailSuccess = MyMailer::simpleSendMail($msg_to_dean, $msg_title, $msg_recipient);
//            if (!$mailSuccess) {
//                $is_all_sent = false;
//                unset($request['get']['send']);
//            }
//        } else {
//            $is_all_sent = false;
//        }
//
//
//        if ($is_all_sent) {
//            $_SESSION['success'] = vars('deficit_emails_sent');
//        } else {
//            if ($dean_username) {
//                $_SESSION['success'] = vars('deficit_emails_failed');
//            } else {
//                $_SESSION['error'] = vars('deficit_emails_failed') . "; " . vars('contact_mail_not_exist') . "'Dean', 'Lehrdeputat'";
//            }
//        }
//        redirect($url_lang . $file_url . 'Deficit/');
//    } else {
//        require_once($url_ftp . 'templates/top.php');
//        echo '<h1>'.vars('deficit_check').'</h1>';
//        echo content(210);
//
//        function modify_semesters_array($arr, $pivot): array
//        {
//            $sub_arr = [];
//            if (!empty($pivot)) {
//                foreach ($arr as $key => $value) {
//                    // to modify semester end array after begin selection
//                    if ($key >= $pivot) {
//                        $sub_arr[$key] = $value;
//                    }
//                }
//                return $sub_arr;
//            }
//            return $arr;
//        }
//
//        krsort($round_forms);
//        $round_forms_begin = $round_forms_end = $round_forms;
//        $deficit_search_form = new Form();
//        $deficit_search_form->initialize('', 'search', 'get');
//        $deficit_search_form->select('begin', $round_forms_begin, $get_semester_round_begin, null, null, null, null, 'onchange="window.location.href=\'?begin=\' + this.options[this.selectedIndex].value"');
//        $deficit_search_form->select('end', modify_semesters_array($round_forms_end, (int)$request['get']['begin']), $get_semester_round_end, null, null, null, null, 'onchange="window.location.href=\'?end=\' + this.options[this.selectedIndex].value"');
//        $deficit_search_form->transact(vars('search'));
//
//        echo '<br>';
//
//        echo '<table class="table table-striped table-bordered table-hover">';
//        echo '<thead>';
//        echo '<tr>';
//        echo '<th><a href="?sort=name">Name';
//        if ((isset($request['get']['sort']) and $request['get']['sort'] == 'name')) {
//            echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
//        }
//        echo '</a></th>';
//        echo '<th><a href="?sort=chair">' . vars('chair');
//        if (isset($request['get']['sort']) and $request['get']['sort'] == 'chair') {
//            echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
//        }
//        echo '</a></th>';
//        echo '<th><a href="?sort=lehrverpflichtung">' . vars('commitment');
//        if (isset($request['get']['sort']) and $request['get']['sort'] == 'lehrverpflichtung') {
//            echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
//        }
//        echo '</a></th>';
//        echo '<th><a href="?sort=erbracht">' . vars('provided');
//        if (isset($request['get']['sort']) and $request['get']['sort'] == 'erbracht') {
//            echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
//        }
//        echo '</a></th>';
//        echo '<th><a href="?sort=diff">' . vars('difference');
//        if ((isset($request['get']['sort']) and $request['get']['sort'] == 'diff') or !isset($request['get']['sort'])) {
//            echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
//        }
//        echo '</a></th>';
//        echo '</tr>';
//        echo '</thead>';
//
//
//        if (isset($request['get']['begin']) && isset($request['get']['end'])) {
//            if (!empty($get_semester_round_begin) && !empty($get_semester_round_end)) {
//                echo '<h4>Showing data from ' . $round_forms[$get_semester_round_begin] . ' to ' . $round_forms[$get_semester_round_end] . '</h4><br/>';
//            }
//            $deputat_query = "SELECT l.id, l.user_id, u.firstname, u.lastname, ll.shortname, SUM(l.lehrverpflichtung) as lehrverpflichtung, SUM(l.submit_lv) as submit_lv, SUM(l.submit_ab) as submit_ab, l.approved, l.timestamp
//                FROM lehrdeputat__submitted s
//                JOIN lehrdeputat__user l ON l.lehrstuhl_id=s.lehrstuhl_id AND l.active AND s.round_id <= " . $get_semester_round_end . " AND s.round_id >= " . $get_semester_round_begin . " AND l.round_id=s.round_id
//                JOIN user u ON l.user_id=u.id
//                JOIN lehrdeputat__round r ON s.round_id = r.id AND r.active
//                JOIN lehrstuhl ll ON s.lehrstuhl_id=ll.id
//                GROUP BY l.id, l.user_id,
//    u.firstname,
//    u.lastname,
//    ll.shortname,
//    l.approved
//ORDER BY
//    u.lastname ASC";
//
//            $deputat_req = $db->query($deputat_query);
//            $deputate = [];
//            while ($deputat_tmp = $deputat_req->fetch_assoc()) {
//                $erbracht = $deputat_tmp['submit_lv'] + $deputat_tmp['submit_ab'];
//                $deputate[$deputat_tmp['id']]['erbracht'] = round($erbracht, 2);
//                $diff = $deputate[$deputat_tmp['id']]['erbracht'] - $deputat_tmp['lehrverpflichtung'];
//                $deputate[$deputat_tmp['id']]['diff'] = round($diff, 2);
//                $deputate[$deputat_tmp['id']]['lehrverpflichtung'] = $deputat_tmp['lehrverpflichtung'];
//                $deputate[$deputat_tmp['id']]['name'] = $deputat_tmp['lastname'] . ', ' . $deputat_tmp['firstname'];
//                $deputate[$deputat_tmp['id']]['approved'] = $deputat_tmp['approved'];
//                $deputate[$deputat_tmp['id']]['chair'] = $deputat_tmp['shortname'];
//                $deputate[$deputat_tmp['id']]['timestamp'] = $deputat_tmp['timestamp'];
//                $deputate[$deputat_tmp['id']]['id'] = $deputat_tmp['id'];
//            }
//            $sortables = ['name', 'chair', 'lehrverpflichtung', 'erbracht', 'diff'];
//            foreach ($deputate as $mydep) {
//                if (isset($request['get']['sort']) and in_array($request['get']['sort'], $sortables)) {
//                    $mysortable[] = $mydep[$request['get']['sort']];
//                } else {
//                    $mysortable[] = $mydep['diff'];
//                }
//            }
//            if (!empty($mysortable)) {
//                array_multisort($mysortable, SORT_ASC, $deputate);
//                // Send Deficit Email button
//                echo '<div><button type="button" class="btn btn-primary" onclick="window.location.href=\'?send=1\'">' . 'Send Deficit Emails' . '</button></div><br/>';
//            }
//
//            // display the teaching obligor's info list after selecting semesters
//            echo '<tbody>';
//            foreach ($deputate as $deputat) {
//                echo '<tr>';
//                echo '<td><a href="' . $url_lang . $file_url . 'Deficit/' . $deputat['id'] . '">';
//                echo $deputat['name'] . '</a></td>';
//                echo '<td>' . htmlspecialchars_decode((string) $deputat['chair']) . '</td>';
//                echo '<td>' . $deputat['lehrverpflichtung'] . ' SWS</td>';
//                echo '<td>' . $deputat['erbracht'] . ' SWS</td>';
//                if ($deputat['diff'] < 0) {
//                    echo '<td><span style="color:#FF0000;">' . $deputat['diff'] . ' SWS</span></td>';
//                } else {
//                    echo '<td><span style="color:#008000;">' . $deputat['diff'] . ' SWS</span></td>';
//                }
//                echo '</tr>';
//            }
//
//            echo '</tbody>';
//        }
//        echo '</table>';
//        require_once($url_ftp . 'templates/bottom.php');
//    }
//}
//
//// check if the teaching obligors of the course assign themselves more SWS which ends up having more than 100% SWS assigned
//if (isset($request['get']['cross_check_courses'])) {
//    $filename = 'deputat_mgmt_cross';
//    require_once($url_ftp . 'templates/top.php');
//    echo '<h1>'. vars('lehrdeputat_teaching_load_cross_check') .'</h1>';
//
//    /* SWITCH ANTRAGSRUNDE */
//    $round_select = new Form();
//    $round_select->switch_round($round, $get_round);
//    echo '<br>';
//    echo '<ul class="nav nav-tabs" role="tablist">';
//    echo '<li class="nav-item"><a class="nav-link active" href="'.$url_lang.'Lehrdeputate/Verwaltung/Cross-Check-Courses?r='.$get_round.'">'.vars('events').'</a></li>';
//    echo '<li class="nav-item"><a class="nav-link" href="'.$url_lang.'Lehrdeputate/Verwaltung/Cross-Check-Theses?r='.$get_round.'">'.vars('sup_work').'</a></li>';
//    echo '</ul>';
//
//
//    echo '<p></p>';
//
//    // Prepare value options for filters: chair and people
//    $chair_options[0] = vars('chair');
//    $people_options[0] = 'Person';
//    $lvnr_options[0] = vars('lv_number');
//    $options_req = $db->query("SELECT l.id, u.firstname, u.lastname, s.id as sid, s.shortname
//                      FROM lehrdeputat__lv_user as l
//                      JOIN user as u ON l.user_id=u.id
//                      JOIN lehrstuhl as s ON u.org=s.lrz
//                      WHERE l.active");
//    $lv_option_req = $db->query("SELECT DISTINCT lvnr FROM lehrdeputat__veranstaltungen WHERE active AND lvnr is not NULL AND round_id='".$get_round."' ");
//
//    while ($options_tmp = $options_req->fetch_assoc()) {
//        $chair_options[$options_tmp['sid']] = $options_tmp['shortname'];
//        $people_options[$options_tmp['id']] = $options_tmp['lastname'] . ', ' . $options_tmp['firstname'];
//    }
//    while ($tmp = $lv_option_req->fetch_assoc()) {
//        $lvnr_options[$tmp['lvnr']] = $tmp['lvnr'];
//    }
//
//    $people_options = array_unique($people_options);
//
//    // Map multiple selections to view status
//    $view_sess_array = [
//        "view_c",
//        // chair
//        "view_p",
//        "view_lvnr",
//    ];
//    foreach ($view_sess_array as $item) {
//        $request['sess'][$item] ??= 0;
//    }
//
//    // Store view status in session
//    $filter_col_array = ["c" => $chair_options, "p" => $people_options, "lvnr" => $lvnr_options];
//    foreach ($filter_col_array as $filter_key => $filter_val) {
//        if (isset($request['get'][$filter_key]) and array_key_exists($request['get'][$filter_key], $filter_val)) {
//            $_SESSION['view_'.$filter_key] = $request['sess']['view_'.$filter_key] = $request['db'][$filter_key];
//        }
//    }
//
//    // Add query if filter is selected
//    $selected_chair = (isset($request['sess']['view_c']) and $request['sess']['view_c'] != 0) ? 'AND s.id='.$request['sess']['view_c'] : '';
//    $selected_person = (isset($request['sess']['view_p']) and $request['sess']['view_p'] != 0) ? 'AND l.id='.$request['sess']['view_p'] : '';
//    $selected_lvnr = (isset($request['sess']['view_lvnr']) and $request['sess']['view_lvnr'] != 0) ? 'AND lvnr='.$request['sess']['view_lvnr'] : '';
//
//
//    // filter panel
//    echo '<div class="card mb-3">';
//    echo '<div class="card-header"><b>Filter</b></div>';
//    echo '<div class="card-body">';
//    echo '<form class="row g-3" method="get">';
//
//    function printSelect($options, $id, $urlparam, $size, $allowAll = null, $add_classes = ''): void
//    {
//        global $request;
//
//        echo '<div class="col-sm-'.$size.'">';
//        echo '<select id="'.$id.'" name="'.$id.'" class="form-select'.$add_classes.'" onchange="window.location.href=\'?'.$urlparam.'=\' + this.options[this.selectedIndex].value">';
//        if ($allowAll) {
//            echo '<option value="0">'.$allowAll.'</option>';
//        }
//        foreach ($options as $key => $title) {
//            if (!$allowAll or $key != 0) {
//                echo '<option value="'.$key.'"';
//                if ($key == $request['sess']['view_'.$urlparam]) {
//                    echo ' selected';
//                }
//                echo '>'.$title.'</option>';
//            }
//        }
//        echo '</select>';
//        echo '</div>';
//    }
//
//    /* Calling filter functions */
//    printSelect($chair_options, 'chair', 'c', 4, null, ' select_searchable');
//    printSelect($people_options, 'person', 'p', 4, null, ' select_searchable');
//    printSelect($lvnr_options, 'lvnr', 'lvnr', 4, null, ' select_searchable');
//
//    echo '</div>';
//    echo '</form>';
//    echo '</div>';
//
//
//    $req_va	= $db->query("SELECT v.title, v.type, v.sws, v.id, v.lvnr FROM lehrdeputat__veranstaltungen as v WHERE v.active AND v.round_id='".$get_round."'
//    GROUP BY v.lvnr, v.title, v.type, v.sws, v.id
//    ORDER BY  v.type ASC, v.title ASC");
//
//    $check_submit_query = $db->query("SELECT * FROM lehrdeputat__submitted WHERE round_id='".$get_round."'");
//    $check_submit = $check_submit_query->num_rows;
//
//    // get a list of id of lvnr that occurring more than once
//    $req_va_check = $db->query("SELECT id, title, type, sws, lvnr FROM lehrdeputat__veranstaltungen
//                             WHERE lvnr IN (
//                                SELECT lvnr FROM lehrdeputat__veranstaltungen
//                                WHERE active AND round_id='".$get_round."'
//                                GROUP BY lvnr HAVING COUNT(*) > 1
//                                )
//                            AND lvnr !=0
//                            $selected_lvnr
//                            ORDER BY type ASC, title ASC");
//    $va_check_arr = [];
//    while ($req_va_check_tmp = $req_va_check->fetch_assoc()) {
//        $va_check_arr[$req_va_check_tmp['lvnr']]['id'][] = $req_va_check_tmp['id'];
//        $va_check_arr[$req_va_check_tmp['lvnr']]['title'] = $req_va_check_tmp['title'];
//        $va_check_arr[$req_va_check_tmp['lvnr']]['type'] = $req_va_check_tmp['type'];
//        $va_check_arr[$req_va_check_tmp['lvnr']]['sws'] = $req_va_check_tmp['sws'];
//        $va_check_arr[$req_va_check_tmp['lvnr']]['lvnr'] = $req_va_check_tmp['lvnr'];
//    }
//
//    // only show courses if round is submitted
//    if ($check_submit == 0) {
//        echo '<div class="alert alert-warning" role="alert">'.vars('no_data').'</div>';
//    } else {
//        foreach ($va_check_arr as $va_key => $va_value) {
//            echo '<div class="card mb-3">';
//            echo '<div class="card-header"><h3 class="card-title mb-0">' . $va_value['title'] . '</h3></div>';
//
//            echo '<div class="card-body">';
//            echo '<p><span> lvnr: ' . $va_value['lvnr'] . '</span></p>';
//            echo '<p><span>' . vars('art') . ': ' . $lv_category[$va_value['type']]['art'] . '</span>';
//            echo '<span> | ' . $va_value['sws'] . ' SWS</span>';
//            $lufv_sws = $va_value['sws'] * $lv_category[$va_value['type']]['faktor'];
//            echo '<span> | LUFV: <span style="font-style:italic; color: #006400;" title="' . $va_value['sws'] . ' SWS * Faktor ' . $lv_category[$va_value['type']]['faktor'] . '">' . round($lufv_sws, 2) . ' SWS</span></span>';
//            echo '</p>';
//
//            foreach ($va_value['id'] as $va_id) {
//                echo '<div id="deputat_users_' . $va_id . '">';
//                $sum_percentage = 0;
//                $lv_usr_req = $db->query("SELECT l.id, u.firstname, u.lastname, l.percentage, s.shortname
//                                      FROM lehrdeputat__lv_user as l
//                                      JOIN user as u ON l.user_id=u.id
//                                      JOIN lehrstuhl as s ON u.org=s.lrz
//                                      WHERE l.lv_id='" . $va_id . "'
//                                      AND l.active $selected_person $selected_chair");
//                while ($lv_usr = $lv_usr_req->fetch_assoc()) {
//                    $percentage = $lv_usr['percentage'] * 100;
//                    $sum_percentage += $lv_usr['percentage'];
//                    $calc_sws = $lv_usr['percentage'] * $va_value['sws'] * $lv_category[$va_value['type']]['faktor'];
//                    echo '<p>' . $percentage . ' %: ' . $lv_usr['lastname'] . ', ' . $lv_usr['firstname'] . ' | ' . vars('organization') . ': ' . htmlspecialchars_decode((string) $lv_usr['shortname']);
//                    echo ': <span style="font-style:italic; color:  #FF0000;" title="' . $va_value['sws'] . ' SWS * ' . $percentage . ' % * Faktor ' . $lv_category[$va_value['type']]['faktor'] . '">' . round($calc_sws, 2) . ' SWS</span>';
//                    echo '</p>';
//                }
//                echo '</div>';
//            }
//            echo '</div>';
//            echo '</div>';
//        }
//    }
//    require_once($url_ftp . 'templates/bottom.php');
//}
//
//if (isset($request['get']['cross_check_theses'])) {
//    $filename = 'deputat_mgmt_cross';
//    require_once($url_ftp . 'templates/top.php');
//    echo '<h1>'. vars('lehrdeputat_teaching_load_cross_check') .'</h1>';
//
//    $chair_options[0] = vars('all_chairs');
//    $sa_category_options[0] = vars('category');
//    $people_options[0] = vars('all_betreuers');
//
//    /* SWITCH ANTRAGSRUNDE */
//    $round_select = new Form();
//    $round_select->switch_round($round, $get_round);
//    echo '<br>';
//    echo '<ul class="nav nav-tabs" role="tablist">';
//    echo '<li class="nav-item"><a class="nav-link" href="'.$url_lang.'Lehrdeputate/Verwaltung/Cross-Check-Courses?r='.$get_round.'">'.vars('events').'</a></li>';
//    echo '<li class="nav-item"><a class="nav-link active" href="'.$url_lang.'Lehrdeputate/Verwaltung/Cross-Check-Theses?r='.$get_round.'">'.vars('sup_work').'</a></li>';
//    echo '</ul>';
//
//    echo '<p></p>';
//
//    $req_va	= $db->query("SELECT v.title, v.type, v.sws, v.id, v.lvnr FROM lehrdeputat__veranstaltungen as v WHERE v.active AND v.round_id='".$get_round."' GROUP BY v.title, v.type, v.sws, v.id, v.lvnr ORDER BY v.type ASC, v.title ASC");
//    $check_submit_query = $db->query("SELECT * FROM lehrdeputat__submitted WHERE round_id='".$get_round."'");
//    $check_submit = $check_submit_query->num_rows;
//
//    $lehrstuhl_options_req = $db->query("SELECT l.id, l.name, l.shortname FROM lehrstuhl as l JOIN lehrdeputat__arbeiten as a WHERE l.id=a.lehrstuhl_id AND round_id='".$get_round."' ");
//    while ($lehrstuhl_options_tmp =   $lehrstuhl_options_req->fetch_assoc()) {
//        $lehrstuhl[$lehrstuhl_options_tmp['id']] = htmlspecialchars_decode((string) $lehrstuhl_options_tmp['shortname']);
//        $chair_options[$lehrstuhl_options_tmp['id']] = htmlspecialchars_decode((string) $lehrstuhl_options_tmp['name']);
//    }
//    $sa_category_options_req = $db->query("SELECT s.id, s.art FROM lehrdeputat__sa_category as s JOIN lehrdeputat__arbeiten as a WHERE s.id=a.sa_category AND round_id='".$get_round."' ");
//    while ($sa_category_options_tmp = $sa_category_options_req->fetch_assoc()) {
//        $sa_category_options[$sa_category_options_tmp['id']] = $sa_category_options_tmp['art'];
//    }
//    $supervisor_options_req = $db->query("SELECT u.id, u.firstname, u.lastname FROM user as u JOIN lehrdeputat__arbeiten as a WHERE u.id=a.user_id AND round_id='".$get_round."' ");
//    while ($supervisor_options_temp = $supervisor_options_req->fetch_assoc()) {
//        $people_options[$supervisor_options_temp['id']] = $supervisor_options_temp['firstname'].','.$supervisor_options_temp['lastname'];
//    }
//
//    // Map multiple selections to view status
//    $view_sess_array = [
//        "view_c",
//        // chair
//        "view_p",
//        // people
//        "view_cat",
//    ];
//
//    foreach ($view_sess_array as $item) {
//        $request['sess'][$item] ??= 0;
//    }
//
//    $filter_col_array = ['c' => $chair_options, 'p' => $people_options, 'cat' => $sa_category_options];
//
//    foreach ($filter_col_array as $filter_key => $filter_val) {
//        if (isset($request['get'][$filter_key]) and array_key_exists($request['get'][$filter_key], $filter_val)) {
//            $_SESSION['view_' . $filter_key] = $request['sess']['view_' . $filter_key] = $request['db'][$filter_key];
//        }
//    }
//
//    $selected_chair = (isset($request['sess']['view_c']) and $request['sess']['view_c'] != 0) ? ' AND lehrstuhl_id='.$request['sess']['view_c'] : '';
//    $selected_person = (isset($request['sess']['view_p']) and $request['sess']['view_p'] != 0) ? ' AND user_id='.$request['sess']['view_p'] : '';
//    $selected_category = (isset($request['sess']['view_cat']) and $request['sess']['view_cat'] != 0) ? ' AND sa_category='.$request['sess']['view_cat'] : '';
//
//    // Filter panel
//    echo '<div class="card mb-3">';
//    echo '<div class="card-header"><b>Filter</b></div>';
//    echo '<div class="card-body">';
//    echo '<form class="row g-3" method="get">';
//
//    // Dropdown menu for chair, supvervisor, category
//
//    function printSelect($options, $id, $urlparam, $size, $allowAll = null, $add_classes = ''): void
//    {
//        global $request;
//
//        echo '<div class="col-sm-'.$size.'">';
//        echo '<select id="'.$id.'" name="'.$id.'" class="form-select'.$add_classes.'" onchange="window.location.href=\'?'.$urlparam.'=\' + this.options[this.selectedIndex].value">';
//        if ($allowAll) {
//            echo '<option value="0">'.$allowAll.'</option>';
//        }
//        foreach ($options as $key => $title) {
//            if (!$allowAll or $key != 0) {
//                echo '<option value="'.$key.'"';
//                if ($key == $request['sess']['view_'.$urlparam]) {
//                    echo ' selected';
//                }
//                echo '>'.$title.'</option>';
//            }
//        }
//        echo '</select>';
//        echo '</div>';
//    }
//
//    /* Calling filter functions */
//    printSelect($chair_options, 'chair', 'c', 4, null, ' select_searchable');
//    printSelect($people_options, 'person', 'p', 4, null, ' select_searchable');
//    printSelect($sa_category_options, 'sa_category', 'cat', 4, null, ' select_searchable');
//
//    echo '</div>';
//    echo '</form>';
//    echo '</div>';
//
//    $matrikel_query = $db->query("SELECT DISTINCT matrikel FROM lehrdeputat__arbeiten
//                                WHERE active AND round_id=" . $get_round  . $selected_chair . $selected_category .$selected_person);
//
//    $check_filtered_result = $matrikel_query->num_rows;
//
//
//    // $req_thesis_same_student = $db->query("SELECT * FROM lehrdeputat__arbeiten
//    //                          WHERE matrikel IN (
//    //                             SELECT matrikel FROM lehrdeputat__arbeiten
//    //                             WHERE active AND round_id='".$get_round."'
//    //                             GROUP BY matrikel HAVING COUNT(*) > 1
//    //                             )
//    //                         ORDER BY firstname, lastname ASC");
//
//    if ($check_filtered_result == 0) {
//        echo '<div class="alert alert-warning" role="alert">'.vars('no_data').'</div>';
//    } else {
//        $matching_matrikels = [];
//
//        while ($matrikel_row = $matrikel_query->fetch_assoc()) {
//            $matching_matrikels[] = $matrikel_row['matrikel'];
//        }
//
//        $req_thesis_same_student = $db->query("
//            SELECT * FROM lehrdeputat__arbeiten
//            WHERE round_id='".$get_round."'
//            AND matrikel IN (
//                SELECT matrikel FROM lehrdeputat__arbeiten
//                WHERE active AND round_id='".$get_round."'
//                GROUP BY matrikel HAVING COUNT(*) > 1
//            )
//            AND matrikel IN (" . implode(",", $matching_matrikels) . ")
//            ORDER BY firstname, lastname ASC
//        ");
//
//        $check_multiple_thesis = $req_thesis_same_student->num_rows;
//
//        if ($check_multiple_thesis == 0) {
//            echo '<div class="alert alert-warning" role="alert">'.vars('no_data').'</div>';
//        }
//
//
//        $groupedThesis = [];
//
//        while ($row = $req_thesis_same_student->fetch_assoc()) {
//            $key = vars('matrikel') . ": " . $row['matrikel'];
//
//
//            if (!array_key_exists($key, $groupedThesis)) {
//                $groupedThesis[$key] = [];
//            }
//
//            $groupedThesis[$key][] = ['lehrstuhl_id' => $row['lehrstuhl_id'], 'sa_category' => $row['sa_category'], 'user_id' => $row['user_id']];
//        }
//
//        foreach ($groupedThesis as $student => $rows) {
//            echo '<div class="card mb-3">';
//            echo '<div class="card-header"><h3 class="card-title">' . $student . '</h3></div>';
//            echo '<div class="card-body">';
//
//            echo '<table class="table table-striped">';
//            echo '<thead>';
//            echo '<tr>';
//            echo '<th>' . vars('lehrstuhl').'</th>';
//            echo '<th>' . vars('art').'</th>';
//            echo '<th>' . vars('betreuer').'</th>';
//            echo '</tr>';
//            echo '</thead>';
//            echo '<tbody>';
//
//            foreach ($rows as $row) {
//                $req_sa_category = $db->query("SELECT art FROM lehrdeputat__sa_category WHERE id = '".$row['sa_category']."'")->fetch_assoc();
//                $req_supvervisior = $db->query("SELECT firstname, lastname FROM user WHERE id = '".$row['user_id']."'")->fetch_assoc();
//                $req_chair = $db->query("SELECT name FROM lehrstuhl WHERE id = '" .$row['lehrstuhl_id']."'")->fetch_assoc();
//
//                $saCategory = $req_sa_category ? $req_sa_category['art'] : "";
//                $chair = $req_chair ? $req_chair["name"] : "";
//                $supvervisior = $req_supvervisior ? $req_supvervisior['firstname'] . ' ' . $req_supvervisior['lastname'] : "";
//
//                echo '<tr>';
//                echo '<td>' . htmlspecialchars_decode((string) $chair) . '</td>';
//                echo '<td>' . $saCategory . '</td>';
//                echo '<td>' . $supvervisior . '</td>';
//                echo '</tr>';
//            }
//
//            echo '</tbody>';
//            echo '</table>';
//
//            echo '</div>';
//            echo '</div>';
//        }
//    }
//
//    require_once($url_ftp . 'templates/bottom.php');
//}
//
//if (isset($request['get']['lehrstuhl'])) {
//    $filename	=	'deputat_mgmt_lehrstuhl';
//    if (isset($request['db']['sid'])) {
//        $deplst_query = "SELECT s.lehrstuhl_id, s.round_id, l.name as lst, r.name as round FROM lehrdeputat__submitted s JOIN lehrstuhl l ON s.lehrstuhl_id=l.id JOIN lehrdeputat__round r ON s.round_id=r.id WHERE s.id='".$request['db']['sid']."'";
//        $deplst_req = $db->query($deplst_query);
//        if ($deplst_req->num_rows == 1) {
//            $deplst = $deplst_req->fetch_assoc();
//
//            if (isset($request['post']['reset'])) {
//                if (isset($request['post']['do_reset'])) {
//                    // reset general chair-approval
//                    $db->query("DELETE FROM lehrdeputat__submitted WHERE id='".$request['db']['sid']."'");
//                    // reset all dep-users approvals
//                    $db->query("UPDATE `lehrdeputat__user` SET approved=0, submitted=0 WHERE lehrstuhl_id='".$deplst['lehrstuhl_id']."' AND round_id='".$deplst['round_id']."'");
//
//                    $_SESSION['success'] = vars('lehrdeputat_reset_submit').$deplst['round'].' | '.$deplst['lst'];
//                    redirect($url_lang.$file_url.'Lehrstuhl/');
//                } else {
//                    unset($request['post']['reset']);
//                    $request['sess']['error'] = vars('lehrdeputat_error_checkbox');
//                }
//            }
//            if (!isset($request['post']['reset'])) {
//                $deputat_query = "SELECT l.id, u.firstname, u.lastname, l.lehrverpflichtung, l.submit_lv, l.submit_ab, l.approved, l.timestamp
//												FROM lehrdeputat__user l
//												JOIN user u ON l.user_id=u.id
//												WHERE l.active AND l.lehrstuhl_id='".$deplst['lehrstuhl_id']."' AND l.round_id='".$deplst['round_id']."'
//												ORDER BY u.lastname ASC";
//                $deputat_req = $db->query($deputat_query);
//                $deputate = [];
//                while ($deputat_tmp = $deputat_req->fetch_assoc()) {
//                    $erbracht = $deputat_tmp['submit_lv'] + $deputat_tmp['submit_ab'];
//                    $deputate[$deputat_tmp['id']]['erbracht'] = round($erbracht, 2);
//                    $diff = $deputate[$deputat_tmp['id']]['erbracht'] - $deputat_tmp['lehrverpflichtung'];
//                    $deputate[$deputat_tmp['id']]['diff'] = round($diff, 2);
//                    $deputate[$deputat_tmp['id']]['lehrverpflichtung'] = $deputat_tmp['lehrverpflichtung'];
//                    $deputate[$deputat_tmp['id']]['name'] = $deputat_tmp['lastname'].', '.$deputat_tmp['firstname'];
//                    $deputate[$deputat_tmp['id']]['approved'] = $deputat_tmp['approved'];
//                    $deputate[$deputat_tmp['id']]['timestamp'] = $deputat_tmp['timestamp'];
//                    $deputate[$deputat_tmp['id']]['id'] = $deputat_tmp['id'];
//                }
//                $sortables = ['name', 'lehrverpflichtung', 'approved', 'erbracht', 'diff'];
//                if (isset($request['get']['sort']) and in_array($request['get']['sort'], $sortables)) {
//                    foreach ($deputate as $mydep) {
//                        $mysortable[] = $mydep[$request['get']['sort']];
//                    }
//                    array_multisort($mysortable, SORT_ASC, $deputate);
//                }
//
//                require_once($url_ftp.'templates/top.php');
//                echo content(204);
//
//                echo '<br>';
//
//                echo '<h2>'.$deplst['round'].'</h2>';
//                echo '<h3>'.$deplst['lst'].'</h3>';
//
//                echo '<table class="table table-striped table-bordered table-hover">';
//                echo '<thead>';
//                echo '<tr>';
//                echo '<th><a href="?sort=name">Name';
//                if ((isset($request['get']['sort']) and $request['get']['sort'] == 'name') or !isset($request['get']['sort'])) {
//                    echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
//                } echo '</a></th>';
//                echo '<th><a href="?sort=lehrverpflichtung">'.vars('commitment');
//                if (isset($request['get']['sort']) and $request['get']['sort'] == 'lehrverpflichtung') {
//                    echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
//                } echo '</a></th>';
//                echo '<th><a href="?sort=erbracht">'.vars('provided');
//                if (isset($request['get']['sort']) and $request['get']['sort'] == 'erbracht') {
//                    echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
//                } echo '</a></th>';
//                echo '<th><a href="?sort=diff">'.vars('difference');
//                if (isset($request['get']['sort']) and $request['get']['sort'] == 'diff') {
//                    echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
//                } echo '</a></th>';
//                echo '<th><a href="?sort=approved">'.vars('personally_confirmed');
//                if (isset($request['get']['sort']) and $request['get']['sort'] == 'approved') {
//                    echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
//                } echo '</a></th>';
//                echo '</tr>';
//                echo '</thead>';
//                echo '<tbody>';
//
//                foreach ($deputate as $deputat) {
//                    echo '<tr>';
//                    echo '<td>';
//                    echo '<a href="'.$url_lang.$file_url.'Verpflichtete/'.$deputat['id'].'" target="_blank">'.$deputat['name'].'</a>';
//                    echo '</td>';
//                    echo '<td>'.$deputat['lehrverpflichtung'].' SWS</td>';
//                    echo '<td>'.$deputat['erbracht'].' SWS</td>';
//                    echo '<td>'.$deputat['diff'].' SWS</td>';
//                    echo '<td>';
//                    if ($deputat['approved'] == 1) {
//                        echo date('d.m.Y', $deputat['timestamp']);
//                    } else {
//                        echo 'Nein';
//                    }
//                    echo '</td>';
//                    echo '</tr>';
//                }
//
//                echo '</tbody>';
//                echo '</table>';
//
//
//                echo '<h2>'.vars('reset_transmission').'</h2>';
//                echo '<p>'.vars('submission_review').'</p>';
//                $reset_form = new Form();
//                $reset_form->initialize($url_lang.$file_url.'Lehrstuhl/'.$request['db']['sid'], 'reset');
//                $reset_form->checkbox('do_reset', [1 => 'Ja, Übermittlung soll zurückgesetzt werden!']);
//                $reset_form->transact(vars('reset_submission'), $url_lang.$file_url.'Lehrstuhl');
//
//                require_once($url_ftp.'templates/bottom.php');
//            }
//        } else {
//            unset($request['db']['sid']);
//        }
//    }
//
//
//    if (!isset($request['db']['sid'])) {
//        $lst_count_query = $db->query("SELECT id FROM lehrstuhl WHERE active AND deputat_req");
//        $lst_count = $lst_count_query->num_rows;
//        $lst_req	= $db->query("SELECT l.id, l.active, l.deputat_req, l.lrz, l.shortname, l.name, s.timestamp, COUNT(u.id) AS sum, SUM(u.approved) AS sum_approved, s.id as sid FROM lehrstuhl l
//		LEFT JOIN lehrdeputat__submitted s ON l.id = s.lehrstuhl_id AND s.round_id = '".$get_round."'
//		LEFT JOIN lehrdeputat__user AS u ON l.id = u.lehrstuhl_id AND u.round_id='".$get_round."' AND u.active GROUP BY     l.id, l.active, l.deputat_req, l.lrz, l.shortname, l.name, s.timestamp, s.id
//        ORDER BY l.lrz");
//        while ($lst_db = $lst_req->fetch_assoc()) {
//            if ($lst_db['active'] == 1 and $lst_db['deputat_req'] == 1) {
//                $lst[$lst_db['id']]['lrz'] = $lst_db['lrz'];
//                $lst[$lst_db['id']]['name'] = empty($lst_db['shortname']) ? $lst_db['name'] : $lst_db['shortname'];
//                $lst[$lst_db['id']]['submitted'] = $lst_db['timestamp'] > 0 ? 'Ja' : 'Nein';
//                $lst[$lst_db['id']]['sum'] = $lst_db['sum'];
//                $lst[$lst_db['id']]['sum_approved'] = $lst_db['sum_approved'];
//                $lst[$lst_db['id']]['submit_id'] = $lst_db['sid'];
//            }
//        }
//
//        $sortables = ['name', 'submitted', 'sum', 'sum_approved'];
//        if (isset($request['get']['sort']) and in_array($request['get']['sort'], $sortables)) {
//            foreach ($lst as $mylst) {
//                $mysortable[] = $mylst[$request['get']['sort']];
//            }
//            array_multisort($mysortable, SORT_ASC, $lst);
//        }
//
//        require_once($url_ftp.'templates/top.php');
//        echo content(204);
//
//        /* SWITCH ANTRAGSRUNDE */
//        $round_select = new Form();
//        $round_select->switch_round($round, $get_round);
//        echo '<table class="table table-striped table-bordered table-hover">';
//        echo '<thead>';
//        echo '<tr>';
//        echo '<th><a href="?sort=name">'.vars('chair');
//        if (isset($request['get']['sort']) and $request['get']['sort'] == 'name') {
//            echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
//        } echo '</a></th>';
//        echo '<th><a href="?sort=submitted">'.vars('transmitted');
//        if (isset($request['get']['sort']) and $request['get']['sort'] == 'submitted') {
//            echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
//        } echo '</a></th>';
//        echo '<th><a href="?sort=sum">'.vars('committed');
//        if (isset($request['get']['sort']) and $request['get']['sort'] == 'sum') {
//            echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
//        } echo '</a></th>';
//        echo '<th><a href="?sort=sum_approved">'.vars('tl_confirmed');
//        if (isset($request['get']['sort']) and $request['get']['sort'] == 'sum_approved') {
//            echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
//        } echo '</a></th>';
//        echo '</tr>';
//        echo '</thead>';
//        echo '<tbody>';
//        foreach ($lst as $mylst) {
//            echo '<tr>';
//            if ($mylst['submitted'] == 'Ja') {
//                echo '<td><a href="'.$url_lang.$file_url.'Lehrstuhl/'.$mylst['submit_id'].'">'.$mylst['name'].'</a></td>';
//            } else {
//                echo '<td>'.htmlspecialchars_decode((string) $mylst['name']).'</td>';
//            }
//            echo '<td>'.$mylst['submitted'].'</td>';
//            echo '<td>'.$mylst['sum'].'</td>';
//            echo '<td>'.$mylst['sum_approved'].'</td>';
//            echo '</tr>';
//        }
//        echo '</tbody>';
//        echo '</table>';
//        require_once($url_ftp.'templates/bottom.php');
//    }
//}
//
//
//if (isset($request['get']['manual_entry'])) {
//    $filename	=	'deputat_mgmt';
//    $mylsdep = $db->query("SELECT id, name FROM lehrstuhl WHERE deputat_req AND active");
//    while ($allls_tmp = $mylsdep->fetch_assoc()) {
//        $allls[$allls_tmp['id']] = $allls_tmp['name'];
//    }
//    $myrounds_req = $db->query("SELECT id, name FROM lehrdeputat__round WHERE active ORDER BY timelimit DESC");
//    while ($rnd_tmp = $myrounds_req->fetch_assoc()) {
//        $myrounds[$rnd_tmp['id']] = $rnd_tmp['name'];
//    }
//
//    if (isset($request['post']['submit2'])) {
//        if (!empty($request['db']['lehrverpflichteter']) and !empty($request['db']['chair']) and !empty($request['db']['type']) and !empty($request['db']['firstname']) and !empty($request['db']['lastname']) and !empty($request['db']['matrikel'])) {
//            $insertquery = "INSERT INTO lehrdeputat__arbeiten (user_id,lehrstuhl_id,round_id,sa_category,firstname,lastname,matrikel,edit,timestamp)
//                        VALUES ('".$request['db']['lehrverpflichteter']."','".$request['db']['chair']."','".$request['db']['round']."','".$request['db']['type']."','".$request['db']['firstname']."','".$request['db']['lastname']."','".$request['db']['matrikel']."','".$userdata['id']."','".$time."')";
//            $db->query($insertquery);
//            $_SESSION['success'] = ''.vars('thesis_entered').'<br />'.$myrounds[$request['db']['round']].': '.$allls[$request['db']['chair']].'<br />'.$request['db']['lastname'].','.$request['db']['firstname'].'('.$ab_cat[$request['db']['type']]['art'].')';
//            redirect($url_lang.$file_url);
//        } else {
//            $request['post']['submit1'] = 'true';
//            $request['sess']['error'] = vars('fill_fields');
//        }
//    }
//    if (isset($request['post']['submit1'])) {
//        $check_user_req	= $db->query("SELECT u.id, u.firstname, u.lastname FROM lehrdeputat__user as l JOIN user as u ON l.user_id=u.id WHERE l.active AND l.round_id='".$request['db']['round']."' AND l.lehrstuhl_id='".$request['db']['chair']."'");
//        if ($check_user_req->num_rows < 1) {
//            $_SESSION['error'] = vars("lehrdeputat_no_staff");
//            redirect($url_lang.$file_url.'Manuelle-Erfassung');
//        }
//        while ($lv_user_tmp = $check_user_req->fetch_assoc()) {
//            $lv_user[$lv_user_tmp['id']] = $lv_user_tmp['firstname'].' '.$lv_user_tmp['lastname'];
//        }
//
//        require_once($url_ftp.'templates/top.php');
//        echo '<h1>'.vars('manual_registration').'</h1>';
//        echo '<p>'.vars('several_thesis_lock').'</p>';
//        $erf = new Form();
//        $erf->initialize($url_lang.$file_url.'Manuelle-Erfassung', 'submit2');
//        $erf->input_hidden('chair', $request['post']['chair']);
//        $erf->input_hidden('round', $request['post']['round']);
//        echo '<h3>Student</h3>';
//        $erf->input('matrikel');
//        $erf->input('lastname');
//        $erf->input('firstname');
//        echo '<h3>'.vars('betreuer').'</h3>';
//        $erf->select('lehrverpflichteter', $lv_user);
//        $erf->select('type', $ab_cat_options);
//        $erf->transact(vars('submit'), $url_lang.$file_url);
//        require_once($url_ftp.'templates/bottom.php');
//    }
//    if (!isset($request['post']['submit1']) and !isset($request['post']['submit2'])) {
//        require_once($url_ftp.'templates/top.php');
//        echo '<h1>'.vars('manual_registration').'</h1>';
//        echo '<p>'.vars('several_thesis_lock').'</p>';
//        $erf = new Form();
//        $erf->initialize($url_lang.$file_url.'Manuelle-Erfassung', 'submit1');
//        $erf->select('chair', $allls);
//        $erf->select('round', $myrounds);
//        $erf->transact(vars('Next'), $url_lang.$file_url);
//        require_once($url_ftp.'templates/bottom.php');
//    }
//}
//
//if (!isset($request['get']['lehrstuhl']) and !isset($request['get']['user']) and !isset($request['get']['manual_entry']) and !isset($request['get']['deficit']) and !isset($request['get']['cross_check_courses']) and !isset($request['get']['cross_check_theses'])) {
//    require_once($url_ftp.'templates/top.php');
//    echo content(61);
//
//    echo '<div class="row">';
//    echo '<div class="col-sm-6 mb-3">';
//    echo '<div class="card">
//              <div class="card-header">
//                <h3 class="card-title">'.vars('chair').'</h3>
//              </div>
//              <div class="card-body">
//            <p>'.vars('chair_listing').'</p>
//            <p><a href="'.$url_lang.$file_url.'Lehrstuhl" role="button" class="btn btn-primary">'.vars('chair_overview').'</a></p>
//            </div>
//            </div>';
//    echo '</div><div class="col-sm-6">';
//    echo '<div class="card">
//              <div class="card-header">
//                <h3 class="card-title">'.vars('committed').'</h3>
//              </div>
//              <div class="card-body">
//            <p>'.vars('emp_listing').'</p>
//            <p><a href="'.$url_lang.$file_url.'Verpflichtete" role="button" class="btn btn-primary">'.vars('employee_overview').'</a></p>
//            </div>
//            </div>';
//    echo '</div></div>';
//    echo '<div class="row"><div class="col-sm-6">';
//    echo '<div class="card">
//              <div class="card-header">
//                <h3 class="card-title">Export</h3>
//              </div>
//              <div class="card-body">
//            <p>'.vars('deputation_export').'</p>
//            <p><a href="'.$url_lang.$file_url.'Export" role="button" class="btn btn-primary">'.vars('to_export').'</a></p>
//            </div>
//            </div>';
//    echo '</div><div class="col-sm-6 mb-3">';
//    echo '<div class="card">
//              <div class="card-header">
//                <h3 class="card-title">' .vars('app_rounds').'</h3>
//              </div>
//              <div class="card-body">
//            <p>'.vars('sembysem_reg').'</p>
//            <p><a href="'.$url_lang.'Lehrdeputate/Antragsrunden" role="button" class="btn btn-primary">'.vars('to_application_round_overview').'</a></p>
//            </div>
//            </div>';
//    echo '</div></div>';
//    echo '<div class="row"><div class="col-sm-6 mb-3">';
//    echo '<div class="card">
//              <div class="card-header">
//                <h3 class="card-title">'.vars('manual_registration').'</h3>
//              </div>
//              <div class="card-body">
//            <p>'.vars('several_thesis_lock').'</p>
//            <p><a href="'.$url_lang.$file_url.'Manuelle-Erfassung" role="button" class="btn btn-primary">'.vars('for_registration').'</a></p>
//            </div>
//            </div>';
//    echo '</div><div class="col-sm-6 mb-3">';
//    echo '<div class="card">
//              <div class="card-header">
//                <h3 class="card-title">'.vars('deficit_check').'</h3>
//              </div>
//              <div class="card-body">
//            <p>'.vars('deficit_check_content').'</p>
//            <p><a href="'.$url_lang.$file_url.'Deficit" role="button" class="btn btn-primary">'.vars('deficit_check').'</a></p>
//            </div>
//            </div>';
//    echo '</div></div>';
//    echo '<div class="row"><div class="col-sm-6 mb-3">';
//    echo '<div class="card">
//              <div class="card-header">
//                <h3 class="card-title">'.vars('lehrdeputat_teaching_load_cross_check').'</h3>
//              </div>
//              <div class="card-body">
//            <p>'.vars('lehrdeputat_teaching_load_cross_check_content').'</p>
//            <p><a href="'.$url_lang.$file_url.'Cross-Check-Courses" role="button" class="btn btn-primary">'.vars('lehrdeputat_teaching_load_cross_check').'</a></p>
//            </div>
//            </div>';
//    echo '</div><div class="col-sm-6 mb-3">';
//    echo '</div></div>';
//    require_once($url_ftp.'templates/bottom.php');
//}
