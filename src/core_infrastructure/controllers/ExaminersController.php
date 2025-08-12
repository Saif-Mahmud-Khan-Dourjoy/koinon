<?php

namespace koinon\core_infrastructure\controllers;

use koinon\core_infrastructure\models\ExaminersModel;
use koinon\core_infrastructure\views\ExaminersView;

class ExaminersController
{
    public string $url_lang;
    public string $file_url;
    public string $url_ftp;
    /** @var array<string,string> */
    private array $userdata;
    /** @var array<int, string> */
    private array $studyprogram = [];
    private string $filter_studyprogram = '';
    private string $filter_studyprogram_admin = '';
    private int $get_studyprogram = 0;
    /** @var array<array<string, string|int>>  */
    private array $examiners;

    /**
     * @param ExaminersModel $model
     * @param ExaminersView $view
     * @param array<string, array<string,string|int>> $request
     */

    public function __construct(private readonly ExaminersModel $model, private readonly ExaminersView $view, private readonly array $request)
    {
        global $url_lang, $file_url, $url_ftp,$userdata;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->url_ftp = $url_ftp;
        $this->userdata = $userdata;

        $this->loadData($this->request);
    }

    /**
     * @param array<string, array<string,int|string|null>> $request
     */
    public function loadData(array $request): void
    {
        addConfigfiles();
        $studys = $this->model->getStudyPrograms($this->userdata);
        if (empty($studys)) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        }
        $this->studyprogram[0] = vars('show_all');
        foreach ($studys as $study) {
            $this->studyprogram[$study->id] = $study->name;
        }



        if (isset($request['db']['studyprogram']) and array_key_exists($request['db']['studyprogram'], $this->studyprogram) and $request['db']['studyprogram'] != 0) {
            $this->filter_studyprogram_admin = "AND s.id='".$request['db']['studyprogram']."'";
            $this->filter_studyprogram = "WHERE s.id='".$request['db']['studyprogram']."'";
            $this->get_studyprogram = (int)$request['db']['studyprogram'];
        }
        $this->examiners = $this->model->getExaminers((int)$this->userdata['id'], (float)$this->userdata['user_type'], $this->filter_studyprogram, $this->filter_studyprogram_admin);

    }

    public function overview(): void
    {
        $this->view->overview($this->examiners, $this->studyprogram, $this->get_studyprogram);

    }
}
