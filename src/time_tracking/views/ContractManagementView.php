<?php

namespace koinon\time_tracking\views;

use DateTime;
use Exception;
use Form;
use koinon\time_tracking\dtos\TimeTrackingContractDTO;
use koinon\time_tracking\dtos\TimeTrackingLogDTO;
use MultiCheckbox;
use mysqli_result;
use PolyForm;
use Select;
use FormField;
use DateInput;

class ContractManagementView
{
    /**
     * @param string $url_lang
     * @param string $file_url
     * @param int $view
     * @param array<string|int, string> $students
     * @param array<string|int, string> $supervisors
     * @param mysqli_result $contract_data
     * @return void
     */
    public function render(string $url_lang, string $file_url, int $view, array $students, array $supervisors, mysqli_result $contract_data): void
    {
        global $config;
        echo content(400);

        $confirmation = getConfirmationPopup(vars('deactivate_user_confirm'), vars('deactivate_user'), vars('cancel'), '<span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ');
        echo $confirmation['html'];
        $config['js'] .= $confirmation['js'];
        echo '<p><a href="' . $url_lang . $file_url . $view . '/add" class="btn btn-primary"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('add_contract') . '</a>';

        echo '</p>';

        echo '<div class="card mb-3">';
        echo '<div class="card-header"><b>Filter</b></div>';
        echo '<div class="card-body">';
        echo '<form class="row g-3" method="get">';

        $this->printSelect($students, 'betreuer', 'student', 2, null, ' select_searchable');
        $this->printSelect($supervisors, 'pruefer', 'supervisor', 2, null, ' select_searchable');

        echo '</form>';
        echo '</div>';
        echo '</div>';
        echo '<ul class="nav nav-tabs" role="tablist">';
        $contract_array = [2 => vars('active_contract'), 4 => vars('old_contract')];
        foreach ($contract_array as $key => $option) {
            echo '<li class="nav-item"><a class="nav-link';
            if ($view == $key) {
                echo ' active';
            }
            echo '" href="' . $url_lang . $file_url . $key . '">' . $option . '</a></li>';
        }
        echo '</ul>';


        echo '<table class="table table-striped" id="sortableTable">';
        echo '<thead><tr><th class="sortable">' . vars('begin') . '</th><th class="sortable">' . vars('end') .'</th><th class="sortable"> E-mail</th><th class="sortable">' . vars('working_hours') . '</th><th class="sortable">' . vars('student') . '</th><th class="sortable">' . vars('supervisor') . '</th><th>' . vars('associated_project') .'</th><th>' . vars('action') . '</th></tr></thead>';
        echo '<tbody>';
        while ($current_contract = $contract_data->fetch_assoc()) {
            $username = empty($current_contract['lastname']) ? $current_contract['contact_name'] : $current_contract['lastname'].', '.$current_contract['firstname'];
            $username = empty($username) ? $current_contract['email'] : $username;
            $second_supervisor = '';
            if ($current_contract['responsible_person_user_id_2'] != 0) {
                $second_supervisor = '<br>'.getFullNameByUserId($current_contract['responsible_person_user_id_2']);
            }
            echo '<tr>';
            echo '<td>'. date('d.m.Y', strtotime((string) $current_contract['contract_start_date'])) . '</td>';
            echo '<td>' . date('d.m.Y', strtotime((string) $current_contract['contract_end_date'])) . '</td>';
            echo '<td>'. $current_contract['email'] .'</td>';
            echo '<td>' . createComprehensibleTime($current_contract['working_hours']) . '</td>';
            echo '<td>' . $username . '</td>';
            echo '<td>'. getFullNameByUserId($current_contract['responsible_person_user_id']).$second_supervisor .'</td>';
            echo '<td>'. $current_contract['associated_project'] .'</td>';
            echo '<td>
                <div class="btn-group">
                  <button class="btn btn-primary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    '.vars('action').'
                  </button>
                  <ul class="dropdown-menu">
                    <li>
                        <a href="' . $url_lang . $file_url . $view . '/profile/' . $current_contract['id'] . '" class="dropdown-item"><span class="glyphicon glyphicon-user" aria-hidden="true"></span> ' . vars('profile') . '</a>
                    </li>
                    <li><hr class="dropdown-divider"</li>
                    <li>
                        <a href="' . $url_lang . $file_url . $view . '/edit/' . $current_contract['id'] . '" class="dropdown-item"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit_data') . '</a>
                    </li>
                    <li>
                        <a href="' . $url_lang . $file_url . $view . '/export/' . $current_contract['id'] . '" class="dropdown-item"><span class="glyphicon glyphicon-save-file" aria-hidden="true"></span> ' . vars('export') . '</a>
                    </li>
                    <li>
                        <a href="' . $url_lang . $file_url . $view . '/balance/' . $current_contract['id'] . '" class="dropdown-item"><span class="glyphicon glyphicon-calendar" aria-hidden="true"></span> ' . vars('Leave') . '</a>
                    </li>
                    <li>
                        <a href="#" data-href="' . $url_lang . $file_url . $view . '/del/' . $current_contract['id'] . '" class="dropdown-item delete-btn"><span class="glyphicon glyphicon-remove" aria-hidden="true"></span> ' . vars('deactivate_user') . '</a>
                    </li>
                    <hr class="dropdown-divider"</li>
                    <li>
                        <a href="' . $url_lang . $file_url . $view . '/logs/' . $current_contract['id'] . '" class="dropdown-item"><span class="glyphicon glyphicon-th-list" aria-hidden="true"></span> ' . vars('logs') . '</a>
                    </li>
                    <li>
                        <a href="' . $url_lang . $file_url . $view . '/timeline/' . $current_contract['id'] . '" class="dropdown-item"><span class="glyphicon glyphicon-calendar" aria-hidden="true"></span> ' . vars('timeline') . '</a>
                    </li>
                  </ul>
                </div>
               </td>';
            echo '</tr>';
        }
        echo '</tbody>';
        echo '</table>';
    }

    /**
     * Renders the logs for a specific contract
     *
     * @param string $url_lang The base URL with language
     * @param string $file_url The file URL for the contract management
     * @param int $view The view type (active or old contract)
     * @param list<TimeTrackingLogDTO> $logs The logs data to be displayed
     */
    public function renderLogs(string $url_lang, string $file_url, int $view, array $logs): void
    {
        echo '<a href="'.$url_lang.$file_url.$view.'" class="btn btn-primary"><span class="glyphicon glyphicon-arrow-left" aria-hidden="true"></span> '.vars('back_to_contract_management').'</a>';
        echo '<h2 class="mb-3 mt-3">'.vars('logs').'</h2>';
        echo '<table class="table table-striped">';
        echo '<thead><tr><th>'.vars('edited_by').'</th><th>'.vars('edited_on').'</th><th>'.vars('changes').'</th></tr></thead>';
        echo '<tbody>';
        $field_mapping = $this->getFieldMapping();
        if (count($logs) > 0) {
            foreach ($logs as $log) {
                $edited_by = $log->editedBy ? getFullNameByUserId($log->editedBy) : vars('system');
                $edited_on = date('d.m.Y H:i:s', strtotime($log->editedOn));
                $changes = $log->changes;
                echo '<tr>';
                echo '<td>' . $edited_by . '</td>';
                echo '<td>' . $edited_on . '</td>';
                echo '<td>';
                foreach ($changes as $key => $change) {
                    if (is_array($change)) {
                        $fromValue = $this->getFormattedValue($key, $change['from'] ?? '');
                        $toValue = $this->getFormattedValue($key, $change['to']);

                        // Display the field name with "from" and "to" values
                        echo $field_mapping[$key] . ' : ' . $fromValue . ' → ' . $toValue . '<br>';
                    } else {
                        // If the change is not an array, just display the value
                        $formattedValue = $this->getFormattedValue($key, $change);
                        echo $field_mapping[$key] . ' : ' . $formattedValue . '<br>';
                    }
                }
                echo '</td>';
                echo '</tr>';
            }
        } else {
            echo '<tr><td colspan="3">'.vars('no_logs').'</td></tr>';
        }
        echo '</tbody>';
        echo '</table>';
    }

    public function renderProfiles(string $url_lang, string $file_url, int $view, TimeTrackingContractDTO $contract): void
    {
        // Extract initials from firstname and lastname
        $firstname = $contract->firstname;
        $lastname = $contract->lastname;
        $initials = strtoupper(substr((string) $firstname, 0, 1) . substr((string) $lastname, 0, 1));
        $chairs = getChairsList();
        echo '
<div class="container mt-2">
    <p>
        <a href="' . $url_lang . $file_url . '" class="btn btn-primary mb-3" role="button">
            <span class="glyphicon glyphicon-arrow-left" aria-hidden="true"></span> ' . vars("back_to_contract_management") . '
        </a>
    </p>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>' . vars("profile") . '</h2>
        <a href="' . $url_lang . $file_url . $view . '/edit/' . $contract->id . '" class="btn btn-primary">
            <span class="glyphicon glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars("edit_data") . '
        </a>
    </div>

    <!-- General Information Section -->
    <div class="card mb-4">
        <div class="card-header bg-secondary text-white">
            ' . vars("general_information") . '
        </div>
        <div class="card-body">
            <div class="row">
                <!-- User Icon -->
                <div class="col-md-2 text-center row">
                    <div class="initial-circle">
                        ' . $initials . '
                    </div>
                </div>
                <!-- General Info -->
                <div class="col-md-10">
                    <table class="table table-borderless">
                        <tbody>
                        <tr>
                            <th>' . vars("firstname") . '</th>
                            <td>' . $contract->firstname . '</td>
                        </tr>
                        <tr>
                            <th>' . vars("lastname") . '</th>
                            <td>' . $contract->lastname . '</td>
                        </tr>
                        <tr>
                            <th>' . vars("email") . '</th>
                            <td>' . $contract->email . '</td>
                        </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Supervisor Section -->
    <div class="card mb-4">
        <div class="card-header bg-secondary text-white">
            ' . vars("supervisor") . '
        </div>
        <div class="card-body">
            <table class="table table-borderless">
                <tbody>
                <tr>
                    <th>' . vars("supervisor") . '</th>
                    <td>' . getFullNameByUserId($contract->responsiblePersonUserId) . '</td>
                </tr>';
        if ($contract->responsiblePersonUserId2 != 0) {
            echo '<tr>
                            <th>' . vars("supervisor_2") . '</th>
                            <td>' . getFullNameByUserId($contract->responsiblePersonUserId2) . '</td>
                        </tr>';
        }
        echo '</tbody>
            </table>
        </div>
    </div>
    
    <!-- Organisation Details Section -->
    <div class="card mb-4">
        <div class="card-header bg-secondary text-white">
            ' . vars("organisation_details") . '
        </div>
        <div class="card-body">
            <table class="table table-borderless">
                <tbody>
                <tr>
                    <th>' . vars("chair") . '</th>
                    <td>' . $chairs[$contract->chair] . '</td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Contract Details Section -->
    <div class="card mb-4">
        <div class="card-header bg-secondary text-white">
            ' . vars("contract_details") . '
        </div>
        <div class="card-body">
            <table class="table table-borderless">
                <tbody>
                <tr>
                    <th>' . vars("start_contract") . '</th>
                    <td>' . date("d.m.Y", strtotime((string) $contract->contractStartDate)) . '</td>
                </tr>
                <tr>
                    <th>' . vars("end_contract") . '</th>
                    <td>' . date("d.m.Y", strtotime((string) $contract->contractEndDate)) . '</td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Woek schedule configuration Section -->
    <div class="card mb-4">
        <div class="card-header bg-secondary text-white">
            ' . vars("work_schedule_configuration") . '
        </div>
        <div class="card-body">
            <table class="table table-borderless">
                <tbody>
                <tr>
                    <th>' . vars("working_hours") . '</th>
                    <td>' . createComprehensibleTime($contract->workingHours ?? 1) . '</td>
                </tr>
                <tr>
                    <th>' . vars("working_day_per_week") . '</th>
                    <td>' . $contract->workingDayPerWeek . " " . vars("days") . '</td>
                </tr>
                <tr>
                    <th>' . vars("working_days") . '</th>
                    <td>' . getWorkingDaysString($contract->workingDays) . '</td>
                </tr>
                <tr>
                    <th>' . vars("bundesland") . '</th>
                    <td>' . getGermanStates()[$contract->state ?? "BY"] . '</td>
                </tr>
                <tr>
                    <th>' . vars("working_on_weekend") . '</th>
                    <td>' . ($contract->canWorkOnWeekend == 1 ? vars("yes") : vars("no")) . '</td>
                </tr>
                <tr>
                    <th>' . vars("working_on_public_holidays") . '</th>
                    <td>' . ($contract->canWorkOnPublicHolidays == 1 ? vars("yes") : vars("no")) . '</td>
                </tr>
                <tr>
                    <th>' . vars("working_at_night") . '</th>
                    <td>' . ($contract->canWorkAtNight == 1 ? vars("yes") : vars("no")) . '</td>
                </tr>
                <tr>
                    <th>' . vars("extra_hours_allowed") . '</th>
                    <td>' . ($contract->areExtraHoursAllowed == 1 ? vars("yes") : vars("no")) . '</td>
                </tr>
                <tr>
                    <th>' . vars("flexible_edit_period_days") . '</th>
                    <td>' . $contract->flexibleEditPeriodDays . " " . vars("days") . '</td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Project Details Section -->
    <div class="card mb-4">
        <div class="card-header bg-secondary text-white">
            ' . vars("project_details") . '
        </div>
        <div class="card-body">
            <table class="table table-borderless">
                <tbody>
                <tr>
                    <th>' . vars("eu_project") . '</th>
                    <td>' . ($contract->isEuProject == 1 ? vars("yes") : vars("no")) . '</td>
                </tr>
                <tr>
                    <th>' . vars("associated_project") . '</th>
                    <td>' . $contract->associatedProject . '</td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>';


    }

    /**
     * Renders the form for adding a new contract
     *
     * @param int $view The view type (active or old contract)
     * @param array<int, array<string, array<int, mixed>>> $info Information about the user to be added
     * @return PolyForm The form object for adding a new contract
     */
    public function renderAdd(string $url_lang, int $view, array $info): PolyForm
    {
        global $request;
        $chairs = getChairsList();
        $lrz_kennung	= $info[0]['uid'][0];
        $fields	= ['start_contract', 'supervisor', 'end_contract', 'working_hours', 'chair', 'associated_project'];
        foreach ($fields as $tmp_arr) {
            $request['db'][$tmp_arr] ??= '';
        }

        $add_user_form2 = new PolyForm();
        echo content(400);
        echo '<h2 class="mb-5">'.vars('create_contract').'</h2>';
        $file_url	=	'Zeiterfassung/Verwaltung/Vertragmanagement/';
        $add_user_form2->initialize($url_lang.$file_url.$view.'/add', 'added_pt2');
        $hours_range = [];
        for ($i = 1; $i <= 20; $i += 0.5) {
            $hours_range[(string)$i] = createComprehensibleTime($i);
        }

        echo '<h4 class="mb-4">'.vars('general_information').'</h4>';
        $add_user_form2->input_hidden('firstname', $info[0]['imvorname'][0]);
        $add_user_form2->input_hidden('lastname', $info[0]['sn'][0]);
        $add_user_form2->input_fixed(vars('name'), $info[0]['imvorname'][0].' '.$info[0]['sn'][0]);
        $add_user_form2->input_fixed('lrz', $lrz_kennung);
        $add_user_form2->input_fixed('email', $request['db']['email']);

        echo '<h4 class="mb-4">'.vars('contract_details').'</h4>';
        $validStart =    function ($value) {
            global $request;
            $endDate = strtotime((string) $request['post']['end_contract']);
            $startDate = strtotime((string) $value);
            if ($startDate >= $endDate) {
                $_SESSION['error'] = vars('enter_valid_data');
                return  vars('contract_start_date_not_before');
            }
            return checkParallelContractViolation();
        };
        $add_user_form2->add((new DateInput('start_contract', ))->setValidation($validStart)->setRequired());
        $validEnd =    function ($value) use ($lrz_kennung) {
            global $request;
            $startDate = strtotime((string) $request['post']['start_contract']);
            $endDate = strtotime((string) $value);
            $yearsDifference = floor(abs($endDate - $startDate) / (365 * 24 * 60 * 60));
            if ($startDate > $endDate) {
                $_SESSION['error'] = vars('enter_valid_data');
                return  vars('contract_end_date_not_after');
            }
            if ($yearsDifference > 6) {
                $_SESSION['error'] = vars('enter_valid_data');
                return vars('contract_length_error');
            } elseif (validateTotalEmploymentDuration($lrz_kennung, $request['post']['start_contract'], $value)) {
                $_SESSION['error'] = vars('enter_valid_data');
                return vars('contract_length_error');
            } else {
                return 0;
            }
        };
        $add_user_form2->add((new DateInput('end_contract', ))->setValidation($validEnd));

        echo '<h4 class="mb-4">'.vars('organisation_details').'</h4>';
        $supervisor_exist = function ($value) {
            if (!valid_email($value)) {
                return vars('enter_valid_email');
            }
            if ((validate_ldap_user($value))) {
                return 0;
            }
            return vars('enter_valid_email');
        };

        $supervisor_2_validation = function ($value) {
            global $request;
            if (!valid_email($value)) {
                return vars('enter_valid_email');
            }
            if (validate_ldap_user($value) == validate_ldap_user($request['db']['supervisor'])) {
                return vars('supervisor_2_same_as_supervisor');
            }
            if (validate_ldap_user($value)) {
                return 0;
            }
            return vars('enter_valid_email');
        };
        $chair_validate = fn ($value) => $value == 0 ? vars('valid_chair') : 0;
        $add_user_form2->add((new Select('chair', $chairs, false, true))->setValidation($chair_validate)->setRequired());
        $add_user_form2->add((new FormField('supervisor'))->setValidation($supervisor_exist)->setHelpText(vars('email_tum'))->setRequired());
        $add_user_form2->add((new FormField('supervisor_2'))->setValidation($supervisor_2_validation)->setHelpText(vars('email_tum_optional'))->setRequired(false));

        echo '<h4 class="mb-4">'.vars('work_schedule_configuration').'</h4>';
        $add_user_form2->add((new Select('working_hours', $hours_range, false))->setRequired()->setHelpText(vars('working_hours_help')));
        $add_user_form2->add((new Select('working_day_per_week', [1 => 1,2 => 2,3 => 3,4 => 4,5 => 5], false))->setRequired()->setHelpText(vars('working_days_per_week_help')));
        $working_days_validation = function ($value) {
            global $user_lang, $request;
            if (count($value) == 0) {
                return vars('enter_valid_data');
            }
            if (count($value) != $request['post']['working_day_per_week']) {
                $plural = '';
                if ($request['post']['working_day_per_week'] > 1) {
                    if ($user_lang === 'en') {
                        $plural = 's';
                    } elseif ($user_lang === 'de') {
                        $plural = 'e';
                    }
                }
                return sprintf(vars('working_day_error'), $request['post']['working_day_per_week'], $plural);
            }
            return 0;
        };
        $options = [1 => vars('yes'),0 => vars('no')];
        $add_user_form2->add((new MultiCheckbox('working_days', getWorkingDays(), true))->setValidation($working_days_validation)->setDefaultValue([])->setRequired()->setHelpText(vars('working_days_help')));
        $add_user_form2->add((new Select('state', getGermanStates(), false))->setDefaultValue('BY')->setRequired()->setTitle(vars('bundesland'))->setHelpText(vars('state_help')));
        $add_user_form2->add((new Select('working_on_weekend', $options, false))->setDefaultValue(0)->setHelpText(vars('working_on_weekend_help'))->setRequired());
        $add_user_form2->add((new Select('working_on_public_holidays', $options, false))->setDefaultValue(0)->setHelpText(vars('working_on_public_holidays_help'))->setRequired());
        $add_user_form2->add((new Select('working_at_night', $options, false))->setDefaultValue(0)->setHelpText(vars('working_at_night_help'))->setRequired());
        $add_user_form2->add((new Select('extra_hours_allowed', $options, false))->setDefaultValue(0)->setHelpText(vars('extra_hours_allowed_help'))->setRequired());
        $flexible_edit_periods_validation = function ($value) {
            if (!is_numeric($value)) {
                return vars('enter_valid_days');
            }
            if ($value <= 0) {
                return vars('enter_valid_days');
            }
            return 0;
        };
        $add_user_form2->add((new FormField('flexible_edit_period_days'))->setRequired()->setValidation($flexible_edit_periods_validation)->setHelpText(vars('flexible_edit_periods_help')));

        echo '<h4 class="mb-4">'.vars('project_details').'</h4>';
        $add_user_form2->add((new Select('eu_project', $options, false))->setDefaultValue(0)->setHelpText(vars('eu_project_help'))->setRequired());
        $add_user_form2->add((new FormField('associated_project'))->setRequired(false)->setDefaultValue($request['db']['associated_project'])->setHelpText(vars('project_name_help')));

        $add_user_form2->transact(vars('create_contract'), $url_lang.$file_url.$view);

        return $add_user_form2;
    }

    public function renderUserVerification(string $url_lang, string $file_url, int $view): void
    {
        echo content(400);
        echo '<h2  class="mb-3">'.vars('find_student_for_contract').'</h2>';
        $add_user_form = new Form();
        $add_user_form->initialize($url_lang.$file_url.$view.'/add', 'added', 'post');
        $add_user_form->input('email', null, null, null, null, vars('email_hint_contract'));
        $add_user_form->transact(vars('search'), $url_lang.$file_url.$view);
    }

    /**
     * @throws Exception
     */
    public function renderEdit(string $url_lang, string $file_url, int $view, TimeTrackingContractDTO $contract): PolyForm
    {
        global $request;
        $chairs = getChairsList();

        $add_user_form2 = new PolyForm();
        echo '<h2 class="mb-5">'.vars('update_contract').'</h2>';
        $add_user_form2->initialize($url_lang.$file_url.$view.'/edit/'.$request['get']['edit'], 'edit_pt2');
        $hours_range = [];
        for ($i = 1; $i <= 20; $i += 0.5) {
            $hours_range[(string)$i] = createComprehensibleTime($i);
        }

        echo '<h4 class="mb-4">'.vars('general_information').'</h4>';
        $add_user_form2->input_hidden('firstname', $contract->firstname);
        $add_user_form2->input_hidden('lastname', $contract->lastname);
        $add_user_form2->input_fixed('name', $contract->firstname.', '.$contract->lastname);
        $add_user_form2->input_fixed('lrz', $contract->username);
        $add_user_form2->input_fixed('email', $contract->email);

        echo '<h4 class="mb-4">'.vars('contract_details').'</h4>';
        $validStart =    function ($value) {
            global $request;
            $endDate = strtotime((string) $request['post']['end_contract']);
            $startDate = strtotime((string) $value);
            if ($startDate >= $endDate) {
                return  vars('contract_start_date_not_before');
            }
            return checkParallelContractViolation($request["get"]["edit"]);
        };
        $start = new DateTime($contract->contractStartDate);
        $add_user_form2->add((new DateInput('start_contract', ))->setValidation($validStart)->setRequired()->setDefaultValue($start->format('d.m.Y')));
        $validEnd =    function ($value) use ($contract) {
            global $request;
            $startDate = strtotime((string) $request['post']['start_contract']);
            $endDate = strtotime((string) $value);
            $yearsDifference = floor(abs($endDate - $startDate) / (365 * 24 * 60 * 60));
            if ($startDate > $endDate) {
                return  vars('contract_end_date_not_after');
            }
            if ($yearsDifference > 6) {
                return vars('contract_length_error');
            } elseif (validateTotalEmploymentDuration($contract->username, $request['post']['start_contract'], $value, $contract->id)) {
                return vars('contract_length_error');
            } else {
                return 0;
            }
        };
        $end = new DateTime($contract->contractEndDate);
        $add_user_form2->add((new DateInput('end_contract', ))->setValidation($validEnd)->setDefaultValue($end->format('d.m.Y')));
        $supervisor_exist = function ($value) {
            if (!valid_email($value)) {
                return vars('enter_valid_email');
            }
            if ((validate_ldap_user($value))) {
                return 0;
            }
            return vars('enter_valid_email');
        };

        $supervisor_2_validation = function ($value) {
            global $request;
            if (!valid_email($value)) {
                return vars('enter_valid_email');
            }
            if (validate_ldap_user($value) == validate_ldap_user($request['db']['supervisor'])) {
                return vars('supervisor_2_same_as_supervisor');
            }
            if (validate_ldap_user($value)) {
                return 0;
            }
            return vars('enter_valid_email');
        };

        echo '<h4 class="mb-4">'.vars('organisation_details').'</h4>';
        $chair_validate = fn ($value) => $value == 0 ? vars('valid_chair') : 0;
        $add_user_form2->add((new Select('chair', $chairs, false, true))->setDefaultValue($contract->chair)->setValidation($chair_validate)->setRequired());
        $add_user_form2->add((new FormField('supervisor'))->setDefaultValue(getEmailByUserId($contract->responsiblePersonUserId))->setValidation($supervisor_exist)->setHelpText(vars('email_tum'))->setRequired());
        $supervisor_2 = $contract->responsiblePersonUserId2 ? getEmailByUserId($contract->responsiblePersonUserId2) : "";
        $add_user_form2->add((new FormField('supervisor_2'))->setDefaultValue($supervisor_2)->setValidation($supervisor_2_validation)->setHelpText(vars('email_tum_optional'))->setRequired(false));

        echo '<h4 class="mb-4">'.vars('work_schedule_configuration').'</h4>';
        $add_user_form2->add((new Select('working_hours', $hours_range, true))->setDefaultValue($contract->workingHours)->setRequired()->setHelpText(vars('working_hours_help')));
        $add_user_form2->add((new Select('working_day_per_week', [1 => 1,2 => 2,3 => 3,4 => 4,5 => 5], false))->setDefaultValue($contract->workingDayPerWeek)->setRequired()->setHelpText(vars('working_days_per_week_help')));
        $working_days_validation = function ($value) {
            global $user_lang, $request;
            if (count($value) == 0) {
                return vars('enter_valid_data');
            }
            if (count($value) != $request['post']['working_day_per_week']) {
                $plural = '';
                if ($request['post']['working_day_per_week'] > 1) {
                    if ($user_lang === 'en') {
                        $plural = 's';
                    } elseif ($user_lang === 'de') {
                        $plural = 'e';
                    }
                }
                return sprintf(vars('working_day_error'), $request['post']['working_day_per_week'], $plural);
            }
            return 0;
        };
        $options = [1 => vars('yes'),0 => vars('no')];
        $add_user_form2->add((new MultiCheckbox('working_days', getWorkingDays(), true))->setValidation($working_days_validation)->setDefaultValue(explode(',', (string) $contract->workingDays))->setRequired()->setHelpText(vars('working_days_help')));
        $add_user_form2->add((new Select('state', getGermanStates(), false))->setDefaultValue($contract->state ?? 'BY')->setRequired()->setTitle(vars('bundesland'))->setHelpText(vars('state_help')));
        $add_user_form2->add((new Select('working_on_weekend', $options, false))->setDefaultValue($contract->canWorkOnWeekend)->setHelpText(vars('working_on_weekend_help'))->setRequired());
        $add_user_form2->add((new Select('working_on_public_holidays', $options, false))->setDefaultValue($contract->canWorkOnPublicHolidays)->setHelpText(vars('working_on_public_holidays_help'))->setRequired());
        $add_user_form2->add((new Select('working_at_night', $options, false))->setDefaultValue($contract->canWorkAtNight)->setHelpText(vars('working_at_night_help'))->setRequired());
        $add_user_form2->add((new Select('extra_hours_allowed', $options, false))->setDefaultValue($contract->areExtraHoursAllowed)->setHelpText(vars('extra_hours_allowed_help'))->setRequired());
        $flexible_edit_periods_validation = function ($value) {
            if (!is_numeric($value)) {
                return vars('enter_valid_days');
            }
            if ($value <= 0) {
                return vars('enter_valid_days');
            }
            return 0;
        };
        $add_user_form2->add((new FormField('flexible_edit_period_days'))->setDefaultValue($contract->flexibleEditPeriodDays)->setRequired()->setValidation($flexible_edit_periods_validation)->setHelpText(vars('flexible_edit_periods_help')));

        echo '<h4 class="mb-4">'.vars('project_details').'</h4>';
        $add_user_form2->add((new Select('eu_project', $options, false))->setDefaultValue($contract->isEuProject)->setRequired()->setHelpText(vars('eu_project_help')));
        $add_user_form2->add((new FormField('associated_project'))->setDefaultValue($contract->associatedProject)->setRequired(false)->setHelpText(vars('project_name_help')));

        $add_user_form2->transact(vars('update_contract'), $url_lang.$file_url.$view);

        return $add_user_form2;
    }

    /**
     * Renders the form for setting the effective date of a contract.
     *
     * @param string $url_lang The base URL with language prefix.
     * @param string $file_url The file URL for the contract management.
     * @param int $view The current view identifier.
     * @param array<string, mixed> $oldData The old data of the contract.
     * @param array<string, mixed> $changes The changes made to the contract.
     * @return PolyForm The form for setting the effective date.
     * @throws Exception
     */
    public function renderEffectiveEditDateForm(string $url_lang, string $file_url, int $view, array $oldData, array $changes): PolyForm
    {
        global $request;
        $effectiveDateForm = new PolyForm();
        echo '<h2 class="mb-5">'.vars('update_contract').'</h2>';
        $effectiveDateForm->initialize($url_lang.$file_url.$view.'/edit/'.$request['get']['edit'], 'effective_date_edit');
        $start = new DateTime($request['db']['start_contract']);
        $end = new DateTime($request['db']['end_contract']);

        $effectiveDateForm->input_hidden('id', $request['get']['edit']);
        $effectiveDateForm->input_hidden('csrf_token_edit_pt2', $request['db']['csrf_token_edit_pt2']);
        $effectiveDateForm->input_hidden('edit_pt2', true);
        $effectiveDateForm->input_hidden('firstname', $request['db']['firstname']);
        $effectiveDateForm->input_hidden('lastname', $request['db']['lastname']);
        $effectiveDateForm->input_fixed('name', $request['db']['name']);
        $effectiveDateForm->input_fixed('lrz', $request['db']['lrz']);
        $effectiveDateForm->input_fixed('email', $request['db']['email']);
        $effectiveDateForm->input_fixed('start_contract', $start->format('d.m.Y'));
        $effectiveDateForm->input_fixed('end_contract', $end->format('d.m.Y'));
        $effectiveDateForm->input_fixed('supervisor', $request['db']['supervisor']);
        $effectiveDateForm->input_fixed('supervisor_2', $request['db']['supervisor_2']);
        $effectiveDateForm->input_hidden('chair', $request['db']['chair']);
        $effectiveDateForm->input_hidden('working_hours', $request['db']['working_hours']);
        echo "<div class='d-none'>";
        $effectiveDateForm->add((new MultiCheckbox('working_days', getWorkingDays(), true))->setDefaultValue($request['db']['working_days']));
        echo "</div>";
        $effectiveDateForm->input_hidden('working_day_per_week', $request['db']['working_day_per_week']);
        $effectiveDateForm->input_hidden('state', $request['db']['state']);
        $effectiveDateForm->input_hidden('eu_project', $request['db']['eu_project']);
        $effectiveDateForm->input_hidden('working_on_weekend', $request['db']['working_on_weekend']);
        $effectiveDateForm->input_hidden('working_on_public_holidays', $request['db']['working_on_public_holidays']);
        $effectiveDateForm->input_hidden('working_at_night', $request['db']['working_at_night']);
        $effectiveDateForm->input_hidden('extra_hours_allowed', $request['db']['extra_hours_allowed']);
        $effectiveDateForm->input_hidden('flexible_edit_period_days', $request['db']['flexible_edit_period_days']);
        $effectiveDateForm->input_hidden('associated_project', $request['db']['associated_project']);

        echo "<h2>".vars('set_effective_date')."</h2>";
        echo "<p class='alert alert-info'>".vars('effective_date_help')."</p>";
        $effectiveDateValidation = function ($value) {
            global $request;
            if (!$value) {
                return vars('enter_valid_data');
            }
            $today = strtotime(date('Y-m-d'));
            $effectiveDate = strtotime((string) $value);
            if ($effectiveDate <= strtotime((string) $request['db']['start_contract']) || $effectiveDate >= strtotime((string) $request['db']['end_contract'])) {
                return  vars('date_must_be_in_contract_durations');
            }
            if ($today > $effectiveDate) {
                return  vars('date_must_be_in_future');
            }
            return 0;
        };
        $effectiveDateForm->add((new DateInput('effective_date'))->setMandatory()->setValidation($effectiveDateValidation));

        $fieldMapping = $this->getFieldMapping();
        echo "<h2>".vars('overview_changes')."</h2>";
        echo "<table class='table table-striped'>";
        echo "<thead><tr><th>".vars('field')."</th><th>".vars('old_value')."</th><th>".vars('new_value')."</th></tr></thead>";
        echo "<tbody>";
        foreach ($changes as $key => $value) {

            $fromValue = $this->getFormattedValue($key, $oldData[$key]);
            $toValue = $this->getFormattedValue($key, is_array($request['db'][$key]) ? implode(', ', $request['db'][$key]) : $request['db'][$key] ?? '');

            echo "<tr>";
            echo "<td>" . $fieldMapping[$key] . "</td>";
            echo "<td>" . $fromValue . "</td>";
            echo "<td>" . $toValue . "</td>";
            echo "</tr>";
        }
        echo "</tbody>";
        echo "</table>";
        //        $effectiveDateForm->add((new DateInput('start_contract', ))->setDefaultValue($start->format('d.m.Y')));
        //        $effectiveDateForm->add((new DateInput('end_contract', ))->setDefaultValue($end->format('d.m.Y')));
        //        $effectiveDateForm->add((new Select('state', getGermanStates(), false))->setDefaultValue($request['db']['state'] ?? 'BY')->setRequired()->setTitle(vars('bundesland')));
        //        $effectiveDateForm->add((new FormField('supervisor'))->setDefaultValue($request['db']['supervisor'])->setHelpText(vars('email_tum'))->setRequired());
        //        $effectiveDateForm->add((new Select('eu_project', $options, false))->setDefaultValue($request['db']['eu_project'])->setRequired());
        //        $effectiveDateForm->add((new Select('working_on_weekend', $options, false))->setDefaultValue($request['db']['working_on_weekend'])->setHelpText(vars('working_on_weekend_help'))->setRequired());
        //        $effectiveDateForm->add((new Select('chair', $chairs, false, true))->setDefaultValue($request['db']['chair'])->setRequired());
        //        $effectiveDateForm->add((new Select('working_on_public_holidays', $options, false))->setDefaultValue($request['db']['working_on_public_holidays'])->setHelpText(vars('working_on_public_holidays_help'))->setRequired());
        //        $effectiveDateForm->add((new Select('working_at_night', $options, false))->setDefaultValue($request['db']['working_at_night'])->setHelpText(vars('working_at_night_help'))->setRequired());
        //        $effectiveDateForm->add((new Select('working_hours', $hours_range, true))->setDefaultValue($request['db']['working_hours'])->setRequired());
        //        $effectiveDateForm->add((new Select('extra_hours_allowed', $options, false))->setDefaultValue($request['db']['extra_hours_allowed'])->setHelpText(vars('extra_hours_allowed_help'))->setRequired());
        //        $effectiveDateForm->add((new FormField('flexible_edit_period_days'))->setDefaultValue($request['db']['flexible_edit_period_days'])->setRequired());
        //        $effectiveDateForm->add((new Select('working_day_per_week', [1 => 1,2 => 2,3 => 3,4 => 4,5 => 5], false))->setDefaultValue($request['db']['working_day_per_week'])->setRequired());
        //        $effectiveDateForm->add((new FormField('associated_project'))->setDefaultValue($request['db']['associated_project'])->setRequired(false));
        //        $effectiveDateForm->add((new MultiCheckbox('working_days', getWorkingDays(), true))->setDefaultValue($request['db']['working_days'])->setRequired());
        $effectiveDateForm->transact(vars('save'), $url_lang.$file_url.$view);

        return $effectiveDateForm;
    }

    /**
     * @param array<string|int, string> $options
     * @param string $id
     * @param string $url_param
     * @param int $size
     * @param bool|null $allowAll
     * @param string $add_classes
     * @return void
     */
    public function printSelect(array $options, string $id, string $url_param, int $size, ?bool $allowAll = null, string $add_classes = ''): void
    {
        global $request;
        if (!isset($request['sess']['view_'.$url_param])) {
            $request['sess']['view_'.$url_param] = 0;
            $_SESSION['view_'.$url_param] = 0;
        }
        echo '<div class="col-'.$size.'">';
        echo '<select id="'.$id.'" name="'.$id.'" class="form-select form-select-sm'.$add_classes.'" onchange="window.location.href=\'?'.$url_param.'=\' + this.options[this.selectedIndex].value">';
        if ($allowAll) {
            echo '<option value="0">'.$allowAll.'</option>';
        }
        foreach ($options as $key => $option) {
            if (!$allowAll || $key != 0) {
                echo '<option value="'.$key.'"';
                if ($key == $request['sess']['view_'.$url_param]) {
                    echo ' selected';
                }
                echo '>'.$option.'</option>';
            }
        }
        echo '</select>';
        echo '</div>';
    }

    /**
     * Renders the timelines for a contract.
     *
     * @param string $url_lang The base URL with language prefix.
     * @param string $file_url The file URL for the contract management.
     * @param array<int, array<string, mixed>> $timelines The timelines data.
     * @param TimeTrackingContractDTO|null $contract The contract data.
     * @param int $view The current view identifier.
     */
    public function renderTimelines(string $url_lang, string $file_url, array $timelines, ?TimeTrackingContractDTO $contract, int $view): void
    {
        $progressiveData = [];
        $finalData = [];
        $dates = [];

        $field_mapping = [
            'working_day_per_week' => vars('working_day_per_week'),
            'working_days' => vars('working_days'),
            'working_hours' => vars('working_hours'),
            'working_on_weekend' => vars('working_on_weekend'),
            'working_on_public_holidays' => vars('working_on_public_holidays'),
            'working_at_night' => vars('working_at_night'),
            'extra_hours_allowed' => vars('extra_hours_allowed'),
        ];

        $order = array_keys($field_mapping);
        $status = [];
        foreach ($timelines as $row) {
            $date = $row['effective_date'];
            $fields = json_decode((string) $row['fields_to_update'], true);
            $sortedData = [];

            foreach ($order as $key) {
                if (array_key_exists($key, $fields)) {
                    $sortedData[$key] = $fields[$key];
                }
            }

            // Merge current fields into existing progressive data
            $progressiveData = array_merge($progressiveData, $sortedData);

            // Save snapshot of full state at this date
            $finalData[$date] = $progressiveData;
            $dates[] = $date;
            $status[$date] = $row['applied'] == 1 ? 'glyphicon glyphicon-ok-sign text-success' : 'glyphicon glyphicon-info-sign text-warning';
        }


        $chairs = getChairsList();
        $state = getGermanStates();
        $getValues = function ($key, $value) use ($chairs, $state) {
            switch ($key) {
                case 'eu_project':
                case 'working_on_weekend':
                case 'working_on_public_holidays':
                case 'working_at_night':
                case 'extra_hours_allowed':
                    $value = $value == 1 ? vars('yes') : vars('no');
                    break;
                case 'chair':
                    $value = $chairs[$value];
                    break;
                case 'responsible_person_user_id':
                    $value = getFullNameByUserId($value);
                    break;
                case 'working_day_per_week':
                    $value = $value . ' ' . vars('days');
                    break;
                case 'working_hours':
                    $value = $value . ' ' . vars('hours');
                    break;
                case 'state':
                    $value ??= $state[$value];
                    break;
                case 'working_days':
                    $value = getWorkingDaysString($value);
                    break;
                case 'contract_start_date':
                case 'contract_end_date':
                    $value = date('d.m.Y', strtotime((string)$value));
                    break;
            }
            return $value;
        };

        echo '<a href="'.$url_lang.$file_url.$view.'" class="btn btn-primary"><span class="glyphicon glyphicon-arrow-left" aria-hidden="true"></span> '.vars('back_to_contract_management').'</a>';

        echo '<h3 class="mt-4 mb-3">' . vars("contract_details") . '</h3>
            <div class="card-body">
                <table class="table table-striped">
                    <tbody>
                        <tr>
                            <th>' . vars("name") . '</th>
                            <td>' . getFullNameByUsername($contract->username) . '</td>
                        </tr>
                        <tr>
                            <th>'.vars("email").'</th>
                            <td>'.$contract->email.'</td>
                        </tr>
                        <tr>
                            <th>' . vars("start_contract") . '</th>
                            <td>' . date("d.m.Y", strtotime((string) $contract->contractStartDate)) . '</td>
                        </tr>
                        <tr>
                            <th>' . vars("end_contract") . '</th>
                            <td>' . date("d.m.Y", strtotime((string) $contract->contractEndDate)) . '</td>
                        </tr>
                        <tr>
                            <th>' . vars("chair") . '</th>
                            <td>' . $chairs[$contract->chair] . '</td>
                        </tr>
                        <tr>
                            <th>' . vars("supervisor") . '</th>
                            <td>' . getFullNameByUserId($contract->responsiblePersonUserId) . '</td>
                        </tr>';
        if ($contract->responsiblePersonUserId2 != 0) {
            echo '<tr>
                                    <th>' . vars("supervisor_2") . '</th>
                                    <td>' . getFullNameByUserId($contract->responsiblePersonUserId2) . '</td>
                                </tr>';
        }
        echo '<tr>
                                <th>' . vars("bundesland") . '</th>
                                <td>' . getGermanStates()[$contract->state ?? "BY"] . '</td>
                            </tr>
                            <tr>
                                <th>' . vars("eu_project") . '</th>
                                <td>' . ($contract->isEuProject == 1 ? vars("yes") : vars("no")) . '</td>
                            </tr>
                            <tr>
                                <th>' . vars('flexible_edit_period_days') . '</th>
                                <td>' . $contract->flexibleEditPeriodDays . " " . vars("days") . '</td>
                            </tr>
                    </tbody>
                </table>
            </div>';

        echo '<h2 class="mb-3 mt-5">'.vars("effective_contract_data").'</h2>';
        echo '<p class="mb-5">'.vars("effective_contract_data_help").'</p>';

        echo '<div class="table-responsive">';
        if ($finalData !== []) {
            // Get all keys from the latest state (for column headers)
            echo '<table class="table table-striped table-hover align-middle">
                <thead class="">
                    <tr>
                        <th class="text-center">Status</th>
                        <th>Effective Date</th>';
            $allKeys = array_keys(end($finalData));
            foreach ($allKeys as $field) {
                echo "<th>" . $field_mapping[$field] . "</th>";
            }
            echo "</tr></thead><tbody>";

            sort($dates);
            foreach ($dates as $date) {
                echo "<tr>";
                echo "<td class='text-center'><span class='" . $status[$date] . "'></span></td>";
                echo "<td><strong>" . format_date($date) . "</strong></td>";
                foreach ($allKeys as $key) {
                    echo "<td>" . $getValues($key, $finalData[$date][$key]) . "</td>";
                }
                echo "</tr>";
            }
            echo "</tbody>";
            echo "</table>";
        } else {
            echo "<p>".vars('no_scheduled_edit_found')."</p>";
        }
        echo '</div>';
    }

    /**
     * @return array<string, string>
     */
    protected function getFieldMapping(): array
    {
        return [
            'contract_start_date' => vars('start_contract'),
            'contract_end_date' => vars('end_contract'),
            'working_day_per_week' => vars('working_day_per_week'),
            'eu_project' => vars('eu_project'),
            'chair' => vars('chair'),
            'state' => vars('bundesland'),
            'working_days' => vars('working_days'),
            'associated_project' => vars('associated_project'),
            'working_hours' => vars('working_hours'),
            'responsible_person_user_id' => vars('supervisor'),
            'responsible_person_user_id_2' => vars('supervisor_2'),
            'flexible_edit_period_days' => vars('flexible_edit_period_days'),
            'leave_entitlement_hours' => vars('leave_entitlement_hours'),
            'working_on_weekend' => vars('working_on_weekend'),
            'working_on_public_holidays' => vars('working_on_public_holidays'),
            'working_at_night' => vars('working_at_night'),
            'extra_hours_allowed' => vars('extra_hours_allowed'),
        ];
    }

    protected function getFormattedValue(string $key, string $formatted_value): string
    {
        switch ($key) {
            case 'eu_project':
            case 'working_on_weekend':
            case 'working_on_public_holidays':
            case 'working_at_night':
            case 'extra_hours_allowed':
                $formatted_value = $formatted_value == 1 ? vars('yes') : vars('no');
                break;
            case 'chair':
                $chairs = getChairsList();
                $formatted_value = $chairs[$formatted_value];
                break;
            case 'responsible_person_user_id':
            case 'responsible_person_user_id_2':
                if ($formatted_value) {
                    $formatted_value = getFullNameByUserId($formatted_value);
                } else {
                    $formatted_value = "-";
                }
                break;
            case 'working_day_per_week':
                $formatted_value = $formatted_value . ' ' . vars('days');
                break;
            case 'working_hours':
                $formatted_value = createComprehensibleTime($formatted_value);
                break;
            case 'state':
                $state = getGermanStates();
                $formatted_value = $state[$formatted_value];
                break;
            case 'working_days':
                $formatted_value = getWorkingDaysString($formatted_value);
                break;
            case 'contract_start_date':
            case 'contract_end_date':
                $formatted_value = date('d.m.Y', strtotime((string)$formatted_value));
                break;
        }
        return $formatted_value;
    }

    /**
     * Renders the leave balances for a contract.
     *
     * @param string $url_lang The base URL with language prefix.
     * @param string $file_url The file URL for the contract management.
     * @param int $view The current view identifier.
     * @param array<int, array<string, mixed>> $balances The leave balances data.
     */
    public function renderLeaveBalances(string $url_lang, string $file_url, int $view, array $balances): void
    {
        echo '<a href="'.$url_lang.$file_url.$view.'" class="btn btn-primary mb-3"><span class="glyphicon glyphicon-arrow-left" aria-hidden="true"></span> '.vars('back_to_contract_management').'</a>';

        //        echo "<h2 class='mb-4'>".vars('leave_balances')."</h2>";
        echo "<h2 class='mb-4'>Leave Balance</h2>";

        if (empty($balances)) {
            echo '<div class="alert alert-info">'.vars('no_leave_balances_found').'</div>';
            return;
        }

        foreach ($balances as $year => $leave_data) {
            $utilization = $leave_data['total_leave_days'] > 0 ? round(($leave_data['approved_days'] / $leave_data['total_leave_days']) * 100, 2) : 0;
            echo '<div class="card mb-4 shadow-sm">

                    <div class="card-header bg-dark-subtle text-white">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h4 class="mb-0">
                                    <span class="glyphicon glyphicon-calendar"></span>
                                    Year '.$year.'
                                </h4>
                                <small class="opacity-75 text-black">Leave Summary</small>
                            </div>
                            <div>
                                <i class="fas fa-user-circle fa-2x"></i>
                            </div>
                        </div>
                    </div>
            
                    <!-- Leave Statistics Grid -->
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="counter-box muted">
                                    <span class="glyphicon glyphicon-adjust"></span>
                                    <span class="counter">' . $leave_data['days_available'] . '</span>
                                    <p>' . vars("available_vacation_days") . '</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="counter-box warning">
                                    <span class="glyphicon glyphicon-hourglass"></span>
                                    <span class="counter">' . $leave_data['pending_days'] . '</span>
                                    <p>' . vars("pending_vacation_requests") . '</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="counter-box success">
                                    <span class="glyphicon glyphicon-ok-sign"></span>
                                    <span class="counter">' . $leave_data['approved_days'] . '</span>
                                    <p>' . vars("approved_vacation_days") . '</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="counter-box info">
                                    <span class="glyphicon glyphicon-calendar"></span>
                                    <span class="counter">' . $leave_data['total_leave_days'] . '</span>
                                    <p>' . vars("total_vacation_days") . '</p>
                                </div>
                            </div>
                        </div>
                    </div>
        
                    <div class="row mt-4">
                    <div class="col-12">
                        <div class="card bg-light border-0">
                            <div class="card-body py-3">
                                <div class="row text-center">
                                    <div class="col-md-4">
                                        <small class="text-muted">
                                            <i class="fas fa-info-circle me-1"></i>
                                            Leave Year: Jan '.$year.' - Dec '.$year.'
                                        </small>
                                    </div>
                                    <div class="col-md-4">
                                        <small class="text-muted">
                                            <i class="fas fa-clock me-1"></i>
                                            Last Updated: '.$leave_data['updated_at'].'
                                        </small>
                                    </div>
                                    <div class="col-md-4">
                                        <small class="text-muted">
                                            <i class="fas fa-chart-line me-1"></i>
                                            Utilization: '.$utilization.'%
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                </div>';
        }

    }
}
