<?php
global $db, $time;
if(!defined('koinon_cms')) {die('no access!');}

$today = new DateTime();

# check for month
if (date('n')>3 AND date('n')<10) {
    $start_year_long = date('Y');
    $start_year_short = date('y');
    $title='Sommersemester '.$start_year_long;
    $to_semester = 's';
    $start_date = date('Y').'-04-01';
    $end_date = date('Y').'-09-30';
}
else {
    $start_year_long = date('n')<4 ? date('Y')-1 : date('Y');
    $start_year_short = date('n')<4 ? date('y')-1 : date('y');
    $next_year = $start_year_long+1;
    $title='Wintersemester '.$start_year_long.' / '.$next_year;
    $to_semester = 'w';
    $start_date = $start_year_long.'-10-01';
    $end_date = $next_year.'-03-31';
}

$to_semester_uppercase = strtoupper($to_semester);
$semester_short = $start_year_short.$to_semester_uppercase;
$semester_tumonline = $start_year_long.$to_semester_uppercase;

$semester_check = $db->query("SELECT * FROM semester WHERE tumonline_short='".$semester_short."'")->num_rows;
if($semester_check!=1) {
    $db->query("INSERT INTO semester (title,startdate,enddate,tumonline_semester,tumonline_short)
                            VALUES ('".$title."','".$start_date."','".$end_date."','".$to_semester."','".$semester_short."')");

    echo "\n" . date('Y-m-d H:i', $time) . ": Semester added";

}