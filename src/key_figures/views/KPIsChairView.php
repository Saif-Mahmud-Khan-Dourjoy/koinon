<?php

namespace koinon\key_figures\views;

use PolyForm;
use Select;

class KPIsChairView
{
    public function __construct()
    {
    }

    /**
     * @param string $view
     * @param array{
     *     ls_admin: bool,
     *     url_lang: string,
     *     file_url: string,
     *     userdata: array<string|int, string|null|int>,
     *     ls_info: array<string, scalar|null>|null,
     *     url_ftp: string,
     *     get_round: int,
     *     round: array<string|int, scalar|null>,
     *     pruef_req: list<array<string, scalar|null>>,
     *     years_start: int,
     *     current_year: int,
     *     dm_array: array<int, string>,
     *     dm: array<int|float, array<string, scalar>>,
     *     en_array: array<int, string>,
     *     en: array<int|float, array<string, scalar>>,
     *     calc: array<string, scalar|null>|null
     * } $args
     * @return void
     */
    public function render(string $view, array $args): void
    {
        require_once($args['url_ftp'].'templates/top.php');

        //manually de/activation for anybody except admins
        if (!module_active('kennzahlen') && $args['userdata']['user_type'] < 5) {
            echo vars('module_inactive_kpis_chair');
            require_once($args['url_ftp'].'templates/bottom.php');
            exit();
        }
        echo content(131);
        echo '<h3>'.htmlspecialchars_decode((isset($args['ls_info']['name'])) ? (string) $args['ls_info']['name'] : '').'</h3><br>';
        echo '<ul class="nav nav-tabs" role="tablist">';
        echo '<li class="nav-item"><a class="nav-link'.(($view == 'overview') ? ' active' : '');
        echo '" href="'.$args['url_lang'].$args['file_url'].'?v=overview&r='.$args['get_round'].'">'.vars('resources_kpis_chair').'</a></li>';
        echo '<li class="nav-item"><a class="nav-link'.(($view == 'teaching') ? ' active' : '');
        echo '" href="'.$args['url_lang'].$args['file_url'].'?v=teaching&r='.$args['get_round'].'">'.vars('teaching_kpis_chair').'</a></li>';
        echo '<li class="nav-item"><a class="nav-link'.(($view == 'finance') ? ' active' : '');
        echo '" href="'.$args['url_lang'].$args['file_url'].'?v=finance&r='.$args['get_round'].'">'.vars('finances_kpis_chair').'</a></li>';
        echo '</ul>';
        echo '<p></p>';

        $this->$view($args);

        require_once($args['url_ftp'].'templates/bottom.php');
    }

    /**
     * @param array{
     *     ls_admin: bool,
     *     url_lang: string,
     *     file_url: string,
     *     userdata: array<string|int, string|null|int>,
     *     ls_info: array<string, scalar|null>|null,
     *     url_ftp: string,
     *     get_round: int,
     *     round: array<string|int, scalar|null>,
     *     pruef_req: list<array<string, scalar|null>>,
     *     years_start: int,
     *     current_year: int,
     *     dm_array: array<int, string>,
     *     dm: array<int|float, array<string, scalar>>,
     *     en_array: array<int, string>,
     *     en: array<int|float, array<string, scalar>>,
     *     calc: array<string, scalar|null>|null
     * } $args
     * @return void
     */
    public function teaching(array $args): void
    {
        echo '<h2>'.vars('teaching_kpis_chair').'</h2>';
        if ($args['ls_admin'] or $args['userdata']['user_type'] == 6) {
            echo '<br>';

            $round_select = new PolyForm();
            $round_select->initialize($args['url_lang'].$args['file_url'].'?v=teaching&r='.($args['get_round']));

            $round_select->add(
                (new Select(
                    'r',
                    $args['round'],
                    false,
                    false,
                    // JS to redirect on change
                    "window.location.href='?view=teaching&r=' + this.options[this.selectedIndex].value"
                ))
                    ->setDefaultValue($args['get_round'])
                    ->setTitle(vars('preselect_option'))
            );

            echo '<br>';

            if (!empty($args['pruef_req'])) {
                echo '<table class="table table-bordered">';
                echo '<thead><tr><th>'.vars('title').'</th><th>ECTS</th><th>'.vars('students').'</th></tr></thead>';
                foreach ($args['pruef_req'] as $pruef_data) {
                    echo '<tr>';
                    echo '<td>'.$pruef_data['prueftitel'].'</td>';
                    echo '<td>'.$pruef_data['pruefcredits'].'</td>';
                    echo '<td>'.$pruef_data['anzteilnehmerbewertet'].'</td>';
                    echo '</tr>';
                }
                echo '</table>';
            } else {
                echo vars('no_data_for_semester_kpis_chair');
            }
        } else {
            echo vars('restricted_data_kpis_chair');
        }
    }
    /**
     * @param array{
     *     ls_admin: bool,
     *     url_lang: string,
     *     file_url: string,
     *     userdata: array<string|int, string|null|int>,
     *     ls_info: array<string, scalar|null>|null,
     *     url_ftp: string,
     *     get_round: int,
     *     round: array<string|int, scalar|null>,
     *     pruef_req: list<array<string, scalar|null>>,
     *     years_start: int,
     *     current_year: int,
     *     dm_array: array<int, string>,
     *     dm: array<int|float, array<string, scalar>>,
     *     en_array: array<int, string>,
     *     en: array<int|float, array<string, scalar>>,
     *     calc: array<string, scalar|null>|null
     * } $args
     * @return void
     */
    public function finance(array $args): void
    {
        echo '<h2>'.vars('finances_kpis_chair').'</h2>';
        if ($args['ls_admin'] or $args['userdata']['user_type'] == 6) {
            echo vars('finances_description_kpis_chair');
            echo '<h3>'.vars('drittmittel').'</h3>';
            $this->table($args['years_start'], $args['current_year'], $args['dm_array'], $args['dm']);

            echo '<h3>'.vars('einnahmen').'</h3>';
            $this->table($args['years_start'], $args['current_year'], $args['en_array'], $args['en']);
        } else {
            echo vars('restricted_data_kpis_chair');
        }
    }

    /**
     * @param array{
     *     ls_admin: bool,
     *     url_lang: string,
     *     file_url: string,
     *     userdata: array<string|int, string|null|int>,
     *     ls_info: array<string, scalar|null>|null,
     *     url_ftp: string,
     *     get_round: int,
     *     round: array<string|int, scalar|null>,
     *     pruef_req: list<array<string, scalar|null>>,
     *     years_start: int,
     *     current_year: int,
     *     dm_array: array<int, string>,
     *     dm: array<int|float, array<string, scalar>>,
     *     en_array: array<int, string>,
     *     en: array<int|float, array<string, scalar>>,
     *     calc: array<string, scalar|null>|null
     * } $args
     * @return void
     */
    public function overview(array $args): void
    {
        if (!is_null($args['calc']) && ($args['ls_admin'] or $args['userdata']['user_type'] == 6)) {
            echo '<h2>'.vars('resources_kpis_chair').'</h2>';
            echo vars('overview_kostenstelle_kpis_chair').($args['ls_info']['kostenstelle'] ?? 'n/a');
            echo '<br>';
            echo '<br>';
            echo '<style>';
            echo '.tg  {border-collapse:collapse;border-spacing:0;}';
            echo '.tg td{border-color:black;border-style:solid;border-width:1px;font-family:Arial, sans-serif;font-size:14px;';
            echo '  overflow:hidden;padding:10px 5px;word-break:normal;}';
            echo '.tg th{border-color:black;border-style:solid;border-width:1px;font-family:Arial, sans-serif;font-size:14px;';
            echo '  font-weight:normal;overflow:hidden;padding:10px 5px;word-break:normal;}';
            echo '.tg .tg-wu5t{background-color:#F2F2F2;font-weight:bold;text-align:center;vertical-align:middle}';
            echo '.tg .tg-7zrl{text-align:left;vertical-align:bottom}';
            echo '</style>';

            echo '<table class="tg" style="width:90%">';
            echo '<thead>';
            echo '  <tr>';
            echo '    <th class="tg-wu5t" style="width:40%" colspan="3">'.vars('overview_ha/ab-stellen_kpis_chair').'<br>('.vars('as_of_kpis_chair').' Oktober 2023)</th>';
            echo '    <td class="tg-nrix" style="width:50%" rowspan="3">
                    '.vars('overview_ha/ab-stellen_description_kpis_chair').'
                   </td>';
            echo '  </tr>';
            echo '  <tr>';
            echo '    <td class="tg-7zrl">'.vars('overview_dauerhaft_kpis_chair').'</td>';
            echo '    <td class="tg-7zrl">'.vars('overview_befristet_kpis_chair').'</td>';
            echo '    <td class="tg-7zrl">'.vars('overview_sonstiges_kpis_chair').'</td>';
            echo '  </tr>';
            echo '  <tr>';
            echo '    <td class="tg-7zrl">'.$args['calc']['WM_dauerhaft'].'</td>';
            echo '    <td class="tg-7zrl">'.$args['calc']['WM_befristet'].'</td>';
            echo '    <td class="tg-7zrl">'.$args['calc']['WM_sonstige'].'</td>';
            echo '  </tr>';
            echo '</thead>';
            echo '</table>';
            echo '<br>';

            echo '<table class="tg" style="width:90%">';
            echo '  <tr>';
            echo '    <td class="tg-wu5t" style="width:40%" colspan="3">'.vars('overview_pruefungsfaelle_kpis_chair').'</td>';
            echo '    <td class="tg-nrix" style="width:50%" rowspan="3">
                      '.sprintf(vars('overview_pruefungsfaelle_description_kpis_chair'), $args['url_lang'].$args['file_url'].'?v=teaching').'
                </tr>';
            echo '  </tr>';
            echo '  <tr>';
            echo '    <td class="tg-7zrl">WS20 SS21</td>';
            echo '    <td class="tg-7zrl">WS21 SS22</td>';
            echo '    <td class="tg-7zrl">WS22 SS23</td>';
            echo '  </tr>';
            echo '  <tr>';
            echo '    <td class="tg-7zrl">'.$args['calc']['PF_WS19SS20'].'</td>';
            echo '    <td class="tg-7zrl">'.$args['calc']['PF_WS20SS21'].'</td>';
            echo '    <td class="tg-7zrl">'.$args['calc']['PF_WS21SS22'].'</td>';
            echo '  </tr>';
            echo '</table>';
            echo '<br>';

            echo '<table class="tg" style="width:90%">';
            echo '  <tr>';
            echo '    <td class="tg-wu5t" style="width:40%" colspan="3">'.vars('overview_lufv_kpis_chair').'</td>';
            echo '    <td class="tg-nrix" style="width:50%" rowspan="3">
                    '.sprintf(vars('overview_lufv_description_kpis_chair'), $args['url_lang'].'Lehrdeputate/').'
                </tr>';
            echo '  </tr>';
            echo '  <tr>';
            echo '    <td class="tg-7zrl">WS20 SS21</td>';
            echo '    <td class="tg-7zrl">WS21 SS22</td>';
            echo '    <td class="tg-7zrl">WS12 SS23</td>';
            echo '  </tr>';
            echo '  <tr>';
            echo '    <td class="tg-7zrl">'.$args['calc']['LUFV_WS19SS20'].'</td>';
            echo '    <td class="tg-7zrl">'.$args['calc']['LUFV_WS20SS21'].'</td>';
            echo '    <td class="tg-7zrl">'.$args['calc']['LUFV_WS21SS22'].'</td>';
            echo '  </tr>';
            echo '</table>';
            echo '<br>';

            echo '<table class="tg" style="width:90%">';
            echo '  <tr>';
            echo '    <td class="tg-wu5t" style="width:40%" colspan="3">'.vars('overview_drittmittel_kpis_chair').'</td>';
            echo '    <td class="tg-nrix" style="width:50%" rowspan="3">
                    '.sprintf(vars('overview_drittmittel_description_kpis_chair'), $args['url_lang'].$args['file_url'].'?v=finance').'   
                </tr>';
            echo '  </tr>';
            echo '  <tr>';
            echo '    <td class="tg-7zrl">2021</td>';
            echo '    <td class="tg-7zrl">2022</td>';
            echo '    <td class="tg-7zrl">2023</td>';
            echo '  </tr>';
            echo '  <tr>';
            echo '    <td class="tg-7zrl">'.$args['calc']['DM_2019'].'</td>';
            echo '    <td class="tg-7zrl">'.$args['calc']['DM_2020'].'</td>';
            echo '    <td class="tg-7zrl">'.$args['calc']['DM_2021'].'</td>';
            echo '  </tr>';
            echo '</table>';
            echo '<br>';

            echo '<table class="tg" style="width:90%">';
            echo '  <tr>';
            echo '    <td class="tg-wu5t" style="width:40%" colspan="3">'.vars('overview_erwirtschaftete_einnahmen_kpis_chair').'</td>';
            echo '    <td class="tg-nrix" style="width:50%" rowspan="3">
                        '.sprintf(vars('overview_erwirtschaftete_einnahmen_description_kpis_chair'), $args['url_lang'].$args['file_url'].'?v=finance').'
                </tr>';
            echo '  </tr>';
            echo '  <tr>';
            echo '    <td class="tg-7zrl">2021</td>';
            echo '    <td class="tg-7zrl">2022</td>';
            echo '    <td class="tg-7zrl">2023</td>';
            echo '  </tr>';
            echo '  <tr>';
            echo '    <td class="tg-7zrl">'.$args['calc']['EE_2019'].'</td>';
            echo '    <td class="tg-7zrl">'.$args['calc']['EE_2020'].'</td>';
            echo '    <td class="tg-7zrl">'.$args['calc']['EE_2021'].'</td>';
            echo '  </tr>';
            echo '</table>';
            echo '<br>';

            echo '<table class="tg" style="width:90%">';
            echo '  <tr>';
            echo '    <td class="tg-wu5t" style="width:40%" colspan="3">'.vars('overview_ergebnis_kpis_chair').'</td>';
            echo '    <td class="tg-nrix" style="width:50%" rowspan="3">
                    '.vars('overview_ergebnis_description_kpis_chair').'  
                </tr>';
            echo '  </tr>';
            echo '  <tr>';
            echo '    <td class="tg-7zrl">'.vars('overview_rechnerischer_anspruch_kpis_chair').'</td>';
            echo '    <td class="tg-7zrl">'.vars('overview_delta_description_kpis_chair').'</td>';
            echo '  </tr>';
            echo '  <tr>';
            echo '    <td class="tg-7zrl">'.$args['calc']['Stellen'].'</td>';
            echo '    <td class="tg-7zrl">'.$args['calc']['Vergl_IST'].'</td>';
            echo '  </tr>';
            echo '</tbody>';
            echo '</table>';
            echo '<br>';
        } elseif (is_null($args['calc'])) {
            echo vars('overview_no_data_kpis_chair');
        } else {
            echo vars('restricted_data_kpis_chair');
        }
    }

    /**
     * @param int $years_start
     * @param int $current_year
     * @param array<int|float, array<string, scalar>> $en
     * @param array<int, string> $en_array
     * @return void
     */
    public function table(int $years_start, int $current_year, array $en_array, array $en): void
    {
        echo '<table class="table table-bordered">';
        echo '<thead><tr><th>/</th>';
        for ($y = $years_start; $y < $current_year; $y++) {
            echo '<th>' . $y . '</th>';
        }
        echo '</tr></thead>';
        foreach ($en_array as $entype) {
            echo '<tr>';
            echo '<td>' . vars($entype) . '</td>';
            for ($y = $years_start; $y < $current_year; $y++) {
                echo '<td>' . number_format((float)$en[$y][$entype], 2, ',', '.') . ' €</td>';
            }
            echo '</tr>';
        }
        echo '</table>';
    }
}
