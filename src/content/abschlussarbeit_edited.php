<?php

$old_date = new DateTime($request['db']['date_beginn']);
if (($request['db']['date_beginn_edit']) == '') {
    $new_date = '';
} else {
    $new_date = new DateTime($request['db']['date_beginn_edit']);
}

$msg = '<p>';
$msg .= '<br/>';
$msg .= 'Die Abschlussarbeit: <b>"'.$thesis_db['title_temp'].'</b> wurde bearbeitet. / The thesis: <b>"'.$thesis_db['title_temp'].'</b> has been edited.<br/>';
$msg .= '<br/>';
$msg .= '<br/>';

$msg .= 'Alte Daten/Old Data:<br/>';
$msg .= '<br/>';
$msg .= 'Beginn/Start: <b>' . $old_date->format('d.m.Y') . '</b> <br/>';
$msg .= '<br/>';
//$msg .= 'Prüfer*in/Examiner(s): <b>' . getFullNameByUsername($request['db']['pruefer_1']) . ', ' . getFullNameByUsername($request['db']['pruefer_2']) . '</b> <br/>';
$msg .= 'Prüfer*in/Examiner(s): <b>' . getFullNameByUsername($request['db']['pruefer_1']). '</b>';
if (!empty($request['db']['pruefer_2'])) {
    $msg .= ', <b>' . getFullNameByUsername($request['db']['pruefer_2']). '</b>';
}
$msg .= '<br/>';
$msg .= '<br/>';
$msg .= 'Betreuer*in/Supervisor(s): <b>' .getFullNameByUsername($request['db']['betreuer']).'</b>';
if (getFullNameByUsername($request['db']['betreuer_2']) == '') {
    $msg .= '';
} else {
    $msg .= '<b>", ' . getFullNameByUsername($request['db']['betreuer_2']) .'"</b><br/>';
}


///////////////////////////
$msg .= ' <br/>';
$msg .= ' <br/>';
$msg .= ' <br/>';
$msg .= ' <br/>';
$msg .= 'Neue Daten/New Data:<br/>';
$msg .= '<br/>';

if ($request['db']['date_beginn_edit'] !== '' and $request['db']['date_beginn_edit'] !== $request['db']['date_beginn']) {
    $msg .= ' Beginn/Start: <b>' .$new_date->format('d.m.Y'). '</b><br/>';
} else {
    $msg .= 'Beginn/Start: <b>' . $old_date->format('d.m.Y') . ' </b><br/>';
}
$msg .= '<br/>';


if (($request['db']['pruefer_1_edit'] != $request['db']['pruefer_1']) or $request['db']['pruefer_2_edit'] != '' and $request['db']['pruefer_2_edit'] != $request['db']['pruefer_2']) {
    $msg .= 'Prüfer*in/Examiner(s): <b>' .getFullNameByUsername($request['db']['pruefer_1_edit']). ', ' . getFullNameByUsername($request['db']['pruefer_2_edit']) . '</b>';
} else {
    $msg .= 'Prüfer*in/Examiner(s): <b>' . getFullNameByUsername($request['db']['pruefer_1']). '</b>';
    if (!empty($request['db']['pruefer_2'])) {
        $msg .= ', <b>' . getFullNameByUsername($request['db']['pruefer_2']). '</b>';
    }
}
$msg .= '<br/>';
$msg .= '<br/>';

if ($thesis_db['betreuer'] != $request['db']['betreuer']) {
    $msg .= 'Betreuer*in/Supervisor(s): <b>' .getFullNameByUsername($thesis_db['betreuer']).'</b>';
} else {
    $msg .= 'Betreuer*in/Supervisor(s): <b>' .getFullNameByUsername($request['db']['betreuer']).'</b>';
}

// Normalize values to avoid issues with null vs empty string
$thesisSupervisor2 = $thesis_db['betreuer_2'] ?? '';
$requestSupervisor2 = $request['db']['betreuer_2'] ?? '';

if ($thesisSupervisor2 != $requestSupervisor2) {
    $supervisorName = getFullNameByUsername($requestSupervisor2);

    if ($supervisorName == '') {
        $msg .= '<b>, ' . getFullNameByUsername($thesis_db['betreuer_2']) . '</b><br/>';
    } else {
        $msg .= '<b>, ' . $supervisorName . '</b><br/>';
    }
} else {
    $supervisorName = getFullNameByUsername($requestSupervisor2);

    if ($supervisorName != '') {
        $msg .= '<b>, ' . $supervisorName . '</b><br/>';
    }
}

$msg .= '<br/>';
$msg .= '<br/>';
$msg .= '<br/>';
$msg .= '</p>';
//$msg.='Please confirm the grade here: <a href="'.$grading_link.'">'.$grading_link.'</a>.<br/>';

return $msg;
