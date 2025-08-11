<?php

namespace {
 global $class;

 use koinon\models\common\user\Organization;
 use koinon\models\common\user\User;
 use koinon\models\common\user\UserType;
 use koinon\models\common\Language;

 require_once "common.php";

// Create Organization
   $org = new Organization(custom('STUDORG'));

//  Create User
   $user = new User(
       1,
       custom('user-id'),
       01111111,
       custom('User-Firstname'),
       custom('User-Lastname'),
       null,
       custom('User-Email'),
       null,
       $org,
       null,
       null,
       null,
       null,
       UserType::Employee,
       Language::German,
       false,
   );

    // Create module data structure
    $module = [
        'id' => 1,
        'module_name_de' => custom('Modulname Deutsch'),
        'module_name_en' => custom('Module Name English'),
        'credits' => 1, // 0-3 as per options
        'sprache' => 0, // 0=English, 1=German
        'dauer' => 1, // 1-3 semesters
        'gesamtstunden' => custom('120'),
        'nachhaltigkeit' => 1, // 0=No SDG, 1=With SDG
        'status' => '3', // Status codes as used in emails
    ];

    global $request, $userdata;
    $request['sess']['contact-name'] = custom('User-contact-name');
    $userdata = [
        'firstname' => custom('User-firstname'),
        'lastname' => custom('User-lastname'),
        'contact_phone' => custom('User-contact-phone'),
    ];

    $obj = new $class($user, $module);

    preview($obj);

}
