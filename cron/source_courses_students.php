<?php
global $db, $time;
if(!defined('koinon_cms')) {die('no access!');}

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
$check_courses = $db->query("SELECT SUM(registeredStudents) as sum FROM source__courses WHERE teachingTerm='".$semester['semesterid']."'")->fetch_assoc();

if($check_courses['sum']==0) {
    echo "\n" . date('Y-m-d H:i', $time) . ": Source Courses Count Students";

    $courses_req = $db->query("SELECT courseID FROM source__courses WHERE teachingTerm='".$semester['semesterid']."'");

    $stmt = $db->prepare("UPDATE source__courses SET registeredStudents=? WHERE courseID=?");
    $myCourseID = 0;
    $registeredStudents = 0;
    if (!$stmt->bind_param("ii",$registeredStudents, $myCourseID)) {
        echo "Binding parameters failed: (" . $stmt->errno . ") " . $stmt->error;
    }

    while ($myCourses = $courses_req->fetch_assoc()) {
        $myCourseID = $myCourses['courseID'];
        $student_url = "https://campus.tum.de/tumonlinej/ws/webservice_v1.0/cdm/course/students/xml?token=" . TUMONLINE_WEBSERVICE_TOKEN . "&courseID=".$myCourseID."&language=";

        // Initialize cURL
        $ch = curl_init($student_url);
        curl_setopt($ch, CURLOPT_NOBODY, true);
        curl_exec($ch);
        $responseCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if($responseCode == 200) {
            $xml = simplexml_load_file($student_url);
            $registeredStudents = $xml->person->count();

            if (!$stmt->execute()) {
                echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
            }
        }
    }
    $stmt->close();
}