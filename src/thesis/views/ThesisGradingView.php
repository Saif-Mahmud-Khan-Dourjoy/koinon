<?php

class ThesisGradingView
{
    public string $url_lang;
    public string $file_url;
    public string $url_ftp;
    /**
     * @var array<string, mixed> $userdata
     */
    public array $userdata;
    public int $user_type;
    /**
     * @var array<string> $userrights
     */
    public array $userrights;

    public function __construct()
    {
        global $url_lang, $file_url, $url_ftp, $userdata, $userrights, $user_type;
        $this->url_ftp = $url_ftp;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->userdata = $userdata;
        $this->userrights = $userrights;
        $this->user_type = $user_type;

    }
    /**
     * @param array<string, mixed> $thesis
     * @param array<string, mixed> $gradeList
     * @param array<int|string, string> $abTypeDef
     * @param array<int|string, string> $studyTypeById
     * @param array<int|string, string> $abLang
     * @param array<int|string, int> $abTypeDuration
     * @param array<int|string, string> $abDurationUnit
     * @return string
     */

    public function renderNotSubmittedForm(
        array $thesis,
        array $gradeList,
        array $abTypeDef,
        array $studyTypeById,
        array $abLang,
        array $abTypeDuration = [],
        array $abDurationUnit = []
    ): string {
        $form = $this->createForm('Nicht-Abgegeben/' . $thesis['id']);

        echo '<h1>' . vars('meldung_note') . '</h1>';
        echo '<h3>' . vars('stu_data') . '</h3>';

        $this->addStudentFields($form, $thesis);

        echo '<h3>' . vars('thesis') . '</h3>';
        $this->addThesisFields($form, $thesis, $abTypeDef, $studyTypeById, $abLang);
        $this->addGradeFields($form, $thesis, $gradeList);

        echo '<h3>' . vars('organiz') . '</h3>';
        $this->addOrganizationFields($form, $thesis, $abTypeDuration, $abDurationUnit);

        $form->transact(vars('submit'), $this->url_lang . $this->file_url);
        return '';
    }

    /**
     * @param array<string, mixed> $thesis
     * @param array<int|string, string> $abTypeDef
     * @param array<int|string, string> $yesno
     * @param array<int|string, string> $yesnoOptions
     * @param array<int|string, int> $abTypeDuration
     * @param array<int|string, string> $abDurationUnit
     * @return string
     */

    public function renderReturnForm(
        array $thesis,
        array $abTypeDef,
        array $yesno,
        array $yesnoOptions,
        array $abTypeDuration,
        array $abDurationUnit
    ): string {
        $form = $this->createForm('rueckgabe/' . $thesis['id']);
        echo content(181);

        $emails = get_all_tum_mail($thesis['student_mail']);
        if (!is_array($emails)) {
            $emails = [];
        }
        $filteredEmails = array_filter($emails, fn ($email) => stripos((string) $email, (string) $thesis['lastname']) !== false);
        $studentEmail = $filteredEmails ? $filteredEmails[array_rand($filteredEmails)] : $thesis['student_mail'];

        $form->input_fixed('art', htmlspecialchars($abTypeDef[$thesis['type']] ?? ''));
        $form->input_fixed('thesis', $this->getThesisTitle($thesis));
        $form->input_fixed('date_beginn', $this->formatDate($thesis['date_beginn'] ?? null));
        $form->input_fixed('return_possible_until', $this->calculateReturnDate($thesis, $abTypeDuration, $abDurationUnit));
        $form->input_fixed('accepted', $yesno[$thesis['student_approved']]);
        $form->input_hidden('submitted', 'true');
        $form->input_fixed('title_temp', htmlspecialchars_decode($thesis['title_temp'] ?? ''));
        $form->input_fixed('name', $thesis['lastname'] . ', ' . $thesis['firstname']);
        $form->input_fixed('matrikel', getStudentTUMOnlineURLViaThesis($thesis['matrikel'], $thesis['id'], true), url_text: $thesis['matrikel']);
        $form->input_fixed('email', myvalue: $studentEmail, email: true);
        $form->input_fixed(vars('comment'), $thesis['return_justification']);

        $form->add(new Select('approve_return', $yesnoOptions));
        $form->transact(vars('submit'), $this->url_lang . $this->file_url);
        return '';
    }

    /**
     * @param string $message
     * @param string $type
     * @return string
     */
    public function renderMessage(string $message, string $type = 'info'): string
    {
        return '<div class="alert alert-' . htmlspecialchars($type) . '">' . htmlspecialchars($message) . '</div>';
    }

    /**
     * @param string $action
     * @return PolyForm
     */
    private function createForm(string $action): PolyForm
    {
        $form = new PolyForm();
        $form->initialize($this->url_lang . $this->file_url . $action, 'submit');
        return $form;
    }

    /**
     * @param PolyForm $form
     * @param array<string, mixed> $thesis
     * @return void
     */
    private function addStudentFields(PolyForm $form, array $thesis): void
    {
        $form->input_fixed(vars('lastname'), $thesis['lastname']);
        $form->input_fixed(vars('firstname'), $thesis['firstname']);
        $form->input_fixed(vars('matrikel'), getStudentTUMOnlineURLViaThesis($thesis['matrikel'], $thesis['id'], true), url_text: $thesis['matrikel']);
        $form->input_fixed(vars('email'), $thesis['student_mail']);
    }

    /**
     * @param PolyForm $form
     * @param array<string, mixed> $thesis
     * @param array<int|string, string> $abTypeDef
     * @param array<int|string, string> $studyTypeById
     * @param array<int|string, string> $abLang
     * @return void
     */
    private function addThesisFields(PolyForm $form, array $thesis, array $abTypeDef, array $studyTypeById, array $abLang): void
    {
        $form->input_fixed(vars('ab_type'), $abTypeDef[$thesis['type']]);
        $form->input_fixed(vars('study_type'), $studyTypeById[$thesis['type']]);
        $form->input_fixed(vars('title_temp'), htmlspecialchars_decode($thesis['title_temp'] ?? ''));
        $form->input_fixed(vars('title_de'), $thesis['title_de'] ?? '');
        $form->input_fixed(vars('title_en'), $thesis['title_en'] ?? '');
        $form->input_fixed(vars('language_thesis'), $thesis['language'] ?? 0, 'language_thesis', $abLang[$thesis['language'] ?? 0]);
    }

    /**
     * @param PolyForm $form
     * @param array<string, mixed> $thesis
     * @param array<string, mixed> $gradeList
     * @return void
     */
    private function addGradeFields(PolyForm $form, array $thesis, array $gradeList): void
    {
        $form->input_fixed(vars('grade'), $gradeList['id'], 'grade', $gradeList['grade']);

        if (isset($thesis['grade_presentation'])) {
            $form->input_fixed(vars('grade_presentation'), $gradeList['id'], 'grade_presentation', $gradeList['grade']);
        }

        $form->input_fixed(vars('betreuer_arbeit'), $thesis['betreuer_name']);

        if (!empty($thesis['betreuer_2'])) {
            $form->input_fixed(vars('betreuer_2'), getFullNameByUsername($thesis['betreuer_2']));
        }

        $form->input_fixed(vars('pruefer_1'), getFullNameByUsername($thesis['pruefer_1']));

        if (!empty($thesis['pruefer_2'])) {
            $form->input_fixed(vars('pruefer_2'), getFullNameByUsername($thesis['pruefer_2']));
        }
    }

    /**
     * @param PolyForm $form
     * @param array<string, mixed> $thesis
     * @param array<int|string, int> $abTypeDuration
     * @param array<int|string, string> $abDurationUnit
     * @return void
     */
    private function addOrganizationFields(PolyForm $form, array $thesis, array $abTypeDuration, array $abDurationUnit): void
    {
        $form->input_fixed(vars('date_beginn'), $this->formatDate($thesis['date_beginn'] ?? null));
        $form->input_fixed(vars('thesis_handed_in'), vars('no'));
        $form->input_fixed(vars('date_abgabe'), '');

        if (!empty($abTypeDuration) && !empty($abDurationUnit)) {
            $dueDate = '';
            if ($thesis['status'] < 3) {
                if (!empty($thesis['verlaengerung_final'])) {
                    $dueDate = 'Mod. Ende: ' . $this->formatDate($thesis['verlaengerung_final']);
                } else {
                    $dateEnd = modify_date_regulations($thesis['date_beginn'], $abTypeDuration[$thesis['type']], $abDurationUnit[$thesis['type']]);
                    $dueDate = $dateEnd->format('d.m.Y');
                }
            } elseif (!empty($thesis['date_abgabe'])) {
                $dueDate = $this->formatDate($thesis['date_abgabe']);
            }
            $form->input_fixed('date_due', $dueDate);
        }

        if (isset($thesis['thesis_handed_in'])) {
            $form->input_fixed(vars('thesis_handed_in'), $thesis['thesis_handed_in'], 'thesis_handed_in', vars($thesis['thesis_handed_in'] ? 'yes' : 'no'));
        }
    }

    /**
     * @param string|null $date
     * @return string
     */

    private function formatDate(?string $date): string
    {
        return $date ? (new DateTime($date))->format('d.m.Y') : '';
    }

    /**
     * @param array<string, mixed> $thesis
     * @return string
     */

    private function getThesisTitle(array $thesis): string
    {
        $title = htmlspecialchars((string) ($thesis['title_de'] ?: $thesis['title_en']));
        if ($thesis['status'] < 3 && !empty($thesis['shortname'])) {
            $title .= '<br>' . htmlspecialchars((string) $thesis['shortname']);
        }
        return $title;
    }

    /**
     * @param array<string, mixed> $thesis
     * @param array<int|string, int> $abTypeDuration
     * @param array<int|string, string> $abDurationUnit
     * @return string
     */
    private function calculateReturnDate(array $thesis, array $abTypeDuration, array $abDurationUnit): string
    {
        if (empty($thesis['date_beginn'])) {
            return '';
        }

        $dateBegin = new DateTime($thesis['date_beginn']);
        $dateEnd = modify_date_regulations($thesis['date_beginn'], $abTypeDuration[$thesis['type']], $abDurationUnit[$thesis['type']]);
        $diff = $dateBegin->diff($dateEnd);
        $returnDuration = ceil($diff->days / 3);
        $dateBegin->modify("+{$returnDuration} days");

        return $dateBegin->format('d.m.Y');
    }


    /**
     * @param array<int|string, string> $options
     * @param string $id
     * @param string $urlparam
     * @param int $size
     * @param string|null $allowAll
     * @param string $add_classes
     * @return void
     */
    public function printSelectDropdown($options, $id, $urlparam, $size, $allowAll = null, $add_classes = ''): void
    {
        global $request;

        echo '<div class="col-' . $size . '">';
        echo '<select id="' . $id . '" name="' . $id . '" class="form-select form-select-lg fs-6 lh-lg ' . $add_classes . '" onchange="window.location.href=\'?' . $urlparam . '=\' + this.options[this.selectedIndex].value">';
        if ($allowAll) {
            echo '<option value="0">' . $allowAll . '</option>';
        }
        foreach ($options as $key => $title) {
            if (!$allowAll or $key != 0) {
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
    /**
     * @param array<int|string, string> $ab_status
     * @param array<int|string, string> $study_type
     * @param array<int|string, string> $ab_type
     * @param array<int|string, string> $chair
     * @param array<int|string, string> $betreuer
     * @param array<int|string, string> $pruefer
     * @param string $titleThesis
     * @param int $view_status
     * @param array<int|string, string> $sem
     * @param int|string $selected_sem
     * @param array<int|string, string> $matrikel
     * @param bool $display_due_date_past
     * @return void
     */
    public function printFilter($ab_status, $study_type, $ab_type, $chair, $betreuer, $pruefer, $titleThesis, $view_status, $sem, $selected_sem, $matrikel, $display_due_date_past): void
    {
        global $request;
        echo '<div class="card mb-3">';
        echo '<div class="card-header"><b>Filter</b></div>';
        echo '<div class="card-body">';
        echo '<form class="row g-3" method="get">';

        $this->printSelectDropdown($ab_status, 'status', 'status', 2);
        $this->printSelectDropdown($study_type, 'study', 'st', 2, vars('all_studiengänge'));
        $this->printSelectDropdown($ab_type, 'type', 't', 2, vars('all_arten'));
        $this->printSelectDropdown($chair, 'chair', 'c', 2, null, ' select_searchable');
        $this->printSelectDropdown($betreuer, 'betreuer', 'b', 2, null, ' select_searchable');
        $this->printSelectDropdown($pruefer, 'pruefer', 'p', 2, null, ' select_searchable');


        echo '</form>';
        echo '</div>';
        echo '</div>';

        echo '<h2>'. $titleThesis .'</h2>';

        if ($view_status == 4) {//#748 remove filter from status = 3
            echo '<div class="row">';
            echo '<form class="form-horizontal" method="get">';
            echo '<div class="form-group">';
            echo '<label for="filter" class="col-sm-4 control-label" style="margin-left: 10px;">' . vars('choose_sem') . '</label>';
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
        }

        echo '<div class="row">';
        echo '<form class="form-horizontal" method="get">';
        echo '<div class="row mb-12" style="float: right;">';
        echo '<label for="filter" class="col-sm-5 col-form-label control-label">' . vars('matrikel_search') . '</label>';
        echo '<div class="col-sm-7" style="margin-top: 5px" >';
        echo '<select id="matrikel" name="matrikel" class="form-select input-sm select_searchable" onchange="window.location.href=\'?m=\' + this.options[this.selectedIndex].value">';
        foreach ($matrikel as $key => $title) {
            echo '<option value="' . $key . '"';
            if ($key == $request['sess']['view_m']) {
                echo ' selected';
            }
            echo '>' . $title . '</option>';
        }
        echo '</select>';
        echo '</div>';
        echo '</div>';
        echo '</form>';
        echo '</div>';

        if ($view_status >= 0 and $view_status <= 2) {
            echo '<div class="row">';
            echo '<form class="form-horizontal" method="get">';
            echo '<div class="form-group">';
            echo '<label class="col-sm-6 control-label"><input type="checkbox" name="due_date_past" value="true" onchange="window.location.href=\'?due_date_past=\' + this.checked" ';
            if ($display_due_date_past) {
                echo ' checked="checked"';
            }
            echo '/> ' . vars('due_date_in_the_past') . '</label>';
            echo '</div>';
            echo '</form>';
            echo '</div>';
        }
    }

    public function renderTopActions(): void
    {
        echo content(93);

        echo '<div style="text-align: right;">';
        echo '<p class="pull-right">';
        if (in_array(21, $this->userrights)) {
            echo '<a href="' . $this->url_lang . $this->file_url . 'Verlaengerung_verwaltung/" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-education" aria-hidden="true"></span> ' . vars('requested_extensions') . '</a> ';
        }
        echo '<a href="' . $this->url_lang . $this->file_url . 'Abbruch_verwaltung/" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-education" aria-hidden="true"></span> ' . vars('requested_return') . '</a> ';
        echo '<a href="' . $this->url_lang . $this->file_url . 'Export" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-save-file" aria-hidden="true"></span> ' . vars('export') . '</a>';
        echo '</p>';
        echo '</div>';
        echo '<p style="clear:both;"></p>';
    }

    /**
     * @param int $view_status
     * @return void
     */
    public function addTableSorterJS($view_status): void
    {
        global $config, $url;
        if ($view_status == 5) {
            $config['js'] .= '
                            <script>
                            $(document).ready(function() {
                                updateHeaders($("#sortableTable"))
                                $("#sortableTable th").click(function () {
                                    let columnindex = $(this).index();
                                    if(columnindex === 0 || columnindex === 7){ // not sortable columns
                                        return;
                                    }
                                    setSortingArgs(columnindex);
                                    updateHeaders($("#sortableTable"));
                                })
                                //sets args and reloads page, so that sql query will be updated
                                function setSortingArgs(clmnIndex) {
                                  let url = new URL(window.location.href);
                                  let sortOrder = "desc"; // default
                                  if (url.searchParams.get("sort_order") != null && clmnIndex === Number(url.searchParams.get("sort_column"))) { 
                                      // change if the same column
                                      sortOrder = url.searchParams.get("sort_order") === "asc" ? "desc" : "asc";
                                  }
                                  url.searchParams.set("sort_column", clmnIndex);
                                  url.searchParams.set("sort_order", sortOrder);
                                  window.location.href = url.toString();
                                }
                                // Function to update sorting indicators
                                function updateHeaders(table) {
                                    let url = new URL(window.location.href)
                                    let sortColumnIndex = url.searchParams.get("sort_column");
                                    if (sortColumnIndex !== null) {
                                        let changedClmn = $(table).find("th").eq(sortColumnIndex);
                                        changedClmn.removeClass("sorted-asc sorted-desc tablesorter-headerDesc tablesorter-headerAsc");
                                        if(url.searchParams.get("sort_order") === "desc") {
                                            changedClmn.addClass("tablesorter-headerDesc sorted-desc");
                                        } else {
                                            changedClmn.addClass("tablesorter-headerAsc sorted-asc");
                                        }
                                    }
                                }
                            });
                            </script>';
        } elseif ($view_status < 3 and $view_status >= -4) {
            $table_headers = [false,'text','dates','dates','text','text','text'];
            tableSorter($table_headers);
        } else {
            $config['js'] .= '<script src="' . $url . 'js/jquery.tablesorter.min.js"></script>
                            <script>
                                $(document).ready(function() {

                                    $.tablesorter.addParser({
                                    id: "dates",
                                    is: function() {
                                        // Prevent auto-detection
                                        return false;
                                    },
                                    format: function(s) {
                                        // Extract the date part from the string
                                          let dateMatch = s.match(/(\d{2}\.\d{2}\.\d{4})/);
                                        if (dateMatch) {
                                            const parts = dateMatch[0].split("."); // Split the matched date
                                            return parts[2] + parts[1] + parts[0]; // Return the reformatted date as YYYYMMDD
                                        }
                                    return s;// Fallback for non-matching strings
                                            },
                                            type: "numeric" // Sort as numeric values
                                        });
                                    
                                    let tableSelector = $("#sortableTable");
                                    tableSelector.tablesorter({
                                        sortList: [[2, 1]],
                                        headers: {
                                            0: { sorter: "text" },
                                            1: { sorter: false },
                                            2: { sorter: "dates" },
                                            3: { sorter: "text" },
                                            4: { sorter: "text" },
                                        },
                                        theme: "default",

                                        // Callback function when sorting is complete
                                        initialized: function(table) {
                                        // Initially, mark the sorted column as sorted-desc
                                        $(table).find("th").eq(1).addClass("sorted-desc"); // Adjust the index (0) as per your default sorted column
                                        updateHeaders(table);
                                    }
                                    }).bind("sortEnd", function() {
                                        updateHeaders(this);
                                    });

                                    // Set up the updateHeaders function
                                    function updateHeaders(table) {
                                        $(table).find("th").each(function() {
                                            let $header = $(this);
                                            $header.removeClass("sorted-desc"); // Remove the class from all headers

                                            // Add the sorted-desc class based on the current sort state of the column
                                            if ($header.hasClass("tablesorter-headerDesc")) {
                                                $header.addClass("sorted-desc");
                                            }
                                        });
                                    }

                                    // Initial call to set up the correct indicator on page load
                                    updateHeaders(tableSelector);
                                });

                        </script>';
        }
    }

    /**
     * @param int $view_status
     * @return void
     */
    public function renderTableHeader($view_status): void
    {
        if ($view_status == 5) {
            echo '<table class="table table-striped" id="sortableTable">';
            echo '<thead>
                    <tr>
                        <th>' . vars('matrikel') . '</th>
                        <th class="sortable">' . vars('start_beginn') . '</th>
                        <th class="sortable">' . vars('student') . '</th>
                        <th class="sortable">' . vars('status') . '</th>
                        <th class="sortable">' . vars('chair') . '</th>
                        <th class="sortable">' . vars('betreuer') . '</th>
                        <th class="sortable">' . vars('examiner') . '</th>
                        <th>Details</th>
                    </tr>
                  </thead>';

        } elseif ($view_status < 3 and $view_status >= -4) {
            echo '<table class="table table-striped sortableTable">';

            $date_heading = '';
            if ($view_status != -1) {
                if ($view_status == -4 or $view_status == -3) {
                    $date_heading =  '<th class="sortable">' . vars('date_abgabe') . '</th>';
                } else {
                    $date_heading = '<th class="sortable">' . vars('due_date') . '</th>';
                }
            }
            echo '<thead>
                    <tr>
                        <th>' . vars('matrikel') . '</th>
                        <th class="sortable">' . vars('student') . '</th>
                        <th  class="sortable">' . vars('start_beginn') . '</th>'.
                $date_heading
                .'<th  class="sortable">' . vars('chair') . '</th>
                        <th  class="sortable">' . vars('betreuer') . '</th>
                        <th  class="sortable">' . vars('examiner') . '</th>
                        <th>' . vars('aktion') . '</th>
                        <th>Details</th>
                    </tr>
                   </thead>';
        } else {
            echo '<table class="table table-striped" id="sortableTable">';
            echo '<thead>
                    <tr>
                        <th class="sortable">Student</th>
                        <th>' . vars('matrikel') . '</th>
                        <th class="sortable">' . vars('date_abgabe') . '</th>
                        <th class="sortable">' . vars('betreuer') . '</th>
                        <th class="sortable">' . vars('examiner') . '</th>';
            echo '<th>' . ($view_status == 3 ? vars('aktion') : '') . '</th>';
            echo '<th>Details</th>
                    </tr>
                  </thead>';
        }
    }

    /**
     * @param array<int, array<string, mixed>> $theses
     * @param string $pagination
     * @param int $view_status
     * @param string $no_theses
     * @param array<int|string, string> $study_type_select
     * @param array<int|string, string> $ab_status
     * @param array<int|string, string> $chair
     * @param array<int|string, int> $ab_type_duration
     * @param array<int|string, string> $ab_duration_unit
     * @return void
     */
    public function renderOverviewTable($theses, $pagination, $view_status, $no_theses, $study_type_select, $ab_status, $chair, $ab_type_duration, $ab_duration_unit): void
    {
        if ($view_status == 5) {
            if (empty($theses)) {
                echo '<tr><td colspan="8">' . $no_theses . '</td></tr>';
            } else {
                foreach ($theses as $thesis) {
                    $student_url = getStudentTUMOnlineURLViaThesis($thesis['matrikel'], $thesis['id']);
                    echo '<tr><td>' . $student_url . '</td>';
                    echo '<td>';
                    $date_beginn = new DateTime($thesis['date_beginn']);
                    $date_now = new DateTime();
                    $date_end = $thesis['date_end'] ? new DateTime($thesis['date_end']) : modify_date_regulations($date_beginn, $ab_type_duration[$thesis['type']], $ab_duration_unit[$thesis['type']]);
                    $verl = false;
                    if (!is_null($thesis['verlaengerung_final'])) {
                        $date_verl = new DateTime($thesis['verlaengerung_final']);
                        if ($date_verl > $date_end) {
                            $verl = true;
                        }
                    }
                    echo vars('begin') . ': ' . $date_beginn->format('d.m.Y');
                    if ($date_now > $date_end) {
                        echo '<span class="glyphicon glyphicon-alert text-danger" aria-hidden="true" title="Bearbeitungszeit!"></span>';
                    }
                    /** @var DateTime|null $date_verl */
                    $date_verl = null;
                    if ($verl) {
                        echo '<br />Mod. ' . vars('end') . ': ' . ($date_verl?->format('d.m.Y') ?? 'N/A');
                    }
                    echo '</td>';
                    echo '<td>' . $thesis['student_lastname'] . ', ' . $thesis['firstname'] . '<br />' . $study_type_select[$thesis['type']] . '</td><td>' . $ab_status[$thesis['status']] . '</td><td>' . htmlspecialchars_decode((string) $chair[$thesis['lehrstuhl']]) . '</td>';
                    echo '<td>' . (isset($thesis['betreuer']) ? getFullNameByUsername($thesis['betreuer']) : '') . '<br />' . (isset($thesis['betreuer_2']) ? '2: ' . getFullNameByUsername($thesis['betreuer_2']) : '') . '</td>';
                    echo '<td>' . (isset($thesis['pruefer_1']) ? getFullNameByUsername($thesis['pruefer_1']) : '') . '<br />' . (isset($thesis['pruefer_2']) ? '2: ' . getFullNameByUsername($thesis['pruefer_2']) : '') . '</td>';
                    echo '<td><a href="' . $this->url_lang . $this->file_url . 'Details/' . $thesis['id'] . '" class="btn btn-info"><span class="glyphicon glyphicon-expand" aria-hidden="true"></span> ' . vars('details') . '</a></td></tr>';
                }
                echo $pagination;
            }
        } elseif ($view_status < 3 and $view_status >= -4) {
            $col_span = $view_status == -1 ? 8 : 9;

            if (empty($theses)) {
                echo '<tr><td colspan="'.$col_span.'">' . $no_theses . '</td></tr>';
            } else {
                foreach ($theses as $thesis) {
                    $student_url = getStudentTUMOnlineURLViaThesis($thesis['matrikel'], $thesis['id']);
                    echo '<tr><td>'.$student_url.'</a>'. '</td><td>' . $thesis['lastname'] . ', ' . $thesis['firstname'] . '<br />' . $study_type_select[$thesis['type']] . '</td>';

                    /* Dates */
                    echo '<td>';
                    $date_beginn = new DateTime($thesis['date_beginn']);
                    if ($view_status == -1) {
                        echo $date_beginn->format('d.m.Y');
                    } else {
                        $date_now = new DateTime();
                        $date_end = $thesis['date_end'] ? new DateTime($thesis['date_end']) : modify_date_regulations($date_beginn, $ab_type_duration[$thesis['type']], $ab_duration_unit[$thesis['type']]);
                        $verl = false;
                        if (!is_null($thesis['date_abgabe'])) {
                            $date_sub = new DateTime($thesis['date_abgabe']); //#570 - submission date for status -3 and -4
                        } else {
                            $date_sub = null;
                        }

                        if (!is_null($thesis['verlaengerung_final'])) {
                            $date_verl = new DateTime($thesis['verlaengerung_final']);
                            if ($date_verl > $date_end) {
                                $verl = true;
                                $date_end = $date_verl;
                            }
                            if (!is_null($date_sub) && $date_verl > $date_sub) {
                                $verl = true;
                                $date_sub = $date_verl;
                            }
                        }
                        echo $date_beginn->format('d.m.Y');
                        echo '</td><td>';
                        if ($date_now > $date_end) {
                            if (!($view_status == -3 or $view_status == -4)) {
                                echo '<span class="glyphicon glyphicon-alert text-danger" aria-hidden="true" title="Bearbeitungszeit!"></span>';
                            }
                        }
                        #checks -4 to 2:
                        if ($verl and ($view_status == -3 or $view_status == -4)) { # $verl and -3 or -4 then date_abgage
                            //echo 'Mod. ' . $date_verl->format('d.m.Y');
                            echo 'Mod. ' . (isset($date_verl) ? $date_verl->format('d.m.Y') : 'N/A');
                        } elseif (!$verl and ($view_status == -3 or $view_status == -4)) { #!$verl and -3 or -4 then date_abgage;
                            echo $date_sub?->format('d.m.Y') ?? '';
                        }
                        //elseif ($verl and ($view_status > -3 and $view_status < 3)) { #$verl and >-3 and <3 (-2 to 2) then due_date
                        elseif ($verl and $view_status > -3) {
                            //echo 'Mod. ' . $date_verl->format('d.m.Y');
                            echo 'Mod. ' . (isset($date_verl) ? $date_verl->format('d.m.Y') : 'N/A');
                        } elseif (!$verl and $view_status > -3) { #!$verl and  >-3 and <3 (-2 to 2) then due_date
                            echo $date_end->format('d.m.Y');
                        }
                    }
                    echo '</td>';

                    echo '<td>' .htmlspecialchars_decode((string) $chair[$thesis['lehrstuhl']]) . '</td>';
                    echo '<td>' . ($thesis['betreuer'] ? getFullNameByUsername($thesis['betreuer']) : '') . '<br />' . (isset($thesis['betreuer_2']) ? '2: ' . getFullNameByUsername($thesis['betreuer_2']) : '') . '</td>';

                    echo '<td>';
                    $grade_confirmed_examiner1 = (isset($thesis['pruefer_1']) && $thesis['grade_confirmed'] == 2 or $thesis['grade_confirmed'] == 0) ? '<span class="glyphicon glyphicon-time text-warning" aria-hidden="true" title="' . vars('grade_not_confirmed') . '"></span> ' : '<span class="glyphicon glyphicon-ok text-success" aria-hidden="true" title="ok"></span> ';
                    $grade_confirmed_examiner2 = (isset($thesis['pruefer_2']) && $thesis['grade_confirmed'] == 1 or $thesis['grade_confirmed'] == 0) ? '<span class="glyphicon glyphicon-time text-warning" aria-hidden="true" title="' . vars('grade_not_confirmed') . '"></span> ' : '<span class="glyphicon glyphicon-ok text-success" aria-hidden="true" title="ok"></span> ';
                    if (isset($thesis['pruefer_1'])) {
                        echo $view_status == -3 ? $grade_confirmed_examiner1 : '';
                        echo getFullNameByUsername($thesis['pruefer_1']);
                    }
                    echo '<br />';
                    if (isset($thesis['pruefer_2'])) {
                        echo $view_status == -3 ? $grade_confirmed_examiner2 : '';
                        echo getFullNameByUsername($thesis['pruefer_2']);
                    }
                    echo '</td>';
                    /* Actions */
                    echo '<td>';
                    if ($view_status == -1) {
                        echo '<a href="' . $this->url_lang . $this->file_url . 'Zulassung/ja/' . $thesis['id'] . '" class="btn btn-primary"><span class="glyphicon glyphicon-repeat" aria-hidden="true"></span> ' . vars('Reset') . '</a>';
                    } elseif ($view_status == 0) {
                        echo '<div class="btn-group">
        <button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
            ' . vars('aktion') . ' <span class="caret"></span>
        </button>
        <ul class="dropdown-menu">';

                        // Reminder button added for view_status == 0
                        echo '<li><a class="amenu dropdown-item" href="' . $this->url_lang . $this->file_url . 'reminder_student/' . $thesis['id'] . '">
            <span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('reminder') . '
          </a></li>';

                        echo '</ul></div>';
                    } elseif ($view_status > 0) {
                        $date_now = new DateTime();
                        $date_beginn = new DateTime($thesis['date_beginn']);
                        $date_end = $thesis['date_end'] ? new DateTime($thesis['date_end']) : modify_date_regulations($date_beginn, $ab_type_duration[$thesis['type']], $ab_duration_unit[$thesis['type']]);
                        $reminder_interval = $date_now->diff($date_end);
                        $verl = false;
                        if (!is_null($thesis['verlaengerung_final'])) {
                            $date_verl = new DateTime($thesis['verlaengerung_final']);
                            if ($date_verl > $date_end) {
                                $verl = true;
                                $reminder_interval = $date_now->diff($date_verl);
                            }
                        }
                        echo '<div class="btn-group">
    <button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
        ' . vars('aktion') . ' <span class="caret"></span>
    </button>
    <ul class="dropdown-menu">';

                        echo '<li><a class="amenu dropdown-item" href="' . $this->url_lang . $this->file_url . 'Delete/' . $thesis['id'] . '"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . ' </a></li>';

                        if ($reminder_interval->m <= 1 && $reminder_interval->invert == 0) {
                            echo '<li><a class="amenu dropdown-item" href="' . $this->url_lang . $this->file_url . 'Reminder/' . $thesis['id'] . '"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('reminder') . ' </a></li>';
                        }

                        if ($thesis['return_topic_requested'] == 1) {
                            echo '<li><a class="amenu dropdown-item" href="' . $this->url_lang . $this->file_url . 'rueckgabe/' . $thesis['id'] . '"><span class="glyphicon glyphicon-fast-backward" aria-hidden="true"></span> ' . vars('return_thesis') . '</a></li>';
                            #echo '<li><a class="amenu dropdown-item" href="'.$this->url_lang.$this->file_url.'rueckgabe/nein/'.$thesis['id'].'"><span class="glyphicon glyphicon-remove" aria-hidden="true"></span> '.vars('deny_return').'</a></li>';
                        }

                        if ($view_status == 2) {
                            echo '<li><a class="amenu dropdown-item" href="' . $this->url_lang . $this->file_url . 'Zulassung/ja/' . $thesis['id'] . '"><span class="glyphicon glyphicon-repeat" aria-hidden="true"></span> ' . vars('Reset') . '</a></li>';
                            echo '<li><a class="amenu dropdown-item" href="' . $this->url_lang . $this->file_url . 'Nicht-Abgegeben/' . $thesis['id'] . '"><span class="glyphicon glyphicon-remove" aria-hidden="true"></span> ' . vars('nicht_abgegeben') . '</a></li>';
                        }

                        if ($view_status == 1) {
                            echo '<li><a class="amenu dropdown-item" href="' . $this->url_lang . $this->file_url . 'Zulassung/ja/' . $thesis['id'] . '"><span class="glyphicon glyphicon-ok" aria-hidden="true"></span> ' . vars('approved') . '</a></li>';
                            echo '<li><a class="amenu dropdown-item" href="' . $this->url_lang . $this->file_url . 'Zulassung/nein/' . $thesis['id'] . '"><span class="glyphicon glyphicon-remove" aria-hidden="true"></span> ' . vars('not_approved') . '</a></li>';
                            echo '<li><hr class="dropdown-divider"></li>';
                        }
                        if ($this->user_type == 6 || in_array(13, $this->userrights)) {
                            echo '<li><hr class="dropdown-divider"></li>';
                            echo '<li><a class="amenu dropdown-item" href="' . $this->url_lang . $this->file_url . 'Edit/' . $thesis['id'] . '"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit') . '</a></li>';
                        }
                        if (in_array(21, $this->userrights)) {
                            echo '<li><a class="amenu dropdown-item" href="' . $this->url_lang . $this->file_url . 'Verlaengerung/' . $thesis['id'] . '"><span class="glyphicon glyphicon-alert" aria-hidden="true"></span> ' . vars('eintragen_verl') . '</a></li>';
                        }
                        echo '</ul></div>';

                    }
                    echo '</td>';

                    echo '<td><a href="' . $this->url_lang . $this->file_url . 'Details/' . $thesis['id'] . '" class="btn btn-info"><span class="glyphicon glyphicon-expand" aria-hidden="true"></span> ' . vars('details') . '</a></td>';
                    echo '</tr>';
                }
                echo $pagination;
            }
        } else { //$view_status is 3 or 4
            if (empty($theses)) {
                echo '<tr><td colspan="8">' . vars('keine_sem') . '</td></tr>';
            } else {
                foreach ($theses as $thesis) {
                    $student_url = getStudentTUMOnlineURLViaThesis($thesis['matrikel'], $thesis['id']);
                    $date_abgabe = !empty($thesis['date_abgabe']) ? new DateTime($thesis['date_abgabe']) : 'N/A';
                    $date_abgabe_display = $date_abgabe instanceof DateTime ? $date_abgabe->format('d.m.Y') : 'N/A';

                    echo '<tr><td>' . $thesis['lastname'] . ', ' . $thesis['firstname'] . '<br />' . $study_type_select[$thesis['type']] . '</td><td>' . $student_url . '</td><td>' . $date_abgabe_display . '</td><td>' . ($thesis['betreuer'] ? getFullNameByUsername($thesis['betreuer']) : '') . ($thesis['betreuer_2'] ? '<br />' . getFullNameByUsername($thesis['betreuer_2']) : '') . '</td><td>' . ($thesis['pruefer_1'] ? getFullNameByUsername($thesis['pruefer_1']) : '') . ($thesis['pruefer_2'] ? '<br />' . getFullNameByUsername($thesis['pruefer_2']) : '') . '</td>';

                    /*Actions*/
                    echo '<td>';
                    if ($view_status == 3) {
                        echo '<div class="btn-group">
                    <button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                      <span class="caret"></span>
                      <span class="dropdown-toggle-text">' . vars('aktion') . '</span>
                    </button>
                    <ul class="dropdown-menu">
                      <li><a class="dropdown-item" href="' . $this->url_lang . $this->file_url . 'Beendet/' . $thesis['id'] . '"><span class="glyphicon glyphicon-thumbs-up"></span> ' . vars('thesis_completed') . '</a></li>
                      <li><a class="dropdown-item" href=
                      "' . $this->url_lang . $this->file_url . 'Bearbeitung/' . $thesis['id'] . '/?reset"><span class="glyphicon glyphicon-repeat"></span> ' . vars('reset') . '</a></li>
                      </ul>
                  </div>';

                    } else {
                        echo '<a href="' . $this->url_lang . $this->file_url . 'Bearbeitung/' . $thesis['id'] . '" class="btn btn-primary"><span class="glyphicon glyphicon-repeat" aria-hidden="true"></span> ' . vars('reset') . '</a>';
                    }
                    echo '</td>';
                    echo '<td><a href="' . $this->url_lang . $this->file_url . 'Details/' . $thesis['id'] . '" class="btn btn-info"><span class="glyphicon glyphicon-expand" aria-hidden="true"></span> Details</a></td>';
                    echo '</tr>';
                }
                echo $pagination;
            }
        }
        echo '</table>';
    }

    /**
     * @param array<string, mixed> $ab
     * @param array<string, mixed> $request
     * @param string $typenConfig
     * @param string $date_final
     * @param array<int|string, string> $ab_lehrstuhl_orgid
     * @param array<int|string, string> $ab_lang
     * @param array<int|string, string> $as_kennzahl
     * @param array<int|string, string> $ab_type_def
     * @param array<int|string, string> $org_tumonline
     * @return PolyForm
     */
    public function renderThesisDetails($ab, $request, $typenConfig, $date_final, $ab_lehrstuhl_orgid, $ab_lang, $as_kennzahl, $ab_type_def, $org_tumonline): PolyForm
    {
        $thesis_transmit = new PolyForm();
        $thesis_transmit->initialize($this->url_lang . $this->file_url . 'Beendet/' . $request['db']['finished'], 'submit');
        echo '<h1>' . vars('data_tumonline') . '</h1>';
        echo '<p>' . vars('data_tumonline_info') . '</p>';

        echo '<table class="table table-striped">';
        echo '<tr class="fw-bold"><td>' . vars('field_defination_in_koinon') . '</td><td>' . vars('info_in_field') . '</td><td>' . vars('field_defination_in_tumonline') . '</td></tr>';
        echo '<tr><td>' . vars('type_and_configration') . '</td><td>' . $typenConfig. '</td><td>' . vars('type') . '</td></tr>';
        echo '<tr><td>' . vars('title_temp') . '</td><td>' . htmlspecialchars_decode((string) $ab['title_temp']) . '</td><td>' . vars('tum_online_topic') . '</td></tr>';
        echo '<tr><td>' . vars('title_en') . '</td><td>' . htmlspecialchars_decode((string) $ab['title_en']) . '</td><td>' . vars('tum_online_en_title') . '</td></tr>';
        if ($ab['title_de']) {
            echo '<tr><td>' . vars('title_de') . '</td><td>' . htmlspecialchars_decode((string) $ab['title_de']) . '</td><td></td></tr>';
        }
        echo '<tr><td>' . vars('language') . '</td><td>' . $ab_lang[$ab['language']] . '</td><td>' . vars('tum_online_language') . '</td></tr>';
        if ($ab['language'] == '1') {
            echo '<tr><td>' . vars('title_final') . '</td><td>' . htmlspecialchars_decode((string) $ab['title_de']) . '</td><td></td></tr>';
        } elseif ($ab['language'] == '2') {
            echo '<tr><td>' . vars('title_final') . '</td><td>' . htmlspecialchars_decode((string) $ab['title_en']) . '</td><td>' . vars('tum_online_final_title') . '</td></tr>';
        }
        $student_url = getStudentTUMOnlineURLViaThesis($ab['matrikel'], $ab['id']);
        echo '<tr><td>' . vars('name') . '</td><td>' . $ab['firstname'] . ' ' . $ab['lastname'] . '</td><td></td></tr>';
        echo '<tr><td>' . vars('matrikel') . '</td><td>' . $student_url . '</td><td>' . vars('tum_online_matriculation') . '</td></tr>';
        echo '<tr><td>' . vars('grade') . '</td><td>' . grade($ab['grade_tumonline']) . '</td><td>' . vars('tum_online_grade') . '</td></tr>';
        echo '<tr><td>' . vars('betreuer') . '</td><td>' . $ab['betreuer_name'] . '</td><td>' . vars('tum_online_contributor') . '</td></tr>';
        if ($ab['betreuer_2'] != null) {
            echo '<tr><td>' . vars('betreuer_2') . '</td><td>' . getFullNameByUsername($ab['betreuer_2']) . '</td><td></td></tr>';
        }
        echo '<tr><td>' . vars('pruefer_1') . '</td><td>' . getFullNameByUsername($ab['pruefer_1']) . '</td><td>' . vars('tum_online_assessor_1') . '</td></tr>';
        if ($ab['pruefer_2'] != null) {
            echo '<tr><td>' . vars('pruefer_2') . '</td><td>' . getFullNameByUsername($ab['pruefer_2']) . '</td><td>' . vars('tum_online_assessor_2') . '</td></tr>';
        }
        $date_abgabe_td = !empty($ab['date_abgabe']) ? format_date($ab['date_abgabe']) : '';
        $date_vortrag_td = !empty($ab['date_vortrag']) ? format_date($ab['date_vortrag']) : '';
        $date_beurteilung_td = !empty($ab['date_beurteilung']) ? format_date($ab['date_beurteilung']) : '';

        echo '<tr><td>' . vars('date_beginn') . '</td><td>' . format_date($ab['date_beginn']) . '</td><td>' . vars('tum_online_begin_date') . '</td></tr>';
        echo '<tr><td>' . vars('date_due') . '</td><td>' . format_date($date_final) . '</td><td>' . vars('tum_online_due_date') . '</td></tr>';
        echo '<tr><td>' . vars('date_abgabe') . '</td><td>' . $date_abgabe_td . '</td><td>' . vars('tum_online_submission_date') . '</td></tr>';
        if ($ab['presentation_req']) {
            echo '<tr><td>' . vars('date_vortrag') . '</td><td>' . $date_vortrag_td . '</td><td>' . vars('date_vortrag') . '</td></tr>';

        }
        echo '<tr><td>' . vars('date_beurteilung') . '</td><td>' . $date_beurteilung_td . '</td><td>' . vars('tum_online_assesment') . '</td></tr>';
        echo '<tr><td>' . vars('kennzahl') . '</td><td>' . $as_kennzahl[$ab['type']] . '</td><td>' . vars('tum_online_degree') . '</td></tr>';
        echo '<tr><td>' . vars('ab_type') . '</td><td>' . $ab_type_def[$ab['type']] . '</td><td>' . vars('tum_online_type') . '</td></tr>';
        echo '<tr><td>' . vars('lehrstuhl') . '</td><td>' . htmlspecialchars_decode((string) $ab['lehrstuhl']) . '</td><td>' . vars('tum_online_lehrstuhl') . '</td></tr>';
        echo '</table>';
        $thesis_transmit->input_hidden('title_temp', htmlspecialchars_decode((string) $ab['title_temp']));
        $thesis_transmit->input_hidden('title_en', htmlspecialchars_decode((string) $ab['title_en']));
        if ($ab['title_de']) {
            $thesis_transmit->input_hidden('title_de', $ab['title_de']);
        }
        $thesis_transmit->input_hidden('language', $ab_lang[$ab['language']]);
        if ($ab['language'] == '1') {
            $thesis_transmit->input_hidden('title_final', htmlspecialchars_decode((string) $ab['title_de']));
        } elseif ($ab['language'] == '2') {
            $thesis_transmit->input_hidden('title_final', htmlspecialchars_decode((string) $ab['title_en']));
        }
        $thesis_transmit->input_hidden('firstname', $ab['firstname']);
        $thesis_transmit->input_hidden('lastname', $ab['lastname']);
        $thesis_transmit->input_hidden('matrikel', $ab['matrikel']);
        $thesis_transmit->input_hidden('grade', $ab['grade_tumonline']);
        $thesis_transmit->input_hidden('betreuer', $ab['betreuer']);
        if ($ab['betreuer_2'] != null) {
            $thesis_transmit->input_hidden('betreuer_2', $ab['betreuer_2']);
        }
        $thesis_transmit->input_hidden('pruefer_1', $ab['pruefer_1']);
        if ($ab['pruefer_2'] != null) {
            $thesis_transmit->input_hidden('pruefer_2', $ab['pruefer_2']);
        }
        $thesis_transmit->input_hidden('date_beginn', $ab['date_beginn']);
        $thesis_transmit->input_hidden('date_end', $date_final);
        $thesis_transmit->input_hidden('date_abgabe', $ab['date_abgabe'] ?? '');
        if ($ab['presentation_req']) {
            $thesis_transmit->input_hidden('date_vortrag', $ab['date_vortrag'] ?? '');
        }
        $thesis_transmit->input_hidden('date_beurteilung', $ab['date_beurteilung'] ?? '');
        $thesis_transmit->input_hidden('language_h', $ab['language']);
        $thesis_transmit->input_hidden('kennzahl', $as_kennzahl[$ab['type']]);
        if ($ab['presentation_req'] == 1 and $ab['graded_presentation'] == 0) {
            $thesis_transmit->input_hidden('ungraded_presentation', 'true');
        }
        $thesis_transmit->input_hidden('abschlussid', $ab['abschlussid']);
        $thesis_transmit->input_hidden('org_tumonline', $org_tumonline[$ab['type']] ?? '');
        $thesis_transmit->input_hidden('stype', $ab['stype']);
        $thesis_transmit->input_hidden('lehrstuhl', $ab_lehrstuhl_orgid[$ab['lehrstuhl']]);
        if ($ab['stype'] == 3) {
            echo '<div class="alert alert-info" role="alert">' . vars('info_studienarbeit') . '</div>';
            $thesis_transmit->input_hidden('finalize_data_without_sending_to_tum', 'true');
            $thesis_transmit->transact(vars('finalize_data_without_sending_totum'), $this->url_lang . $this->file_url);
        } else {
            echo '<div class="alert alert-info" role="alert">' . vars('info_api_time') . '</div>';
            $thesis_transmit->transact(vars('submit_data_to_tum'), $this->url_lang . $this->file_url, button_alt: 'finalize_data_without_sending_to_tum', button_alt_vars: vars("finalize_data_without_sending_totum"));
        }
        return $thesis_transmit;
    }

    /**
     * @param int|string $id
     * @param array<string, mixed> $ab
     * @return PolyForm
     */
    public function renderReminder($id, $ab): PolyForm
    {
        $ab_form = new PolyForm();
        $ab_form->initialize($this->url_lang . $this->file_url . 'Reminder/' . $id, 'do');
        echo '<h2>' . vars('send_reminder') . '</h2>';
        echo '<p>' . vars('confirm_send_reminder') . '</p>';
        $ab_form->input_fixed(vars('student'), $ab['lastname'] . ', ' . $ab['firstname'] . ' - ' . $ab['matrikel']);
        $ab_form->input_fixed(vars('title_temp'), htmlspecialchars_decode((string) $ab['title_temp']));
        $ab_form->transact(vars('reminder'), $this->url_lang . $this->file_url);
        return $ab_form;
    }

    /**
     * @param int|string $abid
     * @param string $studentLastname
     * @param string $studentFirstname
     * @param string $thesisTitle
     * @return void
     */
    public function renderReminderForm($abid, $studentLastname, $studentFirstname, $thesisTitle): void
    {
        global $url_ftp;
        require_once($url_ftp . 'templates/top.php');

        $ab_form = new Form();
        $ab_form->initialize($this->url_lang . $this->file_url . '?reminder_student=' . $abid, 'do');
        echo '<h2>' . vars('send_reminder') . '</h2>';
        echo '<p>' . vars('confirm_send_reminder') . '</p>';
        $ab_form->input_fixed(vars('student'), $studentLastname . ', ' . $studentFirstname);
        $ab_form->input_fixed(vars('title_temp'), htmlspecialchars_decode((string)$thesisTitle));
        $ab_form->transact(vars('reminder'), $this->url_lang . $this->file_url);

        require_once($url_ftp . 'templates/bottom.php');
    }

    /**

     * @param int|string $editId
     * @param array<string, mixed> $req
     * @param array<int|string, string> $filtered_ab_lang
     * @param array<int|string, string> $chairs
     * @param callable $valid_supervisor
     * @param callable $valid_supervisor_2
     * @param array<int|string, string> $pruefberechtigte
     * @param DateTime $date_beginn
     * @param array<string, mixed> $repair
     * @param callable $valid_chair_selection
     * @param callable $valid_comp_name
     * @param callable $valid_ext_name
     * @param callable $valid_email
     * @param callable $getFullNameByUsername
     * @param callable $getEmailByTUMuserId
     * @param bool $reqiredCondition
     * @return PolyForm
     */
    public function renderEditThesisGrading(
        $editId,
        $req,
        $filtered_ab_lang,
        $chairs,
        $valid_supervisor,
        $valid_supervisor_2,
        $pruefberechtigte,
        $date_beginn,
        $repair,
        $valid_chair_selection,
        $valid_comp_name,
        $valid_ext_name,
        $valid_email,
        $getFullNameByUsername,
        $getEmailByTUMuserId,
        $reqiredCondition
    ): PolyForm {
        global $config, $js_optional_section, $user_type, $userrights;

        $comp_op = ['national' => 'National', 'international' => 'International'];
        $comp_type = ['startup' => vars('startup'), 'established' => vars('established'), 'ngo' => 'NGO'];


        $ab_edit = new PolyForm();
        $config['js'] .= $js_optional_section;

        echo '<h1>' . vars('edit') . '</h1>';
        echo '<div class="alert alert-info" role="alert">' . vars('notice_thesis_edit') . '</div></br>';

        $ab_edit->initialize($this->url_lang . $this->file_url . 'Edit/' . $editId, 'submit', 'post', 'multipart/form-data');
        $student_url = getStudentTUMOnlineURLViaThesis($req['matrikel'], $req['id'], true);
        $ab_edit->input_fixed('matrikel', $student_url, url_text: $req['matrikel']);
        //$ab_edit->input_fixed('matrikel', $req['matrikel']);
        if ($user_type > 5 || in_array(13, $userrights)) {
            $ab_edit->add((new FormField('firstname'))->setDefaultValue($req['firstname'])->setRequired(true));
            $ab_edit->add((new FormField('lastname'))->setDefaultValue($req['lastname'])->setRequired(true));

            $ab_edit->add((new FormField('title_de'))->setDefaultValue(htmlspecialchars_decode((string)$req['title_de']))->setRequired(!($req['title_de'] == '')));
            $ab_edit->add((new FormField('title_en'))->setDefaultValue(htmlspecialchars_decode((string)$req['title_en']))->setRequired(!($req['title_en'] == '')));
            $ab_edit->add((new FormField('title_temp'))->setDefaultValue(htmlspecialchars_decode((string)$req['title_temp']))->setRequired(!($req['title_temp'] == '')));
            $ab_edit->add((new Select('sprache', $filtered_ab_lang, true))->setDefaultValue($req['language'])->setRequired(!($req['language'] == '')));
            $ab_edit->add((new Select('lehrstuhl', $chairs, true, true))->setDefaultValue($req['lehrstuhl'] ?? 0)->setValidation($valid_chair_selection)->setRequired(true));
            echo '<hr>';
        }
        $ab_edit->input_fixed('betreuer', $req['betreuer'], null, $getFullNameByUsername($req['betreuer']));
        //$ab_edit->add((new FormField('betreuer_arbeit_edit'))->setDefaultValue($getEmailByTUMuserId($req['betreuer']))->setValidation($valid_supervisor)->setRequired(false)->setHelpText(vars('email_tum')));
        // 1. Create the form field.
        $supervisorField = new FormField('betreuer_arbeit_edit');

        // 2. Set the default value to the supervisor's email if they exist.
        $supervisor_email = !empty($req['betreuer']) ? $req['betreuer'] . '@mytum.de' : '';
        $supervisorField->setDefaultValue($supervisor_email)
            ->setRequired(false)
            ->setHelpText(vars('email_tum'));

        // 3. ONLY apply validation if the user has typed something in the field.
        if (!empty($_POST['betreuer_arbeit_edit'])) {
            $supervisorField->setValidation($valid_supervisor);
        }
        // 4. Add the field to the form.
        $ab_edit->add($supervisorField);

        $ab_edit->input_fixed('betreuer_2', $req['betreuer_2'], null, ($req['betreuer_2'] != null) ? $getFullNameByUsername($req['betreuer_2']) : vars('no_data'));
        //$ab_edit->add((new FormField('betreuer_2_arbeit_edit'))->setDefaultValue($getEmailByTUMuserId($req['betreuer_2']))->setValidation($valid_supervisor_2)->setRequired(false)->setHelpText(vars('email_tum')));
        // 1. Create the second form field.
        $supervisorField2 = new FormField('betreuer_2_arbeit_edit');

        // 2. Set the default value to the second supervisor's email if they exist.
        $supervisor_2_email = !empty($req['betreuer_2']) ? $req['betreuer_2'] . '@mytum.de' : '';
        $supervisorField2->setDefaultValue($supervisor_2_email)
            ->setRequired(false)
            ->setHelpText(vars('email_tum'));

        // 3. ONLY apply validation if the user has typed something in the field.
        //    If the field is submitted empty, no validation runs, and the empty value is accepted.
        if (!empty($_POST['betreuer_2_arbeit_edit'])) {
            $supervisorField2->setValidation($valid_supervisor_2);
        }

        // 4. Add the field to the form.
        $ab_edit->add($supervisorField2);
        echo '<hr>';

        $ab_edit->input_fixed('pruefer_1', $req['pruefer_1'], null, $getFullNameByUsername($req['pruefer_1']));
        $ab_edit->add((new Select('pruefer_1_edit', $pruefberechtigte, true, true))->setDefaultValue($req['pruefer_1'] ?? '')->setRequired(false));
        $ab_edit->input_fixed('pruefer_2', $req['pruefer_2'], null, ($req['pruefer_2'] != null) ? $getFullNameByUsername($req['pruefer_2']) : vars('no_data'));
        $ab_edit->add((new Select('pruefer_2_edit', $pruefberechtigte, true, true))->setDefaultValue($req['pruefer_2'] ?? '')->setRequired(false));

        echo '<hr>';
        if ($user_type > 5 || in_array(13, $userrights)) {
            $ab_edit->input_fixed('sync_n_share', $req['additional_data_link'], null, ($req['additional_data_link'] != null) ? $req['additional_data_link'] : vars('no_data'));
            $ab_edit->add((new FormField('sync_n_share_edit'))->setRequired(false)->setDefaultValue($req['additional_data_link'] ?? ''));
            echo '<hr>';
        }
        $ab_edit->input_fixed('date_beginn', $date_beginn->format('d.m.Y'));
        $ab_edit->add((new DateInput('date_beginn_edit'))->setRequired(false)->setDefaultValue($date_beginn->format('d.m.Y')));
        //Files
        echo '<hr>';
        if ($user_type > 5 || in_array(13, $userrights)) {
            $filehelpttext = vars('no_data');
            $filehelpttext_attest = vars('no_data');


            if (!empty($req['uploaded_file'])) {
                $filehelpttext = 'Aktuelle Datei: <a href="' . $this->url_lang . 'Download/Thesis-Uploaded-File/' . $req['id'] . '"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>';
            }
            $ab_edit->file('uploaded_file', $filehelpttext, $repair['uploaded_file'], 'central_upload');

            if (!empty($req['verlaengerung_attest'])) {
                $filehelpttext_attest = 'Aktuelle Datei: <a href="' . $this->url_lang . 'Download/Attest/' . $req['id'] . '"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>';
            }
            $ab_edit->file('verlaengerung_attest', $filehelpttext_attest, $repair['verlaengerung_attest'], 'attest');
            echo '<hr>';
            // End files

            //Company cooperation block
            echo '<h3>' . vars('coop_p') . '</h3>';

            $ab_edit->optional_section('comp_coll', [
                (new TextArea('comp_name'))->setValidation($valid_comp_name)->setDefaultValue($req['company_name'])->setRequired($reqiredCondition),
                (new Radio('comp_op', $comp_op))->setDefaultValue($req['company_operate'])->setRequired($reqiredCondition),
                (new Radio('comp_type', $comp_type))->setDefaultValue($req['company_type'])->setRequired($reqiredCondition),
                (new FormField('comp_sup_name'))->setValidation($valid_ext_name)->setDefaultValue($req['comp_sup_name'] ?? '')->setRequired(false),
                (new FormField('comp_sup_mail'))->setValidation($valid_email)->setDefaultValue($req['comp_sup_mail'] ?? '')->setRequired(false) #656 mail now optional

            ], null, $req['cooperative']);
            ;
            echo '<h3>' . vars('coop_p_ext') . '</h3>';

            //if external uni is choosen yes
            $ab_edit->optional_section('ext_uni', [
                (new TextArea('ext_uni_name'))->setValidation($valid_ext_name)->setDefaultValue($req['ext_uni_name'] ?? '')->setRequired($reqiredCondition),
                (new FormField('ext_sup_name'))->setValidation($valid_ext_name)->setDefaultValue($req['ext_sup_name'] ?? '')->setRequired($reqiredCondition),
                (new FormField('ext_sup_mail'))->setValidation($valid_email)->setDefaultValue($req['ext_sup_mail'] ?? '')->setRequired(false) #656 mail now optional
            ], null, $req['external_uni']);
            // external uni block end
        }

        $ab_edit->transact(vars('submit'), $this->url_lang . $this->file_url);
        return $ab_edit;
    }

    /**
     * @param array<string, mixed> $thesis
     * @return void
     */

    public function showDeleteConfirmation($thesis): void // Delete temp thesis
    {
        global $url_ftp;
        require_once($url_ftp . 'templates/top.php');

        $form = new Form();
        $form->initialize($this->url_lang . $this->file_url . 'Delete/' . $thesis['id'], 'do');

        echo '<h1>' . vars('reg_delete') . '</h1>';
        echo '<p>' . vars('reg_reason') . '</p>';

        $form->input_fixed(vars('title_temp'), htmlspecialchars_decode((string) $thesis['title_temp']));
        $form->input_fixed(vars('name'), $thesis['lastname'] . ', ' . $thesis['firstname']);

        $form->transact('delete', $this->url_lang . $this->file_url);

        require_once($url_ftp . 'templates/bottom.php');
    }

    /**
     * @param array<string, mixed> $data
     * @return void
     */
    public function showThesisDetails($data): void // Details
    {
        global $request, $url_ftp;
        $thesis = $data['thesis'];
        $logs = $data['logs'];
        $yesno = $data['yesno'];
        $ab_type = $data['ab_type'];
        $study_type_select = $data['study_type_select'];
        $graded_presentation = $data['graded_presentation'];
        $ab_lang = $data['ab_lang'];

        require_once($url_ftp . 'templates/top.php');

        echo '<h1>' . vars('eva_formthesis') . '</h1>';
        echo '<h2>' . ($ab_type[$thesis['stype']] ?? vars('unknown_stype')) . ' ' . vars('im_studiengang') . ' ' . ($study_type_select[$thesis['type']] ?? vars('unknown_type')) . '</h2>';

        // Student Information
        echo '<h3>' . vars('student') . '</h3>';
        echo '<table class="table table-bordered">';
        echo '<tr><th>' . vars('lastname') . '</th><td>' . htmlspecialchars((string) $thesis['lastname']) . '</td></tr>';
        echo '<tr><th>' . vars('firstname') . '</th><td>' . htmlspecialchars((string) $thesis['firstname']) . '</td></tr>';
        $student_url = getStudentTUMOnlineURLViaThesis($thesis['matrikel'], $thesis['id']);
        echo '<tr><th>' . vars('matrikel') . '</th><td>'.$student_url.'</td></tr>';
        echo '</table>';

        // Work Information
        echo '<h3>' . vars('work') . '</h3>';
        echo '<table class="table table-bordered">';
        if ($thesis['status'] > 2) {
            // Status > 2: More detailed fields
            echo '<tr><th>' . vars('title_de') . '</th><td>' . htmlspecialchars_decode((string) $thesis['title_de']) . '</td></tr>';
            echo '<tr><th>' . vars('title_en') . '</th><td>' . htmlspecialchars_decode((string) $thesis['title_en']) . '</td></tr>';
            echo '<tr><th>' . vars('title_temp') . '</th><td>' . htmlspecialchars_decode((string) $thesis['title_temp']) . '</td></tr>';
            echo '<tr><th>' . vars('language_thesis') . '</th><td>' . ($ab_lang[$thesis['language']] ?? vars('not_defined')) . '</td></tr>';
            //echo '<tr><th>' . vars('lehrstuhl') . '</th><td>' . htmlspecialchars_decode((string) $thesis['lehrstuhl']) . '</td></tr>';
            echo '<tr><th>' . vars('lehrstuhl') . '</th><td>' .
                (!empty($thesis['lehrstuhl']) ? htmlspecialchars_decode((string) $thesis['lehrstuhl']) : vars('all_chairs')) .
                '</td></tr>';
            echo '<tr><th>' . vars('betreuer_arbeit') . '</th><td>' . htmlspecialchars_decode((string) $thesis['betreuer_name']);
            if (!empty($thesis['betreuer_2_name'])) {
                echo '; ' . htmlspecialchars_decode((string) $thesis['betreuer_2_name']);
            }
            echo '</td></tr>';
            echo '<tr><th>' . vars('examiner') . '</th><td>' . htmlspecialchars_decode((string) getFullNameByUsername($thesis['pruefer_1']));
            if (!empty($thesis['pruefer_2'])) {
                echo '; ' . htmlspecialchars_decode((string) getFullNameByUsername($thesis['pruefer_2']));
            }
            echo '</td></tr>';
            echo '<tr><th>' . vars('grade') . '</th><td>' . ($thesis['grade'] > 0 ? $thesis['grade'] : grade($thesis['grade_tumonline'])) . '</td></tr>';
            if ($graded_presentation[$thesis['type']] ?? false) {
                echo '<tr><th>' . vars('grade_presentation') . '</th><td>' . ($thesis['grade_presentation'] > 0 ? $thesis['grade_presentation'] : grade($thesis['grade_presentation_tumonline'])) . '</td></tr>';
            }
            if (!empty($thesis['additional_data_link'])) {
                echo '<tr><th>' . vars('sync_n_share') . '</th><td>' . htmlspecialchars_decode((string) $thesis['additional_data_link']) . '</td></tr>';
            }
        } else {
            // Status <= 2: Limited fields
            echo '<tr><th>' . vars('title_temp') . '</th><td>' . htmlspecialchars_decode((string) $thesis['title_temp']) . '</td></tr>';
            echo '<tr><th>' . vars('language_thesis') . '</th><td>' . ($ab_lang[$thesis['language']] ?? vars('not_defined')) . '</td></tr>';
            //echo '<tr><th>' . vars('lehrstuhl') . '</th><td>' . htmlspecialchars_decode((string) $thesis['lehrstuhl']) . '</td></tr>';
            echo '<tr><th>' . vars('lehrstuhl') . '</th><td>' .
                (!empty($thesis['lehrstuhl']) ? htmlspecialchars_decode((string) $thesis['lehrstuhl']) : vars('all_chairs')) .
                '</td></tr>';
            echo '<tr><th>' . vars('betreuer_arbeit') . '</th><td>' . htmlspecialchars_decode((string) $thesis['betreuer_name']);
            if (!empty($thesis['betreuer_2_name'])) {
                echo '; ' . htmlspecialchars_decode((string) $thesis['betreuer_2_name']);
            }
            echo '</td></tr>';
            echo '<tr><th>' . vars('examiner') . '</th><td>' . htmlspecialchars_decode((string) getFullNameByUsername($thesis['pruefer_1']));
            if (!empty($thesis['pruefer_2'])) {
                echo '; ' . htmlspecialchars_decode((string) getFullNameByUsername($thesis['pruefer_2']));
            }
            echo '</td></tr>';
            echo '<tr><th>' . vars('date_beginn') . '</th><td>' . (new DateTime($thesis['date_beginn']))->format('d.m.Y') . '</td></tr>';
            echo '<tr><th>' . vars('date_due') . '</th><td>';
            if (!is_null($thesis['verlaengerung_final'])) {
                $date_verl = new DateTime($thesis['verlaengerung_final']);
                echo $date_verl->format('d.m.Y') . ' (' . vars('extented') . ')';
            } else {
                $date_end = $thesis['date_end']
                    ? new DateTime($thesis['date_end'])
                    : modify_date_regulations(
                        $thesis['date_beginn'],
                        $data['ab_type_duration'][$thesis['type']],
                        $data['ab_duration_unit'][$thesis['type']]
                    );
                echo $date_end->format('d.m.Y');
            }
            echo '</td></tr>';

            //Submission date
            echo '<tr><th>' . vars('date_abgabe') . '</th><td>';
            if (!empty($thesis['date_abgabe'])) {
                $date_abgabe = new DateTime($thesis['date_abgabe']);
                echo $date_abgabe->format('d.m.Y');
            } else {
                echo vars('no_data');
            }
            echo '</td></tr>';

            //Date of presentation
            echo '<tr><th>' . vars('date_vortrag') . '</th><td>';
            if (!empty($thesis['date_vortrag'])) {
                $date_vortrag = new DateTime($thesis['date_vortrag']);
                echo $date_vortrag->format('d.m.Y');
            } else {
                echo vars('no_data');
            }
            echo '</td></tr>';

            //Date of assessment
            echo '<tr><th>' . vars('date_beurteilung') . '</th><td>';
            if (!empty($thesis['date_beurteilung'])) {
                $date_beurteilung = new DateTime($thesis['date_beurteilung']);
                echo $date_beurteilung->format('d.m.Y');
            } else {
                echo vars('no_data');
            }
            echo '</td></tr>';



            //            echo !empty($thesis['date_abgabe']) ? htmlspecialchars_decode((string) $thesis['date_abgabe']) : vars('no_data');
            if (!empty($thesis['additional_data_link'])) {
                echo '<tr><th>' . vars('sync_n_share') . '</th><td>' . htmlspecialchars_decode((string) $thesis['additional_data_link']) . '</td></tr>';
            }
        }
        // Common Field: Sperrvermerk
        echo '<tr><th>' . vars('sperrvermerk') . '</th><td>' . ($yesno[$thesis['sperrvermerk']] ?? vars('no')) . '</td></tr>';
        echo '</table>';


        // Cooperation Information
        echo '<h3>' . vars('comp_coll') . '</h3>';
        echo '<table class="table table-bordered">';
        echo '<tr><th>' . vars('coop_p') . '</th><td>' . ($yesno[$thesis['cooperative']] ?? vars('no')) . '</td></tr>';
        if ($thesis['cooperative'] == 1) {
            echo '<tr><th>' . vars('comp_name') . '</th><td>' . htmlspecialchars((string) $thesis['company_name']) . '</td></tr>';
            echo '<tr><th>' . vars('comp_type') . '</th><td>' . htmlspecialchars((string) $thesis['company_type']) . '</td></tr>';
            if (!empty($thesis['comp_sup_name'])) {
                echo '<tr><td>' . vars('comp_sup_name') . '</td><td>' . htmlspecialchars((string) $thesis['comp_sup_name']) . '</td></tr>';
            }
            if (!empty($thesis['comp_sup_mail'])) {
                echo '<tr><td>' . vars('comp_sup_mail') . '</td><td>' . htmlspecialchars((string) $thesis['comp_sup_mail']) . '</td></tr>';
            }
        }
        echo '<tr><th>' . vars('coop_p_ext') . '</th><td>' . ($yesno[$thesis['external_uni']] ?? vars('no')) . '</td></tr>';
        if ($thesis['external_uni'] == 1) {
            echo '<tr><th>' . vars('ext_uni_name') . '</th><td>' . htmlspecialchars((string) $thesis['ext_uni_name']) . '</td></tr>';
            echo '<tr><th>' . vars('ext_sup_name') . '</th><td>' . htmlspecialchars((string) $thesis['ext_sup_name']) . '</td></tr>';
            if (!empty($thesis['ext_sup_mail'])) {
                echo '<tr><td>' . vars('ext_sup_mail') . '</td><td>' . htmlspecialchars((string) $thesis['ext_sup_mail']) . '</td></tr>';
            }
        }
        echo '</table>';

        // Organizational Details (for status > 2)
        if ($thesis['status'] > 2) {
            $date_beginn = new DateTime($thesis['date_beginn']);
            $date_abgabe = $thesis['date_abgabe'] ? (new DateTime($thesis['date_abgabe']))->format('d.m.Y') : vars('no_data');
            $date_vortrag = !empty($thesis['date_vortrag']) ? (new DateTime($thesis['date_vortrag']))->format('d.m.Y') : vars('no_data');
            $date_beurteilung = !empty($thesis['date_beurteilung']) ? (new DateTime($thesis['date_beurteilung']))->format('d.m.Y') : vars('no_data');
            echo '<h3>' . vars('organiz') . '</h3>';
            echo '<table class="table table-bordered">';
            echo '<tr><th>' . vars('date_beginn') . '</th><td>' . $date_beginn->format('d.m.Y') . '</td></tr>';
            echo '<tr><th>' . vars('date_abgabe') . '</th><td>' . $date_abgabe . '</td></tr>';
            echo '<tr><th>' . vars('date_vortrag') . '</th><td>' . $date_vortrag . '</td></tr>';
            echo '<tr><th>' . vars('date_beurteilung') . '</th><td>' . $date_beurteilung . '</td></tr>';
            echo '</table>';
        }

        // Change Logs
        echo '<h3>' . vars('change_log') . '</h3>';
        echo '<table class="table table-bordered">';
        echo '<tr><th>' . vars('date') . '</th><th>' . vars('action') . '</th><th>' . vars('user') . '</th></tr>';
        foreach ($logs as $log) {
            $log_date = (new DateTime($log['last_edit']))->format('d.m.Y H:i');
            echo '<tr><td>' . $log_date . '</td>';
            if (!empty($log['action_de'])) { // need this check to handle empty legacy data
                if ($request['db']['language'] == 'de') {
                    echo '<td>' . $log['action_de']. '</td>';
                } elseif ($request['db']['language'] == 'en') {
                    echo '<td>' . $log['action']. '</td>';
                }
            } else {
                echo '<td>' . vars($log['action']). '</td>';
            }
            echo '<td>' . htmlspecialchars_decode((string) getFullNameByUserId($log['user_id'])) . '</td></tr>';
        }
        echo '</table>';

        // Add comment form for school office
        global $userdata;
        if (isset($userdata['user_type']) && $userdata['user_type'] >= 4) {
            echo '<div class="well">';
            $comment_form = new Form();
            $comment_form->initialize($this->url_lang . $this->file_url . '?details=' . $thesis['id'], 'comment', 'post');
            $comment_form->textarea('comment', '', null, null, 3, null, null, vars('add_comment'));
            // CSRF token
            if (isset($_SESSION['csrf_token'])) {
                $comment_form->input_hidden('csrf_token', $_SESSION['csrf_token']);
            }
            $comment_form->transact(vars('submit_comment'));
            echo '</div>';
        }

        //Action Buttons
        echo '<div class="noprint">';
        if ($thesis['status'] == 3) {
            echo '<a class="btn btn-success" href="' . $this->url_lang . $this->file_url . 'Beendet/' . $thesis['id'] . '">
                <span class="glyphicon glyphicon-thumbs-up"></span> ' . vars('thesis_completed') . '</a> ';
        }
        echo '<a class="btn btn-primary" href="' . $this->url_lang . $this->file_url . 'Edit/' . $thesis['id'] . '">
            <span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit') . '</a> ';
        echo '<a class="btn btn-danger" href="' . $this->url_lang . $this->file_url . 'Delete/' . $thesis['id'] . '">
            <span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . '</a> ';
        echo '<a onclick="window.print()" class="btn btn-info">
            <span class="glyphicon glyphicon-print" aria-hidden="true"></span> ' . vars('drucken') . '</a> ';
        echo '<a href="' . ($_SERVER['HTTP_REFERER'] ?? $this->url_lang . $this->file_url) .'" class="btn btn-secondary">' . vars('back') . '</a>';
        echo '</div>';

        require_once($url_ftp . 'templates/bottom.php');
    }


    /**
     * @param array<string, mixed> $ab
     * @param array<string, mixed> $request
     * @param DateTime $date_begin
     * @return PolyForm
     */
    public function renderDisapproveThesisConfirmation($ab, $request, $date_begin): PolyForm
    {
        $denial_validation = function ($data) {
            $data = htmlspecialchars(strip_tags(trim((string) $data)), ENT_QUOTES, 'UTF-8');
            if (strlen($data) > 255) {
                return vars('too_long_max_255');
            }
            return 0;
        };

        $form = new PolyForm();
        echo '<h2>' . vars('deny_thesis') . '</h2>';
        $form->initialize($this->url_lang . $this->file_url . 'Zulassung/nein/' . $request['db']['sid']);

        $form->input_fixed(vars('title_temp'), htmlspecialchars_decode((string) $ab['title_temp']));
        $form->input_fixed(vars('student'), $ab['lastname'] . ', ' . $ab['firstname']);
        $student_url = getStudentTUMOnlineURLViaThesis($ab['matrikel'], $ab['id'], true);
        $form->input_fixed(vars('matrikel'), $student_url, url_text: $ab['matrikel']);
        $form->input_fixed(vars('betreuer_arbeit'), getFullNameByUsername($ab['betreuer']) . ', ' . getFullNameByUsername($ab['betreuer_2']));
        $form->input_fixed(vars('examiner'), getFullNameByUsername($ab['pruefer_1']) . ', ' . getFullNameByUsername($ab['pruefer_2']));
        $form->input_fixed(vars('date_beginn'), $date_begin->format('d.m.Y'));
        $form->add((new TextArea('denial_reason'))->setValidation($denial_validation)->setRequired(false));

        $form->transact(vars('confirm'), $this->url_lang . $this->file_url);

        return $form;
    }

    /**
     * @param mysqli_result $ab_req1
     * @param mysqli_result $ab_req2
     * @param array<int|string, string> $study_type_by_id
     * @param array<int|string, string> $chair
     * @return void
     */
    public function renderRequestedExtension($ab_req1, $ab_req2, $study_type_by_id, $chair): void
    {
        require_once($this->url_ftp . 'templates/top.php');

        echo '<h1>' . vars('thesis_requested_verlaengerung') . '</h1>';

        echo '<h2>' . vars('sickness') . '</h2>';
        echo '<table class="table table-striped sortableTable">';
        $table_headers = ['text','text','text','dates','text','text','text'];
        tableSorter($table_headers);
        echo '<thead><tr><th class="sortable">' . vars('matrikel') . '</th><th class="sortable">' . vars('student') . '</th><th class="sortable">' . vars('studiengang') . '</th><th class="sortable">' . vars('date_due') . '</th><th class="sortable">' . vars('chair') . '</th><th class="sortable">' . vars('betreuer') . '</th><th class="sortable">' . vars('examiner') . '</th><th>Details</th></tr></thead>';
        if ($ab_req1->num_rows == 0) {
            echo '<tr><td colspan="8">' . vars('no_workrep') . '</td></tr>';
        } else {
            while ($ab = $ab_req1->fetch_assoc()) {
                $student_url = getStudentTUMOnlineURLViaThesis($ab['matrikel'], $ab['id']);
                $date_end = $ab['verlaengerung_final'] != null
                    ? new DateTime((string)$ab['verlaengerung_final'])
                    : new DateTime((string)$ab['date_end']);
                $date_end = $ab['verlaengerung_final'] != null
                    ? new DateTime((string)$ab['verlaengerung_final'])
                    : new DateTime((string)$ab['date_end']);
                //$date_end = $ab['verlaengerung_final'] != null ? new DateTime($ab['verlaengerung_final']) : new DateTime($ab['date_end']);
                $date_end = $ab['verlaengerung_final'] != null
                    ? new DateTime((string)$ab['verlaengerung_final'])
                    : new DateTime((string)$ab['date_end']);
                echo '<tr><td>' . $student_url . '</td><td>' . $ab['lastname'] . ', ' . $ab['firstname'] . '</td><td>' . $study_type_by_id[$ab['type']] . '</td><td>' . $date_end->format('d.m.Y') . '</td><td>' . htmlspecialchars_decode((string) $chair[$ab['lehrstuhl']]) . '</td>';
                echo '<td>' . (isset($ab['betreuer']) ? getFullNameByUsername($ab['betreuer']) : '') . '<br />' . (isset($ab['betreuer_2']) ? '2: ' . getFullNameByUsername($ab['betreuer_2']) : '') . '</td>';
                echo '<td>' . (isset($ab['pruefer_1']) ? getFullNameByUsername($ab['pruefer_1']) : '') . '<br />' . (isset($ab['pruefer_2']) ? '2: ' . getFullNameByUsername($ab['pruefer_2']) : '') . '</td>';
                echo '<td><a href="' . $this->url_lang . $this->file_url . 'Verlaengerung/' . $ab['id'] . '" class="btn btn-info"><span class="glyphicon glyphicon-expand" aria-hidden="true"></span> ' . vars('details') . '</a></td></tr>';
            }
        }
        echo '</table>';


        echo '<h2>' . vars('other') . '</h2>';
        echo '<table class="table table-striped sortableTable">';
        $table_headers = ['text','text','text','text','dates','text','text','text'];
        tableSorter($table_headers);

        echo '<thead><tr><th class="sortable">' . vars('matrikel') . '</th><th class="sortable">' . vars('student') . '</th><th class="sortable">' . vars('studiengang') . '</th><th class="sortable">' . vars('comment') . '</th><th class="sortable">' . vars('date_due') . '</th><th class="sortable">' . vars('chair') . '</th><th class="sortable">' . vars('betreuer') . '</th><th class="sortable">' . vars('examiner') . '</th><th>Details</th></tr></thead>';
        if ($ab_req2->num_rows == 0) {
            echo '<tr><td colspan="9">' . vars('no_workrep') . '</td></tr>';
        } else {
            while ($ab = $ab_req2->fetch_assoc()) {
                $student_url = getStudentTUMOnlineURLViaThesis($ab['matrikel'], $ab['id']);
                //$date_end = $ab['verlaengerung_final'] != null ? new DateTime($ab['verlaengerung_final']) : new DateTime($ab['date_end']);
                $date_end = $ab['verlaengerung_final'] != null
                    ? new DateTime((string)$ab['verlaengerung_final'])
                    : new DateTime((string)$ab['date_end']);
                echo '<tr><td>' . $student_url . '</td><td>' . $ab['lastname'] . ', ' . $ab['firstname'] . '</td><td>' . $study_type_by_id[$ab['type']] . '</td><td>' . $ab['verlaengerung_comment'] . '</td><td>' . $date_end->format('d.m.Y') . '</td><td>' . htmlspecialchars_decode((string) $chair[$ab['lehrstuhl']]) . '</td>';
                echo '<td>' . (isset($ab['betreuer']) ? getFullNameByUsername($ab['betreuer']) : '') . '<br />' . (isset($ab['betreuer_2']) ? '2: ' . getFullNameByUsername($ab['betreuer_2']) : '') . '</td>';
                echo '<td>' . (isset($ab['pruefer_1']) ? getFullNameByUsername($ab['pruefer_1']) : '') . '<br />' . (isset($ab['pruefer_2']) ? '2: ' . getFullNameByUsername($ab['pruefer_2']) : '') . '</td>';
                echo '<td><a href="' . $this->url_lang . $this->file_url . 'Verlaengerung/' . $ab['id'] . '" class="btn btn-info"><span class="glyphicon glyphicon-expand" aria-hidden="true"></span> ' . vars('details') . '</a></td></tr>';
            }
        }
        echo '</table>';


        echo '<a href="' . $this->url_lang . $this->file_url . '" class="btn btn-secondary"><span aria-hidden="true"></span>' . vars('back') . '</a>';
        require_once($this->url_ftp . 'templates/bottom.php');
    }

    /**
     * @param mysqli_result $ab_req
     * @param array<int|string, string> $study_type_by_id
     * @param array<int|string, string> $chair
     * @return void
     */
    public function renderRequestedReturn($ab_req, $study_type_by_id, $chair): void
    {
        require_once($this->url_ftp . 'templates/top.php');

        echo '<h1>' . vars('thesis_requested_return') . '</h1>';

        echo '<table class="table table-striped sortableTable">';
        $table_headers = ['text','text','text','text','dates','text','text','text'];
        tableSorter($table_headers);

        echo '<thead><tr><th class="sortable">' . vars('matrikel') . '</th><th class="sortable">' . vars('student') . '</th><th class="sortable">' . vars('studiengang') . '</th><th class="sortable">' . vars('comment') . '</th><th class="sortable">' . vars('date_due') . '</th><th class="sortable">' . vars('chair') . '</th><th class="sortable">' . vars('betreuer') . '</th><th class="sortable">' . vars('examiner') . '</th><th>Details</th></tr></thead>';
        if ($ab_req->num_rows == 0) {
            echo '<tr><td colspan="9">' . vars('no_workrep') . '</td></tr>';
        } else {
            while ($ab = $ab_req->fetch_assoc()) {
                $student_url = getStudentTUMOnlineURLViaThesis($ab['matrikel'], $ab['id']);
                $date_end = $ab['verlaengerung_final'] != null
                    ? new DateTime((string)$ab['verlaengerung_final'])
                    : new DateTime((string)$ab['date_end']);
                echo '<tr><td>' . $student_url . '</td><td>' . $ab['lastname'] . ', ' . $ab['firstname'] . '</td><td>' . $study_type_by_id[$ab['type']] . '</td><td>' . $ab['verlaengerung_comment'] . '</td><td>' . $date_end->format('d.m.Y') . '</td><td>' . htmlspecialchars_decode((string) $chair[$ab['lehrstuhl']]) . '</td>';
                echo '<td>' . (isset($ab['betreuer']) ? getFullNameByUsername($ab['betreuer']) : '') . '<br />' . (isset($ab['betreuer_2']) ? '2: ' . getFullNameByUsername($ab['betreuer_2']) : '') . '</td>';
                echo '<td>' . (isset($ab['pruefer_1']) ? getFullNameByUsername($ab['pruefer_1']) : '') . '<br />' . (isset($ab['pruefer_2']) ? '2: ' . getFullNameByUsername($ab['pruefer_2']) : '') . '</td>';
                echo '<td><a href="' . $this->url_lang . $this->file_url . 'rueckgabe/' . $ab['id'] . '" class="btn btn-info"><span class="glyphicon glyphicon-expand" aria-hidden="true"></span> ' . vars('details') . '</a></td></tr>';
            }
        }
        echo '</table>';

        echo '<a href="' . $this->url_lang . $this->file_url . '" class="btn btn-secondary"><span aria-hidden="true"></span>' . vars('back') . '</a>';
        require_once($this->url_ftp . 'templates/bottom.php');
    }

    /**
     * @param array<string, mixed> $ab
     * @param int|string $thesisId
     * @param array<string, mixed> $request
     * @param string $req_date
     * @param array<int, string> $verlaengerung_typ
     * @param DateTime $date_beginn
     * @param DateTime $date_end
     * @param array<string, mixed> $post_data
     * @param array<string, mixed> $repair
     * @return void
     */
    public function renderExtensionForm($ab, $thesisId, $request, $req_date, $verlaengerung_typ, $date_beginn, $date_end, $post_data, $repair): void
    {
        global $request;
        $verlaengerung_typ = [1 => vars('sickness'), 2 => vars('other')];

        require_once($this->url_ftp . 'templates/top.php');
        $email = [];
        //$email =  array_filter(get_all_tum_mail($ab['student_mail']), fn ($item) => stripos((string) $item, (string) $ab['lastname']) !== false);
        $tum_mails = get_all_tum_mail($ab['student_mail']);
        $email = is_array($tum_mails)
            ? array_filter($tum_mails, fn ($item) => stripos((string) $item, (string) $ab['lastname']) !== false)
            : [];
        $abver = new Form();
        $abver->initialize($this->url_lang . $this->file_url . 'Verlaengerung/' . $thesisId, 'do');
        echo '<h1>' . vars('ext_proccess') . '</h1>';
        echo '<p>' . vars('here_proccess') . '</p>';
        $abver->input_fixed('title_temp', htmlspecialchars_decode((string) $ab['title_temp']));
        $abver->input_fixed('name', $ab['lastname'] . ', ' . $ab['firstname']);
        $student_url = getStudentTUMOnlineURLViaThesis($ab['matrikel'], $ab['id'], true);
        $abver->input_fixed('matrikel', $student_url, url_text: $ab['matrikel']);
        $abver->input_fixed('email', myvalue: $email ? $email[array_rand($email)] : $ab['student_mail'], email:true);
        $change_history_arr = explode('<br />', (string) $ab['change_history']);
        $extension_history = array_filter($change_history_arr, fn ($item) => str_contains((string) $item, "Extension"));
        $abver->input_fixed('type', $verlaengerung_typ[$ab['verlaengerung_typ']] ?? '');
        if ($ab['verlaengerung_req_date'] != null) {//condition to deal with legacy data
            $abver->input_fixed('request_date', $req_date);
        }
        $abver->select('verlaengerung_typ', $verlaengerung_typ, $ab['verlaengerung_typ']);
        $abver->input_fixed('comment_by_student', htmlspecialchars_decode((string)$ab['verlaengerung_begruendung']));
        if ($ab['verlaengerung_typ'] == 2) {
            $abver->input_fixed('verlaengerung_comment', $ab['verlaengerung_comment']);
        } else {
            $abver->input_hidden('verlaengerung_comment', $ab['verlaengerung_comment']);
        }
        $abver->textarea('verlaengerung_begruendung_gradeoffice', null, null, null, null, null, vars('extension_gradeoffice_helptext'));
        $abver->input_fixed('verlaengerung_req', $ab['verlaengerung_req'] . ' Wochen');
        $abver->input_fixed('date_beginn', $date_beginn->format('d.m.Y'));
        $abver->input_fixed('date_due', $date_end->format('d.m.Y'));
        $abver->input_date('verlaengerung_final', $post_data['verlaengerung_final'], $repair['verlaengerung_final']);
        $abver->transact(vars('approve_ext'), $this->url_lang . $this->file_url, null, 'reject_action', vars('reject'), null, null, 'btn-success mb-1', 'glyphicon glyphicon-thumbs-up', 'btn-danger mb-1', 'glyphicon glyphicon-remove');
        echo '<div class="offset-md-3 col-md-6 d-flex gap-2">';
        echo '<button type="button" class="btn btn-info" onclick="window.print()">';
        echo '<span class="glyphicon glyphicon-print"></span> ' . vars('print');
        echo '</button>';
        if (!empty($ab['verlaengerung_attest'])) {
            echo '&nbsp;<a href="' . $this->url_lang . 'Download/Attest/' . $ab['id'] . '" id="download-attest" class="btn btn-primary ">';
            echo '<span class="glyphicon glyphicon-save-file"></span> ' . vars('download_attest');
            echo '</a>';
        }
        if ($extension_history) {
            echo '<a href="' . $this->url_lang . $this->file_url. 'Verlaengerung-History/' . $ab['id'] . '" class="btn btn-primary"">';
            echo '<span class="glyphicon glyphicon-list-alt px-1"></span> ' . vars('extension_history');
            echo '</a>';
        }
        echo '</div>';

        require_once($this->url_ftp . 'templates/bottom.php');
    }

    /**
     * @param string $title
     * @param array<int, array<int, mixed>> $extension_history
     * @return void
     */
    public function renderThesisExtensionHistory(string $title, array $extension_history): void
    {
        //   Extension array format:
        // 0. bool (rejected/accepted)
        // 1.date when student requested an extension
        // 2. new final date of thesis
        // 3.number how much weeks requested
        // 4.student comment
        // 5. number - type of extension
        // 6. username who did changes
        // 7. chair comment
        // 8. shool office comment
        global $request, $config;
        require_once($this->url_ftp . 'templates/top.php');
        $verlaengerung_typ = [1 => vars('sickness'), 2 => vars('other')];
        $decision = [1 => vars('accepted'), 0 => vars('rejected')];
        echo '<div class="container mt-4">';
        echo '<h2>' . vars('extension_history') .' '. vars('for') .':</h2>';
        echo '<h2>'.$title.'</h2>';

        if (empty($extension_history)) {
            echo '<div class="alert alert-warning">' . vars('not_found') . '</div>';
        } else {
            //            echo '<div class="row"><table class="table table-striped text-center" style="table-layout: fixed" >'; // Added text-center to the table
            //            echo '<thead>';
            //            echo '<tr class="align-middle">'; // Added align-middle to all header rows
            //            echo '<th class="text-center" style="width:2%">#</th>';
            //            echo '<th class="text-center">' . vars('user') . '</th>';
            //            echo '<th class="text-center">' . vars('decision') . '</th>';
            //            echo '<th class="text-center">' . vars('request_date') . '</th>';
            //            echo '<th class="text-center">' . vars('verlaengerung_final') . '</th>';
            //            echo '<th class="text-center">' . vars('verlaengerung_req') . '</th>';
            //            echo '<th class="text-center">' . vars('verlaengerung_typ') . '</th>';
            //            echo '<th class="text-center text-break col-2">' . vars('student_comment') . '</th>';
            //            echo '<th class="text-center text-break col-2">' . vars('chair_comment') . '</th>';
            //            echo '<th class="text-center text-break col-2">' . vars('school_off_comment') . '</th>';
            echo '<div class="row"><table class="table table-striped text-center" >';
            echo '<thead>';
            echo '<tr class="align-middle">'; // Added align-middle to all header rows
            echo '<th class="text-center" style="width:2%">#</th>';
            echo '<th class="text-center">' . vars('user') . '</th>';
            echo '<th class="text-center">' . vars('decision') . '</th>';
            echo '<th class="text-center">' . vars('request_date') . '</th>';
            echo '<th class="text-center">' . vars('verlaengerung_final') . '</th>';
            echo '<th class="text-center">' . vars('verlaengerung_req') . '</th>';
            echo '<th class="text-center">' . vars('verlaengerung_typ') . '</th>';
            echo '<th class="text-center">' . vars('student_comment') . '</th>';
            echo '<th class="text-center">' . vars('chair_comment') . '</th>';
            echo '<th class="text-center">' . vars('school_off_comment') . '</th>';
            echo '</tr>';
            echo '</thead>';
            echo '<tbody>';
            $len = count($extension_history);
            foreach ($extension_history as $index => $extension) {
                $newfinal = $requested_date = null;
                try {
                    $requested_date = new DateTime($extension[1]);
                    $newfinal = new DateTime($extension[2]);
                } catch (Exception) {
                }
                echo '<tr class="align-middle">'; // Added align-middle to all data rows
                //echo '<td class="text-center">' . ($len - $index) . '<span class="glyphicon glyphicon-collapse-down toggle-text text-primary" style="cursor:pointer;"></span></td>';
                echo '<td class="text-center">' . ($index + 1) . '<span class="glyphicon glyphicon-collapse-down toggle-text text-primary" style="cursor:pointer;"></span></td>';
                echo '<td class="text-center">' . htmlspecialchars(isset($extension[6]) ? getFullNameByUsername($extension[6]) : 'N/A') . '</td>'; // Person who did the changes
                echo '<td class="text-center"><span class="w-100 h-100 p-2 bg-opacity-75 badge rounded-pill '.($extension[0] == 1 ? 'bg-success">' : 'bg-danger">'). htmlspecialchars($decision[$extension[0]] ?? '-') . '</span></td>'; // Decision
                echo '<td class="text-center">' . htmlspecialchars($requested_date ? $requested_date->format('d.m.Y') : '-') . '</td>'; // Requested date
                echo '<td class="text-center">' . htmlspecialchars($newfinal ? $newfinal->format('d.m.Y') : '-') . '</td>'; // Requested date
                echo '<td class="text-center">' . htmlspecialchars(isset($extension[3]) ? $extension[3].' '.vars('weeks') : '-') . '</td>'; // Requested weeks
                echo '<td class="text-center">' . htmlspecialchars($verlaengerung_typ[$extension[5]] ?? '-') . '</td>'; // Type of extension
                echo '<td class="text-center"><div class="text-truncate text-break toggle-text comment" style="max-width: 200px; cursor: pointer;">
                ' .(isset($extension[4]) ? htmlspecialchars_decode((string) $extension[4]) : '-'). '</div></td>
           <td class="text-center"><div class="text-truncate text-break toggle-text comment" style="max-width: 200px; cursor: pointer;">
                ' .(isset($extension[7]) ? htmlspecialchars_decode((string) $extension[7]) : '-'). '</div></td>
           <td class="text-center"><div class="text-truncate text-break toggle-text comment" style="max-width: 200px; cursor: pointer;">
                ' .(isset($extension[8]) ? htmlspecialchars_decode((string) $extension[8]) : '-'). '</div></td>';
                echo '</tr>';
            }

            echo '</tbody>';
            echo '</table></div>';
        }
        echo '<a href="' . $this->url_lang . $this->file_url. 'Verlaengerung/' . $request['db']['extension_history'] . '" class="btn btn-secondary"">';
        echo  vars('back');
        echo '</a>';
        echo '</div>';
        $config['js'] ??= "";
        $config['js'] .= "<script>
         $(document).ready(function() {
         $(document).on('click', '.toggle-text', function() {
            const td = $(this);
            const row = td.closest('tr');
            const el = row.find('.comment');
            
            if (el.hasClass('text-truncate')) {
               const icon = row.find('.glyphicon-collapse-down');
               icon.removeClass('glyphicon-collapse-down').addClass('glyphicon-collapse-up')
              // Expanding text
              el.removeClass('text-truncate')
                .css('height', '20px')
                .css({
                  'white-space': 'normal',
                  'overflow': 'visible',
                  'text-overflow': 'unset'
                })
                .animate({ height: el[0].scrollHeight }, 300);
            } else {
              // Collapsing text
                const icon = row.find('.glyphicon-collapse-up');
               icon.removeClass('glyphicon-collapse-up').addClass('glyphicon-collapse-down')
            
              el.addClass('text-truncate')
                .animate({ height: '20px' }, 300, function() {
                  el.css({
                    'white-space': 'nowrap',
                    'overflow': 'hidden',
                    'text-overflow': 'ellipsis'
                  });
                });
            }
          });
        });
        </script>";
        require_once($this->url_ftp . 'templates/bottom.php');
    }
}
