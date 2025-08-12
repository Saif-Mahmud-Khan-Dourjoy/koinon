<?php

namespace koinon\core_infrastructure\controllers;

use koinon\core_infrastructure\models\StudyprogramsModel;
use koinon\core_infrastructure\views\StudyprogramsView;
use koinon\models\common\study_program\Abschluss;
use koinon\models\common\study_program\StudiengangBuendel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class StudyprogramsController
{
    public string $url_lang;
    public string $file_url;
    public string $url_ftp;

    /** @var array<int|string, int|string|null> */
    private array $schools = [];
    /** @var string */
    private string $cur_v;

    /**
     * @param StudyprogramsModel $model
     * @param StudyprogramsView $view
     * @param array<string, array<string,string|int>> $request
     */
    public function __construct(private readonly StudyprogramsModel $model, private readonly StudyprogramsView $view, private readonly array $request)
    {
        ob_start();

        global $url_lang, $file_url, $url_ftp;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->url_ftp = $url_ftp;

        $this->loadData($this->request);
    }

    /**
     * @param array<string, array<string,int|string|null>> $request
     */
    private function loadData(array $request): void
    {
        $all_schools_data = $this->model->getActiveSchools();
        foreach ($all_schools_data as $school) {
            $this->schools[$school['id']] = $school['name'];
        }

        $v = ["buendel", "program"];
        $this->cur_v = (isset($request['get']['v']) && in_array((string)$request['get']['v'], $v, true)) ? (string)$request['get']['v'] : 'program';


    }

    /**
     * @param array<string, array<string,int|string|null>> $request
     */
    public function handleRequest(array $request): void
    {
        if (isset($request['get']['del_buendel'])) {
            $this->delBundle($request);
        }
        if (isset($request['get']['edit_buendel'])) {
            $this->editBundle($request);
        }
        if (isset($request['get']['del_program'])) {
            $this->delProgram($request);
        }
        if (isset($request['get']['edit_program'])) {
            $this->editProgram($request);
        }
        if (isset($request['get']['export'])) {
            $this->export();
        }

        if (!isset($request['get']['edit_program']) and !isset($request['get']['del_program']) and !isset($request['get']['del_buendel']) and !isset($request['get']['edit_buendel']) and !isset($request['get']['export'])) {
            $this->overview();
        }

    }

    /**
     * @param array<string, array<string,int|string|null>> $request
     */
    private function delBundle(array $request): void
    {
        if ((int)$request['db']['del_buendel'] > 0) {
            $buendel = $this->model->getBuendeslById($request['db']['del_buendel']);

            // First check if buendel exists
            if ($buendel === null) {
                $_SESSION['error'] = vars('not_found');
                redirect($this->url_lang . $this->file_url . '?v=buendel');
                return;
            }

            $assigned_programs = $this->model->getAssignedProgramsCount($request['db']['del_buendel']);

            if ($assigned_programs > 0) {
                $_SESSION['error'] = vars('cannot_delete');
                redirect($this->url_lang . $this->file_url . '?v=buendel');
            }
            if (isset($request['db']['submit'])) {
                $this->model->deactivateBuendel($request['db']['del_buendel']);
                $_SESSION['success'] = vars('entry_deleted');
                redirect($this->url_lang . $this->file_url . '?v=buendel');
            }

            $this->view->renderDeleteConfirmation($request, $buendel, $this->schools);
        }
    }


    /**
     * @param array<string, array<string,int|string|null>> $request
     */
    private function editBundle(array $request): void
    {

        $fields = ['title', 'org_num', 'org_id'];
        foreach ($fields as $tmp_arr) {
            $request['db'][$tmp_arr] ??= '';
        }


        if ((int)$request['db']['edit_buendel'] > 0) {
            $buendel = $this->model->getBuendeslById($request['db']['edit_buendel']);
            if (!$buendel) {
                $_SESSION['error'] = vars('not_found');
                redirect($this->url_lang . $this->file_url.'?v=buendel');
                return;
            }
            $request['db']['title'] = $buendel->title;
            $request['db']['org_num'] = $buendel->tumonline_id;
            $request['db']['org_id'] = $buendel->org_id;
            $request['db']['school_id'] = $buendel->school_id;
        }


        $title_validation = fn ($value) => (strlen((string)$value) > 200 || strlen((string)$value) == 0) ? vars('title_validation_error') : 0;
        $org_id_validation = fn ($value) => (strlen((string)$value) != 7) ? vars('org_id_validation_error') : 0;
        $org_num_kennzahl_validation = function ($value) {
            $value = empty($value) ? 0 : (int)$value;
            if ($value < 1) {
                return vars('org_num_validation_error');
            } else {
                return 0;
            }
        };

        $edit_add_form = $this->view->renderEditBuendel($request, $title_validation, $org_id_validation, $org_num_kennzahl_validation, $this->schools);
        if ($edit_add_form->isFilled()) {
            $success = $this->model->saveStudiengangBuendel([
                'edit_buendel' => $request['db']['edit_buendel'] ?? 0,
                'title' => (string)($request['post']['title'] ?? ''),
                'org_num' => (string)($request['post']['org_num'] ?? ''),
                'org_id' => (string)($request['post']['org_id'] ?? ''),
                'school_id' => $request['post']['school_id'] ?? null
            ]);

            if ($success) {
                $_SESSION['success'] = vars('success_entriesupd');
                redirect($this->url_lang . $this->file_url . '?v=buendel');
            } else {
                $_SESSION['error'] = vars('error_saving');
            }



        }

    }

    /**
     * @param array<string, array<string,int|string|null>> $request
     */
    private function delProgram($request): void
    {
        if ((int)$request['db']['del_program'] > 0) {
            $studiengang = $this->model->getProgramlById($request['db']['del_program']);

            // First check if buendel exists
            if ($studiengang === null) {
                $_SESSION['error'] = vars('not_found');
                redirect($this->url_lang . $this->file_url);
                return;
            }

            $del_program_confiramation_form = $this->view->renderDeleteConfirmationProgram((int)$request['db']['del_program'], $studiengang);
            if ($del_program_confiramation_form->isFilled()) {
                $deactivation = $this->model->deactivateProgram($request['db']['del_program'], $studiengang->name, $studiengang->short);
                if ($deactivation) {
                    $_SESSION['success'] = vars('entry_deleted');
                    ob_end_clean();
                    unset($request['db']['del_program']);
                    redirect($this->url_lang . $this->file_url);

                } else {
                    $_SESSION['error'] = vars('not_found');
                    redirect($this->url_lang . $this->file_url);
                }

            }
        }
    }

    /**
     * @param array<string, array<string,int|string|null>> $request
     */
    private function editProgram(array $request): void
    {


        $buendels = $this->model->getOrgSeletionsBuendel();

        if ((int)$request['db']['edit_program'] > 0) {
            $studiengang = $this->model->getProgramlById($request['db']['edit_program']);
            if (!$studiengang) {
                $_SESSION['error'] = vars('not_found');
                redirect($this->url_lang . $this->file_url);
                return;
            }
            $request['db']['name'] = $studiengang->name;
            $request['db']['short'] = $studiengang->short;
            $request['db']['pruefberechtigte'] = $studiengang->pruefberechtigte;
            $request['db']['kennzahl'] = $studiengang->kennzahl;
            $request['db']['org_num'] = $studiengang->tumonline_id;
            $request['db']['org_id'] = $studiengang->organization ? (string)$studiengang->organization : '';
            $request['db']['buendel'] = $studiengang->buendel;
            $request['db']['degree'] = $studiengang->degree;
        }
        // validatiopn check if name exist and make sure ity does not consider its own value when editing
        $name_validation = fn ($value) => match (true) {
            $value == null => vars('name_enter'),
            strlen((string)$value) > 200 => vars('form_error_append_1'),
            $this->model->findNameorShort((string)$value, 'name', (int)($request['db']['edit_program'] ?? 0)) => vars('name_already_exists'),
            default => 0
        };
        $short_validation = fn ($value) => match (true) {
            $value == null => vars('short_enter'),
            strlen((string)$value) > 10 => vars('form_error_append_4'),
            $value === $request['db']['name'] => vars('short_name_same_error'),
            $this->model->findNameorShort((string)$value, 'short', (int)($request['db']['edit_program'] ?? 0)) => vars('short_already_exists'),
            default => 0
        };
        $org_id_validation = fn ($value) => (strlen((string)$value) != 7) ? vars('form_error_append_3') : 0;
        $org_num_kennzahl_validation = function ($value) {
            $value = empty($value) ? 0 : (int)$value;
            if ($value < 1) {
                return vars('form_error_append_2');
            }
            if ($value >= 2147483647) {
                return vars('org_num_too_big');
            } else {
                return 0;
            }
        };
        $edit_std =  $this->view->renderEditProgram($request, $name_validation, $short_validation, $org_id_validation, $org_num_kennzahl_validation, $buendels, Abschluss::all());
        if ($edit_std->isFilled()) {

            $success = $this->model->saveStudiengang([
                'edit_program' => (int)$request['db']['edit_program'],
                'name' => (string)($request['post']['name'] ?? ''),
                'short' => (string)($request['post']['short'] ?? ''),
                'pruefberechtigte' => (string)($request['post']['pruefberechtigte'] ?? ''),
                'kennzahl' => $request['post']['kennzahl'] ?? '',
                'org_id' => (string)($request['post']['org_id'] ?? ''),
                'org_num' => $request['post']['org_num'] ?? '',
                'buendel' => $request['post']['buendel'] ?? '',
                'degree' => $request['post']['bsc_msc'] ?? ''
            ]);

            if ($success) {
                $_SESSION['success'] = vars('success_entriesupd');
                redirect($this->url_lang . $this->file_url);
            } else {
                $_SESSION['error'] = vars('error_saving');
            }


        }
    }


    private function overview(): void
    {
        global $request;

        $total_p = $this->model->countAllActiveStudyPrograms();
        $total_b =  $this->model->countActiveStudiengangBuendel();

        $entriesPerPage = 15;
        $page = $request['get']['page'] ?? 1;
        $offset = ($page - 1) * $entriesPerPage;

        $totalPages_p = ceil($total_p / $entriesPerPage);
        $totalPages_b = ceil($total_b / $entriesPerPage);

        $pagination_p = '';
        // Pagination links
        if ($totalPages_p > 1) {
            $baseUrl = $this->url_lang . $this->file_url;

            $pagination_p .= '<nav aria-label="Page navigation" class="pagination">';
            $pagination_p .= '<ul class="pagination">';

            // Previous button
            if ($page > 1) {
                $pagination_p .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=1"><span aria-hidden="true">&laquo;</span></a></li>';
            }

            // Determine page range
            $range = 4;
            $start = $page - $range;
            $end = $page + $range;

            if ($start < 1) {
                $start = 1;
                $end = min($start + ($range * 2), $totalPages_p);
            }
            if ($end > $totalPages_p) {
                $end = $totalPages_p;
                $start = max($end - ($range * 2), 1);
            }

            // Page links
            for ($i = $start; $i <= $end; $i++) {
                $active = ($i == $page) ? "active bg-light" : "";
                $pagination_p .= '<li class="page-item ' . $active . '">';
                $pagination_p .= '<a class="page-link ' . $active . '" href="' . $baseUrl . '?page=' . $i . '">' . $i . '</a>';
                $pagination_p .= '</li>';
            }

            // Next button
            if ($page < $totalPages_p) {
                $pagination_p .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=' . $totalPages_p . '"><span aria-hidden="true">&raquo;</span></a></li>';
            }

            $pagination_p .= '</ul>';
            $pagination_p .= '</nav>';
        }

        $pagination_b = '';
        // Pagination links
        if ($totalPages_b > 1) {
            $baseUrl = $this->url_lang . $this->file_url . '?v=buendel';

            $pagination_b .= '<nav aria-label="Page navigation" class="pagination">';
            $pagination_b .= '<ul class="pagination">';

            // Previous button
            if ($page > 1) {
                $pagination_b .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '&page=1"><span aria-hidden="true">&laquo;</span></a></li>';
            }

            // Determine page range
            $range = 4;
            $start = $page - $range;
            $end = $page + $range;

            if ($start < 1) {
                $start = 1;
                $end = min($start + ($range * 2), $totalPages_b);
            }
            if ($end > $totalPages_b) {
                $end = $totalPages_b;
                $start = max($end - ($range * 2), 1);
            }

            // Page links
            for ($i = $start; $i <= $end; $i++) {
                $active = ($i == $page) ? "active bg-light" : "";
                $pagination_b .= '<li class="page-item ' . $active . '">';
                $pagination_b .= '<a class="page-link ' . $active . '" href="' . $baseUrl . '&page=' . $i . '">' . $i . '</a>';
                $pagination_b .= '</li>';
            }

            // Next button
            if ($page < $totalPages_b) {
                $pagination_b .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '&page=' . $totalPages_b . '"><span aria-hidden="true">&raquo;</span></a></li>';
            }

            $pagination_b .= '</ul>';
            $pagination_b .= '</nav>';
        }

        $studiengangs = $this->model->getAllActiveStudyPrograms($entriesPerPage, $offset);
        $studiengang_buendels = $this->model->getAllBuendels($entriesPerPage, $offset);

        $this->view->renderOverview($this->cur_v, $studiengangs, $studiengang_buendels, $this->schools, Abschluss::all(), $pagination_p, $pagination_b);
    }

    public function export(): void
    {
        $export_fields = [
            vars('kennzahl_tumonline'),
            vars('name'),
            vars('shortname'),
            vars('bsc_msc'),
            vars('org_id'),
            vars('tumonline_id'),
            vars('pruefberechtigte'),
        ];

        $db_columns = [
            vars('kennzahl_tumonline') => 'kennzahl',
            vars('name') => 'name',
            vars('shortname') => 'short',
            vars('bsc_msc') => 'degree',
            vars('org_id') => 'org_id',
            vars('tumonline_id') => 'tumonline_id',
            vars('pruefberechtigte') => 'pruefberechtigte_count',
        ];

        $excel_data = $this->model->getAllActiveStudyPrograms();
        $degrees = Abschluss::all();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $column = 'A';
        foreach ($export_fields as $field) {
            $sheet->setCellValue($column . '1', $field);
            $sheet->getColumnDimension($column)->setAutoSize(true);
            $column++;
        }

        $row_num = 2;
        foreach ($excel_data as $data) {
            $column = 'A';
            foreach ($export_fields as $field) {
                $db_col = $db_columns[$field];
                $value = $data[$db_col] ?? '';

                if ($db_col === 'degree') {
                    $value = $degrees[$value] ?? '';
                }

                $sheet->setCellValue($column . $row_num, htmlspecialchars_decode((string) $value));
                $column++;
            }
            $row_num++;
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="study_programs.xlsx"');
        header('Cache-Control: max-age=0');

        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save('php://output');
        exit();
    }

}
