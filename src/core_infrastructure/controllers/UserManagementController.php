<?php

namespace koinon\core_infrastructure\controllers;

use DateMalformedStringException;
use DateTime;
use koinon\core_infrastructure\models\UserManagementModel;
use koinon\core_infrastructure\views\UserManagementView;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PolyForm;

class UserManagementController
{
    /**
     * @var array<int|string, string>
     */
    private readonly array $userright_array;
    /**
     * @var array<int|string, string>
     */
    private array $all_userright_array;
    /**
     * @var array<int|string, scalar|null>
     */
    private readonly array $school_options;
    /**
     * @var array<int|string, string>
     */
    private readonly array $lst;
    /**
     * @var array<int|string, float|int|string|null>
     */
    private readonly array $lst_lrztoid;
    /**
     * @var array<int|string, string>
     */
    private readonly array $study_programs;
    /**
     * @var array<int|string, array<string, array<int|string, string>|float|int|string|null>>
     */
    private readonly array $buendel_study_programs;
    private readonly int|string $views;
    public function __construct(protected UserManagementView $view, protected UserManagementModel $model, protected string $url_lang, protected string $file_url)
    {
        global $request;

        $this->model->disableDeprecatedRights();
        $this->userright_array = $this->model->getUserRights();
        $this->all_userright_array = $this->model->getUserRights(false);
        $this->all_userright_array[3] = vars('examiner');
        $this->school_options = $this->model->getSchoolOptions();
        $chairOptions = $this->model->getChairOptions();
        $this->lst = $chairOptions['lst'];
        $this->lst_lrztoid = $chairOptions['lst_lrztoid'];
        $this->study_programs = $this->model->getStudyPrograms();
        $this->buendel_study_programs = $this->model->getBuendelStudyPrograms();

        $this->views = (isset($request['get']['v']) && array_key_exists((string)$request['get']['v'], $this->userright_array))
            ? (string)$request['get']['v'] : 2;
    }

    /**
     * @param array<string, array<string,string|int>> $request
     * @return void
     * @throws DateMalformedStringException
     */
    public function handleRequest(array $request): void
    {
        global $userdata;
        if (!isset($request['get']['edit']) and !isset($request['get']['del']) and !isset($request['get']['add']) and !isset($request['get']['check-user']) and !isset($request['get']['overview']) and !isset($request['get']['export'])) {
            $entriesPerPage = 25;
            $page = $request['get']['page'] ?? 1;
            $offset = ($page - 1) * $entriesPerPage;

            $overviewQuery = $this->model->queryUserOverview($this->views, $entriesPerPage, $offset);
            $totalItems = $overviewQuery['user_count'];
            $totalPages = ceil($totalItems / $entriesPerPage);
            $pagination = '';
            // Pagination links
            if ($totalPages > 1) {
                $baseUrl = $this->url_lang . $this->file_url . '/' . $this->views;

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

            $this->view->renderUserOverview($overviewQuery, $this->views, $this->userright_array, $pagination);
        } elseif (isset($request['db']['check-user']) and $userdata['user_type'] > 4) {
            $this->checkUserLdap();
        } elseif (isset($request['db']['del'])) {
            $this->handleDeleteRequest($request);
        } elseif (isset($request['get']['add'])) {
            $this->handleAddRequest($request);
        } elseif (isset($request['get']['edit'])) {
            $this->handleEditRequest($request);
        } elseif (isset($request['get']['overview'])) {
            $this->handleOverviewRequest();
        } elseif (isset($request['get']['export'])) {
            $this->handleOverviewExport();
        }
    }

    public function checkUserLdap(): void
    {
        global $request, $userdata;


        if ($userdata['user_type'] <= 4) {
            redirect($this->url_lang . $this->file_url);
        }

        $view = $this->views;

        $this->view->renderCheckUserForm($request, $view);

        if (isset($request['post']['submit'])) {
            $email = $request['db']['email'] ?? null;
            $matrikel = $request['db']['matrikel'] ?? null;

            $result = $this->model->searchLdapUser($email, $matrikel);

            if (isset($result['success']) && $result['success']) {
                $this->view->renderUserLdapDetails($result['data']);
            } else {
                $_SESSION['error'] = vars($result['error'] ?? 'unknown_error');
                redirect($this->url_lang . $this->file_url . $view . '/check-user');
            }
        }
    }
    /**
     * @param array<string, array<string,string|int>> $request
     * @return void
     */
    private function handleDeleteRequest(array $request): void
    {
        $userIdToDelete = $request['db']['del'];
        $sessionUserId = $request['sess']['user_id'];

        /* @var false|array<string, mixed>|null $currentUser*/
        $currentUser = $this->model->getAdminUserById((int)$userIdToDelete);
        $adminCount = $this->model->countAdminsOfType(4);

        if (
            !$currentUser ||
            $currentUser['user_id'] == $sessionUserId ||
            ($adminCount < 2 && $currentUser['user_type'] == '4')
        ) {
            $_SESSION['error'] = vars('not_allowed');
            redirect($this->url_lang . $this->file_url . $this->views);
            return;
        }

        $form = new PolyForm();
        $form->initialize($this->url_lang . 'Administration/User/' . $this->views . '/del/' . $userIdToDelete, 'deleted');

        $this->view->renderDeleteConfirmation($currentUser, $form, $this->url_lang, $this->file_url, $this->views);

        if ($form->isFilled()) {
            $this->model->softDeleteUser((int)$userIdToDelete, $currentUser['user_id']);
            $_SESSION['success'] = vars('account_deleted');
            redirect($this->url_lang . $this->file_url . $this->views);
        }
    }
    /**
     * @param array<string, array<string,string|int>> $request
     * @return void
     */
    public function handleAddRequest(array $request): void
    {
        global $userdata, $userright_cat;

        $validateEmail = fn ($val) => valid_email($val) ? 0 : vars('valid_email');
        $validateDate = fn ($val) => (DateTime::createFromFormat('d.m.Y', $val)) ? 0 : vars('enter_valid_data');

        $formConfig = [
            'email_validation' => $validateEmail,
            'date_validation' => $validateDate,
        ];

        if (!isset($request['post']['added']) && !isset($request['post']['added_pt2'])) {
            $this->view->renderAddUserEmailForm($formConfig, $this->views, $this->url_lang, $this->file_url);
            return;
        }

        // Step 1
        if (isset($request['post']['added'])) {
            $emailForm = $this->view->renderAddUserEmailForm($formConfig, $this->views, $this->url_lang, $this->file_url);

            if ($emailForm->isFilled()) {
                $email = $request['post']['email'];
                $ldap = $this->model->getLdapUserByEmail((string)$email);

                if (!$ldap || !is_array($ldap)) {
                    $_SESSION['error'] = vars('user_not_found');
                    redirect($this->url_lang . $this->file_url . $this->views . '/add');
                    return;
                }

                $lrz = $ldap['uid'][0];
                if ($this->model->userExistsInAdmin($lrz)) {
                    $id = $this->model->getAdminIdByUsername($lrz);
                    redirect($this->url_lang . $this->file_url . $this->views . '/edit/' . $id);
                    return;
                }

                // Show Step 2 form
                $this->view->renderAddUserDetailsForm(
                    $formConfig,
                    $ldap,
                    $request['post'],
                    $this->lst,
                    $this->lst_lrztoid,
                    $this->school_options,
                    $this->userright_array,
                    $userright_cat,
                    $this->buendel_study_programs,
                    $userdata,
                    $this->views,
                    $this->url_lang,
                    $this->file_url
                );
                return;
            }
        }

        //Step 2 submitted
        if (isset($request['post']['added_pt2'])) {
            // Re-fetch LDAP because email was submitted earlier
            $email = $request['post']['email'] ?? null;
            $ldap = $this->model->getLdapUserByEmail((string)$email);

            if (!$ldap || !is_array($ldap)) {
                $_SESSION['error'] = vars('user_not_found');
                redirect($this->url_lang . $this->file_url . $this->views . '/add');
                return;
            }

            $detailsForm = $this->view->renderAddUserDetailsForm(
                $formConfig,
                $ldap,
                $request['post'],
                $this->lst,
                $this->lst_lrztoid,
                $this->school_options,
                $this->userright_array,
                $userright_cat,
                $this->buendel_study_programs,
                $userdata,
                $this->views,
                $this->url_lang,
                $this->file_url
            );

            if ($detailsForm->isFilled()) {
                $this->model->insertOrUpdateUserAdmin($request, $userdata);
                $this->model->updateUserContactInfo($request);
                $_SESSION['success'] = vars('account_created');
                redirect($this->url_lang . $this->file_url . $this->views);
            }
        }
    }


    /**
     * @param array<string, array<string,string|int>> $request
     * @return void
     * @throws DateMalformedStringException
     */
    public function handleEditRequest(array $request): void
    {
        global $userdata, $userright_cat;

        $adminId = $request['get']['edit'];
        $userType = $userdata['user_type'];


        $restrict_userlist = '';
        if ($userType < 5) {
            $restrict_userlist = ' AND a.user_type<3';
        }

        $userData = $this->model->getUserAdminWithDetails((int)$adminId, $restrict_userlist);

        if (!$userData) {
            $_SESSION['error'] = 'User existiert nicht';
            redirect($this->url_lang . $this->file_url . $this->views);
            return;
        }

        $orgMain = $this->model->getMainOrgForUser($userData['userid']);
        $lstId = $orgMain['org'] ?? 0;
        $orgData = $this->model->getAdditionalOrgsForUser($userData['userid']);


        $userRights = !empty($userData['rights']) ? explode(',', (string)$userData['rights']) : [];
        $userStudyResponsible = !empty($userData['study_responsible']) ? explode(',', (string)$userData['study_responsible']) : [];

        $userMails = $this->model->getUserEmailsFromLdap($userData['username']);


        $assignedSchools = [];
        if ($userData['user_type'] > 4) {
            $assignedSchools = $this->model->getAssignedSchoolsForUser($userData['userid']);
        }

        $validateContactEmail = fn ($data) => valid_email($data) ? 0 : vars('enter_valid_data');

        $validateRightUntil = function ($data) {
            $inputDate = DateTime::createFromFormat('d.m.Y', $data);
            if (!$inputDate) {
                return vars('enter_valid_data');
            }
            $currentDate = new DateTime('today');
            return $inputDate >= $currentDate ? 0 : vars('enter_valid_data');
        };


        $editUserForm = new PolyForm();


        $rightUntilFormatted = '';
        if (!empty($userData['right_until'])) {
            $rightUntilDT = new DateTime($userData['right_until']);
            $rightUntilFormatted = $rightUntilDT->format('d.m.Y');
        }


        $this->view->renderEditUserForm(
            $editUserForm,
            $userData,
            $lstId,
            $orgData,
            $userRights,
            $userStudyResponsible,
            $userMails,
            $assignedSchools,
            $rightUntilFormatted,
            $validateContactEmail,
            $validateRightUntil,
            $this->lst,
            $this->school_options,
            $this->userright_array,
            $userright_cat,
            $this->buendel_study_programs,
            $userType,
            $this->views,
            $this->url_lang,
            $this->file_url
        );


        if ($editUserForm->isFilled()) {
            /** * @var array<string, array<int, string|int|null>|string|float|int|null> $formData
             */
            $formData = $request['db'];

            if ((int)$formData['opt_org'] != $lstId) {
                $this->model->updateMainOrg($userData['userid'], $lstId, (int)$formData['opt_org']);
                $optOrg = $formData['opt_org'];
            } else {
                $optOrg = 0;
            }

            foreach ($orgData as $addorg) {
                if (isset($formData['add_org_' . $addorg['id']]) && (int)$formData['add_org_' . $addorg['id']] != $addorg['org'] && (int)$formData['add_org_' . $addorg['id']] != 0) {
                    $this->model->updateAdditionalOrg((int)$addorg['id'], $userData['userid'], (int)$formData['add_org_' . $addorg['id']]);
                }
                if (!isset($formData['add_org_' . $addorg['id']]) || (int)$formData['add_org_' . $addorg['id']] == 0) {
                    $this->model->deactivateAdditionalOrg((int)$addorg['id'], $userData['userid']);
                }
            }

            if (isset($formData['add_org_new']) && $formData['add_org_new'] > 0) {
                $this->model->addNewOrgForUser($userData['userid'], (int)$formData['add_org_new']);
            }



            if (isset($formData['schools'])) {
                $schools = $formData['schools'];
                $this->model->updateSchoolAssignments($userData['userid'], $assignedSchools, (array)$schools);
            } else {
                $this->model->deactivateAllSchoolsForUser($userData['userid']);
            }

            $userRightsString = '';
            if ($userType > 4 && isset($formData['requserright'])) {

                $userRightsString = implode(',', (array)$formData['requserright']);
            }

            $studyResponsibleString = '';
            if ($userType > 4 && isset($formData['study_responsible'])) {
                $studyResponsibleString = implode(',', (array)$formData['study_responsible']);
            }


            $rightUntil = null;
            if (!empty($formData['right_until'])) {
                $rightUntilDT = DateTime::createFromFormat('d.m.Y', (string)$formData['right_until']);
                if ($rightUntilDT) {
                    $rightUntil = $rightUntilDT->format('Y-m-d');
                }
            }


            $success = $this->model->updateUserAdmin(
                $userData['id'],
                (string)$formData['comment'],
                (int)$optOrg,
                $rightUntil,
                (float)$formData['new_user_type'],
                $userRightsString,
                $studyResponsibleString,
                $userType
            );


            $success = $success && $this->model->updateUserContact(
                $userData['userid'],
                (string)$formData['name'],
                (string)$formData['contact_mail'],
                (string)$formData['phone']
            );

            if ($success) {
                $_SESSION['success'] = vars('account_edited');
            } else {
                $_SESSION['error'] = vars('database_error');
            }

            redirect($this->url_lang . $this->file_url . $this->views);
        }
    }

    /**
     * @param array<int|string, string|scalar|null> $dataArray
     * @param string|null $idString
     * @return string|null
     */
    private function getValuesByIdsAsString(array|null $dataArray, string|null $idString): ?string
    {
        $ids = array_map('intval', explode(',', trim((string) $idString, " ,")));
        $values = [];

        foreach ($ids as $id) {
            if (!is_array($dataArray) || !array_key_exists($id, $dataArray) || is_null($dataArray[$id])) {
                return null;
            }

            $values[] = $dataArray[$id];
        }

        return implode(', ', $values);
    }

    private function handleOverviewRequest(): void
    {
        global $userright_cat, $request;

        $totalItems = $this->model->getActiveUsersCount();
        $entriesPerPage = 25;
        $page = $request['get']['page'] ?? 1;
        $offset = ($page - 1) * $entriesPerPage;
        $totalPages = ceil($totalItems / $entriesPerPage);

        $users = $this->model->getActiveUserslList($entriesPerPage, $offset);
        $schools = $this->model->getSchoolsList();
        $studyPrograms = $this->study_programs;
        $chairs = $this->model->getChairsList();
        $modules = $userright_cat;
        $getValuesByIdsAsString = $this->getValuesByIdsAsString(...);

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

        $this->view->renderUserslList($users, $schools, $studyPrograms, $chairs, $modules, $this->all_userright_array, $getValuesByIdsAsString, $pagination);
    }

    /**
     * @return void
     * @return never-return
     */
    private function handleOverviewExport(): void
    {
        global $userright_cat;
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Set headers
        $sheet->setCellValue('A1', 'User');
        $sheet->setCellValue('B1', html_entity_decode((string) vars('lehrstuhl'), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $sheet->setCellValue('C1', 'User Level');
        $sheet->setCellValue('D1', 'Schools');
        $sheet->setCellValue('E1', 'Modules');
        $sheet->setCellValue('F1', 'Study Programs');
        $sheet->setCellValue('G1', 'Last Active');

        // Style the header row
        $headerStyle = [
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DDDDDD']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
        ];
        $sheet->getStyle('A1:G1')->applyFromArray($headerStyle);
        $activeUsersList = $this->model->getActiveUserslList()['users'];
        $schools_list = $this->model->getSchoolsList();
        $chairs = $this->model->getChairsList();
        $modules = $userright_cat;
        // Add data to the spreadsheet
        // Write data to spreadsheet
        if ($activeUsersList) {

            $row = 2;
            foreach ($activeUsersList as $lst) {
                $name = $lst['lastname'] ? ($lst['lastname'].', '.$lst['firstname']) : '';
                $chair = $lst['orgs'] ?? '';
                $level = $lst['user_type'] ?? '';
                $schools = $lst['school_ids'] ?? '';
                $module = $lst['rights'] ?? '';
                $studyprogram = $lst['study_responsible'] ?? '';
                -
                $last_active = $lst['last_active'] ?? '';
                $sheet->setCellValue('A' . $row, htmlspecialchars_decode($name));
                $sheet->setCellValue('B' . $row, htmlspecialchars_decode($this->getValuesByIdsAsString($chairs, $chair) ?? ''));
                $sheet->setCellValue('C' . $row, htmlspecialchars_decode($this->all_userright_array[$level] ?? $this->all_userright_array[2]));
                $sheet->setCellValue('D' . $row, htmlspecialchars_decode($this->getValuesByIdsAsString((array)$schools_list, $schools) ?? ''));
                $sheet->setCellValue('E' . $row, htmlspecialchars_decode($this->getValuesByIdsAsString($modules, $module) ?? ''));
                $sheet->setCellValue('F' . $row, htmlspecialchars_decode($this->getValuesByIdsAsString($this->study_programs, $studyprogram) ?? ''));
                $sheet->setCellValue('G' . $row, date('d.m.Y', $last_active));
                $row++;
            }
        }


        // Auto-size columns
        foreach (range('A', 'F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Set the content type and disposition
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="UserOverview_'.date('d.m.Y').'.xlsx"');
        header('Cache-Control: max-age=0');

        // Create Xlsx writer and save to php://output
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}
