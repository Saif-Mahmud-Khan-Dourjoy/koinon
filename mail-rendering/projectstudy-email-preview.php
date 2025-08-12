<?php

namespace {
    global $class;

    use koinon\models\common\grade\Grade;
    use koinon\models\common\grade\GradeType;
    use koinon\models\common\grade\GradingScale;
    use koinon\models\common\Language;
    use koinon\models\common\Location;
    use koinon\models\common\study_program\Abschluss;
    use koinon\models\common\study_program\Studiengang;
    use koinon\models\common\user\Organization;
    use koinon\models\common\user\User;
    use koinon\models\common\user\UserType;
    use koinon\projectstudies\models\Projectstudy;
    use koinon\projectstudies\models\ProjectstudyConfiguration;
    use koinon\projectstudies\models\ProjectstudyExaminerMode;
    use koinon\projectstudies\models\ProjectstudyExposeRequirement;
    use koinon\projectstudies\models\ProjectstudyGradeConfirmationStatus;
    use koinon\projectstudies\models\ProjectstudyPresentationOptions;
    use koinon\projectstudies\models\ProjectstudyStudent;

    require_once "common.php";
    $org = new Organization(custom('STUDORG'));
    $grading_scale = new GradingScale(custom('grading-scale-key'), custom('grading-scale-name'));
    $grade = new Grade(1, 0, custom('grade-key'), custom('grade-english'), custom('grade-german'), $grading_scale, custom('grade-comment'), GradeType::Positive);
    $type = new ProjectstudyConfiguration(
        1,
        new Studiengang(1, custom('study-program'), custom('study-program-short'), null, null, 123, 123, $org, 1, 2),
        new Abschluss(1, 123, custom('abschluss-name'), false),
        custom('Projectstudy-module'),
        custom('Projectstudy-exam-code'),
        custom('Type-name-de'),
        custom('Type-name-en'),
        true,
        true,
        ProjectstudyExposeRequirement::None,
        true,
        true,
        ProjectstudyPresentationOptions::NoPresentation,
        true,
        true,
        ProjectstudyExaminerMode::TwoExaminers,
        [],
        null,
        null,
        $grading_scale,
        Location::Bavaria,
        custom('Projectstudy-ansprechpartner'),
        custom('Ansprechpartner-Anschrift'),
        custom('Ansprechpartner-Email'),
        custom('Anmelder-Declaration'),
        false,
    );
    $student = new ProjectstudyStudent(
        1,
        true,
        true,
        1,
        new DateTime('now'),
        01234567,
        custom('student-firstname'),
        custom('student-lastname'),
        custom('student-email'),
        $type,
        $grade,
        $grade,
        true,
        null,
        null,
    );
    $projectstudy = new Projectstudy(
        1,
        0,
        0,
        custom('Projectstudy-chair'),
        new User(
            1,
            custom('go01peb'),
            01111111,
            custom('Betreuer-1-Firstname'),
            custom('Betreuer-1-Lastname'),
            null,
            custom('Betreuer-1-Email'),
            null,
            $org,
            null,
            null,
            null,
            null,
            UserType::Guest,
            Language::German,
            false,
        ),
        new User(
            2,
            custom('go02peb'),
            01111112,
            custom('Betreuer-2-Firstname'),
            custom('Betreuer-2-Lastname'),
            null,
            custom('Betreuer-2-Email'),
            null,
            $org,
            null,
            null,
            null,
            null,
            UserType::Guest,
            Language::German,
            false,
        ),
        new User(
            3,
            custom('go03peb'),
            01111113,
            custom('Examiner-1-Firstname'),
            custom('Examiner-1-Lastname'),
            null,
            custom('Examiner-1-Email'),
            null,
            $org,
            null,
            null,
            null,
            null,
            UserType::Guest,
            Language::German,
            false,
        ),
        new User(
            4,
            custom('go04peb'),
            01111114,
            custom('Examiner-2-Firstname'),
            custom('Examiner-2-Lastname'),
            null,
            custom('Examiner-2-Email'),
            null,
            $org,
            null,
            null,
            null,
            null,
            UserType::Guest,
            Language::German,
            false,
        ),
        [$student],
        custom('Projectstudy-temp-title'),
        custom('Projectstudy-title-en'),
        custom('Projectstudy-title-de'),
        new CustomDate('Projectstudy-start-date'),
        new CustomDate('Projectstudy-due-date'),
        new CustomDate('Projectstudy-return-date'),
        new CustomDate('Projectstudy-presentation-date'),
        new CustomDate('Projectstudy-garding-date'),
        null,
        false,
        null,
        null,
        true,
        null,
        ProjectstudyGradeConfirmationStatus::FirstExaminerConfirmed,
        null,
        null,
        null,
        Language::German,
        null
    );
    $student->matrikel = custom('Student-matriculation-number');

    global $request, $userdata;
    $request['sess']['contact_name'] = custom('User-contact-name');
    $userdata['contact_phone'] = custom('User-contact-name');

    $obj = new $class($projectstudy, $student, custom('entered text'));

    preview($obj);
}