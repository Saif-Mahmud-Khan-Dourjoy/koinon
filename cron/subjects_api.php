<?php /** @noinspection PhpUnhandledExceptionInspection */
/**
 * Script to store subjects in the database
 */

global $db;

require_once("cron-utils.php");

$url = "co-sm-core/study/api/subjects?limit=1000";

// Fetch data from the API
foreach (tumApiFollowCursor($url) as $subject) {
    echo 'Fetching subject: ' . json_encode($subject) . "\n";

    $code = $subject['code'] ?? null;
    $name_de = $subject['name']['value']['de'] ?? null;
    $name_en = $subject['name']['value']['en'] ?? null;
    $uid = $subject['uid'] ?? null;

    // Check for missing UID
    if (empty($uid)) {
        cronWarn("Invalid UID for subject: " . json_encode($subject));
    }

    // Prepare the SQL statement
    $stmt = $db->prepare("
INSERT INTO source__subjects (code, name_de, name_en, uid)
VALUES (?, ?, ?, ?)
ON DUPLICATE KEY UPDATE
    code = VALUES(code),
    name_de = VALUES(name_de),
    name_en = VALUES(name_en);
");

    if (!$stmt) {
        cronError("Prepare failed: (" . $db->errno . ") " . $db->error);
    }

    // Bind parameters
    if (!$stmt->bind_param("ssss", $code, $name_de, $name_en, $uid)) {
        cronError("Binding parameters failed: (" . $stmt->errno . ") " . $stmt->error);
    }

    // Execute the query
    if (!$stmt->execute()) {
        cronError("Execute failed: (" . $stmt->errno . ") " . $stmt->error);
    }
    $stmt->close();
}
