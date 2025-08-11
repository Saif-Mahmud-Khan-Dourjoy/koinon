<?php

namespace koinon\lehrauftraege\enums;

enum LaStatus: int
{
    /*
        -2 - cancel (after approval)
        -1 - proccess stopped (Rejected)
        0 - not completed (just created, editable, in progress) BEFORE submission
        1 - first submission (sent to school office check 'some errors from chair')
        2- TUM Account in Creation or Reactivation (important: manually change of the TUM-Account)
        3 - Waiting for the Lecturer to sign the documents (important: it can be digitally or per paper)
        4 - formal check by the School Office
        5 - school office decision done ( waiting for the School Council)
        6 - HR department step
        7 - application approved
     */
    case ALL = -3;              // All statuses
    case CANCELED = -2;              // Cancel (after approval)
    case REJECTED = -1;              // Process stopped (Rejected)
    case IN_PROGRESS = 0;            // Not completed (created, editable)
    case FIRST_SUBMISSION = 1;       // Sent to school office
    case ACCOUNT_CREATION = 2;       // TUM Account in creation (can be skipped if tum account exists)
    case LECTURER_SIGNING = 3;       // Waiting for lecturer to sign
    case FORMAL_CHECK = 4;           // Formal check by school office
    case SCHOOL_OFFICE_DECISION = 5; // Waiting for School Council
    case HR_DEPARTMENT = 6;          // HR department step
    case APPROVED = 7;               // Application approved

    /**
     * @return array<int, string>
     */
    public static function selections_new(): array
    {
        return [
            self::ALL->value => vars('all_states'),
            self::CANCELED->value => vars('canceled'),
            self::REJECTED->value => vars('rejected'),
            self::IN_PROGRESS->value => vars('handed_in'),
            self::FIRST_SUBMISSION->value => vars('upcoming'),
            self::ACCOUNT_CREATION->value => vars('status_account_creation'),
            self::LECTURER_SIGNING->value => vars('status_lecturer_signing'),
            self::FORMAL_CHECK->value => vars('formal_approve'),
            self::SCHOOL_OFFICE_DECISION->value => vars('sc_approve'),
            self::HR_DEPARTMENT->value => vars('status_hr_department'),
            self::APPROVED->value => vars('approved_2'),
        ];
    }
    public static function bg_color(LaStatus $status_code): string
    {
        return match ($status_code->value) {
            self::ALL->value  =>  '#e4e4e4', // brown / red
            self::REJECTED->value  => '#FF0000', // orange / dark red
            self::CANCELED->value  =>  '#8B0000', // brown / red
            self::IN_PROGRESS->value =>  '#2196f3',
            self::FIRST_SUBMISSION->value =>  '#0a65be',
            self::ACCOUNT_CREATION->value =>  '#185cc0',
            self::LECTURER_SIGNING->value =>  '#0a48a5',
            self::FORMAL_CHECK->value => '#0a488f',
            self::SCHOOL_OFFICE_DECISION->value => '#003067',
            self::HR_DEPARTMENT->value => '#03204f',
            self::APPROVED->value => '#02193b',
            default => '#FFFFFF',
        };
    }
    public static function text_color(LaStatus $status_code): string
    {
        return match ($status_code->value) {
            self::ALL->value  => 'black',
            default => 'white',
        };
    }
    /**
     * @return array<int, string>
     */
    public static function selections_renewal(): array
    {
        return [
            self::ALL->value => vars('all_states'),
            self::CANCELED->value => vars('renewed_canceled'),
            self::REJECTED->value => vars('renewed_rejected'),
            self::IN_PROGRESS->value => vars('renewed_handed_in'),
            self::FIRST_SUBMISSION->value => vars('renewed_upcoming'),
            self::ACCOUNT_CREATION->value => vars('renewed_status_account_creation'),
            self::LECTURER_SIGNING->value => vars('renewed_status_lecturer_signing'),
            self::FORMAL_CHECK->value => vars('renewed_formal'),
            self::SCHOOL_OFFICE_DECISION->value => vars('renewed_sc'),
            self::HR_DEPARTMENT->value => vars('renewed_status_hr_department'),
            self::APPROVED->value => vars('renewed_approved_2'),
        ];
    }
    public static function to_vars(LaStatus $status_code, bool $isRenewal = false): string
    {
        return match($status_code->value) {
            self::ALL->value => vars('all_states'),
            self::CANCELED->value => $isRenewal ? vars('renewed_canceled') : vars('canceled'),
            self::REJECTED->value => $isRenewal ? vars('renewed_rejected') : vars('rejected'),
            self::IN_PROGRESS->value => $isRenewal ? vars('renewed_handed_in') : vars('handed_in'),
            self::FIRST_SUBMISSION->value => $isRenewal ? vars('renewed_upcoming') : vars('upcoming'),
            self::ACCOUNT_CREATION->value => $isRenewal ? vars('renewed_status_account_creation') : vars('status_account_creation'),
            self::LECTURER_SIGNING->value => $isRenewal ? vars('renewed_status_lecturer_signing') : vars('status_lecturer_signing'),
            self::FORMAL_CHECK->value => $isRenewal ? vars('renewed_formal') : vars('formal_approve'),
            self::SCHOOL_OFFICE_DECISION->value => $isRenewal ? vars('renewed_sc') : vars('sc_approve'),
            self::HR_DEPARTMENT->value => $isRenewal ? vars('renewed_status_hr_department') : vars('status_hr_department'),
            self::APPROVED->value => $isRenewal ? vars('renewed_approved_2') : vars('approved_2'),
        };
    }
}
