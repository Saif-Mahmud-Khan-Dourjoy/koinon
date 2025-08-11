<?php

global $db, $time;

use koinon\lehrdeputat\model\LehrdeputatApplicationRound;

if(!defined('koinon_cms')) {
    die('no access!');
}

foreach (LehrdeputatApplicationRound::findRoundsToStart() as $round) {
    $round->start();
}
