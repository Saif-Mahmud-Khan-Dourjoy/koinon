<?php


global $userdata, $db, $time, $request, $config, $url_lang, $file_url;

$access	= 2;
$rights = 0;
require_once('includes/global.php');

$tumapi_token_url = TUM_API_URL;
$TUMAPI_CLIENT_ID = TUM_API_CLIENT_ID;
$TUMAPI_CLIENT_SECRET = TUM_API_CLIENT_SECRET;
$orgID_MGT = $request['post']['org_tumonline'];
$ab_lang = [0 => vars('preselect_option'), 1 => 'Deutsch', 2 => 'Englisch'];
$ab_type = [0 => vars('preselect_option'), 1 => "Bachelor's Thesis", 2 => "Master's Thesis", 3 => "Studienarbeit"];
if (!isset($_ENV['DOCKER'])) {
    $userAPI = $userdata['username'];
} else {
    $userAPI = 'go34peb'; #in DOCKER push data in the review system with random prufer credentials from razas department
}

$_SESSION['open_windows'] = [];

$grade_tumonline = [];
$reqGrades = $db->execute_query("SELECT `id`, `key`, `grade_comment_key`, `grade_id` FROM grading_sys");
function addError($message)
{
    $_SESSION['api_error_message'] = $message;
    $_SESSION['api_error']++;
}
function checkError()
{
    if (isset($_SESSION['api_error'])) {
        if ($_SESSION['api_error'] > 0) {
            return true;
        }
    }
    return false;
}
if ($reqGrades) {
    while ($grade = $reqGrades->fetch_assoc()) {
        $grade_tumonline[$grade['id']]['key'] = $grade['key'];
        $grade_tumonline[$grade['id']]['grade_comment_key'] = $grade['grade_comment_key'] ?? '';

    }
} else {
    $error = "Error: " . $db->error;
    addError($error);
}


// Functions to handle cURL request and response
function makeCurlRequest($url, $method, $headers = [], $data = null, $curl_spot = null)
{
    global $request, $db;
    $startTime = microtime(true);

    $curl = curl_init() or die('Curl init failed');

    $options = [
        CURLOPT_URL => $url,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_VERBOSE => true,  // Enable verbose mode for debugging
    ];

    if ($data !== null) {
        if ($method === 'POST' || $method === 'PUT') {
            $options[CURLOPT_POSTFIELDS] = json_encode($data);
            $options[CURLOPT_HTTPHEADER][] = 'Content-Type: application/json';
        } else {
            $options[CURLOPT_POSTFIELDS] = http_build_query($data);
        }
    }

    curl_setopt_array($curl, $options);
    $response = curl_exec($curl);

    // time after the response
    $endTime = microtime(true);

    $responseTime = $endTime - $startTime;
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $date = date('Y-m-d H:i:s');
    $thesis_id = $request['db']['finished'];
    $study_program = $request['db']['abschlussid'] == '17' ? 'Bachelor' : 'Master';
    $error_message_user = '';
    try {
        if ($response === false) {
            $error = curl_error($curl);
            $error_message_user = "cURL Error: $error";
            throw new Exception("cURL Error: $error");
        }

        // Try to decode the response as JSON
        $decodedResponse = json_decode($response, true);
        if ($decodedResponse === null && json_last_error() !== JSON_ERROR_NONE) {
            // If JSON decoding fails, consider it as plain text response
            $decodedResponse = $response;
        }

        if ($httpCode !== 200) {
            // Construct detailed error message for internal logging
            $error_message = "Request failed with HTTP code: $httpCode\nResponse:" . $response;

            // Construct user-friendly error message
            $error_message_user = isset($decodedResponse['detail']) ? "Request failed with HTTP code: $httpCode\nDetail: " .$decodedResponse['detail'] : "Request failed with HTTP code:" . $httpCode;

            // Add additional context for user message if necessary
            if ($curl_spot != null) {
                $error_message .= ' at ' . $curl_spot;
            }

            throw new Exception($error_message);
        }

        // Log success
        $module = 'thesis';
        $is_error = 0;
        $error_message = '';
        $stmt = $db->prepare("INSERT INTO api__logs (date_time, module, study_program, is_error, error_message, response_time, http_code, thesis_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssisdsi", $date, $module, $study_program, $is_error, $error_message, $responseTime, $httpCode, $thesis_id);
        $stmt->execute();
        $stmt->close();
        return $decodedResponse;

    } catch (Exception $e) {
        // Catch the detailed error message
        $error_message = $e->getMessage();

        addError($error_message_user);

        // Log the detailed error message
        $module = 'thesis';
        $is_error = 1;
        $stmt = $db->prepare("INSERT INTO api__logs (date_time, module, study_program, is_error, error_message, response_time, http_code, thesis_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssisdsi", $date, $module, $study_program, $is_error, $error_message, $responseTime, $httpCode, $thesis_id);
        $stmt->execute();
        $stmt->close();
    }
}

function makeCurlRequestAccess($url, $method, $headers = [], $data = null, $curl_spot = null)
{
    global $request, $db;
    $curl = curl_init() or die('Curl init failed');

    $options = [
        CURLOPT_URL => $url,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
    ];

    if ($data !== null) {
        $options[CURLOPT_POSTFIELDS] = http_build_query($data);
    }
    try {
        $startTime = microtime(true);
        curl_setopt_array($curl, $options);
        $response = curl_exec($curl);
        // time after the response
        $endTime = microtime(true);

        $responseTime = $endTime - $startTime;
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $date = date('Y-m-d H:i:s');
        $thesis_id = $request['db']['finished'];
        $study_program = $request['db']['abschlussid'] == '17' ? 'Bachelor' : 'Master';
        if ($response === false) {
            $errorr = curl_error($curl);
            throw new Exception("cURL Error: $errorr");
        } elseif ($httpCode !== 200) {
            //        echo "Request failed with HTTP status code: $httpCode";
            throw new Exception("Request failed with HTTP status code: $httpCode");
        } else {
            $module = 'thesis';
            $is_error = 0;
            $error_message = '';
            $stmt = $db->prepare("INSERT INTO api__logs (date_time, module, study_program, is_error, error_message, response_time, http_code, thesis_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssisdsi", $date, $module, $study_program, $is_error, $error_message, $responseTime, $httpCode, $thesis_id);

            $stmt->execute();
            $stmt->close();
            return $response;
        }
    } catch (Exception $e) {
        if ($curl_spot != null) {
            $error_message = $e->getMessage() . $curl_spot;
        } else {
            $error_message = $e->getMessage();
        }
        addError($error_message);

        $module = 'thesis';
        $is_error = 1;
        $stmt = $db->prepare("INSERT INTO api__logs (date_time, module, study_program, is_error, error_message, response_time, http_code, thesis_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssisdsi", $date, $module, $study_program, $is_error, $error_message, $responseTime, $httpCode, $thesis_id);

        $stmt->execute();
        $stmt->close();
    }
}

if (!checkError()) {
    // Request access token
    $tokenUrl = TUM_API_TOKEN_URL;
    $tokenHeaders = [
        'Content-Type: application/x-www-form-urlencoded',
        'Authorization: Basic ' . base64_encode("$TUMAPI_CLIENT_ID:$TUMAPI_CLIENT_SECRET"),
    ];
    $tokenData = ['grant_type' => 'client_credentials'];

    $decodedResponse = makeCurlRequestAccess($tokenUrl, 'POST', $tokenHeaders, $tokenData, 'Access Token');
    if (!checkError()) {
        $data = json_decode((string) $decodedResponse, true);
        $access_token = $data['access_token'];

        //Get user's UID
        $mappingUrl = $tumapi_token_url . 'co-brm-core/org/api/person-identifiers/mappings/CO.USERNAME/CO.PERSON_UID?uid='.$userAPI;
        $mappingHeaders = [
            'accept: application/json',
            'Authorization: Bearer ' . $access_token,
        ];
        $decodedResponse = makeCurlRequest($mappingUrl, 'GET', $mappingHeaders, null, 'Input User Mapping');
        if (!checkError()) {
            $value_id = array_values($decodedResponse['mappings']);
            $personUID = $value_id[0];

            //Get Students UID via matriculation
            $matriculation = sprintf("%08d", intval($request['post']['matrikel']));
            $studentURL = $tumapi_token_url . 'co-sm-core/study/api/student-persons?matriculation_number_starts_with=' . $matriculation;

            $mappingHeaders = [
                'accept: application/json',
                'Authorization: Bearer ' . $access_token,
            ];
            $decodedResponse = makeCurlRequest($studentURL, 'GET', $mappingHeaders, null, 'Student Matrikel Search');

            if (!checkError()) {
                $studentUID = $decodedResponse['items'][0]['uid'];

                // Get Study details of the student. With this we can find the currently enrolled studies. Student can be enrolled in two studies at once so we need to check for which we grade the Thesis.
                $studyURL = $tumapi_token_url . 'co-sm-core/study/api/study-details?person_uid=' . $studentUID;
                $mappingHeaders = [
                    'accept: application/json',
                    'Authorization: Bearer ' . $access_token,
                ];
                $decodedResponseStudent = makeCurlRequest($studyURL, 'GET', $mappingHeaders, null, 'Student UID');
                if (!checkError()) {

                    $filteredItems = [];
                    $value_id = [];
                    $kennzahl_req = [];
                    $abschlussid_req = [];
                    $notImmatrikulated = 0;

                    foreach ($decodedResponseStudent['items'] as $item) {
                        if ($item['registrationStatusType'] === 'I') {
                            $notImmatrikulated++;
                            $degreeProgrammeUid = $item['degreeProgrammeUid'];
                            echo '<pre>';
                            var_dump($item['uid']);
                            echo '</pre>';
                            $degreeURL = $tumapi_token_url . 'co-sm-core/study/api/degree-programmes/' . $degreeProgrammeUid;
                            $mappingHeaders = [
                                'accept: application/json',
                                'Authorization: Bearer ' . $access_token,
                            ];
                            $decodedResponse = makeCurlRequest($degreeURL, 'GET', $mappingHeaders, null, 'Degree Search');

                            $entry = ['uid' => $item['uid']];
                            $entry['degreeProgrammeUid'] = $degreeProgrammeUid;

                            if (isset($decodedResponse['subject']['code'])) {
                                $entry['kennzahl'] = $decodedResponse['subject']['code'];
                            }

                            if (isset($decodedResponse['intendedDegree']['key'])) {
                                $entry['abschlussid'] = $decodedResponse['intendedDegree']['key'];
                            }

                            $matching_req[] = $entry;
                        }
                    }

                    // below error check is for the last make curl request in foreach loop
                    if (!checkError()) {
                        // Check if the students is not matriculated or has any matriculation issues in TUM Online.
                        if ($notImmatrikulated === 0) {
                            $_SESSION['error'] = 'Student is not currently Matriculated in any study of the School of' . $config['school'];
                            redirect($url_lang.$file_url);
                            die();
                        }

                        $inputKennzahl = $request['post']['kennzahl'];
                        $inputAbschlussid = $request['post']['abschlussid'];
                        $inputAb_type = $request['post']['stype'];
                        $language_id = (int)$request['post']['language_h'] ?? 1;
                        $language = $language_id == 1 ? "DE" : "EN";
                        $title_final = $request['post']['title_temp'];
                        if ($request['post']['language_h'] == '1') {
                            $title_final = $request['post']['title_de'];
                        } else {
                            $title_final = $request['post']['title_en'];
                        }
                        $translatedTopic = [
                            "value" => [
                                "de" => $request['post']['title_de'],
                                "en" => $request['post']['title_en']
                            ]
                        ];

                        $dateTime = new DateTime();
                        $date_vortrag = null;
                        $dateTime->setTimestamp($time);
                        $dateAPIFormat = $dateTime->format("Y-m-d\TH:i:sP");
                        $date_beginn = date("Y-m-d\TH:i:sP", strtotime((string) $request['post']['date_beginn']));
                        $date_end = date("Y-m-d\TH:i:sP", strtotime((string) $request['post']['date_end']));
                        $date_abgabe = date("Y-m-d\TH:i:sP", strtotime((string) $request['post']['date_abgabe']));
                        $date_beurteilung = date("Y-m-d\TH:i:sP", strtotime((string) $request['post']['date_beurteilung']));
                        if (isset($request['post']['date_vortrag'])) {
                            $date_vortrag = date("Y-m-d\TH:i:sP", strtotime((string) $request['post']['date_vortrag']));
                        }

                        //Get UID of the Betreuer.
                        $mappingUrl = $tumapi_token_url . 'co-brm-core/org/api/person-identifiers/mappings/CO.USERNAME/CO.PERSON_UID?uid=' . $request['post']['betreuer'];
                        $mappingHeaders = [
                            'accept: application/json',
                            'Authorization: Bearer ' . $access_token,
                        ];
                        $decodedResponse = makeCurlRequest($mappingUrl, 'GET', $mappingHeaders, null, 'Betreuer Mapping');
                        if (!checkError()) {
                            $value_betreuerID = array_values($decodedResponse['mappings']);
                            $betreuerUID = $value_betreuerID[0];

                            $betreuerUrl = $tumapi_token_url . 'co-brm-core/org/api/employee-persons/' . $betreuerUID;
                            $mappingHeaders = [
                                'accept: application/json',
                                'Authorization: Bearer ' . $access_token,
                            ];
                            $decodedResponse = makeCurlRequest($betreuerUrl, 'GET', $mappingHeaders, null, 'Betreuer Details Search');
                            if (!checkError()) {

                                $title_suffixBetreuer = $decodedResponse['titleSuffix'] ?? '';
                                $title_prefixBetreuer = $decodedResponse['titlePrefix'] ?? '';
                                $betreuerTitle = $title_prefixBetreuer . $title_suffixBetreuer;
                                $betreuer_firstname = $decodedResponse['givenName'];
                                $betreuer_lastname = $decodedResponse['surname'];


                                //Get UID of the Pruefer 1.
                                $mappingUrl = $tumapi_token_url . 'co-brm-core/org/api/person-identifiers/mappings/CO.USERNAME/CO.PERSON_UID?uid=' . $request['post']['pruefer_1'];
                                $mappingHeaders = [
                                    'accept: application/json',
                                    'Authorization: Bearer ' . $access_token,
                                ];
                                $decodedResponse = makeCurlRequest($mappingUrl, 'GET', $mappingHeaders, null, 'Pruefer_1 Mapping');
                                if (!checkError()) {
                                    $value_pruefer_1ID = array_values($decodedResponse['mappings']);
                                    var_dump($value_pruefer_1ID);
                                    $pruefer_1UID = $value_pruefer_1ID[0];

                                    $pruefer_1Url = $tumapi_token_url . 'co-brm-core/org/api/employee-persons/' . $pruefer_1UID;
                                    $mappingHeaders = [
                                        'accept: application/json',
                                        'Authorization: Bearer ' . $access_token,
                                    ];
                                    $decodedResponse = makeCurlRequest($pruefer_1Url, 'GET', $mappingHeaders, null, 'Pruefer_1 Details Search');
                                    if (!checkError()) {
                                        $title_suffixPruefer_1 = $decodedResponse['titleSuffix'] ?? '';
                                        $title_prefixPruefer_1 = $decodedResponse['titlePrefix'] ?? '';
                                        $pruefer_1Title = $title_prefixPruefer_1 . $title_suffixPruefer_1;
                                        $pruefer_1_firstname = $decodedResponse['givenName'];
                                        $pruefer_1_lastname = $decodedResponse['surname'];

                                        //Get UID of the Pruefer 2.
                                        if (isset($request['post']['pruefer_2'])) {
                                            $mappingUrl = $tumapi_token_url . 'co-brm-core/org/api/person-identifiers/mappings/CO.USERNAME/CO.PERSON_UID?uid=' . $request['post']['pruefer_2'];
                                            $mappingHeaders = [
                                                'accept: application/json',
                                                'Authorization: Bearer ' . $access_token,
                                            ];
                                            $decodedResponse = makeCurlRequest($mappingUrl, 'GET', $mappingHeaders, null, 'Pruefer_2 Mapping');
                                            // this check for above api call if it has problem it will skip the process
                                            if (!checkError()) {
                                                $value_pruefer_2ID = array_values($decodedResponse['mappings']);
                                                $pruefer_2UID = $value_pruefer_2ID[0];

                                                $pruefer_2Url = $tumapi_token_url . 'co-brm-core/org/api/employee-persons/' . $pruefer_2UID;
                                                $mappingHeaders = [
                                                    'accept: application/json',
                                                    'Authorization: Bearer ' . $access_token,
                                                ];
                                                $decodedResponse = makeCurlRequest($pruefer_2Url, 'GET', $mappingHeaders, null, 'Pruefer_2 Details Search');
                                                // this check for above api call if it has problem it will skip the process
                                                if (!checkError()) {
                                                    $title_suffixPruefer_2 = $decodedResponse['titleSuffix'] ?? '';
                                                    $title_prefixPruefer_2 = $decodedResponse['titlePrefix'] ?? '';
                                                    $pruefer_2Title = $title_prefixPruefer_2 . $title_suffixPruefer_2;
                                                    $pruefer_2_firstname = $decodedResponse['givenName'];
                                                    $pruefer_2_lastname = $decodedResponse['surname'];
                                                }
                                            }
                                        }
                                        // this error check is for pruefer 2 if they have any error it will stop the process
                                        if (!checkError()) {
                                            $thesisUID = null;
                                            foreach ($matching_req as $matching_req_key => $entry) {


                                                // Compare with the input data to get the correct student enrollment
                                                if ($entry['kennzahl'] == $inputKennzahl && $entry['abschlussid'] == $inputAbschlussid) {
                                                    $matchingStudyUID = $entry['uid'];
                                                    $matchingDegreeProgramUid = $entry['degreeProgrammeUid'];
                                                    $lehrstuhl1 = (int)$request['post']['lehrstuhl'];
                                                    $finalThesisTypeKey = "BAKARBN";

                                                    if ($inputAb_type == '2') {
                                                        if (isset($request['post']['ungraded_presentation'])) {
                                                            $finalThesisType = 22;
                                                            $finalThesisPerson_betreuer = "MITWIRKMAZ";
                                                            $finalThesisPerson_pruefer_1 = "BEURMAZ01";
                                                            $finalThesisPerson_pruefer_2 = "BEURMAZ02";
                                                            $finalThesisTypeKey = "MAGARBZ";
                                                        } else {
                                                            $finalThesisType = 12;
                                                            $finalThesisPerson_betreuer = "MITWIRKMAN";
                                                            $finalThesisPerson_pruefer_1 = "BEURMAN01";
                                                            $finalThesisPerson_pruefer_2 = "BEURMAN02";
                                                            $finalThesisTypeKey = "MAGARBN";
                                                        }
                                                    } elseif ($inputAb_type == '1') {
                                                        if (isset($request['post']['ungraded_presentation'])) {
                                                            $finalThesisType = 21;
                                                            $finalThesisPerson_betreuer = "MITWBAKZ";
                                                            $finalThesisPerson_pruefer_1 = "BEURBAKZ01";
                                                            $finalThesisPerson_pruefer_2 = "BEURBAKZ02";
                                                            $finalThesisTypeKey = "BAKARBZ";
                                                        } else {
                                                            $finalThesisType = 13;
                                                            $finalThesisPerson_betreuer = "MITWBAKN";
                                                            $finalThesisPerson_pruefer_1 = "BEURBAKN01";
                                                            $finalThesisPerson_pruefer_2 = "BEURBAKN02";
                                                        }
                                                    } else {
                                                        $finalThesisType = 9;
                                                        $finalThesisPerson_betreuer = "MITWPRUE";
                                                        $finalThesisPerson_pruefer_1 = "BEURPRUE";
                                                    }



                                                    $finalThesisURL = $tumapi_token_url . 'co-xm-core/final-thesis/api/final-theses';
                                                    $mappingHeaders = [
                                                        'accept: application/json',
                                                        'Authorization: Bearer ' . $access_token,
                                                    ];


                                                    $title = ($language == 'DE') ? $request['post']['title_de'] : $request['post']['title_en'];
                                                    $thesisFinalData = [
                                                        "organisationUid" => (string)$orgID_MGT,
                                                        "studyUid" => (string)$matchingStudyUID,
                                                        "topic" => $title ?? $request['post']['title_temp'],
                                                        "translatedTopic" => [
                                                            "value" => [
                                                                "en" => $request['post']['title_en'] ?? $request['post']['title_temp']
                                                            ]
                                                        ],
                                                        "languageKey" => $language,
                                                        "gradeKey" => $grade_tumonline[$request['post']['grade']]['key'],
                                                        "finalThesisTypeKey" => $finalThesisTypeKey,
                                                        "modificationResource" => [
                                                            "modifiedByPersonUid" => $personUID,
                                                            "modifiedByClientId" => $TUMAPI_CLIENT_ID,
                                                            "modifiedAt" => $dateAPIFormat,
                                                            "type" => "CREATE"
                                                        ],


                                                    ];
                                                    if ($grade_tumonline[$request['post']['grade']]['grade_comment_key'] != '') {
                                                        $thesisFinalData['gradeCommentKey'] = $grade_tumonline[$request['post']['grade']]['grade_comment_key'];
                                                    }
                                                    if ($date_beurteilung != null) {
                                                        $thesisFinalData['assessmentDateAt'] = $date_beurteilung;
                                                    }
                                                    if ($date_beginn) {
                                                        $thesisFinalData['startDateAt'] = $date_beginn;
                                                    }
                                                    if ($date_abgabe != null) {
                                                        $thesisFinalData['submissionDateAt'] = $date_abgabe;
                                                    }
                                                    if ($date_end != null) {
                                                        $thesisFinalData['latestSubmissionDateUntil'] = $date_end;
                                                    }
                                                    if ($date_vortrag != null) {
                                                        $thesisFinalData['additionalAchievementDateAt'] = $date_vortrag;
                                                    }

                                                    $decodedResponse = makeCurlRequest($finalThesisURL, 'POST', $mappingHeaders, $thesisFinalData, 'Thesis Data Array Push');
                                                    if (checkError()) {
                                                        break;
                                                    }
                                                    $thesisUID = $decodedResponse['uid'];
                                                    $db->query("UPDATE lehre__abschlussarbeiten SET thesisUID='". $thesisUID ."' WHERE active AND id='" . $request['db']['finished'] . "'");

                                                    // Construct the TUMOnline URL for editing the thesis
                                                    $tumonlineEditUrl = str_replace('co/', '', TUM_API_URL) . '!wbfinalthesis.wbedit?pOrgNr=' . $orgID_MGT . '&pPvAbsNr=' . $thesisUID;

                                                    // Store the URL in a session variable to pass it to the frontend
                                                    $_SESSION['open_windows'][] = $tumonlineEditUrl;

                                                    $thesisFinalPersonData = [
                                                            [
                                                                "uid" => $matchingDegreeProgramUid,
                                                                "personUid" => $betreuerUID,
                                                                "finalThesisUid" => $thesisUID,
                                                                "finalThesisPersonTypeKey" => $finalThesisPerson_betreuer,
                                                            ],
                                                            [
                                                                "uid" => $matchingDegreeProgramUid,
                                                                "personUid" => $pruefer_1UID,
                                                                "finalThesisUid" => $thesisUID,
                                                                "finalThesisPersonTypeKey" => $finalThesisPerson_pruefer_1,
                                                            ]
                                                        ];

                                                    if (isset($request['post']['pruefer_2'])) {
                                                        $thesisFinalPersonData[] = [
                                                            "uid" => $matchingDegreeProgramUid,
                                                            "personUid" => $pruefer_2UID,
                                                            "finalThesisUid" => $thesisUID,
                                                            "finalThesisPersonTypeKey" => $finalThesisPerson_pruefer_2,
                                                        ];
                                                    }
                                                    $finalThesisPersonURL =  $tumapi_token_url . "co-xm-core/final-thesis/api/final-thesis-persons";
                                                    $responses = [];
                                                    if (count($thesisFinalPersonData) > 0) {
                                                        foreach ($thesisFinalPersonData as $key => $value) {

                                                            $decodedResponse = makeCurlRequest($finalThesisPersonURL, 'POST', $mappingHeaders, $value, 'Thesis Data Array Push');
                                                            $responses[] = $decodedResponse;
                                                        }
                                                    }




                                                    return $thesisUID;
                                                } else {
                                                    if ($matching_req_key == array_key_last($matching_req)) {
                                                        addError('Not Matching Studies in TUMOnline');
                                                        break;
                                                    }

                                                }
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }
}
