<?php

namespace {

    global $config;
    function content(int $var, string $predefined_lang = 'UNK'): string
    {
        return "<p class='content'>content($var, '$predefined_lang')</p>";
    }
    mb_internal_encoding("UTF-8");
    mb_http_output("UTF-8");

    use Symfony\Component\Translation\Loader\PhpFileLoader;
    use Symfony\Component\Translation\Translator;

    const koinon_cms = true;
    $access = 0;
    $rights = 0;

    require_once '/koinon/vendor/autoload.php';
    require_once '/koinon/src/includes/config.php';
    require_once '/koinon/src/includes/access.php';
    require_once '/koinon/src/includes/session_handling.php';
    require_once '/koinon/src/includes/db_connection.php';
    require_once '/koinon/src/includes/request_handling.php';
    require_once '/koinon/src/includes/system_config.php';
    require_once '/koinon/src/includes/functions.php';
    require_once '/koinon/src/includes/auth.php';
    require_once '/koinon/src/includes/modules.php';
    require_once '/koinon/src/includes/mailer.php';
    require_once '/koinon/src/includes/error_handling.php'; //error handling depends on user type and must be read after auth.php

    $my_autoload = function (string $className): void {
        if (str_starts_with($className, 'koinon\\')) {
            $name = str_replace('koinon\\', '', $className);
            // all koinon instances should use '/' as a folder delimiter
            $name = str_replace('\\', '/', $name);
            require_once '/koinon/src/' . $name . '.php';
        }
    };

    spl_autoload_register($my_autoload);


    function vars(string $var, string $predefined_lang = null): string
    {
        global $message_translator;
        global $other_translators_vars;
        global $user_lang;
        if ($predefined_lang && $predefined_lang != $user_lang) {
            if (!isset($other_translators_vars[$predefined_lang])) {
                $other_translators_vars[$predefined_lang] = loadVars($predefined_lang);
            }

            return $other_translators_vars[$predefined_lang]->trans($var);
        } else {
            return $message_translator->trans($var);
        }
    }
    function loadVars(string $lang): Translator
    {
        $translator = new Translator($lang);
        $translator->addLoader('php', new PhpFileLoader());
        $translator->addResource(
            'php',
            '/koinon/translations/vars.'.$lang.'.php',
            $lang
        );
        return $translator;
    }

    $message_translator = loadVars('de');
    $other_translators_vars = []; //lazy-load other languages when the user asks for it, and save them in this array
    $other_translators_menu = [];

    $file = $argv[1];
    $class = str_replace('/', '\\', 'koinon\\'.$file);
    $class = explode(".", $class)[0];

    function custom(string $text): string {
        return "<span class='variable'>$text</span>";
    }

    class CustomDate extends DateTime {
        public function __construct(protected string $comment) {
            parent::__construct();
        }

        #[Override]
        public function format(string $format): string {
            return custom($this->comment);
        }
    }

    function preview(mixed $obj) {
        global $argv, $config;

        if ($argv[2] == 'content') {
            echo '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN"><html><head>';
            echo '<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">' .
                '<link rel="stylesheet" href="css/print.css" />' .
                '<link rel="stylesheet" href="css/special.css" />' .
                '</head><body>';

            $obj->render();
            echo '<p>Automatisch generierte Nachricht/Automatically generated message | ' . $config['title'] . '</p>';
            echo '</body></html>';
        } else if ($argv[2] == 'title') {
            echo '[' . $config['title'] . '] | ' . $obj->getSubject();
        }
    }
}