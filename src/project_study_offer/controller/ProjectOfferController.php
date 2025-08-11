<?php

namespace koinon\project_study_offer\controller;

use koinon\project_study_offer\model\ProjectOfferModels;
use koinon\project_study_offer\view\ProjectOfferView;
use MyMailer;
use PolyForm;
use DateTime;

class ProjectOfferController
{
    protected array $yes_no = [];
    protected array $status;
    public function __construct(protected ProjectOfferModels $model, protected ProjectOfferView $view, protected string $url_lang, protected string $file_url)
    {
        $this->yes_no = [0 => vars('No'), 1 => vars('Yes')];

        $this->status = [
            0 => vars('offer_created'),
            // if created send mail to supervisor  // status 0 - offer open
            1 => vars('offer_closed'),
            // offer closed
            2 => vars('apply_stu'),
            // student applied - offer_students table
            3 => vars('confirm'),
            // if student applied send mail to chair   // confirm  - offer_students table
            4 => vars('reject'),
        ];
    }

    /**
     * @throws \PHPMailer\PHPMailer\Exception
     */
    public function handleRequest($request): void
    {
        if (isset($request['post']['search'])) {
            $this->search($request);
        } elseif (isset($request['get']['details'])) {
            $this->details($request);
        } elseif (isset($request['get']['new'])) {
            $this->create($request);
        } elseif (isset($request['get']['applications'])) {
            $this->applications($request);
        } elseif (isset($request['get']['reject_all'])) {
            $this->rejectAll($request);
        } elseif (isset($request['get']['reject'])) {
            $this->reject($request);
        } elseif (isset($request['get']['delete'])) {
            $this->delete($request);
        } elseif (isset($request['get']['contact'])) {
            $this->contact($request);
        } elseif (isset($request['get']['apply'])) {
            $this->apply($request);
        } elseif (isset($request['get']['confirm'])) {
            $this->confirm($request);
        } elseif (isset($request['get']['edit'])) {
            $this->edit($request);
        } elseif (isset($request['get']['close_offer'])) {
            $this->closeOffer($request);
        } else {
            $this->index($request);
        }
    }

    public function search($request): void
    {
        global $user_type, $arr_chair, $arr_dept, $degree_options, $userdata;
        $status = $this->status;
        $show_options = ["search", "applications", "change_log", "statistics"];
        $show = (isset($request['sess']['show']) && in_array($request['sess']['show'], $show_options)) ? $request['sess']['show'] : 'search';

        if (isset($request['get']['show']) && in_array($request['get']['show'], $show_options)) {
            $show = $request['get']['show'];
            $_SESSION['show'] = $request['get']['show'];
        }

        $arr_chair = $this->model->getChairs($userdata) ?? []; // Ensure array fallback
        $arr_dept = $this->model->getDepartments() ?? []; // Ensure array fallback
        $degree_options = $this->model->getDegreeOptions() ?? []; // Ensure array fallback

        $this->view->renderHeader();
        $this->view->renderTabs($show, $this->url_lang, $this->file_url, $user_type);
        $this->view->renderSearchForm($this->url_lang, $this->file_url, $arr_chair, $arr_dept, $degree_options, $user_type);

        $search_institute = $user_type != 2 ? $request['post']['chair'] : 0;
        $search_dept = $user_type != 2 ? $request['post']['department'] : 0;
        $search_degree = isset($request['post']['degree_type']) ? implode('', $request['post']['degree_type']) : -1;

        $search_term = $request['post']['search'] ?? '';
        $start_date = $request['post']['start_date'] ?? '';
        $end_date = $request['post']['end_date'] ?? '';

        $search_results  = $this->model->getOffers($search_term, $start_date, $end_date, $search_institute, $search_dept, $search_degree, $user_type);

        // Process the search results before passing to the View
        $processed_offers = [];
        while ($row = $search_results->fetch_assoc()) {

            if (!isset($row['id'])) {
                continue;
            }

            $processed_offers[] = [
                'id' => $row['id'],
                'title' => $row['title'],
                'degree' => $this->model->fetchDegreeNameById($row['degree_id']) ?? 'Unknown Degree',
                'applications' => $this->model->fetchApplicationCountByOffer($row['id']), // Updated function name
                'valid_until' => date("d.m.Y", strtotime((string) $row['valid_until'])),
                'status' => $row['status'],
                'chair' => $row['chair_short'],
                'department' => $row['dept_title'],
                'username' => getFullNameByUsername($row['username']),
            ];

            if ($user_type == 1) {
                $userdata['already_applied'][$row['id']] = $this->model->hasStudentApplied($userdata['matrikel'], $row['id']);
            }
        }

        $this->view->renderTable($processed_offers, $this->url_lang, $this->file_url, $user_type, $status, $userdata);
        $this->view->renderFooter();
    }

    public function details($request): void
    {
        $offerId = $request['db']['details'];
        $language = $request['db']['language'] ?? 'en';

        $offerDetails = $this->model->getOfferDetails($offerId);
        $sdgIds = explode(',', (string)$offerDetails['sdg_id']);
        $degreeIds = explode(',', (string)$offerDetails['degree_id']);
        $degreeNames = $this->model->getDegreeNames($degreeIds);
        $sdgNames = $this->model->getSdgNames($sdgIds, $language);

        $this->view->renderHeader();
        $this->view->renderDetails($offerDetails, $degreeNames, $sdgNames, $this->url_lang, $this->file_url);
        $this->view->renderFooter();
    }

    public function delete($request): void
    {
        global $userdata,$recipient,$deletedOfferTitle;

        $offerId = $request['get']['delete'] ?? null;

        if (isset($request['post']['deleted'])) {
            // Delete the offer
            if ($this->model->deleteOffer($offerId)) {
                $this->model->logDeletion($offerId, $userdata['id'], $userdata['org']);
                $deletedOfferTitle = $this->model->getOfferTitleToDelete($offerId);
                $students = $this->model->getStudentsByOfferTitle($deletedOfferTitle);

                // Notify students
                while ($student = $students->fetch_assoc()) {
                    $recipientEmail = $student['usern'] . '@mytum.de';
                    $recipient = get_tum_credentials($recipientEmail);

                    $msg = require __DIR__. '/../../content/thesis_project_offer_deleted.php';
                    $msgTitle = "Your Project offer was deleted: " . $deletedOfferTitle;
                    $mail = new MyMailer($msg, $msgTitle, $recipientEmail);

                    if (!$mail->sendMyMail()) {
                        $_SESSION['error'] = MyMailer::$errorqueue;
                    } else {
                        $_SESSION['success'] = vars('success');
                    }
                }

                $_SESSION['success'] = 'Deleted';
            } else {
                $_SESSION['error'] = vars('delete_failed');
            }

            redirect($this->url_lang . $this->file_url);
        }

        if (!isset($request['post']['deleted'])) {
            $offerDetails = $this->model->getOfferDetailsToDelete($offerId);
            $this->view->renderDeleteConfirmation($offerDetails, $offerId, $this->url_lang, $this->file_url);
        }
    }

    public function contact($request): void
    {
        $fields = ['comment', 'text'];
        $repair = [];
        foreach ($fields as $tmp_arr) {
            $request['post'][$tmp_arr] ??= '';
            $repair[$tmp_arr] = false;
        }

        if (isset($request['post']['send'])) {
            $error = 0;
            if (empty($request['post']['comment'])) {
                $error++;
                $repair['comment'] = true;
            }
            if (empty($request['post']['text'])) {
                $error++;
                $repair['text'] = true;
            }

            if ($error > 0) {
                unset($request['post']['send']);
                $_SESSION['error'] = vars('enter_valid_data');
            } else {
                $contactId = $request['db']['contact'];
                $emailData = $this->model->getContactEmail($contactId);

                if ($emailData) {
                    $msg = "Comment: " . $request['post']['comment'] . "\n";
                    $msg .= "Text: " . $request['post']['text'];
                    $msgTitle = 'Answer from Supervisor';
                    $msgRecipient = $emailData['username'] . '@mytum.de';

                    $mailSuccess = MyMailer::simpleSendMail($msg, $msgTitle, $msgRecipient);

                    if (!$mailSuccess) {
                        $_SESSION['error'] = MyMailer::$errorqueue;
                    } else {
                        $_SESSION['success'] = vars('mail_sent');
                        redirect($this->url_lang . $this->file_url);
                    }
                } else {
                    $_SESSION['error'] = vars('email_not_found');
                }
            }
        }

        if (!isset($request['post']['send'])) {
            $contactId = $request['db']['contact'];
            $emailData = $this->model->getContactEmail($contactId);

            if ($emailData) {
                $this->view->renderContactForm($emailData['username'], $request['post'], $repair, $this->url_lang, $this->file_url, $contactId);
            } else {
                $_SESSION['error'] = vars('email_not_found');
                redirect($this->url_lang . $this->file_url);
            }
        }
    }

    /**
     * @throws \PHPMailer\PHPMailer\Exception
     */
    public function confirm($request): void
    {
        global  $recipient, $theses;

        if (isset($request['db']['submit'])) {
            $thesisDetails = $this->model->getProjectDetailsForConfirmation($request['db']['confirm']);
            $theses = $this->model->getProjectDetailsForConfirmation($request['db']['confirm']);
            if ($thesisDetails) {
                if ($thesisDetails['status'] == 2) {
                    // Update status to "approved" for the selected application
                    $this->model->updateProjectStatusForConfirm($request['db']['confirm'], 3);

                    // Send confirmation email
                    $msgRecipient = $thesisDetails['username'] . '@mytum.de';
                    $recipient = get_tum_credentials($msgRecipient);
                    $msgRecipient2 = $thesisDetails['supervisor'] . '@mytum.de';

                    $msg = require __DIR__. '/../../content/thesis_project_offer_confirmed.php';
                    $msgTitle = 'Project Offer request was approved by supervisor';
                    $mail = new MyMailer($msg, $msgTitle, $msgRecipient);
                    $mail->AddCC($msgRecipient2);
                    if (!$mail->sendMyMail()) {
                        $_SESSION['error'] = MyMailer::$errorqueue;
                    } else {
                        $_SESSION['success'] = vars('success_sendmail');
                    }

                    // Reject remaining applications
                    $otherApplications = $this->model->getOtherApplications($thesisDetails['project_offer_id'], $request['db']['confirm']);
                    foreach ($otherApplications as $application) {
                        $this->model->rejectApplication($application['id']);

                        // Send rejection email
                        $msg = require __DIR__. '/../../content/thesis_project_offer_rejected.php';
                        $msgTitle = 'Project Offer request was rejected by supervisor';
                        $mail = new MyMailer($msg, $msgTitle, $application['username'] . '@mytum.de');
                        $mail->AddCC($msgRecipient2);
                        if (!$mail->sendMyMail()) {
                            $_SESSION['error'] = MyMailer::$errorqueue;
                        }
                    }

                    // Close the thesis offer
                    $this->model->closeOffer($thesisDetails['project_offer_id']);
                    $_SESSION['success'] .= ' ' . vars('success_edited');
                }
            } else {
                $_SESSION['error'] = vars('not_found');
            }
            redirect($this->url_lang . $this->file_url);
        }

        if (!isset($request['db']['submit'])) {

            $thesisDetails = $this->model->getProjectDetailsForForm($request['db']['confirm']);

            if (!$thesisDetails) {
                $_SESSION['error'] = vars('not_found');
                redirect($this->url_lang . $this->file_url);
            }

            $thesisDetails['date_created'] = date("d.m.Y", strtotime((string) $thesisDetails['date_created']));
            $thesisDetails['valid_until'] = date("d.m.Y", strtotime((string) $thesisDetails['valid_until']));

            $this->view->renderConfirmationForm($thesisDetails, $this->url_lang, $this->file_url);
        }

    }

    /**
     * @throws \PHPMailer\PHPMailer\Exception
     */
    public function reject($request): void
    {
        global $recipient, $theses;
        $rejectId = $request['get']['reject'] ?? null;

        if (isset($request['db']['submit'])) {
            $applications = $this->model->getThesisForRejection($rejectId);

            if ($applications->num_rows == 1) {
                $theses = $applications->fetch_assoc();
                $recipient = get_tum_credentials($theses['username'] . '@mytum.de');

                if ($theses['status'] == 2) {
                    $this->model->updateThesisStatus($rejectId);

                    $msg = require __DIR__. '/../../content/thesis_project_offer_rejected.php';
                    $msg_title = 'Project Offer request was rejected by supervisor';

                    $mail = new MyMailer($msg, $msg_title, $theses['username'] . '@mytum.de');
                    $mail->AddCC($theses['username'] . '@mytum.de');

                    if (!$mail->sendMyMail()) {
                        $_SESSION['error'] = MyMailer::$errorqueue;
                        unset($request['post']['submit']);
                    }

                    $_SESSION['success'] = vars('success_sendmail');
                }

                //$_SESSION['success'] .= vars('success_edited'); // Not sure why this code is here - Bari: kept it in MVC because it exits in the old file
            } else {
                $_SESSION['error'] = vars('not_found');
            }

            redirect($this->url_lang . $this->file_url);
        }

        if (!isset($request['db']['submit'])) {
            $applications = $this->model->getThesisForRejection($rejectId);

            if ($applications->num_rows == 1) {
                $thesisDetails = $applications->fetch_assoc();
                $this->view->renderRejectConfirmation($thesisDetails, $rejectId, $this->url_lang, $this->file_url);

            } else {
                $_SESSION['error'] = vars('not_found');
                redirect($this->url_lang . $this->file_url);
            }
        }
    }
    public function rejectAll($request): void
    {
        global $recipient, $theses;
        $offer_id = $request['get']['reject_all'] ?? null;
        // Condition 1: Handle bulk rejection after confirmation.
        if (isset($request['db']['submit'])) {
            $applications = $this->model->getApplicationsForRejection($offer_id);

            if ($applications && $applications->num_rows > 0) {
                while ($theses = $applications->fetch_assoc()) {
                    $recipient = get_tum_credentials($theses['username'] . '@mytum.de');
                    $msg = require __DIR__. '/../../content/thesis_project_offer_rejected.php';
                    $msg_title = "Your Application for Project Offer: '" . $theses['title'] . "' was rejected";
                    $mailSuccess = MyMailer::simpleSendMail($msg, $msg_title, $theses['username'] . '@mytum.de');

                    if ($mailSuccess) {
                        $_SESSION['success'] = vars('success_updated');
                    } else {
                        $_SESSION['error'] = vars('error');
                    }
                }
            }
            // Perform the bulk rejection.
            $this->model->rejectAllApplications($offer_id);
            redirect($this->url_lang . $this->file_url);  // Redirect after rejection
        }

        // Condition 2: Render the confirmation form if "submit" is not set.
        if (!isset($request['db']['submit'])) {
            $this->view->renderRejectAllConfirmation($offer_id);
        }
    }

    public function create($request): void
    {
        global $userdata, $recipient, $url_ftp;

        $chairName = $this->model->getChairName($userdata['org']);
        $sdgOptions = $this->model->getSdgOptions($request['db']['language'] ?? 'en');
        $degree_options = $this->model->getDegreeOptions();

        $form = new PolyForm();
        $form->initialize($this->url_lang . $this->file_url . 'new');

        $email_validation = function ($value) {
            if (empty($value)) {
                return 0;
            }
            if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                return vars('error_invalid_email');
            }
            if (!get_tum_id($value)) {
                return vars('error_email_not_found');
            }
            return 0;
        };

        $text_field_validation = fn ($value) => (empty($value) || strlen((string)$value) > 200) ? vars('max_chars_textfield').'200' : 0;
        $text_field_extern_validation = function ($value) {
            if (empty($value)) {
                return vars('invalid_tum_url');
            }

            if (!filter_var($value, FILTER_VALIDATE_URL)) {
                return vars('invalid_tum_url');
            }

            if (!str_contains($value, '.tum.de')) {
                return vars('invalid_tum_domain');
            }
            return 0;
        };

        $text_area_validation = fn ($value) => (empty($value) || strlen((string)$value) > 2000) ? vars('error_provide_desc') : 0;
        $text_area_req_validation = fn ($value) => (empty($value) || strlen((string)$value) > 1000) ? vars('field_not_exceed_req').'1000'.vars('characters_ent') : 0;
        $text_area_ref_validation = fn ($value) => (empty($value) || strlen((string)$value) > 500) ? vars('field_not_exceed_req').'500'.vars('characters_ent') : 0;
        $text_area_contact_validation = fn ($value) => (empty($value) || strlen((string)$value) > 500) ? vars('field_not_exceed_contact').'500'.vars('characters_ent') : 0;


        $date_validation = function ($value) {
            $valid_date = DateTime::createFromFormat('d.m.Y', $value);
            return $valid_date && $valid_date->format('d.m.Y') === $value
                ? 0
                : vars('error_invalid_date');
        };

        $valid_until_validation = function ($valid_until) use ($request) {
            $valid_date = DateTime::createFromFormat('d.m.Y', $valid_until);
            $created_date = DateTime::createFromFormat('d.m.Y', $request['post']['date_created']);
            $current_date = new DateTime('now');

            if (!$valid_date || !$created_date) {
                return vars('error_invalid_date');
            }

            $six_months_limit = DateTime::createFromFormat('d.m.Y', $request['post']['date_created']);
            $six_months_limit->modify('+6 months');

            if ($valid_date < $current_date) {
                return vars('err_valid_date_1');
            }
            if ($valid_date < $created_date) {
                return vars('err_valid_date_2');
            }
            if ($valid_date > $six_months_limit) {
                return vars('err_valid_date_3');
            }

            return 0;
        };

        $formConfig = [
            'email_validation' => $email_validation,
            'text_field_validation' => $text_field_validation,
            'text_area_validation' => $text_area_validation,
            'text_area_req_validation' => $text_area_req_validation,
            'text_area_ref_validation' => $text_area_ref_validation,
            'text_area_contact_validation' => $text_area_contact_validation,
            'text_field_extern_validation' => $text_field_extern_validation,
            'date_validation' => $date_validation,
            'valid_until_validation' => $valid_until_validation,
            'yes_no' => $this->yes_no,
        ];
        $this->view->renderCreateOfferForm($form, $formConfig, $chairName, $degree_options, $sdgOptions, $this->url_lang, $this->file_url);

        if ($form->isFilled()) {

            $final_user = !empty($request['post']['email']) ? get_tum_id($request['post']['email']) : $userdata['username'];
            $degree = '';

            if (!empty($request['post']['degree_id'])) { // Collecting the selected IDs
                if (!is_array($request['post']['degree_id'])) {
                    $request['post']['degree_id'] = [$request['post']['degree_id']];
                }
                $degree = implode(',', $request['post']['degree_id']);
            }

            // Process SDG and SDG IDs
            $sdg = ($request['post']['sdg_relevance'] ?? 'no') === 'yes' ? 1 : 0;
            $sdg_ids = implode(',', (array)($request['post']['UN_SDG'] ?? []));
            $sdg_ids_escaped = $sdg ? $this->model->escapeString($sdg_ids) : null;

            $selected_degrees = (array)($request['post']['degree_id'] ?? []);
            $degree_ids_string = implode(',', $selected_degrees);
            $degree_ids_escaped = $this->model->escapeString($degree_ids_string);

            $insertData = [
                'final_user' => !empty($request['post']['email']) ? get_tum_id($request['post']['email']) : $userdata['username'],
                'title' => $request['post']['title'],
                'chair_id' => $userdata['org'],
                'created_by' => $userdata['id'],
                'degree_id' => $degree_ids_escaped,
                'contact' => $request['post']['contact'],
                'date_created' => valid_date($request['post']['date_created'])->format('Y-m-d'),
                'valid_until' => valid_date($request['post']['valid_until'])->format('Y-m-d'),
                'description' => $request['post']['description'],
                'requirements' => $request['post']['requirements'],
                'reference' => $request['post']['reference'],
                'extern_url' => $request['post']['extern_url'],
                'sdg' => ($request['post']['sdg_relevance'] ?? 'no') === 'yes' ? 1 : 0,
                'sdg_ids' => $sdg_ids_escaped,
            ];
            global $offerId;
            $offerId = $this->model->insertProjectOffer($insertData);
            $this->model->insertLog($offerId, $userdata['id'], $userdata['org']);

            if ($offerId) {
                $msg_recipient1 = $insertData['final_user'] . '@mytum.de';
                $recipient = get_tum_credentials($msg_recipient1);
                $msg_title2 = "New Project offer was created";
                $msg2 = require($url_ftp. 'content/thesis_project_offer_created.php');
                $mail = new MyMailer($msg2, $msg_title2, $msg_recipient1);
                if (!$mail->sendMyMail()) {
                    $_SESSION['error'] = MyMailer::$errorqueue;
                } else {
                    $_SESSION['success'] = vars('success');
                    redirect($this->url_lang . $this->file_url);
                }
            }
        }
    }

    public function edit($request): void
    {
        global $userdata;

        // Fetch the existing offer data by ID
        $offerData = $this->model->getProjectOfferById($request['db']['edit']);
        if (!$offerData) {
            $this->view->renderError('Project offer not found.');
            return;
        }

        // Fetch additional data required for the form
        $degreeOptions = $this->model->getDegreeOptions();
        $sdgOptions = $this->model->getSdgOptions($request['db']['language'] ?? 'en');
        $text_field_validation = fn ($value) => (empty($value) || strlen((string)$value) > 200) ? vars('max_chars_textfield').'200' : 0;
        $text_field_extern_validation = function ($value) {
            if (empty($value)) {
                return vars('invalid_tum_url');
            }

            if (!filter_var($value, FILTER_VALIDATE_URL)) {
                return vars('invalid_tum_url');
            }

            if (!str_contains($value, '.tum.de')) {
                return vars('invalid_tum_domain');
            }
            return 0;
        };

        $text_area_validation = fn ($value) => (empty($value) || strlen((string)$value) > 2000) ? vars('error_provide_desc') : 0;
        $text_area_req_validation = fn ($value) => (empty($value) || strlen((string)$value) > 1000) ? vars('field_not_exceed_req').'1000'.vars('characters_ent') : 0;
        $text_area_ref_validation = fn ($value) => (empty($value) || strlen((string)$value) > 500) ? vars('field_not_exceed_ref').'500'.vars('characters_ent') : 0;
        $text_area_contact_validation = fn ($value) => (empty($value) || strlen((string)$value) > 500) ? vars('field_not_exceed_contact').'500'.vars('characters_ent') : 0;

        // Validation functions
        $emailValidation = function ($value) {
            if (empty($value)) {
                return 0;
            }
            if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                return vars('error_invalid_email');
            }
            if (!get_tum_id($value)) {
                return vars('error_email_not_found');
            }
            return 0;
        };

        // Validation functions
        $dateValidation = function ($value) {
            $validDate = DateTime::createFromFormat('d.m.Y', $value);
            return $validDate && $validDate->format('d.m.Y') === $value
                ? 0
                : vars('error_invalid_date');
        };

        $sixMonthsValidation = function ($validUntil, $dateCreated) {
            $validDate = new DateTime($validUntil);
            $createdDate = new DateTime($dateCreated);
            $interval = $createdDate->diff($validDate);
            $monthsDifference = $interval->m + ($interval->y * 12);

            return $monthsDifference > 6 ? vars('six_months_difference') : 0;
        };

        // Pass the validation functions to the view
        $formConfig = [
            'email_validation' => $emailValidation,
            'date_validation' => $dateValidation,
            'six_months_validation' => $sixMonthsValidation,
            'yes_no' => $this->yes_no,
            'text_field_validation' => $text_field_validation,
            'text_area_validation' => $text_area_validation,
            'text_area_req_validation' => $text_area_req_validation,
            'text_area_ref_validation' => $text_area_ref_validation,
            'text_area_contact_validation' => $text_area_contact_validation,
            'text_field_extern_validation' => $text_field_extern_validation,
        ];

        // Render the form with pre-filled data
        $this->view->renderEditOfferForm($offerData, $formConfig, $degreeOptions, $sdgOptions, $this->url_lang, $this->file_url);

        // Handle form submission
        $form = new PolyForm();
        $form->initialize($this->url_lang . $this->file_url . 'edit/' . $request['db']['edit']);
        if ($form->isFilled()) {
            $sdgRelevance = ($request['post']['sdg_relevance'] === 'yes') ? 1 : 0;
            $sdgIds = $sdgRelevance === 1 ? implode(',', (array)($request['post']['UN_SDG'] ?? [])) : null;
            $updateData = [
                'id' => $request['db']['edit'],
                'title' => $request['post']['title'],
                'degree_id' => implode(',', (array)($request['post']['degree_id'] ?? [])),
                'contact' => $request['post']['contact'],
                'date_created' => valid_date($request['post']['date_created'])->format('Y-m-d'),
                'description' => $request['post']['description'],
                'requirements' => $request['post']['requirements'],
                'reference' => $request['post']['reference'],
                'extern_url' => $request['post']['extern_url'],
                'sdg' => $sdgRelevance,
                'sdg_ids' => $sdgIds,
            ];

            // Update the project offer
            $isUpdated = $this->model->updateProjectOffer($updateData);

            // Log the update
            if ($isUpdated) {
                $this->model->insertEditLog($request['db']['edit'], $userdata['id'], $userdata['org']);
                $_SESSION['success'] = vars('third_party_edited');
                redirect($this->url_lang . $this->file_url);
            } else {
                $_SESSION['error'] = vars('offer_update_failed');
            }
        }
    }

    public function closeOffer($request): void
    {
        // Check if an offer ID is provided
        if (!isset($request['get']['close_offer'])) {
            $this->view->renderError('Invalid offer ID.');
            return;
        }

        $offerId = $request['get']['close_offer'];


        if (isset($request['db']['submit'])) {
            $closedDate = (new DateTime('now'))->format('Y-m-d');

            $isUpdated = $this->model->closeProjectOffer($offerId, $closedDate);

            if ($isUpdated) {
                $_SESSION['success'] = vars('offer_closed');
            } else {
                $_SESSION['error'] = vars('update_failed');
            }
            redirect($this->url_lang . $this->file_url);
            return;
        }

        $offerData = $this->model->getProjectOfferTitle($offerId);
        if (!$offerData) {
            $_SESSION['error'] = vars('data_404');
            redirect($this->url_lang . $this->file_url);
            return;
        }

        $this->view->renderCloseOfferForm($offerData, $offerId, $this->url_lang, $this->file_url);
    }

    public function applications($request): void
    {
        $offer_id = $request['get']['applications'];
        $input = $request['sess']['matrikel'] ?? '';
        $repair = ['matrikel' => false];

        if (!empty($request['get']['matrikel'])) {
            $input = $request['get']['matrikel'];
            $_SESSION['matrikel'] = $input;
            $repair['matrikel'] = false;
            $error = 0;

            // If input is empty, redirect.
            if (empty($input)) {
                unset($request['get']['matrikel']);
                redirect($this->url_lang . $this->file_url . 'applications/' . $offer_id);
                return;
            }

            // Validate matriculation format.
            if (!preg_match('/^\d+$/', (string)$input) || strlen((int)$input) != 7) {
                $error++;
                $repair['matrikel'] = true;  // Mark input as invalid.
            }

            if ($error > 0) {
                unset($request['get']['matrikel']);
                $request['sess']['error'] = vars('err_matrikel');

                // Fetch all applications to keep the table populated.
                $applications = $this->model->getAllApplications($offer_id);
            } else {
                // Fetch filtered applications when input is valid.
                $applications = $this->model->getApplicationsByMatrikel($input);
            }

            $title = $this->model->getOfferTitle($offer_id);

            // Render header and student applications.
            $this->view->renderApplicationHeader($offer_id, $title, $input, $repair);
            $this->view->renderStudentsList($offer_id, $applications);

            return;
        }


        if (!isset($request['get']['matrikel'])) {
            // Fetch all applications and title
            $applications = $this->model->getAllApplications($offer_id);
            $title = $this->model->getOfferTitle($offer_id);

            // 2. Render the student applications if they exist, otherwise show "no one applied"
            if ($applications->num_rows > 0) {
                // 1. Render the header (title and filter form)
                $this->view->renderApplicationHeader($offer_id, $title);
                $this->view->renderStudentsList($offer_id, $applications);  // Pass $offer_id to generate buttons properly
            } else {
                $this->view->renderNoApplicationsPage($offer_id, $title);
            }
        }
    }
    public function apply($request): void
    {
        global $userdata;

        // Check if the user is of type 1
        if ($userdata['user_type'] != 1) {
            $_SESSION['error'] = vars('not_authorized');
            redirect($this->url_lang . $this->file_url);
            return;
        }

        $fields = ['title', 'degree_id', 'contact', 'date_created', 'valid_until', 'status', 'description', 'requirements', 'vorname', 'name', 'motivation', 'username'];
        $repair = [];

        foreach ($fields as $tmp_arr) {
            $request['post'][$tmp_arr] ??= '';
            $repair[$tmp_arr] = false;
        }

        if (isset($request['db']['submit'])) {
            $error = 0;
            $error_msg = '';

            if (empty($request['post']['motivation'])) {
                $error++;
                $error_msg = vars('error_motivation');
                $repair['motivation'] = true;
            }

            if ($error > 0) {
                $offerId = $request['db']['apply'];
                $offerDetails = $this->model->getOfferDetailsToApply($offerId);
                $_SESSION['error'] = vars('enter_valid_data') . '<br>' . $error_msg;
                $this->view->renderApplyForm($offerDetails, $request['post'], $repair, $userdata, $this->url_lang, $this->file_url, $offerId);
                return;
            } else {
                $status = 2;
                $offerId = $request['db']['apply'];
                $offerData = $this->model->fetchOfferData($offerId);

                if (!$offerData) {
                    die("Error: Unable to fetch offer data for id $offerId");
                }

                $motivation = $request['post']['motivation'];
                $isInserted = $this->model->applyForOffer($status, $userdata, $offerId, $motivation);

                if ($isInserted) {
                    $_SESSION['success'] = vars('success_entriesupd');

                    $msg = vars('offer_student_applied');
                    $msgTitle = 'New request';
                    $msgRecipient = $offerData['username'] . '@mytum.de';
                    $mailSuccess = MyMailer::simpleSendMail($msg, $msgTitle, $msgRecipient);

                    if (!$mailSuccess) {
                        $_SESSION['error'] = MyMailer::$errorqueue;
                    } else {
                        $_SESSION['success'] .= ' ' . vars('mail_sent');
                    }

                    redirect($this->url_lang . $this->file_url);
                }
            }
        }

        if (!isset($request['db']['submit'])) {
            $offerId = $request['db']['apply'];
            $offerDetails = $this->model->getOfferDetailsToApply($offerId);

            if ($offerDetails->num_rows > 0) {
                $this->view->renderApplyForm($offerDetails, $request['post'], $repair, $userdata, $this->url_lang, $this->file_url, $offerId);
            } else {
                $_SESSION['error'] = vars('offer_not_found');
                redirect($this->url_lang . $this->file_url);
            }
        }
    }
    public function index($request): void
    {
        global $user_type, $userdata;
        $status = $this->status;
        $arr_chair = $this->model->getChairs($userdata);
        $arr_dept = $this->model->getDepartments();
        $degree_arr = $this->model->getDegreeOptions();

        // Define available tab options
        $show_options = ["search", "applications", "changelog", "statistics", "closed_offers"];

        // Determine the default tab (check session or fallback to 'search')
        $show = isset($request['sess']['show']) && in_array($request['sess']['show'], $show_options)
            ? $request['sess']['show']
            : 'search';

        // If a tab is manually selected via GET, update session
        if (isset($request['get']['show']) && in_array($request['get']['show'], $show_options)) {
            $show = $request['get']['show'];
            $_SESSION['show'] = $request['get']['show'];
        }

        // Render the header first
        $this->view->renderHeader();

        // Render the tabs
        $this->view->renderTabs($show, $this->url_lang, $this->file_url, $user_type);

        if ($show === 'search') {
            // Render search form
            $this->view->renderSearchForm($this->url_lang, $this->file_url, $arr_chair, $arr_dept, $degree_arr, $user_type);

            // Close expired offers
            $this->model->closeExpiredOffers();

            // Fetch active offers
            $raw_offers = $this->model->getActiveOffers();

            // Process each offer before sending to the View
            $processed_offers = [];
            while ($row = $raw_offers->fetch_assoc()) {
                $processed_offers[] = [
                    'id' => $row['id'],
                    'title' => $row['title'],
                    'degree' => $this->model->fetchDegreeNameById($row['degree_id']) ?? 'Unknown Degree', // Ensure 'degree' is never missing
                    'applications' => $this->model->fetchApplicationCountByOffer($row['id']),
                    'valid_until' => date("d.m.Y", strtotime((string) $row['valid_until'])),
                    'status' => $row['status'],
                    'chair' => $row['chair_short'],
                    'department' => $row['dept_title'],
                    //'username' => $row['username'],
                    'username' => getFullNameByUsername($row['username']),

                ];

                if ($user_type == 1) {
                    $userdata['already_applied'][$row['id']] = $this->model->hasStudentApplied($userdata['matrikel'], $row['id']);
                }
            }

            // Render offers table
            $this->view->renderTable($processed_offers, $this->url_lang, $this->file_url, $user_type, $status, $userdata);
        }
        if ($user_type > 1) {
            if ($show === 'applications') {
                // Get the matrikel if provided
                $matrikel = isset($request['get']['matrikel']) && strlen((int)$request['get']['matrikel']) === 7
                    ? (int)$request['get']['matrikel']
                    : null;

                if (isset($request['get']['matrikel']) && is_null($matrikel)) {
                    unset($request['get']['matrikel']);
                    $_SESSION['error'] = vars('correct_entries');
                }

                // Fetch raw applications from the model
                $raw_applications = $this->model->getApplications($matrikel);

                // Process and prepare the application data
                $applications = [];
                while ($row = $raw_applications->fetch_assoc()) {
                    $applications[] = [
                        'id' => $row['id'],
                        'title' => $row['title'],
                        'degree_name' => $this->model->getDegreeName((int)$row['degree_id']), // Processed here
                        'app_count' => $this->model->getApplicationCount((int)$row['id']),    // Processed here
                        'date_created' => date("d.m.Y", strtotime((string) $row['date_created'])),
                        'valid_until' => date("d.m.Y", strtotime((string) $row['valid_until'])),
                    ];
                }

                // Pass the prepared data to the view
                $this->view->renderApplicationsTable($applications, $this->url_lang, $this->file_url);
            }

            if ($show === 'changelog') {
                $logs = $this->model->getChangelog();
                $this->view->renderChangelog($logs, $this->url_lang, $this->file_url);
            }

            if ($show === 'statistics') {
                // Fetch statistics data
                $offer_count = $this->model->getOfferCount();
                $application_count = $this->model->getApplicationCountForStats();
                $semesters = $this->model->getSemesters();

                // Determine the selected semester
                $selected_semester = isset($request['sess']['s']) && array_key_exists($request['sess']['s'], $semesters)
                    ? $request['sess']['s']
                    : min(array_keys($semesters));

                if (isset($request['get']['s']) && array_key_exists($request['get']['s'], $semesters)) {
                    $selected_semester = $request['get']['s'];
                    $_SESSION['s'] = $request['get']['s'];
                }

                // Check if filtering by semester
                if (isset($request['get']['s']) && $request['get']['s'] != 0) {
                    $application_count = $this->model->getFilteredApplicationCount((int)$selected_semester);
                }

                // Prepare statistics array
                $statistics = [
                    'offer_count' => $offer_count,
                    'application_count' => $application_count,
                ];

                // Pass the processed data to the view
                $this->view->renderStatistics($statistics, $semesters, $selected_semester, $this->url_lang, $this->file_url);
            }

            if ($show === 'closed_offers') {
                // Fetch raw closed offers from the model
                $raw_closed_offers = $this->model->getClosedOffers();

                // Process and prepare the closed offers data
                $closed_offers = [];
                while ($row = $raw_closed_offers->fetch_assoc()) {
                    $closed_offers[] = [
                        'id' => $row['id'],
                        'title' => $row['title'],
                        'degree' => $this->model->getDegreeNamesForOffers($row['degree_id']),
                        'applic_quantity' => $row['applic_quantity'],
                        'date_created' => date("d.m.Y", strtotime((string) $row['date_created'])),
                        'valid_until' => date("d.m.Y", strtotime((string) $row['valid_until'])),
                        'date_closed' => date("d.m.Y", strtotime((string) $row['date_closed'])),
                    ];
                }

                $this->view->renderClosedOffersTable($closed_offers, $this->url_lang, $this->file_url);
            }
        }
        $this->view->renderFooter();
    }


}
