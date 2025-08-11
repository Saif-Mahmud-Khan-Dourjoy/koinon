<?php



namespace koinon\lehrauftraege\views;

use Checkbox;
use mysqli_result;
use PdfFileInput;
use PolyForm;
use TextArea;

readonly class LehrauftraegeVerlaengerungView
{
    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        private string $url_lang,
        private string $file_url,
        private array $config
    ) {}

    /**
     * @param array{db: array{del: int|string}} $request
     * @param array{
     *   veranstaltung: string,
     *   type: int|string,
     *   dozent_titel: string,
     *   dozent_vorname: string,
     *   dozent_name: string
     * } $eva
     * @param array<int|string, string> $vl_type_options
     */
    public function delete(array $request, array $eva, array $vl_type_options): PolyForm
    {
        $del_gen = new PolyForm();

        echo function_exists('content') ? content(45) : '';
        $delId = (string)$request['db']['del'];
        $del_gen->initialize($this->url_lang . $this->file_url . 'loeschen/' . $delId, 'deleted');

        $withdrawTa = function_exists('vars') ? vars('withdraw_ta') : 'Withdraw teaching assignment';
        $shouldExt = function_exists('vars') ? vars('should_extension') : 'Should the extension';
        $confirmDel = function_exists('vars') ? vars('confirm_delete') : 'be deleted?';
        $deleteLbl = function_exists('vars') ? vars('delete') : 'Delete';

        echo '<h2>' . $withdrawTa . '</h2>';

        $typeLabel = $vl_type_options[$eva['type']] ?? (string)$eva['type'];
        $title = $eva['veranstaltung'] . ' (' . $typeLabel . ' - ' .
            $eva['dozent_titel'] . ' ' . $eva['dozent_vorname'] . ' ' . $eva['dozent_name'] . ')';

        echo '<p>' . $shouldExt . ' <strong>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</strong> ' . $confirmDel . '</p>';

        $del_gen->transact($deleteLbl, $this->url_lang . $this->file_url);

        return $del_gen;
    }

    /**
     * @param array<int|string, array{name: string}> $prop_round
     * @param int|string $round
     * @param array<int|string, array{
     *   extention_active: int|bool,
     *   dozent_titel: string,
     *   dozent_vorname: string,
     *   dozent_name: string,
     *   veranstaltung: string,
     *   tumonlinelv?: string,
     *   dozent_mail?: string,
     *   besoldet: int,
     *   finanzierung?: string
     * }> $la_av
     */
    public function renew(array $prop_round, int|string $round, array $la_av): PolyForm
    {
        $la_renew = new PolyForm();

        echo function_exists('content') ? content(45) : '';

        $extendTaFor = function_exists('vars') ? vars('extend_ta_for') : 'Extend teaching assignment for';
        $contactTaAdmin = function_exists('vars') ? vars('contact_ta_admin') : 'If needed, contact the TA admin.';
        $extendLbl = function_exists('vars') ? vars('extend') : 'Extend';
        $lvTitle = 'LV';
        $tumEmailLbl = function_exists('vars') ? vars('tum_email') : 'TUM email';
        $finanzLbl = function_exists('vars') ? vars('finanzierung') : 'Financing';
        $finanzHelp = function_exists('vars') ? vars('finanzierung_help') : '';
        $fileRenewalHlp = function_exists('vars') ? vars('file_renewal_hlp') : '';
        $addDataLbl = function_exists('vars') ? vars('additional_data') : 'Additional data';
        $numParticipantsLbl = function_exists('vars') ? vars('num_participants') : 'Number of participants';
        $veranstaltungLbl = function_exists('vars') ? vars('veranstaltung') : 'Course';
        $examinationLbl = function_exists('vars') ? vars('examination') : 'Examination';
        $tumEmailInvalidMsg = function_exists('vars') ? vars('error_tum_email_invalid_ansprechpartner') : '%s invalid.';
        $tumEmailForLbl = function_exists('vars') ? vars('additional_data') : 'Additional data';

        $roundName = $prop_round[$round]['name'] ?? (string)$round;
        echo '<h2>' . $extendTaFor . ': ' . htmlspecialchars($roundName, ENT_QUOTES, 'UTF-8') . '</h2>';
        echo '<p>' . $contactTaAdmin . '</p>';

        $la_renew->initialize($this->url_lang . $this->file_url . 'verlaengern/' . (string)$round, 'apply', 'post', 'multipart/form-data');

        echo '<table class="table table-striped">';
        echo '<thead>
                <tr>
                    <th>' . $extendLbl . '</th>
                    <th>' . $veranstaltungLbl . '</th>
                    <th>' . (function_exists('vars') ? vars('last_sem_participants') : 'Last semester participants') . '</th>
                </tr>
              </thead>';
        echo '<tbody>';

        foreach ($la_av as $id => $la) {
            if (!empty($la['extention_active'])) {
                $selectedIds = [];
                if (isset($_POST['veranstaltung']) && is_array($_POST['veranstaltung'])) {
                    // Normalize to strings for strict in_array
                    $selectedIds = array_map(static fn($v) => (string)$v, $_POST['veranstaltung']);
                }
                $isSelected = in_array((string)$id, $selectedIds, true);

                echo '<tr><td>';
                $la_renew->add((new Checkbox('veranstaltung[]', [(string)$id => '']))->setTitle(''));
                echo '</td>';

                echo '<td><p><label for="' . htmlspecialchars((string)$id, ENT_QUOTES, 'UTF-8') . '">'
                    . htmlspecialchars($la['dozent_titel'] . ' ' . $la['dozent_vorname'] . ' ' . $la['dozent_name'], ENT_QUOTES, 'UTF-8')
                    . '<br />'
                    . htmlspecialchars($la['veranstaltung'], ENT_QUOTES, 'UTF-8')
                    . '</label></p><b>';

                $la_renew->add(
                    (new TextArea('lv_number_' . $id, 1))
                        ->setTitle($lvTitle)
                        ->setDefaultValue(htmlspecialchars((string)($la['tumonlinelv'] ?? ''), ENT_QUOTES, 'UTF-8'))
                        ->setSize('col-sm-3')
                        ->setRequired(false)
                        ->setValidation(static fn($f) => $isSelected && (strlen((string)$f) > 20 ? 1 : 0))
                );

                echo '</b><b>';

                $la_renew->add(
                    (new TextArea('mail_' . $id, 1))
                        ->setTitle($tumEmailLbl)
                        ->setDefaultValue($la['dozent_mail'] ?? '')
                        ->setSize('col-sm-8')
                        ->setRequired($isSelected)
                        ->setValidation(static function ($mail) use ($la, $isSelected, $tumEmailInvalidMsg, $tumEmailForLbl) {
                            if (!$isSelected) {
                                return 0;
                            }
                            if (
                                empty($mail) ||
                                !preg_match("/\A\S{1,193}@((\w{1,10}\.)?tum\.de|mytum\.de)\Z/", (string)$mail) ||
                                strlen((string)$mail) > 200
                            ) {
                                $dozent_full_name = $la['dozent_titel'] . ' ' . $la['dozent_vorname'] . ' ' . $la['dozent_name'];
                                return sprintf($tumEmailInvalidMsg, $tumEmailForLbl . ' for ' . $dozent_full_name);
                            }
                            return 0;
                        })
                );

                echo '</b>';

                $la_renew->input_hidden('besoldet_' . $id, (string)$la['besoldet']);

                if ((int)$la['besoldet'] === 1) {
                    $la_renew->add(
                        (new TextArea('finanzierung_' . $id, 5))
                            ->setTitle($finanzLbl)
                            ->setDefaultValue($la['finanzierung'] ?? '')
                            ->setSize('col-sm-5')
                            ->setRequired($isSelected)
                            ->setHelpText($finanzHelp)
                            ->setValidation(static fn($f) => $isSelected && empty($f) ? 1 : 0)
                    );
                }

                $la_renew->add(
                    (new PdfFileInput('additionaldata_' . $id))
                        ->setHelpText($fileRenewalHlp)
                        ->setTitle($addDataLbl)
                        ->setMandatory(false)
                        ->setRequired(false)
                );

                echo '</td>';

                echo '<td><p>' . $numParticipantsLbl . '</p>';

                $la_renew->add(
                    (new TextArea('teilnehmer_' . $id, 1))
                        ->setTitle($veranstaltungLbl)
                        ->setSize('col-sm-4')
                        ->setRequired($isSelected)
                        ->setValidation(static fn($f) => $isSelected && empty($f) ? 1 : 0)
                );

                echo '</p><p>';

                $la_renew->add(
                    (new TextArea('prueffaelle_' . $id, 1))
                        ->setTitle($examinationLbl)
                        ->setSize('col-sm-4')
                        ->setRequired($isSelected)
                        ->setValidation(static fn($f) => $isSelected && empty($f) ? 1 : 0)
                );

                echo '</p></td></tr>';
            }
        }

        echo '</tbody></table>';
        $la_renew->transact($extendLbl, $this->url_lang . $this->file_url);
        return $la_renew;
    }

    /**
     * @param array<int|string, array{name: string}> $rounds
     * @param array<int|string, mixed> $evaround
     * @param array<int|string, string> $vl_type_options
     */
    public function main(
        array $rounds,
        int $get_round,
        array $evaround,
        mysqli_result $verlaengerung_result,
        array $vl_type_options
    ): void {
        echo function_exists('content') ? content(45) : '';

        $extendTa = function_exists('vars') ? vars('extend_ta') : 'Extend teaching assignment';
        echo '<p><a href="' . $this->url_lang . $this->file_url . 'verlaengern/" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . $extendTa . '</a></p>';

        // Assuming PolyForm::switch_round exists in your framework
        $round_select = new PolyForm();
        $round_select->switch_round($rounds, $get_round);

        echo '<table class="table table-striped">';
        echo '<thead>';
        echo '<tr>
                <th>ID</th>
                <th>' . (function_exists('vars') ? vars('dozent') : 'Lecturer') . '</th>
                <th>' . (function_exists('vars') ? vars('art') : 'Type') . '</th>
                <th>' . (function_exists('vars') ? vars('veranstaltung') : 'Course') . '</th>
                <th>' . (function_exists('vars') ? vars('dauer') : 'Duration') . '</th>
                <th></th>
              </tr>';
        echo '</thead><tbody>';

        while ($eva = $verlaengerung_result->fetch_assoc()) {
            $id = (string)$eva['id'];
            $rowId = htmlspecialchars($this->config['school'] . '-VLG-' . $id, ENT_QUOTES, 'UTF-8');
            $lecturer = htmlspecialchars($eva['dozent_titel'] . ' ' . $eva['dozent_vorname'] . ' ' . $eva['dozent_name'], ENT_QUOTES, 'UTF-8');
            $type = htmlspecialchars($vl_type_options[$eva['type']] ?? (string)$eva['type'], ENT_QUOTES, 'UTF-8');
            $course = htmlspecialchars((string)$eva['veranstaltung'], ENT_QUOTES, 'UTF-8');
            $duration = htmlspecialchars((string)$eva['dauer_h'], ENT_QUOTES, 'UTF-8');

            echo '<tr>';
            echo '<td>' . $rowId . '</td>';
            echo '<td>' . $lecturer . '</td>';
            echo '<td>' . $type . '</td>';
            echo '<td>' . $course . '</td>';
            echo '<td>' . $duration . ' SWS</td>';
            echo '<td>';
            echo '<a href="' . $this->url_lang . $this->file_url . 'loeschen/' . $id . '" class="btn btn-danger" role="button"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . (function_exists('vars') ? vars('delete') : 'Delete') . '</a>';
            echo '</td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
    }
}