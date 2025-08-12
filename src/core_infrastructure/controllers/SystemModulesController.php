<?php

namespace koinon\core_infrastructure\controllers;

use koinon\core_infrastructure\models\SystemModulesModel;
use koinon\core_infrastructure\views\SystemModulesView;
use mysqli_result;

class SystemModulesController
{
    public function __construct(protected SystemModulesView $view, protected SystemModulesModel $model, protected string $url_lang, protected string $file_url, protected int $user_type)
    {
    }
    /**
     * Handles the request for the system modules.
     *
     * @param array<string, array<string,string|int|null>> $request The request data.
     */
    public function handleRequest(array $request): void
    {
        if (isset($request['get']['change'])) {
            $menu_req = $this->model->getActiveFromSchoolMenu($request);
            if (!$menu_req) {
                $this->view->sessionRedirect($this->url_lang, $this->file_url, 'error', vars('not_found'));
            } else {
                $this->view->sessionRedirect($this->url_lang, $this->file_url, 'success', vars('module_modified'));
            }
        } else {
            $this->handleElse($request);
        }
    }
    /**
     * Handles the request when no 'change' parameter is present.
     *
     * @param array<string, array<string,string|int|null>> $request The request data.
     */
    public function handleElse(array $request): void
    {
        if (!isset($_SESSION['view_school'])) {
            $_SESSION['view_school'] = 0;
        }

        $request['sess']['view_school'] = $_SESSION['view_school'];

        /* @var  array<int|string, string|null> $schools */
        $schools = [];
        /* @var array<int|string, array<string|int, string|null>> $school_menus */
        $school_menus = [];

        $result = $this->model->getSchools((int)$this->user_type);
        if (!($result instanceof mysqli_result)) {
            $_SESSION['error'] = vars('database_error');
            redirect($this->url_lang . $this->file_url);
            return;
        }

        while ($row = $result->fetch_assoc()) {
            $id = $row['id'];
            $name = $row['name'];
            $schools[$id] = (string)$name;
            $school_menus[$id] = [
                'school_name' => $name,
                'modules' => []
            ];
        }

        if (isset($request['get']['school'])) {
            $selected = $request['get']['school'];
            if ($selected === '0' || array_key_exists($selected, $schools)) {
                $_SESSION['view_school'] = $request['sess']['view_school'] = $selected;
            }
        }

        /** @var int|string|null $school_id_req */
        $school_id_req = $request['sess']['view_school'];
        $school_id = !is_null($school_id_req) ? (int)$request['sess']['view_school'] : 0;
        $selected_school = $school_id !== 0 ? " AND s.id=$school_id" : '';


        //$selected_school = (isset($request['sess']['view_school']) && $request['sess']['view_school'] != 0) ? ' AND s.id=' . $request['sess']['view_school'] : '';
        $school_menu_req = $this->model->getFromSelectedSchools($selected_school);
        if (!($school_menu_req instanceof mysqli_result)) {
            $_SESSION['error'] = vars('database_error');
            redirect($this->url_lang . $this->file_url);
            return;
        }
        while ($row = $school_menu_req->fetch_assoc()) {

            $school_menus[$row['school_id']]['modules'][] = $row;
        }
        $this->view->renderView($this->user_type, $schools, $school_menus, $this->url_lang, $this->file_url);
    }

}
