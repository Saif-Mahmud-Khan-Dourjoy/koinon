<?php

namespace koinon\lehrdeputat\view;

use MultiCheckbox;
use PolyForm;

class LehrdeputatExportView
{
    public string $url_lang;
    public string $url_ftp;
    /** @var array<string, mixed> User session data */
    public array $userdata;

    public function __construct()
    {
        global $url_lang, $url_ftp, $userdata;
        $this->url_ftp = $url_ftp;
        $this->url_lang = $url_lang;
        $this->userdata = $userdata;
    }

    /**
     * @param array<int, string> $round_forms
     */
    public function overview(array $round_forms): void
    {
        require_once($this->url_ftp . 'templates/top.php');
        echo content(62);
        $ld_export = new PolyForm();
        $ld_export->initialize('', 'export');
        $ld_export->add((new MultiCheckbox('round_id', $round_forms)));
        $ld_export->transact('Export');
        require_once($this->url_ftp . 'templates/bottom.php');
    }
}
