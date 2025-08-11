<?php
/** @noinspection PhpUnhandledExceptionInspection */

global $db;
require_once("cron-utils.php");

$total = 0;
function fetch_exams(string $semester, int $offset, int $limit): void
{
    global $db, $total;

    if ($limit === 0) return;

    try {
        $result = tumApiQuery("co-xm-core/exam/api/exam-events?limit=$limit&offset=$offset&semester_key=$semester");

        if (!$result || !isset($result['items']) || !is_array($result['items'])) {
            cronError("Invalid API response structure");
        }

        foreach ($result['items'] as $exam) {
            $total++;
            $uid = $exam['examUid'] ?? null;

            // Skip exams without UID
            if (!$uid) {
                cronWarn("Skipping exam with missing UID: " . json_encode($exam));
                continue;
            }

            $organisationUid = $exam['organisationUid'] ?? null;
            $examCourseUid = $exam['examCourse']['uid'] ?? null;
            $gradingScaleKey = $exam['gradingScaleKey'] ?? null;
            $examType = $exam['examType'] ?? [];
            $examTypeKey = $examType['key'] ?? null;
            $examTypeTitleDe = $examType['title']['value']['de'] ?? null;
            $examTypeTitleEn = $examType['title']['value']['en'] ?? null;
            $examMode = $exam['examMode'] ?? [];
            $examModeKey = $examMode['key'] ?? null;
            $examModeTitleDe = $examMode['title']['value']['de'] ?? null;
            $examModeTitleEn = $examMode['title']['value']['en'] ?? null;
            $examStatus = $exam['examStatus'] ?? [];
            $examStatusKey = $examStatus['key'] ?? null;
            $examStatusTitleDe = $examStatus['title']['value']['de'] ?? null;
            $examStatusTitleEn = $examStatus['title']['value']['en'] ?? null;
            $examFrom = $exam['examFrom'] ?? null;
            $examUntil = $exam['examUntil'] ?? null;
            $registrationFrom = $exam['registrationFrom'] ?? null;
            $registrationUntil = $exam['registrationUntil'] ?? null;
            $deregistrationUntil = $exam['deregistrationUntil'] ?? null;
            $studentAccessFlag = !empty($exam['studentAccessFlag']) ? (int)$exam['studentAccessFlag'] : 0;
            $gradeAccessFlag = !empty($exam['gradeAccessFlag']) ? (int)$exam['gradeAccessFlag'] : 0;
            $noteAccessFlag = !empty($exam['noteAccessFlag']) ? (int)$exam['noteAccessFlag'] : 0;
            $numberOfParticipants = $exam['numberOfParticipants'] ?? null;
            $maxNumberOfParticipants = $exam['maxNumberOfParticipants'] ?? null;
            $registrationNote = $exam['registrationNote']['value'] ?? [];
            $registrationNoteDe = $registrationNote['de'] ?? null;
            $registrationNoteEn = $registrationNote['en'] ?? null;

            $db->execute_query(
                "INSERT INTO source__exams VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
                ON DUPLICATE KEY UPDATE
                    organisation_uid=VALUES(organisation_uid),
                    exam_course_uid=VALUES(exam_course_uid),
                    grading_scale_key=VALUES(grading_scale_key),
                    type_key=VALUES(type_key),
                    type_title_de=VALUES(type_title_de),
                    type_title_en=VALUES(type_title_en),
                    mode_key=VALUES(mode_key),
                    mode_title_de=VALUES(mode_title_de),
                    mode_title_en=VALUES(mode_title_en),
                    status_key=VALUES(status_key),
                    status_title_de=VALUES(status_title_de),
                    status_title_en=VALUES(status_title_en),
                    exam_from=VALUES(exam_from),
                    exam_until=VALUES(exam_until),
                    registration_from=VALUES(registration_from),
                    registration_until=VALUES(registration_until),
                    deregistration_until=VALUES(deregistration_until),
                    student_access_flag=VALUES(student_access_flag),
                    grade_access_flag=VALUES(grade_access_flag),
                    note_access_flag=VALUES(note_access_flag),
                    number_of_participants=VALUES(number_of_participants),
                    max_number_of_participants=VALUES(max_number_of_participants),
                    registration_note_de=VALUES(registration_note_de),
                    registration_note_en=VALUES(registration_note_en)",
                [
                    $uid, $organisationUid, $examCourseUid, $gradingScaleKey,
                    $examTypeKey, $examTypeTitleDe, $examTypeTitleEn,
                    $examModeKey, $examModeTitleDe, $examModeTitleEn,
                    $examStatusKey, $examStatusTitleDe, $examStatusTitleEn,
                    $examFrom, $examUntil, $registrationFrom, $registrationUntil, $deregistrationUntil,
                    $studentAccessFlag, $gradeAccessFlag, $noteAccessFlag,
                    $numberOfParticipants, $maxNumberOfParticipants,
                    $registrationNoteDe, $registrationNoteEn
                ]
            );

            // exam managers data store
            $managers = $exam['examManagers'] ?? [];
            foreach ($managers as $manager) {
                $personUid = $manager['personUid'] ?? null;
                $functionKey = $manager['functionKey'] ?? null;

                if ($personUid && $functionKey) {
                    try {
                        $db->execute_query(
                            "INSERT INTO source__exam_managers
                            (person_uid, function_key, exam_event_uid)
                            VALUES (?, ?, ?)
                            ON DUPLICATE KEY UPDATE
                                function_key = VALUES(function_key)",
                            [$personUid, $functionKey, $uid]
                        );
                    } catch (Exception $e) {
                        cronWarn("Manager insert failed for exam $uid: " . $e->getMessage());
                    }
                } else {
                    cronWarn("Invalid manager data for exam $uid: " . json_encode($manager));
                }
            }
        }
    } catch (Exception $e) {
        if (str_contains($e->getMessage(), '500')) {
            if ($limit === 1) {
                echo "Persistent 500 error at offset $offset - giving up";
                return;
            }
            $halfLimit = (int)floor($limit / 2);
            fetch_exams($semester, $offset, $halfLimit);
            fetch_exams($semester, $offset + $halfLimit, $limit - $halfLimit);
        } else {
            echo "Non-500 error encountered: " . $e->getMessage();
        }
    }
}

// as of right now, the exam API does no filtering, the magic 200k offset is used to compensate for this effect.
$semesterKey = '2024W';
try {
    echo "Fetching exams for semester: $semesterKey\n";
    fetch_exams($semesterKey, 200000, 1000000000);
} catch (Exception $e) {
    cronError("Failed to process semester $semesterKey: " . $e->getMessage());
}
