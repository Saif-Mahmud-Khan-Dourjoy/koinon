<?php

//
//global $db, $url_ftp,$request;
//const koinon_cms = true;
//
//$access	=	4;
//$rights = 3;
//require_once('includes/global.php');
//
//$filename	=	'deputat_export';
//$dir		=	'lst_deputat';
//$subdir		=	'mgmt_deputat';
//$file_url	=	'Lehrdeputate/Export/';
//
//use App\model\lehrdeputat\LehrdeputatExportModel;
//use App\view\lehrdeputat\LehrdeputatExportView;
//use App\controller\lehrdeputat\LehrdeputatExportController;
//
//require_once('lehrdeputat/model/LehrdeputatExportModel.php');
//require_once('lehrdeputat/view/LehrdeputatExportView.php');
//require_once('lehrdeputat/controller/LehrdeputatExportController.php');
//
//
//$view = new LehrdeputatExportView();
//$model = new LehrdeputatExportModel($db);
//$controller = new LehrdeputatExportController($model, $view, $request);
//
//$controller->handleRequest($request);

//use PhpOffice\PhpSpreadsheet\Spreadsheet;
//use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
//use PhpOffice\PhpSpreadsheet\IOFactory;
//use PhpOffice\PhpSpreadsheet\Style\Border;
//use PhpOffice\PhpSpreadsheet\Style\Fill;
//
///* SELECT ROUND */
//$round_query = "SELECT r.id, r.name, r.sorted_name, r.timelimit FROM lehrdeputat__round r WHERE r.active ORDER BY r.timelimit DESC LIMIT 6";
//$round_req  = $db->query($round_query);
//$round_max['value'] = 0;
//$round_max['id']    = 0;
//$round_forms = [];
//while ($round_tmp  = $round_req->fetch_assoc()) {
//    $round[$round_tmp['id']]['name']  = $round_tmp['name'];
//    $round[$round_tmp['id']]['sorted_name'] = $round_tmp['sorted_name'];
//    $round_forms[$round_tmp['id']] = $round_tmp['name'];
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
//}
//
//
//
//if (isset($request['post']['export'])) {
//    $round_select = '';
//    $exp_title = '';
//    $num_cells = 2;
//    if (!isset($request['post']['round_id'])) {
//        unset($request['post']['export']);
//        $request['sess']['error'] = vars('enter_valid_data');
//    } else {
//        foreach ($request['post']['round_id'] as $rid) {
//            if (!empty($round_select)) {
//                $round_select .= ', ';
//                $exp_title .= '-';
//            }
//            $round_select .= $rid;
//            $exp_title .= $round[$rid]['sorted_name'];
//            $num_cells = $num_cells + 6;
//        }
//
//        $deputat_query = "SELECT l.id, ll.id as lid, l.round_id, l.submit_comment, u.id as userid, u.firstname, u.lastname, ll.shortname, l.amtsbezeichnung_id, a.bezeichnung, l.lehrverpflichtung, l.submit_lv, l.submit_ab, d.title_short
//                                        FROM lehrdeputat__user l
//                                        JOIN user u ON l.user_id=u.id
//                                        JOIN lehrstuhl ll ON l.lehrstuhl_id=ll.id
//                                        JOIN department d ON ll.department=d.id
//                                        LEFT JOIN lehrdeputat__amtsbezeichnung a ON l.amtsbezeichnung_id = a.id
//                                        WHERE l.active AND l.round_id IN(".$round_select.") AND l.submitted
//                                        ORDER BY ll.lrz ASC";
//        $deputat_req = $db->query($deputat_query);
//        $deputat_ex = [];
//        $akkum_list = [];
//
//        $amtsbezeichnung_req = $db->query("SELECT id FROM lehrdeputat__amtsbezeichnung WHERE active");
//        while ($i = $amtsbezeichnung_req->fetch_assoc()) {
//            $akkum_list['verpflichtung'][$i['id']] = 0;
//            $akkum_list['erbracht'][$i['id']] = 0;
//            $akkum_list['diff_pos'][$i['id']] = 0;
//            $akkum_list['diff_neg'][$i['id']] = 0;
//        }
//
//        while ($deputat = $deputat_req->fetch_assoc()) {
//            $deputat['submit_ab'] ??= 0;
//            $deputat['submit_lv'] ??= 0;
//            $erbracht = $deputat['submit_lv'] + $deputat['submit_ab'];
//            $diff = $erbracht - $deputat['lehrverpflichtung'];
//
//            $akkum_list['verpflichtung'][$deputat['amtsbezeichnung_id']] += $deputat['lehrverpflichtung'];
//            $akkum_list['erbracht'][$deputat['amtsbezeichnung_id']] += $erbracht;
//            $akkum_list['diff_pos'][$deputat['amtsbezeichnung_id']] = ($diff > 0) ? $akkum_list['diff_pos'][$deputat['amtsbezeichnung_id']] += $diff : $diff;
//            $akkum_list['diff_neg'][$deputat['amtsbezeichnung_id']] = ($diff < 0) ? $akkum_list['diff_neg'][$deputat['amtsbezeichnung_id']] += $diff : $diff;
//
//            $deputat_ex[$deputat['lid']]['name'] = $deputat['shortname'];
//            $deputat_ex[$deputat['lid']]['user'][$deputat['userid']]['firstname'] = $deputat['firstname'];
//            $deputat_ex[$deputat['lid']]['user'][$deputat['userid']]['lastname'] = $deputat['lastname'];
//            $deputat_ex[$deputat['lid']]['user'][$deputat['userid']]['department'] = $deputat['title_short'];
//            $deputat_ex[$deputat['lid']]['user'][$deputat['userid']]['amtsbezeichnung_id'] = $deputat['amtsbezeichnung_id'];
//            $deputat_ex[$deputat['lid']]['user'][$deputat['userid']]['bezeichnung'] = $deputat['bezeichnung'];
//            $deputat_ex[$deputat['lid']]['user'][$deputat['userid']]['round'][$deputat['round_id']]['verpflichtung'] = $deputat['lehrverpflichtung'];
//            $deputat_ex[$deputat['lid']]['user'][$deputat['userid']]['round'][$deputat['round_id']]['erbracht'] = round($erbracht, 2);
//            $deputat_ex[$deputat['lid']]['user'][$deputat['userid']]['round'][$deputat['round_id']]['erbracht_abschlussarbeiten'] = round($deputat['submit_ab'], 2);
//            $deputat_ex[$deputat['lid']]['user'][$deputat['userid']]['round'][$deputat['round_id']]['erbracht_kurse'] = round($deputat['submit_lv'], 2);
//            $deputat_ex[$deputat['lid']]['user'][$deputat['userid']]['round'][$deputat['round_id']]['diff'] = round($diff, 2);
//            $deputat_ex[$deputat['lid']]['user'][$deputat['userid']]['round'][$deputat['round_id']]['comment'] = $deputat['submit_comment'];
//
//        }
//
//
//        $spreadsheet = new Spreadsheet();
//        $sheet = $spreadsheet->getActiveSheet();
//        $spreadsheet->getProperties()->setCreator("Alex Braun")
//                             ->setLastModifiedBy("ED Portal der TU München")
//                             ->setTitle("Lehrdeputate - ".$exp_title)
//                             ->setSubject("Lehrdeputate - ".$exp_title)
//                             ->setDescription("Exportierte Lehrdeputate aus dem ED-Portal.")
//                             ->setKeywords("lehrdeputat, ed, ED portal, ".$exp_title)
//                             ->setCategory("lehrdeputat");
//
//        $spreadsheet->setActiveSheetIndex(0);
//
//        function generateColumnRange($start, $end)
//        {
//            $columns = [];
//            $startLength = strlen((string) $start);
//            $endLength = strlen((string) $end);
//
//            // Generate single-letter columns if the start is a single letter
//            if ($startLength === 1) {
//                for ($i = ord($start); $i <= ord('Z'); $i++) {
//                    $columns[] = chr($i);
//                    if (chr($i) === $end) {
//                        return $columns;
//                    }
//                }
//                $start = 'A';
//            }
//
//            // Generate double-letter columns
//            for ($i = ord($start[0]); $i <= ord($end[0]); $i++) {
//                for ($j = ord($startLength === 2 ? $start[1] : 'A'); $j <= ord('Z'); $j++) {
//                    $columns[] = chr($i) . chr($j);
//                    if (chr($i) . chr($j) === $end) {
//                        return $columns;
//                    }
//                }
//            }
//            return $columns;
//        }
//
//        $rangeList = generateColumnRange('A', 'ZZ');
//        $alphabet   = $rangeList;
//        $num_cells = min($num_cells + 3, count($alphabet) - 1);
//        $final_cell = $alphabet[$num_cells];
//        $spreadsheet->getActiveSheet()->getStyle('A1:'.$final_cell.'1')->applyFromArray(
//            ['fill' 	=> ['type'		=> Fill::FILL_SOLID, 'color'		=> ['argb' => 'EDEDED']], 'borders' => ['bottom'	=> ['borderStyle' => Border::BORDER_MEDIUM]]]
//        );
//        $spreadsheet->getActiveSheet()
//                    ->setCellValue('A1', 'Lehrstuhl')
//                    ->setCellValue('B1', 'Department')
//                    ->setCellValue('C1', 'Vorname')
//                    ->setCellValue('D1', 'Nachname')
//                    ->setCellValue('E1', 'Amtsbezeichnung');
//        $act_cell = 5;
//        foreach ($request['post']['round_id'] as $rid) {
//            if ($act_cell + 3 >= count($alphabet)) {
//                // If the next set of cells would exceed the alphabet array, break out of the loop
//                break;
//            }
//            //            var_dump($act_cell);
//            $act_cell1 = $act_cell;
//            $act_cell2 = $act_cell1 + 1;
//            $act_cell3 = $act_cell2 + 1;
//            $act_cell4 = $act_cell3 + 1;
//            $act_cell5 = $act_cell4 + 1;
//            $act_cell6  = $act_cell5 + 1;
//            $act_cell = $act_cell + 6;
//            $spreadsheet->getActiveSheet()
//                    ->setCellValue($alphabet[$act_cell1].'1', $round[$rid]['name'])
//                    ->setCellValue($alphabet[$act_cell1].'2', 'Verpflichtung')
//                    ->setCellValue($alphabet[$act_cell2].'2', 'Erbracht. Abschlussarbeiten')
//                    ->setCellValue($alphabet[$act_cell3].'2', 'Erbracht. Kurse')
//                    ->setCellValue($alphabet[$act_cell4].'2', 'Erbracht')
//                    ->setCellValue($alphabet[$act_cell5].'2', 'Differenz')
//                    ->setCellValue($alphabet[$act_cell6].'2', 'Kommentar');
//        }
//
//        $spreadsheet->getActiveSheet()->getStyle('A1:'.$final_cell.'1')->getFont()->setBold(true);
//        $spreadsheet->getActiveSheet()->setTitle('Lehrdeputate Übersicht');
//
//        $i = 3;
//        foreach ($deputat_ex as $dep) {
//            $sum = 0;
//            foreach ($dep['user'] as $user) {
//                //            below is important to decode the department name as single decode wasnt able produce output in spreeadsheet
//                $dep_name = html_entity_decode((string) $dep['name'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
//                $spreadsheet->getActiveSheet()
//                    ->setCellValue('A'.$i, htmlspecialchars_decode((string) $dep_name))
//                    ->setCellValue('B'.$i, htmlspecialchars_decode((string) $user['department']))
//                    ->setCellValue('C'.$i, $user['firstname'])
//                    ->setCellValue('D'.$i, $user['lastname'])
//                    ->setCellValue('E'.$i, $user['bezeichnung']);
//
//                $act_cell = 5;
//                foreach ($request['post']['round_id'] as $rid) {
//                    if ($act_cell + 3 >= count($alphabet)) {
//                        // If the next set of cells would exceed the alphabet array, break out of the loop
//                        break;
//                    }
//                    $act_cell1 = $act_cell;
//                    $act_cell2 = $act_cell1 + 1;
//                    $act_cell3 = $act_cell2 + 1;
//                    $act_cell4 = $act_cell3 + 1;
//                    $act_cell5 = $act_cell4 + 1;
//                    $act_cell6  = $act_cell5 + 1;
//                    $act_cell = $act_cell + 6;
//
//                    $user['round'][$rid]['verpflichtung'] ??= '';
//                    $user['round'][$rid]['erbracht_abschlussarbeiten'] ??= '';
//                    $user['round'][$rid]['erbracht_kurse'] ??= '';
//                    $user['round'][$rid]['erbracht'] ??= '';
//                    $user['round'][$rid]['diff'] ??= '';
//                    $user['round'][$rid]['comment'] ??= '';
//
//                    $spreadsheet->getActiveSheet()
//                        ->setCellValue($alphabet[$act_cell1].$i, $user['round'][$rid]['verpflichtung'])
//                        ->setCellValue($alphabet[$act_cell2].$i, $user['round'][$rid]['erbracht_abschlussarbeiten'])
//                        ->setCellValue($alphabet[$act_cell3].$i, $user['round'][$rid]['erbracht_kurse'])
//                        ->setCellValue($alphabet[$act_cell4].$i, $user['round'][$rid]['erbracht'])
//                        ->setCellValue($alphabet[$act_cell5].$i, $user['round'][$rid]['diff'])
//                        ->setCellValue($alphabet[$act_cell6].$i, $user['round'][$rid]['comment']);
//                }
//                $i++;
//            }
//        }
//
//        function trimSheetTitle($title)
//        {
//            return substr((string) $title, 0, 31);
//        }
//
//        # EXPORT FOR HR1
//        $sheet_iterator = 1;
//        foreach ($request['post']['round_id'] as $rid) {
//            $spreadsheet->createSheet();
//            $spreadsheet->setActiveSheetIndex($sheet_iterator);
//            $sheet_iterator++;
//
//            // Ensure the title does not exceed 31 characters
//            $sheetTitle = 'Lehrdeputate ' . $round[$rid]['sorted_name'];
//            $sheetTitle = trimSheetTitle($sheetTitle);
//
//            $spreadsheet->getActiveSheet()->setTitle($sheetTitle);
//            $spreadsheet->getActiveSheet()
//                ->setCellValue('A1', 'Berichtspflicht gemäß § 8 Lehrverpflichtungsverordung (LUFV) für das ' . $round[$rid]['name'])
//                ->setCellValue('A2', 'Gewährte Lehrverpflichtungsermäßigungen gemäß § 7 LUFV')
//                ->setCellValue('A3', 'Universität:')
//                ->setCellValue('A4', 'School:')
//                ->setCellValue('A5', 'Semester:')
//                ->setCellValue('A10', 'Personalkategorie')
//                ->setCellValue('A11', '1')
//                ->setCellValue('A12', 'Professoren')
//                ->setCellValue('A13', 'Lehrprofessuren')
//                ->setCellValue('A14', 'Juniorprofessuren')
//                ->setCellValue('A15', 'Akademische Oberräte im Beamtenverhältnis auf Zeit')
//                ->setCellValue('A16', 'Akademische Räte im Beamtenverhältnis auf Zeit')
//                ->setCellValue('A17', 'Wissenschaftliche Mitarbeiter im Beamtenverhältnis')
//                ->setCellValue('A18', 'Lehrkräfte für besondere Aufgaben')
//                ->setCellValue('A19', 'Angestellte')
//                ->setCellValue('B12', $akkum_list['verpflichtung'][1])
//                ->setCellValue('B13', 'N/A')
//                ->setCellValue('B14', 'N/A')
//                ->setCellValue('B15', $akkum_list['verpflichtung'][2])
//                ->setCellValue('B16', $akkum_list['verpflichtung'][3])
//                ->setCellValue('B17', $akkum_list['verpflichtung'][4])
//                ->setCellValue('B18', $akkum_list['verpflichtung'][5])
//                ->setCellValue('B19', $akkum_list['verpflichtung'][6]);
//            $spreadsheet->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
//        }
//
//        $spreadsheet->setActiveSheetIndex(0);
//        //         setting width of colums as per data
//        foreach (generateColumnRange('A', $final_cell) as $columnID) {
//            $spreadsheet->getActiveSheet()->getColumnDimension($columnID)->setAutoSize(true);
//        }
//        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
//        header('Content-Disposition: attachment;filename="lehrdeputate_'.$exp_title.'.xlsx"');
//        header('Cache-Control: max-age=0');
//        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
//        $writer->save('php://output');
//        exit();
//    }
//}
//
//if (!isset($request['post']['export'])) {
//    require_once($url_ftp.'templates/top.php');
//    echo content(62);
//    $ld_export = new PolyForm();
//    $ld_export->initialize('', 'export');
//    $ld_export->add((new MultiCheckbox('round_id', $round_forms)));
//    $ld_export->transact('Export');
//    require_once($url_ftp.'templates/bottom.php');
//}
