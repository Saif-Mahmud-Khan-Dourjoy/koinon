<?php

namespace koinon\rights_mgmt\controller;

use koinon\rights_mgmt\model\RightsMgmtModel;
use koinon\rights_mgmt\view\RightsMgmtView;

class RightsMgmtController
{
    /**
     * @var string
     */
    private string $cur_view;
    /**
     * @var array<int, string>
     */
    private array $categories;
    /**
     * @var array<int, string>
     */
    private array $yesno;


    /**
     * @param RightsMgmtView $view
     * @param RightsMgmtModel $model
     * @param array<string, array<string,string|int>> $request
     * @param string $url_lang
     * @param string $file_url
     * @param string $url_ftp
     */
    public function __construct(
        private readonly RightsMgmtView  $view,
        private readonly RightsMgmtModel $model,
        private readonly array           $request,
        public string                           $url_lang,
        public string                           $file_url,
        public string                           $url_ftp
    ) {
        $this->loaddata($this->request);
    }

    /**
     * @param array<string, array<string,string|int>> $request
     * @return void
     */
    private function loaddata(array $request): void
    {

        $views = ["rights", "category"];
        $this->cur_view = (isset($request['get']['v']) and in_array($request['get']['v'], $views)) ? $request['get']['v'] : 'rights';

        $this->categories = [];
        $cat_req = $this->model->getAllRightCategory();
        foreach ($cat_req as $cat_tmp) {
            $this->categories[$cat_tmp->id] = $cat_tmp->title ?? '';
        }

        $this->yesno = [0 => "Nein", 1 => "Ja"];
    }

    /**
     * @param  array<string, array<string,string|int>> $request
     * @return void
     */
    public function handleRequest(array $request): void
    {
        if (isset($request['get']['del'])) {
            $this->deleteRole($request);
        }
        if (isset($request['get']['del_cat'])) {
            $this->deleteCategory($request);
        }
        if (isset($request['get']['edit'])) {
            $this->editRole($request);
        }
        if (isset($request['get']['edit_cat'])) {
            $this->editCat($request);
        }
        if (!isset($request['get']['edit']) and !isset($request['get']['del']) and !isset($request['get']['edit_cat']) and !isset($request['get']['del_cat'])) {
            $this->overview();
        }

    }

    /**
     * @param array<string, array<string,string|int>> $request
     * @return void
     */
    private function deleteRole(array $request): void
    {
        $right_role = $this->model->getRole($request['db']['del']);

        if ($right_role == null) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang.$this->file_url);
        }




        $del_form =  $this->view->createDeleteConfirmationForm($right_role, $this->url_lang, $this->file_url, $request);


        if ($del_form->isFilled()) {
            $success = $this->model->deactiveRole($request['db']['del']);
            if ($success) {
                $_SESSION['success']	=	vars('deleted');
            } else {
                $_SESSION['error'] = vars('database_error');
            }
            redirect($this->url_lang.$this->file_url);
        }


    }

    /**
     * @param array<string, array<string,string|int>> $request
     * @return void
     */
    private function deleteCategory(array $request): void
    {
        $category = $this->model->getCategory($request['db']['del_cat']);
        if ($category == null) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang.$this->file_url.'?v=category');
        }


        $del_form =  $this->view->createDeleteConfirmationForm($category, $this->url_lang, $this->file_url, $request, false);
        if ($del_form->isFilled()) {

            $success = $this->model->deactiveCategory($request['db']['del_cat']);
            if ($success) {
                $_SESSION['success']	=	vars('deleted');
                redirect($this->url_lang.$this->file_url.'?v=category');
            } else {
                $_SESSION['error'] = vars('database_error');
                redirect($this->url_lang . $this->file_url);
            }

        }


    }

    /**
     * @param array<string, array<string,string|int>> $request
     * @return void
     */
    private function editRole(array $request): void
    {

        if ($request['get']['edit'] > 0) {
            $right = $this->model->getRole($request['db']['edit']);
            if ($right == null) {
                unset($request['get']['edit']);
                $request['sess']['error'] = vars('not_found');
            }
            $request['db']['category'] = $right->category;
            $request['db']['central_teaching'] = $right->central_teaching;
            $request['db']['comment_required'] = $right->comment_required;
            $request['db']['title'] = $right->title;
            $request['db']['description'] = $right->description;
            $request['db']['internal_note'] = $right->internal_note;
            $request['db']['max_duration'] = $right->max_duration;
            $request['db']['contact_mail'] = $right->contact_mail;
        }
        // Replace the existing form creation code with:
        $edit_conf = $this->view->createEditRoleForm(
            $this->url_lang,
            $this->file_url,
            $request,
            $this->categories,
            $this->yesno,
        );

        if ($edit_conf->isFilled()) {

            $success = $this->model->saveRightsOverview(
                $request['post'],
                isset($request['get']['edit']) ? (int)$request['db']['edit'] : null
            );

            if ($success) {
                $_SESSION['success'] = vars('success_entriesupd');
            } else {
                $_SESSION['error'] = vars('database_error');
            }
            redirect($this->url_lang . $this->file_url);


        }


    }

    /**
     * @param array<string, array<string,string|int>> $request
     * @return void
     */
    private function editCat(array $request): void
    {

        if ($request['get']['edit_cat'] > 0) {
            $cat = $this->model->getCategory($request['db']['edit_cat']);
            if ($cat == null) {
                unset($request['get']['edit_cat']);
                $request['sess']['error'] = vars('not_found');
            }
            $request['db']['title'] = $cat->title;
        }


        $edit_cat_form = $this->view->createEditAddFormCategories($this->url_lang, $this->file_url, $request);

        if ($edit_cat_form->isFilled()) {

            $success = $this->model->saveRightsCategory(
                $request['post'],
                isset($request['get']['edit_cat']) ? (int)$request['db']['edit_cat'] : null
            );

            if ($success) {
                $_SESSION['success'] = vars('success_entriesupd');
            } else {
                $_SESSION['error'] = vars('database_error');
            }
            redirect($this->url_lang . $this->file_url . '?v=category');

        }

    }

    /**
     * @return void
     */
    private function overview(): void
    {

        $rights_query = $this->model->getAllRightRoles();
        $rights = [];
        foreach ($rights_query as $role) {
            $rights[$role->category][$role->id] = [
                'title' => $role->title,
                'max_duration' => $role->max_duration,
                'contact_mail' => $role->contact_mail
            ];
        }
        $this->view->displayOverview(
            $this->url_ftp,
            $this->url_lang,
            $this->file_url,
            $this->cur_view,
            $this->categories,
            $rights
        );

    }
}
