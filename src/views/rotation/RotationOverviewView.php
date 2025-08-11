<?php

class RotationOverviewView
{
    public function render(array $data, $url_ftp): void
    {
        require_once($url_ftp . 'templates/top.php');

        echo '<h1>' . vars('rotation_list') . '</h1>';
        echo '<p>' . vars('your_org') . ': <strong>' . htmlspecialchars_decode((string) $data['org_name']) . '</strong></p>';

        echo '<h2>' . vars('your_assignments') . '</h2>';
        echo '<p>' . vars('rl_updated') . ' <strong>' . $data['zut_max'] . '</strong> ' . vars('set') . '.</p>';

        echo '<table class="table table-bordered table-striped">';
        echo '<tr><th>' . vars('task') . '</th><th>' . vars('basic_prob') . '</th><th>' . vars('assignments') . '</th></tr>';

        foreach ($data['lists'] as $key => $list) {
            echo '<tr>';
            echo '<td><a href="#list_' . $key . '">' . $list['text'] . '</a></td>';
            echo '<td>' . (in_array($key, $data['zut']) ? 'Ja' : 'Nein') . '</td>';
            echo '<td>';
            for ($i = 1; $i <= $list['slots']; $i++) {
                $val = $data['lsassign'][$key][$i] ?? '-';
                echo ($list['slots'] > 1 ? "$i: " : '') . $val . '<br />';
            }
            echo '</td>';
            echo '</tr>';
        }
        echo '</table>';

        echo '<h2>' . vars('gen_ov') . '</h2>';

        foreach ($data['lists'] as $key => $list) {
            echo '<a id="list_' . $key . '"></a>';
            echo '<h5 class="fw-bold">' . $list['text'] . '</h5>';
            echo '<table class="table table-bordered">';
            echo '<tr><th>' . vars('year') . '</th><th>' . vars('chair') . '</th></tr>';

            if (!empty($data['globzut'][$key])) {
                foreach ($data['globzut'][$key] as $year => $items) {
                    echo '<tr' . ($year == $data['year_now'] ? ' class="info"' : '') . '>';
                    echo '<td>' . $year . '</td><td>';
                    for ($i = 1; $i <= $list['slots']; $i++) {
                        echo ($items[$i] ?? '-') . '<br />';
                    }
                    echo '</td></tr>';
                }
            }
            echo '</table>';
        }

        require_once($url_ftp . 'templates/bottom.php');
    }
}
