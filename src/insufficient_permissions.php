<?php

global $file_url, $url_ftp, $userright_cat, $userdata;
const koinon_cms = true;

use koinon\models\common\user\UserType;

$access = 0;
$rights = 0;

require_once('includes/global.php');

$filename = 'insufficient_permissions';
$dir      = 'errors';
$file_url = 'Errors/Permission';

$moduleToMenu = [
  3  => 'lst_deputat',
  4  => 'lst_extla',
  5  => 'lehrevaluation',
  6  => '',
  7  => '',
  8  => 'lehre_bimaster',
  9  => 'lehre_preise',
  11 => 'lehre_rotation',
  12 => 'module_management',
  13 => 'thesis',
  14 => 'kennzahlen',
  17 => 'rights',
  18 => 'drittmittelantraege',
  19 => 'praktikum',
  20 => 'hiwi',
  21 => 'thesis', //thesis extension
  22 => 'lehre_projectstudies',
  23 => 'code_of_conduct'
];

$moduleToSchoolModule = [
  3  => 'deputate',
  4  => 'lehrauftraege',
  5  => 'evaluation',
  6  => '',
  7  => '',
  8  => 'masterbi',
  9  => 'awards',
  11 => 'rotationlists',
  12 => 'modulemanagement',
  13 => 'thesis',
  14 => 'kennzahlen',
  17 => 'rights',
  18 => 'drittmittel',
  19 => 'praktikum',
  20 => 'hiwis',
  21 => '',
  22 => 'project_studies',
  23 => 'codeofconduct'
];

$moduleToChairReq = [
  3  => 'deputat_req',
  4  => 'lehrauftraege',
  5  => 'evaluation',
  6  => '',
  7  => '',
  8  => 'masterbi',
  9  => 'awards',
  11 => 'rotationlists',
  12 => 'modulemanagement',
  13 => 'thesis',
  14 => 'kennzahlen_req',
  17 => 'rights',
  18 => 'drittmittelantraege_req',
  19 => 'praktikum',
  20 => 'hiwis',
  21 => '',
  22 => 'project_studies',
  23 => 'codeofconduct'
];


$required_user_type = null;
$required_user_roles = [];
$accessed_module = 0;
$current_user_role  = vars('unknown');
$pre_rights = 0;
$userrights = [0];

if (isset($_SESSION['accessed_module'])) {
    $accessed_module = $_SESSION['accessed_module'];
}

if (isset($_SESSION['required_rights'])) {
    $pre_rights = $_SESSION['required_rights'];
}

if (isset($_SESSION['current_rights'])) {
    $userrights = explode(', ', (string) $_SESSION['current_rights']);
}

if (isset($userdata['user_type'])) {
    $current_enum = UserType::from_db((float)$userdata['user_type']);
    $current_user_role = $current_enum->name;
}

if (isset($_SESSION['required_user_type'])) {
    $required_user_type = $_SESSION['required_user_type'];
    foreach (UserType::cases() as $role) {
        if ($role->value >= $required_user_type) {
            $required_user_roles[] = $role->name;
        }
    }
}


require_once($url_ftp . 'templates/top.php');

echo '<h2>'. vars('Error') . '</h2>';

// Hint for users
$support_email_req = getSchoolContactEmail('Support');
$it_email_req = getSchoolContactEmail('IT - School');
echo '<p>' . vars('user_type_too_low_hint') . '</p>';
$contact_parts = [];
if (!empty($support_email_req['email'])) {
    $contact_parts[] = 'Support: <strong>' . htmlspecialchars((string) $support_email_req['email']) . '</strong>';
}
if (!empty($it_email_req['email'])) {
    $contact_parts[] = 'IT: <strong>' . htmlspecialchars((string) $it_email_req['email']) . '</strong>';
}
if (!empty($contact_parts)) {
    echo '<p>' . implode(' | ', $contact_parts) . '</p>';
}

echo '<table class="table table-bordered table-striped">';
echo '<tr><th>' . vars('requirements') . '</th><th>' . vars('state') . '</th><th>' . vars('ansprechpartner_mail') . '</th></tr>';

// 1) School has enabled module
if ($accessed_module > 0) {
    echo '<tr>';
    echo '<td>School has enabled module ' . menu($moduleToMenu[$accessed_module]) . '</td>';

    echo '<td>';
    if (module_active($moduleToSchoolModule[$accessed_module])) {
        echo vars('enabled') . ' <span class="glyphicon glyphicon-ok text-success" aria-hidden="true"></span>';
    } else {
        echo vars('disabled') . ' <span class="glyphicon glyphicon-remove text-danger" aria-hidden="true"></span>';
    }
    echo '</td>';

    $contact_person = match ($accessed_module) {
        3 => getSchoolContactEmail('Lehrdeputate'),
        4 => getSchoolContactEmail('Lehraufträge - School'),
        5 => getSchoolContactEmail('Lehrevaluation'),
        19 => getSchoolContactEmail('Internship'),
        default => null,
    };

    if ($contact_person) {
        echo '<td>' . $contact_person['email'] . '</td>';
    } else {
        echo '<td></td>';
    }

    echo '</tr>';
}

// 2) Chair is authorized
if ($accessed_module > 0) {
    echo '<tr>';
    echo '<td>Your chair is authorized to use the module ' . menu($moduleToMenu[$accessed_module]) . '</td>';

    echo '<td>';
    if (chair_req_module($moduleToChairReq[$accessed_module])) {
        echo vars('authorized') . ' <span class="glyphicon glyphicon-ok text-success" aria-hidden="true"></span>';
    } else {
        echo vars('not_authorized') . ' <span class="glyphicon glyphicon-remove text-danger" aria-hidden="true"></span>';
    }
    echo '</td>';

    $contact_person = match ($accessed_module) {
        3 => getSchoolContactEmail('Lehrdeputate'),
        4 => getSchoolContactEmail('Lehraufträge'),
        5 => getSchoolContactEmail('Lehrevaluation'),
        19 => getSchoolContactEmail('Internship'),
        default => null,
    };

    if ($contact_person) {
        echo '<td>' . $contact_person['email'] . '</td>';
    } else {
        echo '<td></td>';
    }

    echo '</tr>';
}

// 3) Admin right
echo '<tr>';
echo '<td>You have the required rights for the page (some pages require admin rights)</td>';

echo '<td>';
if (!in_array($pre_rights, $userrights) && $userdata['user_type'] < 5) {
    echo vars('no') . ' <span class="glyphicon glyphicon-remove text-danger" aria-hidden="true"></span>';
} else {
    echo vars('yes') . ' <span class="glyphicon glyphicon-ok text-success" aria-hidden="true"></span>';
}
echo '</td>';

echo '<td></td>';
echo '</tr>';

// 4) User type / role
echo '<tr>';
echo '<td>Required role: ' . implode(' / ', $required_user_roles) . '</td>';

echo '<td>';
if ($required_user_type) {
    if ($userdata['user_type'] >= $required_user_type) {
        echo htmlspecialchars((string) $current_user_role) . ' <span class="glyphicon glyphicon-ok text-success" aria-hidden="true"></span>';
    } else {
        echo htmlspecialchars((string) $current_user_role) . ' <span class="glyphicon glyphicon-remove text-danger" aria-hidden="true"></span>';
    }
} else {
    echo htmlspecialchars((string) $current_user_role);
}
echo '</td>';

echo '<td></td>';
echo '</tr>';

echo '</table>';


require_once($url_ftp . 'templates/bottom.php');
