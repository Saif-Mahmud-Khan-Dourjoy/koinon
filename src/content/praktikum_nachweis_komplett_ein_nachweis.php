<?php

//PR - 5c  , id = 725
/*e3 - 20 Wochen komplett, ein Nachweise: */

$msg_e3 = '<p>Praktikumsinformation</p>
           <p>Student: ' . $praktikum['vorname'] . ' ' . $praktikum['name'] . '</p>
        ' . content(725, "de") . '';

$msg_e3 .= '<p>--- english version ---</p>';


$msg_e3 .= '<p>Internship Information</p>
            <p>Student: ' . $praktikum['vorname'] . ' ' . $praktikum['name'] . '</p>
        ' . content(725, "en") . '';


return $msg_e3;
