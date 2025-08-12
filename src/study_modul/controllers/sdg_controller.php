<?php

class SDGController
{
    /**
     * @param SDGView $view
     * @param SDGModel $model
     * @param string $url_lang
     * @param string $file_url
     * @param mysqli_ext $db
     */
    public function __construct(protected $view, protected $model, protected $url_lang, protected $file_url, protected $db)
    {
    }

    public function handleRequest(): void
    {
        $sdg_data = $this->model->getSDGData();
        $sdg_states = $this->model->getSDGStates();

        foreach ($sdg_data as $sdg) {
            $id = $sdg['id'];
            if (!isset($sdg_states[$id])) {
                $sdg_name_en = $this->db->real_escape_string($sdg['sdg_en']);
                $sdg_name_de = $this->db->real_escape_string($sdg['sdg_de']);
                $this->model->insertSDGState($id, $sdg_name_en, $sdg_name_de);
                $sdg_states[$id] = [
                    'id' => $id,
                    'active' => 1,
                    'active_modul' => 1,
                    'sdg_name_en' => $sdg_name_en,
                    'sdg_name_de' => $sdg_name_de,
                    'edited_by' => '',
                    'org' => '',
                ];
            }
        }

        $get_query = [];
        foreach ($sdg_data as $sdg) {
            $get_query[$sdg['id']] = $sdg_states[$sdg['id']];
        }

        $sdg_form = new PolyForm();
        $this->view->render($this->url_lang, $this->file_url, $sdg_data, $get_query, $sdg_form);

        if ($sdg_form->isFilled()) {
            foreach ($sdg_data as $sdg) {
                $formated_sdg = str_replace(' ', '_', $sdg['sdg_' . $_SESSION['language']]);
                $active_modul = $_POST[$formated_sdg];
                $this->model->updateSDGState($sdg['id'], $active_modul);
            }

            $_SESSION['success'] = vars('saved');
            redirect($this->url_lang . $this->file_url);
        }
    }
}
