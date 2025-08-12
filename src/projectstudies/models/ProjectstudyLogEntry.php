<?php

namespace koinon\projectstudies\models;

use DateTime;
use koinon\models\common\Language;
use koinon\models\common\user\User;

class ProjectstudyLogEntry
{
    public function __construct(
        public int      $id,
        public ?string  $student,
        public User     $user,
        public DateTime $date,
        public string   $action,
        public ?string  $text_de,
        public ?string  $text_en,
        public ?string  $ip,
    ) {
    }

    public function getMessage(?Language $language = null): string
    {
        global $user_lang;
        if ($language == null) {
            $language = Language::from_string($user_lang);
        }
        if ($language == null) {
            // absolute fall back
            $language = Language::German;
        }
        $text = $language == Language::German ? $this->text_de : $this->text_en;
        if ($text != null) {
            return str_replace("\n", "<br/>", $text);
        } else {
            return vars($this->action);
        }
    }
}
