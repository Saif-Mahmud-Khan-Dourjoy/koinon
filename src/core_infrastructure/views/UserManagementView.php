<?php

namespace koinon\core_infrastructure\views;

use DateInput;
use DateTime;
use FormField;
use MultiCheckbox;
use PolyForm;
use Select;

global  $url, $config,$js_optional_section;
$config['js'] .= '<link href="'.$url.'/css/select2.min.css" rel="stylesheet" />
                    <script src="'.$url.'js/select2.min.js"></script>
                    <link href="'.$url.'css/select2.css" rel="stylesheet">
                    <script src="'.$url.'js/jquery.tablesorter.min.js"></script>
                    <link href="'.$url.'css/select2-bootstrap.css" rel="stylesheet">
                    <script> $(document).ready(function() {
                        $("#opt_org").select2();
                        $("#add_org").select2();
                        $("#chair").select2();
                        $(".select_searchable").select2();
                        $("#add_org_new").select2();
                        $("select[id^=\'add_org_\']").select2();
                        theme: "bootstrap"

                        // For responsbile study programs
                        $(".buendel-checkbox").on("change", function() {
                            const buendelId = $(this).attr("id").replace("buendel_", "");
                            const programsContainer = $("#programs_" + buendelId);

                            if (this.checked) {
                                programsContainer.show();
                            } else {
                                programsContainer.hide();
                            }
                        });

                        // For chair selection
                        const allChairSelects = document.querySelectorAll("select[name=\'opt_org\'], select[name=\'add_org\'], select[name=\'add_org_new\'], select[name^=\'add_org_\']");

                        function updateSelectOptions(changedSelect) {
                            const $changedSelect = $(changedSelect);

                            // Update the other selects
                            allChairSelects.forEach(select => {
                                if (select !== changedSelect) {
                                    const $select = $(select);

                                    $select.find("option").prop("disabled", false);

                                    allChairSelects.forEach(otherSelect => {
                                        if (otherSelect !== select && otherSelect.value && otherSelect.value !== "0") {
                                            $select.find(`option[value="${otherSelect.value}"]`).prop("disabled", true);
                                        }
                                    });

                                    $select.trigger("change.select2");

                                    if ($select.find("option:selected").prop("disabled")) {
                                        $select.val(null).trigger("change.select2");
                                    }
                                }
                            });
                        }

                        allChairSelects.forEach(select => {
                            $(select).on("select2:select", function(e) {
                                updateSelectOptions(this);
                            });
                        });

                        allChairSelects.forEach(select => {
                            if (select.value && select.value !== "0") {
                                updateSelectOptions(select);
                            }
                        });


                    });
                   </script>';

# Select school for Konion Admin
$config['js'] .= $js_optional_section;
class UserManagementView
{
    public function __construct(private readonly string $url_lang, private readonly string $file_url, private readonly float $user_type)
    {

    }

    /**
     * @param array<string|int, mixed> $overviewQuery
     * @param string|int $view
     * @param array<int|string , string> $userright_array
     * @param string $pagination
     * @return void
     */
    public function renderUserOverview(array $overviewQuery, string|int $view, array $userright_array, string $pagination): void
    {
        global $userright_cat, $url_ftp;
        $url_lang = $this->url_lang;
        $file_url = $this->file_url;
        $user_type = $this->user_type;
        $user_count = $overviewQuery['user_count'];
        $useroverview_req = $overviewQuery['useroverview_req'];
        require_once($url_ftp . 'templates/top.php');
        echo content(21);

        echo '<p><a href="' . $url_lang . $file_url . $view . '/add" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('create_user') . '</a>';
        if ($user_type > 4) {
            echo '<a href="'.$url_lang.$file_url.'overview" class="ms-1 btn btn-primary" role="button"><span class="glyphicon glyphicon-list" aria-hidden="true"></span> '.vars('overview').'</a> ';
            echo ' <a href="' . $url_lang . $file_url . $view . '/check-user" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-question-sign" aria-hidden="true"></span> ' . vars('check_user') . '</a>';
        }
        echo '</p>';

        echo '<ul class="nav nav-tabs" role="tablist">';
        foreach ($userright_array as $myid => $myright) {
            echo '<li class="nav-item"><a class="nav-link';
            if ($view == $myid) {
                echo ' active';
            }
            echo '" href="' . $url_lang . $file_url . $myid . '">' . $myright . '</a></li>';
        }
        echo '</ul>';

        echo '<p></p><p>' . vars('user_type_description_' . $view) . '</p>';

        echo '<p></p><p><strong>' . $user_count . ' Accounts</strong> ' . vars('in_category') . '</p>';

        echo '<table class="table table-striped sortableTable" style="table-layout: fixed;">';

        $table_headers = ['text', 'text', 'dates', 'dates']; // maybe add 'text']; later for school column
        tableSorter($table_headers);

        //echo '<thead><tr><th class="sortable">' . vars('name') . '</th><th class="sortable">' . vars('comment') . '</th><th class="sortable">' . vars('right_until') . '</th><th class="sortable">' . vars('last_active') . '</th><th class="w-50">' . vars('right_law') . '</th><th>' . vars('actions') . '</th></tr></thead>'; // maybe add school column later: '</th><th class="sortable">'.vars('school_id').
        echo '<thead><tr>
        <th class="sortable">' . vars('name') . '</th>
        <th class="sortable">' . vars('comment') . '</th>
        <th class="sortable">' . vars('right_until') . '</th>
        <th class="sortable">' . vars('last_active') . '</th>
        <th style="width: 40%;">' . vars('right_law') . '</th>  
        <th style="width: 20%;">' . vars('actions') . '</th>
        </tr></thead>';

        echo '<tbody>';
        while ($currentuser = $useroverview_req->fetch_assoc()) {
            $username = !empty($currentuser['lastname']) ? $currentuser['lastname'] . ', ' . $currentuser['firstname'] : $currentuser['contact_name'];
            $username = empty($username) ? $currentuser['username'] : $username;
            $currentuser_rights = $currentuser['rights'] != null ? explode(',', (string)$currentuser['rights']) : [];
            $myrightstring = '';
            $right_until = '-';
            if (!empty($currentuser['right_until'])) {
                $date = DateTime::createFromFormat('Y-m-d', $currentuser['right_until']);
                if ($date !== false) {
                    $right_until = $date->format('d.m.Y');
                }
            }
            foreach ($currentuser_rights as $myright) {
                if (array_key_exists($myright, $userright_cat)) {
                    $myrightstring = empty($myrightstring) ? $userright_cat[$myright] : $myrightstring . ', ' . $userright_cat[$myright];
                }
            }

            echo '<tr>';
            echo '<td>' . $username . '</td>';
            echo '<td>' . $currentuser['comment'] . '</td>';
            echo '<td>' . $right_until . '</td>';
            echo '<td>' . date('d.m.Y', $currentuser['last_active']) . '</td>';
            //        echo '<td>' . $currentuser['school'] . '</td>'; // maybe implement this later
            echo '<td class="text-break col-3">' . $myrightstring . '</td>';
            //echo '<td>';
            //echo '<a href="' . $url_lang . $file_url . $view . '/edit/' . $currentuser['id'] . '" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit') . '</a>';
            //echo '<a href="' . $url_lang . $file_url . $view . '/del/' . $currentuser['id'] . '" class="btn btn-danger" role="button"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . '</a>';
            //echo '</td>';
            echo '<td class="text-nowrap">';
            echo '<div class="d-flex gap-2 w-100">';
            echo '<a href="' . $url_lang . $file_url . $view . '/edit/' . $currentuser['id'] . '" class="btn btn-primary btn-sm flex-grow-1" role="button"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit') . '</a>';
            echo '<a href="' . $url_lang . $file_url . $view . '/del/' . $currentuser['id'] . '" class="btn btn-danger btn-sm flex-grow-1" role="button"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . '</a>';
            echo '</div>';
            echo '</td>';
            echo '</tr>';
        }
        echo '</tbody>';
        echo '</table>';

        echo $pagination;


        require_once($url_ftp . 'templates/bottom.php');
    }

    /**
     * @param array<string, array<string,string|int>> $request
     * @param string|int $view
     * @return void
     */
    public function renderCheckUserForm(array $request, string|int $view): void
    {
        $url_lang = $this->url_lang;
        $file_url = $this->file_url;

        $validate_email = function ($value) {
            if (!valid_email($value)) {
                return vars('valid_email');
            }
            return 0;
        };

        $validate_matrikel = function ($value) {
            if (strlen((string)$value) != 7) {
                return vars('error_matrikelnummer_invalid');
            }
            return 0;
        };

        $search_user_form = new PolyForm();
        echo content(21);
        echo '<h2>' . vars('check_user') . '</h2>';
        $search_user_form->initialize($url_lang . 'Administration/User/' . $view . '/check-user/details', 'submit', 'post');
        $search_user_form->add((new FormField('email'))->setDefaultValue($request['post']['email'] ?? '')->setValidation($validate_email)->setRequired(false));
        $search_user_form->add((new FormField('matrikel'))->setDefaultValue($request['post']['matrikel'] ?? '')->setValidation($validate_matrikel)->setRequired(false));
        $search_user_form->transact(vars('search'), $url_lang . $file_url . $view);
    }

    /**
     * @param array<int,array<int|string, mixed>> $info
     * @return void
     */
    public function renderUserLdapDetails(array $info): void
    {
        $url_lang = $this->url_lang;
        $file_url = $this->file_url;
        global $url_ftp;
        require_once($url_ftp . 'templates/top.php');
        echo content(21);
        echo '<h2>' . vars('check_user') . '</h2>';

        echo '<table class="table table-bordered">';
        echo '<tr><th>Attribute</th><th>Value</th></tr>';
        foreach ($info[0] as $key => $value) {
            if (!is_int($key)) {
                echo '<tr><td>' . $key . '</td><td>';
                if (is_array($value)) {
                    foreach ($value as $key1 => $value1) {
                        if (is_int($key1)) {
                            echo $value1 . '<br />';
                        }
                    }
                } else {
                    echo $value;
                }
                echo '</td></tr>';
            }
        }
        echo '</table>';

        echo '<a href="' . $url_lang . $file_url . '" class="btn btn-secondary">' . vars('back') . '</a>';

        require_once($url_ftp . 'templates/bottom.php');
    }

    /**
     * @param array<string|int, mixed> $user
     * @param PolyForm $form
     * @param string $urlLang
     * @param string $fileUrl
     * @param string|int $view
     * @return void
     */
    public function renderDeleteConfirmation(array $user, PolyForm $form, string $urlLang, string $fileUrl, string|int $view): void
    {
        echo content(21);
        echo '<h2>' . vars('delete_user') . '</h2>';
        echo '<p>' . vars('should_user_rights') . ' ' . htmlspecialchars((string) $user['lastname']) . ', ' . htmlspecialchars((string) $user['firstname']) . ' ' . vars('be_deleted') . '?</p>';

        $form->transact(vars('Löschen'), $urlLang . $fileUrl . $view);
    }

    /**
     * @param array<string, callable> $formConfig
     * @param string|int $views
     * @param string $url_lang
     * @param string $file_url
     * @return PolyForm
     */
    public function renderAddUserEmailForm(array $formConfig, string|int $views, string $url_lang, string $file_url): PolyForm
    {
        $form = new PolyForm();
        $form->initialize($url_lang . $file_url . $views . '/add', 'added', 'post');

        echo content(21);
        echo '<h2 class="mb-3">' . vars('create_user') . '</h2><br>';

        $form->add((new FormField('email'))
            ->setRequired(true)
            ->setValidation($formConfig['email_validation'])
            ->setSize('col-4'));

        // This hidden input is REQUIRED to persist step marker
        $form->input_hidden('added', 'true');

        $form->transact(vars('search'), $url_lang . $file_url . $views);

        return $form;
    }

    /**
     * @param array<string, callable> $formConfig
     * @param array<int|string, array<int|string, mixed>|scalar> $ldap
     * @param array<string, string|int> $post
     * @param array<int|string, string> $lst
     * @param array<int|string, float|int|string|null> $lst_lrztoid
     * @param array<int|string, scalar|null> $school_options
     * @param array<int|string, string> $userright_array
     * @param array<int, string> $userright_cat
     * @param array<int|string, array<string, array<int|string, string>|float|int|string|null>> $buendel_study_programs
     * @param array<int|string, mixed> $userdata
     * @param string|int $views
     * @param string $url_lang
     * @param string $file_url
     * @return PolyForm
     */
    public function renderAddUserDetailsForm(
        array $formConfig,
        array $ldap,
        array $post,
        array $lst,
        array $lst_lrztoid,
        array $school_options,
        array $userright_array,
        array $userright_cat,
        array $buendel_study_programs,
        array $userdata,
        string|int $views,
        string $url_lang,
        string $file_url
    ): PolyForm {
        $form = new PolyForm();
        $form->initialize($url_lang . $file_url . $views . '/add', 'added_pt2', 'post');

        $org = $ldap['imorgzug'][0] ?? '';
        $lrz = $ldap['uid'][0] ?? '';

        echo content(21);
        echo '<h2 class="mb-3">' . vars('create_user') . '</h2>';

        //hidden inputs to persist previous step values
        $form->input_hidden('added_pt2', 'true');
        $form->input_hidden('email', $post['email']);
        $form->input_hidden('lrz', $lrz);
        $form->input_hidden('org', $org);

        $form->input_fixed(vars('name'), ($ldap['imvorname'][0] ?? '') . ' ' . ($ldap['sn'][0] ?? ''));
        $form->input_fixed(vars('org_id'), $lrz);

        $emails = array_filter((array)$ldap['imemailadressen'], fn ($e) => valid_email($e));
        $emailOptions = [];
        foreach ($emails as $email) {
            $emailOptions[$email] = $email;
        }

        $form->add((new Select('contact_mail', $emailOptions))
            ->setRequired(true)
            ->setDefaultValue($post['contact_mail'] ?? array_key_first($emailOptions))
            ->setValidation($formConfig['email_validation']));

        $form->textarea('comment', $post['comment'] ?? '');
        $form->input('phone', $post['phone'] ?? '');
        $form->input('name', $post['name'] ?? '');

        // Show Chair Data Section
        echo '<h2 class="mt-4">' . vars('chair_data') . '</h2>';
        echo '<p>' . vars('org_TUMonline') . ': ' . htmlspecialchars((string) $org) . '</p>';

        // Ensure org exists in the list
        if (!isset($lst_lrztoid[$org])) {
            $lst_lrztoid[$org] = 0;
        }

        $form->select('opt_org', $lst, $lst_lrztoid[$org] ?? 0, null, 'col-sm-4');
        $form->select('add_org', $lst, $post['add_org'] ?? '', null, 'col-sm-4');

        echo '<h2>' . vars('right_law') . '</h2>';

        $form->add((new DateInput('right_until'))->setValidation($formConfig['date_validation'])->setRequired(false));
        $form->input_fixed(vars('user_type') . ' (TUMonline)', $ldap['imaffiliationprim'][0] ?? '');

        $form->optional_section(
            'new_user_type',
            [(new \MultiCheckbox('schools', $school_options))
                ->setTitle(vars('school'))
                ->setHelpText(vars('user_konion_school_help_text'))
                ->setDefaultValue((array)($post['schools'] ?? []))
                ->setRequired(true)
                ->setValidation(fn ($val) => empty($val) ? vars('select_one') : 0)],
            $userright_array,
            $post['new_user_type'] ?? '',
            ['4.5','5'],
            true,
            null,
            false,
            true
        );

        if ($userdata['user_type'] > 4) {
            $form->checkbox('requserright', array_map('vars', $userright_cat), $post['requserright'] ?? []);
        }

        // Study responsible section
        echo '<div class="row mb-3 align-items-center">';
        echo '<label for="study_responsible" class="col-md-3 col-form-label text-end">' . vars('study_responsible') . '</label>';
        echo '<div class="col-md-6">';
        foreach ($buendel_study_programs as $bundleId => $info) {
            echo '<div class="form-check">';
            echo '<input type="checkbox" class="form-check-input" name="buendel[]" value="' . $bundleId . '" id="buendel_' . $bundleId . '">';
            $title = (isset($info['buendel_title']) && is_string($info['buendel_title'])) ? $info['buendel_title'] : '';
            echo '<label class="form-check-label" for="buendel_' . $bundleId . '">' . $title . '</label>';
            echo '</div>';
            echo '<div class="programs" style="margin-left: 20px;">';
            foreach ((array)$info['study_programs'] as $pid => $pname) {
                $checked = in_array($pid, (array)($post['study_responsible'] ?? [])) ? 'checked' : '';
                echo '<div class="form-check">';
                echo '<input type="checkbox" class="form-check-input" name="study_responsible[]" value="' . $pid . '" ' . $checked . '>';
                echo '<label class="form-check-label">' . $pname . '</label>';
                echo '</div>';
            }
            echo '</div>';
        }
        echo '</div></div>';

        $form->transact(vars('create_user'), $url_lang . $file_url . $views);

        return $form;
    }

    /**
     * Renders the edit user form.
     *
     * @param PolyForm $edit_user_form The form object for editing user details.
     * @param array<string, mixed> $userData The user data to be edited.
     * @param int|string $lstId The ID of the organization.
     * @param array<int, array<string, mixed>> $orgData Additional organization data.
     * @param array<int, string> $userRights The user rights assigned to the user.
     * @param array<int, string> $userStudyResponsible Study programs the user is responsible for.
     * @param array<string|int, string> $userMails Available email options for the user.
     * @param list<float|int|string|null> $assignedSchoolIds IDs of schools assigned to the user.
     * @param string $rightUntilFormatted Formatted date for the "right until" field.
     * @param callable $validate_contact_email Validation function for contact email.
     * @param callable $validate_right_until Validation function for the "right until" field.
     * @param array<int|string, string> $lst List of organizations.
     * @param array<int|string, scalar|null> $school_options Available school options.
     * @param array<int|string, string> $userright_array Array of user rights.
     * @param array<int, string> $userright_cat Categories of user rights.
     * @param array<int|string, array<string, array<int|string, string>|float|int|string|null>> $buendel_study_programs Study programs grouped by bundles.
     * @param int $userType The type of user (e.g., admin, regular user).
     * @param int|string $views The current view identifier.
     * @param string $url_lang The base URL for language-specific links.
     * @param string $file_url The base URL for file-specific links.
     * @return void
     */
    public function renderEditUserForm(
        PolyForm $edit_user_form,
        array $userData,
        int|string $lstId,
        array $orgData,
        array $userRights,
        array $userStudyResponsible,
        array $userMails,
        array $assignedSchoolIds,
        string $rightUntilFormatted,
        callable $validate_contact_email,
        callable $validate_right_until,
        array $lst,
        array $school_options,
        array $userright_array,
        array|null $userright_cat,
        array $buendel_study_programs,
        int $userType,
        int|string $views,
        string $url_lang,
        string $file_url
    ): void {
        global $url_ftp;
        require_once($url_ftp . 'templates/top.php');
        echo content(21);

        echo '<h2>' . vars('user') . '</h2>';

        $edit_user_form->initialize($url_lang . $file_url . $views . '/edit/' . $userData['id'], 'edited', 'post');
        $edit_user_form->input_fixed(vars('name'), $userData['firstname'] . ' ' . $userData['lastname']);
        $edit_user_form->input_fixed(vars('username'), $userData['username']);
        $edit_user_form->input('name', $userData['contact_name'], null, null, null, null, vars('angezeigter'));
        $edit_user_form->textarea('comment', $userData['comment']);

        // Email selection
        $edit_user_form->add(
            (new Select('contact_mail', $userMails, false))
                ->setDefaultValue($userData['contact_mail'] ?? '')
                ->setValidation($validate_contact_email)
                ->setRequired(true)
        );

        $edit_user_form->input('phone', $userData['contact_phone']);

        echo '<h2>' . vars('chair_data') . '</h2>';
        $edit_user_form->select('opt_org', $lst, $lstId, null, 'col-sm-4', vars('opt_org_hint'));

        $dellst = $lst;
        $dellst[0] = '---LÖSCHEN---';

        // Add additional organization fields
        foreach ($orgData as $addorg) {
            $edit_user_form->select(
                'add_org_' . $addorg['id'],
                $dellst,
                $addorg['org'],
                null,
                'col-sm-4',
                vars('add_org_hint'),
                vars('add_org')
            );
        }

        $edit_user_form->select('add_org_new', $lst);

        echo '<h2>' . vars('right_law') . '</h2>';

        // Right until date field
        $edit_user_form->add(
            (new DateInput('right_until'))
                ->setDefaultValue($rightUntilFormatted)
                ->setRequired(false)
                ->setValidation($validate_right_until)
        );

        if (isset($request['post'])) {
            $assignedSchoolIds_val = isset($request['post']['schools'])
                ? (array) $request['post']['schools']
                : [];
        } else {
            $assignedSchoolIds_val = $assignedSchoolIds;
        }

        // User type selection with conditional school selection
        $edit_user_form->optional_section(
            'new_user_type',
            [(new MultiCheckbox('schools', $school_options))
                ->setTitle(vars('school'))
                ->setHelpText(vars('user_konion_school_help_text'))
                ->setDefaultValue($assignedSchoolIds_val)
                ->setRequired(true) // Make the checkbox required
            ],
            $userright_array,
            $userData['user_type'],
            ['4.5','5'],
            true,
            null,
            false,
            true
        );

        // User rights checkboxes (only for admin users)
        if ($userType > 4) {
            $translated_userright_cat = is_array($userright_cat) ? array_map('vars', $userright_cat) : vars($userright_cat);
            asort($translated_userright_cat);
            $edit_user_form->checkbox('requserright', $translated_userright_cat, $userRights);
            echo '<hr/>';
        }

        // Study responsible section
        echo '<div class="row mb-3 align-items-center">';
        echo '<label for="study_responsible" class="col-md-3 col-form-label text-end is-invalid">' . vars('study_responsible') . '</label>';
        echo '<div class="col-md-6">';
        foreach ($buendel_study_programs as $buendel_id => $buendel_info) {
            $programs = $buendel_info["study_programs"];

            // Check if any program in this bundle is selected
            $anyProgramSelected = false;
            if (is_array($programs)) {
                foreach (array_keys($programs) as $program_id) {
                    if (in_array($program_id, $userStudyResponsible)) {
                        $anyProgramSelected = true;
                        break;
                    }
                }
            }

            // Buendel checkbox
            echo '<div class="form-check">';
            echo '<input class="form-check-input buendel-checkbox" type="checkbox" value="' .
                htmlspecialchars((string)$buendel_id) . '" id="buendel_' . htmlspecialchars((string)$buendel_id) .
                '" name="buendel[]"' . ($anyProgramSelected ? ' checked' : '') . '>';
            $info = is_string($buendel_info["buendel_title"]) ? $buendel_info["buendel_title"] : '';
            echo '<label class="form-check-label" for="buendel_' . htmlspecialchars((string)$buendel_id) . '">' .
                htmlspecialchars((string)$info) . '</label>';
            echo '</div>';

            // Programs under a buendel
            $displayStyle = $anyProgramSelected ? '' : 'display:none;';
            echo '<div class="programs" id="programs_' . htmlspecialchars((string)$buendel_id) .
                '" style="margin-left: 20px; ' . $displayStyle . '">';
            if (is_array($programs)) {
                foreach ($programs as $program_id => $program_name) {
                    $checked = in_array($program_id, $userStudyResponsible) ? 'checked' : '';
                    echo '<div class="form-check">';
                    echo '<input class="form-check-input program-checkbox" name="study_responsible[]" type="checkbox" value="' .
                        htmlspecialchars((string)$program_id) . '" id="study_responsible_' .
                        htmlspecialchars((string)$program_id) . '" ' . $checked . '>';
                    echo '<label class="form-check-label" for="study_responsible_' .
                        htmlspecialchars((string)$program_id) . '">' . htmlspecialchars((string)$program_name) . '</label>';
                    echo '</div>';
                }
            }
            echo '</div>';
        }

        echo '</div>';
        echo '</div>';

        $edit_user_form->transact(vars('edit_user'), $url_lang . $file_url . $views);
    }


    /**
     * @param array<int, array<string, string>> $activeUserslList
     * @param array<int|string, scalar|null> $schools_list
     * @param array<int|string, string> $studyPrograms
     * @param array<int|string, string> $chairs
     * @param array<int, string> $modules
     * @param array<int|string, string> $all_userright_array
     * @param callable $getValuesByIdsAsString
     * @param string $pagination
     */
    public function renderUserslList(array $activeUserslList, array $schools_list, array $studyPrograms, array $chairs, array $modules, array $all_userright_array, callable $getValuesByIdsAsString, string $pagination): void
    {
        global $url_ftp;
        require_once($url_ftp . 'templates/top.php');

        echo content(22);

        echo '<a href="' . $this->url_lang . $this->file_url . '" class="btn btn-secondary" role="button">' . vars('back') . '</a>  ';
        echo '<a href="' . $this->url_lang . $this->file_url . 'overview/export" class="btn btn-primary" role="button">
            <span class="glyphicon glyphicon-save-file" aria-hidden="true"></span> ' . vars('export') . '</a> ';

        echo '<table class="table table-striped sortableTable">';

        $table_headers = ["text", "text", "text", "text", "text", "text", "text"];
        tableSorter($table_headers);

        echo '<thead>
        <tr>
            <th class="sortable">User</th>
            <th class="sortable">'.vars('lehrstuhl').'</th>
            <th class="sortable">User Level</th>
            <th class="sortable"> Schools </th>
            <th class="sortable">Modules</th>
            <th class="sortable">Study Programs</th>
            <th class="sortable">Last Active</th>
        </tr>
    </thead>';

        echo '<tbody>';

        // Normalize single-entry input to array of entries
        if (array_keys($activeUserslList) !== range(0, count($activeUserslList) - 1)) {
            $activeUserslList = [$activeUserslList];
        }

        foreach ($activeUserslList as $lst) {
            $lastname = is_string($lst['lastname'] ?? null) ? $lst['lastname'] : '';
            $firstname = is_string($lst['firstname'] ?? null) ? $lst['firstname'] : '';
            $name = $lastname !== '' ? $lastname . ', ' . $firstname : '';
            $chair = $lst['orgs'] ?? '';
            $level = $lst['user_type'] ?? '';
            $schools = $lst['school_ids'] ?? '';
            $module = $lst['rights'] ?? '';
            $studyprogram = $lst['study_responsible'] ?? '';
            $last_active = $lst['last_active'] ?? '';
            echo '<tr>';
            echo '<td>' . htmlspecialchars_decode($name) . '</td>';
            echo '<td>' . htmlspecialchars_decode($getValuesByIdsAsString($chairs, $chair) ?? '') . '</td>';
            $val = $all_userright_array[is_scalar($level) ? (string)$level : 2] ?? $all_userright_array[2];
            echo '<td>' . htmlspecialchars_decode((string)$val) . '</td>';
            echo '<td>' . htmlspecialchars_decode($getValuesByIdsAsString($schools_list, $schools) ?? '') . '</td>';
            echo '<td>' . htmlspecialchars_decode($getValuesByIdsAsString($modules, $module) ?? '') . '</td>';
            echo '<td>' . htmlspecialchars_decode($getValuesByIdsAsString($studyPrograms, $studyprogram) ?? '') . '</td>';
            echo '<td>' . date('d.m.Y', ((int)$last_active)) . '</td>';
            echo '</tr>';
        }

        echo $pagination;

        echo '</tbody></table>';

        require_once($url_ftp . 'templates/bottom.php');
    }


}
