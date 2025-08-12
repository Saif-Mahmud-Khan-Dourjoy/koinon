<?php

namespace koinon\project_study_offer\view;

use Form;
use PolyForm;
use DateTime;
use PHPMailer\PHPMailer\Exception;
use InputValidation;
use FormField;
use TextArea;
use DateInput;
use Radio;
use Checkbox;
use CheckboxWithPreSelectedArray;

class ProjectOfferExportView
{
    public function renderExportForm($semesters, $selectedSemester): void
    {
        global $url_ftp, $url_lang;
        require_once($url_ftp . 'templates/top.php');

        echo '<h1>' . vars('project_offer_export') . '</h1>';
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


        if ($selectedSemester == max(array_keys($semesters))) {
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
        $export->transact(vars('export'), $url_lang . 'Theses/Projects');

        require_once($url_ftp . 'templates/bottom.php');
    }

}
