<?php
//global $db, $url_lang, $userdata, $time, $request;
//
//use koinon\lehrdeputat\model\LehrdeputatApplicationRound;
//
//const koinon_cms = true;
//
//$access	= 4;
//$rights = 3;
//require_once('includes/global.php');
//
//$filename	=	'lehrdeputat_antragsrunden';
//$dir		=	'lst_deputat';
//$subdir		=	'mgmt_deputat';
//$file_url	=	'Lehrdeputate/Antragsrunden/';
//
//use App\model\lehrdeputat\LehrdeputatAntragsrundenModel;
//use App\view\lehrdeputat\LehrdeputatAntragsrundenView;
//use App\controller\lehrdeputat\LehrdeputatAntragsrundenController;
//
//require_once('lehrdeputat/model/LehrdeputatAntragsrundenModel.php');
//require_once('lehrdeputat/view/LehrdeputatAntragsrundenView.php');
//require_once('lehrdeputat/controller/LehrdeputatAntragsrundenController.php');
//
//$model = new LehrdeputatAntragsrundenModel($db);
//$view = new LehrdeputatAntragsrundenView();
//$controller = new LehrdeputatAntragsrundenController($model, $view);
//
//$controller->handleRequest($request);




# Lehrveranstaltungen (map category to veranstaltungen type, e.g. SE = type 3)
//$req_lv_cat	= $db->query("SELECT * FROM lehrdeputat__lv_category WHERE active");
//$lv_cat_plain[0] = vars('preselect_option');
//$lv_category = [];
//while ($lv_cat_tmp	= $req_lv_cat->fetch_assoc()) {
//    $lv_category[$lv_cat_tmp['id']]['id']		= $lv_cat_tmp['id'];
//    $lv_category[$lv_cat_tmp['id']]['art']	= $lv_cat_tmp['art'];
//    $lv_category[$lv_cat_tmp['id']]['faktor']	= $lv_cat_tmp['faktor'];
//    $lv_category[$lv_cat_tmp['id']]['dauer_type']	= $lv_cat_tmp['dauer_type'];
//    $lv_cat_plain[$lv_cat_tmp['id']] = $lv_cat_tmp['art'];
//    $to_cats = explode(',', (string) $lv_cat_tmp['tumonline_short']);
//    foreach ($to_cats as $tocat) {
//        $lv_cat_to[$tocat] = $lv_cat_tmp['id'];
//    }
//}
//
//$req_ab_cat	= $db->query("SELECT * FROM lehrdeputat__sa_category WHERE active");
//$ab_cat_options[-1] = vars('preselect_option');
//while ($ab_cat_tmp = $req_ab_cat->fetch_assoc()) {
//    $ab_cat[$ab_cat_tmp['id']]['id']	= $ab_cat_tmp['id'];
//    $ab_cat[$ab_cat_tmp['id']]['art']	= $ab_cat_tmp['art'];
//    $ab_cat[$ab_cat_tmp['id']]['faktor']	= $ab_cat_tmp['faktor'];
//    $ab_cat[$ab_cat_tmp['id']]['is_unique']	= $ab_cat_tmp['is_unique'];
//
//    $ab_cat_options[$ab_cat_tmp['id']] = $ab_cat_tmp['art'].' ('.$ab_cat_tmp['faktor'].' SWS)';
//}
//
//
//$req_sem = $db->query("SELECT * FROM semester WHERE active ORDER BY startdate DESC");
//$mySemester = [];
//$select_sem[0] = vars('preselect_option');
//while ($semtmp = $req_sem->fetch_assoc()) {
//    $mySemester[$semtmp['semesterid']]['title'] = $semtmp['title'];
//    $mySemester[$semtmp['semesterid']]['tumonline_short'] = $semtmp['tumonline_short'];
//    $mySemester[$semtmp['semesterid']]['startdate'] = new DateTime($semtmp['startdate']);
//    $mySemester[$semtmp['semesterid']]['enddate'] = new DateTime($semtmp['enddate']);
//    $mySemester[$semtmp['semesterid']]['tumonline_s'] = $semtmp['tumonline_semester'];
//    # for selections
//    $select_sem[$semtmp['semesterid']] = $semtmp['title'];
//}



/*DELETE PROP ROUND */
//if (isset($request['get']['del'])) {
//
//    $prop_round_query = $db->query("SELECT * FROM lehrdeputat__round WHERE id='".$request['db']['del']."'");
//    $prop_round	=	$prop_round_query->fetch_assoc();
//
//    $la_del = new PolyForm();
//    $la_del->initialize($url_lang.$file_url.'del/'.$request['get']['del'], 'deleted');
//    echo content(53);
//    echo '<h2>'.vars('delete_prop_round').'</h2>';
//    $la_del->transact(vars('del_app_round'), $url_lang.$file_url);
//
//    if ($la_del->isFilled()) {
//        $db->query("UPDATE lehrdeputat__round SET active=0 WHERE id='" . $request['get']['del'] . "'");
//        $_SESSION['success'] = vars('prop_round_deleted');
//        redirect($url_lang . $file_url);
//    }
//}

/*ADD PROP ROUND */
//if (isset($request['get']['add'])) {
//
//
//    $text_field_validation = fn ($value) => (empty($value) || strlen((string)$value) > 255) ? vars('enter_valid_data') : 0;
//
//    $date_end_validation = function ($value) {
//        global $request;
//
//        $valueDate = DateTime::createFromFormat('d.m.Y', date('d.m.Y', strtotime((string) $value)));
//        $startDate = DateTime::createFromFormat('d.m.Y', date('d.m.Y', strtotime((string) $request['post']['date_start_round'])));
//
//        if (!$valueDate || !$startDate) {
//            return vars('enter_valid_data'); // Invalid date format
//        }
//        return ($valueDate < $startDate) ? vars('enter_valid_data') : 0;
//    };
//
//    $date_validation = function ($value) {
//        return (empty($value)) ? vars('enter_valid_data') : 0;
//    };
//
//    $la_add = new PolyForm();
//    $la_add->initialize($url_lang.$file_url.'add', 'added');
//    echo content(55);
//    echo '<h2>'.vars('create_prop_round').'</h2>';
//    $la_add->add((new Select('predefined_semester', $select_sem)));
//    $la_add->add((new InputValidation('semester'))->setValidation($text_field_validation));
//    $la_add->add((new InputValidation('sort_name'))->setValidation($text_field_validation));
//    $la_add->add((new DateInput('date_start_round'))->setValidation($date_validation)->setHelpText(vars('round_start_text')));
//    $la_add->add((new DateInput('date_end_round'))->setValidation($date_end_validation));
//    $la_add->transact(vars('create_prop_round'), $url_lang.$file_url);
//
//    if ($la_add->isFilled()) {
//        $round_start	= explode('.', (string) $request['db']['date_start_round']);
//        if (count($round_start) != 3) {
//            $round_start_tmp = explode('-', (string) $request['db']['date_start_round']);
//            $round_start[0] = $round_start_tmp[2];
//            $round_start[1] = $round_start_tmp[1];
//            $round_start[2] = $round_start_tmp[0];
//        }
//        $round_start_ts = mktime(00, 00, 01, $round_start[1], $round_start[0], $round_start[2]);
//
//        $round_limit	= explode('.', (string) $request['db']['date_end_round']);
//        if (count($round_limit) != 3) {
//            $round_limit_tmp = explode('-', (string) $request['db']['date_end_round']);
//            $round_limit[0] = $round_limit_tmp[2];
//            $round_limit[1] = $round_limit_tmp[1];
//            $round_limit[2] = $round_limit_tmp[0];
//        }
//        $round_limit_ts = mktime(23, 59, 59, $round_limit[1], $round_limit[0], $round_limit[2]);
//
//        $request['db']['sort_name'] = preg_replace('/[^A-Za-z0-9\-]/', '', (string) $request['db']['sort_name']);
//
//        // add new application round
//        $query = "INSERT INTO lehrdeputat__round
//                        SET
//			    semesterid = '".$request['db']['predefined_semester']."',
//				name='".$request['db']['semester']."',
//				sorted_name='".$request['db']['sort_name']."',
//				active=1,
//				timelimit='".$round_limit_ts."',
//				timestarting ='".$round_start_ts."'";
//        $db->query($query);
//
//        $inserted_round_id = $db->insert_id;
//        $round_result = $db->execute_query("SELECT * FROM lehrdeputat__round WHERE id=?", [$inserted_round_id]);
//        $round = LehrdeputatApplicationRound::fromRow($round_result->fetch_assoc());
//        assert($round != null);
//        if ($round->shouldStart()) {
//            $round->start();
//        }
//        $_SESSION['success'] = vars('prop_round_added');
//        redirect($url_lang.$file_url);
//    }
//}

/* EDIT PROP ROUND */
//
//if (isset($request['get']['edit'])) {
//
//    $prop_data	= $db->query("SELECT * FROM lehrdeputat__round WHERE id='".$request['get']['edit']."' AND active");
//    $check			= $prop_data->num_rows;
//    if ($check == 1) {
//
//        $prop_round	= $prop_data->fetch_assoc();
//
//        $text_field_validation = fn ($value) => (empty($value) || strlen((string)$value) > 255) ? vars('enter_valid_data') : 0;
//
//        $date_end_validation = function ($value) {
//            global $request;
//
//            $valueDate = DateTime::createFromFormat('d.m.Y', date('d.m.Y', strtotime((string) $value)));
//            $startDate = DateTime::createFromFormat('d.m.Y', date('d.m.Y', strtotime((string) $request['post']['date_start_round'])));
//
//            if (!$valueDate || !$startDate) {
//                return vars('enter_valid_data'); // Invalid date format
//            }
//            return ($valueDate < $startDate) ? vars('enter_valid_data') : 0;
//        };
//
//        $date_validation = function ($value) {
//            global $request;
//            return (empty($value)) ? vars('enter_valid_data') : 0;
//        };
//
//        $date_start = date('d.m.Y', $prop_round['timestarting']);
//        $date_end = date('d.m.Y', $prop_round['timelimit']);
//
//        $ld_edit = new PolyForm();
//        $ld_edit->initialize($url_lang . $file_url . 'edit/' . $prop_round['id'], 'edited');
//        echo content(55);
//        echo '<h2>' . vars('edit_prop_round') . '</h2>';
//
//        if (strtotime($date_start) < strtotime('tomorrow midnight') - 1) {
//            $ld_edit->input_fixed(vars('predefined_semester'), $prop_round['semesterid'], 'predefined_semester', $select_sem[$prop_round['semesterid']]);
//        } else {
//            $ld_edit->add((new Select('predefined_semester', $select_sem))->setDefaultValue($prop_round['semesterid']));
//        }
//        $ld_edit->add((new InputValidation('semester'))->setValidation($text_field_validation)->setDefaultValue($prop_round['name']));
//        $ld_edit->add((new InputValidation('sort_name'))->setValidation($text_field_validation)->setDefaultValue($prop_round['sorted_name']));
//
//        if (strtotime($date_start) < strtotime('tomorrow midnight') - 1) {
//            $ld_edit->input_fixed(vars('date_start_round'), $date_start, 'date_start_round', null, vars('ld_round_start_date_cannot_be_modified'));
//        } else {
//            $ld_edit->add((new DateInput('date_start_round'))->setValidation($date_validation)->setDefaultValue($date_start)->setHelpText(vars('round_start_text')));
//        }
//
//        $ld_edit->add((new DateInput('date_end_round'))->setValidation($date_end_validation)->setDefaultValue($date_end));
//        $ld_edit->transact(vars('edit_prop_round'), $url_lang.$file_url);
//
//        if ($ld_edit->isFilled()) {
//            $round_start	= explode('.', (string) $request['db']['date_start_round']);
//            if (count($round_start) != 3) {
//                $round_start_tmp = explode('-', (string) $request['db']['date_start_round']);
//                $round_start[0] = $round_start_tmp[2];
//                $round_start[1] = $round_start_tmp[1];
//                $round_start[2] = $round_start_tmp[0];
//            }
//            $round_start_ts = mktime(00, 00, 01, $round_start[1], $round_start[0], $round_start[2]);
//
//            $round_limit	= explode('.', (string) $request['db']['date_end_round']);
//            if (count($round_limit) != 3) {
//                $round_limit_tmp = explode('-', (string) $request['db']['date_end_round']);
//                $round_limit[0] = $round_limit_tmp[2];
//                $round_limit[1] = $round_limit_tmp[1];
//                $round_limit[2] = $round_limit_tmp[0];
//            }
//            $round_limit_ts = mktime(23, 59, 59, $round_limit[1], $round_limit[0], $round_limit[2]);
//
//            $request['db']['sort_name'] = preg_replace('/[^A-Za-z0-9\-]/', '', (string) $request['db']['sort_name']);
//
//            $db->query("UPDATE lehrdeputat__round
//				SET
//				    semesterid = '".$request['db']['predefined_semester']."',
//					name='".$request['db']['semester']."',
//					sorted_name='".$request['db']['sort_name']."',
//					timelimit='".$round_limit_ts."',
//					timestarting='".$round_start_ts."'
//				WHERE id='".$prop_round['id']."'");
//
//
//            if ($round_start_ts > strtotime('tomorrow midnight') - 1) {
//                $_SESSION['success']	= vars('prop_round_edited');
//                redirect($url_lang.$file_url);
//            }
//
//            $inserted_round_id = $prop_round['id'];
//            $before = microtime(true);
//
//
//            $_SESSION['success']	= vars('prop_round_edited');
//            redirect($url_lang.$file_url);
//        }
//    } else {
//        unset($request['get']['edit']);
//        $_SESSION['error'] = vars("lehrdeputat_object_not_found");
//    }
//
//}

/* STANDARD VIEW */
//if (!isset($request['get']['edit']) and !isset($request['get']['del']) and !isset($request['get']['add'])) {
//    require_once(__DIR__ . '/templates/top.php');
//    echo content(55);
//    echo '<p><a href="'.$url_lang.$file_url.'add" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('create_prop_round').'</a>';
//?>
<!--		<h3>--><?php //echo vars('prop_round');?><!--</h3>-->
<!--		<table class="table table-striped">-->
<!--		<thead>-->
<!--		<tr>-->
<!--			<th>--><?php //echo vars('semester');?><!--</th>-->
<!--            <th>--><?php //echo vars('date_start_round');?><!--</th>-->
<!--			<th>--><?php //echo vars('prop_limit');?><!--</th>-->
<!--			<th>--><?php //echo vars('action');?><!--</th>-->
<!--		</tr>-->
<!--		</thead>-->
<!--		<tbody>-->
<!--		--><?php
//        $prop_rounds_data	=	$db->query("SELECT name, timelimit,timestarting, id
//												FROM lehrdeputat__round
//												WHERE active=1 ORDER BY timelimit DESC, id DESC");
//
//    while ($prop_rounds	=	$prop_rounds_data->fetch_assoc()) {
//        echo '<tr">';
//        echo '<td>'.$prop_rounds['name'].'</td>';
//        if ($prop_rounds['timestarting'] != '') {
//            echo '<td>'.date("d.m.Y", $prop_rounds['timestarting']).'</td>';
//        } else {
//            echo '<td>'.'-'.'</td>';
//        }
//        echo '<td>'.date("d.m.Y", $prop_rounds['timelimit']).'</td>';
//        echo '<td><a href="'.$url_lang.$file_url.'edit/'.$prop_rounds['id'].'" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> '.vars('edit_data').'</a> ';
//        echo '<a href="'.$url_lang.$file_url.'del/'.$prop_rounds['id'].'" class="btn btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> '.vars('delete').'</a></td>';
//        echo '</tr>';
//    }
//?>
<!--		</tbody>-->
<!--		</table>-->
<!--	--><?php
//    require_once(__DIR__ . '/templates/bottom.php');
//}
