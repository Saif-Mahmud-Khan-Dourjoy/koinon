<?php

namespace koinon\thesis_offer\model;

use DateTime;
use mysqli;
use mysqli_result;
use PHPMailer\PHPMailer\Exception;

class ThesisOfferModel
{
    public function __construct(protected mysqli $db)
    {
    }
    public function getDb(): mysqli
    {
        return $this->db;
    }

    public function escapeString(string $string): string
    {
        return $this->db->real_escape_string($string);
    }

    /**
     * @param string $search_term
     * @param string $start_date
     * @param string $end_date
     * @param string $search_institute
     * @param string $search_dept
     * @param string $search_degree
     * @param int $user_type
     * @return bool|mysqli_result
     */
    public function getOffers(string $search_term, string $start_date, string $end_date, string $search_institute, string $search_dept, string $search_degree, int $user_type) //Search Function
    {
        $search_term = $this->db->real_escape_string($search_term);
        $sql = "SELECT a.*, b.id AS lehrstuhl_id, b.shortname AS chair_short, c.id AS dept_id, c.title AS dept_title
                  FROM lehre__abschlussarbeiten_offer a
                  LEFT JOIN lehrstuhl b ON a.chair_id = b.id
                  LEFT JOIN department c ON b.department = c.id
                  WHERE a.valid_until >= a.date_created AND a.active = 1 AND a.status = 0";

        $params = [];

        if (!empty($search_term)) {
            $sql .= " AND (a.title LIKE ? OR
                            a.contact LIKE ? OR
                            c.title LIKE ? OR
                            a.description LIKE ? OR
                            a.requirements LIKE ? OR
                            b.shortname LIKE ? OR
                            b.name LIKE ?) ";
            $params = array_merge($params, array_fill(0, 7, "%$search_term%"));
        }

        // Date filters
        if (!empty($start_date)) {
            $timestamp = strtotime((string) $start_date);
            if ($timestamp !== false) {
                $sql .= " AND a.date_created >= ?";
                $params[] = date('Y-m-d', $timestamp);
            }
        }

        if (!empty($end_date)) {
            $timestamp = strtotime((string) $end_date);
            if ($timestamp !== false) {
                $sql .= " AND a.valid_until <= ?";
                $params[] = date('Y-m-d', $timestamp);
            }
        }

        // Institute filter
        if ($user_type != 2 && $search_institute != 0) {
            $sql .= " AND a.chair_id = ?";
            $params[] = $search_institute;
        }

        if ($user_type != 2 && $search_dept != 0) {
            $sql .= " AND c.id = ?";
            $params[] = $search_dept;
        }

        if ($search_degree != -1) {
            $sql .= " AND a.degree_id = ?";
            $params[] = $search_degree;
        }

        return $this->db->execute_query($sql, $params);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getOfferDetails(int $offerId): ?array
    {
        $query = "SELECT a.*, b.id AS lehrstuhl_id, b.name as chair_name, b.shortname AS chair_short, 
                     c.id AS dept_id, c.title AS dept_title, d.ab_name AS degree_name 
              FROM lehre__abschlussarbeiten_offer a
              LEFT JOIN lehrstuhl b ON a.chair_id = b.id 
              LEFT JOIN department c ON b.department = c.id 
              LEFT JOIN abschluss_mgmt d ON a.degree_id = d.abschlussid 
              WHERE a.id = ?";

        $stmt = $this->db->prepare($query);

        if (!$stmt instanceof \mysqli_stmt) {
            return null; // Query preparation failed
        }

        $stmt->bind_param('i', $offerId);

        if (!$stmt->execute()) {
            return null; // Execution failed
        }

        $result = $stmt->get_result();

        if (!$result instanceof \mysqli_result) {
            return null; // Getting result failed
        }

        return $result->fetch_assoc() ?: null;
    }


    /**
     * @param list<int> $degreeIds
     * @return list<string>
     */
    public function getDegreeNames(array $degreeIds): array
    {
        if (empty($degreeIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($degreeIds), '?'));
        $sql = "SELECT ab_name FROM abschluss_mgmt WHERE abschlussid IN ($placeholders)";
        $result = $this->db->execute_query($sql, $degreeIds);

        if (!($result instanceof \mysqli_result)) {
            return [];
        }

        $degreeNames = [];
        while ($row = $result->fetch_assoc()) {
            if (isset($row['ab_name']) && is_string($row['ab_name'])) {
                $degreeNames[] = $row['ab_name'];
            }
        }

        return $degreeNames;
    }


    /**
     * @param list<int> $sdgIds
     * @param string $language 'de' or 'en'
     * @return list<string>
     */
    public function getSdgNames(array $sdgIds, string $language): array
    {
        if (empty($sdgIds)) {
            return [];
        }

        $languageColumn = ($language === 'de') ? 'sdg_de' : 'sdg_en';
        $placeholders = implode(',', array_fill(0, count($sdgIds), '?'));
        $query = "SELECT $languageColumn AS sdg_name FROM source__sdg WHERE id IN ($placeholders)";

        $result = $this->db->execute_query($query, $sdgIds);

        if (!($result instanceof \mysqli_result)) {
            return [];
        }

        $sdgNames = [];
        while ($row = $result->fetch_assoc()) {
            if (isset($row['sdg_name']) && is_string($row['sdg_name'])) {
                $sdgNames[] = $row['sdg_name'];
            }
        }

        return $sdgNames;
    }


    /**
     * @return array<int, string> Degree ID => Degree name
     */
    public function getDegreeOptions(): array
    {
        $query = "SELECT ab_name, abschlussid FROM abschluss_mgmt WHERE exchange_prog = ? AND active = ?";
        $result = $this->db->execute_query($query, [0, 1]);

        if (!($result instanceof \mysqli_result)) {
            return [];
        }

        $degreeOptions = [];
        while ($row = $result->fetch_assoc()) {
            if (
                isset($row['abschlussid'], $row['ab_name']) &&
                is_numeric($row['abschlussid']) &&
                is_string($row['ab_name'])
            ) {
                $degreeOptions[(int)$row['abschlussid']] = $row['ab_name'];
            }
        }

        return $degreeOptions;
    }


    /**
     * @param string $orgId
     * @return array{name: string}|null
     */
    public function getChairName(string $orgId): ?array
    {
        $query = "SELECT name FROM lehrstuhl WHERE id = ? AND active = 1";
        $stmt = $this->db->prepare($query);

        if (!($stmt instanceof \mysqli_stmt)) {
            return null;
        }

        $stmt->bind_param('s', $orgId);
        $stmt->execute();

        $result = $stmt->get_result();
        if (!($result instanceof \mysqli_result)) {
            return null;
        }

        $row = $result->fetch_assoc();

        return is_array($row) && isset($row['name']) && is_string($row['name']) ? ['name' => $row['name']] : null;
    }

    /**
     * @param string $language
     * @return array<int, string> // id => sdg_name
     */
    public function getSdgOptions(string $language): array
    {
        $languageColumn = $language === 'de' ? 'sdg_de' : 'sdg_en';
        $query = "SELECT id, $languageColumn AS sdg_name FROM source__sdg";
        $result = $this->db->execute_query($query);

        if (!($result instanceof \mysqli_result)) {
            return [];
        }

        $options = [];
        while ($row = $result->fetch_assoc()) {
            $id = isset($row['id']) ? (int)$row['id'] : null;
            $name = $row['sdg_name'] ?? null;

            if ($id !== null && is_string($name)) {
                $options[$id] = $name;
            }
        }

        return $options;
    }


    /**
     * @param array{
     *   final_user: string,
     *   title: string,
     *   chair_id: int,
     *   created_by: int,
     *   degree_id: string,
     *   public: int, // or bool cast to int
     *   contact: string,
     *   date_created: string,
     *   valid_until: string,
     *   description: string,
     *   requirements: string,
     *   reference: string,
     *   extern_url: string,
     *   sdg: string,
     *   sdg_ids: string
     * } $data
     * @return int|false Inserted ID or false on failure
     */
    public function insertThesisOffer(array $data)
    {
        $query = "INSERT INTO lehre__abschlussarbeiten_offer 
        (username, status, title, chair_id, created_by, degree_id, public, contact, date_created, valid_until, description, requirements, reference, extern_url, sdg, sdg_id)
        VALUES (?, 0, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $this->db->prepare($query);
        if ($stmt === false) {
            // Prepare failed
            return false;
        }

        // Force correct types for bind_param
        $username = (string) $data['final_user'];
        $title = (string) $data['title'];
        $chair_id = (int) $data['chair_id'];
        $created_by = (int) $data['created_by'];
        $degree_id = is_numeric($data['degree_id']) ? (int)$data['degree_id'] : 0;
        $public = (int) $data['public'];
        $contact = (string) $data['contact'];
        $date_created = (string) $data['date_created'];
        $valid_until = (string) $data['valid_until'];
        $description = (string) $data['description'];
        $requirements = (string) $data['requirements'];
        $reference = (string) $data['reference'];
        $extern_url = (string) $data['extern_url'];
        $sdg = (string) $data['sdg'];
        $sdg_ids = (string) $data['sdg_ids'];

        $bind = $stmt->bind_param(
            'sssisssssssssis',
            $username,
            $title,
            $chair_id,
            $created_by,
            $degree_id,
            $public,
            $contact,
            $date_created,
            $valid_until,
            $description,
            $requirements,
            $reference,
            $extern_url,
            $sdg,
            $sdg_ids
        );

        if ($bind === false) {
            return false;
        }

        $exec = $stmt->execute();
        if ($exec === false) {
            return false;
        }

        $insertId = $this->db->insert_id;

        // If insert_id is 0 or empty, return false (means no insert or error)
        if (empty($insertId)) {
            return false;
        }

        return (int) $insertId;
    }

    public function insertLog(int $offerId, int $userId, int $chairId): void
    {
        $query = "INSERT INTO lehre__abschlussarbeiten_offer_logs (offer_id, user_id, chair_id, last_edited, action) 
              VALUES (?, ?, ?, ?, 'offer_created')";

        $stmt = $this->db->prepare($query);
        if ($stmt === false) {
            // Handle prepare failure (throw exception or log error)
            throw new \RuntimeException('Failed to prepare statement');
        }

        $date = date("Y-m-d H:i:s");
        $stmt->bind_param('iiis', $offerId, $userId, $chairId, $date);

        $stmt->execute();
        $stmt->close();
    }

    /**
     * @param string $matrikel
     * @return mysqli_result|bool
     */
    public function getApplicationsByMatrikel(string $matrikel): \mysqli_result|bool // Application
    {
        $matrikel = $this->db->real_escape_string($matrikel);
        $query = "SELECT a.*, b.* FROM lehre__abschlussarbeiten_offer_students a
              JOIN lehre__abschlussarbeiten_offer b ON a.thesis_offer_id = b.id
              WHERE a.active = 1 AND a.status = 2 AND b.active = 1 AND b.status = 0 AND a.matrikel = ?";
        return $this->db->execute_query($query, [$matrikel]);
    }

    /**
     * @return string
     * @throws \Exception if no offer is found
     */
    public function getOfferTitle(int $offer_id): string
    {
        $query = "SELECT title FROM lehre__abschlussarbeiten_offer WHERE id = ?";
        $result = $this->db->execute_query($query, [$offer_id]);

        if (!($result instanceof \mysqli_result)) {
            throw new \RuntimeException("Query failed for offer_id $offer_id.");
        }

        $row = $result->fetch_assoc();

        if (!$row || !isset($row['title'])) {
            throw new \RuntimeException("Offer title not found for offer_id $offer_id.");
        }

        return (string)$row['title'];
    }



    /**
     * @return mysqli_result|bool
     */
    public function getAllApplications(int $offer_id): mysqli_result|bool
    {
        $query = "
        SELECT DISTINCT a.*, b.degree_id
        FROM lehre__abschlussarbeiten_offer_students a
        JOIN lehre__abschlussarbeiten_offer b ON a.thesis_offer_id = b.id
        WHERE a.active = 1 AND a.status = 2 AND b.status = 0 AND b.active = 1
        AND a.thesis_offer_id = ?
    ";

        return $this->db->execute_query($query, [$offer_id]);
    }


    public function getApplicationsForRejection(mixed $offer_id): ?\mysqli_result
    {
        $offerIdInt = $this->sanitizeOfferId($offer_id);
        if ($offerIdInt === null) {
            return null;
        }

        $query = "SELECT a.username, b.title 
              FROM lehre__abschlussarbeiten_offer_students a
              INNER JOIN lehre__abschlussarbeiten_offer b ON a.thesis_offer_id = b.id
              WHERE a.active = 1 AND b.active = 1 AND a.status = 2 AND b.status = 0 AND thesis_offer_id = ?";

        $result = $this->db->execute_query($query, [$offerIdInt]);

        // Only return if it's a mysqli_result; otherwise null
        return ($result instanceof \mysqli_result) ? $result : null;
    }



    public function rejectAllApplications(mixed $offer_id): void
    {
        $offerIdInt = $this->sanitizeOfferId($offer_id);
        if ($offerIdInt === null) {
            // Cannot proceed with invalid ID
            return;
        }

        $query = "UPDATE lehre__abschlussarbeiten_offer_students 
              SET status = 4 
              WHERE thesis_offer_id = ?";
        $this->db->execute_query($query, [$offerIdInt]);
    }

    private function sanitizeOfferId(mixed $offer_id): ?int
    {
        if (is_int($offer_id)) {
            return $offer_id > 0 ? $offer_id : null;
        }

        if (is_string($offer_id) && ctype_digit($offer_id)) {
            $intId = (int)$offer_id;
            return $intId > 0 ? $intId : null;
        }

        return null;
    }

    public function getThesisForRejection(mixed $id): ?\mysqli_result
    {
        // Sanitize and validate $id
        $thesisId = is_numeric($id) ? (int)$id : null;
        if ($thesisId === null) {
            return null;
        }

        $query = "SELECT a.*,
                     b.title,
                     b.degree_id,
                     b.date_created,
                     b.valid_until,
                     b.description,
                     b.requirements,
                     b.reference,
                     b.extern_url,
                     b.contact,
                     d.ab_name AS degree_name
              FROM lehre__abschlussarbeiten_offer_students a
              JOIN lehre__abschlussarbeiten_offer b ON a.thesis_offer_id = b.id
              LEFT JOIN abschluss_mgmt d ON b.degree_id = d.abschlussid
              WHERE a.active = 1 AND b.active = 1 AND a.id = ?";

        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            return null; // prepare failed
        }

        $stmt->bind_param('i', $thesisId);
        $stmt->execute();

        $result = $stmt->get_result();
        return ($result instanceof \mysqli_result) ? $result : null;
    }


    public function updateThesisStatus(mixed $id): bool
    {
        // Validate and sanitize $id
        $thesisId = is_numeric($id) ? (int)$id : null;
        if ($thesisId === null) {
            return false;
        }

        $query = "UPDATE lehre__abschlussarbeiten_offer_students 
              SET status = 4 
              WHERE active = 1 AND id = ?";

        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            return false; // prepare failed
        }

        $stmt->bind_param('i', $thesisId);

        if (!$stmt->execute()) {
            return false; // execution failed
        }

        return $stmt->affected_rows > 0;
    }


    public function deleteOffer(mixed $offerId): bool
    {
        $id = is_numeric($offerId) ? (int)$offerId : null;
        if ($id === null) {
            return false;
        }

        $query = "UPDATE lehre__abschlussarbeiten_offer SET active=0 WHERE id=?";
        $stmt = $this->db->prepare($query);

        if (!$stmt) {
            return false; // prepare failed
        }

        $stmt->bind_param('i', $id);

        return $stmt->execute();
    }


    public function logDeletion(mixed $offerId, int $userId, int $chairId): bool // Delete offer
    {
        $offerId = is_numeric($offerId) ? (int)$offerId : null;
        $query = "INSERT INTO lehre__abschlussarbeiten_offer_logs (offer_id, user_id, chair_id, last_edited, action) 
          VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            return false; // prepare failed
        }
        $timestamp = date("Y-m-d H:i:s");
        $action = 'offer_deleted';

        $stmt->bind_param('iiiss', $offerId, $userId, $chairId, $timestamp, $action);
        return $stmt->execute();
    }

    public function getOfferTitleToDelete(mixed $offerId): string|false|null
    {
        $offerId = is_numeric($offerId) ? (int)$offerId : null;
        if ($offerId === null) {
            return false; // invalid input
        }

        $query = "SELECT title FROM lehre__abschlussarbeiten_offer WHERE id=?";
        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            return false; // prepare failed
        }

        $stmt->bind_param('i', $offerId);
        $stmt->execute();

        $result = $stmt->get_result();
        if (!$result) {
            return false; // get_result failed
        }

        $row = $result->fetch_assoc();
        if (!$row || !isset($row['title'])) {
            return null; // no record found
        }

        return (string)$row['title'];
    }


    public function getStudentsByOfferTitle(string $offerTitle): \mysqli_result|false
    {
        $query = "SELECT a.username AS usern, b.title 
              FROM lehre__abschlussarbeiten_offer_students a
              INNER JOIN lehre__abschlussarbeiten_offer b ON a.thesis_offer_id = b.id
              WHERE a.active=1 AND b.title=?";

        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            return false; // prepare failed
        }

        $stmt->bind_param('s', $offerTitle);
        $stmt->execute();

        $result = $stmt->get_result();
        if (!$result) {
            return false; // get_result failed
        }

        return $result;
    }

    /**
     * @param mixed $offerId
     * @return array<string, mixed>
     */
    public function getOfferDetailsToDelete(mixed $offerId): array
    {
        $offerId = is_numeric($offerId) ? (int)$offerId : null;
        if ($offerId === null) {
            return []; // invalid input returns empty array
        }
        $query = "SELECT * FROM lehre__abschlussarbeiten_offer WHERE id=?";
        $stmt = $this->db->prepare($query);

        if (!$stmt) {
            return []; // prepare failed returns empty array
        }

        $stmt->bind_param('i', $offerId);

        if (!$stmt->execute()) {
            return []; // execute failed returns empty array
        }

        $result = $stmt->get_result();

        if (!$result) {
            return []; // get_result failed returns empty array
        }

        $row = $result->fetch_assoc();

        // Return empty array if no row found instead of null
        return is_array($row) ? $row : [];
    }



    /**
     * @param int $contactId
     * @return array<string, mixed>|false|null
     */
    public function getContactEmail(int $contactId): array|false|null
    {
        $query = "SELECT username FROM lehre__abschlussarbeiten_offer_students WHERE active = 1 AND id = ?";
        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            return false; // prepare failed
        }
        $stmt->bind_param('i', $contactId);
        if (!$stmt->execute()) {
            return false; // execute failed
        }
        $result = $stmt->get_result();
        if (!$result) {
            return false; // get_result failed
        }
        return $result->fetch_assoc(); // returns array<string, string>|null
    }


    /**
     * @param int $offerId
     * @return mysqli_result|false
     */
    public function getOfferDetailsToApply(int $offerId): mysqli_result|false
    {
        $query = "SELECT a.*, 
                     b.id AS lehrstuhl_id, 
                     b.name AS chair_name, 
                     b.shortname AS chair_short, 
                     c.id AS dept_id, 
                     c.title AS dept_title, 
                     d.ab_name AS degree_name 
              FROM lehre__abschlussarbeiten_offer a
              LEFT JOIN lehrstuhl b ON a.chair_id = b.id 
              LEFT JOIN department c ON b.department = c.id
              LEFT JOIN abschluss_mgmt d ON a.degree_id = d.abschlussid 
              WHERE a.id = ?";

        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            return false; // prepare failed
        }

        if (!$stmt->bind_param('i', $offerId)) {
            return false; // bind_param failed
        }

        if (!$stmt->execute()) {
            return false; // execute failed
        }

        $result = $stmt->get_result();
        if (!$result) {
            return false; // get_result failed
        }

        return $result; // mysqli_result on success
    }


    /**
     * @param int $offerId
     * @return array<string, mixed>|false|null
     */
    public function fetchOfferData(int $offerId): array|false|null
    {
        $query = "SELECT username, title, degree_id, contact, date_created, valid_until, description, requirements 
              FROM lehre__abschlussarbeiten_offer 
              WHERE id = ?";

        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            return false; // prepare failed
        }

        if (!$stmt->bind_param('i', $offerId)) {
            return false; // bind_param failed
        }

        if (!$stmt->execute()) {
            return false; // execute failed
        }

        $result = $stmt->get_result();
        if (!$result) {
            return false; // get_result failed
        }

        return $result->fetch_assoc(); // returns array|null
    }

    /**
     * @param int $status
     * @param array{
     *     matrikel: string,
     *     firstname: string,
     *     lastname: string,
     *     username: string
     * } $userdata
     * @param int $offerId
     * @param string $motivation
     * @return bool
     */
    public function applyForOffer(int $status, array $userdata, int $offerId, string $motivation): bool
    {
        $query = "INSERT INTO lehre__abschlussarbeiten_offer_students 
                 (status, matrikel, thesis_offer_id, vorname, name, motivation, username, application_created) 
              VALUES 
                 (?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            return false; // prepare failed
        }

        $applicationDate = date('Y-m-d');

        $bind = $stmt->bind_param(
            'iissssss',
            $status,
            $userdata['matrikel'],
            $offerId,
            $userdata['firstname'],
            $userdata['lastname'],
            $motivation,
            $userdata['username'],
            $applicationDate
        );

        if (!$bind) {
            return false; // bind_param failed
        }

        if (!$stmt->execute()) {
            return false; // execute failed
        }

        return $stmt->affected_rows > 0;
    }


    /**
     * @param int $offerId
     * @return array<string, mixed>|null False on failure or null if no record found
     */
    public function getThesisDetailsForConfirmation(int $offerId): ?array
    {
        $query = "SELECT a.*, b.title, b.username AS supervisor 
              FROM lehre__abschlussarbeiten_offer_students a
              JOIN lehre__abschlussarbeiten_offer b ON a.thesis_offer_id = b.id
              WHERE a.active = 1 AND b.active = 1 AND a.id = ?";

        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            return null; // prepare failed
        }

        $stmt->bind_param('i', $offerId);

        if (!$stmt->execute()) {
            return null; // execute failed
        }

        $result = $stmt->get_result();
        if (!$result) {
            return null; // get_result failed
        }

        return $result->fetch_assoc() ?: null;
    }


    public function updateThesisStatusForConfirm(int $offerId, int $status): bool
    {
        $query = "UPDATE lehre__abschlussarbeiten_offer_students 
              SET status = ? WHERE active = 1 AND id = ?";
        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            return false; // prepare failed
        }
        $stmt->bind_param('ii', $status, $offerId);
        if (!$stmt->execute()) {
            return false; // execute failed
        }
        return $stmt->affected_rows > 0;
    }


    /**
     * Get all active applications for a given thesis offer excluding a specific application ID.
     *
     * @param int $thesisOfferId
     * @param int $excludeId
     * @return array<int, array<string, mixed>> Returns an array of associative arrays representing applications.
     */
    public function getOtherApplications(int $thesisOfferId, int $excludeId): array
    {
        $query = "SELECT * FROM lehre__abschlussarbeiten_offer_students 
              WHERE active = 1 AND id != ? AND thesis_offer_id = ?";

        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            return []; // or throw an exception if preferred
        }
        $stmt->bind_param('ii', $excludeId, $thesisOfferId);

        if (!$stmt->execute()) {
            return []; // or handle error
        }

        $result = $stmt->get_result();
        if (!$result) {
            return []; // handle error if needed
        }

        return $result->fetch_all(MYSQLI_ASSOC);
    }


    public function rejectApplication(int $applicationId): void // Confirm
    {
        $query = "UPDATE lehre__abschlussarbeiten_offer_students 
              SET status = 4 WHERE active = 1 AND id = ?";

        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            // Optionally, throw an exception or handle the error
            return;
        }

        $stmt->bind_param('i', $applicationId);
        $stmt->execute();
        // Optionally, check $stmt->affected_rows to confirm update
    }


    public function closeOffer(int $thesisOfferId): void // Confirm
    {
        $closedDate = (new DateTime())->format('Y-m-d');
        $query = "UPDATE lehre__abschlussarbeiten_offer 
              SET status = 1, date_closed = ? WHERE id = ?";

        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            // handle prepare error, optionally throw exception or log
            return;
        }

        $stmt->bind_param('si', $closedDate, $thesisOfferId);
        $stmt->execute();


    }


    /**
     * @param int $offerId
     * @return array<string, mixed>|null
     */
    public function getThesisDetailsForForm(int $offerId): ?array // Confirm
    {
        $query = "SELECT a.*, b.title, b.degree_id, b.date_created, b.valid_until, 
                     b.description, b.requirements, b.reference,b.extern_url, b.contact, d.ab_name AS degree_name 
              FROM lehre__abschlussarbeiten_offer_students a
              JOIN lehre__abschlussarbeiten_offer b ON a.thesis_offer_id = b.id
              LEFT JOIN abschluss_mgmt d ON b.degree_id = d.abschlussid
              WHERE a.active = 1 AND b.active = 1 AND a.id = ?";

        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            return null; // preparation failed
        }

        $stmt->bind_param('i', $offerId);

        if (!$stmt->execute()) {
            return null; // execution failed
        }

        $result = $stmt->get_result();
        if (!$result) {
            return null; // result retrieval failed
        }

        return $result->fetch_assoc() ?: null;
    }

    /**
     * @param int $id
     * @return array<string, mixed>|null
     */
    public function getThesisOfferById(int $id): ?array // Edit thesis Offer
    {
        $query = "SELECT * FROM lehre__abschlussarbeiten_offer WHERE id = ?";
        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            return null; // preparation failed
        }

        $stmt->bind_param('i', $id);

        if (!$stmt->execute()) {
            return null; // execution failed
        }

        $result = $stmt->get_result();
        if (!$result) {
            return null; // result retrieval failed
        }

        return $result->fetch_assoc() ?: null;
    }

    /**
     * @param array<string, mixed>$data
     * @return bool
     */
    public function updateThesisOffer(array $data): bool
    {
        $query = "UPDATE lehre__abschlussarbeiten_offer SET
        title = ?, degree_id = ?, public = ?, contact = ?, date_created = ?, description = ?, 
        requirements = ?, reference = ?, extern_url = ?, sdg = ?, sdg_id = ?
        WHERE id = ?";

        $stmt = $this->db->prepare($query);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param(
            'ssissssssisi',
            $data['title'],
            $data['degree_id'],
            $data['public'],
            $data['contact'],
            $data['date_created'],
            $data['description'],
            $data['requirements'],
            $data['reference'],
            $data['extern_url'],
            $data['sdg'],
            $data['sdg_ids'],
            $data['id']
        );

        $stmt->execute();
        return $stmt->affected_rows > 0;
    }


    public function insertEditLog(int $offerId, int $userId, int $chairId): void // Edit thesis Offer
    {
        $query = "INSERT INTO lehre__abschlussarbeiten_offer_logs (offer_id, user_id, chair_id, last_edited, action)
              VALUES (?, ?, ?, ?, 'offer_edited')";
        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            // optionally log or throw an error
            return;
        }
        $date = date("Y-m-d H:i:s");
        $stmt->bind_param('iiis', $offerId, $userId, $chairId, $date);

        $stmt->execute();
    }

    /**
     * @throws Exception
     */
    public function closeExpiredOffers(): void // index
    {
        $query = "SELECT id, valid_until FROM lehre__abschlussarbeiten_offer WHERE active = 1 AND status != 1";
        $result = $this->db->execute_query($query);

        if (!$result instanceof \mysqli_result) {
            return; // Or throw exception/log error if needed
        }

        $currentDate = new \DateTimeImmutable('now');

        while ($row = $result->fetch_assoc()) {
            if (
                isset($row['id'], $row['valid_until']) &&
                is_numeric($row['id']) &&
                is_string($row['valid_until'])
            ) {
                try {
                    $endDate = new \DateTimeImmutable($row['valid_until']);
                    if ($currentDate > $endDate) {
                        $updateQuery = "UPDATE lehre__abschlussarbeiten_offer SET status = 1 WHERE id = ?";
                        $this->db->execute_query($updateQuery, [(int)$row['id']]);
                    }
                } catch (\Exception) {
                    // Optional: log invalid date format
                    continue;
                }
            }
        }
    }


    public function getActiveOffers(): \mysqli_result|bool // index
    {
        $query = "SELECT a.*, 
                     b.id AS lehrstuhl_id, 
                     b.shortname AS chair_short, 
                     c.id AS dept_id, 
                     c.title AS dept_title 
              FROM lehre__abschlussarbeiten_offer a  
              LEFT JOIN lehrstuhl b ON a.chair_id = b.id 
              LEFT JOIN department c ON b.department = c.id
              WHERE a.valid_until >= a.date_created 
              AND a.active = 1 
              AND a.status = 0";

        return $this->db->execute_query($query);
    }
    /**
     * Get distinct chair names based on user's organization.
     *
     * @param array{org: int} $userdata
     * @return list<string>
     */
    public function getChairs(array $userdata): array // Index, Global
    {
        $query = "SELECT DISTINCT l.name 
              FROM lehrstuhl l 
              JOIN lehre__abschlussarbeiten_offer o ON l.id = o.chair_id 
              WHERE l.id = ? 
                AND l.active = 1 
                AND o.active = 1";

        $result = $this->db->execute_query($query, [$userdata['org']]);

        if (!$result instanceof \mysqli_result) {
            return [vars('select_chair')]; // fallback if query fails
        }

        $chairs = [vars('select_chair')];

        while ($row = $result->fetch_assoc()) {
            if (isset($row['name'])) {
                $chairs[] = $row['name'];
            }
        }

        return $chairs;
    }


    /**
     * Get distinct department titles based on user's organization.
     *
     * @param array{org: int} $userdata
     * @return list<string>
     */
    public function getDepartments(array $userdata): array
    {
        $query = "SELECT DISTINCT d.title 
              FROM department d 
              JOIN lehrstuhl l ON d.id = l.department 
              JOIN lehre__abschlussarbeiten_offer o ON l.id = o.chair_id 
              WHERE l.id = ? 
                AND l.active = 1 
                AND d.active = 1 
                AND o.active = 1";

        $result = $this->db->execute_query($query, [$userdata['org']]);
        $departments = [];

        if ($result instanceof \mysqli_result) {
            while ($row = $result->fetch_assoc()) {
                if (isset($row['title']) && is_string($row['title'])) {
                    $departments[] = $row['title'];
                }
            }
        }

        return $departments === [] ? [vars('select_dept')] : $departments;
    }


    public function getApplications(?int $matrikel = null): mysqli_result|bool // index, application
    {
        $sql = "SELECT DISTINCT * FROM lehre__abschlussarbeiten_offer WHERE active = 1 AND status = 0";
        $params = [];

        if ($matrikel !== null) {
            $sql .= " AND matrikel = ?";
            $params[] = $matrikel;
        }

        return $this->db->execute_query($sql, $params);
    }


    public function getDegreeName(string $degree_id): string // index, application
    {
        $query = "SELECT ab_name FROM abschluss_mgmt WHERE abschlussid = ? AND active = 1";
        $result = $this->db->execute_query($query, [$degree_id]);

        if (!$result instanceof \mysqli_result) {
            return 'Unknown Degree';
        }

        $row = $result->fetch_assoc();

        return isset($row['ab_name']) ? (string)$row['ab_name'] : 'Unknown Degree';
    }


    public function getApplicationCount(int $thesis_offer_id): int // index, application
    {
        $query = "SELECT COUNT(*) as applications FROM lehre__abschlussarbeiten_offer_students 
              WHERE thesis_offer_id = ? AND status != 4";

        $result = $this->db->execute_query($query, [$thesis_offer_id]);
        if (!$result instanceof \mysqli_result) {
            return 0;
        }
        $row = $result->fetch_assoc();

        return $row ? (int)$row['applications'] : 0;
    }

    public function getChangelog(): \mysqli_result|bool // index, changelog
    {
        $query = "SELECT a.*, b.id AS id, b.active, b.title AS title, c.name AS chair_name
              FROM lehre__abschlussarbeiten_offer_logs a  
              LEFT JOIN lehrstuhl c ON a.chair_id = c.id
              LEFT JOIN lehre__abschlussarbeiten_offer b ON a.offer_id = b.id 
              ORDER BY last_edited DESC 
              LIMIT 100";

        return $this->db->execute_query($query);
    }

    public function getOfferCount(): int // index, statistics
    {
        $query = "SELECT COUNT(*) as offer_count FROM lehre__abschlussarbeiten_offer WHERE active";
        $result = $this->db->execute_query($query);
        if (!$result instanceof \mysqli_result) {
            return 0;
        }
        $row = $result->fetch_assoc();

        return $row ? (int)$row['offer_count'] : 0;
    }

    public function getApplicationCountForStats(): int // index, statistics
    {
        $query = "SELECT COUNT(*) as application_count FROM lehre__abschlussarbeiten_offer_students 
              WHERE active AND status != 4";
        $result = $this->db->execute_query($query);
        if (!$result instanceof \mysqli_result) {
            return 0;
        }
        $row = $result->fetch_assoc();

        return $row ? (int)$row['application_count'] : 0;
    }

    /**
     * @return array<int|string, string>
     */

    public function getSemesters(): array // index, statistics
    {
        $query = "SELECT * FROM semester WHERE startdate < '" . date("Y-m-d") . "' ORDER BY enddate DESC LIMIT 6";
        $result = $this->db->execute_query($query);
        $semesters = [0 => vars('all_semesters')];
        if (!$result instanceof \mysqli_result) {
            return $semesters; // fallback with just the default value
        }
        while ($row = $result->fetch_assoc()) {
            if (isset($row['semesterid'], $row['title'])) {
                $semesters[(int)$row['semesterid']] = (string)$row['title'];
            }
        }

        return $semesters;
    }

    public function getFilteredApplicationCount(int $selected_semester): int // index, statistics
    {
        $query = "SELECT tumonline_short as title, startdate as start, enddate as enddate 
              FROM semester WHERE active = 1 AND semesterid = ?";
        $result = $this->db->execute_query($query, [$selected_semester]);

        if (!$result || !$result instanceof \mysqli_result) {
            return 0;
        }

        $semester_dates = $result->fetch_assoc();

        if (!$semester_dates || empty($semester_dates['start']) || empty($semester_dates['enddate'])) {
            return 0;
        }

        $query = "SELECT COUNT(*) as applications FROM lehre__abschlussarbeiten_offer_students 
              WHERE active = 1 
              AND application_created >= ? 
              AND application_created <= ? 
              AND status != 4";

        $result = $this->db->execute_query($query, [$semester_dates['start'], $semester_dates['enddate']]);

        if (!$result || !$result instanceof \mysqli_result) {
            return 0;
        }

        $row = $result->fetch_assoc();

        return $row && isset($row['applications']) ? (int)$row['applications'] : 0;
    }


    public function getClosedOffers(): \mysqli_result|bool // index, closeOffer
    {
        $query = "SELECT o.id, o.title, o.degree_id, o.date_created, o.valid_until, o.date_closed, 
                     COUNT(s.id) AS applic_quantity
              FROM lehre__abschlussarbeiten_offer o
              LEFT JOIN lehre__abschlussarbeiten_offer_students s 
                     ON o.id = s.thesis_offer_id AND s.status != 4
              WHERE o.status = 1
              GROUP BY o.id, o.title, o.degree_id, o.date_created, o.valid_until, o.date_closed
              ORDER BY o.date_created DESC";

        return $this->db->execute_query($query);
    }

    public function getDegreeNamesForOffers(string $degree_id): string // index, closedOffer
    {
        $query = "SELECT ab_name FROM abschluss_mgmt WHERE abschlussid = ? AND active = 1";
        $result = $this->db->execute_query($query, [$degree_id]);

        if (!$result || !$result instanceof \mysqli_result) {
            return ''; // Return empty string if query failed
        }

        $degree_names = [];
        while ($row = $result->fetch_assoc()) {
            if (isset($row['ab_name'])) {
                $degree_names[] = $row['ab_name'];
            }
        }

        return implode(", ", $degree_names);
    }

    public function fetchDegreeNameById(string $degree_id): string // render table
    {
        $query = "SELECT ab_name FROM abschluss_mgmt WHERE abschlussid = ? AND active = 1";
        $result = $this->db->execute_query($query, [$degree_id]);

        if (!$result || !($result instanceof \mysqli_result)) {
            return 'Unknown Degree';
        }

        $row = $result->fetch_assoc();

        return isset($row['ab_name']) && is_string($row['ab_name'])
            ? $row['ab_name']
            : 'Unknown Degree';
    }

    public function fetchApplicationCountByOffer(int $thesis_offer_id): int // render table
    {
        $query = "SELECT COUNT(*) as applications FROM lehre__abschlussarbeiten_offer_students 
              WHERE thesis_offer_id = ? AND status != 4";
        $result = $this->db->execute_query($query, [$thesis_offer_id]);
        if (!$result || !($result instanceof \mysqli_result)) {
            return 0;
        }
        $row = $result->fetch_assoc();

        return $row ? (int)$row['applications'] : 0;
    }

    public function hasStudentApplied(int $matrikel, int $thesis_offer_id): bool // render table
    {
        $query = "SELECT 1 FROM lehre__abschlussarbeiten_offer_students 
              WHERE active = 1 AND matrikel = ? 
              AND thesis_offer_id = ?";

        $result = $this->db->execute_query($query, [$matrikel, $thesis_offer_id]);
        if (!$result || !($result instanceof \mysqli_result)) {
            return false ;
        }
        return $result->num_rows > 0;
    }


}
