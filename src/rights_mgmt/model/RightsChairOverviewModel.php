<?php

namespace koinon\rights_mgmt\model;

use DateMalformedStringException;
use DateTime;
use DateTimeInterface;
use koinon\models\common\rights_mgmt\RightsCategory;
use koinon\models\common\rights_mgmt\RightsOverview;
use koinon\models\common\rights_mgmt\RightsRequests;
use koinon\models\common\user\Chair;
use koinon\rights_mgmt\model\DTOs\ChairApprovalRequests;
use koinon\rights_mgmt\model\DTOs\ChairHead;
use koinon\rights_mgmt\model\DTOs\RightRequestWithOverview;
use mysqli;
use mysqli_result;
use mysqli_stmt;

readonly class RightsChairOverviewModel
{
    /**
     * @param mysqli $db
     */
    public function __construct(private mysqli $db)
    {
    }




    /**
     * Fetches chair information by organization ID.
     *
     * @param int $orgId
     * @return Chair|null
     */
    public function getChairInfo(int $orgId): ?Chair
    {
        return Chair::loadById($orgId);
    }

    /**
     *  @return list<RightsCategory>
     */
    public function getAllRightCategory(): array
    {
        return RightsCategory::fetchAll();
    }
    /**
     *  @return list<RightsOverview>
     */
    public function getAllRightsOverview(): array
    {
        return RightsOverview::fetchAll();
    }
    /**
     *  @return list<RightsOverview>
     */
    public function categorieswithOutCentralTeaching(): array
    {
        return RightsOverview::withOutCentralTeaching();
    }


    /**
     * Fetches a right request with user and chair info for approval and returns it as an object with camelCase keys.
     *
     * @param int $userId
     * @param int $requestId
     * @return object|null
     * @throws DateMalformedStringException
     */
    public function getRequestForApproval(int $userId, int $requestId): ?object
    {
        $query = "
        SELECT r.*, o.*, u.lastname, u.firstname, u.id AS user_id, u.username ,l.name,  l.shortname
        FROM rights__requests r
        JOIN rights__overview o ON r.right_id = o.id
        JOIN user u ON r.user_id = u.id
        JOIN lehrstuhl l ON r.chair = l.id
        WHERE (l.leitung_id = ? OR l.manager = ?) AND r.id = ?
    ";

        $stmt = $this->db->prepare($query);

        if (!$stmt instanceof mysqli_stmt) {
            return null;
        }

        $stmt->bind_param('iii', $userId, $userId, $requestId);
        $stmt->execute();

        $result = $stmt->get_result();

        if (!$result instanceof mysqli_result) {
            return null;
        }

        /** @var array<string, mixed>|false $row */
        $row = $result->fetch_assoc();


        return new ChairApprovalRequests(
            status: (int)$row['status'],
            id: (int)$row['id'],
            right_id: (int)$row['right_id'],
            requested_limit: new DateTime($row['requested_limit']),
            request_initiated: new DateTime($row['request_initiated']),
            approved: (int)$row['approved'],
            title: $row['title'],
            description: $row['description'],
            lastname: $row['lastname'],
            firstname: $row['firstname'],
            user_id: $row['user_id'],
            chair_name: $row['name'],
            username: $row['username'],
            shortname: $row['shortname']
        );
    }

    /**
     * Approves or rejects a right request.
     *
     * @param int $requestId
     * @param int $userId
     * @param string $userFirstname
     * @param string $userLastname
     * @param string $approvalType 'a' for approve, 'r' for reject
     * @param array<string, string> $approvalText
     * @return bool True if the update was successful, false otherwise
     */
    public function approveRequest(
        int $requestId,
        int $userId,
        string $userFirstname,
        string $userLastname,
        string $approvalType,
        array $approvalText
    ): bool {
        $approvedNote = $approvalText[$approvalType] . ' by ' . $userLastname . ', ' . $userFirstname . ' (' . $userId . ') at ' . date('d.m.Y');
        $approvedNote = $this->db->real_escape_string($approvedNote);

        if ($approvalType === 'a') {
            $query = "
            UPDATE rights__requests r
            JOIN lehrstuhl l ON r.chair = l.id
            SET r.approved = 1, r.approved_by = ?, r.log = ?
            WHERE (l.leitung_id = ? OR l.manager = ?) AND r.id = ?
        ";
        } else {
            $query = "
            UPDATE rights__requests r
            JOIN lehrstuhl l ON r.chair = l.id
            SET r.active = 0, r.approved_by = ?, r.log = ?
            WHERE (l.leitung_id = ? OR l.manager = ?) AND r.id = ?
        ";
        }

        $stmt = $this->db->prepare($query);

        if (!$stmt instanceof mysqli_stmt) {
            return false;
        }

        $stmt->bind_param('isiii', $userId, $approvedNote, $userId, $userId, $requestId);
        $stmt->execute();

        return $this->db->affected_rows > 0;
    }
    /**
     * Fetches a specific right request by its ID, chair ID, and user ID.
     *
     * @param int $chairId The ID of the chair (organization). Corresponds to $userdata['org'].
     * @param int $userId The ID of the user. Corresponds to $userdata['id'].
     * @param int $requestId The ID of the request. Corresponds to $request['db']['del'].
     * @return RightRequestWithOverview|null An object containing the request details if found, null otherwise, or in error.
     */
    public function getSpecificRightRequest(int $chairId, int $userId, int $requestId): ?RightRequestWithOverview
    {
        $query = "
            SELECT r.status, r.id, r.right_id, r.requested_limit, 
                     r.request_initiated, r.approved, o.title, o.description 
            FROM rights__requests r
            JOIN rights__overview o ON r.right_id = o.id
            WHERE r.chair = ? AND r.user_id = ? AND r.id = ?
        ";

        $stmt = $this->db->prepare($query);

        if (!$stmt instanceof mysqli_stmt) {
            return null;
        }


        $stmt->bind_param('iii', $chairId, $userId, $requestId);

        if (!$stmt->execute()) {
            // Optional: Log error: error_log("Failed to execute statement: " . $stmt->error);
            $stmt->close();
            return null;
        }

        $result = $stmt->get_result();

        if (!$result instanceof mysqli_result) {
            $stmt->close();
            return null;
        }

        /** @var array<string, mixed>|null $row */
        $row = $result->fetch_assoc(); // fetch_assoc returns null if no row is found

        $stmt->close(); // Always close the statement
        return new RightRequestWithOverview(
            status: (int)$row['status'],
            id: (int)$row['id'],
            right_id: (int)$row['right_id'],
            requested_limit: $row['requested_limit'],
            request_initiated: $row['request_initiated'],
            approved: (int)$row['approved'],
            title: $row['title'],
            description: $row['description']
        );

    }


    /**
     * Deactivates a specific right request.
     *
     * @param int $chairId The ID of the chair (organization). Corresponds to $userdata['org'].
     * @param int $userId The ID of the user. Corresponds to $userdata['id'].
     * @param int $requestId The ID of the request. Corresponds to $request['db']['del'].
     * @return bool True, if the request was successfully deactivated (at least one row affected), false otherwise.
     */
    public function deactivateRightRequest(int $chairId, int $userId, int $requestId): bool
    {
        $query = "
            UPDATE rights__requests
            SET active = 0
            WHERE chair = ? AND user_id = ? AND id = ?
        ";

        $stmt = $this->db->prepare($query);

        if (!$stmt instanceof mysqli_stmt) {
            return false;
        }

        $stmt->bind_param('iii', $chairId, $userId, $requestId);

        if (!$stmt->execute()) {
            $stmt->close();
            return false;
        }

        $affected_rows = $this->db->affected_rows;
        $stmt->close();

        return $affected_rows > 0;
    }

    public function getChairHead(int|string|null $org): object|null
    {
        $stmt = $this->db->prepare("
        SELECT 
            l.id AS chair_id, l.name AS chair_name,
            u.id AS user_id, u.firstname, u.lastname
        FROM lehrstuhl l
        JOIN user u ON l.leitung_id = u.id
        WHERE l.id = ?
    ");

        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('i', $org);
        $stmt->execute();

        $result = $stmt->get_result();
        $row = $result->fetch_assoc();

        if (!$row) {
            return null;
        }


        return new chairHead(
            id: (int)$row['user_id'],
            firstname: $row['firstname'],
            lastname: $row['lastname'],
            chairId: (int)$row['chair_id'],
            chairName: $row['chair_name']
        );
    }

    /**
     * Creates a new rights request.
     *
     * @param array{
     *   id: int,
     *   org: int
     * } $userdata User data containing id and org information
     * @param array{
     *   db: array{
     *     requested_right: int,
     *     comment?: string
     *   }
     * } $request Request data containing right and comment information
     * @param DateTimeInterface $requested_limit The requested limit date
     * @param int|null $approved Approval status (optional)
     * @param int|null $approved_by ID of the approver (optional)
     * @param string|null $approved_note Approval note (optional)
     * @return int|false Returns the ID of the newly created request or false on failure
     */
    public function createRightsRequest(
        array $userdata,
        array $request,
        DateTimeInterface $requested_limit,
        ?int $approved = null,
        ?int $approved_by = null,
        ?string $approved_note = null
    ): int|false {
        return RightsRequests::add(
            userId: $userdata['id'],
            rightId: $request['db']['requested_right'],
            requestedLimit: $requested_limit->format('Y-m-d'),
            requestInitiated: date('Y-m-d H:i:s'),
            comment: $request['db']['comment'] ?? null,
            chair: $userdata['org'],
            approved: $approved ?? 0,
            approvedBy: $approved_by,
            log: $approved_note
        );
    }


    /**
     * Fetches all active rights requests with their overview information for a specific user and chair.
     *
     * @param int $userId User ID
     * @param int $chairId Chair/organization ID
     * @return list<RightRequestWithOverview>
     */
    public function getUserRightsRequests(int $userId, int $chairId): array
    {
        $query = "SELECT r.status, r.id, r.right_id, r.requested_limit, 
                     r.request_initiated, r.approved, o.title, o.description 
              FROM rights__requests r 
              JOIN rights__overview o ON r.right_id = o.id 
              WHERE r.user_id = ? AND r.chair = ? AND r.active 
              ORDER BY r.requested_limit DESC, r.right_id ASC";

        $stmt = $this->db->prepare($query);

        if (!$stmt instanceof mysqli_stmt) {
            return [];
        }

        $stmt->bind_param('ii', $userId, $chairId);

        if (!$stmt->execute()) {
            $stmt->close();
            return [];
        }

        $result = $stmt->get_result();

        if (!$result instanceof mysqli_result) {
            $stmt->close();
            return [];
        }

        $requests = [];
        while ($row = $result->fetch_assoc()) {
            $requests[] = new RightRequestWithOverview(
                status: (int)$row['status'],
                id: (int)$row['id'],
                right_id: (int)$row['right_id'],
                requested_limit: $row['requested_limit'],
                request_initiated: $row['request_initiated'],
                approved: (int)$row['approved'],
                title: $row['title'],
                description: $row['description']
            );
        }

        $stmt->close();
        return $requests;
    }

    /**
     * @param int $userId
     * @return array<ChairApprovalRequests>
     * @throws DateMalformedStringException
     */
    public function getChairRightsRequests(int $userId): array
    {
        $query = "SELECT l.shortname, r.status, r.id, r.right_id, 
                        r.requested_limit, r.request_initiated, r.approved, 
                        o.title, o.description, u.lastname, u.firstname 
                 FROM rights__requests r 
                 JOIN rights__overview o ON r.right_id = o.id 
                 JOIN user u ON r.user_id = u.id 
                 JOIN lehrstuhl l ON r.chair = l.id 
                 WHERE (l.leitung_id = ? OR l.manager = ?) 
                 AND r.active 
                 ORDER BY r.requested_limit DESC, r.right_id ASC";

        $stmt = $this->db->prepare($query);

        if (!$stmt instanceof mysqli_stmt) {
            return [];
        }

        $stmt->bind_param('ii', $userId, $userId);

        if (!$stmt->execute()) {
            $stmt->close();
            return [];
        }

        $result = $stmt->get_result();
        $requests = [];

        while ($row = $result->fetch_assoc()) {
            $requests[] = new ChairApprovalRequests(
                status: (int)$row['status'],
                id: (int)$row['id'],
                right_id: (int)$row['right_id'],
                requested_limit: new DateTime($row['requested_limit']),
                request_initiated: new DateTime($row['request_initiated']),
                approved: (int)$row['approved'],
                title: $row['title'],
                description: $row['description'],
                lastname: $row['lastname'],
                firstname: $row['firstname'],
                shortname: $row['shortname']
            );
        }

        $stmt->close();
        return $requests;
    }


}
