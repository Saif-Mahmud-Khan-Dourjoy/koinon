<?php

namespace koinon\thesis_offer\model;

use DateTime;
use mysqli;
use mysqli_result;
use PHPMailer\PHPMailer\Exception;

class ThesisOfferExportLogModel
{
    public function __construct(private readonly mysqli $db)
    {
    }

    /**
     * @param array<string,mixed> $selectedChairIds
     * @return array<int, array<string, mixed>>
     */
    public function getLogsData(array $selectedChairIds): array
    {

        if (empty($selectedChairIds)) {
            return [];
        }

        //        $chairIds = implode(',', array_map('intval', $selectedChairIds));
        //        $logsData = [];

        $placeholders = implode(',', array_fill(0, count($selectedChairIds), '?'));
        $sql = "
            SELECT logs.*, o.title, o.created_by, o.date_created
            FROM lehre__abschlussarbeiten_offer_logs AS logs
            JOIN lehre__abschlussarbeiten_offer AS o ON logs.offer_id = o.id
            WHERE logs.chair_id IN ($placeholders)
        ";

        $result = $this->db->execute_query($sql, $selectedChairIds);
        if (!($result instanceof \mysqli_result)) {
            // Not a result set, probably true or false on error
            return [];
        }

        $logsData = [];
        while ($row = $result->fetch_assoc()) {
            $logsData[] = [
                'chair_id' => $row['chair_id'],
                'title' => $row['title'],
                'created_by' => $row['created_by'],
                'date_created' => $row['date_created'],
                'action' => $row['action'],
            ];
        }

        return $logsData;

    }
    /**
     * @return array<int, string>
     */
    public function getAllChairs(): array
    {
        $chairData = [];
        $query = "
            SELECT DISTINCT l.id AS chair_id, l.name AS chair_name
            FROM lehre__abschlussarbeiten_offer AS o
            JOIN lehrstuhl AS l ON o.chair_id = l.id
            WHERE o.active = 1
        ";

        $result = $this->db->execute_query($query);

        if (!($result instanceof \mysqli_result)) {
            // Query failed or returned no result set
            return [];
        }

        while ($row = $result->fetch_assoc()) {
            $chairData[(int)$row['chair_id']] = (string) ($row['chair_name'] ?? '');
        }

        return $chairData;
    }

    /**
     * @param int $chairId
     * @return array<int, string>
     */
    public function getUserChair(int $chairId): array
    {
        $chairData = [];
        $query = "
            SELECT l.id AS chair_id, l.name AS chair_name
            FROM lehrstuhl AS l
            WHERE l.id = ?
        ";

        $result = $this->db->execute_query($query);

        if (!($result instanceof \mysqli_result)) {
            // Query failed or returned no result set
            return [];
        }

        while ($row = $result->fetch_assoc()) {
            $chairData[(int)$row['chair_id']] = (string) ($row['chair_name'] ?? '');
        }

        return $chairData;
    }
}
