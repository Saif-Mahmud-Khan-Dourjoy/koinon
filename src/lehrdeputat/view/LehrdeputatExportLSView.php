<?php

namespace koinon\lehrdeputat\view;

use mysqli_result;
use PolyForm;
use Select;

use function PHPUnit\Framework\isEmpty;

class LehrdeputatExportLSView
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
     * @param array<int, string> $round_forms
     * @param array<int|string, string> $type_options
     */
    public function overview(array $round_forms, array $type_options): void
    {
        require_once($this->url_ftp . 'templates/top.php');

        echo content(201);

        echo '<br>';
        echo '<ul class="nav nav-tabs" role="tablist">';
        echo '<li class="nav-item"><a class="nav-link amenu" href="' . $this->url_lang . 'Lehrdeputate/Freigabe/Uebermittlung">' . vars('uebermittlung') . '</a></li>';
        echo '<li class="nav-item"><a class="nav-link amenu" href="' . $this->url_lang . 'Lehrdeputate/Freigabe/Bestaetigung">' . vars('bestaetigung') . '</a></li>';
        echo '<li class="nav-item"><a class="nav-link active amenu" href="' . $this->url_lang . $this->file_url . '">Export</a></li>';
        echo '</ul>';

        echo '<p></p> <br>';
        $ld_export = new PolyForm();
        $ld_export->initialize('', 'export');
        $ld_export->add(new Select('round_select', $round_forms));
        $ld_export->add(new Select('type', $type_options));
        $ld_export->transact('Export');

        require_once($this->url_ftp . 'templates/bottom.php');
    }


    /**
     * Renders the top layout and teaching load header section.
     *
     * @param int|string $round_select Selected round ID used to get round name.
     * @param array<int|string, string> $round Array mapping round IDs to round names.
     */
    public function renderTeachingLoadHeader(int|string $round_select, array $round): void
    {
        require_once($this->url_ftp . 'templates/top.php');

        echo '<div class="d-print-block" style="margin-top: 3mm;"></div>';
        echo '<div class="d-print-none">';
        echo '<h1>' . vars('trTeachLoad') . ' ' . ($round[$round_select] ?? '') . '</h1>';
        echo '<p>' . vars('teachingLoadDataView') . '</p>';
        echo '<div class="card bg-info">';
        echo '<div class="card-body">';
        echo '<strong>' . vars('info') . '</strong><br />' . vars('pdf_optimized');
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }


    /**
     * Renders the PDF header and user info section for teaching load notification.
     *
     * @param int|string $round_select Selected round ID.
     * @param array<int|string, string> $round Mapping of round IDs to round names.
     * @param array<string, mixed> $usr User data including firstname, lastname, bezeichnung, lehrverpflichtung, submitted, approved.
     */
    public function renderPdfUserHeader(int|string $round_select, array $round, array $usr): void
    {
        global $config;
        echo '<h3>' . vars('tl_notif') . ' ' . ($round[$round_select] ?? '') . '</h3>';

        echo '<table class="table">';
        echo '<tr>';
        echo '<td style="width: 350px;">' . vars('to_the') . '  <br />' . vars('dean_of') . '   ' . htmlspecialchars((string) $config['school_name']) . '<br />' . vars('theTUM') . '  </td>';
        echo '<td><strong>' . htmlspecialchars((string) $usr['firstname']) . ' ' . htmlspecialchars((string) $usr['lastname']) . '</strong><br />' . htmlspecialchars((string) $usr['bezeichnung']) . '<br />' . vars('lehrverpflichtung') . '  : ' . htmlspecialchars((string) $usr['lehrverpflichtung']) . ' SWS</td>';
        echo '</tr>';
        echo '</table>';

        echo '<div class="card"><div class="card-body">';

        echo '<div>';
        if (!empty($usr['submitted']) && $usr['submitted'] == 1) {
            echo '<span class="glyphicon glyphicon-ok text-success" aria-hidden="true"></span> ' . vars('tl_submitted') . '  ';
        } else {
            echo '<span class="glyphicon glyphicon-remove text-danger" aria-hidden="true"></span> ' . vars('tl_not_submitted') . ' ';
        }
        echo '</div>';

        echo '<div>';
        if (!empty($usr['approved']) && $usr['approved'] == 1) {
            echo '<span class="glyphicon glyphicon-ok text-success" aria-hidden="true"></span> ' . vars('tl_digitally_confirmed') . '  ';
        } else {
            echo '<span class="glyphicon glyphicon-remove text-danger" aria-hidden="true"></span> ' . vars('tl_not_confirmed') . '  ';
        }
        echo '</div>';

        echo '</div></div>';

        echo '<h3>' . vars('events') . '</h3>';
        echo '<table class="table table-bordered">';
        echo '<thead><tr>';
        echo '<th>1. ' . vars('veranstaltung') . '<br />2. ' . vars('art') . ' d. ' . vars('veranstaltung') . '<br />3. ' . vars('interdisciplinary') . '<br />4. ' . vars('prev_event') . '<br />5. ' . vars('comment') . '</th>';
        echo '<th>SWS</th><th>Block</th><th>' . vars('lehrende') . '</th><th>' . vars('participant') . '</th><th>' . vars('factor') . '</th><th>LUVF</th>';
        echo '</tr></thead>';
        echo '<tbody>';
    }


    /**
     * Renders a single teaching event table row and calculates the sum of SWS.
     *
     * @param array{title: string, type: string, interdisciplinary: int, sto_vorgesehen: int,
     *  comments?: string, sws: float, block: int, teilnehmer: int, percentage: float} $deputat_va Lehrveranstaltung data.
     * @param mysqli_result $lv_depusr Result set containing teaching staff with 'firstname', 'lastname', 'percentage'.
     * @param array<int, array{art: string, faktor: float}> $lv_category
     * @param array<int, string> $yesno Mapping for yes/no
     * @param float $sum_lv Current sum of calculated SWS.
     *
     * @return float Updated sum of SWS after adding this event's contribution.
     */
    public function renderTeachingEventRow(
        array $deputat_va,
        mysqli_result $lv_depusr,
        array $lv_category,
        array $yesno,
        float $sum_lv
    ): float {
        echo '<tr>';
        echo '<td><strong>' . $deputat_va['title'] . '</strong><br />' . $lv_category[$deputat_va['type']]['art'] . '<br />3.: ' . $yesno[$deputat_va['interdisciplinary']] . ', 4.: ' . $yesno[$deputat_va['sto_vorgesehen']];
        if (!empty($deputat_va['comments'])) {
            echo '<br />5. ' . $deputat_va['comments'];
        }
        echo '</td>';
        echo '<td style="text-align: center;">' . $deputat_va['sws'] . '</td>';
        echo '<td style="text-align: center;">' . $yesno[$deputat_va['block']] . '</td>';
        echo '<td style="text-align: center;">';
        while ($depusr = $lv_depusr->fetch_assoc()) {
            $perc = (float) $depusr['percentage'] * 100;
            echo $depusr['firstname'] . ' ' . $depusr['lastname'] . ' (' . $perc . '%)<br />';
        }
        echo '</td>';
        echo '<td style="text-align: center;">' . $deputat_va['teilnehmer'] . '</td>';
        echo '<td style="text-align: center;">' . $lv_category[$deputat_va['type']]['faktor'] . '</td>';
        $calc_sws = $lv_category[$deputat_va['type']]['faktor'] * $deputat_va['percentage'] * $deputat_va['sws'];
        echo '<td style="text-align: center;">' . number_format($calc_sws, 2) . '</td>';
        echo '</tr>';

        $sum_lv += $calc_sws;

        return $sum_lv;
    }


    /**
     * Renders the summary row and closes the teaching load table.
     *
     * @param float $sum_lv The sum of Lehrveranstaltungen SWS.
     */
    public function renderTeachingLoadSummary(float $sum_lv): void
    {
        echo '<tr style="font-weight: bold;"><td colspan="6">' . vars('sum_caps') . '</td><td style="text-align: center;">' . number_format($sum_lv, 2) . '</td></tr>';
        echo '</tbody></table>';
    }



    /**
     * Render the thesis summary table and display totals and comments.
     *
     * @param mysqli_result $req_ab MySQLi result set for thesis entries.
     * @param float $calc_ab_anrechenbar The pre-calculated total creditable thesis SWS.
     * @param float $sum_lv Sum of Lehrveranstaltungen SWS.
     * @param array<string, mixed> $usr User data including firstname, lastname, bezeichnung, lehrverpflichtung, submitted, approved.
     * @param array<int, array{art: string, faktor: float}> $ab_cat Thesis categories array.
     */
    public function renderThesesSummary(
        mysqli_result $req_ab,
        float $calc_ab_anrechenbar,
        float $sum_lv,
        array $usr,
        array $ab_cat
    ): void {
        echo '<h3>' . vars('theses') . '</h3>';
        echo '<table class="table table-bordered"><thead><tr><th>Student</th><th>' . vars('art') . '  </th><th>SWS</th></tr></thead>';
        echo '<tbody>';
        $sum_ab = 0;
        while ($deputat_ab = $req_ab->fetch_assoc()) {
            echo '<tr>';
            echo '<td>' . $deputat_ab['firstname'] . ' ' . $deputat_ab['lastname'] . ' (' . $deputat_ab['matrikel'] . ')</td>';
            echo '<td>' . $ab_cat[$deputat_ab['sa_category']]['art'] . '</td>';
            echo '<td style="text-align: center;">' . $ab_cat[$deputat_ab['sa_category']]['faktor'] . '</td>';
            echo '</tr>';

            $sum_ab += $ab_cat[$deputat_ab['sa_category']]['faktor'];
        }
        echo '<tr style="font-weight: bold;"><td colspan="2">' . vars('sum_caps') . '</td><td style="text-align: center;">' . number_format($calc_ab_anrechenbar, 2) . '</td></tr>';
        echo '</tbody></table>';

        $total = $calc_ab_anrechenbar + $sum_lv;
        $diff = $total - $usr['lehrverpflichtung'];

        echo '<div class="card bg-info"><div class="card-body">' . vars('target_caps') . ': ' . $usr['lehrverpflichtung'] . ' | ' . vars('is_caps') . ': ' . number_format($total, 2) . ' | ' . vars('diff_caps') . ': ' . number_format($diff, 2) . '</div></div>';

        echo '<div class="mb-3 row"><label for="submit_comment_' . $usr['user_id'] . '" class="col-sm-4 control-label">' . vars('deviation_justification') . '</label>';
        echo '<div class="col-sm-8">';
        echo empty($usr['submit_comment']) ? '-' : '<p>' . nl2br((string)$usr['submit_comment']) . '</p>';
        echo '</div></div>';
        echo '<div class="page-break"></div>';

    }


    /**
     * Renders print and back buttons and includes the bottom template.
     *
     * @return void
     */
    public function renderPrintBackButtons(): void
    {
        echo '<div class="d-print-none"></div>';
        echo '<div class="noprint">
            <a onclick="window.print()" class="btn btn-info"><span class="glyphicon glyphicon-print" aria-hidden="true"></span> ' . vars('drucken') . '</a>
            <a href="' . $this->url_lang . $this->file_url . '" class="btn btn-secondary">' . vars('back') . '</a>
          </div>';
        require_once($this->url_ftp . 'templates/bottom.php');
    }


}
