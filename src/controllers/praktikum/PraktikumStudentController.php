<?php

use Random\RandomException;

class PraktikumStudentController
{
    public function __construct(private readonly PraktikumStudentModel $model, private readonly PraktikumStudentView $view)
    {
    }
    public function getBaseUrl(): string
    {
        global $url_lang, $file_url;
        return $url_lang . $file_url;
    }

    /**
     * @throws RandomException
     * @throws Exception
     */
    public function index($request): void
    {
        if (isset($request['get']['new_internship'])) {
            $this->newInternship($request);
        } elseif (isset($request['get']['confirm_internship'])) {
            $this->confirmInternship($request);
        } elseif (isset($request['get']['reminder_second'])) {
            $this->reminderSecond($request);
        } elseif (isset($request['get']['reminder'])) {
            $this->reminder($request);
        } elseif (isset($request['get']['del'])) {
            $this->delete($request);
        } elseif (isset($request['get']['details'])) {
            $this->details($request);
        } else {
            $this->mainOverview($request);
        }
    }
    public function details($request): void
    {
        global $userdata;
        if (!isset($request['get']['details']) || (int)$request['db']['details'] <= 0) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->getBaseUrl());
            return;
        }

        $praktikum = $this->model->getInternshipDetails($userdata['matrikel'], $request['db']['details']);
        if (!$praktikum) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->getBaseUrl());
            return;
        }

        $this->view->renderDetails($this->getBaseUrl(), $praktikum);
    }

    public function delete($request): void
    {
        global $userdata, $program, $semester, $field, $seminarOptions;
        if (!isset($request['get']['del']) || (int)$request['db']['del'] <= 0) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->getBaseUrl());
            return;
        }

        $praktikum = $this->model->getInternshipById((int)$request['db']['del'], (int)$userdata['matrikel']);

        if (!$praktikum) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->getBaseUrl());
            return;
        }

        if (isset($request['db']['submit'])) {
            $isDeleted = $this->model->deleteInternshipById((int)$request['db']['del']);
            if ($isDeleted) {
                $_SESSION['success'] = vars('entry_deleted');
            } else {
                $_SESSION['error'] = vars('deleted_failed');
            }
            redirect($this->getBaseUrl());
        } else {
            $this->view->renderDelete($praktikum, $this->getBaseUrl(), $request, $program, $semester, $field, $seminarOptions);
        }
    }

    /**
     * @throws \PHPMailer\PHPMailer\Exception
     */
    public function reminder(array $request): void
    {
        global $userdata;
        if (!isset($request['get']['reminder']) || (int)$request['db']['reminder'] <= 0) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->getBaseUrl());
            return;
        }

        $praktikum = $this->model->getInternshipById((int)$request['db']['reminder'], (int)$userdata['matrikel']);

        if (!$praktikum) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->getBaseUrl());
            return;
        }

        if (isset($request['db']['submit'])) {
            $msg_recipient = $praktikum['betreuer_email'];
            $msg_title = "Reminder - Internship Confirmation";
            $msg = require __DIR__. '/../../content/praktikum_absolviert.php';
            $mailSuccess = MyMailer::simpleSendMail($msg, $msg_title, $msg_recipient);

            if (!$mailSuccess) {
                $_SESSION['error'] = MyMailer::$errorqueue;
            } else {
                $_SESSION['success'] = vars('mail_sent');
            }
            redirect($this->getBaseUrl());
        } else {
            $this->view->renderReminder($praktikum, $this->getBaseUrl(), $request);
        }
    }

    /**
     * @throws \PHPMailer\PHPMailer\Exception
     */
    public function reminderSecond(array $request): void
    {
        global $userdata;
        if (!isset($request['get']['reminder_second']) || (int)$request['db']['reminder_second'] <= 0) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->getBaseUrl());
            return;
        }

        $praktikum = $this->model->getInternshipById((int)$request['db']['reminder_second'], (int)$userdata['matrikel']);

        if (!$praktikum) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->getBaseUrl());
            return;
        }

        if (isset($request['db']['submit'])) {
            $msg_recipient = $praktikum['betreuer_email'];
            $msg_title = "Reminder - Internship Confirmation";
            $msg = require __DIR__. '/../../content/praktikum_created.php';
            $mailSuccess = MyMailer::simpleSendMail($msg, $msg_title, $msg_recipient);

            if (!$mailSuccess) {
                $_SESSION['error'] = MyMailer::$errorqueue;
            } else {
                $_SESSION['success'] = vars('mail_sent');
            }
            redirect($this->getBaseUrl());
        } else {
            $this->view->renderReminderSecond($praktikum, $this->getBaseUrl(), $request);
        }
    }

    /**
     * @throws Exception
     */
    public function confirmInternship(array $request): void
    {
        global $userdata;
        if (!isset($request['get']['confirm_internship']) || (int)$request['db']['confirm_internship'] <= 0) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->getBaseUrl());
            return;
        }

        $praktikum = $this->model->getInternshipById((int)$request['db']['confirm_internship'], (int)$userdata['matrikel']);

        if (!$praktikum) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->getBaseUrl());
            return;
        }

        if (isset($request['db']['submit'])) {
            if ($praktikum['status'] != 3 && new DateTime() > new DateTime($praktikum['enddatum'])) {
                $updateStatus = $this->model->updateInternshipStatus((int)$request['db']['confirm_internship'], 3);

                if ($updateStatus) {
                    $msg_recipient = $praktikum['betreuer_email'];
                    $msg_title = "Internship Confirmation";
                    $msg = require __DIR__ . '/../../content/praktikum_absolviert.php';

                    $mailSuccess = MyMailer::simpleSendMail($msg, $msg_title, $msg_recipient);

                    if (!$mailSuccess) {
                        $_SESSION['error'] = MyMailer::$errorqueue;
                        unset($request['db']['submit']);
                    } else {
                        $_SESSION['success'] = vars('success_sendmail');
                    }

                    $_SESSION['success'] .= vars('success_editedinternship');

                    //sending additional email to the student
                    if (!empty($praktikum['tum_email'])) {
                        $studentTitle = "Internship Completed Confirmation";
                        $studentMsg = require __DIR__ . '/../../content/praktikum_after_start_and_end_confirm_inst_student.php';

                        $studentMailSuccess = MyMailer::simpleSendMail($studentMsg, $studentTitle, $praktikum['tum_email']);

                        if (!$studentMailSuccess) {
                            $_SESSION['error'] .= ' ' . vars('email_send_error_student');
                            error_log("ERROR: Failed to send confirmation email to student: " . MyMailer::$errorqueue);
                        } else {
                            $_SESSION['success'] .= ' ' . vars('mail_sent');
                        }
                    }

                } else {
                    $_SESSION['error'] = vars('update_failed');
                }
            }
            redirect($this->getBaseUrl());
        } else {
            $this->view->renderConfirmInternship($praktikum, $this->getBaseUrl(), $request);
        }

    }


    /**
     * @throws RandomException
     */
    public function newInternship($request): void
    {
        global $userdata, $praktikum;
        $edit_id = isset($request['db']['edit']) ? (int)$request['db']['edit'] : 0;
        $student_found = [];

        if ($edit_id > 0) {
            $praktikum = $this->model->getInternshipById($edit_id, (int)$userdata['matrikel']);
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
        } else {
            $student_found = get_data_by_matriculation_with_study_check($userdata['matrikel']);
        }

        if (!$student_found) {
            $_SESSION['error'] = vars('student_found_no_ab');
            redirect($this->getBaseUrl());
        }

        $kennzahlString = $this->generateCurrentStudiesString($student_found);
        if (!$kennzahlString) {
            $_SESSION['error'] = vars('student_found_no_ab');
            redirect($this->getBaseUrl());
        }
        // Get all available programs and options
        $student_study = $this->model->fetchStudiesByKennzahl($kennzahlString);
        $semesterOptions = $this->model->getSemester();
        $fieldOptions = $_SESSION['filtered_fields'] ?? $this->model->getFields();
        $seminarOptions = $this->model->getSeminarOptions();
        $certificate = [0 => vars('no'), 1 => vars('yes')];

        foreach ([
                     'studiengang', 'semester', 'bereich', 'other_bereich',
                     'praktikumseminar', 'begruendung', 'startdatum', 'enddatum',
                     'woche', 'arbeitszeit', 'name_stelle', 'anschrift',
                     'website', 'betreuername', 'betreuer_email', 'taetigkeiten','certificate_comp'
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

        $edit_conf = $this->view->renderNewInternship(
            $request,
            $this->getBaseUrl(),
            $student_study,
            $semesterOptions,
            $fieldOptions,
            $seminarOptions,
            $certificate,
            $this->getDropdownJS(),
        );

        if ($edit_conf->isFilled()) {
            $this->newInternshipSubmission($request);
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

                        fetch("/src/praktikum_student.php?action=fetchInternshipFields", { 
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

            setupDynamicDropdown("select[name=\'studiengang\']", "select[name=\'bereich\']", "/src/praktikum_student.php?action=fetchInternshipFields"); 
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

        $short = trim((string) $input['short']);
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
    public function newInternshipSubmission(array $request): void
    {
        global $db, $userdata;

        $studiengangShort = $request['db']['studiengang'];
        $studiengangId = $this->model->getStudiengangIdByShort($studiengangShort);

        //checking the total weeks on internship
        $totalWeeks = $this->model->getTotalInternshipWeeksByMatrikel($userdata['matrikel']);
        $currentRequestWeeks = (int)$request['db']['woche'];

        // If editing, subtract previous internship weeks to allow legitimate updates
        if (!empty($request['db']['edit'])) {
            $existingInternship = $this->model->getInternshipById((int)$request['db']['edit'], $userdata['matrikel']);
            $totalWeeks -= (int)($existingInternship['woche'] ?? 0);
        }

        $sumAfter = $totalWeeks + $currentRequestWeeks;
        if (($sumAfter >= 15 && $sumAfter < 20) || $sumAfter > 20) {
            $_SESSION['error'] = str_replace('{used}', $totalWeeks, vars('error_weeks_limit'));
            $_SESSION['form_data'] = $request['db']; // Save form values temporarily
            redirect($this->getBaseUrl() . '?new_internship&edit=' . ($request['db']['edit'] ?? ''));
        }

        $studiengangShort = $request['db']['studiengang'];
        $studiengangId = $this->model->getStudiengangIdByShort($studiengangShort);
        if (!$studiengangId) {
            $_SESSION['error'] = "Invalid Studiengang: '$studiengangShort'";
            redirect($this->getBaseUrl());
        }
        $certificate_comp = isset($request['db']['certificate_comp']) ? (int)$request['db']['certificate_comp'] : 0;
        $fields = [
            "vorname" => $db->real_escape_string($userdata['firstname']),
            "name" => $db->real_escape_string($userdata['lastname']),
            "studiengang" => $studiengangId,
            "matrikelnummer" => $db->real_escape_string($userdata['matrikel']),
            "semester" => $db->real_escape_string($request['db']['semester']),
            "tum_email" => $db->real_escape_string($userdata['contact_mail']),
            "bereich" => $db->real_escape_string($request['db']['bereich']),
            "other_bereich" => $db->real_escape_string($request['db']['other_bereich']),
            "praktikumseminar" => $db->real_escape_string($request['db']['praktikumseminar']),
            "begruendung" => $db->real_escape_string($request['db']['begruendung']),
            "startdatum" => date("Y-m-d", strtotime((string) $request['db']['startdatum'])),
            "enddatum" => date("Y-m-d", strtotime((string) $request['db']['enddatum'])),
            "woche" => $db->real_escape_string($request['db']['woche']),
            "arbeitszeit" => $db->real_escape_string($request['db']['arbeitszeit']),
            "name_stelle" => $db->real_escape_string($request['db']['name_stelle']),
            "anschrift" => $db->real_escape_string($request['db']['anschrift']),
            "website" => $db->real_escape_string($request['db']['website']),
            "betreuername" => $db->real_escape_string($request['db']['betreuername']),
            "betreuer_email" => $db->real_escape_string($request['db']['betreuer_email']),
            "taetigkeiten" => $db->real_escape_string($request['db']['taetigkeiten']),
            "certificate_comp" => $certificate_comp
        ];

        if ($request['db']['edit'] > 0) {
            $this->model->insertOrUpdateInternship('UPDATE', $fields, "WHERE id='" . $request['db']['edit'] . "'");
            $lastId = $request['db']['edit'];
        } else {
            $fields += [
                "status" => 0,
                "token" => bin2hex(random_bytes(32))
            ];
            $lastId = $this->model->insertOrUpdateInternship('INSERT INTO', $fields);
        }
        $_SESSION['success'] = vars('success_entriesupd');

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
        if ($lastId) {
            $praktikum = $this->model->getInternshipForEmail($lastId);

            if (!$praktikum) {
                $_SESSION['error'] = vars('email_fetch_error');
                redirect($this->getBaseUrl());
                return;
            }

            if (!$this->sendConfirmationEmail($praktikum, $request['db']['betreuer_email'])) {
                $_SESSION['error'] = vars('email_send_error');
            } else {
                $_SESSION['success'] .= ' ' . vars('mail_sent');
            }
            // Send confirmation email to student
            if (!empty($praktikum['tum_email']) && !$this->sendStudentConfirmationEmail($praktikum, $praktikum['tum_email'])) {
                $_SESSION['error'] .= ' ' . vars('email_send_error_student');
            } else {
                $_SESSION['success'] .= ' ' . vars('mail_sent');
            }
        } else {
            $_SESSION['error'] = vars('email_send_error');
        }

        redirect($this->getBaseUrl());
    }

    private function sendConfirmationEmail(array $praktikum, string $recipientEmail): bool
    {
        // validate the required keys in $praktikum
        $requiredKeys = ['vorname', 'name', 'startdatum', 'enddatum', 'taetigkeiten', 'token'];
        foreach ($requiredKeys as $key) {
            if (empty($praktikum[$key])) {
                $praktikum[$key] = 'N/A';
            }
        }

        $content = require __DIR__ . '/../../content/praktikum_created.php';

        $msg_title = 'Internship Confirmation';
        $mail = new MyMailer($content, $msg_title, $recipientEmail);
        if (!$mail->sendMyMail()) {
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


    /**
     * @throws Exception
     */
    public function mainOverview($request): void
    {
        global $db;
        if (!isset($request['get']['edit']) and !isset($request['get']['new_internship'])
            and !isset($request['get']['del']) and !isset($request['get']['details'])
            and !isset($request['get']['confirm_status']) and !isset($request['get']['confirm_internship'])
            and !isset($request['get']['confirm_complete']) and !isset($request['get']['reminder'])
            and !isset($request['get']['reminder_second'])) {

            $show_options = ["ongoing", "finished"];
            $show = (isset($request['sess']['show']) and in_array($request['sess']['show'], $show_options)) ? $request['sess']['show'] : 'ongoing';
            if (isset($request['get']['show']) and in_array($request['get']['show'], $show_options)) {
                $show = $db->real_escape_string($request['get']['show']);
                $_SESSION['show'] = $db->real_escape_string($request['get']['show']);
            }
            $praktikum = $this->model->getInternshipMain($show);
            $status = [-1 => vars('all_states'), 0 => vars('submitted'), 1 => vars('confirmed_ii'), 2 => vars('approved_fsb'), 3 => vars('wait_conf'), 4 => vars('wait_recog'), 5 => vars('completed_fsb'), 6 => vars('rejected_r')];

            $this->view->renderMainOverview($this->getBaseUrl(), $show, $praktikum, $status);
        }
    }

}
