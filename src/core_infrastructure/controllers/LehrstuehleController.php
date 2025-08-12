<?php

namespace koinon\core_infrastructure\controllers;

use koinon\core_infrastructure\models\LehrstuehleModel;
use koinon\core_infrastructure\views\LehrstuehleView;
use mysqli_result;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PolyForm;

class LehrstuehleController
{
    public string $url_lang;
    public string $file_url;
    public string $url_ftp;
    public mixed $userdata;
    public mixed $url;
    /** @var string[] */
    public array $schools = [];
    /** @var string[] */
    public array $departments = [];
    /** @var string[] */
    public mixed $deputat_options ;

    /** @var string[] */
    public array $kennzahlen_options = [];
    public mixed $central_teaching_options;

    /** @var string[] */
    public array $ls_kennzahlen = [];

    /** @var string[] */
    public array $rotation_lang = [];


    public function __construct(
        private readonly LehrstuehleModel $model,
        private readonly LehrstuehleView $view
    ) {
        global $url_lang, $file_url, $url, $url_ftp, $userdata;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->url_ftp = $url_ftp;
        $this->url = $url;
        $this->userdata = $userdata;
        $this->loadData();
    }
    public function loadData(): void
    {

        $fa_req = $this->model->getAllActiveDepartments();
        if ($fa_req instanceof mysqli_result) {
            while ($fa_tmp = $fa_req->fetch_assoc()) {
                $this->departments[$fa_tmp['id']] = (string) $fa_tmp['title'];
            }
        }


        $rot_req = $this->model->getActiveRotationLists();
        if ($rot_req instanceof mysqli_result) {
            while ($rot_tmp = $rot_req->fetch_assoc()) {
                $this->rotation_lang[$rot_tmp['id']] = (string) $rot_tmp['text'];
            }
        }


        $schools_req = $this->model->getAllActiveSchools();
        $this->schools[0] = vars('preselect_option');
        if ($schools_req instanceof mysqli_result) {
            while ($school = $schools_req->fetch_assoc()) {
                $this->schools[$school['id']] = (string) $school['name'];
            }
        }

        $ls_kenn_req = $this->model->getActiveLehrstuhlWithKennzahlenReq();
        $this->ls_kennzahlen[0] = '-';
        if ($ls_kenn_req instanceof mysqli_result) {
            while ($ls_k = $ls_kenn_req->fetch_assoc()) {
                $this->ls_kennzahlen[$ls_k['id']] = (string) $ls_k['name'];
            }
        }

        $this->deputat_options = [0 => vars('no'), 1 => vars('yes')];
        $this->kennzahlen_options = [0 => vars('no'), 1 => vars('yes')];
        $this->central_teaching_options = [0 => vars('no'), 1 => vars('yes')];

    }

    /**
     * @param array{
     *     get?: array<string, mixed>,
     *     post?: array<string, mixed>,
     *     db?: array<string, mixed>
     * } $request
     */
    public function handleRequest(array $request): void
    {
        if (isset($request['get']['overview'])) {
            $this->lehrstuehleOverview();
        }
        if (isset($request['get']['export'])) {
            $this->lehrstuehleExport();
        }
        if (isset($request['get']['department'])) {
            if (isset($request['get']['del_dep'])) {
                $this->lehrstuehleDeleteDepartment();
            }
            if (isset($request['get']['edit_dep'])) {
                $this->lehrstuehleEditDepartment();
            }
            if (!isset($request['get']['edit_dep']) and !isset($request['get']['del_dep'])) {
                $this->lehrstuehleOverviewDepartment();
            }
        }
        if (isset($request['get']['del'])) {
            $this->lehrstuehleDelete();
        }
        if (isset($request['get']['edit'])) {
            $this->lehrstuehleEdit();
        }
        if (!isset($request['get']['edit']) and
            !isset($request['get']['del']) and
            !isset($request['get']['overview']) and
            !isset($request['get']['department']) and
            !isset($request['get']['export'])) {
            $this->lehrstuehlePageOverview($request);
        }
    }

    private function lehrstuehleOverview(): void
    {
        global $request;
        /** @var mysqli_result|false $result */
        $totalItems = $this->model->countActiveChairs();
        $entriesPerPage = 10;
        $page = $request['get']['page'] ?? 1;
        $offset = ($page - 1) * $entriesPerPage;
        $totalPages = ceil($totalItems / $entriesPerPage);

        $result = $this->model->getActiveLehrstuhlList($entriesPerPage, $offset);

        $lehrstuhlList = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                /** @var array<string, string> $row */
                $lehrstuhlList[] = $row;
            }
        }

        $pagination = '';
        // Pagination links
        if ($totalPages > 1) {
            $baseUrl = $this->url_lang . $this->file_url . 'overview';

            $pagination .= '<nav aria-label="Page navigation" class="pagination">';
            $pagination .= '<ul class="pagination">';

            // Previous button
            if ($page > 1) {
                $pagination .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=1"><span aria-hidden="true">&laquo;</span></a></li>';
            }

            // Determine page range
            $range = 4;
            $start = $page - $range;
            $end = $page + $range;

            if ($start < 1) {
                $start = 1;
                $end = min($start + ($range * 2), $totalPages);
            }
            if ($end > $totalPages) {
                $end = $totalPages;
                $start = max($end - ($range * 2), 1);
            }

            // Page links
            for ($i = $start; $i <= $end; $i++) {
                $active = ($i == $page) ? "active bg-light" : "";
                $pagination .= '<li class="page-item ' . $active . '">';
                $pagination .= '<a class="page-link ' . $active . '" href="' . $baseUrl . '?page=' . $i . '">' . $i . '</a>';
                $pagination .= '</li>';
            }

            // Next button
            if ($page < $totalPages) {
                $pagination .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=' . $totalPages . '"><span aria-hidden="true">&raquo;</span></a></li>';
            }

            $pagination .= '</ul>';
            $pagination .= '</nav>';
        }

        /** @var array<int, array<string, string>> $lehrstuhlList */
        $this->view->renderLehrstuhlList($lehrstuhlList, $pagination);
    }

    private function lehrstuehleExport(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Set headers
        $sheet->setCellValue('A1', html_entity_decode((string) vars('name'), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $sheet->setCellValue('B1', html_entity_decode((string) vars('department'), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $sheet->setCellValue('C1', html_entity_decode((string) vars('label'), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $sheet->setCellValue('D1', html_entity_decode((string) vars('org_num'), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $sheet->setCellValue('E1', html_entity_decode((string) vars('lrz'), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $sheet->setCellValue('F1', html_entity_decode((string) vars('leitung'), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $sheet->setCellValue('G1', 'TUM ID');

        // Style the header row
        $headerStyle = [
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DDDDDD']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
        ];
        $sheet->getStyle('A1:G1')->applyFromArray($headerStyle);
        $activeLehrstuhlList = $this->model->getActiveLehrstuhlList();

        // Add data to the spreadsheet
        // Write data to spreadsheet
        if ($activeLehrstuhlList instanceof mysqli_result) {

            $row = 2;
            while ($lst = $activeLehrstuhlList->fetch_assoc()) {
                $sheet->setCellValue('A' . $row, $lst['name']);
                $sheet->setCellValue('B' . $row, $lst['department']);
                $sheet->setCellValue('C' . $row, $lst['web']);
                $sheet->setCellValue('D' . $row, $lst['tumonline_orgid']);
                $sheet->setCellValue('E' . $row, $lst['lrz']);
                $sheet->setCellValue('F' . $row, $lst['leitung']);
                $sheet->setCellValue('G' . $row, $lst['username']);
                $row++;
            }
        }


        // Auto-size columns
        foreach (range('A', 'F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Set the content type and disposition
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="lehrstuhl_export.xlsx"');
        header('Cache-Control: max-age=0');

        // Create Xlsx writer and save to php://output
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }


    private function lehrstuehleDeleteDepartment(): void
    {
        global $request;
        $department = $this->model->getDepartmentById($request['db']['del_dep']);
        $assigned_chair = $this->model->countActiveChairsByDepartmentId($request['db']['del_dep']);

        /* prevent deletion of non_empty dep */
        if ($assigned_chair > 0) {
            $_SESSION['error'] = vars('not_allowed_department');
            redirect($this->url_lang . $this->file_url . 'department');
        }

        $del_dep_form = new PolyForm();
        echo content(24);
        echo '<h2>'.vars('delete_department').'</h2>';

        $title = is_array($department) && isset($department['title']) ? $department['title'] : vars('unknown');
        $tumonline = is_array($department) && isset($department['tumonline']) ? $department['tumonline'] : '';
        echo '<p>' . vars('should_the') . ' ' . vars('department') . ' <strong>"' .
            $title . ' (' . $tumonline . ')"</strong> ' . vars('confirm_delete') . '</p>';

        $del_dep_form->initialize($this->url_lang . $this->file_url.'department/?del_dep='.$request['get']['del_dep'], 'deleted');
        $del_dep_form->transact(vars('delete_department'), $this->url_lang . $this->file_url.'department');

        if ($del_dep_form->isFilled()) {
            $this->model->deactivateDepartmentById($request['db']['del_dep']);
            $_SESSION['success'] = vars('department_deleted');
            redirect($this->url_lang . $this->file_url.'department');
        }
    }
    private function lehrstuehleEditDepartment(): void
    {
        global $request;
        $fields = ['title', 'title_short', 'internal', 'tumonline', 'org_id'];
        foreach ($fields as $tmp_arr) {
            $reqdep[$tmp_arr] = $request['post'][$tmp_arr] ?? '';
        }

        if ($request['db']['edit_dep'] > 0) {
            $depdata = $this->model->getActiveDepartmentById($request['db']['edit_dep']);
            if ($depdata instanceof mysqli_result) {
                if ($depdata->num_rows == 1) {
                    $reqdep = $depdata->fetch_assoc();
                }
            } else {
                $_SESSION['error'] = vars('department_not_exist');
                redirect($this->url_lang.$this->file_url.'department');

            }
        }

        if (!is_array($reqdep)) {
            $reqdep = array_fill_keys(['title', 'title_short', 'internal', 'tumonline', 'org_id'], '');
        }

        $reqdep['internal'] = [$reqdep['internal']];
        // #723 Core Function: Changes in Department page and form
        $text_field_validation = fn ($value) => (empty($value) || strlen((string)$value) > 255) ? vars('enter_valid_data') : 0; // should we make these public part of Polyform class?
        $integer_field_validation = fn ($value) => (empty($value) || !ctype_digit((string)$value) || (int)$value <= 0) ? vars('enter_valid_data') : 0;
        $orgIdValidation = function ($value) {
            if (empty($value) or strlen((string) $value) != 7) {
                return vars('enter_valid_data');
            }
            return 0;
        };

        $empty_validation = function ($value) {
            if (empty($value)) {
                return  vars('school_empty');
            }
            return 0;
        };

        $edit_lst_form =  $this->view->renderDepartmentForm(
            $reqdep,
            $text_field_validation,
            $integer_field_validation,
            $orgIdValidation,
            $empty_validation,
            $this->schools
        );

        if ($edit_lst_form->isFilled()) {
            $this->model->saveDepartment($request);

            $_SESSION['success'] = vars('lehrstuhl_edited');
            redirect($this->url_lang.$this->file_url.'department');
        }

    }

    private function lehrstuehleOverviewDepartment(): void
    {
        global $request;
        $totalItems = $this->model->countAllActiveDepartments();
        $entriesPerPage = 1;
        $page = $request['get']['page'] ?? 1;
        $offset = ($page - 1) * $entriesPerPage;
        $totalPages = ceil($totalItems / $entriesPerPage);


        $dep_req = $this->model->getAllActiveDepartments($entriesPerPage, $offset);

        if ($dep_req instanceof mysqli_result) {
            $pagination = '';
            // Pagination links
            if ($totalPages > 1) {
                $baseUrl = $this->url_lang . $this->file_url . 'department';

                $pagination .= '<nav aria-label="Page navigation" class="pagination">';
                $pagination .= '<ul class="pagination">';

                // Previous button
                if ($page > 1) {
                    $pagination .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=1"><span aria-hidden="true">&laquo;</span></a></li>';
                }

                // Determine page range
                $range = 4;
                $start = $page - $range;
                $end = $page + $range;

                if ($start < 1) {
                    $start = 1;
                    $end = min($start + ($range * 2), $totalPages);
                }
                if ($end > $totalPages) {
                    $end = $totalPages;
                    $start = max($end - ($range * 2), 1);
                }

                // Page links
                for ($i = $start; $i <= $end; $i++) {
                    $active = ($i == $page) ? "active bg-light" : "";
                    $pagination .= '<li class="page-item ' . $active . '">';
                    $pagination .= '<a class="page-link ' . $active . '" href="' . $baseUrl . '?page=' . $i . '">' . $i . '</a>';
                    $pagination .= '</li>';
                }

                // Next button
                if ($page < $totalPages) {
                    $pagination .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=' . $totalPages . '"><span aria-hidden="true">&raquo;</span></a></li>';
                }

                $pagination .= '</ul>';
                $pagination .= '</nav>';
            }
            $this->view->renderDepartmentList($dep_req, $this->schools, $pagination);
        } else {
            $_SESSION['error'] = vars('error');
            redirect($this->url_lang . $this->file_url);
        }
    }

    private function lehrstuehleDelete(): void
    {
        global $request;
        $lehrstuhl = $this->model->getLehrstuhlById($request['db']['del']);
        $user = $this->model->getUserOrgById($request['db']['user_id']);


        /* prevent deletion of admin-org */
        if (
            is_array($user) && isset($user['org']) &&
            is_array($lehrstuhl) && isset($lehrstuhl['lrz']) &&
            $user['org'] == $lehrstuhl['lrz']
        ) {
            $_SESSION['error'] = vars('not_allowed_department');
            redirect($this->url_lang . $this->file_url);
        }

        /** @var array{name: string, lrz: string} $lehrstuhl */
        $del_lst_form =  $this->view->renderDeleteLehrstuhlForm($lehrstuhl);

        if ($del_lst_form->isFilled()) {

            $comment = "deleted lrz: " . $lehrstuhl['lrz'];
            $this->model->deactivateLehrstuhl($request['db']['del'], $comment);

            $_SESSION['success'] = vars('lehrstuhl_deleted');
            redirect($this->url_lang . $this->file_url);
        }

    }


    private function lehrstuehleEdit(): void
    {
        global $request;
        $editRaw = $request['db']['edit'] ?? 0;
        $editId = is_numeric($editRaw) ? (int)$editRaw : 0;
        $fields = ['name', 'shortname', 'department', 'leitung_id', 'manager', 'leitung_new', 'manager_new', 'web', 'lrz', 'tumonline_orgid', 'kostenstelle', 'organisationseinheit', 'orgeinheit_kuerzel', 'central_teaching', 'deputat_req', 'kennzahlen_req', 'codeofconduct', 'kennzahlen_delegate', 'weight_rotation', 'drittmittelantraege_req', 'mailpattern', 'dns_zone','comment', 'praktikum', 'modulemanagement', 'masterbi', 'project_studies', 'projectstudiesoffer', 'rights', 'awards', 'lehrauftraege', 'evaluation', 'thesis', 'thesisoffer', 'hiwis', 'rotationlists'];

        $reqlst = [];
        foreach ($fields as $tmp_arr) {
            $reqlst[$tmp_arr] = $request['post'][$tmp_arr] ?? '';
        }


        $rot_sel = [];
        $chair_head = ["id" => "", "firstname" => "", "lastname" => "", "username" => ""];
        $chair_manager = ["id" => "", "firstname" => "", "lastname" => "", "username" => ""];

        if ($editId > 0) {
            $lstdata = $this->model->getActiveLehrstuhlById($editId);

            if ($lstdata instanceof mysqli_result && $lstdata->num_rows == 1) {

                $tmp = $lstdata->fetch_assoc();
                if (is_array($tmp)) {
                    $reqlst = $tmp;
                    $reqlst['leitung_new'] = '';
                    $reqlst['manager_new'] = '';
                }

                #ROTATIONS

                $rotsel_res = $this->model->getRotationIdByLehrstuhlId($editId);
                if ($rotsel_res instanceof mysqli_result) {
                    while ($rotsel_tmp = $rotsel_res->fetch_assoc()) {
                        $rot_sel[] = $rotsel_tmp['rotation_id'];
                    }
                }
                $reqlst['rotation'] = $request['post']['rotation'] ?? $rot_sel;

                #HEAD
                $leitungId = isset($reqlst['leitung_id']) && is_numeric($reqlst['leitung_id']) ? (int)$reqlst['leitung_id'] : 0;
                $head_req = $this->model->getUserById($leitungId);
                if ($head_req instanceof mysqli_result && $head_req->num_rows === 1) {
                    $tmp = $head_req->fetch_assoc();
                    if (is_array($tmp)
                        && isset($tmp['firstname'], $tmp['lastname'], $tmp['username'])
                        && is_string($tmp['firstname']) && is_string($tmp['lastname']) && is_string($tmp['username'])
                    ) {
                        $chair_head['firstname'] = $tmp['firstname'];
                        $chair_head['lastname'] = $tmp['lastname'];
                        $chair_head['username'] = $tmp['username'];
                    }
                }
                #MANAGER
                $managerId = isset($reqlst['manager']) && is_numeric($reqlst['manager']) ? (int)$reqlst['manager'] : 0;
                $mgt_req = $this->model->getUserById($managerId);
                if ($mgt_req instanceof mysqli_result && $mgt_req->num_rows === 1) {
                    $tmp = $mgt_req->fetch_assoc();
                    if (is_array($tmp)
                        && isset($tmp['firstname'], $tmp['lastname'], $tmp['username'])
                        && is_string($tmp['firstname']) && is_string($tmp['lastname']) && is_string($tmp['username'])
                    ) {
                        $chair_manager['firstname'] = $tmp['firstname'];
                        $chair_manager['lastname'] = $tmp['lastname'];
                        $chair_manager['username'] = $tmp['username'];
                    }
                }
            } else {
                $_SESSION['error'] = vars('chair_not_exist');
                redirect($this->url_lang . $this->file_url);
            }
        }

        $edit_lst_form = new PolyForm();

        $departmentValidation = function ($value) {
            $departments = [];
            $fa_req = $this->model->getAllActiveDepartments();
            if ($fa_req instanceof mysqli_result) {
                while ($fa_tmp = $fa_req->fetch_assoc()) {
                    $departments[$fa_tmp['id']] = $fa_tmp['title'];
                }
            }
            return (empty($value) || !array_key_exists($value, $departments)) ? 1 : 0;
        };

        $leitung_new_validation = function ($value) {
            if ($value != '') {
                if (valid_email($value)) {
                    if ((validate_ldap_user($value))) {
                        return 0;
                    } else {
                        return vars('enter_valid_data');
                    }
                } else {
                    return vars('enter_valid_data');
                }
            }
            return 0;
        };

        $manager_new_validation = function ($value) {
            if ($value) {
                if (!validate_ldap_user($value)) {
                    return 1;
                }
            }
            return 0;
        };

        $webValidation = function ($value) use ($request) {
            if (!empty($value)) {
                $check_web = $this->model->getLehrstuhlByWeb($value);
                if ($check_web instanceof mysqli_result && $check_web->num_rows === 1) {
                    $check_web_ls = $check_web->fetch_assoc();
                    if (is_array($check_web_ls) && $check_web_ls['id'] != $request['db']['edit']) {
                        return 1;
                    }
                }
            }
            return 0;
        };

        $lrzValidation =    function ($value) {
            if (empty($value) or strlen((string) $value) != 7) {
                return 1;
            }
            return 0;
        };

        $edit_lst_form = $this->view->renderlehrstuehleEdit(
            $edit_lst_form,
            $editId,
            $reqlst,
            $departmentValidation,
            $this->departments,
            $chair_head,
            $leitung_new_validation,
            $chair_manager,
            $manager_new_validation,
            $webValidation,
            $lrzValidation,
            $this->deputat_options,
            $this->kennzahlen_options,
            $this->ls_kennzahlen,
            $this->rotation_lang
        );

        if ($edit_lst_form->isFilled()) {
            $userId = (is_array($this->userdata) && isset($this->userdata['id']))
                ? (int)$this->userdata['id']
                : 0;

            $user = $this->model->getUserOrgById($userId);
            /* prevent changing of admin-org */
            if (is_array($user) && isset($user['org'], $reqlst['lrz'], $request['post']['lrz']) &&
                $user['org'] === $reqlst['lrz'] && $reqlst['lrz'] !== $request['post']['lrz']
            ) {
                $_SESSION['error'] = vars('not_allowed_department');
                redirect($this->url_lang . $this->file_url);
            }


            $this->model->beginTransaction();

            $isEdit = $editId > 0;


            if (!$editId) {
                $existingId = $this->model->checkLrzExists($request['db']['lrz']);
                if ($existingId !== null) {
                    $_SESSION['error'] = vars('lehrstuhl_already_exist');
                    redirect($this->url_lang . $this->file_url . 'edit/' . $existingId);
                }
            }

            $data = [
                'lrz' => $request['db']['lrz'],
                'name' => $request['db']['name'],
                'shortname' => $request['db']['shortname'],
                'department' => $request['db']['department'],
                'web' => $request['db']['web'],
                'mailpattern' => $request['db']['mailpattern'],
                'dns_zone' => $request['db']['dns_zone'],
                'tumonline_orgid' => (int)$request['db']['tumonline_orgid'],
                'kostenstelle' => $request['db']['kostenstelle'],
                'organisationseinheit' => (int)$request['db']['organisationseinheit'],
                'orgeinheit_kuerzel' => (int)$request['db']['orgeinheit_kuerzel'],
                'central_teaching' => $request['db']['central_teaching'],
                'deputat_req' => $request['db']['deputat_req'],
                'kennzahlen_req' => $request['db']['kennzahlen_req'],
                'codeofconduct' => $request['db']['codeofconduct'],
                'drittmittelantraege_req' => $request['db']['drittmittelantraege_req'],
                'praktikum' => $request['db']['praktikum'],
                'modulemanagement' => $request['db']['modulemanagement'],
                'masterbi' => $request['db']['masterbi'],
                'project_studies' => $request['db']['project_studies'],
                'projectstudiesoffer' => $request['db']['projectstudiesoffer'],
                'rights' => $request['db']['rights'],
                'awards' => $request['db']['awards'],
                'evaluation' => $request['db']['evaluation'],
                'thesis' => $request['db']['thesis'],
                'thesisoffer' => $request['db']['thesisoffer'],
                'hiwis' => $request['db']['hiwis'],
                'lehrauftraege' => $request['db']['lehrauftraege'],
                'rotationlists' => $request['db']['rotationlists'],
                'comment' => $request['db']['comment']
            ];

            // LDAP validation
            $leitung_new = ((int)$reqlst['leitung_id'] > 0 && validate_ldap_user($request['db']['leitung_new']) === 0)
                ? (int)$reqlst['leitung_id']
                : validate_ldap_user($request['db']['leitung_new']);

            $manager_new = ((int)$reqlst['manager'] > 0 && validate_ldap_user($request['db']['manager_new']) === 0)
                ? (int)$reqlst['manager']
                : validate_ldap_user($request['db']['manager_new']);

            if ($leitung_new) {
                $data['leitung_id'] = $leitung_new;
            }
            if ($manager_new) {
                $data['manager'] = $manager_new;
            }

            $data['weight_rotation'] = ($request['db']['rotationlists'] == 1)
                ? (float)str_replace(',', '.', $request['db']['weight_rotation'])
                : 1.0;

            $data['kennzahlen_delegate'] = ($request['db']['kennzahlen_req'] == 0)
                ? $request['db']['kennzahlen_delegate']
                : 0;

            $success = $this->model->saveLehrstuhl($data, $isEdit, $editId);

            if (!$success) {
                $this->model->rollback();
                $_SESSION['error'] = vars('error');
                redirect($this->url_lang . $this->file_url . $request['db']['department']);
            }

            if (!$isEdit) {
                $editId = $this->model->getInsertId();
            } else {
                $this->model->deleteRotationAssigned($editId);
            }

            if (!empty($request['db']['rotation']) && $request['db']['rotationlists'] == 1) {
                $this->model->insertRotationAssigned($editId, $request['db']['rotation']);
            }

            $this->model->commit();

            $_SESSION['success'] = $isEdit ? vars('lehrstuhl_edited') : vars('lehrstuhl_created');
            redirect($this->url_lang . $this->file_url . $request['db']['department']);

        }
    }

    /**
     * @param array{
     *     get?: array<string, mixed>
     * } $request
     */

    private function lehrstuehlePageOverview(array $request): void
    {
        $department_request = $this->model->getAllActiveDepartments();
        $myDepartment = [];
        if ($department_request instanceof mysqli_result) {
            while ($fa_assoc = $department_request->fetch_assoc()) {
                $id = (int)$fa_assoc['id'];

                $myDepartment[$id] = [
                    'title_short' => (string)$fa_assoc['title_short'],
                    'title' => (string)$fa_assoc['title'],
                ];
            }
        } else {
            $_SESSION['error'] = vars('error');
            redirect($this->url_lang . $this->file_url);
        }

        $view = 1;
        if (isset($request['get']['v']) && is_numeric($request['get']['v'])) {
            $v = (int)$request['get']['v'];
            if (array_key_exists($v, $myDepartment)) {
                $view = $v;
            }
        }

        $totalItems = $this->model->countActiveChairsByDepartmentId($view);
        $entriesPerPage = 10;
        $page = $request['get']['page'] ?? 1;
        $offset = ($page - 1) * $entriesPerPage;
        $totalPages = ceil($totalItems / $entriesPerPage);

        $lstrequest	= $this->model->getActiveLehrstuhlByDepartment($view, $entriesPerPage, $offset);

        $pagination = '';
        // Pagination links
        if ($totalPages > 1) {
            $baseUrl = $this->url_lang . $this->file_url . '/' . $view;

            $pagination .= '<nav aria-label="Page navigation" class="pagination">';
            $pagination .= '<ul class="pagination">';

            // Previous button
            if ($page > 1) {
                $pagination .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=1"><span aria-hidden="true">&laquo;</span></a></li>';
            }

            // Determine page range
            $range = 4;
            $start = $page - $range;
            $end = $page + $range;

            if ($start < 1) {
                $start = 1;
                $end = min($start + ($range * 2), $totalPages);
            }
            if ($end > $totalPages) {
                $end = $totalPages;
                $start = max($end - ($range * 2), 1);
            }

            // Page links
            for ($i = $start; $i <= $end; $i++) {
                $active = ($i == $page) ? "active bg-light" : "";
                $pagination .= '<li class="page-item ' . $active . '">';
                $pagination .= '<a class="page-link ' . $active . '" href="' . $baseUrl . '?page=' . $i . '">' . $i . '</a>';
                $pagination .= '</li>';
            }

            // Next button
            if ($page < $totalPages) {
                $pagination .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=' . $totalPages . '"><span aria-hidden="true">&raquo;</span></a></li>';
            }

            $pagination .= '</ul>';
            $pagination .= '</nav>';
        }

        if ($lstrequest instanceof mysqli_result) {
            $this->view->renderLehrstuehlePageOverview($myDepartment, $view, $lstrequest, $pagination);
        } else {
            $_SESSION['error'] = vars('error');
            redirect($this->url_lang . $this->file_url);
        }

    }


}
