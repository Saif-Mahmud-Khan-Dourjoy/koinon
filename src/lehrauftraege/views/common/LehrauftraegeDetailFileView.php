<?php

namespace koinon\lehrauftraege\views\common;

class LehrauftraegeDetailFileView
{
    public function __construct(
        protected string $url_lang,
        protected string $url,
    ) {

    }

    /**
     * @param array<int> $la
     * @param array<mixed> $all_files
     */
    public function renderFilesDetails(
        array $all_files,
        string $la_files,
        string $dozent_id
    ): void {
        echo '<h3>'.vars('attachments').'</h3>
        <table class="table table-striped">';
        $varsByFileType = [
            'general_justification'         => 'file_general_justification',
            'remuneration_justification'    => 'file_remuneration_justification_optional',
            'justification_compulsory_course' => 'file_pflichtfach',
            'curriculum_vitae'              => 'file_cv',
            'publication_list'              => 'publication_list',
            'highest_degree'                => 'certificate',
            'anerkennung_facharzt'          => 'anerkennung_facharzt',
            'visum'                         => 'visum',
            'personal_bogen'                => 'personal_bogen',
        ];

        foreach ($all_files as $individual_file) {

            if (!isset($varsByFileType[$individual_file['type']])) {
                continue;
            }
            echo '<tr><td><strong>'.vars($varsByFileType[$individual_file['type']]).'</strong></td><td>';
            if ($la_files != null and in_array($individual_file['id'], explode(',', $la_files))) {
                echo '<a href="'.$this->url_lang.'Download/LA/'.$dozent_id.'/'.$individual_file['id'].'"><img src="'.$this->url.'assets/img/pdf.png" alt="Download" /> Download</a>';
            }
            echo '</td></tr>';
        }
        echo '</table>';
    }

}
