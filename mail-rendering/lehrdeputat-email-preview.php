<?php

namespace {
    global $class;

    use koinon\models\common\user\Organization;
    use koinon\models\common\user\User;
    use koinon\models\common\user\UserType;
    use koinon\models\common\Language;

    require_once "common.php";

    // Common user data
    $user = [
        'username' => custom('user-username'),
        'firstname' => custom('user-firstname'),
        'lastname' => custom('user-lastname'),
        'email' => custom('user-email') . '@tum.de'
    ];

    // Dean data
    $deanEmail = custom('dean-email') . '@tum.de';

    // Sample deficit data for a teaching obligor
    $deficitData = [
        'username' => custom('obligor-username'),
        'firstname' => custom('obligor-firstname'),
        'lastname' => custom('obligor-lastname'),
        'name' => custom('obligor-firstname') . ' ' . custom('obligor-lastname'),
        'diff' => [
            [
                'round_id' => 1,
                'diff' => -2.5
            ],
            [
                'round_id' => 2,
                'diff' => -1.0
            ],
            [
                'round_id' => 3,
                'diff' => -0.5
            ]
        ]
    ];

    // Round forms mapping (semester names)
    $roundForms = [
        1 => 'WS 2023/24',
        2 => 'SS 2024',
        3 => 'WS 2024/25'
    ];

    // School name
    $schoolName = custom('school-name');

    // Semester range
    $semesterRange = 'WS 2023/24 to WS 2024/25';

    // Total deficit calculation
    $totalDeficit = array_sum(array_column($deficitData['diff'], 'diff'));

    // Sample data for all deficits (for dean overview)
    $allDeficits = [
        $deficitData,
        [
            'username' => custom('obligor2-username'),
            'firstname' => custom('obligor2-firstname'),
            'lastname' => custom('obligor2-lastname'),
            'name' => custom('obligor2-firstname') . ' ' . custom('obligor2-lastname'),
            'diff' => [
                [
                    'round_id' => 1,
                    'diff' => -1.0
                ],
                [
                    'round_id' => 2,
                    'diff' => -0.5
                ],
                [
                    'round_id' => 3,
                    'diff' => -1.5
                ]
            ]
        ]
    ];

    // Confirmation URL for confirmation email
    $confirmationUrl = custom('confirmation-url');

    // Round name for confirmation email
    $roundName = 'WS 2024/25';

    // System title
    $systemTitle = custom('system-title');

    // Determine which class to instantiate based on the email type
    if ($class === 'koinon\lehrdeputat\mails\LehrdeputatConfirmationEmail') {
        $obj = new $class($user, $roundName, $confirmationUrl, $systemTitle);
    } elseif ($class === 'koinon\lehrdeputat\mails\LehrdeputatTeachingObligorDeficitEmail') {
        $obj = new $class($deficitData, $roundForms, $schoolName, $totalDeficit, $semesterRange);
    } elseif ($class === 'koinon\lehrdeputat\mails\LehrdeputatDeanDeficitOverviewEmail') {
        $obj = new $class($allDeficits, $roundForms, $schoolName, $semesterRange, $deanEmail);
    } else {
        die("Unknown class: $class");
    }

    preview($obj);
}