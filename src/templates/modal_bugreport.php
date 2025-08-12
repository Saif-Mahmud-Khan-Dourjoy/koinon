<?php

global $user_type, $db, $date_today, $config, $url, $userdata;

if (!defined('koinon_cms')) {
    define('koinon_cms', value: true);
}

$access	= 0;
$rights = 0;

require_once __DIR__ . '/../models/BugReportModel.php';

require_once __DIR__ . '/../views/BugReportView.php';
require_once __DIR__ . '/../controllers/BugReportController.php';

require_once __DIR__ . '../../includes/global.php';

$view = new BugReportView();
$model = new BugReportModel($db);
$controller = new BugReportController($model, $view);

$config['js'] = $config['js'] . '<script src="' . $url . 'js/jquery.timepicker.min.js"></script>
<script>
    $(document).ready(function(){
        $("[name=\'bug_pdf\']").on("change", function(){
            const file = this.files[0];
            const max = 8 * 1024 * 1024;
            if(file && file.size > max){
               $("#bug_pdf_err").removeClass("d-none");
               $(this).val("");
            } else {
                $("#bug_pdf_err").addClass("d-none");
            }
        })
    })
</script>';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_id']) && $_POST['form_id'] === 'bugreport_form') {
    // handle report submission
    $controller->submit($request, $userdata);
} else {
    // Show the form
    $controller->index($userdata);
}
