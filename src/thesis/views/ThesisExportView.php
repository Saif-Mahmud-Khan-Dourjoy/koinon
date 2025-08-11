<?php

class ThesisExportView
{
    /**
     * @param array<string, array<string, string>> $excel_fields
     */
    public function render_excel_columns2(array $excel_fields): void
    {

        global $config;
        $config['js'] .= '<script>
         $("input[name=\'group_switch\']").change(function(e){
             e.preventDefault();
             const groupname = $(this).data("group");
             toggler($("#fields-container input[data-group=\'"+groupname+"\']:gt(0)")) // dont change yourself (gt(0))
          })
    </script>';

        echo '<div class="card my-3 px-0">';
        echo '<div class="card-header d-flex align-items-right gap-3">';
        echo content(29);
        echo '<button class="btn btn-primary w-auto" type="button" id="toggle-fields">
              <span id="check-icon" class="glyphicon glyphicon-unchecked" aria-hidden="true"></span>
            </button>
          </div>';
        echo '<div class="card-body bg-light">';
        echo '<div class="d-flex flex-wrap gap-3 py-2 justify-content-center " id="fields-container">';
        foreach ($excel_fields as $groupname => $fields) {
            echo '<div class="flex-column p-2 col-sm-2 bg-white border border-dark rounded-1">';
            echo '<div class="form-check form-switch py-2 border-bottom border-dark">
                  <input class="form-check-input" name="group_switch" type="checkbox" checked id="'.$groupname.'" data-group="'.$groupname.'">
                  <label class="form-check-label" for="'.$groupname.'">'.$groupname.'</label>
              </div>';
            foreach ($fields as $key => $value) {
                echo '<div class="form-check" style="flex: 0 0 20%; align-self: center; margin-top: auto">
                    <input name="fields[]" type="checkbox" class="form-check-input" data-group="'.$groupname.'" checked value="' . $key . '">
                    <label class="form-check-label">' . $value . '</label>
                  </div>';
            }
            echo '</div>';
        }
        echo '</div>';
        echo '</div>';
        echo '</div>';

    }

    /**
     * @param string $url_lang
     * @param string $file_url
     * @param array<int, string> $ab_status
     * @param array<int, string> $userstudies
     * @return Form
     */
    public function render_excel_field(String $url_lang, String $file_url, array $ab_status, array $userstudies): Form
    {
        global $request;
        echo content(31);
        $fields = ['date_start', 'end_date', 'status', 'study_type'];
        foreach ($fields as $tmp_arr) {
            $request['post'][$tmp_arr] ??= '';
            $repair[$tmp_arr] = isset($request['sess']['error']);
        }
        $export_students = new Form();
        $export_students->initialize($url_lang . $file_url, 'submit');
        $export_students->input_hidden('init_export', true);
        $export_students->input_hidden('export_fields', "");
        $export_students->input_hidden('export_type', 'students');
        echo '<h3>' . vars('status') . '</h3>';
        $export_students->select('status', $ab_status, $request['post']['status']);
        echo '<h3>' . vars('studien_daten') . '</h3>';
        if (count($userstudies) == 2) {
            $export_students->input_fixed('study_type', array_keys($userstudies)[1], null, array_values($userstudies)[1], vars('export_one_studies')); // next after preselect
        } else {
            $export_students->select('study_type', $userstudies, $request['post']['study_type']);
        }
        echo '<h3>' . vars('input_timeframe') . '</h3>';
        $export_students->input_date('date_start', $request['post']['date_start'], $repair['date_start'], myhelptext: vars('thesis_export_start_date_help'));
        $export_students->input_date('end_date', $request['post']['end_date'], $repair['end_date'], myhelptext: vars('thesis_export_end_date_help'));
        return $export_students;
    }

    /**
     * @param array<int|string, string> $options
     * @param string $id
     * @param string $urlparam
     * @param int|string $size
     * @param string|null $allowAll
     * @param string $add_classes
     */
    public function printSelect(
        array $options,
        string $id,
        string $urlparam,
        int|string $size,
        ?string $allowAll = null,
        string $add_classes = ''
    ): void {
        global $request;
        //save old params for link and into session to display on dropdown
        $oldparam = '';
        foreach ($request['get'] as $key => $value) {
            $request['sess'][$key] = $request['get'][$key];
            if ($key === $urlparam || $key === 'lg') {
                continue;
            }
            $oldparam .= $key . '=' . urlencode((string)$value) . '&';
        }
        echo '<div class="col-sm-' . $size . '">';
        echo '<strong>' . vars($id) . ':</strong>';
        echo '<select id="' . $id . '" name="' . $id . '" class="form-select input-sm ' . $add_classes . '" onchange="window.location.href=\'?' . $oldparam . $urlparam . '=\' + this.options[this.selectedIndex].value">';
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

    /**
     * @param array<int|string, string> $ab_status
     * @param array<int|string, string> $userstudies
     * @param array<int|string, string> $ab_type
     * @param array<int|string, string> $chair
     * @param array<int|string, string> $betreuer
     * @param array<int|string, string> $pruefer
     */
    public function renderExportAction2(
        array $ab_status,
        array $userstudies,
        array $ab_type,
        array $chair,
        array $betreuer,
        array $pruefer
    ): void {
        echo content(32);
        # FILTERING
        echo '<div class="card mb-3">';
        echo '<div class="card-header"><b>Filter</b></div>';
        echo '<div class="card-body">';
        echo '<form class="row g-3 pt-3" method="get">';
        echo '<div class ="row mb-2">';
        $this->printSelect($ab_status, 'status', 'status', 4);
        $this->printSelect($userstudies, 'studiengang_id', 'studiengang_id', 4, vars('all_studiengänge'), 'select_searchable');
        $this->printSelect($ab_type, 'degree_type', 'degree_type', 4, vars('all_arten'));
        echo '</div>';
        echo '<div class ="row">';
        $this->printSelect($chair, 'lehrstuhl', 'lehrstuhl', 4, vars('all_chairs'), ' select_searchable');
        $this->printSelect($betreuer, 'betreuer', 'betreuer', 4, vars('all_betreuers'), ' select_searchable');
        $this->printSelect($pruefer, 'pruefer', 'pruefer', 4, vars('all_pruefers'), ' select_searchable');
        echo '</div>';
        echo '</form>';
        echo '</div>';
        echo '</div>';
        echo '<br>';

        echo '<table class="table table-striped" id="sortableTable">';
        echo '<thead><tr><th>' . vars('student') . '</th><th class="sortable">' . vars('title') . '</th>
        <th class="sortable">' . vars('status') . '</th><th class="sortable">' . vars('chair') .
            '</th><th class="sortable">' . vars('betreuer') . '</th><th class="sortable">' . vars('examiner') . '</th>
        <th>' . vars('download') . '</th></tr></thead>';
        echo '<tbody>';
    }

    /**
     * @param array<int, array<string, mixed>> $table_data
     * @param array<int, string> $ab_lang
     * @param string $url_lang
     * @param array<int> $userrights
     * @param string $file_url
     */
    public function renderThesisTableRows(
        array $table_data,
        array $ab_lang,
        string $url_lang,
        array $userrights,
        string $file_url
    ): void {
        if (count($table_data)) {

            foreach ($table_data as $key => $data) {
                echo '<tr>';
                echo '<td>' . $data['student_mtk'] . '<br />' . $data['student_lastname'] . ', ' . $data['student_firstname'] . '</td>';

                if ($data['main_language'] == $ab_lang[1]) {
                    echo '<td><a href="' . $url_lang . 'Theses/Verwaltung/Details/' . $key . '">' . htmlspecialchars_decode((string)$data['title_de']) . '</a></td>';
                } else {
                    echo '<td><a href="' . $url_lang . 'Theses/Verwaltung/Details/' . $key . '">' . htmlspecialchars_decode((string)$data['title_en']) . '</a></td>';
                }

                echo '<td>' . $data['status_string'] . '</td><td>' . htmlspecialchars_decode((string)$data['lehrstuhl']) . '</td>';
                echo '<td>' . (isset($data['betreuer']) ? getFullNameByUsername($data['betreuer']) : '') . '<br />' . (isset($data['betreuer_2']) ? '2: ' . getFullNameByUsername($data['betreuer_2']) : '') . '</td>';
                echo '<td>' . (isset($data['pruefer_1']) ? getFullNameByUsername($data['pruefer_1']) : '') . '<br />' . (isset($data['pruefer_2']) ? '2: ' . getFullNameByUsername($data['pruefer_2']) : '') . '</td>';

                echo '<td>';
                if ($data['uploaded_file'] != null) {
                    echo '<a href="' . $url_lang . 'Download/Thesis-Uploaded-File/' . $data['id'] . '" >' . vars('download') . ' ' . vars('thesis') . '</a></br>';
                } else {
                    echo vars('none') . ' ' . vars('thesis') . '</br>';
                }
                if ($data['verlaengerung_attest'] != null && in_array(21, $userrights)) {
                    echo '<a href="' . $url_lang . 'Download/Attest/' . $data['id'] . '">' . vars('download') . ' ' . vars('attest') . '</a></br>';
                } else {
                    echo vars('none') . ' ' . vars('attest') . '</br>';
                }
                echo '</td';
                echo '</tr>';
            }
        } else {
            echo '<tr><td colspan="7">' . vars('no_theses') . '</td></tr>';
        }
        echo '</tbody></table>';

        echo '<a class="btn btn-secondary" href =  "' . $url_lang . $file_url . '">' . vars('back') . '</a>';
        echo '</div>';
    }

    public function renderExportButtons(string $url_lang, string $file_url): void
    {
        echo content(141);
        echo '<h3>' . vars('pls_select') . '</h3>';
        echo '<div class="btn-group-vertical gap-2">';
        echo '<a class="btn btn-primary" href="' . $url_lang . $file_url . '?action=1&">' . vars('export_thesis_all') . '</a>';
        echo '<a class="btn btn-primary" href="' . $url_lang . $file_url . '?action=2&">' . vars('export_thesis_documents') . '</a>';
        echo '</div>';
    }
}
