<?php

namespace koinon\time_tracking\dtos;

use Exception;

final readonly class TimeTrackingWorkingHourDTO
{
    public function __construct(
        public int     $id,
        public int     $contractId,
        public ?string $username,
        public string  $date,
        public ?string $workingHour // Kept as string since it's a TEXT column
    ) {
    }

    /**
     * @param array<string, mixed> $data
     * @throws Exception
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (int)$data['id'],
            contractId: (int)$data['contract_id'],
            username: $data['username'],
            date: $data['date'],
            workingHour: $data['working_hour']
        );
    }
}
