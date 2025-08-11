<?php

namespace koinon\models\portal;

class OrganizationType
{
    public function __construct(
        public int    $uid,
        public string $name_de,
        public string $name_en
    ) {

    }
}
