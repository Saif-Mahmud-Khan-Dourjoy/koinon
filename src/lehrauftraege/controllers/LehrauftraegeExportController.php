<?php

namespace koinon\lehrauftraege\controllers;

use koinon\lehrauftraege\enums\LaSemester;
use koinon\lehrauftraege\enums\LaStatus;
use koinon\lehrauftraege\enums\LaType;
use koinon\lehrauftraege\enums\LaVlArt;
use koinon\lehrauftraege\enums\LaVlTypes;
use koinon\enums\Anrede;
use koinon\enums\BscMsc;
use koinon\lehrauftraege\models\LehrauftraegeModel;
use koinon\lehrauftraege\models\LehrauftraegeRound;
use koinon\lehrauftraege\views\LehrauftraegeExportView;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class LehrauftraegeExportController
{
    /** @var array<int, string> */
    private readonly array $sem_switch;
    /** @var array<int, string> */
    private readonly array $vl_type;
    /** @var array<int, string> */
    private readonly array $vl_art;
    /** @var array<int, string> */
    private readonly array $besoldet;
    /** @var array<int, string> */
    private readonly array $anrede;
    /** @var array<int, string> */
    private readonly array $bscmsc;
    /** @var array<int, string> */
    private readonly array $yesno;
    /** @var array<int, string> */
    private readonly array $la_types;
    /** @var array<int|string, string> */
    private array $studiengang;
    /** @var array<int, string> */
    private readonly array $department;
    /** @var array<int|string, string> */
    private array $lst;
    private readonly LehrauftraegeRound $LaRoundModel;
    private string $query_renewal;
    private string $query_new;
    /** @var array<int, string> */
    private array $round;
    /** @var array<int, string> */
    private array $round_sorted;
    private int $get_round;


   
    public function __construct(
        protected LehrauftraegeExportView $view,
        protected LehrauftraegeModel $model,
        protected string $url_lang,
        protected string $file_url,
        /** @var array{
         *   get?: array<string, mixed>,
         *   post?: array<string, mixed>,
         *   db?: array<string, mixed>,
         *   sess?: array<string, mixed>
         * } */
        protected array $request,
        /** @var array<string, string> */
        private readonly array $config,
    )
    {
        //vars
        $this->vl_type = LaVlTypes::options();//[0 => vars('all_course_types'), 1 => vars('lecture'), 2 => vars('Exercise'), 3 => 'Seminar', 4 => vars('tutorial'), 5 => vars('practical')];
        $this->sem_switch = LaSemester::options();
        $this->vl_art = LaVlArt::options();//= [0 => vars('all_vl_art'), 1 => vars('compulsory'), 2 => vars('elective_comp'), 3 => vars('elective'), 4 => vars('others')];
        $this->anrede = Anrede::selections();//[-1 => vars('preselect_option'), 0 => vars('gender_not_defined'), 1 => vars('gender_male'), 2 => vars('gender_female')];
        $this->bscmsc = BscMsc::selections();//[-1 => vars('preselect_option'), 0 => vars('undefined'), 1 => 'B.Sc.', 2 => 'M.Sc.'];
        $this->la_types = LaType::options();//[1 => vars('la_all'), 2 => vars('la_not_renewal'), 3 => vars('la_renewal')];
        $this->besoldet	= [0 => vars('all_besoldet'), 2 => vars('unpaid'), 1 => vars('paid')];
        $this->yesno = [-1 => vars('preselect_option'), 0 => vars('undefined'), 1 => vars('Yes'), 2 => vars('No')];
        $this->LaRoundModel = new LehrauftraegeRound($model->getDb());

        //department, studiengang
        $this->studiengang = $this->model->getActiveStudiengang();
        $this->studiengang[-1] = vars('preselect_option');
        $this->department = $this->model->getActiveDepartments();
    }

    public function handleRequest(): void
    {
        //init
        /** @var array{
         *   rounds: array<int, string>,
         *   rounds_sorted: array<int, string>
         * } $round_data
         */
        $round_data = $this->LaRoundModel->getRoundsActive();
        $this->round = $round_data['rounds'];
        // $round for New LA.
        $this->round_sorted = $round_data['rounds_sorted'];
        $round_la = $this->LaRoundModel->getRoundsForNewLA();
        // $round for All LA.
        $round_all = $this->LaRoundModel->getRoundsForAllLA();
        //chair by department
        if (isset($this->request['get']['department_id']) and array_key_exists($this->request['get']['department_id'], $this->department)) {
            $_SESSION['department_id'] = $this->request['sess']['department_id'] = $this->request['get']['department_id'];
        }
        $selected_department = (isset($this->request['sess']['department_id']) and $this->request['sess']['department_id'] != 0) ? " AND dd.id = " . $this->request['sess']['department_id'] : '';
        //rounds filter
        if (isset($this->request['db']['r']) && isset($this->round[$this->request['db']['r']])) {
            $this->get_round  = (int)$this->request['db']['r'];
            $_SESSION['la_roundselect'] = $this->get_round;
        } elseif (isset($this->request['sess']['la_roundselect'])) {
            $this->get_round = $this->request['sess']['la_roundselect'];
        } else {
            $this->get_round  = 0;//all
        }
        $chair_db = $this->model->getChairs($selected_department);
        $lst_short = $chair_db['lst_short'];
        $lst_short[0] = vars('all_chairs');
        $this->lst = $chair_db['lst'];
        $this->BuildLaQuery(lst_short: $lst_short, selected_department: $selected_department);
        //routing
        if (!isset($this->request['get']['et'])) { // ET stands for Export type, (4 buttons on main page)
            if (isset($this->request['sess']['la_roundselect'])) {
                unset($_SESSION['la_roundselect']);
            }
            $this->view->renderMainMenu();
        } else {
            if ($this->request['get']['et'] >= 1 and $this->request['get']['et'] <= 3) {
                $form = $this->view->renderExcelExport(export_type: $this->request['get']['et'], round_la: $round_la, round_all: $round_all, round: $this->round, et: 'et='.$this->request['get']['et']);
                if ($form->isFilled()) {
                    $this->downloadExport();
                }
            } elseif ($this->request['get']['et'] == 4) {
                // build query
                $type = 'All';
                $data_query = $this->model->getSqlAllLa($this->query_new, $this->query_renewal); // default query if type was selected, then query will be overwritten
                if (isset($_SESSION['la_type'])) {
                    switch ($_SESSION['la_type']) {
                        /* case 1: $type = 'All'; removed because already defined above
                             $data_query = $this->model->getSqlAllLa($this->query_new, $this->query_renewal);
                             break;*/
                        case 2:
                            $type = 'New';
                            $data_query = $this->model->getSqlAllNew() . ' ' . $this->query_new;
                            break;
                        case 3:
                            $type = 'Renewal';
                            $data_query = $this->model->getSqlAllRenewal() . ' ' . $this->query_renewal;
                            break;
                    }
                }
                //filter panel
                $this->view->renderFilterPanel(round: $this->round, la_types: $this->la_types, department: $this->department, lst_short: $lst_short, besoldet: $this->besoldet);
                //pagination
                // $map_column_index_to_db = [1 => "a.title_temp", 2 => "a.status", 3 => "l.shortname", 4 => "supervisor", 5 => "pruefer_1"];
                // $sorting_query = addSQLSortingToTable($map_column_index_to_db, $thesis_query, [0, 6]);
                $table_data_obj = addPaginationToTable(20, $data_query, $this->url_lang, $this->file_url, 'et=4');
                //table docs
                $table_data = $table_data_obj ? $this->transform_la_data($table_data_obj) : [];
                $this->view->renderDocsTable(la_type: $type, table_data: $table_data);
            }
        }
    }

    /**
     * @param array<int|string, string> $lst_short
     */
    private function BuildLaQuery(array $lst_short, string $selected_department): void
    {
        //filter by session
        if (isset($this->request['get']['la_type']) and in_array($this->request['get']['la_type'], [1,2,3])) {
            $_SESSION['la_type'] = $this->request['sess']['la_type'] = $this->request['get']['la_type'];
        }
        if (isset($this->request['get']['lehrstuhl_id']) and array_key_exists($this->request['get']['lehrstuhl_id'], $lst_short)) {
            $_SESSION['lehrstuhl_id'] = $this->request['sess']['lehrstuhl_id'] = $this->request['get']['lehrstuhl_id'];
        }
        $selected_chair = (isset($this->request['sess']['lehrstuhl_id']) and $this->request['sess']['lehrstuhl_id'] != 0) ? " AND l.id = " . $this->request['sess']['lehrstuhl_id'] : '';
        if (isset($this->request['get']['vl_type_id']) and array_key_exists($this->request['get']['vl_type_id'], $this->vl_type)) {
            $_SESSION['vl_type_id'] = $this->request['sess']['vl_type_id'] = $this->request['get']['vl_type_id'];
        }
        $selected_type = (isset($this->request['sess']['vl_type_id']) and $this->request['sess']['vl_type_id'] != 0) ? " AND d.type = " . $this->request['sess']['vl_type_id'] : '';
        if (isset($this->request['get']['vl_art_id']) and array_key_exists($this->request['get']['vl_art_id'], $this->vl_art)) {
            $_SESSION['vl_art_id'] = $this->request['sess']['vl_art_id'] = $this->request['get']['vl_art_id'];
        }
        $selected_art = (isset($this->request['sess']['vl_art_id']) and $this->request['sess']['vl_art_id'] != 0) ? " AND d.art = " . $this->request['sess']['vl_art_id'] : '';
        if (isset($this->request['get']['besoldet_id']) and array_key_exists($this->request['get']['besoldet_id'], $this->besoldet)) {
            $_SESSION['besoldet_id'] = $this->request['sess']['besoldet_id'] = $this->request['get']['besoldet_id'];
        }
        $selected_besoldet = (isset($this->request['sess']['besoldet_id']) and $this->request['sess']['besoldet_id'] != 0) ? " AND d.besoldet = " . $this->request['sess']['besoldet_id'] : '';

        $filter_chain_renewal = '';
        if ($this->get_round != 0) {
            $filter_chain = "AND d.round_id = '". $this->get_round ."'";
            $filter_chain_renewal = "AND v.round_id = '". $this->get_round ."'";
        } else {
            // If "all" is selected (i.e., $this->get_round == 0), include records with null round_id or active rounds
            $filter_chain = "AND (d.round_id IS NULL OR r.active = 1)";
        }
        $this->query_renewal = $filter_chain_renewal . $selected_department .$selected_chair. $selected_type. $selected_art. $selected_besoldet;
        $this->query_new = $filter_chain .$selected_department .$selected_chair .$selected_type .$selected_art .$selected_besoldet;
    }

    //    public function determineStatus(array $data, string $fileType): LaStatus
    //    {
    //        if ($fileType === 'renewal') {
    //            return match (true) {
    //                (int)$data['vlg_genehmigt'] === 0 && (int)$data['vlg_sc_approved'] === 0 && (int)$data['vlg_formal_approved'] === 0 => LaStatus::RENEWED_UPCOMING,
    //                (int)$data['vlg_genehmigt'] === 0 && (int)$data['vlg_sc_approved'] === 0 && (int)$data['vlg_formal_approved'] === 1 => LaStatus::RENEWED_FORMAL,
    //                (int)$data['vlg_genehmigt'] === 0 && (int)$data['vlg_sc_approved'] === 1 && (int)$data['vlg_formal_approved'] === 1 => LaStatus::RENEWED_SC,
    //                (int)$data['vlg_genehmigt'] === -1 => LaStatus::RENEWED_REJECTED,
    //                (int)$data['vlg_genehmigt'] === 1 => LaStatus::RENEWED_APPROVED_2,
    //                default => LaStatus::NA,
    //            };
    //        }
    //        return match (true) {
    //            (int)$data['completed'] === 0 && (int)$data['genehmigt'] === 0 && (int)$data['sc_approved'] === 0 && (int)$data['formal_approved'] === 0 => LaStatus::HANDED_IN,
    //            (int)$data['completed'] === 1 && (int)$data['genehmigt'] === 0 && (int)$data['sc_approved'] === 0 && (int)$data['formal_approved'] === 0 => LaStatus::UPCOMING,
    //            (int)$data['completed'] === 1 && (int)$data['genehmigt'] === 0 && (int)$data['sc_approved'] === 0 && (int)$data['formal_approved'] === 1 => LaStatus::FORMAL_APPROVE,
    //            (int)$data['completed'] === 1 && (int)$data['genehmigt'] === 0 && (int)$data['sc_approved'] === 1 && (int)$data['formal_approved'] === 1 => LaStatus::SC_APPROVE,
    //            (int)$data['completed'] === 1 && (int)$data['genehmigt'] === 1 => LaStatus::APPROVED_2,
    //            (int)$data['genehmigt'] === -1 => LaStatus::REJECTED,
    //            default => LaStatus::NA,
    //        };
    //    }
    /**
     * @return array<int|string, array<string, mixed>>
     */
    public function transform_la_data(\mysqli_result $query_res): array
    {
        $las = [];
        while ($prop_tmp = $query_res->fetch_assoc()) {
            if (isset($prop_tmp['dozent_id'])) {
                $la = $this->transform_renewal_la($prop_tmp);
            } else {
                $la = $this->transform_new_la($prop_tmp);
            }
            $las[$prop_tmp['id']] = $la;
        }
        return $las;
    }

    /**
     * @param array<string, mixed> $prop_tmp
     * @return array<string, mixed>
     */
    public function handle_general_data(array $prop_tmp): array
    {
        if (strlen((string) $prop_tmp['official_id']) == 1) {
            $prop_tmp['official_id'] = '00'.$prop_tmp['official_id'];
        }
        if (strlen((string) $prop_tmp['official_id']) == 2) {
            $prop_tmp['official_id'] = '0'.$prop_tmp['official_id'];
        }
        return [
            'id' => $prop_tmp['id'],
            'official_id_short' => $prop_tmp['official_id'],
            'lehrstuhl' => isset($this->lst[$prop_tmp['lehrstuhl_id']]) ? html_entity_decode((string) $this->lst[$prop_tmp['lehrstuhl_id']]) : 'N/A',
            'lehrstuhl_id' => $prop_tmp['lehrstuhl_id'],
            'department' => $prop_tmp['title_short'] ?? '',
            'department_id' => $prop_tmp['department_id'],
            'round_id' => $prop_tmp['round_id'],
            'completed' => $prop_tmp['completed'],
            'genehmigt' => $prop_tmp['genehmigt'],
            'sc_approved' => $prop_tmp['sc_approved'],
            'formal_approved' => $prop_tmp['formal_approved'],
            'studiengang' => ($this->studiengang[$prop_tmp['studiengang_id']] ?? '') . ' ' . ($this->bscmsc[$prop_tmp['bsc_msc']] ?? ''),
            'veranstaltung' => $prop_tmp['veranstaltung'],
            'vl_type' => $this->vl_type[$prop_tmp['type']] ?? 'N/A',
            'vl_type_id' => $prop_tmp['type'] ?? '',
            'vl_art' => $this->vl_art[$prop_tmp['art']] ?? 'N/A',
            'vl_art_id' => $prop_tmp['art'] ?? '',
            'dauer_h' => $prop_tmp['dauer_h'],
            'besoldet' => $this->besoldet[$prop_tmp['besoldet']] ?? 'N/A',
            'besoldet_id' => $prop_tmp['besoldet'],
            'finanzierung' => $prop_tmp['finanzierung'] ?? 'No',
            'modul_nr' => $prop_tmp['modul_nr'],
            'tumonlinelv' => $prop_tmp['tumonlinelv'],
            'fachsemester' => $prop_tmp['fachsemester'],
            'semester' => $this->sem_switch[$prop_tmp['semester']] ?? 'N/A',
            'block' => $this->yesno[$prop_tmp['block']] ?? 'N/A',
            'anrede' => $this->anrede[$prop_tmp['dozent_anrede']] ?? 'N/A',
            'titel' => $prop_tmp['dozent_titel'],
            'vorname' => $prop_tmp['dozent_vorname'],
            'tum_lehrerfahrung' => $prop_tmp['tum_lehrerfahrung'] == 1 ? 'Yes' : 'No',
            'nachname' => $prop_tmp['dozent_name'],
            'email' => $prop_tmp['dozent_mail'],
            'contact_mail' => isset($prop_tmp['username']) ? $prop_tmp['username']. '@mytum.de' : 'No TUM email',
            'antragsteller' => $prop_tmp['lastname'] . ', ' . $prop_tmp['firstname']
        ];
    }

    /**
     * @param array<string, mixed> $prop_tmp
     * @return array<string, mixed>
     */
    public function transform_renewal_la(array $prop_tmp): array
    {
        $lehrauftrag_renewal = $this->handle_general_data($prop_tmp);
        $round_name  = $this->round[$prop_tmp['round_id']] ?? 'N/A';
        $round_sorted = $this->round_sorted[$this->get_round] ?? 'N\A';
        $lehrauftrag_renewal['round_name']			        = $round_name;
        $lehrauftrag_renewal['type'] = 'Renewal';
        $lehrauftrag_renewal['official_id']				= $this->config['school'].'-LA-Renewal-'.$round_sorted.'-'.$prop_tmp['official_id'];
        $lehrauftrag_renewal['dozent_id']			        = $prop_tmp['dozent_id'];//
        $lehrauftrag_renewal['vlg_formal_approved']		= $prop_tmp['vlg_formal_approved'];
        $lehrauftrag_renewal['vlg_sc_approved']		    = $prop_tmp['vlg_sc_approved'];
        $lehrauftrag_renewal['vlg_genehmigt']				= $prop_tmp['vlg_genehmigt'];
        $lehrauftrag_renewal['veranstaltung']				= $prop_tmp['veranstaltung'];
        $lehrauftrag_renewal['teilnehmer']					= $prop_tmp['teilnehmer'];
        $lehrauftrag_renewal['prueffaelle']				= $prop_tmp['prueffaelle'];
        $lehrauftrag_renewal['additional_data']     		= $prop_tmp['file_additionaldata'];
        return $lehrauftrag_renewal;
    }

    /**
     * @param array<string, mixed> $prop_tmp
     * @return array<string, mixed>
     */
    public function transform_new_la(array $prop_tmp): array
    {
        $lehrauftrag_new = $this->handle_general_data($prop_tmp);
        $round_sorted = $this->round_sorted[$this->get_round] ?? 'N\A';
        $round_name  = $this->round[$prop_tmp['round_id']] ?? 'N/A';
        $lehrauftrag_new['type'] = 'New';
        $lehrauftrag_new['round_name']			        = $prop_tmp['round_id'] == null ? 'None' : $round_name;
        $lehrauftrag_new['official_id']				= $this->config['school'].'-LA-New-'.$round_sorted.'-'.$prop_tmp['official_id'];
        $lehrauftrag_new['teilnehmer']					= 0;
        $lehrauftrag_new['prueffaelle']				= 0;
        return $lehrauftrag_new;
    }

    private function downloadExport(): void
    {
        $this->request['post'] ??= [];
        /** @var array<string, mixed> $post */
        $post = $this->request['post'];
       
        /** @var list<string> $export_fields */
        $export_fields = explode(',', (string) ($post['export_fields'] ?? ''));

        /** @var 'all'|'renewal'|'new' $file_type */
        $file_type = (string) ($post['file_type'] ?? 'all');

        $field_to_column = ['Status' =>  'status', 'Lehrstuhl' => 'lehrstuhl', 'Department' => 'department', 'Anrede' => 'anrede', 'Titel' => 'titel', 'Vorname' => 'vorname', 'Nachname' => 'nachname', 'Email' => 'email', 'Vorlesung' => 'veranstaltung', 'Studiengang' => 'studiengang', 'LV-Art' => 'vl_type', 'LV-Typ' => 'vl_art', 'Dauer' => 'dauer_h', 'Fachsemester' => 'fachsemester', 'Semester' => 'semester', 'Besoldung' => 'besoldet', 'Finanzierung' => 'finanzierung', 'Blockveranstaltung' => 'block', 'Antragsteller' => 'antragsteller', 'Modul Nummer' => 'modul_nr', 'LV Nummer' => 'tumonlinelv', 'Antragsteller Mail' =>  'contact_mail', 'Round' => 'round_name', 'TUM Lehrerfahrung' => 'tum_lehrerfahrung'];
        if ($file_type == 'renewal' || $file_type == 'all') {
            $field_to_column['Teilnehmer'] = 'teilnehmer';
            $field_to_column['Prüffälle'] = 'prueffaelle';
        }
        if ($file_type == 'all') {
            $excel_data_obj = $this->model->getAllLa(where_stmt_renewal: $this->query_renewal, where_stmt_new: $this->query_new, return_obj: true);
        } elseif ($file_type == 'new') {
            $excel_data_obj =  $this->model->getNewLa($this->query_new, true);
        } else {
            $excel_data_obj = $this->model->getRenewalLa($this->query_renewal, true);
        }

        // Guard: ensure we really have a mysqli_result to work with
        if (!($excel_data_obj instanceof \mysqli_result)) {
            // Nothing to export / unexpected type — exit gracefully.
            return;
        }
        /** @var \mysqli_result $excel_data_obj */

        if ($excel_data_obj->num_rows >= 1000) {
            $columns = ['Official id' => 'official_id', 'ID' => 'id'] + (array_intersect_key($field_to_column, array_flip($export_fields)));

            export_csv(
                filename: 'lehrauftraege_' . $file_type . '_' . $this->round_sorted[$this->get_round],
                columns: array_flip($columns),
                data: $excel_data_obj,
                /** @param array<string,mixed> $data */
                mapper: function (array $data): array {
                    if (isset($data['dozent_id'])) {
                        return $this->transform_renewal_la($data);
                    }
                    return $this->transform_new_la($data);
                }
            );
            // if export_csv() streams output and exits, you might `return;` here.
        }
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $spreadsheet->getProperties()->setCreator("Alex Braun")
            ->setLastModifiedBy($this->config['title'])
            ->setTitle("Lehraufträge ".$this->round_sorted[$this->get_round])
            ->setSubject("Lehraufträge ".$this->round_sorted[$this->get_round])
            ->setDescription("Exportierte Lehraufträge aus dem '".$this->config['school']."' Portal.")
            ->setKeywords("lehrauftrag, extern, '".$this->config['school']."', ".$this->round_sorted[$this->get_round])
            ->setCategory($this->config['title']);

        $spreadsheet->setActiveSheetIndex(0);
        $column = 'B';
        $spreadsheet->getActiveSheet()
            ->setCellValue('A1', '#')
            ->setCellValue('B1', 'Type');
        foreach ($export_fields as $field) {
            if (isset($field_to_column[$field])) {
                $spreadsheet->getActiveSheet()->setCellValue(++$column .'1', $field);
            }
        }
        $spreadsheet->getActiveSheet()->getStyle('A1:'.$column.'1')->applyFromArray(
            ['fill' => [
                'fillType' => Fill::FILL_SOLID,
                'color' => ['argb' => 'EDEDED'],
            ],
                'borders' => [
                    'bottom' => ['borderStyle' => Border::BORDER_MEDIUM]
                ],
            ]
        );
        $spreadsheet->getActiveSheet()->getStyle('A1:'.$column.'1')->getFont()->setBold(true);
        $spreadsheet->getActiveSheet()->setTitle($this->round_sorted[$this->get_round]);
        $i = 2;
        while ($data = $excel_data_obj->fetch_assoc()) {
            if (isset($data['dozent_id'])) {
                $la = $this->transform_renewal_la($data);
            } else {
                $la = $this->transform_new_la($data);
            }
            //            $la['status'] = vars($this->determineStatus($la, $file_type)->value);
            $spreadsheet->getActiveSheet()
                ->setCellValue('A' . $i, $la['official_id'])
                ->setCellValue('B' . $i, $la['type']);
            $column = 'B';
            foreach ($export_fields as $field) {
                $spreadsheet->getActiveSheet()->setCellValue(
                    ++$column . $i,
                    htmlspecialchars_decode((string)$la[$field_to_column[$field]])
                );
                $spreadsheet->getActiveSheet()->getStyle($column . $i)->getAlignment()->setWrapText(true); // wrap vertically cell with few lines
                $spreadsheet->getActiveSheet()->getStyle($column . $i)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER); //vertical
                $spreadsheet->getActiveSheet()->getColumnDimension($column)->setAutoSize(true); //horizontal style
            }
            $i++;
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="lehrauftraege_'.$file_type.'_'.$this->round_sorted[$this->get_round].'.xlsx"');
        header('Cache-Control: max-age=0');
        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save('php://output');
        exit();
    }
}