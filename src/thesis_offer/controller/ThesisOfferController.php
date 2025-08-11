<?php

namespace koinon\thesis_offer\controller;

use koinon\thesis_offer\model\ThesisOfferModel;
use koinon\thesis_offer\view\ThesisOfferView;
use MyMailer;
use PHPMailer\PHPMailer\Exception;
use PolyForm;
use DateTime;

/**
 * @phpstan-type RequestArray array<string, mixed>
 */
class ThesisOfferController
{
    public string $url_ftp;
    /** @var string[] */
    protected array $yes_no = [];
    /** @var string[] */
    protected array $status;
    public function __construct(protected ThesisOfferModel $model, protected ThesisOfferView $view, protected string $url_lang, protected string $file_url)
    {
        global $url_ftp;
        $this->url_ftp = $url_ftp;
        $this->yes_no = [0 => vars('No'), 1 => vars('Yes')];

        $this->status = [
            0 => vars('offer_created'),
            1 => vars('offer_closed'),
            2 => vars('apply_stu'),
            3 => vars('confirm'),
            4 => vars('reject'),
        ];
    }

    /**
     * @param RequestArray $request
     * @throws Exception
     */
    public function handleRequest(array $request): void
    {
        if (isset($request['post']['search'])) {
            $this->search($request);
        } elseif (isset($request['get']['details'])) {
            $this->details($request);  // Details page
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
        } else {
            $this->index($request);
        }
    }
    /**
     * @param RequestArray $request
     * @throws Exception
     */
    public function search(array $request): void
    {
        global $user_type, $arr_chair, $arr_dept, $degree_options, $userdata;
        $status = $this->status;
        $show_options = ["search", "applications", "change_log", "statistics"];
        $show = (isset($request['sess']['show']) && in_array($request['sess']['show'], $show_options)) ? $request['sess']['show'] : 'search';

        if (isset($request['get']['show']) && in_array($request['get']['show'], $show_options)) {
            $show = $request['get']['show'];
            $_SESSION['show'] = $request['get']['show'];
        }

        $arr_chair = $this->model->getChairs($userdata); // Ensure array fallback
        $arr_dept = $this->model->getDepartments($userdata); // Ensure array fallback
        $degree_options = $this->model->getDegreeOptions(); // Ensure array fallback

        $this->view->renderHeader();
        $this->view->renderTabs($show, $this->url_lang, $this->file_url, $user_type);
        $this->view->renderSearchForm($this->url_lang, $this->file_url, $arr_chair, $arr_dept, $degree_options, $user_type);

        $search_institute = $user_type != 2 ? $request['post']['chair'] : 0;
        $search_dept = $user_type != 2 ? $request['post']['department'] : 0;
        $search_degree = isset($request['post']['degree_type']) ? implode('', $request['post']['degree_type']) : '-1';

        $search_term = $request['post']['search'] ?? '';
        $start_date = $request['post']['start_date'] ?? '';
        $end_date = $request['post']['end_date'] ?? '';

        $search_results  = $this->model->getOffers($search_term, $start_date, $end_date, $search_institute, $search_dept, $search_degree, $user_type);
        if (!$search_results instanceof \mysqli_result) {
            throw new \InvalidArgumentException("search results failed");
        }

        // Process the search results before passing to the View
        $processed_offers = [];
        while ($row = $search_results->fetch_assoc()) {

            if (!isset($row['id'])) {
                //error_log(" ============= ERROR: Offer ID is missing for student search. ============== ");
                continue;
            }
            $ts = strtotime((string) $row['valid_until']);
            $valid_until = $ts !== false ? date("d.m.Y", $ts) : 'Invalid Date';
            $processed_offers[] = [
                'id' => (int) $row['id'],
                'title' => (string) $row['title'],
                'degree' => $this->model->fetchDegreeNameById((string)$row['degree_id']),
                'applications' => $this->model->fetchApplicationCountByOffer((int)$row['id']),
                'valid_until' =>  $valid_until,
                'status' => (int) $row['status'],
                'chair' => (string) $row['chair_short'],
                'department' => (string) $row['dept_title'],
                'username' => getFullNameByUsername($row['username']),
            ];

            if ($user_type == 1) {
                $userdata['already_applied'][(int)$row['id']] = $this->model->hasStudentApplied($userdata['matrikel'], (int)$row['id']);
            }
        }

        $this->view->renderTable($processed_offers, $this->url_lang, $this->file_url, $user_type, $status, $userdata);
        $this->view->renderFooter();
    }

    /**
     * @param RequestArray $request
     * @return void
     */
    public function details(array $request): void
    {
        $offerId = $request['db']['details'];
        $language = $request['db']['language'] ?? 'en';

        $offerDetails = $this->model->getOfferDetails($offerId);
        if ($offerDetails === null) {
            throw new \Exception("Offer with ID $offerId not found.");
        }
        $degIds = array_map('intval', explode(',', (string)$offerDetails['degree_id']));
        $sdgIds = array_map('intval', explode(',', (string)$offerDetails['sdg_id']));
        $degreeNames = $this->model->getDegreeNames($degIds);
        $sdgNames = $this->model->getSdgNames($sdgIds, $language);

        $this->view->renderHeader();
        $this->view->renderDetails($offerDetails, $degreeNames, $sdgNames, $this->url_lang, $this->file_url);
        $this->view->renderFooter();
    }
    /**
     * @param RequestArray $request
     * @return void
     * @throws \Exception
     */
    public function create(array $request): void
    {
        global $userdata, $recipient;

        // Fetch necessary data for the form
        $chairName = $this->model->getChairName((string)$userdata['org']);
        $sdgOptions = $this->model->getSdgOptions($request['db']['language'] ?? 'en');
        $degree_options = $this->model->getDegreeOptions();

        $form = new PolyForm();
        $form->initialize($this->url_lang . $this->file_url . 'new');

        $email_validation = function ($value) {
            if (empty($value)) {
                return 0;
            }
            if (!str_contains($value, 'mytum.de') && !str_contains($value, 'tum.de')) {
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

            $six_months_limit = DateTime::createFromFormat('d.m.Y', $request['post']['date_created'])
                ?: throw new Exception('Invalid date format in date_created');
            $six_months_limit->modify('+6 months');

            // Perform validation checks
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

        // Pass the validation function to the form as part of configuration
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

        if ($chairName === null) {
            $chairName = ['name' => ''];
        }

        // Render the form in the view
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

            $dateCreatedObj = valid_date($request['post']['date_created']);
            $validUntilObj = valid_date($request['post']['valid_until']);

            if ($dateCreatedObj === false || $validUntilObj === false) {
                throw new Exception('Invalid date format provided');
            }

            $date_created_db = $dateCreatedObj->format('Y-m-d');
            $valid_until_date_db = $validUntilObj->format('Y-m-d');


            // Process SDG and SDG IDs
            $sdg = ($request['post']['sdg_relevance'] ?? 'no') === 'yes' ? 1 : 0;
            $sdg_ids = implode(',', (array)($request['post']['UN_SDG'] ?? []));
            $sdg_ids_escaped = $sdg ? $this->model->escapeString($sdg_ids) : null;

            $selected_degrees = (array)($request['post']['degree_id'] ?? []);
            $degree_ids_string = implode(',', $selected_degrees);
            $degree_ids_escaped = $this->model->escapeString($degree_ids_string);

            // Prepare data for the model
            $insertData = [
                'final_user' => (string)$final_user,
                'title' => (string)$request['post']['title'],
                'chair_id' => (int)$userdata['org'],
                'created_by' => (int)$userdata['id'],
                'degree_id' => $degree_ids_escaped,
                'public' => (int)$request['post']['public'], // Cast to int
                'contact' => (string)$request['post']['contact'], // Cast to string
                'date_created' => $date_created_db,
                'valid_until' => $valid_until_date_db,
                'description' => (string)$request['post']['description'],
                'requirements' => (string)$request['post']['requirements'],
                'reference' => (string)$request['post']['reference'],
                'extern_url' => (string)$request['post']['extern_url'],
                'sdg' => (string)$sdg,
                'sdg_ids' => (string)$sdg_ids_escaped,
            ];
            global $offerId;
            // Call the model to insert the offer and log the creation
            $offerId = (int)$this->model->insertThesisOffer($insertData);
            $this->model->insertLog($offerId, $userdata['id'], $userdata['org']);

            if ($offerId) {
                $msg_recipient1 = $final_user . '@mytum.de';
                $recipient = get_tum_credentials($msg_recipient1);
                $msg_title2 = "New Thesis offer was created";
                $msg2 = require($this->url_ftp . 'content/thesis_offer_created.php');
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

    /**
     * @param RequestArray $request
     * @return void
     */
    public function applications(array $request): void
    {
        $offer_id = $request['get']['applications'];
        $input = $request['sess']['matrikel'] ?? '';
        $repair = ['matrikel' => false];

        if (isset($request['get']['matrikel'])) {
            $input = trim($request['get']['matrikel']);

            if ($input === '') {
                $repair['matrikel'] = true;
                $_SESSION['error'] = vars('err_matrikel');
                //redirect($this->url_lang . $this->file_url . 'applications/' . $offer_id);
            }

            if (!preg_match('/^\d{7}$/', $input)) {
                $repair['matrikel'] = true;
                $_SESSION['error'] = vars('err_matrikel');
                $applications = $this->model->getAllApplications($offer_id);
            } else {
                $_SESSION['matrikel'] = $input;
                $applications = $this->model->getApplicationsByMatrikel($input);
            }

            $title = $this->model->getOfferTitle($offer_id);
            $this->view->renderApplicationHeader($offer_id, $title, $input, $repair);
            $this->view->renderStudentsList($offer_id, $applications);
            return;
        }


        if (!isset($request['get']['matrikel'])) {
            // Fetch all applications and title
            $applications = $this->model->getAllApplications($offer_id);
            $title = $this->model->getOfferTitle($offer_id);

            // 2. Render the student applications if they exist, otherwise show "no one applied"
            if ($applications instanceof \mysqli_result && $applications->num_rows > 0) {
                // safe to use $applications as mysqli_result
                $this->view->renderApplicationHeader($offer_id, $title);
                $this->view->renderStudentsList($offer_id, $applications);
            } else {
                $this->view->renderNoApplicationsPage($offer_id, $title);
            }
        }
    }

    /**
     * @param RequestArray $request
     * @return void
     * @throws Exception
     */
    public function rejectAll(array $request): void
    {
        global $recipient, $theses;
        $offer_id = $request['get']['reject_all'] ?? null;
        // Condition 1: Handle bulk rejection after confirmation.
        if (isset($request['db']['submit'])) {
            $applications = $this->model->getApplicationsForRejection($offer_id);

            if ($applications && $applications->num_rows > 0) {
                while ($theses = $applications->fetch_assoc()) {
                    $recipient = get_tum_credentials($theses['username'] . '@mytum.de');
                    $msg = require($this->url_ftp . 'content/thesis_offer_rejected.php');
                    $msg_title = "Your Application for Thesis Offer: '" . $theses['title'] . "' was rejected";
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

    /**
     * @param RequestArray $request
     * @throws Exception
     */
    public function reject(array $request): void
    {
        global $recipient, $theses;
        $rejectId = $request['get']['reject'] ?? null;

        if (isset($request['db']['submit'])) {
            $applications = $this->model->getThesisForRejection($rejectId);

            if ($applications instanceof \mysqli_result && $applications->num_rows === 1) {
                $theses = $applications->fetch_assoc();
                if (!is_array($theses)) {
                    // handle error here, e.g.:
                    $_SESSION['error'] = vars('not_found');
                    redirect($this->url_lang . $this->file_url);
                }
                /** @var array<string, float|int|string|null> $theses */
                $recipient = get_tum_credentials($theses['username'] . '@mytum.de');

                if ($theses['status'] == 2) {
                    $this->model->updateThesisStatus($rejectId);

                    $msg_title = 'Theses request was rejected by supervisor';
                    $msg = require($this->url_ftp . 'content/thesis_offer_rejected.php');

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

            if ($applications instanceof \mysqli_result && $applications->num_rows === 1) {
                /** @var array<string, float|int|string|null> $thesisDetails */
                $thesisDetails = $applications->fetch_assoc();

                $thesisDetailsSanitized = array_map(fn ($v) => $v ?? '', $thesisDetails);

                $this->view->renderRejectConfirmation($thesisDetailsSanitized, $rejectId, $this->url_lang, $this->file_url);
            } else {
                $_SESSION['error'] = vars('not_found');
                redirect($this->url_lang . $this->file_url);
            }
        }
    }

    /**
     * @param RequestArray $request
     * @return void
     * @throws Exception
     */
    public function delete(array $request): void
    {
        global $userdata,$recipient,$deletedOfferTitle;

        $offerId = $request['get']['delete'] ?? null;

        if (isset($request['post']['deleted'])) {
            // Delete the offer
            if ($this->model->deleteOffer($offerId)) {
                $this->model->logDeletion($offerId, $userdata['id'], $userdata['org']);
                $deletedOfferTitle = $this->model->getOfferTitleToDelete($offerId);

                if (!is_string($deletedOfferTitle)) {
                    throw new \RuntimeException('Offer title not found or invalid');
                }
                $students = $this->model->getStudentsByOfferTitle($deletedOfferTitle);
                if (!$students instanceof \mysqli_result) {
                    throw new \InvalidArgumentException("student query failed");
                }
                // Notify students
                while ($student = $students->fetch_assoc()) {
                    $recipientEmail = $student['usern'] . '@mytum.de';
                    $recipient = get_tum_credentials($recipientEmail);

                    $msg = require($this->url_ftp . "content/thesis_offer_deleted.php");
                    $msgTitle = "Your Thesis offer was deleted: " . $deletedOfferTitle;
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
    /**
     * @param RequestArray $request
     * @return void
     * @throws Exception
     */
    public function contact(array $request): void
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
     * @param RequestArray $request
     * @return void
     * @throws Exception
     */
    public function apply(array $request): void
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
                if (!($offerDetails instanceof \mysqli_result)) {
                    $_SESSION['error'] = vars('not_found');
                    return;
                }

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
            if (!($offerDetails instanceof \mysqli_result)) {
                $_SESSION['error'] = vars('not_found');
                return;
            }
            if ($offerDetails->num_rows > 0) {
                $this->view->renderApplyForm($offerDetails, $request['post'], $repair, $userdata, $this->url_lang, $this->file_url, $offerId);
            } else {
                $_SESSION['error'] = vars('offer_not_found');
                redirect($this->url_lang . $this->file_url);
            }
        }
    }

    /**
     * @param RequestArray $request
     * @throws Exception
     */
    public function confirm(array $request): void
    {
        global  $recipient, $theses;

        if (isset($request['db']['submit'])) {
            $thesisDetails = $this->model->getThesisDetailsForConfirmation($request['db']['confirm']);
            $theses = $this->model->getThesisDetailsForConfirmation($request['db']['confirm']);
            if ($thesisDetails) {
                if ($thesisDetails['status'] == 2) {
                    // Update status to "approved" for the selected application
                    $this->model->updateThesisStatusForConfirm($request['db']['confirm'], 3);

                    // Send confirmation email
                    $msgRecipient = $thesisDetails['username'] . '@mytum.de';
                    $recipient = get_tum_credentials($msgRecipient);
                    $msgRecipient2 = $thesisDetails['supervisor'] . '@mytum.de';

                    $msg = require($this->url_ftp . 'content/thesis_offer_confirmed.php');
                    $msgTitle = 'Theses request was approved by supervisor';
                    $mail = new MyMailer($msg, $msgTitle, $msgRecipient);
                    $mail->AddCC($msgRecipient2);
                    if (!$mail->sendMyMail()) {
                        $_SESSION['error'] = MyMailer::$errorqueue;
                    } else {
                        $_SESSION['success'] = vars('success_sendmail');
                    }

                    // Reject remaining applications
                    $otherApplications = $this->model->getOtherApplications($thesisDetails['thesis_offer_id'], $request['db']['confirm']);
                    foreach ($otherApplications as $application) {
                        $this->model->rejectApplication($application['id']);

                        // Send rejection email
                        $msg = require($this->url_ftp. 'content/thesis_offer_rejected.php');
                        $msgTitle = 'Theses request was rejected by supervisor';
                        $mail = new MyMailer($msg, $msgTitle, $application['username'] . '@mytum.de');
                        $mail->AddCC($msgRecipient2);
                        if (!$mail->sendMyMail()) {
                            $_SESSION['error'] = MyMailer::$errorqueue;
                        }
                    }

                    // Close the thesis offer
                    $this->model->closeOffer($thesisDetails['thesis_offer_id']);
                    $_SESSION['success'] .= ' ' . vars('success_edited');
                }
            } else {
                $_SESSION['error'] = vars('not_found');
            }
            redirect($this->url_lang . $this->file_url);
        }

        if (!isset($request['db']['submit'])) {

            $thesisDetails = $this->model->getThesisDetailsForForm($request['db']['confirm']);


            if (!$thesisDetails || !isset($thesisDetails['date_created'], $thesisDetails['valid_until'])) {
                $_SESSION['error'] = vars('not_found');
                redirect($this->url_lang . $this->file_url);
            }
            assert(isset($thesisDetails['date_created'], $thesisDetails['valid_until']));

            $dateCreated = DateTime::createFromFormat('Y-m-d', (string)$thesisDetails['date_created']);
            $validUntil = DateTime::createFromFormat('Y-m-d', (string)$thesisDetails['valid_until']);

            $thesisDetails['date_created'] = $dateCreated ? $dateCreated->format('d.m.Y') : '';
            $thesisDetails['valid_until'] = $validUntil ? $validUntil->format('d.m.Y') : '';

            $this->view->renderConfirmationForm($thesisDetails, $this->url_lang, $this->file_url);
        }

    }

    /**
     * @param RequestArray $request
     * @throws Exception
     */
    public function edit($request): void
    {
        global $userdata;

        // Fetch the existing offer data by ID
        $offerData = $this->model->getThesisOfferById($request['db']['edit']);
        if (!$offerData) {
            $this->view->renderError('Thesis offer not found.');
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

        // Pass the validation functions to the view as part of the config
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
            $dateCreatedObj = valid_date($request['post']['date_created']);

            if ($dateCreatedObj === false) {
                throw new Exception('Invalid date');
            }
            $date_created_db = $dateCreatedObj->format('Y-m-d');

            $updateData = [
                'id' => $request['db']['edit'],
                'title' => $request['post']['title'],
                'degree_id' => implode(',', (array)($request['post']['degree_id'] ?? [])),
                'public' => $request['post']['public'],
                'contact' => $request['post']['contact'],
                'date_created' => $date_created_db,
                'description' => $request['post']['description'],
                'requirements' => $request['post']['requirements'],
                'reference' => $request['post']['reference'],
                'extern_url' => $request['post']['extern_url'],
                'sdg' => ($request['post']['sdg_relevance'] ?? 'no') === 'yes' ? 1 : 0,
                'sdg_ids' => $sdgIds,
            ];

            // Update the thesis offer
            $isUpdated = $this->model->updateThesisOffer($updateData);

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

    /**
     * @param RequestArray $request
     * @return void
     * @throws Exception
     */
    public function index(array $request): void
    {
        global $user_type, $userdata;
        $status = $this->status;
        $arr_chair = $this->model->getChairs($userdata);
        $arr_dept = $this->model->getDepartments($userdata);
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
            if (!$raw_offers instanceof \mysqli_result) {
                throw new \InvalidArgumentException("raw offers query failed");
            }
            while ($row = $raw_offers->fetch_assoc()) {
                $ts = strtotime((string) $row['valid_until']);
                $valid_until = $ts !== false ? date("d.m.Y", $ts) : 'Invalid Date';

                $processed_offers[] = [
                    'id' => (int)$row['id'],
                    'title' => (string)$row['title'],
                    'degree' => $this->model->fetchDegreeNameById((string)$row['degree_id']), // Ensure 'degree' is never missing
                    'applications' => $this->model->fetchApplicationCountByOffer((int)$row['id']),
                    'valid_until' => $valid_until,
                    'status' => (int)$row['status'],
                    'chair' => (string)$row['chair_short'],
                    'department' => (string)$row['dept_title'],
                    //'username' => $row['username'],
                    'username' => getFullNameByUsername($row['username']),

                ];

                if ($user_type == 1) {
                    $userdata['already_applied'][$row['id']] = $this->model->hasStudentApplied($userdata['matrikel'], (int)$row['id']);
                }
            }

            // Render offers table
            $this->view->renderTable($processed_offers, $this->url_lang, $this->file_url, $user_type, $status, $userdata);
        }
        if ($user_type > 1) {
            if ($show === 'applications') {
                // Get the matrikel if provided
                $matrikel = isset($request['get']['matrikel']) && strlen((string)$request['get']['matrikel']) === 7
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
                if (!$raw_applications instanceof \mysqli_result) {
                    throw new \InvalidArgumentException("raw offers query failed");
                }
                while ($row = $raw_applications->fetch_assoc()) {
                    $dateCreatedTs = strtotime((string) $row['date_created']);
                    $dateValidUntilTs = strtotime((string) $row['valid_until']);
                    $applications[] = [
                        'id' => (int)$row['id'],
                        'title' => (string)$row['title'],
                        'degree_name' => $this->model->getDegreeName((int)$row['degree_id']), // Processed here
                        'app_count' => $this->model->getApplicationCount((int)$row['id']),    // Processed here
                        'date_created' => $dateCreatedTs !== false ? date("d.m.Y", $dateCreatedTs) : '',
                        'valid_until' => $dateValidUntilTs !== false ? date("d.m.Y", $dateValidUntilTs) : '',
                    ];
                }

                // Pass the prepared data to the view
                $this->view->renderApplicationsTable($applications, $this->url_lang, $this->file_url);
            }

            if ($show === 'changelog') {
                $logs = $this->model->getChangelog();
                if (!$logs instanceof \mysqli_result) {
                    throw new \InvalidArgumentException("logs query failed");
                }
                $this->view->renderChangelog($logs, $this->url_lang, $this->file_url);
            }

            if ($show === 'statistics') {
                // Fetch statistics data
                $offer_count = $this->model->getOfferCount();
                $application_count = $this->model->getApplicationCountForStats();
                $semesters = $this->model->getSemesters();

                // Determine the selected semester

                $semester_keys = array_keys($semesters);

                $selected_semester = 0; // default fallback
                if (!empty($semester_keys)) {
                    $selected_semester = isset($request['sess']['s']) && array_key_exists($request['sess']['s'], $semesters)
                        ? (int)$request['sess']['s']
                        : (int)min($semester_keys);
                }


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
                $this->view->renderStatistics($statistics, $semesters, (int) $selected_semester, $this->url_lang, $this->file_url);
            }

            if ($show === 'closed_offers') {
                // Fetch raw closed offers from the model
                $raw_closed_offers = $this->model->getClosedOffers();

                // Process and prepare the closed offers data
                $closed_offers = [];
                if (!$raw_closed_offers instanceof \mysqli_result) {
                    throw new \InvalidArgumentException("raw offers query failed");
                }
                while ($row = $raw_closed_offers->fetch_assoc()) {
                    $dateCreatedTs = strtotime((string) $row['date_created']);
                    $dateValidUntilTs = strtotime((string) $row['valid_until']);
                    $dateClosedTs = strtotime((string) $row['date_closed']);

                    $closed_offers[] = [
                        'id' => (int)$row['id'],
                        'title' => (string)$row['title'],
                        'degree' => $this->model->getDegreeNamesForOffers((string)$row['degree_id']),
                        'applic_quantity' => (int)$row['applic_quantity'],
                        'date_created' => $dateCreatedTs !== false ? date("d.m.Y", $dateCreatedTs) : '',
                        'valid_until' => $dateValidUntilTs !== false ? date("d.m.Y", $dateValidUntilTs) : '',
                        'date_closed' => $dateClosedTs !== false ? date("d.m.Y", $dateClosedTs) : ''
                    ];
                }

                $this->view->renderClosedOffersTable($closed_offers, $this->url_lang, $this->file_url);
            }
        }
        $this->view->renderFooter();
    }

}
