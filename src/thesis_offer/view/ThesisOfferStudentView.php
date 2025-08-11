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

class ThesisOfferStudentView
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


        echo '</tr></thead><tbody>';

        if (empty($offers)) {
            echo '<tr><td colspan="7">No results found.</td></tr>';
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

                if ($user_type == 1) {
                    if (!empty($userdata['already_applied'][$offer['id']])) {
                        echo '<td><p>' . vars('applied') . '</p></td>';
                    } else {
                        echo '<td><a href="' . $url_lang . $file_url . 'apply/' . $offer['id'] . '" class="btn btn-primary" role="button">' . vars('apply') . '</a></td>';
                    }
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


        echo '<h1>' . vars('thesis_offer') . '</h1>';
        if ($offerDetails['active'] == 0) {
            echo '<h2>[ ' . vars('deleted') . ' ]</h2>';
        }

        $degreeNamesString = !empty($degreeNames) ? implode(', ', $degreeNames) : vars('N/A');
        $sdgNamesString = !empty($sdgNames) ? implode(', ', $sdgNames) : vars('N/A');

        echo '<table class="table" style="width: 75%">';
        echo '<tr><td>' . vars('title') . '</td><td>' . $offerDetails['title'] . '</td></tr>';
        echo '<tr><td>' . vars('degree_type') . '</td><td>' . $degreeNamesString . '</td></tr>';
        echo '<tr><td>' . vars('created_by2') . '</td><td>' . getFullNameByUserId($offerDetails['created_by']) . '</td></tr>';
        echo '<tr><td>' . vars('chair') . '</td><td>' . html_entity_decode((string) $offerDetails['chair_name']). '</td></tr>';
        echo '<tr><td>' . vars('department') . '</td><td>' . $offerDetails['dept_title'] . '</td></tr>';
        echo '<tr><td>' . vars('date_created') . '</td><td>' . $newDateCreated . '</td></tr>';
        echo '<tr><td>' . vars('valid_until') . '</td><td>' . $newDateValidUntil . '</td></tr>';
        echo '<tr><td>' . vars('contact') . '</td><td>' . $offerDetails['contact'] . '</td></tr>';
        echo '<tr><td>' . vars('description') . '</td><td>' . $offerDetails['description'] . '</td></tr>';
        echo '<tr><td>' . vars('requirements') . '</td><td>' . $offerDetails['requirements'] . '</td></tr>';
        echo '<tr><td>' . vars('SDG') . '</td><td>' . $sdgNamesString . '</td></tr>';
        echo '</table>';

        echo '<a class="btn btn-secondary" role="button" href="' . $urlLang . $fileUrl . '"> ' . vars('back') . '</a>';
    }

    /**
     * @param \mysqli_result $offerDetails
     * @param string[] $postData
     * @param array<string, bool> $repair
     * @param string[] $userdata
     * @param string $url_lang
     * @param string $file_url
     * @param int $offerId
     * @return void
     */
    public function renderApplyForm(\mysqli_result $offerDetails, array $postData, array $repair, array $userdata, string $url_lang, string $file_url, int $offerId): void // Apply
    {
        $this->renderHeader();

        if (!empty($_SESSION['error'])) {
            echo '<div class="alert alert-danger">' . $_SESSION['error'] . '</div>';
            unset($_SESSION['error']); // Clear the error after displaying it
        }

        while ($offer = $offerDetails->fetch_assoc()) {
            $degree = $offer['degree_name'];
            $timestampCreated = strtotime((string) $offer['date_created']);
            $newDateCreated = $timestampCreated !== false ? date("d.m.Y", $timestampCreated) : 'Invalid date';

            $timestampValidUntil = strtotime((string) $offer['valid_until']);
            $newDateValidUntil = $timestampValidUntil !== false ? date("d.m.Y", $timestampValidUntil) : 'Invalid date';


            $form = new Form();
            $form->initialize($url_lang . $file_url . 'apply/' . $offerId, 'submit');
            $form->input_fixed('title', $offer['title']);
            $form->input_fixed('degree_type', $degree);
            $form->input_fixed('chair', html_entity_decode((string) $offer['chair_name']));
            $form->input_fixed('department', $offer['dept_title']);
            $form->input_fixed('date_created', $newDateCreated);
            $form->input_fixed('valid_until', $newDateValidUntil);
            $form->input_fixed('contact', $offer['contact']);
            $form->input_fixed('description', $offer['description']);
            $form->input_fixed('requirements', $offer['requirements']);
            $form->input_fixed('vorname', $userdata['firstname']);
            $form->input_fixed('name', $userdata['lastname']);
            $form->input_fixed('email', $userdata['contact_mail']);
            $form->textarea('motivation', $postData['motivation'], $repair['motivation'], 'col-4');

            $form->transact(vars('apply'), $url_lang . $file_url);
        }

        $this->renderFooter();
    }

    public function renderError(string $message): void
    {
        echo '<div class="alert alert-danger">' . htmlspecialchars($message) . '</div>';
    }
}
