<?php

global $db, $user_type, $url, $userdata;
if (!defined('koinon_cms')) {
    die("no access!");
}

use Symfony\Component\Translation\Translator;
use Symfony\Component\Translation\Loader\PhpFileLoader;

/* AVAILABLE LANGUAGES */
$lang	= [];
$default_lang	=	'';
$query = "SELECT lang, default_lang FROM lang__config WHERE active";
if ($result = $db->execute_query($query)) {
    while ($row	=	$result->fetch_assoc()) {
        $lang[]	=	$row['lang'];
        $default_lang	=	($row['default_lang'] == 1) ? $row['lang'] : $default_lang;
    }
}
$result->close();

/* GET LANGUAGE */
if (isset($request['get']['lg']) && in_array($request['get']['lg'], $lang)) {
    $request['db']['language'] = $request['db']['lg'];
    /* redefine session for guest users */
    $_SESSION['language']	=	$request['db']['language'];
    /* UPDATE USER DEFAULT LANGUAGE */
    if ($user_type > 0) {
        $statement = $db->prepare("UPDATE user SET lang=? WHERE id=?");
        $statement->bind_param('si', $request['db']['language'], $userdata['id']);
        $statement->execute();
        $statement->close();
    }
}

if (!isset($request['sess']['language']) || !in_array($request['sess']['language'], $lang)) {
    $request['sess']['language'] = $request['db']['language'] = $default_lang;
}

/* SET USER LANGUAGE */
$user_lang	=	$request['db']['language'];
$_SESSION['language']	= $user_lang;

$url_lang	= $url.$user_lang.'/';

/* LANGUAGE FUNCTIONS */

/* Initialize Symfony translations */
function loadVars($lang): Translator
{
    global $config;
    $translator = new Translator($lang);
    $translator->addLoader('php', new PhpFileLoader());
    $translator->addResource(
        'php',
        $config['publicurl'].'translations/vars.'.$lang.'.php',
        $lang
    );
    return $translator;
}

$message_translator = loadVars($user_lang);
$other_translators_vars = []; //lazy-load other languages when the user asks for it, and save them in this array
$other_translators_menu = [];

/*prepare MENU ARRAY*/
function loadMenuItems($lang): Translator
{
    global $config;
    $translator = new Translator($lang);
    $translator->addLoader('php', new PhpFileLoader());
    $translator->addResource(
        'php',
        $config['publicurl'].'translations/menu.'.$lang.'.php',
        $lang
    );
    return $translator;
}
$menu_translator = loadMenuItems($user_lang);

function menu($var, $predefined_lang = null)
{
    global $menu_translator;
    global $other_translators_menu;
    global $user_lang;
    if ($predefined_lang && $predefined_lang != $user_lang) {
        if (!isset($other_translators_menu[$predefined_lang])) {
            $other_translators_menu[$predefined_lang] = loadMenuItems($predefined_lang);
        }

        return $other_translators_menu[$predefined_lang]->trans($var);
    } else {
        return $menu_translator->trans($var);
    }
}

function grade($var, $predefined_lang = null): string
{
    $returnValue	= (int)$var;
    global $user_lang,$db;
    $lang	= $predefined_lang ?? $user_lang;
    $myVar = '';

    $statement = $db->prepare("SELECT grade_$lang FROM grading_sys WHERE id=? LIMIT 1");
    $statement->bind_param('i', $returnValue);
    $statement->execute();
    $statement->bind_result($myVar);
    $statement->fetch();
    $output	= empty($myVar) ? 'ID:'.$returnValue : $myVar;
    $statement->close();
    return $output;
}
function content($var, $predefined_lang = null): int|string
{
    $returnValue	= (int)$var;
    global $user_lang;
    $lang	= $predefined_lang ?? $user_lang;
    global $db;
    global $filename;

    $myVar = '';
    $statement = $db->prepare("SELECT $lang FROM lang__content WHERE id=? LIMIT 1");
    $statement->bind_param('i', $returnValue);
    $statement->execute();
    $statement->bind_result($myVar);
    $statement->fetch();
    $output	= empty($myVar) ? $returnValue : $myVar;
    $statement->close();

    if (empty($myVar)) {
        $insertSql = "INSERT INTO lang__content (id,menu_id,de,en) VALUES (?, ?, '<p></p>', '<p></p>')";
        $db->execute_query($insertSql, [$returnValue, $filename]);
    }
    return $output;
}

function vars($var, $predefined_lang = null)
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
