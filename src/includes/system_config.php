<?php

global $db;
if (!defined('koinon_cms')) {
    die('no access!');
}

$config['default_org'] = [];
$config_orgs_req = $db->execute_query("SELECT orgid FROM config__defaultorg");
while ($config_orgs = $config_orgs_req->fetch_assoc()) {
    $config['default_org'][] = $config_orgs['orgid'];
}

$config['grad_org'] = [];
$config_gradorgs_req = $db->execute_query("SELECT orgid FROM config__gradorg");
while ($config_gradorgs = $config_gradorgs_req->fetch_assoc()) {
    $config['grad_org'][] = $config_gradorgs['orgid'];
}

$get_contact_admin = $db->execute_query("SELECT value FROM config__mail WHERE title = ?", ['contact_admin'])->fetch_assoc();
$config['contact_admin'] = $get_contact_admin['value'];

$get_deputat_infomail = $db->execute_query("SELECT value FROM config__mail WHERE title = ?", ['deputat_infomail'])->fetch_assoc();
$config['deputat_infomail'] = $get_deputat_infomail['value'];
