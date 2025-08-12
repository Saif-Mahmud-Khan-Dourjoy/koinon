<?php

class RotationAssignView
{
    public function renderCreateForm($request, $newyear, $notzugeteilt_penalty, $assignment_bonus, $limit_notinrow, $url_lang, $file_url): void
    {
        $calculationForm = new PolyForm();
        $calculationForm->initialize($url_lang . $file_url . '?new');

        echo '<h1>' . vars('calc_alloc') . '</h1>';

        $calculationForm->input_fixed(vars('startyear'), $newyear);

        $calculationForm->add(
            (new FormField('endyear'))
                ->setDefaultValue($request['db']['endyear'] ?? ($newyear + 5))
                ->setRequired(true)
        );

        echo '<h3>' . vars('boundary_vals') . '</h3>';

        $calculationForm->add(
            (new FormField('max_iterationen'))
                ->setDefaultValue($request['db']['max_iterationen'] ?? $limit_notinrow)
                ->setRequired(true)
        );

        $calculationForm->add(
            (new FormField('penalty_noteingeteilt'))
                ->setDefaultValue($request['db']['penalty_noteingeteilt'] ?? $notzugeteilt_penalty)
                ->setRequired(true)
        );

        $calculationForm->add(
            (new FormField('bonus_zuweisung'))
                ->setDefaultValue($request['db']['bonus_zuweisung'] ?? $assignment_bonus)
                ->setRequired(true)
        );

        $calculationForm->transact(vars('calculate'), $url_lang . $file_url);
    }

    public function renderAssignmentResults(
        $lists,
        $newyear,
        $endyear,
        $limit_notinrow,
        $notzugeteilt_penalty,
        $assignment_bonus,
        $lst,
        $weight_rotation,
        $zutls,
        $list_assignment,
        $assigned_points,
        $selected_chair,
        $it_max,
        $url_lang,
        $file_url
    ): void {
        echo '<div class="col-md-12">';

        $rot_form = new PolyForm();
        $rot_form->initialize($url_lang . $file_url . '?new', 'store_results');

        echo '<h1>' . vars('calc_alloc') . '</h1>';
        echo '<p>' . vars('calc_years') . ' ' . $newyear . ' ' . vars('to') . ' ' . $endyear . '</p>';

        $rot_form->input_hidden('year_start', $newyear);
        $rot_form->input_hidden('endyear', $endyear);
        $rot_form->input_hidden('limit_notinrow', $limit_notinrow);
        $rot_form->input_hidden('notzugeteilt_penalty', $notzugeteilt_penalty);
        $rot_form->input_hidden('assignment_bonus', $assignment_bonus);

        // Panel with boundary values
        echo '<div class="panel-group" id="randwerte" role="tablist" aria-multiselectable="true">';
        echo '<div class="panel panel-default">';
        echo '<div class="panel-heading" data-toggle="collapse" data-parent="#randwerte" data-target="#randwerte_1" role="tab" id="heading_randwerte">';
        echo '<h4 class="panel-title">'.vars('boundary_vals').'</h4>';
        echo '</div>';
        echo '<div id="randwerte_1" class="panel-collapse collapse" role="tabpanel" aria-labelledby="heading_randwerte">';
        echo '<div class="panel-body">';
        echo '<table class="table table-bordered">';
        echo '<tr><th>'.vars('condition').'</th><th>'.vars('val').'</th></tr>';
        echo '<tr><td>Max. '.vars('iter').'</td><td>'.$limit_notinrow.' (max: '.$it_max.')</td></tr>';
        echo '<tr><td>Penalty "'.vars('not_assigned').'"</td><td>'.$notzugeteilt_penalty.'</td></tr>';
        echo '<tr><td>Bonus "'.vars('Assignment').'"</td><td>'.$assignment_bonus.'</td></tr>';
        echo '</table>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
        echo '</div>';

        // Wrap the calculated result table in a panel-body for alignment
        echo '<h2>' . vars('calculated') . ' ' . vars('rotation_list') . '</h2>';
        echo '<div class="panel panel-default">';
        echo '<div class="panel-body">';
        echo '<table class="table table-striped table-bordered">';
        echo '<tr><th>' . vars('year') . '</th>';
        foreach ($lists as $list) {
            echo '<th>' . $list['tag'] . '</th>';
        }
        echo '</tr>';

        for ($current_year = $newyear; $current_year <= $endyear; $current_year++) {
            echo '<tr><td>' . $current_year . '</td>';
            foreach ($lists as $key => $list) {
                echo '<td>';
                for ($n = 1; $n <= $list['amount']; $n++) {
                    if ($list['amount'] > 1 && $n > 1) {
                        echo '<br />';
                    }
                    if ($list['amount'] > 1) {
                        echo $n . '. ';
                    }
                    $chairId = $list_assignment[$current_year][$key][$n];
                    echo $lst[$chairId];
                    $rot_form->input_hidden('rot_' . $current_year . '_' . $key . '_' . $n, $chairId);
                    if (isset($assigned_points[$current_year][$key][$n][$chairId])) {
                        echo ' (' . $assigned_points[$current_year][$key][$n][$chairId] . ')';
                    }
                }
                echo '</td>';
            }
            echo '</tr>';
        }
        echo '</table>';

        // Allocation per chair panel
        echo '<div class="panel-group" id="zutperchair" role="tablist" aria-multiselectable="true">';
        echo '<div class="panel panel-default">';
        echo '<div class="panel-heading" data-toggle="collapse" data-parent="#zutperchair" data-target="#zutperchair_1" role="tab" id="heading_zutperchair">';
        echo '<h4 class="panel-title">' . vars('alloc_chair') . '</h4>';
        echo '</div>';
        echo '<div id="zutperchair_1" class="panel-collapse collapse" role="tabpanel" aria-labelledby="heading_zutperchair">';
        echo '<div class="panel-body">';
        echo '<table class="table table-striped" style="text-align:center">';
        echo '<tr><th>' . vars('chair') . '</th><th>' . vars('assignment') . '(' . vars('division') . ')</th>';
        foreach ($lists as $list) {
            echo '<th>' . $list['tag'] . '</th>';
        }
        echo '</tr>';

        foreach ($zutls as $lsid => $listid) {
            echo '<tr><td style="text-align:left">' . $lst[$lsid] . ' (' . $weight_rotation[$lsid] . ')</td>';
            $selected_chair[$lsid] ??= [];
            $count_listid = is_array($listid) ? count($listid) : 0;
            $arraysum_lsid = is_array($selected_chair[$lsid]) ? array_sum($selected_chair[$lsid]) : 0;
            echo '<td>' . $count_listid . ' (' . $arraysum_lsid . ')</td>';

            foreach ($lists as $listkey => $list) {
                echo '<td';
                if (in_array($listkey, $listid)) {
                    echo ' class="success"';
                }
                $selected_chair[$lsid][$listkey] ??= 0;
                echo '>' . $selected_chair[$lsid][$listkey] . '</td>';
            }

            echo '</tr>';
        }

        echo '</table>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
        echo '</div>'; // .col-md-12
        echo '<p></p><p></p>';

        $rot_form->transact(vars('setsaverot'), $url_lang . $file_url);
    }

    public function renderViewDetails($rotation_id, $list_info, $years_result, $model, $url_lang, $file_url, $url_ftp): void
    {
        require_once($url_ftp . 'templates/top.php');
        echo '<h1>' . $list_info['text'] . '</h1>';
        echo '<table class="table table-striped">';
        echo '<tr><th>' . vars('year') . '</th><th>' . vars('assigned') . '</th></tr>';

        while ($years = $years_result->fetch_assoc()) {
            echo '<tr><td>' . $years['year'] . '</td><td>';
            $zut_db = $model->getZuteilungForYear($rotation_id, $years['year']);
            while ($zut = $zut_db->fetch_assoc()) {
                if ($list_info['amount'] > 1) {
                    echo $zut['slot'] . ': ';
                }
                echo $zut['shortname'] . '<br />';
            }
            echo '</td></tr>';
        }

        echo '</table>';
        echo '<p><a href="' . $url_lang . $file_url . '" class="btn btn-primary">' . vars('back') . '</a></p>';
        require_once($url_ftp . 'templates/bottom.php');
    }

    public function renderListOverview($lists, $model, $url_lang, $file_url, $url_ftp): void
    {
        require_once($url_ftp . 'templates/top.php');

        echo '<h1>' . vars('alloc') . '</h1>';
        echo '<p><a href="' . $url_lang . $file_url . '?new" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('calc_alloc') . '</a></p>';
        echo '<table class="table table-striped">';
        echo '<tr><th>' . vars('task') . '</th><th>' . vars('assigned') . '</th></tr>';

        foreach ($lists as $key => $list) {
            $zut_qry = $model->getRangeForRotation($key);
            echo '<tr>';
            echo '<td><a href="' . $url_lang . $file_url . '?view=' . $key . '">' . $list['text'] . '</a></td>';
            echo '<td>';
            if ($zut_qry->num_rows === 1) {
                $range = $zut_qry->fetch_assoc();
                echo $range['minyear'] . ' - ' . $range['maxyear'];
            }
            echo '</td></tr>';
        }

        echo '</table>';
        require_once($url_ftp . 'templates/bottom.php');
    }

    public function renderError(string $message): void
    {
        echo '<div class="alert alert-danger">' . htmlspecialchars($message) . '</div>';
    }
}
