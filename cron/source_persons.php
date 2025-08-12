<?php /** @noinspection PhpUnhandledExceptionInspection */
global $db, $time;
if(!defined('koinon_cms')) {die('no access!');}

require_once "cron-utils.php";

echo "\n" . date('Y-m-d H:i', $time) . ": Source Persons: ";

$url_import = "https://campus.tum.de/tumonlinej/ws/webservice_v1.0/cdm/organization/persons/xml?token=".TUMONLINE_WEBSERVICE_TOKEN."&orgUnitID=".TUMONLINE_COURSE_ID."&language=";
$xml = simplexml_load_file($url_import);

$persons = [];
$org2person = [];

recursive_persons($xml);

function recursive_persons($org): void
{
    foreach ($org->orgUnit as $subOrg) {
        if (isset($subOrg->orgUnit)) {
            recursive_persons($subOrg);
        }
        parse_persons($subOrg);
    }
}

function parse_persons($org): void
{
    global $persons, $org2person;

    foreach ($org->person as $myPerson) {
        $pID = (string)$myPerson->personID;
        if (!isset($persons[$pID])) {
            $persons[$pID]['title'] = (string)$myPerson->title->text;
            $persons[$pID]['name_given'] = (string)$myPerson->name->given;
            $persons[$pID]['name_family'] = (string)$myPerson->name->family;
            $persons[$pID]['email'] = (string)$myPerson->contactData->email;
        }
        $org2person[] = ['orgUnitID' => (int)$org->orgUnitID, 'personID' => (string)$myPerson->personID, 'roleID' => (string)$myPerson->role->attributes()];
    }
}

# Write to DB
$stmt = $db->prepare("INSERT INTO source__persons (personID, tumID, name_given, name_family, title, email, display_name)
                                VALUES (?, ?, ?, ?, ?, ?, ?)
                                ON DUPLICATE KEY UPDATE
                                    name_given=VALUES(name_given),
                                    name_family=VALUES(name_family),
                                    title=VALUES(title),
                                    email=VALUES(email),
                                    display_name=VALUES(display_name),
                                    last_seen=NOW()");

if (!$stmt) {
    cronError("Prepare failed: (" . $db->errno . ") " . $db->error);
}

// Variables for binding
$personID = '';
$tumID = '';
$name_given = '';
$name_family = '';
$title = '';
$email = '';
$display_name = '';

if (!$stmt->bind_param("sssssss", $personID, $tumID, $name_given, $name_family, $title, $email, $display_name)) {
    cronError("Binding parameters failed: (" . $stmt->errno . ") " . $stmt->error);
}

foreach ($persons as $mypID => $myPerson) {
    $personID = $mypID;
    $name_given = $myPerson['name_given'];
    $name_family = $myPerson['name_family'];
    $title = $myPerson['title'];
    $email = $myPerson['email'];
    $tumID = get_tum_id($myPerson['email']) ?: $myPerson['email'];

    // Skip the insert if there is no TUM ID
    if (!$tumID) {
        cronWarn("Skipped personID: $personID due to missing TUM ID");
        continue;
    }

    // Check for duplicate TUM ID in the database before executing the insert
    $checkStmt = $db->prepare("SELECT personID FROM source__persons WHERE tumID = ?");
    if (!$checkStmt) {
        cronError("Prepare failed: (" . $db->errno . ") " . $db->error);
    }

    if (!$checkStmt->bind_param("s", $tumID)) {
        cronError("Binding parameters failed: (" . $checkStmt->errno . ") " . $checkStmt->error);
    }

    if (!$checkStmt->execute()) {
        echo "Error checking duplicate TUM ID for tumID: $tumID. Error: (" . $checkStmt->errno . ") " . $checkStmt->error;
        continue;
    }

    $checkStmt->store_result();
    if ($checkStmt->num_rows > 0) {
        echo "Duplicate TUM ID detected for tumID: $tumID. Skipping personID: $personID";
        $checkStmt->close();
        continue;
    }
    $checkStmt->close();

    // Execute the prepared statement
    if (!$stmt->execute()) {
        echo "Execute failed for personID: $personID, tumID: $tumID. Error: (" . $stmt->errno . ") " . $stmt->error;
    }
}

$stmt->close();
echo ' ' . count($persons) . ' persons added';


$db->query("TRUNCATE TABLE `source__person2org`");

$stmt2 = $db->prepare("INSERT IGNORE INTO source__person2org (personID,orgUnitID,roleID)
                                          VALUES (?,?,?)");
$personID = '';
$orgUnitID = 0;
$roleID = '';

if (!$stmt2->bind_param("sis",  $personID,$orgUnitID,$roleID)) {
    echo "Binding parameters 2 failed: (" . $stmt2->errno . ") " . $stmt2->error;
}

foreach ($org2person as $myRelation) {
    $orgUnitID = $myRelation['orgUnitID'];
    $personID = $myRelation['personID'];
    $roleID = $myRelation['roleID'];

    if (!$stmt2->execute()) {
        echo "Execute failed: (" . $stmt2->errno . ") " . $stmt2->error;
    }
}
$stmt2->close();
echo '; person2org: ' . count($org2person) . ' added';

# Anonymize old users
$db->query("UPDATE source__persons SET name_given='',name_family='',email='' WHERE `last_seen` < (NOW() - INTERVAL 5 YEAR)");