<?php /** @noinspection PhpUnhandledExceptionInspection */

global $db;

require_once("cron-utils.php");

// Define the API URL for fetching lectureship data
$url = "co-tm-core/course/api/lectureship-functions";

foreach (tumApiFollowCursor($url) as $lectureship) {
    echo 'Fetching lectureship Data: ' . json_encode($lectureship) . "\n";

    $key = $lectureship['key'] ?? null;  // Lectureship key
    $name_de = $lectureship['name']['value']['de'] ?? null;
    $name_en = $lectureship['name']['value']['en'] ?? null;

    $stmt = $db->prepare("
    INSERT INTO source__course_lectureship_functions (`key`, name_de, name_en)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE
            name_de = VALUES(name_de),
            name_en = VALUES(name_en)
    ");

    if (!$stmt) {
        cronError("Prepare failed: (" . $db->errno . ") " . $db->error);
    }

    if (!$stmt->bind_param("sss", $key, $name_de, $name_en)) {
        cronError("Binding parameters failed: (" . $stmt->errno . ") " . $stmt->error);
    }

    if (!$stmt->execute()) {
        cronError("Execute failed: (" . $stmt->errno . ") " . $stmt->error);
    }

    $stmt->close();
}
