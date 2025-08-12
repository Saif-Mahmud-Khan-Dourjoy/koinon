<?php

namespace koinon\projectstudies\models;

use DateTime;
use koinon\models\common\grade\Grade;
use koinon\models\common\grade\GradeType;
use koinon\models\common\grade\GradingScale;

class ProjectstudyStudent
{
    public string $matrikel;

    public function __construct(
        public int                       $id,
        public bool                      $student_approved,
        public bool                      $questionnaire_filled,
        public int                       $createdBy,
        public DateTime                  $last_edited,
        int                              $matrikel,
        public string                    $firstname,
        public string                    $lastname,
        public string                    $email,
        public ProjectstudyConfiguration $type,
        public ?Grade                    $grade,
        public ?Grade                    $presentation_grade,
        public bool                      $handed_in,
        public ?string                   $change_history,
        public ?string                   $thesis_uid,
    ) {
        $this->matrikel = sprintf("%08d", $matrikel);
    }

    public static function new(
        int                       $matrikel,
        string                    $firstname,
        string                    $lastname,
        string                    $mail,
        ProjectstudyConfiguration $configuration,
        int                       $created_by,
    ): ProjectstudyStudent {
        global $db;
        $db->execute_query(
            "INSERT INTO lehre__project_studies SET
                matrikel=?, firstname=?, lastname=?, student_mail=?, type=?, created_by=?",
            [$matrikel, $firstname, $lastname, $mail, $configuration->id, $created_by]
        );
        return ProjectstudyStudent::fromRow($db->execute_query(
            "SELECT *, studentid as student_id FROM lehre__project_studies WHERE studentid=?",
            [$db->insert_id]
        )->fetch_assoc());
    }

    /**
     * @param array{grade_id: int|null, grade: float|null, last_edited: string, student_id: int, student_approved: bool,
     *     questionnaire_filled: bool, created_by: int, matrikel: int, firstname: string, lastname: string,
     *     student_mail: string, presentation_grade: int|null, handed_in: bool, type: int, change_history: string,
     *     thesis_uid: string|null} $row
     * @return ProjectstudyStudent
     */
    public static function fromRow(array $row): ProjectstudyStudent
    {
        if (isset($row['grade_id'])) {
            $grade = Grade::byId($row['grade_id']);
        } elseif (isset($row['grade'])) {
            $grade = new Grade(
                -1,
                -1,
                (string)$row['grade'],
                (string)$row['grade'],
                (string)$row['grade'],
                new GradingScale('Unknown', '???'),
                null,
                $row['grade'] <= 4.0 ? GradeType::Positive : GradeType::Negative,
            );
        } else {
            $grade = null;
        }
        $last_edited = db_datetime($row['last_edited']);
        assert($last_edited !== null);
        $type = ProjectstudyConfiguration::byId($row['type']);
        assert($type !== null);
        return new ProjectstudyStudent(
            $row["student_id"],
            $row["student_approved"],
            $row['questionnaire_filled'],
            $row['created_by'],
            $last_edited,
            $row['matrikel'],
            $row['firstname'],
            $row['lastname'],
            $row['student_mail'],
            $type,
            $grade,
            Grade::byId($row['presentation_grade']),
            $row['handed_in'],
            $row['change_history'],
            $row['thesis_uid'],
        );
    }

    public function setGrade(Grade $grade, ?Grade $presentation_grade): void
    {
        global $db;
        $db->execute_query(
            "UPDATE lehre__project_studies SET grade_id=?, presentation_grade=? WHERE studentid=?",
            [$grade->id, $presentation_grade->id ?? null, $this->id]
        );
        $this->grade = $grade;
        $this->presentation_grade = $presentation_grade;
    }

    public function approve(Projectstudy $projectstudy): void
    {
        global $db;
        $db->execute_query(
            "UPDATE lehre__project_studies SET student_approved=1 WHERE active AND studentid=?",
            [$this->id]
        );
        $name = $this->firstname . ' ' . $this->lastname . ' (' . $this->matrikel . ')';
        $projectstudy->log(
            'student_approved',
            $this,
            text_de: sprintf(vars('projectstudy_student_approved', 'de'), $name),
            text_en: sprintf(vars('projectstudy_student_approved', 'en'), $name),
        );
    }

    public function value(string $key): ?string
    {
        return match ($key) {
            'type' => $this->type->toString(),
            'matrikel' => $this->matrikel,
            'firstname' => $this->firstname,
            'lastname' => $this->lastname,
            'email' => $this->email,
            'grade' => $this->grade?->toString(),
            'grade_presentation' => $this->presentation_grade?->toString(),
            'approved' => $this->student_approved ? '1' : '0',
            'questionnaire_filled' => $this->questionnaire_filled ? '1' : '0',
            default => null
        };
    }
}
