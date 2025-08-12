<?php /** @noinspection PhpUnhandledExceptionInspection */

global $db;

require_once("cron-utils.php");

// Fetch country data from external API
$url = "https://restcountries.com/v3.1/all?fields=name,flags,idd,ccn3,translations";
$response = file_get_contents($url);
$countries = json_decode($response, true);

if (!is_array($countries)) {
    cronError("Invalid API response format.");
}

foreach ($countries as $country) {
    $name_en = $country['name']['common'] ?? null;
    $ccn3 = $country['ccn3'] ?? null;
    if ($name_en === 'Kosovo' && !$ccn3) {
        $ccn3 = '999';
    }
    $name_ge = $country['translations']['deu']['common'] ?? null;
    $flag_svg = $country['flags']['svg'] ?? null;

    $phone_code = null;
    if (isset($country['idd']['root'], $country['idd']['suffixes'][0])) {
        $phone_code = $country['idd']['root'] . $country['idd']['suffixes'][0];
    }

    // Skip incomplete records
    if (!$ccn3 || !$name_en) {
        cronWarn("Skipping incomplete country record: " . json_encode($country));
        continue;
    }

    // Insert or update country
    $stmt = $db->prepare("
        INSERT INTO source__country (ccn3, phone_code, name_en, name_ge, flag_svg)
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            phone_code = VALUES(phone_code),
            name_en = VALUES(name_en),
            name_ge = VALUES(name_ge),
            flag_svg = VALUES(flag_svg)
    ");

    if (!$stmt) {
        cronError("Prepare failed: " . $db->error);
    }

    if (!$stmt->bind_param("sssss", $ccn3, $phone_code, $name_en, $name_ge, $flag_svg)) {
        cronError("Binding failed: " . $stmt->error);
    }

    if (!$stmt->execute()) {
        cronWarn("Execute failed for $ccn3: " . $stmt->error);
    }

    echo "Inserted/Updated: $ccn3 - $name_en\n";
    $stmt->close();
}
