<?php

namespace koinon\project_study_offer\model;

use DateTime;
use mysqli;
use mysqli_result;
use PHPMailer\PHPMailer\Exception;

class ProjectOfferExportLogModel
{
    public function __construct(private readonly mysqli $db)
    {
    }

    public function getLogsData(array $selectedChairIds): array
    {
        $chairIds = implode(',', array_map('intval', $selectedChairIds));
        $logsData = [];

        $query = "
            SELECT logs.*, o.title, o.created_by, o.date_created
            FROM lehre__projects_offer_logs AS logs
            JOIN lehre__projects_offer AS o ON logs.offer_id = o.id
            WHERE logs.chair_id IN ($chairIds)
        ";

        $result = $this->db->execute_query($query);

        while ($row = $result->fetch_assoc()) {
            $logsData[] = [
                'chair_id' => $row['chair_id'],
                'title' => $row['title'],
                'created_by' => $row['created_by'],
                'date_created' => $row['date_created'],
                'action' => $row['action']
            ];
        }

        return $logsData;
    }

    public function getAllChairs(): array
    {
        $chairData = [];
        $query = "
            SELECT DISTINCT l.id AS chair_id, l.name AS chair_name
            FROM lehre__projects_offer AS o
            JOIN lehrstuhl AS l ON o.chair_id = l.id
            WHERE o.active = 1
        ";

        $result = $this->db->execute_query($query);

        while ($row = $result->fetch_assoc()) {
            $chairData[$row['chair_id']] = $row['chair_name'];
        }

        return $chairData;
    }

    public function getUserChair(int $chairId): array
    {
        $chairData = [];
        $query = "
            SELECT l.id AS chair_id, l.name AS chair_name
            FROM lehrstuhl AS l
            WHERE l.id = ?
        ";

        $result = $this->db->execute_query($query, [$chairId]);

        while ($row = $result->fetch_assoc()) {
            $chairData[$row['chair_id']] = $row['chair_name'];
        }

        return $chairData;
    }
}
