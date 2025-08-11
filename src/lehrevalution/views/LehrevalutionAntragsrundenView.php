<?php

namespace koinon\lehrevalution\views;

use DateInput;
use Form;
use InputValidation;
use PolyForm;
use Select;

class LehrevalutionAntragsrundenView
{
    public string $url_lang;
    public string $url_ftp;
    public string $file_url;

    /** @var array<string, mixed> */
    public array $userdata;

    public function __construct()
    {
        global $url_lang, $file_url, $userdata, $url_ftp;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->url_ftp = $url_ftp;
        $this->userdata = $userdata;
    }

    public function deleteConfirmation(string $actionUrl): PolyForm
    {



        $form = new PolyForm();
        echo content(42);
        echo '<h2>' . vars('delete_prop_round') . '</h2>';
        echo '<br>';
        $form->initialize($actionUrl, 'deleted');
        $form->transact(vars('confirm'), $this->url_lang . $this->file_url);
        return $form;
    }

    /**
     * @param callable $text_field_validation
     * @param callable $date_validation
     * @param callable $date_end_validation
     * @param array<int, string> $select_sem
     * @param array<int, string> $yes_no
     * @return PolyForm
    */
    public function add(callable $text_field_validation, callable $date_validation, callable $date_end_validation, array $select_sem, array $yes_no): PolyForm
    {
        $eva_add = new PolyForm();
        $eva_add->initialize($this->url_lang . $this->file_url . 'add', 'added');
        echo content(42);
        echo '<h2>' . vars('create_prop_round') . '</h2>';

        $eva_add->add((new InputValidation('semester'))->setValidation($text_field_validation));
        $eva_add->add((new Select('predefined_semester', $select_sem)));
        $eva_add->add((new InputValidation('sort_name'))->setValidation($text_field_validation));
        $eva_add->add((new DateInput('date_start_round'))->setValidation($date_validation)->setHelpText(vars('round_start_text')));
        $eva_add->add((new DateInput('date_end_round'))->setValidation($date_end_validation)->setHelpText(vars('frist_helptext')));
        $eva_add->add((new DateInput('eva_timeframe_start'))->setValidation($date_validation)->setHelpText(vars('beginn_helptext')));
        $eva_add->add((new DateInput('eva_timeframe_end'))->setValidation($date_validation)->setHelpText(vars('ende_helptext')));
        $eva_add->add((new Select('individual_times', $yes_no))->setSize('col-sm-3'));

        $eva_add->transact(vars('create_prop_round'), $this->url_lang . $this->file_url);
        return $eva_add;
    }


    /**
     * Generates and returns the edit form for an evaluation round.
     *
     * @param array{
     *     id: int,
     *     name: string,
     *     semesterid: int,
     *     sorted_name: string,
     *     individual_times: int
     * } $propRound The data of the evaluation round to be edited.
     * @param array<int, string> $selectSem Associative array of predefined semester options.
     * @param string $dateTfStart Start date of the evaluation timeframe (format: 'd.m.Y').
     * @param string $dateTfEnd End date of the evaluation timeframe (format: 'd.m.Y').
     * @param string $propStarting Start date of the proposal round (format: 'd.m.Y').
     * @param string $propLimit End date of the proposal round (format: 'd.m.Y').
     * @param array<int, string> $yesNo Options for individual time settings (e.g., Yes/No).
     * @param callable(string): (int|string) $getTextValidationRules Validation callable for text inputs.
     * @param callable(string): (int|string) $date_end_validation Validation callable for date_end_round input.
     * @param callable(string): (int|string) $date_validation Validation callable for other date inputs.
     *
     * @return PolyForm The configured form object for editing the round.
     */
    public function editRoundForm(
        array $propRound,
        array $selectSem,
        string $dateTfStart,
        string $dateTfEnd,
        string $propStarting,
        string $propLimit,
        array $yesNo,
        callable $getTextValidationRules,
        callable $date_end_validation,
        callable $date_validation
    ): PolyForm {
        // Initialize the form
        $evaEdit = new PolyForm();
        $evaEdit->initialize($this->url_lang . $this->file_url . 'edit/' . $propRound['id'], 'edited');

        // Add form fields
        echo content(42); // Render additional content, if applicable.
        echo '<h2>' . vars('edit_prop_round') . '</h2>';

        // Semester field
        $evaEdit->add(
            (new InputValidation('semester'))
                ->setValidation($getTextValidationRules)
                ->setDefaultValue($propRound['name'])
        );

        // Predefined semester dropdown
        $evaEdit->add(
            (new Select('predefined_semester', $selectSem))
                ->setDefaultValue($propRound['semesterid'])
        );

        // Sort name field
        $evaEdit->add(
            (new InputValidation('sort_name'))
                ->setValidation($getTextValidationRules)
                ->setDefaultValue($propRound['sorted_name'])
        );

        // Start date input
        $evaEdit->add(
            (new DateInput('date_start_round'))
                ->setValidation($date_validation)
                ->setDefaultValue($propStarting)
                ->setHelpText(vars('round_start_text'))
        );

        // End date input
        $evaEdit->add(
            (new DateInput('date_end_round'))
                ->setValidation($date_end_validation)
                ->setDefaultValue($propLimit)
                ->setHelpText(vars('frist_helptext'))
        );

        // Timeframe start date input
        $evaEdit->add(
            (new DateInput('eva_timeframe_start'))
                ->setValidation($date_validation)
                ->setDefaultValue($dateTfStart)
                ->setHelpText(vars('beginn_helptext'))
        );

        // Timeframe end date input
        $evaEdit->add(
            (new DateInput('eva_timeframe_end'))
                ->setValidation($date_validation)
                ->setDefaultValue($dateTfEnd)
                ->setHelpText(vars('ende_helptext'))
        );

        // Individual times dropdown
        $evaEdit->add(
            (new Select('individual_times', $yesNo))
                ->setDefaultValue($propRound['individual_times'])
                ->setSize('col-sm-3')
        );

        // Add submission button
        $evaEdit->transact(vars('edit_prop_round'), $this->url_lang . $this->file_url);

        // Render the form
        return $evaEdit;
    }

    public function overviewTop(): void
    {
        echo content(42);
        echo '<p><a href="' . $this->url_lang . $this->file_url . 'add" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('create_prop_round') . '</a></p>';
        echo '<h3>' . vars('prop_round') . '</h3>';
        echo '<table class="table table-striped">';
        echo '<thead>';
        echo '<tr>';
        echo '<th>' . vars('semester') . '</th>';
        echo '<th>' . vars('date_start_round') . '</th>';
        echo '<th>' . vars('prop_limit') . '</th>';
        echo '<th>' . vars('total_amount') . '</th>';
        echo '<th>' . vars('edit') . '</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';

    }

    /**
     * Renders a table row for a single evaluation round.
     *
     * @param array{
     *     name: string|null,
     *     timestarting: int|null,
     *     timelimit: int|null,
     *     id: int
     * } $prop_rounds Evaluation round data
     * @param int $count Number of associated events
     */
    public function overview(array $prop_rounds, int $count): void
    {
        echo '<tr>';
        echo '<td>' . $prop_rounds['name'] . '</td>';
        if ($prop_rounds['timestarting'] != '') {
            echo '<td>' . date("d.m.Y", $prop_rounds['timestarting']) . '</td>';
        } else {
            echo '<td>' . '-' . '</td>';
        }
        echo '<td>' . date("d.m.Y", $prop_rounds['timelimit']) . '</td>';
        echo '<td>' . $count . '</td>';
        echo '<td><a href="' . $this->url_lang . $this->file_url . 'edit/' . $prop_rounds['id'] . '" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span>' . ' ' . vars('edit') . '</a> ';
        echo '<a href="' . $this->url_lang . $this->file_url . 'del/' . $prop_rounds['id'] . '" class="btn btn-danger" role="button"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span>' . ' ' . vars('delete') . '</a></td>';
        echo '</tr>';
    }

    public function overviewBottom(): void
    {
        echo '</tbody>';
        echo '</table>';
        require_once($this->url_ftp . 'templates/bottom.php');
    }
}
