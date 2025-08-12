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

<body <?php if (isset($config['body_onload'])) {
    echo $config['body_onload'];
} ?>>

<div class="header h-auto d-print-none">
    <div class="service-bar">
        <div class="row">
            <div class="col-lg-11 d-none d-lg-block align-self-center">
                <?php
                if (isset($userdata['id'])) {
                    $org_req_top = "SELECT l.id, l.name, u.last_used, u.main FROM user__org u JOIN lehrstuhl l ON u.org=l.id WHERE u.active AND l.active AND u.user_id='".$userdata['id']."'";
                    $org_req_num = $db->query($org_req_top)->num_rows;
                    echo vars('welcome').', '.$userdata['contact_name'].' | '.user_type($user_type).' | ';
                    echo vars('organization').': <strong>'.htmlspecialchars_decode((string) $userdata['org_short']).'</strong>';
                    if ($org_req_num > 1) {
                        echo ' (<a href="'.$url_lang.'Mein-Account">'.vars('change').'</a>)';
                    }
                    echo ' | <a href="'.$url_lang.'Logout">Logout</a>';
                } else {
                    if (!isset($_ENV['DOCKER'])) {
                        echo 'Status: Gast - <a href="' . $url_lang . 'Login">Bitte einloggen</a>';
                    } else {
                        echo 'Status: Gast - <a href="' . $url_lang . 'Login-Docker">DOCKER-Login</a>';
                    }
                }
?>
            </div>
            <div class="col-4 d-block d-lg-none align-self-center">
                <?php
                if (isset($userdata['id'])) {
                    echo '<a href="'.$url_lang.'Logout">Logout</a>';
                } else {
                    if (!isset($_ENV['DOCKER'])) {
                        echo '<a href="' . $url_lang . 'Login">Bitte einloggen</a>';
                    } else {
                        echo '<a href="' . $url_lang . 'Login-Docker">DOCKER-Login</a>';
                    }
                }
?>
            </div>
            <div class="col-lg-1 text-center text-lg-start col-4 align-self-center">
                <?php
$file_url ??= '';

$query_string = $_SERVER['QUERY_STRING'];
parse_str((string) $query_string, $query_params);
unset($query_params['lg']);
$parameters = http_build_query($query_params);
$parameters = $parameters ? '?' . $parameters : '';

echo '<a class="amenu" href="'.$url.'de/'.$file_url.$parameters.'"';
if ($user_lang == 'de') {
    echo ' style="font-weight: bold;"';
}
echo '>de</a>';
echo ' | ';
echo '<a class="amenu" href="'.$url.'en/'.$file_url.$parameters.'"';
if ($user_lang == 'en') {
    echo ' style="font-weight: bold;"';
}
echo '>en</a>';
?>
            </div>
            <div class="d-lg-none col-4 d-flex justify-content-end">
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                    <span class="navbar-toggler-text d-none d-sm-inline-block"><?php echo vars('menu') ?></span>
                    </button>
            </div>
        </div>
    </div>
        <div class="row">
            <div id="logo-bar">
                <div id="logo-bar__inner" class="d-flex flex-wrap align-items-center">
                    <div class="order-1 col-md-auto d-none d-md-block me-md-3 me-1">
                        <img src="<?php echo $url; ?>assets/img/KOINON_Logo_Weiss_rgb.png" alt="School Logo" class="img-fluid" style="max-height: 40px;">
                    </div>
                    <div class="order-2 order-md-2 col-10 col-md-4">
                        <div class="header_text">Koinon-School Portal
                            <br>
                            <?php echo $config['school_name']; ?>
                            <br><?php echo vars('tum'); ?></div>
                    </div>

                    <?php if (DEBUG): ?>
                        <div class="order-3 col-md-2 d-none d-lg-block">
                            <div class="alert alert-danger alert-dismissible" role="alert">
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                <?php echo vars('debug_note'); ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="order-4 col-md-2 d-none d-md-block ms-auto">
                        <a href="https://www.tum.de" target="_self">
                            <div class="logo_tum"></div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
</div>
<?php
if (isset($userdata['id'])) {
    $org_req_top = "SELECT l.id, l.name, u.last_used, u.main FROM user__org u JOIN lehrstuhl l ON u.org=l.id WHERE u.active AND l.active AND u.user_id='".$userdata['id']."'";
    $org_req_num = $db->query($org_req_top)->num_rows;
    echo '<div class="d-block d-lg-none service-bar d-print-none"><div class="container">';
    echo vars('welcome').', '.$userdata['contact_name'].' | '.user_type($user_type).' | ';
    echo vars('organization').': <strong>'.htmlspecialchars_decode((string) $userdata['org_short']).'</strong>';
    if ($org_req_num > 1) {
        echo ' (<a href="'.$url_lang.'Mein-Account">'.vars('change').'</a>)';
    }
    echo '</div></div>';
}
?>
<div class="container mt-auto content">
    <div class="row">
        <!-- Nav Left Beginn -->
        <?php
        require_once 'navigation.php';
?>

        <!-- 		Nav Left End -->

        <div class="col-lg-10">
            <?php
    if (isset($request['sess']['error'])) {
        echo '<div class="alert alert-danger" role="alert">';
        echo '<h4 class="alert-heading">' . vars('error') . '</h4>';
        echo $request['sess']['error'] . '</div>';
        unset($_SESSION['error']);
    }

if (isset($request['sess']['success'])) {
    echo '<div class="alert alert-success d-print-none" role="alert">';
    echo '<h4 class="alert-heading">' . vars('success') . '</h4>';
    echo $request['sess']['success'] . '</div>';
    unset($_SESSION['success']);
}

if (isset($request['sess']['info'])) {
    echo '<div class="alert alert-info d-print-none" role="alert">';
    echo '<h4 class="alert-heading">' . vars('info') . '</h4>';
    echo $request['sess']['info'] . '</div>';
    unset($_SESSION['info']);
}

if (isset($request['sess']['warning'])) {
    echo '<div class="alert alert-warning" role="alert">';
    echo '<h4 class="alert-heading">' . vars('warning') . '</h4>';
    echo $request['sess']['warning'];
    echo '</div>';
    unset($_SESSION['warning']);
}

if (!empty($config['box_right'])) {
    echo '<div class="row">';
    echo '<div class="col-lg-9">';
}
?>

    <div class="row d-print-none">
        <div class="col-12">
            <div class="breadcrumb">
                <div class="row">
                    <div class="col-12">
                        <?php
            echo '<a href="'.$url_lang.'Startseite" class="amenu nochild"><span>'.menu('index').'</span></a>';
if ($filename != 'index') {
    $url_parser = explode('/', (string) $file_url);
    $url_parser_addon = '';
    foreach ($url_parser as $value) {
        if (!empty($value)) {
            $url_parser_addon .= $value.'/';
            echo ' > <a class="amenu" href="'.$url_lang.$url_parser_addon.'">'.$value.'</a>';
        }
    }
}
?>
                    </div>
                </div>
            </div>
        </div>
    </div>
            <!--        Content -->