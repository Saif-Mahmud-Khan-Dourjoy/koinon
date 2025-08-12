<?php

namespace koinon\thesis_offer\view;

use Form;
use PolyForm;
use DateTime;
use PHPMailer\PHPMailer\Exception;
use InputValidation;
use FormField;
use TextArea;
use DateInput;
use Radio;
use mysqli_result;
use Checkbox;
use CheckboxWithPreSelectedArray;

class ThesisOfferExportView
{
    /**
     * @param array<string, string> $semesters
     * @param string $selectedSemester
     *
     * */

    public function renderExportForm(array $semesters, string $selectedSemester): void
    {

        global $url_ftp, $url_lang;
        require_once($url_ftp . 'templates/top.php');

        echo '<h1>' . vars('offer_export') . '</h1>';
        $export = new Form();
        $export->initialize('', 'export');

        // Semester selection dropdown
        $export->select(
            'semester',
            $semesters,
            $selectedSemester,
            null,
            null,
            null,
            vars('select_sem'),
            'onchange="window.location.href=\'?s=\' + this.options[this.selectedIndex].value"'
        );


        $keys = array_keys($semesters);

        if (!empty($keys) && $selectedSemester == max($keys)) {
            echo '<div class="form-group">
                <label for="report_type" class="col-sm-3 control-label">' . vars('report_type') . '</label>
                <div class="col-sm-6">
                    <div class="radio">
                        <label><input name="report_type" type="radio" value="0" checked>' . vars('current_status_offer') . '</label>
                    </div>
                    <div class="radio">
                        <label><input name="report_type" type="radio" value="1">' . vars('closed_offers') . '</label>
                    </div>
                </div>
            </div>';
        }

        // Submit button
        $export->transact(vars('Export'), $url_lang . 'Theses/Offer');

        require_once($url_ftp . 'templates/bottom.php');
    }
}
