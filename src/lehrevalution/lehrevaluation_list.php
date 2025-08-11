<?php

global $db, $time, $url_ftp, $url_lang, $userdata ,$config,$request;

use koinon\lehrevalution\controllers\LehrevaluationListController;
use koinon\lehrevalution\models\LehrevaluationListModel;
use koinon\lehrevalution\views\LehrevaluationListView;

const koinon_cms = true;


$access = 4;
$rights = 5;
$module = 5;
require_once(__DIR__.'/../includes/global.php');

$filename   = 'lehrevaluation_list';
$subdir     = 'LE_mgmt';
$dir		= 'evaluation';
$file_url   = 'Lehrevaluation/Evaluationsrunden/';

$view = new LehrevaluationListView();
$model = new LehrevaluationListModel($db);
$controller = new LehrevaluationListController($model, $view, $userdata, $request);

$controller->handleRequest($request);





















//Data query
/*$req_ab = $db->query("SELECT a.id, a.official_id, a.active, c.name as eval_round, c.timelimit, a.veranstaltung, a.type, b.name as lehrstuhl_name, a.dozent_titel, a.dozent_vorname, a.dozent_name, a.dozent2_name, a.evaluation_time, u.username, a.timestamp
        FROM `evaluation__veranstaltung` a
        JOIN `lehrstuhl` b ON a.lehrstuhl_id = b.id
        JOIN `evaluation__round` c ON a.round_id = c.id
        LEFT JOIN `user` u ON a.edit = u.id
        WHERE c.timelimit>".$time." AND a.active");*/

// UPDATED QUERY WHICH TAKES INTO ACCOUNT STARTING TIME OF ROUND.
//$req_ab = $db->query("SELECT a.id, a.official_id, a.active, c.name as eval_round, c.timelimit, a.veranstaltung, a.type, b.name as lehrstuhl_name, a.dozent_titel, a.dozent_vorname, a.dozent_name, a.dozent2_name, a.evaluation_time, u.username, u.firstname, u.lastname, a.timestamp
//        FROM `evaluation__veranstaltung` a
//        JOIN `lehrstuhl` b ON a.lehrstuhl_id = b.id
//        JOIN `evaluation__round` c ON a.round_id = c.id
//        LEFT JOIN `user` u ON a.edit = u.id
//        WHERE (c.timestarting IS NULL OR c.timestarting <= $time)
//       AND c.timelimit > $time
//      AND a.active");
//
//
//$vl_type_req = $db->query("SELECT name, eva_id FROM vorlesung_type WHERE active");
//$vl_type_options = [-1 => vars('preselect_option')];
//while ($vl_type_tmp = $vl_type_req->fetch_assoc()) {
//    $vl_type_options[$vl_type_tmp['eva_id']] = $vl_type_tmp['name'];
//}
//
//$prop_round_result = $db->query("SELECT * FROM evaluation__round WHERE (timestarting IS NULL OR timestarting <= $time) AND timelimit > $time AND active ORDER BY timelimit ASC");
//
//
//while ($prop_round_tmp = $prop_round_result->fetch_assoc()) {
//    $prop_round[$prop_round_tmp['id']]['id']	= $prop_round_tmp['id'];
//    $prop_round[$prop_round_tmp['id']]['name']	= $prop_round_tmp['name'];
//    $prop_round[$prop_round_tmp['id']]['sorted_name']	= $prop_round_tmp['sorted_name'];
//    $prop_round[$prop_round_tmp['id']]['timelimit']	= $prop_round_tmp['timelimit'];
//    $prop_round[$prop_round_tmp['id']]['individual_times']	= boolval($prop_round_tmp['individual_times']);
//    $prop_round[$prop_round_tmp['id']]['eva_start']	= new DateTime($prop_round_tmp['timeframe_start']);
//    $prop_round[$prop_round_tmp['id']]['eva_end']	= new DateTime($prop_round_tmp['timeframe_end']);
//}
//
///* SELECT ROUND */
//$round_req  = $db->query("SELECT * FROM evaluation__round WHERE active ORDER BY timelimit DESC");
//$round_max['value'] = 0;
//$round_max['id']    = 0;
//
//$round = [];
//while ($round_tmp  = $round_req->fetch_assoc()) {
//    $round[$round_tmp['id']]  = $round_tmp['name'];
//    $evaround[$round_tmp['id']]['sorted_name'] = $round_tmp['sorted_name'];
//    $evaround[$round_tmp['id']]['timelimit'] = $round_tmp['timelimit'];
//    if ($round_max['value'] < $round_tmp['timelimit']) {
//        $round_max['value']  = $round_tmp['timelimit'];
//        $round_max['id']     = $round_tmp['id'];
//    }
//}
//$request['get']['r']	= isset($request['get']['r']) ? (int)$request['get']['r'] : '';
//if (isset($round[(int)$request['get']['r']])) {
//    $get_round  = (int)$request['db']['r'];
//    $_SESSION['eva_roundselect'] = $get_round;
//} elseif (isset($request['sess']['eva_roundselect'])) {
//    $get_round = $request['sess']['eva_roundselect'];
//} else {
//    $get_round  = $round_max['id'];
//}
//
//
////Implementation of 2 tabs 'Current List' and 'Edits
//$show_options = ["current", "backend"];
//$show = (isset($request['sess']['show']) and in_array($request['sess']['show'], $show_options)) ? $request['sess']['show'] : 'ongoing';
//
//if (isset($request['get']['show']) and in_array($request['get']['show'], $show_options)) {
//    $show = $request['get']['show'];
//    $_SESSION['show'] = $request['get']['show'];
//}

// Default view


//if (!isset($request['db']['edit']) && !isset($request['db']['del'])) {
//

//    $show_options = ["current", "backend"];
//    $show = (isset($request['sess']['show']) and in_array($request['sess']['show'], $show_options)) ? $request['sess']['show'] : 'current';
//    if (isset($request['get']['show']) and in_array($request['get']['show'], $show_options)) {
//        $show = $request['get']['show'];
//        $_SESSION['show'] = $request['get']['show'];
//    }
//
//    require_once($url_ftp . 'templates/top.php');
//
//    echo '<h1>' . vars('school_over'). $show . '</h1>';
//    echo '<p>' . vars('eval_description') . '</p>';
//
//    echo '<ul class="nav nav-tabs" role="tablist">';
//    echo '<li class="nav-item"><a class="nav-link';
//    if ($show == 'current') {
//        echo ' active';
//    }
//    echo '" href="' . $url_lang . $file_url . '?show=current">' . vars('evaluation_list') . '</a></li>';
//    echo '<li class="nav-item"><a class="nav-link';
//    if ($show == 'backend') {
//        echo ' active';
//    }
//    echo '" href="' . $url_lang . $file_url . '?show=backend">' . vars('edits') . '</a></li>';
//    echo '</ul>';
//
//    echo '<p></p>';
//
//    /**
//     * REQUIRED
//     * officialID (incremental)
//     * active = 1
//     * round_id (taken from evaluation_round)
//     * veranstaltung = courseName
//     * type = type of event
//     * type_TO (same as type)
//     * internal_unique = roundid_tumonlinelv_type
//     * lehrstuhlid = lrz in database umonlinelv = courseCode"lehrstuhl"
//     * dozent_to = contactid
//     * dozenttitel
//     * dozentvorname
//     * dozentnachname
//     * dozentmail
//     */
//    //instead of DE "Evaluationsrunde" / EN "Evaluation Round" use the already existing DE "Antragsrunde" / EN "Application Round".
//    $checkbox_array = [0 => vars('course_id'), 1 => vars('course_name'), 2 => vars('prop_round'), 3 => vars('main_lecturer'), 4 => vars('add_lecturer'), 5 => vars('evaluation_date'), 6 => vars('status'), 7 => vars('edited_by'), 8 => vars('edited_time'), 9 => vars('lehrstuhl')];
//
//    $database_array = [0 => 'official_id', 1 => 'veranstaltung', 2 => 'eval_round', 3 => 'hauptdozent', 4 => 'dozent2_name', 5 => 'evaluation_time', 6 => 'active', 7 => 'firstname', 8 => 'timestamp', 9 => 'lehrstuhl_name'];
//
//
//    //Style for filter button (dropdown content)
//    echo '<style>
//          .dropdown {
//                position: relative;
//                display: inline-block;
//           }
//
//          .dropdown-content {
//                display: none;
//                position: absolute;
//                background-color: #f9f9f9;
//                min-width: 400px;
//                box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.2);
//                padding: 12px 16px;
//                z-index: 1;
//          }
//
//          .dropdown:hover .dropdown-content {
//                display: block;
//          }
//          </style>';
//
//    echo '<div class="dropdown">';
//
//    //Instead of Var DE/EN "Filters" use DE "Spalten" / EN "Columns" ;
//    echo '<p><a class="btn btn-primary" role="button"><span class="glyphicon glyphicon-arrow-down" aria-hidden="true"></span><span style="margin-left: 10px;">' . vars('columns') . '</span></a></p>';
//
//    //instead of DE "Evaluationsrunde" / EN "Evaluation Round" use the already existing DE "Antragsrunde" / EN "Application Round".
//
//    //edited
//    echo '<div class="dropdown-content">';
//
//    $import_form2 = new Form();
//    $import_form2->initialize($url_lang . $file_url, 'filter_apply');
//    $import_form2->checkbox('Filters', $checkbox_array);
//    $import_form2->transact('Apply');
//
//    echo '</div>';
//    echo '</div>';
//
//    // Default view of Evaluation List tab
//    echo '<table class="table table-striped sortableTable">';
//    $table_headers = ['text', 'text', 'text', 'text', 'text', 'dates', 'text', 'text'];
//    tableSorter($table_headers);
//
//    if ($show == "current") {
//        if (isset($request['post']['filter_apply']) and $request['post']['filter_apply'] == 'true' and isset($request['db']['Filters'])) {
//            $num_of_columns = 0;
//            echo '<thead><tr>';
//            foreach ($request['db']['Filters'] as $key) {
//                echo '<th>' . $checkbox_array[$key] . '</th>';
//                $num_of_columns++;
//            }
//            echo '</tr></thead>';
//
//            if ($req_ab->num_rows == 0) {
//                echo '<tr><td colspan="' . $num_of_columns . '">No data to be shown</td></tr>';
//            } else {
//                while ($ab = $req_ab->fetch_assoc()) {
//                    echo '<tr>';
//
//                    foreach ($request['db']['Filters'] as $key) {
//                        //                    if($key == 2) {
//                        //                        echo '<td>' . $type_array[$ab[$database_array[$key]]] . '</td>';
//                        //                    }
//                        if ($key == 3) {
//                            if ($ab['dozent_titel'] != '') {
//                                echo '<td>' . $ab['dozent_name'] . ', ' . $ab['dozent_vorname'] . '</td>';
//                            } else {
//                                echo '<td>' . $ab['dozent_name'] . ', ' . $ab['dozent_vorname'] . '</td>';
//                            }
//                        } elseif ($key == 4) {
//                            if (trim((string)$ab[$database_array[$key]], " ") == "") {
//                                echo '<td>N</td>';
//                            } else {
//                                echo '<td>Y</td>';
//                            }
//                        } elseif ($key == 6) {
//                            if ($ab[$database_array[$key]] == 1) {
//                                echo '<td>Active</td>';
//                            } else {
//                                echo '<td>Not Active</td>';
//                            }
//
//                        } elseif ($key == 7) {
//                            if ($ab['dozent_titel'] != '') {
//                                echo '<td>' . $ab['dozent_vorname'] . ', ' . $ab['dozent_name'] . '</td>';
//                            } else {
//                                echo '<td>' . $ab['dozent_vorname'] . ', ' . $ab['dozent_name'] . '</td>';
//                            }
//                        } elseif ($key == 8) {
//
//                            $date = new DateTime($ab['evaluation_time']);
//                            echo '<td>' . ($ab['timestamp'] ? date("d.m.Y H:i:s", $date) : '-') . '</td>';
//                        } else {
//                            echo '<td>' . $ab[$database_array[$key]] . '</td>';
//                        }
//                    }
//                    echo '<td class="col-2">
//                            <a href="' . $url_lang . $file_url . '?edit=' . $ab['id'] . '" class="btn btn-primary"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit') . '</a>
//                            <a href="' . $url_lang . $file_url . '?del=' . $ab['id'] . '" class="btn btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . '</a>
//                         </td>';
//                    echo '</tr>';
//                }
//            }
//
//        } else {
//
//            echo '<thead><tr>';
//            echo '<th class ="sortable">' . $checkbox_array[0] . '</th>'; // First column (not sortable)
//            echo '<th class ="sortable">' . $checkbox_array[1] . '</th>';
//            echo '<th class ="sortable">' . $checkbox_array[2] . '</th>'; // Third column
//            echo '<th class="sortable">' . $checkbox_array[3] . '</th>'; // Fourth column
//            echo '<th class="sortable">' . $checkbox_array[4] . '</th>'; // Fifth column
//            echo '<th class="sortable">' . $checkbox_array[5] . '</th>'; // Sixth column
//            echo '<th class="sortable">' . $checkbox_array[6] . '</th>'; // Seventh column
//            echo '<th class="sortable">' . $checkbox_array[9] . '</th>'; // Eighth column
//            echo '<th class="col-2">' . vars('actions') . '</th>'; // Actions column
//            echo '<th>.</th>';
//            echo '<th>.</th>';
//            echo '</tr></thead>';
//
//
//            if ($req_ab->num_rows == 0) {
//                echo '<tr><td colspan="8">' . 'No data to be shown' . '</td></tr>';
//            } else {
//                while ($ab = $req_ab->fetch_assoc()) {
//                    echo '<tr>';
//
//                    echo '<td>' . $ab['official_id'] . '</td>' . '<td>' . $ab['veranstaltung'] . '</td>';
//
//                    //echo '<td>' . $type_array[$ab['type']] . '</td>';
//                    //echo '<td>' . 'Type ' . $ab['type'] . '</td>';
//                    echo '<td>' . $ab['eval_round'] . '</td>';
//                    if ($ab['dozent_titel'] != '') {
//                        echo '<td>' . $ab['dozent_name'] . ', ' . $ab['dozent_vorname'] . '</td>';
//                    } else {
//                        echo '<td>' . $ab['dozent_name'] . ', ' . $ab['dozent_vorname'] . '</td>';
//                    }
//
//                    if (trim((string)$ab['dozent2_name'], " ") == "") {
//                        echo '<td>N</td>';
//                    } else {
//                        echo '<td>Y</td>';
//                    }
//
//                    //edited
//                    $old_date = $ab['evaluation_time'];
//                    $old_date_timestamp = strtotime((string)$old_date);
//
//                    $new_date = date(' d.m.Y H:i:s', $old_date_timestamp);
//                    echo '<td>' . $new_date . '</td>';
//                    //edited
//                    if ($ab['active'] == 1) {
//                        echo '<td>Active</td>';
//                    } else {
//                        echo '<td>Not Active</td>';
//                    }
//                    echo '<td>' . (!empty($ab['lehrstuhl_name']) ? html_entity_decode((string)$ab['lehrstuhl_name'], ENT_QUOTES | ENT_HTML5, 'UTF-8') : '-') . '</td>';
//                    echo '<td>
//                <a href="' . $url_lang . $file_url . '?edit=' . $ab['id'] . '" class="btn btn-primary"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit') . '</a>
//                <a href="' . $url_lang . $file_url . '?del=' . $ab['id'] . '" class="btn btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . '</a>
//              </td>';
//                    echo '</tr>';
//                }
//            }
//        }
//        echo '</table>';
//        require_once($url_ftp . 'templates/bottom.php');
//    }
//
//
//// Default view of Edits tab
//    if ($show == "backend") {
//
//        $req_ab = $db->query("SELECT a.id, a.official_id, a.active, c.name as eval_round, c.timelimit, a.veranstaltung, a.type, b.name as lehrstuhl_name, a.dozent_titel, a.dozent_vorname, a.dozent_name, a.dozent2_name, a.evaluation_time, u.username,u.firstname,u.lastname, a.timestamp
//        FROM `evaluation__veranstaltung` a
//        JOIN `lehrstuhl` b ON a.lehrstuhl_id = b.id
//        JOIN `evaluation__round` c ON a.round_id = c.id
//        LEFT JOIN `user` u ON a.edit = u.id
//        WHERE (c.timestarting IS NULL OR c.timestarting <= $time)
//        AND c.timelimit > $time");
//        //sort
//
//        if (isset($request['post']['filter_apply']) and $request['post']['filter_apply'] == 'true' and isset($request['db']['Filters'])) {
//            $num_of_columns = 0;
//            echo '<thead><tr>';
//            foreach ($request['db']['Filters'] as $key) {
//                echo '<th>' . $checkbox_array[$key] . '</th>';
//                $num_of_columns++;
//            }
//            echo '</tr></thead>';
//
//            if ($req_ab->num_rows == 0) {
//                echo '<tr><td colspan="' . $num_of_columns . '">No data to be shown</td></tr>';
//            } else {
//                while ($ab = $req_ab->fetch_assoc()) {
//                    echo '<tr>';
//
//                    foreach ($request['db']['Filters'] as $key) {
//                        //                    if($key == 2) {
//                        //                        echo '<td>' . $type_array[$ab[$database_array[$key]]] . '</td>';
//                        //                    }
//
//                        if ($key == 3) {
//                            if ($ab['dozent_titel'] != '') {
//                                echo '<td>' . $ab['dozent_name'] . ', ' . $ab['dozent_vorname'] . '</td>';
//                            } else {
//                                echo '<td>' . $ab['dozent_name'] . ', ' . $ab['dozent_vorname'] . '</td>';
//                            }
//                        } elseif ($key == 4) {
//                            if (trim((string)$ab[$database_array[$key]], " ") == "") {
//                                echo '<td>N</td>';
//                            } else {
//                                echo '<td>Y</td>';
//                            }
//                        } elseif ($key == 6) {
//                            if ($ab[$database_array[$key]] == 1) {
//                                echo '<td>Active</td>';
//                            } else {
//                                echo '<td>Not Active</td>';
//                            }
//                        } elseif ($key == 7) {
//                            if ($ab['dozent_titel'] != '') {
//                                echo '<td>' . $ab['dozent_vorname'] . ', ' . $ab['dozent_name'] . '</td>';
//                            } else {
//                                echo '<td>' . $ab['dozent_vorname'] . ', ' . $ab['dozent_name'] . '</td>';
//                            }
//                        } elseif ($key == 8) {
//                            echo '<td>' . ($ab['timestamp'] ? date("d.m.Y H:i:s ", $ab['timestamp']) : '-') . '</td>';
//                        } else {
//                            echo '<td>' . $ab[$database_array[$key]] . '</td>';
//                        }
//                    }
//
//                    echo '</tr>';
//                }
//            }
//        }  // if filters not set
//        else {
//            // table header
//            echo '<thead><tr>';
//
//            echo '<th class="sortable" >' . $checkbox_array[0] . '</th>';
//            echo '<th class="sortable">' . $checkbox_array[1] . '</th>';
//            echo '<th class="sortable">' . $checkbox_array[2] . '</th>';
//            echo '<th class="sortable">' . $checkbox_array[3] . '</th>';
//            echo '<th class="sortable">' . $checkbox_array[4] . '</th>';
//            echo '<th class="sortable">' . $checkbox_array[5] . '</th>';
//            echo '<th class="sortable">' . $checkbox_array[6] . '</th>';
//            echo '<th class="sortable">' . $checkbox_array[7] . '</th>';
//            echo '<th class="sortable">' . $checkbox_array[8] . '</th>';
//            echo '<th class="sortable">' . $checkbox_array[9] . '</th>';
//
//            // Add the sortable class to the relevant columns
//            echo '</tr></thead>';
//
//            if ($req_ab->num_rows == 0) {
//                echo '<tr><td colspan="8">' . 'No data to be shown' . '</td></tr>';
//            } else {
//                while ($ab = $req_ab->fetch_assoc()) {
//                    echo '<tr>';
//
//                    echo '<td>' . $ab['official_id'] . '</td>' . '<td>' . $ab['veranstaltung'] . '</td>';
//
//                    echo '<td>' . $ab['eval_round'] . '</td>';
//                    if ($ab['dozent_titel'] != '') {
//                        echo '<td>' . $ab['dozent_name'] . ', ' . $ab['dozent_vorname'] . '</td>';
//                    } else {
//                        echo '<td>' . $ab['dozent_name'] . ', ' . $ab['dozent_vorname'] . '</td>';
//                    }
//
//                    if (trim((string)$ab['dozent2_name'], " ") == "") {
//                        echo '<td>N</td>';
//                    } else {
//                        echo '<td>Y</td>';
//                    }
//
//
//                    //edited
//                    $old_dateA = $ab['evaluation_time'];              // returns Saturday, January 30 10 02:06:34
//                    $old_date_timestampA = strtotime((string)$old_dateA);
//                    $new_dateA = date(' d.m.Y H:i:s', $old_date_timestampA);
//                    echo '<td>' . $new_dateA . '</td>';
//                    //edited
//                    if ($ab['active'] == 1) {
//                        echo '<td>Active</td>';
//                    } else {
//                        echo '<td>Not Active</td>';
//                    }
//                    // username (edited by)
//
//                    echo '<td>' . ($ab['lastname'] . ', ' . $ab['firstname'] ?? '-') . '</td>';
//                    // timestamp
//                    echo '<td>' . ($ab['timestamp'] ? date("d.m.Y H:i:s ", $ab['timestamp']) : '-') . '</td>';
//                    //chair
//                    echo '<td>' . (!empty($ab['lehrstuhl_name']) ? html_entity_decode((string)$ab['lehrstuhl_name'], ENT_QUOTES | ENT_HTML5, 'UTF-8') : '-') . '</td>';
//                    echo '</tr>';
//                }
//            }
//        }
//        echo '</table>';
//        require_once($url_ftp . 'templates/bottom.php');
//    }
//}


//if (isset($request['get']['del'])) {
//    $controller->delete($request);
////    if ((int)$request['db']['del'] > 0) {
////        $evaluation = $db->query("SELECT a.*, r.name AS eval_round FROM evaluation__veranstaltung AS a JOIN evaluation__round AS r ON a.round_id = r.id WHERE a.active AND a.id='" . $request['db']['del'] . " ' ");
////        if ($evaluation->num_rows != 1) {
////            $_SESSION['error'] = vars('not_found');
////            redirect($url_lang . $file_url);
////        }
////        $evl = $evaluation->fetch_assoc();
////    }
////    if (isset($request['db']['submit'])) {
////        $db->query("UPDATE evaluation__veranstaltung SET active=0 WHERE id='" . $request['db']['del'] . "'");
////        $_SESSION['success'] = vars('entry_deleted');
////        redirect($url_lang . $file_url);
////    }
////    if (!isset($request['db']['submit'])) {
////        require_once($url_ftp . 'templates/top.php');
////
////        echo '<h2>' .vars('Evaluation round - Settings') . '</h2>';
////        echo '<h3>' .vars('delete') . '</h3>';
////
////        $del_conf = new Form();
////        $del_conf->initialize($url_lang . $file_url . '?del=' . $request['db']['del'], 'submit');
////        $del_conf->input_fixed(vars('veranstaltung'), $evl['veranstaltung']);
////        $del_conf->input_fixed(vars('dozent_titel'), $evl['dozent_titel']);
////        $del_conf->input_fixed(vars('dozent_name'), $evl['dozent_name']);
////        $del_conf->input_fixed(vars('dozent_vorname'), $evl['dozent_vorname']);
////        $del_conf->input_fixed(vars('eval_round'), $evl['eval_round']);
////        $del_conf->input_fixed(vars('official_id'), $evl['official_id']);
////        $del_conf->input_fixed(vars('evaluation_time'), $evl['evaluation_time']);
////        $del_conf->transact(vars('delete'), $url_lang . $file_url);
////
////        require_once($url_ftp . 'templates/bottom.php');
////    }
//}
//
//if (isset($request['db']['edit'])) {
//    $eva_req = $db->query("SELECT a.*, r.name AS eval_round FROM evaluation__veranstaltung AS a JOIN evaluation__round AS r ON a.round_id = r.id WHERE a.active AND a.id='" . $request['db']['edit'] . " ' ");
//    if ($eva_req->num_rows != 1) {
//        $_SESSION['error'] = vars('not_found');
//        redirect($url_lang . $file_url);
//    } else {
//        $eva = $eva_req->fetch_assoc();
//
//        $fields = ['imported', 'type', 'studiengang', 'abschluss', 'veranstaltung', 'lehrveranstaltung_teilnehmer', 'vl_type', 'tumonlinelv', 'dozent_mail', 'dozent_titel', 'dozent2_mail', 'dozent2_titel', 'dozent3_mail', 'dozent3_titel', 'dozent4_mail', 'dozent4_titel', 'dozent5_mail', 'dozent5_titel', 'comment', 'evaluation_date', 'evaluation_time'];
//        foreach ($fields as $tmp_arr) {
//            $request['post'][$tmp_arr] ??= '';
//            $repair[$tmp_arr] = false;
//        }
//        if (isset($request['db']['submit'])) {
//            $error = 0;
//            $error_append = '';
//            if (empty($request['db']['veranstaltung']) or strlen((string) $request['db']['veranstaltung']) > 200) {
//                $error++;
//                $error_append = vars('error_veranstaltung');
//                $repair['veranstaltung'] = true;
//            }
//            if (empty($request['post']['tumonlinelv'])) {
//                $request['db']['tumonlinelv'] = $eva['tumonlinelv'];
//            } elseif (strlen((string) $request['db']['veranstaltung']) > 20) {
//                $error_append = vars('error_tumonlinelv');
//                $repair['tumonlinelv'] = true;
//            }
//            if ($request['post']['vl_type'] < 1 or !array_key_exists($request['post']['vl_type'], $vl_type_options)) {
//                $error++;
//                $error_append = vars('error_vl_type');
//                $repair['vl_type'] = true;
//            }
//            $dozent = get_tum_credentials($request['post']['dozent_mail']);
//            if (empty($request['post']['dozent_mail']) or !$dozent) {
//                $error++;
//                $repair['dozent_mail'] = true;
//            }
//            if (!empty($request['post']['dozent2_mail'])) {
//                $dozent2 = get_tum_credentials($request['post']['dozent2_mail']);
//                if (!$dozent2) {
//                    $error++;
//                    $repair['dozent2_mail'] = true;
//                }
//            }
//            if (!empty($request['post']['dozent3_mail'])) {
//                $dozent3 = get_tum_credentials($request['post']['dozent3_mail']);
//                if (!$dozent3) {
//                    $error++;
//                    $repair['dozent3_mail'] = true;
//                }
//            }
//            if (!empty($request['post']['dozent4_mail'])) {
//                $dozent4 = get_tum_credentials($request['post']['dozent4_mail']);
//                if (!$dozent4) {
//                    $error++;
//                    $repair['dozent4_mail'] = true;
//                }
//            }
//            if (!empty($request['post']['dozent5_mail'])) {
//                $dozent5 = get_tum_credentials($request['post']['dozent5_mail']);
//                if (!$dozent5) {
//                    $error++;
//                    $repair['dozent5_mail'] = true;
//                }
//            }
//
//            $eval_time_selected = '';
//            if ($prop_round[$eva['round_id']]['individual_times']) {
//                $eval_time_selected_ts = valid_date_time($request['post']['evaluation_date'] . ' ' . $request['post']['evaluation_time']);
//                if (!$eval_time_selected_ts) {
//                    $error++;
//                    $repair['evaluation_date'] = true;
//                    $repair['evaluation_time'] = true;
//                } else {
//                    $eval_time_selected = "evaluation_time = '".$eval_time_selected_ts->format('Y/m/d H:i:s')."',";
//
//                    if ($eval_time_selected_ts < $prop_round[$get_round]['eva_start'] or $eval_time_selected_ts > $prop_round[$get_round]['eva_end']) {
//                        $error++;
//                        $repair['evaluation_date'] = true;
//                    }
//                }
//            }
//
//            if ($error > 0) {
//                unset($request['db']['submit']);
//                $request['sess']['error'] = vars('enter_valid_data');
//                $request['sess']['error'] .= ' ' . $error_append;
//            } else {
//                $dozent2_lastname = $dozent2['lastname'] ?? '';
//                $dozent2_firstname = $dozent2['firstname'] ?? '';
//                $dozent2_mail = $dozent2['mail'] ?? '';
//                $dozent2_tumid = $dozent2['id'] ?? '';
//                $dozent2_title = $dozent2['title'] ?? '';
//                $dozent3_lastname = $dozent3['lastname'] ?? '';
//                $dozent3_firstname = $dozent3['firstname'] ?? '';
//                $dozent3_mail = $dozent3['mail'] ?? '';
//                $dozent3_tumid = $dozent3['id'] ?? '';
//                $dozent3_title = $dozent3['title'] ?? '';
//                $dozent4_lastname = $dozent4['lastname'] ?? '';
//                $dozent4_firstname = $dozent4['firstname'] ?? '';
//                $dozent4_mail = $dozent4['mail'] ?? '';
//                $dozent4_tumid = $dozent4['id'] ?? '';
//                $dozent4_title = $dozent4['title'] ?? '';
//                $dozent5_lastname = $dozent5['lastname'] ?? '';
//                $dozent5_firstname = $dozent5['firstname'] ?? '';
//                $dozent5_mail = $dozent5['mail'] ?? '';
//                $dozent5_tumid = $dozent5['id'] ?? '';
//                $dozent5_title = $dozent5['title'] ?? '';
//                $internal_unique = $eva['round_id'].'_'.$request['db']['tumonlinelv'].'_'.$request['db']['vl_type'];
//
//                $myquery = "UPDATE evaluation__veranstaltung SET
//                    internal_unique='".$internal_unique."',
//                    veranstaltung='" . $request['db']['veranstaltung'] . "',
//                    type='" . $request['db']['vl_type'] . "',
//                    tumonlinelv='" . $request['db']['tumonlinelv'] . "',
//                    dozent_titel='" . $dozent['title'] . "',
//                    dozent_name='" . $dozent['lastname'] . "',
//                    dozent_vorname='" . $dozent['firstname'] . "',
//                    dozent_mail='" . $dozent['mail'] . "',
//                    dozent2_titel='" . $dozent2_title . "',
//                    dozent2_name='" . $dozent2_lastname . "',
//                    dozent2_vorname='" . $dozent2_firstname . "',
//                    dozent2_mail='" . $dozent2_mail . "',
//                    dozent2_tumid='" . $dozent2_tumid . "',
//                    dozent3_titel='" . $dozent3_title . "',
//                    dozent3_name='" . $dozent3_lastname . "',
//                    dozent3_vorname='" . $dozent3_firstname . "',
//                    dozent3_mail='" . $dozent3_mail . "',
//                    dozent3_tumid='" . $dozent3_tumid . "',
//                    dozent4_titel='" . $dozent4_title . "',
//                    dozent4_name='" . $dozent4_lastname . "',
//                    dozent4_vorname='" . $dozent4_firstname . "',
//                    dozent4_mail='" . $dozent4_mail . "',
//                    dozent4_tumid='" . $dozent4_tumid . "',
//                    dozent5_titel='" . $dozent5_title . "',
//                    dozent5_name='" . $dozent5_lastname . "',
//                    dozent5_vorname='" . $dozent5_firstname . "',
//                    dozent5_mail='" . $dozent5_mail . "',
//                    dozent5_tumid='" . $dozent5_tumid . "',
//                    comment='" . $request['db']['comment'] . "',
//                    ".$eval_time_selected."
//                    edit='" . $userdata['id'] . "',
//                    timestamp='" . $time . "' WHERE id='" . $request['db']['edit'] . "' AND lehrstuhl_id='" . $userdata['org'] . "'";
//                $db->query($myquery);
//                $_SESSION['success'] = vars('success_entriesupd');
//                redirect($url_lang . $file_url);
//            }
//        }
//        if (!isset($request['db']['submit'])) {
//            $date_eval = new DateTime($eva['evaluation_time']);
//
//            require_once(__DIR__ . '/templates/top.php');
//            echo content(41);
//
//            $lehrev_edit = new Form();
//            $lehrev_edit->initialize($url_lang . $file_url . '?edit=' . $request['db']['edit'], 'submit');
//
//            echo '<h3>'.vars('veranstaltung').'</h3>';
//            $lehrev_edit->input('veranstaltung', $eva['veranstaltung'], $repair['veranstaltung']);
//            if ($eva['imported']) {
//                $lehrev_edit->input_fixed(vars('tumonlinelv'), $eva['tumonlinelv']);
//            } else {
//                $lehrev_edit->input('tumonlinelv', $eva['tumonlinelv'], $repair['tumonlinelv']);
//            }
//            echo content(39);
//            $lehrev_edit->select('vl_type', $vl_type_options, $eva['type'], $repair['vl_type']);
//            $lehrev_edit->textarea('comment', $eva['comment'], $repair['comment'], null, null, null, vars('eva_comment'));
//
//            echo content(129);
//
//            echo '<h3>'.vars('dozent').'</h3>';
//            $lehrev_edit->input('dozent_mail', $eva['dozent_mail'], $repair['dozent_mail']);
//            $dozent_string = !empty($eva['dozent_name']) ? $eva['dozent_titel'].' '.$eva['dozent_name'].' '.$eva['dozent_vorname'].' <i>(wird automatisch aktualisiert)</i>' : '';
//            $dozent_string =  (!empty($dozent) & !$repair['dozent_mail']) ? $dozent['title'].''.$dozent['lastname'].', '.$dozent['firstname'].' <i>(wird automatisch aktualisiert)</i>' : $dozent_string;
//            $lehrev_edit->input_fixed(vars('name'), $dozent_string);
//
//
//            echo '<h3>'.vars('dozent1').' ('.vars('optional').')</h3>';
//            $lehrev_edit->input('dozent2_mail', $eva['dozent2_mail'], $repair['dozent2_mail'], null, null, null, vars('email'));
//            $dozent2_string = (!empty($eva['dozent2_mail']) & !$repair['dozent2_mail']) ? $eva['dozent2_titel'].' '.$eva['dozent2_name'].', '.$eva['dozent2_vorname'].' <i>(wird automatisch aktualisiert)</i>' : '';
//            $lehrev_edit->input_fixed(vars('name'), $dozent2_string);
//
//
//            echo '<h3>'.vars('dozent2').' ('.vars('optional').')</h3>';
//            $lehrev_edit->input('dozent3_mail', $eva['dozent3_mail'], $repair['dozent3_mail'], null, null, null, vars('email'));
//            $dozent3_string = (!empty($eva['dozent3_mail']) & !$repair['dozent3_mail']) ? $eva['dozent3_titel'].' '.$eva['dozent3_name'].', '.$eva['dozent3_vorname'].' <i>(wird automatisch aktualisiert)</i>' : '';
//            $lehrev_edit->input_fixed(vars('name'), $dozent3_string);
//
//
//            echo '<h3>'.vars('dozent3').' ('.vars('optional').')</h3>';
//            $lehrev_edit->input('dozent4_mail', $eva['dozent4_mail'], $repair['dozent4_mail'], null, null, null, vars('email'));
//            $dozent4_string = (!empty($eva['dozent4_mail']) & !$repair['dozent4_mail']) ? $eva['dozent4_titel'].' '.$eva['dozent4_name'].', '.$eva['dozent4_vorname'].' <i>(wird automatisch aktualisiert)</i>' : '';
//            $lehrev_edit->input_fixed(vars('name'), $dozent4_string);
//
//
//            echo '<h3>'.vars('dozent4').' ('.vars('optional').')</h3>';
//            $lehrev_edit->input('dozent5_mail', $eva['dozent5_mail'], $repair['dozent5_mail'], null, null, null, vars('email'));
//            $dozent5_string = (!empty($eva['dozent5_mail']) & !$repair['dozent5_mail']) ? $eva['dozent5_titel'].' '.$eva['dozent5_name'].', '.$eva['dozent5_vorname'].' <i>(wird automatisch aktualisiert)</i>' : '';
//            $lehrev_edit->input_fixed(vars('name'), $dozent5_string);
//
//
//            echo '<h3>'.vars('eva_timeframe').'</h3>';
//            echo '<p>'.$prop_round[$eva['round_id']]['eva_start']->format('d.m.Y').' - '.$prop_round[$eva['round_id']]['eva_end']->format('d.m.Y').'</p>';
//            if ($prop_round[$eva['round_id']]['individual_times']) {
//                $lehrev_edit->input_date('evaluation_date', $date_eval->format('d.m.Y'), $repair['evaluation_date']);
//                $lehrev_edit->input_time('evaluation_time', $date_eval->format('H:i'), $repair['evaluation_date']);
//            }
//            $lehrev_edit->transact(vars('save'), $url_lang . $file_url);
//            require_once($url_ftp . 'templates/bottom.php');
//
//        }
//    }
//}
