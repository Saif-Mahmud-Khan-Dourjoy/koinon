<?php

namespace koinon\rights_mgmt\model\DTOs;

use DateTime;

// class which have values of all requests that will be shown to chair head and manager for approval

readonly class ChairApprovalRequests
{
    public function __construct(
        public int $status,
        public int $id,
        public int $right_id,
        public DateTime $requested_limit,
        public DateTime $request_initiated,
        public int $approved,
        public string $title,
        public string $description,
        public string $lastname,
        public string $firstname,
        public ?int $user_id = null,
        public ?string $chair_name = null,
        public ?string $username = null,
        public ?int $orgid = null,
        public ?string $orgnummer = null,
        public ?string $internal_note = null,
        public ?string $shortname = null
    ) {
    }
}
