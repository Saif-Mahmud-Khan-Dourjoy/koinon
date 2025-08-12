<?php

global $db,$url,$url_lang,$url_ftp, $userrights;
const koinon_cms = true;
$access	= 2;
$rights = 0;

require_once(__DIR__ . '/../includes/global.php');

$filename   = 'time_tracking_administration';
$dir        = 'time_tracking';
$subdir     = 'time_tracking';
$file_url	= 'Zeiterfassung/Verwaltung/';

require_once $url_ftp . 'templates/top.php';

echo content(407);

$pages_of_module[] = [
    'title' => menu('time_tracking_chair_overview'),
    'url' => $url_lang . 'Zeiterfassung/Lehrstuhlüberblick',
    'descriptions' => vars('time_tracking_chair_overview_listing'),
    'button_text' => vars('to_time_tracking_chair_overview')
];

if (isUserSupervisor()) {
    $pages_of_module[] = [
        'title' => menu('time_tracking_chair_leave_request'),
        'url' => $url_lang . 'Zeiterfassung/Lehrstuhlüberblick/Abwesenheiten',
        'descriptions' => vars('time_tracking_chair_leave_request_listing'),
        'button_text' => vars('to_time_tracking_chair_leave_request')
    ];
}

$pages_of_module[] = [
    'title' => 'Export',
    'url' => $url_lang . 'Zeiterfassung/Lehrstuhlüberblick/Export',
    'descriptions' => vars('time_tracking_export_listing'),
    'button_text' => vars('to_export')
];

if (in_array(20, $userrights)) {
    $pages_of_module[] = [
        'title' => menu('time_tracking_contract_management'),
        'url' => $url_lang . 'Zeiterfassung/Verwaltung/Vertragmanagement',
        'descriptions' => vars('time_tracking_contract_management_listing'),
        'button_text' => vars('to_time_tracking_contract_management')
    ];
}



if (count($pages_of_module) > 0) {
    echo '<div class="row">';
    foreach ($pages_of_module as $index => $page) {
        $margin_class = $index % 2 == 0 ? 'mb-3' : 'mb-3 mb-md-0';
        echo '<div class="col-sm-6 '. $margin_class .'">';
        echo '<div class="card">
              <div class="card-header">
                <h3 class="card-title">'.$page["title"].'</h3>
              </div>
              <div class="card-body">
            <p>'.$page["descriptions"].'</p>
            <p><a href="'.$page["url"].'" role="button" class="btn btn-primary">'.$page["button_text"].'</a></p>
            </div>
            </div>';
        echo '</div>';
    }
}

echo '</div>';

require_once $url_ftp . 'templates/bottom.php';
