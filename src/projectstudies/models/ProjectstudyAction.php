<?php

namespace koinon\projectstudies\models;

class ProjectstudyAction
{
    public function __construct(
        public string $title,
        public string $href,
        public string $icon
    ) {
    }
}
