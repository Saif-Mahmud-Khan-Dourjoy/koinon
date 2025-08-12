<?php

namespace koinon\lehrauftraege\views;

use koinon\lehrauftraege\enums\LaVlArt;
use koinon\lehrauftraege\enums\LaVlTypes;
use PolyForm;
use Select;

class LehrauftraegeExportView
{
    public function __construct(private readonly string $url_ftp, private readonly string $url_lang, private readonly string $file_url, private readonly string $url) {}
    public function renderMainMenu(): void
    {
        //et = export type
        require_once($this->url_ftp . 'templates/top.php');
        echo function_exists('content') ? content(25) : '';
        echo '<h3>' . vars('pls_select') . '</h3>';
        echo '<div class="row" style="display: flex; flex-direction: column; width:35%; gap: 1em;" >';
        echo '<a class="btn btn-primary"  href="' . $this->url_lang . $this->file_url . '?et=1&">' . vars('export_la_all') . '</a>';
        echo '<a class="btn btn-primary"  href="' . $this->url_lang . $this->file_url . '?et=2&">' . vars('export_la_new') . '</a>';
        echo '<a class="btn btn-primary"  href="' . $this->url_lang . $this->file_url . '?et=3&">' . vars('export_la_renewal') . '</a>';
        echo '<a class="btn btn-primary"  href="' . $this->url_lang . $this->file_url . '?et=4&">' . vars('export_la_docs') . '</a>';
        echo '</div>';

        require_once($this->url_ftp . 'templates/bottom.php');
    }

    /**
     * Render the “Excel export” form header and options.
     *
     * @param array<int|string, string> $round_la   Options for “new LA” rounds
     * @param array<int|string, string> $round_all  Options for “all LA” rounds
     * @param array<int|string, string> $round      Options for “renewal” rounds
     */
    public function renderExcelExport(
        int $export_type,
        array $round_la,
        array $round_all,
        array $round,
        string $et
    ): PolyForm {
        $form = new PolyForm();
        $form->initialize($this->url_lang . $this->file_url . '?' . $et, 'init_export');
        //export in excel for all, new, renewal LA
        echo content(25);
        switch ($export_type) {
            case 1:
                echo content(26);
                $file_type = 'all'; // for form below
                break; //all
            case 2:
                echo content(30);
                $file_type = 'new';
                break; //new
            case 3:
                echo content(27);
                $file_type = 'renewal';
                break; //renewal
        }

        $common_fields = ['Round', 'Status', 'Lehrstuhl', 'Department', 'Anrede', 'Titel', 'Vorname', 'Nachname', 'Email', 'Vorlesung', 'Studiengang', 'LV-Art', 'LV-Typ', 'Dauer',  'Fachsemester', 'Semester', 'Besoldung', 'Finanzierung', 'Antragsteller', 'Antragsteller Mail', 'Blockveranstaltung', 'Modul Nummer', 'LV Nummer',  'TUM Lehrerfahrung'];
        if ($export_type == 3 or $export_type == 1) { //renewal
            $common_fields[] = 'Teilnehmer';
            $common_fields[] = 'Prüffälle';
        }
        /* SWITCH ANTRAGSRUNDE */
        // echo '<div style="display: flex; align-items: center; justify-content: center; padding: 10px; gap:10px;">';
        // echo '<label for="r" class="control-label"">'.vars('display_round').':</label>';
        if ($export_type == '2') {
            $roundOptions = $round_la; //$this->printSelect($round_la, 'r', 'r', 3, vars('all_rounds'));
        } elseif ($export_type == '1') {
            $roundOptions = $round_all; // $this->printSelect($round_all, 'r', 'r', 3, vars('all_rounds'));
        } else {
            $roundOptions = $round; //$this->printSelect($round, 'r', 'r', 3, vars('all_rounds'));
        }
        echo '<div class="w-75 m-auto mt-3">';
        $form->add((new Select('r', $roundOptions))->setTitle(vars('display_round')));
        echo '</div>';
        //columns in excel
        echo content(29);
        echo '<div class="btn btn-primary" type="default" style="width:4%" id="toggle-fields">
                        <span id="check-icon" class="glyphicon glyphicon-unchecked" aria-hidden="true"></span>
              </div>';
        echo '<div class="mb-3" style="display: flex; flex-wrap: wrap;" id="fields-container">';
        foreach ($common_fields as $field) {
            echo '<div class="form-check" style="flex: 0 0 20%; align-self: center; margin-top: auto">
                    <input name="fields[]" type="checkbox" id="' . $field . '" class="form-check-input" checked value="' . $field . '">
                    <label class="form-check-label" style="cursor:pointer;" for="' . $field . '">' . $field . '</label>
                  </div>';
        }
        echo '</div>';
        $form->input_hidden('init_export', true);
        $form->input_hidden('file_type', $file_type);
        $form->input_hidden('export_fields', "");
        $this->addJS();
        $form->transact(vars('export'), $this->url_lang . $this->file_url, vars('back'));
        return $form;
    }
    public function renderFilterPanel(array $round, array $la_types, array $department, array $lst_short, array $besoldet): void
    {
        require_once($this->url_ftp . 'templates/top.php');
        echo content(25);
        echo content(28);
        $this->addJS();
        echo '<div style="display: flex; align-items: center; justify-content: center; padding: 10px; gap:10px;">';
        echo '<label for="r" class="control-label"">' . vars('display_round') . ':</label>';
        $this->printSelect($round, 'r', 'r', 3, vars('all_rounds'), 'select_searchable');
        echo '</div>';

        echo '<div class="card my-3 px-0">';
        echo '<div class="card-header">Filter</div>';
        echo '<div class="card-body">';
        echo '<div class="row">';
        $this->printSelect($la_types, 'la_type', 'la_type', 4);
        $this->printSelect($department, 'department_id', 'department_id', 4, null, 'select_searchable');
        $this->printSelect($lst_short, 'lehrstuhl_id', 'lehrstuhl_id', 4, null, 'select_searchable');
        echo '</div>';
        echo '<div class="row" style="margin-top: 15px;">';
        $this->printSelect(LaVlTypes::options(), 'vl_type_id', 'vl_type_id', 4);
        $this->printSelect(LaVlArt::options(), 'vl_art_id', 'vl_art_id', 4);
        $this->printSelect($besoldet, 'besoldet_id', 'besoldet_id', 4);
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }
    public function renderDocsTable(string $la_type, array $table_data): void
    {
        echo '<table class="table table-striped">';
        echo '<br>';
        echo '<thead><tr><th>#</th><th>' . vars('veranstaltung') . '</th><th>' . vars('dozent') . '</th>';
        if ($la_type == 'Renewal') {
            echo '<th>' . vars('personalbogen') . '</th><th>' . vars('addtional_data') . '</th>';
        } else {
            echo '<th>' . vars('all_data') . '</th>';
        }
        echo '<th>SWS</th><th>' . vars('participant') . '</th></tr></thead>';
        echo '<tbody>';
        if ($table_data) {
            foreach ($table_data as $key => $data) {
                echo '<tr>';
                echo '<td>' . $data['official_id_short'] . '</td>';
                echo '<td><a href="' . $this->url_lang . 'Lehrauftraege/Verwaltung/Uebersicht/?details=' . $key . '">' . $data['veranstaltung'] . '</a></td>';
                echo '<td>' . htmlspecialchars((string) $data['titel']) . ' ' . htmlspecialchars((string) $data['vorname']) . ' ' . htmlspecialchars((string) $data['nachname']) . '</td>';
                if ($la_type == 'Renewal') {
                    echo '<td><a href="' . $this->url_lang . 'Download/LA-renewal/?la_id=' . $data['official_id_short'] . '&dl=personal">Download</a></td>';
                    if (!empty($data['additional_data'])) {
                        echo '<td><a href="' . $this->url_lang . 'Download/LA-renewal/?la_id=' . $data['official_id_short'] . '&dl=additional">Download</a></td>';
                    } else {
                        echo '<td>' . vars('no_data') . '</td>';
                    }
                } else {
                    //echo '<td></td>';
                    echo '<td><a href="' . $this->url_lang . 'Download/LA/?la_id=' . $data['official_id_short'] . '&file=all_files">Download all data</a></td>';
                }

                echo '<td>' . $data['dauer_h'] . '</td>';
                echo '<td>' . vars('participant') . ': ' . $data['teilnehmer'] . '<br />' . vars('test_cases') . ': ' . $data['prueffaelle'] . '</td>';
                echo '</tr>';
            }
        } else {
            echo  '<tr><td colspan="7">' . vars('no_las') . '</td></tr>';
        }
        echo '</tbody></table>';
        echo '<a class="btn btn-secondary" href =  "' . $this->url_lang . $this->file_url . '">' . vars('back') . '</a>';
        echo '</div>';
        require_once($this->url_ftp . 'templates/bottom.php');
    }
    private function printSelect($options, $id, $urlparam, $size, $allowAll = null, $add_classes = ''): void
    {
        global $request;
        //save old params for link and into session to display on dropdown
        $oldparam = '';
        foreach ($request['get'] as $key => $value) {
            $request['sess'][$key] = $request['get'][$key];
            if ($key === $urlparam || $key === 'lg') {
                continue;
            }
            $oldparam .= $key . '=' . urlencode((string) $value) . '&';
        }
        echo '<div class="col-sm-' . $size . '">';
        echo '<select id="' . $id . '" name="' . $id . '" class="form-select input-sm ' . $add_classes . '" onchange="window.location.href=window.location.pathname + \'?' . $oldparam . $urlparam . '=\' + this.options[this.selectedIndex].value">';
        if ($allowAll) {
            echo '<option value="0">' . $allowAll . '</option>';
        }
        foreach ($options as $key => $title) {
            if (!$allowAll || $key != 0) {
                echo '<option value="' . $key . '"';
                if (isset($request['sess'][$id]) and $request['sess'][$id] == $key) {
                    echo ' selected';
                }
                echo '>' . $title . '</option>';
            }
        }
        echo '</select>';
        echo '</div>';
    }
    private function addJS(): void
    {
        global $config;
        if (empty($config['js'])) {
            $config['js'] = "";
        }
        $config['js'] .= '<link href="' . $this->url . 'css/select2.min.css" rel="stylesheet" />
							<link href="' . $this->url . 'css/select2-bootstrap.css" rel="stylesheet" />
							<script src="' . $this->url . 'js/select2.min.js"></script>
							<script> $(document).ready(function() {
								$(".select_searchable").select2();
								theme: "bootstrap"
								updateHiddenInput();
                                $("#toggle-fields").click(function(){
                                    let anyChecked = $("#fields-container input[type=checkbox]:checked").length > 0;
                                    $("#fields-container input[type=checkbox]").prop("checked", !anyChecked);
                                    updateHiddenInput();
                                    changeClass($("input[type=checkbox]:checked").length);
                                })
								});
								function updateHiddenInput(){
                                    let selectedValues = $("input[type=checkbox]:checked").map(function(){
                                        return this.value;
                                        }).get();
								    $("input[name=\'export_fields\']").val(selectedValues.join(","));
                                    changeClass(selectedValues.length)
                                }
                                 function changeClass(anyChecked){
                                   var $span =  $("#check-icon");
                                   if(anyChecked > 0){
                                        $span.removeClass("glyphicon-unchecked").addClass("glyphicon-check");
                                   } else{
                                        $span.removeClass("glyphicon-check").addClass("glyphicon-unchecked");
                                   }
                                }
                                $("input[type=checkbox]").change(function(){updateHiddenInput();});
							</script>';
    }
}
