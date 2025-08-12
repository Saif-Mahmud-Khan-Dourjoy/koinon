<?php

/** @var array<string, mixed> $qs */
/** @var array<string, mixed> $userdata */
/** @var array<string, mixed> $get_query */
/** @var array<int, string> $credits_options */
/** @var array<int, string> $language_options */
/** @var array<int, string> $semester_duration */
/** @var array<int, string> $sustainability_type */

$status_options_en = ['1' => 'Notified, Waiting for Verification', '-1' => 'Verified, Prerequisite Not Met, Please Change or Delete', '3' => 'Verified, Requirements checked, Waiting for export to TUMOnline', '4' => 'Exported to TUMOnline'];

$status_options_de = ['1' => 'Angemeldet, wartet auf Verifizierung', '-1' => 'Geprüft, Voraussetzung nicht erfüllt, bitte ändern oder löschen', '3' => 'Verifiziert, Anforderungen geprüft, Warten auf Export nach TUMOnline', '4' => 'Exportiert nach TUMOnline'];

$msg = "<p>Sehr geehrte(r) Benutze(r),</p>

<p>Hiermit möchten wir Sie darüber informieren, dass der Status Ihres registrierten Moduls vom Administrator aktualisiert wurde.</p>"
    ."<p>Der neue Status Ihres Moduls ist: ".$status_options_de[$qs['status']]."</p>".'<p>Zusammenfassung:</p>'.
    '<table class="table table-bordered">'.
    '<tr><th>' . "Modulname" . '</th><td>' . $qs['module_name_de'] . '</td></tr>'.
    '<tr><th>' . "Neu Status" . '</th><td>' . $status_options_de[$qs['status']] . '</td></tr>'.
    '<tr><th>' . "ECTS" . '</th><td>' .$credits_options[$qs['credits']] . '</td></tr>'.
    '<tr><th>' . "Sprache" . '</th><td>' .$language_options[$qs['sprache']] . '</td></tr>'.
    '<tr><th>' . "Moduldauer" . '</th><td>' .$semester_duration[$qs['dauer']] . '</td></tr>'.
    '<tr><th>' . "Gesamtstunden" . '</th><td>' . $qs['gesamtstunden'].' '.vars('hours') . '</td></tr>'.
    '<tr><th>' . "SDG" . '</th><td>' .$sustainability_type[intval($qs['nachhaltigkeit'])]  . '</td></tr>
</table>'.'</br>';

$msg .= "<p>----English Version-----</p>"."<p>Dear User,</p>".

"<p>This is to inform you that the status of your registered module has been updated by the administrator.</p>".
"<p>The new status of your module is: ".$status_options_en[$qs['status']]."</p>".'<p>Summary:</p>'.
    '<table class="table table-bordered">'.
    '<tr><th>' . "Module Name" . '</th><td>' . $qs['module_name_en'] . '</td></tr>'.
    '<tr><th>' . "New Status" . '</th><td>' . $status_options_en[$qs['status']] . '</td></tr>'.
    '<tr><th>' . "ECTS" . '</th><td>' .$credits_options[$qs['credits']] . '</td></tr>'.
    '<tr><th>' . "Language" . '</th><td>' .$language_options[$qs['sprache']] . '</td></tr>'.
    '<tr><th>' . "Module Duration" . '</th><td>' .$semester_duration[$qs['dauer']] . '</td></tr>'.
    '<tr><th>' . "Total Hours" . '</th><td>' . $qs['gesamtstunden'].' '.vars('hours') . '</td></tr>'.
    '<tr><th>' . "SDG" . '</th><td>' .$sustainability_type[intval($qs['nachhaltigkeit'])]  . '</td></tr>
</table>'.'</br>';

return $msg;
