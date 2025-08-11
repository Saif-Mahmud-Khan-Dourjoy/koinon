<?php
global $filename, $url_active, $config, $request, $db, $url_lang, $url, $user_lang, $user_type, $file_url, $userdata;
if (!defined('koinon_cms')) {
    die('no access');
}

header('Content-Type:text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml" lang="<?php echo $request['sess']['language']; ?>">
    <head>
        <meta http-equiv="Content-type" content="text/html; charset=utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <!-- The above 3 meta tags *must* come first in the head; any other head content must come *after* these tags -->

        <meta name="keywords" content="<?php echo $config['title']; ?>, Koinon, Verwaltungsportal, TUM, TU München">
        <meta name="robots" content="index,follow">
        <meta name="author" content="Koinon Dev TEAM, IT Management TUM">

        <link rel="icon" href="<?php echo $url; ?>img/favicon.ico" type="image/vnd.microsoft.icon">

        <title><?php echo menu($filename); ?> | <?php echo $config['title']; ?></title>

        <link href="<?php echo $url; ?>css/bootstrap.min.css" rel="stylesheet" >

         <!-- Custom styles for this template -->
        <link rel="Stylesheet" type="text/css" href="<?php echo $url; ?>css/style_typography.css">
        <link rel="Stylesheet" type="text/css" href="<?php echo $url; ?>css/style_bootstrap.css">
        <link rel="Stylesheet" type="text/css" href="<?php echo $url; ?>css/Glyphicons.css">
        <link rel="Stylesheet" type="text/css" media="print" href="<?php echo $url; ?>css/print.css">
        <link rel="stylesheet" href="<?php echo $url; ?>css/jquery-ui.css">
        <link rel="stylesheet" href="<?php echo $url; ?>css/selectize.bootstrap3.min.css" integrity="sha256-ze/OEYGcFbPRmvCnrSeKbRTtjG4vGLHXgOqsyLFTRjg=" crossorigin="anonymous">

        <link rel="apple-touch-icon" href="<?php echo $url; ?>img/icon/apple-touch-icon.png">
        <link rel="apple-touch-icon" href="<?php echo $url; ?>img/icon/apple-touch-icon-57x57.png" sizes="57x57">
        <link rel="apple-touch-icon" href="<?php echo $url; ?>img/icon/apple-touch-icon-60x60.png" sizes="60x60">
        <link rel="apple-touch-icon" href="<?php echo $url; ?>img/icon/apple-touch-icon-72x72.png" sizes="72x72">
        <link rel="apple-touch-icon" href="<?php echo $url; ?>img/icon/apple-touch-icon-76x76.png" sizes="76x76">
        <link rel="apple-touch-icon" href="<?php echo $url; ?>img/icon/apple-touch-icon-114x114.png" sizes="114x114">
        <link rel="apple-touch-icon" href="<?php echo $url; ?>img/icon/apple-touch-icon-120x120.png" sizes="120x120">
        <link rel="apple-touch-icon" href="<?php echo $url; ?>img/icon/apple-touch-icon-128x128.png" sizes="128x128">
        <link rel="apple-touch-icon" href="<?php echo $url; ?>img/icon/apple-touch-icon-144x144.png" sizes="144x144">
        <link rel="apple-touch-icon" href="<?php echo $url; ?>img/icon/apple-touch-icon-152x152.png" sizes="152x152">
        <link rel="apple-touch-icon" href="<?php echo $url; ?>img/icon/apple-touch-icon-180x180.png" sizes="180x180">
        <link rel="apple-touch-icon" href="<?php echo $url; ?>img/icon/apple-touch-icon-precomposed.png">
        <link rel="icon" type="image/png" href="<?php echo $url; ?>img/icon/favicon-16x16.png" sizes="16x16">
        <link rel="icon" type="image/png" href="<?php echo $url; ?>img/icon/favicon-32x32.png" sizes="32x32">
        <link rel="icon" type="image/png" href="<?php echo $url; ?>img/icon/favicon-48x48.png" sizes="48x48">
        <link rel="icon" type="image/png" href="<?php echo $url; ?>img/icon/favicon-64x64.png" sizes="64x64">
        <link rel="icon" type="image/png" href="<?php echo $url; ?>img/icon/favicon-96x96.png" sizes="96x96">
        <link rel="icon" type="image/png" href="<?php echo $url; ?>img/icon/favicon-160x160.png" sizes="160x160">
        <link rel="icon" type="image/png" href="<?php echo $url; ?>img/icon/favicon-192x192.png" sizes="192x192">
        <link rel="icon" type="image/png" href="<?php echo $url; ?>img/icon/favicon-196x196.png" sizes="196x196">
        <link rel="mask-icon" href="<?php echo $url; ?>img/icon/safari-pinned-tab.svg" color="#23579f">
        <meta name="apple-mobile-web-app-title" content="TUM">
        <meta name="application-name" content="TUM">
        <meta name="msapplication-TileColor" content="#da532c">
        <meta name="msapplication-TileImage" content="<?php echo $url; ?>img/icon/apple-touch-icon-144x144.png">
        <meta name="theme-color" content="#23579f">

        <link rel="alternate" hreflang="de-DE" href="<?php echo $url.'de/'.$file_url; ?>">
        <link rel="alternate" hreflang="en-US" href="<?php echo $url.'en/'.$file_url; ?>">
        <link rel="alternate" hreflang="x-default" href="<?php echo $url.'de/'.$file_url; ?>">
        <?php
        if ($config['tinyMCE'] == 1) {
            echo '<script type="text/javascript" src="'.$url_active.'vendor/tinymce/tinymce/tinymce.min.js"></script>';
            echo '<script type="text/javascript" src="'.$url_active.'js/textarea.js"></script>';
        }
?>

  </head>
<style>
    html, body, form {
        max-width: 100%;
    }
</style>
<body>
