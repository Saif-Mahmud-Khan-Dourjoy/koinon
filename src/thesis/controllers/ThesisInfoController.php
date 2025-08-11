<?php

global $url_lang, $file_url;
class ThesisInfoController
{
    private readonly ThesisInfoView $view;
    public function __construct()
    {
        $this->view = new ThesisInfoView();
    }

    /**
     * @param array{
     *   get: array<string, mixed>
     * } $request
     */
    public function handleRequest(array $request): void
    {
        if (isset($request['get']['thesis_mgmt'])) {
            $this->view->renderThesisMgmt();
        } else {
            $this->view->renderThesisInfo();
        }
    }
}
