<?php

namespace koinon\key_figures\views;

use Form;
use PolyForm;

class KPIsTeachingView
{
    /**
     * Renders the navigation menu and semester selection form
     *
     * @param array<int, string> $semester Available semesters
     * @param array<int|string> $selectedRounds Currently selected semester rounds
     * @param string $selectedView Currently selected view
     * @param string $urlLang Language URL prefix
     * @param string $fileUrl File URL
     * @param string $urlFtp FTP URL for templates
     * @param array<string, array<string, mixed>> $request Request data
     * @return void
     */
    public function renderNavigationMenu(
        array $semester,
        array $selectedRounds,
        string $selectedView,
        string $urlLang,
        string $fileUrl,
        string $urlFtp,
        array $request
    ): void {
        if (!isset($request['get']['popup'])) {
            require_once($urlFtp . 'templates/top.php');
        } else {
            require_once($urlFtp . 'templates/top_min.php');
        }

        echo content(102);

        // Semester selection form
        $roundSelect = new Form();
        $roundSelect->initialize($urlLang . $fileUrl . '?v=' . $selectedView, 'update_semesterview');
        $roundSelect->checkbox('semester', $semester, $selectedRounds);
        $roundSelect->transact(vars('view'));

        // Navigation tabs
        $navItems = [
            'overview' => vars('overview'),
            'deputat' => vars('deputate'),
            'pruefung' => vars('exams'),
            'ab' => vars('theses')
        ];

        echo '<ul class="nav nav-tabs" role="tablist">';
        foreach ($navItems as $view => $label) {
            $activeClass = ($selectedView === $view) ? ' active' : '';
            echo sprintf(
                '<li class="nav-item"><a class="nav-link%s" href="%s%s?v=%s">%s</a></li>',
                $activeClass,
                $urlLang,
                $fileUrl,
                $view,
                $label
            );
        }
        echo '</ul>';
    }
    /**
     * Renders the overview section with data and graphs
     *
     * @param array<string, array<string, mixed>> $request Request data
     * @param string $urlLang Language URL prefix
     * @param string $fileUrl File URL
     * @param array<int|string, array{chair: float|int|string, req: float|int|string, fa: float|int|string, kostenstelle: float|int|string, faid: float|int|string}> $chairs List of chairs
     * @param array<string, array{teilnehmer: int, weighted_credits: float}> $myPruefData Exam data
     * @param array<int, array{department: float|int|string, fid: int, lehrverpflichtung: float, submitted_lv: float, submitted_ab: float, total_ab: float, lv_ist: float, lv_isttot: float}> $mykap Teaching load data
     * @param array{lehrverpflichtung: float, submitted_sws: float}|null $depTotal Total teaching load
     * @param float $sumWeightedCredits Sum of weighted credits
     * @return void
     */
    public function renderOverview(
        array $request,
        string $urlLang,
        string $fileUrl,
        array $chairs,
        array $myPruefData,
        array $mykap,
        ?array $depTotal,
        float $sumWeightedCredits
    ): void {
        echo '<p></p>';
        echo '<h2>' . vars('key_overview') . '</h2>';

        // Subtabs for overview
        $subtabs = [
            'data' => vars('data'),
            'graphs' => vars('graphs')
        ];

        echo '<ul class="nav nav-tabs" role="tablist">';
        foreach ($subtabs as $tab => $label) {
            $activeClass = ($request['get']['v2'] ?? '') === $tab ? ' active' : '';
            echo sprintf(
                '<li class="nav-item"><a class="nav-link%s" href="%s%s?v=overview&v2=%s">%s</a></li>',
                $activeClass,
                $urlLang,
                $fileUrl,
                $tab,
                $label
            );
        }
        echo '</ul>';
        echo '<p></p>';

        $selectedTab = $request['get']['v2'] ?? '';

        if ($selectedTab === 'graphs') {
            $this->renderGraphs($request, $urlLang, $fileUrl);
        } elseif ($selectedTab === 'data') {
            $this->renderDataTable($chairs, $myPruefData, $mykap, $depTotal, $sumWeightedCredits);
        }
    }

    /**
     * Renders the graphs section
     * @param array<string, array<string,string|int>> $request
     */
    private function renderGraphs(array $request, string $urlLang, string $fileUrl): void
    {
        if (!isset($request['get']['popup'])) {
            echo sprintf(
                '<p><a href="%s%s?v=overview&v2=graphs&popup" class="btn btn-primary" target="_blank">%s</a></p>',
                $urlLang,
                $fileUrl,
                vars('full_graph')
            );
        }

        echo '<script type="text/javascript" src="https://www.gstatic.com/charts/loader.js"></script>';
        echo '<div id="ls_details"></div>';
        echo '<div id="ls_pruef"></div>';
        echo '<div id="ls_sws"></div>';
        echo '<div id="ls_median"></div>';
    }

    /**
     * Renders the data table
     * @param array<int|string, array{chair: float|int|string, req: float|int|string, fa: float|int|string, kostenstelle: float|int|string, faid: float|int|string}> $chairs List of chairs
     * @param array<string, array{teilnehmer: int, weighted_credits: float}> $myPruefData Exam data
     * @param array<int, array{department: float|int|string, fid: int, lehrverpflichtung: float, submitted_lv: float, submitted_ab: float, total_ab: float, lv_ist: float, lv_isttot: float}> $mykap Teaching load data
     * @param array{lehrverpflichtung: float, submitted_sws: float}|null $depTotal Total teaching load
     * @param float $sumWeightedCredits Sum of weighted credits
     */
    private function renderDataTable(
        array $chairs,
        array $myPruefData,
        array $mykap,
        ?array $depTotal,
        float $sumWeightedCredits
    ): void {
        echo '<table class="table table-bordered">';
        echo '<thead><tr>';
        echo '<th>' . vars('chair') . '</th>';
        echo '<th>FA</th>';
        echo '<th>SWS LS / SWS ED [%]</th>';
        echo '<th>Dep LS / Dep ED [%]</th>';
        echo '<th>Quotient SWS (sws/dep)</th>';
        echo '<th>' . vars('test_cases') . ' LS / ED [%]</th>';
        echo '<th>Quotient ' . vars('test_cases') . ' / Deputat</th>';
        echo '</tr></thead>';

        foreach ($chairs as $lsid => $lsval) {
            if (isset($myPruefData[$lsid], $mykap[$lsid]) && $depTotal !== null) {
                $swsMeldung = $depTotal['lehrverpflichtung'] != 0
                    ? $mykap[$lsid]['lehrverpflichtung'] / $depTotal['lehrverpflichtung'] * 100
                    : 0;

                $swsTot = $depTotal['submitted_sws'] != 0
                    ? ($mykap[$lsid]['lv_isttot']) / $depTotal['submitted_sws'] * 100
                    : 0;

                $quotSws = $swsTot != 0 ? $swsMeldung / $swsTot : 0;

                $pruefPerc = $sumWeightedCredits != 0
                    ? $myPruefData[$lsid]['weighted_credits'] / $sumWeightedCredits * 100
                    : 0;

                $quotPruef = $swsTot != 0 ? $pruefPerc / $swsTot : 0;

                echo '<tr>';
                echo '<td>' . htmlspecialchars((string)$lsval['chair']) . '</td>';
                echo '<td>' . htmlspecialchars((string)$mykap[$lsid]['department']) . '</td>';
                echo '<td>' . number_format($swsMeldung, 2, ',', '') . '%</td>';
                echo '<td>' . number_format($swsTot, 2, ',', '') . '%</td>';
                echo '<td>' . number_format($quotSws, 2, ',', '') . '</td>';
                echo '<td>' . number_format($pruefPerc, 2, ',', '') . '%</td>';
                echo '<td>' . number_format($quotPruef, 2, ',', '') . '</td>';
                echo '</tr>';
            }
        }

        echo '</table>';
    }

    /**
     * Renders the teaching load table with totals
     *
     * @param array<int|string, array{chair: float|int|string, req: float|int|string, fa: float|int|string, kostenstelle: float|int|string, faid: float|int|string}> $chairs List of chairs
     * @param array<int|string, array{
     *     lehrverpflichtung: float,
     *     lv_ist: float,
     *     lv_isttot: float,
     *     submitted_lv: float,
     *     submitted_ab: float,
     *     total_ab: float
     * }> $teachingLoad Teaching load data by chair
     * @return void
     */
    public function renderTeachingLoadTable(array $chairs, array $teachingLoad): void
    {
        $totalsum_lp = 0.0;
        $totalsum_list = 0.0;
        $totalsum_listtot = 0.0;

        echo '<p></p>';
        echo '<table class="table table-bordered">';
        echo '<thead><tr>';
        echo '<th>' . vars('chair') . '</th>';
        echo '<th>' . vars('target') . ' [SWS]</th>';
        echo '<th>' . vars('reported') . ' (LUFV) [SWS]</th>';
        echo '<th>' . vars('reported') . ' (tot) [SWS]</th>';
        echo '<th>LV [SWS]</th>';
        echo '<th>AB [SWS,LUFV]</th>';
        echo '<th>AB [SWS,tot]</th>';
        echo '<th>Gem (LUFV) / ' . vars('target') . '</th>';
        echo '<th>Gem (tot) / ' . vars('target') . '</th>';
        echo '</tr></thead>';

        foreach ($teachingLoad as $lsid => $thiskap) {
            $perclufv = $thiskap['lehrverpflichtung'] != 0
                ? $thiskap['lv_ist'] / $thiskap['lehrverpflichtung']
                : 0;

            $perctot = $thiskap['lehrverpflichtung'] != 0
                ? $thiskap['lv_isttot'] / $thiskap['lehrverpflichtung']
                : 0;

            $totalsum_lp += $thiskap['lehrverpflichtung'];
            $totalsum_list += $thiskap['lv_ist'];
            $totalsum_listtot += $thiskap['lv_isttot'];

            echo '<tr>';
            echo '<td>' . htmlspecialchars((string)$chairs[$lsid]['chair']) . '</td>';
            echo '<td>' . number_format($thiskap['lehrverpflichtung'], 2, ',', '') . '</td>';
            echo '<td>' . number_format($thiskap['lv_ist'], 2, ',', '') . '</td>';
            echo '<td>' . number_format($thiskap['lv_isttot'], 2, ',', '') . '</td>';
            echo '<td>' . number_format($thiskap['submitted_lv'], 2, ',', '') . '</td>';
            echo '<td>' . number_format($thiskap['submitted_ab'], 2, ',', '') . '</td>';
            echo '<td>' . number_format($thiskap['total_ab'], 2, ',', '') . '</td>';
            echo '<td>' . number_format($perclufv, 2, ',', '') . '</td>';
            echo '<td>' . number_format($perctot, 2, ',', '') . '</td>';
            echo '</tr>';
        }

        // Render totals row
        echo '<tr>';
        echo '<td><strong>' . vars('total_caps') . '</strong></td>';
        echo '<td><strong>' . number_format($totalsum_lp, 2, ',', '') . '</strong></td>';
        echo '<td><strong>' . number_format($totalsum_list, 2, ',', '') . '</strong></td>';
        echo '<td><strong>' . number_format($totalsum_listtot, 2, ',', '') . '</strong></td>';
        echo '<td colspan="5"></td>';
        echo '</tr>';
        echo '</table>';
    }

    /**
     * Renders student work statistics table
     *
     * @param list<array{txt: string, count: int}|int>  $categories Work categories
     * @param array<int|string, array{
     *     chair: string,
     *     fa: string,
     *     categories: array<int, int>
     * }> $chairData Chair data with work statistics
     * @return void
     */
    public function renderStudentWorkTable(array $categories, array $chairData): void
    {
        echo '<p></p>';
        echo '<table class="table table-bordered">';

        // Header row
        echo '<thead><tr>';
        echo '<th>Department</th>';
        echo '<th>' . vars('chair') . '</th>';
        foreach ((array)$categories as $categoryId => $category) {
            echo '<th>' . htmlspecialchars($category['txt'] ?? '') . '</th>';
        }
        echo '</tr></thead>';

        // Data rows
        foreach ($chairData as $chairId => $data) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($data['fa']) . '</td>';
            echo '<td>' . htmlspecialchars($data['chair']) . '</td>';

            foreach ($categories as $categoryId => $category) {
                echo '<td>';
                echo isset($data['categories'][$categoryId])
                    ? htmlspecialchars((string)$data['categories'][$categoryId])
                    : '0';
                echo '</td>';
            }
            echo '</tr>';
        }

        // Totals row
        echo '<tr>';
        echo '<td><strong>' . vars('total_caps') . '</strong></td>';
        echo '<td></td>';
        foreach ($categories as $categoryId => $category) {
            echo '<td><strong>' . ($category['count'] ?? '') . '</strong></td>';
        }
        echo '</tr>';

        echo '</table>';
    }

    /**
     * @param string $url_ftp
     * @param array<string, array<string,string|int>> $request
     * @return void
     */
    public function botttomView(string $url_ftp, array $request): void
    {
        if (!isset($request['get']['popup'])) {
            require_once($url_ftp . 'templates/bottom.php');
        } else {
            require_once($url_ftp . 'templates/bottom_min.php');
        }
    }


    /**
     * Renders the exam data view with import options and statistics
     *
     * @param array<int|string, array{chair: float|int|string, req: float|int|string, fa: float|int|string, kostenstelle: float|int|string, faid: float|int|string}> $chairs List of chairs with their details
     * @param array<string, array{teilnehmer: float, weighted_credits: float}> $myPruefData Exam data per chair
     * @param float $sum_weighted_credits Total sum of weighted credits
     * @param array<string|int, string> $fa Departments mapping
     * @param string $url_lang Language URL prefix
     * @param string $file_url File URL
     * @return void
     */
    public function renderExamView(
        array $chairs,
        array $myPruefData,
        float $sum_weighted_credits,
        array $fa,
        string $url_lang,
        string $file_url
    ): void {
        echo '<p></p>';
        echo sprintf(
            '<p><a href="%s%sImport" class="btn btn-primary">Import %s</a> ' .
            '<a href="%s%sVerteilung" class="btn btn-primary">%s</a></p>',
            $url_lang,
            $file_url,
            vars('exam_dates'),
            $url_lang,
            $file_url,
            vars('crediting')
        );

        $sum_students = 0;
        /** @var array<string|int, float> $fa_accumulated */
        $fa_accumulated = [];

        // Main exam data table
        echo '<table class="table table-bordered">';
        echo '<thead><tr>';
        echo '<th>' . vars('kostenstelle') . '</th>';
        echo '<th>' . vars('chair') . '</th>';
        echo '<th>' . vars('students') . '</th>';
        echo '<th>Credits * Students</th>';
        echo '<th>' . vars('percent') . '</th>';
        echo '</tr></thead>';

        foreach ($chairs as $key => $lsdata) {
            $participants = $myPruefData[$key]['teilnehmer'] ?? 0;
            $weighted_credits = $myPruefData[$key]['weighted_credits'] ?? 0;

            $percentage = $sum_weighted_credits != 0
                ? ($weighted_credits / $sum_weighted_credits * 100)
                : 0;

            echo '<tr>';
            echo '<td>' . htmlspecialchars((string)$lsdata['kostenstelle']) . '</td>';
            echo '<td>' . htmlspecialchars((string)$lsdata['chair']) . '</td>';
            echo '<td>' . number_format($participants, 0, ',', '') . '</td>';
            echo '<td>' . number_format($weighted_credits, 2, ',', '') . '</td>';
            echo '<td>' . number_format($percentage, 2, ',', '') . ' %</td>';
            echo '</tr>';

            $sum_students += $participants;

            $faid = (string)$lsdata['faid'];
            $fa_accumulated[$faid] = ($fa_accumulated[$faid] ?? 0) + $percentage;
        }

        // Summary row
        echo '<tr>';
        echo '<td colspan="2"><strong>' . vars('sum_caps') . '</strong></td>';
        echo '<td><strong>' . number_format($sum_students, 0, ',', '') . '</strong></td>';
        echo '<td><strong>' . number_format($sum_weighted_credits, 2, ',', '') . '</strong></td>';
        echo '<td></td>';
        echo '</tr>';
        echo '</table>';

        // Department accumulation table
        echo '<h2>FA ' . vars('accumulated') . '</h2>';
        echo '<table class="table table-bordered">';
        echo '<thead><tr>';
        echo '<th>Department</th>';
        echo '<th>' . vars('share') . '</th>';
        echo '</tr></thead>';

        foreach ($fa_accumulated as $id => $percentage) {
            $department_name = $fa[$id] ?? '';
            echo '<tr>';
            echo '<td>' . htmlspecialchars((string)$department_name) . '</td>';
            echo '<td>' . number_format($percentage, 2, ',', '') . ' %</td>';
            echo '</tr>';
        }

        echo '</table>';
    }

    /**
     * Renders the import view showing existing imports and upload form
     *
     * @param array<array{
     *     id: int,
     *     title: string,
     *     timestamp: string|float|int,
     *     semester: string
     * }> $importedExams List of imported exam records
     * @param array<string, string|bool> $repair Form field repair flags
     * @param array<string, mixed> $request Request data
     * @param string $urlLang Language URL prefix
     * @param string $fileUrl File URL
     * @param string $urlFtp FTP URL for templates
     * @return void
     */
    public function renderImportView(
        array $importedExams,
        array $repair,
        array $request,
        string $urlLang,
        string $fileUrl,
        string $urlFtp
    ): void {
        require_once($urlFtp . 'templates/top.php');
        echo content(102);

        // Display existing imports table
        echo '<h2>' . vars('exist_recs') . '</h2>';
        echo '<table class="table table-bordered">';
        echo '<thead><tr>';
        echo '<th>#</th>';
        echo '<th>' . vars('desc') . '</th>';
        echo '<th>' . vars('Upload') . '</th>';
        echo '<th>' . vars('incl_data') . '</th>';
        echo '<th>' . vars('action') . '</th>';
        echo '</tr></thead>';

        foreach ($importedExams as $importdata) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars((string)$importdata['id']) . '</td>';
            echo '<td>' . htmlspecialchars($importdata['title']) . '</td>';
            echo '<td>' . htmlspecialchars((string)$importdata['timestamp']) . '</td>';
            echo '<td>' . htmlspecialchars($importdata['semester']) . '</td>';
            echo '<td><a href="' . $urlLang . $fileUrl . 'Import/?delete=' . $importdata['id'] .
                '" class="btn btn-danger">' . vars('delete') . '</a></td>';
            echo '</tr>';
        }
        echo '</table>';

        // Upload form section
        echo '<h2>Upload</h2>';
        echo '<p>' . vars('imp_inst') . '</p>';
        echo '<p>' . vars('imp_col') . '</p>';

        $myupload = new Form();
        $myupload->initialize(
            $urlLang . $fileUrl . 'Import',
            'submitted',
            'post',
            'multipart/form-data'
        );
        $myupload->input('title', $request['post']['title'] ?? '', $repair['title'] ?? false, 'col-sm-3');
        $myupload->file('tumonline_csv', null, $repair['tumonline_csv'] ?? false, null, '.csv,text/cs');
        $myupload->transact(vars('upload'), $urlLang . $fileUrl);

        require_once($urlFtp . 'templates/bottom.php');
    }

    /**
     * Renders the confirmation delete view.
     *
     * @param string $urlFtp FTP URL for templates
     * @param string $urlLang Language URL prefix
     * @param string $fileUrl File URL
     * @param array<string, string|float|int|null>|null $importSet Data of the import record to delete
     * @return void
     */
    public function renderConfirmDeleteView(string $urlFtp, string $urlLang, string $fileUrl, ?array $importSet): void
    {
        require_once($urlFtp . 'templates/top.php');
        echo content(102);

        echo '<h2>' . vars('del_data') . '</h2>';
        echo '<p>' . vars('del_rec') . '</p>';
        $id = isset($importSet['id']) ? (int)$importSet['id'] : 0;
        $confirmDelete = new PolyForm();
        $confirmDelete->initialize($urlLang . $fileUrl . 'Import/?delete=' . $id, 'confirmed');
        $confirmDelete->input_fixed('title', $importSet['title'] ?? '');
        $confirmDelete->input_fixed('date', $importSet['timestamp'] ?? '');
        $confirmDelete->transact(vars('delete'), $urlLang . $fileUrl . 'Import');


    }
}
