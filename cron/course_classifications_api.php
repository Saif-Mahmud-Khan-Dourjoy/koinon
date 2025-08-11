<?php /** @noinspection PhpUnhandledExceptionInspection */

global $db;

require_once("cron-utils.php");

$url = "co-tm-core/course/api/course-classifications";

foreach (tumApiFollowCursor($url) as $classification) {
    echo 'Fetching classification: ' . json_encode($classification) . "\n";

    $key = $classification['key'] ?? null;  // Course classification key
    $name_de = $classification['name']['value']['de'] ?? null;
    $name_en = $classification['name']['value']['en'] ?? null;
    $active = isset($classification['active']) ? (bool)$classification['active'] : null;

    $stmt = $db->prepare("
        INSERT INTO source__course_classifications
            (`key`, name_de, name_en, active)
        VALUES
            (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            name_de = VALUES(name_de),
            name_en = VALUES(name_en),
            active = VALUES(active)
    ");

    $stmt->bind_param("ssss", $key, $name_de, $name_en, $active);

    if (!$stmt->execute()) {
        cronError("Execute failed: (" . $stmt->errno . ") " . $stmt->error);
    }

    $stmt->close();
}
