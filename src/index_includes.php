<?php

global $user_type, $db, $url_lang, $userdata, $time;
if ($user_type > 1) {
    // Display school based on current select chair
    $user_school_req = $db->query("SELECT s.id, s.name, uo.org
        FROM school_mgmt as s
        JOIN department as d on d.school_id = s.id
        JOIN lehrstuhl as l on l.department = d.id
        JOIN user__org as uo ON uo.org = l.id
        WHERE uo.active AND uo.last_used AND uo.user_id = " . $userdata['id'])->fetch_assoc();
    $user_school = $user_school_req['id'];
    $user_org = $user_school_req['org'];

    $ld_req = $db->query("SELECT r.id, r.name, r.timelimit, s.id as submitid FROM `lehrdeputat__round` r LEFT JOIN lehrdeputat__submitted s ON r.id=s.round_id AND s.lehrstuhl_id='" . $userdata['org'] . "' WHERE r.timelimit>'" . $time . "' ORDER BY r.id LIMIT 3");
    $la_req = $db->query("SELECT application_round_name, deadline_application_round FROM `lehrauftraege__application__round__new` WHERE active AND `deadline_application_round`>'" . date('Y-m-d', $time) . "' LIMIT 1");
    $thisyear = date('Y', $time);
    $rot_req = $db->query("SELECT l.text, z.year FROM `rotation__zuteilung` z JOIN rotation__lists l ON z.rotation_id=l.id WHERE z.lehrstuhl_id='" . $userdata['org'] . "' AND z.year>='" . $thisyear . "' LIMIT 3");
    $eval_req = $db->query("SELECT id, name, timelimit FROM `evaluation__round` WHERE active AND `timelimit`>'" . $time . "' LIMIT 1");
    $mm_req = $db->query("SELECT id, name, timelimit FROM `modules__application_round` WHERE active AND `timelimit`>'" . $time . "' LIMIT 1");
    $award_req = $db->query("SELECT id, name, timelimit FROM `lehre__preise__rounds` WHERE active AND `timelimit`>'" . $time . "' LIMIT 1");
    $masterbi_req = $db->query("SELECT id, name, timelimit FROM `lehre__vertiefungbi__rounds` WHERE active AND `timelimit`>'" . $time . "' LIMIT 1");

    echo '<h2>' . vars('my_chair') . '</h2>';
    echo '<p>' . htmlspecialchars_decode((string)$userdata['org_name']) . ' (' . htmlspecialchars_decode((string)$user_school_req['name']) . ')</p>'; //org name in German - needs translating.

    echo '<table class="table table-bordered table-striped">';
    echo '<tr><th>' . vars('category') . '</th><th>Status</th></tr>';

    if (module_active('deputate') and chair_req_module('deputat_req')) {
        echo '<tr><td><a href="' . $url_lang . 'Lehrdeputate/">' . vars('lehrdeputate_erf') . '</a></td><td>';
        if ($ld_req->num_rows > 0) {
            echo '<table>';
            while ($myld = $ld_req->fetch_assoc()) {
                echo '<tr><td>' . vars('prop_round') . ': ' . $myld['name'] . '</td><td style="padding: 10px 20px;">' . vars('datepicker') . ': ' . date("d.m.Y", $myld['timelimit']) . '</td><td>';

                if (!empty($myld['submitid'])) {
                    echo '<a href="' . $url_lang . 'Lehrdeputate/Freigabe/Bestaetigung?r=' . $myld['id'] . '" class="btn btn-success">' . vars('transmitted') . '</a>';
                } else {
                    echo '<a href="' . $url_lang . 'Lehrdeputate/Freigabe/Uebermittlung?r=' . $myld['id'] . '" class="btn btn-primary">' . vars('submit_now') . '</a>';
                }
                echo '</td></tr>';
            }
            echo '</table>';
        } else {
            echo vars('no_sem_activated');
        }
        echo '</td></tr>';
    }

    if (module_active('lehrauftraege') and chair_req_module('lehrauftraege')) {
        echo '<tr><td><a href="' . $url_lang . 'Lehrauftraege/">' . vars('teaching_jobs') . '</a></td><td>';
        if ($la_req->num_rows > 0) {
            $ladata = $la_req->fetch_assoc();
            echo '<span style="padding-right: 20px;">' . vars('prop_round') . ': ' . $ladata['application_round_name'] . '</span><span style="padding-right: 20px;">' . vars('datepicker') . ': ' . date($ladata['deadline_application_round']) . '</span><a href="' . $url_lang . 'Lehrauftraege/Genehmigung/neu/" class="btn btn-primary">' . vars('new') . '</a> <a href="' . $url_lang . 'Lehrauftraege/Verlaengerung" class="btn btn-primary">' . vars('extend') . '</a>';
        } else {
            echo vars('no_sem_unlocked');
        }
        echo '</td></tr>';
    }

    if (module_active('thesis') and chair_req_module('thesis')) {
        $status = sprintf(vars('dashboard_module_status'), menu('thesis'));
        echo '<tr><td><a href = "' . $url_lang . 'Theses">' . menu('thesis') . '</a></td><td>';
        echo $status;
        // if (module_active('thesisoffer')) {

        // }

        // if (module_active('aol')) {

        // }
    }

    if (module_active('project_studies') and chair_req_module('project_studies')) {
        $status = sprintf(vars('dashboard_module_status'), menu('lehre_projectstudies'));
        echo '<tr><td><a href = "' . $url_lang . 'Projectstudies/info">' . menu('lehre_projectstudies') . '</a></td><td>';
        echo $status;
        // if (module_active('projectstudiesoffer')) {

        // }

        // if (module_active('aol')) {

        // }
    }

    // Application round
    if (module_active('evaluation') and chair_req_module('evaluation')) {
        echo '<tr><td><a href="' . $url_lang . 'Lehrevaluation/">' . vars('lehrevaluation') . '</a></td><td>';
        if ($eval_req->num_rows > 0) {
            $evaldata = $eval_req->fetch_assoc();
            echo '<span style="padding-right: 20px;">' . vars('prop_round') . ': ' . $evaldata['name'] . '</span><span style="padding-right: 20px;">' . vars('datepicker') . ': ' . date("d.m.Y", $evaldata['timelimit']) . '</span><a href="' . $url_lang . 'Lehrevaluation?r=' . $evaldata['id'] . '" class="btn btn-primary">' . vars('request_eva') . '</a>';

        } else {
            echo vars('no_sem_activated');
        }
        echo '</td></tr>';
    }

    // Application round
    if (module_active('modulemanagement') and chair_req_module('modulemanagement')) {
        echo '<tr><td><a href="' . $url_lang . 'Module-Management/">' . menu('module_management') . '</a></td><td>';
        if ($mm_req->num_rows > 0) {
            $mmdata = $mm_req->fetch_assoc();
            echo '<span style="padding-right: 20px;">' . vars('prop_round') . ': ' . $mmdata['name'] . '</span><span style="padding-right: 20px;">' . vars('datepicker') . ': ' . date("d.m.Y", $mmdata['timelimit']) . '</span>';
        } else {
            echo vars('no_sem_activated');
        }
        echo '</td></tr>';
    }

    if (module_active('rights') and chair_req_module('rights')) {
        $status = sprintf(vars('dashboard_module_status'), menu('rights'));
        echo '<tr><td><a href = "' . $url_lang . 'Verwaltung/Rollen/Informationen">' . menu('rights') . '</a></td><td>';
        echo $status;
    }

    if (module_active('hiwis') and chair_req_module('hiwis')) {
        $status = sprintf(vars('dashboard_module_status'), menu('hiwi'));
        echo '<tr><td><a href = "' . $url_lang . 'Zeiterfassung">' . menu('hiwi') . '</a></td><td>';
        echo $status;
    }

    if (module_active('praktikum') and chair_req_module('praktikum')) {
        $status = sprintf(vars('dashboard_module_status'), menu('praktikum'));
        echo '<tr><td><a href = "' . $url_lang . 'Praktikum">' . menu('praktikum') . '</a></td><td>';
        echo $status;
    }

    // Application round
    if (module_active('awards') and chair_req_module('awards')) {
        echo '<tr><td><a href="' . $url_lang . 'Lehrverwaltung/Studienpreise/">' . menu('lehre_preise') . '</a></td><td>';
        if ($award_req->num_rows > 0) {
            $awarddata = $award_req->fetch_assoc();
            echo '<span style="padding-right: 20px;">' . vars('prop_round') . ': ' . $awarddata['name'] . '</span><span style="padding-right: 20px;">' . vars('datepicker') . ': ' . date("d.m.Y", $awarddata['timelimit']) . '</span><a href="' . $url_lang . 'Lehrverwaltung/Studienpreise?r=' . $awarddata['id'] . '" class="btn btn-primary">' . vars('nom_std') . '</a>';

        } else {
            echo vars('no_sem_activated');
        }
        echo '</td></tr>';
    }

    // Application round
    if (module_active('masterbi') and chair_req_module('masterbi')) {
        echo '<tr><td><a href="' . $url_lang . 'Lehrverwaltung/Master-Vertiefung-BI">' . menu('lehre_bimaster') . '</a></td><td>';
        if ($masterbi_req->num_rows > 0) {
            $bidata = $masterbi_req->fetch_assoc();
            echo '<span style="padding-right: 20px;">' . vars('prop_round') . ': ' . $bidata['name'] . '</span><span style="padding-right: 20px;">' . vars('datepicker') . ': ' . date("d.m.Y", $bidata['timelimit']) . '</span><a href="' . $url_lang . 'Lehrverwaltung/Master-Vertiefung-BI?r=' . $bidata['id'] . '" class="btn btn-primary">' . vars('overview') . '</a>';
        } else {
            echo vars('no_sem_activated');
        }
        echo '</td></tr>';
    }


    if (module_active('kennzahlen') and chair_req_module('kennzahlen_req')) {
        $status = sprintf(vars('dashboard_module_status'), menu('kennzahlen'));
        echo '<tr><td><a href = "' . $url_lang . 'Kennzahlen">' . menu('kennzahlen') . '</a></td><td>';
        echo $status;
    }

    if (module_active('rotationlists') and chair_req_module('rotationlists')) {
        echo '<tr><td><a href="' . $url_lang . 'Lehrverwaltung/Rotationslisten/Uebersicht/">' . vars('rotation_list') . '</a></td><td>';
        echo '' . vars('next_task') . ': ';
        if ($rot_req->num_rows > 0) {
            while ($myrot = $rot_req->fetch_assoc()) {
                echo '<strong>' . $myrot['text'] . '</strong> ' . vars('in_year') . ' <strong>' . $myrot['year'] . '</strong><br />';
            }
        } else {
            echo vars('no_task_assigned');
        }
    }


    echo '</table>';
}
