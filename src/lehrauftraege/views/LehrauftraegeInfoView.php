<?php

namespace koinon\lehrauftraege\views;

class LehrauftraegeInfoView
{
    public function __construct(private $url_lang, private $url_ftp)
    {
    }

    public function OptionsPage(): void
    {
        require_once($this->url_ftp . 'templates/top.php');

        echo content(706);

        echo '<div class="row">';
        $this->renderCard('lehrauftraege_mgmt', 'lehrauftraege_mgmt_content', 'Verwaltung/Uebersicht');
        $this->renderCard('lehrauftraege_export', 'lehrauftraege_export_content', 'Verwaltung/Export');
        echo '</div>';

        echo '<div class="row">';
        $this->renderCard('lehrauftraege_antragsrunden', 'lehrauftraege_antragsrunden_content', 'Antragsrunden');
        $this->renderCard('lehrauftraege_config', 'lehrauftraege_config_content', 'Verwaltung/Config/');
        echo '</div>';

        require_once($this->url_ftp . 'templates/bottom.php');

    }

    public function DefaultPage(): void
    {
        global $config;
        $config['box_right'] = content(67);

        require_once($this->url_ftp . 'templates/top.php');
        echo content(85);
        require_once($this->url_ftp . 'templates/bottom.php');
    }

    private function renderCard(string $menuKey, string $contentKey, string $linkPath): void
    {
        echo '<div class="col-sm-6 mb-3">';
        echo '<div class="card">';
        echo '  <div class="card-header">';
        echo '    <h3 class="card-title">' . menu($menuKey) . '</h3>';
        echo '  </div>';
        echo '  <div class="card-body">';
        echo '    <p>' . vars($contentKey) . '</p>';
        echo '    <p><a href="' . $this->url_lang . 'Lehrauftraege/' . $linkPath . '" role="button" class="btn btn-primary">' . vars('to_' . $menuKey) . '</a></p>';
        echo '  </div>';
        echo '</div>';
        echo '</div>';
    }


}
