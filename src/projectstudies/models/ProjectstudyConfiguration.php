<?php

namespace koinon\projectstudies\models;

use koinon\models\common\CacheAll;
use koinon\models\common\duration\Duration;
use koinon\models\common\duration\DurationUnit;
use koinon\models\common\grade\GradingScale;
use koinon\models\common\Language;
use koinon\models\common\Location;
use koinon\models\common\study_program\Abschluss;
use koinon\models\common\study_program\Studiengang;
use koinon\models\common\user\Organization;
use Override;
use Stringable;

class ProjectstudyConfiguration extends CacheAll implements Stringable
{
    public bool $questionnaire_required;

    /**
     * @param int $id
     * @param Studiengang $studiengang
     * @param Abschluss $abschluss
     * @param string|null $module
     * @param string|null $exam_code
     * @param string|null $title_de
     * @param string|null $title_en
     * @param bool $school_office_approval_required
     * @param bool $student_approval_required
     * @param ProjectstudyExposeRequirement $expose_required
     * @param bool $questionnaire
     * @param bool $allow_multiple
     * @param ProjectstudyPresentationOptions $presentation
     * @param bool $team
     * @param bool $upload
     * @param ProjectstudyExaminerMode $examiner_required
     * @param int[] $questions
     * @param int|null $type_deputat
     * @param Duration|null $duration
     * @param GradingScale $grading_scale
     * @param Location|null $location
     * @param string|null $ansprechpartner
     * @param string|null $ansprechpartner_anschrift
     * @param string|null $ansprechpartner_mail
     * @param string|null $anmelder_declaration
     * @param bool $sdg_question
     */
    public function __construct(
        public readonly int                    $id,
        public Studiengang                     $studiengang,
        public Abschluss                       $abschluss,
        public ?string                         $module,
        public ?string                         $exam_code,
        public ?string                         $title_de,
        public ?string                         $title_en,
        public bool                            $school_office_approval_required,
        public bool                            $student_approval_required,
        public ProjectstudyExposeRequirement   $expose_required,
        public bool                            $questionnaire,
        public bool                            $allow_multiple,
        public ProjectstudyPresentationOptions $presentation,
        public bool                            $team,
        public bool                            $upload,
        public ProjectstudyExaminerMode        $examiner_required,
        public array                           $questions,
        public ?int                            $type_deputat,
        public ?Duration                       $duration,
        public GradingScale                    $grading_scale,
        public ?Location                       $location,
        public ?string                         $ansprechpartner,
        public ?string                         $ansprechpartner_anschrift,
        public ?string                         $ansprechpartner_mail,
        public ?string                         $anmelder_declaration,
        public bool                            $sdg_question,
    ) {
        $this->questionnaire_required = $questionnaire && count($this->questions) > 0;
    }

    public static function byId(?int $id): ?ProjectstudyConfiguration
    {
        return isset($id) ? ProjectstudyConfiguration::all()[$id] ?? null : null;
    }

    /**
     * @param array<string, mixed> $row
     * @return void
     */
    public static function new(array $row): void
    {
        global $db;
        $parameters = [];
        $fields = ['studiengang', 'abschlussid', 'module', 'exam_code', 'title_de', 'title_en', 'zulassung',
            'meldung', 'expose_required', 'questionnaire', 'allow_multiple', 'grading_scale', 'presentation', 'examiner',
            'team', 'duration_unit', 'duration', 'location', 'ansprechpartner', 'anschrift', 'ansprechpartner_mail',
            'anmelder_declaration', 'central_upload', 'sdg_question'];
        $row['exam_code'] = $row['exam_id'];
        $row['team'] = $row['allow_teams'];

        if (!$row['ps_has_duration']) {
            $row['duration_unit'] = null;
            $row['duration'] = null;
        }

        foreach ($fields as $field) {
            if ($row[$field] == '' && in_array($field, ['module', 'exam_code', 'title_de', 'title_en', 'anmelder_declaration'])) {
                $row[$field] = null;
            }
            $parameters[] = $row[$field];
        }
        $db->execute_query(
            "INSERT INTO lehre__project_studies_studiengang SET " .
            "studiengang=?,abschlussid=?,module=?,exam_code=?,title_de=?,title_en=?," .
            "zulassung=?,meldung=?,expose_required=?,questionnaire=?,allow_multiple=?,grading_scale_key=?," .
            "presentation=?,examiner=?,team=?,duration_unit=?,duration=?,location=?," .
            "ansprechpartner=?,anschrift=?,ansprechpartner_mail=?,anmelder_declaration=?,upload=?,sdg_question=?",
            $parameters
        );
    }

    /**
     * @return array<int, string>
     */
    public static function selections(): array
    {
        $result = [];
        foreach (self::all() as $configuration) {
            $result[$configuration->id] = $configuration->toString();
        }
        return $result;
    }

    public function toString(Language|null $lang = null): string
    {
        global $user_lang;
        if ($lang == null) {
            $lang = Language::from_string($user_lang);
        }
        if ($lang == null) {
            // absolute fall back
            $lang = Language::German;
        }
        $addons = [$this->module, $this->exam_code];
        $addons = array_filter($addons, fn ($addon) => $addon != null);
        $addon_module_or_exam = count($addons) > 0 ? (' (' . end($addons) . ')') : '';
        if ($lang == Language::German) {
            if ($this->title_de != null) {
                return $this->title_de . ' (' . $this->studiengang->name . ' ' . $this->abschluss->name . ', ' .
                    $this->abschluss->abschlussid . ')';
            }
            if ($this->abschluss->abschlussid == 98) {
                $addon_erasmus = '(Austauschprogramm)';
            } elseif ($this->abschluss->abschlussid == 91) {
                $addon_erasmus = '(EEP)';
            } else {
                $addon_erasmus = '';
            }
            return 'Projektarbeit ' . $addon_erasmus . ' ' . $this->studiengang->name . $addon_module_or_exam;
        } else { // $lang == Language::English
            if ($this->title_en != null) {
                return $this->title_en . ' (' . $this->studiengang->name . ' ' . $this->abschluss->name . ', ' .
                    $this->abschluss->abschlussid . ')';
            }
            if ($this->abschluss->abschlussid == 98) {
                $addon_erasmus = '(Exchange Program)';
            } elseif ($this->abschluss->abschlussid == 91) {
                $addon_erasmus = '(EEP)';
            } else {
                $addon_erasmus = '';
            }
            return 'Project Study ' . $addon_erasmus . ' ' . $this->studiengang->name . $addon_module_or_exam;
        }
    }

    /**
     * @return ProjectstudyConfiguration[]
     */
    #[Override]
    protected static function fetchAll(): array
    {
        global $db;
        $study_req = $db->execute_query("SELECT s.id as studiengang_id, s.name as studiengang_name,
            s.short as studiengang_short, s.pruefberechtigte as studiengang_pruefberechtigte,
            s.last_sync as studiengang_last_sync, s.kennzahl as studiengang_kennzahl,
            s.tumonline_id as studiengang_tumonline_id, s.org_id as studiengang_organization_id,
            s.buendel as studiengang_buendel, s.degree as studiengang_degree, abschluss.id as abschluss_id,
            abschluss.abschlussid as abschluss_abschlussid, abschluss.ab_name as abschluss_name,
            abschluss.exchange_prog as abschluss_exchange_prog, gradingscale.grading_scale_key as grading_scale_key,
            gradingscale.grading_scale_name as grading_scale_name,
            a.id, a.type_deputat, a.expose_required,
            a.questionnaire, a.questions, a.anschrift, a.ansprechpartner, a.ansprechpartner_mail, a.zulassung,
            a.allow_multiple, a.module, a.grading_scale_key, a.presentation, a.examiner, a.meldung, a.team, a.duration,
            a.duration_unit, a.title_de, a.title_en, a.exam_code, a.anmelder_declaration, a.location, a.upload,
            a.sdg_question, a.anschrift
            FROM lehre__project_studies_studiengang a
            LEFT JOIN studiengang s ON a.studiengang=s.id
            LEFT JOIN abschluss_mgmt abschluss ON abschluss.abschlussid = a.abschlussid
            LEFT JOIN (SELECT grading_scale_name, grading_scale_key FROM grading_sys GROUP BY grading_scale_key)
                gradingscale ON a.grading_scale_key = gradingscale.grading_scale_key
            WHERE s.active AND a.active GROUP BY a.studiengang,a.id ORDER BY a.studiengang ASC");
        $result = [];
        while ($row = $study_req->fetch_assoc()) {
            $last_sync = isset($row['studiengang_last_sync']) ? valid_date($row['studiengang_last_sync']) : null;
            if (!$last_sync) {
                $last_sync = null;
            }
            $studiengang = new Studiengang(
                $row['studiengang_id'],
                $row['studiengang_name'],
                $row['studiengang_short'],
                $row['studiengang_pruefberechtigte'],
                $last_sync,
                $row['studiengang_kennzahl'],
                $row['studiengang_tumonline_id'],
                new Organization($row['studiengang_organization_id']),
                $row['studiengang_buendel'],
                $row['studiengang_degree']
            );
            $abschluss = new Abschluss(
                $row['abschluss_id'],
                $row['abschluss_abschlussid'],
                $row['abschluss_name'],
                $row['abschluss_exchange_prog'],
            );
            if (isset($row['duration']) && isset($row['duration_unit'])) {
                $duration = new Duration(
                    DurationUnit::from($row['duration_unit']),
                    $row['duration'],
                );
            } else {
                $duration = null;
            }
            $grading_scale = new GradingScale(
                $row['grading_scale_key'],
                $row['grading_scale_name'],
            );
            $projectstudyConfiguration = new ProjectstudyConfiguration(
                $row['id'],
                $studiengang,
                $abschluss,
                $row['module'],
                $row['exam_code'],
                $row['title_de'],
                $row['title_en'],
                $row['zulassung'],
                $row['meldung'],
                ProjectstudyExposeRequirement::from($row['expose_required']),
                $row['questionnaire'],
                $row['allow_multiple'],
                ProjectstudyPresentationOptions::from($row['presentation']),
                $row['team'],
                $row['upload'],
                ProjectstudyExaminerMode::from($row['examiner']),
                (isset($row['questions']) && strlen((string) $row['questions']) > 0) ?
                    array_map(fn ($q) => intval($q), explode(',', (string)$row['questions'])) :
                    [],
                $row['type_deputat'],
                $duration,
                $grading_scale,
                Location::from($row['location']),
                $row['ansprechpartner'],
                $row['anschrift'],
                $row['ansprechpartner_mail'],
                $row['anmelder_declaration'],
                $row['sdg_question']
            );
            $result[$projectstudyConfiguration->id] = $projectstudyConfiguration;
        }
        return $result;
    }

    #[Override]
    public function __toString(): string
    {
        return $this->toString();
    }

    public function delete(): void
    {
        global $db;

        $db->execute_query("UPDATE lehre__project_studies_studiengang SET active=0 WHERE id=?", [$this->id]);
        $project_studies =
            $db->execute_query("SELECT studentid FROM lehre__project_studies WHERE type=?", [$this->id]);
        while ($project_study = $project_studies->fetch_assoc()) {
            $db->execute_query(
                "UPDATE lehre__project_studies SET active=0 WHERE studentid=?",
                [$project_study["studentid"]]
            );
            $db->execute_query(
                "UPDATE lehre__project_studies_link SET active=0 WHERE FIND_IN_SET(?, students)",
                [$project_study['studentid']]
            );
        }
    }

    /**
     * @param array<string, mixed> $row
     * @return void
     */
    public function update(array $row): void
    {
        global $db;
        $parameters = [];
        $fields = ['studiengang', 'abschlussid', 'module', 'exam_code', 'title_de', 'title_en', 'zulassung',
            'meldung', 'expose_required', 'questionnaire', 'allow_multiple', 'grading_scale', 'presentation', 'examiner',
            'team', 'duration_unit', 'duration', 'location', 'ansprechpartner', 'anschrift', 'ansprechpartner_mail',
            'anmelder_declaration', 'central_upload', 'sdg_question'];
        $row['exam_code'] = $row['exam_id'];
        $row['team'] = $row['allow_teams'];

        if (!$row['ps_has_duration']) {
            $row['duration_unit'] = null;
            $row['duration'] = $this->duration?->duration;
        }

        foreach ($fields as $field) {
            if ($row[$field] == '' && in_array($field, ['module', 'exam_code', 'title_de', 'title_en', 'anmelder_declaration'])) {
                $row[$field] = null;
            }
            $parameters[] = $row[$field];
        }
        $db->execute_query("UPDATE lehre__project_studies_studiengang SET " .
            "studiengang=?,abschlussid=?,module=?,exam_code=?,title_de=?,title_en=?," .
            "zulassung=?,meldung=?,expose_required=?,questionnaire=?,allow_multiple=?,grading_scale_key=?," .
            "presentation=?,examiner=?,team=?,duration_unit=?,duration=?,location=?," .
            "ansprechpartner=?,anschrift=?,ansprechpartner_mail=?,anmelder_declaration=?,upload=?,sdg_question=?
            WHERE id=?", [...$parameters, $this->id]);
    }

    public function hasStudentParticipated(int $matrikel): bool
    {
        global $db;
        $query_result = $db->execute_query("SELECT * FROM lehre__project_studies WHERE matrikel=? AND type=? AND active", [$matrikel, $this->id]);
        return $query_result->num_rows > 0;
    }
}
