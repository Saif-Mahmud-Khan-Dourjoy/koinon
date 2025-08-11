<?php

global $url;
const koinon_cms = true;
$access	= 0;
$rights = 0;

$filename = 'logout';

require_once('includes/global.php');

unset($_SESSION['user_id'], $_SESSION['uniq_session'], $_SESSION['user_type']);
$_SESSION['success']	= vars('logged_out');
redirect($url);
