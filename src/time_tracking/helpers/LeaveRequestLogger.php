<?php

namespace koinon\time_tracking\helpers;

use Exception;
use InvalidArgumentException;
use mysqli;

class LeaveRequestLogger
{
    private readonly mysqli $db;
    private string $tableName = 'time_tracking_leave_request_logs';

    public function __construct()
    {
        global $db;
        $this->db = $db;
    }

    /**
     * Log an action performed on a leave request
     *
     * @param int $leaveRequestId The ID of the leave request
     * @param string $actionType The type of action (approved, rejected, deleted, modified)
     * @param string $performedBy Username of the person performing the action
     * @param int|null $previousStatus Previous status of the leave request
     * @param int|null $newStatus New status of the leave request
     * @param string|null $remarks Additional comments or reason for the action
     * @param array $additionalData Additional data like IP, user agent, etc.
     * @return bool Success status of the logging operation
     */
    public function logAction(
        int $leaveRequestId,
        string $actionType,
        string $performedBy,
        ?int $previousStatus = null,
        ?int $newStatus = null,
        ?string $remarks = null,
        array $additionalData = []
    ): bool {
        try {
            // Validate action type
            $validActions = ['approved', 'rejected', 'deleted', 'modified'];
            if (!in_array($actionType, $validActions)) {
                throw new InvalidArgumentException("Invalid action type: {$actionType}");
            }

            // Prepare data for insertion
            $logData = [
                'leave_request_id' => $leaveRequestId,
                'action_type' => $actionType,
                'performed_by' => $performedBy,
                'previous_status' => $previousStatus,
                'new_status' => $newStatus,
                'remarks' => $remarks,
                'ip_address' => $additionalData['ip_address'] ?? $this->getClientIp(),
                'user_agent' => $additionalData['user_agent'] ?? $_SERVER['HTTP_USER_AGENT'] ?? null,
                'created_at' => date('Y-m-d H:i:s')
            ];

            // Remove null values for cleaner insert
            $logData = array_filter($logData, fn ($value) => $value !== null);

            // Prepare SQL statement
            $columns = implode(', ', array_keys($logData));
            $placeholders = array_fill(0, count($logData), '?');


            $sql = "INSERT INTO {$this->tableName} ({$columns}) VALUES (" . implode(', ', $placeholders) . ")";

            return $this->db->execute_query($sql, array_values($logData));

        } catch (Exception $e) {
            error_log("LeaveRequestLogger Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Log approval of a leave request
     */
    public function logApproval(int $leaveRequestId, string $performedBy, int $currentStatus, ?string $remarks = null): bool
    {
        return $this->logAction(
            $leaveRequestId,
            'approved',
            $performedBy,
            $currentStatus,
            1, // Assuming 1 is approved status
            $remarks
        );
    }

    /**
     * Log rejection of a leave request
     */
    public function logRejection(int $leaveRequestId, string $performedBy, int $currentStatus, ?string $remarks = null): bool
    {
        return $this->logAction(
            $leaveRequestId,
            'rejected',
            $performedBy,
            $currentStatus,
            2, // Assuming 2 is rejected status
            $remarks
        );
    }

    /**
     * Log deletion of a leave request
     */
    public function logDeletion(int $leaveRequestId, string $performedBy, int $currentStatus, ?string $remarks = null): bool
    {
        return $this->logAction(
            $leaveRequestId,
            'deleted',
            $performedBy,
            $currentStatus,
            null,
            $remarks
        );
    }

    /**
     * Log modification of a leave request
     */
    public function logModification(
        int $leaveRequestId,
        string $performedBy,
        ?int $previousStatus = null,
        ?int $newStatus = null,
        ?string $remarks = null
    ): bool {
        return $this->logAction(
            $leaveRequestId,
            'modified',
            $performedBy,
            $previousStatus,
            $newStatus,
            $remarks
        );
    }

    /**
     * Get logs by action type
     */
    public function getLogsByAction(string $actionType, int $limit = 100): array
    {
        try {
            $sql = "SELECT lrl.*, lr.username, lr.leave_start_date, lr.leave_end_date
                    FROM {$this->tableName} lrl
                    LEFT JOIN time_tracking_leave_requests lr ON lrl.leave_request_id = lr.id
                    WHERE lrl.action_type = ? 
                    ORDER BY lrl.created_at DESC 
                    LIMIT ?";

            return $this->db->execute_query($sql, [
                $actionType,
                $limit
            ])->fetch_all(MYSQLI_ASSOC);
        } catch (Exception $e) {
            error_log("LeaveRequestLogger Error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get audit trail for a specific user
     */
    public function getUserAuditTrail(string $username, int $limit = 50): array
    {
        try {
            $sql = "SELECT lrl.*, lr.username as leave_requester
                    FROM {$this->tableName} lrl
                    LEFT JOIN time_tracking_leave_requests lr ON lrl.leave_request_id = lr.id
                    WHERE lrl.performed_by = ? OR lr.username = ?
                    ORDER BY lrl.created_at DESC 
                    LIMIT ?";

            return $this->db->execute_query($sql, [
                $username,
                $username,
                $limit
            ])->fetch_all(MYSQLI_ASSOC);
        } catch (Exception $e) {
            error_log("LeaveRequestLogger Error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get client IP address
     */
    private function getClientIp(): ?string
    {
        $ipKeys = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED',
            'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];

        foreach ($ipKeys as $key) {
            if (array_key_exists($key, $_SERVER) && !empty($_SERVER[$key])) {
                $ips = explode(',', (string) $_SERVER[$key]);
                return trim($ips[0]);
            }
        }

        return null;
    }

    /**
     * Batch log multiple actions (useful for bulk operations)
     */
    public function batchLog(array $logEntries): bool
    {
        try {
            $this->db->begin_transaction();

            foreach ($logEntries as $entry) {
                $success = $this->logAction(
                    $entry['leave_request_id'],
                    $entry['action_type'],
                    $entry['performed_by'],
                    $entry['previous_status'] ?? null,
                    $entry['new_status'] ?? null,
                    $entry['remarks'] ?? null,
                    $entry['additional_data'] ?? []
                );

                if (!$success) {
                    $this->db->rollback();
                    return false;
                }
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("LeaveRequestLogger Batch Error: " . $e->getMessage());
            return false;
        }
    }
}
