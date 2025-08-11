<?php

$hook_secret = 'Koinon-Gitlab-Callback-Secret';

$headers = apache_request_headers();
if ($hook_secret !== $headers[ 'X-Gitlab-Token' ]) {
    header('HTTP/1.0 403 Forbidden');
} else {
    $command = './scripts/deploy.sh 2>&1';
    exec($command, $output, $return_status);

    $log_output = implode("\n", $output);
    $log_entry = date('Y-m-d H:i:s') . " - Command executed with status $return_status:\n$log_output";

    $response = [
        'status' => $return_status === 0 ? 'success' : 'error',
        'message' => $log_entry
    ];

    if ($return_status != 0) {
        header('HTTP/1.1 500 Internal Server Error');
    }

    header('Content-Type: application/json', false);
    echo json_encode($response);
}
