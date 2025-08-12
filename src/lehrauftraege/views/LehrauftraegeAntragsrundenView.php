<?php

namespace koinon\lehrauftraege\views;

use DateInput;
use DateTime;
use InputValidation;
use PolyForm;
use Select;

readonly class LehrauftraegeAntragsrundenView
{
    public function __construct(private string $url_lang, private string $file_url)
    {
    }

    /**
     * @param array<int|string, string> $options
     * @param string $id
     * @param string $urlparam
     * @param int $size
     * @param string|null $allowAll
     * @param string $add_classes
     */
    public function printSelect(array $options, string $id, string $urlparam, int $size, string $allowAll = null, string $add_classes = ''): void
    {
        global $request;

        echo '<div class="col-md-' . $size . '">';
        echo '<select id="' . $id . '" name="' . $id . '" class="form-select form-select-sm' . $add_classes . '" onchange="window.location.href=\'?' . $urlparam . '=\' + this.options[this.selectedIndex].value">';
        if ($allowAll) {
            echo '<option value="0">' . $allowAll . '</option>';
        }
        foreach ($options as $key => $title) {
            echo '<option value="' . $key . '"';
            if ($key == $request['sess']['view_' . $urlparam]) {
                echo ' selected';
            }
            echo '>' . $title . '</option>';
        }
        echo '</select>';
        echo '</div>';
    }
    /**
     * @param array<int|string, string> $schools
     */
    public function renderFilterBar(array $schools): void
    {
        echo '<div class="card">';
        echo '<div class="card-header text-center"><b>Filter</b></div>';

        echo '<div class="card-body">';
        echo '<form class="row g-3 justify-content-center" method="get">';

        $this->printSelect($schools, 'school', 'school', 3, vars('select_school'));

        echo '</form>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * @param array<int, array<string|int, scalar|null>> $prop_rounds_data
     * @param array<int|string, int> $count
     * @param array<int|string, string> $schools
     */
    public function main(array $prop_rounds_data, array $count, array $schools, int|float $user_type, string $school_name, bool $show_filter): void
    {
        require_once(__DIR__ . '/../../templates/top.php');
        echo content(46);
        if ($show_filter && ($user_type == 4.5 || $user_type == 5 || $user_type == 6)) {
            $this->renderFilterBar($schools);
            echo '<br/>';
        }
        echo '<p><a href="'.$this->url_lang.$this->file_url.'add" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('create_prop_round').'</a></p>';

        echo '<h3>'.vars('prop_round') . ' - ' . $school_name . '</h3>';
        echo '<table class="table table-striped">';
        echo '<thead>';
        echo '<tr>';
        echo '<th>'.vars('semester').'</th>';
        echo '<th>'.vars('date_start_round').'</th>';
        echo '<th>'.vars('prop_limit').'</th>';
        echo '<th>'.vars('prop_total').'</th>';
        echo '<th>'.vars('edit').'</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';

        foreach ($prop_rounds_data as $round) {
            echo '<tr>';
            echo '<td>'.$round['application_round_name'].'</td>';
            if (!empty($round['start_date_application_round']) && $round['start_date_application_round'] !== '0000-00-00') {
                $start_date = DateTime::createFromFormat('Y-m-d', (string)$round['start_date_application_round']);
                if ($start_date instanceof DateTime) {
                    echo '<td>' . $start_date->format('Y-m-d') . '</td>';
                } else {
                    echo '<td></td>';
                }

            } else {
                echo '<td>-</td>';
            }

            if (!empty($round['deadline_application_round']) && $round['deadline_application_round'] !== '0000-00-00') {
                $deadline_date = DateTime::createFromFormat('Y-m-d', (string)$round['deadline_application_round']);
                if ($deadline_date instanceof DateTime) {
                    echo '<td>' . $deadline_date->format('Y-m-d') . '</td>';
                } else {
                    echo '<td></td>';
                }

            } else {
                echo '<td>-</td>';
            }
            echo '<td>' . ($count[$round['id']] ?? 0) . '</td>';
            echo '<td><a href="'.$this->url_lang.$this->file_url.'edit/'.$round['id'].'" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> '.vars('edit_data').'</a> ';
            echo '<a href="'.$this->url_lang.$this->file_url.'del/'.$round['id'].'" class="btn btn-danger" role="button"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> '.vars('delete').'</a></td>';
            echo '</tr>';
        }
        echo '</tbody>';
        echo '</table>';

        require_once(__DIR__ . '/../../templates/bottom.php');
    }

    /**
     * @param array<int|string, string> $select_sem
     * @return PolyForm
     */
    public function add(array $select_sem): PolyForm
    {
        $text_field_validation = fn ($value) => (empty($value) || strlen((string)$value) > 255) ? vars('enter_valid_data') : 0;

        $date_end_validation = function ($value) {
            global $request;

            $valueDate = DateTime::createFromFormat('d.m.Y', date('d.m.Y', (int)strtotime((string) $value)));
            $startDate = DateTime::createFromFormat('d.m.Y', date('d.m.Y', (int)strtotime((string) $request['post']['date_start_round'])));

            if (!$valueDate || !$startDate) {
                return vars('enter_valid_data'); // Invalid date format
            }
            return ($valueDate < $startDate) ? vars('enter_valid_data') : 0;
        };

        $date_validation = fn ($value) => (empty($value)) ? vars('enter_valid_data') : 0;

        $la_add = new PolyForm();
        $la_add->initialize($this->url_lang.$this->file_url.'add');
        echo content(46);
        echo '<h2>'.vars('create_prop_round').'</h2>';
        $la_add->add((new Select('predefined_semester', $select_sem)));
        $la_add->add((new InputValidation('semester'))->setValidation($text_field_validation));
        $la_add->add((new InputValidation('sort_name'))->setValidation($text_field_validation));
        $la_add->add((new DateInput('date_start_round'))->setValidation($date_validation)->setHelpText(vars('round_start_text')));
        $la_add->add((new DateInput('date_end_round'))->setValidation($date_end_validation));
        $la_add->transact(vars('submit'), $this->url_lang.$this->file_url);

        return $la_add;
    } //done

    /**
     * @param array<string, mixed> $prop_round
     * @param array<int|string, string> $select_sem
     * @return PolyForm
     */
    public function edit(array $prop_round, array $select_sem): PolyForm
    {
        $text_field_validation = fn ($value) => (empty($value) || strlen((string)$value) > 255) ? vars('enter_valid_data') : 0;

        $date_end_validation = function ($value) {
            global $request;

            $valueDate = DateTime::createFromFormat('d.m.Y', (string) $value);
            $startDate = DateTime::createFromFormat('d.m.Y', (string) $request['post']['date_start_round']);

            if (!$valueDate || !$startDate) {
                return vars('enter_valid_data');
            }
            return ($valueDate < $startDate) ? vars('enter_valid_data') : 0;
        };

        $date_validation = fn ($value) => (empty($value)) ? vars('enter_valid_data') : 0;

        $date_start = '';
        if (!empty($prop_round['start_date_application_round']) && $prop_round['start_date_application_round'] !== '0000-00-00') {
            $startDateObj = DateTime::createFromFormat('Y-m-d', $prop_round['start_date_application_round']);
            $date_start = $startDateObj ? $startDateObj->format('d.m.Y') : '';
        }

        $date_end = '';
        if (!empty($prop_round['deadline_application_round']) && $prop_round['deadline_application_round'] !== '0000-00-00') {
            $endDateObj = DateTime::createFromFormat('Y-m-d', $prop_round['deadline_application_round']);
            $date_end = $endDateObj ? $endDateObj->format('d.m.Y') : '';
        }

        $la_edit = new PolyForm();
        $la_edit->initialize($this->url_lang.$this->file_url.'edit/'.$prop_round['id'], 'edited');
        echo content(46);
        echo '<h2>'.vars('edit_prop_round').'</h2>';
        $la_edit->add((new Select('predefined_semester', $select_sem))->setDefaultValue($prop_round['predefined_semester']));
        $la_edit->add((new InputValidation('semester'))->setValidation($text_field_validation)->setDefaultValue($prop_round['application_round_name']));
        $la_edit->add((new InputValidation('sort_name'))->setValidation($text_field_validation)->setDefaultValue($prop_round['abbreviation']));
        $la_edit->add((new DateInput('date_start_round'))->setValidation($date_validation)->setDefaultValue($date_start)->setHelpText(vars('round_start_text')));
        $la_edit->add((new DateInput('date_end_round'))->setValidation($date_end_validation)->setDefaultValue($date_end));
        $la_edit->transact(vars('edit'), $this->url_lang.$this->file_url);

        return $la_edit;
    }  //done

    /**
     * @param array{
     *     get: array<string, mixed>
     * } $request
     * @param array<string, mixed> $prop_round
     * @return PolyForm
     */
    public function delete(array $request, array $prop_round): PolyForm
    {
        $la_del = new PolyForm();
        echo content(46);
        echo '<h2>'.vars('delete_prop_round').'</h2>';
        echo vars('should_app'). ' <strong>"'.$prop_round['application_round_name'].'"</strong> ' .vars('confirm_delete').'<br><br>';
        $la_del->initialize($this->url_lang.$this->file_url.'del/'.$request['get']['del'], 'deleted');
        $la_del->transact(vars('del_app_round'), $this->url_lang.$this->file_url);

        return $la_del;
    }  //done
}