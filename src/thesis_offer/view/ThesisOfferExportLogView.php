<?php

namespace koinon\thesis_offer\view;

use Form;

class ThesisOfferExportLogView
{
    /**
     * @param string[] $chairData
     */
    public function renderExportForm(array $chairData): void
    {
        global $url_ftp, $url_lang;
        require_once($url_ftp . 'templates/top.php');

        echo '<h1>' . vars('offer_export_logs') . '</h1>';
        $export = new Form();
        $export->initialize('', 'export');

        $export->checkbox('select_chair', $chairData);

        // Submit button
        $export->transact(vars('Export'), $url_lang . 'Theses/Offer');

        require_once($url_ftp . 'templates/bottom.php');
    }
}
