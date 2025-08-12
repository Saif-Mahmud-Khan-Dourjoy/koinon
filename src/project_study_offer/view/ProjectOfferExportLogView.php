<?php

namespace koinon\project_study_offer\view;

use Form;

class ProjectOfferExportLogView
{
    public function renderExportForm(array $chairData): void
    {
        global $url_ftp, $url_lang;
        require_once($url_ftp . 'templates/top.php');

        echo '<h1>' . vars('offer_projects_export_logs') . '</h1>';
        $export = new Form();
        $export->initialize('', 'export');

        $export->checkbox('select_chair', $chairData);

        // Submit button
        $export->transact(vars('Export'), $url_lang . 'Theses/Projects/');

        require_once($url_ftp . 'templates/bottom.php');
    }
}
