<?php

namespace koinon\models\common;

use MyMailer;
use PHPMailer\PHPMailer\Exception as MailerException;

abstract class Email
{
    /**
     * @var string[]
     */
    protected array $recipients;

    abstract public function getSubject(): string;
    abstract public function render(): void;

    public function send(): void
    {
        $subject = $this->getSubject();
        ob_start();
        $this->render();
        $content = ob_get_contents();
        ob_end_clean();

        if (empty($this->recipients)) {
            return;
        }
        try {
            $mailer = new MyMailer($content, $subject);
            foreach ($this->recipients as $recipient) {
                $mailer->addAddress($recipient);
            }
            if (!$mailer->sendMyMail()) {
                $_SESSION['error'] = MyMailer::$errorqueue;
            }
        } catch (MailerException) {
        }
    }
}
