<?php

global $db, $url_lang, $request;
const koinon_cms = true;

$access	=	2;
$rights = 4;
$module = 4;
require_once('includes/global.php');

$filename	=	'lehrauftraege_config';
$dir		=	'lst_extla';
$subdir     =   'lehrauftraege_mgmt';
$file_url	= 'Lehrauftraege/Verwaltung/Config/';

$config['box_right'] = content(67);

$config_array = [0 => vars('no'), 1 => vars('yes')];
$config_mand_opt = [0 => vars('mandatory'), 1 => vars('optional'), 2 => vars('not_requested')];

//$bestaetigung = null;
//$modul = null;
/* initialize global variable
 * if the value is set in the database, it will be overwritten
 * 0 => mandatory,
 * 1 => optional,
 * 2 => not requested
*/
global $modul,$rem_justification,$justification_compulsory,$publication_list,$deans_mail,$sdg_question;
$check =	$db->query("SELECT * FROM lehrauftrag__config");
while ($check_tmp = $check->fetch_assoc()) {
    if ($check_tmp['config'] == 'bestaetigung_genehmigung_required') {
        $bestaetigung =  $check_tmp['value'];
    }
    if ($check_tmp['config'] == 'modul_upload_required') {
        $modul =  $check_tmp['value'];
    }
    if ($check_tmp['config'] == 'rem_justification_required') {
        $rem_justification =  $check_tmp['value'];
    }
    if ($check_tmp['config'] == 'justification_compulsory_required') {
        $justification_compulsory =  $check_tmp['value'];
    }
    if ($check_tmp['config'] == 'publication_list_required') {
        $publication_list =  $check_tmp['value'];
    }
    if ($check_tmp['config'] == 'deans_mail_required') {
        $deans_mail =  $check_tmp['value'];
    }
    if ($check_tmp['config'] == 'sdg_question_required') {
        $sdg_question =  $check_tmp['value'];
    }
}

$fields = ['bestaetigung_genehmigung', 'modul_upload', 'rem_justification', 'justification_compulsory', 'publication_list', 'deans_mail', 'sdg_question'];
foreach ($fields as $tmp_arr) {
    $request['post'][$tmp_arr] ??= '';
    $repair[$tmp_arr] = false;
}

$la_req = new PolyForm();

require_once(__DIR__ . '/templates/top.php');
//echo '<h2>'.content(6).'</h2>';
echo '<h2>'.vars('config_title').'</h2>';
echo '<p>'.vars('la_config_title').'</p>';

$la_req->initialize($url_lang.$file_url, 'submit');
echo '<h4>'.vars('la_config_questions').'</h4>';
echo '<hr/>';
$la_req->add((new Radio('bestaetigung_genehmigung', $config_array))->setDefaultValue($bestaetigung ?? 0)->setHelpText(vars('la_config_helptxt_first')));
$la_req->add((new Radio('sdg_question', $config_array))->setDefaultValue($sdg_question ?? 0));
echo '<h4>'.vars('la_config_documents').'</h4>';
echo '<hr/>';
$la_req->add((new Radio('modul_upload', $config_mand_opt))->setDefaultValue($modul ?? 1));
$la_req->add((new Radio('rem_justification', $config_mand_opt))->setDefaultValue($rem_justification ?? 1));
$la_req->add((new Radio('justification_compulsory', $config_mand_opt))->setDefaultValue($justification_compulsory ?? 1));
$la_req->add((new Radio('publication_list', $config_mand_opt))->setDefaultValue($publication_list ?? 1));
echo '<h4>'.vars('la_config_emails').'</h4>';
echo '<hr/>';
$la_req->add((new Radio('deans_mail', $config_array))->setDefaultValue($deans_mail ?? 0)->setHelpText(vars('dekan_helptxt')));
$la_req->transact(vars('submit'), $url_lang.$file_url);

require_once(__DIR__ . '/templates/bottom.php');

if ($la_req->isFilled()) {
    if (!isset($request['post']['sdg_question']) || $request['post']['sdg_question'] === '') { // #751 fixes
        $_SESSION['error'] = vars('sdg_question');
        redirect($url_lang . $file_url);
    }

    $update_query = "UPDATE lehrauftrag__config SET value = ? WHERE config = ?";
    $stmt = $db->prepare($update_query);

    // Prepare and execute updates
    foreach ($fields as $field) {
        $value = $request['post'][$field];
        $configName = $field . '_required';
        $stmt->bind_param("ss", $value, $configName);
        $stmt->execute();
    }

    // Close the statement
    $stmt->close();

    $_SESSION['success'] = vars('success_entriesupd');
    redirect($url_lang.$file_url);
}
