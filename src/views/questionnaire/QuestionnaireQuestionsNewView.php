<?php

namespace koinon\views\questionnaire;

use koinon\models\common\questionnaire\QuestionnaireGoal;
use koinon\models\common\questionnaire\QuestionnaireObjective;
use PolyForm;
use Select;
use TextArea;

class QuestionnaireQuestionsNewView
{
    public static string $js_objective_choose = '<script>
            function objectivechoose(str) {
                if (str.length===0) {
                    document.getElementById("goal_choose_objective").innerHTML="";
                    return;
                }
                if (window.XMLHttpRequest) {
                    // code for IE7+, Firefox, Chrome, Opera, Safari
                    xmlhttp=new XMLHttpRequest();
                } else { // code for IE6, IE5
                    xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
                }
                xmlhttp.onreadystatechange=function() {
                    if (xmlhttp.readyState===4 && xmlhttp.status===200) {
                        document.getElementById("goal_choose_objective").innerHTML=xmlhttp.responseText;
                    }
                };
                xmlhttp.open("GET","%sChooseObjective/"+str,true);
                xmlhttp.send();
            }
            </script>';

    /**
     * @param string[] $configurations
     * @param QuestionnaireGoal[] $goals
     * @param QuestionnaireGoal|null $current_goal
     * @return PolyForm
     */
    public static function render(array $configurations, array $goals, ?QuestionnaireGoal $current_goal): PolyForm
    {
        $validate_length = function ($data) {
            $min = 20;
            $max = 150;
            if (strlen((string)$data) < $min) {
                return vars('die_frage') . $min . vars('less_than') . $max . vars('zeichen_umf');
            }
            return 0;
        };
        global $config, $base_url, $request;
        $config['js'] .= sprintf(static::$js_objective_choose, $base_url);

        $form = new PolyForm();
        $form->initialize($base_url . 'Fragen/Neu');

        echo content(114);
        echo '<h1>' . vars('add_quandan') . '</h1>';
        $form->add((new TextArea('question'))->setValidation($validate_length));
        $form->add((new TextArea('option0'))->setValidation($validate_length));
        $form->add((new TextArea('option1'))->setValidation($validate_length));
        $form->add((new TextArea('option2'))->setValidation($validate_length));
        $form->add((new TextArea('option3'))->setValidation($validate_length));
        $form->add((new TextArea('option4'))->setValidation($validate_length));
        $form->checkbox('t', $configurations, $request['db']['t'] ?? null);
        $form->add(new Select('goal', array_map(fn (QuestionnaireGoal $goal) => $goal->name, $goals), true, true, 'objectivechoose(this.value)'));

        echo '<div id="goal_choose_objective">';
        if ($current_goal != null) {
            $form->add(new Select('objective', array_map(fn (QuestionnaireObjective $objective) => $objective->name, $current_goal->objectives), true));
        }
        echo '</div>';

        $form->transact(vars('proceed'), $base_url . 'Fragen');
        return $form;
    }
}
