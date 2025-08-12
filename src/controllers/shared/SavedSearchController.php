<?php

namespace koinon\controllers\shared;

use koinon\models\shared\SavedSearchModel;
use mysqli_ext;

class SavedSearchController
{
    private array $request;
    private readonly SavedSearchModel $model;
    public function __construct(private readonly string $url_lang, private readonly string $file_url, &$request, mysqli_ext $db, private readonly string $modelClass)
    {
        $this->model = new SavedSearchModel($db);
        $this->request = &$request;
    }
    public function saveSearch(array $view_session_params, int $userid): void
    {
        if (!isset($this->request['post']['csrf_token']) || $this->request['post']['csrf_token'] !== $_SESSION['csrf_token']) {
            header($_SERVER['SERVER_PROTOCOL'] . ' 405 Method Not Allowed');
            exit;
        }
        $search = [];

        foreach ($view_session_params as $search_param) {
            $key = str_replace("view_", "", $search_param); // because only in session 'view_' prefix added, usual params don't have it
            if (isset($this->request['db'][$search_param]) && $this->request['db'][$search_param] !== '') {
                $search[$key] = $this->request['db'][$search_param];//but in db array we use already stored values from session, thus with prefix
            } else {
                $search[$key] = 0;
            }
        }
        $search_json = json_encode($search);
        $name = $this->request['db']['search_name'] ?? " Name" . gen_code(1);
        if (isset($_SESSION['edit_search_name']) && isset($_SESSION['edit_search_id'])) { // for editing
            $editSearchName = $this->request['db']['name'];
            $editSearchId = $_SESSION['edit_search_id'];
            $res = $this->model->updateSearch($userid, $editSearchId, $editSearchName, $search_json);
        } else {
            $res = $this->model->saveSearch($userid, $this->modelClass, $name, $search_json);
        }
        if ($res) {
            unset($_SESSION['edit_search_name']);
            unset($_SESSION['edit_search_id']);
            $_SESSION['success'] = vars('saved_search_created');
            redirect($this->url_lang.$this->file_url);
        } else {
            $_SESSION['error'] = vars('db_error');
            redirect($this->url_lang.$this->file_url);
        }
    }

    public function deleteSearch(): void
    {
        //using request[post] for csrf rest params in [db]
        if (!isset($this->request['post']['csrf_token']) || $this->request['post']['csrf_token'] !== $_SESSION['csrf_token']) {
            header($_SERVER['SERVER_PROTOCOL'] . ' 405 Method Not Allowed');
            exit;
        }
        $res = $this->model->deleteSearch($this->request['db']['id']);
        if ($res) {
            $_SESSION['success'] = vars('deleted');
        } else {
            $_SESSION['error'] = vars('db_error');
        }
        redirect($this->url_lang.$this->file_url);
    }
    public function getSavedSearches(int $userid): array
    {
        return $this->model->getSavedSearches($userid, $this->modelClass);
    }

    public function applySavedSearchInFilterPanel(int $search_id): string|bool
    {
        $search = $this->model->getSavedSearchById($search_id);
        if ($search && json_validate($search['search'])) {
            $params = json_decode($search['search'], true);
            //fill request to reuse validation below
            foreach ($params as $key => $value) {
                $this->request['get'][$key] = htmlspecialchars((string) $value);
                $this->request['db'][$key] = htmlspecialchars((string) $value);
            }
            $name = $search['name'] ?? vars('saved_search') .' ' . $search['id'];
            return $name;
        } else {
            return false;
        }
    }
    public function savedSeachManagement(): void
    {
        if (isset($this->request['get']['cancel_editing'])) {
            unset($_SESSION['edit_search_id']);
            unset($_SESSION['edit_search_name']);
            redirect($this->url_lang . $this->file_url);
        }
        if (isset($this->request['get']['apply_search'])) {
            $name = $this->applySavedSearchInFilterPanel((int)$this->request['db']['apply_search']);
            if ($name) {
                $_SESSION['success'] = $this->request['sess']['success'] = vars('saved_search_applied') .' - '. htmlspecialchars((string) $name);
            } else {
                $_SESSION['error'] = vars('error_applying_saved_search');
            }
        }
        if (isset($this->request['get']['edit_search'])) {
            $searchId = $this->request['db']['edit_search'];
            $name = $this->applySavedSearchInFilterPanel($searchId);
            if (!$name) {
                $_SESSION['error'] = $this->request['sess']['error'] = vars('error_editing_saved_search');
            } else {
                $_SESSION['edit_search_id'] = $searchId;
                $_SESSION['edit_search_name'] = $name;
                $session_msg = str_replace("$1", $name, vars('edit_saved_search_help'));
                $_SESSION['info'] = $this->request['sess']['info'] = $session_msg;
                unset($this->request['get']['edit_search']);
                redirect($this->url_lang.$this->file_url);
            }
        }
        //once user starts editing those session values are set.
        // Each change of filter reloads the page, thus for user understanding session message should be shown until those values persist in session
        if (isset($this->request['db']['edit_search_id']) and isset($_SESSION['edit_search_name'])) {
            $session_msg = str_replace("$1", $_SESSION['edit_search_name'], vars('edit_saved_search_help'));
            $_SESSION['info'] = $this->request['sess']['info'] = $session_msg;
        }
    }
}
