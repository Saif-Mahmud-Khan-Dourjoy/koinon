<?php

//PR -3 , id = 727

$msg_c = '<p>Praktikumsinformation</p>
            <p>Praktikumstelle: '.$praktikum['name_stelle'].' </p>
   ' . content(727, "de") . '';


$msg_c .= '<p>--- english version ---</p>';


$msg_c .= '<p>Internship Information</p>
            <p>Internship Place: '.$praktikum['name_stelle'].' </p>
' . content(727, "en") . '';

return $msg_c;
