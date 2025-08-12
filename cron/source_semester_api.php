<?php /** @noinspection PhpUnhandledExceptionInspection */

global $db;

require_once("cron-utils.php");

// Define the API URL for fetching semester data
$url = "co-sm-core/semester/api/semesters";  // Adjusted to correct API endpoint

// Loop through the semester data fetched from the API
foreach (tumApiFollowCursor($url) as $semester) {
    echo 'Fetching semester data: ' . json_encode($semester) . '<br>';

    // Extract the semester data
    $key = $semester['key'] ?? null;  // Semester key (e.g., "2021W")
    $name_de = $semester['name']['value']['de'] ?? null;  // Semester name in German
    $name_en = $semester['name']['value']['en'] ?? null;  // Semester name in English
    $type = $semester['type'] ?? null;  // Type (e.g., "WINTER")
    $valid_from = parseTimestamp($semester['validFrom'] ?? null);  // Validity start date
    $valid_until = parseTimestamp($semester['validUntil'] ?? null);  // Validity end date
    $lectures_from = parseTimestamp($semester['lecturesFrom'] ?? null);  // Start date for lectures
    $lectures_until = parseTimestamp($semester['lecturesUntil'] ?? null);  // End date for lectures
    $year_uid = $semester['yearUid'] ?? null;  // Year UID

    // Prepare the SQL query to insert or update the semester data in the database
    $stmt = $db->prepare("
        INSERT INTO source__semester
            (`key`, name_de, `type`, validFrom, validUntil, lecturesFrom, lecturesUntil, yearUid)
        VALUES
            (?, ?, ?, ?, ?, ?, ?,?)
        ON DUPLICATE KEY UPDATE
            name_de = VALUES(name_de),
            `type` = VALUES(`type`),
            validFrom = VALUES(validFrom),
            validUntil = VALUES(validUntil),
            lecturesFrom = VALUES(lecturesFrom),
            lecturesUntil = VALUES(lecturesUntil),
            yearUid = VALUES(yearUid)
    ");

    // Bind the parameters to the prepared statement
    if (!$stmt->bind_param("ssssssss", $key, $name_de, $type, $valid_from, $valid_until, $lectures_from, $lectures_until, $year_uid)) {
        cronError("Binding parameters failed: (" . $stmt->errno . ") " . $stmt->error);
    }

    // Execute the SQL statement to insert or update the semester data
    if (!$stmt->execute()) {
        cronError("Execute failed: (" . $stmt->errno . ") " . $stmt->error);
    }

    // Close the prepared statement
    $stmt->close();
}
