<?php
global $user_type, $db, $url, $url_ftp, $filename, $file_url, $url_lang, $config;
if (!defined('koinon_cms')) {
    die('no access');
}

if (!empty($config['box_right'])) {
    echo '</div>';
    echo '<div class="col-sm-3 container_right d-none d-md-block d-print-none">';
    echo '<div class="box_right">';
    echo $config['box_right'];
    echo '</div>';
    echo '</div>';
    echo '</div>';
}
?>

</div>
</div>


<!-- /.container -->
<noscript>
    <p class="noscript">
        <strong>
            Achtung: JavaScript im Browser deaktiviert
        </strong><br/>
        Bitte aktivieren Sie JavaScript um alle Funktionen der Website im vollen Umfang nutzen zu können!
    </p>
</noscript>

<?php
if (DEBUG and $user_type == 6) {
    echo '<div class="container">';
    echo '<div class="row">';
    echo '<p>';
    echo '<a class="btn btn-primary d-print-none" data-bs-toggle="collapse" href="#debugInfo" role="button" aria-expanded="false" aria-controls="debugInfo">'.vars('view_debug').'</a></p>';
    echo '<div class="collapse d-print-none" id="debugInfo"><div class="card card-body">';
    echo $db->sql_queries;
    echo '//';
    echo htmlspecialchars(print_r(get_defined_vars(), true));
    echo '</div>';
    echo '</div>';
    echo '</div>';
}
?>
</div>
<div class="container bottom d-print-none">
    <div class="row ">
        <div class="col-12 d-flex justify-content-between">
            <div>
                <p>&#169; 2011 - <?php echo date('Y'); ?> ITM @ TUM</p>
            </div>
            <div class="text-right">
                <?php if ($user_type > 3) {
                    echo '<a href="'.$url.'src/edit_lang.php?menu_id='.$filename.'&ref='.$file_url.'">'.vars('edit_text').'</a>';
                } ?>
                <?php if ($user_type >= 1) {
                    echo '<a data-bs-toggle="modal" data-bs-target="#bugreport_modal" style="cursor: pointer;">Bugreport</a>';
                } ?>
                <a href="<?php echo $url_lang; ?>Datenschutz"><?php echo menu('legal'); ?></a>
                <a href="<?php echo $url_lang; ?>Impressum"><?php echo menu('imprint'); ?></a>
            </div>
        </div>
    </div>
</div>

<?php require_once($url_ftp.'templates/modal_bugreport.php');
require_once($url_ftp.'templates/modal_feedback.php');
?>

<script src="<?php echo $url; ?>js/jquery.min.js"></script>
<script src="<?php echo $url; ?>js/jquery-ui.min.js"></script>
<!--<link href="--><?php //echo $url;?><!--assets/css/bootstrap.min.css" rel="stylesheet" >-->
<script src="<?php echo $url; ?>assets/js/bootstrap.bundle.min.js" ></script>


<script src="<?php echo $url; ?>js/selectize.min.js" integrity="sha256-+C0A5Ilqmu4QcSPxrlGpaZxJ04VjsRjKu+G82kl5UJk=" crossorigin="anonymous"></script>
<script src="<?php echo $url; ?>js/datepicker.js"></script>
<script src="<?php echo $url; ?>js/ajax_bugreport.js"></script>

<?php
echo $config['js'];
if (isset($fileviewer_js) && $user_type > 3) {
    echo $fileviewer_js;
}
?>

</body>
</html>