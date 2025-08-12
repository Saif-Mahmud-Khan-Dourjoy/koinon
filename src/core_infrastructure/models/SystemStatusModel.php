<?php

namespace koinon\core_infrastructure\models;

use koinon\models\common\user\User;
use mysqli;
use mysqli_result;

readonly class SystemStatusModel
{
    public function __construct(private mysqli $db)
    {
    }

    public function getDbUser(): int|false
    {
        return User::totalUsers();
    }

    /**
     * @return array{
     *     data: list<array<string, float|int|string|null>>,
     *     error_counts: array<string|int, int>,
     *     program_counts: array<string|int, int>,
     *     recent_failures: list<array{
     *          date_time: float|int|string|null,
     *          error_message: float|int|string|null,
     *          http_code: float|int|string|null,
     *          module: float|int|string|null}>,
     *     success_rate: float|int,
     *     average_response_time: float|int}|false
     */
    public function getAPILogs(): array|false
    {
        $data = [];
        $total_requests = 0;
        $total_response_time = 0;
        $successful_requests = 0;
        $error_counts = [];
        $program_counts = [];
        $recent_failures = [];

        $sql = "SELECT * FROM api__logs WHERE module = 'thesis' ORDER BY id DESC";
        $result = $this->db->execute_query($sql);
        if (!($result instanceof mysqli_result)) {
            return false;
        }
        while ($row = $result->fetch_assoc()) {
            $total_requests++;
            $total_response_time += $row["response_time"];

            if ($row["is_error"] == 0) {
                $successful_requests++;
            } else {
                $error_type = $row["error_message"];
                if (!isset($error_counts[$error_type])) {
                    $error_counts[$error_type] = 0;
                }
                $error_counts[$error_type]++;

                $recent_failures[] = [
                    "date_time" => $row["date_time"],
                    "error_message" => $row["error_message"],
                    "http_code" => $row["http_code"],
                    "module" => $row["module"]
                ];
            }

            $study_program = $row["study_program"];
            if (!isset($program_counts[$study_program])) {
                $program_counts[$study_program] = 0;
            }
            $program_counts[$study_program]++;
            $data[] = $row;
        }
        // Calculate statistics
        $success_rate = $total_requests ? ($successful_requests / $total_requests) * 100 : 0;
        $average_response_time = $total_requests ? $total_response_time / $total_requests : 0;
        return ["data" => $data,
            "error_counts" => $error_counts,
            "program_counts" => $program_counts,
            "recent_failures" => $recent_failures,
            "success_rate" => $success_rate,
            "average_response_time" => $average_response_time,];
    }

    /**
     * Retrieves the cron job status for a given job name.
     *
     * Queries the `cron_status` table for the specified job name and returns
     * the associated output and last update timestamp.
     *
     * @param string $job_name The name of the cron job to look up.
     *
     * @return array<string, string>|false Returns an associative array with 'output' and 'last_update' on success, or false on failure.
     */
    public function getCronStatus(string $job_name): array|false
    {
        $sql = "SELECT output, last_update FROM cron_status WHERE job_name = ?";
        $result = $this->db->execute_query($sql, [$job_name]);

        if (!($result instanceof mysqli_result)) {
            return false;
        }

        $row = $result->fetch_assoc();
        if (!$row) {
            return false;
        }
        return [
            'output' => (string) $row['output'],
            'last_update' => (string) $row['last_update'],
        ];

    }

    /**     * Retrieves the status of all cron jobs.
     *
     * @return list<array<string, string|int>>|false Returns an associative array with 'output' and 'last_update' on success, or false on failure.
     */
    public function getAllCronLog(): array|false
    {
        $sql = "SELECT job_name, status, last_update from cron_status ORDER BY last_update";
        $result = $this->db->execute_query($sql);

        if ($result === false) {
            return false;
        }
        if (!($result instanceof mysqli_result)) {
            return false;
        }
        $rows = [];
        while ($row = $result->fetch_assoc()) {

            $rows[] = [
                'job_name' => (string) $row['job_name'],
                'status' => (string) $row['status'],
                'last_update' => (string) $row['last_update'],
            ];
        }

        return $rows;
    }

}
