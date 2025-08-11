<?php

namespace koinon\lehrauftraege\controllers;

use koinon\lehrauftraege\views\LehrauftraegeInfoView;

class LehrauftraegeInfoController
{
    public function __construct(
        /** @var array{get?: array<string, mixed>} $request */
        private array $request,
        protected LehrauftraegeInfoView $view
    ) {
    }

    public function main(): void
    {
        if (isset($this->request['get']['lt_mgmt'])) {
            $this->view->OptionsPage();
        } else {
            $this->view->DefaultPage();
        }
    }
}