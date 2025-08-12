<?php

namespace koinon\core_infrastructure\views;

use DateMalformedStringException;
use DateTime;

class SystemStatusView
{
    private function embedded_phpinfo(): void
    {
        ob_start();
        phpinfo();
        $phpinfo = ob_get_contents();
        ob_end_clean();
        $phpinfo = preg_replace('%^.*<body>(.*)</body>.*$%ms', '$1', (string)$phpinfo);
        echo "
        <style>
            #phpinfo {}
            #phpinfo pre {margin: 0; font-family: monospace;}
            #phpinfo a:link {color: #009; text-decoration: none; background-color: #fff;}
            #phpinfo a:hover {text-decoration: underline;}
            #phpinfo table {border-collapse: collapse; border: 0; width: 934px; box-shadow: 1px 2px 3px #ccc;}
            #phpinfo .center {text-align: center;}
            #phpinfo .center table {margin: 1em auto; text-align: left;}
            #phpinfo .center th {text-align: center !important;}
            #phpinfo td, th {border: 1px solid #666; font-size: 75%; vertical-align: baseline; padding: 4px 5px;}
            #phpinfo h1 {font-size: 150%;}
            #phpinfo h2 {font-size: 125%;}
            #phpinfo .p {text-align: left;}
            #phpinfo .e {background-color: #ccf; width: 300px; font-weight: bold;}
            #phpinfo .h {background-color: #99c; font-weight: bold;}
            #phpinfo .v {background-color: #ddd; max-width: 300px; overflow-x: auto; word-wrap: break-word;}
            #phpinfo .v i {color: #999;}
            #phpinfo img {float: right; border: 0;}
            #phpinfo hr {width: 934px; background-color: #ccc; border: 0; height: 1px;}
        </style>
        <div id='phpinfo'>
            $phpinfo
        </div>
        ";
    }

    /**
     * @param int|float $success_rate
     * @param int|float $average_response_time
     * @param array<string|int, int|null> $error_counts
     * @param array<string|int, int|null> $program_counts
     * @param list<array<string, float|int|string|null>> $recent_failures
     * @param array<array<string, string|int>> $cron_status
     * @param int $dbuser
     * @return void
     * @throws DateMalformedStringException
     */
    public function overview(int|float $success_rate, int|float $average_response_time, array $error_counts, array $program_counts, array $recent_failures, array|false $cron_status, int $dbuser): void
    {
        global $url_ftp, $url_lang, $file_url;
        require_once($url_ftp . 'templates/top.php');
        echo content(40);
        // stats for thesis api
        echo '<h2>'.vars('thesis_api_performance').'</h2>';
        ?>

            <a class="btn btn-primary mb-2 float-end" href="<?php echo $url_lang; ?>Administration/Statistiken/?export"><span class="glyphicon glyphicon-save-file" aria-hidden="true"></span> <?php echo vars('export'); ?></a>
            <table class="table table-striped"><tbody>
                <tr><td>
                        <div class="stat">
                            <h3><?php echo vars('overall_success_rate') ?></h3>
                            <p><?php echo number_format($success_rate, 2); ?>%</p>
                        </div>
                    </td></tr>
                <tr><td>
                        <div class="stat">
                            <h3><?php echo vars('avg_response_time') ?></h3>
                            <p><?php echo number_format($average_response_time, 2); ?> seconds</p>
                        </div>
                    </td></tr>
                <tr><td>
                        <div class="stat">
                            <h3><?php echo vars('common_errors') ?></h3>
                            <ul>
                                <?php
                            if (count($error_counts) == 0) {
                                echo "<li>" . vars('no_errors') . "</li>";
                            }
        foreach ($error_counts as $error => $count) {
            echo "<li>" . htmlspecialchars((string)$error) . ": " . $count . "</li>";
        }
        ?>
                            </ul>
                        </div>
                    </td></tr>
                <tr><td>
                        <div class="distribution">
                            <h3><?php echo vars('request_by_study_program') ?></h3>
                            <ul>
                                <?php
        if (count($program_counts) == 0) {
            echo "<li>" . vars('no_requests') . "</li>";
        }
        foreach ($program_counts as $program => $count) {
            echo "<li>" . htmlspecialchars((string)$program) . ": " . $count . "</li>";
        }
        ?>
                            </ul>
                        </div>
                    </td></tr>
                <tr><td>
                        <div class="recent-failures">
                            <h3><?php echo vars('recent_failure') ?></h3>
                            <ul>
                                <?php
        if (count($recent_failures) == 0) {
            echo "<li>" . vars('no_failures') . "</li>";
        }
        foreach (array_slice($recent_failures, 0, 10) as $failure) {
            $formattedDate = (new DateTime((string)$failure["date_time"]))->format('d.m.Y H:i:s');
            echo "<li>" . htmlspecialchars($formattedDate) . " - " . htmlspecialchars((string) $failure["error_message"]) . " - HTTP Code: " . $failure["http_code"] . " - Module: " . htmlspecialchars((string) $failure["module"]) . "</li>";
        }
        ?>
                            </ul>
                        </div></td></tr></tbody></table>

            <?php
            echo '<h2>' . vars("cron_status") . '</h2>';


        echo '<table class="table table-striped">';
        echo '<thead><tr><th>' . vars('cron_job_name') . '</th><th>' . vars('cron_last_update') . '</th><th>' . vars('status') . '</th><th>' . vars('action') . '</th></tr></thead>';
        if ($cron_status) {
            foreach ($cron_status as $job) {
                echo '<tr><td>' . $job['job_name'] . '</td><td>' . (new DateTime((string)$job['last_update']))->format('d.m.Y, H:i:s') . '</td><td>' . $job['status'] . '</td><td><a href="' . $url_lang . $file_url . '/?download_log=' . $job['job_name'] . '"><button class="btn-primary"><span class="glyphicon glyphicon-download" aria-hidden="true"></span> Download</button></a></td></tr>';

            }
        }
        echo '</table>';

        echo 'User: '.$dbuser.'<br />';

        echo '<table class="std table-bordered">';
        foreach ($_SERVER as $key => $val) {
            echo '<tr><td>'.$key.'</td><td>'.(is_array($val) ? print_r($val, true) : $val).'</td></tr>';
        }
        echo '</table>';


        $this->embedded_phpinfo();

        require_once($url_ftp . 'templates/bottom.php');
    }

}
