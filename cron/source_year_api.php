<?php /** @noinspection PhpUnhandledExceptionInspection */

global $db;

require_once("cron-utils.php");

// Define the API URL for fetching semester data
$url = "co-sm-core/semester/api/years";  // Adjusted to correct API endpoint

// Loop through the semester data fetched from the API
foreach (tumApiFollowCursor($url) as $year) {
    echo 'Fetching year data: ' . json_encode($year) . '<br>';

    // Extract the semester data
    $uid = $year['uid'] ?? null;  // Semester key (e.g., "2021W")
    $name_de = $year['name'] ?? null;  // Semester name in German

    $valid_from = parseTimestamp($semester['validFrom'] ?? null);  // Validity start date
    $valid_until = parseTimestamp($semester['validUntil'] ?? null);  // Validity end date

    // Prepare the SQL query to insert or update the year data in the database
    $stmt = $db->prepare("
    INSERT INTO source__year
        (uid, name_de, validFrom, validUntil)
    VALUES
        (?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE
        uid = VALUES(uid),
        name_de = VALUES(name_de),
        validFrom = VALUES(validFrom),
        validUntil = VALUES(validUntil)
");

    // Bind the parameters to the prepared statement
    if (!$stmt->bind_param("ssss", $uid, $name_de, $valid_from, $valid_until)) {
        cronError("Binding parameters failed: (" . $stmt->errno . ") " . $stmt->error);
    }

    // Execute the SQL statement to insert or update the semester data
    if (!$stmt->execute()) {
        cronError("Execute failed: (" . $stmt->errno . ") " . $stmt->error);
    }

    // Close the prepared statement
    $stmt->close();
}
