<?php
global $db;

//Automatic Notifications for Chairs - Reminder for start date of thesis or end date of thesis
$thesises_q = $db->query("SELECT * FROM lehre__abschlussarbeiten_offer WHERE active and status != 1");
if($thesises_q){
    $currentTime = time();
    while($thesis = $thesises_q->fetch_assoc()) {
        $th_start_date = DateTime::createFromFormat("Y-m-d", $thesis['date_created']);
        $th_end_date = DateTime::createFromFormat("Y-m-d", $thesis['valid_until']);
        $start_difer = $th_start_date->format('U') - $currentTime;
        $end_difer = $th_end_date->format('U') - $currentTime;
        $deadlinetype = "";
        $date_msg_eng = "";
        $date_msg_de = "";
        if ($start_difer > 0 && $start_difer <= 86400) {
            $deadlinetype = "start date of a thesis";
            $date_msg_de = "Der Starttermin";
            $date_msg_eng = "The start date";
        }
        if ($end_difer > 0 && $end_difer <= 86400) {
            $deadlinetype = "end date of a thesis";
            $date_msg_de = "Der Endtermin";
            $date_msg_eng = "The end date";
        }

        if(!empty($deadlinetype)){
            $msg_title = 'Automatic Notifications - Reminder for ' . $deadlinetype;
            $msg_recipient = $thesis['username'].'@mytum.de';
            $msg = require 'src/content/thesis_offer_reminder_msg.php';
            $mailSuccess = MyMailer::simpleSendMail($msg, $msg_title, $msg_recipient);
        }
    }
}
//Automatic Notifications for Chairs - Reminder for start date of project or end date of project
$project_q = $db->query("SELECT * FROM lehre__projects_offer WHERE active and status != 1");
if($project_q){
    $currentTime = time();
    while($thesis = $project_q->fetch_assoc()) {
        $th_start_date = DateTime::createFromFormat("Y-m-d", $thesis['date_created']);
        $th_end_date = DateTime::createFromFormat("Y-m-d", $thesis['valid_until']);
        $start_difer = $th_start_date->format('U') - $currentTime;
        $end_difer = $th_end_date->format('U') - $currentTime;
        $deadlinetype = "";
        $date_msg_eng = "";
        $date_msg_de = "";
        if ($start_difer > 0 && $start_difer <= 86400) {
            $deadlinetype = "start date of a study project";
            $date_msg_de = "Der Starttermin";
            $date_msg_eng = "The start date";
        }
        if ($end_difer > 0 && $end_difer <= 86400) {
            $deadlinetype = "end date of a study project";
            $date_msg_de = "Der Endtermin";
            $date_msg_eng = "The end date";
        }

        if(!empty($deadlinetype)){
            $msg_title = 'Automatic Notifications - Reminder for ' . $deadlinetype;
            $msg_recipient = $thesis['username'].'@mytum.de';
            $msg = require 'src/content/thesis_offer_reminder_msg.php';
            $mailSuccess = MyMailer::simpleSendMail($msg, $msg_title, $msg_recipient);
        }
    }
}