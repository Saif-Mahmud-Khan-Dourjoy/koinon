<?php
global $config, $user_type;
if (!defined('koinon_cms')) {
    die('no access');
}
?>

	</div>		
</div>


<?php
echo $config['js'];
if (isset($fileviewer_js) && $user_type > 3) {
    echo $fileviewer_js;
}
?>

</body>
</html>