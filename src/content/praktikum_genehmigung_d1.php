<?php

//PR - 4a, id = 722
/*d1 - Variante 1 bei einem Praktikum mit 20 Wochen länge: */

$msg_d1 = '<p>Praktikumsinformation</p>
           <p>Student: '.$praktikum['vorname'].' '.$praktikum['name'].',</p>
           <p>Praktikumsstelle: '.$praktikum['name_stelle'].' </p>
           ' . content(722, "de") . '';


$msg_d1 .= '<p>--- english version ---</p>';


$msg_d1 .= '<p>Internship Information</p>
           <p>Student: '.$praktikum['vorname'].' '.$praktikum['name'].',</p>
           <p>Internship Place: '.$praktikum['name_stelle'].' </p>
           ' . content(722, "en") . '';


return $msg_d1;
