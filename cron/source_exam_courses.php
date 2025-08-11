<?php /** @noinspection PhpUnhandledExceptionInspection */
global $semester_tumonline, $db;
require_once("semester.php");
require_once("cron-utils.php");

global $access_token;

foreach (tumApiFollowCursor('co-tm-core/exam/api/exam-courses?semester_key=' . $semester_tumonline) as $item) {
    $data = [];
    // mandatory fields
    $data['uid'] = $item['uid'];
    // some courses only have one language, just insert them duplicated for now
    // most courses do dave both languages.
    if (!isset($item['title']['value']['de']) && !isset($item['value']['en'])) {
        echo 'skipping ' . $item['uid'] . "because no usable title could be found!\n";
        continue;
    }
    if (!isset($item['title']['value']['en'])) {
        $data['title_de'] = $item['title']['value']['de'];
        $data['title_en'] = $item['title']['value']['de'];
    } elseif (!isset($item['title']['value']['de'])) {
        $data['title_de'] = $item['title']['value']['en'];
        $data['title_en'] = $item['title']['value']['en'];
    } else {
        $data['title_de'] = $item['title']['value']['de'];
        $data['title_en'] = $item['title']['value']['en'];
    }
    $data['semester_key'] = $item['semesterKey'];
    $data['exam_course_type_key'] = $item['examCourseTypeKey'];
    $data['organisation_uid'] = $item['organisationUid'];
    $data['semester_hours'] = intval($item['semesterHours']);
    // optional fields
    if (isset($item['examCode'])) {
        $data['exam_code'] = $item['examCode'];
    }
    if (isset($item['credits'])) {
        $data['credits'] = intval($item['credits']);
    }
    if (isset($item['courseIdentityCodeUid'])) {
        $data['course_identity_code_uid'] = $item['courseIdentityCodeUid'];
    }
    // TODO: managers
    $columns = join(',', array_keys($data));
    $values_placeholders = join(',', array_fill(0, count($data), '?'));
    $query = $db->prepare("REPLACE INTO source__exam_courses ($columns) VALUES (" . $values_placeholders . ")");
    $types = "";
    foreach ($data as $key => $value) {
        if ($key == "semester_hours" || $key == "credits") {
            // the only two numeric fields, all others are specified as strings
            $types .= 'i';
        } else {
            $types .= 's';
        }
    }
    $query->bind_param($types, ...array_values($data));
    $query->execute();
}
