<?php

namespace koinon\lehrdeputat\controller;

use koinon\lehrdeputat\view\LehrdeputatInfoView;

readonly class LehrdeputatInfoController
{
    public function __construct(private LehrdeputatInfoView $view)
    {
    }
    public function handleRequest(): void
    {
        $this->index();
    }
    public function index(): void
    {
        $this->view->render();
    }
}
