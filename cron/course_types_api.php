<?php /** @noinspection PhpUnhandledExceptionInspection */

global $db;

require_once("cron-utils.php");

// Define the API URL for fetching course type data
$url = "co-tm-core/course/api/course-types";

// Loop through each course type fetched from the API
foreach (tumApiFollowCursor($url) as $course) {
    echo 'Fetching course: ' . json_encode($course) . "\n";

    $course_type_key = $course['key'] ?? null;  // Course type key
    $course_type_name_de = $course['name']['value']['de'] ?? null;
    $course_type_name_en = $course['name']['value']['en'] ?? null;
    $parent_key = $course['parentKey'] ?? null;
    $short_name_de = $course['shortName']['value']['de'] ?? null;
    $short_name_en = $course['shortName']['value']['en'] ?? null;
    $active = isset($course['active']) && $course['active'];

    $stmt = $db->prepare("
        INSERT INTO source__course_types
            (course_type_key, course_type_name_de, course_type_name_en, parent_key, short_name_de, short_name_en, active)
        VALUES
            (?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            course_type_name_de = VALUES(course_type_name_de),
            course_type_name_en = VALUES(course_type_name_en),
            parent_key = VALUES(parent_key),
            short_name_de = VALUES(short_name_de),
            short_name_en = VALUES(short_name_en),
            active = VALUES(active)
    ");

    if (!$stmt) {
        cronError("Prepare failed: (" . $db->errno . ") " . $db->error);
    }

    if (!$stmt->bind_param("sssssss", $course_type_key, $course_type_name_de, $course_type_name_en, $parent_key, $short_name_de, $short_name_en, $active)) {
        cronError("Binding parameters failed: (" . $stmt->errno . ") " . $stmt->error);  // Handle bind error
    }

    if (!$stmt->execute()) {
        cronError("Execute failed: (" . $stmt->errno . ") " . $stmt->error);  // Handle execute error
    }

    $stmt->close();
}
