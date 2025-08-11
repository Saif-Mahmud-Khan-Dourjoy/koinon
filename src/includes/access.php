<?php

if (!defined('koinon_cms')) {
    die('no access!');
}

#config.php should always be loaded before this, so we have all environment variables available
#require_once "config.php";

# Prevent sensitive information in the environment from being shown to the user by masking them in the $_SERVER superglobal.
# In particular, it prevents them to being shown in mgmt_stats.php.
# They can still be accessed by using the named constant
function maskEnvVariable($key): void
{
    $_ENV[$key] = str_repeat('*', strlen((string) $_ENV[$key]));
    if (isset($_SERVER[$key])) {
        $_SERVER[$key] = str_repeat('*', strlen((string) $_SERVER[$key]));
    }
}

# DATABASE
define('SQL_HOST', $_ENV['SQL_HOST']);
define('SQL_USER', $_ENV['SQL_USER']);
define('SQL_PWD', $_ENV['SQL_PWD']);
define('SQL_DB', $_ENV['SQL_DB']);
maskEnvVariable('SQL_PWD');

# LDAP
define('APP_NAME', $_ENV['APP_NAME']);
define('LDAPRDN', $_ENV['LDAPRDN']);
define('LDAPPASS', $_ENV['LDAPPASS']);
maskEnvVariable('LDAPPASS');
define('LDAPDS', $_ENV['LDAPDS']);
define('LDAP_CLIENT_ID', $_ENV['LDAP_CLIENT_ID']);
maskEnvVariable('LDAP_CLIENT_ID');
define('LDAP_CLIENT_SECRET', $_ENV['LDAP_CLIENT_SECRET']);
maskEnvVariable('LDAP_CLIENT_SECRET');

# LDAPMWN
define('LDAPMWNRDN', $_ENV['LDAPMWNRDN']);
define('LDAPMWNPASS', $_ENV['LDAPMWNPASS']);
define('LDAPMWNDS', $_ENV['LDAPMWNDS']);
maskEnvVariable('LDAPMWNPASS');

# EMAIL
define('MAIL_HOST', $_ENV['MAIL_HOST']);
define('MAIL_PORT', 587);
define('MAIL_USER', $_ENV['MAIL_USER']);
define('MAIL_PWD', $_ENV['MAIL_PWD']);
maskEnvVariable('MAIL_PWD');

# TUMONLINE
define('TUMONLINE_WEBSERVICE_TOKEN', $_ENV['TUMONLINE_WEBSERVICE_TOKEN']);
define('TUMONLINE_COURSE_ID', $_ENV['TUMONLINE_COURSE_ID']);
maskEnvVariable('TUMONLINE_WEBSERVICE_TOKEN');

#D3
define('D3_API_KEY', $_ENV['D3_API_KEY']);
maskEnvVariable('D3_API_KEY');
define('D3_REPOSITORY_ID', $_ENV['D3_REPOSITORY_ID']);
maskEnvVariable('D3_REPOSITORY_ID');
define('D3_BASE_URL', $_ENV['D3_BASE_URL']);

# TUMONLINE API
define('TUM_API_URL', $_ENV['TUM_API_URL']);
define('TUM_API_CLIENT_ID', $_ENV['TUM_API_CLIENT_ID']);
define('TUM_API_CLIENT_SECRET', $_ENV['TUM_API_CLIENT_SECRET']);
maskEnvVariable('TUM_API_CLIENT_SECRET');
define('TUM_API_TOKEN_URL', $_ENV['TUM_API_TOKEN_URL']);
