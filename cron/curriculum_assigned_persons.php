<?php

global $db;
require_once("cron-utils.php");

// Configure pagination settings
$baseUrl = "co-cm-core/modules/api/module-assigned-persons";
$limit = 1000;
$offset = 0;
$totalProcessed = 0;
$maxAttempts = 3;

do {
    $url = "$baseUrl?limit=$limit&offset=$offset";
    echo "Fetching: $url\n";

    $attempt = 0;
    do {
        try {
            $data = tumApiQuery($url);
            $attempt = $maxAttempts;
        } catch (Exception $e) {
            $attempt++;
            if ($attempt >= $maxAttempts) {
                cronError("API request failed after $maxAttempts attempts: " . $e->getMessage());
            }
            sleep(2);
        }
    } while ($attempt < $maxAttempts);

    if (!isset($data['items'])) {
        cronError("Invalid API response - missing 'items' key");
    }

    foreach ($data['items'] as $person) {
        echo 'Processing assignment: ' . json_encode($person) . "\n";

        $nodeUid = $person['nodeUid'] ?? null;
        $personUid = $person['personUid'] ?? null;
        $isPrimary = isset($person['primary']) ? (int)$person['primary'] : 0;
        $role = $person['role'] ?? null;

        $stmt = $db->prepare("
            INSERT INTO source__curriculum_assigned_persons
                (node_uid, person_uid, `primary`, `role`)
            VALUES
                (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                person_uid = VALUES(person_uid),
                `primary` = VALUES(`primary`),
                `role` = VALUES(`role`)
        ");

        if (!$stmt) {
            cronError("Prepare failed: (" . $db->errno . ") " . $db->error);
        }

        $stmt->bind_param("ssis",
            $nodeUid, $personUid, $isPrimary, $role
        );

        if (!$stmt->execute()) {
            cronError("Execute failed: (" . $stmt->errno . ") " . $stmt->error);
        }

        $stmt->close();
        $totalProcessed++;
    }

    $offset += $limit;

    if (isset($data['total'])) {
        echo "Progress: $totalProcessed/{$data['total']} records\n";
    }


} while (!empty($data['items']));

echo "Completed. Total assigned persons processed: $totalProcessed\n";
