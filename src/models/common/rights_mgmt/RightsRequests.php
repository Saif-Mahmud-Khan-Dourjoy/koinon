<?php

namespace koinon\models\common\rights_mgmt;

use koinon\models\common\CacheAll;
use mysqli;
use mysqli_result;
use mysqli_stmt;

final class RightsRequests extends CacheAll
{
    public function __construct(
        public int     $id,
        public ?int    $active,
        public ?int    $chair,
        public ?int    $user_id,
        public ?int    $right_id,
        public ?string $requested_limit,
        public ?string $comment,
        public ?string $request_initiated,
        public ?int    $approved,
        public ?int    $approved_by,
        public ?string $approved_comment,
        public ?int    $status,
        public ?string $log
    ) {
    }

    /**
     * Create a RightsRequest instance from a database row.
     *
     * @param array{
     *   id: int,
     *   active: int|null,
     *   chair: int|null,
     *   user_id: int|null,
     *   right_id: int|null,
     *   requested_limit: string|null,
     *   comment: string|null,
     *   request_initiated: string|null,
     *   approved: int|null,
     *   approved_by: int|null,
     *   approved_comment: string|null,
     *   status: int|null,
     *   log: string|null
     * } $row
     * @return RightsRequests
     */
    public static function fromRow(array $row): RightsRequests
    {
        return new RightsRequests(
            $row['id'],
            $row['active'],
            $row['chair'],
            $row['user_id'],
            $row['right_id'],
            $row['requested_limit'],
            $row['comment'],
            $row['request_initiated'],
            $row['approved'],
            $row['approved_by'],
            $row['approved_comment'],
            $row['status'],
            $row['log']
        );
    }

    /**
     * Load an active RightsRequest by ID.
     *
     * @param mysqli $db
     * @param int $id
     * @return RightsRequests|null
     */
    public static function loadById(mysqli $db, int $id): ?RightsRequests
    {

        $stmt = $db->prepare('SELECT * FROM rights__requests WHERE active = 1 AND id = ?');

        if (!$stmt instanceof mysqli_stmt) {
            return null;
        }

        $stmt->bind_param('i', $id);
        $executed = $stmt->execute();

        if (!$executed) {
            $stmt->close();
            return null;
        }

        $result = $stmt->get_result();
        $stmt->close();

        if (!$result instanceof mysqli_result) {

            return null;
        }

        /**
         * @var array{
         *   id: int, active: int|null, chair: int|null, user_id: int|null, right_id: int|null,
         *   requested_limit: string|null, comment: string|null, request_initiated: string|null,
         *   approved: int|null, approved_by: int|null, approved_comment: string|null,
         *   status: int|null, log: string|null
         * }|false $row
         */
        $row = $result->fetch_assoc();
        $result->free();

        return is_array($row) ? self::fromRow($row) : null;
    }

    /**
     * Fetch all active RightsRequest records, ordered by request initiation time descending.
     * @return list<RightsRequests>
     */
    #[\Override]
    public static function fetchAll(): array
    {
        global $db;

        if (!$db instanceof mysqli) {
            return [];
        }


        $query = 'SELECT * FROM rights__requests WHERE active = 1 ORDER BY request_initiated DESC';
        $result = $db->execute_query($query);

        if (!$result instanceof mysqli_result) {
            // Optionally log $db->error here
            return [];
        }

        /**
         * @var list<array{
         *   id: int, active: int|null, chair: int|null, user_id: int|null, right_id: int|null,
         *   requested_limit: string|null, comment: string|null, request_initiated: string|null,
         *   approved: int|null, approved_by: int|null, approved_comment: string|null,
         *   status: int|null, log: string|null
         * }> $rows
         */
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $result->free();

        return array_map(
            static fn (array $row): RightsRequests => self::fromRow($row),
            $rows
        );
    }

    /**
     * Adds a new rights request to the database.
     *
     * @param ?int $userId ID of the user making the request. Can be null.
     * @param ?int $rightId ID of the right being requested. Can be null.
     * @param ?string $requestedLimit Requested limit date in 'YYYY-MM-DD' format. Can be null.
     * @param string $requestInitiated Datetime the request was initiated in 'YYYY-MM-DD HH:MM:SS' format.
     *                                 This must be provided by the application (e.g., using `date('Y-m-d H:i:s')`).
     * @param ?string $comment Optional comment for the request. Defaults to null.
     * @param ?int $chair Optional chair ID associated with the request. Defaults to null.
     * @param int $active Active status (e.g., 1 for active, 0 for inactive). Defaults to 1.
     * @param int $approved Approval status (e.g., 0 for pending, 1 for approved, other values for different states). Defaults to 0.
     * @param ?int $approvedBy ID of the user who approved/rejected the request. Can be null. Defaults to null.
     * @param ?string $approvedComment Optional comment from the approver. Can be null. Defaults to null.
     * @param int $status Overall status of the request (e.g., 1 for open/new). Defaults to 1.
     * @param ?string $log Optional logging information. Can be null. Defaults to null.
     *
     * @return int|false The ID of the newly inserted row on success, false on failure.
     */
    public static function add(
        ?int $userId,
        ?int $rightId,
        ?string $requestedLimit,
        string $requestInitiated,
        ?string $comment = null,
        ?int $chair = null,
        int $active = 1,
        int $approved = 0,
        ?int $approvedBy = null,
        ?string $approvedComment = null,
        int $status = 1,
        ?string $log = null
    ): int|false {
        global $db;

        $sql = "INSERT INTO rights__requests (
                    user_id, right_id, requested_limit, request_initiated, comment,
                    chair, active, approved, approved_by, approved_comment, status, `log`
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $db->prepare($sql);

        if (!$stmt instanceof mysqli_stmt) {
            return false;
        }


        $types = "iisssiiiisis";

        $stmt->bind_param(
            $types,
            $userId,
            $rightId,
            $requestedLimit,
            $requestInitiated,
            $comment,
            $chair,
            $active,
            $approved,
            $approvedBy,
            $approvedComment,
            $status,
            $log
        );

        $executed = $stmt->execute();

        if (!$executed) {
            $stmt->close();
            return false;
        }

        $insertedId = $db->insert_id;
        $stmt->close();

        if (is_numeric($insertedId) && $insertedId > 0) {
            return (int)$insertedId;
        }

        return false;
    }

}
