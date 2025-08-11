<?php

global $api_jwt;

function parseTimestamp($value): ?string
{
    if (!$value) {
        return null;
    }
    try {
        $dateTime = DateTime::createFromFormat('Y-m-d\TH:i:s+', $value);
        // some dates in this API are before 1970 and they cannot be represented using timestamps in MySQL.
        // just set them to null, we don't even have to work with semesters this old
        if ($dateTime->getTimestamp() <= 0) {
            return null;
        }
        return $dateTime->format("Y-m-d H:i:s");
    } catch (Exception) {
        return null;
    }
}

function cronWarn(string $message): void
{
    global $current_error;
    $current_error .= "cron-warning: " . $message . "\n";
    echo 'cron-warning: ' . $message . "\n";
}

/**
 * @throws Exception
 */
function cronError(string $message): never
{
    throw new Exception("cron-error: \"" . $message . '"');
}

/**
 * @param string $url
 * @return Generator
 * @throws Exception
 */
function tumApiFollowCursor(string $url): Generator
{
    echo "cron-utils: starting cursor following from " . TUM_API_URL . $url . "\n";
    $lastCursor = "";
    $actual_url = $url;
    while (true) {
        $decodedResponse = tumApiQuery($actual_url);
        if (!isset($decodedResponse['items']) or !isset($decodedResponse['items'][0])) {
            // empty response, we are probably done
            echo "cron-utils: cursor end: no items\n";
            return;
        }
        foreach ($decodedResponse['items'] as $item) {
            yield $item;
        }
        if (!isset($decodedResponse['nextCursor']) || $decodedResponse['nextCursor'] == $lastCursor) {
            // done, no more cursor left, success
            echo "cron-utils: cursor end: no more next cursor\n";
            return;
        }
        $actual_url = $url . '&cursor=' . $decodedResponse['nextCursor'];
        $lastCursor = $decodedResponse['nextCursor'];
    }
}


/**
 * @throws Exception
 */
function tumApiQuery(string $url, string $method = "GET", object $data = null): mixed
{
    echo 'cron-utils: running api query: ' . TUM_API_URL . $url . "\n";
    global $api_jwt;
    if (!isset($api_jwt)) {
        $api_jwt = fetchAccessToken();
    }

    $options = [
        CURLOPT_URL => TUM_API_URL . $url,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
    ];
    $headers = [
        'Authorization: Bearer ' . $api_jwt,
        'accept: application/json',
    ];
    if ($data !== null) {
        if ($method === 'POST' || $method === 'PUT') {
            $options[CURLOPT_POSTFIELDS] = json_encode($data);
            $headers[] = 'Content-Type: application/json';
        } else {
            $options[CURLOPT_POSTFIELDS] = http_build_query($data);
        }
    }
    $options[CURLOPT_HTTPHEADER] = $headers;
    $curl = curl_init() or throw new Exception('Curl init failed');
    curl_setopt_array($curl, $options);
    $response = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    if ($response === false) {
        // one more try for some very sporadic problems
        $curl = curl_init() or throw new Exception('Curl init failed');
        curl_setopt_array($curl, $options);
        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        if ($response === false) {
            $error = curl_error($curl);
            throw new Exception("Request failed with cURL error: $error");
        }
    }
    if ($httpCode == 401) {
        echo "failed with HTTP status code: $httpCode, getting a new access token...\n";
        $api_jwt = fetchAccessToken();
        $headers[0] = 'Authorization: Bearer ' . $api_jwt;
        $options[CURLOPT_HTTPHEADER] = $headers;
        $curl = curl_init() or throw new Exception('Curl init failed');
        curl_setopt_array($curl, $options);
        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
    }
    if ($httpCode !== 200) {
        echo "Request failed with HTTP status code: $httpCode\nResponse Body: $response\nRequest URL: $url\nRequest Method: $method\nRequest Headers: " . json_encode($headers) . "\nRequest Data: " . json_encode($data);
        throw new Exception("Request failed with HTTP status code: $httpCode");
    }
    // with the curlopt_returntransfer option set, response is never true.
    assert($response !== true);
    $decodedResponse = json_decode($response, true);
    if ($decodedResponse === null && json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception("Failed to decode the API response as JSON. Response Body: $response");
    }
    return $decodedResponse;
}

/**
 * @throws Exception
 */
function fetchAccessToken(): string
{
    echo "cron-utils: fetching access token... ";
    $data = ['grant_type' => 'client_credentials'];

    $options = [
        CURLOPT_URL => TUM_API_TOKEN_URL,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/x-www-form-urlencoded',
            'Authorization: Basic ' . base64_encode(TUM_API_CLIENT_ID . ":" . TUM_API_CLIENT_SECRET),
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POSTFIELDS => http_build_query($data),
    ];

    $curl = curl_init() or throw new Exception('Curl init failed');
    curl_setopt_array($curl, $options);
    $response = curl_exec($curl);
    // with the curlopt_returntransfer option set, response is never true.
    assert($response !== true);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    if (!$response) {
        $error = curl_error($curl);
        throw new Exception("Request failed with cURL error: $error");
    }
    if ($httpCode !== 200) {
        throw new Exception("Request failed with HTTP status code: $httpCode");
    }

    $decodedResponse = json_decode($response, true);
    if ($decodedResponse === null && json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception("Failed to decode the API response as JSON. Response Body: $response");
    }
    $access_token = $decodedResponse['access_token'];

    echo "success\n";
    return $access_token;
}
