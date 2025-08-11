<?php

/** @var array<string, mixed> $userdata */
/** @var string $url_lang */
/** @var array<string, mixed> $get_query */
/** @var array<int, string> $credits_options */
/** @var array<int, string> $language_options */
/** @var array<int, string> $semester_duration */
/** @var array<int, string> $sustainability_type */

// '<tr><th>' . vars('') . '</th><td>' .  . '</td></tr>'.
$msg = '<h1>Antrag auf Modulanmeldung // Registration of Module</h1>'.
    '<p>'.'Antrag gestellt von: '.$userdata['lastname'].', '.$userdata['firstname'].'</p>'.
    '<p>'.'//Form submitted by: '.$userdata['lastname'].', '.$userdata['firstname'].'</p>'.
    '<p>Zusammenfassung:  // Summary: </p>'.
'<table class="table table-bordered">'.
'<tr><th>' . vars('module_name_en') . '</th><td>' . $get_query['module_name_en'] . '</td></tr>'.
    '<tr><th>' . vars('module_name_de') . '</th><td>' .$get_query['module_name_en']. '</td></tr>'.
    '<tr><th>' . vars('credits') . '</th><td>' .$credits_options[$get_query['credits']] . '</td></tr>'.
    '<tr><th>' . vars('course_lang') . '</th><td>' .$language_options[$get_query['sprache']] . '</td></tr>'.
    '<tr><th>' . vars('module_duration') . '</th><td>' .$semester_duration[$get_query['dauer']] . '</td></tr>'.
    '<tr><th>' . vars('total_hours') . '</th><td>' . $get_query['gesamtstunden'].' '.vars('hours') . '</td></tr>'.
    '<tr><th>' . vars('sustainability') . '</th><td>' .$sustainability_type[intval($get_query['nachhaltigkeit'])]  . '</td></tr>
</table>'.'</br>'.'<a href="'.$url_lang . 'Module-Management/modulbeschreibung_admin/' . '?view=' . $get_query['id']. '">Bitte klicken Sie hier für die Ansicht//Please click here to view</a>'
;

return $msg;
