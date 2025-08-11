<?php

namespace koinon\thesis_offer\controller;

use koinon\thesis_offer\model\ThesisOfferModel;
use koinon\thesis_offer\view\ThesisOfferStudentView;
use MyMailer;
use PHPMailer\PHPMailer\Exception;
use PolyForm;
use DateTime;

/**
 * @phpstan-type RequestArray array<string, mixed>
 */
class ThesisOfferStudentController
{
    public string $url_ftp;
    /** @var string[] */
    protected array $yes_no = [];
    /** @var string[] */
    protected array $status;
    public function __construct(protected ThesisOfferModel $model, protected ThesisOfferStudentView $view, protected string $url_lang, protected string $file_url)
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
        } elseif (isset($request['get']['apply'])) {
            $this->apply($request);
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

        $this->view->renderFooter();
    }

}
