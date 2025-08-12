<?php

namespace koinon\rights_mgmt\model;

use DateMalformedStringException;
use DateTime;
use koinon\models\common\rights_mgmt\RightsCategory;
use koinon\models\common\rights_mgmt\RightsOverview;
use koinon\rights_mgmt\model\DTOs\ChairApprovalRequests;
use MyMailer;
use mysqli;
use PHPMailer\PHPMailer\Exception;

readonly class RightsOverviewModel
{
    /**
     * @param mysqli $db
     */
    public function __construct(private mysqli $db)
    {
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
    public function getAllRightRoles(): array
    {
        return RightsOverview::fetchAll();
    }

    /**
     * @param int|null $status
     * @param int|null $categoryId
     * @param int|null $rightId
     * @param int|null $by_id
     * @return list<ChairApprovalRequests>
     * @throws DateMalformedStringException
     */
    public function getChairApprovalRequests(?int $status = null, ?int $categoryId = null, ?int $rightId = null, ?int $by_id = null): array
    {


        $where = ['r.active = 1'];

        if ($status === 0) {
            $where[] = 'r.approved = 0';
        } else {
            $where[] = 'r.status = ' . $status;
            $where[] = 'r.approved = 1';
        }

        if ($categoryId) {
            $where[] = 'o.category = ' . $categoryId;
        }

        if ($rightId) {
            $where[] = 'r.right_id = ' . $rightId;
        }
        if ($by_id) {
            $where = ['r.active = 1 AND r.id = ' . $by_id];
        }
        $sql = "SELECT r.status, r.id, r.right_id, r.requested_limit, r.request_initiated, r.approved, 
                o.title,o.description, o.internal_note, u.lastname, u.firstname, u.username, l.tumonline_orgid, 
                l.shortname as lehrstuhl, l.lrz 
                FROM rights__requests r 
                JOIN rights__overview o ON r.right_id = o.id 
                JOIN user u ON r.user_id = u.id 
                JOIN lehrstuhl l ON r.chair = l.id 
                WHERE " . implode(' AND ', $where) . "
                ORDER BY r.requested_limit DESC , r.right_id ASC";

        $result = $this->db->execute_query($sql);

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
                username: $row['username'],
                orgid: (int)$row['tumonline_orgid'],
                orgnummer:  $row['lrz'],
                internal_note: $row['internal_note'],
                shortname: $row['lehrstuhl'],
            );
        }

        return $requests;
    }


    /**
     * Process the approval or rejection of a right request
     *
     * @param ChairApprovalRequests $right
     * @param string $approvalType
     * @param array<string, string> $approvalText
     * @param string $comment
     * @param array<string, string|int> $userData
     * @param int $id
     * @return array{success: bool, message: string}
     * @throws Exception
     */
    public function processApproval(
        ChairApprovalRequests $right,
        string $approvalType,
        array $approvalText,
        string $comment,
        array $userData,
        int $id
    ): array {
        $approved_note = sprintf(
            "%s by %s, %s (%s) at %s",
            $approvalText[$approvalType],
            $userData['lastname'],
            $userData['firstname'],
            $userData['id'],
            date('d.m.Y')
        );

        $approved_note = $this->db->real_escape_string($approved_note);
        $comment = $this->db->real_escape_string($comment);

        if ($approvalType === 'a') {
            $query = "UPDATE rights__requests 
                     SET status = 2, 
                         approved_comment = ?, 
                         log = CONCAT(log, ?) 
                     WHERE id = ?";
        } else {
            $query = "UPDATE rights__requests 
                     SET active = 0, 
                         approved_comment = ?, 
                         log = CONCAT(log, ?) 
                     WHERE id = ?";
        }

        $stmt = $this->db->prepare($query);
        $stmt->bind_param("ssi", $comment, $approved_note, $id);

        if (!$stmt->execute()) {
            return [
                'success' => false,
                'message' => "Database error: " . $this->db->error
            ];
        }

        // Prepare and send a notification email
        $msg = $this->prepareNotificationEmail(
            $right,
            $approvalText[$approvalType],
            $comment,
            $userData
        );

        $msg_title = 'Rechtebeantragung ' . $approvalText[$approvalType];
        $msg_recipient = $right->username . '@mytum.de';

        $mailSuccess = MyMailer::simpleSendMail($msg, $msg_title, $msg_recipient);

        return [
            'success' => $mailSuccess,
            'message' => $mailSuccess ? 'success' : 'Error: Email failed to send.'
        ];
    }

    /**
     * Prepare the notification email content
     *
     * @param ChairApprovalRequests $right
     * @param string $approvalStatus
     * @param string $comment
     * @param array<string, string|int> $userData
     * @return string
     */
    private function prepareNotificationEmail(
        ChairApprovalRequests $right,
        string $approvalStatus,
        string $comment,
        array $userData
    ): string {
        $msg = '<h1 style="margin-top: 50px;">' . vars('rights_req') . ' ' . $approvalStatus . '</h1>';
        $msg .= sprintf(
            '<p>%s %s %s %s %s %s %s %s %s.</p>',
            vars('your_rights'),
            $right->title,
            vars('at_org'),
            $right->shortname,
            vars('created_by'),
            $userData['firstname'],
            $userData['lastname'],
            vars('on'),
            date("d.m.Y") . ' ' . $approvalStatus
        );

        if (strlen($comment) > 1) {
            $msg .= '<p>' . vars('comment') . ': ' . $comment . '</p>';
        }

        return $msg;
    }

}
