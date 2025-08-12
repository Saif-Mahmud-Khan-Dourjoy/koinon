<?php

namespace koinon\thesis_offer\view;

use Form;
use PolyForm;
use DateTime;
use PHPMailer\PHPMailer\Exception;
use InputValidation;
use FormField;
use TextArea;
use DateInput;
use Radio;
use Checkbox;
use CheckboxWithPreSelectedArray;

function safeFormatDate(?string $dateStr): string
{
    if (!$dateStr) {
        return 'N/A';
    }
    $ts = strtotime($dateStr);
    return $ts !== false ? date('d.m.Y', $ts) : 'Invalid date';
}

class ThesisOfferChairView
{
    public function renderHeader(): void
    {
        global $url_ftp;
        require_once($url_ftp . 'templates/top.php');
    }
    public function renderFooter(): void
    {
        global $url_ftp;
        require_once($url_ftp . 'templates/bottom.php');
    }


    public function renderTabs(string $show, string $url_lang, string $file_url, int $user_type): void
    {
        echo '<h1>' . vars('thesis_offer') . '</h1>';

        echo '<ul class="nav nav-tabs" role="tablist">';
        echo '<li class="nav-item"><a class="nav-link' . ($show == 'search' ? ' active' : '') . ' amenu" href="' . $url_lang . $file_url . '?show=search">' . vars('search') . '</a></li>';

        if ($user_type > 1) {
            echo '<li class="nav-item"><a class="nav-link' . ($show == 'applications' ? ' active' : '') . ' amenu" href="' . $url_lang . $file_url . '?show=applications">' . vars('applications') . '</a></li>';
            echo '<li class="nav-item"><a class="nav-link' . ($show == 'changelog' ? ' active' : '') . ' amenu" href="' . $url_lang . $file_url . '?show=changelog">' . vars('change_log') . '</a></li>';
            echo '<li class="nav-item"><a class="nav-link' . ($show == 'statistics' ? ' active' : '') . ' amenu" href="' . $url_lang . $file_url . '?show=statistics">' . vars('statistics') . '</a></li>';
            echo '<li class="nav-item"><a class="nav-link' . ($show == 'closed_offers' ? ' active' : '') . ' amenu" href="' . $url_lang . $file_url . '?show=closed_offers">' . vars('closed_offers') . '</a></li>';
        }

        echo '</ul>';
        echo '</br>';
    }
    /**
     * @param string[] $arr_chair
     * @param string[] $arr_dept
     * @param string[] $d_arr
     *
     * */

    public function renderSearchForm(string $url_lang, string $file_url, array $arr_chair, array $arr_dept, array $d_arr, int $user_type): void
    {
        // Get submitted values or set to empty strings
        $search_value = htmlspecialchars($_POST['search'] ?? '', ENT_QUOTES);
        $start_date_value = $_POST['start_date'] ?? '';
        $end_date_value = $_POST['end_date'] ?? '';
        $chair_value = $_POST['chair'] ?? 0;
        $department_value = $_POST['department'] ?? 0;
        $degree_type_values = $_POST['degree_type'] ?? [];

        $abver = new Form();
        $abver->initialize($url_lang . $file_url, 'search');
        $abver->input('search', $search_value);
        $abver->input_date('start_date', $start_date_value, null, null, null, vars('start_date_hlptxt'));
        $abver->input_date('end_date', $end_date_value, null, null, null, vars('end_date_hlptxt'));

        if ($user_type != 2) { // chair/employees will not see 'chair' and 'department' filters
            $abver->select('chair', $arr_chair, $chair_value);
            $abver->select('department', $arr_dept, $department_value);
        }

        // Keeping degree type for students to avoid conflicts with offer type
        $abver->checkbox('degree_type', $d_arr, $degree_type_values);
        $abver->transact(vars('search'));

        // Only chairs or higher can manage offers
        if ($user_type > 1) {
            echo ' <a href="' . $url_lang . $file_url . 'new/" class="btn btn-primary" role="button">
                <span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('create_offer') . '</a>';
            echo ' <a href="' . $url_lang . $file_url . 'Export/" class="btn btn-primary" role="button">
                <span class="glyphicon glyphicon-save-file" aria-hidden="true"></span> ' . vars('export') . '</a>';
        }
    }


    /**
     * @param array<int, array{
     *   id: int,
     *   title: string,
     *   degree: string,
     *   applications: int,
     *   valid_until: string,
     *   status: int,
     *   chair: string,
     *   department: string,
     *   username: string
     * }> $offers
     * @param string[] $status
     * @param array{
     *   already_applied?: array<int, bool>
     * } $userdata
     *
     * @throws Exception
     */
    public function renderTable(array $offers, string $url_lang, string $file_url, int $user_type, array $status, array $userdata): void
    {

        echo '<table class="table table-striped sortableTable">';
        echo '<thead><tr>
        <th>' . vars('title') . '</th>
        <th>' . vars('status') . '</th>
        <th>' . vars('supervisor') . '</th>
        <th>' . vars('right_until') . '</th>
        <th>' . vars('degree_type') . '</th>';

        if ($user_type != 2) {
            echo '<th>' . vars('chair') . '</th><th>Department</th>';
        }

        if ($user_type > 1) {
            echo '<th>' . vars('applications') . '</th><th>' . vars('actions') . '</th>';
        }

        echo '</tr></thead><tbody>';

        if (empty($offers)) {
            $colspan = ($user_type > 1) ? 9 : 7;
            echo '<tr><td colspan="' . $colspan . '">No results found.</td></tr>';
        } else {
            foreach ($offers as $offer) {
                echo '<tr>';
                echo '<td>' . $offer['title'] . '</td>';

                $current_date = new DateTime('now');
                $end_date = new DateTime($offer['valid_until']);
                $deadline_date = clone $end_date;
                $deadline_date->modify('-2 weeks');

                // Fixed status display with fallback value
                if ($current_date >= $deadline_date) {
                    echo '<td>' . ($status[$offer['status']] ?? 'Unknown Status') . ' - <span style="color:red">' . vars('deadline_approaching') . '</span></td>';
                } else {
                    echo '<td>' . ($status[$offer['status']] ?? 'Unknown Status') . '</td>';
                }

                // Fixed: Passed from Controller instead of querying in the View
                echo '<td>' . $offer['username'] . '</td>';
                echo '<td>' . $offer['valid_until'] . '</td>';
                echo '<td>' . $offer['degree'] . '</td>';

                if ($user_type != 2) {
                    echo '<td>' . $offer['chair'] . '</td>';
                    echo '<td>' . $offer['department'] . '</td>';
                }

                if ($user_type > 1) {
                    echo '<td>' . $offer['applications'] . '</td>';
                    echo '<td>
                    <div class="btn-group">
                        <button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                          <span class="caret"></span> ' . vars('aktion') . '
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="' . $url_lang . $file_url . 'details/' . $offer['id'] . '" style="display:block;">
                                <span class="glyphicon glyphicon-info-sign"></span> ' . vars('details') . '</a></li>
                            <li><a class="dropdown-item" href="' . $url_lang . $file_url . 'edit/' . $offer['id'] . '" style="display:block;">
                                <span class="glyphicon glyphicon-edit"></span> ' . vars('edit') . '</a></li>
                            <li><a class="dropdown-item" href="' . $url_lang . $file_url . 'delete/' . $offer['id'] . '" style="display:block;">
                                <span class="glyphicon glyphicon-trash"></span> ' . vars('delete') . '</a></li>
                        </ul>
                    </div>
                  </td>';
                }

                echo '</tr>';
            }
        }

        echo '</tbody></table>';
    }


    /**
     * @param array<string, mixed> $offerDetails
     * @param string[] $degreeNames
     * @param string[] $sdgNames
     * @param string $urlLang
     * @param string $fileUrl
     */
    public function renderDetails(
        array $offerDetails,
        array $degreeNames,
        array $sdgNames,
        string $urlLang,
        string $fileUrl
    ): void { // Details page

        $timestampCreated = strtotime((string) $offerDetails['date_created']);
        $newDateCreated = $timestampCreated !== false ? date("d.m.Y", $timestampCreated) : 'Invalid date';

        $timestampValidUntil = strtotime((string) $offerDetails['valid_until']);
        $newDateValidUntil = $timestampValidUntil !== false ? date("d.m.Y", $timestampValidUntil) : 'Invalid date';
        $degreeNamesString = !empty($degreeNames) ? implode(', ', $degreeNames) : vars('N/A');
        $sdgNamesString = !empty($sdgNames) ? implode(', ', $sdgNames) : vars('N/A');

        $action = isset($_GET['action']) ? trim((string) $_GET['action']) : '';
        $viewMode = match($action) {
            'switch' => 'switch',
            'preview' => 'preview',
            default => 'default',
        };

        if ($viewMode === 'switch') {
            //chair preview
            echo '<div class="row">';
            echo '<div class="col-sm-9">';
            if ($offerDetails['active'] == 0) {
                echo '<h2>[ ' . vars('deleted') . ' ]</h2>';
            }
            echo '<h1>' . $offerDetails['title'] . '</h1>';
            echo '<hr>';
            echo '<p><b>'.vars('degree_type') .'</b>: '.$degreeNamesString;
            echo '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
            echo '<b>'.vars('chair') .'</b>: '.html_entity_decode((string) $offerDetails['chair_name']);
            echo '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
            echo '<b>'.vars('department') .'</b>: '.html_entity_decode((string) $offerDetails['dept_title']).'</p>';

            echo '<p><b>'.vars('date_created') .'</b>: '.$newDateCreated;
            echo '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
            echo '<b>'.vars('valid_until') .'</b>: '.$newDateValidUntil.'</p>';

            echo '<p><b>'.vars('created_by2') .'</b>: '.getFullNameByUserId($offerDetails['created_by']).'</p>';

            echo '<hr>';


            echo '<h4>' . vars('description') . '</h4>';
            echo '<p>'. html_entity_decode((string)$offerDetails['description']). '</p>';

            if ($offerDetails['requirements'] != '') {
                echo '<h4>' . vars('requirements') . '</h4>';
                echo '<p>'. html_entity_decode((string)$offerDetails['requirements']) . '</p>';
            }
            echo '<hr>';
            if ($sdgNamesString != 'N/A') {
                echo '<p><b>'.vars('SDG') .'</b>: '.$sdgNamesString.'</p>';
                echo '<hr>';
            }
            if ($offerDetails['reference'] != '') {
                echo '<p><b>'.vars('reference') .'</b>: '.html_entity_decode((string)$offerDetails['reference']).'</p>';
            }
            if ($offerDetails['extern_url'] != '') {
                echo '<p><b>'.vars('extern_url') .'</b>: <a>'.$offerDetails['extern_url'].'<a></p>';
            }

            echo '<p><a class="btn btn-secondary me-2" role="button" href="' . $urlLang . $fileUrl . '"> ' . vars('back') . '</a>';
            echo '<a class="btn btn-primary me-2" role="button" href="' . $urlLang . $fileUrl .'details/'.$offerDetails['id']. '"><span class ="glyphicon glyphicon-refresh" aria-hidden="true"> </span>' . vars(' Switch View [DEMO]') . '</a>';
            echo '<a class="btn btn-primary" role="button" href="' . $urlLang . $fileUrl .'details/'.$offerDetails['id']. '?action=preview"><span class ="glyphicon glyphicon-eye-open" aria-hidden="true"> </span>' . vars(' Preview as Student [DEMO]') . '</p></a>';
            echo '</div>';

            //separate side div
            $this->renderContactDiv(html_entity_decode((string)$offerDetails['contact']));

        } elseif ($viewMode === 'preview') {
            //student preview
            echo '<div class="row">';
            echo '<div class="col-sm-9">';

            if ($offerDetails['active'] == 0) {
                echo '<h2>[ ' . vars('deleted') . ' ]</h2>';
            }
            echo '<p><mark><span class ="glyphicon glyphicon-eye-open" aria-hidden="true"> </span> Student\'s View</mark></p>';

            echo '<h1>' . $offerDetails['title'] . '</h1>';
            echo '<hr>';
            echo '<p><b>'.vars('degree_type') .'</b>: '.$degreeNamesString;
            echo '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
            echo '<b>'.vars('chair') .'</b>: '.html_entity_decode((string) $offerDetails['chair_name']);
            echo '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
            echo '<b>'.vars('department') .'</b>: '.html_entity_decode((string) $offerDetails['dept_title']).'</p>';

            echo '<p><b>'.vars('date_created') .'</b>: '.$newDateCreated;
            echo '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
            echo '<b>'.vars('valid_until') .'</b>: '.$newDateValidUntil.'</p>';

            echo '<hr>';

            echo '<h4>' . vars('description') . '</h4>';
            echo '<p>'. html_entity_decode((string)$offerDetails['description']). '</p>';

            if ($offerDetails['requirements'] != '') {
                echo '<h4>' . vars('requirements') . '</h4>';
                echo '<p>'. html_entity_decode((string)$offerDetails['requirements']) . '</p>';
            }
            echo '<hr>';
            if ($sdgNamesString != 'N/A') {
                echo '<p><b>'.vars('SDG') .'</b>: '.$sdgNamesString.'</p>';
                echo '<hr>';
            }
            if ($offerDetails['reference'] != '') {
                echo '<p><b>'.vars('reference') .'</b>: '.html_entity_decode((string)$offerDetails['reference']).'</p>';
            }
            if ($offerDetails['extern_url'] != '') {
                echo '<p><b>'.vars('extern_url') .'</b>: <a>'.$offerDetails['extern_url'].'<a></p>';
            }

            echo '<p><a class="btn btn-secondary me-2" role="button" href="' . $urlLang . $fileUrl . '"> ' . vars('back') . '</a>';
            echo '<a class="btn btn-primary me-2" role="button" href="' . $urlLang . $fileUrl .'details/'.$offerDetails['id']. '"><span class ="glyphicon glyphicon-refresh" aria-hidden="true"> </span>' . vars(' Switch View [DEMO]') . '</a>';
            echo '<a class="btn btn-primary" role="button" href="' . $urlLang . $fileUrl .'details/'.$offerDetails['id']. '?action=switch"><span class ="glyphicon glyphicon-eye-open" aria-hidden="true"> </span>' . vars(' Back to Chair View [DEMO]') . '</p></a>';
            echo '</div>';
            //separate side div
            $this->renderContactDiv(html_entity_decode((string)$offerDetails['contact']));

        } else { //renders current/default details layout
            echo '<h1>' . vars('thesis_offer') . '</h1>';
            if ($offerDetails['active'] == 0) {
                echo '<h2>[ ' . vars('deleted') . ' ]</h2>';
            }

            echo '<table class="table" style="width: 75%">';
            echo '<tr><td>' . vars('title') . '</td><td>' . $offerDetails['title'] . '</td></tr>';
            echo '<tr><td>' . vars('degree_type') . '</td><td>' . $degreeNamesString . '</td></tr>';
            echo '<tr><td>' . vars('created_by2') . '</td><td>' . getFullNameByUserId($offerDetails['created_by']) . '</td></tr>';
            echo '<tr><td>' . vars('chair') . '</td><td>' . html_entity_decode((string)$offerDetails['chair_name']) . '</td></tr>';
            echo '<tr><td>' . vars('department') . '</td><td>' . $offerDetails['dept_title'] . '</td></tr>';
            echo '<tr><td>' . vars('date_created') . '</td><td>' . $newDateCreated . '</td></tr>';
            echo '<tr><td>' . vars('valid_until') . '</td><td>' . $newDateValidUntil . '</td></tr>';
            echo '<tr><td>' . vars('contact') . '</td><td>' . $offerDetails['contact'] . '</td></tr>';
            echo '<tr><td>' . vars('description') . '</td><td>' . $offerDetails['description'] . '</td></tr>';
            echo '<tr><td>' . vars('requirements') . '</td><td>' . $offerDetails['requirements'] . '</td></tr>';
            echo '<tr><td>' . vars('reference') . '</td><td>' . html_entity_decode((string)$offerDetails['reference']) . '</td></tr>';
            echo '<tr><td>' . vars('extern_url') . '</td><td>' . $offerDetails['extern_url'] . '</td></tr>';
            echo '<tr><td>' . vars('SDG') . '</td><td>' . $sdgNamesString . '</td></tr>';
            echo '</table>';

            echo '<p><a class="btn btn-secondary me-2" role="button" href="' . $urlLang . $fileUrl . '"> ' . vars('back') . '</a>';
            echo '<a class="btn btn-primary" role="button" href="' . $urlLang . $fileUrl . 'details/' . $offerDetails['id'] . '?action=switch"><span class ="glyphicon glyphicon-refresh" aria-hidden="true"> </span>' . vars(' Switch View [DEMO]') . '</p></a>';
        }
    }
    /**
     * @param array{
     *   email_validation: callable,
     *   text_field_validation: callable,
     *   text_area_validation: callable,
     *   text_area_req_validation: callable,
     *   text_area_ref_validation: callable,
     *   text_area_contact_validation: callable,
     *   text_field_extern_validation: callable,
     *   date_validation: callable,
     *   valid_until_validation: callable,
     *   yes_no: array<int|string, mixed>
     * } $formConfig
     * @param array{name: string} $chairName
     * @param array<int, string> $degreeOptions
     * @param array<int, string> $sdgOptions
     *
     *
     */
    public function renderCreateOfferForm(PolyForm $form, array $formConfig, array $chairName, array $degreeOptions, array $sdgOptions, string $url_lang, string $file_url): void // create new offer
    {
        global $config,$request;

        echo '<h1>' . vars('thesis_offer') . '</h1>';
        echo '<h2>' . implode('', $chairName) . '</h2></br>';
        echo '<h2>' . vars('create_offer') . '</h2><br>';

        $form->add((new InputValidation('email'))
            ->setRequired(true)
            ->setValidation($formConfig['email_validation'])
            ->setHelpText(vars('offer_email_desc'))
            ->setSize('col-3'));

        $form->add((new FormField('title'))
            ->setRequired(true)
            ->setValidation($formConfig['text_field_validation'])
            ->setHelpText(vars('required_field').vars('max_chars_textfield').'200')
            ->setSize('col-3'));

        $form->add((new Checkbox('degree_id[]', $degreeOptions))
            ->setDefaultValueCheckBox((array) ($request['post']['degree_id'] ?? []))
            ->setRequired(true));

        $form->add((new Radio('public', $formConfig['yes_no']))
            ->setRequired(true)
            ->setHelpText(vars('public_thesis'))
            ->setSize('col-3'));

        $form->add((new TextArea('contact'))
            ->setRequired(true)
            ->setValidation($formConfig['text_area_contact_validation'])
            ->setHelpText(vars('offers_contact_helptext'))
            ->setSize('col-3'));

        $form->add((new DateInput('date_created'))
            ->setValidation($formConfig['date_validation'])
            ->setHelpText(vars('effective_date_helptext'))
            ->setRequired(true)
            ->setSize('col-3'));

        $form->add((new DateInput('valid_until'))
            ->setValidation($formConfig['valid_until_validation'])
            ->setRequired(true)
            ->setSize('col-3')
            ->setHelpText(vars('end_date_helptext')));

        $form->add((new TextArea('description'))
            ->setRequired(true)
            ->setValidation($formConfig['text_area_validation'])
            ->setHelpText(vars('required_field').vars('max_chars_textfield').'2000')
            ->setSize('col-3'));

        $form->add((new TextArea('requirements'))
            ->setRequired(false)
            ->setValidation($formConfig['text_area_req_validation'])
            ->setHelpText('Optional. '.vars('max_chars_textfield').'1000')
            ->setSize('col-3'));

        $form->add((new TextArea('reference'))
            ->setRequired(false)
            ->setValidation($formConfig['text_area_ref_validation'])
            ->setHelpText('Optional. '.vars('max_chars_textfield').'500')
            ->setSize('col-3'));

        $form->add((new FormField('extern_url'))
            ->setRequired(false)
            ->setValidation($formConfig['text_field_extern_validation'])
            ->setHelpText('Optional. '.vars('extern_url_helptext'))
            ->setSize('col-3'));

        $form->add((new Radio('sdg_relevance', ['yes' => vars('Yes'), 'no' => vars('No')]))
            ->setDefaultValue($request['post']['sdg_relevance'] ?? 'no')
            ->setRequired(true)
            ->setSize('col-3')
            ->setHelpText(vars('sdg_relevant')));

        echo '<div id="sdg-section" style="display: none;">';
        $form->add(
            (new Checkbox('UN_SDG[]', $sdgOptions)) // Add [] to the field name
            ->setDefaultValueCheckBox((array)($request['post']['UN_SDG'] ?? [])) // Ensure array handling
            ->setRequired(false) // Only required when visible
            ->setSize('col-6')
        );
        echo '</div>';

        // Add JavaScript for toggling SDG section visibility
        $config['js'] .= "<script>
            document.querySelectorAll(\"input[name='sdg_relevance']\").forEach(radio => {
                radio.addEventListener(\"change\", (e) => {
                    const sdgSection = document.getElementById(\"sdg-section\");
                    if (e.target.value === \"yes\") {
                        sdgSection.style.display = \"block\";
                    } else {
                        sdgSection.style.display = \"none\";
                    }
                });
                // Initialize visibility on page load
                if (document.querySelector(\"input[name='sdg_relevance']:checked\").value === \"yes\") {
                    document.getElementById(\"sdg-section\").style.display = \"block\";
                }else {
                    document.getElementById(\"sdg-section\").style.display = \"none\"; 
                }
            });
        </script>";

        $form->transact(vars('create'), $url_lang . $file_url);
    }

    /**
     * @param int $offer_id
     * @param string $title
     * @param string $input
     * @param array<string, bool> $repair
     * @return void
     */
    public function renderApplicationHeader(int $offer_id, string $title, string $input = '', array $repair = []): void // Application
    {
        $this->renderHeader();
        echo '<h1>' . vars('applications_for') . ' "' . $title . '"</h1>';
        echo '<a class="btn btn-primary" role="button" href="' . $GLOBALS['url_lang'] . $GLOBALS['file_url'] . 'details/' . $offer_id . '">' . vars("Details") . '</a>';
        // Form for filtering by matrikel
        $filtrmatrikel = new Form();
        $filtrmatrikel->initialize($GLOBALS['url_lang'] . $GLOBALS['file_url'] . 'applications/' . $offer_id, 'search', 'get');
        //$error_class = $repair['matrikel'] ? 'is-invalid' : '';
        $filtrmatrikel->input('matrikel', $input, $repair['matrikel'] ?? false, null, null, vars('filterbymatrikelhelp'));
        $filtrmatrikel->transact(vars('filter'));
    }

    /**
     * @param int $offer_id
     * @param \mysqli_result|bool $applications
     */
    public function renderStudentsList(int $offer_id, \mysqli_result|bool $applications): void
    {
        echo '<table class="table"><thead><tr>
        <th>' . vars('student') . '</th>
        <th>' . vars('matrikel') . '</th>
        <th>' . vars('degree_type') . '</th>
        <th>' . vars('application_created') . '</th>
        <th style="text-align: center;">' . vars('actions') . '</th>
        </tr></thead>';

        // Normalize data to array form
        if ($applications instanceof \mysqli_result) {
            $applicationsData = $applications->fetch_all(MYSQLI_ASSOC);

        } else {
            $applicationsData = [];
        }

        foreach ($applicationsData as $applyreq) {
            $degree_array = [];
            foreach (str_split((string)$applyreq['degree_id']) as $val) {
                $degree_array[] = $val == 0 ? 'Bachelors' : ($val == 1 ? 'Masters' : vars('semesterarbeit'));
            }
            $degree = implode(", ", $degree_array);
            echo '<tr>
            <td>' . $applyreq['vorname'] . ' ' . $applyreq['name'] . '</td>
            <td>' . $applyreq['matrikel'] . '</td>
            <td>' . $degree . '</td>
            <td>' . $applyreq['application_created'] . '</td>
            <td>
                <div class="btn-group">
                    <a href="' . $GLOBALS['url_lang'] . $GLOBALS['file_url'] . 'confirm/' . $applyreq['id'] . '" class="btn btn-success"><span class="glyphicon glyphicon-ok" aria-hidden="true"></span></a>
                    <a href="' . $GLOBALS['url_lang'] . $GLOBALS['file_url'] . 'reject/' . $applyreq['id'] . '" class="btn btn-danger"><span class="glyphicon glyphicon-remove" aria-hidden="true"></span></a>
                    <a href="' . $GLOBALS['url_lang'] . $GLOBALS['file_url'] . 'contact/' . $applyreq['id'] . '" class="btn btn-primary"><span class="glyphicon glyphicon-envelope" aria-hidden="true"></span></a>
                </div>
            </td>
          </tr>';
        }
        echo '</table>';
        echo '<a class="btn btn-primary me-2" role="button" href="' . $GLOBALS['url_lang'] . $GLOBALS['file_url'] . 'reject_all/' . $offer_id . '"> ' . vars('reject_all') . '</a>';
        echo '<a class="btn btn-secondary" role="button" href="' . $GLOBALS['url_lang'] . $GLOBALS['file_url'] . '"> ' . vars('back') . '</a>';
        require_once($GLOBALS['url_ftp'] . 'templates/bottom.php');
    }


    /**
     * @param int $offer_id
     * @param string $title
     * @return void
     */
    public function renderNoApplicationsPage(int $offer_id, string $title): void // Application
    {
        $this->renderHeader();
        echo '<h1>' . vars('applications_for') . ' "' . $title . '"</h1>';
        echo '<p>' . vars('noone_applied') . '</p>';
        echo '<a class="btn btn-primary me-2" role="button" href="' . $GLOBALS['url_lang'] . $GLOBALS['file_url'] . 'details/' . $offer_id . '">' . vars("Details") . ' </a>';
        echo '<a class="btn btn-secondary" role="button" href="' . $GLOBALS['url_lang'] . $GLOBALS['file_url'] . '"> ' . vars('back') . '</a>';
        $this->renderFooter();
    }

    public function renderRejectAllConfirmation(int $offer_id): void // Reject All
    {
        $this->renderHeader();
        echo '<h1>' . vars('rej_offer') . '</h1>';
        echo '<h2>' . vars('want_reject_all') . '</h2>';

        $confirmButton = new Form();
        $confirmButton->initialize($GLOBALS['url_lang'] . $GLOBALS['file_url'] . 'reject_all/' . $offer_id, 'submit');
        $confirmButton->transact(vars('reject_all'), $GLOBALS['url_lang'] . $GLOBALS['file_url']);

        $this->renderFooter();
    }

    /**
     * @param array<string,mixed> $thesisDetails
     * @param int $rejectId
     * @param string $url_lang
     * @param string $file_url
     * @return void
     */
    public function renderRejectConfirmation(array $thesisDetails, int $rejectId, string $url_lang, string $file_url): void // Reject one
    {
        $this->renderHeader();

        echo '<h1>' . vars('rej_offer') . '</h1>';
        echo '<h2>' . vars('details') . '</h2>';

        // Format the dates
        //$newDate_created = date("d.m.Y", strtotime((string) $thesisDetails['date_created']));
        //$newDate_valid_until = date("d.m.Y", strtotime((string) $thesisDetails['valid_until']));

        echo '<table class="table" style="width: 75%">';
        echo '<tr><td>' . vars('title') . '</td><td>' . $thesisDetails['title'] . '</td></tr>';
        echo '<tr><td>' . vars('vorname') . '</td><td>' . $thesisDetails['vorname'] . '</td></tr>';
        echo '<tr><td>' . vars('name') . '</td><td>' . $thesisDetails['name'] . '</td></tr>';
        echo '<tr><td>' . vars('degree_type') . '</td><td>' . $thesisDetails['degree_name'] . '</td></tr>';
        echo '<tr><td>' . vars('motivation') . '</td><td>' . $thesisDetails['motivation'] . '</td></tr>';
        echo '<tr><td>' . vars('contact') . '</td><td>' . $thesisDetails['contact'] . '</td></tr>';
        echo '<tr><td>' . vars('description') . '</td><td>' . $thesisDetails['description'] . '</td></tr>';
        echo '<tr><td>' . vars('requirements') . '</td><td>' . $thesisDetails['requirements'] . '</td></tr>';
        echo '<tr><td>' . vars('reference') . '</td><td>' . html_entity_decode((string)$thesisDetails['reference']) . '</td></tr>';
        echo '<tr><td>' . vars('extern_url') . '</td><td>' . $thesisDetails['extern_url'] . '</td></tr>';
        echo '</table>';

        $confirmButton = new Form();
        $confirmButton->initialize($url_lang . $file_url . 'reject/' . $rejectId, 'submit');
        $confirmButton->transact(vars('reject'), $url_lang . $file_url);

        $this->renderFooter();
    }

    /**
     * @param array<string,mixed> $offerDetails
     * @param int $offerId
     * @param string $url_lang
     * @param string $file_url
     * @return void
     */
    public function renderDeleteConfirmation(array $offerDetails, int $offerId, string $url_lang, string $file_url): void // Delete Offer
    {
        require_once($GLOBALS['url_ftp'] . 'templates/top.php');

        echo '<h1>' . vars('thesis_offer') . '</h1>';
        echo vars('should_thesis_offer') . ' <strong>"' . $offerDetails['title'] . '"</strong> ' . vars('confirm_delete') . '<br><br>';

        $form = new Form();
        $form->initialize($url_lang . $file_url . 'delete/' . $offerId, 'deleted');
        $form->transact(vars('yes'), $url_lang . $file_url);

        require_once($GLOBALS['url_ftp'] . 'templates/bottom.php');
    }

    /**
     * @param string $username
     * @param string[] $postData
     * @param array<string, bool> $repair
     * @param string $url_lang
     * @param string $file_url
     * @param int $contactId
     * @return void
     */
    public function renderContactForm(string $username, array $postData, array $repair, string $url_lang, string $file_url, int $contactId): void // Contact
    {
        require_once($GLOBALS['url_ftp'] . 'templates/top.php');

        $form = new Form();
        $form->initialize($url_lang . $file_url . 'contact/' . $contactId, 'send');
        $form->input_fixed('username', $username . '@mytum.de');
        $form->textarea('text', $postData['text'], $repair['text']);
        $form->textarea('comment', $postData['comment'], $repair['comment']);
        $form->transact(vars('send'), $url_lang . $file_url);

        require_once($GLOBALS['url_ftp'] . 'templates/bottom.php');
    }

    /**
     * @param string[] $thesisDetails
     * @param string $url_lang
     * @param string $file_url
     * @return void
     */
    public function renderConfirmationForm(array $thesisDetails, string $url_lang, string $file_url): void // Confirm
    {
        $this->renderHeader();

        echo '<h1>' . vars('conf_offer') . '</h1>';
        echo '<h2>' . vars('details') . '</h2>';

        echo '<table class="table" style="width: 75%">';
        echo '<tr><td>' . vars('title') . '</td><td>' . $thesisDetails['title'] . '</td></tr>';
        echo '<tr><td>' . vars('vorname') . '</td><td>' . $thesisDetails['vorname'] . '</td></tr>';
        echo '<tr><td>' . vars('name') . '</td><td>' . $thesisDetails['name'] . '</td></tr>';
        echo '<tr><td>' . vars('degree_type') . '</td><td>' . $thesisDetails['degree_name'] . '</td></tr>';
        echo '<tr><td>' . vars('motivation') . '</td><td>' . $thesisDetails['motivation'] . '</td></tr>';
        echo '<tr><td>' . vars('contact') . '</td><td>' . $thesisDetails['contact'] . '</td></tr>';
        echo '<tr><td>' . vars('description') . '</td><td>' . $thesisDetails['description'] . '</td></tr>';
        echo '<tr><td>' . vars('requirements') . '</td><td>' . $thesisDetails['requirements'] . '</td></tr>';
        echo '<tr><td>' . vars('reference') . '</td><td>' . html_entity_decode((string)$thesisDetails['reference']) . '</td></tr>';
        echo '<tr><td>' . vars('extern_url') . '</td><td>' . $thesisDetails['extern_url'] . '</td></tr>';
        echo '</table>';

        $confirmButton = new Form();
        $confirmButton->initialize($url_lang . $file_url . 'confirm/' . $thesisDetails['id'], 'submit');
        $confirmButton->transact(vars('confirm'), $url_lang . $file_url);

        $this->renderFooter();
    }
    /*
     * 'email_validation' => $emailValidation,
                'date_validation' => $dateValidation,
                'six_months_validation' => $sixMonthsValidation,
                'yes_no' => $this->yes_no,
                'text_field_validation' => $text_field_validation,
                'text_area_validation' => $text_area_validation,
                'text_area_req_validation' => $text_area_req_validation,
                'text_area_ref_validation' => $text_area_ref_validation,
                'text_area_contact_validation' => $text_area_contact_validation,
                'text_field_extern_validation' => $text_field_extern_validation,*/
    /**
     * @param array{
     *   email_validation: callable,
     *   date_validation: callable,
     *   six_months_validation: callable,
     *   yes_no: array<int|string, mixed>,
     *   text_field_validation: callable,
     *   text_area_validation: callable,
     *   text_area_req_validation: callable,
     *   text_area_ref_validation: callable,
     *   text_area_contact_validation: callable,
     *   text_field_extern_validation: callable,
     *
     * } $formConfig
     * @param string[] $offerData
     * @param array<int, string> $degreeOptions
     * @param array<int, string> $sdgOptions
     * */
    public function renderEditOfferForm(array $offerData, array $formConfig, array $degreeOptions, array $sdgOptions, string  $url_lang, string $file_url): void // Edit Thesis Offer
    {
        global $config;

        $form = new PolyForm();

        echo '<h1>' . vars('thesis_offer') . '</h1>';
        echo '<h2>' . vars('edit_offer') . '</h2><br>';

        $form->initialize($url_lang . $file_url . 'edit/' . $offerData['id']);

        $form->add((new FormField('title'))
            ->setDefaultValue($offerData['title'])
            ->setValidation($formConfig['text_field_validation'])
            ->setHelpText(vars('required_field').vars('max_chars_textfield').'200')
            ->setRequired(true)
            ->setSize('col-3'));

        // Pre-select saved Degree IDs
        $selectedDegreeIds = array_map('trim', explode(',', $offerData['degree_id'] ?? '')); // Trim and convert to array
        $selectedDegreeIds = array_map('strval', $selectedDegreeIds); // Ensure string values

        $form->add(
            (new CheckboxWithPreSelectedArray('degree_id[]', $degreeOptions))
                ->setDefaultValueCheckBox($selectedDegreeIds) // Pre-select values
                ->setRequired(true)
        );

        $form->add((new Radio('public', $formConfig['yes_no']))
            ->setDefaultValue($offerData['public'])
            ->setRequired(true)
            ->setSize('col-3')
            ->setHelpText(vars('public_thesis')));

        $form->add((new TextArea('contact'))
            ->setDefaultValue($offerData['contact'])
            ->setValidation($formConfig['text_area_contact_validation'])
            ->setRequired(true)
            ->setHelpText(vars('offers_contact_helptext'))
            ->setSize('col-3'));

        $form->add((new DateInput('date_created'))
            ->setDefaultValue(safeFormatDate($offerData['date_created'] ?? null))
            ->setRequired(true)
            ->setHelpText(vars('effective_date_helptext'))
            ->setValidation(fn ($value) => $formConfig['six_months_validation']($offerData['valid_until'], $value))
            ->setSize('col-3'));

        $form->input_fixed('valid_until', safeFormatDate($offerData['valid_until'] ?? null));

        $form->add((new TextArea('description'))
            ->setDefaultValue($offerData['description'])
            ->setValidation($formConfig['text_area_validation'])
            ->setHelpText(vars('required_field').vars('max_chars_textfield').'2000')
            ->setRequired(true)
            ->setSize('col-3'));

        $form->add((new TextArea('requirements'))
            ->setDefaultValue($offerData['requirements'])
            ->setValidation($formConfig['text_area_req_validation'])
            ->setHelpText('Optional. '.vars('max_chars_textfield').'1000')
            ->setRequired(true)
            ->setSize('col-3'));

        $form->add((new TextArea('reference'))
            ->setDefaultValue(!empty($offerData['reference']) ? $offerData['reference'] : '')
            ->setRequired(false)
            ->setValidation($formConfig['text_area_ref_validation'])
            ->setHelpText('Optional. '.vars('max_chars_textfield').'500')
            ->setSize('col-3'));

        $form->add((new FormField('extern_url'))
            ->setDefaultValue(!empty($offerData['extern_url']) ? $offerData['extern_url'] : '')
            ->setRequired(false)
            ->setValidation($formConfig['text_field_extern_validation'])
            ->setHelpText('Optional. '.vars('extern_url_helptext'))
            ->setSize('col-3'));

        // Handle SDG Relevance
        $sdg_relevance = ($offerData['sdg'] == '1') ? 'yes' : 'no';
        $form->add(
            (new Radio('sdg_relevance', ['yes' => vars('Yes'), 'no' => vars('No')]))
                ->setDefaultValue($sdg_relevance) // Pre-select based on saved value
                ->setRequired(true)
                ->setSize('col-3')
                ->setHelpText(vars('sdg_relevant'))
        );

        // Fetch SDG options
        $selectedSdgIds = array_map('trim', explode(',', $offerData['sdg_id'] ?? '')); // Trim and convert to array
        $selectedSdgIds = array_map('strval', $selectedSdgIds); // Ensure string values

        echo '<div id="sdg-section" style="display: none;">';
        $form->add(
            (new CheckboxWithPreSelectedArray('UN_SDG[]', $sdgOptions))
                ->setDefaultValueCheckBox($selectedSdgIds) // Pre-select values
                ->setRequired(false) // Only required when visible
                ->setSize('col-6')
        );
        echo '</div>';

        $config['js'] .= "<script>
            document.querySelectorAll(\"input[name='sdg_relevance']\").forEach(radio => {
                radio.addEventListener(\"change\", (e) => {
                    const sdgSection = document.getElementById(\"sdg-section\");
                    if (e.target.value === \"yes\") {
                        sdgSection.style.display = \"block\";
                    } else {
                        sdgSection.style.display = \"none\";
                    }
                });
                // Initialize visibility on page load
                if (document.querySelector(\"input[name='sdg_relevance']:checked\").value === \"yes\") {
                    document.getElementById(\"sdg-section\").style.display = \"block\";
                } else {
                    document.getElementById(\"sdg-section\").style.display = \"none\";
                }
            });
        </script>";

        $form->transact(vars('edit'), $url_lang . $file_url);
    }

    /**
     *  @param array<int, array{
     *    id: int,
     *    title: string,
     *    degree_name: string,
     *    app_count: int,
     *    date_created: string,
     *    valid_until: string
     *  }> $applications
     * @param string $url_lang
     * @param string $file_url
     * @return void
     */
    public function renderApplicationsTable(array $applications, string $url_lang, string $file_url): void // index, application
    {

        echo '<table class="table table-standard sortableTable">';
        $table_headers = ['text', 'text', 'text', 'dates', 'dates'];
        tableSorter($table_headers);

        echo '<thead><tr>
            <th class="sortable">' . vars('title') . '</th>
            <th class="sortable">' . vars('degree_type') . '</th>
            <th class="sortable">' . vars('applic_quantity') . '</th>
            <th class="sortable">' . vars('date_created') . '</th>
            <th class="sortable">' . vars('valid_until') . '</th>
            <th>' . vars('actions') . '</th>
          </tr></thead><tbody>';

        foreach ($applications as $row) {
            echo '<tr>';
            echo '<td>' . $row['title'] . '</td>';
            echo '<td>' . $row['degree_name'] . '</td>'; // Already processed in Controller
            echo '<td>' . $row['app_count'] . '</td>';   // Already processed in Controller
            echo '<td>' . $row['date_created'] . '</td>';
            echo '<td>' . $row['valid_until'] . '</td>';
            echo '<td><a href="' . $url_lang . $file_url . 'applications/' . $row['id'] . '" class="btn btn-primary">
                  <span class="glyphicon glyphicon-info-sign" aria-hidden="true"></span> ' . vars('details') . '</a></td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
    }

    /**
     * @param \mysqli_result $logs
     * @param string $url_lang
     * @param string $file_url
     * @return void
     */
    public function renderChangelog(\mysqli_result $logs, string $url_lang, string $file_url): void // index, changelog
    {
        echo '<p>' . vars('export_logs_txt') . '</p>';
        echo '<td><a href="' . $url_lang . $file_url . 'export_logs/" class="btn btn-primary mb-1">
            <span class="glyphicon glyphicon-save-file" aria-hidden="true"></span> ' . vars('export') . '</a></td>';

        echo '<table class="table table-striped"><thead><tr>
            <th>' . vars('action') . '</th>
            <th>' . vars('title') . '</th>
            <th>' . vars('by_user') . '</th>
            <th>' . vars('from_chair') . '</th>
            <th>' . vars('at_time') . '</th>
          </tr></thead><tbody>';

        while ($log = $logs->fetch_assoc()) {
            $action_status = match ($log['action']) {
                'offer_created' => vars('thesis_offer_log_new'),
                'offer_deleted' => vars('thesis_offer_log_delete'),
                'offer_edited' => vars('thesis_offer_log_edit'),
                default => ''
            };

            $ts = strtotime((string) $log['last_edited']);
            $last_edited = $ts !== false ? date("d.m.Y | H:i:s", $ts) : 'Invalid date/time';

            echo '<tr>';
            echo '<td>' . $action_status . '</td>';
            echo '<td> <a href="' . $url_lang . $file_url . 'details/' . $log['id'] . '">' . $log['title'] . '</a></td>';
            echo '<td>' . getFullNameByUserId($log['user_id']) . '</td>';
            echo '<td>' . html_entity_decode((string) $log['chair_name']) . '</td>';
            echo '<td>' . $last_edited . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
    }

    /**
     * @param array{
     * offer_count: int,
     * application_count: int
     * } $statistics
     * @param array<int|string, string> $semesters
     * @param int $selected_semester
     * @param string $url_lang
     * @param string $file_url
     * @return void
     */
    public function renderStatistics(array $statistics, array $semesters, int $selected_semester, string $url_lang, string $file_url): void // index, statistics
    {

        echo '<div class="row">';
        echo '<form class="form-horizontal" method="get">';
        echo '<div class="form-group">';
        echo '<label for="filter" class="col-sm-4 control-label" style="margin-left: 10px;">' . vars('select_sem') . '</label>';
        echo '<div class="col-sm-4">';
        echo '<select id="semester" name="semester" class="form-select input-sm" onchange="window.location.href=\'?s=\' + this.options[this.selectedIndex].value">';

        foreach ($semesters as $key => $title) {
            echo '<option value="' . $key . '"';
            if ($key == $selected_semester) {
                echo ' selected';
            }
            echo '>' . $title . '</option>';
        }

        echo '</select>';
        echo '</div>';
        echo '</div>';
        echo '</form>';
        echo '</div>';

        echo '<table class="table table-striped"><thead><tr>
            <th>' . vars("name") . '</th>
            <th>' . vars("quantity") . '</th></tr></thead>';
        echo '<tbody>';
        echo '<tr><td>' . vars("offer_quantity") . '</td><td>' . $statistics['offer_count'] . '</td></tr>';
        echo '<tr><td>' . vars("applic_quantity") . '</td><td>' . $statistics['application_count'] . '</td></tr>';
        echo '</tbody></table>';
    }

    /**
     *  @param array<int, array{
     *   id: int,
     *   title: string,
     *   degree: string,
     *   applic_quantity: int,
     *   date_created: string,
     *   valid_until: string,
     *   date_closed: string
     *  }>$closed_offers
     * @param string $url_lang
     * @param string $file_url
     * @return void
     */
    public function renderClosedOffersTable(array $closed_offers, string $url_lang, string $file_url): void // index, closedOffer
    {

        echo '<table class="table table-striped sortableTable">';
        $table_headers = ['text', 'text', 'text', 'dates', 'dates', 'dates'];
        tableSorter($table_headers);

        echo '<thead><tr>
            <th class="sortable">' . vars('title') . '</th>
            <th class="sortable">' . vars('degree_type') . '</th>
            <th class="sortable">' . vars('applic_quantity') . '</th>
            <th class="sortable">' . vars('date_created') . '</th>
            <th class="sortable">' . vars('valid_until') . '</th>
            <th class="sortable">' . vars('date_closed') . '</th>
            <th>' . vars('actions') . '</th>
          </tr></thead><tbody>';

        foreach ($closed_offers as $row) {
            echo '<tr>';
            echo '<td>' . $row['title'] . '</td>';
            echo '<td>' . $row['degree'] . '</td>';
            echo '<td>' . $row['applic_quantity'] . '</td>';
            echo '<td>' . $row['date_created'] . '</td>';
            echo '<td>' . $row['valid_until'] . '</td>';
            echo '<td>' . $row['date_closed'] . '</td>';
            echo '<td><a href="' . $url_lang . $file_url . 'details/' . $row['id'] . '" class="btn btn-primary">
                  <span class="glyphicon glyphicon-info-sign" aria-hidden="true"></span> ' . vars('details') . '</a></td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
    }
    public function renderError(string $message): void
    {
        echo '<div class="alert alert-danger">' . htmlspecialchars($message) . '</div>';
    }
    public function renderContactDiv(string $contact): void
    {
        echo '<div class="col-sm-3 container_right d-none d-md-block d-print-none">';
        echo '<div class="box_right">';
        echo  '<h2>Contact</h2>';
        echo '<div class="profile-picture-placeholder" style="
                    width: 150px; 
                    height: 150px; 
                    border: 2px dashed #aaa; 
                    display: flex; 
                    align-items: center; 
                    justify-content: center; 
                    color: #666; 
                    font-style: italic;
                    margin: 0 auto 1rem auto;
                ">';
        echo 'Placeholder Image';
        echo '</div>';
        echo  '<p>' . $contact . '</p>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }


}
