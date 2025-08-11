<?php

if (!defined('koinon_cms')) {
    die('no access');
}

// our own autoloader for koinon classes
function autoload(string $className): void
{
    if (str_starts_with($className, 'koinon\\')) {
        $name = str_replace('koinon\\', '', $className);
        // all koinon instances should use '/' as a folder delimiter
        $name = str_replace('\\', '/', $name);
        global $url_ftp;
        require_once $url_ftp . $name . '.php';
    }
}

spl_autoload_register("autoload");

require_once __DIR__.'/'.'../../vendor/autoload.php';

/* READ SYSTEM CONFIGURATION */
require_once 'config.php';
require_once 'access.php';

/* GET THE SYSTEM RUNNING */
require_once 'session_handling.php';
require_once 'db_connection.php';

require_once 'request_handling.php';
require_once 'system_config.php';
require_once 'functions.php';

/* USER RELATED */
require_once 'auth.php';
require_once 'modules.php';
require_once 'lang.php';

require_once 'mailer.php';

//require_once 'sentry.php';
require_once 'error_handling.php'; //error handling depends on user type and must be read after auth.php
