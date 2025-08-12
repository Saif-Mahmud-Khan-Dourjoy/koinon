<?php

namespace koinon\lehrdeputat\view;

use FormField;
use mysqli_result;
use PolyForm;
use Select;

class LehrdeputatMgmtView
{
    public string $url_lang;
    public string $url_ftp;
    public string $file_url;

    public function __construct()
    {
        global $url_lang, $url_ftp, $file_url;
        $this->url_ftp = $url_ftp;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
    }

    /**
     * @param array<string, string> $options  value => label
     */
    public function printSelect(
        array $options,
        string $id,
        string $urlparam,
        int $size,
        ?string $allowAll = null,
        string $add_classes = ''
    ): void {
        global $request;

        echo '<div class="col-sm-' . $size . '">';
        echo '<select id="' . $id . '" name="' . $id . '" class="form-select' . $add_classes . '" onchange="window.location.href=\'?' . $urlparam . '=\' + this.options[this.selectedIndex].value">';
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
     * @param array<string, mixed> $usr
     *
     * @return void
     */
    public function displayLehrstuhlSection(array $usr): void
    {
        require_once($this->url_ftp . 'templates/top.php');

        echo content(205);

        /* --- lehrstuhl --- */
        echo '<h2>' . htmlspecialchars_decode((string)$usr['lehrstuhl']) . '</h2>';
    }


    /**
     * @param array<string, mixed> $usr
     * @param array<int, string> $round
     * @param array<string, mixed> $config
     * @param array<string, string> $parsed_users_change_history
     * @param mysqli_result $req_lv
     * @param array<int, array{id: int, art: string, short: string, faktor: float}> $lv_category
     * @param array<int, string> $yesno
     * @param mysqli_result $req_ab
     * @param array<int, array{id: int, art: string, faktor: float}> $ab_cat
     * @param array<string, mixed> $calc_ab
     * @param callable $color_text
     * @param null|array{bezeichnung: string} $amtsbezeichnungData
     * @param array<int, array<int, array{firstname: string, lastname: string, percentage: float}>> $lvUsersData
     *
     * @return void
     */
    public function renderUserViewWithID(
        array $usr,
        array $round,
        array $config,
        ?array $amtsbezeichnungData,
        array $parsed_users_change_history,
        iterable $req_lv,
        array $lv_category,
        array $yesno,
        iterable $req_ab,
        array $ab_cat,
        array $calc_ab,
        callable $color_text,
        array $lvUsersData
    ): void {

        // Add CSS for print media to hide colors
        echo '<style>
        @media print {
            .color-change-text,
            .color-change-text * {
                color: black !important;
                background-color: transparent !important;
            }
            
            /* Hide any red or orange colored elements during print */
            [style*="color: red"],
            [style*="color: orange"],
            [style*="color:#ff0000"],
            [style*="color:#ffa500"],
            [style*="background-color: red"],
            [style*="background-color: orange"] {
                color: black !important;
                background-color: transparent !important;
            }
        }
        </style>';

        // Add CSS for print media to hide the hover message
        echo '<style>
        @media print {
            .hover-message {
                display: none !important;
            }
        }
        </style>';

        echo '<span class="hover-message color-change-text" style="color: red; font-weight: bold; letter-spacing: 0.5px;">' . vars('hover_message') . '</span><br>';

        echo '<p>Semester: <strong>' . $round[$usr['round_id']] . '</strong></p>';
        echo '<table><tr><td style="width: 350px;">' . vars('to_the') . '<br />' . vars('dean_of') . ' ' . $config['school_name'] . '<br />' . vars('theTUM') . '</td>';

        // 1. name
        echo '<td><strong>' . $usr['firstname'] . ' ' . $usr['lastname'] . '</strong><br />';
        if ($usr['approved']) {
            echo '<strong>' . vars('dep_confirmed') . '</strong><br />';
        }


        // 2. category
        if (!empty($parsed_users_change_history['amtsbezeichnung_id'])) {
            $bezeichnung = $amtsbezeichnungData ? $amtsbezeichnungData['bezeichnung'] : $parsed_users_change_history['amtsbezeichnung_id'];
            echo '<span class="color-change-text">' . $color_text(
                $usr['amtsbezeichnung_id'] != $parsed_users_change_history['amtsbezeichnung_id'],
                $usr['bezeichnung'],
                $bezeichnung
            ) . '</span>';
        } else {
            echo $usr['bezeichnung'] . '<br />';
        }
        echo '<br />';

        // 3. teaching load
        echo vars('lehrverpflichtung') . ': ';

        if (!empty($parsed_users_change_history['lehrverpflichtung'])) {
            echo '<span class="color-change-text">' . $color_text(
                $usr['lehrverpflichtung'] != $parsed_users_change_history['lehrverpflichtung'],
                $usr['lehrverpflichtung'],
                $parsed_users_change_history['lehrverpflichtung']
            ) . '</span>';
        } else {
            echo $usr['lehrverpflichtung'];
        }
        echo ' SWS</td></tr></table>';

        /* --- events --- */
        echo '<h2>' . vars('events') . '</h2>';

        echo '<table class="table table-striped table-bordered">';
        echo '<thead>';
        echo '<tr><th style="width: 250px;">1. ' . vars('veranstaltung') . '<br />2. ' . vars('lv_number') . '<br />3. ' . vars('art') . ' d. ' . vars('veranstaltung') . '<br />4. ' . vars('interdisciplinary') . '<br />5. ' . vars('prev_event') . '<br />6. ' . vars('comment') . '</th>';
        echo '<th>SWS</th><th>Block</th><th style="width: 130px;">' . vars('lehrende') . '</th><th>' . vars('pariticpant') . '</th><th>' . vars('faktor') . '</th><th>LUVF</th></tr>';
        echo '</thead>';
        $sum_lv = 0;
        echo '<tbody>';
        $events_editable_9_fields_array = ["title", "lvnr", "type", "interdisciplinary", "sto_vorgesehen", "comments", "sws", "block", "teilnehmer"];
        while ($deputat_va = $req_lv->fetch_assoc()) {
            // Get the pre-fetched LV user data instead of calling the model
            $lv_depusr_data = $lvUsersData[$deputat_va['id']] ?? [];

            if (is_null($deputat_va['change_history'])) {
                $parsed_events_change_history = [];
            } else {
                parse_str((string)$deputat_va['change_history'], $parsed_events_change_history);
            }
            echo '<tr><td>';
            foreach ($events_editable_9_fields_array as $editable_field) {
                $text_to_display = '';
                if ($editable_field == 'title') {
                    $text_to_display = '<strong>' . $deputat_va[$editable_field] . '</strong><br/>';
                } elseif ($editable_field == 'lvnr') {
                    echo '2. ';
                    $text_to_display = $deputat_va['lvnr'] . '<br/>';
                } elseif ($editable_field == 'type') {
                    echo '3. ';
                    $text_to_display = $lv_category[$deputat_va['type']]['art'];
                } elseif ($editable_field == 'interdisciplinary') {
                    echo ' | 4. ';
                    $text_to_display = !is_null($deputat_va['interdisciplinary']) ? $yesno[$deputat_va['interdisciplinary']] : '';
                } elseif ($editable_field == 'sto_vorgesehen') {
                    echo ' | 5. ';
                    $text_to_display = !is_null($deputat_va['sto_vorgesehen']) ? $yesno[$deputat_va['sto_vorgesehen']] : '';
                } elseif ($editable_field == 'comments' && !empty($deputat_va['comments'])) {
                    echo '<br/>6. ';
                    $text_to_display = $deputat_va['comments'] . '</td>';
                } elseif ($editable_field == 'sws') {
                    echo '<td style="text-align: center;">';
                    $text_to_display = $deputat_va['sws'] . '</td>';
                } elseif ($editable_field == 'block') {
                    echo '<td style="text-align: center;">';
                    $text_to_display = !is_null($deputat_va['block']) ? $yesno[$deputat_va['block']] : '' . '</td>';
                } elseif ($editable_field == 'teilnehmer') {
                    echo '<td style="text-align: center;">';
                    // Use the pre-fetched data instead of model call
                    foreach ($lv_depusr_data as $depusr) {
                        $perc = $depusr['percentage'] * 100;
                        echo $depusr['firstname'] . ' ' . $depusr['lastname'] . ' (' . $perc . '%)<br />';
                    }
                    echo '</td>';
                    echo '<td style="text-align: center;">';
                    $text_to_display = $deputat_va['teilnehmer'] . '</td>';
                }


                if (!empty($parsed_events_change_history[$editable_field])) {
                    if ($editable_field == 'type') {
                        echo '<span class="color-change-text">' . $color_text(
                            $deputat_va[$editable_field] != $parsed_events_change_history[$editable_field],
                            $text_to_display,
                            $parsed_events_change_history[$editable_field] === 'newly added'
                                    ? 'newly added'
                                    : $lv_category[is_numeric($parsed_events_change_history[$editable_field])
                                    ? $parsed_events_change_history[$editable_field]
                                    : $deputat_va[$editable_field]]['art']
                        ) . '</span>';
                    } else {
                        echo '<span class="color-change-text">' . $color_text(
                            $deputat_va[$editable_field] != $parsed_events_change_history[$editable_field],
                            $text_to_display,
                            $parsed_events_change_history[$editable_field]
                        ) . '</span>';
                    }
                } else {
                    echo $text_to_display;
                }
            }
            echo '<td style="text-align: center;">' . $lv_category[$deputat_va['type']]['faktor'] . '</td>';
            $calc_sws = (float) $lv_category[$deputat_va['type']]['faktor'] * (float) $deputat_va['percentage'] * (float) $deputat_va['sws'];
            echo '<td style="text-align: center;">' . $calc_sws . '</td>';
            echo '</tr>';

            $sum_lv = $sum_lv + $calc_sws;
        }
        echo '<tr style="font-weight: bold;"><td colspan="6">' . vars('sum_caps') . '</td><td style="text-align: center;">' . round($sum_lv, 2) . '</td></tr>';
        echo '</tbody>';
        echo '</table>';

        /* --- theses --- */
        echo '<h2>' . vars('theses') . '</h2>';

        echo '<table class="table table-striped table-bordered" style="width:580px;">';
        echo '<thead>';
        echo '<tr><td style="width: 180px;"><b>Student</b></td><td><b>' . vars('art') . '</b></td><td><b>' . vars('faktor') . '</b></td></tr>';
        echo '</thead>';
        $sum_ab = 0;
        echo '<tbody>';
        while ($deputat_ab = $req_ab->fetch_assoc()) {
            echo '<tr>';
            echo '<td>' . $deputat_ab['firstname'] . ' ' . $deputat_ab['lastname'] . ' (' . $deputat_ab['matrikel'] . ')</td>';
            echo '<td>' . $ab_cat[$deputat_ab['sa_category']]['art'] . '</td>';
            echo '<td style="text-align: center;">' . $ab_cat[$deputat_ab['sa_category']]['faktor'] . '</td>';
            echo '</tr>';

            $sum_ab = $sum_ab + $ab_cat[$deputat_ab['sa_category']]['faktor'];
        }
        echo '<tr style="font-weight: bold;"><td colspan="2">' . vars('sum_caps') . '</td><td style="text-align: center;">' . round($calc_ab['anrechenbar'], 2) . '</td></tr>';
        echo '</tbody>';
        echo '</table>';

        $total = $calc_ab['anrechenbar'] + $sum_lv;
        $diff = $total - $usr['lehrverpflichtung'];
        $diff = round($diff, 2);
        echo '<p><strong>' . vars('target_caps') . ': ' . $usr['lehrverpflichtung'] . ' | ' . vars('is_caps') . ': ' . $total . ' | ' . vars('diff_caps') . ': ' . $diff . '</strong></p>';
        echo '<br><br>';
        echo '<table class="table table-striped table-bordered">';
        echo '<thead><tr><th>' . vars('deviation_justification') . '</th></tr></thead>';
        echo '<tbody><tr><td>';
        if (!empty($parsed_users_change_history['submit_comment'])) {
            echo '<span class="color-change-text">' . $color_text(
                $usr['submit_comment'] != $parsed_users_change_history['submit_comment'],
                nl2br((string)$usr['submit_comment']),
                nl2br((string)$parsed_users_change_history['submit_comment'])
            ) . '</span>';
        } else {
            echo $usr['submit_comment'] ? nl2br((string)$usr['submit_comment']) : '';
        }
        echo '</td></tr></tbody>';
        echo '</table>';
    }


    /**
     * @param array<int, string> $round
     * @param int|string $get_round
     * @param array<string, mixed> $request
     */
    public function renderUserView(
        array $round,
        int|string $get_round,
        array $request,
    ): void {
        require_once($this->url_ftp . 'templates/top.php');

        echo content(205);
        /* SWITCH ANTRAGSRUNDE */
        $round_select = new PolyForm();
        $round_select->switch_round($round, $get_round);
        echo '<p><a href="' . $this->url_lang . $this->file_url . 'Deficit/" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('deficit_check') . '</a></p>';

        echo '<br>';

        echo '<table class="table table-striped table-bordered table-hover">';
        echo '<thead>';
        echo '<tr>';
        echo '<th><a href="?sort=name">Name';
        if ((isset($request['get']['sort']) and $request['get']['sort'] == 'name') or !isset($request['get']['sort'])) {
            echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
        }
        echo '</a></th>';
        echo '<th><a href="?sort=chair">' . vars('chair');
        if (isset($request['get']['sort']) and $request['get']['sort'] == 'chair') {
            echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
        }
        echo '</a></th>';
        echo '<th><a href="?sort=lehrverpflichtung">' . vars('commitment');
        if (isset($request['get']['sort']) and $request['get']['sort'] == 'lehrverpflichtung') {
            echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
        }
        echo '</a></th>';
        echo '<th><a href="?sort=erbracht">' . vars('provided');
        if (isset($request['get']['sort']) and $request['get']['sort'] == 'erbracht') {
            echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
        }
        echo '</a></th>';
        echo '<th><a href="?sort=diff">' . vars('difference');
        if (isset($request['get']['sort']) and $request['get']['sort'] == 'diff') {
            echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
        }
        echo '</a></th>';
        echo '<th><a href="?sort=approved">' . vars('personally_confirmed');
        if (isset($request['get']['sort']) and $request['get']['sort'] == 'approved') {
            echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
        }
        echo '</a></th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';


    }

    /**
     * Render deputate rows table
     *
     * @param array<string, mixed> $deputat Associative array with keys like 'id', 'name', 'change_history', 'chair', 'lehrverpflichtung', 'erbracht', 'diff', 'approved', 'timestamp'
     * @param bool $course_unchanged
     * @param callable $color_text Function with signature (bool $color_condition, string $uncolored_text, ?string $hover_text = null): string
     */
    public function renderDeputatRow(array $deputat, bool $course_unchanged, callable $color_text): void
    {

        echo '<tr>';
        echo '<td><a href="' . $this->url_lang . $this->file_url . 'Verpflichtete/' . $deputat['id'] . '">';
        // entry text is in orange when it is entirely new; in red if anything being modified; in black if nothing changed
        if (is_null($deputat['change_history']) && $course_unchanged) {
            echo $color_text((bool) $deputat['change_history'], $deputat['name']);
        } else {
            echo $color_text(
                !empty($deputat['change_history']) || !$course_unchanged,
                $deputat['name'],
                substr_count((string)$deputat['change_history'], 'newly added') == 3 ? 'newly added' : null
            );
        }
        echo '</a></td>';
        echo '<td>' . htmlspecialchars_decode((string)$deputat['chair']) . '</td>';
        echo '<td>' . $deputat['lehrverpflichtung'] . ' SWS</td>';
        echo '<td>' . $deputat['erbracht'] . ' SWS</td>';
        echo '<td>' . $deputat['diff'] . ' SWS</td>';
        echo '<td>';
        if ($deputat['approved'] == 1) {
            echo date('d.m.Y', $deputat['timestamp']);
        } else {
            echo vars('no');
        }
        echo '</td>';
        echo '</tr>';
    }


    /**
     * Outputs the closing tags for the deputat table and includes the bottom template.
     *
     * @return void
     */
    public function renderDeputatTableFooter(): void
    {
        echo '</tbody>';
        echo '</table>';

        require_once($this->url_ftp . 'templates/bottom.php');
    }


    public function renderOverview(): void
    {
        require_once($this->url_ftp . 'templates/top.php');
        echo content(61);

        echo '<div class="row">';
        echo '<div class="col-sm-6 mb-3">';
        echo '<div class="card">
              <div class="card-header">
                <h3 class="card-title">' . vars('chair') . '</h3>
              </div>
              <div class="card-body">
            <p>' . vars('chair_listing') . '</p>
            <p><a href="' . $this->url_lang . $this->file_url . 'Lehrstuhl" role="button" class="btn btn-primary">' . vars('chair_overview') . '</a></p>
            </div>
            </div>';
        echo '</div><div class="col-sm-6">';
        echo '<div class="card">
              <div class="card-header">
                <h3 class="card-title">' . vars('committed') . '</h3>
              </div>
              <div class="card-body">
            <p>' . vars('emp_listing') . '</p>
            <p><a href="' . $this->url_lang . $this->file_url . 'Verpflichtete" role="button" class="btn btn-primary">' . vars('employee_overview') . '</a></p>
            </div>
            </div>';
        echo '</div></div>';
        echo '<div class="row"><div class="col-sm-6">';
        echo '<div class="card">
              <div class="card-header">
                <h3 class="card-title">Export</h3>
              </div>
              <div class="card-body">
            <p>' . vars('deputation_export') . '</p>
            <p><a href="' . $this->url_lang . $this->file_url . 'Export" role="button" class="btn btn-primary">' . vars('to_export') . '</a></p>
            </div>
            </div>';
        echo '</div><div class="col-sm-6 mb-3">';
        echo '<div class="card">
              <div class="card-header">
                <h3 class="card-title">' . vars('app_rounds') . '</h3>
              </div>
              <div class="card-body">
            <p>' . vars('sembysem_reg') . '</p>
            <p><a href="' . $this->url_lang . 'Lehrdeputate/Antragsrunden" role="button" class="btn btn-primary">' . vars('to_application_round_overview') . '</a></p>
            </div>
            </div>';
        echo '</div></div>';
        echo '<div class="row"><div class="col-sm-6 mb-3">';
        echo '<div class="card">
              <div class="card-header">
                <h3 class="card-title">' . vars('manual_registration') . '</h3>
              </div>
              <div class="card-body">
            <p>' . vars('several_thesis_lock') . '</p>
            <p><a href="' . $this->url_lang . $this->file_url . 'Manuelle-Erfassung" role="button" class="btn btn-primary">' . vars('for_registration') . '</a></p>
            </div>
            </div>';
        echo '</div><div class="col-sm-6 mb-3">';
        echo '<div class="card">
              <div class="card-header">
                <h3 class="card-title">' . vars('deficit_check') . '</h3>
              </div>
              <div class="card-body">
            <p>' . vars('deficit_check_content') . '</p>
            <p><a href="' . $this->url_lang . $this->file_url . 'Deficit" role="button" class="btn btn-primary">' . vars('deficit_check') . '</a></p>
            </div>
            </div>';
        echo '</div></div>';
        echo '<div class="row"><div class="col-sm-6 mb-3">';
        echo '<div class="card">
              <div class="card-header">
                <h3 class="card-title">' . vars('lehrdeputat_teaching_load_cross_check') . '</h3>
              </div>
              <div class="card-body">
            <p>' . vars('lehrdeputat_teaching_load_cross_check_content') . '</p>
            <p><a href="' . $this->url_lang . $this->file_url . 'Cross-Check-Courses" role="button" class="btn btn-primary">' . vars('lehrdeputat_teaching_load_cross_check') . '</a></p>
            </div>
            </div>';
        echo '</div><div class="col-sm-6 mb-3">';
        echo '<div class="card">
              <div class="card-header">
                <h3 class="card-title">' . vars('lehrdeputat_import') . '</h3>
              </div>
              <div class="card-body">
            <p>' . vars('lehrdeputat_import_content') . '</p>
            <p><a href="' . $this->url_lang . $this->file_url . 'Import" role="button" class="btn btn-primary">' . vars('lehrdeputat_import') . '</a></p>
            </div>
            </div>';
        echo '</div></div>';
        require_once($this->url_ftp . 'templates/bottom.php');
    }



    /**
     * Renders the deficit check page header and a message if no round forms exist.
     *
     * @param array<int, string> $round_forms
     * @return void
     */
    public function renderDeficitHeaderAndCheck(array $round_forms): void
    {
        require_once($this->url_ftp . 'templates/top.php');
        echo '<h1>' . vars('deficit_check') . '</h1>';
        echo content(210);

        // Check if any submitted semesters exist first
        if (empty($round_forms)) {
            echo '<div class="alert alert-info">' . vars("no_deficit") . '</div>';
            require_once($this->url_ftp . 'templates/bottom.php');
        }
    }

    /**
     * Outputs a line break.
     *
     * @return void
     */
    public function renderLineBreak(): void
    {
        echo '<br>';
    }


    /**
     * Render the deficit table header with controls and selected rounds.
     *
     * @param int $begin
     * @param int $end
     * @param string $sort
     * @param int[] $selected_rounds
     * @param array<int, string> $round_forms
     * @return void
     */
    public function renderDeficitTableHeader(int $begin, int $end, string $sort, array $selected_rounds, array $round_forms): void
    {
        echo '<div class="d-flex gap-2 mb-3">';
        echo '<button type="button" class="btn btn-primary" onclick="window.location.href=\'?send=1&begin=' . $begin . '&end=' . $end . '\'">Send Deficit Emails</button>';
        echo '<a href="' . $this->url_lang . $this->file_url . 'exportDeficit/" class="btn btn-primary" role="button">';
        echo '<span class="glyphicon glyphicon-save-file" aria-hidden="true"></span> ' . vars('export') . '</a>';
        echo '</div>';

        echo '<div class="table-responsive">';
        echo '<table class="table table-striped table-bordered table-hover">';
        echo '<thead>';

        // First header row
        echo '<tr>';
        echo '<th rowspan="2"><a href="?begin=' . $begin . '&end=' . $end . '&sort=name">' . vars('name');
        if ($sort == 'name') {
            echo ' <i class="glyphicon glyphicon-sort-by-attributes"></i>';
        }
        echo '</a></th>';
        echo '<th rowspan="2"><a href="?begin=' . $begin . '&end=' . $end . '&sort=chair">' . vars('chair');
        if ($sort == 'chair') {
            echo ' <i class="glyphicon glyphicon-sort-by-attributes"></i>';
        }
        echo '</a></th>';

        // Semester headers
        foreach ($selected_rounds as $round_id) {
            echo '<th class="d-none d-md-table-cell" colspan="2" style="text-align:center;">' . $round_forms[$round_id] . '</th>';
        }

        // Total headers
        echo '<th colspan="3" style="text-align:center;">' . vars("total") . '</th>';
        echo '</tr>';

        // Second header row
        echo '<tr>';
        foreach ($selected_rounds as $round_id) {
            echo '<th class="d-none d-md-table-cell">' . vars('commitment') . ' </th>';
            echo '<th class="d-none d-md-table-cell">' . vars('provided') . ' </th>';
        }
        echo '<th>' . vars('commitment') . ' </th>';
        echo '<th>' . vars('provided') . ' </th>';
        echo '<th><a href="?begin=' . $begin . '&end=' . $end . '&sort=diff">' . vars('difference');
        if ($sort == 'diff') {
            echo ' <i class="glyphicon glyphicon-sort-by-attributes"></i>';
        }
        echo '</a></th>';
        echo '</tr>';
        echo '</thead>';

        echo '<tbody>';
    }


    /**
     * Render the table body for users with a negative total deficit.
     *
     * @param array<int, array<string, mixed>> $deputate
     * @param int[] $selected_rounds
     * @return void
     */
    public function renderDeficitTableBody(array $deputate, array $selected_rounds): void
    {
        $begin = $_SESSION['lehrdeputat_round_begin'] ?? null;
        $end = $_SESSION['lehrdeputat_round_end'] ?? null;

        foreach ($deputate as $user_id => $deputat) {
            //            if ($deputate[$user_id]['total']['diff'] < 0) {
            //                echo '<tr>';
            //                $url = $this->url_lang . $this->file_url . 'Deficit/' . $deputat['id'];
            //
            //                // Append begin and end if they exist
            //                if ($begin !== null && $end !== null) {
            //                    $url .= '?begin=' . $begin . '&end=' . $end;
            //                }
            //
            //                echo '<tr>';
            //                echo '<td><a href="' . $url . '">' . $deputat['name'] . '</a></td>';
            //                echo '<td>' . htmlspecialchars_decode((string)$deputat['chair']) . '</td>';


            if ($deputate[$user_id]['total']['diff'] < 0) {
                echo '<tr>';
                echo '<td><a href="' . $this->url_lang . $this->file_url . 'Deficit/' . $deputat['id'] . '">' . $deputat['name'] . '</a></td>';
                echo '<td>' . htmlspecialchars_decode((string)$deputat['chair']) . '</td>';

                // Semester data (only for selected rounds)
                foreach ($selected_rounds as $round_id) {
                    if (isset($deputat['semesters'][$round_id])) {
                        $sem = $deputat['semesters'][$round_id];
                        echo '<td class="d-none d-md-table-cell">' . round($sem['lehrverpflichtung'], 2) . '</td>';
                        echo '<td class="d-none d-md-table-cell">' . round($sem['erbracht'], 2) . '</td>';
                    } else {
                        echo '<td class="d-none d-md-table-cell">-</td><td class="d-none d-md-table-cell">-</td>';
                    }
                }

                // Total data
                echo '<td>' . round($deputat['total']['lehrverpflichtung'], 2) . '</td>';
                echo '<td>' . round($deputat['total']['erbracht'], 2) . '</td>';

                $diff = round($deputat['total']['diff'], 2);
                $color = $diff < 0 ? '#FF0000' : '#008000';
                echo '<td><span style="color:' . $color . ';">' . $diff . ' SWS</span></td>';
                echo '</tr>';
            }
        }

        echo '</tbody>';
        echo '</table>';
        echo '</div>';
    }


    public function renderTeachingLoadCrossCheckTitle(): void
    {
        echo '<h1>' . vars('lehrdeputat_teaching_load_cross_check') . '</h1>';
    }

    /**
     * Render the top layout and tabs for Lehrdeputat teaching load cross-check page.
     *
     * * @param int $get_round The round ID or identifier from GET parameters.
     *
     * @return void
     */
    public function renderCrossCheckTop(int $get_round): void
    {

        echo '<br>';
        echo '<ul class="nav nav-tabs" role="tablist">';
        echo '<li class="nav-item"><a class="nav-link active" href="' . $this->url_lang . 'Lehrdeputate/Verwaltung/Cross-Check-Courses?r=' . $get_round . '">' . vars('events') . '</a></li>';
        echo '<li class="nav-item"><a class="nav-link" href="' . $this->url_lang . 'Lehrdeputate/Verwaltung/Cross-Check-Theses?r=' . $get_round . '">' . vars('sup_work') . '</a></li>';
        echo '</ul>';

        echo '<p></p>';
    }


    /**
     * Render the filter panel with select dropdowns.
     *
     * @param array<string, string> $chair_options
     * @param array<string, string> $people_options
     * @param array<string, string> $lvnr_options
     *
     * @return void
     */
    public function renderFilterPanel(array $chair_options, array $people_options, array $lvnr_options): void
    {
        echo '<div class="card mb-3">';
        echo '<div class="card-header"><b>Filter</b></div>';
        echo '<div class="card-body">';
        echo '<form class="row g-3" method="get">';

        $this->printSelect($chair_options, 'chair', 'c', 4, null, ' select_searchable');
        $this->printSelect($people_options, 'person', 'p', 4, null, ' select_searchable');
        $this->printSelect($lvnr_options, 'lvnr', 'lvnr', 4, null, ' select_searchable');

        echo '</form>';
        echo '</div>';
        echo '</div>';
    }

    public function renderNoDataAlert(): void
    {
        echo '<div class="alert alert-warning" role="alert">' . vars('no_data') . '</div>';
    }


    /**
     * Render the header and summary section of a VA card.
     *
     * Outputs HTML for the card header and body including the VA title,
     * LVNR, type of course (art), SWS value, and calculated LUFV value with styling.
     *
     * @param array{title:string, lvnr:string, type:string, sws:float} $va_value VA details
     * @param array<int, array{id: int, art: string, short: string, faktor: float}> $lv_category Category data.
     *
     * @return void
     */
    public function renderVaCardHeader(array $va_value, array $lv_category): void
    {
        echo '<div class="card mb-3">';
        echo '<div class="card-header"><h3 class="card-title mb-0">' . $va_value['title'] . '</h3></div>';

        echo '<div class="card-body">';
        echo '<p><span> lvnr: ' . $va_value['lvnr'] . '</span></p>';
        echo '<p><span>' . vars('art') . ': ' . $lv_category[$va_value['type']]['art'] . '</span>';
        echo '<span> | ' . $va_value['sws'] . ' SWS</span>';
        $lufv_sws = $va_value['sws'] * $lv_category[$va_value['type']]['faktor'];
        echo '<span> | LUFV: <span style="font-style:italic; color: #006400;" title="' . $va_value['sws'] . ' SWS * Faktor ' . $lv_category[$va_value['type']]['faktor'] . '">' . round($lufv_sws, 2) . ' SWS</span></span>';
        echo '</p>';
    }


    /**
     * Echo opening div tag with ID based on $va_id.
     *
     * @param int|string $va_id
     * @return void
     */
    public function openDeputatUsersDiv(int|string $va_id): void
    {
        echo '<div id="deputat_users_' . $va_id . '">';
    }



    /**
     * Render VA users with percentage and calculated SWS.
     *
     * @param mysqli_result $lv_usr_req Database result set of users linked to the VA
     * @param array{title:string, lvnr:string|int, type:string, sws:float} $va_value VA details
     * @param array<int, array{id: int, art: string, short: string, faktor: float}> $lv_category Category data.
     *
     * @return float Sum of user percentages (decimal)
     */
    public function renderVaUsersExact(mysqli_result $lv_usr_req, array $va_value, array $lv_category): float
    {
        $sum_percentage = 0;
        while ($lv_usr = $lv_usr_req->fetch_assoc()) {
            $percentage = (float) $lv_usr['percentage'] * 100;
            $sum_percentage += $lv_usr['percentage'];
            $calc_sws = (float) $lv_usr['percentage'] * (float) $va_value['sws'] * $lv_category[(float) $va_value['type']]['faktor'];
            echo '<p>' . $percentage . ' %: ' . $lv_usr['lastname'] . ', ' . $lv_usr['firstname'] . ' | ' . vars('organization') . ': ' . htmlspecialchars_decode((string)$lv_usr['shortname']);
            echo ': <span style="font-style:italic; color:  #FF0000;" title="' . $va_value['sws'] . ' SWS * ' . $percentage . ' % * Faktor ' . $lv_category[$va_value['type']]['faktor'] . '">' . round($calc_sws, 2) . ' SWS</span>';
            echo '</p>';
        }
        echo '</div>';

        return $sum_percentage;
    }


    /**
     * Echo two closing div tags.
     *
     * @return void
     */
    public function closeTwoDivs(): void
    {
        echo '</div>';
        echo '</div>';
    }



    /**
     * Render navigation tabs for Cross-Check Courses and Theses.
     *
     * @param int $get_round The round identifier used in URLs.
     *
     * @return void
     */
    public function renderCrossCheckTabs(int $get_round): void
    {
        echo '<br>';
        echo '<ul class="nav nav-tabs" role="tablist">';
        echo '<li class="nav-item"><a class="nav-link" href="' . $this->url_lang . 'Lehrdeputate/Verwaltung/Cross-Check-Courses?r=' . $get_round . '">' . vars('events') . '</a></li>';
        echo '<li class="nav-item"><a class="nav-link active" href="' . $this->url_lang . 'Lehrdeputate/Verwaltung/Cross-Check-Theses?r=' . $get_round . '">' . vars('sup_work') . '</a></li>';
        echo '</ul>';
        echo '<p></p>';
    }



    /**
     * Render filter panel with select dropdowns for chair, person, and category.
     *
     * @param array<string, string> $chair_options Options for the chair select dropdown.
     * @param array<string, string> $people_options Options for the person select dropdown.
     * @param array<string, string> $sa_category_options Options for the category select dropdown.
     *
     * @return void
     */
    public function renderFilterPanelThesis(array $chair_options, array $people_options, array $sa_category_options): void
    {
        echo '<div class="card mb-3">';
        echo '<div class="card-header"><b>Filter</b></div>';
        echo '<div class="card-body">';
        echo '<form class="row g-3" method="get">';

        $this->printSelect($chair_options, 'chair', 'c', 4, null, ' select_searchable');
        $this->printSelect($people_options, 'person', 'p', 4, null, ' select_searchable');
        $this->printSelect($sa_category_options, 'sa_category', 'cat', 4, null, ' select_searchable');

        echo '</form>';
        echo '</div>';
        echo '</div>';
    }



    /**
     * Render a student info card with a table header.
     *
     * @param string $student The student name/title to display.
     *
     * @return void
     */
    public function renderStudentCardHeader(string $student): void
    {
        echo '<div class="card mb-3">';
        echo '<div class="card-header"><h3 class="card-title">' . $student . '</h3></div>';
        echo '<div class="card-body">';

        echo '<table class="table table-striped">';
        echo '<thead>';
        echo '<tr>';
        echo '<th>' . vars('lehrstuhl') . '</th>';
        echo '<th>' . vars('art') . '</th>';
        echo '<th>' . vars('betreuer') . '</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
    }


    /**
     * Renders a table row for a student card with chair, category, and supervisor.
     *
     * @param string $chair The chair name, expected to be HTML decoded.
     * @param string $saCategory The category name.
     * @param string $supvervisior The supervisor name.
     *
     * @return void
     */
    public function renderStudentCardRow(string $chair, string $saCategory, string $supvervisior): void
    {
        echo '<tr>';
        echo '<td>' . htmlspecialchars_decode((string)$chair) . '</td>';
        echo '<td>' . $saCategory . '</td>';
        echo '<td>' . $supvervisior . '</td>';
        echo '</tr>';
    }


    public function closeTable(): void
    {
        echo '</tbody>';
        echo '</table>';
    }



    /**
     * Render the Lehrstuhl reset confirmation page with deputate statistics.
     *
     * @param array<string, mixed> $deplst  Contains 'round' and 'lst' info about the chair.
     * @param array{
     *     get?: array<string, string>,
     *     db: array{sid: string}
     * } $request HTTP request data (GET and DB keys).
     * @param array<int, array<string, int|float|string>> $deputate
    List of deputate data per person.
     */
    public function renderLehrstualReset(array $deplst, array $request, array $deputate): void
    {
        require_once($this->url_ftp . 'templates/top.php');
        echo content(204);

        echo '<br>';

        echo '<h2>' . $deplst['round'] . '</h2>';
        echo '<h3>' . $deplst['lst'] . '</h3>';

        echo '<table class="table table-striped table-bordered table-hover">';
        echo '<thead>';
        echo '<tr>';
        echo '<th><a href="?sort=name">Name';
        if ((isset($request['get']['sort']) and $request['get']['sort'] == 'name') or !isset($request['get']['sort'])) {
            echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
        }
        echo '</a></th>';
        echo '<th><a href="?sort=lehrverpflichtung">' . vars('commitment');
        if (isset($request['get']['sort']) and $request['get']['sort'] == 'lehrverpflichtung') {
            echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
        }
        echo '</a></th>';
        echo '<th><a href="?sort=erbracht">' . vars('provided');
        if (isset($request['get']['sort']) and $request['get']['sort'] == 'erbracht') {
            echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
        }
        echo '</a></th>';
        echo '<th><a href="?sort=diff">' . vars('difference');
        if (isset($request['get']['sort']) and $request['get']['sort'] == 'diff') {
            echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
        }
        echo '</a></th>';
        echo '<th><a href="?sort=approved">' . vars('personally_confirmed');
        if (isset($request['get']['sort']) and $request['get']['sort'] == 'approved') {
            echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
        }
        echo '</a></th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';

        foreach ($deputate as $deputat) {
            echo '<tr>';
            echo '<td>';
            echo '<a href="' . $this->url_lang . $this->file_url . 'Verpflichtete/' . $deputat['id'] . '" target="_blank">' . $deputat['name'] . '</a>';
            echo '</td>';
            echo '<td>' . $deputat['lehrverpflichtung'] . ' SWS</td>';
            echo '<td>' . $deputat['erbracht'] . ' SWS</td>';
            echo '<td>' . $deputat['diff'] . ' SWS</td>';
            echo '<td>';
            if ($deputat['approved'] == 1) {
                echo date('d.m.Y', (int) $deputat['timestamp']);
            } else {
                echo 'Nein';
            }
            echo '</td>';
            echo '</tr>';
        }

        echo '</tbody>';
        echo '</table>';


        echo '<h2>' . vars('reset_submission') . '</h2>';
        echo '<p>' . vars('submission_review') . '</p>';
        $reset_form = new PolyForm();
        $reset_form->initialize($this->url_lang . $this->file_url . 'Lehrstuhl/' . $request['db']['sid'], 'reset');
        $reset_form->checkbox('do_reset', [1 => vars('reset_transmission')]);
        $reset_form->transact(vars('reset_submission'), $this->url_lang . $this->file_url . 'Lehrstuhl');

        require_once($this->url_ftp . 'templates/bottom.php');
    }

    /**
     * Render the Lehrstuhl (Chair) view table.
     *
     * @param array<int, array<string, mixed>> $lst
     * List of chairs with submission details
     * @param array<int, string> $round List of available rounds
     * @param int $get_round The current round ID
     * @param array{
     *     get?: array{
     *         sort?: 'name'|'submitted'|'sum'|'sum_approved'
     *     }
     * } $request Request parameters (e.g., GET query)
     */
    public function renderLehrstuhl(array $lst, array $round, int $get_round, array $request): void
    {
        require_once($this->url_ftp . 'templates/top.php');
        echo content(204);

        /* SWITCH ANTRAGSRUNDE */
        $round_select = new PolyForm();
        $round_select->switch_round($round, $get_round);
        echo '<table class="table table-striped table-bordered table-hover">';
        echo '<thead>';
        echo '<tr>';
        echo '<th><a href="?sort=name">' . vars('chair');
        if (isset($request['get']['sort']) and $request['get']['sort'] == 'name') {
            echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
        }
        echo '</a></th>';
        echo '<th><a href="?sort=submitted">' . vars('transmitted');
        if (isset($request['get']['sort']) and $request['get']['sort'] == 'submitted') {
            echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
        }
        echo '</a></th>';
        echo '<th><a href="?sort=sum">' . vars('committed');
        if (isset($request['get']['sort']) and $request['get']['sort'] == 'sum') {
            echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
        }
        echo '</a></th>';
        echo '<th><a href="?sort=sum_approved">' . vars('tl_confirmed');
        if (isset($request['get']['sort']) and $request['get']['sort'] == 'sum_approved') {
            echo ' <i class=" glyphicon glyphicon-sort-by-attributes"></i>';
        }
        echo '</a></th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
        foreach ($lst as $mylst) {
            echo '<tr>';
            if ($mylst['submitted'] == 'Ja') {
                echo '<td><a href="' . $this->url_lang . $this->file_url . 'Lehrstuhl/' . $mylst['submit_id'] . '">' . $mylst['name'] . '</a></td>';
            } else {
                echo '<td>' . htmlspecialchars_decode((string)$mylst['name']) . '</td>';
            }
            echo '<td>' . $mylst['submitted'] . '</td>';
            echo '<td>' . $mylst['sum'] . '</td>';
            echo '<td>' . $mylst['sum_approved'] . '</td>';
            echo '</tr>';
        }
        echo '</tbody>';
        echo '</table>';
        require_once($this->url_ftp . 'templates/bottom.php');
    }

    /**
     * Render the manual thesis registration form.
     *
     * @param array<int, string> $myrounds              Dropdown options for rounds.
     * @param array<int, string> $allls                 Dropdown options for chairs.
     * @param callable(string|null): (string|int) $matrikel_validation  Validation function for matrikel input.
     *
     * @return PolyForm  The rendered form object.
     */
    public function renderManualEntry(
        array $myrounds,
        array $allls,
        callable $matrikel_validation
    ): PolyForm {
        // $matrikel_validation = fn ($value) => empty($request['post']['matrikel']) or strlen((int)$request['post']['matrikel']) != 7 ? vars('correct_entries') : 0;

        $erf = new PolyForm();
        echo '<h1>' . vars('manual_registration') . '</h1>';
        echo '<p>' . vars('several_thesis_lock') . '</p>';
        $erf->initialize($this->url_lang . $this->file_url . 'Manuelle-Erfassung', 'submit1');
        $erf->add((new Select('chair', $allls))->setRequired());
        $erf->add((new Select('round', $myrounds))->setRequired());
        echo '<h3>Student</h3>';
        $erf->add((new FormField('matrikel'))
            ->setValidation($matrikel_validation));
        $erf->transact(vars('Next'), $this->url_lang . $this->file_url);
        return $erf;
    }

    /**
     * Renders the manual entry submission form for a student thesis.
     *
     * @param array{db: array<string, string|int>} $request Request parameters including CSRF token and student data.
     * @param array<int|string, string> $lv_user  Options for supervisors (dropdown values).
     * @param array<int|string, string> $ab_cat_options  Available categories (e.g. thesis types).
     * @param callable $empty_validation  Validation function or callable for required fields.
     * @param array{
     *     matrikel: string,
     *     lastname: string,
     *     firstname: string
     * } $student_found  Student details fetched from DB or form.
     *
     * @return PolyForm  The generated form for submission.
     */
    public function renderManualEntrySubmit(
        array $request,
        array $lv_user,
        array $ab_cat_options,
        callable $empty_validation,
        array $student_found
    ): PolyForm {
        $erf2 = new PolyForm();
        echo '<h1>' . vars('manual_registration') . '</h1>';
        echo '<p>' . vars('several_thesis_lock') . '</p>';
        $erf2->initialize($this->url_lang . $this->file_url . 'Manuelle-Erfassung', 'submit2');
        $erf2->input_hidden('csrf_token_submit1', $request['db']['csrf_token_submit1']);
        $erf2->input_hidden('submit1', true);
        $erf2->input_hidden('chair', $request['db']['chair']);
        $erf2->input_hidden('round', $request['db']['round']);
        $erf2->input_hidden('matrikel', $request['db']['matrikel']);

        echo '<h3>Student</h3>';
        $erf2->input_fixed(vars('matrikel'), $student_found['matrikel']);
        $erf2->input_fixed(vars('lastname'), $student_found['lastname']);
        $erf2->input_fixed(vars('firstname'), $student_found['firstname']);


        echo '<h3>' . vars('betreuer') . '</h3>';
        $erf2->add((new Select('lehrverpflichteter', $lv_user))->setValidation($empty_validation));
        $erf2->add((new Select('type', $ab_cat_options))->setValidation($empty_validation));
        $erf2->transact(vars('submit'), $this->url_lang . $this->file_url);
        return $erf2;
    }


}
