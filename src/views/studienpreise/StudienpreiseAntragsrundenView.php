<?php

class StudienpreiseAntragsrundenView
{
    public string $url_lang;
    public string $file_url;
    public string $url_ftp;
    public array $userdata;


    public function __construct()
    {
        global $url_lang, $file_url, $url_ftp,$userdata;
        $this->url_ftp = $url_ftp;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->userdata = $userdata;
    }

    public function renderOverview($prop_rounds_data): void
    {
        global $userdata;
        require_once($this->url_ftp . 'templates/top.php');
        echo content(86);
        echo '<p><a href="'.$this->url_lang.$this->file_url.'add" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('create_prop_round').'</a>';
        ?>
        <h3><?php echo vars('prop_round'); ?></h3>
        <table class="table table-striped">
            <thead>
            <tr>
                <th><?php echo vars('semester'); ?></th>
                <th><?php echo vars('date_start_round'); ?></th>
                <th><?php echo vars('prop_limit'); ?></th>
                <th><?php echo vars('edit'); ?></th>
            </tr>
            </thead>
            <tbody>
            <?php


            while ($prop_rounds	=	$prop_rounds_data->fetch_assoc()) {
                echo '<tr">';
                echo '<td>'.$prop_rounds['name'].'</td>';
                if ($prop_rounds['timestarting'] != '') {
                    echo '<td>'.date("d.m.Y", $prop_rounds['timestarting']).'</td>';
                } else {
                    echo '<td>'.'-'.'</td>';
                }
                echo '<td>'.date("d.m.Y", $prop_rounds['timelimit']).'</td>';
                echo '<td><a href="'.$this->url_lang.$this->file_url.'edit/'.$prop_rounds['id'].'" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> '.vars('edit_data').'</a> ';
                echo '<a href="'.$this->url_lang.$this->file_url.'del/'.$prop_rounds['id'].'" class="btn btn-danger" role="button"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> '.vars('delete').'</a></td>';
                echo '</tr>';
            }
        ?>
            </tbody>
        </table>
        <?php
        require_once($this->url_ftp . 'templates/bottom.php');
    }

    public function renderDelete(array $request): void
    {
        $userdata = $this->userdata;
        require_once($this->url_ftp . 'templates/top.php');
        echo content(86);
        echo '<h2>'.vars('delete_prop_round').'</h2>';

        $la_del = new Form();
        $la_del->initialize($this->url_lang.$this->file_url.'del/'.$request['get']['del'], 'deleted');
        $la_del->transact('delete', $this->url_lang.$this->file_url);
        require_once($this->url_ftp . 'templates/bottom.php');
    }

    public function addForm(Closure $text_field_validation, Closure $date_end_validation, Closure $date_validation): PolyForm
    {
        $la_add = new PolyForm();
        $la_add->initialize($this->url_lang.$this->file_url.'add', 'added');
        echo content(86);
        echo '<h2>'.vars('create_prop_round').'</h2>';
        $la_add->add((new InputValidation('semester'))->setValidation($text_field_validation));
        $la_add->add((new InputValidation('sort_name'))->setValidation($text_field_validation));
        $la_add->add((new DateInput('date_start_round'))->setValidation($date_validation)->setHelpText(vars('round_start_text')));
        $la_add->add((new DateInput('date_end_round'))->setValidation($date_end_validation)->setHelpText(vars('frist_helptext')));
        $la_add->transact(vars('create_prop_round'), $this->url_lang.$this->file_url);
        return $la_add;
    }

    public function editForm(Closure $text_field_validation, Closure $date_end_validation, Closure $date_validation, false|array|null $prop_round, string $prop_limit, string $prop_starting): PolyForm
    {

        $ld_edit = new PolyForm();
        $ld_edit->initialize($this->url_lang.$this->file_url.'edit/'.$prop_round['id'], 'edited');
        echo content(86);
        echo '<h2>'.vars('edit_prop_round').'</h2>';
        $ld_edit->add((new InputValidation('semester'))->setValidation($text_field_validation)->setDefaultValue($prop_round['name']));
        $ld_edit->add((new InputValidation('sort_name'))->setValidation($text_field_validation)->setDefaultValue($prop_round['sorted_name']));
        $ld_edit->add((new DateInput('date_start_round'))->setValidation($date_validation)->setDefaultValue($prop_starting)->setHelpText(vars('round_start_text')));
        $ld_edit->add((new DateInput('date_end_round'))->setValidation($date_end_validation)->setDefaultValue($prop_limit)->setHelpText(vars('frist_helptext')));

        $ld_edit->transact(vars('edit_prop_round'), $this->url_lang.$this->file_url);
        return $ld_edit;
    }
}
