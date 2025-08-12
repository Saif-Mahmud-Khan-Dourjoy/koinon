<?php

namespace koinon\rights_mgmt\model\DTOs;

// to get all requests of user
class RightRequestWithOverview
{
    public function __construct(
        public int $status,
        public int $id,
        public int $right_id,
        public string $requested_limit,
        public string $request_initiated,
        public int $approved,
        public string $title,
        public string $description,
    ) {
    }

}
