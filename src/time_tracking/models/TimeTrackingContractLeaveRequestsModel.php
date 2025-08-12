<?php

namespace koinon\time_tracking\models;

use DateTime;
use Exception;
use koinon\time_tracking\dtos\TimeTrackingContractDTO;
use koinon\time_tracking\dtos\TimeTrackingLeaveRequestDTO;
use koinon\time_tracking\enums\LeaveReasonEnum;
use koinon\time_tracking\enums\LeaveStatusEnum;
use koinon\time_tracking\helpers\HolidayCalculator;
use koinon\time_tracking\helpers\LeaveRequestLogger;
use mysqli_result;
use RuntimeException;

class TimeTrackingContractLeaveRequestsModel extends TimeTrackingContractModel
{
    /**
     * Retrieves all active leave requests for a given contractId.
     *
     * @param int $contract_id The ID of the contract to retrieve leave requests for.
     * @return list<TimeTrackingLeaveRequestDTO> The list of leave requests. Types for 'leave_status' and 'reason' are generalized.
     * @throws RuntimeException if the database query fails.
     */
    public function getLeaveRequests(int $contract_id): array
    {
        $query = "
            SELECT * 
            FROM time_tracking_leave_requests 
            WHERE contract_id = ? AND active = 1
        ";

        $params = [$contract_id];
        $result = $this->db->execute_query($query, $params);

        if (!($result instanceof mysqli_result)) {
            return []; // Return an empty array if the query fails
        }

        $data = $result->fetch_all(MYSQLI_ASSOC);

        return array_map([TimeTrackingLeaveRequestDTO::class, 'fromArray'], $data);
    }

    /**
     * Retrieves a single leave request by its ID.
     *
     * @param int $leave_request_id The ID of the leave request to retrieve.
     * @return TimeTrackingLeaveRequestDTO|null The leave request data or null if not found or query fails.
     *         Consider specifying a more detailed array shape if all columns of `time_tracking_leave_requests` are known and consistent.
     * @throws Exception
     */
    public function getLeaveRequest(int $leave_request_id): ?TimeTrackingLeaveRequestDTO
    {
        $query = 'SELECT * FROM `time_tracking_leave_requests` WHERE `id` = ?';

        $params = [$leave_request_id];

        $result = $this->execute_query($query, $params);

        if (!($result instanceof mysqli_result)) {
            return null;
        }

        $data = $result->fetch_assoc();
        return $data ? TimeTrackingLeaveRequestDTO::fromArray($data) : null;
    }

    /**
     * Soft deletes a leave request by marking it as inactive.
     *
     * @param int $id The ID of the leave request to deactivate.
     * @return bool True on success (update executed), false on failure.
     */
    public function deactivateLeaveRequest(int $id): bool
    {
        $query = "UPDATE `time_tracking_leave_requests` SET `active` = 0 WHERE `id` = ?";
        $params = [$id];

        $success = $this->db->execute_query($query, $params);
        return $success === true;
    }

    /**
     * Retrieves leave requests based on their status, filtered by responsible person.
     *
     * @param int $leaveStatus The status of the leave request to retrieve (e.g., 0 for pending).
     * @return list<array<string, mixed>>
     */
    public function getLeaveRequestByStatus(int $leaveStatus = 0): array
    {
        global $userdata;

        $currentUserId = $userdata['id'] ?? null;

        if ($currentUserId === null) {
            return [];
        }

        $query = "
            SELECT hlr.*, 
                   hn.name, 
                   hn.responsible_person_user_id, 
                   hn.responsible_person_user_id_2 
            FROM time_tracking_leave_requests hlr 
            INNER JOIN (
                SELECT id as contract_id, 
                       CONCAT(firstname, ' ', lastname) as name, 
                       responsible_person_user_id, 
                       responsible_person_user_id_2 
                FROM time_tracking_contracts 
                GROUP BY time_tracking_contracts.id
            ) as hn ON hn.contract_id = hlr.contract_id 
            WHERE hlr.leave_status = ? 
              AND hlr.active = 1 
              AND (hn.responsible_person_user_id = ? OR hn.responsible_person_user_id_2 = ?)
        ";

        /** @var list<mixed> $params */
        $params = [
            $leaveStatus,
            $currentUserId,
            $currentUserId
        ];

        $result = $this->db->execute_query($query, $params);

        if (!($result instanceof mysqli_result)) {
            return [];
        }

        /** @var list<array<string, mixed>> $data */
        $data = $result->fetch_all(MYSQLI_ASSOC);
        return $data;
    }

    /**
     * @throws \PHPMailer\PHPMailer\Exception
     */
    public function updateLeaveRequest(): void
    {
        global $url_lang, $file_url, $userdata, $request;
        $date = date('Y-m-d H:i', time());
        $reason = $request['post']['reason'];
        $id = $request['get']['edit'];

        $query = "UPDATE time_tracking_leave_requests
                            SET
                            updated_at= ?,
                            reason= ?,
                            leave_status= ?
                            WHERE id= ?";

        $result = $this->db->execute_query($query, [$date, $reason, 0, $id]);
        if ($result) {
            $link = $url_lang . 'Zeiterfassung/Lehrstuhlüberblick/Abwesenheiten/';
            sendmailToSupervisor(
                "Leave Request",
                "Dear Supervisor,<br><br>" .
                "A leave request has been edited by " . getFullNameByUsername($userdata['username']) . ". Please review and approve it at your earliest convenience.<br><br>" .
                "You can review the request by clicking on the following link: <a href='" . $link . "'>" . $link . "</a><br><br>"
            );
            $_SESSION['success'] = vars('leave_request_updated');
        } else {
            $_SESSION['error'] = vars('database_error');
        }
        redirect($url_lang . $file_url);
    }

    /**
     * @throws Exception
     */
    public function deleteLeaveRequest(int $leave_id): bool
    {
        global $userdata;
        // Fetch the leave request details first
        $query = "SELECT * FROM time_tracking_leave_requests WHERE id = ? AND active = 1";
        $leave_request_result = $this->db->execute_query($query, [$leave_id]);

        if (($leave_request_result instanceof mysqli_result) && $leave_request_result->num_rows > 0) {
            $leave_request = $leave_request_result->fetch_assoc();
            if (!$leave_request) {
                return false; // No leave request found
            }
            $leave_request = TimeTrackingLeaveRequestDTO::fromArray($leave_request);
            $leave_status = $leave_request->leaveStatus;

            // If the leave status is 1 (approved), calculate the leave hours and subtract them
            if ($leave_status == LeaveStatusEnum::tryFrom(1) && $leave_request->reason->value > 0) {
                $valid_leave_days = $this->getValidLeaveDaysFromLeaveRequest($leave_request);
                $leave_balance = $this->getLeaveBalance($leave_request);
                /**
                 * @var array<string, int> $leave_balance
                 */
                $updated_used_days = $leave_balance['used_days'] - $valid_leave_days;
                $this->upsertLeaveBalance($leave_request, $updated_used_days);
            }

            // Now deactivate the leave request
            $update_query = "UPDATE time_tracking_leave_requests
                         SET active = 0
                         WHERE id = ?";
            $update = $this->db->execute_query($update_query, [$leave_id]);

            if ($update) {
                (new LeaveRequestLogger())->logDeletion(
                    $leave_id,
                    $userdata['username'] ?? 'unknown_user', // Fallback if username is not set
                    $leave_status->value,
                    "Leave request deleted by " . getFullNameByUsername($leave_request->username) . "."
                );
                return true;
            }
        }
        return false;
    }

    /**
     * @throws \PHPMailer\PHPMailer\Exception
     * @throws Exception
     */
    public function updateLeaveStatus(int $leave_id, int $leave_status): bool
    {
        $leave_request = $this->getLeaveRequest($leave_id);

        if ($leave_request !== null) {
            $leave_start_date = new DateTime($leave_request->leaveStartDate);
            $leave_end_date = new DateTime($leave_request->leaveEndDate);

            // Calculate valid leave days between start and end date
            if ($leave_start_date > $leave_end_date) {
                throw new Exception('Leave start date cannot be after end date.');
            }
            return $this->manageLeaveRequest($leave_request, $leave_status);
        }
        return false;
    }

    /**
     * Check if a leave request already exists for the given contract and date
     *
     * @param int $contractId
     * @param string $leaveDate
     * @return bool
     */
    public function hasDuplicateLeaveRequest(int $contractId, string $leaveDate): bool
    {
        $query = "SELECT * FROM time_tracking_leave_requests 
              WHERE contract_id = ? AND leave_start_date = ? AND active = 1";
        $result = $this->db->execute_query($query, [$contractId, $leaveDate]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        return $result->num_rows > 0;
    }

    /**
     * Insert a new leave request
     *
     * @param string $username
     * @param int $contractId
     * @param string $leaveStartDate
     * @param string $leaveEndDate
     * @param string $reason
     * @return bool
     */
    public function insertLeaveRequest(string $username, int $contractId, string $leaveStartDate, string $leaveEndDate, string $reason): bool
    {
        $status = LeaveStatusEnum::Pending->value;
        if ($reason == LeaveReasonEnum::SickLeave->value) {
            $status = LeaveStatusEnum::Approved->value;
        }
        $query = "INSERT INTO time_tracking_leave_requests 
              SET 
                  username = ?, 
                  contract_id = ?, 
                  leave_start_date = ?, 
                  leave_end_date = ?, 
                  updated_at = ?, 
                  reason = ?,
                  leave_status = ?";

        $result = $this->db->execute_query($query, [
            $username,
            $contractId,
            $leaveStartDate,
            $leaveEndDate,
            date('Y-m-d H:i', time()),
            $reason,
            $status
        ]);

        return $result !== false;
    }

    /**
     * @throws Exception
     */
    private function getValidLeaveDaysFromLeaveRequest(TimeTrackingLeaveRequestDTO $leave_request): int
    {
        $get_contracts = $this->db->execute_query("select id from time_tracking_contracts where username = ? AND active = 1", [$leave_request->username])?->fetch_all(MYSQLI_ASSOC);

        $all_segments = [];
        foreach ($get_contracts as $contract) {
            $configurations = getContractConfigurations($contract['id']);
            if ($configurations) {
                foreach ($configurations as $config) {
                    $data['start_date'] = $config['start_date'];
                    $data['end_date'] = $config['end_date'];
                    $data['working_days'] = $config['working_days'];
                    $data['working_day_per_week'] = $config['working_day_per_week'];
                    $all_segments[] = $data;
                }
            }
        }
        $calculator = new HolidayCalculator();
        $segments = $calculator->calculateHolidaySegments($all_segments);

        return $calculator->calculateActualHolidays($segments, $leave_request);
    }

    /**
     * @throws \PHPMailer\PHPMailer\Exception
     * @throws Exception
     */
    public function manageLeaveRequest(TimeTrackingLeaveRequestDTO $leave_request, int $new_updated_status): bool
    {
        global $userdata;
        $leave_start_date = new DateTime($leave_request->leaveStartDate);
        $valid_leave_days = $this->getValidLeaveDaysFromLeaveRequest($leave_request);
        if ($leave_request->reason == LeaveReasonEnum::SickLeave) {
            $valid_leave_days = 0;
        }

        $leave_balance = $this->getLeaveBalance($leave_request);
        /**
         * @var array<string, int> $leave_balance
         */
        if ($leave_request->leaveStatus == LeaveStatusEnum::Approved && $leave_balance['available_days'] < $valid_leave_days) {
            throw new RuntimeException('Insufficient leave balance for the user.');
        }



        // Handle the status change and update balance accordingly
        if ($leave_request->leaveStatus == LeaveStatusEnum::Pending && $new_updated_status == LeaveStatusEnum::Approved->value) {
            // Pending -> Approved: Add the leave days
            $used_days = $leave_balance['used_days'] + $valid_leave_days;
        } elseif ($leave_request->leaveStatus == LeaveStatusEnum::Rejected && $new_updated_status == LeaveStatusEnum::Approved->value) {
            // Rejected -> Approved: Add the leave days
            $used_days = $leave_balance['used_days'] + $valid_leave_days;
        } elseif ($leave_request->leaveStatus == LeaveStatusEnum::Approved && $new_updated_status == LeaveStatusEnum::Rejected->value) {
            // Approved -> Rejected: Subtract the leave days
            $used_days = $leave_balance['used_days'] - $valid_leave_days;
        } else {
            $used_days = $leave_balance['used_days'];
        }

        $this->upsertLeaveBalance($leave_request, $used_days);

        // Update the leave status in the time_tracking_leave_requests table
        $update_leave_status_query = "UPDATE time_tracking_leave_requests 
                                      SET leave_status = ?
                                      WHERE id = ?";
        $update = $this->db->execute_query($update_leave_status_query, [$new_updated_status,$leave_request->id]);

        if ($update) {
            $mail_subject = 'Leave Request';
            if ($new_updated_status == 1) {
                (new LeaveRequestLogger())->logApproval(
                    $leave_request->id,
                    $userdata['username'] ?? 'unknown_user', // Fallback if username is not set
                    $leave_request->leaveStatus->value,
                    "Leave request approved"
                );
                $mail_subject = 'Leave Request Approved';
            } elseif ($new_updated_status == 2) {
                (new LeaveRequestLogger())->logRejection(
                    $leave_request->id,
                    $userdata['username'] ?? 'unknown_user', // Fallback if username is not set
                    $leave_request->leaveStatus->value,
                    "Leave request rejected"
                );
                $mail_subject = 'Leave Request Rejected';
            }
            sendMailToHiWi($leave_request->id, $mail_subject, $new_updated_status);
            return true;
        }
        return false;
    }

    /**
     * @throws Exception
     */
    private function upsertLeaveBalance(TimeTrackingLeaveRequestDTO $leave_request, int $used_days): void
    {
        $leave_start_date = new DateTime($leave_request->leaveStartDate);
        $this->db->execute_query(
            "INSERT INTO time_tracking_contract_leave_balances (username, year, used_days) 
                VALUES (?, YEAR(?), ?) 
                ON DUPLICATE KEY UPDATE 
                used_days = VALUES(used_days), updated_at = NOW()",
            [$leave_request->username, $leave_start_date->format('Y-m-d'), $used_days]
        );
    }

    private function getLeaveBalance(TimeTrackingLeaveRequestDTO $leave_request): array
    {
        $leave_start_date = new DateTime($leave_request->leaveStartDate);
        $query = "SELECT * FROM time_tracking_contract_leave_balances WHERE username = ? AND year = YEAR(?)";
        $leave_balance_result = $this->db->execute_query($query, [$leave_request->username, $leave_start_date->format('Y-m-d')]);
        if (!($leave_balance_result instanceof mysqli_result)) {
            throw new RuntimeException('Failed to fetch leave balance.');
        }

        if ($leave_balance_result->num_rows > 0) {
            $leave_balance = $leave_balance_result->fetch_assoc();
            if (!$leave_balance) {
                throw new RuntimeException('No leave balance found for the user.');
            }

            return [
                'used_days' => (int)$leave_balance['used_days'],
                'available_days' => (int)$leave_balance['available_days'],
            ];
        } else {
            throw new RuntimeException('No leave balance found for the user.');
        }
    }
}
