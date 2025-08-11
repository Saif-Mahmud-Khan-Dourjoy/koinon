<?php

namespace koinon\core_infrastructure\models;

use DateTime;
use mysqli;
use mysqli_result;

readonly class UserManagementModel
{
    private string $url_lang;
    public function __construct(private mysqli $db, private float $userType, private int $userId)
    {
        global $url_lang;
        $this->url_lang = $url_lang;
    }

    public function disableDeprecatedRights(): void
    {
        $this->db->execute_query("UPDATE user__admin a JOIN user__org o ON a.user_id=o.user_id 
                          SET a.active=0, o.active=0 
                          WHERE a.right_until IS NOT NULL AND a.right_until<CURDATE()");
    }

    /**
     * @param bool $all
     * @return array<int|string, mixed>
     */
    public function getUserRights(bool $all = true): array
    {
        if ($this->userType < 5 && $all) {
            return [2 => vars('mitarbeiter'), '4.5' => vars('central_admin')];
        } elseif ($this->userType < 6 && $all) {
            return [2 => vars('mitarbeiter'), 4 => vars('management'), '4.5' => vars('central_admin'), 5 => vars('admin')];
        } else {
            return [2 => vars('mitarbeiter'), 4 => vars('management'), '4.5' => vars('central_admin'), 5 => vars('admin'), 6 => vars('superadmin')];
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function getKoinonDefaultSchool(): array
    {
        $koinon_admin_school_exist = $this->db->execute_query("SELECT id FROM user__school WHERE active AND user_id = ?", [$this->userId]);
        if (!($koinon_admin_school_exist instanceof mysqli_result)) {
            return [
                'koinon_admin_school_exist' => 0,
                'koinon_admin_default_school' => -1
            ];
        }
        $koinon_admin_default_school =  -1;
        if ($koinon_admin_school_exist->num_rows == 0) {
            $sql = "SELECT s.id
                                  FROM school_mgmt as s
                                    JOIN department as d on d.school_id = s.id
                                    JOIN lehrstuhl as l on l.department = d.id
                                    JOIN user__org as uo ON uo.org = l.id
                                  WHERE uo.active and uo.main AND uo.user_id = ?";
            $school_req = $this->db->execute_query($sql, [$this->userId]);
            if (!($school_req instanceof mysqli_result)) {
                return [
                    'koinon_admin_school_exist' => $koinon_admin_school_exist->num_rows > 0,
                    'koinon_admin_default_school' => 1
                ];
            }
            $school = $school_req->fetch_assoc();
            if ($school) {
                $koinon_admin_default_school =  $school['id'];
            } else {
                $koinon_admin_default_school =  1;
            }
        }
        return [
            'koinon_admin_school_exist' => $koinon_admin_school_exist->num_rows > 0,
            'koinon_admin_default_school' => $koinon_admin_default_school
        ];
    }

    /**
     * @return array<int|string, float|int|string|null>
     */
    public function getSchoolOptions(): array
    {
        $school_array = $this->getKoinonDefaultSchool();
        $school_req = '';
        if ($this->userType == 5) {
            if ($school_array['koinon_admin_default_school'] >= 0) {
                $sql = "SELECT id, name FROM school_mgmt WHERE active and id = ?";
                $school_req = $this->db->execute_query($sql, [$school_array['koinon_admin_default_school']]);
            } else {
                $sql = "SELECT s.id, name FROM school_mgmt as s
                                    JOIN user__school as us on us.school_id = s.id
                                    WHERE s.active and us.active and us.user_id = ?";
                $school_req = $this->db->execute_query($sql, [$this->userId]);
            }
        } elseif ($this->userType == 6) {
            $school_req = $this->db->execute_query("SELECT id, name FROM school_mgmt WHERE active");
        }
        $school_options = [];
        if (!($school_req instanceof mysqli_result)) {
            return [];
        }
        while ($school = $school_req->fetch_assoc()) {
            $school_options[$school['id']] = $school['name'];
        }
        return $school_options;
    }

    /**
     * @return array{
     *   lst: array<int|string, string>,
     *   lst_lrztoid: array<int|string, float|int|string|null>
     * }
     */
    public function getChairOptions(): array
    {
        $school_array = $this->getKoinonDefaultSchool();
        $lst_req = '';
        $lst[0] = '---';
        $lst_lrztoid = [];
        if ($this->userType == 5) {
            if (!$school_array['koinon_admin_school_exist']) { // koinon_admin_school_exist = 0
                $sql = "SELECT l.id, l.name, l.lrz
                               FROM lehrstuhl as l 
                                    JOIN department as d on l.department = d.id 
                                    JOIN school_mgmt as s on d.school_id = s.id 
                                WHERE s.active AND d.active AND l.active AND s.id = ? ORDER BY lrz";
                $lst_req = $this->db->execute_query($sql, [$school_array['koinon_admin_default_school']]);
            } else {
                $sql = "SELECT l.id, l.name, l.lrz
                               FROM lehrstuhl as l 
                                JOIN department as d on l.department = d.id 
                                JOIN school_mgmt as s on d.school_id = s.id 
                                JOIN user__school as us ON d.school_id = us.school_id 
                               WHERE s.active AND d.active AND l.active AND us.active AND us.user_id = ?  ORDER BY lrz";
                $lst_req = $this->db->execute_query($sql, [$this->userId]);
            }
        } elseif ($this->userType == 6) {
            $lst_req = $this->db->execute_query("SELECT id, name, lrz FROM lehrstuhl WHERE active ORDER BY lrz");
        }
        if (!($lst_req instanceof mysqli_result)) {
            return [
                'lst' => [],
                'lst_lrztoid' => []
            ];
        }
        while ($lst_tmp	= $lst_req->fetch_assoc()) {
            $lst[$lst_tmp['id']] = htmlspecialchars_decode((string) $lst_tmp['name']);
            $lst_lrztoid[$lst_tmp['lrz']] = $lst_tmp['id'];
        }
        return [
            'lst' => $lst,
            'lst_lrztoid' => $lst_lrztoid
        ];
    }

    /**
     * @return array<int|string, string>
     */
    public function getStudyPrograms(): array
    {
        $programs = [];
        $res = $this->db->execute_query("SELECT * FROM studiengang WHERE active");
        if (!($res instanceof mysqli_result)) {
            return [];
        }
        while ($row = $res->fetch_assoc()) {
            $programs[$row['id']] = $row['name'].' ['.$row['kennzahl'].']';
        }
        return $programs;
    }

    /**
     * @return array<int|string, array<string, array<int|string, string>|float|int|string|null>>
     */
    public function getBuendelStudyPrograms(): array
    {
        $result = [];

        if ($this->userType == 6) {
            $query = "SELECT s.id as study_id, s.name as study_name, kennzahl, buendel, 
                             b.id as buendel_id, b.title as buendel_title 
                      FROM studiengang s
                      JOIN studiengang_buendel b ON s.buendel = b.id 
                      WHERE s.active AND b.active";
            $stmt = $this->db->execute_query($query);
        } else {
            $query = "SELECT s.id as study_id, s.name as study_name, kennzahl, buendel, 
                             b.id as buendel_id, b.title as buendel_title 
                      FROM studiengang s
                      JOIN studiengang_buendel b ON s.buendel = b.id 
                      JOIN user__school us ON b.school_id = us.school_id 
                      WHERE s.active AND b.active AND us.active AND us.user_id = ?";
            $stmt = $this->db->execute_query($query, [$this->userId]);
        }
        if (!($stmt instanceof mysqli_result)) {
            return [];
        }
        while ($row = $stmt->fetch_assoc()) {
            $bundleId = $row['buendel'];
            if (!isset($result[$bundleId])) {
                $result[$bundleId] = [
                    'buendel_title' => $row['buendel_title'],
                    'study_programs' => []
                ];
            }
            $result[$bundleId]['study_programs'][$row['study_id']] = $row['study_name'] . ' [' . $row['kennzahl'] . ']';
        }

        uasort($result, fn ($a, $b) => strcmp((string) $a['buendel_title'], (string) $b['buendel_title']));
        foreach ($result as &$group) {
            asort($group['study_programs']);
        }
        unset($group);
        return $result;
    }

    /**
     * @param int|string $view
     * @param int|null $lmiit
     * @param int|null $offset
     * @return array<int|string, mixed>
     */
    public function queryUserOverview(int|string $view, ?int $limit = null, ?int $offset = null): array
    {
        $count_query = "SELECT COUNT(*) as total
                        FROM user__admin a
                        JOIN user u ON a.user_id = u.id
                        WHERE a.active = 1 AND a.user_type = ?
        ";

        $count_result = $this->db->execute_query($count_query, [$view]);
        $count_row = $count_result->fetch_assoc();
        $user_count = (int)($count_row['total'] ?? 0);


        $useroverview_query  = "SELECT a.id as id, u.firstname, u.lastname, u.username, u.contact_name, u.contact_mail as contact_mail, u.last_active, a.comment as comment, a.user_type as user_type, a.rights, a.right_until
																			FROM user__admin a
																			JOIN user u ON a.user_id=u.id
																			WHERE a.active = 1 AND a.user_type=?";

        $params = [$view];
        if ($limit !== null) {
            $useroverview_query .= " LIMIT ? OFFSET ?";
            $params[] = (int)$limit;
            $params[] = (int)($offset ?? 0);
        }

        $useroverview_req =	$this->db->execute_query($useroverview_query, $params);
        if (!($useroverview_req instanceof mysqli_result)) {
            return [];
        }
        $user_count = $useroverview_req->num_rows;

        return [
            'useroverview_req' => $useroverview_req,
            'user_count' => $user_count
        ];
    }

    /**
     * @param string|null $email
     * @param string|null $matrikel
     * @return  array<string, string> | array<int|string, mixed>
     */
    public function searchLdapUser(?string $email = null, ?string $matrikel = null): array
    {

        if (empty($email) && empty($matrikel)) {
            return ['error' => 'valid_data'];
        }


        $ldaprdn = LDAPRDN;
        $ldappass = LDAPPASS;
        $ds = ldap_connect(LDAPDS);

        if (!$ds) {
            return ['error' => 'no_ldap_connect'];
        }


        ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);


        $ldapbind = ldap_bind($ds, $ldaprdn, $ldappass);

        if (!$ldapbind) {
            return ['error' => 'no_ldap_bind'];
        }


        $filter = '';
        if (!empty($email)) {
            $filter = "imemailadressen=" . $email;
        } elseif ($matrikel !== null) {
            $filter = "immatrikelnr=0" . (int)$matrikel;
        }


        $result = ldap_search($ds, "dc=tum,dc=de", $filter);
        if (!$result || is_array($result)) {
            return ['error' => 'search_query'];
        }


        $info = ldap_get_entries($ds, $result);
        if (!$info) {
            return ['error' => 'getting_entries'];
        }


        $count = ldap_count_entries($ds, $result);
        if ($count != 1) {
            return ['error' => 'no_unique_user_found'];
        }


        return ['success' => true, 'data' => $info];
    }

    /**
     * @param int $id
     * @return false|array<string, mixed>|null
     */
    public function getAdminUserById(int $id): false|array|null
    {
        $stmt = $this->db->prepare("
            SELECT a.user_id AS user_id, u.firstname, u.lastname, a.comment AS comment, a.user_type AS user_type
            FROM user__admin AS a, user AS u
            WHERE a.id = ? AND a.user_id = u.id
        ");
        if (!$stmt) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if (!($result instanceof mysqli_result)) {
            return null;
        }
        return $result->fetch_assoc();
    }

    /**
     * @param int $type
     * @return int
     */
    public function countAdminsOfType(int $type): int // Delete
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) AS c FROM user__admin WHERE user_type = ?");
        if (!$stmt) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }
        $stmt->bind_param("s", $type);
        $stmt->execute();

        $result = $stmt->get_result();
        if (!($result instanceof mysqli_result)) {
            return 0;
        }
        $result = $result->fetch_assoc();
        if (!is_array($result) || !isset($result['c'])) {
            return 0;
        }

        return (int)$result['c'];
    }

    /**
     * @param int $adminId
     * @param int $userId
     * @return void
     */
    public function softDeleteUser(int $adminId, int $userId): void // Delete
    {
        $stmt1 = $this->db->prepare("UPDATE user__admin SET active = 0 WHERE id = ?");
        if (!($stmt1)) {
            return;
        }
        $stmt1->bind_param("i", $adminId);
        $stmt1->execute();

        $stmt2 = $this->db->prepare("UPDATE user__org SET active = 0 WHERE user_id = ?");
        if (!($stmt2)) {
            return;
        }
        $stmt2->bind_param("i", $userId);
        $stmt2->execute();

        $stmt3 = $this->db->prepare("UPDATE user__school SET active = 0 WHERE user_id = ?");
        if (!($stmt3)) {
            return;
        }
        $stmt3->bind_param("i", $userId);
        $stmt3->execute();
    }

    /**
     * @param string $email
     * @return array<int|string, mixed>|int|null
     */
    public function getLdapUserByEmail(string $email): null|array|int // Add
    {
        $ds = ldap_connect(LDAPDS);
        if (!$ds) {
            return null;
        }
        ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_bind($ds, LDAPRDN, LDAPPASS);

        $search = ldap_search($ds, "dc=tum,dc=de", "imemailadressen=$email");
        if (!$search || is_array($search)) {
            return ['error' => 'search_query'];
        }
        $entries = ldap_get_entries($ds, $search);
        if (!$entries || !isset($entries[0])) {
            return null;
        }
        return ldap_count_entries($ds, $search) === 1 ? $entries[0] : null;
    }

    /**
     * @param string $lrz
     * @return bool
     */
    public function userExistsInAdmin(string $lrz): bool // Add
    {
        $stmt = $this->db->prepare("SELECT a.id FROM user u JOIN user__admin a ON u.id=a.user_id WHERE a.active AND u.username=?");
        if (!$stmt) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }
        $stmt->bind_param("s", $lrz);
        $stmt->execute();
        $result = $stmt->get_result();
        if (!($result instanceof mysqli_result)) {
            return false;
        }
        return $stmt->num_rows > 0;
    }

    /**
     * @param string $username
     * @return int
     */
    public function getAdminIdByUsername(string $username): int // Add
    {
        $stmt = $this->db->prepare("SELECT a.id FROM user u JOIN user__admin a ON u.id=a.user_id WHERE u.username=?");
        if (!$stmt) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $row = $stmt->get_result();
        if (!($row instanceof mysqli_result)) {
            return 0;
        }
        $result =  $row->fetch_assoc();
        return (int)($result['id'] ?? 0);
    }

    /**
     * @param array<string, array<string,string|int>>  $req
     * @param array<int|string, array<int|string,mixed>|mixed> $user
     * @return void
     */
    public function insertOrUpdateUserAdmin(array $req, array $user): void
    {
        $db = $this->db;
        $userId = validate_ldap_user($req['post']['contact_mail']);

        $org = $req['post']['org'];
        $optOrg = ($req['post']['opt_org'] != 0 && $req['post']['opt_org'] != $org) ? $req['post']['opt_org'] : 0;

        // ORG
        $db->execute_query("UPDATE user__org SET active = 0 WHERE user_id = ?", [$userId]);
        $db->execute_query("INSERT INTO user__org (user_id, org, main) VALUES (?, ?, 1)", [$userId, $optOrg]);

        if (!empty($req['post']['add_org'])) {
            $db->execute_query("INSERT INTO user__org (user_id, org) VALUES (?, ?)", [$userId, $req['post']['add_org']]);
        }

        // Schools
        if (!empty($req['post']['schools'])) {
            $placeholders = [];
            $params = [];

            foreach ($req['post']['schools'] as $schoolID) {


                $placeholders[] = "(?, ?, ?)";
                $params[] = 1; // active
                $params[] = $userId;
                $params[] = (int)$schoolID;
            }

            if ($placeholders) {
                $sql = "INSERT INTO user__school (active, user_id, school_id) VALUES " . implode(', ', $placeholders);
                $db->execute_query($sql, $params);
            }

        }

        // Rights
        $rights = implode(',', $req['post']['requserright'] ? (array)$req['post']['requserright'] : []);
        $study = implode(',', $req['post']['study_responsible'] ? (array)$req['post']['study_responsible'] : []);
        $rightUntil = !empty($req['post']['right_until']) && ($date = valid_date((string)$req['post']['right_until'])) instanceof DateTime ? $date->format('Y-m-d') : null;
        $data = $db->execute_query("SELECT id, active FROM user__admin WHERE user_id = ?", [$userId]);
        if (!($data instanceof mysqli_result)) {
            return;
        }
        $check = $data->fetch_assoc();

        if ($check) {
            /** @noinspection SqlWithoutWhere */
            $sql = "UPDATE user__admin SET active = 1, comment = ?, user_type = ?, opt_org = ?";
            $params = [$req['post']['comment'], $req['post']['new_user_type'], $optOrg];

            if ($rightUntil !== null) {
                $sql .= ", right_until = ?";
                $params[] = $rightUntil;
            }
            if ($user['user_type'] > 4) {
                $sql .= ", rights = ?, study_responsible = ?";
                $params[] = $rights;
                $params[] = $study;
            }

            $sql .= " WHERE user_id = ?";
            $params[] = $userId;

            $db->execute_query($sql, $params);
        } else {
            $fields = ["user_id", "active", "comment", "user_type", "opt_org"];
            $values = [$userId, 1, $req['post']['comment'], $req['post']['new_user_type'], $optOrg];

            $placeholders = ["?", "?", "?", "?", "?"];

            if ($user['user_type'] > 4) {
                $fields[] = "rights";
                $fields[] = "study_responsible";
                $placeholders[] = "?";
                $placeholders[] = "?";
                $values[] = $rights;
                $values[] = $study;
            }
            if ($rightUntil !== null) {
                $fields[] = "right_until";
                $placeholders[] = "?";
                $values[] = $rightUntil;
            }

            /** @noinspection SqlInsertValues */
            $db->execute_query(
                "INSERT INTO user__admin (" . implode(", ", $fields) . ") VALUES (" . implode(", ", $placeholders) . ")",
                $values
            );
        }
    }

    /**
     * @param array<string, array<string,string|int>> $req
     * @return void
     */
    public function updateUserContactInfo(array $req): void
    {
        $stmt = $this->db->prepare("UPDATE user SET contact_name=?, contact_mail=?, contact_phone=? WHERE username=?");
        if (!$stmt) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }
        $stmt->bind_param(
            "ssss",
            $req['post']['name'],
            $req['post']['contact_mail'],
            $req['post']['phone'],
            $req['post']['lrz']
        );
        $stmt->execute();
    }

    /**
     * @param int $id
     * @param string $restrict_userlist
     * @return array<int|string, mixed>|null
     */
    public function getUserAdminWithDetails(int $id, string $restrict_userlist = ''): ?array
    {
        $query = "SELECT a.id as id,
                    u.username as username,
                    u.firstname as firstname,
                    u.lastname as lastname,
                    u.id as userid,
                    a.user_type as user_type,
                    a.rights as rights,
                    a.study_responsible as study_responsible,
                    u.contact_name as contact_name,
                    a.opt_org as opt_org,
                    a.comment as comment,
                    a.right_until,
                    u.contact_mail as contact_mail,
                    u.contact_phone as contact_phone
                FROM user__admin a
                JOIN user u ON a.user_id=u.id
                WHERE a.id=? AND a.active" . $restrict_userlist;

        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if (!($result instanceof mysqli_result)) {
            return null;
        }
        $result = $result->num_rows === 1 ? $result->fetch_assoc() : null;
        if (!$result) {
            return null;
        }
        return $result;
    }

    /**
     * @param int $userId
     * @return array<int|string, mixed>|null
     */
    public function getMainOrgForUser(int $userId): ?array
    {
        $query = "SELECT org FROM user__org WHERE user_id=? AND active AND main";
        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        if (!($result instanceof mysqli_result)) {
            return null;
        }
        $data = $result->fetch_assoc();
        if (!$data) {
            return null;
        }
        return $data;
    }

    /**
     * @param int $userId
     * @return list<array<string, float|int|string|null>>
     */
    public function getAdditionalOrgsForUser(int $userId): array
    {
        $query = "SELECT id, org FROM user__org WHERE user_id=? AND active AND !main";
        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }
        $stmt->bind_param("i", $userId);
        $stmt->execute();

        $result = $stmt->get_result();
        if (!($result instanceof mysqli_result)) {
            return [];
        }
        $orgs = [];
        while ($org = $result->fetch_assoc()) {
            $orgs[] = $org;
        }

        return $orgs;
    }

    /**
     * @param string $username
     * @return array<int|string, string>
     */
    public function getUserEmailsFromLdap(string $username): array
    {
        $user_mails = [];

        $ldaprdn = LDAPRDN;
        $ldappass = LDAPPASS;
        $ds = ldap_connect(LDAPDS);

        if ($ds) {
            ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);
            $ldapbind = ldap_bind($ds, $ldaprdn, $ldappass);

            if ($ldapbind) {
                $result = ldap_search($ds, "dc=tum,dc=de", "imemailadressen=" . $username . "@mytum.de");
                if ($result && !is_array($result)) {
                    $info = ldap_get_entries($ds, $result);

                    if ($info && isset($info[0]['imemailadressen'])) {
                        foreach ($info[0]['imemailadressen'] as $email) {
                            if (is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                                $user_mails[$email] = $email;
                            }
                        }
                    }
                }
            }
            ldap_close($ds);
        }

        return $user_mails;
    }

    /**
     * @param int $userId
     * @return list<float|int|string|null>
     */
    public function getAssignedSchoolsForUser(int $userId): array
    {
        $assigned_schools = [];
        $query = "SELECT school_id FROM user__school WHERE user_id=? AND active";
        $stmt = $this->db->prepare($query);
        if (!($stmt)) {
            return [];
        }
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        if (!($result instanceof mysqli_result)) {
            return [];
        }
        while ($school = $result->fetch_assoc()) {
            $assigned_schools[] = $school['school_id'];
        }

        return $assigned_schools;
    }

    /**
     * @param int $userId
     * @param int $oldOrgId
     * @param int $newOrgId
     * @return bool
     */
    public function updateMainOrg(int $userId, int $oldOrgId, int $newOrgId): bool
    {
        $query = "UPDATE user__org SET org=? WHERE org=? AND user_id=? AND active AND main";
        $stmt = $this->db->prepare($query);
        if (!($stmt)) {
            return false;
        }
        $stmt->bind_param("iii", $newOrgId, $oldOrgId, $userId);
        return $stmt->execute();
    }

    /**
     * @param int $orgId
     * @param int $userId
     * @param int $newOrgId
     * @return bool
     */
    public function updateAdditionalOrg(int $orgId, int $userId, int $newOrgId): bool
    {
        $query = "UPDATE user__org SET org=? WHERE id=? AND user_id=? AND active";
        $stmt = $this->db->prepare($query);
        if (!($stmt)) {
            return false;
        }
        $stmt->bind_param("iii", $newOrgId, $orgId, $userId);
        return $stmt->execute();
    }

    /**
     * @param int $orgId
     * @param int $userId
     * @return bool
     */
    public function deactivateAdditionalOrg(int $orgId, int $userId): bool
    {
        $query = "UPDATE user__org SET active=0 WHERE id=? AND user_id=? AND active";
        $stmt = $this->db->prepare($query);
        if (!($stmt)) {
            return false;
        }
        $stmt->bind_param("ii", $orgId, $userId);
        return $stmt->execute();
    }

    /**
     * @param int $userId
     * @param int $orgId
     * @return bool
     */
    public function addNewOrgForUser(int $userId, int $orgId): bool
    {
        $query = "INSERT INTO user__org (org, user_id) VALUES (?, ?)";
        $stmt = $this->db->prepare($query);
        if (!($stmt)) {
            return false;
        }
        $stmt->bind_param("ii", $orgId, $userId);
        return $stmt->execute();
    }

    /**
     * @param int $userId
     * @param list<float|int|string|null>  $currentSchools
     * @param list<int|string> $newSchools
     * @return bool
     */
    public function updateSchoolAssignments(int $userId, array $currentSchools, array $newSchools): bool
    {

        $schoolsToDeactivate = [];
        $schoolsToAdd = $newSchools;
        if (!empty($currentSchools)) {
            $schoolsToDeactivate = array_diff($currentSchools, $newSchools);
            $schoolsToAdd = array_diff($newSchools, $currentSchools);
        }


        if (!empty($schoolsToDeactivate)) {
            $placeholders = implode(',', array_fill(0, count($schoolsToDeactivate), '?'));
            $params = array_merge([$userId], array_values($schoolsToDeactivate));

            $deactivateQuery = "UPDATE user__school SET active = 0 WHERE user_id = ? AND school_id IN ($placeholders)";
            if (!$this->db->execute_query($deactivateQuery, $params)) {
                return false;
            }



        }


        if (!empty($schoolsToAdd)) {

            $values = [];
            $params = [];
            foreach ($schoolsToAdd as $schoolId) {
                $values[] = '(?, ?, ?)';
                $params[] = 1;         // active
                $params[] = $userId;
                $params[] = $schoolId;
            }

            $insertQuery = "INSERT IGNORE INTO user__school (active, user_id, school_id) VALUES " . implode(', ', $values);

            if (!$this->db->execute_query($insertQuery, $params)) {
                return false;
            }

        }

        return true;
    }

    /**
     * @param int $userId
     * @return bool
     */
    public function deactivateAllSchoolsForUser(int $userId): bool
    {
        $query = "UPDATE user__school SET active=0 WHERE user_id=?";
        $stmt = $this->db->prepare($query);
        if (!($stmt)) {
            return false;
        }
        $stmt->bind_param("i", $userId);
        return $stmt->execute();
    }

    /**
     * @param int $adminId
     * @param string $comment
     * @param int $optOrg
     * @param string|null $rightUntil
     * @param float $userType
     * @param string $rights
     * @param string $studyResponsible
     * @param int $currentUserType
     * @return bool
     */
    public function updateUserAdmin(int $adminId, string $comment, int $optOrg, ?string $rightUntil, float $userType, string $rights, string $studyResponsible, int $currentUserType): bool
    {
        $rightUntilValue = $rightUntil ? "'$rightUntil'" : "NULL";

        $rightsStr = $currentUserType > 4 ? ", rights='$rights'" : "";
        $studyStr = $currentUserType > 4 ? ", study_responsible='$studyResponsible'" : "";

        /** @noinspection SqlWithoutWhere */
        $query = "UPDATE user__admin SET 
                 comment=?, 
                 opt_org=?, 
                 right_until=$rightUntilValue, 
                 user_type=? 
                 $rightsStr 
                 $studyStr 
                 WHERE id=?";

        $stmt = $this->db->prepare($query);
        if (!($stmt)) {
            return false;
        }
        $stmt->bind_param("sids", $comment, $optOrg, $userType, $adminId);
        return $stmt->execute();
    }

    /**
     * @param int $userId
     * @param string $contactName
     * @param string $contactMail
     * @param string|null $contactPhone
     * @return bool
     */
    public function updateUserContact(int $userId, string $contactName, string $contactMail, ?string $contactPhone): bool
    {
        $query = "UPDATE user SET 
                 contact_name=?, 
                 contact_mail=?, 
                 contact_phone=? 
                 WHERE id=?";

        $stmt = $this->db->prepare($query);
        if (!($stmt)) {
            return false;
        }
        $stmt->bind_param("sssi", $contactName, $contactMail, $contactPhone, $userId);
        return $stmt->execute();
    }

    /**
     * @return int
     */
    public function getActiveUsersCount(): int
    {
        $count_query = "
            SELECT COUNT(DISTINCT u.id) AS total
            FROM user u
            LEFT JOIN user__admin a ON a.user_id = u.id AND a.active = 1
            LEFT JOIN user__org o ON o.user_id = u.id AND o.active = 1
            LEFT JOIN lehrstuhl l ON l.id = o.org
            LEFT JOIN department d ON d.id = l.department
            LEFT JOIN school_mgmt sm ON sm.id = d.school_id
            WHERE u.user_type > 1
        ";
        $count_result = $this->db->execute_query($count_query);
        $count_row = $count_result->fetch_assoc();
        $user_count = (int)($count_row['total'] ?? 0);

        return $user_count;
    }

    /**
     * @param int|null $limit
     * @param int|null $offset
     * @return array{
     *     users: list<array<string, mixed>>,
     *     user_count: int
     * }
     */
    public function getActiveUserslList(?int $limit = null, ?int $offset = null): array
    {
        $params = [];
        $query = "SELECT 
                    u.id,
                    u.firstname, 
                    u.lastname, 
                    u.last_active, 
                    a.user_type, 
                    a.rights, 
                    a.study_responsible, 
                    GROUP_CONCAT(DISTINCT o.org SEPARATOR ',') AS orgs,
                    GROUP_CONCAT(DISTINCT sm.id SEPARATOR ',') AS school_ids
                FROM user u
                LEFT JOIN user__admin a ON a.user_id = u.id AND a.active = 1
                LEFT JOIN user__org o ON o.user_id = u.id AND o.active = 1
                
                -- Join to get school_ids indirectly
                LEFT JOIN lehrstuhl l ON l.id = o.org
                LEFT JOIN department d ON d.id = l.department
                LEFT JOIN school_mgmt sm ON sm.id = d.school_id
                WHERE u.user_type > 1 
                GROUP BY 
                    u.id, a.id, u.firstname, u.lastname, u.last_active, u.user_type, a.rights, a.study_responsible
";

        if ($limit !== null) {
            $query .= " LIMIT ? OFFSET ?";
            $params[] = (int)$limit;
            $params[] = (int)($offset ?? 0);
        }

        $result = $this->db->execute_query($query, $params);

        $users = [];
        if (!($result instanceof mysqli_result)) {
            return [];
        }
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }

        return $users;
    }

    /**
     * @return array<int|string, scalar|null>
     */
    public function getSchoolsList(): array
    {
        $query = "SELECT id, name FROM school_mgmt WHERE active";
        $result = $this->db->execute_query($query);
        $schools = [];
        if (!($result instanceof mysqli_result)) {
            return [];
        }
        while ($row = $result->fetch_assoc()) {
            $schools[$row['id']] = $row['name'];
        }
        return $schools;
    }

    /**
     * @return array<int|string, string>
     */

    public function getChairsList(): array
    {
        $query = "SELECT id, name FROM lehrstuhl WHERE active ";
        $stmt = $this->db->prepare($query);
        if (!$stmt) {
            $_SESSION['error'] = vars('database_error');
            error_log("Prepare failed: " . $this->db->error);
            redirect($this->url_lang);
            exit();
        }
        $stmt->execute();
        $result = $stmt->get_result();
        if (!($result instanceof mysqli_result)) {
            return [];
        }
        $chairs = [];
        while ($row = $result->fetch_assoc()) {
            $chairs[$row['id']] =
                htmlspecialchars_decode((string) $row['name'])
            ;
        }
        return $chairs;
    }



}
