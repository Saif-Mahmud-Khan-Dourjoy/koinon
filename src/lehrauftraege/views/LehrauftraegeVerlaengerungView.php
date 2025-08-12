<?php

namespace koinon\lehrauftraege\views;

use Checkbox;
use mysqli_result;
use PdfFileInput;
use PolyForm;
use TextArea;

readonly class LehrauftraegeVerlaengerungView
{
    public function __construct(private string  $url_lang, private string $file_url, private readonly array $config)
    {
    }

    /**
     * @param array<string, array<string,string|int|array<int, string>>> $request
     * @param array<int|string, scalar|null> $eva
     * @param array<string|int , string|null|int> $vl_type_options
     * @return PolyForm
     */
    public function delete(array $request, array $eva, array $vl_type_options): PolyForm
    {
        $del_gen = new PolyForm();
        echo content(45);
        $del = is_numeric($request['get']['del']) ? $request['get']['del'] : 0;
        $del_gen->initialize($this->url_lang.$this->file_url.'loeschen/'.$del, 'deleted');
        echo '<h2>'.vars('withdraw_ta').'</h2>';
        echo '<p>'.vars('should_extension').' <strong>'.$eva['veranstaltung'].' ('.$vl_type_options[$eva['type']].' - '.$eva['dozent_titel'].' '.$eva['dozent_vorname'].' '.$eva['dozent_name'].')</strong> '.vars('confirm_delete').'</p>';
        $del_gen->transact(vars('delete'), $this->url_lang.$this->file_url);

        return $del_gen;
    }

    /**
     * @param array<int, array<string, string|int|null>> $prop_round
     * @param int $round
     * @param array<int|string, array<string, bool|float|int|string|null>> $la_av
     * @return PolyForm
     */
    public function renew(array $prop_round, int $round, array $la_av): PolyForm
    {
        $la_renew = new PolyForm();
        echo content(45);

        echo '<h2>'.vars('extend_ta_for').': '.$prop_round[$round]['name'].'</h2>';

        echo '<p>'.vars('contact_ta_admin').'</p>';
        $la_renew->initialize($this->url_lang.$this->file_url.'verlaengern/'.$round, 'apply', 'post', 'multipart/form-data');

        echo '<table class="table table-striped">';
        echo '<thead>
                            <tr>
                                <th>' . vars('extend') . '</th>
                                <th>' . vars('veranstaltung') . '</th>
                                <th>' . vars('last_sem_participants') . '</th>
                            </tr>
                          </thead>';
        echo '<tbody>';
        foreach ($la_av as $id => $la) {
            if ($la['extension_active']) {
                $isSelected = !empty($_POST['veranstaltung']) && is_array($_POST['veranstaltung']) && in_array($id, $_POST['veranstaltung']);

                echo '<tr><td>';
                $la_renew->add((new Checkbox("veranstaltung[]", [$id => '']))->setTitle(''));
                //                            ->setValidation(function()use($url_lang,$file_url,$id){
                //                                if(!isset($_POST['veranstaltung']) or empty($_POST['veranstaltung']) or !is_array($_POST['veranstaltung'])){
                //                                    return 1;
                //                                }
                //                                return 0;
                //                            }));
                echo '</td>';
                echo '<td>
                                <p>
                                    <label for="' . $id . '">
                                        ' . $la['dozent_titel'] . ' ' . $la['dozent_vorname'] . ' ' . $la['dozent_name'] . '<br />
                                        ' . $la['veranstaltung'] . '
                                    </label>
                                </p>
                                <b>';
                $la_renew->add((new TextArea('lv_number_' . $id, 1))
                    ->setTitle('LV')
                    ->setDefaultValue(htmlspecialchars((string)$la['tumonlinelv']))
                    ->setSize('col-sm-3')
                    ->setRequired(false)
                    ->setValidation(fn ($f) => $isSelected && (strlen((string) $f) > 20 ? 1 : 0)));

                echo '</b><b>';

                $la_renew->add((new TextArea('mail_' . $id, 1))
                    ->setTitle(vars('tum_email'))
                    ->setDefaultValue($la['dozent_mail'] ?? '')
                    ->setSize('col-sm-8')
                    ->setRequired($isSelected)
                    ->setValidation(function ($mail) use ($la, $isSelected) {
                        if (!$isSelected) {
                            return 0;
                        }
                        if (empty($mail) ||
                            !preg_match("/\A\S{1,193}@((\w{1,10}\.)?tum\.de|mytum\.de)\Z/", (string) $mail) ||
                            strlen((string) $mail) > 200
                        ) {
                            $dozent_full_name = $la['dozent_titel'] . ' ' . $la['dozent_vorname'] . ' ' . $la['dozent_name'];
                            return sprintf(vars('error_tum_email_invalid_ansprechpartner'), vars('additional_data') . ' for ' . $dozent_full_name);
                        }
                        return 0;
                    }));

                echo '</b>';

                $la_renew->input_hidden('besoldet_' . $id, $la['besoldet']);

                if ($la['besoldet'] == 1) {
                    $la_renew->add((new TextArea('finanzierung_' . $id, 5))
                        ->setTitle(vars('finanzierung'))
                        ->setDefaultValue($la['finanzierung'])
                        ->setSize('col-sm-5')
                        ->setRequired($isSelected)
                        ->setHelpText(vars('finanzierung_help'))
                        ->setValidation(fn ($f) => $isSelected && empty($f) ? 1 : 0));
                }

                $la_renew->add((new PdfFileInput('additionaldata_' . $id))
                    ->setHelpText(vars('file_renewal_hlp'))
                    ->setTitle(vars('additional_data'))
                    ->setMandatory(false)
                    ->setRequired(false));

                echo '</td>';
                echo '<td><p>' . vars('num_participants') . '</p>';

                $la_renew->add((new TextArea('teilnehmer_' . $id, 1))
                    ->setTitle(vars('veranstaltung'))
                    ->setSize('col-sm-4')
                    ->setRequired($isSelected)
                    ->setValidation(fn ($f) => $isSelected && empty($f) ? 1 : 0));

                echo '</p><p>';

                $la_renew->add((new TextArea('prueffaelle_' . $id, 1))
                    ->setTitle(vars('examination'))
                    ->setSize('col-sm-4')
                    ->setRequired($isSelected)
                    ->setValidation(fn ($f) => $isSelected && empty($f) ? 1 : 0));

                echo '</p></td></tr>';
            }
        }

        echo '</tbody></table>';
        $la_renew->transact(vars('extend'), $this->url_lang.$this->file_url);
        return $la_renew;
    }


    /**
     * @param array<int|string, bool|float|int|string|null> $rounds
     * @param int $get_round
     * @param mysqli_result $verlaengerung_result
     * @param array<string|int , string|null|int> $vl_type_options
     * @return void
     */
    public function main(array $rounds, int $get_round, mysqli_result $verlaengerung_result, array $vl_type_options): void
    {
        echo '<h2>'.vars('verlaengerungen').'</h2>';
        echo content(45);
        echo '<p><a href="'.$this->url_lang.$this->file_url.'verlaengern/" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('extend_ta').'</a></p>';

        $round_select = new PolyForm();
        $round_select->switch_round($rounds, $get_round);

        echo '<table class="table table-striped">';
        echo '<thead>';
        echo '<tr>
        <th>ID</th>
        <th>' . vars('dozent') . '</th>
        <th>' . vars('art') . '</th>
        <th>' . vars('veranstaltung') . '</th>
        <th>' . vars('dauer') . '</th>
        <th></th></tr>';
        echo '</thead><tbody>';

        while ($eva = $verlaengerung_result->fetch_assoc()) {
            echo '<tr>';
            echo '<td>' . $this->config['school'] . '-VLG-' . $eva['id'] . '</td>';
            echo '<td>' . $eva['dozent_titel'] . ' ' . $eva['dozent_vorname'] . ' ' . $eva['dozent_name'] . '</td>';
            echo '<td>' . $vl_type_options[$eva['type']] . '</td>';
            echo '<td>' . $eva['veranstaltung'] . '</td>';
            echo '<td>' . $eva['dauer_h'] . ' SWS</td>';
            echo '<td>';
            echo '<a href="' . $this->url_lang . $this->file_url . 'loeschen/' . $eva['id'] . '" class="btn btn-danger" role="button"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . '</a>';
            echo '</td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
    }


}
