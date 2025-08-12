<?php

namespace koinon\lehrevalution\controllers;

use koinon\lehrevalution\views\LehrevalutionInfoView;

class LehrevalutionInfoController
{
    public function __construct(private readonly LehrevalutionInfoView $view)
    {
    }

    /**
     * @param array{get: array<string, mixed>} $request
     */
    public function handleRequest(array $request): void
    {
        if (isset($request['get']['LE_mgmt'])) {

            $this->index();
        } else {
            $this->info();
        }

    }

    public function index(): void
    {


        global $url_ftp, $url_lang, $subdir, $filename;
        $subdir = 'LE_mgmt';
        $filename = 'lehrevaluation_management';
        require_once($url_ftp . 'templates/top.php');
        $this->view->render($url_lang);
        require_once($url_ftp . 'templates/bottom.php');

    }

    public function info(): void
    {


        global $url_ftp, $userdata, $config;
        $config['box_right'] = content(712);
        require_once($url_ftp . 'templates/top.php');
        $this->view->renderInfo();
        require_once($url_ftp . 'templates/bottom.php');

    }
}
