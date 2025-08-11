<?php

namespace koinon\project_study_offer\model;

use DateTime;
use mysqli;
use mysqli_result;
use PHPMailer\PHPMailer\Exception;

class ProjectOfferModels
{
    public function __construct(private readonly mysqli $db)
    {
    }
    public function getDb()
    {
        return $this->db;
    }
    public function escapeString($string)
    {
        return $this->db->real_escape_string($string);
    }

    public function getChairs($userdata): array //$arr_chair
    {
        $arr_chair = [vars('select_chair')];
        $query = "SELECT DISTINCT l.name 
                  FROM lehrstuhl l 
                  JOIN lehre__projects_offer o ON l.id = o.chair_id 
                  WHERE l.id = ? AND l.active = 1 AND o.active = 1";

        if ($stmt = $this->db->prepare($query)) {
            $stmt->bind_param("i", $userdata['org']);
            $stmt->execute();
            $result = $stmt->get_result();

            while ($row = $result->fetch_assoc()) {
                $arr_chair[] = $row['name'];
            }
            $stmt->close();
        }
        return $arr_chair ?: [];
    }

    public function getDepartments(): array // $arr_dept
    {
        $arr_dept = [vars('select_dept')];

        $query = "SELECT DISTINCT title FROM department WHERE active = 1";
        $result = $this->db->execute_query($query);

        while ($row = $result->fetch_assoc()) {
            $arr_dept[] = $row['title'];
        }
        return $arr_dept ?: [];
    }

    public function getDegreeOptions(): array // $degree_options, new create
    {
        $degree_options = [];

        $query = "SELECT ab_name, abschlussid FROM abschluss_mgmt WHERE exchange_prog = 0 AND active = 1";
        $result = $this->db->execute_query($query);

        while ($row = $result->fetch_assoc()) {
            $degree_options[$row['abschlussid']] = $row['ab_name'];
        }
        return $degree_options ?: [];
    }

    public function fetchDegreeNameById($degree_id)  // render table
    {
        $query = "SELECT ab_name FROM abschluss_mgmt WHERE abschlussid = ? AND active = 1";
        if ($stmt = $this->db->prepare($query)) {
            $stmt->bind_param("i", $degree_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            $stmt->close();
            return $row['ab_name'] ?? 'Unknown Degree';
        }
        return 'Unknown Degree';
    }

    public function fetchApplicationCountByOffer($offer_id) // render table
    {
        $query = "SELECT COUNT(*) as applications FROM lehre__projects_offer_students 
                  WHERE active AND project_offer_id = ? AND status != 4";
        if ($stmt = $this->db->prepare($query)) {
            $stmt->bind_param("i", $offer_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            $stmt->close();
            return $row['applications'] ?? 0;
        }
        return 0;
    }

    public function hasStudentApplied($matrikel, $offer_id): bool // render table
    {
        $query = "SELECT * FROM lehre__projects_offer_students WHERE active AND matrikel = ? AND project_offer_id = ?";
        if ($stmt = $this->db->prepare($query)) {
            $stmt->bind_param("ii", $matrikel, $offer_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $applied = $result->num_rows > 0;
            $stmt->close();
            return $applied;
        }
        return false;
    }

    public function getOffers($search_term, $start_date, $end_date, $search_institute, $search_dept, $search_degree, $user_type) //Search Function
    {
        $query = "SELECT a.*, 
                     b.id AS lehrstuhl_id, 
                     b.shortname AS chair_short, 
                     c.id AS dept_id, 
                     c.title AS dept_title
              FROM lehre__projects_offer a
              LEFT JOIN lehrstuhl b ON a.chair_id = b.id
              LEFT JOIN department c ON b.department = c.id
              WHERE a.valid_until >= a.date_created 
              AND a.active = 1 
              AND a.status = 0";

        $params = [];
        $types = "";

        // Apply search term filter
        if (!empty($search_term)) {
            $query .= " AND (a.title LIKE ? OR
                         a.contact LIKE ? OR
                         c.title LIKE ? OR
                         a.description LIKE ? OR
                         a.requirements LIKE ? OR
                         b.shortname LIKE ? OR
                         b.name LIKE ?)";
            $search_like = "%$search_term%";
            $params = array_merge($params, [$search_like, $search_like, $search_like, $search_like, $search_like, $search_like, $search_like]);
            $types .= "sssssss";
        }

        // Apply start date filter
        if (!empty($start_date)) {
            $query .= " AND a.date_created >= ?";
            $params[] = date('Y-m-d', strtotime((string) $start_date));
            $types .= "s";
        }

        // Apply end date filter
        if (!empty($end_date)) {
            $query .= " AND a.valid_until <= ?";
            $params[] = date('Y-m-d', strtotime((string) $end_date));
            $types .= "s";
        }

        // Apply chair filter (if user is not chair)
        if ($user_type != 2 && !empty($search_institute) && $search_institute != 0) {
            $query .= " AND a.chair_id LIKE ?";
            $params[] = "%$search_institute%";
            $types .= "s";
        }

        // Apply department filter (if user is not chair)
        if ($user_type != 2 && !empty($search_dept) && $search_dept != 0) {
            $query .= " AND c.id LIKE ?";
            $params[] = "%$search_dept%";
            $types .= "s";
        }

        // Apply degree filter
        if ($search_degree != -1) {
            $query .= " AND a.degree_id LIKE ?";
            $params[] = "%$search_degree%";
            $types .= "s";
        }

        // Prepare statement
        $stmt = $this->db->prepare($query);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }

        $stmt->execute();
        return $stmt->get_result();
    }

    public function getOfferDetails($offerId) // Details Page
    {
        $query = "SELECT a.*, b.id AS lehrstuhl_id, b.name as chair_name, b.shortname AS chair_short, c.id AS dept_id, c.title AS dept_title, d.ab_name AS degree_name 
              FROM lehre__projects_offer a
              LEFT JOIN lehrstuhl b ON a.chair_id = b.id 
              LEFT JOIN department c ON b.department = c.id 
              LEFT JOIN abschluss_mgmt d ON a.degree_id = d.abschlussid 
              WHERE a.id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param('i', $offerId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getDegreeNames($degreeIds): array // Details Page
    {
        if (empty($degreeIds)) {
            return [];
        }

        // Create placeholders for each ID
        $placeholders = implode(',', array_fill(0, count($degreeIds), '?'));
        $sql = "SELECT ab_name FROM abschluss_mgmt WHERE abschlussid IN ($placeholders)";

        $result = $this->db->execute_query($sql, $degreeIds);

        $degreeNames = [];
        while ($row = $result->fetch_assoc()) {
            $degreeNames[] = $row['ab_name'];
        }
        return $degreeNames;
    }

    public function getSdgNames($sdgIds, $language): array // Details Page
    {
        if (empty($sdgIds)) {
            return [];
        }

        $languageColumn = ($language === 'de') ? 'sdg_de' : 'sdg_en';
        // Create placeholders for each ID
        $placeholders = implode(',', array_fill(0, count($sdgIds), '?'));
        $sql = "SELECT $languageColumn AS sdg_name FROM source__sdg WHERE id IN ($placeholders)";
        $result = $this->db->execute_query($sql, $sdgIds);

        $sdgNames = [];
        while ($row = $result->fetch_assoc()) {
            $sdgNames[] = $row['sdg_name'];
        }
        return $sdgNames;
    }
    public function deleteOffer($offerId) // Delete offer
    {
        $query = "UPDATE lehre__projects_offer SET active=0 WHERE id=?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param('i', $offerId);
        return $stmt->execute();
    }

    public function getOfferDetailsToDelete($offerId) // Delete offer
    {
        $query = "SELECT * FROM lehre__projects_offer WHERE id=?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param('i', $offerId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function logDeletion($offerId, $userId, $chairId) // Delete offer
    {
        $query = "INSERT INTO lehre__projects_offer_logs (offer_id, user_id, chair_id, last_edited, action) 
          VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($query);
        $timestamp = date("Y-m-d H:i:s");
        $action = 'offer_deleted';

        $stmt->bind_param('iiiss', $offerId, $userId, $chairId, $timestamp, $action);
        return $stmt->execute();
    }

    public function getOfferTitleToDelete($offerId) // Delete offer
    {
        $query = "SELECT title FROM lehre__projects_offer WHERE id=?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param('i', $offerId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc()['title'];
    }

    public function getStudentsByOfferTitle($offerTitle) // Delete Offer
    {
        $query = "SELECT a.username AS usern, b.title 
              FROM lehre__projects_offer_students a
              INNER JOIN lehre__projects_offer b ON a.project_offer_id = b.id
              WHERE a.active=1 AND b.title=?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param('s', $offerTitle);
        $stmt->execute();
        return $stmt->get_result();
    }
    public function getContactEmail($contactId) // Contact
    {
        $query = "SELECT username FROM lehre__projects_offer_students WHERE active = 1 AND id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param('i', $contactId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getProjectDetailsForConfirmation($offerId) // Confirm
    {
        $query = "SELECT a.*, b.title, b.username as supervisor 
              FROM lehre__projects_offer_students a
              JOIN lehre__projects_offer b ON a.project_offer_id = b.id
              WHERE a.active = 1 AND b.active = 1 AND a.id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param('i', $offerId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function updateProjectStatusForConfirm($offerId, $status): void // Confirm
    {
        $query = "UPDATE lehre__projects_offer_students 
              SET status = ? WHERE active = 1 AND id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param('ii', $status, $offerId);
        $stmt->execute();
    }

    public function getOtherApplications($thesisOfferId, $excludeId) // Confirm
    {
        $query = "SELECT * FROM lehre__projects_offer_students 
              WHERE active = 1 AND id != ? AND project_offer_id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param('ii', $excludeId, $thesisOfferId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function rejectApplication($applicationId): void // Confirm
    {
        $query = "UPDATE lehre__projects_offer_students 
              SET status = 4 WHERE active = 1 AND id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param('i', $applicationId);
        $stmt->execute();
    }

    public function closeOffer($thesisOfferId): void // Confirm
    {
        $closedDate = (new DateTime())->format('Y-m-d');
        $query = "UPDATE lehre__projects_offer 
              SET status = 1, date_closed = ? WHERE id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param('si', $closedDate, $thesisOfferId);
        $stmt->execute();
    }

    public function getProjectDetailsForForm($offerId) // Confirm
    {
        $query = "SELECT a.*, b.title, b.degree_id, b.date_created, b.valid_until, 
                     b.description, b.requirements, b.contact, d.ab_name AS degree_name 
              FROM lehre__projects_offer_students a
              JOIN lehre__projects_offer b ON a.project_offer_id = b.id
              LEFT JOIN abschluss_mgmt d ON b.degree_id = d.abschlussid
              WHERE a.active = 1 AND b.active = 1 AND a.id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param('i', $offerId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    public function getThesisForRejection($id) // Reject
    {
        $query = "SELECT a.*,
                     b.title,
                     b.degree_id,
                     b.date_created,
                     b.valid_until,
                     b.description,
                     b.requirements,
                     b.contact,
                     d.ab_name AS degree_name
              FROM lehre__projects_offer_students a
              JOIN lehre__projects_offer b ON a.project_offer_id = b.id
              LEFT JOIN abschluss_mgmt d ON b.degree_id = d.abschlussid
              WHERE a.active = 1 AND b.active = 1 AND a.id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param('i', $id);
        $stmt->execute();
        return $stmt->get_result();
    }

    public function updateThesisStatus($id): bool // Reject
    {
        $query = "UPDATE lehre__projects_offer_students 
              SET status = 4 
              WHERE active = 1 AND id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param('i', $id);
        $stmt->execute();
        return $stmt->affected_rows > 0;
    }
    public function getApplicationsForRejection($offer_id) // Reject All
    {

        $query = "SELECT a.username, b.title 
              FROM lehre__projects_offer_students a
              INNER JOIN lehre__projects_offer b ON a.project_offer_id = b.id
              WHERE a.active = 1 AND b.active = 1 AND a.status = 2 AND b.status = 0 AND project_offer_id =?";

        return $this->db->execute_query($query, [$offer_id]);
    }

    public function rejectAllApplications($offer_id): void // Reject All
    {
        $query = "UPDATE lehre__projects_offer_students 
              SET status = 4 
              WHERE project_offer_id = ?";
        $this->db->execute_query($query, [$offer_id]);
    }

    public function getChairName($orgId) // New Create
    {
        $query = "SELECT name FROM lehrstuhl WHERE id = ? AND active = 1";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param('s', $orgId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getSdgOptions($language): array // new create
    {
        $column = $language === 'de' ? 'sdg_de' : 'sdg_en';
        $query = "SELECT id, $column AS sdg_name FROM source__sdg";
        $result = $this->db->execute_query($query);
        $options = [];
        while ($row = $result->fetch_assoc()) {
            $options[$row['id']] = $row['sdg_name'];
        }
        return $options;
    }

    public function insertProjectOffer($data) // new create
    {
        $query = "INSERT INTO lehre__projects_offer 
        (username, status, title, chair_id, created_by, degree_id, contact, date_created, valid_until, description, requirements, reference, extern_url, sdg, sdg_id)
        VALUES (?, 0, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,?, ?, ?)";

        $stmt = $this->db->prepare($query);
        $stmt->bind_param(
            'ssisssssssssis',
            $data['final_user'],
            $data['title'],
            $data['chair_id'],
            $data['created_by'],
            $data['degree_id'],
            $data['contact'],
            $data['date_created'],
            $data['valid_until'],
            $data['description'],
            $data['requirements'],
            $data['reference'],
            $data['extern_url'],
            $data['sdg'],
            $data['sdg_ids']
        );
        $stmt->execute();
        return $this->db->insert_id;
    }

    public function insertLog($offerId, $userId, $chairId): void // new create
    {
        $query = "INSERT INTO lehre__projects_offer_logs (offer_id, user_id, chair_id, last_edited, action) 
              VALUES (?, ?, ?, ?, 'offer_created')";
        $stmt = $this->db->prepare($query);
        $date = date("Y-m-d H:i:s");
        $stmt->bind_param('iiis', $offerId, $userId, $chairId, $date);
        $stmt->execute();
    }

    public function getProjectOfferById($id) // Edit
    {
        $query = "SELECT * FROM lehre__projects_offer WHERE id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param('i', $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function updateProjectOffer($data): bool // Edit
    {
        $query = "UPDATE lehre__projects_offer SET
    title = ?, degree_id = ?, contact = ?, date_created = ?, description = ?, requirements = ?, reference=?, extern_url=?, sdg = ?, sdg_id = ?
    WHERE id = ?";

        $stmt = $this->db->prepare($query);
        $stmt->bind_param(
            'ssssssssisi',
            $data['title'],
            $data['degree_id'],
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

    public function insertEditLog($offerId, $userId, $chairId): void // Edit
    {
        $query = "INSERT INTO lehre__projects_offer_logs (offer_id, user_id, chair_id, last_edited, action)
              VALUES (?, ?, ?, ?, 'offer_edited')";
        $stmt = $this->db->prepare($query);
        $date = date("Y-m-d H:i:s");
        $stmt->bind_param('iiis', $offerId, $userId, $chairId, $date);
        $stmt->execute();
    }

    public function closeProjectOffer($offerId, $closedDate): bool // Close offer
    {
        $query = "UPDATE lehre__projects_offer SET status = 1, date_closed = ? WHERE id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param('si', $closedDate, $offerId);
        $stmt->execute();
        return $stmt->affected_rows > 0;
    }

    public function getProjectOfferTitle($offerId) // Close offer
    {
        $query = "SELECT title FROM lehre__projects_offer WHERE id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param('i', $offerId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getApplicationsByMatrikel($matrikel) // Application
    {
        $query = "SELECT a.*, b.* FROM lehre__projects_offer_students a
              JOIN lehre__projects_offer b ON a.project_offer_id = b.id
              WHERE a.active = 1 AND a.status = 2 AND b.active = 1 AND b.status = 0 AND a.matrikel = ?";
        return $this->db->execute_query($query, [$matrikel]);
    }
    public function getOfferTitle($offer_id) // Application Details
    {
        $query = "SELECT title FROM lehre__projects_offer WHERE id = ?";
        $result = $this->db->execute_query($query, [$offer_id]);
        return $result->fetch_assoc();
    }

    public function getAllApplications($offer_id) // Application Details
    {
        $query = "SELECT DISTINCT a.*, b.degree_id FROM lehre__projects_offer_students a
              JOIN lehre__projects_offer b ON a.project_offer_id = b.id
              WHERE a.active = 1 AND a.status = 2 AND b.status = 0 AND b.active = 1 AND a.project_offer_id = ?";
        return $this->db->execute_query($query, [$offer_id]);
    }

    public function getOfferDetailsToApply($offerId) // Apply
    {
        $query = "SELECT a.*, 
                     b.id AS lehrstuhl_id, 
                     b.name AS chair_name, 
                     b.shortname AS chair_short, 
                     c.id AS dept_id, 
                     c.title AS dept_title, 
                     d.ab_name AS degree_name 
              FROM lehre__projects_offer a
              LEFT JOIN lehrstuhl b ON a.chair_id = b.id 
              LEFT JOIN department c ON b.department = c.id
              LEFT JOIN abschluss_mgmt d ON a.degree_id = d.abschlussid 
              WHERE a.id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param('i', $offerId);
        $stmt->execute();
        return $stmt->get_result();
    }

    public function fetchOfferData($offerId) // Apply
    {
        $query = "SELECT username, title, degree_id, contact, date_created, valid_until, description, requirements 
              FROM lehre__projects_offer 
              WHERE id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param('i', $offerId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function applyForOffer($status, $userdata, $offerId, $motivation): bool // Apply
    {
        $query = "INSERT INTO lehre__projects_offer_students 
                 (status, matrikel, project_offer_id, vorname, name, motivation, username, application_created) 
              VALUES 
                 (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($query);
        $applicationDate = date('Y-m-d');
        $stmt->bind_param('iissssss', $status, $userdata['matrikel'], $offerId, $userdata['firstname'], $userdata['lastname'], $motivation, $userdata['username'], $applicationDate);
        $stmt->execute();
        return $stmt->affected_rows > 0;
    }

    public function getApplications($matrikel = null) // index, application
    {
        $sql = "SELECT DISTINCT * FROM lehre__projects_offer WHERE active = 1 AND status = 0";
        $params = [];

        if ($matrikel !== null) {
            $sql .= " AND matrikel = ?";
            $params[] = $matrikel;
        }

        return $this->db->execute_query($sql, $params);
    }

    public function getDegreeName($degree_id) // index, application
    {
        $query = "SELECT ab_name FROM abschluss_mgmt WHERE abschlussid = ? AND active = 1";
        $result = $this->db->execute_query($query, [$degree_id]);
        $row = $result->fetch_assoc();

        return $row ? $row['ab_name'] : 'Unknown Degree';
    }

    public function getApplicationCount($project_offer_id): int // index, application
    {
        $query = "SELECT COUNT(*) as applications FROM lehre__projects_offer_students 
              WHERE project_offer_id = ? AND status != 4";

        $result = $this->db->execute_query($query, [$project_offer_id]);
        $row = $result->fetch_assoc();

        return $row ? (int)$row['applications'] : 0;
    }

    public function getChangelog() // index, changelog
    {
        $query = "SELECT a.*, b.id AS id, b.active, b.title AS title, c.name AS chair_name
              FROM lehre__projects_offer_logs a  
              LEFT JOIN lehrstuhl c ON a.chair_id = c.id
              LEFT JOIN lehre__projects_offer b ON a.offer_id = b.id 
              ORDER BY last_edited DESC 
              LIMIT 100";

        return $this->db->execute_query($query);
    }

    public function getOfferCount(): int // index, statistics
    {
        $query = "SELECT COUNT(*) as offer_count FROM lehre__projects_offer WHERE active";
        $result = $this->db->execute_query($query);
        $row = $result->fetch_assoc();

        return $row ? (int)$row['offer_count'] : 0;
    }

    public function getApplicationCountForStats(): int // index, statistics
    {
        $query = "SELECT COUNT(*) as application_count FROM lehre__projects_offer_students 
              WHERE active AND status != 4";
        $result = $this->db->execute_query($query);
        $row = $result->fetch_assoc();

        return $row ? (int)$row['application_count'] : 0;
    }

    public function getSemesters(): array // index, statistics
    {
        $query = "SELECT * FROM semester WHERE startdate < '" . date("Y-m-d") . "' ORDER BY enddate DESC LIMIT 6";
        $result = $this->db->execute_query($query);

        $semesters = [0 => vars('all_semesters')];
        while ($row = $result->fetch_assoc()) {
            $semesters[$row['semesterid']] = $row['title'];
        }

        return $semesters;
    }

    public function getFilteredApplicationCount($selected_semester): int // index, statistics
    {
        $query = "SELECT tumonline_short as title, startdate as start, enddate as enddate 
              FROM semester WHERE active = 1 AND semesterid = ?";
        $result = $this->db->execute_query($query, [$selected_semester]);
        $semester_dates = $result->fetch_assoc();

        if (!$semester_dates) {
            return 0;
        }

        $query = "SELECT COUNT(*) as applications FROM lehre__projects_offer_students 
              WHERE active = 1 
              AND application_created >= ?
              AND application_created <= ? 
              AND status != 4";

        $result = $this->db->execute_query($query, [$semester_dates['start'], $semester_dates['enddate']]);
        $row = $result->fetch_assoc();

        return $row ? (int)$row['applications'] : 0;
    }

    public function getClosedOffers() // index, closeOffer
    {
        $query = "SELECT o.id, o.title, o.degree_id, o.date_created, o.valid_until, o.date_closed, 
                     COUNT(s.id) AS applic_quantity
              FROM lehre__projects_offer o
              LEFT JOIN lehre__projects_offer_students s 
                     ON o.id = s.project_offer_id AND s.status != 4
              WHERE o.status = 1
              GROUP BY o.id, o.title, o.degree_id, o.date_created, o.valid_until, o.date_closed
              ORDER BY o.date_created DESC";

        return $this->db->execute_query($query);
    }

    public function getDegreeNamesForOffers($degree_id): string // index, closedOffer
    {
        $query = "SELECT ab_name FROM abschluss_mgmt WHERE abschlussid = ? AND active = 1";
        $result = $this->db->execute_query($query, [$degree_id]);

        $degree_names = [];
        while ($row = $result->fetch_assoc()) {
            $degree_names[] = $row['ab_name'];
        }

        return implode(", ", $degree_names);
    }
    public function closeExpiredOffers(): void // index
    {
        $query = "SELECT id, valid_until FROM lehre__projects_offer WHERE active = 1 AND status != 1";
        $result = $this->db->execute_query($query);

        $current_date = new DateTime('now');

        while ($row = $result->fetch_assoc()) {
            $end_date = new DateTime($row['valid_until']);
            if ($current_date > $end_date) {
                $update_query = "UPDATE lehre__projects_offer SET status = 1 WHERE id = ?";
                $this->db->execute_query($update_query, [$row['id']]);
            }
        }
    }
    public function getActiveOffers() // index
    {
        $query = "SELECT a.*, 
                     b.id AS lehrstuhl_id, 
                     b.shortname AS chair_short, 
                     c.id AS dept_id, 
                     c.title AS dept_title 
              FROM lehre__projects_offer a  
              LEFT JOIN lehrstuhl b ON a.chair_id = b.id 
              LEFT JOIN department c ON b.department = c.id
              WHERE a.valid_until >= a.date_created 
              AND a.active = 1 
              AND a.status = 0";

        return $this->db->execute_query($query);
    }


}
