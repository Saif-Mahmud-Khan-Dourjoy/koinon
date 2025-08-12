<?php

namespace koinon\lehrdeputat\view;

use Form;
use PolyForm;

class LehrdeputatImportView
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
     * @param array<int, string> $future_rounds
     * @param int $get_round
     */
    public function renderImportPage(array $future_rounds, int $get_round): void
    {
        require_once($this->url_ftp . 'templates/top.php');
        echo content(3008);

        // Section 1 - Matching & Preprocessing
        echo vars('lehrdeputat_import_section_1');
        $this->renderMatchingSection();
        echo '<hr />';

        // Section 2 - Final Validated Import
        echo vars('lehrdeputat_import_section_2');
        $this->renderValidatedImportSection($future_rounds, $get_round);

        require_once($this->url_ftp . 'templates/bottom.php');
    }

    private function renderMatchingSection(): void
    {

        echo '<div class="card shadow-sm mb-4">';
        echo '<div class="card-body">';
        echo '<h6 class="card-title mb-3">' . vars('upload_raw_excel') . '</h6>';

        echo '<form method="post" enctype="multipart/form-data" action="' . $this->url_lang . $this->file_url . '/preprocess">';


        echo '<div class="row mb-3">';
        echo '<label for="raw_file" class="col-md-3 col-form-label text-end" style="margin-left: 1px;">' . vars('upload_excel_file') . ':</label>';
        echo '<div class="col-md-4">';
        echo '<input type="file" class="form-control form-control-sm" id="raw_file" name="raw_file" accept=".xlsx,.xls,.csv" required>';
        echo '<br>';
        echo '<button type="submit" class="btn btn-sm btn-primary">' . vars('process_file') . '</button>';

        echo '</div>';
        echo '</div>';
        echo '</form>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * @param array<int, string> $future_rounds
     * @param int $get_round
     */
    private function renderValidatedImportSection(array $future_rounds, int $get_round): void
    {
        echo '<div class="card shadow-sm mb-4">';
        echo '<div class="card-body">';
        echo '<h6 class="card-title mb-3">' . vars('upload_validated_excel') . '</h6>';


        if (count($future_rounds) !== 0) {
            $round_select = new PolyForm();
            $round_select->switch_round($future_rounds, $get_round);

            echo '<form method="post" enctype="multipart/form-data" action="' . $this->url_lang . $this->file_url . '/validated_import">';
            echo '<div class="row mb-3">';
            echo '<label for="raw_file" class="col-md-3 col-form-label text-end" style="margin-left: 1px;">' . vars('upload_excel_file') . ':</label>';
            echo '<div class="col-md-4">';
            echo '<input type="file" class="form-control form-control-sm" id="raw_file" name="raw_file" accept=".xlsx,.xls,.csv" required>';
            echo '<br>';
            echo '<button type="submit" class="btn btn-sm btn-primary">' . vars('import_data') . '</button>';
            echo '</div>';
            echo '</div>';
            echo '</form>';
        } else {
            echo vars('no_future_round');
        }

        echo '</div>';
        echo '</div>';

    }


}
