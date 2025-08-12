<?php

namespace koinon\models\common\user;

readonly class Organization implements \Stringable
{
    public function __construct(public string $lrz)
    {
    }
    #[\Override]
    public function __toString(): string
    {
        return $this->lrz;
    }

}
