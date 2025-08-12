<?php

namespace koinon\lehrdeputat\view;

class LehrdeputatInfoView
{
    public function render(): void
    {
        global $url_ftp;
        require_once($url_ftp . 'templates/top.php');

        echo content(72);

        require_once($url_ftp . 'templates/bottom.php');
    }
}
