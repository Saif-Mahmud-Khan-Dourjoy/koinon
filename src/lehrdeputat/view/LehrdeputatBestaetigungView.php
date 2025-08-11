<?php

namespace koinon\lehrdeputat\view;

use mysqli_result;
use PolyForm;

class LehrdeputatBestaetigungView
{
    public string $url_lang;
    public string $url_ftp;
    public string $file_url;

    public function __construct()
    {
        global $url_lang, $url_ftp, $file_url;
        $this->url_lang = $url_lang;
        $this->url_ftp = $url_ftp;
        $this->file_url = $file_url;
    }


    /**
     * Renders the tabs and round switcher UI.
     *
     * @param int $get_round Round ID or identifier
     * @param array<int, string> $round Round metadata/config
     *
     */
    public function renderTabsWithRoundSelector(int $get_round, array $round): void
    {
        require_once $this->url_ftp . 'templates/top.php';

        echo (string) content(71);
        echo '<br>';

        echo '<ul class="nav nav-tabs" role="tablist">';
        echo '<li class="nav-item"><a class="nav-link amenu" href="' . $this->url_lang . 'Lehrdeputate/Freigabe/Uebermittlung/?r=' . $get_round . '">' . vars('uebermittlung') . '</a></li>';
        echo '<li class="nav-item"><a class="nav-link active amenu" href="' . $this->url_lang . $this->file_url . '">' . vars('bestaetigung') . '</a></li>';
        echo '<li class="nav-item"><a class="nav-link amenu" href="' . $this->url_lang . 'Lehrdeputate/Freigabe/Export">' . vars('export') . '</a></li>';
        echo '</ul>';

        echo '<p></p>';

        $round_select = new PolyForm();
        $round_select->switch_round($round, $get_round);

        echo '<p></p>';
    }

    /**
     * Renders a danger alert for untransmitted deputations.
     */
    public function renderDangerAlert(): void
    {
        echo '<div class="alert alert-danger" role="alert">' . vars('deputationsNotYetTransmitted') . '</div>';
    }

    /**
     * Renders a danger alert indicating that no TL was recorded this semester.
     */
    public function renderNoTLRecordedAlert(): void
    {
        echo '<div class="alert alert-danger" role="alert">' . vars('noTLRecordedThisSem') . '</div>';
    }

    /**
     * Renders an alert or message based on the user's approval status.
     *
     * @param int $usrApproved
     */
    public function renderApprovalNotice(int $usrApproved): void
    {
        if ($usrApproved === 0) {
            echo '<div class="alert alert-warning" role="alert">';
            echo '<h4 class="alert-heading">' . vars('warning') . '</h4>';
            echo '<p>' . vars('checkConfirmEntries') . '</p>';
            echo '</div>';
            echo '<form method="post"><input type="hidden" name="submitted" value="true" />';
        } else {
            echo '<p>' . vars('dataReported') . '</p>';
        }
    }

    /**
     * Renders the transmission TL section with user and config data.
     *
     * @param array<string, mixed> $usr User data array with keys:
     *
     */
    public function renderTransmissionTL(array $usr): void
    {
        global $config;
        echo '<h2>' . vars('transmissionTL') . '</h2>';
        echo '<hr />';
        echo '<table class="table"><tr><td style="width: 350px;">'
            . vars('toThe') . '<br />'
            . vars('deanOf') . ' ' . $config['school_name'] . '<br />'
            . vars('tum') . '</td>';

        echo '<td><strong>' . $usr['firstname'] . ' ' . $usr['lastname'] . '</strong><br />';
        echo htmlspecialchars_decode((string)$usr['lehrstuhl']) . '<br />';
        echo $usr['bezeichnung'] . '<br />'
            . vars('lehrverpflichtung') . ': ' . $usr['lehrverpflichtung'] . ' SWS</td></tr></table>';

        echo '<h3>' . vars('veranstaltungen') . '</h3>';

        echo '<table class="table table-bordered">';
        echo '<thead><tr><th>1. ' . vars('veranstaltung') . '<br />2. ' . vars('art') . ' d. ' . vars('veranstaltung') . '<br />3. ' . vars('interdiszipliaer') . '<br />4. nach StPl vorg. Veranstaltung</th>';
        echo '<th>SWS</th><th>Block</th><th>' . vars('lehrende') . '</th><th>' . vars('teilnehmer') . '</th><th>' . vars('faktor') . '</th><th>LUVF</th></tr></thead>';
        echo '<tbody>';
    }

    /**
     * Renders one table row for a deputat_va entry.
     *
     * @param array<string, mixed> $deputat_va Deputat data with keys:
     * @param iterable<array<string, mixed>> $lv_depusr Iterable of user arrays with keys:
     * @param array<int, array{art: string, faktor: float}> $lv_category Teaching categories
     * @param array<int, string> $yesno Yes/No labels
     */
    public function renderDeputatVaRow(
        array $deputat_va,
        iterable $lv_depusr,
        array $lv_category,
        array $yesno
    ): float {
        echo '<tr>';
        echo '<td><strong>' . $deputat_va['title'] . '</strong><br />'
            . $lv_category[$deputat_va['type']]['art'] . '<br />'
            . $yesno[$deputat_va['interdisciplinary']] . '<br />'
            . $yesno[$deputat_va['sto_vorgesehen']] . '</td>';

        echo '<td style="text-align: center;">' . $deputat_va['sws'] . '</td>';
        echo '<td style="text-align: center;">' . $yesno[$deputat_va['block']] . '</td>';

        echo '<td style="text-align: center;">';
        foreach ($lv_depusr as $depusr) {
            $perc = (float) $depusr['percentage'] * 100;
            echo $depusr['firstname'] . ' ' . $depusr['lastname'] . ' (' . $perc . '%)<br />';
        }
        echo '</td>';

        echo '<td style="text-align: center;">' . $deputat_va['teilnehmer'] . '</td>';
        echo '<td style="text-align: center;">' . $lv_category[$deputat_va['type']]['faktor'] . '</td>';

        $calc_sws = $lv_category[$deputat_va['type']]['faktor'] * $deputat_va['percentage'] * $deputat_va['sws'];
        echo '<td style="text-align: center;">' . round($calc_sws, 2) . '</td>';

        echo '</tr>';

        return $calc_sws;

    }


    /**
     * Render the Abschlussarbeiten section with summary and form.
     *
     * @param array<mixed> $usr User data array with keys 'user_id', 'approved', 'submit_comment', 'timestamp', 'lehrverpflichtung'
     * @param mysqli_result|bool $req_ab MySQLi result object for Abschlussarbeiten data
     * @param float $sum_lv Sum of Lehrveranstaltungen (teaching hours)
     * @param float $calc_ab_anrechenbar Calculated sum of Abschlussarbeiten factors
     * @param array<int, array{art: string, faktor: float}> $ab_cat Thesis categories
     */
    public function renderAbschlussarbeitenSection(array $usr, mysqli_result|bool $req_ab, float $sum_lv, float $calc_ab_anrechenbar, array $ab_cat): void
    {
        echo '<tr style="font-weight: bold;"><td colspan="6">' . vars('summe') . '</td><td style="text-align: center;">' . number_format($sum_lv, 2) . '</td></tr>';
        echo '</tbody></table>';

        echo '<h3>' . vars('Abschlussarbeiten') . '</h3>';

        echo '<table class="table table-bordered"><thead><tr><th>Student</th><th>' . vars('art') . '</th><th>SWS</th></tr></thead>';
        echo '<tbody>';
        $sum_ab = 0;
        if ($req_ab instanceof mysqli_result) {
            while ($deputat_ab = $req_ab->fetch_assoc()) {
                echo '<tr>';
                echo '<td>' . $deputat_ab['firstname'] . ' ' . $deputat_ab['lastname'] . ' (' . $deputat_ab['matrikel'] . ')</td>';
                echo '<td>' . $ab_cat[$deputat_ab['sa_category']]['art'] . '</td>';
                echo '<td style="text-align: center;">' . $ab_cat[$deputat_ab['sa_category']]['faktor'] . '</td>';
                echo '</tr>';

                $sum_ab = $sum_ab + $ab_cat[$deputat_ab['sa_category']]['faktor'];
            }

        }
        echo '<tr style="font-weight: bold;"><td colspan="2">' . vars('summe') . '</td><td style="text-align: center;">' . number_format($calc_ab_anrechenbar, 2) . '</td></tr>';
        echo '</tbody></table>';


        $total = $calc_ab_anrechenbar + $sum_lv;
        $diff = $total - $usr['lehrverpflichtung'];
        $diff = round($diff, 2);
        echo '<div class="panel panel-default"><div class="panel-body bg-info">SOLL: ' . $usr['lehrverpflichtung'] . ' | IST: ' . number_format($total, 2) . ' | DIFFERENZ: ' . number_format($diff, 2) . '</div></div>';
        echo '<div class="page-break"></div>';

        echo '<div class="form-group"><label for="submit_comment_' . $usr['user_id'] . '" class="col-sm-4 control-label">' . vars('deviationJustification') . '</label>';
        echo '<div class="col-sm-8">';
        if ($usr['approved'] == 0) {
            echo '<textarea name="submit_comment_' . $usr['user_id'] . '" id="submit_comment_' . $usr['user_id'] . '" class="form-control" rows="3">' . $usr['submit_comment'] . '</textarea>';
        } else {
            echo '<p>' . nl2br((string)$usr['submit_comment']) . '</p>';
        }
        echo '</div>';
        echo '</div>';
        echo '<div class="d-print-none"></div>';

        echo '<p style="height: 20px;"></p>';
        if ($usr['approved'] == 0) {
            echo '
        <style>
            .flicker-checkbox {
                transform: scale(1.3);
                accent-color: #000;
                border: 1px solid #000;
                vertical-align: top;
                margin-top: 4px;
            }
            .flicker-checkbox:not(:checked) {
                animation: flicker-border 1s infinite alternate;
            }
            @keyframes flicker-border {
                0% {
                    box-shadow: 0 0 0 #000;
                    border-color: #000;
                }
                50% {
                    box-shadow: 0 0 8px rgba(55,161,52,0.53);
                    border-color: rgba(52,133,31,0.78);
                }
                100% {
                    box-shadow: 0 0 0 #000;
                    border-color: #000;
                }
            }
            .checkbox-label-wrap {
                display: flex;
                align-items: flex-start;
                gap: 10px;
                margin-bottom: 10px;
            }
            .checkbox-label-wrap label {
                margin: 0;
            }
        </style>

        <div class="checkbox-label-wrap">
            <input type="checkbox" class="form-check-input flicker-checkbox" name="agb" value="accept" id="agb" />
            <label for="agb">' . vars('teachingLoadAgreement') . '</label>
        </div>
        <p><input type="submit" class="btn btn-success" role="button" value="' . vars('confirmTeachingLoad') . '"></p>
        </form>';
        } else {
            echo '<p>' . vars('recordCreated') . ' ' . date('d.m.Y', $usr['timestamp']) . ' ' . vars('confirmed') . '.</p>';
        }
    }

    /**
     * Render the back button and include the bottom template.
     *
     * @return void
     */
    public function renderBackButtonAndFooter(): void
    {
        echo '<p><a href="' . $this->url_lang . $this->file_url . '" class="btn btn-secondary">' . vars('back') . '</a>';
        require_once($this->url_ftp . 'templates/bottom.php');

    }


    /**
     * Renders the overview of Lehrdeputate for the user.
     *
     * @param int $get_round Selected round ID
     * @param array<int, string> $round Round ID to label mapping
     * @param mysqli_result $lds_req Result set of teaching load data
     * @param array<string, mixed> $userdata Authenticated user data
     * @param mysqli_result $ls_req Result set of lehrstuhl (institute) data
     */
    public function renderOverview(int $get_round, array $round, mysqli_result $lds_req, array $userdata, mysqli_result $ls_req): void
    {

        require_once($this->url_ftp . 'templates/top.php');

        echo content(71);

        echo '<br>';
        echo '<ul class="nav nav-tabs" role="tablist">';
        echo '<li class="nav-item"><a class="nav-link amenu" href="' . $this->url_lang . 'Lehrdeputate/Freigabe/Uebermittlung/?r=' . $get_round . '">' . vars('uebermittlung') . '</a></li>';
        echo '<li class="nav-item"><a class="nav-link active amenu" href="' . $this->url_lang . $this->file_url . '?r=' . $get_round . '">' . vars('bestaetigung') . '</a></li>';
        echo '<li class="nav-item"><a class="nav-link amenu" href="' . $this->url_lang . 'Lehrdeputate/Freigabe/Export">Export</a></li>';
        echo '</ul>';
        echo '<p></p>';


        echo '<h2>' . vars('personal') . ' ' . vars('deputate') . '</h2>';

        if ($lds_req->num_rows == 0) {
            echo '<div class="alert alert-danger" role="alert">' . vars('noTLRecorded') . '</div>';
        } else {
            echo '<table class="table table-bordered">';
            echo '<tr><th>' . vars('semester') . '</th><th>' . vars('commitment') . '</th><th>' . vars('provided') . '</th><th>' . vars('submitted') . '</th><th>' . vars('confirmed') . '</th><th>' . vars('action') . '</th></tr>';

            while ($lds = $lds_req->fetch_assoc()) {
                if (!isset($round[$lds['round_id']])) {
                    continue;
                }
                echo '<tr><td>' . $round[$lds['round_id']] . '<br>' . htmlspecialchars_decode((string)$lds['lehrstuhl']) . '</td>';
                echo '<td>' . $lds['lehrverpflichtung'] . ' SWS</td>';
                echo '<td>';
                if ($lds['submitted'] == 1) {
                    $mysum = (float) $lds['submit_lv'] + (float) $lds['submit_ab'];
                    echo '<span title="Lehrveranstaltungen: ' . $lds['submit_lv'] . ' SWS + ' . vars('Abschlussarbeiten') . ': ' . $lds['submit_ab'] . ' SWS">' . number_format($mysum, 2) . ' SWS</span>';
                } else {
                    echo '-';
                }
                echo '</td>';
                echo '<td style="text-align: center;">';
                if ($lds['submitted'] == 1) {
                    echo '<span class="glyphicon glyphicon-ok text-success" aria-hidden="true"></span>';
                } else {
                    echo '<span class="glyphicon glyphicon-remove text-danger" aria-hidden="true"></span>';
                }
                echo '</td>';
                echo '<td style="text-align: center;">';
                if ($lds['approved'] == 1) {
                    echo '<span class="glyphicon glyphicon-ok text-success" aria-hidden="true"></span>';
                } else {
                    echo '<span class="glyphicon glyphicon-remove text-danger" aria-hidden="true"></span>';
                }
                echo '</td>';
                echo '<td>';
                if ($lds['submitted'] == 1) {
                    echo '<a href="' . $this->url_lang . $this->file_url . 'uebermitteln/' . $lds['lid'] . '/?r=' . $lds['round_id'] . '" class="btn btn-';
                    if ($lds['approved'] == 1) {
                        echo 'info';
                    } else {
                        echo 'success';
                    }
                    echo '">';
                    if ($lds['approved'] == 1) {
                        echo vars('details');
                    } else {
                        echo vars('bestaetigung');
                    }
                    echo '</a>';
                } else {
                    echo '-';
                }
                echo '</td>';
                echo '</tr>';
            }
            echo '</table>';
        }


        if ($userdata['user_type'] > 1) {
            echo '<h2>' . vars('deputationOverview') . '</h2>';

            /* SWITCH ANTRAGSRUNDE */
            $round_select = new PolyForm();
            $round_select->switch_round($round, $get_round);
            echo '<p></p>';

            if ($ls_req->num_rows == 0) {
                echo '<div class="alert alert-danger" role="alert">' . vars('noDeputiesRecorded') . '</div>';
            } else {
                echo '<table class="table table-bordered">';
                echo '<tr><th>Name</th><th>' . vars('commitment') . '</th><th>' . vars('provided') . '</th><th>' . vars('submitted') . '</th><th>' . vars('confirmed') . '</th></tr>';
                while ($ls = $ls_req->fetch_assoc()) {
                    echo '<tr><td>' . $ls['firstname'] . ' ' . $ls['lastname'] . '</td>';
                    echo '<td>' . $ls['lehrverpflichtung'] . ' SWS</td>';
                    echo '<td>';
                    if ($ls['submitted'] == 1) {
                        $mysum = (float) $ls['submit_lv'] + (float) $ls['submit_ab'];
                        echo '<span title="Lehrveranstaltungen: ' . $ls['submit_lv'] . ' SWS + ' . vars('Abschlussarbeiten') . ': ' . $ls['submit_ab'] . ' SWS">' . number_format($mysum, 2) . ' SWS</span>';
                    } else {
                        echo '-';
                    }
                    echo '</td>';
                    echo '<td style="text-align: center;">';
                    if ($ls['submitted'] == 1) {
                        echo '<span class="glyphicon glyphicon-ok text-success" aria-hidden="true"></span>';
                    } else {
                        echo '<span class="glyphicon glyphicon-remove text-danger" aria-hidden="true"></span>';
                    }
                    echo '</td>';
                    echo '<td style="text-align: center;">';
                    if ($ls['approved'] == 1) {
                        echo '<span class="glyphicon glyphicon-ok text-success" aria-hidden="true"></span>';
                    } else {
                        echo '<span class="glyphicon glyphicon-remove text-danger" aria-hidden="true"></span>';
                    }
                    echo '</td>';
                    echo '</tr>';
                }
                echo '</table>';
            }
        }

        require_once($this->url_ftp . 'templates/bottom.php');
    }
}
