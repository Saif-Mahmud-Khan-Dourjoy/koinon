<?php /** @noinspection PhpUnhandledExceptionInspection */

global $db;

require_once("cron-utils.php");

$url = "co-sm-core/study/api/degree-programmes?limit=1000";

//fetch data from the API
foreach (tumApiFollowCursor($url) as $prog) {
    echo 'Fetching Degree Programs:'.json_encode($prog)."\n";

    // Extract common field
    $admission_type = $prog['admissionType'] ?? null;
    $curriculum_uid = $prog['curriculumUid'] ?? null;
    $degree_programme_type = $prog['degreeProgrammeType'] ?? null; // SINGLE or COMPOSITE
    if (empty($degree_programme_type)) {
        echo "NULL degreeProgrammeType for degree programme: " .json_encode($prog)."\n";
    }
    $identifier = $prog['identifier'] ?? null;
    if (empty($identifier)) {
        echo "NULL identifier for degree programme: " .json_encode($prog)."\n";
    }
    $intended_degree_key = $prog['intendedDegree']['key'] ?? null;
    if (empty($intended_degree_key)) {
        echo "NULL intendedDegreeKey for degree programme: " .json_encode($prog)."\n";
    }
    $intended_degree_name_de = $prog['intendedDegree']['name']['value']['de'] ?? null;
    $intended_degree_name_en = $prog['intendedDegree']['name']['value']['en'] ?? null;
    //Extract Subject Field
    $subject_code = $prog['subject']['code'] ?? null;
    if (empty($subject_code)) {
        echo "NULL subject code for degree programme: " .json_encode($prog)."\n";
    }
    $subject_name_de = $prog['subject']['name']['value']['de'] ?? null;
    $subject_name_en = $prog['subject']['name']['value']['en'] ?? null;
    $subject_uid = $prog['subject']['uid'] ?? null;
    if (empty($subject_uid)) {
        echo "NULL subjectUID for degree programme: " .json_encode($prog)."\n";
    }

    // Extract partial degree programmes for COMPOSITE
    $partial_degree_programmes = null;
    if ($degree_programme_type === 'COMPOSITE') {
        $partial_degree_programmes = json_encode($prog['partialDegreeProgrammes'] ?? []);
        $subject_code = null; // Reset as this is irrelevant for COMPOSITE
        $subject_name_de = null;
        $subject_name_en = null;
        $subject_uid = null;
    }

    $studiengang_uid = isset($prog["uid"]) ? (int)$prog["uid"] : null;

    if (empty($studiengang_uid)) {
        cronError("Invalid degree uid for degree programs: " . json_encode($prog));
    }

    $stmt = $db->prepare("INSERT INTO `source__degree_programmes` (`admission_type`, `curriculum_uid`, `degree_programme_type`, `identifier`, `intended_degree_key`, `intended_degree_name_de`, `intended_degree_name_en`, `subject_code`, `subject_name_de`, `subject_name_en`, `subject_uid`, `partial_degree_programmes`, `studiengang_uid`) 
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ? , ?, ?)
     ON DUPLICATE KEY UPDATE
    admission_type = VALUES(admission_type),
    curriculum_uid = VALUES(curriculum_uid),
    degree_programme_type = VALUES(degree_programme_type),
    identifier = VALUES(identifier),
    intended_degree_key = VALUES(intended_degree_key),
    intended_degree_name_de = VALUES(intended_degree_name_de),
    intended_degree_name_en = VALUES(intended_degree_name_en),
    subject_code = VALUES(subject_code),
    subject_name_de = VALUES(subject_name_de),
    subject_name_en = VALUES(subject_name_en),
    subject_uid = VALUES(subject_uid),
    partial_degree_programmes = VALUES(partial_degree_programmes);
");

    if (!$stmt) {
        cronError("Could not prepare statement: " . $db->errno . ": " . $db->error);
    }

    if (!$stmt->bind_param("ssssssssssssi", $admission_type, $curriculum_uid, $degree_programme_type, $identifier, $intended_degree_key, $intended_degree_name_de, $intended_degree_name_en, $subject_code, $subject_name_de, $subject_name_en, $subject_uid, $partial_degree_programmes, $studiengang_uid)) {
        cronError("Could not bind parameters: " . $stmt->errno . ": " . $stmt->error);
    }

    if (!$stmt->execute()) {
        cronError("Could not execute statement: " . $stmt->errno . ": " . $stmt->error);
    }

    $stmt->close();
}