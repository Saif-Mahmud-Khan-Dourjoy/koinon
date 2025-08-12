<?php


namespace koinon\lehrauftraege\views;

final class LehrauftraegeInfoView
{
    public function __construct(
        private string $url_lang,
        private string $url_ftp
    ) {}

    public function OptionsPage(): void
    {
        require_once($this->url_ftp . 'templates/top.php');

        // Guard: avoid “function not found” at analysis time
        echo function_exists('content') ? content(706) : '';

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
        /** @var array<string, mixed> $config */
        global $config;
        $config['box_right'] = function_exists('content') ? content(67) : '';

        require_once($this->url_ftp . 'templates/top.php');
        echo function_exists('content') ? content(85) : '';
        require_once($this->url_ftp . 'templates/bottom.php');
    }

    private function renderCard(string $menuKey, string $contentKey, string $linkPath): void
    {
        $menuText = function_exists('menu') ? menu($menuKey) : $menuKey;
        $contentText = function_exists('vars') ? vars($contentKey) : $contentKey;
        $btnText = function_exists('vars') ? vars('to_' . $menuKey) : ('To ' . $menuKey);

        echo '<div class="col-sm-6 mb-3">';
        echo '<div class="card">';
        echo '  <div class="card-header">';
        echo '    <h3 class="card-title">' . $menuText . '</h3>';
        echo '  </div>';
        echo '  <div class="card-body">';
        echo '    <p>' . $contentText . '</p>';
        echo '    <p><a href="' . $this->url_lang . 'Lehrauftraege/' . $linkPath . '" role="button" class="btn btn-primary">' . $btnText . '</a></p>';
        echo '  </div>';
        echo '</div>';
        echo '</div>';
    }
}