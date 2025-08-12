<?php

global $user_type;
if (!defined('koinon_cms')) {
    die('no access!');
}

if (DEBUG || $user_type > 5) {
    set_error_handler('errorHandler', E_ALL);
} else {
    set_error_handler('errorHandler', E_STRICT);
}

function errorHandler($code, $message): void
{
    global $user_type;
    global $config;
    global $url;

    $backtrace = debug_backtrace();

    //Set message/log info
    $subject = 'Error '.$code .' - '. date("F j, Y, g:i a");
    $body = "Stack trace:\r\n";

    foreach ($backtrace as $stackframe) {
        $body .= 'at '.($stackframe['file'] ?? '?').':'.($stackframe['line'] ?? '?').' '.($stackframe['class'] ?? '').'.'.($stackframe['function'] ?? '?')."\r\n";
    }

    trigger_dump($_REQUEST, 2);
    if (isset($_ENV['DOCKER']) and $_ENV['DOCKER']) {
        error_log("\r\n".$subject."\r\n".$message."\r\n".$body);
    } else {
        error_log("\r\n".$subject."\r\n".$message."\r\n".$body, 3, $config['error_log']);
    }

    if (DEBUG || $user_type > 5) {
        print '<pre>';
        echo $message.'<br />'.$body;
        print '</pre>';
        die();
    } else {
        header("Location: ".$url."error.php");
    }
    exit;
}

function trigger_dump($mixed, $type = 0)
{
    switch ((int) $type) {
        case 0:
            /*
            Grab the contents of the output buffer
            when you want to send the information
            back to the calling function
            */
            ob_start();
            var_dump($mixed);
            //If you are using PHP ver. 4.3 use the
            //code below:
            return ob_get_clean();
        case 1:
            /*
            When you want to display the information to the browser
            */
            print '<pre>';
            var_dump($mixed);
            print '</pre>';
            break;
        case 2:
            //When you want your error handler to deal with the information
            ob_start();
            var_dump($mixed);
            trigger_error(ob_get_clean());
            break;
    }
}
