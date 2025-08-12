<?php

namespace koinon\time_tracking\controllers;

use koinon\time_tracking\models\TimeTrackingContractModel;
use koinon\time_tracking\views\ContractManagementView;
use Exception;

class ContractManagementController
{
    /**
     * @var string[] $fieldsToTrack
     */
    protected array $fieldsToTrack = [
        'working_hours',
        'working_day_per_week',
        'working_days',
        'leave_entitlement_hours',
        'leave_taken_hours',
        'carryover_hours',
        'leave_expiry_date',
        'working_on_weekend',
        'working_on_public_holidays',
        'working_at_night',
        'extra_hours_allowed'
    ];

    public function __construct(protected ContractManagementView $view, protected TimeTrackingContractModel $model)
    {
    }

    /**
     * @throws Exception
     */
    public function handleRequest(): void
    {
        global $url_ftp, $url_lang, $request, $file_url;
        $contract_type_array =  [2 => vars('active_contract'), 4 => vars('old_contract')];
        $view	= (isset($request['get']['v']) && array_key_exists((int)$request['get']['v'], $contract_type_array)) ? (int)$request['get']['v'] : 2;

        if (isset($request['get']['contract_export_id'])) {
            $student_contract = $this->model->getTimeTrackingContractDetails($request['get']['contract_export_id']);
            if ($student_contract) {
                $_SESSION['export_contract_start_date'] = $student_contract->contractStartDate;
                $_SESSION['export_contract_end_date'] = $student_contract->contractEndDate;
                $_SESSION['export_student'] = $student_contract->username;
                redirect($url_lang . 'Zeiterfassung/Lehrstuhlüberblick/Export');
            }
        }

        if (isset($request['get']['timeline'])) {
            $contract_id = $request['get']['timeline']; // or wherever you get this from

            $contract = $this->model->getTimeTrackingContractDetails($contract_id);

            // Fetch scheduled edits in ascending order of effective_date
            $timelines = $this->model->getScheduleEdit($contract_id);

            require_once($url_ftp.'templates/top.php');
            $this->view->renderTimelines($url_lang, $file_url, $timelines, $contract, $view);
            require_once($url_ftp.'templates/bottom.php');

        }

        if (isset($request['get']['add'])) {
            if ((isset($request['post']['added']) && $request['post']['added'] == 'true') || (isset($request['post']['added_pt2']) && $request['post']['added_pt2'] == 'true')) {
                $existing_user	= validate_ldap_user($request['db']['email']);
                if (!$existing_user) {
                    unset($request['post']['added']);
                    $request['sess']['error'] = vars('enter_valid_data');
                } else {
                    $ldaprdn  = LDAPRDN;
                    $ldappass = LDAPPASS;
                    ($ds = ldap_connect(LDAPDS)) || die("Keine Verbindung zum LDAP server möglich.");

                    ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);
                    // binding to ldap server
                    $ldapbind = ldap_bind($ds, $ldaprdn, $ldappass);

                    // verify binding
                    if ($ldapbind) {
                        // start searching
                        // specify both the start location and the search criteria
                        // in this case, start at the top and return all entries $result =
                        ($result = ldap_search($ds, "dc=tum,dc=de", "imemailadressen=".$request['db']['email'])) || die("Error in search query");
                        // get entry data as array
                        ($info = ldap_get_entries($ds, $result)) || die("Error while getting entries");
                        if (ldap_count_entries($ds, $result) == 1) {
                            $add_form = $this->view->renderAdd($url_lang, $view, $info);
                            if ($add_form->isFilled()) {
                                $this->model->handleContract($view);
                            }
                        } # exact 1 user object found
                        else {
                            unset($request['post']['added']);
                            $request['sess']['error']	= vars('user_not_found');
                        }
                    }
                }
            }

            /* search for corresponding lrz-id */
            if (!isset($request['post']['added']) && !isset($request['post']['added_pt2'])) {
                require_once($url_ftp.'templates/top.php');
                $this->view->renderUserVerification($url_lang, $file_url, $view);
                require_once($url_ftp.'templates/bottom.php');
            }
        }

        if (isset($request['get']['edit'])) {
            $contract_old_data = $this->model->getTimeTrackingContractDetails($request['get']['edit']);
            if ($contract_old_data) {
                $edit_form = $this->view->renderEdit($url_lang, $file_url, $view, $contract_old_data);
                if ($edit_form->isFilled()) {
                    $oldData = $contract_old_data->toArray();
                    $changes = $this->prepareChangesForEffectiveDates($oldData);
                    if ($changes === []) {
                        $this->model->handleContract($view, $oldData, true);
                    } else {
                        $effectiveDateForm = $this->view->renderEffectiveEditDateForm($url_lang, $file_url, $view, $oldData, $changes);
                        if ($effectiveDateForm->isFilled()) {
                            $this->model->handleContract($view, $oldData, true, $changes);
                        }
                    }
                }
            } else {
                $_SESSION['error'] = vars('database_error');
                redirect($url_lang .$file_url);
            }
        }

        // Show Logs
        if (isset($request['get']['logs'])) {
            $logs = $this->model->getContractLogs($request['get']['logs']);

            require_once($url_ftp.'templates/top.php');
            $this->view->renderLogs($url_lang, $file_url, $view, $logs);
            require_once($url_ftp.'templates/bottom.php');
        }

        // render holiday balances
        if (isset($request['get']['balance'])) {
            $balances = $this->model->getContractbalances($request['get']['balance']);

            $data = [];
            foreach ($balances as $balance) {
                $data[$balance['year']] = [
                    'year' => $balance['year'],
                    'days_available' => $balance['entitled_days'],
                    'pending_days' => $balance['carryover_days'],
                    'approved_days' => $balance['used_days'],
                    'total_leave_days' => $balance['available_days'],
                    'updated_at' => safe_format_date($balance['updated_at'], 'd.m.Y H:i:s')
                ];
            }

            require_once($url_ftp.'templates/top.php');
            $this->view->renderLeaveBalances($url_lang, $file_url, $view, $data);
            require_once($url_ftp.'templates/bottom.php');
        }

        // deactivate User
        if (isset($request['get']['del'])) {
            $this->model->deactivateContract($request['get']['del']);
            $_SESSION['success'] = vars('contract_deactivated');
            redirect($url_lang . $file_url . $view);
        }

        // Show Profiles
        if (isset($request['get']['profile_id'])) {
            $contract = $this->model->getTimeTrackingContractDetails($request['get']['profile_id']);
            if ($contract) {
                require_once($url_ftp.'templates/top.php');
                $this->view->renderProfiles($url_lang, $file_url, $view, $contract);
                require_once($url_ftp.'templates/bottom.php');
            } else {
                $_SESSION['error'] = vars('database_error');
                redirect($url_lang . $file_url);
            }
        }

        // Contracts Management View
        if (!isset($request['get']['edit']) && !isset($request['get']['add']) && !isset($request['get']['logs']) && !isset($request['get']['profile_id']) && !isset($request['get']['timeline'])) {
            require_once($url_ftp.'templates/top.php');
            $this->contractOverview($view);
            require_once($url_ftp.'templates/bottom.php');
        }
    }

    public function contractOverview(int $view): void
    {
        global $request, $url_lang, $file_url;

        $students[0] = vars('all_students');
        $supervisors[0] = vars('all_supervisors');
        $request['sess']['view_student'] ??= 0;
        $request['sess']['view_supervisor'] ??= 0;
        $filter_data = $this->model->getTimeTrackingData($view);

        while ($contract_row = $filter_data->fetch_assoc()) {
            $supervisors[$contract_row['responsible_person_user_id']] = getFullNameByUserId($contract_row['responsible_person_user_id']);
            if ($contract_row['responsible_person_user_id_2'] !== 0) {
                $supervisors[$contract_row['responsible_person_user_id_2']] = getFullNameByUserId($contract_row['responsible_person_user_id_2']);
            }
            $students[$contract_row['username']] = $contract_row['lastname'].', '.$contract_row['firstname'];
        }
        if (isset($request['get']['student']) && array_key_exists($request['get']['student'], $students)) {
            $_SESSION['view_student'] = $request['sess']['view_student'] = $request['db']['student'];
        }

        if (isset($request['get']['supervisor']) && array_key_exists($request['get']['supervisor'], $supervisors)) {
            $_SESSION['view_supervisor'] = $request['sess']['view_supervisor'] = $request['db']['supervisor'];
        }

        $contract_data = $this->model->getTimeTrackingData($view, true);

        $this->view->render($url_lang, $file_url, $view, $students, $supervisors, $contract_data);
    }

    /**
     * Prepare changes for effective dates
     *
     * @param array<string, mixed> $oldData
     * @return array<string, mixed>
     */
    public function prepareChangesForEffectiveDates(array $oldData): array
    {
        global $request;
        $newData = $request['post'];
        $fieldsToTrack = $this->fieldsToTrack;

        $changes = [];
        foreach ($fieldsToTrack as $field) {
            if ($field == 'working_days') {
                $newData[$field] = implode(',', $newData[$field]);
            }
            if (isset($newData[$field]) && $newData[$field] != $oldData[$field]) {
                $changes[$field] = $newData[$field];
            }
        }

        return $changes;
    }
}
