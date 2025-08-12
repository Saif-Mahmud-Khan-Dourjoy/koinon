<?php

class RotationOverviewController
{
    public function __construct(protected $model, protected $view, protected $url_lang, protected $file_url)
    {
    }

    public function handleRequest(): void
    {
        global $url_ftp;
        $data = $this->model->getRotationOverviewData();
        $this->view->render($data, $url_ftp);
    }
}
