<?php

namespace App\thesis\models;

use DateTime;
use mysqli;
use mysqli_result;

enum ThesisStatus: int
{
    case Returned = -2;//$ab_status = [-2 => vars('thesis_status_returned'),
    case Denied = -1;// -1 => vars('zulassung_nicht'),
    case WaitingForStudentApproval = 0;//0 => vars('gemeldet_confstu'),
    case WaitingForSchoolOfficeApproval = 1;//1 => vars('gemeldet_varaussetzung'),
    case InProgress = 2;// 2 => vars('zulassungsvoraussetzungen_gep')
    case Graded = 3;//3 => vars('bewertet')
    case Archived = 4;//4 => vars('online_eintragen')


    public function toString(): string
    {
        return vars(match ($this) {
            ThesisStatus::Returned => 'thesis_status_returned',
            ThesisStatus::Denied => 'zulassung_nicht',
            ThesisStatus::WaitingForStudentApproval => 'gemeldet_confstu',
            ThesisStatus::WaitingForSchoolOfficeApproval => 'gemeldet_varaussetzung',
            ThesisStatus::InProgress => 'zulassungsvoraussetzungen_gep',
            ThesisStatus::Graded => 'bewertet',
            ThesisStatus::Archived => 'online_eingetragen',
        });
    }
}

enum ThesisOverviewStatus: string
{
    case Ongoing = 'ongoing';
    case Pending = 'pending';
    case Finished = 'finished';

    public function toZeroEntriesVars(): string
    {
        return match ($this) {
            ThesisOverviewStatus::Ongoing => vars('lauf_arbeit'),
            ThesisOverviewStatus::Pending => vars('no_pending_grading'),
            ThesisOverviewStatus::Finished => vars('keine_sem')
        };
    }

    public function toSQL(): string
    {
        return match ($this) {
            ThesisOverviewStatus::Ongoing => '(a.status=1 OR a.status=2)',
            ThesisOverviewStatus::Pending => 'a.status=2 AND (a.grade_tumonline>0 OR a.grade>0)',
            ThesisOverviewStatus::Finished => '(a.status>2 OR a.status<1)'
        };
    }


}

class ThesisModel
{
    public function __construct(protected readonly mysqli $db)
    {
    }

    /**
     * @return mysqli The database connection object
     */
    public function getDb()
    {
        return $this->db;
    }

    /**
     * Updates the grade and titles for a specific thesis in the database.
     *
     * This function dynamically constructs and executes an UPDATE query to change the grade,
     * an optional presentation grade/status, and the German and English titles of a thesis.
     *
     * @param string  $id                      The unique ID of the thesis to update.
     * @param string  $grade_column            The name of the database column for the main grade.
     * @param string  $new_grade               The new grade value to set.
     * @param string  $new_title_en            The new English title for the thesis.
     * @param string  $new_title_de            The new German title for the thesis.
     * @param ?string $grade_presentation_column Optional: The name of a second column for a presentation grade or status.
     * @param ?string $grade_presentation_value  Optional: The value for the presentation grade column.
     *
     * @return void
     */
    public function updateThesisGrade($id, $grade_column, $new_grade, $new_title_en, $new_title_de, $grade_presentation_query): void
    {
        $sql = "UPDATE lehre__abschlussarbeiten". " SET " . $grade_column . $new_grade . $grade_presentation_query;
        $sql .= ", title_de = ?, title_en = ? WHERE id = ?";
        $params = [$new_title_de, $new_title_en, $id];
        $this->db->execute_query($sql, $params);
    }
    //    public function updateThesisGrade($id, $grade_column, $new_grade, $new_title_en, $new_title_de, $grade_presentation_query): void
    //    {
    //        $update_query = "UPDATE lehre__abschlussarbeiten" .
    //            " SET " . $grade_column . $new_grade .
    //            $grade_presentation_query .
    //            ", title_de = '" . $new_title_de . "'" .
    //            ", title_en = '" . $new_title_en . "'" .
    //            " WHERE id=" . $id;
    //        $this->db->query($update_query);
    //    }

    /**
     * Updates which examiner confirmed a thesis grade and logs the confirmation in the change history.
     *
     * @param int    $which_examiner_am_i
     * @param string $change_str_confirmed
     * @param int    $id                   The unique ID of the thesis to be updated.
     *
     * @return void
     */
    public function updateWhoConfirmThesisGrade(int $which_examiner_am_i, string $change_str_confirmed, int $id): void
    {
        $sql = "UPDATE lehre__abschlussarbeiten 
            SET grade_confirmed = ?, change_history = concat(change_history, ?) 
            WHERE id = ?";
        $params = [$which_examiner_am_i, $change_str_confirmed, $id];
        $this->db->execute_query($sql, $params);
    }

    /**
     * Finalizes the grade for a thesis by updating its status to 3 and logging the change.
     *
     * @param int    $which_examiner_am_i  The integer identifier for the examiner submitting the final grade.
     * @param string $change_str_submit    A log message to be appended to the thesis's change history.
     * @param int    $id                   The unique ID of the thesis to finalize.
     *
     * @return void
     */
    public function finalizeThesisGrade(int $which_examiner_am_i, string $change_str_submit, int $id): void
    {
        $sql = "UPDATE lehre__abschlussarbeiten 
            SET status = 3, grade_confirmed = ?, change_history = concat(change_history, ?) 
            WHERE id = ?";
        $params = [$which_examiner_am_i, $change_str_submit, $id];
        $this->db->execute_query($sql, $params);
    }

    /**
     * Reports and saves the final details and grade for a thesis.
     *
     * @param string|int  $id                   The unique ID of the thesis to update.
     * @param string      $title_de             The German title of the thesis.
     * @param string      $title_en             The English title of the thesis.
     * @param string      $grade_tum            The final grade for TUMonline.
     * @param string      $grade_presentation   An SQL string snippet for the presentation grade (e.g., "grade_presentation='1.7',").
     * @param string      $set_status           An SQL string snippet for the status update (e.g., "status='3',").
     * @param string      $date_abgabe          The submission date of the thesis.
     * @param string|null $date_vortrag         The presentation date of the thesis.
     * @param string      $date_beurteilung     The date of the final grading.
     * @param string      $thesis_lang          The language the thesis was written in (e.g., 'de' or 'en').
     * @param string      $handed_in            A flag indicating if the thesis was handed in.
     * @param string      $change_str_submit    A log message to append to the thesis's change history.
     * @param string      $who_confirmed        An identifier for the person or entity that confirmed the grade.
     *
     * @return void
     */
    public function reportGrade(
        string|int $id,
        string $title_de,
        string $title_en,
        string $grade_tum,
        string $grade_presentation,
        string $set_status,
        string $date_abgabe,
        string|null $date_vortrag,
        string $date_beurteilung,
        string $thesis_lang,
        string $handed_in,
        string $change_str_submit,
        string $who_confirmed
    ): void {
        global $userdata;
        // remove literal \n first
        $title_de = str_replace(['\\n', '\\r'], ' ', $title_de);
        $title_en = str_replace(['\\n', '\\r'], ' ', $title_en);
        // Remove actual new line and residual
        $clean_title_de = nl2br(str_replace(["\r", "\n", "\\n", "\\r",":n"], " ", html_entity_decode(trim(stripslashes($title_de)))));
        $clean_title_en = nl2br(str_replace(["\r", "\n", "\\n", "\\r",":n"], " ", html_entity_decode(trim(stripslashes($title_en)))));

        $stmt = $this->db->prepare("UPDATE lehre__abschlussarbeiten SET
                              title_de=?, title_en=?, grade_tumonline=?,
                              $grade_presentation
                              $set_status
                              date_abgabe=?,
                              date_vortrag=?,
                              date_beurteilung=?,
                              language=?,
                              handed_in=?,
                              change_history = concat(change_history, ?),
                              grade_confirmed=?
                            WHERE
                                id=? AND lehrstuhl=?");

        // Use parameterized query for id and lehrstuhl as well
        if ($stmt !== false) {
            $stmt->bind_param(
                'ssissssissis',
                $clean_title_de,
                $clean_title_en,
                $grade_tum,
                $date_abgabe,
                $date_vortrag,
                $date_beurteilung,
                $thesis_lang,
                $handed_in,
                $change_str_submit,
                $who_confirmed,
                $id,
                $userdata['org']
            );
            $stmt->execute();
        } else {

            error_log("Failed to prepare statement: " . $this->db->error);

        }
    }

    /**

     * @param ThesisOverviewStatus $show The overview status to filter by
     * @param bool $display_own Whether to display only own theses
     * @param bool $user_chair Whether to filter by user's chair (default: true)
     * @param int|null $selected_sem The selected semester ID (optional)
     * @param bool $display_only_thesis_supervisor_examinor Whether to display only theses where user is supervisor or examiner (default: false)
     * @return array<mixed>|null Array of thesis data or null if no results found
     */
    public function getThesesByOverview(ThesisOverviewStatus $show, bool $display_own, bool $user_chair = true, int $selected_sem = null, bool $display_only_thesis_supervisor_examinor = false): array|null
    {
        global $userdata;
        $filter = $display_only_thesis_supervisor_examinor ? " AND ( a.pruefer_1='" . $userdata['username'] . "' OR a.pruefer_2='" . $userdata['username'] . "' OR a.betreuer='" . $userdata['username'] . "' OR a.betreuer_2='" . $userdata['username'] . "')" : "";
        $display_own = $display_only_thesis_supervisor_examinor ? false : $display_own;
        $filter .= $display_own ? " AND (a.betreuer='" . $userdata['username'] . "' OR a.betreuer_2='" . $userdata['username'] . "')" : "";
        $filter .= $user_chair ? " AND a.lehrstuhl='" . $userdata['org'] . "'"
            : " AND a.lehrstuhl!='" . $userdata['org'] . "' AND (a.pruefer_1='" . $userdata['username'] . "' OR a.pruefer_2='" . $userdata['username'] . "')";
        $filter .= $selected_sem != null ? " AND a.date_abgabe<=(SELECT enddate FROM semester WHERE semesterid='" . $selected_sem . "')
                                            AND a.date_abgabe>=(SELECT startdate FROM semester WHERE semesterid='" . $selected_sem . "')"
            : "";
        return $this->getByQuery(' AND ' . $show->toSQL() . $filter);
    }

    /**
     * Rejects a thesis application by resetting its data in the database.
     *
     * This function updates a specific thesis record to a 'rejected' state (status 2).
     * It nullifies or clears key information such as titles, language, and grades,
     * effectively resetting the thesis entry. The operation is performed securely
     * using a parameterized query.
     *
     * @param string|int $id The unique ID of the thesis to reject.
     * @return void
     */
    public function rejectThesis(string|int $id): void
    {
        $sql = "UPDATE lehre__abschlussarbeiten
            SET
                status = 2,
                title_de = '',
                title_en = '',
                Language = 0,
                grade = NULL,
                grade_tumonline = NULL,
                grade_presentation = NULL,
                grade_presentation_tumonline = NULL,
                grade_confirmed = 0
            WHERE id = ?";

        $this->db->execute_query($sql, [$id]);
    }

    /**
     *  Fetches specific data for a thesis to process a grade rejection.
     *
     *  This function retrieves a single thesis record that has an existing grade
     *  (grade_tumonline > 0). It also conditionally adds a 'thesis_upload' field
     *  to the result if the 'thesis_version' is 1
     *
     * @param string|int $id The thesis ID
     * @return array<string, mixed>|null Thesis data with id and thesis_upload fields, or null if not found
     */
    public function getThesisForRejectingGrade(string |int $id): array|null
    {
        $sql = "SELECT *, IF(thesis_version=1, 'thesis_upload', NULL) AS thesis_upload
            FROM lehre__abschlussarbeiten 
            WHERE grade_tumonline > 0 AND id = ?";

        //return $this->db->execute_query($sql, [$id])->fetch_assoc();
        $result = $this->db->execute_query($sql, [$id]);
        if ($result instanceof mysqli_result) {
            $row = $result->fetch_assoc();
            return $row !== false ? $row : null;
        }
        return null;
    }

    /**
     * @param string|int $id The thesis ID
     * @param string $conditions Additional SQL conditions (default: " AND a.status<3")
     * @return array<string, mixed>|null Thesis data with chair shortname, or null if not found
     */
    public function getThesisForConfirmGrade(string|int $id, string $conditions = " AND a.status<3"): array|null // usually requires status be less then 3 except final Note Meldung
    {
        return $this->getByQuery("$conditions AND (a.grade>0 OR a.grade_tumonline>0) AND a.id = $id", true, 'JOIN lehrstuhl l ON l.id = a.lehrstuhl', "l.shortname, ");
    }

    /**

     * @param string|int $id The thesis ID
     * @param bool $finalVersion Whether to filter for final version only (default: false)
     * @return array<string, mixed>|null Thesis data or null if not found
     */
    public function getThesisById(string|int $id, $finalVersion = false): array|null
    {
        global $userdata;
        //old query :
        // $file_qry = "SELECT * FROM lehre__abschlussarbeiten WHERE id='".$request['db']['download_thesis']."' AND thesis_version=1"
        //AND (betreuer='".$userdata['username']."' or betreuer_2='".$userdata['username']."' or pruefer_1='".$userdata['username']."' or pruefer_2='".$userdata['username']."')";
        $query = " AND a.id='$id' AND a.lehrstuhl='" . $userdata['org'] . "'";
        $query .= $finalVersion ? " AND a.thesis_version = 1 " : "";
        return $this->getByQuery($query, true);
    }


    /**
     * Finds the teaching load (Lehrdeputat) round corresponding to a thesis submission date.
     *
     *  This function identifies the correct teaching load round by finding the semester that
     *  contains the given thesis submission date. It joins the 'lehrdeputat__round' and
     *  'semester' tables to find a round where the submission date falls between the
     *  semester's start and end dates.
     *
     * @param string $thesis_date_abgabe The thesis submission date
     * @return array<string, mixed>|null Round data with id and name, or null if not found
     */
    public function getLDroundForThesis(string $thesis_date_abgabe): array|null
    {
        $sql = "SELECT r.id, r.name 
            FROM `lehrdeputat__round` r 
            JOIN semester s ON r.semesterid = s.semesterid 
           WHERE s.startdate <= ? 
             AND s.enddate >= ?";

        $params = [$thesis_date_abgabe, $thesis_date_abgabe];
        $result = $this->db->execute_query($sql, $params);
        //return $this->db->execute_query($sql, $params)->fetch_assoc() ;
        if ($result instanceof mysqli_result) {
            $row = $result->fetch_assoc();
            return $row !== false ? $row : null;
        }
        return null;
    }

    /**
     *  Gets users for a specific teaching load round.
     *  This finds all active users that belong to a specific round and department,
     *  fetching their names and teaching obligation values.
     *
     * @param string|int $round_id The round ID
     * @return array<array<string, mixed>>|null Array of user data with teaching obligations, or null if none found
     */
    public function getLDusersByRound(string|int $round_id): array|null
    {
        global $userdata;

        $sql = "SELECT u.id, l.lehrverpflichtung, u.firstname, u.lastname 
            FROM lehrdeputat__user as l 
            JOIN user as u ON l.user_id = u.id
            WHERE l.active = ? 
              AND l.round_id = ? 
              AND l.lehrstuhl_id = ? 
            ORDER BY u.lastname";

        $params = [1, $round_id, $userdata['org']];

        return $this->db->execute_query($sql, $params)->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * @param string|int $round_id The round ID
     * @return array<string, mixed>|null Submitted data for the round, or null if not found
     */
    public function getLDsubmittedByRound(string|int $round_id): array|null
    {
        global $userdata;

        $sql = "SELECT * FROM lehrdeputat__submitted 
            WHERE lehrstuhl_id = ? AND round_id = ?";

        $params = [$userdata['org'], $round_id];

        return $this->db->execute_query($sql, $params)->fetch_assoc();
    }

    /**
     *  Inserts a thesis record into the teaching load table.
     *  This adds a new entry to the `lehrdeputat__arbeiten` table, linking a
     *  thesis to a specific user, round, and category for teaching load calculation.
     *
     * @param string|int $ld_user_id The Lehrdeputat user ID
     * @param string|int $sem_id The semester ID
     * @param array<string, mixed> $thesis Thesis data containing firstname, lastname, and matrikel
     * @param string|int $ld_category_id The Lehrdeputat category ID
     * @return void
     */
    public function insertThesisToLDarbeiten(string|int $ld_user_id, string|int $sem_id, array $thesis, string|int $ld_category_id): void
    {
        global $userdata, $time;
        $sql = "INSERT INTO lehrdeputat__arbeiten 
                (user_id, lehrstuhl_id, round_id, sa_category, firstname, lastname, matrikel, edit, `timestamp`) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $params = [
            $ld_user_id,
            $userdata['org'],
            $sem_id,
            $ld_category_id,
            $thesis['firstname'],
            $thesis['lastname'],
            $thesis['matrikel'],
            $userdata['id'],
            $time
        ];
        $this->db->execute_query($sql, $params);
    }

    /**
     *  Gets the teaching load category for a course of study.
     *
     *  This finds the correct teaching load category (`lehrdeputat__sa_category`)
     *  that is assigned to a specific course of study (`studiengang`).
     *
     * @param string|int $study_id The study program ID
     * @return array<string, mixed>|null Category data with id, art, faktor, and is_unique fields, or null if not found
     */
    public function getLDcategoryByLAstudiengangId(string|int $study_id): array|null
    {
        $sql = "SELECT c.id, c.art, c.faktor, c.is_unique 
            FROM lehrdeputat__sa_category c 
            JOIN lehre__abschlussarbeiten_studiengang a ON c.id = a.type_deputat 
            WHERE a.id = ?";

        $result = $this->db->execute_query($sql, [$study_id]);
        //return $this->db->execute_query($sql, [$study_id])->fetch_assoc();
        if ($result instanceof mysqli_result) {
            $row = $result->fetch_assoc();
            return $row !== false ? $row : null;
        }
        return null;
    }

    /**
     * @param string $query Additional WHERE conditions
     * @param bool $get_one Whether to return only one result (default: false)
     * @param string $joins Additional JOIN clauses (default: "")
     * @param string $additional_select Additional SELECT fields (default: "")
     * @return array<string, mixed>|array<array<string, mixed>>|null Single thesis data, array of thesis data, or null if none found
     */
    private function getByQuery(string $query, bool $get_one = false, string $joins = "", $additional_select = ""): array | null
    {
        $db_res = $this->db->query("SELECT a.*, $additional_select concat(sup.firstname, ' ', sup.lastname) AS betreuer_name,
                concat(sup2.firstname, '', sup2.lastname) AS betreuer_2_name,concat(e1.firstname, ' ', e1.lastname) AS examiner_1,
                concat(e2.firstname, ' ', e2.lastname) AS examiner_2 FROM lehre__abschlussarbeiten a".
                " LEFT JOIN user e1 ON a.pruefer_1=e1.username".
                " LEFT JOIN user e2 ON a.pruefer_2=e2.username".
                " LEFT JOIN user sup ON a.betreuer=sup.username".
                " LEFT JOIN user sup2 ON a.betreuer_2=sup2.username $joins".
                " WHERE a.active $query ORDER BY a.date_beginn DESC");
        if ($db_res instanceof mysqli_result) {
            if ($get_one) {
                $row = $db_res->fetch_assoc();
                return $row !== false ? $row : null;
            }
        }


        return $db_res->num_rows == 0 ? null : $db_res->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Gets all active thesis-study configurations.
     *
     * This retrieves a list of all active study types for final theses,
     * joined with their corresponding course of study (`studiengang`).
     *
     * @return mysqli_result The raw result object from the database query.
     */
    public function getAllThesesStudies(): mysqli_result
    {
        $sql = "SELECT a.id, s.id as studiengangid, s.name, s.kennzahl, a.type, a.abschlussid, a.type_duration, a.duration_unit, a.meldung, a.zulassung,
                    a.presentation_req, a.graded_presentation, a.questionnaire, a.central_upload, a.sperrvermerk, a.two_examiners, a.double_title,
                    a.initial_language, a.anschrift, a.ansprechpartner, a.ansprechpartner_mail, a.extension_mail, a.mandatory_expose 
                FROM lehre__abschlussarbeiten_studiengang a 
                JOIN studiengang s ON a.studiengang=s.id 
                WHERE s.active = ? AND a.active = ? 
             ORDER BY a.studiengang, a.type";
        $params = [1, 1];
        return $this->db->execute_query($sql, $params);
    }

    /**
     * Gets a student's thesis for an extension request.
     *
     * This fetches a specific active thesis for the currently logged-in student,
     * used when they request an extension (`verlaengerung`).
     *
     * @return bool|mysqli_result The raw result object from the database query.
     */
    public function getThesesStudent(): bool|mysqli_result
    {
        global $userdata, $request;

        $sql = "SELECT a.*, concat(sup.firstname, ' ', sup.lastname) AS betreuer_name 
            FROM lehre__abschlussarbeiten a
            JOIN user sup ON a.betreuer = sup.username
            WHERE a.active = ?
              AND a.status < ?
              AND (a.verlaengerung_req IS NULL OR a.verlaengerung_req = ?)
              AND a.matrikel = ?
              AND a.id = ?";

        $params = [
            1,
            3,
            0,
            $userdata['matrikel'],
            $request['db']['verlaengerung']
        ];

        return $this->db->execute_query($sql, $params);
    }

    /**
     * Gets a thesis for a department extension request.
     *
     * This fetches a specific active thesis for the current user's department,
     * used when processing an extension request (`verlaengerung`).
     *
     * @return mysqli_result The raw result object from the database query.
     */
    public function getThesesChair(): bool|mysqli_result
    {
        global $userdata, $request;

        $sql = "SELECT a.*, concat(sup.firstname, ' ', sup.lastname) AS betreuer_name 
            FROM lehre__abschlussarbeiten a
            LEFT JOIN user sup ON a.betreuer = sup.username
            WHERE a.active = ?
              AND a.status < ?
              AND a.lehrstuhl = ?
              AND a.id = ?";

        $params = [
            1,
            3,
            $userdata['org'],
            $request['db']['verlaengerung']
        ];

        return $this->db->execute_query($sql, $params);
    }

    /**
     * Gets a thesis for a special extension request.
     *
     * This fetches a specific active thesis for the current user's department,
     * used for a special type of extension request (`verlaengerung_other`).
     *
     * @return mysqli_result The raw result object from the database query.
     */
    public function getThesesOther(): bool|mysqli_result
    {
        global $userdata, $request;
        $sql = "SELECT a.*, concat(sup.firstname, ' ', sup.lastname) AS betreuer_name 
            FROM lehre__abschlussarbeiten a
            JOIN user sup ON a.betreuer = sup.username
            WHERE a.active = ?
              AND a.verlaengerung_typ = ?
              AND a.status < ?
              AND a.lehrstuhl = ?
              AND a.id = ?";

        $params = [
            1,
            2,
            3,
            $userdata['org'],
            $request['db']['verlaengerung_other']
        ];

        return $this->db->execute_query($sql, $params);
    }

    /**
     * Approves a thesis extension from the department side.
     *
     * This function updates a thesis record to approve an extension,
     * setting the extension type, reason, and new submission date.
     *
     * @return void
     */
    public function updateExtensionChair(): void
    {
        global $request, $userdata;
        $extension_reason = htmlspecialchars_decode((string)($request['db']['verlaengerung_begruendung']));

        $sql = "UPDATE lehre__abschlussarbeiten 
            SET verlaengerung_typ = ?, 
                verlaengerung_begruendung = ?,
                verlaengerung_req = ?,
                edited_by = ?
            WHERE active = ? 
              AND lehrstuhl = ? 
              AND id = ?";

        $params = [
            2,
            $extension_reason,
            $request['db']['verlaengerung_req'],
            $userdata['id'],
            1,
            $userdata['org'],
            $request['db']['verlaengerung']
        ];

        $this->db->execute_query($sql, $params);
    }

    /**
     * Submits a student's request for a thesis extension.
     *
     * This function updates a thesis record with the details of an extension
     * request from a student, including the reason, new date, and attachment filename.
     *
     * @param string $filename The name of the uploaded attachment file.
     * @return void
     */
    public function updateExtensionStudent(string $filename): void
    {
        global $request, $userdata;
        $sql = "UPDATE lehre__abschlussarbeiten 
            SET verlaengerung_begruendung = ?,
                verlaengerung_req = ?,
                verlaengerung_req_date = ?,
                verlaengerung_typ = ?,
                edited_by = ?,
                verlaengerung_attest = ?
            WHERE active = ?
              AND matrikel = ?
              AND id = ?";

        $params = [
            $request['db']['verlaengerung_begruendung'],
            $request['db']['verlaengerung_req'],
            (new DateTime())->format('Y-m-d'),
            $request['db']['verlaengerung_typ'],
            $userdata['id'],
            $filename,
            1,
            $userdata['matrikel'],
            $request['db']['verlaengerung']
        ];

        $this->db->execute_query($sql, $params);
    }

    /**
     * Adds a comment to a special thesis extension.
     *
     * This function updates the comment for a thesis related to a special
     * extension request (`verlaengerung_other`).
     *
     * @return void
     */
    public function updateExtensionOther(): void
    {
        global $request, $userdata;
        $sql = "UPDATE lehre__abschlussarbeiten 
            SET verlaengerung_comment = ?
            WHERE active = ?
              AND lehrstuhl = ?
              AND id = ?";

        $params = [
            $request['db']['comment'],
            1,
            $userdata['org'],
            $request['db']['verlaengerung_other']
        ];

        $this->db->execute_query($sql, $params);
    }

    /**
     *  Dispatches various database operations for a thesis, typically for deletion.
     *  Based on the query_number, this function will either:
     *  1: Fetch a thesis to verify it can be deleted.
     *  2: Update the status of a thesis.
     *  3: Deactivate (soft delete) a thesis.
     *
     * @param array<string, mixed> $request Request data containing delete parameters
     * @param array<string, mixed> $userdata User data containing org and id
     * @param int $query_number Query type identifier (1-3)
     * @param int|null $additional_param Additional parameter for status updates
     * @return array<string, mixed>|bool|string Thesis data array, boolean result, or 'error' string
     */
    public function queryDelete($request, $userdata, $query_number, $additional_param = null): array|bool|string
    {
        if ($query_number == 1) {
            // Fetches a thesis to verify it exists and is eligible for deletion.
            $sql = "SELECT a.*, concat(sup.firstname, ' ', sup.lastname) AS betreuer_name 
                FROM lehre__abschlussarbeiten a
                LEFT JOIN user sup ON a.betreuer = sup.username
                WHERE a.active = ? AND a.lehrstuhl = ? AND a.id = ? AND a.status < ?";

            $params = [1, $userdata['org'], $request['db']['delete'], 2];
            $result = $this->db->execute_query($sql, $params);

            return ($result->num_rows !== 1) ? 'error' : $result->fetch_assoc();
        }
        if ($query_number == 2) {
            // Updates the status of a thesis.
            $sql = "UPDATE lehre__abschlussarbeiten 
                SET status = ?, edited_by = ? 
                WHERE active = ? AND lehrstuhl = ? AND id = ?";

            $params = [$additional_param, $userdata['id'], 1, $userdata['org'], $request['db']['delete']];
            $this->db->execute_query($sql, $params);

            return true;
        }
        if ($query_number == 3) {
            // Deactivates (soft deletes) a thesis.
            $sql = "UPDATE lehre__abschlussarbeiten 
                SET active = 0, edited_by = ? 
                WHERE active = ? AND lehrstuhl = ? AND id = ?";

            $params = [$userdata['id'], 1, $userdata['org'], $request['db']['delete']];
            $this->db->execute_query($sql, $params);

            return true;
        }
        return 0;
    }

    /**
     * @param array<string, mixed> $request Request data containing thesis parameters
     * @param array<string, mixed> $userdata User data containing org, id, and ip
     * @param int $query_number Query type identifier (1-6)
     * @param int|null $additional_param Additional parameter for various operations
     * @return array<string, mixed>|bool|string Thesis data array, boolean result, or 'error' string
     */
    public function queryThesis($request, $userdata, $query_number, $additional_param = null): array|bool|string
    {
        if ($query_number == 1) {
            $ab_req = $this->db->execute_query("SELECT * FROM lehre__abschlussarbeiten WHERE id=? AND status=2 AND active AND lehrstuhl=?", [$request['db']['studentid'], $userdata['org']]);
            if ($ab_req->num_rows != 1) {
                return 'error';
            } else {
                return $ab_req->fetch_assoc();
            }

        }
        if ($query_number == 2) {
            $result = $this->db->execute_query("UPDATE lehre__abschlussarbeiten SET questionnaire_filled=1 WHERE id=?", [$additional_param]);
            return $result !== false;
        }
        if ($query_number == 3) {
            $result = $this->db->execute_query("INSERT INTO lehre__abschlussarbeiten_logs(thesis_id,user_id,action,ip) VALUES(?, ?, 'thesis_questionnaire_filled', ?)", [$additional_param, $userdata['id'], $userdata['ip']]);
            return $result !== false;
        }
        if ($query_number == 4) {
            $req_ab = $this->db->query("SELECT * FROM lehre__abschlussarbeiten WHERE id='" . $request['db']['studentid'] . "' AND status=2 AND active AND lehrstuhl='" . $userdata['org'] . "'");
            if ($req_ab instanceof mysqli_result) {
                if ($req_ab->num_rows != 1) {
                    return 'error';
                } else {
                    //return $req_ab->fetch_assoc();
                    $row = $req_ab->fetch_assoc();
                    return $row !== false ? $row : 'error';
                }
            }
            return 'error';
        }
        if ($query_number == 5) {
            $result = $this->db->execute_query("UPDATE lehre__abschlussarbeiten SET exposeconfirmation = 1 WHERE id = ?", [$additional_param]);
            return $result !== false;
        }
        if ($query_number == 6) {
            $data = $this->db->query("SELECT * FROM lehre__abschlussarbeiten a" . " WHERE a.id='" . $additional_param . "' AND a.active AND a.lehrstuhl='" . $userdata['org'] . "' AND a.status<3");
            if ($data instanceof mysqli_result) {
                if ($data->num_rows != 1) {
                    return 'error';
                } else {
                    $row =  $data->fetch_assoc();
                    return $row !== false ? $row : 'error';
                }
            }

            return 'error';
        }
        return false;
    }

    /**

     * @param array<string, mixed> $request Request data containing questionnaire parameters
     * @param array<string, mixed> $userdata User data
     * @param int $query_number Query type identifier (1-4)
     * @param int|array<string>|null $additional_param Additional parameter for various operations
     * @return mysqli_result|bool Query result or boolean success/failure
     */
    public function queryQuestionnaire($request, $userdata, $query_number, $additional_param = null): mysqli_result|bool
    {
        $result = false;

        if ($query_number == 1) {
            $result =  $this->db->execute_query("SELECT
            g.id as goalid, g.goal as goal,
            o.id as objectiveid, o.objective as objective,
            q.id as questionid, q.question as question,
            q.option0, q.option1, q.option2, q.option3, q.option4
            FROM lehre__questionnaire_questions q
            LEFT JOIN lehre__questionnaire_objectives o ON q.objective_id=o.id
            LEFT JOIN lehre__questionnaire_goals g ON g.id=o.goal
            LEFT JOIN lehre__abschlussarbeiten_studiengang stud ON FIND_IN_SET(q.id, stud.questions)
            WHERE q.active AND stud.id=?
            ORDER BY g.id, o.id", [$additional_param]);
        } elseif ($query_number == 2) {
            $result = $this->db->execute_query("SELECT * FROM `lehre__questionnaire_answers` WHERE thesis_id=?", [$additional_param]);
        } elseif ($query_number == 3) {
            $result = $this->db->execute_query("DELETE FROM lehre__questionnaire_answers WHERE thesis_id=?", [$additional_param]);
        } elseif ($query_number == 4) {
            $result = $this->db->query("INSERT INTO lehre__questionnaire_answers (thesis_id, question_id, answer) VALUES " . join(",", $additional_param));
        }
        return $result;
    }

    /**
     * Gets the required teaching load for a department.
     *
     * This fetches the required teaching load (`deputat_req`) value for the
     * specified user's department (`lehrstuhl`).
     *
     * @param array<string, mixed> $userdata User data containing org
     * @return array<string, mixed>|null Deputat requirement data or null if not found
     */
    public function queryDeputat($userdata)
    {
        $sql = "SELECT deputat_req FROM lehrstuhl WHERE id = ?";
        return $this->db->execute_query($sql, [$userdata['org']])->fetch_assoc();
    }

    /**
     *  Gets authorized examiners for specific study programs.
     *
     *  This finds all users who are authorized to examine theses
     *  for a given list of study programs.
     *
     * @param string $student_current_studies_string Comma-separated study program IDs
     * @return array<string, string>|bool Array of username => fullname pairs, or false if none found
     */
    public function queryPruefberechtigte($student_current_studies_string)
    {
        //        $pruefberechtigte = [];
        //        $examiner_query = $this->db->query("SELECT u.username, concat(u.firstname, ' ', u.lastname) AS fullname FROM user u" .
        //            " JOIN lehre__pruefberechtigte p ON p.user_id=u.id" .
        //            " WHERE p.studiengang_id IN (" . $student_current_studies_string . ")");
        //        if ($examiner_query->num_rows < 1) {
        //            return false;
        //        } else {
        //            while ($row = $examiner_query->fetch_assoc()) {
        //                $pruefberechtigte[$row['username']] = $row['fullname'];
        //            }
        //            return $pruefberechtigte;
        //        }
        // If the input string is empty, there's nothing to query.
        if (empty($student_current_studies_string)) {
            return false;
        }

        // Convert the comma-separated string into an array of IDs.
        $study_ids = explode(',', $student_current_studies_string);

        // Create a string of '?' placeholders, one for each ID.
        $placeholders = implode(',', array_fill(0, count($study_ids), '?'));

        $sql = "SELECT u.username, concat(u.firstname, ' ', u.lastname) AS fullname 
            FROM user u
            JOIN lehre__pruefberechtigte p ON p.user_id = u.id
            WHERE p.studiengang_id IN ($placeholders)";

        $result = $this->db->execute_query($sql, $study_ids);

        if ($result->num_rows < 1) {
            return false;
        }

        $pruefberechtigte = [];
        while ($row = $result->fetch_assoc()) {
            $pruefberechtigte[$row['username']] = $row['fullname'];
        }

        return $pruefberechtigte;
    }

    /**
     * @param array<string, mixed> $request Request data containing thesis details
     * @param array<string, mixed> $userdata User data containing id, org, username
     * @param array<int, int> $ab_type_duration Duration mapping for thesis types
     * @param array<int, string> $ab_duration_unit Duration unit mapping for thesis types
     * @param array<string, mixed> $student_found Student data from database
     * @param bool $meldung_required Whether Meldung is required
     * @param bool $zulassung_required Whether Zulassung is required
     * @return string|array<string, mixed> 'error' string or array with thesis creation data
     */
    public function queryThesisCreateForm($request, $userdata, $ab_type_duration, $ab_duration_unit, $student_found, $meldung_required, $zulassung_required): string|array
    {
        global $time, $ip;

        // Set default values
        $request['db']['comp_name'] ??= "";
        $request['db']['comp_op'] ??= "";
        $request['db']['comp_type'] ??= "";
        $request['db']['comp_sup_name'] ??= "";
        $request['db']['comp_sup_mail'] ??= "";
        $request['db']['comp_coll'] = ($request['db']['comp_coll'] == '1') ? 1 : 0;
        $request['db']['ext_uni'] = ($request['db']['ext_uni'] == '1') ? 1 : 0;
        $request['db']['ext_uni_name'] ??= "";
        $request['db']['ext_sup_name'] ??= "";
        $request['db']['ext_sup_mail'] ??= "";
        $request['db']['sperrvermerk'] = (!empty($request['db']['sperrvermerk']) && $request['db']['sperrvermerk'] == '1') ? 1 : 0;
        $request['db']['language'] = $request['post']['language'] ?? 0; // 0: Both, 1: German, 2: English
        $request['db']['title_temp_de'] ??= '';

        // Calculate date values
        $date_beginn = (new DateTime($request['db']['date_beginn']))->format('Y-m-d');
        $date_end_DT = modify_date_regulations($date_beginn, $ab_type_duration[$request['db']['type']], $ab_duration_unit[$request['db']['type']]);
        $date_end_adj = adjust_thesis_date_to_working_day($date_end_DT, $request['post']['type']);
        $date_end = $date_end_adj ? $date_end_adj->format('Y-m-d') : null;

        // Fetch supervisor data
        $supervisor_data = get_tum_credentials($request['db']['betreuer_arbeit']);
        $supervisor_data_2 = get_tum_credentials($request['db']['betreuer_arbeit_2']);

        if ($supervisor_data === $supervisor_data_2) {
            $supervisor_data_2 = null;
        }

        // Handle Prüfer (examiners)
        $pruefer2 = (!empty($request['db']['pruefer_2']) && $request['db']['pruefer_2'] !== $request['db']['pruefer_1'])
            ? $request['db']['pruefer_2']
            : null;

        $status = (!$meldung_required && !$zulassung_required) ? 2 : 1;

        $student_approved = !$meldung_required ? 1 : 0;

        // Change log entry
        $change_str_create = "created by " . $userdata['username'] . " on " . $time . " from " . $ip;

        // Execute query using execute_query()
        $this->db->execute_query(
            "INSERT INTO lehre__abschlussarbeiten (
            status, student_approved, edited_by, lehrstuhl, matrikel, lastname, firstname, student_mail, 
            type, title_temp_de, title_temp, language, betreuer, betreuer_2, pruefer_1, pruefer_2, 
            date_beginn, date_end, sperrvermerk, cooperative, company_name, company_operate, 
            company_type, comp_sup_name, comp_sup_mail, external_uni, ext_uni_name, ext_sup_name, ext_sup_mail, change_history
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $status,
                $student_approved,
                $userdata['id'], $userdata['org'], $student_found['matrikel'], $student_found['lastname'],
                $student_found['firstname'], $student_found['mail'], $request['db']['type'],
                $request['db']['title_temp_de'], $request['db']['title_temp'], $request['db']['language'],
                $supervisor_data['id'] ?? $userdata['username'],
                $supervisor_data_2['id'] ?? null,
                $request['db']['pruefer_1'], $pruefer2,
                $date_beginn, $date_end, $request['db']['sperrvermerk'],
                $request['db']['comp_coll'], $request['db']['comp_name'],
                $request['db']['comp_op'], $request['db']['comp_type'],
                $request['db']['comp_sup_name'],$request['db']['comp_sup_mail'], $request['db']['ext_uni'], $request['db']['ext_uni_name'],
                $request['db']['ext_sup_name'], $request['db']['ext_sup_mail'],
                $change_str_create
            ]
        );

        // Get inserted ID
        $myid = $this->db->insert_id;

        if ($myid > 0) {
            return [
                'id' => $myid,
                'supervisor_data' => $supervisor_data,
                'supervisor_data_2' => $supervisor_data_2,
                'external_uni' => $request['db']['ext_uni'],
                'pruefer_2' => $pruefer2
            ];
        } else {
            return 'error';
        }
    }

    /**
     *  Gets thesis data for a log entry.
     *
     *  This function fetches a single thesis record by its ID, including
     *  the supervisor's name and the department's short name.
     *
     * @param int $myid Thesis ID
     * @return array<string, mixed>|null Thesis data with supervisor and chair info, or null if not found
     */
    public function queryThesisLog($myid): false|array|null
    {
        $sql = "SELECT a.*, concat(sup.firstname, ' ', sup.lastname) AS betreuer_name, l.shortname
            FROM lehre__abschlussarbeiten a
            LEFT JOIN user sup ON a.betreuer = sup.username
            JOIN lehrstuhl l ON l.id = a.lehrstuhl
            WHERE a.id = ?";

        return $this->db->execute_query($sql, [$myid])->fetch_assoc();
    }

    /**
     * Gets a student's thesis for cancellation.
     *
     * This function fetches a specific thesis for the currently logged-in student,
     * used during the cancellation (`Rückgabe`) process.
     *
     * @param array<string, mixed> $request Request data containing rueckgabe parameter
     * @param array<string, mixed> $userdata User data containing matrikel
     * @return mysqli_result|bool Query result or false on failure
     */
    public function getThesisforStudentRuckgabe($request, $userdata): mysqli_result|bool
    {
        $sql = "SELECT a.*, concat(sup.firstname, ' ', sup.lastname) AS betreuer_name, l.shortname
            FROM lehre__abschlussarbeiten a
            LEFT JOIN user sup ON a.betreuer = sup.username
            JOIN lehrstuhl l ON l.id = a.lehrstuhl
            WHERE a.id = ? AND a.matrikel = ?";

        $params = [$request['db']['rueckgabe'], $userdata['matrikel']];

        return $this->db->execute_query($sql, $params);
    }

    /**
     * Gets a student's thesis for final confirmation.
     *
     * This function fetches a specific thesis for the currently logged-in student,
     * used when they confirm the final submission details.
     *
     * @param array<string, mixed> $request Request data containing confirm_final parameter
     * @param array<string, mixed> $userdata User data containing matrikel
     * @return mysqli_result|bool Query result or false on failure
     */
    public function getThesisforStudentConfirmFinal(array $request, array $userdata): mysqli_result|bool
    {
        $sql = "SELECT a.*, concat(sup.firstname, ' ', sup.lastname) AS betreuer_name, l.shortname
            FROM lehre__abschlussarbeiten a
            LEFT JOIN user sup ON a.betreuer = sup.username
            JOIN lehrstuhl l ON l.id = a.lehrstuhl
            WHERE a.id = ? AND a.matrikel = ?";

        $params = [$request['db']['confirm_final'], $userdata['matrikel']];

        return $this->db->execute_query($sql, $params);
    }


    /**
     * Submits a student's request to cancel their thesis.
     *
     * This function updates a thesis record to flag it for cancellation (`Rückgabe`)
     * and saves the student's justification comment.
     *
     * @param array<string, mixed> $request Request data containing rueckgabe and comment
     * @param array<string, mixed> $userdata User data containing matrikel
     * @return mysqli_result|bool Query result or false on failure
     */
    public function studentReturnThesisQuery($request, $userdata): mysqli_result|bool
    {
        $sql = "UPDATE lehre__abschlussarbeiten 
            SET return_topic_requested = ?, return_justification = ? 
            WHERE id = ? AND matrikel = ?";

        $params = [
            1,
            $request['db']['comment'],
            $request['db']['rueckgabe'],
            $userdata['matrikel']
        ];

        $this->db->execute_query($sql, $params);
        return true;
    }

    /**
     *  Gets people involved in a thesis cancellation.
     *
     *  This function fetches the student's email and the last editor's username
     *  for a specific thesis, used for notifications during a cancellation (`Rückgabe`).
     *
     * @param array<string, mixed> $request Request data containing rueckgabe parameter
     * @param array<string, mixed> $userdata User data
     * @return mysqli_result|bool Query result with involved people or false on failure
     */
    public function studentReturnThesisGetInvolved($request, $userdata): mysqli_result|bool
    {
        $sql = 'SELECT t.student_mail, s.username 
            FROM lehre__abschlussarbeiten t 
            JOIN user s ON s.id = t.edited_by
            WHERE t.id = ?';

        $params = [$request['db']['rueckgabe']];
        return $this->db->execute_query($sql, $params);
    }

    /**
     *  This function fetches the uploaded filename and student name for a specific thesis,
     *  verifying ownership via the student's matriculation number.
     *
     * @param array<string, mixed> $request Request data containing download_thesis parameter
     * @param array<string, mixed> $userdata User data containing matrikel
     * @return mysqli_result|bool Query result with file info or false on failure
     */
    public function studentDownloadThesisFileQuery($request, $userdata): mysqli_result|bool
    {
        $sql = "SELECT uploaded_file, firstname, lastname 
            FROM lehre__abschlussarbeiten 
            WHERE id = ? AND matrikel = ?";

        $params = [$request['db']['download_thesis'], $userdata['matrikel']];
        return $this->db->execute_query($sql, $params);
    }

    /**

     * @return array<array<string, mixed>> Array of thesis data for the student
     */
    public function getStudentTheses(): array
    {
        global $userdata;

        $sql = "SELECT a.*, l.shortname, concat(sup.firstname, ' ', sup.lastname) AS betreuer_name
            FROM lehre__abschlussarbeiten a
            LEFT JOIN user sup ON a.betreuer = sup.username
            JOIN user u ON a.matrikel = u.matrikel
            JOIN lehrstuhl l ON a.lehrstuhl = l.id
            WHERE a.active = ? AND u.id = ?";

        $params = [1, $userdata['id']];
        return $this->db->execute_query($sql, $params)->fetch_all(MYSQLI_ASSOC);
    }

    /**
     *  This function fetches comprehensive details for a specific thesis
     *  to be approved by the student.
     *
     * @param int $thesis_id Thesis ID
     * @param int $user_id User ID
     * @return mysqli_result|bool Query result with thesis approval data or false on failure
     */
    public function getThesisforStudentApprove($thesis_id, $user_id): mysqli_result|bool
    {
        $sql = "SELECT a.*, t.ansprechpartner_mail, t.ft_ranking as ft_ranking_cond, 
                   l.name as lsname, concat(sup.firstname, ' ', sup.lastname) AS betreuer_name
            FROM lehre__abschlussarbeiten a
            JOIN user stu ON a.matrikel = stu.matrikel
            LEFT JOIN user sup ON a.betreuer = sup.username
            JOIN lehre__abschlussarbeiten_studiengang t ON a.type = t.id
            JOIN lehrstuhl l ON a.lehrstuhl = l.id
            WHERE a.active = ? AND stu.id = ? AND a.id = ? AND a.student_approved=0";

        $params = [1, $user_id, $thesis_id];
        return $this->db->execute_query($sql, $params);
    }

    /**
     *  This function updates the thesis record with the student's final approval
     *  and survey answers. It may also update the thesis status if admission
     *  is not required.
     *
     * @param array<string, mixed> $stud_ab Student thesis data
     * @return mysqli_result|bool Query result or false on failure
     */
    public function ApproveThesis($stud_ab): mysqli_result|bool
    {
        global $userdata, $request, $date_today;

        // Prepare variables from the request
        $absolventenfeier = ($request['post']['absolventenfeier'] == 1) ? 1 : 0;
        $einstieg_beruf = ($request['post']['einstieg_beruf'] == 1) ? 1 : 0;
        $ft_ranking = 0;
        if ($stud_ab['ft_ranking_cond'] == 1) {
            $ft_ranking = ($request['post']['ft_ranking'] == 1) ? 1 : 0;
        }

        $change_str = "<br />" . vars('student_approved') . " " . $userdata['id'] . " (" . $userdata['lastname'] . ")" . vars('on') . " " . $date_today;

        // Start building the query parts and parameters
        $set_clauses = [
            'student_approved = ?',
            'absolventenfeier = ?',
            'einstieg_beruf = ?',
            'ft_ranking = ?',
            'change_history = if(change_history is null, ?, concat(change_history, ?))'
        ];

        $params = [1, $absolventenfeier, $einstieg_beruf, $ft_ranking, $change_str, $change_str];

        // Conditionally add the status update
        if (isset($stud_ab['zulassung_required']) && !$stud_ab['zulassung_required']) {
            $set_clauses[] = "status = ?";
            $params[] = 2;
        }

        // Assemble the final SQL query
        $sql = "UPDATE lehre__abschlussarbeiten SET " . implode(', ', $set_clauses) . " WHERE active = ? AND id = ?";

        // Add the WHERE parameters
        $params[] = 1;
        $params[] = $request['db']['student_approve'];

        $this->db->execute_query($sql, $params);

        return true;
    }

    /**
     *  This function fetches a specific thesis record, verifying ownership
     *  by matching the thesis ID with the student's matriculation number.
     *
     * @param int $thesisId Thesis ID
     * @param int $userId User matriculation number
     * @return mysqli_result|bool Query result with thesis data or false on failure
     */
    public function getThesisByIdAndMatriNum(int $thesisId, int $userId): mysqli_result|bool
    {
        $sql = "SELECT a.*, concat(sup.firstname, ' ', sup.lastname) AS betreuer_name, l.shortname
            FROM lehre__abschlussarbeiten a
            LEFT JOIN user sup ON a.betreuer = sup.username
            JOIN lehrstuhl l ON l.id = a.lehrstuhl
            WHERE a.id = ? AND a.matrikel = ?";

        $params = [$thesisId, $userId];
        return $this->db->execute_query($sql, $params);
    }

    /**
     * @param string $filename Uploaded filename
     * @param int $version Thesis version number
     * @return bool True on success, false on failure
     */
    public function updateThesis($filename, $version): bool
    {
        global $request, $userdata, $time;

        $id = $request['db']['upload_thesis'];
        $matrikel = $userdata['matrikel'];

        $last_upload = $time;
        $additional_data_link = $request['db']['sync_n_share'];

        $query = "UPDATE lehre__abschlussarbeiten 
                    SET last_upload = ?, 
                        uploaded_file = ?, 
                        thesis_version = ?, 
                        additional_data_link = ? 
                    WHERE id = ? AND matrikel = ?";

        $stmt = $this->db->prepare($query);

        return $stmt->execute([
           $last_upload,
           $filename,
           $version,
           $additional_data_link,
           $id,
           $matrikel,
        ]);
    }

    /*public function updateConfirmFinal($request, $userdata, $date_submission, $version, )
    {
        return $this->db->query("UPDATE lehre__abschlussarbeiten SET date_abgabe='" . $date_submission . "', thesis_version = '" . $version . "' WHERE id = " . $request['db']['confirm_final'] . " AND matrikel = " . $userdata['matrikel']);
    }*/

    /**
 * @param array<string, mixed> $request Request data containing confirm_final parameter
     * @param array<string, mixed> $userdata User data containing matrikel
     * @param string $date_submission Submission date
     * @param int $version Thesis version number
     * @param string $filename Uploaded filename
     * @param string $link Additional data link
     * @return bool True on success, false on failure
     */
    public function updateConfirmFinal(array $request, array $userdata, string $date_submission, int $version, string $filename, string $link): bool
    {
        $id = $request['db']['confirm_final'];
        $matrikel = $userdata['matrikel'];
        $last_upload = time(); // or pass $time if defined globally

        $query = "UPDATE lehre__abschlussarbeiten 
              SET date_abgabe = ?, 
                  thesis_version = ?, 
                  uploaded_file = ?, 
                  last_upload = ?, 
                  additional_data_link = ?
              WHERE id = ? AND matrikel = ?";

        $stmt = $this->db->prepare($query);
        return $stmt->execute([
            $date_submission,
            $version,
            $filename,
            $last_upload,
            $link,
            $id,
            $matrikel,
        ]);
    }
}
