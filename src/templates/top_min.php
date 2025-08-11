<?php
global $filename, $request, $config, $url;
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

    <meta name="keywords" content="ED Portal, TUM, Lehrdeputate, Lehrevaluation, Lehrauftrag, TU München">
	<meta name="robots" content="index,follow">
	<meta name="author" content="Alex Braun">
	<meta name="designer" content="Alex Braun">
	<title><?php echo menu($filename); ?> | <?php echo $config['title']; ?></title>

    <!--        Below 2 tags are for bootstrap do update when needed-->
    <link href="<?php echo $url; ?>css/bootstrap.min.css" rel="stylesheet" >
    <script defer src="<?php echo $url; ?>js/bootstrap.bundle.min.js" ></script>


    <!-- Custom styles for this template -->
	<link rel="Stylesheet" type="text/css" href="<?php echo $url; ?>css/style_bootstrap.css">
	<link rel="Stylesheet" type="text/css" href="<?php echo $url; ?>css/style_typography.css">
    <link rel="Stylesheet" type="text/css" href="<?php echo $url; ?>css/Glyphicons.css">
    <link rel="stylesheet" href="<?php echo $url; ?>css/jquery-ui.css">
	<link rel="shortcut icon" href="<?php echo $url; ?>img/favicon.ico">
</head>

<body <?php if (isset($config['body_onload'])) {
    echo $config['body_onload'];
} ?>>
<div>

	<div class="text"
<?php if (!isset($request['get']['popup'])) {
    echo 'style="width:800px;">';
} ?>
    
    <?php
if (isset($request['sess']['error'])) {
    echo '<div class="alert alert-danger" role="alert">';
    echo '<h4 class="alert-heading">'.vars('error').'</h4>';
    echo $request['sess']['error'].'</div>';
    unset($_SESSION['error']);
}

if (isset($request['sess']['success'])) {
    echo '<div class="alert alert-success" role="alert">';
    echo '<h4 class="alert-heading">'.vars('success').'</h4>';
    echo $request['sess']['success'].'</div>';
    unset($_SESSION['success']);
}

if (isset($request['sess']['info'])) {
    echo '<div class="alert alert-info" role="alert">';
    echo '<h4 class="alert-heading">'.vars('info').'</h4>';
    echo $request['sess']['info'].'</div>';
    unset($_SESSION['info']);
}

if (isset($request['sess']['warning'])) {
    echo '<div class="alert alert-warning" role="alert">';
    echo '<h4 class="alert-heading">'.vars('warning').'</h4>';
    echo $request['sess']['warning'];
    echo '</div>';
    unset($_SESSION['warning']);
}
