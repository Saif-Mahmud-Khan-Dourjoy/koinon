<?php

namespace koinon\lehrdeputat\view;

use Closure;
use mysqli_result;
use PolyForm;
use Select;
use SelectCheckbox;
use TextArea;

class LehrdeputatArbeitenView
{
    public string $url_lang;
    public string $url_ftp;
    public string $file_url;

    public function __construct()
    {
        global $url_lang, $url_ftp, $file_url;
        $this->url_ftp = $url_ftp;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
    }

    /**
     * @param array{firstname: string, lastname: string, art: string} $deputat_va
     * @param array<string, array<string, mixed>> $request
     */
    public function del(array $deputat_va, array $request): PolyForm
    {
        $del_ab = new PolyForm();
        $del_ab->initialize($this->url_lang . $this->file_url . 'loeschen/' . $request['db']['del'], 'deleted');
        echo '<h3>' . vars('delete_thesis') . '?</h3>';
        echo '<p>' . vars('thesisWrittenBy') . ' <strong>"' . $deputat_va['firstname'] . ' ' . $deputat_va['lastname'] . ' (' . $deputat_va['art'] . ')"</strong> ' . vars('confirm_delete') . '</p>';

        $del_ab->transact(vars('delete'), $this->url_lang . $this->file_url);
        return $del_ab;
    }

    /**
     * @param array<string, mixed> $request
     * @param array<string, mixed> $deputat_ab
     * @param array<int, string> $lv_user
     * @param array<int|string, string> $ab_cat_options
     * @param Closure $type_validation
     * @return PolyForm
     */
    public function edit(
        array $request,
        array $deputat_ab,
        array $lv_user,
        array $ab_cat_options,
        Closure $type_validation
    ): PolyForm {
        $edit_ab = new PolyForm();
        echo '<h2>' . vars('thesis') . ' ' . vars('edit') . '</h2>';
        $edit_ab->initialize($this->url_lang . $this->file_url . 'bearbeiten/' . $request['db']['edit'], 'edited');

        echo '<h3>Student</h3>';
        $edit_ab->input_fixed(vars('matrikel'), $deputat_ab['matrikel']);
        $edit_ab->input_fixed(vars('name'), $deputat_ab['lastname'] . ', ' . $deputat_ab['firstname']);

        echo '<h3>' . vars('betreuer') . '</h3>';
        $edit_ab->input_fixed(vars('lehrverpflichteter'), $lv_user[$deputat_ab['user_id']]);

        $edit_ab->add(
            (new Select('type', $ab_cat_options))
                ->setDefaultValue($request['db']['type'])
                ->setValidation($type_validation)
                ->setRequired()
                ->setHelpText(empty($request['db']['type'])
                    ? '<span id="sa_category-help" class="glyphicon glyphicon-warning-sign" style="color:orange" aria-hidden="true"></span>'
                    : null)
        );

        $edit_ab->transact(vars('edit'), $this->url_lang . $this->file_url);
        return $edit_ab;
    }

    /**
     * @param int $round
     * @param array<string, mixed> $request
     * @return PolyForm
     */
    public function add(int $round, array $request): PolyForm
    {
        $add_ab = new PolyForm();
        $add_ab->initialize($this->url_lang . $this->file_url . 'neu/' . $round);

        echo '<h2>' . vars('Abschlussarbeiten') . ' ' . vars('submit') . '</h2>';
        echo '<p>' . vars('ld_arbeiten_TwoStepsMessage') . '</p>';

        $validation = function () use ($request) {
            if (validateMatrikelInput($request['post']['matrikel'] ?? '')) {
                return validateMatrikelInput($request['post']['matrikel'] ?? '');
            } else {
                return 0;
            }
        };
        $add_ab->add(
            (new TextArea('matrikel', 10))
                ->setDefaultValue($request['post']['matrikel'] ?? '')
                ->setValidation($validation)
                ->setHelpText(vars('maximum_40'))
        );

        $add_ab->transact(vars('search_student'), $this->url_lang . $this->file_url);
        return $add_ab;
    }


    /**
     * Prints the 'no_deputat_round' message.
     */
    public function printNoDeputatRound(): void
    {
        echo vars('no_deputat_round');
    }


    /**
     * Creates and returns a PolyForm instance for the second add form.
     *
     * @param int $get_round
     * @param array<string, array<string, mixed>> $request
     *
     * @return PolyForm
     */
    public function add2(
        int $get_round,
        array $request,
    ): PolyForm {
        $add_ab2 = new PolyForm();
        $add_ab2->initialize($this->url_lang . $this->file_url . 'neu/' . $get_round, 'submit');

        echo '<h2>' . vars('Abschlussarbeiten') . ' ' . vars('submit') . '</h2>';

        $add_ab2->input_hidden('apply', 'true');
        $add_ab2->input_hidden('matrikel', $request['post']['matrikel']);

        $add_ab2->input_hidden('csrf_token_apply', $request['db']['csrf_token_apply']);
        $add_ab2->input_hidden('matrikel', $request['post']['matrikel']);

        echo '<div class="form-group row"><label class="col-sm-3 control-label">Student</label><div class="col-sm-6"><p class="form-control-static">Art</p></div><div class="col-sm-3"><p class="form-control-static">' . vars('betreuer') . '</p></div></div>';
        echo '<hr />';

        return $add_ab2;
    }


    /**
     * Prints the header and container for thesis submission view.
     */
    public function printAbschlussarbeitenSubmissionHeader(): void
    {
        echo content(54);
        echo '<h2>' . vars('Abschlussarbeiten') . ' ' . vars('submit') . '</h2>';
        echo '<hr>';
        echo '<div class="list-group">';
    }



    /**
     * Prints a selectable unsubmitted deputat item block if conditions are met.
     *
     * @param int $check_submit Status flag to check if round is submitted (0 = unsubmitted).
     * @param bool $all_submitted Flag to check if heading is already printed.
     * @param array<string, mixed> $prop Properties of the current round (must include 'id', 'name', 'timelimit').
     * @return bool Updated $all_submitted flag.
     */
    public function printUnsubmittedDeputatRound(
        int $check_submit,
        bool $all_submitted,
        array $prop
    ): bool {
        if ($check_submit == 0) {

            // Found at least one unsubmitted round
            if ($all_submitted) {
                // Show heading only once before the first unsubmitted item
                echo '<strong>' . vars('select_deputat_arbeit_round') . '</strong>';
                $all_submitted = false;
            }

            echo '<a class="list-group-item" href="' . $this->url_lang . $this->file_url . 'neu/' . $prop['id'] . '">';
            echo '<h4 class="list-group-item-heading">' . $prop['name'] . '</h4>';
            echo '<p class="list-group-item-text">First: ' . date('d.m.Y H:i', $prop['timelimit']) . ' ' . vars('time') . '</p>';
            echo '</a>';
        }

        return $all_submitted;
    }



    /**
     * Prints a message if no unsubmitted rounds are found and includes the bottom template.
     *
     * @param bool $all_submitted Flag indicating if all rounds were submitted.
     * @return void
     */
    public function printNoUnsubmittedRounds(bool $all_submitted): void
    {
        // If no unsubmitted rounds were found
        if ($all_submitted) {
            echo '<strong>' . vars('no_sem_active') . '</strong>';
        }

        echo '</div>';
        require_once($this->url_ftp . 'templates/bottom.php');
    }






    /**
     * Displays an overview of supervised theses with options to edit, delete or add new entries.
     *
     * @param array<int|string, mixed> $round Current round data
     * @param int $get_round The round ID being viewed
     * @param int $check_submit Number of submitted entries (0 = not submitted)
     * @param array<int|string, array<string, mixed>> $ab_cat Thesis categories with their properties
     * @param mysqli_result $req_ab Database result containing thesis data with user information
     */
    public function overview(
        array $round,
        int $get_round,
        int $check_submit,
        array $ab_cat,
        mysqli_result $req_ab
    ): void {
        require_once($this->url_ftp . 'templates/top.php');

        echo content(203);

        /* SWITCH ANTRAGSRUNDE */
        $round_select = new PolyForm();
        $round_select->switch_round($round, $get_round);

        echo '<br>';
        echo '<ul class="nav nav-tabs" role="tablist">';
        echo '<li class="nav-item"><a class="nav-link amenu" href="' . $this->url_lang . 'Lehrdeputate/Erfassung/Verpflichtete?r=' . $get_round . '">' . vars('lehrverpflichtete') . '</a></li>';
        echo '<li class="nav-item"><a class="nav-link amenu" href="' . $this->url_lang . 'Lehrdeputate/Erfassung/Veranstaltungen?r=' . $get_round . '">' . vars('events') . '</a></li>';
        echo '<li class="nav-item"><a class="nav-link amenu active" href="' . $this->url_lang . $this->file_url . '?r=' . $get_round . '">' . vars('supervisedWork') . '</a></li>';
        echo '</ul>';

        echo '<p></p>';
        if ($check_submit != 0) {
            echo '<div class="alert alert-success" role="alert">' . vars('deputationsSubmitted') . '</div>';
        }

        if ($check_submit == 0) {
            echo '<p><a href="' . $this->url_lang . $this->file_url . 'neu/" class="btn btn-light btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span>' . vars('enterNewThesis') . '</a>';
            echo ' <a href="' . $this->url_lang . $this->file_url . 'import/' . $get_round . '" class="btn btn-light btn-primary" role="button"><span class="glyphicon glyphicon-import" aria-hidden="true"></span>' . vars('import_theses') . '</a></p>';
        }

        echo '<table class="table table-striped"><thead><tr><th>Student</th><th>' . vars('art') . '</th><th>SWS</th><th>' . vars('betreuer') . '</th><th class="col-sm-2">' . vars('action') . '</th></tr></thead>';
        echo '<tbody>';
        while ($deputat_ab = $req_ab->fetch_assoc()) {
            echo '<tr>';
            if (!$deputat_ab['sa_category']) {
                echo '<td>' . $deputat_ab['firstname'] . ' ' . $deputat_ab['lastname'] . ' (' . $deputat_ab['matrikel'] . ') ' . '<span class="glyphicon glyphicon-warning-sign" style="color:orange" aria-hidden="true" title="' . vars('fill_fields') . '"></span></td>';
            } else {
                echo '<td>' . $deputat_ab['firstname'] . ' ' . $deputat_ab['lastname'] . ' (' . $deputat_ab['matrikel'] . ')</td>';
            }
            if (isset($deputat_ab['sa_category'])) {
                echo '<td>' . $ab_cat[$deputat_ab['sa_category']]['art'] . '</td>';
                echo '<td>' . $ab_cat[$deputat_ab['sa_category']]['faktor'] . '</td>';
            } else {
                echo '<td></td>';
                echo '<td></td>';
            }
            echo '<td>' . $deputat_ab['ufirstname'] . ' ' . $deputat_ab['ulastname'] . '</td>';
            echo '<td>';
            if ($check_submit == 0) {
                echo '<a href="' . $this->url_lang . $this->file_url . 'bearbeiten/' . $deputat_ab['id'] . '" class="btn btn-light btn-primary" role="button"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span></a> ';
                echo '<a href="' . $this->url_lang . $this->file_url . 'loeschen/' . $deputat_ab['id'] . '" class="btn btn-danger" role="button"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span></a>';
            }
            echo '</td>';
            echo '</tr>';
        }
        echo '</tbody>';
        echo '</table>';

        require_once($this->url_ftp . 'templates/bottom.php');
    }


    /**
     * Displays a list of rounds for importing "Abschlussarbeiten" (theses).
     *
     * This function iterates through available rounds and displays them as clickable
     * list items if no submissions have been made for that round within the user's organization.
     *
     * @return void
 */
    public function selectRoundImport(): void
    {
        require_once($this->url_ftp . 'templates/top.php');

        echo '<h2>' . vars('Abschlussarbeiten') . ' ' . vars('submit') . '</h2>';

        echo '<hr>';
        echo '<strong>' . vars('select_deputat_arbeit_round') . '</strong>';

        echo '<div class="list-group">';
    }


    /**
     * Prints a list group item link for importing a specific round.
     *
     * @param array<string, mixed> $prop Round data array with 'id', 'name', and 'timelimit' keys.
     * @return void
     */
    public function printImportRoundLink(array $prop): void
    {
        echo '<a class="list-group-item" href="' . $this->url_lang . $this->file_url . 'import/' . $prop['id'] . '">';
        echo '<h4 class="list-group-item-heading">' . $prop['name'] . '</h4>';
        echo '<p class="list-group-item-text">First: ' . date('d.m.Y H:i', $prop['timelimit']) . ' ' . vars('time') . '</p>';
        echo '</a>';
    }


    /**
     * Closes the current HTML container and includes the bottom template.
     *
     * @return void
     */
    public function closeContainerAndIncludeBottom(): void
    {
        echo '</div>';
        require_once($this->url_ftp . 'templates/bottom.php');
    }



    /**
     * Creates a PolyForm for importing theses from an external source.
     *
     * @param int $round The current round ID for the import.
     * @param array<int, array<string, mixed>> $thesis_list An array of thesis data, indexed by thesis ID.
     * Each thesis array contains details like 'thesis_id', 'lastname', 'firstname', 'matrikel', 'type_deputat'.
     * @param array<int, string> $lv_user An array of supervisor names indexed by their user IDs.
     * @param array<int, array<int>> $thesis_supervisors An array where keys are thesis IDs and values are arrays of supervisor user IDs associated with that thesis.
     * @param array<int, array<string, mixed>> $ab_cat An array of thesis categories, where each category has an 'art' (string) property.
     * @return PolyForm
     */
    public function importForm(
        int $round,
        array $thesis_list,
        array $lv_user,
        array $thesis_supervisors,
        array $ab_cat
    ): PolyForm {
        $add_ab_import = new PolyForm();
        $add_ab_import->initialize($this->url_lang . $this->file_url . 'import/' . $round, 'submit');

        echo '<h2>' . vars('import_theses') . '</h2>';

        echo '<table class="table table-bordered">';
        echo '<thead>';
        echo '<tr>';
        echo '<th scope="col">' . vars('select') . '</th>';
        echo '<th scope="col">Student</th>';
        echo '<th scope="col">' . vars('betreuer') . '</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';

        foreach ($thesis_list as $thesis_key => $thesis_value) {
            // get a selectable list of supervisors
            $selectable_supervisor_array = [];

            foreach ($lv_user as $u_key => $u_value) {
                if (in_array($u_key, $thesis_supervisors[$thesis_value['thesis_id']])) {
                    $selectable_supervisor_array[$u_key] = $u_value;
                }
            }
            if (!empty($selectable_supervisor_array)) {
                $studenttitle = $thesis_value['lastname'] . ', ' . $thesis_value['firstname'] . ' (' . $thesis_value['matrikel'] . ') - ' . $ab_cat[$thesis_value['type_deputat']]['art'];
                $add_ab_import->add(
                    (new SelectCheckbox(
                        'lehrverpflichteter_' . $thesis_key,
                        $selectable_supervisor_array,
                        true,
                        $studenttitle,
                        'import_checkbox' . $thesis_key,
                    ))
                );
            }
        }

        echo '</tbody>';
        echo '</table>';

        $add_ab_import->transact(vars('submit'), $this->url_lang . $this->file_url);
        return $add_ab_import;
    }

}
