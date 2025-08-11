<?php

namespace koinon\key_figures\Controllers;

class KPIsManagmentInfo
{
    private readonly string $url_lang;
    private readonly string $url_ftp;

    public function __construct()
    {
        global $url_lang, $url_ftp;
        $this->url_lang = $url_lang;
        $this->url_ftp = $url_ftp;
    }

    /**
     * Renders the overview page of KPIs management
     * @return void
     */
    public function overview(): void
    {
        // Define content for each page box
        $kennzahlen_pages = [
            [
                'title' => vars('kennzahlen_teaching'),
                'description' => vars('kennzahlen_teaching_desc'),
                'button_text' => vars('to_teaching_evaluation'),
                'link' => $this->url_lang . 'Kennzahlen/Verwaltung/Lehre'
            ],
            [
                'title' => vars('kennzahlen_research'),
                'description' => vars('kennzahlen_research_desc'),
                'button_text' => vars('to_research_evaluation'),
                'link' => $this->url_lang . 'Kennzahlen/Verwaltung/Forschung'
            ],
            [
                'title' => vars('application_rounds'),
                'description' => vars('application_rounds_desc'),
                'button_text' => vars('to_application_rounds_overview'),
                'link' => $this->url_lang . 'Kennzahlen/Verwaltung/Antragsrunden'
            ],
            [
                'title' => vars('import_page'),
                'description' => vars('import_page_desc'),
                'button_text' => vars('to_import'),
                'link' => $this->url_lang . 'Kennzahlen/Verwaltung/Import'
            ]
        ];

        require_once($this->url_ftp . 'templates/top.php');

        echo vars('kennzahlen_mgmt_description');

        // Render content: loop through each page's data and render its box
        echo '<div class="row">';
        foreach ($kennzahlen_pages as $page) {
            $this->renderCard($page['title'], $page['description'], $page['button_text'], $page['link']);
        }
        echo '</div>';

        require_once($this->url_ftp . 'templates/bottom.php');
    }

    /**
     * Function to render a card box
     * @param string $title
     * @param string $description
     * @param string $button_text
     * @param string $link
     * @return void
     */
    private function renderCard(string $title, string $description, string $button_text, string $link): void
    {
        echo '<div class="col-sm-6 mb-3">';
        echo '<div class="card">';
        echo '    <div class="card-header">';
        echo '        <h3 class="card-title">' . $title . '</h3>';
        echo '    </div>';
        echo '    <div class="card-body">';
        echo '        <p>' . $description . '</p>';
        echo '        <p><a href="' . $link . '" role="button" class="btn btn-primary">' . $button_text . '</a></p>';
        echo '    </div>';
        echo '</div>';
        echo '</div>';
    }
}
