<?php

//PR -4b , id = 723
/*d2 - Variante 2 bei einem Praktikum mit weniger als 20 Wochen länge: */

$msg_d2 = '<p>Praktikumsinformation</p>
           <p>Student: '.$praktikum['vorname'].' '.$praktikum['name'].'</p>
           <p>Wochen: '.$praktikum['woche'].' </p>
           '.content(723, "de").'
';
$msg_d2 .= '<p>--- english version ---</p>';


$msg_d2 .= '<p>Internship Information</p>
            <p>Student: '.$praktikum['vorname'].' '.$praktikum['name'].'</p>
            <p>Weeks: '.$praktikum['woche'].' </p>
           '.content(723, "en").'
           ';

return $msg_d2;
