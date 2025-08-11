<?php

namespace koinon\projectstudies\models;

use koinon\models\common\Language;

enum ProjectstudyStatus: int
{
    case Denied = -1;
    case WaitingForStudentApproval = 1;
    case WaitingForSchoolOfficeApproval = 2;
    case InProgress = 3;
    case WaitingForGradeConfirmation = 4;
    case Graded = 5;
    case Archived = 6;


    /**
     * @return array<int, string>
     */
    public static function selections(): array
    {
        $result = [];
        foreach (self::cases() as $status) {
            $result[$status->value] = $status->toString();
        }
        return $result;
    }

    public function toString(?Language $lang = null): string
    {
        global $user_lang;
        if ($lang == null) {
            $lang = Language::from_string($user_lang);
        }
        if ($lang == null) {
            // absolute fall back
            $lang = Language::German;
        }
        return vars(match ($this) {
            ProjectstudyStatus::Denied => 'zulassung_nicht',
            ProjectstudyStatus::WaitingForStudentApproval => 'gemeldet_confstu',
            ProjectstudyStatus::WaitingForSchoolOfficeApproval => 'gemeldet_varaussetzung',
            ProjectstudyStatus::InProgress => 'zulassungsvoraussetzungen_gep',
            ProjectstudyStatus::WaitingForGradeConfirmation => 'not_confirmed_ps',
            ProjectstudyStatus::Graded => 'bewertet',
            ProjectstudyStatus::Archived => 'online_eintragen',
        }, $lang == Language::English ? 'en' : 'de');
    }
}
