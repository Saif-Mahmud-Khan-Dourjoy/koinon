<?php
global $user_type, $db, $url, $filename, $file_url, $url_lang, $config;
if (!defined('koinon_cms')) {
    die('no access');
}
?>

<!-- /.container -->
<noscript>
    <p class="noscript">
        <strong>
            Achtung: JavaScript im Browser deaktiviert
        </strong><br/>
        Bitte aktivieren Sie JavaScript um alle Funktionen der Website im vollen Umfang nutzen zu können!
    </p>
</noscript>

<script src="<?php echo $url; ?>js/jquery.min.js"></script>
<script src="<?php echo $url; ?>js/jquery-ui.min.js"></script>
<!--<link href="--><?php //echo $url;?><!--assets/css/bootstrap.min.css" rel="stylesheet" >-->
<script src="<?php echo $url; ?>assets/js/bootstrap.bundle.min.js" ></script>
<script src="<?php echo $url; ?>js/selectize.min.js" integrity="sha256-+C0A5Ilqmu4QcSPxrlGpaZxJ04VjsRjKu+G82kl5UJk=" crossorigin="anonymous"></script>
<script src="<?php echo $url; ?>js/datepicker.js"></script>
<script src="<?php echo $url; ?>js/ajax_bugreport.js"></script>
<?php
echo $config['js'];
?>
<script>
    $('form').on('submit', function (e) {
        e.preventDefault();
        const form = $(this);
        const url = form.attr('action');
        const xhr = new XMLHttpRequest();
        xhr.open('post', url, true);
        xhr.onload = function() {
            if (xhr.responseURL === url) {
                window.document.open();
                window.document.write(xhr.responseText);
                window.document.close();
            } else {
                window.top.location.href = xhr.responseURL;
            }
            console.log(xhr.responseURL);
        };
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.send(form.serialize());
    });
</script>
</body>
</html>
