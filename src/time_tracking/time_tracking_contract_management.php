<?php

global $db, $url;
const koinon_cms = true;
$access	= 2;
$rights = 20;

require_once(__DIR__ . '/../includes/global.php');
require_once(__DIR__ . '/helpers/TimeTrackingHelper.php');

$filename   = 'time_tracking_contract_management';
$dir        = 'time_tracking';
$subdir     = 'time_tracking';
$file_url	= 'Zeiterfassung/Verwaltung/Vertragmanagement/';

$config['js'] = '<link href="'.$url.'/css/select2.min.css" rel="stylesheet" />
                    <script src="'.$url.'js/select2.min.js"></script>
                    <link href="'.$url.'css/select2.css" rel="stylesheet">
                    <link href="'.$url.'css/select2-bootstrap.css" rel="stylesheet">
                    <script> $(document).ready(function() {
                        $("#chair").select2();
                        $(".select_searchable").select2();
                    });
</script>';

$config['js'] = $config['js'] . '<script src="'.$url.'js/jquery.tablesorter.min.js"></script>
                            <script>
                            $(document).ready(function() {
                                $("#sortableTable").tablesorter({
                                    theme: "blue",
                                    headers: {
                                        0: { sorter: "dates" },
                                        1: { sorter: "dates" },
                                        2: { sorter: "text" },
                                        3: { sorter: "text" },
                                        4: { sorter: "text" },
                                        5: { sorter: "text" }
                                    },
                                    initialized: function(table) {
                                        updateHeaders(table);
                                    }
                                }).bind("sortEnd", function() {
                                    updateHeaders(this);
                                });

                                function updateHeaders(table) {
                                    $(table).find("th").removeClass("sorted-asc sorted-desc");
                                    $(table).find("th").each(function() {
                                        if ($(this).hasClass("tablesorter-headerAsc")) {
                                            $(this).addClass("sorted-asc");
                                        } else if ($(this).hasClass("tablesorter-headerDesc")) {
                                            $(this).addClass("sorted-desc");
                                        }
                                    });
                                }
                            });
                            </script>';

use koinon\time_tracking\controllers\ContractManagementController;
use koinon\time_tracking\models\TimeTrackingContractModel;
use koinon\time_tracking\views\ContractManagementView;

$controller = new ContractManagementController(new ContractManagementView(), new TimeTrackingContractModel($db));
try {
    $controller->handleRequest();
} catch (Exception $e) {
    $_SESSION['error'] = sprintf(vars('time_tracking_module_error_message'), $e->getMessage());
    redirect($url . 'Zeiterfassung');
}
