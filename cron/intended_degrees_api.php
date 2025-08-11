<?php /** @noinspection PhpUnhandledExceptionInspection */
/**
 * Script to store intended degrees in the database
 */

global $db;

require_once("cron-utils.php");

$url = "co-sm-core/study/api/intended-degrees";

// Fetch data from the API
foreach (tumApiFollowCursor($url) as $degree) {
    echo 'Fetching intended degree: ' . json_encode($degree) . "\n";

    $key = $degree['key'] ?? null;
    $name_de = $degree['name']['value']['de'] ?? null;
    $name_en = $degree['name']['value']['en'] ?? null;

    // Check for missing key
    if (empty($key)) {
        cronWarn("Invalid or Empty key for intended degree: " . json_encode($degree));
    }

    // Prepare the SQL statement
    $stmt = $db->prepare("
INSERT INTO source__intended_degrees ( `key`, name_de, name_en )
VALUES (?, ?, ?)
ON DUPLICATE KEY UPDATE
    name_de = VALUES(name_de),
    name_en = VALUES(name_en);
");

    if (!$stmt) {
        cronError("Prepare failed: (" . $db->errno . ") " . $db->error);
    }

    // Bind parameters
    if (!$stmt->bind_param("sss", $key, $name_de, $name_en)) {
        cronError("Binding parameters failed: (" . $stmt->errno . ") " . $stmt->error);
    }

    // Execute the query
    if (!$stmt->execute()) {
        cronError("Execute failed: (" . $stmt->errno . ") " . $stmt->error);
    }

    $stmt->close();
}

echo "Intended degree data synchronization complete.\n";
