<?php

global $url_lang, $file_url, $url_ftp, $userdata,$repair;
class ThesisConfigController
{
    private readonly ThesisConfigModel $model;
    private readonly ThesisConfigView $view;


    public function __construct(private readonly String $url_lang, private readonly String $file_url, mysqli_ext $db)
    {
        $this->model = new ThesisConfigModel($db);
        $this->view = new ThesisConfigView();
    }

    /**
     * @return array<int, string>
     */
    public function getAbType(): array
    {
        return [0 => vars('preselect_option'),1 => "Bachelor's Thesis",2 => "Master's Thesis",3 => "Studienarbeit"];
    }

    /**
     * @param bool $reverse
     * @return array<int, string>
     */
    public function getYesNo(bool $reverse): array
    {
        //first option No, second option Yes
        if (!$reverse) {
            return  [0 => vars('no'), 1 => vars('yes')];
        }
        //first option Yes, second option No
        else {
            return [1 => vars('yes'), 0 => vars('no')];
        }
    }

    /**
     * @param array{
     *     studiengang: string,
     *     abschlussid: string,
     *     type: string,
     *     type_duration: string,
     *     duration_unit: string,
     *     type_deputat: string,
     *     location?: string,
     *     central_upload: string,
     *     zulassung: string,
     *     meldung: string,
     *     questionnaire: string,
     *     presentation_req: string,
     *     graded_presentation: string,
     *     ft_ranking: string,
     *     double_title: string,
     *     sperrvermerk: string,
     *     initial_language: string,
     *     two_examiners: string,
     *     ansprechpartner: string,
     *     anschrift: string,
     *     ansprechpartner_mail: string,
     *     extension_mail?: string,
     *     mandatory_expose?: string,
     *     sdg_question?: int
     * } $thesis
     * @param array{db: array<string, mixed>} $request
     * @return array{db: array<string, mixed>}
     */
    public function setThesisData(array $thesis, array $request): array
    {
        $request['db']['studiengang'] = $thesis['studiengang'];
        $request['db']['abschlussid'] = $thesis['abschlussid'];
        $request['db']['type'] = $thesis['type'];
        $request['db']['type_duration'] = $thesis['type_duration'];
        $request['db']['duration_unit'] = $thesis['duration_unit'];
        $request['db']['type_deputat'] = $thesis['type_deputat'];
        $request['db']['location'] = $thesis['location'] ?? 'BY';
        $request['db']['central_upload'] = $thesis['central_upload'];
        $request['db']['zulassung'] = $thesis['zulassung'];
        $request['db']['meldung'] = $thesis['meldung'];
        // --- AoL Annotation --- 1156
        // This line populates the form with the current configuration for whether a questionnaire is required.
        // It's a key part of the administrative interface for managing AoL settings.
        $request['db']['questionnaire'] = $thesis['questionnaire'];
        $request['db']['presentation_req'] = $thesis['presentation_req'];
        $request['db']['graded_presentation'] = $thesis['graded_presentation'];
        $request['db']['ft_ranking'] = $thesis['ft_ranking'];
        $request['db']['double_title'] = $thesis['double_title'];
        $request['db']['sperrvermerk'] = $thesis['sperrvermerk'];
        $request['db']['initial_language'] = $thesis['initial_language'];
        $request['db']['two_examiners'] = $thesis['two_examiners'];
        $request['db']['ansprechpartner'] = $thesis['ansprechpartner'];
        $request['db']['anschrift'] = preg_replace('#<br\s*/ ?>#i', "\n", (string)$thesis['anschrift']);
        $request['db']['ansprechpartner_mail'] = $thesis['ansprechpartner_mail'];
        $request['db']['extension_mail'] = $thesis['extension_mail'] ?? '';
        $request['db']['mandatory_expose'] = $thesis['mandatory_expose'] ?? '0';
        $request['db']['sdg_question'] = $thesis['sdg_question'] ?? -1;
        return $request;
    }

    /**
     * @param array{db: array<string, mixed>} $request
     * @param array<int, string> $duration_units
     * @return array{0: int, 1: string}
     */
    public function errorHandlingEditSubmit(array $request, array $duration_units): array
    {
        // --- AoL Annotation --- 1156
        // This list of fields includes 'questionnaire' and 'sdg_question', ensuring they are part of the form submission and validation process.
        $fields = ['studiengang', 'abschlussid', 'duration_unit', 'type', 'type_duration', 'type_deputat', 'location', 'mandatory_expose', 'central_upload', 'zulassung', 'meldung', 'questionnaire', 'presentation_req', 'graded_presentation', 'ft_ranking', 'sperrvermerk', 'ansprechpartner', 'anschrift', 'ansprechpartner_mail', 'extension_mail', 'double_title', 'two_examiners', 'initial_language', 'sdg_question'];
        foreach ($fields as $tmp_arr) {
            $request['db'][$tmp_arr] ??= '';
            //$repair[$tmp_arr] = false;
        }
        $error = 0;
        $error_append = '';
        if (!isset($request['db']['sdg_question']) || !in_array($request['db']['sdg_question'], [0, 1])) {
            $error++;
            $error_append .= vars('sdg_question');
        }
        if (empty($request['db']['studiengang']) or intval($request['db']['studiengang']) < 1) {
            $error++;
            $error_append .= vars('error_studiengangsel');
            //$repair['studiengang'] = true;
        }
        if (empty($request['db']['type']) or intval($request['db']['type']) < 1) {
            $error++;
            $error_append .= vars('error_studiengangsel');
            //$repair['type'] = true;
        }
        if (empty($request['db']['type_duration']) or intval($request['db']['type_duration']) < 1) {
            $error++;
            $error_append .= vars('error_durationsel');
            //$repair['type_duration'] = true;
        }
        if (empty($request['db']['duration_unit']) or !in_array($request['db']['duration_unit'], $duration_units)) {
            $error++;
            $error_append .= vars('error_durationunitsel');
            //$repair['duration_unit'] = true;
        }
        if (empty($request['db']['ansprechpartner']) or strlen((string) $request['db']['ansprechpartner']) > 200) {
            $error++;
            $error_append .= vars('error_ansprechpartnersel');
            //$repair['ansprechpartner'] = true;
        }
        if (empty($request['db']['ansprechpartner_mail']) or strlen((string) $request['db']['ansprechpartner_mail']) > 200) {
            $error++;
            $error_append .= vars('extension_mail');
            //$repair['ansprechpartner_mail'] = true;
        }
        if (empty($request['db']['extension_mail']) or strlen((string) $request['db']['extension_mail']) > 200) {
            $error++;
            $error_append .= ' ' . vars('extension_mail');
            //$repair['extension_mail'] = true;
        }

        return [$error,$error_append];
    }

    /**
     * @param array{
     *     db?: array{edit?: string, del?: string, submit?: string},
     *     get?: array<string, string>,
     *     post?: array<string, mixed>,
     *     sess?: array<string, mixed>
     * } $request
     * @param string $url_ftp
     * @return void
     */

    public function handleRequest(array $request, String $url_ftp): void
    {
        global $url_lang,$file_url;
        if (isset($request['get']['del'])) {
            /** @var array{db: array{del: string}} $request */
            $delete_data = $this->model->queryDelete($request, 1);
            if ($delete_data == 'error') { //if delete id does not exist
                $this->view->sessionErrorRedirect($url_lang, $file_url, vars('not_found'));
            } else { // if delete id exists show polyform
                $delete_form = $this->view->renderDelete($url_lang, $file_url, $request, $delete_data);
                if ($delete_form->isFilled()) {
                    $this->model->queryDelete($request, 2);
                    $this->view->sessionSuccessRedirect($url_lang, $file_url, vars('entry_deleted'));
                }
            }
        } elseif (isset($request['get']['edit'])) {
            $isEdit = (int)($request['db']['edit'] ?? 0) > 0;
            $abschlussid_sel = $this->model->getActiveDegreesForSelect();
            $deputat_link = $this->model->getActiveCategorySelection();
            $studiengang = $this->model->getSortedDegreeProgramsForSelect();
            $ab_type = $this->getAbType();
            $select_type_duration = [0 => vars('preselect_option'), "month" => vars('month'), "week" => vars('week')];
            $select_yesno = $this->getYesNo(true);
            $select_three = [2 => vars('only_one_examiner'), 1 => vars('two_examiners'), 0 => vars('one_mandatory_examiner')];
            $duration_units = ['week', 'month'];
            $location_options = ['BY' => 'Bayern', 'BW' => 'Baden-Württemberg'];

            if (isset($request['db']['submit'])) {
                $error_array = $this->errorHandlingEditSubmit($request, $duration_units); //0=> error count, 1=> error message
                if ($error_array[0] > 0) {
                    unset($request['db']['submit']);
                    $request['sess']['error'] = vars('enter_valid_data');
                    $request['sess']['error'] .= $error_array[1];
                } else {
                    if ((int)($request['db']['edit'] ?? 0) > 0) {
                        $inserttype = 'UPDATE';
                        //$where_statement =  " WHERE id='" . $request['db']['edit'] . "'";
                        $where_statement = "WHERE id = ?";
                        $request['db']['id'] = (int)($request['db']['edit'] ?? 0);
                    } else {
                        $inserttype = 'INSERT INTO';
                        $where_statement = '';
                    }
                    /**
                     * @var array{
                     * db: array{
                     * studiengang: string,
                     * abschlussid: string,
                     * duration_unit: string,
                     * type: string,
                     * type_duration: string,
                     * type_deputat: string,
                     * location: string,
                     * mandatory_expose: string,
                     * central_upload: string,
                     * zulassung: string,
                     * meldung: string,
                     * questionnaire: string,
                     * presentation_req: string,
                     * graded_presentation: string,
                     * ft_ranking: string,
                     * sperrvermerk: string,
                     * ansprechpartner: string,
                     * anschrift: string,
                     * ansprechpartner_mail: string,
                     * extension_mail: string,
                     * double_title: string,
                     * two_examiners: string,
                     * initial_language: string,
                     * sdg_question: string,
                     * id?: int
                     * }
                     * } $request
                     */
                    $this->model->queryEdit($request, $inserttype, $where_statement);
                    $this->view->sessionSuccessRedirect($url_lang, $file_url, vars('success_entriesupd'));
                }
            }
            if (!isset($request['db']['submit'])) {
                $thesis_data_array = [];
                if ($isEdit) {
                    /** @var array{db: array{edit: string}} $request */
                    $thesis = $this->model->getThesisData($request);
                    if ($thesis == 'error') {
                        $this->view->sessionErrorRedirect($url_lang, $file_url, vars('not_found'));
                        return;
                    } else {
                        /** @var array{studiengang: string, abschlussid: string, type: string, type_duration: string, duration_unit: string, type_deputat: string, location?: string, central_upload: string, zulassung: string, meldung: string, questionnaire: string, presentation_req: string, graded_presentation: string, ft_ranking: string, double_title: string, sperrvermerk: string, initial_language: string, two_examiners: string, ansprechpartner: string, anschrift: string, ansprechpartner_mail: string, extension_mail?: string, mandatory_expose?: string, sdg_question?: int} $thesis */
                        $thesis_data_array = $this->setThesisData($thesis, $request);
                    }
                }
                $this->view->renderEdit($this->url_lang, $this->file_url, $thesis_data_array, $request, $ab_type, $abschlussid_sel, $deputat_link, $studiengang, $select_type_duration, $select_yesno, $select_three, $location_options);
            }
        } else { //if ! isset edit or del
            $studiengang_data = $this->model->queryOverview();
            $ab_type = $this->getAbType();
            $this->view->renderOverview($this->url_lang, $this->file_url, $url_ftp, $studiengang_data, $ab_type);
        }
    }
}
