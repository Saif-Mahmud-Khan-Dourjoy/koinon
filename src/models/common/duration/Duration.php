<?php

namespace koinon\models\common\duration;

class Duration
{
    public function __construct(
        public DurationUnit $unit,
        public int          $duration,
    ) {
    }
}
