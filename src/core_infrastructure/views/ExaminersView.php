<?php

namespace koinon\core_infrastructure\views;

class ExaminersView
{
    public string $url_lang;
    public string $url_ftp;

    public function __construct()
    {
        global $url_lang, $url_ftp;
        $this->url_ftp = $url_ftp;
        $this->url_lang = $url_lang;
    }

    /**
     * @param array<array<string, string|int>> $examiners
     * @param array<int, string> $studyprogram
     * @param int $get_studyprogram
     * @return void
     */
    public function overview(array $examiners, array $studyprogram, int $get_studyprogram): void
    {

        require_once($this->url_ftp.'templates/top.php');
        echo '<h2>'.vars('prüfberechtigte').'</h2>';

        echo '<div class="row">';
        echo '<form class="form-horizontal" method="get">';
        echo '<div class="mb-3 row">';
        echo '<label for="r" class="col-md-3 col-form-label text-end" style="margin-left: 10px;">'.vars('studiengang').':</label>';
        echo '<div class="col-md-6">';
        echo '<select id="r" name="r" class="form-select" onchange="window.location.href=\'?studyprogram=\' + this.options[this.selectedIndex].value">';
        foreach ($studyprogram as $key => $rname) {
            echo '<option value="'.$key.'"';
            if ($key == $get_studyprogram) {
                echo ' selected';
            }
            echo '>'.$rname.'</option>';
        }
        echo '</select>';
        echo '</div>';
        echo '</div>';
        echo '</form>';
        echo '</div>';

        echo '<table class="table table-striped sortableTable">';
        $table_headers = ['text','text','text'];
        tableSorter($table_headers);
        echo '<thead><tr><th class="sortable">'.vars('studiengang').'</th><th class="sortable">'.vars('lastname').'</th><th class="sortable">'.vars('firstname').'</th></tr></thead><tbody>';
        if (count($examiners) > 0) {
            foreach ($examiners as $examiner) {
                echo '<tr><td>'.$examiner['studiengang'].'</td><td>'.$examiner['lastname'].'</td><td>'.$examiner['firstname'].'</td></tr>';
            }
        } else {
            echo '<tr><td colspan="3">'.vars('no_entries').'</td></tr>';
        }
        echo '</tbody></table>';

        require_once($this->url_ftp.'templates/bottom.php');
    }

}
