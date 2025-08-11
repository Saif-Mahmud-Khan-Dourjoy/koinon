<?php

//PR - 5b , id = 726
/*e2 - 20 Wochen komplett, mehrere Nachweise: */

$msg_e2 = '<p>Praktikumsinformation</p>
          <p>Student: ' . $praktikum['vorname'] . ' ' . $praktikum['name'] . '</p>
          ' . content(726, "de") . '';


$msg_e2 .= '<p>--- english version ---</p>';


$msg_e2 .= '<p>Internship Information</p>
          <p>Student: ' . $praktikum['vorname'] . ' ' . $praktikum['name'] . '</p>
          ' . content(726, "en") . '';

return $msg_e2;
