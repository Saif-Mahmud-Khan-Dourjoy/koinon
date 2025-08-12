<?php

global $url_ftp, $url_lang, $db, $config, $request;
const koinon_cms = true;

$access	= 4;
$rights = 7;
require_once('includes/global.php');

require_once('includes/functions.fileviewer.php');
$FileViewer = new FileViewer($config['upload_dir']);
$fileviewer_js = $FileViewer->parseJS();

$config['tinyMCE']	=	1;

$filename	=	'edit_lang';

$lang_query = $db->query("SELECT lang FROM `lang__config` WHERE active");
$lang_available = [];
while ($lang_tmp = $lang_query->fetch_assoc()) {
    $lang_available[] = $lang_tmp['lang'];
}
$lang_count = count($lang_available);

if (empty($request['db']['menu_id'])) {
    redirect($url_lang);
}
$menu_id	= $request['db']['menu_id'];

$content_query = "SELECT id, de, en FROM `lang__content` WHERE menu_id='".$menu_id."' ORDER BY id";
$content_req = $db->query($content_query);

if (isset($request['post']['submit'])) {
    if (!empty($request['get']['menu_id'])) {
        $statement = $db->prepare("UPDATE `lang__content` SET de=?, en=? WHERE id=?");
        $myText_de = '';
        $myText_en = '';
        $refId = 0;
        $my_user_lang = 'de';
        $statement->bind_param('ssi', $myText_de, $myText_en, $refId);
        while ($content = $content_req->fetch_assoc()) {
            $myText_de = $_POST['content_de_'.$content['id']];
            $myText_en = $_POST['content_en_'.$content['id']];
            $refId  = $content['id'];
            $statement->execute();
        }
        $statement->close();

        $_SESSION['success'] = vars('success_entriesupd');
        redirect($url_lang.$_POST['referer']);
    } else {
        $_SESSION['error'] = vars('enter_valid_data');
    }
}
if (!isset($request['post']['submit'])) {
    require_once($url_ftp.'templates/top.php');

    echo '<h1>'.vars('edit_text').'</h1>';
    echo '<h2>'.vars('page').': '.menu($menu_id).'</h2>';

    $lang_form = new Form();
    $lang_form->initialize('', 'submit');
    $lang_form->input_hidden('menu_id', $request['db']['menu_id']);
    $lang_form->input_hidden('referer', $request['get']["ref"]);

    echo '<h2>'.vars('content').'</h2>';
    while ($content	= $content_req->fetch_assoc()) {
        echo '<p>Content-ID: '.$content['id'].'</p>';
        $col_size = 12 / $lang_count;
        echo '<div class="row mb-4">';
        foreach ($lang_available as $mylang) {
            echo '<div class="col-sm-'.$col_size.'">';
            echo '<h3>'.$mylang.'</h3>';
            echo '<textarea id="content_'.$mylang.'_'.$content['id'].'" name="content_'.$mylang.'_'.$content['id'].'" style="height: 400px;">'.$content[$mylang].'</textarea>';
            echo '</div>';
        }
        echo '</div>';

        echo '<p></p>';

        // echo '<div class="panel panel-default">';
        // echo '<div class="panel-heading" data-toggle="collapse" data-parent="#accordion" data-target="#collapse_file_'.$content['id'].'" role="tab" id="heading_file_'.$content['id'].'">';
        // echo '<h4 class="panel-title">'.vars('file_man').'</h4>';
        echo '<div class="accordion mb-3" id="accordionFileManager">';
        echo '<div class="accordion-item mb-3">';
        echo '<h4 class="accordion-header" id="heading_file_' . $content['id'] . '">';
        echo '<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_file_' . $content['id'] . '" aria-expanded="false" aria-controls="collapse_file_' . $content['id'] . '">'; // Line Changed: Updated class and attributes to Bootstrap 5
        echo vars('file_man');
        echo '</button>';
        echo '</h4>';
        echo '<div id="collapse_file_'.$content['id'].'" class="accordion-collapse collapse" aria-labelledby="heading_file__'.$content['id'].'" data-bs-parent="#accordionFileManager">';
        echo '<div class="accordion-body">';

        echo '<p>'.vars('filemananger_hint').'</p>';
        $FileViewer->id = $content['id'];
        echo $FileViewer->showExplorer();

        echo '</div></div>';
        echo '</div>';
    }

    $referer = $_SERVER['HTTP_REFERER'] ?? $url_lang;
    $lang_form->transact(vars('save'), $referer);
    require_once($url_ftp.'templates/bottom.php');
}
