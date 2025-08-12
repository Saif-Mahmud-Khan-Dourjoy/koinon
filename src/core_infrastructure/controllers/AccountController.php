<?php

namespace koinon\core_infrastructure\controllers;

use koinon\core_infrastructure\models\AccountModel;
use koinon\core_infrastructure\views\AccountView;
use mysqli_result;

readonly class AccountController
{
    /**
     * @param array<string, mixed> $userdata
     */
    public function __construct(private AccountModel $model, private AccountView $view, private string $url_lang, private array $userdata)
    {
    }

    /**
     * @param array<string, array<string,string|int>> $request
     */
    public function processRequest(array $request, int $time): void
    {

        $request['post']['edited'] ??= '';
        $request['get']['edit'] ??= '';
        $request['post']['chair_edited'] ??= '';


        if ($request['post']['chair_edited'] === 'true') {
            $this->updateChairInformation($request);
            return;
        }

        if ($request['post']['edited'] == 'true') {
            $this->updateEmailPreferences($request);
            return;
        }

        if (isset($request['post']['new_org']) || isset($request['db']['new_org'])) {
            $this->changeOrganization($request, $time);
            return;
        }

        if ($request['get']['edit'] != 'data') {
            $this->displayAccountPage();
        }
    }

    /**
     * @param array<string, array<string,string|int>> $request
     */

    public function updateEmailPreferences(array $request): void
    {
        $success = $this->model->updateEmailPreference(
            (int)$request['db']['user_id'],
            (string)$request['db']['instant_email']
        );

        if ($success) {
            $_SESSION['success'] = vars('success');
        } else {
            $_SESSION['error'] = vars('db_error');
        }

        redirect($this->url_lang . 'Mein-Account');
    }

    /**
     * @param array<string, array<string,string|int>> $request
     * @param int $time
     */
    private function changeOrganization(array $request, int $time): void
    {
        $orgExists = $this->model->checkOrganizationAccess(
            (int)$request['db']['org']
        );

        if ($orgExists) {
            $this->model->updateLastUsedOrganization($time, (int)$request['db']['org']);
            $_SESSION['success'] = vars('new_chair');
        } else {
            $_SESSION['error'] = vars('org_not_found');
        }

        redirect($this->url_lang . 'Mein-Account');
    }


    private function displayAccountPage(): void
    {
        global $request, $reqlst;

        $userData = $this->model->getUserData();


        $organizations = $this->model->getUserOrganizations();


        $emailPreference = $this->model->getEmailPreference();

        $selectedOrgId = $organizations['lastUsedId'];
        if ($selectedOrgId === 0) {
            foreach ($organizations['bySchool'] as $schoolOrgs) {
                if (!empty($schoolOrgs)) {
                    $selectedOrgId = $schoolOrgs[0]['id'];
                    break;
                }
            }
        }

        $chairData = $this->model->getLehrstuhlInfoById($selectedOrgId);

        $reqlst = [
            'leitung_new'   => $request['post']['leitung_new'] ?? "",
            'web'           => $request['post']['web'] ?? "",
            'kostenstelle'  => $request['post']['kostenstelle'] ?? ""
        ];

        $viewData = [
            'userData' => $userData,
            'organizations' => $organizations,
            'emailPreference' => $emailPreference,
            'yesno_options' => [1 => vars('yes'), 0 => vars('no')],
            'url_lang' => $this->url_lang,
            'chair_data' => $chairData
        ];

        $leitung_new_validation = function ($value) {
            if ($value != '') {
                if (valid_email($value)) {
                    if ((validate_ldap_user($value))) {
                        return 0;
                    } else {
                        return vars('chair_head_req');
                    }
                } else {
                    return vars('chair_head_req');
                }
            }
            return 0;
        };

        $webValidation = function ($value) use ($request) {
            if (!empty($value)) {
                if (!str_contains($value, 'tum.de')) {
                    return vars('homepage_req');
                }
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

        $this->view->renderAccountPage($viewData, $leitung_new_validation, $webValidation, $this->userdata);
    }

    /**
     * @param array{post: array<string, mixed>} $request
     */
    public function updateChairInformation(array $request): void
    {

        $leitung_new = $request['post']['leitung_new'] ?? '';
        $web = $request['post']['web'] ?? '';
        $kostenstelle = $request['post']['kostenstelle'] ?? '';

        $leitung_id = null;
        if (!empty($leitung_new)) {
            $leitung_id = validate_ldap_user($leitung_new);
            if (!$leitung_id) {
                $_SESSION['error'] = vars('chair_head_req');
                redirect($this->url_lang . 'Mein-Account');
            }
        }

        if (!empty($web) && !str_contains((string) $web, 'tum.de')) {
            $_SESSION['error'] = vars('homepage_req');
            redirect($this->url_lang . 'Mein-Account');
        }

        if (!preg_match('/^\d{10}$/', $kostenstelle)) {
            $_SESSION['error'] = vars('kostenstelle_req');
            redirect($this->url_lang . 'Mein-Account');
        }

        $updateData = [
            'id' => $request['post']['chair_id'],
            'web' => $web,
            'kostenstelle' => $kostenstelle,
        ];

        if ($leitung_id) {
            $updateData['leitung_id'] = $leitung_id;
        }

        $success = $this->model->updateChairData($updateData);

        if ($success) {
            $_SESSION['success'] = vars('success');
        } else {
            $_SESSION['error'] = vars('error');
        }

        redirect($this->url_lang . 'Mein-Account');
    }
}
