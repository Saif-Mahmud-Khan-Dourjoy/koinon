<?php

//
//global $time, $userdata, $db, $url_ftp, $url_lang, $request;
//const koinon_cms = true;
//
//$access	= 1;
//$rights = 0;
//require_once('includes/global.php');
//
//$menu_id	=	76;
//$title		=	menu($menu_id);
//$filename	=	'lehrdeputat_bestaetigung';
//$dir		=	'lst_deputat';
//$subdir		=	'ld_pruefung';
//$file_url	=	'Lehrdeputate/Freigabe/Bestaetigung/';
//$config['box_right'] = content(65);
//
//use App\model\lehrdeputat\LehrdeputatBestaetigungModel;
//use App\view\lehrdeputat\LehrdeputatBestaetigungView;
//use App\controller\lehrdeputat\LehrdeputatBestaetigungController;
//
//require_once('lehrdeputat/view/LehrdeputatBestaetigungView.php');
//require_once('lehrdeputat/model/LehrdeputatBestaetigungModel.php');
//require_once('lehrdeputat/controller/LehrdeputatBestaetigungController.php');
//
//$model = new LehrdeputatBestaetigungModel($db);
//$view = new LehrdeputatBestaetigungView($model);
//$controller = new LehrdeputatBestaetigungController($model, $view);
//
//$controller->handleRequest($request);



/* PREPARE DATA */

//# PROP-Rounds
//$prop_query = "SELECT * FROM lehrdeputat__round WHERE (timestarting IS NULL OR timestarting <= $time) AND timelimit > $time AND active ORDER BY timelimit ";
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
//$lv_query = "SELECT * FROM lehrdeputat__lv_category WHERE active";
//$req_lv_cat	= $db->query($lv_query);
//while ($lv_cat_tmp	= $req_lv_cat->fetch_assoc()) {
//    $lv_category[$lv_cat_tmp['id']]['id']		= $lv_cat_tmp['id'];
//    $lv_category[$lv_cat_tmp['id']]['art']	= $lv_cat_tmp['art'];
//    $lv_category[$lv_cat_tmp['id']]['short']	= $lv_cat_tmp['short'];
//    $lv_category[$lv_cat_tmp['id']]['faktor']	= $lv_cat_tmp['faktor'];
//}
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
//    if (isset($request['post']['submitted']) and $request['post']['submitted'] == 'true') {
//        if (isset($request['post']['agb']) and $request['post']['agb'] == 'accept') {
//            $query = "SELECT l.round_id, u.id as user_id FROM lehrdeputat__user l JOIN user u ON l.user_id=u.id WHERE l.active AND l.round_id='".$get_round."' AND u.id='".$userdata['id']."' AND l.id='".$request['db']['submit_id']."'";
//            $req_usr	= $db->query($query);
//            if ($req_usr->num_rows == 1) {
//                $usr = $req_usr->fetch_assoc();
//                $updatequery = "UPDATE lehrdeputat__user SET approved=1, submit_comment='".$request['db']['submit_comment_'.$usr['user_id']]."', timestamp='".$time."' WHERE user_id='".$userdata['id']."' AND round_id='".$usr['round_id']."' AND id='".$request['db']['submit_id']."' AND active";
//                $db->query($updatequery);
//                $_SESSION['success'] = vars('teachingLoadConfirmed').'<br />'.vars('vDank');
//            } else {
//                $_SESSION['error'] = vars("lehrdeputat_error_confirmation");
//            }
//            redirect($url_lang.$file_url.'?r='.$get_round);
//        } else {
//            unset($request['post']['submitted']);
//            $request['sess']['error'] = vars("lehrdeputat_error_transfer_confirmation_checkbox");
//        }
//    }
//    if (!isset($request['post']['submitted'])) {
//        $query = "SELECT u.id as user_id, l.id as lid, u.firstname, u.lastname, a.bezeichnung, l.lehrverpflichtung, l.approved, l.round_id, l.submit_comment,l.timestamp, l.lehrstuhl_id, ls.name as lehrstuhl FROM lehrdeputat__user as l JOIN user as u ON l.user_id=u.id JOIN lehrstuhl ls ON l.lehrstuhl_id=ls.id LEFT JOIN lehrdeputat__amtsbezeichnung a ON l.amtsbezeichnung_id = a.id WHERE l.active AND l.round_id='" . $get_round . "' AND l.id='" . $request['db']['submit_id'] . "' AND u.id='" . $userdata['id'] . "'";
//        $req_usr = $db->query($query);
//
//        if ($req_usr->num_rows == 1) {
//
//
//            $usr = $req_usr->fetch_assoc();
//            $query2 = "SELECT * FROM lehrdeputat__submitted WHERE round_id='" . $get_round . "' AND lehrstuhl_id='" . $usr['lehrstuhl_id'] . "'";
//            $check_submit_req = $db->query($query2);
//
//            require_once($url_ftp . 'templates/top.php');
//
//            echo content(71);
//
//            echo '<br>';
//            echo '<ul class="nav nav-tabs" role="tablist">';
//            echo '<li class="nav-item"><a class="nav-link amenu" href="' . $url_lang . 'Lehrdeputate/Freigabe/Uebermittlung/?r=' . $get_round . '">' . vars('uebermittlung') . '</a></li>';
//            echo '<li class="nav-item"><a class="nav-link active amenu" href="' . $url_lang . $file_url . '">' . vars('bestaetigung') . '</a></li>';
//            echo '<li class="nav-item"><a class="nav-link amenu" href="' . $url_lang . 'Lehrdeputate/Freigabe/Export">' . vars('export') . '</a></li>';
//            echo '</ul>';
//
//            echo '<p></p>';
//
//            /* SWITCH ANTRAGSRUNDE */
//            $round_select = new PolyForm();
//            $round_select->switch_round($round, $get_round);
//            echo '<p></p>';
//
//            if ($check_submit_req->num_rows != 1) {
//                echo '<div class="alert alert-danger" role="alert">' . vars('deputationsNotYetTransmitted') . '</div>';
//            } else {
//                if ($req_usr->num_rows != 1) {
//                    echo '<div class="alert alert-danger" role="alert">' . vars('noTLRecordedThisSem') . '</div>';
//                } else {
//
//                    if ($usr['approved'] == 0) {
//                        echo '<div class="alert alert-warning" role="alert">';
//                        echo '<h4 class="alert-heading">' . vars('warning') . '</h4>';
//                        echo '<p>' . vars('checkConfirmEntries') . '</p>';
//                        echo '</div>';
//                        echo '<form method="post"><input type="hidden" name="submitted" value="true" />';
//                    } else {
//                        echo '<p>' . vars('dataReported') . '</p>';
//                    }
//                    $lvquery = "SELECT v.title, v.id, v.type, v.interdisciplinary, v.sto_vorgesehen, v.sws, v.block, v.teilnehmer, l.percentage FROM lehrdeputat__veranstaltungen as v JOIN lehrdeputat__lv_user as l ON v.id=l.lv_id WHERE v.active AND l.active AND v.lehrstuhl_id='" . $usr['lehrstuhl_id'] . "' AND v.round_id='" . $usr['round_id'] . "' AND l.user_id='" . $usr['user_id'] . "'";
//                    $req_lv = $db->query($lvquery);
//                    $abquery = "SELECT * FROM lehrdeputat__arbeiten as a WHERE a.active AND a.lehrstuhl_id='" . $usr['lehrstuhl_id'] . "' AND a.round_id='" . $usr['round_id'] . "' AND a.user_id='" . $usr['user_id'] . "'";
//                    $req_ab = $db->query($abquery);
//
//                    $calcab_query = "SELECT SUM(c.faktor) as anrechenbar FROM lehrdeputat__arbeiten AS a JOIN lehrdeputat__sa_category AS c ON a.sa_category=c.id WHERE a.active AND a.round_id='" . $usr['round_id'] . "' AND a.user_id='" . $usr['user_id'] . "' AND a.lehrstuhl_id='" . $usr['lehrstuhl_id'] . "' GROUP BY a.user_id";
//                    $calc_ab = $db->query($calcab_query)->fetch_assoc();
//                    $calc_ab_anrechenbar = $calc_ab['anrechenbar'] ?? 0;
//                    # max. 2 SWS auf Abschlussarbeiten anrechenbar
//                    if ($calc_ab_anrechenbar > 2) {
//                        $calc_ab_anrechenbar = 2;
//                    }
//
//                    echo '<h2>' . vars('transmissionTL') . '</h2>';
//                    echo '<hr />';
//                    echo '<table class="table"><tr><td style="width: 350px;">' . vars('toThe') . '<br />' . vars('deanOf') . ' ' . $config['school_name'] . '<br />' . vars('tum') . '</td>';
//                    echo '<td><strong>' . $usr['firstname'] . ' ' . $usr['lastname'] . '</strong><br />';
//                    echo htmlspecialchars_decode((string)$usr['lehrstuhl']) . '<br>';
//                    echo $usr['bezeichnung'] . '<br />' . vars('lehrverpflichtung') . ': ' . $usr['lehrverpflichtung'] . ' SWS</td></tr></table>';
//
//                    echo '<h3>' . vars('veranstaltungen') . '</h3>';
//
//                    echo '<table class="table table-bordered"><tr><thead><th>1. ' . vars('veranstaltung') . '<br />2. ' . vars('art') . ' d. ' . vars('veranstaltung') . '<br />3. ' . vars('interdiszipliaer') . '<br />4. nach StPl vorg. Veranstaltung</b></th>';
//                    echo '<th>SWS</th><th>Block</th><th>' . vars('lehrende') . '</th><th>' . vars('teilnehmer') . '</th><th>' . vars('faktor') . '</th><th>LUVF</th></tr></thead>';
//                    echo '<tbody>';
//                    $sum_lv = 0;
//
//                    while ($deputat_va = $req_lv->fetch_assoc()) {
//                        $lvuserquery = "SELECT u.firstname, u.lastname, l.percentage FROM lehrdeputat__lv_user as l JOIN user as u ON u.id=l.user_id WHERE l.lv_id='" . $deputat_va['id'] . "' AND l.active";
//                        $lv_depusr = $db->query($lvuserquery);
//                        echo '<tr>';
//                        echo '<td><strong>' . $deputat_va['title'] . '</strong><br />' . $lv_category[$deputat_va['type']]['art'] . '<br />' . $yesno[$deputat_va['interdisciplinary']] . '<br />' . $yesno[$deputat_va['sto_vorgesehen']] . '</td>';
//                        echo '<td style="text-align: center;">' . $deputat_va['sws'] . '</td>';
//                        echo '<td style="text-align: center;">' . $yesno[$deputat_va['block']] . '</td>';
//                        echo '<td style="text-align: center;">';
//                        while ($depusr = $lv_depusr->fetch_assoc()) {
//                            $perc = $depusr['percentage'] * 100;
//                            echo $depusr['firstname'] . ' ' . $depusr['lastname'] . ' (' . $perc . '%)<br />';
//                        }
//                        echo '</td>';
//                        echo '<td style="text-align: center;">' . $deputat_va['teilnehmer'] . '</td>';
//                        echo '<td style="text-align: center;">' . $lv_category[$deputat_va['type']]['faktor'] . '</td>';
//                        $calc_sws = $lv_category[$deputat_va['type']]['faktor'] * $deputat_va['percentage'] * $deputat_va['sws'];
//                        echo '<td style="text-align: center;">' . round($calc_sws, 2) . '</td>';
//                        echo '</tr>';
//
//                        $sum_lv = $sum_lv + $calc_sws;
//                    }
//                    echo '<tr style="font-weight: bold;"><td colspan="6">' . vars('summe') . '</td><td style="text-align: center;">' . number_format($sum_lv, 2) . '</td></tr>';
//                    echo '</tbody></table>';
//
//                    echo '<h3>' . vars('Abschlussarbeiten') . '</h3>';
//
//                    echo '<table class="table table-bordered"><thead><tr><th>Student</th><th>' . vars('art') . '</th><th>SWS</th></tr></thead>';
//                    echo '<tbody>';
//                    $sum_ab = 0;
//                    while ($deputat_ab = $req_ab->fetch_assoc()) {
//                        echo '<tr>';
//                        echo '<td>' . $deputat_ab['firstname'] . ' ' . $deputat_ab['lastname'] . ' (' . $deputat_ab['matrikel'] . ')</td>';
//                        echo '<td>' . $ab_cat[$deputat_ab['sa_category']]['art'] . '</td>';
//                        echo '<td style="text-align: center;">' . $ab_cat[$deputat_ab['sa_category']]['faktor'] . '</td>';
//                        echo '</tr>';
//
//                        $sum_ab = $sum_ab + $ab_cat[$deputat_ab['sa_category']]['faktor'];
//                    }
//                    echo '<tr style="font-weight: bold;"><td colspan="2">' . vars('summe') . '</td><td style="text-align: center;">' . number_format($calc_ab_anrechenbar, 2) . '</td></tr>';
//                    echo '</tbody></table>';
//
//                    $total = $calc_ab_anrechenbar + $sum_lv;
//                    $diff = $total - $usr['lehrverpflichtung'];
//                    $diff = round($diff, 2);
//                    echo '<div class="panel panel-default"><div class="panel-body bg-info">SOLL: ' . $usr['lehrverpflichtung'] . ' | IST: ' . number_format($total, 2) . ' | DIFFERENZ: ' . number_format($diff, 2) . '</div></div>';
//                    echo '<div class="page-break"></div>';
//
//                    echo '<div class="form-group"><label for="submit_comment_' . $usr['user_id'] . '" class="col-sm-4 control-label">' . vars('deviationJustification') . '</label>';
//                    echo '<div class="col-sm-8">';
//                    if ($usr['approved'] == 0) {
//                        echo '<textarea name="submit_comment_' . $usr['user_id'] . '" id="submit_comment_' . $usr['user_id'] . '" class="form-control" rows="3">' . $usr['submit_comment'] . '</textarea>';
//                    } else {
//                        echo '<p>' . nl2br((string)$usr['submit_comment']) . '</p>';
//                    }
//                    echo '</div>';
//                    echo '</div>';
//                    echo '<div class="d-print-none"><br /><br /><br /></div>';
//
//                    echo '<p style="height: 20px;"></p>';
//                    if ($usr['approved'] == 0) {
//                        echo '<p><input type="checkbox" name="agb" value="accept" id="agb" /> ';
//                        echo '<label for="agb">' . vars('teachingLoadAgreement') . '</label></p>';
//                        echo '<p><input type="submit" class="btn btn-success" role="button" value="' . vars('confirmTeachingLoad') . '"></p>';
//                        echo '</form>';
//                    } else {
//                        echo '<p>' . vars('recordCreated') . date('d.m.Y', $usr['timestamp']) . ' ' . vars('confirmed') . '.</p>';
//                    }
//                }
//            }
//            echo '<p><a href="' . $url_lang . $file_url . '" class="btn btn-primary">' . vars('back') . '</a>';
//            require_once($url_ftp . 'templates/bottom.php');
//        } else {
//            $_SESSION['error'] = vars("lehrdeputat_error_confirmation");
//            redirect($url_lang . $file_url . '?r=' . $get_round);
//        }
//    }
//}
//else {
//    $query = "SELECT u.id as user_id, l.id as lid, u.firstname, u.lastname, l.lehrverpflichtung, l.approved, l.round_id, l.submitted, l.submit_lv, l.submit_ab, ls.name as lehrstuhl
//              FROM lehrdeputat__user as l
//              JOIN user as u ON l.user_id=u.id
//              JOIN lehrstuhl as ls ON l.lehrstuhl_id=ls.id
//              WHERE l.active AND u.id='".$userdata['id']."'
//              ORDER BY l.round_id DESC";
//    $lds_req = $db->query($query);
//
//    require_once($url_ftp.'templates/top.php');
//
//    echo content(71);
//
//    echo '<br>';
//    echo '<ul class="nav nav-tabs" role="tablist">';
//    echo '<li class="nav-item"><a class="nav-link amenu" href="'.$url_lang.'Lehrdeputate/Freigabe/Uebermittlung/?r='.$get_round.'">'.vars('uebermittlung').'</a></li>';
//    echo '<li class="nav-item"><a class="nav-link active amenu" href="'.$url_lang.$file_url.'?r='.$get_round.'">'.vars('bestaetigung').'</a></li>';
//    echo '<li class="nav-item"><a class="nav-link amenu" href="'.$url_lang.'Lehrdeputate/Freigabe/Export">Export</a></li>';
//    echo '</ul>';
//    echo '<p></p>';
//
//
//
//    echo '<h2>'.vars('personal').' '.vars('deputate').'</h2>';
//
//    if ($lds_req->num_rows == 0) {
//        echo '<div class="alert alert-danger" role="alert">'.vars('noTLRecorded').'</div>';
//    } else {
//        echo '<table class="table table-bordered">';
//        echo '<tr><th>'.vars('semester').'</th><th>'.vars('commitment').'</th><th>'.vars('provided').'</th><th>'.vars('submitted').'</th><th>'.vars('confirmed').'</th><th>'.vars('action').'</th></tr>';
//
//        while ($lds = $lds_req->fetch_assoc()) {
//            if (!isset($round[$lds['round_id']])) {
//                continue;
//            }
//            echo '<tr><td>'.$round[$lds['round_id']].'<br>'.htmlspecialchars_decode((string) $lds['lehrstuhl']).'</td>';
//            echo '<td>'.$lds['lehrverpflichtung'].' SWS</td>';
//            echo '<td>';
//            if ($lds['submitted'] == 1) {
//                $mysum = $lds['submit_lv'] + $lds['submit_ab'];
//                echo '<span title="Lehrveranstaltungen: '.$lds['submit_lv'].' SWS + '.vars('Abschlussarbeiten').': '.$lds['submit_ab'].' SWS">'.number_format($mysum, 2).' SWS</span>';
//            } else {
//                echo '-';
//            }
//            echo '</td>';
//            echo '<td style="text-align: center;">';
//            if ($lds['submitted'] == 1) {
//                echo '<span class="glyphicon glyphicon-ok text-success" aria-hidden="true"></span>';
//            } else {
//                echo '<span class="glyphicon glyphicon-remove text-danger" aria-hidden="true"></span>';
//            }
//            echo '</td>';
//            echo '<td style="text-align: center;">';
//            if ($lds['approved'] == 1) {
//                echo '<span class="glyphicon glyphicon-ok text-success" aria-hidden="true"></span>';
//            } else {
//                echo '<span class="glyphicon glyphicon-remove text-danger" aria-hidden="true"></span>';
//            }
//            echo '</td>';
//            echo '<td>';
//            if ($lds['submitted'] == 1) {
//                echo '<a href="'.$url_lang.$file_url.'uebermitteln/'.$lds['lid'].'/?r='.$lds['round_id'].'" class="btn btn-';
//                if ($lds['approved'] == 1) {
//                    echo 'default';
//                } else {
//                    echo 'success';
//                }
//                echo '">';
//                if ($lds['approved'] == 1) {
//                    echo 'Details';
//                } else {
//                    echo vars('bestaetigung');
//                }
//                echo '</a>';
//            } else {
//                echo '-';
//            }
//            echo '</td>';
//            echo '</tr>';
//        }
//        echo '</table>';
//    }
//
//    $query = "SELECT u.id as user_id, l.id as lid, u.firstname, u.lastname, l.lehrverpflichtung, l.approved, l.round_id, l.submitted, l.submit_lv, l.submit_ab
//              FROM lehrdeputat__user as l
//              JOIN user as u ON l.user_id=u.id
//              WHERE l.active AND l.lehrstuhl_id='".$userdata['org']."' AND l.round_id='".$get_round."'
//              ORDER BY u.lastname";
//    $ls_req = $db->query($query);
//
//    if ($userdata['user_type'] > 1) {
//        echo '<h2>'.vars('deputationOverview').'</h2>';
//
//        /* SWITCH ANTRAGSRUNDE */
//        $round_select = new PolyForm();
//        $round_select->switch_round($round, $get_round);
//        echo '<p></p>';
//
//        if ($ls_req->num_rows == 0) {
//            echo '<div class="alert alert-danger" role="alert">'.vars('noDeputiesRecorded').'</div>';
//        } else {
//            echo '<table class="table table-bordered">';
//            echo '<tr><th>Name</th><th>'.vars('commitment').'</th><th>'.vars('provided').'</th><th>'.vars('submitted').'</th><th>'.vars('confirmed').'</th></tr>';
//            while ($ls = $ls_req->fetch_assoc()) {
//                echo '<tr><td>' . $ls['firstname'] . ' ' . $ls['lastname'] . '</td>';
//                echo '<td>' .$ls['lehrverpflichtung']. ' SWS</td>';
//                echo '<td>';
//                if ($ls['submitted'] == 1) {
//                    $mysum = $ls['submit_lv'] + $ls['submit_ab'];
//                    echo '<span title="Lehrveranstaltungen: ' . $ls['submit_lv'] . ' SWS + '.vars('Abschlussarbeiten').': ' . $ls['submit_ab'] . ' SWS">' . number_format($mysum, 2) . ' SWS</span>';
//                } else {
//                    echo '-';
//                }
//                echo '</td>';
//                echo '<td style="text-align: center;">';
//                if ($ls['submitted'] == 1) {
//                    echo '<span class="glyphicon glyphicon-ok text-success" aria-hidden="true"></span>';
//                } else {
//                    echo '<span class="glyphicon glyphicon-remove text-danger" aria-hidden="true"></span>';
//                }
//                echo '</td>';
//                echo '<td style="text-align: center;">';
//                if ($ls['approved'] == 1) {
//                    echo '<span class="glyphicon glyphicon-ok text-success" aria-hidden="true"></span>';
//                } else {
//                    echo '<span class="glyphicon glyphicon-remove text-danger" aria-hidden="true"></span>';
//                }
//                echo '</td>';
//                echo '</tr>';
//            }
//            echo '</table>';
//        }
//    }
//
//    require_once($url_ftp.'templates/bottom.php');
//}
