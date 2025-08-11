<?php

namespace koinon\projectstudies\views\chair;

class ProjectstudiesChairInfo
{
    public static function render(): void
    {
        global $url_ftp, $config;
        $config['box_right'] = content(711);
        require_once($url_ftp.'templates/top.php');
        echo content(702);
        require_once($url_ftp.'templates/bottom.php');
    }
}
