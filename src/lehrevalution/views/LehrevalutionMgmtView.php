<?php

namespace koinon\lehrevalution\views;

use Form;
use PolyForm;

class LehrevalutionMgmtView
{
    public string $url_lang;
    public string $file_url;
    /**
     * @var array<string, mixed> $userdata
     */
    public array $userdata;
    public string $url_ftp;
    /**
     * @var array<string,mixed> $userrights
     */
    public array $userrights;

    public function __construct()
    {
        global $url_lang, $file_url, $url_ftp, $userdata , $userrights;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->url_ftp = $url_ftp;
        $this->userdata = $userdata;
        $this->userrights = $userrights;
    }

    /**
     * @param array<string, array<string, mixed>> $request
     * @param array<int|string, array<string, mixed>> $round
     * @param int $k
     * @param int|float $amount
     * @param array<string, string> $lvs
     * @param array<string> $preselected_lv
     */
    public function showStartImport($request, $round, $k, $amount, $lvs, $preselected_lv): void
    {
        $userdata = $this->userdata;
        require_once($this->url_ftp . 'templates/top.php');
        echo content(43);
        echo '<h2>Import</h2>';
        if (isset($request['db']['percentage_import'])) {
            echo '<p>Import ' . vars('for') . ' <strong>' . $round[$request['db']['round']]['name'] . '</strong>. ' . $request['db']['percentage_import'] . vars('zuf_vorausge') . '</p>';

        }
        echo '<p>' . $k . vars('veran_vorha') . ' ' . $amount . ' ' . vars('bewertet') . '</p>';

        $import_form2 = new PolyForm();
        $import_form2->initialize($this->url_lang . $this->file_url, 'import');
        $import_form2->input_hidden('import_step', 2);
        $import_form2->input_hidden('round', $request['db']['round']);
        $import_form2->input_hidden('semester_type', $request['db']['semester_type'] ?? '');
        $import_form2->input_hidden('department', $request['db']['department'] ?? '');
        $import_form2->checkbox('import_lv', $lvs, $preselected_lv);
        $import_form2->transact('Import', $this->url_lang . $this->file_url);

        require_once($this->url_ftp . 'templates/bottom.php');
    }
    /**
     * @param array<int|string, array{name: string}> $round
     * @param array<string, array<string, mixed>> $request
     * @param int $k
     * @param int $amount
     * @param array<string, string> $lvs
     * @param array<string> $preselected_lv
     */
    public function showStartImportCheck($round, $request, $k, $amount, $lvs, $preselected_lv): void
    {
        $userdata = $this->userdata;
        require_once($this->url_ftp . 'templates/top.php');
        echo content(43);
        echo '<h2>Import</h2>';
        echo '<p>Import ' . vars('for') . ' <strong>' . $round[$request['db']['round']]['name'] . '</strong>. ' . '100' . vars('zuf_vorausge') . '</p>';
        echo '<p>' . $k . vars('veran_vorha') . ' ' . $amount . ' ' . vars('bewertet') . '</p>';

        $import_form2 = new PolyForm();
        $import_form2->initialize($this->url_lang . $this->file_url, 'import_check');
        $import_form2->input_hidden('import_step', 2);
        $import_form2->input_hidden('round', $request['db']['round']);
        $import_form2->input_hidden('semester_type', $request['db']['semester_type']);
        $import_form2->input_hidden('department', $request['db']['department']);
        if (isset($courselist)) {
            $import_form2->checkbox('import_lv', $lvs, $preselected_lv);
            $import_form2->transact('Import', $this->url_lang . $this->file_url);
        } else {
            echo '<p><b>' . vars('no_evaluated_courses') . '</b></p>';
            echo '<div class="form-group"><div class="' . Form::$default_offset_size_label . ' ' . Form::$default_size_input . '"><button type="button" class="btn btn-primary" onclick=window.location.href="' . $this->url_lang . $this->file_url . '">' . vars('abort') . '</button></div></div></form>';
        }
        require_once($this->url_ftp . 'templates/bottom.php');
    }
    /**
     * @param array<int|string, mixed> $round_sel
     * @param array<int|string, mixed> $sem_array
     * @param array<int|string, mixed> $dep_array
     * @param array<int|string, mixed> $chair_array
     * @param array<int|string, mixed> $round_sel_all
     *
     * @return void
     */
    public function overview($round_sel, $sem_array, $dep_array, $chair_array, $round_sel_all): void
    {
        $userdata = $this->userdata;
        // Include top template
        require_once($this->url_ftp . 'templates/top.php');

        // Render content header
        echo content(43);

        // Import Section
        echo '<h2>Import</h2>';
        echo '<p>' . vars('semester_import_werden') . '</p>';
        $import_form = new Form();
        $import_form->initialize($this->url_lang . $this->file_url, 'import');
        $import_form->select('round', $round_sel);
        //        $import_form->select('semester_type', $sem_array);
        $import_form->select('department', $dep_array);
        $import_form->select('chair', []);
        $import_form->input('percentage_import', '30', null, 'col-sm-2', '%');
        $import_form->transact('Import');

        // Import Lectureships Section
        echo '<h2>' . vars('import_lectureships') . '</h2>';
        $import_form = new Form();
        $import_form->initialize($this->url_lang . $this->file_url, 'import_check');
        $import_form->select('round', $round_sel);
        //        $import_form->select('semester_type', $sem_array);
        $import_form->input_hidden('department', 'All');
        $import_form->transact('Import');

        // Export Section
        echo '<h2>Export</h2>';
        $file_type_select = [
            'xlsx' => 'EvaSys - Export (.xlsx)',
            'csv' => 'EvaSys - Export (.csv)'
        ];
        $export_form = new Form();
        $export_form->initialize($this->url_lang . $this->file_url, 'init_export');
        $export_form->select('round', $round_sel_all);
        $export_form->select('department', $dep_array);
        $export_form->select('file_type', $file_type_select);
        $export_form->transact('Export');

        $userType   = $this->userdata['user_type'] ?? 0.0;
        $userrights = $this->userrights;

        if (
            $userType >= 5.0                                      // IT Admin or Koinon Admin
            || ($userType >= 4.0 && in_array(5, $userrights))    // School Admin
        ) {
            echo '<h2>' . vars('Export von Teilnehmern') . '</h2>';

            // build the form
            $exportForm = new Form();
            $exportForm->initialize(
                $this->url_lang . $this->file_url,
                'init_export_participants'
            );

            $exportForm->select(
                'round',
                $round_sel_all,
                null,
            );

            $exportForm->select(
                'department',
                $dep_array,
                null
            );

            $exportForm->transact(
                vars('Export'),
                null
            );
        }


        // Include bottom template
        require_once($this->url_ftp . 'templates/bottom.php');

        // JavaScript for Dropdown Logic
        ?>
        <script>
            const firstDropdown = document.getElementById('department');
            const secondDropdown = document.getElementById('chair');
            let stringOptionSelect = '<?php echo vars('select_chair'); ?>';
            let stringOptionAll = '<?php echo vars('all_chairs'); ?>';
            let stringOptionNoChair = '<?php echo vars('no_data'); ?>';

            secondDropdown.innerHTML = '<option value="">' + stringOptionSelect + '</option>';
            secondDropdown.innerHTML += '<option value="all">' + stringOptionAll + '</option>';

            if (firstDropdown.value === 'all') {
                secondDropdown.disabled = true;
            }

            const chairs = <?php echo json_encode($chair_array); ?>;

            function updateSecondDropdown() {
                function decodeHtml(html) {
                    const txt = document.createElement('textarea');
                    txt.innerHTML = html;
                    return txt.value;
                }

                const selectedCategory = firstDropdown.value;

                if (selectedCategory !== 'all') {
                    const options = secondDropdown.querySelectorAll('option');
                    options.forEach(option => option.remove());
                    secondDropdown.innerHTML = '<option value="">' + stringOptionSelect + '</option>';
                    secondDropdown.innerHTML += '<option value="all" selected>' + stringOptionAll + '</option>';

                    const products = chairs[selectedCategory];

                    if (products !== undefined) {
                        for (const [arrayId, arrayValue] of Object.entries(products)) {
                            const option = document.createElement('option');
                            option.value = arrayValue.orgid;
                            option.textContent = decodeHtml(arrayValue.name);
                            secondDropdown.appendChild(option);
                        }
                    } else {
                        secondDropdown.innerHTML = '<option value="">' + stringOptionNoChair + '</option>';
                    }
                    secondDropdown.disabled = false;
                } else {
                    secondDropdown.disabled = true;
                }
            }

            firstDropdown.onchange = updateSecondDropdown;
        </script>
        <?php

    }
}
