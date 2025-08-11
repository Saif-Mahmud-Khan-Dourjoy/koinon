<?php

global $db, $request;

use koinon\core_infrastructure\models\SchoolManagmentModel;
use koinon\core_infrastructure\controllers\SchoolManagmentController;

const koinon_cms = true;

$access = 6;
$rights = 0;
require_once(__DIR__.'/../includes/global.php');

$filename   = 'schools_mgmt';
$dir		= 'index';
$subdir     = 'administration';
$file_url   = 'Administration/Schools';

$model = new SchoolManagmentModel($db);
$controller = new SchoolManagmentController($model);

$controller->handleRequest($request);

//if (isset($request['get']['del'])) {
//    if ((int)$request['db']['del'] > 0) {
//        /* retain if connected to department or studiengang_buendel */ // #720
//        // separate ifs for better performance
//        $department_count	= $db->query("SELECT * FROM department WHERE school_id='".$db->real_escape_string($request['db']['del'])."' AND active")->num_rows;
//        if ($department_count > 0) {
//            $_SESSION['error']	= vars('cannot_delete');
//            redirect($url_lang.$file_url);
//        }
//        $buendel_count	= $db->query("SELECT * FROM studiengang_buendel WHERE school_id='".$db->real_escape_string($request['db']['del'])."' AND active")->num_rows;
//        if ($buendel_count > 0) {
//            $_SESSION['error']	= vars('cannot_delete');
//            redirect($url_lang.$file_url);
//        }
//
//        $school_req = $db->query("SELECT * FROM school_mgmt WHERE active  AND id='" . $db->real_escape_string($request['db']['del']) . "'");
//        if ($school_req->num_rows != 1) {
//            $_SESSION['error'] = vars('not_found');
//            redirect($url_lang . $file_url);
//        }
//    }
//
//    $school = $school_req->fetch_assoc();
//
//    if (isset($request['db']['submit'])) {
//        $db->query("UPDATE school_mgmt SET active=0 WHERE  id='" . $db->real_escape_string($request['db']['del']) . "'");
//        $_SESSION['success'] = vars('entry_deleted');
//        redirect($url_lang . $file_url);
//    }
//    if (!isset($request['db']['submit'])) {
//        $school_del = new PolyForm();
//        echo '<h1>' . vars('new_school') . '</h1>';
//
//        echo '<h2>' . vars('delete') . '</h2>';
//
//        $school_del->initialize($url_lang . $file_url . '?del=' . $request['db']['del'], 'submit');
//        $school_del->input_fixed(vars('name'), $db->real_escape_string($school['name']));
//        $school_del->input_fixed(vars('abbreviation'), $db->real_escape_string($school['abbreviation']));
//        $school_del->input_fixed(vars('org_id'), $db->real_escape_string($school['org_id']));
//        $school_del->input_fixed(vars('org_num'), $db->real_escape_string($school['org_num']));
//        $school_del->input_fixed(vars('email'), $db->real_escape_string($school['email']));
//
//        $school_del->transact(vars('delete'), $url_lang . $file_url);
//
//    }
//}
//
//if (isset($request['get']['edit'])) {
//    $fields = ['name', 'abbreviation', 'org_id', 'org_num', 'email'];
//    foreach ($fields as $tmp_arr) {
//        $request['db'][$tmp_arr] ??= '';
//        $repair[$tmp_arr] = false;
//    }
//
//    if ((int)$request['db']['edit'] > 0) {
//        $school_req = $db->query("SELECT * FROM school_mgmt WHERE active AND id='" . $request['db']['edit'] . "'");
//        if ($school_req->num_rows != 1) {
//            $_SESSION['error'] = vars('not_found');
//            redirect($url_lang . $file_url);
//        }
//        $school = $school_req->fetch_assoc();
//    }
//
//
//    if (!isset($request['db']['submit'])) {
//        if ((int)$request['db']['edit'] > 0) {
//            $request['db']['name'] = $school['name'];
//            $request['db']['abbreviation'] = $school['abbreviation'];
//            $request['db']['org_id'] = $school['org_id'];
//            $request['db']['org_num'] = $school['org_num'];
//            $request['db']['email'] = $school['email'];
//        }
//
//        $edit_school = new PolyForm();
//        echo '<h1>' . vars('new_school') . '</h1>';
//        if ($request['db']['edit'] != null) {
//            echo '<h2>' . vars('edit') . '</h2>';
//        }
//        echo '<br><br><br><br>';
//
//        $edit_school->initialize($url_lang . $file_url . '?edit=' . $request['db']['edit']);
//
//        $edit_school->add(
//            (new FormField('name'))
//                ->setDefaultValue($request['db']['name'] ?? '')
//                ->setRequired(true)
//        );
//
//        $edit_school->add(
//            (new FormField('abbreviation'))
//                ->setDefaultValue($request['db']['abbreviation'] ?? '')
//                ->setRequired(true)
//        );
//
//        $edit_school->add(
//            (new FormField('org_id'))
//                ->setDefaultValue($request['db']['org_id'] ?? '')
//                ->setRequired(true)
//        );
//
//        $edit_school->add(
//            (new FormField('org_num'))
//                ->setDefaultValue($request['db']['org_num'] ?? '')
//                ->setRequired(true)
//        );
//
//        $validate_mail = function ($data, $name) {
//            if (preg_match("/\A\S{1,193}@((\w*\.)?tum\.de|mytum\.de)\Z/", (string)$data)) {
//                return 0;
//            }
//            return vars('error_tum_email_invalid_ansprechpartner');
//        };
//
//        $edit_school->add(
//            (new FormField('email'))
//                ->setDefaultValue($request['db']['email'] ?? '')
//                ->setRequired(true)
//                ->setValidation(function ($value) use ($validate_mail) {
//                    // First, check the default email validation
//                    if (!valid_email($value)) {
//                        return 'Please provide a valid email.';
//                    }
//                    // Then apply the TUM-specific validation
//                    return $validate_mail($value, 'email');
//                })
//        );
//
//        $edit_school->transact(vars('submit'), $url_lang . $file_url);
//
//        if ($edit_school->isFilled()) {
//            $error = 0;
//
//            $name = $_POST['name'] ?? '';
//            $abbreviation = $_POST['abbreviation'] ?? '';
//            $org_id = $_POST['org_id'] ?? '';
//            $org_num = $_POST['org_num'] ?? '';
//            $email = $_POST['email'] ?? '';
//
//            if (empty($name) || empty($abbreviation) ||
//                empty($org_id) || empty($org_num) ||
//                !filter_var($email, FILTER_VALIDATE_EMAIL)) {
//                $error++;
//                unset($request['submit']);
//                $request['sess']['error'] = vars('enter_valid_data');
//            }
//
//            // Proceed if no validation errors
//            if ($error === 0) {
//                // Determine if it's an update or insert operation
//                $inserttype = (int)$request['db']['edit'] > 0 ? 'UPDATE' : 'INSERT INTO';
//                $where_statement1 = (int)$request['db']['edit'] > 0 ? " WHERE id='" . $request['db']['edit'] . "'" : '';
//
//                // Construct and execute the query with updated values
//                $myquery = "$inserttype school_mgmt SET
//                name='$name',
//                abbreviation='$abbreviation',
//                org_id='$org_id',
//                org_num='$org_num',
//                email='$email'
//                $where_statement1";
//
//                echo "Executing Query: $myquery<br>";
//
//                // Execute the query
//                if ($db->query($myquery) === false) {
//                    echo "Database error: " . $db->error;
//                } else {
//                    // Check if any rows were affected
//                    if ($db->affected_rows === 0) {
//                        echo "Warning: Query executed, but no rows were affected. Please verify the input data.";
//                    } else {
//                        $_SESSION['success'] = vars('success_entriesupd');
//                        redirect($url_lang . $file_url);
//                    }
//                }
//            }
//        }
//    }
//}
//
//
//if (!isset($request['get']['del']) && !isset($request['get']['edit'])) {
//    require_once $url_ftp.'templates/top.php';
//    echo '<h1>'.vars('schools_title').'</h1>';
//    echo '<p>'.vars('schools_content').'</p>';
//
//    echo '<div><a href="' . $url_lang . $file_url . '?edit" class="btn btn-primary me-2"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('new_school') . '</a></div>';
//    echo '<br>';
//
//    $school_req = $db->query("SELECT * FROM school_mgmt WHERE active");
//
//    echo '<table class="table table-striped sortableTable">';
//    $table_headers = ['text', 'text', 'text', 'dates', 'text', 'text', 'text', 'text'];
//    tableSorter($table_headers);
//
//    echo '<thead><tr><th class="sortable">' . vars('Name') . '</th><th class="sortable">' . vars('abbreviation') . '</th><th class="sortable">' . vars('org_num') . '</th><th class="sortable">' . vars('org_id') . '</th><th>' . vars('actions') . '</th></tr></thead>';
//    while ($school = $school_req->fetch_assoc()) {
//        echo '<tr>';
//        echo '<td>' . $db->real_escape_string($school['name']) . '</td>';
//        echo '<td>' . $db->real_escape_string($school['abbreviation']) . ' </td>';
//        echo '<td>' . $db->real_escape_string($school['org_num']) . '</td>';
//        echo '<td>' . $db->real_escape_string($school['org_id']) . '</td>';
//
//        // Actions column
//        echo '<td>';
//        echo '<a href="' . $url_lang . $file_url . '?edit=' . $db->real_escape_string($school['id']) . '" class="btn btn-primary"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit') . '</a> ';
//        echo '<a href="' . $url_lang . $file_url . '?del=' . $db->real_escape_string($school['id']) . '" class="btn btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> '.vars('delete').'</a> ';
//        echo '</td>';
//
//        echo '</tr>';
//    }
//    echo '</table>';
//
//    echo '<p><a href="' . $url_lang . 'Administration/Dashboard' . '" class="btn btn-secondary">' . vars('back') . '</a></p>';
//    require_once $url_ftp.'templates/bottom.php';
//}
