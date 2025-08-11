<?php

//PR - 9, id = 730
$msg_f = '<p>Praktikumsinformation</p>
           <p>Student: '.$praktikum['vorname'].' '.$praktikum['name'].',</p>
           <p>Begruendung: '.$praktikum['begruendung'].',</p>
           
    '. content(730, "de") . '';

$msg_f .= '<p>--- english version ---</p>';

$msg_f .= '<p>Internship Information</p>
           <p>Student: '.$praktikum['vorname'].' '.$praktikum['name'].',</p>
           <p>Reasoning: '.$praktikum['begruendung'].',</p>
           
    '. content(730, "en") . '';

return $msg_f;
