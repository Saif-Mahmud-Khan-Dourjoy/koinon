<?php

namespace koinon\time_tracking\dtos;

use Exception;

final readonly class TimeTrackingContractDTO
{
    public function __construct(
        // --- Core Identifiers ---
        public int $id,
        public bool $isActive,
        public ?string $username,
        public ?string $firstname,
        public ?string $lastname,
        public ?string $email,

        // --- Organizational ---
        public ?string $chair,
        public ?int $responsiblePersonUserId,
        public ?int $responsiblePersonUserId2,
        public ?string $associatedProject,

        // --- Contractual Details ---
        public ?float $workingHours,
        public ?string $contractStartDate,
        public ?string $contractEndDate,
        public int $workingDayPerWeek,
        public string $workingDays,
        public string $state,

        // --- Leave Management (using float for decimals) ---
        public ?float $leaveEntitlementHours,
        public ?float $leaveTakenHours,
        public ?float $carryoverHours,
        public ?string $leaveExpiryDate,

        // --- Permissions & Flags ---
        public int $flexibleEditPeriodDays,
        public bool $isEuProject,
        public bool $canWorkOnWeekend,
        public bool $canWorkOnPublicHolidays,
        public bool $canWorkAtNight,
        public bool $areExtraHoursAllowed,

        // --- Timestamps ---
        public string $createdAt,
        public string $updatedAt,
    ) {
    }

    /**
    * A safe factory method to create the DTO from a raw database array.
    * This handles all type casting and null checks.
    *
    * @param array<string, mixed> $data
    * @throws Exception
    */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (int)$data['id'],
            isActive: !empty($data['active']),
            username: $data['username'],
            firstname: $data['firstname'],
            lastname: $data['lastname'],
            email: $data['email'],
            chair: $data['chair'],
            responsiblePersonUserId: isset($data['responsible_person_user_id']) ? (int)$data['responsible_person_user_id'] : null,
            responsiblePersonUserId2: isset($data['responsible_person_user_id_2']) ? (int)$data['responsible_person_user_id_2'] : null,
            associatedProject: $data['associated_project'],
            workingHours: isset($data['working_hours']) ? (float)$data['working_hours'] : null,
            contractStartDate: $data['contract_start_date'] ?? null,
            contractEndDate: $data['contract_end_date'] ?? null,
            workingDayPerWeek: (int)$data['working_day_per_week'],
            workingDays: $data['working_days'],
            state: $data['state'],
            leaveEntitlementHours: isset($data['leave_entitlement_hours']) ? (float)$data['leave_entitlement_hours'] : null,
            leaveTakenHours: isset($data['leave_taken_hours']) ? (float)$data['leave_taken_hours'] : null,
            carryoverHours: isset($data['carryover_hours']) ? (float)$data['carryover_hours'] : null,
            leaveExpiryDate: $data['leave_expiry_date'] ?? null,
            flexibleEditPeriodDays: (int)$data['flexible_edit_period_days'],
            isEuProject: !empty($data['eu_project']),
            canWorkOnWeekend: !empty($data['working_on_weekend']),
            canWorkOnPublicHolidays: !empty($data['working_on_public_holidays']),
            canWorkAtNight: !empty($data['working_at_night']),
            areExtraHoursAllowed: !empty($data['extra_hours_allowed']),
            createdAt: $data['created_at'],
            updatedAt: $data['updated_at'],
        );
    }

    /**
     * Converts the DTO back to an array format matching the database structure.
     * This is useful for updates, API responses, or serialization.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'active' => $this->isActive,
            'username' => $this->username,
            'firstname' => $this->firstname,
            'lastname' => $this->lastname,
            'email' => $this->email,
            'chair' => $this->chair,
            'responsible_person_user_id' => $this->responsiblePersonUserId,
            'responsible_person_user_id_2' => $this->responsiblePersonUserId2,
            'associated_project' => $this->associatedProject,
            'working_hours' => $this->workingHours,
            'contract_start_date' => $this->contractStartDate,
            'contract_end_date' => $this->contractEndDate,
            'working_day_per_week' => $this->workingDayPerWeek,
            'working_days' => $this->workingDays,
            'state' => $this->state,
            'leave_entitlement_hours' => $this->leaveEntitlementHours,
            'leave_taken_hours' => $this->leaveTakenHours,
            'carryover_hours' => $this->carryoverHours,
            'leave_expiry_date' => $this->leaveExpiryDate,
            'flexible_edit_period_days' => $this->flexibleEditPeriodDays,
            'eu_project' => $this->isEuProject,
            'working_on_weekend' => $this->canWorkOnWeekend,
            'working_on_public_holidays' => $this->canWorkOnPublicHolidays,
            'working_at_night' => $this->canWorkAtNight,
            'extra_hours_allowed' => $this->areExtraHoursAllowed,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }
}
