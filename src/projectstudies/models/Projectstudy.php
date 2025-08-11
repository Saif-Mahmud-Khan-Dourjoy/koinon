<?php

namespace koinon\projectstudies\models;

use DateTime;
use koinon\models\common\cooperation\CompanyCooperation;
use koinon\models\common\cooperation\CompanyOperate;
use koinon\models\common\cooperation\CompanyType;
use koinon\models\common\cooperation\UniversityCooperation;
use koinon\models\common\Language;
use koinon\models\common\questionnaire\Questionnaire;
use koinon\models\common\questionnaire\QuestionnaireGoal;
use koinon\models\common\questionnaire\QuestionnaireObjective;
use koinon\models\common\questionnaire\QuestionnaireQuestion;
use koinon\models\common\user\Organization;
use koinon\models\common\user\User;
use koinon\models\common\user\UserType;
use koinon\projectstudies\mails\ProjectstudyAcceptedEmail;
use koinon\projectstudies\mails\ProjectstudyGradeConfirmedSchoolOfficeMail;
use koinon\projectstudies\mails\ProjectstudyGradeConfirmedStudentMail;
use koinon\projectstudies\mails\ProjectstudyRejectMail;
use koinon\projectstudies\mails\ProjectstudyUploadedExaminersMail;
use koinon\projectstudies\mails\ProjectstudyUploadedStudentsMail;
use PolyForm;

use function koinon\projectstudies\controllers\addChangedComment;
use function koinon\projectstudies\controllers\addChangedCommentStudent;

class Projectstudy
{
    public ProjectstudyStatus $status;
    public bool $all_students_approved = true;
    public bool $needs_school_office_approval = false;
    public bool $questionnaire_required = false;
    public bool $waiting_for_questionnaire = false;
    public ProjectstudyExposeRequirement $expose_required;
    public bool $waiting_for_expose_confirmation = false;
    public string $both_betreuer;
    public string $both_pruefer;
    public string $title;
    public bool $has_presentation = false;

    /**
     * @param int $id
     * @param int $status
     * @param int $chair_id
     * @param string $chair
     * @param User|null $betreuer_1
     * @param User|null $betreuer_2
     * @param User|null $pruefer_1
     * @param User|null $pruefer_2
     * @param ProjectstudyStudent[] $students
     * @param string $title_temp
     * @param string|null $title_en
     * @param string|null $title_de
     * @param DateTime $date_beginn
     * @param DateTime|null $date_due
     * @param DateTime|null $date_abgabe
     * @param DateTime|null $date_presentation
     * @param DateTime|null $date_grading
     * @param string|null $uploaded_file
     * @param bool $upload_final
     * @param DateTime|null $last_upload
     * @param string|null $additional_data_link
     * @param bool $expose_done
     * @param string|null $expose_file
     * @param ProjectstudyGradeConfirmationStatus $grade_confirmed
     * @param CompanyCooperation|null $companyCooperation
     * @param UniversityCooperation|null $universityCooperation
     * @param int|null $created_by
     * @param Language|null $language
     * @param string|null $betreuer_name
     */
    public function __construct(
        public int                                 $id,
        int                                        $status,
        public int                                 $chair_id,
        public string                              $chair,
        public ?User                               $betreuer_1,
        public ?User                               $betreuer_2,
        public ?User                               $pruefer_1,
        public ?User                               $pruefer_2,
        public array                               $students,
        public string                              $title_temp,
        public ?string                             $title_en,
        public ?string                             $title_de,
        public DateTime                            $date_beginn,
        public ?DateTime                           $date_due,
        public ?DateTime                           $date_abgabe,
        public ?DateTime                           $date_presentation,
        public ?DateTime                           $date_grading,
        public ?string                             $uploaded_file,
        public bool                                $upload_final,
        public ?DateTime                           $last_upload,
        public ?string                             $additional_data_link,
        public bool                                $expose_done,
        public ?string                             $expose_file,
        public ProjectstudyGradeConfirmationStatus $grade_confirmed,
        public ?CompanyCooperation                 $companyCooperation,
        public ?UniversityCooperation              $universityCooperation,
        public ?int                                $created_by,
        public ?Language                           $language,
        ?string                                    $betreuer_name,
    ) {
        $this->chair = html_entity_decode($this->chair);
        foreach ($students as $student) {
            if (!$student->student_approved && $student->type->student_approval_required) {
                $this->all_students_approved = false;
            }
            if ($student->type->school_office_approval_required) {
                $this->needs_school_office_approval = true;
            }
            if ($student->type->questionnaire_required) {
                $this->questionnaire_required = true;
            }
            if ($student->type->questionnaire_required && !$student->questionnaire_filled) {
                $this->waiting_for_questionnaire = true;
            }
            if ($student->type->presentation->value >= ProjectstudyPresentationOptions::UngradedPresentation->value) {
                $this->has_presentation = true;
            }
        }
        $this->expose_required = ProjectstudyExposeRequirement::from(
            max(array_map(fn (ProjectstudyStudent $student) => $student->type->expose_required->value, $students))
        );
        if ($this->expose_required == ProjectstudyExposeRequirement::Confirmation) {
            $this->waiting_for_expose_confirmation = !$this->expose_done;
        }
        if ($status == -1) {
            $this->status = ProjectstudyStatus::Denied;
        } elseif ($status == 3) {
            $this->status = ProjectstudyStatus::Graded;
        } elseif ($status == 4) {
            $this->status = ProjectstudyStatus::Archived;
        } elseif ($this->date_grading != null) {
            $this->status = ProjectstudyStatus::WaitingForGradeConfirmation;
        } elseif (!$this->all_students_approved) {
            $this->status = ProjectstudyStatus::WaitingForStudentApproval;
        } elseif ($status == 1) {
            $this->status = ProjectstudyStatus::WaitingForSchoolOfficeApproval;
        } else {
            $this->status = ProjectstudyStatus::InProgress;
        }
        if (isset($betreuer_name) && $betreuer_name != null && $betreuer_1 != null) {
            $this->betreuer_1 = new User(
                -1,
                $betreuer_name,
                null,
                null,
                null,
                $betreuer_name,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                UserType::Guest,
                Language::German,
                false,
            );
        }
        $betreuer_array = array_filter([$this->betreuer_1, $this->betreuer_2]);
        $names = array_map(fn ($betreuer) => $betreuer->fullname, $betreuer_array);
        $this->both_betreuer = join(', ', $names);

        $pruefer_array = array_filter([$this->pruefer_1, $this->pruefer_2]);
        $names = array_map(fn ($pruefer) => $pruefer->fullname, $pruefer_array);
        $this->both_pruefer = join(', ', $names);
        if ($this->both_pruefer == '') {
            $this->both_pruefer = '-';
        }
        if ($this->language == Language::German && isset($this->title_de)) {
            $this->title = $this->title_de;
        } elseif ($this->language == Language::English && isset($this->title_en)) {
            $this->title = $this->title_en;
        } else {
            $this->title = $this->title_temp;
        }
    }

    /**
     * @param Organization $chair
     * @param User|null $betreuer_1
     * @param User|null $betreuer_2
     * @param User|null $pruefer_1
     * @param User|null $pruefer_2
     * @param ProjectstudyStudent[] $students
     * @param string $title_temp
     * @param DateTime $date_beginn
     * @param DateTime|null $date_due
     * @param CompanyCooperation|null $company_cooperation
     * @param UniversityCooperation|null $university_cooperation
     * @return Projectstudy
     */
    public static function new(
        Organization           $chair,
        ?User                  $betreuer_1,
        ?User                  $betreuer_2,
        ?User                  $pruefer_1,
        ?User                  $pruefer_2,
        array                  $students,
        string                 $title_temp,
        DateTime               $date_beginn,
        ?DateTime              $date_due,
        ?CompanyCooperation    $company_cooperation,
        ?UniversityCooperation $university_cooperation,
    ): Projectstudy {
        global $db, $userdata;
        $db->execute_query("INSERT INTO lehre__project_studies_link (status, chair, betreuer_1, betreuer_2,
                        pruefer_1, pruefer_2, students, title_temp, date_beginn, date_due, cooperative, company_name,
                        company_operate, company_type, ext_uni, ext_uni_name, ext_uni_sup_name, ext_uni_sup_mail, created_by)
                        VALUES (1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", [
            $chair->lrz,
            $betreuer_1?->username, $betreuer_2?->username,
            $pruefer_1?->username, $pruefer_2?->username,
            // this one MUST exist
            join(',', array_map(fn ($student) => (string)$student->id, $students)),
            $title_temp,
            $date_beginn->format('Y-m-d'),
            $date_due?->format('Y-m-d'),
            (int)($company_cooperation != null),
            $company_cooperation->company_name ?? null,
            $company_cooperation->company_operate->value ?? null,
            $company_cooperation->company_type->value ?? null,
            (int)($university_cooperation != null),
            $university_cooperation->name ?? null,
            $university_cooperation->supervisor ?? null,
            $university_cooperation->supervisor_email ?? null,
            $userdata['id']
        ]);
        $projectstudy = Projectstudy::byId($db->insert_id);
        assert($projectstudy != null);
        return $projectstudy;
    }

    public static function byId(int $id): ?Projectstudy
    {
        $projectstudies = Projectstudy::byQuery("projectstudy.id=?", [$id]);
        if (count($projectstudies) != 1) {
            return null;
        }
        return $projectstudies[0];
    }

    /**
     * get all project studies matching the query. You are encouraged to use bound SQL parameters in the query, just
     * use them as normal and pass the values in the $parameters array.
     * @param literal-string $selection
     * @param (string|int|bool)[] $parameters
     * @return Projectstudy[]
     */
    public static function byQuery(string $selection, array $parameters): array
    {
        global $db;
        // the main idea here is to make sure we only do a small amount of total requests.
        // 1. get all the project studies and fetch the associated chair name at the same time
        // 2. Get all the students' data and the users' data in two separate requests
        // 3. put everything together
        $projectstudies = $db->execute_query(
            "SELECT
            projectstudy.*,
            lehrstuhl.name as lehrstuhl_name,
            lehrstuhl.id as lehrstuhl_id
            FROM lehre__project_studies_link projectstudy
            JOIN lehrstuhl ON projectstudy.chair = lehrstuhl.id
            WHERE projectstudy.active AND $selection",
            $parameters
        )->fetch_all(MYSQLI_ASSOC);
        $student_ids = [];
        $usernames = [];
        foreach ($projectstudies as $projectstudy) {
            foreach (explode(',', (string)$projectstudy["students"]) as $student) {
                $student_ids[] = $student;
            }
            $usernames[] = $projectstudy["betreuer_1"];
            $usernames[] = $projectstudy["betreuer_2"];
            $usernames[] = $projectstudy["pruefer_1"];
            $usernames[] = $projectstudy["pruefer_2"];
        }
        $persons = User::byUsernameBatch(...$usernames);
        if (count($student_ids) > 0) {
            $students = $db->execute_query("SELECT *, studentid as student_id FROM lehre__project_studies
                WHERE active AND studentid IN (" . query_parameters($student_ids) . ")", $student_ids)
                ->fetch_all(MYSQLI_ASSOC);
        } else {
            $students = [];
        }

        $result = [];

        foreach ($projectstudies as $row) {
            $projectstudy_students = [];
            foreach (explode(',', (string)$row["students"]) as $student_id) {
                /** @var array{grade_id: int|null, grade: float|null, last_edited: string, student_id: int,
                 *     student_approved: bool, questionnaire_filled: bool, created_by: int, matrikel: int,
                 *     firstname: string, lastname: string, student_mail: string, presentation_grade: int|null,
                 *     handed_in: bool, type: int, change_history: string, thesis_uid: string|null}[] $students
                 */
                $student_data = array_find($students, fn ($student_data) => $student_data['student_id'] == $student_id);
                assert($student_data !== null);
                $student = ProjectstudyStudent::fromRow((array)$student_data);
                $projectstudy_students[$student->id] = $student;
            }

            $betreuer_1 = $persons[$row['betreuer_1']] ?? null;
            $betreuer_2 = $persons[$row['betreuer_2']] ?? null;
            if (isset($row['cooperative']) && $row['cooperative']) {
                $company_cooperation = new CompanyCooperation(
                    $row['company_name'],
                    CompanyOperate::from($row['company_operate']),
                    CompanyType::from($row['company_type']),
                );
            } else {
                $company_cooperation = null;
            }
            if (isset($row['ext_uni']) && $row['ext_uni']) {
                $university_cooperation = new UniversityCooperation(
                    $row['ext_uni_name'] ?: "",
                    $row['ext_uni_sup_name'] ?: "",
                    $row['ext_uni_sup_mail']
                );
            } else {
                $university_cooperation = null;
            }
            $date_beginn = db_date($row['date_beginn']);
            assert($date_beginn !== null); // database problem otherwise
            $projectstudy = new Projectstudy(
                $row['id'],
                $row['status'],
                $row['lehrstuhl_id'],
                $row['lehrstuhl_name'],
                $betreuer_1,
                $betreuer_2,
                $persons[$row['pruefer_1']] ?? $betreuer_1,
                $persons[$row['pruefer_2']] ?? null,
                $projectstudy_students,
                $row['title_temp'],
                $row['title_en'],
                $row['title_de'],
                $date_beginn,
                db_date($row['date_due']),
                db_date($row['date_abgabe']),
                db_date($row['date_presentation']),
                db_date($row['date_grading']),
                $row['uploaded_file'],
                $row['upload_final'],
                db_date($row['last_upload']),
                $row['additional_data_link'],
                $row['expose_done'],
                $row['expose_file'],
                ProjectstudyGradeConfirmationStatus::tryFrom($row['grade_confirmed'])
                ?? ProjectstudyGradeConfirmationStatus::NoConfirmation,
                $company_cooperation,
                $university_cooperation,
                $row['created_by'],
                Language::tryFrom($row['language']),
                $row['betreuer_name'],
            );
            $result[] = $projectstudy;
        }
        return $result;
    }

    /**
     * @return User[]
     */
    public static function getAllSupervisors(): array
    {
        global $db;
        $query_result = $db->query("SELECT DISTINCT user.* FROM lehre__project_studies_link ps JOIN user ON user.username=ps.betreuer_1 OR user.username=ps.betreuer_2 WHERE ps.active");
        $result = [];
        while ($row = $query_result->fetch_assoc()) {
            $user = User::fromRow($row);
            $result[$user->id] = $user;
        }
        return $result;
    }

    /**
     * @return User[]
     */
    public static function getAllExaminers(): array
    {
        global $db;
        $query_result = $db->query("SELECT DISTINCT user.* FROM user JOIN lehre__project_studies_link ps ON user.username=ps.pruefer_1 OR user.username=ps.pruefer_2 WHERE ps.active");
        $result = [];
        while ($row = $query_result->fetch_assoc()) {
            $user = User::fromRow($row);
            $result[$user->id] = $user;
        }
        return $result;
    }

    /**
     * @return int[]
     */
    public static function getAllMatriculationNumbers(): array
    {
        global $db;
        $query_result = $db->query("SELECT matrikel FROM lehre__project_studies WHERE active GROUP BY matrikel ORDER BY matrikel");
        $result = [];
        while ($row = $query_result->fetch_assoc()) {
            $matrikel = sprintf('%08d', $row['matrikel']);
            $result[$matrikel] = $matrikel;
        }
        return $result;
    }

    public function value(string $key): ?string
    {
        return (string)match ($key) {
            'lehrstuhl' => $this->chair,
            'betreuer_1' => $this->betreuer_1?->fullname,
            'betreuer_2' => $this->betreuer_2?->fullname,
            'pruefer_1' => $this->pruefer_1?->fullname,
            'pruefer_2' => $this->pruefer_2?->fullname,
            'date_beginn' => $this->date_beginn->format('d.m.Y'),
            'date_due' => $this->date_due?->format('d.m.Y'),
            'date_abgabe' => $this->date_abgabe?->format('d.m.Y'),
            'date_presentation' => $this->date_presentation?->format('d.m.Y'),
            'date_grading' => $this->date_grading?->format('d.m.Y'),
            'status' => $this->status->toString(),
            'grade_confirmed' => $this->grade_confirmed->value,
            'cooperative' => $this->companyCooperation != null ? '1' : '0',
            'company_name' => $this->companyCooperation?->company_name,
            'company_operate' => $this->companyCooperation?->company_operate?->value,
            'company_type' => $this->companyCooperation?->company_type?->value,
            'ext_uni' => $this->universityCooperation != null ? '1' : '0',
            'ext_uni_name' => $this->universityCooperation?->name,
            'ext_uni_sup_name' => $this->universityCooperation?->supervisor,
            'ext_uni_sup_mail' => $this->universityCooperation?->supervisor_email,
            'questionnaire_filled' => $this->waiting_for_questionnaire ? '1' : '0',
            'title_temp' => $this->title_temp,
            'title_en' => $this->title_en,
            'title_de' => $this->title_de,
            'main_language' => $this->language != null ? Language::toString($this->language) : null,
            default => null
        };
    }

    public function removeStudent(ProjectstudyStudent $student): void
    {
        global $db;
        $db->execute_query("UPDATE lehre__project_studies_link
            SET students=replace(replace(students, ?,''),',,',',') WHERE active AND id=?", [$student->id, $this->id]);
        $db->execute_query("UPDATE lehre__project_studies_link
            SET students=TRIM(BOTH ',' FROM students) WHERE active AND id=?", [$this->id]);
        $db->execute_query("UPDATE lehre__project_studies SET active=0 WHERE studentid=?", [$student->id]);
        $this->log(
            "student_removed",
            $student,
            text_de: sprintf(
                vars('projectstudy_student_removed', 'de'),
                $student->firstname . ' ' . $student->lastname . ' (' . $student->matrikel . ')'
            ),
            text_en: sprintf(
                vars('projectstudy_student_removed', 'en'),
                $student->firstname . ' ' . $student->lastname . ' (' . $student->matrikel . ')'
            ),
        );
    }

    /**
     * @param literal-string $action
     * @param ProjectstudyStudent|null $student
     * @param string|null $text_de
     * @param string|null $text_en
     * @return void
     */
    public function log(
        string               $action,
        ?ProjectstudyStudent $student = null,
        ?string              $text_de = null,
        ?string              $text_en = null,
    ): void {
        global $db, $userdata;
        $db->execute_query(
            "INSERT INTO lehre__project_studies_logs
            (active, projectstudy_id, student_id, user_id, action, text_de, text_en, ip)
            VALUES (1, ?, ?, ?, ?, ?, ?, ?)",
            [$this->id, $student?->id, $userdata['id'], 'projectstudy_' . $action, $text_de, $text_en, $userdata['ip']]
        );
    }

    public function type(?Language $language = null): string
    {
        global $user_lang;
        if ($language == null) {
            $language = Language::from_string($user_lang);
        }
        if ($language == null) {
            // absolute fall back
            $language = Language::German;
        }
        $titles = array_unique(array_filter(array_map(
            fn ($student) => $student->type->toString($language),
            $this->students
        )));
        if (count($titles) == 1) {
            return array_values($titles)[0];
        }
        if ($language == Language::German) {
            $study_program_titles = array_unique(array_map(
                fn ($student) => "Projektarbeit " . $student->type->studiengang->name,
                $this->students
            ));
            return count($study_program_titles) == 1 ? array_values($study_program_titles)[0] : "Projektarbeit";
        }
        $study_program_titles = array_unique(array_map(
            fn ($student) => "Project Study " . $student->type->studiengang->name,
            $this->students
        ));
        return count($study_program_titles) == 1 ? array_values($study_program_titles)[0] : "Project Study";
    }

    public function school_office_accept(): void
    {
        global $db;
        $this->log('accepted');
        $db->execute_query("UPDATE lehre__project_studies_link SET status=2 WHERE active AND id=?", [$this->id]);
        # SEND ACCEPTANCE MAIL content(109,'de') + content(109,'en')
        foreach ($this->students as $student) {
            (new ProjectstudyAcceptedEmail($this, $student))->send();
        }
    }

    public function delete(): void
    {
        global $db;
        $db->execute_query("UPDATE lehre__project_studies_link SET active=0 WHERE active AND id=?", [$this->id]);
        foreach ($this->students as $student) {
            $db->execute_query(
                "UPDATE lehre__project_studies SET active=0 WHERE active AND studentid=?",
                [$student->id]
            );
        }
        $this->log('deleted');
    }

    /**
     * @return array<string, Questionnaire>
     */
    public function fetchQuestionnaireData(): array
    {
        global $db;
        /** @var array<int, int> $selected_answers */
        $selected_answers = [];
        $answers_req = $db->execute_query(
            "SELECT * FROM `lehre__questionnaire_ps_answers` WHERE thesis_id=?",
            [$this->id]
        );
        while ($answers_tmp = $answers_req->fetch_assoc()) {
            $selected_answers[$answers_tmp['student_id']]
            [$answers_tmp['question_id']] = $answers_tmp['answer'];
        }
        /** @var array<string, Questionnaire> $result */
        $result = [];
        foreach ($this->students as $student) {
            if (!$student->type->questionnaire_required) {
                continue;
            }
            /** @var array<int, QuestionnaireGoal> $goals */
            $goals = [];
            $question_data = $db->execute_query("SELECT
                g.id as goalid, g.goal as goal,
                o.id as objectiveid, o.objective as objective,
                q.id as questionid, q.question as question,
                q.option0, q.option1, q.option2, q.option3, q.option4
                FROM lehre__questionnaire_ps_questions q
                LEFT JOIN lehre__questionnaire_ps_objectives o ON q.objective_id=o.id
                LEFT JOIN lehre__questionnaire_ps_goals g ON g.id=o.goal
                LEFT JOIN lehre__project_studies_studiengang stud ON FIND_IN_SET(q.id, stud.questions)
                WHERE q.active AND stud.id=?
                ORDER BY g.id, o.id", [$student->type->id]);
            while ($question = $question_data->fetch_assoc()) {
                if (!array_key_exists($question['goalid'], $goals)) {
                    $goal = new QuestionnaireGoal($question['goalid'], $question['goal']);
                    $goals[$goal->id] = $goal;
                } else {
                    $goal = $goals[$question['goalid']];
                }
                if (!array_key_exists($question['objectiveid'], $goal->objectives)) {
                    $objective = new QuestionnaireObjective($question['objectiveid'], $question['objective']);
                    $goal->objectives[$objective->id] = $objective;
                } else {
                    $objective = $goal->objectives[$question['objectiveid']];
                }
                $question = new QuestionnaireQuestion(
                    $question['questionid'],
                    $question['question'],
                    [
                        $question['option0'],
                        $question['option1'],
                        $question['option2'],
                        $question['option3'],
                        $question['option4'],
                    ]
                );
                $objective->questions[$question->id] = $question;
            }
            $result[$student->matrikel] = new Questionnaire(
                $goals,
                $selected_answers[$student->id] ?? [],
            );
        }
        return $result;
    }

    /**
     * @param array<string, string> $request
     * @param array<string, Questionnaire> $questionnaires
     * @return void
     */
    public function fillQuestionnaire(array $request, array $questionnaires): void
    {
        global $db;
        $insert_rows = [];
        $params = [];
        foreach ($this->students as $student) {
            if (!isset($questionnaires[$student->matrikel])) {
                continue;
            }
            $questionnaire = $questionnaires[$student->matrikel];
            foreach ($questionnaire->goals as $goal) {
                foreach ($goal->objectives as $objective) {
                    foreach ($objective->questions as $question) {
                        $answer = $request[$student->matrikel . '_' . $question->id];
                        $insert_rows[] = "(?, ?, ?, ?)";
                        $params[] = $this->id;
                        $params[] = $student->id;
                        $params[] = $question->id;
                        $params[] = $answer;
                    }
                }
            }
        }
        $db->execute_query("DELETE FROM lehre__questionnaire_ps_answers WHERE thesis_id=?", [$this->id]);
        if (!empty($insert_rows)) {
            $placeholders = implode(',', $insert_rows);
            $sql = "INSERT INTO lehre__questionnaire_ps_answers (thesis_id, student_id, question_id, answer) VALUES $placeholders";
            $db->execute_query($sql, $params);
        }
        $this->markQuestionnaireFilled();
    }

    protected function markQuestionnaireFilled(): void
    {
        global $db;
        foreach ($this->students as $student) {
            $db->execute_query(
                "UPDATE lehre__project_studies SET questionnaire_filled=1 WHERE studentid=?",
                [$student->id]
            );
        }
        $this->log('questionnaire_filled');
    }

    public function showGeneralData(PolyForm $form): void
    {
        $form->input_fixed(vars('title_temp'), $this->title_temp);
        $form->input_fixed(vars('betreuer_1'), $this->betreuer_1->fullname ?? '-');
        if ($this->betreuer_2 != null) {
            $form->input_fixed(vars('betreuer_2'), $this->betreuer_2->fullname);
        }
        if ($this->pruefer_1 != null) {
            $form->input_fixed(vars('pruefer_1'), $this->pruefer_1->fullname);
        }
        if ($this->pruefer_2 != null) {
            $form->input_fixed(vars('pruefer_2'), $this->pruefer_2->fullname);
        }
        $form->input_fixed(vars('lehrstuhl'), $this->chair);

        echo '<h3>' . vars('organiz') . '</h3>';
        $form->input_fixed(vars('date_beginn'), $this->date_beginn->format('d.m.Y'));
        if ($this->date_due != null) {
            $form->input_fixed(vars('date_due'), $this->date_due->format('d.m.Y'));
        }
        if ($this->date_abgabe != null) {
            $form->input_fixed(vars('date_abgabe'), $this->date_abgabe->format('d.m.Y'));
        }
        if ($this->date_presentation != null) {
            $form->input_fixed(vars('date_vortrag'), $this->date_presentation->format('d.m.Y'));
        }
        if ($this->date_grading != null) {
            $form->input_fixed(vars('date_beurteilung'), $this->date_grading->format('d.m.Y'));
        }
        if ($this->companyCooperation != null) {
            echo '<h4>' . vars('coop_p') . '</h4>';
            $form->input_fixed(vars('company_name'), $this->companyCooperation->company_name);
            $form->input_fixed(vars('comp_op'), vars($this->companyCooperation->company_operate->value));
            $form->input_fixed(vars('comp_type'), vars($this->companyCooperation->company_type->value));
        }
        if ($this->universityCooperation != null) {
            echo '<h4>' . vars('coop_p_ext') . '</h4>';
            $form->input_fixed(vars('ext_uni_name'), $this->universityCooperation->name);
            $form->input_fixed(vars('ext_sup_name'), $this->universityCooperation->supervisor);
            if ($this->universityCooperation->supervisor_email != null) {
                $form->input_fixed(vars('ext_sup_mail'), $this->universityCooperation->supervisor_email);
            }
        }
    }

    public function addGradingInformation(
        string    $title_de,
        string    $title_en,
        Language  $language,
        DateTime  $date_abgabe,
        DateTime  $date_grading,
        ?DateTime $date_presentation,
    ): void {
        global $db;
        $db->execute_query("UPDATE lehre__project_studies_link
            SET title_de=?, title_en=?, language=?, date_abgabe=?, date_grading=?, date_presentation=?
            WHERE id=?", [$title_de, $title_en, $language->value, $date_abgabe->format('Y-m-d'),
            $date_grading->format('Y-m-d'), $date_presentation?->format('Y-m-d'), $this->id]);
        $this->title_de = $title_de;
        $this->title_en = $title_en;
        $this->language = $language;
        $this->date_abgabe = $date_abgabe;
        $this->date_grading = $date_grading;
        $this->date_presentation = $date_presentation;
        $this->status = ProjectstudyStatus::WaitingForGradeConfirmation;
        $this->log('graded');
    }

    public function addConfirmation(ProjectstudyGradeConfirmationStatus $examiner): void
    {
        global $db;
        if ($examiner == ProjectstudyGradeConfirmationStatus::NoConfirmation) {
            return;
        }
        if ($this->pruefer_1 == null) {
            // no examiner, ready to go
            $this->confirmGrade();
            return;
        }
        $this->log('grade_confirmed_' . $examiner->value);
        if ($examiner == ProjectstudyGradeConfirmationStatus::FirstExaminerConfirmed) {
            if ($this->pruefer_2 == null || $this->grade_confirmed == ProjectstudyGradeConfirmationStatus::SecondExaminerConfirmed) {
                $this->confirmGrade();
            } else {
                $db->execute_query("UPDATE lehre__project_studies_link SET grade_confirmed=1 WHERE id=?", [$this->id]);
            }
        } elseif ($examiner == ProjectstudyGradeConfirmationStatus::SecondExaminerConfirmed) {
            if ($this->pruefer_1 == null || $this->grade_confirmed == ProjectstudyGradeConfirmationStatus::FirstExaminerConfirmed) {
                $this->confirmGrade();
            } else {
                $db->execute_query("UPDATE lehre__project_studies_link SET grade_confirmed=2 WHERE id=?", [$this->id]);
            }
        }
    }

    public function confirmGrade(): void
    {
        global $db;
        $db->execute_query("UPDATE lehre__project_studies_link SET status=3 WHERE id=?", [$this->id]);

        $this->log('grading_confirmed');
        // send mail about confirmation
        (new ProjectstudyGradeConfirmedSchoolOfficeMail($this))->send();
        foreach ($this->students as $student) {
            (new ProjectstudyGradeConfirmedStudentMail($this, $student))->send();
        }
        $this->status = ProjectstudyStatus::Graded;
    }

    public function school_office_reject(string $reason): void
    {
        global $db;
        assert($this->status == ProjectstudyStatus::WaitingForSchoolOfficeApproval);
        $db->execute_query("UPDATE lehre__project_studies_link SET status=-1 WHERE active AND id=?", [$this->id]);
        $this->log(
            'rejected',
            text_de: vars('projectstudy_rejected', 'de') . $reason,
            text_en: vars('projectstudy_rejected', 'en') . $reason
        );

        foreach ($this->students as $student) {
            (new ProjectstudyRejectMail($this, $student, $reason))->send();
        }
    }

    public function showStudentData(PolyForm $form): void
    {
        foreach ($this->students as $student) {
            $form->input_fixed('matrikel', $student->matrikel);
            $form->input_fixed('firstname', $student->firstname);
            $form->input_fixed('lastname', $student->lastname);

            if ($student->grade != null) {
                $form->input_fixed('grade', (string)$student->grade);
            }
            if ($student->presentation_grade != null) {
                $form->input_fixed('grade_presentation', (string)$student->presentation_grade);
            }
            echo '<hr/>';
        }
    }

    public function reset(): void
    {
        global $db;
        if ($this->status == ProjectstudyStatus::Denied) {
            $db->execute_query(
                "UPDATE lehre__project_studies_link SET status=1 WHERE active AND id=?",
                [$this->id]
            );
            $this->status = ProjectstudyStatus::WaitingForSchoolOfficeApproval;
            $this->log('reset');
        } elseif ($this->status == ProjectstudyStatus::WaitingForGradeConfirmation) {
            $db->execute_query(
                "UPDATE lehre__project_studies_link SET date_grading=NULL WHERE active AND id=?",
                [$this->id]
            );
            $this->status = ProjectstudyStatus::WaitingForSchoolOfficeApproval;
            $this->log('reset');
        } elseif ($this->status == ProjectstudyStatus::InProgress) {
            $db->execute_query(
                "UPDATE lehre__project_studies_link SET status=1 WHERE active AND id=?",
                [$this->id]
            );
            $this->status = ProjectstudyStatus::WaitingForSchoolOfficeApproval;
            $this->log('reset');
        } elseif ($this->status == ProjectstudyStatus::Graded) {
            $db->execute_query(
                "UPDATE lehre__project_studies_link SET status=2, date_grading=NULL WHERE active AND id=?",
                [$this->id]
            );
            $this->status = ProjectstudyStatus::InProgress;
            $this->log('grading_reset');
        } elseif ($this->status == ProjectstudyStatus::Archived) {
            $db->execute_query(
                "UPDATE lehre__project_studies_link SET status=3, date_grading=NULL WHERE active AND id=?",
                [$this->id]
            );
            $this->status = ProjectstudyStatus::InProgress;
            $this->log('reset_entered_grade');
        }
    }

    /**
     * @return array<ProjectstudyLogEntry>
     */
    public function fetchLogs(): array
    {
        global $db;
        $logs = $db->execute_query("SELECT log.*, student.firstname, student.lastname, student.matrikel
        FROM lehre__project_studies_logs log
        LEFT JOIN lehre__project_studies student ON log.student_id=student.studentid
        WHERE projectstudy_id=?", [$this->id]);
        $result = [];
        // TODO: fetch user data in a single batch for less database calls
        while ($entry = $logs->fetch_assoc()) {
            $date = db_datetime($entry['date']);
            assert($date != null);
            if ($entry['student_id'] != null) {
                $student = $entry['firstname'] . ' ' . $entry['lastname'] . '(' . sprintf('%08d', $entry['matrikel']) . ')';
            } else {
                $student = null;
            }
            $result[] = new ProjectstudyLogEntry(
                $entry['id'],
                $student,
                User::byId($entry['user_id']),
                $date,
                $entry['action'],
                $entry['text_de'],
                $entry['text_en'],
                $entry['ip']
            );
        }
        return $result;
    }

    /**
     * @return array<ProjectstudyAction>
     */
    public function getActions(): array
    {
        global $base_url, $url_lang;
        $actions = match ($this->status) {
            ProjectstudyStatus::Denied,
            ProjectstudyStatus::InProgress,
            ProjectstudyStatus::WaitingForGradeConfirmation => [
                new ProjectstudyAction(vars('reset'), $base_url . 'Zuruecksetzen/' . $this->id, 'glyphicon-repeat'),
                new ProjectstudyAction(vars('edit'), $base_url . 'Bearbeiten/' . $this->id, 'glyphicon-edit'),
                new ProjectstudyAction(vars('delete'), $base_url . 'Loeschen/' . $this->id, 'glyphicon-trash'),
            ],
            ProjectstudyStatus::WaitingForStudentApproval => [
                new ProjectstudyAction(vars('edit'), $base_url . 'Bearbeiten/' . $this->id, 'glyphicon-edit'),
                new ProjectstudyAction(vars('delete'), $base_url . 'Loeschen/' . $this->id, 'glyphicon-trash'),
                new ProjectstudyAction(vars('reminder'), $base_url . 'Erinnerung/' . $this->id, 'glyphicon-edit'),
            ],
            ProjectstudyStatus::WaitingForSchoolOfficeApproval => [
                new ProjectstudyAction(vars('approved'), $base_url . 'Zulassung/ja/' . $this->id, 'glyphicon-ok'),
                new ProjectstudyAction(vars('not_approved'), $base_url . 'Zulassung/nein/' . $this->id, 'glyphicon-remove'),
                new ProjectstudyAction(vars('edit'), $base_url . 'Bearbeiten/' . $this->id, 'glyphicon-edit'),
                new ProjectstudyAction(vars('delete'), $base_url . 'Loeschen/' . $this->id, 'glyphicon-trash'),
            ],
            ProjectstudyStatus::Graded => [
                new ProjectstudyAction(vars('complete'), $base_url . 'Tumonline/' . $this->id, 'glyphicon-ok'),
                new ProjectstudyAction(vars('reset'), $base_url . 'Zuruecksetzen/' . $this->id . '/?reset', 'glyphicon-repeat'),
                new ProjectstudyAction(vars('edit'), $base_url . 'Bearbeiten/' . $this->id, 'glyphicon-edit'),
                new ProjectstudyAction(vars('delete'), $base_url . 'Loeschen/' . $this->id, 'glyphicon-trash'),
            ],
            ProjectstudyStatus::Archived => [
                new ProjectstudyAction(vars('reset'), $base_url . 'Zuruecksetzen/' . $this->id, 'glyphicon-repeat'),
                new ProjectstudyAction(vars('delete'), $base_url . 'Loeschen/' . $this->id, 'glyphicon-trash'),
            ],
        };
        if ($this->upload_final && $this->uploaded_file != null) {
            $actions = [
                new ProjectstudyAction(vars('download_submission'), $url_lang . 'Projectstudies/Download/' . $this->id, 'glyphicon-download'),
                ...$actions,
            ];
        }
        if ($this->upload_final && $this->additional_data_link != null) {
            $actions = [
                new ProjectstudyAction(vars('show_sync_and_share'), $this->additional_data_link, 'glyphicon-download'),
                ...$actions,
            ];
        }
        if ($this->expose_file != null) {
            $actions = [
                new ProjectstudyAction(vars('download_expose'), $base_url . 'Expose-Download/' . $this->id, 'glyphicon-download'),
                ...$actions,
            ];
        }
        return $actions;
    }

    public function enterGradeManual(): void
    {
        global $db;
        $db->execute_query("UPDATE lehre__project_studies_link SET status=4 WHERE active AND id=?", [$this->id]);
        $this->log('entered_grade_manual');
    }

    public function upload_final(ProjectstudyStudent $student, DateTime $date_submission): void
    {
        global $db;
        $db->execute_query(
            "UPDATE lehre__project_studies_link SET date_abgabe=?, upload_final='1' WHERE id=?",
            [$date_submission->format('Y-m-d'), $this->id]
        );
        $this->log('upload_final', $student);
        (new ProjectstudyUploadedExaminersMail($this))->send();
        foreach ($this->students as $student) {
            (new ProjectstudyUploadedStudentsMail($this, $student))->send();
        }
    }

    public function confirmExpose(): void
    {
        global $db;
        assert($this->waiting_for_expose_confirmation);
        $db->execute_query(
            "UPDATE lehre__project_studies_link SET expose_done='1' WHERE id=?",
            [$this->id]
        );
        $this->log('expose_confirmed');
    }

    /**
     * @param ProjectstudyStudent $student
     * @return ProjectstudyAction[]
     */
    public function studentActions(ProjectstudyStudent $student): array
    {
        global $base_url;
        $actions = [];
        if ($this->status == ProjectstudyStatus::WaitingForStudentApproval) {
            $actions[] = new ProjectstudyAction(vars('approve'), $base_url . 'Student-approve/' . $this->id, 'glyphicon-ok');
        }
        if (($this->status == ProjectstudyStatus::WaitingForSchoolOfficeApproval ||
                $this->status == ProjectstudyStatus::InProgress) &&
            $this->expose_required == ProjectstudyExposeRequirement::Upload) {
            $actions[] = new ProjectstudyAction(vars('upload_expose'), $base_url . 'Expose-Upload/' . $this->id, 'glyphicon-upload');
        }
        if ($this->expose_file != null) {
            $actions[] = new ProjectstudyAction(vars('download_expose'), $base_url . 'Expose-Download/' . $this->id, 'glyphicon-download');
        }
        if ($this->status == ProjectstudyStatus::InProgress && !$this->upload_final && $student->type->upload) {
            $actions[] =
                new ProjectstudyAction(vars('upload_project'), $base_url . 'Upload/' . $this->id, 'glyphicon-upload');
            if ($this->uploaded_file != null) {
                $actions[] = new ProjectstudyAction(vars('return_project'), $base_url . 'Upload-final/' . $this->id, 'glyphicon-upload');
            }
        }
        if ($this->uploaded_file != null) {
            $actions[] =
                new ProjectstudyAction(vars('download_submission'), $base_url . 'Download/' . $this->id, 'glyphicon-download');
        }

        if ($this->additional_data_link != null) {
            $actions[] =
                new ProjectstudyAction(vars('show_sync_and_share'), $this->additional_data_link, 'glyphicon-download');
        }
        return $actions;
    }

    /**
     * @param array<string, string> $request_parameter
     * @return bool
     */
    public function applyChanges(array $request_parameter): bool
    {
        global $db;
        $comment_de = [];
        $comment_en = [];

        foreach ($this->students as $student) {
            $student_edit_parts = [];
            $student_edit_parameters = [];

            if ($student->firstname != $request_parameter[$student->matrikel . '_firstname']) {
                $student_edit_parts[] = 'firstname=?';
                $student_edit_parameters[] = $request_parameter[$student->matrikel . '_firstname'];
                addChangedCommentStudent(
                    $student,
                    'firstname',
                    $student->firstname,
                    $request_parameter[$student->matrikel . '_firstname'],
                    $comment_de,
                    $comment_en
                );
            }
            if ($student->lastname != $request_parameter[$student->matrikel . '_lastname']) {
                $student_edit_parts[] = 'lastname=?';
                $student_edit_parameters[] = $request_parameter[$student->matrikel . '_lastname'];
                addChangedCommentStudent(
                    $student,
                    'lastname',
                    $student->lastname,
                    $request_parameter[$student->matrikel . '_lastname'],
                    $comment_de,
                    $comment_en
                );
            }
            if (count($student_edit_parts) == 0) {
                continue;
            }
            $update = join(',', $student_edit_parts);
            $db->execute_query(
                'UPDATE lehre__project_studies SET ' . $update . ' WHERE studentid=?',
                [...$student_edit_parameters, $student->id]
            );
        }
        $edit_parts = [];
        $edit_parameters = [];
        if ($this->title_temp != ($request_parameter['title_temp'] ?? null)) {
            $edit_parts[] = 'title_temp=?';
            $edit_parameters[] = $request_parameter['title_temp'];
            addChangedComment(
                'title_temp',
                $this->title_temp,
                $request_parameter['title_temp'],
                $comment_de,
                $comment_en
            );
        }
        if ($this->title_de != ($request_parameter['title_de'] ?? null)) {
            $edit_parts[] = 'title_de=?';
            $edit_parameters[] = $request_parameter['title_de'] ?? null;
            addChangedComment(
                'title_de',
                $this->title_de ?? '',
                $request_parameter['title_de'] ?? '',
                $comment_de,
                $comment_en
            );
        }
        if ($this->title_en != ($request_parameter['title_en'] ?? null)) {
            $edit_parts[] = 'title_en=?';
            $edit_parameters[] = $request_parameter['title_en'] ?? null;
            addChangedComment(
                'title_en',
                $this->title_en ?? '',
                $request_parameter['title_en'] ?? '',
                $comment_de,
                $comment_en
            );
        }
        if ($this->language?->value != ($request_parameter['ps_language'] ?? null)) {
            $edit_parts[] = 'language=?';
            $edit_parameters[] = $request_parameter['ps_language'] ?? null;
            addChangedComment(
                'language',
                (string)($this->language->value ?? ''),
                $request_parameter['ps_language'] ?? '',
                $comment_de,
                $comment_en
            );
        }


        if ($this->betreuer_1?->username != ($request_parameter['betreuer_1'] ?? null)) {
            $edit_parts[] = 'betreuer_1=?';
            $edit_parameters[] = $request_parameter['betreuer_1'] ?? null;
            addChangedComment(
                'betreuer_1',
                $this->betreuer_1->username ?? '',
                $request_parameter['betreuer_1'] ?? '',
                $comment_de,
                $comment_en
            );
        }
        if ($this->betreuer_2?->username != ($request_parameter['betreuer_2'] ?? null)) {
            $edit_parts[] = 'betreuer_2=?';
            $edit_parameters[] = $request_parameter['betreuer_2'] ?? null;
            addChangedComment(
                'betreuer_2',
                $this->betreuer_2->username ?? '',
                $request_parameter['betreuer_2'] ?? '',
                $comment_de,
                $comment_en
            );
        }
        if ($this->pruefer_1?->username != ($request_parameter['pruefer_1'] ?? null)) {
            $edit_parts[] = 'pruefer_1=?';
            $edit_parameters[] = $request_parameter['pruefer_1'] ?? null;
            addChangedComment(
                'pruefer_1',
                $this->pruefer_1->username ?? '',
                $request_parameter['pruefer_1'] ?? '',
                $comment_de,
                $comment_en
            );
        }
        if ($this->pruefer_2?->username != ($request_parameter['pruefer_2'] ?? null)) {
            $edit_parts[] = 'pruefer_2=?';
            $edit_parameters[] = $request_parameter['pruefer_2'] ?? null;
            addChangedComment(
                'pruefer_2',
                $this->pruefer_2->username ?? '',
                $request_parameter['pruefer_2'] ?? '',
                $comment_de,
                $comment_en
            );
        }

        if ($this->date_beginn->format('d.m.Y') != $request_parameter['date_beginn']) {
            $edit_parts[] = 'date_beginn=?';
            $date_beginn = valid_date($request_parameter['date_beginn']);
            assert($date_beginn !== false);
            $edit_parameters[] = $date_beginn->format('Y-m-d');
            addChangedComment(
                'date_beginn',
                $this->date_beginn->format('d.m.Y'),
                $request_parameter['date_beginn'],
                $comment_de,
                $comment_en
            );
        }

        if ($this->date_due?->format('d.m.Y') != $request_parameter['date_due']) {
            $edit_parts[] = 'date_due=?';
            $date_time = valid_date($request_parameter['date_due']);
            $date_due = $date_time ? $date_time->format('Y-m-d') : null;
            $edit_parameters[] = $date_due;
            addChangedComment(
                'date_due',
                $this->date_due?->format('d.m.Y') ?? '',
                $date_time ? $date_time->format('d.m.Y') : '',
                $comment_de,
                $comment_en
            );
        }
        if ($this->date_grading?->format('d.m.Y') != $request_parameter['date_beurteilung']) {
            $edit_parts[] = 'date_grading=?';
            $date_time = valid_date($request_parameter['date_beurteilung']);
            $date_grading = $date_time ? $date_time->format('Y-m-d') : null;
            $edit_parameters[] = $date_grading;
            addChangedComment(
                'date_beurteilung',
                $this->date_grading?->format('d.m.Y') ?? '',
                $date_time ? $date_time->format('d.m.Y') : '',
                $comment_de,
                $comment_en
            );
        }
        if ($this->date_abgabe?->format('d.m.Y') != $request_parameter['date_abgabe']) {
            $edit_parts[] = 'date_abgabe=?';
            $date_time = valid_date($request_parameter['date_abgabe']);
            $date_abgabe = $date_time ? $date_time->format('Y-m-d') : null;
            $edit_parameters[] = $date_abgabe;
            addChangedComment(
                'date_abgabe',
                $this->date_abgabe?->format('d.m.Y') ?? '',
                $date_time ? $date_time->format('d.m.Y') : '',
                $comment_de,
                $comment_en
            );
        }
        if ($this->date_presentation?->format('d.m.Y') != $request_parameter['date_vortrag']) {
            $edit_parts[] = 'date_presentation=?';
            $date_time = valid_date($request_parameter['date_vortrag']);
            $date_presentation = $date_time ? $date_time->format('Y-m-d') : null;
            $edit_parameters[] = $date_presentation;
            addChangedComment(
                'date_vortrag',
                $this->date_presentation?->format('d.m.Y') ?? '',
                $date_time ? $date_time->format('d.m.Y') : '',
                $comment_de,
                $comment_en
            );
        }

        if (($this->companyCooperation != null) != ($request_parameter['comp_coll'] != '0')) {
            $edit_parts[] = 'cooperative=?';
            $edit_parameters[] = $request_parameter['comp_coll'];
            // no comment here, will come from the other fields
        }
        if ($this->companyCooperation?->company_name != ($request_parameter['company_name'] ?? null)) {
            $edit_parts[] = 'company_name=?';
            $edit_parameters[] = $request_parameter['company_name'] ?? null;
            addChangedComment(
                'company_name',
                $this->companyCooperation->company_name ?? '',
                $request_parameter['company_name'] ?? '',
                $comment_de,
                $comment_en
            );
        }
        if ($this->companyCooperation?->company_operate->value != ($request_parameter['company_operate'] ?? null)) {
            $edit_parts[] = 'company_operate=?';
            $edit_parameters[] = $request_parameter['company_operate'] ?? null;
            addChangedComment(
                'company_operate',
                $this->companyCooperation?->company_operate->value ?? '',
                $request_parameter['company_operate'] ?? '',
                $comment_de,
                $comment_en
            );
        }
        if ($this->companyCooperation?->company_type->value != ($request_parameter['company_type'] ?? null)) {
            $edit_parts[] = 'company_type=?';
            $edit_parameters[] = $request_parameter['company_type'] ?? null;
            addChangedComment(
                'company_type',
                $this->companyCooperation?->company_type->value ?? '',
                $request_parameter['company_type'] ?? '',
                $comment_de,
                $comment_en
            );
        }

        if (($this->universityCooperation != null) != ($request_parameter['ext_uni'] != '0')) {
            $edit_parts[] = 'ext_uni=?';
            $edit_parameters[] = $request_parameter['ext_uni'];
            // no comment here, will come from the other fields
        }
        if ($this->universityCooperation?->name != ($request_parameter['ext_uni_name'] ?? null)) {
            $edit_parts[] = 'ext_uni_name=?';
            $edit_parameters[] = $request_parameter['ext_uni_name'] ?? null;
            addChangedComment(
                'ext_uni_name',
                $this->universityCooperation->name ?? '',
                $request_parameter['ext_uni_name'] ?? '',
                $comment_de,
                $comment_en
            );
        }
        if ($this->universityCooperation?->supervisor != ($request_parameter['ext_uni_sup_name'] ?? null)) {
            $edit_parts[] = 'ext_uni_sup_name=?';
            $edit_parameters[] = $request_parameter['ext_uni_sup_name'] ?? null;
            addChangedComment(
                'ext_sup_name',
                $this->universityCooperation->supervisor ?? '',
                $request_parameter['ext_uni_sup_name'] ?? '',
                $comment_de,
                $comment_en
            );
        }
        if ($this->universityCooperation?->supervisor_email != ($request_parameter['ext_uni_sup_mail'] ?? null)) {
            $edit_parts[] = 'ext_uni_sup_mail=?';
            $edit_parameters[] = $request_parameter['ext_uni_sup_mail'] ?? null;
            addChangedComment(
                'ext_uni_sup_mail',
                $this->universityCooperation->supervisor_email ?? '',
                $request_parameter['ext_uni_sup_mail'] ?? '',
                $comment_de,
                $comment_en
            );
        }

        if (count($edit_parts) > 0) {
            $update = join(',', $edit_parts);
            $db->execute_query(
                'UPDATE lehre__project_studies_link SET ' . $update . ' WHERE id=?',
                [...$edit_parameters, $this->id]
            );
        }
        if (count($comment_de) > 0) {
            $this->log(
                'edited',
                text_de: vars('projectstudy_edited', 'de') . join("\n", $comment_de),
                text_en: vars('projectstudy_edited', 'en') . join("\n", $comment_en)
            );
        }
        return count($comment_de) > 0;
    }

    /**
     * @return User[]
     */
    public function getExaminerChoices(): array
    {
        global $db;
        $study_programs = [];
        foreach ($this->students as $student) {
            $study_programs[] = $student->type->studiengang->id;
        }
        $study_programs = array_values(array_filter(array_unique($study_programs)));
        $query_result = $db->execute_query("SELECT u.* FROM lehre__pruefberechtigte p JOIN user u ON u.id = p.user_id WHERE studiengang_id IN (" . query_parameters($study_programs) . ") GROUP BY u.id HAVING COUNT(DISTINCT p.studiengang_id) = ?", [...$study_programs, count($study_programs)]);
        $result = [];
        while ($row = $query_result->fetch_assoc()) {
            $user = User::fromRow($row);
            $result[$user->id] = $user;
        }
        return $result;
    }
}
