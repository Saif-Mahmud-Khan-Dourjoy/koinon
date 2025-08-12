<?php

global $db,$url,$url_lang,$url_ftp;
const koinon_cms = true;
$access	= 1;
$rights = 0;

require_once(__DIR__ . '/../includes/global.php');

$filename   = 'time_tracking_overview';
$dir        = 'time_tracking';
$subdir     = 'time_tracking';
$file_url	= 'Zeiterfassung/Uebersicht/';

require_once $url_ftp . 'templates/top.php';

echo content(406);

$pages_of_module = [
    [
        'title' => menu('time_tracking_attendance'),
        'url' => $url_lang . 'Zeiterfassung/Anwesenheiten',
        'descriptions' => vars('time_tracking_attendance_listing'),
        'button_text' => vars('to_time_tracking_attendance')
    ],
    [
        'title' => menu('time_tracking_absence'),
        'url' => $url_lang . 'Zeiterfassung/Abwesenheiten/',
        'descriptions' => vars('time_tracking_absence_listing'),
        'button_text' => vars('to_time_tracking_absence')
    ],
    [
        'title' => menu('time_tracking_contract_overview'),
        'url' => $url_lang . 'Zeiterfassung/Vertrag/',
        'descriptions' => vars('time_tracking_contract_overview_listing'),
        'button_text' => vars('to_time_tracking_contract_overview')
    ]
];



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
echo '</div>';

require_once $url_ftp . 'templates/bottom.php';
