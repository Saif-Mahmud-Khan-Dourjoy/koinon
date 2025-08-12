<?php

namespace koinon\lehrauftraege\models;

use koinon\lehrauftraege\enums\LaStatus;
use koinon\models\common\CacheAll;
use koinon\models\common\user\School;
use Override;

/**
 * @phpstan-type LehrauftraegeRow array{ id: int,
 *      status: int,
 *      round_id: int,
 *      dozent_id: int,
 *      files: string|null,
 *      la_title: string,
 *      modul_nr: string,
 *      lehrveranstaltung_nr: string,
 *      studiengangs: string,
 *      sdgs: string,
 *      org_id: int,
 *      course_format: int,
 *      course_type: int,
 *      semester_term: string,
 *      sws: string|null,
 *      fachsemester: int|null,
 *      block: int|null,
 *      approval_reason: int|null,
 *      la_paid: int|null,
 *      funding_organization: int,
 *      initiative: string|null,
 *      kostenstelle: int|null,
 *      fonds: int|null,
 *      hourly_rate: int|null,
 *      comment: string|null,
 *      expenditure_forecast: int|null,
 *      extension_active: int,
 *      timestamp_files: int|null,
 *      change_history: string,
 *      applicant: int,
 *      credits: int|null,
 *      isInApplicantSchool: int,
 *      is_course_abroad_or_online: int|null
 *  }
 */
class Lehrauftraege extends CacheAll
{
    /**
     * @param array<int> $sdgs
     * @param array<int> $studiengangs
    */
    public function __construct(
        public int      $id,
        public LaStatus $status,
        public int      $round_id,
        public int      $dozent_id,
        public array    $files,
        public string   $la_title,
        public ?string   $modul_nr,
        public string   $lehrveranstaltung_nr,
        public array    $studiengangs,
        public array    $sdgs,
        public int      $org_id,
        public int      $course_format,
        public int      $course_type,
        public string   $semester_term,
        public ?string  $sws,
        public ?int     $fachsemester,
        public ?int     $block,
        public ?int     $approval_reason,
        public ?int     $la_paid,
        public int      $funding_organization,
        public ?string  $initiative,
        public ?int     $kostenstelle,
        public ?int     $fonds,
        public ?int     $hourly_rate,
        public ?string  $comment,
        public ?int     $expenditure_forecast,
        public int      $extension_active,
        public ?int     $timestamp_files,
        public string   $change_history,
        public int      $applicant,
        public ?int     $credits,
        public int     $isInApplicantSchool,
        public ?int    $is_course_abroad_or_online,
    ) {
    }
    /**
     * @param LehrauftraegeRow $row
     * @return Lehrauftraege
     */
    public static function fromRow(array $row): Lehrauftraege
    {
        return new Lehrauftraege(
            $row['id'],
            LaStatus::from($row['status']),
            $row['round_id'],
            $row['dozent_id'],
            $row['files'] ? explode(',', (string) $row['files']) : [],
            $row['la_title'],
            $row['modul_nr'],
            $row['lehrveranstaltung_nr'],
            $row['studiengangs'] ? explode(',', (string) $row['studiengangs']) : [],
            $row['sdgs'] ? explode(',', (string) $row['sdgs']) : [],
            $row['org_id'],
            $row['course_format'],
            $row['course_type'],
            $row['semester_term'],
            $row['sws'],
            $row['fachsemester'],
            $row['block'],
            $row['approval_reason'],
            $row['la_paid'],
            $row['funding_organization'],
            $row['initiative'],
            $row['kostenstelle'],
            $row['fonds'],
            $row['hourly_rate'],
            $row['comment'],
            $row['expenditure_forecast'],
            $row['extension_active'],
            $row['timestamp_files'],
            $row['change_history'],
            $row['applicant'],
            $row['credits'],
            $row['isInApplicantSchool'],
            $row['is_course_abroad_or_online'],
        );
    }

    public static function byId(int $id): Lehrauftraege
    {
        global $db;
        $query_result = $db->execute_query(" SELECT l.*,
            (
                SELECT GROUP_CONCAT(st.studiengang_id) 
                FROM lehrauftraege__studiengang st 
                WHERE st.lehrauftraege_id = l.id
            ) AS studiengangs
            FROM lehrauftraege__new l
            WHERE l.active AND l.id = ?", [$id]);
        $row = $query_result->fetch_assoc();
        return Lehrauftraege::fromRow($row);
    }

    #[Override]
    protected static function fetchAll(): array
    {
        global $db;
        $query_result = $db->execute_query("SELECT * FROM school_mgmt WHERE active = ?", [1]);
        $result = [];
        while ($row = $query_result->fetch_assoc()) {
            $result[$row['id']] = new School($row['id'], $row['name'], $row['abbreviation'], $row['org_num'], $row['org_id'], $row['email']);
        }
        return $result;
    }
}
