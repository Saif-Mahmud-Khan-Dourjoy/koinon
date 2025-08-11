<?php

namespace koinon\lehrdeputat\model;

use DateTime;
use koinon\models\common\Semester;
use Rector\Exception\NotImplementedYetException;

class LehrdeputatApplicationRound
{
    public function __construct(
        public int       $id,
        public Semester  $semester,
        public ?string   $name,
        public ?string   $sorted_name,
        public ?DateTime $startTime,
        public ?DateTime $endTime,
        public bool      $hasStarted,
    ) {
    }

    public static function new(): LehrdeputatApplicationRound
    {
        // TODO
        throw new NotImplementedYetException("LehrdeputatApplicationRound cannot be created yet");
    }

    /**
     * @return LehrdeputatApplicationRound[]
     */
    public static function findRoundsToStart(): array
    {
        global $db, $time;
        $query_result = $db->execute_query(
            "SELECT * FROM lehrdeputat__round WHERE active AND !started AND timestarting < ?",
            [$time]
        );
        $result = [];
        while ($row = $query_result->fetch_assoc()) {
            $result[] = LehrdeputatApplicationRound::fromRow($row);
        }

        return $result;
    }

    /**
     * @param array{
     *     id: int,
     *     semesterid: int,
     *     name: string,
     *     sorted_name: string,
     *     timestarting: int,
     *     timelimit: int,
     *     started: bool
     * } $row
     * @return LehrdeputatApplicationRound|null
     */
    public static function fromRow(array $row): ?LehrdeputatApplicationRound
    {
        $semester = Semester::fromId($row['semesterid']);
        if (!$semester) {
            return null;
        }
        return new LehrdeputatApplicationRound(
            $row['id'],
            $semester,
            $row['name'],
            $row['sorted_name'],
            // todo: replace with datetime::fromtimestamp when upgrading to php 8.4
            db_datetime(date('Y-m-d H:i:s', $row['timestarting'])),
            db_datetime(date('Y-m-d H:i:s', $row['timelimit'])),
            $row['started'],
        );
    }

    public function edit(): void
    {
        // TODO: edit in place and in db
        throw new NotImplementedYetException("LehrdeputatApplicationRound cannot be edited yet");
    }

    public function remove(): void
    {
        global $db;
        $db->execute_query("UPDATE lehrdeputat__round SET active=0 WHERE id=?", [$this->id]);
    }

    public function start(): void
    {
        if (!$this->shouldStart()) {
            return;
        }

        global $db, $userdata, $url, $time;

        $db->execute_query("UPDATE lehrdeputat__round SET started=1 WHERE id=?", [$this->id]);

        // import obligors when a new application round starts (key relation: source__persons <-> user <-> lehrdeputat__user)
        // TODO 'PL' is removed from the RoleID, but can be re-inputted varying from new info
        $db->execute_query("
        INSERT IGNORE INTO user (username, firstname, lastname, contact_mail, org)
        SELECT
        source__persons.tumID,
        source__persons.name_given,
        source__persons.name_family,
        source__persons.email,
        lehrstuhl.lrz
            FROM source__persons
            JOIN source__person2org ON source__persons.personID=source__person2org.personID
            JOIN lehrstuhl ON source__person2org.orgUnitID=lehrstuhl.tumonline_orgid
            WHERE source__person2org.roleID IN ('PR','WM', 'WD', 'LP', 'LA') AND lehrstuhl.deputat_req=1
        ");


        // Skip automated import for rounds that were imported via Excel sheet
        if ($db->execute_query("
        SELECT IF(EXISTS (
                SELECT 1 
                FROM lehrdeputat__round AS r
                INNER JOIN lehrdeputat__user AS u ON u.round_id = r.id
                WHERE r.id = $this->id AND r.started = 0
            ), false, true) AS result
    ")) {
            $db->execute_query("
            INSERT INTO lehrdeputat__user (lehrstuhl_id, round_id, user_id, amtsbezeichnung_id, lehrverpflichtung, edit, timestamp, change_history)
            SELECT
            lehrstuhl.id,
            ?,
            user.id,
            lehrdeputat__amtsbezeichnung.id,
            IF(lehrdeputat__amtsbezeichnung.standard_pflicht IS NOT NULL, lehrdeputat__amtsbezeichnung.standard_pflicht, 0),
            ?,
            ?,
            ''
            FROM source__persons
            JOIN source__person2org ON source__persons.personID=source__person2org.personID
            JOIN lehrstuhl ON source__person2org.orgUnitID=lehrstuhl.tumonline_orgid
            JOIN user ON source__persons.tumID=user.username
            LEFT JOIN lehrdeputat__amtsbezeichnung ON lehrdeputat__amtsbezeichnung.id=(CASE
                WHEN source__person2org.roleID='PR' THEN 1
                WHEN source__person2org.roleID='LA' THEN 5
                WHEN source__person2org.roleID='WM' THEN 6
                WHEN source__person2org.roleID='WD' THEN 6
                WHEN source__person2org.roleID='LP' THEN 7
                ELSE 0
            END)
            WHERE source__person2org.roleID IN ('PR','WM', 'WD', 'LP', 'LA') AND lehrstuhl.deputat_req=1
            ", [$this->id, $userdata['id'] ?? null, $time]);
        }



        // for the courses with groups
        $db->execute_query(
            "
            INSERT INTO lehrdeputat__veranstaltungen (lvnr, lehrstuhl_id, round_id, type, title, interdisciplinary, sto_vorgesehen, sws, block, old_block_calc, teilnehmer, comments, edit, timestamp, change_history) 
            SELECT
            source__course_group.uid,
            lehrstuhl.id,
            ?,
            IF(lv_category.id IS NOT NULL, lv_category.id, 1),
            CONCAT(source__course_lehrveranstaltungen.title_de, ' - ', source__course_group.name_de),
            null,
            null,
            source__course_lehrveranstaltungen.semester_hours,
            source__course_group.blockveranstaltung,
            null,
            source__course_group.registered_students,
            '',
            ?,
            ?,
            ''
            FROM source__course_group
            JOIN source__course_lehrveranstaltungen ON source__course_group.course_uid=source__course_lehrveranstaltungen.course_uid
            JOIN source__orgs ON source__course_lehrveranstaltungen.organisation_uid=source__orgs.org_num
            JOIN lehrstuhl ON source__orgs.org_id=(lehrstuhl.lrz COLLATE utf8mb4_unicode_ci)
            LEFT JOIN lv_category
            ON  CONCAT(',', lv_category.tumonline_short COLLATE utf8mb4_unicode_ci, ',') LIKE
                CONCAT('%,', source__course_lehrveranstaltungen.course_type_key, ',%')
            WHERE source__course_lehrveranstaltungen.semester_key=? AND lehrstuhl.deputat_req
            ",
            [$this->id, $userdata['id'] ?? null, $time, $this->semester->key]
        );
        // for the courses without any explicit groups
        $db->execute_query("
            INSERT INTO lehrdeputat__veranstaltungen (lvnr, lehrstuhl_id, round_id, type, title, interdisciplinary, sto_vorgesehen, sws, block, old_block_calc, teilnehmer, comments, edit, timestamp, change_history) 
            SELECT
            source__course_lehrveranstaltungen.course_uid,
            lehrstuhl.id,
            ?,
            lv_category.id,
            source__course_lehrveranstaltungen.title_de,
            null,
            null,
            source__course_lehrveranstaltungen.semester_hours,
            null,
            null,
            source__course_lehrveranstaltungen.number_of_student,
            '',
            ?,
            ?,
            ''
            FROM source__course_lehrveranstaltungen 
            JOIN source__orgs ON source__course_lehrveranstaltungen.organisation_uid=source__orgs.org_num
            JOIN lehrstuhl ON source__orgs.org_id=(lehrstuhl.lrz COLLATE utf8mb4_unicode_ci)
            LEFT JOIN lv_category
            ON  CONCAT(',', lv_category.tumonline_short COLLATE utf8mb4_unicode_ci, ',') LIKE
                CONCAT('%,', source__course_lehrveranstaltungen.course_type_key, ',%')
            WHERE semester_key=? AND 
            NOT EXISTS(SELECT 1 FROM source__course_group WHERE source__course_group.course_uid=source__course_lehrveranstaltungen.course_uid) AND lehrstuhl.deputat_req
            ", [$this->id, $userdata['id'] ?? null, $time, $this->semester->key]);

        // next, insert all the lv_user relations, first for lectureship data with group data included
        $db->execute_query("
        INSERT INTO lehrdeputat__lv_user (user_id, lv_id, percentage, edit)  
        SELECT  
            user.id,  
            lehrdeputat__veranstaltungen.id,  
            IF(semester_hours IS NOT NULL AND semester_hours > 0.01, semester_hours * 10, 0.01),  
            ?
        FROM source__course_lectureship_data  
        JOIN source__persons
            ON source__course_lectureship_data.person_uid=(source__persons.personID COLLATE utf8mb4_unicode_ci)  
        JOIN user
            ON source__persons.tumID=user.username  
        JOIN lehrdeputat__veranstaltungen
            ON (lehrdeputat__veranstaltungen.lvnr COLLATE utf8mb4_unicode_ci)=source__course_lectureship_data.group_uid  
        WHERE lehrdeputat__veranstaltungen.round_id=?
        AND source__course_lectureship_data.group_uid IS NOT NULL
        ", [$userdata['id'] ?? null, $this->id]);

        // set group ids to lehrveranstaltung ids
        $db->execute_query("
        UPDATE lehrdeputat__veranstaltungen
        JOIN source__course_group ON (lehrdeputat__veranstaltungen.lvnr COLLATE utf8mb4_unicode_ci)=source__course_group.uid
        SET lehrdeputat__veranstaltungen.lvnr=source__course_group.course_uid
        WHERE lehrdeputat__veranstaltungen.round_id=?
        ", [$this->id]);

        $db->execute_query("
        INSERT INTO lehrdeputat__lv_user (user_id, lv_id, percentage, edit)  
        SELECT  
        user.id,  
        lehrdeputat__veranstaltungen.id,
        IF(semester_hours IS NOT NULL AND semester_hours > 0.01, semester_hours * 10, 0.01),  
        ?
        FROM source__course_lectureship_data  
        JOIN source__persons ON source__course_lectureship_data.person_uid=(source__persons.personID COLLATE utf8mb4_unicode_ci)  
        JOIN user ON source__persons.tumID=user.username  
        JOIN lehrdeputat__veranstaltungen ON (lehrdeputat__veranstaltungen.lvnr COLLATE utf8mb4_unicode_ci)=source__course_lectureship_data.course_uid 
        WHERE lehrdeputat__veranstaltungen.round_id=?
        AND source__course_lectureship_data.group_uid IS NULL
        ", [$userdata['id'] ?? null, $this->id]);

        // renormalize semester hours -> percentages
        $db->execute_query("
        UPDATE lehrdeputat__lv_user
        JOIN lehrdeputat__veranstaltungen
            ON lehrdeputat__lv_user.lv_id=lehrdeputat__veranstaltungen.id
        JOIN (
            SELECT
            lehrdeputat__lv_user.lv_id as lv_id,
            SUM(lehrdeputat__lv_user.percentage) as sum
            FROM lehrdeputat__lv_user
            GROUP BY lehrdeputat__lv_user.lv_id
        ) totals
            ON totals.lv_id=lehrdeputat__lv_user.lv_id
        SET lehrdeputat__lv_user.percentage=lehrdeputat__lv_user.percentage/totals.sum
        WHERE lehrdeputat__veranstaltungen.round_id=?
        ", [$this->id]);

        // prepare to send out emails to everyone
        $db->execute_query("
        INSERT INTO email_queue (recipient, title, message, sent, send_date)
        SELECT
            source__persons.email,
            'Lehrdeputate: Neue Antragsrunde / Teaching Load: New Application Round',
            CONCAT('Sehr geehrte(r) ', source__persons.name_given, ' ', source__persons.name_family,
            ' / Dear ', source__persons.name_given, ' ', source__persons.name_family, ',', ?),
            0,
            CURRENT_DATE()
            FROM source__persons
            JOIN source__person2org ON source__persons.personID=source__person2org.personID
            JOIN lehrstuhl ON source__person2org.orgUnitID=lehrstuhl.tumonline_orgid
            WHERE source__person2org.roleID IN ('PR','WM', 'WD', 'LP', 'LA') AND lehrstuhl.deputat_req=1
        ", ["\n<br><br>" . content(211) . "\n<br><br>" .
            'Link zum Antragsrunde / Link to the application round: <a href="' . htmlspecialchars($url . 'de/Lehrdeputate/Erfassung/Verpflichtete/?r=' . $this->id) . '">Link</a>']);

        // TODO: this is completely broken, emails are just sent on the next cron job for now
        // if (!defined('cron')) {
        //     $cronPath = $_ENV['BASEFOLDER'] . '/cron/email_queue.php';
        //     exec("php $cronPath > /dev/null 2>&1 &");
        // }
        // otherwise, the email queue is the next task in line in the cron job anyway.
    }

    public function shouldStart(): bool
    {
        return !$this->hasStarted && $this->startTime < new DateTime();
    }
}
