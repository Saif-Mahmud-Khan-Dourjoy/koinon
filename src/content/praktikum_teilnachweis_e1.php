<?php

//PR - 5a , id = 724
$totalRequiredWeeks = 20;
$completedWeeks = intval($praktikum['woche']);
$remainingWeeks = $totalRequiredWeeks - $completedWeeks;

/*e1 - Teilnachweis: */

$msg_e1 = '<p>Praktikumsinformation</p>
           <p>Student: '.$praktikum['vorname'].' '.$praktikum['name'].'</p>
           <p>Abgeschlossene und bestätigte Wochen: '.$praktikum['woche'].' </p>
           <p>Noch nachzuweisende Wochen: '.$remainingWeeks.'</p>
           '.content(724, "de").'
';

$msg_e1 .= '<p>--- english version ---</p>';


$msg_e1 .= '<p>Internship Information</p>
           <p>Student: '.$praktikum['vorname'].' '.$praktikum['name'].'</p>
           <p>Completed and confirmed weeks: '.$praktikum['woche'].' </p>
           <p>Weeks still to be verified: '.$remainingWeeks.'</p>
           '.content(724, "en").'
';

return $msg_e1;
