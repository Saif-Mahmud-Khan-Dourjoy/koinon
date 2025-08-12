<?php

namespace koinon\lehrauftraege\views;

use PolyForm;
use Radio;
use FormField;

readonly class LehrauftraegeConfigView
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
     * @param array<int, array{config: string, value: string}> $check
     * @param string $school_name
     * @param array<int, string> $config_array
     * @param array<int, string> $config_mand_opt
     * @param array<int|string, string> $schools
     * @return PolyForm
     */
    public function renderForm(array $check, string $school_name, array $config_array, array $config_mand_opt, array $schools, int $user_type): PolyForm
    {
        foreach ($check as $check_tmp) {
            if ($check_tmp['config'] == 'checkbox_after_form') {
                $bestaetigung = $check_tmp['value'];
            }
            if ($check_tmp['config'] == 'remuneration_justification') {
                $rem_justification = $check_tmp['value'];
            }
            if ($check_tmp['config'] == 'justification_compulsory_course') {
                $justification_compulsory = $check_tmp['value'];
            }
            if ($check_tmp['config'] == 'publication_list') {
                $publication_list = $check_tmp['value'];
            }
            if ($check_tmp['config'] == 'deans_email') {
                $deans_mail = $check_tmp['value'];
            }
            if ($check_tmp['config'] == 'sdg_question') {
                $sdg_question = $check_tmp['value'];
            }
            if ($check_tmp['config'] == 'modulnumber') {
                $modulnumber = $check_tmp['value'];
            }
            if ($check_tmp['config'] == 'dozent_without_degree_question') {
                $dozent_without_degree = $check_tmp['value'];
            }
            if ($check_tmp['config'] == 'general_justification') {
                $general_justifications = $check_tmp['value'];
            }
            if ($check_tmp['config'] == 'curriculum_vitae') {
                $curriculum_vitae = $check_tmp['value'];
            }
            if ($check_tmp['config'] == 'highest_degree') {
                $highest_degree = $check_tmp['value'];
            }
            if ($check_tmp['config'] == 'anerkennung_facharzt') {
                $anerkennung_facharzt = $check_tmp['value'];
            }
            if ($check_tmp['config'] == 'account_creator_entity') {
                $account_creator_entity = $check_tmp['value'];
            }
            if ($check_tmp['config'] == 'kompensationszahlungen') {
                $kompensationszahlungen = $check_tmp['value'];
            }
            if ($check_tmp['config'] == 'ask_abroad_online') {
                $isAbroad = $check_tmp['value'];
            }
            if ($check_tmp['config'] == 'kostenstelle_school') {
                $kostenstelle_school = htmlspecialchars_decode($check_tmp['value']);
            }
            if ($check_tmp['config'] == 'founds_school') {
                $founds_school = htmlspecialchars_decode($check_tmp['value']);
            }
        }
        $text_value_validation = function ($value, $length) {
            if (is_numeric($value) && strlen((string)intval($value)) === $length) {
                return 0;
            } else {
                return str_replace('%X', $length, vars('integer_limitX'));
            }
        };
        $la_req = new PolyForm();
        if ($user_type == 5) {
            $this->renderFilterBar($schools);
        }
        echo '<br/>';
        echo '<h1>' . $school_name . '</h1>';
        echo '<h2>'.vars('config_title').'</h2>';
        echo '<p>'.vars('la_config_title').'</p>';

        $la_req->initialize($this->url_lang.$this->file_url, 'submit');
        echo '<h4>'.vars('la_config_questions').'</h4>';
        echo '<hr/>';
        $la_req->add((new Radio('checkbox_after_form', $config_array))->setDefaultValue($bestaetigung ?? 0)->setHelpText(vars('la_config_helptxt_first')));
        $la_req->add((new Radio('sdg_question', $config_array))->setDefaultValue($sdg_question ?? 0));
        $la_req->add((new Radio('modulnumber', $config_mand_opt))->setDefaultValue($modulnumber ?? 0));
        $la_req->add((new Radio('dozent_without_degree_question', $config_array))->setDefaultValue($dozent_without_degree ?? 0));
        $la_req->add((new Radio('ask_abroad_online', $config_array))->setDefaultValue($isAbroad ?? 0)->setHelpText(vars('la_abroad_quetion_helptext')));

        echo '<h4>'.vars('la_config_documents').'</h4>';
        echo '<hr/>';
        $la_req->add((new Radio('remuneration_justification', $config_mand_opt))->setDefaultValue($rem_justification ?? 1));
        $la_req->add((new Radio('justification_compulsory_course', $config_mand_opt))->setDefaultValue($justification_compulsory ?? 1));
        $la_req->add((new Radio('publication_list', $config_mand_opt))->setDefaultValue($publication_list ?? 1));
        $la_req->add((new Radio('general_justification', $config_mand_opt))->setDefaultValue($general_justifications ?? 1));
        $la_req->add((new Radio('curriculum_vitae', $config_mand_opt))->setDefaultValue($curriculum_vitae ?? 1));
        $la_req->add((new Radio('highest_degree', $config_mand_opt))->setDefaultValue($highest_degree ?? 1));
        $la_req->add((new Radio('anerkennung_facharzt', $config_mand_opt))->setDefaultValue($anerkennung_facharzt ?? 1));

        echo '<h4>'.vars('la_config_emails').'</h4>';
        echo '<hr/>';
        $la_req->add((new Radio('deans_email', $config_array))->setDefaultValue($deans_mail ?? 0)->setHelpText(vars('dekan_helptxt')));
        $la_req->add((new Radio('account_creator_entity', $config_array))->setDefaultValue($account_creator_entity ?? 0));

        echo '<h4>'.vars('actions').'</h4>';
        echo '<hr/>';
        $la_req->add((new Radio('kompensationszahlungen', $config_array))->setDefaultValue($kompensationszahlungen ?? 0));

        echo '<h4>'.vars('finance').'</h4>';
        echo '<hr/>';
        $la_req->add((new FormField('kostenstelle_school'))
            ->setDefaultValue($kostenstelle_school ?? '')
            ->setRequired(false)
            ->setValidation(fn ($value) => $text_value_validation($value, 10))
            ->setSize('col-sm-4'));

        $la_req->add((new FormField('founds_school'))
            ->setDefaultValue($founds_school ?? '')
            ->setRequired(false)
            ->setValidation(fn ($value) => $text_value_validation($value, 7))
            ->setSize('col-sm-4'));

        $la_req->transact(vars('submit'), $this->url_lang.$this->file_url);

        return $la_req;
    }
}
