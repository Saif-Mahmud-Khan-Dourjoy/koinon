<?php

//
//global $time, $db, $url, $userdata, $url_lang, $url_ftp, $request;
//const koinon_cms = true;
//
//$access	= 2;
//$rights = 0;
//require_once('includes/global.php');
//
//$filename	=	'lehrdeputat_uebermittlung';
//$dir		=	'lst_deputat';
//$subdir		=	'ld_pruefung';
//$file_url	=	'Lehrdeputate/Freigabe/Uebermittlung/';
//$config['box_right'] = content(65);
//
//
//use App\model\lehrdeputat\LehrdeputatUebermittlungModel;
//use App\view\lehrdeputat\LehrdeputatUebermittlungView;
//use App\controller\lehrdeputat\LehrdeputatUebermittlungController;
//
//require_once('lehrdeputat/model/LehrdeputatUebermittlungModel.php');
//require_once('lehrdeputat/view/LehrdeputatUebermittlungView.php');
//require_once('lehrdeputat/controller/LehrdeputatUebermittlungController.php');
//
//$model = new LehrdeputatUebermittlungModel($db);
//$view = new LehrdeputatUebermittlungView($model);
//$controller = new LehrdeputatUebermittlungController($model, $view);
//
//$controller->handleRequest($request);






/* PREPARE DATA */

//# PROP-Rounds
//$prop_query = "SELECT * FROM lehrdeputat__round WHERE (timestarting IS NULL OR timestarting <= $time) AND timelimit > $time AND active ORDER BY timelimit";
//$prop_round_result	= $db->query($prop_query);
//while ($prop_round_tmp = $prop_round_result->fetch_assoc()) {
//    $prop_round[$prop_round_tmp['id']]['id']	= $prop_round_tmp['id'];
//    $prop_round[$prop_round_tmp['id']]['name']	= $prop_round_tmp['name'];
//    $prop_round[$prop_round_tmp['id']]['sorted_name']	= $prop_round_tmp['sorted_name'];
//    $prop_round[$prop_round_tmp['id']]['timelimit']	= $prop_round_tmp['timelimit'];
//}
//
///* SELECT ROUND */
//$round_query = "SELECT * FROM lehrdeputat__round WHERE active ORDER BY timelimit DESC, id DESC LIMIT 6";
//$round_req  = $db->query($round_query);
//$round_max['value'] = 0;
//$round_max['id']    = 0;
//
//while ($round_tmp  = $round_req->fetch_assoc()) {
//    $round[$round_tmp['id']]  = $round_tmp['name'];
//    $deputat_varound[$round_tmp['id']]['sorted_name'] = $round_tmp['sorted_name'];
//    if ($round_max['value'] < $round_tmp['timelimit']) {
//        $round_max['value']  = $round_tmp['timelimit'];
//        $round_max['id']     = $round_tmp['id'];
//    }
//}
//
//$request['get']['r']	= isset($request['get']['r']) ? (int)$request['get']['r'] : '';
//if (isset($round[(int)$request['get']['r']])) {
//    $get_round  = (int)$request['db']['r'];
//    $_SESSION['deputat_roundselect'] = $get_round;
//} elseif (isset($request['sess']['deputat_roundselect'])) {
//    $get_round = $request['sess']['deputat_roundselect'];
//} else {
//    $get_round  = $round_max['id'];
//}
//
//# Lehrveranstaltungen
//$lv_category = [];
//$lv_query = "SELECT * FROM lehrdeputat__lv_category WHERE active";
//$req_lv_cat	= $db->query($lv_query);
//while ($lv_cat_tmp	= $req_lv_cat->fetch_assoc()) {
//    $lv_category[$lv_cat_tmp['id']]['id']		= $lv_cat_tmp['id'];
//    $lv_category[$lv_cat_tmp['id']]['art']	= $lv_cat_tmp['art'];
//    $lv_category[$lv_cat_tmp['id']]['short']	= $lv_cat_tmp['short'];
//    $lv_category[$lv_cat_tmp['id']]['faktor']	= $lv_cat_tmp['faktor'];
//}
//
//$ab_cat = [];
//$lv_cat_query = "SELECT * FROM lehrdeputat__sa_category WHERE active";
//$req_ab_cat	= $db->query($lv_cat_query);
//while ($ab_cat_tmp = $req_ab_cat->fetch_assoc()) {
//    $ab_cat[$ab_cat_tmp['id']]['id']	= $ab_cat_tmp['id'];
//    $ab_cat[$ab_cat_tmp['id']]['art']	= $ab_cat_tmp['art'];
//    $ab_cat[$ab_cat_tmp['id']]['faktor']	= $ab_cat_tmp['faktor'];
//}
//
//$yesno = ['nein', 'ja'];


//if (isset($request['get']['submit'])) {
//    $user_query = "SELECT l.id, l.user_id, u.firstname, u.lastname, u.username, a.bezeichnung, l.lehrverpflichtung, l.round_id, l.submit_comment, l.timestamp FROM lehrdeputat__user as l JOIN user as u ON l.user_id=u.id LEFT JOIN lehrdeputat__amtsbezeichnung a ON l.amtsbezeichnung_id = a.id WHERE l.active AND l.lehrstuhl_id='".$userdata['org']."' AND l.round_id='".$request['db']['round_id']."' ORDER BY u.lastname";
//    $req_usr = $db->query($user_query);
//
//    if (isset($request['post']['submitted']) and $request['post']['submitted'] == 'true') {
//        if (isset($request['post']['agb']) and $request['post']['agb'] == 'accept') {
//            $errorqueue = '';
//            while ($usr = $req_usr->fetch_assoc()) {
//                $lvquery = "SELECT v.title, v.id, v.type, v.interdisciplinary, v.sto_vorgesehen, v.sws, v.block, v.teilnehmer, l.percentage FROM lehrdeputat__veranstaltungen as v JOIN lehrdeputat__lv_user as l ON v.id=l.lv_id WHERE v.active AND l.active AND v.lehrstuhl_id='".$userdata['org']."' AND v.round_id='".$usr['round_id']."' AND l.user_id='".$usr['user_id']."'";
//                $req_lv	= $db->query($lvquery);
//                $sum_lv = 0;
//                while ($deputat_va	= $req_lv->fetch_assoc()) {
//                    $calc_sws = $lv_category[$deputat_va['type']]['faktor'] * $deputat_va['percentage'] * $deputat_va['sws'];
//                    $sum_lv = $sum_lv + $calc_sws;
//                }
//                $abquery = "SELECT SUM(c.faktor) as anrechenbar FROM lehrdeputat__arbeiten AS a JOIN lehrdeputat__sa_category AS c ON a.sa_category=c.id WHERE a.active AND a.round_id='".$usr['round_id']."' AND a.user_id='".$usr['user_id']."' AND a.lehrstuhl_id='".$userdata['org']."' GROUP BY a.user_id";
//                $calc_ab = $db->query($abquery)->fetch_assoc();
//                $calc_ab_anrechenbar = $calc_ab['anrechenbar'] ?? 0;
//                # max. 2 SWS auf Abschlussarbeiten anrechenbar
//                $calc_ab_tot = $calc_ab['anrechenbar'] ?? 0;
//                if ($calc_ab_anrechenbar > 2) {
//                    $calc_ab_anrechenbar = 2;
//                }
//                $updatequery = "UPDATE lehrdeputat__user SET submitted=1, submit_comment='".$request['db']['submit_comment_'.$usr['user_id']]."', submitted_by='".$userdata['id']."', submit_lv='".$sum_lv."', submit_ab='".$calc_ab_anrechenbar."', total_ab='".$calc_ab_tot."' WHERE user_id='".$usr['user_id']."' AND round_id='".$request['db']['round_id']."' AND lehrstuhl_id='".$userdata['org']."'";
//                $db->query($updatequery);
//
//                # send infomail to depuser
//                $msg_recipient = $usr['username'].'@mytum.de';
//                $msg_title = 'Ihre Lehrdeputatsmeldung für das '.$round[$usr['round_id']];
//                $msg = require __DIR__ . '/content/lehrdeputatsmeldung_depuser.php';
//                $mailSuccess = MyMailer::simpleSendMail($msg, $msg_title, $msg_recipient);
//            }
//            # double check for multiple "send" clicks
//            $check_send = $db->query("SELECT id FROM lehrdeputat__submitted WHERE lehrstuhl_id='".$userdata['org']."' AND round_id='".$request['db']['round_id']."'")->num_rows;
//            if ($check_send == 0) {
//                $db->query("INSERT INTO lehrdeputat__submitted SET lehrstuhl_id='".$userdata['org']."', round_id='".$request['db']['round_id']."', submitted_by='".$userdata['id']."', timestamp='".$time."'");
//            }
//
//            $_SESSION['success'] = ''.vars('TeachingLoadTransferred').'<br />'.vars('vDank').'<br />'.vars('colleaguesInformed');
//            redirect($url_lang.$file_url.$request['db']['round_id'].'/');
//        } else {
//            unset($request['post']['submitted']);
//            $request['sess']['error'] = vars('er_confirmTransfer');
//        }
//    }
//    if (!isset($request['post']['submitted'])) {
//        $check_qry = "SELECT u.firstname, u.lastname, s.timestamp FROM lehrdeputat__submitted s JOIN user u ON s.submitted_by=u.id WHERE s.round_id='".$request['db']['round_id']."' AND s.lehrstuhl_id='".$userdata['org']."'";
//        $check_req = $db->query($check_qry);
//        $check_submit = $check_req->num_rows;
//
//        if ($req_usr->num_rows != 0) {
//            require_once($url_ftp.'templates/top.php');
//            echo '<div class="d-print-none">';
//            echo '<h1>'.vars('trTeachLoad').' '.$round[$request['db']['round_id']].'</h1>';
//            echo '<p>'.vars('teachingLoadDataView').'</p>';
//            echo '<div class="panel panel-default"><div class="panel-body bg-info"><strong>'.vars('info').'</strong><br />'.vars('pageOptimized').'<br />'.vars('enterJustification').'</div></div>';
//            echo '</div>';
//
//            if ($check_submit == 0) {
//                echo '<form method="post"><input type="hidden" name="submitted" value="true" />';
//            }
//
//            while ($usr = $req_usr->fetch_assoc()) {
//                $lvquery = "SELECT v.title, v.id, v.type, v.interdisciplinary, v.sto_vorgesehen, v.sws, v.block, v.teilnehmer, l.percentage, v.comments FROM lehrdeputat__veranstaltungen as v JOIN lehrdeputat__lv_user as l ON v.id=l.lv_id WHERE v.active AND l.active AND v.lehrstuhl_id='".$userdata['org']."' AND v.round_id='".$usr['round_id']."' AND l.user_id='".$usr['user_id']."'";
//                $req_lv	= $db->query($lvquery);
//                $abquery = "SELECT * FROM lehrdeputat__arbeiten as a WHERE a.active AND a.lehrstuhl_id='".$userdata['org']."' AND a.round_id='".$usr['round_id']."' AND a.user_id='".$usr['user_id']."'";
//                $req_ab	= $db->query($abquery);
//
//                $calcab_query = "SELECT SUM(c.faktor) as anrechenbar FROM lehrdeputat__arbeiten AS a JOIN lehrdeputat__sa_category AS c ON a.sa_category=c.id WHERE a.active AND a.round_id='".$usr['round_id']."' AND a.user_id='".$usr['user_id']."' AND a.lehrstuhl_id='".$userdata['org']."' GROUP BY a.user_id";
//                $calc_ab = $db->query($calcab_query)->fetch_assoc();
//                $calc_ab_anrechenbar = $calc_ab['anrechenbar'] ?? 0;
//                # max. 2 SWS auf Abschlussarbeiten anrechenbar
//                if ($calc_ab_anrechenbar > 2) {
//                    $calc_ab_anrechenbar = 2;
//                }
//
//                echo '<div class="row"><hr /></div>';
//                echo '<table><tr><td style="width: 350px;">An den<br />Dekan der '.$config['school_name'].'<br />der '.vars('tum').'</td>';
//                echo '<td><strong>'.$usr['firstname'].' '.$usr['lastname'].'</strong><br />'.$usr['bezeichnung'].'<br />'.vars('lehrverpflichtung').''.$usr['lehrverpflichtung'].' SWS</td></tr></table>';
//
//                echo '<h3>Meldung der Lehrdeputate für das '.$round[$request['db']['round_id']].'</h3>';
//                echo '<h3>Veranstaltungen</h3>';
//
//                echo '<table class="table table-bordered"><tr><thead><th>1. '.vars('veranstaltung').'<br />2. '.vars('art').' d. '.vars('veranstaltung').'<br />3. '.vars('interdiszipliaer').'<br />4. nach StPl vorg. Veranstaltung<br />5. '.vars('comment').'</th>';
//                echo '<th>SWS</th><th>Block</th><th>'.vars('lehrende').'</th><th>'.vars('teilnehmer').'</th><th>'.vars('faktor').'</th><th>LUVF</th></tr></thead>';
//                echo '<tbody>';
//                $sum_lv = 0;
//
//                while ($deputat_va	= $req_lv->fetch_assoc()) {
//                    $lvuserquery = "SELECT u.firstname, u.lastname, l.percentage FROM lehrdeputat__lv_user as l JOIN user as u ON u.id=l.user_id WHERE l.lv_id='".$deputat_va['id']."' AND l.active";
//                    $lv_depusr = $db->query($lvuserquery);
//                    echo '<tr>';
//                    echo '<td><strong>'.$deputat_va['title'].'</strong><br />'.$lv_category[$deputat_va['type']]['art'].'<br />3.: '.$yesno[$deputat_va['interdisciplinary']].', 4.: '.$yesno[$deputat_va['sto_vorgesehen']];
//                    if (!empty($deputat_va['comments'])) {
//                        echo '<br />5. '.$deputat_va['comments'];
//                    }
//                    echo '</td>';
//                    echo '<td class="text-center">'.$deputat_va['sws'].'</td>';
//                    echo '<td class="text-center">'.$yesno[$deputat_va['block']].'</td>';
//                    echo '<td class="text-center">';
//                    while ($depusr = $lv_depusr->fetch_assoc()) {
//                        $perc = $depusr['percentage'] * 100;
//                        echo $depusr['firstname'].' '.$depusr['lastname'].' ('.$perc.'%)<br />';
//                    }
//                    echo '</td>';
//                    echo '<td class="text-center">'.$deputat_va['teilnehmer'].'</td>';
//                    echo '<td class="text-center">'.$lv_category[$deputat_va['type']]['faktor'].'</td>';
//                    $calc_sws = $lv_category[$deputat_va['type']]['faktor'] * $deputat_va['percentage'] * $deputat_va['sws'];
//                    echo '<td class="text-center">'.number_format($calc_sws, 2).'</td>';
//                    echo '</tr>';
//
//                    $sum_lv = $sum_lv + $calc_sws;
//                }
//                echo '<tr style="font-weight: bold;"><td colspan="6">'.vars('sum_caps').'</td><td class="text-center">'.number_format($sum_lv, 2).'</td></tr>';
//                echo '</tbody></table>';
//
//                echo '<h3>'.vars('Abschlussarbeiten').'</h3>';
//
//                echo '<table class="table table-bordered"><thead><tr><th>Student</th><th>'.vars('art').'</th><th>SWS</th></tr></thead>';
//                echo '<tbody>';
//                $sum_ab = 0;
//                while ($deputat_ab	= $req_ab->fetch_assoc()) {
//                    echo '<tr>';
//                    echo '<td>'.$deputat_ab['firstname'].' '.$deputat_ab['lastname'].' ('.$deputat_ab['matrikel'].')</td>';
//                    echo '<td>'.$ab_cat[$deputat_ab['sa_category']]['art'].'</td>';
//                    echo '<td class="text-center">'.$ab_cat[$deputat_ab['sa_category']]['faktor'].'</td>';
//                    echo '</tr>';
//
//                    $sum_ab = $sum_ab + $ab_cat[$deputat_ab['sa_category']]['faktor'];
//                }
//                echo '<tr style="font-weight: bold;"><td colspan="2">'.vars('sum_caps').'</td><td style="text-align: center;">'.number_format($calc_ab_anrechenbar, 2).'</td></tr>';
//                echo '</tbody></table>';
//
//                $total = $calc_ab_anrechenbar + $sum_lv;
//                $diff = $total - $usr['lehrverpflichtung'];
//                $diff = number_format($diff, 2);
//                echo '<div class="card"><div class="card-body bg-info">SOLL: '.$usr['lehrverpflichtung'].' | IST: '.number_format($total, 2).' | '.vars('diff_caps').': '.$diff.'</div></div>';
//
//                echo '<div class="mb-3"><label for="submit_comment_'.$usr['user_id'].'" class="form-label">'.vars('teachingLoadJustification').'</label>';
//                echo '<div>';
//                if ($check_submit == 0) {
//                    echo '<textarea name="submit_comment_'.$usr['user_id'].'" id="submit_comment_'.$usr['user_id'].'" class="form-control" rows="3">'.$usr['submit_comment'].'</textarea>';
//                } else {
//                    echo '<p>'.nl2br((string) $usr['submit_comment']).'</p>';
//                }
//                echo '</div>';
//                echo '</div>';
//                echo '<div class="page-break"></div>';
//
//                echo '<div class="d-print-none"><br /><br /><br /></div>';
//            }
//
//            echo '<p></p>';
//            echo '<div class="row"><hr /></div>';
//            echo '<h2>'.vars('teachingLoadForThe').' '.$round[$request['db']['round_id']].'</h2>';
//            echo '<h3>'.vars('bnUOfData').'</h3>';
//
//            echo '<div class="mb-3">';
//            if ($check_submit == 0) {
//                echo '<div class="col-2"><input type="checkbox" class="form-check-input" name="agb" value="accept" id="agb" /></div>';
//            } else {
//                echo '<div class="col-2"><img src="'.$url.'img/1.png" alt="Checkbox" /></div>';
//            }
//            echo '<label for="agb" class="form-label">'.vars('teachingLoadCorrectMessage').'</label>';
//            echo '</div>';
//            echo '<p><strong>'.vars('transmissionAttentionMessage').'</strong></p>';
//
//            if ($check_submit == 0) {
//                echo '<p><input type="submit" value="' . vars('lehrdeputat_teaching_sumbit') . '" class="btn btn-success" role="button" /> <input type="button" value="' . vars('abort') . '" onclick=window.location.href="'.$url_lang.$file_url.'" class="btn btn-danger" role="button"></p>';
//                echo '</form>';
//            } else {
//                $submit_data = $check_req->fetch_assoc();
//                echo '<table><tr><td style="width: 300px;">'.vars('munich').', den <strong>'.date('d.m.Y', $submit_data['timestamp']).'</strong></td>';
//                echo '<td style="width: 300px;">'.$submit_data['lastname'].', '.$submit_data['firstname'].' '.vars('digiBestaetigt').'<br /><hr /></td></tr></table>';
//                echo '<div class="noprint">
//                        <a onclick="window.print()" class="btn btn-info"><span class="glyphicon glyphicon-print" aria-hidden="true"></span> ' . vars('drucken') . '</a>
//                        <a href="' . $url_lang . $file_url . '" class="btn btn-primary">' . vars('back') . '</a>
//                    </div>';
//            }
//            require_once($url_ftp.'templates/bottom.php');
//        } else {
//            $_SESSION['error'] = ''.vars('er_noDataStored');
//            redirect($url_lang.$file_url);
//        }
//    }
//}




//if (!isset($request['get']['submit'])) {
//    $query = "SELECT u.id, l.id as lid, u.firstname, u.lastname, l.lehrverpflichtung FROM lehrdeputat__user as l JOIN user as u ON l.user_id=u.id WHERE active AND round_id='".$get_round."' AND lehrstuhl_id='".$userdata['org']."' ORDER BY u.lastname";
//    $req_usr	= $db->query($query);
//
//    $query2 = "SELECT * FROM lehrdeputat__submitted WHERE round_id='".$get_round."' AND lehrstuhl_id='".$userdata['org']."'";
//    $check_submit = $db->query($query2)->num_rows;
//
//    $submit_error_lv = 0;
//    $query3 = "SELECT id FROM lehrdeputat__veranstaltungen WHERE round_id='".$get_round."' AND lehrstuhl_id='".$userdata['org']."' AND active";
//    $available_lv = $db->query($query3);
//    while ($lvs = $available_lv->fetch_assoc()) {
//        $check_qry = "SELECT SUM(percentage) as checksum FROM lehrdeputat__lv_user WHERE active AND lv_id='".$lvs['id']."'";
//        $check_lv = $db->query($check_qry)->fetch_assoc();
//        if ($check_lv['checksum'] != 1) {
//            $submit_error_lv = 1;
//        }
//    }
//
//    if ($submit_error_lv == 1) {
//        $request['sess']['warning'] = ''.vars('war_teachingServiceNotAssignedYet');
//    }
//
//    require_once($url_ftp.'templates/top.php');
//
//    echo content(200);
//
//    echo '<br>';
//    echo '<ul class="nav nav-tabs" role="tablist">';
//    echo '<li class="nav-item"><a class="nav-link active amenu" href="'.$url_lang.$file_url.'?r='.$get_round.'">'.vars('uebermittlung').'</a></li>';
//    echo '<li class="nav-item"><a class="nav-link amenu" href="'.$url_lang.'Lehrdeputate/Freigabe/Bestaetigung">'.vars('bestaetigung').'</a></li>';
//    echo '<li class="nav-item"><a class="nav-link amenu" href="'.$url_lang.'Lehrdeputate/Freigabe/Export">Export</a></li>';
//    echo '</ul>';
//
//    echo '<p></p>';
//
//
//    /* SWITCH ANTRAGSRUNDE */
//    $round_select = new PolyForm();
//    $round_select->switch_round($round, $get_round);
//    echo '<p></p>';
//
//    if ($check_submit != 0) {
//        echo '<div class="alert alert-success" role="alert">'.vars('deputiesReleased').'</div>';
//    }
//    $error_flag = false;
//    $calc_sws = [];
//    while ($deputat_usr = $req_usr->fetch_assoc()) {
//        $lvquery = "SELECT v.id, v.sws, v.type, v.interdisciplinary, v.sto_vorgesehen, v.block, l.percentage FROM lehrdeputat__veranstaltungen as v JOIN lehrdeputat__lv_user as l ON v.id=l.lv_id WHERE v.active AND l.active AND v.lehrstuhl_id='".$userdata['org']."' AND v.round_id='".$get_round."' AND l.user_id='".$deputat_usr['id']."'";
//        $req_lv	= $db->query($lvquery);
//
//        $sum_lv = 0;
//        while ($deputat_array = $req_lv->fetch_assoc()) {
//            if (is_null($deputat_array['interdisciplinary']) or is_null($deputat_array['sto_vorgesehen']) or is_null($deputat_array['block'])) {
//                $error_flag = true;
//            }
//            $calc_sws[$deputat_array['id']] = $lv_category[$deputat_array['type']]['faktor'] * $deputat_array['percentage'] * $deputat_array['sws'];
//            $sum_lv = $sum_lv + $calc_sws[$deputat_array['id']];
//        }
//        $abquery = "SELECT * FROM lehrdeputat__arbeiten as a WHERE a.active AND a.lehrstuhl_id='".$userdata['org']."' AND a.round_id='".$get_round."' AND a.user_id='".$deputat_usr['id']."'";
//        $req_ab	= $db->query($abquery);
//
//        #$calc_lv_query = $db->query("SELECT SUM(anrechenbar_luvf) as anrechenbar FROM lehrdeputat__veranstaltungen WHERE active AND round_id='".$get_round."' AND user_id='".$deputat_usr['id']."' AND lehrstuhl_id='".$userdata['org']."' GROUP BY user_id");
//        #$calc_lv = $calc_lv_query->fetch_assoc();
//        $calcab_query = "SELECT SUM(c.faktor) as anrechenbar FROM lehrdeputat__arbeiten AS a JOIN lehrdeputat__sa_category AS c ON a.sa_category=c.id WHERE a.active AND a.round_id='".$get_round."' AND a.user_id='".$deputat_usr['id']."' AND a.lehrstuhl_id='".$userdata['org']."' GROUP BY a.user_id";
//        $calc_ab = $db->query($calcab_query)->fetch_assoc();
//        # max. 2 SWS auf Abschlussarbeiten anrechenbar
//        $calc_ab_anrechenbar = $calc_ab['anrechenbar'] ?? 0;
//        if ($calc_ab_anrechenbar > 2) {
//            $calc_ab_anrechenbar = 2;
//        }
//
//        if (!$error_flag) {
//            echo '<h4>'.$deputat_usr['firstname'].' '.$deputat_usr['lastname'].'</h4>';
//
//            echo '<div class="accordion" id="accordion_'.$deputat_usr['id'].'">';
//            echo '<div class="accordion-item mb-3">';
//            echo '<h2 class="accordion-header" id="heading_' . $deputat_usr['id'] . '_1">';
//            echo '<button class="accordion-button collapsed d-flex justify-content-between" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_' . $deputat_usr['id'] . '_1" aria-expanded="false" aria-controls="collapse_' . $deputat_usr['id'] . '_1">';
//            echo '<div class="d-flex w-100 justify-content-between">';
//            echo '<span class="prop_title">' . vars('veranstaltung') . '</span><span class="prop_cost me-3">' . number_format($sum_lv, 2) . '</span>';
//            echo '</div>';
//            echo '</button>';
//            echo '</h2>';
//            echo '<div id="collapse_' . $deputat_usr['id'] . '_1" class="accordion-collapse collapse" aria-labelledby="heading_' . $deputat_usr['id'] . '_1" data-bs-parent="#accordion_' . $deputat_usr['id'] . '">';
//            echo '<div class="accordion-body">';
//
//            echo '<table class="table table-striped table-bordered">';
//            echo '<thead>';
//            echo '<tr>';
//            echo '<th>1. '.vars('veranstaltung').'<br />2. '.vars('art').' d. '.vars('veranstaltung').'<br />3. '.vars('interdiszipliaer').'<br />4. nach StPl vorg. Veranstaltung<br />5. '.vars('comment').'</th>';
//            echo '<th>SWS</th><th>Block</th>';
//            echo '<th>Lehrende</th><th>'.vars('teilnehmer').'</th>';
//            echo '<th>'.vars('lehrende').'</th><th>LUVF</th>';
//            echo '</tr>';
//            echo '</thead>';
//            echo '<tbody>';
//
//
//            $query4 = "SELECT v.id, v.title, v.type, v.interdisciplinary, v.sws, v.block, v.sto_vorgesehen, v.teilnehmer, v.comments FROM lehrdeputat__veranstaltungen as v JOIN lehrdeputat__lv_user as l ON v.id=l.lv_id WHERE v.active AND l.active AND v.lehrstuhl_id='".$userdata['org']."' AND v.round_id='".$get_round."' AND l.user_id='".$deputat_usr['id']."'";
//            $req_lv	= $db->query($query4);
//
//            while ($deputat_va	= $req_lv->fetch_assoc()) {
//
//                $lv_query = "SELECT u.firstname, u.lastname, l.percentage FROM lehrdeputat__lv_user as l JOIN user as u ON u.id=l.user_id WHERE l.lv_id='" . $deputat_va['id'] . "' AND l.active";
//                $lv_depusr = $db->query($lv_query);
//                echo '<tr>';
//                echo '<td><strong>' . $deputat_va['title'] . '</strong><br />' . $lv_category[$deputat_va['type']]['art'] . '<br />' . $yesno[$deputat_va['interdisciplinary']] . '<br />' . $yesno[$deputat_va['sto_vorgesehen']];
//                if (!empty($deputat_va['comments'])) {
//                    echo '<br />' . $deputat_va['comments'];
//                }
//                echo '</td>';
//                echo '<td class="text-center">' . $deputat_va['sws'] . '</td>';
//                echo '<td class="text-center">' . $yesno[$deputat_va['block']] . '</td>';
//                echo '<td class="text-center">';
//                while ($depusr = $lv_depusr->fetch_assoc()) {
//                    $perc = $depusr['percentage'] * 100;
//                    echo $depusr['firstname'] . ' ' . $depusr['lastname'] . ' (' . $perc . '%)<br />';
//                }
//                echo '</td>';
//                echo '<td class="text-center">' . $deputat_va['teilnehmer'] . '</td>';
//                echo '<td class="text-center">' . $lv_category[$deputat_va['type']]['faktor'] . '</td>';
//                echo '<td class="text-center">';
//                if (isset($calc_sws)) {
//                    echo number_format($calc_sws[$deputat_va['id']], 2);
//                }
//                echo '</td>';
//                echo '</tr>';
//
//            }
//            echo '<tr style="font-weight: bold;"><td colspan="6">'.vars('sum').'</td><td style="text-align: center;">'.number_format($sum_lv, 2).'</td></tr>';
//            echo '</tbody>';
//            echo '</table>';
//            echo '</div>';
//            echo '</div>';
//            echo '</div>';
//
//            echo '<div class="accordion-item mb-3">';
//            echo '<h2 class="accordion-header" id="heading_' . $deputat_usr['id'] . '_2">';
//            echo '<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_' . $deputat_usr['id'] . '_2" aria-expanded="false" aria-controls="collapse_' . $deputat_usr['id'] . '_2">';
//            echo '<div class="d-flex w-100 justify-content-between">';
//            echo '<span class="prop_title">' . vars('Abschlussarbeiten') . '</span><span class="prop_cost me-3">' . number_format($calc_ab_anrechenbar, 2) . '</span>';
//            echo '</div>';
//            echo '</button>';
//            echo '</h2>';
//            echo '<div id="collapse_' . $deputat_usr['id'] . '_2" class="accordion-collapse collapse" aria-labelledby="heading_' . $deputat_usr['id'] . '_2" data-bs-parent="#accordion_' . $deputat_usr['id'] . '">';
//            echo '<div class="accordion-body">';
//
//            echo '<table class="table table-striped table-bordered">';
//            echo '<thead>';
//            echo '<tr><th>Student</th><th>'.vars('art').'</th><th>SWS</th></tr>';
//            echo '</thead>';
//            $sum_ab = 0;
//            echo '<tbody>';
//            while ($deputat_ab	= $req_ab->fetch_assoc()) {
//                echo '<tr>';
//                echo '<td>'.$deputat_ab['firstname'].' '.$deputat_ab['lastname'].' ('.$deputat_ab['matrikel'].')</td>';
//                echo '<td>'.$ab_cat[$deputat_ab['sa_category']]['art'].'</td>';
//                echo '<td class="text-center">'.$ab_cat[$deputat_ab['sa_category']]['faktor'].'</td>';
//                echo '</tr>';
//
//                $sum_ab = $sum_ab + $ab_cat[$deputat_ab['sa_category']]['faktor'];
//            }
//            echo '<tr class="fw-bold"><td colspan="2">' . vars('sum_caps') . '</td><td class="text-center">' . number_format($sum_ab, 2) . '</td></tr>';
//            echo '</tbody>';
//            echo '</table>';
//            echo '</div>';
//            echo '</div>';
//            echo '</div>';
//            echo '</div>';
//
//            $total = $calc_ab_anrechenbar + $sum_lv;
//            $total = number_format($total, 2);
//            $diff = $total - $deputat_usr['lehrverpflichtung'];
//            $diff = number_format($diff, 2);
//
//            $col = ($diff < 0) ? '#cb2c22' : '#090';
//            echo '<div class="card mb-3">';
//            echo '<div class="card-body bg-info">';
//            echo 'SOLL: ' . $deputat_usr['lehrverpflichtung'] . ' | IST: ' . $total . ' | <span style="color:' . $col . ';">' . vars('difference') . ': ' . $diff . '</span>';
//            echo '</div>';
//            echo '</div>';
//        }
//    }
//
//    if (!$error_flag) {
//        echo '<p class="mb-2"></p>';
//        if ($check_submit == 0) {
//            echo '<p><a href="'.$url_lang.$file_url.$get_round.'/" class="btn btn-success" role="button"><strong>'.vars('checkTeachingLoad').'</strong></a>'.vars('transmissionNextPage').'</p>';
//        }
//    } else {
//        echo '<p class="text-danger fw-bold">'.vars('fill_yellow_triangle')."</p>";
//    }
//    if ($check_submit != 0) {
//        echo '<p><a href="'.$url_lang.$file_url.$get_round.'/" class="btn btn-primary" role="button">'.vars('recheckDatasheet').'</a></p>';
//    }
//
//    require_once($url_ftp.'templates/bottom.php');
//}
