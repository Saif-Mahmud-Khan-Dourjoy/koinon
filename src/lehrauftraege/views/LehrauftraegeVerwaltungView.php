<?php

namespace koinon\lehrauftraege\views;

use DateTime;
use DateTimeZone;
use koinon\lehrauftraege\enums\LaStatus;
use Form;
use InputValidation;
use koinon\views\shared\SavedSearchView;
use PdfFileInput;
use PolyForm;
use koinon\lehrauftraege\views\common\LehrauftraegeDetailFileView;
use Select;

class LehrauftraegeVerwaltungView
{
    /** @var array<int|string, string> */
    private array $bscmsc;
    /** @var array<int, string> */
    private array $course_type;
    /** @var array<int, string> */
    private readonly array $course_format;
    /** @var array<int, string> */
    private array $besoldet;
    /** @var array<string, string> */
    private array $sem_switch;
    /** @var array<int|string, string> */

    private readonly array $semester_options;
    /** @var array<int, string> */
    private array $yesno;
    /** @var array<int|string, string> */
    private array $genehmigt;
    /** @var array<int, string> */
    private array $anrede;
    /** @phpstan-ignore-next-line */
    private readonly array $view_status_btnMode_map;
    /** @var array<int, string> */
    private readonly array $course_format_options;
    private readonly SavedSearchView $savedSearchView;
    /**
     * @param array<string, mixed> $request
     */

    public function __construct(private readonly string $url_lang, private readonly string $file_url, private readonly string $url_ftp, private readonly string $url, private readonly array $request)
    {
        $this->bscmsc = [-1 => vars('preselect_option'), 1 => 'B.Sc.', 2 => 'M.Sc.'];
        $this->course_type = [-1 => vars('preselect_option'), 1 => vars('compulsory'), 2 => vars('elective_comp'), 3 => vars('elective'), 4 => vars('others')];
        $this->course_format = [-1 => vars('preselect_option'), 1 => vars('vorlesung'), 2 => vars('Exercise'), 3 => 'Seminar', 4 => vars('tutorial'), 5 => vars('practical'), 6 => vars('Project')];
        $this->besoldet = [0 => vars('preselect_option'), 2 => vars('unpaid'), 1 => vars('paid')];
        $this->sem_switch = ['ws' => 'WS', 'ss' => 'SS', 'wsss' => 'WS & SS', '' => '( - )'];
        $this->semester_options = [-1 => vars('preselect_option'), 'ws' => 'WS', 'ss' => 'SS', 'wsss' => vars('both')];
        $this->yesno = [0 => vars('preselect_option'), 1 => vars('Yes'), 2 => vars('No')];
        $this->genehmigt = [-1 => vars('No'), 0 => vars('pending2'), 1 => vars('Yes')];
        $this->anrede = [-1 => vars('preselect_option'), 0 => vars('gender_not_defined'), 1 => vars('gender_male'), 2 => vars('gender_female')];
        $this->view_status_btnMode_map = [
            1 => ['reset', 'formal_approve', 'delete'],
            2 => ['reset_formal', 'sc_approve', 'delete'],
            3 => ['reset_sc', 'approve', 'delete'],
            5 => ['reset', 'formal_approve', 'delete'],
            6 => ['reset_formal', 'sc_approve', 'delete'],
            7 => ['reset_sc', 'approve', 'delete']
        ];
        //  $this->course_format_options = LehrauftraegeEnums::LaVlTypes::selections();
        $this->course_format_options = [
            -1 => vars('preselect_option'),
            1 => vars('lecture'),
            2 => vars('Exercise'),
            3 => 'Seminar',
            4 => vars('tutorial'),
            5 => vars('practical')
        ];

        $this->savedSearchView = new SavedSearchView($this->url_lang, $this->file_url, $this->request);
    }

    /**
     * @param array<string, mixed> $ab
     * @param array<string, array<string, string>> $round
     * @param array<string, string> $og_applicant_mail
     * @param array<string, string> $new_applicant_mail
     * @param array<int, array{action: string, action_de: string|null, username: string, timestamp: int}> $logs
     * @param array<int|string, string> $studiengang_options
     * @param array<int|string, string> $semester_options
     */

    public function details(array $ab, string $school_short, array $round, array $og_applicant_mail, array $new_applicant_mail, array $logs, string $language, array $studiengang_options, array $semester_options, $all_files): void
    {
        global $userdata, $userrights;
        require_once($this->url_ftp . 'templates/top.php');
        // Format timestamp to d-m-Y
        $timestamp = new DateTime();
        $timestamp->setTimestamp((int)$ab['timestamp_files']);
        $formattedTimestamp = $timestamp->format('d-m-Y');

        $id = $ab['id'];
        if (strlen((string) $ab['id']) == 1) {
            $id = '00'.$ab['id'];
        }
        if (strlen((string) $ab['id']) == 2) {
            $id = '0'.$ab['id'];
        }
        $id = $school_short.'-LA-'.$id;

        echo '<h3>'.vars('details').'</h3>';
        echo '<p>'.vars('teaching_assignment').': '.$id.'</p>';
        echo '<table class="table table-bordered">';
        echo '<tr><td>' . vars('title') . '</td><td>' . ($ab['dozent_titel'] ?? '-') . '</td></tr>';
        echo '<tr><td>' . vars('nachname') . '</td><td>' . ($ab['dozent_personal_name'] ?? '') . '</td></tr>';
        echo '<tr><td>' . vars('vorname') . '</td><td>' . ($ab['dozent_family_name'] ?? '') . '</td></tr>';
        echo '<tr><td>' . vars('email') . '</td><td>' . ($ab['dozent_email'] ?? '') . '</td></tr>';
        echo '<tr><td>' . vars('veranstaltung') . '</td><td>' . ($ab['la_title'] ?? '') . '</td></tr>';
        echo '<tr><td>' . vars('prop_round') . '</td><td>' . ((isset($ab['round_id']) && in_array($ab['round_id'], array_keys($round))) ? $round[$ab['round_id']]['name'] : '') . '</td></tr>';
        echo '<tr><td>' . vars('module_number') . '</td><td>' . ($ab['modul_nr'] ?? '') . '</td></tr>';
        echo '<tr><td>' . vars('lv_number') . '</td><td>' . ($ab['tumonlinelv'] ?? '') . '</td></tr>';
        echo '<tr><td>' . vars('studiengang_id') . '</td><td>' . ((isset($ab['studiengang_id']) && isset($studiengang_options[$ab['studiengang_id']])) ? $studiengang_options[$ab['studiengang_id']] : '') . '</td></tr>';
        echo '<tr><td>' . vars('bsc_msc') . '</td><td>' . ((isset($ab['bsc_msc']) && isset($this->bscmsc[$ab['bsc_msc']])) ? $this->bscmsc[$ab['bsc_msc']] : '') . '</td></tr>';
        echo '<tr><td>' . vars('lehrstuhl_id') . '</td><td>' . $ab['org_id'] . '</td></tr>';
        echo '<tr><td>' . vars('lv_art') . '</td><td>' . ((isset($ab['course_type']) && isset($this->course_type[$ab['course_type']])) ? $this->course_type[$ab['course_type']] : '') . '</td></tr>';
        echo '<tr><td>' . vars('fachsemester') . '</td><td>' . ($ab['fachsemester'] ?? '') . '</td></tr>';
        echo '<tr><td>' . vars('semester') . '</td><td>' . ((isset($ab['semester']) && isset($semester_options[$ab['semester']])) ? $semester_options[$ab['semester']] : '') . '</td></tr>';
        echo '<tr><td>' . vars('lv_dauer') . '</td><td>' . ($ab['dauer_h'] ?? '') . ' SWS</td></tr>';
        echo '<tr><td>' . vars('vl_type') . '</td><td>' . ((isset($ab['course_format']) && isset($this->course_format[$ab['course_format']])) ? $this->course_format[$ab['course_format']] : '') . '</td></tr>';
        echo '<tr><td>' . vars('lv_besoldung') . '</td><td>' . ((isset($ab['la_paid']) && isset($this->besoldet[$ab['la_paid']])) ? $this->besoldet[$ab['la_paid']] : '') . '</td></tr>';
        echo '<tr><td>' . vars('antragsteller') . '</td><td>' . ($og_applicant_mail['lastname'] ?? '') .', '.($og_applicant_mail['firstname'] ?? '').'<br>'.($og_applicant_mail['contact_mail'] ?? '').'</td></tr>';
        echo '<tr><td>' . vars('timestamp') . '</td><td>' . $formattedTimestamp . '</td></tr>';
        echo '<tr><td>' . vars('credits') . '</td><td>' . ($ab['credits'] ?? '') . ' ECTS</td></tr>';
        echo '<tr><td>' . vars('lehrerfahrung') . '</td><td>' . ((isset($ab['lehrerfahrung']) && isset($this->yesno[$ab['lehrerfahrung']])) ? $this->yesno[$ab['lehrerfahrung']] : '') . '</td></tr>';
        echo '<tr><td>' . vars('tum_lehrerfahrung') . '</td><td>' . ((isset($ab['tum_lehrerfahrung']) && isset($this->yesno[$ab['tum_lehrerfahrung']])) ? $this->yesno[$ab['tum_lehrerfahrung']] : '') . '</td></tr>';
        echo '<tr><td>' . vars('lehrdeputate_erf') . '</td><td>' . ((isset($ab['lehrdeputate_erf']) && isset($this->yesno[$ab['lehrdeputate_erf']])) ? $this->yesno[$ab['lehrdeputate_erf']] : '')  . '</td></tr>';
        echo '<tr><td>' . vars('agreement') . '</td><td>' . ((isset($ab['agreement']) && $ab['agreement']) ? vars('yes') : vars('no')) . '</td></tr>';
        echo '<tr><td>' . vars('weitere_la') . '</td><td>' . ($ab['weitere_la'] ?? '') . ' SWS</td></tr>';
        echo '</table>';


        (new LehrauftraegeDetailFileView($this->url_lang, $this->url))->renderFilesDetails($all_files, $ab['files'], $ab['dozent_id']);


        /*  echo '<tr><td>' . vars('file_general_justification') . '</td><td>' . (!empty($ab['file_general_justification']) ? '✔' : '❌') . '</td></tr>';
          echo '<tr><td>' . vars('file_module_description') . '</td><td>' . (!empty($ab['file_module_description']) ? '✔' : '❌'). '</td></tr>';
          echo '<tr><td>' . vars('file_remuneration_justification') . '</td><td>' . (!empty($ab['file_remuneration_justification']) ? '✔' : '❌') . '</td></tr>';
          echo '<tr><td>' . vars('file_pflichtfach') . '</td><td>' . (!empty($ab['file_pflichtfach']) ? '✔' : '❌')  . '</td></tr>';
          echo '<tr><td>' . vars('file_cv') . '</td><td>' . (!empty($ab['file_cv']) ? '✔' : '❌') . '</td></tr>';
          echo '<tr><td>' . vars('file_publication_list') . '</td><td>' . (!empty($ab['file_publication_list']) ? '✔' : '❌') . '</td></tr>';
          echo '<tr><td>' . vars('file_certificate') . '</td><td>' . (!empty($ab['file_certificate']) ? '✔' : '❌'). '</td></tr>';*/

        //extention data
        if ($new_applicant_mail != []) {
            echo '<h3>'.vars('extention_data').'</h3>';
            echo '<table class="table table-bordered">';
            echo '<tr><td>' . vars('participants') . '</td><td>' . ($ab['teilnehmer'] ?? '') . '</td></tr>';
            echo '<tr><td>' . vars('exam_participants') . '</td><td>' . ($ab['prueffaelle'] ?? '') . '</td></tr>';
            echo '<tr><td>' . vars('extention_applicant') . '</td><td>' . ($new_applicant_mail['lastname'] ?? '') .', '.($new_applicant_mail['firstname'] ?? ''). '</td></tr>';
            echo '<tr><td>' . vars('extention_applicant') . '</td><td>' . ($new_applicant_mail['contact_mail'] ?? '') . '</td></tr>';
            echo '</table>';
        }

        // Change History Table
        echo '<h3>' . vars('change_history') . '</h3>';
        echo '<table class="table table-bordered">';
        echo '<thead><tr>
        <th>' . vars('date') . '</th>
        <th>' . vars('action') . '</th>
        <th>' . vars('user') . '</th>
        </tr></thead>';
        echo '<tbody>';

        // fetching subsequent change history logs
        foreach ($logs as $log) {
            $action = $log['action'];
            $action_de = $log['action_de'];
            if ($log['action_de'] == null) {
                $action_de = $log['action'];
            }
            $person = getFullNameByUsername($log['username']);
            $timestamp = new DateTime();
            $timestamp->setTimestamp((int)$log['timestamp']);
            $timestamp->setTimezone(new DateTimeZone('Europe/Berlin'));
            $formattedChangeTimestamp = $timestamp->format('d.m.Y H:i');

            echo '<tr>';
            echo '<td>' . $formattedChangeTimestamp . '</td>';
            if ($language == 'de') {
                echo '<td>' . htmlspecialchars_decode((string) $action_de) . '</td>'; // displaying each change on a new line .
            } else {
                echo '<td>' . htmlspecialchars_decode((string) $action) . '</td>'; // displaying each change on a new line .
            }
            echo '<td>' . $person . '</td>';
            echo '</tr>';
        }

        // fetching initial change history
        if ($ab['change_history']) {
            /** @var array{change_history: string} $ab */
            $changeHistory = $ab['change_history'];
            if (preg_match('/(\w+) by (\w+) on (\d+)/', $changeHistory, $matches)) {
                $action = $matches[1];
                if ($language == 'de') {
                    $action = 'Erstellt';
                }
                $person = $matches[2];
                $timestamp = new DateTime();
                $timestamp->setTimestamp((int)$matches[3]);
                $timestamp->setTimezone(new DateTimeZone('Europe/Berlin'));
                $formattedChangeTimestamp = $timestamp->format('d.m.Y H:i');

                echo '<tr>';
                echo '<td>' . $formattedChangeTimestamp . '</td>';
                echo '<td>' . $action . '</td>';
                echo '<td>' . getFullNameByUsername($person) . '</td>';
                echo '</tr>';
            }
        }

        echo '</tbody>';
        echo '</table>';

        // Add comment form for school office
        if (($userdata['user_type'] == 4 && in_array(4, $userrights)) || $userdata['user_type'] > 4) {
            echo '<div class="well">';
            $comment_form = new Form();
            $comment_form->initialize($this->url_lang . $this->file_url . '/details/' . $ab['id'], 'comment', 'post');
            $comment_form->textarea('comment', '', null, null, 3, null, null, vars('add_comment'));
            $comment_form->transact(vars('submit_comment'));
        }

        echo '<div class="noprint">';
        echo '<a onclick="window.print()" class="btn btn-info"><span class="glyphicon glyphicon-print" aria-hidden="true"></span> '.vars('drucken').'</a> ';
        echo '<a href="' . $this->url_lang . $this->file_url . '" class="btn btn-secondary">'.vars('back').'</a></div>';

        require_once($this->url_ftp . 'templates/bottom.php');
    }
    /**
     * Renders the detailed view for a Lehrveranstaltung-Verlängerung (VLG).
     *
     * @param string $id_vlg The ID of the extension request (VLG).
     * @param array<string, mixed> $ab Data of the teaching assignment extension.
     * @param string $school_short Short identifier for the school/department.
     * @param array<int|string, array<string, string>> $round Mapping of round IDs to their names.
     * @param array<string, string> $applicant_la Data of the original applicant (lastname, firstname, contact_mail).
     * @param array<string, string> $applicant_vlg Data of the extension applicant (lastname, firstname, contact_mail).
     * @param string $initial_log The initial log entry as a string.
     * @param array<int, array{action: string, action_de?: string|null, username: string, timestamp: int}> $logs Change history logs.
     * @param string $language The language code, e.g., 'en' or 'de'.
     * @param array<int|string, string> $studiengang_options Mapping of study program IDs to labels.
     * @param array<int|string, string> $semester_options Mapping of semester codes to labels.
     */
    public function details_vlg(string $id_vlg, array $ab, string $school_short, array $round, array $applicant_la, array $applicant_vlg, string $initial_log, array $logs, string $language, array $studiengang_options, array $semester_options): void
    {
        require_once($this->url_ftp . 'templates/top.php');

        // Format timestamp to d-m-Y
        $timestamp = new DateTime();
        //$timestamp->setTimestamp($ab['timestamp']);
        //$formattedTimestamp = $timestamp->format('d-m-Y');

        $id = $ab['id'];
        if (strlen((string) $ab['id']) == 1) {
            $id = '00'.$ab['id'];
        }
        if (strlen((string) $ab['id']) == 2) {
            $id = '0'.$ab['id'];
        }
        $id = $school_short.'-LA-'.$id;

        $vid = $id_vlg;
        if (strlen($id_vlg) == 1) {
            $vid = '00' . $id_vlg;
        }
        if (strlen($id_vlg) == 2) {
            $vid = '0' . $id_vlg;
        }
        $vid = $school_short . '-VLG-' . $vid;

        echo '<h3>'.vars('details').'</h3>';
        echo '<p>'.vars('verlaengerung').': '.$vid.'</p>';
        echo '<p>'.vars('teaching_assignment').': '.$id.'</p>';
        echo '<table class="table table-bordered">';
        echo '<tr><td>' . vars('title') . '</td><td>' . ($ab['dozent_titel'] ?? '') . '</td></tr>';
        echo '<tr><td>' . vars('nachname') . '</td><td>' . ($ab['dozent_family_name'] ?? '') . '</td></tr>';
        echo '<tr><td>' . vars('vorname') . '</td><td>' . ($ab['dozent_personal_name'] ?? '') . '</td></tr>';
        echo '<tr><td>' . vars('email') . '</td><td>' . ($ab['dozent_mail'] ?? '') . '</td></tr>';
        echo '<tr><td>' . vars('veranstaltung') . '</td><td>' . ($ab['la_title'] ?? '') . '</td></tr>';
        echo '<tr><td>' . vars('prop_round') . '</td><td>' . ((isset($ab['round_extension']) && in_array($ab['round_extension'], array_keys($round))) ? $round[$ab['round_extension']]['name'] : '') . '</td></tr>';
        echo '<tr><td>' . vars('module_number') . '</td><td>' . ($ab['modul_nr'] ?? '') . '</td></tr>';
        echo '<tr><td>' . vars('lv_number') . '</td><td>' . ($ab['tumonlinelv'] ?? '') . '</td></tr>';
        echo '<tr><td>' . vars('studiengang_id') . '</td><td>' . ((isset($ab['studiengang_id']) && isset($studiengang_options[$ab['studiengang_id']])) ? $studiengang_options[$ab['studiengang_id']] : '') . '</td></tr>';
        echo '<tr><td>' . vars('bsc_msc') . '</td><td>' . ((isset($ab['bsc_msc']) && isset($this->bscmsc[$ab['bsc_msc']])) ? $this->bscmsc[$ab['bsc_msc']] : '') . '</td></tr>';
        echo '<tr><td>' . vars('lehrstuhl_id') . '</td><td>' . $ab['org_id'] . '</td></tr>';
        echo '<tr><td>' . vars('lv_art') . '</td><td>' . ((isset($ab['course_type']) && isset($this->course_type[$ab['course_type']])) ? $this->course_type[$ab['course_type']] : '') . '</td></tr>';
        echo '<tr><td>' . vars('fachsemester') . '</td><td>' . ($ab['fachsemester'] ?? '') . '</td></tr>';
        echo '<tr><td>' . vars('semester') . '</td><td>' . ((isset($ab['semester']) && isset($semester_options[$ab['semester']])) ? $semester_options[$ab['semester']] : '') . '</td></tr>';
        echo '<tr><td>' . vars('lv_dauer') . '</td><td>' . ($ab['dauer_h'] ?? '') . ' SWS</td></tr>';
        echo '<tr><td>' . vars('vl_type') . '</td><td>' . ((isset($ab['type']) && isset($this->course_format[$ab['type']])) ? $this->course_format[$ab['type']] : '') . '</td></tr>';
        echo '<tr><td>' . vars('lv_besoldung') . '</td><td>' . ((isset($ab['la_paid']) && isset($this->besoldet[$ab['la_paid']])) ? $this->besoldet[$ab['la_paid']] : '') . '</td></tr>';
        echo '<tr><td>' . vars('antragsteller') . '</td><td>' . ($applicant_la['lastname'] ?? '') .', '.($applicant_la['firstname'] ?? '').'<br>'.($applicant_la['contact_mail'] ?? '').'</td></tr>';
        // echo '<tr><td>' . vars('timestamp') . '</td><td>' . $formattedTimestamp . '</td></tr>';
        echo '<tr><td>' . vars('credits') . '</td><td>' . ($ab['credits'] ?? '') . ' ECTS</td></tr>';
        echo '<tr><td>' . vars('lehrerfahrung') . '</td><td>' . ((isset($ab['lehrerfahrung']) && isset($this->yesno[$ab['lehrerfahrung']])) ? $this->yesno[$ab['lehrerfahrung']] : '') . '</td></tr>';
        echo '<tr><td>' . vars('tum_lehrerfahrung') . '</td><td>' . ((isset($ab['tum_lehrerfahrung']) && isset($this->yesno[$ab['tum_lehrerfahrung']])) ? $this->yesno[$ab['tum_lehrerfahrung']] : '') . '</td></tr>';
        echo '<tr><td>' . vars('lehrdeputate_erf') . '</td><td>' . ((isset($ab['lehrdeputate_erf']) && isset($this->yesno[$ab['lehrdeputate_erf']])) ? $this->yesno[$ab['lehrdeputate_erf']] : '')  . '</td></tr>';
        echo '<tr><td>' . vars('agreement') . '</td><td>' . ((isset($ab['agreement']) && $ab['agreement']) ? vars('yes') : vars('no')) . '</td></tr>';
        echo '<tr><td>' . vars('weitere_la') . '</td><td>' . ($ab['weitere_la'] ?? '') . ' SWS</td></tr>';
        echo '<tr><td>' . vars('file_general_justification') . '</td><td>' . (!empty($ab['file_general_justification']) ? '✔' : '❌') . '</td></tr>';
        echo '<tr><td>' . vars('file_module_description') . '</td><td>' . (!empty($ab['file_module_description']) ? '✔' : '❌'). '</td></tr>';
        echo '<tr><td>' . vars('file_remuneration_justification') . '</td><td>' . (!empty($ab['file_remuneration_justification']) ? '✔' : '❌') . '</td></tr>';
        echo '<tr><td>' . vars('file_pflichtfach') . '</td><td>' . (!empty($ab['file_pflichtfach']) ? '✔' : '❌')  . '</td></tr>';
        echo '<tr><td>' . vars('file_cv') . '</td><td>' . (!empty($ab['file_cv']) ? '✔' : '❌') . '</td></tr>';
        echo '<tr><td>' . vars('file_publication_list') . '</td><td>' . (!empty($ab['file_publication_list']) ? '✔' : '❌') . '</td></tr>';
        echo '<tr><td>' . vars('file_certificate') . '</td><td>' . (!empty($ab['file_certificate']) ? '✔' : '❌'). '</td></tr>';
        echo '<tr><td>' . vars('additional_data') . '</td><td>' .(!empty($ab['file_additionaldata']) ? '✔' : '❌') . '</td></tr>';
        echo '</table>';

        echo '<h3>'.vars('extention_data').'</h3>';
        echo '<table class="table table-bordered">';
        echo '<tr><td>' . vars('participants') . '</td><td>' . ($ab['teilnehmer'] ?? '') . '</td></tr>';
        echo '<tr><td>' . vars('exam_participants') . '</td><td>' . ($ab['prueffaelle'] ?? '') . '</td></tr>';
        echo '<tr><td>' . vars('antragsteller_vlg') . '</td><td>' . $applicant_vlg['lastname'] .', '.$applicant_vlg['firstname'].'<br>'.$applicant_vlg['contact_mail']. '</td></tr>';
        echo '</table>';


        // Change History Table
        echo '<h3>' . vars('change_history') . '</h3>';
        echo '<table class="table table-bordered">';
        echo '<thead><tr>
    <th>' . vars('date') . '</th>
    <th>' . vars('action') . '</th>
    <th>' . vars('user') . '</th>
    </tr></thead>';
        echo '<tbody>';

        // fetching subsequent change history logs
        foreach ($logs as $log) {
            $action = $log['action'];
            $action_de = $log['action_de'];
            if ($log['action_de'] == null) {
                $action_de = $log['action'];
            }
            $person = getFullNameByUsername($log['username']);
            $timestamp = new DateTime();
            $timestamp->setTimestamp($log['timestamp']);
            $timestamp->setTimezone(new DateTimeZone('Europe/Berlin'));
            $formattedChangeTimestamp = $timestamp->format('d.m.Y H:i');

            echo '<tr>';
            echo '<td>' . $formattedChangeTimestamp . '</td>';
            if ($language == 'de') {
                echo '<td>' . htmlspecialchars_decode((string) $action_de) . '</td>'; // displaying each change on a new line .
            } else {
                echo '<td>' . htmlspecialchars_decode((string) $action) . '</td>'; // displaying each change on a new line .
            }
            echo '<td>' . $person . '</td>';
            echo '</tr>';
        }

        // fetching initial change history
        if ($initial_log) {
            if (preg_match('/(\w+) by (\w+) on (\d+)/', $initial_log, $matches)) {
                $action = $matches[1];
                if ($language == 'de') {
                    $action = 'Erstellt';
                }
                $person = $matches[2];
                $timestamp = new DateTime();
                $timestamp->setTimestamp((int)$matches[3]);
                $timestamp->setTimezone(new DateTimeZone('Europe/Berlin'));
                $formattedChangeTimestamp = $timestamp->format('d.m.Y H:i');

                echo '<tr>';
                echo '<td>' . $formattedChangeTimestamp . '</td>';
                echo '<td>' . $action . '</td>';
                echo '<td>' . getFullNameByUsername($person) . '</td>';
                echo '</tr>';
            }
        }
        echo '</tbody>';
        echo '</table>';

        echo '<div class="noprint">';
        echo '<a onclick="window.print()" class="btn btn-info"><span class="glyphicon glyphicon-print" aria-hidden="true"></span> '.vars('drucken').'</a> ';
        echo '<a href="' . $this->url_lang . $this->file_url . '" class="btn btn-secondary">'.vars('back').'</a></div>';

        require_once($this->url_ftp . 'templates/bottom.php');
    }
    /**
     * Renders and handles the edit form for a Lehrveranstaltung (teaching assignment).
     *
     * @param PolyForm $editform The form instance to populate.
     * @param string $id The ID of the current teaching assignment (LA).
     * @param int $id_edit The database ID of the edit action.
     * @param bool $mode_var Flag indicating if the form is in edit mode or not (true = variation mode).
     * @param array<string, mixed> $la The main data for the teaching assignment (includes dozent and course info).
     * @param array<int|string, string> $all_ls A list of Lehrstühle (chairs) for the dropdown selection.
     * @param array<int|string, string> $studiengang List of study programs (Studiengänge) as key-value pairs.
     * @param array<int|string, string> $round_options Mapping of round IDs to round names.
     * @param array<string, string> $applicant_data Information about the applicant (e.g. `applicant_username`).
     * @param array<string, int> $confs Configuration flags (e.g. file upload requirements).
     * @param array{
     *     post?: array<string, mixed>,
     *     get?: array<string, mixed>,
     *     sess?: array<string, mixed>
     * } $request The current request data.
     *
     * @return PolyForm The populated and rendered form.
     */
    public function edit_form(PolyForm $editform, string $id, int $id_edit, bool $mode_var, array $la, array $all_ls, array $studiengang, array $round_options, array $applicant_data, array $confs, array $request): PolyForm
    {
        global $config;
        $active_tab = 'dozent';
        require_once($this->url_ftp. 'templates/top.php');
        echo '<h1>'.vars('chg_assignment').'</h1>';
        echo '<p>'.vars('teaching_assignment').': '.$id.'</p>';
        echo '<ul class="nav nav-tabs" role="tablist">';
        echo '<li class="nav-item" role="presentation"';

        echo '><a class="nav-link';
        echo ' class= active'; // open first tab by default
        echo '" href="#dozent" aria-controls="dozent" role="tab" data-bs-toggle="tab">'.vars('daten_dozent').'</a></li>';
        echo '<li class="nav-item" role="presentation"';
        echo '><a class="nav-link" href="#courseData" aria-controls="courseData" role="tab" data-bs-toggle="tab">'.vars('veranstaltung').'</a></li>';
        echo '<li class="nav-item" role="presentation"';
        echo '><a class="nav-link" href="#anlagen" aria-controls="anlagen" role="tab" data-bs-toggle="tab">'.vars('attachments').'</a></li>';
        if (!$mode_var and $la['teilnehmer'] != null) {
            echo '<li class="nav-item" role="presentation"';
            echo '><a class="nav-link" href="#extention" aria-controls="extention" role="tab" data-bs-toggle="tab">' . vars('extention_data') . '</a></li>';
        }
        echo '</ul>';
        echo '<p></p>';

        if ($mode_var) {
            $editform->initialize($this->url_lang.$this->file_url.'Edit/'.$id_edit.'?mode=dozent', 'submit', 'post', 'multipart/form-data');
        } else {
            $editform->initialize($this->url_lang.$this->file_url.'Edit/'.$id_edit, 'submit', 'post', 'multipart/form-data');
        }
        echo '<div class="tab-content">';
        //dozent tab
        echo '<div role="tabpanel" class="jumbotron tab-pane';
        if ($active_tab == 'dozent') {
            echo ' active';
        }
        echo '" id="dozent">';
        echo '<h3>'.vars('dozent').'</h3>';

        $allowedDomains = ['tum.de', 'mytum.de'];
        $domain = substr(strrchr((string) $la['dozent_email'], "@"), 1);
        $editform->add((new Select('anrede', $this->anrede))
            ->setDefaultValue($la['dozent_anrede'] ?? -1)
            ->setTitle(vars('anrede'))
            ->setSize('col-sm-3')
            ->setRequired()
            ->setMandatory()
            ->setValidation(fn ($anr) => ($anr < 0 or !array_key_exists($anr, $this->anrede))));
        if (!in_array($domain, $allowedDomains)) {
            $editform->add((new InputValidation('titel'))
                ->setDefaultValue($la['dozent_titel'] ?? '')
                ->setTitle(vars('dozent_titel'))
                ->setHelpText(vars('dozent_titel_help'))
                ->setValidation(fn ($titel) => (strlen((string) $titel) > 50)));
            $editform->add((new InputValidation('nachname'))
                ->setDefaultValue($la['dozent_personal_name'] ?? '')
                ->setTitle(vars('nachname'))
                ->setRequired()
                ->setMandatory()
                ->setValidation(fn ($name) => (empty($name))));
            $editform->add((new InputValidation('vorname'))
                ->setDefaultValue($la['dozent_family_name'] ?? '')
                ->setTitle(vars('vorname'))
                ->setRequired()
                ->setMandatory()
                ->setValidation(fn ($vorname) => (empty($vorname))));
        } else {
            $editform->input_fixed('titel', $la['dozent_titel'] ?? '');
            $editform->input_fixed('nachname', $la['dozent_family_name'] ?? '');
            $editform->input_fixed('vorname', $la['dozent_personal_name'] ?? '');
        }
        $editform->add((new InputValidation('email'))
            ->setDefaultValue($la['dozent_email'] ?? '')
            ->setTitle(vars('email'))
            ->setRequired()
            ->setMandatory()
            ->setValidation(fn ($email) => (empty($email) or !valid_email($email))));
        $editform->add((new Select('lehrerfahrung', $this->yesno))
            ->setDefaultValue($la['lehrerfahrung'] ?? 0)
            ->setHelpText(vars('lehrerfahrung_small'))
            ->setSize('col-sm-3')
            ->setValidation(fn ($lehrerfahrung) => ($lehrerfahrung < 1 or !array_key_exists($lehrerfahrung, $this->yesno))));
        $editform->add((new Select('tum_lehrerfahrung', $this->yesno))
            ->setDefaultValue($la['tum_lehrerfahrung'] ?? 0)
            ->setHelpText(vars('tum_lehrerfahrung_small'))
            ->setSize('col-sm-3')
            ->setValidation(fn ($tum_lehrerfahrung) => ($tum_lehrerfahrung < 1 || !array_key_exists($tum_lehrerfahrung, $this->yesno))));
        $editform->add((new Select('lehrdeputate_erf', $this->yesno))
            ->setDefaultValue($la['lehrdeputate_erf'] ?? 0)
            ->setHelpText(vars('lehrdeputate_erf_small'))
            ->setSize('col-sm-3')
            ->setValidation(fn ($lehrdeputate_erf) => ($lehrdeputate_erf < 1 || !array_key_exists($lehrdeputate_erf, $this->yesno))));
        $editform->add((new InputValidation('weitere_la'))
            ->setDefaultValue($la['weitere_la'] ?? '0')
            ->setTitle(vars('weitere_la'))
            ->setSize('col-sm-3')
            ->setInputAddon('SWS')
            ->setHelpText(vars('weitere_la_small').'*'));

        echo '</div>';
        echo '<div role="tabpanel" class="jumbotron tab-pane';
        if ($active_tab == 'courseData') {
            echo ' active';
        }
        echo '" id="courseData">';
        echo '<h3>'.vars('veranstaltung').'</h3>';
        $editform->add((new Select('lehrstuhl', $all_ls))
            ->setDefaultValue($la['org_id'] ?? 0));
        $editform->add((new Select('application_round', $round_options))
            ->setDefaultValue($la['round_id'] ?? -1)
            ->setTitle(vars('prop_round'))
            ->setMandatory()
            ->setRequired()
            ->setValidation(fn ($application_round) => ($application_round < 1 || !array_key_exists($application_round, $round_options))));

        $editform->add((new Select(
            'studiengang',
            $studiengang,
            $la['studiengang_id'] ?? '',
        ))
            ->setTitle(vars('studiengang') . '*')
            ->setSize('col-sm-5')
            ->setValidation(function ($val) use ($studiengang) {
                if ($val < 1 || !array_key_exists($val, $studiengang)) {
                    return 1;
                }
                return 0;
            }));

        $editform->add((new InputValidation('lehrveranstaltung'))
            ->setDefaultValue($la['la_title'] ?? '')
            ->setTitle(vars('lehrveranstaltung'))
            ->setHelpText(vars('la_title_help'))
            ->setRequired()
            ->setMandatory()
            ->setValidation(fn ($lehrveranstaltung) => (empty($lehrveranstaltung))));
        $editform->add((new InputValidation('module_number'))
            ->setDefaultValue($la['modul_nr'] ?? '')
            ->setValidation(fn ($module_number) => (strlen((string) $module_number) > 255)));
        $editform->add((new InputValidation('lv_number'))
            ->setDefaultValue($la['lehrveranstaltung_nr'] ?? '')
            ->setValidation(fn ($lv_number) => (strlen((string) $lv_number) > 255)));
        $editform->add((new Select('course_format', $this->course_format))
            ->setDefaultValue($la['course_format'] ?? -1)
            ->setTitle(vars('lv_type'))
            ->setMandatory()
            ->setRequired()
            ->setValidation(fn ($lv_type) => ($lv_type < 1 or !array_key_exists($lv_type, $this->course_format))));
        $editform->add((new Select('course_type', $this->course_type))
            ->setDefaultValue($la['course_type'] ?? -1)
            ->setTitle(vars('lv_art'))
            ->setMandatory()
            ->setRequired()
            ->setValidation(fn ($lv_art) => ($lv_art < 1 or !array_key_exists($lv_art, $this->course_type))));
        $editform->add((new Select('lv_besoldung', $this->besoldet))
            ->setDefaultValue($la['la_paid'] ?? 0)
            ->setTitle(vars('lv_besoldung'))
            ->setMandatory()
            ->setRequired()
            ->setValidation(fn ($lv_besoldung) => ($lv_besoldung < 1 or !array_key_exists($lv_besoldung, $this->besoldet))));
        //  $editform->add((new InputValidation('finanzierung'))
        //      ->setDefaultValue($la['finanzierung'] ?? ''));
        $editform->add((new InputValidation('lv_dauer'))
            ->setDefaultValue($la['dauer_h'] ?? '0')
            ->setInputAddon('SWS')
            ->setTitle(vars('lv_dauer'))
            ->setRequired()
            ->setMandatory()
            ->setValidation(fn ($lv_dauer) => (empty($lv_dauer))));
        $editform->add((new InputValidation('fachsemester'))
            ->setDefaultValue($la['fachsemester'] ?? '')
            ->setSize('col-sm-2')
            ->setValidation(fn ($fachsemester) => (
                !($fachsemester === '') &&
                (filter_var($request['post']['fachsemester'], FILTER_VALIDATE_INT) === false)
            )));
        $editform->add((new Select('semester_term', $this->sem_switch))
            ->setDefaultValue($la['semester_term'] ?? '')
            ->setTitle(vars('semester'))
            ->setMandatory()
            ->setRequired()
            ->setValidation(fn ($semester) => ($semester == -1 or !array_key_exists($semester, $this->semester_options))));
        $editform->add((new Select('block', $this->yesno))
            ->setDefaultValue($la['block'] ?? 0)
            ->setTitle(vars('block'))
            ->setMandatory()
            ->setRequired()
            ->setValidation(fn ($block) => ($block < 1 or !array_key_exists($block, $this->yesno))));
        $editform->add((new InputValidation('credits'))
            ->setDefaultValue($la['credits'] ?? '0')
            ->setInputAddon('ECTS')
            ->setTitle(vars('credits'))
            ->setRequired()
            ->setMandatory()
            ->setValidation(fn ($credits) => (!isset($credits))));
        echo '<h3>'.vars('applicant_data').'</h3>';
        $email_applicant = getEmailByTUMuserId($applicant_data['applicant_username']);
        if (!str_contains((string) $email_applicant, '@') && ($email_applicant != '')) {
            $email_applicant = $email_applicant.'@mytum.de';
        }
        $editform->input_fixed('email_applicant', $email_applicant ?? '');

        $editform->add((new InputValidation('email_applicant'))
            ->setDefaultValue($email_applicant ?? '')
            ->setTitle(vars('email_applicant'))
            ->setRequired()
            ->setMandatory()
            ->setValidation(fn ($email_applicant) => (empty($email_applicant) or !valid_email($email_applicant))));
        echo '</div>';

        if (!$mode_var) {
            echo '<div role="tabpanel" class="jumbotron tab-pane';
            if ($active_tab == 'extention') {
                echo ' active';
            }
            echo '" id="extention">';
            echo '<h3>'.vars('extention_data').'</h3>';
            $editform->add((new InputValidation('participants'))
                ->setDefaultValue($la['teilnehmer'] ?? '')
                ->setTitle(vars('participants'))
                ->setRequired()
                ->setMandatory()
                ->setValidation(fn ($participants) => (($la['teilnehmer'] != null and $participants == null) ? vars('participants') : 0)));
            $editform->add((new InputValidation('exam_participants'))
                ->setDefaultValue($la['prueffaelle'] ?? '')
                ->setTitle(vars('exam_participants'))
                ->setRequired()
                ->setMandatory()
                ->setValidation(fn ($exam_participants) => (($la['prueffaelle'] != null and $exam_participants == null) ? vars('exam_participants') : 0)));
            echo '</div>';
        }

        echo '<div role="tabpanel" class="jumbotron tab-pane';
        if ($active_tab == 'anlagen') {
            echo ' active';
        }
        echo '" id="anlagen">';
        echo '<h3>'.vars('attachments').'</h3>';
        # Begründung allgemein
        $editform->add((new PdfFileInput('general_justification', 60, true))
            ->setTitle(vars('file_general_justification'))
            ->setHelpText(!empty($la['file_general_justification'])
                ? 'Aktuelle Datei: <a href="' . $this->url_lang . 'Download/LA/' . $la['id'] . '/1"><i class="glyphicon glyphicon-file" aria-hidden="true"></i>Download</a>'
                : '')
            ->setMandatory()
            ->setRequired(empty($la['file_general_justification'])));

        if ($confs['modul_upload_required'] == 0 or $confs['modul_upload_required'] == 1) {
            # Modulbeschreibung
            $input = (new PdfFileInput('module_description', 60, true))
                ->setTitle(vars('module_description'))
                ->setHelpText(!empty($la['file_module_description'])
                    ? 'Aktuelle Datei: <a href="' . $this->url_lang . 'Download/LA/' . $la['id'] . '/2"><i class="glyphicon glyphicon-file" aria-hidden="true"></i>Download</a>'
                    : '');

            if ($confs['modul_upload_required'] == 0) {
                // Required if no file uploaded
                if (empty($la['file_module_description'])) {
                    $input->setMandatory()->setRequired();
                } else {
                    $input->setMandatory()->setRequired(false);
                }
            } else {
                // Always optional
                $input->setMandatory(false)->setRequired(false);
            }


            $editform->add($input);
        }
        # Begründung Vergütung (optional)
        if ($la['la_paid'] == 1 && ($confs['rem_justification_required'] == 0 or $confs['rem_justification_required'] == 1)) {
            $input = (new PdfFileInput('remuneration_justification', 60, true))
                ->setHelpText(vars('remuneration_justification_optional') . (!empty($la['file_remuneration_justification'])
                        ? ' | Aktuelle Datei: <a href="' . $this->url_lang . 'Download/LA/' . $la['id'] . '/3"><i class="glyphicon glyphicon-file" aria-hidden="true"></i>Download</a>'
                        : ''));

            if ($confs['rem_justification_required'] == 0) {
                // Required if no file uploaded
                if (empty($la['rem_justification_required'])) {
                    $input->setMandatory()->setRequired();
                } else {
                    $input->setMandatory()->setRequired(false);
                }
            } else {
                // Always optional
                $input->setMandatory(false)->setRequired(false);
            }

            $editform->add($input);
        }
        # Pflichtfach opt. Zusätzliche Begründung
        if ($la['course_type'] == 1 && ($confs['justification_compulsory_required'] == 0 or $confs['justification_compulsory_required'] == 1)) {
            $input = (new PdfFileInput('justification_compulsory_course', 60, true))
                ->setHelpText(vars('file_pflichtfach_optional') . (!empty($la['file_pflichtfach'])
                        ? ' | Aktuelle Datei: <a href="' . $this->url_lang . 'Download/LA/' . $la['id'] . '/4"><i class="glyphicon glyphicon-file" aria-hidden="true"></i>Download</a>'
                        : ''));

            if ($confs['justification_compulsory_required'] == 0) {
                // Required if no file uploaded
                if (empty($la['justification_compulsory_required'])) {
                    $input->setMandatory()->setRequired();
                } else {
                    $input->setMandatory()->setRequired(false);
                }
            } else {
                // Always optional
                $input->setMandatory(false)->setRequired(false);
            }
            $editform->add($input);
        }
        # CV
        $editform->add((new PdfFileInput('curriculum_vitae', 60, true))
            ->setHelpText(!empty($la['file_cv'])
                ? 'Aktuelle Datei: <a href="'.$this->url_lang.'Download/LA/'.$la['id'].'/5"><i class="glyphicon glyphicon-file" aria-hidden="true"></i>Download</a>'
                : '')
            ->setMandatory()
            ->setRequired(empty($la['file_cv'])));

        if ($confs['publication_list_required'] == 0 or $confs['publication_list_required'] == 1) {
            # Publikationsliste
            $input = (new PdfFileInput('publication_list', 60, true))
            ->setHelpText(!empty($la['file_publication_list'])
                ? 'Aktuelle Datei: <a href="'.$this->url_lang.'Download/LA/'.$la['id'].'/6"><i class="glyphicon glyphicon-file" aria-hidden="true"></i>Download</a>'
                : '');
            if ($confs['publication_list_required'] == 0) {
                // Required if no file uploaded
                if (empty($la['publication_list_required'])) {
                    $input->setMandatory()->setRequired();
                } else {
                    $input->setMandatory()->setRequired(false);
                }
            } else {
                // Always optional
                $input->setMandatory(false)->setRequired(false);
            }
            $editform->add($input);
        }
        # Zeugnis (höchster Abschluss)
        $editform->add((new PdfFileInput('highest_degree', 60, true))
            ->setHelpText(!empty($la['file_certificate'])
                ? 'Aktuelle Datei: <a href="'.$this->url_lang.'Download/LA/'.$la['id'].'/7"><i class="glyphicon glyphicon-file" aria-hidden="true"></i>Download</a>'
                : '')
            ->setMandatory()
            ->setRequired(empty($la['file_certificate'])));

        echo '</div>';
        echo '</div>';
        $config['js'] .=
            <<<'EOT'
                <script>
                $(document).ready(function(){
                  var $error = $('.is-invalid').first();
                  if ($error.length) {
                    var $tabPane = $error.closest('.tab-pane');
                    if ($tabPane.length && $tabPane.attr('id')) {
                      $('a[data-bs-toggle="tab"][href="#' + $tabPane.attr('id') + '"]').tab('show');
                    }
                  }
                });
                </script>
                EOT;
        $editform->transact(vars('update'), $this->url_lang.$this->file_url);


        require_once($this->url_ftp.'templates/bottom.php');
        return $editform;
    }
    /**
     * Displays a detailed overview of a Lehrveranstaltung (teaching assignment) including Dozent, attachments, and logs.
     *
     * @param array<string, mixed> $la The data of the teaching assignment, including dozent, course, and file fields.
     * @param array<int, array{
     *     action: string,
     *     action_de?: string,
     *     timestamp: int,
     *     username: string
     * }> | false $logs The logs of actions taken, or false if not available.
     * @param array<string, string> $studiengang Contains at least a 'name' key (e.g., name of study program).
     * @param string $school_short Short identifier of the school (used in LA ID).
     * @param array<int|string, array{ name: string }> $round Application round list, indexed by round ID.
     *
     * @return void
     */
    public function verwaltung_uebersicht(array $la, array|false $logs, array $studiengang, string $school_short, array $round, array $all_files): void
    {
        $la_id = $la['id'];
        if (strlen((string)$la['id']) == 1) {
            $la['id'] = '00' . $la['id'];
        }
        if (strlen((string)$la['id']) == 2) {
            $la['id'] = '0' . $la['id'];
        }
        $id = $school_short . '-LA-' . $la['id'];

        require_once($this->url_ftp . 'templates/top.php');
        echo '<h2>' . $id . '</h2>';
        echo '<h3>' . vars('veranstaltung') . '</h3>
		<table class="table table-striped">
		<tr><td><strong>' . vars('chair') . '</strong></td><td colspan="2">' . htmlspecialchars_decode((string)$la['lehrstuhl']) . '</td></tr>
		<tr><td><strong>' . vars('studiengang') . '</strong></td><td>' . $studiengang['name'] . '</td><td>' . $this->bscmsc[$la['bsc_msc']] . '</td></tr>
		<tr><td><strong>' . vars('lehrveranstaltung') . '</strong></td><td colspan="2">' . $la['la_title'] . '</td></tr>
        <tr><td><strong>' . vars('application_round') . '</strong></td><td>' . (!is_null($la['round_id']) ? $round[$la['round_id']]['name'] : '') . '</td></tr>
        <tr><td><strong>' . vars('module_number') . '</strong></td><td colspan="2">' . $la['modul_nr'] . '</td></tr>
        <tr><td><strong>' . vars('lv_number') . '</strong></td><td colspan="2">' . $la['tumonlinelv'] . '</td></tr>
		<tr><td><strong>' . vars('vl_type') . '</strong></td><td colspan="2">' . $la['course_format'] . '</td></tr>
		<tr><td><strong>' . vars('lv_art') . '</strong></td><td colspan="2">' . $this->course_type[$la['course_type']] . '</td></tr>
		<tr><td><strong>' . vars('lv_besoldung') . '</strong></td><td colspan="2">' . $this->besoldet[$la['la_paid']] . '</td></tr>
		<tr><td><strong>' . vars('finanzierung') . '</strong></td><td colspan="2">' . ($la['finanzierung'] ?: "n/a") . '</td></tr>
		<tr><td><strong>' . vars('lv_dauer') . '</strong></td><td colspan="2">' . $la['dauer_h'] . ' SWS</td></tr>
		<tr><td><strong>' . vars('fachsemester') . '</strong></td><td colspan="2">' . ($la['fachsemester'] ?: "") . '</td></tr>
		<tr><td><strong>' . vars('semester') . '</strong></td><td colspan="2">' . $this->sem_switch[$la['semester']] . '</td></tr>
		<tr><td><strong>' . vars('blockveranstaltung') . '</strong></td><td colspan="2">' . $this->yesno[$la['block']] . '</td></tr>
		<tr><td><strong>' . vars('credits') . '</strong></td><td colspan="2">' . ($la['credits'] ?: "") . ' ECTS</td></tr>
		<tr><td><strong>' . vars('genehmigt') . '</strong></td><td colspan="2">' . $this->genehmigt[$la['genehmigt']] . '</td></tr>
		</table>
		<h3>' . vars('dozent') . '</h3>
		<table class="table table-striped">
		<tr><td><strong>' . vars('anrede') . '</strong></td><td colspan="2">' . $this->anrede[$la['dozent_anrede']] . '</td></tr>
		<tr><td><strong>' . vars('title') . '</strong></td><td colspan="2">' . $la['dozent_titel'] . '</td></tr>
		<tr><td><strong>' . vars('nachname') . '</strong></td><td colspan="2">' . $la['dozent_family_name'] . '</td></tr>
		<tr><td><strong>' . vars('vorname') . '</strong></td><td colspan="2">' . $la['dozent_personal_name'] . '</td></tr>
		<tr><td><strong>' . vars('email') . '</strong></td><td colspan="2">' . $la['dozent_mail'] . '</td></tr>
		<tr><td><strong>' . vars('lehrerfahrung') . '</strong></td><td colspan="2">' . $this->yesno[$la['lehrerfahrung']] . '</td></tr>
		<tr><td><strong>' . vars('tum_lehrerfahrung') . '</strong></td><td colspan="2">' . (!is_null($la['tum_lehrerfahrung']) ? $this->yesno[$la['tum_lehrerfahrung']] : '') . '</td></tr>
		<tr><td><strong>' . vars('lehrdeputate_erf') . '</strong></td><td colspan="2">' . (!is_null($la['lehrdeputate_erf']) ? $this->yesno[$la['lehrdeputate_erf']] : '') . '</td></tr>
		<tr><td><strong>' . vars('weitere_la') . '</strong></td><td colspan="2">' . $la['weitere_la'] . '</td></tr>
		</table>';
        echo '<h3>' . vars('responsible') . '</h3>';
        echo '<table class="table table-striped">
		<tr><td><strong>' . vars('name') . '</strong></td><td>' . $la['firstname'] . ' ' . $la['lastname'] . '</td></tr>';
        echo '<tr><td><strong>' . vars('email') . '</strong></td><td>' . $la['contact_mail'] . '</td></tr>';
        echo '</table>';



        (new LehrauftraegeDetailFileView($this->url_lang, $this->url))->renderFilesDetails($all_files, $la['files'], $la['doznet_id']);
        /* echo '<h3>' . vars('attachments') . '</h3>
         <table class="table table-striped">';
         echo '<tr><td><strong>' . vars('general_justification') . '</strong></td><td>';
         if (!empty($la['file_general_justification'])) {
             echo '<a href="' . $this->url_lang . 'Download/LA/' . $la['file_general_justification'] . '"><img src="' . $this->url . 'img/pdf.png" alt="Download" /> Download</a>';
         }
         echo '</td></tr>';
         echo '<tr><td><strong>' . vars('module_description') . '</strong></td><td>';
         if (!empty($la['file_module_description'])) {
             echo '<a href="' . $this->url_lang . 'Download/LA/' . $la['file_module_description'] . '"><img src="' . $this->url . 'img/pdf.png" alt="Download" /> Download</a>';
         }
         echo '</td></tr>';
         echo '<tr><td><strong>' . vars('remuneration_justification_optional') . '</strong></td><td>';
         if (!empty($la['file_remuneration_justification']) and $la['la_paid'] == 1) {
             echo '<a href="' . $this->url_lang . 'Download/LA/' . $la['file_remuneration_justification'] . '"><img src="' . $this->url . 'img/pdf.png" alt="Download" /> Download</a>';
         }
         echo '</td></tr>';
         echo '<tr><td><strong>' . vars('pflichtfach') . '</strong></td><td>';
         if (!empty($la['file_pflichtfach']) and $la['course_type'] == 1) {
             echo '<a href="' . $this->url_lang . 'Download/LA/' . $la['file_pflichtfach'] . '"><img src="' . $this->url . 'img/pdf.png" alt="Download" /> Download</a>';
         }
         echo '</td></tr>';
         echo '<tr><td><strong>' . vars('CV') . '</strong></td><td>';
         if (!empty($la['file_cv'])) {
             echo '<a href="' . $this->url_lang . 'Download/LA/' . $la['file_cv'] . '"><img src="' . $this->url . 'img/pdf.png" alt="Download" /> Download</a>';
         }
         echo '</td></tr>';
         echo '<tr><td><strong>' . vars('publication_list') . '</strong></td><td>';
         if (!empty($la['file_publication_list'])) {
             echo '<a href="' . $this->url_lang . 'Download/LA/' . $la['file_publication_list'] . '"><img src="' . $this->url . 'img/pdf.png" alt="Download" /> Download</a>';
         }
         echo '</td></tr>';
         echo '<tr><td><strong>' . vars('certificate') . '</strong></td><td>';
         if (!empty($la['file_certificate'])) {
             echo '<a href="' . $this->url_lang . 'Download/LA/' . $la['file_certificate'] . '"><img src="' . $this->url . 'img/pdf.png" alt="Download" /> Download</a>';
         }
         echo '</td></tr>';
         echo '<tr><td><strong>' . vars('file_personalbogen') . '</strong></td><td>';
         if (!empty($la['file_personalbogen'])) {
             echo '<a href="' . $this->url_lang . 'Download/LA/' . $la['file_personalbogen'] . '"><img src="' . $this->url . 'img/pdf.png" alt="Download" /> Download</a>';
         }
         echo '</td></tr>';
         echo '<tr><td><strong>' . vars('file_verfassung') . '</strong></td><td>';
         if (!empty($la['file_verfassung'])) {
             echo '<a href="' . $this->url_lang . 'Download/LA/' . $la['file_verfassung'] . '"><img src="' . $this->url . 'img/pdf.png" alt="Download" /> Download</a>';
         }
         echo '</td></tr>';
         echo '<tr><td><strong>' . vars('file_scientology') . '</strong></td><td>';
         if (!empty($la['file_scientology'])) {
             echo '<a href="' . $this->url_lang . 'Download/LA/' . $la['file_scientology'] . '"><img src="' . $this->url . 'img/pdf.png" alt="Download" /> Download</a>';
         }
         echo '</td></tr>';
         echo '</table>';
*/
        /*
         * LOGS
         */
        if ($logs) {
            echo '<h3>' . vars('Logs') . '</h3>';
            echo '<table class="table table-striped">';
            echo '<thead>';
            echo '<tr>';
            echo '<th>' . vars('action') . '</th>';
            echo '<th>' . vars('username') . '</th>';
            echo '<th>Timestamp</th>';
            echo '</tr>';
            echo '</thead>';
            echo '<tbody>';
            foreach ($logs as $id => $row) {
                $userdata = get_tum_credentials($row['username'] . "@mytum.de");
                // Convert the timestamp to d-m-y h-m-s format
                $formatted_timestamp = date('d-m-Y H:i:s', $row['timestamp']);
                echo '<tr>';
                if (explode('/', $this->url_lang)[3] == 'de' && !empty($row['action_de'])) {
                    echo '<td>' . htmlspecialchars_decode((string)$row['action_de']) . '</td>';
                } else {
                    echo '<td>' . htmlspecialchars_decode((string)$row['action']) . '</td>';
                }
                echo '<td>' . htmlspecialchars_decode($userdata ? (string)$userdata['contact_name'] : '') . '</td>';
                echo '<td>' . htmlspecialchars_decode($formatted_timestamp) . '</td>';
                echo '</tr>';
            }
            echo '</tbody>';
            echo '</table>';
        }

        echo '<p><a href="' . $this->url_lang . $this->file_url . '" class="btn btn-secondary">' . vars('back') . '</a></p>';

        require_once($this->url_ftp . 'templates/bottom.php');
    }
    /**
     * Renders the filtering panel and tab navigation for Lehrveranstaltungen overview (new & renewal).
     *
     * @param array{
     *     sess?: array<string, mixed>,
     *     get?: array<string, string|int|null>
     * } $request The full request array, including session and GET parameters.
     * @param array<int|string, string> $round_new Dropdown options for new application rounds.
     * @param array<int|string, string> $round_renewal Dropdown options for renewal rounds.
     * @param array<int|string, string> $la_status Status options for new LAs.
     * @param array<int|string, string> $study_type Study program types.
     * @param array<int|string, string> $department Department list.
     * @param array<int|string, string> $chair Chair (Lehrstuhl) list.
     * @param array<int|string, string> $dozent Dozent name list.
     * @param array<int|string, string> $applicant Applicant user list.
     * @param array<int|string, string> $la_vl_status Status options for renewed LAs.
     * @param array<int, array<string, string>> $savedSearches Saved search configurations.
     *
     * @return void
     */
    public function overview_filterpanel(array $request, array $round_new, array $round_renewal, array $la_status, array $study_type, array $department, array $chair, array $dozent, array $applicant, array $la_vl_status, array $savedSearches): void
    {
        global $config;
        require_once($this->url_ftp . 'templates/top.php');

        $config['js'] = '<link href="' . $this->url . '/css/select2.min.css" rel="stylesheet" />
                    <script src="' . $this->url . '/js/select2.min.js"></script>
                    <link href="' . $this->url . '/css/select2.css" rel="stylesheet">
                    <link href="' . $this->url . '/css/select2-bootstrap.css" rel="stylesheet">
                    <script src="' . $this->url . 'js/jquery.tablesorter.min.js"></script>
                    <script>
                        $(document).ready(function() {
                            $(".select_searchable").select2({
                            });
                             $.tablesorter.addParser({
                                    id: "surnames",
                                    is: function () {return false;},
                                    format: function (s, table, cell){
                                        let surname = cell.querySelector("#dozent_surname")?.textContent;
                                        return surname !== undefined ? surname : 0;
                                    },
                                    type : "text"
                                });

                                // Initialize tablesorter on your table
                                $("#sortableTable").tablesorter({
                                    theme: "default",
                                    headers: {
                                        0: { sorter: "text" },
                                        1: { sorter: "text" },
                                        2: { sorter: "text" },
                                    },
                                    sortList: [[1, 1]], // Default sort column and direction
                                    initialized: function(table) {
                                        updateHeaders(table);
                                    }
                                }).bind("sortEnd", function() {
                                    updateHeaders(this);
                                });

                                // Function to update sorting indicators
                                function updateHeaders(table) {
                                    $(table).find("th").removeClass("sorted-asc sorted-desc");
                                    $(table).find("th").each(function() {
                                        if ($(this).hasClass("tablesorter-headerAsc")) {
                                            $(this).addClass("sorted-asc");
                                        } else if ($(this).hasClass("tablesorter-headerDesc")) {
                                            $(this).addClass("sorted-desc");
                                        }
                                    });
                                }
                                updateHiddenInput();
                                handleMultipleLA($("input[type=checkbox]:checked").length);
                                $("#toggle-fields").click(function(){
                                        let anyChecked = $("input[type=checkbox]:checked").length > 0;
                                        $("input[type=checkbox]").prop("checked", !anyChecked);
                                        updateHiddenInput();
                                        handleMultipleLA($("input[type=checkbox]:checked").length);
                                })

                        });
                       function handleMultipleLA(anyChecked){
                           let $span =  $("#check-icon");
                           if(anyChecked > 0){
                                $span.removeClass("glyphicon-unchecked").addClass("glyphicon-check");
                                $("form.form-horizontal.multiple").css("display", "inline-block")
                           } else{
                                $span.removeClass("glyphicon-check").addClass("glyphicon-unchecked");
                                  $("form.form-horizontal.multiple").css("display", "none") 
                           }
                       }
                       function updateHiddenInput(){
                            let selectedValues = $("input[type=checkbox]:checked").map(function(){
                                return this.value;
                                }).get();
                            $("input[name=\'la_ids\']").val(selectedValues.join(","));
                            handleMultipleLA(selectedValues.length);
                       }
                       let is_new_renewal_la_switch = false;
                       $("div[name=\'status-dropdown\']").on("change", function () {
                            if (is_new_renewal_la_switch) return;
                            const urlParam = $(this).data("urlparam") || "status";
                            const tab = $(this).data("tab");
                            const value = this.value;
                            const oldsearch = new URLSearchParams(window.location.search);
                            oldsearch.set(urlParam, value)
                            //const newUrl = new URL(window.location.href);
                            //newUrl.searchParams.set(urlParam, value);
                            window.location.href = window.location.pathname + \'?\' + oldsearch.toString();

                            //window.location.href = newUrl.toString();
                       });
                       $("input[type=checkbox]").change(function(){updateHiddenInput();});
                       $("a[data-bs-toggle=\'tab\']").on("show.bs.tab", function(e) { //swtich tabs => swtich statuses
                                const tab = $(e.target).attr("href").substring(1);
                                const url = new URL(window.location)
                                url.searchParams.set("tab", tab); // keep in link selected tab for consistency after reloading page
                                swapStatuSelectByTab(tab);
                                //toogle rounds dropdowns
                                if(tab === `renewal`){
                                    $(`.round_renewal`).addClass("show").removeClass("d-none")
                                    $(`.round_new`).removeClass("show").addClass("d-none")
                                } else {
                                    $(`.round_new`).addClass("show").removeClass("d-none")
                                    $(`.round_renewal`).removeClass("show").addClass("d-none")
                                }

                                history.replaceState(null, "", url);
                       });
                        function swapStatuSelectByTab(tab) {
                            is_new_renewal_la_switch = true;
                            $("div[name*=\'status-dropdown\']").addClass(\'d-none\');
                            const $select = $(`div[name=\'status-dropdown-${tab}\']`)
                            $select.closest("div").removeClass("d-none")
                            $select.trigger("change");
                            is_new_renewal_la_switch = false;
                        }
                        const tabInit = () => {
                            const urlParams = new URLSearchParams(window.location.search);
                            const tab = urlParams.get("tab");
                            if(tab){ // page loaded with ?tab=new or renewal link (no session yet)
                                const tabTarget = $("a[href=\'#"+ tab + "\']");
                                if(tabTarget.length) {
                                    const tabElem = new bootstrap.Tab(tabTarget[0]);
                                    tabElem.show();
                                }
                            } else {
                                swapStatuSelectByTab("new"); // Initial load
                            }
                        }
                        tabInit();
                        const updateSearchParams = (param, value) => {
                            const params = new URLSearchParams(window.location.search);
                            params.set(param, value);
                            ["apply_search"].forEach(flag => params.delete(flag));
                            const newUrl = `${window.location.pathname}?${params.toString()}`;
                            window.location.href = window.location.pathname + "?" + params.toString();
                        }
                    </script>';
        //require_once($this->url_ftp.'templates/top.php');

        echo content(47);
        $this->savedSearchView->render($savedSearches);

        echo '<ul class="nav nav-tabs" role="tablist">';
        echo '<li class="nav-item" role="presentation">';
        $tab = $_SESSION['view_tab'] ?? "new";
        echo '<a class="nav-link '.($tab === "new" ? ' active ' : '');
        echo '" href="#new" aria-controls="new" role="tab" data-bs-toggle="tab">'.vars('la_not_renewal').'</a>';
        echo '</li>';
        echo '<li class="nav-item">';
        echo '<a class="nav-link '.($tab === "renewal" ? ' active ' : '');
        echo '" href= "#renewal" aria-controls="renewal" role="tab" data-bs-toggle="tab">'.vars('la_renewal').'</a>';
        echo '</li>';
        echo '</ul>';
        //  echo '<p class="pull-right">';
        //  echo '<p style="clear:both;"></p>';

        //   echo '<div class="mt-4" style="display: flex; align-items: center; justify-content: center; padding: 10px; gap:10px;">';
        echo '<div class="fade round_new d-flex justify-content-center align-items-center gap-3 mt-4 p-3 '.($tab === "new" ? ' show ' : "d-none").'">';
        echo '<label for="round_new" class="control-label"">' . vars('display_round') . ':</label>';
        $this->printSelect($request, $round_new, 'round_new', 'rd_new', '3');
        echo '</div><div class="fade round_renewal d-flex justify-content-center align-items-center gap-3 p-3 mt-4 '.($tab === "renewal" ? ' show ' : "d-none").' ">';
        echo '<label for="round_renewal" class="control-label"">' . vars('display_round_renewal') . ':</label>';
        $this->printSelect($request, $round_renewal, 'round_renewal', 'rd_renewal', '3');
        echo '</div>  ';

        # FILTERING
        echo '<div class="card">';
        echo '<div class="card-header">Filter</div>';
        echo '<div class="card-body">';
        //echo '<form class="form-horizontal" method="get">';

        echo '<div class="row" style="margin-bottom: 10px;">';
        $session_tab = $_SESSION['view_tab'] ?? 'new';
        $this->printStatusDropdown($request, $la_status, '-new', 'status_new', '4', div_classes: ($session_tab === 'renewal' ? 'd-none' : ''));
        $this->printStatusDropdown($request, $la_vl_status, '-renewal', 'status_renewal', '4', div_classes: ($session_tab === 'renewal' ? '' : 'd-none'));
        $this->printSelect($request, $study_type, 'study', 'st', '4', vars('all_studiengänge'));
        $this->printSelect($request, $department, 'department', 'dp', '4');
        echo '</div>'; // End of first line

        echo '<div class="row">';
        $this->printSelect($request, $chair, 'chair', 'c', '4', null, ' select_searchable');
        $this->printSelect($request, $dozent, 'dozent', 'dz', '4', null, ' select_searchable');
        $this->printSelect($request, $applicant, 'applicant', 'app', '4', null, ' select_searchable');
        echo '</div>';

        //echo '</form>';
        echo '</div>';
        echo '</div>';
        echo '<div class="tab-content">'; // important div for table tabs, closed in table render methods
    }
    /**
     * Prints a styled Bootstrap dropdown for selecting LA status options.
     *
     * @param array{
     *     sess?: array<string, mixed>,
     *     get?: array<string, string|int|null>
     * } $request Request data including session values.
     * @param array<int|string, string> $options List of status options where the key is the status ID.
     * @param string $idpostfix Suffix for HTML element ID to differentiate tabs (e.g., "-new" or "-renewal").
     * @param string $urlparam URL parameter name used to store selected value.
     * @param string $size Bootstrap grid column size (e.g., "4" for col-sm-4).
     * @param string $div_classes Optional additional classes to apply to outer div (e.g., "d-none").
     *
     * @return void
     */
    private function printStatusDropdown(array $request, array $options, string $idpostfix, string $urlparam, string $size, string $div_classes = ''): void
    {
        echo '<div class="dropdown col-sm-' . $size . ' '.$div_classes.'" name="status-dropdown'.$idpostfix.'">';
        //style="max-height:31.25px;"
        echo '<button class="form-control form-select input-sm " type="button"  data-bs-toggle="dropdown" style="--bs-dropdown-toggle-after-display: none;" aria-expanded="false">';
        $session_key = $request['sess']['view_' . $urlparam] ?? null;
        echo isset($options[$session_key]) ?
            '<span style="background-color:' . LaStatus::bg_color(LaStatus::from((int)$session_key)) . ';" class="badge text-'.LaStatus::text_color(LaStatus::from((int)$session_key)).'  text-center w-100 h-100 text-wrap fs-6 fw-normal p-2">'.$options[$session_key].'</span>'
            : vars('all_status');
        echo '</button>';
        echo '<ul class="dropdown-menu"  aria-labelledby="status-dropdown'.$idpostfix.'">';
        //style="width:calc(100%-18.5px);"
        foreach ($options as $key => $title) {
            $enumStatus = LaStatus::from((int)$key);
            echo '<li><a onclick="updateSearchParams(\'' . $urlparam . '\', \'' . $key . '\')" class="dropdown-item" href="#">
                  <span style="background-color:'.LaStatus::bg_color($enumStatus).'"class="badge text-center text-'.LaStatus::text_color($enumStatus).'  w-100 text-wrap fs-6 fw-normal p-2">'.$title.'</span></a></li>';
        }

        echo '</ul>';
        echo '</div>';

    }
    /**
     * Renders a `<select>` HTML dropdown with given options, including optional "allow all" entry and extra CSS classes.
     *
     * @param array{
     *     sess?: array<string, int|string|null>
     * } $request Request context, typically including session values for selected filters.
     * @param array<int|string, string> $options Key-value pairs for select options.
     * @param string $id HTML ID and name attribute for the select element.
     * @param string $urlparam URL parameter name for JavaScript update.
     * @param string $size Bootstrap column size (e.g., "4" for col-sm-4).
     * @param string|null $allowAll Optional label to show "All" entry with value `0`.
     * @param string $add_classes Optional extra CSS classes for the `<select>` element.
     * @param string $div_classes Optional extra CSS classes for the outer `<div>`.
     *
     * @return void
     */

    private function printSelect(array $request, array $options, string $id, string $urlparam, string $size, string $allowAll = null, string $add_classes = '', string $div_classes = ''): void
    {
        echo '<div class="col-sm-' . $size . ' '.$div_classes.'">';
        echo '<select id="' . $id . '" name="' . $id . '" class="form-control form-select input-sm' . $add_classes . '" onchange="updateSearchParams(\'' . $urlparam . '\', this.value)">';
        // echo '<select id="' . $id . '" name="' . $id . '" data-urlparam="' . $urlparam . '" class="form-control form-select input-sm' . $add_classes . '">';
        if ($allowAll) {
            echo '<option value="0">' . $allowAll . '</option>';
        }
        foreach ($options as $key => $title) {
            if (!$allowAll || $key != 0) {
                echo '<option value="' . $key . '"';
                if ($key == $request['sess']['view_' . $urlparam]) {
                    echo ' selected';
                }
                echo '>' . $title . '</option>';
            }
        }
        echo '</select>';
        echo '</div>';
    }

    private function display_forms_for_several_LA($view_status, $view_status_btnMode_map, $url_lang, $file_url): void
    {
        if (key_exists($view_status, $view_status_btnMode_map)) {
            echo '<div class = "form-group">';
            echo '<button type="button" class="btn btn-primary" id="toggle-fields">
                        <span id="check-icon" class="glyphicon glyphicon-unchecked" aria-hidden="true"></span>
                   </button>';
            echo '<div style="display: inline-block; margin-left: 10px;">';// class = "col-sm-offset-3 col-sm-10"">';
            foreach ($view_status_btnMode_map[$view_status] as $mode) {

                $action_url = ($view_status > 4 && $view_status <= 7)
                    ? 'confirm_extension/-1/'
                    : 'confirm/-1/';

                echo '<form style="display:none;" class="form-horizontal multiple" action="' . $url_lang . $file_url . $action_url . '?mode=' . $mode . '" method="post" name="actionToSeveral">';
                echo '<input type="hidden" name="la_ids" value="">';
                switch (true) {
                    case str_contains((string)$mode, 'reset'):
                        $btn_action = vars('reset_in_bunch');
                        $type = 'default';
                        $icon = 'triangle-left';
                        break;
                    case str_contains((string)$mode, 'approve'):
                        $btn_action = vars('next_in_bunch');
                        $type = 'success';
                        $icon = 'triangle-right';
                        break;
                    case str_contains((string)$mode, 'delete'):
                        $btn_action = vars('reject_in_bunch');
                        $type = 'danger';
                        $icon = 'remove';
                        break;
                    default:
                        $btn_action = '';
                        $type = '';
                        $icon = null;
                        break;
                }
                $iconHtml = $icon ? '<span class="glyphicon glyphicon-' . $icon . '" aria-hidden="true"></span> ' : '';
                echo '<button type="submit" class="btn btn-' . $type . '" style="margin-right: 1.25em;">' . $iconHtml . $btn_action . '</button>';
                echo '</form>';
            }
            echo '</div>';
            echo '</div>';
        }
    }

    private function createButton($url, $id, $type, $textKey, $icon = ''): string
    {
        $iconHtml = $icon ? '<span class="glyphicon glyphicon-' . $icon . '" aria-hidden="true"></span> ' : '';
        return '<a href="' . $url . $id . '" class="btn btn-' . $type . ' table-btn py-2 ms-0 d-inline-flex gap-1 align-items-center justify-content-center w-100">' . $iconHtml . vars($textKey) . '</a>';
    }

    private function renderButtons($view_status, $url_lang, $file_url, $data_id, $extra_data = []): string
    {
        $renderRenewal = isset($extra_data['vlg_id']);
        $action = $renderRenewal ? "confirm_extension" : "confirm";
        $buttons = '<p>' . $this->createButton($url_lang . $file_url . ($renderRenewal ? 'details_vlg/' : 'details/'), $data_id, 'info', 'detail', 'info-sign') . '</p>';
        $mapButtonsByStatus = [
            1 => ["approve" => "tum_account", "reject" => "reset"],
            2 => ["approve" => "lecturer_signing", "reject" => "reset_tum_account"],
            3 => ["approve" => "formal_approve", "reject" => "reset_lecturer_signing"],
            4 => ["approve" => "sc_approve", "reject" => "reset_formal"],
            5 => ["approve" => "hr_approve", "reject" => "reset_sc"],
            6 => ["approve" => "approve", "reject" => "reset_hr"],
        ];
        switch ($view_status) {
            case LaStatus::IN_PROGRESS->value:
            case LaStatus::CANCELED->value:
            case LaStatus::REJECTED->value:
                if (!$renderRenewal) {
                    $buttons .= '<p>' . $this->createButton($url_lang . $file_url . 'Edit/', $data_id . '?mode=dozent', 'primary', '', 'glyphicon glyphicon-edit') . '</p>';
                } else {
                    $buttons = '<p>' . $this->createButton($url_lang . $file_url . 'details_vlg/', $extra_data['vlg_id'] ?? $data_id, 'info', 'detail', 'info-sign') . '</p>';
                    $buttons .= '<p>' . $this->createButton($url_lang . $file_url . '?del_vlg=', $extra_data['vlg_id'] ?? $data_id, 'danger', 'delete', 'trash') . '</p>';
                }
                break;
            case LaStatus::FIRST_SUBMISSION->value:
            case LaStatus::ACCOUNT_CREATION->value:
            case LaStatus::LECTURER_SIGNING->value:
            case LaStatus::FORMAL_CHECK->value:
            case LaStatus::SCHOOL_OFFICE_DECISION->value:
                $buttons .= '<p class="btn-group-vertical">' . $this->createButton($url_lang . $file_url . 'Edit/', $data_id . '?mode=dozent', 'primary', '', 'glyphicon glyphicon-edit');
                $buttons .= $this->createButton($url_lang . $file_url . $action. '/', $data_id . '/?mode='. $mapButtonsByStatus[$view_status]['reject'], 'secondary', '', 'triangle-left');
                $buttons .= '</p><p class="btn-group-vertical">' . $this->createButton($url_lang . $file_url . $action.'/', $data_id . '/?mode='.$mapButtonsByStatus[$view_status]['approve'], 'success', 'continue', 'triangle-right');
                $buttons .= $this->createButton($url_lang . $file_url . $action. '/', $data_id . '/?mode=delete', 'danger', 'reject', 'remove');
                break;
            case LaStatus::HR_DEPARTMENT->value:
                $buttons = '<p>' . $this->createButton($url_lang . $file_url . 'details/', $data_id, 'info', 'detail', 'info-sign') . '</p>';
                $buttons .= '<p class="btn-group-vertical">' . $this->createButton($url_lang . $file_url . 'Edit/', $data_id, 'primary', '', 'glyphicon glyphicon-edit');
                $buttons .= $this->createButton($url_lang . $file_url . $action. '/', $data_id . '/?mode='.$mapButtonsByStatus[$view_status]['reject'], 'secondary', '', 'triangle-left');
                $buttons .= '</p><p class="btn-group-vertical">' . $this->createButton($url_lang . $file_url . $action .'/', $data_id . '/?mode='.$mapButtonsByStatus[$view_status]['approve'], 'success', 'genehmigen', 'thumbs-up');
                $buttons .= $this->createButton($url_lang . $file_url . $action. '/', $data_id . '/?mode=delete', 'danger', 'reject', 'remove');
                break;

            case LaStatus::APPROVED->value:
                break;
        }

        if ($buttons != '') {
            $buttons = '<div class="btn-group">' . $buttons . '</div>';
        }
        return $buttons;
    }

    public function new_la_table_mgmt(array $info, string $view_status): void
    {
        $active_tab = $_SESSION['view_tab'] ?? "new";
        echo '<div role="tabpanel" class="jumbotron fade tab-pane ' . ($active_tab == "new" ? ' active show ' : '') . '" id="new">';
        echo '<h2>'.LaStatus::to_vars(LaStatus::from($view_status)).'</h2>';
        $this->display_forms_for_several_LA($view_status, $this->view_status_btnMode_map, $this->url_lang, $this->file_url);
        echo '<table class="table table-striped" id="sortableTable">';
        echo '<thead><tr>';
        if ($view_status != 0) {
            echo '<th>#</th>';
        }
        echo '<th class="sortable">' . vars('dozent') . '</th><th class="sortable">' . vars('veranstaltung') . '</th><th class="sortable">' . vars('lehrstuhl') . '</th><th class="sortable">' . vars('antragsteller') . '</th><th class="col-sm-3">' . vars('action') . '</th></tr></thead>';
        echo '<tbody>';
        foreach ($info as $data) {
            echo '<tr>';
            if ($view_status != 0) {
                echo '<td><input type="checkbox" value="' . $data['id'] . '"></td>';
            }
            echo '<td><a href="' . $this->url_lang . $this->file_url . 'details/'. $data['id'] . '"><strong>' . htmlspecialchars_decode((string)$data['dozent_family_name']) . ', <span id="dozent_surname">' . htmlspecialchars_decode((string)$data['dozent_personal_name']) . '</span></strong></a></td>';
            echo '<td>' . htmlspecialchars_decode((string)$data['la_title']) . '</td>';
            echo '<td>' . htmlspecialchars_decode((string)$data['lehrstuhl']) . '</td>';
            echo '<td><a href="mailto:' . $data['username'] . '@mytum.de"><span id="dozent_surname">' . htmlspecialchars_decode((string)$data['lastname']) . '</span>, ' . htmlspecialchars_decode((string)$data['firstname']) . '</a></td>';
            echo '<td>'.$this->renderButtons($view_status, $this->url_lang, $this->file_url, $data['id']).'</td>';
        }
        echo '</tbody></table>';
        echo '</div>';
    }

    public function renewal_la_table_mgmt(array $info, string $view_status): void
    {
        $active_tab = $_SESSION['view_tab'] ?? "new";
        echo '<div role="tabpanel" class="jumbotron fade tab-pane' . ($active_tab == "renewal" ? ' active show ' : '') . '" id="renewal">';
        echo '<h2>'.LaStatus::to_vars(LaStatus::from(value: $view_status), isRenewal: true).'</h2>';

        $this->display_forms_for_several_LA($view_status, $this->view_status_btnMode_map, $this->url_lang, $this->file_url);
        echo '<table class="table table-striped" id="sortableTable">';
        echo '<thead><tr><th>#</th><th class="sortable">' . vars('dozent') . '</th><th class="sortable">' . vars('veranstaltung') . '</th><th class="sortable">' . vars('lehrstuhl') . '<th class="sortable">' . vars('antragsteller') . '</th><th class="col-sm-3">' . vars('action') . '</th></tr></thead>';
        echo '<tbody>';
        foreach ($info as $data) {
            echo '<tr>
             <td><input type="checkbox" value="' . $data['vlg_id'] . '"></td>
            <td><a href="' . $this->url_lang . $this->file_url .'details_vlg/' .  $data['vlg_id'] . '"><strong>' . htmlspecialchars_decode((string)$data['dozent_personal_name']) . ', <span id="dozent_surname">' . htmlspecialchars_decode((string)$data['dozent_family_name']) . '</span></strong></a></td>';
            echo '<td>' . htmlspecialchars_decode((string)$data['la_title']) . '</td>';
            echo '<td>' . htmlspecialchars_decode((string)$data['lehrstuhl']) . '</td>';
            echo '<td><a href="mailto:' . $data['ext_apl_email'] . '"><span id="dozent_surname">' . htmlspecialchars_decode((string)$data['ext_apl_lastname']) . '</span>, ' . htmlspecialchars_decode((string)$data['ext_apl_firstname']) . '</a></td>';
            echo '<td>' .$this->renderButtons($view_status, $this->url_lang, $this->file_url, $data['vlg_id'], [
                'id' => $data['id'],
                'vlg_id' => $data['vlg_id']
            ]) . '</td>';
        }
        echo '</tbody></table>';
        echo '</div>';
    }

    private function renderTopPagination(int $total_pages, int $current_page, int $view_status, string $tab): void
    {
        if ($total_pages <= 1) {
            return;
        }

        // Small inline style for active page
        echo '<style>
    .pagination .page-item.active .page-link {background:#f2f2f2 !important;color:#222 !important;}
    </style>';

        $query_params = $_GET;
        $query_params['tab'] = $tab;
        $query_params['status_' . $tab] = $view_status;

        $batch_size = 5;
        $batch = (int)floor(($current_page - 1) / $batch_size); // zero-based batch
        $start = $batch * $batch_size + 1;
        $end = min($start + $batch_size - 1, $total_pages);

        echo '<div class="pagination-top mb-2"><nav><ul class="pagination pagination-sm mb-0">';

        // Back button
        if ($batch > 0) {
            $prev_batch_page = $start - $batch_size;
            $query_params['page_' . $tab] = $prev_batch_page;
            $url = '?' . http_build_query($query_params);
            echo '<li class="page-item"><a class="page-link" href="' . $url . '">&lt;</a></li>';
        }

        // Current batch of page numbers
        for ($i = $start; $i <= $end; $i++) {
            $active = ($i === $current_page) ? ' active' : '';
            $query_params['page_' . $tab] = $i;
            $url = '?' . http_build_query($query_params);
            echo '<li class="page-item' . $active . '"><a class="page-link" href="' . $url . '">' . $i . '</a></li>';
        }

        // Next button (show if there are ANY pages left after this batch)
        if ($end < $total_pages) {
            $next_batch_page = $end + 1;
            $query_params['page_' . $tab] = $next_batch_page;
            $url = '?' . http_build_query($query_params);
            echo '<li class="page-item"><a class="page-link" href="' . $url . '">&gt;</a></li>';
        }

        echo '</ul></nav></div>';
    }

    public function new_la_table_finalized(
        array $info,
        int $view_status,
        ?int $total = null,
        int $page = 1,
        int $limit = 100
    ): void {
        $active_tab = $_SESSION['view_tab'] ?? "new";
        echo '<div role="tabpanel" class="jumbotron fade tab-pane' . ($active_tab == "new" ? ' active show ' : '') . '" id="new">';
        echo '<h2>' . LaStatus::to_vars(LaStatus::from($view_status)) . '</h2>';

        // Pagination setup
        $total_pages = ($total !== null && $total > $limit) ? (int)ceil($total / $limit) : 1;
        $current_page = $page ?? 1;

        echo '<table class="table table-striped" id="sortableTable">';
        if (in_array($view_status, [LaStatus::ALL->value, LaStatus::APPROVED->value], true)) {
            $this->renderTopPagination($total_pages, $current_page, $view_status, "new");
        }

        echo '<thead><tr>';
        echo '<th style="width: 20%;" class="sortable">' . vars('dozent') . '</th>
      <th style="width: 30%;" class="sortable">' . vars('veranstaltung') . '</th>
      <th style="width: 25%;" class="sortable">' . vars('lehrstuhl') . '</th>
      <th style="width: 24%;" class="sortable">' . vars('antragsteller') . '</th>
      <th style="width: 1%;" class="col-sm-3">' . vars('action') . '</th>
      </tr></thead>';
        echo '<tbody>';
        foreach ($info as $data) {
            echo '<tr>';
            echo '<td><a href="' . $this->url_lang . $this->file_url . 'details/' . $data['id'] . '"><strong>' . htmlspecialchars_decode((string)$data['dozent_family_name']) . ', <span id="dozent_surname">' . htmlspecialchars_decode((string)$data['dozent_personal_name']) . '</span></strong></a></td>';
            echo '<td>' . htmlspecialchars_decode((string)$data['la_title']) . '</td>';
            echo '<td>' . htmlspecialchars_decode((string)$data['lehrstuhl']) . '</td>';
            echo '<td><a href="mailto:' . $data['username'] . '@mytum.de"><span id="dozent_surname">' . htmlspecialchars_decode((string)$data['lastname']) . '</span>, ' . htmlspecialchars_decode((string)$data['firstname']) . '</a></td>
          <td>';
            if ($view_status == LaStatus::APPROVED->value) {
                $extention_status = (($data['extension_active'] == 1) ? 'deactivate_teaching_assignment' : 'activate_teaching_assignment');
                $extention_status_icon = (($data['extension_active'] == 1) ? 'minus-sign' : 'plus-sign');
                echo '<div class="btn-group">
            <button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
              <span class="caret"></span>
              <span class="dropdown-toggle-text">' . vars('aktion') . '</span>
            </button>
            <ul class="dropdown-menu">
              <li><a class="dropdown-item" href="' . $this->url_lang . $this->file_url . 'Edit/' . $data['id'] . '?mode=dozent"><span class="glyphicon glyphicon-edit"></span> ' . vars('edit') . '</a></li>
               <li><a class="dropdown-item" href="' . $this->url_lang . $this->file_url . 'Switch/' . $data['id'] . '"><span class="glyphicon glyphicon-' . $extention_status_icon . '"></span> ' . vars($extention_status) . '</a></li>
              <li><a class="dropdown-item" href=
                    "' . $this->url_lang . $this->file_url . 'Delete/' . $data['id'] . '"><span class="glyphicon glyphicon-trash"></span> ' . vars('delete') . '</a>
              </li>
              <li><a class="dropdown-item" href=
                    "' . $this->url_lang . $this->file_url . 'confirm/' . $data['id'] . '?mode=cancel"><span class="glyphicon glyphicon-remove"></span> ' . vars('cancel') . '</a>
              </li>
              </ul>
              ' . $this->createButton($this->url_lang . $this->file_url . 'details/', $data['id'], 'info', 'detail', 'info-sign') . '
          </div>';
            } else {
                echo $this->renderButtons($view_status, $this->url_lang, $this->file_url, $data['id']);
            }
            echo '</td>';
        }
        echo '</tbody></table>';
        echo '</div>';
    }
    public function renewal_la_table_finalized(
        array $info,
        int $view_status,
        ?int $total = null,
        int $page = 1,
        int $limit = 100
    ): void {
        $active_tab = $_SESSION['view_tab'] ?? "new";
        echo '<div role="tabpanel" class="jumbotron fade tab-pane' . ($active_tab == "renewal" ? ' active show ' : '') . '" id="renewal">';
        echo '<h2>' . LaStatus::to_vars(LaStatus::from($view_status), isRenewal: true) . '</h2>';

        // Pagination setup
        $total_pages = ($total !== null && $total > $limit) ? (int)ceil($total / $limit) : 1;
        $current_page = $page ?? 1;

        echo '<table class="table table-striped" id="sortableTable">';
        if (in_array($view_status, [LaStatus::ALL->value, LaStatus::APPROVED->value], true)) {
            $this->renderTopPagination($total_pages, $current_page, $view_status, "renewal");
        }

        echo '<thead><tr>';
        echo '<th  style="width: 20%;" class="sortable">' . vars('dozent') . '</th>
      <th  style="width: 30%;" class="sortable">' . vars('veranstaltung') . '</th>
      <th  style="width: 25%;" class="sortable">' . vars('lehrstuhl') . '</th>
      <th  style="width: 24%;" class="sortable">' . vars('antragsteller') . '</th>
      <th  style="width: 1%;"  class="col-sm-3">' . vars('action') . '</th>
      </tr></thead>';
        echo '<tbody>';
        foreach ($info as $data) {
            echo '<tr>';
            echo '<td><a href="' . $this->url_lang . $this->file_url . 'details_vlg/' . $data['vlg_id'] . '"><strong>' . htmlspecialchars_decode((string)$data['dozent_personal_name']) . ', <span id="dozent_surname">' . htmlspecialchars_decode((string)$data['dozent_family_name']) . '</span></strong></a></td>';
            echo '<td>' . htmlspecialchars_decode((string)$data['la_title']) . '</td>';
            echo '<td>' . htmlspecialchars_decode((string)$data['lehrstuhl']) . '</td>';
            echo '<td><a href="mailto:' . $data['username'] . '@mytum.de"><span id="dozent_surname">' . htmlspecialchars_decode((string)$data['lastname']) . '</span>, ' . htmlspecialchars_decode((string)$data['firstname']) . '</a></td>';
            echo '<td>' . $this->renderButtons($view_status, $this->url_lang, $this->file_url, $data['vlg_id'], [
                    'id' => $data['id'],
                    'vlg_id' => $data['vlg_id']
                ]) . '</td>';
        }
        echo '</tbody></table>';
        echo '</div>';
    }



    public function verwaltung_uebersicht_general_end(): void
    {
        require_once($this->url_ftp . 'templates/bottom.php');
    }
    /**
     * Renders the deletion confirmation form for a Lehrveranstaltung (teaching assignment).
     *
     * @param array{
     *     dozent_personal_name: string,
     *     dozent_family_name: string,
     *     la_title: string
     * } $la Associative array with details of the teaching assignment.
     * @param int $id The ID of the teaching assignment to delete.
     *
     * @return PolyForm Initialized PolyForm instance for deletion.
     */


    public function renderDeleteLaForm(array $la, int $id): PolyForm
    {
        $del_user_form = new PolyForm();
        require_once(__DIR__ . '/../../templates/top.php');
        echo content(47);
        echo '<h2>'.vars('delete_user').'</h2>';
        echo '<p>'.vars('should_ta').'  '.$la['dozent_personal_name'].', '.$la['dozent_family_name'].' '.vars('for_event').' "'.$la['la_title'].'" '.vars('confirm_delete').'</p>';
        echo '<br>';
        $del_user_form->initialize($this->url_lang.$this->file_url.'Delete/'.$id, 'deleted');
        $del_user_form->transact('Lehrauftrag löschen', $this->url_lang.$this->file_url);
        require_once(__DIR__ . '/../../templates/bottom.php');
        return $del_user_form;

    }

    /**
     * Renders the deletion confirmation form for a Lehrveranstaltungs-Verlängerung (teaching assignment extension).
     *
     * @param array{
     *     la_title: string,
     *     type: int,
     *     dozent_titel: string,
     *     dozent_personal_name: string,
     *     dozent_family_name: string
     * } $vlg Associative array with extension details.
     * @param int $id ID of the teaching assignment extension.
     *
     * @return PolyForm The initialized deletion form.
     */



    public function renderDeleteExtensionForm(array $vlg, int $id): PolyForm
    {
        $del_gen = new PolyForm();
        require_once(__DIR__ . '/../../templates/top.php');
        echo content(45);
        $del_gen->initialize($this->url_lang.$this->file_url.'?del_vlg='.$id, 'deleted');
        echo '<h2>'.vars('withdraw_ta').'</h2>';
        echo '<p>'.vars('should_extension').' <strong>'.$vlg['la_title'].' ('.$this->course_format_options[$vlg['type']].' - '.$vlg['dozent_titel'].' '.$vlg['dozent_personal_name'].' '.$vlg['dozent_family_name'].')</strong> '.vars('confirm_delete').'</p>';
        $del_gen->transact('Löschen', $this->url_lang.$this->file_url, button_class_transact_custom: 'btn-danger mb-1');
        require_once(__DIR__ . '/../../templates/bottom.php');
        return $del_gen;
    }
    /**
     * Renders a confirmation form for approving, rejecting, or resetting Lehrveranstaltungen (teaching assignments).
     *
     * @param string $mode Action mode (e.g., 'approve', 'reject', 'reset_formal').
     * @param int $lid ID of the Lehrveranstaltung (or -1 for multiple).
     * @param array<int, array{
     *     id: int,
     *     la_title: string,
     *     dozent_personal_name: string,
     *     dozent_family_name: string,
     *     lehrstuhl: string
     * }> $la_detail Details of the teaching assignment(s).
     * @param string $action Controller action route segment.
     * @param string $la_ids Comma-separated list of LA IDs for bulk actions (optional).
     *
     * @return PolyForm Initialized confirmation form.
     */


    public function renderConfirmLaForm(string $mode, int $lid, array $la_detail, string $action, string $la_ids = ''): PolyForm
    {
        $confirm_form = new PolyForm();
        require_once($this->url_ftp . 'templates/top.php');
        echo content(47);
        $vars = '';
        $p = '';
        switch ($mode) {
            case 'delete':
                $vars = 'reject';
                break;
            case 'reset_formal':
            case 'reset_sc':
            case 'reset':
                $vars = 'reset';
                break;
            case 'sc_approve':
            case 'formal_approve':
                $vars = 'continue';
                $p = '<p>' . vars('click_next_LA') . '</p>';
                break;
            default:
                $vars = 'approve';
        }
        echo '<h2>' . vars($vars) . '</h2>';
        echo $p;
        echo '<table class="table table-striped">';
        echo '<tbody>';
        if ($lid != -1) {
            echo '<tr><th>' . vars('veranstaltung') . '</th><td>' . htmlspecialchars_decode((string)$la_detail[0]['la_title']) . '</td></tr>';
            echo '<tr><th>' . vars('dozent') . '</th><td>' . htmlspecialchars_decode((string)$la_detail[0]['dozent_personal_name']) . ', ' . htmlspecialchars_decode((string)$la_detail[0]['dozent_family_name']) . '</td></tr>';
            echo '<tr><th>' . vars('lehrstuhl') . '</th><td>' . htmlspecialchars_decode((string)$la_detail[0]['lehrstuhl']) . '</td></tr>';
            echo '</tbody></table>';
            echo '<br>';
            $confirm_form->initialize($this->url_lang . $this->file_url . $action .'/'. $la_detail[0]['id'] . '/?mode=' . $mode, 'submit');

            $confirm_form->initialize($this->url_lang . $this->file_url . $action .'/-1/?mode=' . $mode, 'submit');
        } else {
            echo '<p>' . vars('confirm_ta') . '</p>';
            foreach ($la_detail as $la) {
                echo '<tr><td>' . vars('veranstaltung') . '</td><td>' . htmlspecialchars_decode((string)$la['la_title']) . '</td></tr>';
            }
            echo '</tbody></table>';
            echo '<br>';
            $confirm_form->initialize($this->url_lang . $this->file_url . $action .'/-1/?mode=' . $mode, 'submit');
            $confirm_form->input_hidden('la_ids', $la_ids);
        }
        $confirm_form->transact(vars($vars), $this->url_lang . $this->file_url);
        require_once($this->url_ftp . 'templates/bottom.php');
        return $confirm_form;
    }
}
