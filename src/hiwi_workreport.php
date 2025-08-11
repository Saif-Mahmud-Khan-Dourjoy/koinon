<?php

global $request, $db, $userdata, $config, $url_lang, $url, $url_ftp, $user_type;
const koinon_cms = true;

$access = 1;
$rights = 0;
$module = 20;
require_once('includes/global.php');

$filename   = 'hiwi_workreport';
$dir        = 'hiwi';

//   $query = "SELECT c.id, c.start, c.end, c.hours, u.firstname, u.lastname FROM workreport__contracts c JOIN user u ON c.student_id=u.id WHERE c.supervisor='" . $userdata['id'] . "' AND c.start>'" . $config['workreport_startdate'] . "' AND c.end > DATE_SUB(NOW(), INTERVAL 365 DAY) ORDER BY c.start DESC";
//} else {
//    $query = "SELECT c.id, c.start, c.end, c.hours, u.firstname, u.lastname FROM workreport__contracts c JOIN user u ON c.supervisor=u.id WHERE c.student_id='" . $userdata['id'] . "' AND c.start>'" . $config['workreport_startdate'] . "' AND c.end > DATE_SUB(NOW(), INTERVAL 365 DAY) ORDER BY c.start DESC";
//}


if (isset($request['get']['view']) && $request['get']['view'] == 'supervisor') {
    $query = "SELECT c.id, c.start, c.end, c.hours, u.firstname, u.lastname FROM workreport__contracts c JOIN user u ON c.student_id=u.id WHERE c.supervisor='" . $userdata['id'] . "' AND c.end > DATE_SUB(NOW(), INTERVAL 365 DAY) ORDER BY c.start DESC";

} else {
    $query = "SELECT c.id, c.start, c.end, c.hours, u.firstname, u.lastname FROM workreport__contracts c JOIN user u ON c.supervisor=u.id WHERE c.student_id='" . $userdata['id'] . "' AND c.end > DATE_SUB(NOW(), INTERVAL 365 DAY) ORDER BY c.start DESC";

}

$res = $db->query($query);
while ($contract_tmp = $res->fetch_assoc()) {
    $contracts[$contract_tmp['id']]['start'] = $contract_tmp['start'];
    $contracts[$contract_tmp['id']]['end'] = $contract_tmp['end'];
    $contracts[$contract_tmp['id']]['hours'] = $contract_tmp['hours'];
    $contracts[$contract_tmp['id']]['lastname'] = $contract_tmp['lastname'];
    $contracts[$contract_tmp['id']]['firstname'] = $contract_tmp['firstname'];
}

if (isset($request['get']['cid']) and isset($contracts[$request['get']['cid']])) {
    # PREPARE DATES
    $startdate = new DateTime($contracts[$request['get']['cid']]['start']);
    $currentweek = $startdate->format("W");
    $startofweek = $startdate->format("N");
    #get monday of week for end year shit
    $monday = new DateTime($contracts[$request['get']['cid']]['start']);
    $monday->modify('-' . ($startofweek - 1) . ' days');
    $startyear = $startdate->format("Y");
    $enddate = new DateTime($contracts[$request['get']['cid']]['end']);
    $enddate->modify('+ 23 hours');
    $currentdate = new DateTime($startdate->format("Y-m-d"));

    if (isset($request['post']['submitted']) and $request['post']['submitted'] == 'true') {
        $submitdate = valid_date($request['db']['workdate']);
        if (!$submitdate
            or !isset($request['db']['work_start']) or strlen((string) $request['db']['work_start']) != 5
            or !isset($request['db']['work_end']) or strlen((string) $request['db']['work_end']) != 5) {
            unset($request['post']['submitted']);
            $request['sess']['error'] = ''.vars('correct_data').' '.vars('correct_worktime').'';
        } else {
            if ($submitdate >= $startdate and $submitdate <= $enddate) {
                $db->query("INSERT INTO workreport__hours SET contract_id='" . $request['db']['cid'] . "', date='" . $submitdate->format("Y-m-d") . "', starttime='" . $request['db']['work_start'] . "', endtime='" . $request['db']['work_end'] . "', comment='" . $request['db']['comment'] . "'");
                $_SESSION['success'] = ''.vars('worktime_entered').'<br />';
                $_SESSION['success'] .= $submitdate->format("d.m.Y") . ' (' . $request['db']['work_start'] . ' - ' . $request['db']['work_end'] . ')';
                redirect($url_lang . 'Arbeitszeit/Erfassung/Student/' . $request['db']['cid']);
            } else {
                unset($request['post']['submitted']);
                $request['sess']['error'] = vars('correct_data').' '.vars('unspec_worktime');
            }
        }
    }
    if (!isset($request['post']['submitted'])) {
        $work_reported_req = $db->query("SELECT * FROM workreport__hours WHERE contract_id='" . $request['db']['cid'] . "'");
        $work_rep = [];
        while ($work_rep_tmp = $work_reported_req->fetch_assoc()) {
            $work_rep[$work_rep_tmp['id']]['starttime'] = new DateTime($work_rep_tmp['date'] . $work_rep_tmp['starttime']);
            $work_rep[$work_rep_tmp['id']]['endtime'] = new DateTime($work_rep_tmp['date'] . $work_rep_tmp['endtime']);
            $work_rep[$work_rep_tmp['id']]['hours'] = $work_rep[$work_rep_tmp['id']]['starttime']->diff($work_rep[$work_rep_tmp['id']]['endtime']);
            $work_rep[$work_rep_tmp['id']]['comment'] = $work_rep_tmp['comment'];
        }

        if (isset($request['get']['del']) and isset($work_rep[$request['get']['del']])) {
            $db->query("DELETE FROM workreport__hours WHERE id='" . $request['db']['del'] . "'");
            $_SESSION['success'] = 'Eintrag gelöscht!';
            redirect($url_lang . 'Arbeitszeit/Erfassung/Student/' . $request['db']['cid']);
        }


        $config['js'] = (isset($config['js']) and !empty($config['js'])) ? $config['js'] : '';
        $config['js'] .= '<script src="' . $url . 'js/jquery.timepicker.min.js"></script>
						<link rel="stylesheet" href="' . $url . 'js/jquery.timepicker.css">';
        $config['js'] .= '<script>
		$(document).ready(function(){
			$("#work_start").timepicker(
			{
				"timeFormat": "H:i",
				"scrollDefault": "now"
			});
			$("#work_end").timepicker(
			{
				"timeFormat": "H:i",
				"scrollDefault": "now"
			});
			});
			</script>';


        require_once($url_ftp . 'templates/top.php');
        echo content(65);

        echo '<h3>'.vars('contr_sel').'</h3>';
        echo '<table class="table table-bordered">';
        echo '<tr><th>'.vars('begin').'</th><th>'.vars('end').'</th><th>'.vars('hours').'</th><th>';
        if ($user_type > 1) {
            echo 'Student';
        } else {
            vars('betreuer');
        }
        echo '</th></tr>';
        echo '<tr><td>' . date("d.m.Y", strtotime((string) $contracts[$request['get']['cid']]['start'])) . '</td><td>' . date("d.m.Y", strtotime((string) $contracts[$request['get']['cid']]['end'])) . '</td><td>' . $contracts[$request['get']['cid']]['hours'] . ' h / '.vars('week').'</td><td>' . $contracts[$request['get']['cid']]['lastname'] . ', ' . $contracts[$request['get']['cid']]['firstname'] . '</td></tr></table>';

        if ($request['get']['view'] == 'student') {
            echo '<h3>'.vars('reg_worktime').'</h3>';

            $add = new Form();
            $add->initialize($url_lang . 'Arbeitszeit/Erfassung/Student/' . $request['db']['cid'], 'submitted');
            $add->input_date("workdate");
            $add->input('work_start', null, null, 'col-sm-3', "Uhr");
            $add->input('work_end', null, null, 'col-sm-3', "Uhr");
            $add->input('comment');
            $add->transact('Eintragen');
        }


        echo '<h3>'.vars('documented').' '.vars('worktime').'</h3>';


        $collapse = 0;
        $i = 0;
        $k = 0;
        echo '<div class="panel panel-default">';

        while ($currentdate <= $enddate) {
            $monday_tmp = new DateTime();
            $monday_tmp->setISODate($startyear, $currentweek);
            $monday = new DateTime($monday_tmp->format("Y-m-d"));
            $sunday = new DateTime($monday->format("Y-m-d"));
            $sunday->modify('+6 days');

            if ($monday < $startdate) {
                $monday = $startdate;
            }
            if ($enddate < $sunday) {
                $sunday = $enddate;
            }
            $e = new DateTime('00:00');
            $f = clone $e;
            $total = clone $e;
            $hours = $contracts[$request['get']['cid']]['hours'] * ($sunday->format("N") - $monday->format("N") + 1) / 7;
            $workhours = floor($hours);
            $workmin = floor(($hours * 3600 - $workhours * 3600) / 60);
            $total->add(new DateInterval('PT' . $workhours . 'H' . $workmin . 'M'));
            $nextmonday = new DateTime($sunday->format("Y-m-d"));
            $nextmonday->modify('+1 day');
            $weekhourscontent = '';
            foreach ($work_rep as $repid => $rep) {
                if ($rep['starttime'] >= $monday and $rep['endtime'] <= $nextmonday) {
                    $weekhourscontent .= '<li>' . $rep['starttime']->format("d.m.Y H:i") . ' - ' . $rep['endtime']->format("H:i") . ' Uhr (' . $rep['hours']->format("%h:%I Stunden") . ')';
                    if ($request['get']['view'] == 'student') {
                        $weekhourscontent .= ' <a href="' . $url_lang . 'Arbeitszeit/Erfassung/Student/' . $request['db']['cid'] . '/del/' . $repid . '"><img src="' . $url . 'img/del.png" alt="Löschen" title="Löschen" /></a>';
                    }
                    if (strlen((string) $rep['comment']) > 0) {
                        $weekhourscontent .= '<br /><i>' . $rep['comment'] . '</i>';
                    }
                    $weekhourscontent .= '</li>';
                    $e->add($rep['hours']);
                }
            }
            $diff = $f->diff($e);

            echo '<div class="panel-heading" data-toggle="collapse" data-parent="#accordion" data-target="#collapse' . $collapse . '" role="tab" id="heading' . $collapse . '"';
            if ($total == $e or $e > $total) {
                echo ' style="background: ' . $config['col_green'] . '"';
            } elseif ($nextmonday > $f) {
                echo '';
            } elseif ($e == $f) {
                echo ' style="background: ' . $config['col_red'] . '"';
            } elseif ($e < $total) {
                echo ' style="background: ' . $config['col_yellow'] . '"';
            }
            echo '>';
            echo '<h4 class="panel-title">';
            echo 'KW ' . $monday->format("W") . ' (' . $monday->format("d.m.Y") . ' - ' . $sunday->format("d.m.Y") . '): ' . $diff->format("%d d %H:%I") . ' / ' . $total->format("H:i") . ' h';
            echo '</span></h4>';
            echo '</div>';

            echo '<div id="collapse' . $collapse . '" class="panel-collapse collapse';
            $today = new DateTime();
            if ($monday <= $today and $today <= $nextmonday) {
                echo ' in';
            }
            //else { echo ' collapse'; }
            echo '" role="tabpanel" aria-labelledby="heading' . $collapse . '">';
            echo '<div class="panel-body">';
            echo '<ul>' . $weekhourscontent . '</ul>';
            echo '<p><strong>'.vars('total').': ' . $diff->format("%d Tage %H:%I") . ' '.vars('hours').'</strong></p>';
            echo '</div></div>';
            $collapse++;
            if ($monday <= $f and $f <= $nextmonday) {
                $k = $i;
            }
            $i++;
            $currentweek++;
            $currentdate = new DateTime();
            $currentdate->setISODate($startyear, $currentweek);
        }
        echo '</div>';
        require_once($url_ftp . 'templates/bottom.php');
    }
} elseif (isset($request['get']['cid']) and !isset($contracts[$request['get']['cid']])) {
    redirect($url_lang . 'Arbeitszeit/Erfassung/');
} else {
    $query = "SELECT c.id, c.start, c.end, c.hours, u.firstname, u.lastname FROM workreport__contracts c JOIN user u ON c.student_id=u.id WHERE c.supervisor='" . $userdata['id'] . "' AND c.end > DATE_SUB(NOW(), INTERVAL 365 DAY) ORDER BY c.start DESC";
    $res_supervisor = $db->query($query);

    $query = "SELECT c.id, c.start, c.end, c.hours, u.firstname, u.lastname FROM workreport__contracts c JOIN user u ON c.supervisor=u.id WHERE c.student_id='" . $userdata['id'] . "' AND c.end > DATE_SUB(NOW(), INTERVAL 365 DAY) ORDER BY c.start DESC";
    $res_student = $db->query($query);

    require_once($url_ftp . 'templates/top.php');

    echo content(65);

    if ($res_student->num_rows > 0) {
        echo '<h2>'.vars('emp_contracts').'</h2>';
        echo '<table class="table table-bordered">';
        echo '<thead><tr><th>'.vars('begin').'</th><th>'.vars('end').'</th><th>'.vars('hours').'</th><th>'.vars('betreuer').'</th><th>'.vars('worktime').'</th></tr></thead>';
        echo '<tbody>';
        while ($contract = $res_student->fetch_assoc()) {
            echo '<tr><td>' . date("d.m.Y", strtotime((string) $contract['start'])) . '</td>';
            echo '<td>' . date("d.m.Y", strtotime((string) $contract['end'])) . '</td>';
            echo '<td>' . $contract['hours'] . ' h / Woche</td>';
            echo '<td>' . $contract['lastname'] . ', ' . $contract['firstname'] . '</td>';
            echo '<td><a href="' . $url_lang . 'Arbeitszeit/Erfassung/Student/' . $contract['id'] . '" class="btn btn-primary">'.vars('erfassen').'</a></td>';
        }
        echo '</tbody></table>';
    }

    if ($res_supervisor->num_rows > 0) {
        echo '<h2>'.vars('supp_contract').'</h2>';
        echo '<table class="table table-bordered">';
        echo '<tr><th>'.vars('begin').'</th><th>'.vars('end').'</th><th>'.vars('hours').'</th><th>Student</th><th>'.vars('worktime').'</th></tr>';
        while ($contract = $res_supervisor->fetch_assoc()) {
            echo '<tr><td>' . date("d.m.Y", strtotime((string) $contract['start'])) . '</td>';
            echo '<td>' . date("d.m.Y", strtotime((string) $contract['end'])) . '</td>';
            echo '<td>' . $contract['hours'] . ' h / '.vars('week').'</td>';
            echo '<td>' . $contract['lastname'] . ', ' . $contract['firstname'] . '</td>';
            echo '<td style="height: 25px;">';
            echo '<a href="' . $url_lang . 'Arbeitszeit/Erfassung/Betreuer/' . $contract['id'] . '" class="btn btn-primary">'.vars('check_view').'</a>';
            echo '</td>';
        }
        echo '</table>';
    }

    require_once($url_ftp . 'templates/bottom.php');
}
