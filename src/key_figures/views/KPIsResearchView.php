<?php

namespace koinon\key_figures\views;

use Form;
use PolyForm;

class KPIsResearchView
{
    /**
     * Displays a confirmation page for deleting a key figure.
     *
     * @param PolyForm $la_del The PolyForm instance for handling the deletion.
     * @param array<string, array<string,string|int>> $request The request data containing the key figure to delete.
     * @param string $url_ftp The base URL for the FTP server.
     * @param string $url_lang The base URL for the language files.
     * @param string $file_url The file URL for the import document.
     */
    public function deleteView(PolyForm $la_del, array $request, string $url_ftp, string $url_lang, string $file_url, string $import = 'Import-DocGS'): PolyForm
    {

        require_once($url_ftp . 'templates/top.php');
        echo content(103);
        echo '<h2>'.vars('del_keys').'?</h2>';
        echo '<p>'.vars('del_promotion_data').' <strong>'.$request['db']['del'].'</strong> '.vars('delete').'?';


        $la_del->initialize($url_lang.$file_url.$import.'/?del='.$request['db']['del'], 'deleted');
        $la_del->transact(vars('yes_del_data'), $url_lang.$file_url.$import);
        return $la_del;
    }

    /**
     * @param string $url_ftp
     * @param array<int, array{prom?: float, habil?: float}> $yearslist
     * @param string $url_lang
     * @param string $file_url
     * @param string $year1
     * @param array<string, bool> $repair
     * @return void
     */
    public function importDocView(string $url_ftp, array $yearslist, string $url_lang, string $file_url, string $year1, array $repair): void
    {
        require_once($url_ftp . 'templates/top.php');
        echo content(103);

        echo '<h2>' . vars('exist_recs') . '</h2>';
        echo '<table class="table table-bordered">';
        echo '<thead><tr><th>' . vars('year') . '</th><th>' . vars('data') . ' ' . vars('promos') . '</th><th>' . vars('data') . ' ' . vars('post_doc') . '</th><th>' . vars('action') . '</th></tr></thead>';
        foreach ($yearslist as $year => $data) {
            $promdata = $data['prom'] ?? 0;
            $habildata = $data['habil'] ?? 0;
            echo '<tr><td>' . $year . '</td><td>' . $promdata . '</td><td>' . $habildata . '</td><td><a href="' . $url_lang . $file_url . 'Import-DocGS/?del=' . $year . '" class="btn btn-danger">' . vars('delete') . '</a></td></tr>';
        }
        echo '</table>';

        echo '<h2>Upload</h2>';
        echo '<p>' . vars('docGS_import') . '</p>';

        $myupload = new Form();
        $myupload->initialize($url_lang . $file_url . 'Import-DocGS', 'submitted', 'post', 'multipart/form-data');
        $myupload->input('year', $year1, $repair['year'], 'col-sm-3');
        $myupload->file('docgs_excel', null, $repair['docgs_excel']);
        $myupload->transact(vars('upload'), $url_lang . $file_url);

    }

    /**
     * @param string $url_ftp
     * @param array<int, array{dritt: int}> $yearslist
     * @param string $url_lang
     * @param string $file_url
     * @param string $year1
     * @param array<string, bool> $repair
     * @return void
     */
    public function importView(string $url_ftp, array $yearslist, string $url_lang, string $file_url, string $year1, array $repair): void
    {
        require_once($url_ftp . 'templates/top.php');
        echo content(103);

        echo '<h2>' . vars('exist_recs') . '</h2>';
        echo '<table class="table table-bordered">';
        echo '<thead><tr><th>' . vars('year') . '</th><th>' . vars('funding_data') . '</th><th>' . vars('action') . '</th></tr></thead>';
        foreach ($yearslist as $year => $data) {
            echo '<tr><td>' . $year . '</td><td>' . $data['dritt'] . '</td><td><a href="' . $url_lang . $file_url . 'Import/?del=' . $year . '" class="btn btn-danger">' . vars('delete') . '</a></td></tr>';
        }
        echo '</table>';

        echo '<h2>Upload</h2>';
        echo '<p>' . vars('HR1_import') . '</p>';

        $myupload = new Form();
        $myupload->initialize($url_lang . $file_url . 'Import', 'submitted', 'post', 'multipart/form-data');
        $myupload->input('year', $year1, $repair['year'], 'col-sm-3');
        $myupload->file('za1_excel', null, $repair['za1_excel'], null, '.csv,.xlsx,.xls');
        $myupload->transact(vars('upload'), $url_lang . $file_url);

        require_once($url_ftp . 'templates/bottom.php');
    }

    /**
     * @param string $url_ftp
     * @param string $url_lang
     * @param string $file_url
     * @param string $selected_view
     * @param array<int, int> $years_selectable
     * @param int $selected_year
     * @return void
     */
    public function topOverview(string $url_ftp, string $url_lang, string $file_url, string $selected_view, array $years_selectable, int $selected_year): void
    {
        require_once($url_ftp . 'templates/top.php');
        echo content(103);

        $round_select = new Form();
        $round_select->initialize($url_lang . $file_url . '?v=' . $selected_view, 'update_yearview');
        $round_select->select('year', $years_selectable, $selected_year);
        $round_select->transact(vars('view'));

        echo '<ul class="nav nav-tabs" role="tablist">';
        echo '<li class="nav-item"><a class="nav-link';
        if ($selected_view == 'overview') {
            echo ' active';
        }
        echo '" href="' . $url_lang . $file_url . '?v=overview">' . vars('overview') . '</a></li>';
        echo '<li class="nav-item"><a class="nav-link';
        if ($selected_view == 'promohabil') {
            echo ' active';
        }
        echo '" href="' . $url_lang . $file_url . '?v=promohabil">' . vars('promos') . '/' . vars('post_docs') . '</a></li>';
        echo '<li class="nav-item"><a class="nav-link';
        if ($selected_view == 'drittmittel') {
            echo ' active';
        }
        echo '" href="' . $url_lang . $file_url . '?v=drittmittel">' . vars('funds') . '</a></li>';
        echo '<li class="nav-item"><a class="nav-link';
        if ($selected_view == 'einnahmen') {
            echo ' active';
        }
        echo '" href="' . $url_lang . $file_url . '?v=einnahmen">' . vars('einnahmen') . '</a></li>';
        echo '</ul>';
    }

    /**
     * @param string $url_lang
     * @param string $file_url
     * @param array<int, array{chair: string, req: float, faid: int}> $ls
     * @param array<int, float> $promsum
     * @param float $sumtot
     * @param array<int, string> $fa
     * @param int $startyear_prom
     * @param int $selected_year
     * @param array<int, array<int, array<int, float>>> $prom
     * @return void
     */
    public function promView(string $url_lang, string $file_url, array $ls, array $promsum, float $sumtot, array $fa, int $startyear_prom, int $selected_year, array $prom): void
    {
        echo '<p></p>';
        echo '<p><a href="' . $url_lang . $file_url . 'Import-DocGS' . '" class="btn btn-primary">Import ' . vars('data') . ' (DocGS)</a></p>';

        echo '<table class="table table-bordered">';
        echo '<thead><tr><th>FA</th><th>' . vars('chair') . '</th><th>' . vars('sum') . '</th><th>%</th></tr></thead>';
        foreach ($ls as $id => $lsdata) {
            $promsum[$id] ??= 0;
            if ($sumtot != 0) {
                $thispercentage = $promsum[$id] / $sumtot * 100;
            } else {
                $thispercentage = 0;
            }
            echo '<tr><td>' . $fa[$lsdata['faid']] . '</td><td>' . $lsdata['chair'] . '</td>';
            echo '<td>' . $promsum[$id] . '</td>';
            echo '<td>' . number_format($thispercentage, 2, ',', '') . ' %</td>';
            echo '</tr>';
        }

        echo '<tr><td colspan="2"><strong>' . vars('sum_caps') . '</strong></td><td><strong>' . $sumtot . '</strong></td><td></td></tr>';
        echo '</table>';


        echo '<h3>' . vars('test_data') . ' - ' . vars('promos') . '</h3>';
        echo '<table class="table table-bordered">';
        echo '<thead><tr><th>FA</th><th>' . vars('chair') . '</th>';
        for ($y = $startyear_prom; $y < $selected_year; $y++) {
            echo '<th>' . $y . '</th>';
        }
        echo '<th>' . vars('sum') . '</th>';
        echo '</tr></thead>';

        foreach ($ls as $id => $lsdata) {
            $thissum = 0;
            echo '<tr><td>' . $fa[$lsdata['faid']] . '</td><td>' . $lsdata['chair'] . '</td>';
            for ($y = $startyear_prom; $y < $selected_year; $y++) {
                $thisval = $prom[$id][$y][1] ?? 0;
                $thissum += $thisval;
                echo '<td>' . $thisval . '</td>';
            }
            echo '<td>' . $thissum . '</td>';
            echo '</tr>';
        }
        echo '</table>';

        echo '<h3>' . vars('test_data') . ' - ' . vars('post_docs') . '</h3>';
        echo '<table class="table table-bordered">';
        echo '<thead><tr><th>FA</th><th>' . vars('chair') . '</th>';
        for ($y = $startyear_prom; $y < $selected_year; $y++) {
            echo '<th>' . $y . '</th>';
        }
        echo '<th>' . vars('sum') . '</th>';
        echo '</tr></thead>';

        foreach ($ls as $id => $lsdata) {
            $thissum = 0;
            echo '<tr><td>' . $fa[$lsdata['faid']] . '</td><td>' . $lsdata['chair'] . '</td>';
            for ($y = $startyear_prom; $y < $selected_year; $y++) {
                $thisval = $prom[$id][$y][2] ?? 0;
                $thissum += $thisval;
                echo '<td>' . $thisval . '</td>';
            }
            echo '<td>' . $thissum . '</td>';
            echo '</tr>';
        }
        echo '</table>';
    }

    /**
     * @param string $url_lang
     * @param string $file_url
     * @param int $startyear_einnahmen
     * @param int $selected_year
     * @param array<int, array{
     *           name: string,
     *           faid: int,
     *           kostenstelle: int,
     *           kennzahlen: int,
     *           kennzahlen_delegate: int
     *       }> $lsall
     * @param array<int, string> $fa
     * @param array<int, array<int, float>> $sum_drittmittel
     * @param array<int, float> $total_drittmittel
     * @param float $overall_drittmittel
     * @param array<int, float> $calc_drittmittel
     * @param float $overall_calc_drittmittel
     * @param float $count_backwards_einnahmen
     * @return void
     */
    public function third_party_fund(string $url_lang, string $file_url, int $startyear_einnahmen, int $selected_year, array $lsall, array $fa, array $sum_drittmittel, array $total_drittmittel, float $overall_drittmittel, array $calc_drittmittel, float $overall_calc_drittmittel, float $count_backwards_einnahmen): void
    {
        echo '<p></p>';
        echo '<p><a href="' . $url_lang . $file_url . 'Import' . '" class="btn btn-primary">Import ' . vars('data') . ' (HR1)</a></p>';

        echo '<table class="table table-bordered">';
        echo '<thead><tr><th>FA</th><th>' . vars('kostenstelle') . '</th><th>' . vars('chair') . '</th>';
        for ($y = $startyear_einnahmen; $y < $selected_year; $y++) {
            echo '<th>' . $y . '</th>';
        }
        echo '<th>' . vars('sum_caps') . ' [all]</th><th>% [all]</th><th>' . vars('sum_caps') . ' [sel]</th><th>% [sel]</th></tr></thead>';

        foreach ($lsall as $thisid => $thisls) {
            echo '<tr><td>' . $fa[$thisls['faid']] . '</td><td>' . $thisls['kostenstelle'] . '</td><td>' . $thisls['name'] . '</td>';
            for ($y = $startyear_einnahmen; $y < $selected_year; $y++) {
                $drittmittel = $sum_drittmittel[$y][$thisid] ?? 0;
                //$einnahmen = $sum_einnahmen[$y][$id] ?? 0;
                //$mysum = $drittmittel + $einnahmen;
                echo '<td>' . number_format($drittmittel, 2, ',', '.') . ' €</td>';
            }
            echo '<td>' . number_format($total_drittmittel[$thisid], 2, ',', '.') . ' €</td>';
            $myperc = ($overall_drittmittel > 0) ? ($total_drittmittel[$thisid] / $overall_drittmittel * 100) : 0;
            echo '<td><strong>' . number_format($myperc, 2, ',', '.') . ' %</strong></td>';
            echo '<td>' . number_format($calc_drittmittel[$thisid], 2, ',', '.') . ' €</td>';
            $myperc = ($overall_calc_drittmittel > 0) ? ($calc_drittmittel[$thisid] / $overall_calc_drittmittel * 100) : 0;
            echo '<td><strong>' . number_format($myperc, 2, ',', '.') . ' %</strong></td>';
            echo '</tr>';
        }

        $colno = 3 + $count_backwards_einnahmen;
        echo '<tr><td colspan="' . $colno . '"></td>';
        echo '<td><strong>' . number_format($overall_drittmittel, 2, ',', '.') . ' €</strong></td><td></td>';
        echo '<td><strong>' . number_format($overall_calc_drittmittel, 2, ',', '.') . ' €</strong></td><td></td>';
        echo '</tr>';
        echo '</table>';

    }

    /**
     * @param string $url_lang
     * @param string $file_url
     * @param int $startyear_einnahmen
     * @param int $selected_year
     * @param array<int, array{
     *           name: string,
     *           faid: int,
     *           kostenstelle: int,
     *           kennzahlen: int,
     *           kennzahlen_delegate: int
     *       }> $lsall
     * @param array<int, string> $fa
     * @param array<int, array<int, float>> $sum_einnahmen
     * @param array<int, float> $total_einnahmen
     * @param float $overall_einnahmen
     * @param float $count_backwards_einnahmen
     * @return void
     */
    public function einnahmenView(string $url_lang, string $file_url, int $startyear_einnahmen, int $selected_year, array $lsall, array $fa, array $sum_einnahmen, array $total_einnahmen, float $overall_einnahmen, float $count_backwards_einnahmen): void
    {
        echo '<p></p>';
        echo '<p><a href="' . $url_lang . $file_url . 'Import' . '" class="btn btn-primary">Import ' . vars('data') . ' (HR1)</a></p>';

        echo '<table class="table table-bordered">';
        echo '<thead><tr><th>FA</th><th>' . vars('kostenstelle') . '</th><th>' . vars('chair') . '</th>';
        for ($y = $startyear_einnahmen; $y < $selected_year; $y++) {
            echo '<th>' . $y . '</th>';
        }
        echo '<th>' . vars('sum_caps') . '</th><th>%</th></tr></thead>';

        foreach ($lsall as $thisid => $thisls) {
            echo '<tr><td>' . $fa[$thisls['faid']] . '</td><td>' . $thisls['kostenstelle'] . '</td><td>' . $thisls['name'] . '</td>';
            for ($y = $startyear_einnahmen; $y < $selected_year; $y++) {
                $einnahmen = $sum_einnahmen[$y][$thisid] ?? 0;
                //$einnahmen = $sum_einnahmen[$y][$id] ?? 0;
                //$mysum = $drittmittel + $einnahmen;
                echo '<td>' . number_format($einnahmen, 2, ',', '.') . ' €</td>';
            }
            echo '<td>' . number_format($total_einnahmen[$thisid], 2, ',', '.') . ' €</td>';
            $myperc = ($overall_einnahmen > 0) ? ($total_einnahmen[$thisid] / $overall_einnahmen * 100) : 0;
            echo '<td><strong>' . number_format($myperc, 2, ',', '.') . ' %</strong></td>';
            echo '</tr>';
        }

        $colno = 3 + $count_backwards_einnahmen;
        echo '<tr><td colspan="' . $colno . '"></td><td><strong>' . number_format($overall_einnahmen, 2, ',', '.') . ' €</strong></td><td></td></tr>';
        echo '</table>';
    }
}
