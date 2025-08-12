<?php /** @noinspection PhpUnhandledExceptionInspection */
/**
 * SHORT DOCUMENTATION
 * View full documentation here: https://public.api.campusonline.community/public/app/openapi/org
 *
 * System fetches the data from the Database which gives us the RoleName and Person Uid.
 * Using these data we'll fetch the organisation details from the following API and adds the data to the source__roleperson2org table.
 *
 * API: co-auth/auth/api/person-roles?person_uid={$personUid}&role_name={$roleDetails[1]}&role_namespace={$roleDetails[0]}
 *
 **/
global $db;

require_once("cron-utils.php");

// Empty source__roleperson2org table
// This is the fastest way to make sure we are not storing any invalid / old data in this table and the relations are cleared
// We are receiving all relations anyway.
$db->query("TRUNCATE TABLE source__roleperson2org");

$result = $db->query("SELECT org_num FROM source__orgs");
if (!$result) {
    cronError("Failed to execute valid organisation fetch query: " . $db->error);
}

$validOrgIds = $result->fetch_all(MYSQLI_ASSOC); // Fetch as associative array for clarity
$validOrgIds = array_column($validOrgIds, 'org_num');

$query = $db->query("SELECT srp.id, sr.name, srp.person_uid FROM source__role2person srp LEFT JOIN source__role sr ON srp.role_id = sr.id");
while ($row = $query->fetch_assoc()) {
    $roleDetails = explode("/", (string)$row['name']);
    if (count($roleDetails) < 2) {
        cronWarn("Invalid role name format: " . $row['name']);
        continue;
    }

    $personUid = $row['person_uid'];
    $rolePersonId = $row['id'];

    // Call API to get person organization details
    $personOrganisationDetails = tumApiQuery("co-auth/auth/api/person-roles?person_uid=$personUid&role_name=$roleDetails[1]&role_namespace=$roleDetails[0]");

    if (!is_array($personOrganisationDetails) || !isset($personOrganisationDetails['items'])) {
        cronWarn("Invalid response from API for person_uid: $personUid");
        continue;
    }

    if (!count($personOrganisationDetails['items'])) {
        continue;
    }
    foreach ($personOrganisationDetails['items'] as $item) {
        $orgId = null;
        if (preg_match('/org-(\\d+)/', (string)$item, $matches)) {
            $orgId = $matches[1];
        }

        if (!$orgId) {
            cronError("Failed to extract org_id from item for person_uid: $personUid");
        }

        if (!in_array($orgId, $validOrgIds)) {
            // not associated with an organization we care about
            continue;
        }

        // Insert into source__roleperson2org
        $stmt = $db->prepare("INSERT IGNORE INTO source__roleperson2org (person_role_id, org_id) VALUES (?, ?)");

        if (!$stmt) {
            cronError("Failed to prepare statement: " . $db->error);
        }

        if (!$stmt->bind_param("is", $rolePersonId, $orgId)) {
            cronError("Failed to bind parameters: " . $stmt->error);
        }

        if (!$stmt->execute()) {
            cronError("Failed to execute insert statement for person_role_id: $rolePersonId, org_id: $orgId - " . $stmt->error);
        }

        $stmt->close();
    }
}
