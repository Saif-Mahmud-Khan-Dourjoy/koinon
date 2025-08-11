<?php

global $url_lang;

/** @var array $thesis_db */
/** @var array $graded_presentation */
/** @var Thesis $thesis_content */

$msg = '
<h1>Notenmeldung für ' . $thesis_db['lastname'] . ', ' . $thesis_db['firstname'] . '</h1>
Die Abschlussarbeit "'.(!empty($thesis_db['title_de']) ? $thesis_db['title_de'] : $thesis_db['title_en']).'" wurde benotet.<br/>';

$msg .= '<table>';
$mailrows = ['betreuer', 'examiner', 'title_de', 'title_en', 'type', 'grade'];
if ($graded_presentation[$thesis_db['type']]) {
    $mailrows[] = 'grade_presentation';
}
$msg .= $thesis_content->makeTableContent($mailrows, true);
$msg .= '</table>';

$msg .= '<p>Direktlink zur Arbeit: <a href="'.$url_lang.'Theses/Verwaltung/Details/'.$thesis_db['id'].'">Hier klicken</a></p>';
return $msg;
