<?php

global $db, $config;

require_once("cron-utils.php");

/**
 * @param list<string> $headers
 * @param array<string, CURLFile|string>|string|null $postData
 * @return array{body: string|null, httpCode: int, headers: string}
 */
function execute_curl_request(string $url, array $headers = [], array|string|null $postData = null, int $attempts = 3, int $delay = 2): array
{
    global $config;
    $attempt = 0;
    $httpCode = 0;
    $headers_out = '';
    $body = '';

    while ($attempt < $attempts) {
        $attempt++;
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_CONNECTTIMEOUT => 5
        ]);

        if ($postData !== null) {
            curl_setopt($curl, CURLOPT_POST, 1);
            curl_setopt($curl, CURLOPT_POSTFIELDS, $postData);
        }

        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

        if ($response !== false && is_string($response)) {
            $header_size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
            $headers_out = substr($response, 0, $header_size);
            $body = substr($response, $header_size);
        }

        if (curl_errno($curl)) {
            error_log("cURL error (attempt $attempt): " . curl_error($curl));
        }

        if ($httpCode >= 300 || $httpCode === 0) {
            $logLine = "[" . date('Y-m-d H:i:s') . "] URL: $url | HTTP Code: $httpCode | Response: $response\n";
            file_put_contents($config['baseurl'] . 'cronjobs/crons.log', $logLine, FILE_APPEND);
        }

        curl_close($curl);

        if ($httpCode < 300 && $httpCode !== 0) {
            break;
        }

        if ($attempt < $attempts) {
            sleep($delay);
        }
    }

    return ['body' => $body, 'httpCode' => $httpCode, 'headers' => $headers_out];
}

$study_type_kennzahl = [];
$study_req = $db->query("SELECT a.id, s.kennzahl FROM lehre__abschlussarbeiten_studiengang a JOIN studiengang s ON a.studiengang = s.id WHERE s.active AND a.active");
while ($study_tmp = $study_req->fetch_assoc()) {
    $study_type_kennzahl[$study_tmp['id']] = $study_tmp['kennzahl'];
}

$db->execute_query("UPDATE lehre__abschlussarbeiten SET archived = 0 WHERE archived = -1");

$auth_response = execute_curl_request(
    D3_BASE_URL . '/identityprovider/login?basic=true',
    ['Accept: application/hal+json', "Authorization: Bearer " . D3_API_KEY]
);

$data = json_decode((string)($auth_response['body'] ?? ''), true);
$token = is_array($data) && isset($data['AuthSessionId']) ? $data['AuthSessionId'] : null;

if (!$token) {
    cronError("Authentication failed: No AuthSessionId returned.");
}

$common_headers = [
    'Content-Type: application/json',
    "Authorization: Bearer $token",
    "Origin:" . D3_BASE_URL
];

$successCount = 0;
$failures = [];

$limit = 50;
$file_query = $db->query("SELECT id, uploaded_file, matrikel, firstname, lastname, type, title_en, grade, grade_tumonline FROM lehre__abschlussarbeiten WHERE status = 4 AND archived = 0 AND thesis_version LIMIT $limit");

while ($file_db = $file_query->fetch_assoc()) {
    $id = $file_db['id'];
    $db->execute_query("UPDATE lehre__abschlussarbeiten SET archived = -1 WHERE id = ?", [$id]);

    $file = $file_db['uploaded_file'];
    $matrikel = $file_db['matrikel'];
    $filepath = $config['thesis_dir'] . $id . '/' . $file;

    if (!file_exists($filepath)) {
        $failures[] = ['id' => $id, 'message' => "File not found: $filepath"];
        continue;
    }

    $cfile = new CURLFile($filepath);
    $upload_headers = [
        "Content-Type: application/octet-stream",
        "Authorization: Bearer $token",
        "Origin: " . D3_BASE_URL
    ];

    $upload_result = execute_curl_request(
        D3_BASE_URL . "/dms/r/" . D3_REPOSITORY_ID . "/blob/chunk/",
        $upload_headers,
        ['file' => $cfile]
    );

    $upload_http_code = $upload_result['httpCode'];
    $upload_headers = $upload_result['headers'];

    if ($upload_http_code >= 300) {
        $failures[] = ['id' => $id, 'message' => "Upload failed. HTTP Code: $upload_http_code"];
        continue;
    }

    $location = null;

    foreach (explode("\n", $upload_headers) as $header) {
        if (stripos($header, 'Location:') === 0) {
            $location = trim(substr($header, 9));
            break;
        }
    }

    if (!$location) {
        $failures[] = ['id' => $id, 'message' => "No Location header in upload response"];
        continue;
    }

    $grade_obj = grade($file_db['grade_tumonline'], 'de');

    $metadata = json_encode([
        "sourceCategory" => "ABAR",
        "filename" => $file,
        "sourceId" => "/dms/r/" . D3_REPOSITORY_ID . "/source",
        "contentLocationUri" => $location,
        "sourceProperties" => [
            "properties" => [
                ["key" => "property_filetype", "values" => ["PDF"]],
                ["key" => "2", "values" => [$matrikel]],
                ["key" => "9", "values" => [$file_db['firstname']]],
                ["key" => "25", "values" => [$file_db['lastname']]],
                ["key" => "120", "values" => [$study_type_kennzahl[$file_db['type']] ?? '']],
                ["key" => "171", "values" => [$file_db['title_en']]],
                ["key" => "172", "values" => [$grade_obj]],
                ["key" => "99", "values" => [$config['school_name']]]
            ]
        ]
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    if ($metadata === false) {
        $failures[] = ['id' => $id, 'message' => "Failed to encode metadata to JSON"];
        continue;
    }

    $metadata_result = execute_curl_request(
        D3_BASE_URL . "/dms/r/" . D3_REPOSITORY_ID . "/o2m",
        $common_headers,
        $metadata
    );

    $metadata_http_code = $metadata_result['httpCode'];

    if ($metadata_http_code == 201) {
        $db->execute_query("UPDATE lehre__abschlussarbeiten SET archived = 1 WHERE id = ?", [$id]);
        $successCount++;
    } else {
        $failures[] = ['id' => $id, 'message' => "Metadata failed. HTTP Code: $metadata_http_code"];
    }
}

$title = 'Thesis Upload Summary – ' . date('Y-m-d');
$content = "<h2>Daily Thesis Upload Summary</h2>";
$content .= "<p><strong>Successful uploads:</strong> $successCount</p>";

if (count($failures) > 0) {
    $content .= "<p><strong>Failures:</strong> " . count($failures) . "</p><ul>";
    foreach ($failures as $f) {
        $content .= "<li><strong>ID #{$f['id']}</strong>: {$f['message']}</li>";
    }
    $content .= "</ul>";
} else {
    $content .= "<p>No failures today.</p>";
}

$mail = new MyMailer($content, $title, 'a.themelko@tum.de');
try {
    $mail->Send();
} catch (\PHPMailer\PHPMailer\Exception) {
}
$mail->ClearAddresses();
$mail->SmtpClose();
