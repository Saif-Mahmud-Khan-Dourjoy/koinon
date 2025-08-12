<?php

global $config;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

if (!defined('koinon_cms')) {
    die('no access!');
}

require_once('functions.forms.php');
$fileviewer_js = '';

/* CHECK MAILADDRESS */
function valid_email($email)
{
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/* GETTING USER TYPE DESCR */
function user_type($type): string
{
    return match ($type) {
        6 => vars('superadmin'),
        5 => vars('admin'),
        4 => vars('verwaltung'),
        2 => vars('mitarbeiter'),
        1 => vars('student'),
        default => vars('gast'),
    };
}


/* HANDLING THE REDIRECT PROCEDURE */
function redirect($location): void
{
    @header("Location:" . $location);
    die();
}

/* GENERATE RANDOM CODE */
function gen_code($length): string
{
    $length = (int)$length;
    $code = bin2hex(openssl_random_pseudo_bytes($length));
    return substr($code, 0, $length);
}

/**
 * @param string $value
 * @return DateTime|false
 */
function valid_date(string $value): DateTime|bool
{
    try {
        $date = DateTime::createFromFormat('d.m.Y', $value);
    } catch (Exception) {
        $date = false;
    }
    return $date;
}

function valid_date_time($value): DateTime|bool
{
    try {
        $date = DateTime::createFromFormat('d.m.Y H:i', $value);
    } catch (Exception) {
        $date = false;
    }
    return $date;
}


function db_datetime(?string $value): ?DateTime
{
    if (!$value) {
        return null;
    }
    try {
        $date_time = DateTime::createFromFormat('Y-m-d H:i:s', $value);
    } catch (Exception) {
        return null;
    }
    return $date_time ?: null;
}

function db_date(?string $value): ?DateTime
{
    if (!$value) {
        return null;
    }
    try {
        $date_time = DateTime::createFromFormat('Y-m-d', $value);
    } catch (Exception) {
        return null;
    }
    return $date_time ?: null;
}

/**
 * @param string[]|int[]|bool[] $value
 * @return string
 */
function query_parameters(array $value): string
{
    return join(",", array_fill(0, count($value), "?"));
}

/**
 * can be removed with php84
 * @template T
 * @param T[] $array
 * @param callable(T): bool $predicate
 * @return T|null
 */
function array_find(array $array, callable $predicate): mixed
{
    foreach ($array as $item) {
        if ($predicate($item)) {
            return $item;
        }
    }
    return null;
}

function get_data_by_matriculation($mat)
{
    global $db;

    $ldaprdn = LDAPRDN;
    $ldappass = LDAPPASS;
    $ds = ldap_connect(LDAPDS)
    or die("Keine Verbindung zum LDAP server möglich.");

    ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);
    $student_found = [];
    $ldapbind = ldap_bind($ds, $ldaprdn, $ldappass);
    if ($ldapbind) {
        $result = ldap_search($ds, "dc=tum,dc=de", "immatrikelnr=0" . (int)$mat) or die("Error in search query");
        $info = ldap_get_entries($ds, $result) or die("Error while getting entries");
        if (ldap_count_entries($ds, $result) == 1) {
            $student_found['matrikel'] = $db->escape_string($info[0]['immatrikelnr'][0]);
            $student_found['firstname'] = $db->escape_string($info[0]['imvorname'][0]);
            $student_found['lastname'] = $db->escape_string($info[0]['sn'][0]);
            $student_found['contact_name'] = $db->escape_string($info[0]['imanzeigename'][0]);
            $student_found['mail'] = $db->escape_string($info[0]['imemailadressen'][0]);
            $student_found['studies'] = $info[0]['imedupersonfeaturesofstudy'];
        }
    }
    ldap_close($ds);

    return is_array($student_found) ? $student_found : false;
}

function get_data_by_matriculation_with_study_check($mat)
{
    global $db;

    $ldaprdn = LDAPRDN;
    $ldappass = LDAPPASS;
    $ds = ldap_connect(LDAPDS) or die("Keine Verbindung zum LDAP server möglich.");

    ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);
    $student_found = [];
    $ldapbind = ldap_bind($ds, $ldaprdn, $ldappass);

    if ($ldapbind) {
        $result = ldap_search($ds, "dc=tum,dc=de", "immatrikelnr=0" . (int)$mat) or die("Error in search query");
        $info = ldap_get_entries($ds, $result) or die("Error while getting entries");

        if (ldap_count_entries($ds, $result) == 0) {
            $_SESSION['error'] = "Matriculation number not found in the system.";
            ldap_close($ds);
            return false;
        }

        if (ldap_count_entries($ds, $result) == 1) {
            $student_found['matrikel'] = $db->escape_string($info[0]['immatrikelnr'][0]);
            $student_found['firstname'] = $db->escape_string($info[0]['imvorname'][0]);
            $student_found['lastname'] = $db->escape_string($info[0]['sn'][0]);
            $student_found['contact_name'] = $db->escape_string($info[0]['imanzeigename'][0]);
            $student_found['mail'] = $db->escape_string($info[0]['imemailadressen'][0]);

            if (isset($info[0]['imedupersonfeaturesofstudy'])) {
                $student_found['studies'] = $info[0]['imedupersonfeaturesofstudy'];
            } else {
                $affiliation = $info[0]['imaffiliationprim'][0] ?? 'unknown role';

                $_SESSION['error'] = "You do not have a valid study course. Your current affiliation is: " . $affiliation;

                ldap_close($ds);
                return false;
            }
        }
    }

    ldap_close($ds);

    return !empty($student_found) ? $student_found : false;
}

function validate_ldap_user($userid, $idtype = 'mail')
{
    global $db;

    $ldaprdn = LDAPRDN;
    $ldappass = LDAPPASS;
    $ds = ldap_connect(LDAPDS) or die("Keine Verbindung zum LDAP server möglich.");
    ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);

    $ldapbind = ldap_bind($ds, $ldaprdn, $ldappass);
    if ($ldapbind) {
        if ($idtype == 'matrikel') {
            $result = ldap_search($ds, "dc=tum,dc=de", "immatrikelnr=0" . (int)$userid) or die("Error in search query");
        } else {
            $result = ldap_search($ds, "dc=tum,dc=de", "imemailadressen=" . $userid) or die("Error in search query");
        }

        $info = ldap_get_entries($ds, $result) or die("Error while getting entries");
        if (ldap_count_entries($ds, $result) != 1) {
            return false;
        } else {
            $searchUserID = 0;
            $statement = $db->prepare("SELECT id FROM user WHERE username=?");
            $statement->bind_param('s', $info[0]['uid'][0]);
            $statement->execute();
            $statement->bind_result($searchUserID);
            $statement->fetch();
            $statement->close();
            if ((int)$searchUserID == 0) {
                $statement = $db->prepare("INSERT IGNORE INTO user SET username=?, firstname=?, lastname=?, matrikel=?, contact_name=?, contact_mail=?");
                $statement->bind_param('sssiss', $info[0]['uid'][0], $info[0]['imvorname'][0], $info[0]['sn'][0], $info[0]['immatrikelnr'][0], $info[0]['imanzeigename'][0], $info[0]['imemailadressen'][0]);
                $statement->execute();
                $searchUserID = $db->insert_id;
            } else {
                $statement = $db->prepare("UPDATE user SET firstname=?, lastname=?, matrikel=?, contact_name=?, contact_mail=? WHERE username=?");
                $statement->bind_param('ssisss', $info[0]['imvorname'][0], $info[0]['sn'][0], $info[0]['immatrikelnr'][0], $info[0]['imanzeigename'][0], $info[0]['imemailadressen'][0], $info[0]['uid'][0]);
                $statement->execute();
            }
            $statement->close();
            ldap_close($ds);
            return $searchUserID;
        }
    } else {
        return false;
    }
}

function get_tum_id($mailadress)
{
    if (!valid_email($mailadress)) {
        return false;
    } else {
        $ldaprdn = LDAPRDN;
        $ldappass = LDAPPASS;
        $ds = ldap_connect(LDAPDS) or die("Keine Verbindung zum LDAP server möglich.");
        ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);

        $ldapbind = ldap_bind($ds, $ldaprdn, $ldappass);
        if ($ldapbind) {
            $result = ldap_search($ds, "dc=tum,dc=de", "imemailadressen=" . $mailadress) or die("Error in search query");
            $info = ldap_get_entries($ds, $result) or die("Error while getting entries");
            if (ldap_count_entries($ds, $result) != 1) {
                return false;
            } else {
                return $info[0]['uid'][0];
            }
        } else {
            return false;
        }
    }
}

/**
 * @param $mailadress
 * @return array|false|void
 */
function get_all_tum_mail($mailadress)
{
    // example
    //$mailadress = go46tum@mytum.de
    //return ['go46tum@mytum.de',' example.superadmin@tum.de',' exampleverwalter@mytum.de', examplesuperadmin@mytum.de']
    if (!valid_email($mailadress)) {
        return false;
    } else {
        $ldaprdn = LDAPRDN;
        $ldappass = LDAPPASS;
        $ds = ldap_connect(LDAPDS) or die("Keine Verbindung zum LDAP server möglich.");
        ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);

        $ldapbind = ldap_bind($ds, $ldaprdn, $ldappass);
        if ($ldapbind) {
            $result = ldap_search($ds, "dc=tum,dc=de", "imemailadressen=" . $mailadress) or die("Error in search query");
            $info = ldap_get_entries($ds, $result) or die("Error while getting entries");
            if (ldap_count_entries($ds, $result) != 1) {
                return [];
            } else {
                return array_slice($info[0]['imemailadressen'], 1);
            }
        } else {
            return [];
        }
    }
}

/**
 * @param $mailadress
 * @return array|false|void
 */
function get_tum_credentials($mailadress)
{
    global $db;

    if (!valid_email($mailadress)) {
        return false;
    } else {
        $ldaprdn = LDAPRDN;
        $ldappass = LDAPPASS;
        $ds = ldap_connect(LDAPDS) or die("Keine Verbindung zum LDAP server möglich.");
        ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);
        $userarray = [];

        $ldapbind = ldap_bind($ds, $ldaprdn, $ldappass);
        if ($ldapbind) {
            $result = ldap_search($ds, "dc=tum,dc=de", "imemailadressen=" . $mailadress) or die("Error in search query");
            $info = ldap_get_entries($ds, $result) or die("Error while getting entries");
            if (ldap_count_entries($ds, $result) != 1) {
                return false;
            } else {
                $userarray['id'] = $info[0]['uid'][0];
                $userarray['lastname'] = $db->real_escape_string($info[0]['sn'][0]);
                $userarray['firstname'] = $db->real_escape_string($info[0]['imvorname'][0]);
                $userarray['contact_name'] = $db->real_escape_string($info[0]['imanzeigename'][0]);
                $userarray['mail'] = $info[0]['imhauptemail'][0];
                $userarray['title'] = $info[0]['imtitelanrede'][0] ?? '';

                $searchUserID = 0;

                $statement = $db->prepare("SELECT id FROM user WHERE username=?");
                $statement->bind_param('s', $info[0]['uid'][0]);
                $statement->execute();
                $statement->bind_result($searchUserID);
                $statement->fetch();
                $statement->close();
                if ((int)$searchUserID == 0) {
                    $statement = $db->prepare("INSERT IGNORE INTO user SET username=?, firstname=?, lastname=?, matrikel=?, contact_name=?, contact_mail=?");
                    $statement->bind_param('sssiss', $userarray['id'], $userarray['firstname'], $userarray['lastname'], $info[0]['immatrikelnr'][0], $userarray['contact_name'], $info[0]['imhauptemail'][0]);
                    $statement->execute();
                    $searchUserID = $db->insert_id;
                } else {
                    $statement = $db->prepare("UPDATE user SET firstname=?, lastname=?, matrikel=?, contact_name=?, contact_mail=? WHERE username=?");
                    $statement->bind_param('ssisss', $userarray['firstname'], $userarray['lastname'], $info[0]['immatrikelnr'][0], $userarray['contact_name'], $info[0]['imhauptemail'][0], $userarray['id']);
                    $statement->execute();
                }
                $statement->close();

                return $userarray;
            }
        } else {
            return false;
        }
    }
}


function check_file_upload($myFile, $allowed_filetype = 'pdf'): bool
{
    global $config;
    if (!isset($myFile)) {
        return false;
    } else {
        $temp = explode(".", (string)$myFile["name"]);
        $extension = strtolower(end($temp));
        if (in_array($myFile["type"], $config['mime_' . $allowed_filetype])
            and ($myFile["size"] <= $config['max_filesize'])
            and in_array($extension, $config['allowed_extensions'])
        ) {
            return true;
        } else {
            return false;
        }
    }
}

# MODIFY DateTime::Modify to return correct EndOfMonth
function modify_date_regulations($date, $amount, $type, $sign = '+'): DateTime
{
    if (is_string($date)) {
        $date = new DateTime($date);
    } else {
        $date = clone $date;
    }
    // We extract the day of the month as $start_day
    $start_day = $date->format('j');

    // We add 1 month to the given date
    $date->modify("{$sign}{$amount} $type");
    // We extract the day of the month again so we can compare
    $end_day = $date->format('j');

    // special case where the origin month has more days than the target month,
    // e.g. March 31 + 1m -> May 1, March 31 - 1m -> March 3
    if ($start_day != $end_day and $type == 'month') {
        // The day of the month isn't the same anymore, so we correct the date
        $date->modify('last day of last month');
    }
    return $date;
}


function clean_string($string): array|string|null
{
    $string = str_replace(' ', '-', $string); // Replaces all spaces with hyphens.

    return preg_replace('/[^A-Za-z0-9\-]/', '', $string); // Removes special chars.
}

function valid_grade(string $grade_str): bool|array
{
    $grade_array = count(explode(',', $grade_str)) == 2 ? explode(',', $grade_str) : explode('.', $grade_str);
    $decimals_allowed = [0, 3, 7];
    if (count($grade_array) != 2 || $grade_array[0] > 5 || strlen($grade_array[1]) > 1 || $grade_array[0] < 1 || !in_array($grade_array[1], $decimals_allowed)) {
        return false;
    }
    return $grade_array;
}

// username is something like ga11bab
function getFullNameByUsername($username)
{
    global $db;
    if (!empty($username)) {
        $sql = "SELECT CONCAT(lastname, ', ', firstname) AS name FROM user WHERE username = ?";
        $query = $db->execute_query($sql, [$username]);
        $row = $query->fetch_assoc();
        return $row['name'] ?? $username;
    } else {
        return '';
    }
}


// userID is something like 123
function getFullNameByUserId($userId)
{
    global $db;
    if ($userId) {
        $sql = "SELECT CONCAT(lastname, ', ', firstname) AS name FROM user WHERE id = ?";
        $query = $db->execute_query($sql, [$userId]);
        $row = $query->fetch_assoc();
        return $row['name'] ?? $userId;
    } else {
        return '';
    }
}


function getConfirmationPopup($confirmText, $confirmButtonText, $cancelButtonText, $confirmButtonIcon = '')
{
    $global_delete_confirmation['js'] = "<script>document.addEventListener('DOMContentLoaded', function() {
      var deleteButtons = document.querySelectorAll('.delete-btn');
      deleteButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
          e.preventDefault();
          var href = button.getAttribute('data-href');
          var confirmDelete = document.querySelector('#confirmDelete');
          confirmDelete.setAttribute('href', href);
          var confirmDeleteModal = document.querySelector('#confirmationPopup');
          confirmDeleteModal.style.display = 'block';
        });
      });
      var cancelDelete = document.querySelector('#cancelDelete');
      cancelDelete.addEventListener('click', function() {
          var confirmDeleteModal = document.querySelector('#confirmationPopup');
          confirmDeleteModal.style.display = 'none';
      });
    });</script>";


    $global_delete_confirmation['html'] = '<div id="confirmationPopup" style="display: none;">
        <div class="deletePopupWidth">
            <p>' . $confirmText . '</p>
            <a href="#" class="btn btn-danger" id="confirmDelete">' . $confirmButtonIcon . $confirmButtonText . '</a>
            <div id="cancelDelete" class="btn btn-secondary">' . $cancelButtonText . '</div>
        </div>
    </div>';

    return $global_delete_confirmation;
}

function isUserSupervisor(): bool
{
    global $db, $userdata;
    $userId = $userdata['id'];
    // Prepare the SQL statement
    $sql = "SELECT COUNT(*) as count FROM time_tracking_contracts WHERE responsible_person_user_id = ? OR responsible_person_user_id_2 = ?";
    $query = $db->execute_query($sql, [$userId, $userId]);

    $count = $query->fetch_assoc();

    return $count['count'] > 0;
}
//get external dozent from lehrauftraege dozent table, on success dozent data, on failure false
function isUserExternalDozent(string $tum_username): array|null|false
{
    global $db;
    // Prepare the SQL statement
    $query = $db->execute_query("SELECT * FROM lehrauftraege__dozent__new WHERE tum_username = ?", [$tum_username]);
    return $query->fetch_assoc();
}

// below userid is the tum id
function getEmailByTUMuserId($userId)
{
    global $db;
    if ($userId) {
        $sql = "SELECT contact_mail AS email FROM user WHERE username = ?";
        $query = $db->execute_query($sql, [$userId]);
        $row = $query->fetch_assoc();
        return $row['email'] ?? $userId;
    } else {
        return '';
    }
}


function checkLehrVerwaltungIsActive()
{
    global $db, $request, $userdata;

    $lehreverwaltung_module_list = [
        'awards',
        'codeofconduct',
        'drittmittel',
        'kennzahlen',
        'rights',
        'masterbi',
        'praktikum',
        'rotationlists'
    ];

    $sql = "SELECT s.id
        FROM school_mgmt as s
        JOIN department as d on d.school_id = s.id
        JOIN lehrstuhl as l on l.department = d.id
        JOIN user__org as uo ON uo.org = l.id
        WHERE uo.last_used = 1 AND uo.user_id = ?";

    $user_school_req = $db->execute_query($sql, [$userdata['id']])->fetch_assoc();

    if ($user_school_req) {
        $user_school = $user_school_req['id'];

        $module_placeholders = implode(',', array_fill(0, count($lehreverwaltung_module_list), '?'));
        $sql = "
            SELECT COUNT(*) as is_active 
            FROM config__school_menu 
            WHERE menu_id IN (
                SELECT id 
                FROM config__menu 
                WHERE module IN ($module_placeholders) 
            ) AND active AND school_id = ?";

        $params = array_merge($lehreverwaltung_module_list, [$user_school]);

        // $result = $db->query("select count(*) as is_active from config__menu where module IN ('".implode("','", $lehreverwaltung_module_list)."') AND active");
        $result = $db->execute_query($sql, $params);


        return $result->fetch_assoc()['is_active'];
    } else {
        return false;
    }
}

function checkKennzahlenSetLehrstuhl(): bool
{
    global $db, $userdata;

    // Fetch the user's organization ID
    $user_org_query = "
        SELECT l.id
        FROM lehrstuhl l
        JOIN user__org uo ON uo.org = l.id
        WHERE uo.last_used = 1 AND uo.user_id = ?
    ";

    $stmt = $db->prepare($user_org_query);
    $stmt->bind_param('i', $userdata['id']);
    $stmt->execute();
    $user_org_result = $stmt->get_result();

    while ($result = $user_org_result->fetch_assoc()) {
        $user_org[] = $result;
    }
    if (!$user_org) {
        // If no organization is found for the user
        return false;
    }
    $result = array_filter($user_org, function ($item) {
        global $userdata;
        return isset($item['id']) && $item['id'] === $userdata['org'];
    });

    if (!$result) {
        // If no organization is found for the user
        return false;
    }

    // Check if the organization has kennzahlen_req = 1
    $query = "
        SELECT COUNT(*) AS has_kennzahlen
        FROM lehrstuhl
        WHERE id = ? AND kennzahlen_req = 1
    ";

    $stmt = $db->prepare($query);
    $stmt->bind_param('i', $userdata['org']);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    // Return true if kennzahlen_req is 1, otherwise false
    return $row['has_kennzahlen'] > 0;
}

function format_date($date, $format = 'd.m.Y')
{
    return date($format, strtotime((string)$date));
}


function getHolidays($year, $region): false|array
{
    global $db;
    $sql = "select * from feiertage where YEAR(datum) = ? and land = ?";
    $params = [$year, $region];
    $conf_query = $db->execute_query($sql, $params);
    if (!$conf_query) {
        return false;
    }
    $holidays = [];
    while ($holiday = $conf_query->fetch_assoc()) {
        $holidays[$holiday['datum']] = $holiday['feiertag'];
    }

    return $holidays;
}

/*
function getHolidays($year, $region): array
{
    $public_holiday_api_url = "https://feiertage-api.de/api/?jahr={$year}&nur_land={$region}";
    $response = file_get_contents($public_holiday_api_url);

    $data = json_decode($response, true);
    $holidays = [];

    foreach ($data as $holiday => $info) {
        $holidays[$info['datum']] = $holiday;
    }

    return $holidays;
}*/


function adjust_thesis_date_to_working_day($date, $ab_studiengang_id = null): DateTime|false
{

    global $db;
    if (!($date instanceof DateTime) or $ab_studiengang_id == null) {
        return false;
    }
    $sql = "SELECT location FROM lehre__abschlussarbeiten_studiengang WHERE id = ?";
    $conf_query = $db->execute_query($sql, [$ab_studiengang_id]);
    if (!$conf_query || $conf_query->num_rows < 1) {
        return false;
    }
    $thesis_config = $conf_query->fetch_assoc();
    $year = $date->format('Y');
    $holidays = getHolidays($year, $thesis_config['location']);
    $formatted = $date->format('Y-m-d');
    while (array_key_exists($formatted, $holidays) || $date->format('N') >= 6) {
        $date->modify('+1 day');
        $formatted = $date->format('Y-m-d');
    }
    return $date;
}

function getStudentTUMOnlineURLViaThesis($matrikel, $id, $url_only = false): ?string
{
    global $db;

    $matrikel = (int)$matrikel; // sanitize input
    $sql = "
        SELECT s.tumonline_id AS x
        FROM lehre__abschlussarbeiten a
        JOIN lehre__abschlussarbeiten_studiengang b ON a.type = b.id
        JOIN studiengang s ON b.studiengang = s.id
        WHERE a.matrikel = ? AND
              a.id = ?;
    ";
    $result = $db->execute_query($sql, [$matrikel, $id]);

    if ($result && $row = mysqli_fetch_assoc($result)) {
        $tumonline_id = $row['x'];
        $url = "https://campus.tum.de/tumonline/WBSTUDKART.wbstudent?porgnr={$tumonline_id}&pstpersonnr={$matrikel}";
        $url_href = '<a href="' . $url . '" target="_blank">' . $matrikel . '</a>';
        if ($url_only) {
            return $url;
        } else {
            return $url_href;
        }
    }

    return $matrikel;
}

//to get grade list of tumonline standards
function fetchGradeList($db, $abschlussTypeId): array
{
    $abschlussTypeId = $abschlussTypeId == 1 ? '17' : '16';
    $gradeList = [];
    $sql = "SELECT * FROM grading_sys WHERE grading_scale_name=? AND abschlussid = ?";
    $params = ['ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', $abschlussTypeId];
    $reqGrades = $db->execute_query($sql, $params);

    while ($grade = $reqGrades->fetch_assoc()) {
        $gradeList[$grade['id']] = grade($grade['id']);
    }
    return $gradeList;
}

/*function tableSorter($tableHeaderTypes)
{
    global $url, $config;
    #633 - table sorting, date format fixing
    $config['js'] .= '<script src="'.$url.'js/jquery.tablesorter.min.js"></script>
                            <script>
                            $(document).ready(function() {
                               $.tablesorter.addParser({
                                    id: "dates",
                                    is: function(s) {
                                        // Return false so it will check the text column
                                        return false;
                                    },
                                    format: function(s) {

                                        const parts = s.split(".");
                                        return parts[2] + parts[1] + parts[0];
                                    },
                                    type: "numeric"
                                });

                                var headersConfig = {};
                                var headerTypes = ' . json_encode($tableHeaderTypes) . ';

                                for (var i = 0; i < headerTypes.length; i++) {
                                    headersConfig[i] = { sorter: headerTypes[i] };
                                }

                                $("#sortableTable").tablesorter({
                                    theme: "blue",
                                    headers: headersConfig,
                                    dateFormat: "dd.mm.YYYY",
                                    initialized: function(table) {
                                        updateHeaders(table);
                                    }
                                }).bind("sortEnd", function() {
                                    updateHeaders(this);
                                });

                                function updateHeaders(table) {
                                    $(table).find("th").removeClass("sorted-asc sorted-desc");
                                    $(table).find("th").each(function() {
                                        if ($(this).hasClass("tablesorter-headerAsc")) {
                                            $(this).addClass("sorted-asc");
                                        } else if ($(this).hasClass("tablesorter-headerDesc")) {
                                            $(this).addClass("sorted-desc");
                                        }
                                    });
                                }


                            });
                            </script>';
}*/

function tableSorter($tableHeaderTypes): void
{
    global $url, $config;

    # Adding the script for tablesorter and setting up dynamic behavior
    $config['js'] .= '<script src="' . $url . 'js/jquery.tablesorter.min.js"></script>
                            <script>
                            $(document).ready(function() {
                               $.tablesorter.addParser({
                                    id: "dates",
                                    is: function(s) {
                                        return false; // Return false so it will check the text column
                                    },
                                    format: function(s) {
                                        // Custom date parsing (assumes format dd.mm.yyyy)
                                        var dateMatch = s.match(/(\d{2}\.\d{2}\.\d{4})/);
                                        if (dateMatch) {
                                            const parts = dateMatch[0].split("."); // Split the matched date
                                            return parts[2] + parts[1] + parts[0]; // Return the reformatted date as YYYYMMDD
                                        }
                                    return s; // Convert to yyyymmdd format for proper sorting
                                    },
                                    type: "numeric"
                                });
                                
                                // Initialize all tables with the sortableTable class
                                $(".sortableTable").each(function() {
                                    var table = $(this);
                                    
                                    // Generate headers configuration dynamically based on the passed $tableHeaderTypes
                                    var headersConfig = {};
                                    var headerTypes = ' . json_encode($tableHeaderTypes) . ';

                                    for (var i = 0; i < headerTypes.length; i++) {
                                        headersConfig[i] = { sorter: headerTypes[i] };
                                    }

                                    // Apply tablesorter to each table
                                    table.tablesorter({
                                        theme: "blue", // Optional, you can customize the theme as needed
                                        headers: headersConfig,
                                        dateFormat: "dd.mm.YYYY", // Ensure correct date format
                                        initialized: function(table) {
                                            updateHeaders(table);
                                        }
                                    }).bind("sortEnd", function() {
                                        updateHeaders(this);
                                    });

                                    // Function to update header classes after sorting
                                    function updateHeaders(table) {
                                        $(table).find("th").removeClass("sorted-asc sorted-desc");
                                        $(table).find("th").each(function() {
                                            if ($(this).hasClass("tablesorter-headerAsc")) {
                                                $(this).addClass("sorted-asc");
                                            } else if ($(this).hasClass("tablesorter-headerDesc")) {
                                                $(this).addClass("sorted-desc");
                                            }
                                        });
                                    }
                                });
                            });
                            </script>';
}

function addConfigfiles()
{
    global $url, $config;
    $config['js'] .= '<script>
                    <link href="' . $url . '/css/select2.min.css" rel="stylesheet" />
                    <script src="' . $url . 'js/select2.min.js"></script>
                    <script src="' . $url . 'js/jquery.tablesorter.min.js"></script>
                    <link href="' . $url . 'css/select2.css" rel="stylesheet">
                    <link href="' . $url . 'css/select2-bootstrap.css" rel="stylesheet">
                    <script> $(document).ready(function() {
                        $("#chair").select2();
                        $(".select_searchable").select2();
                        "bootstrap"
                    });
    </script>';
}

/**
 * Adds pagination to a database query and returns data for the current page.
 * @param int $limit number of entries per page.
 * @param string $query_data Your query to database.
 * @param null | string $url_params The URL parameters you want to preserve in pagination links (e.g., 'view_status=5').
 * @param null | string $count_query Query to get total number of rows.
 * @return false | mysqli_result after db->query()
 **/
function addPaginationToTable(int $limit, string $query_data, string $url_lang, string $file_url, string $url_params = null, string $count_query = null): mysqli_result|false
{
    global $request, $db;
    // Get the current page number from the URL parameter or session variable
    $page = $request['get']['page'] ?? 1;
    // Calculate the offset based on the page and limit
    $offset = ($page - 1) * $limit;
    $data = $db->execute_query($query_data . " LIMIT $limit OFFSET $offset");

    // Count the total number of rows without pagination
    if ($count_query) {
        $totalItems = $db->execute_query($count_query)->fetch_column();
    } else {
        $totalItems = $db->execute_query($query_data)->num_rows;
    }
    if (!$totalItems) {
        return false; // didnt get num of rows
    }
    // Calculate the total number of pages
    $totalPages = ceil($totalItems / $limit);
    // Pagination links
    if ($totalPages > 1) {
        echo '<nav aria-label="Page navigation " class="pagination">';
        echo '<ul class="pagination">';
        // Previous button
        if ($page > 1) {
            echo '<li class="page-item"><a class="page-link" href="' . $url_lang . $file_url . '?' . $url_params . '&page=' . '1' . '"><span aria-hidden="true">&laquo;</span></a></li>';
        }
        // Determine the range of pages to display
        $range = 4; // Number of pages to show before and after the current page
        $start = $page - $range;
        $end = $page + $range;

        // Adjust the start and end values if they go beyond the total page range
        if ($start < 1) {
            $start = 1;
            $end = min($start + ($range * 2), $totalPages);
        }
        if ($end > $totalPages) {
            $end = $totalPages;
            $start = max($end - ($range * 2), 1);
        }
        for ($i = $start; $i <= $end; $i++) {
            $active = ($i == $page) ? "active bg-light" : "";
            echo '<li class=" page-item ' . $active . '"><a class="page-link ' . $active . '" href="' . $url_lang . $file_url . '?' . $url_params . '&page=' . $i . '">' . $i . '</a></li>';
        }
        //Next Button
        if ($page < $totalPages) {
            echo '<li class="page-item"><a class="page-link" href="' . $url_lang . $file_url . '?' . $url_params . '&page=' . $totalPages . '"><span aria-hidden="true">&raquo;</span></a></li>';
        }
        echo '</ul>';
        echo '</nav>';
    }
    return $data;
}

/**
 * Adds sorting to database query and adds event for table headers. Requires html table with id "sortableTable" and th "sortable" on page!
 * @param array $map_column_index_to_db hashmap [index => sql column string].
 * @param string $query_data Your query to database.
 * @param null | array $not_sortable Not sortable indexes of columns
 * @return string modified query as string
 **/
function addSQLSortingToTable(array $map_column_index_to_db, string $query_data, array $not_sortable = null): string
{
    global $config, $request;
    $config['js'] .= '<script>
                            $(document).ready(function() {
                                updateHeaders($("#sortableTable"))
                                $("#sortableTable th").click(function () {
                                    let notSortableColumns = ' . json_encode($not_sortable) . ';
                                    let columnindex = $(this).index();
                                    if(notSortableColumns?.includes(columnindex)){ // not sortable columns
                                        return;
                                    }
                                    setSortingArgs(columnindex);
                                    updateHeaders($("#sortableTable"));
                                })
                                //sets args and reloads page, so that sql query will be updated
                                function setSortingArgs(clmnIndex) {
                                  let url = new URL(window.location.href);
                                  let sortOrder = "desc"; // default
                                  if (url.searchParams.get("sort_order") != null && clmnIndex === Number(url.searchParams.get("sort_column"))) { 
                                      // change if the same column
                                      sortOrder = url.searchParams.get("sort_order") === "asc" ? "desc" : "asc";
                                  }
                                  url.searchParams.set("sort_column", clmnIndex);
                                  url.searchParams.set("sort_order", sortOrder);
                                  window.location.href = url.toString();
                                }
                                // Function to update sorting indicators
                                function updateHeaders(table) {
                                    let url = new URL(window.location.href)
                                    let sortColumnIndex = url.searchParams.get("sort_column");
                                    if (sortColumnIndex !== null) {
                                        let changedClmn = $(table).find("th").eq(sortColumnIndex);
                                        changedClmn.removeClass("sorted-asc sorted-desc tablesorter-headerDesc tablesorter-headerAsc");
                                        if(url.searchParams.get("sort_order") === "desc") {
                                            changedClmn.addClass("tablesorter-headerDesc sorted-desc");
                                        } else {
                                            changedClmn.addClass("tablesorter-headerAsc sorted-asc");
                                        }
                                    }
                                }
                            });
                            </script>';
    if (!isset($request['sess']['sort_column'])) {//if previously was set => not return to default
        $_SESSION['sort_column'] = 1;
    } // default
    if (!isset($request['sess']['sort_order'])) {
        $_SESSION['sort_order'] = 'desc';
    }
    //get new from request or old/default from session
    $sort_column_index = $request['get']['sort_column'] ?? $_SESSION['sort_column'];
    $sort_order = $request['get']['sort_order'] ?? $_SESSION['sort_order'];
    $_SESSION['sort_column'] = $sort_column_index;
    $_SESSION['sort_order'] = $sort_order;
    $sort_column_db = $map_column_index_to_db[$sort_column_index];

    return $query_data . " ORDER BY $sort_column_db $sort_order";
}

function getChairsList(): array
{
    global $db;
    $chair_query = $db->execute_query("SELECT id, name, lrz FROM lehrstuhl WHERE active ORDER BY lrz");
    $chairs[0] = '---';
    while ($lst_tmp = $chair_query->fetch_assoc()) {
        $chairs[$lst_tmp['id']] = html_entity_decode(htmlspecialchars_decode((string)$lst_tmp['name']), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        ;
    }

    return $chairs;
}

function addConfirmationToButton($buttonSelector, $message): void
{
    #function is for praktikum, after internship submission user should see pop up window with a text
    global $config;
    $escapedMessage = addslashes((string)$message);

    $config['js'] .= '<script>
                        document.addEventListener("DOMContentLoaded", function() {
                            var button = document.querySelector("' . $buttonSelector . '");
                            if (button) {
                                button.addEventListener("click", function(event) {
                                    if (!confirm("' . $escapedMessage . '")) {
                                        event.preventDefault();
                                    }
                                });
                            }
                        });
                      </script>';
}

function addWeekCountAndDatePicker($startDateId, $endDateId, $weekFieldId): void
{
    #function is also for praktikum, user should see in real time automatically calculated weeks of his praktikum
    global $config;

    $invalidWeeksText = vars('invalid_weeks');

    $config['js'] .= '<script>
        function calculateWeekCountSimple(startId, endId, weekId) {
            function parseDate(dateString) {
                const parts = dateString.split(".");
                if (parts.length === 3) {
                    const day = parseInt(parts[0], 10);
                    const month = parseInt(parts[1], 10) - 1;
                    const year = parseInt(parts[2], 10);
                    return new Date(year, month, day);
                }
                return null;
            }

            const startDate = parseDate(document.getElementById(startId).value);
            const endDate = parseDate(document.getElementById(endId).value);

            if (startDate && endDate && !isNaN(startDate.getTime()) && !isNaN(endDate.getTime())) {
                if (startDate > endDate) {
                    document.getElementById(weekId).value = "";
                    return;
                }
                const millisecondsPerWeek = 1000 * 60 * 60 * 24 * 7;
                const weekCount = Math.ceil((endDate - startDate) / millisecondsPerWeek);
                const weekField = document.getElementById(weekId);
                weekField.value = weekCount;
                const isValid = (weekCount >= 6 && weekCount <= 14) || weekCount === 20;
                if (!isValid) {
                    weekField.classList.add("is-invalid");
                    let feedbackDiv = weekField.nextElementSibling;
                    if (!feedbackDiv || !feedbackDiv.classList.contains("invalid-feedback")) {
                        feedbackDiv = document.createElement("div");
                        feedbackDiv.className = "invalid-feedback";
                        feedbackDiv.textContent = "' . addslashes((string)$invalidWeeksText) . '";
                        weekField.parentNode.insertBefore(feedbackDiv, weekField.nextSibling);
                    }
                } else {
                    weekField.classList.remove("is-invalid");
                    const feedbackDiv = weekField.nextElementSibling;
                    if (feedbackDiv && feedbackDiv.classList.contains("invalid-feedback")) {
                        feedbackDiv.remove();
                    }
                }
            } else {
                document.getElementById(weekId).value = "";
            }
        }

        document.addEventListener("DOMContentLoaded", function () {
            if ($("#' . $startDateId . '").hasClass("hasDatepicker")) {
                $("#' . $startDateId . '").datepicker("destroy");
            }
            if ($("#' . $endDateId . '").hasClass("hasDatepicker")) {
                $("#' . $endDateId . '").datepicker("destroy");
            }

            $("#' . $startDateId . '").datepicker({
                dateFormat: "dd.mm.yy",
                onClose: function () {
                    calculateWeekCountSimple("' . $startDateId . '", "' . $endDateId . '", "' . $weekFieldId . '");
                }
            });

            $("#' . $endDateId . '").datepicker({
                dateFormat: "dd.mm.yy",
                onClose: function () {
                    calculateWeekCountSimple("' . $startDateId . '", "' . $endDateId . '", "' . $weekFieldId . '");
                }
            });

            $("#' . $startDateId . ', #' . $endDateId . '").on("change", function () {
                calculateWeekCountSimple("' . $startDateId . '", "' . $endDateId . '", "' . $weekFieldId . '");
            });
        });
    </script>';
}


/**
 * @param string $filename how you want to call a file
 * @param array $columns example - ['betreuer_2'=> 'Second supervisor', 'vgl' => 'Extension']
 * @param mysqli_result|array $data result of query or already mapped data in 2 dimensional array format
 * @param callable $mapper transform db data value in user-friendly style (from '1' to 'Approved'). callable accepts value similar to $object->MyClassMethod(...). No mapper if data is array type!
 * @return void
 */
function export_csv(string $filename, array $columns, mysqli_result|array $data, callable $mapper = null): void
{

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment;filename="' . $filename . '.csv"');
    header('Expires: 0');
    $out = fopen('php://output', 'w');
    fputs($out, "\xEF\xBB\xBF"); // Add UTF-8 BOM for Excel otherwise excel uses another encoding and umlauts are broken
    fputcsv($out, $columns, ';');
    if ($data instanceof mysqli_result) {
        while ($row = $data->fetch_assoc()) {
            $mapped_data = call_user_func($mapper, $row);
            $csv_row = [];
            foreach (array_keys($columns) as $field) {
                $value = $mapped_data[$field] ?? '';
                $csv_row[] = html_entity_decode((string)$value);
            }
            fputcsv($out, $csv_row, ';');
        }
    } else {
        foreach ($data as $entry) {
            $csv_row = [];
            foreach (array_keys($columns) as $field) {
                $value = $entry[$field] ?? '';
                $csv_row[] = html_entity_decode((string)$value);
            }
            fputcsv($out, $csv_row, ';');
        }
    }
    fclose($out);
    exit();
}

/**
 * @template T
 * @param string $filename
 * @param string[] $columns
 * @param T[] $data
 * @param callable(T): (string[]) $mapping
 */
function export(string $filename, array $columns, array $data, callable $mapping): void
{
    if (count($data) > 1000) {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment;filename="' . $filename . '.csv"');
        header('Expires: 0');
        $out = fopen('php://output', 'w');
        assert($out !== false);
        fputs($out, "\xEF\xBB\xBF"); // Add UTF-8 BOM for Excel otherwise excel uses another encoding and umlauts are broken
        fputcsv($out, $columns, ';');
        foreach ($data as $entry) {
            $csv_row = array_map(fn ($value) => htmlspecialchars_decode((string)($value ?? 'N/A')), $mapping($entry));
            fputcsv($out, $csv_row, ';');
        }
        fclose($out);
    } else {
        // export as Excel sheet.
        global $config;
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()->setCreator($config['title'])
            ->setLastModifiedBy($config['title'])
            ->setTitle($filename)
            ->setSubject($filename)
            ->setDescription("Export von " . $config['title']);
        $spreadsheet->setActiveSheetIndex(0);

        $columnIndex = 1;
        foreach ($columns as $field) { // set headers
            $cell = Coordinate::stringFromColumnIndex($columnIndex) . '1';
            $spreadsheet->getActiveSheet()->setCellValue($cell, $field);
            $columnIndex++;
        }
        $lastColumnLetter = Coordinate::stringFromColumnIndex(count($columns));
        $headerRange = 'A1:' . $lastColumnLetter . '1';
        $spreadsheet->getActiveSheet()->getStyle($headerRange)->applyFromArray(
            ['fill' => [
                'fillType' => Fill::FILL_SOLID,
                'color' => ['argb' => 'EDEDED'],
            ],
                'borders' => [
                    'bottom' => ['borderStyle' => Border::BORDER_MEDIUM]
                ],
            ]
        );
        $spreadsheet->getActiveSheet()->getStyle($headerRange)->getFont()->setBold(true);
        $i = 2;
        foreach ($data as $row) {
            $column = 'A';
            foreach ($mapping($row) as $value) {
                $spreadsheet->getActiveSheet()->setCellValue(
                    $column++ . $i,
                    htmlspecialchars_decode((string)($value ?? 'N/A'))
                );
                $spreadsheet->getActiveSheet()->getStyle($column . $i)->getAlignment()->setWrapText(true); // wrap vertically cell with few lines
                $spreadsheet->getActiveSheet()->getStyle($column . $i)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER); //vertical
                $spreadsheet->getActiveSheet()->getColumnDimension($column)->setAutoSize(true); //horizontal style
            }
            $i++;
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '.xlsx"');
        header('Expires: 0');
        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save('php://output');
    }
    exit();
}

function validateMatrikelInput($value)
{
    global $db;
    if (strlen((int)$value) != 7) {
        return vars('matNumberNotFound');
    }

    // Check if matrikel is empty
    if (empty($value)) {
        return vars('correct_entries');
    }

    // Check maximum number of entries
    $matrikel = explode(PHP_EOL, (string) $value);

    if (count($matrikel) > 40) {
        return vars('lehrdeputat_max_40_matrikel');
    }


    $ldaprdn = LDAPRDN;
    $ldappass = LDAPPASS;
    $ds = ldap_connect(LDAPDS)
    or die("Keine Verbindung zum LDAP server möglich.");

    ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);
    //ldap_start_tls($ds);
    if ($ds) {
        $ldapbind = ldap_bind($ds, $ldaprdn, $ldappass);
        if ($ldapbind) {
            $ignorelist = [];
            $studentlist = [];
            foreach ($matrikel as $mat) {
                if (strlen((int)$mat) != 7) {
                    $ignorelist[] = $mat;
                } else {
                    $result = ldap_search($ds, "dc=tum,dc=de", "immatrikelnr=0" . (int)$mat) or die("Error in search query");
                    $info = ldap_get_entries($ds, $result) or die("Error while getting entries");
                    if (ldap_count_entries($ds, $result) == 1) {
                        if (isset($info[0]['uid'][0])) {
                            $lrz_kennung = $info[0]['uid'][0];
                            $sql = "SELECT id, firstname, lastname, matrikel FROM user WHERE username = ?";
                            $usr_check_req = $db->execute_query($sql, [$lrz_kennung]);
                            if ($usr_check_req->num_rows == 0) {
                                $insertSql = "INSERT INTO user SET username=?,
                                                        firstname=?,
                                                        lastname=?,
                                                        matrikel=?,
                                                        contact_mail=?";
                                $db->execute_query($insertSql, [
                                    $lrz_kennung,
                                    $info[0]['imvorname'][0],
                                    $info[0]['sn'][0],
                                    $info[0]['immatrikelnr'][0],
                                    $info[0]['imemailadressen'][0]
                                ]);
                            } else {
                                $updateSql = "UPDATE user SET firstname=?,
                                                        lastname=?,
                                                        matrikel=?,
                                                        contact_mail=? 
                                                WHERE username=?";
                                $db->execute_query($updateSql, [
                                    $info[0]['imvorname'][0],
                                    $info[0]['sn'][0],
                                    $info[0]['immatrikelnr'][0],
                                    $info[0]['imemailadressen'][0],
                                    $lrz_kennung
                                ]);
                            }
                        }
                        $new_usr_query = $db->execute_query("SELECT id, firstname, lastname, matrikel FROM user WHERE username = ?", [$lrz_kennung]);
                        $new_usr = $new_usr_query->fetch_assoc();
                        if (isset($new_usr['id'])) {
                            $studentlist[$new_usr['id']]['matrikel'] = $new_usr['matrikel'];
                            $studentlist[$new_usr['id']]['firstname'] = $new_usr['firstname'];
                            $studentlist[$new_usr['id']]['lastname'] = $new_usr['lastname'];
                        } else {
                            $ignorelist[] = $mat;
                        }
                    } else {
                        return vars('not_found');
                    }
                }
            }
        }
    }
    ldap_close($ds);

    if (count($studentlist) == 0) {
        return vars('not_found');
    }

    $_SESSION['success'] = vars('search_complete');
    if (count($ignorelist) > 0) {
        $_SESSION['success'] .= '<br />' . vars('matNumberNotFound') . '<br />';
        foreach ($ignorelist as $ign) {
            $_SESSION['success'] .= '- ' . $ign . '<br />';
        }
    }

    return 0; // Validation passed
};

function getSchoolContactEmail($role)
{
    global $db, $userdata;

    if (!isset($userdata['id']) || empty($userdata['id'])) {
        return null;
    }

    $sql = "SELECT s.id
        FROM school_mgmt as s
        JOIN department as d on d.school_id = s.id
        JOIN lehrstuhl as l on l.department = d.id
        JOIN user__org as uo ON uo.org = l.id
        WHERE uo.active AND uo.last_used = 1 AND uo.user_id = ?";

    $user_school_req = $db->execute_query($sql, [$userdata['id']])->fetch_assoc();

    if ($user_school_req) {
        $school_id = $user_school_req['id'];

        $stmt = $db->prepare("
            SELECT email 
            FROM config__school_staff_role_contact AS c
            JOIN staff_role AS s ON c.staff_role_id = s.id  
            WHERE c.school_id = ? AND s.name = ?
        ");

        $stmt->bind_param("is", $school_id, $role);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();

        return $row;
    } else {
        $_SESSION['error'] = vars('no_school_error');
        return null;
    }
}
