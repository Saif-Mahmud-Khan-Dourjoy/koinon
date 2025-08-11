<?php

namespace koinon\core_infrastructure\controllers;

use koinon\core_infrastructure\models\SchoolManagmentModel;
use koinon\core_infrastructure\views\SchoolManagmentView;
use koinon\models\common\user\School;
use PolyForm;

class SchoolManagmentController
{
    public string $url_lang;
    public string $file_url;
    public string $url_ftp;


    /**
     * @param SchoolManagmentModel $model
     */
    public function __construct(private readonly SchoolManagmentModel  $model)
    {


        global $url_lang, $file_url, $url_ftp;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->url_ftp = $url_ftp;


    }



    /**
     * @param array<string, array<string,int|string|null>> $request
     */
    public function handleRequest(array $request): void
    {
        if (isset($request['get']['del'])) {
            $this->delSchool($request);
        }
        if (isset($request['get']['edit'])) {
            $this->editAddSchool($request);
        }

        if (!isset($request['get']['del']) && !isset($request['get']['edit'])) {
            $this->overview();
        }

    }

    /**
     * @param array<string, array<string,int|string|null>> $request
     */
    private function delSchool(array $request): void
    {

        if ((int)$request['db']['del'] > 0) {
            $schoolId = $request['db']['del'];
            if (!$this->model->canDeleteSchool((int)$schoolId)) {
                $_SESSION['error'] = vars('cannot_delete');
                redirect($this->url_lang . $this->file_url);
            }
        }

        $school = $this->model->getSchoolById((int)$request['db']['del']);
        if (!$school) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        }

        if (isset($request['db']['submit'])) {
            if ($this->model->deactivateSchoolById((int)$request['db']['del'])) {
                $_SESSION['success'] = vars('entry_deleted');
            } else {
                $_SESSION['error'] = vars('delete_failed');
            }
            redirect($this->url_lang . $this->file_url);
        }

        $form = new PolyForm();
        /** @var School $school */
        SchoolManagmentView::renderDelete($form, $school, $this->url_lang, $this->file_url, (int)$request['db']['del']);

    }

    /**
     * @param array<string, array<string,int|string|null>> $request
     */
    private function editAddSchool(array $request): void
    {
        /* @var School|null $school */
        $school = null;
        if (isset($request['get']['edit']) && (int)$request['get']['edit'] > 0) {

            $school = $this->model->getSchoolById((int)$request['db']['edit']);
            if (!$school) {
                $_SESSION['error'] = vars('not_found');
                redirect($this->url_lang . $this->file_url);
            }

        }


        if (!isset($request['db']['submit'])) {
            if (isset($request['get']['edit']) && (int)$request['get']['edit'] > 0) {
                /** @var School $school */
                $request['db']['name'] = $school->name;
                $request['db']['abbreviation'] = $school->abbreviation;
                $request['db']['org_id'] = $school->org_id;
                $request['db']['org_num'] = $school->org_num;
                $request['db']['email'] = $school->email;
            }


            $edit_school = new PolyForm();

            $edit_school = SchoolManagmentView::renderEdit($edit_school, $request, $this->url_lang, $this->file_url);


            if ($edit_school->isFilled()) {


                $editId = isset($request['get']['edit']) ? (int)$request['get']['edit'] : null;

                $name = trim((string) $request['post']['name']);
                $abbreviation = trim((string) $request['post']['abbreviation']);
                $org_num = (int) $request['post']['org_num'];
                $org_id = trim((string) $request['post']['org_id']);
                $email = trim((string) $request['post']['email']);

                $school = $this->model->saveSchool($editId, $name, $abbreviation, $org_num, $org_id, $email);

                if ($school) {
                    $_SESSION['success'] = vars('success_entriesupd');
                } else {
                    $_SESSION['error'] = vars('database_error');
                }

                redirect($this->url_lang . $this->file_url);



            }
        }
    }

    private function overview(): void
    {
        $schools = $this->model->allSchool();

        SchoolManagmentView::index($schools, $this->url_lang, $this->file_url, $this->url_ftp);
    }
}
