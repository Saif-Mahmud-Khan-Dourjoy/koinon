<?php

namespace koinon\models\common\cooperation;

class UniversityCooperation
{
    public function __construct(
        public string  $name,
        public string  $supervisor,
        public ?string $supervisor_email,
    ) {
    }
}
