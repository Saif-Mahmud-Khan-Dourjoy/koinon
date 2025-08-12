<?php

global $request, $db, $url, $user_type, $config, $userdata, $userrights;
const koinon_cms = true;

$access	=	0;
$rights = 0;
require_once('includes/global.php');

$filename	=	'download';
$dir		=	'';


if ($request['get']['type'] == 'data') {
    $file_qry = "SELECT * FROM filemanager__files WHERE id='".$request['db']['file']."'";
    $file_db_query = $db->query($file_qry);
    $file_db = $file_db_query->fetch_assoc();

    if ($file_db_query->num_rows != 1) {
        $_SESSION['error'] = vars('file_not_found').'<br />'.vars('er_contact_admin');
        redirect($url.'error/404');
    } elseif ($user_type == 0 and $user_type < $file_db['rights']) {
        $redir	= base64_encode(substr((string) $_SERVER['REQUEST_URI'], 1));
        $_SESSION['info'] = 'Sie müssen sich einloggen um auf diese Ressource zugreifen zu können.';
        redirect($url.'login.php?r='.$redir);
    } elseif ($user_type > 0 and $user_type < $file_db['rights']) {
        $_SESSION['error'] = vars('lack_rights').'<br />'.vars('er_contact_admin');
        redirect($url.'error/403');
    } else {
        // Set headers
        $filename = urlencode((string) $file_db['title']);
        header("Cache-Control: public");
        header("Content-Description: File Transfer");
        header("Content-Disposition: attachment; filename=".$filename.".".$file_db['extension']);
        header("Content-Type: ".$file_db['mime']."");
        header("Content-Transfer-Encoding: binary");
        readfile($config['upload_dir'].'/'.$file_db['foldername'].'/'.$file_db['filename']);
    }
} elseif ($request['get']['type'] == 'lehrauftrag-renewal') {
    $file_qry = $db->query("SELECT round_id, dozent_id, file_personalbogen, file_additionaldata FROM lehrauftrag__verlaengerung WHERE id='".$request['db']['la_id']."'");
    $la_db = $file_qry->fetch_assoc();
    if ($user_type > 3 and isset($request['db']['dl']) and $file_qry->num_rows == 1) {
        $file_name = $request['db']['dl'] == 'personal' ? $la_db['file_personalbogen'] : $la_db['file_additionaldata'];
        $link = $la_db['dozent_id'].'/'.$la_db['round_id'].'/'.$file_name;

        header("Cache-Control: public");
        header("Content-Description: File Transfer");
        header('Content-Disposition: attachment; filename="'.$la_db['dozent_id'].'_'.$file_name.'"');
        header("Content-Type: application/pdf");
        header("Content-Transfer-Encoding: binary");
        readfile($config['lehrauftrag_dir'].$link);
    } else {
        $_SESSION['error'] = vars('download_rights').'<br />'.vars('er_contact_admin');
        redirect($url.'error/403');
    }
} elseif ($request['get']['type'] == 'lehrauftrag') {
    $file_id = $request['db']['file'];
    $filter = "";
    if (strcmp((string) $file_id, 'all_files') == 0) {
        $filter .= 'id = '.$request['db']['la_id'];
        /* $possibly_vl_la = $db->query("SELECT file_personalbogen, file_additionaldata, round_id
                                             FROM lehrauftrag__verlaengerung as v
                                             WHERE dozent_id =".$request['db']['la_id'] ."
                                             AND v.round_id = (SELECT MAX(v2.round_id) FROM lehrauftrag__verlaengerung as v2 WHERE v2.dozent_id = v.dozent_id)");
         $vl_la_files = $possibly_vl_la->fetch_assoc();*/
    } else {
        $filter = $request['db']['id'];
    }
    $la_db = $db->execute_query("SELECT la.*, f.type as file_type FROM lehrauftraege__new la  JOIN lehrauftraege__files__new f ON f.id = ?  WHERE la.id = ? LIMIT 1", [$file_id, $filter])->fetch_assoc();

    $file_names = [];
    if (!empty($la_db['id']) and $user_type > 3) {
        $file = 'ED-LA-'.$la_db['id'].'_';

        $header_filename = $la_db['file_type'] . '.pdf';
        $application_content = 'pdf';
        if ($file_id == 'all_files') {
            $file_names = [
                $la_db['file_publication_list'],
                $la_db['file_certificate'],
                $la_db['file_scientology'],
                $la_db['file_verfassung'],
                $la_db['file_personalbogen'],
                $la_db['file_general_justification'],
                $la_db['file_module_description'],
                $la_db['file_remuneration_justification'],
                $la_db['file_pflichtfach'],
                $la_db['file_cv'],

            ];
            /*$vl_file_names = [];
            if ($possibly_vl_la->num_rows > 0) {//if la was renewed
                $vl_file_names[] = $vl_la_files['file_personalbogen'];
                $vl_file_names[] = $vl_la_files['file_additionaldata'];
            }*/
            $dirpath = $config['lehrauftrag_dir'] . $la_db['id'] . '/';
            $zip = new ZipArchive();
            $zip_name = $dirpath . 'ED-LA-' . $la_db['id'] . '_all_data.zip';
            if ($zip->open($zip_name, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
                foreach ($file_names as $file_temp) {
                    if (file_exists($dirpath . $file_temp) and is_file($dirpath . $file_temp) and is_readable($dirpath . $file_temp)) {
                        $zip->addFile($dirpath . $file_temp, basename($dirpath . $file_temp));
                    }
                }
                /*foreach ($vl_file_names as $file_temp) {
                    $vlfilepath = $config['lehrauftrag_dir'] . $la_db['id'] . "/" . $vl_la_files['round_id'] . "/" . $file_temp;
                    if (file_exists($vlfilepath) and is_file($vlfilepath) and is_readable($vlfilepath)) {
                        $zip->addFile($vlfilepath, basename($vlfilepath));
                    }
                }*/
                if ($zip->numFiles == 0) {
                    $_SESSION['error'] = vars('no_files');
                    $lang = 'en';
                    if ($_SESSION['language'] == 'en' || $_SESSION['language'] == 'de') {
                        $lang = $_SESSION['language'];
                    }
                    redirect($url . $lang . '/Lehrauftraege/Verwaltung/Export/?et=4&');
                }
                $zip->close();
            }
            $header_filename = basename($zip_name);
            $application_content = 'zip';
        }
        header("Cache-Control: public");
        header("Content-Description: File Transfer");
        header('Content-Disposition: attachment; filename=' . $header_filename);
        header("Content-Type: application/" . $application_content);
        header("Content-Transfer-Encoding: binary");
        if ($file_id != 'all_files') {
            $filename = $la_db['dozent_id'] . '_' . $la_db['round_id'] .'_' . $la_db['id'] .'_'. $file_id . '.pdf';
            if (is_file($config['lehrauftrag_dir'] . $la_db['dozent_id'] . '/' . $la_db['round_id'] .'/' . $la_db['id'] .'/'. $filename)) {
                readfile($config['lehrauftrag_dir'] . $la_db['dozent_id'] . '/' . $la_db['round_id'] .'/' . $la_db['id'] .'/'. $filename);
            } else {
                $_SESSION['error'] = vars('error_downloading_file').'<br />'.vars('er_contact_admin');
                redirect($url);
            }
        } else {
            readfile($zip_name);
            unlink($zip_name);
        }
    } else {
        $_SESSION['error'] = vars('download_rights').'<br />'.vars('er_contact_admin');
        redirect($url.'error/403');
    }
} elseif ($request['get']['type'] == 'studienpreis') {
    $file_name = $request['db']['file'];
    $lp_db_query = $db->query("SELECT id, award_id, round_id, file_thesis FROM lehre__preise__nominations WHERE id='".$file_name."' LIMIT 1");
    $lp_db = $lp_db_query->fetch_assoc();

    if (!empty($lp_db['id']) and $user_type > 3) {
        if ($request['get']['art'] == 'thesis') {
            $file = $lp_db['file_thesis'];
        }

        header("Cache-Control: public");
        header("Content-Description: File Transfer");
        header('Content-Disposition: attachment; filename="'.$file.'"');
        header("Content-Type: application/pdf");
        header("Content-Transfer-Encoding: binary");
        readfile($config['studienpreise_dir'].$lp_db['round_id'].'/'.$file);
    } else {
        $_SESSION['error'] = vars('download_rights').'<br />'.vars('er_contact_admin');
        redirect($url.'error/403');
    }
} elseif ($request['get']['type'] == 'attest') {
    if ($user_type > 3 and in_array(13, $userrights)) {
        $attest_req = $db->query("SELECT verlaengerung_attest FROM lehre__abschlussarbeiten WHERE id='".$request['db']['file']."' AND active AND status<4");
        $attest = $attest_req->fetch_assoc();
        if ($attest and !empty($attest['verlaengerung_attest'])) {
            header("Cache-Control: public");
            header("Content-Description: File Transfer");
            header('Content-Disposition: attachment; filename="'.$attest['verlaengerung_attest'].'"');
            header("Content-Type: application/pdf");
            header("Content-Transfer-Encoding: binary");
            readfile($config['thesis_dir'].$request['db']['file'].'/'.$attest['verlaengerung_attest']);
        } else {
            $_SESSION['error'] = vars('not_found');
            redirect($url.'error/404');
        }
    } else {
        $_SESSION['error'] = vars('download_rights').'<br />'.vars('er_contact_admin');
        redirect($url.'error/403');
    }
} elseif ($request['get']['type'] == 'thesis_uploaded_file') {
    if ($user_type > 3 and in_array(13, $userrights)) {
        $file_req = $db->query("SELECT uploaded_file FROM lehre__abschlussarbeiten WHERE id='".$request['db']['file']."' AND active");
        $file = $file_req->fetch_assoc();
        if ($file and !empty($file['uploaded_file'])) {
            header("Cache-Control: public");
            header("Content-Description: File Transfer");
            header('Content-Disposition: attachment; filename="'.vars('thesis').'_'.$file['uploaded_file'].'"');
            header("Content-Type: application/pdf");
            header("Content-Transfer-Encoding: binary");
            readfile($config['thesis_dir'].$request['db']['file'].'/'.$file['uploaded_file']);
        } else {
            $_SESSION['error'] = vars('not_found');
            redirect($url.'error/404');
        }
    } else {
        $_SESSION['error'] = vars('download_rights').'<br />'.vars('er_contact_admin');
        redirect($url.'error/403');
    }
} elseif ($request['get']['type'] == 'approval') {
    $praktikumId = (int)$request['get']['praktikum'];
    $file_req = $db->query("SELECT approval_file FROM internship WHERE id='" . $db->real_escape_string($praktikumId) . "' AND active");
    $file = $file_req->fetch_assoc();

    if ($file && !empty($file['approval_file'])) {
        $filePath = $config['praktikum_dir'] . $praktikumId . '/' . $file['approval_file'];

        if (file_exists($filePath) && is_readable($filePath)) {
            header("Cache-Control: public");
            header("Content-Description: File Transfer");
            header('Content-Disposition: attachment; filename="approval_' . basename((string)$file['approval_file']) . '"');
            header("Content-Type: application/pdf");
            header("Content-Transfer-Encoding: binary");
            readfile($filePath);
            exit();
        }
    }
    $_SESSION['error'] = vars('file_not_found') . '<br />' . vars('er_contact_admin');
    redirect($url . 'error/404');
    exit();

} elseif ($request['get']['type'] == 'certificate') {
    $praktikumId = (int)$request['get']['praktikum'];
    $file_req = $db->query("SELECT certificate_file FROM internship WHERE id='" . $db->real_escape_string($praktikumId) . "' AND active");
    $file = $file_req->fetch_assoc();

    if ($file && !empty($file['certificate_file'])) {
        $filePath = $config['praktikum_dir'] . $praktikumId . '/' . $file['certificate_file'];

        if (file_exists($filePath) && is_readable($filePath)) {
            header("Cache-Control: public");
            header("Content-Description: File Transfer");
            header('Content-Disposition: attachment; filename="certificate_' . basename((string)$file['certificate_file']) . '"');
            header("Content-Type: application/pdf");
            header("Content-Transfer-Encoding: binary");
            readfile($filePath);
            exit();
        }
    }
    $_SESSION['error'] = vars('file_not_found') . '<br />' . vars('er_contact_admin');
    redirect($url . 'error/404');
    exit();

} else {
    redirect($url);
}
