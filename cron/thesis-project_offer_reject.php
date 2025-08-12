<?php
global $db;

// fetching all expired thesis offers
$expiredOffersQuery = $db->query("SELECT id, title FROM lehre__abschlussarbeiten_offer WHERE valid_until < CURDATE() AND active = 1");

if ($expiredOffersQuery) {
    while ($theses = $expiredOffersQuery->fetch_assoc()) {

        $applicantsQuery = $db->query("SELECT username FROM lehre__abschlussarbeiten_offer_students WHERE thesis_offer_id = " . $theses['id'] . " AND status = 3");

        while ($applicant = $applicantsQuery->fetch_assoc()) {

            $msg_recipient = $applicant['username'].'@mytum.de';
            $msg_title = "Your Application for Thesis Offer: '" . $theses['title'] . "' was rejected";
            $msg = require 'src/content/thesis_offer_rejected.php';
            $mailSuccess = MyMailer::simpleSendMail($msg, $msg_title, $msg_recipient);

            if (!$mailSuccess) {
                error_log("Failed to send rejection email to " . $applicant['username']);
            } else {
                $db->query("UPDATE lehre__abschlussarbeiten_offer_students SET status = 4 WHERE username = '" . $applicant['username'] . "' AND thesis_offer_id = " . $theses['id']);
            }
        }
        //setting offer to 0 , make it not visible
        $db->query("UPDATE lehre__abschlussarbeiten_offer SET status = 1 WHERE id = " . $theses['id']);
    }
}

$expiredProjectsQuery = $db->query("SELECT id, title FROM lehre__projects_offer WHERE valid_until < CURDATE() AND active = 1");

if ($expiredProjectsQuery) {
    while ($project = $expiredProjectsQuery->fetch_assoc()) {

        $applicantsQuery = $db->query("SELECT username FROM lehre__projects_offer_students WHERE project_offer_id = " . $project['id'] . " AND status = 3");

        while ($applicant = $applicantsQuery->fetch_assoc()) {

            $msg_recipient = $applicant['username'].'@mytum.de';
            $msg_title = "Your Application for Study Project Offer: '" . $project['title'] . "' was rejected";
            $theses = $project;//for content file
            $msg = require 'src/content/thesis_offer_rejected.php';
            $mailSuccess = MyMailer::simpleSendMail($msg, $msg_title, $msg_recipient);

            if (!$mailSuccess) {
                error_log("Failed to send rejection email to " . $applicant['username']);
            } else {
                $db->query("UPDATE lehre__projects_offer_students SET status = 4 WHERE username = '" . $applicant['username'] . "' AND project_offer_id = " . $project['id']);
            }
        }
        //setting offer to 0 , make it not visible
        $db->query("UPDATE lehre__projects_offer SET status = 1 WHERE id = " . $project['id']);
    }
}
