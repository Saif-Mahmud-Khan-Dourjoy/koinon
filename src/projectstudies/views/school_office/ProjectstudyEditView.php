<?php

namespace koinon\projectstudies\views\school_office;

use DateInput;
use FormField;
use koinon\models\common\cooperation\CompanyOperate;
use koinon\models\common\cooperation\CompanyType;
use koinon\models\common\Language;
use koinon\projectstudies\models\Projectstudy;
use koinon\projectstudies\models\ProjectstudyStatus;
use PolyForm;
use Radio;
use Select;
use TextArea;

class ProjectstudyEditView
{
    public static function render(Projectstudy $projectstudy): PolyForm
    {
        global $base_url, $config, $js_optional_section;
        $form = new PolyForm();
        $config['js'] .= $js_optional_section;
        $form->initialize($base_url . 'Bearbeiten/' . $projectstudy->id);
        echo '<h2>' . vars('edit_ps') . '</h2>';
        foreach ($projectstudy->students as $student) {
            $form->input_fixed('matrikel', $student->matrikel);
            $form->add((new FormField($student->matrikel . '_firstname'))->setDefaultValue($student->firstname)
                ->setTitle(vars('firstname')));
            $form->add((new FormField($student->matrikel . '_lastname'))->setDefaultValue($student->lastname)
                ->setTitle(vars('lastname')));
            echo '<hr/>';
        }
        $form->add((new FormField(('title_temp')))->setDefaultValue($projectstudy->title_temp));
        if ($projectstudy->status->value >= ProjectstudyStatus::WaitingForGradeConfirmation->value) {
            $form->add((new FormField('title_de'))->setDefaultValue($projectstudy->title_de));
            $form->add((new FormField('title_en'))->setDefaultValue($projectstudy->title_en));
            $form->add((new Select('ps_language', Language::selections()))
                ->setDefaultValue($projectstudy->language?->value)->setTitle(vars('language')));
        }
        echo '<hr/>';
        $validate_betreuer = function (string $email, string $name) {
            global $request;
            $betreuer_credentials = get_tum_credentials($email);
            if (!$betreuer_credentials) {
                return vars('valid_mail');
            }
            $request['db'][$name] = $betreuer_credentials['id'];
            return 0;
        };
        if ($projectstudy->betreuer_1 != null) {
            $form->input_fixed('betreuer_1', $projectstudy->betreuer_1->fullname);
            $form->add((new FormField('betreuer_1'))->setDefaultValue($projectstudy->betreuer_1->email)->setValidation($validate_betreuer));
        } else {
            $form->input_fixed('betreuer_1', vars('no_data'));
            $form->add((new FormField('betreuer_1'))->setRequired(false)->setValidation($validate_betreuer));
        }
        if ($projectstudy->betreuer_2 != null) {
            $form->input_fixed('betreuer_2', $projectstudy->betreuer_2->fullname);
            $form->add((new FormField('betreuer_2'))->setDefaultValue($projectstudy->betreuer_2->email)->setRequired(false)->setValidation($validate_betreuer));
        } else {
            $form->input_fixed('betreuer_2', vars('no_data'));
            $form->add((new FormField('betreuer_2'))->setRequired(false)->setValidation($validate_betreuer));
        }
        echo '<hr/>';
        $examiner_choices = [];
        foreach ($projectstudy->getExaminerChoices() as $user) {
            $examiner_choices[$user->username] = $user->firstname . ' ' . $user->lastname;
        }
        if ($projectstudy->pruefer_1 != null) {
            $form->input_fixed('pruefer_1', $projectstudy->pruefer_1->fullname . ' (' . $projectstudy->pruefer_1->email . ')');
            $form->add((new Select('pruefer_1', $examiner_choices, hasNoneOption: true, searchbar: true))->setDefaultValue($projectstudy->pruefer_1->username)->setRequired(false));
        } else {
            $form->input_fixed('pruefer_1', vars('no_data'));
            $form->add((new Select('pruefer_1', $examiner_choices, hasNoneOption: true, searchbar: true))->setRequired(false));
        }
        $validate_examiner_2 = function (string $username) {
            global $request;
            if ($username == $request['db']['pruefer_1']) {
                return vars('same_examiner');
            }
            return 0;
        };
        if ($projectstudy->pruefer_2 != null) {
            $form->input_fixed('pruefer_2', $projectstudy->pruefer_2->fullname . ' (' . $projectstudy->pruefer_2->email . ')');
            $form->add((new Select('pruefer_2', $examiner_choices, hasNoneOption: true, searchbar: true))->setValidation($validate_examiner_2)->setDefaultValue($projectstudy->pruefer_2->username)->setRequired(false));
        } else {
            $form->input_fixed('pruefer_2', vars('no_data'));
            $form->add((new Select('pruefer_2', $examiner_choices, hasNoneOption: true, searchbar: true))->setValidation($validate_examiner_2)->setRequired(false));
        }
        echo '<hr/>';
        $form->input_fixed('date_beginn', $projectstudy->date_beginn->format('d.m.Y'));
        $form->add((new DateInput('date_beginn'))->setRequired(false)->setDefaultValue($projectstudy->date_beginn->format('d.m.Y')));

        if ($projectstudy->date_due != null) {
            $form->input_fixed('date_due', $projectstudy->date_due->format('d.m.Y'));
            $form->add((new DateInput('date_due'))->setRequired(false)->setDefaultValue($projectstudy->date_due->format('d.m.Y')));
        } else {
            $form->input_fixed('date_due', vars('no_data'));
            $form->add((new DateInput('date_due'))->setRequired(false));
        }

        if ($projectstudy->date_grading != null) {
            $form->input_fixed('date_beurteilung', $projectstudy->date_grading->format('d.m.Y'));
            $form->add((new DateInput('date_beurteilung'))->setRequired(false)->setDefaultValue($projectstudy->date_grading->format('d.m.Y')));
        } else {
            $form->input_fixed('date_beurteilung', vars('no_data'));
            $form->add((new DateInput('date_beurteilung'))->setRequired(false));
        }

        if ($projectstudy->date_abgabe != null) {
            $form->input_fixed('date_abgabe', $projectstudy->date_abgabe->format('d.m.Y'));
            $form->add((new DateInput('date_abgabe'))->setRequired(false)->setDefaultValue($projectstudy->date_abgabe->format('d.m.Y')));
        } else {
            $form->input_fixed('date_abgabe', vars('no_data'));
            $form->add((new DateInput('date_abgabe'))->setRequired(false));
        }

        if ($projectstudy->date_presentation != null) {
            $form->input_fixed('date_vortrag', $projectstudy->date_presentation->format('d.m.Y'));
            $form->add((new DateInput('date_vortrag'))->setRequired(false)->setDefaultValue($projectstudy->date_presentation->format('d.m.Y')));
        } else {
            $form->input_fixed('date_vortrag', vars('no_data'));
            $form->add((new DateInput('date_vortrag'))->setRequired(false));
        }

        echo '<hr/><h3>' . vars('coop_p') . '</h3>';
        $valid_comp_name = function (string $data) {
            $data = htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
            if (strlen($data) > 255) {
                return vars('too_long_max_255');
            }
            if (!preg_match('/^[a-zA-Z0-9\s.,\-]*$/', $data)) {
                return vars('enter_valid_data');
            }
            return 0;
        };

        $form->optional_section('comp_coll', [
            (new TextArea('company_name'))->setValidation($valid_comp_name)->setDefaultValue($projectstudy->companyCooperation->company_name ?? '')->setTitle(vars('comp_name')),
            (new Radio('company_operate', CompanyOperate::selections()))->setDefaultValue($projectstudy->companyCooperation?->company_operate->value ?? '')->setTitle(vars('comp_op')),
            (new Radio('company_type', CompanyType::selections()))->setDefaultValue($projectstudy->companyCooperation?->company_type->value ?? '')->setTitle(vars('comp_type')),
        ], mydefaultvalue: $projectstudy->companyCooperation != null);

        echo '<h3>' . vars('coop_p_ext') . '</h3>';
        $valid_email = function (string $data) {
            if (!filter_var($data, FILTER_VALIDATE_EMAIL)) {
                return vars('enter_valid_email');
            } else {
                return 0;
            }
        };
        $valid_ext_name = function (string $data) {
            $data = htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
            if (strlen($data) > 255) {
                return vars('too_long_max_255');
            }
            if (!preg_match('/^[a-zA-Z0-9\s.,\-]*$/', $data)) {
                return vars('enter_valid_data');
            }
            return 0;
        };
        $form->optional_section('ext_uni', [
            (new TextArea('ext_uni_name'))->setValidation($valid_ext_name)->setDefaultValue($projectstudy->universityCooperation->name ?? ''),
            (new FormField('ext_uni_sup_name'))->setValidation($valid_ext_name)->setDefaultValue($projectstudy->universityCooperation->supervisor ?? '')->setTitle(vars('ext_sup_name')),
            (new FormField('ext_uni_sup_mail'))->setValidation($valid_email)->setRequired(false)->setDefaultValue($projectstudy->universityCooperation->supervisor_email ?? '')->setTitle(vars('ext_sup_mail')),
        ], mydefaultvalue: $projectstudy->universityCooperation != null);

        $form->transact(vars('submit'), $base_url);
        return $form;
    }
}
