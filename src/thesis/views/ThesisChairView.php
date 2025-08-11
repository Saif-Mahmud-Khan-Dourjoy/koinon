<?php

namespace App\thesis\views;

use App\thesis\models\ThesisOverviewStatus;
use DateMalformedStringException;
use DateTime;
use Exception;
use Form;
use mysqli;
use InputValidation;
use Select;
use Thesis;
use PolyForm;
use FormField;
use TextArea;
use DateInput;
use Radio;

class ThesisChairView
{
    /** @var array<string, string> */
    private array $study_type_select;
    /** @var array{id: int, name: string, description: string}[] */
    private readonly array $ab_lang;
    /** @var array{id: int, name: string, description: string}[] */
    private readonly array $filtered_ab_lang;

    /**
     * @param array<string, string> $study_type_select
     */
    public function setStudyTypeSelect(array $study_type_select): void
    {
        $this->study_type_select = $study_type_select;
    }

    /** @var array<int, string> */
    private array $ab_status;

    public function __construct(private readonly string $url_lang, private readonly string $file_url)
    {
        $this->ab_lang = [0 => vars('not_defined'), 1 => vars('german'), 2 => vars('english')];
        $this->filtered_ab_lang = array_filter($this->ab_lang, fn ($value, $key) => $key !== 0, ARRAY_FILTER_USE_BOTH);
        $this->ab_status = [-2 => vars('thesis_status_returned'), -1 => vars('zulassung_nicht'), 0 => vars('gemeldet_confstu'), 1 => vars('gemeldet_varaussetzung'), 2 => vars('zulassungsvoraussetzungen_gep'), 3 => vars('bewertet'), 4 => vars('online_eintragen')];
    }
    /**
     * Renders the top chair view with navigation and filters
     *
     * @param bool $display_own Whether to display only own work
     * @param ThesisOverviewStatus $show The current status tab to show
     * @param bool $display_only_thesis_supervisor_examinor Whether to display only thesis supervisor/examiner work
     * @return void
     */
    public function renderTopChairView($display_own, ThesisOverviewStatus $show, $display_only_thesis_supervisor_examinor = false): void
    {
        global $url_ftp, $userdata;
        require_once($url_ftp . 'templates/top.php');
        echo '<h1>' . vars('theses') . '</h1>'; //#736 removed from content 91 to add chair name below it
        echo '<h3>' . htmlspecialchars_decode((string)$userdata['org_name']) . '</h3>';
        echo content(91);

        echo '<p><a href="' . $this->url_lang . $this->file_url . 'melden" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('report_new_thesis') . '</a>
            <a href="' . $this->url_lang . $this->file_url . 'Export" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-save-file" aria-hidden="true"></span> ' . vars('export') . '</a>
            <a href="' . $this->url_lang . $this->file_url . 'Offers" class="btn btn-primary" role="button"><span class="glyphicon glyphicon glyphicon-cog" aria-hidden="true"></span> ' . vars('manage_offer') . '</a></p>';

        echo '<div class="row"><div class="col-auto">';
        echo '<form class="form-horizontal" method="get">';
        echo '<div class="form-group">';
        echo '<label class="col-sm-12 control-label"><input type="checkbox" name="display_own" value="true" onchange="window.location.href=\'?display_own=\' + this.checked" ';
        if ($display_own) {
            echo ' checked="checked"';
        }
        echo '/> ' . vars('my_work') . '</label>';

        echo '</div>';
        echo '</form>';
        echo '</div>';
        echo '<div class="col-auto">';
        echo '<form class="form-horizontal" method="get">';
        echo '<div class="form-group">';
        echo '<label class="col-sm-12 control-label"><input type="checkbox" name="display_own" value="true" onchange="window.location.href=\'?display_only_thesis_supervisor_examinor=\' + this.checked" ';
        if ($display_only_thesis_supervisor_examinor) {
            echo ' checked="checked"';
        }
        echo '/> ' . vars('only_thesis_supervisor_examinor') . '</label>';

        echo '</div>';
        echo '</form>';
        echo '</div></div>';
        echo '<ul class="nav nav-tabs" role="tablist">';
        echo '<li class="nav-item"><a class="nav-link';
        if ($show == ThesisOverviewStatus::Ongoing) {
            echo ' active';
        }
        echo '" href="' . $this->url_lang . $this->file_url . '?show=ongoing">' . vars('ongoing_work') . '</a></li>';
        echo '<li class="nav-item"><a class="nav-link';
        if ($show == ThesisOverviewStatus::Pending) {
            echo ' active';
        }
        echo '" href="' . $this->url_lang . $this->file_url . '?show=pending">' . vars('grading_pending') . '</a></li>';
        echo '<li class="nav-item"><a class="nav-link';
        if ($show == ThesisOverviewStatus::Finished) {
            echo ' active';
        }
        echo '" href="' . $this->url_lang . $this->file_url . '?show=finished">' . vars('completed_work') . '</a></li>';
        echo '</ul>';

        echo '<p></p>';
    }

    /**
     * @param array<string, mixed> $thesis_db
     * @param array<int|string, bool> $graded_presentation
     */
    public function renderConfirmGradeMenu(
        int|string $id,
        Thesis     $thesis,
        array      $thesis_db,
        bool       $grade_changed,
        bool       $grade_presentation_changed,
        bool       $title_de_changed,
        bool       $title_en_changed,
        float|int  $new_grade,
        array      $graded_presentation,
        float|int  $new_grade_presentation,
        string     $cleaned_de,
        string     $cleaned_en
    ): PolyForm {
        global $url_ftp;
        $form = new PolyForm();
        echo vars('confirm_grade_description');

        echo '<table class="table table-bordered">';
        $rows = ['lehrstuhl', 'betreuer', 'examiner', 'title', 'name', 'type', 'abgabe'];
        echo $thesis->makeTableContent($rows);
        if ($grade_changed) {
            echo '<tr><th>' . vars('prev_grade') . '</th><td>' . (($thesis_db['grade'] > 0) ? $thesis_db['grade'] : grade($thesis_db['grade_tumonline'])) . '</td></tr>';
        }
        if ($grade_presentation_changed) {
            echo '<tr><th>' . vars('prev_grade') . '</th><td>' . ($thesis_db['grade_presentation'] ?? grade($thesis_db['grade_presentation_tumonline'])) . '</td></tr>';
        }

        if ($title_de_changed || $title_en_changed) {
            echo '<tr><th>' . vars('prev_title_de') . '</th><td>' . $thesis_db['title_de'] . '</td></tr>';
            echo '<tr><th>' . vars('prev_title_en') . '</th><td>' . $thesis_db['title_en'] . '</td></tr>';
        }

        echo '</table>';

        echo '<h2>' . vars('confirm_grade') . '</h2>';

        $form->initialize($this->url_lang . $this->file_url . '?confirm_grade=' . $id, 'confirm');
        $form->input_fixed(vars('grade'), $new_grade, 'grade', (($thesis_db['grade'] > 0) ? $new_grade : grade($new_grade)));
        if ($graded_presentation[$thesis_db['type']]) {
            $form->input_fixed(vars('grade_presentation'), $new_grade_presentation, 'grade_presentation', (($thesis_db['grade_presentation'] > 0) ? $new_grade_presentation : grade($new_grade_presentation)));
        }
        $form->input_fixed(vars('title_de'), $cleaned_de, 'title_de', $cleaned_de);
        $form->input_fixed(vars('title_en'), $cleaned_en, 'title_en', $cleaned_en);
        echo '<p></p>';

        echo '<div style="display: flex; justify-content: center; align-items: center; margin-top: 20px; gap: 15px;">';
        //                $form->transact(vars('confirm'), $url_lang.$file_url, null, $url_lang . $file_url . '?reject_grade=' . $request['db']['confirm_grade'], vars('reject'),
        //                    $url_lang.$file_url.'?confirm_grade='.$request['db']['confirm_grade'].'&change_grade', vars('change_grade'),
        //                    null,null,"btn-danger");

        echo '<form method="post" action="' . $this->url_lang . $this->file_url . '?confirm_grade=' . $id . '" style="display: inline;">';
        echo '<button type="submit" class="btn btn-primary">' . vars('confirm') . '</button>';
        echo '</form>';

        // Edit Title / Grade Button
        echo '<a href="' . $this->url_lang . $this->file_url . '?confirm_grade=' . $id . '&change_grade" class="btn btn-info">' . vars('edit_grade_title') . '</a>';

        // Reject Button
        echo '<a href="' . $this->url_lang . $this->file_url . '?reject_grade=' . $id . '" class="btn btn-danger">' . vars('reject') . '</a>';

        // Cancel Button
        echo '<a href="' . $this->url_lang . $this->file_url . '" class="btn btn-secondary">' . vars('cancel') . '</a>';

        echo '</div>';

        include($url_ftp . 'templates/bottom.php');
        return $form;
    }
    /**
     * @param array<string, mixed> $thesis
     * @param array<string, string> $ld_user_dropdown
     */
    public function renderFormTransportThesisToLD(array $thesis, string $ldRoundName, string $ldType, string $ldFaktor, array $ld_user_dropdown): PolyForm
    {
        $ld_add = new PolyForm();
        echo content(96);
        $ld_add->initialize($this->url_lang . $this->file_url . 'Note-melden/Deputate/' . $thesis['id'], 'submit_ld');
        echo '<h3>'.vars('work').'</h3>';
        $ld_add->input_fixed(vars('name'), $thesis['lastname'] . ', ' . $thesis['firstname']);
        $ld_add->input_fixed(vars('title_de'), htmlspecialchars_decode((string) $thesis['title_de']));
        echo '<h3>'.vars('deputat_rep').'</h3>';
        $ld_add->input_fixed(vars('semester'), $ldRoundName);
        $ld_add->input_fixed(vars('type'), $ldType . ' (' . $ldFaktor . ')');
        $ld_add->add(new Select('lehrverpflichteter', $ld_user_dropdown, true, true));
        $ld_add->transact(vars('submit'), $this->url_lang . $this->file_url . 'Note-melden/' . $thesis['id']);
        return $ld_add;
    }
    /**
     * Renders the evaluation form for a thesis
     *
     * @param array<string, mixed> $thesis Array containing thesis data
     * @param string $thesis_type The type of thesis
     * @param string $thesis_studiengang The study program
     * @param string|int $thesis_grade The thesis grade
     * @param string $date_beginn Start date of the thesis
     * @param string $date_abgabe Submission date of the thesis
     * @param string $date_vortrag Presentation date of the thesis
     * @param string $date_beurteilung Evaluation date of the thesis
     * @param string|int|null $grade_presentation Optional presentation grade
     * @return void
     */
    public function renderEvaluationForm(
        array $thesis,
        string $thesis_type,
        string $thesis_studiengang,
        string|int $thesis_grade,
        $date_beginn,
        $date_abgabe,
        $date_vortrag,
        $date_beurteilung,
        string|int|null $grade_presentation = null
    ): void {
        global $url_ftp, $userdata;
        require_once($url_ftp . 'templates/top.php');

        $clean_title_de = str_replace(["\r", "\n", "\\n", "\\r",":n"], " ", htmlspecialchars_decode((string) $thesis['title_de']));
        $clean_title_en = str_replace(["\r", "\n", "\\n", "\\r",":n"], " ", htmlspecialchars_decode((string) $thesis['title_en']));

        echo '<h1 style="margin-top: 50px;">'.vars('eva_form').' ' . $thesis_type . ' '.vars('im_studiengang').' ' . $thesis_studiengang . '</h1>';
        echo '<table class="table table-bordered">';
        echo '<tr><th class="col-xs-3">' . vars('student') . '</th><td>' . $thesis['lastname'] . ', ' . $thesis['firstname'] . '</td></tr>';
        echo '<tr><th>' . vars('betreuer_arbeit') . '</th><td>' . $thesis['betreuer_name'] . ($thesis['betreuer_2'] ? ', '. $thesis['betreuer_2_name'] : '') . '</td></tr>';
        echo '<tr><th>' . vars('examiner') . '</th><td>' . $thesis['examiner_1'] . ($thesis['pruefer_2'] ? ', '. $thesis['examiner_2'] : '') . '</td></tr>';
        $student_url = getStudentTUMOnlineURLViaThesis($thesis['matrikel'], $thesis['id']);
        echo '<tr><th>' . vars('matrikel') . '</th><td>' . $student_url . '</td></tr>';
        echo '<tr><th class="col-xs-3">' . vars('title_de') . '</th><td>' . nl2br($clean_title_de) . '</td></tr>';
        echo '<tr><th>' . vars('title_en') . '</th><td>' . nl2br($clean_title_en) . '</td></tr>';
        echo '<tr><th>' . vars('language') . '</th><td>' . $this->ab_lang[$thesis['language']]['name'] . '</td></tr>';
        echo '<tr><th>' . vars('lehrstuhl') . '</th><td>' . htmlspecialchars_decode((string) $userdata['org_name']) . '</td></tr>';
        echo '<tr><th>' . vars('grade') . '</th><td>' . $thesis_grade . '</td></tr>';
        if ($grade_presentation) {
            echo '<tr><th>' . vars('grade_presentation') . '</th><td>' . $grade_presentation . '</td></tr>';
        }
        echo '</table>';
        echo '<h3>'.vars('organiz').'</h3>';
        echo '<table class="table table-bordered">';
        echo '<tr><th class="col-xs-4">' . vars('date_beginn') . '</th><td class="col-xs-2">' . $date_beginn . '</td>';
        echo '<th class="col-xs-4">' . vars('date_abgabe') . '</th><td class="col-xs-2">';
        if ($thesis['handed_in'] > 0) {
            echo $date_abgabe;
        } else {
            echo vars('not_delivered');
        }
        echo '</td></tr>';
        echo '<tr><th>' . vars('date_vortrag') . '</th><td>';
        if ($thesis['handed_in'] > 0) {
            echo $date_vortrag;
        } else {
            echo vars('not_delivered');
        }
        echo '</td>';
        echo '<th>' . vars('date_beurteilung') . '</th><td>' . $date_beurteilung . '</td></tr>';
        echo '</table>';

        echo '<div class="noprint"><a href="' . $this->url_lang . $this->file_url . '" class="btn btn-secondary">'.vars('back').'</a></div>';

        require_once($url_ftp . 'templates/bottom.php');
    }
    public function renderRejectThesisConfirmation(string|int $id): void
    {
        global $url_ftp;
        require_once($url_ftp . 'templates/top.php');
        // Confirm rejection page

        echo '<div class="row text-xl-center">';
        echo '<h1>' . vars('confirm_reject_grade') . '</h1>';
        echo '<p>' . vars('reject_grade_confirm_message') . '</p>';
        echo '</div>';

        // Display confirmation buttons
        echo '<div class="text-xl-center">';
        echo '<a href="' . $this->url_lang . $this->file_url . '?reject_grade=' . $id . '&confirm_reject" class="btn btn-danger">' . vars('confirm_reject') . '</a>';
        echo '&nbsp;';
        echo '<a href="' . $this->url_lang . $this->file_url . '?confirm_grade=' . $id . '" class="btn btn-secondary">' . vars('back') . '</a>';
        echo '</div>';

        require_once($url_ftp . 'templates/bottom.php');
    }


    /**
     * @param array<int, string> $ab_type_def
     * @param array<string, mixed> $thesis_db
     * @param array<int, string> $study_type
     * @param array<int, bool> $graded_presentation
     * @param array<string, string> $grade_list
     */
    public function renderChangeGradeForm(array $ab_type_def, array $thesis_db, Thesis $thesis, array $study_type, array $graded_presentation, int $id, array $grade_list): PolyForm
    {
        $form = new PolyForm();
        echo '<h1 style="margin-top: 50px;">' . vars('eva_form') . ' ' . $ab_type_def[$thesis_db['type']] . ' ' . vars('im_studiengang') . ' ' . $study_type[$thesis_db['type']] . '</h1>';
        echo vars('set_new_grade');

        echo '<table class="table table-bordered">';
        $rows = ['name', 'matrikel', 'title_en', 'title_de', 'language', 'lehrstuhl', 'grade'];
        if ($graded_presentation[$thesis_db['type']]) {
            $rows[] = 'grade_presentation';
        }
        echo $thesis->makeTableContent($rows);
        echo '</table>';

        echo '<div style="margin-top: 30px;"></div>';

        $form->initialize($this->url_lang . $this->file_url . '?confirm_grade=' . $id . '&change_grade');
        $valid_grade = function ($value, $fieldName) {
            $grade = valid_grade($value);
            return $grade === false ? vars('enter_valid_data') : 0;
        };

        if ($thesis_db['grade'] > 0) {
            $form->add((new FormField('new_grade'))->setValidation($valid_grade));
            if ($graded_presentation[$thesis_db['type']]) {
                $form->add((new FormField('new_grade_presentation'))->setValidation($valid_grade));
            }
        } else {
            $form->add((new Select('new_grade', $grade_list, true))->setDefaultValue($thesis_db['grade_tumonline']));
            if ($graded_presentation[$thesis_db['type']]) {
                $form->add((new Select('new_grade_presentation', $grade_list, true))->setDefaultValue($thesis_db['grade_presentation_tumonline']));
            }
        }
        $valid_title = fn ($value, $fieldName) => strlen((string)$value) > 500 ? vars('max_500_chars') : 0;
        $form->add((new TextArea('title_de'))->setDefaultValue($thesis_db['title_de'])->setValidation($valid_title)->setTitle(vars('title_de'))->setRequired(true));
        $form->add((new TextArea('title_en'))->setDefaultValue($thesis_db['title_en'])->setValidation($valid_title)->setTitle(vars('title_en'))->setRequired(true));

        $form->transact(vars('continue'), $this->url_lang . $this->file_url . '?confirm_grade=' . $id);
        return $form;
    }

    /**
     * @param array<int, string> $sem
     * @param array<int, array<string, mixed>>|null $theses
     * @param array<int, string>|null $thesesMTK_deputat
     * @throws DateMalformedStringException
     */

    public function renderFinished(array $sem, int $selected_sem, array|null $theses, array|null $thesesMTK_deputat, bool $display_own, bool $display_only_thesis_supervisor_examinor): void
    {
        global $url_ftp;
        $this->renderTopChairView($display_own, ThesisOverviewStatus::Finished, display_only_thesis_supervisor_examinor:$display_only_thesis_supervisor_examinor);
        echo '<div class="row">';
        echo '<form class="form-horizontal" method="get">';
        echo '<div class="form-group">';
        echo '<label for="filter" class="col-sm-4 control-label" style="margin-left: 10px;">' . vars('select_sem') . '</label>';
        echo '<div class="col-sm-4">';
        echo '<select id="semester" name="semester" class="form-select input-sm" onchange="window.location.href=\'?s=\' + this.options[this.selectedIndex].value">';
        foreach ($sem as $key => $title) {
            echo '<option value="' . $key . '"';
            if ($key == $selected_sem) {
                echo ' selected';
            }
            echo '>' . $title . '</option>';
        }
        echo '</select>';
        echo '</div>';
        echo '</div>';
        echo '</form>';
        echo '</div>';


        echo '<table class="table table-striped">';
        echo '<thead><tr><th>Student</th><th>' . vars('thema') . '</th><th>' . vars('delivery') . '</th><th>' . vars('examiner') . '</th><th>' . vars('aktion') . '</th></tr></thead>';
        if (!$theses) {
            echo '<tr><td colspan="5">' . ThesisOverviewStatus::Finished->toZeroEntriesVars() . '</td></tr>';

        } else {
            foreach ($theses as $ab) {
                $date_abgabe = new DateTime($ab['date_abgabe']);
                $student_url = getStudentTUMOnlineURLViaThesis($ab['matrikel'], $ab['id']);
                echo '<tr><td>' . $ab['lastname'] . ', ' . $ab['firstname'] . '<br />' . $student_url . '</td><td>' . (!empty($ab['title_de']) ? htmlspecialchars_decode((string)$ab['title_de']) : htmlspecialchars_decode((string)$ab['title_en'])) . '</td><td>' . $date_abgabe->format('d.m.Y');
                echo '<br />' . vars('deputat') . ': ';
                if ($thesesMTK_deputat && in_array($ab['matrikel'], $thesesMTK_deputat)) { //mtk array can be null because no entries for semester
                    echo '<span class="glyphicon glyphicon-ok" />';
                } else {
                    echo '<span class="glyphicon glyphicon-remove" />';
                }
                echo '</td><td>' . $ab['examiner_1'] . '<br />' . $ab['examiner_2'] . '</td>';
                echo '<td><a href="' . $this->url_lang . $this->file_url . 'Note-melden/' . $ab['id'] . '" class="btn btn-info"><span class="glyphicon glyphicon-print" aria-hidden="true"></span> ' . vars('eva_form') . '</a></td></tr>';
            }
        }
        echo '</table>';
        require_once($url_ftp . 'templates/bottom.php');

    }

    /**
     * @param array<int, bool> $zulassung_required
     * @param array<int, bool> $meldung_required
     * @param array<int, bool> $questionnaire_required
     * @param array<int, bool> $ab_central_upload
     * @param array<int, bool> $expose_required
     * @param array<int, int> $ab_type_duration
     * @param array<int, string> $ab_duration_unit
     * @param array<int, array<string, mixed>>|null $ongoingTheses
     * @throws DateMalformedStringException
     */
    public function renderOngoing(
        bool                 $display_own,
        bool                 $display_only_thesis_supervisor_examinor,
        ThesisOverviewStatus $show,
        array|null           $ongoingTheses,
        array                $zulassung_required,
        array                $meldung_required,
        array                $questionnaire_required,
        array                $ab_central_upload,
        array                $expose_required,
        array                $ab_type_duration,
        array                $ab_duration_unit
    ): void {
        global $url, $date_now, $userdata, $config, $url_ftp;
        $this->renderTopChairView($display_own, $show, $display_only_thesis_supervisor_examinor);
        $config['js'] = '<script src="' . $url . 'js/jquery.tablesorter.min.js"></script>
                            <script>
                            $(document).ready(function() {
                                // Define the custom parser for "Beginn: DD.MM.YYYY" dates
                                $.tablesorter.addParser({
                                    id: "dates",
                                    is: function() {
                                        // Prevent auto-detection
                                        return false;
                                    },
                                    format: function(s) {
                                        // Extract the date part from the string
                                        let matches = s.match(/Beginn: (\d{2})\.(\d{2})\.(\d{4})/);
                                        if (matches && matches.length > 3) {
                                            // Construct a sortable timestamp from the date parts
                                            return new Date(matches[3], matches[2] - 1, matches[1]).getTime();
                                        }
                                        return 0; // Fallback for non-matching strings
                                    },
                                    type: "numeric" // Sort as numeric values
                                });
                            
                                // Initialize tablesorter on your table
                                $("#sortableTable").tablesorter({
                                    theme: "default",
                                    headers: {
                                        0: { sorter: "text" },
                                        1: { sorter: "dates" },
                                        2: { sorter: "text" },
                                        3: { sorter: "text" },
                                        4: { sorter: false }, 
                                        5: { sorter: false }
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
                            });
                            </script>';
        echo '<table class="table table-striped" id="sortableTable">';
        echo '<thead><tr><th class="sortable">Student / ' . vars('thema') . '</th><th class="sortable">' . vars('zeitraum') . '</th><th class="sortable">' . vars('betreuer_arbeit') . '</th><th class="sortable">' . vars('examiner') . '</th><th>Status</th><th>' . vars('aktion') . '</th></tr></thead>';
        if (!$ongoingTheses) {
            echo '<tr><td colspan="6">' . $show->toZeroEntriesVars() . '</td></tr>';
        } else {
            foreach ($ongoingTheses as $ab) {
                $date_beginn = new DateTime($ab['date_beginn']);
                $date_end = $ab['date_end'] ? new DateTime($ab['date_end']) : modify_date_regulations($date_beginn, $ab_type_duration[$ab['type']], $ab_duration_unit[$ab['type']]);
                $verl = false;
                if (!is_null($ab['verlaengerung_final'])) {
                    $date_verl = new DateTime($ab['verlaengerung_final']);
                    #if ($date_verl > $date_end) {
                    $verl = true;
                    #}
                }
                echo '<tr><td>' . $ab['lastname'] . ', ' . $ab['firstname'] . '<br />' . $this->study_type_select[$ab['type']] . '<br />' . htmlspecialchars_decode((string)$ab['title_temp']) . '</td>';
                echo '<td>' . vars('begin') . ': ' . $date_beginn->format('d.m.Y');
                if ($date_now > $date_end) {
                    echo '<span class="glyphicon glyphicon-alert text-danger" aria-hidden="true" title="Bearbeitungszeit!"></span>';
                }
                if ($ab['verlaengerung_req'] > 0 and !$verl) {
                    echo '<br />' . vars('verlängerung_bean');
                }

                if ($verl) {
                    echo '<br />Mod. ' . vars('due_date') . ': ' . (isset($date_verl) ? $date_verl->format('d.m.Y') : 'Not set');
                    //echo '<br />Mod. ' . vars('due_date') . ': ' . $date_verl->format('d.m.Y');
                } else {
                    echo '<br />' . vars('due_date') . ':  ' . $date_end->format('d.m.Y');
                }
                echo '</td>';
                echo '<td>' . $ab['betreuer_name'];
                if (!empty($ab['betreuer_2_name'])) {
                    echo '<br>2: ' . $ab['betreuer_2_name'];
                }
                echo '</td>';
                echo '<td>' . (isset($ab['pruefer_1']) ? $ab['examiner_1'] : '') . '<br />' . (isset($ab['examiner_2']) ? '2: ' . $ab['examiner_2'] : '') . '</td>';
                echo '<td>';
                if ($ab['student_approved'] == 0 and $meldung_required[$ab['type']]) {
                    echo '<span class="glyphicon glyphicon-time text-warning" aria-hidden="true" title="' . $this->ab_status[0] . '"></span>';
                } elseif (($zulassung_required[$ab['type']] and $ab['status'] == 2) or ($zulassung_required[$ab['type']] == false and $ab['status'] == 1) or $meldung_required[$ab['type']] == false) {
                    echo '<span class="glyphicon glyphicon-ok text-success" aria-hidden="true" title="' . $this->ab_status[2] . '"></span>';
                } else {
                    echo '<span class="glyphicon glyphicon-cog" aria-hidden="true" title="' . $this->ab_status[$ab['status']] . '"></span>';
                }
                echo '</td>';
                echo '<td>';
                echo '<div class="btn-group">
                            <button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                            ' . vars('aktion') . ' <span class="caret"></span> </button> <ul class="dropdown-menu">';

                if ($ab['status'] > 0) {
                    if ($meldung_required[$ab['type']]) {
                        echo '<li><a class="amenu" href="' . $this->url_lang . $this->file_url . 'melden/' . $ab['id'] . '"><span class="glyphicon glyphicon-print" aria-hidden="true"></span> ' . vars('details') . '</a></li>';
                    }
                    if ($ab['student_approved'] == 0) {
                        echo '<li><a class="amenu" href="' . $this->url_lang . $this->file_url . '?reminder=' . $ab['id'] . '"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('reminder') . ' </a></li>';
                    }

                    # comment on extension request only for type 2
                    if ($ab['verlaengerung_typ'] == 2 and empty($ab['verlaengerung_comment']) and !empty($ab['verlaengerung_req'])) {
                        echo '<li><a class="amenu" href="' . $this->url_lang . $this->file_url . 'Extension/' . $ab['id'] . '"><span class="glyphicon glyphicon-alert" aria-hidden="true"></span> ' . vars('comment_on_extension') . '</a></li>';
                    }
                    if (($ab['student_approved'] == 1 and (($zulassung_required[$ab['type']] and $ab['status'] == 2) or !$zulassung_required[$ab['type']])) or (!$meldung_required[$ab['type']] and !$zulassung_required[$ab['type']])) {
                        if ($questionnaire_required[$ab['type']]) {
                            echo '<li><a class="amenu" href="' . $this->url_lang . $this->file_url . 'Questionnaire/' . $ab['id'] . '"><span class="glyphicon glyphicon-equalizer" aria-hidden="true"></span> ' . vars('questionnaire') . '</a></li>';
                        }
                        // status = -4 uploaded not graded;
                        if ($ab_central_upload[$ab['type']]) {
                            if ($ab['thesis_version'] == 1) {
                                echo '<li><a class="amenu" href="' . $this->url_lang . $this->file_url . 'Note-melden/' . $ab['id'] . '"><span class="glyphicon glyphicon-bullhorn" aria-hidden="true"></span> ' . ((empty($ab['grade']) && empty($ab['grade_tumonline'])) ? vars('grade_sub') : vars('eva_form')) . '</a></li>';
                                if ($expose_required[$ab['type']] && $ab['exposeconfirmation'] != '1') {
                                    echo '<li><a class="amenu" href="' . $this->url_lang . $this->file_url . 'Confirm-Expose/' . $ab['id'] . '"><span class="glyphicon glyphicon-exclamation-sign" aria-hidden="true"></span> ' . vars('Expose') . '</a></li>';
                                }
                            }
                        } else {
                            // status = 2 ongoing;
                            echo '<li><a class="amenu" href="' . $this->url_lang . $this->file_url . 'Note-melden/' . $ab['id'] . '"><span class="glyphicon glyphicon-bullhorn" aria-hidden="true"></span> ' . ((empty($ab['grade']) && empty($ab['grade_tumonline'])) ? vars('grade_sub') : vars('eva_form')) . '</a></li>';
                            if ($expose_required[$ab['type']] && $ab['exposeconfirmation'] != '1') {
                                echo '<li><a class="amenu" href="' . $this->url_lang . $this->file_url . 'Confirm-Expose/' . $ab['id'] . '"><span class="glyphicon glyphicon-exclamation-sign" aria-hidden="true"></span> ' . vars('Expose') . '</a></li>';
                            }
                        }
                        /*
                        if ($meldung_required[$ab['type']] AND !$verl AND empty($ab['grade_tumonline'])) {
                            echo '<li><a class="amenu" href="' . $url_lang . $file_url . 'Verlaengerung/' . $ab['id'] . '"><span class="glyphicon glyphicon-alert" aria-hidden="true"></span> '.vars('bearbeit_verl').'</a></li>';
                        }*/
                        if ($ab['status'] < 3 and $ab['thesis_version'] == 1 and ($ab['betreuer'] == $userdata['username'] or $ab['betreuer_2'] == $userdata['username'] or $ab['pruefer_1'] == $userdata['username'] or $ab['pruefer_2'] == $userdata['username'])) {
                            echo '<li><a href="' . $this->url_lang . $this->file_url . 'download_thesis/' . $ab['id'] . '"><span class="glyphicon glyphicon-download-alt" aria-hidden="true"></span>Download Thesis</a></li>';
                        }
                    }
                    if (($ab['pruefer_1'] == $userdata['username'] or $ab['pruefer_2'] == $userdata['username']) and $ab['status'] < 3 and ($ab['grade'] > 0 or ($ab['grade_tumonline']) > 0)) {
                        echo '<li><a class="amenu" href="' . $this->url_lang . $this->file_url . '?confirm_grade=' . $ab['id'] . '"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('confirm_grade') . '</a></li>';
                    }
                    if ($ab['status'] == 1) {
                        echo '<li><a class="amenu" href="' . $this->url_lang . $this->file_url . 'Loeschen/' . $ab['id'] . '"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('reg_delete') . '</a></li>';
                    }
                }
                echo '</ul></div></td></tr>';
            }
        }

        echo '</table>';


        echo '<h4>' . vars('legend') . '</h4>';
        echo '<p><span class="glyphicon glyphicon-time text-warning" aria-hidden="true" title="' . $this->ab_status[0] . '"></span> ' . $this->ab_status[0] . '</p>';
        echo '<p><span class="glyphicon glyphicon-cog" aria-hidden="true" title="' . $this->ab_status[1] . '"></span> ' . $this->ab_status[1] . '</p>';
        echo '<p><span class="glyphicon glyphicon-ok text-success" aria-hidden="true" title="' . $this->ab_status[2] . '"></span> ' . $this->ab_status[2] . '</p>';
        require_once($url_ftp . 'templates/bottom.php');

    }

    /**
     * @param bool $display_own Whether to display the user's own theses
     * @param ThesisOverviewStatus $show The status filter to apply when displaying theses
     * @param array<int, array<string, mixed>>|null $pendingThesesUserChair Array of pending thesis data from the user's chair, or null if none
     * @param array<int, array<string, mixed>>|null $pendingThesesNotUserChair Array of pending thesis data from other chairs, or null if none
     * @param bool $display_only_thesis_supervisor_examinor Whether to display only thesis supervisor/examiner related items (default: false)
     *
     * @return void
     *
     * @global string $url_ftp Global FTP URL used for including template files
     */
    public function renderPending(bool $display_own, ThesisOverviewStatus $show, array|null $pendingThesesUserChair, array|null $pendingThesesNotUserChair, bool $display_only_thesis_supervisor_examinor = false): void
    {
        global $url_ftp;
        $this->renderTopChairView($display_own, $show, display_only_thesis_supervisor_examinor:$display_only_thesis_supervisor_examinor);
        echo '<h2>' . vars('theses_from_my_chair') . '</h2>';
        $this->renderThesesTable($pendingThesesUserChair, $show);
        echo '<h2>' . vars('theses_from_other_chairs') . '</h2>';
        $this->renderThesesTable($pendingThesesNotUserChair, $show);
        require_once($url_ftp . 'templates/bottom.php');
    }

    /**
     * @param array<int, array<string, mixed>>|null $theses Array of thesis data arrays containing student and thesis information, or null if no theses
     *                                                      Each thesis array should contain keys: 'lastname', 'firstname', 'type', 'title_en',
     *                                                      'examiner_1', 'examiner_2', 'grade_confirmed', 'id'
     * @param ThesisOverviewStatus $show The status filter used to determine the "no entries" message when theses array is empty
     *
     * @return void
     *
     * @global string $url Global URL used for generating action links
     */
    private function renderThesesTable(array|null $theses, ThesisOverviewStatus $show): void
    {
        global $url;
        echo '<table class="table table-striped">';

        echo '<thead><tr><th>Student</th><th>' . vars('thema') . '</th><th>' . vars('pruefer_1') . '</th><th>' . vars('confirmed') . '</th><th>' . vars('pruefer_2') . '</th><th>' . vars('confirmed') . '</th><th>' . vars('aktion') . '</th></tr></thead>';
        if (!$theses) {
            echo '<tr><td colspan="7">' . $show->toZeroEntriesVars() . '</td></tr>';
            echo '</table>';
            return;
        }
        foreach ($theses as $ab) {
            echo '<tr><td>' . $ab['lastname'] . ', ' . $ab['firstname'] . '</td>';
            echo '<td>' . $this->study_type_select[$ab['type']] . '<br />' . htmlspecialchars_decode((string)$ab['title_en']) . '</td>';
            echo '<td>' . $ab['examiner_1'] . '</td>';
            echo '<td>';
            if ($ab['grade_confirmed'] == 0 or $ab['grade_confirmed'] == 2) {
                echo '<span class="glyphicon glyphicon-time text-warning" aria-hidden="true" title="waiting"></span>';
            } else {
                echo '<span class="glyphicon glyphicon-ok text-success" aria-hidden="true" title="ok"></span>';
            }
            echo '</td>';
            echo '<td>' . $ab['examiner_2'] . '</td>';
            echo '<td>';
            if ($ab['grade_confirmed'] == 0 or $ab['grade_confirmed'] == 1) {
                echo '<span class="glyphicon glyphicon-time text-warning" aria-hidden="true" title="waiting"></span>';
            } else {
                echo '<span class="glyphicon glyphicon-ok text-success" aria-hidden="true" title="ok"></span>';
            }
            echo '</td>';
            echo '<td><a href="' . $url . $this->file_url . '?confirm_grade=' . $ab['id'] . '" class="btn btn-primary">' . vars('confirm') . '</a></td>';
            echo '</tr>';
        }
        echo '</table>';
    }

    /**
     * @param int|string $abid The thesis/assignment ID used for generating the reminder action URL
     * @param string $studentLastname The student's last name to display in the form
     * @param string $studentFirstname The student's first name to display in the form
     * @param string|null $thesisTitle The title of the thesis to display in the form, may be null
     *
     * @return PolyForm The initialized form object ready for rendering
     */
    public function renderReminderForm($abid, $studentLastname, $studentFirstname, $thesisTitle): PolyForm
    {
        global $url_ftp;

        $ab_form = new PolyForm();
        $ab_form->initialize($this->url_lang . $this->file_url . '?reminder=' . $abid, 'do');
        echo '<h2>' . vars('send_reminder') . '</h2>';
        echo '<p>' . vars('confirm_send_reminder') . '</p>';
        $ab_form->input_fixed(vars('student'), $studentLastname . ', ' . $studentFirstname);
        $ab_form->input_fixed(vars('title_temp'), htmlspecialchars_decode((string)$thesisTitle));
        $ab_form->transact(vars('reminder'), $this->url_lang . $this->file_url);

        return $ab_form;
    }

    /**
     * @param PolyForm $form The form object to be initialized and configured
     * @param array<string, mixed> $data Associative array containing thesis data with keys:
     *                                   'date_beginn', 'date_end', 'type', 'title_temp', 'lastname', 'firstname', 'matrikel'
     * @param array<int|string, int> $ab_type_duration Array mapping thesis types to their standard duration values
     * @param array<int|string, string> $ab_duration_unit Array mapping thesis types to their duration unit identifiers
     *
     * @return void
     *
     * @throws DateMalformedStringException
     * @global array $request Global request array containing database parameters for the extension ID
     */
    public function renderExtension(PolyForm $form, array $data, array $ab_type_duration, array $ab_duration_unit): void
    {
        global $request;
        $reason_validation = fn ($value) => (strlen((string)$value) > 200) ? vars('form_error_append_1') : 0;
        $extension_time_validation = fn ($value) => ((int)$value == 0) ? vars('error_durationsel') : 0;
        $date_beginn = new DateTime($data['date_beginn']);
        $date_end = $data['date_end'] ? new DateTime($data['date_end']) : modify_date_regulations($date_beginn, $ab_type_duration[$data['type']], $ab_duration_unit[$data['type']]);

        $form->initialize($this->url_lang . $this->file_url . 'Verlaengerung/' . $request['db']['verlaengerung'], 'do');
        echo '<h1>' . vars('bearbeitungzeit_verl') . '</h1>';
        echo '<p>' . vars('justify_proc') . '</p>';
        $form->input_fixed(vars('title_temp'), htmlspecialchars_decode((string)$data['title_temp']));
        $form->input_fixed(vars('name'), $data['lastname'] . ', ' . $data['firstname']);
        $form->input_fixed(vars('matrikel'), $data['matrikel']);
        $form->input_fixed(vars('date_beginn'), $date_beginn->format('d.m.Y'));
        $form->input_fixed(vars('date_abgabe'), $date_end->format('d.m.Y'));
        $form->add((new TextArea('verlaengerung_begruendung'))->setValidation($reason_validation)->setRequired());
        $form->add((new InputValidation('verlaengerung_req'))->setValidation($extension_time_validation)->setInputAddon(vars('Weeks'))->setRequired());
        $form->transact(vars('verl_bean'), $this->url_lang . $this->file_url);
    }

    /**
     * @param PolyForm $form The form object to be initialized and configured
     * @param array<string, mixed> $data Associative array containing thesis and extension data with keys:
     *                                   'date_beginn', 'date_end', 'type', 'title_temp', 'lastname', 'firstname',
     *                                   'verlaengerung_begruendung', 'verlaengerung_req'
     * @param array<int|string, int> $ab_type_duration Array mapping thesis types to their standard duration values
     * @param array<int|string, string> $ab_duration_unit Array mapping thesis types to their duration unit identifiers
     *
     * @return void
     *
     * @throws DateMalformedStringException
     * @global array $request Global request array containing database parameters for the extension ID
     */
    public function renderExtensionOther(PolyForm $form, array $data, array $ab_type_duration, array $ab_duration_unit): void
    {
        global $request;
        $date_beginn = new DateTime($data['date_beginn']);
        $date_now = new DateTime();
        $date_end = $data['date_end'] ? new DateTime($data['date_end']) : modify_date_regulations($date_beginn, $ab_type_duration[$data['type']], $ab_duration_unit[$data['type']]);

        $form->initialize($this->url_lang . $this->file_url . 'Extension/' . $request['db']['verlaengerung_other'], 'do');
        echo '<h1>' . vars('comment_on_extension') . '</h1>';

        echo '<div class="alert alert-info" role="alert">'; //#648 - note alert
        echo vars('note') . ': ' . vars('comment_declaration');
        echo '</div>';

        $form->input_fixed(vars('title_temp'), htmlspecialchars_decode((string)$data['title_temp']));
        $form->input_fixed(vars('name'), $data['lastname'] . ', ' . $data['firstname']);
        $form->input_fixed(vars('date_beginn'), $date_beginn->format('d.m.Y'));
        $form->input_fixed(vars('date_abgabe'), $date_end->format('d.m.Y'));
        $form->input_fixed(vars('verlaengerung_begruendung'), $data['verlaengerung_begruendung']);
        $form->input_fixed(vars('verlaengerung_req'), $data['verlaengerung_req'] . ' ' . vars('Weeks'));
        $form->add((new TextArea('comment'))->setValidation(fn ($value) => (empty($value) || strlen((string)$value) > 1000) ? vars('enter_valid_data') : 0)->setRequired());
        $form->transact(vars('confirm'), $this->url_lang . $this->file_url);
    }

    /**
     * Renders the form for reporting thesis grades
     *
     * @param string|int $studentid The student ID
     * @param array<string, mixed> $thesis Thesis data array
     * @param Thesis $thesis_obj Thesis object instance
     * @param string|int $ab_type Thesis type identifier
     * @param string|int $thesis_studiengang Study program identifier
     * @param bool $graded_presentation Whether presentation is graded
     * @param bool $ab_central_upload Whether central upload is enabled
     * @param bool $presentation_req Whether presentation is required
     * @param string $date_beginn Start date
     * @param array<int|string> $ab_type_duration Duration values for thesis types
     * @param array<string> $ab_duration_unit Duration units (days, weeks, months, etc.)
     * @param array<string, string> $grade_list Available grades for selection
     * @param DateTime|null $date_vortrag Presentation date (passed by reference)
     * @param DateTime|null $date_beurteilung Assessment date (passed by reference)
     * @param DateTime|null $date_abgabe Submission date (passed by reference)
     * @return PolyForm The configured form object
     * @throws DateMalformedStringException
     * @throws Exception
     */
    public function renderFormReportThesisGrade(
        string|int $studentid,
        array $thesis,
        Thesis $thesis_obj,
        string|int $ab_type,
        string|int $thesis_studiengang,
        $graded_presentation,
        $ab_central_upload,
        $presentation_req,
        string $date_beginn,
        array $ab_type_duration,
        array $ab_duration_unit,
        array $grade_list,
        &$date_vortrag,
        &$date_beurteilung,
        &$date_abgabe
    ): PolyForm {
        global $js_optional_section, $config, $request;
        $add_ab = new PolyForm();
        $add_ab->initialize($this->url_lang . $this->file_url . 'Note-melden/' . $studentid, 'submit');
        $config['js'] .= $js_optional_section;

        echo '<h1>'.vars('meldung_note').'</h1>';
        echo '<h3>'.vars('stu_data').'</h3>';
        $add_ab->input_fixed(vars('lastname'), $thesis['lastname']);
        $add_ab->input_fixed(vars('firstname'), $thesis['firstname']);
        $student_url = getStudentTUMOnlineURLViaThesis($thesis['matrikel'], $thesis['id'], true);
        $add_ab->input_fixed(vars('matrikel'), $student_url, url_text: $thesis['matrikel']);
        //$add_ab->input_fixed(vars('matrikel'), $thesis['matrikel']);
        $add_ab->input_fixed(vars('email'), $thesis['student_mail']);

        echo '<h3>'.vars('thesis').'</h3>';
        $add_ab->input_fixed(vars('ab_type'), $ab_type);
        $add_ab->input_fixed(vars('study_type'), $thesis_studiengang);
        $add_ab->input_fixed(vars('title_temp'), htmlspecialchars_decode((string) $thesis['title_temp']));
        echo '<div style="margin-left: 12%; padding-bottom: 3%;">'.vars('temp_title_helptext').'</div>';
        echo '<br>';
        $validate_title = fn ($value, $name) => strlen((string) $value) > 500 ? vars('max_500_chars') : 0;
        $language_thesis = $_POST['language_thesis'] ?? null;
        $add_ab->add((new TextArea('title_de'))->setValidation($validate_title)->setRequired($language_thesis == '1')->setDefaultValue($thesis['title_temp_de']));
        //only required if the thesis is in German
        $add_ab->add((new TextArea('title_en'))->setValidation($validate_title)->setRequired()->setDefaultValue($thesis['title_temp']));
        $add_ab->add(new Select('language_thesis', $this->filtered_ab_lang, false));
        $add_ab->add(new Select('grade', $grade_list, true));
        if ($graded_presentation) {
            $add_ab->add((new Select('grade_presentation', $grade_list, true)));
        }
        $add_ab->input_fixed(vars('betreuer_arbeit'), $thesis['betreuer_name']);
        if (isset($ab['betreuer_2']) && !empty($ab['betreuer_2'])) {
            $add_ab->input_fixed(vars('betreuer_2'), $thesis['betreuer_2_name']);
        }

        $add_ab->input_fixed(vars('pruefer_1'), $thesis['examiner_1']);

        if (!empty($ab['pruefer_2'])) {
            $add_ab->input_fixed(vars('pruefer_2'), $thesis['examiner_2']);
        }

        echo '<h3>'.vars('organiz').'</h3>';
        $add_ab->input_fixed(vars('date_beginn'), $date_beginn);
        $add_ab->input_fixed('date_due', $thesis_obj->printDeliveryDate($ab_type_duration, $ab_duration_unit));

        $valid_date_abgabe = function ($value, $fieldName) use (&$date_abgabe, &$date_beginn) {
            $date_abgabe = valid_date($value);
            return $date_abgabe < $date_beginn ? 1 : 0;
        };

        $valid_date_presentation = function ($value) use (&$date_vortrag, &$date_beginn) {
            $date_vortrag = valid_date($value);
            return $date_vortrag < $date_beginn ? 1 : 0;
        };


        $valid_date_beurteilung = function ($value) use (&$date_abgabe, &$date_beurteilung) {
            $date_beurteilung = valid_date($value);
            return $date_beurteilung < $date_abgabe ? 1 : 0;
        };

        /* $add_ab->input_fixed(vars('thesis_handed_in'), vars('yes'), 'thesis_handed_in');
         if (!$graded_presentation and !$presentation_req and $ab_central_upload and $thesis['thesis_version'] == 1) {
             $add_ab->input_fixed(vars('date_handin_upload'), format_date($thesis['date_abgabe']), 'date_abgabe');
             $date_abgabe =  valid_date($thesis['date_abgabe']);
         } else {
             if (empty($thesis['date_abgabe'])) {
                 $add_ab->add((new DateInput('date_abgabe'))->setValidation($valid_date_abgabe));
             } else {
                 $add_ab->input_fixed(vars('date_abgabe'), $thesis['date_abgabe'], 'date_abgabe');
                 $date_abgabe = new DateTime($thesis['date_abgabe']);
             }
             $add_ab->add((new DateInput('date_vortrag'))->setValidation($valid_date_presentation));
         }*/
        //old code. seems like doing the same thing in a lot of cases, i tried to simplify, if doesnt work - reverse
        if ($ab_central_upload and $thesis['thesis_version'] == 1) {
            $formatted_submission_date = null; // Initialize variable

            if (!empty($thesis['date_abgabe'])) {
                // 2. Create a DateTime object and format it into 'dd-mm-yyyy' format.
                $date_object = new DateTime($thesis['date_abgabe']);
                $formatted_submission_date = $date_object->format('d-m-Y');
            }
            if (!$graded_presentation and !$presentation_req) {
                $add_ab->input_fixed('thesis_handed_in', vars('yes'));
                //$add_ab->input_fixed('date_handin_upload', format_date($thesis['date_abgabe']));
                $add_ab->input_fixed('date_handin_upload', $formatted_submission_date);
                $date_abgabe =  new DateTime($thesis['date_abgabe']);
            } else {
                $add_ab->input_fixed('thesis_handed_in', vars('yes'));
                if (empty($thesis['date_abgabe'])) {
                    $add_ab->add((new DateInput('date_abgabe'))->setValidation($valid_date_abgabe));
                } else {
                    //$add_ab->input_fixed(vars('date_abgabe'), $thesis['date_abgabe']);
                    $add_ab->input_fixed(vars('date_abgabe'), $formatted_submission_date);
                    $date_abgabe =  new DateTime($thesis['date_abgabe']);
                }        $add_ab->add((new DateInput('date_vortrag'))->setValidation($valid_date_presentation));
            }
        } else {
            if (!$graded_presentation and !$presentation_req) {
                $add_ab->input_fixed('thesis_handed_in', vars('yes'));
                if (empty($thesis['date_abgabe'])) {
                    $add_ab->add((new DateInput('date_abgabe'))->setValidation($valid_date_abgabe));
                } else {
                    $add_ab->input_fixed(vars('date_abgabe'), format_date($thesis['date_abgabe']));
                    $date_abgabe =  new DateTime($thesis['date_abgabe']) ;
                }
            } else {
                $add_ab->input_fixed('thesis_handed_in', vars('yes'));
                if ($thesis['date_abgabe'] == null) {
                    $add_ab->add((new DateInput('date_abgabe'))->setValidation($valid_date_abgabe));
                } else {
                    $add_ab->input_fixed(vars('date_abgabe'), format_date($thesis['date_abgabe']));
                    $date_abgabe =  new DateTime($thesis['date_abgabe']);
                }        $add_ab->add((new DateInput('date_vortrag'))->setValidation($valid_date_presentation));
            }
        }
        $add_ab->add((new DateInput('date_beurteilung'))->setValidation($valid_date_beurteilung));

        if (isset($_POST['date_beurteilung'])) {
            $temp_date = valid_date($_POST['date_beurteilung']);
            $date_beurteilung = $temp_date !== false ? $temp_date : null;
        }
        echo '<p>'.vars('report_grade_infotext').'</p>';
        $add_ab->transact(vars('note_melden'), $this->url_lang . $this->file_url);
        return $add_ab;
    }

    /**
     * @param string $url_lang Language URL prefix
     * @param string $file_url Base file URL
     * @param string $session_type Session variable name/key
     * @param mixed $vars Data to store in session
     * @param string|null $additional_link Optional additional URL segment
     * @return void
     */
    public function sessionRedirect($url_lang, $file_url, $session_type, mixed $vars, $additional_link = null): void
    {
        $_SESSION[$session_type] = $vars;
        redirect($url_lang . $file_url. $additional_link);
    }

    /**
     * @param string $url_lang Language URL prefix
     * @param string $file_url Base file URL
     * @param string $url_ftp FTP URL (currently unused)
     * @param array<string, mixed> $request Request data containing database info
     * @param array<string, mixed> $data Thesis data array
     * @return PolyForm The configured form object
     */
    public function renderDelete($url_lang, $file_url, $url_ftp, $request, $data): PolyForm
    {
        $abdel = new PolyForm();
        $abdel->initialize($url_lang . $file_url . 'Loeschen/' . $request['db']['delete'], 'do');
        if ($data['status'] == 3) {
            echo '<h1>'.vars('bewertung_zurücknehmen').'</h1>';
            echo '<p>'.vars('eva_withdraw').'</p>';
            $button_text = vars('ja_withdraw');
            $abdel->input_fixed(vars('title_de'), htmlspecialchars_decode((string) $data['title_de']));
        } else {
            echo '<h1>'.vars('reg_delete').'</h1>';
            echo '<p>'.vars('reg_reason').'</p>';
            $button_text = vars('ja_meldung');
            $abdel->input_fixed(vars('title_temp'), htmlspecialchars_decode((string) $data['title_temp']));
        }
        $abdel->input_fixed(vars('name'), $data['lastname'] . ', ' . $data['firstname']);
        $abdel->transact($button_text, $url_lang . $file_url);
        return $abdel;
    }

    /**
     * @param string $url_lang Language URL prefix
     * @param string $file_url Base file URL
     * @param array<string, mixed> $thesis_data Thesis data array
     * @param array<int|string, string> $goals Goals array (goalid => goal)
     * @param array<int|string, array<int|string, string>> $objectives Objectives nested array
     * @param array<int|string, array<int|string, array<int|string, string>>> $questions Questions nested array
     * @param array<int|string, array<int|string, array<int|string, array<int|string, string>>>> $answers Answers nested array
     * @param array<int|string, mixed> $selected_answers Selected answers array
     * @return PolyForm The configured form object
     */
    public function renderQuestionnaireForm($url_lang, $file_url, $thesis_data, $goals, $objectives, $questions, $answers, $selected_answers): PolyForm
    {
        $questionnaire_form = new PolyForm();
        $questionnaire_form->initialize($url_lang . $file_url . "Questionnaire/" . $thesis_data['id']);

        echo '<input type="hidden" name="submit" value="true">';
        echo '<h1>' . vars('questionnaire') . '</h1>';
        echo '<h2>' . $thesis_data['title_temp'] . ' - ' . $thesis_data['lastname'] . ', ' . $thesis_data['firstname'] . '</h2>';
        foreach ($goals as $goalid => $goal) {
            echo '<br>';
            echo '<h3>' . vars('goal') . ': ' . $goal . '</h3>';
            foreach ($objectives[$goalid] as $obj_key => $objective) {
                echo '<h4>' . vars('objective') . ': ' . $objective . '</h4>';
                echo '<br>';
                foreach ($questions[$goalid][$obj_key] as $question_key => $question) {
                    $question_answers = $answers[$goalid][$obj_key][$question_key];
                    $radio = new Radio(
                        $question_key,
                        array_map(fn ($key) => vars("option" . $key) . ' - ' . $question_answers[$key], array_keys($question_answers)),
                    );
                    if (isset($selected_answers[$question_key])) {
                        $radio->setDefaultValue($selected_answers[$question_key]);
                    }
                    $radio->setTitle($question);
                    $questionnaire_form->add($radio);
                }
            }
        }
        $questionnaire_form->transact(vars('submit'), $url_lang . $file_url);
        return $questionnaire_form;
    }

    /**
     * @param string $url_lang Language URL prefix
     * @param string $file_url Base file URL
     * @param string $url_ftp FTP URL (currently unused)
     * @param array<string, mixed> $expose_data Expose data array
     * @return PolyForm The configured form object
     */
    public function renderExposeForm($url_lang, $file_url, $url_ftp, $expose_data): PolyForm
    {
        $expose_form = new PolyForm();
        echo '<h1>Expose</h1>';
        echo '<h2>'.vars('title').' - ' . $expose_data['lastname'] . ', ' . $expose_data['firstname'] . '</h2>';
        echo content('172');
        $expose_form->initialize('', 'submit');
        $expose_form->input_hidden('confirm', '1');
        $expose_form->transact(vars('confirm'), $url_lang . $file_url);

        return $expose_form;
    }
    /**
     * @param string $url_lang Language URL prefix
     * @param string $file_url Base file URL
     * @param string $url_ftp FTP URL path
     * @param array<int|string, string> $study_type Study type definitions
     * @param array<int|string, string> $ab_type_def Thesis type definitions
     * @param array<int|string, string> $ab_lang Available languages
     * @param array<string, mixed> $userdata User data array
     * @param array<int|string, int> $ab_type_duration Duration values for thesis types
     * @param array<int|string, string> $ab_duration_unit Duration units
     * @param array<int, string> $yesno Yes/No options array
     * @param array<string, mixed> $ab Thesis data array
     * @return void
     * @throws DateMalformedStringException
     */
    public function renderReportNewTable($url_lang, $file_url, $url_ftp, $study_type, $ab_type_def, $ab_lang, $userdata, $ab_type_duration, $ab_duration_unit, $yesno, $ab): void
    {
        require_once($url_ftp . 'templates/top.php');
        echo '<h1 style="margin-top: 50px;">' . vars('reg_thesis') . '</h1>';
        echo '<h2>' . $ab_type_def[$ab['type']] . ' ' . vars('im_studiengang') . ' ' . $study_type[$ab['type']] . '</h2>';
        echo '<h3>' . vars('student') . '</h3>';
        echo '<table class="table table-bordered">';
        echo '<tr><th class="col-xs-3">' . vars('lastname') . '</th><td>' . $ab['lastname'] . '</td></tr>';
        echo '<tr><th class="col-xs-3">' . vars('firstname') . '</th><td>' . $ab['firstname'] . '</td></tr>';
        $student_url = getStudentTUMOnlineURLViaThesis($ab['matrikel'], $ab['id']);
        echo '<tr><th>' . vars('matrikel') . '</th><td>' . $student_url . '</td></tr>';
        echo '</table>';
        echo '<h3>' . vars('work') . '</h3>';
        echo '<table class="table table-bordered">';
        echo '<tr><th class="col-xs-3">' . vars('title_temp') . '</th><td>' . htmlspecialchars_decode((string)$ab['title_temp']) . '</td></tr>';
        echo '<tr><th>' . vars('language_thesis') . '</th><td>' . $ab_lang[$ab['language']] . '</td></tr>';#732 - language in details
        echo '<tr><th>' . vars('lehrstuhl') . '</th><td>' . htmlspecialchars_decode((string)$userdata['org_name']) . '</td></tr>';
        echo '<tr><th>' . vars('betreuer_arbeit') . '</th><td>';
        echo getFullNameByUsername($ab['betreuer']);
        if (!empty($ab['betreuer_2'])) {
            echo '; ' . getFullNameByUsername($ab['betreuer_2']);
        }
        echo '</td></tr>';

        echo '<tr><th>' . vars('examiner') . '</th><td>' . getFullNameByUsername($ab['pruefer_1']);
        if (!empty($ab['pruefer_2'])) {
            echo '; ' . getFullNameByUsername($ab['pruefer_2']);
        }
        echo '</td></tr>';
        $date_beginn = new DateTime($ab['date_beginn']);
        echo '<tr><th>' . vars('date_beginn') . '</th><td>' . $date_beginn->format('d.m.Y') . '</td></tr>';
        echo '<tr><th>' . vars('date_due') . '</th><td>';

        if (!is_null($ab['verlaengerung_final'])) {
            $date_verl = new DateTime($ab['verlaengerung_final']);
            echo $date_verl->format('d.m.Y');
            echo ' (' . vars('extented') . ')';
        } else {
            $date_end = $ab['date_end'] ? new DateTime($ab['date_end']) : modify_date_regulations($date_beginn, $ab_type_duration[$ab['type']], $ab_duration_unit[$ab['type']]);
            echo $date_end->format('d.m.Y');
        }
        echo '</td></tr>';

        echo '<tr><th>' . vars('date_abgabe') . '</th><td>';
        if (!is_null($ab['date_abgabe'])) {//#981 - show submission date if it exists
            $submission_date = new DateTime($ab['date_abgabe']);
            echo $submission_date->format('d.m.Y');
        } else {
            echo vars('no_data');
        }
        echo '</td></tr>';

        echo '<tr><th>' . vars('date_vortrag') . '</th><td>';
        if (!empty($ab['date_vortrag'])) {
            $date_vortrag = new DateTime($ab['date_vortrag']);
            echo $date_vortrag->format('d.m.Y');
        } else {
            echo vars('no_data');
        }
        echo '</td></tr>';

        echo '<tr><th>' . vars('date_beurteilung') . '</th><td>';
        if (!empty($ab['date_beurteilung'])) {
            $date_beurteilung = new DateTime($ab['date_beurteilung']);
            echo $date_beurteilung->format('d.m.Y');
        } else {
            echo vars('no_data');
        }
        echo '</td></tr>';

        if ($ab['additional_data_link'] != '') {
            echo '<tr><td>' . vars('sync_n_share') . '</td><td>' . $ab['additional_data_link'] . '</td></tr>';
        }
        echo '<tr><th>' . vars('sperrvermerk') . '</th><td>' . $yesno[$ab['sperrvermerk']] . '</td></tr>';

        echo '</table>';

        echo '<h3>' . vars('comp_coll') . '</h3>';
        echo '<table class="table table-bordered">';
        echo '<tr><th>' . vars('coop_p') . '</th><td>' . $yesno[$ab['cooperative']] . '</td></tr>';
        if ($ab['cooperative'] == 1) {
            echo '<tr><td>' . vars('comp_name') . '</td><td>' . $ab['company_name'] . '</td></tr>';
            echo '<tr><td>' . vars('comp_type') . '</td><td>' . $ab['company_type'] . '</td></tr>';
            if (!empty($ab['comp_sup_name'])) {
                echo '<tr><td>' . vars('comp_sup_name') . '</td><td>' . $ab['comp_sup_name'] . '</td></tr>';
            }
            if (!empty($ab['comp_sup_mail'])) {
                echo '<tr><td>' . vars('comp_sup_mail') . '</td><td>' . $ab['comp_sup_mail'] . '</td></tr>';
            }
        }

        echo '<tr><th>' . vars('coop_p_ext') . '</th><td>' . $yesno[$ab['external_uni']] . '</td></tr>';
        if ($ab['external_uni'] == 1) {
            echo '<tr><td>' . vars('ext_uni_name') . '</td><td>' . $ab['ext_uni_name'] . '</td></tr>';
            echo '<tr><td>' . vars('ext_sup_name') . '</td><td>' . $ab['ext_sup_name'] . '</td></tr>';
            if (!empty($ab['ext_sup_mail'])) {
                echo '<tr><td>' . vars('ext_sup_mail') . '</td><td>' . $ab['ext_sup_mail'] . '</td></tr>';
            }
        }

        echo '</table>';

        echo '<div class="noprint"><a onclick="window.print()" class="btn btn-info"><span class="glyphicon glyphicon-print" aria-hidden="true"></span> ' . vars('drucken') . '</a> <a href="' . $url_lang . $file_url . '" class="btn btn-secondary">' . vars('back') . '</a></div>';

        require_once($url_ftp . 'templates/bottom.php');
    }

    /**
     * @param array<string, mixed> $request Request data array
     * @param string $url_lang Language URL prefix
     * @param string $file_url Base file URL
     * @param array<string, mixed> $userdata User data array
     * @param int $form_number Form step number (1, 2, or 3)
     * @param array<string, mixed>|null $student_found Student data if found
     * @param array<int>|null $student_current_studies Current study programs
     * @param array<int|string, string>|null $study_type_select Study type selection options
     * @param mixed|null $form_2_data Form 2 data object
     * @param array<int|string, bool>|null $double_title Double title configuration
     * @param array<int|string, bool>|null $initial_language Initial language configuration
     * @param array<int|string, string>|null $filtered_ab_lang Filtered language options
     * @param array<int|string, int>|null $two_examiners Two examiners configuration
     * @param array<int|string, string>|null $pruefberechtigte Authorized examiners
     * @param array<int|string, bool>|null $sperrvermerk Confidentiality note configuration
     * @param array<int, string>|null $yesno_options Yes/No options
     * @param array<int|string, string>|null $comp_op Company operation options
     * @param array<int|string, string>|null $comp_type Company type options
     * @return PolyForm|bool The configured form object or false on error
     */
    public function renderCreateThesisForm(
        $request,
        $url_lang,
        $file_url,
        $userdata,
        $form_number,
        $student_found = null,
        $student_current_studies = null,
        $study_type_select = null,
        $form_2_data = null,
        $double_title = null,
        $initial_language = null,
        $filtered_ab_lang = null,
        $two_examiners = null,
        $pruefberechtigte = null,
        $sperrvermerk = null,
        $yesno_options = null,
        $comp_op = null,
        $comp_type = null
    ): PolyForm|bool {
        global $config, $js_optional_section;
        if ($form_number == 1) {
            $add_ab = new PolyForm();
            echo '<h2>' . vars('absch_melden') . '</h2>';
            echo '<p class="py-3">' . vars('first_step') . '</p>';
            $add_ab->initialize($url_lang . $file_url . 'melden/', 'apply');
            $add_ab->add((new InputValidation('matrikel'))
                ->setValidation(fn ($value) => empty($request['post']['matrikel']) or strlen((int)$request['post']['matrikel']) != 7 ? vars('correct_entries') : 0)->setRequired());

            $add_ab->transact(vars('stu_search'), $url_lang . $file_url);
            return $add_ab;
        }
        if ($form_number == 2) {
            $config['js'] .= $js_optional_section;
            $add_ab1 = new PolyForm();
            $add_ab1->initialize($url_lang . $file_url . 'melden/', 'step1');
            $add_ab1->input_hidden('apply', 'true');
            $add_ab1->input_hidden('csrf_token_apply', $request['sess']['csrf_token_apply']);
            echo '<h2>' . vars('absch_melden') . '</h2>';
            $add_ab1->input_hidden('apply', 'true');
            $add_ab1->input_hidden('matrikel', $student_found['matrikel'] ?? '');

            echo '<h3>' . vars('stu_data') . '</h3>';
            $add_ab1->input_fixed(vars('lastname'), $student_found['lastname'] ?? '');
            $add_ab1->input_fixed(vars('firstname'), $student_found['firstname'] ?? '');
            $add_ab1->input_hidden('matrikel', $student_found['matrikel'] ?? '');

            $available_ab = [];
            foreach ($student_current_studies ?? [] as $thisid) {
                $available_ab[$thisid] = $study_type_select[$thisid] ?? '';
            }
            $valid_type = function ($value) use ($study_type_select, $student_current_studies) {
                if ($value == 0
                    or $study_type_select === null
                    or !array_key_exists($value, $study_type_select)
                    or $student_current_studies === null
                    or !in_array($value, $student_current_studies)
                ) {
                    return 1;
                } else {
                    return 0;
                }
            };
            $add_ab1->add((new Select('type', $available_ab))->setValidation($valid_type));
            $add_ab1->transact(vars('melden'), $url_lang . $file_url);
            return $add_ab1;
        }
        if ($form_number == 3) {
            $add_ab2 = new PolyForm();
            $add_ab2->initialize($url_lang . $file_url . 'melden/', 'step2');
            $add_ab2->input_hidden('apply', 'true');
            $add_ab2->input_hidden('csrf_token_apply', $request['sess']['csrf_token_apply']);
            $add_ab2->input_hidden('step1', 'true');
            $add_ab2->input_hidden('csrf_token_step1', $request['sess']['csrf_token_step1']);
            $add_ab2->input_hidden('apply', 'true');
            if (isset($student_found['lastname'], $student_found['firstname'], $student_found['matrikel'])) {
                $form_2_data->input_hidden(vars('lastname'), $student_found['lastname']);
                $form_2_data->input_hidden(vars('firstname'), $student_found['firstname']);
                $add_ab2->input_hidden('matrikel', $student_found['matrikel']);
            }
            $add_ab2->input_hidden('type', $request['post']['type']);

            echo '<h3>' . vars('thesis') . '</h3>';

            $valid_title = fn ($value) => (strlen((string) $value) <= 500) ? 0 : vars('max_500_chars');

            $requestType = $request['post']['type'] ?? null;

            //if ($double_title[$request['post']['type']])

            if (($double_title[$requestType] ?? false)) {
                $add_ab2->add((new FormField('title_temp_de'))->setValidation($valid_title));
            }

            $add_ab2->add((new FormField('title_temp'))->setValidation($valid_title));

            if ($initial_language[$request['post']['type']] ?? false) {
                $add_ab2->add(new Select('language', $filtered_ab_lang, true));
            }

            $valid_supervisor = function ($value, $name) {
                $supervisor_data = get_tum_credentials($value);
                if (!$supervisor_data) {
                    return vars('valid_mail');
                } else {
                    return 0;
                }
            };
            $valid_supervisor_2 = function ($value, $name) {
                $supervisor_data = get_tum_credentials($value);
                if (!$supervisor_data) {
                    return vars('valid_mail');
                } else {
                    return 0;
                }
            };

            $add_ab2->input_fixed(vars('anmelder'), $userdata['lastname'] . ', ' . $userdata['firstname']);
            $add_ab2->add((new FormField('betreuer_arbeit'))->setValidation($valid_supervisor)->setRequired(false)->setHelpText(vars('email_tum_anmelder')));
            $add_ab2->add((new FormField('betreuer_arbeit_2'))->setValidation($valid_supervisor_2)->setRequired(false)->setHelpText(vars('email_tum')));


            echo '<h3>' . vars('examiner') . '</h3>';


            //if ($two_examiners[$request['post']['type']] == 1)
            if (($two_examiners[$requestType] ?? 0) == 1) {

                $add_ab2->add((new Select('pruefer_1', $pruefberechtigte, true, true)));
                $add_ab2->add((new Select('pruefer_2', $pruefberechtigte, true, true)));

            } elseif ($two_examiners[$request['post']['type']] == 2) {

                $add_ab2->add((new Select('pruefer_1', $pruefberechtigte, true, true)));

            } else {

                $add_ab2->add((new Select('pruefer_1', $pruefberechtigte, true, true)));
                $add_ab2->add((new Select('pruefer_2', $pruefberechtigte, true, true))->setRequired(false)->setInputAddon(vars('optional')));

            }

            echo '<p>' . vars('examiner_informed') . '</p>';

            echo '<h3>' . vars('organiz') . '</h3>';
            $valid_date = function ($value, $name) {
                $date_beginn_DT = valid_date($value);
                $date_limitvalidation_past = new DateTime('2 month ago');
                $date_limitvalidation_future = new DateTime('+ 2 weeks');
                assert($date_beginn_DT !== false, "invalid dates should already be filtered by default by the DateInput field");

                if ($date_beginn_DT <= $date_limitvalidation_past) {
                    return "Max. 2 months ago";
                } elseif ($date_beginn_DT >= $date_limitvalidation_future) {
                    return "Max. in 2 weeks";
                } else {
                    return 0;
                }
            };
            $add_ab2->add((new DateInput('date_beginn'))->setValidation($valid_date));

            if (($sperrvermerk[$request['post']['type']] ?? false)) {

                $add_ab2->add((new Radio('sperrvermerk', $yesno_options))->setHelpText(vars('sperrvermerk_remark')));

            }

            $valid_name = function ($data, $name) {
                $data = htmlspecialchars(strip_tags(trim((string)$data)), ENT_QUOTES, 'UTF-8');
                if (strlen($data) > 255) {
                    return vars('too_long_max_255');
                }
                return 0;
            };
            $valid_email = function ($data) {
                if (!filter_var($data, FILTER_VALIDATE_EMAIL)) {
                    return vars('enter_valid_email');
                } else {
                    return 0;
                }

            };
            echo '<h3>' . vars('coop_p') . '</h3>';
            $add_ab2->optional_section('comp_coll', [
                (new TextArea('comp_name'))->setValidation($valid_name),
                new Radio('comp_op', $comp_op),
                new Radio('comp_type', $comp_type),
                (new FormField('comp_sup_name'))->setValidation($valid_name)->setRequired(false),
                (new FormField('comp_sup_mail'))->setValidation($valid_email)->setRequired(false)

            ]);

            #531 coop partner external uni
            #note: keeping same var as comp_call (Cooperation) does not work with a new optional section.
            echo '<h3>' . vars('coop_p_ext') . '</h3>';
            $add_ab2->optional_section('ext_uni', [
                (new TextArea('ext_uni_name'))->setValidation($valid_name),
                (new FormField('ext_sup_name'))->setValidation($valid_name),
                (new FormField('ext_sup_mail'))->setValidation($valid_email)->setRequired(false) //#656 optional email
            ]);

            echo '<p>' . vars('supervisor_confirmation') . '</p>';
            $add_ab2->transact(vars('melden'), $url_lang . $file_url);
            return $add_ab2;
        }
        return false;
    }

}
