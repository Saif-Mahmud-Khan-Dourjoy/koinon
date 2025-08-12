<?php /** @noinspection PhpUnhandledExceptionInspection */

global $db;

require_once("cron-utils.php");

$current_date = date('Y-m-d');
$semester_array = $db->execute_query("
    SELECT 
        tumonline_short,
        IF('$current_date' BETWEEN startdate AND enddate, 1, 0) AS is_current_semester 
    FROM semester
    WHERE enddate>?
", [(new DateTime('6 months ago'))->format('Y-m-d')]);


if ($semester_array === false) {
    cronError("Semester array: (" . $db->errno . ") " . $db->error);
}

$semesters = [];
while ($row = $semester_array->fetch_assoc()) {
    $semesters[] = $row;
}

foreach ($semesters as $semester) {
    echo "Fetching data for semester: " . $semester['tumonline_short'] . "\n";

    $url = "co-tm-core/course/api/courses?limit=100&semester_key=20" . $semester['tumonline_short'];

    foreach (tumApiFollowCursor($url) as $course) {
        $course_uid = isset($course['uid']) ? (int)$course['uid'] : null;

        if (empty($course_uid)) {
            cronError("Course UID missing: " . json_encode($course));
        }

        $url_register_student = "co-tm-core/course/api/registrations?course_uid=" . $course_uid;
        $registrations = tumApiQuery($url_register_student)['items'];
        $number_student = count($registrations);

        // Extract additional course fields with default values if not set
        $blocked = $course['blocked'] ?? false;
        $elearning_event_type_key = $course['elearningEventTypeKey'] ?? null;
        $course_classification_key = $course['courseClassificationKey'] ?? null;
        $course_code = $course['courseCode'] ?? null;
        $course_identity_code_uid = $course['courseIdentityCodeUid'] ?? null;
        $course_type_key = $course['courseTypeKey'] ?? null;
        $credits = $course['credits'] ?? null;
        $instruction_languages = isset($course['instructionLanguages']) && is_array($course['instructionLanguages']) ? implode(',', $course['instructionLanguages']) : null;
        $main_language_of_instruction = $course['mainLanguageOfInstruction'] ?? null;
        $organisation_uid = $course['organisationUid'] ?? null;
        $registration_config_type_de = $course['registrationConfigType']['value']['de'] ?? null;
        $registration_config_type_en = $course['registrationConfigType']['value']['en'] ?? null;
        $semester_hours = $course['semesterHours'] ?? null;
        $teaching_units = $course['teachingUnits'] ?? null;
        $semester_key = $course['semesterKey'] ?? null;
        $title_de = $course['title']['value']['de'] ?? null;
        $title_en = $course['title']['value']['en'] ?? null;
        $number_of_student = $number_student;

        $stmt = $db->prepare("
                INSERT INTO source__course_lehrveranstaltungen (course_uid, blocked, elearning_event_type_key, course_classification_key, 
                    course_code, course_identity_code_uid, course_type_key, credits, instruction_languages, 
                    main_language_of_instruction, organisation_uid, registration_config_type_de, registration_config_type_en, semester_hours, 
                    teaching_units, semester_key, title_de, title_en, number_of_student)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    blocked = VALUES(blocked),
                    elearning_event_type_key = VALUES(elearning_event_type_key),
                    course_classification_key = VALUES(course_classification_key),
                    course_code = VALUES(course_code),
                    course_identity_code_uid = VALUES(course_identity_code_uid),
                    course_type_key = VALUES(course_type_key),
                    credits = VALUES(credits),
                    instruction_languages = VALUES(instruction_languages),
                    main_language_of_instruction = VALUES(main_language_of_instruction),
                    organisation_uid = VALUES(organisation_uid),
                    registration_config_type_de = VALUES(registration_config_type_de),
                    registration_config_type_en = VALUES(registration_config_type_en),
                    semester_hours = VALUES(semester_hours),
                    teaching_units = VALUES(teaching_units),
                    semester_key = VALUES(semester_key),
                    title_de = VALUES(title_de),
                    title_en = VALUES(title_en),
                    number_of_student = VALUES(number_of_student);
            ");

        if (!$stmt) {
            cronError("Prepare failed: (" . $db->errno . ") " . $db->error);
        }
        if (!$stmt->bind_param("ibsssssdsssssdissss", $course_uid, $blocked, $elearning_event_type_key, $course_classification_key,
            $course_code, $course_identity_code_uid, $course_type_key, $credits, $instruction_languages,
            $main_language_of_instruction, $organisation_uid, $registration_config_type_de, $registration_config_type_en, $semester_hours,
            $teaching_units, $semester_key, $title_de, $title_en, $number_of_student)) {
            cronError("Binding parameters failed: (" . $stmt->errno . ") " . $stmt->error);
        }

        if (!$stmt->execute()) {
            cronError("Execute failed: (" . $stmt->errno . ") " . $stmt->error);
        }

        $stmt->close();


        // Fetching course group data using the course UID
        $url_course_group = "co-tm-core/course/api/course-groups/?course_uid=" . $course_uid;  // API URL for course groups
        $groups_result = tumApiQuery($url_course_group);
        foreach ($groups_result['items'] as $group) {
            $registered_students = count(array_filter(
                $registrations,
                fn ($registration) => $registration["courseGroupUid"] == $group['uid'],
            ));
            $block = false;
            if (count($group['events']['items'] ?? []) > 0) {
                $first = $group['events']['items'][0];
                $last = $group['events']['items'][count($group['events']['items'])-1];
                $start = DateTime::createFromFormat('Y-m-d\TH:i:s', $first['start']);
                $end = DateTime::createFromFormat('Y-m-d\TH:i:s', $last['end']);
                $block = $end->diff($start)->days >= 90;
            }
            $db->execute_query("
                INSERT INTO source__course_group (uid, course_uid, name_de, name_en, standard_group, blockveranstaltung, registered_students)
                VALUES (?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    uid = VALUES(uid),
                    course_uid = VALUES(course_uid),
                    name_de = VALUES(name_de),
                    name_en = VALUES(name_en),
                    standard_group = VALUES(standard_group),
                    blockveranstaltung = VALUES(blockveranstaltung),
                    registered_students = VALUES(registered_students)",
                [
                    $group['uid'],
                    $group['courseUid'],
                    $group['name']['value']['de'] ?? null,
                    $group['name']['value']['en'] ?? null,
                    $group['standardGroup'],
                    $block,
                    $registered_students
                ]);
        }

        if (true) {
            // Fetching lectureship data for a given CourseUid current semester.
            $url_lec = "co-tm-core/course/api/lectureships?course_uid=" . $course_uid;

            foreach (tumApiFollowCursor($url_lec) as $lectureship) {
                echo 'Fetching lectureship Data: ' . json_encode($lectureship) . "\n";

                // Extracting relevant data from the lectureship response
                $lectureship_uid = $lectureship['uid'] ?? null;
                if (empty($lectureship_uid)) {
                    cronError("Lectureship UID missing: " . json_encode($lectureship));
                }

                $course_uid = $lectureship['courseUid'] ?? null;
                $function_key = $lectureship['functionKey'] ?? null;
                $person_uid = $lectureship['personUid'] ?? null;

                // Handling group data (taking the first group for simplicity, or you can loop through all groups)
                $group_uid = $lectureship['groups']['items'][0]['groupUid'] ?? null;

                // Handling remuneration data (taking the first remuneration for simplicity, or you can loop through all remunerations)
                $lectureship_type = $lectureship['remunerations']['items'][0]['lectureShipType'] ?? null;
                $teaching_units = $lectureship['remunerations']['items'][0]['teachingUnits'] ?? null;
                $semester_hours = $lectureship['remunerations']['items'][0]['semesterHours'] ?? null;

                $stmt = $db->prepare("
            INSERT INTO source__course_lectureship_data (lectureship_uid, course_uid, function_key, person_uid, group_uid, lectureship_type, teaching_units, semester_hours)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                course_uid = VALUES(course_uid),
                function_key = VALUES(function_key),
                person_uid = VALUES(person_uid),
                group_uid = VALUES(group_uid),
                lectureship_type = VALUES(lectureship_type),
                teaching_units = VALUES(teaching_units),
                semester_hours = VALUES(semester_hours)
        ");

                if (!$stmt) {
                    cronError("Prepare failed: (" . $db->errno . ") " . $db->error);
                }

                if (!$stmt->bind_param("ssssssii", $lectureship_uid, $course_uid, $function_key, $person_uid, $group_uid, $lectureship_type, $teaching_units, $semester_hours)) {
                    cronError("Binding parameters failed: (" . $stmt->errno . ") " . $stmt->error);
                }

                if (!$stmt->execute()) {
                    cronError("Execute failed: (" . $stmt->errno . ") " . $stmt->error);
                }

                $stmt->close();
            }
        }
    }
}