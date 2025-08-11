<?php

namespace koinon\controllers;

use koinon\views\FeedbackView;
use MyMailer;
use PHPMailer\PHPMailer\Exception;

readonly class FeedbackController
{
    public function __construct(private FeedbackView $view)
    {

    }

    public function index(): void
    {



        $current_file = $_SERVER['REQUEST_URI'] ?? '';
        $current_file = strip_tags((string) $current_file);
        $this->view->renderFeedbackForm($current_file);



    }

    public function submit(): void
    {
        global $request;
        $rating = isset($request['post']['ratingFeedback']) ? intval($request['post']['ratingFeedback']) : 0;
        $message = $request['post']['feedback'] ?? '';
        if ($rating < 1 || $rating > 5) {

            $request['sess']['warning'] = vars('rating_error');


        }
        // 1. Strip HTML
        $message = strip_tags((string) $message);

        // 2. Block links (http, https, www, email)
        if (preg_match('/(http|www\.|@)/i', $message)) {
            $request['sess']['warning'] = vars('enter_valid_data');

        }

        $mailSubject = 'Koinon: New Anonymous User Feedback';
        $msg = "<strong>Rating:</strong> $rating stars<br><strong>Message:</strong><br>" . nl2br(htmlentities($message));
        $mail = new MyMailer($msg, $mailSubject, 'mattia.marchesini@tum.de');
        try {
            $mail->Send();
        } catch (Exception) {
            $request['sess']['warning'] = vars('database_error');

        }
        $mail->ClearAddresses();
        $mail->SmtpClose();

        $request['sess']['success'] = vars('feedback_success');

    }


}
