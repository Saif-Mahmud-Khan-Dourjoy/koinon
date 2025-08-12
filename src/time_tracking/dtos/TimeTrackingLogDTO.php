<?php

namespace koinon\time_tracking\dtos;

use Exception;

final readonly class TimeTrackingLogDTO
{
    /**
     * @param ?array<string, mixed> $changes
     */
    public function __construct(
        public int    $id,
        public int    $contractId,
        public int    $editedBy,
        public string $editedOn,
        public ?array $changes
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
            editedBy: (int)$data['edited_by'],
            editedOn: $data['edited_on'],
            changes: isset($data['changes']) ? json_decode((string) $data['changes'], true, 512, JSON_THROW_ON_ERROR) : null
        );
    }
}
