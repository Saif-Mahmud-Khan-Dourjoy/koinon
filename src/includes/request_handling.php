<?php

global $db;
if (!defined('koinon_cms')) {
    die('no access!');
}

$HTMLPurifier_config = HTMLPurifier_Config::createDefault();
$purifier = new HTMLPurifier($HTMLPurifier_config);

/* REQUEST HANDLER */
$request = [];

foreach ($_POST as $key => $value) {
    if (is_array($value)) {
        foreach ($value as $key_child => $value_child) {
            if (is_array($value_child)) {
                $request['post'][$key][$key_child] = array_map(function ($item) use ($purifier, $db) {
                    $item = $purifier->purify($item);
                    $item = strip_tags((string) $item);
                    $item = str_replace(['"', "'"], ["&#34;", "&#39;"], $item);
                    return $db->real_escape_string($item);
                }, $value_child);
            } else {
                $request['post'][$key][$key_child] = $purifier->purify($value_child);
                $request['db'][$key][$key_child] = strip_tags((string) $request['post'][$key][$key_child]);
                $request['db'][$key][$key_child] = str_replace(['"', "'"], ["&#34;", "&#39;"], $request['db'][$key][$key_child]);
                $request['db'][$key][$key_child] = $db->real_escape_string($request['db'][$key][$key_child]);
            }
        }
    } else {
        $request['post'][$key] = $purifier->purify($value);
        $request['db'][$key] = strip_tags((string) $request['post'][$key]);
        $request['db'][$key] = str_replace(['"', "'"], ["&#34;", "&#39;"], $request['db'][$key]);
        $request['db'][$key] = $db->real_escape_string($request['db'][$key]);
    }
}

foreach ($_GET as $key => $value) {
    $request['get'][$key] = is_array($value) ? json_encode($value) : $purifier->purify($value);
    $request['db'][$key] = $db->real_escape_string($request['get'][$key]);
    $request['db'][$key] = strip_tags((string) $request['db'][$key]);
}

if (isset($_SESSION)) {
    foreach ($_SESSION as $key => $value) {
        $request['sess'][$key] = is_array($value) ? json_encode($value) : $purifier->purify($value);
        $request['db'][$key] = $db->real_escape_string($request['sess'][$key]);
    }
}

global $request;
