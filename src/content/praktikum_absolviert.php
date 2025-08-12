<?php

//PR-2, id = 729

$msg_b = '<p>Praktikumsinformation</p>
    <p>Student: ' . $praktikum['vorname'] . ' ' . $praktikum['name'] . '</p>
    <p>Zeitraum: ' . $praktikum['startdatum'] . ' - ' . $praktikum['enddatum'] . '</p>
    <p><strong>Token:</strong> ' . $praktikum['token'] . '</p>
    ' . content(729, "de") . '';

$msg_b .= '<p>--- english version ---</p>';

$msg_b .= '<p>Internship Information</p>
    <p>Student: ' . $praktikum['vorname'] . ' ' . $praktikum['name'] . '</p>
    <p>Period: ' . $praktikum['startdatum'] . ' - ' . $praktikum['enddatum'] . '</p>
    <p><strong>Token:</strong> ' . $praktikum['token'] . '</p>
    ' . content(729, "en") . '';

return $msg_b;
