<?php

//UI rendering is in the View
//Contains all HTML output that was originally mixed in the main file
//Handles form generation using the PolyForm class
//Displays tables, confirmation messages, and other UI elements
//Separated the template logic that was originally inline
class ApplicationRoundView
{
    public function displayList($rounds): void
    {
        global $url_ftp;
        require_once($url_ftp . 'templates/top.php');
        echo content(3003);

        echo '<p><a href="'.$GLOBALS['url_lang'].'Module-Management/Application-Rounds/add" 
                    class="btn btn-primary" role="button">
                <span class="glyphicon glyphicon-plus" aria-hidden="true"></span> 
                '.vars('create_prop_round').'
              </a></p>';

        echo '<h3>'.vars('prop_round').'</h3>';
        echo '<table class="table table-striped">';
        echo '<thead>
                <tr>
                    <th>'.vars('sort_name').'</th>
                    <th>'.vars('date_start_round').'</th>
                    <th>'.vars('prop_limit').'</th>
                    <th>'.vars('prop_total').'</th>
                    <th>'.vars('edit').'</th>
                </tr>
              </thead>';
        echo '<tbody>';

        foreach ($rounds as $round) {
            $this->displayRoundRow($round);
        }

        echo '</tbody></table>';
        require_once($url_ftp . 'templates/bottom.php');
    }

    private function displayRoundRow($round): void
    {
        echo '<tr>';
        echo '<td>'.$round['sorted_name'].'</td>';
        echo '<td>'.($round['timestarting'] ? date("d.m.Y", $round['timestarting']) : '-').'</td>';
        echo '<td>'.date("d.m.Y", $round['timelimit']).'</td>';
        echo '<td>'.$round['module_count'].'</td>';
        echo '<td>'.$this->getActionButtons($round['id']).'</td>';
        echo '</tr>';
    }

    private function getActionButtons($id)
    {
        $baseUrl = $GLOBALS['url_lang'].'Module-Management/Application-Rounds/';
        return '<a href="'.$baseUrl.'edit/'.$id.'" class="btn btn-primary" role="button">
                    <span class="glyphicon glyphicon-edit" aria-hidden="true"></span> 
                    '.vars('edit_data').'
                </a> 
                <a href="'.$baseUrl.'del/'.$id.'" class="btn btn-danger" role="button">
                    <span class="glyphicon glyphicon-trash" aria-hidden="true"></span> 
                    '.vars('delete').'
                </a>';
    }
    public function displayForm($semesters): void
    {
        $form = $this->initializeForm();
        $this->outputHeader();
        $this->addFormFields($form, $semesters);
        $this->finalizeForm($form);
    }
    private function initializeForm(): PolyForm
    {
        $form = new PolyForm();
        $form->initialize(
            $GLOBALS['url_lang'].'Module-Management/Application-Rounds/add',
            'added'
        );
        return $form;
    }
    private function outputHeader(): void
    {
        echo content(3003);
        echo '<h2>'.vars('create_prop_round').'</h2>';
    }

    private function addFormFields($form, $semesters, $round = null): void
    {
        // Add semester selector with empty string fallback
        $form->add((new Select('semester', $semesters))
            ->setDefaultValue($this->getSemesterDefault($round, $semesters) ?? ''));

        // Add name field with empty string fallback
        $form->add((new InputValidation('sort_name'))
            ->setValidation($this->getNameValidation())
            ->setDefaultValue($round ? $round['sorted_name'] : ''));

        // Add start date with empty string fallback
        $form->add((new DateInput('date_start_round'))
            ->setValidation($this->getStartDateValidation())
            ->setDefaultValue($this->getDateDefault($round, 'timestarting') ?? '')
            ->setHelpText(vars('round_start_text')));

        // Add end date with empty string fallback
        $form->add((new DateInput('date_end_round'))
            ->setValidation($this->getEndDateValidation())
            ->setDefaultValue($this->getDateDefault($round, 'timelimit') ?? ''));
    }

    private function getNameValidation(): callable
    {
        return fn ($value) =>
        (empty($value) || strlen((string) $value) > 255)
            ? vars('enter_valid_data')
            : 0;
    }

    private function getStartDateValidation(): callable
    {
        return fn ($value) =>
        empty($value) ? vars('enter_valid_data') : 0;
    }

    private function getSemesterDefault(?array $round, array $semesters): ?string
    {
        if (!$round) {
            return '';
        }
        $index = array_search($round['name'], $semesters);
        return $index !== false ? (string)$index : '';
    }

    private function getDateDefault(?array $round, string $field): string
    {
        if (!$round || !isset($round[$field])) {
            return '';
        }
        return date('d.m.Y', $round[$field]);
    }
    private function finalizeForm(PolyForm $form): void
    {
        $form->transact(
            vars('submit'),
            $GLOBALS['url_lang'].'Module-Management/Application-Rounds/'
        );
    }



    public function displayEditForm($round, $semesters): void
    {
        // Initialize form first (this handles headers)
        $form = new PolyForm();
        $form->initialize($GLOBALS['url_lang'].'Module-Management/Application-Rounds/edit/'.$round['id'], 'edited');

        // Then do any output
        echo content(3003);
        echo '<h2>'.vars('edit_prop_round').'</h2>';

        $this->addFormFields($form, $semesters, $round);
        $form->transact(vars('edit'), $GLOBALS['url_lang'].'Module-Management/Application-Rounds/');
    }



    private function getEndDateValidation()
    {
        return function ($value) {
            $valueDate = DateTime::createFromFormat(
                'd.m.Y',
                date('d.m.Y', strtotime($value))
            );
            $startDate = DateTime::createFromFormat(
                'd.m.Y',
                date('d.m.Y', strtotime((string) $_POST['date_start_round']))
            );

            if (!$valueDate || !$startDate) {
                return vars('enter_valid_data');
            }
            return ($valueDate < $startDate) ? vars('enter_valid_data') : 0;
        };
    }

    public function displayDeleteConfirmation($round): void
    {
        global $url_ftp;

        require_once($url_ftp . 'templates/top.php');
        echo content(3003);

        echo '<h2>'.vars('delete_prop_round').'</h2>';
        echo vars('should_app').' <strong>"'.$round['name'].'"</strong> '.vars('confirm_delete').'<br><br>';

        $form = new Form();
        $form->initialize(
            $GLOBALS['url_lang'].'Module-Management/Application-Rounds/del/'.$round['id'],
            'deleted'
        );
        $form->transact(
            vars('del_app_round'),
            $GLOBALS['url_lang'].'Module-Management/Application-Rounds/'
        );

        require_once($url_ftp . 'templates/bottom.php');
    }
}
