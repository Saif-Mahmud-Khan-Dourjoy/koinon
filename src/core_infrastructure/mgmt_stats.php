<?php

global $db, $url_ftp, $url_lang;
const koinon_cms = true;

$access	= 6;
$rights = 0;
require_once(__DIR__.'/../includes/global.php');
use koinon\core_infrastructure\models\SystemStatusModel;
use koinon\core_infrastructure\views\SystemStatusView;
use koinon\core_infrastructure\controllers\SystemStatusController;

$filename	= 'stats';
$dir		= 'index';
$subdir     = 'administration';
$file_url = 'Administration/Statistiken';

$model = new SystemStatusModel($db);
$view = new SystemStatusView();
$controller = new SystemStatusController($view, $model);
$controller->handleRequest();

//$dbuser = $db->query("SELECT COUNT(*) as count FROM user")->fetch_assoc();
//
//// Fetch logs for thesis module
//$sql = "SELECT * FROM api__logs WHERE module = 'thesis' ORDER BY id DESC";
//$result = $db->query($sql);
//
//// Initialize variables to store data
//$total_requests = 0;
//$successful_requests = 0;
//$total_response_time = 0;
//$error_counts = [];
//$program_counts = [];
//$recent_failures = [];
//$data = [];
//
//if (isset($_GET['download_log'])) {
//    $result = $db->execute_query("SELECT output, last_update FROM cron_status WHERE job_name=?", [$_GET['download_log']])->fetch_assoc();
//    if (!isset($result)) {
//        redirect($url_lang . $file_url);
//    }
//    $output = $result['output'];
//    try {
//        $date = (new DateTime($result['last_update']))->format('ymdHis');
//    } catch (DateMalformedStringException) {
//        $date = "???";
//    }
//    header("Cache-Control: public");
//    header("Content-Description: File Transfer");
//    header("Content-Disposition: attachment; filename=".$date."_".$_GET['download_log'].'_log.txt');
//    header("Content-Type: application/txt");
//    echo $output;
//    return;
//}
//
//
//// Process the data
//if ($result->num_rows > 0) {
//    while ($row = $result->fetch_assoc()) {
//        $total_requests++;
//        $total_response_time += $row["response_time"];
//
//        if ($row["is_error"] == 0) {
//            $successful_requests++;
//        } else {
//            $error_type = $row["error_message"];
//            if (!isset($error_counts[$error_type])) {
//                $error_counts[$error_type] = 0;
//            }
//            $error_counts[$error_type]++;
//
//            $recent_failures[] = [
//                "date_time" => $row["date_time"],
//                "error_message" => $row["error_message"],
//                "http_code" => $row["http_code"],
//                "module" => $row["module"]
//            ];
//        }
//
//        $study_program = $row["study_program"];
//        if (!isset($program_counts[$study_program])) {
//            $program_counts[$study_program] = 0;
//        }
//        $program_counts[$study_program]++;
//        $data[] = $row;
//    }
//}
//
//// Calculate statistics
//$success_rate = $total_requests ? ($successful_requests / $total_requests) * 100 : 0;
//$average_response_time = $total_requests ? $total_response_time / $total_requests : 0;
//
//if (isset($_GET['export'])) {
//    // Create a new Spreadsheet object
//    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
//    $spreadsheet->getProperties()->setCreator("TUM")
//        ->setLastModifiedBy("TUM")
//        ->setSubject("API Performance Report");
//
//    // Create "Errors" worksheet
//    $errorSheet = $spreadsheet->getActiveSheet();
//    $errorSheet->setTitle('Errors');
//
//    // Set headers for error sheet
//    $errorHeaders = ['ID', 'Module', 'Study Program', 'HTTP Code', 'Error Message', 'Date Time'];
//    $errorSheet->fromArray([$errorHeaders], null, 'A1');
//
//    // Create "Success Statistics" worksheet
//    $successSheet = $spreadsheet->createSheet();
//    $successSheet->setTitle('Success Statistics');
//
//    // Set headers for success sheet
//    $successHeaders = ['Study Program', 'Total Requests', 'Successful Requests', 'Success Rate'];
//    $successSheet->fromArray([$successHeaders], null, 'A1');
//
//    // Initialize variables for statistics
//    $statistics = [
//        'Master' => ['total' => 0, 'success' => 0],
//        'Bachelor' => ['total' => 0, 'success' => 0]
//    ];
//
//    $errorRow = 2;
//    foreach ($data as $row) {
//        $studyProgram = $row['study_program'];
//        $isError = $row['is_error'];
//
//        // Update statistics
//        if (!isset($statistics[$studyProgram])) {
//            $statistics[$studyProgram] = ['total' => 0, 'success' => 0];
//        }
//        $statistics[$studyProgram]['total']++;
//        if ($isError == '0') {
//            $statistics[$studyProgram]['success']++;
//        }
//
//        // Add error entries to the error sheet
//        if ($isError == '1') {
//            $errorSheet->fromArray([
//                [$row['id'], $row['module'], $studyProgram, $row['http_code'], $row['error_message'], date('d.m.Y H:i:s', strtotime((string) $row['date_time']))]
//            ], null, 'A' . $errorRow);
//            $errorRow++;
//        }
//    }
//
//    // Add success statistics to the success sheet
//    $successRow = 2;
//    foreach ($statistics as $program => $stats) {
//        $successRate = ($stats['total'] > 0) ? ($stats['success'] / $stats['total']) * 100 : 0;
//        $successSheet->fromArray([
//            [$program, $stats['total'], $stats['success'], number_format($successRate, 2) . '%']
//        ], null, 'A' . $successRow);
//        $successRow++;
//    }
//
//    // Auto-size columns for both sheets
//    foreach ([$errorSheet, $successSheet] as $sheet) {
//        foreach (range('A', 'F') as $col) {
//            $sheet->getColumnDimension($col)->setAutoSize(true);
//        }
//    }
//
//    $filename = 'api_performance_' . date('dmYHis') . '.xls';
//    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
//    header('Content-Disposition: attachment;filename="'.$filename.'"');
//    header('Cache-Control: max-age=0');
//    $objWriter = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xls');
//    $objWriter->save('php://output');
//    unset($_GET['export']);
//    exit();
//}
//
//require_once($url_ftp . 'templates/top.php');
//echo content(40);
//// stats for thesis api
//echo '<h2>'.vars('thesis_api_performance').'</h2>';
//?>
<!---->
<!--<a class="btn btn-primary mb-2 float-end" href="--><?php //echo $url_lang;?><!--Administration/Statistiken/?export"><span class="glyphicon glyphicon-save-file" aria-hidden="true"></span> --><?php //echo vars('export');?><!--</a>-->
<!--<table class="table table-striped"><tbody>-->
<!--    <tr><td>-->
<!--        <div class="stat">-->
<!--            <h3>--><?php //echo vars('overall_success_rate')?><!--</h3>-->
<!--            <p>--><?php //echo number_format($success_rate, 2);?><!--%</p>-->
<!--        </div>-->
<!--        </td></tr>-->
<!--    <tr><td>-->
<!--        <div class="stat">-->
<!--            <h3>--><?php //echo vars('avg_response_time')?><!--</h3>-->
<!--            <p>--><?php //echo number_format($average_response_time, 2);?><!-- seconds</p>-->
<!--        </div>-->
<!--        </td></tr>-->
<!--    <tr><td>-->
<!--        <div class="stat">-->
<!--            <h3>--><?php //echo vars('common_errors')?><!--</h3>-->
<!--            <ul>-->
<!--                --><?php
//                if (count($error_counts) == 0) {
//                    echo "<li>" . vars('no_errors') . "</li>";
//                }
//foreach ($error_counts as $error => $count) {
//    echo "<li>" . htmlspecialchars($error) . ": " . $count . "</li>";
//}
//?>
<!--            </ul>-->
<!--        </div>-->
<!--        </td></tr>-->
<!--<tr><td>-->
<!--    <div class="distribution">-->
<!--        <h3>--><?php //echo vars('request_by_study_program')?><!--</h3>-->
<!--        <ul>-->
<!--            --><?php
//            if (count($program_counts) == 0) {
//                echo "<li>" . vars('no_requests') . "</li>";
//            }
//foreach ($program_counts as $program => $count) {
//    echo "<li>" . htmlspecialchars($program) . ": " . $count . "</li>";
//}
//?>
<!--        </ul>-->
<!--    </div>-->
<!--    </td></tr>-->
<!--    <tr><td>-->
<!--    <div class="recent-failures">-->
<!--        <h3>--><?php //echo vars('recent_failure')?><!--</h3>-->
<!--        <ul>-->
<!--            --><?php
//            if (count($recent_failures) == 0) {
//                echo "<li>" . vars('no_failures') . "</li>";
//            }
//foreach (array_slice($recent_failures, 0, 10) as $failure) {
//    $formattedDate = (new DateTime($failure["date_time"]))->format('d.m.Y H:i:s');
//    echo "<li>" . htmlspecialchars($formattedDate) . " - " . htmlspecialchars((string) $failure["error_message"]) . " - HTTP Code: " . $failure["http_code"] . " - Module: " . htmlspecialchars((string) $failure["module"]) . "</li>";
//}
//?>
<!--        </ul>-->
<!--    </div></td></tr></tbody></table>-->
<!---->
<?php
//echo '<h2>' . vars("cron_status") . '</h2>';
//
//$cron_status = $db->query("SELECT job_name, status, last_update from cron_status ORDER BY last_update ASC");
//echo '<table class="table table-striped">';
//echo '<thead><tr><th>' . vars('cron_job_name') . '</th><th>' . vars('cron_last_update') . '</th><th>' . vars('status') . '</th><th>' . vars('action') . '</th></tr></thead>';
//while ($job = $cron_status->fetch_assoc()) {
//    echo '<tr><td>' . $job['job_name'] . '</td><td>' . (new DateTime($job['last_update']))->format('d.m.Y, H:i:s') . '</td><td>' . $job['status'] . '</td><td><a href="' . $url_lang . $file_url . '/?download_log=' . $job['job_name'] . '"><button class="btn-primary"><span class="glyphicon glyphicon-download" aria-hidden="true"></span> Download</button></a></td></tr>';
//}
//echo '</table>';
//
//echo 'User: '.$dbuser['count'].'<br />';
//
//echo '<table class="std table-bordered">';
//foreach ($_SERVER as $key => $val) {
//    echo '<tr><td>'.$key.'</td><td>'.(is_array($val) ? print_r($val, true) : $val).'</td></tr>';
//}
//echo '</table>';
//
////phpinfo() is interfering with pages css so below function is workaround to avoid that
//function embedded_phpinfo()
//{
//    ob_start();
//    phpinfo();
//    $phpinfo = ob_get_contents();
//    ob_end_clean();
//    $phpinfo = preg_replace('%^.*<body>(.*)</body>.*$%ms', '$1', $phpinfo);
//    echo "
//        <style>
//            #phpinfo {}
//            #phpinfo pre {margin: 0; font-family: monospace;}
//            #phpinfo a:link {color: #009; text-decoration: none; background-color: #fff;}
//            #phpinfo a:hover {text-decoration: underline;}
//            #phpinfo table {border-collapse: collapse; border: 0; width: 934px; box-shadow: 1px 2px 3px #ccc;}
//            #phpinfo .center {text-align: center;}
//            #phpinfo .center table {margin: 1em auto; text-align: left;}
//            #phpinfo .center th {text-align: center !important;}
//            #phpinfo td, th {border: 1px solid #666; font-size: 75%; vertical-align: baseline; padding: 4px 5px;}
//            #phpinfo h1 {font-size: 150%;}
//            #phpinfo h2 {font-size: 125%;}
//            #phpinfo .p {text-align: left;}
//            #phpinfo .e {background-color: #ccf; width: 300px; font-weight: bold;}
//            #phpinfo .h {background-color: #99c; font-weight: bold;}
//            #phpinfo .v {background-color: #ddd; max-width: 300px; overflow-x: auto; word-wrap: break-word;}
//            #phpinfo .v i {color: #999;}
//            #phpinfo img {float: right; border: 0;}
//            #phpinfo hr {width: 934px; background-color: #ccc; border: 0; height: 1px;}
//        </style>
//        <div id='phpinfo'>
//            $phpinfo
//        </div>
//        ";
//}
//$phpinfo = embedded_phpinfo();
//echo $phpinfo;
//require_once($url_ftp . 'templates/bottom.php');
