<?php

//
//global $db, $userdata, $url_lang, $url_ftp,$request;
//const koinon_cms = true;
//
//$access	=	2;
//$rights =	0;
//require_once('includes/global.php');
//
//$filename	=	'lehrdeputat_export_ls';
//$dir		=	'lst_deputat';
//$subdir		=	'ld_pruefung';
//$file_url	=	'Lehrdeputate/Freigabe/Export/';
//$config['box_right'] = content(65);
//
//use App\model\lehrdeputat\LehrdeputatExportLSModel;
//use App\view\lehrdeputat\LehrdeputatExportLSView;
//use App\controller\lehrdeputat\LehrdeputatExportLSController;
//
//require_once('lehrdeputat/model/LehrdeputatExportLSModel.php');
//require_once('lehrdeputat/view/LehrdeputatExportLSView.php');
//require_once('lehrdeputat/controller/LehrdeputatExportLSController.php');
//
//
//$model = new LehrdeputatExportLSModel($db);
//$view = new LehrdeputatExportLSView($model);
//$controller = new LehrdeputatExportLSController($model, $view);
//
//$controller->handleRequest($request);

//use PhpOffice\PhpSpreadsheet\Spreadsheet;
//use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
//use PhpOffice\PhpSpreadsheet\IOFactory;
//use PhpOffice\PhpSpreadsheet\Style\Border;
//use PhpOffice\PhpSpreadsheet\Style\Fill;
//
///* SELECT ROUND */
//$round_query = "SELECT r.id, r.name, r.sorted_name, r.timelimit FROM lehrdeputat__round r WHERE r.active ORDER BY r.timelimit DESC, r.id DESC LIMIT 6";
//$round_req  = $db->query($round_query);
//$round_forms = [0 => vars('preselect_option')];
//while ($round_tmp  = $round_req->fetch_assoc()) {
//    $round[$round_tmp['id']]  = $round_tmp['name'];
//    $round_short[$round_tmp['id']]  = $round_tmp['sorted_name'];
//    $round_forms[$round_tmp['id']] = $round_tmp['name'];
//}
//
//$type_options = [0 => vars('preselect_option'), 'xlsx' => 'Excel', 'pdf' => vars('drucken').' (PDF)'];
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
//}
//$yesno = ['nein', 'ja'];
//
//if (isset($request['post']['export'])) {
//    if (!isset($request['post']['round_select']) or !isset($round[$request['post']['round_select']])) {
//        unset($request['post']['export']);
//        $request['sess']['error'] = 'Bitte Semester auswählen!';
//    } else {
//        $user_query = "SELECT l.id, l.user_id, u.firstname, u.lastname, u.username, a.bezeichnung, l.lehrverpflichtung, l.round_id, l.submit_comment, l.timestamp, l.submitted, l.approved FROM lehrdeputat__user as l JOIN user as u ON l.user_id=u.id LEFT JOIN lehrdeputat__amtsbezeichnung a ON l.amtsbezeichnung_id = a.id WHERE l.active AND l.lehrstuhl_id='" . $userdata['org'] . "' AND l.round_id='" . $request['db']['round_select'] . "' ORDER BY u.lastname ASC";
//        $req_usr = $db->query($user_query);
//
//        $user_lv_query = "SELECT l.id
//                            FROM lehrdeputat__user AS l
//                            JOIN user AS u ON l.user_id = u.id
//                            JOIN lehrdeputat__lv_user AS lv_user ON l.user_id = lv_user.user_id
//                            JOIN lehrdeputat__veranstaltungen AS v ON lv_user.lv_id = v.id AND v.round_id = l.round_id AND v.lehrstuhl_id = l.lehrstuhl_id
//                            WHERE l.active AND l.lehrstuhl_id = '" . $userdata['org'] . "' AND l.round_id = '" . $request['db']['round_select'] . "'
//                                AND v.active AND lv_user.active";
//        $req_usr_lv = $db->query($user_lv_query);
//
//        if ($req_usr_lv->num_rows == 0) {
//            $_SESSION['error'] = vars('lehre_export_error');
//            redirect($url_lang . $file_url);
//        }
//
//        // Check the export type (PDF or XLSX)
//        if ($request['post']['type'] == 'pdf') {
//            require_once($url_ftp . 'templates/top.php');
//            echo '<div class="d-print-none">';
//            echo '<h1>' . vars('trTeachLoad') . ' ' . $round[$request['post']['round_select']] . '</h1>';
//            echo '<p>' . vars('teachingLoadDataView') . '</p>';
//            echo '<div class="card bg-info"><div class="card-body"><strong>' . vars('info') . '</strong><br />' . vars('pdf_optimized') . '</div></div>';
//            echo '</div>';
//
//            while ($usr = $req_usr->fetch_assoc()) {
//                // Generate the PDF for each user
//                echo '<h3>' . vars('tl_notif') . ' ' . $round[$request['post']['round_select']] . '</h3>';
//                echo '<table class="table"><tr><td style="width: 350px;">' . vars('to_the') . '  <br />' . vars('dean_of') . '   ' . $config['school_name'] . '<br />' . vars('theTUM') . '  </td>';
//                echo '<td><strong>' . $usr['firstname'] . ' ' . $usr['lastname'] . '</strong><br />' . $usr['bezeichnung'] . '<br />' . vars('lehrverpflichtung') . '  : ' . $usr['lehrverpflichtung'] . ' SWS</td></tr></table>';
//
//                // Submitted and approval info
//                echo '<div class="card"><div class="card-body">';
//                echo '<div>';
//                if ($usr['submitted'] == 1) {
//                    echo '<span class="glyphicon glyphicon-ok text-success" aria-hidden="true"></span> ' . vars('tl_submitted') . '  ';
//                } else {
//                    echo '<span class="glyphicon glyphicon-remove text-danger" aria-hidden="true"></span> ' . vars('tl_not_submitted') . ' ';
//                }
//                echo '</div>';
//                echo '<div>';
//                if ($usr['approved'] == 1) {
//                    echo '<span class="glyphicon glyphicon-ok text-success" aria-hidden="true"></span> ' . vars('tl_digitally_confirmed') . '  ';
//                } else {
//                    echo '<span class="glyphicon glyphicon-remove text-danger" aria-hidden="true"></span> ' . vars('tl_not_confirmed') . '  ';
//                }
//                echo '</div>';
//                echo '</div></div>';
//
//                // Fetch user's events
//                $lvquery = "SELECT v.title, v.id, v.type, v.interdisciplinary, v.sto_vorgesehen, v.sws, v.block, v.teilnehmer, l.percentage, v.comments
//                            FROM lehrdeputat__veranstaltungen as v
//                            JOIN lehrdeputat__lv_user as l ON v.id=l.lv_id
//                            WHERE v.active AND l.active AND v.lehrstuhl_id='" . $userdata['org'] . "'
//                            AND v.round_id='" . $usr['round_id'] . "'
//                            AND l.user_id='" . $usr['user_id'] . "'";
//                $req_lv = $db->query($lvquery);
//
//                // Display the events in the PDF
//                echo '<h3>' . vars('events') . '  </h3>';
//                echo '<table class="table table-bordered"><tr><thead><th>1. ' . vars('veranstaltung') . '  <br />2. ' . vars('art') . '   d. ' . vars('veranstaltung') . '<br />3. ' . vars('interdisciplinary') . '  <br />4. ' . vars('prev_event') . '  <br />5. ' . vars('comment') . '  </th>';
//                echo '<th>SWS</th><th>Block</th><th>' . vars('lehrende') . '  </th><th>' . vars('participant') . '  </th><th>' . vars('factor') . '  </th><th>LUVF</th></tr></thead>';
//                echo '<tbody>';
//                $sum_lv = 0;
//
//                while ($deputat_va = $req_lv->fetch_assoc()) {
//                    // Query for lecturers and event details
//                    $lvuserquery = "SELECT u.firstname, u.lastname, l.percentage FROM lehrdeputat__lv_user as l
//                                    JOIN user as u ON u.id=l.user_id
//                                    WHERE l.lv_id='" . $deputat_va['id'] . "' AND l.active";
//                    $lv_depusr = $db->query($lvuserquery);
//
//                    echo '<tr>';
//                    echo '<td><strong>' . $deputat_va['title'] . '</strong><br />' . $lv_category[$deputat_va['type']]['art'] . '<br />3.: ' . $yesno[$deputat_va['interdisciplinary']] . ', 4.: ' . $yesno[$deputat_va['sto_vorgesehen']];
//                    if (!empty($deputat_va['comments'])) {
//                        echo '<br />5. ' . $deputat_va['comments'];
//                    }
//                    echo '</td>';
//                    echo '<td style="text-align: center;">' . $deputat_va['sws'] . '</td>';
//                    echo '<td style="text-align: center;">' . $yesno[$deputat_va['block']] . '</td>';
//                    echo '<td style="text-align: center;">';
//                    while ($depusr = $lv_depusr->fetch_assoc()) {
//                        $perc = $depusr['percentage'] * 100;
//                        echo $depusr['firstname'] . ' ' . $depusr['lastname'] . ' (' . $perc . '%)<br />';
//                    }
//                    echo '</td>';
//                    echo '<td style="text-align: center;">' . $deputat_va['teilnehmer'] . '</td>';
//                    echo '<td style="text-align: center;">' . $lv_category[$deputat_va['type']]['faktor'] . '</td>';
//                    $calc_sws = $lv_category[$deputat_va['type']]['faktor'] * $deputat_va['percentage'] * $deputat_va['sws'];
//                    echo '<td style="text-align: center;">' . number_format($calc_sws, 2) . '</td>';
//                    echo '</tr>';
//
//                    $sum_lv += $calc_sws;
//                }
//                echo '<tr style="font-weight: bold;"><td colspan="6">' . vars('sum_caps') . '</td><td style="text-align: center;">' . number_format($sum_lv, 2) . '</td></tr>';
//                echo '</tbody></table>';
//
//                // Handle theses and final section
//                $abquery = "SELECT * FROM lehrdeputat__arbeiten as a WHERE a.active AND a.lehrstuhl_id='" . $userdata['org'] . "' AND a.round_id='" . $usr['round_id'] . "' AND a.user_id='" . $usr['user_id'] . "'";
//                $req_ab = $db->query($abquery);
//
//                $calcab_query = "SELECT SUM(c.faktor) as anrechenbar FROM lehrdeputat__arbeiten AS a
//                                 JOIN lehrdeputat__sa_category AS c ON a.sa_category=c.id
//                                 WHERE a.active AND a.round_id='" . $usr['round_id'] . "' AND a.user_id='" . $usr['user_id'] . "'
//                                 AND a.lehrstuhl_id='" . $userdata['org'] . "' GROUP BY a.user_id";
//                $calc_ab = $db->query($calcab_query)->fetch_assoc();
//                $calc_ab_anrechenbar = $calc_ab['anrechenbar'] ?? 0;
//                if ($calc_ab_anrechenbar > 2) {
//                    $calc_ab_anrechenbar = 2;
//                }
//
//                echo '<h3>' . vars('theses') . '</h3>';
//                echo '<table class="table table-bordered"><thead><tr><th>Student</th><th>' . vars('art') . '  </th><th>SWS</th></tr></thead>';
//                echo '<tbody>';
//                $sum_ab = 0;
//                while ($deputat_ab = $req_ab->fetch_assoc()) {
//                    echo '<tr>';
//                    echo '<td>' . $deputat_ab['firstname'] . ' ' . $deputat_ab['lastname'] . ' (' . $deputat_ab['matrikel'] . ')</td>';
//                    echo '<td>' . $ab_cat[$deputat_ab['sa_category']]['art'] . '</td>';
//                    echo '<td style="text-align: center;">' . $ab_cat[$deputat_ab['sa_category']]['faktor'] . '</td>';
//                    echo '</tr>';
//
//                    $sum_ab += $ab_cat[$deputat_ab['sa_category']]['faktor'];
//                }
//                echo '<tr style="font-weight: bold;"><td colspan="2">' . vars('sum_caps') . '</td><td style="text-align: center;">' . number_format($calc_ab_anrechenbar, 2) . '</td></tr>';
//                echo '</tbody></table>';
//
//                // Total SWS and deviation
//                $total = $calc_ab_anrechenbar + $sum_lv;
//                $diff = $total - $usr['lehrverpflichtung'];
//                echo '<div class="card bg-info"><div class="card-body">' . vars('target_caps') . ': ' . $usr['lehrverpflichtung'] . ' | ' . vars('is_caps') . ': ' . number_format($total, 2) . ' | ' . vars('diff_caps') . ': ' . number_format($diff, 2) . '</div></div>';
//
//                echo '<div class="mb-3 row"><label for="submit_comment_' . $usr['user_id'] . '" class="col-sm-4 control-label">' . vars('deviation_justification') . '</label>';
//                echo '<div class="col-sm-8">';
//                if (empty($usr['submit_comment']) or strlen((string) $usr['submit_comment']) == 0) {
//                    echo '-';
//                } else {
//                    echo '<p>' . nl2br((string) $usr['submit_comment']) . '</p>';
//                }
//                echo '</div></div>';
//                echo '<div class="page-break"></div>';
//            }
//
//            echo '<div class="d-print-none"><br /><br /><br /></div>';
//            echo '<div class="d-print-none"><a href="' . $url_lang . $file_url . '" class="btn btn-primary">' . vars('back') . '</a></div>';
//            require_once($url_ftp . 'templates/bottom.php');
//
//        } elseif ($request['post']['type'] == 'xlsx') {
//            // Handle XLSX export
//
//            $alphabet = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z'];
//            $spreadsheet = new Spreadsheet();
//            $count_user = 0;
//
//            while ($usr = $req_usr->fetch_assoc()) {
//                // Create a new sheet for each user
//                if ($count_user > 0) {
//                    $spreadsheet->createSheet();
//                }
//                $spreadsheet->setActiveSheetIndex($count_user);
//                $spreadsheet->getActiveSheet()->setTitle('Lehrdeputate ' . $usr['lastname']);
//                $count_user++;
//
//                $spreadsheet->getActiveSheet()
//                    ->setCellValue('A2', 'An den')
//                    ->setCellValue('A3', $config['school_name'])
//                    ->setCellValue('A4', 'der Technischen Universität München')
//                    ->setCellValue('D1', $round[$request['post']['round_select']])
//                    ->setCellValue('D2', $usr['firstname'] . ' ' . $usr['lastname'])
//                    ->setCellValue('D3', $usr['bezeichnung'])
//                    ->setCellValue('D4', 'Lehrverpflichtung: ' . $usr['lehrverpflichtung'] . ' SWS')
//                    ->setCellValue('A6', 'Veranstaltungen')
//                    ->setCellValue('A7', "1. Veranstaltung\n2. Art der Veranstaltung\n3. interdisziplinär\n4. nach StPl vorg. Veranstaltung")
//                    ->setCellValue('B7', 'SWS')
//                    ->setCellValue('C7', 'Block')
//                    ->setCellValue('D7', 'Lehrende')
//                    ->setCellValue('E7', 'Teilnehmer')
//                    ->setCellValue('F7', 'Faktor')
//                    ->setCellValue('G7', 'LUVF')
//                    ->setCellValue('H7', 'Bemerkung');
//                $spreadsheet->getActiveSheet()->getStyle('A7')->getAlignment()->setWrapText(true);
//
//                // Continue with event processing for the XLSX
//                $lvquery = "SELECT v.title, v.id, v.type, v.interdisciplinary, v.sto_vorgesehen, v.sws, v.block, v.teilnehmer, l.percentage, v.comments
//                            FROM lehrdeputat__veranstaltungen as v
//                            JOIN lehrdeputat__lv_user as l ON v.id=l.lv_id
//                            WHERE v.active AND l.active AND v.lehrstuhl_id='" . $userdata['org'] . "'
//                            AND v.round_id='" . $usr['round_id'] . "'
//                            AND l.user_id='" . $usr['user_id'] . "'";
//                $req_lv = $db->query($lvquery);
//
//                $n = 8;
//                $sum_lv = 0;
//
//                while ($deputat_va = $req_lv->fetch_assoc()) {
//                    $lvuserquery = "SELECT u.firstname, u.lastname, l.percentage FROM lehrdeputat__lv_user as l
//                                    JOIN user as u ON u.id=l.user_id
//                                    WHERE l.lv_id='" . $deputat_va['id'] . "' AND l.active";
//                    $lv_depusr = $db->query($lvuserquery);
//
//                    $calc_sws = $lv_category[$deputat_va['type']]['faktor'] * $deputat_va['percentage'] * $deputat_va['sws'];
//                    $doz_string = "";
//                    while ($depusr = $lv_depusr->fetch_assoc()) {
//                        $perc = $depusr['percentage'] * 100;
//                        if (!empty($doz_string)) {
//                            $doz_string .= "\n";
//                        }
//                        $doz_string .= $depusr['firstname'] . ' ' . $depusr['lastname'] . ' (' . $perc . "%)";
//                    }
//
//                    $spreadsheet->getActiveSheet()
//                        ->setCellValue('A' . $n, "1. " . $deputat_va['title'] . "\n2. " . $lv_category[$deputat_va['type']]['art'] . "\n3. " . $yesno[$deputat_va['interdisciplinary']] . "\n4." . $yesno[$deputat_va['sto_vorgesehen']])
//                        ->setCellValue('B' . $n, $deputat_va['sws'])
//                        ->setCellValue('C' . $n, $yesno[$deputat_va['block']])
//                        ->setCellValue('D' . $n, $doz_string)
//                        ->setCellValue('E' . $n, $deputat_va['teilnehmer'])
//                        ->setCellValue('F' . $n, $lv_category[$deputat_va['type']]['faktor'])
//                        ->setCellValue('G' . $n, number_format($calc_sws, 2))
//                        ->setCellValue('H' . $n, $deputat_va['comments']);
//                    $spreadsheet->getActiveSheet()->getStyle('A' . $n)->getAlignment()->setWrapText(true);
//                    $spreadsheet->getActiveSheet()->getStyle('D' . $n)->getAlignment()->setWrapText(true);
//
//                    $sum_lv = $sum_lv + $calc_sws;
//                    $n++;
//                }
//
//                // Add total for events
//                $spreadsheet->getActiveSheet()
//                    ->setCellValue('A' . $n, 'SUMME')
//                    ->setCellValue('G' . $n, number_format($sum_lv, 2));
//
//                // Handle theses and add them to the sheet
//                $abquery = "SELECT * FROM lehrdeputat__arbeiten as a
//                            WHERE a.active AND a.lehrstuhl_id='" . $userdata['org'] . "'
//                            AND a.round_id='" . $usr['round_id'] . "'
//                            AND a.user_id='" . $usr['user_id'] . "'";
//                $req_ab = $db->query($abquery);
//
//                $calcab_query = "SELECT SUM(c.faktor) as anrechenbar FROM lehrdeputat__arbeiten AS a
//                                 JOIN lehrdeputat__sa_category AS c ON a.sa_category=c.id
//                                 WHERE a.active AND a.round_id='" . $usr['round_id'] . "'
//                                 AND a.user_id='" . $usr['user_id'] . "'
//                                 AND a.lehrstuhl_id='" . $userdata['org'] . "'
//                                 GROUP BY a.user_id";
//                $calc_ab = $db->query($calcab_query)->fetch_assoc();
//                $calc_ab_anrechenbar = $calc_ab['anrechenbar'] ?? 0;
//                if ($calc_ab_anrechenbar > 2) {
//                    $calc_ab_anrechenbar = 2;
//                }
//
//                $n += 2;
//                $spreadsheet->getActiveSheet()->setCellValue('A' . $n, 'Abschlussarbeiten');
//                $n++;
//
//                $spreadsheet->getActiveSheet()
//                    ->setCellValue('A' . $n, 'Student')
//                    ->setCellValue('B' . $n, 'SWS');
//                $n++;
//                $sum_ab = 0;
//
//                while ($deputat_ab = $req_ab->fetch_assoc()) {
//                    $spreadsheet->getActiveSheet()
//                        ->setCellValue('A' . $n, $deputat_ab['firstname'] . ' ' . $deputat_ab['lastname'] . ' (' . $deputat_ab['matrikel'] . '), ' . $ab_cat[$deputat_ab['sa_category']]['art'])
//                        ->setCellValue('B' . $n, $ab_cat[$deputat_ab['sa_category']]['faktor']);
//
//                    $n++;
//                    $sum_ab += $ab_cat[$deputat_ab['sa_category']]['faktor'];
//                }
//
//                // Total SWS and deviation
//                $total = $calc_ab_anrechenbar + $sum_lv;
//                $diff = $total - $usr['lehrverpflichtung'];
//
//                $spreadsheet->getActiveSheet()
//                    ->setCellValue('A' . $n, 'SUMME')
//                    ->setCellValue('B' . $n, number_format($calc_ab_anrechenbar, 2));
//                $n += 2;
//
//                $spreadsheet->getActiveSheet()
//                    ->setCellValue('A' . $n, 'Summe der Lehrveranstaltungsstunden')
//                    ->setCellValue('B' . $n, number_format($total, 2));
//                $n++;
//                $spreadsheet->getActiveSheet()
//                    ->setCellValue('A' . $n, 'Abweichung von der festgesetzten Verpflichtung')
//                    ->setCellValue('B' . $n, number_format($diff, 2));
//                $n++;
//                $spreadsheet->getActiveSheet()
//                    ->setCellValue('A' . $n, 'Begründung für eine Abweichung von der festgesetzten Lehrverpflichtung')
//                    ->setCellValue('D' . $n, $usr['submit_comment']);
//
//                // Mark submission status
//                $n += 2;
//                $submitstring = ($usr['submitted'] == 1) ? vars('tl_submitted') : vars('tl_not_submitted');
//                $spreadsheet->getActiveSheet()->setCellValue('A' . $n, $submitstring);
//
//                $n++;
//                $confirmstring = ($usr['approved'] == 1) ? vars('tl_digitally_confirmed') : vars('tl_not_confirmed');
//                $spreadsheet->getActiveSheet()->setCellValue('A' . $n, $confirmstring);
//
//                foreach (range('A', 'H') as $columnID) {
//                    $spreadsheet->getActiveSheet()->getColumnDimension($columnID)->setAutoSize(true);
//                }
//            }
//
//            // Set the first sheet as active and download the XLSX
//            $spreadsheet->setActiveSheetIndex(0);
//            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
//            header('Content-Disposition: attachment;filename="Lehrdeputate.xlsx"');
//            header('Cache-Control: max-age=0');
//            $writer = new Xlsx($spreadsheet);
//            $writer->save('php://output');
//            exit();
//        } else {
//            unset($request['post']['export']);
//            $request['sess']['error'] = 'Bitte Export-Art auswählen!';
//        }
//    }
//}
//
//if (!isset($request['post']['export'])) {
//    require_once($url_ftp.'templates/top.php');
//
//    echo content(201);
//
//    echo '<br>';
//    echo '<ul class="nav nav-tabs" role="tablist">';
//    echo '<li class="nav-item"><a class="nav-link amenu" href="'.$url_lang.'Lehrdeputate/Freigabe/Uebermittlung">'.vars('uebermittlung').'</a></li>';
//    echo '<li class="nav-item"><a class="nav-link amenu" href="'.$url_lang.'Lehrdeputate/Freigabe/Bestaetigung">'.vars('bestaetigung').'</a></li>';
//    echo '<li class="nav-item"><a class="nav-link active amenu" href="'.$url_lang.$file_url.'">Export</a></li>';
//    echo '</ul>';
//
//    echo '<p></p> <br>';
//    $ld_export = new PolyForm();
//    $ld_export->initialize('', 'export');
//    $ld_export->add(new Select('round_select', $round_forms));
//    $ld_export->add(new Select('type', $type_options));
//    $ld_export->transact('Export');
//
//    require_once($url_ftp.'templates/bottom.php');
//}
