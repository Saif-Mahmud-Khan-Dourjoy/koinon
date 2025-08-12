<?php
global $db, $url_lang;
const koinon_cms = true;

$access	= 2;
$rights = 4;
$module = 4;
require_once('includes/global.php');

$filename		=	'lehrauftraege_antragsrunden';
$dir			=	'lst_extla';
$subdir         =   'lehrauftraege_mgmt';
$file_url		= 'Lehrauftraege/Antragsrunden/';


$req_sem = $db->query("SELECT * FROM semester WHERE active ORDER BY startdate DESC");
$mySemester = [];
$select_sem[0] = vars('preselect_option');
while ($semtmp = $req_sem->fetch_assoc()) {
    $mySemester[$semtmp['semesterid']]['title'] = $semtmp['title'];
    $mySemester[$semtmp['semesterid']]['tumonline_short'] = $semtmp['tumonline_short'];
    $mySemester[$semtmp['semesterid']]['startdate'] = new DateTime($semtmp['startdate']);
    $mySemester[$semtmp['semesterid']]['enddate'] = new DateTime($semtmp['enddate']);
    $mySemester[$semtmp['semesterid']]['tumonline_s'] = $semtmp['tumonline_semester'];
    # for selections
    $select_sem[$semtmp['semesterid']] = $semtmp['title'];
}

/*DELETE PROP ROUND */
if (isset($request['get']['del'])) {
    $prop_round_query = $db->query("SELECT * FROM lehrauftrag__round WHERE id='".$request['db']['del']."'");
    $prop_round	=	$prop_round_query->fetch_assoc();

    $la_del = new PolyForm();
    require_once(__DIR__ . '/templates/top.php');
    echo content(46);
    echo '<h2>'.vars('delete_prop_round').'</h2>';
    echo ''.vars('should_app'). ' <strong>"'.$prop_round['name'].'"</strong> ' .vars('confirm_delete').'<br><br>';

    $la_del->initialize($url_lang.$file_url.'del/'.$request['get']['del'], 'deleted');
    $la_del->transact(vars('del_app_round'), $url_lang.$file_url);
    require_once(__DIR__ . '/templates/bottom.php');
    if ($la_del->isFilled()) {
        $db->query("UPDATE lehrauftrag__round SET active=0 WHERE id='".$request['get']['del']."'");
        $_SESSION['success']	=	vars('prop_round_deleted');
        redirect($url_lang.$file_url);
    }
}

if (isset($request['get']['add'])) {
    $fields	= ['predefined_semester', 'semester', 'sort_name', 'datepicker'];

    $text_field_validation = fn ($value) => (empty($value) || strlen((string)$value) > 255) ? vars('enter_valid_data') : 0;

    $date_end_validation = function ($value) {
        global $request;

        $valueDate = DateTime::createFromFormat('d.m.Y', date('d.m.Y', strtotime((string) $value)));
        $startDate = DateTime::createFromFormat('d.m.Y', date('d.m.Y', strtotime((string) $request['post']['date_start_round'])));

        if (!$valueDate || !$startDate) {
            return vars('enter_valid_data'); // Invalid date format
        }
        return ($valueDate < $startDate) ? vars('enter_valid_data') : 0;
    };

    $date_validation = function ($value) {
        global $request;
        return (empty($value)) ? vars('enter_valid_data') : 0;
    };


    $la_add = new PolyForm();
    $la_add->initialize($url_lang.$file_url.'add');
    echo content(46);
    echo '<h2>'.vars('create_prop_round').'</h2>';
    $la_add->add((new Select('predefined_semester', $select_sem)));
    $la_add->add((new InputValidation('semester'))->setValidation($text_field_validation));
    $la_add->add((new InputValidation('sort_name'))->setValidation($text_field_validation));
    $la_add->add((new DateInput('date_start_round'))->setValidation($date_validation)->setHelpText(vars('round_start_text')));
    $la_add->add((new DateInput('date_end_round'))->setValidation($date_end_validation));

    $la_add->transact(vars('submit'), $url_lang . $file_url);

    if ($la_add->isFilled()) {

        $round_start	= explode('.', (string) $request['db']['date_start_round']);
        if (count($round_start) != 3) {
            $round_start_tmp = explode('-', (string) $request['db']['date_start_round']);
            $round_start[0] = $round_start_tmp[2];
            $round_start[1] = $round_start_tmp[1];
            $round_start[2] = $round_start_tmp[0];
        }
        $round_start_ts = mktime(00, 00, 01, $round_start[1], $round_start[0], $round_start[2]);

        $round_limit	= explode('.', (string) $request['db']['date_end_round']);
        if (count($round_limit) != 3) {
            $round_limit_tmp = explode('-', (string) $request['db']['date_end_round']);
            $round_limit[0] = $round_limit_tmp[2];
            $round_limit[1] = $round_limit_tmp[1];
            $round_limit[2] = $round_limit_tmp[0];
        }
        $round_limit_ts = mktime(23, 59, 59, $round_limit[1], $round_limit[0], $round_limit[2]);

        $request['db']['sort_name'] = preg_replace('/[^A-Za-z0-9\-]/', '', (string) $request['db']['sort_name']);

        $db->query("INSERT INTO lehrauftrag__round
			SET
			    semester_id = '".$request['db']['predefined_semester']."',
				name='".$request['db']['semester']."',
				sorted_name='".$request['db']['sort_name']."',
				active=1,
				timelimit='".$round_limit_ts."',
				timestarting ='".$round_start_ts."'");

        $_SESSION['success']	= vars('prop_round_added');
        redirect($url_lang.$file_url);
    }
}

/* ADD PROP ROUND */
/*if (isset($request['get']['add'])) {
    if (isset($request['post']['added']) and $request['post']['added'] == 'true') {
        if (empty($request['db']['predefined_semester']) or $request['db']['predefined_semester'] == 0 or
            empty($request['post']['semester']) or
            empty($request['post']['sort_name']) or
            empty($request['post']['datepicker'])) {
            $request['sess']['error']	= vars('enter_valid_data');
            unset($request['post']['added']);
        } else {
            $round_limit	= explode('.', (string) $request['db']['datepicker']);
            if (count($round_limit) != 3) {
                $round_limit_tmp = explode('-', (string) $request['db']['datepicker']);
                $round_limit[0] = $round_limit_tmp[2];
                $round_limit[1] = $round_limit_tmp[1];
                $round_limit[2] = $round_limit_tmp[0];
            }
            $round_limit_ts = mktime(23, 59, 59, $round_limit[1], $round_limit[0], $round_limit[2]);
            $request['db']['sort_name'] = preg_replace('/[^A-Za-z0-9\-]/', '', (string) $request['db']['sort_name']);
            $db->query("INSERT INTO lehrauftrag__round
            SET
                semester_id = '".$request['db']['predefined_semester']."',
                name='".$request['db']['semester']."',
                sorted_name='".$request['db']['sort_name']."',
                active=1,
                timelimit='".$round_limit_ts."'");

            $_SESSION['success']	= vars('prop_round_added');
            redirect($url_lang.$file_url);
        }
    }
    if (!isset($request['post']['added'])) {
        require_once(__DIR__ . '/templates/top.php');
        echo content(46);
        echo '<h2>'.vars('create_prop_round').'</h2>';

        $fields	= ['predefined_semester', 'semester', 'sort_name', 'datepicker'];
        foreach ($fields as $tmp_arr) {
            $request['post'][$tmp_arr] ??= '';
        }

        $la_add = new Form();
        $la_add->initialize($url_lang.$file_url.'add', 'added');
        $la_add->select('predefined_semester', $select_sem, $request['post']['predefined_semester']);
        $la_add->input('semester', $request['post']['semester']);
        $la_add->input('sort_name', $request['post']['sort_name']);
        $la_add->input_date(null, $request['post']['datepicker']);
        $la_add->transact(vars('create_prop_round'), $url_lang.$file_url);
        require_once(__DIR__ . '/templates/bottom.php');
    }
}
*/
if (isset($request['get']['edit'])) {
    $prop_data	= $db->query("SELECT * FROM lehrauftrag__round WHERE id='".$request['get']['edit']."' AND active");
    $check			= $prop_data->num_rows;

    if ($check == 1) {
        $prop_round	= $prop_data->fetch_assoc();

        $text_field_validation = fn ($value) => (empty($value) || strlen((string)$value) > 255) ? vars('enter_valid_data') : 0;

        $date_end_validation = function ($value) {
            global $request;

            $valueDate = DateTime::createFromFormat('d.m.Y', date('d.m.Y', strtotime((string) $value)));
            $startDate = DateTime::createFromFormat('d.m.Y', date('d.m.Y', strtotime((string) $request['post']['date_start_round'])));

            if (!$valueDate || !$startDate) {
                return vars('enter_valid_data'); // Invalid date format
            }
            return ($valueDate < $startDate) ? vars('enter_valid_data') : 0;
        };

        $date_validation = function ($value) {
            global $request;
            return (empty($value)) ? vars('enter_valid_data') : 0;
        };

        $date_start = !empty($prop_round['timestarting']) ? date('d.m.Y', $prop_round['timestarting']) : '';
        $date_end = date('d.m.Y', $prop_round['timelimit']);

        $la_edit = new PolyForm();
        $la_edit->initialize($url_lang.$file_url.'edit/'.$prop_round['id'], 'edited');
        echo content(46);
        echo '<h2>'.vars('edit_prop_round').'</h2>';
        $la_edit->add((new Select('predefined_semester', $select_sem))->setDefaultValue($prop_round['semester_id']));
        $la_edit->add((new InputValidation('semester'))->setValidation($text_field_validation)->setDefaultValue($prop_round['name']));
        $la_edit->add((new InputValidation('sort_name'))->setValidation($text_field_validation)->setDefaultValue($prop_round['sorted_name']));
        $la_edit->add((new DateInput('date_start_round'))->setValidation($date_validation)->setDefaultValue($date_start)->setHelpText(vars('round_start_text')));
        $la_edit->add((new DateInput('date_end_round'))->setValidation($date_end_validation)->setDefaultValue($date_end));

        $la_edit->transact(vars('edit'), $url_lang . $file_url);

        if ($la_edit->isFilled()) {

            $round_start	= explode('.', (string) $request['db']['date_start_round']);
            if (count($round_start) != 3) {
                $round_start_tmp = explode('-', (string) $request['db']['date_start_round']);
                $round_start[0] = $round_start_tmp[2];
                $round_start[1] = $round_start_tmp[1];
                $round_start[2] = $round_start_tmp[0];
            }
            $round_start_ts = mktime(00, 00, 01, $round_start[1], $round_start[0], $round_start[2]);

            $round_limit	= explode('.', (string) $request['db']['date_end_round']);
            if (count($round_limit) != 3) {
                $round_limit_tmp = explode('-', (string) $request['db']['date_end_round']);
                $round_limit[0] = $round_limit_tmp[2];
                $round_limit[1] = $round_limit_tmp[1];
                $round_limit[2] = $round_limit_tmp[0];
            }
            $round_limit_ts = mktime(23, 59, 59, $round_limit[1], $round_limit[0], $round_limit[2]);

            $request['db']['sort_name'] = preg_replace('/[^A-Za-z0-9\-]/', '', (string) $request['db']['sort_name']);

            $db->query("UPDATE lehrauftrag__round
				SET
				    semester_id = '".$request['db']['predefined_semester']."',
					name='".$request['db']['semester']."',
					sorted_name='".$request['db']['sort_name']."',
					timelimit='".$round_limit_ts."',
					timestarting='".$round_start_ts."'
				WHERE id='".$prop_round['id']."'");

            $_SESSION['success']	= vars('prop_round_edited');
            redirect($url_lang.$file_url);
        }


    } else {
        unset($request['get']['edit']);
        $_SESSION['error']	=	vars('lehrdeputat_object_not_found');
    }
}
/* EDIT PROP ROUND */
/*if (isset($request['get']['edit'])) {
    $prop_data	= $db->query("SELECT * FROM lehrauftrag__round WHERE id='".$request['get']['edit']."' AND active");
    $check			= $prop_data->num_rows;
    if ($check == 1) {
        $prop_round	= $prop_data->fetch_assoc();

        if (isset($request['post']['edited']) and $request['post']['edited'] == 'true') {
            if (empty($request['post']['semester']) or
                empty($request['db']['predefined_semester']) or $request['db']['predefined_semester'] == 0 or
                empty($request['post']['sort_name']) or
                empty($request['post']['datepicker'])) {
                $request['sess']['error']	= vars('enter_valid_data');
                unset($request['post']['edited']);
            } else {
                $round_limit	= explode('.', (string) $request['db']['datepicker']);
                $round_limit_ts = mktime(23, 59, 59, $round_limit[1], $round_limit[0], $round_limit[2]);

                $request['db']['sort_name'] = preg_replace('/[^A-Za-z0-9\-]/', '', (string) $request['db']['sort_name']);
                $db->query("UPDATE lehrauftrag__round
                SET
                    semester_id = '".$request['db']['predefined_semester']."',
                    name='".$request['db']['semester']."',
                    sorted_name='".$request['db']['sort_name']."',
                    timelimit='".$round_limit_ts."'
                WHERE id='".$prop_round['id']."'");

                $_SESSION['success']	= vars('prop_round_edited');
                redirect($url_lang.$file_url);
            }
        }

        if (!isset($request['post']['edited'])) {
            $prop_limit = date('d.m.Y', $prop_round['timelimit']);

            require_once(__DIR__ . '/templates/top.php');
            echo content(46);
            echo '<h2>'.vars('edit_prop_round').'</h2>';

            $la_edit = new Form();
            $la_edit->initialize($url_lang.$file_url.'edit/'.$prop_round['id'], 'edited');
            $la_edit->select('predefined_semester', $select_sem, $prop_round['semester_id']);
            $la_edit->input('semester', $prop_round['name']);
            $la_edit->input('sort_name', $prop_round['sorted_name']);
            $la_edit->input_date(null, $prop_limit);
            $la_edit->transact(vars('edit_prop_round'), $url_lang.$file_url);

            require_once(__DIR__ . '/templates/bottom.php');
        }
    } else {
        unset($request['get']['edit']);
        $_SESSION['error']	=	vars('lehrdeputat_object_not_found');
    }
}


/* STANDARD VIEW */
if (!isset($request['get']['edit']) and !isset($request['get']['del']) and !isset($request['get']['add'])) {
    require_once(__DIR__ . '/templates/top.php');
    echo content(46);
    echo '<p><a href="'.$url_lang.$file_url.'add" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('create_prop_round').'</a></p>';
    ?>

	<h3><?php echo vars('prop_round'); ?></h3>
	<table class="table table-striped">
	<thead>
	<tr>
		<th><?php echo vars('semester'); ?></th>
        <th><?php echo vars('date_start_round'); ?></th>
		<th><?php echo vars('prop_limit'); ?></th>
		<th><?php echo vars('prop_total'); ?></th>
		<th><?php echo vars('edit'); ?></th>
	</tr>
	</thead>
	<tbody>
	
	<?php
    $prop_rounds_data	=	$db->query("SELECT name, timelimit,timestarting, id
											FROM lehrauftrag__round
											WHERE active
											ORDER BY timelimit DESC");

    while ($prop_rounds	=	$prop_rounds_data->fetch_assoc()) {
        $count_query = $db->query("SELECT COUNT(*) as amount FROM lehrauftrag__verlaengerung WHERE round_id='".$prop_rounds['id']."' AND active");
        $count	= $count_query->fetch_assoc();

        echo '<tr>';
        echo '<td>'.$prop_rounds['name'].'</td>';
        if ($prop_rounds['timestarting'] != '') {
            echo '<td>'.date("d.m.Y", $prop_rounds['timestarting']).'</td>';
        } else {
            echo '<td>'.'-'.'</td>';
        }
        echo '<td>'.date("d.m.Y", $prop_rounds['timelimit']).'</td>';
        echo '<td>'.$count['amount'].'</td>';
        echo '<td><a href="'.$url_lang.$file_url.'edit/'.$prop_rounds['id'].'" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> '.vars('edit_data').'</a> ';
        echo '<a href="'.$url_lang.$file_url.'del/'.$prop_rounds['id'].'" class="btn btn-danger" role="button"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> '.vars('delete').'</a></td>';
        echo '</tr>';
    }
    echo '</tbody>';
    echo '</table>';

    require_once(__DIR__ . '/templates/bottom.php');
}
?>