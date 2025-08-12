<?php

namespace koinon\lehrauftraege\models;

use DateMalformedStringException;
use koinon\lehrauftraege\enums\CountryRelationType;
use koinon\lehrauftraege\enums\LaStatus;
use mysqli_ext;
use mysqli_result;
use DateTime;
use mysqli_stmt;

//enum LaStatusOld: string
//{
//    case RENEWED_UPCOMING = 'renewed_upcoming';
//    case RENEWED_FORMAL = 'renewed_formal';
//    case RENEWED_SC = 'renewed_sc';
//    case RENEWED_REJECTED = 'renewed_rejected';
//    case RENEWED_APPROVED_2 = 'renewed_approved_2';
//    case HANDED_IN = 'handed_in';
//    case UPCOMING = 'upcoming';
//    case FORMAL_APPROVE = 'formal_approve';
//    case SC_APPROVE = 'sc_approve';
//    case APPROVED_2 = 'approved_2';
//    case REJECTED = 'rejected';
//    case NA = 'N/A';
//    case Ongoing = 'ongoing';
//    case Pending = 'pending';
//    case Finished = 'finished';

//    public function toSQL(): string
//    {
//        return match ($this) {
//            LaStatusOld::Ongoing => '(a.status=1 OR a.status=2)',
//            LaStatusOld::Pending => 'a.status=2 AND (a.grade_tumonline>0 OR a.grade>0)',
//            LaStatusOld::Finished => '(a.status>2 OR a.status<1)'
//        };
//    }
//}

/**
 * @phpstan-type CourseDataRequest array{
 *         application_round: int,
 *         studiengangs: array<int, string>,
 *         la_title: string,
 *         module_number: string,
 *         lv_number: string,
 *         course_format: int,
 *         course_type: int,
 *         sws: int,
 *         block: int,
 *         sdgs: array<int, string>,
 *         approvalReason: int,
 *         isInApplicantSchool: int,
 *         ask_abroad_online: ?int
 * }
 */
class LehrauftraegeModel
{
    public function getSqlAllRenewal(): string
    {
        return $this->sql_all_renewal;
    }

    public function getSqlAllNew(): string
    {
        return $this->sql_all_new;
    }

    public function getSqlAllLa(string $new_where_stmt, string $renewal_where_stmt): string
    {
        return $this->sql_all_new . ' ' . $new_where_stmt . ' UNION ' . $this->getSqlAllRenewal() . ' ' . $renewal_where_stmt;
    }

    private function baseLaSelect(): string
    {
        return " la.id, la.status, la.round_id, la.org_id, la.studiengang_id, la.la_title, la.course_format, la.course_type, la.dauer_h, la.la_paid,
        la.modul_nr, la.lehrveranstaltung_nr, la.fachsemester, la.semester_term, la.block, la.files ";
    }

    private function baseDozentSelect(): string
    {
        return "
        d.id as dozent_id,
        d.active,
        d.gender as dozent_gender,
        d.titel as dozent_titel,
        d.personal_name as dozent_personal_name,
        d.family_name as dozent_family_name,
        d.birth_date as dozent_birth_date,
        d.private_email,
        d.tum_username,
        d.tum_previously,
        d.tum_lehrerfahrung,
        d.lehrerfahrung,
        d.lehrdeputate_erf,
        d.titel_course,
        d.tum_affiliation,
        d.country as dozent_country,
        d.city as dozent_city,
        d.zip as dozent_zip,
        d.street as dozent_street,
        d.house_number as dozent_house_number,
        d.phone_country_code as dozent_phone_country_code,
        d.phone_number as dozent_phone_number,
        d.iban_encrypted as dozent_iban_encrypted,
        d.account_number as dozent_account_number,
        d.routing_number as dozent_routing_number,
        d.bank_name as dozent_bank_name,
        d.bic_encrypted as dozent_bic_encrypted,
        d.dozent_tax_identification_number,
        d.dozent_responsible_tax_office      
    ";
    }

    private function dozentJoin(string $joinType = ""): string
    {
        return "$joinType JOIN lehrauftraege__dozent__new d on d.id = la.dozent_id";
    }

    /**
     * @param int $id
     * @return array|false
     */
    public function getDozentById(int $id): array|false
    {
        $sql = "SELECT {$this->baseDozentSelect()} from lehrauftraege__dozent__new d WHERE id = ?";
        $res = $this->db->execute_query($sql, [$id]);
        return $res ? $res->fetch_assoc() : false;
    }

    private string $sql_all_renewal = "SELECT l.name AS lehrstuhl,v.id AS id,v.round_id,dd.id AS department_id, d.id AS dozent_id,v.teilnehmer,v.prueffaelle,v.status AS vlg_genehmigt,d.org_id,sg.studiengang_id,d.la_title AS la_title,d.course_type AS type,d.sws AS dauer_h,d.hourly_rate AS besoldet,d.funding_organization AS finanzierung,d.modul_nr,d.is_course_abroad_or_online AS tumonlinelv,d.fachsemester,d.semester_term AS semester,d.block,dz.id AS dozent_id,dz.gender AS dozent_anrede,dz.titel AS dozent_titel,dz.personal_name AS dozent_personal_name,dz.family_name AS dozent_family_name,dz.private_email AS dozent_mail,dz.private_email AS private_email,u.username,u.firstname,u.lastname,dd.title_short,r.application_round_name AS application_round_title,r.abbreviation AS semester_sortable_name
    FROM lehrauftraege__extension__new AS v
    LEFT JOIN lehrauftraege__new AS d ON v.la_id = d.id
    LEFT JOIN lehrauftraege__studiengang AS sg ON sg.lehrauftraege_id = d.id
    LEFT JOIN lehrauftraege__application__round__new AS r ON v.round_id = r.id
    LEFT JOIN lehrstuhl AS l ON d.org_id = l.id
    LEFT JOIN department AS dd ON l.department = dd.id
    LEFT JOIN user AS u ON d.applicant = u.id
    LEFT JOIN lehrauftraege__dozent__new AS dz ON d.applicant = dz.id

    WHERE v.active = 1 AND r.active = 1
";
    private readonly string $sql_all_new;

    public function __construct(private readonly mysqli_ext $db)
    {
        $this->sql_all_new = "SELECT l.name as lehrstuhl, la.id as official_id, la.id, la.status, la.round_id, dd.id as department_id, NULL as dozent_id,
    0 AS teilnehmer, 0 AS prueffaelle, NULL AS file_personalbogen, NULL AS file_additionaldata, la.org_id,s.studiengang_id, la.la_title, la.course_format, la.course_type, la.sws, la.la_paid,
       la.modul_nr, la.lehrveranstaltung_nr, la.fachsemester, la.semester_term, la.block, 
       {$this->baseDozentSelect()},
       u.username, u.firstname, u.lastname, dd.title_short,
       r.application_round_name as application_round_title, r.abbreviation as semester_sortable_name
									FROM lehrauftraege__new as la
                                    JOIN lehrauftraege__dozent__new as d ON la.dozent_id = d.id
									LEFT JOIN lehrauftraege__studiengang as s ON la.id = s.lehrauftraege_id
								    LEFT JOIN lehrstuhl as l ON la.org_id=l.id
									LEFT JOIN lehrauftraege__application__round__new as r ON la.round_id = r.id
									LEFT JOIN department as dd ON l.department=dd.id
                                    LEFT JOIN user u ON la.applicant=u.id
									WHERE la.active and d.active";
    }

    public function getAllLa(string $where_stmt_renewal, string $where_stmt_new, bool $return_obj): mysqli_result|array|null
    {
        $query_renewal = $this->sql_all_renewal . $where_stmt_renewal;
        $query_new = $this->sql_all_new . $where_stmt_new;
        $query_all = $query_new . " UNION " . $query_renewal;
        $la_db = $this->db->query($query_all);
        //TODO: implement iterating by needs
        return $return_obj ? $la_db : [];
    }

    public function getNewLa(string $where_stmt, bool $return_obj = false): mysqli_result|array|null
    {
        $la_db = $this->db->query($this->sql_all_new . $where_stmt);
        return $return_obj ? $la_db : $la_db->fetch_all(MYSQLI_ASSOC);
    }

    public function getRenewalLa(string $where_stmt, bool $return_obj = false): mysqli_result|array|null
    {
        $la_db = $this->db->query($this->sql_all_renewal . $where_stmt);
        return $return_obj ? $la_db : $la_db->fetch_all(MYSQLI_ASSOC);
    }

    public function getRenewalLaByIdAndChair(int $id, int $chair_id = null): array|false
    {
        $where = " AND v.id =" . $id;
        $where .= $chair_id ? " AND la.org_id=" . $chair_id : "";
        $res = $this->getRenewalLa($where);
        return $res ? $res[0] : false;
    }

    public function getNewLasByIds(string $la_ids): array|false
    {
        $where = "  AND la.id in(" . $la_ids . ")";
        $res = $this->getNewLa($where);
        return $res;
    }

    public function updateLaStatus(int $id, LaStatus $status, string $table = 'lehrauftraege__new'): bool
    {
        $status_int = $status->value;
        $stmt = $this->db->prepare("UPDATE $table SET status = ? WHERE id = ?");
        $stmt->bind_param('ii', $status_int, $id);
        return $stmt->execute();
    }

    public function getRenewalLasByIds(string $la_ids): array|false
    {
        $where = "  AND v.id in(" . $la_ids . ")";
        $res = $this->getRenewalLa($where);
        /*if ($res) {
            return count($res) == 1 ? $res[0] : $res;
        }
        return false;*/
        return $res;
    }

    public function getDb(): mysqli_ext
    {
        return $this->db;
    }

    /**
     * Retrieves a list of chairs with their IDs, names, and short names.
     *
     * @param string $where_stmt Additional WHERE clause for the query.
     * @return array{lst: array<int, string>, lst_short: array<int, string>} 2 arrays of chairs indexed by ID.
     */
    public function getChairs(string $where_stmt): array
    {
        $lst_req = $this->db->query("SELECT l.id, l.name, l.shortname FROM lehrstuhl l JOIN department as dd on l.department = dd.id WHERE dd.active AND l.active $where_stmt ORDER BY shortname ");
        $lst = [];
        while ($lst_tmp = $lst_req->fetch_assoc()) {
            $lst[$lst_tmp['id']] = $lst_tmp['name'];
            $lst_short[$lst_tmp['id']] = $lst_tmp['shortname'];
        }
        return ['lst' => $lst, 'lst_short' => $lst_short];
    }

    /**
     * @return array<int, string>
     * */
    public function getActiveStudiengang(): array
    {
        $req_studiengang = $this->db->query("SELECT id, name FROM studiengang WHERE active");
        $studiengang = [];
        while ($stud_tmp = $req_studiengang->fetch_assoc()) {
            $studiengang[$stud_tmp['id']] = $stud_tmp['name'];
        }
        return $studiengang;
    }

    /**
     * @return array<int, string>
     * */
    public function getActiveStudiengangBySchoolId(int $school_id): array
    {
        $res = $this->getStudiengangWithBuendelByQuery(" AND sb.school_id = ?", [$school_id]);
        $studiengang = [];
        while ($stud_tmp = $res->fetch_assoc()) {
            $studiengang[$stud_tmp['id']] = $stud_tmp['name'];
        }
        return $studiengang;
    }

    /**
     * @return array<int, string>
     * */
    public function getActiveStudiengangExceptOneSchoolId(int $school_id): array
    {
        $res = $this->getStudiengangWithBuendelByQuery(" AND sb.school_id != ?", [$school_id]);
        $studiengang = [];
        while ($stud_tmp = $res->fetch_assoc()) {
            $studiengang[$stud_tmp['id']] = $stud_tmp['name'];
        }
        return $studiengang;
    }

    /**
     * @return mysqli_result
     * */
    private function getStudiengangWithBuendelByQuery(string $where_stmt, array $args): mysqli_result
    {
        $req_studiengang = $this->db->execute_query("SELECT sg.id, sg.name FROM studiengang sg
                INNER JOIN studiengang_buendel sb on sb.id = sg.buendel WHERE sg.active AND sb.active $where_stmt ORDER BY sg.name", [...$args]);
        return $req_studiengang;
    }

    public function getActiveDepartments(bool $isInternal = true): array
    {
        $where = $isInternal ? "AND (internal OR title='School')" : '';
        $req_department = $this->db->query("SELECT * FROM department WHERE active $where ORDER BY title");
        $department[0] = vars('all_departments');
        while ($dep_tmp = $req_department->fetch_assoc()) {
            $department[$dep_tmp['id']] = $dep_tmp['title'];
        }
        return $department;
    }

    public function getLa(int $id, int $lehrstuhl_id = 0): array|false
    {
        $where_stmt = $lehrstuhl_id ? " AND la.org_id='" . $lehrstuhl_id . "'" : "";
        $la_req = $this->db->query("SELECT {$this->baseLaSelect()}, l.name as lehrsthul, {$this->baseDozentSelect()}
			FROM lehrauftraege__new as la
			{$this->dozentJoin()}
			JOIN lehrstuhl as l ON la.org_id=l.id
			LEFT JOIN user as u ON la.applicant=u.id
			LEFT JOIN vorlesung_type as v ON la.course_format=v.id
			WHERE la.active AND la.id='" . $id . "'" . $where_stmt);
        if ($la_req->num_rows == 1) {
            return $la_req->fetch_assoc();
        }
        return false;
    }

    public function setLaExtension(int $id, int $value): bool
    {
        return $this->db->query("UPDATE lehrauftrag__dozenten SET extention_active = '$value' WHERE id = '" . $id . "'");
    }

    public function deleteLa(int $id, string $table = 'lehrauftrag__dozenten'): bool
    {
        return $this->db->query("UPDATE $table SET active = 0 WHERE id = '" . $id . "'");
    }

    public function getLaByChair(int $id, int $lehrstuhl_id): array|false
    {

        $la_req = $this->db->query("SELECT d.*, r.*, ld.*, l.name as lehrstuhl, d.id as did, d.files as la_files, u.firstname as firstname_la, ld.files as dozent_files ,u.lastname as lastname_la, u.contact_mail as email_la 
			FROM lehrauftraege__new as d
			JOIN lehrstuhl as l ON d.org_id=l.id
			LEFT JOIN lehrauftraege__application__round__new as r on d.round_id=r.id
			LEFT JOIN lehrauftraege__dozent__new as ld ON d.dozent_id = ld.id 
			
			JOIN user as u ON d.applicant=u.id
			JOIN vorlesung_type as v ON d.course_format=v.id
            WHERE d.id='" . $id . "' AND d.org_id='" . $lehrstuhl_id . "'");
        if ($la_req->num_rows == 1) {
            return $la_req->fetch_assoc();
        }
        return false;
    }

    public function getVlgByChair(int $id, int $lehrstuhl_id): array|false
    {
        $sql = "
        SELECT ver.status as vlg_status, ver.id as vid, d.id as did, d.fachsemester, d.credits, d.modul_nr,d.tumonlinelv, d.semester_term as semester, d.block, d.la_title as veranstaltung, d.hourly_rate as besoldet, d.course_type as lv_type, d.funding_organization as finanzierung, ver.teilnehmer as participants, ver.prueffaelle as exam_participants, r.application_round_name as round, l.name as lehrstuhl, s.name as studiengang,u.firstname as firstname_vlg, u.lastname as lastname_vlg, u.contact_mail as email_vlg,u2.firstname as firstname_la, u2.lastname as lastname_la, u2.contact_mail as email_la
        FROM lehrauftraege__new as d
        JOIN lehrauftraege__extension__new as ver ON ver.la_id = d.id
        JOIN lehrstuhl as l ON d.org_id = l.id
        LEFT JOIN lehrauftraege__application__round__new as r ON ver.round_id = r.id
        JOIN studiengang as s ON d.studiengang_id = s.id
        JOIN user as u ON ver.edit = u.id
        JOIN user as u2 ON d.applicant = u2.id
        WHERE ver.active = 1
          AND ver.id = ? 
          AND d.org_id = ?
    ";
        $ver_req = $this->db->execute_query($sql, [$id, $lehrstuhl_id]);
        if ($ver_req && $ver_req->num_rows === 1) {
            return $ver_req->fetch_assoc();
        }
        return false;
    }

    public function getStudiengang(int $id): array|false
    {
        $stg_req = $this->db->query("SELECT name FROM studiengang WHERE id='" . $id . "'");
        if ($stg_req->num_rows == 1) {
            return $stg_req->fetch_assoc();
        }
        return false;
    }

    public function getLaLogs(int $id): array|false
    {
        $logs_req = $this->db->query("SELECT action,action_de, username, timestamp, ip FROM lehrauftrag__dozenten_logs WHERE la_id = '" . $id . "' ORDER BY timestamp DESC");
        if ($logs_req->num_rows > 0) {
            return $logs_req->fetch_all(MYSQLI_ASSOC);
        }
        return false;
    }

    public function addComment(int $laId, string $comment, string $username, string $ip): bool
    {
        // Prepend "Comment:" to the comment text
        $commentText = "Comment: " . trim($comment);

        $stmt = $this->db->prepare("
        INSERT INTO lehrauftrag__dozenten_logs (la_id, action, username, timestamp, ip) 
        VALUES (?, ?, ?, ?, ?)
    ");
        $timestamp = time();
        $stmt->bind_param('issis', $laId, $commentText, $username, $timestamp, $ip);
        return $stmt->execute();
    }

    public function getVlgLogs(int $id): array|false
    {
        $logs_req = $this->db->query("SELECT action,action_de, username, timestamp FROM lehrauftrag__verlaengerung_logs WHERE vlg_id='" . $id . "' ORDER BY timestamp DESC");
        if ($logs_req->num_rows > 0) {
            return $logs_req->fetch_all(MYSQLI_ASSOC);
        }
        return false;
    }

    public function getActiveRound(): array
    {
        $round = [];
        $round_req = $this->db->query("SELECT * FROM lehrauftraege__application__round__new WHERE active ORDER BY timelimit DESC");
        while ($round_tmp = $round_req->fetch_assoc()) {
            $round[$round_tmp['id']]['name'] = $round_tmp['name'];
            $round[$round_tmp['id']]['short'] = $round_tmp['sorted_name'];
        }
        return $round;
    }

    public function getChairs2(array $request): array
    {
        $chair[0] = vars('all_chairs');
        $query = "SELECT id, shortname, department FROM lehrstuhl WHERE active = 1";
        if (!empty($request['get']['dp'])) {
            $query .= " AND department = '" . $request['get']['dp'] . "'";
        }
        $query .= " ORDER BY shortname ASC";
        $chair_req = $this->db->query($query);
        while ($chairtmp = $chair_req->fetch_assoc()) {
            $chair[$chairtmp['id']] = $chairtmp['shortname'];
        }
        return $chair;
    }

    public function getStudyTypes(array $userdata): array
    {
        $st = [0 => vars('all_studiengänge')];
        $req_studiengang = $this->db->query("SELECT id, name FROM studiengang WHERE active ORDER BY name");
        while ($stud_tmp = $req_studiengang->fetch_assoc()) {
            if (in_array($stud_tmp['id'], $userdata['study_responsible'])) {
                $st[$stud_tmp['id']] = $stud_tmp['name'];
            }
        }
        return $st;
    }

    public function getAllDozenten(): array
    {
        $dozent = [0 => vars('select_dozent')];
        $dozenten_req = $this->db->query("SELECT d.id, 
        CASE WHEN tum_username IS NOT NULL THEN CONCAT(u.lastname, ', ', u.firstname) ELSE CONCAT(d.family_name, ', ', d.personal_name) END AS dozent_fullname
        FROM lehrauftraege__dozent__new d
        LEFT JOIN user u on u.username = d.tum_username
        WHERE active = 1 ORDER BY dozent_fullname");
        while ($dozenttmp = $dozenten_req->fetch_assoc()) {
            $dozent[$dozenttmp['id']] = htmlspecialchars((string)$dozenttmp['dozent_fullname']);
        }
        return $dozent;
    }

    /**
     * @return array<string, string>
     * */
    public function getActiveRoundsLA(): array
    {
        $round = [0 => vars('all_rounds')];
        $round_req = $this->db->query("SELECT r.*, l.round_id
                                        FROM lehrauftraege__application__round__new r
                                        JOIN lehrauftraege__new l ON r.id = l.round_id
                                        WHERE r.active
                                        ORDER BY r.application_round_name");
        while ($round_tmp = $round_req->fetch_assoc()) {
            $round[$round_tmp['id']] = $round_tmp['application_round_name'];
        }
        return ['round' => $round, 'max_round_id' => 0];
    }

    public function getRounds(): array
    {
        $round = [];
        $round_req = $this->db->query("SELECT * FROM lehrauftraege__application__round__new WHERE active ORDER BY deadline_application_round DESC");
        while ($round_tmp = $round_req->fetch_assoc()) {
            $round[$round_tmp['id']]['name'] = $round_tmp['application_round_name'];
            $round[$round_tmp['id']]['short'] = $round_tmp['abbreviation'];
        }
        return $round;
    }

    /**
     * @return array<int, array{
     *     id: int,
     *     sdg: string
     * }>
     * */
    public function getSDGs(): array
    {
        global $user_lang;
        $column = $user_lang == 'de' ? 'sdg_de' : 'sdg_en';
        $sdgq = $this->db->query("SELECT id, $column as sdg FROM source__sdg ORDER by id");
        $sdgs = [];
        while ($sdg = $sdgq->fetch_assoc()) {
            $sdgs[$sdg['id']] = $sdg['sdg'];
        }
        return $sdgs;
    }

    /**
     * @return array<string, string>
     * */
    public function getActiveRoundsVLG(): array
    {
        #Antragsrunde filter for VLG LA.
        $round = [];
        //$round = [-2 => vars('all_rounds_old'), 0 => vars('all_rounds')];
        // Fetch all required data and calculate the maximum `id` in a single query
        $round_req = $this->db->query("SELECT r.*, e.round_id, MAX(r.id) OVER() as max_id
                                    FROM lehrauftraege__application__round__new r
                                    JOIN lehrauftraege__extension__new e ON r.id = e.round_id
                                    WHERE r.active AND e.active
                                    ORDER BY r.application_round_name");
        $max_round_id = 0; // Default to 0 if no rows are returned
        while ($round_tmp = $round_req->fetch_assoc()) {
            $round[$round_tmp['id']] = $round_tmp['application_round_name'];
            if ($max_round_id == 0) { // Initialize from the first row
                $max_round_id = (int)$round_tmp['max_id'];
            }
        }
        return ['round' => $round, 'max_round_id' => $max_round_id];
    }

    public function getApplicant(): array
    {
        $applicant = [0 => vars('select_applicant')];
        $applicant_req = $this->db->query("SELECT id, CONCAT(firstname, ' ', lastname) AS fullname FROM user WHERE id IN (SELECT DISTINCT applicant FROM lehrauftraege__new WHERE active=1) ORDER BY fullname");
        while ($applicanttmp = $applicant_req->fetch_assoc()) {
            $applicant[$applicanttmp['id']] = $applicanttmp['fullname'];
        }
        return $applicant;
    }

    public function getLatestSemesters(string $date_today): array
    {
        $sem = [];
        $req_sem = $this->db->query("SELECT * FROM semester WHERE startdate<'" . $date_today . "' ORDER BY enddate DESC LIMIT 6");
        while ($semtmp = $req_sem->fetch_assoc()) {
            $sem[$semtmp['semesterid']] = $semtmp['title'];
        }
        return $sem;
    }

    private function selectStudiengangs(): string
    {
        return "
            (
                SELECT GROUP_CONCAT(st.studiengang_id) 
                FROM lehrauftraege__studiengang st 
                WHERE st.lehrauftraege_id = l.id
            ) AS studiengangs ";
    }

    public function getViewDataLA(
        string $add_req,
        string $selected_studytype,
        string $selected_chair,
        string $selected_department,
        string $selected_dozent,
        string $selected_app,
        string $selected_round,
        ?int   $limit = null,
        ?int   $offset = null,
        bool   $count_only = false
    ): array|int {
        if ($count_only) {
            $sql = "SELECT COUNT(*) FROM lehrauftraege__new as la
                {$this->dozentJoin()}
                JOIN lehrstuhl as l ON la.org_id=l.id
                JOIN user as u ON la.applicant=u.id
                WHERE la.active 
                $add_req$selected_studytype$selected_chair$selected_department$selected_dozent$selected_app$selected_round";
            return (int)$this->db->query($sql)->fetch_row()[0];
        }

        $sql = "SELECT la.id, la.extension_active, la.la_title, la.course_format, la.course_type, la.fachsemester, la.block,
                {$this->baseDozentSelect()}, l.name as lehrstuhl, u.lastname, u.firstname, u.username,
                {$this->selectStudiengangs()}
            FROM lehrauftraege__new as la
                {$this->dozentJoin()}
                JOIN lehrstuhl as l ON la.org_id=l.id
                JOIN user as u ON la.applicant=u.id
            WHERE la.active 
            $add_req$selected_studytype$selected_chair$selected_department$selected_dozent$selected_app$selected_round";

        if ($limit !== null && $offset !== null) {
            $sql .= " LIMIT $limit OFFSET $offset";
        }

        $data_req = $this->db->query($sql);
        return $data_req->fetch_all(MYSQLI_ASSOC);
    }

    public function getViewDataLAVLGBothUsers(
        string $add_req,
        string $selected_studytype,
        string $selected_chair,
        string $selected_department,
        string $selected_dozent,
        string $selected_app,
        string $selected_round_renewal,
        ?int   $limit = null,
        ?int   $offset = null,
        bool   $count_only = false
    ): array|int {
        if ($count_only) {
            $sql = "SELECT COUNT(*) 
                FROM lehrauftraege__new AS la
                    {$this->dozentJoin()}
                    LEFT JOIN lehrstuhl AS l ON la.org_id = l.id
                    LEFT JOIN user AS u ON la.applicant = u.id
                    LEFT JOIN lehrauftraege__extension__new AS e ON la.id = e.la_id
                    LEFT JOIN user AS u_ext ON e.applicant = u_ext.id
                WHERE la.active AND e.active
                $selected_round_renewal$add_req$selected_studytype$selected_chair$selected_department$selected_dozent$selected_app";
            return (int)$this->db->query($sql)->fetch_row()[0];
        }

        $sql = "SELECT la.id, la.la_title, la.course_format, la.course_type, la.fachsemester, la.semester_term, la.block, 
                   {$this->baseDozentSelect()}, {$this->selectStudiengangs()},
                   l.name as lehrstuhl, 
                   u.lastname, u.firstname, u.username,
                   e.round_id, e.status, e.id AS vlg_id,
                   u_ext.lastname as ext_apl_lastname, u_ext.firstname as ext_apl_firstname, u_ext.username as ext_apl_username, u_ext.contact_mail as ext_apl_email
            FROM lehrauftraege__new AS la
                {$this->dozentJoin()}
                LEFT JOIN lehrstuhl AS l ON la.org_id = l.id
                LEFT JOIN user AS u ON la.applicant = u.id
                LEFT JOIN lehrauftraege__extension__new AS e ON la.id = e.la_id
                LEFT JOIN user AS u_ext ON e.applicant = u_ext.id
            WHERE la.active AND e.active
            $selected_round_renewal$add_req$selected_studytype$selected_chair$selected_department$selected_dozent$selected_app";

        if ($limit !== null && $offset !== null) {
            $sql .= " LIMIT $limit OFFSET $offset";
        }

        $data_req = $this->db->query($sql);
        return $data_req->fetch_all(MYSQLI_ASSOC);
    }


    public function getViewDataDistinctLA(string $add_req, string $selected_studytype, string $selected_chair, string $selected_department, string $selected_dozent, string $selected_app, string $selected_round): array
    {
        $data_req = $this->db->query("SELECT DISTINCT d.id, s.name as studiengang, d.extention_active,d.bsc_msc, d.veranstaltung, d.type, d.art, d.dauer_h, d.besoldet, d.fachsemester,
                                               d.semester, d.block, d.dozent_titel, d.dozent_name, d.dozent_vorname, d.dozent_mail, l.name as lehrstuhl,
                                               u.lastname, u.firstname, u.username
                                        FROM lehrauftrag__dozenten as d
                                        JOIN lehrstuhl as l ON d.lehrstuhl_id=l.id
                                        JOIN studiengang as s ON d.studiengang_id=s.id
                                        JOIN user as u ON d.edit=u.id
                                        WHERE d.active $add_req$selected_studytype$selected_chair$selected_department$selected_dozent$selected_app$selected_round");
        return $data_req->fetch_all(MYSQLI_ASSOC);
    }

    public function getViewDataLAVLG(string $add_req, string $selected_studytype, string $selected_chair, string $selected_department, string $selected_dozent, string $selected_app, string $selected_round_renewal): array
    {
        $data_req = $this->db->query("SELECT v.id as vlg_id, d.id, s.name as studiengang, d.bsc_msc, d.veranstaltung, d.type, d.art, d.dauer_h, d.besoldet, d.fachsemester, d.semester, d.block, d.dozent_titel, d.dozent_name, d.dozent_vorname, d.dozent_mail, l.name as lehrstuhl, u.lastname, u.firstname, u.username,v.round_id, v.genehmigt, v.sc_approved, v.formal_approved
                                FROM lehrauftrag__dozenten as d
                                JOIN lehrstuhl as l ON d.lehrstuhl_id=l.id
                                JOIN studiengang as s ON d.studiengang_id=s.id
                                JOIN user as u ON d.edit=u.id
                                JOIN lehrauftrag__verlaengerung as v ON d.id=v.dozent_id
                                WHERE d.active AND v.active $selected_round_renewal
                                $add_req$selected_studytype$selected_chair$selected_department$selected_dozent$selected_app");
        return $data_req->fetch_all(MYSQLI_ASSOC);
    }

    public function getApprovedLAs(string $org_id): array
    {
        $req_approved = $this->db->query("SELECT d.id as did, d.*,r.*, ld.* FROM lehrauftraege__new d 
                                        LEFT JOIN lehrauftraege__application__round__new as r ON d.round_id = r.id
                                        LEFT JOIN lehrauftraege__dozent__new as ld ON d.dozent_id = ld.id
                                        WHERE d.active AND d.org_id='" . $org_id . "' AND d.status=7");
        return $req_approved->fetch_all(MYSQLI_ASSOC);
    }

    public function getPendingLAs(string $org_id): array
    {
        $req_pending = $this->db->query("SELECT d.id as did, d.*, r.*, ld.*
                           FROM lehrauftraege__new d 
                           LEFT JOIN lehrauftraege__dozent__new as ld ON d.dozent_id = ld.id 
                           LEFT JOIN lehrauftraege__application__round__new as r ON d.round_id = r.id
                           WHERE d.active AND d.org_id = '" . $org_id . "' AND d.status < 7 AND d.status >= 0 ");
        return $req_pending->fetch_all(MYSQLI_ASSOC);
    }

    public function getDeniedLAs(string $org_id): array
    {
        $req_denied = $this->db->query("SELECT d.id as did, d.*,r.*, ld.* FROM lehrauftraege__new d 
                                        LEFT JOIN lehrauftraege__application__round__new as r ON d.round_id = r.id
                                        LEFT JOIN lehrauftraege__dozent__new as ld ON d.dozent_id = ld.id
                                        WHERE d.active AND d.org_id='" . $org_id . "' AND d.status=-1");
        return $req_denied->fetch_all(MYSQLI_ASSOC);
    }

    public function getPendingVLGs(string $org_id): array
    {
        $req_pending_vlg = $this->db->query("SELECT d.id as did, d.*,r.*,v.formal_approved as formal_vlg, v.round_id, v.sc_approved as sc_vlg, v.id as vlg_id
                                        FROM lehrauftrag__dozenten d
                                        JOIN lehrauftrag__verlaengerung as v ON d.id=v.dozent_id
                                        LEFT JOIN lehrauftraege__application__round__new as r ON v.round_id = r.id
                                        WHERE d.active AND v.active 
                                        AND v.round_id = (SELECT MAX(v2.round_id) FROM lehrauftrag__verlaengerung as v2 WHERE v2.dozent_id = d.id) AND d.lehrstuhl_id='" . $org_id . "' 
                                        AND d.genehmigt=1 AND v.genehmigt=0 ORDER BY v.timestamp ASC");
        return $req_pending_vlg->fetch_all(MYSQLI_ASSOC);
    }

    public function getDeniedVLGs(string $org_id): array
    {
        $req_denied_vlg = $this->db->query("SELECT d.id as did, d.*,r.*,v.formal_approved as formal_vlg, v.sc_approved as sc_vlg, v.id as vlg_id
                                        FROM lehrauftrag__dozenten d
                                        JOIN lehrauftrag__verlaengerung as v ON d.id=v.dozent_id
                                        LEFT JOIN lehrauftraege__application__round__new as r ON d.round_id = r.id
                                        WHERE d.active AND v.active 
                                        AND d.lehrstuhl_id='" . $org_id . "' 
                                        AND d.genehmigt=1 AND v.genehmigt=-1 ORDER BY v.timestamp ASC");
        return $req_denied_vlg->fetch_all(MYSQLI_ASSOC);
    }

    /**
     *
     * @return array{bestaetigung:string,modul:string,rem_justification:string,justification_compulsory:string,publication_list:string} confs array
     */
    public function getLaConfs(): array
    {
        /* initialize global variable
        * if the value is set in the database, it will be overwritten
        * 0 => mandatory,
        * 1 => optional,
        * 2 => not requested
       */
        $configRows = $this->db->query("SELECT * FROM lehrauftrag__config")->fetch_all(MYSQLI_ASSOC);
        return $configRows ? array_column($configRows, 'value', 'config') : false;
    }

    public function getConfigContact($userid): array|false
    {
        $user_school_req = $this->db->query("SELECT s.id
            FROM school_mgmt as s
            JOIN department as d on d.school_id = s.id
            JOIN lehrstuhl as l on l.department = d.id
            JOIN user__org as uo ON uo.org = l.id
            WHERE uo.active AND uo.last_used = 1 AND uo.user_id = " . $userid)->fetch_assoc();


        if ($user_school_req) {
            $school_id = $user_school_req['id'];
            $query = "
                SELECT c.email, s.name AS position
                FROM config__school_staff_role_contact AS c
                JOIN staff_role AS s ON c.staff_role_id = s.id
                WHERE c.school_id = ?
            ";

            $stmt = $this->db->prepare($query);
            $stmt->bind_param("i", $school_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $configRows = $result->fetch_all(MYSQLI_ASSOC);

            // $configRows = $this->db->query("SELECT * FROM config__contact")->fetch_all(MYSQLI_ASSOC);
            return $configRows ? array_column($configRows, 'email', 'position') : false;
        } else {
            return [];
        }

    }

    /**
     * @return array<int, string>
     */
    public function getRoundOptions(int $time, int $school_id): array
    {
        $round_options = [-1 => vars('preselect_option')];

        $today_date = date('Y-m-d', $time);
        $prop_round_result = $this->db->execute_query("
            SELECT * FROM lehrauftraege__application__round__new WHERE (start_date_application_round IS NOT NULL OR start_date_application_round <= $today_date) 
            AND deadline_application_round > $today_date
            AND active AND school_id = ?
            ORDER BY deadline_application_round ASC
        ", [$school_id]);
        while ($prop_round_tmp = $prop_round_result->fetch_assoc()) {
            $round_options[$prop_round_tmp['id']] = $prop_round_tmp['application_round_name'];
        }
        return $round_options;
    }

    public function getConfig($school_id): array
    {

        // fetching config options
        $config_options = $this->db->query("SELECT * FROM lehrauftraege__config__options__new");
        $config_values = $this->db->execute_query("SELECT * FROM lehrauftraege__config__new WHERE school_id = ?", [$school_id]);
        $config = [];
        while ($option = $config_options->fetch_assoc()) {
            $config[$option['id']] = [
                'config' => $option['config'],
                'value' => null  // default empty value
            ];
        }
        // filling actual values where they exist
        while ($value = $config_values->fetch_assoc()) {
            if (isset($config[$value['id_la_config']])) {
                $config[$value['id_la_config']]['value'] = (int)$value['value_config'];
            }
        }
        return $config;
    }

    /**
     * @return array<int, string>
     */
    public function getAllSchools(): array
    {
        $result = $this->db->execute_query("SELECT id, name FROM school_mgmt WHERE active");
        $schools = [];
        if ($result instanceof mysqli_result) {
            while ($row = $result->fetch_assoc()) {
                $schools[(int)$row['id']] = (string)$row['name'];
            }
        }
        return $schools;
    }

    /**
     * @param int $user_id
     * @return array<int, string>
     */
    public function getSchoolHasRight(int $user_id): array
    {
        // fetching only assigned school for koinon admin
        $user_result = $this->db->query("SELECT org FROM user WHERE id = '$user_id'");
        if (!$user_result instanceof mysqli_result) {
            return [];
        }
        if ($user_row = $user_result->fetch_assoc()) {
            // fetching only schools assigned to the user's org
            $result = $this->db->execute_query("SELECT id, name FROM school_mgmt WHERE active AND org_id = ?", [$user_row['org']]);
        } else {
            // If no org is found, fallback to an empty list
            $result = false;
        }
        $schools = [];
        if ($result instanceof mysqli_result) {
            while ($row = $result->fetch_assoc()) {
                $schools[(int)$row['id']] = (string)$row['name'];
            }
        }
        return $schools;
    }

    /**
     * @param array<int|string, string> $schools
     * @return void
     */
    public function initiateFilterVariable(array $schools): void
    {
        global $request;

        $view_sess_array = ["view_school"];
        foreach ($view_sess_array as $item) {
            $request['sess'][$item] ??= 0;
        }

        $filter_col_array = ["school" => $schools];

        foreach ($filter_col_array as $filter_key => $filter_val) {
            if (isset($request['get'][$filter_key]) && array_key_exists($request['get'][$filter_key], $filter_val)) {
                $_SESSION['view_' . $filter_key] = $request['sess']['view_' . $filter_key] = $request['get'][$filter_key];
            } elseif (isset($request['get'][$filter_key]) && $request['get'][$filter_key] == '0') {
                $_SESSION['view_' . $filter_key] = $request['sess']['view_' . $filter_key] = 0;
            }
        }

        if (count($schools) === 1) {
            $only_school_id = array_key_first($schools);
            $_SESSION['view_school'] = $request['sess']['view_school'] = $only_school_id;
        }
    }


    public function updateConfigValues(int $school_id, array $fields, array $postData): void
    {
        // Fetch config options to map field names to IDs
        $stmt_options = $this->db->prepare("SELECT id, config FROM lehrauftraege__config__options__new");
        $stmt_options->execute();
        $result = $stmt_options->get_result();
        $config_map = [];
        while ($option = $result->fetch_assoc()) {
            $config_map[$option['config']] = $option['id'];
        }
        $stmt_options->close();

        foreach ($fields as $field) {
            if (!isset($config_map[$field])) {
                continue; // skip unknown fields
            }

            $id_la_config = $config_map[$field];
            $value = in_array($field, ['kostenstelle_school', 'founds_school', 'semesterwochen_wise', 'semesterwochen_sose'])
                ? htmlspecialchars($postData[$field] ?? '')
                : $postData[$field] ?? '';

            // Check if config exists for this school and this config key
            $stmt_check = $this->db->prepare("
            SELECT id FROM lehrauftraege__config__new 
            WHERE school_id = ? AND id_la_config = ?
        ");
            $stmt_check->bind_param("ii", $school_id, $id_la_config);
            $stmt_check->execute();
            $exists_result = $stmt_check->get_result();
            $exists = $exists_result->num_rows > 0;
            $stmt_check->close();

            if ($exists) {
                // UPDATE existing config
                $stmt_update = $this->db->prepare("
                UPDATE lehrauftraege__config__new 
                SET value_config = ? 
                WHERE school_id = ? AND id_la_config = ?
            ");
                $stmt_update->bind_param("sii", $value, $school_id, $id_la_config);
                $stmt_update->execute();
                $stmt_update->close();
            } else {
                // INSERT new config
                $stmt_insert = $this->db->prepare("
                INSERT INTO lehrauftraege__config__new (school_id, id_la_config, value_config)
                VALUES (?, ?, ?)
            ");
                $stmt_insert->bind_param("iis", $school_id, $id_la_config, $value);
                $stmt_insert->execute();
                $stmt_insert->close();
            }
        }
    }


    /** @phpstan-param string $sqlAction
     * @phpstan-param CourseDataRequest $data
     * @phpstan-param array{
     *     username: string,
     *     org: string,
     *     id: int
     * } $userdata
     * @phpstan-param int $time
     * @phpstan-param string $ip
     * @phpstan-param ?string $where
     * @phpstan-param ?int $editLaId
     * @phpstan-return int|string
     */
    private function changeCourseLa(string $sqlAction, array $data, array $userdata, int $time, string $ip, string $where = "", int $editLaId = null): int|bool
    {
        $change_str_add = "created by " . $userdata['username'] . " on " . $time . " from " . $ip;
        $args = [
            $data['application_round'],
            $data['la_title'],
            $data['module_number'] ?? null,
            isset($data['sdgs']) ? implode(',', $data['sdgs']) : '',
            $data['lv_number'],
            $data['course_format'],
            $data['course_type'],
            (float)str_replace(",", ".", (string)$data['sws']),
            $data['block'],
            $data['approvalReason'],
            $data['isLaInSchool'],
            $data['ask_abroad_online'] ?? null,
            $userdata['org'],
            $userdata['id'],
            $change_str_add
        ];
        if ($editLaId) {
            $args[] = $editLaId;
        }
        return $this->db->execute_query("$sqlAction
                        SET
                            status=0,
                            round_id = ?,
                            la_title = ?,
                            modul_nr = ?,
                            sdgs = ?,
                            lehrveranstaltung_nr = ?,
                            course_format= ? ,
                            course_type= ? ,
                            sws = ?,
                            block = ?,
                            approval_reason = ?,
                            isInApplicantSchool = ?,
                            is_course_abroad_or_online = ?,
                            org_id = ?,
                            applicant = ?,
                            change_history=CONCAT(IFNULL(change_history, ''), ?) $where
                            ", $args);
        //agreement = $confs['bestaetigung_genehmigung_required'] ? 1 : 0
    }

    /** @phpstan-param CourseDataRequest $data
     * @phpstan-param array{
     *     username: string,
     *     org: string,
     *     id: int
     * } $userdata
     * @phpstan-param int $time
     * @phpstan-param string $ip
     * @phpstan-return int|string
     */
    public function addCourseLa(array $data, array $userdata, int $time, string $ip): int
    {
        $this->changeCourseLa('INSERT INTO lehrauftraege__new', $data, $userdata, $time, $ip);
        $laid = (int)$this->db->insert_id;
        $this->setLehrauftraegeStudiengangs($data['studiengangs'], $laid);
        return $laid;
    }

    /** @phpstan-param CourseDataRequest $data
     * @phpstan-param array{
     *     username: string,
     *     org: string,
     *     id: int
     * } $userdata
     * @phpstan-param int $time
     * @phpstan-param string $ip
     * @phpstan-param ?int $editLaId
     * @phpstan-return int|string
     */
    public function editCourseLa(array $data, array $userdata, int $time, string $ip, int $editLaId): bool
    {
        $res = $this->changeCourseLa('UPDATE lehrauftraege__new ', $data, $userdata, $time, $ip, ' WHERE id = ?', $editLaId);
        $this->setLehrauftraegeStudiengangs($data['studiengangs'], $editLaId);
        return $res;
    }

    public function setLehrauftraegeStudiengangs(array $studiengangs, int $la_id): void
    {
        $this->db->execute_query("DELETE FROM lehrauftraege__studiengang WHERE lehrauftraege_id = ?", [$la_id]);

        if (empty($studiengangs)) {
            return;
        }
        $placeholders = [];
        $values = [];
        foreach ($studiengangs as $studiengang_id) {
            $placeholders[] = "(?, ?)";
            $values[] = $la_id;
            $values[] = $studiengang_id;
        }

        $sql = "INSERT INTO lehrauftraege__studiengang (lehrauftraege_id, studiengang_id) VALUES " . implode(", ", $placeholders);
        $this->db->execute_query($sql, $values);
    }

    public function addFinanceLA(array $request, int $id, int $lehrstuhl_id, string $user_id): void
    {
        $sql = "UPDATE lehrauftraege__new SET
            la_paid = ?,
            funding_organization = ?,
            initiative = ?,
            kostenstelle = ?,
            fonds = ?,
            hourly_rate = ?,
            comment = ?,
            expenditure_forecast = ?,
            applicant = ?
        WHERE
            id = ? AND
            org_id = ?";

        $this->db->execute_query($sql, [
            $request['db']['lv_besoldung'],
            $request['db']['lv_funding_organization'] ?? '',
            $request['db']['lv_initiative'] ?? null,
            ($request['db']['lv_kostenstelle'] === '' ? null : $request['db']['lv_kostenstelle']),
            ($request['db']['lv_fonds'] === '' ? null : $request['db']['lv_fonds']),
            $request['db']['lv_hourly_rate'] ?? null,
            $request['db']['lv_comment'] ?? null,
            $request['db']['lv_expenditure_forecast'] ?? null,
            $user_id,
            $id,
            $lehrstuhl_id
        ]);
    }

    public function getSemesterDetailsFinanceLA(int $id): array
    {
        $sql = "SELECT * FROM semester WHERE semesterid = ?";
        return $this->db->execute_query($sql, [$id])->fetch_assoc();
    }


    public function logAction($la_id, $action, $action_de, $username, $ip): bool
    {
        $timestamp = time();  // getting current timestamp
        return $this->db->query("INSERT INTO lehrauftrag__dozenten_logs (la_id, action,action_de, username, timestamp, ip) VALUES ('$la_id', '$action', '$action_de', '$username', '$timestamp', '$ip')");
    }

    public function logActionVlg($vlg_id, $action, $action_de, $username, $ip): bool
    {
        $timestamp = time();  // getting current timestamp
        return $this->db->query("INSERT INTO lehrauftrag__verlaengerung_logs (vlg_id, action,action_de, username, timestamp, ip) VALUES ('$vlg_id', '$action', '$action_de', '$username', '$timestamp', '$ip')");
    }

    public function getLAsNotGenehmigt(int $id, int $lehrstuhl_id): array
    {
        $la_req = $this->db->query(
            "SELECT la.*, {$this->baseDozentSelect()} FROM lehrauftraege__new as la
                            LEFT JOIN lehrauftraege__application__round__new as r ON la.round_id = r.id
                            {$this->dozentJoin('LEFT')}
                            WHERE la.id='" . $id . "' AND la.org_id='" . $lehrstuhl_id . "'"
        );
        return $la_req->fetch_assoc();
    }

    public function getLA2(int $id): array
    {
        return $this->db->query("SELECT * FROM lehrauftraege__new WHERE id='" . $id . "'")->fetch_assoc();
    }

    public function addLALog(int $id, string $action_log, string $action_log_de, string $username, string $timestamp, string $ip): void
    {
        $this->db->query("INSERT INTO lehrauftrag__dozenten_logs (la_id, action,action_de, username, timestamp, ip) VALUES ('" . $id . "', '$action_log', '$action_log_de', '$username', '$timestamp', '$ip')");
    }

    public function updateLA(int $id, int $lehrstuhl_id, array $request, string $fachsemester, string $user_id): int
    {
        // Fetch `dozent_id` for the given `id` and `lehrstuhl_id`
        $query = $this->db->query("SELECT dozent_id FROM lehrauftraege__new WHERE id = '" . $id . "' AND org_id = '" . $lehrstuhl_id . "'");
        $result = $query->fetch_assoc(); // Fetch as an associative array
        if ($result['dozent_id'] == '0') {
            $this->db->query("INSERT INTO lehrauftraege__dozent__new
                        SET
                            titel = '" . $request['db']['titel'] . "',
                            family_name = '" . $request['db']['nachname'] . "',
                            personal_name = '" . $request['db']['vorname'] . "',
                            private_email = '" . $request['db']['email'] . "',
                            lehrerfahrung = '" . $request['db']['lehrerfahrung'] . "',
                            tum_lehrerfahrung = '" . $request['db']['tum_lehrerfahrung'] . "',
                            lehrdeputate_erf = '" . $request['db']['lehrdeputate_erf'] . "',
                            gender = '" . $request['db']['anrede'] . "',
                            weitere_la = '" . $request['db']['weitere_la'] . "'

                            ");

            $dozent_id = $this->db->insert_id;

            $this->db->query("UPDATE lehrauftraege__new SET
                            round_id = '" . $request['db']['application_round'] . "',
                            block='" . $request['db']['block'] . "',
                            status=1,
                            la_title='" . $request['db']['lehrveranstaltung'] . "',
                            dozent_id='" . $dozent_id . "',
                            modul_nr='" . $request['db']['module_number'] . "',
                            lehrveranstaltung_nr='" . $request['db']['lv_number'] . "',
                            course_format='" . $request['db']['lv_type'] . "',
                            studiengang_id='" . $request['db']['studiengang'] . "',
                            course_type='" . $request['db']['lv_art'] . "',
                            fachsemester='" . $fachsemester . "',
                            la_paid='" . $request['db']['lv_besoldung'] . "',
                            funding_organization='" . ($request['db']['lv_funding_organization'] ?? '') . "',
                            initiative='" . ($request['db']['lv_initiative'] ?? null) . "',
                            kostenstelle='" . ($request['db']['lv_kostenstelle'] ?? null) . "',
                            fonds='" . ($request['db']['lv_fonds'] ?? null) . "',
                            hourly_rate='" . ($request['db']['lv_hourly_rate'] ?? null) . "',
                            nonstandard_rate_reason='" . ($request['db']['lv_nonstandard_rate_reason'] ?? null) . "',
                            dauer_h='" . (float)str_replace(",", ".", $request['db']['lv_dauer']) . "',
                            applicant='" . $user_id . "',
                            credits='" . $request['db']['credits'] . "'
                        WHERE
                            id='" . $id . "' AND
                            org_id='" . $lehrstuhl_id . "'");
            return $dozent_id; // for files upload
        } else {
            $this->db->query("UPDATE lehrauftraege__dozent__new
                    SET
                        titel = '" . $request['db']['titel'] . "',
                        family_name = '" . $request['db']['nachname'] . "',
                        personal_name = '" . $request['db']['vorname'] . "',
                        private_email = '" . $request['db']['email'] . "',
                        lehrerfahrung = '" . $request['db']['lehrerfahrung'] . "',
                        tum_lehrerfahrung = '" . $request['db']['tum_lehrerfahrung'] . "',
                        lehrdeputate_erf = '" . $request['db']['lehrdeputate_erf'] . "',
                        gender = '" . $request['db']['anrede'] . "',
                        weitere_la = '" . $request['db']['weitere_la'] . "'      
                        WHERE id = '" . $result['dozent_id'] . "'");

            $this->db->query("UPDATE lehrauftraege__new SET
                            round_id = '" . $request['db']['application_round'] . "',
                            block='" . $request['db']['block'] . "',
                            status=1,
                            la_title='" . $request['db']['lehrveranstaltung'] . "',
                            dozent_id='" . $result['dozent_id'] . "',
                            modul_nr='" . $request['db']['module_number'] . "',
                            lehrveranstaltung_nr='" . $request['db']['lv_number'] . "',
                            course_format='" . $request['db']['lv_type'] . "',
                            studiengang_id='" . $request['db']['studiengang'] . "',
                            course_type='" . $request['db']['lv_art'] . "',
                            fachsemester='" . $fachsemester . "',
                            la_paid='" . $request['db']['lv_besoldung'] . "',
                            funding_organization='" . ($request['db']['lv_funding_organization'] ?? '') . "',
                            initiative='" . ($request['db']['lv_initiative'] ?? null) . "',
                            kostenstelle='" . ($request['db']['lv_kostenstelle'] ?? null) . "',
                            fonds='" . ($request['db']['lv_fonds'] ?? null) . "',
                            hourly_rate='" . ($request['db']['lv_hourly_rate'] ?? null) . "',
                            nonstandard_rate_reason='" . ($request['db']['lv_nonstandard_rate_reason'] ?? null) . "',
                            dauer_h='" . (float)str_replace(",", ".", $request['db']['lv_dauer']) . "',
                            applicant='" . $user_id . "',
                            credits='" . $request['db']['credits'] . "'
                        WHERE
                            id='" . $id . "' AND
                            org_id='" . $lehrstuhl_id . "'");
            return (int)$result['dozent_id'];
        }
    }

    public function updateLaById(int $id, array $request, string $fachsemester_query, int $time, array $new_applicant): void
    {
        $this->db->query("UPDATE lehrauftrag__dozenten 
                                        SET
                                        round_id='" . $request['db']['application_round'] . "',
                                        veranstaltung='" . $request['db']['lehrveranstaltung'] . "',
                                        modul_nr='" . $request['db']['module_number'] . "',
                                        edit=" . (isset($new_applicant['id']) ? ("'" . $new_applicant['id'] . "'") : '') . ",
                                        tumonlinelv='" . $request['post']['lv_number'] . "',
                                        type='" . $request['db']['lv_type'] . "',
                                        block='" . $request['db']['block'] . "',
                                        studiengang_id='" . $request['db']['studiengang'] . "',
                                        bsc_msc='" . $request['db']['abschluss'] . "',
                                        art='" . $request['db']['lv_art'] . "',
                                        besoldet='" . $request['db']['lv_besoldung'] . "',
                                        finanzierung='" . $request['db']['finanzierung'] . "',
                                        fachsemester=" . ($fachsemester_query === "NULL" ? "NULL" : "'" . $fachsemester_query . "'") . ",
                                        semester='" . $request['db']['semester'] . "',
                                        dauer_h='" . (float)str_replace(",", ".", $request['db']['lv_dauer']) . "',
                                        lehrstuhl_id='" . $request['db']['lehrstuhl'] . "',
                                        dozent_anrede='" . $request['db']['anrede'] . "',
                                        dozent_titel='" . $request['db']['titel'] . "',
                                        dozent_name='" . $request['db']['nachname'] . "',
                                        dozent_vorname='" . $request['db']['vorname'] . "',
                                        dozent_mail='" . $request['db']['email'] . "',
                                        timestamp='" . $time . "',
                                        credits='" . $request['db']['credits'] . "',
                                        lehrerfahrung='" . $request['db']['lehrerfahrung'] . "',
                                        tum_lehrerfahrung='" . $request['db']['tum_lehrerfahrung'] . "',
                                        lehrdeputate_erf='" . $request['db']['lehrdeputate_erf'] . "',
                                        weitere_la='" . (float)str_replace(",", ".", $request['db']['weitere_la']) . "'
                                    WHERE
                                        id='" . $id . "'");
    }

    public function updateLaAndVlgById(int $id, array $request, string $fachsemester_query, int $time, array $new_applicant): void
    {
        $this->db->query("UPDATE lehrauftrag__dozenten d
                                    JOIN lehrauftrag__verlaengerung v
                                    ON d.id=v.dozent_id
                                    SET
                                    d.round_id='" . $request['db']['application_round'] . "',
                                    veranstaltung='" . $request['db']['lehrveranstaltung'] . "',
                                    modul_nr='" . $request['post']['module_number'] . "',
                                    d.edit=" . (isset($new_applicant['id']) ? ("'" . $new_applicant['id'] . "'") : 'd.edit') . ",
                                    tumonlinelv='" . $request['post']['lv_number'] . "',
                                    type='" . $request['db']['lv_type'] . "',
                                    block='" . $request['db']['block'] . "',
                                    studiengang_id='" . $request['db']['studiengang'] . "',
                                    bsc_msc='" . $request['db']['abschluss'] . "',
                                    art='" . $request['db']['lv_art'] . "',
                                    besoldet='" . $request['db']['lv_besoldung'] . "',
                                    finanzierung='" . $request['db']['finanzierung'] . "',
                                    fachsemester=" . ($fachsemester_query === "NULL" ? "NULL" : "'" . $fachsemester_query . "'") . ",
                                    semester='" . $request['db']['semester'] . "',
                                    dauer_h='" . (float)str_replace(",", ".", $request['db']['lv_dauer']) . "',
                                    lehrstuhl_id='" . $request['db']['lehrstuhl'] . "',
                                    dozent_anrede='" . $request['db']['anrede'] . "',
                                    dozent_titel='" . $request['db']['titel'] . "',
                                    dozent_name='" . $request['db']['nachname'] . "',
                                    dozent_vorname='" . $request['db']['vorname'] . "',
                                    dozent_mail='" . $request['db']['email'] . "',
                                    d.timestamp='" . $time . "',
                                    credits='" . $request['db']['credits'] . "',
                                    lehrerfahrung='" . $request['db']['lehrerfahrung'] . "',
                                    tum_lehrerfahrung='" . $request['db']['tum_lehrerfahrung'] . "',
                                    lehrdeputate_erf='" . $request['db']['lehrdeputate_erf'] . "',
                                    weitere_la='" . (float)str_replace(",", ".", $request['db']['weitere_la']) . "',
                                    teilnehmer='" . $request['db']['participants'] . "',
                                    prueffaelle='" . $request['db']['exam_participants'] . "',
                                    v.timestamp='" . $time . "',
                                    v.applicant=" . (isset($new_applicant['id']) ? ("'" . $new_applicant['id'] . "'") : 'v.edit') . ",
                                    v.round_id='" . $request['db']['v_round'] . "'
                                WHERE
                                    v.id='" . $id . "'");
    }

    public function getMaxIdLA(): int
    {
        return $this->db->query("SELECT MAX(id) as max_id FROM lehrauftraege__dozent__new")->fetch_assoc()['max_id'];
    }

    public function getLAContactEmail(): string
    {
        return getSchoolContactEmail('Lehraufträge - School')['email'] ?? '';
    }


    public function getActiveLaById(int $id): array|false
    {
        $la = $this->db->query("SELECT la.* ,
                                d.lehrerfahrung, d.tum_lehrerfahrung, d.lehrdeputate_erf, d.weitere_la,
                                {$this->baseDozentSelect()}
                                FROM lehrauftraege__new la
                                JOIN lehrauftraege__dozent__new d ON la.dozent_id = d.id
                                WHERE la.active AND la.id ='" . $id . "'");
        if ($la->num_rows == 1) {
            return $la->fetch_assoc();
        }
        return false;
    }

    public function getActiveLaAndVlgById(int $id): array|false
    {
        $la = $this->db->query("SELECT d.*, v.teilnehmer, v.prueffaelle, v.edit AS user_extension, v.round_id as v_round, v.file_personalbogen as v_personalbogen,
                        v.edit as v_edit, v.timestamp as v_timestamp, v.id as vid
                                FROM lehrauftraege__new AS d
                                JOIN lehrauftraege__extension__new AS v
                                ON d.id = v.dozent_id
                                WHERE d.active AND v.id ='" . $id . "'");
        if ($la->num_rows == 1) {
            return $la->fetch_assoc();
        }
        return false;
    }

    public function getActiveLehrstuhle(): array
    {
        $ls_req = $this->db->query("SELECT id, name FROM lehrstuhl WHERE active ORDER BY name");
        $all_ls = [0 => vars('preselect_option')];
        while ($ls_tmp = $ls_req->fetch_assoc()) {
            $all_ls[$ls_tmp['id']] = htmlspecialchars_decode((string)$ls_tmp['name']);
        }
        return $all_ls;
    }

    public function getUser(string $id): array
    {
        return $this->db->query("SELECT u.username as applicant_username, u.firstname, u.lastname FROM user as u WHERE id='" . $id . "'")->fetch_assoc();
    }

    public function getLaRoundOptions(): array
    {
        $prop_round_result = $this->db->query("SELECT * FROM lehrauftraege__application__round__new WHERE active ORDER BY deadline_application_round ASC");
        $round_options = [];
        while ($prop_round_tmp = $prop_round_result->fetch_assoc()) {
            $round_options[$prop_round_tmp['id']] = $prop_round_tmp['application_round_name'];
        }
        return $round_options;
    }

    public function getUserByUsername(string $username): array|null
    {
        return $this->db->query("SELECT id FROM user WHERE username='" . $username . "'")->fetch_assoc();
    }

    public function updateFiles(string $files, string $laid): bool
    {
        return $this->db->execute_query("UPDATE lehrauftraege__new SET timestamp_files = UNIX_TIMESTAMP(), files = ? WHERE id = ?", [$files, $laid]);
    }

    public function getDetailsLa(int $id): array|false
    {
        $la = $this->db->query("SELECT 
                                    la.*, 
                                    v.teilnehmer, 
                                    v.prueffaelle, 
                                    v.applicant AS user_extension,
                                    v.files as extension_files,
                                    {$this->baseDozentSelect()}
                                FROM 
                                    lehrauftraege__new AS la
                                {$this->dozentJoin()}
                                LEFT JOIN 
                                    (
                                        SELECT 
                                            v1.*
                                        FROM 
                                            lehrauftraege__extension__new AS v1
                                        INNER JOIN 
                                            (
                                                SELECT 
                                                    la_id, 
                                                    MAX(id) AS latest_id
                                                FROM 
                                                    lehrauftraege__extension__new
                                                GROUP BY 
                                                    la_id
                                            ) AS latest ON v1.id = latest.latest_id
                                    ) AS v ON la.id = v.la_id
                                WHERE 
                                    la.active AND la.id ='" . $id . "'");
        if ($la->num_rows == 1) {
            return $la->fetch_assoc();
        }
        return false;
    }

    public function getDetailsVlg(int $id): array|false
    {
        //should we fetch the latest extension? seems wrong
        $la = $this->db->query("SELECT 
                                    la.*, 
                                    e.teilnehmer, 
                                    e.prueffaelle, 
                                    e.applicant AS user_extension,
                                    e.round_id as round_extension,
                                    e.change_history,
                                    {$this->baseDozentSelect()}
                                FROM 
                                    lehrauftraege__new AS la
                                    {$this->dozentJoin()}
                                JOIN lehrauftraege__extension__new AS e on e.la_id = la.id
                                WHERE 
                                    e.active AND e.id ='" . $id . "'");
        /*        var_dump("SELECT
                                            la.*,
                                            v.teilnehmer,
                                            v.prueffaelle,
                                            v.applicant AS user_extension,
                                            v.round_id as round_extension,
                                            {$this->baseDozentSelect()}
                                        FROM
                                            lehrauftraege__new AS la
                                            {$this->dozentJoin()}
                                        LEFT JOIN
            (
                SELECT
                                                    v1.*
                                                FROM
                                                    lehrauftraege__extension__new AS v1
                                                INNER JOIN
            (
                SELECT
                                                            la_id,
                                                            MAX(id) AS latest_id
                                                        FROM
                                                            lehrauftraege__extension__new
                                                        GROUP BY
                                                            la_id
                                                    ) AS latest ON v1.id = latest.latest_id
                                            ) AS v ON la.id = v.la_id
                                        WHERE
                                            v.active AND v.id ='".$id."'");*/
        if ($la->num_rows == 1) {
            return $la->fetch_assoc();
        }
        return false;
    }

    public function getApplicantAndEmail(int $id): array
    {
        return $this->db->query("SELECT contact_mail, firstname, lastname FROM user WHERE id='" . $id . "'")->fetch_assoc();
    }


    /**
     * @return array{
     *     'semesters': array<int, array<string, DateTime|string>>,
     *     'select_options': array<int,  string>
     * } | array{}
     * @throws DateMalformedStringException
     */
    public function getActiveSemesters(): array
    {
        $req_sem = $this->db->execute_query("SELECT * FROM semester WHERE active ORDER BY startdate DESC");
        $mySemester = [];
        $select_sem[0] = vars('preselect_option');
        if (!$req_sem instanceof mysqli_result) {
            return [];
        }
        while ($semtmp = $req_sem->fetch_assoc()) {
            $mySemester[(int)$semtmp['semesterid']]['title'] = (string)$semtmp['title'];
            $mySemester[(int)$semtmp['semesterid']]['tumonline_short'] = (string)$semtmp['tumonline_short'];
            $mySemester[(int)$semtmp['semesterid']]['startdate'] = new DateTime((string)$semtmp['startdate']);
            $mySemester[(int)$semtmp['semesterid']]['enddate'] = new DateTime((string)$semtmp['enddate']);
            $mySemester[(int)$semtmp['semesterid']]['tumonline_s'] = (string)$semtmp['tumonline_semester'];
            $select_sem[(int)$semtmp['semesterid']] = (string)$semtmp['title'];
        }

        return ['semesters' => $mySemester, 'select_options' => $select_sem];
    }

    /**
     * @param int $id
     * @return array<string, scalar|null>|false|null
     */
    public function getPropRound(int $id): array|false|null
    {
        $id = (int)$id;
        $school_id = (int)($_SESSION['view_school'] ?? 0);

        $query = "SELECT * FROM lehrauftraege__application__round__new WHERE id = ? AND active";

        if ($school_id > 0) {
            $query .= " AND school_id = '$school_id'";
        }

        $result = $this->db->execute_query($query, [$id]);
        if (!$result instanceof mysqli_result) {
            return [];
        }
        return $result->fetch_assoc();


    }

    /**
     * @param int $id
     */
    public function deletePropRound(int $id): void
    {
        $result = $this->db->execute_query("UPDATE lehrauftraege__application__round__new SET active=0 WHERE id='$id'");

    }

    /**
     * @param array{
     * 'semester_id' : int,
     * 'name' : string,
     * 'timelimit' : string,
     *  'timestarting' : string,
     * 'sort_name' : string,
     * 'school_id' : int
     * } $data
     * @return void
     */
    public function addPropRound(array $data): void
    {

        $this->db->query("INSERT INTO lehrauftraege__application__round__new
            SET
                predefined_semester = '" . $data['semester_id'] . "',
                application_round_name='" . $data['name'] . "',
                abbreviation='" . $data['sort_name'] . "',
                school_id = '" . $data['school_id'] . "',
                active=1,
                deadline_application_round='" . $data['timelimit'] . "',
                start_date_application_round ='" . $data['timestarting'] . "'");
    }

    /**
     * @param int $id
     * @param array{
     *  'semester_id' : int,
     *  'name' : string,
     *  'timelimit' : string,
     *   'timestarting' : string,
     *  'sort_name' : string,
     *  'school_id' : int
     *  } $data
     * @return void
     */
    public function updatePropRound(int $id, array $data): void
    {

        $this->db->execute_query(
            "UPDATE lehrauftraege__application__round__new
        SET
            predefined_semester = ?,
            application_round_name = ?,
            abbreviation = ?,
            active = 1,
            deadline_application_round = ?,
            start_date_application_round = ?
        WHERE id = ?",
            [
                $data['semester_id'],
                $data['name'],
                $data['sort_name'],
                $data['timelimit'],
                $data['timestarting'],
                $id
            ]
        );

    }

    /**
     * @param int $school_id
     * @return array<int, array<string|int, scalar|null>>
     */
    public function getAllPropRounds(int $school_id): array
    {
        $result = $this->db->execute_query("SELECT * FROM lehrauftraege__application__round__new WHERE active AND school_id = ? ORDER BY start_date_application_round DESC", [$school_id]);
        if (!$result instanceof mysqli_result) {
            return [];
        };
        $rounds = [];

        while ($row = $result->fetch_assoc()) {
            $rounds[] = $row;
        }

        return $rounds;
    }

    /**
     * @param int $round_id
     * @return int
     */
    public function getProposalCount(int $round_id): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM (
            SELECT id FROM lehrauftrag__dozenten WHERE round_id = ?
            UNION ALL
            SELECT id FROM lehrauftrag__verlaengerung WHERE round_id = ?
        ) AS all_rows");
        if (!$stmt instanceof mysqli_stmt) {
            return 0;
        }
        $stmt->bind_param("ii", $round_id, $round_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if (!$result instanceof mysqli_result) {
            return 0;
        }
        $row = $result->fetch_assoc();
        if (!$row) {
            return 0;
        }
        return (int)$row['count'];
    }

    /**
     * @param int $id
     * @param int $lehrstuhl_id
     * @return array<int|string, scalar|null>|null
     */
    public function getVerlaengerungById(int $id, int $lehrstuhl_id): ?array
    {
        global $db;
        $query = "SELECT * FROM lehrauftrag__verlaengerung AS v 
              JOIN lehrauftrag__dozenten AS d ON v.dozent_id = d.id 
              WHERE v.id = ? AND v.active = 1 AND d.active = 1 AND d.lehrstuhl_id = ?";

        $stmt = $db->prepare($query);
        $stmt->bind_param("ii", $id, $lehrstuhl_id);
        $stmt->execute();
        $result = $stmt->get_result();

        return $result->num_rows === 1 ? $result->fetch_assoc() : null;
    }

    public function deleteVerlaengerungById(int $id): void
    {
        global $db;
        $stmt = $db->prepare("UPDATE lehrauftrag__verlaengerung SET active = 0 WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
    }

    /**
     * @param int $orgId
     * @param int $roundId
     * @return array<int, array<string, scalar|null>>
     */
    public function getDozentenForExtension(int $orgId, int $roundId): array
    {
        global $db;
        $query = "SELECT * FROM lehrauftrag__dozenten d
              WHERE d.active AND d.genehmigt > 0
              AND d.lehrstuhl_id = ?
              AND NOT EXISTS (
                  SELECT 1 FROM lehrauftrag__verlaengerung v
                  WHERE d.id = v.dozent_id AND v.active AND round_id = ?
              )";

        $stmt = $db->prepare($query);
        $stmt->bind_param("ii", $orgId, $roundId);
        $stmt->execute();
        $result = $stmt->get_result();

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function insertVerlaengerung(int $roundId, int $laId, int $teilnehmer, int $prueffaelle, string $filePb, string $fileAdd, int $userId, int $time, string $username, string $ip): void
    {
        $query = "INSERT INTO lehrauftraege__extension__new 
                SET round_id=?, 
                    la_id=?, 
                    teilnehmer=?, 
                    prueffaelle=?, 
                    files=?, 
                    timestamp_files=?, 
                    applicant=?, 
                    change_history=CONCAT(IFNULL(change_history, ''), ?)";
        $stmt = $this->db->prepare($query);
        $change_str_add = "created by " . $username . " on " . $time . " from " . $ip;
        if ($stmt instanceof mysqli_stmt) {
            $stmt->bind_param("iiissss", $roundId, $dozentId, $teilnehmer, $prueffaelle, $filePb, $fileAdd, $userId, $time, $change_str_add);
            $stmt->execute();
            $stmt->close();
        }
    }

    public function updateDozentAfterExtension(int $dozentId, string $lvNumber, string $finanzierung, string $mail, int $userId, string $changeHistory): void
    {
        global $db;
        $query = "UPDATE lehrauftrag__dozenten
              SET tumonlinelv=?, finanzierung=?, dozent_mail=?, edit=?, change_history=CONCAT(IFNULL(change_history, ''), ?)
              WHERE id=?";
        $stmt = $db->prepare($query);
        $stmt->bind_param("sssisi", $lvNumber, $finanzierung, $mail, $userId, $changeHistory, $dozentId);
        $stmt->execute();
        $stmt->close();
    }

    public function updateDozent(array $data): void
    {
        // $fields = ['dozent_country', 'dozent_city', 'dozent_zip', 'dozent_street', 'dozent_house_number', 'dozent_phone_country_code','dozent_phone_number',
        //         'dozent_iban_encrypted','no_iban','dozent_account_number','dozent_routing_number','dozent_bank_name',
        //         'dozent_bic_encrypted'];
        //
        $query = "UPDATE lehrauftraege__dozent__new
              SET country=?, city=?, zip=?, street=?, house_number = ?, phone_country_code = ?, phone_number = ?, iban_encrypted = ?, account_number = ?, routing_number = ?,
              bank_name = ?, bic_encrypted = ?, dozent_tax_identification_number=?, dozent_responsible_tax_office=?
              WHERE id=?";
        $this->db->execute_query($query, [
            $data['dozent_country'],
            $data['dozent_city'],
            $data['dozent_zip'],
            $data['dozent_street'],
            $data['dozent_house_number'],
            $data['dozent_phone_country_code'],
            $data['dozent_phone_number'],
            $data['dozent_iban_encrypted'],
            $data['dozent_account_number'],
            $data['dozent_routing_number'],
            $data['dozent_bank_name'],
            $data['dozent_bic_encrypted'],
            $data['dozent_tax_identification_number'],
            $data['dozent_responsible_tax_office'],
            $data['id']
        ]);
    }

    public function getLehrauftragContact(): ?string
    {
        global $db;
        $row = getSchoolContactEmail('Lehraufträge - School');
        return $row['email'] ?? null;
    }

    /**
     * @param int $limit
     * @return array<int, array<string|int, scalar|null>>
     */
    public function getActiveRounds(int $limit = 6): array
    {
        global $db;
        $result = $db->query("SELECT * FROM lehrauftraege__application__round__new WHERE active ORDER BY deadline_application_round DESC LIMIT $limit");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getVerlaengerungByRound(int $orgId, int $roundId): mysqli_result
    {
        global $db;
        $query = "SELECT v.id, d.type, v.round_id, d.dozent_vorname, d.dozent_name, d.dozent_titel, d.dauer_h, d.veranstaltung 
              FROM lehrauftrag__dozenten AS d 
              JOIN lehrauftrag__verlaengerung AS v ON d.id = v.dozent_id 
              WHERE v.active AND d.lehrstuhl_id = '$orgId' AND v.round_id = '$roundId'";
        return $db->execute_query($query);
    }

    public function getVerlaengerungByRoundGenehmigung(int $orgId, int $roundId): mysqli_result
    {
        $sql = "
        SELECT  v.id                        AS vlg_id,
                v.round_id,
                v.genehmigt                AS vlg_genehmigt,
                v.formal_approved          AS formal_vlg,
                v.sc_approved              AS sc_vlg,

                d.id                        AS did,
                d.type,
                d.dozent_vorname,
                d.dozent_name,
                d.dozent_titel,
                d.dauer_h,
                d.veranstaltung,

                r.application_round_name                      AS name
        FROM    lehrauftrag__dozenten       d
        JOIN    lehrauftrag__verlaengerung  v ON v.dozent_id = d.id
        JOIN    lehrauftraege__application__round__new          r ON r.id       = v.round_id
        WHERE   v.active
          AND   d.lehrstuhl_id = ?
          AND   v.round_id     = ?";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('ii', $orgId, $roundId);
        $stmt->execute();
        return $stmt->get_result();
    }

    public function getApprovedVLGs(string $org_id): array
    {
        $roundRows = $this->db
            ->query("SELECT id FROM lehrauftraege__application__round__new WHERE active")
            ->fetch_all(MYSQLI_ASSOC);

        $rows = [];
        foreach ($roundRows as $round) {
            $res = $this->getVerlaengerungByRoundGenehmigung((int)$org_id, (int)$round['id']);
            while ($r = $res->fetch_assoc()) {
                if ((int)$r['vlg_status'] === 1) {
                    $rows[] = $r;
                }
            }
        }
        return $rows;
    }

    /**
     * @param int $time
     * @return array<int, array<string, string|int|null>>
     */
    public function getActivePropRounds(int $time): array
    {
        global $db;
        $prop_round = [];
        $query = "SELECT * FROM lehrauftraege__application__round__new 
              WHERE (start_date_application_round IS NULL OR start_date_application_round <= $time) 
              AND deadline_application_round > $time 
              AND active 
              ORDER BY deadline_application_round ASC";
        $result = $db->execute_query($query);
        if (!$result instanceof mysqli_result) {
            return $prop_round;
        }
        while ($round = $result->fetch_assoc()) {
            $prop_round[(int)$round['id']] = [
                'id' => (int)$round['id'],
                'name' => (string)$round['application_round_name'],
                'sorted_name' => (string)$round['abbreviation'],
                'timelimit' => (string)$round['deadline_application_round']
            ];
        }
        return $prop_round;
    }

    public function getStudiengangOptions(): array
    {
        global $db;
        $result = $db->query("SELECT id, name FROM studiengang WHERE active");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getFormattedStudiengangOptions(): array
    {
        $result = $this->db->query("SELECT id, name FROM studiengang WHERE active");
        $studiengang = [];
        while ($stud_tmp = $result->fetch_assoc()) {
            $studiengang[$stud_tmp['id']] = $stud_tmp['name'];
        }
        return $studiengang;
    }

    /**
     * @param int $dozent_id .
     * @return array<int, mixed>
     */
    public function getApplicationTabs($dozent_id): array
    {
        $sql = "
            SELECT d.id as did, d.*, r.*, ld.*, l.name as lehrstuhl
            FROM lehrauftraege__new d 
            JOIN lehrstuhl as l ON d.org_id = l.id
            LEFT JOIN lehrauftraege__dozent__new as ld ON d.dozent_id = ld.id 
            LEFT JOIN lehrauftraege__application__round__new as r ON d.round_id = r.id
            WHERE d.active AND d.status BETWEEN 1 AND 6 AND ld.id = ?
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $dozent_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * @param int $dozent_id .
     * @return array<int, mixed>
     */
    public function getCurrentTabs($dozent_id): array
    {
        $sql = "
            SELECT d.id as did, d.*, r.*, ld.*, l.name as lehrstuhl
            FROM lehrauftraege__new d 
            JOIN lehrstuhl as l ON d.org_id = l.id
            LEFT JOIN lehrauftraege__dozent__new as ld ON d.dozent_id = ld.id 
            LEFT JOIN lehrauftraege__application__round__new as r ON d.round_id = r.id
            WHERE d.active AND d.status = ? AND ld.id = ?
        ";

        $stmt = $this->db->prepare($sql);
        $status = 7; // Status value
        $stmt->bind_param("ii", $status, $dozent_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * @param int $dozent_id .
     * @return array<int, mixed>
     */
    public function getArchiveTabs($dozent_id): array
    {
        $sql = "
            SELECT d.id as did, d.*, r.*, ld.*, l.name as lehrstuhl
            FROM lehrauftraege__new d 
            JOIN lehrstuhl as l ON d.org_id = l.id
            LEFT JOIN lehrauftraege__dozent__new as ld ON d.dozent_id = ld.id 
            LEFT JOIN lehrauftraege__application__round__new as r ON d.round_id = r.id
            WHERE d.active AND (d.status = ? OR d.status < ?) AND ld.id = ?
        ";

        $stmt = $this->db->prepare($sql);
        $status_positive = 7; // Status = 7
        $status_negative = 0; // Status < 0
        $stmt->bind_param("iii", $status_positive, $status_negative, $dozent_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getApplicationTabsDetails(int $id, int $lehrstuhl_id): array|false
    {
        global $db;

        $query = "SELECT d.*, r.*, ld.*, l.name as lehrstuhl, s.name as studiengang, d.id as did, d.files as la_files,
                           u.firstname as firstname_la, u.lastname as lastname_la, u.contact_mail as email_la 
                    FROM lehrauftraege__new as d
                    JOIN lehrstuhl as l ON d.org_id = l.id
                    LEFT JOIN lehrauftraege__application__round__new as r ON d.round_id = r.id
                    LEFT JOIN lehrauftraege__dozent__new as ld ON d.dozent_id = ld.id
                    JOIN studiengang as s ON d.studiengang_id = s.id
                    JOIN user as u ON d.applicant = u.id
                    JOIN vorlesung_type as v ON d.course_format = v.id
                    WHERE d.id = ? AND d.org_id = ?";

        $stmt = $db->prepare($query);
        $stmt->bind_param("ii", $id, $lehrstuhl_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows == 1) {
            return $result->fetch_assoc();
        }
        return false;
    }

    public function getFilesConfig(): array
    {
        $res = $this->db->execute_query("SELECT * FROM lehrauftraege__files__new");
        $files = [];
        while ($temp = $res->fetch_assoc()) {
            $files[$temp['id']] = $temp;
        }
        return $files;
    }

    public function getAllActiveRounds(): array
    {
        global $db;
        $result = $db->query("SELECT * FROM lehrauftraege__application__round__new WHERE active ORDER BY deadline_application_round DESC");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Inserts a new external lecturer into the database and links them to an LA
     *
     * @param array $data Validated and processed lecturer data
     * @param int $la_id The ID of the LA to link this lecturer to
     * @return string The insert ID of the new lecturer
     */
    public function addExternalLecturer(array $data, int $la_id, int $predefined_sem_id): string
    {
        $sql = "
        INSERT INTO lehrauftraege__dozent__new
        SET
            active = 1,
            gender = ?,
            titel = ?,
            personal_name = ?,
            family_name = ?,
            birth_date = ?,
            private_email = ?,
            tum_username = ?,
            tum_previously = ?,
            tum_lehrerfahrung = ?,
            lehrerfahrung = ?,
            lehrdeputate_erf = ?,
            titel_course = ?,
            tum_affiliation = ?
    ";

        $params = [
            $data['gender'] ?? null,
            $data['titel'] ?? null,
            $data['first_name'] ?? null,
            $data['family_name'] ?? null,
            $data['date_of_birth'] ?? null,
            $data['private_email'] ?? null,
            $data['tum_email'] ?? null,
            $data['tum_status'] ?? null,          // tum_previously
            $data['tum_experience'] ?? null,
            $data['lehrerfahrung'] ?? null,
            $data['teaching_load'] ?? null,       // lehrdeputate_erf
            $data['titel_course'] ?? null,
            $data['tum_affiliation'] ?? null
        ];

        $this->db->execute_query($sql, $params);
        $dozent_id = $this->db->insert_id;

        $sql2 = "INSERT INTO lehrauftraege__lecturer__teaching__context
            SET
            sws_additional_bavaria = ?,
            dozent_id = ?,
            semester_id = ?
        ";

        $param2 = [
            $data['additional_sws'] ?? null,
            $dozent_id,
            $predefined_sem_id
        ];

        $this->db->execute_query($sql2, $param2);

        // Link to lehrauftraege
        $this->db->execute_query(
            "UPDATE lehrauftraege__new SET dozent_id = ? WHERE id = ?",
            [$dozent_id, $la_id]
        );
        return $dozent_id;
    }

    /**
     * Inserts a new external lecturer into the database and links them to an LA
     *
     * @param array $data Validated and processed lecturer data
     * @param int $la_id The ID of the LA to link this lecturer to
     * @param int $dozent_id The ID of the Dozent to link this lecturer to
     * @param int $semester_id The ID of the semester to link this lecturer to
     * @return string The insert ID of the new lecturer
     */
    public function updateExternalLecturer(array $data, int $la_id, int $dozent_id, int $semester_id): bool
    {
        $sql = "
        UPDATE lehrauftraege__dozent__new SET
            gender = ?,
            titel = ?,
            personal_name = ?,
            family_name = ?,
            birth_date = ?,
            private_email = ?,
            tum_username = ?,
            tum_previously = ?,
            tum_lehrerfahrung = ?,
            lehrerfahrung = ?,
            lehrdeputate_erf = ?,
            titel_course = ?,
            tum_affiliation = ?
        WHERE id = ?
    ";
        $params = [
            $data['gender'] ?? null,
            $data['titel'] ?? null,
            $data['first_name'] ?? null,
            $data['family_name'] ?? null,
            $data['date_of_birth'] ?? null,
            $data['private_email'] ?? null,
            $data['tum_email'] ?? null,
            $data['tum_status'] ?? null,
            $data['tum_experience'] ?? null,
            $data['lehrerfahrung'] ?? null,
            $data['teaching_load'] ?? null,
            $data['titel_course'] ?? null,
            $data['tum_affiliation'] ?? null,
            $dozent_id
        ];

        $sql2 = "UPDATE lehrauftraege__lecturer__teaching__context SET
            sws_additional_bavaria = ?
            WHERE dozent_id = ? and semester_id = ?
        ";
        $params2 = [
            $data['additional_sws'] ?? null,
            $dozent_id, $semester_id
        ];
        $this->db->execute_query($sql2, $params2);

        // Link to lehrauftraege
        $abc = $this->db->execute_query(
            "UPDATE lehrauftraege__new SET dozent_id = ? WHERE id = ?",
            [$dozent_id, $la_id]
        );

        return $this->db->execute_query($sql, $params);
    }

    /**
     * Save current citizenships (ccn3 codes) to relation table.
     *
     * @param int $dozent_id
     * @param array<int|string> $citizenships
     * @return bool
     */
    public function saveCurrentCitizenships(int $dozent_id, array $citizenships): bool
    {
        if (empty($dozent_id)) {
            return false;
        }

        // Delete existing
        if (!$this->db->execute_query(
            "DELETE FROM lehrauftraege__dozent__country WHERE dozent_id = ?",
            [$dozent_id]
        )) {
            return false;
        }

        // Insert new
        $relationId = CountryRelationType::CURRENT_CITIZENSHIP->value;

        foreach ($citizenships as $ccn3) {
            if (!$this->db->execute_query(
                "INSERT INTO lehrauftraege__dozent__country (dozent_id, country_ccn3, relation_id) VALUES (?, ?, ?)",
                [$dozent_id, $ccn3, $relationId]
            )) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get current citizenships (ccn3 codes) from relation table.
     *
     * @param int $dozentId
     * @return array<int, string>
     */
    public function getCurrentCitizenships(int $dozentId): array
    {
        $relationId = CountryRelationType::CURRENT_CITIZENSHIP->value;

        $ccn3List = [];

        $result = $this->db->execute_query(
            "SELECT country_ccn3 FROM lehrauftraege__dozent__country WHERE dozent_id = ? AND relation_id = ?",
            [$dozentId, $relationId]
        );

        if ($result instanceof \mysqli_result) {
            while ($row = $result->fetch_assoc()) {
                if (isset($row['country_ccn3'])) {
                    $ccn3List[] = $row['country_ccn3'];
                }
            }
        }

        return $ccn3List;
    }

    /**
     * @param array<int, string> $citizenships
     */
    public function saveFormerCitizenships(int $dozent_id, array $citizenships): bool
    {
        if (empty($dozent_id)) {
            return false;
        }

        $relationId = CountryRelationType::FORMER_CITIZENSHIP->value;

        // Delete old former citizenships
        $this->db->execute_query(
            "DELETE FROM lehrauftraege__dozent__country WHERE dozent_id = ? AND relation_id = ?",
            [$dozent_id, $relationId]
        );

        // Insert new former citizenships
        if (!empty($citizenships)) {
            $sqlInsert = "INSERT INTO lehrauftraege__dozent__country (dozent_id, country_ccn3, relation_id) VALUES (?, ?, ?)";

            foreach ($citizenships as $citizenship) {
                $this->db->execute_query($sqlInsert, [$dozent_id, $citizenship, $relationId]);
            }
        }

        return true;
    }

    /**
     * Get former citizenships (ccn3 codes) from relation table.
     *
     * @param int $dozent_id
     * @return array<int, string>
     */
    public function getFormerCitizenships(int $dozent_id): array
    {
        $relationId = CountryRelationType::FORMER_CITIZENSHIP->value;

        $ccn3List = [];

        $result = $this->db->execute_query(
            "SELECT country_ccn3 FROM lehrauftraege__dozent__country WHERE dozent_id = ? AND relation_id = ?",
            [$dozent_id, $relationId]
        );

        if ($result instanceof \mysqli_result) {
            while ($row = $result->fetch_assoc()) {
                if (isset($row['country_ccn3'])) {
                    $ccn3List[] = $row['country_ccn3'];
                }
            }
        }

        return $ccn3List;
    }

    public function checkDozentEmailforAdditionalSWS(int $dozent_id, int $predefined_semester_data): array|false
    {
        $sql = "SELECT * FROM lehrauftraege__lecturer__teaching__context as lltc 
                WHERE dozent_id = ? AND semester_id = ?
            ";
        $res = $this->db->execute_query($sql, [$dozent_id, $predefined_semester_data]);
        if (!$res) {
            return false;
        }
        $row = $res->fetch_assoc();
        return $row ?: false;
    }

    public function getCountries(string $lang = 'en'): array
    {
        $field = $lang === 'de' ? 'name_ge' : 'name_en';

        $query = "SELECT ccn3, {$field} AS name FROM source__country WHERE {$field} IS NOT NULL ORDER BY {$field} ASC";
        $stmt = $this->db->prepare($query);

        if (!$stmt) {
            throw new \Exception("Failed to prepare statement: " . $this->db->error);
        }

        $stmt->execute();
        $result = $stmt->get_result();

        $countries = [];
        while ($row = $result->fetch_assoc()) {
            if (!empty($row['ccn3']) && !empty($row['name'])) {
                $countries[] = [
                    'ccn3' => $row['ccn3'],
                    'name' => $row['name'],
                ];
            }
        }

        $stmt->close();
        return $countries;
    }


    public function getLecturerTeachingContext(int $id, int $semester_id): array|false
    {
        $sql = "SELECT * FROM lehrauftraege__lecturer__teaching__context
                WHERE dozent_id = ? AND semester_id = ?
            ";
        $res = $this->db->execute_query($sql, [$id, $semester_id]);
        if (!$res) {
            return false;
        }
        $row = $res->fetch_assoc();
        return $row ?: false;
    }

    public function getCurrentLecturerTeachingContext(int $id, int $semester_id): array|false
    {
        $sql = "SELECT * FROM lehrauftraege__lecturer__teaching__context
                WHERE dozent_id = ? AND semester_id = ?
            ";
        $res = $this->db->execute_query($sql, [$id, $semester_id]);
        if (!$res) {
            return false;
        }
        $row = $res->fetch_assoc();
        return $row ?: false;
    }

    public function storeLecturerTeachingContext(array $data, int $dozent_id, string $semester_id): void
    {
        global $time;
        $sql = "INSERT INTO lehrauftraege__lecturer__teaching__context (
            dozent_id,
            semester_id,
            sws_additional_bavaria,
            public_sector_status,
            employment_institution,
            is_workload_adjusted,
            workload_amount,
            updated_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

        $this->db->execute_query($sql, [
            $dozent_id,
            $semester_id,
            $data['sws_additional_bavaria'],
            $data['public_sector_status'] ?? '',
            $data['employment_institution'] ?? null,
            $data['workload_adjusted'] ?? null,
            ($data['workload_amount'] === '' ? null : $data['workload_amount']),
            $time,
        ]);
    }

    public function updateLecturerTeachingContext(int $id, array $data): void
    {
        global $time;
        $sql = "UPDATE lehrauftraege__lecturer__teaching__context SET
            sws_additional_bavaria = ?,
            public_sector_status = ?,
            employment_institution = ?,
            is_workload_adjusted = ?,
            workload_amount = ?,
            updated_at = ?
        WHERE
            id = ?";

        $this->db->execute_query($sql, [
            $data['sws_additional_bavaria'],
            $data['public_sector_status'] ?? '',
            $data['employment_institution'] ?? null,
            $data['workload_adjusted'] ?? null,
            ($data['workload_amount'] === '' ? null : $data['workload_amount']),
            $time,
            $id,
        ]);
    }

    public function getCurrentSemesterData(string $today_date)
    {
        $sem = [];
        $req_sem = $this->db->query("SELECT * FROM semester WHERE startdate<'" . $today_date . "'AND enddate > '" . $today_date . "'");
        $semtmp = $req_sem->fetch_assoc();
        return $semtmp;
    }

    public function getLatestSemesterData(string $today_date)
    {
        $req_sem = $this->db->query("SELECT * FROM semester WHERE startdate<'" . $today_date . "'AND enddate > '" . $today_date . "'");
        $semtmp = $req_sem->fetch_assoc();
        if ($semtmp) {
            $current_id = (int)$semtmp['semesterid'];

            // Get the next semester using the next higher ID
            $next_sem = $this->db->query("SELECT * FROM semester WHERE semesterid > $current_id ORDER BY semesterid ASC LIMIT 1");
            $next_sem_data = $next_sem->fetch_assoc();

            return $next_sem_data;
        }
        return null;
    }

    public function checkDozentByTUMUsernameAndRoundID(string $username, int $roundId): ?array
    {
        $sql = "SELECT la.id, la.round_id, {$this->baseDozentSelect()}
            FROM lehrauftraege__new AS la
            {$this->dozentJoin()}
            WHERE d.tum_username = ? AND la.round_id = ?";

        $res = $this->db->execute_query($sql, [$username, $roundId]);

        return $res ? $res->fetch_assoc() : null;
    }

    public function getAllLAhavingTUMUsername(int $dozent_id): ?array
    {
        $sql = "SELECT la.id as laid, la.sws, la.dozent_id FROM lehrauftraege__new AS la
            WHERE la.dozent_id = ?";

        $res = $this->db->execute_query($sql, [$dozent_id]);

        return $res ? $res->fetch_all(MYSQLI_ASSOC) : null;
    }


}
