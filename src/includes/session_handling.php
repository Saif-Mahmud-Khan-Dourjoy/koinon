<?php

global $config;
if (!defined('koinon_cms')) {
    die('no access!');
}

/* START SESSION */
$currentCookieParams = session_get_cookie_params();
session_set_cookie_params([
    'lifetime' => 86400,
    'path' => $currentCookieParams["path"],
    'domain' => $currentCookieParams["domain"],
    'secure' => true,
    'httponly' => true,
    'samesite' => 'lax'
]);

session_name($config['title'].'_session');
session_start();


/* destroy manual sid */
if (isset($_POST['PHPSESSID'])) {
    $_POST['PHPSESSID'] = '';
}
if (isset($_GET['PHPSESSID'])) {
    $_GET['PHPSESSID'] = '';
}
