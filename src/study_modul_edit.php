<?php

const koinon_cms = true;

$access = 2;
$rights = 0;
$module = 12;
require_once('includes/global.php');

$filename = 'study_modul_edit';
$dir = 'study_modul';
$file_url = 'Module-Management/Change-Module/';

/** @var mysqli_ext $db
 *  @var array<string, mixed> $userdata
 *  @var string $url_lang
*/
$mm_required = $db->query("SELECT * FROM lehrstuhl JOIN user__org ON lehrstuhl.id = user__org.org WHERE lehrstuhl.modulemanagement AND lehrstuhl.active AND user__org.active AND user__org.last_used AND user__org.user_id='".$userdata['id']."'");
if ($mm_required->num_rows != 1) {
    $_SESSION['error'] = vars("no_mm_required");
    redirect($url_lang.'Module-Management');
}

require_once(__DIR__ . '/templates/top.php');
echo '<h1>Modul ändern</h1>';
echo '<p>In Entwicklung</p>';
require_once(__DIR__ . '/templates/bottom.php');
