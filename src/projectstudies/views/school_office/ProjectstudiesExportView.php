<?php

namespace koinon\projectstudies\views\school_office;

use DateInput;
use koinon\projectstudies\models\ProjectstudyConfiguration;
use koinon\projectstudies\models\ProjectstudyStatus;
use PolyForm;
use Select;

class ProjectstudiesExportView
{
    public static function render(): PolyForm
    {
        global $base_url, $config;
        $handle_group_options = [1 => vars('group_option_1'), 2 => vars('group_option_2')];

        $excel_fields = [
            vars('student_data') => [
                'student_type' => vars('type'),
                'student_matrikel' => vars('matrikel'),
                'student_firstname' => vars('firstname'),
                'student_lastname' => vars('lastname'),
                'student_email' => vars('email'),
                'student_grade' => vars('grade'),
                'student_grade_presentation' => vars('grade_presentation'),
                'student_approved' => vars('student_approved'),
                'student_questionnaire_filled' => vars('questionnaire_filled'),
            ],
            vars('supervising_chair') => [
                'lehrstuhl' => vars('lehrstuhl'),
                'betreuer_1' => vars('betreuer'),
                'betreuer_2' => vars('betreuer_2'),
                'pruefer_1' => vars('pruefer_1'),
                'pruefer_2' => vars('pruefer_2'),
            ],
            vars('ps_dates') => [
                'date_beginn' => vars('date_beginn'),
                'date_due' => vars('date_due'),
                'date_abgabe' => vars('date_abgabe'),
                'date_presentation' => vars('date_vortrag'),
                'date_grading' => vars('date_beurteilung'),
            ],
            vars('status') => [
                'status' => vars('status'),
                'grade_confirmed' => vars('grade_confirmation'),
            ],
            vars('thesis_comp_coop') => [
                'cooperative' => vars('coop_p'),
                'company_name' => vars('comp_name'),
                'company_operate' => vars('comp_op'),
                'company_type' => vars('comp_type'),
                'ext_uni' => vars('coop_p_ext'),
                'ext_uni_name' => vars('ext_uni_name'),
                'ext_uni_sup_name' => vars('ext_sup_name'),
                'ext_uni_sup_mail' => vars('ext_sup_mail')
            ],
            vars('thesis_regist_data') => [
                'questionnaire_filled' => vars('questionnaire_filled'),
            ],
            vars('ps_data') => [
                'title_temp' => vars('title_temp'),
                'title_en' => vars('title_en'),
                'title_de' => vars('title_de'),
                'main_language' => vars('language'),
            ]
        ];

        $export_form = new PolyForm();
        $export_form->initialize($base_url);
        # echo '<h1>' . vars('export_ps_all') . '</h1>';
        echo content(141);
        $export_form->input_hidden('columns', "");
        $export_form->add((new Select('status', [0 => vars('all_ps'), ...ProjectstudyStatus::selections()])));
        $export_form->add(field: (new Select(
            'type',
            ProjectstudyConfiguration::selections(),
            true,
            true
        ))->setHelpText(vars('optional'))->setRequired(false));
        $export_form->add((new Select('handle_group', $handle_group_options)));

        $export_form->add((new DateInput('date_start'))
            ->setHelpText(vars('ps_export_start_date_help') . '<br/>' . vars('optional'))
            ->setRequired(false));
        $export_form->add((new DateInput('end_date'))
            ->setHelpText(vars('ps_export_end_date_help') . '<br/>' . vars('optional'))
            ->setRequired(false));


        $config['js'] .= '<script>
const updateHiddenInput = () => {
    const selectedValues = $("input[name=\'fields\']").filter(() => 
        this.checked && !$(this).prop("disabled")
    ).map(() => 
        this.value
    ).get();
    $("input[name=\'columns\']").val(selectedValues.join(","));
}
$(document).ready(() => updateHiddenInput());
$("input[name=\'group_switch\']").change((event) => {
    event.preventDefault();
    const group = $(this).data("group");
    const currentChecked = this.checked;
    $(`#fields-container input[data-group=\'${group}\']`).each((index) => {
        if (index !== 0) {
            $(this).prop("disabled", !currentChecked);
        }
    });
    updateHiddenInput();
});
$("#toggle-fields").click((event) => {
    event.preventDefault();
    const [child] = this.children,
    value = child.classList.contains("glyphicon-check");
    if (value) {
        $(child).removeClass("glyphicon-check");
        $(child).addClass("glyphicon-unchecked");
    } else {
        $(child).removeClass("glyphicon-unchecked");
        $(child).addClass("glyphicon-check");
        $("input[name=\'group_switch\']").each(() => {
		    this.checked = true;
        });
    }
    $("input[name=\'fields\']").each(() => {
        if (!value) {
  	        $(this).prop("disabled", false);
		}
		this.checked = !value;
	});
    updateHiddenInput();
});
$("input[name=\'fields\'").change(() => updateHiddenInput());
</script>';
        echo '<div class="card my-3 px-0">';
        echo '<div class="card-header d-flex justify-content-between gap-3">
        <h4>' . vars('select_export_columns') . '</h4>
        <button class="btn btn-primary w-auto" type="default" id="toggle-fields">
          <span id="check-icon" class="glyphicon glyphicon-unchecked" aria-hidden="true"></span>
        </button>
 </div>';
        echo '<div class="card-body bg-light">';
        echo '<div class="d-flex flex-wrap gap-3 py-2 justify-content-around" id="fields-container">';
        foreach ($excel_fields as $group_name => $fields) {
            echo '<div class="flex-grow-1 p-2 col-sm-2 bg-white border border-dark rounded-1 flex-shrink-1" style="width: 20em; max-width: 40em">';
            echo '<div class="form-check form-switch py-2 border-bottom border-dark">
                  <input class="form-check-input" name="group_switch" type="checkbox" checked id="' . $group_name . '" data-group="' . $group_name . '">
                  <label class="form-check-label" for="' . $group_name . '">' . $group_name . '</label>
              </div>';
            foreach ($fields as $key => $value) {
                echo '<div class="form-check" style="flex: 0 0 20%; align-self: center; margin-top: auto">
                    <input name="fields" type="checkbox" class="form-check-input" data-group="' . $group_name . '" checked value="' . $key . '">
                    <label class="form-check-label">' . $value . '</label>
                  </div>';
            }
            echo '</div>';
        }
        echo '</div>';
        echo '</div>';
        echo '</div>';

        $export_form->transact(vars('download'), $base_url);
        return $export_form;
    }
}
