<?php

//PR-1 , id = 721

$msg_a = '<p>Praktikumsinformation</p>
    <p>Student: ' . $praktikum['vorname'] . ' ' . $praktikum['name'] . '</p>
    <p>Zeitraum: ' . $praktikum['startdatum'] . ' - ' . $praktikum['enddatum'] . '</p>
    <p>Geplante Tätigkeiten: ' . $praktikum['taetigkeiten'] . '</p>
    <p><strong>Token:</strong> ' . $praktikum['token'] . '</p>
    ' . content(721, "de") . '';


$msg_a .= '<p>--- english version ---</p>';

$msg_a .= '<p>Internship Information</p>
    <p>Student: ' . $praktikum['vorname'] . ' ' . $praktikum['name'] . '</p>
    <p>Period: ' . $praktikum['startdatum'] . ' - ' . $praktikum['enddatum'] . '</p>
    <p>Planned tasks: ' . $praktikum['taetigkeiten'] . '</p>
    <p><strong>Token:</strong> ' . $praktikum['token'] . '</p>
    ' . content(721, "en") . '';

return $msg_a;
