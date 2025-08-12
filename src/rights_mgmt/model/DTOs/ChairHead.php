<?php

namespace koinon\rights_mgmt\model\DTOs;

class ChairHead
{
    // get info about chair head
    public function __construct(
        public int $id,
        public string $firstname,
        public string $lastname,
        public int $chairId,
        public string $chairName
    ) {
    }

}
