<?php

namespace koinon\time_tracking\dtos;

use Exception;
use koinon\time_tracking\enums\LeaveReasonEnum;
use koinon\time_tracking\enums\LeaveStatusEnum;

final readonly class TimeTrackingLeaveRequestDTO
{
    public function __construct(
        public int             $id,
        public bool            $isActive,
        public int             $contractId,
        public ?string         $username,
        public string          $leaveStartDate,
        public string          $leaveEndDate,
        public LeaveStatusEnum $leaveStatus,
        public LeaveReasonEnum $reason,
        public ?float          $leaveHours,
        public string          $createdAt,
        public string          $updatedAt
    ) {
    }

    /**
     * A safe factory method to create the DTO from a raw database array.
     * This handles all type casting, null checks, and Enum creation.
     *
     * @param array<string, mixed> $data
     * @throws Exception
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (int)$data['id'],
            isActive: !empty($data['active']),
            contractId: (int)$data['contract_id'],
            username: $data['username'],
            leaveStartDate: $data['leave_start_date'],
            leaveEndDate: $data['leave_end_date'],
            leaveStatus: LeaveStatusEnum::from((int)$data['leave_status']),
            reason: LeaveReasonEnum::from((int)$data['reason']),
            leaveHours: isset($data['leave_hours']) ? (float)$data['leave_hours'] : null,
            createdAt: $data['created_at'],
            updatedAt: $data['updated_at']
        );
    }
}
