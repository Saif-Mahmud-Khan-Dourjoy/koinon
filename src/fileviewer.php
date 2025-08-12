<?php

global $db, $url_lang, $config, $userdata, $url;
const koinon_cms = true;

$access	= 4;
$rights = 6;
require_once('includes/global.php');
require_once('includes/functions.fileviewer.php');
$FileViewer = new FileViewer($config['upload_dir']);


if (isset($request['db']['update_path'])) {
    $jsDir	= $request['db']['update_path'];
    $separator = ' <span class="glyphicon glyphicon-chevron-right" aria-hidden="true"></span> ';
    $myDir	= str_replace('__', $separator, $jsDir);
    echo '<strong>'.$myDir.'</strong>';
}

if (isset($request['db']['show_folder'])) {
    $jsDir = $request['db']['show_folder'];
    $myDir = str_replace('__', '/', $jsDir);
    $myDir = $myDir . '/';
    $listDir = $FileViewer->listDirectory($myDir);
    echo '<table class="table table-striped">';
    echo '<tr><th>Name</th><th>' . vars('desc') . '</th><th>' . vars('date') . '</th></tr>';
    if (!empty($listDir)) {
        foreach ($listDir as $dir) {
            echo '<tr><td><span class="glyphicon glyphicon-folder-close" aria-hidden="true"></span> ' . $dir . '</td>';
            echo '<td>-</td><td>-</td></tr>';
        }
    }

    $query = "SELECT * FROM filemanager__files WHERE foldername='" . $db->real_escape_string($myDir) . "' AND active AND rights<='" . $userdata['user_type'] . "' ORDER BY title";
    $myFiles = $db->query($query);
    while ($myfile = $myFiles->fetch_assoc()) {
        if ($FileViewer->fileExists($myDir . $myfile['filename'])) {
            echo '<tr><td>';
            echo '<a href="' . $url_lang . 'Download/' . $myfile['id'] . '">';
            if (is_file($config['baseurl'] . 'htdocs/assets/img/extension/' . $myfile['extension'] . '.png')) {
                echo '<img src="' . $url . 'assets/img/extension/' . $myfile['extension'] . '.png" />';
            } else {
                echo '<img src="' . $url . 'assets/img/extension/_blank.png" />';
            }
            echo ' ' . $myfile['title'] . '</a>';
            echo '</td>';
            echo '<td>' . $myfile['description'] . '</td>';
            echo '<td>' . date("d.m.Y - H:i", $myfile['timestamp']) . '</td>';
            echo '</tr>';
        }
    }
    echo '</table>';
}


/* UPDATE FOLDERS */
if (isset($request['db']['update_folders'])) {
    $jsDir	= urldecode((string) $request['db']['update_folders']);
    $myDir	= str_replace('__', '/', $jsDir);
    $myDir	= $myDir.'/';
    if (strlen($myDir) > 1) {
        $listDir = $FileViewer->listDirectory($myDir);
        echo '<div style="margin-left: 15px;">';
        foreach ($listDir as $dir) {
            $fulldir_enc = urlencode($jsDir.'__'.$dir);
            $dir_enc = urlencode((string) $dir);
            echo '<div id="'.$fulldir_enc.'" class="foldertree_element"><a style="cursor: pointer;"><span class="folder_open" data-url="'.$fulldir_enc.'" data-fmid="'.$request['db']['fmid'].'"><span class="glyphicon glyphicon-menu-right" aria-hidden="true"></span></span> <span class="folder_show_content" data-url="'.$fulldir_enc.'" data-foldername="'.$dir_enc.'" data-fmid="'.$request['db']['fmid'].'"><span class="glyphicon glyphicon-folder-close" aria-hidden="true"></span> '.$dir.'</span></a></div>';
            echo '<div id="explorer_'.$fulldir_enc.'_'.$request['db']['fmid'].'"></div>';
        }
        echo '</div>';
    }
}
