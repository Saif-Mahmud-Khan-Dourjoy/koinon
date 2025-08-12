<?php

namespace koinon\rights_mgmt\controller;

use koinon\rights_mgmt\view\RightsInfoView;

readonly class RightsInfoController
{
    /**
     * @param RightsInfoView $view
     */
    public function __construct(private RightsInfoView $view)
    {
    }

    /**
     * @param  array<string, array<string,string|int>> $request
     * @return void
     */
    public function handleRequest(array $request): void
    {

        if (isset($request['get']['rights_management'])) {
            $this->managementInfo();
        } else {
            $this->info();
        }
    }

    /**
     * @return void
     */
    private function managementInfo(): void
    {
        global $filename,$subdir;
        $filename = 'rights_mgmt_options';
        $subdir = 'rights_management';
        $this->view->managementInfo();
    }

    /**
     * @return void
     */
    private function info(): void
    {
        global $config;
        $config['box_right'] = content(720);
        $this->view->info();
    }

}
