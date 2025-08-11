<?php

namespace App\thesis\views;

use App\models\thesis\ThesisOverviewStatus;
use DateMalformedStringException;
use DateTime;
use Form;
use mysqli;
use InputValidation;
use PdfFileInput;
use Radio;
use Select;
use Checkbox;
use Thesis;
use PolyForm;
use FormField;
use TextArea;

class ThesisStudentView
{
    /**
     * @var array<string, mixed>
     */
    private array $study_type_select;

    /**
     * @param array<string, mixed> $study_type_select
     * @return void
     */
    public function setStudyTypeSelect(array $study_type_select): void
    {
        $this->study_type_select = $study_type_select;
    }

    /**
     * @var array<int, string>
     */
    private readonly array $ab_status;

    /**
     * @return array<string, mixed>
     */
    public function getStudyTypeSelect(): array
    {
        return $this->study_type_select;
    }

    /**
     * @return array<int, string>
     */
    public function getAbStatus(): array
    {
        return $this->ab_status;
    }
    public function __construct(private readonly string $url_lang, private readonly string $file_url)
    {
        $this->ab_status = [-2 => vars('thesis_status_returned'), -1 => vars('zulassung_nicht'), 0 => vars('gemeldet_confstu'), 1 => vars('gemeldet_varaussetzung'), 2 => vars('zulassungsvoraussetzungen_gep'), 3 => vars('bewertet'), 4 => vars('online_eintragen')];

    }

    /**
     * @param array<string, mixed> $request The request array containing GET/POST data
     * @param Thesis $thesis The thesis object
     * @param array<int, mixed> $ab_type_duration Array containing duration data for thesis types
     * @param array<int, string> $ab_duration_unit Array containing duration units for thesis types
     * @return PolyForm The rendered form object
     */
    public function renderStudentRuckgabe($request, $thesis, $ab_type_duration, $ab_duration_unit): PolyForm
    {
        $confirm_array = [1 => vars('confirm_return_thesis')];
        $comment_validation = fn ($value) => (strlen((string)$value) < 20) ? vars('more_than_20_chars') : 0;
        $checkbox_validation = fn ($value) => ($value != '1') ? vars('enter_valid_data') : 0;
        $mini_yes_no_form = new PolyForm();

        echo content(142);
        echo '<table class="table table-bordered">'.

            '<tr><td>'.vars('lehrstuhl').'</td><td>'.$thesis->printChair().'</td></tr>'.
            '<tr><td>'.vars('betreuer').'</td><td>'.$thesis->printSupervisor().'</td></tr>'.
            '<tr><td>'.vars('title').'</td><td>'.htmlspecialchars_decode((string) $thesis->printTitle()).'</td></tr>'.
            '<tr><td>'.vars('abgabe').'</td><td>'.$thesis->printDeliveryDate($ab_type_duration, $ab_duration_unit).'</td></tr>'.
            '<tr><td>'.vars('return_possible_until').'</td><td>'.$thesis->printReturnDate($ab_type_duration, $ab_duration_unit).'</td></tr>'.
            '</table>';

        $mini_yes_no_form->initialize($this->url_lang . $this->file_url . 'rueckgabe/'.$request['get']['rueckgabe'].'/', 'submit');
        $mini_yes_no_form->add((new TextArea('comment'))->setValidation($comment_validation)->setRequired());
        $mini_yes_no_form->add((new Checkbox('confirm', $confirm_array))->setValidation($checkbox_validation)->setRequired());
        $mini_yes_no_form->transact(vars('return_thesis'), $this->url_lang . $this->file_url);

        return $mini_yes_no_form;
    }

    /**
     * @param Form $form The form object
     * @param array<string, mixed> $data Student and thesis data
     * @param array<string, mixed> $repair Form validation repair data
     * @param array<int, mixed> $ab_type_duration Array containing duration data for thesis types
     * @param array<int, string> $ab_duration_unit Array containing duration units for thesis types
     * @return void
     * @throws DateMalformedStringException
     */
    public function renderExtension(Form $form, array $data, array $repair, array $ab_type_duration, array $ab_duration_unit): void
    {
        global $url_ftp, $request;
        $verlaengerung_typ = [1 => vars('sickness'), 2 => vars('other')];
        $date_beginn = new DateTime($data['date_beginn']);
        $date_now = new DateTime();
        $date_end = $data['date_end'] ? new DateTime($data['date_end']) : modify_date_regulations($date_beginn, $ab_type_duration[$data['type']], $ab_duration_unit[$data['type']]);

        require_once($url_ftp . 'templates/top.php');
        $form->initialize($this->url_lang . $this->file_url . 'Verlaengerung/' . $request['db']['verlaengerung'], 'do', 'post', 'multipart/form-data');
        echo '<h1>' . vars('bearbeitungzeit_verl') . '</h1>';
        echo '<p>' . vars('justify_proc') . '</p>';
        $form->input_fixed('title_temp', htmlspecialchars_decode((string)$data['title_temp']));
        $form->input_fixed('name', $data['lastname'] . ', ' . $data['firstname']);
        $form->input_fixed(vars('matrikel'), $data['matrikel']);
        $form->input_fixed('date_beginn', $date_beginn->format('d.m.Y'));
        $form->input_fixed('date_abgabe', $date_end->format('d.m.Y'));
        $form->radio('verlaengerung_typ', $verlaengerung_typ, $request['post']['verlaengerung_typ'], $repair['verlaengerung_typ']);
        $form->textarea('verlaengerung_begruendung', $request['post']['verlaengerung_begruendung'], $repair['verlaengerung_begruendung'], null, 10);

        echo '
            <div id="sickness-message" style="display:none; margin-top: 5px; margin-bottom: 20px; padding: 12px; border-radius: 4px; background-color: #e7f3fe; border: 1px solid #b3d7ff; color: #0c5464; font-weight: bold;">
        ' . vars('sickness_attest_hint') . '
        </div>
        ';

        $form->file('attest', '(PDF), ' . vars('if_necessary'), $repair['attest'], null, 'application/pdf');
        $form->input('verlaengerung_req', $request['post']['verlaengerung_req'], $repair['verlaengerung_req'], null, 'Wochen');
        $form->transact(vars('verl_bean'), $this->url_lang . $this->file_url);

        echo "
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                // Find all radio buttons with the name 'verlaengerung_typ'
                const reasonRadios = document.querySelectorAll('input[name=\"verlaengerung_typ\"]');
                const sicknessMessage = document.getElementById('sickness-message');
    
                function checkReason() {
                    // Find the currently selected radio button
                    const selectedRadio = document.querySelector('input[name=\"verlaengerung_typ\"]:checked');
                    
                    // If a radio is selected and its value is '1' (for Sickness)
                    if (selectedRadio && selectedRadio.value === '1') {
                        sicknessMessage.style.display = 'block'; // Show the message
                    } else {
                        sicknessMessage.style.display = 'none'; // Hide the message
                    }
                }
                // Add a 'change' event listener to each radio button
                reasonRadios.forEach(function(radio) {
                    radio.addEventListener('change', checkReason);
                });
    
                // Run the check once on page load in case the form is re-displayed with a value already selected
                checkReason();
            });
        </script>
    ";

        require_once($url_ftp . 'templates/bottom.php');
    }

    /**
     * @param PolyForm $add_ab2 The form object
     * @param array<string, mixed> $stud_ab Student thesis data
     * @param array<int, string> $ab_type_def Thesis type definitions
     * @param array<int, bool> $sperrvermerk Confidentiality notice settings
     * @param array<int, string> $yesno Yes/No option arrays
     * @param array<int, string> $yesno_options Yes/No form options
     * @return PolyForm The rendered form object
     */
    public function renderStudentApprove(PolyForm $add_ab2, $stud_ab, $ab_type_def, $sperrvermerk, $yesno, $yesno_options): PolyForm
    {
        global $request;
        echo content(132);

        echo '<h2>'.vars('absch_best').'</h2>';

        $add_ab2->initialize($this->url_lang . $this->file_url . 'Student-approve/' . $stud_ab['id'], 'submit');

        echo '<h3>'.vars('stu_data').'</h3>';
        $add_ab2->input_fixed(vars('lastname'), $stud_ab['lastname']);
        $add_ab2->input_fixed(vars('firstname'), $stud_ab['firstname']);
        $add_ab2->input_fixed(vars('matrikel'), $stud_ab['matrikel']);

        echo '<h3>'.vars('thesis').'</h3>';
        $add_ab2->input_fixed(vars('type'), $ab_type_def[$stud_ab['type']]);
        $add_ab2->input_fixed(vars('title_temp'), htmlspecialchars_decode((string) $stud_ab['title_temp']));
        $add_ab2->input_fixed(vars('betreuer_arbeit'), $stud_ab['betreuer_name']);

        echo '<h3>'.vars('organiz').'</h3>';
        $date_beginn = new DateTime($stud_ab['date_beginn']);
        $add_ab2->input_fixed(vars('date_beginn'), $date_beginn->format('d.m.Y'));

        if ($sperrvermerk[$stud_ab['type']]) {
            echo '<h3>' . vars('sperrvermerk') . '</h3>';
            echo content(97);
            $add_ab2->input_fixed(vars('sperrvermerk'), $yesno[$stud_ab['sperrvermerk']]);
        }

        echo '<h3>'.vars('decla_consent').'</h3>';
        echo '<p>'.vars('ab_declaration_agreement').'</p>';
        $validateYesNoSelection = fn ($value) => !isset($yesno_options[$value]) ? vars('enter_valid_data') : 0;

        $add_ab2->add((new Radio('absolventenfeier', $yesno_options))->setDefaultValue($request['post']['absolventenfeier'])->setRequired(true)->setValidation($validateYesNoSelection));
        $add_ab2->add((new Radio('einstieg_beruf', $yesno_options))->setDefaultValue($request['post']['einstieg_beruf'])->setRequired(true)->setValidation($validateYesNoSelection));

        if ($stud_ab['ft_ranking_cond'] == 1) {
            $add_ab2->add((new Radio('ft_ranking', $yesno_options))->setDefaultValue($request['post']['ft_ranking'])->setRequired(true)->setValidation($validateYesNoSelection));
        }
        echo content(95);
        $add_ab2->transact(vars('confirm'), $this->url_lang . $this->file_url);

        return $add_ab2;

    }

    /**

     * @param array<int, array<string, mixed>> $student_theses Array of student thesis data
     * @param array<int, string> $ab_type_def Thesis type definitions
     * @param array<int, mixed> $ab_type_duration Array containing duration data for thesis types
     * @param array<int, string> $ab_duration_unit Array containing duration units for thesis types
     * @param array<int, string> $yesno Yes/No option arrays
     * @param array<int, bool> $graded_presentation Graded presentation settings
     * @param array<int, string> $ab_status Thesis status definitions
     * @param array<int, bool> $ab_central_upload Central upload settings
     * @return void
     */

    public function renderStudentOverview(array $student_theses, $ab_type_def, $ab_type_duration, $ab_duration_unit, $yesno, $graded_presentation, $ab_status, $ab_central_upload): void
    {
        echo content(132);

        if (count($student_theses)) {
            foreach ($student_theses as $ab) {
                $thesis = new Thesis($ab);
                $return_date = new DateTime($thesis->printReturnDate($ab_type_duration, $ab_duration_unit));
                $return_date->setTime(23, 59, 59);
                $today = (new DateTime());
                $adjusted_due_date = empty($ab['verlaengerung_final']) ? new DateTime($ab['date_end']) : new DateTime($ab['verlaengerung_final']);
                $adjusted_due_date->setTime(23, 59, 59);
                $deadline_plus_2 = $adjusted_due_date->modify('+2 hours');
                $deadline_plus_2->format('d.m.Y');
                $submission_date = empty($ab['date_abgabe']) ? new DateTime($ab['date_end']) : new DateTime($ab['date_abgabe']);

                echo '<div class="card">';
                echo '<div class="card-body">';
                echo '<h2 class="card-title">' . htmlspecialchars_decode((string) $thesis->printTitle()) . '</h2>';
                echo '<h3 class="card-subtitle mb-2 text-muted">' . $thesis->printType($ab_type_def) . '</h3>';
                echo '<p class="card-text">';
                echo '<table class="table">';
                echo '<tr><td>'.vars('chair').'</td>';
                echo '<td>'.
                    ($ab['status'] < 3 ? htmlspecialchars_decode((string) $ab['shortname']).'<br>' : '') .
                    ($ab['status'] < 3 ? $thesis->printSupervisor() : $thesis->printExaminer()) . '</td></tr>';
                echo '<tr><td>'.vars('date_beginn').'</td><td>' . $thesis->printBegin() . '</td></tr>';
                echo '<tr><td>'.vars('abgabe').'</td><td>' . $thesis->printDeliveryDate($ab_type_duration, $ab_duration_unit). '</td></tr>';
                echo '<tr><td>'.vars('return_possible_until').'</td><td>' . $thesis->printReturnDate($ab_type_duration, $ab_duration_unit) . '</td></tr>';
                echo '<tr><td>'.vars('accepted').'</td><td>' . $yesno[$ab['student_approved']] . '</td></tr>';
                if ($ab['status'] > 2) {
                    echo '<tr><th>' . vars('grade') . '</th><td>' . (($ab['grade'] > 0) ? $ab['grade'] : grade($ab['grade_tumonline'])) . '</td></tr>';
                    if ($graded_presentation[$ab['type']]) {
                        echo '<tr><th>' . vars('grade_presentation') . '</th><td>' . (($ab['grade_presentation'] > 0) ? $ab['grade_presentation'] : grade($ab['grade_presentation_tumonline'])) . '</td></tr>';
                    }
                }
                echo '<tr><td>'.vars('status').'</td><td>';
                $status_string = $thesis->printStatus($ab_status);
                if ($ab['verlaengerung_req'] > 0) {
                    $status_string .= ','. vars('extension_requested');
                }
                if ($today > $return_date) {
                    $status_string .=  '<br><b style="color:red;">' .vars('thesis_return_date_exceeded').'</b>';
                }
                if ($today > $deadline_plus_2) {
                    $status_string .= '<br><b style="color:red;">' . vars('upload_exceed_date') .'</b>';
                }
                echo $status_string;

                echo '</td></tr>';
                echo '<tr><td>'.vars('aktion').'</td><td>';
                if ($ab['status'] < 3 && $ab['student_approved'] == 0) {
                    echo '<p><a href="' . $this->url_lang . $this->file_url . 'Student-approve/' . $ab['id'] . '" class="btn btn-primary">' . vars('approve') . '</a></p>';
                } elseif ($ab['status'] < 3) {

                    if (!$ab['return_topic_requested'] and $today <= $return_date) {
                        echo '<p><a href="' . $this->url_lang . $this->file_url . 'rueckgabe/' . $ab['id'] . '" class="btn btn-primary">' . vars('return_thesis') . '</a></p>';
                    }
                    if ($ab['status'] >= 2) {
                        if ($ab_central_upload[$ab['type']] and $today <= $deadline_plus_2) {
                            echo '<p><a href="' . $this->url_lang . $this->file_url . 'upload_thesis/' . $ab['id'] . '" class="btn btn-primary">'. vars('upload_thesis') .'</a></p>';
                        }
                        if (($ab['verlaengerung_req'] === null or $ab['verlaengerung_req'] == 0) && $ab['status'] == 2) {
                            echo '<p><a href="' . $this->url_lang . $this->file_url . 'Verlaengerung/' . $ab['id'] . '" class="btn btn-primary">' . vars('bearbeit_verl') . '</a></p>';
                        }
                    }
                } else {
                    echo '-';
                }
                echo '</td></tr>';
                echo '</table>';
                echo '</p></div></div>';
            }
        } else {
            echo '<strong>'.vars('keine_arbeit').'</strong>';
        }
    }

    /**

     * @param PolyForm $myfupform The upload form object
     * @param array<string, mixed> $thesis_db Thesis database data
     * @param int $version Upload version number
     * @param Thesis $thesis The thesis object
     * @param array<int, mixed> $ab_type_duration Array containing duration data for thesis types
     * @param array<int, string> $ab_duration_unit Array containing duration units for thesis types
     * @param callable $link_validation Link validation function
     * @return PolyForm The rendered form object
     */
    public function renderThesisUploadTable(PolyForm $myfupform, $thesis_db, $version, $thesis, $ab_type_duration, $ab_duration_unit, $link_validation): PolyForm
    {
        global $request;

        $myfupform->initialize($this->url_lang . $this->file_url . 'upload_thesis/' . $request['get']['upload_thesis'], myEncType: 'multipart/form-data');

        echo '<h1>'.vars('upload_thesis').'</h1>';
        echo '<p>'.vars('upload_thesis_disclaimer').'</p>';

        echo '<table class="table table-bordered">' ;
        echo  '<tr><td>' . vars('lehrstuhl') . '</td><td>' . $thesis->printChair() . '</td></tr>' ;
        echo  '<tr><td>' . vars('betreuer') . '</td><td>' . $thesis->printSupervisor() . '</td></tr>' ;
        echo  '<tr><td>' . vars('examiner') . '</td><td>' . $thesis->printExaminer() . '</td></tr>' ;
        echo '<tr><td>' . vars('title') . '</td><td>' . htmlspecialchars_decode((string) $thesis->printTitle()) . '</td></tr>' ;
        echo  '<tr><td>' . vars('date_due') . '</td><td>' . $thesis->printDeliveryDate($ab_type_duration, $ab_duration_unit) . '</td></tr>';
        if ($version == 1) {
            echo  '<tr><td>' . vars('final_upload') . '</td><td>' .  date('d.m.Y ', $thesis_db['last_upload']). '</td></tr>';
        }
        if ($thesis_db['last_upload'] > 0) {
            echo '<div class="col-sm-3"><a href="' . $this->url_lang . $this->file_url . 'download_thesis/' . $thesis_db['id'] . '" class="btn btn-primary">'.vars('thesis_download').'</a></div>';
            #echo '<div><a href="' . $url_lang . $file_url . '" class="btn btn-secondary">'.vars('back').'</a></div>';
            echo '<div class="col-sm-8">'.vars('thesis_last_mod') . date('d.m.Y H:i', $thesis_db['last_upload']).'</div>';
        }
        echo '</table><br>';

        if ($version < 1) {
            $myfupform->add((new PdfFileInput('myfile'))->setHelpText(vars("thesis_file_info"))->setCheckJavaScript(false));
            $myfupform->add((new FormField('sync_n_share'))->setRequired(false)->setValidation($link_validation));
            echo vars('plagiarism_declaration');
            echo '<p>';
            $myfupform->transact(vars('confirm'), $this->url_lang . $this->file_url);
        } else {
            echo '<div class="col-sm-3"><a href="' . $this->url_lang . $this->file_url  . '" class="btn btn-secondary">'.vars('back').'</a></div>';
        }

        return $myfupform;
    }

    /**

     * @param array<string, mixed> $request The request array containing GET/POST data
     * @return PolyForm The rendered form object
     */
    public function renderThesisFinalConfirm($request)
    {
        $form = new PolyForm();
        $form->initialize($this->url_lang . $this->file_url . 'confirm_final/' . $request['get']['confirm_final']);

        echo vars('final_upload_disclaimer');
        $form->transact(vars('mark_upload_final'), button_alt: 'cancel_upload', button_alt_vars: vars('upload_not_final'));

        return $form;
    }
}
