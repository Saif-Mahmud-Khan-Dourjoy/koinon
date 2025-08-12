<?php

use Random\RandomException;

class PraktikumController
{
    public function __construct(private readonly PraktikumModel $model, private readonly PraktikumView $view)
    {
    }

    public function getBaseUrl(): string
    {
        global $url_lang, $file_url;
        return $url_lang . $file_url;
    }

    /**
     * @throws \PHPMailer\PHPMailer\Exception
     * @throws RandomException
     */
    public function index(array $request): void
    {
        global $program, $semester, $field, $seminar_options, $status;
        if (isset($request['get']['search_student'])) {
            $this->handleSearchStudent($request);
        } elseif (isset($request['get']['new_internship'])) {
            $this->handleNewInternship($request);
        } elseif (isset($request['get']['approve_start'])) {
            $this->handleApproveStart($request, $this->getBaseUrl());
        } elseif (isset($request['get']['reject_start'])) {
            $this->handleRejectStart($request, $this->getBaseUrl());
        } elseif (isset($request['get']['complete'])) {
            $this->handleComplete($request, $this->getBaseUrl());
        } elseif (isset($request['get']['reject_complete'])) {
            $this->handleRejectCompleteRequest($request, $this->getBaseUrl());
        } elseif (isset($request['get']['del'])) {
            $this->handleDeleteRequest($request, $program, $semester, $field, $seminar_options);
        } elseif (isset($request['get']['details'])) {
            $this->handleDetailsRequest($request);
        } else {
            $this->handleMainOverview($request, $this->getBaseUrl(), $field, $status, $program);
        }
    }

    public function handleDetailsRequest(array $request): void
    {
        if (!isset($request['get']['details']) || (int)$request['get']['details'] <= 0) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->getBaseUrl());
            return;
        }

        $detailsId = (int)$request['get']['details'];

        // Fetch internship details
        $praktikum = $this->model->getInternshipById($detailsId);
        if (!$praktikum) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->getBaseUrl());
            return;
        }

        // Render internship details
        global $url_ftp;
        require_once($url_ftp . 'templates/top.php');
        $this->view->renderDetails($praktikum, $this->getBaseUrl());
        require_once($url_ftp . 'templates/bottom.php');

    }

    public function handleDeleteRequest(array $request, array $program, array $semester, array $field, array $seminarOptions): void
    {
        if (!isset($request['get']['del']) || (int)$request['get']['del'] <= 0) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->getBaseUrl());
            return;
        }

        $internshipId = (int)$request['get']['del'];
        $praktikum = $this->model->getInternshipById($internshipId);

        if (!$praktikum) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->getBaseUrl());
            return;
        }

        if (isset($request['db']['submit'])) {
            $isDeleted = $this->model->deleteInternship($internshipId);
            if ($isDeleted) {
                $_SESSION['success'] = vars('entry_deleted');
            } else {
                $_SESSION['error'] = vars('deleted_failed');
            }
            redirect($this->getBaseUrl());
        } else {
            global $url_ftp;
            require_once($url_ftp . 'templates/top.php');
            $this->view->renderDelete($request, $praktikum, $this->getBaseUrl(), $program, $semester, $field, $seminarOptions);
            require_once($url_ftp . 'templates/bottom.php');
        }
    }

    public function handleSearchStudent(array $request): void
    {
        $matriculation = $request['post']['matrikel'] ?? '';

        $fieldValidation = function (string $value): int|string {
            if (strlen($value) !== 8) {
                return vars('error_matrikelnummer_invalid');
            }
            $studentFound = $this->model->getStudentByMatriculation($value);

            if (!$studentFound) {
                return vars('err_matrikel');
            }

            $_SESSION['student'] = $studentFound;
            return 0;
        };

        $form = $this->view->renderSearchStudent($this->getBaseUrl(), $matriculation, $fieldValidation);

        if ($form->isFilled()) {
            redirect($this->getBaseUrl() . '?new_internship&edit');
        }
    }

    /**
     * @throws \PHPMailer\PHPMailer\Exception
     */
    public function handleApproveStart(array $request, string $baseUrl): void
    {
        global $config;
        if (!isset($request['get']['approve_start']) || (int)$request['get']['approve_start'] <= 0) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->getBaseUrl());
            return;
        }

        $approveStartId = (int)$request['get']['approve_start'];
        $praktikum = $this->model->getInternshipById($approveStartId);

        if (!$praktikum) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->getBaseUrl());
            return;
        }

        if (isset($request['db']['submit'])) {
            // temporarily commented maybe need later
            /*
            if (!isset($_FILES['approve_file']) || $_FILES['approve_file']['error'] !== UPLOAD_ERR_OK) {
                $_SESSION['error'] = vars('file_required');
                unset($request['db']['submit']);
                redirect($this->getBaseUrl() . '?approve_start=' . $approveStartId);
                return;
            }

            $uploadedFilePath = $_FILES['approve_file']['tmp_name'];
            $uploadedFileName = $_FILES['approve_file']['name'];
            $fileExtension = strtolower(pathinfo((string)$uploadedFileName, PATHINFO_EXTENSION));

            if ($fileExtension !== 'pdf') {
                $_SESSION['error'] = vars('error_invalid_pdf');
                unset($request['db']['submit']);
                redirect($this->getBaseUrl() . '?approve_start=' . $approveStartId);
                return;
            }

            if ($_FILES['approve_file']['size'] > (5 * 1024 * 1024)) {
                $_SESSION['error'] = vars('error_file_too_large');
                unset($request['db']['submit']);
                redirect($this->getBaseUrl() . '?approve_start=' . $approveStartId);
                return;
            }

            $targetDir = $config['praktikum_dir'] . $approveStartId . '/';
            if (!is_dir($targetDir) && !mkdir($targetDir, 0777, true)) {
                $_SESSION['error'] = vars('directory_creation_failed');
                unset($request['db']['submit']);
                redirect($this->getBaseUrl() . '?approve_start=' . $approveStartId);
                return;
            }

            $targetFilePath = $targetDir . 'approve_file_' . time() . '.pdf';
            if (!move_uploaded_file($uploadedFilePath, $targetFilePath)) {
                $_SESSION['error'] = vars('file_upload_error');
                unset($request['db']['submit']);
                redirect($this->getBaseUrl() . '?approve_start=' . $approveStartId);
                return;
            }

            $fileStored = $this->model->storeUploadedFile($approveStartId, basename($targetFilePath));
            */

            // skipping file checks and simulating that file was stored
            $fileStored = true;

            if ($fileStored) {
                $this->model->updateInternshipStatus($approveStartId, ['status' => 2]);

                // send email after status update
                if ($praktikum['woche'] == 20) {
                    $emailContent = require __DIR__ . '/../../content/praktikum_genehmigung_d1.php';
                } elseif ($praktikum['woche'] < 20) {
                    $emailContent = require __DIR__ . '/../../content/praktikum_genehmigung_d2.php';
                } else {
                    $emailContent = 'Default email content';
                }

                $emailTitle = 'Start of your internship is possible, it was approved by TUM Student Advisory Service';
                $emailRecipient = $praktikum['tum_email'];
                //$emailCC = $praktikum['betreuer_email'];

                $mail = new MyMailer($emailContent, $emailTitle, $emailRecipient);
                //$mail->AddCC($emailCC);

                if (!$mail->sendMyMail()) {
                    $_SESSION['error'] = MyMailer::$errorqueue;
                    unset($request['db']['submit']);
                    redirect($this->getBaseUrl() . '?approve_start=' . $approveStartId);
                    return;
                }

                $_SESSION['success'] = vars('success_sendmail') . ' ' . vars('file_upload_success');
                redirect($this->getBaseUrl());
                return;
            }
        }

        $actionUrl = $this->getBaseUrl() . '?approve_start=' . $approveStartId;
        global $url_ftp, $userdata;
        require_once($url_ftp . 'templates/top.php');
        $this->view->renderApproveStart($praktikum, $actionUrl, $baseUrl);
        require_once($url_ftp . 'templates/bottom.php');
    }

    /**
     * @throws \PHPMailer\PHPMailer\Exception
     */
    public function handleRejectStart(array $request, string $baseUrl): void
    {
        if (!isset($request['get']['reject_start']) || (int)$request['get']['reject_start'] <= 0) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->getBaseUrl());
            return;
        }

        $rejectStartId = (int)$request['get']['reject_start'];

        // Fetch the internship data
        $praktikum = $this->model->getInternshipById($rejectStartId);
        if (!$praktikum) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->getBaseUrl());
            return;
        }

        if (isset($request['db']['submit'])) {
            // Fetch the internship data again in case of submission
            $praktikum = $this->model->getInternshipById($rejectStartId);
            if ($praktikum && $praktikum['status'] == 1) {
                // $msg_recipient2 = $praktikum['betreuer_email'];

                // Prepare the update query
                $this->model->updateInternshipStatus($rejectStartId, ['status' => 6]);

                // Prepare email data
                $msg = require __DIR__ . '/../../content/praktikum_reject_c.php';
                $msg_title = 'Start of your internship is not possible, it was rejected by TUM Student Advisory Service';
                $msg_recipient = $praktikum['tum_email'];

                // Send email
                $mail = new MyMailer($msg, $msg_title, $msg_recipient);
                //$mail->AddCC($msg_recipient2);

                if (!$mail->sendMyMail()) {
                    $_SESSION['error'] = MyMailer::$errorqueue;
                    unset($request['post']['apply']);
                } else {
                    $_SESSION['success'] = vars('success_sendmail');
                }

                $_SESSION['success'] .= vars('success_editedinternship');
            } else {
                $_SESSION['error'] = vars('not_found');
            }
            redirect($this->getBaseUrl());
            return;
        }

        // Render the reject start confirmation form
        $actionUrl = $this->getBaseUrl() . '?reject_start=' . $rejectStartId;
        global $url_ftp;
        require_once($url_ftp . 'templates/top.php');
        $this->view->renderRejectStart($actionUrl, $baseUrl, $praktikum);
        require_once($url_ftp . 'templates/bottom.php');

    }

    /**
     * @throws \PHPMailer\PHPMailer\Exception
     */
    public function handleComplete(array $request, string $baseUrl): void
    {
        global $config;
        if (!isset($request['get']['complete']) || (int)$request['get']['complete'] <= 0) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->getBaseUrl());
            return;
        }

        $completeId = (int)$request['get']['complete'];
        $praktikum = $this->model->getInternshipById($completeId);
        if (!$praktikum) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->getBaseUrl());
            return;
        }

        if (isset($request['db']['submit'])) {

            if ($praktikum['status'] != 4) {
                $_SESSION['error'] = vars('not_found');
                redirect($this->getBaseUrl());
                return;
            }

            // temporarily commented
            /*
            if (!isset($_FILES['certificate_file']) || $_FILES['certificate_file']['error'] !== UPLOAD_ERR_OK) {
                $_SESSION['error'] = vars('file_required');
                unset($request['db']['submit']);
                redirect($this->getBaseUrl() . '?complete=' . $completeId);
                return;
            }

            $uploadedFilePath = $_FILES['certificate_file']['tmp_name'];
            $uploadedFileName = $_FILES['certificate_file']['name'];
            $fileExtension = strtolower(pathinfo((string)$uploadedFileName, PATHINFO_EXTENSION));

            if ($fileExtension !== 'pdf') {
                $_SESSION['error'] = vars('error_invalid_pdf');
                unset($request['db']['submit']);
                redirect($this->getBaseUrl() . '?complete=' . $completeId);
                return;
            }

            if ($_FILES['certificate_file']['size'] > (5 * 1024 * 1024)) {
                $_SESSION['error'] = vars('error_file_too_large');
                unset($request['db']['submit']);
                redirect($this->getBaseUrl() . '?complete=' . $completeId);
                return;
            }

            $targetDir = $config['praktikum_dir'] . $completeId . '/';
            if (!is_dir($targetDir) && !mkdir($targetDir, 0777, true)) {
                $_SESSION['error'] = vars('directory_creation_failed');
                unset($request['db']['submit']);
                redirect($this->getBaseUrl() . '?complete=' . $completeId);
                return;
            }

            $targetFilePath = $targetDir . 'certificate_file_' . time() . '.pdf';
            if (!move_uploaded_file($uploadedFilePath, $targetFilePath)) {
                $_SESSION['error'] = vars('file_upload_error');
                unset($request['db']['submit']);
                redirect($this->getBaseUrl() . '?complete=' . $completeId);
                return;
            }

            $fileStored = $this->model->storeCompletedFile($completeId, basename($targetFilePath));
            */

            // skiping file upload
            $fileStored = true;

            if ($fileStored) {
                $this->model->updateInternshipStatus($completeId, ['status' => 5]);

                //$msg_recipient2 = $praktikum['betreuer_email'];
                if ($praktikum['woche'] < 20) {
                    $msg = require __DIR__ . '/../../content/praktikum_teilnachweis_e1.php';
                } elseif ($praktikum['woche'] == 20) {
                    $msg = require __DIR__ . '/../../content/praktikum_nachweis_komplett_ein_nachweis.php';
                }
                /*else {
                    $msg = require __DIR__ . '/../../content/praktikum_nachweis_komplett_mehrere_nachweise.php';
                }*/

                $msg_title = 'Completion of your internship was confirmed by TUM Student Advisory Service';
                $msg_recipient = $praktikum['tum_email'];

                $mail = new MyMailer($msg, $msg_title, $msg_recipient);
                //$mail->AddCC($msg_recipient2);

                if (!$mail->sendMyMail()) {
                    $_SESSION['error'] = MyMailer::$errorqueue;
                    unset($request['db']['submit']);
                    redirect($this->getBaseUrl() . '?complete=' . $completeId);
                    return;
                }

                $_SESSION['success'] = vars('success_sendmail') . ' ' . vars('file_upload_success');
                redirect($this->getBaseUrl());
                return;
            }
        }

        $actionUrl = $this->getBaseUrl() . '?complete=' . $completeId;
        global $url_ftp;
        require_once($url_ftp . 'templates/top.php');
        $this->view->renderComplete($actionUrl, $baseUrl, $praktikum);
        require_once($url_ftp . 'templates/bottom.php');
    }

    /**
     * @throws \PHPMailer\PHPMailer\Exception
     */
    public function handleRejectCompleteRequest(array $request, string $baseUrl): void
    {
        if (!isset($request['get']['reject_complete']) || (int)$request['get']['reject_complete'] <= 0) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->getBaseUrl());
            return;
        }

        $rejectCompleteId = (int)$request['get']['reject_complete'];

        // Fetch internship data
        $praktikum = $this->model->getInternshipById($rejectCompleteId);
        if (!$praktikum) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->getBaseUrl());
            return;
        }

        if (isset($request['db']['submit'])) {
            // Re-fetch internship data for validation
            $praktikum = $this->model->getInternshipById($rejectCompleteId);
            if ($praktikum && $praktikum['status'] == 4) {
                //$msg_recipient2 = $praktikum['betreuer_email'];

                // Update internship status to rejected
                $this->model->updateInternshipStatus($rejectCompleteId, ['status' => 6]);

                // Prepare rejection email content
                $msg = require __DIR__ . '/../../content/praktikum_rejection.php';
                $msg_title = 'Completion of your internship is not possible, it was rejected by TUM Student Advisory Service';
                $msg_recipient = $praktikum['tum_email'];

                // Send rejection email
                $mail = new MyMailer($msg, $msg_title, $msg_recipient);
                //$mail->AddCC($msg_recipient2);

                if (!$mail->sendMyMail()) {
                    $_SESSION['error'] = MyMailer::$errorqueue;
                    unset($request['post']['apply']);
                } else {
                    $_SESSION['success'] = vars('success_sendmail');
                }

                $_SESSION['success'] .= vars('success_editedinternship');
            } else {
                $_SESSION['error'] = vars('not_found');
            }

            redirect($this->getBaseUrl());
            return;
        }

        // Render rejection confirmation form
        $actionUrl = $this->getBaseUrl() . '?reject_complete=' . $rejectCompleteId;
        global $url_ftp;
        require_once($url_ftp . 'templates/top.php');
        $this->view->renderRejectComplete($actionUrl, $baseUrl, $praktikum);
        require_once($url_ftp . 'templates/bottom.php');

    }

    /**
     * @throws RandomException
     */
    public function handleNewInternship(array $request): void
    {
        global $request;
        $edit_id = isset($request['db']['edit']) ? (int)$request['db']['edit'] : 0;
        $student_found = [];

        if ($edit_id > 0) {
            $praktikum = $this->model->getInternshipById($edit_id);
            if (!$praktikum) {
                $_SESSION['error'] = vars('not_found');
                redirect($this->getBaseUrl());
            }

            // selected studiengang and bereich
            $_SESSION['original_studiengang'] = $praktikum['studiengang'];
            $_SESSION['original_bereich'] = $praktikum['bereich'];

            // fetching studiengang short value for the selected program
            $studiengangData = $this->model->getStudiengangById($praktikum['studiengang']);
            if ($studiengangData) {
                $request['db']['studiengang'] = $studiengangData['short'];
                // pre-fetching the fields for this studiengang
                $_SESSION['filtered_fields'] = $this->model->getInternshipFieldsByShort($studiengangData['short']);
            }

            foreach ($praktikum as $key => $value) {
                $request['db'][$key] ??= $value;
            }

            $student_found = get_data_by_matriculation_with_study_check($praktikum['matrikelnummer']);
            if (!$student_found) {
                $_SESSION['error'] = vars('no_student_found');
                redirect($this->getBaseUrl());
            }
        } elseif (isset($_SESSION['student'])) {
            $student_found = $_SESSION['student'];
        } else {
            $_SESSION['error'] = vars('no_student_found');
            redirect($this->getBaseUrl());
        }

        $current_studies = $this->generateCurrentStudiesString($student_found);
        if (!$current_studies) {
            $_SESSION['error'] = vars('student_found_no_ab');
            redirect($this->getBaseUrl());
        }

        $student_study = $this->model->fetchStudiesByKennzahl($current_studies);
        $semesterOptions = $this->model->getSemesters();
        $fieldOptions = $_SESSION['filtered_fields'] ?? $this->model->getInternshipFields();
        $seminarOptions = $this->model->getSeminarOptions();
        $otherFieldId = $this->model->getOtherFieldId();
        $certificate = [0 => vars('no'), 1 => vars('yes')];


        foreach ([
                     'studiengang', 'semester', 'bereich', 'other_bereich',
                     'praktikumseminar', 'begruendung', 'startdatum', 'enddatum',
                     'woche', 'arbeitszeit', 'name_stelle', 'anschrift',
                     'website', 'betreuername', 'betreuer_email', 'taetigkeiten', 'certificate_comp'
                 ] as $key) {
            $request['db'][$key] ??= '';
        }
        // restore form data if available (after failed submission)
        if (isset($_SESSION['form_data'])) {
            foreach ($_SESSION['form_data'] as $key => $value) {
                $request['db'][$key] = $value;
            }
            unset($_SESSION['form_data']);
        }


        $form = $this->view->renderNewInternship(
            $request,
            $this->getBaseUrl(),
            $student_found,
            $student_study,
            $semesterOptions,
            $fieldOptions,
            $seminarOptions,
            $otherFieldId,
            $this->getDropdownJS(),
            $certificate
        );

        if ($form->isFilled()) {
            $this->handleFormSubmission($request, $student_found);
        }
    }

    private function generateCurrentStudiesString(array $student_found): string
    {
        $studies = [];

        if (!isset($student_found['studies']['count']) || $student_found['studies']['count'] <= 0) {
            return '';
        }

        foreach ($student_found['studies'] as $study) {
            $studyParts = explode('$', (string) $study);
            if (count($studyParts) < 3) {
                continue;
            }

            // Validate the second explode
            $detailParts = explode('!', $studyParts[2]);
            if (count($detailParts) < 3) {
                continue;
            }

            $studies[] = $detailParts[2];
        }

        return implode(',', $studies);
    }
    private function getDropdownJS(): string
    {
        return '
    <script>
        (function() {
            function setupDynamicDropdown(sourceSelector, targetSelector, endpoint) {
                document.addEventListener("DOMContentLoaded", function () {
                    const sourceDropdown = document.querySelector(sourceSelector);
                    const targetDropdown = document.querySelector(targetSelector);
                    let lastValidSelection = targetDropdown.value;

                    if (!sourceDropdown || !targetDropdown) {
                        console.error("Dropdown not found:", !sourceDropdown ? sourceSelector : targetSelector);
                        return;
                    }

                    // Store initial field value if editing
                    if (targetDropdown.value) {
                        lastValidSelection = targetDropdown.value;
                    }

                    sourceDropdown.addEventListener("change", function(event) {
                        const selectedValue = event.target.value;

                        if (!selectedValue) {
                            console.warn("No value selected.");
                            // Keep the last valid selection instead of resetting
                            if (lastValidSelection) {
                                targetDropdown.value = lastValidSelection;
                            } else {
                                targetDropdown.innerHTML = "<option value=\'\'> Please select </option>";
                            }
                            return;
                        }

                        fetch("/src/praktikum_admin.php?action=fetchInternshipFields", { 
                            method: "POST",
                            headers: { "Content-Type": "application/json" },
                            body: JSON.stringify({ short: selectedValue, lang: document.documentElement.lang || "de"})
                        })
                        .then(response => response.text()) 
                        .then(text => {
                            console.log("Raw Response:", text);
                            if (!text.trim()) throw new Error("Empty response from server");
                            return JSON.parse(text);
                        })
                        .then(data => {
                            console.log("Server response:", data);
                            if (data.error) {
                                console.error("Error from server:", data.error);
                                // Keep the last valid selection instead of resetting
                                if (lastValidSelection) {
                                    targetDropdown.value = lastValidSelection;
                                } else {
                                    targetDropdown.innerHTML = "<option value=\'\'> No options available </option>";
                                }
                                return;
                            }
                            
                            const currentValue = targetDropdown.value;
                            targetDropdown.innerHTML = "<option value=\'\'> Select Field </option>";
                            Object.entries(data).forEach(([id, name]) => {
                                const option = document.createElement("option");
                                option.value = id;
                                option.textContent = name;
                                targetDropdown.appendChild(option);
                            });
                            
                            // Try to restore the previous selection if it exists in new options
                            if (currentValue && targetDropdown.querySelector(`option[value="${currentValue}"]`)) {
                                targetDropdown.value = currentValue;
                                lastValidSelection = currentValue;
                            }
                        })
                        .catch(error => {
                            console.error("Error fetching data:", error);
                            // Keep the last valid selection instead of resetting
                            if (lastValidSelection) {
                                targetDropdown.value = lastValidSelection;
                            } else {
                                targetDropdown.innerHTML = "<option value=\'\'> Error loading data </option>";
                            }
                        });
                    });

                    // Trigger change event if studiengang is pre-selected (edit mode)
                    if (sourceDropdown.value) {
                        sourceDropdown.dispatchEvent(new Event("change"));
                    }
                });
            }

            setupDynamicDropdown("select[name=\'studiengang\']", "select[name=\'bereich\']", "/src/praktikum_admin.php?action=fetchInternshipFields"); 
        })();
    </script>';
    }

    public function fetchInternshipFields(): void
    {
        header('Content-Type: application/json');

        $input = json_decode(file_get_contents('php://input'), true);

        if (empty($input['short'])) {
            echo json_encode(["error" => "Invalid request, 'short' parameter missing"]);
            exit;
        }

        $short = trim((string)$input['short']);
        $_SESSION['selected_short'] = $short;

        $lang = $input['lang'] ?? 'de';
        $fields = $this->model->getInternshipFieldsByShort($short, $lang);


        if (empty($fields)) {
            echo json_encode(["error" => "No fields found for '$short'"]);
            exit;
        }

        echo json_encode($fields);
        exit;
    }

    /**
     * @throws RandomException
     */
    private function handleFormSubmission(array $request, array $student_found): void
    {
        $studiengangShort = $request['db']['studiengang'];
        $studiengangId = $this->model->getStudiengangIdByShort($studiengangShort);

        $totalWeeks = $this->model->getTotalInternshipWeeksByMatrikel($student_found['matrikel']);
        $currentRequestWeeks = (int)$request['db']['woche'];

        if (!empty($request['db']['edit'])) {
            $existingInternship = $this->model->getInternshipById((int)$request['db']['edit']);
            $totalWeeks -= (int)($existingInternship['woche'] ?? 0);
        }

        $sumAfter = $totalWeeks + $currentRequestWeeks;
        if (($sumAfter >= 15 && $sumAfter < 20) || $sumAfter > 20) {
            $_SESSION['error'] = str_replace('{used}', $totalWeeks, vars('error_weeks_limit'));
            $_SESSION['form_data'] = $request['db'];
            redirect($this->getBaseUrl() . '?new_internship&edit=' . ($request['db']['edit'] ?? ''));
        }


        if (!$studiengangId) {
            $_SESSION['error'] = "Invalid Studiengang: '$studiengangShort'";
            redirect($this->getBaseUrl());
        }

        $certificate_comp = isset($request['db']['certificate_comp']) ? (int)$request['db']['certificate_comp'] : 0;

        $fields = [
            "studiengang" => $studiengangId,
            "semester" => $request['db']['semester'],
            "bereich" => $request['db']['bereich'],
            "other_bereich" => $request['db']['other_bereich'],
            "praktikumseminar" => $request['db']['praktikumseminar'],
            "begruendung" => $request['db']['begruendung'],
            "startdatum" => date("Y-m-d", strtotime((string) $request['db']['startdatum'])),
            "enddatum" => date("Y-m-d", strtotime((string) $request['db']['enddatum'])),
            "woche" => $request['db']['woche'],
            "arbeitszeit" => $request['db']['arbeitszeit'],
            "name_stelle" => $request['db']['name_stelle'],
            "anschrift" => $request['db']['anschrift'],
            "website" => $request['db']['website'],
            "betreuername" => $request['db']['betreuername'],
            "betreuer_email" => $request['db']['betreuer_email'],
            "taetigkeiten" => $request['db']['taetigkeiten'],
            "certificate_comp" => $certificate_comp
        ];

        $lastId = null;
        if ($request['db']['edit'] > 0) {
            $this->model->insertOrUpdateInternship('UPDATE', $fields, "WHERE id='" . $request['db']['edit'] . "'");
            $lastId = $request['db']['edit'];
        } else {
            $fields += [
                "vorname" => $student_found['firstname'],
                "name" => $student_found['lastname'],
                "matrikelnummer" => $student_found['matrikel'],
                "tum_email" => $student_found['mail'],
                "status" => 0,
                "token" => bin2hex(random_bytes(32))
            ];
            $lastId = $this->model->insertOrUpdateInternship('INSERT INTO', $fields);
        }

        if (!$lastId) {
            $_SESSION['error'] = vars('error_saving_internship');
            redirect($this->getBaseUrl());
        }

        $_SESSION['success'] = vars('success_entriesupd');

        // Fetch the internship data first as we'll need it for both emails
        $praktikum = $this->model->getInternshipForEmail($lastId);
        if (!$praktikum) {
            $_SESSION['error'] = vars('email_fetch_error');
            redirect($this->getBaseUrl());
        }

        // Check if the praktikumseminar is set to '2'
        if (isset($request['post']['praktikumseminar']) && $request['post']['praktikumseminar'] == '2') {
            $begruendung = filter_input(INPUT_POST, 'begruendung', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

            // If begruendung is not empty, send an email
            if (!empty($begruendung)) {
                $msg_recipient = $this->model->fetchConfigEmail('Internship');
                if (!$msg_recipient) {
                    $_SESSION['error'] = vars('contact_mail_not_exist');
                    redirect($this->getBaseUrl());
                }

                $msg_title = "New Registration for Kompakt Seminar";
                $msg_body = require __DIR__ . '/../../content/praktikum_kompakt.php';

                $mail = new MyMailer($msg_body, $msg_title, $msg_recipient);
                if (!$mail->sendMyMail()) {
                    $_SESSION['error'] = MyMailer::$errorqueue;
                    unset($request['post']['submit']);
                } else {
                    $_SESSION['success'] = vars('mail_sent');
                }
            }
        }

        // Send confirmation email
        if (!$this->sendConfirmationEmail($praktikum, $request['db']['betreuer_email'])) {
            $_SESSION['error'] = vars('email_send_error');
        } else {
            $_SESSION['success'] .= ' ' . vars('mail_sent');
        }

        // Send additional email to the student (tum_email)
        if (!$this->sendStudentConfirmationEmail($praktikum, $praktikum['tum_email'])) {
            $_SESSION['error'] .= ' ' . vars('email_send_error_student');
        } else {
            $_SESSION['success'] .= ' ' . vars('mail_sent');
        }

        redirect($this->getBaseUrl());
    }

    private function sendConfirmationEmail(array $praktikum, string $recipientEmail): bool
    {
        // Validate the required keys in $praktikum
        $requiredKeys = ['vorname', 'name', 'startdatum', 'enddatum', 'taetigkeiten', 'token'];
        foreach ($requiredKeys as $key) {
            if (empty($praktikum[$key])) {
                $praktikum[$key] = 'N/A';
            }
        }

        $content = require __DIR__ . '/../../content/praktikum_created.php';

        $msg_title = 'Internhship Confirmation';
        $mail = new MyMailer($content, $msg_title, $recipientEmail);
        if (!$mail->sendMyMail()) {
            error_log("ERROR: Failed to send confirmation email: " . MyMailer::$errorqueue);
            return false;
        }

        return true;
    }
    private function sendStudentConfirmationEmail(array $praktikum, string $studentEmail): bool
    {
        // Load student email content
        $content = require __DIR__ . '/../../content/praktikum_after_start_and_end_confirm_inst_student.php';

        $msg_title = 'Internship Details Confirmation';

        $mail = new MyMailer($content, $msg_title, $studentEmail);
        if (!$mail->sendMyMail()) {
            error_log("ERROR: Failed to send confirmation email to student: " . MyMailer::$errorqueue);
            return false;
        }

        return true;
    }

    public function handleMainOverview($request, $field, $status, $program, $semester): void
    {
        global $db;
        if (
            !isset($request['get']['edit']) && !isset($request['get']['del']) &&
            !isset($request['get']['search_student']) && !isset($request['get']['form']) &&
            !isset($request['get']['details']) && !isset($request['get']['approve']) &&
            !isset($request['get']['complete']) && !isset($request['get']['reject_complete']) &&
            !isset($request['get']['approve_start']) && !isset($request['get']['reject_start']) &&
            !isset($request['get']['new_internship']) && !isset($request['get']['fetchInternshipFields'])
        ) {
            $viewSessArray = ["view_f", "view_st", "view_pro", "view_sem"];
            foreach ($viewSessArray as $item) {
                $request['sess'][$item] ??= 0;
            }

            $filterColArray = ["f" => $field, "st" => $status, "pro" => $program, "sem" => $semester];
            foreach ($filterColArray as $filterKey => $filterVal) {
                if (is_array($filterVal) && isset($request['get'][$filterKey]) && array_key_exists($request['get'][$filterKey], $filterVal)) {
                    $_SESSION['view_' . $filterKey] = $request['sess']['view_' . $filterKey] = $request['db'][$filterKey];
                }
            }

            $matrikel = isset($request['get']['matrikel']) ? $db->real_escape_string($request['get']['matrikel']) : '';

            $filters = [
                'type' => (isset($request['sess']['view_f']) && $request['sess']['view_f'] != 0) ? ' AND bereich=' . $request['sess']['view_f'] : '',
                'status' => (isset($request['sess']['view_st']) && $request['sess']['view_st'] != -1) ? ' AND status=' . $request['sess']['view_st'] : '',
                'program' => (isset($request['sess']['view_pro']) && $request['sess']['view_pro'] != 0) ? ' AND studiengang=' . $request['sess']['view_pro'] : '',
                'semester' => (isset($request['sess']['view_sem']) && $request['sess']['view_sem'] != 0) ? ' AND semester=' . $request['sess']['view_sem'] : '',
            ];

            $showOptions = ["ongoing", "finished"];
            $show = (isset($request['sess']['show']) && in_array($request['sess']['show'], $showOptions)) ? $request['sess']['show'] : 'ongoing';
            if (isset($request['get']['show']) && in_array($request['get']['show'], $showOptions)) {
                $show = $request['get']['show'];
                $_SESSION['show'] = $db->real_escape_string($request['get']['show']);
            }

            $semester = $this->model->getSemesters();
            $program = $this->model->getPrograms();
            $field = $this->model->getInternshipFields();
            $status = [-1 => vars('all_states'), 0 => vars('submitted'), 1 => vars('confirmed_ii'), 2 => vars('approved_fsb'), 3 => vars('wait_conf'), 4 => vars('wait_recog'), 5 => vars('completed_fsb'), 6 => vars('rejected_r')];


            $data = $this->model->getInternships($filters, $show, $matrikel);
            $this->view->renderMainOverview($data, $this->getBaseUrl(), $show, $field, $status, $program, $semester);
        }
    }

}
