<?php

namespace koinon\core_infrastructure\controllers;

use koinon\core_infrastructure\models\ChairModel;
use koinon\core_infrastructure\views\ChairView;

readonly class ChairController
{
    public function __construct(private ChairModel $model, private ChairView $view)
    {
    }

    /**
     * @param array<string, int> $userdata
     * @return void
     */
    public function index(array $userdata): void
    {
        global $url_lang, $file_url;
        $chair = $this->model->getChair($userdata['org']);
        if (!$chair) {
            $_SESSION['error'] = vars('not_found');
            redirect($url_lang.$file_url);
        }
        $manager = (isset($chair['manager']) && (int)$chair['manager'] !== 0)
            ? $this->model->getManager((int)$chair['manager'])
            : null;
        $department = (isset($chair['department']) && (int)$chair['department'] !== 0)
            ? $this->model->getDepartment((int)$chair['department'])
            : null;


        $userAccess = (isset($chair['id']) && (int)$chair['id'] !== 0)
            ? $this->model->getUserAccess((int)$chair['id'])
            : null;

        if (!$department || !$userAccess) {
            $_SESSION['error'] = vars('database_error');
            redirect($url_lang);
        }
        $examiners = $this->model->getExaminers($userdata['org']);

        global $url_ftp;
        require_once($url_ftp . 'templates/top.php');
        $this->view->render((array)$chair, $manager, (array)$department, (array)$userAccess, (array)$examiners);
        require_once($url_ftp . 'templates/bottom.php');
    }
}
