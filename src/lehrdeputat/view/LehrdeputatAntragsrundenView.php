<?php

namespace koinon\lehrdeputat\view;

use DateInput;
use InputValidation;
use mysqli_result;
use PolyForm;
use Select;

class LehrdeputatAntragsrundenView
{
    public string $url_lang;
    public string $file_url;
    /** @var string[] */
    public array $userdata;

    public function __construct()
    {
        global $url_lang, $file_url, $userdata;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->userdata = $userdata;
    }


    /**
     * @param PolyForm $la_del
     * @param array<string, mixed> $request
     * @return PolyForm
     */
    public function renderDelete(PolyForm $la_del, array $request): PolyForm
    {
        $la_del->initialize($this->url_lang . $this->file_url . 'del/' . $request['get']['del'], 'deleted');
        echo content(53);
        echo '<h2>' . vars('delete_prop_round') . '</h2>';
        $la_del->transact(vars('del_app_round'), $this->url_lang . $this->file_url);
        return $la_del;
    }

    /**
     * @param PolyForm $la_add
     * @param array<string, string> $select_sem
     * @param callable(string): (string|int) $text_field_validation
     * @param callable(string): (string|int) $date_validation
     * @param callable(string): (string|int) $date_end_validation
     * @return PolyForm
     */
    public function renderAdd(
        PolyForm $la_add,
        array $select_sem,
        callable $text_field_validation,
        callable $date_validation,
        callable $date_end_validation
    ): PolyForm {
        $la_add->initialize($this->url_lang . $this->file_url . 'add', 'added');
        echo content(55);
        echo '<h2>' . vars('create_prop_round') . '</h2>';
        $la_add->add((new Select('predefined_semester', $select_sem)));
        $la_add->add((new InputValidation('semester'))->setValidation($text_field_validation));
        $la_add->add((new InputValidation('sort_name'))->setValidation($text_field_validation));
        $la_add->add((new DateInput('date_start_round'))->setValidation($date_validation)->setHelpText(vars('round_start_text')));
        $la_add->add((new DateInput('date_end_round'))->setValidation($date_end_validation));
        $la_add->transact(vars('create_prop_round'), $this->url_lang . $this->file_url);
        return $la_add;
    }

    /**
     * @param PolyForm $ld_edit
     * @param array<string, mixed> $prop_round
     * @param string $date_start          // formatted date string e.g. 'd.m.Y'
     * @param array<string, string> $select_sem
     * @param callable(string): (string|int) $text_field_validation
     * @param callable(string): (string|int) $date_validation
     * @param callable(string): (string|int) $date_end_validation
     * @param string $date_end            // formatted date string e.g. 'd.m.Y'
     * @return PolyForm
     */
    public function renderEdit(
        PolyForm $ld_edit,
        array $prop_round,
        string $date_start,
        array $select_sem,
        callable $text_field_validation,
        callable $date_validation,
        callable $date_end_validation,
        string $date_end
    ): PolyForm {
        $ld_edit->initialize($this->url_lang . $this->file_url . 'edit/' . $prop_round['id'], 'edited');
        echo content(55);
        echo '<h2>' . vars('edit_prop_round') . '</h2>';

        if (strtotime((string)$date_start) < strtotime('tomorrow midnight') - 1) {
            $ld_edit->input_fixed(vars('predefined_semester'), $prop_round['semesterid'], 'predefined_semester', $select_sem[$prop_round['semesterid']]);
        } else {
            $ld_edit->add((new Select('predefined_semester', $select_sem))->setDefaultValue($prop_round['semesterid']));
        }
        $ld_edit->add((new InputValidation('semester'))->setValidation($text_field_validation)->setDefaultValue($prop_round['name']));
        $ld_edit->add((new InputValidation('sort_name'))->setValidation($text_field_validation)->setDefaultValue($prop_round['sorted_name']));

        if (strtotime((string)$date_start) < strtotime('tomorrow midnight') - 1) {
            $ld_edit->input_fixed(vars('date_start_round'), $date_start, 'date_start_round', null, vars('ld_round_start_date_cannot_be_modified'));
        } else {
            $ld_edit->add((new DateInput('date_start_round'))->setValidation($date_validation)->setDefaultValue($date_start)->setHelpText(vars('round_start_text')));
        }

        $ld_edit->add((new DateInput('date_end_round'))->setValidation($date_end_validation)->setDefaultValue($date_end));
        $ld_edit->transact(vars('edit_prop_round'), $this->url_lang . $this->file_url);

        return $ld_edit;
    }


    public function renderOverview(mysqli_result|bool $prop_rounds_data): void
    {
        require_once(__DIR__. '/../../templates/top.php');
        echo content(55);
        echo '<p><a href="' . $this->url_lang . $this->file_url . 'add" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('create_prop_round') . '</a>';
        ?>
        <h3><?php echo vars('prop_round'); ?></h3>
        <table class="table table-striped">
            <thead>
            <tr>
                <th><?php echo vars('semester'); ?></th>
                <th><?php echo vars('date_start_round'); ?></th>
                <th><?php echo vars('prop_limit'); ?></th>
                <th><?php echo vars('action'); ?></th>
            </tr>
            </thead>
            <tbody>
            <?php
            if ($prop_rounds_data instanceof mysqli_result) {
                while ($prop_rounds = $prop_rounds_data->fetch_assoc()) {
                    echo '<tr">';
                    echo '<td>' . $prop_rounds['name'] . '</td>';
                    if ($prop_rounds['timestarting'] != '') {
                        echo '<td>' . date("d.m.Y", (int) $prop_rounds['timestarting']) . '</td>';
                    } else {
                        echo '<td>' . '-' . '</td>';
                    }
                    echo '<td>' . date("d.m.Y", (int) $prop_rounds['timelimit']) . '</td>';
                    echo '<td><a href="' . $this->url_lang . $this->file_url . 'edit/' . $prop_rounds['id'] . '" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit_data') . '</a> ';
                    echo '<a href="' . $this->url_lang . $this->file_url . 'del/' . $prop_rounds['id'] . '" class="btn btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . '</a></td>';
                    echo '</tr>';
                }

            }
        ?>
            </tbody>
        </table>
        <?php
        require_once(__DIR__. '/../../templates/bottom.php');
    }

}
