<?php

use koinon\models\common\Language;
use koinon\projectstudies\models\Projectstudy;
use koinon\projectstudies\models\ProjectstudyConfiguration;

/**
 * @param string $url
 * @param string $method
 * @param mixed[] $data
 * @return mixed
 * @throws Exception
 */
function tumApiQuery(string $url, string $method = "GET", ?array $data = null): mixed
{
    echo 'running api query: ' . TUM_API_URL . $url . "\n";
    global $api_jwt;
    if (!isset($api_jwt)) {
        $api_jwt = fetchAccessToken();
    }

    $options = [
        CURLOPT_URL => TUM_API_URL . $url,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
    ];
    $headers = [
        'Authorization: Bearer ' . $api_jwt,
        'accept: application/json',
    ];
    if ($data !== null) {
        if ($method === 'POST' || $method === 'PUT') {
            $options[CURLOPT_POSTFIELDS] = json_encode($data);
            $headers[] = 'Content-Type: application/json';
        } else {
            $options[CURLOPT_POSTFIELDS] = http_build_query($data);
        }
    }
    $options[CURLOPT_HTTPHEADER] = $headers;
    $curl = curl_init() or throw new Exception('Curl init failed');
    curl_setopt_array($curl, $options);
    $response = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    if ($httpCode == 401) {
        echo "failed with HTTP status code: $httpCode, getting a new access token...\n";
        $api_jwt = fetchAccessToken();
        $headers[0] = 'Authorization: Bearer ' . $api_jwt;
        $options[CURLOPT_HTTPHEADER] = $headers;
        $curl = curl_init() or throw new Exception('Curl init failed');
        curl_setopt_array($curl, $options);
        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
    }
    if ($response === false || $response === true) {
        $error = curl_error($curl);
        throw new Exception("Request failed with cURL error: $error");
    }
    if ($httpCode !== 200) {
        echo "Request failed with HTTP status code: $httpCode\nResponse Body: $response\nRequest URL: $url\nRequest Method: $method\nRequest Headers: " . json_encode($headers) . "\nRequest Data: " . json_encode($data);
        throw new Exception("Request failed with HTTP status code: $httpCode");
    }
    $decodedResponse = json_decode($response, true);
    if ($decodedResponse === null && json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception("Failed to decode the API response as JSON. Response Body: $response");
    }
    return $decodedResponse;
}

/**
 * @throws Exception
 */
function fetchAccessToken(): string
{
    echo "fetching access token... ";
    $data = ['grant_type' => 'client_credentials'];

    $options = [
        CURLOPT_URL => TUM_API_TOKEN_URL,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/x-www-form-urlencoded',
            'Authorization: Basic ' . base64_encode(TUM_API_CLIENT_ID . ":" . TUM_API_CLIENT_SECRET),
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POSTFIELDS => http_build_query($data),
    ];

    $curl = curl_init() or throw new Exception('Curl init failed');
    curl_setopt_array($curl, $options);
    $response = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    if (!$response || $response === true) {
        $error = curl_error($curl);
        throw new Exception("Request failed with cURL error: $error");
    }
    if ($httpCode !== 200) {
        throw new Exception("Request failed with HTTP status code: $httpCode");
    }

    $decodedResponse = json_decode($response, true);
    if ($decodedResponse === null && json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception("Failed to decode the API response as JSON. Response Body: $response");
    }
    if (!is_array($decodedResponse) || !isset($decodedResponse['access_token'])) {
        throw new Exception("Bad result format: missing access token in fetchAccessToken()");
    }
    $access_token = $decodedResponse['access_token'];

    echo "success\n";
    return $access_token;
}

global $db, $config, $userdata, $base_url;
if (!isset($_ENV['DOCKER'])) {
    $userAPI = $userdata['username'];
} else {
    $userAPI = 'ne38xip'; # for testing, use PHVL
}

/** @var Projectstudy $projectstudy */

$finalThesisType = 9;
$finalThesisPerson_betreuer = "MITWPRUE";
$finalThesisPerson_pruefer = "BEURPRUE";
$typeKey = "PRUEFARB";

$error = false;

// for a student, a study UID is a UID for the specific attempt of a student to complete a degree programme.
// It incorporates both information about which student, study programm and a grade (with its credits) is attached to it.
/**
 * @throws Exception
 */
function get_student_study_uid(string $matriculation, ProjectstudyConfiguration $type): ?string
{
    global $db;

    //Get Students UID via matriculation
    $student_data = tumApiQuery('co-sm-core/study/api/student-persons?matriculation_number_starts_with=' . $matriculation);
    if (!is_array($student_data) || !isset($student_data['items']) || !isset($student_data['items'][0]) || !isset($student_data['items'][0]['uid'])) {
        throw new Exception("unexpected format for student data: " . var_export($student_data, true));
    }
    $studentUID = $student_data['items'][0]['uid'];

    $student_data = tumApiQuery('co-sm-core/study/api/study-details?person_uid=' . $studentUID);
    if (!is_array($student_data) || !isset($student_data['items'])) {
        throw new Exception("unexpected format for student study data: " . var_export($student_data, true));
    }
    $student_studies = $student_data['items'];
    // From the documentation:
    // There are the following status types: G logisch gelöscht, I gemeldet, Z geschlossen, X geschlossen (Abschluss u./o. keine Fortsetzung möglich),
    // Y geschlossen (erschwert zu öffnen), U beurlaubt, V Verzicht auf Studienplatz, E Ersteinschreibung, B Neueinschreibung, LOWER_Y wieder einzuschreiben,
    // LOWER_Z wieder einzuschreiben, R Rücktritt von Immatrikulation, LOWER_A Studienplatz angenommen, LOWER_O Studium offen, LOWER_F Fehler
    // maybe, more options are necessary here
    $student_studies = array_filter($student_studies, fn ($study) => $study['registrationStatusType'] == 'I');
    $student_kennzahl = sprintf('%03d', $type->studiengang->kennzahl);

    foreach ($student_studies as $study) {
        $degreeProgrammeData = $db->execute_query("SELECT * FROM source__degree_programmes WHERE studiengang_uid=?", [$study['degreeProgrammeUid']])->fetch_assoc();
        if ($degreeProgrammeData['intended_degree_key'] == $type->abschluss->abschlussid and
            $degreeProgrammeData['subject_code'] == $student_kennzahl) {
            return $study['uid'];
        }
    }
    return null;
}

$_SESSION['open_windows'] = [];
ob_start();

try {
    $organization_data = $db->execute_query("SELECT * FROM lehrstuhl WHERE id=?", [$userdata['org']]);
    if ($organization_data->num_rows != 1) {
        throw new Exception("The uploading person's organization could not be fetched from the database");
    }
    $organization_data = $organization_data->fetch_assoc();

    $usernames = [$userAPI, $projectstudy->betreuer_1?->username, $projectstudy->betreuer_2?->username,
        $projectstudy->pruefer_1?->username, $projectstudy->pruefer_2?->username];
    $usernames = array_unique(array_filter($usernames));
    $user_uids = [];
    foreach ($usernames as $username) {
        $data = tumApiQuery('co-brm-core/org/api/person-identifiers/mappings/CO.USERNAME/CO.PERSON_UID?uid=' . $username);
        if (!is_array($data) || !isset($data['mappings']) || !is_array($data['mappings'])) {
            throw new Exception('no mapping result for user ' . $username);
        }
        $uid = array_values($data['mappings'])[0];
        $user_uids[$username] = $uid;
    }

    foreach ($projectstudy->students as $student) {
        if ($student->thesis_uid != null) {
            // skip students that already have a thesis generated in TUMonline.
            // this may be useful in cases where the transfer fails only for one student and the school office just wants to try the transfer again.
            continue;
        }
        $study_uid = get_student_study_uid($student->matrikel, $student->type);
        if (!isset($study_uid)) {
            throw new Exception('Student is not currently Matriculated in any study of the School of' . $config['school']);
        }
        if (!isset($student->grade->id)) {
            throw new Exception('Old grade, cannot enter correctly');
        }

        $thesisFinalData = [
            "organisationUid" => $student->type->studiengang->tumonline_id,
            "studyUid" => $study_uid,
            "topic" => $projectstudy->title_de,
            "languageKey" => match ($projectstudy->language) {
                Language::German => 'DE',
                Language::English => 'EN',
                null => null,
            },
            "translatedTopic" => [
                "value" => [
                    "en" => $projectstudy->title_en,
                ]
            ],
            "gradeKey" => $student->grade->key,
            "gradeCommentKey" => $student->grade->grade_comment_key,
            "finalThesisTypeKey" => $typeKey,
            "modificationResource" => [
                "modifiedByPersonUid" => $user_uids[$userAPI],
                "modifiedByClientId" => TUM_API_CLIENT_ID,
                "modifiedAt" => (new DateTime())->format("Y-m-d\TH:i:sP"), // now
                "type" => "CREATE"
            ],
            "assessmentDateAt" => $projectstudy->date_grading?->format("Y-m-d\TH:i:sP"),
            // TODO: credits: get from module in source table
            "startDateAt" => $projectstudy->date_beginn->format("Y-m-d\TH:i:sP"),
            // TODO: accounting date
            // executing organisation
            "recognised" => false,
            // external organization data
            "submissionDateAt" => $projectstudy->date_abgabe?->format("Y-m-d\TH:i:sP"),
            // submissionEntryDateAt
            // comment
            "gradeAccessFlag" => true, // the student has already seen their grade in the email sent to them, so they should also see them in TUMonline
            "preliminarilyRegistered" => false,
            "latestSubmissionDateUntil" => $projectstudy->date_due?->format("Y-m-d\TH:i:sP"),
            // publication UID
            // TODO: course hours: get from module in source table
            // internal remark
            "initialTopic" => $projectstudy->title_temp,
        ];
        if ($projectstudy->date_presentation != null) {
            $thesisFinalData['additionalAchievementDateAt'] = $projectstudy->date_presentation->format("Y-m-d\TH:i:sP");
        }

        $thesisUID = tumApiQuery('co-xm-core/final-thesis/api/final-theses', method: 'POST', data: $thesisFinalData);
        if (!is_array($thesisUID) || !isset($thesisUID['uid'])) {
            throw new Exception('Expected UID field in result from creating the thesis');
        }
        $thesisUID = $thesisUID['uid'];

        $db->execute_query(
            "UPDATE lehre__project_studies SET thesis_uid=? WHERE active AND studentid=?",
            [$thesisUID, $student->id]
        );
        if ($projectstudy->betreuer_1 != null && isset($user_uids[$projectstudy->betreuer_1->username])) {
            $personData = [
                'personUid' => $user_uids[$projectstudy->betreuer_1->username],
                'finalThesisPersonTypeKey' => $finalThesisPerson_betreuer,
                'finalThesisUid' => $thesisUID,
            ];
            try {
                tumApiQuery("co-xm-core/final-thesis/api/final-thesis-persons", 'POST', $personData);
            } catch (Exception) {
                // do nothing, just fish the other persons
                // TODO: handle this better
            }
        }
        if ($projectstudy->betreuer_2 != null && isset($user_uids[$projectstudy->betreuer_2->username])) {
            $personData = [
                'personUid' => $user_uids[$projectstudy->betreuer_2->username],
                'finalThesisPersonTypeKey' => $finalThesisPerson_betreuer,
                'finalThesisUid' => $thesisUID,
            ];
            try {
                tumApiQuery("co-xm-core/final-thesis/api/final-thesis-persons", 'POST', $personData);
            } catch (Exception) {
                // do nothing, just fish the other persons
                // TODO: handle this better
            }
        }

        if ($projectstudy->pruefer_1 != null && isset($user_uids[$projectstudy->pruefer_1->username])) {
            $personData = [
                'personUid' => $user_uids[$projectstudy->pruefer_1->username],
                'finalThesisPersonTypeKey' => $finalThesisPerson_pruefer,
                'finalThesisUid' => $thesisUID,
            ];
            try {
                tumApiQuery("co-xm-core/final-thesis/api/final-thesis-persons", 'POST', $personData);
            } catch (Exception) {
                // do nothing, just fish the other persons
                // TODO: handle this better
            }
        }
        if ($projectstudy->pruefer_2 != null && isset($user_uids[$projectstudy->pruefer_2->username])) {
            $personData = [
                'personUid' => $user_uids[$projectstudy->pruefer_2->username],
                'finalThesisPersonTypeKey' => $finalThesisPerson_pruefer,
                'finalThesisUid' => $thesisUID,
            ];
            try {
                tumApiQuery("co-xm-core/final-thesis/api/final-thesis-persons", 'POST', $personData);
            } catch (Exception) {
                // do nothing, just fish the other persons
                // TODO: handle this better
            }
        }
        $log = ob_get_clean();
        ob_start();
        $projectstudy->log(
            'TUMonline-transfer-automatic',
            $student,
            "Die Projektarbeit wurde automatisiert in TUMonline eingetragen. Die UID der Abschlussarbeit ist " . $thesisUID,
            "The project study was automatically entered in TUMonline. The final thesis uid is " . $thesisUID
        );
        $_SESSION['open_windows'][] = str_replace('co/', '', TUM_API_URL) . '!wbfinalthesis.wbedit?pOrgNr=' .
            $organization_data['tumonline_orgid'] . '&pPvAbsNr=' . $thesisUID;
    }
} catch (Exception $e) {
    $_SESSION['error'] = vars("ps_api_error");
    $log = ob_get_clean();
    $projectstudy->log(
        'TUMonline-transfer-automatic-error',
        null,
        "Es gab einen Fehler bei dem Transfer der Daten nach TUMonline.\n" . $log . "\n" . $e->getMessage(),
        "There was an error while transferring the project study data to TUMonline.\n" . $log . "\n" . $e->getMessage()
    );
    $error = true;
}

if (!$error) {
    $db->execute_query("UPDATE lehre__project_studies_link SET status=4 WHERE id=?", [$projectstudy->id]);
    $_SESSION['success'] = vars('ps_api_success');
}
