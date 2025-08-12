<?php
global $db, $time;
if(!defined('koinon_cms')) {die('no access!');}

echo "\n" . date('Y-m-d H:i', $time) . ": Source Courses ";

if (date('n')>3 AND date('n')<10) {
    $teachingTerm = 's';
    $start_year = date('y');
}
else {
    $teachingTerm = 'w';
    $start_year = date('n')<4 ? date('y')-1 : date('y');
}
$semester_short = $start_year.strtoupper($teachingTerm);
$semester = $db->query("SELECT semesterid FROM semester WHERE tumonline_short='".$semester_short."'")->fetch_assoc();

# check for existing courses
$check_courses = $db->query("SELECT id FROM source__courses WHERE teachingTerm='".$semester['semesterid']."'")->num_rows;

if($check_courses==0) {
    $url_import = "https://campus.tum.de/tumonlinej/ws/webservice_v1.0/cdm/organization/courses/xml?token=" . TUMONLINE_WEBSERVICE_TOKEN . "&orgUnitID=" . TUMONLINE_COURSE_ID . "&teachingTerm=" . $teachingTerm;
    $xml = simplexml_load_file($url_import);

    $courses = [];
    $course2person = [];

    recursive_courses($xml);

    $imported_persons_req = $db->query("SELECT p.personID FROM `source__persons` p JOIN source__person2org p2o ON p.personID=p2o.personID WHERE p2o.roleID IN ('PR','WM', 'WD', 'LP', 'PL', 'LA')");
    while ($imported_persons = $imported_persons_req->fetch_assoc()) {
        $url_import_per_person = "https://campus.tum.de/tumonlinej/ws/webservice_v1.0/cdm/person/courses/xml?token=" . TUMONLINE_WEBSERVICE_TOKEN . "&personID=".$imported_persons['personID']."&teachingTerm=" . $teachingTerm;

        // Initialize cURL
        $ch = curl_init($url_import_per_person);
        curl_setopt($ch, CURLOPT_NOBODY, true);
        curl_exec($ch);
        $responseCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if($responseCode == 200) {
            $xml_person = simplexml_load_file($url_import_per_person);
            if ($xml_person !== false) {
                if (!empty($xml_person->course)) {
                    // Proceed with processing as there are courses affiliated
                    parse_courses($xml_person);
                }
            }
        }
    }

    $stmt = $db->prepare("INSERT IGNORE INTO source__courses (courseID,courseCode,orgUnitID,credits_hoursPerWeek,courseName,teachingTerm,teachingActivityID)
                                          VALUES (?,?,?,?,?,?,?)");
    $courseID = 0;
    $courseCode = '';
    $orgUnitID = 0;
    $credits_hoursPerWeek = 0;
    $courseName = '';
    $teachingActivityID = '';
    $teachingTermID = $semester['semesterid'];

    if (!$stmt->bind_param("isiisis", $courseID, $courseCode, $orgUnitID, $credits_hoursPerWeek, $courseName, $teachingTermID, $teachingActivityID)) {
        echo "Binding parameters failed: (" . $stmt->errno . ") " . $stmt->error;
    }

    foreach ($courses as $myCode => $myCourse) {
        $courseID = $myCourse['courseID'];
        $courseCode = $myCode;
        $orgUnitID = $myCourse['orgUnitID'];
        $credits_hoursPerWeek = $myCourse['credits_hoursPerWeek'];
        $courseName = $myCourse['courseName'];
        $teachingActivityID = $myCourse['teachingActivityID'];

        if (!$stmt->execute()) {
            echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
        }
    }
    $stmt->close();

    echo '\n courses: ' . count($courses) . ' added';


    $stmt2 = $db->prepare("INSERT IGNORE INTO source__course2person (courseSourceID,personID,roleID)
                                          VALUES (?,?,?)");
    $courseID = 0;
    $personID = '';
    $roleID = '';

    if (!$stmt2->bind_param("iss", $courseID, $personID, $roleID)) {
        echo "Binding parameters 2 failed: (" . $stmt2->errno . ") " . $stmt2->error;
    }

    foreach ($course2person as $myRelation) {
        $courseID = $myRelation['courseID'];
        $personID = $myRelation['personID'];
        $roleID = $myRelation['roleID'];

        if (!$stmt2->execute()) {
            echo "Execute failed: (" . $stmt2->errno . ") " . $stmt2->error;
        }
    }
    $stmt2->close();

    echo '\n course2person: ' . count($course2person) . ' added';
}

function recursive_courses($org): void
{
    foreach ($org->orgUnit as $subOrg) {
        if (isset($subOrg->orgUnit)) {
            recursive_courses($subOrg);
        }
        parse_courses($subOrg);
    }
}

function parse_courses($org): void
{
    global $courses, $course2person;
    foreach ($org->course as $course) {
        if (!empty((string)$course->courseCode) and !isset($courses[(string)$course->courseCode]) and isset($course->contacts->person->personID)) {
            $i = (string)$course->courseCode;
            foreach ($course->contacts->person as $myPerson) {
                $course2person[] = ['courseID' => (int)$course->courseID, 'personID' => (string)$myPerson->personID, 'roleID' => (string)$myPerson->role->attributes()];
            }

            $courses[$i]['courseID'] = (int)$course->courseID;
            $courses[$i]['orgUnitID'] = (int)$org->orgUnitID;
            $courses[$i]['credits_hoursPerWeek'] = (int)$course->credits->attributes();
            $courses[$i]['courseName'] = (string)$course->courseName->text;
            $courses[$i]['teachingActivityID'] = (string)$course->teachingActivity->teachingActivityID;
        }
    }
}